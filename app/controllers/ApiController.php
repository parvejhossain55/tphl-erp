<?php

class ApiController extends Controller
{
    protected $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    /**
     * GET /api/pending-approvals
     */
    public function pendingApprovals()
    {
        header('Content-Type: application/json');
        echo json_encode(AiDataService::getPendingApprovals($this->db));
        exit;
    }

    /**
     * GET /api/project-timeline-progress/(\d+)
     */
    public function projectTimelineProgress($projectId)
    {
        header('Content-Type: application/json');
        echo json_encode(AiDataService::getProjectTimelineAndProgress($this->db, (int)$projectId));
        exit;
    }

    /**
     * GET /api/site-engineer-performance
     */
    public function siteEngineerPerformance()
    {
        header('Content-Type: application/json');
        echo json_encode(AiDataService::getSiteEngineerPerformance($this->db));
        exit;
    }

    /**
     * GET /api/project-stock-levels/(\d+)
     */
    public function projectStockLevels($projectId)
    {
        header('Content-Type: application/json');
        echo json_encode(AiDataService::getProjectStockMaterials($this->db, (int)$projectId));
        exit;
    }

    /**
     * GET /api/sales-executive-performance
     */
    public function salesExecutivePerformance()
    {
        header('Content-Type: application/json');
        echo json_encode(AiDataService::getSalesExecutivePerformance($this->db));
        exit;
    }

    /**
     * GET /api/flat-inventory-summary
     * GET /api/flat-inventory-summary/(\d+)
     */
    public function flatInventorySummary($projectId = null)
    {
        header('Content-Type: application/json');
        $pid = $projectId !== null ? (int)$projectId : null;
        echo json_encode(AiDataService::getFlatSalesInventorySummary($this->db, $pid));
        exit;
    }

    /**
     * GET /api/financial-summary
     */
    public function financialSummary()
    {
        header('Content-Type: application/json');
        echo json_encode(AiDataService::getCompanyFinancialSummary($this->db));
        exit;
    }
    /**
     * GET /api/project-expenses
     * Accepts project_name via GET or POST parameters
     * Authenticates with x-api-key header
     */
    public function projectExpenses()
    {
        header('Content-Type: application/json');
        
        // 1. Authenticate with API Key
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $apiKey = $headers['x-api-key'] ?? $headers['X-Api-Key'] ?? $_SERVER['HTTP_X_API_KEY'] ?? null;
        
        global $config;
        $validKey = $config['premium_homes_api_key'] ?? 'tphl_erp_key_9f8e7d6c5b4a392817065';
        
        if ($apiKey !== $validKey) {
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "Unauthorized API Key"]);
            exit;
        }

        $projectId = isset($_REQUEST['project_id']) && is_numeric($_REQUEST['project_id']) ? (int)$_REQUEST['project_id'] : null;
        $projectName = $_REQUEST['project_name'] ?? null;
        
        if (!$projectId && !$projectName) {
            echo json_encode(["success" => false, "message" => "Missing project_name or project_id parameter"]);
            exit;
        }

        // Find Project
        if ($projectId) {
            $stmt = $this->db->prepare("SELECT id, name FROM projects WHERE id = ? LIMIT 1");
            $stmt->bind_param("i", $projectId);
        } else {
            $stmt = $this->db->prepare("SELECT id, name FROM projects WHERE name = ? LIMIT 1");
            $stmt->bind_param("s", $projectName);
        }
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();

        if (!$res) {
            echo json_encode(["success" => false, "message" => "Project not found"]);
            exit;
        }

        $projectId = (int)$res['id'];
        
        require_once __DIR__ . '/../ai/AiDataService.php';
        $expenseDetails = AiDataService::getProjectExpenseDetails($this->db, $projectId);
        
        $expenseDetails['project_id'] = $projectId;
        $expenseDetails['project_name'] = $res['name'];

        echo json_encode(["success" => true, "data" => $expenseDetails], JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * Check if two client names represent the same person
     */
    private function isSameClientName($name1, $name2)
    {
        if (empty($name1) || empty($name2)) return false;
        
        // Clean strings: remove parentheses content like (TPSS-2,4L), lowercase, alphanumeric only
        $c1 = strtolower(trim(preg_replace('/\s*\([^)]*\)/', '', $name1)));
        $c2 = strtolower(trim(preg_replace('/\s*\([^)]*\)/', '', $name2)));
        
        // Remove common honorifics/prefixes
        $c1 = preg_replace('/^(md\.?|dr\.?|engr\.?|mr\.?|mrs\.?|ms\.?)\s+/i', '', $c1);
        $c2 = preg_replace('/^(md\.?|dr\.?|engr\.?|mr\.?|mrs\.?|ms\.?)\s+/i', '', $c2);
        
        $c1 = preg_replace('/[^a-z0-9]/', '', $c1);
        $c2 = preg_replace('/[^a-z0-9]/', '', $c2);
        
        if (empty($c1) || empty($c2)) return false;
        if ($c1 === $c2) return true;
        
        if (strlen($c1) >= 6 && strlen($c2) >= 6) {
            if (strpos($c1, $c2) !== false || strpos($c2, $c1) !== false) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * GET /api/client-payment-info
     * Accepts phone, project_name, flat_name via GET or POST parameters
     * Authenticates with x-api-key header
     */
    public function clientPaymentInfo()
    {
        header('Content-Type: application/json');
        
        // 1. Authenticate with API Key
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $apiKey = $headers['x-api-key'] ?? $headers['X-Api-Key'] ?? $_SERVER['HTTP_X_API_KEY'] ?? null;
        
        global $config;
        $validKey = $config['premium_homes_api_key'] ?? 'tphl_erp_key_9f8e7d6c5b4a392817065';
        
        if ($apiKey !== $validKey) {
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "Unauthorized API Key"]);
            exit;
        }

        $userId = (int)($_REQUEST['user_id'] ?? $_REQUEST['lead_id'] ?? $_REQUEST['id'] ?? 0);
        $phone = $_REQUEST['phone'] ?? null;
        $projectName = $_REQUEST['project_name'] ?? null;
        $flatName = $_REQUEST['flat_name'] ?? null;

        $bookingsToProcess = [];
        $processedBookingIds = [];
        $matchingLeadIds = [];
        $leadRows = [];
        $erpClient = null;

        // A0. Match by user_id or lead_id
        if ($userId > 0) {
            $res = $this->db->query("SELECT * FROM leads WHERE id = {$userId} LIMIT 1");
            if ($res && $res->num_rows > 0) {
                $row = $res->fetch_assoc();
                $matchingLeadIds[] = (int)$row['id'];
                $leadRows[] = $row;
                $erpClient = $row;
            } else {
                // Check if user_id was an onboard_clients record ID
                $ocRes = $this->db->query("SELECT * FROM onboard_clients WHERE id = {$userId} OR lead_id = {$userId} LIMIT 1");
                if ($ocRes && $ocRes->num_rows > 0) {
                    $oc = $ocRes->fetch_assoc();
                    $targetLeadId = (int)($oc['lead_id'] ?: 0);
                    if ($targetLeadId > 0) {
                        $res = $this->db->query("SELECT * FROM leads WHERE id = {$targetLeadId} LIMIT 1");
                        if ($res && $res->num_rows > 0) {
                            $row = $res->fetch_assoc();
                            $matchingLeadIds[] = (int)$row['id'];
                            $leadRows[] = $row;
                            $erpClient = $row;
                        }
                    }
                }
            }
        }

        // A1. Match by project/flat first if provided and erpClient not yet found
        if (!$erpClient && $projectName && $flatName) {
            $cleanProject = $this->db->real_escape_string($projectName);
            $pRes = $this->db->query("SELECT * FROM projects WHERE name LIKE '%$cleanProject%' LIMIT 1");
            if ($pRes && $pRes->num_rows > 0) {
                $erpProj = $pRes->fetch_assoc();
                $cleanPropFlatNo = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $flatName));
                $fRes = $this->db->query("SELECT * FROM flats WHERE project_id = " . (int)$erpProj['id']);
                if ($fRes) {
                    while ($f = $fRes->fetch_assoc()) {
                        $cleanErpFlatNo = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $f['flat_name']));
                        if ($cleanErpFlatNo === $cleanPropFlatNo) {
                            $bRes = $this->db->query("SELECT * FROM lead_bookings WHERE project_id = " . (int)$erpProj['id'] . " AND flat_id = " . (int)$f['id'] . " AND booking_status NOT IN ('cancelled', 'refunded') AND (landshare_status IS NULL OR landshare_status != 'cancelled') AND deleted_at IS NULL ORDER BY id DESC LIMIT 1");
                            if ($bRes && $bRes->num_rows > 0) {
                                $fb = $bRes->fetch_assoc();
                                $cRes = $this->db->query("SELECT * FROM leads WHERE id = " . (int)$fb['lead_id'] . " LIMIT 1");
                                if ($cRes && $cRes->num_rows > 0) {
                                    $erpClient = $cRes->fetch_assoc();
                                    $matchingLeadIds[] = (int)$erpClient['id'];
                                    $leadRows[] = $erpClient;
                                }
                            }
                            break;
                        }
                    }
                }
            }
        }

        // A2. Match by phone (only group leads that belong to the SAME client)
        if ($phone) {
            $cleanDigits = preg_replace('/[^0-9]/', '', $phone);
            $searchSuffix = strlen($cleanDigits) >= 8 ? substr($cleanDigits, -8) : $cleanDigits;
            $searchEscaped = $this->db->real_escape_string($searchSuffix);
            
            $res = $this->db->query("SELECT * FROM leads WHERE phone LIKE '%$searchEscaped%' OR phone_number LIKE '%$searchEscaped%' ORDER BY id DESC");
            if ($res && $res->num_rows > 0) {
                while ($row = $res->fetch_assoc()) {
                    if ($erpClient) {
                        // Only add if name matches erpClient
                        if ($this->isSameClientName($row['full_name'], $erpClient['full_name'])) {
                            if (!in_array((int)$row['id'], $matchingLeadIds)) {
                                $matchingLeadIds[] = (int)$row['id'];
                                $leadRows[] = $row;
                            }
                        }
                    } else {
                        if (!in_array((int)$row['id'], $matchingLeadIds)) {
                            $matchingLeadIds[] = (int)$row['id'];
                            $leadRows[] = $row;
                        }
                    }
                }
            }
        }

        // Prioritize lead that actually has active bookings
        if (!$erpClient && !empty($matchingLeadIds)) {
            $idsStr = implode(',', $matchingLeadIds);
            $bLeadRes = $this->db->query("SELECT lead_id FROM lead_bookings WHERE lead_id IN ($idsStr) AND booking_status NOT IN ('cancelled', 'refunded') AND (landshare_status IS NULL OR landshare_status != 'cancelled') AND deleted_at IS NULL ORDER BY id DESC LIMIT 1");
            if ($bLeadRes && $bLeadRes->num_rows > 0) {
                $bestLeadId = (int)$bLeadRes->fetch_assoc()['lead_id'];
                foreach ($leadRows as $lr) {
                    if ((int)$lr['id'] === $bestLeadId) {
                        $erpClient = $lr;
                        break;
                    }
                }
            }
            if (!$erpClient && !empty($leadRows)) {
                $erpClient = $leadRows[0];
            }
        }

        // CRITICAL: Ensure matchingLeadIds only contains leads belonging to the same client name
        if ($erpClient && !empty($matchingLeadIds)) {
            $filteredIds = [];
            $filteredRows = [];
            foreach ($leadRows as $lr) {
                if ($this->isSameClientName($lr['full_name'], $erpClient['full_name'])) {
                    $filteredIds[] = (int)$lr['id'];
                    $filteredRows[] = $lr;
                }
            }
            $matchingLeadIds = $filteredIds;
            $leadRows = $filteredRows;
        }

        // Fetch active bookings for matching leads
        if (!empty($matchingLeadIds)) {
            $idsStr = implode(',', $matchingLeadIds);
            $bRes = $this->db->query("SELECT * FROM lead_bookings WHERE lead_id IN ($idsStr) AND booking_status NOT IN ('cancelled', 'refunded') AND (landshare_status IS NULL OR landshare_status != 'cancelled') AND deleted_at IS NULL");
            if ($bRes) {
                while ($b = $bRes->fetch_assoc()) {
                    if (!in_array($b['id'], $processedBookingIds)) {
                        $bookingsToProcess[] = $b;
                        $processedBookingIds[] = $b['id'];
                    }
                }
            }
        }

        // B. Match by project/flat
        if ($projectName && $flatName) {
            $cleanProject = $this->db->real_escape_string($projectName);
            $res = $this->db->query("SELECT * FROM projects WHERE name LIKE '%$cleanProject%' LIMIT 1");
            if ($res && $res->num_rows > 0) {
                $erpProject = $res->fetch_assoc();
                
                $cleanPropFlatNo = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $flatName));
                
                $fRes = $this->db->query("SELECT * FROM flats WHERE project_id = " . (int)$erpProject['id']);
                $matchedFlat = null;
                if ($fRes) {
                    while ($f = $fRes->fetch_assoc()) {
                        $cleanErpFlatNo = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $f['flat_name']));
                        if ($cleanErpFlatNo === $cleanPropFlatNo) {
                            $matchedFlat = $f;
                            break;
                        }
                    }
                }
                
                if ($matchedFlat) {
                    $leadClause = "";
                    if (!empty($matchingLeadIds)) {
                        $leadClause = " AND lead_id IN (" . implode(',', $matchingLeadIds) . ")";
                    } elseif ($erpClient) {
                        $leadClause = " AND lead_id = " . (int)$erpClient['id'];
                    }

                    $bRes = $this->db->query("SELECT * FROM lead_bookings WHERE project_id = " . (int)$erpProject['id'] . " AND flat_id = " . (int)$matchedFlat['id'] . " $leadClause AND booking_status NOT IN ('cancelled', 'refunded') AND (landshare_status IS NULL OR landshare_status != 'cancelled') AND deleted_at IS NULL ORDER BY id DESC LIMIT 1");
                    if ($bRes && $bRes->num_rows > 0) {
                        $booking = $bRes->fetch_assoc();
                        if (!in_array($booking['id'], $processedBookingIds)) {
                            $bookingsToProcess[] = $booking;
                            $processedBookingIds[] = $booking['id'];
                            
                            if (!$erpClient) {
                                $cRes = $this->db->query("SELECT * FROM leads WHERE id = " . (int)$booking['lead_id']);
                                if ($cRes && $cRes->num_rows > 0) {
                                    $erpClient = $cRes->fetch_assoc();
                                }
                            }

                            // Fetch ALL OTHER bookings for this client so multiple flats show up!
                            if ($erpClient) {
                                $leadIn = !empty($matchingLeadIds) ? implode(',', $matchingLeadIds) : (int)$erpClient['id'];
                                $allBRes = $this->db->query("SELECT * FROM lead_bookings WHERE lead_id IN ($leadIn) AND booking_status NOT IN ('cancelled', 'refunded') AND (landshare_status IS NULL OR landshare_status != 'cancelled') AND deleted_at IS NULL");
                                if ($allBRes) {
                                    while ($ab = $allBRes->fetch_assoc()) {
                                        if (!in_array($ab['id'], $processedBookingIds)) {
                                            $bookingsToProcess[] = $ab;
                                            $processedBookingIds[] = $ab['id'];
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        $responseData = [
            "client_info" => [],
            "bookings" => []
        ];

        if ($erpClient) {
            $responseData['client_info'] = [
                'lead_id' => $erpClient['id'],
                'client_name' => $erpClient['full_name'],
                'phone' => $erpClient['phone'] ?: $erpClient['phone_number'],
                'email' => $erpClient['email'] ?: '',
                'company' => $erpClient['company'] ?: '',
                'designation' => $erpClient['designation'] ?: ''
            ];
        } else {
            echo json_encode(["success" => false, "message" => "User not found in ERP Database!"]);
            exit;
        }

        $finalDataArray = [];
        if (empty($bookingsToProcess) && $erpClient) {
            $finalDataArray[] = [
                "client_info" => $responseData['client_info'],
                "bookings" => []
            ];
        }

        foreach ($bookingsToProcess as $booking) {
            $projectId = (int)$booking['project_id'];
            $flatId = (int)$booking['flat_id'];
            $bookingId = (int)$booking['id'];

            $project = null;
            if ($projectId) {
                $pRes = $this->db->query("SELECT * FROM projects WHERE id = $projectId");
                if ($pRes && $pRes->num_rows > 0) $project = $pRes->fetch_assoc();
            }

            $flat = null;
            if ($flatId) {
                $fRes = $this->db->query("SELECT * FROM flats WHERE id = $flatId");
                if ($fRes && $fRes->num_rows > 0) $flat = $fRes->fetch_assoc();
            }

            $agentName = "System";
            $aRes = $this->db->query("SELECT created_by FROM lead_payments WHERE booking_id = $bookingId AND is_trashed = 0 AND payment_type = 'booking_money' LIMIT 1");
            if ($aRes && $aRes->num_rows > 0) {
                $agentPayment = $aRes->fetch_assoc();
                if (!empty($agentPayment['created_by'])) {
                    $uRes = $this->db->query("SELECT full_name FROM users WHERE id = " . (int)$agentPayment['created_by']);
                    if ($uRes && $uRes->num_rows > 0) {
                        $userRow = $uRes->fetch_assoc();
                        $agentName = $userRow['full_name'];
                    }
                }
            }

            // Updated Price Logic: Use Flats table price
            $flatPrice = $flat ? (float)$flat['price_value'] : 0;
            if ($flatPrice <= 0) {
                $flatPrice = (float)$booking['agreement_value'];
            }
            
            $discountAmount = (float)$booking['discount_amount'];
            $totalPayable = $flatPrice - $discountAmount;

            $totalPaid = 0;
            $bookingMoneyPaid = 0;
            $registrationPaid = 0;
            $mutationCostPaid = 0;
            $devChargePaid = 0;
            $emiPaid = 0;
            $unverifiedEmiPaid = 0; 
            $totalDueEmi = 0;
            $totalServiceFee = 0;
            $additionalLandSharePaid = 0;
            $bulkEmiDiscount = 0;
            $penaltyCharged = 0;
            $penaltyPaid = 0;
            $penaltyWaived = 0;

            // Arrays for breakdowns
            $landShareHistory = [];
            $devChargeHistory = [];

            // Query updated to order by date for correct history timeline
            $pRes = $this->db->query("SELECT * FROM lead_payments WHERE booking_id = $bookingId AND is_trashed = 0 AND payment_status IN ('paid', 'partially_paid', 'pending') AND (verification_status != 'rejected' OR verification_status IS NULL) ORDER BY payment_date ASC, id ASC");
            if ($pRes) {
                while ($p = $pRes->fetch_assoc()) {
                    $amt = (float)$p['amount'];
                    $ptype = $p['payment_type'];
                    $vStatus = $p['verification_status'];

                    // Capture Land Share and Registration History
                    if (in_array($ptype, ['booking_money', 'registration', 'mutation_cost', 'land_share'])) {
                        $landShareHistory[] = [
                            "payment_id" => $p['id'],
                            "payment_type" => $ptype,
                            "amount_paid" => $amt,
                            "payment_date" => $p['payment_date'] ?: 'N/A',
                            "verification_status" => $vStatus
                        ];
                    }

                    // Capture Development Charge History
                    if ($ptype === 'development_charge') {
                        $devChargeHistory[] = [
                            "payment_id" => $p['id'],
                            "payment_type" => $ptype,
                            "amount_paid" => $amt,
                            "payment_date" => $p['payment_date'] ?: 'N/A',
                            "verification_status" => $vStatus
                        ];
                    }

                    $isEmiDiscount = (!empty($p['is_emi_discount']) && (int)$p['is_emi_discount'] === 1);
                    $payStatus = strtolower($p['payment_status'] ?? '');

                    // Skip rejected, cancelled, failed, refunded, or trashed payments
                    if ($vStatus === 'rejected' || in_array($payStatus, ['cancelled', 'failed', 'refunded'], true) || !empty($p['is_trashed'])) {
                        continue;
                    }

                    if ($isEmiDiscount) {
                        $bulkEmiDiscount += $amt;
                    } else {
                        // Verified and unverified (pending) payments both contribute to totalPaid
                        $totalPaid += $amt;

                        if ($ptype === 'booking_money') $bookingMoneyPaid += $amt;
                        else if ($ptype === 'registration') $registrationPaid += $amt;
                        else if ($ptype === 'mutation_cost') $mutationCostPaid += $amt;
                        else if ($ptype === 'development_charge') $devChargePaid += $amt;
                        else if (in_array($ptype, ['emi', 'emi_due_settlement'])) {
                            $emiPaid += $amt;
                            $totalServiceFee += (float)$p['service_fee'];

                            if ($vStatus !== 'verified') {
                                $unverifiedEmiPaid += $amt;
                            }
                        }
                        else if ($ptype === 'land_share') $additionalLandSharePaid += $amt;
                    }

                    $totalDueEmi += (float)$p['due_emi_amount'];
                    $bulkEmiDiscount += (float)$p['bulk_emi_discount'];
                    $penaltyCharged += (float)$p['penalty_amount'];
                    $penaltyPaid += (float)$p['penalty_paid'];
                    $penaltyWaived += (float)$p['penalty_waived'];
                }
            }

            $totalDue = max(0, $totalPayable - $totalPaid - $bulkEmiDiscount);

            $landShareTarget = $flat ? (float)$flat['land_share_value'] : 0;
            $devChargeTarget = $flat ? (float)$flat['development_charges'] : 0;
            $totalLandSharePaid = $bookingMoneyPaid + $registrationPaid + $mutationCostPaid + $additionalLandSharePaid;

            $constructionFee = max(0, $flatPrice - ($landShareTarget + $devChargeTarget));

            $emiStatsRes = $this->db->query("SELECT total_emi_no FROM lead_payments WHERE booking_id = $bookingId AND is_trashed = 0 AND total_emi_no IS NOT NULL LIMIT 1");
            $totalEmiCount = 0;
            if ($emiStatsRes && $emiStatsRes->num_rows > 0) {
                $emiStats = $emiStatsRes->fetch_assoc();
                $totalEmiCount = (int)$emiStats['total_emi_no'];
            }
            $perEmiAmount = ($totalEmiCount > 0) ? round($constructionFee / $totalEmiCount) : 0;

            $completedEmiRes = $this->db->query("SELECT COUNT(*) as cnt FROM emi_schedules es JOIN lead_payments lp ON es.lead_payment_id = lp.id WHERE lp.booking_id = $bookingId AND lp.is_trashed = 0 AND lp.verification_status = 'verified'");
            $completedEmiCount = 0;
            if ($completedEmiRes && $completedEmiRes->num_rows > 0) {
                $completedEmiCount = (int)$completedEmiRes->fetch_assoc()['cnt'];
            }

            $unverifiedEmiRes = $this->db->query("SELECT COUNT(*) as cnt FROM emi_schedules es JOIN lead_payments lp ON es.lead_payment_id = lp.id WHERE lp.booking_id = $bookingId AND lp.is_trashed = 0 AND lp.verification_status = 'pending'");
            $unverifiedEmiCount = 0;
            if ($unverifiedEmiRes && $unverifiedEmiRes->num_rows > 0) {
                $unverifiedEmiCount = (int)$unverifiedEmiRes->fetch_assoc()['cnt'];
            }
            
            // EMI History Breakdown Query
            $emiHistory = [];
            $emiQuery = $this->db->query("
                SELECT lp.id, lp.amount, lp.payment_date, lp.payment_type, lp.verification_status, lp.is_emi_discount, 
                       es.emi_no, es.due_date, es.emi_amount as target_amount
                FROM lead_payments lp 
                LEFT JOIN emi_schedules es ON lp.id = es.lead_payment_id 
                WHERE lp.booking_id = $bookingId 
                  AND lp.is_trashed = 0
                  AND lp.payment_type IN ('emi', 'emi_due_settlement')
                  AND lp.payment_status IN ('paid', 'partially_paid', 'pending') AND (lp.verification_status != 'rejected' OR lp.verification_status IS NULL)
                ORDER BY lp.payment_date ASC, lp.id ASC
            ");
            
            if ($emiQuery) {
                while ($row = $emiQuery->fetch_assoc()) {
                    $paid = (float)$row['amount'];
                    $target = (float)$row['target_amount'];
                    
                    if ($row['emi_no'] && $target <= 0) {
                        $target = $perEmiAmount;
                    }
                    
                    $due_for_this_emi = 0;
                    if ($row['emi_no']) {
                        $due_for_this_emi = max(0, $target - $paid);
                    }

                    $emiHistory[] = [
                        "payment_id" => $row['id'],
                        "payment_type" => $row['payment_type'], 
                        "target_amount" => $row['emi_no'] ? $target : 0, 
                        "amount_paid" => $paid, 
                        "due_amount" => $due_for_this_emi, 
                        "payment_date" => $row['payment_date'] ?: 'N/A',
                        "emi_number" => $row['emi_no'] ? (int)$row['emi_no'] : null,
                        "due_date" => $row['due_date'] ?: 'N/A',
                        "verification_status" => $row['verification_status'],
                        "is_discount" => (!empty($row['is_emi_discount']) && (int)$row['is_emi_discount'] === 1)
                    ];
                }
            }

            // Check if discount entries already exist in history
            $hasDiscountInHistory = false;
            foreach ($emiHistory as $eh) {
                if (!empty($eh['is_discount'])) {
                    $hasDiscountInHistory = true;
                    break;
                }
            }

            // If discount exists (bulk_emi_discount) but not broken down into payment rows
            if (!$hasDiscountInHistory && $bulkEmiDiscount > 0) {
                $remDiscount = $bulkEmiDiscount;

                // A. Settle outstanding due_amount on prior EMIs
                foreach ($emiHistory as &$ehItem) {
                    if ($remDiscount <= 0) break;
                    if (!empty($ehItem['due_amount']) && (float)$ehItem['due_amount'] > 0) {
                        $settleAmt = min($remDiscount, (float)$ehItem['due_amount']);
                        $ehItem['due_amount'] = max(0, (float)$ehItem['due_amount'] - $settleAmt);
                        $remDiscount -= $settleAmt;
                        $totalDueEmi = max(0, $totalDueEmi - $settleAmt);

                        $emiHistory[] = [
                            "payment_id" => "disc_settle_" . $ehItem['payment_id'],
                            "payment_type" => "emi_due_settlement",
                            "target_amount" => 0,
                            "amount_paid" => $settleAmt,
                            "due_amount" => 0,
                            "payment_date" => $ehItem['payment_date'],
                            "emi_number" => $ehItem['emi_number'],
                            "due_date" => $ehItem['due_date'],
                            "verification_status" => "verified",
                            "is_discount" => true
                        ];
                    }
                }
                unset($ehItem);

                // B. Sequentially apply remaining discount to subsequent EMIs
                while ($remDiscount > 0 && $perEmiAmount > 0) {
                    $nextEmi = $completedEmiCount + 1;
                    if ($remDiscount >= $perEmiAmount) {
                        $paidThis = $perEmiAmount;
                        $dueThis = 0;
                        $remDiscount -= $perEmiAmount;
                        $completedEmiCount++;
                    } else {
                        $paidThis = $remDiscount;
                        $dueThis = $perEmiAmount - $paidThis;
                        $totalDueEmi += $dueThis;
                        $remDiscount = 0;
                        $completedEmiCount++;
                    }

                    $emiHistory[] = [
                        "payment_id" => "disc_emi_" . $nextEmi,
                        "payment_type" => "emi",
                        "target_amount" => $perEmiAmount,
                        "amount_paid" => $paidThis,
                        "due_amount" => $dueThis,
                        "payment_date" => date('Y-m-d'),
                        "emi_number" => $nextEmi,
                        "due_date" => "N/A",
                        "verification_status" => "verified",
                        "is_discount" => true
                    ];
                }
            }

            $bookingBlock = [
                "booking_id" => $bookingId,
                "agent_info" => ["agent_name" => $agentName],
                "project_info" => [
                    "project_id" => $project ? $project['id'] : null,
                    "project_name" => $project ? $project['name'] : 'N/A',
                    "flat_id" => $flat ? $flat['id'] : null,
                    "flat_name" => $flat ? $flat['flat_name'] : 'N/A',
                    "floor_no" => $flat ? $flat['floor_no'] : 'N/A',
                    "sqft" => $flat && !empty($flat['sqft']) ? (float)$flat['sqft'] : 0,
                    
                    // আপডেট করা কলামগুলো (total_share এখন project থেকে নিবে)
                    "building_type" => $project ? ($project['building_type'] ?? 'N/A') : 'N/A',
                    "unit_per_floor" => $project ? ($project['unit_per_floor'] ?? 'N/A') : 'N/A',
                    "total_share" => $project ? ($project['total_share'] ?? 'N/A') : 'N/A'
                ],


                "payment_info" => [
                    "total_price" => $flatPrice,
                    "flat_price" => $flatPrice,
                    "total_payable" => $totalPayable,
                    "discount_amount" => $discountAmount,
                    "total_paid" => $totalPaid,
                    "total_due" => $totalDue,
                    "approved_emi_discount" => $bulkEmiDiscount,
                    "total_emi_discount_amount" => $bulkEmiDiscount,
                    "land_share_info" => [
                        "total_land_share_amount" => $landShareTarget,
                        "booking_money_paid" => $bookingMoneyPaid,
                        "registration_money_paid" => $registrationPaid,
                        "mutation_cost_paid" => $mutationCostPaid,
                        "additional_land_share_paid" => $additionalLandSharePaid,
                        "total_land_share_paid" => $totalLandSharePaid,
                        "land_share_due" => max(0, $landShareTarget - $totalLandSharePaid),
                        // Land Share Breakdown
                        "land_share_history" => $landShareHistory
                    ],
                    "development_charge_info" => [
                        "total_development_charge_target" => $devChargeTarget,
                        "development_charge_paid" => $devChargePaid,
                        "development_charge_due" => max(0, $devChargeTarget - $devChargePaid),
                        // Development Charge Breakdown
                        "development_charge_history" => $devChargeHistory
                    ],
                    "emi_info" => [
                        "number_of_emis_paid" => ($completedEmiCount + $unverifiedEmiCount),
                        "per_emi_amount" => $perEmiAmount,
                        "current_running_emi_number" => ($completedEmiCount + $unverifiedEmiCount) + 1,
                        "total_emi_amount_paid" => $emiPaid,

                        "total_verified_emi_count" => $completedEmiCount,
                        "total_unverified_emi_count" => $unverifiedEmiCount,
                        "verified_emi_amount_paid" => ($emiPaid - $unverifiedEmiPaid),
                        "unverified_emi_amount_paid" => $unverifiedEmiPaid,
                        "due_emi_amount" => $totalDueEmi,
                        "approved_emi_discount" => $bulkEmiDiscount,
                        "total_emi_discount_amount" => $bulkEmiDiscount,
                        "remaining_construction_fee" => max(0, $constructionFee - $emiPaid - $bulkEmiDiscount),
                        "total_service_fee_paid" => $totalServiceFee,
                        
                        "penalty_info" => [
                            "total_penalty_charged" => $penaltyCharged,
                            "total_penalty_paid" => $penaltyPaid,
                            "total_penalty_waived" => $penaltyWaived,
                            "has_unpaid_penalty" => ($penaltyCharged > ($penaltyPaid + $penaltyWaived))
                        ],
                        
                        "emi_history" => $emiHistory
                    ]
                ]
            ];  

            $finalDataArray[] = [
                "client_info" => $responseData['client_info'],
                "bookings" => [$bookingBlock]
            ];
        }

        echo json_encode([
            "success" => true,
            "message" => count($finalDataArray) > 0 && !empty($finalDataArray[0]['bookings']) ? "Dynamic payment data loaded." : "Static user data loaded.",
            "data" => $finalDataArray
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }


    /**
     * POST /api/client-authenticate
     * Authenticates client from onboard_clients and returns full profile + savedProperties
     */
    public function clientAuthenticate()
    {
        header('Content-Type: application/json');

        // 1. Authenticate API Key
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $apiKey = $headers['x-api-key'] ?? $headers['X-Api-Key'] ?? $_SERVER['HTTP_X_API_KEY'] ?? null;
        
        global $config;
        $validKey = $config['premium_homes_api_key'] ?? 'tphl_erp_key_9f8e7d6c5b4a392817065';
        if ($apiKey !== $validKey) {
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "Unauthorized API Key"]);
            exit;
        }

        $rawInput = file_get_contents('php://input');
        $inputData = json_decode($rawInput, true) ?: [];
        $email = trim($_POST['email'] ?? $inputData['email'] ?? $_REQUEST['email'] ?? '');
        $password = trim($_POST['password'] ?? $inputData['password'] ?? $_REQUEST['password'] ?? '');

        if (empty($email) || empty($password)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Email and password are required!"]);
            exit;
        }

        $cleanEmail = strtolower($email);
        $escapedEmail = $this->db->real_escape_string($cleanEmail);

        $query = "SELECT * FROM onboard_clients
                  WHERE LOWER(login_email) = '$escapedEmail' OR LOWER(email) = '$escapedEmail'
                  ORDER BY (LOWER(login_email) = '$escapedEmail') DESC, updated_at DESC, id DESC";
        $res = $this->db->query($query);
        if (!$res || $res->num_rows === 0) {
            http_response_code(404);
            echo json_encode(["success" => false, "message" => "Client not found in ERP."]);
            exit;
        }

        $onboard = null;
        $isPasswordValid = false;
        while ($candidate = $res->fetch_assoc()) {
            $candPass = $candidate['password'] ?? '';
            if (($candPass !== '' && password_verify($password, $candPass)) || $candPass === $password) {
                $onboard = $candidate;
                $isPasswordValid = true;
                break;
            }
        }

        if (!$isPasswordValid || !$onboard) {
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "Invalid credentials!"]);
            exit;
        }

        $leadId = (int)$onboard['lead_id'];
        if (!$leadId && !empty($onboard['lead_booking_id'])) {
            $bRes = $this->db->query("SELECT lead_id FROM lead_bookings WHERE id = " . (int)$onboard['lead_booking_id'] . " LIMIT 1");
            if ($bRes && $bRes->num_rows > 0) {
                $bRow = $bRes->fetch_assoc();
                $leadId = (int)$bRow['lead_id'];
            }
        }

        $clientData = $this->buildClientData($leadId, $onboard);

        echo json_encode([
            "success" => true,
            "message" => "Authentication successful.",
            "client"  => $clientData
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * GET /api/client-details
     * Returns full profile + savedProperties for identifier (lead_id, email, phone)
     */
    public function clientDetails()
    {
        header('Content-Type: application/json');

        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $apiKey = $headers['x-api-key'] ?? $headers['X-Api-Key'] ?? $_SERVER['HTTP_X_API_KEY'] ?? null;
        
        global $config;
        $validKey = $config['premium_homes_api_key'] ?? 'tphl_erp_key_9f8e7d6c5b4a392817065';
        if ($apiKey !== $validKey) {
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "Unauthorized API Key"]);
            exit;
        }

        $identifier = trim($_GET['identifier'] ?? $_REQUEST['identifier'] ?? '');
        if (empty($identifier)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Identifier required!"]);
            exit;
        }

        $cleanId = is_numeric($identifier) ? (int)$identifier : null;
        $escaped = $this->db->real_escape_string($identifier);

        $onboard = null;
        $q = "SELECT * FROM onboard_clients WHERE LOWER(login_email) = LOWER('$escaped') OR LOWER(email) = LOWER('$escaped')";
        if ($cleanId) {
            $q .= " OR lead_id = $cleanId OR id = $cleanId";
        }
        $q .= " ORDER BY (LOWER(login_email) = LOWER('$escaped')) DESC, updated_at DESC, id DESC LIMIT 1";

        $res = $this->db->query($q);
        if ($res && $res->num_rows > 0) {
            $onboard = $res->fetch_assoc();
        }

        $leadId = $onboard ? (int)$onboard['lead_id'] : ($cleanId ?: 0);
        if (!$leadId && !$onboard) {
            $lRes = $this->db->query("SELECT * FROM leads WHERE email = '$escaped' OR phone LIKE '%$escaped%' OR phone_number LIKE '%$escaped%' LIMIT 1");
            if ($lRes && $lRes->num_rows > 0) {
                $lead = $lRes->fetch_assoc();
                $leadId = (int)$lead['id'];
            }
        }

        if (!$leadId && !$onboard) {
            http_response_code(404);
            echo json_encode(["success" => false, "message" => "Client not found."]);
            exit;
        }

        $clientData = $this->buildClientData($leadId, $onboard);
        echo json_encode([
            "success" => true,
            "client"  => $clientData
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    private function buildClientData($leadId, $onboard = null)
    {
        $lead = null;
        if ($leadId) {
            $lRes = $this->db->query("SELECT * FROM leads WHERE id = " . (int)$leadId . " LIMIT 1");
            if ($lRes && $lRes->num_rows > 0) {
                $lead = $lRes->fetch_assoc();
            }
        }

        $name = $lead ? $lead['full_name'] : ($onboard['login_email'] ?? $onboard['email'] ?? 'Client');
        $phone = $lead ? ($lead['phone'] ?: ($lead['phone_number'] ?? '')) : '';
        $email = $onboard ? ($onboard['login_email'] ?: $onboard['email']) : ($lead['email'] ?? '');

        // Fetch bookings for this lead (by lead_booking_id, lead_id, or phone match)
        $bookings = [];
        $bookingIds = [];

        // 1. Explicit booking assigned to this onboard client takes highest priority
        if (!empty($onboard['lead_booking_id'])) {
            $bRes = $this->db->query("SELECT * FROM lead_bookings WHERE id = " . (int)$onboard['lead_booking_id'] . " AND booking_status != 'cancelled' LIMIT 1");
            if ($bRes && $bRes->num_rows > 0) {
                $b = $bRes->fetch_assoc();
                $bookings[] = $b;
                $bookingIds[] = $b['id'];
            }
        }

        // 2. Fetch bookings for this lead_id (if not already set by explicit lead_booking_id)
        if (empty($bookings) && $leadId) {
            $bRes = $this->db->query("SELECT * FROM lead_bookings WHERE lead_id = " . (int)$leadId . " AND booking_status != 'cancelled' ORDER BY (booking_status = 'completed') DESC, id DESC");
            if ($bRes) {
                while ($b = $bRes->fetch_assoc()) {
                    if (!in_array($b['id'], $bookingIds)) {
                        $bookings[] = $b;
                        $bookingIds[] = $b['id'];
                    }
                }
            }
        }

        // 3. Fallback or cross-lead check: If bookings are empty OR only contain unpaid/draft bookings while a completed/paid booking exists under the same client phone
        $hasPaidOrCompletedBooking = false;
        foreach ($bookings as $bk) {
            if (($bk['booking_status'] ?? '') === 'completed' || strtolower($bk['payment_status'] ?? '') === 'paid') {
                $hasPaidOrCompletedBooking = true;
                break;
            }
        }

        if ((empty($bookings) || !$hasPaidOrCompletedBooking) && !empty($phone)) {
            $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
            if (strlen($cleanPhone) >= 8) {
                $last8 = substr($cleanPhone, -8);
                $bRes = $this->db->query("SELECT lb.* FROM lead_bookings lb INNER JOIN leads l ON lb.lead_id = l.id WHERE (l.phone LIKE '%$last8%' OR l.phone_number LIKE '%$last8%') AND lb.booking_status != 'cancelled' ORDER BY (lb.booking_status = 'completed') DESC, (lb.payment_status = 'paid') DESC, lb.id DESC");
                if ($bRes) {
                    $phoneBookings = [];
                    while ($b = $bRes->fetch_assoc()) {
                        $phoneBookings[] = $b;
                    }

                    // If phone found a completed/paid booking, prefer it over uncompleted draft bookings
                    $completedPhoneBk = null;
                    foreach ($phoneBookings as $pb) {
                        if (($pb['booking_status'] ?? '') === 'completed' || strtolower($pb['payment_status'] ?? '') === 'paid') {
                            $completedPhoneBk = $pb;
                            break;
                        }
                    }

                    if ($completedPhoneBk && !$hasPaidOrCompletedBooking) {
                        // Replace uncompleted draft with the completed booking
                        $bookings = [$completedPhoneBk];
                        $bookingIds = [$completedPhoneBk['id']];
                    } elseif (empty($bookings)) {
                        foreach ($phoneBookings as $pb) {
                            if (!in_array($pb['id'], $bookingIds)) {
                                $bookings[] = $pb;
                                $bookingIds[] = $pb['id'];
                            }
                        }
                    }
                }
            }
        }

        $savedProperties = [];
        foreach ($bookings as $b) {
            $projectId = (int)$b['project_id'];
            $flatId = (int)$b['flat_id'];
            $bookingId = (int)$b['id'];

            $project = null;
            if ($projectId) {
                $pRes = $this->db->query("SELECT * FROM projects WHERE id = $projectId LIMIT 1");
                if ($pRes && $pRes->num_rows > 0) $project = $pRes->fetch_assoc();
            }

            $flat = null;
            if ($flatId) {
                $fRes = $this->db->query("SELECT * FROM flats WHERE id = $flatId LIMIT 1");
                if ($fRes && $fRes->num_rows > 0) $flat = $fRes->fetch_assoc();
            }

            $flatPrice = $flat ? (float)$flat['price_value'] : 0;
            if ($flatPrice <= 0) {
                $flatPrice = (float)$b['agreement_value'];
            }
            $discountAmount = (float)$b['discount_amount'];
            $totalPayable = $flatPrice - $discountAmount;

            $totalPaid = 0;
            $bookingMoneyPaid = 0;
            $landSharePaid = 0;
            $devChargePaid = 0;
            $emiPaid = 0;
            $totalServiceFee = 0;
            $bulkEmiDiscount = 0;

            $pRes = $this->db->query("SELECT * FROM lead_payments WHERE booking_id = $bookingId AND is_trashed = 0 AND payment_status IN ('paid', 'partially_paid', 'pending') AND (verification_status != 'rejected' OR verification_status IS NULL)");
            if ($pRes) {
                while ($p = $pRes->fetch_assoc()) {
                    $amt = (float)$p['amount'];
                    $isDiscount = (!empty($p['is_emi_discount']) && (int)$p['is_emi_discount'] === 1);
                    $vStatus = $p['verification_status'] ?? 'pending';

                    $payStatus = strtolower($p['payment_status'] ?? '');
                    if ($vStatus === 'rejected' || in_array($payStatus, ['cancelled', 'failed', 'refunded'], true) || !empty($p['is_trashed'])) {
                        continue;
                    }

                    if ($isDiscount) {
                        $bulkEmiDiscount += $amt;
                    } else {
                        // Both verified and unverified (pending) payments contribute to totalPaid
                        $totalPaid += $amt;
                        if ($p['payment_type'] === 'booking_money') $bookingMoneyPaid += $amt;
                        if (in_array($p['payment_type'], ['booking_money', 'registration', 'mutation_cost', 'land_share'])) {
                            $landSharePaid += $amt;
                        }
                        if ($p['payment_type'] === 'development_charge') $devChargePaid += $amt;
                        if (in_array($p['payment_type'], ['emi', 'emi_due_settlement'])) {
                            $emiPaid += $amt;
                            $totalServiceFee += (float)($p['service_fee'] ?? 0);
                        }
                    }
                    if (!empty($p['bulk_emi_discount']) && (float)$p['bulk_emi_discount'] > 0) {
                        $bulkEmiDiscount += (float)$p['bulk_emi_discount'];
                    }
                }
            }

            $totalDue = max(0, $totalPayable - $totalPaid - $bulkEmiDiscount);

            // Project-wise camera resolution from cameras table
            $projectVideoLink1 = '';
            $projectVideoLink2 = '';
            if ($projectId) {
                $camRes = $this->db->query("SELECT * FROM cameras WHERE project_id = " . (int)$projectId . " AND status = 'active' ORDER BY id ASC LIMIT 2");
                if ($camRes && $camRes->num_rows > 0) {
                    $cams = [];
                    while ($camRow = $camRes->fetch_assoc()) {
                        $rawCam = trim(($camRow['web_link'] ?? '') ?: ($camRow['rtsp_url'] ?? ''));
                        if ($rawCam) {
                            $cams[] = str_starts_with($rawCam, 'http') ? $rawCam : ('https://tphlcamera.xyz/' . ltrim($rawCam, '/'));
                        }
                    }
                    if (!empty($cams[0])) $projectVideoLink1 = $cams[0];
                    if (!empty($cams[1])) $projectVideoLink2 = $cams[1];
                }
            }

            // Priority: cameras table (Project-wise) -> onboard_clients -> empty
            $videoLink = !empty($projectVideoLink1) ? $projectVideoLink1 : (!empty($onboard['cameraLink1']) ? $onboard['cameraLink1'] : '');
            $videoLink2 = !empty($projectVideoLink2) ? $projectVideoLink2 : (!empty($onboard['cameraLink2']) ? $onboard['cameraLink2'] : '');
            $moneyReceiptLink = $onboard['moneyReceiptLink'] ?? '';
            $purchaseDetailsLink = $onboard['purchaseDetailsLink'] ?? '';

            $image = '';
            if ($project && !empty($project['image'])) {
                $image = str_starts_with($project['image'], 'http')
                    ? $project['image']
                    : "https://api.dpremiumhomes.com/assets/Property/" . $project['image'];
            }

            // Format flatSize without trailing zeros (e.g. 1630.0000 -> 1630 sqft, 1630.5000 -> 1630.5 sqft)
            $rawSqft = $flat && !empty($flat['sqft']) ? $flat['sqft'] : '';
            $cleanSqft = preg_replace('/[^\d.]/', '', (string)$rawSqft);
            $flatSizeFormatted = ($cleanSqft !== '' && is_numeric($cleanSqft) && (float)$cleanSqft > 0)
                ? ((string)(float)$cleanSqft . ' sqft')
                : '';

            $savedProperties[] = [
                "id"                   => (int)($project['id'] ?? $b['project_id']),
                "slug"                 => $project['slug'] ?? '',
                "name"                 => $project['name'] ?? '',
                "location"             => $project['location'] ?? '',
                "image"                => $image,
                "flatNo"               => $flat['flat_name'] ?? '',
                "flatSize"             => $flatSizeFormatted,
                "price"                => number_format($flatPrice),
                "total_payable"        => number_format($totalPayable),
                "partial_payment"      => number_format($totalPaid),
                "due_payment"          => number_format($totalDue),
                "discount"             => $discountAmount ? number_format($discountAmount) : '',
                "approved_emi_discount"=> $bulkEmiDiscount ? number_format($bulkEmiDiscount) : '0',
                "total_emi_discount_amount"=> $bulkEmiDiscount ? number_format($bulkEmiDiscount) : '0',
                "emi_per_month"        => '',
                "total_emi_paid"       => $emiPaid ? number_format($emiPaid) : '',
                "remaining_emi"        => '',
                "emi_duration"         => '',
                "emi_completed"        => '',
                "emi_remaining"        => '',
                "next_emi_date"        => '',
                "booking_money"        => $bookingMoneyPaid ? number_format($bookingMoneyPaid) : '',
                "land_share"           => $landSharePaid ? number_format($landSharePaid) : '',
                "development_charges"  => $devChargePaid ? number_format($devChargePaid) : '',
                "construction_cost"    => '',
                "service_charges"      => $totalServiceFee ? number_format($totalServiceFee) : '',
                "videoLink"            => $videoLink,
                "videoLink2"           => $videoLink2,
                "moneyReceiptLink"     => $moneyReceiptLink,
                "purchaseDetailsLink"  => $purchaseDetailsLink,
                "estimatedDate"        => '2028',
            ];
        }

        if (!empty($savedProperties)) {
            foreach ($savedProperties as &$prop) {
                if (!empty($prop['flatSize'])) {
                    $cVal = preg_replace('/[^\d.]/', '', (string)$prop['flatSize']);
                    if ($cVal !== '' && is_numeric($cVal) && (float)$cVal > 0) {
                        $prop['flatSize'] = (string)(float)$cVal . ' sqft';
                    }
                }
            }
            unset($prop);
        }

        return [
            'id'              => (int)($leadId ?: ($onboard['id'] ?? 0)),
            'lead_id'         => (int)$leadId,
            'email'           => $email,
            'name'            => $name,
            'phone'           => $phone,
            'type'            => $onboard['type'] ?? '',
            'savedProperties' => $savedProperties,
            'lastUpdated'     => date('Y-m-d')
        ];
    }

    /**
     * GET /api/verify-receipt/(\d+) or /api/verify-receipt?id=123
     * Public API endpoint to verify invoice/receipt authenticity
     */
    public function verifyReceipt($paymentId = null)
    {
        header('Content-Type: application/json');

        if (!$paymentId) {
            $paymentId = $_GET['id'] ?? ($_GET['payment_id'] ?? null);
        }

        $rawIds = array_filter(array_map('trim', explode(',', (string)$paymentId)));
        if (empty($rawIds)) {
            echo json_encode([
                'status'  => 'error',
                'message' => 'Invalid or missing receipt ID.'
            ]);
            exit;
        }

        require_once dirname(__DIR__) . '/models/AccountClient.php';
        $accountModel = new AccountClient();
        $payments = [];

        if (count($rawIds) === 1) {
            $singlePay = $accountModel->getTransactionById((int)$rawIds[0]);
            if ($singlePay && (empty($singlePay['is_trashed']) || $singlePay['is_trashed'] == 0)) {
                if (!empty($singlePay['batch_id'])) {
                    $batchPayments = $accountModel->getTransactionsByBatchId($singlePay['batch_id'], $singlePay['booking_id'] ?? null);
                    if (count($batchPayments) > 1) {
                        $payments = $batchPayments;
                    } else {
                        $payments = [$singlePay];
                    }
                } else {
                    $payments = [$singlePay];
                }
            }
        } else {
            foreach ($rawIds as $pid) {
                $pay = $accountModel->getTransactionById((int)$pid);
                if ($pay && (empty($pay['is_trashed']) || $pay['is_trashed'] == 0)) {
                    $payments[] = $pay;
                }
            }
        }

        if (empty($payments)) {
            echo json_encode([
                'status'  => 'error',
                'message' => 'Receipt not found.'
            ]);
            exit;
        }

        $actualPaidPayments = array_values(array_filter($payments, function($p) {
            return empty($p['is_emi_discount']) || (int)$p['is_emi_discount'] === 0;
        }));
        $payment = !empty($actualPaidPayments) ? $actualPaidPayments[0] : $payments[0];

        $clientDetails = !empty($payment['booking_id']) 
            ? $accountModel->getClientByBookingId($payment['booking_id']) 
            : null;

        $hasAnyRejected = false;
        $allVerified = true;
        foreach ($payments as $p) {
            $st = strtolower(trim($p['verification_status'] ?? 'pending'));
            if ($st === 'rejected') $hasAnyRejected = true;
            if ($st !== 'verified') $allVerified = false;
        }
        $isVerified = $allVerified && !$hasAnyRejected;

        // Payment Type Label & Items Breakdown
        $purposeLabels = [];
        $itemsData = [];
        foreach ($payments as $p) {
            $pTypeRaw = strtolower($p['payment_type'] ?? '');
            if (!empty($p['is_emi_discount']) && $p['is_emi_discount'] == 1) {
                $lbl = 'Apply Previous Discount';
            } elseif ($pTypeRaw === 'emi') {
                $lbl = !empty($p['installment_label']) ? $p['installment_label'] : 'EMI Installment';
            } elseif ($pTypeRaw === 'booking_money') {
                $lbl = 'Booking Money';
            } elseif ($pTypeRaw === 'registration') {
                $lbl = 'Registration Money';
            } elseif ($pTypeRaw === 'development_charge') {
                $lbl = 'Development Charge';
            } elseif ($pTypeRaw === 'others') {
                $otherPurpose = !empty($p['other_purpose']) ? ucwords($p['other_purpose']) : 'Extra Charges';
                $lbl = 'Others (' . $otherPurpose . ')';
            } else {
                $lbl = ucwords(str_replace('_', ' ', $p['payment_type'] ?? 'Payment'));
            }
            if (!in_array($lbl, $purposeLabels)) {
                $purposeLabels[] = $lbl;
            }
            $itemsData[] = [
                'id' => (int)$p['id'],
                'receipt_no' => '#REC-' . str_pad($p['id'], 6, '0', STR_PAD_LEFT),
                'amount' => (float)($p['amount'] ?? 0),
                'amount_formatted' => 'TK. ' . number_format((float)($p['amount'] ?? 0), 2),
                'purpose' => $lbl,
                'is_discount' => (!empty($p['is_emi_discount']) && (int)$p['is_emi_discount'] === 1)
            ];
        }
        $paymentTypeLabel = !empty($purposeLabels) ? implode(' + ', $purposeLabels) : 'Payment';

        $amount = !empty($actualPaidPayments)
            ? array_sum(array_map(fn($p) => (float)($p['amount'] ?? 0), $actualPaidPayments))
            : (float)($payment['amount'] ?? 0);
        $amountInWords = function_exists('amountInWords') ? amountInWords($amount) : (class_exists('FormatHelper') ? FormatHelper::amountInWords($amount) : '');

        $clientName = !empty($clientDetails['client_name']) ? $clientDetails['client_name'] : ($payment['client_name'] ?? 'N/A');
        if (!empty($clientDetails['2nd_lead_owner_name'])) {
            $clientName .= ' & ' . trim($clientDetails['2nd_lead_owner_name']);
        }

        $clientPhone = !empty($clientDetails['phone']) ? $clientDetails['phone'] : (!empty($clientDetails['phone_number']) ? $clientDetails['phone_number'] : (!empty($payment['phone']) ? $payment['phone'] : 'N/A'));
        if (!empty($clientDetails['2nd_owner_phone'])) {
            $clientPhone .= ', ' . trim($clientDetails['2nd_owner_phone']);
        }
        if ($clientPhone !== 'N/A' && strlen($clientPhone) === 10 && substr($clientPhone, 0, 1) === '1') {
            $clientPhone = '0' . $clientPhone;
        }

        // Created By Resolution (sales_by_id / assigned_id)
        $createdByName = !empty($payment['sales_by_name']) 
            ? $payment['sales_by_name'] 
            : (!empty($clientDetails['agent_name']) ? $clientDetails['agent_name'] : ($payment['created_by_name'] ?? 'System'));

        // Verified By Resolution (Accounts role vs Management)
        $vRoleId = (int)($payment['verified_by_role_id'] ?? 0);
        $vRoleName = trim($payment['verified_by_role_name'] ?? '');
        $vFullName = trim($payment['verified_by_name'] ?? '');
        $vEmpId = trim($payment['verified_by_employee_id'] ?? '');

        if ($isVerified) {
            $isAccountsRole = in_array($vRoleId, [6, 30, 36]) || (stripos($vRoleName, 'account') !== false);
            $isManagementRole = in_array($vRoleId, [1, 3]) || (stripos($vFullName, 'management') !== false) || (stripos($vRoleName, 'admin') !== false);

            if ($isAccountsRole) {
                $verifiedByName = !empty($vFullName) ? $vFullName : 'Accounts Officer';
                if (!empty($vEmpId)) {
                    $verifiedByName .= ' (' . $vEmpId . ')';
                }
            } elseif ($isManagementRole || strtolower($vFullName) === 'management') {
                $verifiedByName = 'Accounts';
            } else {
                $verifiedByName = !empty($vFullName) ? $vFullName : 'Accounts';
                if (!empty($vEmpId)) {
                    $verifiedByName .= ' (' . $vEmpId . ')';
                }
            }
        } else {
            $verifiedByName = 'Pending Verification';
        }

        $verifiedDate = null;
        if ($isVerified) {
            $verifiedDate = !empty($payment['verified_at']) ? date('d M, Y • h:i A', strtotime($payment['verified_at'])) : date('d M, Y • h:i A', strtotime($payment['updated_at'] ?? 'now'));
        }

        $companyTitle = function_exists('getSetting') ? getSetting('website_title', 'The Premium Homes Ltd.') : 'The Premium Homes Ltd.';

        echo json_encode([
            'status' => 'success',
            'data'   => [
                'receipt_no'          => '#REC-' . str_pad($payment['id'], 6, '0', STR_PAD_LEFT),
                'receipt_id'          => (int)$payment['id'],
                'all_receipt_ids'     => array_map(fn($p) => (int)$p['id'], $payments),
                'items'               => $itemsData,
                'booking_id'          => (int)($payment['booking_id'] ?? 0),
                'verification_status' => $payment['verification_status'] ?? 'pending',
                'is_verified'         => $isVerified,
                'amount'              => $amount,
                'amount_formatted'    => 'TK. ' . number_format($amount, 2),
                'amount_in_words'     => $amountInWords,
                'payment_date'        => date('d M, Y', strtotime($payment['payment_date'] ?? 'now')),
                'payment_method'      => strtoupper($payment['payment_method'] ?? 'CASH'),
                'payment_type'        => $paymentTypeLabel,
                'transaction_ref'     => $payment['transaction_ref'] ?? ($payment['cheque_no'] ?? 'N/A'),
                'client_name'         => $clientName,
                'client_phone'        => $clientPhone,
                'project_name'        => $clientDetails['project_name'] ?? ($payment['project_name'] ?? 'N/A'),
                'unit_name'           => trim(preg_replace('/^unit\s+/i', '', $clientDetails['unit_name'] ?? ($payment['unit_name'] ?? 'N/A'))),
                'floor_no'            => trim(preg_replace('/^floor\s+/i', '', $clientDetails['flat_no'] ?? ($payment['flat_no'] ?? 'N/A'))),
                'verified_by'         => $verifiedByName,
                'verified_at'         => $verifiedDate,
                'created_by'          => $createdByName,
                'company_title'       => $companyTitle,
                'verified_official'   => $isVerified ? 'Official Payment Verified' : 'Subject to Official Verification'
            ]
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}
