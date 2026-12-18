<?php
// account/profile.php - StitchShe Member Profile Photo & Logo Uploads (Pixel-Perfect Match to stitchshe.directoryup.com/account/profile)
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

$pdo = getDbConnection();
$planName = 'Standard Member';
$userFilename = '';
$actionMessage = '';
$defaultAvatarPlaceholder = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 120 120'%3E%3Ccircle cx='60' cy='60' r='60' fill='%23e2e8f0'/%3E%3Ccircle cx='60' cy='46' r='20' fill='%2394a3b8'/%3E%3Cpath d='M24 102c5-19 19-29 36-29s31 10 36 29' fill='%2394a3b8'/%3E%3C/svg%3E";
$defaultLogoPlaceholder = '../images/logo-1790645318-9085.png';
$planCtx = $pdo ? bd_get_member_plan_context($userId, $pdo) : [];
if (!empty($planCtx['plan_name'])) {
    $planName = $planCtx['plan_name'];
}
$allowProfilePhoto = array_key_exists('allow_profile_photo', $planCtx) ? (bool)$planCtx['allow_profile_photo'] : true;
$allowLogoUpload   = array_key_exists('allow_logo_upload', $planCtx)   ? (bool)$planCtx['allow_logo_upload']   : true;
$allowCoverPhoto   = array_key_exists('allow_cover_photo', $planCtx)   ? (bool)$planCtx['allow_cover_photo']   : true;
$allowAnyPhotoUpload = ($allowProfilePhoto || $allowLogoUpload);

// Both settings must be NO to completely block access to Profile Photo tab
if (!$allowAnyPhotoUpload) {
    if (isset($_POST['ajax_action']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Profile photo and logo uploads are disabled for your membership plan (' . $planName . ').']);
        exit;
    }
    $_SESSION['account_flash_notice'] = 'Photo and logo uploads are disabled for your membership plan (' . $planName . ').';
    $siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '';
    header('Location: ' . ($siteBase !== '' ? $siteBase : '..') . '/account/home?disabled=profile');
    exit;
}

// Enforce synchronized Membership Plan photo permissions on upload actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    $reqAction = (string)$_POST['ajax_action'];
    if ($reqAction === 'save_profile_photo' && !$allowProfilePhoto) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Profile photo uploads are not enabled for your membership plan (' . $planName . ').']);
        exit;
    }
    if ($reqAction === 'save_profile_logo' && !$allowLogoUpload) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Profile logo uploads are not enabled for your membership plan (' . $planName . ').']);
        exit;
    }
    if ($reqAction === 'save_profile_cover' && !$allowCoverPhoto) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Cover photo uploads are not enabled for your membership plan (' . $planName . ').']);
        exit;
    }
}

// Auto-sync photos from Brilliant Directories API if initial page load (GET request)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && function_exists('syncFetchBdPhotos') && $pdo) {
    @syncFetchBdPhotos($userId, $pdo);
}

// ----------------------------------------------------
// AJAX HANDLERS (Two-Way Sync with Brilliant Directories API)
// ----------------------------------------------------

// 1. AJAX Manual Sync from BD API
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action']) && $_POST['ajax_action'] === 'sync_bd_photos') {
    header('Content-Type: application/json; charset=utf-8');
    $syncRes = function_exists('syncFetchBdPhotos') ? syncFetchBdPhotos($userId, $pdo) : ['success' => false, 'message' => 'Sync function not found'];
    echo json_encode($syncRes);
    exit;
}

// 2. AJAX Delete Profile Photo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action']) && $_POST['ajax_action'] === 'delete_profile_photo') {
    header('Content-Type: application/json; charset=utf-8');
    if (function_exists('syncDeleteBdPhotosByType')) {
        syncDeleteBdPhotosByType($userId, 'photo', $pdo);
    }
    echo json_encode([
        'success'       => true,
        'message'       => 'Profile photo deleted from Localhost and Brilliant Directories successfully!',
        'default_photo' => $defaultAvatarPlaceholder
    ]);
    exit;
}

// 3. AJAX Delete Profile Logo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action']) && $_POST['ajax_action'] === 'delete_profile_logo') {
    header('Content-Type: application/json; charset=utf-8');
    if (function_exists('syncDeleteBdPhotosByType')) {
        syncDeleteBdPhotosByType($userId, 'logo', $pdo);
    }
    echo json_encode([
        'success'      => true,
        'message'      => 'Profile logo deleted from Localhost and Brilliant Directories successfully!',
        'default_logo' => $defaultLogoPlaceholder
    ]);
    exit;
}

// 4. AJAX Delete Profile Cover Photo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action']) && $_POST['ajax_action'] === 'delete_profile_cover') {
    header('Content-Type: application/json; charset=utf-8');
    if (function_exists('syncDeleteBdPhotosByType')) {
        syncDeleteBdPhotosByType($userId, 'cover_photo', $pdo);
    }
    echo json_encode([
        'success' => true,
        'message' => 'Profile cover photo deleted from Localhost and Brilliant Directories successfully!'
    ]);
    exit;
}

// 5. AJAX Photo Crop & Save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action']) && $_POST['ajax_action'] === 'save_profile_photo') {
    header('Content-Type: application/json; charset=utf-8');

    $photoData = $_POST['photo_data'] ?? '';
    if (empty($photoData)) {
        echo json_encode(['success' => false, 'message' => 'No image data received.']);
        exit;
    }

    if (preg_match('/^data:image\/(\w+);base64,/', $photoData, $matches)) {
        $photoData = substr($photoData, strpos($photoData, ',') + 1);
    }

    $binaryData = base64_decode($photoData);
    if (!$binaryData) {
        echo json_encode(['success' => false, 'message' => 'Invalid image base64 data.']);
        exit;
    }

    $dir = __DIR__ . '/../pictures/profile';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    $randNum = rand(100, 999);
    $filename = "pimage-{$userId}-{$randNum}-photo.webp";
    $fullPath = $dir . '/' . $filename;

    if (file_put_contents($fullPath, $binaryData) === false) {
        echo json_encode(['success' => false, 'message' => 'Could not save file to disk.']);
        exit;
    }

    $now = date('YmdHis');
    $existingPid = 0;
    if ($pdo) {
        try {
            $stmtEx = $pdo->prepare("SELECT photo_id FROM users_photo WHERE user_id = ? AND type = 'photo' ORDER BY photo_id DESC LIMIT 1");
            $stmtEx->execute([$userId]);
            $existingPid = (int)$stmtEx->fetchColumn();
        } catch (Throwable $e) {}

        // Ensure users_photo has the local file immediately
        try {
            if ($existingPid > 0) {
                $stmtU = $pdo->prepare("UPDATE users_photo SET file = ?, compliant = 1, date_added = ? WHERE photo_id = ?");
                $stmtU->execute([$filename, $now, $existingPid]);
            } else {
                $stmtI = $pdo->prepare("INSERT INTO users_photo (user_id, file, type, compliant, date_added) VALUES (?, ?, 'photo', 1, ?)");
                $stmtI->execute([$userId, $filename, $now]);
                $existingPid = (int)$pdo->lastInsertId();
            }
        } catch (Throwable $e) {}
    }

    $bdPhotoId = $existingPid;

    // Sync to BD Cloud API with binary data for auto_image_import
    if (function_exists('syncSaveBdPhoto')) {
        $bdRes = syncSaveBdPhoto($userId, $filename, 'photo', $existingPid, $pdo, $binaryData);
        if (!empty($bdRes['filename'])) {
            $filename = $bdRes['filename'];
        }
        if (!empty($bdRes['photo_id'])) {
            $bdPhotoId = (int)$bdRes['photo_id'];
        }
    }

    echo json_encode([
        'success'     => true,
        'message'     => 'Profile photo updated and synced with Brilliant Directories!',
        'filename'    => $filename,
        'avatar_path' => '../pictures/profile/' . $filename . '?v=' . time()
    ]);
    exit;
}

// 6. AJAX Logo Crop & Save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action']) && $_POST['ajax_action'] === 'save_profile_logo') {
    header('Content-Type: application/json; charset=utf-8');

    $logoData = $_POST['logo_data'] ?? '';
    if (empty($logoData)) {
        echo json_encode(['success' => false, 'message' => 'No logo data received.']);
        exit;
    }

    if (preg_match('/^data:image\/(\w+);base64,/', $logoData, $matches)) {
        $logoData = substr($logoData, strpos($logoData, ',') + 1);
    }

    $binaryData = base64_decode($logoData);
    if (!$binaryData) {
        echo json_encode(['success' => false, 'message' => 'Invalid logo base64 data.']);
        exit;
    }

    $dir = __DIR__ . '/../logos/profile';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    $randNum = rand(100, 999);
    $filename = "limage-{$userId}-{$randNum}-photo.webp";
    $fullPath = $dir . '/' . $filename;

    if (file_put_contents($fullPath, $binaryData) === false) {
        echo json_encode(['success' => false, 'message' => 'Could not save logo file to disk.']);
        exit;
    }

    $now = date('YmdHis');
    $existingPid = 0;
    if ($pdo) {
        try {
            $stmtEx = $pdo->prepare("SELECT photo_id FROM users_photo WHERE user_id = ? AND type = 'logo' ORDER BY photo_id DESC LIMIT 1");
            $stmtEx->execute([$userId]);
            $existingPid = (int)$stmtEx->fetchColumn();
        } catch (Throwable $e) {}
    }

    $bdPhotoId = $existingPid;

    // Sync to BD Cloud API with binary data for auto_image_import
    if (function_exists('syncSaveBdPhoto')) {
        $bdRes = syncSaveBdPhoto($userId, $filename, 'logo', $existingPid, $pdo, $binaryData);
        if (!empty($bdRes['filename'])) {
            $filename = $bdRes['filename'];
        }
        if (!empty($bdRes['photo_id'])) {
            $bdPhotoId = (int)$bdRes['photo_id'];
        }
    }

    echo json_encode([
        'success'   => true,
        'message'   => 'Profile logo updated and synced with Brilliant Directories!',
        'filename'  => $filename,
        'logo_path' => '../logos/profile/' . $filename . '?v=' . time()
    ]);
    exit;
}

// 7. AJAX Cover Photo Crop & Save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action']) && $_POST['ajax_action'] === 'save_profile_cover') {
    header('Content-Type: application/json; charset=utf-8');

    $coverData = $_POST['cover_data'] ?? '';
    if (empty($coverData)) {
        echo json_encode(['success' => false, 'message' => 'No cover photo data received.']);
        exit;
    }

    if (preg_match('/^data:image\/(\w+);base64,/', $coverData, $matches)) {
        $coverData = substr($coverData, strpos($coverData, ',') + 1);
    }

    $binaryData = base64_decode($coverData);
    if (!$binaryData) {
        echo json_encode(['success' => false, 'message' => 'Invalid cover image base64 data.']);
        exit;
    }

    $coverDir = __DIR__ . '/../covers/profile';
    $legacyDir = __DIR__ . '/../pictures/cover';
    $profileDir = __DIR__ . '/../pictures/profile';
    if (!is_dir($coverDir)) @mkdir($coverDir, 0777, true);
    if (!is_dir($legacyDir)) @mkdir($legacyDir, 0777, true);
    if (!is_dir($profileDir)) @mkdir($profileDir, 0777, true);

    $randNum = rand(100, 999);
    $filename = "cimage-{$userId}-{$randNum}-cover.webp";
    $fullPath = $coverDir . '/' . $filename;

    if (file_put_contents($fullPath, $binaryData) === false) {
        echo json_encode(['success' => false, 'message' => 'Could not save cover photo file to disk.']);
        exit;
    }
    @file_put_contents($legacyDir . '/' . $filename, $binaryData);
    @file_put_contents($profileDir . '/' . $filename, $binaryData);

    $now = date('YmdHis');
    $existingPid = 0;
    if ($pdo) {
        try {
            $stmtEx = $pdo->prepare("SELECT photo_id FROM users_photo WHERE user_id = ? AND type = 'cover_photo' ORDER BY photo_id DESC LIMIT 1");
            $stmtEx->execute([$userId]);
            $existingPid = (int)$stmtEx->fetchColumn();
        } catch (Throwable $e) {}
    }

    $bdPhotoId = $existingPid;

    // Sync to BD Cloud API with binary data for auto_image_import
    if (function_exists('syncSaveBdPhoto')) {
        $bdRes = syncSaveBdPhoto($userId, $filename, 'cover_photo', $existingPid, $pdo, $binaryData);
        if (!empty($bdRes['filename'])) {
            $filename = $bdRes['filename'];
        }
        if (!empty($bdRes['photo_id'])) {
            $bdPhotoId = (int)$bdRes['photo_id'];
        }
    }

    $coverRelPath = file_exists(__DIR__ . '/../covers/profile/' . $filename) 
        ? '../covers/profile/' . $filename 
        : '../pictures/cover/' . $filename;

    echo json_encode([
        'success'    => true,
        'message'    => 'Profile cover photo updated and synced with Brilliant Directories!',
        'filename'   => $filename,
        'cover_path' => $coverRelPath . '?v=' . time()
    ]);
    exit;
}

// Fallback HTML Form POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_photo'])) {
        if (function_exists('syncDeleteBdPhotosByType')) {
            syncDeleteBdPhotosByType($userId, 'photo', $pdo);
        }
        $actionMessage = 'Profile photo removed successfully.';
    } elseif (isset($_POST['delete_logo'])) {
        if (function_exists('syncDeleteBdPhotosByType')) {
            syncDeleteBdPhotosByType($userId, 'logo', $pdo);
        }
        $actionMessage = 'Profile logo removed successfully.';
    } elseif (isset($_POST['delete_cover'])) {
        if (function_exists('syncDeleteBdPhotosByType')) {
            syncDeleteBdPhotosByType($userId, 'cover_photo', $pdo);
        }
        $actionMessage = 'Cover photo removed successfully.';
    } elseif (isset($_POST['upload_cover'])) {
        $actionMessage = 'Cover photo uploaded successfully.';
    } elseif (isset($_POST['change_photo'])) {
        $actionMessage = 'Profile photo updated successfully.';
    } elseif (isset($_POST['change_logo'])) {
        $actionMessage = 'Profile logo updated successfully.';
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
    }
}

$nameParts = explode(' ', $userName);
$firstNameOnly = $nameParts[0] ?: 'Member';

// Profile Photo Path - Dynamic from database
$avatarFile = '';
if ($pdo) {
    $stmtP = $pdo->prepare("SELECT file FROM users_photo WHERE user_id = ? AND type = 'photo' ORDER BY photo_id DESC LIMIT 1");
    $stmtP->execute([$userId]);
    $avatarFile = $stmtP->fetchColumn() ?: '';
}

if (!empty($avatarFile) && file_exists(__DIR__ . '/../pictures/profile/' . $avatarFile)) {
    $avatarPath = '../pictures/profile/' . $avatarFile . '?v=' . filemtime(__DIR__ . '/../pictures/profile/' . $avatarFile);
} elseif (!empty($avatarFile)) {
    $avatarPath = 'https://stitchshe.directoryup.com/pictures/profile/' . $avatarFile;
} else {
    $avatarPath = $defaultAvatarPlaceholder;
}

// Logo Path - Dynamic from database
$logoFile = '';
if ($pdo) {
    $stmtL = $pdo->prepare("SELECT file FROM users_photo WHERE user_id = ? AND type = 'logo' ORDER BY photo_id DESC LIMIT 1");
    $stmtL->execute([$userId]);
    $logoFile = $stmtL->fetchColumn() ?: '';
}

if (!empty($logoFile) && file_exists(__DIR__ . '/../logos/profile/' . $logoFile)) {
    $logoImgPath = '../logos/profile/' . $logoFile . '?v=' . filemtime(__DIR__ . '/../logos/profile/' . $logoFile);
} elseif (!empty($logoFile)) {
    $logoImgPath = 'https://stitchshe.directoryup.com/logos/profile/' . $logoFile;
} else {
    $logoImgPath = $defaultLogoPlaceholder;
}

// Cover Photo Path - Dynamic from database
$coverFile = '';
if ($pdo) {
    $stmtC = $pdo->prepare("SELECT file FROM users_photo WHERE user_id = ? AND type = 'cover_photo' ORDER BY photo_id DESC LIMIT 1");
    $stmtC->execute([$userId]);
    $coverFile = $stmtC->fetchColumn() ?: '';
}

$coverImgPath = '';
if (!empty($coverFile)) {
    if (file_exists(__DIR__ . '/../covers/profile/' . $coverFile)) {
        $coverImgPath = '../covers/profile/' . $coverFile . '?v=' . filemtime(__DIR__ . '/../covers/profile/' . $coverFile);
    } elseif (file_exists(__DIR__ . '/../pictures/cover/' . $coverFile)) {
        $coverImgPath = '../pictures/cover/' . $coverFile . '?v=' . filemtime(__DIR__ . '/../pictures/cover/' . $coverFile);
    } elseif (file_exists(__DIR__ . '/../pictures/profile/' . $coverFile)) {
        $coverImgPath = '../pictures/profile/' . $coverFile . '?v=' . filemtime(__DIR__ . '/../pictures/profile/' . $coverFile);
    } else {
        $coverImgPath = 'https://stitchshe.directoryup.com/covers/profile/' . $coverFile;
    }
}

// Header Logo Path
$headerLogoPath = '../images/logo-1790645318-9085.png';
if (!file_exists(__DIR__ . '/' . $headerLogoPath)) {
    $headerLogoPath = 'https://stitchshe.directoryup.com/images/logo-1790645318-9085.png';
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
    <title>Profile Photo - <?= htmlspecialchars($userName) ?> | StitchShe</title>
    <link rel="icon" type="image/webp" href="https://stitchshe.directoryup.com/images/noun-de6eae-photo-9886-small.webp">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css">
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
        .btn-action-navy.active {
            background: #121e3f;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.2);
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

        /* Main Profile Photo Container Card */
        .profile-photo-container-card {
            background: #ffffff;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
            padding: 24px 28px;
        }

        /* Accepted Formats Notice Banner */
        .accepted-formats-banner {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 4px;
            padding: 10px 16px;
            color: #c0392b;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 24px;
        }

        /* Two-Column Photo Cards Grid */
        .photo-cards-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 22px;
            margin-bottom: 22px;
        }
        @media (max-width: 768px) {
            .photo-cards-grid {
                grid-template-columns: 1fr;
            }
        }

        .upload-inner-card {
            background: #ffffff;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 24px 20px;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        }
        .upload-card-title {
            color: #c0392b;
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 4px;
        }
        .upload-card-subtitle {
            color: #c0392b;
            font-size: 12px;
            font-weight: 500;
            margin-bottom: 18px;
        }
        .upload-preview-circle {
            width: 170px;
            height: 170px;
            border-radius: 50%;
            object-fit: cover;
            display: block;
            margin: 0 auto 20px auto;
            border: 4px solid #f1f3f5;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            background: #f8f9fa;
        }

        /* Buttons Row Inside Upload Cards */
        .upload-btn-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }
        .btn-change-red {
            background: #c0392b;
            color: #ffffff !important;
            border: none;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 600;
            padding: 8px 18px;
            cursor: pointer;
            transition: background 0.15s ease;
            text-decoration: none;
            display: inline-block;
        }
        .btn-change-red:hover {
            background: #a92f23;
        }
        .btn-delete-outline {
            background: #ffffff;
            color: #c0392b !important;
            border: 1px solid #c0392b;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 600;
            padding: 8px 18px;
            cursor: pointer;
            transition: all 0.15s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
        }
        .btn-delete-outline:hover {
            background: #fff5f5;
        }

        /* Full Width Cover Photo Card */
        .cover-photo-card {
            background: #ffffff;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 26px 20px;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
            margin-bottom: 25px;
        }
        .btn-upload-cover {
            background: #c0392b;
            color: #ffffff !important;
            border: none;
            border-radius: 4px;
            font-size: 13.5px;
            font-weight: 600;
            padding: 10px 24px;
            cursor: pointer;
            transition: background 0.15s ease;
            display: inline-block;
            text-decoration: none;
        }
        .btn-upload-cover:hover {
            background: #a92f23;
        }

        /* Bottom Full Width Action Button */
        .btn-continue-next {
            background: #192a56;
            color: #ffffff !important;
            font-size: 14.5px;
            font-weight: 600;
            padding: 13px 20px;
            border-radius: 4px;
            border: none;
            width: 100%;
            text-align: center;
            text-decoration: none;
            display: block;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .btn-continue-next:hover {
            background: #121e3f;
        }

        .save-alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            padding: 12px 18px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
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

        /* ================================================= */
        /* BRILLIANT DIRECTORIES PHOTO UPLOAD & CROPPER MODAL */
        /* ================================================= */
        .bd-modal-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0, 0, 0, 0.55);
            z-index: 10000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 15px;
            backdrop-filter: blur(2px);
        }
        .bd-modal-backdrop.active {
            display: flex;
        }
        .bd-photo-modal {
            background: #ffffff;
            border-radius: 6px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.45);
            width: 100%;
            max-width: 485px;
            overflow: hidden;
            position: relative;
            animation: bdModalSlideIn 0.22s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes bdModalSlideIn {
            from { opacity: 0; transform: translateY(-18px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .bd-modal-header {
            padding: 13px 20px;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #ffffff;
        }
        .bd-modal-title {
            color: #c0392b;
            font-size: 16.5px;
            font-weight: 600;
            margin: 0;
        }
        .bd-btn-cancel {
            background: #ffffff;
            border: 1px solid #ced4da;
            border-radius: 4px;
            color: #333333;
            font-size: 12px;
            font-weight: 600;
            padding: 5px 12px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: all 0.15s ease;
        }
        .bd-btn-cancel:hover {
            background: #f1f3f5;
            border-color: #adb5bd;
            color: #111111;
        }
        .btn-save-cropped-photo {
            background: #192a56;
            color: #ffffff !important;
            border: none;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 600;
            padding: 7px 18px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: background 0.15s ease;
        }
        .btn-save-cropped-photo:hover {
            background: #121e3f;
        }
        .btn-save-cropped-photo:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }
        .bd-modal-body {
            padding: 24px 22px;
        }
        .bd-choose-image-box {
            background: #192a56;
            border-radius: 8px;
            height: 180px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            position: relative;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(25, 42, 86, 0.25);
            transition: background 0.15s ease, transform 0.15s ease;
        }
        .bd-choose-image-box:hover {
            background: #132247;
            transform: translateY(-1px);
        }
        .bd-cloud-icon-svg {
            width: 32px;
            height: 32px;
            stroke: #ffffff;
            stroke-width: 2.2;
            display: block;
        }
        .image-preview-input-title {
            color: #ffffff;
            font-size: 23px;
            font-weight: 600;
            letter-spacing: -0.2px;
            user-select: none;
        }
        .bd-choose-image-box input[type="file"] {
            cursor: pointer;
            font-size: 20px;
            margin: 0;
            opacity: 0;
            padding: 0;
            position: absolute;
            right: 0;
            top: 0;
            width: 100%;
            height: 100%;
            z-index: 10;
        }
        /* Cropper Container */
        .cropper-container-wrapper {
            width: 100%;
            height: 390px;
            max-height: 56vh;
            background: #111111;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-radius: 4px;
        }
        .cropper-container-wrapper img {
            max-width: 100%;
            max-height: 100%;
            display: block;
        }
        .cropper-toolbar-wrap {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 14px;
        }
        .cropper-btn-group {
            background: #192a56;
            border-radius: 4px;
            display: inline-flex;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25);
        }
        .cropper-tool-btn {
            background: transparent;
            color: #ffffff;
            border: none;
            border-right: 1px solid rgba(255, 255, 255, 0.18);
            padding: 7px 15px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            line-height: 1.2;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background 0.15s ease;
            user-select: none;
        }
        .cropper-tool-btn:last-child {
            border-right: none;
        }
        .cropper-tool-btn:hover {
            background: rgba(255, 255, 255, 0.18);
        }
        /* Cover Modal Specific Styles */
        .bd-cover-modal {
            background: #ffffff;
            border-radius: 6px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.45);
            width: 100%;
            max-width: 780px;
            overflow: hidden;
            position: relative;
            animation: bdModalSlideIn 0.22s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .btn-stock-photos {
            background: #c0392b;
            color: #ffffff !important;
            border: none;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            padding: 6px 14px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s ease;
        }
        .btn-stock-photos:hover {
            background: #a93226;
        }
        .cover-preview-input-title {
            color: #ffffff;
            font-size: 23px;
            font-weight: 600;
            letter-spacing: -0.2px;
            user-select: none;
        }
        .cropper-cover-wrapper {
            width: 100%;
            height: 420px;
            max-height: 56vh;
            background: #2a2a2a;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-radius: 4px;
        }
        .cropper-cover-wrapper img {
            max-width: 100%;
            max-height: 100%;
            display: block;
        }
        .cropper-cover-toolbar {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 14px;
        }
        .cropper-cover-btn-group {
            background: #192a56;
            border-radius: 6px;
            display: inline-flex;
            padding: 4px 10px;
            gap: 14px;
        }
        .cropper-cover-tool-btn {
            background: transparent;
            border: none;
            color: #ffffff;
            font-size: 15px;
            cursor: pointer;
            padding: 4px 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: opacity 0.15s ease;
        }
        .cropper-cover-tool-btn:hover {
            opacity: 0.8;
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

            /* Profile Photo Cards & Panels */
            .profile-photo-container-card {
                padding: 16px 12px !important;
                border-radius: 6px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .photo-cards-grid {
                display: grid !important;
                grid-template-columns: 1fr !important;
                gap: 14px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .upload-inner-card {
                padding: 16px 12px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .upload-card-title {
                font-size: 14px !important;
            }
            .upload-card-subtitle {
                font-size: 12px !important;
                line-height: 1.4 !important;
            }
            .upload-preview-circle {
                width: 130px !important;
                height: 130px !important;
                margin: 0 auto 12px !important;
            }
            .upload-btn-row {
                display: flex !important;
                flex-direction: column !important;
                gap: 8px !important;
                width: 100% !important;
            }
            .btn-change-red,
            .btn-delete-outline {
                width: 100% !important;
                justify-content: center !important;
                text-align: center !important;
                font-size: 12.5px !important;
                padding: 8px 12px !important;
                box-sizing: border-box !important;
            }

            /* Cover Photo Card */
            .cover-photo-card {
                padding: 16px 12px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .cover-photo-preview {
                max-height: 130px !important;
                width: 100% !important;
                object-fit: cover !important;
            }

            /* Modal Cropper */
            .modal-cropper-dialog {
                width: 95vw !important;
                max-width: 95vw !important;
                margin: 10px auto !important;
            }
            .cropper-img-box {
                max-height: 45vh !important;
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
            .upload-card-title {
                font-size: 13.5px !important;
            }
        }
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
                <img src="<?= htmlspecialchars($headerLogoPath) ?>" alt="StitchShe">
            </a>
        </div>
        <div class="header-user-area" id="header_user_area">
            <button type="button" class="header-user-pill" id="header_user_dropdown_btn" aria-expanded="false" aria-haspopup="true">
                <img src="<?= htmlspecialchars($avatarPath) ?>" alt="<?= htmlspecialchars($userName) ?>" class="header-user-avatar" id="header_avatar_img">
                <span class="header-user-name">Welcome, <?= htmlspecialchars($firstNameOnly) ?></span>
                <i class="fa fa-caret-down header-user-caret"></i>
            </button>

            <!-- User Profile Dropdown Menu Popover -->
            <div class="header-dropdown-menu" id="header_dropdown_menu">
                <div class="dropdown-avatar-wrap">
                    <img src="<?= htmlspecialchars($avatarPath) ?>" alt="<?= htmlspecialchars($userName) ?>" class="dropdown-avatar-img" id="dropdown_avatar_img">
                </div>
                
                <div class="dropdown-name-wrap">
                    <span class="dropdown-name-badge"><?= htmlspecialchars($userName) ?></span>
                </div>

                <div class="dropdown-info-block">
                    <div class="dropdown-info-row">
                        <span class="info-label">Status:</span>
                        <span class="info-val info-active">Active</span>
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
        $activeMenu = 'profile';
        include __DIR__ . '/member_sidebar.php'; 
        ?>

        <!-- RIGHT MAIN CONTENT -->
        <section class="right-column">

            <!-- Top Action Buttons Bar -->
            <div class="top-action-bar">
                <a href="../account/contact" class="btn-action-navy"><i class="fa fa-check-circle-o"></i> Contact Details</a>
                <?php if (!empty($planCtx['allow_any_photo_upload'])): ?>
                <a href="../account/profile" class="btn-action-navy active"><i class="fa fa-pencil"></i> Profile Photo</a>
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
                <a href="../account/contact" class="sub-tab-link">Basic Information</a>
                <?php if (!empty($planCtx['allow_any_photo_upload'])): ?>
                <a href="../account/profile" class="sub-tab-link active">Profile Photo</a>
                <?php endif; ?>
                <?php if (!empty($planCtx['allow_listing_details'])): ?>
                <a href="../account/resume" class="sub-tab-link">Additional Details</a>
                <?php endif; ?>
                <?php if (!empty($planCtx['allow_about_tab'])): ?>
                <a href="../account/about" class="sub-tab-link">About Me</a>
                <?php endif; ?>
                <a href="../account/locations" class="sub-tab-link">Service Areas</a>
            </div>

            <!-- Main Profile Photo Card -->
            <div class="profile-photo-container-card">

                <?php if (!empty($actionMessage)): ?>
                    <div class="save-alert-success">
                        <i class="fa fa-check-circle"></i> <?= htmlspecialchars($actionMessage) ?>
                    </div>
                <?php endif; ?>

                <!-- Dynamic AJAX Alert Container -->
                <div id="dynamic_action_alert"></div>

                <!-- Accepted Formats Notice & BD Sync Button -->
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
                    <div class="accepted-formats-banner" style="margin-bottom: 0; flex: 1; min-width: 260px;">
                        ACCEPTED FORMATS: JPG, GIF, PNG &amp; WEBP
                    </div>
                    <button type="button" class="btn-sync-bd" id="btn_sync_bd" onclick="syncPhotosWithBd();" title="Sync photos between Brilliant Directories Cloud API and Localhost" style="background: #27ae60; color: #ffffff; border: none; border-radius: 4px; padding: 9px 18px; font-size: 13px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 2px 6px rgba(39, 174, 96, 0.2); transition: background 0.15s ease;">
                        <i class="fa fa-refresh" id="sync_bd_icon"></i> Sync with Brilliant Directories
                    </button>
                </div>

                <!-- Two-Column Cards: Profile Photo & Profile Logo -->
                <div class="photo-cards-grid">

                    <?php if ($allowProfilePhoto): ?>
                    <!-- 1. Profile Photo Card -->
                    <div class="upload-inner-card">
                        <h3 class="upload-card-title">Profile Photo</h3>
                        <div class="upload-card-subtitle">Recommended Size: 400×400 pixels</div>

                        <img src="<?= htmlspecialchars($avatarPath) ?>" alt="Profile Photo" class="upload-preview-circle" id="profile_photo_preview">

                        <div class="upload-btn-row">
                            <button type="button" class="btn-change-red" id="btn_change_photo" onclick="openProfilePhotoModal();">Change Photo</button>
                            <button type="button" class="btn-delete-outline" id="btn_delete_photo" onclick="deleteProfilePhoto();">
                                <i class="fa fa-times-circle-o"></i> Delete
                            </button>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($allowLogoUpload): ?>
                    <!-- 2. Profile Logo Card -->
                    <div class="upload-inner-card">
                        <h3 class="upload-card-title">Profile Logo</h3>
                        <div class="upload-card-subtitle">Recommended Size: 400×400 pixels</div>

                        <img src="<?= htmlspecialchars($logoImgPath) ?>" alt="Profile Logo" class="upload-preview-circle" id="profile_logo_preview">

                        <div class="upload-btn-row">
                            <button type="button" class="btn-change-red" id="btn_change_logo" onclick="openProfileLogoModal();">Change Logo</button>
                            <button type="button" class="btn-delete-outline" id="btn_delete_logo" onclick="deleteProfileLogo();">
                                <i class="fa fa-times-circle-o"></i> Delete
                            </button>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>

                <?php if ($allowCoverPhoto): ?>
                <!-- Full-Width Card: Profile Cover Photo -->
                <div class="cover-photo-card" id="cover_photo_card">
                    <h3 class="upload-card-title">Profile Cover Photo</h3>
                    <div class="upload-card-subtitle">Recommended Size: 1520×800 pixels</div>

                    <div class="cover-photo-preview-wrap" id="cover_preview_wrapper" style="<?= empty($coverImgPath) ? 'display: none;' : '' ?> margin: 15px auto; max-width: 760px; max-height: 400px; overflow: hidden; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                        <img src="<?= htmlspecialchars($coverImgPath ?: '') ?>" alt="Cover Photo Preview" class="cover-preview-img" id="profile_cover_preview" onerror="if(this.src.indexOf('stitchshe.directoryup.com')===-1 && '<?= htmlspecialchars($coverFile) ?>'){this.src='https://stitchshe.directoryup.com/covers/profile/<?= htmlspecialchars($coverFile) ?>';}" style="width: 100%; height: auto; max-height: 400px; object-fit: cover; display: block;">
                    </div>
                    <div class="upload-btn-row" id="cover_btn_row" style="<?= empty($coverImgPath) ? 'display: none;' : 'display: flex;' ?> justify-content: center; gap: 12px; margin-top: 15px;">
                        <button type="button" class="btn-change-red" id="btn_upload_cover" onclick="openProfileCoverModal();">Change Cover Photo</button>
                        <button type="button" class="btn-delete-outline" id="btn_delete_cover" onclick="deleteProfileCover();">
                            <i class="fa fa-times-circle-o"></i> Delete
                        </button>
                    </div>
                    <div id="cover_btn_container" style="<?= empty($coverImgPath) ? 'display: block;' : 'display: none;' ?> text-align: center; margin-top: 15px;">
                        <button type="button" class="btn-upload-cover" id="btn_upload_cover_new" onclick="openProfileCoverModal();">Upload Profile Cover Photo</button>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!$allowProfilePhoto && !$allowLogoUpload && !$allowCoverPhoto): ?>
                <div style="padding:18px; background:#fef2f2; border:1px solid #fecaca; border-radius:8px; color:#991b1b; font-weight:600; margin-bottom:18px;">
                    Photo and logo uploads are disabled for your current membership plan (<?= htmlspecialchars($planName) ?>).
                </div>
                <?php endif; ?>

                <?php
                $nextSectionUrl = '../account/locations';
                if (!empty($planCtx['allow_listing_details'])) {
                    $nextSectionUrl = '../account/resume';
                } elseif (!empty($planCtx['allow_about_tab'])) {
                    $nextSectionUrl = '../account/about';
                }
                ?>
                <!-- Bottom Continue Button -->
                <a href="<?= htmlspecialchars($nextSectionUrl) ?>" class="btn-continue-next">Continue to Next Section</a>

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

    <!-- BRILLIANT DIRECTORIES PROFILE PHOTO MODAL -->
    <div class="bd-modal-backdrop" id="bd_photo_modal_backdrop">
        <div class="bd-photo-modal" role="dialog" aria-modal="true" aria-labelledby="bd_modal_title_step1">
            
            <!-- STEP 1 HEADER (CHOOSE IMAGE PROMPT) -->
            <div class="bd-modal-header" id="bd_modal_header_step1">
                <h4 class="bd-modal-title" id="bd_modal_title_step1">Profile Photo Upload</h4>
                <button type="button" class="bd-btn-cancel" onclick="closeProfilePhotoModal()">
                    &times; Cancel
                </button>
            </div>

            <!-- STEP 2 HEADER (CROPPER ACTIVE) -->
            <div class="bd-modal-header" id="bd_modal_header_step2" style="display: none;">
                <button type="button" class="btn-save-cropped-photo" id="btn_save_cropped_photo">
                    <i class="fa fa-check"></i> Click to Save Photo
                </button>
                <button type="button" class="bd-btn-cancel" onclick="closeProfilePhotoModal()">
                    &times; Cancel
                </button>
            </div>

            <!-- STEP 1 BODY: CHOOSE IMAGE -->
            <div class="bd-modal-body" id="bd_modal_body_step1">
                <div class="bd-choose-image-box" id="bd_choose_image_box" title="Click or drag image here">
                    <span class="glyphicon glyphicon-cloud-upload">
                        <svg class="bd-cloud-icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 16l-4-4-4 4"/>
                            <path d="M12 12v9"/>
                            <path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/>
                        </svg>
                    </span>
                    <span class="image-preview-input-title">Choose Image</span>
                    <input type="file" 
                           accept="image/svg+xml, image/gif, image/png, image/jpeg, image/jpg, image/webp" 
                           id="profile-img-upload-input" 
                           name="input-file-preview">
                </div>
            </div>

            <!-- STEP 2 BODY: CROPPER & CONTROLS -->
            <div class="bd-modal-body" id="bd_modal_body_step2" style="display: none; padding: 18px 20px 20px 20px;">
                <div class="cropper-container-wrapper">
                    <img id="cropper_target_image" src="" alt="Cropper Viewport">
                </div>
                <div class="cropper-toolbar-wrap">
                    <div class="cropper-btn-group">
                        <button type="button" class="cropper-tool-btn" id="crop_zoom_in" title="Zoom In">+</button>
                        <button type="button" class="cropper-tool-btn" id="crop_zoom_out" title="Zoom Out">-</button>
                        <button type="button" class="cropper-tool-btn" id="crop_rotate_left" title="Rotate Left"><i class="fa fa-undo"></i></button>
                        <button type="button" class="cropper-tool-btn" id="crop_rotate_right" title="Rotate Right"><i class="fa fa-repeat"></i></button>
                        <button type="button" class="cropper-tool-btn" id="crop_flip_h" title="Flip Horizontal"><i class="fa fa-arrows-h"></i></button>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- BRILLIANT DIRECTORIES PROFILE LOGO MODAL -->
    <div class="bd-modal-backdrop" id="bd_logo_modal_backdrop">
        <div class="bd-photo-modal" role="dialog" aria-modal="true" aria-labelledby="bd_logo_modal_title_step1">
            
            <!-- STEP 1 HEADER (CHOOSE LOGO PROMPT) -->
            <div class="bd-modal-header" id="bd_logo_modal_header_step1">
                <h4 class="bd-modal-title" id="bd_logo_modal_title_step1">Logo Upload</h4>
                <button type="button" class="bd-btn-cancel" onclick="closeProfileLogoModal()">
                    &times; Cancel
                </button>
            </div>

            <!-- STEP 2 HEADER (CROPPER ACTIVE) -->
            <div class="bd-modal-header" id="bd_logo_modal_header_step2" style="display: none;">
                <button type="button" class="btn-save-cropped-photo" id="btn_save_cropped_logo">
                    <i class="fa fa-check"></i> Click to Save Photo
                </button>
                <button type="button" class="bd-btn-cancel" onclick="closeProfileLogoModal()">
                    &times; Cancel
                </button>
            </div>

            <!-- STEP 1 BODY: CHOOSE LOGO -->
            <div class="bd-modal-body" id="bd_logo_modal_body_step1">
                <div class="bd-choose-image-box" id="bd_choose_logo_box" title="Click or drag logo here">
                    <span class="glyphicon glyphicon-cloud-upload">
                        <svg class="bd-cloud-icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 16l-4-4-4 4"/>
                            <path d="M12 12v9"/>
                            <path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/>
                        </svg>
                    </span>
                    <span class="image-preview-input-title">Choose Logo</span>
                    <input type="file" 
                           accept="image/svg+xml, image/gif, image/png, image/jpeg, image/jpg, image/webp" 
                           id="logo-img-upload-input" 
                           name="input-file-logo-preview">
                </div>
            </div>

            <!-- STEP 2 BODY: CROPPER & CONTROLS -->
            <div class="bd-modal-body" id="bd_logo_modal_body_step2" style="display: none; padding: 18px 20px 20px 20px;">
                <div class="cropper-container-wrapper">
                    <img id="cropper_target_logo" src="" alt="Logo Cropper Viewport">
                </div>
                <div class="cropper-toolbar-wrap">
                    <div class="cropper-btn-group">
                        <button type="button" class="cropper-tool-btn" id="crop_logo_zoom_in" title="Zoom In">+</button>
                        <button type="button" class="cropper-tool-btn" id="crop_logo_zoom_out" title="Zoom Out">-</button>
                        <button type="button" class="cropper-tool-btn" id="crop_logo_rotate_left" title="Rotate Left"><i class="fa fa-undo"></i></button>
                        <button type="button" class="cropper-tool-btn" id="crop_logo_rotate_right" title="Rotate Right"><i class="fa fa-repeat"></i></button>
                        <button type="button" class="cropper-tool-btn" id="crop_logo_flip_h" title="Flip Horizontal"><i class="fa fa-arrows-h"></i></button>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- BRILLIANT DIRECTORIES PROFILE COVER PHOTO MODAL -->
    <div class="bd-modal-backdrop" id="bd_cover_modal_backdrop">
        <div class="bd-cover-modal" role="dialog" aria-modal="true" aria-labelledby="bd_cover_modal_title_step1">
            
            <!-- STEP 1 HEADER (CHOOSE COVER PROMPT) -->
            <div class="bd-modal-header" id="bd_cover_modal_header_step1">
                <h4 class="bd-modal-title" id="bd_cover_modal_title_step1">Cover Photo Upload</h4>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <button type="button" class="btn-stock-photos" onclick="alert('Stock Photos library will be available soon.');">
                        <i class="fa fa-search"></i> Stock Photos
                    </button>
                    <button type="button" class="bd-btn-cancel" onclick="closeProfileCoverModal()">
                        &times; Cancel
                    </button>
                </div>
            </div>

            <!-- STEP 2 HEADER (CROPPER ACTIVE) -->
            <div class="bd-modal-header" id="bd_cover_modal_header_step2" style="display: none;">
                <button type="button" class="btn-save-cropped-photo" id="btn_save_cropped_cover">
                    <i class="fa fa-check"></i> Click to Save Photo
                </button>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <button type="button" class="btn-stock-photos" onclick="alert('Stock Photos library will be available soon.');">
                        <i class="fa fa-search"></i> Stock Photos
                    </button>
                    <button type="button" class="bd-btn-cancel" onclick="closeProfileCoverModal()">
                        &times; Cancel
                    </button>
                </div>
            </div>

            <!-- STEP 1 BODY: CHOOSE COVER -->
            <div class="bd-modal-body" id="bd_cover_modal_body_step1">
                <div class="bd-choose-image-box" id="bd_choose_cover_box" title="Click or drag cover photo here">
                    <span class="glyphicon glyphicon-cloud-upload">
                        <svg class="bd-cloud-icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 16l-4-4-4 4"/>
                            <path d="M12 12v9"/>
                            <path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/>
                        </svg>
                    </span>
                    <span class="cover-preview-input-title">Choose Cover</span>
                    <input type="file" 
                           accept="image/gif, image/png, image/jpeg, image/jpg, image/webp" 
                           id="cover-img-upload-input" 
                           name="input-file-preview">
                </div>
            </div>

            <!-- STEP 2 BODY: CROPPER & CONTROLS -->
            <div class="bd-modal-body" id="bd_cover_modal_body_step2" style="display: none; padding: 18px 20px 20px 20px;">
                <div class="cropper-cover-wrapper">
                    <img id="cropper_target_cover" src="" alt="Cover Cropper Viewport">
                </div>
                <div class="cropper-cover-toolbar">
                    <div class="cropper-cover-btn-group">
                        <button type="button" class="cropper-cover-tool-btn" id="crop_cover_rotate_left" title="Rotate Left"><i class="fa fa-undo"></i></button>
                        <button type="button" class="cropper-cover-tool-btn" id="crop_cover_rotate_right" title="Rotate Right"><i class="fa fa-repeat"></i></button>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Cropper.js JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
    <script>
    let cropperInstance = null;
    let currentScaleX = 1;

    let logoCropperInstance = null;
    let currentLogoScaleX = 1;

    function openProfilePhotoModal() {
        resetModalToStep1();
        const backdrop = document.getElementById('bd_photo_modal_backdrop');
        if (backdrop) {
            backdrop.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeProfilePhotoModal() {
        const backdrop = document.getElementById('bd_photo_modal_backdrop');
        if (backdrop) {
            backdrop.classList.remove('active');
            document.body.style.overflow = '';
        }
        if (cropperInstance) {
            cropperInstance.destroy();
            cropperInstance = null;
        }
        resetModalToStep1();
    }

    function resetModalToStep1() {
        document.getElementById('bd_modal_header_step1').style.display = 'flex';
        document.getElementById('bd_modal_body_step1').style.display = 'block';
        document.getElementById('bd_modal_header_step2').style.display = 'none';
        document.getElementById('bd_modal_body_step2').style.display = 'none';

        const fileInput = document.getElementById('profile-img-upload-input');
        if (fileInput) fileInput.value = '';

        const saveBtn = document.getElementById('btn_save_cropped_photo');
        if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<i class="fa fa-check"></i> Click to Save Photo';
        }
        currentScaleX = 1;
    }

    function switchToStep2(imageSrc) {
        document.getElementById('bd_modal_header_step1').style.display = 'none';
        document.getElementById('bd_modal_body_step1').style.display = 'none';
        document.getElementById('bd_modal_header_step2').style.display = 'flex';
        document.getElementById('bd_modal_body_step2').style.display = 'block';

        const targetImg = document.getElementById('cropper_target_image');
        targetImg.src = imageSrc;

        if (cropperInstance) {
            cropperInstance.destroy();
            cropperInstance = null;
        }

        currentScaleX = 1;
        setTimeout(() => {
            cropperInstance = new Cropper(targetImg, {
                aspectRatio: 1, // 1:1 square for profile photo (recommended 400x400)
                viewMode: 1,
                autoCropArea: 0.85,
                responsive: true,
                restore: false,
                guides: true,
                center: true,
                highlight: true,
                cropBoxMovable: true,
                cropBoxResizable: true,
                toggleDragModeOnDblclick: false,
                background: true
            });
        }, 50);
    }

    function openProfileLogoModal() {
        resetLogoModalToStep1();
        const backdrop = document.getElementById('bd_logo_modal_backdrop');
        if (backdrop) {
            backdrop.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeProfileLogoModal() {
        const backdrop = document.getElementById('bd_logo_modal_backdrop');
        if (backdrop) {
            backdrop.classList.remove('active');
            document.body.style.overflow = '';
        }
        if (logoCropperInstance) {
            logoCropperInstance.destroy();
            logoCropperInstance = null;
        }
        resetLogoModalToStep1();
    }

    function resetLogoModalToStep1() {
        document.getElementById('bd_logo_modal_header_step1').style.display = 'flex';
        document.getElementById('bd_logo_modal_body_step1').style.display = 'block';
        document.getElementById('bd_logo_modal_header_step2').style.display = 'none';
        document.getElementById('bd_logo_modal_body_step2').style.display = 'none';

        const fileInput = document.getElementById('logo-img-upload-input');
        if (fileInput) fileInput.value = '';

        const saveBtn = document.getElementById('btn_save_cropped_logo');
        if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<i class="fa fa-check"></i> Click to Save Photo';
        }
        currentLogoScaleX = 1;
    }

    function switchLogoToStep2(imageSrc) {
        document.getElementById('bd_logo_modal_header_step1').style.display = 'none';
        document.getElementById('bd_logo_modal_body_step1').style.display = 'none';
        document.getElementById('bd_logo_modal_header_step2').style.display = 'flex';
        document.getElementById('bd_logo_modal_body_step2').style.display = 'block';

        const targetImg = document.getElementById('cropper_target_logo');
        targetImg.src = imageSrc;

        if (logoCropperInstance) {
            logoCropperInstance.destroy();
            logoCropperInstance = null;
        }

        currentLogoScaleX = 1;
        setTimeout(() => {
            logoCropperInstance = new Cropper(targetImg, {
                aspectRatio: 1, // 1:1 square for profile logo (recommended 400x400)
                viewMode: 1,
                autoCropArea: 0.85,
                responsive: true,
                restore: false,
                guides: true,
                center: true,
                highlight: true,
                cropBoxMovable: true,
                cropBoxResizable: true,
                toggleDragModeOnDblclick: false,
                background: true
            });
        }, 50);
    }

    let coverCropperInstance = null;

    function openProfileCoverModal() {
        resetCoverModalToStep1();
        const backdrop = document.getElementById('bd_cover_modal_backdrop');
        if (backdrop) {
            backdrop.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeProfileCoverModal() {
        const backdrop = document.getElementById('bd_cover_modal_backdrop');
        if (backdrop) {
            backdrop.classList.remove('active');
            document.body.style.overflow = '';
        }
        if (coverCropperInstance) {
            coverCropperInstance.destroy();
            coverCropperInstance = null;
        }
        resetCoverModalToStep1();
    }

    function resetCoverModalToStep1() {
        document.getElementById('bd_cover_modal_header_step1').style.display = 'flex';
        document.getElementById('bd_cover_modal_body_step1').style.display = 'block';
        document.getElementById('bd_cover_modal_header_step2').style.display = 'none';
        document.getElementById('bd_cover_modal_body_step2').style.display = 'none';

        const fileInput = document.getElementById('cover-img-upload-input');
        if (fileInput) fileInput.value = '';

        const saveBtn = document.getElementById('btn_save_cropped_cover');
        if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<i class="fa fa-check"></i> Click to Save Photo';
        }
    }

    function switchCoverToStep2(imageSrc) {
        document.getElementById('bd_cover_modal_header_step1').style.display = 'none';
        document.getElementById('bd_cover_modal_body_step1').style.display = 'none';
        document.getElementById('bd_cover_modal_header_step2').style.display = 'flex';
        document.getElementById('bd_cover_modal_body_step2').style.display = 'block';

        const targetImg = document.getElementById('cropper_target_cover');
        targetImg.src = imageSrc;

        if (coverCropperInstance) {
            coverCropperInstance.destroy();
            coverCropperInstance = null;
        }

        setTimeout(() => {
            coverCropperInstance = new Cropper(targetImg, {
                aspectRatio: 1520 / 800, // 1.9 : 1 landscape ratio matching recommended 1520x800
                viewMode: 1,
                autoCropArea: 0.9,
                responsive: true,
                restore: false,
                guides: true,
                center: true,
                highlight: true,
                cropBoxMovable: true,
                cropBoxResizable: true,
                toggleDragModeOnDblclick: false,
                background: true
            });
        }, 50);
    }

    document.addEventListener('DOMContentLoaded', function() {
        // Photo File Input
        const fileInput = document.getElementById('profile-img-upload-input');
        if (fileInput) {
            fileInput.addEventListener('change', function(e) {
                const file = e.target.files && e.target.files[0];
                if (!file) return;

                if (!file.type.match(/^image\//)) {
                    alert('Please select a valid image file (JPG, PNG, GIF, WEBP, SVG).');
                    return;
                }

                const reader = new FileReader();
                reader.onload = function(evt) {
                    switchToStep2(evt.target.result);
                };
                reader.readAsDataURL(file);
            });
        }

        // Photo Toolbar Buttons Controls
        const zoomIn = document.getElementById('crop_zoom_in');
        if (zoomIn) {
            zoomIn.addEventListener('click', function() {
                if (cropperInstance) cropperInstance.zoom(0.1);
            });
        }

        const zoomOut = document.getElementById('crop_zoom_out');
        if (zoomOut) {
            zoomOut.addEventListener('click', function() {
                if (cropperInstance) cropperInstance.zoom(-0.1);
            });
        }

        const rotateLeft = document.getElementById('crop_rotate_left');
        if (rotateLeft) {
            rotateLeft.addEventListener('click', function() {
                if (cropperInstance) cropperInstance.rotate(-90);
            });
        }

        const rotateRight = document.getElementById('crop_rotate_right');
        if (rotateRight) {
            rotateRight.addEventListener('click', function() {
                if (cropperInstance) cropperInstance.rotate(90);
            });
        }

        const flipH = document.getElementById('crop_flip_h');
        if (flipH) {
            flipH.addEventListener('click', function() {
                if (cropperInstance) {
                    currentScaleX = -currentScaleX;
                    cropperInstance.scaleX(currentScaleX);
                }
            });
        }

        // Save Cropped Photo via AJAX
        const saveBtn = document.getElementById('btn_save_cropped_photo');
        if (saveBtn) {
            saveBtn.addEventListener('click', function() {
                if (!cropperInstance) return;

                saveBtn.disabled = true;
                saveBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...';

                const canvas = cropperInstance.getCroppedCanvas({
                    width: 400,
                    height: 400,
                    imageSmoothingEnabled: true,
                    imageSmoothingQuality: 'high'
                });

                const base64Data = canvas.toDataURL('image/webp', 0.92);

                const formData = new FormData();
                formData.append('ajax_action', 'save_profile_photo');
                formData.append('photo_data', base64Data);

                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const newAvatarUrl = data.avatar_path;

                        // Update images dynamically on the page
                        const previewCircle = document.getElementById('profile_photo_preview');
                        if (previewCircle) previewCircle.src = newAvatarUrl;

                        const sidebarAvatar = document.getElementById('sidebar_avatar_img');
                        if (sidebarAvatar) sidebarAvatar.src = newAvatarUrl;

                        const headerAvatar = document.getElementById('header_avatar_img');
                        if (headerAvatar) headerAvatar.src = newAvatarUrl;

                        const dropdownAvatar = document.getElementById('dropdown_avatar_img');
                        if (dropdownAvatar) dropdownAvatar.src = newAvatarUrl;

                        showSyncNotification(data.message || 'Profile photo updated and synced with Brilliant Directories!', 'success');
                        closeProfilePhotoModal();
                    } else {
                        alert('Could not save photo: ' + (data.message || 'Unknown server error.'));
                        saveBtn.disabled = false;
                        saveBtn.innerHTML = '<i class="fa fa-check"></i> Click to Save Photo';
                    }
                })
                .catch(err => {
                    console.error('Error saving cropped photo:', err);
                    alert('An error occurred while uploading your cropped photo.');
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = '<i class="fa fa-check"></i> Click to Save Photo';
                });
            });
        }

        // Close photo modal on backdrop click
        const backdrop = document.getElementById('bd_photo_modal_backdrop');
        if (backdrop) {
            backdrop.addEventListener('click', function(e) {
                if (e.target === this) {
                    closeProfilePhotoModal();
                }
            });
        }

        // Logo File Input
        const logoFileInput = document.getElementById('logo-img-upload-input');
        if (logoFileInput) {
            logoFileInput.addEventListener('change', function(e) {
                const file = e.target.files && e.target.files[0];
                if (!file) return;

                if (!file.type.match(/^image\//)) {
                    alert('Please select a valid image file (JPG, PNG, GIF, WEBP, SVG).');
                    return;
                }

                const reader = new FileReader();
                reader.onload = function(evt) {
                    switchLogoToStep2(evt.target.result);
                };
                reader.readAsDataURL(file);
            });
        }

        // Logo Toolbar Buttons Controls
        const zoomInLogo = document.getElementById('crop_logo_zoom_in');
        if (zoomInLogo) {
            zoomInLogo.addEventListener('click', function() {
                if (logoCropperInstance) logoCropperInstance.zoom(0.1);
            });
        }

        const zoomOutLogo = document.getElementById('crop_logo_zoom_out');
        if (zoomOutLogo) {
            zoomOutLogo.addEventListener('click', function() {
                if (logoCropperInstance) logoCropperInstance.zoom(-0.1);
            });
        }

        const rotateLeftLogo = document.getElementById('crop_logo_rotate_left');
        if (rotateLeftLogo) {
            rotateLeftLogo.addEventListener('click', function() {
                if (logoCropperInstance) logoCropperInstance.rotate(-90);
            });
        }

        const rotateRightLogo = document.getElementById('crop_logo_rotate_right');
        if (rotateRightLogo) {
            rotateRightLogo.addEventListener('click', function() {
                if (logoCropperInstance) logoCropperInstance.rotate(90);
            });
        }

        const flipHLogo = document.getElementById('crop_logo_flip_h');
        if (flipHLogo) {
            flipHLogo.addEventListener('click', function() {
                if (logoCropperInstance) {
                    currentLogoScaleX = -currentLogoScaleX;
                    logoCropperInstance.scaleX(currentLogoScaleX);
                }
            });
        }

        // Save Cropped Logo via AJAX
        const saveLogoBtn = document.getElementById('btn_save_cropped_logo');
        if (saveLogoBtn) {
            saveLogoBtn.addEventListener('click', function() {
                if (!logoCropperInstance) return;

                saveLogoBtn.disabled = true;
                saveLogoBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...';

                const canvas = logoCropperInstance.getCroppedCanvas({
                    width: 400,
                    height: 400,
                    imageSmoothingEnabled: true,
                    imageSmoothingQuality: 'high'
                });

                const base64Data = canvas.toDataURL('image/webp', 0.92);

                const formData = new FormData();
                formData.append('ajax_action', 'save_profile_logo');
                formData.append('logo_data', base64Data);

                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const newLogoUrl = data.logo_path;

                        // Update logo image dynamically on the page
                        const previewLogo = document.getElementById('profile_logo_preview');
                        if (previewLogo) previewLogo.src = newLogoUrl;

                        showSyncNotification(data.message || 'Profile logo updated and synced with Brilliant Directories!', 'success');
                        closeProfileLogoModal();
                    } else {
                        alert('Could not save logo: ' + (data.message || 'Unknown server error.'));
                        saveLogoBtn.disabled = false;
                        saveLogoBtn.innerHTML = '<i class="fa fa-check"></i> Click to Save Photo';
                    }
                })
                .catch(err => {
                    console.error('Error saving cropped logo:', err);
                    alert('An error occurred while uploading your cropped logo.');
                    saveLogoBtn.disabled = false;
                    saveLogoBtn.innerHTML = '<i class="fa fa-check"></i> Click to Save Photo';
                });
            });
        }

        // Close logo modal on backdrop click
        const logoBackdrop = document.getElementById('bd_logo_modal_backdrop');
        if (logoBackdrop) {
            logoBackdrop.addEventListener('click', function(e) {
                if (e.target === this) {
                    closeProfileLogoModal();
                }
            });
        }

        // Cover Photo File Input
        const coverFileInput = document.getElementById('cover-img-upload-input');
        if (coverFileInput) {
            coverFileInput.addEventListener('change', function(e) {
                const file = e.target.files && e.target.files[0];
                if (!file) return;

                if (!file.type.match(/^image\//)) {
                    alert('Please select a valid image file (JPG, PNG, GIF, WEBP).');
                    return;
                }

                const reader = new FileReader();
                reader.onload = function(evt) {
                    switchCoverToStep2(evt.target.result);
                };
                reader.readAsDataURL(file);
            });
        }

        // Cover Rotate Controls
        const rotateLeftCover = document.getElementById('crop_cover_rotate_left');
        if (rotateLeftCover) {
            rotateLeftCover.addEventListener('click', function() {
                if (coverCropperInstance) coverCropperInstance.rotate(-90);
            });
        }

        const rotateRightCover = document.getElementById('crop_cover_rotate_right');
        if (rotateRightCover) {
            rotateRightCover.addEventListener('click', function() {
                if (coverCropperInstance) coverCropperInstance.rotate(90);
            });
        }

        // Save Cropped Cover Photo via AJAX
        const saveCoverBtn = document.getElementById('btn_save_cropped_cover');
        if (saveCoverBtn) {
            saveCoverBtn.addEventListener('click', function() {
                if (!coverCropperInstance) return;

                saveCoverBtn.disabled = true;
                saveCoverBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...';

                const canvas = coverCropperInstance.getCroppedCanvas({
                    width: 1520,
                    height: 800,
                    imageSmoothingEnabled: true,
                    imageSmoothingQuality: 'high'
                });

                const base64Data = canvas.toDataURL('image/webp', 0.92);

                const formData = new FormData();
                formData.append('ajax_action', 'save_profile_cover');
                formData.append('cover_data', base64Data);

                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const newCoverUrl = data.cover_path;

                        // Update cover preview on page
                        const previewCover = document.getElementById('profile_cover_preview');
                        const previewWrapper = document.getElementById('cover_preview_wrapper');
                        const btnRow = document.getElementById('cover_btn_row');
                        const uploadBtnCont = document.getElementById('cover_btn_container');
                        if (previewCover) {
                            previewCover.src = newCoverUrl;
                            if (previewWrapper) previewWrapper.style.display = 'block';
                            if (btnRow) btnRow.style.display = 'flex';
                            if (uploadBtnCont) uploadBtnCont.style.display = 'none';
                        }

                        showSyncNotification(data.message || 'Profile cover photo updated and synced with Brilliant Directories!', 'success');
                        closeProfileCoverModal();
                    } else {
                        alert('Could not save cover photo: ' + (data.message || 'Unknown server error.'));
                        saveCoverBtn.disabled = false;
                        saveCoverBtn.innerHTML = '<i class="fa fa-check"></i> Click to Save Photo';
                    }
                })
                .catch(err => {
                    console.error('Error saving cropped cover photo:', err);
                    alert('An error occurred while uploading your cropped cover photo.');
                    saveCoverBtn.disabled = false;
                    saveCoverBtn.innerHTML = '<i class="fa fa-check"></i> Click to Save Photo';
                });
            });
        }

        // Close cover modal on backdrop click
        const coverBackdrop = document.getElementById('bd_cover_modal_backdrop');
        if (coverBackdrop) {
            coverBackdrop.addEventListener('click', function(e) {
                if (e.target === this) {
                    closeProfileCoverModal();
                }
            });
        }

        // Close on ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeProfilePhotoModal();
                closeProfileLogoModal();
                closeProfileCoverModal();
            }
        });

        // Dynamic Alert Notification
        window.showSyncNotification = function(message, type = 'success') {
            const alertBox = document.getElementById('dynamic_action_alert');
            if (!alertBox) return;
            const isSuccess = type === 'success';
            alertBox.innerHTML = `
                <div class="save-alert-success" style="background: ${isSuccess ? '#d4edda' : '#f8d7da'}; color: ${isSuccess ? '#155724' : '#721c24'}; border-color: ${isSuccess ? '#c3e6cb' : '#f5c6cb'}; display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; padding: 12px 18px; border-radius: 6px; font-size: 14px; font-weight: 500;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fa ${isSuccess ? 'fa-check-circle' : 'fa-exclamation-triangle'}"></i>
                        <span>${message}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" style="background: transparent; border: none; font-size: 18px; line-height: 1; color: inherit; cursor: pointer;">&times;</button>
                </div>
            `;
            alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        };

        // 1. Delete Profile Photo via AJAX (Localhost & Brilliant Directories)
        window.deleteProfilePhoto = function() {
            if (!confirm('Are you sure you want to delete your profile photo? This will delete it from both Localhost and Brilliant Directories.')) {
                return;
            }
            const btn = document.getElementById('btn_delete_photo');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Deleting...';
            }

            const fd = new FormData();
            fd.append('ajax_action', 'delete_profile_photo');

            fetch(window.location.href, {
                method: 'POST',
                body: fd
            })
            .then(r => r.json())
            .then(data => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa fa-times-circle-o"></i> Delete';
                }
                if (data.success) {
                    const fallbackAvatarSvg = 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120"><rect width="120" height="120" fill="#e2e8f0"/><circle cx="60" cy="46" r="22" fill="#94a3b8"/><path d="M20 110c0-22 18-36 40-36s40 14 40 36" fill="#94a3b8"/></svg>');
                    const preview = document.getElementById('profile_photo_preview');
                    if (preview) {
                        preview.src = data.default_photo || fallbackAvatarSvg;
                    }
                    const headerAvatar = document.getElementById('header_avatar_img');
                    if (headerAvatar) {
                        headerAvatar.src = data.default_photo || fallbackAvatarSvg;
                    }
                    const sidebarAvatar = document.getElementById('sidebar_avatar_img');
                    if (sidebarAvatar) {
                        sidebarAvatar.src = data.default_photo || fallbackAvatarSvg;
                    }
                    showSyncNotification(data.message || 'Profile photo deleted successfully!', 'success');
                } else {
                    showSyncNotification(data.message || 'Failed to delete profile photo.', 'error');
                }
            })
            .catch(err => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa fa-times-circle-o"></i> Delete';
                }
                console.error(err);
                showSyncNotification('Network error while deleting profile photo.', 'error');
            });
        };

        // 2. Delete Profile Logo via AJAX (Localhost & Brilliant Directories)
        window.deleteProfileLogo = function() {
            if (!confirm('Are you sure you want to delete your profile logo? This will delete it from both Localhost and Brilliant Directories.')) {
                return;
            }
            const btn = document.getElementById('btn_delete_logo');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Deleting...';
            }

            const fd = new FormData();
            fd.append('ajax_action', 'delete_profile_logo');

            fetch(window.location.href, {
                method: 'POST',
                body: fd
            })
            .then(r => r.json())
            .then(data => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa fa-times-circle-o"></i> Delete';
                }
                if (data.success) {
                    const preview = document.getElementById('profile_logo_preview');
                    if (preview) {
                        preview.src = data.default_logo || '../logos/profile/limage-445-436-photo.webp';
                    }
                    showSyncNotification(data.message || 'Profile logo deleted successfully!', 'success');
                } else {
                    showSyncNotification(data.message || 'Failed to delete profile logo.', 'error');
                }
            })
            .catch(err => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa fa-times-circle-o"></i> Delete';
                }
                console.error(err);
                showSyncNotification('Network error while deleting profile logo.', 'error');
            });
        };

        // 3. Delete Profile Cover Photo via AJAX (Localhost & Brilliant Directories)
        window.deleteProfileCover = function() {
            if (!confirm('Are you sure you want to delete your cover photo? This will delete it from both Localhost and Brilliant Directories.')) {
                return;
            }
            const btn = document.getElementById('btn_delete_cover');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Deleting...';
            }

            const fd = new FormData();
            fd.append('ajax_action', 'delete_profile_cover');

            fetch(window.location.href, {
                method: 'POST',
                body: fd
            })
            .then(r => r.json())
            .then(data => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa fa-times-circle-o"></i> Delete';
                }
                if (data.success) {
                    const previewWrap = document.getElementById('cover_preview_wrapper');
                    const previewImg = document.getElementById('profile_cover_preview');
                    const btnRow = document.getElementById('cover_btn_row');
                    const uploadBtnCont = document.getElementById('cover_btn_container');

                    if (previewWrap) previewWrap.style.display = 'none';
                    if (previewImg) previewImg.src = '';
                    if (btnRow) btnRow.style.display = 'none';
                    if (uploadBtnCont) uploadBtnCont.style.display = 'block';

                    showSyncNotification(data.message || 'Profile cover photo deleted successfully!', 'success');
                } else {
                    showSyncNotification(data.message || 'Failed to delete cover photo.', 'error');
                }
            })
            .catch(err => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa fa-times-circle-o"></i> Delete';
                }
                console.error(err);
                showSyncNotification('Network error while deleting cover photo.', 'error');
            });
        };

        // 4. Sync Photos with Brilliant Directories Cloud API
        window.syncPhotosWithBd = function() {
            const syncBtn = document.getElementById('btn_sync_bd');
            const syncIcon = document.getElementById('sync_bd_icon');
            if (syncIcon) syncIcon.classList.add('fa-spin');
            if (syncBtn) syncBtn.disabled = true;

            const fd = new FormData();
            fd.append('ajax_action', 'sync_bd_photos');

            fetch(window.location.href, {
                method: 'POST',
                body: fd
            })
            .then(r => r.json())
            .then(data => {
                if (syncIcon) syncIcon.classList.remove('fa-spin');
                if (syncBtn) syncBtn.disabled = false;
                if (data.success) {
                    showSyncNotification('✓ Photos synced successfully with Brilliant Directories Cloud API!', 'success');
                    if (data.synced) {
                        if (data.synced.photo && data.synced.photo.file) {
                            const p = document.getElementById('profile_photo_preview');
                            if (p) p.src = '../pictures/profile/' + data.synced.photo.file + '?v=' + Date.now();
                        }
                        if (data.synced.logo && data.synced.logo.file) {
                            const l = document.getElementById('profile_logo_preview');
                            if (l) l.src = '../logos/profile/' + data.synced.logo.file + '?v=' + Date.now();
                        }
                        if (data.synced.cover_photo && data.synced.cover_photo.file) {
                            const c = document.getElementById('profile_cover_preview');
                            const cWrap = document.getElementById('cover_preview_wrapper');
                            const cRow = document.getElementById('cover_btn_row');
                            const cCont = document.getElementById('cover_btn_container');
                            if (c && cWrap) {
                                c.src = '../pictures/cover/' + data.synced.cover_photo.file + '?v=' + Date.now();
                                cWrap.style.display = 'block';
                                if (cRow) cRow.style.display = 'flex';
                                if (cCont) cCont.style.display = 'none';
                            }
                        }
                    }
                } else {
                    showSyncNotification('✕ Could not sync with Brilliant Directories: ' + (data.message || 'Unknown error'), 'error');
                }
            })
            .catch(err => {
                if (syncIcon) syncIcon.classList.remove('fa-spin');
                if (syncBtn) syncBtn.disabled = false;
                console.error(err);
                showSyncNotification('Network error during sync.', 'error');
            });
        };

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

            // Prevent clicks inside dropdown from closing it
            dropdownMenu.addEventListener('click', function(e) {
                e.stopPropagation();
            });

            // Close dropdown when clicking outside
            document.addEventListener('click', function(e) {
                if (!dropdownMenu.contains(e.target) && !dropdownBtn.contains(e.target)) {
                    dropdownMenu.classList.remove('active');
                    dropdownBtn.classList.remove('active');
                    dropdownBtn.setAttribute('aria-expanded', 'false');
                }
            });

            // Close dropdown on ESC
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
                    // Open
                    sub.style.display = 'block';
                    sub.classList.remove('collapsed');
                    header.classList.remove('collapsed');
                    header.classList.add('active');
                    header.setAttribute('aria-expanded', 'true');
                } else {
                    // Close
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
    });
    </script>
</body>
</html>
