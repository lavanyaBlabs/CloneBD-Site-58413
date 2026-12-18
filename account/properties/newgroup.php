<?php
// account/properties/newgroup.php - Add / Edit Property (Dynamic Brilliant Directories Form Builder Integration)
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../api-contact-form.php';
require_once __DIR__ . '/../../widgets_upload_service.php';
require_once __DIR__ . '/../../bd_template_helpers.php';

// Bareword constants for PHP 8 compatibility with BD widgets
if (!defined('userid')) define('userid', 'userid');
if (!defined('user_id')) define('user_id', 'user_id');
if (!defined('data_id')) define('data_id', 'data_id');
if (!defined('post_tags')) define('post_tags', 'post_tags');
if (!defined('WEBSITE_DB')) define('WEBSITE_DB', 'launc58413_directory');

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
$_COOKIE['userid'] = (string)$userId;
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
// Dynamic Property Credit & Permission Calculation from Synchronized Plan
// =========================================================================
$propQuota = bd_get_member_post_quota($userId, 12, $planCtx, $pdo);
$canPostProperties = (bool)$propQuota['can_post'];
$isUnlimitedProperties = (bool)$propQuota['is_unlimited'];
$totalPropertyCredits = (int)$propQuota['limit'];
$memberCounts = bd_get_member_post_counts($userId, $pdo);
$usedPropertyCredits = (int)$propQuota['used'];
$remainingPropertyCredits = (int)$propQuota['remaining'];
$canCreateProperty = (bool)$propQuota['can_create'];
$maxPropertyPhotos = (int)$propQuota['max_photos'];

// Check if Editing Existing Property
$editGroupId = (int)($_GET['group_id'] ?? $_GET['id'] ?? $_POST['group_id'] ?? 0);
$editGroupToken = rtrim(trim((string)($_GET['group_token'] ?? $_GET['token'] ?? '')), '/');
if ($editGroupId <= 0 && !empty($editGroupToken) && $pdo) {
    try {
        $stmtTok = $pdo->prepare("SELECT group_id FROM users_portfolio_groups WHERE group_token = ? AND user_id = ? LIMIT 1");
        $stmtTok->execute([$editGroupToken, $userId]);
        $editGroupId = (int)$stmtTok->fetchColumn();
    } catch (\Throwable $e) {}
}

$existingGroup = null;
if ($editGroupId > 0 && $pdo) {
    $stmtE = $pdo->prepare("SELECT * FROM users_portfolio_groups WHERE group_id = ? AND user_id = ? LIMIT 1");
    $stmtE->execute([$editGroupId, $userId]);
    $existingGroup = $stmtE->fetch(PDO::FETCH_ASSOC);
}

if (!$existingGroup && (!empty($editGroupToken) || $editGroupId > 0) && function_exists('syncPropertiesWithBdApi') && $pdo) {
    syncPropertiesWithBdApi($pdo, $userId);
    if ($editGroupId <= 0 && !empty($editGroupToken)) {
        try {
            $stmtTok = $pdo->prepare("SELECT group_id FROM users_portfolio_groups WHERE group_token = ? AND user_id = ? LIMIT 1");
            $stmtTok->execute([$editGroupToken, $userId]);
            $editGroupId = (int)$stmtTok->fetchColumn();
        } catch (\Throwable $e) {}
    }
    if ($editGroupId > 0) {
        try {
            $stmtE = $pdo->prepare("SELECT * FROM users_portfolio_groups WHERE group_id = ? AND user_id = ? LIMIT 1");
            $stmtE->execute([$editGroupId, $userId]);
            $existingGroup = $stmtE->fetch(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {}
    }
}

if ($existingGroup) {
    if (empty($editGroupToken) && !empty($existingGroup['group_token'])) {
        $editGroupToken = (string)$existingGroup['group_token'];
    }
    try {
        $stmtPhoto = $pdo->prepare("SELECT file FROM users_portfolio WHERE group_id = ? AND user_id = ? ORDER BY photo_id ASC LIMIT 1");
        $stmtPhoto->execute([$editGroupId, $userId]);
        $photoFile = $stmtPhoto->fetchColumn();
        if ($photoFile && empty($existingGroup['post_image'])) {
            $existingGroup['post_image'] = '../../pictures/properties/' . $photoFile;
        }
    } catch (Throwable $e) {}
}

// Check credit balance if creating NEW property
$creditWarning = '';
if (!$existingGroup && !$canPostProperties) {
    $creditWarning = 'Property publishing is not enabled for your current membership plan (' . $planName . '). Please upgrade your membership plan to publish properties.';
} elseif (!$existingGroup && !$canCreateProperty) {
    $creditWarning = 'You have reached your property publishing credit limit (' . $totalPropertyCredits . ' properties). Please upgrade your membership or remove an existing property.';
}

// =========================================================================
// Handle Form Submission (Save New or Update Existing Property)
// =========================================================================
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (isset($_POST['save_property']) || isset($_POST['save_post']) || (isset($_POST['form_name']) && $_POST['form_name'] === 'property_listing'))) {
    if (!isset($_POST['form_name'])) {
        $_POST['form_name'] = 'property_listing';
    }
    if (!isset($_POST['user_id'])) {
        $_POST['user_id'] = $userId;
    }
    if ($existingGroup && !isset($_POST['group_id'])) {
        $_POST['group_id'] = $existingGroup['group_id'];
    }

    if (!$existingGroup && !$canPostProperties) {
        $saveError = 'Your current membership plan (' . $planName . ') does not allow publishing properties.';
    } elseif (!$existingGroup && !$canCreateProperty) {
        $saveError = !empty($propQuota['requires_payment'])
            ? ('Extra post payment of ₹' . number_format((float)($propQuota['price_extra'] ?? 0), 2) . ' is required to publish additional properties.')
            : 'Property credit limit reached. You cannot publish additional properties.';
    } else {
        if (function_exists('bd_resolve_post_approval_status')) {
            $rawPropStatus = (int)($_POST['group_status'] ?? $_POST['post_status'] ?? 1);
            if (!$existingGroup) {
                $resolvedPropStatus = bd_resolve_post_approval_status($rawPropStatus, $propQuota, 12);
                $_POST['group_status'] = $resolvedPropStatus;
                if (isset($_POST['post_status'])) {
                    $_POST['post_status'] = $resolvedPropStatus;
                }
            } elseif (function_exists('bd_get_effective_post_approval') && bd_get_effective_post_approval(12, $propQuota) === 'admin_control' && (int)($existingGroup['group_status'] ?? 0) !== 1 && $rawPropStatus === 1) {
                $_POST['group_status'] = 0;
                if (isset($_POST['post_status'])) {
                    $_POST['post_status'] = 0;
                }
            }
        }
        $subRes = handleDynamicFormSubmission($_POST, $_FILES, $pdo);
        if ($subRes['status'] === 'success') {
            unset($_SESSION['bd_properties_last_sync']);
            $finalId = (int)($subRes['record_id'] ?? $subRes['group_id'] ?? 0);
            $finalToken = '';
            if ($finalId > 0 && $pdo) {
                try {
                    $stmtT = $pdo->prepare("SELECT group_token FROM users_portfolio_groups WHERE group_id = ? AND user_id = ? LIMIT 1");
                    $stmtT->execute([$finalId, $userId]);
                    $finalToken = (string)$stmtT->fetchColumn();
                } catch (\Throwable $e) {}
            }
            if (empty($finalToken) && !empty($editGroupToken)) {
                $finalToken = $editGroupToken;
            }

            // If creating NEW property, redirect to upload tab immediately so user can upload photos
            $targetTab = (!empty($existingGroup)) ? ($activeTab ?: 'details') : 'upload';
            $redirectParam = !empty($finalToken) ? ('token=' . urlencode($finalToken)) : ('group_id=' . $finalId);
            $baseSitePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
            $redirectUrl = $baseSitePath . '/account/properties/newgroup.php?' . $redirectParam . '&tab=' . urlencode($targetTab) . '&saved=1';

            if (isset($_POST['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(array_merge($subRes, [
                    'redirect_url' => $redirectUrl,
                    'token' => $finalToken
                ]));
                exit;
            }

            header('Location: ' . $redirectUrl);
            exit;
        } else {
            $saveError = $subRes['message'] ?? 'Failed to save property.';
        }
    }
}

// Photo Management AJAX Endpoints (Two-Way API Synchronization)
if (isset($_POST['action']) || isset($_GET['action'])) {
    $photoAction = $_POST['action'] ?? $_GET['action'] ?? '';

    // Upload Photos
    if ($photoAction === 'upload_photos' || (isset($_GET['mfaction']) && $_GET['mfaction'] === 'upload_image')) {
        $targetGroupId = (int)($_POST['group_id'] ?? $_GET['group_id'] ?? $editGroupId);
        $files = $_FILES['photos'] ?? $_FILES['_file'] ?? $_FILES['file'] ?? $_FILES;
        $res = handlePropertyPhotoUpload($pdo, $userId, $targetGroupId, $files);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($res);
        exit;
    }

    // Save Photo Display Order
    if ($photoAction === 'save_photo_order' || (isset($_GET['subaction']) && $_GET['subaction'] === 'saveorder')) {
        $targetGroupId = (int)($_POST['group_id'] ?? $_GET['group_id'] ?? $editGroupId);
        $orderRaw = $_POST['order'] ?? $_GET['order'] ?? $_GET['items'] ?? [];
        if (is_string($orderRaw)) {
            $decoded = json_decode($orderRaw, true);
            $orderRaw = is_array($decoded) ? $decoded : explode(',', $orderRaw);
        }
        $res = handlePropertyPhotoReorder($pdo, $userId, $targetGroupId, is_array($orderRaw) ? $orderRaw : []);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($res);
        exit;
    }

    // Save Photo Details (Title, Description, Move to Group)
    if ($photoAction === 'save_photo_details') {
        $targetGroupId = (int)($_POST['group_id'] ?? $_GET['group_id'] ?? $editGroupId);
        $photosData = $_POST['photos'] ?? [];
        if (is_string($photosData)) {
            $decoded = json_decode($photosData, true);
            $photosData = is_array($decoded) ? $decoded : [];
        }
        $res = handlePropertyPhotoDetailsUpdate($pdo, $userId, $targetGroupId, is_array($photosData) ? $photosData : []);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($res);
        exit;
    }

    // Delete Photo
    if ($photoAction === 'delete_photo' || (isset($_GET['mfaction']) && $_GET['mfaction'] === 'delete_photo')) {
        $targetGroupId = (int)($_POST['group_id'] ?? $_GET['group_id'] ?? $editGroupId);
        $targetPhotoId = (int)($_POST['photo_id'] ?? $_GET['photo_id'] ?? 0);
        $res = handlePropertyPhotoDelete($pdo, $userId, $targetGroupId, $targetPhotoId);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($res);
        exit;
    }

    // Rotate Photo
    if ($photoAction === 'rotate_photo') {
        $targetGroupId = (int)($_POST['group_id'] ?? $_GET['group_id'] ?? $editGroupId);
        $targetPhotoId = (int)($_POST['photo_id'] ?? $_GET['photo_id'] ?? 0);
        $res = handlePropertyPhotoRotate($pdo, $userId, $targetGroupId, $targetPhotoId);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($res);
        exit;
    }

    // Get Photos
    if ($photoAction === 'get_photos') {
        $targetGroupId = (int)($_GET['group_id'] ?? $_POST['group_id'] ?? $editGroupId);
        $photos = [];
        if ($targetGroupId > 0 && $pdo) {
            $stmtPhotos = $pdo->prepare("SELECT photo_id, group_id, file, title, `order`, status, group_cover FROM users_portfolio WHERE group_id = ? AND user_id = ? ORDER BY `order` ASC, photo_id ASC");
            $stmtPhotos->execute([$targetGroupId, $userId]);
            $photos = $stmtPhotos->fetchAll(PDO::FETCH_ASSOC);
            foreach ($photos as &$pr) {
                $f = (string)($pr['file'] ?? '');
                if (strpos($f, 'http://') === 0 || strpos($f, 'https://') === 0) {
                    $pr['url'] = $f;
                } elseif (strpos($f, '/') === 0) {
                    $pr['url'] = '../..' . $f;
                } else {
                    $pr['url'] = '../../pictures/properties/' . $f;
                }
            }
            unset($pr);
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'success', 'photos' => $photos]);
        exit;
    }
}

$activeTab = $_GET['tab'] ?? 'details';
if (!in_array($activeTab, ['details', 'upload', 'order'], true)) {
    $activeTab = 'details';
}

$renderedUploadWidget = '';
$renderedOrderWidget = '';
$currentPhotos = [];
$otherGroups = [];

if ($existingGroup && $editGroupId > 0) {
    // Two-way sync photos for this property from Brilliant Directories API
    if (function_exists('syncPropertyPhotosWithBdApi') && $pdo) {
        syncPropertyPhotosWithBdApi($pdo, $userId, $editGroupId);
    }

    $w = [
        'website_id' => 58413,
        'website_url' => 'stitchshe.directoryup.com',
        'database' => 'launc58413_directory',
        'photo_folder' => 'photos',
        'default_add_post_url' => 'newgroup.php',
        'default_view_post_url' => 'view.php',
        'default_edit_post_url' => 'newgroup.php?token=',
        'default_delete_post_url' => 'view.php?action=delete&token=',
        'default_edit_group_post_url' => 'newgroup',
        'default_add_group_post_url' => 'newgroup',
        'default_addphotos_group_post_url' => 'uploadphotos'
    ];
    $dc = getDataCategory(12, 'data_id', $w);
    $GLOBALS['dc'] = $dc;
    $GLOBALS['w'] = $w;
    $GLOBALS['user_data'] = &$userData;
    $GLOBALS['user'] = &$userData;
    $GLOBALS['label'] = bd_get_website_labels();
    $GLOBALS['label']['photo_albums_select_images_upload'] = $GLOBALS['label']['photo_albums_select_images_upload'] ?? 'Upload Photos';

    // 1. Fetch & Evaluate Widget 1: [widget=bootstrap theme - account - photo albums upload form]
    $widgetUploadName = 'Bootstrap Theme - Account - Photo Albums Upload Form';
    $widgetUploadCode = bd_fetch_widget_from_api($widgetUploadName);
    $cleanUploadCode = preg_replace('/require_once\([^)]*bd_ftp_manager\.php[^)]*\);?/i', '', $widgetUploadCode);
    $cleanUploadCode = preg_replace('/^<\?(php)?/i', '', $cleanUploadCode);

    $_GET['mfaction'] = $_GET['mfaction'] ?? '';

    $oldErr = error_reporting(0);
    ob_start();
    try {
        eval($cleanUploadCode);
    } catch (\Throwable $e) {
        echo '<!-- Upload Widget Error: ' . htmlspecialchars($e->getMessage()) . ' -->';
    } finally {
        error_reporting($oldErr);
    }
    $renderedUploadWidget = ob_get_clean();
    $renderedUploadWidget = replaceBdTokens($renderedUploadWidget, $userData, $userData, ['w' => $w, 'label' => $GLOBALS['label'], 'dc' => $GLOBALS['dc']]);

    // 2. Fetch & Evaluate Widget 2: [widget=Bootstrap Theme - Account - Photo Albums Order Photos]
    $widgetOrderName = 'Bootstrap Theme - Account - Photo Albums Order Photos';
    $widgetOrderCode = bd_fetch_widget_from_api($widgetOrderName);
    $cleanOrderCode = preg_replace('/<\?(\s)/i', '<?php$1', $widgetOrderCode);
    $cleanOrderCode = preg_replace('/<script>\s*<style>/i', '<style>', $cleanOrderCode);
    $cleanOrderCode = preg_replace('/brilliantDirectories::cdnUrl\(\)/i', "'https://stitchshe.directoryup.com'", $cleanOrderCode);
    $_SERVER['jquery_ui_loaded'] = true;

    $groupOrderData = [
        'mysql_results' => mysql('launc58413_directory', "SELECT * FROM users_portfolio WHERE group_id = " . (int)$editGroupId . " AND user_id = " . (int)$userId . " ORDER BY `order` ASC, photo_id ASC")
    ];
    $group = $groupOrderData;

    $oldErr = error_reporting(0);
    ob_start();
    try {
        eval('?>' . $cleanOrderCode);
    } catch (\Throwable $e) {
        error_log('Order Widget Error in newgroup.php: ' . $e->getMessage());
    } finally {
        error_reporting($oldErr);
    }
    $renderedOrderWidget = ob_get_clean();
    $renderedOrderWidget = replaceBdTokens($renderedOrderWidget, $userData, $userData, ['w' => $w, 'label' => $GLOBALS['label'], 'dc' => $GLOBALS['dc']]);

    // Ensure image paths resolve correctly on localhost
    $renderedOrderWidget = str_replace(
        ['src="/photos/display/', 'src="//display/', 'src="/display/'],
        'src="../../photos/display/',
        $renderedOrderWidget
    );

    // Add safe onerror fallback that never loops infinitely (only to images outside <script> blocks)
    $renderedOrderWidget = preg_replace_callback(
        '/(<script\b[^>]*>[\s\S]*?<\/script>)|<img\b([^>]*?)(?:\s*\/)?>/i',
        function ($matches) {
            if (!empty($matches[1])) {
                return $matches[1];
            }
            return '<img ' . $matches[2] . ' onerror="if(this.dataset.fallback){this.onerror=null;this.src=\'https://stitchshe.directoryup.com/images/default-thumbnail.png\';}else{this.dataset.fallback=1;this.src=\'https://stitchshe.directoryup.com/photos/display/\'+this.src.split(\'/\').pop();}">';
        },
        $renderedOrderWidget
    );

    // Transform header text to "Arrange Photo Display Order" to match reference photo
    $renderedOrderWidget = str_replace(
        'Arrange Photo Order',
        'Arrange Photo Display Order',
        $renderedOrderWidget
    );

    // Update cover image label to "Cover Image"
    $renderedOrderWidget = str_replace(
        'content: "Photo Album Cover Image";',
        'content: "Cover Image";',
        $renderedOrderWidget
    );

    // Update « Back To All Album Properties button's <a> tag href to /CloneBD-Site-58413/account/properties/view.php
    $renderedOrderWidget = preg_replace(
        '/<a\b[^>]*\bhref=([\'"])[^\'"]*?\1[^>]*>.*?<\/a>/is',
        '<a class="btn btn-danger btn-lg bd-order-back-btn" href="/CloneBD-Site-58413/account/properties/view.php">&laquo; Back To All Properties</a>',
        $renderedOrderWidget,
        1
    );

    // Fetch current photos for gallery rendering in Tab 2
    if ($pdo) {
        $stmtCur = $pdo->prepare("SELECT * FROM users_portfolio WHERE group_id = ? AND user_id = ? ORDER BY `order` ASC, photo_id ASC");
        $stmtCur->execute([$editGroupId, $userId]);
        $currentPhotos = $stmtCur->fetchAll(PDO::FETCH_ASSOC);

        // Fetch other property groups for Move to... dropdown
        try {
            $stmtOg = $pdo->prepare("SELECT group_id, group_name FROM users_portfolio_groups WHERE user_id = ? AND group_id != ? AND data_id = 12 ORDER BY group_name ASC");
            $stmtOg->execute([$userId, $editGroupId]);
            $otherGroups = $stmtOg->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $otherGroups = [];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $existingGroup ? 'Edit Property' : 'Add New Property' ?> - <?= htmlspecialchars($userName) ?> | StitchShe</title>
    <link rel="icon" type="image/webp" href="https://stitchshe.directoryup.com/images/noun-de6eae-photo-9886-small.webp">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jqueryui-touch-punch/0.2.3/jquery.ui.touch-punch.min.js"></script>
    <script>
    function numberWithCommas(e) {
        if (e === undefined || e === null) return '';
        return e.toString().replace(/\D/g, "").replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    }
    </script>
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

        /* Page Body Container */
        .page-body-container {
            display: flex;
            flex: 1;
            width: 100%;
        }

        /* Main Dashboard Content Area */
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

        /* Profile Card */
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
        #sidebarContainer .profile-card .btn-change-plan {
            display: block;
            width: 100%;
            margin-top: 5px;
            padding: 5px 10px;
            background-color: rgb(34, 34, 34);
            color: rgb(250, 250, 250);
            border: 1px solid rgb(34, 34, 34);
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            line-height: 18px;
            text-align: center;
            text-decoration: none;
            box-shadow: none;
            cursor: pointer;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        #sidebarContainer .profile-card .btn-change-plan:hover,
        #sidebarContainer .profile-card .btn-change-plan:focus,
        #sidebarContainer .profile-card .btn-change-plan:active {
            background-color: rgba(34, 34, 34, 0.95);
            border-color: rgb(34, 34, 34);
            color: rgb(250, 250, 250);
            text-decoration: none;
            outline: 0;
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

        /* Properties Edit Mode Tab Bar (3 Tabs: Edit Property, Upload Photos, Photo Display Order) */
        .event-tabs-bar {
            display: flex;
            align-items: flex-end;
            margin-bottom: -1px;
            position: relative;
            z-index: 2;
            gap: 3px;
        }
        .event-tab-back {
            background: #ffffff;
            border: 1px solid #d5d9df;
            border-bottom: 1px solid #d5d9df;
            border-radius: 4px 4px 0 0;
            padding: 8px 16px;
            font-size: 13.5px;
            font-weight: 500;
            color: #495057;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-right: 6px;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .event-tab-back:hover {
            background: #f1f3f5;
            color: #111111;
            text-decoration: none;
        }
        .event-tab-item {
            background: #f8f9fa;
            border: 1px solid #d5d9df;
            border-bottom: 1px solid #d5d9df;
            border-radius: 4px 4px 0 0;
            padding: 8px 20px;
            font-size: 13.5px;
            font-weight: 500;
            color: #495057;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            transition: all 0.15s ease;
            outline: none;
        }
        .event-tab-item:hover {
            background: #f1f3f5;
            color: #111111;
        }
        .event-tab-item.active {
            background: #ffffff;
            border-bottom: 1px solid #ffffff;
            font-weight: 600;
            color: #1e293b;
            cursor: default;
        }
        .property-tab-pane {
            display: block;
        }
        .event-tab-active {
            background: #ffffff;
            border: 1px solid #d5d9df;
            border-bottom: 1px solid #ffffff;
            border-radius: 4px 4px 0 0;
            padding: 8px 20px;
            font-size: 13.5px;
            font-weight: 600;
            color: #1e293b;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* BD Property Title Banner */
        .bd-group-title-banner {
            display: flex;
            align-items: stretch;
            margin-bottom: 22px;
            border-radius: 4px;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
        }
        .bd-title-icon {
            background: #f4f5f7;
            border: 1px solid #cccccc;
            border-right: none;
            padding: 8px 14px;
            font-size: 14px;
            color: #555555;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px 0 0 4px;
        }
        .bd-title-input {
            flex: 1;
            border: 1px solid #cccccc;
            padding: 8px 12px;
            font-size: 13.5px;
            color: #666666;
            background: #ffffff;
            outline: none;
            border-radius: 0;
            font-family: inherit;
        }
        .bd-title-edit-btn {
            background: #f4f5f7;
            border: 1px solid #cccccc;
            border-left: none;
            padding: 8px 16px;
            font-size: 13px;
            color: #337ab7;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
            border-radius: 0 4px 4px 0;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .bd-title-edit-btn:hover {
            background: #e5e7eb;
            color: #23527c;
            text-decoration: none;
        }

        /* BD Upload Photos UI Modules */
        .bd-upload-box-wrapper {
            margin-bottom: 24px;
            border-radius: 4px;
        }
        .bd-section-header {
            background: #242424;
            color: #ffffff;
            padding: 11px 18px;
            font-weight: 700;
            font-size: 14.5px;
            border-radius: 4px 4px 0 0;
            letter-spacing: 0.2px;
            line-height: 1.3;
        }
        .bd-section-body {
            background: #ffffff;
            border: 1px solid #dddddd;
            border-top: none;
            border-radius: 0 0 4px 4px;
            padding: 20px;
        }
        .bd-upload-columns {
            display: flex;
            gap: 25px;
            align-items: stretch;
        }
        .bd-upload-col-left {
            flex: 1;
            max-width: 50%;
        }
        .bd-dropzone-box {
            background: #e9ecef;
            border: 1px solid #ced4da;
            border-radius: 6px;
            padding: 26px 16px;
            text-align: center;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease;
        }
        .bd-dropzone-box:hover {
            background: #e2e6ea;
            border-color: #adb5bd;
        }
        .bd-choose-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-weight: 700;
            font-size: 14px;
            color: #333333;
        }
        .bd-choose-btn i {
            font-size: 18px;
            color: #333333;
        }
        .bd-btn-confirm-upload {
            width: 100%;
            margin-top: 12px;
            background: #ffffff;
            border: 1px solid #ced4da;
            color: #6c757d;
            font-weight: 600;
            font-size: 13.5px;
            padding: 9px 14px;
            border-radius: 4px;
            cursor: not-allowed;
            text-align: center;
            transition: all 0.15s ease;
        }
        .bd-btn-confirm-upload:not(:disabled) {
            background: #192a56;
            border-color: #192a56;
            color: #ffffff;
            cursor: pointer;
        }
        .bd-btn-confirm-upload:not(:disabled):hover {
            background: #142244;
        }
        .bd-upload-col-right {
            flex: 1;
            max-width: 50%;
            display: flex;
            align-items: center;
        }
        .bd-upload-instructions {
            margin: 0;
            padding: 0;
            list-style: none;
            color: #333333;
            font-size: 13px;
            line-height: 2.15;
            font-weight: 500;
        }
        .bd-upload-instructions strong {
            font-weight: 700;
            color: #111111;
        }

        /* Photos Uploaded Section */
        .bd-photos-uploaded-wrapper {
            margin-bottom: 15px;
            border-radius: 4px;
        }
        .bd-btn-top-save {
            background: #192a56;
            border: 1px solid #192a56;
            color: #ffffff;
            padding: 5px 16px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 3px;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .bd-btn-top-save:hover {
            background: #142244;
        }
        .bd-photo-item-card {
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            background: #ffffff;
            padding: 16px;
            margin-bottom: 18px;
            display: flex;
            gap: 22px;
            align-items: flex-start;
        }
        .bd-photo-item-card:last-child {
            margin-bottom: 0;
        }
        .bd-photo-item-left {
            width: 190px;
            flex-shrink: 0;
            text-align: center;
        }
        .bd-photo-thumb-frame {
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            background: #fafafa;
            padding: 6px;
            height: 135px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .bd-photo-thumb-frame img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            display: block;
            margin: 0 auto;
        }
        .bd-photo-file-caption {
            font-size: 11px;
            color: #64748b;
            margin-top: 6px;
            margin-bottom: 10px;
            word-break: break-all;
            text-align: center;
        }
        .bd-btn-rotate {
            width: 100%;
            background: #192a56;
            border: 1px solid #192a56;
            color: #ffffff;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 3px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: background 0.15s ease;
        }
        .bd-btn-rotate:hover {
            background: #142244;
        }
        .bd-photo-item-right {
            flex: 1;
        }
        .bd-form-group {
            margin-bottom: 14px;
        }
        .bd-field-label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #333333;
            margin-bottom: 5px;
        }
        .bd-field-input {
            width: 100%;
            border: 1px solid #cccccc;
            border-radius: 4px;
            padding: 8px 12px;
            font-size: 13.5px;
            color: #333333;
            background: #ffffff;
            outline: none;
            box-sizing: border-box;
            font-family: inherit;
            transition: border-color 0.15s ease;
        }
        .bd-field-input:focus {
            border-color: #66afe9;
        }
        .bd-field-textarea {
            width: 100%;
            border: 1px solid #cccccc;
            border-radius: 4px;
            padding: 8px 12px;
            font-size: 13.5px;
            color: #333333;
            background: #ffffff;
            outline: none;
            resize: vertical;
            box-sizing: border-box;
            font-family: inherit;
            transition: border-color 0.15s ease;
        }
        .bd-field-textarea:focus {
            border-color: #66afe9;
        }
        .bd-photo-item-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 10px;
            margin-top: 8px;
        }
        .bd-moveto-select {
            border: 1px solid #cccccc;
            border-radius: 3px;
            padding: 6px 10px;
            font-size: 12px;
            color: #555555;
            background: #ffffff;
            outline: none;
            min-width: 130px;
            cursor: pointer;
        }
        .bd-btn-delete-photo {
            background: #c0392b;
            border: 1px solid #c0392b;
            color: #ffffff;
            padding: 5px 16px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 3px;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .bd-btn-delete-photo:hover {
            background: #a93226;
        }
        .bd-btn-bottom-save {
            width: 100%;
            background: #192a56;
            border: 1px solid #192a56;
            color: #ffffff;
            font-weight: 700;
            font-size: 15px;
            padding: 12px;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 20px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.08);
            transition: background 0.15s ease;
        }
        .bd-btn-bottom-save:hover {
            background: #142244;
        }

        /* Tab 3: Photo Display Order (Exact Match to Live BD Screenshot) */
        #pane-order .alert.bg-secondary {
            background: #242424 !important;
            color: #ffffff !important;
            padding: 12px 18px !important;
            font-weight: 700 !important;
            font-size: 14.5px !important;
            border-radius: 4px 4px 0 0 !important;
            border: none !important;
            margin-bottom: 0 !important;
            letter-spacing: 0.2px;
            line-height: 1.3;
        }
        #pane-order .well.nobpad.no-radius-top {
            background: #ffffff !important;
            border: 1px solid #dddddd !important;
            border-top: none !important;
            border-radius: 0 0 4px 4px !important;
            padding: 25px 25px 35px !important;
            margin-bottom: 25px !important;
            box-shadow: none !important;
            min-height: 150px;
        }
        #pane-order .sortable-group {
            display: flex !important;
            flex-wrap: wrap !important;
            gap: 24px !important;
            list-style: none !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        #pane-order .sortable-group > div {
            float: none !important;
            width: auto !important;
            padding: 0 !important;
            margin: 0 !important;
            cursor: move;
            text-align: center;
        }
        #pane-order .sortable-group .img-thumbnail {
            background: #ffffff !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 4px !important;
            padding: 4px !important;
            max-height: 125px !important;
            width: auto !important;
            object-fit: contain !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08) !important;
            cursor: move;
            transition: box-shadow 0.15s ease, transform 0.15s ease;
        }
        #pane-order .sortable-group > div:first-of-type .img-thumbnail {
            border-color: #cbd5e1 !important;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15) !important;
        }
        #pane-order .sortable-group > div:first-of-type::after {
            content: "Cover Image" !important;
            text-align: center !important;
            display: block !important;
            font-weight: 700 !important;
            font-size: 13.5px !important;
            color: #222222 !important;
            margin: 8px 0 0 !important;
        }
        #pane-order .bd-order-back-btn,
        #pane-order .btn-danger {
            background: #c0392b !important;
            border-color: #c0392b !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            font-size: 14px !important;
            padding: 10px 24px !important;
            border-radius: 4px !important;
            display: inline-block !important;
            text-decoration: none !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1) !important;
        }
        #pane-order .bd-order-back-btn:hover,
        #pane-order .btn-danger:hover {
            background: #a93226 !important;
            border-color: #a93226 !important;
            color: #ffffff !important;
            text-decoration: none !important;
        }

        /* Form Card */
        .event-form-card {
            background: #ffffff;
            border: 1px solid #d5d9df;
            border-radius: 0 4px 4px 4px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            padding: 32px 35px 50px;
        }

        /* Form Header Top Nav */
        .form-top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 25px;
            padding-bottom: 16px;
            border-bottom: 1px solid #e2e8f0;
            flex-wrap: wrap;
            gap: 12px;
        }
        .btn-back-link {
            color: #192a56;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-back-link:hover {
            text-decoration: underline;
        }
        .credit-badge-pill {
            background: #eff6ff;
            color: #1e40af;
            border: 1px solid #bfdbfe;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* Form Styles for [form=property_listing] */
        .bd-event-form {
            max-width: 920px;
            margin: 0 auto;
        }
        .event-form-section-header {
            background: #f8fafc;
            border-left: 4px solid #1f3764;
            padding: 10px 16px;
            font-size: 15px;
            font-weight: 700;
            color: #1e293b;
            margin: 28px 0 18px 0;
            border-radius: 0 4px 4px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .event-form-section-header:first-of-type {
            margin-top: 0;
        }
        .event-form-group {
            margin-bottom: 20px;
        }
        .event-field-label {
            display: block;
            font-size: 13.5px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 7px;
        }
        .req-star {
            color: #dc2626;
            font-weight: 700;
            margin-left: 3px;
        }
        .label-opt-badge {
            font-size: 11px;
            font-weight: 500;
            color: #64748b;
            margin-left: 6px;
        }
        .event-form-control {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 14px;
            color: #1e293b;
            background: #ffffff;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
            outline: none;
        }
        .event-form-control:focus {
            border-color: #1f3764;
            box-shadow: 0 0 0 3px rgba(31, 55, 100, 0.12);
        }
        .event-field-help {
            font-size: 12px;
            color: #64748b;
            margin-top: 5px;
        }
        .input-with-icon {
            position: relative;
        }
        .input-icon-right {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            pointer-events: none;
        }

        /* Radio Toggle Group */
        .event-radio-toggle-group {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        .event-radio-btn {
            border: 1px solid #cbd5e1;
            padding: 9px 18px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13.5px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #ffffff;
            color: #475569;
            transition: all 0.15s ease;
        }
        .event-radio-btn input[type="radio"] {
            margin: 0;
        }
        .event-radio-btn.selected {
            border-color: #1f3764;
            background: #f0f4fc;
            color: #1f3764;
            font-weight: 600;
        }

        /* Image Upload Card */
        .event-image-upload-card {
            border: 2px dashed #cbd5e1;
            border-radius: 6px;
            padding: 24px;
            background: #f8fafc;
            text-align: center;
            transition: border-color 0.15s ease;
        }
        .event-image-upload-card:hover {
            border-color: #1f3764;
        }
        .event-image-dropzone {
            cursor: pointer;
        }
        .dropzone-icon {
            font-size: 32px;
            color: #64748b;
            margin-bottom: 8px;
        }
        .dropzone-text {
            font-size: 14px;
            color: #334155;
            margin-bottom: 4px;
        }
        .dropzone-sub {
            font-size: 12px;
            color: #94a3b8;
        }
        .event-image-preview-area {
            text-align: center;
        }
        .event-preview-thumb {
            max-width: 100%;
            max-height: 220px;
            border-radius: 4px;
            object-fit: contain;
            margin-bottom: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .event-image-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .btn-img-action {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            color: #334155;
            font-size: 12.5px;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 4px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-img-remove {
            color: #dc2626;
            border-color: #fecaca;
        }
        .btn-img-remove:hover {
            background: #fee2e2;
        }

        /* Rich Editor */
        .event-editor-container {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            overflow: hidden;
            background: #ffffff;
        }
        .event-editor-toolbar {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 8px 12px;
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .tb-btn {
            background: transparent;
            border: none;
            padding: 5px 8px;
            color: #475569;
            cursor: pointer;
            border-radius: 3px;
            font-size: 13px;
        }
        .tb-btn:hover {
            background: #e2e8f0;
            color: #0f172a;
        }
        .tb-separator {
            width: 1px;
            height: 18px;
            background: #cbd5e1;
            margin: 0 4px;
        }
        .event-rich-editor {
            min-height: 220px;
            padding: 16px;
            font-size: 14px;
            line-height: 1.6;
            outline: none;
            overflow-y: auto;
        }

        /* Form Actions (Submit) */
        .event-form-actions {
            margin-top: 35px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .btn-save-event {
            background: #1f3764;
            color: #ffffff;
            font-size: 15px;
            font-weight: 600;
            padding: 12px 32px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background 0.15s ease;
        }
        .btn-save-event:hover {
            background: #152544;
        }
        .btn-cancel-event {
            color: #64748b;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            padding: 10px 18px;
        }
        .btn-cancel-event:hover {
            color: #1e293b;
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
                display: block !important;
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
            .event-tab-item,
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
            .form-top-bar {
                margin-bottom: 20px !important;
                padding-bottom: 12px !important;
            }
            .bd-upload-columns {
                flex-direction: column !important;
                gap: 16px !important;
            }
            .bd-upload-col-left,
            .bd-upload-col-right {
                max-width: 100% !important;
                width: 100% !important;
            }
            .bd-photo-item-card {
                flex-direction: column !important;
                gap: 14px !important;
            }
            .bd-photo-item-left {
                width: 100% !important;
                max-width: 220px !important;
                margin: 0 auto !important;
                text-align: center !important;
            }
            .bd-photo-item-right {
                width: 100% !important;
            }
            .bd-group-title-banner {
                margin-bottom: 18px !important;
            }
            #pane-order .well.nobpad.no-radius-top {
                padding: 18px 14px 25px !important;
            }
            #pane-order .sortable-group {
                gap: 16px !important;
                justify-content: center !important;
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
            .event-tab-item,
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
            .bd-title-icon {
                padding: 6px 10px !important;
                font-size: 13px !important;
            }
            .bd-title-input {
                padding: 6px 8px !important;
                font-size: 12px !important;
                min-width: 0 !important;
            }
            .bd-title-edit-btn {
                padding: 6px 10px !important;
                font-size: 12px !important;
            }
            .bd-section-header {
                padding: 9px 12px !important;
                font-size: 13.5px !important;
            }
            .bd-section-body {
                padding: 14px 10px !important;
            }
            .bd-dropzone-box {
                padding: 16px 10px !important;
            }
            .bd-choose-btn {
                font-size: 13px !important;
            }
            .bd-btn-confirm-upload {
                font-size: 12.5px !important;
                padding: 8px 10px !important;
            }
            .bd-upload-instructions {
                font-size: 12px !important;
                line-height: 1.8 !important;
            }
            .bd-photo-item-card {
                padding: 12px 10px !important;
            }
            .bd-photo-thumb-frame {
                height: 120px !important;
            }
            .bd-photo-item-footer {
                flex-wrap: wrap !important;
                gap: 8px !important;
            }
            .bd-moveto-select {
                width: 100% !important;
                min-width: 0 !important;
                margin-bottom: 4px !important;
            }
            .bd-btn-delete-photo {
                width: 100% !important;
                text-align: center !important;
            }
            .bd-btn-bottom-save {
                font-size: 14px !important;
                padding: 10px !important;
            }
            #pane-order .sortable-group .img-thumbnail {
                max-height: 90px !important;
            }
            #pane-order .bd-order-back-btn,
            #pane-order .btn-danger {
                font-size: 12.5px !important;
                padding: 8px 16px !important;
                width: 100% !important;
                text-align: center !important;
            }
        }
    </style>
    <style id="t60-avail-ui-css">
        /* Task 60: Scoped styling for Property Availability dropdown matching Status dropdown */
        #property_availability_wrap {
            display: block !important;
            width: 100% !important;
            margin-bottom: 18px !important;
            float: none !important;
            clear: both !important;
        }
        #property_availability_wrap > label {
            display: block !important;
            width: 100% !important;
            text-align: left !important;
            margin-bottom: 6px !important;
            font-size: 13.5px !important;
            font-weight: 600 !important;
            color: #334155 !important;
            float: none !important;
        }
        #property_availability_wrap #property_availability {
            display: block !important;
            width: 100% !important;
            height: 42px !important;
            padding: 8px 12px !important;
            font-size: 14px !important;
            line-height: 1.42857143 !important;
            color: #334155 !important;
            background-color: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 6px !important;
            box-shadow: none !important;
            box-sizing: border-box !important;
        }
        #property_availability_wrap #property_availability:focus {
            border-color: #192a56 !important;
            outline: none !important;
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
                $activeMenu = 'properties';
                include __DIR__ . '/../member_sidebar.php';
                unset($activeMenu);
                ?>

                <!-- Right Column: Form Container -->
                <section class="right-column">
                    <?php if (!empty($_GET['saved'])): ?>
                        <div class="alert-custom alert-success">
                            <i class="fa fa-check-circle"></i>
                            <span>Property has been successfully saved!</span>
                        </div>
                    <?php endif; ?>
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

                    <?php if ($existingGroup): ?>
                        <!-- Properties Edit Mode: 3 Tabs (Edit Property, Upload Photos, Photo Display Order) -->
                        <div class="event-tabs-bar">
                            <a href="view.php" class="event-tab-back">
                                <i class="fa fa-reply"></i> Go Back
                            </a>
                            <button type="button" class="event-tab-item <?= $activeTab === 'details' ? 'active' : '' ?>" id="tabBtn-details" onclick="switchPropertyTab('details', this)">
                                Edit Property
                            </button>
                            <button type="button" class="event-tab-item <?= $activeTab === 'upload' ? 'active' : '' ?>" id="tabBtn-upload" onclick="switchPropertyTab('upload', this)">
                                Upload Photos
                            </button>
                            <button type="button" class="event-tab-item <?= $activeTab === 'order' ? 'active' : '' ?>" id="tabBtn-order" onclick="switchPropertyTab('order', this)">
                                Photo Display Order
                            </button>
                        </div>

                        <!-- Tab 1: Edit Details -->
                        <div class="property-tab-pane" id="pane-details" style="<?= $activeTab === 'details' ? '' : 'display:none;' ?>">
                            <div class="event-form-card">
                                <?= renderBdFormShortcode('[form=property_listing]', [
                                    'pdo' => $pdo,
                                    'user_id' => $userId,
                                    'group_id' => $editGroupId,
                                    'group' => $existingGroup,
                                    'action' => 'newgroup.php' . (!empty($editGroupToken) ? '?token=' . urlencode($editGroupToken) : ($editGroupId > 0 ? '?group_id=' . $editGroupId : ''))
                                ]) ?>
                            </div>
                        </div>

                        <!-- Tab 2: Upload Photos (Pixel-Perfect Match to Brilliant Directories Reference Photo) -->
                        <div class="property-tab-pane" id="pane-upload" style="<?= $activeTab === 'upload' ? '' : 'display:none;' ?>">
                            <div class="event-form-card" style="padding: 24px 28px 40px;">
                                <!-- Property Title Banner -->
                                <div class="bd-group-title-banner">
                                    <span class="bd-title-icon"><i class="fa fa-home"></i></span>
                                    <input type="text" class="bd-title-input" value="<?= htmlspecialchars($existingGroup['group_name'] ?? '') ?>" readonly>
                                    <a href="newgroup.php?token=<?= htmlspecialchars($editGroupToken) ?>&tab=details" onclick="switchPropertyTab('details'); return false;" class="bd-title-edit-btn"><i class="fa fa-pencil"></i> Edit</a>
                                </div>

                                <!-- Box 1: Upload Photos From Your Device -->
                                <div class="bd-upload-box-wrapper">
                                    <div class="bd-section-header">
                                        Upload Photos From Your Device
                                    </div>
                                    <div class="bd-section-body">
                                        <div class="bd-upload-columns">
                                            <!-- Left Column: Dropzone & Upload Button -->
                                            <div class="bd-upload-col-left">
                                                <div class="bd-dropzone-box" onclick="document.getElementById('_file').click();">
                                                    <div class="bd-choose-btn">
                                                        <i class="fa fa-cloud-upload"></i> Choose Images
                                                    </div>
                                                    <input class="photos_upload" type="file" id="_file" name="photos[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple style="display: block; margin: 10px auto 0; font-size: 12px; color: #555; max-width: 220px;">
                                                </div>
                                                <input type="button" disabled id="_submit" value="Select Images Then Confirm Upload" class="bd-btn-confirm-upload">
                                            </div>
                                            <!-- Right Column: Numbered Instructions -->
                                            <div class="bd-upload-col-right">
                                                <ol class="bd-upload-instructions">
                                                    <li><strong>1. SELECT</strong> photos from your computer.</li>
                                                    <li><strong>2. ADD</strong> titles and descriptions.</li>
                                                    <li><strong>3. SAVE</strong> your changes below.</li>
                                                    <li><strong>4. NOTE</strong> max. of 10 MB at a time per upload.</li>
                                                    <li><strong>5. SIZE</strong> 1200 by 640 pixels recommended</li>
                                                </ol>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Box 2: Photos Uploaded: X (Rendered when photos exist) -->
                                <?php if (!empty($currentPhotos)): ?>
                                <?php
                                $propSettings = function_exists('getSavedSettings') ? getSavedSettings(12) : [];
                                $propPhotoForm = trim((string)($propSettings['photo_form_name'] ?? ''));
                                $photoCustomFieldDefs = [];
                                if ($propPhotoForm !== '' && $pdo) {
                                    try {
                                        $stmtFf = $pdo->prepare("SELECT field_name, field_text, field_type FROM form_fields WHERE form_name = ? AND field_name NOT IN ('title', 'desc', 'keywords', 'tags') ORDER BY field_order ASC");
                                        $stmtFf->execute([$propPhotoForm]);
                                        $photoCustomFieldDefs = $stmtFf->fetchAll(PDO::FETCH_ASSOC) ?: [];
                                    } catch (\Throwable $e) {}
                                }
                                ?>
                                <div class="bd-photos-uploaded-wrapper" id="uploadedPhotosSection">
                                    <div class="bd-section-header" style="display: flex; justify-content: space-between; align-items: center;">
                                        <span>Photos Uploaded: <span id="photoCountDisplay"><?= count($currentPhotos) ?></span></span>
                                        <button type="button" class="bd-btn-top-save" onclick="saveAllPropertyPhotoDetails()">Save Changes</button>
                                    </div>
                                    <div class="bd-section-body">
                                        <div id="photoSaveNotice" style="display:none; margin-bottom: 15px; padding: 10px 14px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; border-radius: 4px; font-size: 13px;">
                                            <i class="fa fa-check-circle"></i> Photo details saved and synchronized successfully!
                                        </div>
                                        <div id="uploadedPhotosContainer">
                                            <?php foreach ($currentPhotos as $p):
                                                $pId = (int)$p['photo_id'];
                                                $rawFile = (string)($p['file'] ?? '');
                                                $cleanPath = ltrim($rawFile, '/');
                                                $baseImg = basename($cleanPath);
                                                $localImgUrl = file_exists(__DIR__ . '/../../photos/display/' . $baseImg)
                                                    ? ('../../photos/display/' . $baseImg)
                                                    : (file_exists(__DIR__ . '/../../pictures/properties/' . $baseImg)
                                                        ? ('../../pictures/properties/' . $baseImg)
                                                        : ((strpos($cleanPath, '/') !== false) ? ('../../' . $cleanPath) : ('../../photos/display/' . $baseImg)));
                                                $remoteImgUrl = 'https://stitchshe.directoryup.com/photos/display/' . $baseImg;
                                                $displayOrder = (int)($p['order'] ?? 0) ?: $pId;
                                                $titleVal = (string)($p['title'] ?? '');
                                                $descVal = (string)($p['desc'] ?? '');
                                            ?>
                                            <div class="bd-photo-item-card" id="photoItemCard-<?= $pId ?>">
                                                <!-- Left Column: Thumbnail + Filename + Rotate -->
                                                <div class="bd-photo-item-left">
                                                    <div class="bd-photo-thumb-frame">
                                                        <img src="<?= htmlspecialchars($localImgUrl) ?>" id="imgPreview-<?= $pId ?>" alt="<?= htmlspecialchars($titleVal ?: 'Photo') ?>" onerror="if(this.dataset.fallback){this.onerror=null;this.src='https://stitchshe.directoryup.com/images/default-thumbnail.png';}else{this.dataset.fallback=1;this.src='<?= htmlspecialchars($remoteImgUrl) ?>';}">
                                                    </div>
                                                    <div class="bd-photo-file-caption">
                                                        <?= htmlspecialchars(basename($rawFile)) ?>
                                                    </div>
                                                    <button type="button" class="bd-btn-rotate" onclick="rotatePropertyPhoto(<?= $pId ?>)">
                                                        <i class="fa fa-repeat"></i> Rotate
                                                    </button>
                                                </div>
                                                <!-- Right Column: Title + Description + Move to / Delete -->
                                                <div class="bd-photo-item-right">
                                                    <div class="bd-form-group">
                                                        <label class="bd-field-label">Title</label>
                                                        <input type="text" class="bd-field-input photo-title-input" data-photo-id="<?= $pId ?>" value="<?= htmlspecialchars($titleVal) ?>" placeholder="Photo #<?= $displayOrder ?>">
                                                    </div>
                                                    <div class="bd-form-group">
                                                        <label class="bd-field-label">Description</label>
                                                        <textarea class="bd-field-textarea photo-desc-input" data-photo-id="<?= $pId ?>" rows="4" placeholder="Enter a Description"><?= htmlspecialchars($descVal) ?></textarea>
                                                    </div>
                                                    <?php
                                                    if (!empty($photoCustomFieldDefs) && $pdo) {
                                                        $stPm = $pdo->prepare("SELECT `key`, `value` FROM users_meta WHERE `database` = 'users_portfolio' AND database_id = ?");
                                                        $stPm->execute([$pId]);
                                                        $pCustomMeta = $stPm->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
                                                        foreach ($photoCustomFieldDefs as $cfDef) {
                                                            $cfKey = (string)$cfDef['field_name'];
                                                            $cfLabel = (string)($cfDef['field_text'] ?: $cfKey);
                                                            $cfType = (string)($cfDef['field_type'] ?: 'text');
                                                            $cfVal = (string)($pCustomMeta[$cfKey] ?? '');
                                                            ?>
                                                            <div class="bd-form-group">
                                                                <label class="bd-field-label"><?= htmlspecialchars($cfLabel) ?></label>
                                                                <?php if ($cfType === 'textarea'): ?>
                                                                    <textarea class="bd-field-textarea photo-custom-input" data-photo-id="<?= $pId ?>" data-field-name="<?= htmlspecialchars($cfKey) ?>" rows="3"><?= htmlspecialchars($cfVal) ?></textarea>
                                                                <?php else: ?>
                                                                    <input type="text" class="bd-field-input photo-custom-input" data-photo-id="<?= $pId ?>" data-field-name="<?= htmlspecialchars($cfKey) ?>" value="<?= htmlspecialchars($cfVal) ?>">
                                                                <?php endif; ?>
                                                            </div>
                                                            <?php
                                                        }
                                                    }
                                                    ?>
                                                    <div class="bd-photo-item-footer">
                                                        <select class="bd-moveto-select photo-moveto-select" data-photo-id="<?= $pId ?>">
                                                            <option value="">Move to...</option>
                                                            <?php if (!empty($otherGroups)): ?>
                                                                <?php foreach ($otherGroups as $og): ?>
                                                                    <option value="<?= (int)$og['group_id'] ?>"><?= htmlspecialchars($og['group_name']) ?></option>
                                                                <?php endforeach; ?>
                                                            <?php endif; ?>
                                                        </select>
                                                        <button type="button" class="bd-btn-delete-photo" onclick="deletePropertyPhoto(<?= $pId ?>)">Delete</button>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                                <!-- Large Bottom Save Changes Button -->
                                <button type="button" class="bd-btn-bottom-save" onclick="saveAllPropertyPhotoDetails()">Save Changes</button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Tab 3: Photo Display Order (Dynamic BD Widget: Bootstrap Theme - Account - Photo Albums Order Photos) -->
                        <div class="property-tab-pane" id="pane-order" style="<?= $activeTab === 'order' ? '' : 'display:none;' ?>">
                            <div class="event-form-card" style="padding: 24px 28px 40px;">
                                <div id="orderSyncNotice" style="display:none; margin-bottom: 15px; padding: 10px 14px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; border-radius: 4px; font-size: 13px;">
                                    <i class="fa fa-check-circle"></i> Photo order updated and synced between localhost and Brilliant Directories!
                                </div>
                                <?= $renderedOrderWidget ?>
                            </div>
                        </div>

                    <?php else: ?>

                        <!-- New Property Tab Header -->
                        <div class="event-tabs-bar">
                            <a href="view.php" class="event-tab-back">
                                <i class="fa fa-reply"></i> Go Back
                            </a>
                            <div class="event-tab-active">
                                New Property
                            </div>
                        </div>

                        <!-- Main Form Card -->
                        <div class="event-form-card">
                            <div class="form-top-bar">
                                <a href="view.php" class="btn-back-link">
                                    <i class="fa fa-arrow-left"></i> Back to Properties
                                </a>
                                <span class="credit-badge-pill">
                                    <i class="fa fa-ticket"></i>
                                    <?php if (!$canPostProperties): ?>
                                        Property Publishing: <strong>Disabled on Plan</strong>
                                    <?php elseif ($isUnlimitedProperties): ?>
                                        Credits Available: <strong>Unlimited</strong>
                                    <?php else: ?>
                                        Credits Available: <strong>+<?= $remainingPropertyCredits ?></strong>
                                    <?php endif; ?>
                                </span>
                            </div>

                            <?php if (!empty($saveError)): ?>
                            <div style="margin:12px 0; padding:12px 14px; background:#fef2f2; border:1px solid #fecaca; color:#991b1b; border-radius:6px; font-weight:600;">
                                <?= htmlspecialchars($saveError) ?>
                            </div>
                            <?php endif; ?>

                            <?php if (!$existingGroup && (!$canPostProperties || !$canCreateProperty)): ?>
                            <div style="padding:18px; background:#fffbeb; border:1px solid #fde68a; border-radius:8px; color:#92400e;">
                                <p style="margin:0 0 12px 0; font-weight:600;"><?= htmlspecialchars($creditWarning) ?></p>
                                <?php if (!empty($planCtx['upgrade_plans'])): $upId = (int)array_key_first($planCtx['upgrade_plans']); ?>
                                    <a href="../../checkout/<?= $upId ?>" style="display:inline-block; padding:8px 16px; background:#192a56; color:#fff; border-radius:6px; text-decoration:none; font-weight:600;">Upgrade Membership Plan</a>
                                <?php endif; ?>
                            </div>
                            <?php else: ?>
                            <!-- Dynamic Brilliant Directories Form rendered via Shortcode [form=property_listing] -->
                            <?= renderBdFormShortcode('[form=property_listing]', [
                                'pdo' => $pdo,
                                'user_id' => $userId,
                                'group_id' => $editGroupId,
                                'group' => $existingGroup,
                                'action' => 'newgroup.php'
                            ]) ?>
                            <?php endif; ?>
                        </div>

                    <?php endif; ?>
                </section>

            </main>
        </div>
    </div>

    <script>
        // Tab switching logic
        function switchPropertyTab(tabName, elem) {
            $('.property-tab-pane').hide();
            $('#pane-' + tabName).fadeIn(150);
            $('.event-tab-item').removeClass('active');
            if (elem) {
                $(elem).addClass('active');
            } else {
                $('#tabBtn-' + tabName).addClass('active');
            }
            if (window.history && window.history.pushState) {
                var url = new URL(window.location.href);
                url.searchParams.set('tab', tabName);
                window.history.pushState(null, '', url.toString());
            }
        }

        // Delete photo with Two-Way Synchronization
        function deletePropertyPhoto(photoId) {
            if (!confirm('Are you sure you want to delete this photo? It will be removed from both localhost and Brilliant Directories.')) {
                return;
            }
            $.ajax({
                url: 'newgroup.php',
                type: 'POST',
                data: {
                    action: 'delete_photo',
                    group_id: '<?= (int)$editGroupId ?>',
                    photo_id: photoId
                },
                dataType: 'json',
                success: function(resp) {
                    if (resp.status === 'success') {
                        $('#photoItemCard-' + photoId).fadeOut(300, function() { $(this).remove(); });
                        $('#photoCard-' + photoId).fadeOut(300, function() { $(this).remove(); });
                        $('#' + photoId).fadeOut(300, function() { $(this).remove(); });
                        var countElem = $('#photoCountDisplay');
                        if (countElem.length) {
                            var count = Math.max(0, (parseInt(countElem.text(), 10) || 1) - 1);
                            countElem.text(count);
                            if (count === 0) {
                                $('#uploadedPhotosSection').fadeOut(300);
                                $('.bd-btn-bottom-save').fadeOut(300);
                            }
                        }
                    } else {
                        alert('Error deleting photo: ' + (resp.message || 'Failed'));
                    }
                },
                error: function(xhr, status, err) {
                    alert('Delete request failed: ' + err);
                }
            });
        }

        // Rotate Image Preview Client-Side
        var photoRotations = {};
        function rotatePropertyPhoto(photoId) {
            if (typeof photoRotations[photoId] === 'undefined') {
                photoRotations[photoId] = 0;
            }
            photoRotations[photoId] = (photoRotations[photoId] + 90) % 360;
            var $img = $('#imgPreview-' + photoId);
            $img.css({
                'transform': 'rotate(' + photoRotations[photoId] + 'deg)',
                'transition': 'transform 0.25s ease'
            });
        }

        // Save All Property Photo Details (Title, Description, Move to)
        function saveAllPropertyPhotoDetails() {
            var photos = {};
            $('.photo-title-input').each(function() {
                var pId = $(this).data('photo-id');
                if (!photos[pId]) photos[pId] = {};
                photos[pId]['title'] = $(this).val();
            });
            $('.photo-desc-input').each(function() {
                var pId = $(this).data('photo-id');
                if (!photos[pId]) photos[pId] = {};
                photos[pId]['desc'] = $(this).val();
            });
            $('.photo-moveto-select').each(function() {
                var pId = $(this).data('photo-id');
                if (!photos[pId]) photos[pId] = {};
                photos[pId]['move_to'] = $(this).val();
            });
            $('.photo-custom-input').each(function() {
                var pId = $(this).data('photo-id');
                var field = $(this).data('field-name');
                if (!photos[pId]) photos[pId] = {};
                if (!photos[pId]['custom_fields']) photos[pId]['custom_fields'] = {};
                photos[pId]['custom_fields'][field] = $(this).val();
            });

            var $btns = $('.bd-btn-top-save, .bd-btn-bottom-save');
            $btns.prop('disabled', true).text('Saving...');

            $.ajax({
                url: 'newgroup.php',
                type: 'POST',
                data: {
                    action: 'save_photo_details',
                    group_id: '<?= (int)$editGroupId ?>',
                    photos: photos
                },
                dataType: 'json',
                success: function(resp) {
                    $btns.prop('disabled', false).text('Save Changes');
                    if (resp.status === 'success') {
                        $('#photoSaveNotice').fadeIn(200).delay(3500).fadeOut(400);
                    } else {
                        alert('Error saving photos: ' + (resp.message || 'Failed'));
                    }
                },
                error: function(xhr, status, err) {
                    $btns.prop('disabled', false).text('Save Changes');
                    alert('Request failed: ' + err);
                }
            });
        }

        $(document).ready(function() {
            // Widget 1: Photo Upload Integration
            $('#_file').on('change', function() {
                var files = this.files;
                if (files && files.length > 0) {
                    $('#_submit').removeAttr('disabled').val('Confirm Upload (' + files.length + ' Photo' + (files.length > 1 ? 's' : '') + ')');
                } else {
                    $('#_submit').attr('disabled', 'disabled').val('Select Images Then Confirm Upload');
                }
            });

            $('#_submit').on('click', function(e) {
                e.preventDefault();
                var fileInput = document.getElementById('_file');
                if (!fileInput || !fileInput.files || fileInput.files.length === 0) return;

                var formData = new FormData();
                formData.append('action', 'upload_photos');
                formData.append('group_id', '<?= (int)$editGroupId ?>');
                for (var i = 0; i < fileInput.files.length; i++) {
                    formData.append('photos[]', fileInput.files[i]);
                }

                var $btn = $(this);
                $btn.attr('disabled', 'disabled').val('Uploading & Syncing with Brilliant Directories...');

                $.ajax({
                    url: 'newgroup.php',
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    dataType: 'json',
                    success: function(resp) {
                        if (resp.status === 'success') {
                            window.location.href = 'newgroup.php?token=<?= urlencode((string)$editGroupToken) ?>&tab=upload';
                        } else {
                            alert('Upload error: ' + (resp.message || 'Failed to upload photos'));
                            $btn.removeAttr('disabled').val('Select Images Then Confirm Upload');
                        }
                    },
                    error: function(xhr, status, err) {
                        alert('Upload failed: ' + err);
                        $btn.removeAttr('disabled').val('Select Images Then Confirm Upload');
                    }
                });
            });

            // Widget 2: Photo Display Order Integration via Sortable
            var $sortable = $('.sortable-group');
            if ($sortable.length && typeof $sortable.sortable === 'function') {
                $sortable.sortable({
                    cursor: 'move',
                    placeholder: 'ui-state-highlight',
                    update: function(event, ui) {
                        var order = [];
                        $sortable.children('div').each(function() {
                            if (this.id) {
                                order.push(this.id);
                            }
                        });

                        $.ajax({
                            url: 'newgroup.php',
                            type: 'POST',
                            data: {
                                action: 'save_photo_order',
                                group_id: '<?= (int)$editGroupId ?>',
                                order: order
                            },
                            dataType: 'json',
                            success: function(resp) {
                                if (resp.status === 'success') {
                                    $('#orderSyncNotice').fadeIn(200).delay(3000).fadeOut(400);
                                }
                            }
                        });
                    }
                });
            }
        });

        function toggleUserDropdown(e) {
            e.stopPropagation();
            var p = document.getElementById('userDropdownPanel');
            if (p) p.classList.toggle('show');
        }
        function toggleMobileSidebar() {
            var sidebar = document.getElementById('sidebarContainer');
            if (sidebar) {
                var isHidden = window.getComputedStyle(sidebar).display === 'none';
                sidebar.style.display = isHidden ? 'block' : 'none';
            }
        }
        function toggleManageListingMenu() {
            var sub = document.getElementById('manage_listing_subitems');
            var caret = document.getElementById('manage_listing_caret');
            if (sub) {
                var isHidden = (sub.style.display === 'none' || sub.style.display === '');
                sub.style.display = isHidden ? 'block' : 'none';
                if (caret) {
                    caret.className = isHidden ? 'fa fa-caret-up menu-caret' : 'fa fa-caret-down menu-caret';
                }
            }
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

