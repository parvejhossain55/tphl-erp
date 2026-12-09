<?php

class Permission extends Model
{
     public function __construct($db = null)
    {
        parent::__construct($db); 
    }
    // Get all permissions
    public function getAll()
    {
        $stmt = $this->db->prepare("SELECT * FROM permissions ORDER BY name ASC");
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Get all permissions with their dynamically mapped controllers from permission_controllers
    public function getAllWithControllers(): array
    {
        $permissions = $this->getAll();
        $map = [];

        $res = @$this->db->query("SELECT permission_id, controller_name FROM permission_controllers ORDER BY controller_name ASC");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $pid = (int) $row['permission_id'];
                $map[$pid][] = $row['controller_name'];
            }
            $res->free();
        }

        foreach ($permissions as &$perm) {
            $pid = (int) ($perm['id'] ?? 0);
            $perm['controllers'] = $map[$pid] ?? [];
        }
        unset($perm);

        return $permissions;
    }

    // Sync mapped controller names for a permission in permission_controllers
    public function syncControllers(int $permissionId, array $controllers): void
    {
        if ($permissionId <= 0) {
            return;
        }

        $del = @$this->db->prepare("DELETE FROM permission_controllers WHERE permission_id = ?");
        if (!$del) {
            return;
        }
        $del->bind_param("i", $permissionId);
        $del->execute();
        $del->close();

        $clean = array_values(array_unique(array_filter(
            array_map(fn($c) => trim((string) $c), $controllers),
            fn($c) => $c !== '' && strlen($c) <= 150
        )));

        if (empty($clean)) {
            return;
        }

        $ins = @$this->db->prepare("INSERT IGNORE INTO permission_controllers (permission_id, controller_name) VALUES (?, ?)");
        if (!$ins) {
            return;
        }
        foreach ($clean as $controllerName) {
            $ins->bind_param("is", $permissionId, $controllerName);
            $ins->execute();
        }
        $ins->close();
    }

    // Get single permission
    public function getById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM permissions WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    // Create permission + optional mapped controllers
    public function create($data)
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            return false;
        }
        $status = (int) ($data['status'] ?? 1);
        $createdBy = isset($data['created_by']) ? (int) $data['created_by'] : 0;

        $stmt = $this->db->prepare(
            "INSERT INTO permissions (name, status, created_by) VALUES (?, ?, ?)"
        );

        if (!$stmt) {
            error_log("Permission::create prepare failed: " . $this->db->error);
            return false;
        }

        $stmt->bind_param("sii", $name, $status, $createdBy);
        if (!$stmt->execute()) {
            error_log("Permission::create execute failed: " . $stmt->error);
            $stmt->close();
            return false;
        }

        $newId = (int) $this->db->insert_id;
        $stmt->close();

        if ($newId > 0 && isset($data['controllers']) && is_array($data['controllers'])) {
            $this->syncControllers($newId, $data['controllers']);
        }

        return $newId;
    }

    // Update permission + mapped controllers
    public function update($data)
    {
        $id = (int) ($data['id'] ?? 0);
        $name = trim((string) ($data['name'] ?? ''));
        if ($id <= 0 || $name === '') {
            return false;
        }
        $status = (int) ($data['status'] ?? 0);
        $createdBy = isset($data['created_by']) ? (int) $data['created_by'] : 0;

        $stmt = $this->db->prepare("
            UPDATE permissions 
            SET name = ?, status = ?, created_by = ?
            WHERE id = ?
        ");

        if (!$stmt) {
            error_log("Permission::update prepare failed: " . $this->db->error);
            return false;
        }

        $stmt->bind_param("siii", $name, $status, $createdBy, $id);
        $ok = $stmt->execute();
        $stmt->close();

        if ($ok && array_key_exists('controllers', $data) && is_array($data['controllers'])) {
            $this->syncControllers($id, $data['controllers']);
        }

        return $ok;
    }

    // Delete permission + mappings
    public function delete($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            return false;
        }

        $stmt0 = @$this->db->prepare("DELETE FROM permission_controllers WHERE permission_id = ?");
        if ($stmt0) {
            $stmt0->bind_param("i", $id);
            $stmt0->execute();
            $stmt0->close();
        }

        $stmt1 = $this->db->prepare("DELETE FROM role_permissions WHERE permission_id = ?");
        if ($stmt1) {
            $stmt1->bind_param("i", $id);
            $stmt1->execute();
            $stmt1->close();
        }

        $stmt2 = $this->db->prepare("DELETE FROM permissions WHERE id = ?");
        if (!$stmt2) {
            return false;
        }
        $stmt2->bind_param("i", $id);
        $ok = $stmt2->execute();
        $stmt2->close();

        return $ok;
    }

}
