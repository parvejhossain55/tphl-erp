<?php
ob_start();
?>
<!-- Quick Pending HR Actions Bar -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <a href="<?= $base_url ?>/hrm-v2/attendance?tab=leaves" class="text-decoration-none">
            <div class="card border-0 shadow-xs h-100"><div class="card-body py-3 d-flex justify-content-between align-items-center"><div><div class="small text-muted">Pending Leaves</div><h5 class="fw-bold mb-0 text-dark"><?= (int) $pendingLeaves ?></h5></div><i class="fa-solid fa-plane-departure text-success fs-5"></i></div></div>
        </a>
    </div>
    <div class="col-md-3 col-6">
        <a href="<?= $base_url ?>/hrm-v2/attendance?tab=lates" class="text-decoration-none">
            <div class="card border-0 shadow-xs h-100"><div class="card-body py-3 d-flex justify-content-between align-items-center"><div><div class="small text-muted">Pending Late Excuses</div><h5 class="fw-bold mb-0 text-dark"><?= (int) $pendingLates ?></h5></div><i class="fa-solid fa-clock text-warning fs-5"></i></div></div>
        </a>
    </div>
    <div class="col-md-3 col-6">
        <a href="<?= $base_url ?>/hrm-v2/attendance?tab=manuals" class="text-decoration-none">
            <div class="card border-0 shadow-xs h-100"><div class="card-body py-3 d-flex justify-content-between align-items-center"><div><div class="small text-muted">Manual Punch Reqs</div><h5 class="fw-bold mb-0 text-dark"><?= (int) $pendingManual ?></h5></div><i class="fa-solid fa-fingerprint text-info fs-5"></i></div></div>
        </a>
    </div>
    <div class="col-md-3 col-6">
        <a href="<?= $base_url ?>/hrm-v2/helpdesk" class="text-decoration-none">
            <div class="card border-0 shadow-xs h-100"><div class="card-body py-3 d-flex justify-content-between align-items-center"><div><div class="small text-muted">Open HR Tickets</div><h5 class="fw-bold mb-0 text-dark"><?= (int) $openTickets ?></h5></div><i class="fa-solid fa-headset text-primary fs-5"></i></div></div>
        </a>
    </div>
</div>
<?php
$extraSectionHtml = ob_get_clean();
require __DIR__ . '/_v1_style_dashboard.php';
