<?php
/**
 * TPHL-ERP (V1) — HRM V2 Core Helper (RBAC, Anti-IDOR, Formatting, Audit Trails)
 */

if (!function_exists('hrmV2Db')) {
    function hrmV2Db(): ?mysqli
    {
        return ($GLOBALS['db'] ?? null) instanceof mysqli ? $GLOBALS['db'] : null;
    }
}

if (!function_exists('hrmV2E')) {
    function hrmV2E($val): string
    {
        return htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('hrmV2RolePermissions')) {
    function hrmV2RolePermissions(): array
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }
        $cached = [];
        if (empty($_SESSION['user']['id'])) {
            return $cached;
        }

        // Start with session permissions
        if (!empty($_SESSION['user']['permissions']) && is_array($_SESSION['user']['permissions'])) {
            foreach ($_SESSION['user']['permissions'] as $p) {
                $cached[strtolower(trim((string) $p))] = true;
            }
        }

        // Also read live role_permissions for the CURRENTLY ACTIVE role_id only (respects V1 Switch Role!)
        $db = hrmV2Db();
        $activeRoleId = (int) ($_SESSION['user']['role_id'] ?? 0);
        if ($db && $activeRoleId > 0) {
            $sql = "SELECT p.name FROM role_permissions rp
                    INNER JOIN permissions p ON p.id = rp.permission_id
                    WHERE rp.role_id = ? AND p.status = 1";
            $stmt = $db->prepare($sql);
            if ($stmt) {
                $stmt->bind_param('i', $activeRoleId);
                $stmt->execute();
                $res = $stmt->get_result();
                while ($row = $res->fetch_assoc()) {
                    $cached[strtolower(trim((string) $row['name']))] = true;
                }
                $stmt->close();
            }
        }
        return $cached;
    }
}

if (!function_exists('hrmV2IsSuperAdmin')) {
    function hrmV2IsSuperAdmin(): bool
    {
        $roleId = (int) ($_SESSION['user']['role_id'] ?? 0);
        return in_array($roleId, [1, 3], true);
    }
}

if (!function_exists('hrmV2Can')) {
    function hrmV2Can($permissionNames): bool
    {
        if (empty($_SESSION['user']['id'])) {
            return false;
        }
        if (hrmV2IsSuperAdmin()) {
            return true;
        }
        if (is_string($permissionNames)) {
            $permissionNames = [$permissionNames];
        }
        $perms = hrmV2RolePermissions();
        foreach ($permissionNames as $name) {
            if (isset($perms[strtolower(trim((string) $name))])) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('hrmV2CanViewSalary')) {
    function hrmV2CanViewSalary(): bool
    {
        return hrmV2Can('HRM V2: Salary Confidential View');
    }
}

if (!function_exists('hrmV2CurrentUser')) {
    function hrmV2CurrentUser(?mysqli $db = null): array
    {
        static $resolved = null;
        if ($resolved !== null) {
            return $resolved;
        }
        $db = $db ?? hrmV2Db();
        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        $fullName = trim((string) ($_SESSION['user']['full_name'] ?? ($_SESSION['user']['name'] ?? 'User')));
        $roleId = (int) ($_SESSION['user']['role_id'] ?? 0);
        $roleName = trim((string) ($_SESSION['user']['role_name'] ?? ''));
        $empId = (int) ($_SESSION['user']['employee_db_id'] ?? ($_SESSION['user']['employee_id'] ?? 0));
        $empRow = null;

        if ($db && $userId > 0) {
            if ($empId > 0) {
                $stmt = $db->prepare("SELECT id, full_name, employee_id, smart_employee_code, department_id, designation_id, office_branch_id, shift_id, is_dept_head, is_team_leader, reporting_user_id, dept_head_user_id, gross_salary, basic_salary FROM employees WHERE id = ? AND deleted_at IS NULL LIMIT 1");
                if ($stmt) {
                    $stmt->bind_param('i', $empId);
                    $stmt->execute();
                    $empRow = $stmt->get_result()->fetch_assoc();
                    $stmt->close();
                }
            }
            if (!$empRow) {
                $stmt = $db->prepare("SELECT id, full_name, employee_id, smart_employee_code, department_id, designation_id, office_branch_id, shift_id, is_dept_head, is_team_leader, reporting_user_id, dept_head_user_id, gross_salary, basic_salary FROM employees WHERE user_id = ? AND deleted_at IS NULL LIMIT 1");
                if ($stmt) {
                    $stmt->bind_param('i', $userId);
                    $stmt->execute();
                    $empRow = $stmt->get_result()->fetch_assoc();
                    $stmt->close();
                }
            }
            if (!$empRow) {
                $sessEmail = trim((string) ($_SESSION['user']['email'] ?? ''));
                $sessEmpCode = trim((string) ($_SESSION['user']['employee_id'] ?? ''));
                if ($sessEmail !== '' || $sessEmpCode !== '') {
                    $stmt = $db->prepare("SELECT id, full_name, employee_id, smart_employee_code, department_id, designation_id, office_branch_id, shift_id, is_dept_head, is_team_leader, reporting_user_id, dept_head_user_id, gross_salary, basic_salary FROM employees WHERE deleted_at IS NULL AND ((? != '' AND LOWER(email) = LOWER(?)) OR (? != '' AND employee_id = ?)) LIMIT 1");
                    if ($stmt) {
                        $stmt->bind_param('ssss', $sessEmail, $sessEmail, $sessEmpCode, $sessEmpCode);
                        $stmt->execute();
                        $empRow = $stmt->get_result()->fetch_assoc();
                        $stmt->close();
                    }
                }
            }
            if ($empRow) {
                $empId = (int) $empRow['id'];
                if ($fullName === '' || $fullName === 'User') {
                    $fullName = (string) $empRow['full_name'];
                }
            }
        }

        $resolved = [
            'user_id'     => $userId,
            'full_name'   => $fullName,
            'role_id'     => $roleId,
            'role_name'   => $roleName,
            'employee_id' => $empId,
            'employee'    => $empRow,
        ];
        return $resolved;
    }
}

if (!function_exists('hrmV2IsDeptOrTeamHead')) {
    function hrmV2IsDeptOrTeamHead(?mysqli $db = null): bool
    {
        static $flag = null;
        if ($flag !== null) {
            return $flag;
        }
        if (empty($_SESSION['user']['id'])) {
            return $flag = false;
        }
        if (hrmV2Can('HRM V2: My Team Attendance')) {
            return $flag = true;
        }
        $db = $db ?? hrmV2Db();
        $me = hrmV2CurrentUser($db);
        $emp = $me['employee'] ?? null;
        if ($emp && ((int) ($emp['is_dept_head'] ?? 0) === 1 || (int) ($emp['is_team_leader'] ?? 0) === 1)) {
            return $flag = true;
        }
        $uid = (int) $me['user_id'];
        if ($db && $uid > 0) {
            $stmt = $db->prepare("SELECT id FROM employees WHERE deleted_at IS NULL AND (dept_head_user_id = ? OR reporting_user_id = ?) LIMIT 1");
            if ($stmt) {
                $stmt->bind_param('ii', $uid, $uid);
                $stmt->execute();
                $found = $stmt->get_result()->num_rows > 0;
                $stmt->close();
                if ($found) return $flag = true;
            }
            $stmt2 = $db->prepare("SELECT id FROM hrm_employee_approvers WHERE approver_user_id = ? AND is_active = 1 LIMIT 1");
            if ($stmt2) {
                $stmt2->bind_param('i', $uid);
                $stmt2->execute();
                $found2 = $stmt2->get_result()->num_rows > 0;
                $stmt2->close();
                if ($found2) return $flag = true;
            }
        }
        return $flag = false;
    }
}

if (!function_exists('hrmV2Money')) {
    function hrmV2Money($amount, bool $allowView = true): string
    {
        if (!$allowView) {
            return '<span class="badge bg-secondary-subtle text-secondary"><i class="fa-solid fa-lock me-1"></i>Confidential</span>';
        }
        return 'TK. ' . number_format((float) ($amount ?? 0), 2);
    }
}

if (!function_exists('hrmV2DateTime')) {
    function hrmV2DateTime(?string $dt): string
    {
        if (empty($dt) || $dt === '0000-00-00 00:00:00' || $dt === '0000-00-00') {
            return '—';
        }
        $ts = strtotime($dt);
        return $ts ? date('d M, Y h:i A', $ts) : hrmV2E($dt);
    }
}

if (!function_exists('hrmV2Date')) {
    function hrmV2Date(?string $dt): string
    {
        if (empty($dt) || $dt === '0000-00-00') {
            return '—';
        }
        $ts = strtotime($dt);
        return $ts ? date('d M, Y', $ts) : hrmV2E($dt);
    }
}

if (!function_exists('hrmV2StatusBadge')) {
    function hrmV2StatusBadge(?string $status): string
    {
        $s = trim((string) ($status ?? 'Pending'));
        $low = strtolower($s);
        $cls = 'bg-secondary';
        if (in_array($low, ['approved', 'active', 'present', 'paid', 'disbursed', 'completed', 'resolved', 'cleared', 'joined', 'published', 'hired', 'on time', 'closed'], true)) {
            $cls = 'bg-success';
        } elseif (in_array($low, ['pending', 'draft', 'in progress', 'initiated', 'pending offer', 'open', 'submitted', 'under review', 'interview'], true)) {
            $cls = 'bg-warning text-dark';
        } elseif (in_array($low, ['rejected', 'absent', 'inactive', 'cancelled', 'terminated', 'overdue', 'late', 'hold'], true)) {
            $cls = 'bg-danger';
        } elseif (in_array($low, ['leave', 'half day', 'off day', 'holiday', 'offer sent', 'shortlisted'], true)) {
            $cls = 'bg-info text-dark';
        }
        return '<span class="badge ' . $cls . '">' . hrmV2E($s) . '</span>';
    }
}

if (!function_exists('hrmV2RenderApprovalTrail')) {
    /**
     * Compact Approval Audit Trail cell (latest approver + timestamp + modal button for full history)
     */
    function hrmV2RenderApprovalTrail(array $steps, string $modalId): string
    {
        $acted = array_values(array_filter($steps, fn($s) => !empty($s['actor']) || !empty($s['acted_at'])));
        if (empty($acted)) {
            return '<span class="text-muted small">Awaiting approval</span>';
        }
        $latest = end($acted);
        $moreCount = count($acted) - 1;
        $html = '<div class="small lh-sm">';
        $html .= '<div class="fw-semibold text-dark">' . hrmV2E($latest['actor'] ?: 'System') . '</div>';
        $html .= '<div class="text-muted" style="font-size:11px;">' . hrmV2E($latest['stage'] ?? 'Approved') . ' &bull; ' . hrmV2DateTime($latest['acted_at'] ?? null) . '</div>';
        if ($moreCount > 0) {
            $json = hrmV2E(json_encode($acted));
            $html .= '<button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size:11px;" onclick=\'hrmV2ShowTrailModal(' . json_encode($acted) . ')\'>View More (+' . $moreCount . ')</button>';
        }
        $html .= '</div>';
        return $html;
    }
}

if (!function_exists('hrmV2GenerateSmartEmployeeCode')) {
    function hrmV2GenerateSmartEmployeeCode(mysqli $db, int $branchId, int $deptId, ?string $joiningDate, bool $consume = false): string
    {
        $yr = !empty($joiningDate) ? date('y', strtotime($joiningDate)) : date('y');
        $bCode = str_pad((string) max(1, $branchId % 100), 2, '0', STR_PAD_LEFT);
        $dCode = str_pad((string) max(1, $deptId % 100), 2, '0', STR_PAD_LEFT);
        $prefix = $yr . $bCode . $dCode;

        $stmt = $db->prepare("SELECT last_sequence FROM hrm_employee_id_sequences WHERE prefix_key = ? LIMIT 1");
        $stmt->bind_param('s', $prefix);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $nextSeq = (int) ($row['last_sequence'] ?? 0) + 1;
        if ($consume) {
            if ($row) {
                $upd = $db->prepare("UPDATE hrm_employee_id_sequences SET last_sequence = ? WHERE prefix_key = ?");
                $upd->bind_param('is', $nextSeq, $prefix);
                $upd->execute();
                $upd->close();
            } else {
                $ins = $db->prepare("INSERT INTO hrm_employee_id_sequences (prefix_key, last_sequence) VALUES (?, ?)");
                $ins->bind_param('si', $prefix, $nextSeq);
                $ins->execute();
                $ins->close();
            }
        }

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
