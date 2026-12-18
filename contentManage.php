<?php
// contentManage.php - Web Page Builder (Pixel-Perfect Main BD Replication + Two-Way API Sync)
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/bd_template_helpers.php';
requireAdminSession();

$current_page = 'contentManage.php';
$faction = strtolower(trim((string)($_GET['faction'] ?? '')));
$seoId = (int)($_GET['seo_id'] ?? 0);
$isDuplicate = !empty($_GET['duplicate']);
$isEditMode = ($faction === 'edittemplate' && $seoId > 0);
$isAddMode = ($faction === 'addtemplate');
$isEditorView = ($isEditMode || $isAddMode);

date_default_timezone_set('Asia/Kolkata');
$websiteTimeStr = date('D, M j Y h:i a') . ' UTC+05:30';
$publicBase = rtrim(BD_PUBLIC_URL, '/');
$localSiteBasePath = function_exists('bd_get_site_base_path') ? rtrim((string)bd_get_site_base_path(), '/') : '/CloneBD-Site-58413';
$csrfToken = (string)($_SESSION['csrf_token'] ?? '');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0">
    <title>StitchShe Administration Console - Web Page Builder</title>

    <link rel="stylesheet" href="https://www.optimizecdn.com/directory/cdn/bootstrap/dist/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="shell.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap">

<?php if ($isEditorView): ?>
    <!-- Froala Editor CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/froala-editor@4.1.4/css/froala_editor.pkgd.min.css">
    <!-- CodeMirror CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/theme/material-darker.min.css">
<?php endif; ?>

    <style>
        :root {
            --sidebar-bg: #1b1c1e;
            --sidebar-hover: #252628;
            --sidebar-active-bg: #00796b;
            --bg-body: #ffffff;
        }

        html, body.body {
            background-color: var(--sidebar-bg) !important;
            font-family: 'Inter', "Inter Fallback", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            max-width: 100%;
            overflow-x: hidden;
        }

        .body_container.bd\:shell-main {
            background-color: #ffffff;
            min-height: calc(100vh - 42px);
            padding: 0 24px 40px 24px;
            border-top-left-radius: 12px;
        }

        /* Subheader bar */
        .wp-header-bar {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 14px;
            padding: 10px 0 6px 0;
            font-size: 11.5px;
            color: #636f7c;
        }
        .wp-header-bar .build-ver { font-weight: 600; color: #253342; }
        .wp-header-bar .admin-refresh-cache {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #253342;
            color: #fff;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 11.5px;
            font-weight: 600;
            text-decoration: none;
        }
        .wp-header-bar .admin-refresh-cache:hover { background: #1c2733; color: #fff; }
        .wp-sync-btn {
            color: #0d9364;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
        }
        .wp-sync-btn:hover { color: #09724d; text-decoration: underline; }

        /* Top Banner + New Web Page Button */
        .wp-top-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin: 8px 0 16px 0;
            flex-wrap: wrap;
        }
        p.alert.alert_info {
            margin: 0;
            padding: 9px 14px;
            background: #f5f8fa;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            font-size: 14px;
            line-height: 21px;
            color: #636f7c;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        p.alert.alert_info .info-icon { color: #276ccf; font-size: 15px; }
        p.alert.alert_info b { color: #253342; font-weight: 600; }

        .sbuttonwiz.add-new-btn {
            background-color: #276ccf;
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            line-height: 19.5px;
            padding: 10px 14px;
            border-radius: 7px;
            border: none;
            min-height: 40px;
            height: 40px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            cursor: pointer;
            box-shadow: 0 1px 2px rgba(0,0,0,0);
            transition: background-color 0.15s ease;
        }
        .sbuttonwiz.add-new-btn:hover { background-color: #1f5bb5; color: #fff; text-decoration: none; }

        /* Sync Status Alert */
        .wp-sync-alert {
            padding: 10px 14px;
            border-radius: 6px;
            margin-bottom: 14px;
            font-size: 13px;
            font-weight: 500;
            display: none;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .wp-sync-alert.is-success { background: #e8f8f2; border: 1px solid #9ae6cb; color: #0b6b49; }
        .wp-sync-alert.is-error { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; }
        .wp-sync-alert.is-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1d4ed8; }

        /* Dark Toolbar (#table-header-module) */
        #table-header-module {
            background-color: #253342;
            padding: 12px 14px;
            border-top-left-radius: 7px;
            border-top-right-radius: 7px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .wp-toolbar-left, .wp-toolbar-right {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        select.select-sm {
            background-color: #ffffff;
            color: #000000;
            font-size: 11px;
            font-weight: 600;
            line-height: 16.5px;
            height: 34px;
            width: 145px;
            max-width: 145px;
            padding: 0 24px 0 13px;
            border: 0.8px solid #e6e6e6;
            border-radius: 5px;
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='8' viewBox='0 0 16 8'%3E%3Cpath fill='%23333' d='M4 2l4 4 4-4z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: calc(100% - 5px) 13px;
            background-size: 16px 8px;
            cursor: pointer;
        }

        .sbuttonwiz.sbuttonwiz-sm.white-bg {
            background-color: transparent;
            color: #ebeff3;
            box-shadow: 0 0 0 1px inset #ebeff3;
            font-size: 12px;
            font-weight: 600;
            height: 34px;
            line-height: 34px;
            padding: 0 15px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
        }
        .sbuttonwiz.sbuttonwiz-sm.white-bg:hover { background-color: rgba(255,255,255,0.1); }

        .wp-search-wrap {
            position: relative;
            display: inline-flex;
            align-items: center;
        }
        .wp-search-wrap .fa-search {
            position: absolute;
            left: 10px;
            color: #666;
            font-size: 12px;
            pointer-events: none;
        }
        input.keyword_search {
            background-color: #ffffff;
            color: #444444;
            font-size: 11px;
            font-weight: 400;
            height: 34px;
            line-height: 34px;
            width: 155px;
            padding: 6px 8px 6px 30px;
            border: 1px solid #ffffff;
            border-radius: 5px;
            outline: none;
        }

        /* Listing Table */
        .wp-table-wrap {
            border: 1px solid #e2e8f0;
            border-top: none;
            border-bottom-left-radius: 7px;
            border-bottom-right-radius: 7px;
            overflow: visible;
        }
        table#irow.regtext {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
            background: #ffffff;
        }
        table#irow.regtext thead th {
            background-color: #e8edf2;
            color: #253342;
            font-size: 14px;
            font-weight: 600;
            line-height: 20px;
            padding: 10px 15px;
            text-align: left;
            border-right: 1px solid #dddddd;
            border-bottom: none;
        }
        table#irow.regtext thead th:last-child { border-right: none; }
        table#irow.regtext thead th.center { text-align: center; width: 42px; }

        table#irow.regtext tbody tr {
            border-top: 1px solid #eef2f6;
            transition: background-color 0.12s ease;
        }
        table#irow.regtext tbody tr:nth-child(even) { background-color: #f9fbfd; }
        table#irow.regtext tbody tr:hover { background-color: #f2f6fa; }
        table#irow.regtext tbody td {
            padding: 12px 15px;
            vertical-align: middle;
            font-size: 13px;
            color: #253342;
        }
        table#irow.regtext tbody td.center { text-align: center; }

        .sbuttonwiz4.btn-sm {
            background-color: #264966;
            color: #ffffff;
            font-size: 12px;
            font-weight: 600;
            height: 34px;
            line-height: 34px;
            padding: 0 15px;
            border-radius: 5px;
            display: inline-block;
            text-decoration: none;
            border: none;
        }
        .sbuttonwiz4.btn-sm:hover { background-color: #1d3950; color: #fff; text-decoration: none; }

        /* Actions Dropdown */
        .wp-actions-wrap {
            position: relative;
            display: inline-block;
            margin-left: 8px;
        }
        .wp-actions-btn {
            background-color: #f2f5f8;
            color: #253342;
            box-shadow: 0 0 0 1px #dddddd inset;
            font-size: 12px;
            font-weight: 600;
            height: 34px;
            line-height: 34px;
            padding: 0 12px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .wp-actions-btn:hover { background-color: #e6ecf2; }
        .wp-actions-menu {
            display: none;
            position: absolute;
            top: 36px;
            left: 0;
            min-width: 140px;
            background: #ffffff;
            border: 1px solid #d9e1e8;
            border-radius: 6px;
            box-shadow: 0 6px 18px rgba(0,0,0,0.12);
            z-index: 999;
            padding: 4px 0;
        }
        .wp-actions-menu.open { display: block; }
        .wp-actions-menu a {
            display: block;
            padding: 7px 14px;
            font-size: 12.5px;
            color: #253342;
            text-decoration: none;
            font-weight: 500;
        }
        .wp-actions-menu a:hover { background-color: #f2f5f8; color: #276ccf; }
        .wp-actions-menu a.danger { color: #dc2626; }
        .wp-actions-menu a.danger:hover { background-color: #fef2f2; }

        /* Thumbnail */
        .wp-thumb-box {
            width: 112px;
            height: 63px;
            border-radius: 4px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            background: #f5f7fa;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .wp-thumb-box img {
            width: 112px;
            height: 63px;
            object-fit: cover;
            display: block;
        }

        /* Page Details Cell */
        .wp-page-title {
            color: #276ccf;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 3px;
        }
        .wp-page-title:hover { text-decoration: underline; color: #1d57ad; }
        .wp-page-meta {
            display: flex;
            align-items: center;
            gap: 14px;
            font-size: 12px;
            color: #636f7c;
        }

        /* Permalink Cell */
        .wp-permalink-cell {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .wp-permalink-left {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12.5px;
            color: #4b5563;
            word-break: break-all;
        }
        .wp-copy-btn {
            color: #636f7c;
            cursor: pointer;
            font-size: 13px;
            background: none;
            border: none;
            padding: 2px 4px;
        }
        .wp-copy-btn:hover { color: #276ccf; }
        .wp-permalink-link { color: #276ccf; text-decoration: none; }
        .wp-permalink-link:hover { text-decoration: underline; }

        .disabled-label.blue {
            background-color: #f1f2f3;
            color: rgba(0, 0, 0, 0.65);
            box-shadow: 0 0 0 1px rgba(37, 51, 66, 0.1) inset;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 3px;
            white-space: nowrap;
        }

        /* Pagination Footer */
        .wp-pagination-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 4px 0 4px;
            font-size: 13px;
            color: #636f7c;
        }
        .wp-pager-btns {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .paginate_button {
            min-width: 30px;
            height: 30px;
            line-height: 28px;
            padding: 0 10px;
            border-radius: 4px;
            border: 1px solid #d9e1e8;
            background: #fff;
            color: #253342;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-align: center;
        }
        .paginate_button.current {
            background-color: #0091ae;
            border-color: #0091ae;
            color: #ffffff;
            font-weight: 900;
        }
        .paginate_button:disabled { opacity: 0.45; cursor: not-allowed; }

        .wp-empty-state {
            text-align: center;
            padding: 42px 20px;
            color: #636f7c;
        }
        .wp-empty-state h4 { color: #253342; font-weight: 600; margin-bottom: 6px; }

        /* ==================================================================
           EDITOR VIEW (ADD / EDIT WEB PAGE)
           ================================================================== */
        .wp-editor-topbar {
            background: #253342;
            color: #fff;
            padding: 10px 16px;
            border-radius: 7px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
            flex-wrap: wrap;
        }
        .wp-back-btn {
            background: rgba(255,255,255,0.12);
            color: #fff;
            padding: 6px 12px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .wp-back-btn:hover { background: rgba(255,255,255,0.22); color: #fff; text-decoration: none; }

        .wp-permalink-editor {
            display: flex;
            align-items: center;
            background: #fff;
            border-radius: 5px;
            overflow: hidden;
            flex: 1;
            max-width: 580px;
            min-width: 240px;
        }
        .wp-permalink-prefix {
            background: #eef2f6;
            color: #4b5563;
            padding: 7px 10px;
            font-size: 12px;
            font-weight: 600;
            border-right: 1px solid #d9e1e8;
            white-space: nowrap;
        }
        .wp-permalink-input {
            border: none;
            padding: 7px 10px;
            font-size: 12.5px;
            color: #111827;
            width: 100%;
            outline: none;
        }
        .wp-permalink-static {
            padding: 7px 12px;
            font-size: 12.5px;
            color: #253342;
            font-weight: 600;
            background: #f8fafc;
            width: 100%;
        }

        .wp-save-btn {
            background-color: #038a72;
            color: #ffffff;
            font-size: 12px;
            font-weight: 600;
            height: 34px;
            line-height: 34px;
            min-width: 120px;
            padding: 0 16px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
        }
        .wp-save-btn:hover { background-color: #02725e; }
        .wp-save-btn:disabled { opacity: 0.65; cursor: wait; }

        .wp-titles-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-bottom: 16px;
        }
        @media (max-width: 900px) { .wp-titles-grid { grid-template-columns: 1fr; } }

        .wp-field-box label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #253342;
            margin-bottom: 5px;
        }
        .wp-field-box textarea, .wp-field-box input[type="text"], .wp-field-box select {
            width: 100%;
            border: 1px solid #d1d5db;
            border-radius: 5px;
            padding: 8px 10px;
            font-size: 13px;
            color: #111827;
            background: #fff;
        }

        .wp-editor-layout {
            display: grid;
            grid-template-columns: 1fr 330px;
            gap: 18px;
            align-items: start;
        }
        @media (max-width: 1100px) { .wp-editor-layout { grid-template-columns: 1fr; } }

        /* Scoped Responsive Styles for Web Page Builder Listing View Only */
        @media (max-width: 1024px) {
            #content_manage_form .wp-table-wrap {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                max-width: 100%;
            }
            #content_manage_form #table-header-module {
                flex-direction: column;
                align-items: stretch;
            }
            #content_manage_form .wp-toolbar-left,
            #content_manage_form .wp-toolbar-right {
                width: 100%;
            }
            #content_manage_form .wp-toolbar-right {
                justify-content: flex-start;
            }
        }

        @media (max-width: 768px) {
            .body_container.bd\:shell-main {
                padding: 0 14px 28px 14px;
                max-width: 100%;
                box-sizing: border-box;
            }
            .wp-header-bar {
                flex-wrap: wrap;
                justify-content: flex-start;
                gap: 8px 12px;
            }
            .wp-top-row {
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }
            .wp-top-row p.alert.alert_info {
                width: 100%;
                box-sizing: border-box;
                flex-wrap: wrap;
            }
            .wp-top-row .sbuttonwiz.add-new-btn {
                align-self: flex-start;
            }
            #content_manage_form select.select-sm {
                flex: 1 1 150px;
                width: auto;
                max-width: 100%;
            }
            #content_manage_form .wp-search-wrap {
                flex: 1 1 180px;
                max-width: 100%;
            }
            #content_manage_form input.keyword_search {
                width: 100%;
                box-sizing: border-box;
            }
            #content_manage_form .wp-permalink-cell {
                flex-wrap: wrap;
                gap: 6px;
            }
            #content_manage_form .wp-permalink-left {
                word-break: break-word;
                overflow-wrap: anywhere;
            }
            #content_manage_form .wp-pagination-bar {
                flex-wrap: wrap;
                gap: 10px;
            }
        }

        @media (max-width: 480px) {
            .body_container.bd\:shell-main {
                padding: 0 10px 24px 10px;
            }
            .wp-top-row .sbuttonwiz.add-new-btn {
                width: 100%;
                justify-content: center;
            }
            #content_manage_form #table-header-module {
                padding: 10px;
            }
            #content_manage_form .wp-toolbar-left {
                flex-wrap: nowrap;
            }
            #content_manage_form .wp-toolbar-left select.select-sm {
                flex: 1 1 auto;
                min-width: 0;
            }
            #content_manage_form .wp-toolbar-right select.select-sm,
            #content_manage_form .wp-toolbar-right .wp-search-wrap {
                flex: 1 1 100%;
                width: 100%;
                max-width: 100%;
            }
        }

        .wp-panel {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            overflow: hidden;
        }
        .wp-tabs {
            display: flex;
            background: #f4f6f9;
            border-bottom: 1px solid #e2e8f0;
            flex-wrap: wrap;
        }
        .wp-tab-btn {
            padding: 11px 16px;
            font-size: 13px;
            font-weight: 600;
            color: #4b5563;
            background: transparent;
            border: none;
            border-bottom: 2px solid transparent;
            cursor: pointer;
        }
        .wp-tab-btn.active {
            background: #ffffff;
            color: #276ccf;
            border-bottom-color: #276ccf;
        }
        .wp-tab-pane { display: none; padding: 16px; }
        .wp-tab-pane.active { display: block; }

        .wp-sidebar-section { margin-bottom: 16px; }
        .wp-char-count { font-size: 11px; color: #6b7280; float: right; font-weight: 400; }

        .wp-check-row {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 5px 0;
            font-size: 12.5px;
            color: #253342;
            cursor: pointer;
        }
        .wp-elements-acc details {
            border-bottom: 1px solid #eef2f6;
            padding: 8px 0;
        }
        .wp-elements-acc summary {
            font-size: 12.5px;
            font-weight: 600;
            color: #253342;
            cursor: pointer;
        }
        .wp-el-chip {
            display: inline-block;
            margin: 5px 4px 0 0;
            padding: 5px 9px;
            font-size: 11.5px;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            cursor: pointer;
            color: #1e293b;
        }
        .wp-el-chip:hover { background: #e0ecff; border-color: #276ccf; color: #1d4ed8; }
        .CodeMirror { border: 1px solid #d1d5db; border-radius: 5px; height: 220px; font-size: 12.5px; }

        /* Scoped Main BD UI & Alignment Match for Web Page Builder (#wpEditorForm) */
        #wpEditorForm .wp-editor-topbar {
            background: transparent;
            color: #111827;
            padding: 0;
            border-radius: 0;
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 10px 12px;
            align-items: center;
            margin-bottom: 10px;
        }
        #wpEditorForm .wp-back-btn {
            grid-column: 1 / -1;
            justify-self: start;
            background: #ffffff;
            color: #374151;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            padding: 5px 12px;
            font-size: 12.5px;
            font-weight: 600;
        }
        #wpEditorForm .wp-back-btn:hover {
            background: #f3f4f6;
            color: #111827;
        }
        #wpEditorForm .wp-permalink-editor {
            grid-column: 1;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            max-width: 440px;
            height: 34px;
        }
        #wpEditorForm .wp-permalink-prefix {
            background: #e5e7eb;
            color: #4b5563;
            border-right: 1px solid #d1d5db;
            padding: 6px 10px;
            font-size: 12px;
            height: 100%;
            display: inline-flex;
            align-items: center;
        }
        #wpEditorForm .wp-permalink-input {
            padding: 6px 10px;
            font-size: 12.5px;
            height: 100%;
        }
        #wpEditorForm .wp-save-btn {
            grid-column: 2;
            justify-self: end;
            background-color: #038a72;
            border-radius: 4px;
            height: 34px;
            line-height: 34px;
            font-size: 12.5px;
            padding: 0 16px;
        }
        #wpEditorForm > .wp-titles-grid {
            grid-template-columns: 1fr;
            gap: 8px;
            margin-bottom: 12px;
        }
        #wpEditorForm > .wp-titles-grid > .wp-field-box > label {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }
        #wpEditorForm > .wp-titles-grid > .wp-field-box > textarea {
            height: 36px;
            min-height: 36px;
            padding: 7px 12px;
            font-size: 13.5px;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            resize: vertical;
            line-height: 1.4;
        }
        #wpEditorForm .wp-editor-layout {
            grid-template-columns: 1fr 300px;
            gap: 14px;
        }
        @media (max-width: 1100px) {
            #wpEditorForm .wp-editor-layout { grid-template-columns: 1fr; }
        }
        #wpEditorForm .wp-panel {
            border: none;
            border-radius: 4px;
            overflow: visible;
            background: transparent;
        }
        #wpEditorForm .wp-tabs {
            background: transparent;
            border-bottom: 1px solid #d1d5db;
            gap: 4px;
            padding: 0;
        }
        #wpEditorForm .wp-tab-btn {
            background: #e2e8f0;
            color: #374151;
            border: 1px solid #d1d5db;
            border-bottom: none;
            border-radius: 4px 4px 0 0;
            padding: 8px 14px;
            font-size: 12.5px;
            font-weight: 600;
        }
        #wpEditorForm .wp-tab-btn.active {
            background: #ffffff;
            color: #111827;
            border-color: #d1d5db;
            border-top: 2px solid #2563eb;
            border-bottom: 1px solid #ffffff;
            margin-bottom: -1px;
            position: relative;
            z-index: 2;
        }
        #wpEditorForm .wp-tab-pane.active {
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-top: none;
            border-radius: 0 0 4px 4px;
            padding: 14px;
        }
        #wpEditorForm #paneContent .fr-box.fr-basic {
            border: 1px solid #e2e8f0;
            border-radius: 4px;
        }
        #wpEditorForm #paneContent .fr-toolbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 4px 6px;
        }
        #wpEditorForm #sideEditorTabs {
            flex-wrap: nowrap;
        }
        #wpEditorForm #sideEditorTabs .wp-tab-btn {
            flex: 1 1 0;
            white-space: nowrap;
            text-align: center;
            padding: 8px 10px;
        }
        #wpEditorForm #sideInfo {
            padding: 12px;
        }
        #wpEditorForm #sideInfo .wp-sidebar-section {
            margin-bottom: 10px;
        }
        #wpEditorForm #sideInfo #wrap_seo_type,
        #wpEditorForm #sideInfo #wrap_private_page {
            display: grid;
            grid-template-columns: 96px 1fr;
            align-items: center;
            gap: 8px;
        }
        #wpEditorForm #sideInfo #wrap_seo_type label,
        #wpEditorForm #sideInfo #wrap_private_page label {
            margin-bottom: 0;
            font-size: 12px;
            font-weight: 600;
            color: #253342;
        }
        #wpEditorForm #sideInfo #wrap_private_page label::before {
            content: "\f023";
            font-family: FontAwesome;
            margin-right: 5px;
            color: #374151;
        }
        #wpEditorForm #sideInfo input[type="text"],
        #wpEditorForm #sideInfo select {
            height: 32px;
            padding: 4px 8px;
            font-size: 12px;
            border-radius: 4px;
        }
        #wpEditorForm .wp-editor-layout > div:last-child > .wp-panel:last-child {
            padding: 0 !important;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            overflow: hidden;
            background: #ffffff;
        }
        #wpEditorForm .wp-editor-layout > div:last-child > .wp-panel:last-child > h5 {
            background: #253342 !important;
            color: #ffffff !important;
            padding: 10px 14px !important;
            margin: 0 !important;
            font-size: 13.5px !important;
            font-weight: 600 !important;
        }
        #wpEditorForm .wp-editor-layout > div:last-child > .wp-panel:last-child > h5::before {
            content: "\f00a";
            font-family: FontAwesome;
            margin-right: 8px;
        }
        #wpEditorForm .wp-elements-acc {
            padding: 10px 12px;
            max-height: 460px;
            overflow-y: auto;
            background: #ffffff;
        }
        #wpEditorForm .wp-elements-acc::before {
            content: "\f05a   Drag Elements Into Text Editor";
            font-family: FontAwesome, 'Inter', sans-serif;
            display: block;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 7px 10px;
            font-size: 12px;
            color: #374151;
            background: #ffffff;
            margin-bottom: 10px;
        }
        #wpEditorForm .wp-elements-acc details {
            border-bottom: 1px solid #eef2f6;
            padding: 6px 0 10px 0;
        }
        #wpEditorForm .wp-elements-acc details > div {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            padding-top: 8px;
        }
        #wpEditorForm .wp-el-chip {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin: 0;
            padding: 10px 8px;
            min-height: 68px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            font-size: 11.5px;
            font-weight: 600;
            color: #374151;
            text-align: center;
        }
        #wpEditorForm .wp-el-chip::after {
            font-family: FontAwesome;
            font-size: 18px;
            color: #64748b;
            font-weight: 400;
        }
        #wpEditorForm .wp-elements-acc details:first-of-type .wp-el-chip:nth-child(1)::after { content: "\f1dc"; }
        #wpEditorForm .wp-elements-acc details:first-of-type .wp-el-chip:nth-child(2)::after { content: "\f036"; }
        #wpEditorForm .wp-elements-acc details:first-of-type .wp-el-chip:nth-child(3)::after { content: "\f0c1"; }
        #wpEditorForm .wp-elements-acc details:first-of-type .wp-el-chip:nth-child(4)::after { content: "\f068"; }
        #wpEditorForm .wp-elements-acc details:first-of-type .wp-el-chip:nth-child(5)::after { content: "\f044"; }
        #wpEditorForm .wp-elements-acc details:nth-of-type(2) .wp-el-chip:nth-child(1)::after { content: "\f0db"; }
        #wpEditorForm .wp-elements-acc details:nth-of-type(2) .wp-el-chip:nth-child(2)::after { content: "\f0a1"; }
    </style>
</head>
<body id="body" class="body">

    <!-- TOP NAVIGATION BAR -->
    <div class="top_menu bd:shell-top">
        <div class="top_menu_left bd:shell-top-left">
            <a class="switch-website-link bd:shell-top-link" href="dashboard.php" target="_self">
                <i class="bi bi-arrow-left-circle fa-fw"></i>
                <span class="switch-website-text">Switch Website</span>
            </a>
        </div>

        <div class="bd-universal-search" id="universalSearchContainer">
            <div class="universal-search-filter-wrapper">
                <select class="universal-search-filter" id="universalSearchFilter" aria-label="Filter search">
                    <option value="all">All</option>
                    <option value="Members">Members</option>
                    <option value="Web Pages" selected>Web Pages</option>
                    <option value="Forms">Forms</option>
                </select>
                <i class="universal-search-filter-icon bi bi-chevron-down"></i>
            </div>
            <div class="universal-search-main" role="search">
                <input type="text" class="universal-search-input" id="universalSearchInput" placeholder="Search Website..." autocomplete="off">
                <i class="universal-search-icon bi bi-search"></i>
            </div>
        </div>

        <div class="top_menu_right bd:shell-top-right">
            <div class="quick_links bd:shell-top-links">
                <div class="action-links-container header-create-actions bd:shell-quick">
                    <span><i class="bi bi-stars"></i><span>Quick Create</span><i class="bi bi-chevron-down dropdown_toggle"></i></span>
                </div>
                <a class="header-button-link bd:shell-top-action" href="http://localhost/CloneBD-Site-58413/home.php" target="_blank">
                    <span>Visit Website <i class="bi bi-box-arrow-up-right"></i></span>
                </a>
                <div class="bdx bd:shell-account">
                    <button type="button">
                        <i class="bi bi-person-circle"></i><span>My Account</span><i class="bi bi-chevron-down bd:menu-caret"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- REUSED ADMIN SIDEBAR -->
    <?php include __DIR__ . '/sidebar.php'; ?>

    <!-- MAIN CONTENT AREA -->
    <div class="body_container bd:shell-main menu_open" data-shell-main="">

        <!-- Subheader -->
        <div class="wp-header-bar">
            <span class="build-ver">Build Version: 4.0</span>
            <span class="site-time">Website Time: <?php echo htmlspecialchars($websiteTimeStr); ?></span>
            <a href="javascript:void(0);" class="wp-sync-btn" id="btnSyncFromBd" title="Sync webpages from Main BD">
                <i class="fa fa-refresh"></i> Sync from BD
            </a>
            <a href="javascript:location.reload();" class="admin-refresh-cache">
                <i class="fa fa-refresh"></i> Refresh Live Site
            </a>
        </div>

        <div id="wpSyncAlert" class="wp-sync-alert">
            <span id="wpSyncAlertText"></span>
            <button type="button" onclick="document.getElementById('wpSyncAlert').style.display='none'" style="background:none;border:none;font-size:15px;cursor:pointer;">&times;</button>
        </div>

<?php if (!$isEditorView): ?>
        <!-- ==============================================================
             LISTING VIEW (contentManage.php)
             ============================================================== -->
        <div class="wp-top-row">
            <p class="alert alert_info">
                <i class="fa fa-info-circle info-icon"></i>
                <span><b>Web Page Builder</b> – Create and manage individual static web pages and landing pages</span>
            </p>
            <a class="sbuttonwiz add-new-btn" href="contentManage.php?faction=addtemplate&amp;template_type=">
                New Web Page <i class="fa fa-plus"></i>
            </a>
        </div>

        <form id="content_manage_form" onsubmit="return false;">
            <div id="table-header-module">
                <div class="wp-toolbar-left">
                    <select id="bulkActionsSelect" class="select-sm" aria-label="Bulk Actions">
                        <option value="" selected>Bulk Actions</option>
                        <option value="delete">Delete Pages</option>
                    </select>
                    <button type="button" id="bulkApplyBtn" class="sbuttonwiz sbuttonwiz-sm white-bg">Apply</button>
                </div>

                <div class="wp-toolbar-right">
                    <select id="privatePage" class="select-sm" aria-label="Filter by Access">
                        <option value="">Any Access Level</option>
                        <option value="public">Public For Everyone</option>
                        <option value="members">Only Allow Members</option>
                        <option value="digital_products">Digital Products Buyers</option>
                    </select>

                    <select id="seoTypePage" class="select-sm" aria-label="Filter by Type">
                        <option value="">Any Page Type</option>
                        <option value="home">Home Page</option>
                        <option value="content">Single Web Page</option>
                        <option value="post_search">Post Search Results</option>
                        <option value="profile_search_results">Member Search Results</option>
                        <option value="custom_widget">Custom Widget as Web Page</option>
                        <option value="password_retrieval_page">Password Retrieval Page</option>
                        <option value="unsubscribed">Unsubscribed Page</option>
                    </select>

                    <select id="sortSelect" class="select-sm table-order" aria-label="Sort Webpages">
                        <option value="id_asc" selected>Page ID Low - High</option>
                        <option value="id_desc">Page ID High - Low</option>
                        <option value="name_asc">Name A - Z</option>
                        <option value="name_desc">Name Z - A</option>
                        <option value="updated_asc">Last Update - Ascending</option>
                        <option value="updated_desc">Last Update - Descending</option>
                        <option value="url_asc">URL A - Z</option>
                        <option value="url_desc">URL Z - A</option>
                    </select>

                    <div class="wp-search-wrap">
                        <i class="fa fa-search"></i>
                        <input type="text" id="keywordSearch" class="keyword_search" placeholder="Search by Keyword" autocomplete="off">
                    </div>
                </div>
            </div>

            <div class="wp-table-wrap">
                <table id="irow" class="regtext">
                    <thead>
                        <tr>
                            <th class="center"><input type="checkbox" id="selectAllPages" aria-label="Select all pages"></th>
                            <th style="width: 170px;">Actions</th>
                            <th style="width: 140px;"></th>
                            <th>Page Details</th>
                            <th>Permalink Structure</th>
                        </tr>
                    </thead>
                    <tbody id="wpTableBody">
                        <tr>
                            <td colspan="5" style="text-align:center; padding: 36px; color: #636f7c;">
                                <i class="fa fa-spinner fa-spin"></i> Loading webpages from synchronized database...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="wp-pagination-bar">
                <div id="wpTableInfo" class="dataTables_info">Showing 0 to 0 of 0 entries</div>
                <div id="wpPagerBtns" class="wp-pager-btns"></div>
            </div>
        </form>

<?php else: ?>
        <!-- ==============================================================
             CREATE / EDIT WEB PAGE VIEW
             ============================================================== -->
        <form id="wpEditorForm" onsubmit="return false;">
            <input type="hidden" id="edit_seo_id" value="<?php echo $isEditMode ? $seoId : 0; ?>">
            <input type="hidden" id="edit_duplicate_id" value="<?php echo ($isAddMode && $isDuplicate && $seoId > 0) ? $seoId : 0; ?>">

            <div class="wp-editor-topbar">
                <a href="contentManage.php" class="wp-back-btn"><i class="fa fa-reply"></i> Back</a>

                <div class="wp-permalink-editor" id="permalinkWrapper">
                    <span class="wp-permalink-prefix"><?php echo htmlspecialchars($publicBase); ?>/</span>
                    <input type="text" id="field_filename" class="wp-permalink-input" placeholder="Enter Page URL" required>
                    <span id="staticPermalinkLabel" class="wp-permalink-static" style="display:none;"></span>
                </div>

                <button type="submit" id="submitButtonForm" class="wp-save-btn">Save Changes</button>
            </div>

            <div class="wp-titles-grid">
                <div class="wp-field-box">
                    <label for="field_h1">Main Title (H1)</label>
                    <textarea id="field_h1" rows="2" placeholder="Main Title (H1)"></textarea>
                </div>
                <div class="wp-field-box">
                    <label for="field_h2">Sub-Title (H2)</label>
                    <textarea id="field_h2" rows="2" placeholder="Sub-Title (H2)"></textarea>
                </div>
            </div>

            <div class="wp-editor-layout">
                <!-- Left Main Panel -->
                <div class="wp-panel">
                    <div class="wp-tabs" id="mainEditorTabs">
                        <button type="button" class="wp-tab-btn active" data-pane="paneContent">Page Content</button>
                        <button type="button" class="wp-tab-btn" id="tabBtnHero" data-pane="paneHero">Hero Section</button>
                        <button type="button" class="wp-tab-btn" data-pane="paneSeo">SEO Settings</button>
                        <button type="button" class="wp-tab-btn" data-pane="paneAdvanced">Advanced</button>
                    </div>

                    <div id="paneContent" class="wp-tab-pane active">
                        <textarea id="field_content" rows="18" style="width:100%;"></textarea>
                        <div style="margin-top:8px; font-size:12px; color:#6b7280; text-align:right;">
                            Characters : <span id="contentCharCount">0</span>
                        </div>
                    </div>

                    <div id="paneHero" class="wp-tab-pane">
                        <div class="wp-field-box wp-sidebar-section">
                            <label for="field_enable_hero_section">Enable Hero Section</label>
                            <select id="field_enable_hero_section">
                                <option value="0">No</option>
                                <option value="1">Yes - All Devices</option>
                                <option value="2">Yes - But Hide on Mobile</option>
                            </select>
                        </div>
                        <div class="wp-titles-grid">
                            <div class="wp-field-box">
                                <label for="field_hero_alignment">Hero Alignment</label>
                                <select id="field_hero_alignment">
                                    <option value="">Default</option>
                                    <option value="left">Left</option>
                                    <option value="center">Center</option>
                                    <option value="right">Right</option>
                                </select>
                            </div>
                            <div class="wp-field-box">
                                <label for="field_hero_image">Hero Background Image URL</label>
                                <input type="text" id="field_hero_image" placeholder="/images/hero-bg.jpg">
                            </div>
                        </div>
                        <div class="wp-field-box wp-sidebar-section">
                            <label for="field_hero_section_content">Hero Section Content</label>
                            <textarea id="field_hero_section_content" rows="4"></textarea>
                        </div>
                        <div class="wp-titles-grid">
                            <div class="wp-field-box">
                                <label for="field_hero_link_text">Hero Button Text</label>
                                <input type="text" id="field_hero_link_text">
                            </div>
                            <div class="wp-field-box">
                                <label for="field_hero_link_url">Hero Button URL</label>
                                <input type="text" id="field_hero_link_url">
                            </div>
                        </div>
                    </div>

                    <div id="paneSeo" class="wp-tab-pane">
                        <div class="wp-field-box wp-sidebar-section">
                            <label for="field_title">Meta Title <span class="wp-char-count" id="cnt_title">0 chars</span></label>
                            <input type="text" id="field_title" oninput="wpUpdateCharCount('field_title','cnt_title')">
                        </div>
                        <div class="wp-field-box wp-sidebar-section">
                            <label for="field_meta_desc">Meta Description <span class="wp-char-count" id="cnt_meta_desc">0 chars</span></label>
                            <textarea id="field_meta_desc" rows="3" oninput="wpUpdateCharCount('field_meta_desc','cnt_meta_desc')"></textarea>
                        </div>
                        <div class="wp-field-box wp-sidebar-section">
                            <label for="field_meta_keywords">Meta Keywords <span class="wp-char-count" id="cnt_meta_keywords">0 chars</span></label>
                            <textarea id="field_meta_keywords" rows="2" oninput="wpUpdateCharCount('field_meta_keywords','cnt_meta_keywords')"></textarea>
                        </div>
                        <hr>
                        <h5 style="font-weight:600; color:#253342; margin-bottom:12px;">Social Media Sharing</h5>
                        <div class="wp-field-box wp-sidebar-section">
                            <label for="field_facebook_title">Social Media Title <span class="wp-char-count" id="cnt_fb_title">0 chars</span></label>
                            <input type="text" id="field_facebook_title" oninput="wpUpdateCharCount('field_facebook_title','cnt_fb_title')">
                        </div>
                        <div class="wp-field-box wp-sidebar-section">
                            <label for="field_facebook_desc">Social Media Description <span class="wp-char-count" id="cnt_fb_desc">0 chars</span></label>
                            <textarea id="field_facebook_desc" rows="3" oninput="wpUpdateCharCount('field_facebook_desc','cnt_fb_desc')"></textarea>
                        </div>
                        <div class="wp-field-box wp-sidebar-section">
                            <label for="field_facebook_image">Social Media Shared Image (At Least 200px x 200px)</label>
                            <input type="text" id="field_facebook_image" placeholder="/images/share-image.jpg">
                        </div>
                    </div>

                    <div id="paneAdvanced" class="wp-tab-pane">
                        <div class="wp-field-box wp-sidebar-section">
                            <label for="field_content_css">Page-Level CSS</label>
                            <textarea id="field_content_css" rows="8"></textarea>
                        </div>
                        <div class="wp-field-box wp-sidebar-section">
                            <label for="field_content_head">Page-Level Head Javascript</label>
                            <textarea id="field_content_head" rows="8"></textarea>
                        </div>
                        <div class="wp-field-box wp-sidebar-section">
                            <label for="field_content_footer_html">Page-Level Footer Javascript</label>
                            <p style="font-size:11.5px; color:#b45309; margin-bottom:6px;">WARNING – Directly input additional Javascript Code that will render in the Footer of this page.</p>
                            <textarea id="field_content_footer_html" rows="8"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Right Sidebar -->
                <div>
                    <div class="wp-panel" style="margin-bottom: 16px;">
                        <div class="wp-tabs" id="sideEditorTabs">
                            <button type="button" class="wp-tab-btn active" data-pane="sideInfo">Page Details</button>
                            <button type="button" class="wp-tab-btn" data-pane="sideOptions">Page Options</button>
                        </div>

                        <div id="sideInfo" class="wp-tab-pane active">
                            <div class="wp-field-box wp-sidebar-section">
                                <label for="field_nickname">Internal Name (e.g. About Page)</label>
                                <input type="text" id="field_nickname" placeholder="Internal Name">
                            </div>

                            <div class="wp-field-box wp-sidebar-section" id="wrap_seo_type">
                                <label for="field_seo_type">Page Type</label>
                                <select id="field_seo_type">
                                    <option value="content">Single Web Page</option>
                                    <option value="search_results_all">Post Search Results</option>
                                    <option value="profile_search_results">Member Search Results</option>
                                    <option value="custom_widget">Custom Widget as Web Page</option>
                                    <option value="password_retrieval_page">Password Retrieval Page</option>
                                    <option value="unsubscribed">Unsubscribed Page</option>
                                </select>
                            </div>

                            <div class="wp-field-box wp-sidebar-section" id="wrap_private_page">
                                <label for="field_private_page_select">Protect Page</label>
                                <select id="field_private_page_select">
                                    <option value="">Public For Everyone</option>
                                    <option value="1">Only Allow Members</option>
                                    <option value="digital_products">Only Allow Digital Products Buyers</option>
                                </select>
                            </div>

                            <div id="lastUpdateDisplay" style="display:none; font-size:12px; color:#636f7c; padding-top:6px; border-top:1px solid #eef2f6;">
                                Last Update: <strong id="lastUpdateText"></strong>
                            </div>
                        </div>

                        <div id="sideOptions" class="wp-tab-pane">
                            <div id="wrap_sidebar_options">
                                <div class="wp-field-box wp-sidebar-section">
                                    <label for="field_content_sidebar">Show Sidebar</label>
                                    <select id="field_content_sidebar">
                                        <option value="">No Sidebar</option>
                                        <option value="sitesearch">Global Website Search</option>
                                        <option value="member_profile">Member Profile Page</option>
                                        <option value="search_results">Member Search Result</option>
                                        <option value="my-feed">Personal Post Feed</option>
                                        <option value="post_search">Post Search Result</option>
                                        <option value="post_single">Post Single Page</option>
                                    </select>
                                </div>
                                <div class="wp-field-box wp-sidebar-section">
                                    <label for="field_menu_layout">Position</label>
                                    <select id="field_menu_layout">
                                        <option value="1">Left Wide</option>
                                        <option value="2">Left Slim</option>
                                        <option value="3">Right Wide</option>
                                        <option value="4">Right Slim</option>
                                    </select>
                                </div>
                                <div class="wp-field-box wp-sidebar-section">
                                    <label for="field_sidebar_position_mobile">Sidebar Position on Mobile Devices</label>
                                    <select id="field_sidebar_position_mobile">
                                        <option value="top">Top</option>
                                        <option value="bottom" selected>Bottom</option>
                                        <option value="hide">Hide</option>
                                    </select>
                                </div>
                            </div>

                            <div style="margin: 12px 0; border-top: 1px solid #eef2f6; padding-top: 10px;">
                                <strong style="font-size:12px; color:#253342; display:block; margin-bottom:6px;">Display Settings</strong>
                                <label class="wp-check-row"><input type="checkbox" id="field_content_layout" value="1"> Full Screen Page Width</label>
                                <label class="wp-check-row"><input type="checkbox" id="field_hide_header" value="1"> Hide Header</label>
                                <label class="wp-check-row"><input type="checkbox" id="field_hide_footer" value="1"> Hide Footer</label>
                                <label class="wp-check-row"><input type="checkbox" id="field_hide_top_right" value="1"> Hide Top Header Menu</label>
                                <label class="wp-check-row"><input type="checkbox" id="field_hide_header_links" value="1"> Hide Main Menu</label>
                                <label class="wp-check-row"><input type="checkbox" id="field_disable_css_stylesheets" value="1"> Disable Default CSS Stylesheets</label>
                                <label class="wp-check-row"><input type="checkbox" id="field_disable_screenshot_preview" value="1"> Disable Screenshot Preview</label>
                            </div>

                            <div class="wp-field-box" id="wrap_breadcrumbs">
                                <label for="field_breadcrumb">Breadcrumbs</label>
                                <textarea id="field_breadcrumb" rows="2" placeholder="Crumb 1 | /url1 > Crumb 2 | /url2 > Crumb 3"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Pre-Made Elements -->
                    <div class="wp-panel" style="padding: 12px 14px;">
                        <h5 style="font-size:13px; font-weight:700; color:#253342; margin:0 0 8px 0;">Pre-Made Elements</h5>
                        <div class="wp-elements-acc">
                            <details open>
                                <summary>Individual Elements</summary>
                                <div>
                                    <span class="wp-el-chip" onclick="wpInsertSnippet('<h3>Section Title</h3>')">Section Title</span>
                                    <span class="wp-el-chip" onclick="wpInsertSnippet('<p>Add your text content here.</p>')">Text Block</span>
                                    <span class="wp-el-chip" onclick="wpInsertSnippet('<a href=\'#\' class=\'btn btn-primary\'>Button Link</a>')">Button Link</span>
                                    <span class="wp-el-chip" onclick="wpInsertSnippet('<hr>')">Divider Line</span>
                                    <span class="wp-el-chip" onclick="wpInsertSnippet('[form=contact_form]')">Contact Form</span>
                                </div>
                            </details>
                            <details>
                                <summary>Basic Content Blocks</summary>
                                <div>
                                    <span class="wp-el-chip" onclick="wpInsertSnippet('<div class=\'row\'><div class=\'col-md-4\'><h4>Column 1</h4><p>Details...</p></div><div class=\'col-md-4\'><h4>Column 2</h4><p>Details...</p></div><div class=\'col-md-4\'><h4>Column 3</h4><p>Details...</p></div></div>')">3 Column Feature List</span>
                                    <span class="wp-el-chip" onclick="wpInsertSnippet('<div class=\'well text-center\'><h2>Ready to Get Started?</h2><p>Join our directory today.</p><a href=\'/join\' class=\'btn btn-primary\'>Join Now</a></div>')">Call to Action</span>
                                </div>
                            </details>
                        </div>
                    </div>
                </div>
            </div>
        </form>
<?php endif; ?>

    </div>

    <script src="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/js/jquery.min.js"></script>
    <script src="https://www.optimizecdn.com/directory/cdn/bootstrap/dist/js/bootstrap.min.js"></script>
<?php if ($isEditorView): ?>
    <script src="https://cdn.jsdelivr.net/npm/froala-editor@4.1.4/js/froala_editor.pkgd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/css/css.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/javascript/javascript.min.js"></script>
<?php endif; ?>

    <script>
        const WP_CSRF = <?php echo json_encode($csrfToken); ?>;
        const WP_PUBLIC_BASE = <?php echo json_encode($publicBase); ?>;
        const WP_LOCAL_BASE_PATH = <?php echo json_encode($localSiteBasePath); ?>;
        const WP_IS_EDITOR = <?php echo $isEditorView ? 'true' : 'false'; ?>;
        const WP_EDIT_ID = <?php echo $isEditMode ? $seoId : 0; ?>;
        const WP_DUP_ID = <?php echo ($isAddMode && $isDuplicate && $seoId > 0) ? $seoId : 0; ?>;

        function wpShowAlert(msg, type = 'success') {
            const box = document.getElementById('wpSyncAlert');
            const txt = document.getElementById('wpSyncAlertText');
            box.className = 'wp-sync-alert is-' + type;
            txt.textContent = msg;
            box.style.display = 'flex';
        }

        function wpEscapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        const SKELETON_SVG = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='112' height='63' viewBox='0 0 112 63'%3E%3Crect width='112' height='63' fill='%23eef2f6'/%3E%3Crect x='10' y='12' width='92' height='8' rx='2' fill='%23dbe3ec'/%3E%3Crect x='10' y='26' width='65' height='6' rx='2' fill='%23e2e8f0'/%3E%3Crect x='10' y='38' width='80' height='14' rx='2' fill='%23e2e8f0'/%3E%3C/svg%3E";

        // Keep My Content sidebar dropdown closed by default; open only on manual arrow click
        document.addEventListener('DOMContentLoaded', function () {
            const myContentToggle = document.getElementById('content_m');
            const myContentLi = myContentToggle ? myContentToggle.closest('li') : null;
            if (myContentLi) {
                myContentLi.classList.remove('open', 'hover-active');
                myContentLi.classList.add('closed', 'manual-closed');
                myContentToggle.setAttribute('aria-expanded', 'false');
                myContentLi.querySelectorAll(':scope > ul a').forEach(function (link) {
                    link.addEventListener('click', function () {
                        myContentLi.classList.remove('open', 'hover-active');
                        myContentLi.classList.add('closed', 'manual-closed');
                        myContentToggle.setAttribute('aria-expanded', 'false');
                    });
                });
            }
            if (new URLSearchParams(window.location.search).get('created') === '1') {
                wpShowAlert('Webpage created and verified in Main BD.', 'success');
            }
        });

        function wpThumbFallback(img) {
            img.onerror = null;
            img.src = SKELETON_SVG;
        }

        // Sync from BD button
        document.getElementById('btnSyncFromBd')?.addEventListener('click', async function () {
            const btn = this;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Syncing...';
            try {
                const res = await fetch('api-webpages.php?action=sync_from_bd');
                const data = await res.json();
                if (data.status === 'success') {
                    const s = data.stats || {};
                    wpShowAlert(`Synced from Main BD (${s.total_remote || 0} pages: ${s.inserted || 0} added, ${s.updated || 0} updated).`, 'success');
                    if (!WP_IS_EDITOR) {
                        wpLoadListing();
                    }
                } else {
                    wpShowAlert(data.message || 'Sync from BD failed.', 'error');
                }
            } catch (e) {
                wpShowAlert('Network error during BD sync.', 'error');
            } finally {
                btn.innerHTML = '<i class="fa fa-refresh"></i> Sync from BD';
            }
        });

        /* ==============================================================
           LISTING PAGE LOGIC
           ============================================================== */
        let wpAllItems = [];
        let wpCurrentPage = 1;
        const WP_PER_PAGE = 25;

        async function wpLoadListing() {
            const q = document.getElementById('keywordSearch')?.value || '';
            const access = document.getElementById('privatePage')?.value || '';
            const type = document.getElementById('seoTypePage')?.value || '';
            const sort = document.getElementById('sortSelect')?.value || 'id_asc';

            const params = new URLSearchParams({ action: 'list', q, access, type, sort });
            try {
                const res = await fetch('api-webpages.php?' + params.toString());
                const data = await res.json();
                if (data.status !== 'success') {
                    wpShowAlert(data.message || 'Failed to load webpages.', 'error');
                    return;
                }
                wpAllItems = data.items || [];
                wpCurrentPage = 1;
                wpRenderTable(data.total_all || wpAllItems.length);
            } catch (err) {
                wpShowAlert('Error loading webpage list.', 'error');
            }
        }

        function wpRenderTable(totalAll) {
            const tbody = document.getElementById('wpTableBody');
            const infoEl = document.getElementById('wpTableInfo');
            const pagerEl = document.getElementById('wpPagerBtns');
            if (!tbody) return;

            const total = wpAllItems.length;
            if (total === 0) {
                tbody.innerHTML = `<tr><td colspan="5"><div class="wp-empty-state"><h4>There is Currently No Data to Display</h4><div>No matching records found</div></div></td></tr>`;
                infoEl.textContent = `Showing 0 to 0 of 0 entries (filtered from ${totalAll} total entries)`;
                pagerEl.innerHTML = '';
                return;
            }

            const totalPages = Math.ceil(total / WP_PER_PAGE);
            if (wpCurrentPage > totalPages) wpCurrentPage = totalPages;
            const startIdx = (wpCurrentPage - 1) * WP_PER_PAGE;
            const pageItems = wpAllItems.slice(startIdx, startIdx + WP_PER_PAGE);

            tbody.innerHTML = pageItems.map(item => {
                const editUrl = `contentManage.php?faction=edittemplate&seo_id=${item.seo_id}`;
                const cloneUrl = `contentManage.php?faction=addtemplate&seo_id=${item.seo_id}&duplicate=1`;
                const rawFilename = String(item.filename || '').replace(/^\/+|\/+$/g, '');
                const localPathSuffix = rawFilename ? '/' + rawFilename : '/home';
                const localLiveUrl = window.location.origin + WP_LOCAL_BASE_PATH + localPathSuffix;
                const localDisplayPermalink = window.location.host + WP_LOCAL_BASE_PATH + localPathSuffix;
                const checkboxHtml = item.is_homepage
                    ? ''
                    : `<input type="checkbox" class="wp-row-check" value="${item.seo_id}" aria-label="Select page ${item.seo_id}">`;

                const actionsHtml = item.is_homepage
                    ? `<a href="${wpEscapeHtml(localLiveUrl)}" target="_blank">View Page</a>`
                    : `<a href="${wpEscapeHtml(localLiveUrl)}" target="_blank">View Page</a>
                       <a href="${cloneUrl}">Clone Page</a>
                       <a href="javascript:void(0);" class="danger" onclick="wpDeleteSingle(${item.seo_id}, '${wpEscapeHtml(item.display_title)}')">Delete</a>`;

                const thumbSrc = item.thumbnail_url ? wpEscapeHtml(item.thumbnail_url) : SKELETON_SVG;
                const badgeHtml = item.is_homepage
                    ? ''
                    : `<span class="disabled-label blue">${wpEscapeHtml(item.page_type_label || 'Static Page')}</span>`;

                return `
                    <tr>
                        <td class="center">${checkboxHtml}</td>
                        <td style="white-space:nowrap;">
                            <a href="${editUrl}" class="sbuttonwiz4 btn-sm">Edit</a>
                            <div class="wp-actions-wrap">
                                <button type="button" class="wp-actions-btn" onclick="wpToggleActions(event, this)">
                                    Actions <i class="fa fa-caret-down"></i>
                                </button>
                                <div class="wp-actions-menu">${actionsHtml}</div>
                            </div>
                        </td>
                        <td>
                            <div class="wp-thumb-box">
                                <img src="${thumbSrc}" alt="Preview" loading="lazy" onerror="wpThumbFallback(this)">
                            </div>
                        </td>
                        <td>
                            <a href="${editUrl}" class="wp-page-title">${wpEscapeHtml(item.display_title)}</a>
                            <div class="wp-page-meta">
                                <span>Page ID #${item.seo_id}</span>
                                <span>${item.last_update_short ? 'Last Update: ' + wpEscapeHtml(item.last_update_short) : ''}</span>
                            </div>
                        </td>
                        <td>
                            <div class="wp-permalink-cell">
                                <div class="wp-permalink-left">
                                    <button type="button" class="wp-copy-btn" title="Copy Page URL" onclick="wpCopyPermalink('${wpEscapeHtml(localLiveUrl)}', this)">
                                        <i class="fa fa-files-o"></i>
                                    </button>
                                    <span>Link: <a href="${wpEscapeHtml(localLiveUrl)}" target="_blank" class="wp-permalink-link">${wpEscapeHtml(localDisplayPermalink)}</a></span>
                                </div>
                                ${badgeHtml}
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');

            const fromNum = startIdx + 1;
            const toNum = Math.min(startIdx + WP_PER_PAGE, total);
            infoEl.textContent = total < totalAll
                ? `Showing ${fromNum} to ${toNum} of ${total} entries (filtered from ${totalAll} total entries)`
                : `Showing ${fromNum} to ${toNum} of ${total} entries`;

            let pagerHtml = '';
            for (let p = 1; p <= totalPages; p++) {
                pagerHtml += `<button type="button" class="paginate_button ${p === wpCurrentPage ? 'current' : ''}" onclick="wpGoPage(${p}, ${totalAll})">${p}</button>`;
            }
            pagerEl.innerHTML = pagerHtml;
        }

        function wpGoPage(page, totalAll) {
            wpCurrentPage = page;
            wpRenderTable(totalAll);
        }

        function wpToggleActions(e, btn) {
            e.stopPropagation();
            const menu = btn.nextElementSibling;
            const wasOpen = menu.classList.contains('open');
            document.querySelectorAll('.wp-actions-menu.open').forEach(m => m.classList.remove('open'));
            if (!wasOpen) menu.classList.add('open');
        }
        document.addEventListener('click', () => {
            document.querySelectorAll('.wp-actions-menu.open').forEach(m => m.classList.remove('open'));
        });

        async function wpCopyPermalink(url, btn) {
            try {
                await navigator.clipboard.writeText(url);
                const icon = btn.querySelector('i');
                icon.className = 'fa fa-check';
                wpShowAlert('Copied permalink: ' + url, 'info');
                setTimeout(() => { icon.className = 'fa fa-files-o'; }, 1500);
            } catch (e) {
                prompt('Copy Permalink:', url);
            }
        }

        async function wpDeleteSingle(seoId, title) {
            if (!confirm(`Are you sure you want to delete "${title}" (Page #${seoId}) from both localhost and Main BD?`)) return;
            try {
                const res = await fetch('api-webpages.php?action=delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'delete', seo_id: seoId, csrf_token: WP_CSRF })
                });
                const data = await res.json();
                if (data.status === 'success') {
                    wpShowAlert(data.message, 'success');
                    wpLoadListing();
                } else {
                    wpShowAlert(data.message || 'Delete failed.', 'error');
                }
            } catch (e) {
                wpShowAlert('Network error while deleting.', 'error');
            }
        }

        if (!WP_IS_EDITOR) {
            document.getElementById('selectAllPages')?.addEventListener('change', function () {
                document.querySelectorAll('.wp-row-check').forEach(cb => { cb.checked = this.checked; });
            });
            document.getElementById('bulkApplyBtn')?.addEventListener('click', async function () {
                const bulkAct = document.getElementById('bulkActionsSelect').value;
                if (bulkAct !== 'delete') {
                    wpShowAlert('Please select a Bulk Action first.', 'info');
                    return;
                }
                const ids = Array.from(document.querySelectorAll('.wp-row-check:checked')).map(cb => parseInt(cb.value, 10));
                if (!ids.length) {
                    wpShowAlert('Please select at least one webpage.', 'info');
                    return;
                }
                if (!confirm(`Delete ${ids.length} selected webpage(s) from both localhost and Main BD?`)) return;
                const res = await fetch('api-webpages.php?action=bulk_delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'bulk_delete', seo_ids: ids, csrf_token: WP_CSRF })
                });
                const data = await res.json();
                wpShowAlert(data.message, data.status === 'success' ? 'success' : 'error');
                wpLoadListing();
            });

            ['privatePage', 'seoTypePage', 'sortSelect'].forEach(id => {
                document.getElementById(id)?.addEventListener('change', wpLoadListing);
            });
            let searchTimer = null;
            document.getElementById('keywordSearch')?.addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(wpLoadListing, 220);
            });

            wpLoadListing();
        }

        /* ==============================================================
           CREATE / EDIT PAGE LOGIC
           ============================================================== */
        let froalaInstance = null;
        let cmCss = null, cmHead = null, cmFooter = null;

        function wpUpdateCharCount(inputId, countId) {
            const el = document.getElementById(inputId);
            const cnt = document.getElementById(countId);
            if (el && cnt) cnt.textContent = (el.value || '').length + ' chars';
        }

        function wpInsertSnippet(html) {
            if (froalaInstance && typeof froalaInstance.html !== 'undefined') {
                froalaInstance.html.insert(html);
            } else {
                const ta = document.getElementById('field_content');
                ta.value += '\n' + html;
            }
        }

        if (WP_IS_EDITOR) {
            // Tab switching
            document.querySelectorAll('.wp-tabs').forEach(tabBar => {
                tabBar.querySelectorAll('.wp-tab-btn').forEach(btn => {
                    btn.addEventListener('click', () => {
                        const paneId = btn.getAttribute('data-pane');
                        tabBar.querySelectorAll('.wp-tab-btn').forEach(b => b.classList.remove('active'));
                        btn.classList.add('active');
                        const container = tabBar.parentElement;
                        container.querySelectorAll(':scope > .wp-tab-pane').forEach(p => p.classList.remove('active'));
                        document.getElementById(paneId)?.classList.add('active');
                        if (paneId === 'paneAdvanced') {
                            setTimeout(() => { cmCss?.refresh(); cmHead?.refresh(); cmFooter?.refresh(); }, 30);
                        }
                    });
                });
            });

            // Initialize Froala Editor
            if (typeof FroalaEditor !== 'undefined') {
                froalaInstance = new FroalaEditor('#field_content', {
                    heightMin: 460,
                    charCounterCount: false,
                    htmlAllowedTags: ['.*'],
                    htmlAllowedAttrs: ['.*'],
                    events: {
                        'contentChanged': function () {
                            const txt = (this.el.textContent || '').trim();
                            document.getElementById('contentCharCount').textContent = txt.length;
                        }
                    }
                });
            }

            // Initialize CodeMirror
            if (typeof CodeMirror !== 'undefined') {
                cmCss = CodeMirror.fromTextArea(document.getElementById('field_content_css'), { lineNumbers: true, mode: 'css' });
                cmHead = CodeMirror.fromTextArea(document.getElementById('field_content_head'), { lineNumbers: true, mode: 'javascript' });
                cmFooter = CodeMirror.fromTextArea(document.getElementById('field_content_footer_html'), { lineNumbers: true, mode: 'javascript' });
            }

            // Load existing record if Edit or Duplicate
            const loadId = WP_EDIT_ID || WP_DUP_ID;
            if (loadId > 0) {
                fetch('api-webpages.php?action=get&sync=1&seo_id=' + loadId)
                    .then(r => r.json())
                    .then(data => {
                        if (data.status !== 'success' || !data.item) {
                            wpShowAlert(data.message || 'Failed to load webpage.', 'error');
                            return;
                        }
                        const it = data.item;
                        const isClone = (WP_DUP_ID > 0);

                        document.getElementById('field_filename').value = isClone ? (it.filename + '-copy') : (it.filename || '');
                        document.getElementById('field_h1').value = it.h1 || '';
                        document.getElementById('field_h2').value = it.h2 || '';
                        document.getElementById('field_nickname').value = isClone ? ((it.nickname || it.display_title) + ' (Copy)') : (it.nickname || '');
                        document.getElementById('field_title').value = it.title || '';
                        document.getElementById('field_meta_desc').value = it.meta_desc || '';
                        document.getElementById('field_meta_keywords').value = it.meta_keywords || '';
                        document.getElementById('field_facebook_title').value = it.facebook_title || '';
                        document.getElementById('field_facebook_desc').value = it.facebook_desc || '';
                        document.getElementById('field_facebook_image').value = it.facebook_image || '';
                        document.getElementById('field_breadcrumb').value = it.breadcrumb || '';

                        ['title','meta_desc','meta_keywords'].forEach(k => wpUpdateCharCount('field_' + k, 'cnt_' + k));
                        wpUpdateCharCount('field_facebook_title', 'cnt_fb_title');
                        wpUpdateCharCount('field_facebook_desc', 'cnt_fb_desc');

                        // Content
                        const contentVal = it.content || '';
                        if (froalaInstance && typeof froalaInstance.html !== 'undefined') {
                            froalaInstance.html.set(contentVal);
                        } else {
                            document.getElementById('field_content').value = contentVal;
                        }
                        document.getElementById('contentCharCount').textContent = contentVal.replace(/<[^>]*>/g, '').length;

                        // CodeMirror
                        if (cmCss) cmCss.setValue(it.content_css || ''); else document.getElementById('field_content_css').value = it.content_css || '';
                        if (cmHead) cmHead.setValue(it.content_head || ''); else document.getElementById('field_content_head').value = it.content_head || '';
                        if (cmFooter) cmFooter.setValue(it.content_footer_html || ''); else document.getElementById('field_content_footer_html').value = it.content_footer_html || '';

                        // Hero & Page Details
                        document.getElementById('field_enable_hero_section').value = it.enable_hero_section || '0';
                        document.getElementById('field_hero_alignment').value = it.hero_alignment || '';
                        document.getElementById('field_hero_image').value = it.hero_image || '';
                        document.getElementById('field_hero_section_content').value = it.hero_section_content || '';
                        document.getElementById('field_hero_link_text').value = it.hero_link_text || '';
                        document.getElementById('field_hero_link_url').value = it.hero_link_url || '';

                        const seoTypeSel = document.getElementById('field_seo_type');
                        if (it.is_homepage) {
                            seoTypeSel.innerHTML = '<option value="home">Home Page</option><option value="custom_widget">Custom Widget as Web Page</option>';
                            document.getElementById('field_filename').style.display = 'none';
                            document.getElementById('staticPermalinkLabel').textContent = it.filename || 'home';
                            document.getElementById('staticPermalinkLabel').style.display = 'block';
                            document.getElementById('tabBtnHero').style.display = 'none';
                            document.getElementById('wrap_private_page').style.display = 'none';
                            document.getElementById('wrap_sidebar_options').style.display = 'none';
                            document.getElementById('wrap_breadcrumbs').style.display = 'none';
                        } else if (['coming_soon_page', 'unsubscribed', 'password_retrieval_page'].includes(it.seo_type)) {
                            document.getElementById('wrap_seo_type').style.display = 'none';
                            document.getElementById('wrap_private_page').style.display = 'none';
                        }
                        seoTypeSel.value = it.seo_type || 'content';
                        document.getElementById('field_private_page_select').value = it.private_page_select || '';
                        document.getElementById('field_content_sidebar').value = it.content_sidebar || '';
                        document.getElementById('field_menu_layout').value = it.menu_layout || '1';
                        document.getElementById('field_sidebar_position_mobile').value = it.sidebar_position_mobile || 'bottom';

                        document.getElementById('field_content_layout').checked = (String(it.content_layout) === '1');
                        document.getElementById('field_hide_header').checked = (String(it.hide_header) === '1');
                        document.getElementById('field_hide_footer').checked = (String(it.hide_footer) === '1');
                        document.getElementById('field_hide_top_right').checked = (String(it.hide_top_right) === '1');
                        document.getElementById('field_hide_header_links').checked = (String(it.hide_header_links) === '1');
                        document.getElementById('field_disable_css_stylesheets').checked = (String(it.disable_css_stylesheets) === '1');
                        document.getElementById('field_disable_screenshot_preview').checked = (String(it.disable_screenshot_preview) === '1');

                        if (it.last_update_long && !isClone) {
                            document.getElementById('lastUpdateText').textContent = it.last_update_long;
                            document.getElementById('lastUpdateDisplay').style.display = 'block';
                        }
                    });
            }

            // Save Changes
            document.getElementById('wpEditorForm').addEventListener('submit', async function (e) {
                e.preventDefault();
                const btn = document.getElementById('submitButtonForm');
                btn.disabled = true;
                btn.textContent = 'Saving...';

                const isEdit = (WP_EDIT_ID > 0);
                const payload = {
                    action: isEdit ? 'update' : 'create',
                    seo_id: WP_EDIT_ID,
                    csrf_token: WP_CSRF,
                    filename: document.getElementById('field_filename').value.trim(),
                    h1: document.getElementById('field_h1').value,
                    h2: document.getElementById('field_h2').value,
                    nickname: document.getElementById('field_nickname').value.trim(),
                    seo_type: document.getElementById('field_seo_type').value,
                    private_page_select: document.getElementById('field_private_page_select').value,
                    title: document.getElementById('field_title').value,
                    meta_desc: document.getElementById('field_meta_desc').value,
                    meta_keywords: document.getElementById('field_meta_keywords').value,
                    facebook_title: document.getElementById('field_facebook_title').value,
                    facebook_desc: document.getElementById('field_facebook_desc').value,
                    facebook_image: document.getElementById('field_facebook_image').value,
                    content: froalaInstance ? froalaInstance.html.get() : document.getElementById('field_content').value,
                    content_css: cmCss ? cmCss.getValue() : document.getElementById('field_content_css').value,
                    content_head: cmHead ? cmHead.getValue() : document.getElementById('field_content_head').value,
                    content_footer_html: cmFooter ? cmFooter.getValue() : document.getElementById('field_content_footer_html').value,
                    enable_hero_section: document.getElementById('field_enable_hero_section').value,
                    hero_alignment: document.getElementById('field_hero_alignment').value,
                    hero_image: document.getElementById('field_hero_image').value,
                    hero_section_content: document.getElementById('field_hero_section_content').value,
                    hero_link_text: document.getElementById('field_hero_link_text').value,
                    hero_link_url: document.getElementById('field_hero_link_url').value,
                    content_sidebar: document.getElementById('field_content_sidebar').value,
                    menu_layout: document.getElementById('field_menu_layout').value,
                    sidebar_position_mobile: document.getElementById('field_sidebar_position_mobile').value,
                    content_layout: document.getElementById('field_content_layout').checked ? '1' : '0',
                    hide_header: document.getElementById('field_hide_header').checked ? '1' : '0',
                    hide_footer: document.getElementById('field_hide_footer').checked ? '1' : '0',
                    hide_top_right: document.getElementById('field_hide_top_right').checked ? '1' : '0',
                    hide_header_links: document.getElementById('field_hide_header_links').checked ? '1' : '0',
                    disable_css_stylesheets: document.getElementById('field_disable_css_stylesheets').checked ? '1' : '0',
                    disable_screenshot_preview: document.getElementById('field_disable_screenshot_preview').checked ? '1' : '0',
                    breadcrumb: document.getElementById('field_breadcrumb').value,
                };

                try {
                    const res = await fetch('api-webpages.php?action=' + payload.action, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload)
                    });
                    const data = await res.json();
                    if (data.status === 'success') {
                        wpShowAlert(data.message, 'success');
                        if (!isEdit && data.seo_id) {
                            setTimeout(() => {
                                window.location.href = 'contentManage.php?faction=edittemplate&seo_id=' + data.seo_id + '&created=1';
                            }, 700);
                        } else if (data.last_update_long) {
                            document.getElementById('lastUpdateText').textContent = data.last_update_long;
                            document.getElementById('lastUpdateDisplay').style.display = 'block';
                        }
                    } else {
                        wpShowAlert(data.message || 'Save failed.', 'error');
                    }
                } catch (err) {
                    wpShowAlert('Network error while saving webpage.', 'error');
                } finally {
                    btn.disabled = false;
                    btn.textContent = 'Save Changes';
                }
            });
        }
    </script>
</body>
</html>
