<?php
/**
 * TPHL-ERP — HRM V2 Nightly Auto-Roster & Meal Sync CLI Cron Script
 *
 * Strictly CLI-only. Safe to run repeatedly (idempotent + preserves existing Present punches).
 *
 * Recommended Linux VPS crontab (runs daily at 11:05 PM Asia/Dhaka):
 *   5 23 * * * /usr/bin/php /path/to/TPHL-ERP/database/cron/process_daily_attendance.php >> /var/log/tphl_hrm_v2_cron.log 2>&1
 *
 * Optional CLI flags:
 *   --date=YYYY-MM-DD                     Process a single date (defaults to today in Asia/Dhaka)
 *   --from=YYYY-MM-DD --to=YYYY-MM-DD     Process a date range (max 31 days per run)
 *   --dry-run                             Preview target range & active employee count without writing
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

date_default_timezone_set('Asia/Dhaka');
mysqli_report(MYSQLI_REPORT_OFF);

$root = dirname(__DIR__, 2);
$configFile = $root . '/app/config/config.php';
if (!is_file($configFile)) {
    fwrite(STDERR, "[" . date('Y-m-d H:i:s') . "] ERROR: Config file not found at {$configFile}\n");
    exit(1);
}

$config = require $configFile;
$db = new mysqli($config['db_host'], $config['db_user'], $config['db_pass'], $config['db_name']);
if ($db->connect_error) {
    fwrite(STDERR, "[" . date('Y-m-d H:i:s') . "] ERROR: DB connection failed: {$db->connect_error}\n");
    exit(1);
}
$db->set_charset('utf8mb4');

// Parse CLI arguments
$opts = getopt('', ['date::', 'from::', 'to::', 'dry-run']);
$today = date('Y-m-d');
$validDate = static fn($v): bool => is_string($v) && (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $v);

if (!empty($opts['from']) && $validDate($opts['from'])) {
    $fromDate = $opts['from'];
    $toDate   = (!empty($opts['to']) && $validDate($opts['to'])) ? $opts['to'] : $fromDate;
} elseif (!empty($opts['date']) && $validDate($opts['date'])) {
    $fromDate = $opts['date'];
    $toDate   = $opts['date'];
} else {
    $fromDate = $today;
    $toDate   = $today;
}

if ($fromDate > $toDate) {
    [$fromDate, $toDate] = [$toDate, $fromDate];
}

$dryRun = array_key_exists('dry-run', $opts);
echo "[" . date('Y-m-d H:i:s') . "] HRM V2 Daily Roster Cron started (Range: {$fromDate} -> {$toDate}" . ($dryRun ? ' [DRY RUN]' : '') . ")\n";

if ($dryRun) {
    $empCnt = (int) ($db->query("SELECT COUNT(*) c FROM employees WHERE deleted_at IS NULL AND LOWER(COALESCE(employee_status,'active')) IN ('active','probation','confirmed','1','')")->fetch_assoc()['c'] ?? 0);
    echo "[" . date('Y-m-d H:i:s') . "] Dry-run OK: {$empCnt} active employees would be evaluated for {$fromDate} -> {$toDate}.\n";
    $db->close();
    exit(0);
}

require_once $root . '/app/services/HrmV2AttendanceEngine.php';
require_once $root . '/app/services/HrmV2MealService.php';

$t0 = microtime(true);

// 1. Backfill any missing attendances.employee_id from office_id before processing
$bfStmt = $db->prepare("
    UPDATE attendances a
    INNER JOIN employees e ON e.employee_id = a.office_id AND e.deleted_at IS NULL
    SET a.employee_id = e.id
    WHERE (a.employee_id IS NULL OR a.employee_id = 0)
      AND a.office_id IS NOT NULL AND a.office_id != ''
      AND a.attendance_date BETWEEN ? AND ?
");
if ($bfStmt) {
    $bfStmt->bind_param('ss', $fromDate, $toDate);
    $bfStmt->execute();
    $bfStmt->close();
}

// 2. Process In-House Attendance Roster (Present/Late/Absent/Leave/Off Day/Holiday — preserving any existing Present punches!)
$attEngine = new HrmV2AttendanceEngine($db);
$attResult = $attEngine->processDateRange($fromDate, $toDate);

// 3. Sync Attendance -> Office Subsidized Meal Records (respecting Meal ON/OFF, Opt-Outs, and Manual HR Overrides)
$mealSvc    = new \HrmV2\HrmV2MealService($db);
$mealResult = $mealSvc->syncAttendanceWithMeals($fromDate, $toDate, null, 1);

$elapsed = round(microtime(true) - $t0, 2);
echo "[" . date('Y-m-d H:i:s') . "] COMPLETED in {$elapsed}s | Days: {$attResult['days']} | Active Staff: {$attResult['employees']} | Attendance Rows Synced: {$attResult['records']} | Meals Auto-Counted: {$mealResult['synced']} | Opt-Outs Respected: {$mealResult['skipped_opt_out']}\n";

$db->close();
exit(0);
