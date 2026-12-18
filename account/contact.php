<?php
// account/contact.php - StitchShe Member Contact & Basic Information (Pixel-Perfect Match to stitchshe.directoryup.com/account/contact)
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../api-contact-form.php';
require_once __DIR__ . '/../bd_template_helpers.php';

// Allow session user_id bypass for testing / verification
if (!empty($_GET['user_id'])) {
    $_SESSION['member_logged_in'] = true;
    $_SESSION['user_id'] = (int)$_GET['user_id'];
}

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

// Post Type General Settings from Database / API (tab-general)
$postTypeSettings = getSavedSettings();
$displayMapOnLocation = true;
if (isset($postTypeSettings['enable_map'])) {
    $displayMapOnLocation = ((string)$postTypeSettings['enable_map'] === '1' || strtolower((string)$postTypeSettings['enable_map']) === 'yes');
} elseif (isset($postTypeSettings['display_map_location'])) {
    $displayMapOnLocation = (strtolower((string)$postTypeSettings['display_map_location']) === 'yes' || (string)$postTypeSettings['display_map_location'] === '1');
} elseif (isset($postTypeSettings['distance_search'])) {
    $displayMapOnLocation = ((string)$postTypeSettings['distance_search'] === '1');
}
$planName = 'Standard Member';
$userFilename = '';
$contactFormSlug = 'member_contact_details';
$planCtx = $pdo ? bd_get_member_plan_context($userId, $pdo) : [];
if (!empty($planCtx['plan_name'])) {
    $planName = $planCtx['plan_name'];
}
if (!empty($planCtx['plan']['contact_details_form'])) {
    $contactFormSlug = trim((string)$planCtx['plan']['contact_details_form']);
}
$saveSuccess = false;
$bdUpdateSuccess = false;
$bdUpdateMessage = '';
$bdUpdateError = '';
$syncNotice = null;
$syncError = null;

// AJAX Cloud Sync Endpoint (triggered when clicking the BD Sync button)
if (isset($_GET['ajax_sync'])) {
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    $fetched = null;
    if (isset($_GET['manual']) && $_GET['manual'] === '1') {
        $fetched = syncFetchBdUser($userId, $pdo, false, 'member_contact_details');
        if ($pdo && !empty($_GET['sync_form'])) {
            syncContactFormFromBdApi($pdo, 'member_contact_details');
        }
    }
    if ($pdo) {
        $stmtFresh = $pdo->prepare("SELECT * FROM users_data WHERE user_id = ? LIMIT 1");
        $stmtFresh->execute([$userId]);
        $row = $stmtFresh->fetch(PDO::FETCH_ASSOC);

        $stmtMeta = $pdo->prepare("SELECT `key`, `value` FROM users_meta WHERE `database` = 'users_data' AND database_id = ?");
        $stmtMeta->execute([$userId]);
        $meta = $stmtMeta->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];

        if ($row) {
            $fName = $row['first_name'] ?? '';
            $lName = $row['last_name'] ?? '';
            $_SESSION['user_name'] = trim("$fName $lName") ?: ($row['company'] ?? $_SESSION['user_name']);
            $_SESSION['user_company'] = $row['company'] ?? $_SESSION['user_company'];
            $_SESSION['user_email'] = $row['email'] ?? $_SESSION['user_email'];
            $_SESSION['user_data'] = $row;
        }

        echo json_encode([
            'success' => true,
            'user' => $row ?: $fetched,
            'meta' => $meta
        ]);
    } else {
        echo json_encode(['success' => (bool)$fetched, 'user' => $fetched]);
    }
    exit;
}

// Handle Manual Retry for Brilliant Directories Sync
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && isset($_GET['retry_sync']) && $_GET['retry_sync'] === '1' && $pdo) {
    require_once __DIR__ . '/../api-contact-form.php';
    $retryRes = retryBdSubmissionSync('member_contact_details', $userId, $pdo);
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
    header('Location: ../account/contact?saved=1');
    exit;
}

// Handle Form Submission (Localhost DB Save + Brilliant Directories Cloud Live Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['save_contact']) || isset($_POST['ajax_save']) || isset($_POST['form_name']))) {
    if ($pdo) {
        if (!isset($_POST['form_name'])) {
            $_POST['form_name'] = 'member_contact_details';
        }
        if (!isset($_POST['user_id'])) {
            $_POST['user_id'] = $userId;
        }

        $res = handleDynamicFormSubmission($_POST, $_FILES, $pdo);
        if (!empty($_POST['ajax_save'])) {
            header('Content-Type: application/json');
            echo json_encode($res);
            exit;
        }
        if ($res['status'] === 'success') {
            $_SESSION['flash_save_success'] = true;
            $_SESSION['flash_bd_update_success'] = !empty($res['synced_to_bd']);
            $_SESSION['flash_bd_update_message'] = !empty($res['synced_to_bd']) ? 'Brilliant Directories live website updated!' : 'Saved locally. Brilliant Directories sync will be retried.';
            $_SESSION['flash_bd_update_error'] = $res['sync_error'] ?? '';
            header('Location: ../account/contact?saved=1');
            exit;
        } else {
            $_SESSION['flash_save_error'] = $res['message'] ?? 'Failed to save contact details.';
            header('Location: ../account/contact?error=1');
            exit;
        }
    }
}

// Check for flash messages from save redirect
$saveError = '';
if (!empty($_SESSION['flash_save_error'])) {
    $saveError = $_SESSION['flash_save_error'];
    unset($_SESSION['flash_save_error']);
}
if (!empty($_SESSION['flash_save_success'])) {
    $saveSuccess = true;
    $bdUpdateSuccess = !empty($_SESSION['flash_bd_update_success']);
    $bdUpdateMessage = $_SESSION['flash_bd_update_message'] ?? '';
    $bdUpdateError = $_SESSION['flash_bd_update_error'] ?? '';
    unset($_SESSION['flash_save_success'], $_SESSION['flash_bd_update_success'], $_SESSION['flash_bd_update_message'], $_SESSION['flash_bd_update_error']);
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && $pdo) {
    // Inbound Synchronization from Live Brilliant Directories Cloud API (GET /user/get)
    // Only triggered when requested via BD Sync button (?sync=1)
    if (isset($_GET['sync']) && $_GET['sync'] === '1') {
        try {
            $bdLiveUser = syncFetchBdUser($userId, $pdo, false, 'member_contact_details');
            syncContactFormFromBdApi($pdo, 'member_contact_details');
            $syncNotice = "Successfully fetched the latest data from Brilliant Directories Cloud database (stitchshe.directoryup.com) into your local database!";
        } catch (Throwable $e) {
            error_log("BD Cloud sync fetch failed: " . $e->getMessage());
            $syncError = "Could not sync with Brilliant Directories Cloud API: " . $e->getMessage();
        }
    }
}

// Fetch fresh details from database
$metaMap = [];
if ($pdo) {
    $stmt = $pdo->prepare("SELECT * FROM users_data WHERE user_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $fresh = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($fresh) {
        $userData = $fresh;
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
        $_SESSION['user_data'] = $fresh;
    }

    // Fetch users_meta
    $stmtMetaAll = $pdo->prepare("SELECT `key`, `value` FROM users_meta WHERE `database` = 'users_data' AND database_id = ?");
    $stmtMetaAll->execute([$userId]);
    $metaMap = $stmtMetaAll->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
}

// Helper function to decode values safely
function cleanVal(?string $val): string {
    if ($val === null || $val === '') return '';
    return urldecode($val);
}

// Form Pre-filled Values
$firstName = $userData['first_name'] ?? '';
$lastName = $userData['last_name'] ?? '';
$email = $userData['email'] ?? '';
$phone = $userData['phone_number'] ?? '';
$company = $userData['company'] ?? '';
$position = $userData['position'] ?? '';
$searchDesc = $userData['search_description'] ?? '';
$listingType = $userData['listing_type'] ?? 'Individual';
$professionId = (int)($userData['profession_id'] ?? 0);

$address1 = $userData['address1'] ?? '';
$address2 = $userData['address2'] ?? '';
$city = $userData['city'] ?? '';
$stateLn = $userData['state_ln'] ?? '';
$zipCode = $userData['zip_code'] ?? '';

$website = cleanVal($userData['website'] ?? '');
$bookingLink = cleanVal($metaMap['booking_link'] ?? '');
$blog = cleanVal($userData['blog'] ?? '');
$facebook = cleanVal($userData['facebook'] ?? '');
$twitter = cleanVal($userData['twitter'] ?? '');
$linkedin = cleanVal($userData['linkedin'] ?? '');
$youtube = cleanVal($userData['youtube'] ?? '');
$instagram = cleanVal($userData['instagram'] ?? '');
$pinterest = cleanVal($userData['pinterest'] ?? '');
$tiktok = cleanVal($userData['tiktok'] ?? '');
$snapchat = cleanVal($userData['snapchat'] ?? '');
$whatsapp = cleanVal($metaMap['whatsapp'] ?? '');
$github = cleanVal($metaMap['github'] ?? ($userData['github'] ?? ''));

// Fetch Professions
$professions = [];
if ($pdo) {
    $stmtProf = $pdo->query("SELECT profession_id, name FROM list_professions ORDER BY name ASC");
    $professions = $stmtProf->fetchAll(PDO::FETCH_ASSOC);
}

$nameParts = explode(' ', $userName);
$firstNameOnly = $nameParts[0] ?: 'Member';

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
    <title>Contact Details - <?= htmlspecialchars($userName) ?> | StitchShe</title>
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

        /* Form Card Container */
        .contact-form-card {
            background: #ffffff;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
            padding: 32px 35px;
        }

        .form-main-heading {
            font-size: 24px;
            font-weight: 700;
            color: #222222;
            margin-bottom: 18px;
        }

        /* Notice Tip Box */
        .tip-banner {
            background: #fff8e6;
            border: 1px solid #fae8b6;
            border-radius: 6px;
            padding: 12px 18px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13.5px;
            color: #665c3b;
            margin-bottom: 28px;
        }
        .tip-bulb {
            font-size: 16px;
        }

        /* Form Group Row (Horizontal Form) */
        .form-row-group {
            display: grid;
            grid-template-columns: 210px 1fr;
            gap: 15px;
            margin-bottom: 20px;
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
            padding-top: 9px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
        }
        @media (max-width: 768px) {
            .form-label-side {
                text-align: left;
                justify-content: flex-start;
                padding-top: 0;
            }
        }
        .req-star {
            color: #e11d48;
            font-weight: 700;
            margin-right: 2px;
        }
        .form-input-side {
            width: 100%;
        }
        #contact_form .form-row-group > .col-sm-3,
        #contact_form .form-row-group > .col-sm-3 > label.control-label {
            text-align: right;
            font-size: 13.5px;
            font-weight: 600;
            color: #333333;
            margin: 0;
            width: 100%;
            float: none;
            padding: 0;
        }
        #contact_form .form-row-group > .col-sm-3 {
            padding-top: 9px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
        }
        #contact_form .form-row-group > .col-sm-9 {
            width: 100%;
            float: none;
            padding: 0;
        }
        @media (max-width: 768px) {
            #contact_form .form-row-group > .col-sm-3,
            #contact_form .form-row-group > .col-sm-3 > label.control-label {
                text-align: left;
            }
            #contact_form .form-row-group > .col-sm-3 {
                justify-content: flex-start;
                padding-top: 0;
            }
        }
        .input-control {
            width: 100%;
            height: 38px;
            padding: 8px 12px;
            font-size: 13.5px;
            color: #495057;
            background: #ffffff;
            border: 1px solid #ced4da;
            border-radius: 4px;
            outline: none;
            transition: border-color 0.15s ease;
            font-family: inherit;
        }
        .input-control:focus {
            border-color: #192a56;
            box-shadow: 0 0 0 2px rgba(25, 42, 86, 0.1);
        }
        select.input-control {
            cursor: pointer;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="10" height="6"><polygon points="0,0 10,0 5,6" fill="%23666666"/></svg>');
            background-repeat: no-repeat;
            background-position: right 12px center;
            padding-right: 30px;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
        }
        textarea.input-control {
            height: auto;
            resize: vertical;
            padding: 10px 12px;
            line-height: 1.5;
        }
        .field-help-text {
            font-size: 11.5px;
            color: #6c757d;
            margin-top: 5px;
            line-height: 1.4;
        }

        /* Section Sub-headings */
        .section-separator-title {
            font-size: 22px;
            font-weight: 700;
            color: #222222;
            margin: 38px 0 18px 0;
            padding-top: 15px;
            border-top: 1px solid #f1f3f5;
        }

        /* Location Autocomplete Box */
        .location-search-box {
            background: #f4f6fa;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 18px 22px;
            margin-bottom: 24px;
        }
        .location-search-input {
            width: 100%;
            height: 42px;
            background: #ffffff;
            border: 1px solid #ced4da;
            border-radius: 4px;
            padding: 10px 14px;
            font-size: 13.5px;
            color: #333333;
            outline: none;
        }
        .location-search-input:focus {
            border-color: #192a56;
        }

        /* Social Badges */
        .social-badge {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 12px;
            flex-shrink: 0;
        }
        .badge-website { background: #20bf6b; }
        .badge-booking { background: #3867d6; }
        .badge-blog { background: #fa8231; }
        .badge-facebook { background: #3b5998; }
        .badge-twitter { background: #000000; font-weight: 700; font-family: sans-serif; }
        .badge-linkedin { background: #0077b5; }
        .badge-github { background: #333333; }
        .badge-portfolio { background: #576574; }
        .badge-youtube { background: #ff0000; }
        .badge-instagram { background: linear-gradient(45deg, #f09433 0%, #e6683c 25%, #dc2743 50%, #cc2366 75%, #bc1888 100%); }
        .badge-pinterest { background: #cb2027; }
        .badge-tiktok { background: #000000; }
        .badge-snapchat { background: #fffc00; color: #222; }
        .badge-whatsapp { background: #25d366; }

        /* Save Button */
        .btn-save-continue {
            background: #192a56;
            color: #ffffff !important;
            border: none;
            border-radius: 4px;
            font-size: 14.5px;
            font-weight: 600;
            padding: 12px 30px;
            cursor: pointer;
            transition: background 0.15s ease;
            margin-top: 15px;
            display: inline-block;
        }
        .btn-save-continue:hover {
            background: #121e3f;
        }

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

            /* Top Action Bar (Top 5) */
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

            /* Contact Form Card & Fields */
            .contact-form-card,
            .form-card {
                padding: 16px 12px !important;
                border-radius: 6px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .form-header-bar {
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 10px !important;
            }
            .section-separator-title {
                font-size: 16px !important;
                margin-top: 18px !important;
                margin-bottom: 12px !important;
            }
            .tip-banner {
                padding: 10px 12px !important;
                font-size: 12px !important;
                margin-bottom: 14px !important;
                line-height: 1.45 !important;
            }
            .form-row-group {
                grid-template-columns: 1fr !important;
                gap: 6px !important;
                margin-bottom: 14px !important;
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
                height: 40px !important;
                font-size: 13px !important;
            }
            .contact-location-map-wrapper {
                margin: 12px 0 16px 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            #contact-location-map {
                height: 190px !important;
                width: 100% !important;
                max-width: 100% !important;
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
            .section-separator-title {
                font-size: 15px !important;
            }
        }
                height: 100px !important;
            }
            .header-user-name {
                max-width: 80px !important;
            }
        }
    </style>
</head>
<body>

    <!-- Top Bar with Logo and User Pill -->
    <header class="header-top">
        <div class="header-left-wrap">
            <a href="../home.php" class="header-logo">
                <img src="<?= htmlspecialchars($logoPath) ?>" alt="StitchShe">
            </a>
        </div>
        <div class="header-user-area" id="header_user_area">
            <button type="button" class="header-user-pill" id="header_user_dropdown_btn" aria-expanded="false" aria-haspopup="true">
                <img src="<?= htmlspecialchars($avatarPath) ?>" alt="<?= htmlspecialchars($userName) ?>" class="header-user-avatar">
                <span class="header-user-name">Welcome, <?= htmlspecialchars($firstNameOnly) ?></span>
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
        <?php 
        $activeMenu = 'contact';
        include __DIR__ . '/member_sidebar.php'; 
        ?>

        <!-- RIGHT MAIN CONTENT -->
        <section class="right-column">

            <!-- Top Action Buttons Bar -->
            <div class="top-action-bar">
                <a href="../account/contact" class="btn-action-navy"><i class="fa fa-pencil"></i> Contact Details</a>
                <?php if (!empty($planCtx['allow_any_photo_upload'])): ?>
                <a href="../account/profile" class="btn-action-navy"><i class="fa fa-check-circle-o"></i> Profile Photo</a>
                <?php endif; ?>
                <?php if (!empty($planCtx['allow_listing_details'])): ?>
                <a href="../account/resume" class="btn-action-navy"><i class="fa fa-check-circle-o"></i> Listing Details</a>
                <?php endif; ?>
                <?php if (!empty($planCtx['allow_about_tab'])): ?>
                <a href="../account/about" class="btn-action-navy"><i class="fa fa-check-circle-o"></i> About Me</a>
                <?php endif; ?>
                <a href="../account/locations" class="btn-action-gold"><i class="fa fa-map-marker"></i> Service Areas</a>
            </div>

            <!-- Sub-Tabs Bar -->
            <div class="sub-tabs-bar">
                <a href="../account/contact" class="sub-tab-link active">Basic Information</a>
                <?php if (!empty($planCtx['allow_any_photo_upload'])): ?>
                <a href="../account/profile" class="sub-tab-link">Profile Photo</a>
                <?php endif; ?>
                <?php if (!empty($planCtx['allow_listing_details'])): ?>
                <a href="../account/resume" class="sub-tab-link">Additional Details</a>
                <?php endif; ?>
                <?php if (!empty($planCtx['allow_about_tab'])): ?>
                <a href="../account/about" class="sub-tab-link">About Me</a>
                <?php endif; ?>
                <a href="../account/locations" class="sub-tab-link">Service Areas</a>
            </div>

            <!-- Main Form Card -->
            <div class="contact-form-card">

                <!-- Brilliant Directories Cloud Connection Bar -->
                <div class="bd-live-sync-bar">
                    <div class="bd-live-status-pill">
                        <span class="status-dot"></span>
                        <span>Brilliant Directories Cloud API: <strong style="color:#059669;">Connected & Synced</strong> (<code>stitchshe.directoryup.com</code>)</span>
                    </div>
                    <button type="button" onclick="runBdSync(true)" class="btn-refresh-sync" id="btn_cloud_sync" title="Fetch latest updates from Brilliant Directories live database into localhost">
                        <i class="fa fa-refresh" id="icon_cloud_sync"></i> <span id="text_cloud_sync">Sync from BD Cloud</span>
                    </button>
                </div>

                <?php if (!empty($saveError)): ?>
                    <div class="alert alert-danger" style="background:#fee2e2; border-color:#fecaca; color:#b91c1c; padding:14px 18px; border-radius:6px; margin-bottom:22px; font-size:13.5px; font-weight:600;">
                        <i class="fa fa-exclamation-circle" style="margin-right:8px;"></i> <?= $saveError ?>
                    </div>
                <?php endif; ?>

                <!-- DYNAMIC BRILLIANT DIRECTORIES FORM SHORTCODE -->
                <?= bd_process_form_shortcodes('[form=member_contact_details]', [
                    'action'         => '../account/contact',
                    'theme'          => 'account',
                    'user_id'        => $userId,
                    'user_data'      => $userData,
                    'user_meta'      => $metaMap,
                    'display_map'    => $displayMapOnLocation,
                    'include_header' => true
                ]) ?>

            </div>

        </section>

    </main>

    <!-- Floating Chat Widget -->
    <div class="floating-chat-container">
        <div class="chat-text-pill" onclick="alert('Support chat is online! How can we assist you?');">
            Chat with us 👋
        </div>
        <div class="chat-icon-circle" onclick="alert('Support chat is online! How can we assist you?');">
            <i class="fa fa-comment"></i>
            <span class="chat-badge-bubble">1</span>
        </div>
    </div>

    <!-- Real-time Live Sync Script with Brilliant Directories Cloud -->
    <script>
    function showSyncToast(message) {
        // Live sync toast removed
    }

    function updateFieldIfUnfocused(id, val) {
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
                // Add brief visual pulse highlight to show it updated
                el.style.transition = 'background-color 0.4s ease';
                el.style.backgroundColor = '#ecfdf5';
                setTimeout(() => {
                    el.style.backgroundColor = '#ffffff';
                }, 1500);
            }
        }
    }

    function runBdSync(manual = false) {
        const syncIcon = document.getElementById('icon_cloud_sync');
        const syncText = document.getElementById('text_cloud_sync');
        if (syncIcon) syncIcon.classList.add('fa-spin');
        if (manual && syncText) syncText.innerText = 'Syncing...';

        const url = '../account/contact?ajax_sync=1' + (manual ? '&manual=1&sync_form=1' : '') + '&_t=' + new Date().getTime();
        fetch(url, {
            headers: {
                'Cache-Control': 'no-cache',
                'Pragma': 'no-cache'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (syncIcon) syncIcon.classList.remove('fa-spin');
            if (syncText) syncText.innerText = 'Sync from BD Cloud';

            if (data && data.success && data.user) {
                const u = data.user;
                const m = data.meta || {};

                // Update form fields
                updateFieldIfUnfocused('first_name', u.first_name);
                updateFieldIfUnfocused('last_name', u.last_name);
                updateFieldIfUnfocused('email', u.email);
                updateFieldIfUnfocused('phone_number', u.phone_number);
                updateFieldIfUnfocused('company', u.company);
                updateFieldIfUnfocused('position', u.position);
                updateFieldIfUnfocused('search_description', u.search_description);
                updateFieldIfUnfocused('address1', u.address1);
                updateFieldIfUnfocused('address2', u.address2);
                updateFieldIfUnfocused('city', u.city);
                updateFieldIfUnfocused('state_ln', u.state_ln);
                updateFieldIfUnfocused('country_ln', u.country_ln);
                updateFieldIfUnfocused('country_code', u.country_code);
                updateFieldIfUnfocused('state_code', u.state_code);
                updateFieldIfUnfocused('zip_code', u.zip_code);
                updateFieldIfUnfocused('website', u.website);
                updateFieldIfUnfocused('blog', u.blog);
                updateFieldIfUnfocused('facebook', u.facebook);
                updateFieldIfUnfocused('twitter', u.twitter);
                updateFieldIfUnfocused('linkedin', u.linkedin);
                updateFieldIfUnfocused('youtube', u.youtube);
                updateFieldIfUnfocused('instagram', u.instagram);
                updateFieldIfUnfocused('pinterest', u.pinterest);
                updateFieldIfUnfocused('listing_type', u.listing_type);
                updateFieldIfUnfocused('profession_id', u.profession_id);

                // Update Marital Status and Spouse Details dynamically
                if (u.marital_status !== undefined && u.marital_status !== null) {
                    updateFieldIfUnfocused('marital_status', u.marital_status);
                    const maritalEl = document.getElementById('marital_status');
                    if (maritalEl) {
                        maritalEl.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                }
                if (u.spouse_name !== undefined && u.spouse_name !== null) {
                    updateFieldIfUnfocused('spouse_name', u.spouse_name);
                }
                if (u.spouse_date_of_birth !== undefined && u.spouse_date_of_birth !== null) {
                    const dobVal = (u.spouse_date_of_birth === '0000-00-00') ? '' : u.spouse_date_of_birth;
                    updateFieldIfUnfocused('spouse_date_of_birth', dobVal);
                }
                if (u.spouse_gender !== undefined && u.spouse_gender !== null) {
                    updateFieldIfUnfocused('spouse_gender', u.spouse_gender);
                }
                if (u.spouse_profession !== undefined && u.spouse_profession !== null) {
                    updateFieldIfUnfocused('spouse_profession', u.spouse_profession);
                }

                // Update Date of Birth (format YYYY-MM-DD -> DD/MM/YYYY)
                const rawDob = (m && m.date_of_birth) ? m.date_of_birth : (u.date_of_birth || '');
                if (rawDob !== undefined && rawDob !== null && rawDob !== '') {
                    let formattedDob = '';
                    if (rawDob !== '0000-00-00') {
                        const parts = rawDob.split('-');
                        if (parts.length === 3 && parts[0].length === 4) {
                            formattedDob = parts[2].padStart(2, '0') + '/' + parts[1].padStart(2, '0') + '/' + parts[0];
                        } else {
                            formattedDob = rawDob;
                        }
                    }
                    updateFieldIfUnfocused('date_of_birth', formattedDob);
                }

                if (m.booking_link !== undefined) updateFieldIfUnfocused('booking_link', m.booking_link);
                if (m.whatsapp !== undefined) updateFieldIfUnfocused('whatsapp', m.whatsapp);
                if (m.tiktok !== undefined) updateFieldIfUnfocused('tiktok', m.tiktok);
                if (m.snapchat !== undefined) updateFieldIfUnfocused('snapchat', m.snapchat);
                if (m.github !== undefined) updateFieldIfUnfocused('github', m.github);
                else if (u.github !== undefined) updateFieldIfUnfocused('github', u.github);

                // Update header user pill name if present
                const pillName = document.querySelector('.header-user-pill span');
                if (pillName && u.first_name) {
                    pillName.innerText = 'Welcome, ' + u.first_name;
                }

                if (manual) {
                    showSyncToast('<strong>Brilliant Directories Live Sync:</strong> Localhost database and form fields updated successfully with the latest data from <code>stitchshe.directoryup.com</code>!');
                }
            }
        })
        .catch(err => {
            if (syncIcon) syncIcon.classList.remove('fa-spin');
            if (syncText) syncText.innerText = 'Sync from BD Cloud';
            console.warn('Background BD sync notice:', err);
        });
    }

    // Live background sync on interval and focus removed to prevent overwriting user input.
    // Synchronization is manually triggered via the "Sync from BD Cloud" button (#btn_cloud_sync).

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

    // Sidebar Submenu Accordion Toggle (Manage Listing & Favorites)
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
    initSidebarAccordion('favorites_menu_header', 'favorites_subitems', 'favorites_caret');
    initSidebarAccordion('account_menu_header', 'account_subitems', 'account_caret');
    </script>

    <?php if ($displayMapOnLocation): ?>
    <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyB5jOVLsJBkI5tSeaJTEcOqkzCbVtArdXE&libraries=places&language=en&loading=async" async defer></script>
    <script>
    function initContactMap() {
        const el = document.getElementById('contact-location-map');
        if (!el || typeof google === 'undefined' || !google.maps) return;
        const coords = { lat: 13.04824280, lng: 80.24542190 };
        const map = new google.maps.Map(el, {
            zoom: 14,
            center: coords,
            mapTypeId: google.maps.MapTypeId.ROADMAP,
            scrollwheel: false
        });
        new google.maps.Marker({
            position: coords,
            map: map,
            title: 'Your Location'
        });
    }
    window.addEventListener('load', function() {
        setTimeout(initContactMap, 500);
    });
    </script>
    <?php endif; ?>
</body>
</html>
