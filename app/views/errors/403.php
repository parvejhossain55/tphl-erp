<?php
$baseUrl = $GLOBALS['base_url'] ?? '/TPHL-ERP';
$dashboardRoute = function_exists('getRoleDashboardRoute') ? getRoleDashboardRoute() : 'employee-dashboard';
$dashboardUrl = rtrim($baseUrl, '/') . '/' . ltrim($dashboardRoute, '/');
$errorMessage = htmlspecialchars((string) ($deniedMessage ?? 'You do not have permission to access this resource.'), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Forbidden — Access Denied</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #f4f6f9;
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            max-width: 520px;
            width: 100%;
            padding: 36px 32px;
            text-align: center;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 68px;
            height: 68px;
            border-radius: 50%;
            background: #fef2f2;
            color: #dc2626;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 18px;
            border: 2px solid #fecaca;
        }
        .code {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #dc2626;
            margin-bottom: 6px;
        }
        h1 {
            font-size: 24px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 10px;
        }
        p {
            font-size: 14px;
            line-height: 1.6;
            color: #475569;
            margin-bottom: 24px;
        }
        .actions {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease;
        }
        .btn-primary {
            background: #2563eb;
            color: #ffffff;
            border: 1px solid #2563eb;
        }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-secondary {
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
        }
        .btn-secondary:hover { background: #f1f5f9; }
    </style>
</head>
<body>
    <div class="card">
        <div class="badge">403</div>
        <div class="code">HTTP 403 Forbidden</div>
        <h1>Access Denied</h1>
        <p><?= $errorMessage ?></p>

        <div class="actions">
            <a href="<?= htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary">Go to My Dashboard</a>
            <a href="javascript:history.back()" class="btn btn-secondary">&larr; Go Back</a>
        </div>
    </div>
</body>
</html>
