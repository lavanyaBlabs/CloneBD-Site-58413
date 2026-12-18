<?php
// search_results.php - Dynamic Member Search Results (Pixel-Perfect Brilliant Directories Style)
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api-search.php';
require_once __DIR__ . '/bd_template_helpers.php';

// Check if a specific post type is requested (data_id > 1)
$explicitTypeId = (int)($_GET['data_id'] ?? $_GET['type_id'] ?? 0);
$tidParam = (int)($_GET['tid'] ?? 0);
$dataIdParam = $explicitTypeId;
if ($dataIdParam <= 0 && $tidParam > 1) {
    // Task 11: Distinguish member category tid (list_services) from post-type data_id
    $isMemberCategoryTid = false;
    $pdoTmp = getDbConnection();
    if ($pdoTmp) {
        try {
            $stSvc = $pdoTmp->prepare("SELECT service_id FROM list_services WHERE service_id = ? LIMIT 1");
            $stSvc->execute([$tidParam]);
            $isMemberCategoryTid = (bool)$stSvc->fetchColumn();
        } catch (\Throwable $e) {}
    }
    if (!$isMemberCategoryTid) {
        $dataIdParam = $tidParam;
    }
}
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
    'sub_category_in_results' => 1
];

// 4. Capture Search Query Filters
$searchQuery      = trim((string)($_GET['q'] ?? ''));
$locationQuery    = trim((string)($_GET['location_value'] ?? $_GET['location'] ?? ''));
$categoryQuery    = trim((string)($_GET['category'] ?? $_GET['service'] ?? $_GET['profession'] ?? ''));
$subCategoryQuery = trim((string)($_GET['sub_category'] ?? $_GET['service_id'] ?? $_GET['sub_category_value'] ?? $_GET['ttid'] ?? $_GET['tid'] ?? ''));
$radiusQuery      = trim((string)($_GET['radius'] ?? ''));
$sort             = trim((string)($_GET['sort'] ?? ''));
$rating           = (int)($_GET['overall_rating'] ?? 0);
$currentView      = trim((string)($_GET['view'] ?? 'grid'));
if (!in_array($currentView, ['list', 'grid', 'map', 'location'])) {
    $currentView = 'grid';
}

// 4b. Dynamic Category Display Name Resolution from Local Database
$categoryDisplayName = '';
$displayTarget = $subCategoryQuery !== '' ? $subCategoryQuery : $categoryQuery;
if ($displayTarget !== '') {
    $pdo = getDbConnection();
    if ($pdo) {
        $stmtC = $pdo->prepare("SELECT name FROM list_services WHERE filename = ? OR service_id = ? OR name = ? LIMIT 1");
        $stmtC->execute([$displayTarget, is_numeric($displayTarget) ? (int)$displayTarget : 0, $displayTarget]);
        $cRow = $stmtC->fetch(PDO::FETCH_ASSOC);
        if ($cRow) {
            $categoryDisplayName = $cRow['name'];
        } else {
            $stmtP = $pdo->prepare("SELECT name FROM list_professions WHERE filename = ? OR profession_id = ? OR name = ? LIMIT 1");
            $stmtP->execute([$displayTarget, is_numeric($displayTarget) ? (int)$displayTarget : 0, $displayTarget]);
            $pRow = $stmtP->fetch(PDO::FETCH_ASSOC);
            if ($pRow) {
                $categoryDisplayName = $pRow['name'];
            }
        }
    }
    if (empty($categoryDisplayName)) {
        $categoryDisplayName = ucwords(str_replace(['-', '_'], ' ', $displayTarget));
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

// ==============================================================
// DYNAMIC ALWAYS_ON & MEMBERS-ONLY ACCESS CONTROL (Requirements 1, 2, 3, 4)
// Table: data_categories | Column: always_on (0 = Login members only, 1 = All members can view)
// ==============================================================
$alwaysOn = 1; // Default: All members can view
$pdo = getDbConnection();
if ($pdo) {
    try {
        $stmtAO = $pdo->prepare("SELECT `always_on` FROM `data_categories` WHERE `data_id` = ? LIMIT 1");
        $stmtAO->execute([BD_POST_TYPE_ID]);
        $aoVal = $stmtAO->fetchColumn();
        if ($aoVal !== false && $aoVal !== null) {
            $alwaysOn = (int)$aoVal;
        }
    } catch (\Throwable $e) {
        error_log("Failed to fetch always_on from data_categories: " . $e->getMessage());
    }
}

// Check if member is logged in (must be an active logged-in frontend member)
$isLoggedIn = false;
$loggedInUserId = 0;
if (!empty($_SESSION['member_logged_in']) && !empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0) {
    $loggedInUserId = (int)$_SESSION['user_id'];
    $isLoggedIn = true;
} elseif (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0 && !isset($_SESSION['member_logged_in'])) {
    $loggedInUserId = (int)$_SESSION['user_id'];
    $isLoggedIn = true;
}

$headerUserName = '';
$headerProfilePhoto = '';

if ($isLoggedIn && $loggedInUserId > 0) {
    $pdoMember = $pdo ?: getDbConnection();
    if ($pdoMember) {
        try {
            $stmtMember = $pdoMember->prepare("SELECT u.user_id, u.first_name, u.last_name, u.company,
                (SELECT ph.file FROM users_photo ph WHERE ph.user_id = u.user_id AND ph.type = 'photo' ORDER BY ph.photo_id DESC LIMIT 1) AS photo_file
                FROM users_data u
                WHERE u.user_id = ? LIMIT 1");
            $stmtMember->execute([$loggedInUserId]);
            $userData = $stmtMember->fetch(PDO::FETCH_ASSOC);
            if ($userData) {
                // Dynamically resolve member first name
                $firstName = trim((string)($userData['first_name'] ?? ''));
                if (!empty($firstName)) {
                    $parts = preg_split('/\s+/', $firstName);
                    $headerUserName = !empty($parts[0]) ? $parts[0] : $firstName;
                } elseif (!empty($userData['last_name'])) {
                    $headerUserName = trim((string)$userData['last_name']);
                } elseif (!empty($userData['company'])) {
                    $headerUserName = trim((string)$userData['company']);
                }

                // Dynamically resolve actual profile photo (never a dummy or fallback image)
                $photoFile = trim((string)($userData['photo_file'] ?? ''));
                if (!empty($photoFile) && !preg_match('/(noun-|default|placeholder|avatar|dummy)/i', $photoFile)) {
                    if (str_starts_with($photoFile, 'http://') || str_starts_with($photoFile, 'https://')) {
                        $headerProfilePhoto = $photoFile;
                    } else {
                        $cleanPhoto = ltrim($photoFile, '/');
                        if (file_exists(__DIR__ . '/pictures/profile/' . $cleanPhoto)) {
                            $headerProfilePhoto = 'pictures/profile/' . $cleanPhoto;
                        } else {
                            $headerProfilePhoto = 'https://stitchshe.directoryup.com/pictures/profile/' . $cleanPhoto;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log("Error resolving logged-in user in search_results.php: " . $e->getMessage());
        }
    }

    // Fallback name from session user_data if database returned no name
    if (empty($headerUserName)) {
        if (!empty($_SESSION['user_data']['first_name'])) {
            $parts = preg_split('/\s+/', trim((string)$_SESSION['user_data']['first_name']));
            $headerUserName = !empty($parts[0]) ? $parts[0] : trim((string)$_SESSION['user_data']['first_name']);
        } elseif (!empty($_SESSION['user_name'])) {
            $parts = preg_split('/\s+/', trim((string)$_SESSION['user_name']));
            $headerUserName = !empty($parts[0]) ? $parts[0] : trim((string)$_SESSION['user_name']);
        } elseif (!empty($_SESSION['user_data']['company'])) {
            $headerUserName = trim((string)$_SESSION['user_data']['company']);
        }
    }

    // Fallback photo from session ONLY if present (never a placeholder/dummy image)
    if (empty($headerProfilePhoto) && !empty($_SESSION['user_data']['photo_file'])) {
        $sessPhoto = trim((string)$_SESSION['user_data']['photo_file']);
        if (!empty($sessPhoto) && !preg_match('/(noun-|default|placeholder|avatar|dummy)/i', $sessPhoto)) {
            $cleanPhoto = ltrim($sessPhoto, '/');
            if (file_exists(__DIR__ . '/pictures/profile/' . $cleanPhoto)) {
                $headerProfilePhoto = 'pictures/profile/' . $cleanPhoto;
            } else {
                $headerProfilePhoto = 'https://stitchshe.directoryup.com/pictures/profile/' . $cleanPhoto;
            }
        }
    }
}

// Restriction condition: Value 0 = Login members only. If visitor is not logged in, block access.
$isAccessRestricted = ($alwaysOn === 0 && !$isLoggedIn);

$subscriptionFilterId = (int)($_GET['subscription_id'] ?? 0);
$planSlugFilter = trim((string)($_GET['plan_slug'] ?? $_GET['subscription_filename'] ?? ''), " \t\n\r\0\x0B/");
if ($subscriptionFilterId <= 0 && $planSlugFilter !== '' && function_exists('bd_resolve_subscription_plan')) {
    $resolvedFilterPlan = bd_resolve_subscription_plan($planSlugFilter);
    if (!empty($resolvedFilterPlan['subscription_id'])) {
        $subscriptionFilterId = (int)$resolvedFilterPlan['subscription_id'];
    }
}
if ($subscriptionFilterId > 0) {
    $filterPlan = function_exists('getSubscription') ? getSubscription($subscriptionFilterId) : [];
    if (!empty($filterPlan['subscription_name']) && empty($searchQuery) && empty($categoryQuery)) {
        $pageH1 = trim((string)$filterPlan['subscription_name']) . ' Directory';
    }
}

if ($isAccessRestricted) {
    // When restricted, member data must not be retrieved or rendered
    $allMatchedMembers = [];
    $totalFound = 0;
    $members = [];
    $totalMembers = 0;
    $totalPages = 1;
    $currentPage = 1;
    $perPageLimit = 10;
} else {
    // Fetch Filtered Members (combines BD Cloud API + Local MySQL users_data with dynamic sort, keyword level, priority & category)
    $allMatchedMembers = getDetailedSearchResults($searchQuery, $locationQuery, $sort, $rating, $defaultSort, $keywordFilter, $ignorePriority, $categoryQuery, $subCategoryQuery);
    if ($subscriptionFilterId > 0) {
        $allMatchedMembers = array_values(array_filter($allMatchedMembers, static function ($m) use ($subscriptionFilterId) {
            return (int)($m['subscription_id'] ?? 0) === $subscriptionFilterId;
        }));
    }

    // Task 11: Apply City, Category (tid/ttid), and Free/Paid Membership Plan (plan_type) filters before pagination
    $msfCity = trim((string)($_GET['city'] ?? ''));
    $msfCatId = (int)($_GET['ttid'] ?? $_GET['tid'] ?? 0);
    $msfPlanType = strtolower(trim((string)($_GET['plan_type'] ?? '')));
    if (!in_array($msfPlanType, ['free', 'paid'], true)) {
        $msfPlanType = '';
    }
    $msfHasFilters = ($msfCity !== '' || $msfCatId > 0 || $msfPlanType !== '');

    if ($msfHasFilters) {
        $msfPdo = $pdo ?: getDbConnection();
        $msfCatUserSet = null;
        if ($msfCatId > 0 && $msfPdo) {
            $msfCatUserSet = [];
            try {
                $stCatU = $msfPdo->prepare("SELECT DISTINCT u.user_id FROM users_data u WHERE u.active = 2 AND (u.profession_id = ? OR EXISTS (SELECT 1 FROM rel_services rs WHERE rs.user_id = u.user_id AND rs.service_id = ?) OR EXISTS (SELECT 1 FROM rel_services rs INNER JOIN list_services ls ON ls.service_id = rs.service_id WHERE rs.user_id = u.user_id AND ls.master_id = ?))");
                $stCatU->execute([$msfCatId, $msfCatId, $msfCatId]);
                foreach ($stCatU->fetchAll(PDO::FETCH_COLUMN) as $uid) {
                    $msfCatUserSet[(int)$uid] = true;
                }
            } catch (\Throwable $e) {}
        }

        $msfPlanIds = null;
        if ($msfPlanType !== '' && $msfPdo) {
            $msfPlanIds = [];
            try {
                $stPlan = $msfPdo->query("SELECT subscription_id, profile_type, monthly_amount, yearly_amount, initial_amount FROM subscription_types WHERE searchable = 1");
                foreach ($stPlan->fetchAll(PDO::FETCH_ASSOC) as $pRow) {
                    $pId = (int)($pRow['subscription_id'] ?? 0);
                    if ($pId <= 0) continue;
                    $pType = strtolower(trim((string)($pRow['profile_type'] ?? '')));
                    $isPaidPlan = ($pType === 'paid' || (float)($pRow['monthly_amount'] ?? 0) > 0 || (float)($pRow['yearly_amount'] ?? 0) > 0 || (float)($pRow['initial_amount'] ?? 0) > 0);
                    if (($msfPlanType === 'paid' && $isPaidPlan) || ($msfPlanType === 'free' && !$isPaidPlan && $pType === 'free')) {
                        $msfPlanIds[] = $pId;
                    }
                }
            } catch (\Throwable $e) {}
        }

        $allMatchedMembers = array_values(array_filter($allMatchedMembers, static function ($m) use ($msfCity, $msfCatUserSet, $msfPlanIds) {
            if ($msfCity !== '' && strcasecmp(trim((string)($m['city'] ?? '')), $msfCity) !== 0) {
                return false;
            }
            if ($msfCatUserSet !== null && empty($msfCatUserSet[(int)($m['id'] ?? $m['user_id'] ?? 0)])) {
                return false;
            }
            if ($msfPlanIds !== null && !in_array((int)($m['subscription_id'] ?? 0), $msfPlanIds, true)) {
                return false;
            }
            return true;
        }));
    }

    // Task 12: Execute synchronized Widget ID 164 ('Bootstrap Theme - Member Results') in filter-only mode
    $dlfCountry = strtoupper(trim((string)($_GET['dlf_country'] ?? '')));
    $dlfStateRaw = trim((string)($_GET['dlf_state'] ?? ''));
    $dlfCityRaw = trim((string)($_GET['dlf_city'] ?? ''));
    $dlfHasAnyInput = false;

    $GLOBALS['bd_widget164_filter_only'] = true;
    $GLOBALS['bd_widget164_task12_result'] = null;
    bd_render_widget('Bootstrap Theme - Member Results', [
        'w' => array_merge($w ?? [], ['database' => 'launc58413_directory'])
    ]);
    $GLOBALS['bd_widget164_filter_only'] = false;

    $dlfWidgetResult = is_array($GLOBALS['bd_widget164_task12_result']) ? $GLOBALS['bd_widget164_task12_result'] : null;
    unset($GLOBALS['bd_widget164_task12_result']);

    if ($dlfWidgetResult && !empty($dlfWidgetResult['active'])) {
        $dlfHasAnyInput = true;
        if (empty($dlfWidgetResult['valid'])) {
            $allMatchedMembers = [];
        } else {
            $dlfUserSet = array_flip(array_map('intval', $dlfWidgetResult['ids'] ?? []));
            $allMatchedMembers = array_values(array_filter($allMatchedMembers, static function ($m) use ($dlfUserSet) {
                return isset($dlfUserSet[(int)($m['id'] ?? $m['user_id'] ?? 0)]);
            }));
        }
    }

    $totalFound = count($allMatchedMembers);

    // Pagination & "Search Results per Page" handling
    $perPageLimit = !empty($postTypeSettings['per_page']) && is_numeric($postTypeSettings['per_page']) ? (int)$postTypeSettings['per_page'] : 10;
    $currentPage = max(1, (int)($_GET['page'] ?? 1));
    $totalPages = ($perPageLimit > 0) ? max(1, (int)ceil($totalFound / $perPageLimit)) : 1;
    if ($currentPage > $totalPages) {
        $currentPage = $totalPages;
    }

    $offset = 0;
    if ($paginationOption === '0' || !empty($msfHasFilters) || !empty($dlfHasAnyInput)) {
        // Standard Pagination mode (also enabled when Task 11 or Task 12 filters are active)
        $offset = ($currentPage - 1) * $perPageLimit;
        $members = array_slice($allMatchedMembers, $offset, $perPageLimit);
    } else {
        // Insta-Load or Hide Pagination mode
        $members = ($perPageLimit > 0 && count($allMatchedMembers) > $perPageLimit) ? array_slice($allMatchedMembers, 0, $perPageLimit) : $allMatchedMembers;
    }
    $totalMembers = count($members);
}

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
$protectSearchResults = ($alwaysOn === 0);
$isProtectedAccess = $isAccessRestricted;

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
if (!function_exists('buildPaginationUrl')) {
    function buildPaginationUrl(int $targetPage): string {
        $params = $_GET;
        $params['page'] = $targetPage;
        return '?' . http_build_query($params);
    }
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
        html, body {
            background-color: #ffffff;
            font-family: 'Open Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #333333;
            margin: 0;
            padding: 0;
            max-width: 100%;
            overflow-x: hidden;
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
            justify-content: flex-end;
            gap: 15px;
        }
        .user-welcome-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            padding: 4px 12px 4px 6px;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.2s, border-color 0.2s;
        }
        .user-welcome-pill:hover {
            background-color: #f1f5f9;
        }
        .user-profile-avatar-container {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            line-height: 0;
        }
        .user-profile-avatar-container:empty {
            display: none;
        }
        .user-welcome-pill img,
        .user-profile-avatar {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            object-fit: cover;
            display: block;
        }
        .user-welcome-pill span,
        .user-profile-name {
            font-size: 13px;
            font-weight: 500;
            color: #334155;
            white-space: nowrap;
        }
        .user-welcome-pill i,
        .user-profile-chevron {
            font-size: 10px;
            color: #94a3b8;
            margin-left: 2px;
        }

        /* Guest Header Actions (when visitor not logged in) */
        .guest-header-actions {
            display: flex;
            align-items: center;
            gap: 18px;
        }
        .guest-header-phone {
            font-size: 13.5px;
            font-weight: 700;
            color: #222222;
        }
        .guest-header-link {
            font-size: 13px;
            font-weight: 600;
            color: #333333;
            text-decoration: none !important;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: color 0.15s ease;
        }
        .guest-header-link:hover {
            color: #000000;
            text-decoration: none !important;
        }
        .btn-guest-join {
            background-color: #222222;
            color: #ffffff !important;
            border: 1px solid #222222;
            border-radius: 4px;
            padding: 6px 14px;
            font-size: 12.5px;
            font-weight: 600;
            text-decoration: none !important;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background-color 0.15s ease;
        }
        .btn-guest-join:hover {
            background-color: #111111;
            color: #ffffff !important;
        }

        /* Members Only Restriction Card - Exact Match to Screenshot */
        .members-only-restriction-wrapper {
            background-color: #f8fafc;
            min-height: 480px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px 20px 80px 20px;
            box-sizing: border-box;
        }
        .members-only-restriction-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            width: 100%;
            max-width: 820px;
            padding: 55px 40px;
            text-align: center;
            box-sizing: border-box;
        }
        .restriction-title {
            font-size: 34px;
            font-weight: 400;
            color: #222222;
            margin: 0 0 16px 0;
            line-height: 1.25;
            font-family: inherit;
        }
        .restriction-subtitle {
            font-size: 21px;
            color: #4b5563;
            margin: 0 0 32px 0;
            font-weight: 400;
            line-height: 1.4;
        }
        .link-login {
            color: #d9534f;
            font-weight: 700;
            text-decoration: none !important;
        }
        .link-login:hover {
            color: #c9302c;
            text-decoration: underline !important;
        }
        .link-join {
            color: #1e395b;
            font-weight: 700;
            text-decoration: none !important;
        }
        .link-join:hover {
            color: #152943;
            text-decoration: underline !important;
        }
        .restriction-btn-wrap {
            margin-top: 10px;
        }
        .btn-back-previous {
            background-color: #2c3e50;
            color: #ffffff !important;
            font-size: 14.5px;
            font-weight: 600;
            padding: 10px 28px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            display: inline-block;
            text-decoration: none !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
            transition: background-color 0.15s ease;
        }
        .btn-back-previous:hover {
            background-color: #1a252f;
            color: #ffffff !important;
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
            font-size: 19px;
            font-weight: 700;
            color: #1e293b;
            margin: 0 0 16px 0;
        }
        .sidebar-search-card .form-group {
            margin-bottom: 14px;
        }
        .sidebar-search-card label {
            font-size: 13.5px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 6px;
            display: block;
        }
        .sidebar-search-card .form-control,
        .sidebar-search-card select.form-control {
            height: 44px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            font-size: 13.5px;
            color: #334155;
            padding: 8px 12px;
            box-shadow: none;
            width: 100%;
            background-color: #ffffff;
            transition: border-color 0.15s ease;
        }
        .sidebar-search-card select.form-control:focus,
        .sidebar-search-card .form-control:focus {
            border-color: #192a56;
            outline: none;
        }
        .sidebar-search-card .location-input-wrap {
            position: relative;
        }
        .sidebar-search-card .location-input-wrap input {
            padding-right: 36px;
        }
        .sidebar-search-card .location-detect-icon {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 16px;
            cursor: pointer;
            transition: color 0.15s;
        }
        .sidebar-search-card .location-detect-icon:hover {
            color: #192a56;
        }
        .btn-search-submit,
        .sidebar-search-card .btn-search-submit {
            background-color: #2563eb !important;
            color: #ffffff !important;
            font-weight: 700;
            font-size: 14px;
            height: 44px;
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

        .sidebar-newsletter-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 24px 20px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.03);
            margin-bottom: 22px;
            text-align: center;
        }
        .sidebar-newsletter-title {
            font-size: 18px;
            font-weight: 700;
            color: #1e293b;
            margin: 0 0 16px 0;
            text-align: center;
        }
        .btn-subscribe-cta {
            background-color: #192a56;
            color: #ffffff;
            font-weight: 700;
            font-size: 14px;
            height: 44px;
            border-radius: 6px;
            border: none;
            width: 100%;
            cursor: pointer;
            transition: background-color 0.2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
        }
        .btn-subscribe-cta:hover {
            background-color: #111e3e;
            color: #ffffff;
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
            color: #475569;
            font-size: 14px;
            font-weight: 500;
        }
        .results-view-controls {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .results-view-controls .form-control {
            display: inline-block;
            height: 34px;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            font-size: 13px;
            color: #334155;
            background-color: #ffffff;
            box-shadow: none;
            padding: 4px 10px;
        }
        .results-view-controls .form-control:focus {
            border-color: #192a56;
            outline: none;
        }
        .view-btn-icon {
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none !important;
            transition: all 0.2s ease;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #64748b;
        }
        .view-btn-icon.active {
            background: #212529 !important;
            color: #ffffff !important;
            border-color: #212529 !important;
        }
        .view-btn-icon.inactive {
            color: #64748b !important;
            background: #ffffff !important;
            border-color: #cbd5e1 !important;
        }
        .view-btn-icon:hover {
            border-color: #94a3b8 !important;
            color: #1e293b !important;
        }
        .view-btn-icon.active:hover {
            background: #000000 !important;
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

        /* Task 22: Grid View design CSS is dynamically loaded from synchronized Widget 164 (#bd-task22-grid-styles) */

        /* Page Main Title H1 */
        .results-main-h1 {
            color: #2c3e50;
            font-size: 28px;
            font-weight: 600;
            margin: 8px 0 16px 0;
            font-family: 'Open Sans', 'Inter', sans-serif;
        }
        .results-divider-line {
            border: 0;
            border-top: 1px solid #e2e8f0;
            margin: 0 0 25px 0;
        }

        /* 5. Member Listing Card Styles: Legacy List View CSS removed (now dynamically loaded from Widget 164 #bd-task23-list-styles) */
        /* Task 23 List View: Minimal visual parity fixes for local renderer inline styles */
        .member_results .members-stream-container.view-list:not(.bd-member-grid-row) .mid_section .favorite.fa-heart {
            border-radius: 8px !important;
            background: #e0e0e0 !important;
            border: none !important;
            color: #424242 !important;
            padding: 2px 8px !important;
            font-size: 11px !important;
            font-weight: 600 !important;
            line-height: 20px !important;
            box-shadow: none !important;
        }
        .member_results .members-stream-container.view-list:not(.bd-member-grid-row) .mid_section .favorite.fa-heart:hover,
        .member_results .members-stream-container.view-list:not(.bd-member-grid-row) .mid_section .favorite.fa-heart.active {
            color: #e11d48 !important;
            background: #ffe4e6 !important;
        }
        .member_results .members-stream-container.view-list:not(.bd-member-grid-row) .mid_section .verified-pill,
        .member_results .members-stream-container.view-list:not(.bd-member-grid-row) .mid_section .verified-member-badge {
            background: #e2e8f0 !important;
            color: #192a56 !important;
            border-radius: 12px !important;
            padding: 2px 8px !important;
            font-size: 11px !important;
            font-weight: 600 !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 4px !important;
            margin: 2px 0 6px 0 !important;
            border: none !important;
        }
        .member_results .members-stream-container.view-list:not(.bd-member-grid-row) .mid_section .verified-pill i,
        .member_results .members-stream-container.view-list:not(.bd-member-grid-row) .mid_section .verified-member-badge i {
            color: #192a56 !important;
        }

        /* Task 22 Grid View: Minimal visual parity fixes (Widget 164 remains authoritative) */
        .member_results .bd-member-grid-row .mid_section .postItem + a.center-block {
            align-self: center !important;
            margin: 0 auto 6px auto !important;
            text-align: center !important;
        }
        .member_results .bd-member-grid-row .mid_section .favorite.fa-heart {
            border-radius: 8px !important;
            background: #e0e0e0 !important;
            border: none !important;
            color: #424242 !important;
            padding: 2px 8px !important;
            font-size: 11px !important;
            font-weight: 600 !important;
            line-height: 20px !important;
            box-shadow: none !important;
        }
        .member_results .bd-member-grid-row .mid_section .favorite.fa-heart:hover,
        .member_results .bd-member-grid-row .mid_section .favorite.fa-heart.active {
            color: #e11d48 !important;
            background: #ffe4e6 !important;
        }
        .member_results .bd-member-grid-row .mid_section > .rmargin {
            margin-right: 0 !important;
        }
        .member_results .bd-member-grid-row .mid_section .verified-pill,
        .member_results .bd-member-grid-row .mid_section .verified-member-badge {
            background: #e2e8f0 !important;
            color: #192a56 !important;
            border-radius: 12px !important;
            padding: 2px 8px !important;
            font-size: 11px !important;
            font-weight: 600 !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 4px !important;
            margin: 2px 0 6px 0 !important;
            border: none !important;
        }
        .member_results .bd-member-grid-row .mid_section .verified-pill i,
        .member_results .bd-member-grid-row .mid_section .verified-member-badge i {
            color: #192a56 !important;
        }
        .member_results .bd-member-grid-row .info_section .search_phone_button {
            display: none !important;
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

        /* =========================================================
           RESPONSIVE DESIGN (Tablets, Mobiles, and Small Screens)
           ========================================================= */

        /* 1. Large Tablets & Medium Devices (max-width: 991px) */
        @media (max-width: 991px) {
            .site-main-navbar {
                height: 46px;
                overflow-x: auto;
                overflow-y: hidden;
                -webkit-overflow-scrolling: touch;
                justify-content: flex-start;
                padding: 0 10px;
                scrollbar-width: none;
            }
            .site-main-navbar::-webkit-scrollbar {
                display: none;
            }
            .navbar-links-wrapper {
                display: flex !important;
                flex-wrap: nowrap !important;
                white-space: nowrap !important;
                justify-content: flex-start !important;
                gap: 2px !important;
                padding: 0;
                margin: 0;
            }
            .navbar-links-wrapper li a {
                padding: 12px 14px;
                font-size: 13px;
                white-space: nowrap;
            }
            .search-page-container {
                padding: 20px 15px 45px;
            }
        }

        /* 2. Mobile & Small Tablet Devices (max-width: 768px) */
        @media (max-width: 768px) {
            .site-top-header {
                height: 58px;
                padding: 0 15px;
            }
            .site-brand-logo-img {
                height: 34px;
                max-width: 160px;
            }
            .user-welcome-pill {
                padding: 3px 10px 3px 6px;
                gap: 6px;
            }
            .user-welcome-pill img,
            .user-profile-avatar {
                width: 26px;
                height: 26px;
            }
            .user-welcome-pill span,
            .user-profile-name {
                font-size: 12px;
            }

            /* Main Page Container & Flex Ordering */
            .search-page-container {
                padding: 15px 12px 35px;
            }
            .search-page-container > .row {
                display: flex !important;
                flex-direction: column !important;
                margin-left: 0 !important;
                margin-right: 0 !important;
            }
            .search-sidebar-column,
            .search-results-column {
                width: 100% !important;
                max-width: 100% !important;
                float: none !important;
                padding-left: 0 !important;
                padding-right: 0 !important;
            }

            <?php if ($sidebarMobilePos === 'top'): ?>
            .search-sidebar-column {
                order: 1 !important;
                margin-bottom: 25px !important;
            }
            .search-results-column {
                order: 2 !important;
            }
            <?php elseif ($sidebarMobilePos === 'hide'): ?>
            .search-sidebar-column {
                display: none !important;
            }
            .search-results-column {
                order: 1 !important;
            }
            <?php else: /* Default: 'bottom' */ ?>
            .search-results-column {
                order: 1 !important;
            }
            .search-sidebar-column {
                order: 2 !important;
                margin-top: 25px !important;
            }
            <?php endif; ?>

            /* Results Top Controls Bar */
            .results-top-bar {
                display: flex !important;
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 10px !important;
                margin-bottom: 12px !important;
            }
            .results-count-badge {
                font-size: 13px !important;
                text-align: left !important;
            }
            .results-view-controls {
                display: flex !important;
                flex-wrap: wrap !important;
                align-items: center !important;
                justify-content: space-between !important;
                gap: 8px !important;
                width: 100% !important;
            }
            .select-rating-filter {
                flex: 1 1 calc(50% - 4px) !important;
                width: calc(50% - 4px) !important;
                min-width: 110px !important;
                height: 36px !important;
                font-size: 12px !important;
            }
            .form-sort-filter {
                flex: 1 1 calc(50% - 4px) !important;
                width: calc(50% - 4px) !important;
                min-width: 110px !important;
                display: block !important;
            }
            .select-sort-filter {
                width: 100% !important;
                height: 36px !important;
                font-size: 12px !important;
            }
            .view-toggle-btns-group {
                display: flex !important;
                align-items: center !important;
                justify-content: flex-end !important;
                gap: 6px !important;
                width: 100% !important;
                margin-top: 2px !important;
            }
            .view-btn-icon {
                width: 36px !important;
                height: 36px !important;
            }

            /* Page Main Titles */
            .results-main-h1 {
                font-size: 22px !important;
                margin: 6px 0 10px 0 !important;
                line-height: 1.25 !important;
                word-wrap: break-word !important;
            }
            .results-sub-h2 {
                font-size: 13px !important;
                margin: 0 0 12px 0 !important;
            }
            .results-divider-line {
                margin: 0 0 18px 0 !important;
            }

            /* Member Card in List View: handled by Widget 164 #bd-task23-list-styles */

            /* Location / Map Container */
            #search-results-map-container {
                height: 375px !important;
                margin: 20px 0 25px 0 !important;
            }
            #google-map-canvas {
                height: 330px !important;
            }
            #google-map-canvas iframe {
                height: 330px !important;
            }

            /* Pagination Bar */
            .search-pagination-bar {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                padding: 5px 0;
                margin: 20px 0 25px 0 !important;
                scrollbar-width: none;
            }
            .search-pagination-bar::-webkit-scrollbar {
                display: none;
            }
            .search-pagination-bar .pagination {
                display: inline-flex;
                flex-wrap: nowrap;
                white-space: nowrap;
                margin: 0 auto;
            }
            .search-pagination-bar .pagination > li > a,
            .search-pagination-bar .pagination > li > span {
                padding: 6px 11px;
                font-size: 12px;
            }

            /* Bottom Newsletter Strip */
            .bottom-newsletter-strip {
                font-size: 13px;
                padding: 12px 10px;
                margin-top: 25px;
                line-height: 1.4;
            }
        }

        /* 3. Small Mobile Devices (max-width: 600px) */
        @media (max-width: 600px) {
        }

        /* 4. Extra Small Phones (max-width: 480px) */
        @media (max-width: 480px) {
            .site-top-header {
                height: 54px;
                padding: 0 10px;
            }
            .site-brand-logo-img {
                height: 28px;
                max-width: 125px;
            }
            .user-welcome-pill {
                padding: 3px 8px 3px 4px;
            }
            .user-welcome-pill span,
            .user-profile-name {
                max-width: 80px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                font-size: 11px;
            }
            .user-welcome-pill img,
            .user-profile-avatar {
                width: 22px;
                height: 22px;
            }
            .results-main-h1 {
                font-size: 20px !important;
            }
            .floating-chat-bubble-container {
                bottom: 16px;
                right: 16px;
            }
            .floating-chat-pill {
                display: none !important;
            }
            .floating-chat-icon-btn {
                width: 44px;
                height: 44px;
                font-size: 18px;
            }
            .members-only-protect-card {
                padding: 16px 14px !important;
                margin: 12px 0 20px 0 !important;
            }
            .members-only-protect-inner {
                flex-direction: column !important;
                align-items: center !important;
                text-align: center !important;
            }
            .protect-actions-btn-group {
                justify-content: center !important;
            }
        }

        <?= bd_get_membership_highlight_css($pdo) ?>
    </style>
    <?php
    // Task 22 & Task 23: Dynamically reuse synchronized Widget 164 (#bd-task22-grid-styles & #bd-task23-list-styles) from local data_widgets
    $task22GridStyles = '';
    $task23ListStyles = '';
    $task22Pdo = $pdo ?: (function_exists('getDbConnection') ? getDbConnection() : null);
    if ($task22Pdo) {
        try {
            $stW164 = $task22Pdo->prepare("SELECT widget_data FROM data_widgets WHERE widget_id = 164 OR widget_name = 'Bootstrap Theme - Member Results' LIMIT 1");
            $stW164->execute();
            $w164Data = (string)$stW164->fetchColumn();
            if ($w164Data !== '' && preg_match('/<style\s+id=["\']bd-task22-grid-styles["\'][^>]*>[\s\S]*?<\/style>/i', $w164Data, $styleMatch)) {
                $task22GridStyles = $styleMatch[0];
            } else {
                error_log('Task 22 warning: #bd-task22-grid-styles not found in local Widget 164.');
            }
            if ($w164Data !== '' && preg_match('/<style\s+id=["\']bd-task23-list-styles["\'][^>]*>[\s\S]*?<\/style>/i', $w164Data, $listStyleMatch)) {
                $task23ListStyles = $listStyleMatch[0];
            } else {
                error_log('Task 23 warning: #bd-task23-list-styles not found in local Widget 164.');
            }
            // Task 25: Reuse synchronized Widget 176 ('Bootstrap Theme - Member Results - Sorting Options') CSS
            $stW176 = $task22Pdo->prepare("SELECT widget_style FROM data_widgets WHERE widget_id = 176 OR widget_name = 'Bootstrap Theme - Member Results - Sorting Options' ORDER BY (widget_id = 176) DESC LIMIT 1");
            $stW176->execute();
            $w176Style = trim((string)$stW176->fetchColumn());
            if ($w176Style !== '') {
                echo '<style id="bd-task25-sorting-styles">' . "\n" . $w176Style . "\n</style>\n";
            }
        } catch (\Throwable $e) {
            error_log('Task 22/23 error loading Widget 164 styles: ' . $e->getMessage());
        }
    }
    echo $task22GridStyles;
    echo $task23ListStyles;
    ?>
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
            <?php if ($isLoggedIn && $loggedInUserId > 0): ?>
                <div class="user-welcome-pill" onclick="window.location.href='account/home.php'" title="Manage Account">
                    <span class="user-profile-avatar-container"><?php if (!empty($headerProfilePhoto)): ?><img src="<?= htmlspecialchars($headerProfilePhoto) ?>" alt="<?= htmlspecialchars($headerUserName) ?>" class="user-profile-avatar" onerror="this.style.display='none';"><?php endif; ?></span>
                    <span class="user-profile-name">Welcome, <?= htmlspecialchars($headerUserName) ?></span>
                    <i class="fa fa-chevron-down user-profile-chevron"></i>
                </div>
            <?php else: ?>
                <span class="user-profile-name" style="display:none;"></span>
            <?php endif; ?>
        </div>
    </header>

    <!-- 3. Dark Navy Main Navigation Bar -->
    <?php if (!bd_is_member_main_menu_hidden()): ?>
    <nav class="site-main-navbar">
        <ul class="navbar-links-wrapper">
            <li><a href="home.php">Home</a></li>
            <li><a href="categories.php">Categories</a></li>
            <li><a href="search_results.php" class="active">Search Directory</a></li>
            <li><a href="javascript:void(0)">Website Blog</a></li>
            <li><a href="javascript:void(0)">About Us</a></li>
            <li><a href="javascript:void(0)">Media Galleries</a></li>
            <li><a href="javascript:void(0)">Articles</a></li>
            <li><a href="javascript:void(0)">Job</a></li>
        </ul>
    </nav>
    <?php endif; ?>

    <?php if ($isAccessRestricted): ?>
    <!-- 4. Main Body Content Area: Restriction Screen when always_on = 0 and visitor not logged in -->
    <div class="members-only-restriction-wrapper">
        <div class="members-only-restriction-card">
            <h1 class="restriction-title">This Content Is For Members Only</h1>
            <p class="restriction-subtitle">
                For access, <a href="login.php" class="link-login">Click to Login <i class="fa fa-sign-in"></i></a> or <a href="login.php" class="link-join">Become a Member</a>
            </p>
            <div class="restriction-btn-wrap">
                <button type="button" class="btn-back-previous" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href='home.php'; }">Back to Previous Page</button>
            </div>
        </div>
    </div>

    <!-- Bottom Newsletter Bar Matching Reference Screenshot -->
    <div class="bottom-newsletter-strip">
        Join Our Newsletter &nbsp;&nbsp;&nbsp;&nbsp;|&nbsp;&nbsp;&nbsp;&nbsp; Click to Subscribe &nbsp;<i class="fa-solid fa-circle-chevron-right"></i>
    </div>

    <?php if (file_exists(__DIR__ . '/footer.php')): ?>
        <?php include __DIR__ . '/footer.php'; ?>
    <?php endif; ?>

    <!-- Floating Chat Widget -->
    <div class="floating-chat-bubble-container">
        <div class="floating-chat-pill">Chat with us 👋</div>
        <div class="floating-chat-icon-btn">
            <i class="bi bi-chat-fill"></i>
            <span class="floating-chat-badge">1</span>
        </div>
    </div>
    <?php else: ?>
    <!-- 4. Normal Main Body Content Area (When always_on = 1 or member is logged in) -->
    <div class="search-page-container member_results">
        <div class="row">

            <?php if ($hasSidebar): ?>
            <!-- Left Sidebar (Dynamic Widgets from Edit Post Settings Sidebar To Use) -->
            <div class="col-md-3 col-sm-4 search-sidebar-column sidebar-container">
                <?php
                if (!function_exists('getWebsiteLayout')) {
                    function getWebsiteLayout($websiteId = 0): array {
                        static $cachedWa = null;
                        if ($cachedWa !== null) {
                            return $cachedWa;
                        }
                        $cachedWa = [];
                        $pdoLocal = function_exists('getDbConnection') ? getDbConnection() : null;
                        if ($pdoLocal) {
                            try {
                                $stWa = $pdoLocal->query("SELECT setting_name, setting_value FROM website_design_settings WHERE setting_name IS NOT NULL AND setting_name != ''");
                                while ($rWa = $stWa->fetch(PDO::FETCH_ASSOC)) {
                                    $cachedWa[(string)$rWa['setting_name']] = (string)($rWa['setting_value'] ?? '');
                                }
                            } catch (\Throwable $e) {}
                        }
                        return $cachedWa;
                    }
                }
                $wa = getWebsiteLayout(defined('BD_WEBSITE_ID') ? BD_WEBSITE_ID : 58413);
                $sidebarW = is_array($w ?? null) ? $w : [];
                $sidebarW['database'] = $sidebarW['database'] ?? (defined('DB_NAME') ? DB_NAME : 'launc58413_directory');
                $sidebarW['website_id'] = $sidebarW['website_id'] ?? (defined('BD_WEBSITE_ID') ? BD_WEBSITE_ID : '58413');
                if (!isset($sidebarW['show_ads'])) {
                    $sidebarW['show_ads'] = (string)($wa['custom_250'] ?? '0');
                }
                $sidebarHtml = bd_render_sidebar($sidebarToUse, [
                    'postTypeName'        => $postTypeName,
                    'sidebarSearchModule' => $sidebarSearchModule,
                    'searchQuery'         => $searchQuery,
                    'categoryQuery'       => $categoryQuery,
                    'subCategoryQuery'    => $subCategoryQuery,
                    'radiusQuery'         => $radiusQuery,
                    'locationQuery'       => $locationQuery,
                    'currentView'         => $currentView,
                    'sort'                => $sort,
                    'postTypeSettings'    => $postTypeSettings,
                    'w'                   => $sidebarW,
                    'wa'                  => $wa,
                    'page'                => ['seo_type' => 'search_results'],
                    'subscription'        => ['display_ads' => '1']
                ]);
                $sbPrefix = function_exists('bd_get_site_base_path') ? rtrim((string)bd_get_site_base_path(), '/') : '/CloneBD-Site-58413';
                if (strpos($sidebarHtml, '%%%') !== false && function_exists('bd_get_website_labels')) {
                    $sbLabels = bd_get_website_labels();
                    $joinOfferKeys = [
                        'are_you_profession',
                        'join_register_company',
                        'join_create_listing',
                        'join_connect_clients',
                        'get_listed_text',
                        'default_signup_url',
                        'banner_ad_alt_txt'
                    ];
                    foreach ($joinOfferKeys as $jKey) {
                        if (isset($sbLabels[$jKey]) && $sbLabels[$jKey] !== '') {
                            $repVal = (string)$sbLabels[$jKey];
                            if ($jKey === 'default_signup_url' && strpos($repVal, '/') === 0 && $sbPrefix !== '' && strpos($repVal, $sbPrefix . '/') !== 0) {
                                $repVal = $sbPrefix . $repVal;
                            }
                            $sidebarHtml = str_replace('%%%' . $jKey . '%%%', $repVal, $sidebarHtml);
                        }
                    }
                    if (strpos($sidebarHtml, '%%%banner_ad_alt_txt%%%') !== false) {
                        $sidebarHtml = str_replace('%%%banner_ad_alt_txt%%%', 'Banner Ad', $sidebarHtml);
                    }
                }
                if (strpos($sidebarHtml, 'fa-id-card-o') !== false) {
                    $sidebarHtml = str_replace('class="fa fa-id-card-o"', 'class="fa-regular fa-id-card"', $sidebarHtml);
                }
                if ($sbPrefix !== '') {
                    $sidebarHtml = preg_replace_callback(
                        '/(<a\b[^>]*class="[^"]*center-block[^"]*text-center[^"]*"[^>]*href=")(\/[^"]*")/i',
                        static fn($m) => (strpos($m[2], $sbPrefix . '/') === 0) ? $m[0] : ($m[1] . $sbPrefix . $m[2]),
                        $sidebarHtml
                    );
                    $sidebarHtml = preg_replace_callback(
                        '/(<img\b[^>]*\bsrc=")(\/(?:images|uploads)\/[^"]*")/i',
                        static fn($m) => (strpos($m[2], $sbPrefix . '/') === 0) ? $m[0] : ($m[1] . $sbPrefix . $m[2]),
                        $sidebarHtml
                    );
                }
                echo $sidebarHtml;
                ?>
            </div>
            <?php endif; ?>

            <!-- Right Main Results Area (Takes full width if no sidebar selected) -->
            <div class="<?= $hasSidebar ? 'col-md-9 col-sm-8' : 'col-md-12 col-sm-12' ?> search-results-column">

                <!-- Results Top Bar (Count + Date Sort Buttons + Rating Filter + Sort + View Icons) -->
                <?php
                $_ENV['total'] = $totalFound;
                $envTotal = (int)$_ENV['total'];
                $memberCountLabel = ($envTotal === 1) ? 'member' : 'members';
                $dateSortParams = $_GET;
                unset($dateSortParams['page'], $dateSortParams['sort'], $dateSortParams['debug']);
                $dateSortBase = '?' . http_build_query($dateSortParams);
                $dateSortSep = ($dateSortBase === '?') ? '' : '&';
                $newToOldUrl = $dateSortBase . $dateSortSep . 'sort=userid-desc';
                $oldToNewUrl = $dateSortBase . $dateSortSep . 'sort=userid-asc';
                $isNewToOld = ($sort === 'userid-desc');
                $isOldToNew = ($sort === 'userid-asc');
                ?>
                <div class="results-top-bar">
                    <div class="results-count-badge">
                        <span class="total__js"><?= number_format($envTotal) ?></span> <?= $memberCountLabel ?>
                    </div>
                    <?php if ($totalFound > 0 || $rating > 0 || !empty($sort)): ?>
                    <div class="results-view-controls">
                        <div class="sort-date-buttons">
                            <a href="<?= htmlspecialchars($newToOldUrl, ENT_QUOTES, 'UTF-8') ?>"
                               class="btn btn-default btn-sm btn-date-sort<?= $isNewToOld ? ' active' : '' ?>"
                               aria-pressed="<?= $isNewToOld ? 'true' : 'false' ?>">New to Old</a>
                            <a href="<?= htmlspecialchars($oldToNewUrl, ENT_QUOTES, 'UTF-8') ?>"
                               class="btn btn-default btn-sm btn-date-sort<?= $isOldToNew ? ' active' : '' ?>"
                               aria-pressed="<?= $isOldToNew ? 'true' : 'false' ?>">Old to New</a>
                        </div>
                        <form action="" method="GET" class="form-top-filter" id="topFilterForm" style="display:inline-flex; align-items:center; gap:8px; margin:0;">
                            <?php if (!empty($searchQuery)): ?><input type="hidden" name="q" value="<?= htmlspecialchars($searchQuery) ?>"><?php endif; ?>
                            <?php if (!empty($locationQuery)): ?><input type="hidden" name="location_value" value="<?= htmlspecialchars($locationQuery) ?>"><?php endif; ?>
                            <?php if (!empty($msfCity)): ?><input type="hidden" name="city" value="<?= htmlspecialchars($msfCity) ?>"><?php endif; ?>
                            <?php if (!empty($msfCatId)): ?><input type="hidden" name="tid" value="<?= (int)$msfCatId ?>"><?php endif; ?>
                            <?php if (!empty($msfPlanType)): ?><input type="hidden" name="plan_type" value="<?= htmlspecialchars($msfPlanType) ?>"><?php endif; ?>
                            <?php if (!empty($dlfCountry)): ?><input type="hidden" name="dlf_country" value="<?= htmlspecialchars($dlfCountry) ?>"><?php endif; ?>
                            <?php if (!empty($dlfStateRaw)): ?><input type="hidden" name="dlf_state" value="<?= htmlspecialchars($dlfStateRaw) ?>"><?php endif; ?>
                            <?php if (!empty($dlfCityRaw)): ?><input type="hidden" name="dlf_city" value="<?= htmlspecialchars($dlfCityRaw) ?>"><?php endif; ?>
                            <input type="hidden" name="view" class="active_view_input" value="<?= htmlspecialchars($currentView) ?>">
                            
                            <!-- Overall Rating Dropdown matching exact requirements -->
                            <select name="overall_rating" onchange="this.form.submit()" class="form-control select-rating-filter" style="width: 118px;">
                                <option value="0" <?= ($rating === 0) ? 'selected' : '' ?>>Any Rating</option>
                                <option value="1" <?= ($rating === 1) ? 'selected' : '' ?>>1+ Star Rating</option>
                                <option value="2" <?= ($rating === 2) ? 'selected' : '' ?>>2+ Star Rating</option>
                                <option value="3" <?= ($rating === 3) ? 'selected' : '' ?>>3+ Star Rating</option>
                                <option value="4" <?= ($rating === 4) ? 'selected' : '' ?>>4+ Star Rating</option>
                                <option value="5" <?= ($rating === 5) ? 'selected' : '' ?>>5 Star Rating (Best)</option>
                            </select>

                            <!-- Sort Results Dropdown matching exact requirements -->
                            <select name="sort" onchange="this.form.submit()" class="form-control select-sort-filter" style="width: 140px;">
                                <option value="" <?= empty($sort) ? 'selected' : '' ?>>Sort Results</option>
                                <option value="reviews" <?= ($sort === 'reviews') ? 'selected' : '' ?>>Sort by Most Reviews</option>
                                <option value="name ASC" <?= ($sort === 'name ASC') ? 'selected' : '' ?>>Sort by Name A-Z</option>
                                <option value="name DESC" <?= ($sort === 'name DESC') ? 'selected' : '' ?>>Sort by Name Z-A</option>
                                <option value="last_name_asc" <?= ($sort === 'last_name_asc') ? 'selected' : '' ?>>Sort By Last Name A-Z</option>
                                <option value="last_name_desc" <?= ($sort === 'last_name_desc') ? 'selected' : '' ?>>Sort By Last Name Z-A</option>
                            </select>
                        </form>
                        <div class="view-toggle-btns-group">
                            <a href="javascript:void(0)" class="view-btn-icon <?= ($currentView === 'list' && !$autoShowMap) ? 'active' : 'inactive' ?>" id="btn-view-list" title="List View"><i class="fa fa-list"></i></a>
                            <a href="javascript:void(0)" class="view-btn-icon <?= ($currentView === 'grid' && !$autoShowMap) ? 'active' : 'inactive' ?>" id="btn-view-grid" title="Grid View"><i class="bi bi-grid-fill" style="font-size: 15px;"></i></a>
                            <?php if ($showMapOption): ?>
                            <a href="javascript:void(0)" class="view-btn-icon <?= ($autoShowMap || in_array($currentView, ['map', 'location'])) ? 'active' : 'inactive' ?>" id="btn-view-map" title="Location / Map View"><i class="bi bi-geo-alt" style="font-size: 15px;"></i></a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Page Title H1 & Subtitle H2 from Edit Post Settings -->
                <h1 class="results-main-h1"><?= htmlspecialchars($pageH1) ?></h1>
                <?php if (!empty($pageH2)): ?>
                    <h2 class="results-sub-h2"><?= htmlspecialchars($pageH2) ?></h2>
                <?php endif; ?>
                <hr class="results-divider-line">

                <!-- Task 14: Dynamic Tablet Member Filter Toggle -->
                <?= bd_render_widget('tablet-member-filter-toggle', [
                    'w' => array_merge($w ?? [], [
                        'database' => 'launc58413_directory'
                    ])
                ]) ?>

                <!-- Task 15: Dynamic Mobile Member Filter Toggle -->
                <?= bd_render_widget('mobile-member-filter-toggle', [
                    'w' => array_merge($w ?? [], [
                        'database' => 'launc58413_directory'
                    ])
                ]) ?>

                <!-- Task 13: Dynamic Selected Member Filters Chips -->
                <?= bd_render_widget('selected-member-filters', ['w' => array_merge($w ?? [], ['database' => 'launc58413_directory'])]) ?>

                <!-- Dynamic Page Header Code from Edit Post Settings -->
                <div class="dynamic-page-header-code-container">
                    <?= renderSearchHeader($pageHeaderCode, $schemaBaseUrl, $schemaCollectionUrl, $dc, $w) ?>
                </div>

                <!-- Dynamic Members Results Loop (Evaluates Page Loop Code from Edit Post Settings) -->
                <div class="members-stream-container <?= ($currentView === 'grid') ? 'view-grid bd-member-grid-row row' : 'view-list' ?>">
                    <?php if (empty($members)): ?>
                        <div class="alert alert-no-results" role="alert" style="background-color: #eaedf2; border: 1px solid #dce1e7; color: #2C3E50; border-radius: 4px; padding: 12px 18px; margin: 0 0 25px 0; font-size: 14px; font-weight: 400; width: 100%; clear: both; box-sizing: border-box; display: flex; align-items: center; min-height: 44px;">
                            <i class="fa fa-info-circle bi bi-info-circle-fill" style="color: #2c3e50; font-size: 16px; margin-right: 10px; flex-shrink: 0; line-height: 1;"></i>
                            <span style="color: #2C3E50; font-size: 14px; font-weight: 400; line-height: 1.4;"><?= (!empty($msfHasFilters) || !empty($dlfHasAnyInput)) ? 'No members found matching your selected filters. Please try changing or resetting your filters.' : 'Sorry, we did not find any results for your search.' ?></span>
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
                <?php if (($paginationOption === '0' || !empty($msfHasFilters) || !empty($dlfHasAnyInput)) && $totalPages > 1): ?>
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

    <?php if (file_exists(__DIR__ . '/footer.php')): ?>
        <?php include __DIR__ . '/footer.php'; ?>
    <?php endif; ?>

    <!-- 7. Floating Chat Widget Matching Screenshot 3 -->
    <div class="floating-chat-bubble-container">
        <div class="floating-chat-pill">Chat with us 👋</div>
        <div class="floating-chat-icon-btn">
            <i class="bi bi-chat-fill"></i>
            <span class="floating-chat-badge">1</span>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!$isAccessRestricted): ?>
    <!-- 8. Interactive Scripts & Map Logic -->
    <?php
    $mapMembersData = [];
    foreach ($members as $mem) {
        $rawLat = trim((string)($mem['lat'] ?? ''));
        $rawLon = trim((string)($mem['lon'] ?? ''));
        if ($rawLat === '' || $rawLon === '' || !is_numeric($rawLat) || !is_numeric($rawLon)) {
            continue;
        }
        $latVal = (float)$rawLat;
        $lonVal = (float)$rawLon;
        // Skip out-of-range coordinates and confirmed uninitialized (0,0) sentinel, while preserving valid individual 0 values
        if ($latVal < -90.0 || $latVal > 90.0 || $lonVal < -180.0 || $lonVal > 180.0 || ($latVal == 0.0 && $lonVal == 0.0)) {
            continue;
        }
        $mapMembersData[] = [
            'id' => (int)($mem['id'] ?? 0),
            'name' => (string)($mem['name'] ?? ''),
            'company' => (string)($mem['company'] ?? ''),
            'category' => (string)($mem['category'] ?? ''),
            'location' => (string)($mem['location'] ?: ($mem['city'] ?? '')),
            'image' => (string)($mem['image'] ?? ''),
            'phone' => (string)($mem['phone'] ?? ''),
            'lat' => $latVal,
            'lng' => $lonVal,
            'link' => !empty($mem['filename']) ? '/CloneBD-Site-58413/' . (string)ltrim($mem['filename'], '/') : 'search_results.php'
        ];
    }
    ?>
    <script>
        var memberLocations = <?= json_encode($mapMembersData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        var googleMapInstance = null;
        var googleMarkers = [];

        function escapeMapHtml(str) {
            return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }

        function renderMapEmptyState(targetEl) {
            if (!targetEl) return;
            targetEl.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;min-height:220px;background:#f8fafc;color:#475569;font-size:14px;padding:24px;text-align:center;">No member locations with valid coordinates are available for the current search results.</div>';
        }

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
            if (!$mapContainer.length) return;
            $mapContainer.slideDown(250);

            var mapCanvasEl = document.getElementById('google-map-canvas');
            if (!mapCanvasEl) return;

            if (!Array.isArray(memberLocations) || memberLocations.length === 0) {
                renderMapEmptyState(mapCanvasEl);
                return;
            }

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

                    // Clear any stale markers before creating
                    googleMarkers.forEach(function(mk) { if (mk && mk.setMap) mk.setMap(null); });
                    googleMarkers = [];

                    var bounds = new google.maps.LatLngBounds();
                    var infoWindow = new google.maps.InfoWindow();
                    var seenCoords = {};

                    memberLocations.forEach(function(m) {
                        var lat = Number(m.lat);
                        var lng = Number(m.lng);
                        if (!isFinite(lat) || !isFinite(lng) || (lat === 0 && lng === 0)) return;

                        var coordKey = lat.toFixed(6) + ',' + lng.toFixed(6);
                        var dupIndex = seenCoords[coordKey] || 0;
                        seenCoords[coordKey] = dupIndex + 1;
                        if (dupIndex > 0) {
                            var angle = dupIndex * (Math.PI / 3);
                            lat += Math.cos(angle) * 0.00018;
                            lng += Math.sin(angle) * 0.00018;
                        }

                        var position = new google.maps.LatLng(lat, lng);
                        var marker = new google.maps.Marker({
                            position: position,
                            map: googleMapInstance,
                            title: m.name || '',
                            animation: google.maps.Animation.DROP
                        });

                        var locHtml = m.location ? '<br><i class="fa fa-map-marker" style="color:#c0392b;"></i> ' + escapeMapHtml(m.location) : '';
                        var catHtml = m.category ? '<b>' + escapeMapHtml(m.category) + '</b>' : '';
                        var contentString = '<div class="map-popup-card">' +
                            '<img src="' + escapeMapHtml(m.image) + '" alt="' + escapeMapHtml(m.name) + '">' +
                            '<div class="map-popup-info">' +
                                '<h4>' + escapeMapHtml(m.name) + '</h4>' +
                                '<p>' + catHtml + locHtml + '</p>' +
                                '<a href="' + escapeMapHtml(m.link) + '" class="map-popup-btn">View Listing</a>' +
                            '</div>' +
                        '</div>';

                        marker.addListener('click', function() {
                            infoWindow.setContent(contentString);
                            infoWindow.open(googleMapInstance, marker);
                        });

                        googleMarkers.push(marker);
                        bounds.extend(position);
                    });

                    if (googleMarkers.length === 1) {
                        googleMapInstance.setCenter(googleMarkers[0].getPosition());
                        googleMapInstance.setZoom(12);
                    } else if (googleMarkers.length > 1) {
                        googleMapInstance.fitBounds(bounds);
                        var listener = google.maps.event.addListener(googleMapInstance, "idle", function() {
                            if (googleMapInstance.getZoom() > 14) googleMapInstance.setZoom(14);
                            google.maps.event.removeListener(listener);
                        });
                    } else {
                        renderMapEmptyState(mapCanvasEl);
                    }
                } else {
                    setTimeout(function() {
                        google.maps.event.trigger(googleMapInstance, 'resize');
                        if (googleMarkers.length === 1) {
                            googleMapInstance.setCenter(googleMarkers[0].getPosition());
                            googleMapInstance.setZoom(12);
                        } else if (googleMarkers.length > 1) {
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

            // Hide map container when switching to list or grid
            $('#search-results-map-container').slideUp(200);
            $('#btn-view-map').removeClass('active').addClass('inactive');

            if (activeLayout === 'grid') {
                $('#btn-view-grid').removeClass('inactive').addClass('active');
                $('#btn-view-list').removeClass('active').addClass('inactive');
                $container.removeClass('view-list').addClass('view-grid bd-member-grid-row row');
                $container.children('.member_results.search_result').removeClass('row-fluid col-sm-4').addClass('col-xs-12 col-sm-6 col-md-4 col-lg-4 grid bd-member-grid-col');
            } else {
                $('#btn-view-list').removeClass('inactive').addClass('active');
                $('#btn-view-grid').removeClass('active').addClass('inactive');
                $container.removeClass('view-grid bd-member-grid-row row').addClass('view-list');
                $container.children('.member_results.search_result').removeClass('col-xs-12 col-sm-6 col-md-4 col-lg-4 col-sm-4 grid bd-member-grid-col').addClass('row-fluid');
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
            $('#btn-view-list').removeClass('active').addClass('inactive');
            $('#btn-view-grid').removeClass('active').addClass('inactive');
            $('#search-results-map-container').slideDown(200);
            $('.active_view_input').val('map');

            if (window.history && window.history.replaceState) {
                var url = new URL(window.location);
                url.searchParams.set('view', 'map');
                window.history.replaceState({}, '', url.toString());
            }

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

            if (activeLayout === 'grid') {
                $('#btn-view-grid').removeClass('inactive').addClass('active');
                $('#btn-view-list').removeClass('active').addClass('inactive');
            } else {
                $('#btn-view-list').removeClass('inactive').addClass('active');
                $('#btn-view-grid').removeClass('active').addClass('inactive');
            }

            $('.active_view_input').val(activeLayout);

            if (window.history && window.history.replaceState) {
                var url = new URL(window.location);
                url.searchParams.set('view', activeLayout);
                window.history.replaceState({}, '', url.toString());
            }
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
            var hasExplicitViewParam = <?= isset($_GET['view']) ? 'true' : 'false' ?>;
            var savedLayout = localStorage.getItem('stitchshe_layout_preference') || 'grid';

            // 1. Initialise Card Layout (List vs Grid)
            if (hasExplicitViewParam) {
                if (currentViewParam === 'grid') {
                    setLayout('grid', false);
                } else if (currentViewParam === 'list') {
                    setLayout('list', false);
                } else if (savedLayout === 'list') {
                    setLayout('list', false);
                } else {
                    setLayout('grid', false);
                }
            } else if (savedLayout === 'list') {
                setLayout('list', false);
            } else {
                setLayout('grid', false);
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

            // Render SAVE button for span.postItem (Brilliant Directories standard bookmark button)
            $('span.postItem').each(function() {
                if (!$(this).closest('.mid_section').find('.favorite').length) {
                    $(this).replaceWith('<a href="javascript:void(0)" class="favorite fa fa-heart pull-right" title="Save"><span>SAVE</span></a>');
                }
            });

            // Heart favorite toggle
            $(document).on('click', '.favorite.fa-heart', function(e) {
                e.preventDefault();
                $(this).toggleClass('active');
            });
        });
    </script>
    <?php endif; ?>
</body>
</html>
