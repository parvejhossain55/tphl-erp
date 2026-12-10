<?php
// API endpoint to fetch Project Progress Details by Project ID & User ID
// Returns project info, user financial ledger/dues, construction progress, live cameras, gallery & nearby locations.

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// -------------------------------------------------------------
// Database Connection (Dynamic local vs production detection)
// -------------------------------------------------------------
$isLocal = in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1']) 
           || strpos($_SERVER['HTTP_HOST'] ?? '', '192.168.') !== false
           || php_sapi_name() === 'cli';

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_TIMEOUT            => 3,
];

$pdo = null;

// 1. Try configuration from app/config/config.php if available
if (file_exists(__DIR__ . '/../app/config/config.php')) {
    try {
        $cfg = require __DIR__ . '/../app/config/config.php';
        if (is_array($cfg) && !empty($cfg['db_name'])) {
            $host = $cfg['db_host'] ?? '127.0.0.1';
            $db   = $cfg['db_name'];
            $user = $cfg['db_user'] ?? 'root';
            $pass = $cfg['db_pass'] ?? '';
            $pdo  = new PDO("mysql:host={$host};dbname={$db};charset=utf8mb4", $user, $pass, $options);
        }
    } catch (\PDOException $e) {
        $pdo = null;
    }
}

// 2. Fallback to standard presets if config didn't connect
if (!$pdo) {
    $credentials = [
        ['127.0.0.1', 'final_erp_db', 'final_erp_user', '#erp_db@TPHL_PASS#'],
        ['127.0.0.1', 'final_erp_db', 'final_erp_user', 'finaltPhl@#5672dhKL%sd10'],
        ['127.0.0.1', 'final_erp_db', 'final_erp_user', '#erp_db@TPHL_PASS'],
        ['127.0.0.1', 'tphl_db', 'root', ''],
        ['localhost', 'tphl_db', 'root', ''],
    ];

    foreach ($credentials as [$h, $d, $u, $p]) {
        try {
            $pdo = new PDO("mysql:host={$h};dbname={$d};charset=utf8mb4", $u, $p, $options);
            break;
        } catch (\PDOException $ex) {
            continue;
        }
    }
}

if (!$pdo) {
    echo json_encode(['success' => false, 'message' => 'DB Connection failed: Unable to connect to ERP Database', 'data' => null]);
    exit;
}

// -------------------------------------------------------------
// Helper Functions
// -------------------------------------------------------------
$baseUrl = $isLocal 
    ? ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . ($_SERVER['HTTP_HOST'] ?? 'localhost') . "/TPHL-ERP") 
    : 'https://thepremiumhomesltd.com/TPHL-ERP';

$formatImg = function($img) use ($baseUrl) {
    if (empty($img)) return '';
    if (strpos($img, 'http://') === 0 || strpos($img, 'https://') === 0) {
        return $img;
    }
    return $baseUrl . '/public/uploads/projects/' . ltrim($img, '/');
};

function cleanDescriptionText($desc) {
    if (empty($desc)) return '';
    $cleaned = preg_replace('/<(?:br|p|div|li|h[1-6]|tr|td|th)\s*\/?>/i', ' ', $desc);
    $cleaned = preg_replace('/<\/(?:p|div|li|h[1-6]|tr|td|th)>/i', ' ', $cleaned);
    $cleaned = strip_tags($cleaned);
    $cleaned = html_entity_decode($cleaned, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $cleaned = str_replace("\xc2\xa0", ' ', $cleaned);
    $cleaned = preg_replace('/\s+/', ' ', $cleaned);
    return trim($cleaned);
}

function parseTotalFloorsString($buildingType) {
    if (empty($buildingType)) return 'N/A';
    if (preg_match_all('/\d+/', $buildingType, $matches)) {
        $numbers = array_map('intval', $matches[0]);
        if (!empty($numbers)) {
            $maxFloor = max($numbers);
            if (stripos($buildingType, 'G+') !== false || stripos($buildingType, 'G +') !== false) {
                return (string)($maxFloor + 1);
            }
            return (string)$maxFloor;
        }
    }
    return $buildingType;
}

function formatSqftNumber($val) {
    if ($val === null || $val === '') return 0;
    $clean = preg_replace('/[^\d.]/', '', (string)$val);
    if ($clean === '' || !is_numeric($clean)) return 0;
    $num = (float)$clean;
    return (floor($num) == $num) ? (int)$num : round($num, 2);
}

function formatSqftLabel($val) {
    $num = formatSqftNumber($val);
    return $num > 0 ? ($num . ' sqft') : '';
}

function addUniqueFacility(array &$list, string $label) {
    $label = trim($label);
    if ($label === '') return;
    $norm = strtolower(preg_replace('/[^a-z0-9]/i', '', $label));
    $canonical = function (string $n): string {
        if (strpos($n, 'convention') !== false || strpos($n, 'communityhall') !== false) return 'communityhall';
        if (strpos($n, 'generator') !== false || strpos($n, 'electricitybackup') !== false || strpos($n, 'powerbackup') !== false) return 'generator';
        if (strpos($n, 'swimmingpool') !== false) return 'swimmingpool';
        if (strpos($n, 'rooftopgarden') !== false) return 'rooftopgarden';
        if (strpos($n, 'carparking') !== false) return 'carparking';
        return $n;
    };
    $targetKey = $canonical($norm);
    foreach ($list as $existing) {
        $existingNorm = strtolower(preg_replace('/[^a-z0-9]/i', '', $existing));
        if ($existingNorm === $norm || $canonical($existingNorm) === $targetKey) {
            return;
        }
    }
    $list[] = $label;
}

/**
 * Exact replica of AccountClient::calculateCompoundedPenalty()
 * 5% compounded monthly penalty on overdue unpaid active EMI balances.
 */
function calculateCompoundedPenalty($baseAmount, $dueDateStr, $rate = 0.05) {
    $baseAmount = (float)$baseAmount;
    if (empty($dueDateStr) || $baseAmount <= 0) {
        return ['months_overdue' => 0, 'penalty_amount' => 0.0, 'total_payable' => round($baseAmount, 2)];
    }

    try {
        $dueDate = new \DateTime($dueDateStr);
        $currentDate = new \DateTime();

        if ($currentDate <= $dueDate) {
            return ['months_overdue' => 0, 'penalty_amount' => 0.0, 'total_payable' => round($baseAmount, 2)];
        }

        $diff = $dueDate->diff($currentDate);
        $monthsOverdue = ($diff->y * 12) + $diff->m;
        if ($diff->d > 0) {
            $monthsOverdue += 1;
        }

        if ($monthsOverdue <= 0) {
            return ['months_overdue' => 0, 'penalty_amount' => 0.0, 'total_payable' => round($baseAmount, 2)];
        }

        $compoundedFactor = pow((1 + $rate), $monthsOverdue);
        $totalPayable = round($baseAmount * $compoundedFactor, 2);
        $penaltyAmount = round($totalPayable - $baseAmount, 2);

        return [
            'months_overdue' => $monthsOverdue,
            'penalty_amount' => $penaltyAmount,
            'total_payable'  => $totalPayable,
        ];
    } catch (\Exception $e) {
        return ['months_overdue' => 0, 'penalty_amount' => 0.0, 'total_payable' => round($baseAmount, 2)];
    }
}

// -------------------------------------------------------------
// Request Parameters Parsing
// -------------------------------------------------------------
$rawInput = file_get_contents('php://input');
$jsonBody = !empty($rawInput) ? json_decode($rawInput, true) : [];

// Accept project ID via id / project_id / property_id
$projectId = (int)($_GET['id'] ?? $_GET['project_id'] ?? $_GET['property_id'] ?? $_POST['id'] ?? $_POST['project_id'] ?? $jsonBody['id'] ?? $jsonBody['project_id'] ?? 0);

// Accept user ID via user_id / client_id / lead_id
$userId = (int)($_GET['user_id'] ?? $_GET['client_id'] ?? $_GET['lead_id'] ?? $_POST['user_id'] ?? $_POST['client_id'] ?? $jsonBody['user_id'] ?? $jsonBody['client_id'] ?? 0);

// Optional exact booking / flat disambiguation if a client owns multiple flats in one project
$requestedBookingId = (int)($_GET['booking_id'] ?? $_POST['booking_id'] ?? $jsonBody['booking_id'] ?? 0);
$requestedFlatId    = (int)($_GET['flat_id'] ?? $_POST['flat_id'] ?? $jsonBody['flat_id'] ?? 0);

if ($projectId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Project ID is required (e.g. ?id=5&user_id=12)',
        'data'    => null,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    // ---------------------------------------------------------
    // 1. Fetch Project Details
    // ---------------------------------------------------------
    $projStmt = $pdo->prepare("
        SELECT 
            p.*, 
            COALESCE(l.name, '') AS location_name
        FROM projects p
        LEFT JOIN locations l ON p.location_id = l.id
        WHERE p.id = ? AND p.deleted_at IS NULL
        LIMIT 1
    ");
    $projStmt->execute([$projectId]);
    $project = $projStmt->fetch();

    if (!$project) {
        echo json_encode([
            'success' => false,
            'message' => "Project not found for ID {$projectId}",
            'data'    => null,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $locationStr = !empty($project['location_name']) ? $project['location_name'] : (!empty($project['project_map_location']) ? $project['project_map_location'] : '');

    // ---------------------------------------------------------
    // 2. Fetch Project Unit Inventory (flats table) & User Booking/Financial/EMI Info
    // ---------------------------------------------------------
    $invStmt = $pdo->prepare("
        SELECT 
            COUNT(*) AS total_flats,
            SUM(CASE WHEN COALESCE(is_booked, 0) = 1 OR status IN ('booked', 'sold') THEN 1 ELSE 0 END) AS sold_units,
            SUM(CASE WHEN COALESCE(is_booked, 0) = 0 AND (status IS NULL OR status = 'available') THEN 1 ELSE 0 END) AS available_units,
            MIN(CASE WHEN sqft > 0 THEN sqft END) AS min_sqft,
            MAX(CASE WHEN sqft > 0 THEN sqft END) AS max_sqft
        FROM flats
        WHERE project_id = ? AND deleted_at IS NULL
    ");
    $invStmt->execute([$projectId]);
    $invRow = $invStmt->fetch();

    $totalFlatsInDb = (int)($invRow['total_flats'] ?? 0);
    $totalApartments = $totalFlatsInDb > 0 ? $totalFlatsInDb : (int)($project['apartment_count'] ?? 0);
    $soldUnits       = (int)($invRow['sold_units'] ?? 0);
    $availableUnits  = (int)($invRow['available_units'] ?? 0);

    // Default project-level apartment size (overridden by user's booked flat if available)
    $minSqft = formatSqftNumber($invRow['min_sqft'] ?? 0);
    $maxSqft = formatSqftNumber($invRow['max_sqft'] ?? 0);
    $apartmentSize = '';
    if ($minSqft > 0 && $maxSqft > 0) {
        $apartmentSize = ($minSqft == $maxSqft) ? ($minSqft . ' sqft') : ($minSqft . ' - ' . $maxSqft . ' sqft');
    }

    $booking = null;
    $userFlat = null;
    $onboard = null;
    $leadId  = 0;

    if ($userId > 0 || $requestedBookingId > 0) {
        if ($userId > 0) {
            // Resolve Lead ID from onboard_clients or leads table
            $clientStmt = $pdo->prepare("SELECT lead_id, lead_booking_id, flat_id, cameraLink1, cameraLink2 FROM onboard_clients WHERE id = ? OR lead_id = ? ORDER BY (lead_id = ?) DESC, id DESC LIMIT 1");
            $clientStmt->execute([$userId, $userId, $userId]);
            $onboard = $clientStmt->fetch();

            if ($onboard && !empty($onboard['lead_id'])) {
                $leadId = (int)$onboard['lead_id'];
            } else {
                $leadId = $userId;
            }
        }

        // Priority A: Explicit booking_id requested
        if ($requestedBookingId > 0) {
            $bStmt = $pdo->prepare("SELECT * FROM lead_bookings WHERE id = ? AND project_id = ? AND deleted_at IS NULL AND booking_status != 'cancelled' LIMIT 1");
            $bStmt->execute([$requestedBookingId, $projectId]);
            $booking = $bStmt->fetch();
        }

        // Priority B: Explicit flat_id requested for this lead
        if (!$booking && $requestedFlatId > 0 && $leadId > 0) {
            $bStmt = $pdo->prepare("SELECT * FROM lead_bookings WHERE project_id = ? AND flat_id = ? AND lead_id = ? AND deleted_at IS NULL AND booking_status != 'cancelled' ORDER BY (booking_status = 'completed') DESC, id DESC LIMIT 1");
            $bStmt->execute([$projectId, $requestedFlatId, $leadId]);
            $booking = $bStmt->fetch();
        }

        // Priority C: Explicit lead_booking_id linked in onboard_clients (if it belongs to this project)
        if (!$booking && $onboard && !empty($onboard['lead_booking_id'])) {
            $bStmt = $pdo->prepare("SELECT * FROM lead_bookings WHERE id = ? AND project_id = ? AND deleted_at IS NULL AND booking_status != 'cancelled' LIMIT 1");
            $bStmt->execute([(int)$onboard['lead_booking_id'], $projectId]);
            $booking = $bStmt->fetch();
        }

        // Priority D: Direct lead_id bookings in this project (completed/paid prioritized over draft)
        if (!$booking && $leadId > 0) {
            $bStmt = $pdo->prepare("
                SELECT * FROM lead_bookings
                WHERE project_id = ?
                  AND lead_id = ?
                  AND deleted_at IS NULL
                  AND booking_status != 'cancelled'
                ORDER BY (booking_status = 'completed') DESC, (payment_status = 'paid') DESC, id DESC
                LIMIT 1
            ");
            $bStmt->execute([$projectId, $leadId]);
            $booking = $bStmt->fetch();
        }

        // Priority E: Duplicate-lead phone fallback (if no booking or only unpaid draft found, check same client's phone in this project)
        $hasCompletedOrPaid = $booking && (($booking['booking_status'] ?? '') === 'completed' || strtolower($booking['payment_status'] ?? '') === 'paid');
        if ((!$booking || !$hasCompletedOrPaid) && $leadId > 0) {
            $lStmt = $pdo->prepare("SELECT phone, phone_number FROM leads WHERE id = ? LIMIT 1");
            $lStmt->execute([$leadId]);
            $leadRow = $lStmt->fetch();
            $leadPhone = $leadRow ? ($leadRow['phone'] ?: ($leadRow['phone_number'] ?? '')) : '';
            $cleanPhone = preg_replace('/[^0-9]/', '', (string)$leadPhone);

            if (strlen($cleanPhone) >= 8) {
                $last8 = substr($cleanPhone, -8);
                $pbStmt = $pdo->prepare("
                    SELECT lb.*
                    FROM lead_bookings lb
                    INNER JOIN leads l ON lb.lead_id = l.id
                    WHERE lb.project_id = ?
                      AND (l.phone LIKE ? OR l.phone_number LIKE ?)
                      AND lb.deleted_at IS NULL
                      AND lb.booking_status != 'cancelled'
                    ORDER BY (lb.booking_status = 'completed') DESC, (lb.payment_status = 'paid') DESC, lb.id DESC
                    LIMIT 1
                ");
                $likePhone = "%{$last8}%";
                $pbStmt->execute([$projectId, $likePhone, $likePhone]);
                $phoneBooking = $pbStmt->fetch();

                if ($phoneBooking) {
                    $phoneIsCompleted = (($phoneBooking['booking_status'] ?? '') === 'completed' || strtolower($phoneBooking['payment_status'] ?? '') === 'paid');
                    if (!$booking || ($phoneIsCompleted && !$hasCompletedOrPaid)) {
                        $booking = $phoneBooking;
                    }
                }
            }
        }
    }

    // Financial & EMI default values
    $totalPrice            = 0.0;
    $totalValue            = 0.0;
    $totalPayable          = 0.0;
    $discountAmount        = 0.0;
    $bookingMoney          = 0.0;
    $totalPaid             = 0.0;
    $principalDue          = 0.0;
    $accruedPenalty        = 0.0;
    $carriedPenaltyDue     = 0.0;
    $totalPenaltyDue       = 0.0;
    $remainingDue          = 0.0;
    $paidAmountPercentage  = "0%";
    $bulkEmiDiscount       = 0.0;
    $serviceFeeCollected   = 0.0;
    $lastPaymentDate       = null;

    $totalInstallments     = 0;
    $paidInstallments      = 0;
    $remainingInstallments = 0;
    $perEmiAmount          = 0.0;
    $previousEmiDue        = 0.0;
    $previousDueEmis       = [];
    $nextEmiNumber         = null;
    $nextEmiBaseAmount     = 0.0;
    $nextInstallmentAmount = 0.0;
    $remainingConstructionFee = 0.0;
    $nextPaymentDue        = 0.0;
    $nextPaymentDate       = "N/A";
    $nextInstallmentDetails = null;
    $overdueSummary        = null;
    $landShareSummary      = null;
    $devChargeSummary      = null;
    $unitDetails           = null;

    if ($booking) {
        $bookingId      = (int)$booking['id'];
        $discountAmount = (float)($booking['discount_amount'] ?? 0);

        // Fetch booked flat details
        if (!empty($booking['flat_id'])) {
            $fStmt = $pdo->prepare("SELECT * FROM flats WHERE id = ? LIMIT 1");
            $fStmt->execute([(int)$booking['flat_id']]);
            $userFlat = $fStmt->fetch();
        }

        // Exact Flat Total Price (matches ERP AccountClient & ApiController: flat.price_value -> fallback booking.agreement_value)
        $flatPrice = $userFlat ? (float)($userFlat['price_value'] ?? 0) : 0.0;
        if ($flatPrice <= 0) {
            $flatPrice = (float)($booking['agreement_value'] ?? 0);
        }
        $totalPrice   = round($flatPrice, 2);
        $totalValue   = $totalPrice;
        $totalPayable = max(0.0, round($totalPrice - $discountAmount, 2));

        // Build user's apartment_size & unit_details
        if ($userFlat) {
            $userSqftNum = formatSqftNumber($userFlat['sqft'] ?? 0);
            if ($userSqftNum > 0) {
                $apartmentSize = $userSqftNum . ' sqft';
            }

            $flatFacilities = [];
            if (!empty($userFlat['facilities'])) {
                foreach (array_filter(array_map('trim', explode(',', (string)$userFlat['facilities']))) as $ff) {
                    addUniqueFacility($flatFacilities, $ff);
                }
            }

            $unitDetails = [
                'booking_id'             => $bookingId,
                'booking_date'           => $booking['booking_date'] ?? null,
                'booking_status'         => (string)($booking['booking_status'] ?? ''),
                'flat_id'                => (int)$userFlat['id'],
                'flat_name'              => (string)($userFlat['flat_name'] ?? ''),
                'floor_no'               => (string)($userFlat['floor_no'] ?? ''),
                'sqft'                   => $userSqftNum,
                'size_formatted'         => $userSqftNum > 0 ? ($userSqftNum . ' sqft') : '',
                'unit_type'              => (string)($userFlat['unit_type'] ?? ''),
                'is_shop'                => !empty($userFlat['is_shop']),
                'bhk'                    => (int)($userFlat['bhk'] ?? 0),
                'bedroom'                => (int)($userFlat['bedroom'] ?? 0),
                'bathroom'               => (int)($userFlat['bathroom'] ?? 0),
                'balcony'                => (int)($userFlat['balcony'] ?? 0),
                'drawing_dining_kitchen' => !empty($userFlat['drawing_dining_kitchen']),
                'common_dining'          => !empty($userFlat['common_dining']),
                'facing_site'            => (string)($userFlat['facing_site'] ?? ''),
                'ownership_type'         => (string)($userFlat['ownership_type'] ?? ''),
                'price_value'            => round((float)($userFlat['price_value'] ?? 0), 2),
                'land_share_value'       => round((float)($userFlat['land_share_value'] ?? 0), 2),
                'development_charges'    => round((float)($userFlat['development_charges'] ?? 0), 2),
                'facilities'             => $flatFacilities,
            ];
        }

        // Fetch ALL valid non-trashed, non-rejected payments for this booking (verified + unverified/pending)
        $pStmt = $pdo->prepare("
            SELECT id, amount, payment_type, is_emi_discount, bulk_emi_discount, payment_status, verification_status, payment_date, total_emi_no, emi_no, settlement_type, due_emi_amount, service_fee, penalty_amount, penalty_paid, penalty_waived
            FROM lead_payments
            WHERE booking_id = ?
              AND is_trashed = 0
              AND payment_status IN ('paid', 'partially_paid', 'pending')
              AND (verification_status != 'rejected' OR verification_status IS NULL)
            ORDER BY payment_date ASC, id ASC
        ");
        $pStmt->execute([$bookingId]);
        $payments = $pStmt->fetchAll();

        $emiPaid = 0.0;
        $registrationPaid = 0.0;
        $mutationCostPaid = 0.0;
        $additionalLandSharePaid = 0.0;
        $devChargePaid = 0.0;
        $othersAndPenaltyPaid = 0.0;
        $totalPenaltyCharged = 0.0;
        $totalPenaltyPaid = 0.0;
        $totalPenaltyWaived = 0.0;
        $maxLpTotalEmiNo = 0;
        $validEmiRowCount = 0;

        foreach ($payments as $p) {
            $amt        = (float)$p['amount'];
            $ptype      = (string)($p['payment_type'] ?? '');
            $isDiscount = (!empty($p['is_emi_discount']) && (int)$p['is_emi_discount'] === 1);

            if (!empty($p['total_emi_no']) && (int)$p['total_emi_no'] > $maxLpTotalEmiNo) {
                $maxLpTotalEmiNo = (int)$p['total_emi_no'];
            }

            if (!empty($p['payment_date']) && $p['payment_date'] !== '0000-00-00') {
                if ($lastPaymentDate === null || $p['payment_date'] > $lastPaymentDate) {
                    $lastPaymentDate = (string)$p['payment_date'];
                }
            }

            $totalPenaltyCharged += (float)($p['penalty_amount'] ?? 0);
            $totalPenaltyPaid    += (float)($p['penalty_paid'] ?? 0);
            $totalPenaltyWaived  += (float)($p['penalty_waived'] ?? 0);

            if ($isDiscount) {
                $bulkEmiDiscount += $amt;
            } else {
                $totalPaid += $amt;
                if ($ptype === 'booking_money') {
                    $bookingMoney += $amt;
                } elseif ($ptype === 'registration') {
                    $registrationPaid += $amt;
                } elseif ($ptype === 'mutation_cost') {
                    $mutationCostPaid += $amt;
                } elseif ($ptype === 'land_share') {
                    $additionalLandSharePaid += $amt;
                } elseif ($ptype === 'development_charge') {
                    $devChargePaid += $amt;
                } elseif (in_array($ptype, ['emi', 'emi_due_settlement'], true)) {
                    $emiPaid += $amt;
                    $serviceFeeCollected += (float)($p['service_fee'] ?? 0);
                    if ($ptype === 'emi' && ($p['settlement_type'] ?? '') !== 'emi_due_settlement') {
                        $validEmiRowCount++;
                    }
                } elseif (in_array($ptype, ['others', 'penalty_settlement'], true)) {
                    $othersAndPenaltyPaid += $amt;
                }
            }

            if (!empty($p['bulk_emi_discount']) && (float)$p['bulk_emi_discount'] > 0) {
                $bulkEmiDiscount += (float)$p['bulk_emi_discount'];
            }
        }

        $totalPaid           = round($totalPaid, 2);
        $bookingMoney        = round($bookingMoney, 2);
        $bulkEmiDiscount     = round($bulkEmiDiscount, 2);
        $serviceFeeCollected = round($serviceFeeCollected, 2);
        $unitPaid            = max(0.0, round($totalPaid - $othersAndPenaltyPaid, 2));
        $principalDue        = max(0.0, round($totalPayable - $unitPaid - $bulkEmiDiscount, 2));
        $remainingDue        = $principalDue; // updated below once accrued + carried penalty are calculated

        if ($totalPayable > 0) {
            $pctNum = min(100, round((($unitPaid + $bulkEmiDiscount) / $totalPayable) * 100, 1));
            $paidAmountPercentage = $pctNum . '%';
        } else {
            $paidAmountPercentage = "0%";
        }

        // Construction fee target (matches AccountClient.php: total_price - (land_share + dev_charge + shop_service_charge))
        $landShareTarget = $userFlat ? (float)($userFlat['land_share_value'] ?? 0) : 0.0;
        $devChargeTarget = $userFlat ? (float)($userFlat['development_charges'] ?? 0) : 0.0;
        if ($userFlat && !empty($userFlat['is_shop']) && !empty($userFlat['shop_service_charge'])) {
            $devChargeTarget += (float)$userFlat['shop_service_charge'];
        }
        $constructionFee = max(0.0, round($totalPrice - ($landShareTarget + $devChargeTarget), 2));
        $remainingConstructionFee = max(0.0, round($constructionFee - $emiPaid - $bulkEmiDiscount, 2));

        // Land share & Development charge status summaries (matching ERP stat cards)
        $landSharePaidTotal = round($bookingMoney + $registrationPaid + $mutationCostPaid + $additionalLandSharePaid, 2);
        $effectiveLandShareTarget = max(0.0, round($landShareTarget - $discountAmount, 2));
        $remainingLandShare = max(0.0, round($effectiveLandShareTarget - $landSharePaidTotal, 2));
        $landShareSummary = [
            'total_target'      => round($landShareTarget, 2),
            'discount'          => round($discountAmount, 2),
            'effective_target'  => $effectiveLandShareTarget,
            'paid'              => $landSharePaidTotal,
            'booking_money'     => $bookingMoney,
            'registration_paid' => round($registrationPaid, 2),
            'remaining'         => $remainingLandShare,
            'status'            => ($remainingLandShare <= 0) ? 'Fully Paid' : 'Due',
        ];

        $devChargePaid = round($devChargePaid, 2);
        $remainingDevCharge = max(0.0, round($devChargeTarget - $devChargePaid, 2));
        $devChargeSummary = [
            'total_target' => round($devChargeTarget, 2),
            'paid'         => $devChargePaid,
            'remaining'    => $remainingDevCharge,
            'status'       => ($remainingDevCharge <= 0) ? 'Fully Paid' : 'Due',
        ];

        // Project EMI schedule config (for total_emi_no & scheduled due dates)
        $pesRow = null;
        try {
            $pesStmt = $pdo->prepare("SELECT * FROM project_emi_schedules WHERE project_id = ? LIMIT 1");
            $pesStmt->execute([$projectId]);
            $pesRow = $pesStmt->fetch();
        } catch (\PDOException $ex) {
            $pesRow = null;
        }

        // Resolve Total Installments (priority: lead_bookings.total_emi_no -> lead_payments.total_emi_no -> project_emi_schedules.total_emi_no -> max emi_schedules -> 36)
        $totalInstallments = !empty($booking['total_emi_no']) ? (int)$booking['total_emi_no'] : 0;
        if ($totalInstallments <= 0 && $maxLpTotalEmiNo > 0) {
            $totalInstallments = $maxLpTotalEmiNo;
        }
        if ($totalInstallments <= 0 && $pesRow && !empty($pesRow['total_emi_no'])) {
            $totalInstallments = (int)$pesRow['total_emi_no'];
        }
        if ($totalInstallments > 120) {
            $totalInstallments = 42; // Safety cap matching AccountClient.php
        }

        // Paid EMI numbers from emi_schedules (both verified & pending/unverified, excluding trashed/rejected/cancelled/failed)
        $paidEmiStmt = $pdo->prepare("
            SELECT DISTINCT es.emi_no
            FROM emi_schedules es
            LEFT JOIN lead_payments lp ON lp.id = es.lead_payment_id
            WHERE es.lead_booking_id = ?
              AND (
                  (lp.id IS NOT NULL AND lp.is_trashed = 0 AND lp.payment_status IN ('paid', 'partially_paid', 'pending') AND (lp.verification_status != 'rejected' OR lp.verification_status IS NULL))
                  OR (es.lead_payment_id IS NULL AND es.status = 'paid')
              )
            ORDER BY es.emi_no ASC
        ");
        $paidEmiStmt->execute([$bookingId]);
        $paidEmiNumbers = array_map('intval', $paidEmiStmt->fetchAll(PDO::FETCH_COLUMN));

        $paidInstallments = count($paidEmiNumbers);
        // Fallback if booking recorded EMI payments in lead_payments without emi_schedules rows
        if ($paidInstallments === 0 && $validEmiRowCount > 0) {
            $paidInstallments = $validEmiRowCount;
        }

        // Ensure totalInstallments >= max scheduled emi_no / paidInstallments
        $maxSchedStmt = $pdo->prepare("SELECT MAX(emi_no) FROM emi_schedules WHERE lead_booking_id = ?");
        $maxSchedStmt->execute([$bookingId]);
        $maxSchedEmiNo = (int)$maxSchedStmt->fetchColumn();
        if ($maxSchedEmiNo > $totalInstallments) {
            $totalInstallments = $maxSchedEmiNo;
        }
        if ($paidInstallments > $totalInstallments) {
            $totalInstallments = $paidInstallments;
        }
        if ($totalInstallments <= 0 && $constructionFee > 0) {
            $totalInstallments = 36;
        }

        $remainingInstallments = ($remainingConstructionFee <= 0)
            ? 0
            : max(0, $totalInstallments - $paidInstallments);

        // Fixed Per-EMI Amount: Construction Fee / Total Installments
        $perEmiAmount = ($totalInstallments > 0 && $constructionFee > 0)
            ? round($constructionFee / $totalInstallments)
            : 0.0;

        // Exact Previous Unsettled EMI Due (matches AccountClient.php lines 1764-1778 — ignores already-settled dues)
        if ($remainingConstructionFee > 0) {
            $dueStmt = $pdo->prepare("
                SELECT lp.id, lp.due_emi_amount, lp.payment_date, es.emi_no
                FROM lead_payments lp
                LEFT JOIN emi_schedules es ON es.lead_payment_id = lp.id
                WHERE lp.booking_id = ?
                  AND lp.is_trashed = 0
                  AND lp.payment_type = 'emi'
                  AND lp.due_emi_amount > 0
                  AND lp.payment_status IN ('paid', 'partially_paid', 'pending')
                  AND (lp.verification_status != 'rejected' OR lp.verification_status IS NULL)
                  AND (lp.settlement_type IS NULL OR lp.settlement_type != 'emi_due_settlement')
                  AND NOT EXISTS (
                      SELECT 1 FROM lead_payments child
                      WHERE child.is_trashed = 0
                        AND child.parent_payment_id = lp.id
                        AND (child.payment_type = 'emi_due_settlement' OR child.settlement_type = 'emi_due_settlement')
                        AND (child.verification_status != 'rejected' OR child.verification_status IS NULL)
                  )
                ORDER BY lp.payment_date ASC, lp.id ASC
            ");
            $dueStmt->execute([$bookingId]);
            $dueRows = $dueStmt->fetchAll();

            foreach ($dueRows as $dr) {
                $dAmt = round((float)$dr['due_emi_amount'], 2);
                if ($dAmt > 0) {
                    $previousEmiDue += $dAmt;
                    $previousDueEmis[] = [
                        'payment_id'   => (int)$dr['id'],
                        'emi_number'   => !empty($dr['emi_no']) ? (int)$dr['emi_no'] : null,
                        'due_amount'   => $dAmt,
                        'payment_date' => !empty($dr['payment_date']) ? (string)$dr['payment_date'] : null,
                    ];
                }
            }
            $previousEmiDue = min($remainingConstructionFee, round($previousEmiDue, 2));
        }

        // Determine Next EMI Number, Next EMI Base Amount, Due Date, and Total Next Installment Payable
        if ($remainingConstructionFee > 0) {
            // Find the lowest unpaid EMI number (1..totalInstallments)
            if (!empty($paidEmiNumbers)) {
                $paidSet = array_flip($paidEmiNumbers);
                for ($n = 1; $n <= max($totalInstallments, max($paidEmiNumbers) + 1); $n++) {
                    if (!isset($paidSet[$n])) {
                        $nextEmiNumber = $n;
                        break;
                    }
                }
            } else {
                $nextEmiNumber = $paidInstallments + 1;
            }

            // Resolve due date & scheduled amount for nextEmiNumber
            $scheduledAmt = 0.0;
            $resolvedDueDate = '';

            // 1. Client-specific fixed date override
            if ($nextEmiNumber !== null) {
                try {
                    $fixStmt = $pdo->prepare("SELECT due_date FROM client_emi_fixed_dates WHERE booking_id = ? AND emi_no = ? LIMIT 1");
                    $fixStmt->execute([$bookingId, $nextEmiNumber]);
                    $fixDate = $fixStmt->fetchColumn();
                    if (!empty($fixDate)) {
                        $resolvedDueDate = (string)$fixDate;
                    }
                } catch (\PDOException $ex) {}
            }

            // 2. Pending row in emi_schedules
            $emiStmt = $pdo->prepare("
                SELECT emi_no, emi_amount, due_date
                FROM emi_schedules
                WHERE lead_booking_id = ? AND status = 'pending'
                ORDER BY emi_no ASC, due_date ASC
                LIMIT 1
            ");
            $emiStmt->execute([$bookingId]);
            $nextEmiRow = $emiStmt->fetch();
            if ($nextEmiRow) {
                if (!empty($nextEmiRow['emi_no'])) {
                    $nextEmiNumber = (int)$nextEmiRow['emi_no'];
                }
                if ((float)($nextEmiRow['emi_amount'] ?? 0) > 0) {
                    $scheduledAmt = (float)$nextEmiRow['emi_amount'];
                }
                if ($resolvedDueDate === '' && !empty($nextEmiRow['due_date'])) {
                    $resolvedDueDate = (string)$nextEmiRow['due_date'];
                }
            }

            // 3. Project-level EMI schedule item (used for due_date; only use emi_amount if flat per_emi_amount is unavailable)
            if ($nextEmiNumber !== null) {
                try {
                    $pesiStmt = $pdo->prepare("SELECT due_date, emi_amount FROM project_emi_schedule_items WHERE project_id = ? AND emi_no = ? AND is_active = 1 LIMIT 1");
                    $pesiStmt->execute([$projectId, $nextEmiNumber]);
                    $pesiRow = $pesiStmt->fetch();
                    if ($pesiRow) {
                        if ($resolvedDueDate === '' && !empty($pesiRow['due_date'])) {
                            $resolvedDueDate = (string)$pesiRow['due_date'];
                        }
                        if ($scheduledAmt <= 0 && $perEmiAmount <= 0 && (float)($pesiRow['emi_amount'] ?? 0) > 0) {
                            $scheduledAmt = (float)$pesiRow['emi_amount'];
                        }
                    }
                } catch (\PDOException $ex) {}
            }

            // 4. Compute from project_emi_schedules (emi_start_date + due_day)
            if ($resolvedDueDate === '' && $pesRow && !empty($pesRow['emi_start_date']) && $nextEmiNumber !== null) {
                try {
                    $dt = new \DateTime($pesRow['emi_start_date']);
                    if ($nextEmiNumber > 1) {
                        $dt->modify('+' . ($nextEmiNumber - 1) . ' months');
                    }
                    if (!empty($pesRow['emi_due_day'])) {
                        $dueDay = min((int)$pesRow['emi_due_day'], (int)$dt->format('t'));
                        $dt->setDate((int)$dt->format('Y'), (int)$dt->format('m'), $dueDay);
                    }
                    $resolvedDueDate = $dt->format('Y-m-d');
                } catch (\Exception $ex) {}
            }

            // Calculate next EMI base amount (always use ERP fixed per_emi_amount = constructionFee / total_installments, never stale emi_schedules.emi_amount)
            $remainingAfterPriorDue = max(0.0, round($remainingConstructionFee - $previousEmiDue, 2));
            $baseCandidate = $perEmiAmount > 0 ? $perEmiAmount : $scheduledAmt;
            $nextEmiBaseAmount = ($remainingAfterPriorDue > 0)
                ? round(min($baseCandidate > 0 ? $baseCandidate : $remainingAfterPriorDue, $remainingAfterPriorDue), 2)
                : 0.0;

            $nextInstallmentAmount = round(min($remainingConstructionFee, $nextEmiBaseAmount + $previousEmiDue), 2);
            $nextPaymentDue        = $nextInstallmentAmount;
            $nextPaymentDate       = $resolvedDueDate !== ''
                ? $resolvedDueDate
                : (!empty($project['handover']) ? (string)$project['handover'] : 'As per schedule');
        } elseif ($principalDue > 0) {
            // Construction fee fully paid, but land share / dev charge still has due
            $nextInstallmentAmount = 0.0;
            $nextPaymentDue        = $principalDue;
            $nextPaymentDate       = !empty($project['handover']) ? (string)$project['handover'] : 'On Handover';
        } else {
            $nextInstallmentAmount = 0.0;
            $nextPaymentDue        = 0.0;
            $nextPaymentDate       = 'Fully Paid';
        }

        // ---------------------------------------------------------
        // Exact ERP Waterfall: Project-Active EMI Due & 5% Compounded Penalty
        // Matches AccountClient::getClientByBookingId() & computeLiveAccruedPenalty()
        // ---------------------------------------------------------
        $carriedPenaltyDue = round(max(0.0, $totalPenaltyCharged - $totalPenaltyWaived - $totalPenaltyPaid), 2);
        $activeAskedCount = 0;
        $activeAskedAmount = 0.0;
        $activePrincipalDue = 0.0;
        $activeDueEmis = [];
        $activeDueEmiNumbers = [];
        $oldestDueDate = null;
        $oldestOverdueDays = 0;

        if ($remainingConstructionFee > 0 && $perEmiAmount > 0 && $totalInstallments > 0) {
            $projItems = [];
            try {
                $piStmt = $pdo->prepare("SELECT emi_no, due_date, is_active FROM project_emi_schedule_items WHERE project_id = ? ORDER BY emi_no ASC");
                $piStmt->execute([$projectId]);
                foreach ($piStmt->fetchAll() as $piRow) {
                    $projItems[(int)$piRow['emi_no']] = $piRow;
                }
            } catch (\PDOException $ex) {}

            $clientFixedMap = [];
            try {
                $cfStmt = $pdo->prepare("SELECT emi_no, due_date FROM client_emi_fixed_dates WHERE booking_id = ?");
                $cfStmt->execute([$bookingId]);
                foreach ($cfStmt->fetchAll() as $cfRow) {
                    if (!empty($cfRow['due_date'])) {
                        $clientFixedMap[(int)$cfRow['emi_no']] = (string)$cfRow['due_date'];
                    }
                }
            } catch (\PDOException $ex) {}

            if (!empty($projItems)) {
                $todayStr = date('Y-m-d');
                $todayObj = new \DateTime($todayStr);
                $remainingPool = max(0.0, round($emiPaid + $bulkEmiDiscount, 2));

                for ($i = 1; $i <= $totalInstallments; $i++) {
                    $item = $projItems[$i] ?? null;
                    if ($item === null || (int)($item['is_active'] ?? 0) !== 1) {
                        continue;
                    }

                    $activeAskedCount++;
                    $activeAskedAmount += $perEmiAmount;

                    $alloc = round(min($remainingPool, $perEmiAmount), 2);
                    $remainingPool = round(max(0.0, $remainingPool - $alloc), 2);
                    $dueAmt = round(max(0.0, $perEmiAmount - $alloc), 2);
                    $dueDateStr = !empty($item['due_date']) ? (string)$item['due_date'] : ($clientFixedMap[$i] ?? null);

                    if ($dueAmt > 0.01) {
                        $isOverdue = ($dueDateStr !== null && $dueDateStr < $todayStr);
                        $overdueDays = 0;
                        $monthsOverdue = 0;
                        $penaltyAmt = 0.0;

                        if ($isOverdue) {
                            try {
                                $dueObj = new \DateTime($dueDateStr);
                                $overdueDays = (int)$todayObj->diff($dueObj)->days;
                            } catch (\Exception $ex) {}
                            $pCalc = calculateCompoundedPenalty($dueAmt, $dueDateStr, 0.05);
                            $monthsOverdue = (int)$pCalc['months_overdue'];
                            $penaltyAmt = (float)$pCalc['penalty_amount'];
                        }

                        $accruedPenalty = round($accruedPenalty + $penaltyAmt, 2);
                        $activePrincipalDue = round($activePrincipalDue + $dueAmt, 2);
                        $activeDueEmiNumbers[] = $i;

                        if ($dueDateStr !== null && ($oldestDueDate === null || $dueDateStr < $oldestDueDate)) {
                            $oldestDueDate = $dueDateStr;
                            $oldestOverdueDays = $overdueDays;
                        }

                        $activeDueEmis[] = [
                            'emi_number'     => $i,
                            'due_date'       => $dueDateStr,
                            'per_emi_amount' => $perEmiAmount,
                            'paid_amount'    => $alloc,
                            'due_amount'     => $dueAmt,
                            'is_overdue'     => $isOverdue,
                            'overdue_days'   => $overdueDays,
                            'months_overdue' => $monthsOverdue,
                            'penalty_amount' => $penaltyAmt,
                            'total_payable'  => round($dueAmt + $penaltyAmt, 2),
                        ];
                    }
                }
            }
        }

        $totalPenaltyDue = round($accruedPenalty + $carriedPenaltyDue, 2);
        // Total Due = Principal Due + Live 5% Accrued Penalty + Carried Penalty (matches ERP Total Due card!)
        $remainingDue = round($principalDue + $totalPenaltyDue, 2);

        // When Project-Active EMIs have unpaid/overdue balances (matching ERP Overdue & Due Installments Summary),
        // reflect the exact total payable (all active due EMIs + 5% penalty) and oldest due date!
        if (!empty($activeDueEmis)) {
            $activeTotalPayable = round($activePrincipalDue + $accruedPenalty, 2);
            $nextInstallmentAmount = $activeTotalPayable;
            $nextPaymentDue        = $activeTotalPayable;
            if ($oldestDueDate !== null) {
                $nextPaymentDate = $oldestDueDate;
            }
        }

        $overdueSummary = [
            'active_asked_emi_count' => $activeAskedCount,
            'active_asked_amount'    => round($activeAskedAmount, 2),
            'total_emi_paid'         => round($emiPaid, 2),
            'due_emi_count'          => count($activeDueEmis),
            'due_emi_numbers'        => $activeDueEmiNumbers,
            'principal_due'          => round($activePrincipalDue, 2),
            'penalty_5_percent'      => round($accruedPenalty, 2),
            'total_payable'          => round($activePrincipalDue + $accruedPenalty, 2),
            'oldest_due_date'        => $oldestDueDate,
            'oldest_overdue_days'    => $oldestOverdueDays,
            'due_emis'               => $activeDueEmis,
        ];

        $nextInstallmentDetails = [
            'next_emi_number'            => $nextEmiNumber,
            'per_emi_amount'             => $perEmiAmount,
            'previous_emi_due'           => $previousEmiDue,
            'previous_due_emis'          => $previousDueEmis,
            'active_due_emi_count'       => count($activeDueEmis),
            'active_due_emi_numbers'     => $activeDueEmiNumbers,
            'active_due_principal'       => round($activePrincipalDue, 2),
            'accrued_penalty'            => round($accruedPenalty, 2),
            'next_emi_base_amount'       => $nextEmiBaseAmount,
            'total_payable_amount'       => $nextInstallmentAmount,
            'remaining_construction_fee' => $remainingConstructionFee,
            'oldest_due_date'            => $oldestDueDate,
            'due_date'                   => (string)$nextPaymentDate,
        ];
    }

    // ---------------------------------------------------------
    // 3. Construction Progress (Overall & Category-wise)
    // ---------------------------------------------------------
    $progStmt = $pdo->prepare("
        SELECT 
            structural_work,
            plaster_work,
            brick_work,
            electrical_work,
            plumbing_work,
            tiles_work,
            paint_work,
            total_progress,
            last_updated_date
        FROM project_progress
        WHERE project_id = ?
        ORDER BY id DESC
        LIMIT 1
    ");
    $progStmt->execute([$projectId]);
    $progressRow = $progStmt->fetch();

    $formatPct = function($val) {
        $num = (float)$val;
        return (floor($num) == $num ? (int)$num : number_format($num, 1)) . '%';
    };

    if ($progressRow) {
        $totalProgressPct = $formatPct($progressRow['total_progress'] ?? 0);
        $categoryWiseProgress = [
            'structural_work' => $formatPct($progressRow['structural_work'] ?? 0),
            'plaster_work'    => $formatPct($progressRow['plaster_work'] ?? 0),
            'brick_work'      => $formatPct($progressRow['brick_work'] ?? 0),
            'electrical_work' => $formatPct($progressRow['electrical_work'] ?? 0),
            'plumbing_work'   => $formatPct($progressRow['plumbing_work'] ?? 0),
            'tiles_work'      => $formatPct($progressRow['tiles_work'] ?? 0),
            'paint_work'      => $formatPct($progressRow['paint_work'] ?? 0),
        ];
    } else {
        $totalProgressPct = "0%";
        $categoryWiseProgress = [
            'structural_work' => '0%',
            'plaster_work'    => '0%',
            'brick_work'      => '0%',
            'electrical_work' => '0%',
            'plumbing_work'   => '0%',
            'tiles_work'      => '0%',
            'paint_work'      => '0%',
        ];
    }

    // ---------------------------------------------------------
    // 4. Live Cameras
    // ---------------------------------------------------------
    $liveCameraLinks = [];
    $camStmt = $pdo->prepare("
        SELECT id, camera_name, camera_slug, web_link, rtsp_url 
        FROM cameras 
        WHERE project_id = ? AND status = 'active' 
        ORDER BY id ASC
    ");
    $camStmt->execute([$projectId]);
    $cameras = $camStmt->fetchAll();

    foreach ($cameras as $cam) {
        $streamLink = trim(($cam['web_link'] ?? '') ?: ($cam['rtsp_url'] ?? ''));
        if (!empty($streamLink)) {
            $formattedLink = str_starts_with($streamLink, 'http') ? $streamLink : ('https://tphlcamera.xyz/' . ltrim($streamLink, '/'));
            $liveCameraLinks[] = [
                'id'          => (int)$cam['id'],
                'camera_name' => (string)($cam['camera_name'] ?? 'Live Camera'),
                'web_link'    => $formattedLink,
                'rtsp_url'    => (string)($cam['rtsp_url'] ?? ''),
                'url'         => $formattedLink,
            ];
        }
    }

    // Fallback to onboard_clients camera links if cameras table has none
    if (empty($liveCameraLinks) && !empty($onboard)) {
        if (!empty($onboard['cameraLink1'])) {
            $liveCameraLinks[] = [
                'camera_name' => 'Camera 1',
                'web_link'    => $onboard['cameraLink1'],
                'url'         => $onboard['cameraLink1'],
            ];
        }
        if (!empty($onboard['cameraLink2'])) {
            $liveCameraLinks[] = [
                'camera_name' => 'Camera 2',
                'web_link'    => $onboard['cameraLink2'],
                'url'         => $onboard['cameraLink2'],
            ];
        }
    }

    // ---------------------------------------------------------
    // 5. Gallery Images with title and links
    // ---------------------------------------------------------
    $galleryList = [];
    if (!empty($project['gallery_images'])) {
        $rawGallery = json_decode($project['gallery_images'], true);
        if (is_array($rawGallery)) {
            foreach ($rawGallery as $gItem) {
                $gImg = $formatImg($gItem['image'] ?? '');
                if (!empty($gImg)) {
                    $galleryList[] = [
                        'title' => (string)($gItem['title'] ?? 'Gallery Image'),
                        'image' => $gImg,
                        'link'  => $gImg,
                    ];
                }
            }
        }
    }

    // ---------------------------------------------------------
    // 6. Nearby Locations & Nearby Map Images
    // ---------------------------------------------------------
    $nearbyLocationNames = [];
    $nearbyMapImages     = [];
    $nearbyDetailedList  = [];

    if (!empty($project['map_image'])) {
        $mapImgUrl = $formatImg($project['map_image']);
        if (!empty($mapImgUrl)) {
            $nearbyMapImages[] = $mapImgUrl;
        }
    }

    if (!empty($project['nearby_locations'])) {
        $rawNearby = json_decode($project['nearby_locations'], true);
        if (is_array($rawNearby)) {
            foreach ($rawNearby as $nItem) {
                $nName = trim($nItem['name'] ?? '');
                $nDist = trim($nItem['distance'] ?? '');
                $nImg  = $formatImg($nItem['image'] ?? '');

                if (!empty($nName)) {
                    $nearbyLocationNames[] = !empty($nDist) ? "{$nName} ({$nDist})" : $nName;
                }
                if (!empty($nImg)) {
                    $nearbyMapImages[] = $nImg;
                }

                $nearbyDetailedList[] = [
                    'name'      => $nName,
                    'distance'  => $nDist,
                    'map_image' => $nImg,
                    'image'     => $nImg,
                ];
            }
        }
    }

    // ---------------------------------------------------------
    // 7. Handover Date, Direct Project Fields & Formatting
    // ---------------------------------------------------------
    $handoverDate = !empty($project['handover']) 
        ? $project['handover'] 
        : (!empty($project['delivery']) ? $project['delivery'] : 'To be announced');

    $frontRoad = !empty($project['front_road']) ? trim($project['front_road']) : '';
    if (!empty($frontRoad) && !preg_match('/ft|feet|m/i', $frontRoad)) {
        $frontRoadFormatted = $frontRoad . ' ft';
    } else {
        $frontRoadFormatted = $frontRoad;
    }

    $plotSizeKatha = !empty($project['plot_size']) ? $project['plot_size'] . ' Katha' : 'N/A';
    $totalFloors   = parseTotalFloorsString($project['building_type'] ?? '');
    $parkingType   = !empty($project['car_parking']) ? 'Basement Parking' : 'Available';

    // Direct projects-table fields
    $projectStatus = !empty($project['project_status'])
        ? (string)$project['project_status']
        : (!empty($project['under_construction']) ? 'In Progress' : (string)($project['project_sale_status'] ?? ''));

    $projectThumbnail  = $formatImg($project['image'] ?? '');
    $projectCoverImage = $formatImg(
        !empty($project['image2']) ? $project['image2'] : (!empty($project['image3']) ? $project['image3'] : ($project['image'] ?? ''))
    );

    $addressParts = [];
    if (!empty($project['plot_no'])) {
        $addressParts[] = 'Plot ' . trim($project['plot_no']);
    }
    if (!empty($project['block_no'])) {
        $addressParts[] = 'Block ' . trim($project['block_no']);
    }
    if (!empty($project['project_map_location'])) {
        $addressParts[] = trim($project['project_map_location']);
    }
    if (!empty($project['location_name']) && !in_array(trim($project['location_name']), $addressParts, true)) {
        $addressParts[] = trim($project['location_name']);
    }
    $projectAddress = implode(', ', $addressParts);

    $constructionStartDate  = !empty($project['construction_start']) ? (string)$project['construction_start'] : '';
    $expectedCompletionDate = !empty($project['handover'])
        ? (string)$project['handover']
        : (!empty($project['delivery']) ? (string)$project['delivery'] : '');

    // Roof facilities from projects table flags + flat facilities mentioning roof/terrace
    $roofFacilities = [];
    if (!empty($project['rooftop_gardening'])) {
        addUniqueFacility($roofFacilities, 'Rooftop Gardening');
    }
    if (!empty($project['swimming_pool'])) {
        addUniqueFacility($roofFacilities, 'Rooftop Swimming Pool');
    }
    if (!empty($project['convention'])) {
        addUniqueFacility($roofFacilities, 'Community / Convention Hall');
    }
    if (!empty($unitDetails['facilities']) && is_array($unitDetails['facilities'])) {
        foreach ($unitDetails['facilities'] as $uf) {
            if (preg_match('/roof|terrace|sky/i', $uf)) {
                addUniqueFacility($roofFacilities, $uf);
            }
        }
    }

    // Building Amenities (merged & deduplicated from projects.amenities_details, projects flags, and user's flat.facilities)
    $amenitiesList = [];
    if (!empty($project['amenities_details'])) {
        $decodedAmenities = json_decode($project['amenities_details'], true);
        if (is_array($decodedAmenities)) {
            foreach ($decodedAmenities as $am) {
                if (is_array($am) && !empty($am['name'])) {
                    addUniqueFacility($amenitiesList, (string)$am['name']);
                } elseif (is_string($am) && trim($am) !== '') {
                    addUniqueFacility($amenitiesList, $am);
                }
            }
        } else {
            foreach (array_filter(array_map('trim', preg_split('/[\r\n,]+/', strip_tags($project['amenities_details'])))) as $amText) {
                addUniqueFacility($amenitiesList, $amText);
            }
        }
    }
    if (!empty($project['rooftop_gardening']))  addUniqueFacility($amenitiesList, 'Rooftop Gardening');
    if (!empty($project['swimming_pool']))      addUniqueFacility($amenitiesList, 'Swimming Pool');
    if (!empty($project['convention']))         addUniqueFacility($amenitiesList, 'Community / Convention Hall');
    if (!empty($project['electricity_backup'])) addUniqueFacility($amenitiesList, 'Standby Electricity Backup');
    if (!empty($project['car_parking']))        addUniqueFacility($amenitiesList, 'Car Parking');
    if (!empty($project['passenger_lift']))     addUniqueFacility($amenitiesList, 'Passenger Lift (' . (int)$project['passenger_lift'] . ')');
    if (!empty($project['cargo_lift']))         addUniqueFacility($amenitiesList, 'Cargo Lift (' . (int)$project['cargo_lift'] . ')');
    if (!empty($unitDetails['facilities']) && is_array($unitDetails['facilities'])) {
        foreach ($unitDetails['facilities'] as $uf) {
            addUniqueFacility($amenitiesList, $uf);
        }
    }

    // Location-level amenities from amenities table (universities, metro rail, masjid, etc.)
    $locationAmenities = [];
    if (!empty($project['location_id'])) {
        try {
            $amStmt = $pdo->prepare("SELECT id, name, image FROM amenities WHERE location_id = ? ORDER BY id ASC");
            $amStmt->execute([(int)$project['location_id']]);
            foreach ($amStmt->fetchAll() as $amRow) {
                $amImg = !empty($amRow['image'])
                    ? (str_starts_with($amRow['image'], 'http') ? $amRow['image'] : ($baseUrl . '/public/uploads/amenities/' . ltrim($amRow['image'], '/')))
                    : '';
                $locationAmenities[] = [
                    'id'    => (int)$amRow['id'],
                    'name'  => (string)$amRow['name'],
                    'image' => $amImg,
                ];
            }
        } catch (\PDOException $ex) {}
    }

    $googleMapLink = !empty($project['map_link']) ? trim((string)$project['map_link']) : '';

    // ---------------------------------------------------------
    // 8. Final Response Assembly
    // ---------------------------------------------------------
    $responsePayload = [
        // Project Overview
        'project_id'                             => (int)$project['id'],
        'user_id'                                => (int)$userId,
        'project_name'                           => (string)$project['name'],
        'project_status'                         => $projectStatus,
        'project_sale_status'                    => (string)($project['project_sale_status'] ?? ''),
        'project_thumbnail'                      => $projectThumbnail,
        'project_cover_image'                    => $projectCoverImage,
        'project_address'                        => $projectAddress,
        'location'                               => (string)$locationStr,
        'description'                            => (string)($project['description'] ?? ''),
        'short_description'                      => cleanDescriptionText($project['description'] ?? ''),

        // Construction Progress
        'total_progress_completion_parcentage'   => $totalProgressPct,
        'total_progress'                         => $totalProgressPct,
        'construction_progress_category_wise'    => $categoryWiseProgress,

        // Handover & Timeline
        'construction_start_date'                => $constructionStartDate,
        'expected_completion_date'               => $expectedCompletionDate,
        'handover_date'                          => (string)$handoverDate,

        // User Financial Ledger, Installments & Dues (strictly tied to user's booking/flat)
        'total_price'                            => $totalPrice,
        'total_price_formatted'                  => number_format($totalPrice, 2) . ' BDT',
        'discount_amount'                        => round($discountAmount, 2),
        'total_payable'                          => $totalPayable,
        'booking_money'                          => $bookingMoney,
        'booking_money_formatted'                => number_format($bookingMoney, 2) . ' BDT',
        'total_value'                            => $totalValue,
        'total_value_formatted'                  => number_format($totalValue, 2) . ' BDT',
        'total_paid'                             => $totalPaid,
        'total_paid_formatted'                   => number_format($totalPaid, 2) . ' BDT',
        'paid_amount_percentage_of_100'          => $paidAmountPercentage,
        'principal_due'                          => $principalDue,
        'principal_due_formatted'                => number_format($principalDue, 2) . ' BDT',
        'accrued_penalty'                        => $accruedPenalty,
        'accrued_penalty_formatted'              => number_format($accruedPenalty, 2) . ' BDT',
        'total_penalty_due'                      => $totalPenaltyDue,
        'remaining_due'                          => $remainingDue,
        'remaining_due_formatted'                => number_format($remainingDue, 2) . ' BDT',
        'service_fee_collected'                  => $serviceFeeCollected,
        'land_share_summary'                     => $landShareSummary,
        'development_charge_summary'             => $devChargeSummary,
        'total_installments'                     => $totalInstallments,
        'paid_installments'                      => $paidInstallments,
        'remaining_installments'                 => $remainingInstallments,
        'per_emi_amount'                         => $perEmiAmount,
        'previous_emi_due'                       => $previousEmiDue,
        'next_emi_number'                        => $nextEmiNumber,
        'next_installment_amount'                => $nextInstallmentAmount,
        'next_installment_amount_formatted'      => number_format($nextInstallmentAmount, 2) . ' BDT',
        'next_installment_details'               => $nextInstallmentDetails,
        'overdue_summary'                        => $overdueSummary,
        'next_payment_due'                       => $nextPaymentDue,
        'next_payment_due_formatted'             => number_format($nextPaymentDue, 2) . ' BDT',
        'next_payment_date'                      => (string)$nextPaymentDate,
        'last_payment_date'                      => $lastPaymentDate,

        // Live Cameras
        'live_camera_links'                      => $liveCameraLinks,

        // Project & Unit Specifications
        'land_area'                              => (string)$plotSizeKatha,
        'project_land_katha'                     => (string)$plotSizeKatha,
        'building_height'                        => (string)($project['building_type'] ?? ''),
        'total_apartments'                       => $totalApartments,
        'total_units'                            => $totalApartments,
        'sold_units'                             => $soldUnits,
        'available_units'                        => $availableUnits,
        'apartment_size'                         => $apartmentSize,
        'unit_details'                           => $unitDetails,
        'total_floors'                           => (string)$totalFloors,
        'parking_type'                           => (string)$parkingType,
        'roof_facilities'                        => $roofFacilities,
        'amenities'                              => $amenitiesList,
        'location_amenities'                     => $locationAmenities,
        'developer_name'                         => 'The Premium Homes Limited',
        'brochure_link'                          => (string)($project['brochure_link'] ?? ''),
        'building_type'                          => (string)($project['building_type'] ?? ''),
        'total_share'                            => (int)($project['total_share'] ?? 0),
        'unit_per_floor'                         => (int)($project['unit_per_floor'] ?? 0),
        'front_road'                             => (string)$frontRoadFormatted,
        'front_road_feet'                        => (string)$frontRoadFormatted,
        'passenger_lift_number'                  => (int)($project['passenger_lift'] ?? 0),

        // Gallery & Map Indications
        'google_map_link'                        => $googleMapLink,
        'galary_images_with_title_and_links'     => $galleryList,
        'gallery_images'                         => $galleryList,
        'nearby_map_images'                      => $nearbyMapImages,
        'near_by_locations_name'                 => $nearbyLocationNames,
        'nearby_locations'                       => $nearbyDetailedList,
        'nearby_locations_with_distance'         => $nearbyDetailedList,
    ];

    echo json_encode([
        'success' => true,
        'message' => 'Project progress details fetched successfully',
        'data'    => $responsePayload,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

} catch (\PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database Query Error: ' . $e->getMessage(),
        'data'    => null,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (\Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server Error: ' . $e->getMessage(),
        'data'    => null,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
