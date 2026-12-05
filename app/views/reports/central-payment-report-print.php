<?php
/**
 * Standalone Professional Print View — Central Payment Report (All Payment Modules)
 * Route: central-payment-report/print
 * Landscape A4, minimal corporate monochrome layout, respects selected per_page & page.
 */
$base_url             = $base_url ?? ($GLOBALS['base_url'] ?? '');
$rows                 = $rows ?? [];
$summary              = $summary ?? [];
$filters              = $filters ?? [];
$selectedModuleLabel  = $selectedModuleLabel ?? null;
$selectedModules      = $selectedModules ?? [];
$modulesList          = $modulesList ?? [];
$selectedProjectName  = $selectedProjectName ?? null;
$selectedVendorName   = $selectedVendorName ?? null;
$printedBy            = $printedBy ?? 'System User';
$startOffset          = (int)($startOffset ?? 0);
$totalMatchingRecords = (int)($totalMatchingRecords ?? count($rows));
$perPage              = $perPage ?? 'all';
$currentPage          = (int)($currentPage ?? 1);

function cprPrintMoney($val) {
    return '&#2547; ' . number_format((float)$val, 2);
}

$dateBasisLabel = (($filters['date_type'] ?? 'payment_date') === 'request_date') ? 'PO / Request Date' : 'Payment Date';
$startRaw       = trim($filters['start_date'] ?? '');
$endRaw         = trim($filters['end_date'] ?? '');
if ($startRaw !== '' && $endRaw !== '') {
    $dateRangeLabel = date('d M Y', strtotime($startRaw)) . ' to ' . date('d M Y', strtotime($endRaw));
} elseif ($startRaw !== '') {
    $dateRangeLabel = 'From ' . date('d M Y', strtotime($startRaw));
} elseif ($endRaw !== '') {
    $dateRangeLabel = 'Up to ' . date('d M Y', strtotime($endRaw));
} else {
    $dateRangeLabel = 'All Dates';
}

$payStatusMap = [
    'fully_paid'     => 'Fully Paid Only',
    'partially_paid' => 'Partially Paid Only',
];
$payFilterLabel = $payStatusMap[$filters['payment_status'] ?? ''] ?? 'All Paid (Full & Partial)';

$totalPayments = (int)($summary['total_payments'] ?? count($rows));
$totalDocs     = (int)($summary['total_docs'] ?? 0);
$totalPoReqAmt = (float)($summary['total_po_req_amount'] ?? 0);
$totalPaidAmt  = (float)($summary['total_paid_amount'] ?? 0);
$totalDueAmt   = (float)($summary['total_due_amount'] ?? 0);
$fullCount     = (int)($summary['fully_paid_docs'] ?? 0);
$partialCount  = (int)($summary['partially_paid_docs'] ?? 0);

// Dynamic header subtitle parts
$subtitleParts = [];
if ($selectedModuleLabel) $subtitleParts[] = 'Module: ' . $selectedModuleLabel;
if ($selectedProjectName) $subtitleParts[] = 'Project: ' . $selectedProjectName;
if ($startRaw !== '' || $endRaw !== '') $subtitleParts[] = $dateBasisLabel . ': ' . $dateRangeLabel;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Central Payment Report<?= $selectedProjectName ? ' - ' . htmlspecialchars($selectedProjectName) : '' ?> | TPHL ERP</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 10mm 12mm 10mm;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
            font-size: 10.5px;
            line-height: 1.35;
            color: #111827;
            background: #e5e7eb;
            padding: 16px;
        }

        .print-toolbar {
            max-width: 1120px;
            margin: 0 auto 12px auto;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }

        .print-toolbar button {
            padding: 7px 16px;
            font-size: 12.5px;
            font-weight: 600;
            border-radius: 5px;
            border: 1px solid #334155;
            cursor: pointer;
            background: #1e293b;
            color: #ffffff;
        }

        .print-toolbar button.btn-close-win {
            background: #ffffff;
            color: #1e293b;
            border-color: #cbd5e1;
        }

        .sheet {
            max-width: 1120px;
            margin: 0 auto;
            background: #ffffff;
            padding: 22px 26px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .report-header {
            text-align: center;
            border-bottom: 2px solid #111827;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }

        .report-header .logo-wrap {
            margin-bottom: 4px;
        }

        .report-header .logo-wrap img {
            height: 44px;
            width: auto;
            object-fit: contain;
        }

        .report-header .company-name {
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 0.6px;
            color: #111827;
            text-transform: uppercase;
        }

        .report-header .report-title {
            font-size: 13.5px;
            font-weight: 700;
            letter-spacing: 0.4px;
            color: #1f2937;
            text-transform: uppercase;
            margin-top: 3px;
        }

        .report-header .report-subtitle {
            font-size: 11px;
            font-weight: 600;
            color: #374151;
            margin-top: 3px;
        }

        .meta-bar {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
        }

        .meta-bar td {
            padding: 5px 9px;
            font-size: 10.5px;
            border-right: 1px solid #cbd5e1;
            vertical-align: top;
        }

        .meta-bar td:last-child {
            border-right: none;
        }

        .meta-label {
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 0.4px;
            display: block;
            margin-bottom: 1px;
        }

        .meta-val {
            font-weight: 700;
            color: #111827;
            font-size: 10.5px;
        }

        .summary-line {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            padding: 6px 10px;
            margin-bottom: 10px;
            border: 1px solid #94a3b8;
            background: #ffffff;
            font-size: 10.5px;
        }

        .summary-line .s-item strong {
            color: #111827;
            font-weight: 700;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 1px solid #374151;
        }

        table.data-table thead {
            display: table-header-group;
        }

        table.data-table tfoot {
            display: table-row-group;
        }

        table.data-table tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        table.data-table th {
            background: #f1f5f9;
            color: #111827;
            font-weight: 700;
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            padding: 6px 4px;
            border: 1px solid #475569;
            text-align: left;
            vertical-align: middle;
            word-wrap: break-word;
        }

        table.data-table td {
            padding: 5px 4px;
            border: 1px solid #94a3b8;
            font-size: 9.5px;
            vertical-align: top;
            color: #111827;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        table.data-table tbody tr:nth-child(even) {
            background: #fafafa;
        }

        .text-center { text-align: center !important; }
        .text-right  { text-align: right !important; }
        .fw-bold     { font-weight: 700; }
        .sub-text    { font-size: 8.5px; color: #4b5563; display: block; margin-top: 1px; }
        .num         { font-variant-numeric: tabular-nums; white-space: nowrap; }

        .status-tag {
            display: inline-block;
            padding: 1px 5px;
            font-size: 9px;
            font-weight: 700;
            border: 1px solid #475569;
            border-radius: 3px;
            color: #111827;
            background: #ffffff;
        }

        .status-tag.partial {
            border-style: dashed;
        }

        .due-note {
            display: block;
            font-size: 8.5px;
            font-weight: 700;
            color: #111827;
            margin-top: 2px;
        }

        table.data-table tfoot td {
            background: #f1f5f9;
            font-weight: 700;
            font-size: 10px;
            border-top: 2px solid #111827;
            border-bottom: 2px solid #111827;
            padding: 6px 4px;
        }

        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 38px;
            padding: 0 20px;
            page-break-inside: avoid;
        }

        .sig-box {
            width: 23%;
            text-align: center;
        }

        .sig-line {
            border-top: 1px solid #111827;
            padding-top: 4px;
            font-size: 10px;
            font-weight: 600;
            color: #111827;
        }

        .print-footer-note {
            margin-top: 14px;
            font-size: 9px;
            color: #64748b;
            display: flex;
            justify-content: space-between;
            border-top: 1px solid #e2e8f0;
            padding-top: 5px;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .print-toolbar {
                display: none !important;
            }
            .sheet {
                max-width: 100%;
                width: 100%;
                padding: 0;
                box-shadow: none;
            }
            table.data-table th,
            table.data-table tfoot td,
            .meta-bar {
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
        <!-- Corporate Header -->
        <div class="report-header">
            <div class="logo-wrap">
                <img src="<?= htmlspecialchars($base_url) ?>/assets/images/logo/tphl_logo.png" alt="The Premium Homes Ltd." onerror="this.style.display='none'">
            </div>
            <div class="company-name">The Premium Homes Ltd.</div>
            <div class="report-title">Central Payment Report</div>
            <?php if (!empty($subtitleParts)): ?>
                <div class="report-subtitle"><?= htmlspecialchars(implode('  |  ', $subtitleParts)) ?></div>
            <?php endif; ?>
        </div>

        <!-- Dynamic Filter Criteria Bar -->
        <table class="meta-bar">
            <tr>
                <td style="width: 21%;">
                    <span class="meta-label">Payment Module</span>
                    <span class="meta-val"><?= htmlspecialchars($selectedModuleLabel ?: 'All Payment Modules') ?></span>
                </td>
                <td style="width: 21%;">
                    <span class="meta-label">Project</span>
                    <span class="meta-val"><?= htmlspecialchars($selectedProjectName ?: 'All Projects') ?></span>
                </td>
                <td style="width: 22%;">
                    <span class="meta-label">Date Period (<?= htmlspecialchars($dateBasisLabel) ?>)</span>
                    <span class="meta-val"><?= htmlspecialchars($dateRangeLabel) ?></span>
                </td>
                <td style="width: 18%;">
                    <span class="meta-label">Vendor / Status</span>
                    <span class="meta-val"><?= htmlspecialchars($selectedVendorName ?: 'All Vendors') ?></span>
                    <?php if (!empty($filters['payment_status'])): ?>
                        <span class="sub-text"><?= htmlspecialchars($payFilterLabel) ?></span>
                    <?php endif; ?>
                </td>
                <td style="width: 18%;">
                    <span class="meta-label">Generated</span>
                    <span class="meta-val"><?= date('d M Y, h:i A') ?></span>
                    <span class="sub-text">By: <?= htmlspecialchars($printedBy) ?></span>
                </td>
            </tr>
        </table>

        <!-- Compact One-Line Summary Strip -->
        <div class="summary-line">
            <span class="s-item">
                <?php if ($perPage !== 'all' && $totalPayments < $totalMatchingRecords): ?>
                    Showing: <strong><?= number_format($totalPayments) ?></strong> of <?= number_format($totalMatchingRecords) ?> Payments (<?= number_format($totalDocs) ?> Records | Page <?= $currentPage ?>)
                <?php else: ?>
                    Payments: <strong><?= number_format($totalPayments) ?></strong> (<?= number_format($totalDocs) ?> Records &middot; Full: <?= number_format($fullCount) ?>, Partial: <?= number_format($partialCount) ?>)
                <?php endif; ?>
            </span>
            <span class="s-item">Total PO / Req Amt: <strong><?= cprPrintMoney($totalPoReqAmt) ?></strong></span>
            <span class="s-item">Total Paid: <strong><?= cprPrintMoney($totalPaidAmt) ?></strong></span>
            <span class="s-item">Partial Due: <strong><?= cprPrintMoney($totalDueAmt) ?></strong></span>
        </div>

        <?php
        $printModStats = $summary['module_stats'] ?? [];
        $printModKeys  = !empty($selectedModules) ? $selectedModules : array_keys($printModStats);
        if (count($printModKeys) > 1):
        ?>
            <table class="data-table" style="margin-bottom: 10px;">
                <thead>
                    <tr>
                        <th style="width: 32%;">Selected Payment Module (<?= htmlspecialchars($dateBasisLabel . ': ' . $dateRangeLabel) ?>)</th>
                        <th class="text-center" style="width: 11%;">Payments</th>
                        <th class="text-center" style="width: 12%;">Records</th>
                        <th class="text-right" style="width: 15%;">PO / Req Amt (&#2547;)</th>
                        <th class="text-right" style="width: 15%;">Total Paid (&#2547;)</th>
                        <th class="text-right" style="width: 15%;">Remaining Due (&#2547;)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($printModKeys as $pmk): ?>
                        <?php
                        $pmSt = $printModStats[$pmk] ?? [
                            'label'         => $modulesList[$pmk]['label'] ?? $pmk,
                            'count'         => 0,
                            'docs'          => 0,
                            'po_req_amount' => 0.0,
                            'paid'          => 0.0,
                            'due'           => 0.0,
                        ];
                        ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($pmSt['label']) ?></td>
                            <td class="text-center num"><?= number_format((int)$pmSt['count']) ?></td>
                            <td class="text-center num"><?= number_format((int)$pmSt['docs']) ?></td>
                            <td class="text-right num"><?= cprPrintMoney($pmSt['po_req_amount']) ?></td>
                            <td class="text-right num fw-bold"><?= cprPrintMoney($pmSt['paid']) ?></td>
                            <td class="text-right num"><?= cprPrintMoney($pmSt['due']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td>COMBINED TOTAL (<?= count($printModKeys) ?> Modules)</td>
                        <td class="text-center num"><?= number_format($totalPayments) ?></td>
                        <td class="text-center num"><?= number_format($totalDocs) ?></td>
                        <td class="text-right num"><?= cprPrintMoney($totalPoReqAmt) ?></td>
                        <td class="text-right num"><?= cprPrintMoney($totalPaidAmt) ?></td>
                        <td class="text-right num"><?= cprPrintMoney($totalDueAmt) ?></td>
                    </tr>
                </tfoot>
            </table>
        <?php endif; ?>

        <!-- Full-Width 10-Column Table -->
        <table class="data-table">
            <colgroup>
                <col style="width: 3%;">
                <col style="width: 10%;">
                <col style="width: 12.5%;">
                <col style="width: 12%;">
                <col style="width: 9.5%;">
                <col style="width: 13%;">
                <col style="width: 10.5%;">
                <col style="width: 10.5%;">
                <col style="width: 9%;">
                <col style="width: 10%;">
            </colgroup>
            <thead>
                <tr>
                    <th class="text-center">#</th>
                    <th>Module</th>
                    <th>Project Name</th>
                    <th>Request Info</th>
                    <th>PO / OPO</th>
                    <th>Vendor / Payee</th>
                    <th class="text-right">PO / Req Amt (&#2547;)</th>
                    <th class="text-right">Paid Amt (&#2547;)</th>
                    <th class="text-center">Payment Date</th>
                    <th class="text-center">Payment Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($rows)): ?>
                    <?php foreach ($rows as $idx => $row): ?>
                        <?php
                        $reqAmt  = (float)($row['po_or_request_amount'] ?? 0);
                        $paidAmt = (float)($row['paid_amount'] ?? 0);
                        $dueAmt  = (float)($row['remaining_due'] ?? 0);
                        $isFull  = !empty($row['is_fully_paid']);
                        ?>
                        <tr>
                            <td class="text-center"><?= $startOffset + $idx + 1 ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($row['module_label'] ?? 'Other') ?></td>
                            <td class="<?= ($row['project_name'] ?? 'N/A') !== 'N/A' ? 'fw-bold' : '' ?>">
                                <?= htmlspecialchars($row['project_name'] ?? 'N/A') ?>
                            </td>
                            <td>
                                <span class="fw-bold"><?= htmlspecialchars($row['request_ref'] ?? 'N/A') ?></span>
                                <span class="sub-text"><?= htmlspecialchars($row['requested_by_name'] ?? 'N/A') ?></span>
                                <span class="sub-text"><?= !empty($row['request_date']) ? date('d M Y', strtotime($row['request_date'])) : 'N/A' ?></span>
                            </td>
                            <td>
                                <?php if (($row['po_number'] ?? 'N/A') !== 'N/A'): ?>
                                    <span class="fw-bold"><?= htmlspecialchars($row['po_number']) ?></span>
                                    <?php if (!empty($row['po_date'])): ?>
                                        <span class="sub-text"><?= date('d M Y', strtotime($row['po_date'])) ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    N/A
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="fw-bold"><?= htmlspecialchars($row['payee_name'] ?? 'N/A') ?></span>
                                <?php if (!empty($row['payee_sub_note'])): ?>
                                    <span class="sub-text"><?= htmlspecialchars($row['payee_sub_note']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right num fw-bold">
                                <?= cprPrintMoney($reqAmt) ?>
                                <span class="sub-text"><?= htmlspecialchars($row['amount_type_label'] ?? '') ?></span>
                            </td>
                            <td class="text-right num fw-bold">
                                <?= cprPrintMoney($paidAmt) ?>
                                <?php if (!empty($row['payment_method'])): ?>
                                    <span class="sub-text"><?= htmlspecialchars($row['payment_method']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center num">
                                <?= !empty($row['payment_date']) ? date('d M Y', strtotime($row['payment_date'])) : 'N/A' ?>
                            </td>
                            <td class="text-center">
                                <?php if ($isFull): ?>
                                    <span class="status-tag">Fully Paid</span>
                                <?php else: ?>
                                    <span class="status-tag partial">Partially Paid</span>
                                    <?php if ($dueAmt > 0): ?>
                                        <span class="due-note">Due: <?= cprPrintMoney($dueAmt) ?></span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="10" class="text-center" style="padding: 18px;">
                            No payment records found matching the selected filters.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
            <?php if (!empty($rows)): ?>
                <tfoot>
                    <tr>
                        <td colspan="6" class="text-right">GRAND TOTAL (<?= number_format($totalPayments) ?> Payments / <?= number_format($totalDocs) ?> Records):</td>
                        <td class="text-right num"><?= cprPrintMoney($totalPoReqAmt) ?></td>
                        <td class="text-right num"><?= cprPrintMoney($totalPaidAmt) ?></td>
                        <td colspan="2" class="text-center">
                            <?= $totalDueAmt > 0 ? 'Partial Due: ' . cprPrintMoney($totalDueAmt) : 'All Cleared' ?>
                        </td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>

        <!-- Formal Signature Area -->
        <div class="signatures">
            <div class="sig-box"><div class="sig-line">Prepared By</div></div>
            <div class="sig-box"><div class="sig-line">Verified By (Audit / QC)</div></div>
            <div class="sig-box"><div class="sig-line">Checked By (Accounts)</div></div>
            <div class="sig-box"><div class="sig-line">Approved By (Management)</div></div>
        </div>

        <div class="print-footer-note">
            <span>TPHL ERP — Central Payment Report (All Payment Modules)</span>
            <span>Printed on <?= date('d M Y, h:i A') ?> by <?= htmlspecialchars($printedBy) ?></span>
        </div>
    </div>

    <script>
        window.addEventListener('load', function () {
            setTimeout(function () {
                window.print();
            }, 350);
        });
    </script>
</body>
</html>
