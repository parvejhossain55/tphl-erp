<?php
$ck = $pack['collection']['kpis'] ?? [];
$cs = $pack['cashout']['summary'] ?? [];
$rf = $pack['red_flags']['summary'] ?? [];
$byDept = $pack['cashout']['by_department'] ?? [];
$bySrc  = $pack['collection']['by_source'] ?? [];
$throughput = $pack['throughput'] ?? [];
$netFlow = (float)($pack['net_cashflow'] ?? 0);
$grand = max(1, (float)($cs['total_paid'] ?? 0));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Executive Internal Audit Pack</title>
    <style>
        @page { size: A4 portrait; margin: 14mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #111; margin: 0; }
        .hdr { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #111; padding-bottom: 8px; margin-bottom: 14px; }
        .hdr h2 { margin: 0; font-size: 16px; }
        .meta { font-size: 10px; color: #444; text-align: right; }
        .kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 14px; }
        .kpi { border: 1px solid #bbb; padding: 6px 8px; }
        .kpi .lbl { font-size: 9px; text-transform: uppercase; color: #555; }
        .kpi .val { font-size: 13px; font-weight: bold; margin-top: 2px; }
        h4 { margin: 14px 0 6px; font-size: 12px; text-transform: uppercase; border-bottom: 1px solid #ccc; padding-bottom: 3px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #ccc; padding: 5px 7px; text-align: left; }
        th { background: #f1f5f9; font-weight: bold; }
        .num { text-align: right; white-space: nowrap; }
        .ctr { text-align: center; }
        .sign { display: flex; justify-content: space-between; margin-top: 40px; }
        .sign div { width: 28%; border-top: 1px solid #111; text-align: center; padding-top: 4px; font-size: 10px; }
        .no-print { margin-bottom: 10px; text-align: right; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding:6px 14px; cursor:pointer; font-weight:bold;">Print / Save Executive PDF</button>
    </div>
    <div class="hdr">
        <div>
            <h2>TPHL — Executive Internal Audit &amp; QC Pack</h2>
            <div>Reporting Period: <strong><?= htmlspecialchars($filters['period_label'] ?? '') ?></strong></div>
        </div>
        <div class="meta">
            Prepared by: <?= htmlspecialchars($printedBy ?? 'Audit Head') ?><br>
            Generated: <?= date('d M Y, h:i A') ?>
        </div>
    </div>

    <div class="kpis">
        <div class="kpi"><div class="lbl">Verified Cash-In</div><div class="val">৳<?= number_format((float)($ck['net_verified_cashin'] ?? 0), 2) ?></div></div>
        <div class="kpi"><div class="lbl">Total Cash-Out</div><div class="val">৳<?= number_format((float)($cs['total_paid'] ?? 0), 2) ?></div></div>
        <div class="kpi"><div class="lbl">Net Cash Flow</div><div class="val">৳<?= number_format($netFlow, 2) ?></div></div>
        <div class="kpi"><div class="lbl">Audit Cost Savings</div><div class="val">৳<?= number_format((float)($rf['savings_amount'] ?? 0), 2) ?></div></div>
    </div>

    <h4>1. Department-Wise Cashout Summary</h4>
    <table>
        <thead><tr><th>Department</th><th class="ctr">Txns</th><th class="num">Paid (BDT)</th><th class="num">% Share</th></tr></thead>
        <tbody>
            <?php foreach ($byDept as $d): ?>
                <tr>
                    <td><?= htmlspecialchars($d['department_name']) ?></td>
                    <td class="ctr"><?= (int)$d['count'] ?></td>
                    <td class="num"><strong><?= number_format((float)$d['total_paid'], 2) ?></strong></td>
                    <td class="num"><?= number_format(($d['total_paid'] / $grand) * 100, 1) ?>%</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h4>2. Collection Reconciliation (CED vs Accounts)</h4>
    <table>
        <thead><tr><th>Source</th><th class="num">Entered</th><th class="num">Verified</th><th class="num">Pending</th><th class="num">Rejected</th></tr></thead>
        <tbody>
            <?php foreach ($bySrc as $s): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($s['source']) ?></strong></td>
                    <td class="num"><?= number_format((float)$s['total_entered'], 2) ?></td>
                    <td class="num"><strong><?= number_format((float)$s['verified_amt'], 2) ?></strong></td>
                    <td class="num"><?= number_format((float)$s['pending_amt'], 2) ?></td>
                    <td class="num"><?= number_format((float)$s['rejected_amt'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h4>3. Risk &amp; Exception Summary</h4>
    <table>
        <tbody>
            <tr><td>Open Unsettled Advances / Petty Cash</td><td class="ctr"><?= (int)($rf['unsettled_count'] ?? 0) ?> items</td><td class="num"><strong>৳<?= number_format((float)($rf['unsettled_amount'] ?? 0), 2) ?></strong></td></tr>
            <tr><td>Trashed / Deleted Client Payments</td><td class="ctr"><?= (int)($rf['trashed_count'] ?? 0) ?> items</td><td class="num">৳<?= number_format((float)($rf['trashed_amount'] ?? 0), 2) ?></td></tr>
            <tr><td>Force-Verified Payments</td><td class="ctr"><?= (int)($rf['force_verify_cnt'] ?? 0) ?> items</td><td class="num">—</td></tr>
            <tr><td>Discounts &amp; Penalty Waivers</td><td class="ctr"><?= (int)($rf['waiver_count'] ?? 0) ?> items</td><td class="num">৳<?= number_format((float)($rf['waiver_amount'] ?? 0), 2) ?></td></tr>
            <tr><td>Total Items Audited by QC &amp; Internal Audit</td><td class="ctr"><?= (int)($pack['total_audited'] ?? 0) ?> items</td><td class="num">Savings: ৳<?= number_format((float)($rf['savings_amount'] ?? 0), 2) ?></td></tr>
        </tbody>
    </table>

    <div class="sign">
        <div>Prepared By (Internal Audit)</div>
        <div>Reviewed By (QC &amp; Audit Head)</div>
        <div>Approved By (Management / Director)</div>
    </div>
</body>
</html>
