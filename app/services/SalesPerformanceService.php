<?php

/**
 * SalesPerformanceService
 * -------------------------------------------------------------------------
 * Single source of truth for the Management / Chief Executive
 * "Sales Performance" dashboard (Overview, Team, Executive tabs).
 *
 * Design rules (to avoid gaps / double counting):
 *  1. Lead ownership  = leads.assigned_id.
 *  2. Team            = owner's users.team_id (fallback employees.team_id).
 *                       leads.team_id is NOT used – it is out of sync with the
 *                       owner's team on ~45% of rows.
 *  3. Funnel (cohort) = leads received in the period
 *                       (COALESCE(assigned_at, created_at) inside the period),
 *                       followed to their furthest stage up to today. Every
 *                       percentage in the funnel uses the same denominator.
 *  4. Activity        = what happened inside the period (follow-ups, visits,
 *                       bookings, confirmed sales, collections, onboarding).
 *  5. Booking credit  = lead_bookings.sales_by_id, fallback to lead owner.
 *  6. Everything is aggregated from the same row-sets in PHP, so
 *     Executives -> Teams -> Overall always reconcile.
 */
class SalesPerformanceService
{
    /** @var mysqli */
    protected $db;

    public const SALES_ROLE_IDS = [5, 8, 9]; // Sales Manager, Sales Executive, Sales Team Head

    public const QUALIFIED_STATUSES = ['Potential', 'High Potential', 'Visit Scheduled', 'Visit Completed', 'Sold', 'Prospect', 'High Prospect', 'Hot', 'Warm', 'Will Visit', 'Visited'];
    public const DROPPED_STATUSES = ['Not Interested', "Don't Call Again", 'Invalid Lead', 'Irrelevant', 'Refund'];
    public const TRANSFERRED_STATUSES = ['Lead Transferred', 'Project Transferred'];
    public const INVALID_CONTACT_TYPES = ['Number Off', 'Wrong Number', 'Invalid Number'];

    public const STAGES = [
        1 => 'Received',
        2 => 'Contacted',
        3 => 'Visit Scheduled',
        4 => 'Visited',
        5 => 'Booked',
    ];

    protected array $users = [];
    protected array $teams = [];
    protected array $salesManagers = [];

    public function __construct($db)
    {
        $this->db = $db;
    }

    // =====================================================================
    // Period helpers
    // =====================================================================

    /**
     * Resolve date period.
     * 
     * Modes supported:
     * - all / lifetime: Entire database (All Leads view, matching lead-lists)
     * - year:YYYY: Full calendar year (01 Jan to 31 Dec)
     * - custom: Custom start and end dates from $from and $to
     * - YYYY-MM / default: Monthly sales cycle (26th of previous month to 25th of current month)
     */
    public function resolvePeriod(?string $cycle = null, ?int $year = null, ?int $month = null, ?string $from = null, ?string $to = null, ?string $preset = null): array
    {
        $tracker = new TrackerCalculationService($this->db);

        // 0. Explicit Custom Date Range or when from & to are provided
        if ($from && $to && strtotime($from) && strtotime($to) && strtotime($from) <= strtotime($to)) {
            if ($preset === 'custom' || $cycle === 'custom' || (!str_starts_with((string) $cycle, 'preset:') && empty($preset))) {
                $todayStr = date('Y-m-d');
                $yesterdayStr = date('Y-m-d', strtotime('-1 day'));
                $weeklyStr = date('Y-m-d', strtotime('-6 days'));

                $cycleLabel = 'Custom Range';
                $detectedPreset = 'custom';
                $label = date('d M Y', strtotime($from)) . ' – ' . date('d M Y', strtotime($to));

                if ($from === $todayStr && $to === $todayStr) {
                    $cycleLabel = 'Daily (Today)';
                    $detectedPreset = 'today';
                    $label = 'Today (' . date('d M Y') . ')';
                } elseif ($from === $yesterdayStr && $to === $yesterdayStr) {
                    $cycleLabel = 'Yesterday';
                    $detectedPreset = 'yesterday';
                    $label = 'Yesterday (' . date('d M Y', strtotime($yesterdayStr)) . ')';
                } elseif ($from === $weeklyStr && $to === $todayStr) {
                    $cycleLabel = 'Weekly (Last 7 Days)';
                    $detectedPreset = 'weekly';
                    $label = 'Last 7 Days (' . date('d M', strtotime($weeklyStr)) . ' – ' . date('d M Y') . ')';
                }

                return [
                    'type' => 'custom',
                    'preset' => $detectedPreset,
                    'is_all_time' => false,
                    'is_yearly' => false,
                    'is_custom' => true,
                    'year' => (int) date('Y', strtotime($from)),
                    'month' => (int) date('n', strtotime($from)),
                    'start' => $from . ' 00:00:00',
                    'end' => $to . ' 23:59:59',
                    'start_date' => $from,
                    'end_date' => $to,
                    'label' => $label,
                    'cycle_label' => $cycleLabel,
                    'cycle_key' => $detectedPreset !== 'custom' ? ('preset:' . $detectedPreset) : 'custom',
                    'target_month' => substr($from, 0, 7) . '-01',
                ];
            }
        }

        // Normalize preset from cycle string if given as preset:xyz
        if ($cycle && str_starts_with($cycle, 'preset:')) {
            $preset = substr($cycle, 7);
        }

        // Quick Presets: today, yesterday, weekly
        if ($preset === 'today' || $preset === 'daily' || $cycle === 'today') {
            $today = date('Y-m-d');
            return [
                'type' => 'preset',
                'preset' => 'today',
                'is_all_time' => false,
                'is_yearly' => false,
                'is_custom' => true,
                'year' => (int) date('Y'),
                'month' => (int) date('n'),
                'start' => $today . ' 00:00:00',
                'end' => $today . ' 23:59:59',
                'start_date' => $today,
                'end_date' => $today,
                'label' => 'Today (' . date('d M Y') . ')',
                'cycle_label' => 'Daily (Today)',
                'cycle_key' => 'preset:today',
                'target_month' => date('Y-m-01'),
            ];
        }

        if ($preset === 'yesterday' || $cycle === 'yesterday') {
            $yest = date('Y-m-d', strtotime('-1 day'));
            return [
                'type' => 'preset',
                'preset' => 'yesterday',
                'is_all_time' => false,
                'is_yearly' => false,
                'is_custom' => true,
                'year' => (int) date('Y', strtotime($yest)),
                'month' => (int) date('n', strtotime($yest)),
                'start' => $yest . ' 00:00:00',
                'end' => $yest . ' 23:59:59',
                'start_date' => $yest,
                'end_date' => $yest,
                'label' => 'Yesterday (' . date('d M Y', strtotime($yest)) . ')',
                'cycle_label' => 'Yesterday',
                'cycle_key' => 'preset:yesterday',
                'target_month' => substr($yest, 0, 7) . '-01',
            ];
        }

        if ($preset === 'weekly' || $preset === 'week' || $cycle === 'weekly') {
            $startW = date('Y-m-d', strtotime('-6 days'));
            $today = date('Y-m-d');
            return [
                'type' => 'preset',
                'preset' => 'weekly',
                'is_all_time' => false,
                'is_yearly' => false,
                'is_custom' => true,
                'year' => (int) date('Y'),
                'month' => (int) date('n'),
                'start' => $startW . ' 00:00:00',
                'end' => $today . ' 23:59:59',
                'start_date' => $startW,
                'end_date' => $today,
                'label' => 'Last 7 Days (' . date('d M', strtotime($startW)) . ' – ' . date('d M Y') . ')',
                'cycle_label' => 'Weekly (Last 7 Days)',
                'cycle_key' => 'preset:weekly',
                'target_month' => date('Y-m-01'),
            ];
        }

        // 1. Custom date range (from and to)
        if ($from && $to && strtotime($from) && strtotime($to) && strtotime($from) <= strtotime($to)) {
            $todayStr = date('Y-m-d');
            $yesterdayStr = date('Y-m-d', strtotime('-1 day'));
            $weeklyStr = date('Y-m-d', strtotime('-6 days'));

            $cycleLabel = 'Custom Range';
            $detectedPreset = 'custom';
            $label = date('d M Y', strtotime($from)) . ' – ' . date('d M Y', strtotime($to));

            if ($from === $todayStr && $to === $todayStr) {
                $cycleLabel = 'Daily (Today)';
                $detectedPreset = 'today';
                $label = 'Today (' . date('d M Y') . ')';
            } elseif ($from === $yesterdayStr && $to === $yesterdayStr) {
                $cycleLabel = 'Yesterday';
                $detectedPreset = 'yesterday';
                $label = 'Yesterday (' . date('d M Y', strtotime($yesterdayStr)) . ')';
            } elseif ($from === $weeklyStr && $to === $todayStr) {
                $cycleLabel = 'Weekly (Last 7 Days)';
                $detectedPreset = 'weekly';
                $label = 'Last 7 Days (' . date('d M', strtotime($weeklyStr)) . ' – ' . date('d M Y') . ')';
            }

            return [
                'type' => 'custom',
                'preset' => $detectedPreset,
                'is_all_time' => false,
                'is_yearly' => false,
                'is_custom' => true,
                'year' => (int) date('Y', strtotime($from)),
                'month' => (int) date('n', strtotime($from)),
                'start' => $from . ' 00:00:00',
                'end' => $to . ' 23:59:59',
                'start_date' => $from,
                'end_date' => $to,
                'label' => $label,
                'cycle_label' => $cycleLabel,
                'cycle_key' => $detectedPreset !== 'custom' ? ('preset:' . $detectedPreset) : 'custom',
                'target_month' => substr($from, 0, 7) . '-01',
            ];
        }

        // 2. All Time / Lifetime
        if ($cycle === 'all' || $cycle === 'all_time' || $cycle === 'lifetime' || $preset === 'all_time') {
            return [
                'type' => 'all',
                'is_all_time' => true,
                'is_yearly' => false,
                'is_custom' => false,
                'year' => null,
                'month' => null,
                'start' => '2000-01-01 00:00:00',
                'end' => '2099-12-31 23:59:59',
                'start_date' => '2000-01-01',
                'end_date' => date('Y-m-d'),
                'label' => 'All Leads (Lifetime)',
                'cycle_label' => 'All Time',
                'cycle_key' => 'all',
                'target_month' => date('Y-m-01'),
            ];
        }

        // 3. Full Year (e.g. year:2026 or year:2025)
        if (preg_match('/^year:(\d{4})$/', (string) $cycle, $ym)) {
            $y = (int) $ym[1];
            return [
                'type' => 'year',
                'is_all_time' => false,
                'is_yearly' => true,
                'is_custom' => false,
                'year' => $y,
                'month' => null,
                'start' => "$y-01-01 00:00:00",
                'end' => "$y-12-31 23:59:59",
                'start_date' => "$y-01-01",
                'end_date' => "$y-12-31",
                'label' => "01 Jan $y – 31 Dec $y",
                'cycle_label' => "Year $y (Full Year)",
                'cycle_key' => "year:$y",
                'target_month' => "$y-01-01",
            ];
        }

        // 4. Specific Month cycle (e.g. 2026-10)
        if (preg_match('/^(\d{4})-(\d{1,2})$/', (string) $cycle, $mm)) {
            $year = (int) $mm[1];
            $month = (int) $mm[2];
        }

        // 5. Default: Current sales cycle (26th of last month to 25th of current month)
        if (!$year || !$month) {
            $year = (int) date('Y');
            $month = (int) date('n');
            if ((int) date('j') >= 26) {
                $month++;
                if ($month > 12) {
                    $month = 1;
                    $year++;
                }
            }
        }

        $range = $tracker->getDateRange($year, $month);
        $prevM = $month - 1;
        $prevY = $year;
        if ($prevM < 1) {
            $prevM = 12;
            $prevY--;
        }
        $cycleKey = sprintf('%04d-%02d', $year, $month);

        return [
            'type' => 'month',
            'is_all_time' => false,
            'is_yearly' => false,
            'is_custom' => false,
            'year' => $year,
            'month' => $month,
            'start' => $range['start'],
            'end' => $range['end'],
            'start_date' => substr($range['start'], 0, 10),
            'end_date' => substr($range['end'], 0, 10),
            'label' => date('d M', strtotime($range['start'])) . ' – ' . date('d M Y', strtotime($range['end'])),
            'cycle_label' => date('F Y', mktime(0, 0, 0, $month, 1, $year)),
            'cycle_key' => $cycleKey,
            'target_month' => sprintf('%04d-%02d-01', $year, $month),
        ];
    }

    public function cycleOptions(int $count = 12): array
    {
        $opts = [];
        // 0. Quick Presets
        $opts[] = [
            'value' => 'preset:today',
            'label' => 'Today (Daily)',
            'type' => 'preset',
        ];
        $opts[] = [
            'value' => 'preset:yesterday',
            'label' => ' Yesterday',
            'type' => 'preset',
        ];
        $opts[] = [
            'value' => 'preset:weekly',
            'label' => 'Last 7 Days (Weekly)',
            'type' => 'preset',
        ];
        $opts[] = [
            'value' => 'custom',
            'label' => 'Custom Date Range',
            'type' => 'custom',
        ];

        // 1. All Time Option
        $opts[] = [
            'value' => 'all',
            'label' => 'All Leads (Lifetime)',
            'type' => 'all',
        ];

        // 2. Yearly Options (Current year & previous year)
        $curY = (int) date('Y');
        $opts[] = [
            'value' => 'year:' . $curY,
            'label' => 'Year ' . $curY . ' (Full Year)',
            'type' => 'year',
        ];
        $opts[] = [
            'value' => 'year:' . ($curY - 1),
            'label' => 'Year ' . ($curY - 1) . ' (Full Year)',
            'type' => 'year',
        ];

        // 3. Monthly sales cycles (26th of last month to 25th of current month)
        $y = (int) date('Y');
        $m = (int) date('n');
        if ((int) date('j') >= 26) {
            $m++;
            if ($m > 12) {
                $m = 1;
                $y++;
            }
        }
        for ($i = 0; $i < $count; $i++) {
            $val = sprintf('%04d-%02d', $y, $m);
            $prevM = $m - 1;
            $prevY = $y;
            if ($prevM < 1) {
                $prevM = 12;
                $prevY--;
            }
            $cycleDesc = date('F Y', mktime(0, 0, 0, $m, 1, $y)) . ' (26 ' . date('M', mktime(0, 0, 0, $prevM, 1, $prevY)) . ' – 25 ' . date('M', mktime(0, 0, 0, $m, 1, $y)) . ')';
            $opts[] = [
                'value' => $val,
                'label' => $cycleDesc,
                'year' => $y,
                'month' => $m,
                'type' => 'month',
            ];
            $m--;
            if ($m < 1) {
                $m = 12;
                $y--;
            }
        }
        return $opts;
    }

    // =====================================================================
    // Reference data
    // =====================================================================

    public function loadReference(): void
    {
        if (!empty($this->users)) {
            return;
        }

        $teams = [];
        $res = $this->db->query("SELECT id, name, status FROM teams ORDER BY name");
        while ($res && $r = $res->fetch_assoc()) {
            $teams[(int) $r['id']] = ['id' => (int) $r['id'], 'name' => trim($r['name']), 'active' => (int) $r['status'] === 1];
        }
        $this->teams = $teams;

        $sql = "SELECT u.id, u.full_name, u.role_id, u.secondary_role_id, u.photo, r.name AS role_name,
                       COALESCE(NULLIF(u.team_id, 0), NULLIF(e.team_id, 0)) AS team_id,
                       e.employee_status,
                       e.department_id,
                       e.has_emp_record
                FROM users u
                LEFT JOIN roles r ON r.id = u.role_id
                LEFT JOIN (
                    SELECT user_id, 
                           MAX(team_id) AS team_id, 
                           MAX(employee_status) AS employee_status,
                           MAX(department_id) AS department_id,
                           1 AS has_emp_record
                    FROM employees WHERE user_id IS NOT NULL GROUP BY user_id
                ) e ON e.user_id = u.id";
        $res = $this->db->query($sql);
        while ($res && $r = $res->fetch_assoc()) {
            $roleId = (int) $r['role_id'];
            $isSales = in_array($roleId, self::SALES_ROLE_IDS, true) 
                || in_array((int) $r['secondary_role_id'], self::SALES_ROLE_IDS, true)
                || in_array(strtolower(trim((string) ($r['role_name'] ?? ''))), ['cluster head', 'sales manager'], true)
                || (int) ($r['department_id'] ?? 0) === 1;

            $hasEmp = !empty($r['has_emp_record']);
            $empStatus = strtolower(trim((string) $r['employee_status']));

            // Accurate HR status:
            // 1. If employee record exists, an active employee must strictly have employee_status === 'active'.
            // 2. If NO employee record exists (or ID 195 Unknown Sales employee), they are not active HR staff,
            //    they are legacy/unlinked user accounts.
            if ($hasEmp) {
                $isActive = ($empStatus === 'active');
                $statusLabel = $empStatus ?: 'inactive';
            } else {
                $isActive = false;
                $statusLabel = ((int) $r['id'] === 195) ? 'legacy' : 'unlinked';
            }

            $this->users[(int) $r['id']] = [
                'id' => (int) $r['id'],
                'name' => trim((string) $r['full_name']) ?: ('User #' . $r['id']),
                'role_id' => $roleId,
                'role_name' => trim((string) $r['role_name']) ?: ($isSales ? 'Sales Executive' : ''),
                'team_id' => $r['team_id'] ? (int) $r['team_id'] : 0,
                'is_sales' => $isSales,
                'is_leader' => in_array($roleId, [5, 9], true),
                'active' => $isActive,
                'employee_status' => $statusLabel,
                'photo' => $r['photo'],
            ];
        }

        $managers = [];
        $chkSmt = @$this->db->query("SHOW TABLES LIKE 'sales_manager_teams'");
        if ($chkSmt && $chkSmt->num_rows > 0) {
            $smtRes = @$this->db->query(
                "SELECT smt.manager_user_id, smt.team_id, u.full_name
                 FROM sales_manager_teams smt
                 INNER JOIN users u ON u.id = smt.manager_user_id
                 WHERE smt.is_active = 1
                 ORDER BY u.full_name, smt.team_id"
            );
            while ($smtRes && $mr = $smtRes->fetch_assoc()) {
                $mid = (int) $mr['manager_user_id'];
                $tid = (int) $mr['team_id'];
                if ($mid <= 0 || $tid <= 0) {
                    continue;
                }
                if (!isset($managers[$mid])) {
                    $managers[$mid] = [
                        'id' => $mid,
                        'name' => trim((string) $mr['full_name']) ?: ('Manager #' . $mid),
                        'team_ids' => [],
                    ];
                }
                if (!in_array($tid, $managers[$mid]['team_ids'], true)) {
                    $managers[$mid]['team_ids'][] = $tid;
                }
            }
        }
        $this->salesManagers = $managers;
    }

    public function getSalesManagers(): array
    {
        $this->loadReference();
        return $this->salesManagers;
    }

    /**
     * Resolve effective allowed team IDs from team_id and sales_manager_id filters.
     * Returns null when all teams are in scope, or an array of team IDs (possibly empty).
     */
    protected function resolveAllowedTeamIds(?int $teamFilter, ?int $managerFilter): ?array
    {
        if ($managerFilter) {
            $mgrTeamIds = $this->salesManagers[$managerFilter]['team_ids'] ?? [];
            if ($teamFilter) {
                return in_array($teamFilter, $mgrTeamIds, true) ? [$teamFilter] : [];
            }
            return $mgrTeamIds;
        }
        if ($teamFilter) {
            return [$teamFilter];
        }
        return null;
    }

    public function getTeams(): array
    {
        $this->loadReference();
        return $this->teams;
    }

    public function getSalesUsers(): array
    {
        $this->loadReference();
        $list = array_filter($this->users, fn($u) => $u['is_sales']);
        usort($list, fn($a, $b) => strcmp($a['name'], $b['name']));
        return array_values($list);
    }

    public function getProjects(): array
    {
        $res = $this->db->query("SELECT id, name FROM projects WHERE deleted_at IS NULL ORDER BY name");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Bucket key for a given owner (user id) – used to group everything.
     * Returns [teamKey, execKey].
     */
    protected function bucket(?int $userId, ?int $explicitTeamId = null): array
    {
        if ($explicitTeamId && isset($this->teams[$explicitTeamId])) {
            return ['t' . $explicitTeamId, $userId];
        }
        if (!$userId) {
            return ['unassigned', null];
        }
        $u = $this->users[$userId] ?? null;
        if (!$u) {
            return ['unknown_user', null];
        }
        if (!$u['is_sales']) {
            return ['non_sales', $userId];
        }
        if (!$u['team_id'] || !isset($this->teams[$u['team_id']])) {
            return ['no_team', $userId];
        }
        return ['t' . $u['team_id'], $userId];
    }

    protected function teamLabel(string $key): string
    {
        switch ($key) {
            case 'unassigned':
                return 'Unassigned leads';
            case 'unknown_user':
                return 'Owner account missing';
            case 'non_sales':
                return 'Owned by non-sales users';
            case 'no_team':
                return 'Sales users without team';
        }
        $id = (int) substr($key, 1);
        return $this->teams[$id]['name'] ?? ('Team #' . $id);
    }

    // =====================================================================
    // Main builder
    // =====================================================================

    /**
     * @param array $period  from resolvePeriod()
     * @param array $filters ['project_id' => ?int, 'team_id' => ?int, 'executive_id' => ?int]
     */
    public function build(array $period, array $filters): array
    {
        $cacheKey = 'sp_build_' . md5(json_encode([
            (int) ($_SESSION['user']['id'] ?? 0),
            (int) ($_SESSION['user']['role_id'] ?? 0),
            $period,
            $filters,
        ]));
        if (function_exists('tphlFastCacheRemember')) {
            return tphlFastCacheRemember($cacheKey, 45, fn() => $this->buildUncached($period, $filters));
        }
        return $this->buildUncached($period, $filters);
    }

    protected function buildUncached(array $period, array $filters): array
    {
        $this->loadReference();

        $projectId = !empty($filters['project_id']) ? (int) $filters['project_id'] : null;
        $teamFilter = !empty($filters['team_id']) ? (int) $filters['team_id'] : null;
        $managerFilter = !empty($filters['sales_manager_id']) ? (int) $filters['sales_manager_id'] : null;
        $execFilter = !empty($filters['executive_id']) ? (int) $filters['executive_id'] : null;
        $allowedTeamIds = $this->resolveAllowedTeamIds($teamFilter, $managerFilter);

        $start = $period['start'];
        $end = $period['end'];
        $startD = $period['start_date'];
        $endD = $period['end_date'];
        $isAllTime = !empty($period['is_all_time']);
        $today = date('Y-m-d');

        // Bucket filter: does this owner pass team/cluster/executive filters?
        $passes = function (?int $uid, ?int $bTeamId = null) use ($allowedTeamIds, $execFilter): bool {
            if ($execFilter) {
                return $uid === $execFilter;
            }
            if ($allowedTeamIds !== null) {
                if ($bTeamId !== null && $bTeamId > 0) {
                    return in_array($bTeamId, $allowedTeamIds, true);
                }
                return $uid && isset($this->users[$uid]) && in_array($this->users[$uid]['team_id'], $allowedTeamIds, true) && $this->users[$uid]['is_sales'];
            }
            return true;
        };

        $execs = [];   // uid => metrics
        $teamsAgg = []; // teamKey => metrics
        $overall = $this->emptyMetrics();

        $touch = function (string $teamKey, ?int $uid) use (&$execs, &$teamsAgg) {
            if (!isset($teamsAgg[$teamKey])) {
                $teamsAgg[$teamKey] = $this->emptyMetrics();
            }
            if ($uid && !isset($execs[$uid])) {
                $execs[$uid] = $this->emptyMetrics();
            }
        };

        $add = function (?int $uid, string $field, $value = 1, ?int $explicitTeamId = null) use (&$execs, &$teamsAgg, &$overall, $touch) {
            [$teamKey, $execKey] = $this->bucket($uid, $explicitTeamId);
            $touch($teamKey, $execKey);
            $overall[$field] += $value;
            $teamsAgg[$teamKey][$field] += $value;
            if ($execKey) {
                $execs[$execKey][$field] += $value;
            }
        };

        $responseMinutes = ['__all' => []];

        // -----------------------------------------------------------------
        // 1. Cohort funnel: leads received in period (or all active leads if all-time)
        // -----------------------------------------------------------------
        $lCols = $this->getTableColumns('leads');
        $fuCols = $this->getTableColumns('lead_follow_ups');
        $bkCols = $this->getTableColumns('lead_bookings');
        $payCols = $this->getTableColumns('lead_payments');

        $firstContactCol = isset($lCols['first_contacted_at']) ? "l.first_contacted_at" : "NULL AS first_contacted_at";
        $commTypeCol     = isset($lCols['communication_type']) ? "l.communication_type" : "NULL AS communication_type";
        $lastActionCol   = isset($lCols['last_lead_action']) ? "l.last_lead_action" : "NULL AS last_lead_action";
        $callStatusCol   = isset($lCols['call_status']) ? "l.call_status" : "'not_called' AS call_status";
        $leadTypeCol     = isset($lCols['lead_type']) ? "l.lead_type" : "NULL AS lead_type";
        $leadTeamCol     = isset($lCols['team_id']) ? "l.team_id" : "NULL AS team_id";

        $leadsDeleted    = isset($lCols['deleted_at']) ? "l.deleted_at IS NULL" : "1=1";
        $fuDeleted       = isset($fuCols['deleted_at']) ? "WHERE deleted_at IS NULL" : "";
        $bkDeleted       = isset($bkCols['deleted_at']) 
            ? "WHERE b.deleted_at IS NULL AND b.booking_status IN ('booked','completed') AND b.id NOT IN (SELECT booking_id FROM client_refund_requests WHERE status IN ('pending', 'approved', 'refunded'))" 
            : "WHERE b.booking_status IN ('booked','completed') AND b.id NOT IN (SELECT booking_id FROM client_refund_requests WHERE status IN ('pending', 'approved', 'refunded'))";
        $payTrashed      = isset($payCols['is_trashed']) ? "AND COALESCE(p.is_trashed, 0) = 0" : "";
        $payVerified     = isset($payCols['verification_status']) ? "AND p.verification_status = 'verified'" : "";

        $qual = $this->inList(self::QUALIFIED_STATUSES);
        $invalid = $this->inList(self::INVALID_CONTACT_TYPES);
        $projSqlL = $projectId ? " AND l.project_id = " . $projectId : "";
        $isOverviewScope = empty($filters['executive_id']);
        $dateColL = 'l.created_at';
        $autoSqlL = (isset($lCols['is_automated']) && isset($lCols['distribute'])) ? " AND NOT (l.is_automated = 1 AND l.distribute = 0)" : "";
        $dateSqlL = ($isAllTime ? "" : " AND $dateColL BETWEEN '$start' AND '$end'") . $autoSqlL;

        $sql = "
            SELECT l.id, l.assigned_id, $leadTeamCol, l.assigned_at, l.created_at,
                   $firstContactCol,
                   $callStatusCol,
                   $commTypeCol,
                   $leadTypeCol,
                   $lastActionCol,
                   COALESCE(fu.fu_count, 0) AS fu_count,
                   COALESCE(fu.f_valid, 0) AS f_valid,
                   COALESCE(fu.f_qual, 0) AS f_qual,
                   COALESCE(fu.f_vsched, 0) AS f_vsched,
                   COALESCE(fu.f_vdone, 0) AS f_vdone,
                   COALESCE(fu.f_nego, 0) AS f_nego,
                    COALESCE(fu.f_no_resp, 0) AS f_no_resp,
                   fu.first_fu_at,
                   COALESCE(bk.booked, 0) AS booked,
                   COALESCE(bk.confirmed, 0) AS confirmed
            FROM leads l
            LEFT JOIN (
                SELECT lead_id,
                       COUNT(*) AS fu_count,
                       MIN(created_at) AS first_fu_at,
                       MAX(follow_up_type NOT IN ($invalid)) AS f_valid,
                       MAX(lead_status IN ($qual)) AS f_qual,
                       MAX(next_action = 'site visit' OR visit_status = 'Scheduled' OR lead_status IN ('Visit Scheduled', 'Visit Completed', 'Will Visit', 'Visited')) AS f_vsched,
                       MAX(visit_status = 'Conducted' OR lead_status IN ('Visit Completed', 'Visited') OR follow_up_type IN ('visit','Face To Face')) AS f_vdone,
                       MAX(next_action = 'booking') AS f_nego,
                        MAX(lead_status = 'No Response' OR call_outcome IN ('No Response', 'Number Off / Switched Off', 'Wrong Number') OR follow_up_type IN ('Number Off', 'Wrong Number', 'Invalid Number') OR LOWER(follow_up_type) LIKE '%wrong%' OR LOWER(follow_up_type) LIKE '%invalid%' OR LOWER(follow_up_type) LIKE '%number off%' OR LOWER(lead_status) LIKE '%no response%') AS f_no_resp
                FROM lead_follow_ups
                $fuDeleted
                GROUP BY lead_id
            ) fu ON fu.lead_id = l.id
            LEFT JOIN (
                SELECT b.lead_id, 1 AS booked,
                       MAX(CASE WHEN p.id IS NOT NULL THEN 1 ELSE 0 END) AS confirmed
                FROM lead_bookings b
                LEFT JOIN lead_payments p ON p.booking_id = b.id
                     $payTrashed
                     $payVerified
                $bkDeleted
                GROUP BY b.lead_id
            ) bk ON bk.lead_id = l.id
            WHERE $leadsDeleted
              $dateSqlL
              $projSqlL
        ";
        $res = $this->db->query($sql);
        if (!$res) {
            error_log("SalesPerformanceService cohort query error: " . $this->db->error . " | Falling back to safe query");
            // Ultra safe fallback: guarantees lead numbers are never 0
            $fallbackSql = "SELECT l.id, l.assigned_id, $leadTeamCol, l.created_at, l.assigned_at, 'not_called' AS call_status,
                                   NULL AS first_contacted_at, NULL AS communication_type, NULL AS lead_type, NULL AS last_lead_action,
                                   0 AS fu_count, 0 AS f_valid, 0 AS f_qual, 0 AS f_vsched, 0 AS f_vdone, 0 AS f_nego, 0 AS f_no_resp,
                                   NULL AS first_fu_at, 0 AS booked, 0 AS confirmed
                            FROM leads l
                            WHERE $leadsDeleted $dateSqlL $projSqlL";
            $res = $this->db->query($fallbackSql);
        }
        $cohortGaps = ['booked_without_visit' => 0, 'contacted_no_timestamp' => 0, 'no_assigned_at' => 0];
        while ($res && $r = $res->fetch_assoc()) {
            $uid = $r['assigned_id'] ? (int) $r['assigned_id'] : null;
            $fallbackTeamId = (!$uid && !empty($r['team_id'])) ? (int) $r['team_id'] : null;
            if (!$passes($uid, $fallbackTeamId)) {
                continue;
            }

            $leadType = (string) $r['lead_type'];
            $isBooked = ($r['last_lead_action'] === 'booked') || ((int) $r['booked'] === 1);
            $isVisited = $isBooked || in_array($leadType, ['Visit Completed', 'Visited'], true) || ($r['last_lead_action'] === 'visited') || ((int) $r['f_vdone'] === 1);
            $isWillVisit = $isVisited || in_array($leadType, ['Visit Scheduled', 'Visit Completed', 'Will Visit', 'Visited', 'Sold'], true) || ((int) $r['f_vsched'] === 1);
            $isContacted = $isWillVisit || !empty($r['first_contacted_at']) || ((int) $r['fu_count'] > 0)
                || in_array($r['call_status'], ['called', 'received'], true)
                || in_array(strtolower((string) $r['last_lead_action']), ['contacted', 'follow up', 'visited', 'booked'], true)
                || (!empty($r['communication_type']) && strtolower((string) $r['communication_type']) !== 'not select');

            $vdone = $isVisited;
            $booked = $isBooked;

            // 5 Funnel stages: 1. Received -> 2. Contacted -> 3. Visit Scheduled -> 4. Visited -> 5. Booked
            $stage = 1;
            if ($isContacted) $stage = 2;
            if ($isWillVisit) $stage = 3;
            if ($isVisited) $stage = 4;
            if ($isBooked) $stage = 5;

            for ($s = 1; $s <= $stage; $s++) {
                $add($uid, 'stage_' . $s, 1, $fallbackTeamId);
            }
            if (!$isContacted) {
                $add($uid, 'uncontacted', 1, $fallbackTeamId);
            }
            $isNoResponse = ($leadType === 'No Response')
                || ($r['call_status'] === 'not_received')
                || ((int) $r['f_no_resp'] === 1);
            if ($isNoResponse) {
                $add($uid, 'no_response', 1, $fallbackTeamId);
            }
            if ($uid) {
                $add($uid, 'assigned_leads');
            }
            if ((int) $r['fu_count'] > 0 && (int) $r['f_valid'] === 0) {
                $add($uid, 'invalid_numbers', 1, $fallbackTeamId);
            }
            if ($booked && !$vdone) {
                $cohortGaps['booked_without_visit']++;
            }
            if ($isContacted && empty($r['first_contacted_at']) && (int) $r['fu_count'] === 0) {
                $cohortGaps['contacted_no_timestamp']++;
            }
            if ($uid && empty($r['assigned_at'])) {
                $cohortGaps['no_assigned_at']++;
            }

            // First response time (only reliable when both timestamps exist & ordered)
            $firstTouch = $r['first_contacted_at'] ?: $r['first_fu_at'];
            if ($uid && $r['assigned_at'] && $firstTouch && strtotime($firstTouch) >= strtotime($r['assigned_at'])) {
                $mins = (strtotime($firstTouch) - strtotime($r['assigned_at'])) / 60;
                $responseMinutes['__all'][] = $mins;
                $responseMinutes[$uid][] = $mins;
                [$tk] = $this->bucket($uid);
                $responseMinutes['team:' . $tk][] = $mins;
                if ($mins <= 1440) {
                    $add($uid, 'contacted_24h');
                }
                $add($uid, 'response_samples');
            }
        }

        // -----------------------------------------------------------------
        // 2. Follow-up activity inside period (credited to who logged it)
        // -----------------------------------------------------------------
        $projJoin = $projectId ? " AND l.project_id = " . $projectId : "";
        $dateSqlF = $isAllTime ? "" : " AND f.created_at BETWEEN '$start' AND '$end'";
        $sql = "
            SELECT f.created_by AS uid,
                   COUNT(*) AS calls,
                   COUNT(DISTINCT f.lead_id) AS leads_followed,
                   COUNT(DISTINCT CASE WHEN f.visit_status = 'Conducted' OR f.lead_status IN ('Visit Completed', 'Visited') OR f.follow_up_type IN ('visit','Face To Face') THEN f.lead_id END) AS visits_done,
                   COUNT(DISTINCT CASE WHEN f.next_action = 'site visit' OR f.visit_status = 'Scheduled' THEN f.lead_id END) AS visits_planned,
                   SUM(CASE WHEN f.call_outcome = 'Connected' THEN 1 ELSE 0 END) AS connected_calls,
                   SUM(CASE WHEN f.call_outcome = 'Connected' THEN COALESCE(f.talk_time_seconds, 0) ELSE 0 END) AS talk_time_seconds,
                   COUNT(DISTINCT CASE WHEN f.visit_status = 'Conducted' AND f.visit_type = 'Self Visit' THEN COALESCE(f.visit_code, CONCAT('id-', f.id)) END) AS self_visits_done,
                   COUNT(DISTINCT CASE WHEN f.visit_status = 'Conducted' AND f.visit_type = 'Collaboration Visit' THEN COALESCE(f.visit_code, CONCAT('id-', f.id)) END) AS collab_visits_done,
                   SUM(CASE WHEN f.presentation_status = 'Conducted' THEN 1 ELSE 0 END) AS online_pres_conducted,
                   SUM(CASE WHEN f.presentation_offered = 'Yes' THEN 1 ELSE 0 END) AS online_pres_offered
            FROM lead_follow_ups f
            JOIN leads l ON l.id = f.lead_id AND l.deleted_at IS NULL
            WHERE f.deleted_at IS NULL $dateSqlF $projJoin
            GROUP BY f.created_by
        ";
        $res = $this->db->query($sql);
        while ($res && $r = $res->fetch_assoc()) {
            $uid = (int) $r['uid'] ?: null;
            if (!$passes($uid)) {
                continue;
            }
            $add($uid, 'follow_ups', (int) $r['calls']);
            $add($uid, 'leads_followed', (int) $r['leads_followed']);
            $add($uid, 'visits_done', (int) $r['visits_done']);
            $add($uid, 'visits_planned', (int) $r['visits_planned']);
            $add($uid, 'connected_calls', (int) $r['connected_calls']);
            $add($uid, 'talk_time_seconds', (int) $r['talk_time_seconds']);
            $add($uid, 'self_visits_done', (int) $r['self_visits_done']);
            $add($uid, 'collab_visits_done', (int) $r['collab_visits_done']);
            $add($uid, 'online_pres_conducted', (int) $r['online_pres_conducted']);
            $add($uid, 'online_pres_offered', (int) $r['online_pres_offered']);
        }

        // Daily follow-up trend (for overview sparkline)
        $trend = [];
        $trendDateSql = $isAllTime ? " AND f.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)" : " AND f.created_at BETWEEN '$start' AND '$end'";
        $sql = "
            SELECT DATE(f.created_at) d, f.created_by uid, COUNT(*) c
            FROM lead_follow_ups f
            JOIN leads l ON l.id = f.lead_id AND l.deleted_at IS NULL
            WHERE f.deleted_at IS NULL $trendDateSql $projJoin
            GROUP BY d, uid
        ";
        $res = $this->db->query($sql);
        while ($res && $r = $res->fetch_assoc()) {
            if (!$passes((int) $r['uid'] ?: null)) {
                continue;
            }
            $trend[$r['d']] = ($trend[$r['d']] ?? 0) + (int) $r['c'];
        }

        // -----------------------------------------------------------------
        // 3. Bookings in period (credited to sales_by_id, fallback owner)
        // -----------------------------------------------------------------
        $projB = $projectId ? " AND b.project_id = " . $projectId : "";
        $dateSqlB = $isAllTime ? "" : " AND b.booking_date BETWEEN '$startD' AND '$endD'";
        $sql = "
            SELECT b.id, b.lead_id, b.project_id, b.flat_id, b.agreement_value, b.booking_date, b.uploaded_from,
                   COALESCE(b.team_id, l.team_id) AS b_team_id,
                   f.price_value, f.land_share_value, f.booking_money, f.registration_money,
                   COALESCE(
                       NULLIF(f.land_share_value, 0),
                       NULLIF(COALESCE(f.booking_money, 0) + COALESCE(f.registration_money, 0), 0),
                       0
                   ) AS calc_land_share,
                   COALESCE(f.price_value, 0) AS calc_flat_val,
                   COALESCE(NULLIF(b.sales_by_id, 0), l.assigned_id) AS uid,
                   EXISTS (SELECT 1 FROM lead_payments p WHERE p.booking_id = b.id AND COALESCE(p.is_trashed,0) = 0
                           AND p.verification_status = 'verified') AS confirmed,
                   (SELECT COALESCE(SUM(p.amount), 0) FROM lead_payments p WHERE p.booking_id = b.id AND COALESCE(p.is_trashed,0)=0 AND COALESCE(p.is_emi_discount,0)=0) AS b_cashin_amt,
                   (SELECT COUNT(p.id) FROM lead_payments p WHERE p.booking_id = b.id AND COALESCE(p.is_trashed,0)=0 AND COALESCE(p.is_emi_discount,0)=0) AS b_cashin_cnt,
                   (SELECT COALESCE(SUM(p.amount), 0) FROM lead_payments p WHERE p.booking_id = b.id AND COALESCE(p.is_trashed,0)=0 AND COALESCE(p.is_emi_discount,0)=0 AND p.verification_status = 'verified' AND p.payment_status IN ('paid','partially_paid')) AS b_verified_amt,
                   (SELECT COUNT(p.id) FROM lead_payments p WHERE p.booking_id = b.id AND COALESCE(p.is_trashed,0)=0 AND COALESCE(p.is_emi_discount,0)=0 AND p.verification_status = 'verified' AND p.payment_status IN ('paid','partially_paid')) AS b_verified_cnt,
                   p.name AS project_name
            FROM lead_bookings b
            JOIN leads l ON l.id = b.lead_id
            LEFT JOIN flats f ON f.id = b.flat_id
            LEFT JOIN projects p ON p.id = b.project_id
            WHERE b.deleted_at IS NULL AND b.booking_status IN ('booked','completed')
              AND b.id NOT IN (SELECT booking_id FROM client_refund_requests WHERE status IN ('pending', 'approved', 'refunded'))
              $dateSqlB $projB
        ";
        $projectsAgg = [];
        $res = $this->db->query($sql);
        while ($res && $r = $res->fetch_assoc()) {
            $uid = $r['uid'] ? (int) $r['uid'] : null;
            $bTeamId = $r['b_team_id'] ? (int) $r['b_team_id'] : null;
            if (!$passes($uid, $bTeamId)) {
                continue;
            }
            $landVal = (float) $r['calc_land_share'];
            $flatVal = (float) $r['calc_flat_val'];
            $cashinAmt = (float) $r['b_cashin_amt'];
            $cashinCnt = (int) $r['b_cashin_cnt'];
            $verAmt = (float) $r['b_verified_amt'];
            $verCnt = (int) $r['b_verified_cnt'];

            $add($uid, 'bookings', 1, $bTeamId);
            $add($uid, 'booking_value', $landVal, $bTeamId);
            $add($uid, 'land_share_value', $landVal, $bTeamId);
            $add($uid, 'flat_value', $flatVal, $bTeamId);
            $add($uid, 'booking_cashin_total', $cashinAmt, $bTeamId);
            $add($uid, 'booking_cashin_count', $cashinCnt, $bTeamId);
            $add($uid, 'booking_cashin_verified', $verAmt, $bTeamId);
            $add($uid, 'booking_verified_trx_count', $verCnt, $bTeamId);

            if ((int) $r['confirmed'] === 1) {
                $add($uid, 'confirmed_sales', 1, $bTeamId);
                $add($uid, 'confirmed_value', $landVal, $bTeamId);
            }
            $pid = (int) $r['project_id'];
            if (!isset($projectsAgg[$pid])) {
                $projectsAgg[$pid] = ['id' => $pid, 'name' => $r['project_name'] ?: 'Unknown project', 'leads' => 0, 'bookings' => 0, 'confirmed' => 0, 'value' => 0.0, 'flat_value' => 0.0, 'cashin' => 0.0, 'verified' => 0.0];
            }
            $projectsAgg[$pid]['bookings']++;
            $projectsAgg[$pid]['confirmed'] += (int) $r['confirmed'];
            $projectsAgg[$pid]['value'] += $landVal;
            $projectsAgg[$pid]['flat_value'] = ($projectsAgg[$pid]['flat_value'] ?? 0.0) + $flatVal;
            $projectsAgg[$pid]['cashin'] = ($projectsAgg[$pid]['cashin'] ?? 0.0) + $cashinAmt;
            $projectsAgg[$pid]['verified'] = ($projectsAgg[$pid]['verified'] ?? 0.0) + $verAmt;
        }

        // Leads per project in cohort (for project table)
        $sql = "
            SELECT l.project_id, l.assigned_id, COUNT(*) c, p.name
            FROM leads l LEFT JOIN projects p ON p.id = l.project_id
            WHERE l.deleted_at IS NULL $dateSqlL $projSqlL
            GROUP BY l.project_id, l.assigned_id
        ";
        $res = $this->db->query($sql);
        while ($res && $r = $res->fetch_assoc()) {
            if (!$passes($r['assigned_id'] ? (int) $r['assigned_id'] : null)) {
                continue;
            }
            $pid = (int) $r['project_id'];
            if (!isset($projectsAgg[$pid])) {
                $projectsAgg[$pid] = ['id' => $pid, 'name' => $r['name'] ?: 'No project selected', 'leads' => 0, 'bookings' => 0, 'confirmed' => 0, 'value' => 0.0];
            }
            $projectsAgg[$pid]['leads'] += (int) $r['c'];
        }

        // -----------------------------------------------------------------
        // 4. Collections in period (verified money, by payment_date)
        // -----------------------------------------------------------------
        $dateSqlP = $isAllTime ? "" : " AND p.payment_date BETWEEN '$startD' AND '$endD'";
        $newBookingCond = $isAllTime ? "1=1" : "b.booking_date BETWEEN '$startD' AND '$endD'";
        $sql = "
            SELECT COALESCE(NULLIF(b.sales_by_id, 0), l.assigned_id) AS uid, 
                   COALESCE(b.team_id, l.team_id) AS b_team_id,
                   SUM(CASE WHEN p.verification_status = 'verified' AND p.payment_status IN ('paid','partially_paid') THEN p.amount ELSE 0 END) AS amt,
                   SUM(p.amount) AS amt_gross,
                   SUM(CASE WHEN $newBookingCond AND p.verification_status = 'verified' AND p.payment_status IN ('paid','partially_paid') THEN p.amount ELSE 0 END) AS amt_new,
                   SUM(CASE WHEN NOT ($newBookingCond) AND p.verification_status = 'verified' AND p.payment_status IN ('paid','partially_paid') THEN p.amount ELSE 0 END) AS amt_prev
            FROM lead_payments p
            JOIN lead_bookings b ON b.id = p.booking_id AND b.deleted_at IS NULL AND b.booking_status IN ('booked','completed')
            JOIN leads l ON l.id = b.lead_id
            WHERE COALESCE(p.is_trashed, 0) = 0
              AND COALESCE(p.is_emi_discount, 0) = 0
              $dateSqlP $projB
            GROUP BY uid, b_team_id
        ";
        $res = $this->db->query($sql);
        while ($res && $r = $res->fetch_assoc()) {
            $uid = $r['uid'] ? (int) $r['uid'] : null;
            $bTeamId = $r['b_team_id'] ? (int) $r['b_team_id'] : null;
            if (!$passes($uid, $bTeamId)) {
                continue;
            }
            $add($uid, 'collection', (float) $r['amt'], $bTeamId);
            $add($uid, 'collection_gross', (float) ($r['amt_gross'] ?? 0), $bTeamId);
            $add($uid, 'collection_new', (float) ($r['amt_new'] ?? 0), $bTeamId);
            $add($uid, 'collection_prev', (float) ($r['amt_prev'] ?? 0), $bTeamId);
        }

        // -----------------------------------------------------------------
        // 5. Onboarded clients in period
        // -----------------------------------------------------------------
        $projO = $projectId ? " AND COALESCE(o.project_id, l.project_id) = " . $projectId : "";
        $dateSqlO = $isAllTime ? "" : " AND o.created_at BETWEEN '$start' AND '$end'";
        $sql = "
            SELECT COALESCE(
                       NULLIF((SELECT b.sales_by_id FROM lead_bookings b
                               WHERE b.id = o.lead_booking_id
                                  OR (o.lead_booking_id IS NULL AND b.lead_id = o.lead_id AND b.deleted_at IS NULL)
                               ORDER BY b.id LIMIT 1), 0),
                       l.assigned_id) AS uid,
                   COUNT(*) AS c
            FROM onboard_clients o
            JOIN leads l ON l.id = o.lead_id
            WHERE 1=1 $dateSqlO $projO
            GROUP BY uid
        ";
        
        $res = $this->db->query($sql);
        while ($res && $r = $res->fetch_assoc()) {
            $uid = $r['uid'] ? (int) $r['uid'] : null;
            if (!$passes($uid)) {
                continue;
            }
            $add($uid, 'onboarded', (int) $r['c']);
        }

        // -----------------------------------------------------------------
        // 6. Live work queue (as of today, all owned open leads)
        // -----------------------------------------------------------------
        $closed = $this->inList(array_merge(self::DROPPED_STATUSES, self::TRANSFERRED_STATUSES, ['Sold']));
        $scopedUidsSql = '';
        $hasScopedUids = true;
        if ($execFilter) {
            $scopedUidsSql = ' AND l.assigned_id = ' . (int) $execFilter;
        } elseif ($allowedTeamIds !== null) {
            $uIds = [];
            foreach ($this->users as $uKey => $uInfo) {
                if (!empty($uInfo['is_sales']) && in_array((int) $uInfo['team_id'], $allowedTeamIds, true)) {
                    $uIds[] = (int) $uKey;
                }
            }
            if (empty($uIds)) {
                $hasScopedUids = false;
            } else {
                $scopedUidsSql = ' AND l.assigned_id IN (' . implode(',', $uIds) . ')';
            }
        }

        if ($hasScopedUids) {
            $sql = "
                SELECT l.assigned_id AS uid,
                       SUM(lf.next_follow_up_date < '$today') AS overdue,
                       SUM(lf.next_follow_up_date = '$today') AS due_today,
                       SUM(CASE WHEN lf.next_follow_up_date = '$today' AND done.lead_id IS NOT NULL THEN 1 ELSE 0 END) AS today_completed,
                       SUM(CASE WHEN lf.next_follow_up_date = '$today' AND done.lead_id IS NULL THEN 1 ELSE 0 END) AS today_incomplete,
                       SUM(lf.next_action = 'site visit' AND lf.next_follow_up_date BETWEEN '$today' AND DATE_ADD('$today', INTERVAL 7 DAY)) AS upcoming_visits
                FROM leads l
                JOIN (
                    SELECT f.lead_id, f.next_follow_up_date, f.next_action
                    FROM lead_follow_ups f
                    JOIN (SELECT lead_id, MAX(id) AS mid FROM lead_follow_ups WHERE deleted_at IS NULL GROUP BY lead_id) m ON m.mid = f.id
                ) lf ON lf.lead_id = l.id
                LEFT JOIN (
                    SELECT DISTINCT lead_id 
                    FROM lead_follow_ups 
                    WHERE ((created_at >= '$today 00:00:00' AND created_at <= '$today 23:59:59') OR follow_up_date = '$today')
                      AND deleted_at IS NULL
                ) done ON done.lead_id = l.id
                WHERE l.deleted_at IS NULL AND l.assigned_id > 0
                  $scopedUidsSql
                  AND COALESCE(l.lead_type, '') NOT IN ($closed)
                  AND NOT EXISTS (SELECT 1 FROM lead_bookings b WHERE b.lead_id = l.id AND b.deleted_at IS NULL AND b.booking_status IN ('booked','completed'))
                  $projSqlL
                GROUP BY l.assigned_id
            ";
            $res = $this->db->query($sql);
            while ($res && $r = $res->fetch_assoc()) {
                $uid = (int) $r['uid'];
                if (!$passes($uid)) {
                    continue;
                }
                $add($uid, 'overdue', (int) $r['overdue']);
                $add($uid, 'due_today', (int) $r['due_today']);
                $add($uid, 'today_followups_total', (int) $r['due_today']);
                $add($uid, 'today_followups_completed', (int) $r['today_completed']);
                $add($uid, 'today_followups_incomplete', (int) $r['today_incomplete']);
                $add($uid, 'upcoming_visits', (int) $r['upcoming_visits']);
            }

            // Uncontacted backlog older than 24h (all time, open leads)
            $firstContactNullCond = isset($lCols['first_contacted_at']) ? "AND l.first_contacted_at IS NULL" : "";
            $sql = "
                SELECT l.assigned_id AS uid, COUNT(*) AS c
                FROM leads l
                WHERE l.deleted_at IS NULL AND l.assigned_id > 0
                  $scopedUidsSql
                  $firstContactNullCond
                  AND COALESCE(l.call_status, 'not_called') = 'not_called'
                  AND COALESCE(l.lead_type, '') NOT IN ($closed)
                  AND COALESCE(l.assigned_at, l.created_at) < DATE_SUB(NOW(), INTERVAL 24 HOUR)
                  AND NOT EXISTS (SELECT 1 FROM lead_follow_ups f WHERE f.lead_id = l.id AND f.deleted_at IS NULL)
                  $projSqlL
                GROUP BY l.assigned_id
            ";
            $res = $this->db->query($sql);
            while ($res && $r = $res->fetch_assoc()) {
                $uid = (int) $r['uid'];
                if (!$passes($uid)) {
                    continue;
                }
                $add($uid, 'backlog_uncontacted', (int) $r['c']);
            }
        }

        // -----------------------------------------------------------------
        // 7. Targets (sales_targets for the cycle month or multi-month range)
        // -----------------------------------------------------------------
        $startMonth = substr($period['start_date'] ?? date('Y-m-d'), 0, 7) . '-01';
        $endMonth = substr($period['end_date'] ?? date('Y-m-d'), 0, 7) . '-01';
        if ($startMonth === $endMonth) {
            $monthSql = "month = '" . $this->db->real_escape_string($startMonth) . "'";
        } else {
            $monthSql = "month BETWEEN '" . $this->db->real_escape_string($startMonth) . "' AND '" . $this->db->real_escape_string($endMonth) . "'";
        }
        $res = $this->db->query("SELECT sales_user_id, SUM(booking_target) AS booking_target, SUM(site_visit_target) AS site_visit_target, SUM(booking_value_target) AS booking_value_target FROM sales_targets WHERE $monthSql GROUP BY sales_user_id");
        while ($res && $r = $res->fetch_assoc()) {
            $uid = (int) $r['sales_user_id'];
            if (!$passes($uid)) {
                continue;
            }
            $add($uid, 'target_bookings', (int) $r['booking_target']);
            $add($uid, 'target_visits', (int) $r['site_visit_target']);
            $add($uid, 'target_value', (float) $r['booking_value_target']);
        }

        // -----------------------------------------------------------------
        // 8. Leads sitting under a team but not assigned to any executive
        // -----------------------------------------------------------------
        $teamUnassigned = [];
        $sql = "
            SELECT team_id,
                   COUNT(*) AS total_unassigned,
                   SUM(CASE WHEN 1=1 $dateSqlL THEN 1 ELSE 0 END) AS period_unassigned
            FROM leads l
            WHERE l.deleted_at IS NULL AND (l.assigned_id IS NULL OR l.assigned_id = 0) AND l.team_id > 0 $projSqlL
            GROUP BY l.team_id
        ";
        $res = $this->db->query($sql);
        while ($res && $r = $res->fetch_assoc()) {
            $tid = (int) $r['team_id'];
            $teamUnassigned[$tid] = [
                'period' => (int) $r['period_unassigned'],
                'total' => (int) $r['total_unassigned'],
            ];
        }

        // -----------------------------------------------------------------
        // 9. Make sure every in-scope sales user appears (even with zero)
        // -----------------------------------------------------------------
        foreach ($this->users as $u) {
            if (!$u['is_sales']) {
                continue;
            }
            if (!$passes($u['id'])) {
                continue;
            }
            [$tk, $ek] = $this->bucket($u['id']);
            $touch($tk, $ek);
        }

        // -----------------------------------------------------------------
        // Finalise
        // -----------------------------------------------------------------
        $overall = $this->derive($overall, $responseMinutes['__all']);

        $execRows = [];
        $activeExecRows = [];
        $inactiveExecRows = [];

        foreach ($execs as $uid => $m) {
            $u = $this->users[$uid] ?? null;
            if (!$u || !$u['is_sales']) {
                continue;
            }
            [$tk] = $this->bucket($uid);
            $row = $this->derive($m, $responseMinutes[$uid] ?? []);
            $row['id'] = $uid;
            $row['name'] = $u['name'] ?? ('User #' . $uid);
            $row['role'] = $u['role_name'] ?? '';
            $row['is_leader'] = $u['is_leader'] ?? false;
            $row['active'] = $u['active'] ?? false;
            $row['employee_status'] = $u['employee_status'] ?? 'active';
            $row['is_sales'] = $u['is_sales'] ?? false;
            $row['photo'] = $u['photo'] ?? null;
            $row['team_key'] = $tk;
            $row['team_name'] = $this->teamLabel($tk);

            if ($row['active']) {
                $activeExecRows[] = $row;
            } else {
                $inactiveExecRows[] = $row;
            }
            $execRows[] = $row;
        }

        $sortFn = fn($a, $b) => [$b['confirmed_sales'], $b['bookings'], $b['stage_1']] <=> [$a['confirmed_sales'], $a['bookings'], $a['stage_1']];
        usort($activeExecRows, $sortFn);
        usort($inactiveExecRows, $sortFn);
        usort($execRows, $sortFn);

        $teamRows = [];
        foreach ($teamsAgg as $key => $m) {
            $row = $this->derive($m, $responseMinutes['team:' . $key] ?? []);
            $row['key'] = $key;
            $row['name'] = $this->teamLabel($key);
            $row['is_real_team'] = str_starts_with($key, 't');
            $row['team_id'] = $row['is_real_team'] ? (int) substr($key, 1) : null;
            $row['unassigned_by_leader'] = $row['team_id'] && isset($teamUnassigned[$row['team_id']]) ? $teamUnassigned[$row['team_id']]['period'] : 0;
            $row['unassigned_by_leader_total'] = $row['team_id'] && isset($teamUnassigned[$row['team_id']]) ? $teamUnassigned[$row['team_id']]['total'] : 0;
            $members = array_values(array_filter($execRows, fn($e) => $e['team_key'] === $key));
            $row['member_count'] = count(array_filter($members, fn($e) => $e['active'] && $e['is_sales']));
            $row['leaders'] = array_values(array_map(fn($e) => $e['name'], array_filter($members, fn($e) => $e['is_leader'] && $e['active'])));
            $row['members'] = array_map(fn($e) => $e['id'], $members);
            $teamRows[] = $row;
        }
        usort($teamRows, function ($a, $b) {
            if ($a['is_real_team'] !== $b['is_real_team']) {
                return $a['is_real_team'] ? -1 : 1;
            }
            return [$b['confirmed_sales'], $b['bookings'], $b['stage_1']] <=> [$a['confirmed_sales'], $a['bookings'], $a['stage_1']];
        });

        $projectRows = array_values($projectsAgg);
        usort($projectRows, fn($a, $b) => [$b['bookings'], $b['leads']] <=> [$a['bookings'], $a['leads']]);

        ksort($trend);
        $trendSeries = [];
        $tFrom = $isAllTime ? strtotime('-29 days') : strtotime($startD);
        $tTo = $isAllTime ? strtotime($today) : min(strtotime($endD), strtotime($today));
        for ($d = $tFrom; $d <= $tTo; $d += 86400) {
            $k = date('Y-m-d', $d);
            $trendSeries[] = ['date' => $k, 'count' => $trend[$k] ?? 0];
        }

        return [
            'overall' => $overall,
            'teams' => $teamRows,
            'executives' => $activeExecRows,
            'inactive_executives' => $inactiveExecRows,
            'all_executives' => $execRows,
            'projects' => array_slice($projectRows, 0, 12),
            'trend' => $trendSeries,
            'cohort_gaps' => $cohortGaps,
            'stages' => self::STAGES,
        ];
    }

    protected function emptyMetrics(): array
    {
        $m = [
            'assigned_leads' => 0, 'uncontacted' => 0, 'no_response' => 0, 'invalid_numbers' => 0,
            'contacted_24h' => 0, 'response_samples' => 0,
            'follow_ups' => 0, 'leads_followed' => 0, 'visits_done' => 0, 'visits_planned' => 0,
            'connected_calls' => 0, 'talk_time_seconds' => 0, 'self_visits_done' => 0, 'collab_visits_done' => 0,
            'online_pres_conducted' => 0, 'online_pres_offered' => 0,
            'bookings' => 0, 'booking_value' => 0.0, 'confirmed_sales' => 0, 'confirmed_value' => 0.0,
            'collection' => 0.0, 'collection_gross' => 0.0, 'collection_new' => 0.0, 'collection_prev' => 0.0, 'onboarded' => 0,
            'flat_value' => 0.0, 'land_share_value' => 0.0, 'booking_cashin_total' => 0.0, 'booking_cashin_count' => 0, 'booking_cashin_verified' => 0.0, 'booking_verified_trx_count' => 0,
            'overdue' => 0, 'due_today' => 0, 'today_followups_total' => 0, 'today_followups_completed' => 0, 'today_followups_incomplete' => 0,
            'upcoming_visits' => 0, 'backlog_uncontacted' => 0,
            'target_bookings' => 0, 'target_visits' => 0, 'target_value' => 0.0,
        ];
        foreach (array_keys(self::STAGES) as $s) {
            $m['stage_' . $s] = 0;
        }
        return $m;
    }

    protected function derive(array $m, array $responseMinutes): array
    {
        $recv = $m['stage_1'];
        $m['contact_rate'] = $recv ? round($m['stage_2'] / $recv * 100, 1) : 0;
        $m['no_response_rate'] = $recv ? round(($m['no_response'] ?? 0) / $recv * 100, 1) : 0;
        $m['will_visit_rate'] = $recv ? round($m['stage_3'] / $recv * 100, 1) : 0;
        $m['visit_rate'] = $recv ? round($m['stage_4'] / $recv * 100, 1) : 0;
        $m['lead_to_booking'] = $recv ? round($m['stage_5'] / $recv * 100, 2) : 0;
        $m['conversion_rate'] = $recv ? round($m['bookings'] / max(1, $recv) * 100, 2) : 0;
        $m['lead_to_sale'] = $recv ? round($m['confirmed_sales'] / max(1, $recv) * 100, 2) : 0;
        $m['visit_to_sale'] = $m['visits_done'] ? round($m['bookings'] / $m['visits_done'] * 100, 1) : 0;
        $m['contacted_24h_rate'] = $m['response_samples'] ? round($m['contacted_24h'] / $m['response_samples'] * 100, 1) : null;
        $m['median_response_hours'] = $this->median($responseMinutes);
        $m['target_achievement'] = $m['target_bookings'] > 0 ? round($m['bookings'] / $m['target_bookings'] * 100, 1) : null;
        $m['visit_target_achievement'] = $m['target_visits'] > 0 ? round($m['visits_done'] / $m['target_visits'] * 100, 1) : null;
        $m['avg_talk_time_seconds'] = ($m['connected_calls'] ?? 0) > 0 ? (int) round(($m['talk_time_seconds'] ?? 0) / $m['connected_calls']) : 0;
        return $m;
    }

    protected function median(array $minutes): ?float
    {
        if (empty($minutes)) {
            return null;
        }
        sort($minutes);
        $n = count($minutes);
        $mid = intdiv($n, 2);
        $v = $n % 2 ? $minutes[$mid] : ($minutes[$mid - 1] + $minutes[$mid]) / 2;
        return round($v / 60, 1);
    }

    protected function inList(array $values): string
    {
        return implode(',', array_map(fn($v) => "'" . $this->db->real_escape_string($v) . "'", $values));
    }

    protected array $tableColsCache = [];

    protected function getTableColumns(string $table): array
    {
        if (isset($this->tableColsCache[$table])) {
            return $this->tableColsCache[$table];
        }
        $res = $this->db->query("SHOW COLUMNS FROM `" . $this->db->real_escape_string($table) . "`");
        $cols = [];
        while ($res && $r = $res->fetch_assoc()) {
            $cols[$r['Field']] = true;
        }
        $this->tableColsCache[$table] = $cols;
        return $cols;
    }

    // =====================================================================
    // Data quality (all-time, live)
    // =====================================================================

    /**
     * Each check: key, label, description, severity, count, impact (which metric it distorts).
     */
    public function dataQuality(): array
    {
        $this->loadReference();
        $salesRoles = implode(',', self::SALES_ROLE_IDS);
        $checks = $this->gapDefinitions();
        $out = [];
        foreach ($checks as $key => $c) {
            $res = $this->db->query("SELECT COUNT(*) AS c FROM (" . $c['sql'] . ") x");
            $count = ($res && $row = $res->fetch_assoc()) ? (int) $row['c'] : 0;
            $out[] = [
                'key' => $key,
                'label' => $c['label'],
                'description' => $c['description'],
                'impact' => $c['impact'],
                'severity' => $c['severity'],
                'group' => $c['group'],
                'count' => $count,
            ];
        }

        // Lifetime coverage numbers
        $lCols = $this->getTableColumns('leads');
        $firstContactExpr = isset($lCols['first_contacted_at']) ? "first_contacted_at IS NOT NULL OR " : "";
        $cov = $this->db->query("
            SELECT COUNT(*) AS total,
                   SUM(assigned_id > 0) AS assigned,
                   SUM({$firstContactExpr}COALESCE(call_status,'not_called') <> 'not_called') AS contacted
            FROM leads WHERE deleted_at IS NULL " . ((isset($lCols['is_automated']) && isset($lCols['distribute'])) ? " AND NOT (is_automated = 1 AND distribute = 0)" : "") . "
        ")->fetch_assoc();

        return [
            'checks' => $out,
            'coverage' => [
                'total' => (int) $cov['total'],
                'assigned' => (int) $cov['assigned'],
                'contacted' => (int) $cov['contacted'],
            ],
        ];
    }

    /**
     * SQL for each gap. Every query returns lead/booking-level rows with the
     * same column shape so it can be reused for the drill-down modal.
     * Columns: ref_id, lead_id, lead_name, phone, owner_id, info, event_date
     */
    protected function gapDefinitions(): array
    {
        $salesRoles = implode(',', self::SALES_ROLE_IDS);
        $leadCols = "l.id AS ref_id, l.id AS lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                     COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, l.assigned_id AS owner_id, l.team_id AS lead_team_id";
        $bkCols = "b.id AS ref_id, b.lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                   COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, COALESCE(NULLIF(b.sales_by_id,0), l.assigned_id) AS owner_id, l.team_id AS lead_team_id";
        $activeBk = "b.deleted_at IS NULL AND b.booking_status IN ('booked','completed')";
        $closed = $this->inList(array_merge(self::DROPPED_STATUSES, self::TRANSFERRED_STATUSES, ['Sold']));

        return [
            // ---------------- Lead ownership ----------------
            'unassigned' => [
                'group' => 'Lead ownership', 'severity' => 'high',
                'label' => 'Unassigned leads',
                'description' => 'Active leads with no sales owner. They are counted in Overview but no team or executive gets credit.',
                'impact' => 'Leads received, contact rate',
                'sql' => "SELECT $leadCols, l.lead_type AS info, l.created_at AS event_date FROM leads l
                          WHERE l.deleted_at IS NULL AND (l.assigned_id IS NULL OR l.assigned_id = 0)",
            ],
            'owner_inactive' => [
                'group' => 'Lead ownership', 'severity' => 'high',
                'label' => 'Open leads owned by inactive staff',
                'description' => 'Leads still assigned to resigned/inactive employees. Nobody is following them up – reassign.',
                'impact' => 'Uncontacted, overdue follow-ups',
                'sql' => "SELECT $leadCols, COALESCE(l.lead_type, 'No status') AS info, COALESCE(l.assigned_at, l.created_at) AS event_date
                          FROM leads l JOIN employees e ON e.user_id = l.assigned_id
                          WHERE l.deleted_at IS NULL AND LOWER(TRIM(e.employee_status)) <> 'active'
                            AND COALESCE(l.lead_type,'') NOT IN ($closed)
                            AND NOT EXISTS (SELECT 1 FROM lead_bookings b WHERE b.lead_id = l.id AND $activeBk)",
            ],
            'owner_non_sales' => [
                'group' => 'Lead ownership', 'severity' => 'medium',
                'label' => 'Leads owned by non-sales roles',
                'description' => 'Owner exists but is not a Sales Executive / Manager / Head. Shown under "Owned by non-sales users" in the Team tab.',
                'impact' => 'Team totals',
                'sql' => "SELECT $leadCols, r.name AS info, COALESCE(l.assigned_at, l.created_at) AS event_date
                          FROM leads l JOIN users u ON u.id = l.assigned_id LEFT JOIN roles r ON r.id = u.role_id
                          WHERE l.deleted_at IS NULL AND u.role_id NOT IN ($salesRoles) AND COALESCE(u.secondary_role_id,0) NOT IN ($salesRoles)",
            ],
            'owner_missing' => [
                'group' => 'Lead ownership', 'severity' => 'high',
                'label' => 'Owner account does not exist',
                'description' => 'assigned_id points to a deleted user account.',
                'impact' => 'Team & executive totals',
                'sql' => "SELECT $leadCols, CONCAT('assigned_id = ', l.assigned_id) AS info, COALESCE(l.assigned_at, l.created_at) AS event_date
                          FROM leads l LEFT JOIN users u ON u.id = l.assigned_id
                          WHERE l.deleted_at IS NULL AND l.assigned_id > 0 AND u.id IS NULL",
            ],
            'sales_user_no_team' => [
                'group' => 'Lead ownership', 'severity' => 'medium',
                'label' => 'Sales users without a team',
                'description' => 'Sales Executive / Manager / Head with no team_id. Their work cannot roll up to a team.',
                'impact' => 'Team performance',
                'sql' => "SELECT u.id AS ref_id, NULL AS lead_id, u.full_name AS lead_name, u.phone, u.id AS owner_id, r.name AS info, u.created_at AS event_date
                          FROM users u LEFT JOIN roles r ON r.id = u.role_id
                          LEFT JOIN employees e ON e.user_id = u.id
                          WHERE u.role_id IN ($salesRoles) AND COALESCE(u.team_id,0) = 0 AND COALESCE(e.team_id,0) = 0
                            AND COALESCE(LOWER(e.employee_status),'active') = 'active'",
            ],
            'no_assigned_at' => [
                'group' => 'Lead ownership', 'severity' => 'low',
                'label' => 'Assigned leads without assignment time',
                'description' => 'assigned_at is empty, so the lead is dated by created_at and first-response time cannot be measured.',
                'impact' => 'Period allocation, response time',
                'sql' => "SELECT $leadCols, 'assigned_at missing' AS info, l.created_at AS event_date
                          FROM leads l WHERE l.deleted_at IS NULL AND l.assigned_id > 0 AND l.assigned_at IS NULL",
            ],

            // ---------------- Contact & follow-up ----------------
            'contact_before_assign' => [
                'group' => 'Contact & follow-up', 'severity' => 'low',
                'label' => 'First contact earlier than assignment',
                'description' => 'Lead was contacted before it was (re)assigned – usually a reassignment. Excluded from response-time.',
                'impact' => 'Response time',
                'sql' => isset($lCols['first_contacted_at'])
                    ? "SELECT $leadCols, CONCAT('Contacted ', DATE_FORMAT(l.first_contacted_at,'%d %b %Y')) AS info, l.assigned_at AS event_date
                              FROM leads l WHERE l.deleted_at IS NULL AND l.first_contacted_at < l.assigned_at"
                    : "SELECT $leadCols, 'N/A' AS info, l.assigned_at AS event_date FROM leads l WHERE 1=0",
            ],
            'no_response_leads' => [
                'group' => 'Contact & follow-up', 'severity' => 'medium',
                'label' => 'No Response Leads',
                'description' => 'Leads where follow-up or call status is marked as No Response, Number Off, Wrong Number, or Invalid Number.',
                'impact' => 'Contact quality',
                'sql' => "SELECT $leadCols, COALESCE(NULLIF(l.call_status,''), l.lead_type, 'No Response') AS info, COALESCE(l.updated_at, l.created_at) AS event_date
                          FROM leads l WHERE l.deleted_at IS NULL AND (
                              l.lead_type = 'No Response' 
                              OR l.call_status = 'not_received'
                              OR EXISTS (
                                  SELECT 1 FROM lead_follow_ups f 
                                  WHERE f.lead_id = l.id AND f.deleted_at IS NULL 
                                    AND (f.lead_status = 'No Response' OR f.follow_up_type IN ('Number Off', 'Wrong Number', 'Invalid Number') OR LOWER(f.follow_up_type) LIKE '%wrong%' OR LOWER(f.follow_up_type) LIKE '%invalid%' OR LOWER(f.follow_up_type) LIKE '%number off%' OR LOWER(f.lead_status) LIKE '%no response%')
                              )
                          )",
            ],
            'call_status_no_log' => [
                'group' => 'Contact & follow-up', 'severity' => 'medium',
                'label' => 'Call status set but no follow-up logged',
                'description' => 'Executive changed call status on the dashboard but never logged a follow-up note. Counted as contacted, but no conversation history.',
                'impact' => 'Follow-up quality',
                'sql' => "SELECT $leadCols, l.call_status AS info, COALESCE(l.assigned_at, l.created_at) AS event_date
                          FROM leads l WHERE l.deleted_at IS NULL AND l.call_status IN ('called','received','not_received')
                            AND NOT EXISTS (SELECT 1 FROM lead_follow_ups f WHERE f.lead_id = l.id AND f.deleted_at IS NULL)",
            ],
            'fu_by_non_owner' => [
                'group' => 'Contact & follow-up', 'severity' => 'low',
                'label' => 'Follow-ups logged by someone other than the owner',
                'description' => 'Follow-up credit goes to the person who logged it; lead credit goes to the owner.',
                'impact' => 'Executive follow-up count',
                'sql' => "SELECT f.id AS ref_id, l.id AS lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, l.assigned_id AS owner_id,
                                 CONCAT('Logged by user #', f.created_by) AS info, f.created_at AS event_date
                          FROM lead_follow_ups f JOIN leads l ON l.id = f.lead_id
                          WHERE f.deleted_at IS NULL AND l.deleted_at IS NULL AND f.created_by <> l.assigned_id",
            ],
            'duplicate_phone' => [
                'group' => 'Contact & follow-up', 'severity' => 'medium',
                'label' => 'Duplicate leads (same phone)',
                'description' => 'More than one active lead shares the same last-10-digit phone number. Inflates leads received.',
                'impact' => 'Leads received, conversion',
                'sql' => "SELECT $leadCols, CONCAT(d.cnt, ' leads share this number') AS info, l.created_at AS event_date
                          FROM leads l JOIN (
                              SELECT RIGHT(REPLACE(REPLACE(REPLACE(COALESCE(NULLIF(phone,''), phone_number),' ',''),'-',''),'+',''),10) AS ph, COUNT(*) AS cnt
                              FROM leads WHERE deleted_at IS NULL AND COALESCE(NULLIF(phone,''), phone_number) IS NOT NULL
                                AND LENGTH(COALESCE(NULLIF(phone,''), phone_number)) >= 8
                              GROUP BY ph HAVING cnt > 1
                          ) d ON d.ph = RIGHT(REPLACE(REPLACE(REPLACE(COALESCE(NULLIF(l.phone,''), l.phone_number),' ',''),'-',''),'+',''),10)
                          WHERE l.deleted_at IS NULL",
            ],

            // ---------------- Booking & onboarding ----------------
            'booking_no_seller' => [
                'group' => 'Booking & onboarding', 'severity' => 'high',
                'label' => 'Bookings without "Sales by"',
                'description' => 'sales_by_id is empty. Credit falls back to the lead owner.',
                'impact' => 'Bookings per executive',
                'sql' => "SELECT $bkCols, CONCAT('Booking #', b.id) AS info, b.booking_date AS event_date
                          FROM lead_bookings b JOIN leads l ON l.id = b.lead_id
                          WHERE $activeBk AND COALESCE(b.sales_by_id,0) = 0",
            ],
            'booking_seller_ne_owner' => [
                'group' => 'Booking & onboarding', 'severity' => 'low',
                'label' => 'Booking seller differs from lead owner',
                'description' => 'Booking credited to a different executive than the lead owner (e.g. transfer). Confirm the right person gets credit.',
                'impact' => 'Executive bookings',
                'sql' => "SELECT $bkCols, CONCAT('Lead owner #', l.assigned_id) AS info, b.booking_date AS event_date
                          FROM lead_bookings b JOIN leads l ON l.id = b.lead_id
                          WHERE $activeBk AND b.sales_by_id > 0 AND b.sales_by_id <> l.assigned_id",
            ],
            'booking_unverified' => [
                'group' => 'Booking & onboarding', 'severity' => 'medium',
                'label' => 'Bookings without verified payment',
                'description' => 'Counted as Booking but NOT as Confirmed Sale until accounts verifies a payment.',
                'impact' => 'Confirmed sales',
                'sql' => "SELECT $bkCols, b.payment_status AS info, b.booking_date AS event_date
                          FROM lead_bookings b JOIN leads l ON l.id = b.lead_id
                          WHERE $activeBk AND NOT EXISTS (SELECT 1 FROM lead_payments p WHERE p.booking_id = b.id
                                AND COALESCE(p.is_trashed,0) = 0 AND p.verification_status = 'verified')",
            ],
            'booking_duplicate_flat' => [
                'group' => 'Booking & onboarding', 'severity' => 'high',
                'label' => 'Same unit booked twice',
                'description' => 'More than one active booking on the same flat/unit.',
                'impact' => 'Bookings, booking value',
                'sql' => "SELECT $bkCols, CONCAT('Flat #', b.flat_id) AS info, b.booking_date AS event_date
                          FROM lead_bookings b JOIN leads l ON l.id = b.lead_id
                          WHERE $activeBk AND b.flat_id IN (
                              SELECT flat_id FROM lead_bookings WHERE deleted_at IS NULL AND booking_status IN ('booked','completed') AND flat_id > 0
                              GROUP BY flat_id HAVING COUNT(*) > 1)",
            ],
            'booked_status_not_sold' => [
                'group' => 'Booking & onboarding', 'severity' => 'low',
                'label' => 'Booked lead whose status is not "Sold"',
                'description' => 'Lead has an active booking but lead status was never updated. Dashboard uses the booking, not the status.',
                'impact' => 'Lead status reports',
                'sql' => "SELECT $bkCols, COALESCE(l.lead_type, 'No status') AS info, b.booking_date AS event_date
                          FROM lead_bookings b JOIN leads l ON l.id = b.lead_id
                          WHERE $activeBk AND COALESCE(l.lead_type,'') <> 'Sold'",
            ],
            'onboard_unlinked' => [
                'group' => 'Booking & onboarding', 'severity' => 'medium',
                'label' => 'Onboarded clients not linked to a booking',
                'description' => 'onboard_clients.lead_booking_id is empty; matched by lead instead.',
                'impact' => 'Onboarding credit',
                'sql' => "SELECT o.id AS ref_id, o.lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, l.assigned_id AS owner_id,
                                 'lead_booking_id missing' AS info, o.created_at AS event_date
                          FROM onboard_clients o LEFT JOIN leads l ON l.id = o.lead_id
                          WHERE o.lead_booking_id IS NULL",
            ],
            'booked_not_onboarded' => [
                'group' => 'Booking & onboarding', 'severity' => 'medium',
                'label' => 'Confirmed bookings not onboarded',
                'description' => 'Booking has verified payment but the client has no onboarding record.',
                'impact' => 'Onboarding rate',
                'sql' => "SELECT $bkCols, p2.name AS info, b.booking_date AS event_date
                          FROM lead_bookings b JOIN leads l ON l.id = b.lead_id LEFT JOIN projects p2 ON p2.id = b.project_id
                          WHERE $activeBk
                            AND EXISTS (SELECT 1 FROM lead_payments p WHERE p.booking_id = b.id AND COALESCE(p.is_trashed,0) = 0 AND p.verification_status = 'verified')
                            AND NOT EXISTS (SELECT 1 FROM onboard_clients o WHERE o.lead_booking_id = b.id OR (o.lead_booking_id IS NULL AND o.lead_id = b.lead_id))",
            ],
            'payment_pending_verification' => [
                'group' => 'Booking & onboarding', 'severity' => 'medium',
                'label' => 'Payments waiting for verification',
                'description' => 'Not included in Collection until verified by accounts.',
                'impact' => 'Collection',
                'sql' => "SELECT p.id AS ref_id, b.lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, COALESCE(NULLIF(b.sales_by_id,0), l.assigned_id) AS owner_id,
                                 CONCAT('৳', FORMAT(p.amount, 0)) AS info, p.payment_date AS event_date
                          FROM lead_payments p JOIN lead_bookings b ON b.id = p.booking_id JOIN leads l ON l.id = b.lead_id
                          WHERE COALESCE(p.is_trashed,0) = 0 AND p.verification_status = 'pending' AND b.deleted_at IS NULL",
            ],
        ];
    }

    /**
     * Drill-down detailed records for any KPI card, sales funnel stage, live work queue,
     * attention item, or data-health check in the Sales Performance module.
     * Respects active period and project/team/executive filters.
     */
    public function drillDown(string $key, array $period = [], array $filters = [], int $limit = 2000): array
    {
        $this->loadReference();
        if (empty($period['start'])) {
            $period = $this->resolvePeriod();
        }

        $start = $period['start'];
        $end = $period['end'];
        $startD = $period['start_date'];
        $endD = $period['end_date'];
        $today = date('Y-m-d');
        $isAllTime = !empty($period['is_all_time']);

        $projectId = !empty($filters['project_id']) ? (int) $filters['project_id'] : null;
        $projSqlL  = $projectId ? " AND l.project_id = " . $projectId : "";
        $projSqlL2 = $projectId ? " AND l2.project_id = " . $projectId : "";
        $projB     = $projectId ? " AND b.project_id = " . $projectId : "";
        $projF     = $projectId ? " AND l.project_id = " . $projectId : "";
        $projO     = $projectId ? " AND COALESCE(o.project_id, l.project_id) = " . $projectId : "";

        // Resolve user scope (Executive / Cluster Head / Team / Team Key)
        $execFilter = !empty($filters['executive_id']) ? (int) $filters['executive_id'] : null;
        $teamFilter = !empty($filters['team_id']) ? (int) $filters['team_id'] : null;
        $managerFilter = !empty($filters['sales_manager_id']) ? (int) $filters['sales_manager_id'] : null;
        $teamKey    = !empty($filters['team_key']) ? (string) $filters['team_key'] : null;
        $allowedTeamIds = $this->resolveAllowedTeamIds($teamFilter, $managerFilter);

        $targetUids = null;
        $isUnassignedOnly = false;

        if ($execFilter) {
            $targetUids = [$execFilter];
        } elseif ($allowedTeamIds !== null) {
            $uids = [];
            if (!empty($allowedTeamIds)) {
                foreach ($this->users as $uid => $u) {
                    if (in_array($u['team_id'], $allowedTeamIds, true)) {
                        $uids[] = (int) $uid;
                    }
                }
            }
            $targetUids = $uids ?: [-999];
        } elseif ($teamKey) {
            if ($teamKey === 'team_unassigned' || $teamKey === 'unattributed') {
                $isUnassignedOnly = true;
            } elseif ($teamKey === 'team_inactive') {
                $uids = [];
                foreach ($this->users as $uid => $u) {
                    if (!$u['active']) {
                        $uids[] = (int) $uid;
                    }
                }
                $targetUids = $uids ?: [-999];
            } elseif (preg_match('/^team_(\d+)$/', $teamKey, $tm)) {
                $tid = (int) $tm[1];
                $uids = [];
                foreach ($this->users as $uid => $u) {
                    if ($u['team_id'] === $tid) {
                        $uids[] = (int) $uid;
                    }
                }
                $targetUids = $uids ?: [-999];
            }
        }

        // Scope SQL conditions
        $lCols = $this->getTableColumns('leads');
        $scopeL = "";
        $scopeB = "";
        $scopeF = "";
        if ($isUnassignedOnly) {
            $scopeL = " AND (l.assigned_id IS NULL OR l.assigned_id = 0)";
            $scopeB = " AND (COALESCE(NULLIF(b.sales_by_id, 0), l.assigned_id) IS NULL OR COALESCE(NULLIF(b.sales_by_id, 0), l.assigned_id) = 0)";
            $scopeF = " AND (f.created_by IS NULL OR f.created_by = 0)";
        } elseif ($targetUids !== null) {
            $uidCsv = implode(',', array_map('intval', $targetUids));
            $leadTeamFallbackSql = "";
            if (!$execFilter && $allowedTeamIds !== null && isset($lCols['team_id'])) {
                $teamCsv = !empty($allowedTeamIds) ? implode(',', array_map('intval', $allowedTeamIds)) : '-999';
                $leadTeamFallbackSql = " OR ((l.assigned_id IS NULL OR l.assigned_id = 0) AND l.team_id IN ($teamCsv))";
            }
            $scopeL = " AND (l.assigned_id IN ($uidCsv){$leadTeamFallbackSql})";
            $scopeB = " AND COALESCE(NULLIF(b.sales_by_id, 0), l.assigned_id) IN ($uidCsv)";
            $scopeF = " AND f.created_by IN ($uidCsv)";
        }

        $isOverviewScope = empty($filters['executive_id']);
        $dateColL = 'l.created_at';
        $autoSqlL = (isset($lCols['is_automated']) && isset($lCols['distribute'])) ? " AND NOT (l.is_automated = 1 AND l.distribute = 0)" : "";
        $autoSqlL2 = (isset($lCols['is_automated']) && isset($lCols['distribute'])) ? " AND NOT (l2.is_automated = 1 AND l2.distribute = 0)" : "";
        $dateSqlL = ($isAllTime ? "" : " AND $dateColL BETWEEN '$start' AND '$end'") . $autoSqlL;
        $dateSqlL2 = ($isAllTime ? "" : " AND l2.created_at BETWEEN '$start' AND '$end'") . $autoSqlL2;

        $dateSqlB = $isAllTime ? "" : " AND b.booking_date BETWEEN '$startD' AND '$endD'";
        $dateSqlP = $isAllTime ? "" : " AND pay.payment_date BETWEEN '$startD' AND '$endD'";
        $dateSqlF = $isAllTime ? "" : " AND f.created_at BETWEEN '$start' AND '$end'";
        $dateSqlO = $isAllTime ? "" : " AND o.created_at BETWEEN '$start' AND '$end'";
        $newBookingCond = $isAllTime ? "1=1" : "b.booking_date BETWEEN '$startD' AND '$endD'";
        $firstContactExpr = isset($lCols['first_contacted_at']) ? "COALESCE(l.first_contacted_at, $dateColL)" : $dateColL;
        $firstContactCheck1 = isset($lCols['first_contacted_at']) ? "l.first_contacted_at IS NOT NULL OR " : "";
        $firstContactCheck2 = isset($lCols['first_contacted_at']) ? "l2.first_contacted_at IS NOT NULL OR " : "";

        // Standard DrillDown Query Definitions
        $queries = [
            'stage_1' => [
                'label' => 'Leads Received (Stage 01)',
                'description' => 'All leads received in the selected period and scope.',
                'sql' => "SELECT l.id AS lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, l.assigned_id AS owner_id, l.team_id AS lead_team_id,
                                 CONCAT(COALESCE(p.name, 'No project'), ' · Stage: ', COALESCE(l.lead_type, 'New')) AS info,
                                 $dateColL AS event_date, COALESCE(l.lead_type, 'Received') AS status_badge
                          FROM leads l LEFT JOIN projects p ON p.id = l.project_id
                          WHERE l.deleted_at IS NULL $dateSqlL $projSqlL $scopeL"
            ],
            'stage_2' => [
                'label' => 'Contacted Leads (Stage 02)',
                'description' => 'Leads with completed first contact, calls, visits, or follow-ups.',
                'sql' => "SELECT l.id AS lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, l.assigned_id AS owner_id, l.team_id AS lead_team_id,
                                 CONCAT(COALESCE(p.name, 'No project'), ' · Action: ', COALESCE(l.last_lead_action, l.call_status, 'Contacted')) AS info,
                                 $firstContactExpr AS event_date, 'Contacted' AS status_badge
                          FROM leads l LEFT JOIN projects p ON p.id = l.project_id
                          WHERE l.deleted_at IS NULL $dateSqlL $projSqlL $scopeL
                            AND (
                                {$firstContactCheck1}l.call_status IN ('called','received')
                                OR LOWER(COALESCE(l.last_lead_action,'')) IN ('contacted','follow up','visited','booked')
                                OR (l.communication_type IS NOT NULL AND LOWER(l.communication_type) NOT IN ('','not select'))
                                OR l.lead_type IN ('Visit Scheduled', 'Visit Completed', 'Sold', 'Will Visit', 'Visited')
                                OR EXISTS (SELECT 1 FROM lead_follow_ups f WHERE f.lead_id = l.id AND f.deleted_at IS NULL)
                                OR EXISTS (SELECT 1 FROM lead_bookings b WHERE b.lead_id = l.id AND b.deleted_at IS NULL AND b.booking_status IN ('booked','completed'))
                            )"
            ],
            'no_response_leads' => [
                'label' => 'No Response Leads (Unreachable / Not Received)',
                'description' => 'Leads with No Response status, not received call status, or unreachable follow-up attempts.',
                'sql' => "SELECT l.id AS lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, l.assigned_id AS owner_id, l.team_id AS lead_team_id,
                                 CONCAT(COALESCE(p.name, 'No project'), ' · Type: ', COALESCE(l.lead_type, 'No Response'), ' (', COALESCE(l.call_status, 'not_received'), ')') AS info,
                                 $dateColL AS event_date, 'No Response' AS status_badge
                          FROM leads l LEFT JOIN projects p ON p.id = l.project_id
                          WHERE l.deleted_at IS NULL $dateSqlL $projSqlL $scopeL
                            AND (
                                l.lead_type = 'No Response'
                                OR l.call_status = 'not_received'
                                OR EXISTS (
                                    SELECT 1 FROM lead_follow_ups f
                                    WHERE f.lead_id = l.id AND f.deleted_at IS NULL
                                      AND (f.lead_status = 'No Response' OR f.call_outcome IN ('No Response', 'Number Off / Switched Off', 'Wrong Number') OR f.follow_up_type IN ('Number Off', 'Wrong Number', 'Invalid Number') OR LOWER(f.follow_up_type) LIKE '%wrong%' OR LOWER(f.follow_up_type) LIKE '%invalid%' OR LOWER(f.follow_up_type) LIKE '%number off%' OR LOWER(f.lead_status) LIKE '%no response%')
                                )
                            )"
            ],
            'uncontacted' => [
                'label' => 'Not Contacted Leads (Awaiting 1st contact)',
                'description' => 'Leads received in this period that have not yet had any call, visit, or follow-up recorded.',
                'sql' => "SELECT l.id AS lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, l.assigned_id AS owner_id, l.team_id AS lead_team_id,
                                 CONCAT(COALESCE(p.name, 'No project'), ' · Awaiting first contact') AS info,
                                 $dateColL AS event_date, 'Not Contacted' AS status_badge
                          FROM leads l LEFT JOIN projects p ON p.id = l.project_id
                          WHERE l.deleted_at IS NULL $dateSqlL $projSqlL $scopeL
                            AND l.id NOT IN (
                                SELECT l2.id FROM leads l2 WHERE l2.deleted_at IS NULL $dateSqlL2 $projSqlL2
                                AND (
                                    {$firstContactCheck2}l2.call_status IN ('called','received')
                                    OR LOWER(COALESCE(l2.last_lead_action,'')) IN ('contacted','follow up','visited','booked')
                                    OR (l2.communication_type IS NOT NULL AND LOWER(l2.communication_type) NOT IN ('','not select'))
                                    OR l2.lead_type IN ('Visit Scheduled', 'Visit Completed', 'Sold', 'Will Visit', 'Visited')
                                    OR EXISTS (SELECT 1 FROM lead_follow_ups f WHERE f.lead_id = l2.id AND f.deleted_at IS NULL)
                                    OR EXISTS (SELECT 1 FROM lead_bookings b WHERE b.lead_id = l2.id AND b.deleted_at IS NULL AND b.booking_status IN ('booked','completed'))
                                )
                            )"
            ],
            'stage_3' => [
                'label' => 'Visit Scheduled Leads (Stage 03)',
                'description' => 'Leads scheduled or committed to visit a project site.',
                'sql' => "SELECT l.id AS lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, l.assigned_id AS owner_id, l.team_id AS lead_team_id,
                                 CONCAT(COALESCE(p.name, 'No project'), ' · Status: ', IF(l.lead_type = 'Will Visit', 'Visit Scheduled', COALESCE(l.lead_type, 'Visit Scheduled'))) AS info,
                                 $dateColL AS event_date, 'Visit Scheduled' AS status_badge
                          FROM leads l LEFT JOIN projects p ON p.id = l.project_id
                          WHERE l.deleted_at IS NULL $dateSqlL $projSqlL $scopeL
                            AND (
                                l.lead_type IN ('Visit Scheduled', 'Visit Completed', 'Sold', 'Will Visit', 'Visited')
                                OR LOWER(COALESCE(l.last_lead_action,'')) IN ('visited', 'booked')
                                OR EXISTS (SELECT 1 FROM lead_follow_ups f WHERE f.lead_id = l.id AND f.deleted_at IS NULL AND (f.next_action = 'site visit' OR f.visit_status = 'Scheduled' OR f.lead_status IN ('Visit Scheduled', 'Visit Completed', 'Will Visit', 'Visited')))
                                OR EXISTS (SELECT 1 FROM lead_bookings b WHERE b.lead_id = l.id AND b.deleted_at IS NULL AND b.booking_status IN ('booked','completed'))
                            )"
            ],
            'stage_4' => [
                'label' => 'Visited Leads (Stage 04)',
                'description' => 'Leads who completed a physical or face-to-face site visit.',
                'sql' => "SELECT l.id AS lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, l.assigned_id AS owner_id, l.team_id AS lead_team_id,
                                 CONCAT(COALESCE(p.name, 'No project'), ' · Visit completed') AS info,
                                 $dateColL AS event_date, 'Visited' AS status_badge
                          FROM leads l LEFT JOIN projects p ON p.id = l.project_id
                          WHERE l.deleted_at IS NULL $dateSqlL $projSqlL $scopeL
                            AND (
                                l.lead_type IN ('Visit Completed', 'Visited')
                                OR LOWER(COALESCE(l.last_lead_action,'')) IN ('visited', 'booked')
                                OR EXISTS (SELECT 1 FROM lead_follow_ups f WHERE f.lead_id = l.id AND f.deleted_at IS NULL AND (f.visit_status = 'Conducted' OR f.lead_status IN ('Visit Completed', 'Visited') OR f.follow_up_type IN ('visit','Face To Face')))
                                OR EXISTS (SELECT 1 FROM lead_bookings b WHERE b.lead_id = l.id AND b.deleted_at IS NULL AND b.booking_status IN ('booked','completed'))
                            )"
            ],
            'stage_5' => [
                'label' => 'Booked Leads (Funnel Cohort Stage 05)',
                'description' => 'Leads received in this period who progressed to booking.',
                'sql' => "SELECT l.id AS lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, l.assigned_id AS owner_id, l.team_id AS lead_team_id,
                                 CONCAT(COALESCE(p.name, 'No project'), ' · Action: ', COALESCE(l.last_lead_action, 'Booked')) AS info,
                                 $dateColL AS event_date, 'Booked' AS status_badge
                          FROM leads l LEFT JOIN projects p ON p.id = l.project_id
                          WHERE l.deleted_at IS NULL $dateSqlL $projSqlL $scopeL
                            AND (
                                LOWER(COALESCE(l.last_lead_action,'')) = 'booked'
                                OR EXISTS (SELECT 1 FROM lead_bookings b WHERE b.lead_id = l.id AND b.deleted_at IS NULL AND b.booking_status IN ('booked','completed'))
                            )"
            ],
            'bookings' => [
                'label' => 'Bookings in Period',
                'description' => 'All bookings created within the selected period (by booking_date).',
                'sql' => "SELECT b.id AS ref_id, b.lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, COALESCE(NULLIF(b.sales_by_id, 0), l.assigned_id) AS owner_id, l.team_id AS lead_team_id,
                                 CONCAT('Flat: ৳', FORMAT(COALESCE(f.price_value, 0), 0), ' · Land: ৳', FORMAT(COALESCE(NULLIF(f.land_share_value, 0), NULLIF(COALESCE(f.booking_money, 0) + COALESCE(f.registration_money, 0), 0), 0), 0), ' · Cash-in: ৳', FORMAT(COALESCE((SELECT SUM(amount) FROM lead_payments WHERE booking_id = b.id AND is_trashed = 0 AND COALESCE(is_emi_discount, 0) = 0), 0), 0), ' · ', COALESCE(p.name, '')) AS info,
                                 b.booking_date AS event_date,
                                 CASE WHEN EXISTS (SELECT 1 FROM lead_payments pay WHERE pay.booking_id = b.id AND COALESCE(pay.is_trashed,0)=0 AND pay.verification_status='verified') THEN 'Confirmed' ELSE 'Awaiting Verification' END AS status_badge
                          FROM lead_bookings b
                          JOIN leads l ON l.id = b.lead_id
                          LEFT JOIN flats f ON f.id = b.flat_id
                          LEFT JOIN projects p ON p.id = b.project_id
                          WHERE b.deleted_at IS NULL AND b.booking_status IN ('booked','completed') $dateSqlB $projB $scopeB"
            ],
            'confirmed_sales' => [
                'label' => 'Confirmed Sales in Period',
                'description' => 'Bookings with at least one verified payment received in accounts.',
                'sql' => "SELECT b.id AS ref_id, b.lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, COALESCE(NULLIF(b.sales_by_id, 0), l.assigned_id) AS owner_id, l.team_id AS lead_team_id,
                                 CONCAT('Confirmed · Agreement: ৳', FORMAT(b.agreement_value, 0), ' · ', COALESCE(p.name, 'No project')) AS info,
                                 b.booking_date AS event_date, 'Confirmed' AS status_badge
                          FROM lead_bookings b
                          JOIN leads l ON l.id = b.lead_id
                          LEFT JOIN projects p ON p.id = b.project_id
                          WHERE b.deleted_at IS NULL AND b.booking_status IN ('booked','completed') $dateSqlB $projB $scopeB
                            AND EXISTS (SELECT 1 FROM lead_payments pay WHERE pay.booking_id = b.id AND COALESCE(pay.is_trashed,0)=0 AND pay.verification_status='verified')"
            ],
            'collection' => [
                'label' => 'Booking Collections in Period',
                'description' => 'Verified payments collected by accounts within the selected period. Breakdown shows collections from new bookings versus previous bookings.',
                'sql' => "SELECT pay.id AS ref_id, b.lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, COALESCE(NULLIF(b.sales_by_id, 0), l.assigned_id) AS owner_id, l.team_id AS lead_team_id,
                                 pay.amount, b.booking_date,
                                 CASE WHEN $newBookingCond THEN 1 ELSE 0 END AS is_new_booking,
                                 CASE WHEN $newBookingCond THEN 'New Booking' ELSE 'Previous Booking' END AS booking_type,
                                 CONCAT('Collected: ৳', FORMAT(pay.amount, 0), ' (', COALESCE(pay.payment_method, 'Payment'), ') · Booking #', b.id,
                                        CASE WHEN b.booking_date IS NOT NULL THEN CONCAT(' (Booked: ', DATE_FORMAT(b.booking_date, '%d %b %Y'), ')') ELSE '' END) AS info,
                                 pay.payment_date AS event_date,
                                 CASE WHEN $newBookingCond THEN 'New Booking' ELSE 'Previous Booking' END AS status_badge
                          FROM lead_payments pay
                          JOIN lead_bookings b ON b.id = pay.booking_id AND b.deleted_at IS NULL AND b.booking_status IN ('booked','completed')
                          JOIN leads l ON l.id = b.lead_id
                          LEFT JOIN projects p ON p.id = b.project_id
                          WHERE COALESCE(pay.is_trashed, 0) = 0 AND pay.verification_status = 'verified' AND pay.payment_status IN ('paid','partially_paid')
                            $dateSqlP $projB $scopeB"
            ],
            'overdue' => [
                'label' => 'Overdue Follow-ups (Live Queue)',
                'description' => 'Open active leads whose scheduled next follow-up date has passed.',
                'sql' => "SELECT l.id AS lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, l.assigned_id AS owner_id, l.team_id AS lead_team_id,
                                 CONCAT('Scheduled: ', lf.next_follow_up_date, ' · Overdue · ', COALESCE(lf.next_action, 'Callback')) AS info,
                                 lf.next_follow_up_date AS event_date, 'Overdue' AS status_badge
                          FROM leads l
                          JOIN (
                              SELECT f.lead_id, f.next_follow_up_date, f.next_action
                              FROM lead_follow_ups f
                              JOIN (SELECT lead_id, MAX(id) AS mid FROM lead_follow_ups WHERE deleted_at IS NULL GROUP BY lead_id) m ON m.mid = f.id
                          ) lf ON lf.lead_id = l.id
                          WHERE l.deleted_at IS NULL AND l.assigned_id > 0
                            AND COALESCE(l.lead_type, '') NOT IN ('Dropped','Closed','Lost','Reject','Rejected','Not Interested','Fake Lead','Invalid Lead','Transferred','Reassigned','Sold')
                            AND NOT EXISTS (SELECT 1 FROM lead_bookings b WHERE b.lead_id = l.id AND b.deleted_at IS NULL AND b.booking_status IN ('booked','completed'))
                            AND lf.next_follow_up_date < '$today' $projSqlL $scopeL"
            ],
            'today_followups' => [
                'label' => 'Today\'s Follow-ups Queue',
                'description' => 'Scheduled callbacks and follow-ups for today with real-time completion status.',
                'sql' => "SELECT l.id AS lead_id, 
                                 COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, 
                                 l.assigned_id AS owner_id, 
                                 l.team_id AS lead_team_id,
                                 CASE 
                                     WHEN done.lead_id IS NOT NULL THEN CONCAT('Completed: Today at ', DATE_FORMAT(done.done_at, '%h:%i %p'), ' · ', COALESCE(NULLIF(done.done_note, ''), 'Follow-up logged'))
                                     ELSE CONCAT('Scheduled: Today · Action: ', COALESCE(lf.next_action, 'Callback'), ' · ', COALESCE(NULLIF(lf.discussion_note,''), 'Pending callback'))
                                 END AS info,
                                 COALESCE(done.done_at, lf.scheduled_at, lf.next_follow_up_date) AS event_date,
                                 CASE WHEN done.lead_id IS NOT NULL THEN 'Completed' ELSE 'Incomplete' END AS status_badge,
                                 CASE WHEN done.lead_id IS NOT NULL THEN 1 ELSE 0 END AS is_completed
                          FROM leads l
                          JOIN (
                              SELECT f.lead_id, f.next_follow_up_date, f.next_action, f.created_at AS scheduled_at, f.discussion_note
                              FROM lead_follow_ups f
                              JOIN (SELECT lead_id, MAX(id) AS mid FROM lead_follow_ups WHERE deleted_at IS NULL GROUP BY lead_id) m ON m.mid = f.id
                          ) lf ON lf.lead_id = l.id
                          LEFT JOIN (
                              SELECT f2.lead_id, MAX(f2.created_at) AS done_at, 
                                     SUBSTRING_INDEX(GROUP_CONCAT(COALESCE(f2.discussion_note, '') ORDER BY f2.id DESC SEPARATOR ' | '), ' | ', 1) AS done_note
                              FROM lead_follow_ups f2
                              WHERE (DATE(f2.created_at) = '$today' OR f2.follow_up_date = '$today')
                                AND f2.deleted_at IS NULL
                              GROUP BY f2.lead_id
                          ) done ON done.lead_id = l.id
                          WHERE l.deleted_at IS NULL AND l.assigned_id > 0
                            AND COALESCE(l.lead_type, '') NOT IN ('Dropped','Closed','Lost','Reject','Rejected','Not Interested','Fake Lead','Invalid Lead','Transferred','Reassigned','Sold')
                            AND NOT EXISTS (SELECT 1 FROM lead_bookings b WHERE b.lead_id = l.id AND b.deleted_at IS NULL AND b.booking_status IN ('booked','completed'))
                            AND lf.next_follow_up_date = '$today' $projSqlL $scopeL"
            ],
            'due_today' => [
                'label' => 'Today\'s Follow-ups Queue',
                'description' => 'Scheduled callbacks and follow-ups for today with real-time completion status.',
                'sql' => "SELECT l.id AS lead_id, 
                                 COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, 
                                 l.assigned_id AS owner_id, 
                                 l.team_id AS lead_team_id,
                                 CASE 
                                     WHEN done.lead_id IS NOT NULL THEN CONCAT('Completed: Today at ', DATE_FORMAT(done.done_at, '%h:%i %p'), ' · ', COALESCE(NULLIF(done.done_note, ''), 'Follow-up logged'))
                                     ELSE CONCAT('Scheduled: Today · Action: ', COALESCE(lf.next_action, 'Callback'), ' · ', COALESCE(NULLIF(lf.discussion_note,''), 'Pending callback'))
                                 END AS info,
                                 COALESCE(done.done_at, lf.scheduled_at, lf.next_follow_up_date) AS event_date,
                                 CASE WHEN done.lead_id IS NOT NULL THEN 'Completed' ELSE 'Incomplete' END AS status_badge,
                                 CASE WHEN done.lead_id IS NOT NULL THEN 1 ELSE 0 END AS is_completed
                          FROM leads l
                          JOIN (
                              SELECT f.lead_id, f.next_follow_up_date, f.next_action, f.created_at AS scheduled_at, f.discussion_note
                              FROM lead_follow_ups f
                              JOIN (SELECT lead_id, MAX(id) AS mid FROM lead_follow_ups WHERE deleted_at IS NULL GROUP BY lead_id) m ON m.mid = f.id
                          ) lf ON lf.lead_id = l.id
                          LEFT JOIN (
                              SELECT f2.lead_id, MAX(f2.created_at) AS done_at, 
                                     SUBSTRING_INDEX(GROUP_CONCAT(COALESCE(f2.discussion_note, '') ORDER BY f2.id DESC SEPARATOR ' | '), ' | ', 1) AS done_note
                              FROM lead_follow_ups f2
                              WHERE (DATE(f2.created_at) = '$today' OR f2.follow_up_date = '$today')
                                AND f2.deleted_at IS NULL
                              GROUP BY f2.lead_id
                          ) done ON done.lead_id = l.id
                          WHERE l.deleted_at IS NULL AND l.assigned_id > 0
                            AND COALESCE(l.lead_type, '') NOT IN ('Dropped','Closed','Lost','Reject','Rejected','Not Interested','Fake Lead','Invalid Lead','Transferred','Reassigned','Sold')
                            AND NOT EXISTS (SELECT 1 FROM lead_bookings b WHERE b.lead_id = l.id AND b.deleted_at IS NULL AND b.booking_status IN ('booked','completed'))
                            AND lf.next_follow_up_date = '$today' $projSqlL $scopeL"
            ],
            'upcoming_visits' => [
                'label' => 'Site Visits in Next 7 Days (Live Queue)',
                'description' => 'Site visits planned and scheduled within the next 7 days.',
                'sql' => "SELECT l.id AS lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, l.assigned_id AS owner_id, l.team_id AS lead_team_id,
                                 CONCAT('Site Visit: ', lf.next_follow_up_date) AS info,
                                 lf.next_follow_up_date AS event_date, 'Upcoming Visit' AS status_badge
                          FROM leads l
                          JOIN (
                              SELECT f.lead_id, f.next_follow_up_date, f.next_action
                              FROM lead_follow_ups f
                              JOIN (SELECT lead_id, MAX(id) AS mid FROM lead_follow_ups WHERE deleted_at IS NULL GROUP BY lead_id) m ON m.mid = f.id
                          ) lf ON lf.lead_id = l.id
                          WHERE l.deleted_at IS NULL AND l.assigned_id > 0
                            AND COALESCE(l.lead_type, '') NOT IN ('Dropped','Closed','Lost','Reject','Rejected','Not Interested','Fake Lead','Invalid Lead','Transferred','Reassigned','Sold')
                            AND NOT EXISTS (SELECT 1 FROM lead_bookings b WHERE b.lead_id = l.id AND b.deleted_at IS NULL AND b.booking_status IN ('booked','completed'))
                            AND lf.next_action = 'site visit' AND lf.next_follow_up_date BETWEEN '$today' AND DATE_ADD('$today', INTERVAL 7 DAY)
                            $projSqlL $scopeL"
            ],
            'unverified_bookings' => [
                'label' => 'Bookings Awaiting Payment Verification',
                'description' => 'Bookings created in period whose down payments are pending accounts verification.',
                'sql' => "SELECT b.id AS ref_id, b.lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, COALESCE(NULLIF(b.sales_by_id, 0), l.assigned_id) AS owner_id, l.team_id AS lead_team_id,
                                 CONCAT('Agreement: ৳', FORMAT(b.agreement_value, 0), ' · Awaiting Accounts Verification') AS info,
                                 b.booking_date AS event_date, 'Pending Verification' AS status_badge
                          FROM lead_bookings b
                          JOIN leads l ON l.id = b.lead_id
                          LEFT JOIN projects p ON p.id = b.project_id
                          WHERE b.deleted_at IS NULL AND b.booking_status IN ('booked','completed') $dateSqlB $projB $scopeB
                            AND NOT EXISTS (SELECT 1 FROM lead_payments pay WHERE pay.booking_id = b.id AND COALESCE(pay.is_trashed,0)=0 AND pay.verification_status='verified')"
            ],
            'onboarded' => [
                'label' => 'Clients Onboarded in Period',
                'description' => 'New clients successfully onboarded into the system within this period.',
                'sql' => "SELECT o.id AS ref_id, o.lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone,
                                 COALESCE(NULLIF((SELECT b.sales_by_id FROM lead_bookings b WHERE b.lead_id = o.lead_id AND b.deleted_at IS NULL ORDER BY b.id DESC LIMIT 1), 0), l.assigned_id) AS owner_id,
                                 l.team_id AS lead_team_id,
                                 CONCAT('Onboarded Client #', o.id, ' · ', COALESCE(NULLIF(o.email,''), 'Client Portal')) AS info,
                                 o.created_at AS event_date, 'Onboarded' AS status_badge
                          FROM onboard_clients o
                          JOIN leads l ON l.id = o.lead_id
                          WHERE 1=1 $dateSqlO $projO $scopeL"
            ],
            'follow_ups' => [
                'label' => 'Follow-ups Logged in Period',
                'description' => 'Activity logs and follow-ups made in the selected period.',
                'sql' => "SELECT f.id AS ref_id, f.lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, f.created_by AS owner_id, l.team_id AS lead_team_id,
                                 CONCAT('Type: ', COALESCE(f.follow_up_type, 'Follow-up'), ' · Status: ', COALESCE(f.lead_status, '—'), ' · ', SUBSTRING(COALESCE(f.discussion_note, ''), 1, 40)) AS info,
                                 f.created_at AS event_date, COALESCE(f.lead_status, 'Follow-up') AS status_badge
                          FROM lead_follow_ups f
                          JOIN leads l ON l.id = f.lead_id AND l.deleted_at IS NULL
                          WHERE f.deleted_at IS NULL $dateSqlF $projF $scopeF"
            ],
            'visits_done' => [
                'label' => 'Site Visits Completed in Period',
                'description' => 'Site visits conducted and logged in the selected period.',
                'sql' => "SELECT f.id AS ref_id, f.lead_id, COALESCE(NULLIF(l.full_name,''), NULLIF(l.lead_name,''), CONCAT('Lead #', l.id)) AS lead_name,
                                 COALESCE(NULLIF(l.phone,''), l.phone_number) AS phone, f.created_by AS owner_id, l.team_id AS lead_team_id,
                                 CONCAT(COALESCE(CONCAT(f.visit_code, ' · '), ''), COALESCE(CONCAT(f.visit_type, ' · '), ''), 'Site Visit Completed · ', SUBSTRING(COALESCE(f.discussion_note, ''), 1, 40)) AS info,
                                 f.created_at AS event_date, 'Visited' AS status_badge
                          FROM lead_follow_ups f
                          JOIN leads l ON l.id = f.lead_id AND l.deleted_at IS NULL
                          WHERE f.deleted_at IS NULL AND (f.visit_status = 'Conducted' OR f.lead_status IN ('Visit Completed', 'Visited') OR f.follow_up_type IN ('visit','Face To Face'))
                            $dateSqlF $projF $scopeF"
            ],
        ];

        // Synonyms mapping
        $aliases = [
            'leads_received'               => 'stage_1',
            'received'                     => 'stage_1',
            'contacted'                    => 'stage_2',
            'no_response'                  => 'no_response_leads',
            'uncontacted_leads'            => 'uncontacted',
            'stage_uncontacted'            => 'uncontacted',
            'will_visit'                   => 'stage_3',
            'stage_3_will_visit'           => 'stage_3',
            'visited'                      => 'stage_4',
            'stage_4_visited'              => 'stage_4',
            'booked'                       => 'stage_5',
            'stage_5_booked'               => 'stage_5',
            'stage_booked'                 => 'stage_5',
            'confirmed'                    => 'confirmed_sales',
            'booking_collection'           => 'collection',
            'overdue_followups'            => 'overdue',
            'today_followup'               => 'today_followups',
            'today_follow_up'              => 'today_followups',
            'today_followups'              => 'today_followups',
            'due_today'                    => 'today_followups',
            'followups_due_today'          => 'today_followups',
            'site_visits_next_7_days'      => 'upcoming_visits',
            'payment_pending_verification' => 'unverified_bookings',
            'clients_onboarded'            => 'onboarded',
            'activity_followups'           => 'follow_ups',
        ];

        $targetKey = $aliases[$key] ?? $key;

        // Ensure full coverage for today's followups & live queues without pagination cut-off
        if ($targetKey === 'today_followups' || $targetKey === 'due_today') {
            $limit = max($limit, 5000);
        }

        if (isset($queries[$targetKey])) {
            $def = $queries[$targetKey];
            $sql = "SELECT * FROM (" . $def['sql'] . ") x ORDER BY event_date DESC LIMIT " . (int) $limit;
            $res = $this->db->query($sql);
            $rows = [];
            while ($res && $r = $res->fetch_assoc()) {
                $oid = $r['owner_id'] ? (int) $r['owner_id'] : null;
                $leadTeamId = !empty($r['lead_team_id']) ? (int) $r['lead_team_id'] : null;

                // Owner name: if assigned_id is empty or 0, show "Not Assigned"
                if ($oid && isset($this->users[$oid])) {
                    $r['owner_name'] = $this->users[$oid]['name'];
                } elseif ($oid) {
                    $r['owner_name'] = 'User #' . $oid;
                } else {
                    $r['owner_name'] = 'Not Assigned';
                }

                // Team name: lookup assigned team_id
                $userTeamId = ($oid && isset($this->users[$oid]['team_id']) && $this->users[$oid]['team_id'] > 0) ? (int) $this->users[$oid]['team_id'] : null;
                $effectiveTeamId = $leadTeamId ?: $userTeamId;

                if ($effectiveTeamId && isset($this->teams[$effectiveTeamId])) {
                    $r['team_name'] = $this->teams[$effectiveTeamId]['name'];
                } elseif ($userTeamId && isset($this->teams[$userTeamId])) {
                    $r['team_name'] = $this->teams[$userTeamId]['name'];
                } elseif ($oid) {
                    [$tk] = $this->bucket($oid);
                    $r['team_name'] = $this->teamLabel($tk);
                } else {
                    $r['team_name'] = '—';
                }
                $rows[] = $r;
            }
            $colSummary = null;
            if ($targetKey === 'collection') {
                $summarySql = "SELECT 
                    COUNT(*) AS total_count,
                    COALESCE(SUM(pay.amount), 0) AS total_amt,
                    COUNT(CASE WHEN $newBookingCond THEN 1 END) AS new_count,
                    COALESCE(SUM(CASE WHEN $newBookingCond THEN pay.amount ELSE 0 END), 0) AS new_amt,
                    COUNT(CASE WHEN NOT ($newBookingCond) THEN 1 END) AS prev_count,
                    COALESCE(SUM(CASE WHEN NOT ($newBookingCond) THEN pay.amount ELSE 0 END), 0) AS prev_amt
                FROM lead_payments pay
                JOIN lead_bookings b ON b.id = pay.booking_id AND b.deleted_at IS NULL AND b.booking_status IN ('booked','completed')
                JOIN leads l ON l.id = b.lead_id
                WHERE COALESCE(pay.is_trashed, 0) = 0 
                  AND pay.verification_status = 'verified' 
                  AND pay.payment_status IN ('paid','partially_paid')
                  $dateSqlP $projB $scopeB";
                $sRes = $this->db->query($summarySql);
                if ($sRes && $sr = $sRes->fetch_assoc()) {
                    $colSummary = [
                        'total_amt' => (float) $sr['total_amt'],
                        'total_count' => (int) $sr['total_count'],
                        'new_booking_amt' => (float) $sr['new_amt'],
                        'new_booking_count' => (int) $sr['new_count'],
                        'prev_booking_amt' => (float) $sr['prev_amt'],
                        'prev_booking_count' => (int) $sr['prev_count'],
                    ];
                }
            }

            $todaySummary = null;
            if ($targetKey === 'today_followups' || $targetKey === 'due_today') {
                $byExec = [];
                $totComp = 0;
                $totIncomp = 0;
                foreach ($rows as $r) {
                    $oid = (int) ($r['owner_id'] ?? 0);
                    $oname = $r['owner_name'] ?? 'Not Assigned';
                    $tname = $r['team_name'] ?? '—';
                    if (!isset($byExec[$oid])) {
                        $byExec[$oid] = [
                            'owner_id' => $oid,
                            'owner_name' => $oname,
                            'team_name' => $tname,
                            'total' => 0,
                            'completed' => 0,
                            'incomplete' => 0,
                        ];
                    }
                    $byExec[$oid]['total']++;
                    if (!empty($r['is_completed'])) {
                        $byExec[$oid]['completed']++;
                        $totComp++;
                    } else {
                        $byExec[$oid]['incomplete']++;
                        $totIncomp++;
                    }
                }
                uasort($byExec, fn($a, $b) => ($b['incomplete'] - $a['incomplete']) ?: ($b['total'] - $a['total']));
                $todaySummary = [
                    'total' => count($rows),
                    'completed' => $totComp,
                    'incomplete' => $totIncomp,
                    'by_executive' => array_values($byExec),
                ];
            }

            $cnt = $this->db->query("SELECT COUNT(*) c FROM (" . $def['sql'] . ") x");
            $out = [
                'label' => $def['label'],
                'description' => $def['description'],
                'rows' => $rows,
                'total' => $cnt ? (int) $cnt->fetch_assoc()['c'] : count($rows),
            ];
            if ($colSummary) {
                $out['collection_summary'] = $colSummary;
            }
            if ($todaySummary) {
                $out['today_summary'] = $todaySummary;
            }
            return $out;
        }

        // Fallback to data quality gap definitions
        $defs = $this->gapDefinitions();
        if (isset($defs[$key])) {
            $sql = "SELECT * FROM (" . $defs[$key]['sql'] . ") x ORDER BY event_date DESC LIMIT " . (int) $limit;
            $res = $this->db->query($sql);
            $rows = [];
            while ($res && $r = $res->fetch_assoc()) {
                $oid = $r['owner_id'] ? (int) $r['owner_id'] : null;
                $leadTeamId = !empty($r['lead_team_id']) ? (int) $r['lead_team_id'] : null;

                // Owner name: if assigned_id is empty or 0, show "Not Assigned"
                if ($oid && isset($this->users[$oid])) {
                    $r['owner_name'] = $this->users[$oid]['name'];
                } elseif ($oid) {
                    $r['owner_name'] = 'User #' . $oid;
                } else {
                    $r['owner_name'] = 'Not Assigned';
                }

                // Team name: lookup assigned team_id
                $userTeamId = ($oid && isset($this->users[$oid]['team_id']) && $this->users[$oid]['team_id'] > 0) ? (int) $this->users[$oid]['team_id'] : null;
                $effectiveTeamId = $leadTeamId ?: $userTeamId;

                if ($effectiveTeamId && isset($this->teams[$effectiveTeamId])) {
                    $r['team_name'] = $this->teams[$effectiveTeamId]['name'];
                } elseif ($userTeamId && isset($this->teams[$userTeamId])) {
                    $r['team_name'] = $this->teams[$userTeamId]['name'];
                } elseif ($oid) {
                    [$tk] = $this->bucket($oid);
                    $r['team_name'] = $this->teamLabel($tk);
                } else {
                    $r['team_name'] = '—';
                }
                $rows[] = $r;
            }
            $cnt = $this->db->query("SELECT COUNT(*) c FROM (" . $defs[$key]['sql'] . ") x");
            return [
                'label' => $defs[$key]['label'],
                'description' => $defs[$key]['description'],
                'rows' => $rows,
                'total' => $cnt ? (int) $cnt->fetch_assoc()['c'] : count($rows),
            ];
        }

        return ['label' => 'Records', 'description' => '', 'rows' => [], 'total' => 0];
    }

    /** Backward compatibility alias for data health gap drilldown. */
    public function gapDetails(string $key, int $limit = 300): array
    {
        return $this->drillDown($key, [], [], $limit);
    }
}
