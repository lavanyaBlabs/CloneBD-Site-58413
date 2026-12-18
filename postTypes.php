<?php
// postTypes.php - Pixel Perfect Replication of Brilliant Directories Post Types View
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/bd_template_helpers.php';

requireAdminSession();

$siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$httpHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$localhostBase = $scheme . '://' . $httpHost . $siteBase;

// Check if edit mode requested
$action = strtolower(trim((string)($_GET['action'] ?? '')));
$methodParam = strtolower(trim((string)($_GET['method'] ?? '')));
$dataId = (int)($_GET['data_id'] ?? $_GET['myid'] ?? 0);

if ($action === 'edit' || $methodParam === 'edit' || (isset($_GET['data_id']) && $dataId > 0 && !isset($_GET['method']))) {
    if ($dataId <= 0) {
        $dataId = BD_POST_TYPE_ID;
    }
    $_GET['data_id'] = (string)$dataId;
    // For Member Listing (data_id = 1), load the original Member Listing UI (Undo Module 6)
    if ($dataId === 1) {
        require_once __DIR__ . '/postTypes_member_listing.php';
        exit;
    }
    // For all other post types, load the Module 6 edit tabs
    require_once __DIR__ . '/postTypes_edit_backup.php';
    exit;
}

// Fetch live data from database
$pdo = getDbConnection();
$postCounts = [];
$dbPostTypes = [];

if ($pdo) {
    try {
        $stmtCounts = $pdo->query("SELECT data_id, COUNT(*) as cnt FROM data_posts GROUP BY data_id");
        $postCounts = $stmtCounts->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (Exception $e) {}

    try {
        $stmt = $pdo->query("SELECT data_id, data_name, data_filename, form_name, data_active FROM data_categories WHERE data_id NOT IN (2, 3, 4) ORDER BY data_id DESC");
        $dbPostTypes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}
}

// Default 15 post types definition matching the 3 screenshots exactly
$postTypesList = [
    [
        'id' => 73,
        'name' => 'Website - Digital Product',
        'permalink' => '/digital-products',
        'form' => 'Feature - Digital Products',
        'badge' => null,
        'badge_type' => null,
        'has_actions' => true,
        'preview_type' => 'digital_product'
    ],
    [
        'id' => 72,
        'name' => 'Sub Account',
        'permalink' => '/additional_locations',
        'form' => 'Sub Accounts',
        'badge' => null,
        'badge_type' => null,
        'has_actions' => true,
        'preview_type' => 'no_preview'
    ],
    [
        'id' => 71,
        'name' => 'Discussion',
        'permalink' => '/discussions',
        'form' => 'Feature - Discussions',
        'badge' => '4 Posts',
        'badge_type' => 'count',
        'has_actions' => true,
        'preview_type' => 'discussion'
    ],
    [
        'id' => 15,
        'name' => 'Community Article',
        'permalink' => '/articles',
        'form' => 'Feature - Member Articles',
        'badge' => '15 Posts',
        'badge_type' => 'count',
        'has_actions' => true,
        'preview_type' => 'article'
    ],
    [
        'id' => 14,
        'name' => 'Website Blog Article',
        'permalink' => '/blog',
        'form' => 'Feature - Blog Articles',
        'badge' => '6 Posts',
        'badge_type' => 'count',
        'has_actions' => true,
        'preview_type' => 'blog'
    ],
    [
        'id' => 13,
        'name' => 'Video',
        'permalink' => '/videos',
        'form' => 'Feature - Videos',
        'badge' => '5 Posts',
        'badge_type' => 'count',
        'has_actions' => true,
        'preview_type' => 'video'
    ],
    [
        'id' => 12,
        'name' => 'Property',
        'permalink' => '/properties',
        'form' => 'Feature - Properties',
        'badge' => null,
        'badge_type' => null,
        'has_actions' => true,
        'preview_type' => 'property'
    ],
    [
        'id' => 11,
        'name' => 'Product',
        'permalink' => '/products',
        'form' => 'Feature - Products',
        'badge' => null,
        'badge_type' => null,
        'has_actions' => true,
        'preview_type' => 'product'
    ],
    [
        'id' => 10,
        'name' => 'Photo Album',
        'permalink' => '/photo-albums',
        'form' => 'Feature - Photos',
        'badge' => '7 Posts',
        'badge_type' => 'count',
        'has_actions' => true,
        'preview_type' => 'photo'
    ],
    [
        'id' => 9,
        'name' => 'Job Listing',
        'permalink' => '/jobs',
        'form' => 'Feature - Jobs',
        'badge' => '5 Posts',
        'badge_type' => 'count',
        'has_actions' => true,
        'preview_type' => 'job'
    ],
    [
        'id' => 8,
        'name' => 'Event',
        'permalink' => '/events',
        'form' => 'Feature - Events',
        'badge' => '6 Posts',
        'badge_type' => 'count',
        'has_actions' => true,
        'preview_type' => 'event'
    ],
    [
        'id' => 7,
        'name' => 'Coupon',
        'permalink' => '/coupons',
        'form' => 'Feature - Coupons',
        'badge' => '12 Posts',
        'badge_type' => 'count',
        'has_actions' => true,
        'preview_type' => 'coupon'
    ],
    [
        'id' => 6,
        'name' => 'Classified',
        'permalink' => '/classifieds',
        'form' => 'Feature - Classifieds',
        'badge' => '6 Posts',
        'badge_type' => 'count',
        'has_actions' => true,
        'preview_type' => 'classified'
    ],
    [
        'id' => 5,
        'name' => 'SoundCloud Post',
        'permalink' => '/audio',
        'form' => 'Feature - Soundcloud',
        'badge' => null,
        'badge_type' => null,
        'has_actions' => true,
        'preview_type' => 'audio'
    ],
    [
        'id' => 1,
        'name' => 'Member Listing',
        'permalink' => '/search_results',
        'form' => 'N/A',
        'badge' => 'Members Only',
        'badge_type' => 'lock',
        'has_actions' => false,
        'preview_type' => 'member'
    ]
];

// Build map of categories from local database
$dbCatMap = [];
if (!empty($dbPostTypes)) {
    foreach ($dbPostTypes as $dc) {
        $dbCatMap[(int)$dc['data_id']] = $dc;
    }
}

// Overlay database and live API changes onto post types list
foreach ($postTypesList as &$pt) {
    $pid = (int)$pt['id'];
    if (isset($dbCatMap[$pid])) {
        if (!empty($dbCatMap[$pid]['data_name'])) {
            $pt['name'] = $dbCatMap[$pid]['data_name'];
        }
        if (!empty($dbCatMap[$pid]['data_filename'])) {
            $pt['permalink'] = '/' . ltrim((string)$dbCatMap[$pid]['data_filename'], '/');
        }
        if (!empty($dbCatMap[$pid]['form_name']) && $pt['form'] !== 'N/A') {
            $pt['form'] = $dbCatMap[$pid]['form_name'];
        }
    }
    if (isset($postCounts[$pid]) && ($pt['badge_type'] === 'count' || $postCounts[$pid] > 0)) {
        $pt['badge'] = $postCounts[$pid] . ' Posts';
        $pt['badge_type'] = 'count';
    }
}
unset($pt);

// Also append any categories from local database / synced from BD API not in default list
$existingIds = array_map(function ($item) { return (int)$item['id']; }, $postTypesList);
foreach ($dbCatMap as $pid => $dbRow) {
    if (!in_array($pid, $existingIds, true)) {
        $pname = !empty($dbRow['data_name']) ? (string)$dbRow['data_name'] : ('Post Type #' . $pid);
        $postTypesList[] = [
            'id'           => $pid,
            'name'         => $pname,
            'permalink'    => !empty($dbRow['data_filename']) ? ('/' . ltrim((string)$dbRow['data_filename'], '/')) : 'N/A',
            'form'         => !empty($dbRow['form_name']) ? (string)$dbRow['form_name'] : 'N/A',
            'badge'        => isset($postCounts[$pid]) ? ($postCounts[$pid] . ' Posts') : null,
            'badge_type'   => isset($postCounts[$pid]) ? 'count' : null,
            'has_actions'  => true,
            'preview_type' => 'custom'
        ];
    }
}

// Time display matching reference
date_default_timezone_set('Asia/Kolkata');
$websiteTimeStr = date('D, M j Y h:i a') . ' UTC+05:30';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0">
    <title>StitchShe Administration Console - Post Types</title>

    <!-- Bootstrap 3 CSS -->
    <link rel="stylesheet" href="https://www.optimizecdn.com/directory/cdn/bootstrap/dist/css/bootstrap.min.css">
    
    <!-- Admin Shell CSS (Color: #1b1c1e, 200px sidebar, search styling) -->
    <link rel="stylesheet" type="text/css" href="shell.css?v=<?php echo time(); ?>">

    <!-- Bootstrap Icons & FontAwesome 4 & 6 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">

    <style>
        /* ==========================================================================
           POST TYPES TABLE VIEW STYLING (PIXEL-PERFECT TO REFERENCE SCREENSHOTS)
           ========================================================================== */
        
        /* ==========================================================================
           SIDEBAR STYLING (EXACT REPLICATION FROM PREVIOUS PAGE postTypes_edit_backup.php)
           ========================================================================== */
        :root {
            --sidebar-bg: #1b1c1e;
            --sidebar-hover: #252628;
            --sidebar-active-bg: #00796b;
            --bg-body: #ffffff;
        }

        html, body.body {
            background-color: var(--sidebar-bg) !important;
            max-width: 100%;
            overflow-x: hidden;
        }

        .sidebar {
            position: fixed;
            top: 42px;
            left: 0;
            bottom: 0;
            width: 175px;
            background-color: var(--sidebar-bg);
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
        .sidebar.collapsed .nav-link .fa-chevron-right,
        .sidebar.collapsed .nav-link .fa-chevron-down,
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
            background: var(--sidebar-hover);
        }

        /* Main Content Container Canvas */
        .body_container {
            margin-top: 42px !important;
            margin-left: 200px !important;
            padding: 14px 24px 40px !important;
            min-height: calc(100vh - 42px) !important;
            background: #ffffff !important;
            border-top-left-radius: 24px !important;
            box-shadow: -2px -2px 10px rgba(0, 0, 0, 0.06) !important;
            transition: margin-left 0.2s ease !important;
        }

        .body_container:not(.menu_open),
        .body_container.collapsed-sidebar {
            margin-left: 55px !important;
        }

        /* Subheader Bar */
        .pt-header-bar {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 14px;
            color: #7b8b98;
            font-size: 11px;
            margin-bottom: 12px;
            line-height: normal;
        }

        .pt-header-bar .build-ver {
            color: #8c9ba5;
        }

        .pt-header-bar .site-time {
            color: #7b8b98;
        }

        /* Info Alert Callout */
        .pt-callout-info {
            display: flex;
            align-items: center;
            gap: 10px;
            background-color: #f4f8fb;
            border: 1px solid #bce8f1;
            border-radius: 4px;
            padding: 10px 16px;
            margin-bottom: 18px;
            color: #31708f;
            font-size: 13px;
            line-height: 1.45;
        }

        .pt-callout-info i {
            font-size: 15px;
            color: #31708f;
            flex-shrink: 0;
        }

        .pt-callout-info strong {
            font-weight: 700;
        }

        /* Table Card Container */
        .pt-table-card {
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            overflow: visible;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            margin-bottom: 40px;
        }

        /* Dark Navy Toolbar (#193144) */
        .pt-table-toolbar {
            background: #193144;
            height: 48px;
            padding: 0 16px;
            border-top-left-radius: 5px;
            border-top-right-radius: 5px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .pt-table-toolbar h2 {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            color: #ffffff;
            display: flex;
            align-items: baseline;
            gap: 6px;
        }

        .pt-table-toolbar h2 .pt-count {
            font-size: 13px;
            font-weight: 400;
            color: #8c9ba5;
        }

        /* BD Sync Button */
        .btn-sync-bd-pt {
            background-color: #0d9364;
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.22);
            border-radius: 4px;
            height: 30px;
            padding: 0 12px;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background-color 0.15s ease, opacity 0.15s ease;
            outline: none;
            text-decoration: none;
        }

        .btn-sync-bd-pt:hover {
            background-color: #0b7c54;
            color: #ffffff;
            text-decoration: none;
        }

        .btn-sync-bd-pt:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }

        .sync-alert-banner {
            padding: 10px 14px;
            border-radius: 4px;
            margin-bottom: 14px;
            font-size: 12px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .sync-alert-banner.is-success {
            background-color: #e6f6ef;
            border: 1px solid #86efac;
            color: #065f46;
        }

        .sync-alert-banner.is-info {
            background-color: #eff6ff;
            border: 1px solid #93c5fd;
            color: #1e40af;
        }

        .sync-alert-banner.is-error {
            background-color: #fef2f2;
            border: 1px solid #fca5a5;
            color: #991b1b;
        }

        .sync-alert-banner .btn-close {
            background: none;
            border: none;
            font-size: 13px;
            cursor: pointer;
            color: inherit;
            opacity: 0.7;
        }
        .sync-alert-banner .btn-close:hover {
            opacity: 1;
        }

        /* Search input */
        .pt-search-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .pt-search-wrapper i {
            position: absolute;
            left: 10px;
            color: #94a3b8;
            font-size: 12px;
            pointer-events: none;
        }

        .pt-search-input {
            width: 220px;
            height: 30px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 0 10px 0 30px;
            font-size: 12px;
            color: #1e293b;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        .pt-search-input:focus {
            border-color: #38bdf8;
            box-shadow: 0 0 0 2px rgba(56, 189, 248, 0.2);
        }

        .pt-search-input::placeholder {
            color: #94a3b8;
        }

        /* Table */
        .pt-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            color: #1e293b;
            margin: 0;
        }

        .pt-table thead th {
            background: #eaedf1;
            color: #334155;
            font-size: 12.5px;
            font-weight: 700;
            padding: 10px 14px;
            border-bottom: 1px solid #cbd5e1;
            border-top: none;
            text-align: left;
            user-select: none;
        }

        .pt-table thead th.col-id {
            width: 55px;
            padding-left: 20px;
        }

        .pt-table thead th.col-actions {
            width: 145px;
        }

        .pt-table thead th.col-preview {
            width: 120px;
        }

        .pt-table thead th.col-name {
            width: 320px;
        }

        .pt-table thead th.col-permalink {
            width: 180px;
        }

        .pt-table thead th.col-form {
            width: 220px;
        }

        .pt-table tbody tr {
            border-bottom: 1px solid #eef2f6;
            transition: background 0.12s ease;
        }

        .pt-table tbody tr:nth-child(even) {
            background: #fbfcfd;
        }

        .pt-table tbody tr:hover {
            background: #f1f5f9;
        }

        .pt-table tbody td {
            padding: 12px 14px;
            vertical-align: middle;
            border: none;
        }

        /* Column Specifics */
        .td-id {
            font-weight: 600;
            color: #475569;
            padding-left: 20px !important;
        }

        /* Actions buttons */
        .td-actions {
            white-space: nowrap;
            position: relative;
        }

        .btn-group-actions {
            display: inline-flex;
            align-items: center;
            position: relative;
        }

        .btn-pt-edit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #193144;
            color: #ffffff !important;
            font-size: 11.5px;
            font-weight: 600;
            height: 26px;
            padding: 0 14px;
            border-radius: 3px;
            text-decoration: none !important;
            border: none;
            cursor: pointer;
            transition: background 0.15s;
        }

        .btn-pt-edit:hover {
            background: #25445c;
            color: #ffffff !important;
        }

        .btn-pt-dropdown {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            color: #334155 !important;
            font-size: 11px;
            font-weight: 500;
            height: 26px;
            padding: 0 8px;
            border-radius: 3px;
            cursor: pointer;
            margin-left: 4px;
            transition: background 0.15s, border-color 0.15s;
        }

        .btn-pt-dropdown:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
        }

        .btn-pt-dropdown .caret {
            margin-left: 2px;
            border-top-color: #334155;
        }

        /* Dropdown Menu */
        .pt-actions-menu {
            position: absolute;
            top: 100%;
            left: 0;
            margin-top: 4px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            min-width: 170px;
            padding: 4px 0;
            z-index: 100;
            display: none;
        }

        .btn-group-actions.open .pt-actions-menu {
            display: block;
        }

        .pt-actions-menu a {
            display: block;
            padding: 7px 14px;
            color: #1e293b;
            font-size: 12.5px;
            text-decoration: none;
            transition: background 0.12s;
        }

        .pt-actions-menu a:hover {
            background: #f1f5f9;
            color: #0284c7;
        }

        /* Preview Thumbnail Box */
        .td-preview {
            width: 120px;
        }

        .pt-thumb-box {
            width: 85px;
            height: 50px;
            border: 1px solid #d1d5db;
            border-radius: 3px;
            overflow: hidden;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
            position: relative;
        }

        .pt-thumb-box.no-preview {
            background: #edf2f7;
            color: #94a3b8;
            font-size: 10px;
            font-weight: 600;
            text-align: center;
            border-style: solid;
        }

        .pt-thumb-box svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        /* Post Type Name & Badges */
        .pt-name-flex {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-right: 18px;
        }

        .pt-name-text {
            font-weight: 600;
            color: #1e293b;
            font-size: 13px;
        }

        /* Count Badge (#193144 Dark Slate Navy) */
        .pt-badge-count {
            background: #193144;
            color: #ffffff;
            font-size: 10.5px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 3px;
            white-space: nowrap;
        }

        /* Members Only Red Badge */
        .pt-badge-members {
            background: #c0392b;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            white-space: nowrap;
        }

        .pt-badge-members i {
            font-size: 10px;
        }

        /* Blue links */
        .pt-link-blue {
            color: #0284c7;
            text-decoration: none;
            font-weight: 500;
            font-size: 12.5px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: color 0.12s;
        }

        .pt-link-blue:hover {
            color: #0369a1;
            text-decoration: underline;
        }

        .pt-link-blue i {
            font-size: 10px;
        }

        .pt-text-na {
            color: #64748b;
            font-size: 12px;
            font-weight: 500;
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

        /* Bottom Scroll Up Button */
        .bottom-scroll-trigger {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            width: 32px;
            height: 32px;
            background: rgba(0, 0, 0, 0.4);
            color: #ffffff;
            border-radius: 50%;
            display: none;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 999;
        }

        /* ==========================================================================
           RESPONSIVE DESIGN (TABLETS, MOBILES, AND SMALL SCREENS)
           ========================================================================== */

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

        /* Table Responsive Wrapper */
        .pt-table-responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin: 0;
        }
        .pt-table-responsive::-webkit-scrollbar {
            height: 6px;
        }
        .pt-table-responsive::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }

        /* Bottom rows dropdown open upwards */
        .pt-table tbody tr:last-child .pt-actions-menu,
        .pt-table tbody tr:nth-last-child(2) .pt-actions-menu {
            top: auto;
            bottom: 100%;
            margin-top: 0;
            margin-bottom: 4px;
        }

        /* 1. Medium Screens / Tablets (max-width: 991px) */
        @media (max-width: 991px) {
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
            }
            .sidebar.mobile-open {
                transform: translateX(0) !important;
                box-shadow: 4px 0 24px rgba(0, 0, 0, 0.45) !important;
            }

            .body_container {
                margin-left: 0 !important;
                border-top-left-radius: 0 !important;
                padding: 14px 16px 40px !important;
            }
            .body_container.collapsed-sidebar {
                margin-left: 0 !important;
            }

            .sidebar-collapse-btn {
                display: none !important;
            }
        }

        /* 2. Mobile Screens (max-width: 768px) */
        @media (max-width: 768px) {
            .top_menu {
                padding: 0 10px !important;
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

            .body_container {
                padding: 12px 10px 40px !important;
            }

            /* Subheader Bar */
            .pt-header-bar {
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 5px !important;
                font-size: 11px !important;
                margin-bottom: 10px !important;
            }
            .pt-header-bar .site-time {
                word-break: break-all;
            }

            /* Info Callout */
            .pt-callout-info {
                padding: 8px 12px !important;
                font-size: 12px !important;
                margin-bottom: 14px !important;
                gap: 8px !important;
            }
            .pt-callout-info i {
                font-size: 14px !important;
            }

            /* Table Card & Toolbar */
            .pt-table-card {
                border-radius: 6px !important;
                margin-bottom: 30px !important;
            }

            .pt-table-toolbar {
                height: auto !important;
                min-height: 44px !important;
                padding: 10px 12px !important;
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 8px !important;
            }
            .pt-table-toolbar h2 {
                font-size: 14px !important;
                display: flex !important;
                justify-content: space-between !important;
                align-items: center !important;
            }
            .pt-search-wrapper {
                width: 100% !important;
            }
            .pt-search-input {
                width: 100% !important;
                height: 34px !important;
                font-size: 12px !important;
            }

            /* Table Responsive */
            .pt-table {
                min-width: 780px !important;
                font-size: 12px !important;
            }
            .pt-table thead th {
                padding: 9px 10px !important;
                font-size: 11.5px !important;
            }
            .pt-table thead th.col-id {
                width: 45px !important;
                padding-left: 10px !important;
            }
            .pt-table thead th.col-actions {
                width: 130px !important;
            }
            .pt-table thead th.col-preview {
                width: 100px !important;
            }
            .pt-table thead th.col-name {
                width: 240px !important;
            }
            .pt-table thead th.col-permalink {
                width: 150px !important;
            }
            .pt-table thead th.col-form {
                width: 180px !important;
            }

            .pt-table tbody td {
                padding: 10px 8px !important;
            }
            .td-id {
                padding-left: 10px !important;
                font-size: 12px !important;
            }

            .btn-pt-edit {
                height: 28px !important;
                padding: 0 10px !important;
                font-size: 11px !important;
            }
            .btn-pt-dropdown {
                height: 28px !important;
                padding: 0 6px !important;
                font-size: 11px !important;
            }

            .pt-thumb-box {
                width: 75px !important;
                height: 44px !important;
            }

            .pt-name-text {
                font-size: 12.5px !important;
            }

            /* Floating Help Center */
            .floating-help-center {
                bottom: 14px !important;
                right: 14px !important;
                padding: 5px 10px 5px 6px !important;
                font-size: 11px !important;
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
</head>
<body id="body" class="body">

    <!-- ==========================================================================
         TOP NAVIGATION BAR (HEIGHT: 42px, COLOR: #1b1c1e)
         ========================================================================== -->
    <div class="top_menu bd:shell-top">
        <div class="top_menu_left bd:shell-top-left">
            <button type="button" class="mobile-nav-toggle-btn" id="mobileNavToggleBtn" data-shell-menu="" aria-label="Toggle Navigation">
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
                    <option value="all">All</option>
                    <option value="Members">Members</option>
                    <option value="Post Settings" selected>Post Settings</option>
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

    <!-- ==========================================================================
         BRILLIANT DIRECTORIES ADMIN SIDEBAR COMPONENT
         ========================================================================== -->
    <?php include __DIR__ . '/sidebar.php'; ?>

    <!-- ==========================================================================
         MAIN CONTENT AREA (WHITE CANVAS WITH ROUNDED TOP-LEFT CORNER)
         ========================================================================== -->
    <div class="body_container bd:shell-main menu_open" data-shell-main="">
        
        <!-- Subheader bar -->
        <div class="pt-header-bar">
            <span class="build-ver">Build Version: 4.0</span>
            <span class="site-time">Website Time: <?php echo htmlspecialchars($websiteTimeStr); ?></span>
            <a href="javascript:void(0);" class="admin-sync-bd-header" id="btnHeaderSyncAll" style="color: #0d9364; font-weight: 700; text-decoration: none; margin-left: 14px; font-size: 11.5px; display: inline-flex; align-items: center; gap: 5px;">
                <i class="fa fa-refresh"></i> Sync from BD
            </a>
            <a href="javascript:location.reload();" class="admin-refresh-cache">
                <i class="fa fa-refresh"></i> Refresh Live Site
            </a>
        </div>

        <!-- Info Callout Banner -->
        <div class="pt-callout-info">
            <i class="fa fa-info-circle"></i>
            <span><strong>Edit Post Types</strong> – Post types are individual channels of content. Edit settings, HTML page templates and more.</span>
        </div>

        <!-- Sync Alert Banner Container -->
        <div id="ptSyncAlertBanner" class="sync-alert-banner is-success" style="display: none;">
            <span id="ptSyncAlertText"></span>
            <button type="button" class="btn-close btn-sm" aria-label="Dismiss" onclick="document.getElementById('ptSyncAlertBanner').style.display='none'"><i class="fa fa-times"></i></button>
        </div>

        <!-- Post Types Table Container -->
        <div class="pt-table-card">
            
            <!-- Dark Navy Toolbar (#193144) -->
            <div class="pt-table-toolbar">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <h2>Post Types <span class="pt-count">(<?php echo count($postTypesList); ?>)</span></h2>
                    <button type="button" class="btn-sync-bd-pt" id="btnSyncAllPostTypes" title="Fetch latest Post Types from Brilliant Directories API and update localhost database">
                        <i class="fa fa-refresh"></i> Sync from BD
                    </button>
                </div>
                <div class="pt-search-wrapper">
                    <i class="fa fa-search"></i>
                    <input type="text" class="pt-search-input" id="postTypeSearchInput" placeholder="Search by Keyword" autocomplete="off">
                </div>
            </div>

            <!-- Table Responsive Wrapper -->
            <div class="pt-table-responsive">
                <table class="pt-table" id="postTypesTable">
                <thead>
                    <tr>
                        <th class="col-id">ID</th>
                        <th class="col-actions">Actions</th>
                        <th class="col-preview">Preview</th>
                        <th class="col-name">Post Type Name</th>
                        <th class="col-permalink">URL Permalink</th>
                        <th class="col-form">Form to Use</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($postTypesList as $pt): ?>
                    <tr class="pt-row" data-name="<?php echo strtolower($pt['name']); ?>" data-id="<?php echo $pt['id']; ?>" data-permalink="<?php echo strtolower($pt['permalink']); ?>" data-form="<?php echo strtolower($pt['form']); ?>">
                        
                        <!-- 1. ID -->
                        <td class="td-id"><?php echo $pt['id']; ?></td>

                        <!-- 2. Actions Button Group -->
                        <td class="td-actions">
                            <div class="btn-group-actions">
                                <a href="postTypes.php?action=edit&data_id=<?php echo $pt['id']; ?>" class="btn-pt-edit">Edit</a>
                                <?php if ($pt['has_actions']): ?>
                                <button type="button" class="btn-pt-dropdown" onclick="toggleActionsDropdown(this, event)">
                                    Actions <span class="caret"></span>
                                </button>
                                <div class="pt-actions-menu">
                                    <a href="postTypes.php?action=edit&data_id=<?php echo $pt['id']; ?>"><i class="fa fa-pencil" style="margin-right:6px; color:#64748b;"></i> Edit Post Type</a>
                                    <a href="javascript:void(0);" class="action-sync-single" data-id="<?php echo $pt['id']; ?>" data-name="<?php echo htmlspecialchars($pt['name']); ?>"><i class="fa fa-rotate" style="margin-right:6px; color:#0d9364;"></i> Sync from BD</a>
                                    <a href="javascript:void(0);"><i class="fa fa-clone" style="margin-right:6px; color:#64748b;"></i> Clone Post Type</a>
                                    <a href="javascript:void(0);"><i class="fa fa-trash-o" style="margin-right:6px; color:#ef4444;"></i> Delete Post Type</a>
                                    <?php
                                    $livePostsUrl = '#';
                                    if ($pt['permalink'] !== 'N/A') {
                                        $urlInfo = function_exists('bd_get_post_type_urls') 
                                            ? bd_get_post_type_urls((int)$pt['id'], null, $pdo) 
                                            : null;
                                        $livePostsUrl = $urlInfo ? $urlInfo['search_url'] : ($localhostBase . '/' . ltrim((string)$pt['permalink'], '/'));
                                    }
                                    ?>
                                    <a href="<?php echo htmlspecialchars($livePostsUrl); ?>" target="_blank"><i class="fa fa-external-link" style="margin-right:6px; color:#0284c7;"></i> View Live Posts</a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </td>

                        <!-- 3. Preview Thumbnail Card (Pixel-perfect SVG UI Miniatures) -->
                        <td class="td-preview">
                            <?php if ($pt['preview_type'] === 'no_preview'): ?>
                                <div class="pt-thumb-box no-preview">No Preview</div>
                            <?php elseif ($pt['preview_type'] === 'digital_product'): ?>
                                <div class="pt-thumb-box">
                                    <svg viewBox="0 0 85 50" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect width="85" height="50" fill="#ffffff"/>
                                        <rect width="85" height="10" fill="#1b2a47"/>
                                        <rect y="10" width="85" height="12" fill="#7a1a2b"/>
                                        <circle cx="8" cy="5" r="2" fill="#ffffff" opacity="0.6"/>
                                        <circle cx="15" cy="5" r="2" fill="#ffffff" opacity="0.6"/>
                                        <rect x="6" y="26" width="34" height="18" rx="2" fill="#e2e8f0"/>
                                        <rect x="44" y="26" width="35" height="4" rx="1" fill="#94a3b8"/>
                                        <rect x="44" y="33" width="28" height="3" rx="1" fill="#cbd5e1"/>
                                        <rect x="44" y="39" width="18" height="5" rx="2" fill="#0284c7"/>
                                    </svg>
                                </div>
                            <?php elseif ($pt['preview_type'] === 'discussion'): ?>
                                <div class="pt-thumb-box">
                                    <svg viewBox="0 0 85 50" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect width="85" height="50" fill="#ffffff"/>
                                        <rect width="85" height="8" fill="#1e3a5f"/>
                                        <rect x="5" y="12" width="75" height="15" rx="2" fill="#f1f5f9"/>
                                        <rect x="10" y="16" width="30" height="3" rx="1" fill="#1e3a8a"/>
                                        <rect x="10" y="21" width="50" height="2" rx="1" fill="#94a3b8"/>
                                        <rect x="5" y="30" width="75" height="15" rx="2" fill="#f8fafc"/>
                                        <rect x="10" y="34" width="35" height="3" rx="1" fill="#1e3a8a"/>
                                        <rect x="10" y="39" width="45" height="2" rx="1" fill="#cbd5e1"/>
                                    </svg>
                                </div>
                            <?php elseif ($pt['preview_type'] === 'article' || $pt['preview_type'] === 'blog'): ?>
                                <div class="pt-thumb-box">
                                    <svg viewBox="0 0 85 50" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect width="85" height="50" fill="#ffffff"/>
                                        <rect width="85" height="8" fill="#193144"/>
                                        <rect x="6" y="12" width="22" height="16" rx="2" fill="#cbd5e1"/>
                                        <rect x="32" y="13" width="46" height="4" rx="1" fill="#334155"/>
                                        <rect x="32" y="19" width="38" height="3" rx="1" fill="#94a3b8"/>
                                        <rect x="6" y="31" width="22" height="15" rx="2" fill="#e2e8f0"/>
                                        <rect x="32" y="32" width="42" height="4" rx="1" fill="#334155"/>
                                        <rect x="32" y="38" width="30" height="3" rx="1" fill="#94a3b8"/>
                                    </svg>
                                </div>
                            <?php elseif ($pt['preview_type'] === 'video'): ?>
                                <div class="pt-thumb-box">
                                    <svg viewBox="0 0 85 50" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect width="85" height="50" fill="#ffffff"/>
                                        <rect width="85" height="8" fill="#0f172a"/>
                                        <rect x="6" y="12" width="73" height="26" rx="2" fill="#1e293b"/>
                                        <polygon points="40,21 48,25 40,29" fill="#ffffff"/>
                                        <rect x="6" y="41" width="45" height="4" rx="1" fill="#475569"/>
                                    </svg>
                                </div>
                            <?php elseif ($pt['preview_type'] === 'property'): ?>
                                <div class="pt-thumb-box">
                                    <svg viewBox="0 0 85 50" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect width="85" height="50" fill="#ffffff"/>
                                        <rect width="85" height="8" fill="#1e3a5f"/>
                                        <rect x="6" y="12" width="36" height="25" rx="2" fill="#cbd5e1"/>
                                        <polygon points="24,14 11,24 37,24" fill="#94a3b8"/>
                                        <rect x="46" y="14" width="33" height="4" rx="1" fill="#1e293b"/>
                                        <rect x="46" y="21" width="24" height="5" rx="1" fill="#059669"/>
                                        <rect x="46" y="29" width="30" height="3" rx="1" fill="#94a3b8"/>
                                    </svg>
                                </div>
                            <?php elseif ($pt['preview_type'] === 'product'): ?>
                                <div class="pt-thumb-box">
                                    <svg viewBox="0 0 85 50" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect width="85" height="50" fill="#ffffff"/>
                                        <rect width="85" height="8" fill="#193144"/>
                                        <rect x="6" y="12" width="22" height="24" rx="2" fill="#e2e8f0"/>
                                        <rect x="32" y="12" width="22" height="24" rx="2" fill="#e2e8f0"/>
                                        <rect x="58" y="12" width="21" height="24" rx="2" fill="#e2e8f0"/>
                                        <rect x="6" y="39" width="22" height="4" rx="1" fill="#0284c7"/>
                                        <rect x="32" y="39" width="22" height="4" rx="1" fill="#0284c7"/>
                                    </svg>
                                </div>
                            <?php elseif ($pt['preview_type'] === 'photo'): ?>
                                <div class="pt-thumb-box">
                                    <svg viewBox="0 0 85 50" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect width="85" height="50" fill="#ffffff"/>
                                        <rect width="85" height="8" fill="#1e293b"/>
                                        <rect x="6" y="12" width="22" height="32" rx="2" fill="#047857"/>
                                        <rect x="32" y="12" width="22" height="32" rx="2" fill="#065f46"/>
                                        <rect x="58" y="12" width="21" height="32" rx="2" fill="#047857"/>
                                    </svg>
                                </div>
                            <?php elseif ($pt['preview_type'] === 'job'): ?>
                                <div class="pt-thumb-box">
                                    <svg viewBox="0 0 85 50" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect width="85" height="50" fill="#ffffff"/>
                                        <rect width="85" height="8" fill="#193144"/>
                                        <rect x="6" y="12" width="18" height="16" rx="2" fill="#f59e0b"/>
                                        <rect x="28" y="13" width="50" height="4" rx="1" fill="#1e293b"/>
                                        <rect x="28" y="20" width="35" height="3" rx="1" fill="#0284c7"/>
                                        <rect x="6" y="33" width="72" height="11" rx="2" fill="#f1f5f9"/>
                                    </svg>
                                </div>
                            <?php elseif ($pt['preview_type'] === 'event'): ?>
                                <div class="pt-thumb-box">
                                    <svg viewBox="0 0 85 50" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect width="85" height="50" fill="#ffffff"/>
                                        <rect width="85" height="8" fill="#1e3a5f"/>
                                        <rect x="6" y="12" width="73" height="18" rx="2" fill="#6366f1"/>
                                        <rect x="6" y="33" width="20" height="12" rx="2" fill="#f1f5f9"/>
                                        <rect x="30" y="34" width="45" height="4" rx="1" fill="#1e293b"/>
                                        <rect x="30" y="40" width="30" height="3" rx="1" fill="#94a3b8"/>
                                    </svg>
                                </div>
                            <?php elseif ($pt['preview_type'] === 'coupon'): ?>
                                <div class="pt-thumb-box">
                                    <svg viewBox="0 0 85 50" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect width="85" height="50" fill="#ffffff"/>
                                        <rect width="85" height="8" fill="#193144"/>
                                        <rect x="6" y="12" width="73" height="32" rx="2" fill="#fef3c7" stroke="#d97706" stroke-dasharray="2,2"/>
                                        <rect x="12" y="18" width="40" height="5" rx="1" fill="#b45309"/>
                                        <rect x="12" y="26" width="30" height="3" rx="1" fill="#78350f"/>
                                        <rect x="12" y="32" width="20" height="6" rx="2" fill="#d97706"/>
                                    </svg>
                                </div>
                            <?php elseif ($pt['preview_type'] === 'classified'): ?>
                                <div class="pt-thumb-box">
                                    <svg viewBox="0 0 85 50" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect width="85" height="50" fill="#ffffff"/>
                                        <rect width="85" height="8" fill="#1e293b"/>
                                        <rect x="6" y="12" width="28" height="20" rx="2" fill="#cbd5e1"/>
                                        <rect x="38" y="13" width="40" height="4" rx="1" fill="#1e293b"/>
                                        <rect x="38" y="20" width="28" height="3" rx="1" fill="#059669"/>
                                        <rect x="6" y="36" width="72" height="8" rx="1" fill="#f1f5f9"/>
                                    </svg>
                                </div>
                            <?php elseif ($pt['preview_type'] === 'audio'): ?>
                                <div class="pt-thumb-box">
                                    <svg viewBox="0 0 85 50" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect width="85" height="50" fill="#ffffff"/>
                                        <rect width="85" height="8" fill="#193144"/>
                                        <rect x="6" y="12" width="73" height="24" rx="2" fill="#f97316"/>
                                        <polygon points="16,20 23,24 16,28" fill="#ffffff"/>
                                        <rect x="28" y="20" width="45" height="3" rx="1" fill="#ffffff" opacity="0.8"/>
                                        <rect x="28" y="25" width="30" height="2" rx="1" fill="#ffffff" opacity="0.6"/>
                                        <rect x="6" y="39" width="40" height="4" rx="1" fill="#64748b"/>
                                    </svg>
                                </div>
                            <?php elseif ($pt['preview_type'] === 'member'): ?>
                                <div class="pt-thumb-box">
                                    <svg viewBox="0 0 85 50" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect width="85" height="50" fill="#ffffff"/>
                                        <rect width="85" height="8" fill="#1e3a5f"/>
                                        <circle cx="20" cy="28" r="10" fill="#cbd5e1"/>
                                        <circle cx="20" cy="24" r="4" fill="#64748b"/>
                                        <path d="M12 34 Q20 30 28 34" fill="#64748b"/>
                                        <rect x="36" y="18" width="42" height="4" rx="1" fill="#1e293b"/>
                                        <rect x="36" y="25" width="30" height="3" rx="1" fill="#0284c7"/>
                                        <rect x="36" y="31" width="36" height="3" rx="1" fill="#94a3b8"/>
                                    </svg>
                                </div>
                            <?php endif; ?>
                        </td>

                        <!-- 4. Post Type Name & Badge -->
                        <td class="td-name">
                            <div class="pt-name-flex">
                                <span class="pt-name-text"><?php echo htmlspecialchars($pt['name']); ?></span>
                                <?php if ($pt['badge_type'] === 'count'): ?>
                                    <span class="pt-badge-count"><?php echo htmlspecialchars($pt['badge']); ?></span>
                                <?php elseif ($pt['badge_type'] === 'lock'): ?>
                                    <span class="pt-badge-members"><i class="fa fa-lock"></i> <?php echo htmlspecialchars($pt['badge']); ?></span>
                                <?php endif; ?>
                            </div>
                        </td>

                        <!-- 5. URL Permalink -->
                        <td class="td-permalink">
                            <?php if ($pt['permalink'] === 'N/A'): ?>
                                <span class="pt-text-na">N/A</span>
                            <?php else: ?>
                                <?php
                                $urlInfo = function_exists('bd_get_post_type_urls') 
                                    ? bd_get_post_type_urls((int)$pt['id'], null, $pdo) 
                                    : null;
                                $permalinkHref = $urlInfo ? $urlInfo['search_url'] : ($localhostBase . '/' . ltrim((string)$pt['permalink'], '/'));
                                ?>
                                <a href="<?php echo htmlspecialchars($permalinkHref); ?>" target="_blank" class="pt-link-blue" title="<?php echo htmlspecialchars($permalinkHref); ?>">
                                    <?php echo htmlspecialchars($pt['permalink']); ?>
                                    <i class="bi bi-box-arrow-up-right"></i>
                                </a>
                            <?php endif; ?>
                        </td>

                        <!-- 6. Form to Use -->
                        <td class="td-form">
                            <?php if ($pt['form'] === 'N/A'): ?>
                                <span class="pt-text-na">N/A</span>
                            <?php else: ?>
                                <a href="javascript:void(0);" class="pt-link-blue">
                                    <?php echo htmlspecialchars($pt['form']); ?>
                                </a>
                            <?php endif; ?>
                        </td>

                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>

        </div>

    </div>

    <!-- Floating Help Center Button -->
    <a href="javascript:void(0);" class="floating-help-center" title="Help Center">
        <span class="bot-avatar">🤖</span>
        <span>HELP CENTER</span>
    </a>

    <!-- Scripts -->
    <script src="https://www.optimizecdn.com/admin/jquery.min.js"></script>
    <script>
        // Real-time table search filtering
        $(document).ready(function () {
            $('#postTypeSearchInput').on('keyup', function () {
                var value = $(this).val().toLowerCase().trim();
                var visibleCount = 0;

                $('#postTypesTable tbody tr').filter(function () {
                    var name = $(this).data('name') || '';
                    var id = String($(this).data('id') || '');
                    var permalink = $(this).data('permalink') || '';
                    var form = $(this).data('form') || '';

                    var match = (name.indexOf(value) > -1) ||
                                (id.indexOf(value) > -1) ||
                                (permalink.indexOf(value) > -1) ||
                                (form.indexOf(value) > -1);

                    $(this).toggle(match);
                    if (match) visibleCount++;
                });

                // Update count in toolbar
                if (value === '') {
                    $('.pt-table-toolbar .pt-count').text('(18)');
                } else {
                    $('.pt-table-toolbar .pt-count').text('(' + visibleCount + ')');
                }
            });

            // Submenu item click: change clicked box to green (#00796b) with white notch
            // Close dropdowns on outside click
            $(document).on('click', function (e) {
                if (!$(e.target).closest('.btn-group-actions').length) {
                    $('.btn-group-actions').removeClass('open');
                }
            });

            // Mobile Navigation Toggle (syncs with sidebar.php)
            $('#mobileNavToggleBtn').on('click', function (e) {
                e.preventDefault();
                $('.main_sidemenu').toggleClass('open');
                $('.body_container').toggleClass('menu_open');
            });

            // Helper to show alert banner
            function showPtSyncBanner(message, type) {
                var $banner = $('#ptSyncAlertBanner');
                $banner.removeClass('is-success is-info is-error').addClass('is-' + (type || 'info'));
                $('#ptSyncAlertText').html(message);
                $banner.stop(true, true).slideDown(200);
            }

            // Sync All Post Types from BD
            $('#btnSyncAllPostTypes, #btnHeaderSyncAll').on('click', function (e) {
                e.preventDefault();
                var $btn = $('#btnSyncAllPostTypes');
                var originalHtml = $btn.html();
                $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Syncing...');
                showPtSyncBanner('<i class="fa fa-spinner fa-spin"></i> Fetching live post types from Brilliant Directories API and synchronizing local database...', 'info');

                $.ajax({
                    url: 'fetch-post-type.php?action=sync_all',
                    method: 'POST',
                    dataType: 'json',
                    timeout: 30000,
                    success: function (res) {
                        if (res && res.status === 'success') {
                            showPtSyncBanner('<i class="fa fa-check-circle"></i> ' + (res.message || 'Successfully synced all post types!'), 'success');
                            setTimeout(function () {
                                window.location.reload();
                            }, 1000);
                        } else {
                            var errMsg = (res && res.message) ? res.message : 'Failed to sync post types from Brilliant Directories.';
                            showPtSyncBanner('<i class="fa fa-exclamation-triangle"></i> ' + errMsg, 'error');
                            $btn.prop('disabled', false).html(originalHtml);
                        }
                    },
                    error: function (xhr, status, error) {
                        var errMsg = 'Network or server error during sync: ' + (error || status);
                        try {
                            var j = JSON.parse(xhr.responseText);
                            if (j && j.message) errMsg = j.message;
                        } catch (e) {}
                        showPtSyncBanner('<i class="fa fa-exclamation-circle"></i> ' + errMsg, 'error');
                        $btn.prop('disabled', false).html(originalHtml);
                    }
                });
            });

            // Sync Single Post Type from BD (Row Actions)
            $(document).on('click', '.action-sync-single', function (e) {
                e.preventDefault();
                var $link = $(this);
                var dataId = $link.data('id');
                var dataName = $link.data('name') || ('Post Type #' + dataId);
                var originalHtml = $link.html();
                $link.html('<i class="fa fa-spinner fa-spin" style="margin-right:6px; color:#0d9364;"></i> Syncing...');
                showPtSyncBanner('<i class="fa fa-spinner fa-spin"></i> Fetching live settings for "' + dataName + '" from Brilliant Directories API...', 'info');

                $.ajax({
                    url: 'fetch-post-type.php?data_id=' + encodeURIComponent(dataId) + '&action=sync_single',
                    method: 'POST',
                    dataType: 'json',
                    timeout: 25000,
                    success: function (res) {
                        if (res && res.status === 'success') {
                            showPtSyncBanner('<i class="fa fa-check-circle"></i> ' + (res.message || ('Successfully synced ' + dataName + '!')), 'success');
                            setTimeout(function () {
                                window.location.reload();
                            }, 1000);
                        } else {
                            var errMsg = (res && res.message) ? res.message : ('Failed to sync ' + dataName + ' from BD.');
                            showPtSyncBanner('<i class="fa fa-exclamation-triangle"></i> ' + errMsg, 'error');
                            $link.html(originalHtml);
                        }
                    },
                    error: function (xhr, status, error) {
                        var errMsg = 'Network error during sync: ' + (error || status);
                        try {
                            var j = JSON.parse(xhr.responseText);
                            if (j && j.message) errMsg = j.message;
                        } catch (e) {}
                        showPtSyncBanner('<i class="fa fa-exclamation-circle"></i> ' + errMsg, 'error');
                        $link.html(originalHtml);
                    }
                });
            });
        });

        // Dropdown toggle function
        function toggleActionsDropdown(btn, event) {
            event.stopPropagation();
            var $group = $(btn).closest('.btn-group-actions');
            $('.btn-group-actions').not($group).removeClass('open');
            $group.toggleClass('open');
        }
    </script>
</body>
</html>
