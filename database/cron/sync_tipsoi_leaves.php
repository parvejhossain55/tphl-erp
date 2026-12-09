<?php
/**
 * TPHL-ERP — Tipsoi Leave Balances & Full Leave Approval History Sync Script (CLI-Only, Idempotent)
 *
 * Syncs from Tipsoi API into local ERP tables (`leave_types`, `employee_leave_balances`, `employee_leaves`)
 * with zero data loss and full 2-step approval trail (Supervisor + HR approver names, remarks, timestamps).
 *
 * Safe to run repeatedly:
 *   - Uses UNIQUE `employee_leaves.tipsoi_leave_id` so Tipsoi leaves update cleanly (Pending -> Approved/Rejected)
 *     without ever duplicating or touching native ERP leaves (`tipsoi_leave_id IS NULL`).
 *   - Only updates employees returned by Tipsoi; dummy/test employees remain 100% untouched.
 *   - When moving 100% off Tipsoi later, simply disable this cron job — HRM V2 runs independently.
 *
 * Usage:
 *   Full historical import (all pages):
 *     php database/cron/sync_tipsoi_leaves.php
 *   Fast ongoing transition cron (latest 3 pages = 300 applications + all 295 balances):
 *     php database/cron/sync_tipsoi_leaves.php --pages=3
 *   Dry-run preview:
 *     php database/cron/sync_tipsoi_leaves.php --dry-run
 *
 * Recommended Linux VPS crontab during Tipsoi transition (every 30 minutes):
 *   *\/30 * * * * /usr/bin/php /var/www/html/TPHL-ERP/database/cron/sync_tipsoi_leaves.php --pages=3 >> /var/log/tphl_tipsoi_leave_sync.log 2>&1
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
    fwrite(STDERR, "[" . date('Y-m-d H:i:s') . "] ERROR: Config not found at {$configFile}\n");
    exit(1);
}

$config = require $configFile;
$db = new mysqli($config['db_host'], $config['db_user'], $config['db_pass'], $config['db_name']);
if ($db->connect_error) {
    fwrite(STDERR, "[" . date('Y-m-d H:i:s') . "] ERROR: DB connection failed: {$db->connect_error}\n");
    exit(1);
}
$db->set_charset('utf8mb4');

$opts     = getopt('', ['year::', 'pages::', 'dry-run']);
$year     = (!empty($opts['year']) && preg_match('/^\d{4}$/', (string) $opts['year'])) ? (int) $opts['year'] : (int) date('Y');
$maxPages = isset($opts['pages']) ? max(0, (int) $opts['pages']) : 0; // 0 = all pages
$dryRun   = array_key_exists('dry-run', $opts);
$t0       = microtime(true);

echo "[" . date('Y-m-d H:i:s') . "] Tipsoi Leave Sync started (Year: {$year}, MaxPages: " . ($maxPages === 0 ? 'ALL' : $maxPages) . ($dryRun ? ' [DRY RUN]' : '') . ")\n";

require_once $root . '/app/services/ExternalApiService.php';
$api   = new ExternalApiService($db);
$token = $api->getBearerToken();
if (!$token) {
    fwrite(STDERR, "[" . date('Y-m-d H:i:s') . "] ERROR: Failed to authenticate with Tipsoi API.\n");
    $db->close();
    exit(1);
}

$tipsoiGet = static function (string $url) use ($token): array {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $token, 'Accept: application/json']);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 90);
    $res  = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    return [$code, $err, is_string($res) ? json_decode($res, true) : null];
};

$normOffice = static function ($v): string {
    $s = trim((string) $v);
    return preg_match('/^\d+$/', $s) ? (string) intval($s) : strtoupper($s);
};

$normName = static function ($v): string {
    $s = strtolower(trim((string) $v));
    return preg_replace('/\s+/', ' ', $s);
};

// Build local employee & user lookup maps
$officeToEmpId = [];
$nameToEmpId   = [];
$empRes = $db->query("SELECT id, employee_id, smart_employee_code, full_name FROM employees WHERE deleted_at IS NULL");
if ($empRes) {
    while ($er = $empRes->fetch_assoc()) {
        $eid = (int) $er['id'];
        $oid = $normOffice($er['employee_id'] ?? '');
        if ($oid !== '') $officeToEmpId[$oid] = $eid;
        $sc = $normOffice($er['smart_employee_code'] ?? '');
        if ($sc !== '' && !isset($officeToEmpId[$sc])) $officeToEmpId[$sc] = $eid;
        $nm = $normName($er['full_name'] ?? '');
        if ($nm !== '') $nameToEmpId[$nm] = $eid;
    }
}

$nameToUserId = [];
$uRes = $db->query("SELECT id, full_name FROM users");
if ($uRes) {
    while ($ur = $uRes->fetch_assoc()) {
        $nm = $normName($ur['full_name'] ?? '');
        if ($nm !== '') $nameToUserId[$nm] = (int) $ur['id'];
    }
}

// 1. Load & align leave_types with Tipsoi categories
$catMap = []; // lower(name) => id
$ltRes = $db->query("SELECT id, name FROM leave_types");
if ($ltRes) {
    while ($lt = $ltRes->fetch_assoc()) {
        $catMap[strtolower(trim((string) $lt['name']))] = (int) $lt['id'];
    }
}

[$cCat, $eCat, $catJson] = $tipsoiGet("https://app.tipsoi.ai/inovace-client/api/v1/leave-category");
if ($cCat === 200 && !empty($catJson['leaveCategoryList'])) {
    $insLt = $db->prepare("INSERT INTO leave_types (name, total_days, is_paid, is_active, allow_half_day, is_duty_leave, created_at, updated_at) VALUES (?, ?, ?, 1, 1, ?, NOW(), NOW())");
    foreach ($catJson['leaveCategoryList'] as $cat) {
        $cName = trim((string) ($cat['name'] ?? ''));
        $cKey  = strtolower($cName);
        if ($cName === '' || $cKey === 'off day') continue;
        if (!isset($catMap[$cKey]) && !$dryRun && $insLt) {
            $isPaid = str_contains($cKey, 'without pay') || str_contains($cKey, 'lwp') ? 0 : 1;
            $isDuty = str_contains($cKey, 'duty') ? 1 : 0;
            $defDays = str_contains($cKey, 'sick') || str_contains($cKey, 'casual') ? 14 : (str_contains($cKey, 'lwp') ? 60 : 0);
            $insLt->bind_param('siii', $cName, $defDays, $isPaid, $isDuty);
            if ($insLt->execute()) {
                $catMap[$cKey] = (int) $db->insert_id;
            }
        }
    }
    if ($insLt) $insLt->close();
}

// 2. Fetch & Sync All Employees' Leave Balances from Tipsoi
$fromMs = strtotime("{$year}-01-01 00:00:00") * 1000;
$toMs   = strtotime("{$year}-12-31 23:59:59") * 1000;
$balUrl = "https://app.tipsoi.ai/inovace-client/api/v1/attendance/leave-balance?" . http_build_query([
    'officeId' => 4699, 'order' => 'asc', 'pageNumber' => 0, 'perPage' => 2000,
    'sortKey' => 'reportPosition', 'status' => 1, 'from' => $fromMs, 'to' => $toMs,
]);
[$cBal, $eBal, $balJson] = $tipsoiGet($balUrl);
$allBalEmps = ($cBal === 200 && !empty($balJson['responseForAllEmployees'])) ? $balJson['responseForAllEmployees'] : [];

$tipsoiEmpToLocal = [];
$balSynced = 0;
$balMatchedEmps = 0;
$maxEntitledByLtId = [];

$selBal = $db->prepare("SELECT id FROM employee_leave_balances WHERE employee_id = ? AND leave_type_id = ? LIMIT 1");
$updBal = $db->prepare("UPDATE employee_leave_balances SET leave_year = ?, allocated_days = ?, used_days = ?, remaining_days = ?, updated_at = NOW() WHERE id = ?");
$insBal = $db->prepare("INSERT INTO employee_leave_balances (employee_id, leave_type_id, leave_year, allocated_days, used_days, remaining_days, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())");

foreach ($allBalEmps as $eb) {
    $tEmpId = (int) ($eb['employeeId'] ?? 0);
    $oid    = $normOffice($eb['employeeOfficeId'] ?? '');
    $eName  = $normName($eb['employeeName'] ?? '');
    $localId = ($oid !== '' && isset($officeToEmpId[$oid]))
        ? $officeToEmpId[$oid]
        : ($eName !== '' && isset($nameToEmpId[$eName]) ? $nameToEmpId[$eName] : 0);

    if ($localId <= 0) continue;
    if ($tEmpId > 0) $tipsoiEmpToLocal[$tEmpId] = $localId;
    $balMatchedEmps++;

    $dataList = $eb['leaveLeaveInfo']['leaveDataList'] ?? [];
    foreach ($dataList as $item) {
        $cName = trim((string) ($item['leaveCategoryName'] ?? ''));
        $cKey  = strtolower($cName);
        if ($cName === '' || $cKey === 'off day') continue;
        $ltId = $catMap[$cKey] ?? 0;
        if ($ltId <= 0) continue;

        $alloc = round((float) ($item['entitled'] ?? 0), 2);
        $used  = round((float) ($item['used'] ?? 0), 2);
        $rem   = round((float) ($item['balance'] ?? max(0, $alloc - $used)), 2);

        if ($dryRun) {
            $balSynced++;
            continue;
        }
        $selBal->bind_param('ii', $localId, $ltId);
        $selBal->execute();
        $ex = $selBal->get_result()->fetch_assoc();
        if ($ex) {
            $bid = (int) $ex['id'];
            $updBal->bind_param('idddi', $year, $alloc, $used, $rem, $bid);
            if ($updBal->execute()) $balSynced++;
        } else {
            $insBal->bind_param('iiiddd', $localId, $ltId, $year, $alloc, $used, $rem);
            if ($insBal->execute()) $balSynced++;
        }
    }
}
if ($selBal) $selBal->close();
if ($updBal) $updBal->close();
if ($insBal) $insBal->close();

// 3. Fetch & Upsert All Historical Leave Applications & 2-Step Approver Trails
$histUpserted = 0;
$histSkippedUnmatched = 0;
$totalPagesFetched = 0;
$totalTipsoiRecords = 0;

$upsertLeave = $db->prepare("
    INSERT INTO employee_leaves (
        tipsoi_leave_id, employee_id, reporting_user_id, leave_type_id,
        start_date, end_date, requested_days, approved_days,
        day_type, half_day_slot, attachment_path, reason,
        approval_status,
        supervisor_status, supervisor_by, supervisor_name_snapshot, supervisor_approved_at, supervisor_remarks,
        hr_status, hr_approved_by, hr_name_snapshot, hr_approved_at, hr_remarks,
        created_at, updated_at
    ) VALUES (
        ?, ?, ?, ?,
        ?, ?, ?, ?,
        ?, ?, ?, ?,
        ?,
        ?, ?, ?, ?, ?,
        ?, ?, ?, ?, ?,
        ?, NOW()
    )
    ON DUPLICATE KEY UPDATE
        leave_type_id            = VALUES(leave_type_id),
        start_date               = VALUES(start_date),
        end_date                 = VALUES(end_date),
        requested_days           = VALUES(requested_days),
        approved_days            = VALUES(approved_days),
        day_type                 = VALUES(day_type),
        half_day_slot            = VALUES(half_day_slot),
        attachment_path          = COALESCE(NULLIF(VALUES(attachment_path), ''), attachment_path),
        reason                   = VALUES(reason),
        approval_status          = VALUES(approval_status),
        supervisor_status        = VALUES(supervisor_status),
        supervisor_by            = COALESCE(VALUES(supervisor_by), supervisor_by),
        supervisor_name_snapshot = VALUES(supervisor_name_snapshot),
        supervisor_approved_at   = COALESCE(VALUES(supervisor_approved_at), supervisor_approved_at),
        supervisor_remarks       = VALUES(supervisor_remarks),
        hr_status                = VALUES(hr_status),
        hr_approved_by           = COALESCE(VALUES(hr_approved_by), hr_approved_by),
        hr_name_snapshot         = VALUES(hr_name_snapshot),
        hr_approved_at           = COALESCE(VALUES(hr_approved_at), hr_approved_at),
        hr_remarks               = VALUES(hr_remarks),
        updated_at               = NOW()
");

$mapStatus = static function ($code): string {
    $c = (int) $code;
    if ($c === 1) return 'approved';
    if ($c === 2) return 'rejected';
    return 'pending';
};

$page = 0;
$perPage = 100;
while (true) {
    if ($maxPages > 0 && $page >= $maxPages) break;

    $hUrl = "https://app.tipsoi.ai/inovace-client/api/v1/leave-management/leave-history?"
          . "page={$page}&count={$perPage}&status=0&status=1&status=2&keyword=%20";
    [$cH, $eH, $hJson] = $tipsoiGet($hUrl);
    if ($cH !== 200 || !is_array($hJson)) {
        fwrite(STDERR, "[" . date('Y-m-d H:i:s') . "] WARN: Leave history page {$page} returned HTTP {$cH} {$eH}\n");
        break;
    }

    $logs = $hJson['leaveLogList'] ?? [];
    $totalTipsoiRecords = (int) ($hJson['totalRecords'] ?? $totalTipsoiRecords);
    $totalPages         = (int) ($hJson['totalPages'] ?? 1);
    $totalPagesFetched++;

    if (empty($logs)) break;

    foreach ($logs as $lg) {
        $tLeaveId = (int) ($lg['id'] ?? 0);
        if ($tLeaveId <= 0) continue;

        $tEmpId  = (int) ($lg['employeeId'] ?? 0);
        $eName   = $normName($lg['employeeName'] ?? '');
        $localId = ($tEmpId > 0 && isset($tipsoiEmpToLocal[$tEmpId]))
            ? $tipsoiEmpToLocal[$tEmpId]
            : ($eName !== '' && isset($nameToEmpId[$eName]) ? $nameToEmpId[$eName] : 0);

        if ($localId <= 0) {
            $histSkippedUnmatched++;
            continue;
        }

        $catName = trim((string) ($lg['categoryName'] ?? ''));
        $ltId    = $catMap[strtolower($catName)] ?? (reset($catMap) ?: 1);

        $sMs = (int) ($lg['startDate'] ?? 0);
        $eMs = (int) ($lg['endDate'] ?? $sMs);
        if ($sMs <= 0) continue;

        $startDate = date('Y-m-d', (int) floor($sMs / 1000));
        $endDate   = date('Y-m-d', (int) floor(($eMs > 0 ? $eMs : $sMs) / 1000));

        $reqDays = round((float) ($lg['numberOfDays'] ?? 1), 2);
        if ($reqDays <= 0) $reqDays = 1.00;

        $stText  = strtolower(trim((string) ($lg['statusText'] ?? '')));
        $overall = ($stText === 'approved' || (int) ($lg['status'] ?? 0) === 1) ? 'approved'
            : (($stText === 'rejected' || (int) ($lg['status'] ?? 0) === 2) ? 'rejected'
            : (($stText === 'cancelled' || $stText === 'canceled') ? 'cancelled' : 'pending'));
        $appDays = ($overall === 'approved') ? $reqDays : 0.00;

        $dayType  = (strtolower(trim((string) ($lg['typeName'] ?? 'Full'))) === 'half') ? 'half' : 'full';
        $halfSlot = trim((string) ($lg['leaveHalfName'] ?? ''));
        if ($halfSlot === '' || strtoupper($halfSlot) === 'N/A') $halfSlot = null;

        $fileUrl = trim((string) ($lg['fileUrl'] ?? ''));
        $attach  = $fileUrl !== '' ? $fileUrl : null;
        $reason  = trim((string) ($lg['reason'] ?? ''));

        $supName   = trim((string) ($lg['firstApproverName'] ?? ''));
        $supStatus = $mapStatus($lg['firstApprovalStatus'] ?? 0);
        $supRemark = trim((string) ($lg['firstApprovalComment'] ?? ''));
        $supUid    = ($supName !== '' && isset($nameToUserId[$normName($supName)])) ? $nameToUserId[$normName($supName)] : null;

        $hrName    = trim((string) ($lg['secondApproverName'] ?? ''));
        $hrStatus  = $mapStatus($lg['secondApprovalStatus'] ?? 0);
        $hrRemark  = trim((string) ($lg['secondApprovalComment'] ?? ''));
        $hrUid     = ($hrName !== '' && isset($nameToUserId[$normName($hrName)])) ? $nameToUserId[$normName($hrName)] : null;

        $cMs = (int) ($lg['creationDate'] ?? 0);
        $uMs = (int) ($lg['latestUpdateDate'] ?? 0);
        $createdAt = $cMs > 0 ? date('Y-m-d H:i:s', (int) floor($cMs / 1000)) : ($startDate . ' 09:00:00');
        $updatedDt = $uMs > 0 ? date('Y-m-d H:i:s', (int) floor($uMs / 1000)) : $createdAt;

        $supAt = ($supStatus !== 'pending' && $supName !== '') ? $updatedDt : null;
        $hrAt  = ($hrStatus !== 'pending' && $hrName !== '') ? $updatedDt : null;

        if ($dryRun) {
            $histUpserted++;
            continue;
        }

        $upsertLeave->bind_param(
            'iiiissddssssssissssissss',
            $tLeaveId, $localId, $supUid, $ltId,
            $startDate, $endDate, $reqDays, $appDays,
            $dayType, $halfSlot, $attach, $reason,
            $overall,
            $supStatus, $supUid, $supName, $supAt, $supRemark,
            $hrStatus, $hrUid, $hrName, $hrAt, $hrRemark,
            $createdAt
        );
        if ($upsertLeave->execute()) {
            $histUpserted++;
        }
    }

    $page++;
    if ($page >= $totalPages) break;
}

if ($upsertLeave) $upsertLeave->close();

$elapsed = round(microtime(true) - $t0, 2);
echo "[" . date('Y-m-d H:i:s') . "] COMPLETED in {$elapsed}s | Balance Staff Matched: {$balMatchedEmps}/" . count($allBalEmps)
   . " | Balances Synced: {$balSynced} | Leave History Pages: {$totalPagesFetched} (Tipsoi Total: {$totalTipsoiRecords})"
   . " | Leave Records Upserted: {$histUpserted} | Unmatched Skipped: {$histSkippedUnmatched}\n";

$db->close();
exit(0);





// Done! দুটো কাজই হয়ে গেছে:

// Upload Folder ক্লিন ও সেফ:
// লোকাল public/uploads/hrm_v2_punches/-এর টেস্ট সেলফি ফাইল ও ফোল্ডার মুছে দেওয়া হয়েছে—এখন public/uploads/-এ HRM V2-এর কোনো ফাইল নেই।
// আপনার .gitignore-এও public/uploads/* ইগনোর করা আছে, আর PHP কোডে @mkdir(..., 0775, true) থাকায় লাইভ সার্ভারের এক্সিস্টিং public/uploads/-এর কোনো ইমেজ বা ফাইল না ছুঁয়েই দরকারমতো সাব-ফোল্ডার অটো তৈরি হবে।
// লাইভ ডিপ্লয়মেন্ট রানবুক সেভ করা হয়েছে: daily-attendance-sync-corn.sql
// সব ৭টি স্টেপ (DB ব্যাকআপ, কোড পুল, মাস্টার SQL মাইগ্রেশন, Tipsoi Leave ইম্পোর্ট, Dry-Run, ২টি Crontab লাইন এবং পোস্ট-ডিপ্লয় চেকলিস্ট) পরিষ্কার করে -- SQL কমেন্ট ফরম্যাটে লিখে সেভ করে দেওয়া হয়েছে—যাতে পরে লাইভে ডিপ্লয়ের সময় সরাসরি ওখান থেকে দেখে কপি-পেস্ট করে রান করতে পারেন।