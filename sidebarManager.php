<?php
// sidebarManager.php - Sidebar Manager (Pixel-Perfect Main BD Replication + Two-Way API Sync)
declare(strict_types=1);

require_once __DIR__ . '/config.php';
requireAdminSession();

$current_page = 'sidebarManager.php';
$sidebarId = (int)($_GET['sidebar_id'] ?? 0);
$isCustomize = !empty($_GET['isCustomize']);
$isEditView = ($sidebarId > 0);

date_default_timezone_set('Asia/Kolkata');
$websiteTimeStr = date('D, M j Y g:i a') . ' UTC+05:30';
$csrfToken = (string)($_SESSION['csrf_token'] ?? '');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>StitchShe Administration Console - Sidebar Manager</title>

    <link rel="stylesheet" href="https://www.optimizecdn.com/directory/cdn/bootstrap/dist/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="shell.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>

    <style>
        :root {
            --sidebar-bg: #1b1c1e;
            --sm-teal: #0f5f4c;
            --sm-teal-hover: #0b4a3b;
            --sm-border: #e5e7eb;
            --sm-bar-bg: #f6f5f2;
            --sm-text: #111827;
            --sm-muted: #6b7280;
        }
        html, body.body {
            background-color: var(--sidebar-bg) !important;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            margin: 0;
            padding: 0;
            max-width: 100%;
            overflow-x: hidden;
        }
        .body_container.bd\:shell-main {
            background-color: #ffffff;
            min-height: calc(100vh - 42px);
            padding: 0 28px 48px 28px;
            border-top-left-radius: 12px;
        }
        .sm-top-meta {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 14px;
            padding: 12px 0 6px 0;
            font-size: 11.5px;
            color: #636f7c;
            flex-wrap: wrap;
        }
        .sm-top-meta .build-ver { font-weight: 600; color: #253342; }
        .sm-refresh-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #1e293b;
            color: #ffffff;
            padding: 5px 12px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            text-decoration: none;
        }
        .sm-refresh-btn:hover { background: #0f172a; color: #fff; }

        .sm-page-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin: 6px 0 20px 0;
            flex-wrap: wrap;
        }
        .sm-page-title {
            font-size: 24px;
            font-weight: 700;
            color: #111827;
            margin: 0 0 4px 0;
            line-height: 1.25;
        }
        .sm-page-subtitle {
            font-size: 13px;
            color: var(--sm-muted);
            margin: 0;
        }
        .sm-btn-new {
            background: var(--sm-teal);
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 9px 16px;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            text-decoration: none;
        }
        .sm-btn-new:hover { background: var(--sm-teal-hover); color: #fff; }

        .sm-alert {
            display: none;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 14px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 14px;
        }
        .sm-alert.is-success { display: flex; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
        .sm-alert.is-error { display: flex; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .sm-alert.is-info { display: flex; background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; }

        /* Card & Toolbar */
        .sm-section-card {
            background: #ffffff;
            border: 1px solid var(--sm-border);
            border-radius: 8px;
            margin-bottom: 24px;
            overflow: visible;
        }
        .sm-filter-bar {
            background: var(--sm-bar-bg);
            padding: 12px 16px;
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
            border-bottom: 1px solid var(--sm-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .sm-filter-left {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            flex: 1 1 auto;
        }
        .sm-filter-right {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 12.5px;
            color: var(--sm-muted);
        }
        .sm-control {
            height: 34px;
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            padding: 0 10px;
            font-size: 12.5px;
            color: #111827;
        }
        .sm-search-box {
            position: relative;
            flex: 1 1 220px;
            max-width: 300px;
        }
        .sm-search-box i {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 12px;
        }
        .sm-search-box input {
            width: 100%;
            height: 34px;
            padding: 0 10px 0 30px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 12.5px;
            background: #ffffff;
        }
        .sm-date-group {
            display: inline-flex;
            align-items: center;
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            overflow: hidden;
            height: 34px;
        }
        .sm-date-group select {
            border: none;
            border-right: 1px solid #e5e7eb;
            background: transparent;
            height: 100%;
            padding: 0 8px;
            font-size: 12.5px;
            color: #111827;
        }
        .sm-date-group input {
            border: none;
            height: 100%;
            padding: 0 8px;
            font-size: 12px;
            color: #374151;
            width: 122px;
        }
        .sm-icon-btn {
            width: 32px;
            height: 32px;
            border-radius: 6px;
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #374151;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 13px;
        }
        .sm-icon-btn:hover, .sm-icon-btn.active { background: #e5e7eb; color: #111827; }

        /* Tables */
        .sm-table-wrap { width: 100%; overflow-x: auto; }
        table.sm-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }
        table.sm-table thead th {
            background: #ffffff;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: #6b7280;
            padding: 11px 14px;
            border-bottom: 1px solid var(--sm-border);
            white-space: nowrap;
            cursor: pointer;
            user-select: none;
        }
        table.sm-table tbody td {
            padding: 13px 14px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13px;
            color: #111827;
            vertical-align: middle;
        }
        table.sm-table.compact tbody td { padding: 8px 14px; }
        table.sm-table tbody tr:hover { background: #f9fafb; }

        .sm-btn-edit {
            background: #111827;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 5px 12px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            cursor: pointer;
        }
        .sm-btn-edit:hover { background: #1f2937; color: #fff; text-decoration: none; }

        .sm-btn-customize {
            background: var(--sm-teal);
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 6px 13px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            cursor: pointer;
        }
        .sm-btn-customize:hover { background: var(--sm-teal-hover); color: #fff; text-decoration: none; }

        .sm-actions-wrap { position: relative; display: inline-block; margin-left: 6px; }
        .sm-btn-actions {
            background: #ffffff;
            color: #374151;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .sm-btn-actions:hover { background: #f9fafb; }
        .sm-actions-menu {
            display: none;
            position: absolute;
            top: calc(100% + 4px);
            left: 0;
            min-width: 165px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.12);
            padding: 6px 0;
            z-index: 1000;
        }
        .sm-actions-menu.open { display: block; }
        .sm-actions-menu a, .sm-actions-menu button {
            display: block;
            width: 100%;
            text-align: left;
            padding: 7px 14px;
            font-size: 12.5px;
            color: #1f2937;
            background: none;
            border: none;
            text-decoration: none;
            cursor: pointer;
        }
        .sm-actions-menu a:hover, .sm-actions-menu button:hover { background: #f3f4f6; }
        .sm-actions-menu .danger { color: #dc2626; }

        .sm-name-link {
            color: #1d4ed8;
            font-weight: 500;
            text-decoration: none;
        }
        .sm-name-link:hover { text-decoration: underline; }
        .sm-copy-mini {
            color: #9ca3af;
            background: none;
            border: none;
            padding: 2px 5px;
            cursor: pointer;
            font-size: 12px;
        }
        .sm-copy-mini:hover { color: #1d4ed8; }

        .sm-status-pill {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11.5px;
            font-weight: 600;
        }
        .sm-status-pill.enabled { background: #dcfce7; color: #166534; }
        .sm-status-pill.disabled { background: #f1f5f9; color: #475569; }
        .sm-date-stack span { display: block; line-height: 1.35; font-size: 12px; color: #374151; }
        .sm-date-stack span.time { color: #6b7280; font-size: 11.5px; }

        .sm-card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 16px;
            background: #ffffff;
            border-top: 1px solid #f1f5f9;
            border-bottom-left-radius: 8px;
            border-bottom-right-radius: 8px;
            font-size: 12.5px;
            color: var(--sm-muted);
            flex-wrap: wrap;
            gap: 10px;
        }
        .sm-pager { display: inline-flex; align-items: center; gap: 4px; }
        .sm-pager button {
            min-width: 28px;
            height: 28px;
            border-radius: 6px;
            border: 1px solid #e5e7eb;
            background: #ffffff;
            color: #374151;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .sm-pager button.active { background: #111827; color: #ffffff; border-color: #111827; }
        .sm-pager button:disabled { opacity: 0.45; cursor: default; }

        .sm-default-header {
            background: var(--sm-bar-bg);
            padding: 13px 16px;
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
            border-bottom: 1px solid var(--sm-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .sm-default-header h2 {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            color: #111827;
        }

        /* Edit / Customize View */
        .sm-breadcrumb { font-size: 12.5px; color: var(--sm-muted); margin-bottom: 6px; }
        .sm-breadcrumb a { color: #0f5f4c; text-decoration: none; font-weight: 500; }
        .sm-edit-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }
        .sm-edit-title-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .sm-edit-title-row h1 { font-size: 22px; font-weight: 700; color: #111827; margin: 0; }
        .sm-default-badge {
            background: #e2e8f0;
            color: #334155;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 10px;
        }
        .sm-workspace {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            align-items: start;
        }
        .sm-panel {
            background: #ffffff;
            border: 1px solid var(--sm-border);
            border-radius: 8px;
            overflow: hidden;
        }
        .sm-panel-head {
            padding: 12px 16px;
            background: #f9fafb;
            border-bottom: 1px solid var(--sm-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .sm-panel-head h3 { margin: 0; font-size: 14px; font-weight: 700; color: #111827; }
        .sm-widget-dropzone {
            padding: 14px;
            min-height: 280px;
        }
        .sm-widget-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 12px;
            border: 1px dashed #cbd5e1;
            border-radius: 6px;
            background: #ffffff;
            margin-bottom: 8px;
            cursor: grab;
        }
        .sm-widget-item:hover { border-color: #0f5f4c; background: #f8fafc; }
        .sm-widget-item-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .sm-widget-item-name { font-size: 13px; font-weight: 500; color: #111827; word-break: break-word; }
        .sm-widget-item-actions { display: flex; align-items: center; gap: 4px; flex-shrink: 0; }
        .sm-mini-btn {
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #374151;
            border-radius: 4px;
            padding: 3px 7px;
            font-size: 11.5px;
            cursor: pointer;
        }
        .sm-mini-btn:hover { background: #f3f4f6; }
        .sm-mini-btn.danger:hover { background: #fef2f2; color: #dc2626; border-color: #fecaca; }

        .sm-preview-frame {
            width: 100%;
            min-height: 460px;
            border: none;
            background: #f8fafc;
        }
        .sm-unsaved-bar {
            display: none;
            position: fixed;
            bottom: 20px;
            right: 28px;
            background: #111827;
            color: #ffffff;
            padding: 10px 16px;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.25);
            align-items: center;
            gap: 12px;
            z-index: 2000;
            font-size: 13px;
        }
        .sm-unsaved-bar.visible { display: flex; }

        /* Modal */
        .sm-modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            z-index: 3000;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .sm-modal-backdrop.open { display: flex; }
        .sm-modal-card {
            background: #ffffff;
            border-radius: 10px;
            width: 100%;
            max-width: 440px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .sm-modal-head {
            padding: 16px 20px 10px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
        }
        .sm-modal-head h3 { margin: 0; font-size: 17px; font-weight: 700; color: #111827; }
        .sm-modal-head p { margin: 3px 0 0; font-size: 12.5px; color: var(--sm-muted); }
        .sm-modal-body { padding: 12px 20px 18px; }
        .sm-modal-foot {
            padding: 12px 20px;
            background: #f9fafb;
            border-top: 1px solid var(--sm-border);
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .sm-workspace { grid-template-columns: 1fr; }
        }
        @media (max-width: 900px) {
            .body_container.bd\:shell-main,
            .body_container.bd\:shell-main.menu_open {
                margin-left: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .sm-mobile-menu-btn { display: inline-flex !important; }
        }
        .sm-mobile-menu-btn {
            display: none;
            align-items: center;
            gap: 6px;
            background: #ffffff;
            color: #111827;
            border: 1px solid #d1d5db;
            border-radius: 5px;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            margin-right: auto;
        }
        @media (max-width: 768px) {
            .body_container.bd\:shell-main { padding: 0 14px 32px 14px; }
            .sm-filter-bar { flex-direction: column; align-items: stretch; }
            .sm-filter-left { width: 100%; }
            .sm-search-box { max-width: 100%; flex: 1 1 100%; }
            .sm-date-group { width: 100%; }
            .sm-date-group input { flex: 1 1 auto; width: auto; }
        }
    </style>
</head>
<body class="body">
    <?php include __DIR__ . '/sidebar.php'; ?>

    <div class="body_container bd:shell-main menu_open" data-shell-main="">
        <div class="sm-top-meta">
            <button type="button" class="sm-mobile-menu-btn" data-shell-menu aria-label="Toggle Menu"><i class="fa fa-bars"></i> Menu</button>
            <span class="build-ver">Build Version: 4.0</span>
            <span>Website Time: <?php echo htmlspecialchars($websiteTimeStr, ENT_QUOTES, 'UTF-8'); ?></span>
            <button type="button" id="smRefreshLiveBtn" class="sm-refresh-btn">
                <i class="fa fa-refresh"></i> Refresh Live Site
            </button>
        </div>

        <div id="smAlertBox" class="sm-alert">
            <span id="smAlertText"></span>
            <button type="button" onclick="document.getElementById('smAlertBox').className='sm-alert'" style="background:none;border:none;font-size:16px;cursor:pointer;color:inherit;">&times;</button>
        </div>

        <?php if (!$isEditView): ?>
        <!-- LISTING VIEW -->
        <div class="sm-page-header">
            <div>
                <h1 class="sm-page-title">Sidebar Manager</h1>
                <p class="sm-page-subtitle">Build and manage website sidebars. Add or remove widgets in each sidebar.</p>
            </div>
            <button type="button" id="smOpenNewModalBtn" class="sm-btn-new">
                <i class="fa fa-plus"></i> New Sidebar
            </button>
        </div>

        <!-- Custom Sidebars Section -->
        <div class="sm-section-card" id="smCustomCard">
            <div class="sm-filter-bar">
                <div class="sm-filter-left">
                    <select id="smStatusFilter" class="sm-control" aria-label="Filter by status">
                        <option value="">Any status</option>
                        <option value="enabled">Enabled</option>
                        <option value="disabled">Disabled</option>
                    </select>
                    <div class="sm-search-box">
                        <i class="fa fa-search"></i>
                        <input type="text" id="smSearchInput" placeholder="Search sidebar names, shortcodes..." autocomplete="off">
                    </div>
                    <div class="sm-date-group">
                        <select id="smDateField" aria-label="Date field">
                            <option value="updated">Updated</option>
                            <option value="created">Created</option>
                        </select>
                        <input type="date" id="smDateFrom" title="From date" aria-label="From date">
                        <input type="date" id="smDateTo" title="To date" aria-label="To date">
                    </div>
                </div>
                <div class="sm-filter-right">
                    <span id="smCustomCountLabel">0 records</span>
                    <button type="button" id="smToggleDatesBtn" class="sm-icon-btn" title="Show or hide date columns"><i class="fa fa-columns"></i></button>
                    <button type="button" id="smCompactCustomBtn" class="sm-icon-btn" title="Compact rows"><i class="fa fa-compress"></i></button>
                </div>
            </div>

            <div class="sm-table-wrap">
                <table class="sm-table" id="smCustomTable">
                    <thead>
                        <tr>
                            <th style="width:36px;"><input type="checkbox" id="smSelectAll" aria-label="Select all"></th>
                            <th data-sort="id" style="width:70px;">ID <span class="sm-sort-ind">↓</span></th>
                            <th style="width:165px;">ACTIONS</th>
                            <th data-sort="name">CUSTOM SIDEBARS <span class="sm-sort-ind">↕</span></th>
                            <th data-sort="status" style="width:120px;">STATUS <span class="sm-sort-ind">↕</span></th>
                            <th data-sort="created" class="sm-col-date" style="width:140px;">CREATED <span class="sm-sort-ind">↕</span></th>
                            <th data-sort="updated" class="sm-col-date" style="width:140px;">UPDATED <span class="sm-sort-ind">↕</span></th>
                        </tr>
                    </thead>
                    <tbody id="smCustomTbody">
                        <tr><td colspan="7" style="text-align:center;padding:28px;color:#6b7280;">Loading custom sidebars...</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="sm-card-footer">
                <div style="display:flex;align-items:center;gap:12px;">
                    <span id="smCustomRangeLabel">0–0 of 0</span>
                    <label style="margin:0;font-weight:400;">Rows per page
                        <select id="smCustomPerPage" class="sm-control" style="height:28px;margin-left:4px;">
                            <option value="25" selected>25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </label>
                </div>
                <div class="sm-pager" id="smCustomPager"></div>
            </div>
        </div>

        <!-- Default Sidebars Section -->
        <div class="sm-section-card" id="smDefaultCard">
            <div class="sm-default-header">
                <h2>Default Sidebars</h2>
                <div class="sm-filter-right">
                    <span id="smDefaultCountLabel">0 records</span>
                    <button type="button" id="smCompactDefaultBtn" class="sm-icon-btn" title="Compact rows"><i class="fa fa-compress"></i></button>
                </div>
            </div>
            <div class="sm-table-wrap">
                <table class="sm-table" id="smDefaultTable">
                    <tbody id="smDefaultTbody">
                        <tr><td colspan="3" style="text-align:center;padding:28px;color:#6b7280;">Loading default sidebars...</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="sm-card-footer">
                <div style="display:flex;align-items:center;gap:12px;">
                    <span id="smDefaultRangeLabel">0–0 of 0</span>
                    <label style="margin:0;font-weight:400;">Rows per page
                        <select id="smDefaultPerPage" class="sm-control" style="height:28px;margin-left:4px;">
                            <option value="25">25</option>
                            <option value="50" selected>50</option>
                            <option value="100">100</option>
                        </select>
                    </label>
                </div>
                <div class="sm-pager" id="smDefaultPager"></div>
            </div>
        </div>

        <?php else: ?>
        <!-- EDIT / CUSTOMIZE VIEW -->
        <div class="sm-breadcrumb">
            <a href="sidebarManager.php">Sidebar Manager</a> / <span id="smBreadcrumbAction"><?php echo $isCustomize ? 'Customize Sidebar #' . $sidebarId : 'Edit Sidebar #' . $sidebarId; ?></span>
        </div>
        <div class="sm-edit-header">
            <div>
                <div class="sm-edit-title-row">
                    <h1 id="smEditorTitle">Loading...</h1>
                    <?php if (!$isCustomize): ?>
                        <button type="button" id="smRenameBtn" class="sm-icon-btn" title="Rename sidebar"><i class="fa fa-pencil"></i></button>
                        <span id="smEditorStatusPill" class="sm-status-pill enabled">Enabled</span>
                    <?php else: ?>
                        <span class="sm-default-badge">Default</span>
                    <?php endif; ?>
                </div>
                <?php if ($isCustomize): ?>
                    <p class="sm-page-subtitle" style="margin-top:4px;">Make your changes, then save to create a custom copy for this site.</p>
                <?php endif; ?>
            </div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <select id="smSwitchSidebar" class="sm-control" style="min-width:190px;" aria-label="Switch Sidebar">
                    <option value="">Switch Sidebar...</option>
                </select>
                <div class="sm-actions-wrap">
                    <button type="button" class="sm-btn-actions" id="smEditorActionsBtn">Actions <i class="fa fa-chevron-down"></i></button>
                    <div class="sm-actions-menu" id="smEditorActionsMenu" style="right:0;left:auto;"></div>
                </div>
            </div>
        </div>

        <div class="sm-workspace">
            <div class="sm-panel">
                <div class="sm-panel-head">
                    <h3>Widgets in This Sidebar</h3>
                    <div style="display:flex;gap:6px;flex:1 1 240px;justify-content:flex-end;">
                        <select id="smWidgetPicker" class="sm-control" style="max-width:240px;flex:1;">
                            <option value="">Add Widgets to Sidebar...</option>
                        </select>
                        <button type="button" id="smAddWidgetBtn" class="sm-btn-new" style="padding:6px 12px;font-size:12px;">Add</button>
                    </div>
                </div>
                <div class="sm-widget-dropzone" id="smWidgetList"></div>
            </div>

            <div class="sm-panel">
                <div class="sm-panel-head">
                    <h3>Preview</h3>
                    <button type="button" id="smRefreshPreviewBtn" class="sm-mini-btn"><i class="fa fa-refresh"></i> Refresh Preview</button>
                </div>
                <iframe id="smPreviewFrame" class="sm-preview-frame" title="Sidebar Preview"></iframe>
            </div>
        </div>

        <div id="smUnsavedBar" class="sm-unsaved-bar">
            <span>Unsaved changes</span>
            <button type="button" id="smDiscardBtn" class="sm-btn-actions">Discard</button>
            <button type="button" id="smSaveBtn" class="sm-btn-new" style="padding:6px 14px;">Save</button>
        </div>
        <?php endif; ?>
    </div>

    <!-- New Sidebar Modal -->
    <div id="smNewModal" class="sm-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="smNewModalTitle">
        <div class="sm-modal-card">
            <div class="sm-modal-head">
                <div>
                    <h3 id="smNewModalTitle">New Sidebar</h3>
                    <p>Name it, then add widgets.</p>
                </div>
                <button type="button" id="smCloseNewModalBtn" style="background:none;border:none;font-size:20px;line-height:1;color:#6b7280;cursor:pointer;">&times;</button>
            </div>
            <div class="sm-modal-body">
                <label for="smNewNickname" style="display:block;font-size:12.5px;font-weight:600;color:#374151;margin-bottom:6px;">Sidebar nickname</label>
                <input type="text" id="smNewNickname" class="sm-control" style="width:100%;height:38px;box-sizing:border-box;" placeholder="Enter sidebar nickname">
            </div>
            <div class="sm-modal-foot">
                <button type="button" id="smCancelNewModalBtn" class="sm-btn-actions" style="padding:7px 14px;">Cancel</button>
                <button type="button" id="smCreateNewBtn" class="sm-btn-new" style="padding:7px 16px;">Save</button>
            </div>
        </div>
    </div>

    <script>
        const SM_CSRF = <?php echo json_encode($csrfToken); ?>;
        const SM_IS_EDIT = <?php echo $isEditView ? 'true' : 'false'; ?>;
        const SM_SIDEBAR_ID = <?php echo (int)$sidebarId; ?>;
        const SM_IS_CUSTOMIZE = <?php echo $isCustomize ? 'true' : 'false'; ?>;

        function smSyncResponsiveShell() {
            if (window.innerWidth < 900) {
                document.querySelector('.body_container')?.classList.remove('menu_open');
                document.querySelector('.main_sidemenu')?.classList.remove('open');
            }
        }
        window.addEventListener('resize', smSyncResponsiveShell);
        smSyncResponsiveShell();

        function smEsc(str) {
            return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
        }

        function smShowAlert(msg, type = 'success') {
            const box = document.getElementById('smAlertBox');
            document.getElementById('smAlertText').textContent = msg;
            box.className = 'sm-alert is-' + type;
        }

        async function smCopyText(txt) {
            try {
                await navigator.clipboard.writeText(txt);
                smShowAlert('Copied: ' + txt, 'info');
            } catch (e) {
                prompt('Copy shortcode:', txt);
            }
        }

        document.addEventListener('click', () => {
            document.querySelectorAll('.sm-actions-menu.open').forEach(m => m.classList.remove('open'));
        });

        function smToggleMenu(e, btn) {
            e.stopPropagation();
            const menu = btn.nextElementSibling;
            const wasOpen = menu.classList.contains('open');
            document.querySelectorAll('.sm-actions-menu.open').forEach(m => m.classList.remove('open'));
            if (!wasOpen) menu.classList.add('open');
        }

        document.getElementById('smRefreshLiveBtn')?.addEventListener('click', async function () {
            const btn = this;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Syncing...';
            try {
                const res = await fetch('api-sidebars.php?action=sync_from_bd');
                const data = await res.json();
                if (data.status === 'success') {
                    smShowAlert(data.message, 'success');
                    if (!SM_IS_EDIT && typeof smLoadList === 'function') smLoadList();
                } else {
                    smShowAlert(data.message || 'Sync failed.', 'error');
                }
            } catch (e) {
                smShowAlert('Network error during sync.', 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa fa-refresh"></i> Refresh Live Site';
            }
        });

        // New Sidebar Modal
        const newModal = document.getElementById('smNewModal');
        function openNewModal() {
            document.getElementById('smNewNickname').value = '';
            newModal.classList.add('open');
            document.getElementById('smNewNickname').focus();
        }
        function closeNewModal() { newModal.classList.remove('open'); }
        document.getElementById('smOpenNewModalBtn')?.addEventListener('click', openNewModal);
        document.getElementById('smCloseNewModalBtn')?.addEventListener('click', closeNewModal);
        document.getElementById('smCancelNewModalBtn')?.addEventListener('click', closeNewModal);
        document.getElementById('smCreateNewBtn')?.addEventListener('click', async function () {
            const name = document.getElementById('smNewNickname').value.trim();
            if (!name) {
                smShowAlert('Please enter a sidebar nickname.', 'error');
                return;
            }
            this.disabled = true;
            try {
                const res = await fetch('api-sidebars.php?action=create', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ name, csrf_token: SM_CSRF })
                });
                const data = await res.json();
                if (data.status === 'success' && data.sidebar_id) {
                    window.location.href = 'sidebarManager.php?sidebar_id=' + data.sidebar_id;
                } else {
                    smShowAlert(data.message || 'Unable to create sidebar.', 'error');
                }
            } catch (e) {
                smShowAlert('Network error creating sidebar.', 'error');
            } finally {
                this.disabled = false;
            }
        });

        // ================= LISTING VIEW =================
        let smCustomAll = [];
        let smDefaultAll = [];
        let smCustomPage = 1;
        let smDefaultPage = 1;
        let smSort = 'id_desc';
        let smHideDates = false;

        async function smLoadList() {
            const params = new URLSearchParams({
                action: 'list',
                status: document.getElementById('smStatusFilter')?.value || '',
                search: document.getElementById('smSearchInput')?.value || '',
                date_field: document.getElementById('smDateField')?.value || 'updated',
                date_from: document.getElementById('smDateFrom')?.value || '',
                date_to: document.getElementById('smDateTo')?.value || '',
                sort: smSort,
            });
            try {
                const res = await fetch('api-sidebars.php?' + params.toString());
                const data = await res.json();
                if (data.status === 'success') {
                    smCustomAll = data.custom_sidebars || [];
                    smDefaultAll = data.default_sidebars || [];
                    smRenderCustom();
                    smRenderDefault();
                } else {
                    smShowAlert(data.message || 'Failed to load sidebars.', 'error');
                }
            } catch (e) {
                smShowAlert('Network error loading sidebars.', 'error');
            }
        }

        function smRenderPager(elId, page, totalPages, cbName) {
            const el = document.getElementById(elId);
            let h = `<button type="button" ${page <= 1 ? 'disabled' : ''} onclick="${cbName}(${page - 1})">&lsaquo;</button>`;
            for (let p = 1; p <= totalPages; p++) {
                h += `<button type="button" class="${p === page ? 'active' : ''}" onclick="${cbName}(${p})">${p}</button>`;
            }
            h += `<button type="button" ${page >= totalPages ? 'disabled' : ''} onclick="${cbName}(${page + 1})">&rsaquo;</button>`;
            el.innerHTML = h;
        }
        window.smGoCustomPage = p => { smCustomPage = p; smRenderCustom(); };
        window.smGoDefaultPage = p => { smDefaultPage = p; smRenderDefault(); };

        function smRenderCustom() {
            const tbody = document.getElementById('smCustomTbody');
            const perPage = parseInt(document.getElementById('smCustomPerPage').value, 10) || 25;
            const total = smCustomAll.length;
            document.getElementById('smCustomCountLabel').textContent = total + (total === 1 ? ' record' : ' records');
            if (total === 0) {
                tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:28px;color:#6b7280;">No custom sidebars found.</td></tr>';
                document.getElementById('smCustomRangeLabel').textContent = '0–0 of 0';
                document.getElementById('smCustomPager').innerHTML = '';
                return;
            }
            const totalPages = Math.max(1, Math.ceil(total / perPage));
            if (smCustomPage > totalPages) smCustomPage = totalPages;
            const start = (smCustomPage - 1) * perPage;
            const slice = smCustomAll.slice(start, start + perPage);
            document.getElementById('smCustomRangeLabel').textContent = `${start + 1}–${Math.min(start + perPage, total)} of ${total}`;
            smRenderPager('smCustomPager', smCustomPage, totalPages, 'smGoCustomPage');

            tbody.innerHTML = slice.map(s => {
                const isEn = s.status === 'enabled';
                const dateDisplay = smHideDates ? 'display:none;' : '';
                return `
                    <tr>
                        <td><input type="checkbox" class="sm-row-cb" value="${s.sidebar_id}" aria-label="Select sidebar ${s.sidebar_id}"></td>
                        <td>${s.sidebar_id}</td>
                        <td style="white-space:nowrap;">
                            <a href="sidebarManager.php?sidebar_id=${s.sidebar_id}" class="sm-btn-edit">Edit</a>
                            <div class="sm-actions-wrap">
                                <button type="button" class="sm-btn-actions" onclick="smToggleMenu(event, this)">Actions <i class="fa fa-chevron-down"></i></button>
                                <div class="sm-actions-menu">
                                    <button type="button" onclick="smCopyText('${smEsc(s.short_code)}')">Copy Shortcode</button>
                                    <button type="button" onclick="smCloneSidebar(${s.sidebar_id})">Clone Sidebar</button>
                                    <button type="button" onclick="smSaveHistory(${s.sidebar_id})">Save History</button>
                                    <button type="button" onclick="smToggleStatus(${s.sidebar_id})">${isEn ? 'Disable Sidebar' : 'Enable Sidebar'}</button>
                                    <button type="button" class="danger" onclick="smDeleteSidebar(${s.sidebar_id}, '${smEsc(s.name)}')">Delete Sidebar</button>
                                </div>
                            </div>
                        </td>
                        <td>
                            <a href="sidebarManager.php?sidebar_id=${s.sidebar_id}" class="sm-name-link">${smEsc(s.name)}</a>
                            <button type="button" class="sm-copy-mini" title="Copy ${smEsc(s.short_code)}" onclick="smCopyText('${smEsc(s.short_code)}')"><i class="fa fa-copy"></i></button>
                        </td>
                        <td><span class="sm-status-pill ${isEn ? 'enabled' : 'disabled'}">${isEn ? 'Enabled' : 'Disabled'}</span></td>
                        <td class="sm-col-date" style="${dateDisplay}"><div class="sm-date-stack"><span>${smEsc(s.created_date)}</span><span class="time">${smEsc(s.created_time)}</span></div></td>
                        <td class="sm-col-date" style="${dateDisplay}"><div class="sm-date-stack"><span>${smEsc(s.updated_date)}</span><span class="time">${smEsc(s.updated_time)}</span></div></td>
                    </tr>
                `;
            }).join('');
        }

        function smRenderDefault() {
            const tbody = document.getElementById('smDefaultTbody');
            const perPage = parseInt(document.getElementById('smDefaultPerPage').value, 10) || 50;
            const total = smDefaultAll.length;
            document.getElementById('smDefaultCountLabel').textContent = total + (total === 1 ? ' record' : ' records');
            if (total === 0) {
                tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;padding:24px;color:#6b7280;">No default sidebars found.</td></tr>';
                document.getElementById('smDefaultRangeLabel').textContent = '0–0 of 0';
                document.getElementById('smDefaultPager').innerHTML = '';
                return;
            }
            const totalPages = Math.max(1, Math.ceil(total / perPage));
            if (smDefaultPage > totalPages) smDefaultPage = totalPages;
            const start = (smDefaultPage - 1) * perPage;
            const slice = smDefaultAll.slice(start, start + perPage);
            document.getElementById('smDefaultRangeLabel').textContent = `${start + 1}–${Math.min(start + perPage, total)} of ${total}`;
            smRenderPager('smDefaultPager', smDefaultPage, totalPages, 'smGoDefaultPage');

            tbody.innerHTML = slice.map(d => `
                <tr>
                    <td style="width:110px;white-space:nowrap;">
                        <a href="sidebarManager.php?sidebar_id=${d.sidebar_id}&isCustomize=1" class="sm-btn-customize">Customize</a>
                    </td>
                    <td style="width:105px;white-space:nowrap;">
                        <div class="sm-actions-wrap" style="margin-left:0;">
                            <button type="button" class="sm-btn-actions" onclick="smToggleMenu(event, this)">Actions <i class="fa fa-chevron-down"></i></button>
                            <div class="sm-actions-menu">
                                <button type="button" onclick="smCopyText('${smEsc(d.short_code)}')">Copy Shortcode</button>
                            </div>
                        </div>
                    </td>
                    <td>
                        <a href="sidebarManager.php?sidebar_id=${d.sidebar_id}&isCustomize=1" class="sm-name-link">${smEsc(d.name)}</a>
                        ${d.has_custom_override ? `<button type="button" class="sm-copy-mini" title="Copy ${smEsc(d.short_code)}" onclick="smCopyText('${smEsc(d.short_code)}')"><i class="fa fa-clone"></i></button>` : ''}
                    </td>
                </tr>
            `).join('');
        }

        async function smActionPost(action, payload) {
            const res = await fetch('api-sidebars.php?action=' + action, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(Object.assign({}, payload, { csrf_token: SM_CSRF }))
            });
            return res.json();
        }
        window.smCloneSidebar = async id => {
            const d = await smActionPost('clone', { sidebar_id: id });
            smShowAlert(d.message || 'Done', d.status === 'success' ? 'success' : 'error');
            if (d.status === 'success') smLoadList();
        };
        window.smSaveHistory = async id => {
            const d = await smActionPost('save_history', { sidebar_id: id });
            smShowAlert(d.message || 'Done', d.status === 'success' ? 'success' : 'error');
        };
        window.smToggleStatus = async id => {
            const d = await smActionPost('toggle_status', { sidebar_id: id });
            smShowAlert(d.message || 'Done', d.status === 'success' ? 'success' : 'error');
            if (d.status === 'success') smLoadList();
        };
        window.smDeleteSidebar = async (id, name) => {
            if (!confirm(`Delete custom sidebar "${name}" (#${id}) from both localhost and Main BD?`)) return;
            const d = await smActionPost('delete', { sidebar_id: id });
            smShowAlert(d.message || 'Done', d.status === 'success' ? 'success' : 'error');
            if (d.status === 'success') smLoadList();
        };

        if (!SM_IS_EDIT) {
            ['smStatusFilter', 'smDateField', 'smDateFrom', 'smDateTo', 'smCustomPerPage'].forEach(id => {
                document.getElementById(id)?.addEventListener('change', () => { smCustomPage = 1; smLoadList(); });
            });
            document.getElementById('smSearchInput')?.addEventListener('input', () => { smCustomPage = 1; smLoadList(); });
            document.getElementById('smDefaultPerPage')?.addEventListener('change', () => { smDefaultPage = 1; smRenderDefault(); });
            document.getElementById('smCompactCustomBtn')?.addEventListener('click', function () {
                this.classList.toggle('active');
                document.getElementById('smCustomTable').classList.toggle('compact');
            });
            document.getElementById('smCompactDefaultBtn')?.addEventListener('click', function () {
                this.classList.toggle('active');
                document.getElementById('smDefaultTable').classList.toggle('compact');
            });
            document.getElementById('smToggleDatesBtn')?.addEventListener('click', function () {
                smHideDates = !smHideDates;
                this.classList.toggle('active', smHideDates);
                document.querySelectorAll('#smCustomTable .sm-col-date').forEach(el => {
                    el.style.display = smHideDates ? 'none' : '';
                });
            });
            document.getElementById('smSelectAll')?.addEventListener('change', function () {
                document.querySelectorAll('.sm-row-cb').forEach(cb => { cb.checked = this.checked; });
            });
            document.querySelectorAll('#smCustomTable th[data-sort]').forEach(th => {
                th.addEventListener('click', function () {
                    const key = this.getAttribute('data-sort');
                    smSort = (smSort === key + '_asc') ? (key + '_desc') : (key + '_asc');
                    smLoadList();
                });
            });
            smLoadList();
        } else {
            // ================= EDIT / CUSTOMIZE VIEW =================
            let smEditorState = { name: '', active: 0, widgets: [] };
            let smInitialJson = '';
            let smDragIdx = null;

            function smMarkDirty() {
                const curJson = JSON.stringify(smEditorState);
                document.getElementById('smUnsavedBar').classList.toggle('visible', curJson !== smInitialJson);
            }

            async function smRefreshPreview() {
                const frame = document.getElementById('smPreviewFrame');
                try {
                    const res = await fetch('api-sidebars.php?action=render_preview', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ widgets: smEditorState.widgets })
                    });
                    const data = await res.json();
                    frame.srcdoc = `<!DOCTYPE html><html><head><link rel="stylesheet" href="https://www.optimizecdn.com/directory/cdn/bootstrap/dist/css/bootstrap.min.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"><style>body{padding:16px;background:#f8fafc;font-family:Inter,sans-serif;}.sm-prev-widget{margin-bottom:14px;}.sm-prev-placeholder{padding:14px;border:1px dashed #cbd5e1;border-radius:6px;background:#fff;text-align:center;color:#475569;margin-bottom:12px;}</style></head><body>${data.html || ''}</body></html>`;
                } catch (e) {}
            }

            function smRenderEditorWidgets() {
                const list = document.getElementById('smWidgetList');
                if (smEditorState.widgets.length === 0) {
                    list.innerHTML = '<div style="text-align:center;padding:36px 12px;color:#6b7280;font-size:13px;">No widgets assigned yet. Use "Add Widgets to Sidebar" above.</div>';
                    return;
                }
                list.innerHTML = smEditorState.widgets.map((wName, idx) => `
                    <div class="sm-widget-item" draggable="true" data-idx="${idx}">
                        <div class="sm-widget-item-left">
                            <i class="fa fa-grip-vertical" style="color:#9ca3af;"></i>
                            <span class="sm-widget-item-name">${smEsc(wName)}</span>
                        </div>
                        <div class="sm-widget-item-actions">
                            <button type="button" class="sm-mini-btn" title="Move up" ${idx === 0 ? 'disabled' : ''} onclick="smMoveWidget(${idx}, -1)"><i class="fa fa-arrow-up"></i></button>
                            <button type="button" class="sm-mini-btn" title="Move down" ${idx === smEditorState.widgets.length - 1 ? 'disabled' : ''} onclick="smMoveWidget(${idx}, 1)"><i class="fa fa-arrow-down"></i></button>
                            <button type="button" class="sm-mini-btn" title="Copy Shortcode" onclick="smCopyText('[widget=${smEsc(wName)}]')"><i class="fa fa-copy"></i></button>
                            <button type="button" class="sm-mini-btn danger" title="Remove from Sidebar" onclick="smRemoveWidget(${idx})"><i class="fa fa-trash"></i></button>
                        </div>
                    </div>
                `).join('');

                list.querySelectorAll('.sm-widget-item').forEach(el => {
                    el.addEventListener('dragstart', () => { smDragIdx = parseInt(el.dataset.idx, 10); });
                    el.addEventListener('dragover', e => e.preventDefault());
                    el.addEventListener('drop', e => {
                        e.preventDefault();
                        const targetIdx = parseInt(el.dataset.idx, 10);
                        if (smDragIdx === null || smDragIdx === targetIdx) return;
                        const moved = smEditorState.widgets.splice(smDragIdx, 1)[0];
                        smEditorState.widgets.splice(targetIdx, 0, moved);
                        smDragIdx = null;
                        smRenderEditorWidgets();
                        smMarkDirty();
                        smRefreshPreview();
                    });
                });
            }

            window.smMoveWidget = (idx, dir) => {
                const newIdx = idx + dir;
                if (newIdx < 0 || newIdx >= smEditorState.widgets.length) return;
                const tmp = smEditorState.widgets[idx];
                smEditorState.widgets[idx] = smEditorState.widgets[newIdx];
                smEditorState.widgets[newIdx] = tmp;
                smRenderEditorWidgets();
                smMarkDirty();
                smRefreshPreview();
            };
            window.smRemoveWidget = idx => {
                smEditorState.widgets.splice(idx, 1);
                smRenderEditorWidgets();
                smMarkDirty();
                smRefreshPreview();
            };

            async function smLoadEditor() {
                const res = await fetch(`api-sidebars.php?action=get_sidebar&sidebar_id=${SM_SIDEBAR_ID}&isCustomize=${SM_IS_CUSTOMIZE ? 1 : 0}`);
                const data = await res.json();
                if (data.status !== 'success') {
                    smShowAlert(data.message || 'Unable to load sidebar.', 'error');
                    return;
                }
                const sb = data.sidebar;
                smEditorState = {
                    name: sb.name,
                    active: parseInt(sb.active ?? 0, 10),
                    widgets: (data.widgets || []).map(w => w.widget_name),
                };
                smInitialJson = JSON.stringify(smEditorState);
                document.getElementById('smEditorTitle').textContent = sb.name;

                const pill = document.getElementById('smEditorStatusPill');
                if (pill) {
                    const isEn = smEditorState.active === 0;
                    pill.className = 'sm-status-pill ' + (isEn ? 'enabled' : 'disabled');
                    pill.textContent = isEn ? 'Enabled' : 'Disabled';
                }

                // Populate widget picker
                const picker = document.getElementById('smWidgetPicker');
                picker.innerHTML = '<option value="">Add Widgets to Sidebar...</option>' +
                    (data.all_widgets || []).map(w => `<option value="${smEsc(w.widget_name)}">${smEsc(w.widget_name)}</option>`).join('');

                // Populate Switch Sidebar
                const sw = document.getElementById('smSwitchSidebar');
                let swHtml = '<option value="">Switch Sidebar...</option>';
                if ((data.switch_custom || []).length) {
                    swHtml += '<optgroup label="Custom Sidebars">' + data.switch_custom.map(c => `<option value="sidebarManager.php?sidebar_id=${c.sidebar_id}">${smEsc(c.name)} (#${c.sidebar_id})</option>`).join('') + '</optgroup>';
                }
                if ((data.switch_default || []).length) {
                    swHtml += '<optgroup label="Default Sidebars">' + data.switch_default.map(d => `<option value="sidebarManager.php?sidebar_id=${d.sidebar_id}&isCustomize=1">${smEsc(d.name)}</option>`).join('') + '</optgroup>';
                }
                sw.innerHTML = swHtml;
                sw.onchange = () => { if (sw.value) window.location.href = sw.value; };

                // Editor Actions Menu
                const menu = document.getElementById('smEditorActionsMenu');
                menu.innerHTML = `<button type="button" onclick="smCopyText('${smEsc(sb.short_code)}')">Copy Shortcode</button>` +
                    (!SM_IS_CUSTOMIZE ? `<button type="button" onclick="smSaveHistory(${sb.sidebar_id})">Save History</button><button type="button" onclick="smToggleStatus(${sb.sidebar_id}).then(()=>location.reload())">${smEditorState.active === 0 ? 'Disable Sidebar' : 'Enable Sidebar'}</button>` : '');

                smRenderEditorWidgets();
                smRefreshPreview();
                smMarkDirty();
            }

            document.getElementById('smEditorActionsBtn')?.addEventListener('click', e => smToggleMenu(e, e.currentTarget));
            document.getElementById('smAddWidgetBtn')?.addEventListener('click', () => {
                const picker = document.getElementById('smWidgetPicker');
                const val = picker.value.trim();
                if (!val) return;
                smEditorState.widgets.push(val);
                picker.value = '';
                smRenderEditorWidgets();
                smMarkDirty();
                smRefreshPreview();
            });
            document.getElementById('smRenameBtn')?.addEventListener('click', () => {
                const next = prompt('Rename sidebar:', smEditorState.name);
                if (next && next.trim() !== '') {
                    smEditorState.name = next.trim();
                    document.getElementById('smEditorTitle').textContent = smEditorState.name;
                    smMarkDirty();
                }
            });
            document.getElementById('smRefreshPreviewBtn')?.addEventListener('click', smRefreshPreview);
            document.getElementById('smDiscardBtn')?.addEventListener('click', () => {
                smEditorState = JSON.parse(smInitialJson);
                document.getElementById('smEditorTitle').textContent = smEditorState.name;
                smRenderEditorWidgets();
                smRefreshPreview();
                smMarkDirty();
            });
            document.getElementById('smSaveBtn')?.addEventListener('click', async function () {
                this.disabled = true;
                try {
                    const data = await smActionPost('update', {
                        sidebar_id: SM_SIDEBAR_ID,
                        is_customize: SM_IS_CUSTOMIZE,
                        name: smEditorState.name,
                        active: smEditorState.active,
                        widgets: smEditorState.widgets,
                    });
                    if (data.status === 'success') {
                        smShowAlert(data.message, 'success');
                        if (SM_IS_CUSTOMIZE && data.sidebar_id) {
                            window.location.href = 'sidebarManager.php?sidebar_id=' + data.sidebar_id;
                            return;
                        }
                        smInitialJson = JSON.stringify(smEditorState);
                        smMarkDirty();
                    } else {
                        smShowAlert(data.message || 'Save failed.', 'error');
                    }
                } catch (e) {
                    smShowAlert('Network error saving sidebar.', 'error');
                } finally {
                    this.disabled = false;
                }
            });

            smLoadEditor();
        }
    </script>
</body>
</html>
