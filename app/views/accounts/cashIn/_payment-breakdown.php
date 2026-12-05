<?php
/**
 * Shared Payment Purpose / Batch Breakdown Builder for Money Receipts & PDFs
 *
 * Produces a compact, business-ordered list of payment distribution items whose
 * amounts always sum to the receipt's actual paid total (excluding virtual
 * is_emi_discount rows). Automatically collapses 4+ consecutive regular full EMIs
 * into a concise range (e.g. "5th - 24th Installment (20 EMIs)") so even 40+ EMI
 * bulk batches never break the 2-copy A4 receipt layout.
 */

if (!function_exists('formatReceiptOrdinal')) {
    function formatReceiptOrdinal(int $n): string
    {
        $abs = abs($n);
        $mod100 = $abs % 100;
        if ($mod100 >= 11 && $mod100 <= 13) {
            return $n . 'th';
        }
        switch ($abs % 10) {
            case 1: return $n . 'st';
            case 2: return $n . 'nd';
            case 3: return $n . 'rd';
            default: return $n . 'th';
        }
    }
}

if (!function_exists('resolveReceiptItemMeta')) {
    function resolveReceiptItemMeta(array $p): array
    {
        $type = strtolower(trim((string)($p['payment_type'] ?? '')));
        $settlementType = strtolower(trim((string)($p['settlement_type'] ?? '')));
        $payStatus = strtolower(trim((string)($p['payment_status'] ?? '')));
        $instLabel = trim((string)($p['installment_label'] ?? ''));
        $payDetails = trim((string)($p['payment_details'] ?? ''));
        $otherPurpose = trim((string)($p['other_purpose'] ?? ''));

        $isSettlement = ($settlementType === 'emi_due_settlement')
            || ($type === 'emi_due_settlement')
            || (stripos($instLabel, 'settlement') !== false)
            || (stripos($payDetails, 'settlement') !== false);

        $isPartial = !$isSettlement && ($payStatus === 'partially_paid');

        if (array_key_exists('emi_is_active', $p) && $p['emi_is_active'] !== null && $p['emi_is_active'] !== '') {
            $isAdvance = !$isSettlement && ((int)$p['emi_is_active'] === 0);
        } else {
            $isAdvance = !$isSettlement && (
                (stripos($instLabel, 'advance') !== false)
                || (stripos($payDetails, 'advance') !== false)
            );
        }

        // Extract installment number (for EMI / Settlement)
        $emiNo = 0;
        if ($isSettlement) {
            if (!empty($p['parent_emi_no'])) {
                $emiNo = (int)$p['parent_emi_no'];
            } elseif ($instLabel !== '' && preg_match('/(\d+)/', $instLabel, $m)) {
                $emiNo = (int)$m[1];
            } elseif ($payDetails !== '' && preg_match('/(\d+)/', $payDetails, $m)) {
                $emiNo = (int)$m[1];
            } elseif (!empty($p['emi_no'])) {
                $emiNo = (int)$p['emi_no'];
            }
        } else {
            if (!empty($p['emi_no'])) {
                $emiNo = (int)$p['emi_no'];
            } elseif ($instLabel !== '' && preg_match('/(\d+)/', $instLabel, $m)) {
                $emiNo = (int)$m[1];
            } elseif ($payDetails !== '' && preg_match('/(\d+)/', $payDetails, $m)) {
                $emiNo = (int)$m[1];
            }
        }

        // Group order & friendly label matching Transaction History
        if ($type === 'booking_money') {
            return ['group' => 1, 'kind' => 'non_emi', 'emi_no' => 0, 'sub' => 0, 'label' => 'Booking Money'];
        }
        if ($type === 'registration') {
            return ['group' => 2, 'kind' => 'non_emi', 'emi_no' => 0, 'sub' => 1, 'label' => 'Registration Money'];
        }
        if ($type === 'land_share') {
            return ['group' => 2, 'kind' => 'non_emi', 'emi_no' => 0, 'sub' => 2, 'label' => 'Land Share'];
        }
        if ($type === 'mutation_cost') {
            return ['group' => 2, 'kind' => 'non_emi', 'emi_no' => 0, 'sub' => 3, 'label' => 'Mutation Cost'];
        }
        if ($type === 'development_charge') {
            return ['group' => 3, 'kind' => 'non_emi', 'emi_no' => 0, 'sub' => 1, 'label' => 'Development Charge'];
        }
        if ($type === 'shop_service_charge') {
            return ['group' => 3, 'kind' => 'non_emi', 'emi_no' => 0, 'sub' => 2, 'label' => 'Shop Service Charge'];
        }
        if ($type === 'construction_fee') {
            return ['group' => 3, 'kind' => 'non_emi', 'emi_no' => 0, 'sub' => 3, 'label' => 'Construction Fee'];
        }
        if ($type === 'penalty_settlement') {
            return ['group' => 5, 'kind' => 'non_emi', 'emi_no' => 0, 'sub' => 1, 'label' => 'Late Penalty Settlement'];
        }
        if ($type === 'others') {
            $lbl = $otherPurpose !== '' ? ('Others (' . $otherPurpose . ')') : 'Others';
            return ['group' => 5, 'kind' => 'non_emi', 'emi_no' => 0, 'sub' => 2, 'label' => $lbl];
        }
        if ($type === 'emi' || $type === 'emi_due_settlement' || $isSettlement || $emiNo > 0) {
            if ($isSettlement) {
                $lbl = $emiNo > 0
                    ? (formatReceiptOrdinal($emiNo) . ' Installment (Settlement)')
                    : 'EMI Settlement';
                return ['group' => 4, 'kind' => 'emi_settlement', 'emi_no' => $emiNo, 'sub' => 1, 'label' => $lbl];
            }
            if ($isAdvance) {
                $lbl = $emiNo > 0
                    ? ('Advance ' . formatReceiptOrdinal($emiNo) . ' Installment' . ($isPartial ? ' (Partial)' : ''))
                    : ('Advance Installment' . ($isPartial ? ' (Partial)' : ''));
                return ['group' => 4, 'kind' => 'emi_advance', 'emi_no' => $emiNo, 'sub' => 3, 'label' => $lbl];
            }
            if ($isPartial) {
                $lbl = $emiNo > 0
                    ? (formatReceiptOrdinal($emiNo) . ' Installment (Partial)')
                    : 'EMI Installment (Partial)';
                return ['group' => 4, 'kind' => 'emi_partial', 'emi_no' => $emiNo, 'sub' => 2, 'label' => $lbl];
            }
            $lbl = $emiNo > 0
                ? (formatReceiptOrdinal($emiNo) . ' Installment')
                : 'EMI Installment';
            return ['group' => 4, 'kind' => 'emi_regular', 'emi_no' => $emiNo, 'sub' => 2, 'label' => $lbl];
        }

        $fallback = $instLabel !== ''
            ? $instLabel
            : ucwords(str_replace('_', ' ', $type !== '' ? $type : 'Payment'));
        return ['group' => 6, 'kind' => 'non_emi', 'emi_no' => 0, 'sub' => 0, 'label' => $fallback];
    }
}

if (!function_exists('buildReceiptPaymentBreakdown')) {
    /**
     * @param array $paymentsList Array of payment rows (batch or combined)
     * @param array|null $fallbackPayment Single payment row if $paymentsList is empty
     * @return array List of ['label' => string, 'amount' => float, 'count' => int, 'kind' => string]
     */
    function buildReceiptPaymentBreakdown(array $paymentsList, ?array $fallbackPayment = null): array
    {
        $source = !empty($paymentsList) ? $paymentsList : (!empty($fallbackPayment) ? [$fallbackPayment] : []);
        if (empty($source)) {
            return [];
        }

        // Filter out virtual EMI discount rows so totals match actual paid cash/bank
        $rows = [];
        foreach ($source as $idx => $p) {
            if (!is_array($p)) continue;
            if (!empty($p['is_emi_discount']) && (int)$p['is_emi_discount'] === 1) {
                continue;
            }
            $amt = (float)($p['amount'] ?? 0);
            if ($amt <= 0) continue;
            $meta = resolveReceiptItemMeta($p);
            $meta['amount'] = $amt;
            $meta['id'] = (int)($p['id'] ?? $idx);
            $rows[] = $meta;
        }

        if (empty($rows)) {
            return [];
        }

        // Sort in clean business order:
        // Booking -> Registration/Land Share -> Dev/Shop/Construction -> EMI (by emi_no) -> Penalty/Others
        usort($rows, function ($a, $b) {
            if ($a['group'] !== $b['group']) return $a['group'] <=> $b['group'];
            if ($a['group'] === 4) {
                $eA = $a['emi_no'] > 0 ? $a['emi_no'] : 99999;
                $eB = $b['emi_no'] > 0 ? $b['emi_no'] : 99999;
                if ($eA !== $eB) return $eA <=> $eB;
                if ($a['sub'] !== $b['sub']) return $a['sub'] <=> $b['sub'];
            } else {
                if ($a['sub'] !== $b['sub']) return $a['sub'] <=> $b['sub'];
            }
            return $a['id'] <=> $b['id'];
        });

        // Step 1: Merge duplicate non-EMI labels & collect EMI items cleanly
        $preItems = [];
        $nonEmiIndex = [];
        foreach ($rows as $r) {
            if ($r['kind'] === 'non_emi') {
                $key = strtolower($r['label']);
                if (isset($nonEmiIndex[$key])) {
                    $preItems[$nonEmiIndex[$key]]['amount'] += $r['amount'];
                    $preItems[$nonEmiIndex[$key]]['count']++;
                } else {
                    $nonEmiIndex[$key] = count($preItems);
                    $preItems[] = [
                        'label'  => $r['label'],
                        'amount' => $r['amount'],
                        'count'  => 1,
                        'kind'   => 'non_emi',
                        'emi_no' => 0,
                    ];
                }
            } else {
                $preItems[] = [
                    'label'  => $r['label'],
                    'amount' => $r['amount'],
                    'count'  => 1,
                    'kind'   => $r['kind'],
                    'emi_no' => $r['emi_no'],
                ];
            }
        }

        // Step 2: Collapse runs of 4+ consecutive regular full EMIs into a single compact range chip
        $finalItems = [];
        $totalPre = count($preItems);
        $i = 0;
        while ($i < $totalPre) {
            $cur = $preItems[$i];
            if ($cur['kind'] === 'emi_regular') {
                $run = [$cur];
                $j = $i + 1;
                while ($j < $totalPre && $preItems[$j]['kind'] === 'emi_regular') {
                    $prevNo = $run[count($run) - 1]['emi_no'];
                    $nextNo = $preItems[$j]['emi_no'];
                    // Group consecutive numbered EMIs OR consecutive unnumbered EMIs
                    if (($prevNo > 0 && $nextNo === $prevNo + 1) || ($prevNo === 0 && $nextNo === 0)) {
                        $run[] = $preItems[$j];
                        $j++;
                    } else {
                        break;
                    }
                }

                if (count($run) >= 4) {
                    $firstNo = $run[0]['emi_no'];
                    $lastNo  = $run[count($run) - 1]['emi_no'];
                    $sumAmt  = array_sum(array_column($run, 'amount'));
                    $cnt     = count($run);
                    $rangeLabel = ($firstNo > 0 && $lastNo > 0)
                        ? (formatReceiptOrdinal($firstNo) . ' - ' . formatReceiptOrdinal($lastNo) . ' Installment (' . $cnt . ' EMIs)')
                        : ('EMI Installments (' . $cnt . ' EMIs)');
                    $finalItems[] = [
                        'label'  => $rangeLabel,
                        'amount' => $sumAmt,
                        'count'  => $cnt,
                        'kind'   => 'emi_range',
                    ];
                } else {
                    foreach ($run as $rItem) {
                        $finalItems[] = [
                            'label'  => $rItem['label'],
                            'amount' => $rItem['amount'],
                            'count'  => 1,
                            'kind'   => $rItem['kind'],
                        ];
                    }
                }
                $i = $j;
            } else {
                $finalItems[] = [
                    'label'  => $cur['label'],
                    'amount' => $cur['amount'],
                    'count'  => $cur['count'],
                    'kind'   => $cur['kind'],
                ];
                $i++;
            }
        }

        return $finalItems;
    }
}
