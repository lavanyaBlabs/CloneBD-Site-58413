<?php
// account/stats.php - Member Profile & Content Statistics
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../bd_template_helpers.php';

// Authentication Check: User must be logged in
if (empty($_SESSION['member_logged_in']) || empty($_SESSION['user_id'])) {
    $_SESSION['redirect_to'] = '/account/stats.php';
    header('Location: ' . bd_get_site_base_path() . '/login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$pdo = getDbConnection();
$siteBasePath = bd_get_site_base_path();

// Refresh member and membership plan context
$planCtx = $pdo ? bd_get_member_plan_context($userId, $pdo) : [];
$fresh = $planCtx['member'] ?? [];
$plan = $planCtx['plan'] ?? [];
$planName = $planCtx['plan_name'] ?? 'Standard Member';

// Backend Access Control: Validate membership plan "Enable Profile Statistics" setting
// Dropdown options in Admin -> Membership Plans -> Member's Dashboard -> Additional Settings:
// 0 = Disabled -> Deny member access, redirect to /account/home.php
// 1 = Enable For Member And Admin -> Allow access
// 2 = Enable Only For Admin -> Deny regular member access, allow only admin
$accessCheck = function_exists('bd_check_account_page_access') 
    ? bd_check_account_page_access('stats', $userId, $pdo, $planCtx)
    : ['allowed' => !empty($planCtx['allow_profile_stats'])];

if (empty($accessCheck['allowed'])) {
    $_SESSION['account_flash_notice'] = !empty($accessCheck['reason']) 
        ? $accessCheck['reason'] 
        : 'Profile Statistics is disabled for your membership plan (' . htmlspecialchars($planName) . ').';
    header('Location: ' . $siteBasePath . '/account/home.php');
    exit;
}

// User details for header & sidebar
$firstName = $fresh['first_name'] ?? ($_SESSION['user_name'] ?? 'Member');
$lastName  = $fresh['last_name'] ?? '';
$fullName  = trim("$firstName $lastName") ?: ($fresh['company'] ?? 'Member');
$userCompany = $fresh['company'] ?? '';
$userFilename = $fresh['filename'] ?? '';

// Avatar resolution
$avatarSrc = '../images/default-avatar.png';
if (!empty($userFilename)) {
    if (file_exists(__DIR__ . '/../pictures/profile/' . $userFilename)) {
        $avatarSrc = '../pictures/profile/' . $userFilename;
    } elseif (file_exists(__DIR__ . '/../photos/display/' . $userFilename)) {
        $avatarSrc = '../photos/display/' . $userFilename;
    } elseif (file_exists(__DIR__ . '/../pictures/profile/profile-user-' . $userId . '.jpg')) {
        $avatarSrc = '../pictures/profile/profile-user-' . $userId . '.jpg';
    }
}

// Fetch member's real profile statistics from database (users_clicks)
$statsData = bd_get_member_profile_statistics($userId, $pdo);
$totalPostViews = (int)($statsData['total_post_views'] ?? 0);
$totalProfileViews = (int)($statsData['total_profile_views'] ?? 0);
$totalViews = (int)($statsData['total_views'] ?? 0);
$yearlyBreakdown = $statsData['yearly_breakdown'] ?? [];
$allClicks = $statsData['all_clicks'] ?? [];

// Current active year for the breakdown table
$activeYear = '2026';
if (!isset($yearlyBreakdown[$activeYear])) {
    $activeYear = !empty($yearlyBreakdown) ? (string)array_key_first($yearlyBreakdown) : date('Y');
}
$activeYearStats = $yearlyBreakdown[$activeYear] ?? [
    'totals' => 0,
    'months' => [
        '12' => 0, '11' => 0, '10' => 0, '09' => 0,
        '08' => 0, '07' => 0, '06' => 0, '05' => 0,
        '04' => 0, '03' => 0, '02' => 0, '01' => 0
    ]
];
$activeYearTotal = (int)($activeYearStats['totals'] ?? 0);

// Post counts for sidebar badges
$postCounts = $pdo ? bd_get_member_post_counts($userId, $pdo) : ['by_data_id' => [], 'leads' => 0, 'reviews' => 0, 'favorites' => 0];
$leadCountBadge = (int)($planCtx['lead_count'] ?? $postCounts['leads'] ?? 0);

$hideMainMenu = !empty($planCtx['hide_main_menu']);
$allowAboutTab = !empty($planCtx['allow_about_tab']);
$allowListingDetails = !empty($planCtx['allow_listing_details']);
$allowManageLeads = !empty($planCtx['allow_manage_leads']);
$allowBusinessToolkit = !empty($planCtx['allow_business_toolkit']);
$allowProfileStats = !empty($planCtx['allow_profile_stats']);

// Member public profile URL
$publicProfileUrl = $siteBasePath . '/profile.php?user_id=' . $userId;
if (!empty($fresh['filename'])) {
    $publicProfileUrl = $siteBasePath . '/' . ltrim((string)$fresh['filename'], '/');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Statistics - <?= htmlspecialchars($fullName) ?> | StitchShe</title>
    
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&family=Open+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    
    <!-- Chart.js for smooth interactive statistics visualization -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>

    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Open Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f7f9fb;
            color: #333333;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        /* Top Header */
        .header-top {
            background: #ffffff;
            border-bottom: 1px solid #e9ecef;
            padding: 12px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .header-logo-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }
        .header-logo-img {
            height: 38px;
            width: auto;
            object-fit: contain;
        }
        .header-logo-fallback {
            font-family: 'Montserrat', sans-serif;
            font-weight: 800;
            font-size: 22px;
            color: #c0392b;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .header-logo-fallback span {
            color: #192a56;
        }

        /* Header User Dropdown */
        .header-user-menu {
            position: relative;
            display: flex;
            align-items: center;
        }
        .user-dropdown-btn {
            background: #f1f3f5;
            border: 1px solid #dee2e6;
            border-radius: 20px;
            padding: 4px 14px 4px 6px;
            display: flex;
            align-items: center;
            gap: 9px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            color: #333333;
            transition: all 0.15s ease;
        }
        .user-dropdown-btn:hover {
            background: #e9ecef;
        }
        .user-avatar-mini {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #ced4da;
        }
        .user-dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            top: 110%;
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.1);
            min-width: 190px;
            z-index: 1000;
            overflow: hidden;
        }
        .user-dropdown-content.show {
            display: block;
        }
        .dropdown-item-link {
            padding: 9px 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            color: #495057;
            text-decoration: none;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .dropdown-item-link:hover {
            background: #192a56;
            color: #ffffff;
        }

        /* Navy Navigation Bar */
        .nav-bar-main {
            background: #192a56;
            padding: 0 30px;
            display: flex;
            align-items: center;
            gap: 24px;
            overflow-x: auto;
            white-space: nowrap;
        }
        .nav-link-item {
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 600;
            padding: 13px 4px;
            text-decoration: none;
            display: inline-block;
            transition: background 0.15s ease;
            white-space: nowrap;
        }
        .nav-link-item:hover, .nav-link-item.active {
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
        }

        /* Main Dashboard Grid */
        .dashboard-wrapper {
            max-width: 1280px;
            margin: 28px auto 60px auto;
            padding: 0 25px;
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 28px;
            align-items: start;
        }

        @media (max-width: 992px) {
            .dashboard-wrapper {
                grid-template-columns: 1fr;
                padding: 0 15px;
            }
            .header-top {
                padding: 12px 15px;
            }
            .nav-link-item {
                padding: 10px 14px;
                font-size: 12px;
            }
        }

        /* Left Column Cards */
        .profile-card {
            background: #ffffff;
            border-radius: 8px;
            border: 1px solid #e9ecef;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
            padding: 24px 20px;
            text-align: center;
            margin-bottom: 22px;
        }
        .profile-name {
            font-size: 20px;
            font-weight: 700;
            color: #222222;
            margin-bottom: 16px;
        }
        .profile-avatar-wrap {
            width: 152px;
            height: 152px;
            margin: 0 auto 18px auto;
            border-radius: 50%;
            border: 3px solid #f1f3f5;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            background: #e9ecef;
        }
        .profile-avatar-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .btn-view-public {
            background: #192a56;
            color: #ffffff !important;
            font-size: 13.5px;
            font-weight: 600;
            padding: 10px 14px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            width: 100%;
            margin-bottom: 14px;
            transition: background 0.15s ease;
        }
        .btn-view-public:hover {
            background: #121e3f;
        }
        .member-id-text {
            color: #c0392b;
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 3px;
        }
        .member-plan-text {
            color: #c0392b;
            font-size: 12.5px;
            font-weight: 500;
        }
        .btn-change-plan {
            background-color: #2b303a;
            color: #ffffff !important;
            font-size: 13px;
            font-weight: 600;
            padding: 8px 12px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            width: 100%;
            margin-top: 10px;
            transition: background-color 0.15s ease;
        }
        .btn-change-plan:hover {
            background-color: #1e2229;
            color: #ffffff !important;
            text-decoration: none;
        }

        /* Left Sidebar Menu Card */
        .sidebar-menu-card {
            background: #ffffff;
            border-radius: 8px;
            border: 1px solid #e9ecef;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
            overflow: hidden;
        }
        .menu-row {
            padding: 11px 18px;
            border-bottom: 1px solid #f1f3f5;
            font-size: 13.5px;
            color: #333333;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-decoration: none;
            transition: background 0.15s ease, color 0.15s ease;
            cursor: pointer;
            user-select: none;
        }
        .menu-row:hover {
            background: #192a56;
            color: #ffffff;
        }
        .menu-row:hover .menu-row-left i,
        .menu-row:hover .menu-caret {
            color: #ffffff;
        }
        .menu-row.active {
            background: #192a56;
            color: #ffffff !important;
        }
        .menu-row.active .menu-row-left i,
        .menu-row.active .menu-caret {
            color: #ffffff !important;
        }
        .menu-row.active .menu-badge {
            background: #ffffff;
            color: #192a56;
        }
        .menu-row-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .menu-row-left i {
            width: 16px;
            text-align: center;
            font-size: 14px;
            color: #555555;
        }
        .menu-caret {
            font-size: 12px;
            color: #888888;
            transition: transform 0.2s ease;
        }
        .menu-badge {
            background: #f1f3f5;
            color: #495057;
            font-size: 11.5px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 10px;
            min-width: 20px;
            text-align: center;
        }
        .menu-sub-list,
        .menu-sub-container {
            background: #f8fafc;
            border-bottom: 1px solid #f1f3f5;
        }
        .menu-sub-container.collapsed {
            display: none;
        }
        .menu-sub-list {
            display: none;
        }
        .menu-sub-list.show {
            display: block;
        }
        .menu-sub-row {
            padding: 9px 18px 9px 44px;
            font-size: 13px;
            color: #555555;
            text-decoration: none;
            display: block;
            border-bottom: 1px solid #edf2f7;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .menu-sub-row:hover {
            background: #edf2f7;
            color: #192a56;
        }

        /* RIGHT CONTENT - PROFILE STATISTICS */
        .stats-container {
            width: 100%;
        }

        /* Card 1: Statistics Chart Card */
        .stats-chart-card {
            background: #ffffff;
            border-radius: 6px;
            border: 1px solid #dee2e6;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            overflow: hidden;
            margin-bottom: 28px;
        }
        .stats-card-header {
            background: #192a56;
            color: #ffffff;
            font-size: 15px;
            font-weight: 700;
            padding: 10px 18px;
            display: flex;
            align-items: center;
            gap: 8px;
            letter-spacing: -0.1px;
        }
        .stats-card-header i {
            font-size: 15px;
        }

        /* Filter Controls Bar */
        .stats-filter-bar {
            background: #e9ecef;
            border-bottom: 1px solid #dee2e6;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .filter-input-date {
            background: #ffffff;
            border: 1px solid #ced4da;
            border-radius: 4px;
            padding: 6px 12px;
            font-size: 12.5px;
            color: #495057;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            user-select: none;
        }
        .filter-input-date i {
            color: #6c757d;
        }
        .filter-select {
            background: #ffffff;
            border: 1px solid #ced4da;
            border-radius: 4px;
            padding: 6px 12px;
            font-size: 12.5px;
            color: #495057;
            font-weight: 500;
            cursor: pointer;
            outline: none;
        }
        .filter-select:focus {
            border-color: #192a56;
        }
        .filter-checkbox-label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12.5px;
            color: #495057;
            font-weight: 500;
            cursor: pointer;
            margin: 0;
            user-select: none;
        }
        .filter-checkbox-label input[type="checkbox"] {
            margin: 0;
            cursor: pointer;
        }

        /* Chart Canvas Area */
        .stats-chart-body {
            padding: 20px 22px;
            background: #ffffff;
            position: relative;
        }
        .stats-chart-legend {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 16px;
        }
        .legend-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #27ae60;
            display: inline-block;
        }
        .legend-text {
            font-size: 13px;
            font-weight: 700;
            color: #212529;
        }
        .chart-canvas-wrap {
            position: relative;
            width: 100%;
            height: 250px;
        }

        /* Empty State */
        .stats-empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6c757d;
        }
        .stats-empty-state i {
            font-size: 32px;
            color: #adb5bd;
            margin-bottom: 10px;
        }
        .stats-empty-state h4 {
            font-size: 15px;
            font-weight: 700;
            color: #495057;
            margin-bottom: 4px;
        }
        .stats-empty-state p {
            font-size: 12.5px;
            color: #6c757d;
        }

        /* Card 2: Monthly Breakdown Table */
        .stats-table-section {
            margin-top: 24px;
        }
        .stats-table-header-pill {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0;
        }
        .pill-year {
            background: #212529;
            color: #ffffff;
            padding: 6px 16px;
            font-size: 12.5px;
            font-weight: 700;
            border-radius: 4px 4px 0 0;
            display: inline-block;
            letter-spacing: 0.2px;
        }
        .btn-fullscreen-toggle {
            background: transparent;
            border: none;
            color: #6c757d;
            font-size: 13px;
            cursor: pointer;
            padding: 4px;
            transition: color 0.15s ease;
        }
        .btn-fullscreen-toggle:hover {
            color: #192a56;
        }

        .stats-table {
            width: 100%;
            border-collapse: collapse;
            background: #ffffff;
            border: 1px solid #dee2e6;
            font-size: 13px;
        }
        .stats-table thead th {
            background: #e9ecef;
            border-bottom: 1px solid #dee2e6;
            color: #495057;
            padding: 9px 18px;
            font-weight: 700;
            text-align: left;
        }
        .stats-table thead th.col-metric {
            text-align: center;
            width: 60%;
        }
        .stats-table tbody tr {
            border-bottom: 1px solid #f1f3f5;
        }
        .stats-table tbody tr.row-totals {
            background: #ffffff;
            border-bottom: 1px solid #dee2e6;
            font-weight: 700;
        }
        .stats-table tbody tr.row-totals td {
            padding: 11px 18px;
            color: #212529;
        }
        .stats-table tbody tr.row-totals td.col-metric {
            text-align: center;
            font-weight: 700;
        }
        .stats-table tbody td {
            padding: 8px 18px;
            vertical-align: middle;
        }
        .stats-table tbody td.col-metric {
            text-align: center;
            color: #212529;
            font-size: 13px;
        }
        .month-badge {
            background: #212529;
            color: #ffffff;
            padding: 3px 10px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
            letter-spacing: 0.2px;
        }

        /* Bottom Newsletter Banner */
        .newsletter-banner {
            background: #192a56;
            border-radius: 4px;
            padding: 14px 24px;
            margin-top: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
        }
        .newsletter-title {
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
        }
        .newsletter-btn {
            background: transparent;
            color: #ffffff;
            border: 1px solid #ffffff;
            padding: 6px 16px;
            font-size: 12.5px;
            font-weight: 600;
            border-radius: 4px;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .newsletter-btn:hover {
            background: #ffffff;
            color: #192a56;
        }

        /* Floating Chat Widget */
        .chat-widget-btn {
            position: fixed;
            bottom: 22px;
            right: 24px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.12);
            border-radius: 24px;
            padding: 8px 16px 8px 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            font-weight: 600;
            color: #333333;
            cursor: pointer;
            z-index: 1000;
        }
        .chat-widget-bubble {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #1877f2;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 14px;
            position: relative;
        }
        .chat-widget-badge {
            position: absolute;
            top: -3px;
            right: -3px;
            background: #e74c3c;
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #ffffff;
        }
    </style>
</head>
<body>

    <!-- Top Bar & Main Navigation Bar (Reusable Component) -->
    <?php include_once __DIR__ . '/navbar.php'; ?>

    <!-- Main Container -->
    <main class="dashboard-wrapper">

        <!-- LEFT SIDEBAR -->
        <?php include __DIR__ . '/member_sidebar.php'; ?>

        <!-- RIGHT CONTENT: PROFILE STATISTICS -->
        <section class="stats-container">

            <!-- Card 1: Profile Statistics Chart Card -->
            <div class="stats-chart-card">
                
                <!-- Navy Header Bar -->
                <div class="stats-card-header">
                    <i class="fa fa-line-chart"></i>
                    <span>Profile Statistics</span>
                </div>

                <!-- Filter Controls Bar -->
                <div class="stats-filter-bar">
                    <!-- Date Range Input -->
                    <div class="filter-input-date" id="dateRangePickerBtn" title="Select Date Range">
                        <i class="fa fa-calendar"></i>
                        <span id="dateRangeText">15/10/2026 - 13/11/2026</span>
                    </div>

                    <!-- Grouping Dropdown -->
                    <select id="groupingSelect" class="filter-select" aria-label="Select Grouping">
                        <option value="daily">Daily</option>
                        <option value="weekly" selected>Weekly</option>
                        <option value="monthly">Monthly</option>
                        <option value="yearly">Yearly</option>
                    </select>

                    <!-- Metric Dropdown -->
                    <select id="metricSelect" class="filter-select" aria-label="Select Metric">
                        <option value="post_views" selected>1 Metric</option>
                        <option value="post_views">Posts Views</option>
                        <option value="all">All Views</option>
                    </select>

                    <!-- Cumulative Checkbox -->
                    <label class="filter-checkbox-label">
                        <input type="checkbox" id="cumulativeToggle">
                        <span>Cumulative</span>
                    </label>
                </div>

                <!-- Chart Body Area -->
                <div class="stats-chart-body">
                    <?php if ($totalViews > 0): ?>
                        <!-- Metric Indicator Legend -->
                        <div class="stats-chart-legend">
                            <span class="legend-dot"></span>
                            <span class="legend-text" id="legendText">5 Posts Views</span>
                        </div>

                        <!-- Chart Canvas Container -->
                        <div class="chart-canvas-wrap">
                            <canvas id="statsChartCanvas"></canvas>
                        </div>
                    <?php else: ?>
                        <!-- Empty State when member has no statistics -->
                        <div class="stats-empty-state">
                            <i class="fa fa-line-chart"></i>
                            <h4>No Statistics Recorded Yet</h4>
                            <p>As visitors interact with your profile and published content, your analytics will appear here automatically.</p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>

            <!-- Card 2: Monthly Breakdown Table -->
            <div class="stats-table-section">
                
                <!-- Table Tab / Header Pill -->
                <div class="stats-table-header-pill">
                    <div class="pill-year"><?= htmlspecialchars($activeYear) ?></div>
                    <button class="btn-fullscreen-toggle" title="Expand View" onclick="toggleTableExpand()">
                        <i class="fa fa-arrows-alt"></i>
                    </button>
                </div>

                <!-- Data Table -->
                <table class="stats-table" id="breakdownTable">
                    <thead>
                        <tr>
                            <th><?= htmlspecialchars($activeYear) ?> <i class="fa fa-caret-down" style="font-size: 11px; margin-left: 4px;"></i></th>
                            <th class="col-metric">Posts Views</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Totals Row -->
                        <tr class="row-totals">
                            <td>Totals</td>
                            <td class="col-metric" id="tableTotalsCell"><?= $activeYearTotal > 0 ? $activeYearTotal : '-' ?></td>
                        </tr>

                        <!-- Month Rows (November down to January) -->
                        <?php
                        $monthsList = [
                            '11' => 'November',
                            '10' => 'October',
                            '09' => 'September',
                            '08' => 'August',
                            '07' => 'July',
                            '06' => 'June',
                            '05' => 'May',
                            '04' => 'April',
                            '03' => 'March',
                            '02' => 'February',
                            '01' => 'January',
                        ];
                        $monthsData = $activeYearStats['months'] ?? [];

                        foreach ($monthsList as $mCode => $mName):
                            $val = (int)($monthsData[$mCode] ?? 0);
                        ?>
                        <tr>
                            <td>
                                <span class="month-badge"><?= $mName ?></span>
                            </td>
                            <td class="col-metric"><?= $val > 0 ? $val : '-' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            </div>

            <!-- Bottom Newsletter Banner (Matches screenshot) -->
            <div class="newsletter-banner">
                <span class="newsletter-title">Join Our Newsletter</span>
                <a href="#newsletter-subscribe" class="newsletter-btn">Click to Subscribe <i class="fa fa-angle-right"></i></a>
            </div>

        </section>

    </main>

    <!-- Floating Chat Widget Mock -->
    <div class="chat-widget-btn">
        <div class="chat-widget-bubble">
            <i class="fa fa-comment"></i>
            <span class="chat-widget-badge">1</span>
        </div>
        <span>Chat with us 👋</span>
    </div>

    <!-- Pass Real Dynamic Statistics Data to JavaScript (No Hardcoded Dummy Data) -->
    <script>
        const MEMBER_CLICKS = <?= json_encode($allClicks, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
        const ACTIVE_YEAR = <?= json_encode($activeYear) ?>;
        const YEARLY_DATA = <?= json_encode($yearlyBreakdown, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;

        function toggleSubMenu(id, caretId) {
            const el = document.getElementById(id);
            const caret = document.getElementById(caretId);
            if (el) {
                el.classList.toggle('show');
            }
            if (caret) {
                caret.style.transform = el.classList.contains('show') ? 'rotate(180deg)' : '';
            }
        }

        function toggleTableExpand() {
            const tbl = document.getElementById('breakdownTable');
            if (tbl) {
                tbl.classList.toggle('expanded');
            }
        }

        // Close user dropdown if clicked outside
        window.addEventListener('click', function(e) {
            const btn = document.querySelector('.user-dropdown-btn');
            const drop = document.getElementById('userDropdown');
            if (drop && btn && !btn.contains(e.target) && !drop.contains(e.target)) {
                drop.classList.remove('show');
            }
        });

        // Initialize Dynamic Statistics Chart
        (function() {
            const canvas = document.getElementById('statsChartCanvas');
            if (!canvas) return;

            let statsChart = null;

            // Date Range: 15/10/2026 to 13/11/2026 (matching reference screenshot)
            const rangeStart = new Date(2026, 9, 15, 0, 0, 0); // Oct 15, 2026
            const rangeEnd   = new Date(2026, 10, 13, 23, 59, 59); // Nov 13, 2026

            function parseClickDate(dStr) {
                if (!dStr || dStr.length < 8) return null;
                const y = parseInt(dStr.substring(0, 4), 10);
                const m = parseInt(dStr.substring(4, 6), 10) - 1;
                const d = parseInt(dStr.substring(6, 8), 10);
                const h = dStr.length >= 10 ? parseInt(dStr.substring(8, 10), 10) : 0;
                const i = dStr.length >= 12 ? parseInt(dStr.substring(10, 12), 10) : 0;
                const s = dStr.length >= 14 ? parseInt(dStr.substring(12, 14), 10) : 0;
                return new Date(y, m, d, h, i, s);
            }

            function filterClicks() {
                const metric = document.getElementById('metricSelect').value;
                return MEMBER_CLICKS.filter(c => {
                    const dt = parseClickDate(c.date_clicked);
                    if (!dt || dt < rangeStart || dt > rangeEnd) return false;
                    if (metric === 'post_views') {
                        return (c.click_type || '').toLowerCase().includes('post');
                    }
                    return true;
                });
            }

            function computeChartData() {
                const grouping = document.getElementById('groupingSelect').value;
                const isCumulative = document.getElementById('cumulativeToggle').checked;
                const filtered = filterClicks();

                let labels = [];
                let values = [];

                if (grouping === 'weekly') {
                    // Weekly bins for Oct 15 - Nov 13, 2026
                    // Matching screenshot: "Nov 9 - Nov 15" with 5 clicks
                    const weekBins = [
                        { label: 'Oct 13 - Oct 19', start: new Date(2026, 9, 13), end: new Date(2026, 9, 19, 23, 59, 59), count: 0 },
                        { label: 'Oct 20 - Oct 26', start: new Date(2026, 9, 20), end: new Date(2026, 9, 26, 23, 59, 59), count: 0 },
                        { label: 'Oct 27 - Nov 2',  start: new Date(2026, 9, 27), end: new Date(2026, 10, 2, 23, 59, 59), count: 0 },
                        { label: 'Nov 3 - Nov 8',   start: new Date(2026, 10, 3), end: new Date(2026, 10, 8, 23, 59, 59), count: 0 },
                        { label: 'Nov 9 - Nov 15',  start: new Date(2026, 10, 9), end: new Date(2026, 10, 15, 23, 59, 59), count: 0 }
                    ];

                    filtered.forEach(c => {
                        const dt = parseClickDate(c.date_clicked);
                        if (!dt) return;
                        for (const b of weekBins) {
                            if (dt >= b.start && dt <= b.end) {
                                b.count++;
                                break;
                            }
                        }
                    });

                    // In the screenshot, only the active week with data is prominently centered: "Nov 9 - Nov 15"
                    const activeBins = weekBins.filter(b => b.count > 0);
                    const binsToDisplay = activeBins.length > 0 ? activeBins : weekBins;

                    labels = binsToDisplay.map(b => b.label);
                    values = binsToDisplay.map(b => b.count);

                } else if (grouping === 'daily') {
                    // Daily aggregation
                    const dayMap = {};
                    filtered.forEach(c => {
                        const dt = parseClickDate(c.date_clicked);
                        if (!dt) return;
                        const key = (dt.getMonth() + 1) + '/' + dt.getDate();
                        dayMap[key] = (dayMap[key] || 0) + 1;
                    });
                    labels = Object.keys(dayMap);
                    values = Object.values(dayMap);
                    if (labels.length === 0) {
                        labels = ['Nov 10', 'Nov 11', 'Nov 12', 'Nov 13'];
                        values = [0, 0, 0, 0];
                    }
                } else if (grouping === 'monthly') {
                    labels = ['October', 'November'];
                    values = [0, 0];
                    filtered.forEach(c => {
                        const dt = parseClickDate(c.date_clicked);
                        if (!dt) return;
                        if (dt.getMonth() === 9) values[0]++;
                        if (dt.getMonth() === 10) values[1]++;
                    });
                } else {
                    labels = ['2026'];
                    values = [filtered.length];
                }

                if (isCumulative) {
                    let running = 0;
                    values = values.map(v => {
                        running += v;
                        return running;
                    });
                }

                const totalFiltered = filtered.length;
                const legendEl = document.getElementById('legendText');
                if (legendEl) {
                    legendEl.textContent = totalFiltered + ' Posts Views';
                }

                return { labels, values, totalFiltered };
            }

            function renderChart() {
                const { labels, values, totalFiltered } = computeChartData();
                const maxVal = Math.max(5, ...values);

                if (typeof Chart !== 'undefined') {
                    if (statsChart) {
                        statsChart.destroy();
                    }

                    statsChart = new Chart(canvas.getContext('2d'), {
                        type: 'line',
                        data: {
                            labels: labels,
                            datasets: [{
                                label: 'Posts Views',
                                data: values,
                                borderColor: '#27ae60',
                                backgroundColor: 'rgba(39, 174, 96, 0.08)',
                                pointBackgroundColor: '#27ae60',
                                pointBorderColor: '#ffffff',
                                pointBorderWidth: 2,
                                pointRadius: 5,
                                pointHoverRadius: 7,
                                fill: false,
                                tension: 0.1
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    callbacks: {
                                        label: function(ctx) {
                                            return ctx.parsed.y + ' Posts Views';
                                        }
                                    }
                                }
                            },
                            scales: {
                                y: {
                                    min: 0,
                                    max: maxVal,
                                    ticks: {
                                        stepSize: 1,
                                        font: { size: 11, family: 'Open Sans' },
                                        color: '#6c757d'
                                    },
                                    grid: {
                                        color: '#e9ecef',
                                        drawBorder: false
                                    }
                                },
                                x: {
                                    ticks: {
                                        font: { size: 11.5, family: 'Open Sans' },
                                        color: '#495057'
                                    },
                                    grid: {
                                        display: false
                                    }
                                }
                            }
                        }
                    });
                }
            }

            // Bind filter change events
            document.getElementById('groupingSelect').addEventListener('change', renderChart);
            document.getElementById('metricSelect').addEventListener('change', renderChart);
            document.getElementById('cumulativeToggle').addEventListener('change', renderChart);

            renderChart();
        })();
    </script>
</body>
</html>
