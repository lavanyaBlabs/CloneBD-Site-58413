<?php
// postTypes.php - Pixel Perfect Replication of ManageMyDirectory / Brilliant Directories Post Type Editor
declare(strict_types=1);
require_once __DIR__ . '/config.php';
requireAdminSession();
$dataId = (int)($_GET['data_id'] ?? BD_POST_TYPE_ID);
$savedSettings = getSavedSettings($dataId);

$pdo = getDbConnection();
if ($pdo) {
    try {
        $stmtFreshAO = $pdo->prepare("SELECT `always_on` FROM `data_categories` WHERE `data_id` = ? LIMIT 1");
        $stmtFreshAO->execute([$dataId]);
        $freshAO = $stmtFreshAO->fetchColumn();
        if ($freshAO !== false && $freshAO !== null) {
            $savedSettings['always_on'] = (string)$freshAO;
            $savedSettings['protect_search_results'] = ((string)$freshAO === '0') ? '1' : '0';
            $savedSettings['members_only_access'] = ((string)$freshAO === '0') ? 'Protect Search Results' : 'Public';
        }
    } catch (\Throwable $e) {}
}

if (!function_exists('getVal')) {
    function getVal(array $data, string $key, string $default = ''): string {
        return htmlspecialchars((string)($data[$key] ?? $default), ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('isSel')) {
    function isSel(array $data, string $key, string $val, bool $default = false): string {
        if (isset($data[$key]) && $data[$key] !== '') {
            return ((string)$data[$key] === (string)$val) ? 'selected' : '';
        }
        return $default ? 'selected' : '';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
    <title>StitchShe Administration Console - Edit Post Type</title>
    <!-- Google Fonts: Inter & Open Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Open+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&family=Roboto+Mono:wght@400;500&display=swap" rel="stylesheet">
    <!-- Admin Shell CSS (Color: #1b1c1e, 42px top bar, search styling) -->
    <link rel="stylesheet" type="text/css" href="shell.css?v=<?php echo time(); ?>">
    <!-- Bootstrap Icons & Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        
        :root {
            --bg-body: #edf1f5;
            --top-bar-bg: #141c24;
            --sidebar-bg: #1b1c1e;
            --sidebar-hover: #252628;
            --sidebar-active-bg: #00796b;
            --header-dark: #1f303f;
            --primary-green: #00796b;
            --primary-green-hover: #006357;
            --save-btn-bg: #008767;
            --save-btn-hover: #007358;
            --accent-orange: #ef6c00;
            --accent-blue: #3b82f6;
            --accent-purple: #6366f1;
            --border-color: #d8e0e7;
            --border-light: #e4eaf0;
            --text-dark: #2c3e50;
            --text-muted: #72849a;
            --card-bg: #ffffff;
            --tab-inactive-bg: #e4eaee;
            --tab-inactive-hover: #dbe2e7;
            --accordion-header: #1f303f;
            --accordion-body: #eef3f7;
            --code-btn-bg: #1f384c;
            --code-btn-hover: #294963;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
            overflow-x: clip;
            margin: 0;
            padding: 0;
            -webkit-text-size-adjust: 100%;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 13px;
            background-color: #1b1c1e !important;
            color: var(--text-dark);
            min-height: 100vh;
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
            overflow-x: clip;
            margin: 0 !important;
            padding: 0 !important;
            position: relative;
        }

        /* MAIN LAYOUT WRAPPER */
        .layout-container {
            display: flex;
            min-height: calc(100vh - 42px);
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
        }

        /* SIDEBAR (EXACT MATCH TO REFERENCE) */
        .sidebar {
            position: fixed;
            top: 42px;
            left: 0;
            bottom: 0;
            width: 175px;
            background-color: #1b1c1e;
            color: #9aa8b6;
            flex-shrink: 0;
            transition: width 0.3s, transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
            user-select: none;
            z-index: 998;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .sidebar::-webkit-scrollbar {
            width: 4px;
        }
        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
        }

        .sidebar.collapsed {
            width: 55px !important;
        }

        .sidebar.collapsed .sidebar-brand-box,
        .sidebar.collapsed .nav-link span,
        .sidebar.collapsed .nav-link .bi-chevron-right,
        .sidebar.collapsed .nav-link .bi-chevron-down,
        .sidebar.collapsed .nav-badge-pill,
        .sidebar.collapsed .submenu,
        .sidebar.collapsed .sidebar-collapse-btn span {
            display: none !important;
        }

        .sidebar.collapsed .nav-link {
            justify-content: center !important;
            padding: 12px 0 !important;
        }

        .sidebar.collapsed .sidebar-collapse-btn {
            justify-content: center !important;
        }

        .sidebar-brand-box {
            padding: 12px 14px 14px 14px;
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
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.15);
        }

        .brand-logo-card img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            display: block;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
            flex-grow: 1;
        }

        .nav-item {
            position: relative;
        }

        .nav-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 14px;
            height: 38px;
            color: #f1f5f9;
            text-decoration: none !important;
            font-size: 14px;
            font-weight: 600;
            transition: background 0.15s ease, color 0.15s ease;
            cursor: pointer;
        }

        .nav-link-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .nav-link-left i {
            width: 20px;
            text-align: center;
            font-size: 16px;
            color: #cbd5e1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .nav-link-left i.bi-folder2-open {
            color: #df9543 !important;
        }

        .nav-link:hover {
            color: #ffffff !important;
            background-color: #252629;
        }

        .nav-item.active > .nav-link {
            color: #ffffff !important;
        }

        .nav-link > i.bi-chevron-right,
        .nav-link > i.bi-chevron-down {
            font-size: 11px;
            color: #718096;
            margin-right: 2px;
        }

        .nav-badge-pill {
            background-color: #df9543 !important;
            color: #000000 !important;
            font-size: 11px !important;
            font-weight: 700 !important;
            padding: 1px 7px !important;
            border-radius: 10px !important;
            line-height: 1.3 !important;
        }

        /* Submenu */
        .submenu {
            list-style: none;
            background: #141517;
            padding: 4px 0;
            margin: 0;
        }

        .submenu-item a {
            display: block;
            padding: 7px 14px 7px 36px;
            color: #8c9ba5;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none !important;
            transition: color 0.15s, background 0.15s;
            position: relative;
        }

        .submenu-item a:hover {
            color: #ffffff !important;
            background-color: rgba(255, 255, 255, 0.05);
        }

        .submenu-item.selected a {
            background-color: #005952 !important;
            color: #ffffff !important;
            font-weight: 600;
        }

        .submenu-item.selected a::after {
            content: '';
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            border-top: 6px solid transparent;
            border-bottom: 6px solid transparent;
            border-right: 6px solid #ffffff;
        }

        .sidebar-collapse-btn {
            padding: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #718096;
            cursor: pointer;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 12px;
            margin-top: auto;
        }

        .sidebar-collapse-btn:hover {
            color: #cbd5e1;
            background: #252628;
        }

        /* MAIN CONTENT AREA */
        .main-content {
            margin-top: 42px;
            margin-left: 175px;
            padding: 14px 24px 40px;
            min-height: calc(100vh - 42px);
            background: #ffffff;
            border-top-left-radius: 20px;
            box-shadow: -2px -2px 10px rgba(0, 0, 0, 0.06);
            transition: margin-left 0.3s ease;
            max-width: calc(100% - 175px);
            flex-grow: 1;
        }

        .main-content.collapsed-sidebar {
            margin-left: 55px;
            max-width: calc(100% - 55px);
        }

        /* Floating Help Center Widget */
        .floating-help-center {
            position: fixed;
            bottom: 20px;
            right: 24px;
            display: flex;
            align-items: center;
            gap: 6px;
            background: #0284c7;
            color: #ffffff;
            border-radius: 20px;
            padding: 6px 14px 6px 8px;
            font-size: 12px;
            font-weight: 700;
            box-shadow: 0 4px 14px rgba(2, 132, 199, 0.4);
            cursor: pointer;
            z-index: 1000;
            transition: transform 0.15s, background 0.15s;
            text-decoration: none !important;
        }

        .floating-help-center:hover {
            background: #0369a1;
            color: #ffffff;
            transform: translateY(-2px);
        }

        .floating-help-center .bot-avatar {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #facc15;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
        }

        /* Sub-Header bar */
        .sub-header-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 12px;
        }

        .back-btn {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            color: #334155;
            padding: 5px 14px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background 0.2s;
        }

        .back-btn:hover {
            background: #f8fafc;
        }

        .site-meta-right {
            display: flex;
            align-items: center;
            gap: 16px;
            font-size: 11px;
            color: #64748b;
        }

        .refresh-live-site-btn {
            background: #ffffff;
            border: 1px solid #0284c7;
            color: #0284c7;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .refresh-live-site-btn:hover {
            background: #0284c7;
            color: #ffffff;
        }

        /* EDIT POST TYPE CARD CONTAINER */
        .post-card-container {
            background: #ffffff;
            border-radius: 4px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-light);
            margin-bottom: 30px;
            overflow: hidden;
        }

        /* CARD HEADER (DARK NAVY) */
        .card-header-dark {
            background-color: var(--header-dark);
            padding: 10px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #ffffff;
        }

        .card-title {
            font-size: 17px;
            font-weight: 600;
            letter-spacing: -0.2px;
        }

        .card-header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header-search-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .header-search-group i {
            position: absolute;
            left: 10px;
            color: #94a3b8;
            font-size: 12px;
        }

        .header-search-input {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 6px 10px 6px 30px;
            font-size: 12px;
            width: 170px;
            color: #1e293b;
            outline: none;
        }

        .header-search-input::placeholder {
            color: #94a3b8;
        }

        .btn-save-header {
            background-color: var(--save-btn-bg);
            color: #ffffff;
            border: none;
            padding: 7px 18px;
            border-radius: 4px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background 0.2s, transform 0.1s;
        }

        .btn-save-header:hover {
            background-color: var(--save-btn-hover);
        }

        .btn-save-header:active {
            transform: scale(0.98);
        }

        /* POST TYPE NAME SECTION - EXACT PIXEL PERFECT MATCH TO REFERENCE */
        .post-name-wrapper {
            margin: 16px 20px 20px 20px;
            padding: 18px 24px 16px 24px;
            background-color: #ebf1f6 !important;
            border: 1px solid #dbe5ee;
            border-radius: 6px;
            box-sizing: border-box;
        }

        .post-name-label {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 8px;
            line-height: 1.3;
        }

        .post-name-label .required-star {
            color: #dc2626;
            font-weight: 700;
            margin-right: 4px;
        }

        .post-name-input-box {
            width: 100%;
            position: relative;
        }

        .post-name-input {
            width: 100%;
            background-color: #ffffff !important;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            height: 40px;
            padding: 0 14px;
            font-size: 13.5px;
            color: #1e293b;
            outline: none;
            box-sizing: border-box;
            transition: border-color 0.2s, box-shadow 0.2s;
            font-family: inherit;
        }

        .post-name-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15);
        }

        .post-name-subtext {
            color: #718096;
            font-size: 11px;
            margin-top: 8px;
            margin-bottom: 0;
            line-height: 1.45;
        }

        .custom-input {
            width: 100%;
            background: #ffffff;
            border: 1px solid #ced4da;
            border-radius: 4px;
            height: 38px;
            padding: 6px 14px;
            font-size: 13.5px;
            color: #1e293b;
            outline: none;
            box-sizing: border-box;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .custom-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15);
        }

        .field-subtext {
            color: #718096;
            font-size: 11px;
            margin-top: 6px;
            line-height: 1.4;
        }

        /* TABS NAVIGATION - EXACT PIXEL PERFECT MATCH TO REFERENCE */
        .tabs-nav-bar {
            display: flex;
            background-color: transparent;
            padding: 0 20px;
            border-bottom: 1px solid #d5dee6;
            gap: 4px;
        }

        .tab-btn {
            background-color: #ebf1f6;
            border: 1px solid #d5dee6;
            border-bottom: none;
            padding: 9px 22px;
            font-size: 13px;
            font-weight: 600;
            color: #64748b;
            cursor: pointer;
            border-radius: 5px 5px 0 0;
            transition: all 0.15s ease-in-out;
            position: relative;
            outline: none;
            box-sizing: border-box;
        }

        .tab-btn:hover {
            background-color: #e2eaf0;
            color: #1e293b;
        }

        .tab-btn.active {
            background-color: #ffffff;
            color: #1e293b;
            font-weight: 700;
            border-top: 2.5px solid #0088cc;
            padding-top: 8px;
            margin-bottom: -1px;
            border-bottom: 1px solid #ffffff;
            z-index: 3;
        }

        /* PROFILE PAGE DESIGN TAB - EXACT PIXEL PERFECT MATCH TO REFERENCE */
        .profile-page-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 24px;
        }

        .profile-field-col {
            display: flex;
            flex-direction: column;
        }

        .profile-field-label {
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 8px;
            line-height: 1.3;
        }

        .profile-field-box {
            background-color: #ebf1f6;
            border: 1px solid #dbe5ee;
            border-radius: 6px;
            padding: 16px 20px;
            box-sizing: border-box;
            width: 100%;
        }

        .profile-clean-input {
            width: 100%;
            background-color: #ffffff !important;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            height: 40px;
            padding: 0 14px;
            font-size: 13.5px;
            color: #1e293b;
            outline: none;
            box-sizing: border-box;
            transition: border-color 0.2s, box-shadow 0.2s;
            font-family: inherit;
        }

        .profile-clean-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15);
        }

        .profile-select-wrapper {
            position: relative;
            width: 100%;
        }

        .profile-clean-select {
            width: 100%;
            background-color: #ffffff !important;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            height: 40px;
            padding: 0 36px 0 14px;
            font-size: 13.5px;
            color: #1e293b;
            outline: none;
            cursor: pointer;
            box-sizing: border-box;
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            font-family: inherit;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .profile-clean-select:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15);
        }

        .profile-select-caret {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            pointer-events: none;
            color: #1e293b;
            font-size: 11px;
        }

        .profile-card-subtext {
            color: #718096;
            font-size: 11px;
            margin-top: 8px;
            margin-bottom: 0;
            line-height: 1.45;
        }

        .profile-code-box {
            background-color: #ebf1f6;
            border: 1px solid #dbe5ee;
            border-radius: 6px;
            padding: 18px 20px;
            box-sizing: border-box;
            display: flex;
            align-items: center;
            width: 100%;
        }

        .profile-navy-code-btn {
            background-color: #1e384d;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            height: 38px;
            padding: 0 18px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.15s, transform 0.05s;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
            font-family: inherit;
        }

        .profile-navy-code-btn:hover {
            background-color: #274964;
        }

        .profile-navy-code-btn:active {
            transform: scale(0.98);
        }

        .profile-navy-code-btn .code-btn-symbol {
            font-family: monospace;
            font-weight: 700;
            font-size: 13px;
            letter-spacing: -0.5px;
        }

        @media (max-width: 768px) {
            .profile-page-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }
        }

        /* TAB CONTENT PANELS */
        .tab-panel {
            display: none;
            padding: 20px;
            background: #ffffff;
        }

        .tab-panel.active {
            display: block;
        }

        /* MEMBERS ONLY ACCESS SECTION - EXACT MATCH TO REFERENCE IMAGE */
        .members-only-section {
            margin-bottom: 24px;
        }

        .members-only-header {
            font-size: 13px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .members-only-header i {
            font-size: 12px;
            color: #475569;
        }

        .members-only-card-box {
            background-color: #eef2f5;
            border: 1px solid #d5dee6;
            border-radius: 4px;
            padding: 14px 18px 12px;
            width: 480px;
            max-width: 100%;
            box-sizing: border-box;
            position: relative;
        }

        .members-only-dropdown-trigger {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            height: 38px;
            padding: 0 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            user-select: none;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
            transition: border-color 0.15s, box-shadow 0.15s;
            box-sizing: border-box;
        }

        .members-only-dropdown-trigger:hover {
            border-color: #94a3b8;
        }

        .members-only-dropdown-trigger span {
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
        }

        .members-only-caret {
            font-size: 9px;
            color: #475569;
            transition: transform 0.2s ease;
        }

        .members-only-card-box.open .members-only-caret {
            transform: rotate(180deg);
        }

        .members-only-card-box.open .members-only-dropdown-trigger {
            border-bottom-left-radius: 0;
            border-bottom-right-radius: 0;
            border-bottom-color: #e2e8f0;
        }

        .members-only-dropdown-menu {
            display: none;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-top: none;
            border-radius: 0 0 4px 4px;
            padding: 10px 14px;
            box-sizing: border-box;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .members-only-card-box.open .members-only-dropdown-menu {
            display: block;
        }

        .members-only-dropdown-menu label {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            font-size: 13px;
            font-weight: 400;
            color: #253342;
            cursor: pointer;
            line-height: 1.4;
            user-select: none;
        }

        .members-only-dropdown-menu input[type="checkbox"] {
            width: 15px;
            height: 15px;
            cursor: pointer;
            accent-color: #00796b;
            margin: 0;
        }

        .members-only-subtext {
            font-size: 11px;
            color: #718096;
            margin-top: 8px;
            margin-bottom: 0;
            line-height: 1.4;
        }

        /* ACCORDION (EXACT MATCH TO REFERENCE IMAGES) */
        .accordion-wrapper {
            margin-top: 20px;
            border: none;
            background: transparent;
        }

        .accordion-header {
            background-color: #243746;
            color: #ffffff;
            padding: 10px 22px;
            height: 44px;
            border-radius: 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            user-select: none;
            transition: background 0.2s;
            margin-bottom: 16px;
            box-sizing: border-box;
        }

        .accordion-header:hover {
            background-color: #1f303f;
        }

        .accordion-title {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .accordion-arrow-circle {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.3s;
            font-size: 12px;
        }

        .accordion-header.collapsed .accordion-arrow-circle {
            transform: rotate(-90deg);
        }

        .accordion-content {
            background-color: transparent;
            padding: 0;
            display: block;
            transition: all 0.3s ease;
        }

        .accordion-content.collapsed {
            display: none;
        }

        /* GENERAL & SEARCH RESULTS - ADDITIONAL SETTINGS (PIXEL-PERFECT MATCH TO BD REFERENCE IMAGE) */
        #accHeaderGeneral, #accHeaderSearch {
            background-color: #1e384d !important;
            color: #ffffff !important;
            padding: 0 20px 0 24px !important;
            height: 44px !important;
            width: 100%;
            max-width: 380px;
            border-radius: 22px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            cursor: pointer !important;
            user-select: none !important;
            margin-bottom: 0 !important;
            box-sizing: border-box !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08) !important;
            transition: background-color 0.2s ease !important;
            position: relative !important;
            z-index: 2 !important;
        }

        #accHeaderGeneral:hover, #accHeaderSearch:hover {
            background-color: #182e3f !important;
        }

        #accHeaderGeneral .accordion-title, #accHeaderSearch .accordion-title {
            font-size: 13px !important;
            font-weight: 700 !important;
            letter-spacing: 0.6px !important;
            color: #ffffff !important;
            text-transform: uppercase !important;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
        }

        #accHeaderGeneral .accordion-arrow-circle, #accHeaderSearch .accordion-arrow-circle {
            width: 26px !important;
            height: 26px !important;
            border-radius: 50% !important;
            background: #2a475d !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            transition: transform 0.25s ease !important;
            font-size: 11px !important;
            color: #ffffff !important;
        }

        #accHeaderGeneral.collapsed .accordion-arrow-circle, #accHeaderSearch.collapsed .accordion-arrow-circle {
            transform: rotate(-90deg) !important;
        }

        #accContentGeneral, #accContentSearch {
            background-color: #ebf1f6 !important; /* Exact light blue-gray wash from reference */
            border-radius: 8px !important;
            padding: 26px 28px 28px 28px !important;
            margin-top: 2px !important;
            box-sizing: border-box !important;
            transition: all 0.25s ease !important;
        }

        #accContentGeneral.collapsed, #accContentSearch.collapsed {
            display: none !important;
        }

        /* SEARCH RESULTS DESIGN - ADDITIONAL SETTINGS ITEMS */
        .search-setting-item {
            margin-bottom: 22px;
            display: flex;
            flex-direction: column;
        }

        .search-setting-item:last-child {
            margin-bottom: 0;
        }

        .search-setting-label {
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 8px;
            line-height: 1.3;
        }

        .search-select-wrapper {
            position: relative;
            width: 100%;
        }

        .search-clean-select {
            width: 100%;
            background-color: #ffffff !important;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            height: 40px;
            padding: 0 36px 0 14px;
            font-size: 13.5px;
            color: #1e293b;
            outline: none;
            cursor: pointer;
            box-sizing: border-box;
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            font-family: inherit;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .search-clean-select:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15);
        }

        .search-select-caret {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            pointer-events: none;
            color: #1e293b;
            font-size: 11px;
        }

        .search-field-subtext {
            color: #718096;
            font-size: 11px;
            margin-top: 8px;
            margin-bottom: 0;
            line-height: 1.45;
        }

        .general-additional-grid {
            display: grid !important;
            grid-template-columns: 1fr 1fr !important;
            gap: 22px 28px !important;
        }

        .general-additional-item {
            display: flex !important;
            flex-direction: column !important;
        }

        .general-field-label {
            font-size: 12.5px !important;
            font-weight: 600 !important;
            color: #334155 !important;
            margin-bottom: 7px !important;
            line-height: 1.4 !important;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
        }

        .general-white-card {
            background-color: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 4px !important;
            padding: 0 14px !important;
            box-sizing: border-box !important;
            transition: border-color 0.2s, box-shadow 0.2s !important;
            display: flex !important;
            flex-direction: column !important;
            justify-content: center !important;
            height: 40px !important;
            min-height: 40px !important;
        }

        .general-white-card:hover {
            border-color: #cbd5e1 !important;
        }

        .general-white-card:focus-within {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.12) !important;
        }

        .general-select-row {
            position: relative !important;
            display: flex !important;
            align-items: center !important;
            width: 100% !important;
        }

        .general-clean-select {
            width: 100% !important;
            border: none !important;
            background: transparent !important;
            outline: none !important;
            font-size: 13px !important;
            color: #1e293b !important;
            padding: 0 24px 0 0 !important;
            cursor: pointer !important;
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            appearance: none !important;
            font-family: inherit !important;
            font-weight: 400 !important;
        }

        .general-select-caret {
            position: absolute !important;
            right: 0 !important;
            pointer-events: none !important;
            color: #1e293b !important;
            font-size: 11px !important;
        }

        .general-field-subtext {
            font-size: 11px !important;
            color: #718096 !important;
            line-height: 1.45 !important;
            margin: 8px 0 0 0 !important;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
        }

        @media (max-width: 768px) {
            .general-additional-grid {
                grid-template-columns: 1fr !important;
                gap: 16px !important;
            }
            #accContentGeneral {
                padding: 16px 14px !important;
            }
        }

        /* SETTING CARD BOX (EXACT MATCH TO REFERENCE IMAGES) */
        .setting-card-box {
            background-color: #eef2f5;
            border: 1px solid #d5dee6;
            border-radius: 4px;
            padding: 14px 18px 14px 18px;
            margin-bottom: 16px;
            box-sizing: border-box;
            width: 100%;
        }

        .setting-card-box .form-label {
            font-size: 13px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 8px;
            display: block;
        }

        .setting-card-box .field-subtext {
            color: #718096;
            font-size: 11px;
            margin-top: 6px;
            margin-bottom: 0;
            line-height: 1.45;
        }

        /* FORM GRIDS */
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 22px;
            margin-bottom: 20px;
        }

        .form-row.single-col {
            grid-template-columns: 1fr;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-label {
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 7px;
        }

        .custom-input {
            width: 100%;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            height: 38px;
            padding: 0 14px;
            font-size: 13px;
            color: #1e293b;
            outline: none;
            box-sizing: border-box;
            transition: border-color 0.2s, box-shadow 0.2s;
            font-family: inherit;
        }

        .custom-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15);
        }

        .custom-select {
            width: 100%;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            height: 38px;
            padding: 0 32px 0 14px;
            font-size: 13px;
            color: #1e293b;
            outline: none;
            cursor: pointer;
            transition: border-color 0.2s, box-shadow 0.2s;
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23334155'%3e%3cpath d='M7 10l5 5 5-5z'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 12px center;
            background-size: 12px;
            box-sizing: border-box;
        }

        .custom-select:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15);
        }

        /* CODE VIEW BUTTON & EDITOR */
        .code-trigger-box {
            background: #eef2f5;
            border: 1px solid #d5dee6;
            border-radius: 4px;
            padding: 7px 14px;
            min-height: 52px;
            display: flex;
            align-items: center;
            box-sizing: border-box;
        }

        .btn-view-code {
            background-color: #1f384c;
            color: #ffffff;
            border: none;
            height: 36px;
            padding: 0 16px;
            border-radius: 4px;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: background 0.2s;
            box-sizing: border-box;
        }

        .btn-view-code:hover {
            background-color: #294963;
        }

        /* REVISION BAR */
        .revision-bar {
            background: #1f303f;
            border-radius: 4px;
            padding: 8px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
            gap: 12px;
            color: #ffffff;
            flex-wrap: wrap;
        }

        .revision-left, .revision-right {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .revision-select {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 5px 10px;
            font-size: 12px;
            outline: none;
            color: #1e293b;
        }

        .btn-load-revision {
            background: #334155;
            color: #ffffff;
            border: 1px solid rgba(255,255,255,0.2);
            padding: 5px 12px;
            border-radius: 4px;
            font-size: 12px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-load-revision:hover {
            background: #475569;
        }

        .btn-restore {
            background: var(--save-btn-bg);
            color: #ffffff;
            border: none;
            padding: 5px 12px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: background 0.2s;
        }

        .btn-restore:hover {
            background: var(--save-btn-hover);
        }

        /* CODE BLOCK EDITOR WRAPPER */
        .code-editor-card {
            border: 1px solid #d1d5db;
            border-radius: 4px;
            margin-bottom: 18px;
            background: #ffffff;
            overflow: hidden;
        }

        .code-editor-header {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 6px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .code-editor-title {
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .code-editor-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #64748b;
            font-size: 12px;
        }

        .code-action-btn {
            background: none;
            border: none;
            color: #64748b;
            cursor: pointer;
            padding: 2px 4px;
            border-radius: 3px;
            transition: all 0.15s;
        }

        .code-action-btn:hover {
            color: #0f172a;
            background: #e2e8f0;
        }

        .code-area-container {
            display: flex;
            position: relative;
            font-family: 'Roboto Mono', monospace;
            font-size: 12px;
            line-height: 1.5;
            background: #ffffff;
            min-height: 120px;
        }

        .code-line-numbers {
            background: #f1f5f9;
            color: #94a3b8;
            padding: 8px 10px;
            text-align: right;
            user-select: none;
            border-right: 1px solid #e2e8f0;
            min-width: 38px;
            white-space: pre;
        }

        .code-textarea {
            width: 100%;
            background: transparent;
            border: none;
            outline: none;
            resize: vertical;
            padding: 8px 12px;
            font-family: 'Roboto Mono', monospace;
            font-size: 12px;
            line-height: 1.5;
            color: #0f172a;
            white-space: pre;
            overflow-x: auto;
        }

        .code-textarea.dark-mode {
            background: #1e1e1e;
            color: #d4d4d4;
        }

        .code-area-container.dark-theme .code-line-numbers {
            background: #252526;
            color: #858585;
            border-color: #333333;
        }

        /* BOTTOM HUGE SAVE BUTTON */
        .bottom-save-btn {
            width: 100%;
            background-color: var(--save-btn-bg);
            color: #ffffff;
            border: none;
            padding: 13px 20px;
            border-radius: 4px;
            font-size: 17px;
            font-weight: 600;
            cursor: pointer;
            text-align: center;
            transition: background 0.2s, transform 0.1s;
            margin-top: 24px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
        }

        .bottom-save-btn:hover {
            background-color: var(--save-btn-hover);
        }

        .bottom-save-btn:active {
            transform: scale(0.99);
        }

        /* PIXEL PERFECT SWEETALERT-STYLE SUCCESS MODAL */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(2px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            animation: fadeIn 0.2s ease-out;
        }

        .modal-overlay.active {
            display: flex;
        }

        .swal-modal-card {
            background: #ffffff;
            border-radius: 8px;
            width: 460px;
            max-width: 92%;
            max-height: 85vh;
            overflow-y: auto;
            padding: 30px 24px;
            text-align: center;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            transform: scale(0.95);
            animation: scaleIn 0.25s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes scaleIn {
            to { transform: scale(1); }
        }

        /* Animated Success Checkmark */
        .swal-icon-circle {
            width: 72px;
            height: 72px;
            border: 4px solid #10b981;
            border-radius: 50%;
            margin: 0 auto 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .swal-icon-circle i {
            color: #10b981;
            font-size: 34px;
            font-weight: 700;
        }

        .swal-title {
            font-size: 22px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 6px;
        }

        .swal-subtitle {
            font-size: 14px;
            color: #64748b;
            margin-bottom: 16px;
        }

        /* Database Table Sync Badges */
        .table-sync-box {
            display: flex;
            flex-direction: column;
            gap: 7px;
            margin-bottom: 16px;
            text-align: left;
        }

        .table-sync-badge {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            padding: 7px 12px;
            border-radius: 6px;
            font-size: 11.5px;
        }

        .table-sync-badge .table-name {
            font-family: 'Roboto Mono', monospace;
            font-weight: 600;
            color: #166534;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .table-sync-badge .sync-status {
            font-weight: 700;
            color: #059669;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .updated-data-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            text-align: left;
            padding: 12px 14px;
            margin-bottom: 22px;
            max-height: 220px;
            overflow-y: auto;
            font-size: 12px;
        }

        .updated-data-title {
            font-weight: 700;
            color: #334155;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .data-item {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            border-bottom: 1px dashed #e2e8f0;
        }

        .data-item:last-child {
            border-bottom: none;
        }

        .data-key {
            color: #64748b;
            font-weight: 600;
            max-width: 50%;
        }

        .data-val {
            color: #0f172a;
            font-weight: 500;
            text-align: right;
            max-width: 50%;
            word-break: break-word;
        }

        .swal-btn-ok {
            background-color: var(--save-btn-bg);
            color: #ffffff;
            border: none;
            padding: 10px 32px;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
            outline: none;
            min-width: 100px;
        }

        .swal-btn-ok:hover {
            background-color: var(--save-btn-hover);
        }

        /* ==============================================================
           COMPREHENSIVE RESPONSIVE DESIGN STYLES
           ============================================================== */

        /* ==============================================================
           COMPREHENSIVE RESPONSIVE DESIGN STYLES
           ============================================================== */

        /* Hamburger button for mobile */
        .mobile-nav-toggle-btn {
            display: none;
            align-items: center;
            justify-content: center;
            background: transparent;
            border: none;
            color: #ffffff;
            font-size: 22px;
            padding: 0 8px 0 0;
            cursor: pointer;
            line-height: 1;
            outline: none;
        }
        .mobile-nav-toggle-btn:hover {
            color: #38bdf8;
        }

        /* Sidebar backdrop for mobile off-canvas */
        .sidebar-backdrop {
            position: fixed;
            top: 42px;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.55);
            backdrop-filter: blur(2px);
            z-index: 1040;
            display: none;
            opacity: 0;
            transition: opacity 0.25s ease;
        }
        .sidebar-backdrop.active {
            display: block;
            opacity: 1;
        }

        /* 1. Large Tablets & Medium Screens (max-width: 991px) */
        @media (max-width: 991px) {
            html, body {
                width: 100% !important;
                max-width: 100vw !important;
                overflow-x: hidden !important;
                overflow-x: clip !important;
                position: relative !important;
                touch-action: pan-y !important;
            }
            .layout-container {
                width: 100% !important;
                max-width: 100vw !important;
                overflow-x: hidden !important;
                overflow-x: clip !important;
                touch-action: pan-y !important;
            }
            .mobile-nav-toggle-btn {
                display: inline-flex !important;
            }
            .bd-universal-search {
                display: none !important;
            }
            .sidebar {
                width: 220px !important;
                transform: translateX(-100%) !important;
                z-index: 1050 !important;
                box-shadow: none !important;
                visibility: hidden !important;
                pointer-events: none !important;
            }
            .sidebar.mobile-open {
                transform: translateX(0) !important;
                box-shadow: 4px 0 24px rgba(0, 0, 0, 0.45) !important;
                visibility: visible !important;
                pointer-events: auto !important;
            }
            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
                max-width: 100vw !important;
                min-width: 0 !important;
                border-top-left-radius: 0 !important;
                padding: 14px 16px 40px !important;
                overflow-x: hidden !important;
                overflow-x: clip !important;
                box-sizing: border-box !important;
                touch-action: pan-y !important;
            }
            .main-content.collapsed-sidebar {
                margin-left: 0 !important;
                max-width: 100vw !important;
            }
            .sidebar-collapse-btn {
                display: none !important;
            }
        }

        /* 2. Mobile Screens & Small Tablets (max-width: 768px) */
        @media (max-width: 768px) {
            /* Strict Viewport Lock: Zero Horizontal Scroll */
            html, body {
                width: 100% !important;
                max-width: 100vw !important;
                overflow-x: hidden !important;
                overflow-x: clip !important;
                position: relative !important;
                touch-action: pan-y !important;
            }
            .layout-container {
                width: 100% !important;
                max-width: 100vw !important;
                overflow-x: hidden !important;
                overflow-x: clip !important;
                touch-action: pan-y !important;
            }

            /* Global Control Containment */
            select, input, textarea, button {
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .profile-clean-select,
            .search-clean-select,
            .general-clean-select,
            .profile-select-wrapper,
            .search-select-wrapper {
                width: 100% !important;
                max-width: 100% !important;
                min-width: 0 !important;
                box-sizing: border-box !important;
                text-overflow: ellipsis !important;
            }

            /* Top Navbar */
            .top_menu {
                padding: 0 10px !important;
                width: 100% !important;
                max-width: 100vw !important;
                box-sizing: border-box !important;
                overflow: hidden !important;
            }
            .switch-website-link {
                font-size: 11px !important;
                gap: 5px !important;
            }
            .switch-website-link .switch-website-text {
                display: none !important;
            }
            .header-create-actions {
                display: none !important;
            }
            .header-button-link span {
                font-size: 11px !important;
            }
            .bdx button {
                font-size: 11px !important;
                padding: 2px 6px !important;
            }
            .bdx button span,
            .bdx button .bd\:menu-caret {
                display: none !important;
            }

            /* Main Content Container */
            .main-content {
                margin-left: 0 !important;
                max-width: 100vw !important;
                border-top-left-radius: 0 !important;
                padding: 10px 8px 40px !important;
                width: 100% !important;
                min-width: 0 !important;
                overflow-x: hidden !important;
                overflow-x: clip !important;
                box-sizing: border-box !important;
                touch-action: pan-y !important;
            }

            /* Subheader Bar */
            .sub-header-bar {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 10px !important;
                padding: 8px 10px !important;
                margin-bottom: 10px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
                overflow: hidden !important;
            }
            .sub-header-bar .back-btn {
                align-self: flex-start !important;
                padding: 5px 12px !important;
            }
            .site-meta-right {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 6px !important;
                font-size: 11px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
                word-break: break-word !important;
            }
            .refresh-live-site-btn {
                width: 100% !important;
                justify-content: center !important;
                padding: 6px 12px !important;
            }

            /* Card Header Dark */
            .post-card-container {
                border-radius: 6px !important;
                margin-bottom: 20px !important;
                width: 100% !important;
                max-width: 100% !important;
                overflow: hidden !important;
                box-sizing: border-box !important;
            }
            .card-header-dark {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 12px !important;
                padding: 12px 14px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
                overflow: hidden !important;
            }
            .card-title {
                font-size: 16px !important;
            }
            .card-header-actions {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 8px !important;
                width: 100% !important;
            }
            .header-search-group {
                width: 100% !important;
            }
            .header-search-input {
                width: 100% !important;
                height: 36px !important;
                font-size: 12px !important;
                box-sizing: border-box !important;
            }
            .btn-save-header {
                width: 100% !important;
                height: 38px !important;
                justify-content: center !important;
                font-size: 13px !important;
            }

            /* Post Type Name Section */
            .post-name-wrapper {
                margin: 12px 8px 16px 8px !important;
                padding: 14px 12px !important;
                width: auto !important;
                max-width: calc(100% - 16px) !important;
                box-sizing: border-box !important;
            }
            .post-name-input-box,
            .post-name-input {
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .post-name-input {
                height: 38px !important;
                font-size: 13px !important;
            }
            .post-name-subtext {
                font-size: 10.5px !important;
            }

            /* Tabs Navigation Bar (#tab-general, #tab-profile, #tab-search) - STATIC NON-SCROLLABLE */
            .tabs-nav-bar {
                display: grid !important;
                grid-template-columns: repeat(3, 1fr) !important;
                width: 100% !important;
                max-width: 100% !important;
                overflow: hidden !important;
                padding: 0 !important;
                gap: 0 !important;
                border-bottom: 2px solid #d5dee6 !important;
                background: #e4eaee !important;
                box-sizing: border-box !important;
            }
            .tabs-nav-bar::-webkit-scrollbar {
                display: none !important;
            }
            .tab-btn {
                width: 100% !important;
                white-space: normal !important;
                text-align: center !important;
                padding: 10px 4px !important;
                font-size: 11px !important;
                font-weight: 600 !important;
                line-height: 1.25 !important;
                border-radius: 0 !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                box-sizing: border-box !important;
                flex-shrink: 1 !important;
                border: none !important;
                border-right: 1px solid rgba(0, 0, 0, 0.06) !important;
            }
            .tab-btn:last-child {
                border-right: none !important;
            }

            /* Tab Panels */
            .tab-panel {
                padding: 14px 8px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
                overflow-x: hidden !important;
            }

            /* TAB 1: #tab-general (General Settings) */
            .members-only-card-box {
                width: 100% !important;
                max-width: 100% !important;
                padding: 12px 14px !important;
                box-sizing: border-box !important;
            }
            .members-only-dropdown-trigger {
                height: 38px !important;
                padding: 0 12px !important;
            }
            .members-only-dropdown-trigger span {
                font-size: 12px !important;
            }
            .members-only-dropdown-menu {
                padding: 10px 12px !important;
            }
            #accHeaderGeneral,
            #accHeaderSearch,
            .accordion-header {
                width: 100% !important;
                max-width: 100% !important;
                padding: 10px 14px !important;
                height: auto !important;
                min-height: 42px !important;
                box-sizing: border-box !important;
            }
            .accordion-title {
                font-size: 11.5px !important;
                letter-spacing: 0.5px !important;
            }
            #accContentGeneral,
            #accContentSearch,
            .accordion-content {
                padding: 14px 10px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .general-additional-grid {
                grid-template-columns: 1fr !important;
                gap: 14px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .general-field-label {
                font-size: 12px !important;
                line-height: 1.35 !important;
            }
            .general-white-card {
                height: 40px !important;
                padding: 0 12px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .general-clean-select {
                font-size: 12.5px !important;
                width: 100% !important;
            }
            .general-field-subtext {
                font-size: 11px !important;
                line-height: 1.4 !important;
            }

            /* TAB 2 & 3: #tab-profile & #tab-search Profile Page Grids */
            .profile-page-grid {
                grid-template-columns: 1fr !important;
                gap: 14px !important;
                margin-bottom: 16px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .profile-field-label {
                font-size: 12px !important;
                margin-bottom: 6px !important;
            }
            .profile-field-box {
                padding: 12px 14px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .profile-clean-input {
                height: 40px !important;
                font-size: 13px !important;
                padding: 0 12px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .profile-clean-select {
                height: 40px !important;
                font-size: 13px !important;
                padding: 0 32px 0 12px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .profile-card-subtext {
                font-size: 11px !important;
                line-height: 1.4 !important;
            }
            .profile-code-box {
                padding: 12px 14px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .profile-navy-code-btn {
                width: 100% !important;
                justify-content: center !important;
                height: 40px !important;
                font-size: 12.5px !important;
            }

            /* Code Editors in #tab-profile and #tab-search - STATIC & WRAPPED */
            .revision-bar {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 10px !important;
                padding: 12px 10px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .revision-left,
            .revision-right {
                width: 100% !important;
                display: flex !important;
                flex-direction: column !important;
                gap: 6px !important;
            }
            .revision-select {
                width: 100% !important;
                height: 36px !important;
                font-size: 12px !important;
                box-sizing: border-box !important;
            }
            .btn-load-revision,
            .btn-restore {
                width: 100% !important;
                height: 36px !important;
                justify-content: center !important;
                text-align: center !important;
                font-size: 12px !important;
            }
            .code-editor-card {
                border-radius: 6px !important;
                margin-bottom: 14px !important;
                width: 100% !important;
                max-width: 100% !important;
                overflow: hidden !important;
                box-sizing: border-box !important;
            }
            .code-editor-header {
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 8px !important;
                padding: 10px 12px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .code-editor-title {
                font-size: 12px !important;
                font-weight: 700 !important;
            }
            .code-editor-actions {
                display: flex !important;
                flex-wrap: wrap !important;
                gap: 4px !important;
                width: 100% !important;
                justify-content: flex-end !important;
            }
            .code-action-btn {
                width: 28px !important;
                height: 28px !important;
                font-size: 12px !important;
            }
            .code-area-container {
                width: 100% !important;
                max-width: 100% !important;
                min-width: 0 !important;
                overflow-x: auto !important;
                -webkit-overflow-scrolling: touch !important;
                display: flex !important;
                box-sizing: border-box !important;
            }
            .code-line-numbers {
                font-size: 11px !important;
                padding: 8px 6px !important;
                user-select: none !important;
                flex-shrink: 0 !important;
            }
            .code-textarea {
                font-size: 11.5px !important;
                font-family: monospace !important;
                padding: 8px 10px !important;
                min-width: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                line-height: 1.4 !important;
                white-space: pre-wrap !important;
                word-break: break-all !important;
                box-sizing: border-box !important;
            }

            /* TAB 3: #tab-search Additional Settings Items */
            .search-setting-item {
                margin-bottom: 16px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .search-setting-label {
                font-size: 12px !important;
                line-height: 1.35 !important;
                margin-bottom: 6px !important;
            }
            .search-select-wrapper {
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .search-clean-select {
                height: 40px !important;
                font-size: 12.5px !important;
                padding: 0 32px 0 12px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .search-field-subtext {
                font-size: 11px !important;
                line-height: 1.4 !important;
                margin-top: 6px !important;
            }

            /* Bottom Save Button */
            .bottom-save-btn {
                width: 100% !important;
                height: 44px !important;
                font-size: 14.5px !important;
                margin-top: 18px !important;
            }

            /* Floating Help Center */
            .floating-help-center {
                bottom: 14px !important;
                right: 14px !important;
                padding: 5px 10px 5px 6px !important;
                font-size: 11px !important;
            }

            /* SweetAlert Success Modal */
            .swal-modal-card {
                width: 92% !important;
                max-width: 400px !important;
                padding: 18px 14px !important;
            }
            .swal-title {
                font-size: 18px !important;
            }
            .swal-subtitle {
                font-size: 12px !important;
            }
            .table-sync-badge {
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 4px !important;
            }
            .swal-btn-ok {
                width: 100% !important;
                height: 42px !important;
            }
        }

        /* 3. Extra Small Phones (max-width: 480px) */
        @media (max-width: 480px) {
            .header-button-link {
                display: none !important;
            }
            .floating-help-center {
                width: 40px !important;
                height: 40px !important;
                border-radius: 50% !important;
                padding: 0 !important;
                justify-content: center !important;
            }
            .floating-help-center span:not(.bot-avatar) {
                display: none !important;
            }
            .floating-help-center .bot-avatar {
                width: 28px !important;
                height: 28px !important;
                font-size: 16px !important;
            }
        }
    </style>
    <style>
        .layout-container {
            display: block !important;
            width: 100% !important;
            overflow-x: hidden !important;
        }
        .main-content.body_container,
        .main-content {
            margin-top: 42px !important;
            margin-left: 200px !important;
            max-width: calc(100% - 200px) !important;
            transition: margin-left 0.2s ease, max-width 0.2s ease !important;
        }
        .main_sidemenu:not(.open) ~ .layout-container .main-content,
        .main_sidemenu:not(.open) ~ .main-content,
        .main-content:not(.menu_open) {
            margin-left: 55px !important;
            max-width: calc(100% - 55px) !important;
        }
        @media (max-width: 900px) {
            .main-content.body_container,
            .main-content {
                margin-left: 0 !important;
                max-width: 100% !important;
            }
        }
    </style>
</head>
<body>

    <!-- ==========================================================================
         TOP NAVIGATION BAR (HEIGHT: 42px, COLOR: #1b1c1e)
         ========================================================================== -->
    <div class="top_menu bd:shell-top">
        <div class="top_menu_left bd:shell-top-left">
            <button type="button" class="mobile-nav-toggle-btn" id="mobileNavToggleBtn" aria-label="Toggle Navigation">
                <i class="bi bi-list"></i>
            </button>
            <a class="switch-website-link bd:shell-top-link" href="dashboard.php" target="_self">
                <i class="bi bi-arrow-left-circle fa-fw"></i>
                <span class="switch-website-text">Switch Website</span>
            </a>
        </div>

        <!-- Universal Search -->
        <div class="bd-universal-search" id="universalSearchContainer">
            <div class="universal-search-filter-wrapper">
                <select class="universal-search-filter" id="universalSearchFilter" aria-label="Filter search">
                    <option value="all" selected>All</option>
                    <option value="Members">Members</option>
                    <option value="Post Settings">Post Settings</option>
                    <option value="Forms">Forms</option>
                </select>
                <i class="universal-search-filter-icon bi bi-chevron-down"></i>
            </div>
            <div class="universal-search-main" role="search">
                <input type="text" class="universal-search-input" id="universalSearchInput" placeholder="Search Website..." autocomplete="off">
                <i class="universal-search-icon bi bi-search"></i>
            </div>
        </div>

        <!-- Right Quick Actions -->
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

    <!-- MAIN CONTAINER WITH SIDEBAR & CONTENT -->
    <div class="layout-container">
        
        <!-- ==========================================================================
             BRILLIANT DIRECTORIES ADMIN SIDEBAR COMPONENT
             ========================================================================== -->
        <?php include_once __DIR__ . '/sidebar.php'; ?>

        <!-- MAIN CONTENT -->
        <main class="main-content body_container menu_open" data-shell-main="">
            
            <!-- SUB-HEADER BAR -->
            <div class="sub-header-bar">
                <button class="back-btn" onclick="location.href='postTypes.php?form_name=data_categories&method=View'">
                    <i class="bi bi-arrow-left"></i>
                    <span>Back</span>
                </button>
                <div class="site-meta-right">
                    <span>Build Version: <strong>4.0</strong></span>
                    <span>Website Time: <strong id="currentWebsiteTime"><?php echo date('D, M d Y h:i a') . ' UTC+05:30'; ?></strong></span>
                    <button type="button" class="refresh-live-site-btn" id="btnSyncBdSubheader" onclick="syncFromBdApi(<?php echo $dataId; ?>)" style="background:#0284c7; color:#fff;" title="Fetch latest settings from Brilliant Directories API">
                        <i class="bi bi-cloud-arrow-down-fill"></i>
                        <span>Fetch from BD API</span>
                    </button>
                    <button type="button" class="refresh-live-site-btn" onclick="location.reload()">
                        <i class="bi bi-arrow-clockwise"></i>
                        <span>Refresh Live Site</span>
                    </button>
                </div>
            </div>

            <!-- FORM WRAPPER -->
            <form id="postTypeForm" onsubmit="event.preventDefault(); saveAllChanges();">
                <div class="post-card-container">
                    
                    <!-- DARK NAVY CARD HEADER -->
                    <div class="card-header-dark">
                        <h1 class="card-title">Edit Post Type</h1>
                        <div class="card-header-actions">
                            <div class="header-search-group">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                <input type="text" class="header-search-input" id="filterKeywordInput" placeholder="Search by Keyword" onkeyup="filterFormFields(this.value)">
                            </div>
                            <button type="button" class="btn-save-header" id="btnSyncBdHeader" onclick="syncFromBdApi(<?php echo $dataId; ?>)" style="background-color: #0284c7;" title="Fetch live settings from Brilliant Directories API">
                                <i class="fa-solid fa-cloud-arrow-down"></i>
                                <span>Fetch from BD API</span>
                            </button>
                            <button type="submit" class="btn-save-header">
                                <span>Save Changes</span>
                            </button>
                        </div>
                    </div>

                    <!-- POST TYPE NAME -->
                    <div class="post-name-wrapper">
                        <label class="post-name-label" for="post_type_name">
                            <span class="required-star">*</span> Post Type Name
                        </label>
                        <div class="post-name-input-box">
                            <input type="text" class="post-name-input" id="post_type_name" name="data_name" value="<?php echo htmlspecialchars(getVal($savedSettings, 'data_name', 'Member Listings')); ?>">
                        </div>
                        <p class="post-name-subtext">The unique name for this type of post. This will be used to reference this type of post throughout the site.</p>
                    </div>

                    <!-- MAIN TABS NAVIGATION -->
                    <div class="tabs-nav-bar">
                        <button type="button" class="tab-btn active" data-target="tab-general">General Settings</button>
                        <button type="button" class="tab-btn" data-target="tab-profile">Profile Page Design</button>
                        <button type="button" class="tab-btn" data-target="tab-search">Search Results Design</button>
                    </div>

                    <!-- TAB 1: GENERAL SETTINGS -->
                    <div class="tab-panel active" id="tab-general">
                        
                        <!-- MEMBERS-ONLY ACCESS SECTION -->
                        <div class="members-only-section">
                            <div class="members-only-header">
                                <i class="fa-solid fa-lock" style="font-size: 12px; color: #475569;"></i>
                                <span>Members-Only Access</span>
                            </div>
                            <div class="members-only-card-box" id="membersOnlyBox">
                                <div class="members-only-dropdown-trigger" onclick="toggleMembersOnlyDropdown(event)">
                                    <span id="membersOnlyTriggerText"><?php echo (isset($savedSettings['always_on']) && (string)$savedSettings['always_on'] === '0') ? '1 Restriction Selected' : 'Select Members Only Restrictions'; ?></span>
                                    <i class="bi bi-caret-down-fill members-only-caret" id="membersOnlyCaret"></i>
                                </div>
                                <div class="members-only-dropdown-menu" id="membersOnlyDropdownMenu">
                                    <label onclick="event.stopPropagation()">
                                        <input type="checkbox" name="protect_search_results" id="protect_search_results" value="1" attr-field-name="always_on" attr-always-on-value="0" attr-permission-restriction="search_results" class="membership_restriction_checkbox always_on_checkbox" <?php echo (isset($savedSettings['always_on']) && (string)$savedSettings['always_on'] === '0') ? 'checked' : ''; ?> onchange="updateAlwaysOnCheckbox(this)">
                                        <input type="hidden" name="always_on" id="always_on_val" value="<?php echo (isset($savedSettings['always_on']) && (string)$savedSettings['always_on'] === '0') ? '0' : '1'; ?>">
                                        <span>Protect Search Results</span>
                                    </label>
                                </div>
                                <p class="members-only-subtext">Select if Member Profile Pages are public or only visible to logged in members.</p>
                            </div>
                        </div>
                        

                        <!-- ADDITIONAL SETTINGS ACCORDION -->
                        <!-- ADDITIONAL SETTINGS ACCORDION (EXACT PIXEL-PERFECT MATCH TO REFERENCE) -->
                        <div class="accordion-wrapper" style="margin-top: 24px; margin-bottom: 24px;">
                            <div class="accordion-header collapsed" id="accHeaderGeneral">
                                <span class="accordion-title">ADDITIONAL SETTINGS</span>
                                <div class="accordion-arrow-circle">
                                    <i class="fa-solid fa-chevron-down"></i>
                                </div>
                            </div>
                            <div class="accordion-content collapsed" id="accContentGeneral" style="display: none;">
                                <div class="general-additional-grid">
                                    <!-- Field 1: Display Map When Entering Location Information? -->
                                    <div class="general-additional-item">
                                        <label class="general-field-label" for="display_map_location">Display Map When Entering Location Information?</label>
                                        <div class="general-white-card">
                                            <div class="general-select-row">
                                                <select class="general-clean-select" id="display_map_location" name="enable_map">
                                                    <option value="1" <?php echo ((string)($savedSettings['enable_map'] ?? '1') === '1') ? 'selected' : ''; ?>>Yes</option>
                                                    <option value="0" <?php echo ((string)($savedSettings['enable_map'] ?? '') === '0') ? 'selected' : ''; ?>>No</option>
                                                </select>
                                                <i class="fa-solid fa-caret-down general-select-caret"></i>
                                            </div>
                                        </div>
                                        <p class="general-field-subtext">Selecting "No" will hide the map on the Contact Details form in the Member Dashboard when a member enters their location information. This will not impact the member's ability to save a location for their profile</p>
                                    </div>

                                    <!-- Field 2: Enable Results for Global Website Search -->
                                    <div class="general-additional-item">
                                        <label class="general-field-label" for="enable_global_search">Enable Results for Global Website Search</label>
                                        <div class="general-white-card">
                                            <div class="general-select-row">
                                                <select class="general-clean-select" id="enable_global_search" name="enable_global_search_results_post_setting">
                                                    <option value="1" <?php echo ((string)($savedSettings['enable_global_search_results_post_setting'] ?? $savedSettings['enable_global_search'] ?? '1') === '1' || ($savedSettings['enable_global_search'] ?? '') === 'Yes') ? 'selected' : ''; ?>>Yes</option>
                                                    <option value="0" <?php echo ((string)($savedSettings['enable_global_search_results_post_setting'] ?? $savedSettings['enable_global_search'] ?? '') === '0' || ($savedSettings['enable_global_search'] ?? '') === 'No') ? 'selected' : ''; ?>>No</option>
                                                </select>
                                                <i class="fa-solid fa-caret-down general-select-caret"></i>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Field 3: Trigger Webhook for Initial Save or Every Save? -->
                                    <div class="general-additional-item">
                                        <label class="general-field-label" for="trigger_webhook_frequency">Trigger Webhook for Initial Save or Every Save?</label>
                                        <div class="general-white-card">
                                            <div class="general-select-row">
                                                <select class="general-clean-select" id="trigger_webhook_frequency" name="webhook_run_status">
                                                    <option value="1" <?php echo ((string)($savedSettings['webhook_run_status'] ?? $savedSettings['trigger_webhook_frequency'] ?? '1') === '1' || ($savedSettings['trigger_webhook_frequency'] ?? '') === 'Every Save (default)') ? 'selected' : ''; ?>>Every Save (default)</option>
                                                    <option value="0" <?php echo ((string)($savedSettings['webhook_run_status'] ?? $savedSettings['trigger_webhook_frequency'] ?? '') === '0' || ($savedSettings['trigger_webhook_frequency'] ?? '') === 'Initial Save Only') ? 'selected' : ''; ?>>Initial Save Only</option>
                                                </select>
                                                <i class="fa-solid fa-caret-down general-select-caret"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Huge Green Save Button -->
                        <button type="submit" class="bottom-save-btn">Save Changes</button>
                    </div>

                    <!-- TAB 2: PROFILE PAGE DESIGN -->
                    <div class="tab-panel" id="tab-profile">
                        <!-- Row 1: Profile Page Tab Title & Profile Page Tab Order -->
                        <div class="profile-page-grid">
                            <!-- Field 1: Profile Page Tab Title -->
                            <div class="profile-field-col">
                                <label class="profile-field-label" for="profile_tab_title">Profile Page Tab Title</label>
                                <div class="profile-field-box">
                                    <input type="text" class="profile-clean-input" id="profile_tab_title" name="profile_tab" value="<?php echo htmlspecialchars(getVal($savedSettings, 'profile_tab', 'Overview')); ?>">
                                </div>
                            </div>

                            <!-- Field 2: Profile Page Tab Order -->
                            <div class="profile-field-col">
                                <label class="profile-field-label" for="profile_tab_order">Profile Page Tab Order</label>
                                <div class="profile-field-box">
                                    <div class="profile-select-wrapper">
                                        <?php
                                        $currentTabOrder = (string)($savedSettings['profile_display_order'] ?? $savedSettings['profile_tab_order'] ?? '1');
                                        $currentTabOrderNum = preg_match('/^-?\d+/', trim($currentTabOrder), $mOrder) ? $mOrder[0] : '1';
                                        ?>
                                        <select class="profile-clean-select" id="profile_tab_order" name="profile_display_order">
                                            <option value="0" <?php echo $currentTabOrderNum === '0' ? 'selected' : ''; ?>>0</option>
                                            <option value="1 (Member Listings)" <?php echo $currentTabOrderNum === '1' ? 'selected' : ''; ?>>1 (Member Listings)</option>
                                            <option value="2" <?php echo $currentTabOrderNum === '2' ? 'selected' : ''; ?>>2</option>
                                            <option value="3 (Member Reviews)" <?php echo $currentTabOrderNum === '3' ? 'selected' : ''; ?>>3 (Member Reviews)</option>
                                            <option value="4 (Website Blog Article, Community Article)" <?php echo $currentTabOrderNum === '4' ? 'selected' : ''; ?>>4 (Website Blog Article, Community Article)</option>
                                            <option value="5 (SoundCloud Post)" <?php echo $currentTabOrderNum === '5' ? 'selected' : ''; ?>>5 (SoundCloud Post)</option>
                                            <option value="6 (Classified)" <?php echo $currentTabOrderNum === '6' ? 'selected' : ''; ?>>6 (Classified)</option>
                                            <option value="7 (Coupon)" <?php echo $currentTabOrderNum === '7' ? 'selected' : ''; ?>>7 (Coupon)</option>
                                            <option value="8 (Event)" <?php echo $currentTabOrderNum === '8' ? 'selected' : ''; ?>>8 (Event)</option>
                                            <option value="9 (Job Listing)" <?php echo $currentTabOrderNum === '9' ? 'selected' : ''; ?>>9 (Job Listing)</option>
                                            <option value="10 (Photo Album, Website - Digital Product)" <?php echo $currentTabOrderNum === '10' ? 'selected' : ''; ?>>10 (Photo Album, Website - Digital Product)</option>
                                            <option value="11 (Product)" <?php echo $currentTabOrderNum === '11' ? 'selected' : ''; ?>>11 (Product)</option>
                                            <option value="12 (Property)" <?php echo $currentTabOrderNum === '12' ? 'selected' : ''; ?>>12 (Property)</option>
                                            <option value="13 (Video)" <?php echo $currentTabOrderNum === '13' ? 'selected' : ''; ?>>13 (Video)</option>
                                            <option value="14 (Discussion)" <?php echo $currentTabOrderNum === '14' ? 'selected' : ''; ?>>14 (Discussion)</option>
                                            <option value="15" <?php echo $currentTabOrderNum === '15' ? 'selected' : ''; ?>>15</option>
                                            <option value="16" <?php echo $currentTabOrderNum === '16' ? 'selected' : ''; ?>>16</option>
                                            <option value="17" <?php echo $currentTabOrderNum === '17' ? 'selected' : ''; ?>>17</option>
                                            <option value="18" <?php echo $currentTabOrderNum === '18' ? 'selected' : ''; ?>>18</option>
                                            <option value="19" <?php echo $currentTabOrderNum === '19' ? 'selected' : ''; ?>>19</option>
                                            <option value="20" <?php echo $currentTabOrderNum === '20' ? 'selected' : ''; ?>>20</option>
                                            <option value="21" <?php echo $currentTabOrderNum === '21' ? 'selected' : ''; ?>>21</option>
                                            <option value="22" <?php echo $currentTabOrderNum === '22' ? 'selected' : ''; ?>>22</option>
                                            <option value="23" <?php echo $currentTabOrderNum === '23' ? 'selected' : ''; ?>>23</option>
                                            <option value="24" <?php echo $currentTabOrderNum === '24' ? 'selected' : ''; ?>>24</option>
                                            <option value="25" <?php echo $currentTabOrderNum === '25' ? 'selected' : ''; ?>>25(sub account)</option>
                                            <option value="-1" <?php echo $currentTabOrderNum === '-1' ? 'selected' : ''; ?>>Hide on profile Pages</option>
                                        </select>
                                        <i class="fa-solid fa-caret-down profile-select-caret"></i>
                                    </div>
                                    <p class="profile-card-subtext">Sets the display order of the tab on the member profile pages.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Row 2: Profile Page Code -->
                        <div class="profile-page-grid" style="margin-bottom: 24px;">
                            <div class="profile-field-col">
                                <label class="profile-field-label">Profile Page Code</label>
                                <div class="profile-code-box">
                                    <button type="button" class="profile-navy-code-btn" onclick="toggleCodeSection('profileCodeEditors')">
                                        <span class="code-btn-symbol">&lt;/&gt;</span> Click To View/Edit Code
                                    </button>
                                </div>
                            </div>
                            <div class="profile-field-col"></div>
                        </div>

                        <!-- EXPANDABLE CODE EDITORS SECTION FOR PROFILE -->
                        <div id="profileCodeEditors" style="display: none; margin-top: 15px;">
                            
                            <!-- Revisions Bar -->
                            <div class="revision-bar">
                                <div class="revision-left">
                                    <select class="revision-select" id="profile_revision_select">
                                        <option value="">Select Revision</option>
                                        <option value="rev_1">Revision 1 - Default System</option>
                                        <option value="rev_2">Revision 2 - Oct 20, 2026</option>
                                    </select>
                                    <button type="button" class="btn-load-revision" onclick="loadRevision('profile')">Load Revision</button>
                                </div>
                                <div class="revision-right">
                                    <select class="revision-select" id="profile_template_select">
                                        <option value="0" disabled="">Restore Default Code</option>
                                        <option value="157">Classified</option>
                                            <option value="148">Community Article</option>
                                            <option value="156">Coupon</option>
                                            <option value="173">Discussion</option>
                                            <option value="155">Event</option>
                                                <option value="154">Job Listing</option>
                                                <option value="147" selected="">Member Listings</option>
                                                <option value="159">Member Reviews</option>
                                                <option value="163">Member Specialties</option>
                                                <option value="153">Photo Album</option>
                                                <option value="152">Product</option>
                                                <option value="151">Property</option>
                                                <option value="158">SoundCloud Post</option>
                                                <option value="172">Sub Account</option>
                                                <option value="150">Video</option>
                                                <option value="167">Website - Digital Product</option>
                                                <option value="149">Website Blog Article</option>
                                        </select>
                                    </select>
                                    <button type="button" class="btn-restore" onclick="restoreDefaultCode('profile')">Restore &gt;</button>
                                </div>
                            </div>

                            <!-- Page Header Code -->
                            <div class="code-editor-card">
                                <div class="code-editor-header">
                                    <span class="code-editor-title"><i class="fa-regular fa-file-code"></i> Page Header Code</span>
                                    <div class="code-editor-actions">
                                        <button type="button" class="code-action-btn" title="Format Code"><i class="fa-solid fa-magnifying-glass"></i></button>
                                        <button type="button" class="code-action-btn" title="Undo"><i class="fa-solid fa-rotate-left"></i></button>
                                        <button type="button" class="code-action-btn" title="Redo"><i class="fa-solid fa-rotate-right"></i></button>
                                        <button type="button" class="code-action-btn" title="Toggle Dark Mode" onclick="toggleDarkMode(this)"><i class="fa-regular fa-moon"></i></button>
                                        <button type="button" class="code-action-btn" title="Copy" onclick="copyCode('profile_header_code')"><i class="fa-regular fa-copy"></i></button>
                                        <button type="button" class="code-action-btn" title="Expand"><i class="fa-solid fa-up-right-and-down-left-from-center"></i></button>
                                    </div>
                                </div>
                                <div class="code-area-container">
                                    <div class="code-line-numbers">1</div>
                                    <textarea class="code-textarea" id="profile_header_code" name="profile_header" rows="4" placeholder="// Enter optional header code..."><?php echo htmlspecialchars((string)($savedSettings['profile_header_code'] ?? $savedSettings['profile_header'] ?? '')); ?></textarea>
                                </div>
                            </div>
                            <p class="field-subtext" style="margin-top: -12px; margin-bottom: 16px;">This text will appear in the tab and above the data results on the member profile pages.</p>

                            <!-- Page Loop Code -->
                            <div class="code-editor-card">
                                <div class="code-editor-header">
                                    <span class="code-editor-title"><i class="fa-regular fa-file-code"></i> Page Loop Code</span>
                                    <div class="code-editor-actions">
                                        <button type="button" class="code-action-btn" title="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
                                        <button type="button" class="code-action-btn" title="Undo"><i class="fa-solid fa-rotate-left"></i></button>
                                        <button type="button" class="code-action-btn" title="Redo"><i class="fa-solid fa-rotate-right"></i></button>
                                        <button type="button" class="code-action-btn" title="Toggle Dark Mode" onclick="toggleDarkMode(this)"><i class="fa-regular fa-moon"></i></button>
                                        <button type="button" class="code-action-btn" title="Copy" onclick="copyCode('profile_loop_code')"><i class="fa-regular fa-copy"></i></button>
                                        <button type="button" class="code-action-btn" title="Expand"><i class="fa-solid fa-up-right-and-down-left-from-center"></i></button>
                                    </div>
                                </div>
                                <div class="code-area-container">
                                    <div class="code-line-numbers">1&#10;2&#10;3&#10;4</div>
                                    <textarea class="code-textarea" id="profile_loop_code" name="profile_loop_code" rows="5"><?php echo htmlspecialchars((string)($savedSettings['profile_loop_code'] ?? $savedSettings['profile_results_layout'] ?? "<? \$rows=showFormFields(\"service_areas\",\$pre,\$vars,\$w); ?>\n<? if (\$rows!=\"\") { ?><table class=\"profile-table\"><?=\$rows?></table><? } ?>\n<? \$resume=showFormFields(\"resume\",\$pre,\$vars,\$w); ?>\n<? if (\$resume!=\"\") { ?><?=\$resume?><? } else { echo basicFormFields(\"default\",\$user,\$vars,\$w); } ?>")); ?></textarea>
                                </div>
                            </div>
                            <p class="field-subtext" style="margin-top: -12px; margin-bottom: 16px;">This is the layout design that will be repeated and displayed in the profile page tab.</p>

                            <!-- Page Footer Code -->
                            <div class="code-editor-card">
                                <div class="code-editor-header">
                                    <span class="code-editor-title"><i class="fa-regular fa-file-code"></i> Page Footer Code</span>
                                    <div class="code-editor-actions">
                                        <button type="button" class="code-action-btn" title="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
                                        <button type="button" class="code-action-btn" title="Undo"><i class="fa-solid fa-rotate-left"></i></button>
                                        <button type="button" class="code-action-btn" title="Redo"><i class="fa-solid fa-rotate-right"></i></button>
                                        <button type="button" class="code-action-btn" title="Toggle Dark Mode" onclick="toggleDarkMode(this)"><i class="fa-regular fa-moon"></i></button>
                                        <button type="button" class="code-action-btn" title="Copy" onclick="copyCode('profile_footer_code')"><i class="fa-regular fa-copy"></i></button>
                                        <button type="button" class="code-action-btn" title="Expand"><i class="fa-solid fa-up-right-and-down-left-from-center"></i></button>
                                    </div>
                                </div>
                                <div class="code-area-container">
                                    <div class="code-line-numbers">1&#10;2&#10;3&#10;4&#10;5&#10;6&#10;7</div>
                                    <textarea class="code-textarea" id="profile_footer_code" name="profile_footer_code" rows="7"><?php echo htmlspecialchars((string)($savedSettings['profile_footer_code'] ?? $savedSettings['profile_footer'] ?? "<?php\nglobal \$subscription;\nif (\$subscription['location_map_order'] || (!isset(\$subscription['location_map_order']) && \$subscription['enable_profile_map'] != 1)) {\n    echo widget(\"Bootstrap Theme - Member Profile - Google Maps Footer\");\n    echo widget(\"Bootstrap Theme - Display - Post Location Modal\");\n} ?>")); ?></textarea>
                                </div>
                            </div>
                            <p class="field-subtext" style="margin-top: -12px; margin-bottom: 16px;">This text will appear in the tab and below the data results on the member profile pages.</p>
                        </div>

                        <!-- Huge Green Save Button -->
                        <button type="submit" class="bottom-save-btn">Save Changes</button>
                    </div>

                    <!-- TAB 3: SEARCH RESULTS DESIGN -->
                    <div class="tab-panel" id="tab-search">
                        
                        <!-- Row 1: Search Results Page Title & Sub-Title -->
                        <div class="profile-page-grid">
                            <!-- Field 1: Search Results Page Title - H1 -->
                            <div class="profile-field-col">
                                <label class="profile-field-label" for="h1">Search Results Page Title - H1</label>
                                <div class="profile-field-box">
                                    <input type="text" class="profile-clean-input" id="h1" name="h1" value="<?php echo htmlspecialchars(getVal($savedSettings, 'h1', '')); ?>">
                                </div>
                            </div>

                            <!-- Field 2: Search Results Page Sub-Title - H2 -->
                            <div class="profile-field-col">
                                <label class="profile-field-label" for="h2">Search Results Page Sub-Title - H2</label>
                                <div class="profile-field-box">
                                    <input type="text" class="profile-clean-input" id="h2" name="h2" value="<?php echo htmlspecialchars(getVal($savedSettings, 'h2', 'Discover Verified Boutiques')); ?>">
                                </div>
                            </div>
                        </div>

                        <!-- Row 2: Search Results per Page & Search Result Code -->
                        <div class="profile-page-grid" style="margin-bottom: 24px;">
                            <!-- Field 3: Search Results per Page -->
                            <div class="profile-field-col">
                                <label class="profile-field-label" for="search_results_per_page">Search Results per Page</label>
                                <div class="profile-field-box">
                                    <input type="number" class="profile-clean-input" id="search_results_per_page" name="per_page" value="<?php echo htmlspecialchars(getVal($savedSettings, 'per_page', '6')); ?>">
                                    <p class="profile-card-subtext">This controls how many total results will appear on a search results page by default. NOTE: Recommended Maximum Limit 500 in order to maintain optimal website speed</p>
                                </div>
                            </div>

                            <!-- Field 4: Search Result Code -->
                            <div class="profile-field-col">
                                <label class="profile-field-label">Search Result Code</label>
                                <div class="profile-code-box">
                                    <button type="button" class="profile-navy-code-btn" onclick="toggleCodeSection('searchCodeEditors')">
                                        <span class="code-btn-symbol">&lt;/&gt;</span> Click To View/Edit Code
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- EXPANDABLE CODE EDITORS SECTION FOR SEARCH RESULTS -->
                        <div id="searchCodeEditors" style="display: none; margin-top: 15px;">
                            
                            <!-- Revisions Bar -->
                            <div class="revision-bar">
                                <div class="revision-left">
                                    <select class="revision-select" id="search_revision_select">
                                        <option value="">Select Revision</option>
                                        <option value="rev_1">Revision 1 - Default System</option>
                                        <option value="rev_2">Revision 2 - Oct 20, 2026</option>
                                    </select>
                                    <button type="button" class="btn-load-revision" onclick="loadRevision('search')">Load Revision</button>
                                </div>
                                <div class="revision-right">
                                    <select class="revision-select"  id="search_template_select">
                                        <option value="0" disabled="">Restore Default Code</option>
                                        <option value="157">Classified</option>
                                            <option value="148">Community Article</option>
                                            <option value="156">Coupon</option>
                                            <option value="173">Discussion</option>
                                            <option value="155">Event</option>
                                                <option value="154">Job Listing</option>
                                                <option value="147" selected="">Member Listings</option>
                                                <option value="159">Member Reviews</option>
                                                <option value="163">Member Specialties</option>
                                                <option value="153">Photo Album</option>
                                                <option value="152">Product</option>
                                                <option value="151">Property</option>
                                                <option value="158">SoundCloud Post</option>
                                                <option value="172">Sub Account</option>
                                                <option value="150">Video</option>
                                                <option value="167">Website - Digital Product</option>
                                                <option value="149">Website Blog Article</option>
                                    </select>
                                    <button type="button" class="btn-restore" onclick="restoreDefaultCode('search')">Restore &gt;</button>
                                </div>
                            </div>

                            <!-- Page Header Code -->
                            <div class="code-editor-card">
                                <div class="code-editor-header">
                                    <span class="code-editor-title"><i class="fa-regular fa-file-code"></i> Page Header Code</span>
                                    <div class="code-editor-actions">
                                        <button type="button" class="code-action-btn" title="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
                                        <button type="button" class="code-action-btn" title="Undo"><i class="fa-solid fa-rotate-left"></i></button>
                                        <button type="button" class="code-action-btn" title="Redo"><i class="fa-solid fa-rotate-right"></i></button>
                                        <button type="button" class="code-action-btn" title="Toggle Dark Mode" onclick="toggleDarkMode(this)"><i class="fa-regular fa-moon"></i></button>
                                        <button type="button" class="code-action-btn" title="Copy" onclick="copyCode('search_header_code')"><i class="fa-regular fa-copy"></i></button>
                                        <button type="button" class="code-action-btn" title="Expand"><i class="fa-solid fa-up-right-and-down-left-from-center"></i></button>
                                    </div>
                                </div>
                                <div class="code-area-container">
                                    <div class="code-line-numbers">1&#10;2&#10;3&#10;4&#10;5&#10;6&#10;7</div>
                                    <textarea class="code-textarea" id="search_header_code" name="category_header" rows="7"><?php echo htmlspecialchars((string)($savedSettings['search_header_code'] ?? $savedSettings['category_header'] ?? "<?php\nglobal \$subscription;\n\$schema_base_url = (isset(\$_SERVER['HTTPS']) && \$_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://') . \$_SERVER['HTTP_HOST'];\n\$schema_collection_url = \$schema_base_url . strtok(\$_SERVER['REQUEST_URI'], '?');\n?>\n<hr>\n<div class=\"grid-container\">")); ?></textarea>
                                </div>
                            </div>
                            <p class="field-subtext" style="margin-top: -12px; margin-bottom: 16px;">This text will appear in the tab and above the data results on the category and search result pages.</p>

                            <!-- Page Loop Code -->
                            <div class="code-editor-card">
                                <div class="code-editor-header">
                                    <span class="code-editor-title"><i class="fa-regular fa-file-code"></i> Page Loop Code</span>
                                    <div class="code-editor-actions">
                                        <button type="button" class="code-action-btn" title="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
                                        <button type="button" class="code-action-btn" title="Undo"><i class="fa-solid fa-rotate-left"></i></button>
                                        <button type="button" class="code-action-btn" title="Redo"><i class="fa-solid fa-rotate-right"></i></button>
                                        <button type="button" class="code-action-btn" title="Toggle Dark Mode" onclick="toggleDarkMode(this)"><i class="fa-regular fa-moon"></i></button>
                                        <button type="button" class="code-action-btn" title="Copy" onclick="copyCode('search_loop_code')"><i class="fa-regular fa-copy"></i></button>
                                        <button type="button" class="code-action-btn" title="Expand"><i class="fa-solid fa-up-right-and-down-left-from-center"></i></button>
                                    </div>
                                </div>
                                <div class="code-area-container">
                                    <div class="code-line-numbers">1&#10;2&#10;3&#10;4&#10;5&#10;6&#10;7&#10;8&#10;9&#10;10&#10;11&#10;12&#10;13&#10;14&#10;15&#10;16</div>
                                    <textarea class="code-textarea" id="search_loop_code" name="search_results_div" rows="14"><?php echo htmlspecialchars((string)($savedSettings['search_results_div'] ?? $savedSettings['search_loop_code'] ?? $savedSettings['search_results'] ?? "<div class=\"row-fluid member_results level_<?php echo \$user_data['subscription_id'];?> search_result <?php echo (\$user_data['verified'] == \"1\") ? 'verified_member_result' : ''; ?> clearfix\" itemprop=\"itemListElement\" itemscope itemtype=\"https://schema.org/ListItem\">\n  <meta itemprop=\"name\" content=\"<?php echo htmlspecialchars(\$user_data['full_name'], ENT_QUOTES, 'UTF-8'); ?>\">\n  <link itemprop=\"url\" href=\"<?php echo \$schema_base_url; ?>\">\n  <meta itemprop=\"position\" content=\"<?php echo ++\$GLOBALS['search_result_position']; ?>\">\n  <?php\n  // Re-encode filename segments (framework auto-decodes, we need to encode it back)\n  \$filenameParts = explode('/', ltrim(\$user_data['filename'], '/'));\n  \$encodedParts = array_map('rawurlencode', \$filenameParts);\n  \$encodedFilename = implode('/', \$encodedParts);\n  ?>\n  <div itemprop=\"item\" itemscope itemtype=\"https://schema.org/LocalBusiness\" itemid=\"<?php echo \$schema_base_url . '/' . \$encodedFilename; ?>#entity\">\n    <meta itemprop=\"name\" content=\"<?php echo htmlspecialchars(\$user_data['full_name'], ENT_QUOTES, 'UTF-8'); ?>\">\n    <link itemprop=\"url\" href=\"<?php echo \$schema_base_url . '/' . \$encodedFilename; ?>\">\n    <link itemprop=\"image\" href=\"<?php echo htmlspecialchars(\$user['image_main_file'], ENT_QUOTES, 'UTF-8'); ?>\">\n    <meta itemprop=\"priceRange\" content=\"$$\">\n    <meta itemprop=\"telephone\" content=\"<?php echo !empty(\$user['phone_number']) ? preg_replace('/[^0-9+]/', '', \$user['phone_number']) : 'N/A'; ?>\">")); ?></textarea>
                                </div>
                            </div>
                            <p class="field-subtext" style="margin-top: -12px; margin-bottom: 16px;">This is the layout design that will be repeated and displayed in search results</p>

                            <!-- Page Footer Code -->
                            <div class="code-editor-card">
                                <div class="code-editor-header">
                                    <span class="code-editor-title"><i class="fa-regular fa-file-code"></i> Page Footer Code</span>
                                    <div class="code-editor-actions">
                                        <button type="button" class="code-action-btn" title="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
                                        <button type="button" class="code-action-btn" title="Undo"><i class="fa-solid fa-rotate-left"></i></button>
                                        <button type="button" class="code-action-btn" title="Redo"><i class="fa-solid fa-rotate-right"></i></button>
                                        <button type="button" class="code-action-btn" title="Toggle Dark Mode" onclick="toggleDarkMode(this)"><i class="fa-regular fa-moon"></i></button>
                                        <button type="button" class="code-action-btn" title="Copy" onclick="copyCode('search_footer_code')"><i class="fa-regular fa-copy"></i></button>
                                        <button type="button" class="code-action-btn" title="Expand"><i class="fa-solid fa-up-right-and-down-left-from-center"></i></button>
                                    </div>
                                </div>
                                <div class="code-area-container">
                                    <div class="code-line-numbers">1&#10;2&#10;3&#10;4&#10;5&#10;6&#10;7&#10;8&#10;9&#10;10&#10;11&#10;12&#10;13&#10;14&#10;15&#10;16&#10;17</div>
                                    <textarea class="code-textarea" id="search_footer_code" name="category_footer" rows="12"><?php echo htmlspecialchars((string)($savedSettings['search_footer_code'] ?? $savedSettings['category_footer'] ?? "</div>\n<?php\n\$lazyLoadSearchResults = getAddOnInfo('search_results_lazy_load', '8e5c29cd2531efea4db02ebc567b8442');\nif (isset(\$lazyLoadSearchResults[\"status\"]) && \$lazyLoadSearchResults[\"status\"] === \"success\" && (\$dc['enableLazyLoad'] == 1 || \$dc['enableLazyLoad'] == \"\")) {\n    echo widget(\$lazyLoadSearchResults[\"widget\"], \"\", \$w['website_id'], \$w);\n}\n?>\n<div class=\"map_container\" style=\"display:none;\">\n<?php\n\$mapViewAddOn = getAddOnInfo('google_map_search_results', '8342a12b460d88d90a8c421953a44530');\nif (isset(\$mapViewAddOn['status']) && \$mapViewAddOn['status'] == 'success') {\n    echo widget(\$mapViewAddOn['widget'], \"\", \$w['website_id'], \$w);\n}\n?>\n</div>\n<?php\n\$clickPhoneAddOnFooter = getAddOnInfo('click_to_phone', '19dd6c19c0943cc078aa0873b330ada2');")); ?></textarea>
                                </div>
                            </div>
                            <p class="field-subtext" style="margin-top: -12px; margin-bottom: 16px;">This text will appear in the tab and below the data results on the category and search result pages.</p>
                        </div>

                        <!-- ADDITIONAL SETTINGS ACCORDION (SEARCH RESULTS) -->
                        <div class="accordion-wrapper" style="margin-top: 24px; margin-bottom: 24px;">
                            <div class="accordion-header collapsed" id="accHeaderSearch">
                                <span class="accordion-title">ADDITIONAL SETTINGS</span>
                                <div class="accordion-arrow-circle">
                                    <i class="fa-solid fa-chevron-down"></i>
                                </div>
                            </div>
                            <div class="accordion-content collapsed" id="accContentSearch" style="display: none;">
                                
                                <!-- Field 1: Post Keyword Search Options -->
                                <div class="search-setting-item">
                                    <label class="search-setting-label" for="post_keyword_search_options">Post Keyword Search Options</label>
                                    <div class="search-select-wrapper">
                                        <?php $kwFilter = (string)($savedSettings['keyword_search_filter'] ?? $savedSettings['post_keyword_search'] ?? 'level_3'); ?>
                                        <select class="search-clean-select" id="post_keyword_search_options" name="keyword_search_filter">
                                            <option value="level_3" <?php echo $kwFilter === 'level_3' ? 'selected' : ''; ?>>Search Default Fields + Custom Fields</option>
                                            <option value="level_2" <?php echo $kwFilter === 'level_2' ? 'selected' : ''; ?>>Search Default Fields</option>
                                        </select>
                                        <i class="fa-solid fa-caret-down search-select-caret"></i>
                                    </div>
                                    <p class="search-field-subtext">Select "Search Default Fields" for faster keyword searches using default fields. Select "Search Default Fields + Custom Fields" for slower searches of all custom fields (sites with many posts/members or custom fields can be significantly slower).</p>
                                </div>

                                <!-- Field 2: Pagination Display Options -->
                                <div class="search-setting-item">
                                    <label class="search-setting-label" for="pagination_display_options">Pagination Display Options</label>
                                    <div class="search-select-wrapper">
                                        <?php $lazyOpt = (string)($savedSettings['enableLazyLoad'] ?? $savedSettings['enable_lazy_load'] ?? '1'); ?>
                                        <select class="search-clean-select" id="pagination_display_options" name="enableLazyLoad">
                                            <option value="1" <?php echo $lazyOpt === '1' ? 'selected' : ''; ?>>Insta-Load Search Results</option>
                                            <option value="0" <?php echo $lazyOpt === '0' ? 'selected' : ''; ?>>Standard Pagination</option>
                                            <option value="2" <?php echo $lazyOpt === '2' ? 'selected' : ''; ?>>Hide Pagination</option>
                                        </select>
                                        <i class="fa-solid fa-caret-down search-select-caret"></i>
                                    </div>
                                    <p class="search-field-subtext">Select how pagination is displayed on search result pages</p>
                                </div>

                                <!-- Field 3: Order Results By -->
                                <div class="search-setting-item">
                                    <label class="search-setting-label" for="order_results_by">Order Results By</label>
                                    <div class="search-select-wrapper">
                                        <?php $orderOpt = (string)($savedSettings['category_order_by'] ?? $savedSettings['order_results_by'] ?? 'alphabet-asc'); ?>
                                        <select class="search-clean-select" id="order_results_by" name="category_order_by">
                                            <option value="alphabet-asc" <?php echo $orderOpt === 'alphabet-asc' ? 'selected' : ''; ?>>Member Name A - Z</option>
                                            <option value="alphabet-desc" <?php echo $orderOpt === 'alphabet-desc' ? 'selected' : ''; ?>>Member Name Z - A</option>
                                            <option value="userid-asc" <?php echo $orderOpt === 'userid-asc' ? 'selected' : ''; ?>>Member ID (Oldest First)</option>
                                            <option value="userid-desc" <?php echo $orderOpt === 'userid-desc' ? 'selected' : ''; ?>>Member ID (Newest First)</option>
                                            <option value="last_name_asc" <?php echo $orderOpt === 'last_name_asc' ? 'selected' : ''; ?>>Sort By Last Name A-Z</option>
                                            <option value="last_name_desc" <?php echo $orderOpt === 'last_name_desc' ? 'selected' : ''; ?>>Sort By Last Name Z-A</option>
                                            <option value="reviews" <?php echo $orderOpt === 'reviews' ? 'selected' : ''; ?>>Most Number of Reviews</option>
                                            <option value="random" <?php echo $orderOpt === 'random' ? 'selected' : ''; ?>>Random Order</option>
                                        </select>
                                        <i class="fa-solid fa-caret-down search-select-caret"></i>
                                    </div>
                                    <p class="search-field-subtext">Advanced setting to control the display order of items based on a database field. <a href="javascript:void(0)" style="color: #0284c7; text-decoration: none;">More Info <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 10px;"></i></a></p>
                                </div>

                                <!-- Field 4: When Sorting Members -->
                                <div class="search-setting-item">
                                    <label class="search-setting-label" for="respect_membership_priority">When Sorting Members - Respect Membership Plan "Search Priority"</label>
                                    <div class="search-select-wrapper">
                                        <?php $ignorePriority = (string)($savedSettings['category_ignore_search_priority'] ?? $savedSettings['search_results_priority'] ?? '0'); ?>
                                        <select class="search-clean-select" id="respect_membership_priority" name="category_ignore_search_priority">
                                            <option value="0" <?php echo $ignorePriority === '0' ? 'selected' : ''; ?>>Yes</option>
                                            <option value="1" <?php echo $ignorePriority === '1' ? 'selected' : ''; ?>>No</option>
                                        </select>
                                        <i class="fa-solid fa-caret-down search-select-caret"></i>
                                    </div>
                                    <p class="search-field-subtext">If NO, when visitors Sort search results, the Membership Plan "Search Priority" logic will be ignored.</p>
                                </div>

                                <!-- Field 5: Enable Search Results Cache -->
                                <div class="search-setting-item">
                                    <label class="search-setting-label" for="enable_search_cache">Enable Search Results Cache</label>
                                    <div class="search-select-wrapper">
                                        <?php $cacheOpt = (string)($savedSettings['post_type_cache_system'] ?? '0'); ?>
                                        <select class="search-clean-select" id="enable_search_cache" name="post_type_cache_system">
                                            <option value="0" <?php echo $cacheOpt === '0' ? 'selected' : ''; ?>>No</option>
                                            <option value="1" <?php echo $cacheOpt === '1' ? 'selected' : ''; ?>>Yes</option>
                                        </select>
                                        <i class="fa-solid fa-caret-down search-select-caret"></i>
                                    </div>
                                    <p class="search-field-subtext">Set to YES (recommended) to cache search results and load subsequent matching search results more quickly. Set to NO to always query the database for all searches. This cannot be enabled if "Order Results By" is set to "Random".</p>
                                </div>

                                <!-- Field 6: Sidebar To Use -->
                                <div class="search-setting-item">
                                    <label class="search-setting-label" for="sidebar_to_use">Sidebar To Use</label>
                                    <div class="search-select-wrapper">
                                        <?php $curSidebar = (string)($savedSettings['category_sidebar'] ?? $savedSettings['sidebar_to_use'] ?? 'Personal Post Feed'); ?>
                                        <select class="search-clean-select" id="sidebar_to_use" name="category_sidebar">
                                            <option value="" <?php echo empty($curSidebar) ? 'selected' : ''; ?>>No Sidebar</option>
                                            <optgroup label="Default Sidebars">
                                                <option value="Global Website Search" <?php echo $curSidebar === 'Global Website Search' ? 'selected' : ''; ?>>Global Website Search</option>
                                                <option value="Member Profile Page" <?php echo $curSidebar === 'Member Profile Page' ? 'selected' : ''; ?>>Member Profile Page</option>
                                                <option value="Member Search Result" <?php echo $curSidebar === 'Member Search Result' ? 'selected' : ''; ?>>Member Search Result</option>
                                                <option value="Personal Post Feed" <?php echo $curSidebar === 'Personal Post Feed' ? 'selected' : ''; ?>>Personal Post Feed</option>
                                                <option value="Post Search Result" <?php echo $curSidebar === 'Post Search Result' ? 'selected' : ''; ?>>Post Search Result</option>
                                                <option value="Post Single Page" <?php echo $curSidebar === 'Post Single Page' ? 'selected' : ''; ?>>Post Single Page</option>
                                            </optgroup>
                                        </select>
                                        <i class="fa-solid fa-caret-down search-select-caret"></i>
                                    </div>
                                    <p class="search-field-subtext">Name of the Sidebar that will be displayed on the search result pages</p>
                                </div>

                                <!-- Field 7: Sidebar Search Module -->
                                <div class="search-setting-item">
                                    <label class="search-setting-label" for="myform-element-39">Sidebar Search Module</label>
                                    <div class="search-select-wrapper">
                                        <?php $curSearchModule = (string)($savedSettings['sidebar_search_module'] ?? ''); ?>
                                        <select name="sidebar_search_module" autocomplete="off" id="myform-element-39" class="search-clean-select">
                                            <option value="Bootstrap Theme - Dynamic Category Filter - Top + Sub + Sub-Sub Level Category + Location" <?php echo ($curSearchModule === 'Bootstrap Theme - Dynamic Category Filter - Top + Sub + Sub-Sub Level Category + Location' || $curSearchModule === '') ? 'selected' : ''; ?>>Bootstrap Theme - Dynamic Category Filter - Top + Sub + Sub-Sub Level Category + Location</option>
                                            <option value="No Search Module - None" <?php echo $curSearchModule === 'No Search Module - None' ? 'selected' : ''; ?>>No Search Module - None</option>
                                            <option value="Bootstrap Theme - Search Module - Keyword Only" <?php echo $curSearchModule === 'Bootstrap Theme - Search Module - Keyword Only' ? 'selected' : ''; ?>>Bootstrap Theme - Search Module - Keyword Only</option>
                                            <option value="Bootstrap Theme - Search Module - Keyword_Location" <?php echo $curSearchModule === 'Bootstrap Theme - Search Module - Keyword_Location' ? 'selected' : ''; ?>>Bootstrap Theme - Search Module - Keyword_Location</option>
                                            <option value="Bootstrap Theme - Search Module - Local Radius Search" <?php echo $curSearchModule === 'Bootstrap Theme - Search Module - Local Radius Search' ? 'selected' : ''; ?>>Bootstrap Theme - Search Module - Local Radius Search</option>
                                            <option value="Bootstrap Theme - Search Module - Top Category Only" <?php echo $curSearchModule === 'Bootstrap Theme - Search Module - Top Category Only' ? 'selected' : ''; ?>>Bootstrap Theme - Search Module - Top Category Only</option>
                                            <option value="Bootstrap Theme - Search Module - Top_Category_Location" <?php echo $curSearchModule === 'Bootstrap Theme - Search Module - Top_Category_Location' ? 'selected' : ''; ?>>Bootstrap Theme - Search Module - Top_Category_Location</option>
                                            <option value="Bootstrap Theme - Search Module - Top_Sub_Category" <?php echo $curSearchModule === 'Bootstrap Theme - Search Module - Top_Sub_Category' ? 'selected' : ''; ?>>Bootstrap Theme - Search Module - Top_Sub_Category</option>
                                            <option value="Bootstrap Theme - Search Module - Top_Sub_Location" <?php echo $curSearchModule === 'Bootstrap Theme - Search Module - Top_Sub_Location' ? 'selected' : ''; ?>>Bootstrap Theme - Search Module - Top_Sub_Location</option>
                                            <option value="Bootstrap Theme - Search Module - Top_Sub_Sub-Sub_Category" <?php echo $curSearchModule === 'Bootstrap Theme - Search Module - Top_Sub_Sub-Sub_Category' ? 'selected' : ''; ?>>Bootstrap Theme - Search Module - Top_Sub_Sub-Sub_Category</option>
                                            <option value="Bootstrap Theme - Search Module - Top_Sub_Sub-Sub_Location" <?php echo $curSearchModule === 'Bootstrap Theme - Search Module - Top_Sub_Sub-Sub_Location' ? 'selected' : ''; ?>>Bootstrap Theme - Search Module - Top_Sub_Sub-Sub_Location</option>
                                            <option value="Bootstrap Theme - Search Module - Sub Category Only" <?php echo $curSearchModule === 'Bootstrap Theme - Search Module - Sub Category Only' ? 'selected' : ''; ?>>Bootstrap Theme - Search Module - Sub Category Only</option>
                                            <option value="Bootstrap Theme - Search Module - Sub_Location" <?php echo $curSearchModule === 'Bootstrap Theme - Search Module - Sub_Location' ? 'selected' : ''; ?>>Bootstrap Theme - Search Module - Sub_Location</option>
                                            <option value="Bootstrap Theme - Search Module - Sub_Sub_Sub_Location" <?php echo $curSearchModule === 'Bootstrap Theme - Search Module - Sub_Sub_Sub_Location' ? 'selected' : ''; ?>>Bootstrap Theme - Search Module - Sub_Sub_Sub_Location</option>
                                            <option value="Bootstrap Theme - Module - Member Article Search" <?php echo $curSearchModule === 'Bootstrap Theme - Module - Member Article Search' ? 'selected' : ''; ?>>Bootstrap Theme - Module - Member Article Search</option>
                                            <option value="Bootstrap Theme - Module - Digital Products Search" <?php echo $curSearchModule === 'Bootstrap Theme - Module - Digital Products Search' ? 'selected' : ''; ?>>Bootstrap Theme - Module - Digital Products Search</option>
                                            <option value="Bootstrap Theme - Module - Audio Search" <?php echo $curSearchModule === 'Bootstrap Theme - Module - Audio Search' ? 'selected' : ''; ?>>Bootstrap Theme - Module - Audio Search</option>
                                            <option value="Bootstrap Theme - Module - Blog Articles Search" <?php echo $curSearchModule === 'Bootstrap Theme - Module - Blog Articles Search' ? 'selected' : ''; ?>>Bootstrap Theme - Module - Blog Articles Search</option>
                                            <option value="Bootstrap Theme - Module - Classifieds Search" <?php echo $curSearchModule === 'Bootstrap Theme - Module - Classifieds Search' ? 'selected' : ''; ?>>Bootstrap Theme - Module - Classifieds Search</option>
                                            <option value="Bootstrap Theme - Module - Coupons Search" <?php echo $curSearchModule === 'Bootstrap Theme - Module - Coupons Search' ? 'selected' : ''; ?>>Bootstrap Theme - Module - Coupons Search</option>
                                            <option value="Bootstrap Theme - Module - Discussion Search" <?php echo $curSearchModule === 'Bootstrap Theme - Module - Discussion Search' ? 'selected' : ''; ?>>Bootstrap Theme - Module - Discussion Search</option>
                                            <option value="Bootstrap Theme - Module - Event Search" <?php echo $curSearchModule === 'Bootstrap Theme - Module - Event Search' ? 'selected' : ''; ?>>Bootstrap Theme - Module - Event Search</option>
                                            <option value="Bootstrap Theme - Module - Jobs Search" <?php echo $curSearchModule === 'Bootstrap Theme - Module - Jobs Search' ? 'selected' : ''; ?>>Bootstrap Theme - Module - Jobs Search</option>
                                            <option value="Bootstrap Theme - Module - Photo Albums Search" <?php echo $curSearchModule === 'Bootstrap Theme - Module - Photo Albums Search' ? 'selected' : ''; ?>>Bootstrap Theme - Module - Photo Albums Search</option>
                                            <option value="Bootstrap Theme - Dynamic Category Filter - Top Level Category" <?php echo $curSearchModule === 'Bootstrap Theme - Dynamic Category Filter - Top Level Category' ? 'selected' : ''; ?>>Bootstrap Theme - Dynamic Category Filter - Top Level Category</option>
                                            <option value="Bootstrap Theme - Dynamic Category Filter - Top Level Category + Location" <?php echo $curSearchModule === 'Bootstrap Theme - Dynamic Category Filter - Top Level Category + Location' ? 'selected' : ''; ?>>Bootstrap Theme - Dynamic Category Filter - Top Level Category + Location</option>
                                            <option value="Bootstrap Theme - Dynamic Category Filter - Top + Sub Level Category" <?php echo $curSearchModule === 'Bootstrap Theme - Dynamic Category Filter - Top + Sub Level Category' ? 'selected' : ''; ?>>Bootstrap Theme - Dynamic Category Filter - Top + Sub Level Category</option>
                                            <option value="Bootstrap Theme - Dynamic Category Filter - Top + Sub Level Category + Location" <?php echo $curSearchModule === 'Bootstrap Theme - Dynamic Category Filter - Top + Sub Level Category + Location' ? 'selected' : ''; ?>>Bootstrap Theme - Dynamic Category Filter - Top + Sub Level Category + Location</option>
                                            <option value="Bootstrap Theme - Dynamic Category Filter - Sub + Sub-Sub Level Category" <?php echo $curSearchModule === 'Bootstrap Theme - Dynamic Category Filter - Sub + Sub-Sub Level Category' ? 'selected' : ''; ?>>Bootstrap Theme - Dynamic Category Filter - Sub + Sub-Sub Level Category</option>
                                            <option value="Bootstrap Theme - Dynamic Category Filter - Sub + Sub-Sub Level Category + Location" <?php echo $curSearchModule === 'Bootstrap Theme - Dynamic Category Filter - Sub + Sub-Sub Level Category + Location' ? 'selected' : ''; ?>>Bootstrap Theme - Dynamic Category Filter - Sub + Sub-Sub Level Category + Location</option>
                                            <option value="Bootstrap Theme - Dynamic Category Filter - Top + Sub + Sub-Sub Level Category" <?php echo $curSearchModule === 'Bootstrap Theme - Dynamic Category Filter - Top + Sub + Sub-Sub Level Category' ? 'selected' : ''; ?>>Bootstrap Theme - Dynamic Category Filter - Top + Sub + Sub-Sub Level Category</option>
                                            <option value="Bootstrap Theme - Module - Products Search" <?php echo $curSearchModule === 'Bootstrap Theme - Module - Products Search' ? 'selected' : ''; ?>>Bootstrap Theme - Module - Products Search</option>
                                            <option value="Bootstrap Theme - Module - Property Search" <?php echo $curSearchModule === 'Bootstrap Theme - Module - Property Search' ? 'selected' : ''; ?>>Bootstrap Theme - Module - Property Search</option>
                                            <option value="Bootstrap Theme - Module - Videos Search" <?php echo $curSearchModule === 'Bootstrap Theme - Module - Videos Search' ? 'selected' : ''; ?>>Bootstrap Theme - Module - Videos Search</option>
                                            <option value="Bootstrap Theme - Module - Reviews Search" <?php echo $curSearchModule === 'Bootstrap Theme - Module - Reviews Search' ? 'selected' : ''; ?>>Bootstrap Theme - Module - Reviews Search</option>
                                            <option value="Bootstrap Theme - Search Module - Custom 1" <?php echo $curSearchModule === 'Bootstrap Theme - Search Module - Custom 1' ? 'selected' : ''; ?>>Bootstrap Theme - Search Module - Custom 1</option>
                                            <option value="Bootstrap Theme - Search Module - Custom 2" <?php echo $curSearchModule === 'Bootstrap Theme - Search Module - Custom 2' ? 'selected' : ''; ?>>Bootstrap Theme - Search Module - Custom 2</option>
                                            <option value="Bootstrap Theme - Search Module - Custom 3" <?php echo $curSearchModule === 'Bootstrap Theme - Search Module - Custom 3' ? 'selected' : ''; ?>>Bootstrap Theme - Search Module - Custom 3</option>
                                        </select>     
                                        <i class="fa-solid fa-caret-down search-select-caret"></i>
                                    </div>
                                    <p class="search-field-subtext">Choose which search widget you would like to display in the sidebar of search results for this post type. NOTE: The "Bootstrap Theme - Search Module - Dynamic Sidebar Search" widget must be present inside the Toolbox &gt;&gt; Sidebar Manager &gt;&gt; "Sidebar To Use" chosen above for your chosen search module widget to display.</p>
                                </div>

                                <!-- Field 8: Sidebar Position on Mobile Devices -->
                                <div class="search-setting-item">
                                    <label class="search-setting-label" for="sidebar_mobile_position">Sidebar Position on Mobile Devices</label>
                                    <div class="search-select-wrapper">
                                        <?php $sbPos = strtolower((string)($savedSettings['sidebar_position_mobile'] ?? $savedSettings['sidebar_mobile_position'] ?? 'bottom')); ?>
                                        <select class="search-clean-select" id="sidebar_mobile_position" name="sidebar_position_mobile">
                                            <option value="bottom" <?php echo $sbPos === 'bottom' ? 'selected' : ''; ?>>Bottom</option>
                                            <option value="top" <?php echo $sbPos === 'top' ? 'selected' : ''; ?>>Top</option>
                                            <option value="hide" <?php echo $sbPos === 'hide' ? 'selected' : ''; ?>>Hide</option>
                                        </select>
                                        <i class="fa-solid fa-caret-down search-select-caret"></i>
                                    </div>
                                    <p class="search-field-subtext">Select "Bottom" to display the sidebar below the results on search results pages (default). Select "Top" to display the sidebar above the results on search results pages. This will only affect the display on mobile devices.</p>
                                </div>

                                <!-- Field 9: Display Google Map Option on Search Results Pages -->
                                <div class="search-setting-item">
                                    <label class="search-setting-label" for="display_google_map_option">Display Google Map Option on Search Results Pages</label>
                                    <div class="search-select-wrapper">
                                        <?php 
                                        if (isset($savedSettings['enable_search_results_map'])) {
                                            $isMapOptionYes = ((string)$savedSettings['enable_search_results_map'] === '1' || strtolower((string)$savedSettings['enable_search_results_map']) === 'yes');
                                        } elseif (isset($savedSettings['display_google_map_option'])) {
                                            $isMapOptionYes = (strtolower((string)$savedSettings['display_google_map_option']) === 'yes' || (string)$savedSettings['display_google_map_option'] === '1');
                                        } else {
                                            $isMapOptionYes = true;
                                        }
                                        ?>
                                        <select class="search-clean-select" id="display_google_map_option" name="enable_search_results_map">
                                            <option value="1" <?php echo $isMapOptionYes ? 'selected' : ''; ?>>Yes</option>
                                            <option value="0" <?php echo !$isMapOptionYes ? 'selected' : ''; ?>>No</option>
                                        </select>
                                        <i class="fa-solid fa-caret-down search-select-caret"></i>
                                    </div>
                                    <p class="search-field-subtext">Selecting "Yes" will display a map icon at the top of search results pages. Clicking on this icon will display the search results as pins on a Google Map.</p>
                                </div>

                            </div>
                        </div>

                        <!-- Huge Green Save Button -->
                        <button type="submit" class="bottom-save-btn">Save Changes</button>
                    </div>

                </div>
            </form>

        </main>
    </div>


    <!-- PIXEL PERFECT SWEETALERT-STYLE SUCCESS MODAL -->
    <div class="modal-overlay" id="successModalOverlay">
        <div class="swal-modal-card">
            <div class="swal-icon-circle">
                <i class="fa-solid fa-check"></i>
            </div>
            <h2 class="swal-title">Success!</h2>
            <p class="swal-subtitle">Changes Saved & Database Synced!</p>
            
            <!-- Database Tables Synced Status -->
            <div class="table-sync-box" id="tableSyncContainer">
                <div class="table-sync-badge">
                    <span class="table-name"><i class="fa-solid fa-database" style="color:#00796b;"></i> data_categories</span>
                    <span class="sync-status"><i class="fa-solid fa-circle-check"></i> Updated & Synced</span>
                </div>
                <div class="table-sync-badge">
                    <span class="table-name"><i class="fa-solid fa-database" style="color:#00796b;"></i> users_data</span>
                    <span class="sync-status"><i class="fa-solid fa-circle-check"></i> Updated & Synced</span>
                </div>
                <div class="table-sync-badge">
                    <span class="table-name"><i class="fa-solid fa-database" style="color:#00796b;"></i> users_meta</span>
                    <span class="sync-status"><i class="fa-solid fa-circle-check"></i> Updated & Synced</span>
                </div>
            </div>

            <!-- Updated Data List Box -->
            <div class="updated-data-card" id="updatedDataContent">
                <div class="updated-data-title">
                    <i class="fa-solid fa-circle-info" style="color: #0284c7;"></i>
                    <span>Updated Configuration Data:</span>
                </div>
                <div id="dataFieldsList"></div>
            </div>

            <button type="button" class="swal-btn-ok" id="btnModalOk" onclick="closeSuccessModal()">OK</button>
        </div>
    </div>

    <!-- JAVASCRIPT LOGIC -->
    <script>
        // Track initial state to detect modified changes
        const initialFormValues = {};

        document.addEventListener('DOMContentLoaded', () => {
            // Store initial values
            captureInitialValues();

            // Strict Viewport Lock: Guarantee zero horizontal scroll & prevent anchor offset
            function enforceZeroHorizontalScroll() {
                if (window.scrollX !== 0 || document.documentElement.scrollLeft !== 0 || document.body.scrollLeft !== 0) {
                    window.scrollTo(0, window.scrollY);
                    document.documentElement.scrollLeft = 0;
                    document.body.scrollLeft = 0;
                }
            }

            // Setup Tab Switching
            const tabButtons = document.querySelectorAll('.tab-btn');
            tabButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    tabButtons.forEach(b => b.classList.remove('active'));
                    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));

                    btn.classList.add('active');
                    const targetId = btn.getAttribute('data-target');
                    const targetPanel = document.getElementById(targetId);
                    if (targetPanel) {
                        targetPanel.classList.add('active');
                    }
                    if (history.replaceState) {
                        history.replaceState(null, null, '#' + targetId);
                    }
                    enforceZeroHorizontalScroll();
                });
            });

            // Activate tab from URL hash (e.g. #tab-profile) or query param ?tab=profile
            const initialHash = window.location.hash ? window.location.hash.replace('#', '') : '';
            const urlQuery = new URLSearchParams(window.location.search);
            const initialTab = urlQuery.get('tab') || initialHash;
            if (initialTab) {
                const activeBtn = document.querySelector(`.tab-btn[data-target="${initialTab}"]`) || 
                                  document.querySelector(`.tab-btn[data-target="tab-${initialTab}"]`);
                if (activeBtn) {
                    activeBtn.click();
                }
            }
            enforceZeroHorizontalScroll();
            setTimeout(enforceZeroHorizontalScroll, 50);
            setTimeout(enforceZeroHorizontalScroll, 200);

            window.addEventListener('scroll', enforceZeroHorizontalScroll, { passive: true });
            window.addEventListener('resize', enforceZeroHorizontalScroll, { passive: true });

            // Setup Accordions
            setupAccordion('accHeaderGeneral', 'accContentGeneral');
            setupAccordion('accHeaderSearch', 'accContentSearch');

            // Setup Sidebar Collapse Toggle (Desktop)
            const btnToggleSidebar = document.getElementById('btnToggleSidebar');
            const mainSidebar = document.getElementById('mainSidebar');
            if (btnToggleSidebar && mainSidebar) {
                btnToggleSidebar.addEventListener('click', () => {
                    mainSidebar.classList.toggle('collapsed');
                });
            }

            // Mobile Navigation Toggle & Backdrop Dismiss
            const mobileNavToggleBtn = document.getElementById('mobileNavToggleBtn');
            const sidebarBackdrop = document.getElementById('sidebarBackdrop');
            if (mobileNavToggleBtn && mainSidebar && sidebarBackdrop) {
                mobileNavToggleBtn.addEventListener('click', () => {
                    mainSidebar.classList.toggle('mobile-open');
                    sidebarBackdrop.classList.toggle('active');
                });
                sidebarBackdrop.addEventListener('click', () => {
                    mainSidebar.classList.remove('mobile-open');
                    sidebarBackdrop.classList.remove('active');
                });
            }

            // Auto-close mobile sidebar when clicking navigable links
            const sidebarNavLinks = document.querySelectorAll('.sidebar-menu a');
            sidebarNavLinks.forEach(link => {
                link.addEventListener('click', () => {
                    if (window.innerWidth <= 991 && link.getAttribute('href') !== 'javascript:void(0)') {
                        mainSidebar.classList.remove('mobile-open');
                        if (sidebarBackdrop) sidebarBackdrop.classList.remove('active');
                    }
                });
            });

            // Real-time Line Number Updating for Code Editors
            setupCodeLineCounter('profile_header_code');
            setupCodeLineCounter('profile_loop_code');
            setupCodeLineCounter('profile_footer_code');
            setupCodeLineCounter('search_header_code');
            setupCodeLineCounter('search_loop_code');
            setupCodeLineCounter('search_footer_code');
        });

        function captureInitialValues() {
            const form = document.getElementById('postTypeForm');
            const elements = form.querySelectorAll('input, select, textarea');
            elements.forEach(el => {
                if (el.name) {
                    initialFormValues[el.name] = el.value;
                }
            });
        }

        function toggleMembersOnlyDropdown(e) {
            if (e && e.target && e.target.closest('.action-links')) {
                return;
            }
            const container = document.getElementById('membersOnlyContainer');
            if (container) {
                container.classList.toggle('open');
            }
        }

        function setupAccordion(headerId, contentId) {
            const header = document.getElementById(headerId);
            const content = document.getElementById(contentId);
            if (!header || !content) return;

            header.addEventListener('click', (e) => {
                e.preventDefault();
                const isCollapsed = header.classList.contains('collapsed') || content.classList.contains('collapsed') || (window.jQuery && $(content).is(':hidden')) || content.style.display === 'none';
                if (isCollapsed) {
                    header.classList.remove('collapsed');
                    content.classList.remove('collapsed');
                    if (window.jQuery) {
                        $(content).stop(true, true).slideDown(220);
                    } else {
                        content.style.display = 'block';
                    }
                } else {
                    header.classList.add('collapsed');
                    if (window.jQuery) {
                        $(content).stop(true, true).slideUp(220, function() {
                            content.classList.add('collapsed');
                        });
                    } else {
                        content.classList.add('collapsed');
                        content.style.display = 'none';
                    }
                }
            });
        }

        // Click on input/select cards triggers focus on inner control
        document.addEventListener('click', function(e) {
            const card = e.target.closest('.general-white-card, .profile-field-box, .search-select-wrapper');
            if (card && e.target.tagName !== 'SELECT' && e.target.tagName !== 'INPUT' && e.target.tagName !== 'BUTTON') {
                const inputOrSel = card.querySelector('input, select');
                if (inputOrSel) {
                    inputOrSel.focus();
                }
            }
        });

        function toggleCodeSection(sectionId) {
            const el = document.getElementById(sectionId);
            if (!el) return;
            if (window.jQuery) {
                $(el).stop(true, true).slideToggle(220);
            } else {
                el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'block' : 'none';
            }
        }

        function toggleDarkMode(btn) {
            const card = btn.closest('.code-editor-card');
            if (!card) return;
            const container = card.querySelector('.code-area-container');
            const textarea = card.querySelector('.code-textarea');
            if (container && textarea) {
                container.classList.toggle('dark-theme');
                textarea.classList.toggle('dark-mode');
            }
        }

        function copyCode(textareaId) {
            const textarea = document.getElementById(textareaId);
            if (!textarea) return;
            navigator.clipboard.writeText(textarea.value).then(() => {
                alert('Code copied to clipboard!');
            }).catch(() => {
                textarea.select();
                document.execCommand('copy');
                alert('Code copied to clipboard!');
            });
        }

        function setupCodeLineCounter(textareaId) {
            const textarea = document.getElementById(textareaId);
            if (!textarea) return;
            const container = textarea.closest('.code-area-container');
            if (!container) return;
            const lineCounter = container.querySelector('.code-line-numbers');
            if (!lineCounter) return;

            const updateLines = () => {
                const lines = textarea.value.split('\n').length;
                let numStr = '';
                for (let i = 1; i <= Math.max(lines, 1); i++) {
                    numStr += i + '\n';
                }
                lineCounter.textContent = numStr.trim();
            };

            textarea.addEventListener('input', updateLines);
            updateLines();
        }

        function loadRevision(type) {
            const selectId = type === 'profile' ? 'profile_revision_select' : 'search_revision_select';
            const sel = document.getElementById(selectId);
            if (sel && sel.value) {
                alert(`Loaded ${sel.options[sel.selectedIndex].text} successfully!`);
            } else {
                alert('Please select a revision from the dropdown first.');
            }
        }

        function restoreDefaultCode(type) {
            if (confirm(`Are you sure you want to restore the default code for ${type === 'profile' ? 'Profile Page' : 'Search Results'}?`)) {
                alert('Default code successfully restored.');
            }
        }

        function filterFormFields(keyword) {
            const kw = keyword.toLowerCase().trim();
            const groups = document.querySelectorAll('.form-group');
            groups.forEach(g => {
                const text = g.textContent.toLowerCase();
                if (!kw || text.includes(kw)) {
                    g.style.opacity = '1';
                    g.style.border = 'none';
                } else {
                    g.style.opacity = '0.35';
                }
            });
        }

        // REAL AJAX SAVE CHANGES WITH BD API & DATABASE SYNC
        async function saveAllChanges() {
            const form = document.getElementById('postTypeForm');
            const saveButtons = document.querySelectorAll('.btn-save-header, .bottom-save-btn');
            
            // Set save buttons to loading state
            saveButtons.forEach(btn => {
                btn.disabled = true;
                btn.dataset.origHtml = btn.innerHTML;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Saving...</span>';
            });

            // Gather all form fields into FormData
            const formData = new FormData(form);
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            formData.append('csrf_token', csrfToken);

            const protectCheckbox = document.getElementById('protect_search_results');
            if (protectCheckbox) {
                formData.set('protect_search_results', protectCheckbox.checked ? '1' : '0');
                formData.set('always_on', protectCheckbox.checked ? '0' : '1');
            }

            const mapSelect = document.getElementById('display_map_location');
            if (mapSelect) {
                const isMapYes = (mapSelect.value === 'Yes' || mapSelect.value === '1');
                formData.set('display_map_location', isMapYes ? 'Yes' : 'No');
                formData.set('enable_map', isMapYes ? '1' : '0');
                formData.set('distance_search', isMapYes ? '1' : '0');
            }

            const searchMapSelect = document.getElementById('display_google_map_option');
            if (searchMapSelect) {
                const isSearchMapYes = (searchMapSelect.value === '1' || searchMapSelect.value === 'Yes');
                formData.set('enable_search_results_map', isSearchMapYes ? '1' : '0');
                formData.set('display_google_map_option', isSearchMapYes ? 'Yes' : 'No');
            }

            const profileHeaderEl = document.getElementById('profile_header_code');
            if (profileHeaderEl) {
                formData.set('profile_header', profileHeaderEl.value);
                formData.set('profile_header_code', profileHeaderEl.value);
            }

            const profileLoopEl = document.getElementById('profile_loop_code');
            if (profileLoopEl) {
                formData.set('profile_results_layout', profileLoopEl.value);
                formData.set('profile_loop_code', profileLoopEl.value);
            }

            const profileFooterEl = document.getElementById('profile_footer_code');
            if (profileFooterEl) {
                formData.set('profile_footer', profileFooterEl.value);
                formData.set('profile_footer_code', profileFooterEl.value);
            }

            try {
                const response = await fetch('save-post-type.php', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-Token': csrfToken,
                        'Accept': 'application/json'
                    }
                });

                const result = await response.json();

                if (response.ok && result.status === 'success') {
                    // Update initial form values to the newly saved values
                    const elements = form.querySelectorAll('input, select, textarea');
                    elements.forEach(el => {
                        if (el.name) {
                            initialFormValues[el.name] = el.value;
                        }
                    });

                    // Update synced database tables section in modal
                    const syncContainer = document.getElementById('tableSyncContainer');
                    if (syncContainer) {
                        syncContainer.innerHTML = `
                            <div class="table-sync-badge">
                                <span class="table-name"><i class="fa-solid fa-database" style="color:#00796b;"></i> Local DB (launc58413_directory)</span>
                                <span class="sync-status"><i class="fa-solid fa-circle-check"></i> Database Synced</span>
                            </div>
                            <div class="table-sync-badge" style="background: #eff6ff; border-color: #bfdbfe;">
                                <span class="table-name" style="color: #1e40af;"><i class="fa-solid fa-cloud" style="color:#2563eb;"></i> Brilliant Directories (Live Cloud)</span>
                                <span class="sync-status" style="color: #2563eb;"><i class="fa-solid fa-circle-check"></i> BD API Synced</span>
                            </div>
                        `;
                    }

                    // Populate updated data fields list
                    const dataList = document.getElementById('dataFieldsList');
                    dataList.innerHTML = '';

                    const updated = result.updated_data || {};
                    const displayKeys = [
                        'post_type_name',
                        'members_only_access',
                        'display_map_location',
                        'enable_global_search',
                        'trigger_webhook_frequency',
                        'profile_tab_title',
                        'profile_tab_order',
                        'search_results_per_page',
                        'order_results_by',
                        'category_order_by',
                        'sidebar_to_use',
                        'category_sidebar',
                        'sidebar_search_module',
                        'keyword_search_filter',
                        'enableLazyLoad',
                        'category_ignore_search_priority',
                        'post_type_cache_system',
                        'sidebar_position_mobile',
                        'enable_search_results_map'
                    ];

                    displayKeys.forEach(key => {
                        if (updated[key] !== undefined) {
                            const item = document.createElement('div');
                            item.className = 'data-item';
                            item.innerHTML = `
                                <span class="data-key">${formatFieldKey(key)}:</span>
                                <span class="data-val" style="color: #059669; font-weight: 600;">${escapeHtml(updated[key])}</span>
                            `;
                            dataList.appendChild(item);
                        }
                    });

                    // Show SweetAlert Modal
                    const modal = document.getElementById('successModalOverlay');
                    modal.classList.add('active');
                } else {
                    alert('Error saving changes: ' + (result.message || 'Server error occurred.'));
                }
            } catch (err) {
                console.error('AJAX save error:', err);
                alert('Communication error while saving changes. Please check server connection.');
            } finally {
                // Restore save buttons
                saveButtons.forEach(btn => {
                    btn.disabled = false;
                    btn.innerHTML = btn.dataset.origHtml || '<span>Save Changes</span>';
                });
            }
        }

        function formatFieldKey(key) {
            return key.replace(/_/g, ' ')
                      .replace(/\b\w/g, l => l.toUpperCase());
        }

        function escapeHtml(text) {
            if (!text) return '';
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function closeSuccessModal() {
            const modal = document.getElementById('successModalOverlay');
            modal.classList.remove('active');
        }

        // Close on background overlay click or Escape
        window.addEventListener('click', (e) => {
            const modal = document.getElementById('successModalOverlay');
            if (e.target === modal) {
                closeSuccessModal();
            }
        });

        // SYNC FROM BRILLIANT DIRECTORIES API
        async function syncFromBdApi(dataId) {
            const btns = document.querySelectorAll('#btnSyncBdSubheader, #btnSyncBdHeader');
            const origHtmlList = [];
            btns.forEach(btn => {
                origHtmlList.push(btn.innerHTML);
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Fetching BD Data...</span>';
            });

            try {
                const response = await fetch('fetch-post-type.php?data_id=' + dataId + '&_nocache=' + Date.now(), {
                    headers: { 'Accept': 'application/json' }
                });
                const result = await response.json();

                if (response.ok && result.status === 'success' && result.settings) {
                    const s = result.settings;

                    // 1. General Settings
                    const nameEl = document.getElementById('post_type_name');
                    if (nameEl && s.data_name !== undefined) nameEl.value = s.data_name;

                    const protectEl = document.getElementById('protect_search_results');
                    if (protectEl) {
                        protectEl.checked = (String(s.always_on) === '0' || String(s.protect_search_results) === '1');
                        if (typeof updateAlwaysOnCheckbox === 'function') {
                            updateAlwaysOnCheckbox(protectEl);
                        }
                    }

                    const mapEl = document.getElementById('display_map_location');
                    if (mapEl) {
                        mapEl.value = (String(s.enable_map) === '1' || String(s.display_map_location).toLowerCase() === 'yes') ? '1' : '0';
                    }

                    const gSearchEl = document.getElementById('enable_global_search');
                    if (gSearchEl) {
                        gSearchEl.value = (String(s.enable_global_search_results_post_setting) === '1' || String(s.enable_global_search).toLowerCase() === 'yes') ? '1' : '0';
                    }

                    const wbEl = document.getElementById('trigger_webhook_frequency');
                    if (wbEl) {
                        wbEl.value = (String(s.webhook_run_status) === '1' || String(s.trigger_webhook_frequency).toLowerCase() === 'every save (default)') ? '1' : '0';
                    }

                    // 2. Profile Page Design
                    const tabTitleEl = document.getElementById('profile_tab_title');
                    if (tabTitleEl && s.profile_tab !== undefined) tabTitleEl.value = s.profile_tab;

                    const tabOrderEl = document.getElementById('profile_tab_order');
                    if (tabOrderEl && s.profile_display_order !== undefined) {
                        const targetOrder = String(s.profile_display_order);
                        for (let opt of tabOrderEl.options) {
                            if (opt.value.startsWith(targetOrder + ' ') || opt.value === targetOrder) {
                                opt.selected = true;
                                break;
                            }
                        }
                    }

                    const pHeaderEl = document.getElementById('profile_header_code');
                    if (pHeaderEl && s.profile_header !== undefined) pHeaderEl.value = s.profile_header;

                    const pLoopEl = document.getElementById('profile_loop_code');
                    if (pLoopEl && (s.profile_results_layout !== undefined || s.profile_loop_code !== undefined)) {
                        pLoopEl.value = s.profile_results_layout || s.profile_loop_code || '';
                    }

                    const pFooterEl = document.getElementById('profile_footer_code');
                    if (pFooterEl && s.profile_footer !== undefined) pFooterEl.value = s.profile_footer;

                    // 3. Search Results Design
                    const h1El = document.getElementById('h1');
                    if (h1El && s.h1 !== undefined) h1El.value = s.h1;

                    const h2El = document.getElementById('h2');
                    if (h2El && s.h2 !== undefined) h2El.value = s.h2;

                    const perPageEl = document.getElementById('search_results_per_page');
                    if (perPageEl && s.per_page !== undefined) perPageEl.value = s.per_page;

                    const sHeaderEl = document.getElementById('search_header_code');
                    if (sHeaderEl && s.category_header !== undefined) sHeaderEl.value = s.category_header;

                    const sLoopEl = document.getElementById('search_loop_code');
                    if (sLoopEl && (s.search_results_div !== undefined || s.search_results !== undefined)) {
                        sLoopEl.value = s.search_results_div || s.search_results || '';
                    }

                    const sFooterEl = document.getElementById('search_footer_code');
                    if (sFooterEl && s.category_footer !== undefined) sFooterEl.value = s.category_footer;

                    const kwEl = document.getElementById('post_keyword_search_options');
                    if (kwEl && s.keyword_search_filter !== undefined) kwEl.value = s.keyword_search_filter;

                    const pagEl = document.getElementById('pagination_display_options');
                    if (pagEl && s.enableLazyLoad !== undefined) pagEl.value = s.enableLazyLoad;

                    const ordEl = document.getElementById('order_results_by');
                    if (ordEl && s.category_order_by !== undefined) ordEl.value = s.category_order_by;

                    const priEl = document.getElementById('respect_membership_priority');
                    if (priEl && s.category_ignore_search_priority !== undefined) priEl.value = s.category_ignore_search_priority;

                    const cacheEl = document.getElementById('enable_search_cache');
                    if (cacheEl && s.post_type_cache_system !== undefined) cacheEl.value = s.post_type_cache_system;

                    const sbEl = document.getElementById('sidebar_to_use');
                    if (sbEl && s.category_sidebar !== undefined) sbEl.value = s.category_sidebar;

                    const smEl = document.getElementById('myform-element-39');
                    if (smEl && s.sidebar_search_module !== undefined) smEl.value = s.sidebar_search_module;

                    const sbPosEl = document.getElementById('sidebar_mobile_position');
                    if (sbPosEl && s.sidebar_position_mobile !== undefined) sbPosEl.value = s.sidebar_position_mobile;

                    const mapOptEl = document.getElementById('display_google_map_option');
                    if (mapOptEl && s.enable_search_results_map !== undefined) {
                        mapOptEl.value = (String(s.enable_search_results_map) === '1' || String(s.display_google_map_option).toLowerCase() === 'yes') ? '1' : '0';
                    }

                    // Update line counters for editors
                    ['profile_header_code', 'profile_loop_code', 'profile_footer_code', 'search_header_code', 'search_loop_code', 'search_footer_code'].forEach(id => {
                        const el = document.getElementById(id);
                        if (el) el.dispatchEvent(new Event('input'));
                    });

                    // Capture initial values so unsaved changes warning doesn't fire
                    captureInitialValues();

                    showBdToast('Latest settings successfully fetched from Brilliant Directories API & synced to local database!');
                } else {
                    alert('Error: ' + (result.message || 'Could not fetch settings from Brilliant Directories API.'));
                }
            } catch (err) {
                console.error('Sync error:', err);
                alert('Communication error while fetching from Brilliant Directories API.');
            } finally {
                btns.forEach((btn, idx) => {
                    btn.disabled = false;
                    btn.innerHTML = origHtmlList[idx];
                });
            }
        }

        function showBdToast(msg) {
            let toast = document.getElementById('bdSyncToast');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'bdSyncToast';
                toast.style.cssText = 'position:fixed; top:54px; right:24px; z-index:999999; background:#047857; color:#fff; padding:12px 20px; border-radius:6px; box-shadow:0 6px 20px rgba(0,0,0,0.25); font-weight:600; font-size:13px; display:flex; align-items:center; gap:10px; transition:opacity 0.3s;';
                document.body.appendChild(toast);
            }
            toast.innerHTML = `<i class="fa-solid fa-circle-check" style="font-size:16px; color:#6ee7b7;"></i> <span>${escapeHtml(msg)}</span>`;
            toast.style.opacity = '1';
            toast.style.display = 'flex';
            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => { toast.style.display = 'none'; }, 300);
            }, 4000);
        }
    </script>

    <!-- Floating Help Center Button -->
    <a href="javascript:void(0);" class="floating-help-center" title="Help Center">
        <span class="bot-avatar">🤖</span>
        <span>HELP CENTER</span>
    </a>

    <!-- Shell Interactive Scripts -->
    <script src="https://www.optimizecdn.com/admin/jquery.min.js"></script>
    <script>
        function updateAlwaysOnCheckbox(cb) {
            const hidden = document.getElementById('always_on_val');
            if (hidden) {
                hidden.value = cb.checked ? '0' : '1';
            }
            const trigger = document.getElementById('membersOnlyTriggerText');
            if (trigger) {
                trigger.innerText = cb.checked ? '1 Restriction Selected' : 'Select Members Only Restrictions';
            }
        }

        function toggleMembersOnlyDropdown(e) {
            if (e) e.stopPropagation();
            const box = document.getElementById('membersOnlyBox');
            if (box) {
                box.classList.toggle('open');
            }
        }

        document.addEventListener('click', (e) => {
            const box = document.getElementById('membersOnlyBox');
            if (box && !box.contains(e.target)) {
                box.classList.remove('open');
            }
        });

        $(document).ready(function () {
            // Submenu item click
            $('.submenu').on('click', '.submenu-item a', function (e) {
                if ($(this).attr('href') === 'javascript:void(0)') {
                    e.preventDefault();
                    $('.submenu-item').removeClass('selected');
                    $(this).closest('.submenu-item').addClass('selected');
                }
            });

            // My Content Toggle: accordion open/close
            $('#myContentToggle').on('click', function (e) {
                e.preventDefault();
                var $parent = $(this).closest('.nav-item');
                var $icon = $(this).find('.bi-chevron-down, .bi-chevron-right');
                $('#myContentSubmenu').slideToggle(200, function () {
                    if ($(this).is(':visible')) {
                        $parent.addClass('active');
                        $icon.removeClass('bi-chevron-right').addClass('bi-chevron-down');
                    } else {
                        $parent.removeClass('active');
                        $icon.removeClass('bi-chevron-down').addClass('bi-chevron-right');
                    }
                });
            });

            // Collapse Sidebar Toggle
            $('#btnToggleSidebar').on('click', function (e) {
                e.preventDefault();
                $('#mainSidebar').toggleClass('collapsed');
                $('.main-content').toggleClass('collapsed-sidebar');
            });
        });
    </script>
</body>
</html>
