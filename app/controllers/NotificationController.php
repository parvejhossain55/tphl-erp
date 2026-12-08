<?php

class NotificationController extends Controller
{
    private $db;
    private $notificationModel;

    public function __construct($db)
    {
        $this->db = $db;
        $this->notificationModel = new Notification($db);
    }

    private function requireAccess(bool $json = false): int
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = (int)($_SESSION['user']['id'] ?? 0);
        if ($userId <= 0) {
            if ($json) {
                header('Content-Type: application/json');
                http_response_code(401);
                echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
                exit;
            }
            header('Location: ' . ($GLOBALS['base_url'] ?? '') . '/login');
            exit;
        }

        return $userId;
    }

    /**
     * GET /notifications
     * Dedicated Notification Center page for ERP users with 'Notifications' permission.
     */
    public function index()
    {
        $userId = $this->requireAccess(false);

        $filters = [
            'status'    => $_GET['status'] ?? 'all',
            'category'  => $_GET['category'] ?? 'all',
            'search'    => $_GET['search'] ?? '',
            'date_from' => $_GET['date_from'] ?? '',
            'date_to'   => $_GET['date_to'] ?? '',
        ];
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 25;

        $result = $this->notificationModel->getForUser($userId, $filters, $page, $perPage);
        $counts = $this->notificationModel->getSummaryCounts($userId);

        $isAjax = !empty($_GET['ajax'])
            || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode([
                'status'      => 'success',
                'items'       => $result['items'],
                'total'       => $result['total'],
                'page'        => $result['page'],
                'per_page'    => $result['per_page'],
                'total_pages' => $result['total_pages'],
                'counts'      => $counts,
            ]);
            exit;
        }

        $this->view('notifications/index', [
            'title'         => 'Notifications',
            'notifications' => $result['items'],
            'total'         => $result['total'],
            'page'          => $result['page'],
            'per_page'      => $result['per_page'],
            'total_pages'   => $result['total_pages'],
            'counts'        => $counts,
            'filters'       => $filters,
        ]);
    }

    /**
     * GET /notifications/unread-count
     * Lightweight JSON endpoint for sidebar/header badge updates + hourly follow-up reminder summary.
     */
    public function unreadCount()
    {
        $userId = $this->requireAccess(true);
        header('Content-Type: application/json');

        echo json_encode([
            'status'             => 'success',
            'unread_count'       => $this->notificationModel->getUnreadCount($userId),
            'latest'             => $this->notificationModel->getLatestUnread($userId, 5),
            'followup_reminders' => $this->getPendingFollowUpReminders($userId),
        ]);
        exit;
    }

    /**
     * Compute pending Today & Upcoming (next 3 days) follow-ups that do NOT yet have a follow-up logged for that scheduled date.
     * Once a follow-up is created on/for that scheduled date (or marked completed), the lead is excluded automatically.
     */
    private function getPendingFollowUpReminders(int $userId): array
    {
        $result = [
            'today_count'      => 0,
            'today_samples'    => [],
            'upcoming_count'   => 0,
            'upcoming_samples' => [],
            'date'             => date('Y-m-d'),
        ];

        if ($userId <= 0 || !$this->db) {
            return $result;
        }

        try {
            $sql = "
                SELECT
                    f.lead_id,
                    f.next_follow_up_date,
                    l.full_name,
                    p.name AS project_name
                FROM lead_follow_ups f
                INNER JOIN leads l ON l.id = f.lead_id AND l.deleted_at IS NULL
                LEFT JOIN projects p ON p.id = COALESCE(f.project_id, l.project_id)
                WHERE f.deleted_at IS NULL
                  AND f.next_follow_up_date >= CURDATE()
                  AND f.next_follow_up_date <= DATE_ADD(CURDATE(), INTERVAL 3 DAY)
                  AND (
                      f.next_follow_up_date > CURDATE()
                      OR (f.status IS NULL OR f.status = 'pending')
                  )
                  AND (f.assigned_with = ? OR (f.assigned_with IS NULL AND l.assigned_id = ?))
                  AND NOT EXISTS (
                      SELECT 1
                      FROM lead_follow_ups f2
                      WHERE f2.lead_id = f.lead_id
                        AND f2.deleted_at IS NULL
                        AND f2.id > f.id
                        AND (
                            f2.follow_up_date = f.next_follow_up_date
                            OR DATE(f2.created_at) = f.next_follow_up_date
                        )
                  )
                ORDER BY f.next_follow_up_date ASC, f.id DESC
            ";

            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                return $result;
            }
            $stmt->bind_param('ii', $userId, $userId);
            $stmt->execute();
            $res = $stmt->get_result();

            $todayStr = date('Y-m-d');
            $todaySeen = [];
            $upcomingSeen = [];

            while ($row = $res->fetch_assoc()) {
                $lid = (int)($row['lead_id'] ?? 0);
                if ($lid <= 0) continue;
                $schedDate = (string)($row['next_follow_up_date'] ?? '');
                $name = trim((string)($row['full_name'] ?? 'Lead #' . $lid));
                $proj = trim((string)($row['project_name'] ?? ''));

                if ($schedDate === $todayStr) {
                    if (!isset($todaySeen[$lid])) {
                        $todaySeen[$lid] = true;
                        $result['today_count']++;
                        if (count($result['today_samples']) < 3) {
                            $result['today_samples'][] = $proj !== '' ? ($name . ' - ' . $proj) : $name;
                        }
                    }
                } elseif ($schedDate > $todayStr) {
                    if (!isset($upcomingSeen[$lid])) {
                        $upcomingSeen[$lid] = true;
                        $result['upcoming_count']++;
                        if (count($result['upcoming_samples']) < 3) {
                            $dtFmt = date('d M', strtotime($schedDate));
                            $result['upcoming_samples'][] = $name . ' (' . $dtFmt . ')';
                        }
                    }
                }
            }
            $stmt->close();
        } catch (\Throwable $e) {
            // Fail silently so notification polling never breaks
        }

        return $result;
    }

    /**
     * POST /notifications/mark-read
     * Mark a single notification as read.
     */
    public function markRead()
    {
        $userId = $this->requireAccess(true);
        header('Content-Type: application/json');

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            $raw = json_decode(file_get_contents('php://input'), true);
            $id = (int)($raw['id'] ?? 0);
        }

        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid notification ID']);
            exit;
        }

        $ok = $this->notificationModel->markAsRead($id, $userId);
        echo json_encode([
            'status'       => $ok ? 'success' : 'error',
            'unread_count' => $this->notificationModel->getUnreadCount($userId),
        ]);
        exit;
    }

    /**
     * POST /notifications/mark-all-read
     * Mark all unread notifications for the logged-in user as read.
     */
    public function markAllRead()
    {
        $userId = $this->requireAccess(true);
        header('Content-Type: application/json');

        $updated = $this->notificationModel->markAllAsRead($userId);
        echo json_encode([
            'status'       => 'success',
            'updated'      => $updated,
            'unread_count' => 0,
        ]);
        exit;
    }
}
