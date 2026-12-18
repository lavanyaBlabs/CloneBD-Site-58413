<?php
// search_results.php - Dynamic Member Search Results (Pixel-Perfect Brilliant Directories Style)
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api-search.php';
require_once __DIR__ . '/bd_template_helpers.php';

// Check if a specific post type is requested (data_id > 1)
$dataIdParam = (int)($_GET['data_id'] ?? $_GET['type_id'] ?? $_GET['tid'] ?? 0);
if ($dataIdParam <= 0 && !empty($_GET['type'])) {
    $pdoTmp = getDbConnection();
    if ($pdoTmp) {
        $stCat = $pdoTmp->prepare("SELECT data_id FROM data_categories WHERE data_filename = ? OR system_name = ? LIMIT 1");
        $stCat->execute([$_GET['type'], $_GET['type']]);
        $dataIdParam = (int)$stCat->fetchColumn();
    }
}
if ($dataIdParam > 1) {
    // Delegate to universal member-posts.php for other post types
    $pdoTmp = getDbConnection();
    if ($pdoTmp) {
        $stCat = $pdoTmp->prepare("SELECT data_filename FROM data_categories WHERE data_id = ? LIMIT 1");
        $stCat->execute([$dataIdParam]);
        $fn = $stCat->fetchColumn();
        if ($fn) {
            $_GET['type'] = $fn;
            require __DIR__ . '/member-posts.php';
            exit;
        }
    }
}

// 1. Fetch Dynamic Post Type Settings (ID 1: Member Listings)
$postTypeSettings = getSavedSettings();

$pageHeaderCode = (string)($postTypeSettings['category_header'] ?? $postTypeSettings['search_header_code'] ?? '');
$pageLoopCode   = (string)($postTypeSettings['search_results_div'] ?? $postTypeSettings['search_loop_code'] ?? $postTypeSettings['search_results'] ?? '');
$pageFooterCode = (string)($postTypeSettings['category_footer'] ?? $postTypeSettings['search_footer_code'] ?? '');
$dc = $postTypeSettings;

// 2. Setup Canonical & Schema Base URLs
$isHttps = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
$schemaBaseUrl = ($isHttps ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost:8080');
$schemaCollectionUrl = $schemaBaseUrl . strtok($_SERVER['REQUEST_URI'] ?? '/search_results.php', '?');

// 3. Website & Global Configuration Context
$w = [
    'website_id' => '1',
    'website_name' => 'StitchShe',
    'profile_services_display_limit' => 5,
    'default_connect_url' => 'contact.php',
    'member_position_in_results' => 1,
    'top_category_in_results' => 1,
    'sub_category_in_results' => 0
];

// 4. Capture Search Query Filters
$searchQuery   = trim((string)($_GET['q'] ?? ''));
$locationQuery = trim((string)($_GET['location_value'] ?? $_GET['location'] ?? ''));
$categoryQuery = trim((string)($_GET['category'] ?? $_GET['service'] ?? $_GET['profession'] ?? ''));
$radiusQuery   = trim((string)($_GET['radius'] ?? ''));
$sort          = trim((string)($_GET['sort'] ?? ''));
$rating        = (int)($_GET['overall_rating'] ?? 0);
$currentView   = trim((string)($_GET['view'] ?? 'list'));
if (!in_array($currentView, ['list', 'grid', 'map', 'location'])) {
    $currentView = 'list';
}

// 4b. Dynamic Category Display Name Resolution from Local Database
$categoryDisplayName = '';
if ($categoryQuery !== '') {
    $pdo = getDbConnection();
    if ($pdo) {
        $stmtC = $pdo->prepare("SELECT name FROM list_services WHERE filename = ? OR service_id = ? OR name = ? LIMIT 1");
        $stmtC->execute([$categoryQuery, is_numeric($categoryQuery) ? (int)$categoryQuery : 0, $categoryQuery]);
        $cRow = $stmtC->fetch(PDO::FETCH_ASSOC);
        if ($cRow) {
            $categoryDisplayName = $cRow['name'];
        } else {
            $stmtP = $pdo->prepare("SELECT name FROM list_professions WHERE filename = ? OR profession_id = ? OR name = ? LIMIT 1");
            $stmtP->execute([$categoryQuery, is_numeric($categoryQuery) ? (int)$categoryQuery : 0, $categoryQuery]);
            $pRow = $stmtP->fetch(PDO::FETCH_ASSOC);
            if ($pRow) {
                $categoryDisplayName = $pRow['name'];
            }
        }
    }
    if (empty($categoryDisplayName)) {
        $categoryDisplayName = ucwords(str_replace(['-', '_'], ' ', $categoryQuery));
    }
}

// 5. Dynamic Post Type Settings Resolution (Reflected via BD Cloud API & Local Admin)
$postTypeName     = !empty($postTypeSettings['data_name']) ? $postTypeSettings['data_name'] : 'Member Listings';
if (!empty($categoryDisplayName)) {
    $pageH1 = $categoryDisplayName . ' Directory';
} else {
    $pageH1 = !empty($postTypeSettings['h1']) ? $postTypeSettings['h1'] : ($postTypeName . ' Directory');
}
$pageH2           = (string)($postTypeSettings['h2'] ?? '');
$defaultSort      = (string)($postTypeSettings['category_order_by'] ?? $postTypeSettings['order_results_by'] ?? 'alphabet-asc');
$keywordFilter    = (string)($postTypeSettings['keyword_search_filter'] ?? 'level_3');
$ignorePriority   = (string)($postTypeSettings['category_ignore_search_priority'] ?? '0');
$paginationOption = (string)($postTypeSettings['enableLazyLoad'] ?? $postTypeSettings['enable_lazy_load'] ?? '1');
$enableLazyLoad   = ($paginationOption === '1');
$cacheSystem      = ((string)($postTypeSettings['post_type_cache_system'] ?? '0') === '1');

// Cache Control header based on post_type_cache_system
if ($cacheSystem) {
    header('Cache-Control: private, max-age=300');
} else {
    header('Cache-Control: no-cache, no-store, must-revalidate');
}

// Fetch Filtered Members (combines BD Cloud API + Local MySQL users_data with dynamic sort, keyword level, priority & category)
$allMatchedMembers = getDetailedSearchResults($searchQuery, $locationQuery, $sort, $rating, $defaultSort, $keywordFilter, $ignorePriority, $categoryQuery);
$totalFound = count($allMatchedMembers);

// Pagination & "Search Results per Page" handling
$perPageLimit = !empty($postTypeSettings['per_page']) && is_numeric($postTypeSettings['per_page']) ? (int)$postTypeSettings['per_page'] : 10;
$currentPage = max(1, (int)($_GET['page'] ?? 1));
$totalPages = ($perPageLimit > 0) ? max(1, (int)ceil($totalFound / $perPageLimit)) : 1;

if ($paginationOption === '0') {
    // Standard Pagination mode
    $offset = ($currentPage - 1) * $perPageLimit;
    $members = array_slice($allMatchedMembers, $offset, $perPageLimit);
} else {
    // Insta-Load or Hide Pagination mode
    $members = ($perPageLimit > 0 && count($allMatchedMembers) > $perPageLimit) ? array_slice($allMatchedMembers, 0, $perPageLimit) : $allMatchedMembers;
}
$totalMembers = count($members);

// Map Settings
$showMapOption = true;
if (isset($postTypeSettings['enable_search_results_map'])) {
    $showMapOption = ((string)$postTypeSettings['enable_search_results_map'] === '1' || strtolower((string)$postTypeSettings['enable_search_results_map']) === 'yes');
} elseif (isset($postTypeSettings['display_google_map_option'])) {
    $showMapOption = (strtolower((string)$postTypeSettings['display_google_map_option']) === 'yes' || (string)$postTypeSettings['display_google_map_option'] === '1');
}

$displayMapOnLocation = true;
if (isset($postTypeSettings['enable_map'])) {
    $displayMapOnLocation = ((string)$postTypeSettings['enable_map'] === '1' || strtolower((string)$postTypeSettings['enable_map']) === 'yes');
} elseif (isset($postTypeSettings['display_map_location'])) {
    $displayMapOnLocation = (strtolower((string)$postTypeSettings['display_map_location']) === 'yes' || (string)$postTypeSettings['display_map_location'] === '1');
} elseif (isset($postTypeSettings['distance_search'])) {
    $displayMapOnLocation = ((string)$postTypeSettings['distance_search'] === '1');
}

// Auto open map if location entered and setting enabled
$autoShowMap = $showMapOption && ($currentView === 'map' || $currentView === 'location' || ($displayMapOnLocation && $locationQuery !== ''));

// Members-Only Access / Protect Search Results Setting
$protectSearchResults = false;
if (isset($postTypeSettings['protect_search_results'])) {
    $protectSearchResults = ((string)$postTypeSettings['protect_search_results'] === '1' || strtolower((string)$postTypeSettings['protect_search_results']) === 'yes');
} elseif (isset($postTypeSettings['always_on'])) {
    $protectSearchResults = ((string)$postTypeSettings['always_on'] === '0');
}
$isLoggedIn = !empty($_SESSION['user_id']) || !empty($_SESSION['member_logged_in']) || !empty($_SESSION['admin_logged_in']);
$isProtectedAccess = $protectSearchResults && !$isLoggedIn;

// Global Search Setting
$enableGlobalSearch = ((string)($postTypeSettings['enable_global_search_results_post_setting'] ?? $postTypeSettings['enable_global_search'] ?? '1') === '1' || ($postTypeSettings['enable_global_search'] ?? '') === 'Yes');

// Sidebar Settings
$sidebarToUse = trim((string)($postTypeSettings['category_sidebar'] ?? $postTypeSettings['sidebar_to_use'] ?? 'Personal Post Feed'));
$hasSidebar = !empty($sidebarToUse) && $sidebarToUse !== 'No Sidebar';
$sidebarSearchModule = trim((string)($postTypeSettings['sidebar_search_module'] ?? ''));
$sidebarMobilePos = strtolower((string)($postTypeSettings['sidebar_position_mobile'] ?? $postTypeSettings['sidebar_mobile_position'] ?? 'bottom'));

// Profile Page Tab Title & Order Settings (referenced on profile links)
$profileTabTitle = (string)($postTypeSettings['profile_tab'] ?? 'Overview');
$profileTabOrder = (string)($postTypeSettings['profile_display_order'] ?? '1');

// Helper to construct pagination URLs
function buildPaginationUrl(int $targetPage): string {
    $params = $_GET;
    $params['page'] = $targetPage;
    return '?' . http_build_query($params);
}

?>
<!DOCTYPE html>
<html lang="en-US" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=2, user-scalable=1">

    <title><?= htmlspecialchars($pageH1) ?> - StitchShe</title>
    <link rel="canonical" href="<?= htmlspecialchars($schemaCollectionUrl) ?>">

    <!-- Google Fonts & Bootstrap 3 & Font Awesome & Bootstrap Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Google Maps Script with Async Parameter & Console Warning Cleaner -->
    <script>
      (function() {
        var origWarn = console.warn;
        console.warn = function() {
          if (arguments.length > 0 && typeof arguments[0] === 'string') {
            if (arguments[0].indexOf('Google Maps JavaScript API has been loaded directly') !== -1 ||
                arguments[0].indexOf('google.maps.Marker is deprecated') !== -1) {
              return;
            }
          }
          origWarn.apply(console, arguments);
        };
      })();
    </script>
    <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyB5jOVLsJBkI5tSeaJTEcOqkzCbVtArdXE&libraries=places&language=en&loading=async" async defer></script>

    <!-- jQuery & Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/js/bootstrap.min.js"></script>

    <style>
        body {
            background-color: #ffffff;
            font-family: 'Open Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #333333;
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
        }

        /* 2. Top White Header Bar */
        .site-top-header {
            height: 64px;
            background: #ffffff;
            border-bottom: 1px solid #eaeaea;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 25px;
        }
        .top-header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .top-header-hamburger {
            color: #333333;
            font-size: 20px;
            cursor: pointer;
        }
        .site-brand-logo-img {
            height: 40px;
            width: auto;
            display: block;
        }
        .top-header-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .user-welcome-pill {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            padding: 4px 12px 4px 6px;
            cursor: pointer;
        }
        .user-welcome-pill img {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            object-fit: cover;
        }
        .user-welcome-pill span {
            font-size: 13px;
            font-weight: 500;
            color: #334155;
        }
        .user-welcome-pill i {
            font-size: 10px;
            color: #94a3b8;
        }

        /* 3. Dark Navy Main Navigation Bar */
        .site-main-navbar {
            background-color: #192a56;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.06);
        }
        .navbar-links-wrapper {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .navbar-links-wrapper li a {
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            padding: 14px 18px;
            text-decoration: none;
            display: inline-block;
            transition: background-color 0.2s;
        }
        .navbar-links-wrapper li a:hover,
        .navbar-links-wrapper li a.active {
            background-color: rgba(255,255,255,0.08);
            color: #ffffff;
        }

        /* 4. Main Body Content Container */
        .search-page-container {
            padding: 30px 25px 60px;
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Left Sidebar & Widgets */
        .sidebar-widget-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.03);
            margin-bottom: 22px;
            position: relative;
        }
        .sidebar-widget-title {
            font-size: 16px;
            font-weight: 700;
            color: #192a56;
            margin: 0 0 14px 0;
            display: flex;
            align-items: center;
            gap: 8px;
            border-bottom: 1px solid #f1f5f9;
            padding-bottom: 10px;
        }
        .sidebar-widget-title i {
            color: #c0392b;
            font-size: 16px;
        }

        .sidebar-search-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 22px 20px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.03);
            margin-bottom: 22px;
        }
        .sidebar-search-title {
            font-size: 20px;
            font-weight: 700;
            color: #192a56;
            margin: 0 0 16px 0;
        }
        .sidebar-search-card label {
            font-size: 13px;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 6px;
        }
        .sidebar-search-card .form-control {
            height: 42px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            font-size: 14px;
            box-shadow: none;
        }
        .btn-search-submit,
        .sidebar-search-card .btn-search-submit {
            background-color: #2563eb !important;
            color: #ffffff !important;
            font-weight: 700;
            font-size: 14px;
            height: 42px;
            border-radius: 6px;
            margin-top: 18px;
            border: none;
            width: 100%;
            cursor: pointer;
            transition: background-color 0.2s, box-shadow 0.2s;
            box-shadow: 0 2px 6px rgba(37, 99, 235, 0.25);
        }
        .btn-search-submit:hover,
        .sidebar-search-card .btn-search-submit:hover {
            background-color: #1d4ed8 !important;
            color: #ffffff !important;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.35);
        }

        /* Banner Widgets */
        .sidebar-banner-card {
            background: linear-gradient(135deg, #192a56 0%, #2c3e50 100%);
            color: #ffffff;
            border: none;
            text-align: center;
            padding: 24px 18px;
        }
        .sidebar-banner-card .banner-badge {
            display: inline-block;
            background: rgba(255,255,255,0.15);
            color: #f1f5f9;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            padding: 3px 8px;
            border-radius: 4px;
            margin-bottom: 10px;
        }
        .sidebar-banner-card h4 {
            font-size: 17px;
            font-weight: 700;
            color: #ffffff;
            margin: 0 0 8px 0;
            line-height: 1.3;
        }
        .sidebar-banner-card p {
            font-size: 12px;
            color: #cbd5e1;
            margin: 0 0 14px 0;
            line-height: 1.5;
        }
        .sidebar-banner-card .btn-banner-cta {
            background: #c0392b;
            color: #ffffff;
            font-weight: 700;
            font-size: 13px;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
            transition: background 0.2s;
        }
        .sidebar-banner-card .btn-banner-cta:hover {
            background: #a93226;
            color: #ffffff;
        }

        /* 300x250 Banner */
        .sidebar-banner-300 {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            text-align: center;
            padding: 22px 16px;
            border-radius: 8px;
        }
        .sidebar-banner-300 .badge-partner {
            font-size: 10px;
            font-weight: 700;
            color: #64748b;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 8px;
            display: block;
        }
        .sidebar-banner-300 h5 {
            font-size: 15px;
            font-weight: 700;
            color: #1e293b;
            margin: 0 0 6px 0;
        }
        .sidebar-banner-300 p {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 12px;
        }

        /* Newsletter Widget */
        .sidebar-newsletter-card {
            background: #ffffff;
        }
        .sidebar-newsletter-card p {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 12px;
            line-height: 1.5;
        }

        /* Join Offer Widget */
        .sidebar-join-card {
            background: #fffbeb;
            border: 1px solid #fef3c7;
        }
        .sidebar-join-card .sidebar-widget-title {
            color: #92400e;
            border-bottom: 1px solid #fef3c7;
        }
        .sidebar-join-card .sidebar-widget-title i {
            color: #d97706;
        }
        .sidebar-join-card p {
            font-size: 13px;
            color: #78350f;
            margin-bottom: 14px;
            line-height: 1.5;
        }
        .sidebar-join-card .btn-join-cta {
            background: #d97706;
            color: #ffffff;
            font-weight: 700;
            font-size: 13px;
            height: 38px;
            line-height: 38px;
            padding: 0 16px;
            border-radius: 6px;
            border: none;
            display: block;
            text-align: center;
            text-decoration: none;
            transition: background 0.2s;
        }
        .sidebar-join-card .btn-join-cta:hover {
            background: #b45309;
            color: #ffffff;
        }

        /* Category Filter List */
        .sidebar-categories-list {
            margin: 0;
            padding: 0;
            list-style: none;
        }
        .sidebar-categories-list li {
            border-bottom: 1px solid #f1f5f9;
        }
        .sidebar-categories-list li:last-child {
            border-bottom: none;
        }
        .sidebar-categories-list a {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 9px 4px;
            color: #334155;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            transition: color 0.15s, padding-left 0.15s;
        }
        .sidebar-categories-list a:hover {
            color: #c0392b;
            padding-left: 4px;
        }
        .sidebar-categories-list a.active {
            color: #192a56;
            font-weight: 700;
        }
        .sidebar-categories-list .cat-count {
            background: #f1f5f9;
            color: #64748b;
            font-size: 11px;
            padding: 2px 7px;
            border-radius: 10px;
            font-weight: 600;
        }

        /* Social Share Widget */
        .sidebar-social-btns {
            display: flex;
            gap: 8px;
        }
        .sidebar-social-btn {
            flex: 1;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            color: #ffffff !important;
            font-size: 15px;
            text-decoration: none !important;
            transition: opacity 0.2s;
        }
        .sidebar-social-btn:hover {
            opacity: 0.88;
        }
        .sidebar-social-btn.fb { background: #1877f2; }
        .sidebar-social-btn.wa { background: #25d366; }
        .sidebar-social-btn.tw { background: #000000; }
        .sidebar-social-btn.li { background: #0a66c2; }

        /* Popular Searches Tags */
        .sidebar-tag-cloud {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .sidebar-tag-pill {
            background: #f1f5f9;
            color: #475569;
            font-size: 12px;
            padding: 5px 10px;
            border-radius: 14px;
            text-decoration: none !important;
            font-weight: 500;
            transition: all 0.15s;
        }
        .sidebar-tag-pill:hover {
            background: #192a56;
            color: #ffffff !important;
        }


        /* Right Results Header Area */
        .results-top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .results-count-badge {
            color: #c0392b;
            font-size: 14px;
            font-weight: 600;
        }
        .results-view-controls {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .results-view-controls .form-control {
            display: inline-block;
            height: 32px;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            font-size: 12px;
            color: #475569;
            box-shadow: none;
        }
        .view-btn-icon {
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none !important;
            transition: all 0.2s ease;
            border: 1px solid transparent;
        }
        .view-btn-icon.active {
            background: #c0392b !important;
            color: #ffffff !important;
            border-color: #c0392b !important;
        }
        .view-btn-icon.inactive {
            color: #c0392b !important;
            background: transparent !important;
            border-color: transparent !important;
        }
        .view-btn-icon:hover {
            background: #fdf2f2 !important;
            color: #c0392b !important;
        }
        .view-btn-icon.active:hover {
            background: #a82315 !important;
            color: #ffffff !important;
        }

        /* Location / Map View Container (Positioned at the bottom/last of results) */
        #search-results-map-container {
            width: 100%;
            height: 480px;
            border-radius: 12px;
            border: 1px solid #cbd5e1;
            margin: 30px 0 35px 0;
            box-shadow: 0 4px 18px rgba(0,0,0,0.08);
            display: none;
            overflow: hidden;
            position: relative;
            z-index: 5;
            background: #ffffff;
        }
        .map-container-titlebar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 16px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13px;
            font-weight: 700;
            color: #192a56;
        }
        #google-map-canvas {
            width: 100%;
            height: 435px;
        }
        .leaflet-popup-content-wrapper {
            border-radius: 8px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.15);
            padding: 4px;
        }
        .map-popup-card {
            display: flex;
            gap: 12px;
            align-items: center;
            padding: 6px;
            min-width: 250px;
        }
        .map-popup-card img {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #c0392b;
        }
        .map-popup-info h4 {
            margin: 0 0 3px 0;
            font-size: 15px;
            font-weight: 700;
            color: #192a56;
        }
        .map-popup-info p {
            margin: 0 0 8px 0;
            font-size: 12px;
            color: #b71c1c;
            line-height: 1.35;
        }
        .map-popup-btn {
            display: inline-block;
            background: #192a56;
            color: #ffffff !important;
            font-size: 12px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 4px;
            text-decoration: none !important;
            transition: background 0.2s;
        }
        .map-popup-btn:hover {
            background: #111e3e;
        }

        /* Grid View Layout for Member Results - Exactly 3 Cards per Row */
        .members-stream-container.view-grid {
            display: grid !important;
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            gap: 22px !important;
            width: 100% !important;
        }
        @media (max-width: 991px) {
            .members-stream-container.view-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }
        }
        @media (max-width: 650px) {
            .members-stream-container.view-grid {
                grid-template-columns: 1fr !important;
            }
        }

        /* Hide all non-card elements (clearfix, hr, google-pin) in Grid View so they don't consume grid cells */
        .members-stream-container.view-grid > :not(.member_results) {
            display: none !important;
        }
        .members-stream-container.view-grid hr,
        .members-stream-container.view-grid .google-pin-location,
        .members-stream-container.view-grid > .clearfix {
            display: none !important;
        }

        .members-stream-container.view-grid > .member_results {
            width: 100% !important;
            max-width: 100% !important;
            float: none !important;
            clear: none !important;
            margin: 0 !important;
            padding: 22px 16px !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 12px !important;
            background: #ffffff !important;
            box-shadow: 0 4px 12px rgba(0,0,0,0.04) !important;
            display: flex !important;
            flex-direction: column !important;
            justify-content: space-between !important;
            position: relative !important;
            box-sizing: border-box !important;
            height: 100% !important;
            transition: transform 0.2s ease, box-shadow 0.2s ease !important;
        }
        .members-stream-container.view-grid > .member_results:hover {
            transform: translateY(-3px) !important;
            box-shadow: 0 8px 24px rgba(0,0,0,0.08) !important;
        }
        .members-stream-container.view-grid .grid_element {
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            text-align: center !important;
            gap: 10px !important;
            width: 100% !important;
            height: 100% !important;
            flex-wrap: nowrap !important;
            margin: 0 !important;
            float: none !important;
        }
        .members-stream-container.view-grid .img_section {
            flex: 0 0 auto !important;
            width: 100% !important;
            max-width: 100% !important;
            text-align: center !important;
            margin: 0 0 4px 0 !important;
            padding: 0 !important;
            float: none !important;
        }
        .members-stream-container.view-grid .search_result_image {
            width: 105px !important;
            height: 105px !important;
            border-radius: 50% !important;
            object-fit: cover !important;
            display: block !important;
            margin: 0 auto !important;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08) !important;
        }
        .members-stream-container.view-grid .mid_section {
            flex: 1 1 auto !important;
            width: 100% !important;
            padding: 0 !important;
            text-align: center !important;
            float: none !important;
        }
        .members-stream-container.view-grid .member-search-full-name {
            font-size: 17px !important;
            font-weight: 700 !important;
            color: #192a56 !important;
            display: block !important;
            text-align: center !important;
            margin-bottom: 2px !important;
            line-height: 1.3 !important;
        }
        .members-stream-container.view-grid .member-search-company {
            display: block !important;
            margin: 2px 0 6px 0 !important;
            font-size: 12px !important;
            color: #64748b !important;
            text-align: center !important;
            font-weight: 500 !important;
        }
        .members-stream-container.view-grid .rmargin.inline-block {
            margin: 0 0 6px 0 !important;
            text-align: center !important;
            display: block !important;
        }
        .members-stream-container.view-grid .verified-pill {
            display: inline-flex !important;
            margin: 0 auto 6px auto !important;
        }
        .members-stream-container.view-grid .mid_section p,
        .members-stream-container.view-grid .mid_section small {
            font-size: 12px !important;
            line-height: 1.4 !important;
            text-align: center !important;
            margin-bottom: 4px !important;
        }
        .members-stream-container.view-grid .member-search-description {
            display: -webkit-box !important;
            -webkit-line-clamp: 3 !important;
            -webkit-box-orient: vertical !important;
            overflow: hidden !important;
            margin: 4px 0 6px 0 !important;
        }
        .members-stream-container.view-grid .member-search-location {
            margin: 4px 0 8px 0 !important;
            text-align: center !important;
            display: block !important;
        }
        .members-stream-container.view-grid .favorite.fa-heart,
        .members-stream-container.view-grid .favorite.fa-heart.pull-right {
            position: absolute !important;
            top: 12px !important;
            right: 12px !important;
            float: none !important;
            margin: 0 !important;
            z-index: 2 !important;
        }
        .members-stream-container.view-grid .info_section {
            flex: 0 0 auto !important;
            width: 100% !important;
            min-width: 100% !important;
            max-width: 100% !important;
            margin-top: 10px !important;
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
            background: transparent !important;
            float: none !important;
        }
        .members-stream-container.view-grid .info_section .superior-badge-img,
        .members-stream-container.view-grid .info_section img {
            display: none !important;
        }
        .members-stream-container.view-grid .search_view_listing_button,
        .members-stream-container.view-grid .search_contact_now_button,
        .members-stream-container.view-grid .click-to-call-button {
            height: 34px !important;
            line-height: 20px !important;
            font-size: 12px !important;
            margin-bottom: 6px !important;
            width: 100% !important;
        }

        /* Page Main Title H1 */
        .results-main-h1 {
            color: #c0392b;
            font-size: 32px;
            font-weight: 700;
            margin: 8px 0 16px 0;
            font-family: 'Open Sans', 'Inter', sans-serif;
        }
        .results-divider-line {
            border: 0;
            border-top: 1px solid #e2e8f0;
            margin: 0 0 25px 0;
        }

        /* 5. Member Listing Card Styles (Exact BD Match) */
        .member_results.search_result {
            background: #ffffff !important;
            margin-bottom: 30px !important;
            padding-bottom: 25px !important;
            border-bottom: 1px solid #eeeeee !important;
            position: relative;
        }
        .grid_element {
            display: flex !important;
            align-items: flex-start !important;
            gap: 20px !important;
            flex-wrap: nowrap !important;
        }

        /* Left Circle Photo */
        .img_section {
            flex: 0 0 140px !important;
            width: 140px !important;
            min-width: 140px !important;
            max-width: 140px !important;
            text-align: center !important;
            float: none !important;
            padding: 0 !important;
        }
        .search_result_image {
            width: 130px !important;
            height: 130px !important;
            border-radius: 50% !important;
            object-fit: cover !important;
            display: block !important;
            margin: 0 auto !important;
            box-shadow: 0 4px 14px rgba(0,0,0,0.08) !important;
        }

        /* Center Details Column */
        .mid_section {
            flex: 1 1 auto !important;
            min-width: 0 !important;
            float: none !important;
            width: auto !important;
            padding: 0 10px 0 0 !important;
        }
        .member-search-full-name {
            font-size: 22px !important;
            font-weight: 700 !important;
            color: #192a56 !important;
            text-decoration: none !important;
            display: inline-block !important;
        }
        .member-search-company {
            font-size: 14px !important;
            color: #64748b !important;
            font-weight: 500 !important;
            margin-left: 10px !important;
            display: inline-block !important;
        }
        .favorite.fa-heart,
        .favorite.fa-heart.pull-right {
            float: right !important;
            border-radius: 14px !important;
            background: #f1f5f9 !important;
            border: 1px solid #e2e8f0 !important;
            color: #475569 !important;
            font-weight: 600 !important;
            padding: 4px 12px !important;
            font-size: 11px !important;
            cursor: pointer !important;
            transition: all 0.2s !important;
            box-shadow: none !important;
        }
        .favorite.fa-heart:hover,
        .favorite.fa-heart.active {
            color: #e11d48 !important;
            background: #ffe4e6 !important;
        }
        .favorite.fa-heart span {
            font-family: 'Open Sans', 'Inter', sans-serif !important;
            margin-left: 2px !important;
        }

        /* Verified Pill Badge */
        .verified-pill,
        .verified-member-badge {
            background: #581c2e !important;
            color: #ffffff !important;
            border-radius: 20px !important;
            padding: 2px 10px !important;
            font-size: 11px !important;
            font-weight: 600 !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 4px !important;
            border: none !important;
            margin: 6px 0 10px 0 !important;
        }

        /* All Info Text in Red/Maroon */
        .mid_section p,
        .mid_section p b,
        .mid_section .member_position_in_results,
        .mid_section .top_category_in_results,
        .mid_section .sub_category_in_results,
        .mid_section .member_specialties_in_results,
        .mid_section .member-search-description,
        .mid_section .member-search-location,
        .mid_section small {
            color: #b71c1c !important;
            font-size: 13px !important;
            line-height: 1.5 !important;
        }
        .mid_section b {
            font-weight: 700 !important;
            color: #b71c1c !important;
        }
        .member-search-description {
            margin: 6px 0 8px 0 !important;
        }
        .member-search-location {
            margin-top: 4px !important;
            display: inline-block !important;
        }
        .member-search-location .fa-map-marker {
            color: #c0392b !important;
            margin-right: 4px !important;
        }

        /* Right Action Box with Hands Holding Rosette Badge */
        .info_section {
            flex: 0 0 220px !important;
            width: 220px !important;
            min-width: 220px !important;
            max-width: 220px !important;
            background: #ffffff !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 12px !important;
            padding: 16px 14px !important;
            text-align: center !important;
            box-shadow: 0 2px 8px rgba(0,0,0,0.03) !important;
            float: none !important;
        }
        .info_section .module {
            background: transparent !important;
            border: none !important;
            padding: 0 !important;
            margin: 0 !important;
            box-shadow: none !important;
        }
        .info_section .superior-badge-img,
        .info_section img {
            max-height: 85px !important;
            width: auto !important;
            margin: 0 auto 14px auto !important;
            display: block !important;
        }
        .search_view_listing_button {
            background-color: #192a56 !important;
            border-color: #192a56 !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            font-size: 13px !important;
            padding: 8px 12px !important;
            border-radius: 6px !important;
            text-decoration: none !important;
            margin-bottom: 8px !important;
            border: none !important;
            display: block !important;
            height: 38px !important;
            line-height: 22px !important;
            transition: background 0.2s !important;
        }
        .search_view_listing_button:hover {
            background-color: #111e3e !important;
            border-color: #111e3e !important;
            color: #ffffff !important;
        }
        .search_contact_now_button {
            background-color: #c0392b !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            font-size: 13px !important;
            padding: 8px 12px !important;
            border-radius: 6px !important;
            text-decoration: none !important;
            margin-bottom: 8px !important;
            border: none !important;
            display: block !important;
            height: 38px !important;
            line-height: 22px !important;
            transition: background 0.2s !important;
        }
        .search_contact_now_button:hover {
            background-color: #a82315 !important;
            color: #ffffff !important;
        }
        .click-to-call-button {
            background-color: #ffffff !important;
            border: 1px solid #c0392b !important;
            color: #c0392b !important;
            font-weight: 700 !important;
            font-size: 12px !important;
            padding: 7px 10px !important;
            border-radius: 6px !important;
            display: block !important;
            height: 38px !important;
            line-height: 22px !important;
            width: 100% !important;
        }
        .click-to-call-button:hover {
            background-color: #fdf2f2 !important;
        }

        /* 6. Bottom Newsletter Strip */
        .bottom-newsletter-strip {
            background: #192a56;
            color: #ffffff;
            padding: 14px 0;
            text-align: center;
            font-weight: 600;
            font-size: 15px;
            border-radius: 6px;
            margin-top: 40px;
        }
        .bottom-newsletter-strip a {
            color: #ffffff;
            text-decoration: none;
        }

        /* 7. Floating Chat Widget */
        .floating-chat-bubble-container {
            position: fixed;
            bottom: 25px;
            right: 25px;
            z-index: 9999;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .floating-chat-pill {
            background: #ffffff;
            padding: 10px 18px;
            border-radius: 30px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.12);
            font-weight: 600;
            font-size: 14px;
            color: #222222;
            border: 1px solid #f0f0f0;
        }
        .floating-chat-icon-btn {
            position: relative;
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: #2563eb;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 22px;
            box-shadow: 0 6px 20px rgba(37,99,235,0.4);
            cursor: pointer;
        }
        .floating-chat-badge {
            position: absolute;
            top: -4px;
            right: -4px;
            background: #e11d48;
            color: #ffffff;
            font-size: 10px;
            font-weight: 800;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #ffffff;
        }

        .results-sub-h2 {
            font-size: 16px !important;
            color: #64748b !important;
            font-weight: 500 !important;
            margin: 4px 0 16px 0 !important;
            line-height: 1.4 !important;
        }

        @media (max-width: 768px) {
            .navbar-links-wrapper {
                flex-wrap: wrap;
            }
            .grid_element {
                flex-direction: column !important;
            }
            .img_section,
            .info_section {
                width: 100% !important;
                margin: 0 !important;
            }
            <?php if ($sidebarMobilePos === 'top'): ?>
            .search-page-container > .row {
                display: flex !important;
                flex-direction: column !important;
            }
            .search-sidebar-column {
                order: -1 !important;
            }
            <?php elseif ($sidebarMobilePos === 'hide'): ?>
            .search-sidebar-column {
                display: none !important;
            }
            <?php endif; ?>
        }
    </style>
</head>
<body>



    <!-- 2. Top White Header Bar -->
    <header class="site-top-header">
        <div class="top-header-left">
            
            <a href="home.php">
                <img src="images/logo-1790645318-9085.png" alt="StitchShe" class="site-brand-logo-img" onerror="this.src='https://stitchshe.directoryup.com/images/logo-1790645318-9085.png'">
            </a>
        </div>
        <div class="top-header-right">
            <?php
            $headerProfilePhoto = 'pictures/profile/pimage-445-44-photo.webp';
            if (!empty($_SESSION['user_data']['photo_file'])) {
                $headerProfilePhoto = 'pictures/profile/' . ltrim($_SESSION['user_data']['photo_file'], '/');
            } elseif (!empty($_SESSION['user_data']['profile_photo'])) {
                $headerProfilePhoto = $_SESSION['user_data']['profile_photo'];
            }
            ?>
            <div class="user-welcome-pill" onclick="window.location.href='account/profile.php'">
                <img src="<?= htmlspecialchars($headerProfilePhoto) ?>" alt="Kavitha" onerror="this.onerror=null; this.src='pictures/profile/pimage-445-44-photo.webp';">
                <span>Welcome, Kavitha</span>
                <i class="fa fa-chevron-down"></i>
            </div>
        </div>
    </header>

    <!-- 3. Dark Navy Main Navigation Bar -->
    <nav class="site-main-navbar">
        <ul class="navbar-links-wrapper">
            <li><a href="home.php">Home</a></li>
            <li><a href="javascript:void(0)">Categories</a></li>
            <li><a href="search_results.php" class="active">Search Directory</a></li>
            <li><a href="javascript:void(0)">Website Blog</a></li>
            <li><a href="javascript:void(0)">About Us</a></li>
            <li><a href="javascript:void(0)">Media Galleries</a></li>
            <li><a href="javascript:void(0)">Articles</a></li>
            <li><a href="javascript:void(0)">Job</a></li>
        </ul>
    </nav>

    <!-- 4. Main Body Content Area -->
    <div class="search-page-container">
        <div class="row">

            <?php if ($hasSidebar): ?>
            <!-- Left Sidebar (Dynamic Widgets from Edit Post Settings Sidebar To Use) -->
            <div class="col-md-3 col-sm-4 search-sidebar-column">
                <?= bd_render_sidebar($sidebarToUse, [
                    'postTypeName'        => $postTypeName,
                    'sidebarSearchModule' => $sidebarSearchModule,
                    'searchQuery'         => $searchQuery,
                    'categoryQuery'       => $categoryQuery,
                    'radiusQuery'         => $radiusQuery,
                    'locationQuery'       => $locationQuery,
                    'currentView'         => $currentView,
                    'sort'                => $sort,
                    'postTypeSettings'    => $postTypeSettings,
                    'w'                   => $w ?? []
                ]) ?>
            </div>
            <?php endif; ?>

            <!-- Right Main Results Area (Takes full width if no sidebar selected) -->
            <div class="<?= $hasSidebar ? 'col-md-9 col-sm-8' : 'col-md-12 col-sm-12' ?>">

                <!-- Results Top Bar (Count + Sort + View Icons) -->
                <!-- <div class="results-top-bar">
                    <div class="results-count-badge">
                        Showing 1 - <?= $totalMembers ?> of <?= $totalFound ?> Results
                    </div>
                    <div class="results-view-controls">
                        <select class="form-control" name="overall_rating" style="width: 105px;">
                            <option value="0">Any Rating</option>
                            <option value="1">1+ Star Rating</option>
                            <option value="2">2+ Star Rating</option>
                            <option value="3">3+ Star Rating</option>
                            <option value="4">4+ Star Rating</option>
                            <option value="5">5 Star Rating (Best)</option>
                           
                        </select>
                        <form action="search_results.php" method="GET" style="display:inline-block; margin:0;">
                            <?php if (!empty($searchQuery)): ?><input type="hidden" name="q" value="<?= htmlspecialchars($searchQuery) ?>"><?php endif; ?>
                            <?php if (!empty($locationQuery)): ?><input type="hidden" name="location_value" value="<?= htmlspecialchars($locationQuery) ?>"><?php endif; ?>
                            <input type="hidden" name="view" class="active_view_input" value="<?= htmlspecialchars($currentView) ?>">
                            <select name="sort" onchange="this.form.submit()" class="form-control" style="width: 135px;">
                                <option value="" <?= empty($sort) ? 'selected' : '' ?>>Sort: Default</option>
                                <option value="name ASC" <?= ($sort === 'name ASC' || (empty($sort) && $defaultSort === 'alphabet-asc')) ? 'selected' : '' ?>>Name: A - Z</option>
                                <option value="name DESC" <?= ($sort === 'name DESC' || (empty($sort) && $defaultSort === 'alphabet-desc')) ? 'selected' : '' ?>>Name: Z - A</option>
                                <option value="last_name_asc" <?= ($sort === 'last_name_asc' || (empty($sort) && $defaultSort === 'last_name_asc')) ? 'selected' : '' ?>>Last Name: A - Z</option>
                                <option value="last_name_desc" <?= ($sort === 'last_name_desc' || (empty($sort) && $defaultSort === 'last_name_desc')) ? 'selected' : '' ?>>Last Name: Z - A</option>
                                <option value="userid-desc" <?= ($sort === 'userid-desc' || (empty($sort) && $defaultSort === 'userid-desc')) ? 'selected' : '' ?>>Newest First</option>
                            </select>
                        </form>
                        <a href="javascript:void(0)" class="view-btn-icon <?= $currentView === 'list' ? 'active' : 'inactive' ?>" id="btn-view-list" title="List View"><i class="fa fa-list"></i></a>
                        <a href="javascript:void(0)" class="view-btn-icon <?= $currentView === 'grid' ? 'active' : 'inactive' ?>" id="btn-view-grid" title="Grid View"><i class="bi bi-grid-fill" style="font-size: 15px;"></i></a>
                        <?php if ($showMapOption): ?>
                        <a href="javascript:void(0)" class="view-btn-icon <?= ($autoShowMap || in_array($currentView, ['map', 'location'])) ? 'active' : 'inactive' ?>" id="btn-view-map" title="Location / Map View"><i class="bi bi-geo-alt" style="font-size: 15px;"></i></a>
                        <?php endif; ?>
                    </div>
                </div> -->

                <!-- Page Title H1 & Subtitle H2 from Edit Post Settings -->
                <h1 class="results-main-h1"><?= htmlspecialchars($pageH1) ?></h1>
                <?php if (!empty($pageH2)): ?>
                    <h2 class="results-sub-h2"><?= htmlspecialchars($pageH2) ?></h2>
                <?php endif; ?>
                <hr class="results-divider-line">

                <!-- Members-Only Access Protection Banner (when protect_search_results is active and guest visitor) -->
                <?php if ($isProtectedAccess): ?>
                <div class="members-only-protect-card" style="background: #ffffff; border: 1px solid #fde68a; border-left: 5px solid #d97706; border-radius: 8px; padding: 22px 20px; margin: 15px 0 25px 0; box-shadow: 0 4px 14px rgba(217,119,6,0.08);">
                    <div style="display: flex; gap: 15px; align-items: flex-start;">
                        <div style="width: 42px; height: 42px; border-radius: 50%; background: #fef3c7; display: flex; align-items: center; justify-content: center; color: #d97706; font-size: 18px; flex-shrink: 0;">
                            <i class="fa fa-lock"></i>
                        </div>
                        <div>
                            <h3 style="margin: 0 0 6px 0; font-size: 16px; font-weight: 700; color: #92400e;">Members-Only Content Protection</h3>
                            <p style="margin: 0 0 12px 0; font-size: 13px; color: #78350f; line-height: 1.45;">Search results for this directory are protected and only visible to logged-in members. Please log in or create an account to view full member details.</p>
                            <div style="display: flex; gap: 10px;">
                                <a href="login.php" class="btn btn-sm btn-primary" style="background: #192a56; border-color: #192a56; font-weight: 600; padding: 5px 14px; font-size: 12px;"><i class="fa fa-sign-in"></i> Member Log In</a>
                                <a href="checkout.php" class="btn btn-sm btn-success" style="background: #008767; border-color: #008767; font-weight: 600; padding: 5px 14px; font-size: 12px;"><i class="fa fa-user-plus"></i> Join Now</a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Dynamic Page Header Code from Edit Post Settings -->
                <div class="dynamic-page-header-code-container">
                    <?= renderSearchHeader($pageHeaderCode, $schemaBaseUrl, $schemaCollectionUrl, $dc, $w) ?>
                </div>

                <!-- Dynamic Members Results Loop (Evaluates Page Loop Code from Edit Post Settings) -->
                <div class="members-stream-container <?= ($currentView === 'grid') ? 'view-grid' : 'view-list' ?>">
                    <?php if (empty($members)): ?>
                        <div class="alert alert-warning text-center" style="padding: 40px 20px; font-size: 15px; margin: 20px 0; border-radius: 8px;">
                            <i class="fa fa-search fa-3x text-muted" style="display:block; margin-bottom: 15px;"></i>
                            <h3 class="bold nomargin" style="margin-bottom: 8px; color: #333;">No Results Found</h3>
                            <p class="text-muted" style="font-size: 14px;">We could not find any verified boutiques matching your search criteria.</p>
                            <a href="search_results.php" class="btn btn-primary" style="margin-top: 10px; background: #192a56; border-color: #192a56;">
                                <i class="fa fa-refresh"></i> Clear Filters &amp; View All
                            </a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($members as $index => $m): 
                            // Evaluates dynamic Page Loop Code (search_results_div) from Edit Post Settings
                            $renderedCard = renderSearchLoopItem($pageLoopCode, $m, $index, $schemaBaseUrl, $schemaCollectionUrl, $dc, $w);
                            if ($renderedCard !== '') {
                                echo $renderedCard;
                            } else {
                                echo renderDefaultCard($m, $index, $dc);
                            }
                        endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Standard Pagination Bar (when enableLazyLoad is '0' and total pages > 1) -->
                <?php if ($paginationOption === '0' && $totalPages > 1): ?>
                <div class="search-pagination-bar text-center" style="margin: 30px 0 35px 0;">
                    <ul class="pagination pagination-md" style="margin: 0; box-shadow: 0 2px 8px rgba(0,0,0,0.06); border-radius: 6px;">
                        <?php if ($currentPage > 1): ?>
                            <li><a href="<?= htmlspecialchars(buildPaginationUrl($currentPage - 1)) ?>" aria-label="Previous">&laquo; Prev</a></li>
                        <?php else: ?>
                            <li class="disabled"><span>&laquo; Prev</span></li>
                        <?php endif; ?>

                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <?php if ($p === $currentPage): ?>
                                <li class="active"><span style="background-color: #192a56; border-color: #192a56;"><?= $p ?></span></li>
                            <?php elseif ($p == 1 || $p == $totalPages || abs($p - $currentPage) <= 2): ?>
                                <li><a href="<?= htmlspecialchars(buildPaginationUrl($p)) ?>"><?= $p ?></a></li>
                            <?php elseif ($p == 2 || $p == $totalPages - 1): ?>
                                <li class="disabled"><span>...</span></li>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($currentPage < $totalPages): ?>
                            <li><a href="<?= htmlspecialchars(buildPaginationUrl($currentPage + 1)) ?>" aria-label="Next">Next &raquo;</a></li>
                        <?php else: ?>
                            <li class="disabled"><span>Next &raquo;</span></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <?php elseif ($paginationOption === '1' && $totalFound > $perPageLimit): ?>
                <div class="insta-load-indicator text-center" style="margin: 20px 0 30px 0; color: #64748b; font-size: 13px;">
                    <i class="fa fa-check-circle" style="color: #008767; margin-right: 5px;"></i> Showing first <?= $perPageLimit ?> of <?= $totalFound ?> results (Insta-load enabled)
                </div>
                <?php endif; ?>

                <?php if ($showMapOption): ?>
                <!-- Interactive Location / Map View Container (Positioned at the LAST of member results) -->
                <div id="search-results-map-container" style="display: <?= $autoShowMap ? 'block' : 'none' ?>;">
                    <div class="map-container-titlebar">
                        <span><i class="bi bi-geo-alt-fill" style="color: #c0392b; margin-right: 6px;"></i> <strong>Member Locations Map</strong></span>
                        <button type="button" class="btn btn-xs btn-default" id="btn-close-map" title="Close Map" style="padding: 3px 10px; font-weight: 600; font-size: 11px; border-radius: 4px; border: 1px solid #cbd5e1; color: #64748b; background: #ffffff;">
                            <i class="fa fa-times"></i> Close Map
                        </button>
                    </div>
                    <div id="google-map-canvas" style="width: 100%; height: 435px;"></div>
                </div>
                <?php endif; ?>

                <!-- Dynamic Page Footer Code from Edit Post Settings -->
                <div class="dynamic-page-footer-code-container">
                    <?= renderSearchFooter($pageFooterCode, $dc, $w) ?>
                </div>

                <!-- Bottom Newsletter Bar Matching Screenshot 3 -->
                <div class="bottom-newsletter-strip">
                    Join Our Newsletter &nbsp;&nbsp;&nbsp;&nbsp;|&nbsp;&nbsp;&nbsp;&nbsp; Click to Subscribe &nbsp;<i class="fa-solid fa-circle-chevron-right"></i>
                </div>

            </div>
        </div>
    </div>

    <!-- 7. Floating Chat Widget Matching Screenshot 3 -->
    <div class="floating-chat-bubble-container">
        <div class="floating-chat-pill">Chat with us 👋</div>
        <div class="floating-chat-icon-btn">
            <i class="bi bi-chat-fill"></i>
            <span class="floating-chat-badge">1</span>
        </div>
    </div>

    <!-- 8. Interactive Scripts & Map Logic -->
    <?php
    $mapMembersData = [];
    foreach ($members as $mem) {
        if (!empty($mem['lat']) && !empty($mem['lon'])) {
            $mapMembersData[] = [
                'id' => (int)($mem['id'] ?? 0),
                'name' => (string)($mem['name'] ?? ''),
                'company' => (string)($mem['company'] ?? ''),
                'category' => (string)($mem['category'] ?? ''),
                'location' => (string)($mem['location'] ?: ($mem['city'] ?? 'India')),
                'image' => (string)($mem['image'] ?? ''),
                'phone' => (string)($mem['phone'] ?? ''),
                'lat' => (float)$mem['lat'],
                'lng' => (float)$mem['lon'],
                'link' => !empty($mem['filename']) ? '/CloneBD-Site-58413/' . (string)ltrim($mem['filename'], '/') : 'search_results.php'
            ];
        }
    }
    ?>
    <script>
        var memberLocations = <?= json_encode($mapMembersData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        var googleMapInstance = null;
        var googleMarkers = [];

        var googleMapsReady = false;
        window.initGoogleMapReady = function() {
            googleMapsReady = true;
            if ($('#search-results-map-container').is(':visible') && !googleMapInstance) {
                initGoogleMap();
            }
        };

        // Fail-safe handler for Google Maps authentication error on localhost
        window.gm_authFailure = function() {
            renderMapEmbedFallback();
        };

        function renderMapEmbedFallback() {
            var $target = $('#google-map-canvas');
            if (!$target.length) $target = $('#search-results-map-container');
            var firstLoc = memberLocations.length > 0 && memberLocations[0].location ? memberLocations[0].location : 'India';
            var embedQuery = encodeURIComponent(firstLoc + ', India');
            $target.html('<iframe width="100%" height="435" frameborder="0" style="border:0; width:100%; height:435px;" src="https://maps.google.com/maps?q=' + embedQuery + '&t=&z=6&ie=UTF8&iwloc=&output=embed" allowfullscreen></iframe>');
        }

        async function initGoogleMap() {
            var $mapContainer = $('#search-results-map-container');
            $mapContainer.slideDown(250);

            var mapCanvasEl = document.getElementById('google-map-canvas') || document.getElementById('search-results-map-container');

            try {
                if (typeof google === 'undefined' || typeof google.maps === 'undefined') {
                    renderMapEmbedFallback();
                    return;
                }

                if (google.maps.importLibrary) {
                    await google.maps.importLibrary("maps");
                }

                if (!googleMapInstance) {
                    var mapOptions = {
                        zoom: 5,
                        center: { lat: 20.5937, lng: 78.9629 }, // Center of India
                        mapTypeId: google.maps.MapTypeId.ROADMAP,
                        scrollwheel: false,
                        streetViewControl: false,
                        mapTypeControl: true
                    };
                    googleMapInstance = new google.maps.Map(mapCanvasEl, mapOptions);

                    var bounds = new google.maps.LatLngBounds();
                    var infoWindow = new google.maps.InfoWindow();

                    if (Array.isArray(memberLocations) && memberLocations.length > 0) {
                        memberLocations.forEach(function(m) {
                            if (m.lat && m.lng) {
                                var position = new google.maps.LatLng(m.lat, m.lng);
                                var marker = new google.maps.Marker({
                                    position: position,
                                    map: googleMapInstance,
                                    title: m.name,
                                    animation: google.maps.Animation.DROP
                                });

                                var contentString = '<div class="map-popup-card">' +
                                    '<img src="' + m.image + '" alt="' + m.name + '">' +
                                    '<div class="map-popup-info">' +
                                        '<h4>' + m.name + '</h4>' +
                                        '<p><b>' + m.category + '</b><br><i class="fa fa-map-marker" style="color:#c0392b;"></i> ' + m.location + '</p>' +
                                        '<a href="' + m.link + '" class="map-popup-btn" target="_blank">View Listing</a>' +
                                    '</div>' +
                                '</div>';

                                marker.addListener('click', function() {
                                    infoWindow.setContent(contentString);
                                    infoWindow.open(googleMapInstance, marker);
                                });

                                googleMarkers.push(marker);
                                bounds.extend(position);
                            }
                        });

                        if (googleMarkers.length > 0) {
                            googleMapInstance.fitBounds(bounds);
                            var listener = google.maps.event.addListener(googleMapInstance, "idle", function() { 
                                if (googleMapInstance.getZoom() > 14) googleMapInstance.setZoom(14); 
                                google.maps.event.removeListener(listener); 
                            });
                        }
                    } else {
                        renderMapEmbedFallback();
                    }
                } else {
                    setTimeout(function() {
                        google.maps.event.trigger(googleMapInstance, 'resize');
                        if (googleMarkers.length > 0) {
                            var bounds = new google.maps.LatLngBounds();
                            googleMarkers.forEach(function(m) { bounds.extend(m.getPosition()); });
                            googleMapInstance.fitBounds(bounds);
                        }
                    }, 100);
                }
            } catch (err) {
                console.error("Google Maps init error:", err);
                renderMapEmbedFallback();
            }
        }

        var activeLayout = '<?= ($currentView === "grid") ? "grid" : "list" ?>';

        function setLayout(layoutMode, savePref) {
            if (savePref === undefined) savePref = true;
            activeLayout = (layoutMode === 'grid') ? 'grid' : 'list';
            var $container = $('.members-stream-container');

            if (activeLayout === 'grid') {
                $('#btn-view-grid').removeClass('inactive').addClass('active');
                $('#btn-view-list').removeClass('active').addClass('inactive');
                $container.removeClass('view-list').addClass('view-grid');
            } else {
                $('#btn-view-list').removeClass('inactive').addClass('active');
                $('#btn-view-grid').removeClass('active').addClass('inactive');
                $container.removeClass('view-grid').addClass('view-list');
            }

            $('.active_view_input').val(activeLayout);

            if (savePref) {
                localStorage.setItem('stitchshe_layout_preference', activeLayout);
                if (window.history && window.history.replaceState) {
                    var url = new URL(window.location);
                    url.searchParams.set('view', activeLayout);
                    window.history.replaceState({}, '', url.toString());
                }
            }
        }

        function showMapAtBottom(smoothScroll) {
            if (smoothScroll === undefined) smoothScroll = true;
            $('#btn-view-map').removeClass('inactive').addClass('active');
            initGoogleMap();

            if (smoothScroll) {
                setTimeout(function() {
                    var $mapContainer = $('#search-results-map-container');
                    if ($mapContainer.length && $mapContainer.offset()) {
                        $('html, body').animate({
                            scrollTop: $mapContainer.offset().top - 70
                        }, 400);
                    }
                }, 150);
            }
        }

        function hideMap() {
            $('#btn-view-map').removeClass('active').addClass('inactive');
            $('#search-results-map-container').slideUp(200);
        }

        function toggleMap() {
            var $mapContainer = $('#search-results-map-container');
            if ($mapContainer.is(':visible')) {
                hideMap();
            } else {
                showMapAtBottom(true);
            }
        }

        function clickToCall(element, hideFlag = true) {
            var userToken = $(element).attr("data-token");
            if (hideFlag) {
                $(element).siblings(".phone-revealed, .myphoneHide").show().removeClass("hide");
                $(element).remove();
            } else {
                $(element).addClass("hide").siblings(".phone-revealed, .myphoneHide").show().removeClass("hide");
            }
        }

        $(document).ready(function() {
            var currentViewParam = '<?= htmlspecialchars($currentView) ?>';
            var savedLayout = localStorage.getItem('stitchshe_layout_preference') || 'list';

            // 1. Initialise Card Layout (List vs Grid)
            if (currentViewParam === 'grid') {
                setLayout('grid', false);
            } else if (currentViewParam === 'list') {
                setLayout('list', false);
            } else if (savedLayout === 'grid') {
                setLayout('grid', false);
            } else {
                setLayout('list', false);
            }

            // 2. Initialise Map display if requested via URL or auto-triggered by Edit Post Settings
            var showMapOptionEnabled = <?= $showMapOption ? 'true' : 'false' ?>;
            var autoShowMapInit = <?= $autoShowMap ? 'true' : 'false' ?>;

            if (showMapOptionEnabled && (currentViewParam === 'map' || currentViewParam === 'location' || autoShowMapInit)) {
                showMapAtBottom(false);
            }

            // 3. View buttons click handlers
            $('#btn-view-list').on('click', function(e) {
                e.preventDefault();
                setLayout('list', true);
            });

            $('#btn-view-grid').on('click', function(e) {
                e.preventDefault();
                setLayout('grid', true);
            });

            // Map button: Keeps current layout (list or grid) and toggles map at the LAST of results!
            $('#btn-view-map').on('click', function(e) {
                e.preventDefault();
                toggleMap();
            });

            // Close Map button on map titlebar
            $('#btn-close-map').on('click', function(e) {
                e.preventDefault();
                hideMap();
            });

            // Geolocation crosshair button in sidebar
            $('#detect_location_btn').on('click', function() {
                var $icon = $(this);
                if (!navigator.geolocation) {
                    alert("Geolocation is not supported by your browser.");
                    return;
                }
                $icon.removeClass('bi-crosshair').addClass('fa fa-spinner fa-spin');
                navigator.geolocation.getCurrentPosition(function(position) {
                    var lat = position.coords.latitude;
                    var lon = position.coords.longitude;
                    fetch('https://nominatim.openstreetmap.org/reverse?format=json&lat=' + lat + '&lon=' + lon)
                        .then(function(res) { return res.json(); })
                        .then(function(data) {
                            var city = (data.address && (data.address.city || data.address.town || data.address.village || data.address.state_district || data.address.state)) || '';
                            if (city) {
                                $('#location_input').val(city);
                            } else {
                                $('#location_input').val(lat.toFixed(3) + ', ' + lon.toFixed(3));
                            }
                            $icon.removeClass('fa fa-spinner fa-spin').addClass('bi-crosshair');
                            $('#sidebar-search-form').submit();
                        })
                        .catch(function() {
                            $icon.removeClass('fa fa-spinner fa-spin').addClass('bi-crosshair');
                            $('#sidebar-search-form').submit();
                        });
                }, function(error) {
                    $icon.removeClass('fa fa-spinner fa-spin').addClass('bi-crosshair');
                    alert("Unable to detect location. Please type your city or post code.");
                }, { timeout: 8000 });
            });

            // Heart favorite toggle
            $('.favorite.fa-heart').on('click', function(e) {
                e.preventDefault();
                $(this).toggleClass('active');
            });
        });
    </script>
</body>
</html>
