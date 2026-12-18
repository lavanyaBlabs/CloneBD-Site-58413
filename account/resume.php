<?php
// account/resume.php - StitchShe Member Additional Details / Listing Details (Pixel-Perfect Match to stitchshe.directoryup.com/account/resume)
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../api-contact-form.php';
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

$pdo = getDbConnection();
$planName = 'Standard Member';
$userFilename = '';
$saveSuccess = false;
$saveError = '';
$bdUpdateSuccess = false;
$bdUpdateMessage = '';
$bdUpdateError = '';
$syncNotice = null;
$syncError = null;
$planCtx = $pdo ? bd_get_member_plan_context($userId, $pdo) : [];
if (!empty($planCtx['plan_name'])) {
    $planName = $planCtx['plan_name'];
}
$allowListingDetails = array_key_exists('allow_listing_details', $planCtx) ? (bool)$planCtx['allow_listing_details'] : true;
if (!$allowListingDetails) {
    if (isset($_GET['ajax_sync']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Additional listing details are disabled for your membership plan (' . $planName . ').']);
        exit;
    }
    $_SESSION['account_flash_notice'] = 'The Additional Listing Details section is disabled for your membership plan (' . $planName . ').';
    $siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '';
    header('Location: ' . ($siteBase !== '' ? $siteBase : '..') . '/account/home?disabled=resume');
    exit;
}
$listingFormSlug = !empty($planCtx['plan']['listing_details_form']) ? trim((string)$planCtx['plan']['listing_details_form']) : 'member_listing_details';
$rawServiceLimit = strtolower(trim((string)($planCtx['plan']['service_limit'] ?? '0')));
$serviceLimitCount = ($rawServiceLimit === '' || $rawServiceLimit === '0' || $rawServiceLimit === 'all' || $rawServiceLimit === 'unlimited' || !is_numeric($rawServiceLimit)) ? 0 : (int)$rawServiceLimit;

// Membership-Based Show/Hide Logic for Member Specialties Category Section (post_member_specialties_active / data_id 2 in data_settings)
$memberPlan = $planCtx['plan'] ?? [];
$memberSubId = (int)($planCtx['subscription_id'] ?? ($userData['subscription_id'] ?? 0));
if (empty($memberPlan) && $memberSubId > 0) {
    if (function_exists('getSubscription')) {
        $memberPlan = getSubscription($memberSubId, [], true);
    }
    if (empty($memberPlan) && $pdo) {
        try {
            $stSub = $pdo->prepare("SELECT * FROM subscription_types WHERE subscription_id = ? LIMIT 1");
            $stSub->execute([$memberSubId]);
            $memberPlan = $stSub->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {}
    }
}

$rawPlanDataSettings = (string)($memberPlan['data_settings'] ?? '');
$planDataSettingsIds = array_values(array_filter(array_map('trim', explode(',', $rawPlanDataSettings)), static fn($v) => $v !== '' && $v !== '0'));
$hasSpecialtiesInSettings = in_array('2', $planDataSettingsIds, true) || in_array(2, $planCtx['post_rules']['can_post_ids'] ?? [], true);

$explicitSpecActive = $memberPlan['post_member_specialties_active'] ?? ($memberPlan['member_specialties_active'] ?? null);
if ($explicitSpecActive !== null) {
    $allowMemberSpecialties = ($explicitSpecActive === '1' || $explicitSpecActive === 1 || $explicitSpecActive === true || strtolower((string)$explicitSpecActive) === 'yes');
} elseif ($rawPlanDataSettings !== '') {
    $allowMemberSpecialties = $hasSpecialtiesInSettings;
} else {
    $allowMemberSpecialties = true;
}

// AJAX Cloud Sync Endpoint (real-time background sync when switching tabs or clicking sync)
if (isset($_GET['ajax_sync'])) {
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    $fetched = syncFetchBdUser($userId, $pdo, true, 'member_listing_details');
    if ($pdo && (!empty($_GET['sync_form']) || (isset($_GET['manual']) && $_GET['manual'] === '1'))) {
        syncContactFormFromBdApi($pdo, 'member_listing_details');
    }
    if ($pdo) {
        $stmtFresh = $pdo->prepare("SELECT * FROM users_data WHERE user_id = ? LIMIT 1");
        $stmtFresh->execute([$userId]);
        $row = $stmtFresh->fetch(PDO::FETCH_ASSOC);

        $stmtMeta = $pdo->prepare("SELECT `key`, `value` FROM users_meta WHERE database_id = ?");
        $stmtMeta->execute([$userId]);
        $meta = $stmtMeta->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];

        $userProfSync = (int)($row['profession_id'] ?? 0);
        $hasSubSubsSync = false;
        if ($userProfSync > 0) {
            $stmtChkSync = $pdo->prepare("SELECT COUNT(*) FROM list_services WHERE profession_id = ? AND master_id > 0");
            $stmtChkSync->execute([$userProfSync]);
            $hasSubSubsSync = ((int)$stmtChkSync->fetchColumn() > 0);
        }
        if ($hasSubSubsSync) {
            $stmtServices = $pdo->prepare("SELECT rs.service_id, ls.name, ls.master_id 
                FROM rel_services rs 
                JOIN list_services ls ON rs.service_id = ls.service_id 
                WHERE rs.user_id = ? AND ls.master_id > 0 
                ORDER BY rs.service_id ASC");
            $stmtServices->execute([$userId]);
        } else {
            $stmtServices = $pdo->prepare("SELECT rs.service_id, ls.name, ls.master_id 
                FROM rel_services rs 
                JOIN list_services ls ON rs.service_id = ls.service_id 
                WHERE rs.user_id = ? AND ls.master_id = 0 AND (ls.profession_id = ? OR ? = 0)
                ORDER BY rs.service_id ASC");
            $stmtServices->execute([$userId, $userProfSync, $userProfSync]);
        }
        $services = $stmtServices->fetchAll(PDO::FETCH_ASSOC) ?: [];

        if ($row) {
            $fName = $row['first_name'] ?? '';
            $lName = $row['last_name'] ?? '';
            $_SESSION['user_name'] = trim("$fName $lName") ?: ($row['company'] ?? $_SESSION['user_name']);
            $_SESSION['user_company'] = $row['company'] ?? $_SESSION['user_company'];
            $_SESSION['user_email'] = $row['email'] ?? $_SESSION['user_email'];
            $_SESSION['user_data'] = array_merge($_SESSION['user_data'] ?? [], $row);
        }

        echo json_encode([
            'success' => true,
            'user' => $row ?: $fetched,
            'meta' => $meta,
            'services' => $services
        ]);
    } else {
        echo json_encode(['success' => (bool)$fetched, 'user' => $fetched]);
    }
    exit;
}

// Handle Manual Retry for Brilliant Directories Sync
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && isset($_GET['retry_sync']) && $_GET['retry_sync'] === '1' && $pdo) {
    require_once __DIR__ . '/../api-contact-form.php';
    $retryRes = retryBdSubmissionSync('member_listing_details', $userId, $pdo);
    if (!empty($retryRes['synced'])) {
        $_SESSION['flash_save_success'] = true;
        $_SESSION['flash_bd_update_success'] = true;
        $_SESSION['flash_bd_update_message'] = 'Brilliant Directories live website updated!';
    } else {
        $_SESSION['flash_save_success'] = true;
        $_SESSION['flash_bd_update_success'] = false;
        $_SESSION['flash_bd_update_message'] = 'Saved locally. Brilliant Directories sync will be retried.';
        $_SESSION['flash_bd_update_error'] = $retryRes['message'] ?? 'API sync failed';
    }
    header('Location: ../account/resume?saved=1');
    exit;
}

// AJAX CV / Brochure Upload Endpoint
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_cv') {
    header('Content-Type: application/json');
    $uploadedFile = $_FILES['cv'] ?? ($_FILES['cv_file'] ?? null);
    if (!$uploadedFile || empty($uploadedFile['name']) || ($uploadedFile['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        echo json_encode([
            'success' => false,
            'message' => 'No file was uploaded or an upload error occurred.'
        ]);
        exit;
    }
    $targetUserId = (int)($_POST['user_id'] ?? $userId);
    $res = syncUploadCvFile($targetUserId, $uploadedFile, $pdo);
    echo json_encode($res);
    exit;
}

// AJAX CV / Brochure Remove Endpoint
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'remove_cv') {
    header('Content-Type: application/json');
    $targetUserId = (int)($_POST['user_id'] ?? $userId);
    $res = syncRemoveCvFile($targetUserId, $pdo);
    echo json_encode($res);
    exit;
}

// Handle Form Submission (Localhost DB Save + Brilliant Directories Cloud Live Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['save_resume']) || isset($_POST['ajax_save']) || isset($_POST['form_name']))) {
    if ($pdo) {
        if (!isset($_POST['form_name'])) {
            $_POST['form_name'] = 'member_listing_details';
        }
        if (!isset($_POST['user_id'])) {
            $_POST['user_id'] = $userId;
        }

        $res = handleDynamicFormSubmission($_POST, $_FILES, $pdo);
        if ($res['status'] === 'success') {
            if (isset($_POST['ajax_save'])) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Additional Details updated and synchronized successfully!']);
                exit;
            }
            $_SESSION['flash_save_success'] = true;
            $_SESSION['flash_bd_update_success'] = !empty($res['synced_to_bd']);
            $_SESSION['flash_bd_update_message'] = !empty($res['synced_to_bd']) ? 'Brilliant Directories live website updated!' : 'Saved locally. Brilliant Directories sync will be retried.';
            $_SESSION['flash_bd_update_error'] = $res['sync_error'] ?? '';
            header('Location: ../account/resume?saved=1');
            exit;
        } else {
            if (isset($_POST['ajax_save'])) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $res['message'] ?? 'Failed to save listing details.']);
                exit;
            }
            $_SESSION['flash_save_error'] = $res['message'] ?? 'Failed to save listing details.';
            header('Location: ../account/resume?error=1');
            exit;
        }
    }
}

// Check for flash messages from save redirect
if (!empty($_SESSION['flash_save_success'])) {
    $saveSuccess = true;
    $bdUpdateSuccess = !empty($_SESSION['flash_bd_update_success']);
    $bdUpdateMessage = $_SESSION['flash_bd_update_message'] ?? '';
    $bdUpdateError = $_SESSION['flash_bd_update_error'] ?? '';
    unset($_SESSION['flash_save_success'], $_SESSION['flash_bd_update_success'], $_SESSION['flash_bd_update_message'], $_SESSION['flash_bd_update_error']);
} elseif (!empty($_SESSION['flash_save_error'])) {
    $saveError = $_SESSION['flash_save_error'];
    unset($_SESSION['flash_save_error']);
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && $pdo) {
    // Inbound Synchronization from Live Brilliant Directories Cloud API (GET /user/get)
    // Automatically fetches updates made on stitchshe.directoryup.com and reflects them in localhost
    try {
        $bdLiveUser = syncFetchBdUser($userId, $pdo, true, 'member_listing_details');
        if (isset($_GET['sync']) && $_GET['sync'] === '1') {
            syncContactFormFromBdApi($pdo, 'member_listing_details');
            $syncNotice = "Successfully fetched the latest data and form configuration from Brilliant Directories Cloud database (stitchshe.directoryup.com) into your local database!";
        }
    } catch (Throwable $e) {
        error_log("BD Cloud sync fetch failed: " . $e->getMessage());
        $syncError = "Could not sync with Brilliant Directories Cloud API: " . $e->getMessage();
    }
}

// Fetch fresh details and meta from database
$metaMap = [];
if ($pdo) {
    $stmtMeta = $pdo->prepare("SELECT `key`, `value` FROM users_meta WHERE database_id = ?");
    $stmtMeta->execute([$userId]);
    $metaMap = $stmtMeta->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];

    $stmt = $pdo->prepare("SELECT * FROM users_data WHERE user_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $fresh = $stmt->fetch(PDO::FETCH_ASSOC);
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
        if (isset($fresh['subscription_id'])) {
            $subStmt = $pdo->prepare("SELECT subscription_name FROM subscription_types WHERE subscription_id = ? LIMIT 1");
            $subStmt->execute([(int)$fresh['subscription_id']]);
            $subRow = $subStmt->fetch(PDO::FETCH_ASSOC);
            if (!empty($subRow['subscription_name'])) {
                $planName = trim($subRow['subscription_name']);
            }
        }

        // Update active session values
        $_SESSION['user_name'] = $userName;
        $_SESSION['user_company'] = $userCompany;
        $_SESSION['user_email'] = $userEmail;
        $_SESSION['user_data'] = $userData;
    }
}

// Field values with realistic reference defaults
$quote = $userData['quote'] ?? 'Transforming traditional South Indian heritage into timeless bridal couture perfection.';
$experience = $userData['experience'] ?? '2013';
$repMatters = $userData['rep_matters'] ?? "Monday - Saturday: 09:30 AM - 08:30 PM\nSunday: By Appointment Only";
$affiliation = $userData['affiliation'] ?? 'UPI (GPay, PhonePe, Paytm), Credit / Debit Cards, Net Banking, Cash';
$credentials = $userData['credentials'] ?? 'Certified Master Couturier, 15+ Years Experience in Bridal Haute Couture & Aari Embroidery';
$awards = $userData['awards'] ?? 'Best Bridal Boutique & Atelier Chennai (2023), Excellence in Traditional Needlecraft & Maggam Art';
$cvCurrent = $userData['cv'] ?? '';

// User's profession ID from users_data / session / GET
$userProfessionId = (int)($userData['profession_id'] ?? ($_SESSION['user_data']['profession_id'] ?? 37));
if (isset($_GET['profession_id']) && (int)$_GET['profession_id'] > 0) {
    $userProfessionId = (int)$_GET['profession_id'];
}

// Check if this Top-Level Category has Sub-Sub Categories
$hasSubSubCategories = false;
if ($pdo && $userProfessionId > 0) {
    try {
        $stmtChk = $pdo->prepare("SELECT COUNT(*) FROM list_services WHERE profession_id = ? AND master_id > 0");
        $stmtChk->execute([$userProfessionId]);
        $hasSubSubCategories = ((int)$stmtChk->fetchColumn() > 0);
    } catch (\Throwable $e) {}
}

// Fetch currently selected categories for this user
$userSelectedCategories = [];
if ($pdo) {
    try {
        if ($hasSubSubCategories) {
            $stmtServices = $pdo->prepare("SELECT rs.service_id, ls.name, ls.master_id 
                FROM rel_services rs 
                JOIN list_services ls ON rs.service_id = ls.service_id 
                WHERE rs.user_id = ? AND ls.master_id > 0 
                ORDER BY rs.service_id ASC");
            $stmtServices->execute([$userId]);
        } else {
            $stmtServices = $pdo->prepare("SELECT rs.service_id, ls.name, ls.master_id 
                FROM rel_services rs 
                JOIN list_services ls ON rs.service_id = ls.service_id 
                WHERE rs.user_id = ? AND ls.master_id = 0 AND (ls.profession_id = ? OR ? = 0)
                ORDER BY rs.service_id ASC");
            $stmtServices->execute([$userId, $userProfessionId, $userProfessionId]);
        }
        $userSelectedCategories = $stmtServices->fetchAll(PDO::FETCH_ASSOC);
    } catch (\Throwable $e) {}
}

// Fetch all available categories for this user's profession
$categoriesByMaster = [];
if ($pdo) {
    // 1. Direct sub-categories for this user's profession
    $stmtMasters = $pdo->prepare("SELECT service_id, name FROM list_services WHERE master_id = 0 AND profession_id = ? ORDER BY sort_order ASC, name ASC");
    $stmtMasters->execute([$userProfessionId]);
    $masterList = $stmtMasters->fetchAll(PDO::FETCH_ASSOC);

    foreach ($masterList as $m) {
        $mId = (int)$m['service_id'];
        $children = [];
        if ($hasSubSubCategories) {
            $stmtChildren = $pdo->prepare("SELECT service_id, name FROM list_services WHERE master_id = ? ORDER BY sort_order ASC, name ASC");
            $stmtChildren->execute([$mId]);
            $children = $stmtChildren->fetchAll(PDO::FETCH_ASSOC);
        }
        $categoriesByMaster[$mId] = [
            'name' => $m['name'],
            'children' => $children
        ];
    }
}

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
$headerLogoPath = '../images/logo-1790645318-9085.png';
if (!file_exists(__DIR__ . '/' . $headerLogoPath)) {
    $headerLogoPath = 'https://stitchshe.directoryup.com/images/logo-1790645318-9085.png';
}

// Avatar resolution:
// 1. If member profile photo exists -> display profile photo.
// 2. If profile photo is empty -> display member's logo photo.
// 3. If both empty -> default placeholder.
$avatarFallbackUrl = '';
$defaultAvatarPlaceholder = 'https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png';

if (!empty($avatarFile)) {
    if (file_exists(__DIR__ . '/../pictures/profile/' . $avatarFile)) {
        $avatarPath = '../pictures/profile/' . $avatarFile . '?v=' . filemtime(__DIR__ . '/../pictures/profile/' . $avatarFile);
    } else {
        $avatarPath = 'https://stitchshe.directoryup.com/pictures/profile/' . $avatarFile;
    }
    $avatarFallbackUrl = 'https://stitchshe.directoryup.com/pictures/profile/' . $avatarFile;
} elseif (!empty($logoFile)) {
    if (file_exists(__DIR__ . '/../logos/profile/' . $logoFile)) {
        $avatarPath = '../logos/profile/' . $logoFile . '?v=' . filemtime(__DIR__ . '/../logos/profile/' . $logoFile);
    } else {
        $avatarPath = 'https://stitchshe.directoryup.com/logos/profile/' . $logoFile;
    }
    $avatarFallbackUrl = 'https://stitchshe.directoryup.com/logos/profile/' . $logoFile;
} else {
    $avatarPath = $defaultAvatarPlaceholder;
    $avatarFallbackUrl = $defaultAvatarPlaceholder;
}

// Public listing URL in localhost
$publicListingUrl = !empty($userFilename)
    ? ('/CloneBD-Site-58413/' . ltrim($userFilename, '/'))
    : ('/CloneBD-Site-58413/profile_view.php?user_id=' . $userId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listing Details - <?= htmlspecialchars($userName) ?> | StitchShe</title>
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
        .header-left-wrap {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .header-mobile-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 20px;
            color: #192a56;
            cursor: pointer;
        }
        .header-logo img {
            height: 42px;
            object-fit: contain;
            display: block;
        }
        .header-right-wrap {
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
        .nav-link-item:hover {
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
            .header-mobile-toggle {
                display: block;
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
        .btn-action-navy.active {
            background: #101c3d;
            box-shadow: inset 0 0 0 1.5px rgba(255, 255, 255, 0.3);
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

        /* Horizontal Sub-Tabs Row */
        .sub-tabs-bar {
            display: flex;
            align-items: center;
            background: #ffffff;
            border: 1px solid #e9ecef;
            border-radius: 6px;
            overflow: hidden;
            margin-top: 5px;
        }
        .sub-tab-link {
            padding: 12px 20px;
            font-size: 13.5px;
            font-weight: 600;
            color: #495057;
            text-decoration: none;
            border-right: 1px solid #f1f3f5;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .sub-tab-link:hover {
            background: #f8fafc;
            color: #192a56;
        }
        .sub-tab-link.active {
            background: #ffffff;
            color: #192a56;
            border-bottom: 2px solid #192a56;
        }

        /* Success Alert */
        .save-alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            padding: 14px 18px;
            border-radius: 6px;
            margin-bottom: 22px;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }

        .bd-live-sync-bar {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #10b981;
            border-radius: 6px;
            padding: 10px 16px;
            margin-bottom: 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
        }
        .bd-live-status-pill {
            display: flex;
            align-items: center;
            gap: 9px;
            font-size: 13px;
            color: #334155;
        }
        .bd-live-status-pill .status-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
            display: inline-block;
            animation: pulse-green 2s infinite;
        }
        @keyframes pulse-green {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.5); }
            70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }
        .btn-refresh-sync {
            background: #ffffff;
            color: #1e293b;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }
        .btn-refresh-sync:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
            color: #0f172a;
        }
        .sync-alert-info {
            background: #eff6ff;
            color: #1e40af;
            border: 1px solid #bfdbfe;
            padding: 12px 18px;
            border-radius: 6px;
            margin-bottom: 22px;
            font-size: 13.5px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* Section 1: Black Header Category Selection Card (Matches stitchshe.directoryup.com/account/resume) */
        .category-selection-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            margin-bottom: 28px;
        }
        .category-card-header {
            background: #212529; /* Black header matching screenshot */
            padding: 11px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            border-radius: 6px 6px 0 0;
        }
        .category-header-title {
            color: #ffffff;
            font-size: 14.5px;
            font-weight: 700;
            letter-spacing: 0.1px;
            margin: 0;
            padding: 0;
            line-height: 1.3;
        }
        .category-search-box {
            background: #ffffff;
            border: 1px solid transparent;
            border-radius: 4px;
            padding: 6px 12px;
            font-size: 12.5px;
            font-family: inherit;
            color: #333333;
            width: 200px;
            outline: none;
            transition: all 0.2s ease;
        }
        .category-search-box:focus {
            box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.6);
        }
        .category-search-box::placeholder {
            color: #6c757d;
            font-size: 12px;
        }

        .category-card-body {
            padding: 20px 22px 22px 22px;
        }

        /* Category Columns Grid matching StitchShe reference: 2 equal columns (Scenario B: Sub-sub categories) */
        .category-columns-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px 40px;
            margin-bottom: 20px;
        }
        @media (max-width: 768px) {
            .category-columns-grid {
                grid-template-columns: 1fr;
                gap: 14px;
            }
        }

        /* Direct Sub-Categories Grid (Scenario A - matches screenshot media_1795075082760_d897de87.jpg) */
        .category-direct-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px 28px;
            margin-bottom: 20px;
            align-items: center;
        }
        @media (max-width: 991px) {
            .category-direct-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px 20px;
            }
        }
        @media (max-width: 640px) {
            .category-direct-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }
        }
        .cat-direct-checkbox-row {
            margin: 0;
            padding: 3px 0;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13.5px;
            font-weight: 400;
            color: #333333;
            cursor: pointer;
            user-select: none;
            transition: color 0.12s ease;
        }
        .cat-direct-checkbox-row:hover {
            color: #000000;
        }
        .cat-direct-checkbox-row .cat-checkbox {
            width: 14px;
            height: 14px;
            cursor: pointer;
            accent-color: #0d6efd;
            margin: 0;
            flex-shrink: 0;
        }
        .cat-direct-checkbox-row .child-cat-name {
            font-size: 13.5px;
            line-height: 1.4;
            color: inherit;
        }
        .category-group-column {
            display: flex;
            flex-direction: column;
        }
        .category-parent-header {
            background: transparent;
            border: none;
            color: #212529; /* Dark text matching screenshot */
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 2px 0;
            margin-bottom: 4px;
            text-align: left;
            user-select: none;
            transition: color 0.15s ease;
        }
        .category-parent-header:hover {
            color: #000000;
        }
        .category-parent-header .caret-icon {
            font-size: 11px;
            color: #212529;
            transition: transform 0.2s ease;
            display: inline-block;
            vertical-align: middle;
        }
        .category-parent-header.open .caret-icon {
            transform: rotate(180deg);
        }
        .category-children-list {
            display: none; /* Closed by default until arrow/header is clicked */
            flex-direction: column;
            gap: 7px;
            margin-top: 8px;
            padding: 0 0 0 14px; /* Clean left indent matching reference screenshot */
            background: transparent;
            border: none;
            border-radius: 0;
            box-shadow: none;
        }
        .category-children-list.open {
            display: flex !important;
        }
        .cat-option-row {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13.5px;
            color: #333333;
            cursor: pointer;
            user-select: none;
            line-height: 1.4;
            padding: 2px 0;
            transition: color 0.12s ease;
        }
        .cat-option-row:hover {
            color: #000000;
        }
        .cat-checkbox {
            cursor: pointer;
            width: 14px;
            height: 14px;
            accent-color: #0d6efd; /* Blue checked checkbox matching screenshot */
            margin: 0;
            flex-shrink: 0;
        }
        .child-cat-name {
            font-size: 13.5px;
            font-weight: 400;
            color: inherit;
        }

        /* Gray Selected Categories Well */
        .selected-categories-well {
            background: #eaedf0; /* Light gray panel matching screenshot */
            border-radius: 6px;
            padding: 10px 18px;
            min-height: 38px;
            display: flex;
            align-items: center;
            margin-top: 18px;
            margin-bottom: 0;
            box-sizing: border-box;
        }
        .selected-cat-title {
            color: #495057;
            font-size: 13.5px;
            font-weight: 500;
            margin: 0;
            line-height: 1;
        }
        .cat-pills-wrap {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            margin-top: 10px;
        }
        .cat-pill {
            background: #e9ecef; /* Light-grey chips matching screenshot */
            border: 1px solid #ced4da;
            border-radius: 4px;
            padding: 4px 10px;
            font-size: 12.5px;
            font-weight: 500;
            color: #333333;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
            transition: all 0.15s ease;
        }
        .cat-pill:hover {
            background: #dfe3e7;
        }
        .cat-pill-remove {
            background: transparent;
            border: none;
            color: #dc3545; /* Red remove X icon matching screenshot */
            font-size: 14px;
            font-weight: 700;
            line-height: 1;
            cursor: pointer;
            padding: 0;
            margin-left: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: color 0.12s ease;
        }
        .cat-pill-remove:hover {
            color: #a71d2a;
        }

        /* Section 2: Share More Details Card */
        .share-details-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
            padding: 32px 35px;
        }
        .section-main-heading {
            font-size: 22px;
            font-weight: 700;
            color: #222222;
            margin-bottom: 26px;
        }

        /* Two-Column Horizontal Form Rows */
        .form-row-group {
            display: grid;
            grid-template-columns: 210px 1fr;
            gap: 16px;
            margin-bottom: 22px;
            align-items: start;
        }
        @media (max-width: 768px) {
            .form-row-group {
                grid-template-columns: 1fr;
                gap: 6px;
            }
        }
        .form-label-side {
            text-align: right;
            font-size: 13.5px;
            font-weight: 600;
            color: #333333;
            padding-top: 8px;
        }
        @media (max-width: 768px) {
            .form-label-side {
                text-align: left;
                padding-top: 0;
            }
        }
        .form-input-side {
            width: 100%;
        }

        /* CV Upload & Action Buttons (Pixel-Perfect match to stitchshe.directoryup.com) */
        .btn-cv-file-upload {
            background: #192a56;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            padding: 8px 18px;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .btn-cv-file-upload:hover {
            background: #121e3f;
        }
        .btn-view-cv-file, a#btnViewCvFile, a.btn.btn-success.bold.rmargin {
            background-color: #1e395b !important;
            color: #ffffff !important;
            font-size: 13.5px !important;
            font-weight: 700 !important;
            padding: 7px 18px !important;
            border-radius: 4px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            text-decoration: none !important;
            border: none !important;
            cursor: pointer !important;
            box-shadow: 0 1px 2px rgba(0,0,0,0.1) !important;
            transition: background-color 0.15s ease, opacity 0.15s ease !important;
            line-height: 1.42857143 !important;
        }
        .btn-view-cv-file:hover, a#btnViewCvFile:hover, a.btn.btn-success.bold.rmargin:hover {
            background-color: #152943 !important;
            color: #ffffff !important;
        }
        .btn-remove-cv-file, #btnRemoveCvFile, button.btn.btn-danger.bold.rmargin {
            background-color: #c0392b !important;
            color: #ffffff !important;
            font-size: 13.5px !important;
            font-weight: 700 !important;
            padding: 7px 18px !important;
            border-radius: 4px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            text-decoration: none !important;
            border: none !important;
            cursor: pointer !important;
            box-shadow: 0 1px 2px rgba(0,0,0,0.1) !important;
            transition: background-color 0.15s ease, opacity 0.15s ease !important;
            line-height: 1.42857143 !important;
        }
        .btn-remove-cv-file:hover, #btnRemoveCvFile:hover, button.btn.btn-danger.bold.rmargin:hover {
            background-color: #a93226 !important;
            color: #ffffff !important;
        }
        .btn-remove-cv-file:disabled, #btnRemoveCvFile:disabled {
            opacity: 0.6 !important;
            cursor: not-allowed !important;
        }
        .rmargin {
            margin-right: 10px !important;
        }
        .bold {
            font-weight: 700 !important;
        }
        #cvButtonsWrap {
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        #cvUploadWrap {
            display: inline-flex;
            align-items: center;
        }
        .cv-file-status-text {
            display: inline-block;
            margin-left: 12px;
            font-size: 12.5px;
            color: #2b8a3e;
            font-weight: 600;
        }

        /* Controls */
        .input-control {
            width: 100%;
            padding: 9px 12px;
            font-size: 13.5px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            outline: none;
            font-family: inherit;
            color: #333333;
            background: #ffffff;
            transition: border-color 0.15s ease;
        }
        .input-control:focus {
            border-color: #192a56;
        }

        .select-control {
            width: 100%;
            padding: 9px 12px;
            font-size: 13.5px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            outline: none;
            font-family: inherit;
            color: #333333;
            background: #ffffff;
            cursor: pointer;
            transition: border-color 0.15s ease;
        }
        .select-control:focus {
            border-color: #192a56;
        }

        .textarea-control {
            width: 100%;
            padding: 9px 12px;
            font-size: 13.5px;
            line-height: 1.5;
            border: 1px solid #ced4da;
            border-radius: 4px;
            outline: none;
            font-family: inherit;
            color: #333333;
            background: #ffffff;
            resize: vertical;
            transition: border-color 0.15s ease;
        }
        .textarea-control:focus {
            border-color: #192a56;
        }

        /* Save & Continue Button */
        .btn-save-continue {
            background: #192a56;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            padding: 10px 24px;
            font-size: 13.5px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            transition: background 0.15s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        .btn-save-continue:hover {
            background: #121e3f;
        }

        /* Bottom Newsletter Banner (Exact match to Image 3) */
        .bottom-newsletter-strip {
            background: #192a56;
            border-radius: 4px;
            padding: 12px 30px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
            margin: 40px auto 10px auto;
            text-align: center;
        }
        .newsletter-center-wrap {
            display: flex;
            justify-content: center;
            width: 100%;
        }
        .newsletter-label-text {
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 700;
            letter-spacing: 0.2px;
        }
        .newsletter-divider {
            color: rgba(255, 255, 255, 0.25);
            font-size: 14px;
        }
        .newsletter-subscribe-link {
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: opacity 0.15s ease;
        }
        .newsletter-subscribe-link:hover {
            opacity: 0.9;
        }
        .newsletter-subscribe-link i {
            font-size: 13px;
        }

        /* Floating Chat Widget */
        .floating-chat-container {
            position: fixed;
            bottom: 24px;
            right: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 9999;
        }
        .chat-text-pill {
            background: #ffffff;
            color: #222222;
            font-size: 13px;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.12);
            cursor: pointer;
            border: 1px solid #edf2f7;
            transition: transform 0.15s ease;
        }
        .chat-text-pill:hover {
            transform: translateY(-2px);
        }
        .chat-icon-circle {
            position: relative;
            width: 46px;
            height: 46px;
            background: #2563eb;
            color: #ffffff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.35);
            cursor: pointer;
            transition: transform 0.15s ease;
        }
        .chat-icon-circle:hover {
            transform: scale(1.06);
        }
        .chat-icon-circle i {
            font-size: 20px;
        }
        .chat-badge-bubble {
            position: absolute;
            top: -3px;
            right: -3px;
            background: #ef4444;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #ffffff;
        }

        /* Toast notification */
        .toast-popup {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #192a56;
            color: #ffffff;
            padding: 12px 20px;
            border-radius: 6px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.2);
            display: none;
            align-items: center;
            gap: 10px;
            z-index: 10000;
            font-size: 13.5px;
            font-weight: 600;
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

            /* Profile Card */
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

            /* Action Buttons (Top 5) */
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

            /* Sub-Tabs Grid (Eliminates Right Overflow & Cutoff) */
            .sub-tabs-bar {
                display: grid !important;
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 1px !important;
                background: #cbd5e1 !important;
                border: 1px solid #cbd5e1 !important;
                border-radius: 6px !important;
                overflow: hidden !important;
                width: 100% !important;
                box-sizing: border-box !important;
                margin-top: 4px !important;
                margin-bottom: 16px !important;
            }
            .sub-tabs-bar > :last-child:nth-child(odd) {
                grid-column: span 2 !important;
            }
            .sub-tab-link {
                background: #ffffff !important;
                padding: 10px 8px !important;
                font-size: 12px !important;
                font-weight: 600 !important;
                text-align: center !important;
                white-space: normal !important;
                word-break: break-word !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                line-height: 1.25 !important;
                border-right: none !important;
                border-bottom: none !important;
                min-height: 40px !important;
                box-sizing: border-box !important;
                color: #495057 !important;
                text-decoration: none !important;
            }
            .sub-tab-link.active {
                background: #192a56 !important;
                color: #ffffff !important;
                font-weight: 700 !important;
            }

            /* Brilliant Directories Cloud Bar */
            .bd-live-sync-bar {
                display: flex !important;
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 10px !important;
                padding: 10px 12px !important;
                width: 100% !important;
                box-sizing: border-box !important;
                margin-bottom: 16px !important;
            }
            .bd-live-status-pill {
                font-size: 11.5px !important;
                flex-wrap: wrap !important;
                line-height: 1.4 !important;
                word-break: break-word !important;
            }
            .bd-live-status-pill code {
                word-break: break-all !important;
            }
            .btn-refresh-sync {
                width: 100% !important;
                justify-content: center !important;
                padding: 8px 12px !important;
                font-size: 12px !important;
                box-sizing: border-box !important;
            }

            /* Section 1: Black Header Category Selection Card */
            .category-selection-card {
                width: 100% !important;
                box-sizing: border-box !important;
                border-radius: 6px !important;
                overflow: hidden !important;
            }
            .category-card-header {
                display: flex !important;
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 8px !important;
                padding: 10px 12px !important;
                width: 100% !important;
                box-sizing: border-box !important;
                background: #212529 !important;
            }
            .category-header-title {
                font-size: 13.5px !important;
                text-align: left !important;
                line-height: 1.35 !important;
                white-space: normal !important;
                word-break: break-word !important;
            }
            .category-search-box {
                width: 100% !important;
                max-width: 100% !important;
                font-size: 12px !important;
                padding: 7px 10px !important;
                box-sizing: border-box !important;
            }
            .category-card-body {
                padding: 14px 12px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .cat-dropdowns-row {
                display: flex !important;
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 8px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .cat-dropdown-item-wrap {
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .btn-category-dropdown {
                width: 100% !important;
                justify-content: space-between !important;
                font-size: 13px !important;
                padding: 8px 12px !important;
                background: #f8fafc !important;
                border: 1px solid #e2e8f0 !important;
                border-radius: 4px !important;
                box-sizing: border-box !important;
            }
            .cat-dropdown-menu {
                width: 100% !important;
                min-width: 0 !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .selected-categories-well {
                padding: 12px 10px !important;
                width: 100% !important;
                box-sizing: border-box !important;
                margin-top: 14px !important;
            }
            .selected-cat-title {
                font-size: 12.5px !important;
                margin-bottom: 8px !important;
            }
            .cat-pills-wrap {
                display: flex !important;
                flex-wrap: wrap !important;
                gap: 6px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .cat-pill {
                font-size: 11.5px !important;
                padding: 5px 8px !important;
                max-width: 100% !important;
                white-space: normal !important;
                word-break: break-word !important;
                line-height: 1.3 !important;
                box-sizing: border-box !important;
            }

            /* Section 2: Share Details Card & Form */
            .share-details-card,
            .form-card {
                padding: 16px 12px !important;
                border-radius: 6px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .section-main-heading {
                font-size: 18px !important;
                margin-bottom: 16px !important;
            }
            .form-row-group {
                grid-template-columns: 1fr !important;
                gap: 6px !important;
                margin-bottom: 16px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .form-label-side {
                text-align: left !important;
                justify-content: flex-start !important;
                padding-top: 0 !important;
                font-size: 13px !important;
            }
            .form-input-side {
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .input-control, select, input, textarea {
                width: 100% !important;
                max-width: 100% !important;
                min-width: 0 !important;
                box-sizing: border-box !important;
                font-size: 13px !important;
            }
            .btn-cv-file-upload {
                width: 100% !important;
                justify-content: center !important;
                font-size: 12.5px !important;
                padding: 9px 12px !important;
                box-sizing: border-box !important;
            }
            .btn-view-cv-file, .btn-remove-cv-file {
                font-size: 13px !important;
                padding: 7px 14px !important;
            }
            .btn-save-continue {
                width: 100% !important;
                height: 44px !important;
                font-size: 14px !important;
                justify-content: center !important;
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
            .sub-tab-link {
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
            .section-main-heading {
                font-size: 17px !important;
            }
            .category-header-title {
                font-size: 12.5px !important;
            }
        }
    </style>
</head>
<body>

    <!-- Toast Notification -->
    <div id="toastPopup" class="toast-popup">
        <i class="fa fa-check-circle" style="color: #4ade80;"></i>
        <span id="toastMessage">Changes updated</span>
    </div>

    <!-- Top White Header -->
    <header class="header-top">
        <div class="header-left-wrap">
            <button class="header-mobile-toggle" onclick="toggleMobileSidebar()" aria-label="Toggle Navigation">
                <i class="fa fa-bars"></i>
            </button>
            <a href="../account/home" class="header-logo">
                <img src="<?= htmlspecialchars($headerLogoPath) ?>" alt="StitchShe">
            </a>
        </div>
        <div class="header-right-wrap" id="header_user_area">
            <button type="button" class="header-user-pill" id="header_user_dropdown_btn" aria-expanded="false" aria-haspopup="true">
                <img src="<?= htmlspecialchars($avatarPath) ?>" alt="User Avatar" class="header-user-avatar">
                <span class="header-user-name"><?= htmlspecialchars($userName) ?></span>
                <i class="fa fa-caret-down header-user-caret"></i>
            </button>

            <!-- User Profile Dropdown Menu Popover -->
            <div class="header-dropdown-menu" id="header_dropdown_menu">
                <div class="dropdown-avatar-wrap">
                    <img src="<?= htmlspecialchars($avatarPath) ?>" alt="<?= htmlspecialchars($userName) ?>" class="dropdown-avatar-img">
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

    <!-- Dark Navy Main Navigation Bar -->
    <?php if (empty($planCtx['hide_main_menu'])): ?>
    <nav class="main-navbar">
        <div class="main-nav-inner">
            <a href="../home.php" class="nav-link-item">Home</a>
            <a href="../categories.php" class="nav-link-item">Categories</a>
            <a href="../search_results.php" class="nav-link-item">Search Directory</a>
            <a href="../about" class="nav-link-item">Website Blog</a>
            <a href="../about" class="nav-link-item">About Us</a>
            <a href="#" class="nav-link-item">Media Galleries</a>
            <a href="#" class="nav-link-item">Articles</a>
            <a href="#" class="nav-link-item">Job</a>
        </div>
    </nav>
    <?php endif; ?>

    <!-- Main Dashboard Two-Column Wrapper -->
    <main class="dashboard-wrapper">

        <!-- LEFT SIDEBAR -->
        <?php 
        $activeMenu = 'resume';
        include __DIR__ . '/member_sidebar.php'; 
        ?>

        <!-- Right Column: Additional Details Form Content -->
        <section class="right-column">

            <!-- Top 5 Action Buttons Bar -->
            <div class="top-action-bar">
                <a href="../account/contact" class="btn-action-navy">
                    <i class="fa fa-check-circle"></i> Contact Details
                </a>
                <?php if (!empty($planCtx['allow_any_photo_upload'])): ?>
                <a href="../account/profile" class="btn-action-navy">
                    <i class="fa fa-check-circle"></i> Profile Photo
                </a>
                <?php endif; ?>
                <?php if (!empty($planCtx['allow_listing_details'])): ?>
                <a href="../account/resume" class="btn-action-navy active">
                    <i class="fa fa-pencil"></i> Listing Details
                </a>
                <?php endif; ?>
                <?php if (!empty($planCtx['allow_about_tab'])): ?>
                <a href="../account/about" class="btn-action-navy">
                    <i class="fa fa-check-circle"></i> About Me
                </a>
                <?php endif; ?>
                <a href="../account/locations" class="btn-action-gold">
                    <i class="fa fa-map-marker"></i> Service Areas
                </a>
            </div>

            <!-- Sub-Tabs Row -->
            <div class="sub-tabs-bar">
                <a href="../account/contact" class="sub-tab-link">Basic Information</a>
                <?php if (!empty($planCtx['allow_any_photo_upload'])): ?>
                <a href="../account/profile" class="sub-tab-link">Profile Photo</a>
                <?php endif; ?>
                <?php if (!empty($planCtx['allow_listing_details'])): ?>
                <a href="../account/resume" class="sub-tab-link active">Additional Details</a>
                <?php endif; ?>
                <?php if (!empty($planCtx['allow_about_tab'])): ?>
                <a href="../account/about" class="sub-tab-link">About Me</a>
                <?php endif; ?>
                <a href="../account/locations" class="sub-tab-link">Service Areas</a>
            </div>

            <!-- Brilliant Directories Cloud Connection Bar -->
            <div class="bd-live-sync-bar">
                <div class="bd-live-status-pill">
                    <span class="status-dot"></span>
                    <span>Brilliant Directories Cloud API: <strong style="color:#059669;">Connected & Synced</strong> (<code>stitchshe.directoryup.com</code>)</span>
                </div>
                <button type="button" onclick="runBdResumeSync(true)" class="btn-refresh-sync" id="btn_cloud_sync" title="Fetch latest updates from Brilliant Directories live database into localhost">
                    <i class="fa fa-refresh" id="icon_cloud_sync"></i> <span id="text_cloud_sync">Sync from BD Cloud</span>
                </button>
            </div>

            <?php if (!empty($saveError)): ?>
                <div class="alert alert-danger" style="border-radius:6px; margin-bottom:20px; font-size:13.5px; padding:12px 18px; display:flex; align-items:center; gap:10px; background:#fee2e2; border-color:#fecaca; color:#b91c1c;">
                    <i class="fa fa-exclamation-circle" style="font-size:20px; color:#ef4444; flex-shrink:0;"></i>
                    <div>
                        <strong style="font-size:14px;">Error:</strong> <?= htmlspecialchars($saveError) ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Form Wrapper for Additional Details -->
            <form id="resumeForm" method="POST" action="<?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? '../account/resume') ?>" enctype="multipart/form-data">
                <input type="hidden" name="save_resume" value="1">
                <input type="hidden" name="form_name" value="member_listing_details">
                <input type="hidden" name="form_id" value="20">
                <input type="hidden" name="user_id" value="<?= (int)$userId ?>">

                <?php if ($allowMemberSpecialties): ?>
                <!-- Hidden inputs container for selected categories -->
                <div id="hiddenCategoriesContainer">
                    <input type="hidden" name="categories_submitted" value="1">
                    <?php foreach ($userSelectedCategories as $cat): ?>
                        <input type="hidden" name="selected_categories[]" value="<?= (int)$cat['service_id'] ?>" id="cat_input_<?= (int)$cat['service_id'] ?>">
                    <?php endforeach; ?>
                </div>

                <!-- SECTION 1: Category Selection Card (Matches stitchshe.directoryup.com/account/resume) -->
                <div class="category-selection-card">
                    <div class="category-card-header">
                        <div class="category-header-title">Select 10 Categories Primary Specialization</div>
                        <input type="text" id="categoryKeywordSearch" placeholder="Search By Keyword" class="category-search-box" autocomplete="off">
                    </div>
                    <div class="category-card-body">
                        
                        <?php if ($hasSubSubCategories): ?>
                        <!-- Scenario B: Dropdown Columns for Sub-categories and child checkboxes -->
                        <div class="category-columns-grid" id="categoryColumnsContainer" data-has-subsubs="1">
                            <?php 
                            $selectedIds = array_column($userSelectedCategories, 'service_id');
                            foreach ($categoriesByMaster as $mId => $master): 
                            ?>
                                <div class="category-group-column" id="categoryGroup_<?= (int)$mId ?>" data-master-id="<?= (int)$mId ?>">
                                    <div class="category-parent-header" onclick="toggleCategoryGroup(<?= (int)$mId ?>)">
                                        <span class="parent-title"><?= htmlspecialchars($master['name']) ?></span>
                                        <i class="fa fa-caret-down caret-icon"></i>
                                    </div>
                                    <div class="category-children-list" id="group_children_<?= (int)$mId ?>">
                                        <?php foreach ($master['children'] as $child): 
                                            $isChecked = in_array((int)$child['service_id'], $selectedIds, true);
                                        ?>
                                            <label class="cat-option-row">
                                                <input type="checkbox" 
                                                       class="cat-checkbox category-item-checkbox" 
                                                       name="service[]"
                                                       value="<?= (int)$child['service_id'] ?>"
                                                       data-id="<?= (int)$child['service_id'] ?>" 
                                                       data-name="<?= htmlspecialchars($child['name']) ?>"
                                                       data-master="<?= (int)$mId ?>"
                                                       <?= $isChecked ? 'checked' : '' ?> 
                                                       onchange="handleCategoryCheckbox(this)">
                                                <span class="child-cat-name"><?= htmlspecialchars($child['name']) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <!-- Scenario A: Direct Sub-Categories Grid (Matches Screenshot media_1795075082760_d897de87.jpg) -->
                        <div class="category-direct-grid" id="categoryColumnsContainer" data-has-subsubs="0">
                            <?php 
                            $selectedIds = array_column($userSelectedCategories, 'service_id');
                            foreach ($categoriesByMaster as $mId => $master): 
                                $isChecked = in_array((int)$mId, $selectedIds, true);
                            ?>
                                <label class="cat-option-row cat-direct-checkbox-row">
                                    <input type="checkbox" 
                                           class="cat-checkbox category-item-checkbox" 
                                           name="service[]"
                                           value="<?= (int)$mId ?>"
                                           data-id="<?= (int)$mId ?>" 
                                           data-name="<?= htmlspecialchars($master['name']) ?>"
                                           data-master="0"
                                           <?= $isChecked ? 'checked' : '' ?> 
                                           onchange="handleCategoryCheckbox(this)">
                                    <span class="child-cat-name"><?= htmlspecialchars($master['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <!-- Selected Categories Gray Box (Matches media_1795074683976_dcdabde1.jpg) -->
                        <div class="selected-categories-well" id="selectedCategoriesWell">
                            <div class="selected-cat-title" id="selectedCatHeading">
                                You Are Listed In <span id="categoryCountNumber"><?= count($userSelectedCategories) ?></span> Categories
                            </div>
                        </div>

                        <!-- Selected Categories Chips Displayed Underneath -->
                        <div class="cat-pills-wrap" id="categoryPillsContainer">
                            <?php foreach ($userSelectedCategories as $cat): ?>
                                <span class="cat-pill" id="cat_pill_<?= (int)$cat['service_id'] ?>">
                                    <span class="cat-pill-name"><?= htmlspecialchars($cat['name']) ?></span>
                                    <button type="button" class="cat-pill-remove" onclick="removeCategoryTag(<?= (int)$cat['service_id'] ?>)" aria-label="Remove <?= htmlspecialchars($cat['name']) ?>">&times;</button>
                                </span>
                            <?php endforeach; ?>
                        </div>

                    </div>
                </div>
                <?php endif; ?>

                <!-- DYNAMIC BRILLIANT DIRECTORIES FORM SHORTCODE -->
                <?= renderBdFormShortcode('[form=' . $listingFormSlug . ']', [
                    'action'         => '../account/resume',
                    'theme'          => 'account_resume',
                    'user_id'        => $userId,
                    'user_data'      => $userData,
                    'user_meta'      => $metaMap,
                    'wrap_form'      => false,
                    'include_header' => true
                ]) ?>

            </form>

            <!-- Bottom Newsletter Banner (Exact match to Image 3) -->
            <div class="newsletter-center-wrap">
                <div class="bottom-newsletter-strip">
                    <span class="newsletter-label-text">Join Our Newsletter</span>
                    <span class="newsletter-divider">|</span>
                    <a href="#" class="newsletter-subscribe-link" onclick="subscribeNewsletter(event)">
                        Click to Subscribe <i class="fa fa-chevron-circle-right"></i>
                    </a>
                </div>
            </div>

        </section>

    </main>

    <!-- Floating Chat Widget (Exact match to Image 2 & Image 3) -->
    <div class="floating-chat-container">
        <div class="chat-text-pill" onclick="openChatSupport()">
            Chat with us 👋
        </div>
        <div class="chat-icon-circle" onclick="openChatSupport()">
            <i class="fa fa-comment"></i>
            <span class="chat-badge-bubble">1</span>
        </div>
    </div>

    <!-- JavaScript Interactivity -->
    <script>
        // Max categories allowed (0 = unlimited from membership plan service_limit)
        const MAX_CATEGORIES = <?= (int)$serviceLimitCount ?>;
        const USER_PROFESSION_ID = <?= (int)$userProfessionId ?>;
        const USER_ID = <?= (int)$userId ?>;

        // Category dirty-state & async sequence tracking (prevents background sync from overwriting unsaved edits)
        let categoryDirty = false;
        let categorySelectionEpoch = 0;
        let categoryApiFetchSeq = 0;
        let bdResumeSyncSeq = 0;
        const UNSAVED_CATEGORIES_STORAGE_KEY = 'resume_unsaved_categories_' + USER_ID;

        function markCategoriesDirty() {
            categoryDirty = true;
            categorySelectionEpoch += 1;
        }

        function saveUnsavedCategoryDraft() {
            try {
                const selectedIds = Array.from(document.querySelectorAll('.category-item-checkbox:checked'))
                    .map(cb => parseInt(cb.getAttribute('data-id'), 10))
                    .filter(id => !isNaN(id) && id > 0);
                sessionStorage.setItem(UNSAVED_CATEGORIES_STORAGE_KEY, JSON.stringify({
                    dirty: true,
                    ids: selectedIds
                }));
            } catch (e) {}
        }

        function clearUnsavedCategoryDraft() {
            try {
                sessionStorage.removeItem(UNSAVED_CATEGORIES_STORAGE_KEY);
            } catch (e) {}
        }

        function restoreUnsavedCategoryDraftOnError() {
            try {
                const raw = sessionStorage.getItem(UNSAVED_CATEGORIES_STORAGE_KEY);
                if (!raw) return;
                const params = new URLSearchParams(window.location.search);
                const hasSaveErrorBanner = !!document.querySelector('.right-column .alert-danger');
                if (params.get('error') === '1' && hasSaveErrorBanner) {
                    const draft = JSON.parse(raw);
                    if (draft && draft.dirty && Array.isArray(draft.ids)) {
                        const draftSet = new Set(draft.ids.map(id => parseInt(id, 10)).filter(id => !isNaN(id)));
                        document.querySelectorAll('.category-item-checkbox').forEach(cb => {
                            const id = parseInt(cb.getAttribute('data-id'), 10);
                            cb.checked = draftSet.has(id);
                        });
                        syncPillsAndHiddenInputs();
                        markCategoriesDirty();
                    }
                }
                clearUnsavedCategoryDraft();
            } catch (e) {
                clearUnsavedCategoryDraft();
            }
        }

        // Show toast notification
        function showToast(message) {
            const toast = document.getElementById('toastPopup');
            const toastMsg = document.getElementById('toastMessage');
            if (toast && toastMsg) {
                toastMsg.textContent = message;
                toast.style.display = 'flex';
                setTimeout(() => {
                    toast.style.display = 'none';
                }, 3000);
            }
        }

        // Toggle category dropdown open / close
        function toggleCategoryGroup(mId) {
            const list = document.getElementById('group_children_' + mId);
            const col = document.getElementById('categoryGroup_' + mId);
            if (!list || !col) return;
            const header = col.querySelector('.category-parent-header');
            const isOpen = list.classList.toggle('open');
            if (header) {
                header.classList.toggle('open', isOpen);
            }
        }

        // Fetch Categories from API dynamically (sub categories and sub-sub categories)
        async function fetchCategoriesFromApi(professionId) {
            const pId = professionId || USER_PROFESSION_ID;
            const reqSeq = ++categoryApiFetchSeq;
            const requestEpoch = categorySelectionEpoch;
            const urls = [
                `../api-categories.php?profession_id=${encodeURIComponent(pId)}&user_id=${encodeURIComponent(USER_ID)}&include_subsubs=1`,
                `api-categories.php?profession_id=${encodeURIComponent(pId)}&user_id=${encodeURIComponent(USER_ID)}&include_subsubs=1`
            ];
            
            for (const url of urls) {
                try {
                    const response = await fetch(url);
                    if (!response.ok) continue;
                    const data = await response.json();

                    if (reqSeq !== categoryApiFetchSeq) {
                        return;
                    }
                    if (categoryDirty || requestEpoch !== categorySelectionEpoch) {
                        if (document.querySelectorAll('.category-item-checkbox').length > 0) {
                            return;
                        }
                    }
                    
                    if (data && data.status === 'success' && Array.isArray(data.specializations) && data.specializations.length > 0) {
                        const hasSubSubs = (typeof data.has_subsubs !== 'undefined')
                            ? !!data.has_subsubs
                            : data.specializations.some(s => Array.isArray(s.children) && s.children.length > 0);
                        renderSpecializationsFromApi(data.specializations, data.selected_services || [], hasSubSubs);
                        break;
                    }
                } catch (err) {
                    console.error('API category fetch error:', err);
                }
            }
        }

        // Render Specializations returned by the API
        function renderSpecializationsFromApi(specializations, selectedIds, hasSubSubs) {
            const container = document.getElementById('categoryColumnsContainer');
            if (!container) return;

            if (typeof hasSubSubs === 'undefined') {
                hasSubSubs = specializations.some(m => Array.isArray(m.children) && m.children.length > 0);
            }

            // Preserve any currently open category dropdowns across re-renders
            const openMasterIds = new Set(
                Array.from(container.querySelectorAll('.category-children-list.open'))
                    .map(el => parseInt(String(el.id || '').replace('group_children_', ''), 10))
                    .filter(id => !isNaN(id))
            );

            // Preserve currently checked items when dirty or if API did not provide an array
            const currentCheckedInputs = document.querySelectorAll('#hiddenCategoriesContainer input[name="selected_categories[]"]');
            const activeSelectedIds = new Set(
                (!categoryDirty && Array.isArray(selectedIds))
                    ? selectedIds.map(id => parseInt(id, 10))
                    : Array.from(currentCheckedInputs).map(inp => parseInt(inp.value, 10))
            );

            container.innerHTML = '';

            if (hasSubSubs) {
                // Scenario B: Dropdown Columns for sub-sub categories
                container.className = 'category-columns-grid';
                container.setAttribute('data-has-subsubs', '1');

                specializations.forEach(master => {
                    const mId = parseInt(master.service_id, 10);
                    const isGroupOpen = openMasterIds.has(mId);
                    const groupCol = document.createElement('div');
                    groupCol.className = 'category-group-column';
                    groupCol.id = 'categoryGroup_' + mId;
                    groupCol.setAttribute('data-master-id', mId);

                    const header = document.createElement('div');
                    header.className = 'category-parent-header' + (isGroupOpen ? ' open' : '');
                    header.onclick = () => toggleCategoryGroup(mId);
                    header.innerHTML = `
                        <span class="parent-title">${escapeHtml(master.name)}</span>
                        <i class="fa fa-caret-down caret-icon"></i>
                    `;
                    groupCol.appendChild(header);

                    const childrenList = document.createElement('div');
                    childrenList.className = 'category-children-list' + (isGroupOpen ? ' open' : '');
                    childrenList.id = 'group_children_' + mId;

                    const children = master.children || [];
                    children.forEach(child => {
                        const cId = parseInt(child.service_id, 10);
                        const isChecked = activeSelectedIds.has(cId);

                        const label = document.createElement('label');
                        label.className = 'cat-option-row';

                        label.innerHTML = `
                            <input type="checkbox" 
                                   class="cat-checkbox category-item-checkbox" 
                                   name="service[]"
                                   value="${cId}"
                                   data-id="${cId}" 
                                   data-name="${escapeHtml(child.name)}" 
                                   data-master="${mId}" 
                                   ${isChecked ? 'checked' : ''} 
                                   onchange="handleCategoryCheckbox(this)">
                            <span class="child-cat-name">${escapeHtml(child.name)}</span>
                        `;
                        childrenList.appendChild(label);
                    });

                    groupCol.appendChild(childrenList);
                    container.appendChild(groupCol);
                });
            } else {
                // Scenario A: Direct Sub-Categories Grid (Matches Screenshot media_1795075082760_d897de87.jpg)
                container.className = 'category-direct-grid';
                container.setAttribute('data-has-subsubs', '0');

                specializations.forEach(master => {
                    const mId = parseInt(master.service_id, 10);
                    const isChecked = activeSelectedIds.has(mId);

                    const label = document.createElement('label');
                    label.className = 'cat-option-row cat-direct-checkbox-row';
                    label.innerHTML = `
                        <input type="checkbox" 
                               class="cat-checkbox category-item-checkbox" 
                               name="service[]"
                               value="${mId}"
                               data-id="${mId}" 
                               data-name="${escapeHtml(master.name)}" 
                               data-master="0" 
                               ${isChecked ? 'checked' : ''} 
                               onchange="handleCategoryCheckbox(this)">
                        <span class="child-cat-name">${escapeHtml(master.name)}</span>
                    `;
                    container.appendChild(label);
                });
            }

            syncPillsAndHiddenInputs();
        }

        function escapeHtml(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        // Handle category checkbox change
        function handleCategoryCheckbox(checkbox) {
            if (!checkbox) return;
            const catId = parseInt(checkbox.getAttribute('data-id'), 10);
            const catName = checkbox.getAttribute('data-name');
            const pillsContainer = document.getElementById('categoryPillsContainer');
            const hiddenContainer = document.getElementById('hiddenCategoriesContainer');
            if (!pillsContainer || !hiddenContainer || isNaN(catId)) return;

            if (checkbox.checked) {
                // Check limit
                const currentCount = hiddenContainer.querySelectorAll('input[name="selected_categories[]"]').length;
                if (MAX_CATEGORIES > 0 && currentCount >= MAX_CATEGORIES) {
                    alert('You can select a maximum of ' + MAX_CATEGORIES + ' categories.');
                    checkbox.checked = false;
                    return;
                }

                markCategoriesDirty();

                // Add pill if not already there
                if (!document.getElementById('cat_pill_' + catId)) {
                    const pill = document.createElement('span');
                    pill.className = 'cat-pill';
                    pill.id = 'cat_pill_' + catId;
                    pill.innerHTML = `
                        <span class="cat-pill-name">${escapeHtml(catName)}</span>
                        <button type="button" class="cat-pill-remove" onclick="removeCategoryTag(${catId})" aria-label="Remove ${escapeHtml(catName)}">&times;</button>
                    `;
                    pillsContainer.appendChild(pill);
                }

                // Add hidden input
                if (!document.getElementById('cat_input_' + catId)) {
                    const hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'selected_categories[]';
                    hiddenInput.value = catId;
                    hiddenInput.id = 'cat_input_' + catId;
                    hiddenContainer.appendChild(hiddenInput);
                }
            } else {
                // Remove pill & hidden input
                removeCategoryTag(catId);
            }

            updateCategoryCount();
        }

        // Remove category pill tag
        function removeCategoryTag(catId) {
            markCategoriesDirty();

            const pill = document.getElementById('cat_pill_' + catId);
            if (pill) {
                pill.remove();
            }

            const hiddenInput = document.getElementById('cat_input_' + catId);
            if (hiddenInput) {
                hiddenInput.remove();
            }

            // Uncheck corresponding checkbox
            const checkbox = document.querySelector(`.category-item-checkbox[data-id="${catId}"]`);
            if (checkbox) {
                checkbox.checked = false;
            }

            updateCategoryCount();
        }

        // Sync pills and hidden inputs based on checked checkboxes
        function syncPillsAndHiddenInputs() {
            const pillsContainer = document.getElementById('categoryPillsContainer');
            const hiddenContainer = document.getElementById('hiddenCategoriesContainer');
            if (!pillsContainer || !hiddenContainer) return;

            const checkedBoxes = document.querySelectorAll('.category-item-checkbox:checked');
            
            pillsContainer.innerHTML = '';
            hiddenContainer.innerHTML = '<input type="hidden" name="categories_submitted" value="1">';

            checkedBoxes.forEach(cb => {
                const catId = parseInt(cb.getAttribute('data-id'), 10);
                const catName = cb.getAttribute('data-name');

                const pill = document.createElement('span');
                pill.className = 'cat-pill';
                pill.id = 'cat_pill_' + catId;
                pill.innerHTML = `
                    <span class="cat-pill-name">${escapeHtml(catName)}</span>
                    <button type="button" class="cat-pill-remove" onclick="removeCategoryTag(${catId})" aria-label="Remove ${escapeHtml(catName)}">&times;</button>
                `;
                pillsContainer.appendChild(pill);

                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'selected_categories[]';
                hiddenInput.value = catId;
                hiddenInput.id = 'cat_input_' + catId;
                hiddenContainer.appendChild(hiddenInput);
            });

            updateCategoryCount();
        }

        // Save categories via API
        async function saveCategoriesViaApi(userId, selectedIds) {
            const saveEpoch = categorySelectionEpoch;
            const urls = [
                '../api-categories.php',
                'api-categories.php'
            ];
            for (const url of urls) {
                try {
                    const formData = new FormData();
                    formData.append('action', 'save_user_categories');
                    formData.append('user_id', userId || USER_ID);
                    (selectedIds || []).forEach(id => {
                        formData.append('selected_categories[]', id);
                    });
                    const res = await fetch(url, {
                        method: 'POST',
                        body: formData
                    });
                    if (res.ok) {
                        const data = await res.json();
                        if (data && (data.status === 'success' || data.success === true)) {
                            if (categorySelectionEpoch === saveEpoch) {
                                categoryDirty = false;
                                clearUnsavedCategoryDraft();
                            }
                        }
                        return data;
                    }
                } catch (err) {
                    console.error('API category save error:', err);
                }
            }
            return null;
        }

        document.getElementById('resumeForm')?.addEventListener('submit', function() {
            <?php if ($allowMemberSpecialties): ?>
            syncPillsAndHiddenInputs();
            if (categoryDirty) {
                saveUnsavedCategoryDraft();
            } else {
                clearUnsavedCategoryDraft();
            }
            <?php endif; ?>
        });

        // Update category count display
        function updateCategoryCount() {
            const hiddenInputs = document.querySelectorAll('#hiddenCategoriesContainer input[name="selected_categories[]"]');
            const count = hiddenInputs.length;
            const countNum = document.getElementById('categoryCountNumber');
            if (countNum) {
                countNum.textContent = count;
            }
            const heading = document.getElementById('selectedCatHeading');
            if (heading) {
                if (count > 0) {
                    heading.classList.add('has-pills');
                } else {
                    heading.classList.remove('has-pills');
                }
            }
        }

        // Search By Keyword in category options
        function initCategorySearch() {
            const keywordInput = document.getElementById('categoryKeywordSearch');
            if (!keywordInput) return;

            keywordInput.addEventListener('input', function() {
                const term = this.value.trim().toLowerCase();
                const directRows = document.querySelectorAll('.category-direct-grid .cat-direct-checkbox-row');

                if (directRows.length > 0) {
                    // Scenario A: Direct Sub-Categories Grid
                    directRows.forEach(row => {
                        const name = (row.querySelector('.child-cat-name')?.textContent || '').toLowerCase();
                        if (term === '' || name.includes(term)) {
                            row.style.display = 'flex';
                        } else {
                            row.style.display = 'none';
                        }
                    });
                    return;
                }

                // Scenario B: Dropdown Columns
                const groupCols = document.querySelectorAll('.category-group-column');
                groupCols.forEach(col => {
                    const header = col.querySelector('.category-parent-header');
                    const childrenList = col.querySelector('.category-children-list');
                    const rows = col.querySelectorAll('.cat-option-row');
                    const parentName = (col.querySelector('.parent-title')?.textContent || '').toLowerCase();

                    if (term === '') {
                        col.style.display = 'flex';
                        rows.forEach(r => r.style.display = 'flex');
                        if (childrenList) childrenList.classList.remove('open');
                        if (header) header.classList.remove('open');
                        return;
                    }

                    let matchCount = 0;
                    rows.forEach(row => {
                        const childName = (row.querySelector('.child-cat-name')?.textContent || '').toLowerCase();
                        if (childName.includes(term) || parentName.includes(term)) {
                            row.style.display = 'flex';
                            matchCount++;
                        } else {
                            row.style.display = 'none';
                        }
                    });

                    if (matchCount > 0 || parentName.includes(term)) {
                        col.style.display = 'flex';
                        // Auto-open this dropdown so matching options are visible!
                        if (childrenList) childrenList.classList.add('open');
                        if (header) header.classList.add('open');
                    } else {
                        col.style.display = 'none';
                    }
                });
            });
        }

        // Initialize on DOMContentLoaded
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($allowMemberSpecialties): ?>
            initCategorySearch();
            restoreUnsavedCategoryDraftOnError();
            updateCategoryCount();
            fetchCategoriesFromApi(USER_PROFESSION_ID);
            <?php endif; ?>
        });

        // Format BD CV URL for display
        function formatBdCvUrlJs(cv) {
            if (!cv || typeof cv !== 'string') return '#';
            cv = cv.trim();
            if (!cv || cv === '0') return '#';
            if (cv.startsWith('http://') || cv.startsWith('https://')) return cv;
            if (cv.startsWith('/uploads/')) return cv;
            if (cv.startsWith('uploads/')) return '/' + cv;
            if (cv.startsWith('forms/') || cv.startsWith('pictures/')) return '/uploads/' + cv;
            const parts = cv.split('/');
            const fn = parts[parts.length - 1];
            return '/uploads/forms/' + encodeURIComponent(fn);
        }

        // CV / Brochure two-way synchronization handlers
        async function uploadCvFileAjax(input) {
            if (!input.files || !input.files[0]) return;
            const file = input.files[0];
            const allowed = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'webp'];
            const ext = file.name.split('.').pop().toLowerCase();
            if (!allowed.includes(ext)) {
                alert('Please select an image or PDF file (.pdf, .doc, .docx, .jpg, .png, .webp).');
                input.value = '';
                return;
            }

            const uploadBtn = document.getElementById('btnUploadCvTrigger');
            const origHtml = uploadBtn ? uploadBtn.innerHTML : '';
            if (uploadBtn) {
                uploadBtn.disabled = true;
                uploadBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Uploading to Localhost & BD...';
            }

            const formData = new FormData();
            formData.append('action', 'upload_cv');
            formData.append('user_id', USER_ID);
            formData.append('cv', file);

            try {
                const resp = await fetch('../account/resume', {
                    method: 'POST',
                    body: formData
                });
                const data = await resp.json();
                if (data && data.success) {
                    const viewBtn = document.getElementById('btnViewCvFile');
                    if (viewBtn) {
                        viewBtn.href = data.cv_url || data.file_url || formatBdCvUrlJs(data.cv_path);
                    }
                    const uploadWrap = document.getElementById('cvUploadWrap');
                    const buttonsWrap = document.getElementById('cvButtonsWrap');
                    if (uploadWrap) uploadWrap.style.display = 'none';
                    if (buttonsWrap) buttonsWrap.style.display = 'inline-flex';

                    showToast('CV / Brochure uploaded and synchronized to Brilliant Directories!');
                } else {
                    alert('Upload failed: ' + ((data && data.message) ? data.message : 'Unknown error'));
                }
            } catch (err) {
                console.error('CV upload error:', err);
                alert('Upload failed: ' + err.message);
            } finally {
                if (uploadBtn) {
                    uploadBtn.disabled = false;
                    uploadBtn.innerHTML = origHtml;
                }
                input.value = '';
            }
        }

        async function removeCvFile() {
            if (!confirm('Are you sure you want to remove this file? This will delete it from both Localhost and Brilliant Directories.')) {
                return;
            }

            const removeBtn = document.getElementById('btnRemoveCvFile');
            const origHtml = removeBtn ? removeBtn.innerHTML : '';
            if (removeBtn) {
                removeBtn.disabled = true;
                removeBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Removing...';
            }

            const formData = new FormData();
            formData.append('action', 'remove_cv');
            formData.append('user_id', USER_ID);

            try {
                const resp = await fetch('../account/resume', {
                    method: 'POST',
                    body: formData
                });
                const data = await resp.json();
                if (data && data.success) {
                    const viewBtn = document.getElementById('btnViewCvFile');
                    if (viewBtn) {
                        viewBtn.href = '#';
                    }
                    const uploadWrap = document.getElementById('cvUploadWrap');
                    const buttonsWrap = document.getElementById('cvButtonsWrap');
                    if (buttonsWrap) buttonsWrap.style.display = 'none';
                    if (uploadWrap) uploadWrap.style.display = 'inline-flex';

                    showToast('CV / Brochure removed from Localhost and Brilliant Directories!');
                } else {
                    alert('Remove failed: ' + ((data && data.message) ? data.message : 'Unknown error'));
                }
            } catch (err) {
                console.error('CV remove error:', err);
                alert('Remove failed: ' + err.message);
            } finally {
                if (removeBtn) {
                    removeBtn.disabled = false;
                    removeBtn.innerHTML = origHtml;
                }
            }
        }

        function handleCvFileChange(input) {
            uploadCvFileAjax(input);
        }

        // Mobile sidebar toggle
        function toggleMobileSidebar() {
            const sidebar = document.getElementById('sidebarContainer');
            if (sidebar) {
                sidebar.style.display = (sidebar.style.display === 'block') ? 'none' : 'block';
            }
        }

        // Support chat opener
        function openChatSupport() {
            alert('Support chat is online! How can we assist you with your listing details?');
        }

        // Newsletter subscription popup
        function subscribeNewsletter(event) {
            event.preventDefault();
            const email = prompt('Enter your email to subscribe to our newsletter:', '<?= htmlspecialchars($userEmail) ?>');
            if (email && email.includes('@')) {
                showToast('Thank you for subscribing to StitchShe updates!');
            }
        }

        // Real-time Brilliant Directories Cloud Synchronization
        function updateResumeFieldIfUnfocused(id, val) {
            if (val === undefined || val === null) return;
            const el = document.getElementById(id);
            if (el && document.activeElement !== el) {
                let cleanVal = String(val);
                try {
                    if (cleanVal.includes('%')) {
                        cleanVal = decodeURIComponent(cleanVal);
                    }
                } catch(e) {}
                if (el.value !== cleanVal) {
                    el.value = cleanVal;
                    // Add brief visual pulse highlight to show it updated from live BD Cloud
                    el.style.transition = 'background-color 0.4s ease';
                    el.style.backgroundColor = '#ecfdf5';
                    setTimeout(() => {
                        el.style.backgroundColor = '#ffffff';
                    }, 1500);
                }
            }
        }

        function showSyncToast(htmlMsg) {
            // Live sync toast removed
        }

        function runBdResumeSync(manual = false) {
            const syncIcon = document.getElementById('icon_cloud_sync');
            const syncText = document.getElementById('text_cloud_sync');
            const syncSeq = ++bdResumeSyncSeq;
            const requestEpoch = categorySelectionEpoch;
            if (syncIcon) syncIcon.classList.add('fa-spin');
            if (manual && syncText) syncText.innerText = 'Syncing...';

            fetch('../account/resume?ajax_sync=1' + (manual ? '&manual=1' : '') + '&_t=' + new Date().getTime(), {
                headers: {
                    'Cache-Control': 'no-cache',
                    'Pragma': 'no-cache'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (syncSeq !== bdResumeSyncSeq) {
                    return;
                }
                if (syncIcon) syncIcon.classList.remove('fa-spin');
                if (syncText) syncText.innerText = 'Sync from BD Cloud';

                if (data && data.success && data.user) {
                    const u = data.user;

                    // Update all resume fields
                    updateResumeFieldIfUnfocused('quote', u.quote);
                    updateResumeFieldIfUnfocused('experience', u.experience);
                    updateResumeFieldIfUnfocused('rep_matters', u.rep_matters);
                    updateResumeFieldIfUnfocused('affiliation', u.affiliation);
                    updateResumeFieldIfUnfocused('credentials', u.credentials);
                    updateResumeFieldIfUnfocused('awards', u.awards);
                    updateResumeFieldIfUnfocused('profession_id', u.profession_id);

                    // Only sync categories from BD when there are no unsaved local category edits
                    if (data.services && Array.isArray(data.services) && !categoryDirty && requestEpoch === categorySelectionEpoch) {
                        const incomingIds = data.services.map(s => parseInt(s.service_id, 10));
                        document.querySelectorAll('.cat-checkbox').forEach(cb => {
                            const id = parseInt(cb.getAttribute('data-id'), 10);
                            cb.checked = incomingIds.includes(id);
                        });
                        syncPillsAndHiddenInputs();
                    }

                    if (u.cv && u.cv.trim() !== '' && u.cv.trim() !== '0') {
                        const viewBtn = document.getElementById('btnViewCvFile');
                        if (viewBtn) {
                            viewBtn.href = formatBdCvUrlJs(u.cv);
                        }
                        const uploadWrap = document.getElementById('cvUploadWrap');
                        const buttonsWrap = document.getElementById('cvButtonsWrap');
                        if (uploadWrap) uploadWrap.style.display = 'none';
                        if (buttonsWrap) buttonsWrap.style.display = 'inline-flex';
                    } else {
                        const uploadWrap = document.getElementById('cvUploadWrap');
                        const buttonsWrap = document.getElementById('cvButtonsWrap');
                        if (buttonsWrap) buttonsWrap.style.display = 'none';
                        if (uploadWrap) uploadWrap.style.display = 'inline-flex';
                        const viewBtn = document.getElementById('btnViewCvFile');
                        if (viewBtn) {
                            viewBtn.href = '#';
                        }
                    }

                    // Update header user pill name if changed
                    const pillName = document.querySelector('.header-user-name');
                    if (pillName && u.first_name) {
                        pillName.innerText = (u.first_name + ' ' + (u.last_name || '')).trim();
                    }

                    if (manual) {
                        showSyncToast('<strong>Brilliant Directories Live Sync:</strong> Localhost database and listing details updated successfully from <code>stitchshe.directoryup.com</code>!');
                        if (!categoryDirty && requestEpoch === categorySelectionEpoch) {
                            fetchCategoriesFromApi(u.profession_id || USER_PROFESSION_ID);
                        }
                    }
                }
            })
            .catch(err => {
                if (syncSeq === bdResumeSyncSeq) {
                    if (syncIcon) syncIcon.classList.remove('fa-spin');
                    if (syncText) syncText.innerText = 'Sync from BD Cloud';
                }
                console.warn('Background BD resume sync notice:', err);
            });
        }

        // Auto-sync when switching back to the localhost browser tab
        window.addEventListener('focus', function() {
            runBdResumeSync(false);
        });

        // Periodic lightweight background sync every 15 seconds
        setInterval(function() {
            runBdResumeSync(false);
        }, 15000);

        // User Profile Dropdown Toggle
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

        // Sidebar Submenu Accordion Toggle (Manage Listing)
        function initSidebarAccordion(headerId, subId, caretId) {
            const header = document.getElementById(headerId);
            const sub = document.getElementById(subId);

            if (!header || !sub) return;

            function toggleSubmenu(e) {
                if (e) {
                    e.preventDefault();
                    e.stopPropagation();
                }
                const isCollapsed = sub.classList.contains('collapsed') || sub.style.display === 'none';

                if (isCollapsed) {
                    sub.style.display = 'block';
                    sub.classList.remove('collapsed');
                    header.classList.remove('collapsed');
                    header.classList.add('active');
                    header.setAttribute('aria-expanded', 'true');
                } else {
                    sub.style.display = 'none';
                    sub.classList.add('collapsed');
                    header.classList.add('collapsed');
                    header.classList.remove('active');
                    header.setAttribute('aria-expanded', 'false');
                }
            }

            header.addEventListener('click', toggleSubmenu);
            header.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    toggleSubmenu(e);
                }
            });
        }

        initSidebarAccordion('manage_listing_menu_header', 'manage_listing_subitems', 'manage_listing_caret');
        initSidebarAccordion('account_menu_header', 'account_subitems', 'account_caret');
    </script>

</body>
</html>
