<?php
/**
 * Standalone Corporate A4 Landscape Print View — Land Purchase Report
 * Route: con-land-purchase-report/print
 * Pure white paper layout (excluded from Glass CSS).
 */
$base_url             = $base_url ?? ($GLOBALS['base_url'] ?? '');
$printSection         = $printSection ?? 'all';
$rows                 = $rows ?? [];
$summary              = $summary ?? [];
$filters              = $filters ?? [];
$selectedProjectName  = $selectedProjectName ?? null;
$selectedDealLabel    = $selectedDealLabel ?? null;
$printedBy            = $printedBy ?? 'System User';
$startOffset          = (int)($startOffset ?? 0);
$totalMatchingRecords = (int)($totalMatchingRecords ?? count($rows));
$xmCatalog            = $xmCatalog ?? [];
$xmCards              = $xmCards ?? [];
$xmGrand              = $xmGrand ?? [];
$xmRows               = $xmRows ?? [];
$xmPrintedTotals      = $xmPrintedTotals ?? [];
$xmFilters            = $xmFilters ?? [];
$xmStartOffset        = (int)($xmStartOffset ?? 0);
$xmTotalMatching      = (int)($xmTotalMatching ?? count($xmRows));
$cbCatalog            = $cbCatalog ?? [];
$cbCards              = $cbCards ?? [];
$cbGrand              = $cbGrand ?? [];
$cbRows               = $cbRows ?? [];
$cbPrintedTotals      = $cbPrintedTotals ?? [];
$cbFilters            = $cbFilters ?? [];
$cbStartOffset        = (int)($cbStartOffset ?? 0);
$cbTotalMatching      = (int)($cbTotalMatching ?? count($cbRows));

$dateBasisMap = [
    'req_date'     => 'Requisition Date',
    'payment_date' => 'Payment Date',
    'reg_date'     => 'Registration Date',
    'bayana_date'  => 'Bayana Date',
    'deal_date'    => 'Deal Date',
];
$dateBasisLabel = $dateBasisMap[$filters['date_type'] ?? 'req_date'] ?? 'Requisition Date';

$startRaw = trim($filters['start_date'] ?? '');
$endRaw   = trim($filters['end_date'] ?? '');
if ($startRaw !== '' && $endRaw !== '') {
    $dateRangeLabel = date('d M Y', strtotime($startRaw)) . ' to ' . date('d M Y', strtotime($endRaw));
} elseif ($startRaw !== '') {
    $dateRangeLabel = 'From ' . date('d M Y', strtotime($startRaw));
} elseif ($endRaw !== '') {
    $dateRangeLabel = 'Up to ' . date('d M Y', strtotime($endRaw));
} else {
    $dateRangeLabel = 'All Dates';
}

$sourceMap = [
    'erp' => 'Live ERP Entries Only',
    'csv' => 'Backlog (CSV Uploaded) Only',
];
$sourceFilterLabel = $sourceMap[$filters['entry_source'] ?? ''] ?? 'All Sources (Live ERP & Backlog CSV)';

$fmtStageShort = static function (array $s): string {
    $st  = strtolower($s['status'] ?? 'n/a');
    $who = trim((string)($s['by'] ?? ''));
    if ($st === 'approved')     return 'Approved' . ($who ? ' (' . $who . ')' : '');
    if ($st === 'rejected')     return 'Rejected' . ($who ? ' (' . $who . ')' : '');
    if ($st === 'pending')      return 'Pending';
    if ($st === 'bypassed')     return 'Mgmt Override';
    if ($st === 'historical')   return $who ? ($who . ' [CSV]') : 'Historical [CSV]';
    if ($st === 'not_required') return 'N/R';
    return '—';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Land Central Report<?= $selectedProjectName ? ' - ' . htmlspecialchars($selectedProjectName) : '' ?> | TPHL ERP</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 9mm 9mm 11mm 9mm;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
            font-size: 10px;
            line-height: 1.35;
            color: #111827;
            background: #e5e7eb;
            padding: 14px;
        }
        .print-toolbar {
            max-width: 1180px;
            margin: 0 auto 10px auto;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }
        .print-toolbar button {
            padding: 6px 15px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 5px;
            border: 1px solid #1e293b;
            background: #1e293b;
            color: #fff;
            cursor: pointer;
        }
        .print-toolbar button.btn-close-win {
            background: #fff;
            color: #1e293b;
            border-color: #cbd5e1;
        }
        .sheet {
            max-width: 1180px;
            margin: 0 auto;
            background: #ffffff;
            padding: 18px 22px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        .report-header {
            text-align: center;
            border-bottom: 2px solid #111827;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .report-header img { height: 40px; width: auto; margin-bottom: 3px; }
        .company-name { font-size: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        .report-title { font-size: 13px; font-weight: 700; text-transform: uppercase; color: #1f2937; margin-top: 2px; }
        .report-sub { font-size: 10px; color: #4b5563; margin-top: 2px; }
        .meta-bar, .summary-strip, .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .meta-bar td {
            border: 1px solid #cbd5e1;
            padding: 5px 8px;
            background: #f8fafc;
            vertical-align: top;
        }
        .meta-label { display: block; font-size: 8.5px; font-weight: 700; text-transform: uppercase; color: #64748b; }
        .meta-val { font-size: 10px; font-weight: 700; color: #0f172a; }
        .summary-strip td {
            border: 1px solid #94a3b8;
            padding: 6px 8px;
            background: #f1f5f9;
            text-align: center;
        }
        .summary-strip .s-lbl { font-size: 8.5px; text-transform: uppercase; color: #475569; font-weight: 700; }
        .summary-strip .s-val { font-size: 11.5px; font-weight: 800; color: #0f172a; margin-top: 1px; }
        .data-table th {
            background: #1e293b;
            color: #ffffff;
            border: 1px solid #1e293b;
            padding: 5px 6px;
            font-size: 9px;
            text-transform: uppercase;
            text-align: left;
        }
        .data-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            vertical-align: top;
            font-size: 9.3px;
        }
        .data-table tfoot td {
            background: #f1f5f9;
            font-weight: 700;
            border: 1px solid #94a3b8;
            padding: 6px;
        }
        .text-end { text-align: right !important; }
        .text-center { text-align: center !important; }
        .muted { color: #64748b; font-size: 8.5px; }
        .report-footer {
            margin-top: 12px;
            padding-top: 5px;
            border-top: 1px solid #cbd5e1;
            display: flex;
            justify-content: space-between;
            font-size: 8.5px;
            color: #64748b;
        }
        @media print {
            body { background: #ffffff; padding: 0; }
            .print-toolbar { display: none !important; }
            .sheet { max-width: 100%; width: 100%; padding: 0; box-shadow: none; }
            .data-table th, .data-table tfoot td, .meta-bar td, .summary-strip td {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <button type="button" onclick="window.print()">Print Report</button>
        <button type="button" class="btn-close-win" onclick="window.close()">Close</button>
    </div>

    <div class="sheet">
        <div class="report-header">
            <div>
                <img src="<?= htmlspecialchars($base_url) ?>/assets/images/logo/tphl_logo.png" alt="The Premium Homes Ltd." onerror="this.style.display='none'">
            </div>
            <div class="company-name">The Premium Homes Ltd.</div>
            <div class="report-title">
                <?php if ($printSection === 'combined'): ?>
                    Land Central Report — Unified All History (Land Acquisitions &amp; All Other Expense Modules)
                <?php elseif ($printSection === 'cross_module'): ?>
                    Land Central Report — Cross-Module Requisitions &amp; Disbursements
                <?php else: ?>
                    Land Central Report — Land Purchase, Approvals &amp; Cross-Module Audit
                <?php endif; ?>
            </div>
            <div class="report-sub">
                <?php if ($printSection === 'combined'): ?>
                    Complete Combined Payment &amp; Requisition History Across Land Acquisitions and All Other ERP Modules (Land Manager Primary &amp; Secondary Roles)
                <?php elseif ($printSection === 'cross_module'): ?>
                    All Requisitions Submitted Across Other ERP Modules by Land Manager Role (Primary &amp; Secondary) with Approval &amp; Disbursement Audit Trail
                <?php else: ?>
                    End-to-End Land Portfolio, Requisitioner, Approval Chain, Paid Amount, Deed Registration &amp; Cross-Module Requisitions
                <?php endif; ?>
            </div>
        </div>

        <?php if ($printSection === 'combined'): ?>
            <table class="summary-strip" style="margin-bottom:8px;">
                <tr>
                    <td>
                        <div class="s-lbl">All Combined (<?= (int)($cbGrand['total_count'] ?? 0) ?>)</div>
                        <div class="s-val">Req: &#2547; <?= number_format((float)($cbGrand['gross_requested_amount'] ?? 0), 2) ?></div>
                        <div class="muted">Paid (<?= (int)($cbGrand['paid_count'] ?? 0) ?>): &#2547; <?= number_format((float)($cbGrand['paid_amount'] ?? 0), 2) ?></div>
                    </td>
                    <?php foreach ($cbCards as $cc): ?>
                        <td>
                            <div class="s-lbl"><?= htmlspecialchars($cc['short_name'] ?? $cc['name']) ?> (<?= (int)$cc['total_count'] ?>)</div>
                            <div class="s-val">Req: &#2547; <?= number_format((float)$cc['gross_requested_amount'], 2) ?></div>
                            <div class="muted">Paid (<?= (int)$cc['paid_count'] ?>): &#2547; <?= number_format((float)$cc['paid_amount'], 2) ?></div>
                        </td>
                    <?php endforeach; ?>
                </tr>
            </table>

            <table class="data-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width:24px;">SL</th>
                        <th style="width:12%;">Module &amp; Req #</th>
                        <th style="width:13%;">Requested By &amp; Time</th>
                        <th style="width:22%;">Project / Landowner &amp; Purpose</th>
                        <th style="width:19%;">Approval Chain (Who &amp; When)</th>
                        <th class="text-end" style="width:13%;">Req / App / Paid</th>
                        <th style="width:18%;">Disbursement &amp; Voucher</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($cbRows)): ?>
                        <tr><td colspan="7" class="text-center">No combined records matched the selected filter criteria.</td></tr>
                    <?php else: ?>
                        <?php $cSl = $cbStartOffset + 1; ?>
                        <?php foreach ($cbRows as $cr): ?>
                            <tr>
                                <td class="text-center"><?= $cSl++ ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($cr['module_short_name']) ?></strong>
                                    <div><strong><?= htmlspecialchars($cr['ref_code']) ?></strong><?= !empty($cr['is_csv_backlog']) ? ' [CSV]' : '' ?></div>
                                    <div class="muted"><?= htmlspecialchars($cr['category_label'] ?: '—') ?></div>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($cr['requester_name']) ?></strong>
                                    <div class="muted"><?= htmlspecialchars($cr['land_role_badge']) ?></div>
                                    <?php if (!empty($cr['created_at'])): ?>
                                        <div class="muted"><?= date('d M Y, h:i A', strtotime($cr['created_at'])) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($cr['project_name'])): ?>
                                        <strong><?= htmlspecialchars($cr['project_name']) ?></strong><br>
                                    <?php endif; ?>
                                    <?= htmlspecialchars(mb_strimwidth(preg_replace('/\s+/', ' ', trim((string)$cr['purpose'])) ?: '—', 0, 145, '...')) ?>
                                    <?php if (!empty($cr['extra_note'])): ?>
                                        <div class="muted"><?= htmlspecialchars(mb_strimwidth($cr['extra_note'], 0, 80, '...')) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php foreach (($cr['approval_stages'] ?? []) as $st): ?>
                                        <?php
                                        $s = strtolower((string)($st['status'] ?? 'pending'));
                                        if ($s === 'not_required' || $s === 'n/a') continue;
                                        $sLbl = ($s === 'bypassed') ? 'Mgmt Override' : ucfirst(str_replace('_', ' ', $s));
                                        ?>
                                        <div>
                                            <strong><?= htmlspecialchars($st['stage']) ?>:</strong> <?= htmlspecialchars($sLbl) ?>
                                            <?= !empty($st['by']) ? ' (' . htmlspecialchars($st['by']) . ')' : '' ?>
                                            <?= !empty($st['at']) && strpos((string)$st['at'], '0000-00-00') === false ? ' [' . date('d M y', strtotime($st['at'])) . ']' : '' ?>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                                <td class="text-end">
                                    <div>Req: <strong><?= number_format((float)$cr['requested_amount'], 2) ?></strong></div>
                                    <?php if ((float)($cr['approved_amount'] ?? 0) > 0): ?>
                                        <div class="muted">App: <?= number_format((float)$cr['approved_amount'], 2) ?></div>
                                    <?php endif; ?>
                                    <div>Paid: <strong><?= number_format((float)$cr['paid_amount'], 2) ?></strong></div>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($cr['status_label']) ?></strong>
                                    <?php if (!empty($cr['is_paid'])): ?>
                                        <div>By: <?= htmlspecialchars($cr['paid_by_name'] ?: 'Accounts') ?></div>
                                        <?php if (!empty($cr['paid_at'])): ?>
                                            <div class="muted"><?= date('d M Y, h:i A', strtotime($cr['paid_at'])) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($cr['payment_method'])): ?>
                                            <div class="muted"><?= htmlspecialchars($cr['payment_method']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($cr['transaction_no'])): ?>
                                            <div class="muted">Ref: <?= htmlspecialchars(mb_strimwidth(preg_replace('/\s+/', ', ', trim((string)$cr['transaction_no'])), 0, 32, '...')) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($cr['journal_number'])): ?>
                                            <div class="muted"><?= htmlspecialchars($cr['journal_number']) ?></div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($cbRows)): ?>
                    <tfoot>
                        <tr>
                            <td colspan="5" class="text-end">
                                PRINTED COMBINED TOTALS (<?= count($cbRows) ?> of <?= $cbTotalMatching ?> Records | Paid: <?= (int)($cbPrintedTotals['paid_count'] ?? 0) ?> | Rejected: <?= (int)($cbPrintedTotals['rejected_count'] ?? 0) ?>):
                            </td>
                            <td class="text-end">
                                Gross: <?= number_format((float)($cbPrintedTotals['gross_requested_amount'] ?? 0), 2) ?><br>
                                Valid: <?= number_format((float)($cbPrintedTotals['active_requested_amount'] ?? 0), 2) ?><br>
                                Paid: <?= number_format((float)($cbPrintedTotals['paid_amount'] ?? 0), 2) ?>
                            </td>
                            <td>
                                App. Unpaid: &#2547; <?= number_format((float)($cbPrintedTotals['approved_unpaid_amount'] ?? 0), 2) ?><br>
                                Pending: &#2547; <?= number_format((float)($cbPrintedTotals['pending_amount'] ?? 0), 2) ?><br>
                                Rejected: &#2547; <?= number_format((float)($cbPrintedTotals['rejected_amount'] ?? 0), 2) ?>
                            </td>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        <?php endif; ?>

        <?php if ($printSection !== 'cross_module' && $printSection !== 'combined'): ?>

        <table class="meta-bar">
            <tr>
                <td style="width:18%;">
                    <span class="meta-label">Data Source</span>
                    <span class="meta-val"><?= htmlspecialchars($sourceFilterLabel) ?></span>
                </td>
                <td style="width:20%;">
                    <span class="meta-label">Project Filter</span>
                    <span class="meta-val"><?= htmlspecialchars($selectedProjectName ?: 'All Projects') ?></span>
                </td>
                <td style="width:20%;">
                    <span class="meta-label">Land Deal / Landowner</span>
                    <span class="meta-val"><?= htmlspecialchars($selectedDealLabel ?: 'All Land Deals') ?></span>
                </td>
                <td style="width:18%;">
                    <span class="meta-label">Date Range (<?= htmlspecialchars($dateBasisLabel) ?>)</span>
                    <span class="meta-val"><?= htmlspecialchars($dateRangeLabel) ?></span>
                </td>
                <td style="width:10%;">
                    <span class="meta-label">Records</span>
                    <span class="meta-val"><?= count($rows) ?> of <?= $totalMatchingRecords ?></span>
                </td>
                <td style="width:14%;">
                    <span class="meta-label">Generated</span>
                    <span class="meta-val"><?= date('d M Y, h:i A') ?></span>
                    <div class="muted">By: <?= htmlspecialchars($printedBy) ?></div>
                </td>
            </tr>
        </table>

        <table class="summary-strip">
            <tr>
                <td>
                    <div class="s-lbl">Distinct Land Deals</div>
                    <div class="s-val"><?= number_format((int)($summary['total_deals'] ?? 0)) ?></div>
                </td>
                <td>
                    <div class="s-lbl">Agreed Land Valuation</div>
                    <div class="s-val">&#2547; <?= number_format((float)($summary['total_land_valuation'] ?? 0), 2) ?></div>
                </td>
                <td>
                    <div class="s-lbl">Total Requisitioned (<?= (int)($summary['total_requisitions'] ?? 0) ?>)</div>
                    <div class="s-val">&#2547; <?= number_format((float)($summary['total_requested_amount'] ?? 0), 2) ?></div>
                </td>
                <td>
                    <div class="s-lbl">Total Paid by Accounts (<?= (int)($summary['paid_requisitions'] ?? 0) ?>)</div>
                    <div class="s-val">&#2547; <?= number_format((float)($summary['total_paid_amount'] ?? 0), 2) ?></div>
                </td>
                <td>
                    <div class="s-lbl">Remaining Land Due</div>
                    <div class="s-val">&#2547; <?= number_format((float)($summary['total_remaining_due'] ?? 0), 2) ?></div>
                </td>
                <td>
                    <div class="s-lbl">Post-Payment Purchase</div>
                    <div class="s-val">Reg: <?= (int)($summary['registered_deals'] ?? 0) ?> | Bayana: <?= (int)($summary['bayana_only_deals'] ?? 0) ?> | Sel: <?= (int)($summary['selected_only_deals'] ?? 0) ?></div>
                </td>
            </tr>
        </table>

        <table class="data-table">
            <thead>
                <tr>
                    <th class="text-center" style="width:24px;">SL</th>
                    <th class="text-center" style="width:7%;">Source</th>
                    <th style="width:13%;">Project &amp; Land Info</th>
                    <th style="width:12%;">Landowner &amp; Receiver</th>
                    <th style="width:13%;">Requisition &amp; Requester</th>
                    <th style="width:17%;">Approvers (PH → Ops → AH → Mgmt)</th>
                    <th class="text-end" style="width:11%;">Valuation / Req / Paid</th>
                    <th style="width:12%;">Disbursement Ref</th>
                    <th style="width:13%;">After-Paid Purchase &amp; Deed</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="9" class="text-center">No records matched the selected filter criteria.</td></tr>
                <?php else: ?>
                    <?php $sl = $startOffset + 1; ?>
                    <?php foreach ($rows as $r): ?>
                        <?php
                        $hasReq       = !empty($r['req_id']);
                        $isCsvBacklog = !empty($r['is_csv_backlog']);
                        $ch           = $r['approval_chain'] ?? [];
                        ?>
                        <tr>
                            <td class="text-center"><?= $sl++ ?></td>
                            <td class="text-center">
                                <?php if ($isCsvBacklog): ?>
                                    <strong>CSV Uploaded</strong>
                                    <div class="muted">Backlog Data</div>
                                <?php else: ?>
                                    <strong>Live ERP</strong>
                                    <div class="muted">ERP Workflow</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($r['effective_project_name'] ?? '—') ?></strong>
                                <?php if (!empty($r['location'])): ?>
                                    <div class="muted"><?= htmlspecialchars($r['location']) ?></div>
                                <?php endif; ?>
                                <div><?= number_format((float)($r['total_area'] ?? 0), 2) ?> <?= htmlspecialchars(ucfirst($r['area_unit'] ?? 'decimal')) ?> @ <?= number_format((float)($r['price_per_unit'] ?? 0), 0) ?></div>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars(preg_replace('/\s+/', ' ', trim($r['land_owner_name'] ?? '—'))) ?></strong>
                                <?php if (!empty($r['land_owner_phone'])): ?>
                                    <div class="muted"><?= htmlspecialchars($r['land_owner_phone']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($r['land_receiver_name'])): ?>
                                    <div class="muted">Rcv: <?= htmlspecialchars($r['land_receiver_name']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($r['media_broker_info'])): ?>
                                    <div class="muted">Brk: <?= htmlspecialchars($r['media_broker_info']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($hasReq): ?>
                                    <strong>LFR-<?= (int)$r['req_id'] ?></strong> (<?= htmlspecialchars($r['requisition_type'] ?? '') ?>)
                                    <?php if (!empty($r['cost_purpose'])): ?>
                                        <div class="muted">[<?= htmlspecialchars($r['cost_purpose']) ?>]</div>
                                    <?php endif; ?>
                                    <div><?= $isCsvBacklog ? 'Uploaded By:' : 'By:' ?> <strong><?= htmlspecialchars($r['requester_name'] ?: '—') ?></strong></div>
                                    <?php if (!empty($r['req_created_at'])): ?>
                                        <div class="muted"><?= $isCsvBacklog ? 'Imported: ' : '' ?><?= date('d M Y', strtotime($r['req_created_at'])) ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="muted">No Requisition</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($hasReq): ?>
                                    <?php if ($isCsvBacklog): ?>
                                        <strong>Backlog (CSV Uploaded)</strong>
                                        <div class="muted">Pre-ERP Approved Record</div>
                                    <?php else: ?>
                                        <div><strong>PH:</strong> <?= htmlspecialchars($fmtStageShort($ch['purchase_head'] ?? [])) ?></div>
                                        <div><strong>Ops:</strong> <?= htmlspecialchars($fmtStageShort($ch['op_head'] ?? [])) ?></div>
                                        <div><strong>AH:</strong> <?= htmlspecialchars($fmtStageShort($ch['accounts_head'] ?? [])) ?></div>
                                        <div><strong>Mgmt:</strong> <?= htmlspecialchars($fmtStageShort($ch['management'] ?? [])) ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="muted">Val: <?= number_format((float)($r['land_valuation'] ?? 0), 2) ?></div>
                                <?php if ($hasReq): ?>
                                    <div>Req: <strong><?= number_format((float)($r['requested_amount'] ?? 0), 2) ?></strong></div>
                                    <div>Paid: <strong><?= number_format((float)($r['paid_amount'] ?? 0), 2) ?></strong></div>
                                <?php endif; ?>
                                <div class="muted">Due: <?= number_format((float)($r['deal_remaining_due'] ?? 0), 2) ?></div>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($r['workflow_stage_label'] ?? '—') ?></strong>
                                <?php if (!empty($r['is_req_paid'])): ?>
                                    <?php if (!$isCsvBacklog): ?>
                                        <div>By: <?= htmlspecialchars($r['paid_by_name'] ?: 'Accounts') ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($r['accounts_paid_at']) && strpos($r['accounts_paid_at'], '0000-00-00') === false): ?>
                                        <div class="muted"><?= date('d M Y', strtotime($r['accounts_paid_at'])) ?> &middot; <?= htmlspecialchars($r['payment_method'] ?: 'Bank') ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($r['transaction_no'])): ?>
                                        <div class="muted">Ref: <?= htmlspecialchars(mb_strimwidth(preg_replace('/\s+/', ', ', trim($r['transaction_no'])), 0, 32, '...')) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($r['journal_number'])): ?>
                                        <div class="muted"><?= htmlspecialchars($r['journal_number']) ?></div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($r['purchase_exec_label'] ?? '—') ?></strong>
                                <div class="muted">
                                    Bayana: <?= !empty($r['is_bayana_done']) ? ('Done' . (!empty($r['effective_bayana_date']) ? ' ' . date('d M y', strtotime($r['effective_bayana_date'])) : '')) : 'Pending' ?>
                                </div>
                                <?php if (!empty($r['is_registered'])): ?>
                                    <div><?= htmlspecialchars(mb_strimwidth(preg_replace('/\s+/', ' ', trim($r['registration_no'] ?? 'Registered')), 0, 42, '...')) ?></div>
                                    <?php if (!empty($r['effective_reg_date']) || !empty($r['sub_registry_office'])): ?>
                                        <div class="muted">
                                            <?= !empty($r['effective_reg_date']) ? date('d M Y', strtotime($r['effective_reg_date'])) : '' ?>
                                            <?= !empty($r['sub_registry_office']) ? ' · ' . htmlspecialchars($r['sub_registry_office']) : '' ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="muted">Mutation: <?= htmlspecialchars($r['mutation_status'] ?: 'Pending') ?></div>
                                <?php else: ?>
                                    <div class="muted">Deed: Pending</div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if (!empty($rows)): ?>
                <tfoot>
                    <tr>
                        <td colspan="6" class="text-end">DEDUPLICATED PORTFOLIO TOTALS (<?= (int)$summary['total_deals'] ?> Deals [ERP: <?= (int)($summary['erp_deals_count'] ?? 0) ?>, CSV: <?= (int)($summary['csv_deals_count'] ?? 0) ?>] / <?= (int)$summary['total_requisitions'] ?> Reqs):</td>
                        <td class="text-end">
                            Val: <?= number_format((float)$summary['total_land_valuation'], 2) ?><br>
                            Paid: <?= number_format((float)$summary['total_paid_amount'], 2) ?>
                        </td>
                        <td colspan="2">
                            Remaining Due: &#2547; <?= number_format((float)$summary['total_remaining_due'], 2) ?> |
                            Registered: <?= (int)$summary['registered_deals'] ?>, Bayana: <?= (int)$summary['bayana_only_deals'] ?>
                        </td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
        <?php endif; ?>

        <?php if ($printSection === 'cross_module' || ($printSection === 'all' && !empty($xmCards))): ?>
            <?php if ($printSection === 'all'): ?>
                <div style="page-break-before: always; margin-top: 12px; border-top: 2px solid #111827; padding-top: 8px; margin-bottom: 8px;">
                    <div class="report-title" style="text-align:left;">Section 2: Other Module Requisitions &amp; Disbursements (Land Manager Primary &amp; Secondary Roles)</div>
                </div>
            <?php endif; ?>

            <table class="summary-strip" style="margin-bottom:8px;">
                <tr>
                    <td>
                        <div class="s-lbl">All Other Modules (<?= (int)($xmGrand['total_count'] ?? 0) ?>)</div>
                        <div class="s-val">Req: &#2547; <?= number_format((float)($xmGrand['gross_requested_amount'] ?? 0), 2) ?></div>
                        <div class="muted">Paid (<?= (int)($xmGrand['paid_count'] ?? 0) ?>): &#2547; <?= number_format((float)($xmGrand['paid_amount'] ?? 0), 2) ?></div>
                    </td>
                    <?php foreach ($xmCards as $mc): ?>
                        <td>
                            <div class="s-lbl"><?= htmlspecialchars($mc['short_name'] ?? $mc['name']) ?> (<?= (int)$mc['total_count'] ?>)</div>
                            <div class="s-val">Req: &#2547; <?= number_format((float)$mc['gross_requested_amount'], 2) ?></div>
                            <div class="muted">Paid (<?= (int)$mc['paid_count'] ?>): &#2547; <?= number_format((float)$mc['paid_amount'], 2) ?> | Rej: <?= (int)$mc['rejected_count'] ?></div>
                        </td>
                    <?php endforeach; ?>
                </tr>
            </table>

            <table class="data-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width:24px;">SL</th>
                        <th style="width:12%;">Module &amp; Req #</th>
                        <th style="width:14%;">Requested By &amp; Time</th>
                        <th style="width:20%;">Project / Dept &amp; Purpose</th>
                        <th style="width:20%;">Approval Chain (Who &amp; When)</th>
                        <th class="text-end" style="width:13%;">Req / App / Paid</th>
                        <th style="width:18%;">Disbursement Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($xmRows)): ?>
                        <tr><td colspan="7" class="text-center">No cross-module records matched the selected filter criteria.</td></tr>
                    <?php else: ?>
                        <?php $xSl = $xmStartOffset + 1; ?>
                        <?php foreach ($xmRows as $xr): ?>
                            <tr>
                                <td class="text-center"><?= $xSl++ ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($xr['module_short_name']) ?></strong>
                                    <div><strong><?= htmlspecialchars($xr['ref_code']) ?></strong></div>
                                    <div class="muted"><?= htmlspecialchars($xr['category_label'] ?: '—') ?></div>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($xr['requester_name']) ?></strong>
                                    <div class="muted"><?= htmlspecialchars($xr['land_role_badge']) ?></div>
                                    <?php if (!empty($xr['created_at'])): ?>
                                        <div class="muted"><?= date('d M Y, h:i A', strtotime($xr['created_at'])) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($xr['project_name'])): ?>
                                        <strong><?= htmlspecialchars($xr['project_name']) ?></strong><br>
                                    <?php endif; ?>
                                    <?php if (!empty($xr['dept_name'])): ?>
                                        <span class="muted"><?= htmlspecialchars($xr['dept_name']) ?></span><br>
                                    <?php endif; ?>
                                    <?= htmlspecialchars(mb_strimwidth(preg_replace('/\s+/', ' ', trim((string)$xr['purpose'])) ?: '—', 0, 130, '...')) ?>
                                </td>
                                <td>
                                    <?php foreach (($xr['approval_stages'] ?? []) as $st): ?>
                                        <?php
                                        $s = strtolower((string)($st['status'] ?? 'pending'));
                                        if ($s === 'not_required' || $s === 'n/a') continue;
                                        $sLbl = ($s === 'bypassed') ? 'Mgmt Override' : ucfirst(str_replace('_', ' ', $s));
                                        ?>
                                        <div>
                                            <strong><?= htmlspecialchars($st['stage']) ?>:</strong> <?= htmlspecialchars($sLbl) ?>
                                            <?= !empty($st['by']) ? ' (' . htmlspecialchars($st['by']) . ')' : '' ?>
                                            <?= !empty($st['at']) ? ' [' . date('d M y', strtotime($st['at'])) . ']' : '' ?>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                                <td class="text-end">
                                    <div>Req: <strong><?= number_format((float)$xr['requested_amount'], 2) ?></strong></div>
                                    <?php if ((float)($xr['approved_amount'] ?? 0) > 0): ?>
                                        <div class="muted">App: <?= number_format((float)$xr['approved_amount'], 2) ?></div>
                                    <?php endif; ?>
                                    <div>Paid: <strong><?= number_format((float)$xr['paid_amount'], 2) ?></strong></div>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($xr['status_label']) ?></strong>
                                    <?php if (!empty($xr['is_paid'])): ?>
                                        <div>By: <?= htmlspecialchars($xr['paid_by_name'] ?: 'Accounts') ?></div>
                                        <?php if (!empty($xr['paid_at'])): ?>
                                            <div class="muted"><?= date('d M Y, h:i A', strtotime($xr['paid_at'])) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($xr['payment_method']) || !empty($xr['coa_name'])): ?>
                                            <div class="muted"><?= htmlspecialchars(trim(($xr['payment_method'] ?? '') . (!empty($xr['coa_name']) ? ' · ' . $xr['coa_name'] : ''))) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($xr['journal_number'])): ?>
                                            <div class="muted"><?= htmlspecialchars($xr['journal_number']) ?></div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($xmRows)): ?>
                    <tfoot>
                        <tr>
                            <td colspan="5" class="text-end">
                                PRINTED CROSS-MODULE TOTALS (<?= count($xmRows) ?> of <?= $xmTotalMatching ?> Records | Paid: <?= (int)($xmPrintedTotals['paid_count'] ?? 0) ?> | Rejected: <?= (int)($xmPrintedTotals['rejected_count'] ?? 0) ?>):
                            </td>
                            <td class="text-end">
                                Gross: <?= number_format((float)($xmPrintedTotals['gross_requested_amount'] ?? 0), 2) ?><br>
                                Valid: <?= number_format((float)($xmPrintedTotals['active_requested_amount'] ?? 0), 2) ?><br>
                                Paid: <?= number_format((float)($xmPrintedTotals['paid_amount'] ?? 0), 2) ?>
                            </td>
                            <td>
                                App. Unpaid: &#2547; <?= number_format((float)($xmPrintedTotals['approved_unpaid_amount'] ?? 0), 2) ?><br>
                                Pending: &#2547; <?= number_format((float)($xmPrintedTotals['pending_amount'] ?? 0), 2) ?><br>
                                Rejected: &#2547; <?= number_format((float)($xmPrintedTotals['rejected_amount'] ?? 0), 2) ?>
                            </td>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        <?php endif; ?>

        <div class="report-footer">
            <span>TPHL ERP — Land Central Report (Land Portfolio &amp; Cross-Module Requisition Audit)</span>
            <span>Confidential Corporate Record &middot; Printed <?= date('d M Y h:i A') ?></span>
        </div>
    </div>
</body>
</html>
