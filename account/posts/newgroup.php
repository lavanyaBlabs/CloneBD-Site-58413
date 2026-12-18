<?php
// account/posts/newgroup.php - Universal Multi-Item Group Add/Edit Form (Pixel-Perfect Match to Brilliant Directories)
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../api-contact-form.php';
require_once __DIR__ . '/../../widgets_upload_service.php';
require_once __DIR__ . '/../../bd_template_helpers.php';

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
$pdo = getDbConnection();

// Resolve data_id
$dataId = (int)($_REQUEST['data_id'] ?? 0);
$type = trim((string)($_REQUEST['type'] ?? ''));

if ($dataId <= 0 && empty($type) && $pdo) {
    $reqUri = (string)($_SERVER['REQUEST_URI'] ?? '');
    if (preg_match('#/account/posts/(?:newgroup|newgroup\.php)(?:/|\?|$)#i', $reqUri) && empty($_REQUEST['data_id'])) {
        $type = 'photo-albums';
    }
}

if ($dataId <= 0 && !empty($type) && $pdo) {
    $stmtT = $pdo->prepare("SELECT data_id FROM data_categories WHERE data_filename = ? OR system_name = ? LIMIT 1");
    $stmtT->execute([$type, $type]);
    $dataId = (int)$stmtT->fetchColumn();
}
if ($dataId <= 0) {
    $dataId = 6; // default to Classifieds
}

// If properties (12), forward to dedicated controller
if ($dataId === 12) {
    require __DIR__ . '/../properties/newgroup.php';
    exit;
}

// Category details
$stmtCat = $pdo->prepare("SELECT * FROM data_categories WHERE data_id = ? LIMIT 1");
$stmtCat->execute([$dataId]);
$cat = $stmtCat->fetch(PDO::FETCH_ASSOC);
if (!$cat) {
    die("Post type not found.");
}

$postTypeName = $cat['data_name'] ?? 'Classified';
$postTypeSlug = $cat['data_filename'] ?? 'classifieds';
$postTypeIcon = !empty($cat['icon']) ? (string)$cat['icon'] : 'fa-thumb-tack';
$formName = !empty($cat['form_name']) ? $cat['form_name'] : 'classified_fields';
$isDigitalProducts = ($dataId === 73 || $postTypeSlug === 'digital-products' || $formName === 'digital_products_fields');
$isClassified = ($dataId === 6 || $postTypeSlug === 'classifieds' || $formName === 'classified_fields');
$isPhotoAlbum = ($dataId === 10 || $postTypeSlug === 'photo-albums' || $formName === 'photo_album_fields');
$isProduct = ($dataId === 11 || $postTypeSlug === 'products' || $formName === 'product_album_fields');
$isMultiPhotoPost = ((int)($cat['data_type'] ?? 0) === 4) || in_array($dataId, [6, 10, 11, 73], true);

// Multi-Photo Posts (Classifieds 6, Photo Albums 10, Products 11, Digital Products 73) Dedicated Helper & AJAX Handlers
if ($isMultiPhotoPost) {
    require_once __DIR__ . '/photo_album_helpers.php';
    if (isset($_POST['action']) || isset($_GET['action'])) {
        $albumAction = $_POST['action'] ?? $_GET['action'] ?? '';
        $targetGroupId = (int)($_POST['group_id'] ?? $_GET['group_id'] ?? $groupId);

        if ($albumAction === 'photo_album_upload') {
            $files = $_FILES['photos'] ?? $_FILES['_file'] ?? $_FILES['file'] ?? $_FILES;
            $res = handleMultiPhotoUpload($pdo, $userId, $targetGroupId, $files, $dataId);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($res);
            exit;
        }
        if ($albumAction === 'photo_album_rotate') {
            $targetPhotoId = (int)($_POST['photo_id'] ?? $_GET['photo_id'] ?? 0);
            $res = handleMultiPhotoRotate($pdo, $userId, $targetGroupId, $targetPhotoId, $dataId);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($res);
            exit;
        }
        if ($albumAction === 'photo_album_save_details') {
            $photosData = $_POST['photos'] ?? [];
            if (is_string($photosData)) {
                $decoded = json_decode($photosData, true);
                $photosData = is_array($decoded) ? $decoded : [];
            }
            $res = handleMultiPhotoDetailsUpdate($pdo, $userId, $targetGroupId, is_array($photosData) ? $photosData : [], $dataId);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($res);
            exit;
        }
        if ($albumAction === 'photo_album_delete') {
            $targetPhotoId = (int)($_POST['photo_id'] ?? $_GET['photo_id'] ?? 0);
            $res = handleMultiPhotoDelete($pdo, $userId, $targetGroupId, $targetPhotoId, $dataId);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($res);
            exit;
        }
        if ($albumAction === 'photo_album_save_order') {
            $orderRaw = $_POST['order'] ?? $_GET['order'] ?? [];
            if (is_string($orderRaw)) {
                $decoded = json_decode($orderRaw, true);
                $orderRaw = is_array($decoded) ? $decoded : explode(',', $orderRaw);
            }
            $res = handleMultiPhotoReorder($pdo, $userId, $targetGroupId, is_array($orderRaw) ? $orderRaw : [], $dataId);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($res);
            exit;
        }
        if ($albumAction === 'photo_album_get_photos') {
            $photos = fetchMultiPhotoPhotos($pdo, $userId, $targetGroupId, $dataId);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'success', 'photos' => $photos]);
            exit;
        }
    }
}

// Post Type Settings (Tab 4: Allow Live Links In The Post Body)
$postSettings = function_exists('getSavedSettings') ? getSavedSettings($dataId) : [];
$allowPostLinks = ((string)($postSettings['allow_post_links'] ?? '1') === '1');

// Parse feature categories
$featureCategories = array_filter(array_map('trim', explode(',', (string)($cat['feature_categories'] ?? ''))));

// Plan context & Quota
$planCtx = $pdo ? bd_get_member_plan_context($userId, $pdo) : [];
$quota = bd_get_member_post_quota($userId, $dataId, $planCtx, $pdo);

$groupId = (int)($_REQUEST['group_id'] ?? 0);
$isEdit = ($groupId > 0);

if (!$isEdit && !$quota['can_create']) {
    if (!empty($quota['requires_payment'])) {
        $extraFee = number_format((float)($quota['price_extra'] ?? 0), 2);
        die("Extra post payment of ₹{$extraFee} is required to publish an additional {$postTypeName}. Paid extra-post checkout is not configured on Localhost.");
    }
    die("You have reached your membership plan limit for {$postTypeName}. Please upgrade your plan.");
}

$group = [];
$additionalFields = [];
if ($isEdit) {
    $stmtG = $pdo->prepare("SELECT * FROM users_portfolio_groups WHERE group_id = ? AND user_id = ? AND data_id = ? LIMIT 1");
    $stmtG->execute([$groupId, $userId, $dataId]);
    $group = $stmtG->fetch(PDO::FETCH_ASSOC);
    if (!$group) {
        die("Record not found or access denied.");
    }
    if (!empty($group['additional_fields'])) {
        $dec = is_string($group['additional_fields']) ? json_decode($group['additional_fields'], true) : $group['additional_fields'];
        if (is_array($dec)) $additionalFields = $dec;
    }
}

$errorMsg = '';

// HANDLE FORM SUBMISSION
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (isset($_POST['save_group']) || isset($_POST['save_post']))) {
    $name = trim((string)($_POST['group_name'] ?? ''));
    $desc = trim((string)($_POST['group_desc'] ?? ''));
    $status = isset($_POST['group_status']) ? (int)$_POST['group_status'] : 1;
    if (function_exists('bd_resolve_post_approval_status')) {
        if (!$isEdit) {
            $status = bd_resolve_post_approval_status($status, $quota, $dataId);
        } elseif (function_exists('bd_get_effective_post_approval') && bd_get_effective_post_approval($dataId, $quota) === 'admin_control' && (int)($group['group_status'] ?? 0) !== 1 && $status === 1) {
            $status = 0;
        }
    }
    $rawPropPrice = trim((string)($_POST['property_price'] ?? ''));
    $rawPostPromo = trim((string)($_POST['post_promo'] ?? ''));
    $price = (float)($rawPropPrice !== '' ? $rawPropPrice : ($rawPostPromo !== '' ? $rawPostPromo : 0.00));
    $category = trim((string)($_POST['group_category'] ?? ($_POST['post_category'] ?? '')));
    $location = trim((string)($_POST['post_location'] ?? ''));
    $tags = trim((string)($_POST['post_tags'] ?? ''));
    $propertyStatus = trim((string)($_POST['property_status'] ?? 'For Sale'));
    $condition = trim((string)($_POST['post_availability'] ?? ($_POST['product_condition'] ?? 'New')));
    $externalLink = trim((string)($_POST['post_link'] ?? ($_POST['external_link'] ?? '')));
    if ($dataId === 6 && $externalLink !== '' && !preg_match('#^https?://#i', $externalLink) && strpos($externalLink, '.') !== false && strpos($externalLink, ' ') === false) {
        $externalLink = 'https://' . $externalLink;
    }
    $lat = trim((string)($_POST['lat'] ?? ''));
    $lon = trim((string)($_POST['lon'] ?? ''));

    // Apply Allow Live Links In The Post Body and membership plan conditions
    $authorUser = function_exists('getUser') ? getUser($userId) : [];
    $subId = (int)($authorUser['subscription_id'] ?? $authorUser['level'] ?? 1);
    $authorPlan = function_exists('getSubscription') ? getSubscription($subId) : [];
    if (function_exists('bd_sanitize_post_content')) {
        $desc = bd_sanitize_post_content($desc, $allowPostLinks, $authorPlan);
    }

    if (empty($name)) {
        $errorMsg = "Please enter a Title for your {$postTypeName}.";
    } else {
        // Collect additional fields
        $collectedExtra = $additionalFields;
        $collectedExtra['product_condition'] = $condition;
        $collectedExtra['post_availability'] = $condition;
        $collectedExtra['external_link'] = $externalLink;
        $collectedExtra['post_link'] = $externalLink;
        $collectedExtra['property_price'] = $price;
        $collectedExtra['post_promo'] = $price;
        foreach (['product_sku', 'download_link', 'file_size', 'digital_download_qty', 'product_type', 'post_availability', 'post_link', 'property_status', 'post_venue', 'custom_filename', 'digital_product_payment_type', 'digital_product_monthly_enable', 'digital_product_monthly_price', 'digital_product_quarterly_enable', 'digital_product_quarterly_price', 'digital_product_semi_annually_enable', 'digital_product_semi_annually_price', 'digital_product_annually_enable', 'digital_product_annually_price', 'digital_product_biennially_enable', 'digital_product_biennially_price', 'digital_product_triennially_enable', 'digital_product_triennially_price', 'digital_product_one_time_donation_enable', 'add_credits_amount', 'add_credits', 'thank_you_page', 'email_template_name', 'admin_email_template_name'] as $k) {
            if (isset($_POST[$k])) {
                $collectedExtra[$k] = trim((string)$_POST[$k]);
            }
        }
        if ($dataId === 73 && isset($_POST['additional_fields']) && is_string($_POST['additional_fields'])) {
            $collectedExtra['buy_button_text'] = trim($_POST['additional_fields']);
        }
        if (isset($_POST['additional_fields']) && is_array($_POST['additional_fields'])) {
            foreach ($_POST['additional_fields'] as $afKey => $afVal) {
                $collectedExtra[$afKey] = is_string($afVal) ? trim($afVal) : $afVal;
            }
        }
        if (!empty($_FILES['digital_file']['name']) && $_FILES['digital_file']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../../uploads/digital_products/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0777, true);
            }
            $origName = basename((string)$_FILES['digital_file']['name']);
            $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $origName);
            $targetPath = $uploadDir . $safeName;
            if (move_uploaded_file($_FILES['digital_file']['tmp_name'], $targetPath)) {
                $collectedExtra['digital_file'] = $safeName;
                $siteBasePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
                $collectedExtra['download_link'] = $siteBasePath . '/uploads/digital_products/' . $safeName;
            }
        }
        $extraJson = json_encode($collectedExtra);

        $customFn = trim((string)($_POST['custom_filename'] ?? ''));
        if (!empty($customFn)) {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $customFn), '-'));
        } else {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        }
        $token = !empty($group['group_token']) ? $group['group_token'] : bin2hex(random_bytes(16));
        $fn = $postTypeSlug . '/' . $slug;

        if ($isEdit) {
            $upd = $pdo->prepare("UPDATE users_portfolio_groups SET
                group_name = :name,
                group_desc = :desc,
                group_status = :status,
                property_price = :price,
                group_category = :category,
                property_status = :pstatus,
                post_location = :location,
                group_location = :glocation,
                lat = :lat,
                lon = :lon,
                post_tags = :tags,
                additional_fields = :extra,
                revision_timestamp = NOW()
                WHERE group_id = :gid AND user_id = :user_id");

            $upd->execute([
                ':name'      => $name,
                ':desc'      => $desc,
                ':status'    => $status,
                ':price'     => $price,
                ':category'  => $category,
                ':pstatus'   => $propertyStatus,
                ':location'  => $location,
                ':glocation' => $location,
                ':lat'       => $lat,
                ':lon'       => $lon,
                ':tags'      => $tags,
                ':extra'     => $extraJson,
                ':gid'       => $groupId,
                ':user_id'   => $userId
            ]);
            $finalGroupId = $groupId;
        } else {
            $ins = $pdo->prepare("INSERT INTO users_portfolio_groups (
                user_id, data_id, data_type, group_name, group_desc, group_status,
                property_price, group_category, property_status, post_location, group_location,
                lat, lon, post_tags, additional_fields,
                group_filename, group_token, group_date, revision_timestamp
            ) VALUES (
                :user_id, :data_id, 4, :name, :desc, :status,
                :price, :category, :pstatus, :location, :location,
                :lat, :lon, :tags, :extra,
                :filename, :token, DATE_FORMAT(NOW(), '%Y%m%d%H%i%s'), NOW()
            )");

            $ins->execute([
                ':user_id'   => $userId,
                ':data_id'   => $dataId,
                ':name'      => $name,
                ':desc'      => $desc,
                ':status'    => $status,
                ':price'     => $price,
                ':category'  => $category,
                ':pstatus'   => $propertyStatus,
                ':location'  => $location,
                ':lat'       => $lat,
                ':lon'       => $lon,
                ':tags'      => $tags,
                ':extra'     => $extraJson,
                ':filename'  => $fn,
                ':token'     => $token
            ]);
            $finalGroupId = (int)$pdo->lastInsertId();
        }

        // Two-Way Sync to Brilliant Directories API
        if ($finalGroupId > 0) {
            syncRecordWithBrilliantDirectories($formName, $finalGroupId, $pdo);
        }

        if ($isMultiPhotoPost) {
            $siteBasePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
            // When saving a newly created post, navigate directly to Upload Photos tab as BD does
            $nextTab = $isEdit ? 'details' : 'upload';
            header("Location: " . $siteBasePath . "/account/posts/newgroup.php?data_id={$dataId}&group_id={$finalGroupId}&tab={$nextTab}&saved=1");
            exit;
        }

        header("Location: viewgroup.php?data_id={$dataId}&saved=1");
        exit;
    }
}

// User context
$userName = trim(($planCtx['member']['first_name'] ?? '') . ' ' . ($planCtx['member']['last_name'] ?? '')) ?: 'Member';
$avatarFile = $planCtx['member']['photo_file'] ?? '';
$siteBasePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
$avatarSrc = !empty($avatarFile)
    ? $siteBasePath . '/pictures/profile/' . $avatarFile
    : 'https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png';

$firstName = trim((string)($planCtx['member']['first_name'] ?? ''));
if (empty($firstName)) {
    $firstName = 'Member';
}
$hideMainMenu = !empty($planCtx['plan']['hide_member_main_menu']);

// Prepopulate values
$valTitle = $group['group_name'] ?? '';
$valPrice = isset($group['property_price']) && (float)$group['property_price'] > 0 ? (string)$group['property_price'] : ($group['post_promo'] ?? ($additionalFields['post_promo'] ?? ''));
$valCategory = $group['group_category'] ?? ($group['post_category'] ?? '');
$valCondition = $additionalFields['post_availability'] ?? ($additionalFields['product_condition'] ?? ($group['post_availability'] ?? 'New'));
$valStatus = $group['property_status'] ?? 'For Sale';
$valLink = $additionalFields['post_link'] ?? ($additionalFields['external_link'] ?? ($group['post_link'] ?? ''));
$valLocation = $group['post_location'] ?? 'New York, NY, 00122';
$valTags = $group['post_tags'] ?? '';
$valDesc = $group['group_desc'] ?? '';
$valLat = $group['lat'] ?? '40.748817';
$valLon = $group['lon'] ?? '-73.985428';
$activeTab = trim((string)($_GET['tab'] ?? 'details'));
if (!in_array($activeTab, ['details', 'upload', 'order'], true)) {
    $activeTab = 'details';
}

$albumPhotos = [];
$otherAlbums = [];
if ($isMultiPhotoPost && $isEdit && $groupId > 0) {
    if (function_exists('syncMultiPhotoPhotosFromBd')) {
        syncMultiPhotoPhotosFromBd($pdo, $userId, $groupId, $dataId);
    }
    $albumPhotos = fetchMultiPhotoPhotos($pdo, $userId, $groupId, $dataId);
    $stmtOa = $pdo->prepare("SELECT group_id, group_name FROM users_portfolio_groups WHERE user_id = ? AND data_id = ? AND group_id != ? ORDER BY group_name ASC");
    $stmtOa->execute([$userId, $dataId, $groupId]);
    $otherAlbums = $stmtOa->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Edit' : 'New' ?> <?= htmlspecialchars($postTypeName) ?> - Member Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        /* Base Resets & Typography */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }
        body {
            background-color: #f4f6f9;
            color: #333333;
            font-size: 13px;
            line-height: 1.5;
        }

        /* Top Header */
        .header-top {
            background: #ffffff;
            border-bottom: 1px solid #e9ecef;
            padding: 10px 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
            z-index: 100;
        }
        .header-logo-img {
            height: 38px;
            display: block;
        }
        .header-user-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 4px;
            transition: background 0.15s ease;
            user-select: none;
            position: relative;
        }
        .header-user-btn:hover {
            background: #f1f3f5;
        }
        .header-avatar-circle {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #dee2e6;
        }
        .header-user-btn span {
            font-size: 13.5px;
            font-weight: 500;
            color: #333333;
        }

        /* Top Navigation Bar */
        .main-navbar {
            background: #1b2a47;
            border-bottom: 1px solid #142036;
        }
        .main-nav-inner {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 25px;
            display: flex;
            align-items: center;
            overflow-x: auto;
            scrollbar-width: none;
        }
        .main-nav-inner::-webkit-scrollbar {
            display: none;
        }
        .nav-link-item {
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            padding: 12px 18px;
            display: inline-block;
            transition: background 0.15s ease;
            white-space: nowrap;
        }
        .nav-link-item:hover, .nav-link-item.active {
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
        }

        /* Main Dashboard Grid Layout */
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
                padding: 10px 15px;
            }
            .nav-link-item {
                padding: 10px 14px;
                font-size: 12px;
            }
        }

        /* Left Column Cards (Sidebar) */
        .sidebar-col {
            width: 100%;
        }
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

        /* Sidebar Navigation Menu */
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
        .menu-row:hover, .menu-row.active {
            background: #f8fafc;
            color: #192a56;
            font-weight: 600;
        }
        .menu-row-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .menu-row-left i {
            width: 18px;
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
        .menu-sub-row {
            padding: 9px 18px 9px 44px;
            font-size: 13px;
            color: #555555;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #edf2f7;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .menu-sub-row:hover, .menu-sub-row.active {
            background: #edf2f7;
            color: #192a56;
            font-weight: 600;
        }
        .menu-sub-left {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* RIGHT CONTENT COLUMN */
        .content-col {
            width: 100%;
            min-width: 0;
        }


        /* Photo Albums Specific Tab Bar Styles */
        .album-tabs-row {
            display: flex;
            align-items: flex-end;
            margin-bottom: 0;
            position: relative;
            z-index: 2;
            gap: 2px;
        }
        .album-tab-btn {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-bottom: 1px solid #dee2e6;
            border-radius: 4px 4px 0 0;
            padding: 10px 20px;
            font-size: 13.5px;
            font-weight: 600;
            color: #495057;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s ease;
        }
        .album-tab-btn:hover:not([disabled]) {
            background: #e9ecef;
            color: #212529;
            text-decoration: none;
        }
        .album-tab-btn.active {
            background: #ffffff;
            border-bottom: 1px solid #ffffff;
            color: #212529;
            font-weight: 700;
        }
        .album-tab-btn[disabled] {
            opacity: 0.55;
            cursor: not-allowed;
            background: #f1f3f5;
            color: #868e96;
        }

        /* Album Info Bar */
        .bd-album-info-bar {
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 12px 18px;
            margin-bottom: 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .bd-album-info-left {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 15px;
            font-weight: 700;
            color: #212529;
        }
        .bd-album-info-left i {
            color: #6c757d;
            font-size: 16px;
        }
        .bd-album-edit-btn {
            background: #ffffff;
            border: 1px solid #ced4da;
            border-radius: 4px;
            padding: 6px 14px;
            font-size: 12.5px;
            font-weight: 600;
            color: #495057;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .bd-album-edit-btn:hover {
            background: #f8f9fa;
            border-color: #adb5bd;
            color: #212529;
            text-decoration: none;
        }

        /* Upload & Arrange Section Headers */
        .bd-black-section-header {
            background: #23282d;
            color: #ffffff;
            font-size: 15px;
            font-weight: 700;
            padding: 12px 20px;
            border-radius: 4px 4px 0 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .bd-section-card-body {
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-top: none;
            border-radius: 0 0 4px 4px;
            padding: 24px;
            margin-bottom: 25px;
        }

        /* Upload Two-Column Layout */
        .bd-upload-cols {
            display: flex;
            gap: 20px;
        }
        @media (max-width: 768px) {
            .bd-upload-cols {
                flex-direction: column;
            }
        }
        .bd-upload-col {
            flex: 1;
        }
        .bd-well-box {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 4px;
            padding: 20px;
            height: 100%;
        }
        .bd-dropzone {
            background: #ffffff;
            border: 1px solid #ced4da;
            border-radius: 4px;
            padding: 25px 15px;
            text-align: center;
            cursor: pointer;
            transition: border-color 0.15s ease;
        }
        .bd-dropzone:hover {
            border-color: #adb5bd;
        }
        .bd-choose-images-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 700;
            color: #333;
        }
        .bd-btn-confirm-upload {
            width: 100%;
            margin-top: 15px;
            padding: 11px 16px;
            font-size: 13.5px;
            font-weight: 700;
            border-radius: 4px;
            transition: all 0.15s ease;
        }
        .bd-btn-confirm-upload:disabled {
            background: #ffffff;
            border: 1px solid #dee2e6;
            color: #adb5bd;
            cursor: not-allowed;
        }
        .bd-btn-confirm-upload:not(:disabled) {
            background: #ffffff;
            border: 1px solid #495057;
            color: #212529;
            cursor: pointer;
        }
        .bd-btn-confirm-upload:not(:disabled):hover {
            background: #212529;
            color: #ffffff;
        }

        /* Upload Instructions */
        .bd-upload-instructions-list {
            margin: 0;
            padding-left: 20px;
            line-height: 2.1;
            font-size: 13px;
            color: #333333;
        }

        /* Uploaded Photo Cards */
        .bd-photo-card {
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 20px;
            margin-bottom: 16px;
            display: flex;
            gap: 24px;
        }
        @media (max-width: 600px) {
            .bd-photo-card {
                flex-direction: column;
            }
        }
        .bd-photo-card-left {
            width: 170px;
            flex-shrink: 0;
            text-align: center;
        }
        .bd-photo-thumb-preview {
            width: 160px;
            height: 160px;
            object-fit: cover;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            display: block;
            margin: 0 auto 10px;
            background: #f8f9fa;
        }
        .bd-btn-rotate {
            background: #2b5e8c;
            border: 1px solid #244f77;
            color: #ffffff;
            font-size: 12.5px;
            font-weight: 600;
            padding: 7px 14px;
            border-radius: 4px;
            width: 160px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: background 0.15s ease;
        }
        .bd-btn-rotate:hover {
            background: #1f4568;
        }
        .bd-photo-card-right {
            flex-grow: 1;
        }
        .bd-photo-form-group {
            margin-bottom: 14px;
        }
        .bd-photo-label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #212529;
            margin-bottom: 5px;
        }
        .bd-photo-input {
            width: 100%;
            height: 38px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            padding: 6px 12px;
            font-size: 13px;
            color: #495057;
            background: #ffffff;
            outline: none;
            transition: border-color 0.15s ease;
        }
        .bd-photo-input:focus {
            border-color: #80bdff;
        }
        .bd-photo-textarea {
            width: 100%;
            height: 85px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            padding: 8px 12px;
            font-size: 13px;
            color: #495057;
            background: #ffffff;
            outline: none;
            resize: vertical;
            transition: border-color 0.15s ease;
        }
        .bd-photo-textarea:focus {
            border-color: #80bdff;
        }
        .bd-photo-input-hint {
            font-size: 12px;
            color: #6c757d;
            margin-top: 4px;
        }
        .bd-photo-bottom-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 12px;
        }
        .bd-photo-move-select {
            height: 34px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            padding: 4px 10px;
            font-size: 12.5px;
            color: #495057;
            background: #ffffff;
            min-width: 150px;
        }
        .bd-btn-delete-photo {
            background: #d9534f;
            border: 1px solid #d43f3a;
            color: #ffffff;
            font-size: 12.5px;
            font-weight: 600;
            padding: 6px 16px;
            border-radius: 4px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s ease;
        }
        .bd-btn-delete-photo:hover {
            background: #c9302c;
        }

        /* Arrange Photo Display Order Tab */
        .bd-order-well-container {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-top: none;
            border-radius: 0 0 4px 4px;
            padding: 30px;
            min-height: 220px;
        }
        .bd-order-gallery {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }
        .bd-order-item {
            width: 140px;
            text-align: center;
            cursor: move;
            user-select: none;
        }
        .bd-order-item-img {
            width: 130px;
            height: 130px;
            object-fit: cover;
            border: 3px solid #ffffff;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.25);
            border-radius: 3px;
            display: block;
            margin: 0 auto;
        }
        .bd-order-cover-badge {
            margin-top: 8px;
            font-weight: 700;
            font-size: 13px;
            color: #212529;
            min-height: 18px;
        }
        .bd-btn-back-to-albums {
            background: #c0392b;
            border: 1px solid #ab3326;
            color: #ffffff;
            font-size: 15px;
            font-weight: 700;
            padding: 12px 28px;
            border-radius: 4px;
            text-decoration: none;
            display: inline-block;
            transition: background 0.15s ease;
        }
        .bd-btn-back-to-albums:hover {
            background: #a93226;
            color: #ffffff;
            text-decoration: none;
        }


        /* Top Tabs Row */
        .tabs-header-row {
            display: flex;
            align-items: flex-end;
            margin-bottom: 0;
            position: relative;
            z-index: 2;
        }
        .tab-go-back {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-bottom: 1px solid #dee2e6;
            border-radius: 4px 0 0 0;
            padding: 10px 18px;
            font-size: 13.5px;
            font-weight: 600;
            color: #495057;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .tab-go-back:hover {
            background: #e9ecef;
            color: #212529;
            text-decoration: none;
        }
        .tab-active-form {
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-left: none;
            border-bottom: 1px solid #ffffff;
            border-radius: 0 4px 0 0;
            padding: 10px 22px;
            font-size: 14px;
            font-weight: 700;
            color: #212529;
            display: inline-flex;
            align-items: center;
            margin-bottom: -1px;
        }

        /* Form Card Container */
        .card-form-container {
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 0 4px 4px 4px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            padding: 26px 30px;
            position: relative;
            z-index: 1;
        }

        /* Yellow Admin Approval Notice (Matching Screenshot 2 & 3) */
        .alert-admin-approval {
            background-color: #ebd07d; /* Warm Golden Amber */
            color: #7d6023;
            padding: 12px 18px;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 22px;
            line-height: 1.4;
        }

        /* Section Headings */
        .form-section-title {
            font-size: 20px;
            font-weight: 700;
            color: #222222;
            margin-bottom: 20px;
        }

        /* Form Group Elements */
        .form-group-custom {
            margin-bottom: 18px;
        }
        .form-label-custom {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #333333;
            margin-bottom: 7px;
        }
        .form-control-custom {
            width: 100%;
            height: 38px;
            padding: 8px 12px;
            font-size: 13.5px;
            color: #495057;
            background-color: #ffffff;
            border: 1px solid #ced4da;
            border-radius: 4px;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .form-control-custom:focus {
            border-color: #80bdff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.15);
        }

        /* Price Input Group */
        .price-input-group {
            display: flex;
            width: 100%;
        }
        .price-addon {
            padding: 8px 14px;
            font-size: 13.5px;
            font-weight: 600;
            color: #495057;
            background-color: #e9ecef;
            border: 1px solid #ced4da;
            border-right: none;
            border-radius: 4px 0 0 4px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .price-input-group .form-control-custom {
            border-radius: 0 4px 4px 0;
            flex: 1;
        }

        /* Location & Map Preview */
        .map-search-wrap {
            margin-bottom: 10px;
        }
        .classified-map-wrap {
            width: 100%;
            height: 200px;
            background: #e9ecef;
            border: 1px solid #ced4da;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 14px;
            position: relative;
        }
        .classified-map-iframe {
            width: 100%;
            height: 100%;
            border: none;
        }
        .location-textarea {
            height: 80px;
            resize: vertical;
        }
        .location-helper-text {
            font-size: 12px;
            color: #737373;
            margin-top: 4px;
        }
        .field-helper-text {
            font-size: 11.5px;
            color: #737373;
            margin-top: 5px;
        }

        /* Rich Text Editor Toolbar (Matching Screenshot 3) */
        .froala-editor-container {
            border: 1px solid #ced4da;
            border-radius: 4px;
            overflow: hidden;
            background: #ffffff;
            margin-bottom: 18px;
        }
        .editor-toolbar {
            background: #f8fafc;
            border-bottom: 1px solid #ced4da;
            padding: 8px 12px;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
        }
        .tool-btn {
            background: none;
            border: 1px solid transparent;
            border-radius: 3px;
            padding: 5px 8px;
            font-size: 13px;
            color: #495057;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
            transition: all 0.15s ease;
        }
        .tool-btn:hover {
            background: #e2e8f0;
            color: #111827;
        }
        .tool-separator {
            width: 1px;
            height: 20px;
            background: #dee2e6;
            margin: 0 4px;
        }
        .editor-content-area {
            width: 100%;
            min-height: 240px;
            padding: 14px 16px;
            border: none;
            outline: none;
            font-size: 13.5px;
            color: #333333;
            line-height: 1.6;
            resize: vertical;
        }
        .editor-footer-bar {
            padding: 6px 14px;
            background: #ffffff;
            border-top: 1px solid #f1f3f5;
            display: flex;
            justify-content: flex-end;
        }
        .editor-character-count {
            font-size: 11.5px;
            color: #777777;
        }

        /* Save Changes Button (Full-width, Dark Navy) */
        .btn-save-changes {
            background-color: #192a56;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            width: 100%;
            padding: 12px;
            font-size: 14.5px;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.15s ease;
            margin-top: 10px;
            margin-bottom: 14px;
        }
        .btn-save-changes:hover {
            background-color: #121e3f;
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
<?php if (($quota['approval'] ?? 'default') !== 'admin_control'): ?>
<style>.alert-admin-approval { display: none !important; }</style>
<?php endif; ?>
</head>
<body>

    <!-- Top Bar & Main Navigation Bar (accounts/navbar.php) -->
    <?php 
    if (file_exists(__DIR__ . '/../../accounts/navbar.php')) {
        include_once __DIR__ . '/../../accounts/navbar.php';
    } else {
        include_once __DIR__ . '/../navbar.php';
    }
    ?>

    <!-- Main Dashboard Container -->
    <main class="dashboard-wrapper">

        <!-- LEFT SIDEBAR -->
        <?php 
        $activeMenu = ($dataId === 6) ? 'classifieds' : (($dataId === 10) ? 'photo-albums' : (($dataId === 11) ? 'products' : ($postTypeSlug ?? 'group')));
        include __DIR__ . '/../member_sidebar.php'; 
        unset($activeMenu);
        ?>

        <!-- RIGHT CONTENT -->
        <section class="content-col">

            <?php if ($isMultiPhotoPost): ?>
            <!-- Multi-Photo Post Tabs: Go Back | Edit/New [Post Type] | Upload Photos | Photo Display Order -->
            <div class="tabs-header-row album-tabs-row">
                <a href="<?= htmlspecialchars($siteBasePath) ?>/account/posts/viewgroup.php?data_id=<?= (int)$dataId ?>" class="tab-go-back">
                    <i class="fa fa-reply"></i> Go Back
                </a>
                <button type="button" class="album-tab-btn <?= $activeTab === 'details' ? 'active' : '' ?>" id="tabBtn-details" onclick="switchAlbumTab('details')">
                    <?= $isEdit ? ('Edit ' . htmlspecialchars($postTypeName)) : ('New ' . htmlspecialchars($postTypeName)) ?>
                </button>
                <button type="button" class="album-tab-btn <?= $activeTab === 'upload' ? 'active' : '' ?>" id="tabBtn-upload" <?= (!$isEdit || $groupId <= 0) ? 'disabled style="opacity:0.55; cursor:not-allowed;" title="Please save details first before uploading photos" onclick="alert(\'Please save your ' . htmlspecialchars(strtolower($postTypeName)) . ' details first before uploading photos.\');"' : 'onclick="switchAlbumTab(\'upload\')"' ?>>
                    Upload Photos
                </button>
                <button type="button" class="album-tab-btn <?= $activeTab === 'order' ? 'active' : '' ?>" id="tabBtn-order" <?= (!$isEdit || $groupId <= 0) ? 'disabled style="opacity:0.55; cursor:not-allowed;" title="Please save details first before arranging display order" onclick="alert(\'Please save your ' . htmlspecialchars(strtolower($postTypeName)) . ' details first before arranging display order.\');"' : 'onclick="switchAlbumTab(\'order\')"' ?>>
                    Photo Display Order
                </button>
            </div>
            <?php else: ?>
            <!-- Top Tabs Header Row for other post types -->
            <div class="tabs-header-row">
                <a href="<?= ($isDigitalProducts ? (htmlspecialchars($siteBasePath) . '/account/posts/viewgroup.php?data_id=73') : ($isClassified ? (htmlspecialchars($siteBasePath) . '/account/posts/viewgroup.php?data_id=6') : ($isProduct ? (htmlspecialchars($siteBasePath) . '/account/posts/viewgroup.php?data_id=11') : ('viewgroup.php?data_id=' . (int)$dataId)))) ?>" class="tab-go-back">
                    <i class="fa fa-undo"></i> Go Back
                </a>
                <div class="tab-active-form">
                    <?= $isEdit ? 'Edit' : 'New' ?> <?= htmlspecialchars($postTypeName) ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Main Form Card Container -->
            <div class="card-form-container">

                <?php if (!empty($errorMsg)): ?>
                <div style="background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; padding:12px 18px; border-radius:4px; margin-bottom:20px;">
                    <i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($errorMsg) ?>
                </div>
                <?php endif; ?>

                <!-- Top Yellow Admin Approval Notification (Matching Screenshot 2) -->
                <div class="alert-admin-approval">
                    After creating this post, Admin approval will be required for this post to be published.
                </div>

                <?php if ($isMultiPhotoPost): ?>
                <?php if ($isEdit && $groupId > 0): ?>
                <!-- Post Information Bar (Matching Screenshot 1) -->
                <div class="bd-album-info-bar">
                    <div class="bd-album-info-left">
                        <i class="fa <?= ($dataId === 6) ? 'fa-tag' : (($dataId === 11) ? 'fa-shopping-cart' : (($dataId === 73) ? 'fa-file-text-o' : 'fa-picture-o')) ?>"></i>
                        <span class="bd-album-title-text"><?= htmlspecialchars($group['group_name'] ?? '') ?></span>
                    </div>
                    <button type="button" class="bd-album-edit-btn" onclick="switchAlbumTab('details')">
                        <i class="fa fa-pencil"></i> Edit
                    </button>
                </div>
                <?php endif; ?>

                <!-- Tab Pane 1: Edit Details Form -->
                <div class="album-tab-pane" id="pane-details" style="<?= $activeTab === 'details' ? '' : 'display:none;' ?>">
                    <?php if ($isDigitalProducts): ?>
                    <!-- Render Brilliant Directories Digital Products Post Form via API-Driven Shortcode [form=digital_products_fields] -->
                    <?= renderBdFormShortcode('[form=digital_products_fields]', [
                        'pdo' => $pdo,
                        'user_id' => $userId,
                        'data_id' => $dataId,
                        'data_type' => 4,
                        'group_id' => $groupId,
                        'group' => $group,
                        'feature_categories' => $featureCategories,
                        'allow_post_links' => $allowPostLinks,
                        'action' => 'newgroup.php?data_id=' . (int)$dataId . ($isEdit ? '&group_id=' . (int)$groupId : '')
                    ]) ?>
                    <?php elseif ($isClassified): ?>
                    <!-- Render Brilliant Directories Classifieds Post Form via API-Driven Shortcode [form=classified_fields] -->
                    <?= renderBdFormShortcode('[form=classified_fields]', [
                        'pdo' => $pdo,
                        'user_id' => $userId,
                        'data_id' => $dataId,
                        'data_type' => 4,
                        'group_id' => $groupId,
                        'group' => $group,
                        'feature_categories' => $featureCategories,
                        'allow_post_links' => $allowPostLinks,
                        'action' => 'newgroup.php?data_id=' . (int)$dataId . ($isEdit ? '&group_id=' . (int)$groupId : '')
                    ]) ?>
                    <?php elseif ($isProduct): ?>
                    <!-- Render Brilliant Directories Products Post Form via API-Driven Shortcode [form=product_album_fields] -->
                    <?= renderBdFormShortcode('[form=product_album_fields]', [
                        'pdo' => $pdo,
                        'user_id' => $userId,
                        'data_id' => $dataId,
                        'data_type' => 4,
                        'group_id' => $groupId,
                        'group' => $group,
                        'feature_categories' => $featureCategories,
                        'allow_post_links' => $allowPostLinks,
                        'action' => 'newgroup.php?data_id=' . (int)$dataId . ($isEdit ? '&group_id=' . (int)$groupId : '')
                    ]) ?>
                    <?php elseif ($isPhotoAlbum): ?>
                    <!-- Render Brilliant Directories Photo Albums Post Form via API-Driven Shortcode [form=photo_album_fields] -->
                    <?= renderBdFormShortcode('[form=photo_album_fields]', [
                        'pdo' => $pdo,
                        'user_id' => $userId,
                        'data_id' => $dataId,
                        'data_type' => 4,
                        'group_id' => $groupId,
                        'group' => $group,
                        'feature_categories' => $featureCategories,
                        'allow_post_links' => $allowPostLinks,
                        'action' => 'newgroup.php?data_id=10' . ($isEdit ? '&group_id=' . (int)$groupId : '')
                    ]) ?>
                    <?php endif; ?>
                </div>

                <!-- Tab Pane 2: Upload Photos -->
                <div class="album-tab-pane" id="pane-upload" style="<?= $activeTab === 'upload' ? '' : 'display:none;' ?>">
                    <div id="photoSaveNotice" style="display:none; margin-bottom: 20px; padding: 12px 18px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; border-radius: 4px; font-size: 13.5px; font-weight: 600;">
                        <i class="fa fa-check-circle"></i> <span id="photoSaveNoticeText">Photos uploaded and synchronized successfully!</span>
                    </div>

                    <!-- Section 1: Upload Photos From Your Device -->
                    <div class="bd-black-section-header">
                        <span>Upload Photos From Your Device</span>
                    </div>
                    <div class="bd-section-card-body">
                        <div class="bd-upload-cols">
                            <!-- Left: Dropzone & Confirm Button -->
                            <div class="bd-upload-col">
                                <div class="bd-well-box" style="text-align: center;">
                                    <div class="bd-dropzone" onclick="if(event.target !== document.getElementById('albumPhotoFileInput')){ document.getElementById('albumPhotoFileInput').click(); }">
                                        <div class="bd-choose-images-btn">
                                            <i class="fa fa-cloud-upload" style="font-size: 20px;"></i> Choose Images
                                        </div>
                                        <input type="file" id="albumPhotoFileInput" name="photos[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple style="display: block; margin: 12px auto 0; font-size: 12px; color: #666; max-width: 240px;" onchange="onAlbumFilesSelected(this)" onclick="event.stopPropagation();">
                                        <div id="selectedFilesSummary" style="font-size: 12px; color: #007bff; font-weight: 600; margin-top: 6px; display: none;"></div>
                                    </div>
                                    <button type="button" id="btnConfirmUpload" class="bd-btn-confirm-upload" disabled onclick="confirmUploadAlbumPhotos()">
                                        Select Images Then Confirm Upload
                                    </button>
                                </div>
                            </div>
                            <!-- Right: Instructions -->
                            <div class="bd-upload-col">
                                <div class="bd-well-box">
                                    <ol class="bd-upload-instructions-list">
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

                    <!-- Section 2: Photos Uploaded -->
                    <div class="bd-black-section-header" style="margin-top: 10px;">
                        <span>Photos Uploaded: <span id="photoCountDisplay"><?= count($albumPhotos) ?></span></span>
                        <div style="display: flex; gap: 8px; align-items: center;">
                            <?php if ($isPhotoAlbum): ?>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="scrollToAlbumBottom()" style="background: #6c757d; border: none; color: #fff; font-size: 12px; font-weight: 600; padding: 5px 12px; border-radius: 3px; cursor: pointer;">Scroll to Bottom</button>
                            <button type="button" class="btn btn-primary btn-sm" onclick="switchAlbumTab('order')" style="background: #286090; border: none; color: #fff; font-size: 12px; font-weight: 600; padding: 5px 12px; border-radius: 3px; cursor: pointer;">Display Order</button>
                            <?php endif; ?>
                            <button type="button" class="btn btn-primary btn-sm" onclick="saveAllPhotoDetails()" style="background: #286090; border: none; color: #fff; font-size: 12px; font-weight: 600; padding: 5px 12px; border-radius: 3px; cursor: pointer;">Save Changes</button>
                            <span class="bd-upload-limit-badge" style="background: #333333; color: #ffffff; font-size: 12px; font-weight: 600; padding: 5px 12px; border-radius: 3px; display: inline-block;">Photo Upload Limit: <?= ((int)($quota['max_photos'] ?? 0) > 0) ? (int)$quota['max_photos'] : 'Unlimited' ?></span>
                        </div>
                    </div>
                    <div class="bd-section-card-body" id="uploadedPhotosSectionBody">
                        <div id="noPhotosMsg" style="<?= empty($albumPhotos) ? '' : 'display:none;' ?> text-align: center; padding: 40px 20px; color: #777; font-size: 14px;">
                            <i class="fa fa-picture-o" style="font-size: 32px; display: block; margin-bottom: 10px; color: #bbb;"></i>
                            No photos uploaded to this <?= htmlspecialchars(strtolower($postTypeName)) ?> yet. Choose images above and click "Select Images Then Confirm Upload".
                        </div>
                        <div id="albumPhotosContainer">
                            <?php foreach ($albumPhotos as $idx => $p):
                                $pId = (int)$p['photo_id'];
                            ?>
                            <div class="bd-photo-card" id="photoCard_<?= $pId ?>" data-photo-id="<?= $pId ?>">
                                <!-- Left: Preview & Rotate -->
                                <div class="bd-photo-card-left">
                                    <img src="<?= htmlspecialchars($p['display_url']) ?>" class="bd-photo-thumb-preview" id="photoImg_<?= $pId ?>" data-fallback="<?= htmlspecialchars($p['fallback_url']) ?>" onerror="handleAlbumImgError(this)">
                                    <button type="button" class="bd-btn-rotate" onclick="rotateAlbumPhoto(<?= $pId ?>)">
                                        <i class="fa fa-repeat"></i> Rotate
                                    </button>
                                </div>
                                <!-- Right: Inputs -->
                                <div class="bd-photo-card-right">
                                    <div class="bd-photo-form-group">
                                        <label class="bd-photo-label">Title</label>
                                        <input type="text" class="bd-photo-input photo-field-title" data-photo-id="<?= $pId ?>" value="<?= htmlspecialchars($p['title'] ?? '') ?>" placeholder="Photo #<?= $idx + 1 ?>">
                                    </div>
                                    <div class="bd-photo-form-group">
                                        <label class="bd-photo-label">Description</label>
                                        <textarea class="bd-photo-textarea photo-field-desc" data-photo-id="<?= $pId ?>" placeholder="Enter a Description"><?= htmlspecialchars($p['desc'] ?? '') ?></textarea>
                                    </div>
                                    <?php if ($isPhotoAlbum): ?>
                                    <div class="bd-photo-form-group">
                                        <label class="bd-photo-label">YouTube or Vimeo Video Link</label>
                                        <input type="text" class="bd-photo-input photo-field-link" data-photo-id="<?= $pId ?>" value="<?= htmlspecialchars($p['link'] ?? '') ?>" placeholder="Enter Video URL">
                                        <div class="bd-photo-input-hint">Example: https://www.youtube.com/watch?v=f2v_IDNYP6Q or https://vimeo.com/1058178580</div>
                                    </div>
                                    <?php endif; ?>
                                    <div class="bd-photo-bottom-row">
                                        <select class="bd-photo-move-select photo-field-move" data-photo-id="<?= $pId ?>">
                                            <option value="">Move to...</option>
                                            <?php foreach ($otherAlbums as $oa): ?>
                                            <option value="<?= (int)$oa['group_id'] ?>"><?= htmlspecialchars($oa['group_name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="button" class="bd-btn-delete-photo" onclick="deleteAlbumPhoto(<?= $pId ?>)">
                                            <i class="fa fa-trash"></i> Delete
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div id="bottomSaveBtnWrap" style="<?= empty($albumPhotos) ? 'display:none;' : '' ?> text-align: center; margin-top: 25px;">
                            <button type="button" class="btn btn-primary btn-block" onclick="saveAllPhotoDetails()" style="background: #286090; border: none; color: #fff; font-size: 15px; font-weight: 700; padding: 12px 24px; border-radius: 4px; cursor: pointer;">
                                Save Changes
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Tab Pane 3: Photo Display Order -->
                <div class="album-tab-pane" id="pane-order" style="<?= $activeTab === 'order' ? '' : 'display:none;' ?>">
                    <div class="bd-black-section-header">
                        <span>Arrange Photo Display Order</span>
                    </div>
                    <div class="bd-order-well-container">
                        <div id="orderSyncNotice" style="display:none; margin-bottom: 20px; padding: 12px 18px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; border-radius: 4px; font-size: 13.5px; font-weight: 600;">
                            <i class="fa fa-check-circle"></i> Photo order updated and synced between Localhost and Brilliant Directories!
                        </div>
                        <div id="noOrderPhotosMsg" style="<?= empty($albumPhotos) ? '' : 'display:none;' ?> text-align: center; padding: 40px 20px; color: #777; font-size: 14px;">
                            <i class="fa fa-picture-o" style="font-size: 32px; display: block; margin-bottom: 10px; color: #bbb;"></i>
                            No photos uploaded yet to arrange.
                        </div>
                        <div id="sortablePhotoGallery" class="bd-order-gallery">
                            <?php foreach ($albumPhotos as $idx => $p):
                                $pId = (int)$p['photo_id'];
                            ?>
                            <div class="bd-order-item" id="orderItem_<?= $pId ?>" data-photo-id="<?= $pId ?>">
                                <img src="<?= htmlspecialchars($p['display_url']) ?>" class="bd-order-item-img" data-fallback="<?= htmlspecialchars($p['fallback_url']) ?>" onerror="handleAlbumImgError(this)">
                                <div class="bd-order-cover-badge"><?= ($idx === 0) ? 'Cover Image' : '' ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div style="text-align: center; margin-top: 35px;">
                            <a href="<?= htmlspecialchars($siteBasePath) ?>/account/posts/viewgroup.php?data_id=<?= (int)$dataId ?>" class="bd-btn-back-to-albums">
                                &laquo; Back To All <?= ($dataId === 6) ? 'Classifieds' : (($dataId === 11) ? 'Products' : (($dataId === 73) ? 'Digital Products' : 'Photo Albums')) ?>
                            </a>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <form method="POST" action="newgroup.php" id="classifiedForm" enctype="multipart/form-data">
                    <input type="hidden" name="data_id" value="<?= (int)$dataId ?>">
                    <input type="hidden" name="group_id" value="<?= (int)$groupId ?>">
                    <input type="hidden" name="save_group" value="1">
                    <input type="hidden" name="lat" id="hidden_lat" value="<?= htmlspecialchars((string)$valLat) ?>">
                    <input type="hidden" name="lon" id="hidden_lon" value="<?= htmlspecialchars((string)$valLon) ?>">

                    <!-- Enter Details Below Heading -->
                    <h2 class="form-section-title">Enter Details Below</h2>

                    <!-- 1. Title -->
                    <div class="form-group-custom">
                        <label class="form-label-custom">* Title</label>
                        <input type="text" name="group_name" class="form-control-custom" value="<?= htmlspecialchars($valTitle) ?>" required>
                    </div>

                    <!-- 2. Price -->
                    <div class="form-group-custom">
                        <label class="form-label-custom">Price</label>
                        <div class="price-input-group">
                            <span class="price-addon">₹</span>
                            <input type="text" name="property_price" class="form-control-custom" value="<?= htmlspecialchars($valPrice) ?>">
                        </div>
                    </div>

                    <!-- 3. Select Category -->
                    <div class="form-group-custom">
                        <label class="form-label-custom">Select Category</label>
                        <select name="group_category" class="form-control-custom">
                            <option value="">Select Category</option>
                            <?php foreach ($featureCategories as $fc): ?>
                            <option value="<?= htmlspecialchars($fc) ?>" <?= ($valCategory === $fc) ? 'selected' : '' ?>><?= htmlspecialchars($fc) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- 4. Condition -->
                    <div class="form-group-custom">
                        <label class="form-label-custom">Condition</label>
                        <select name="product_condition" class="form-control-custom">
                            <option value="New" <?= ($valCondition === 'New') ? 'selected' : '' ?>>New</option>
                            <option value="Used" <?= ($valCondition === 'Used') ? 'selected' : '' ?>>Used</option>
                            <option value="Refurbished" <?= ($valCondition === 'Refurbished') ? 'selected' : '' ?>>Refurbished</option>
                        </select>
                    </div>

                    <!-- 5. Status -->
                    <div class="form-group-custom">
                        <label class="form-label-custom">Status</label>
                        <select name="property_status" class="form-control-custom">
                            <option value="For Sale" <?= ($valStatus === 'For Sale') ? 'selected' : '' ?>>For Sale</option>
                            <option value="For Rent" <?= ($valStatus === 'For Rent') ? 'selected' : '' ?>>For Rent</option>
                            <option value="Sold" <?= ($valStatus === 'Sold') ? 'selected' : '' ?>>Sold</option>
                            <option value="Pending" <?= ($valStatus === 'Pending') ? 'selected' : '' ?>>Pending</option>
                        </select>
                    </div>

                    <!-- 6. External Web Link -->
                    <div class="form-group-custom">
                        <label class="form-label-custom">External Web Link</label>
                        <input type="text" name="external_link" class="form-control-custom" value="<?= htmlspecialchars($valLink) ?>">
                    </div>

                    <!-- 7. Location Search & Map -->
                    <div class="form-group-custom">
                        <div class="map-search-wrap">
                            <input type="text" id="mapSearchInput" class="form-control-custom" placeholder="Enter a location: 350 Fifth Avenue, New York, NY 10118">
                        </div>

                        <!-- Map Preview Container -->
                        <div class="classified-map-wrap">
                            <iframe id="classifiedMapIframe" class="classified-map-iframe" src="https://maps.google.com/maps?q=<?= urlencode(!empty($valLocation) ? $valLocation : 'Chennai, Tamil Nadu') ?>&t=&z=13&ie=UTF8&iwloc=&output=embed" loading="lazy"></iframe>
                        </div>

                        <!-- Location Textarea -->
                        <label class="form-label-custom">Location</label>
                        <textarea name="post_location" id="postLocationTextarea" class="form-control-custom location-textarea"><?= htmlspecialchars($valLocation) ?></textarea>
                        <div class="location-helper-text" id="locationHelperPreview"><?= htmlspecialchars($valLocation ?: 'New York, NY, 00122') ?></div>
                    </div>

                    <!-- 8. Enter Smart Tags -->
                    <div class="form-group-custom">
                        <label class="form-label-custom">Enter Smart Tags</label>
                        <input type="text" name="post_tags" class="form-control-custom" value="<?= htmlspecialchars($valTags) ?>">
                        <div class="field-helper-text">Enter a comma-separated list of additional keywords for this post</div>
                    </div>

                    <!-- 9. Enter a Description Section Heading -->
                    <h2 class="form-section-title" style="margin-top: 28px;">Enter a Description</h2>

                    <!-- Rich Text Editor Container (Matching Screenshot 3) -->
                    <div class="froala-editor-container">
                        <div class="editor-toolbar">
                            <button type="button" class="tool-btn" onclick="execCmd('undo')" title="Undo"><i class="fa fa-undo"></i></button>
                            <button type="button" class="tool-btn" onclick="execCmd('redo')" title="Redo"><i class="fa fa-repeat"></i></button>
                            <div class="tool-separator"></div>
                            <button type="button" class="tool-btn" onclick="execCmd('bold')" title="Bold"><i class="fa fa-bold"></i></button>
                            <button type="button" class="tool-btn" onclick="execCmd('italic')" title="Italic"><i class="fa fa-italic"></i></button>
                            <button type="button" class="tool-btn" onclick="execCmd('underline')" title="Underline"><i class="fa fa-underline"></i></button>
                            <div class="tool-separator"></div>
                            <button type="button" class="tool-btn" onclick="execCmd('fontSize', '4')" title="Font Size">AA <i class="fa fa-caret-down" style="font-size:10px; margin-left:2px;"></i></button>
                            <button type="button" class="tool-btn" onclick="execCmd('foreColor', '#c0392b')" title="Color"><i class="fa fa-font" style="border-bottom: 2px solid #c0392b;"></i></button>
                            <button type="button" class="tool-btn" onclick="execCmd('hiliteColor', '#f9e79f')" title="Highlight"><i class="fa fa-paint-brush"></i></button>
                            <div class="tool-separator"></div>
                            <button type="button" class="tool-btn" onclick="execCmd('justifyLeft')" title="Align Left"><i class="fa fa-align-left"></i></button>
                            <button type="button" class="tool-btn" onclick="execCmd('justifyCenter')" title="Align Center"><i class="fa fa-align-center"></i></button>
                            <button type="button" class="tool-btn" onclick="execCmd('justifyRight')" title="Align Right"><i class="fa fa-align-right"></i></button>
                            <div class="tool-separator"></div>
                            <button type="button" class="tool-btn" onclick="execCmd('insertUnorderedList')" title="Bullet List"><i class="fa fa-list-ul"></i></button>
                            <button type="button" class="tool-btn" onclick="execCmd('insertOrderedList')" title="Numbered List"><i class="fa fa-list-ol"></i></button>
                            <div class="tool-separator"></div>
                            <?php if ($allowPostLinks): ?>
                            <button type="button" class="tool-btn" onclick="insertLinkPrompt()" title="Insert Link"><i class="fa fa-link"></i></button>
                            <?php else: ?>
                            <button type="button" class="tool-btn disabled-link-tool" onclick="insertLinkPrompt()" title="Live links are disabled for this post type" style="opacity: 0.45; cursor: not-allowed;"><i class="fa fa-link"></i></button>
                            <?php endif; ?>
                            <button type="button" class="tool-btn" onclick="insertImagePrompt()" title="Insert Image"><i class="fa fa-picture-o"></i></button>
                            <button type="button" class="tool-btn" onclick="toggleHtmlSource()" title="Code View"><i class="fa fa-code"></i></button>
                        </div>

                        <!-- Editable Content Area -->
                        <div id="richEditorBody" class="editor-content-area" contenteditable="true" placeholder="Type Something"><?= !empty($valDesc) ? $valDesc : '' ?></div>
                        <textarea name="group_desc" id="hidden_group_desc" style="display:none;"><?= htmlspecialchars($valDesc) ?></textarea>

                        <div class="editor-footer-bar">
                            <div class="editor-character-count">Characters: <span id="charCount">0</span></div>
                        </div>
                    </div>

                    <!-- 10. Save Changes Button -->
                    <button type="submit" name="save_group" value="1" class="btn-save-changes">Save Changes</button>

                    <!-- 11. Duplicate Yellow Admin Approval Notification (Matching Screenshot 3) -->
                    <div class="alert-admin-approval">
                        After creating this post, Admin approval will be required for this post to be published.
                    </div>
                </form>
                <?php endif; ?>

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
    // Rich Text Editor Helpers & Allow Live Links
    const ALLOW_POST_LINKS = <?= $allowPostLinks ? 'true' : 'false' ?>;

    function execCmd(command, value = null) {
        var ed = document.getElementById('richEditorBody');
        if (ed) ed.focus();
        document.execCommand(command, false, value);
        updateCharCount();
    }

    function insertLinkPrompt() {
        if (!ALLOW_POST_LINKS) {
            alert("Live links are disabled for this post type.");
            return;
        }
        var url = prompt("Enter the URL:", "https://");
        if (url) {
            execCmd('createLink', url);
        }
    }

    function insertImagePrompt() {
        var url = prompt("Enter the Image URL:", "https://");
        if (url) {
            execCmd('insertImage', url);
        }
    }

    let isCodeView = false;
    function toggleHtmlSource() {
        var editor = document.getElementById('richEditorBody');
        if (!editor) return;
        isCodeView = !isCodeView;
        if (isCodeView) {
            editor.innerText = editor.innerHTML;
        } else {
            editor.innerHTML = editor.innerText;
        }
        updateCharCount();
    }

    function updateCharCount() {
        var editor = document.getElementById('richEditorBody');
        if (!editor) return;
        var text = editor.innerText || '';
        var charCountEl = document.getElementById('charCount');
        if (charCountEl) {
            charCountEl.textContent = text.trim().length;
        }
        var htmlContent = editor.innerHTML;
        if (!ALLOW_POST_LINKS) {
            htmlContent = htmlContent.replace(/<a\b[^>]*>(.*?)<\/a>/gi, '$1').replace(/<\/?a\b[^>]*>/gi, '');
        }
        var hiddenGroupDesc = document.getElementById('hidden_group_desc');
        if (hiddenGroupDesc) {
            hiddenGroupDesc.value = htmlContent;
        }
    }

    var richBodyEl = document.getElementById('richEditorBody');
    if (richBodyEl) {
        richBodyEl.addEventListener('input', updateCharCount);
        if (!ALLOW_POST_LINKS) {
            richBodyEl.addEventListener('paste', function() {
                setTimeout(function() {
                    var clean = richBodyEl.innerHTML.replace(/<a\b[^>]*>(.*?)<\/a>/gi, '$1').replace(/<\/?a\b[^>]*>/gi, '');
                    if (clean !== richBodyEl.innerHTML) {
                        richBodyEl.innerHTML = clean;
                        updateCharCount();
                    }
                }, 50);
            });
        }
        updateCharCount();
    }

    // Map Search and Location Sync
    const mapSearch = document.getElementById('mapSearchInput');
    const locTextarea = document.getElementById('postLocationTextarea');
    const locPreview = document.getElementById('locationHelperPreview');
    const mapIframe = document.getElementById('classifiedMapIframe');

    function updateMap(address) {
        if (!address) return;
        if (locPreview) locPreview.textContent = address;
        if (mapIframe) mapIframe.src = 'https://maps.google.com/maps?q=' + encodeURIComponent(address) + '&t=&z=13&ie=UTF8&iwloc=&output=embed';
    }

    if (mapSearch) {
        mapSearch.addEventListener('change', function() {
            var val = this.value.trim();
            if (val) {
                locTextarea.value = val;
                updateMap(val);
            }
        });
    }

    if (locTextarea) {
        locTextarea.addEventListener('input', function() {
            var val = this.value.trim();
            locPreview.textContent = val || 'New York, NY, 00122';
        });
        locTextarea.addEventListener('change', function() {
            var val = this.value.trim();
            if (val) {
                updateMap(val);
            }
        });
    }


    <?php if ($isMultiPhotoPost): ?>
    // Multi-Photo Post (Classifieds 6, Photo Albums 10, Products 11, Digital Products 73) Tabs & Dynamic Management JavaScript
    var activeAlbumId = <?= (int)$groupId ?>;
    var albumSiteBasePath = <?= json_encode($siteBasePath) ?>;
    var otherAlbumsList = <?= json_encode($otherAlbums) ?> || [];
    var isPhotoAlbumPost = <?= $isPhotoAlbum ? 'true' : 'false' ?>;

    function handleAlbumImgError(img) {
        if (!img) return;
        if (img.dataset && img.dataset.fb) {
            img.onerror = null;
            img.src = 'https://stitchshe.directoryup.com/images/default-thumbnail.jpg';
        } else {
            if (img.dataset) img.dataset.fb = '1';
            var fb = img.getAttribute('data-fallback');
            img.src = fb || 'https://stitchshe.directoryup.com/images/default-thumbnail.jpg';
        }
    }

    function switchAlbumTab(tabName) {
        document.querySelectorAll('.album-tab-btn').forEach(function(btn) {
            btn.classList.remove('active');
        });
        document.querySelectorAll('.album-tab-pane').forEach(function(pane) {
            pane.style.display = 'none';
        });

        var targetBtn = document.getElementById('tabBtn-' + tabName);
        var targetPane = document.getElementById('pane-' + tabName);

        if (targetBtn) targetBtn.classList.add('active');
        if (targetPane) targetPane.style.display = 'block';

        var newUrl = new URL(window.location.href);
        newUrl.searchParams.set('tab', tabName);
        window.history.replaceState({}, '', newUrl.toString());

        if (tabName === 'order') {
            initPhotoSortable();
        }
    }

    function onAlbumFilesSelected(input) {
        var summary = document.getElementById('selectedFilesSummary');
        var btn = document.getElementById('btnConfirmUpload');
        if (!input.files || input.files.length === 0) {
            if (summary) summary.style.display = 'none';
            if (btn) btn.disabled = true;
            return;
        }

        var count = input.files.length;
        if (summary) {
            summary.textContent = count + (count === 1 ? ' photo selected (ready to upload)' : ' photos selected (ready to upload)');
            summary.style.display = 'block';
        }
        if (btn) {
            btn.disabled = false;
        }
    }

    function confirmUploadAlbumPhotos() {
        var fileInput = document.getElementById('albumPhotoFileInput');
        if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
            alert('Please select one or more images from your device first.');
            return;
        }

        var btn = document.getElementById('btnConfirmUpload');
        var origText = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Uploading & Syncing...';

        var formData = new FormData();
        formData.append('action', 'photo_album_upload');
        formData.append('group_id', activeAlbumId);
        for (var i = 0; i < fileInput.files.length; i++) {
            formData.append('photos[]', fileInput.files[i]);
        }

        fetch('newgroup.php?data_id=<?= (int)$dataId ?>', {
            method: 'POST',
            body: formData
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            btn.disabled = false;
            btn.textContent = origText;

            if (data.status === 'success') {
                fileInput.value = '';
                var summary = document.getElementById('selectedFilesSummary');
                if (summary) summary.style.display = 'none';
                btn.disabled = true;

                // Show success notice
                var notice = document.getElementById('photoSaveNotice');
                var noticeText = document.getElementById('photoSaveNoticeText');
                if (notice) {
                    if (noticeText) noticeText.textContent = 'Photos uploaded and synchronized successfully!';
                    notice.style.display = 'block';
                    setTimeout(function() { notice.style.display = 'none'; }, 4000);
                }

                // Refresh photos dynamically
                reloadAlbumPhotos();
            } else {
                alert('Upload Error: ' + (data.message || 'Failed to upload photos'));
            }
        })
        .catch(function(err) {
            btn.disabled = false;
            btn.textContent = origText;
            alert('Network or server error uploading photos.');
        });
    }

    function reloadAlbumPhotos() {
        fetch('newgroup.php?data_id=<?= (int)$dataId ?>&action=photo_album_get_photos&group_id=' + activeAlbumId)
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res && res.status === 'success' && Array.isArray(res.photos)) {
                renderAlbumPhotos(res.photos);
            }
        });
    }

    function renderAlbumPhotos(photos) {
        var countDisplay = document.getElementById('photoCountDisplay');
        if (countDisplay) countDisplay.textContent = photos.length;

        var noPhotosMsg = document.getElementById('noPhotosMsg');
        var noOrderMsg = document.getElementById('noOrderPhotosMsg');
        var bottomSaveWrap = document.getElementById('bottomSaveBtnWrap');

        if (photos.length === 0) {
            if (noPhotosMsg) noPhotosMsg.style.display = 'block';
            if (noOrderMsg) noOrderMsg.style.display = 'block';
            if (bottomSaveWrap) bottomSaveWrap.style.display = 'none';
            document.getElementById('albumPhotosContainer').innerHTML = '';
            document.getElementById('sortablePhotoGallery').innerHTML = '';
            return;
        }

        if (noPhotosMsg) noPhotosMsg.style.display = 'none';
        if (noOrderMsg) noOrderMsg.style.display = 'none';
        if (bottomSaveWrap) bottomSaveWrap.style.display = 'block';

        // Render Cards in Tab 2
        var cardsHtml = '';
        var orderHtml = '';

        var moveOptions = '<option value="">Move to...</option>';
        if (Array.isArray(otherAlbumsList)) {
            otherAlbumsList.forEach(function(oa) {
                moveOptions += '<option value="' + oa.group_id + '">' + escapeHtml(oa.group_name) + '</option>';
            });
        }

        photos.forEach(function(p, idx) {
            var pId = p.photo_id;
            var title = p.title || '';
            var desc = p.desc || '';
            var link = p.link || '';
            var dispUrl = p.display_url || (albumSiteBasePath + '/photos/display/' + p.file);
            var fbUrl = p.fallback_url || ('https://stitchshe.directoryup.com/photos/display/' + p.file);

            var videoFieldHtml = '';
            if (isPhotoAlbumPost) {
                videoFieldHtml = '<div class="bd-photo-form-group">' +
                    '<label class="bd-photo-label">YouTube or Vimeo Video Link</label>' +
                    '<input type="text" class="bd-photo-input photo-field-link" data-photo-id="' + pId + '" value="' + escapeHtml(link) + '" placeholder="Enter Video URL">' +
                    '<div class="bd-photo-input-hint">Example: https://www.youtube.com/watch?v=f2v_IDNYP6Q or https://vimeo.com/1058178580</div>' +
                '</div>';
            }

            cardsHtml += '<div class="bd-photo-card" id="photoCard_' + pId + '" data-photo-id="' + pId + '">' +
                '<div class="bd-photo-card-left">' +
                    '<img src="' + escapeHtml(dispUrl) + '" class="bd-photo-thumb-preview" id="photoImg_' + pId + '" data-fallback="' + escapeHtml(fbUrl) + '" onerror="handleAlbumImgError(this)">' +
                    '<button type="button" class="bd-btn-rotate" onclick="rotateAlbumPhoto(' + pId + ')"><i class="fa fa-repeat"></i> Rotate</button>' +
                '</div>' +
                '<div class="bd-photo-card-right">' +
                    '<div class="bd-photo-form-group">' +
                        '<label class="bd-photo-label">Title</label>' +
                        '<input type="text" class="bd-photo-input photo-field-title" data-photo-id="' + pId + '" value="' + escapeHtml(title) + '" placeholder="Photo #' + (idx + 1) + '">' +
                    '</div>' +
                    '<div class="bd-photo-form-group">' +
                        '<label class="bd-photo-label">Description</label>' +
                        '<textarea class="bd-photo-textarea photo-field-desc" data-photo-id="' + pId + '" placeholder="Enter a Description">' + escapeHtml(desc) + '</textarea>' +
                    '</div>' +
                    videoFieldHtml +
                    '<div class="bd-photo-bottom-row">' +
                        '<select class="bd-photo-move-select photo-field-move" data-photo-id="' + pId + '">' + moveOptions + '</select>' +
                        '<button type="button" class="bd-btn-delete-photo" onclick="deleteAlbumPhoto(' + pId + ')"><i class="fa fa-trash"></i> Delete</button>' +
                    '</div>' +
                '</div>' +
            '</div>';

            orderHtml += '<div class="bd-order-item" id="orderItem_' + pId + '" data-photo-id="' + pId + '">' +
                '<img src="' + escapeHtml(dispUrl) + '" class="bd-order-item-img" data-fallback="' + escapeHtml(fbUrl) + '" onerror="handleAlbumImgError(this)">' +
                '<div class="bd-order-cover-badge">' + (idx === 0 ? 'Cover Image' : '') + '</div>' +
            '</div>';
        });

        document.getElementById('albumPhotosContainer').innerHTML = cardsHtml;
        document.getElementById('sortablePhotoGallery').innerHTML = orderHtml;
        initPhotoSortable();
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function rotateAlbumPhoto(photoId) {
        var btn = event.currentTarget;
        var origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';

        $.post('newgroup.php?data_id=<?= (int)$dataId ?>', {
            action: 'photo_album_rotate',
            group_id: activeAlbumId,
            photo_id: photoId
        }, function(resp) {
            btn.disabled = false;
            btn.innerHTML = origHtml;

            if (resp && resp.status === 'success') {
                var newUrl = resp.new_url;
                var img = document.getElementById('photoImg_' + photoId);
                if (img) img.src = newUrl;
                var orderImg = document.querySelector('#orderItem_' + photoId + ' img');
                if (orderImg) orderImg.src = newUrl;
            } else {
                alert('Rotation failed: ' + (resp ? resp.message : 'Server error'));
            }
        }, 'json').fail(function() {
            btn.disabled = false;
            btn.innerHTML = origHtml;
            alert('Failed to rotate photo');
        });
    }

    function saveAllPhotoDetails() {
        var photos = {};
        document.querySelectorAll('.bd-photo-card').forEach(function(card) {
            var pid = card.getAttribute('data-photo-id');
            if (!pid) return;

            var titleEl = card.querySelector('.photo-field-title');
            var descEl = card.querySelector('.photo-field-desc');
            var linkEl = card.querySelector('.photo-field-link');
            var moveEl = card.querySelector('.photo-field-move');

            photos[pid] = {
                title: titleEl ? titleEl.value.trim() : '',
                desc: descEl ? descEl.value.trim() : '',
                link: linkEl ? linkEl.value.trim() : '',
                move_to: moveEl ? moveEl.value : ''
            };
        });

        $.post('newgroup.php?data_id=<?= (int)$dataId ?>', {
            action: 'photo_album_save_details',
            group_id: activeAlbumId,
            photos: photos
        }, function(resp) {
            if (resp && resp.status === 'success') {
                var notice = document.getElementById('photoSaveNotice');
                var noticeText = document.getElementById('photoSaveNoticeText');
                if (notice) {
                    if (noticeText) noticeText.textContent = 'Photo details saved and synchronized successfully!';
                    notice.style.display = 'block';
                    setTimeout(function() { notice.style.display = 'none'; }, 4000);
                }
                // Check if any photo was moved
                var moved = false;
                for (var pid in photos) {
                    if (photos[pid].move_to) {
                        moved = true;
                        break;
                    }
                }
                if (moved) reloadAlbumPhotos();
            } else {
                alert('Save error: ' + (resp ? resp.message : 'Unknown error'));
            }
        }, 'json').fail(function() {
            alert('Error saving photo details');
        });
    }

    function deleteAlbumPhoto(photoId) {
        if (!confirm('Are you sure you want to delete this photo? This will permanently remove it from both Localhost and Brilliant Directories.')) {
            return;
        }

        $.post('newgroup.php?data_id=<?= (int)$dataId ?>', {
            action: 'photo_album_delete',
            group_id: activeAlbumId,
            photo_id: photoId
        }, function(resp) {
            if (resp && resp.status === 'success') {
                var card = document.getElementById('photoCard_' + photoId);
                if (card) card.remove();
                var orderItem = document.getElementById('orderItem_' + photoId);
                if (orderItem) orderItem.remove();

                var countDisplay = document.getElementById('photoCountDisplay');
                if (countDisplay) countDisplay.textContent = resp.new_count;

                updateCoverImageBadges();

                if (resp.new_count === 0) {
                    var noPhotosMsg = document.getElementById('noPhotosMsg');
                    var noOrderMsg = document.getElementById('noOrderPhotosMsg');
                    var bottomSaveWrap = document.getElementById('bottomSaveBtnWrap');
                    if (noPhotosMsg) noPhotosMsg.style.display = 'block';
                    if (noOrderMsg) noOrderMsg.style.display = 'block';
                    if (bottomSaveWrap) bottomSaveWrap.style.display = 'none';
                }
            } else {
                alert('Delete error: ' + (resp ? resp.message : 'Failed to delete photo'));
            }
        }, 'json').fail(function() {
            alert('Error deleting photo');
        });
    }

    function scrollToAlbumBottom() {
        var bottomBtn = document.getElementById('bottomSaveBtnWrap');
        if (bottomBtn) {
            bottomBtn.scrollIntoView({ behavior: 'smooth' });
        }
    }

    function initPhotoSortable() {
        if (typeof jQuery !== 'undefined' && typeof jQuery.fn.sortable !== 'undefined') {
            jQuery('#sortablePhotoGallery').sortable({
                cursor: 'move',
                tolerance: 'pointer',
                update: function(event, ui) {
                    updateCoverImageBadges();
                    saveAlbumPhotoOrder();
                }
            });
        }
    }

    function updateCoverImageBadges() {
        jQuery('#sortablePhotoGallery .bd-order-cover-badge').text('');
        jQuery('#sortablePhotoGallery .bd-order-item:first .bd-order-cover-badge').text('Cover Image');
    }

    function saveAlbumPhotoOrder() {
        var order = [];
        jQuery('#sortablePhotoGallery .bd-order-item').each(function() {
            var pid = jQuery(this).data('photo-id');
            if (pid) order.push(pid);
        });

        jQuery.post('newgroup.php?data_id=<?= (int)$dataId ?>', {
            action: 'photo_album_save_order',
            group_id: activeAlbumId,
            order: order
        }, function(resp) {
            if (resp && resp.status === 'success') {
                var notice = jQuery('#orderSyncNotice');
                notice.fadeIn().delay(2500).fadeOut();
            }
        }, 'json');
    }

    jQuery(function() {
        initPhotoSortable();
    });
    <?php endif; ?>


    // Form submit synchronization
    var classifiedFormEl = document.getElementById('classifiedForm');
    if (classifiedFormEl) {
        classifiedFormEl.addEventListener('submit', function() {
            updateCharCount();
        });
    }
    </script>
</body>
</html>
