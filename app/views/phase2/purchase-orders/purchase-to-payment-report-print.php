<?php
/**
 * Standalone Professional Print View — Purchase to Payment Report
 * Route: con-purchase-to-payment-report/print
 * Landscape A4, minimal corporate monochrome layout, shows ALL filtered rows & dynamic criteria header.
 */
$base_url            = $base_url ?? ($GLOBALS['base_url'] ?? '');
$rows                = $rows ?? [];
$summary             = $summary ?? [];
$filters             = $filters ?? [];
$selectedProjectName = $selectedProjectName ?? null;
$selectedVendorName   = $selectedVendorName ?? null;
$printedBy            = $printedBy ?? 'System User';
$startOffset          = (int)($startOffset ?? 0);
$totalMatchingRecords = (int)($totalMatchingRecords ?? count($rows));
$perPage              = $perPage ?? 'all';
$currentPage          = (int)($currentPage ?? 1);

function p2pPrintMoney($val) {
    return '&#2547; ' . number_format((float)$val, 2);
}

// Build human-readable date range label
$dateBasisMap = [
    'po_date'      => 'PO Date',
    'payment_date' => 'Last Payment Date',
    'pr_date'      => 'PR Date',
];
$dateBasisLabel = $dateBasisMap[$filters['date_type'] ?? 'po_date'] ?? 'PO Date';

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

$cstMap = [
    'with_cst'    => 'With CST Only',
    'without_cst' => 'Without CST Only',
];
$cstFilterLabel = $cstMap[$filters['cst_status'] ?? ''] ?? 'All (With & Without CST)';

$payStatusMap = [
    'fully_paid'     => 'Fully Paid Only',
    'partially_paid' => 'Partially Paid Only',
];
$payFilterLabel = $payStatusMap[$filters['payment_status'] ?? ''] ?? 'All Paid (Full & Partial)';

$totalPos     = (int)($summary['total_pos'] ?? count($rows));
$totalPoAmt   = (float)($summary['total_po_amount'] ?? 0);
$totalPaidAmt = (float)($summary['total_paid_amount'] ?? 0);
$totalDueAmt  = (float)($summary['total_due_amount'] ?? 0);
$fullCount    = (int)($summary['fully_paid_pos'] ?? 0);
$partialCount = (int)($summary['partially_paid_pos'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase to Payment Report<?= $selectedProjectName ? ' - ' . htmlspecialchars($selectedProjectName) : '' ?> | TPHL ERP</title>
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
            font-size: 11px;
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

        /* Header */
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
            font-size: 11.5px;
            font-weight: 600;
            color: #374151;
            margin-top: 3px;
        }

        /* Filter Criteria & Summary Strip */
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
            font-size: 11px;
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
            font-size: 11px;
        }

        .summary-line .s-item strong {
            color: #111827;
            font-weight: 700;
        }

        /* Main Data Table */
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
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            padding: 6px 5px;
            border: 1px solid #475569;
            text-align: left;
            vertical-align: middle;
            word-wrap: break-word;
        }

        table.data-table td {
            padding: 5px 5px;
            border: 1px solid #94a3b8;
            font-size: 10px;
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
        .sub-text    { font-size: 9px; color: #4b5563; display: block; margin-top: 1px; }
        .num         { font-variant-numeric: tabular-nums; white-space: nowrap; }

        .status-tag {
            display: inline-block;
            padding: 1px 5px;
            font-size: 9.5px;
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
            font-size: 9px;
            font-weight: 700;
            color: #111827;
            margin-top: 2px;
        }

        table.data-table tfoot td {
            background: #f1f5f9;
            font-weight: 700;
            font-size: 10.5px;
            border-top: 2px solid #111827;
            border-bottom: 2px solid #111827;
            padding: 6px 5px;
        }

        /* Signature Footer */
        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 38px;
            padding: 0 20px;
            page-break-inside: avoid;
        }

        .sig-box {
            width: 24%;
            text-align: center;
        }

        .sig-line {
            border-top: 1px solid #111827;
            padding-top: 4px;
            font-size: 10.5px;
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
        <!-- Formal Corporate Header -->
        <div class="report-header">
            <div class="logo-wrap">
                <img src="<?= htmlspecialchars($base_url) ?>/assets/images/logo/tphl_logo.png" alt="The Premium Homes Ltd." onerror="this.style.display='none'">
            </div>
            <div class="company-name">The Premium Homes Ltd.</div>
            <div class="report-title">Purchase to Payment Report</div>
            <?php if ($selectedProjectName || $startRaw !== '' || $endRaw !== ''): ?>
                <div class="report-subtitle">
                    <?php if ($selectedProjectName): ?>
                        Project: <?= htmlspecialchars($selectedProjectName) ?>
                    <?php endif; ?>
                    <?php if ($selectedProjectName && ($startRaw !== '' || $endRaw !== '')): ?>
                        &nbsp;&nbsp;|&nbsp;&nbsp;
                    <?php endif; ?>
                    <?php if ($startRaw !== '' || $endRaw !== ''): ?>
                        <?= htmlspecialchars($dateBasisLabel) ?>: <?= htmlspecialchars($dateRangeLabel) ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Dynamic Filter Criteria Bar -->
        <table class="meta-bar">
            <tr>
                <td style="width: 24%;">
                    <span class="meta-label">Project</span>
                    <span class="meta-val"><?= htmlspecialchars($selectedProjectName ?: 'All Projects') ?></span>
                </td>
                <td style="width: 24%;">
                    <span class="meta-label">Date Period (<?= htmlspecialchars($dateBasisLabel) ?>)</span>
                    <span class="meta-val"><?= htmlspecialchars($dateRangeLabel) ?></span>
                </td>
                <td style="width: 18%;">
                    <span class="meta-label">Vendor</span>
                    <span class="meta-val"><?= htmlspecialchars($selectedVendorName ?: 'All Vendors') ?></span>
                </td>
                <td style="width: 17%;">
                    <span class="meta-label">CST / Status Filter</span>
                    <span class="meta-val"><?= htmlspecialchars($cstFilterLabel) ?></span>
                    <?php if (!empty($filters['payment_status'])): ?>
                        <span class="sub-text"><?= htmlspecialchars($payFilterLabel) ?></span>
                    <?php endif; ?>
                </td>
                <td style="width: 17%;">
                    <span class="meta-label">Generated</span>
                    <span class="meta-val"><?= date('d M Y, h:i A') ?></span>
                    <span class="sub-text">By: <?= htmlspecialchars($printedBy) ?></span>
                </td>
            </tr>
        </table>

        <!-- Compact One-Line Summary Strip (No Bulky Colored Cards) -->
        <div class="summary-line">
            <span class="s-item">
                <?php if ($perPage !== 'all' && $totalPos < $totalMatchingRecords): ?>
                    Showing: <strong><?= number_format($totalPos) ?></strong> of <?= number_format($totalMatchingRecords) ?> Paid POs (Page <?= $currentPage ?> | Full: <?= number_format($fullCount) ?>, Partial: <?= number_format($partialCount) ?>)
                <?php else: ?>
                    Paid POs: <strong><?= number_format($totalPos) ?></strong> (Full: <?= number_format($fullCount) ?>, Partial: <?= number_format($partialCount) ?>)
                <?php endif; ?>
            </span>
            <span class="s-item">Total PO Amount: <strong><?= p2pPrintMoney($totalPoAmt) ?></strong></span>
            <span class="s-item">Total Paid Amount: <strong><?= p2pPrintMoney($totalPaidAmt) ?></strong></span>
            <span class="s-item">Partial Due Balance: <strong><?= p2pPrintMoney($totalDueAmt) ?></strong></span>
        </div>

        <!-- Full-Width 10-Column Table (Fits A4 Landscape Without Clipping) -->
        <table class="data-table">
            <colgroup>
                <col style="width: 3.5%;">
                <col style="width: 13%;">
                <col style="width: 13%;">
                <col style="width: 8.5%;">
                <col style="width: 10%;">
                <col style="width: 13.5%;">
                <col style="width: 10%;">
                <col style="width: 10.5%;">
                <col style="width: 8.5%;">
                <col style="width: 9.5%;">
            </colgroup>
            <thead>
                <tr>
                    <th class="text-center">#</th>
                    <th>Project Name</th>
                    <th>Purchase Request</th>
                    <th>CST Record</th>
                    <th>PO No. &amp; Date</th>
                    <th>Vendor(s) Paid</th>
                    <th class="text-right">PO Amount (&#2547;)</th>
                    <th class="text-right">Total Paid (&#2547;)</th>
                    <th class="text-center">Last Payment Date</th>
                    <th class="text-center">Payment Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($rows)): ?>
                    <?php foreach ($rows as $idx => $row): ?>
                        <?php
                        $poId        = (int)$row['po_id'];
                        $prId        = !empty($row['pr_id']) ? (int)$row['pr_id'] : 0;
                        $cstId       = !empty($row['cst_id']) ? (int)$row['cst_id'] : 0;
                        $poAmt       = (float)($row['po_amount'] ?? 0);
                        $paidAmt     = (float)($row['total_paid_amount'] ?? 0);
                        $dueAmt      = (float)($row['remaining_due'] ?? 0);
                        $poVendor    = trim($row['po_vendor_name'] ?? '');
                        $paidVendors = trim($row['paid_vendor_names'] ?? '');
                        $isFull      = ($paidAmt >= $poAmt - 0.01);
                        $vendorDiff  = ($paidVendors !== '' && $poVendor !== '' && strcasecmp($paidVendors, $poVendor) !== 0);
                        ?>
                        <tr>
                            <td class="text-center"><?= $startOffset + $idx + 1 ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($row['project_name'] ?? 'N/A') ?></td>
                            <td>
                                <?php if ($prId > 0): ?>
                                    <span class="fw-bold">PR-<?= $prId ?></span>
                                    <span class="sub-text"><?= htmlspecialchars($row['pr_created_by_name'] ?? 'N/A') ?></span>
                                    <span class="sub-text"><?= !empty($row['pr_date']) ? date('d M Y', strtotime($row['pr_date'])) : '—' ?></span>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($cstId > 0): ?>
                                    <span class="fw-bold">CST-<?= $cstId ?></span>
                                    <?php if (!empty($row['cst_date'])): ?>
                                        <span class="sub-text"><?= date('d M Y', strtotime($row['cst_date'])) ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span>No CST</span>
                                    <?php if (!empty($row['po_upload_from'])): ?>
                                        <span class="sub-text"><?= htmlspecialchars($row['po_upload_from']) ?></span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="fw-bold">PO-<?= $poId ?></span>
                                <span class="sub-text"><?= !empty($row['po_date']) ? date('d M Y', strtotime($row['po_date'])) : '—' ?></span>
                                <span class="sub-text"><?= htmlspecialchars($row['po_status'] ?? 'Approved') ?></span>
                            </td>
                            <td>
                                <span class="fw-bold"><?= htmlspecialchars($paidVendors ?: ($poVendor ?: '—')) ?></span>
                                <?php if ($vendorDiff): ?>
                                    <span class="sub-text">PO Vendor: <?= htmlspecialchars($poVendor) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right num fw-bold"><?= p2pPrintMoney($poAmt) ?></td>
                            <td class="text-right num fw-bold">
                                <?= p2pPrintMoney($paidAmt) ?>
                                <?php if ($paidAmt > $poAmt + 0.01): ?>
                                    <span class="sub-text">+<?= p2pPrintMoney($paidAmt - $poAmt) ?> extra</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center num">
                                <?= !empty($row['last_payment_date']) ? date('d M Y', strtotime($row['last_payment_date'])) : '—' ?>
                            </td>
                            <td class="text-center">
                                <?php if ($isFull): ?>
                                    <span class="status-tag">Fully Paid</span>
                                <?php else: ?>
                                    <span class="status-tag partial">Partially Paid</span>
                                    <?php if ($dueAmt > 0): ?>
                                        <span class="due-note">Due: <?= p2pPrintMoney($dueAmt) ?></span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="10" class="text-center" style="padding: 18px;">
                            No paid purchase orders found matching the selected filters.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
            <?php if (!empty($rows)): ?>
                <tfoot>
                    <tr>
                        <td colspan="6" class="text-right">GRAND TOTAL (<?= number_format($totalPos) ?> Paid POs):</td>
                        <td class="text-right num"><?= p2pPrintMoney($totalPoAmt) ?></td>
                        <td class="text-right num"><?= p2pPrintMoney($totalPaidAmt) ?></td>
                        <td colspan="2" class="text-center">
                            <?= $totalDueAmt > 0 ? 'Partial Due: ' . p2pPrintMoney($totalDueAmt) : 'All Cleared' ?>
                        </td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>

        <!-- Formal Signature Area -->
        <div class="signatures">
            <div class="sig-box"><div class="sig-line">Prepared By</div></div>
            <div class="sig-box"><div class="sig-line">Verified By (Purchase / QC)</div></div>
            <div class="sig-box"><div class="sig-line">Checked By (Accounts)</div></div>
            <div class="sig-box"><div class="sig-line">Approved By (Management)</div></div>
        </div>

        <div class="print-footer-note">
            <span>TPHL ERP — Purchase to Payment Report (Paid Approved Purchase Orders)</span>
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
