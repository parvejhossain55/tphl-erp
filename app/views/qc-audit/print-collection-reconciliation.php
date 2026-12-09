<?php
$k     = $data['kpis'] ?? [];
$bySrc = $data['by_source'] ?? [];
$rows  = $data['rows'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>CED vs Accounts Collection Reconciliation</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #111; margin: 0; }
        .hdr { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #111; padding-bottom: 6px; margin-bottom: 12px; }
        .hdr h2 { margin: 0; font-size: 16px; }
        .meta { font-size: 10px; color: #444; text-align: right; }
        .kpis { display: flex; gap: 10px; margin-bottom: 12px; }
        .kpi { flex: 1; border: 1px solid #bbb; padding: 6px 10px; }
        .kpi .lbl { font-size: 9px; text-transform: uppercase; color: #555; }
        .kpi .val { font-size: 13px; font-weight: bold; margin-top: 2px; }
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
            <h2>TPHL — CED vs Accounts Collection Reconciliation Report</h2>
            <div>Period: <strong><?= htmlspecialchars($filters['period_label'] ?? '') ?></strong></div>
        </div>
        <div class="meta">
            Printed by: <?= htmlspecialchars($printedBy ?? 'Audit User') ?><br>
            Generated: <?= date('d M Y, h:i A') ?>
        </div>
    </div>

    <div class="kpis">
        <div class="kpi"><div class="lbl">Net Verified Cash-In</div><div class="val">৳<?= number_format((float)($k['net_verified_cashin'] ?? 0), 2) ?></div></div>
        <div class="kpi"><div class="lbl">Pending Verification</div><div class="val">৳<?= number_format((float)($k['pending_total'] ?? 0), 2) ?></div></div>
        <div class="kpi"><div class="lbl">Rejected / Trashed</div><div class="val">৳<?= number_format((float)(($k['rejected_total'] ?? 0) + ($k['trashed_total'] ?? 0)), 2) ?></div></div>
        <div class="kpi"><div class="lbl">Discounts &amp; Waivers</div><div class="val">৳<?= number_format((float)($k['discounts_waivers'] ?? 0), 2) ?></div></div>
    </div>

    <h4>1. Source Reconciliation Matrix</h4>
    <table>
        <thead><tr><th>Source</th><th class="ctr">Entries</th><th class="num">Total Entered</th><th class="num">Verified</th><th class="num">Pending</th><th class="num">Rejected</th></tr></thead>
        <tbody>
            <?php foreach ($bySrc as $s): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($s['source']) ?></strong></td>
                    <td class="ctr"><?= (int)$s['count'] ?></td>
                    <td class="num"><?= number_format((float)$s['total_entered'], 2) ?></td>
                    <td class="num"><strong><?= number_format((float)$s['verified_amt'], 2) ?></strong></td>
                    <td class="num"><?= number_format((float)$s['pending_amt'], 2) ?></td>
                    <td class="num"><?= number_format((float)$s['rejected_amt'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h4>2. Detailed Collection Audit Trail (<?= count($rows) ?> Entries)</h4>
    <table>
        <thead><tr><th>Date</th><th>ID</th><th>Source</th><th>Project</th><th>Client</th><th>Type</th><th>Method</th><th class="num">Amount</th><th>Status</th><th>Entered By</th><th>Verified By</th></tr></thead>
        <tbody>
            <?php foreach ($rows as $r):
                $st = ((int)$r['is_trashed'] === 1) ? 'TRASHED' : strtoupper($r['verification_status'] ?? 'PENDING');
            ?>
                <tr>
                    <td><?= htmlspecialchars($r['payment_date'] ?? '') ?></td>
                    <td>#<?= (int)$r['id'] ?></td>
                    <td><?= htmlspecialchars($r['collection_source'] ?? '') ?></td>
                    <td><?= htmlspecialchars($r['project_name'] ?? '') ?></td>
                    <td><?= htmlspecialchars($r['client_name'] ?? '') ?></td>
                    <td><?= htmlspecialchars($r['payment_type'] ?? '') ?></td>
                    <td><?= strtoupper(htmlspecialchars($r['payment_method'] ?? '')) ?></td>
                    <td class="num"><?= number_format((float)$r['amount'], 2) ?></td>
                    <td><?= $st ?></td>
                    <td><?= htmlspecialchars($r['entered_by_name'] ?? '') ?></td>
                    <td><?= htmlspecialchars($r['verified_by_name'] ?: '—') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
