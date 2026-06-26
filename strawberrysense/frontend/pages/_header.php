<?php
/**
 * Shared header + sidebar navigation include.
 * Usage: set $page_title and $active_page before including this file.
 */
$active_page = $active_page ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title ?? 'StrawberrySense'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/strawberrysense/frontend/css/style.css" rel="stylesheet">
</head>
<body>
<div class="d-flex">
    <nav class="sidebar p-3" style="width:240px;">
        <div class="d-flex align-items-center mb-4 mt-2">
            <span class="brand-icon me-2">🍓</span>
            <div>
                <div class="fw-bold" style="color:var(--strawberry-red)">StrawberrySense</div>
                <div class="small text-muted">Decision Support System</div>
            </div>
        </div>
        <ul class="nav nav-pills flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo $active_page === 'dashboard' ? 'active' : ''; ?>" href="/strawberrysense/frontend/pages/dashboard.php">
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $active_page === 'irrigation' ? 'active' : ''; ?>" href="/strawberrysense/frontend/pages/irrigation.php">
                    <i class="bi bi-droplet-fill me-2"></i> Irrigation
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $active_page === 'fertigation' ? 'active' : ''; ?>" href="/strawberrysense/frontend/pages/fertigation.php">
                    <i class="bi bi-flower3 me-2"></i> Fertigation
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $active_page === 'anomaly' ? 'active' : ''; ?>" href="/strawberrysense/frontend/pages/anomaly.php">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> Anomaly Detection
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $active_page === 'analytics' ? 'active' : ''; ?>" href="/strawberrysense/frontend/pages/analytics.php">
                    <i class="bi bi-graph-up me-2"></i> Analytics
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $active_page === 'data_input' ? 'active' : ''; ?>" href="/strawberrysense/frontend/pages/data_input.php">
                    <i class="bi bi-pencil-square me-2"></i> Data Input
                </a>
            </li>
            <li class="nav-item mt-4">
                <a class="nav-link text-muted" href="/strawberrysense/frontend/pages/login.php?logout=1">
                    <i class="bi bi-box-arrow-right me-2"></i> Logout
                </a>
            </li>
        </ul>
    </nav>
    <main class="flex-grow-1 p-4">
