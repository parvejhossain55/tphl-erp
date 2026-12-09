<?php

namespace HrmV2;

class BaseHrmV2Controller extends \Controller
{
    /** @var \mysqli */
    protected $db;

    /** @var array */
    protected $currentUser;

    public function __construct($db)
    {
        $this->db = $db;
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->currentUser = \hrmV2CurrentUser($this->db);
    }

    protected function requirePerm($permissions): void
    {
        if (!\hrmV2Can($permissions)) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => 'Access denied: missing required HRM V2 permission.'], 403);
            }
            $_SESSION['flash_error'] = 'Access denied: you do not have permission for this HRM V2 module.';
            $this->redirect('hrm-v2/self-service');
        }
    }

    protected function isAjax(): bool
    {
        return (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
            || !empty($_GET['ajax'])
            || !empty($_POST['ajax']);
    }

    protected function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload);
        exit;
    }

    protected function flash(string $type, string $message): void
    {
        $_SESSION[$type === 'success' ? 'flash_success' : 'flash_error'] = $message;
    }

    protected function redirect(string $path): void
    {
        $url = rtrim($GLOBALS['base_url'] ?? '/TPHL-ERP', '/') . '/' . ltrim($path, '/');
        header('Location: ' . $url);
        exit;
    }

    protected function fetchAll(string $sql, string $types = '', array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }
        if ($types !== '' && !empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }

    protected function fetchOne(string $sql, string $types = '', array $params = []): ?array
    {
        $rows = $this->fetchAll($sql, $types, $params);
        return $rows[0] ?? null;
    }

    protected function execute(string $sql, string $types = '', array $params = []): bool
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }
        if ($types !== '' && !empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    protected function sanitizeDate(?string $val, string $fallback): string
    {
        $v = trim((string) ($val ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return $v;
        }
        return $fallback;
    }

    protected function renderV2(string $viewName, array $data = []): void
    {
        $GLOBALS['hrm_v2_glass_page'] = !str_ends_with($viewName, '_print');
        $data['me'] = $this->currentUser;
        $data['canViewSalary'] = \hrmV2CanViewSalary();
        $data['base_url'] = $GLOBALS['base_url'] ?? '/TPHL-ERP';
        $this->view('hrm-v2/' . $viewName, $data, true);
    }
}
