<?php
// account/about.php - StitchShe Member About Me Editor (Pixel-Perfect Match to stitchshe.directoryup.com/account/about)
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
$showAboutTab = array_key_exists('allow_about_tab', $planCtx) ? (bool)$planCtx['allow_about_tab'] : true;
if (!$showAboutTab) {
    if (isset($_GET['ajax_sync']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'status' => 'error', 'message' => 'The About section is disabled for your membership plan (' . $planName . ').']);
        exit;
    }
    $_SESSION['account_flash_notice'] = 'The About Me section is disabled for your membership plan (' . $planName . ').';
    $siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '';
    header('Location: ' . ($siteBase !== '' ? $siteBase : '..') . '/account/home?disabled=about');
    exit;
}
$aboutFormSlug = !empty($planCtx['plan']['about_form']) ? trim((string)$planCtx['plan']['about_form']) : 'about';

// Dynamically load heading and help text from Form Builder shortcode
$aboutFormInfo = getBdFormHeaderAndTip('[form=' . $aboutFormSlug . ']', $pdo);
$aboutHeading = $aboutFormInfo['heading'] ?? 'Write about you and your company';
$aboutHelpText = $aboutFormInfo['help_text'] ?? 'Include additional details about your specialties';

// AJAX Cloud Sync Endpoint (real-time background sync when switching tabs or clicking sync)
if (isset($_GET['ajax_sync'])) {
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    $fetched = syncFetchBdUser($userId, $pdo, false, 'about');
    if ($pdo && (!empty($_GET['sync_form']) || (isset($_GET['manual']) && $_GET['manual'] === '1'))) {
        syncContactFormFromBdApi($pdo, 'about');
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
            $_SESSION['user_data'] = array_merge($_SESSION['user_data'] ?? [], $row);
        }

        echo json_encode([
            'success' => true,
            'user' => $row ?: $fetched,
            'meta' => $meta ?: [],
            'sync_status' => $meta['sync_status'] ?? ($row ? 'synced' : 'pending')
        ]);
    } else {
        echo json_encode(['success' => (bool)$fetched, 'user' => $fetched]);
    }
    exit;
}

// Handle Manual Retry for Brilliant Directories Sync
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && isset($_GET['retry_sync']) && $_GET['retry_sync'] === '1' && $pdo) {
    require_once __DIR__ . '/../api-contact-form.php';
    $retryRes = retryBdSubmissionSync('about', $userId, $pdo);
    if (!empty($retryRes['synced'])) {
        $_SESSION['flash_save_success'] = true;
        $_SESSION['flash_bd_update_success'] = true;
        $_SESSION['flash_bd_update_message'] = 'Brilliant Directories live website updated successfully on retry!';
    } else {
        $_SESSION['flash_save_success'] = true;
        $_SESSION['flash_bd_update_success'] = false;
        $_SESSION['flash_bd_update_message'] = 'Local data is retained, but Brilliant Directories retry failed.';
        $_SESSION['flash_bd_update_error'] = $retryRes['message'] ?? 'Retry failed';
    }
    header('Location: ../account/about?saved=1');
    exit;
}

// Handle Form Submission (Localhost DB Save + Brilliant Directories Cloud Live Update)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (isset($_POST['save_about']) || isset($_POST['ajax_save']) || (isset($_POST['form_name']) && $_POST['form_name'] === 'about'))) {
    if ($pdo) {
        if (!isset($_POST['form_name'])) {
            $_POST['form_name'] = 'about';
        }
        if (!isset($_POST['user_id'])) {
            $_POST['user_id'] = $userId;
        }

        $res = handleDynamicFormSubmission($_POST, $_FILES, $pdo);
        if ($res['status'] === 'success') {
            if (isset($_POST['ajax_save'])) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => 'About Me updated and synchronized successfully!',
                    'bd_success' => !empty($res['synced_to_bd']),
                    'bd_message' => !empty($res['synced_to_bd']) ? 'Brilliant Directories live website updated!' : 'Saved locally. Brilliant Directories sync failed or will be retried.',
                    'bd_error' => $res['sync_error'] ?? ''
                ]);
                exit;
            }
            $_SESSION['flash_save_success'] = true;
            $_SESSION['flash_bd_update_success'] = !empty($res['synced_to_bd']);
            $_SESSION['flash_bd_update_message'] = !empty($res['synced_to_bd']) ? 'Brilliant Directories live website updated!' : 'Saved locally, but Brilliant Directories live update failed.';
            $_SESSION['flash_bd_update_error'] = $res['sync_error'] ?? '';
            header('Location: ../account/about?saved=1');
            exit;
        } else {
            if (isset($_POST['ajax_save'])) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $res['message'] ?? 'Failed to save about details.']);
                exit;
            }
            $_SESSION['flash_save_error'] = $res['message'] ?? 'Failed to save about details.';
            header('Location: ../account/about?error=1');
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
        $bdLiveUser = syncFetchBdUser($userId, $pdo, false, 'about');
        if (isset($_GET['sync']) && $_GET['sync'] === '1') {
            syncContactFormFromBdApi($pdo, 'about');
            $syncNotice = "Successfully fetched the latest data and form configuration from Brilliant Directories Cloud database (stitchshe.directoryup.com) into your local database!";
        }
    } catch (Throwable $e) {
        error_log("BD Cloud sync fetch failed: " . $e->getMessage());
        $syncError = "Could not sync with Brilliant Directories Cloud API: " . $e->getMessage();
    }
}

// Fetch fresh details from database
if ($pdo) {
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

// Extract first name for "Welcome, Kavitha"
$nameParts = explode(' ', $userName);
$firstName = $nameParts[0] ?: 'Member';

// Fetch user metadata from local DB
$metaMap = [];
if ($pdo) {
    $stmtM = $pdo->prepare("SELECT `key`, `value` FROM users_meta WHERE `database` = 'users_data' AND database_id = ?");
    $stmtM->execute([$userId]);
    $metaMap = $stmtM->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
}

// Current About Me content
$aboutMeContent = $userData['about_me'] ?? '';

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
    <title><?= htmlspecialchars($aboutHeading) ?> - <?= htmlspecialchars($userName) ?> | StitchShe</title>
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

        /* Main About Me Card */
        .about-card {
            background: #ffffff;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
            padding: 32px 35px;
        }
        .about-heading {
            font-size: 24px;
            font-weight: 700;
            color: #222222;
            margin-bottom: 16px;
        }

        /* Yellow Tip Box (Exact match to Image 2) */
        .tip-callout-box {
            background: #fffdf5;
            border: 1px solid #fef3c7;
            border-radius: 4px;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            color: #78350f;
            margin-bottom: 22px;
        }
        .tip-callout-icon {
            font-size: 16px;
            color: #d97706;
        }

        /* Editor Wrapper */
        .editor-container {
            border: 1px solid #d1d5db;
            border-radius: 4px;
            overflow: hidden;
            background: #ffffff;
        }

        /* Main Toolbar Row */
        .editor-toolbar {
            background: #ffffff;
            border-bottom: 1px solid #e5e7eb;
            padding: 8px 14px;
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            user-select: none;
        }
        .tb-btn {
            background: transparent;
            border: none;
            color: #4b5563;
            cursor: pointer;
            padding: 4px 6px;
            border-radius: 3px;
            font-size: 13.5px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.12s ease;
        }
        .tb-btn:hover {
            background: #f3f4f6;
            color: #111827;
        }
        .tb-btn.active {
            background: #e2e8f0;
            color: #192a56;
        }
        .tb-text-icon {
            font-weight: 700;
            font-family: inherit;
        }
        .tb-divider {
            width: 1px;
            height: 18px;
            background: #e5e7eb;
            margin: 0 2px;
        }

        /* Sub-toolbar / Code View Toggle Row */
        .editor-sub-toolbar {
            background: #fafafa;
            border-bottom: 1px solid #e5e7eb;
            padding: 5px 14px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .btn-code-toggle {
            background: #e2e8f0;
            border: 1px solid #cbd5e1;
            border-radius: 3px;
            padding: 3px 8px;
            font-size: 12px;
            font-weight: 700;
            color: #192a56;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.15s ease;
        }
        .btn-code-toggle:hover {
            background: #cbd5e1;
        }
        .btn-sub-action {
            background: transparent;
            border: none;
            color: #6b7280;
            cursor: pointer;
            font-size: 13px;
            padding: 3px 6px;
            border-radius: 3px;
        }
        .btn-sub-action:hover {
            background: #e5e7eb;
            color: #111827;
        }

        /* Code Editor Frame with Line Numbers */
        .editor-frame {
            display: flex;
            min-height: 460px;
            max-height: 580px;
            overflow: hidden;
            position: relative;
            background: #ffffff;
        }
        .line-numbers-col {
            background: #ffffff;
            border-right: 1px solid #f1f3f5;
            padding: 12px 10px 12px 12px;
            text-align: right;
            color: #9ca3af;
            font-family: 'Courier New', Consolas, Monaco, monospace;
            font-size: 13px;
            line-height: 1.6;
            user-select: none;
            min-width: 36px;
            overflow-y: hidden;
            white-space: pre;
        }
        .code-textarea {
            flex: 1;
            border: none;
            outline: none;
            padding: 12px 16px;
            font-family: 'Courier New', Consolas, Monaco, monospace;
            font-size: 13px;
            line-height: 1.6;
            color: #1f2937;
            background: #ffffff;
            resize: none;
            white-space: pre;
            overflow-x: auto;
            overflow-y: auto;
            tab-size: 4;
        }
        .visual-preview-frame {
            display: block;
            flex: 1;
            padding: 20px 24px;
            overflow-y: auto;
            min-height: 460px;
            max-height: 580px;
            background: #ffffff;
            outline: none;
        }

        /* Clipboard Hint (Exact match to Image 2) */
        .clipboard-instruction {
            color: #6b7280;
            font-size: 12px;
            margin-top: 8px;
            margin-bottom: 22px;
        }

        /* Full Width Save & Continue Button */
        .btn-save-full {
            width: 100% !important;
            background: #192a56 !important;
            color: #ffffff !important;
            border: none !important;
            border-radius: 4px !important;
            padding: 13px 20px !important;
            font-size: 14.5px !important;
            font-weight: 700 !important;
            font-family: inherit !important;
            cursor: pointer;
            transition: background 0.15s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        .btn-save-full:hover {
            background: #121e3f !important;
        }

        /* Dynamic Form Fields (Configured in Form Builder) */
        .form-row-group {
            margin-bottom: 22px;
        }
        .form-label {
            display: block;
            font-weight: 600;
            font-size: 13.5px;
            margin-bottom: 6px;
            color: #222222;
        }
        .req-star {
            color: #dc2626;
        }
        .field-help-text {
            font-size: 12px;
            color: #6b7280;
            margin-top: 4px;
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

        /* Warning / Partial Sync Alert */
        .save-alert-warning {
            background: #fffbeb;
            color: #92400e;
            border: 1px solid #fde68a;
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

            /* Form Card & Editor */
            .form-card,
            .about-card {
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
            .editor-container {
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
                overflow: hidden !important;
            }
            .editor-toolbar {
                display: flex !important;
                flex-wrap: wrap !important;
                gap: 4px !important;
                padding: 6px 8px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .tb-btn {
                padding: 5px 8px !important;
                font-size: 12px !important;
            }
            .editor-content {
                min-height: 200px !important;
                padding: 10px 12px !important;
                font-size: 13.5px !important;
                line-height: 1.5 !important;
                width: 100% !important;
                box-sizing: border-box !important;
                word-break: break-word !important;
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
                <span class="header-user-name">Welcome, <?= htmlspecialchars($firstName) ?></span>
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
        $activeMenu = 'about';
        include __DIR__ . '/member_sidebar.php'; 
        ?>

        <!-- Right Column: <?= htmlspecialchars($aboutHeading) ?> -->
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
                <a href="../account/resume" class="btn-action-navy">
                    <i class="fa fa-check-circle"></i> Listing Details
                </a>
                <?php endif; ?>
                <?php if (!empty($planCtx['allow_about_tab'])): ?>
                <a href="../account/about" class="btn-action-navy active">
                    <i class="fa fa-pencil"></i> About Me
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
                <a href="../account/resume" class="sub-tab-link">Additional Details</a>
                <?php endif; ?>
                <?php if (!empty($planCtx['allow_about_tab'])): ?>
                <a href="../account/about" class="sub-tab-link active">About Me</a>
                <?php endif; ?>
                <a href="../account/locations" class="sub-tab-link">Service Areas</a>
            </div>

            <!-- Brilliant Directories Cloud Connection Bar -->
            <div class="bd-live-sync-bar">
                <div class="bd-live-status-pill">
                    <span class="status-dot"></span>
                    <span>Brilliant Directories Cloud API: <strong style="color:#059669;">Connected & Synced</strong> (<code>stitchshe.directoryup.com</code>)</span>
                </div>
                <button type="button" onclick="runBdAboutSync(true)" class="btn-refresh-sync" id="btn_cloud_sync" title="Fetch latest updates from Brilliant Directories live database into localhost">
                    <i class="fa fa-refresh" id="icon_cloud_sync"></i> <span id="text_cloud_sync">Sync from BD Cloud</span>
                </button>
            </div>

            <!-- Main Card Container -->
            <div class="about-card">
                <h1 class="about-heading"><?= htmlspecialchars($aboutHeading) ?></h1>

                <!-- Yellow Tip Callout -->
                <div class="tip-callout-box">
                    <i class="fa fa-lightbulb-o tip-callout-icon"></i>
                    <span><?= htmlspecialchars($aboutHelpText) ?></span>
                </div>

                <?php if (!$showAboutTab): ?>
                <div class="save-alert-error" style="display:block; margin-top:12px;">
                    The About section is disabled for your current membership plan (<?= htmlspecialchars($planName) ?>).
                </div>
                <?php else: ?>
                <!-- DYNAMIC BRILLIANT DIRECTORIES FORM SHORTCODE -->
                <?= renderBdFormShortcode('[form=' . $aboutFormSlug . ']', [
                    'action'         => '../account/about',
                    'theme'          => 'account_about',
                    'user_id'        => $userId,
                    'user_data'      => $userData,
                    'user_meta'      => $metaMap,
                    'include_header' => false
                ]) ?>
                <?php endif; ?>

            </div>

        </section>

    </main>

    <!-- Floating Chat Widget (Exact match to Image 2) -->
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
        const codeTextarea = document.getElementById('aboutMeCode');
        const lineNumbersGutter = document.getElementById('lineNumbersGutter');
        const visualPreview = document.getElementById('visualPreviewArea');
        const codeToggleBtn = document.getElementById('btnCodeToggle');
        let isCodeMode = false;

        // Update line numbers dynamically
        function updateLineNumbers() {
            if (!codeTextarea || !lineNumbersGutter) return;
            const text = codeTextarea.value;
            const lineCount = (text.split('\n')).length || 1;
            let numbersHtml = '';
            for (let i = 1; i <= lineCount; i++) {
                numbersHtml += i + '\n';
            }
            lineNumbersGutter.textContent = numbersHtml;
        }

        // Sync scroll of line numbers with textarea
        if (codeTextarea) {
            codeTextarea.addEventListener('scroll', function() {
                if (lineNumbersGutter) lineNumbersGutter.scrollTop = codeTextarea.scrollTop;
            });
            codeTextarea.addEventListener('input', function() {
                updateLineNumbers();
                if (isCodeMode && visualPreview) {
                    visualPreview.innerHTML = codeTextarea.value;
                }
            });
            codeTextarea.addEventListener('keyup', function() {
                updateLineNumbers();
                if (isCodeMode && visualPreview) {
                    visualPreview.innerHTML = codeTextarea.value;
                }
            });
        }

        // Sync visual preview edits to code textarea in real-time
        if (visualPreview) {
            visualPreview.addEventListener('input', function() {
                if (!isCodeMode && codeTextarea) {
                    codeTextarea.value = visualPreview.innerHTML;
                }
            });
            visualPreview.addEventListener('keyup', function() {
                if (!isCodeMode && codeTextarea) {
                    codeTextarea.value = visualPreview.innerHTML;
                }
            });
            visualPreview.addEventListener('paste', function() {
                setTimeout(function() {
                    if (!isCodeMode && codeTextarea) {
                        codeTextarea.value = visualPreview.innerHTML;
                    }
                }, 50);
            });
        }

        // Initialize line numbers on load
        updateLineNumbers();

        // Toggle between Code View and Visual Preview
        function toggleCodeView() {
            isCodeMode = !isCodeMode;
            if (isCodeMode) {
                // Switch to Code View
                if (visualPreview && codeTextarea) codeTextarea.value = visualPreview.innerHTML;
                if (codeTextarea) codeTextarea.style.display = 'block';
                if (lineNumbersGutter) lineNumbersGutter.style.display = 'block';
                if (visualPreview) visualPreview.style.display = 'none';
                if (codeToggleBtn) codeToggleBtn.classList.add('active');
                updateLineNumbers();
                showToast('Switched to HTML Source View');
            } else {
                // Switch to Visual View
                if (codeTextarea && visualPreview) visualPreview.innerHTML = codeTextarea.value;
                if (codeTextarea) codeTextarea.style.display = 'none';
                if (lineNumbersGutter) lineNumbersGutter.style.display = 'none';
                if (visualPreview) visualPreview.style.display = 'block';
                if (codeToggleBtn) codeToggleBtn.classList.remove('active');
                showToast('Switched to Visual Preview Mode');
            }
        }

        // Sync changes before form submit
        const aboutFormEl = document.getElementById('aboutMeForm');
        if (aboutFormEl) {
            aboutFormEl.addEventListener('submit', function() {
                if (!isCodeMode && codeTextarea && visualPreview) {
                    codeTextarea.value = visualPreview.innerHTML;
                } else if (isCodeMode && codeTextarea && visualPreview) {
                    visualPreview.innerHTML = codeTextarea.value;
                }
            });
        }

        // Basic formatting commands
        function execEditorCommand(command, value = null) {
            if (isCodeMode) {
                if (!codeTextarea) return;
                // Wrap selection in code textarea
                const start = codeTextarea.selectionStart;
                const end = codeTextarea.selectionEnd;
                const sel = codeTextarea.value.substring(start, end);
                let replacement = sel;

                if (command === 'bold') replacement = '<strong>' + sel + '</strong>';
                else if (command === 'italic') replacement = '<em>' + sel + '</em>';
                else if (command === 'underline') replacement = '<u>' + sel + '</u>';
                else if (command === 'formatBlock') replacement = '<p>' + sel + '</p>';
                else if (command === 'fontSize') replacement = '<span style="font-size:18px;">' + sel + '</span>';
                else if (command === 'foreColor') replacement = '<span style="color:#c0392b;">' + sel + '</span>';
                else if (command === 'justifyLeft') replacement = '<div style="text-align:left;">' + sel + '</div>';
                else if (command === 'justifyCenter') replacement = '<div style="text-align:center;">' + sel + '</div>';
                else if (command === 'insertUnorderedList') replacement = '<ul>\n  <li>' + sel + '</li>\n</ul>';
                else if (command === 'insertOrderedList') replacement = '<ol>\n  <li>' + sel + '</li>\n</ol>';
                else if (command === 'insertHorizontalRule') replacement = '<hr/>\n';
                else if (command === 'undo') { document.execCommand('undo'); return; }
                else if (command === 'redo') { document.execCommand('redo'); return; }

                codeTextarea.setRangeText(replacement, start, end, 'select');
                updateLineNumbers();
            } else {
                if (visualPreview) visualPreview.focus();
                if (command === 'bold') document.execCommand('bold', false, null);
                else if (command === 'italic') document.execCommand('italic', false, null);
                else if (command === 'underline') document.execCommand('underline', false, null);
                else if (command === 'fontSize') {
                    const size = prompt('Enter font size (1-7):', '4');
                    if (size) document.execCommand('fontSize', false, size);
                }
                else if (command === 'foreColor') {
                    const color = prompt('Enter color hex or name (e.g. #c0392b):', '#c0392b');
                    if (color) document.execCommand('foreColor', false, color);
                }
                else if (command === 'formatBlock') document.execCommand('formatBlock', false, '<p>');
                else if (command === 'justifyLeft') document.execCommand('justifyLeft', false, null);
                else if (command === 'justifyCenter') document.execCommand('justifyCenter', false, null);
                else if (command === 'insertUnorderedList') document.execCommand('insertUnorderedList', false, null);
                else if (command === 'insertOrderedList') document.execCommand('insertOrderedList', false, null);
                else if (command === 'insertHorizontalRule') document.execCommand('insertHorizontalRule', false, null);
                else if (command === 'undo') document.execCommand('undo', false, null);
                else if (command === 'redo') document.execCommand('redo', false, null);

                if (codeTextarea && visualPreview) {
                    codeTextarea.value = visualPreview.innerHTML;
                }
            }
        }

        function insertLink() {
            const url = prompt('Enter URL:', 'https://');
            if (url) {
                if (isCodeMode) {
                    const start = codeTextarea.selectionStart;
                    const end = codeTextarea.selectionEnd;
                    const sel = codeTextarea.value.substring(start, end) || 'Link Text';
                    codeTextarea.setRangeText(`<a href="${url}" target="_blank">${sel}</a>`, start, end, 'select');
                    updateLineNumbers();
                } else {
                    if (visualPreview) visualPreview.focus();
                    document.execCommand('createLink', false, url);
                    if (codeTextarea && visualPreview) codeTextarea.value = visualPreview.innerHTML;
                }
            }
        }

        function insertImage() {
            const url = prompt('Enter Image URL:', 'https://stitchshe.directoryup.com/images/banner.png');
            if (url) {
                if (isCodeMode) {
                    const start = codeTextarea.selectionStart;
                    codeTextarea.setRangeText(`<img src="${url}" alt="Image" style="max-width:100%; height:auto;"/>\n`, start, start, 'end');
                    updateLineNumbers();
                } else {
                    if (visualPreview) visualPreview.focus();
                    document.execCommand('insertImage', false, url);
                    if (codeTextarea && visualPreview) codeTextarea.value = visualPreview.innerHTML;
                }
            }
        }

        function insertVideo() {
            const url = prompt('Enter YouTube/Vimeo embed URL:', 'https://www.youtube.com/embed/');
            if (url) {
                const iframeHtml = `<iframe width="560" height="315" src="${url}" frameborder="0" allowfullscreen></iframe>\n`;
                if (isCodeMode) {
                    const start = codeTextarea.selectionStart;
                    codeTextarea.setRangeText(iframeHtml, start, start, 'end');
                    updateLineNumbers();
                } else {
                    if (visualPreview) visualPreview.focus();
                    document.execCommand('insertHTML', false, iframeHtml);
                    if (codeTextarea && visualPreview) codeTextarea.value = visualPreview.innerHTML;
                }
            }
        }

        function insertTable() {
            const tableHtml = `<table border="1" cellpadding="8" style="border-collapse:collapse; width:100%; margin:15px 0;">\n  <thead>\n    <tr><th>Header 1</th><th>Header 2</th></tr>\n  </thead>\n  <tbody>\n    <tr><td>Content 1</td><td>Content 2</td></tr>\n  </tbody>\n</table>\n`;
            if (isCodeMode) {
                const start = codeTextarea.selectionStart;
                codeTextarea.setRangeText(tableHtml, start, start, 'end');
                updateLineNumbers();
            } else {
                if (visualPreview) visualPreview.focus();
                document.execCommand('insertHTML', false, tableHtml);
                if (codeTextarea && visualPreview) codeTextarea.value = visualPreview.innerHTML;
            }
        }

        function openSharePrompt() {
            const shareUrl = 'https://stitchshe.directoryup.com/<?= htmlspecialchars($userFilename) ?>';
            prompt('Public Listing Share URL:', shareUrl);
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

        // Mobile sidebar toggle
        function toggleMobileSidebar() {
            const sidebar = document.getElementById('sidebarContainer');
            if (sidebar) {
                sidebar.style.display = (sidebar.style.display === 'block') ? 'none' : 'block';
            }
        }

        // Support chat opener
        function openChatSupport() {
            alert('Support chat is online! How can we assist you with your About Me content?');
        }

        // Real-time Brilliant Directories Cloud Synchronization
        function updateAboutFieldIfUnfocused(val) {
            if (val === undefined || val === null) return;
            const codeEl = document.getElementById('aboutMeCode');
            const visualEl = document.getElementById('visualPreviewArea');
            if (codeEl && document.activeElement !== codeEl && document.activeElement !== visualEl) {
                let cleanVal = String(val);
                if (codeEl.value !== cleanVal) {
                    codeEl.value = cleanVal;
                    if (visualEl) visualEl.innerHTML = cleanVal;
                    updateLineNumbers();

                    // Visual pulse highlight
                    codeEl.style.transition = 'background-color 0.4s ease';
                    codeEl.style.backgroundColor = '#ecfdf5';
                    setTimeout(() => {
                        codeEl.style.backgroundColor = '#ffffff';
                    }, 1500);
                }
            }
        }

        function showSyncToast(htmlMsg) {
            // Live sync toast removed
        }

        function runBdAboutSync(manual = false) {
            const syncIcon = document.getElementById('icon_cloud_sync');
            const syncText = document.getElementById('text_cloud_sync');
            if (syncIcon) syncIcon.classList.add('fa-spin');
            if (manual && syncText) syncText.innerText = 'Syncing...';

            fetch('../account/about?ajax_sync=1&_t=' + new Date().getTime(), {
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

                    // Update About Me editor content
                    updateAboutFieldIfUnfocused(u.about_me);

                    // Dynamically update any other form fields in the About form
                    const meta = data.meta || {};
                    const formInputs = document.querySelectorAll('#aboutMeForm input, #aboutMeForm textarea, #aboutMeForm select');
                    formInputs.forEach(input => {
                        const name = input.name;
                        if (name && name !== 'about_me' && !['save_about', 'form_name', 'form_id', 'user_id', 'action'].includes(name)) {
                            const val = (u[name] !== undefined) ? u[name] : (meta[name] !== undefined ? meta[name] : null);
                            if (val !== null && document.activeElement !== input) {
                                if (input.type === 'checkbox') {
                                    input.checked = (val == '1' || val === true);
                                } else if (input.type === 'radio') {
                                    if (input.value == val) input.checked = true;
                                } else {
                                    input.value = val;
                                }
                            }
                        }
                    });

                    // Update header user pill name if changed
                    const pillName = document.querySelector('.header-user-name');
                    if (pillName && u.first_name) {
                        pillName.innerText = 'Welcome, ' + u.first_name;
                    }

                    if (manual) {
                        showSyncToast('<strong>Brilliant Directories Live Sync:</strong> Localhost database and About Me editor updated successfully from <code>stitchshe.directoryup.com</code>!');
                    }
                }
            })
            .catch(err => {
                if (syncIcon) syncIcon.classList.remove('fa-spin');
                if (syncText) syncText.innerText = 'Sync from BD Cloud';
                console.warn('Background BD about sync notice:', err);
            });
        }

        // Auto-sync when switching back to the localhost browser tab
        window.addEventListener('focus', function() {
            runBdAboutSync(false);
        });

        // Periodic background sync every 15 seconds
        setInterval(function() {
            runBdAboutSync(false);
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
