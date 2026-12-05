<?php

class OfficeProcurementVendor
{
    protected $db;
    protected $table = 'office_procurement_vendors';

    public function __construct($db)
    {
        $this->db = $db;
        $this->ensureSchema();
    }

    /**
     * Idempotently create the dedicated `office_procurement_vendors` table.
     * On first-time table creation, safely migrates any legacy vendor_id references
     * already stored in office_procurement_orders / office_procurement_quotations / project_extra_assets.
     */
    public function ensureSchema()
    {
        static $checked = false;
        if ($checked || !$this->db) {
            return;
        }
        $checked = true;

        $tblCheck = @$this->db->query("SHOW TABLES LIKE '{$this->table}'");
        $isFreshTable = (!$tblCheck || $tblCheck->num_rows === 0);

        @$this->db->query("
            CREATE TABLE IF NOT EXISTS `{$this->table}` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `company_name` VARCHAR(255) NOT NULL,
                `contact_person` VARCHAR(150) NULL DEFAULT NULL,
                `phone` VARCHAR(50) NULL DEFAULT NULL,
                `email` VARCHAR(150) NULL DEFAULT NULL,
                `category` VARCHAR(120) NULL DEFAULT NULL,
                `address` TEXT NULL DEFAULT NULL,
                `payment_info` TEXT NULL DEFAULT NULL,
                `notes` TEXT NULL DEFAULT NULL,
                `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
                `legacy_vendor_id` INT(11) NULL DEFAULT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `updated_by` INT(11) NULL DEFAULT NULL,
                `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_opv_status` (`status`),
                KEY `idx_opv_company` (`company_name`(191)),
                KEY `idx_opv_phone` (`phone`),
                KEY `idx_opv_legacy` (`legacy_vendor_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        if ($isFreshTable) {
            $this->migrateLegacyReferences();
        }
    }

    /**
     * One-time safe migration for environments (e.g., staging/live) that may already have
     * historical OPO / CST / PR rows referencing old construction `vendors.id`.
     */
    protected function migrateLegacyReferences()
    {
        try {
            $vTbl = @$this->db->query("SHOW TABLES LIKE 'vendors'");
            if (!$vTbl || $vTbl->num_rows === 0) {
                return;
            }

            $sources = [
                'office_procurement_orders',
                'office_procurement_quotations',
                'project_extra_assets',
            ];
            $unionParts = [];
            foreach ($sources as $srcTable) {
                $chk = @$this->db->query("SHOW COLUMNS FROM `{$srcTable}` LIKE 'vendor_id'");
                if ($chk && $chk->num_rows > 0) {
                    $unionParts[] = "SELECT vendor_id AS v_id FROM `{$srcTable}` WHERE vendor_id IS NOT NULL AND vendor_id > 0";
                }
            }
            if (empty($unionParts)) {
                return;
            }

            $resIds = @$this->db->query("SELECT DISTINCT v_id FROM (" . implode(" UNION ", $unionParts) . ") t ORDER BY v_id ASC");
            if (!$resIds || $resIds->num_rows === 0) {
                return;
            }

            $legacyIds = [];
            while ($r = $resIds->fetch_assoc()) {
                $legacyIds[] = (int)$r['v_id'];
            }
            if (empty($legacyIds)) {
                return;
            }

            $idMap = []; // old vendors.id => new office_procurement_vendors.id
            foreach ($legacyIds as $oldId) {
                $vRes = @$this->db->query("SELECT id, company_name, name, phone, email, address, created_by FROM vendors WHERE id = {$oldId} LIMIT 1");
                if (!$vRes || $vRes->num_rows === 0) {
                    continue;
                }
                $old = $vRes->fetch_assoc();
                $compName = trim((string)($old['company_name'] ?? ''));
                $contact  = trim((string)($old['name'] ?? ''));
                if ($compName === '') {
                    $compName = $contact !== '' ? $contact : "Vendor #{$oldId}";
                }
                if ($contact === $compName) {
                    $contact = null;
                }
                $phone     = trim((string)($old['phone'] ?? '')) ?: null;
                $email     = trim((string)($old['email'] ?? '')) ?: null;
                $address   = trim((string)($old['address'] ?? '')) ?: null;
                $createdBy = !empty($old['created_by']) ? (int)$old['created_by'] : null;

                $ins = $this->db->prepare("
                    INSERT INTO `{$this->table}`
                    (company_name, contact_person, phone, email, address, status, legacy_vendor_id, created_by)
                    VALUES (?, ?, ?, ?, ?, 'active', ?, ?)
                ");
                if ($ins) {
                    $ins->bind_param('sssssii', $compName, $contact, $phone, $email, $address, $oldId, $createdBy);
                    if ($ins->execute()) {
                        $idMap[$oldId] = (int)$ins->insert_id;
                    }
                    $ins->close();
                }
            }

            if (empty($idMap)) {
                return;
            }

            // Remap vendor_id in OPO, CST quotations, PRs, office_assets, and asset_procurement journals
            // Use temporary negative IDs first to avoid chain collisions when oldId == another newId
            foreach ($sources as $srcTable) {
                $chk = @$this->db->query("SHOW COLUMNS FROM `{$srcTable}` LIKE 'vendor_id'");
                if (!$chk || $chk->num_rows === 0) {
                    continue;
                }
                foreach ($idMap as $oldId => $newId) {
                    @$this->db->query("UPDATE `{$srcTable}` SET vendor_id = -" . (int)$newId . " WHERE vendor_id = " . (int)$oldId);
                }
                @$this->db->query("UPDATE `{$srcTable}` SET vendor_id = ABS(vendor_id) WHERE vendor_id < 0");
            }

            $chkOa = @$this->db->query("SHOW COLUMNS FROM `office_assets` LIKE 'vendor_id'");
            if ($chkOa && $chkOa->num_rows > 0) {
                foreach ($idMap as $oldId => $newId) {
                    @$this->db->query("UPDATE `office_assets` SET vendor_id = -" . (int)$newId . " WHERE vendor_id = " . (int)$oldId);
                }
                @$this->db->query("UPDATE `office_assets` SET vendor_id = ABS(vendor_id) WHERE vendor_id < 0");
            }

            // Remap existing asset_procurement journal entries to party_type = 'office_vendor'
            foreach ($idMap as $oldId => $newId) {
                @$this->db->query("
                    UPDATE journal_details jd
                    INNER JOIN journals j ON j.id = jd.journal_id
                    SET jd.party_type = 'office_vendor', jd.party_id = -" . (int)$newId . "
                    WHERE j.source_module = 'asset_procurement' AND jd.party_type = 'vendor' AND jd.party_id = " . (int)$oldId
                );
            }
            @$this->db->query("
                UPDATE journal_details jd
                INNER JOIN journals j ON j.id = jd.journal_id
                SET jd.party_id = ABS(jd.party_id)
                WHERE j.source_module = 'asset_procurement' AND jd.party_type = 'office_vendor' AND jd.party_id < 0
            ");
        } catch (\Throwable $e) {
            error_log('[OfficeProcurementVendor::migrateLegacyReferences] ' . $e->getMessage());
        }
    }

    /**
     * Get all active office procurement vendors for dropdowns (CST, OPO filter, Asset PR)
     */
    public function getActiveVendors()
    {
        $sql = "
            SELECT id,
                   company_name AS display_name,
                   company_name,
                   contact_person,
                   contact_person AS name,
                   phone,
                   email,
                   category,
                   address
            FROM `{$this->table}`
            WHERE status = 'active'
            ORDER BY company_name ASC
        ";
        $res = @$this->db->query($sql);
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * List all office procurement vendors with filters & usage counts
     */
    public function getAll($filters = [])
    {
        $where = ['1 = 1'];
        $params = [];
        $types = '';

        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = "(v.company_name LIKE ? OR v.contact_person LIKE ? OR v.phone LIKE ? OR v.email LIKE ? OR v.category LIKE ? OR v.address LIKE ?)";
            array_push($params, $like, $like, $like, $like, $like, $like);
            $types .= 'ssssss';
        }

        $status = trim((string)($filters['status'] ?? ''));
        if (in_array($status, ['active', 'inactive'], true)) {
            $where[] = "v.status = ?";
            $params[] = $status;
            $types .= 's';
        }

        $category = trim((string)($filters['category'] ?? ''));
        if ($category !== '') {
            $where[] = "v.category = ?";
            $params[] = $category;
            $types .= 's';
        }

        $sql = "
            SELECT v.*,
                   u.full_name AS created_by_name,
                   (SELECT COUNT(*) FROM office_procurement_orders opo WHERE opo.vendor_id = v.id) AS opo_count,
                   (SELECT COUNT(*) FROM office_procurement_quotations opq WHERE opq.vendor_id = v.id) AS quotation_count,
                   (SELECT COALESCE(SUM(opo2.total_amount), 0) FROM office_procurement_orders opo2 WHERE opo2.vendor_id = v.id AND opo2.status != 'rejected') AS total_opo_amount
            FROM `{$this->table}` v
            LEFT JOIN users u ON u.id = v.created_by
            WHERE " . implode(' AND ', $where) . "
            ORDER BY v.status ASC, v.company_name ASC
        ";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /**
     * KPI summary counts
     */
    public function getSummaryCounts()
    {
        $res = @$this->db->query("
            SELECT COUNT(*) AS total,
                   SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_count,
                   SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) AS inactive_count
            FROM `{$this->table}`
        ");
        if ($res && $row = $res->fetch_assoc()) {
            return [
                'total'          => (int)($row['total'] ?? 0),
                'active_count'   => (int)($row['active_count'] ?? 0),
                'inactive_count' => (int)($row['inactive_count'] ?? 0),
            ];
        }
        return ['total' => 0, 'active_count' => 0, 'inactive_count' => 0];
    }

    /**
     * Distinct categories currently used (plus defaults)
     */
    public function getCategories()
    {
        $defaults = [
            'IT & Electronics',
            'Office Furniture',
            'Stationery & Supplies',
            'Electrical & AC',
            'Servicing & Maintenance',
            'Printing & Branding',
            'General Supplier',
        ];
        $res = @$this->db->query("SELECT DISTINCT category FROM `{$this->table}` WHERE category IS NOT NULL AND TRIM(category) != '' ORDER BY category ASC");
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $cat = trim($r['category']);
                if ($cat !== '' && !in_array($cat, $defaults, true)) {
                    $defaults[] = $cat;
                }
            }
        }
        sort($defaults);
        return $defaults;
    }

    public function find($id)
    {
        $id = (int)$id;
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db->prepare("SELECT * FROM `{$this->table}` WHERE id = ? LIMIT 1");
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function existsByCompanyName($companyName, $excludeId = 0)
    {
        $companyName = trim((string)$companyName);
        if ($companyName === '') {
            return false;
        }
        if ((int)$excludeId > 0) {
            $stmt = $this->db->prepare("SELECT id FROM `{$this->table}` WHERE LOWER(TRIM(company_name)) = LOWER(TRIM(?)) AND id != ? LIMIT 1");
            if (!$stmt) return false;
            $ex = (int)$excludeId;
            $stmt->bind_param('si', $companyName, $ex);
        } else {
            $stmt = $this->db->prepare("SELECT id FROM `{$this->table}` WHERE LOWER(TRIM(company_name)) = LOWER(TRIM(?)) LIMIT 1");
            if (!$stmt) return false;
            $stmt->bind_param('s', $companyName);
        }
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $exists;
    }

    public function create($data)
    {
        $companyName   = trim((string)($data['company_name'] ?? ''));
        $contactPerson = trim((string)($data['contact_person'] ?? '')) ?: null;
        $phone         = trim((string)($data['phone'] ?? '')) ?: null;
        $email         = trim((string)($data['email'] ?? '')) ?: null;
        $category      = trim((string)($data['category'] ?? '')) ?: null;
        $address       = trim((string)($data['address'] ?? '')) ?: null;
        $paymentInfo   = trim((string)($data['payment_info'] ?? '')) ?: null;
        $notes         = trim((string)($data['notes'] ?? '')) ?: null;
        $status        = in_array(($data['status'] ?? 'active'), ['active', 'inactive'], true) ? $data['status'] : 'active';
        $createdBy     = !empty($data['created_by']) ? (int)$data['created_by'] : null;

        $stmt = $this->db->prepare("
            INSERT INTO `{$this->table}`
            (company_name, contact_person, phone, email, category, address, payment_info, notes, status, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        if (!$stmt) {
            error_log('[OfficeProcurementVendor::create] Prepare failed: ' . $this->db->error);
            return 0;
        }
        $stmt->bind_param(
            'sssssssssi',
            $companyName,
            $contactPerson,
            $phone,
            $email,
            $category,
            $address,
            $paymentInfo,
            $notes,
            $status,
            $createdBy
        );
        if (!$stmt->execute()) {
            error_log('[OfficeProcurementVendor::create] Execute failed: ' . $stmt->error);
            $stmt->close();
            return 0;
        }
        $id = (int)$stmt->insert_id;
        $stmt->close();
        return $id;
    }

    public function update($id, $data)
    {
        $id            = (int)$id;
        $companyName   = trim((string)($data['company_name'] ?? ''));
        $contactPerson = trim((string)($data['contact_person'] ?? '')) ?: null;
        $phone         = trim((string)($data['phone'] ?? '')) ?: null;
        $email         = trim((string)($data['email'] ?? '')) ?: null;
        $category      = trim((string)($data['category'] ?? '')) ?: null;
        $address       = trim((string)($data['address'] ?? '')) ?: null;
        $paymentInfo   = trim((string)($data['payment_info'] ?? '')) ?: null;
        $notes         = trim((string)($data['notes'] ?? '')) ?: null;
        $status        = in_array(($data['status'] ?? 'active'), ['active', 'inactive'], true) ? $data['status'] : 'active';
        $updatedBy     = !empty($data['updated_by']) ? (int)$data['updated_by'] : null;

        $stmt = $this->db->prepare("
            UPDATE `{$this->table}`
            SET company_name = ?,
                contact_person = ?,
                phone = ?,
                email = ?,
                category = ?,
                address = ?,
                payment_info = ?,
                notes = ?,
                status = ?,
                updated_by = ?
            WHERE id = ?
        ");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param(
            'sssssssssii',
            $companyName,
            $contactPerson,
            $phone,
            $email,
            $category,
            $address,
            $paymentInfo,
            $notes,
            $status,
            $updatedBy,
            $id
        );
        $ok = $stmt->execute();
        $stmt->close();

        // Keep cached vendor_name in project_extra_assets synced if company_name changed
        if ($ok && $companyName !== '') {
            $sync = @$this->db->prepare("UPDATE project_extra_assets SET vendor_name = ? WHERE vendor_id = ?");
            if ($sync) {
                $sync->bind_param('si', $companyName, $id);
                $sync->execute();
                $sync->close();
            }
        }
        return $ok;
    }

    public function toggleStatus($id, $updatedBy = null)
    {
        $vendor = $this->find($id);
        if (!$vendor) {
            return null;
        }
        $newStatus = ($vendor['status'] === 'active') ? 'inactive' : 'active';
        $stmt = $this->db->prepare("UPDATE `{$this->table}` SET status = ?, updated_by = ? WHERE id = ?");
        if (!$stmt) {
            return null;
        }
        $updBy = $updatedBy ? (int)$updatedBy : null;
        $vid = (int)$id;
        $stmt->bind_param('sii', $newStatus, $updBy, $vid);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok ? $newStatus : null;
    }

    public function isUsed($id)
    {
        $id = (int)$id;
        $checks = [
            "SELECT 1 FROM office_procurement_orders WHERE vendor_id = {$id} LIMIT 1",
            "SELECT 1 FROM office_procurement_quotations WHERE vendor_id = {$id} LIMIT 1",
            "SELECT 1 FROM project_extra_assets WHERE vendor_id = {$id} LIMIT 1",
        ];
        foreach ($checks as $sql) {
            $res = @$this->db->query($sql);
            if ($res && $res->num_rows > 0) {
                return true;
            }
        }
        return false;
    }

    public function delete($id)
    {
        $id = (int)$id;
        if ($this->isUsed($id)) {
            return ['success' => false, 'message' => 'This vendor is already linked to Office Procurement CST/OPO records and cannot be deleted. You can deactivate it instead.'];
        }
        $stmt = $this->db->prepare("DELETE FROM `{$this->table}` WHERE id = ?");
        if (!$stmt) {
            return ['success' => false, 'message' => 'Database error while deleting vendor.'];
        }
        $stmt->bind_param('i', $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok
            ? ['success' => true, 'message' => 'Office vendor deleted successfully.']
            : ['success' => false, 'message' => 'Failed to delete vendor.'];
    }
}
