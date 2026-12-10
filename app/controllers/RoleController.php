<?php
class RoleController extends Controller
{
    protected $roleModel;
    protected $permissionModel;

    public function __construct($db)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = (int)($_SESSION['user']['id'] ?? 0);
        if ($userId <= 0) {
            header("Location: {$GLOBALS['base_url']}/admin-login");
            exit;
        }
        $roleId = (int)($_SESSION['user']['role_id'] ?? 0);
        $secRoleId = (int)($_SESSION['user']['secondary_role_id'] ?? 0);
        $allowed = in_array($roleId, [1, 3], true)
            || in_array($secRoleId, [1, 3], true)
            || ($roleId !== 9 && function_exists('hasPermission') && hasPermission('role & permission'));
        if (!$allowed) {
            http_response_code(403);
            if (function_exists('setError')) {
                setError("Access Denied: You do not have permission to manage roles & permissions.");
            }
            header("Location: {$GLOBALS['base_url']}/my-profile");
            exit;
        }

        $this->roleModel = new Role($db);
        $this->permissionModel = new Permission($db);
    }

    // List all roles

    public function index()
    {
        $roles = $this->roleModel->getRolesWithPermissions();
        $permissions = $this->permissionModel->getAll();

        $this->view("permissions/role-permission-list", [
            "roles" => $roles,
            "permissions" => $permissions,
            "page_title" => "Roles Management",
        ]);
    }
    // Show create role form

    // Handle create role form submission
    public function store($data = [])
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            if (function_exists('setError')) {
                setError("Role name is required.");
            }
            header("Location: {$GLOBALS['base_url']}/role-permissions");
            exit;
        }

        $data = [
            'name'           => $name,
            'is_strict_rbac' => array_key_exists('is_strict_rbac', $_POST) ? (!empty($_POST['is_strict_rbac']) ? 1 : 0) : 1,
            'permissions'    => is_array($_POST['permissions'] ?? null) ? $_POST['permissions'] : [],
        ];

        $newRoleId = $this->roleModel->create($data);
        if ($newRoleId) {
            AuthMiddleware::bumpGlobalVersion();
            if (function_exists('setSuccess')) {
                setSuccess("Role created successfully.");
            }
        } else {
            if (function_exists('setError')) {
                setError("Error creating role.");
            }
        }
        header("Location: {$GLOBALS['base_url']}/role-permissions");
        exit;
    }

    public function edit()
    {
        $id = (int) ($_GET['id'] ?? 0);
        if (!$id) {
            header("Location: {$GLOBALS['base_url']}/role-permissions");
            exit;
        }

        $role = $this->roleModel->getRoleById($id); // role + permissions
        $permissions = $this->permissionModel->getAll(); // all permissions
        $roles = $this->roleModel->getRolesWithPermissions(); // for table listing

        $this->view("permissions/role-permission-list", [
            "roles" => $roles,
            "role_edit" => $role,
            "permissions" => $permissions,
            "page_title" => "Edit Role",
        ]);
    }

    // Handle update form submission
    public function update()
    {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($id <= 0 || $name === '') {
            if (function_exists('setError')) {
                setError("Invalid role data.");
            }
            header("Location: {$GLOBALS['base_url']}/role-permissions");
            exit;
        }

        $data = [
            'id'             => $id,
            'name'           => $name,
            'is_strict_rbac' => ($id === 1) ? 0 : (!empty($_POST['is_strict_rbac']) ? 1 : 0),
            'permissions'    => is_array($_POST['permissions'] ?? null) ? $_POST['permissions'] : [],
        ];

        if ($this->roleModel->update($data)) {
            AuthMiddleware::bumpRoleVersion($id);
            if (function_exists('setSuccess')) {
                setSuccess("Role updated successfully.");
            }
        } else {
            if (function_exists('setError')) {
                setError("Failed to update role.");
            }
        }
        header("Location: {$GLOBALS['base_url']}/role-permissions");
        exit;
    }
}
