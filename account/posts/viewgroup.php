<?php
// account/posts/viewgroup.php - Universal Multi-Item Group & Gallery Manager (Pixel-Perfect Match to Brilliant Directories)
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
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

if ($dataId <= 0 && !empty($type) && $pdo) {
    $stmtT = $pdo->prepare("SELECT data_id FROM data_categories WHERE data_filename = ? OR system_name = ? LIMIT 1");
    $stmtT->execute([$type, $type]);
    $dataId = (int)$stmtT->fetchColumn();
}
if ($dataId <= 0) {
    $dataId = 6; // default to Classifieds
}

if ($dataId === 12) {
    require __DIR__ . '/../properties/view.php';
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

// Clean icon if stored as HTML tag
if (strpos($postTypeIcon, '<i') !== false) {
    if (preg_match('/class="([^"]+)"/', $postTypeIcon, $mIcon)) {
        $postTypeIcon = str_replace(['fa ', 'fa-fw'], '', $mIcon[1]);
    } else {
        $postTypeIcon = 'fa-thumb-tack';
    }
}
$postTypeIcon = trim(str_replace('fa ', '', $postTypeIcon));

// Plural & Singular names
$pluralName = $postTypeName;
if (substr($pluralName, -1) !== 's') {
    $pluralName .= 's';
}
$singularName = rtrim($postTypeName);

// Plan context & Quota
$planCtx = $pdo ? bd_get_member_plan_context($userId, $pdo) : [];
$quota = bd_get_member_post_quota($userId, $dataId, $planCtx, $pdo);

$canPost = (bool)$quota['can_post'];
$isUnlimited = (bool)$quota['is_unlimited'];
$totalCredits = (int)$quota['limit'];
$maxPhotos = (int)$quota['max_photos'];

$action = trim((string)($_REQUEST['action'] ?? ''));

// 1. DELETE GROUP ACTION
if ($action === 'delete') {
    $groupId = (int)($_REQUEST['group_id'] ?? 0);
    $res = deletePostWithBdApi($pdo, $userId, $dataId, $groupId);
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_REQUEST['format']) && $_REQUEST['format'] === 'json')) {
        header('Content-Type: application/json');
        echo json_encode($res);
        exit;
    }
    header("Location: viewgroup.php?data_id={$dataId}&deleted=1");
    exit;
}

// 2. TOGGLE STATUS
if ($action === 'toggle_status') {
    header('Content-Type: application/json');
    $groupId = (int)($_REQUEST['group_id'] ?? 0);
    $stmtG = $pdo->prepare("SELECT group_id, group_status FROM users_portfolio_groups WHERE group_id = ? AND user_id = ? AND data_id = ? LIMIT 1");
    $stmtG->execute([$groupId, $userId, $dataId]);
    $curr = $stmtG->fetch(PDO::FETCH_ASSOC);
    if (!$curr) {
        echo json_encode(['status' => 'error', 'message' => 'Group not found']);
        exit;
    }
    $newStatus = ((int)$curr['group_status'] === 1) ? 2 : 1;
    $pdo->prepare("UPDATE users_portfolio_groups SET group_status = ?, revision_timestamp = NOW() WHERE group_id = ?")->execute([$newStatus, $groupId]);

    $statusRow = getRecordSyncStatus('users_portfolio_groups', $groupId, $pdo);
    $bdId = !empty($statusRow['bd_sync_id']) ? (int)$statusRow['bd_sync_id'] : $groupId;
    if ($bdId > 0 && function_exists('callBdApi')) {
        callBdApi('users_portfolio_groups/update', 'PUT', ['group_id' => $bdId, 'group_status' => $newStatus]);
    }
    echo json_encode(['status' => 'success', 'new_status' => $newStatus]);
    exit;
}

// 3. UPLOAD PHOTO TO GALLERY
if ($action === 'upload_photo' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    header('Content-Type: application/json');
    $groupId = (int)($_POST['group_id'] ?? 0);
    if ($groupId <= 0 || empty($_FILES['photo']['name']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['status' => 'error', 'message' => 'No photo uploaded or invalid group ID']);
        exit;
    }

    $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid image format']);
        exit;
    }

    $dir = __DIR__ . '/../../photos/display';
    if (!is_dir($dir)) @mkdir($dir, 0777, true);
    $fn = 'photo-' . $userId . '-' . time() . '-' . mt_rand(100, 999) . '.' . $ext;
    $target = $dir . '/' . $fn;

    if (move_uploaded_file($_FILES['photo']['tmp_name'], $target)) {
        @copy($target, __DIR__ . '/../../pictures/properties/' . $fn);
        @copy($target, __DIR__ . '/../../pictures/portfolio/' . $fn);

        $pdo->prepare("INSERT INTO users_portfolio (user_id, file, orgfile, title, group_id, data_id, data_type, status, photo_date_added, revision_timestamp) VALUES (?, ?, ?, ?, ?, ?, 4, 1, DATE_FORMAT(NOW(), '%Y%m%d%H%i%s'), NOW())")->execute([$userId, $fn, $fn, 'Gallery Photo', $groupId, $dataId]);
        $newPhotoId = (int)$pdo->lastInsertId();

        if (function_exists('uploadToBrilliantDirectoriesViaBdForge')) {
            $forgeRes = uploadToBrilliantDirectoriesViaBdForge('multi_album_gallery_photo', $target, [
                'group_id' => (string)$groupId,
                'user_id'  => (string)$userId
            ]);
            if (!empty($forgeRes['path'])) {
                $bdFn = basename($forgeRes['path']);
                if ($bdFn !== $fn) {
                    @copy($target, $dir . '/' . $bdFn);
                    @copy($target, __DIR__ . '/../../pictures/portfolio/' . $bdFn);
                    @copy($target, __DIR__ . '/../../pictures/properties/' . $bdFn);
                    $pdo->prepare("UPDATE users_portfolio SET file = ?, orgfile = ? WHERE photo_id = ?")->execute([$bdFn, $bdFn, $newPhotoId]);
                    $fn = $bdFn;
                }
            }
        }

        echo json_encode(['status' => 'success', 'photo_id' => $newPhotoId, 'file' => '/photos/display/' . $fn]);
        exit;
    }
    echo json_encode(['status' => 'error', 'message' => 'Failed to move uploaded photo']);
    exit;
}

// 4. DELETE PHOTO FROM GALLERY
if ($action === 'delete_photo') {
    header('Content-Type: application/json');
    $photoId = (int)($_REQUEST['photo_id'] ?? 0);
    $stmtP = $pdo->prepare("SELECT * FROM users_portfolio WHERE photo_id = ? AND user_id = ? LIMIT 1");
    $stmtP->execute([$photoId, $userId]);
    $pRow = $stmtP->fetch(PDO::FETCH_ASSOC);
    if ($pRow) {
        $pdo->prepare("DELETE FROM users_portfolio WHERE photo_id = ?")->execute([$photoId]);
        $baseFn = basename($pRow['file'] ?? '');
        if (!empty($baseFn)) {
            @unlink(__DIR__ . '/../../photos/display/' . $baseFn);
            @unlink(__DIR__ . '/../../pictures/portfolio/' . $baseFn);
            @unlink(__DIR__ . '/../../pictures/properties/' . $baseFn);
        }
        if (function_exists('callBdApi') && !empty($pRow['file'])) {
            @callBdApi('users_portfolio/delete', 'DELETE', ['photo_id' => $photoId]);
        }
        echo json_encode(['status' => 'success']);
        exit;
    }
    echo json_encode(['status' => 'error', 'message' => 'Photo not found']);
    exit;
}

// 5. API SYNC ON LOAD
$forceSync = !empty($_GET['sync']) || !empty($_GET['synced']) || !empty($_GET['saved']) || !empty($_GET['deleted']);
if ($forceSync || empty($_SESSION['last_group_sync_' . $dataId]) || (time() - (int)($_SESSION['last_group_sync_' . $dataId] ?? 0)) > 60) {
    syncPortfolioGroupsWithBdApi($pdo, $userId, $dataId);
    $_SESSION['last_group_sync_' . $dataId] = time();
}

// Filter, Sort, Pagination parameters
$searchQ = trim((string)($_GET['q'] ?? ''));
$statusFilter = isset($_GET['status']) ? (string)$_GET['status'] : '-1';
$sort = trim((string)($_GET['sort'] ?? 'newest'));
$limit = (int)($_GET['limit'] ?? 5);
if (!in_array($limit, [5, 10, 25, 50, 100], true)) {
    $limit = 5;
}
$page = max(1, (int)($_GET['page'] ?? 1));

// Base query for total count
$whereParts = ["user_id = ?", "data_id = ?"];
$whereParams = [$userId, $dataId];

if (!empty($searchQ)) {
    $whereParts[] = "(group_name LIKE ? OR group_desc LIKE ? OR post_tags LIKE ?)";
    $whereParams[] = "%{$searchQ}%";
    $whereParams[] = "%{$searchQ}%";
    $whereParams[] = "%{$searchQ}%";
}

if ($statusFilter === '1') {
    $whereParts[] = "group_status = 1";
} elseif ($statusFilter === '2' || $statusFilter === '0') {
    $whereParts[] = "(group_status = 2 OR group_status = 0)";
}

$whereSql = implode(" AND ", $whereParts);

// Count total matching groups
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM users_portfolio_groups WHERE {$whereSql}");
$countStmt->execute($whereParams);
$totalMatching = (int)$countStmt->fetchColumn();

// Sorting
$orderSql = "group_id DESC";
if ($sort === 'oldest') {
    $orderSql = "group_id ASC";
} elseif ($sort === 'alpha_asc') {
    $orderSql = "group_name ASC";
} elseif ($sort === 'alpha_desc') {
    $orderSql = "group_name DESC";
}

// Pagination calculation
$totalPages = max(1, (int)ceil($totalMatching / $limit));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $limit;

// Fetch page groups
$sql = "SELECT * FROM users_portfolio_groups WHERE {$whereSql} ORDER BY {$orderSql} LIMIT {$limit} OFFSET {$offset}";
$stmtGroups = $pdo->prepare($sql);
$stmtGroups->execute($whereParams);
$groups = $stmtGroups->fetchAll(PDO::FETCH_ASSOC);

// Overall group count for this user & post type
$allStmt = $pdo->prepare("SELECT COUNT(*) FROM users_portfolio_groups WHERE user_id = ? AND data_id = ?");
$allStmt->execute([$userId, $dataId]);
$totalCount = (int)$allStmt->fetchColumn();

// Load photos for all groups
$groupIds = array_column($groups, 'group_id');
$photosByGroup = [];
if (!empty($groupIds)) {
    $inClause = implode(',', array_map('intval', $groupIds));
    $stmtPhotos = $pdo->query("SELECT * FROM users_portfolio WHERE group_id IN ($inClause) AND file != '' ORDER BY group_cover DESC, `order` ASC, photo_id ASC");
    while ($pr = $stmtPhotos->fetch(PDO::FETCH_ASSOC)) {
        $photosByGroup[(int)$pr['group_id']][] = $pr;
    }
}

// Sync quota credits with bd_get_member_post_quota()
$usedCredits = (int)$quota['used'];
$remainingCredits = (int)$quota['remaining'];
$canCreate = (bool)$quota['can_create'];

// Button Text
if ($isUnlimited) {
    $btnNewPostText = "+ New {$singularName} - Unlimited Credits";
} elseif ($remainingCredits > 0) {
    $btnNewPostText = "+ New {$singularName} - You Have Credits +{$remainingCredits}";
} elseif (!empty($quota['requires_payment'])) {
    $btnNewPostText = "+ New {$singularName} - Extra Post Fee: ₹" . number_format((float)($quota['price_extra'] ?? 0), 2);
} else {
    $btnNewPostText = "+ New {$singularName} - Limit Reached";
}

// Site base and URLs
$siteBasePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
$addUrl = "{$siteBasePath}/account/{$postTypeSlug}/newgroup";

// User info for header
$firstName = trim((string)($planCtx['member']['first_name'] ?? ''));
if (empty($firstName)) {
    $firstName = 'Member';
}
$avatarSrc = !empty($planCtx['member']['photo_file'])
    ? $siteBasePath . '/pictures/profile/' . $planCtx['member']['photo_file']
    : 'https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png';

$hideMainMenu = !empty($planCtx['plan']['hide_member_main_menu']);

// Date and Expiration Helpers
if (!function_exists('bd_format_post_date')) {
    function bd_format_post_date($val): string {
        if (empty($val) || $val === '0000-00-00' || $val === '00000000' || $val === '0000-00-00 00:00:00') {
            return 'Never';
        }
        $clean = preg_replace('/[^0-9]/', '', (string)$val);
        if (strlen($clean) >= 8) {
            $y = substr($clean, 0, 4);
            $m = substr($clean, 4, 2);
            $d = substr($clean, 6, 2);
            return "{$d}/{$m}/{$y}";
        }
        $ts = strtotime((string)$val);
        return $ts ? date('d/m/Y', $ts) : (string)$val;
    }
}

// Pagination link generator
$buildPageUrl = function(int $targetPage) use ($dataId, $limit, $sort, $statusFilter, $searchQ): string {
    $params = [
        'data_id' => $dataId,
        'page'    => $targetPage
    ];
    if ($limit !== 5) $params['limit'] = $limit;
    if ($sort !== 'newest') $params['sort'] = $sort;
    if ($statusFilter !== '-1') $params['status'] = $statusFilter;
    if (!empty($searchQ)) $params['q'] = $searchQ;
    return 'viewgroup.php?' . http_build_query($params);
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pluralName) ?> - Member Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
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

        /* Top Heading Row with Tab & Action Button */
        .posts-top-header-row {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            margin-bottom: 0;
            gap: 15px;
            flex-wrap: wrap;
        }
        .posts-tab-header {
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-bottom: 1px solid #ffffff;
            border-radius: 4px 4px 0 0;
            padding: 10px 18px;
            font-size: 14.5px;
            font-weight: 700;
            color: #212529;
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin-bottom: -1px;
            position: relative;
            z-index: 2;
        }
        .posts-tab-header i {
            color: #212529;
            font-size: 14px;
        }
        .posts-count-badge {
            background: #111111;
            color: #ffffff;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 700;
            line-height: 1;
        }
        .btn-new-post {
            background: #192a56;
            color: #ffffff !important;
            font-size: 13px;
            font-weight: 700;
            padding: 9px 18px;
            border-radius: 4px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            border: none;
            cursor: pointer;
            margin-bottom: 8px;
            transition: background 0.15s ease;
        }
        .btn-new-post:hover {
            background: #121e3f;
            color: #ffffff !important;
            text-decoration: none;
        }
        .btn-new-post.disabled, .btn-new-post:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }

        /* Main Posts Card Container */
        .posts-card-container {
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 0 4px 4px 4px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            padding: 24px;
            position: relative;
            z-index: 1;
        }

        /* Empty State Box (Matching Screenshot 1 Pixel-Perfect) */
        .empty-group-box {
            border: 1px solid #eaedf1;
            border-radius: 4px;
            background: #ffffff;
            padding: 55px 30px;
            text-align: center;
            margin: 10px 0;
        }
        .empty-group-title {
            font-size: 24px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 26px;
        }
        .btn-publish-first {
            background-color: #2d4373; /* Navy Blue matching Screenshot 1 */
            color: #ffffff !important;
            font-size: 15px;
            font-weight: 700;
            padding: 13px 32px;
            border-radius: 4px;
            text-decoration: none;
            display: inline-block;
            max-width: 480px;
            width: 100%;
            transition: background-color 0.15s ease;
            border: none;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        }
        .btn-publish-first:hover {
            background-color: #1e3057;
            color: #ffffff !important;
            text-decoration: none;
        }
        .btn-publish-first.disabled, .btn-publish-first:disabled {
            background-color: #9ca3af;
            cursor: not-allowed;
        }

        /* Filters Bar (When items exist) */
        .posts-filter-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
            flex-wrap: wrap;
            gap: 12px;
        }
        .filter-left {
            display: flex;
            align-items: center;
        }
        .filter-right {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .form-control-filter {
            height: 35px;
            padding: 5px 12px;
            font-size: 13px;
            color: #495057;
            background-color: #ffffff;
            border: 1px solid #ced4da;
            border-radius: 4px;
            outline: none;
            cursor: pointer;
            transition: border-color 0.15s ease;
        }
        .form-control-filter:focus {
            border-color: #80bdff;
        }
        .keyword-search-wrap {
            position: relative;
            display: inline-block;
        }
        .form-control-keyword {
            height: 35px;
            padding: 5px 28px 5px 12px;
            font-size: 13px;
            color: #495057;
            background-color: #ffffff;
            border: 1px solid #ced4da;
            border-radius: 4px;
            width: 190px;
            outline: none;
            transition: border-color 0.15s ease;
        }
        .form-control-keyword:focus {
            border-color: #80bdff;
        }
        .clear-search-btn {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            color: #999999;
            text-decoration: none;
            font-size: 16px;
            line-height: 1;
        }
        .clear-search-btn:hover {
            color: #333333;
        }

        /* Post / Group Item Card */
        .post-card-item {
            display: flex;
            gap: 20px;
            padding: 16px 18px;
            background: #ffffff;
            border: 1px solid #eaedf1;
            border-radius: 6px;
            margin-bottom: 16px;
            align-items: flex-start;
            transition: box-shadow 0.15s ease, border-color 0.15s ease;
        }
        .post-card-item:hover {
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            border-color: #cbd5e1;
        }

        /* Thumbnail Image & Banner */
        .post-item-img-wrap {
            width: 220px;
            height: 136px;
            border-radius: 4px;
            overflow: hidden;
            position: relative;
            flex-shrink: 0;
            background: #f1f3f5;
        }
        .post-item-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .post-item-banner {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 25px;
            padding: 0 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            z-index: 2;
        }
        .banner-published {
            background: #27ae60;
        }
        .banner-draft {
            background: #6c757d;
        }
        .banner-views {
            font-size: 10.5px;
            font-weight: 600;
            color: #ffffff;
        }

        /* Middle Content */
        .post-item-content {
            flex: 1;
            min-width: 0;
        }
        .post-item-title {
            font-size: 16.5px;
            font-weight: 700;
            color: #192a56;
            line-height: 1.35;
            margin-bottom: 6px;
            text-decoration: none;
            display: block;
        }
        .post-item-title:hover {
            color: #0e1a38;
            text-decoration: underline;
        }
        .post-item-meta {
            font-size: 12.5px;
            color: #6b7280;
            margin-bottom: 8px;
            display: flex;
            gap: 15px;
            align-items: center;
        }
        .post-item-price {
            font-weight: 700;
            color: #059669;
            font-size: 14px;
        }
        .post-item-description {
            font-size: 13px;
            color: #555555;
            line-height: 1.55;
            word-break: break-word;
        }

        /* Right Actions Column */
        .post-item-actions-col {
            width: 170px;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            justify-content: flex-start;
            gap: 12px;
        }
        .actions-dropdown-wrap {
            position: relative;
            display: inline-block;
        }
        .btn-actions-dropdown {
            background: #e9ecef;
            color: #495057;
            border: 1px solid #ced4da;
            padding: 6px 18px;
            font-size: 12.5px;
            font-weight: 600;
            border-radius: 4px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.15s ease;
        }
        .btn-actions-dropdown:hover {
            background: #dee2e6;
            color: #212529;
        }
        .actions-dropdown-menu {
            position: absolute;
            right: 0;
            top: 100%;
            margin-top: 4px;
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.12);
            min-width: 160px;
            z-index: 100;
            display: none;
            padding: 6px 0;
            text-align: left;
        }
        .actions-dropdown-menu.show {
            display: block;
        }
        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            font-size: 13px;
            color: #333333;
            text-decoration: none;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .dropdown-item:hover {
            background: #f1f3f5;
            color: #192a56;
            text-decoration: none;
        }
        .dropdown-item i {
            width: 16px;
            text-align: center;
            font-size: 13px;
        }
        .dropdown-item.text-danger {
            color: #c0392b;
        }
        .dropdown-item.text-danger:hover {
            background: #fdf2f2;
            color: #991b1b;
        }

        /* Footer & Pagination */
        .posts-table-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 22px;
            padding-top: 16px;
            border-top: 1px solid #f1f3f5;
            flex-wrap: wrap;
            gap: 12px;
        }
        .posts-count-text {
            color: #6c757d;
            font-size: 13px;
        }
        .pagination-container {
            display: flex;
            align-items: center;
            gap: 2px;
        }
        .btn-page {
            background-color: #ffffff;
            color: #6c757d;
            border: 1px solid #ced4da;
            padding: 6px 14px;
            font-size: 13px;
            border-radius: 4px;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-page:hover:not(.disabled) {
            background-color: #e9ecef;
            color: #212529;
            text-decoration: none;
        }
        .btn-page.active {
            background-color: #192a56;
            color: #ffffff !important;
            border-color: #192a56;
            font-weight: 700;
        }
        .btn-page.disabled {
            color: #b0b8c1;
            background-color: #ffffff;
            border-color: #e2e8f0;
            cursor: not-allowed;
        }

        /* Alerts */
        .alert-bar {
            padding: 12px 16px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .alert-success {
            background: #def7ec;
            color: #03543f;
            border: 1px solid #bcf0da;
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

        @media (max-width: 768px) {
            .post-card-item {
                flex-direction: column;
            }
            .post-item-img-wrap {
                width: 100%;
                height: 180px;
            }
            .post-item-actions-col {
                width: 100%;
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
                margin-top: 10px;
            }
        }
    </style>
</head>
<body>

    <!-- Top Bar & Main Navigation Bar (Reusable Component) -->
    <?php include_once __DIR__ . '/../navbar.php'; ?>

    <!-- Main Dashboard Container -->
    <main class="dashboard-wrapper">

        <!-- LEFT SIDEBAR -->
        <?php 
        $activeMenu = ($dataId === 6) ? 'classifieds' : ($postTypeSlug ?? 'group');
        include __DIR__ . '/../member_sidebar.php'; 
        unset($activeMenu);
        ?>

        <!-- RIGHT CONTENT -->
        <section class="content-col">

            <!-- Notices -->
            <?php if (!empty($_GET['deleted'])): ?>
            <div class="alert-bar alert-success">
                <span><i class="fa fa-check-circle"></i> <?= htmlspecialchars($postTypeName) ?> has been successfully deleted from both Localhost and Brilliant Directories.</span>
            </div>
            <?php elseif (!empty($_GET['saved'])): ?>
            <div class="alert-bar alert-success">
                <span><i class="fa fa-check-circle"></i> <?= htmlspecialchars($postTypeName) ?> has been successfully saved and synchronized.</span>
            </div>
            <?php endif; ?>

            <!-- Top Tab and Action Button -->
            <div class="posts-top-header-row">
                <div class="posts-tab-header">
                    <i class="fa <?= htmlspecialchars($postTypeIcon) ?>"></i>
                    <span><?= htmlspecialchars($pluralName) ?></span>
                    <?php if ($totalCount > 0): ?>
                    <span class="posts-count-badge"><?= $totalCount ?></span>
                    <?php endif; ?>
                </div>

                <?php if ($totalCount > 0): ?>
                    <?php if ($canCreate): ?>
                    <a href="<?= htmlspecialchars($addUrl) ?>" class="btn-new-post">
                        <i class="fa fa-plus"></i> <?= htmlspecialchars($btnNewPostText) ?>
                    </a>
                    <?php else: ?>
                    <button class="btn-new-post disabled" disabled title="Plan post limit reached">
                        <i class="fa fa-lock"></i> <?= htmlspecialchars($btnNewPostText) ?>
                    </button>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Main Posts Card Container -->
            <div class="posts-card-container">

                <?php if ($totalCount === 0): ?>
                <!-- Empty State matching Screenshot 1 Pixel-Perfect -->
                <div class="empty-group-box">
                    <h2 class="empty-group-title">Publish Your First <?= htmlspecialchars($singularName) ?></h2>
                    <?php if ($canCreate): ?>
                    <a href="<?= htmlspecialchars($addUrl) ?>" class="btn-publish-first">
                        <i class="fa fa-plus"></i> <?= htmlspecialchars($btnNewPostText) ?>
                    </a>
                    <?php else: ?>
                    <button class="btn-publish-first disabled" disabled title="Plan post limit reached">
                        <i class="fa fa-lock"></i> <?= htmlspecialchars($btnNewPostText) ?>
                    </button>
                    <?php endif; ?>
                </div>
                <?php else: ?>

                <!-- Filters Bar -->
                <form method="GET" action="viewgroup.php" class="posts-filter-bar" id="postsFilterForm">
                    <input type="hidden" name="data_id" value="<?= (int)$dataId ?>">

                    <div class="filter-left">
                        <select name="limit" class="form-control-filter" onchange="this.form.submit()">
                            <option value="5" <?= ($limit === 5) ? 'selected' : '' ?>>5 entries</option>
                            <option value="10" <?= ($limit === 10) ? 'selected' : '' ?>>10 entries</option>
                            <option value="25" <?= ($limit === 25) ? 'selected' : '' ?>>25 entries</option>
                            <option value="50" <?= ($limit === 50) ? 'selected' : '' ?>>50 entries</option>
                        </select>
                    </div>

                    <div class="filter-right">
                        <select name="sort" class="form-control-filter" onchange="this.form.submit()">
                            <option value="newest" <?= ($sort === 'newest') ? 'selected' : '' ?>>Newest</option>
                            <option value="oldest" <?= ($sort === 'oldest') ? 'selected' : '' ?>>Oldest</option>
                            <option value="alpha_asc" <?= ($sort === 'alpha_asc') ? 'selected' : '' ?>>Title (A-Z)</option>
                            <option value="alpha_desc" <?= ($sort === 'alpha_desc') ? 'selected' : '' ?>>Title (Z-A)</option>
                        </select>

                        <select name="status" class="form-control-filter" onchange="this.form.submit()">
                            <option value="-1" <?= ($statusFilter === '-1') ? 'selected' : '' ?>>Status</option>
                            <option value="1" <?= ($statusFilter === '1') ? 'selected' : '' ?>>Published</option>
                            <option value="2" <?= ($statusFilter === '2' || $statusFilter === '0') ? 'selected' : '' ?>>Draft</option>
                        </select>

                        <div class="keyword-search-wrap">
                            <input type="text" name="q" value="<?= htmlspecialchars($searchQ) ?>" placeholder="Filter by Keyword" class="form-control-keyword">
                            <?php if (!empty($searchQ)): ?>
                            <a href="viewgroup.php?data_id=<?= (int)$dataId ?>" class="clear-search-btn" title="Clear search">&times;</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>

                <!-- Group Items List -->
                <?php if (empty($groups)): ?>
                <div class="empty-group-box">
                    <h2 class="empty-group-title">No <?= htmlspecialchars($pluralName) ?> Found</h2>
                    <p style="color: #6b7280; margin-bottom: 20px;">No posts match your current search and filter criteria.</p>
                    <a href="viewgroup.php?data_id=<?= (int)$dataId ?>" class="btn-actions-dropdown" style="display:inline-block; text-decoration:none;">Reset Filters</a>
                </div>
                <?php else: ?>
                    <?php foreach ($groups as $g): ?>
                    <?php
                    $gId = (int)$g['group_id'];
                    $isPub = ((int)($g['group_status'] ?? 0) === 1);
                    $photos = $photosByGroup[$gId] ?? [];

                    // Cover image: prefer designated cover photo (group_cover = 1) or first valid gallery photo, then users_meta
                    $cover = '';
                    $coverPhoto = null;
                    if (!empty($photos)) {
                        foreach ($photos as $cand) {
                            if (!empty($cand['group_cover']) && !empty($cand['file'])) {
                                $coverPhoto = $cand;
                                break;
                            }
                        }
                        if (!$coverPhoto && !empty($photos[0]['file'])) {
                            $coverPhoto = $photos[0];
                        }
                    }
                    if ($coverPhoto) {
                        $pRaw = (string)($coverPhoto['file'] ?? '');
                        $pBase = basename($pRaw);
                        if (!empty($pBase) && file_exists(__DIR__ . '/../../photos/display/' . $pBase)) {
                            $cover = '/photos/display/' . $pBase;
                        } elseif (!empty($pBase) && file_exists(__DIR__ . '/../../pictures/portfolio/' . $pBase)) {
                            $cover = '/pictures/portfolio/' . $pBase;
                        } elseif (strpos($pRaw, 'http') === 0) {
                            $cover = $pRaw;
                        } elseif (!empty($pBase)) {
                            $cover = '/photos/display/' . $pBase;
                        }
                    }
                    if (empty($cover)) {
                        $stmtM = $pdo->prepare("SELECT value FROM users_meta WHERE `database` = 'users_portfolio_groups' AND database_id = ? AND `key` = 'post_image' LIMIT 1");
                        $stmtM->execute([$gId]);
                        $mVal = trim((string)$stmtM->fetchColumn());
                        if (!empty($mVal) && $mVal !== '/photos/display/' && $mVal !== '/pictures/portfolio/') {
                            $cover = $mVal;
                        }
                    }
                    if (empty($cover)) {
                        $cover = 'https://stitchshe.directoryup.com/images/default-thumbnail.jpg';
                    }

                    $fn = (string)($g['group_filename'] ?? '');
                    $publicUrl = !empty($fn) ? "{$siteBasePath}/" . ltrim($fn, '/') : "{$siteBasePath}/{$postTypeSlug}/group-{$gId}";
                    $editUrl = "newgroup.php?data_id={$dataId}&group_id={$gId}";

                    $rawContent = (string)($g['group_desc'] ?? '');
                    $snippet = trim(preg_replace('/\s+/', ' ', strip_tags($rawContent)));
                    if (mb_strlen($snippet) > 195) {
                        $snippet = mb_substr($snippet, 0, 195) . '...';
                    }
                    ?>
                    <div class="post-card-item" id="group-<?= $gId ?>">
                        <!-- Left Thumbnail with Banner -->
                        <div class="post-item-img-wrap">
                            <img src="<?= htmlspecialchars($cover) ?>" alt="<?= htmlspecialchars($g['group_name']) ?>" class="post-item-img" onerror="this.src='https://stitchshe.directoryup.com/images/default-thumbnail.jpg'">
                            <div class="post-item-banner <?= $isPub ? 'banner-published' : 'banner-draft' ?>">
                                <span class="banner-status"><?= $isPub ? 'Published' : 'Draft' ?></span>
                                <span class="banner-views"><i class="fa fa-picture-o"></i> <?= count($photos) ?> Photos</span>
                            </div>
                        </div>

                        <!-- Middle Content -->
                        <div class="post-item-content">
                            <a href="<?= htmlspecialchars($editUrl) ?>" class="post-item-title">
                                <?= htmlspecialchars($g['group_name'] ?: 'Untitled #' . $gId) ?>
                            </a>
                            <div class="post-item-meta">
                                <?php if (!in_array((int)$dataId, [10, 73], true) && !empty($g['property_price'])): ?>
                                <span class="post-item-price">₹<?= number_format((float)$g['property_price'], 2) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($g['group_category'])): ?>
                                <span><i class="fa fa-tag"></i> <?= htmlspecialchars($g['group_category']) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="post-item-description">
                                <?= htmlspecialchars($snippet) ?>
                            </div>
                        </div>

                        <!-- Right Actions Column -->
                        <div class="post-item-actions-col">
                            <div class="actions-dropdown-wrap">
                                <button type="button" class="btn-actions-dropdown" onclick="togglePostActions(<?= $gId ?>, event)">
                                    <span>Actions</span> <i class="fa fa-caret-down"></i>
                                </button>
                                <div class="actions-dropdown-menu" id="actionsMenu<?= $gId ?>">
                                    <a href="<?= htmlspecialchars($publicUrl) ?>" target="_blank" class="dropdown-item"><i class="fa fa-eye"></i> View Post</a>
                                    <a href="<?= htmlspecialchars($editUrl) ?>" class="dropdown-item"><i class="fa fa-pencil"></i> Edit Details</a>
                                    <?php if (in_array($dataId, [6, 10, 11, 73], true)): ?>
                                    <a href="newgroup.php?data_id=<?= (int)$dataId ?>&group_id=<?= $gId ?>&tab=upload" class="dropdown-item"><i class="fa fa-upload"></i> Upload Photos</a>
                                    <?php else: ?>
                                    <a href="javascript:void(0)" onclick="addPhotoToGroup(<?= $gId ?>)" class="dropdown-item"><i class="fa fa-upload"></i> Upload Photos</a>
                                    <?php endif; ?>
                                    <a href="javascript:void(0)" onclick="confirmDelete(<?= $gId ?>, '<?= htmlspecialchars(addslashes($g['group_name'])) ?>')" class="dropdown-item text-danger"><i class="fa fa-trash"></i> Delete Post</a>
                                </div>
                            </div>
                            <?php if (in_array((int)$dataId, [10, 73], true)):
                                $rawCreated = trim((string)($g['group_date'] ?? ''));
                                if ((int)$dataId === 73 && ($rawCreated === '' || $rawCreated === '0000-00-00' || $rawCreated === '0000-00-00 00:00:00')) {
                                    $rawCreated = trim((string)($g['revision_timestamp'] ?? ''));
                                }
                                $createdFormatted = '';
                                if ($rawCreated !== '' && $rawCreated !== '0000-00-00' && $rawCreated !== '0000-00-00 00:00:00') {
                                    if (preg_match('/^\d{14}$/', $rawCreated)) {
                                        $dtC = DateTime::createFromFormat('YmdHis', $rawCreated);
                                        if ($dtC) { $createdFormatted = $dtC->format('d/m/Y'); }
                                    } elseif (preg_match('/^\d{8}$/', $rawCreated)) {
                                        $dtC = DateTime::createFromFormat('Ymd', $rawCreated);
                                        if ($dtC) { $createdFormatted = $dtC->format('d/m/Y'); }
                                    } else {
                                        $tsC = strtotime($rawCreated);
                                        if ($tsC !== false && $tsC > 0) {
                                            $createdFormatted = date('d/m/Y', $tsC);
                                        }
                                    }
                                }
                                if ($createdFormatted !== ''): ?>
                            <div class="post-item-created-date" style="font-size: 12px; color: #64748b; white-space: nowrap;">Created: <?= htmlspecialchars($createdFormatted) ?></div>
                            <?php endif; endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <!-- Pagination Footer -->
                <div class="posts-table-footer">
                    <div class="posts-count-text">
                        Showing page <?= $page ?> of <?= max(1, $totalPages) ?>
                    </div>

                    <div class="pagination-container">
                        <!-- Prev -->
                        <?php if ($page > 1): ?>
                        <a href="<?= $buildPageUrl($page - 1) ?>" class="btn-page">Previous</a>
                        <?php else: ?>
                        <span class="btn-page disabled">Previous</span>
                        <?php endif; ?>

                        <!-- Page numbers -->
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php if ($i === $page): ?>
                            <span class="btn-page active"><?= $i ?></span>
                            <?php else: ?>
                            <a href="<?= $buildPageUrl($i) ?>" class="btn-page"><?= $i ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <!-- Next -->
                        <?php if ($page < $totalPages): ?>
                        <a href="<?= $buildPageUrl($page + 1) ?>" class="btn-page">Next</a>
                        <?php else: ?>
                        <span class="btn-page disabled">Next</span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php endif; ?>

            </div>

        </section>
    </main>

    <!-- Hidden file input for photo upload -->
    <input type="file" id="hiddenPhotoInput" style="display:none;" accept="image/*">

    <!-- Floating Chat Widget Mock -->
    <div class="chat-widget-btn">
        <div class="chat-widget-bubble">
            <i class="fa fa-comment"></i>
            <span class="chat-widget-badge">1</span>
        </div>
        <span>Chat with us 👋</span>
    </div>

    <script>
    let activeUploadGroupId = 0;
    const photoInput = document.getElementById('hiddenPhotoInput');

    function togglePostActions(postId, event) {
        if (event) {
            event.stopPropagation();
        }
        var targetMenu = document.getElementById('actionsMenu' + postId);
        var isOpen = targetMenu ? targetMenu.classList.contains('show') : false;

        document.querySelectorAll('.actions-dropdown-menu').forEach(function(m) {
            m.classList.remove('show');
        });

        if (targetMenu && !isOpen) {
            targetMenu.classList.add('show');
        }
    }

    document.addEventListener('click', function(e) {
        document.querySelectorAll('.actions-dropdown-menu').forEach(function(m) {
            m.classList.remove('show');
        });
    });

    function toggleStatus(groupId) {
        fetch('viewgroup.php?data_id=<?= (int)$dataId ?>&action=toggle_status&group_id=' + groupId)
            .then(r => r.json())
            .then(d => { if (d.status === 'success') location.reload(); else alert(d.message || 'Error'); });
    }

    function confirmDelete(groupId, name) {
        if (confirm('Are you sure you want to delete "' + name + '" and its photo gallery? This will delete the post from both Localhost and Brilliant Directories.')) {
            window.location.href = 'viewgroup.php?data_id=<?= (int)$dataId ?>&action=delete&group_id=' + groupId;
        }
    }

    function addPhotoToGroup(groupId) {
        activeUploadGroupId = groupId;
        photoInput.value = '';
        photoInput.click();
    }

    photoInput.addEventListener('change', function() {
        if (!photoInput.files || !photoInput.files[0] || activeUploadGroupId <= 0) return;
        const fd = new FormData();
        fd.append('action', 'upload_photo');
        fd.append('group_id', activeUploadGroupId);
        fd.append('photo', photoInput.files[0]);

        fetch('viewgroup.php?data_id=<?= (int)$dataId ?>', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(d => {
                if (d.status === 'success') {
                    location.reload();
                } else {
                    alert('Photo upload failed: ' + (d.message || 'Unknown error'));
                }
            })
            .catch(() => alert('Network error uploading photo'));
    });
    </script>
</body>
</html>
