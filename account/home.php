<?php
// account/home.php - StitchShe Member Portal & Dashboard (Pixel-Perfect Match to stitchshe.directoryup.com/account/home)
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../bd_template_helpers.php';

// Check if member is logged in
if (empty($_SESSION['member_logged_in']) || empty($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$userEmail = $_SESSION['user_email'] ?? '';
$userName = $_SESSION['user_name'] ?? 'Member';
$userCompany = $_SESSION['user_company'] ?? '';
$userData = $_SESSION['user_data'] ?? [];

$planName = 'Standard Member';
$userFilename = '';
$formattedJoinDate = date('m/d/Y');
$isActive = false;
$isVerified = false;
$planCtx = [];
$plan = [];
$canPostIds = [];
$upgradePlans = [];
$postCounts = ['by_data_id' => [], 'leads' => 0, 'reviews' => 0, 'favorites' => 0];
$completionPct = 0;

// Refresh fresh details from database and resolve synchronized Membership Plan context
$pdo = getDbConnection();
if ($pdo) {
    $planCtx = bd_get_member_plan_context($userId, $pdo);
    $fresh = $planCtx['member'] ?? [];
    if ($fresh) {
        $userData = array_merge($userData, $fresh);
        $first = $fresh['first_name'] ?? '';
        $last = $fresh['last_name'] ?? '';
        $userName = trim("$first $last") ?: ($fresh['company'] ?? $userName);
        $userCompany = $fresh['company'] ?? $userCompany;
        $userEmail = $fresh['email'] ?? $userEmail;
        if (!empty($fresh['filename'])) {
            $userFilename = $fresh['filename'];
        }
        if (!empty($fresh['signup_date'])) {
            $sd = (string)$fresh['signup_date'];
            if (strlen($sd) >= 8) {
                $formattedJoinDate = substr($sd, 6, 2) . '/' . substr($sd, 4, 2) . '/' . substr($sd, 0, 4);
            }
        }
        $isActive = ($fresh['active'] == 2 || $fresh['active'] == 1);
        $isVerified = !empty($fresh['verified']);

        $_SESSION['user_name'] = $userName;
        $_SESSION['user_company'] = $userCompany;
        $_SESSION['user_email'] = $userEmail;
        $_SESSION['user_data'] = $userData;
        $_SESSION['subscription_id'] = (int)($fresh['subscription_id'] ?? 0);
    }
    $plan = $planCtx['plan'] ?? [];
    if (!empty($planCtx['plan_name'])) {
        $planName = $planCtx['plan_name'];
    }
    $canPostIds = $planCtx['post_rules']['can_post_ids'] ?? [];
    $upgradePlans = $planCtx['upgrade_plans'] ?? [];
    // Auto sync posts with Brilliant Directories API (cached for 60 seconds to keep dashboard response fast)
    if (!empty($_GET['sync']) || empty($_SESSION['last_dashboard_posts_sync_' . $userId]) || (time() - (int)($_SESSION['last_dashboard_posts_sync_' . $userId] ?? 0)) > 60) {
        if (!function_exists('syncAllMemberPostsWithBdApi')) {
            @include_once __DIR__ . '/../api-contact-form.php';
        }
        if (function_exists('syncAllMemberPostsWithBdApi')) {
            try {
                syncAllMemberPostsWithBdApi($pdo, $userId);
            } catch (\Throwable $e) {}
        }
        $_SESSION['last_dashboard_posts_sync_' . $userId] = time();
    }

    $postCounts = bd_get_member_post_counts($userId, $pdo);

    // Dynamic profile completion calculation
    $compChecks = 0;
    if (!empty($userData['first_name']) || !empty($userData['company'])) $compChecks++;
    if (!empty($userData['city']) || !empty($userData['phone_number'])) $compChecks++;
    if (!empty($userData['about_me']) || !empty($userData['search_description'])) $compChecks++;
    if (!empty($userData['profession_id'])) $compChecks++;
    try {
        $hasPh = (int)$pdo->query("SELECT COUNT(*) FROM users_photo WHERE user_id = " . (int)$userId)->fetchColumn() > 0;
        if ($hasPh) $compChecks++;
    } catch (\Throwable $e) {}
    $completionPct = min(100, max(20, $compChecks * 20));
}

$planFlag = static function (string $key, bool $default = true) use ($plan): bool {
    if (!array_key_exists($key, $plan) || $plan[$key] === '' || $plan[$key] === null) {
        return $default;
    }
    $v = strtolower(trim((string)$plan[$key]));
    return ($v === '1' || $v === 'yes' || $v === 'true');
};

$hasConfiguredCanPost = !empty($plan['__found']) && trim((string)($plan['data_settings'] ?? '')) !== '';
$canPublishDataId = static function (int $did) use ($hasConfiguredCanPost, $canPostIds): bool {
    return !$hasConfiguredCanPost || in_array($did, $canPostIds, true);
};

$showSteps           = $planFlag('show_dashboard_steps', true);
$showProgressBar     = $planFlag('show_dashboard_progress_bar', true);
$showAddContent      = $planFlag('show_add_content', true);
$showManageListing   = $planFlag('show_dashboard_manage_listing', true);
$showAccountDetails  = $planFlag('show_dashboard_account_details', true);
$showMemberBadge     = $planFlag('show_dashboard_member_badge', true);
$showQrCode          = $planFlag('show_dashboard_qr_code', true);
$showRecentTransactions = !empty($planCtx['show_recent_transactions'])
    || $planFlag('show_dashboard_transaction_history', false)
    || $planFlag('show_recent_transactions', false);
$recentTransactions  = $showRecentTransactions ? bd_get_user_recent_transactions($userId, $pdo) : [];
$currencySymbol      = $planCtx['currency_symbol'] ?? (function_exists('bd_get_currency_symbol') ? bd_get_currency_symbol($pdo) : '₹');
$hideBillingLinks    = $planFlag('hide_billing_links', false);
$hideNotifications   = $planFlag('hide_notifications', false);
$showProfileStats    = !empty($planCtx['allow_profile_stats']);
$showBusinessToolkit = !empty($planCtx['allow_business_toolkit']) || $planFlag('show_business_toolkit', false);
$enableCredits       = $planFlag('enable_credits', false);
$verifyFeature       = $planFlag('promote_feature_verify', true);
$allowAnyPhotoUpload = !empty($planCtx['allow_any_photo_upload']);
$allowListingDetails = !empty($planCtx['allow_listing_details']);
$allowAboutTab       = !empty($planCtx['allow_about_tab']);
$dashboardHeaderHtml = trim((string)($plan['membership_dashboard_header_content'] ?? $plan['user_dashboard_header_widget'] ?? ''));
$dashboardBadgeRaw   = trim((string)($plan['dashboard_badge'] ?? $plan['dashboard_member_badge'] ?? ''));
$byDataId            = $postCounts['by_data_id'] ?? [];

// Extract first name for "Welcome, Kavitha"
$nameParts = explode(' ', $userName);
$firstName = $nameParts[0] ?: 'Member';

// Dynamic profile photo from database (users_photo)
$avatarFile = '';
if ($pdo) {
    try {
        $stmtP = $pdo->prepare("SELECT file FROM users_photo WHERE user_id = ? AND type = 'photo' ORDER BY photo_id DESC LIMIT 1");
        $stmtP->execute([$userId]);
        $avatarFile = $stmtP->fetchColumn() ?: '';
    } catch (Throwable $e) {}
}

// Dynamic logo from database (users_photo)
$logoFile = '';
if ($pdo) {
    try {
        $stmtL = $pdo->prepare("SELECT file FROM users_photo WHERE user_id = ? AND type = 'logo' ORDER BY photo_id DESC LIMIT 1");
        $stmtL->execute([$userId]);
        $logoFile = $stmtL->fetchColumn() ?: '';
    } catch (Throwable $e) {}
}

// StitchShe Website Header Logo (Top-Left of page)
$logoPath = '../images/logo-1790645318-9085.png';
if (!file_exists(__DIR__ . '/' . $logoPath)) {
    $logoPath = 'https://stitchshe.directoryup.com/images/logo-1790645318-9085.png';
}

// Avatar resolution:
// 1. If member profile photo exists -> display profile photo.
// 2. If profile photo is empty -> display member's logo photo.
// 3. If both profile photo and logo photo are empty -> display default placeholder.
$avatarFallbackUrl = '';
$defaultAvatarPlaceholder = 'https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png';

if (!empty($avatarFile)) {
    // Profile photo exists -> view profile photo
    if (file_exists(__DIR__ . '/../pictures/profile/' . $avatarFile)) {
        $avatarPath = '../pictures/profile/' . $avatarFile . '?v=' . filemtime(__DIR__ . '/../pictures/profile/' . $avatarFile);
    } else {
        $avatarPath = 'https://stitchshe.directoryup.com/pictures/profile/' . $avatarFile;
    }
    $avatarFallbackUrl = 'https://stitchshe.directoryup.com/pictures/profile/' . $avatarFile;
} elseif (!empty($logoFile)) {
    // Profile photo is empty -> view member's logo photo as profile photo
    if (file_exists(__DIR__ . '/../logos/profile/' . $logoFile)) {
        $avatarPath = '../logos/profile/' . $logoFile . '?v=' . filemtime(__DIR__ . '/../logos/profile/' . $logoFile);
    } else {
        $avatarPath = 'https://stitchshe.directoryup.com/logos/profile/' . $logoFile;
    }
    $avatarFallbackUrl = 'https://stitchshe.directoryup.com/logos/profile/' . $logoFile;
} else {
    // Both profile photo and logo are empty
    $avatarPath = $defaultAvatarPlaceholder;
    $avatarFallbackUrl = $defaultAvatarPlaceholder;
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$currentHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$publicListingUrl = !empty($userFilename)
    ? (bd_get_site_base_path() . '/' . ltrim($userFilename, '/'))
    : (bd_get_site_base_path() . '/profile_view.php?user_id=' . $userId);
$qrPath = '../images/qr_listing.png';
if (!file_exists(__DIR__ . '/' . $qrPath) || !empty($userFilename)) {
    $qrPath = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' . urlencode($scheme . '://' . $currentHost . $publicListingUrl);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Dashboard - <?= htmlspecialchars($userName) ?> | StitchShe</title>
    <link rel="icon" type="image/webp" href="https://stitchshe.directoryup.com/images/noun-de6eae-photo-9886-small.webp">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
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
            background: #f4f6fa;
            color: #333333;
            min-height: 100vh;
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
            overflow-x: clip;
            margin: 0 !important;
            padding: 0 !important;
            position: relative;
            -webkit-font-smoothing: antialiased;
        }

        /* Top Header */
        .header-top {
            background: #ffffff;
            border-bottom: 1px solid #e9ecef;
            padding: 12px 35px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .header-logo img {
            height: 42px;
            object-fit: contain;
            display: block;
        }
        .header-user-area {
            position: relative;
        }
        .header-user-pill {
            background: #f8f9fa;
            border: 1px solid #e2e8f0;
            border-radius: 24px;
            padding: 4px 14px 4px 6px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
            font-family: inherit;
            outline: none;
        }
        .header-user-pill:hover,
        .header-user-pill.active {
            background: #edf2f7;
            border-color: #cbd5e1;
        }
        .header-user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #dee2e6;
        }
        .header-user-name {
            font-size: 13px;
            font-weight: 600;
            color: #495057;
        }
        .header-user-caret {
            font-size: 11px;
            color: #6c757d;
            transition: transform 0.2s ease;
        }
        .header-user-pill.active .header-user-caret {
            transform: rotate(180deg);
        }

        /* User Profile Dropdown Popover */
        .header-dropdown-menu {
            position: absolute;
            top: calc(100% + 12px);
            right: 0;
            width: 220px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.12);
            padding: 16px 14px 10px 14px;
            z-index: 1000;
            display: none;
            animation: bdDropdownFade 0.18s ease-out;
        }
        .header-dropdown-menu.active {
            display: block;
        }
        @keyframes bdDropdownFade {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .header-dropdown-menu::before {
            content: '';
            position: absolute;
            top: -7px;
            right: 38px;
            width: 12px;
            height: 12px;
            background: #ffffff;
            border-top: 1px solid #e2e8f0;
            border-left: 1px solid #e2e8f0;
            transform: rotate(45deg);
        }
        .dropdown-avatar-wrap {
            width: 86px;
            height: 86px;
            margin: 2px auto 10px auto;
            border-radius: 50%;
            overflow: hidden;
            border: 2px solid #f1f3f5;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            background: #e9ecef;
        }
        .dropdown-avatar-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .dropdown-name-wrap {
            text-align: center;
            margin-bottom: 12px;
        }
        .dropdown-name-badge {
            background: #fbeaf0;
            color: #842029;
            font-size: 12px;
            font-weight: 600;
            padding: 3px 14px;
            border-radius: 12px;
            display: inline-block;
            line-height: 1.4;
        }
        .dropdown-info-block {
            text-align: left;
            margin-bottom: 12px;
            padding: 0 4px;
        }
        .dropdown-info-row {
            font-size: 11.5px;
            line-height: 1.5;
            color: #555555;
            margin-bottom: 2px;
        }
        .dropdown-info-row .info-label {
            color: #666666;
            font-weight: 500;
        }
        .dropdown-info-row .info-val {
            color: #222222;
            font-weight: 700;
        }
        .dropdown-actions-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
            margin-bottom: 10px;
        }
        .dropdown-btn-action {
            background: #192a56;
            color: #ffffff !important;
            font-size: 11.5px;
            font-weight: 600;
            padding: 7px 4px;
            border-radius: 4px;
            text-align: center;
            text-decoration: none;
            display: block;
            transition: background 0.15s ease;
            white-space: nowrap;
        }
        .dropdown-btn-action:hover {
            background: #121e3f;
        }
        .dropdown-logout-wrap {
            text-align: right;
            padding: 2px 4px 2px 0;
        }
        .dropdown-logout-link {
            color: #6c757d;
            font-size: 11.5px;
            font-weight: 500;
            text-decoration: none;
            transition: color 0.15s ease;
        }
        .dropdown-logout-link:hover {
            color: #c0392b;
            text-decoration: underline;
        }
        .header-user-name {
            font-size: 13px;
            font-weight: 600;
            color: #495057;
        }
        .header-user-caret {
            font-size: 11px;
            color: #6c757d;
        }

        /* Dark Navy Main Navigation */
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

        /* Dashboard Container Layout */
        .dashboard-wrapper {
            max-width: 1280px;
            margin: 28px auto 60px auto;
            padding: 0 25px;
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 25px;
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
        .menu-row:hover .menu-badge {
            background: rgba(255, 255, 255, 0.25);
            color: #ffffff;
        }
        .menu-row.active {
            background: #192a56;
            color: #ffffff;
            font-weight: 600;
        }
        .menu-row.active .menu-row-left i,
        .menu-row.active .menu-caret {
            color: #ffffff;
        }
        .menu-row.active .menu-badge {
            background: rgba(255, 255, 255, 0.25);
            color: #ffffff;
        }
        .menu-row-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .menu-row-left i {
            width: 18px;
            font-size: 15px;
            color: #495057;
            text-align: center;
            transition: color 0.15s ease;
        }
        .menu-badge {
            background: #e9ecef;
            color: #495057;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 9px;
            border-radius: 12px;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .menu-caret {
            font-size: 11px;
            color: #6c757d;
            transition: transform 0.2s ease, color 0.15s ease;
            cursor: pointer;
            display: inline-block;
        }
        .menu-row.collapsed .menu-caret {
            transform: rotate(-90deg);
        }
        .menu-sub-container {
            display: block;
        }
        .menu-sub-container.collapsed {
            display: none;
        }
        .menu-sub-row {
            padding: 9px 18px 9px 36px;
            border-bottom: 1px solid #f8f9fa;
            font-size: 13px;
            color: #495057;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-decoration: none;
            background: #ffffff;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .menu-sub-row:hover {
            background: #f1f5f9 !important;
            color: #192a56 !important;
        }
        .menu-sub-row.active {
            background: #f1f5f9;
            color: #192a56;
            font-weight: 600;
        }
        .menu-sub-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .menu-sub-left i {
            width: 16px;
            font-size: 13px;
            color: #6c757d;
            text-align: center;
            transition: color 0.15s ease;
        }
        .menu-sub-row:hover .menu-sub-left i,
        .menu-sub-row.active .menu-sub-left i {
            color: #192a56;
        }
        .menu-sub-left i {
            width: 16px;
            font-size: 13px;
            color: #6c757d;
            text-align: center;
        }

        /* Right Column Layout */
        .right-column {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* Top 5 Action Buttons */
        .top-action-bar {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
        }
        @media (max-width: 768px) {
            .top-action-bar {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        .btn-action-navy {
            background: #192a56;
            color: #ffffff !important;
            font-size: 13px;
            font-weight: 600;
            padding: 10px 12px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            text-decoration: none;
            transition: background 0.15s ease;
            white-space: nowrap;
        }
        .btn-action-navy:hover {
            background: #121e3f;
        }
        .btn-action-gold {
            background: #e1a329;
            color: #ffffff !important;
            font-size: 13px;
            font-weight: 600;
            padding: 10px 12px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            text-decoration: none;
            transition: background 0.15s ease;
            white-space: nowrap;
        }
        .btn-action-gold:hover {
            background: #c99022;
        }

        /* Dashboard Title & Red Notice */
        .dashboard-header-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 5px;
        }
        .dashboard-header-title i {
            color: #c0392b;
            font-size: 26px;
        }
        .dashboard-header-title h1 {
            color: #c0392b;
            font-size: 28px;
            font-weight: 700;
        }
        .upgrade-notice-text {
            color: #c0392b;
            font-size: 14px;
            font-weight: 600;
            text-align: center;
            margin: 6px 0 2px 0;
        }

        /* Completion Progress Card */
        .completion-card {
            background: #ffffff;
            border-radius: 8px;
            border: 1px solid #e9ecef;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
            padding: 20px 24px;
        }
        .completion-title {
            font-size: 15.5px;
            font-weight: 600;
            color: #333333;
            margin-bottom: 12px;
        }
        .progress-track {
            background: #f1f3f5;
            height: 18px;
            border-radius: 4px;
            overflow: hidden;
            width: 100%;
        }
        .progress-fill {
            background: #e1a329;
            height: 100%;
            width: 80%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
        }

        /* Card with Gray Header */
        .section-panel {
            background: #ffffff;
            border-radius: 8px;
            border: 1px solid #ced4da;
            overflow: hidden;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.03);
        }
        .section-panel-header {
            background: #e9ecef;
            border-bottom: 1px solid #ced4da;
            padding: 12px 18px;
            font-size: 15px;
            font-weight: 700;
            color: #333333;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .section-panel-body {
            padding: 20px;
            background: #ffffff;
        }

        /* Publish Content Grid */
        .publish-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }
        @media (max-width: 768px) {
            .publish-grid {
                grid-template-columns: 1fr;
            }
        }
        .publish-btn {
            background: #e9ecef;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 12px 16px;
            font-size: 13.5px;
            font-weight: 600;
            color: #333333 !important;
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .publish-btn:hover {
            background: #dfe3e6;
            border-color: #ced4da;
        }
        .publish-btn i {
            font-size: 14px;
            color: #495057;
        }

        /* 3-Column Middle Section */
        .three-panel-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }
        @media (max-width: 880px) {
            .three-panel-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Manage Listing Button Stack */
        .stack-buttons {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .btn-stack-navy {
            background: #192a56;
            color: #ffffff !important;
            border-radius: 5px;
            padding: 10px;
            font-size: 13px;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            display: block;
            transition: background 0.15s ease;
        }
        .btn-stack-navy:hover {
            background: #121e3f;
        }
        .btn-stack-gold {
            background: #e1a329;
            color: #ffffff !important;
            border-radius: 5px;
            padding: 10px;
            font-size: 13px;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            display: block;
            transition: background 0.15s ease;
        }
        .btn-stack-gold:hover {
            background: #c99022;
        }

        /* Account Details Card */
        .plan-title-red {
            color: #c0392b;
            font-weight: 700;
            font-size: 15px;
            text-align: center;
            margin-bottom: 12px;
        }
        .divider-line {
            border: none;
            border-top: 1px solid #f1f3f5;
            margin: 10px 0 14px 0;
        }
        .account-list {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 11px;
            font-size: 13.5px;
            color: #333333;
        }
        .account-list li {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .account-list li a {
            color: #192a56;
            text-decoration: none;
            transition: color 0.15s;
        }
        .account-list li a:hover {
            text-decoration: underline;
        }
        .play-icon {
            color: #192a56;
            font-size: 13px;
        }
        .text-red-bold {
            color: #c0392b;
            font-weight: 700;
        }

        /* Free QR Code Card */
        .qr-card-title {
            color: #c0392b;
            font-size: 15px;
            font-weight: 600;
            text-align: center;
            margin-bottom: 14px;
        }
        .qr-code-img {
            width: 140px;
            height: 140px;
            display: block;
            margin: 0 auto;
            border: 1px solid #eeeeee;
            padding: 4px;
            background: #ffffff;
            border-radius: 4px;
        }
        .qr-card-subtext {
            color: #c0392b;
            font-size: 12px;
            line-height: 1.4;
            text-align: center;
            margin-top: 14px;
            padding: 0 4px;
        }

        /* Recent Transactions Module */
        .recent-transactions-panel {
            background: #ffffff;
            border-radius: 8px;
            border: 1px solid #ced4da;
            overflow: hidden;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.03);
        }
        .btn-view-all-transactions {
            display: block;
            width: 100%;
            background-color: #c0392b;
            color: #ffffff !important;
            text-align: center;
            font-size: 13.5px;
            font-weight: 600;
            padding: 9px 16px;
            border-radius: 5px;
            text-decoration: none;
            margin-top: 14px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
            transition: background-color 0.15s ease, transform 0.1s ease;
        }
        .btn-view-all-transactions:hover {
            background-color: #a93226;
            color: #ffffff !important;
            text-decoration: none;
        }

        /* Attract More Clients Card */
        .attract-clients-card {
            background: #ffffff;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
            padding: 35px 25px;
            text-align: center;
            margin-top: 5px;
        }
        .attract-h1 {
            font-size: 28px;
            font-weight: 700;
            color: #222222;
            margin-bottom: 4px;
        }
        .attract-h2 {
            font-size: 24px;
            font-weight: 600;
            color: #333333;
            margin-bottom: 6px;
        }
        .attract-muted {
            font-size: 14.5px;
            color: #666666;
            margin-bottom: 25px;
        }
        .star-circle-badge {
            width: 140px;
            height: 140px;
            border-radius: 50%;
            border: 6px solid #e1a329;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 22px auto;
        }
        .attract-copy-label {
            font-size: 14px;
            color: #444444;
            font-weight: 500;
            margin-bottom: 12px;
        }
        .embed-code-box {
            width: 100%;
            max-width: 740px;
            height: 75px;
            background: #f8f9fa;
            border: 1px solid #ced4da;
            border-radius: 4px;
            padding: 10px 14px;
            font-family: monospace;
            font-size: 12px;
            color: #333333;
            resize: none;
            margin: 0 auto;
            display: block;
            outline: none;
            box-sizing: border-box;
        }
        .embed-code-box:focus {
            border-color: #192a56;
            background: #ffffff;
        }

        /* Footer Newsletter Banner */
        .footer-newsletter-wrap {
            max-width: 600px;
            margin: 40px auto 25px auto;
            padding: 0 15px;
        }
        .footer-newsletter-bar {
            background: #192a56;
            border-radius: 8px;
            padding: 15px 30px;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 25px;
            box-shadow: 0 2px 6px rgba(25, 42, 86, 0.2);
        }
        .fn-title {
            font-size: 15px;
            font-weight: 600;
        }
        .fn-divider {
            color: rgba(255, 255, 255, 0.35);
        }
        .fn-link {
            color: #ffffff !important;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: opacity 0.15s ease;
        }
        .fn-link:hover {
            opacity: 0.9;
        }

        /* Floating Chat Widget */
        .floating-chat-container {
            position: fixed;
            bottom: 22px;
            right: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 9999;
        }
        .chat-text-pill {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 25px;
            padding: 9px 16px;
            font-size: 13.5px;
            font-weight: 600;
            color: #333333;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            cursor: pointer;
            transition: transform 0.15s ease;
        }
        .chat-text-pill:hover {
            transform: translateY(-2px);
        }
        .chat-icon-circle {
            width: 48px;
            height: 48px;
            background: #3c3be6;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 20px;
            position: relative;
            box-shadow: 0 4px 15px rgba(60, 59, 230, 0.35);
            cursor: pointer;
            transition: transform 0.15s ease;
        }
        .chat-icon-circle:hover {
            transform: scale(1.05);
        }
        .chat-badge-bubble {
            position: absolute;
            top: -3px;
            right: -3px;
            background: #e11d48;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            width: 19px;
            height: 19px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #ffffff;
        }

        /* ==========================================================================
           COMPREHENSIVE MOBILE RESPONSIVE ENGINE (Pixel 9, iPhone, Android, Tablets)
           ========================================================================== */
        @media (max-width: 992px) {
            html, body {
                width: 100% !important;
                max-width: 100vw !important;
                overflow-x: hidden !important;
                overflow-x: clip !important;
                position: relative !important;
                touch-action: pan-y !important;
            }
            .dashboard-wrapper {
                display: flex !important;
                flex-direction: column !important;
                grid-template-columns: 1fr !important;
                padding: 0 16px !important;
                margin: 16px auto 40px !important;
                gap: 20px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
                overflow-x: hidden !important;
            }
            .left-column,
            .right-column {
                width: 100% !important;
                max-width: 100% !important;
                min-width: 0 !important;
                box-sizing: border-box !important;
            }
            .header-top {
                padding: 10px 16px !important;
            }
            .main-navbar {
                width: 100% !important;
                max-width: 100% !important;
                overflow: hidden !important;
            }
            .main-nav-inner {
                display: flex !important;
                flex-wrap: nowrap !important;
                overflow-x: auto !important;
                overflow-y: hidden !important;
                -webkit-overflow-scrolling: touch !important;
                scrollbar-width: none !important;
                padding: 0 8px !important;
                justify-content: flex-start !important;
            }
            .main-nav-inner::-webkit-scrollbar {
                display: none !important;
            }
            .nav-link-item {
                flex-shrink: 0 !important;
                padding: 11px 16px !important;
                font-size: 13px !important;
            }
        }

        @media (max-width: 768px) {
            html, body {
                touch-action: pan-y !important;
                overflow-x: hidden !important;
                overflow-x: clip !important;
            }
            .dashboard-wrapper {
                display: flex !important;
                flex-direction: column !important;
                padding: 0 12px !important;
                margin: 12px auto 35px !important;
                gap: 16px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .left-column,
            .right-column {
                width: 100% !important;
                max-width: 100% !important;
                min-width: 0 !important;
                box-sizing: border-box !important;
            }
            .header-top {
                padding: 10px 12px !important;
            }
            .header-logo img {
                height: 34px !important;
                max-width: 140px !important;
            }
            .header-user-pill {
                padding: 3px 10px 3px 4px !important;
                gap: 6px !important;
            }
            .header-user-avatar {
                width: 28px !important;
                height: 28px !important;
            }
            .header-user-name {
                font-size: 12px !important;
                max-width: 100px !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
                white-space: nowrap !important;
            }
            .header-dropdown-menu {
                right: 4px !important;
                width: 220px !important;
                max-width: calc(100vw - 16px) !important;
            }

            /* Profile Card (Left) */
            .profile-card {
                padding: 18px 14px !important;
                margin-bottom: 16px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .profile-avatar-wrap {
                width: 120px !important;
                height: 120px !important;
                margin-bottom: 12px !important;
            }
            .profile-name {
                font-size: 18px !important;
                margin-bottom: 10px !important;
            }

            /* Top 5 Action Buttons */
            .top-action-bar {
                display: grid !important;
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 8px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .top-action-bar > :last-child:nth-child(odd) {
                grid-column: span 2 !important;
            }
            .btn-action-navy,
            .btn-action-gold {
                padding: 10px 8px !important;
                font-size: 12px !important;
                white-space: normal !important;
                word-break: break-word !important;
                text-align: center !important;
                line-height: 1.25 !important;
                min-height: 42px !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                gap: 6px !important;
                box-sizing: border-box !important;
            }

            /* Title & red notice */
            .dashboard-header-title {
                display: flex !important;
                flex-wrap: wrap !important;
                align-items: center !important;
                gap: 8px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .dashboard-header-title i {
                font-size: 20px !important;
            }
            .dashboard-header-title h1 {
                font-size: 18px !important;
                line-height: 1.3 !important;
                word-break: break-word !important;
            }
            .upgrade-notice-text {
                font-size: 12px !important;
                line-height: 1.45 !important;
                word-break: break-word !important;
            }

            /* Cards */
            .completion-card,
            .section-panel {
                border-radius: 6px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .section-panel-header {
                padding: 10px 14px !important;
                font-size: 13.5px !important;
            }
            .section-panel-body {
                padding: 12px !important;
                font-size: 12.5px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }

            /* Publish Grid & Three Panel Grid */
            .publish-grid {
                display: grid !important;
                grid-template-columns: 1fr !important;
                gap: 8px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .publish-btn {
                padding: 10px 12px !important;
                font-size: 12.5px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .three-panel-grid {
                display: grid !important;
                grid-template-columns: 1fr !important;
                gap: 14px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .attract-clients-card {
                display: flex !important;
                flex-direction: column !important;
                padding: 14px 12px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }

            /* Floating Chat */
            .floating-chat-container {
                bottom: 15px !important;
                right: 15px !important;
            }
            .chat-icon-circle {
                width: 48px !important;
                height: 48px !important;
                font-size: 22px !important;
            }
        }

        @media (max-width: 480px) {
            .dashboard-wrapper {
                padding: 0 10px !important;
            }
            .top-action-bar {
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 6px !important;
            }
            .top-action-bar > :last-child:nth-child(odd) {
                grid-column: span 2 !important;
            }
            .btn-action-navy,
            .btn-action-gold {
                font-size: 11px !important;
                padding: 8px 4px !important;
            }
            .profile-avatar-wrap {
                width: 100px !important;
                height: 100px !important;
            }
            .header-user-name {
                max-width: 80px !important;
            }
            .dashboard-header-title h1 {
                font-size: 16px !important;
            }
            .section-panel-header {
                font-size: 12.5px !important;
            }
        }
        }
    </style>
</head>
<body>

    <!-- Top Bar with Logo and User Pill -->
    <header class="header-top">
        <div class="header-logo">
            <a href="../home.php">
                <img src="<?= htmlspecialchars($logoPath) ?>" alt="StitchShe">
            </a>
        </div>
        <div class="header-user-area" id="header_user_area">
            <button type="button" class="header-user-pill" id="header_user_dropdown_btn" aria-expanded="false" aria-haspopup="true">
                <img src="<?= htmlspecialchars($avatarPath) ?>" alt="<?= htmlspecialchars($userName) ?>" class="header-user-avatar" onerror="if(this.src.indexOf('stitchshe.directoryup.com')===-1 && '<?= htmlspecialchars($avatarFallbackUrl) ?>'){this.src='<?= htmlspecialchars($avatarFallbackUrl) ?>';}">
                <span class="header-user-name">Welcome, <?= htmlspecialchars($firstName) ?></span>
                <i class="fa fa-caret-down header-user-caret"></i>
            </button>

            <!-- User Profile Dropdown Menu Popover -->
            <div class="header-dropdown-menu" id="header_dropdown_menu">
                <div class="dropdown-avatar-wrap">
                    <img src="<?= htmlspecialchars($avatarPath) ?>" alt="<?= htmlspecialchars($userName) ?>" class="dropdown-avatar-img" onerror="if(this.src.indexOf('stitchshe.directoryup.com')===-1 && '<?= htmlspecialchars($avatarFallbackUrl) ?>'){this.src='<?= htmlspecialchars($avatarFallbackUrl) ?>';}">
                </div>
                
                <div class="dropdown-name-wrap">
                    <span class="dropdown-name-badge"><?= htmlspecialchars($userName) ?></span>
                </div>

                <div class="dropdown-info-block">
                    <div class="dropdown-info-row">
                        <span class="info-label">Status:</span>
                        <span class="info-val">Active</span>
                    </div>
                    <div class="dropdown-info-row">
                        <span class="info-label">Plan:</span>
                        <span class="info-val"><?= htmlspecialchars($planName) ?></span>
                    </div>
                </div>

                <div class="dropdown-actions-row">
                    <a href="<?= htmlspecialchars($publicListingUrl) ?>" class="dropdown-btn-action">View Listing</a>
                    <a href="../account/home" class="dropdown-btn-action">Dashboard</a>
                </div>

                <div class="dropdown-logout-wrap">
                    <a href="../login.php?logout=1" class="dropdown-logout-link">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Navigation Bar -->
    <?php if (empty($planCtx['hide_main_menu'])): ?>
    <nav class="main-navbar">
        <div class="main-nav-inner">
            <a href="../home.php" class="nav-link-item">Home</a>
            <a href="../categories.php" class="nav-link-item">Categories</a>
            <a href="../search_results.php" class="nav-link-item">Search Directory</a>
            <a href="../home.php#blog" class="nav-link-item">Website Blog</a>
            <a href="../home.php#about" class="nav-link-item">About Us</a>
            <a href="../home.php#galleries" class="nav-link-item">Media Galleries</a>
            <a href="../home.php#articles" class="nav-link-item">Articles</a>
            <a href="../home.php#jobs" class="nav-link-item">Job</a>
        </div>
    </nav>
    <?php endif; ?>

    <!-- Main Dashboard Container -->
    <main class="dashboard-wrapper">

        <!-- LEFT SIDEBAR -->
        <?php include __DIR__ . '/member_sidebar.php'; ?>

        <!-- RIGHT MAIN CONTENT -->
        <section class="right-column">

            <?php
            $flashNotice = $_SESSION['account_flash_notice'] ?? '';
            unset($_SESSION['account_flash_notice']);
            if (!empty($flashNotice)):
            ?>
            <div class="alert alert-warning account-access-alert" style="margin-bottom:18px; background:#fff7ed; border:1px solid #fdba74; color:#9a3412; padding:14px 18px; border-radius:8px; font-weight:600; display:flex; align-items:center; gap:10px;">
                <i class="fa fa-exclamation-triangle"></i> <span><?= htmlspecialchars($flashNotice) ?></span>
            </div>
            <?php endif; ?>

            <?php if ($dashboardHeaderHtml !== ''): ?>
            <div class="section-panel" style="padding:14px 18px; background:#fffbeb; border-color:#fde68a; color:#92400e;">
                <?= $dashboardHeaderHtml ?>
            </div>
            <?php endif; ?>

            <!-- Top Action Buttons Bar -->
            <?php if ($showSteps): ?>
            <div class="top-action-bar">
                <a href="../account/contact" class="btn-action-navy"><i class="fa fa-pencil"></i> Contact Details</a>
                <?php if ($allowAnyPhotoUpload): ?>
                <a href="../account/profile" class="btn-action-navy"><i class="fa fa-check-circle-o"></i> Profile Photo</a>
                <?php endif; ?>
                <?php if ($allowListingDetails): ?>
                <a href="../account/resume" class="btn-action-navy"><i class="fa fa-check-circle-o"></i> Listing Details</a>
                <?php endif; ?>
                <?php if ($allowAboutTab): ?>
                <a href="../account/about" class="btn-action-navy"><i class="fa fa-check-circle-o"></i> About Me</a>
                <?php endif; ?>
                <a href="../account/locations" class="btn-action-gold"><i class="fa fa-exclamation-circle"></i> Service Areas</a>
            </div>
            <?php endif; ?>

            <?php if (!empty($_GET['upgraded']) || !empty($_SESSION['upgrade_success'])): 
                $upSuccessMsg = $_SESSION['upgrade_success'] ?? 'Your membership plan has been successfully updated!';
                unset($_SESSION['upgrade_success']);
            ?>
            <div class="alert alert-success" style="background:#d4edda; border:1px solid #c3e6cb; color:#155724; padding:14px 18px; border-radius:6px; margin-bottom:20px; font-size:14px; display:flex; align-items:center; gap:10px;">
                <i class="fa fa-check-circle" style="font-size:20px; color:#28a745; flex-shrink:0;"></i>
                <div>
                    <strong>Membership Upgraded Successfully!</strong>
                    <div><?= htmlspecialchars($upSuccessMsg) ?></div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Page Title Header -->
            <div class="dashboard-header-title">
                <i class="fa fa-home"></i>
                <h1>My Dashboard</h1>
            </div>

            <!-- Dynamic Upgrade Options Notice from Synchronized Plan (upgradable_membership) -->
            <?php if (!empty($upgradePlans)): ?>
            <div class="upgrade-notice-text" style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
                <span>Available Plan Upgrades:</span>
                <?php foreach ($upgradePlans as $upId => $upPlan): ?>
                    <a href="<?= htmlspecialchars(bd_get_site_base_path()) ?>/checkout/<?= (int)$upId ?>" class="btn-action-gold" style="display:inline-flex; align-items:center; gap:6px; padding:6px 14px; border-radius:5px; text-decoration:none; font-size:12.5px;">
                        Upgrade to <?= htmlspecialchars(trim((string)($upPlan['subscription_name'] ?? ('Plan #' . $upId)))) ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Listing Completion Progress Card -->
            <?php if ($showProgressBar): ?>
            <div class="completion-card">
                <div class="completion-title">Your listing is <?= (int)$completionPct ?>% Complete</div>
                <div class="progress-track">
                    <div class="progress-fill" style="width: <?= (int)$completionPct ?>%;"><?= (int)$completionPct ?>%</div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Publish Content Section Panel -->
            <?php if ($showAddContent): ?>
            <?php
            $publishLinks = [
                15 => ['url' => '../account/posts/add.php?data_id=15', 'icon' => 'fa-pencil', 'label' => 'Community Article'],
                6  => ['url' => '../account/posts/newgroup.php?data_id=6', 'icon' => 'fa-thumb-tack', 'label' => 'Classified'],
                7  => ['url' => '../account/posts/add.php?data_id=7', 'icon' => 'fa-tag', 'label' => 'Coupon'],
                8  => ['url' => '../account/events/add.php', 'icon' => 'fa-calendar', 'label' => 'Event'],
                9  => ['url' => '../account/posts/add.php?data_id=9', 'icon' => 'fa-briefcase', 'label' => 'Job Listing'],
                10 => ['url' => '../account/posts/newgroup.php?data_id=10', 'icon' => 'fa-picture-o', 'label' => 'Photo Album'],
                11 => ['url' => '../account/posts/newgroup.php?data_id=11', 'icon' => 'fa-shopping-bag', 'label' => 'Product'],
                12 => ['url' => '../account/properties/newgroup.php', 'icon' => 'fa-home', 'label' => 'Property'],
                13 => ['url' => '../account/posts/add.php?data_id=13', 'icon' => 'fa-video-camera', 'label' => 'Video'],
                14 => ['url' => '../account/posts/add.php?data_id=14', 'icon' => 'fa-rss', 'label' => 'Website Blog Article'],
                71 => ['url' => '../account/posts/add.php?data_id=71', 'icon' => 'fa-comments-o', 'label' => 'Discussion'],
                72 => ['url' => '../account/posts/add.php?data_id=72', 'icon' => 'fa-users', 'label' => 'Sub Account'],
                73 => ['url' => '../account/posts/newgroup.php?data_id=73', 'icon' => 'fa-download', 'label' => 'Digital Product'],
                5  => ['url' => '../account/posts/add.php?data_id=5', 'icon' => 'fa-music', 'label' => 'SoundCloud Audio'],
            ];
            ?>
            <div class="section-panel">
                <div class="section-panel-header">
                    <i class="fa fa-pencil-square-o"></i> Publish Content
                </div>
                <div class="section-panel-body">
                    <div class="publish-grid">
                        <?php
                        $renderedPublishCount = 0;
                        foreach ($publishLinks as $pDid => $pItem):
                            if (!$canPublishDataId((int)$pDid)) continue;
                            if ($pDid === 72 && $planFlag('hide_parent_accounts', false)) continue;
                            $renderedPublishCount++;
                        ?>
                        <a href="<?= htmlspecialchars($pItem['url']) ?>" class="publish-btn"><i class="fa <?= htmlspecialchars($pItem['icon']) ?>"></i> <?= htmlspecialchars($pItem['label']) ?></a>
                        <?php endforeach; ?>
                        <?php if ($renderedPublishCount === 0): ?>
                        <div style="grid-column:1/-1; color:#64748b; font-size:13px;">No content publishing types enabled for <?= htmlspecialchars($planName) ?>.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Three Panel Grid: Manage Listing, Account Details, Free QR Code -->
            <div class="three-panel-grid">

                <!-- 1. Manage Listing -->
                <?php if ($showManageListing): ?>
                <div class="section-panel">
                    <div class="section-panel-header">
                        <i class="fa fa-id-card-o"></i> Manage Listing
                    </div>
                    <div class="section-panel-body stack-buttons">
                        <a href="../account/contact" class="btn-stack-navy">Basic Information</a>
                        <?php if ($allowAnyPhotoUpload): ?>
                        <a href="../account/profile" class="btn-stack-navy">Profile Photo</a>
                        <?php endif; ?>
                        <?php if ($allowListingDetails): ?>
                        <a href="../account/resume" class="btn-stack-navy">Additional Details</a>
                        <?php endif; ?>
                        <?php if ($allowAboutTab): ?>
                        <a href="../account/about" class="btn-stack-navy">About Me</a>
                        <?php endif; ?>
                        <a href="../account/locations" class="btn-stack-gold">Service Areas</a>
                    </div>
                </div>
                <?php endif; ?>

                <!-- 2. Account Details -->
                <?php if ($showAccountDetails): ?>
                <div class="section-panel">
                    <div class="section-panel-header">
                        <i class="fa fa-cog"></i> Account Details
                    </div>
                    <div class="section-panel-body">
                        <div class="plan-title-red"><?= htmlspecialchars($planName) ?></div>
                        <hr class="divider-line">
                        <ul class="account-list">
                            <li><i class="fa fa-play-circle play-icon"></i> Status: <strong class="text-red-bold"><?= $isActive ? 'Active' : 'Pending' ?></strong></li>
                            <li><i class="fa fa-play-circle play-icon"></i> Join Date: <strong class="text-red-bold"><?= htmlspecialchars($formattedJoinDate) ?></strong></li>
                            <?php if ($verifyFeature): ?>
                            <li><i class="fa fa-play-circle play-icon"></i> <a href="../account/home">Your Listing is <?= $isVerified ? 'Verified' : 'Unverified' ?></a></li>
                            <?php endif; ?>
                            <?php if ($enableCredits): ?>
                            <li><i class="fa fa-play-circle play-icon"></i> Credits: <strong class="text-red-bold"><?= htmlspecialchars((string)($userData['credit_balance'] ?? $plan['enable_credits_signup'] ?? '0')) ?></strong></li>
                            <?php endif; ?>
                            <?php if (!$hideBillingLinks): ?>
                            <li><i class="fa fa-play-circle play-icon"></i> <a href="../checkout/<?= (int)($planCtx['subscription_id'] ?? 0) ?>">Billing &amp; Plan Details</a></li>
                            <?php endif; ?>
                            <li><i class="fa fa-play-circle play-icon"></i> <a href="../account/contact">Account Settings</a></li>
                            <li><i class="fa fa-play-circle play-icon"></i> <a href="../login.php?logout=1">Logout</a></li>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>

                <!-- 3. Column 3: Free QR Code Image & Recent Transactions -->
                <?php if ($showQrCode || $showRecentTransactions): ?>
                <div class="panel-column-stack" style="display: flex; flex-direction: column; gap: 20px;">
                    <!-- Free QR Code Image -->
                    <?php if ($showQrCode): ?>
                    <div class="section-panel">
                        <div class="section-panel-header">
                            <i class="fa fa-bullhorn"></i> Free QR Code Image
                        </div>
                        <div class="section-panel-body">
                            <div class="qr-card-title">Links To Your listing</div>
                            <img src="<?= htmlspecialchars($qrPath) ?>" alt="Member QR Code" class="qr-code-img">
                            <div class="qr-card-subtext">Use the QR code image to attract people directly to your listing</div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Recent Transactions Module -->
                    <?php if ($showRecentTransactions): ?>
                    <div class="section-panel recent-transactions-panel">
                        <div class="section-panel-header">
                            <i class="fa fa-shopping-cart" style="margin-right: 8px;"></i> Recent Transactions
                        </div>
                        <div class="section-panel-body" style="padding: 16px 18px;">
                            <?php if (!empty($recentTransactions)): ?>
                                <div class="recent-transactions-list">
                                    <?php foreach ($recentTransactions as $tx): ?>
                                    <div class="transaction-item" style="display: flex; justify-content: space-between; align-items: flex-start; padding: 10px 0; border-bottom: 1px solid #f1f3f5;">
                                        <div class="transaction-details" style="min-width: 0; flex: 1; padding-right: 12px;">
                                            <div class="transaction-title" title="<?= htmlspecialchars($tx['full_title'] ?: $tx['title']) ?>" style="font-size: 13.5px; font-weight: 600; color: #212529; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                                <?= htmlspecialchars($tx['title']) ?>
                                            </div>
                                            <div class="transaction-date" style="font-size: 12px; color: #6c757d; margin-top: 3px;">
                                                <?= htmlspecialchars($tx['date_format']) ?>
                                            </div>
                                        </div>
                                        <div class="transaction-amount" style="font-size: 13.5px; font-weight: 700; color: #212529; white-space: nowrap; text-align: right;">
                                            <?= htmlspecialchars($currencySymbol . number_format((float)$tx['amount'], 2, '.', '')) ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="no-transactions-alert" style="color: #6c757d; font-size: 13px; text-align: center; padding: 14px 0;">
                                    <i class="fa fa-info-circle" style="margin-right: 4px;"></i> No recent transactions found.
                                </div>
                            <?php endif; ?>

                            <a href="<?= htmlspecialchars(bd_get_site_base_path()) ?>/account/billing.php" class="btn-view-all-transactions">
                                View All
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

            </div>

            <!-- Attract More Clients / Add This To Your Website Card -->
            <?php if ($showMemberBadge): ?>
            <?php
            $badgeImgSrc = $dashboardBadgeRaw !== ''
                ? (preg_match('#^https?://#i', $dashboardBadgeRaw) ? $dashboardBadgeRaw : ('../' . ltrim($dashboardBadgeRaw, '/')))
                : '';
            $embedOrigin = $scheme . '://' . $currentHost;
            $embedBadgeUrl = $badgeImgSrc !== '' ? (preg_match('#^https?://#i', $badgeImgSrc) ? $badgeImgSrc : ($embedOrigin . bd_get_site_base_path() . '/' . ltrim($dashboardBadgeRaw, '/'))) : ($embedOrigin . bd_get_site_base_path() . '/images/badge-1.png');
            ?>
            <div class="attract-clients-card">
                <h2 class="attract-h1">Attract More Clients</h2>
                <h3 class="attract-h2">Add This To Your Website</h3>
                <div class="attract-muted">Increases Trust & Credibility</div>

                <div class="star-circle-badge">
                    <?php if ($badgeImgSrc !== ''): ?>
                    <img src="<?= htmlspecialchars($badgeImgSrc) ?>" alt="<?= htmlspecialchars($planName) ?> Badge" style="max-height:76px; width:auto;">
                    <?php else: ?>
                    <svg width="68" height="68" viewBox="0 0 24 24" fill="none" stroke="#e1a329" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                    </svg>
                    <?php endif; ?>
                </div>

                <div class="attract-copy-label">Copy and paste the code below into your website's source code</div>

                <textarea readonly class="embed-code-box" onclick="this.select();">&lt;a href="<?= htmlspecialchars($embedOrigin . $publicListingUrl) ?>?from=badge" title="<?= htmlspecialchars($planName) ?> Member" target="_blank"&gt;&lt;img src="<?= htmlspecialchars($embedBadgeUrl) ?>" style="border: none;"/&gt;&lt;/a&gt;</textarea>
            </div>
            <?php endif; ?>

        </section>

    </main>

    <!-- Footer Newsletter Banner -->
    <footer class="footer-newsletter-wrap">
        <div class="footer-newsletter-bar">
            <span class="fn-title">Join Our Newsletter</span>
            <span class="fn-divider">|</span>
            <a href="#" class="fn-link">Click to Subscribe <i class="fa fa-arrow-circle-right"></i></a>
        </div>
    </footer>

    <!-- Floating Chat Widget -->
    <div class="floating-chat-container">
        <div class="chat-text-pill" onclick="alert('Support chat is online! How can we assist you?');">
            Chat with us 👋
        </div>
        <div class="chat-icon-circle" onclick="alert('Support chat is online! How can we assist you?');">
            <i class="fa fa-comment"></i>
            <?php if (!$hideNotifications): ?>
            <span class="chat-badge-bubble">1</span>
            <?php endif; ?>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const dropdownBtn = document.getElementById('header_user_dropdown_btn');
        const dropdownMenu = document.getElementById('header_dropdown_menu');
        if (dropdownBtn && dropdownMenu) {
            dropdownBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const isOpen = dropdownMenu.classList.contains('active');
                if (isOpen) {
                    dropdownMenu.classList.remove('active');
                    dropdownBtn.classList.remove('active');
                    dropdownBtn.setAttribute('aria-expanded', 'false');
                } else {
                    dropdownMenu.classList.add('active');
                    dropdownBtn.classList.add('active');
                    dropdownBtn.setAttribute('aria-expanded', 'true');
                }
            });
            dropdownMenu.addEventListener('click', function(e) { e.stopPropagation(); });
            document.addEventListener('click', function(e) {
                if (!dropdownMenu.contains(e.target) && !dropdownBtn.contains(e.target)) {
                    dropdownMenu.classList.remove('active');
                    dropdownBtn.classList.remove('active');
                    dropdownBtn.setAttribute('aria-expanded', 'false');
                }
            });
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    dropdownMenu.classList.remove('active');
                    dropdownBtn.classList.remove('active');
                    dropdownBtn.setAttribute('aria-expanded', 'false');
                }
            });
        }

        
    });
    </script>
</body>
</html>
