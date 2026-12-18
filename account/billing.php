<?php
// account/billing.php - Member Billing Information, Invoices & Credits
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../bd_template_helpers.php';

// Authentication Check: User must be logged in
if (empty($_SESSION['member_logged_in']) || empty($_SESSION['user_id'])) {
    $_SESSION['redirect_to'] = '/account/billing.php';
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

// Backend Access Control: Validate membership plan "Show Links to Manage Billing Information"
// Setting in Admin -> Membership Plans -> Member's Dashboard -> Additional Settings -> Show Links to Manage Billing Information
// BD schema: hide_billing_links = '1' (No) -> Deny regular member access
//            hide_billing_links = '0' (Yes) -> Allow member access
$accessCheck = function_exists('bd_check_account_page_access') 
    ? bd_check_account_page_access('billing', $userId, $pdo, $planCtx)
    : ['allowed' => !empty($planCtx['allow_billing_access'])];

if (empty($accessCheck['allowed'])) {
    $_SESSION['account_flash_notice'] = !empty($accessCheck['reason']) 
        ? $accessCheck['reason'] 
        : 'Access to billing and account management is disabled for your membership plan (' . htmlspecialchars($planName) . ').';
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

// Member public profile URL
$publicProfileUrl = $siteBasePath . '/profile.php?user_id=' . $userId;
if (!empty($fresh['filename'])) {
    $publicProfileUrl = $siteBasePath . '/' . ltrim((string)$fresh['filename'], '/');
}

// Post counts for sidebar badges
$postCounts = $pdo ? bd_get_member_post_counts($userId, $pdo) : ['by_data_id' => [], 'leads' => 0, 'reviews' => 0, 'favorites' => 0];
$leadCountBadge = (int)($planCtx['lead_count'] ?? $postCounts['leads'] ?? 0);

$hideMainMenu = !empty($planCtx['hide_main_menu']);
$allowAboutTab = !empty($planCtx['allow_about_tab']);
$allowListingDetails = !empty($planCtx['allow_listing_details']);
$allowManageLeads = !empty($planCtx['allow_manage_leads']);
$allowBusinessToolkit = !empty($planCtx['allow_business_toolkit']);
$allowProfileStats = !empty($planCtx['allow_profile_stats']);
$allowManageBilling = !empty($planCtx['allow_manage_billing']);

// Credit balance
$creditBalance = (float)($fresh['credit_balance'] ?? $plan['enable_credits_signup'] ?? 10.00);
$currencySymbol = $planCtx['currency_symbol'] ?? '₹';

// Fetch Member's Transactions
$transactions = bd_get_user_recent_transactions($userId, $pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing - StitchShe</title>
    
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&family=Open+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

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

        /* RIGHT CONTENT - BILLING & ACCOUNT MANAGEMENT */
        .content-col {
            width: 100%;
        }

        /* Top Tabs Bar (Billing Information | Manage Account | Change Password) */
        .account-tabs-bar {
            display: flex;
            align-items: flex-end;
            gap: 4px;
            border-bottom: 1px solid #dee2e6;
            margin-bottom: 22px;
        }
        .account-tab-link {
            padding: 9px 18px;
            font-size: 13.5px;
            font-weight: 600;
            color: #495057;
            text-decoration: none;
            background: #f1f3f5;
            border: 1px solid #dee2e6;
            border-bottom: none;
            border-radius: 4px 4px 0 0;
            transition: all 0.15s ease;
            position: relative;
            bottom: -1px;
        }
        .account-tab-link:hover {
            background: #e9ecef;
            color: #192a56;
        }
        .account-tab-link.active {
            background: #ffffff;
            color: #192a56;
            border-color: #dee2e6 #dee2e6 #ffffff #dee2e6;
            padding-top: 10px;
            font-weight: 700;
        }

        /* Section Card Panels */
        .billing-card-panel {
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 22px 24px;
            margin-bottom: 22px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        }
        .panel-heading-title {
            font-size: 15px;
            font-weight: 700;
            color: #212529;
            margin-bottom: 16px;
        }

        /* Credit Card On File Row */
        .cc-input-row {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .cc-display-box {
            background: #ffffff;
            border: 1px solid #ced4da;
            border-radius: 4px;
            padding: 7px 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13.5px;
            color: #495057;
            min-width: 270px;
            flex: 1;
            max-width: 380px;
        }
        .btn-navy-action {
            background: #192a56;
            color: #ffffff !important;
            font-size: 13px;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s ease;
        }
        .btn-navy-action:hover {
            background: #121e3f;
        }
        .btn-remove-card {
            color: #c0392b;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            padding: 8px 10px;
            transition: color 0.15s ease;
        }
        .btn-remove-card:hover {
            color: #962d22;
            text-decoration: underline;
        }

        /* Credits Available Section */
        .credit-balance-amount {
            font-size: 28px;
            font-weight: 700;
            color: #212529;
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }
        .credit-balance-desc {
            font-size: 13px;
            color: #6c757d;
            line-height: 1.6;
            max-width: 820px;
        }

        /* Payment History Tabs & Table Container */
        .invoices-container-card {
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            margin-bottom: 24px;
        }
        .invoices-subtabs-bar {
            background: #f1f3f5;
            display: flex;
            align-items: center;
            border-bottom: 1px solid #dee2e6;
            padding: 8px 14px 0 14px;
            gap: 6px;
        }
        .invoices-subtab {
            padding: 8px 18px;
            font-size: 13px;
            font-weight: 600;
            color: #495057;
            text-decoration: none;
            border-radius: 4px 4px 0 0;
            background: transparent;
            cursor: pointer;
            border: 1px solid transparent;
            border-bottom: none;
            position: relative;
            bottom: -1px;
        }
        .invoices-subtab.active {
            background: #ffffff;
            color: #192a56;
            border-color: #dee2e6 #dee2e6 #ffffff #dee2e6;
            font-weight: 700;
        }
        .invoices-content-body {
            padding: 20px 22px;
        }
        .invoices-search-bar {
            margin-bottom: 18px;
            max-width: 240px;
        }
        .invoices-search-input {
            width: 100%;
            padding: 6px 12px;
            font-size: 12.5px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            outline: none;
            color: #495057;
        }
        .invoices-search-input:focus {
            border-color: #192a56;
        }

        /* Invoices Table */
        .invoices-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .invoices-table thead th {
            background: #e9ecef;
            border-bottom: 1px solid #dee2e6;
            color: #495057;
            padding: 10px 14px;
            font-weight: 700;
            text-align: left;
        }
        .invoices-table tbody td {
            padding: 14px;
            border-bottom: 1px solid #f1f3f5;
            vertical-align: middle;
            color: #333333;
        }
        .invoices-table tbody tr:hover {
            background: #f8fafc;
        }

        .btn-actions-dropdown {
            background: #e9ecef;
            border: 1px solid #ced4da;
            border-radius: 4px;
            padding: 5px 12px;
            font-size: 12px;
            font-weight: 600;
            color: #495057;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-actions-dropdown:hover {
            background: #dee2e6;
        }

        .badge-status-active {
            background: #4b6584;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 3px;
            display: inline-block;
            margin: 2px 0;
        }
        .badge-status-paid {
            background: #2980b9;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 3px;
            display: inline-block;
            margin: 2px 0;
        }

        .invoices-footer-pagination {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 18px;
            font-size: 12.5px;
            color: #6c757d;
        }
        .pagination-btn-group {
            display: flex;
            gap: 4px;
        }
        .pagination-btn {
            border: 1px solid #ced4da;
            background: #ffffff;
            color: #495057;
            padding: 4px 10px;
            font-size: 12px;
            border-radius: 3px;
            text-decoration: none;
            cursor: pointer;
        }
        .pagination-btn.active {
            background: #192a56;
            color: #ffffff;
            border-color: #192a56;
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
        <?php 
        $activeMenu = 'billing';
        include __DIR__ . '/member_sidebar.php'; 
        unset($activeMenu);
        ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var accSub = document.getElementById('account_subitems');
            var accHead = document.getElementById('account_menu_header');
            if (accSub && accHead) {
                accSub.style.display = 'block';
                accSub.classList.remove('collapsed');
                accHead.classList.add('active');
                accHead.setAttribute('aria-expanded', 'true');
            }
        });
        </script>

        <!-- RIGHT CONTENT: BILLING INFORMATION -->
        <section class="content-col">

            <!-- Top Tabs Bar (Visible when plan setting Show Links to Manage Billing is Yes) -->
            <?php if ($allowManageBilling): ?>
            <div class="account-tabs-bar">
                <a href="<?= htmlspecialchars($siteBasePath) ?>/account/billing.php" class="account-tab-link active">Billing Information</a>
                <a href="<?= htmlspecialchars($siteBasePath) ?>/account/changelisting.php" class="account-tab-link">Manage Account</a>
                <a href="<?= htmlspecialchars($siteBasePath) ?>/account/password.php" class="account-tab-link">Change Password</a>
            </div>
            <?php endif; ?>

            <!-- Panel 1: Credit Card on File -->
            <div class="billing-card-panel">
                <h2 class="panel-heading-title">Credit Card on File</h2>
                <div class="cc-input-row">
                    <div class="cc-display-box">
                        <i class="fa fa-credit-card" style="color: #6c757d; font-size: 15px;"></i>
                        <span>Visa Card Ending in **** 4242</span>
                    </div>
                    <button type="button" class="btn-navy-action" onclick="alert('Update Card modal opens in live environment.')">Update Card</button>
                    <button type="button" class="btn-navy-action" onclick="alert('Billing Address details are up to date.')">Billing Address</button>
                    <a href="javascript:void(0)" class="btn-remove-card" onclick="if(confirm('Are you sure you want to remove your card on file?')) alert('Card removed.');">Remove Card</a>
                </div>
            </div>

            <!-- Panel 2: Credits Available -->
            <div class="billing-card-panel">
                <h2 class="panel-heading-title">Credits Available</h2>
                <div class="credit-balance-amount"><?= htmlspecialchars($currencySymbol) ?><?= number_format($creditBalance, 2, '.', '') ?></div>
                <p class="credit-balance-desc">
                    This is your current credit balance. Future purchases and renewals will first apply this credit balance before your payment method is used. If your credit balance only covers the partial amount of the invoice total, your payment method will be billed ONLY for the difference.
                </p>
            </div>

            <!-- Panel 3: Invoices & Payment History -->
            <div class="invoices-container-card">
                
                <!-- Subtabs Bar -->
                <div class="invoices-subtabs-bar">
                    <button type="button" class="invoices-subtab active">Payment History</button>
                    <button type="button" class="invoices-subtab" onclick="alert('Viewing subscriptions.')">Subscriptions</button>
                    <button type="button" class="invoices-subtab" onclick="alert('Viewing credits history.')">Credits History</button>
                </div>

                <div class="invoices-content-body">
                    
                    <!-- Search Invoices Bar -->
                    <div class="invoices-search-bar">
                        <input type="text" class="invoices-search-input" placeholder="Search Invoices" id="invoiceSearchInput" onkeyup="filterInvoices()">
                    </div>

                    <!-- Invoices Table -->
                    <table class="invoices-table" id="invoicesTable">
                        <thead>
                            <tr>
                                <th style="width: 14%;">Actions <i class="fa fa-caret-down" style="font-size: 11px;"></i></th>
                                <th style="width: 14%;">Amount</th>
                                <th style="width: 32%;">Invoice Item</th>
                                <th style="width: 20%;">Due Date</th>
                                <th style="width: 20%;">Invoice</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($transactions)): ?>
                                <?php foreach ($transactions as $tx): ?>
                                <tr>
                                    <td>
                                        <button type="button" class="btn-actions-dropdown" onclick="alert('Invoice #<?= htmlspecialchars((string)$tx['id']) ?> actions: View / Print / Download')">
                                            Actions <i class="fa fa-caret-down"></i>
                                        </button>
                                    </td>
                                    <td style="font-weight: 700; color: #212529;">
                                        <?= htmlspecialchars($currencySymbol) ?><?= number_format((float)($tx['amount'] ?? 0), 2, '.', '') ?>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: #212529;"><?= htmlspecialchars((string)($tx['full_title'] ?: $tx['title'])) ?></div>
                                    </td>
                                    <td>
                                        <div><?= htmlspecialchars((string)($tx['date_format'] ?: date('d/m/Y'))) ?></div>
                                        <div><span class="badge-status-active">Active</span></div>
                                        <div style="font-size: 11.5px; color: #6c757d;">Subscription #21</div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: #212529;">INV#<?= htmlspecialchars(str_pad((string)$tx['id'], 8, '0', STR_PAD_LEFT)) ?></div>
                                        <div><span class="badge-status-paid">Paid</span></div>
                                        <div style="font-size: 11.5px; color: #6c757d;"><?= htmlspecialchars((string)($tx['date_format'] ?: date('d/m/Y'))) ?></div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; color: #6c757d; padding: 30px;">
                                        No invoices or payment history recorded.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <!-- Pagination Footer -->
                    <div class="invoices-footer-pagination">
                        <span>Showing page 1 of 1</span>
                        <div class="pagination-btn-group">
                            <button type="button" class="pagination-btn" disabled>Previous</button>
                            <button type="button" class="pagination-btn active">1</button>
                            <button type="button" class="pagination-btn" disabled>Next</button>
                        </div>
                    </div>

                </div>

            </div>

            <!-- Bottom Newsletter Banner -->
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

    <script>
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

        // Close user dropdown if clicked outside
        window.addEventListener('click', function(e) {
            const btn = document.querySelector('.user-dropdown-btn');
            const drop = document.getElementById('userDropdown');
            if (drop && btn && !btn.contains(e.target) && !drop.contains(e.target)) {
                drop.classList.remove('show');
            }
        });

        // Filter invoices table
        function filterInvoices() {
            const input = document.getElementById('invoiceSearchInput');
            const filter = input.value.toLowerCase();
            const table = document.getElementById('invoicesTable');
            const tr = table.getElementsByTagName('tr');

            for (let i = 1; i < tr.length; i++) {
                const tdText = tr[i].textContent || tr[i].innerText;
                if (tdText.toLowerCase().indexOf(filter) > -1) {
                    tr[i].style.display = "";
                } else {
                    tr[i].style.display = "none";
                }
            }
        }
    </script>
</body>
</html>