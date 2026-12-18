<?php
// account/events/add.php - Add / Edit Event (Dynamic Brilliant Directories Form Builder Integration)
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../api-contact-form.php';
require_once __DIR__ . '/../../bd_template_helpers.php';

// Allow testing/bypass via user_id parameter if requested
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
$planName = 'Standard Member';
$userFilename = '';
$subscriptionId = 0;
$saveError = '';
$saveSuccess = false;
$planCtx = $pdo ? bd_get_member_plan_context($userId, $pdo) : [];
if (!empty($planCtx['plan_name'])) {
    $planName = $planCtx['plan_name'];
}
$subscriptionId = (int)($planCtx['subscription_id'] ?? 0);

// Refresh fresh details from database
if ($pdo && !empty($planCtx['member'])) {
    $fresh = $planCtx['member'];
    $userData = array_merge($userData, $fresh);
    $first = $fresh['first_name'] ?? '';
    $last = $fresh['last_name'] ?? '';
    $userName = trim("$first $last") ?: ($fresh['company'] ?? $userName);
    $userCompany = $fresh['company'] ?? $userCompany;
    $userEmail = $fresh['email'] ?? $userEmail;
    if (!empty($fresh['filename'])) {
        $userFilename = $fresh['filename'];
    }
}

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

$headerLogoPath = '../../images/logo-1790645318-9085.png';
if (!file_exists(__DIR__ . '/' . $headerLogoPath)) {
    $headerLogoPath = 'https://stitchshe.directoryup.com/images/logo-1790645318-9085.png';
}

$defaultAvatarPlaceholder = 'https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png';

if (!empty($avatarFile)) {
    if (file_exists(__DIR__ . '/../../pictures/profile/' . $avatarFile)) {
        $avatarPath = '../../pictures/profile/' . $avatarFile . '?v=' . filemtime(__DIR__ . '/../../pictures/profile/' . $avatarFile);
    } else {
        $avatarPath = 'https://stitchshe.directoryup.com/pictures/profile/' . $avatarFile;
    }
} elseif (!empty($logoFile)) {
    if (file_exists(__DIR__ . '/../../logos/profile/' . $logoFile)) {
        $avatarPath = '../../logos/profile/' . $logoFile . '?v=' . filemtime(__DIR__ . '/../../logos/profile/' . $logoFile);
    } else {
        $avatarPath = 'https://stitchshe.directoryup.com/logos/profile/' . $logoFile;
    }
} else {
    $avatarPath = $defaultAvatarPlaceholder;
}

$publicListingUrl = !empty($userFilename)
    ? ('/CloneBD-Site-58413/' . ltrim($userFilename, '/'))
    : ('/CloneBD-Site-58413/profile_view.php?user_id=' . $userId);

// =========================================================================
// Dynamic Credit & Permission Calculation from Synchronized Membership Plan
// =========================================================================
$eventQuota = bd_get_member_post_quota($userId, 8, $planCtx, $pdo);
$canPostEvents = (bool)$eventQuota['can_post'];
$isUnlimitedEvents = (bool)$eventQuota['is_unlimited'];
$totalEventCredits = (int)$eventQuota['limit'];
$memberCounts = bd_get_member_post_counts($userId, $pdo);
$usedEventCredits = (int)$eventQuota['used'];
$remainingEventCredits = (int)$eventQuota['remaining'];
$canCreateEvent = (bool)$eventQuota['can_create'];

// Check if Editing Existing Event
$rawPostParam = trim((string)($_GET['post_id'] ?? $_GET['id'] ?? $_POST['post_id'] ?? ''), '/ ');
$editPostId = is_numeric($rawPostParam) ? (int)$rawPostParam : 0;
$existingPost = null;
if ($pdo && !empty($rawPostParam)) {
    if ($editPostId > 0) {
        $stmtE = $pdo->prepare("SELECT * FROM data_posts WHERE (post_id = ? OR post_token = ?) AND user_id = ? LIMIT 1");
        $stmtE->execute([$editPostId, $rawPostParam, $userId]);
    } else {
        $stmtE = $pdo->prepare("SELECT * FROM data_posts WHERE post_token = ? AND user_id = ? LIMIT 1");
        $stmtE->execute([$rawPostParam, $userId]);
    }
    $existingPost = $stmtE->fetch(PDO::FETCH_ASSOC);
    if (!$existingPost && function_exists('syncEventsWithBdApi')) {
        syncEventsWithBdApi($pdo, $userId);
        if ($editPostId > 0) {
            $stmtE = $pdo->prepare("SELECT * FROM data_posts WHERE (post_id = ? OR post_token = ?) AND user_id = ? LIMIT 1");
            $stmtE->execute([$editPostId, $rawPostParam, $userId]);
        } else {
            $stmtE = $pdo->prepare("SELECT * FROM data_posts WHERE post_token = ? AND user_id = ? LIMIT 1");
            $stmtE->execute([$rawPostParam, $userId]);
        }
        $existingPost = $stmtE->fetch(PDO::FETCH_ASSOC);
    }
    if ($existingPost) {
        $editPostId = (int)$existingPost['post_id'];
        if (!empty($existingPost['post_image']) && function_exists('ensureLocalEventPhotoFile')) {
            ensureLocalEventPhotoFile((string)$existingPost['post_image'], (string)($existingPost['original_image_url'] ?? ''));
        }
    }
}

// =========================================================================
// Real-time Event Image Upload & Remove Endpoints via BD Forge (BDGS-CAU-ImageUpload)
// =========================================================================
if ((isset($_GET['action']) && $_GET['action'] === 'upload_event_image') || (isset($_POST['action']) && $_POST['action'] === 'upload_event_image')) {
    header('Content-Type: application/json; charset=utf-8');
    $uploadedFile = $_FILES['image_file'] ?? $_FILES['post_image_upload'] ?? $_FILES['file'] ?? null;
    if (empty($uploadedFile['name']) || $uploadedFile['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['status' => 'error', 'message' => 'No valid image uploaded.']);
        exit;
    }

    $ext = strtolower(pathinfo($uploadedFile['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed, true)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid image format. Allowed: ' . implode(', ', $allowed)]);
        exit;
    }

    $eventsDir    = __DIR__ . '/../../pictures/events';
    $postDir      = __DIR__ . '/../../pictures/post';
    $newsDir      = __DIR__ . '/../../uploads/news-pictures';
    $newsThumbDir = __DIR__ . '/../../uploads/news-pictures-thumbnails';
    foreach ([$eventsDir, $postDir, $newsDir, $newsThumbDir] as $dir) {
        if (!is_dir($dir)) @mkdir($dir, 0777, true);
    }

    $fileName = 'event-' . $userId . '-' . time() . '-' . mt_rand(100, 999) . '.' . $ext;
    $targetPath = $eventsDir . '/' . $fileName;

    $moved = is_uploaded_file($uploadedFile['tmp_name'])
        ? move_uploaded_file($uploadedFile['tmp_name'], $targetPath)
        : (@copy($uploadedFile['tmp_name'], $targetPath) && @unlink($uploadedFile['tmp_name']));

    if (!$moved) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to save image locally.']);
        exit;
    }

    // Mirror to postDir, newsDir, and newsThumbDir
    @copy($targetPath, $postDir . '/' . $fileName);
    @copy($targetPath, $newsDir . '/' . $fileName);
    @copy($targetPath, $newsThumbDir . '/' . $fileName);

    $localRelPath = '/pictures/events/' . $fileName;
    $targetPostId = (int)($_POST['post_id'] ?? $_GET['post_id'] ?? $editPostId ?? 0);
    $bdPostId = 0;

    if ($targetPostId > 0 && $pdo) {
        $statusRow = getRecordSyncStatus('data_posts', $targetPostId, $pdo);
        if (!empty($statusRow['bd_sync_id'])) {
            $bdPostId = (int)$statusRow['bd_sync_id'];
        }
    }

    // Upload to Brilliant Directories Cloud using BDGS-CAU-ImageUpload (BD Forge)
    $bdPath = $localRelPath;
    $bdUrl = '';
    if (function_exists('uploadToBrilliantDirectoriesViaBdForge')) {
        $forgeRes = [];
        if ($bdPostId > 0) {
            $forgeRes = uploadToBrilliantDirectoriesViaBdForge('post_feature_image', $targetPath, [
                'post_id'        => (string)$bdPostId,
                'folder'         => '/pictures/post/',
                'exact_filename' => $fileName
            ]);
            uploadToBrilliantDirectoriesViaBdForge('generic_file', $targetPath, [
                'folder'         => '/uploads/news-pictures/',
                'exact_filename' => $fileName
            ]);
            uploadToBrilliantDirectoriesViaBdForge('generic_file', $targetPath, [
                'folder'         => '/uploads/news-pictures-thumbnails/',
                'exact_filename' => $fileName
            ]);
        } else {
            // Upload physical file to BD Cloud generic_file so file exists on BD immediately
            $forgeRes = uploadToBrilliantDirectoriesViaBdForge('generic_file', $targetPath, [
                'folder'         => '/pictures/post/',
                'exact_filename' => $fileName
            ]);
            uploadToBrilliantDirectoriesViaBdForge('generic_file', $targetPath, [
                'folder'         => '/uploads/news-pictures/',
                'exact_filename' => $fileName
            ]);
            uploadToBrilliantDirectoriesViaBdForge('generic_file', $targetPath, [
                'folder'         => '/uploads/news-pictures-thumbnails/',
                'exact_filename' => $fileName
            ]);
        }

        if (!empty($forgeRes['path'])) {
            $bdPath = $forgeRes['path'];
            $bdUrl = $forgeRes['url'] ?? ('https://stitchshe.directoryup.com' . $bdPath);
            $bdFileName = basename($bdPath);
            if ($bdFileName !== $fileName) {
                @copy($targetPath, $postDir . '/' . $bdFileName);
                @copy($targetPath, $eventsDir . '/' . $bdFileName);
                @copy($targetPath, $newsDir . '/' . $bdFileName);
                @copy($targetPath, $newsThumbDir . '/' . $bdFileName);
            }
        }
    }

    // If editing existing post locally, update local database immediately
    if ($targetPostId > 0 && $pdo) {
        $pdo->prepare("UPDATE data_posts SET post_image = ?, revision_timestamp = NOW() WHERE post_id = ? AND user_id = ?")
            ->execute([$bdPath, $targetPostId, $userId]);
    }

    echo json_encode([
        'status'    => 'success',
        'message'   => 'Image uploaded and synchronized with Brilliant Directories Cloud',
        'path'      => $bdPath,
        'local_url' => '../../pictures/events/' . $fileName,
        'url'       => $bdUrl ?: ('https://stitchshe.directoryup.com' . $bdPath),
        'file'      => $fileName
    ]);
    exit;
}

if ((isset($_GET['action']) && $_GET['action'] === 'remove_event_image') || (isset($_POST['action']) && $_POST['action'] === 'remove_event_image')) {
    header('Content-Type: application/json; charset=utf-8');
    $targetPostId = (int)($_POST['post_id'] ?? $_GET['post_id'] ?? $editPostId ?? 0);
    if ($targetPostId > 0 && $pdo) {
        $statusRow = getRecordSyncStatus('data_posts', $targetPostId, $pdo);
        $bdPostId = !empty($statusRow['bd_sync_id']) ? (int)$statusRow['bd_sync_id'] : $targetPostId;
        $pdo->prepare("UPDATE data_posts SET post_image = '', revision_timestamp = NOW() WHERE post_id = ? AND user_id = ?")
            ->execute([$targetPostId, $userId]);
        if ($bdPostId > 0 && function_exists('callBdApi')) {
            @callBdApi('data_posts/update', 'PUT', ['post_id' => $bdPostId, 'user_id' => $userId, 'post_image' => '']);
        }
    }
    echo json_encode(['status' => 'success', 'message' => 'Image removed from both databases']);
    exit;
}

// Check credit balance if creating NEW event
$creditWarning = '';
if (!$existingPost && !$canPostEvents) {
    $creditWarning = 'Event publishing is not enabled for your current membership plan (' . $planName . '). Please upgrade your membership plan to publish events.';
} elseif (!$existingPost && !$canCreateEvent) {
    $creditWarning = 'You have reached your event publishing credit limit (' . $totalEventCredits . ' events). Please upgrade your membership or remove an existing event.';
}

// =========================================================================
// Handle Form Submission (Save New or Update Existing Event)
// =========================================================================
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (isset($_POST['save_event']) || isset($_POST['save_post']) || (isset($_POST['form_name']) && $_POST['form_name'] === 'event_fields'))) {
    if (!isset($_POST['form_name'])) {
        $_POST['form_name'] = 'event_fields';
    }
    if (!isset($_POST['user_id'])) {
        $_POST['user_id'] = $userId;
    }
    if ($existingPost && !isset($_POST['post_id'])) {
        $_POST['post_id'] = $existingPost['post_id'];
    }

    if (!$existingPost && !$canPostEvents) {
        $saveError = 'Your current membership plan (' . $planName . ') does not allow publishing events.';
    } elseif (!$existingPost && !$canCreateEvent) {
        $saveError = 'Event credit limit reached. You cannot publish additional events.';
    } else {
        $subRes = handleDynamicFormSubmission($_POST, $_FILES, $pdo);
        if ($subRes['status'] === 'success') {
            unset($_SESSION['bd_events_last_sync']);
            $baseSitePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
            header('Location: ' . $baseSitePath . '/account/events/view.php?saved=1');
            exit;
        } else {
            $saveError = $subRes['message'] ?? 'Failed to save event.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $existingPost ? 'Edit Event' : 'Add New Event' ?> - <?= htmlspecialchars($userName) ?> | StitchShe</title>
    <link rel="icon" type="image/webp" href="https://stitchshe.directoryup.com/images/noun-de6eae-photo-9886-small.webp">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background-color: #f4f6f9;
            color: #333333;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Top White Header Bar */
        .header-top {
            background: #ffffff;
            border-bottom: 1px solid #e5e7eb;
            padding: 10px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .header-left-wrap {
            display: flex;
            align-items: center;
            gap: 18px;
        }
        .header-mobile-toggle {
            display: none;
            background: transparent;
            border: none;
            font-size: 20px;
            color: #333333;
            cursor: pointer;
            padding: 4px;
            align-items: center;
            justify-content: center;
        }
        .header-logo img {
            height: 38px;
            width: auto;
            display: block;
        }

        /* User Header Dropdown */
        .header-user-menu {
            position: relative;
            cursor: pointer;
            user-select: none;
        }
        .header-user-btn {
            display: flex;
            align-items: center;
            gap: 9px;
            background: #f8fafc;
            padding: 4px 12px 4px 5px;
            border-radius: 20px;
            border: 1px solid #e2e8f0;
        }
        .header-user-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            object-fit: cover;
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
        .dropdown-panel {
            display: none;
            position: absolute;
            right: 0;
            top: 115%;
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
            min-width: 250px;
            padding: 14px 16px;
            z-index: 1050;
        }
        .dropdown-panel.show {
            display: block;
        }
        .dropdown-user-title {
            font-size: 13.5px;
            font-weight: 700;
            color: #192a56;
            margin-bottom: 2px;
        }
        .dropdown-user-sub {
            font-size: 11.5px;
            color: #6c757d;
            margin-bottom: 12px;
        }
        .dropdown-btn-action {
            background: #192a56;
            color: #ffffff;
            font-size: 12.5px;
            font-weight: 600;
            padding: 8px 12px;
            border-radius: 4px;
            text-align: center;
            text-decoration: none;
            display: block;
            margin-bottom: 8px;
        }
        .dropdown-logout-wrap {
            text-align: right;
            padding-top: 4px;
        }
        .dropdown-logout-link {
            color: #6c757d;
            font-size: 11.5px;
            text-decoration: none;
        }

        /* Dark Navy Main Navigation Bar */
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
        }

        /* Page Layout */
        .page-body-container {
            display: flex;
            flex: 1;
            width: 100%;
        }

        .dashboard-content-area {
            flex: 1;
            padding: 24px 28px 60px;
            max-width: 1360px;
            margin: 0 auto;
            width: 100%;
        }
        .dashboard-wrapper {
            display: grid;
            grid-template-columns: 270px 1fr;
            gap: 24px;
            align-items: start;
        }

        /* Left Column */
        .left-column {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }
        .profile-card {
            background: #ffffff;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            padding: 22px 18px;
            text-align: center;
        }
        .profile-name {
            font-size: 17px;
            font-weight: 700;
            color: #212529;
            margin-bottom: 12px;
        }
        .profile-avatar-wrap {
            width: 110px;
            height: 110px;
            margin: 0 auto 15px;
            border-radius: 50%;
            overflow: hidden;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 3px solid #f1f5f9;
        }
        .profile-avatar-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .btn-view-public {
            background: #192a56;
            color: #ffffff;
            font-size: 12px;
            font-weight: 600;
            padding: 8px 14px;
            border-radius: 4px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin-bottom: 12px;
            width: 100%;
        }
        .member-id-text {
            font-size: 12px;
            font-weight: 700;
            color: #212529;
            margin-bottom: 2px;
        }
        .member-plan-text {
            font-size: 11px;
            color: #6c757d;
        }
        .btn-change-plan {
            background-color: #222222;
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
            background-color: #111111;
            color: #ffffff !important;
            text-decoration: none;
        }

        /* Sidebar Navigation */
        .sidebar-menu-card {
            background: #ffffff;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            overflow: hidden;
        }
        .menu-row {
            padding: 10px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-decoration: none;
            color: #333333;
            font-size: 12.5px;
            font-weight: 500;
            border-bottom: 1px solid #f1f5f9;
            cursor: pointer;
        }
        .menu-row:hover {
            background: #192a56;
            color: #ffffff;
        }
        .menu-row:hover .menu-row-left i,
        .menu-row:hover .menu-caret {
            color: #ffffff;
        }
        .menu-row-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .menu-row-left i {
            width: 16px;
            text-align: center;
            color: #555555;
            font-size: 13.5px;
        }
        .menu-badge {
            background: #e9ecef;
            color: #495057;
            font-size: 11px;
            font-weight: 600;
            padding: 1px 7px;
            border-radius: 10px;
        }
        .menu-sub-row {
            padding: 8px 14px 8px 26px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-decoration: none;
            color: #495057;
            font-size: 12px;
        }
        .menu-sub-row.active {
            background: #192a56;
            color: #ffffff;
            font-weight: 600;
        }
        .menu-sub-row.active .menu-sub-left i {
            color: #ffffff;
        }
        .menu-sub-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .menu-sub-left i {
            width: 16px;
            text-align: center;
            color: #555555;
            font-size: 13px;
        }

        /* Right Column */
        .right-column {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        /* Event Tabs Bar */
        .event-tabs-bar {
            display: flex;
            align-items: flex-end;
            margin-bottom: -1px;
            position: relative;
            z-index: 2;
            gap: 4px;
        }
        .event-tab-back {
            background: #f8f8f8;
            border: 1px solid #d5d9df;
            border-radius: 4px 4px 0 0;
            padding: 7px 18px;
            font-size: 13.5px;
            font-weight: 500;
            color: #333333;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .event-tab-back:hover {
            background: #eeeeee;
            color: #111111;
        }
        .event-tab-active {
            background: #ffffff;
            border: 1px solid #d5d9df;
            border-bottom: 1px solid #ffffff;
            border-radius: 4px 4px 0 0;
            padding: 7px 20px;
            font-size: 13.5px;
            font-weight: 600;
            color: #2c3e50;
            display: inline-flex;
            align-items: center;
        }

        /* Form Card */
        .event-form-card {
            background: #ffffff;
            border: 1px solid #d5d9df;
            border-radius: 0 4px 4px 4px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            padding: 24px 28px 45px;
        }

        /* Blue Alert Banner */
        .event-alert-banner {
            background: #5d718f;
            color: #ffffff;
            padding: 9px 16px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 22px;
        }
        .event-alert-banner-left {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .event-alert-banner-close {
            background: none;
            border: none;
            color: #ffffff;
            font-size: 18px;
            line-height: 1;
            cursor: pointer;
            padding: 0 4px;
            opacity: 0.85;
            transition: opacity 0.15s ease;
        }
        .event-alert-banner-close:hover {
            opacity: 1;
        }

        /* Form Styles for [form=event_fields] */
        .bd-event-form {
            width: 100%;
        }
        .event-form-section-title {
            font-size: 16px;
            font-weight: 700;
            color: #2c3e50;
            margin: 0 0 16px 0;
            padding: 0;
        }

        /* Top 2-Column Split: Fields & Add Image Box */
        .event-top-split-grid {
            display: grid;
            grid-template-columns: 1fr 310px;
            gap: 28px;
            align-items: start;
            margin-bottom: 20px;
        }
        @media (max-width: 900px) {
            .event-top-split-grid {
                grid-template-columns: 1fr;
            }
        }
        .event-split-left {
            display: flex;
            flex-direction: column;
            gap: 0;
        }
        .event-split-right {
            display: flex;
            flex-direction: column;
        }

        /* Image Upload Box (Matching Reference) */
        .event-image-box-wrapper {
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            background: #ffffff;
            padding: 26px 18px 22px;
            text-align: center;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
        }
        .event-image-box-icon {
            margin: 0 auto 10px;
            display: flex;
            justify-content: center;
        }
        .event-image-box-title {
            font-size: 12.5px;
            font-weight: 700;
            color: #2c3e50;
            letter-spacing: 0.5px;
            margin-bottom: 16px;
        }
        .btn-event-img-upload {
            background: #273c75;
            color: #ffffff !important;
            border: none;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            padding: 8px 16px;
            width: 100%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-bottom: 8px;
            transition: background 0.15s ease;
        }
        .btn-event-img-upload:hover {
            background: #1d2d58;
        }
        .btn-event-img-stock {
            background: #242424;
            color: #ffffff !important;
            border: none;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            padding: 8px 16px;
            width: 100%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-bottom: 12px;
            transition: background 0.15s ease;
        }
        .btn-event-img-stock:hover {
            background: #111111;
        }
        .event-image-box-help {
            font-size: 11px;
            color: #718096;
            margin-top: 4px;
        }

        /* Form Controls */
        .event-form-group {
            margin-bottom: 18px;
        }
        .event-field-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 6px;
        }
        .event-form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 13.5px;
            color: #333333;
            background: #ffffff;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .event-form-control:focus {
            border-color: #273c75;
            box-shadow: 0 0 0 2px rgba(39, 60, 117, 0.1);
        }
        .event-field-help {
            font-size: 11.5px;
            color: #8c97a7;
            margin-top: 4px;
        }

        /* Task 41: Event Ticket Setup & Event Additional Details Widget Styles */
        #event-ticket-setup-box {
            width: 100%;
            margin-bottom: 6px;
        }
        #event-ticket-setup-box .form-group,
        #eventFieldsForm .event-form-group:has(#event_organizer_name) .form-group {
            display: block;
            width: 100%;
            margin-bottom: 18px;
        }
        #event-ticket-setup-box .form-group > label,
        #eventFieldsForm .event-form-group:has(#event_organizer_name) .form-group > label {
            display: block;
            width: 100%;
            font-size: 13px;
            font-weight: 600;
            color: #2c3e50;
            margin: 0 0 6px 0;
            text-align: left;
        }
        #event-ticket-setup-box input.form-control,
        #eventFieldsForm .event-form-group:has(#event_organizer_name) input.form-control {
            display: block;
            width: 100%;
            box-sizing: border-box;
            height: 38px;
            padding: 8px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 13.5px;
            line-height: 1.4;
            color: #333333;
            background: #ffffff;
            outline: none;
            box-shadow: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        #event-ticket-setup-box input.form-control:focus,
        #eventFieldsForm .event-form-group:has(#event_organizer_name) input.form-control:focus {
            border-color: #273c75;
            box-shadow: 0 0 0 2px rgba(39, 60, 117, 0.1);
        }
        #event-ticket-setup-box input.form-control[readonly],
        #event-ticket-setup-box input.form-control[disabled],
        #eventFieldsForm .event-form-group:has(#event_organizer_name) input.form-control[readonly],
        #eventFieldsForm .event-form-group:has(#event_organizer_name) input.form-control[disabled] {
            background: #f1f5f9;
            color: #64748b;
            cursor: not-allowed;
        }
        #event-ticket-setup-box .help-block,
        #eventFieldsForm .event-form-group:has(#event_organizer_name) .help-block {
            display: block;
            width: 100%;
            font-size: 11.5px;
            line-height: 1.4;
            color: #8c97a7;
            margin: 4px 0 0 0;
            text-align: left;
        }
        #event-ticket-setup-box .form-group.has-error input.form-control,
        #eventFieldsForm .event-form-group:has(#event_organizer_name) .form-group.has-error input.form-control {
            border-color: #dc2626;
        }
        #event-ticket-setup-box .form-group.has-error .help-block,
        #eventFieldsForm .event-form-group:has(#event_organizer_name) .form-group.has-error .help-block {
            color: #dc2626;
        }

        /* Radio Toggle Group */
        .event-radio-group-inline {
            display: flex;
            align-items: center;
            gap: 18px;
            padding: 4px 0;
        }
        .event-radio-inline {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: #333333;
            cursor: pointer;
        }

        /* Map Box Container */
        .event-map-box-container {
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            background: #ffffff;
            padding: 14px;
            margin-bottom: 18px;
        }
        .map-search-input {
            margin-bottom: 12px;
        }

        /* Save Changes Block Button */
        .btn-event-save-block {
            background: #273c75;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            width: 100%;
            padding: 11px 24px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 24px;
            transition: background 0.15s ease;
            text-align: center;
        }
        .btn-event-save-block:hover {
            background: #1b2a54;
        }

        /* Alerts */
        .alert-custom {
            padding: 12px 16px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 13.5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-danger {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
        .alert-warning {
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
        }

        /* ==========================================================================
           RESPONSIVE DESIGN (Desktop 1920px/1366px, Tablet 768px, Mobile 375px)
           ========================================================================== */
        @media (min-width: 993px) {
            .header-mobile-toggle {
                display: none !important;
            }
            .left-column {
                display: flex !important;
            }
        }

        @media (max-width: 992px) {
            html, body {
                width: 100% !important;
                max-width: 100vw !important;
                overflow-x: hidden !important;
                position: relative !important;
                touch-action: pan-y !important;
            }
            .header-top {
                padding: 10px 18px !important;
            }
            .header-mobile-toggle {
                display: inline-flex !important;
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
            .page-body-container {
                width: 100% !important;
                flex-direction: column !important;
                overflow-x: hidden !important;
            }
            .dashboard-content-area {
                padding: 18px 16px 40px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .dashboard-wrapper {
                display: flex !important;
                flex-direction: column !important;
                grid-template-columns: 1fr !important;
                gap: 20px !important;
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
            .event-tabs-bar {
                overflow-x: auto !important;
                overflow-y: hidden !important;
                flex-wrap: nowrap !important;
                -webkit-overflow-scrolling: touch !important;
                scrollbar-width: none !important;
                width: 100% !important;
                padding-bottom: 1px !important;
            }
            .event-tabs-bar::-webkit-scrollbar {
                display: none !important;
            }
            .event-tab-back,
            .event-tab-active {
                flex-shrink: 0 !important;
                padding: 8px 16px !important;
                font-size: 13px !important;
            }
            .event-form-card {
                padding: 24px 20px 36px !important;
                border-radius: 4px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .event-top-split-grid {
                grid-template-columns: 1fr !important;
                gap: 20px !important;
            }
        }

        @media (max-width: 768px) {
            .header-top {
                padding: 10px 14px !important;
            }
            .dashboard-content-area {
                padding: 14px 12px 35px !important;
            }
            .dashboard-wrapper {
                gap: 16px !important;
            }
            .event-form-card {
                padding: 20px 16px 30px !important;
            }
            .event-alert-banner {
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 8px !important;
                padding: 10px 12px !important;
                font-size: 12.5px !important;
                position: relative !important;
            }
            .event-alert-banner-close {
                position: absolute !important;
                right: 8px !important;
                top: 8px !important;
            }
            .event-top-split-grid {
                gap: 16px !important;
            }
            .event-split-right {
                width: 100% !important;
            }
            .event-image-box-wrapper {
                padding: 20px 14px 18px !important;
            }
            .event-radio-group-inline {
                flex-wrap: wrap !important;
                gap: 12px !important;
            }
            .event-map-box-container {
                padding: 10px !important;
            }
        }

        @media (max-width: 480px) {
            .header-top {
                padding: 8px 12px !important;
            }
            .header-left-wrap {
                gap: 10px !important;
            }
            .header-logo img {
                height: 32px !important;
                max-width: 120px !important;
            }
            .header-user-btn {
                padding: 3px 8px 3px 4px !important;
                gap: 6px !important;
            }
            .header-user-avatar {
                width: 26px !important;
                height: 26px !important;
            }
            .header-user-name {
                font-size: 11.5px !important;
                max-width: 85px !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
                white-space: nowrap !important;
            }
            .dropdown-panel {
                right: 0 !important;
                min-width: 240px !important;
                max-width: calc(100vw - 20px) !important;
            }
            .dashboard-content-area {
                padding: 10px 8px 25px !important;
            }
            .event-form-card {
                padding: 16px 12px 24px !important;
            }
            .event-tabs-bar {
                gap: 2px !important;
            }
            .event-tab-back,
            .event-tab-active {
                padding: 6px 10px !important;
                font-size: 12px !important;
            }
            .profile-card {
                padding: 16px 12px !important;
            }
            .profile-avatar-wrap {
                width: 90px !important;
                height: 90px !important;
                margin-bottom: 10px !important;
            }
            .profile-name {
                font-size: 16px !important;
                margin-bottom: 8px !important;
            }
            .menu-row {
                padding: 9px 10px !important;
                font-size: 12px !important;
            }
            .menu-sub-row {
                padding: 7px 10px 7px 20px !important;
                font-size: 11.5px !important;
            }
            .event-form-section-title {
                font-size: 15px !important;
                margin-bottom: 12px !important;
            }
            .btn-event-save-block {
                font-size: 13.5px !important;
                padding: 10px 16px !important;
            }
        }
    </style>
</head>
<body>

    <!-- Top White Header -->
    <header class="header-top">
        <div class="header-left-wrap">
            <button type="button" class="header-mobile-toggle" onclick="toggleMobileSidebar()" aria-label="Toggle Navigation">
                <i class="fa fa-bars"></i>
            </button>
            <a href="../home.php" class="header-logo">
                <img src="<?= htmlspecialchars($headerLogoPath) ?>" alt="StitchShe">
            </a>
        </div>

        <div class="header-user-menu" id="userMenuWrap" onclick="toggleUserDropdown(event)">
            <div class="header-user-btn">
                <img src="<?= htmlspecialchars($avatarPath) ?>" alt="<?= htmlspecialchars($userName) ?>" class="header-user-avatar" onerror="if(this.src.indexOf('stitchshe.directoryup.com')===-1 && '<?= htmlspecialchars($avatarFile) ?>'){this.src='https://stitchshe.directoryup.com/pictures/profile/<?= htmlspecialchars($avatarFile) ?>';}">
                <span class="header-user-name">Welcome, <?= htmlspecialchars($firstName) ?></span>
                <i class="fa fa-caret-down header-user-caret"></i>
            </div>
            <div class="dropdown-panel" id="userDropdownPanel">
                <div class="dropdown-user-title"><?= htmlspecialchars($userName) ?></div>
                <div class="dropdown-user-sub"><?= htmlspecialchars($planName) ?></div>
                <a href="<?= htmlspecialchars($publicListingUrl) ?>" class="dropdown-btn-action">
                    View Public Listing
                </a>
                <div class="dropdown-logout-wrap">
                    <a href="../../login.php?action=logout" class="dropdown-logout-link">Log Out</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Dark Navy Main Navigation -->
    <?php if (empty($planCtx['hide_main_menu'])): ?>
    <nav class="main-navbar">
        <div class="main-nav-inner">
            <a href="../../index.php" class="nav-link-item">Home</a>
            <a href="#" class="nav-link-item">Categories</a>
            <a href="#" class="nav-link-item">Search Directory</a>
            <a href="#" class="nav-link-item">Website Blog</a>
            <a href="#" class="nav-link-item">About Us</a>
            <a href="#" class="nav-link-item">Media Galleries</a>
            <a href="#" class="nav-link-item">Articles</a>
            <a href="#" class="nav-link-item">Job</a>
        </div>
    </nav>
    <?php endif; ?>

    <!-- Page Body Container -->
    <div class="page-body-container">
        <!-- Main Dashboard Content Area -->
        <div class="dashboard-content-area">
            <main class="dashboard-wrapper">

                <!-- LEFT SIDEBAR -->
                <?php
                $activeMenu = 'events';
                include __DIR__ . '/../member_sidebar.php';
                unset($activeMenu);
                ?>

                <!-- Right Column: Form Container -->
                <section class="right-column">
                    <?php if ($saveError): ?>
                        <div class="alert-custom alert-danger">
                            <i class="fa fa-exclamation-circle"></i>
                            <span><?= htmlspecialchars($saveError) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($creditWarning): ?>
                        <div class="alert-custom alert-warning">
                            <i class="fa fa-exclamation-triangle"></i>
                            <span><?= htmlspecialchars($creditWarning) ?></span>
                        </div>
                    <?php endif; ?>

                    <!-- Tab Header (Matching Reference) -->
                    <div class="event-tabs-bar">
                        <a href="view.php" class="event-tab-back">
                            <i class="fa fa-reply"></i> Go Back
                        </a>
                        <div class="event-tab-active">
                            <?= $existingPost ? 'Edit Event' : 'New Event' ?>
                        </div>
                    </div>

                    <!-- Main Form Card -->
                    <div class="event-form-card">
                        <!-- Alert Banner Matching Synchronized Plan Quota -->
                        <div class="event-alert-banner" id="eventAlertBanner" style="<?= (!$existingPost && (!$canPostEvents || !$canCreateEvent)) ? 'background:#fef2f2;border-color:#fecaca;color:#991b1b;' : '' ?>">
                            <div class="event-alert-banner-left">
                                <i class="fa <?= (!$existingPost && (!$canPostEvents || !$canCreateEvent)) ? 'fa-exclamation-triangle' : 'fa-check-circle' ?>"></i>
                                <span>
                                    <?php if (!$canPostEvents): ?>
                                        Event Publishing Is Disabled on Your Plan (<?= htmlspecialchars($planName) ?>)
                                    <?php elseif ($isUnlimitedEvents): ?>
                                        Unlimited Event Posts Allowed on <?= htmlspecialchars($planName) ?>
                                    <?php else: ?>
                                        You Can Post Up To <?= $totalEventCredits ?> Event Posts (Remaining: <?= $remainingEventCredits ?>)
                                    <?php endif; ?>
                                </span>
                            </div>
                            <button type="button" class="event-alert-banner-close" onclick="document.getElementById('eventAlertBanner').style.display='none';" aria-label="Close">&times;</button>
                        </div>

                        <?php if (!empty($saveError)): ?>
                        <div style="margin:12px 0; padding:12px 14px; background:#fef2f2; border:1px solid #fecaca; color:#991b1b; border-radius:6px; font-weight:600;">
                            <?= htmlspecialchars($saveError) ?>
                        </div>
                        <?php endif; ?>

                        <?php if (!$existingPost && (!$canPostEvents || !$canCreateEvent)): ?>
                        <div style="padding:18px; background:#fffbeb; border:1px solid #fde68a; border-radius:8px; color:#92400e;">
                            <p style="margin:0 0 12px 0; font-weight:600;"><?= htmlspecialchars($creditWarning) ?></p>
                            <?php if (!empty($planCtx['upgrade_plans'])): $upId = (int)array_key_first($planCtx['upgrade_plans']); ?>
                                <a href="../../checkout/<?= $upId ?>" style="display:inline-block; padding:8px 16px; background:#192a56; color:#fff; border-radius:6px; text-decoration:none; font-weight:600;">Upgrade Membership Plan</a>
                            <?php endif; ?>
                        </div>
                        <?php else: ?>
                        <!-- Dynamic Brilliant Directories Form rendered via Shortcode [form=event_fields] -->
                        <?= renderBdFormShortcode('[form=event_fields]', [
                            'pdo' => $pdo,
                            'user_id' => $userId,
                            'post_id' => $editPostId,
                            'post' => $existingPost
                        ]) ?>
                        <?php endif; ?>
                    </div>
                </section>

            </main>
        </div>
    </div>

    <script>
        function toggleMobileSidebar() {
            var sidebar = document.getElementById('sidebarContainer');
            if (sidebar) {
                var isHidden = window.getComputedStyle(sidebar).display === 'none';
                sidebar.style.display = isHidden ? 'flex' : 'none';
            }
        }
        function toggleUserDropdown(e) {
            e.stopPropagation();
            var p = document.getElementById('userDropdownPanel');
            if (p) p.classList.toggle('show');
        }
        document.addEventListener('click', function(e) {
            var p = document.getElementById('userDropdownPanel');
            if (p && p.classList.contains('show') && !e.target.closest('#userMenuWrap')) {
                p.classList.remove('show');
            }
        });
    </script>
</body>
</html>
