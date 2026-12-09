<?php
$summary = $data['summary'] ?? [];
$byDept  = $data['by_department'] ?? [];
$rows    = $data['rows'] ?? [];
$grand   = max(1, (float)($summary['total_paid'] ?? 0));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Department-Wise Cashout Audit Report</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #111; margin: 0; }
        .hdr { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #111; padding-bottom: 6px; margin-bottom: 12px; }
        .hdr h2 { margin: 0; font-size: 16px; }
        .meta { font-size: 10px; color: #444; text-align: right; }
        .kpis { display: flex; gap: 12px; margin-bottom: 12px; }
        .kpi { flex: 1; border: 1px solid #bbb; padding: 6px 10px; }
        .kpi .lbl { font-size: 9px; text-transform: uppercase; color: #555; }
        .kpi .val { font-size: 14px; font-weight: bold; margin-top: 2px; }
        h4 { margin: 12px 0 6px; font-size: 12px; text-transform: uppercase; border-bottom: 1px solid #ccc; padding-bottom: 3px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; }
        th { background: #f1f5f9; font-weight: bold; }
        .num { text-align: right; white-space: nowrap; }
        .ctr { text-align: center; }
        .no-print { margin-bottom: 10px; text-align: right; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding:6px 14px; cursor:pointer; font-weight:bold;">Print / Save as PDF</button>
    </div>
    <div class="hdr">
        <div>
            <h2>TPHL — Department-Wise Cashout Audit Report</h2>
            <div>Period: <strong><?= htmlspecialchars($filters['period_label'] ?? '') ?></strong></div>
        </div>
        <div class="meta">
            Printed by: <?= htmlspecialchars($printedBy ?? 'Audit User') ?><br>
            Generated: <?= date('d M Y, h:i A') ?>
        </div>
    </div>

    <div class="kpis">
        <div class="kpi"><div class="lbl">Total Paid Cashout</div><div class="val">৳<?= number_format((float)($summary['total_paid'] ?? 0), 2) ?></div></div>
        <div class="kpi"><div class="lbl">Total Transactions</div><div class="val"><?= (int)($summary['total_count'] ?? 0) ?></div></div>
        <div class="kpi"><div class="lbl">Top Department</div><div class="val"><?= htmlspecialchars($summary['top_department'] ?? 'N/A') ?></div></div>
        <div class="kpi"><div class="lbl">QC Audited Txns</div><div class="val"><?= (int)($summary['audited_count'] ?? 0) ?></div></div>
    </div>

    <h4>1. Department-Wise Summary</h4>
    <table>
        <thead><tr><th>Department</th><th class="ctr">Transactions</th><th class="num">Requested (BDT)</th><th class="num">Paid (BDT)</th><th class="num">% Share</th></tr></thead>
        <tbody>
            <?php foreach ($byDept as $d): ?>
                <tr>
                    <td><?= htmlspecialchars($d['department_name']) ?></td>
                    <td class="ctr"><?= (int)$d['count'] ?></td>
                    <td class="num"><?= number_format((float)$d['total_requested'], 2) ?></td>
                    <td class="num"><strong><?= number_format((float)$d['total_paid'], 2) ?></strong></td>
                    <td class="num"><?= number_format(($d['total_paid'] / $grand) * 100, 1) ?>%</td>
                </tr>
            <?php endforeach; ?>
            <tr style="background:#f8fafc; font-weight:bold;">
                <td>GRAND TOTAL</td>
                <td class="ctr"><?= (int)($summary['total_count'] ?? 0) ?></td>
                <td class="num"><?= number_format((float)($summary['total_requested'] ?? 0), 2) ?></td>
                <td class="num"><?= number_format((float)($summary['total_paid'] ?? 0), 2) ?></td>
                <td class="num">100.0%</td>
            </tr>
        </tbody>
    </table>

    <h4>2. Detailed Transactions (<?= count($rows) ?> Records)</h4>
    <table>
        <thead><tr><th>Date</th><th>Ref</th><th>Stream</th><th>Department</th><th>Project</th><th>Requester</th><th>Description</th><th>Method</th><th class="num">Paid (BDT)</th></tr></thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['txn_date'] ?? '') ?></td>
                    <td><?= htmlspecialchars($r['ref_no'] ?? '') ?></td>
                    <td><?= htmlspecialchars($r['stream_label'] ?? '') ?></td>
                    <td><?= htmlspecialchars($r['department_name'] ?? '') ?></td>
                    <td><?= htmlspecialchars($r['project_name'] ?? '') ?></td>
                    <td><?= htmlspecialchars($r['requester_name'] ?? '') ?></td>
                    <td><?= htmlspecialchars($r['description'] ?? '') ?></td>
                    <td><?= strtoupper(htmlspecialchars($r['payment_method'] ?? '')) ?></td>
                    <td class="num"><?= number_format((float)$r['paid_amount'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
