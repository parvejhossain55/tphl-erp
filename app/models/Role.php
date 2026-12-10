<?php

class Role extends Model
{
    protected $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    // Get all roles
    public function getAll()
    {
        $stmt = $this->db->prepare("SELECT * FROM roles ORDER BY id DESC");
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    public function getAllFilterRole()
    {
        $stmt = $this->db->prepare("SELECT * FROM roles 
WHERE id NOT IN (1,3)
ORDER BY id DESC;");
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Create a new role (defaults to strict permission-only enforcement)
    public function create($data)
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            return false;
        }
        $isStrict = isset($data['is_strict_rbac']) ? ((int) $data['is_strict_rbac'] ? 1 : 0) : 1;

        $this->db->begin_transaction();

        try {
            $stmt = @$this->db->prepare("INSERT INTO roles (name, is_strict_rbac) VALUES (?, ?)");
            if ($stmt) {
                $stmt->bind_param("si", $name, $isStrict);
            } else {
                $stmt = $this->db->prepare("INSERT INTO roles (name) VALUES (?)");
                if (!$stmt) throw new Exception($this->db->error);
                $stmt->bind_param("s", $name);
            }
            if (!$stmt->execute()) throw new Exception($stmt->error);

            $role_id = (int) $this->db->insert_id;
            $stmt->close();

            // Insert role permissions
            if (!empty($data['permissions']) && is_array($data['permissions'])) {
                $stmt_perm = $this->db->prepare(
                    "INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)"
                );
                if (!$stmt_perm) throw new Exception($this->db->error);

                $permIds = array_unique(array_filter(array_map('intval', $data['permissions']), fn($v) => $v > 0));
                foreach ($permIds as $perm_id) {
                    $stmt_perm->bind_param("ii", $role_id, $perm_id);
                    if (!$stmt_perm->execute()) throw new Exception($stmt_perm->error);
                }
                $stmt_perm->close();
            }

            $this->db->commit();
            return $role_id;
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Role::create error: " . $e->getMessage());
            return false;
        }
    }

    public function getRolesWithPermissions()
    {
        $sql = "
        SELECT r.id AS role_id, r.name AS role_name, COALESCE(r.is_strict_rbac, 0) AS is_strict_rbac,
               rp.permission_id, p.name AS permission_name
        FROM roles r
        LEFT JOIN role_permissions rp ON r.id = rp.role_id
        LEFT JOIN permissions p ON rp.permission_id = p.id
        ORDER BY r.id ASC
    ";

        $res = @$this->db->query($sql);
        if (!$res) {
            $sqlFallback = "
            SELECT r.id AS role_id, r.name AS role_name, 0 AS is_strict_rbac,
                   rp.permission_id, p.name AS permission_name
            FROM roles r
            LEFT JOIN role_permissions rp ON r.id = rp.role_id
            LEFT JOIN permissions p ON rp.permission_id = p.id
            ORDER BY r.id ASC
        ";
            $res = $this->db->query($sqlFallback);
        }

        $result = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

        $roles = [];
        foreach ($result as $row) {
            $id = (int) $row['role_id'];
            if (!isset($roles[$id])) {
                $roles[$id] = [
                    'role_id'        => $id,
                    'role_name'      => $row['role_name'],
                    'is_strict_rbac' => (int) ($row['is_strict_rbac'] ?? 0),
                    'permissions'    => [] // store permission IDs
                ];
            }
            if ($row['permission_id']) {
                $roles[$id]['permissions'][] = (int) $row['permission_id'];
            }
        }
        return $roles;
    }

    // Update role name, strict mode, and permissions
    public function update($data)
    {
        $id = (int) ($data['id'] ?? 0);
        $name = trim((string) ($data['name'] ?? ''));
        if ($id <= 0 || $name === '') {
            return false;
        }
        // Super Admin (Role 1) is never locked by strict mode
        $isStrict = ($id === 1) ? 0 : ((int) ($data['is_strict_rbac'] ?? 0) ? 1 : 0);

        $this->db->begin_transaction();

        try {
            $stmt = @$this->db->prepare("UPDATE roles SET name = ?, is_strict_rbac = ? WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("sii", $name, $isStrict, $id);
            } else {
                $stmt = $this->db->prepare("UPDATE roles SET name = ? WHERE id = ?");
                if (!$stmt) throw new Exception($this->db->error);
                $stmt->bind_param("si", $name, $id);
            }
            if (!$stmt->execute()) throw new Exception($stmt->error);
            $stmt->close();

            // Delete old permissions
            $del = $this->db->prepare("DELETE FROM role_permissions WHERE role_id = ?");
            if (!$del) throw new Exception($this->db->error);
            $del->bind_param("i", $id);
            if (!$del->execute()) throw new Exception($del->error);
            $del->close();

            // Insert new permissions
            if (!empty($data['permissions']) && is_array($data['permissions'])) {
                $stmt_perm = $this->db->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
                if (!$stmt_perm) throw new Exception($this->db->error);

                $permIds = array_unique(array_filter(array_map('intval', $data['permissions']), fn($v) => $v > 0));
                foreach ($permIds as $perm_id) {
                    $stmt_perm->bind_param("ii", $id, $perm_id);
                    if (!$stmt_perm->execute()) throw new Exception($stmt_perm->error);
                }
                $stmt_perm->close();
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Role::update error: " . $e->getMessage());
            return false;
        }
    }

    // Get single role with its permissions
    public function getRoleById($id)
    {
        $sql = "
            SELECT r.id AS role_id, r.name AS role_name, COALESCE(r.is_strict_rbac, 0) AS is_strict_rbac, rp.permission_id
            FROM roles r
            LEFT JOIN role_permissions rp ON r.id = rp.role_id
            WHERE r.id = ?
        ";
        $stmt = @$this->db->prepare($sql);
        if (!$stmt) {
            $sqlFallback = "
                SELECT r.id AS role_id, r.name AS role_name, 0 AS is_strict_rbac, rp.permission_id
                FROM roles r
                LEFT JOIN role_permissions rp ON r.id = rp.role_id
                WHERE r.id = ?
            ";
            $stmt = $this->db->prepare($sqlFallback);
        }
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        if (empty($result)) return null;

        $role = [
            "id"             => (int) $result[0]['role_id'],
            "name"           => $result[0]['role_name'],
            "is_strict_rbac" => (int) ($result[0]['is_strict_rbac'] ?? 0),
            "permissions"    => []
        ];

        foreach ($result as $row) {
            if ($row['permission_id']) {
                $role['permissions'][] = (int) $row['permission_id'];
            }
        }

        return $role;
    }




    // Get role with its permissions

}
