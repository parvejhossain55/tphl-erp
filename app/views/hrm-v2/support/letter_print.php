<?php
$v2Title = 'Official Letter — ' . ($letter['ref_number'] ?: ('#' . $letter['id']));
$v2Subtitle = $letter['letter_type'] . ' • ' . $letter['full_name'];
$v2ActionsHtml = '<button class="btn btn-sm text-white" style="background:#0f6b43;" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Print Letter</button><a href="' . $base_url . '/hrm-v2/letters" class="btn btn-sm btn-outline-secondary">Back</a>';
require __DIR__ . '/../_partials/header_tabs.php';
?>
<div class="app__slide-wrapper">
    <div class="card border-0 shadow-sm mx-auto" style="max-width:800px;">
        <div class="card-body p-5">
            <div class="border-bottom pb-3 mb-4 d-flex justify-content-between">
                <div><h4 class="fw-bold mb-0" style="color:#0f6b43;">THE PREMIUM HOMES LTD.</h4><div class="small text-muted">Human Resources Division</div></div>
                <div class="text-end small"><div><strong>Ref:</strong> <?= hrmV2E($letter['ref_number']) ?></div><div><strong>Date:</strong> <?= hrmV2Date($letter['letter_date']) ?></div></div>
            </div>
            <div class="mb-3 small">
                <strong>To:</strong> <?= hrmV2E($letter['full_name']) ?> (<?= hrmV2E($letter['emp_code']) ?>)<br>
                <?= hrmV2E($letter['desig_name']) ?>, <?= hrmV2E($letter['dept_name']) ?>
            </div>
            <h5 class="fw-bold mb-3">Subject: <?= hrmV2E($letter['subject']) ?></h5>
            <div style="white-space:pre-line;line-height:1.7;"><?= hrmV2E(strip_tags((string) $letter['body'])) ?></div>
            <div class="mt-5 pt-4 border-top small">
                <strong><?= hrmV2E($letter['signatory_name'] ?: 'Head of Human Resources') ?></strong><br>
                <?= hrmV2E($letter['signatory_title'] ?: 'Human Resources Division') ?><br>
                The Premium Homes Ltd.
            </div>
        </div>
    </div>
</div>
