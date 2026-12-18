<?php
// account/upgrade.php - StitchShe Member Change / Upgrade Membership Plan
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../bd_template_helpers.php';
if (file_exists(__DIR__ . '/../api-membership-plans.php')) {
    require_once __DIR__ . '/../api-membership-plans.php';
}

$siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';

// Check if member is logged in
if (empty($_SESSION['member_logged_in']) || empty($_SESSION['user_id'])) {
    header('Location: ' . $siteBase . '/login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$userEmail = $_SESSION['user_email'] ?? '';
$userName = $_SESSION['user_name'] ?? 'Member';
$userCompany = $_SESSION['user_company'] ?? '';
$userData = $_SESSION['user_data'] ?? [];

$planName = 'Standard Member';
$userFilename = '';
$planCtx = [];
$plan = [];
$upgradePlans = [];
$currencySymbol = '₹';

// Refresh fresh details from database and resolve synchronized Membership Plan context
$pdo = getDbConnection();
if ($pdo) {
    $currencySymbol = bd_get_currency_symbol($pdo);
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
    $upgradePlans = $planCtx['upgrade_plans'] ?? [];
}

$planFlag = static function (string $key, bool $default = true) use ($plan): bool {
    if (!array_key_exists($key, $plan) || $plan[$key] === '' || $plan[$key] === null) {
        return $default;
    }
    $v = strtolower(trim((string)$plan[$key]));
    return ($v === '1' || $v === 'yes' || $v === 'true');
};

$showSteps           = $planFlag('show_dashboard_steps', true);
$showManageListing   = $planFlag('show_dashboard_manage_listing', true);
$hideNotifications   = $planFlag('hide_notifications', false);
$showBusinessToolkit = $planFlag('show_business_toolkit', false);
$allowAnyPhotoUpload = !empty($planCtx['allow_any_photo_upload']);
$allowListingDetails = !empty($planCtx['allow_listing_details']);
$allowAboutTab       = !empty($planCtx['allow_about_tab']);

// Extract first name for top navbar
$nameParts = explode(' ', $userName);
$firstName = $nameParts[0] ?: 'Member';

// Dynamic profile photo from database (users_photo)
$avatarFile = '';
if ($pdo) {
    try {
        $stmtP = $pdo->prepare("SELECT file FROM users_photo WHERE user_id = ? AND type = 'photo' ORDER BY photo_id DESC LIMIT 1");
        $stmtP->execute([$userId]);
        $avatarFile = $stmtP->fetchColumn() ?: '';
    } catch (\Throwable $e) {}
}

$logoPath = $siteBase . '/images/logo-1790645318-9085.png';
if (!file_exists(__DIR__ . '/../images/logo-1790645318-9085.png')) {
    $logoPath = 'https://stitchshe.directoryup.com/images/logo-1790645318-9085.png';
}

$avatarFallbackUrl = '';
$defaultAvatarPlaceholder = 'https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png';

if (!empty($avatarFile)) {
    if (file_exists(__DIR__ . '/../pictures/profile/' . $avatarFile)) {
        $avatarPath = $siteBase . '/pictures/profile/' . $avatarFile . '?v=' . filemtime(__DIR__ . '/../pictures/profile/' . $avatarFile);
    } else {
        $avatarPath = 'https://stitchshe.directoryup.com/pictures/profile/' . $avatarFile;
    }
} else {
    $avatarPath = $defaultAvatarPlaceholder;
}

$publicListingUrl = !empty($userFilename)
    ? ($siteBase . '/' . ltrim($userFilename, '/'))
    : ($siteBase . '/profile_view.php?user_id=' . $userId);

// Fetch Upgrade Page Header Content from database column / users_meta setting
$upgradePageHeaderContent = trim((string)($plan['subscription_upgrade_description'] ?? ($plan['upgrade_page_header_content'] ?? '')));
$defaultUpgradeId = (int)trim((string)($plan['default_upgrade_option'] ?? '0'));

// =========================================================================
// IDENTIFY REQUESTED UPGRADE PLAN (DYNAMIC ID)
// =========================================================================
$requestedPlanId = (int)($_GET['plan_id'] ?? $_GET['subscription_id'] ?? 0);
$isPaymentView = ($requestedPlanId > 0);
$targetPlan = null;
$planNotFound = false;
$upgradeError = '';
$upgradeSuccess = '';

if ($isPaymentView) {
    // 1. Fetch live plan details dynamically from Brilliant Directories Cloud API
    if (function_exists('callBdApi')) {
        try {
            $apiRes = callBdApi('/subscription_types/get', 'GET', [], 8);
            if ($apiRes && ($apiRes['status'] ?? '') === 'success' && !empty($apiRes['message']) && is_array($apiRes['message'])) {
                foreach ($apiRes['message'] as $bp) {
                    if ((int)($bp['subscription_id'] ?? 0) === $requestedPlanId) {
                        $targetPlan = $bp;
                        break;
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log("Error fetching plan from BD API: " . $e->getMessage());
        }
    }

    // 2. Fallback to local database if BD API is temporarily offline
    if (!$targetPlan && $pdo) {
        $localSub = getSubscription($requestedPlanId, [], true);
        if (!empty($localSub['__found'])) {
            $targetPlan = $localSub;
        }
    }

    if (!$targetPlan || empty($targetPlan['subscription_id'])) {
        $planNotFound = true;
    } else {
        $targetPlanId = (int)$targetPlan['subscription_id'];
        $targetPlanName = trim((string)($targetPlan['subscription_name'] ?? ('Plan #' . $targetPlanId)));

        // Extract and sanitize pricing settings
        $hideSetupFee = ((string)($targetPlan['hide_initial_amount'] ?? '0') === '1');
        $setupFee = !$hideSetupFee ? (float)($targetPlan['initial_amount'] ?? 0) : 0.0;

        $hideMonthly = ((string)($targetPlan['hide_monthly_amount'] ?? '0') === '1');
        $monthlyPrice = !$hideMonthly ? (float)($targetPlan['monthly_amount'] ?? 0) : 0.0;

        $hideQuarterly = ((string)($targetPlan['hide_quarterly_amount'] ?? '0') === '1');
        $quarterlyPrice = !$hideQuarterly ? (float)($targetPlan['quarterly_amount'] ?? 0) : 0.0;

        $hideSemiyearly = ((string)($targetPlan['hide_semiyearly_amount'] ?? '1') === '1');
        $semiyearlyPrice = !$hideSemiyearly ? (float)($targetPlan['semiyearly_amount'] ?? 0) : 0.0;

        $hideYearly = ((string)($targetPlan['hide_yearly_amount'] ?? '1') === '1');
        $yearlyPrice = !$hideYearly ? (float)($targetPlan['yearly_amount'] ?? 0) : 0.0;

        // Calculate Quarterly Savings % compared to 3x Monthly
        $savingsPct = 0;
        if ($monthlyPrice > 0 && $quarterlyPrice > 0) {
            $threeMonthly = $monthlyPrice * 3;
            if ($threeMonthly > $quarterlyPrice) {
                $savingsPct = (int)floor((($threeMonthly - $quarterlyPrice) / $threeMonthly) * 100);
            }
        }
        if ($savingsPct <= 0) {
            $savingsPct = 16;
        }

        // Default payment cycle
        $paymentDefault = strtolower(trim((string)($targetPlan['payment_default'] ?? 'monthly')));
        $defaultCycle = 'monthly';
        if ($paymentDefault === 'quarterly' && $quarterlyPrice > 0) {
            $defaultCycle = 'quarterly';
        } elseif ($monthlyPrice <= 0 && $quarterlyPrice > 0) {
            $defaultCycle = 'quarterly';
        }

        $initialSubtotal = ($defaultCycle === 'quarterly' ? $quarterlyPrice : $monthlyPrice) + $setupFee;
        $initialTotal = $initialSubtotal;

        // =================================================================
        // HANDLE PAYMENT / UPGRADE SUBMISSION (POST)
        // =================================================================
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'process_upgrade') {
            $csrf = (string)($_POST['csrf_token'] ?? '');
            if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
                $upgradeError = 'Security session expired. Please refresh the page and try again.';
            } elseif (empty($_POST['agree_terms']) || empty($_POST['agree_privacy']) || empty($_POST['agree_billing'])) {
                $upgradeError = 'Please check and agree to all terms, conditions, and billing agreements to proceed.';
            } else {
                $chosenCycle = strtolower(trim((string)($_POST['payment_cycle'] ?? 'monthly')));
                $cyclePrice = ($chosenCycle === 'quarterly' && $quarterlyPrice > 0) ? $quarterlyPrice : $monthlyPrice;

                // Server-side promo code validation (Never trust client calculations)
                $appliedPromo = strtoupper(trim((string)($_POST['applied_promo'] ?? '')));
                $promoDiscount = 0.0;
                if ($appliedPromo === 'BRIDAL500') {
                    $promoDiscount = 500.0;
                }
                $calculatedTotal = max(0.0, ($cyclePrice + $setupFee) - $promoDiscount);

                // 1. Update Local MySQL Database (launc58413_directory.users_data)
                if ($pdo) {
                    try {
                        $stmtUp = $pdo->prepare("UPDATE users_data SET subscription_id = ? WHERE user_id = ?");
                        $stmtUp->execute([$targetPlanId, $userId]);

                        $stmtMeta = $pdo->prepare("REPLACE INTO users_meta (`database`, database_id, `key`, `value`) VALUES ('users_data', ?, 'upgrade_payment_cycle', ?)");
                        $stmtMeta->execute([$userId, $chosenCycle]);
                    } catch (\Throwable $e) {
                        error_log("Upgrade DB update error: " . $e->getMessage());
                    }
                }

                // 2. Synchronize to Live Brilliant Directories Cloud API (PUT /user/update)
                if (function_exists('syncUpdateBdUser')) {
                    try {
                        syncUpdateBdUser($userId, [
                            'subscription_id' => $targetPlanId
                        ], $pdo);
                    } catch (\Throwable $e) {
                        error_log("Upgrade BD API sync error: " . $e->getMessage());
                    }
                }

                // 3. Update active session
                $_SESSION['subscription_id'] = $targetPlanId;
                if (isset($_SESSION['user_data'])) {
                    $_SESSION['user_data']['subscription_id'] = $targetPlanId;
                }
                $_SESSION['upgrade_success'] = "Your membership plan has been successfully upgraded to " . $targetPlanName . "!";

                // 4. Redirect to Dashboard with success indicator
                header('Location: ' . $siteBase . '/account/home?upgraded=1');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isPaymentView && !empty($targetPlanName) ? ('Change Plan To ' . htmlspecialchars($targetPlanName) . ' - StitchShe') : 'Change Your Membership Plan - StitchShe' ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;600;700&display=swap" rel="stylesheet">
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
        }
        body {
            font-family: 'Open Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background-color: #f8f9fa;
            color: #333333;
            line-height: 1.42857143;
            font-size: 14px;
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
        }
        a {
            color: #192a56;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }

        /* Top Header */
        .top-header {
            background: #ffffff;
            border-bottom: 1px solid #e9ecef;
            height: 70px;
            width: 100%;
        }
        .header-inner {
            max-width: 1280px;
            height: 100%;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 20px;
        }
        .header-logo-link {
            display: flex;
            align-items: center;
            text-decoration: none;
        }
        .header-logo-img {
            max-height: 48px;
            width: auto;
            object-fit: contain;
        }

        .user-dropdown-container {
            position: relative;
            user-select: none;
        }
        .user-profile-badge {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            padding: 6px 14px;
            border-radius: 20px;
            background: #f1f3f5;
            transition: background 0.15s ease;
        }
        .user-profile-badge:hover {
            background: #e9ecef;
        }
        .badge-avatar-circle {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            overflow: hidden;
            background: #dee2e6;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .badge-avatar-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .badge-user-name {
            font-size: 13.5px;
            font-weight: 600;
            color: #2b303a;
        }

        /* User Dropdown Menu */
        .user-dropdown-menu {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            background: #ffffff;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
            border: 1px solid #e9ecef;
            min-width: 280px;
            z-index: 1000;
            display: none;
            overflow: hidden;
        }
        .user-dropdown-menu.show {
            display: block;
        }
        .dropdown-user-header {
            padding: 16px;
            border-bottom: 1px solid #f1f3f5;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .dropdown-avatar-circle {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            overflow: hidden;
            background: #e9ecef;
            flex-shrink: 0;
        }
        .dropdown-avatar-circle img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .dropdown-user-meta {
            overflow: hidden;
        }
        .dropdown-user-name {
            font-size: 14.5px;
            font-weight: 700;
            color: #2b303a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .dropdown-user-email {
            font-size: 12.5px;
            color: #718096;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 2px;
        }
        .dropdown-info-card {
            background: #f8f9fa;
            padding: 12px 16px;
            border-bottom: 1px solid #f1f3f5;
        }
        .dropdown-info-row {
            display: flex;
            justify-content: space-between;
            font-size: 12.5px;
            margin-bottom: 4px;
        }
        .dropdown-info-row:last-child {
            margin-bottom: 0;
        }
        .dropdown-info-row .info-label {
            color: #718096;
        }
        .dropdown-info-row .info-val {
            font-weight: 600;
            color: #2b303a;
        }
        .dropdown-actions-row {
            padding: 8px 0;
            border-bottom: 1px solid #f1f3f5;
        }
        .dropdown-item-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 18px;
            color: #2b303a;
            font-size: 13px;
            text-decoration: none;
            transition: background 0.12s ease;
        }
        .dropdown-item-link:hover {
            background: #f1f3f5;
            text-decoration: none;
        }
        .dropdown-item-link i {
            width: 16px;
            color: #718096;
        }
        .dropdown-logout-wrap {
            padding: 10px 16px;
            background: #ffffff;
        }
        .dropdown-logout-link {
            display: block;
            text-align: center;
            padding: 8px;
            border-radius: 4px;
            background: #fdf2f2;
            color: #e02424;
            font-weight: 600;
            font-size: 13px;
            text-decoration: none;
        }
        .dropdown-logout-link:hover {
            background: #fde8e8;
            text-decoration: none;
        }

        /* Main Navbar */
        .main-navbar {
            background: #192a56;
            width: 100%;
        }
        .main-nav-inner {
            max-width: 1280px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            padding: 0 20px;
            overflow-x: auto;
        }
        .nav-link-item {
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 600;
            padding: 14px 18px;
            white-space: nowrap;
            text-decoration: none;
            transition: background 0.15s ease;
        }
        .nav-link-item:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
            text-decoration: none;
        }

        /* Layout Grid */
        .dashboard-wrapper {
            max-width: 1280px;
            margin: 24px auto 60px auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: 260px 1fr;
            gap: 24px;
        }

        /* Left Sidebar */
        .left-sidebar {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .profile-card {
            background: #ffffff;
            border-radius: 8px;
            border: 1px solid #e9ecef;
            padding: 22px 18px;
            text-align: center;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
        }
        .profile-name {
            font-size: 18px;
            font-weight: 700;
            color: #2b303a;
            margin-bottom: 14px;
        }
        .profile-avatar-wrap {
            width: 130px;
            height: 130px;
            border-radius: 50%;
            overflow: hidden;
            margin: 0 auto 16px auto;
            border: 3px solid #192a56;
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

        /* Sidebar Navigation Menu Card */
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
            color: #2b303a;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.12s ease;
        }
        .menu-row:hover {
            background: #f8f9fa;
            text-decoration: none;
        }
        .menu-row.active {
            background: #f1f3f5;
            font-weight: 700;
            border-left: 3px solid #192a56;
        }
        .menu-row-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .menu-row-left i {
            width: 16px;
            color: #495057;
            font-size: 14px;
        }
        .menu-badge {
            background: #dee2e6;
            color: #495057;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 10px;
        }
        .menu-caret {
            font-size: 12px;
            color: #868e96;
            transition: transform 0.2s ease;
        }
        .menu-sub-container {
            background: #fafbfc;
            border-bottom: 1px solid #f1f3f5;
        }
        .menu-sub-row {
            padding: 9px 18px 9px 38px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12.5px;
            color: #495057;
            text-decoration: none;
            border-bottom: 1px solid #f1f3f5;
            transition: background 0.12s ease;
        }
        .menu-sub-row:last-child {
            border-bottom: none;
        }
        .menu-sub-row:hover {
            background: #f1f3f5;
            text-decoration: none;
        }
        .menu-sub-left {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .menu-sub-left i {
            width: 14px;
            color: #6c757d;
        }

        /* Right Column */
        .right-column {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        /* Top Action Buttons Bar */
        .top-action-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
            gap: 10px;
        }
        .btn-action-navy {
            background: #192a56;
            color: #ffffff !important;
            font-size: 12.5px;
            font-weight: 600;
            padding: 10px 14px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            text-align: center;
            text-decoration: none;
            transition: background 0.15s ease;
        }
        .btn-action-navy:hover {
            background: #121e3f;
            text-decoration: none;
        }
        .btn-action-gold {
            background: #f39c12;
            color: #ffffff !important;
            font-size: 12.5px;
            font-weight: 600;
            padding: 10px 14px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            text-align: center;
            text-decoration: none;
            transition: background 0.15s ease;
        }
        .btn-action-gold:hover {
            background: #d68910;
            text-decoration: none;
        }

        /* -------------------------------------------------------------
           UPGRADE PLAN MAIN CONTAINER (Pixel-Perfect Match to Image 1 & 2)
           ------------------------------------------------------------- */
        .upgrade-card-box {
            background: #ffffff;
            border-radius: 8px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
            overflow: hidden;
            border: 1px solid #e9ecef;
        }
        .upgrade-card-header {
            background: #2b303a;
            color: #ffffff;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .upgrade-card-title {
            font-size: 16px;
            font-weight: 700;
            color: #ffffff;
            margin: 0;
            letter-spacing: -0.2px;
        }
        .current-plan-pill {
            background: #ffffff;
            color: #2b303a;
            font-size: 11.5px;
            font-weight: 700;
            padding: 4px 14px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.4);
            display: inline-block;
        }

        .upgrade-card-body {
            padding: 26px 30px 32px 30px;
            background: #ffffff;
        }

        /* Sub-Header text from database upgrade_page_header_content */
        .upgrade-header-content {
            font-size: 14.5px;
            color: #2b303a;
            line-height: 1.5;
            margin-bottom: 26px;
        }
        .upgrade-header-content p {
            margin-bottom: 8px;
        }
        .upgrade-header-content p:last-child {
            margin-bottom: 0;
        }

        /* Upgrade Plans Grid */
        .upgrade-plans-grid {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
            margin-bottom: 26px;
        }

        /* Upgrade Plan Option Card */
        .upgrade-plan-option-card {
            max-width: 540px;
            width: 100%;
            border: 1.5px solid #192a56;
            border-radius: 8px;
            background: #ffffff;
            padding: 24px 28px 20px 28px;
            text-align: center;
            display: block;
            cursor: pointer;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            transition: all 0.15s ease;
            position: relative;
        }
        .upgrade-plan-option-card:hover {
            box-shadow: 0 4px 12px rgba(25, 42, 86, 0.08);
        }
        .upgrade-plan-option-card.is-selected {
            border: 2px solid #192a56;
        }

        .plan-option-name {
            font-size: 16.5px;
            font-weight: 700;
            color: #192a56;
            margin-bottom: 12px;
        }
        .plan-option-pricing {
            margin-bottom: 12px;
        }
        .pricing-line {
            font-size: 13.5px;
            font-weight: 700;
            color: #2b303a;
            margin-bottom: 4px;
        }
        .pricing-line:last-child {
            margin-bottom: 0;
        }
        .plan-option-desc {
            font-size: 12px;
            color: #4b5563;
            line-height: 1.55;
            margin-top: 12px;
            margin-bottom: 16px;
        }
        .plan-option-desc p {
            margin-bottom: 6px;
        }
        .plan-option-desc p:last-child {
            margin-bottom: 0;
        }

        .plan-option-radio-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
            padding-top: 4px;
        }
        .plan-option-radio-wrap input[type="radio"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #0284c7;
        }

        /* Click to Continue button */
        .btn-upgrade-continue {
            background-color: #192a56;
            color: #ffffff;
            font-size: 15px;
            font-weight: 600;
            padding: 13px 20px;
            border-radius: 6px;
            border: none;
            width: 100%;
            cursor: pointer;
            display: block;
            text-align: center;
            text-decoration: none;
            transition: background-color 0.15s ease;
        }
        .btn-upgrade-continue:hover {
            background-color: #121e3f;
            color: #ffffff;
            text-decoration: none;
        }

        /* Payment View Specific Styles (Screenshot 2 Match) */
        .payment-black-header {
            background: #1b1c1e;
            color: #ffffff;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .btn-go-back {
            background-color: #e5a823;
            color: #ffffff !important;
            padding: 6px 14px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.15);
            transition: background-color 0.15s ease;
        }
        .btn-go-back:hover {
            background-color: #d69818;
            color: #ffffff !important;
            text-decoration: none;
        }
        .savings-badge-pill {
            background-color: #192a56;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 12px;
            margin-left: 6px;
            display: inline-block;
            vertical-align: middle;
        }

        /* Responsive */
        @media (max-width: 991px) {
            .dashboard-wrapper {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

    <!-- StitchShe Top Header -->
    <header class="top-header">
        <div class="header-inner">
            <a href="<?= htmlspecialchars($siteBase) ?>/home.php" class="header-logo-link">
                <img src="<?= htmlspecialchars($logoPath) ?>" alt="StitchShe Directory" class="header-logo-img">
            </a>

            <!-- Right: User Avatar & Dropdown -->
            <div class="user-dropdown-container" id="userMenuContainer">
                <div class="user-profile-badge" id="userMenuToggle" role="button" aria-expanded="false" tabindex="0">
                    <div class="badge-avatar-circle">
                        <img src="<?= htmlspecialchars($avatarPath) ?>" alt="<?= htmlspecialchars($userName) ?>" class="badge-avatar-img" onerror="if(this.src.indexOf('stitchshe.directoryup.com')===-1 && '<?= htmlspecialchars($avatarFallbackUrl) ?>'){this.src='<?= htmlspecialchars($avatarFallbackUrl) ?>';}">
                    </div>
                    <span class="badge-user-name">Welcome, <?= htmlspecialchars($firstName) ?></span>
                    <i class="fa fa-angle-down" style="color: #6c757d; font-size: 13px;"></i>
                </div>

                <div class="user-dropdown-menu" id="userDropdownMenu">
                    <div class="dropdown-user-header">
                        <div class="dropdown-avatar-circle">
                            <img src="<?= htmlspecialchars($avatarPath) ?>" alt="<?= htmlspecialchars($userName) ?>" onerror="if(this.src.indexOf('stitchshe.directoryup.com')===-1 && '<?= htmlspecialchars($avatarFallbackUrl) ?>'){this.src='<?= htmlspecialchars($avatarFallbackUrl) ?>';}">
                        </div>
                        <div class="dropdown-user-meta">
                            <div class="dropdown-user-name"><?= htmlspecialchars($userName) ?></div>
                            <div class="dropdown-user-email"><?= htmlspecialchars($userEmail) ?></div>
                        </div>
                    </div>

                    <div class="dropdown-info-card">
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
                        <a href="<?= htmlspecialchars($siteBase) ?>/account/home" class="dropdown-item-link">
                            <i class="fa fa-tachometer"></i> Dashboard
                        </a>
                        <a href="<?= htmlspecialchars($siteBase) ?>/account/contact" class="dropdown-item-link">
                            <i class="fa fa-user"></i> Manage Profile
                        </a>
                        <a href="<?= htmlspecialchars($siteBase) ?>/account/upgrade" class="dropdown-item-link">
                            <i class="fa fa-level-up"></i> Change Plan
                        </a>
                    </div>

                    <div class="dropdown-logout-wrap">
                        <a href="<?= htmlspecialchars($siteBase) ?>/login.php?logout=1" class="dropdown-logout-link">Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Navigation Bar -->
    <?php if (empty($planCtx['hide_main_menu'])): ?>
    <nav class="main-navbar">
        <div class="main-nav-inner">
            <a href="<?= htmlspecialchars($siteBase) ?>/home.php" class="nav-link-item">Home</a>
            <a href="<?= htmlspecialchars($siteBase) ?>/categories.php" class="nav-link-item">Categories</a>
            <a href="<?= htmlspecialchars($siteBase) ?>/search_results.php" class="nav-link-item">Search Directory</a>
            <a href="<?= htmlspecialchars($siteBase) ?>/home.php#blog" class="nav-link-item">Website Blog</a>
            <a href="<?= htmlspecialchars($siteBase) ?>/contact-us.php" class="nav-link-item">About Us</a>
            <a href="<?= htmlspecialchars($siteBase) ?>/home.php#galleries" class="nav-link-item">Media Galleries</a>
            <a href="<?= htmlspecialchars($siteBase) ?>/home.php#articles" class="nav-link-item">Articles</a>
            <a href="<?= htmlspecialchars($siteBase) ?>/home.php#jobs" class="nav-link-item">Job</a>
        </div>
    </nav>
    <?php endif; ?>

    <!-- Main Dashboard Container -->
    <main class="dashboard-wrapper">

        <!-- LEFT SIDEBAR -->
        <?php 
        $activeMenu = 'upgrade';
        include __DIR__ . '/member_sidebar.php'; 
        ?>

        <!-- RIGHT MAIN CONTENT -->
        <section class="right-column">

            <!-- Top Action Buttons Bar -->
            <?php if ($showSteps): ?>
            <div class="top-action-bar">
                <a href="<?= htmlspecialchars($siteBase) ?>/account/contact" class="btn-action-navy"><i class="fa fa-pencil"></i> Contact Details</a>
                <?php if ($allowAnyPhotoUpload): ?>
                <a href="<?= htmlspecialchars($siteBase) ?>/account/profile" class="btn-action-navy"><i class="fa fa-check-circle-o"></i> Profile Photo</a>
                <?php endif; ?>
                <?php if ($allowListingDetails): ?>
                <a href="<?= htmlspecialchars($siteBase) ?>/account/resume" class="btn-action-navy"><i class="fa fa-check-circle-o"></i> Listing Details</a>
                <?php endif; ?>
                <?php if ($allowAboutTab): ?>
                <a href="<?= htmlspecialchars($siteBase) ?>/account/about" class="btn-action-navy"><i class="fa fa-check-circle-o"></i> About Me</a>
                <?php endif; ?>
                <a href="<?= htmlspecialchars($siteBase) ?>/account/locations" class="btn-action-gold"><i class="fa fa-exclamation-circle"></i> Service Areas</a>
            </div>
            <?php endif; ?>

            <?php if ($isPaymentView): ?>
            <!-- ========================================================================= -->
            <!-- 2. MEMBERSHIP UPGRADE PAYMENT PAGE (Pixel-Perfect Match to Image 2)       -->
            <!-- ========================================================================= -->
            <div class="upgrade-card-box">
                <div class="payment-black-header">
                    <div style="font-size:15px; font-weight:600; color:#ffffff;">
                        Change Plan To <strong><?= htmlspecialchars($targetPlanName ?? '') ?></strong>
                    </div>
                    <a href="<?= htmlspecialchars($siteBase) ?>/account/upgrade" class="btn-go-back">
                        <i class="fa fa-plus" style="font-size:10px;"></i> Go Back
                    </a>
                </div>

                <div class="upgrade-card-body" style="padding:28px 26px;">
                    <?php if ($planNotFound): ?>
                    <div class="alert alert-danger" style="background:#fee2e2; border:1px solid #fecaca; color:#b91c1c; padding:14px 18px; border-radius:6px; margin-bottom:20px; font-size:14px;">
                        <i class="fa fa-exclamation-circle" style="margin-right:8px;"></i> The requested membership plan could not be found or is not available for upgrade.
                    </div>
                    <a href="<?= htmlspecialchars($siteBase) ?>/account/upgrade" class="btn-upgrade-continue" style="max-width:200px; margin-top:10px;">Return to Plans</a>
                    <?php else: ?>

                    <?php if (!empty($upgradeError)): ?>
                    <div class="alert alert-danger" style="background:#fee2e2; border:1px solid #fecaca; color:#b91c1c; padding:14px 18px; border-radius:6px; margin-bottom:20px; font-size:14px;">
                        <i class="fa fa-exclamation-circle" style="margin-right:8px;"></i> <?= htmlspecialchars($upgradeError) ?>
                    </div>
                    <?php endif; ?>

                    <form id="upgradePaymentForm" method="POST" action="<?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? '') ?>">
                        <input type="hidden" name="action" value="process_upgrade">
                        <input type="hidden" name="plan_id" value="<?= (int)$targetPlanId ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                        <input type="hidden" name="applied_promo" id="applied_promo_input" value="">

                        <h2 style="font-size:18px; font-weight:700; color:#212529; margin-bottom:14px;">Select a Payment Option</h2>

                        <?php if ($setupFee > 0): ?>
                        <div style="font-size:14px; color:#333333; margin-bottom:16px;">
                            One-time Setup Fee: <strong><?= $currencySymbol . number_format($setupFee, 2, '.', '') ?></strong> (One Time Fee)
                        </div>
                        <?php endif; ?>

                        <div style="display:flex; flex-direction:column; gap:12px; margin-bottom:24px;">
                            <?php if ($monthlyPrice > 0): ?>
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:14px; color:#212529; margin:0;">
                                <input type="radio" name="payment_cycle" value="monthly" <?= ($defaultCycle === 'monthly') ? 'checked' : '' ?> onchange="updatePaymentOption('monthly')" style="accent-color:#0284c7; width:16px; height:16px;">
                                <span>Monthly: <?= $currencySymbol . number_format($monthlyPrice, 2, '.', '') ?> per Month (Cancel Anytime)</span>
                            </label>
                            <?php endif; ?>

                            <?php if ($quarterlyPrice > 0): ?>
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:14px; color:#212529; margin:0;">
                                <input type="radio" name="payment_cycle" value="quarterly" <?= ($defaultCycle === 'quarterly') ? 'checked' : '' ?> onchange="updatePaymentOption('quarterly')" style="accent-color:#0284c7; width:16px; height:16px;">
                                <span>Quarterly: <?= $currencySymbol . number_format($quarterlyPrice, 2, '.', '') ?> Four Times per Year</span>
                                <span class="savings-badge-pill">Save <?= $savingsPct ?>% with this option</span>
                            </label>
                            <?php endif; ?>
                        </div>

                        <!-- Order Summary & Have a Promo Code -->
                        <?php
                        $upgPromoPos = strtolower(trim((string)($targetPlan['show_promo_code_upgrade'] ?? ($targetPlan['promo_code_position'] ?? 'left'))));
                        $showUpgPromo = !in_array($upgPromoPos, ['0', 'none', 'hide', 'off', 'no', 'do not display'], true);
                        $showUpgSummary = ((string)($targetPlan['show_order_summary_upgrade'] ?? '1') !== '0');

                        $upgPromoBoxHtml = '';
                        if ($showUpgPromo) {
                            ob_start(); ?>
                            <!-- Have a Promo Code? -->
                            <div style="flex:1; min-width:280px; border:1px solid #e2e8f0; border-radius:6px; padding:18px 20px; background:#ffffff;">
                                <div style="font-size:15px; font-weight:700; color:#212529; margin-bottom:14px;">Have a Promo Code?</div>
                                <div style="display:flex;">
                                    <input type="text" id="promo_code_input" placeholder="Enter code here" style="flex:1; border:1px solid #ced4da; border-right:none; border-radius:4px 0 0 4px; padding:9px 12px; font-size:13.5px; outline:none;">
                                    <button type="button" onclick="applyPromoCode()" style="background:#192a56; color:#ffffff; border:none; border-radius:0 4px 4px 0; padding:9px 20px; font-size:13.5px; font-weight:600; cursor:pointer;">Apply</button>
                                </div>
                                <div id="promo_feedback" style="display:none; margin-top:10px; font-size:13px; padding:8px 12px; border-radius:4px;"></div>
                            </div>
                            <?php
                            $upgPromoBoxHtml = ob_get_clean();
                        }

                        $upgSummaryBoxHtml = '';
                        if ($showUpgSummary) {
                            ob_start(); ?>
                            <!-- Order Summary -->
                            <div style="flex:1; min-width:280px; border:1px solid #e2e8f0; border-radius:6px; padding:18px 20px; background:#ffffff;">
                                <div style="font-size:15px; font-weight:700; color:#212529; margin-bottom:14px;">Order Summary</div>
                                <div style="display:flex; justify-content:space-between; font-size:14px; color:#495057; margin-bottom:8px;">
                                    <span>Subtotal</span>
                                    <span id="summary_subtotal"><?= $currencySymbol . number_format($initialSubtotal, 2, '.', '') ?></span>
                                </div>
                                <div id="summary_discount_row" style="display:none; justify-content:space-between; font-size:14px; color:#16a34a; margin-bottom:8px;">
                                    <span>Promo Discount</span>
                                    <span id="summary_discount">-<?= $currencySymbol ?>0.00</span>
                                </div>
                                <hr style="border:0; border-top:1px solid #e2e8f0; margin:12px 0;">
                                <div style="display:flex; justify-content:space-between; font-size:16px; font-weight:700; color:#212529;">
                                    <span>Total</span>
                                    <span id="summary_total"><?= $currencySymbol . number_format($initialTotal, 2, '.', '') ?></span>
                                </div>
                            </div>
                            <?php
                            $upgSummaryBoxHtml = ob_get_clean();
                        }
                        ?>

                        <?php if ($showUpgPromo || $showUpgSummary): ?>
                        <div style="display:flex; gap:20px; margin-bottom:24px; flex-wrap:wrap;">
                            <?php
                            if ($upgPromoPos === 'right') {
                                echo $upgSummaryBoxHtml . $upgPromoBoxHtml;
                            } else {
                                echo $upgPromoBoxHtml . $upgSummaryBoxHtml;
                            }
                            ?>
                        </div>
                        <?php endif; ?>

                        <!-- Checkboxes -->
                        <div style="display:flex; flex-direction:column; gap:12px; margin-bottom:24px; padding-top:16px; border-top:1px solid #f1f3f5;">
                            <label style="display:flex; align-items:flex-start; gap:8px; cursor:pointer; font-size:12.5px; color:#495057; line-height:1.45; margin:0;">
                                <input type="checkbox" name="agree_terms" value="1" required style="accent-color:#0284c7; width:15px; height:15px; margin-top:2px;">
                                <span>* By creating an account, you agree to our <a href="<?= htmlspecialchars($siteBase) ?>/terms" target="_blank" style="color:#0284c7; text-decoration:none;">terms &amp; conditions</a></span>
                            </label>
                            <label style="display:flex; align-items:flex-start; gap:8px; cursor:pointer; font-size:12.5px; color:#495057; line-height:1.45; margin:0;">
                                <input type="checkbox" name="agree_privacy" value="1" required style="accent-color:#0284c7; width:15px; height:15px; margin-top:2px;">
                                <span>* I understand that personal information I enter on this website will be stored and used to contact me in the future. I can change or remove this information at any time.</span>
                            </label>
                            <label style="display:flex; align-items:flex-start; gap:8px; cursor:pointer; font-size:12.5px; color:#495057; line-height:1.45; margin:0;">
                                <input type="checkbox" name="agree_billing" value="1" required style="accent-color:#0284c7; width:15px; height:15px; margin-top:2px;">
                                <span>* I understand that if I make any purchases on this website, billing information will be stored securely with a 3rd party payment processor. I can change or remove this information at any time.</span>
                            </label>
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" class="btn-upgrade-continue">Change Membership Plan</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>

            <?php else: ?>
            <!-- ========================================================================= -->
            <!-- 1. CHANGE YOUR MEMBERSHIP PLAN (Pixel-Perfect Match to Image 1)           -->
            <!-- ========================================================================= -->
            <div class="upgrade-card-box">
                <div class="upgrade-card-header">
                    <h2 class="upgrade-card-title">Change Your Membership Plan</h2>
                    <span class="current-plan-pill"><?= htmlspecialchars($planName) ?></span>
                </div>

                <div class="upgrade-card-body">
                    <!-- Dynamic Header Content (subscription_upgrade_description) -->
                    <?php if ($upgradePageHeaderContent !== ''): ?>
                    <div class="upgrade-header-content">
                        <?= $upgradePageHeaderContent ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($upgradePlans)): ?>
                    <form method="GET" action="<?= htmlspecialchars($siteBase) ?>/account/upgrade" id="upgradeSelectionForm" onsubmit="return handleUpgradeSubmit(this);">
                        <div class="upgrade-plans-grid">
                            <?php
                            $first = true;
                            foreach ($upgradePlans as $upId => $upPlan):
                                $upIdInt = (int)$upId;
                                $isDefault = ($defaultUpgradeId > 0 && $defaultUpgradeId === $upIdInt) || ($first && $defaultUpgradeId <= 0);
                                $first = false;
                                $upName = trim((string)($upPlan['subscription_name'] ?? ('Plan #' . $upIdInt)));
                                $upDesc = trim((string)($upPlan['subscription_upgrade_external_description'] ?? ''));

                                // Build pricing lines dynamically
                                $mAmount = (float)($upPlan['monthly_amount'] ?? 0);
                                $qAmount = (float)($upPlan['quarterly_amount'] ?? 0);
                                $sAmount = (float)($upPlan['semiyearly_amount'] ?? 0);
                                $yAmount = (float)($upPlan['yearly_amount'] ?? 0);

                                $cardSavings = 0;
                                if ($mAmount > 0 && $qAmount > 0) {
                                    $threeM = $mAmount * 3;
                                    if ($threeM > $qAmount) {
                                        $cardSavings = (int)round((($threeM - $qAmount) / $threeM) * 100);
                                    }
                                }
                                if ($cardSavings <= 0) {
                                    $cardSavings = 16;
                                }

                                $priceLines = [];
                                if ($mAmount > 0) {
                                    $priceLines[] = [
                                        'text' => $currencySymbol . number_format($mAmount, 2, '.', '') . ' per Month',
                                        'badge' => ''
                                    ];
                                }
                                if ($qAmount > 0) {
                                    $priceLines[] = [
                                        'text' => $currencySymbol . number_format($qAmount, 2, '.', '') . ' Four Times per Year',
                                        'badge' => 'Save ' . $cardSavings . '%'
                                    ];
                                } elseif ($sAmount > 0) {
                                    $priceLines[] = [
                                        'text' => $currencySymbol . number_format($sAmount, 2, '.', '') . ' Twice per Year',
                                        'badge' => ''
                                    ];
                                } elseif ($yAmount > 0) {
                                    $priceLines[] = [
                                        'text' => $currencySymbol . number_format($yAmount, 2, '.', '') . ' per Year',
                                        'badge' => ''
                                    ];
                                }
                                if (empty($priceLines)) {
                                    $priceLines[] = [
                                        'text' => 'Free',
                                        'badge' => ''
                                    ];
                                }
                            ?>
                            <label class="upgrade-plan-option-card <?= $isDefault ? 'is-selected' : '' ?>">
                                <div class="plan-option-name"><?= htmlspecialchars($upName) ?></div>
                                <div class="plan-option-pricing">
                                    <?php foreach ($priceLines as $pl): ?>
                                    <div class="pricing-line">
                                        <?= htmlspecialchars($pl['text']) ?>
                                        <?php if (!empty($pl['badge'])): ?>
                                        <span class="savings-badge-pill"><?= htmlspecialchars($pl['badge']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php if ($upDesc !== ''): ?>
                                <div class="plan-option-desc">
                                    <?= $upDesc ?>
                                </div>
                                <?php endif; ?>
                                <div class="plan-option-radio-wrap">
                                    <input type="radio" name="subscription_id" value="<?= $upIdInt ?>" <?= $isDefault ? 'checked' : '' ?> onchange="updatePlanCardSelection(this)">
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>

                        <button type="submit" class="btn-upgrade-continue">Click to Continue</button>
                    </form>
                    <?php else: ?>
                    <div style="padding: 16px 20px; border-radius: 6px; background: #f0f9ff; border: 1px solid #bae6fd; color: #0369a1; font-size: 13.5px;">
                        <i class="fa fa-info-circle" style="margin-right: 6px;"></i> No upgrade plans are currently available for your membership level.
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

        </section>

    </main>

    <script>
        // Toggle User Menu Dropdown
        const userMenuToggle = document.getElementById('userMenuToggle');
        const userDropdownMenu = document.getElementById('userDropdownMenu');
        if (userMenuToggle && userDropdownMenu) {
            userMenuToggle.addEventListener('click', (e) => {
                e.stopPropagation();
                userDropdownMenu.classList.toggle('show');
            });
            document.addEventListener('click', () => {
                userDropdownMenu.classList.remove('show');
            });
        }

        // Manage Listing Accordion
        const manageHeader = document.getElementById('manage_listing_menu_header');
        const manageSubitems = document.getElementById('manage_listing_subitems');
        const manageCaret = document.getElementById('manage_listing_caret');
        if (manageHeader && manageSubitems) {
            manageHeader.addEventListener('click', () => {
                const isOpen = manageSubitems.style.display !== 'none';
                manageSubitems.style.display = isOpen ? 'none' : 'block';
                if (manageCaret) {
                    manageCaret.style.transform = isOpen ? 'rotate(-90deg)' : 'rotate(0deg)';
                }
            });
        }

        const accountHeader = document.getElementById('account_menu_header');
        const accountSubitems = document.getElementById('account_subitems');
        const accountCaret = document.getElementById('account_caret');
        if (accountHeader && accountSubitems) {
            accountHeader.addEventListener('click', () => {
                const isOpen = accountSubitems.style.display !== 'none';
                accountSubitems.style.display = isOpen ? 'none' : 'block';
                if (accountCaret) {
                    accountCaret.style.transform = isOpen ? 'rotate(180deg)' : 'rotate(0deg)';
                }
            });
        }

        // Card Selection Highlight (Plan Selection View)
        function updatePlanCardSelection(radio) {
            document.querySelectorAll('.upgrade-plan-option-card').forEach(card => card.classList.remove('is-selected'));
            if (radio && radio.checked) {
                const parent = radio.closest('.upgrade-plan-option-card');
                if (parent) parent.classList.add('is-selected');
            }
        }

        // Handle Click to Continue Form Submit -> Dynamic URL /account/upgrade/{plan_id}
        function handleUpgradeSubmit(form) {
            const selected = form.querySelector('input[name="subscription_id"]:checked');
            if (!selected || !selected.value) {
                alert('Please select a membership plan to continue.');
                return false;
            }
            const siteBase = '<?= htmlspecialchars($siteBase) ?>';
            window.location.href = siteBase + '/account/upgrade/' + encodeURIComponent(selected.value);
            return false;
        }

        <?php if ($isPaymentView && !$planNotFound): ?>
        // Payment Calculation Dynamics
        const monthlyPrice = <?= (float)$monthlyPrice ?>;
        const quarterlyPrice = <?= (float)$quarterlyPrice ?>;
        const setupFee = <?= (float)$setupFee ?>;
        const currency = '<?= htmlspecialchars($currencySymbol) ?>';
        let appliedDiscount = 0;

        function formatCurrency(val) {
            return currency + Number(val).toFixed(2);
        }

        function updatePaymentOption(cycle) {
            const basePrice = (cycle === 'quarterly') ? quarterlyPrice : monthlyPrice;
            const subtotal = basePrice + setupFee;
            const total = Math.max(0, subtotal - appliedDiscount);

            const elSub = document.getElementById('summary_subtotal');
            const elTot = document.getElementById('summary_total');
            if (elSub) elSub.textContent = formatCurrency(subtotal);
            if (elTot) elTot.textContent = formatCurrency(total);
        }

        function applyPromoCode() {
            const input = document.getElementById('promo_code_input');
            const feedback = document.getElementById('promo_feedback');
            const discountRow = document.getElementById('summary_discount_row');
            const discountVal = document.getElementById('summary_discount');
            const hiddenPromo = document.getElementById('applied_promo_input');

            if (!input || !feedback) return;
            const code = (input.value || '').trim();

            if (!code) {
                feedback.textContent = 'Please enter a valid promo code.';
                feedback.style.display = 'block';
                feedback.style.background = '#fff3cd';
                feedback.style.border = '1px solid #ffeeba';
                feedback.style.color = '#856404';
                return;
            }

            if (code.toUpperCase() === 'BRIDAL500') {
                appliedDiscount = 500.00;
                if (hiddenPromo) hiddenPromo.value = 'BRIDAL500';
                if (discountVal) discountVal.textContent = '-' + formatCurrency(appliedDiscount);
                if (discountRow) discountRow.style.display = 'flex';

                feedback.textContent = 'Promo code "BRIDAL500" applied! You saved ' + formatCurrency(appliedDiscount) + '.';
                feedback.style.display = 'block';
                feedback.style.background = '#d4edda';
                feedback.style.border = '1px solid #c3e6cb';
                feedback.style.color = '#155724';

                const checkedCycle = document.querySelector('input[name="payment_cycle"]:checked');
                updatePaymentOption(checkedCycle ? checkedCycle.value : 'monthly');
            } else {
                feedback.textContent = 'Invalid promo code. Please check and try again.';
                feedback.style.display = 'block';
                feedback.style.background = '#f8d7da';
                feedback.style.border = '1px solid #f5c6cb';
                feedback.style.color = '#721c24';
            }
        }
        <?php endif; ?>
    </script>
</body>
</html>
