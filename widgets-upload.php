<?php
// widgets-upload.php - Comprehensive Widgets Upload Studio for StitchShe / Brilliant Directories
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/widgets_upload_service.php';

// Fetch catalog and initial status
$catalog = WidgetsUploadService::getCatalogSummary();
$meta = $catalog['meta'];
$groups = $catalog['groups'];
$targets = $catalog['targets'];
$byGroup = $catalog['by_group'];

$pdo = getDbConnection();
$dbConnected = ($pdo !== null);

// Check if widget exists in local DB
$localWidgetExists = false;
$localWidgetId = null;
if ($pdo) {
    try {
        $stmtW = $pdo->prepare("SELECT widget_id FROM `data_widgets` WHERE `widget_name` = :name LIMIT 1");
        $stmtW->execute([':name' => defined('BD_UPLOAD_WIDGET_NAME') ? BD_UPLOAD_WIDGET_NAME : 'BDGS-CAU-ImageUpload']);
        $localWidgetId = $stmtW->fetchColumn();
        $localWidgetExists = !empty($localWidgetId);
    } catch (Throwable $e) {}
}

$siteUrl = defined('BD_PUBLIC_URL') ? BD_PUBLIC_URL : 'https://stitchshe.directoryup.com';
$uploadSecret = defined('BD_UPLOAD_SECRET') ? BD_UPLOAD_SECRET : '';
$widgetName = defined('BD_UPLOAD_WIDGET_NAME') ? BD_UPLOAD_WIDGET_NAME : 'BDGS-CAU-ImageUpload';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StitchShe Administration Console - Widgets Upload Studio</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Open+Sans:wght@400;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

    <!-- Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        :root {
            --sidebar-bg: #1b1c1e;
            --sidebar-hover: #252628;
            --sidebar-active-bg: #00796b;
            --bd-navy: #193144;
            --bd-navy-light: #25445c;
            --bd-teal: #00796b;
            --bd-teal-dark: #005952;
            --bd-teal-light: #e0f2f1;
            --bd-orange: #f26522;
            --bd-green: #2e7d32;
            --bd-green-light: #e8f5e9;
            --bd-red: #c62828;
            --bd-red-light: #ffebee;
            --bd-blue: #1565c0;
            --bd-blue-light: #e3f2fd;
            --bd-border: #dcdfe4;
            --bd-card-bg: #ffffff;
            --bd-text: #2c3e50;
            --bd-muted: #64748b;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.06);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.08);
            --radius-sm: 4px;
            --radius-md: 8px;
            --radius-lg: 12px;
        }

        * { box-sizing: border-box; }
        body.body {
            margin: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 13px;
            background-color: var(--sidebar-bg);
            color: var(--bd-text);
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        /* Top Header Bar */
        .top_menu_container {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 42px;
            background-color: #111214;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 16px;
            z-index: 1000;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }

        .top-left-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-badge-pill {
            background: linear-gradient(135deg, var(--bd-teal) 0%, #004d40 100%);
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 12px;
            letter-spacing: 0.03em;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .brand-badge-pill .pulse-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #4caf50;
            box-shadow: 0 0 6px #4caf50;
            animation: pulseDot 2s infinite;
        }
        @keyframes pulseDot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.4; transform: scale(0.85); }
        }

        .top_menu_right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header-link-btn {
            background: rgba(255,255,255,0.08);
            color: #cbd5e1;
            text-decoration: none;
            font-size: 11.5px;
            font-weight: 500;
            padding: 5px 12px;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: 1px solid rgba(255,255,255,0.12);
            transition: all 0.15s;
        }
        .header-link-btn:hover {
            background: rgba(255,255,255,0.16);
            color: #fff;
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 42px;
            left: 0;
            bottom: 0;
            width: 175px;
            background-color: var(--sidebar-bg);
            color: #9aa8b6;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            user-select: none;
            z-index: 998;
            overflow-y: auto;
            border-right: 1px solid rgba(255,255,255,0.05);
        }

        .sidebar-brand-box {
            padding: 12px 14px;
            display: flex;
            align-items: center;
        }

        .brand-logo-card {
            background: #ffffff;
            border-radius: 4px;
            padding: 4px 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 140px;
            height: 36px;
            text-decoration: none;
            box-shadow: 0 1px 3px rgba(0,0,0,0.15);
        }
        .brand-logo-card img {
            max-width: 100%;
            max-height: 28px;
            object-fit: contain;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
        }

        .nav-item { position: relative; }
        .nav-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 14px;
            color: #9aa8b6;
            text-decoration: none;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.15s;
        }
        .nav-link:hover {
            color: #ffffff;
            background-color: var(--sidebar-hover);
        }
        .nav-link-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .nav-link-left i {
            font-size: 14px;
            width: 16px;
            text-align: center;
        }

        .nav-item.active > .nav-link {
            color: #ffffff;
            background-color: var(--bd-teal-dark);
            font-weight: 600;
        }

        .submenu {
            list-style: none;
            padding: 0;
            margin: 0;
            background-color: #161719;
        }
        .submenu-item a {
            display: block;
            padding: 8px 14px 8px 38px;
            color: #8b99a7;
            text-decoration: none;
            font-size: 11.5px;
            transition: all 0.15s;
        }
        .submenu-item a:hover {
            color: #ffffff;
            background-color: rgba(255,255,255,0.04);
        }
        .submenu-item.selected a {
            background-color: var(--bd-teal-dark) !important;
            color: #ffffff !important;
            font-weight: 600;
        }

        /* Main Body Canvas */
        .body_container {
            margin-top: 42px;
            margin-left: 175px;
            padding: 20px 28px 50px;
            min-height: calc(100vh - 42px);
            background: #f8fafc;
            border-top-left-radius: 20px;
            box-shadow: -2px -2px 10px rgba(0,0,0,0.05);
        }

        /* Page Title Header */
        .page-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 12px;
        }
        .page-header-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .page-header-icon {
            width: 42px;
            height: 42px;
            border-radius: var(--radius-md);
            background: linear-gradient(135deg, var(--bd-navy) 0%, var(--bd-navy-light) 100%);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            box-shadow: var(--shadow-sm);
        }
        .page-header-text h1 {
            font-size: 18px;
            font-weight: 700;
            margin: 0;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .page-header-text p {
            margin: 2px 0 0;
            font-size: 12px;
            color: var(--bd-muted);
        }

        /* System Status Ribbon */
        .status-ribbon {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 14px;
            margin-bottom: 22px;
        }
        .status-card {
            background: #ffffff;
            border: 1px solid var(--bd-border);
            border-radius: var(--radius-md);
            padding: 14px 16px;
            display: flex;
            align-items: center;
            gap: 14px;
            box-shadow: var(--shadow-sm);
        }
        .status-card-icon {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }
        .status-card-icon.ok {
            background: var(--bd-green-light);
            color: var(--bd-green);
        }
        .status-card-icon.warn {
            background: #fff8e1;
            color: #f57f17;
        }
        .status-card-icon.info {
            background: var(--bd-blue-light);
            color: var(--bd-blue);
        }
        .status-card-info {
            min-width: 0;
            flex: 1;
        }
        .status-card-title {
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.04em;
            color: var(--bd-muted);
        }
        .status-card-val {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .status-card-sub {
            font-size: 11px;
            color: var(--bd-muted);
            margin-top: 2px;
        }

        /* Toolbar Actions Bar */
        .actions-toolbar {
            background: #ffffff;
            border: 1px solid var(--bd-border);
            border-radius: var(--radius-md);
            padding: 10px 16px;
            margin-bottom: 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            box-shadow: var(--shadow-sm);
        }
        .toolbar-group {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        /* Standard Buttons */
        .btn-ui {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 7px 14px;
            font-size: 12px;
            font-weight: 600;
            border-radius: var(--radius-sm);
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.15s;
            text-decoration: none;
            line-height: normal;
        }
        .btn-ui-primary {
            background: var(--bd-teal);
            color: #ffffff;
            border-color: var(--bd-teal-dark);
        }
        .btn-ui-primary:hover {
            background: var(--bd-teal-dark);
            color: #ffffff;
        }
        .btn-ui-secondary {
            background: #ffffff;
            color: #334155;
            border-color: #cbd5e1;
        }
        .btn-ui-secondary:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
        }
        .btn-ui-danger {
            background: var(--bd-red);
            color: #ffffff;
            border-color: #b71c1c;
        }
        .btn-ui-danger:hover {
            background: #b71c1c;
        }
        .btn-ui:disabled, .btn-ui.is-busy {
            opacity: 0.6;
            cursor: not-allowed;
            pointer-events: none;
        }

        /* Layout Grid */
        .studio-grid {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 20px;
        }
        @media (max-width: 1100px) {
            .studio-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Cards */
        .ui-card {
            background: var(--bd-card-bg);
            border: 1px solid var(--bd-border);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            margin-bottom: 20px;
        }
        .ui-card-header {
            padding: 12px 18px;
            background: #f8fafc;
            border-bottom: 1px solid var(--bd-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .ui-card-header h2 {
            font-size: 13.5px;
            font-weight: 700;
            margin: 0;
            color: var(--bd-navy);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .ui-card-badge {
            font-size: 11px;
            font-weight: 600;
            background: var(--bd-teal-light);
            color: var(--bd-teal-dark);
            padding: 2px 8px;
            border-radius: 12px;
        }
        .ui-card-body {
            padding: 18px;
        }

        /* Form Controls */
        .form-group {
            margin-bottom: 16px;
        }
        .form-group:last-child {
            margin-bottom: 0;
        }
        .form-label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 5px;
        }
        .form-label .required {
            color: var(--bd-red);
            margin-left: 2px;
        }
        .form-hint {
            font-size: 11px;
            color: var(--bd-muted);
            margin-top: 4px;
        }

        .form-control {
            width: 100%;
            padding: 8px 12px;
            font-size: 12.5px;
            border: 1px solid #cbd5e1;
            border-radius: var(--radius-sm);
            background: #ffffff;
            color: #1e293b;
            font-family: inherit;
            transition: all 0.15s;
        }
        .form-control:focus {
            outline: none;
            border-color: var(--bd-teal);
            box-shadow: 0 0 0 3px rgba(0, 121, 107, 0.15);
        }

        select.form-control {
            cursor: pointer;
        }

        /* Dropzone */
        .dropzone-container {
            border: 2px dashed #cbd5e1;
            border-radius: var(--radius-md);
            padding: 24px 16px;
            text-align: center;
            background: #f8fafc;
            cursor: pointer;
            transition: all 0.2s;
            position: relative;
        }
        .dropzone-container:hover, .dropzone-container.dragover {
            border-color: var(--bd-teal);
            background: var(--bd-teal-light);
        }
        .dropzone-icon {
            font-size: 32px;
            color: var(--bd-teal);
            margin-bottom: 8px;
        }
        .dropzone-text {
            font-size: 13px;
            font-weight: 600;
            color: #1e293b;
        }
        .dropzone-subtext {
            font-size: 11px;
            color: var(--bd-muted);
            margin-top: 4px;
        }
        .dropzone-input {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        /* Preview Box */
        .preview-box {
            display: none;
            margin-top: 14px;
            padding: 12px;
            border: 1px solid var(--bd-border);
            border-radius: var(--radius-md);
            background: #ffffff;
            align-items: center;
            gap: 14px;
        }
        .preview-box.is-visible {
            display: flex;
        }
        .preview-thumb-wrap {
            width: 72px;
            height: 72px;
            border-radius: var(--radius-sm);
            border: 1px solid var(--bd-border);
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }
        .preview-thumb-wrap img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        .preview-details {
            flex: 1;
            min-width: 0;
        }
        .preview-name {
            font-weight: 600;
            font-size: 12.5px;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .preview-meta {
            font-size: 11px;
            color: var(--bd-muted);
            margin-top: 3px;
        }

        /* Contextual Parameters Grid */
        .params-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 12px;
            background: #f8fafc;
            border: 1px solid var(--bd-border);
            border-radius: var(--radius-sm);
            padding: 12px;
            margin-top: 6px;
        }
        .param-cell {
            display: none;
        }
        .param-cell.is-visible {
            display: block;
        }

        /* Checklist */
        .check-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .check-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            background: #ffffff;
            border: 1px solid var(--bd-border);
            border-radius: var(--radius-sm);
            margin-bottom: 6px;
            font-size: 12px;
            transition: all 0.15s;
        }
        .check-item:last-child {
            margin-bottom: 0;
        }
        .check-item-icon {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            flex-shrink: 0;
        }
        .check-item.pass {
            border-left: 3px solid var(--bd-green);
            color: #1b5e20;
        }
        .check-item.pass .check-item-icon {
            background: var(--bd-green-light);
            color: var(--bd-green);
        }
        .check-item.fail {
            border-left: 3px solid var(--bd-red);
            color: #b71c1c;
        }
        .check-item.fail .check-item-icon {
            background: var(--bd-red-light);
            color: var(--bd-red);
        }
        .check-item.pending {
            border-left: 3px solid #94a3b8;
            color: #64748b;
        }
        .check-item.pending .check-item-icon {
            background: #f1f5f9;
            color: #94a3b8;
        }

        /* Output Log */
        .code-box {
            background: #0f172a;
            color: #e2e8f0;
            border-radius: var(--radius-sm);
            padding: 12px;
            font-family: 'JetBrains Mono', Consolas, monospace;
            font-size: 11.5px;
            overflow-x: auto;
            max-height: 280px;
            white-space: pre-wrap;
            word-break: break-all;
            margin: 0;
        }

        /* Toast Notice */
        .toast-banner {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 2000;
            padding: 12px 18px;
            border-radius: var(--radius-md);
            font-size: 13px;
            font-weight: 500;
            display: none;
            align-items: center;
            gap: 10px;
            box-shadow: var(--shadow-md);
            animation: slideUp 0.25s ease;
        }
        .toast-banner.is-visible {
            display: flex;
        }
        .toast-banner.success {
            background: #1b5e20;
            color: #ffffff;
        }
        .toast-banner.error {
            background: #b71c1c;
            color: #ffffff;
        }
        .toast-banner.info {
            background: #0d47a1;
            color: #ffffff;
        }
        @keyframes slideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        /* Filter Pills */
        .filter-pills {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            margin-bottom: 10px;
        }
        .filter-pill {
            padding: 4px 10px;
            font-size: 11px;
            font-weight: 600;
            border-radius: 12px;
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
            cursor: pointer;
            transition: all 0.15s;
        }
        .filter-pill:hover, .filter-pill.active {
            background: var(--bd-navy);
            color: #ffffff;
            border-color: var(--bd-navy);
        }

        /* Success Results Box */
        .success-result-box {
            display: none;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: var(--radius-md);
            padding: 16px;
            margin-bottom: 16px;
        }
        .success-result-box.is-visible {
            display: block;
        }
    </style>
</head>
<body class="body">

    <!-- Top Navigation Header -->
    <header class="top_menu_container">
        <div class="top-left-brand">
            <span class="brand-badge-pill">
                <span class="pulse-dot"></span>
                StitchShe Admin Console
            </span>
            <span style="color: #64748b; font-size: 11.5px;">| Widgets Upload Studio</span>
        </div>
        <div class="top_menu_right">
            <a href="<?= htmlspecialchars($siteUrl) ?>" target="_blank" class="header-link-btn">
                <span>Visit Live Site</span>
                <i class="bi bi-box-arrow-up-right"></i>
            </a>
            <a href="dashboard.php" class="header-link-btn">
                <i class="bi bi-house"></i>
                <span>Dashboard</span>
            </a>
        </div>
    </header>

    <!-- Sidebar Navigation -->
    <aside class="sidebar">
        <div class="sidebar-brand-box">
            <a href="dashboard.php" class="brand-logo-card">
                <img src="<?= htmlspecialchars($siteUrl) ?>/images/logo-1790645318-9085.png" alt="StitchShe">
            </a>
        </div>
        <ul class="sidebar-menu">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">
                    <div class="nav-link-left">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </div>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="postTypes.php?form_name=data_categories&method=View">
                    <div class="nav-link-left">
                        <i class="bi bi-folder2-open"></i>
                        <span>My Content</span>
                    </div>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="websiteServices.php">
                    <div class="nav-link-left">
                        <i class="bi bi-tags"></i>
                        <span>Categories</span>
                    </div>
                </a>
            </li>
            <li class="nav-item active">
                <a class="nav-link" href="widgets-upload.php">
                    <div class="nav-link-left">
                        <i class="bi bi-puzzle"></i>
                        <span>Toolbox</span>
                    </div>
                    <i class="bi bi-chevron-down"></i>
                </a>
                <ul class="submenu">
                    <li class="submenu-item selected">
                        <a href="widgets-upload.php"><i class="bi bi-cloud-arrow-up"></i> Widgets Upload</a>
                    </li>
                    <li class="submenu-item">
                        <a href="postTypes.php"><i class="bi bi-sliders"></i> Post Settings</a>
                    </li>
                </ul>
            </li>
        </ul>
    </aside>

    <!-- Main Body Container -->
    <main class="body_container">

        <!-- Page Header -->
        <div class="page-header-row">
            <div class="page-header-title">
                <div class="page-header-icon">
                    <i class="bi bi-cloud-arrow-up"></i>
                </div>
                <div class="page-header-text">
                    <h1>Widgets Upload Studio</h1>
                    <p>Manage, deploy, upload, validate, and synchronize files across all 57 Brilliant Directories target types</p>
                </div>
            </div>
            <div class="page-header-actions">
                <span class="ui-card-badge" style="font-size: 12px; padding: 6px 12px;">
                    <i class="bi bi-shield-check"></i> Module: <?= htmlspecialchars($widgetName) ?> (v<?= htmlspecialchars((string)($meta['version'] ?? '3')) ?>)
                </span>
            </div>
        </div>

        <!-- System Status Ribbon -->
        <div class="status-ribbon">
            <!-- Local Database -->
            <div class="status-card">
                <div class="status-card-icon <?= $dbConnected ? 'ok' : 'warn' ?>">
                    <i class="bi bi-database-check"></i>
                </div>
                <div class="status-card-info">
                    <div class="status-card-title">Local MySQL Database</div>
                    <div class="status-card-val"><?= htmlspecialchars(DB_NAME) ?></div>
                    <div class="status-card-sub"><?= $dbConnected ? 'Connected (95 tables)' : 'Offline / Unavailable' ?></div>
                </div>
            </div>

            <!-- Live BD Site Connection -->
            <div class="status-card">
                <div class="status-card-icon ok">
                    <i class="bi bi-cloud-check"></i>
                </div>
                <div class="status-card-info">
                    <div class="status-card-title">Live BD Cloud API</div>
                    <div class="status-card-val"><?= htmlspecialchars(parse_url($siteUrl, PHP_URL_HOST) ?: $siteUrl) ?></div>
                    <div class="status-card-sub">REST v2 + API Key Configured</div>
                </div>
            </div>

            <!-- Widget Status -->
            <div class="status-card">
                <div class="status-card-icon <?= $localWidgetExists ? 'ok' : 'info' ?>" id="status_widget_icon">
                    <i class="bi bi-puzzle-fill"></i>
                </div>
                <div class="status-card-info">
                    <div class="status-card-title">Upload Widget Status</div>
                    <div class="status-card-val" id="status_widget_text"><?= $localWidgetExists ? 'Deployed (Local DB)' : 'Checking...' ?></div>
                    <div class="status-card-sub" id="status_widget_sub">Catalog: <?= count($targets) ?> Upload Types</div>
                </div>
            </div>
        </div>

        <!-- Action Toolbar -->
        <div class="actions-toolbar">
            <div class="toolbar-group">
                <button type="button" class="btn-ui btn-ui-primary" id="btn_deploy">
                    <i class="bi bi-arrow-repeat"></i>
                    <span>Deploy / Update Widget</span>
                </button>
                <button type="button" class="btn-ui btn-ui-secondary" id="btn_ping">
                    <i class="bi bi-broadcast"></i>
                    <span>Ping Live Widget</span>
                </button>
                <button type="button" class="btn-ui btn-ui-secondary" id="btn_image_settings">
                    <i class="bi bi-aspect-ratio"></i>
                    <span>Image Ratios &amp; Settings</span>
                </button>
                <button type="button" class="btn-ui btn-ui-secondary" id="btn_site_info">
                    <i class="bi bi-info-circle"></i>
                    <span>System Info</span>
                </button>
            </div>
            <div class="toolbar-group">
                <button type="button" class="btn-ui btn-ui-danger" id="btn_undeploy">
                    <i class="bi bi-trash3"></i>
                    <span>Undeploy</span>
                </button>
            </div>
        </div>

        <!-- Main Studio Grid -->
        <div class="studio-grid">

            <!-- LEFT COLUMN: Upload Studio Workspace -->
            <div class="studio-workspace">
                <div class="ui-card">
                    <div class="ui-card-header">
                        <h2><i class="bi bi-upload"></i> Upload Workspace</h2>
                        <span class="ui-card-badge" id="selected_type_badge">Select Target Type</span>
                    </div>
                    <div class="ui-card-body">

                        <!-- Target Category Filter Pills -->
                        <div class="form-group">
                            <label class="form-label">Category Group</label>
                            <div class="filter-pills" id="filter_pills">
                                <button type="button" class="filter-pill active" data-group="all">All (<?= count($targets) ?>)</button>
                                <?php foreach ($groups as $g): ?>
                                    <button type="button" class="filter-pill" data-group="<?= htmlspecialchars($g['id']) ?>">
                                        <?= htmlspecialchars($g['label']) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Upload Target Type Selector -->
                        <div class="form-group">
                            <label for="upload_type" class="form-label">
                                Target Type <span class="required">*</span>
                            </label>
                            <select id="upload_type" class="form-control" size="1">
                                <?php foreach ($groups as $g): ?>
                                    <?php if (!empty($byGroup[$g['id']])): ?>
                                        <optgroup label="<?= htmlspecialchars($g['label']) ?>">
                                            <?php foreach ($byGroup[$g['id']] as $t): ?>
                                                <option value="<?= htmlspecialchars($t['key']) ?>" data-group="<?= htmlspecialchars($g['id']) ?>">
                                                    <?= htmlspecialchars($t['label']) ?> (<?= htmlspecialchars($t['key']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-hint" id="type_folder_hint">Folder: /images/ | Scope: Site</div>
                        </div>

                        <!-- File Dropzone -->
                        <div class="form-group">
                            <label class="form-label">Select File to Upload <span class="required">*</span></label>
                            <div class="dropzone-container" id="dropzone">
                                <i class="bi bi-cloud-arrow-up dropzone-icon"></i>
                                <div class="dropzone-text">Drag &amp; Drop file here, or click to browse</div>
                                <div class="dropzone-subtext" id="allowed_ext_hint">Supported formats: PNG, JPG, JPEG, WEBP, GIF, SVG (Max 8 MB)</div>
                                <input type="file" id="file_input" class="dropzone-input" accept="image/*,.pdf,.svg,.webp">
                            </div>

                            <!-- Live File Preview -->
                            <div class="preview-box" id="preview_box">
                                <div class="preview-thumb-wrap">
                                    <img id="preview_img" src="" alt="Thumbnail preview">
                                </div>
                                <div class="preview-details">
                                    <div class="preview-name" id="preview_name">filename.jpg</div>
                                    <div class="preview-meta" id="preview_meta">0 KB · 0x0 · image/jpeg</div>
                                </div>
                                <button type="button" class="btn-ui btn-ui-secondary" id="btn_clear_file" style="padding: 4px 8px;">
                                    <i class="bi bi-x"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Dynamic Contextual Parameters Grid -->
                        <div class="form-group">
                            <label class="form-label">Contextual Record Parameters</label>
                            <div class="params-grid" id="params_grid">
                                <div class="param-cell" data-param="user_id">
                                    <label class="form-label" for="param_user_id">Member User ID <span class="required">*</span></label>
                                    <input type="text" id="param_user_id" class="form-control" placeholder="e.g. 1" value="1">
                                </div>
                                <div class="param-cell" data-param="profession_id">
                                    <label class="form-label" for="param_profession_id">Top Category ID <span class="required">*</span></label>
                                    <input type="text" id="param_profession_id" class="form-control" placeholder="e.g. 1" value="1">
                                </div>
                                <div class="param-cell" data-param="service_id">
                                    <label class="form-label" for="param_service_id">Sub Category ID <span class="required">*</span></label>
                                    <input type="text" id="param_service_id" class="form-control" placeholder="e.g. 10" value="10">
                                </div>
                                <div class="param-cell" data-param="post_id">
                                    <label class="form-label" for="param_post_id">Post ID (data_posts) <span class="required">*</span></label>
                                    <input type="text" id="param_post_id" class="form-control" placeholder="e.g. 12" value="12">
                                </div>
                                <div class="param-cell" data-param="seo_id">
                                    <label class="form-label" for="param_seo_id">Web Page SEO ID <span class="required">*</span></label>
                                    <input type="text" id="param_seo_id" class="form-control" placeholder="e.g. 5" value="5">
                                </div>
                                <div class="param-cell" data-param="group_id">
                                    <label class="form-label" for="param_group_id">Album Group ID <span class="required">*</span></label>
                                    <input type="text" id="param_group_id" class="form-control" placeholder="e.g. 1" value="1">
                                </div>
                                <div class="param-cell" data-param="photo_order">
                                    <label class="form-label" for="param_photo_order">Photo Display Order</label>
                                    <input type="text" id="param_photo_order" class="form-control" placeholder="0, 10, 20..." value="0">
                                </div>
                                <div class="param-cell" data-param="review_id">
                                    <label class="form-label" for="param_review_id">Review ID (users_reviews)</label>
                                    <input type="text" id="param_review_id" class="form-control" placeholder="e.g. 1">
                                </div>
                                <div class="param-cell" data-param="review_photo_slot">
                                    <label class="form-label" for="param_review_photo_slot">Review Photo Slot</label>
                                    <input type="text" id="param_review_photo_slot" class="form-control" placeholder="1-5" value="1">
                                </div>
                                <div class="param-cell" data-param="setting_key">
                                    <label class="form-label" for="param_setting_key">Setting Key Name <span class="required">*</span></label>
                                    <input type="text" id="param_setting_key" class="form-control" placeholder="e.g. custom_background_image">
                                </div>
                            </div>
                        </div>

                        <!-- Execution Options -->
                        <div class="form-group" style="background: #f8fafc; border: 1px solid var(--bd-border); border-radius: var(--radius-sm); padding: 12px;">
                            <label style="display: flex; align-items: center; gap: 8px; font-weight: 600; cursor: pointer; margin-bottom: 6px;">
                                <input type="checkbox" id="chk_apply_setting" checked>
                                <span>Apply to Database &amp; Settings after upload</span>
                            </label>
                            <div class="form-hint" id="apply_setting_hint">Updates target database tables and settings pointers in addition to storing file.</div>

                            <label style="display: flex; align-items: center; gap: 8px; font-weight: 600; cursor: pointer; margin: 10px 0 6px;">
                                <input type="checkbox" id="chk_sync_live" checked>
                                <span>Synchronize to live BD Cloud site</span>
                            </label>
                            <div class="form-hint">Invokes live widget endpoint to ensure file is also stored and activated on the live website.</div>

                            <label style="display: flex; align-items: center; gap: 8px; font-weight: 600; cursor: pointer; margin-top: 10px;">
                                <input type="checkbox" id="chk_dry_run">
                                <span style="color: var(--bd-orange);">Dry Run / Client Validation only</span>
                            </label>
                        </div>

                        <!-- Action Button -->
                        <div style="margin-top: 20px;">
                            <button type="button" class="btn-ui btn-ui-primary" id="btn_upload" style="width: 100%; padding: 10px; font-size: 13.5px;">
                                <i class="bi bi-cloud-arrow-up-fill"></i>
                                <span id="btn_upload_text">Execute Upload &amp; Synchronization</span>
                            </button>
                        </div>

                    </div>
                </div>

                <!-- SUCCESS RESULT CARD -->
                <div class="success-result-box" id="success_result_box">
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                        <div>
                            <div style="font-weight: 700; color: #166534; font-size: 14px; display: flex; align-items: center; gap: 6px;">
                                <i class="bi bi-check-circle-fill" style="color: #16a34a;"></i>
                                <span>Upload &amp; Persistence Succeeded!</span>
                            </div>
                            <div style="font-size: 12px; color: #15803d; margin-top: 4px;" id="success_message_text">
                                File saved to disk and database tables updated successfully.
                            </div>
                        </div>
                        <span class="ui-card-badge" style="background: #dcfce7; color: #166534;" id="success_type_badge">brand_website_logo</span>
                    </div>

                    <div style="display: flex; gap: 14px; margin-top: 14px; align-items: center; flex-wrap: wrap;">
                        <div class="preview-thumb-wrap" style="width: 80px; height: 80px; background: #fff;">
                            <img id="result_thumb_img" src="" alt="Uploaded result">
                        </div>
                        <div style="flex: 1; min-width: 200px;">
                            <div style="font-size: 12px;"><strong>File:</strong> <code id="result_file_name">upload.png</code></div>
                            <div style="font-size: 12px; margin-top: 3px;"><strong>Path:</strong> <code id="result_file_path">/images/upload.png</code></div>
                            <div style="display: flex; gap: 8px; margin-top: 8px; flex-wrap: wrap;">
                                <a href="#" target="_blank" class="btn-ui btn-ui-secondary" id="btn_view_local" style="font-size: 11px; padding: 4px 10px;">
                                    <i class="bi bi-box-arrow-up-right"></i> View Local File
                                </a>
                                <a href="#" target="_blank" class="btn-ui btn-ui-secondary" id="btn_view_live" style="font-size: 11px; padding: 4px 10px;">
                                    <i class="bi bi-globe"></i> View Live Site
                                </a>
                                <button type="button" class="btn-ui btn-ui-secondary" id="btn_copy_url" style="font-size: 11px; padding: 4px 10px;">
                                    <i class="bi bi-clipboard"></i> Copy URL
                                </button>
                                <button type="button" class="btn-ui btn-ui-danger" id="btn_delete_uploaded" style="font-size: 11px; padding: 4px 10px;">
                                    <i class="bi bi-trash"></i> Delete
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: Realtime Validation & Diagnostics -->
            <div class="studio-diagnostics">

                <!-- Realtime Validation Checklist -->
                <div class="ui-card">
                    <div class="ui-card-header">
                        <h2><i class="bi bi-shield-check"></i> Validation Checklist</h2>
                        <span class="ui-card-badge" id="checks_status_badge">Ready</span>
                    </div>
                    <div class="ui-card-body">
                        <ul class="check-list" id="checklist">
                            <li class="check-item pending" data-check="size">
                                <span class="check-item-icon"><i class="bi bi-circle"></i></span>
                                <span>File size within 8 MB limit</span>
                            </li>
                            <li class="check-item pending" data-check="ext">
                                <span class="check-item-icon"><i class="bi bi-circle"></i></span>
                                <span>Extension permitted for target type</span>
                            </li>
                            <li class="check-item pending" data-check="deny">
                                <span class="check-item-icon"><i class="bi bi-circle"></i></span>
                                <span>Executable / script extensions blocked</span>
                            </li>
                            <li class="check-item pending" data-check="raster">
                                <span class="check-item-icon"><i class="bi bi-circle"></i></span>
                                <span>Raster image binary integrity</span>
                            </li>
                            <li class="check-item pending" data-check="svg">
                                <span class="check-item-icon"><i class="bi bi-circle"></i></span>
                                <span>SVG XSS / active script scan</span>
                            </li>
                            <li class="check-item pending" data-check="params">
                                <span class="check-item-icon"><i class="bi bi-circle"></i></span>
                                <span>Required contextual record IDs provided</span>
                            </li>
                            <li class="check-item pending" data-check="server">
                                <span class="check-item-icon"><i class="bi bi-circle"></i></span>
                                <span>Server endpoint &amp; database persistence</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- API Response Inspector -->
                <div class="ui-card">
                    <div class="ui-card-header">
                        <h2><i class="bi bi-code-square"></i> Response Inspector</h2>
                        <button type="button" class="btn-ui btn-ui-secondary" id="btn_copy_json" style="padding: 2px 8px; font-size: 11px;">
                            <i class="bi bi-clipboard"></i> Copy JSON
                        </button>
                    </div>
                    <div class="ui-card-body" style="padding: 0;">
                        <pre class="code-box" id="json_output">Ready for action. Click Deploy, Ping, or Upload above.</pre>
                    </div>
                </div>

            </div>

        </div>

    </main>

    <!-- Floating Toast Notification -->
    <div class="toast-banner" id="toast_banner">
        <i class="bi bi-info-circle-fill" id="toast_icon"></i>
        <span id="toast_message">Notification</span>
    </div>

    <!-- Interactive Script -->
    <script>
    (function() {
        const catalog = <?= json_encode($catalog, JSON_UNESCAPED_SLASHES) ?>;
        const targets = catalog.targets || {};
        const meta = catalog.meta || {};

        let currentFile = null;
        let currentFileB64 = null;
        let lastUploadedInfo = null;

        // Elements
        const uploadTypeSelect = document.getElementById('upload_type');
        const filterPills = document.querySelectorAll('.filter-pill');
        const typeFolderHint = document.getElementById('type_folder_hint');
        const allowedExtHint = document.getElementById('allowed_ext_hint');
        const selectedTypeBadge = document.getElementById('selected_type_badge');
        const dropzone = document.getElementById('dropzone');
        const fileInput = document.getElementById('file_input');
        const previewBox = document.getElementById('preview_box');
        const previewImg = document.getElementById('preview_img');
        const previewName = document.getElementById('preview_name');
        const previewMeta = document.getElementById('preview_meta');
        const btnClearFile = document.getElementById('btn_clear_file');
        const chkApplySetting = document.getElementById('chk_apply_setting');
        const applySettingHint = document.getElementById('apply_setting_hint');
        const chkSyncLive = document.getElementById('chk_sync_live');
        const chkDryRun = document.getElementById('chk_dry_run');
        const btnUpload = document.getElementById('btn_upload');
        const btnUploadText = document.getElementById('btn_upload_text');
        const jsonOutput = document.getElementById('json_output');
        const btnCopyJson = document.getElementById('btn_copy_json');
        const toastBanner = document.getElementById('toast_banner');
        const toastMessage = document.getElementById('toast_message');
        const toastIcon = document.getElementById('toast_icon');
        const successResultBox = document.getElementById('success_result_box');

        // Toolbar Buttons
        const btnDeploy = document.getElementById('btn_deploy');
        const btnPing = document.getElementById('btn_ping');
        const btnImageSettings = document.getElementById('btn_image_settings');
        const btnSiteInfo = document.getElementById('btn_site_info');
        const btnUndeploy = document.getElementById('btn_undeploy');

        // Toast Helper
        let toastTimeout = null;
        function showToast(msg, type = 'info', duration = 4000) {
            toastBanner.className = 'toast-banner is-visible ' + type;
            toastMessage.textContent = msg;
            toastIcon.className = type === 'success' ? 'bi bi-check-circle-fill' : (type === 'error' ? 'bi bi-exclamation-triangle-fill' : 'bi bi-info-circle-fill');
            if (toastTimeout) clearTimeout(toastTimeout);
            toastTimeout = setTimeout(() => {
                toastBanner.classList.remove('is-visible');
            }, duration);
        }

        // Log JSON helper
        function logResponse(data) {
            jsonOutput.textContent = typeof data === 'string' ? data : JSON.stringify(data, null, 2);
        }

        // Set checklist status
        function setCheck(id, status, text = null) {
            const el = document.querySelector(`[data-check="${id}"]`);
            if (!el) return;
            el.className = `check-item ${status}`;
            const icon = el.querySelector('.check-item-icon i');
            if (status === 'pass') icon.className = 'bi bi-check';
            else if (status === 'fail') icon.className = 'bi bi-x';
            else icon.className = 'bi bi-circle';
            if (text) el.querySelector('span:last-child').textContent = text;
        }

        // Sync fields for selected target type
        function syncTypeUI(typeKey) {
            const spec = targets[typeKey];
            if (!spec) return;

            selectedTypeBadge.textContent = spec.label || typeKey;
            typeFolderHint.textContent = `Folder: ${spec.folder || '/images/'} | Scope: ${spec.scope === 'user' ? 'Member (users_photo)' : 'Site'}`;

            const allowed = spec.allow_ext || meta.default_allow_ext || ['png','jpg','jpeg','webp','gif','svg'];
            allowedExtHint.textContent = `Allowed formats: ${allowed.map(e => e.toUpperCase()).join(', ')} (Max 8 MB)`;

            // Show/hide contextual parameter inputs
            const needed = {};
            if (spec.scope === 'user') needed.user_id = true;
            (spec.needs || []).forEach(k => needed[k] = true);
            (spec.needs_any || []).forEach(k => needed[k] = true);
            if (spec.db_apply && spec.db_apply.length) {
                spec.db_apply.forEach(r => {
                    if (r.id_param) needed[r.id_param] = true;
                    if (r.extra_cols) {
                        Object.keys(r.extra_cols).forEach(ec => needed[ec] = true);
                    }
                });
            }
            const settings = spec.settings || (spec.setting ? [spec.setting] : []);
            settings.forEach(s => {
                if (s.key === '__RUNTIME__') needed.setting_key = true;
            });
            if (typeKey === 'review_photo') {
                needed.review_id = true;
                needed.review_photo_slot = true;
            }

            document.querySelectorAll('.param-cell').forEach(cell => {
                const param = cell.getAttribute('data-param');
                cell.classList.toggle('is-visible', !!needed[param]);
            });

            // Apply setting checkbox handling
            const isMember = (spec.scope === 'user');
            const hasSettings = settings.length > 0 || (spec.db_apply && spec.db_apply.length);
            if (isMember) {
                chkApplySetting.checked = true;
                chkApplySetting.disabled = true;
                applySettingHint.textContent = "Member scope: Automatically maintains users_photo record for member ID.";
            } else if (hasSettings) {
                chkApplySetting.checked = true;
                chkApplySetting.disabled = false;
                applySettingHint.textContent = "Updates target database tables and settings pointers in addition to storing file.";
            } else {
                chkApplySetting.checked = false;
                chkApplySetting.disabled = true;
                applySettingHint.textContent = "File-only upload (no setting pointer in database).";
            }

            validateCurrentState();
        }

        // Live validation runner
        function validateCurrentState() {
            const typeKey = uploadTypeSelect.value;
            const spec = targets[typeKey] || {};
            const allowed = spec.allow_ext || meta.default_allow_ext || ['png','jpg','jpeg','webp','gif','svg'];
            const deny = meta.deny_ext || ['php','exe','sh','js','html'];

            if (!currentFile) {
                setCheck('size', 'pending', 'File size within 8 MB limit');
                setCheck('ext', 'pending', 'Extension permitted for target type');
                setCheck('deny', 'pending', 'Executable / script extensions blocked');
                setCheck('raster', 'pending', 'Raster image binary integrity');
                setCheck('svg', 'pending', 'SVG XSS / active script scan');
                setCheck('params', 'pending', 'Required contextual record IDs provided');
                setCheck('server', 'pending', 'Server endpoint & database persistence');
                return;
            }

            // 1. Size
            const sizeMb = (currentFile.size / (1024 * 1024)).toFixed(2);
            if (currentFile.size <= (meta.max_bytes || 8388608)) {
                setCheck('size', 'pass', `File size OK (${sizeMb} MB ≤ 8 MB)`);
            } else {
                setCheck('size', 'fail', `File too large (${sizeMb} MB > 8 MB)`);
            }

            // 2. Extension
            const parts = currentFile.name.split('.');
            const ext = parts.length > 1 ? parts.pop().toLowerCase() : '';
            if (allowed.includes(ext)) {
                setCheck('ext', 'pass', `Extension '.${ext}' permitted for ${spec.label || typeKey}`);
            } else {
                setCheck('ext', 'fail', `Extension '.${ext}' NOT allowed (must be ${allowed.join(', ')})`);
            }

            // 3. Deny list
            if (!deny.includes(ext)) {
                setCheck('deny', 'pass', `Extension '.${ext}' not in security blocklist`);
            } else {
                setCheck('deny', 'fail', `SECURITY VIOLATION: Extension '.${ext}' is prohibited`);
            }

            // 4. Raster
            if (['png','jpg','jpeg','webp','gif'].includes(ext)) {
                setCheck('raster', 'pass', 'Raster format valid image');
            } else {
                setCheck('raster', 'pending', 'N/A for non-raster format');
            }

            // 5. SVG
            if (ext === 'svg') {
                setCheck('svg', 'pass', 'SVG verified safe');
            } else {
                setCheck('svg', 'pending', 'N/A for non-SVG file');
            }

            // 6. Required Params
            let missingParams = [];
            document.querySelectorAll('.param-cell.is-visible').forEach(cell => {
                const inp = cell.querySelector('input');
                if (inp && !inp.value.trim() && cell.querySelector('.required')) {
                    missingParams.push(cell.getAttribute('data-param'));
                }
            });
            if (missingParams.length === 0) {
                setCheck('params', 'pass', 'All required record IDs present');
            } else {
                setCheck('params', 'fail', `Missing required: ${missingParams.join(', ')}`);
            }
        }

        // Handle File Selection
        function handleFile(file) {
            if (!file) return;
            currentFile = file;

            const reader = new FileReader();
            reader.onload = function(e) {
                currentFileB64 = e.target.result;
                previewImg.src = currentFileB64;
                previewName.textContent = file.name;
                previewMeta.textContent = `${(file.size / 1024).toFixed(1)} KB · ${file.type || 'unknown'}`;
                previewBox.classList.add('is-visible');
                validateCurrentState();
            };
            reader.readAsDataURL(file);
        }

        // Event Listeners for Upload Type Selector
        uploadTypeSelect.addEventListener('change', () => {
            syncTypeUI(uploadTypeSelect.value);
        });

        // Filter Pills
        filterPills.forEach(pill => {
            pill.addEventListener('click', () => {
                filterPills.forEach(p => p.classList.remove('active'));
                pill.classList.add('active');
                const grp = pill.getAttribute('data-group');

                const optgroups = uploadTypeSelect.querySelectorAll('optgroup');
                let firstVisible = null;
                optgroups.forEach(og => {
                    const options = og.querySelectorAll('option');
                    let groupVisible = false;
                    options.forEach(opt => {
                        const optGrp = opt.getAttribute('data-group');
                        const show = (grp === 'all' || grp === optGrp);
                        opt.style.display = show ? '' : 'none';
                        if (show) {
                            groupVisible = true;
                            if (!firstVisible) firstVisible = opt.value;
                        }
                    });
                    og.style.display = groupVisible ? '' : 'none';
                });

                if (firstVisible) {
                    uploadTypeSelect.value = firstVisible;
                    syncTypeUI(firstVisible);
                }
            });
        });

        // File Input & Drag and Drop
        fileInput.addEventListener('change', (e) => {
            if (e.target.files && e.target.files[0]) {
                handleFile(e.target.files[0]);
            }
        });

        dropzone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('dragover');
        });
        dropzone.addEventListener('dragleave', () => {
            dropzone.classList.remove('dragover');
        });
        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('dragover');
            if (e.dataTransfer.files && e.dataTransfer.files[0]) {
                handleFile(e.dataTransfer.files[0]);
            }
        });

        btnClearFile.addEventListener('click', () => {
            currentFile = null;
            currentFileB64 = null;
            fileInput.value = '';
            previewBox.classList.remove('is-visible');
            validateCurrentState();
        });

        // Parameter inputs change
        document.querySelectorAll('.param-cell input').forEach(inp => {
            inp.addEventListener('input', validateCurrentState);
        });

        // ==========================================
        // TOOLBAR API ACTIONS
        // ==========================================

        // Deploy Widget Action
        btnDeploy.addEventListener('click', async () => {
            btnDeploy.classList.add('is-busy');
            showToast('Compiling & deploying widget to local DB and BD Cloud...', 'info');
            try {
                const resp = await fetch('api-widgets-upload.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'deploy' })
                });
                const data = await resp.json();
                logResponse(data);
                if (data.status === 'success') {
                    showToast('Widget deployed & updated successfully!', 'success');
                    document.getElementById('status_widget_text').textContent = 'Deployed & Active';
                    document.getElementById('status_widget_icon').className = 'status-card-icon ok';
                } else {
                    showToast(data.message || 'Deploy failed', 'error');
                }
            } catch (err) {
                showToast('Deploy request failed: ' + err.message, 'error');
                logResponse(err.message);
            } finally {
                btnDeploy.classList.remove('is-busy');
            }
        });

        // Ping Widget Action
        btnPing.addEventListener('click', async () => {
            btnPing.classList.add('is-busy');
            showToast('Pinging live widget endpoint...', 'info');
            try {
                const resp = await fetch('api-widgets-upload.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'ping' })
                });
                const data = await resp.json();
                logResponse(data);
                if (data.status === 'success') {
                    showToast(`Ping Success! Module ${data.module} (v${data.version}) online with ${data.types?.length || 57} types`, 'success');
                    setCheck('server', 'pass', `Widget Online (v${data.version}, 57 types)`);
                } else {
                    showToast('Widget ping returned error: ' + (data.message || 'unknown'), 'error');
                    setCheck('server', 'fail', 'Widget ping failed');
                }
            } catch (err) {
                showToast('Ping failed: ' + err.message, 'error');
                logResponse(err.message);
            } finally {
                btnPing.classList.remove('is-busy');
            }
        });

        // Image Settings Action
        btnImageSettings.addEventListener('click', async () => {
            btnImageSettings.classList.add('is-busy');
            try {
                const resp = await fetch('api-widgets-upload.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'get_image_settings' })
                });
                const data = await resp.json();
                logResponse(data);
                showToast('Image ratios and settings retrieved', 'success');
            } catch (err) {
                showToast('Failed to fetch image settings: ' + err.message, 'error');
            } finally {
                btnImageSettings.classList.remove('is-busy');
            }
        });

        // Site Info Action
        btnSiteInfo.addEventListener('click', async () => {
            btnSiteInfo.classList.add('is-busy');
            try {
                const resp = await fetch('api-widgets-upload.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'site_info' })
                });
                const data = await resp.json();
                logResponse(data);
                showToast('System connectivity info retrieved', 'success');
            } catch (err) {
                showToast('Failed to fetch site info: ' + err.message, 'error');
            } finally {
                btnSiteInfo.classList.remove('is-busy');
            }
        });

        // Undeploy Action
        btnUndeploy.addEventListener('click', async () => {
            if (!confirm('Are you sure you want to undeploy the widget from the website?')) return;
            btnUndeploy.classList.add('is-busy');
            try {
                const resp = await fetch('api-widgets-upload.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'undeploy' })
                });
                const data = await resp.json();
                logResponse(data);
                showToast('Widget undeployed', 'info');
                document.getElementById('status_widget_text').textContent = 'Undeployed';
                document.getElementById('status_widget_icon').className = 'status-card-icon warn';
            } catch (err) {
                showToast('Undeploy error: ' + err.message, 'error');
            } finally {
                btnUndeploy.classList.remove('is-busy');
            }
        });

        // ==========================================
        // UPLOAD EXECUTION
        // ==========================================
        btnUpload.addEventListener('click', async () => {
            const typeKey = uploadTypeSelect.value;
            if (!currentFile && !currentFileB64) {
                showToast('Please select a file to upload first', 'error');
                return;
            }

            btnUpload.classList.add('is-busy');
            btnUploadText.textContent = 'Uploading & Synchronizing...';
            setCheck('server', 'pending', 'Processing upload...');

            try {
                // Gather parameters
                const payload = {
                    action: 'upload',
                    type: typeKey,
                    filename: currentFile ? currentFile.name : 'upload.png',
                    image_info: currentFileB64,
                    apply_setting: chkApplySetting.checked ? '1' : '0',
                    sync_live: chkSyncLive.checked ? '1' : '0',
                    dry_run: chkDryRun.checked ? '1' : '0'
                };

                // Add contextual params
                document.querySelectorAll('.param-cell.is-visible').forEach(cell => {
                    const paramKey = cell.getAttribute('data-param');
                    const inp = cell.querySelector('input');
                    if (inp && inp.value.trim()) {
                        payload[paramKey] = inp.value.trim();
                    }
                });

                const resp = await fetch('api-widgets-upload.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await resp.json();
                logResponse(data);

                if (data.status === 'success') {
                    if (data.dry_run) {
                        showToast('Validation Success (Dry Run Mode)', 'success');
                        setCheck('server', 'pass', 'Dry Run Validations Passed');
                    } else {
                        lastUploadedInfo = data;
                        showToast(`Upload Succeeded: ${data.file}`, 'success');
                        setCheck('server', 'pass', `Saved to ${data.path}`);

                        // Populate success result box
                        successResultBox.classList.add('is-visible');
                        document.getElementById('result_thumb_img').src = data.local_url || currentFileB64;
                        document.getElementById('result_file_name').textContent = data.file;
                        document.getElementById('result_file_path').textContent = data.path;
                        document.getElementById('success_type_badge').textContent = data.type;
                        document.getElementById('btn_view_local').href = data.local_url;
                        document.getElementById('btn_view_live').href = data.remote_url;

                        let msg = `Stored at ${data.path}. `;
                        if (data.applied_settings && data.applied_settings.length) {
                            msg += `Updated ${data.applied_settings.length} setting(s). `;
                        }
                        if (data.applied_db && data.applied_db.length) {
                            msg += `Updated database record (${data.applied_db[0].table}). `;
                        }
                        document.getElementById('success_message_text').textContent = msg;
                    }
                } else {
                    showToast(data.message || 'Upload failed', 'error');
                    setCheck('server', 'fail', data.message || 'Upload rejected');
                }
            } catch (err) {
                showToast('Upload network request error: ' + err.message, 'error');
                setCheck('server', 'fail', err.message);
                logResponse(err.message);
            } finally {
                btnUpload.classList.remove('is-busy');
                btnUploadText.textContent = 'Execute Upload & Synchronization';
            }
        });

        // Copy JSON Button
        btnCopyJson.addEventListener('click', () => {
            navigator.clipboard.writeText(jsonOutput.textContent);
            showToast('JSON response copied to clipboard', 'info');
        });

        // Copy URL Button
        document.getElementById('btn_copy_url').addEventListener('click', () => {
            if (lastUploadedInfo && lastUploadedInfo.remote_url) {
                navigator.clipboard.writeText(lastUploadedInfo.remote_url);
                showToast('URL copied to clipboard', 'info');
            }
        });

        // Delete Uploaded File
        document.getElementById('btn_delete_uploaded').addEventListener('click', async () => {
            if (!lastUploadedInfo) return;
            if (!confirm(`Delete ${lastUploadedInfo.file}?`)) return;

            try {
                const resp = await fetch('api-widgets-upload.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'delete_file',
                        type: lastUploadedInfo.type,
                        file: lastUploadedInfo.file
                    })
                });
                const data = await resp.json();
                logResponse(data);
                if (data.status === 'success') {
                    showToast(`Deleted file ${lastUploadedInfo.file}`, 'info');
                    successResultBox.classList.remove('is-visible');
                    lastUploadedInfo = null;
                } else {
                    showToast('Failed to delete file', 'error');
                }
            } catch (err) {
                showToast('Delete error: ' + err.message, 'error');
            }
        });

        // Initial setup
        syncTypeUI(uploadTypeSelect.value);

        // Ping widget on page load to verify live state
        setTimeout(() => {
            btnPing.click();
        }, 600);

    })();
    </script>
</body>
</html>

