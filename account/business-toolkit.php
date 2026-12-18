<?php
// account/business-toolkit.php - Member Dashboard Business Toolkit & Partner Offers
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../bd_template_helpers.php';

// Authentication Check
if (empty($_SESSION['member_logged_in']) || empty($_SESSION['user_id'])) {
    $_SESSION['redirect_to'] = '/account/business-toolkit.php';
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

// Direct URL Access Validation based on Membership Plan Setting
// Setting: Membership Plans -> Member's Dashboard -> Additional Settings -> Show "Business Toolkit" Offers
$accessCheck = function_exists('bd_check_account_page_access') 
    ? bd_check_account_page_access('business-toolkit', $userId, $pdo, $planCtx)
    : ['allowed' => !empty($planCtx['allow_business_toolkit'])];

if (empty($accessCheck['allowed'])) {
    $_SESSION['account_flash_notice'] = !empty($accessCheck['reason']) 
        ? $accessCheck['reason'] 
        : 'The Business Toolkit is disabled for your membership plan (' . htmlspecialchars($planName) . ').';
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

// Fetch all business toolkit partner offers grouped by category from database
$toolkitOffers = bd_get_business_toolkit_offers($pdo);

// Post counts for sidebar badges
$postCounts = $pdo ? bd_get_member_post_counts($userId, $pdo) : ['by_data_id' => [], 'leads' => 0, 'reviews' => 0, 'favorites' => 0];
$leadCountBadge = (int)($planCtx['lead_count'] ?? $postCounts['leads'] ?? 0);

$hideMainMenu = !empty($planCtx['hide_main_menu']);
$allowAboutTab = !empty($planCtx['allow_about_tab']);
$allowListingDetails = !empty($planCtx['allow_listing_details']);
$allowAnyPhotoUpload = !empty($planCtx['allow_any_photo_upload']);
$allowManageLeads = !empty($planCtx['allow_manage_leads']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business-toolkit - <?= htmlspecialchars($fullName) ?> | StitchShe</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;600;700;800&family=Montserrat:wght@600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Open Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: #f7f9fa;
            color: #333333;
            font-size: 13.5px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        /* Top Header */
        .header-top {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 14px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .header-logo-img {
            max-height: 44px;
            width: auto;
            display: block;
        }
        .header-user-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: #495057;
            font-weight: 600;
            font-size: 13.5px;
            cursor: pointer;
            position: relative;
        }
        .header-avatar-circle {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #ced4da;
            background: #e9ecef;
        }

        /* Top Navigation Bar */
        .main-navbar {
            background: #192a56;
            width: 100%;
        }
        .main-nav-inner {
            max-width: 1280px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
        }
        .nav-link-item {
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 600;
            padding: 14px 22px;
            text-decoration: none;
            display: inline-block;
            transition: background 0.15s ease;
            white-space: nowrap;
        }
        .nav-link-item:hover, .nav-link-item.active {
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
        }

        /* Main Dashboard Container */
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

        /* RIGHT MAIN CONTENT: BUSINESS TOOLKIT */
        .toolkit-container {
            width: 100%;
        }

        .toolkit-category-section {
            margin-bottom: 30px;
        }
        .toolkit-category-title {
            font-size: 19px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 16px;
            letter-spacing: -0.2px;
        }

        /* 3-Column Card Grid */
        .toolkit-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        @media (max-width: 1100px) {
            .toolkit-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 650px) {
            .toolkit-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Offer Card */
        .toolkit-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 24px 22px 20px 22px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            transition: box-shadow 0.15s ease, transform 0.15s ease;
        }
        .toolkit-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.07);
            transform: translateY(-2px);
        }

        /* Brand Logo Area */
        .card-brand-logo-wrap {
            height: 38px;
            display: flex;
            align-items: center;
            margin-bottom: 16px;
        }

        /* Brand Logo Styles */
        .brand-wix {
            font-family: 'Montserrat', sans-serif;
            font-size: 26px;
            font-weight: 900;
            letter-spacing: -1px;
            color: #000000;
            line-height: 1;
        }
        .brand-squarespace {
            font-family: 'Montserrat', sans-serif;
            font-size: 15px;
            font-weight: 800;
            letter-spacing: 1px;
            color: #111111;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .brand-godaddy {
            font-family: 'Montserrat', sans-serif;
            font-size: 18px;
            font-weight: 800;
            color: #1b1b1b;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .brand-designpickle {
            display: flex;
            flex-direction: column;
            line-height: 1;
        }
        .brand-designpickle .line1 {
            font-family: 'Montserrat', sans-serif;
            font-size: 14px;
            font-weight: 900;
            color: #111111;
            letter-spacing: 0.5px;
        }
        .brand-designpickle .line2 {
            font-family: 'Montserrat', sans-serif;
            font-size: 14px;
            font-weight: 900;
            color: #00b074;
            letter-spacing: 0.5px;
        }
        .brand-vistaprint {
            font-family: 'Montserrat', sans-serif;
            font-size: 18px;
            font-weight: 700;
            color: #1b2738;
            display: flex;
            align-items: center;
            gap: 7px;
        }
        .brand-vistaprint i {
            color: #0066cc;
            font-size: 19px;
        }
        .brand-adobe {
            font-family: 'Montserrat', sans-serif;
            font-size: 20px;
            font-weight: 900;
            color: #eb1000;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .brand-legalzoom {
            font-family: 'Montserrat', sans-serif;
            font-size: 19px;
            font-weight: 900;
            color: #111111;
            letter-spacing: 0.5px;
        }
        .brand-bizee {
            font-family: 'Montserrat', sans-serif;
            font-size: 22px;
            font-weight: 800;
            color: #18191f;
        }
        .brand-docusign {
            font-family: 'Montserrat', sans-serif;
            font-size: 18px;
            font-weight: 800;
            color: #212529;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .brand-docusign-box {
            width: 14px;
            height: 14px;
            background: #ff3333;
            border-radius: 2px;
        }
        .brand-quickbooks {
            font-family: 'Montserrat', sans-serif;
            font-size: 17px;
            font-weight: 800;
            color: #222222;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .brand-quickbooks-circle {
            width: 19px;
            height: 19px;
            border-radius: 50%;
            background: #2ca01c;
            color: #ffffff;
            font-size: 10px;
            font-weight: 900;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .brand-paypal {
            font-family: 'Montserrat', sans-serif;
            font-size: 20px;
            font-weight: 800;
            color: #003087;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .brand-paypal span {
            color: #0079c1;
        }
        .brand-freshbooks {
            font-family: 'Montserrat', sans-serif;
            font-size: 17px;
            font-weight: 800;
            color: #212529;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .brand-freshbooks-badge {
            background: #0075dd;
            color: #ffffff;
            width: 18px;
            height: 18px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: 900;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .brand-aweber {
            font-family: 'Montserrat', sans-serif;
            font-size: 19px;
            font-weight: 800;
            color: #0070e0;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .brand-mailerlite {
            font-family: 'Montserrat', sans-serif;
            font-size: 17px;
            font-weight: 800;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .brand-mailerlite-dot {
            background: #00a15d;
            color: #ffffff;
            font-size: 10px;
            font-weight: 800;
            padding: 2px 5px;
            border-radius: 3px;
        }
        .brand-kit {
            font-family: 'Montserrat', sans-serif;
            font-size: 22px;
            font-weight: 900;
            color: #111111;
        }
        .brand-grasshopper {
            font-family: 'Montserrat', sans-serif;
            font-size: 17px;
            font-weight: 800;
            color: #222222;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .brand-grasshopper-icon {
            color: #55b334;
            font-size: 18px;
        }
        .brand-ringcentral {
            font-family: 'Montserrat', sans-serif;
            font-size: 17px;
            font-weight: 800;
            color: #0073ea;
        }
        .brand-ringcentral span {
            color: #ff6a00;
        }
        .brand-zoom {
            font-family: 'Montserrat', sans-serif;
            font-size: 23px;
            font-weight: 800;
            color: #2d8cff;
            letter-spacing: -0.5px;
        }
        .brand-fiverr {
            font-family: 'Montserrat', sans-serif;
            font-size: 21px;
            font-weight: 900;
            color: #222222;
        }
        .brand-fiverr span {
            color: #1dbf73;
        }
        .brand-appsumo {
            font-family: 'Montserrat', sans-serif;
            font-size: 19px;
            font-weight: 900;
            color: #111111;
            letter-spacing: 0.5px;
        }
        .brand-upwork {
            font-family: 'Montserrat', sans-serif;
            font-size: 20px;
            font-weight: 900;
            color: #14a800;
            letter-spacing: -0.5px;
        }

        /* Card Content */
        .card-headline {
            font-size: 13.5px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 6px;
            line-height: 1.35;
        }
        .card-description {
            font-size: 12px;
            color: #6b7280;
            line-height: 1.45;
            margin-bottom: 12px;
            min-height: 35px;
        }

        /* Offer Tag / Feature Pill */
        .card-offer-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #f1f5f9;
            color: #3b5998;
            font-size: 11px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 12px;
            margin-bottom: 16px;
            width: fit-content;
        }
        .card-offer-tag i {
            font-size: 10px;
            color: #475569;
        }

        /* Claim Offer Button */
        .btn-claim-offer {
            display: block;
            width: 100%;
            background: #eaedf1;
            color: #374151 !important;
            border: 1px solid #d1d5db;
            border-radius: 5px;
            font-size: 12.5px;
            font-weight: 600;
            padding: 8px 12px;
            text-align: center;
            text-decoration: none;
            transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }
        .btn-claim-offer:hover {
            background: #dfe3e8;
            border-color: #9ca3af;
            color: #111827 !important;
            text-decoration: none;
        }

        /* Floating Chat Widget Mock */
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

    <!-- Main Dashboard Container -->
    <main class="dashboard-wrapper">

        <!-- LEFT SIDEBAR -->
        <?php 
        $activeMenu = 'business-toolkit';
        include __DIR__ . '/member_sidebar.php'; 
        unset($activeMenu);
        ?>

        <!-- RIGHT MAIN CONTENT: BUSINESS TOOLKIT OFFERS -->
        <section class="right-column toolkit-container">

            <?php if (!empty($toolkitOffers)): ?>
                <?php foreach ($toolkitOffers as $categoryName => $offers): ?>
                <div class="toolkit-category-section">
                    <h2 class="toolkit-category-title"><?= htmlspecialchars($categoryName) ?></h2>
                    
                    <div class="toolkit-grid">
                        <?php foreach ($offers as $offer): ?>
                        <?php
                            $sName = strtolower((string)($offer['system_name'] ?? ''));
                            $brandName = (string)($offer['name'] ?? '');
                            $ctaUrl = (string)($offer['cta_url'] ?? '#');
                            $ctaText = (string)($offer['cta_text'] ?: 'Click to Claim Offer');
                        ?>
                        <div class="toolkit-card">
                            <div class="toolkit-card-top">
                                <!-- Brand Logo Representation -->
                                <div class="card-brand-logo-wrap">
                                    <?php if ($sName === 'wix'): ?>
                                        <div class="brand-wix">WiX</div>
                                    <?php elseif ($sName === 'squarespace'): ?>
                                        <div class="brand-squarespace">
                                            <i class="fa fa-clone" style="transform: rotate(45deg); font-size: 16px;"></i> SQUARESPACE
                                        </div>
                                    <?php elseif ($sName === 'godaddy'): ?>
                                        <div class="brand-godaddy">
                                            <i class="fa fa-heart-o" style="color: #00838c; font-size: 18px;"></i> GoDaddy
                                        </div>
                                    <?php elseif ($sName === 'design_pickle'): ?>
                                        <div class="brand-designpickle">
                                            <span class="line1">DESIGN</span>
                                            <span class="line2">PICKLE</span>
                                        </div>
                                    <?php elseif ($sName === 'vistaprint'): ?>
                                        <div class="brand-vistaprint">
                                            <i class="fa fa-bookmark"></i> vistaprint
                                        </div>
                                    <?php elseif ($sName === 'adobe'): ?>
                                        <div class="brand-adobe">
                                            <i class="fa fa-play" style="transform: rotate(-90deg); font-size: 15px;"></i> Adobe
                                        </div>
                                    <?php elseif ($sName === 'legalzoom'): ?>
                                        <div class="brand-legalzoom">LEGALZOOM</div>
                                    <?php elseif ($sName === 'bizee'): ?>
                                        <div class="brand-bizee">bizee</div>
                                    <?php elseif ($sName === 'docusign'): ?>
                                        <div class="brand-docusign">
                                            <span class="brand-docusign-box"></span> docusign
                                        </div>
                                    <?php elseif ($sName === 'quickbooks'): ?>
                                        <div class="brand-quickbooks">
                                            <span class="brand-quickbooks-circle">qb</span> quickbooks
                                        </div>
                                    <?php elseif ($sName === 'paypal'): ?>
                                        <div class="brand-paypal">
                                            Pay<span>Pal</span>
                                        </div>
                                    <?php elseif ($sName === 'freshbooks'): ?>
                                        <div class="brand-freshbooks">
                                            <span class="brand-freshbooks-badge">F</span> FreshBooks
                                        </div>
                                    <?php elseif ($sName === 'aweber'): ?>
                                        <div class="brand-aweber">
                                            <i class="fa fa-rss"></i> AWeber
                                        </div>
                                    <?php elseif ($sName === 'mailerlite'): ?>
                                        <div class="brand-mailerlite">
                                            mailer<span class="brand-mailerlite-dot">lite</span>
                                        </div>
                                    <?php elseif ($sName === 'kit'): ?>
                                        <div class="brand-kit">Kit</div>
                                    <?php elseif ($sName === 'grasshopper'): ?>
                                        <div class="brand-grasshopper">
                                            <i class="fa fa-bug brand-grasshopper-icon"></i> Grasshopper
                                        </div>
                                    <?php elseif ($sName === 'ringcentral'): ?>
                                        <div class="brand-ringcentral">
                                            Ring<span>Central</span>
                                        </div>
                                    <?php elseif ($sName === 'zoom'): ?>
                                        <div class="brand-zoom">zoom</div>
                                    <?php elseif ($sName === 'fiverr'): ?>
                                        <div class="brand-fiverr">fiverr<span>.</span></div>
                                    <?php elseif ($sName === 'appsumo'): ?>
                                        <div class="brand-appsumo">APPSUMO</div>
                                    <?php elseif ($sName === 'upwork'): ?>
                                        <div class="brand-upwork">upwork</div>
                                    <?php else: ?>
                                        <div style="font-weight: 800; font-size: 18px; color: #1f2937;"><?= htmlspecialchars($brandName) ?></div>
                                    <?php endif; ?>
                                </div>

                                <!-- Headline & Description -->
                                <div class="card-headline"><?= htmlspecialchars($offer['headline'] ?? '') ?></div>
                                <div class="card-description"><?= htmlspecialchars($offer['description'] ?? '') ?></div>

                                <!-- Offer Feature Pill -->
                                <?php if (!empty($offer['offer'])): ?>
                                <div class="card-offer-tag">
                                    <i class="fa fa-cog"></i>
                                    <span><?= htmlspecialchars($offer['offer']) ?></span>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Claim Offer CTA Button -->
                            <a href="<?= htmlspecialchars($ctaUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn-claim-offer">
                                <?= htmlspecialchars($ctaText) ?>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 60px 20px; background: #ffffff; border-radius: 8px; border: 1px solid #e5e7eb;">
                    <i class="fa fa-info-circle" style="font-size: 28px; color: #9ca3af; margin-bottom: 12px;"></i>
                    <h3 style="font-size: 16px; font-weight: 700; color: #374151;">No Partner Offers Available</h3>
                    <p style="color: #6b7280; font-size: 13px; margin-top: 6px;">Check back soon for exclusive deals and partner discounts.</p>
                </div>
            <?php endif; ?>

        </section>

    </main>

    <!-- Floating Chat Mock (matches screenshot) -->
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
    </script>
</body>
</html>

