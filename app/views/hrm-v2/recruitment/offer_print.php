<?php
$v2Title = 'Official Offer Letter — ' . $offer['ref_number'];
$v2Subtitle = $offer['full_name'] . ' • ' . $offer['desig_name'];
$v2ActionsHtml = '<button class="btn btn-sm text-white" style="background:#0f6b43;" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Print Offer Letter</button><a href="' . $base_url . '/hrm-v2/recruitment?tab=offers" class="btn btn-sm btn-outline-secondary">Back</a>';
require __DIR__ . '/../_partials/header_tabs.php';
?>
<div class="app__slide-wrapper">
    <div class="card border-0 shadow-sm mx-auto" style="max-width:800px;">
        <div class="card-body p-5">
            <div class="border-bottom pb-3 mb-4 d-flex justify-content-between">
                <div><h4 class="fw-bold mb-0" style="color:#0f6b43;">THE PREMIUM HOMES LTD.</h4><div class="small text-muted">Human Resources Division</div></div>
                <div class="text-end small"><div><strong>Ref:</strong> <?= hrmV2E($offer['ref_number']) ?></div><div><strong>Date:</strong> <?= hrmV2Date($offer['offer_date']) ?></div></div>
            </div>
            <h5 class="fw-bold mb-3"><?= hrmV2E($offer['subject']) ?></h5>
            <div style="white-space:pre-line;line-height:1.7;"><?= hrmV2E($offer['body_html']) ?></div>
            <div class="mt-5 pt-4 border-top d-flex justify-content-between small">
                <div><strong>Authorized Signatory</strong><br><?= hrmV2E($offer['signatory_name']) ?><br><?= hrmV2E($offer['signatory_title']) ?></div>
                <div class="text-end"><strong>Candidate Acceptance</strong><br><?= hrmV2E($offer['full_name']) ?><br>Date: ___________________</div>
            </div>
        </div>
    </div>
</div>
