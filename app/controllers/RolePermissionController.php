<?php
class RolePermissionController extends Controller
{
    protected $permissionModel;
    protected $roleModel;
    public function __construct($db = null)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        if ($userId <= 0) {
            header("Location: {$GLOBALS['base_url']}/admin-login");
            exit;
        }
        $roleId = (int) ($_SESSION['user']['role_id'] ?? 0);
        $secRoleId = (int) ($_SESSION['user']['secondary_role_id'] ?? 0);
        $allowed = in_array($roleId, [1, 3], true)
            || in_array($secRoleId, [1, 3], true)
            || ($roleId !== 9 && function_exists('hasPermission') && hasPermission('role & permission'));
        if (!$allowed) {
            AuthMiddleware::logUnauthorized($GLOBALS['route'] ?? 'role-permissions', 'RolePermissionController', ['permissions' => ['role & permission']], 'forbidden_controller');
            AuthMiddleware::deny403('Access Denied: You do not have permission to manage roles & permissions.');
        }

        $this->permissionModel = new Permission($db);
        $this->roleModel = new Role($db);
        if ($db && file_exists(__DIR__ . '/../models/AuditReportModel.php')) {
            require_once __DIR__ . '/../models/AuditReportModel.php';
            (new AuditReportModel($db))->ensurePermissionsExist();
        }
    }
  // List all permissions
    public function index()
    {
        $roles = $this->roleModel->getRolesWithPermissions();
        $permissions = $this->permissionModel->getAll();
        $this->view("permissions/role-permission-list", [
            "current_route" => "role-permissions",
            "active" => "role-permissions",
            "page_title" => "Permissions List",
            "show_breadcrumb" => true,
            "permissions" => $permissions,
            "roles" => $roles,
        ]);

          
    }

    /**
     * Auto-discover all route controllers grouped by module route file so Admin can
     * map any permission (including newly created ones) to controllers without editing PHP.
     */
    private function getAvailableControllersGrouped(): array
    {
        $root = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
        $files = [
            'Core & Admin'       => $root . '/app/routes/web.php',
            'CRM, Sales & CED'   => $root . '/app/routes/crm.php',
            'HRM & Payroll'      => $root . '/app/routes/hrm.php',
            'Accounts & Finance' => $root . '/app/routes/accounts.php',
            'Construction'       => $root . '/app/routes/construction.php',
        ];
        $skip = ['LoginController', 'SwitchRoleController'];

        $groups = [];
        $seen = [];
        foreach ($files as $label => $filePath) {
            if (!is_file($filePath)) {
                continue;
            }
            $routes = require $filePath;
            if (!is_array($routes)) {
                continue;
            }
            $ctrls = [];
            foreach ($routes as $info) {
                $c = (string) ($info['controller'] ?? '');
                if ($c === '' || in_array($c, $skip, true) || isset($seen[$c])) {
                    continue;
                }
                $seen[$c] = true;
                $ctrls[] = $c;
            }
            sort($ctrls);
            if (!empty($ctrls)) {
                $groups[$label] = $ctrls;
            }
        }
        return $groups;
    }

    /**
     * Reverse map of built-in route_permissions.php permissions => controller list (lowercase keys)
     * so Admin can see which controllers already honor a permission name.
     */
    private function getBuiltInPermissionControllers(): array
    {
        $policy = AuthMiddleware::getPolicy();
        $map = [];
        foreach ($policy['controller_rules'] ?? [] as $controller => $rule) {
            foreach ($rule['permissions'] ?? [] as $permName) {
                $key = strtolower(trim((string) $permName));
                if ($key !== '') {
                    $map[$key][$controller] = true;
                }
            }
        }
        foreach ($policy['action_rules'] ?? [] as $actionKey => $rule) {
            $controller = explode('@', (string) $actionKey)[0];
            foreach ($rule['permissions'] ?? [] as $permName) {
                $key = strtolower(trim((string) $permName));
                if ($key !== '' && $controller !== '') {
                    $map[$key][$controller] = true;
                }
            }
        }
        $result = [];
        foreach ($map as $k => $set) {
            $list = array_keys($set);
            sort($list);
            $result[$k] = $list;
        }
        return $result;
    }

    // Show permission list & controller mapping page
    public function permission()
    {
        $permissions = $this->permissionModel->getAllWithControllers();
        $controllerGroups = $this->getAvailableControllersGrouped();
        $builtInMap = $this->getBuiltInPermissionControllers();

        $this->view("permissions/permissions", [
            "current_route"    => "permissions",
            "active"           => "permissions",
            "page_title"       => "Permissions Management",
            "show_breadcrumb"  => true,
            "permissions"      => $permissions,
            "controllerGroups" => $controllerGroups,
            "builtInMap"       => $builtInMap,
        ]);
    }

    // Handle create submission
    public function store()
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            setError('Permission name is required.');
            header("Location: {$GLOBALS['base_url']}/permissions");
            exit;
        }

        $data = [
            'name'        => $name,
            'status'      => isset($_POST['status']) ? (int) $_POST['status'] : 1,
            'created_by'  => $_SESSION['user']['id'] ?? null,
            'controllers' => is_array($_POST['controllers'] ?? null) ? $_POST['controllers'] : [],
        ];

        $result = $this->permissionModel->create($data);

        if ($result) {
            AuthMiddleware::bumpGlobalVersion();
            setSuccess('Permission created successfully.');
        } else {
            setError('Failed to create permission.');
        }

        header("Location: {$GLOBALS['base_url']}/permissions");
        exit;
    }

    // Show edit form
    public function edit($id)
    {
        $permission = $this->permissionModel->getById($id);
        $this->view("permissions/edit", [
            "current_route"   => "edit-permission",
            "active"          => "edit-permission",
            "page_title"      => "Edit Permission",
            "show_breadcrumb" => true,
            "permission"      => $permission
        ]);
    }

    // Handle update submission
    public function update()
    {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($id <= 0 || $name === '') {
            setError('Invalid permission data.');
            header("Location: {$GLOBALS['base_url']}/permissions");
            exit;
        }

        $data = [
            'id'          => $id,
            'name'        => $name,
            'status'      => isset($_POST['status']) ? intval($_POST['status']) : 0,
            'created_by'  => $_SESSION['user']['id'] ?? null,
            'controllers' => is_array($_POST['controllers'] ?? null) ? $_POST['controllers'] : [],
        ];

        if ($this->permissionModel->update($data)) {
            AuthMiddleware::bumpGlobalVersion();
            setSuccess("Permission updated successfully.");
        } else {
            setError("Failed to update permission.");
        }

        header("Location: {$GLOBALS['base_url']}/permissions");
        exit;
    }

    // Delete permission
    public function delete()
    {
        $id = (int) ($_POST['id'] ?? 0);
        if ($this->permissionModel->delete($id)) {
            AuthMiddleware::bumpGlobalVersion();
            setSuccess("Permission deleted successfully.");
        } else {
            setError("Error deleting permission.");
        }
        header("Location: {$GLOBALS['base_url']}/permissions");
        exit;
    }

    
}
