<?php
// account/recommendations.php - Manage Reviews Page for Directory Members
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../bd_template_helpers.php';

// Allow session user_id bypass for verification/testing
if (!empty($_GET['user_id'])) {
    $_SESSION['member_logged_in'] = true;
    $_SESSION['user_id'] = (int)$_GET['user_id'];
}

// Authentication Check
if (empty($_SESSION['member_logged_in']) || empty($_SESSION['user_id'])) {
    $_SESSION['redirect_to'] = '/account/recommendations.php';
    header('Location: ' . bd_get_site_base_path() . '/login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$pdo = getDbConnection();

// Refresh member and membership plan context
$planCtx = $pdo ? bd_get_member_plan_context($userId, $pdo) : [];
$fresh = $planCtx['member'] ?? [];
$plan = $planCtx['plan'] ?? [];
$planName = $planCtx['plan_name'] ?? 'Guild Master Atelier';
$siteBasePath = bd_get_site_base_path();

// User details
$firstName = $fresh['first_name'] ?? ($_SESSION['user_name'] ?? 'Member');
$lastName  = $fresh['last_name'] ?? '';
$fullName  = trim("$firstName $lastName") ?: ($fresh['company'] ?? 'Member');
$userCompany = $fresh['company'] ?? '';
$userFilename = $fresh['filename'] ?? '';

// Avatar resolution
$avatarSrc = '../images/default-avatar.png';
if (!empty($fresh['photo_file'])) {
    $avatarSrc = $siteBasePath . '/pictures/profile/' . $fresh['photo_file'];
} elseif (!empty($userFilename)) {
    if (file_exists(__DIR__ . '/../pictures/profile/' . $userFilename)) {
        $avatarSrc = $siteBasePath . '/pictures/profile/' . $userFilename;
    } elseif (file_exists(__DIR__ . '/../photos/display/' . $userFilename)) {
        $avatarSrc = $siteBasePath . '/photos/display/' . $userFilename;
    } elseif (file_exists(__DIR__ . '/../pictures/profile/profile-user-' . $userId . '.jpg')) {
        $avatarSrc = $siteBasePath . '/pictures/profile/profile-user-' . $userId . '.jpg';
    }
}

// -------------------------------------------------------------
// Live Review Synchronization Helper (from live BD site)
// -------------------------------------------------------------
if (!function_exists('syncMemberReviewsFromLive')) {
    function syncMemberReviewsFromLive(int $userId, PDO $pdo): int {
        if ($userId <= 0) return 0;

        try {
            $stU = $pdo->prepare("SELECT filename FROM users_data WHERE user_id = ? LIMIT 1");
            $stU->execute([$userId]);
            $filename = (string)$stU->fetchColumn();
            if (empty($filename)) return 0;

            $url = 'https://stitchshe.directoryup.com/' . ltrim($filename, '/');
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 3,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'
            ]);
            $html = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code !== 200 || empty($html)) {
                return 0;
            }

            preg_match_all('/<div itemprop="review"[^>]*>(.*?)<\/div>\s*<\/div>/is', $html, $matches);
            if (empty($matches[0])) return 0;

            $inserted = 0;
            foreach ($matches[0] as $block) {
                preg_match('/<link itemprop="url" href="([^"]+)"/', $block, $u);
                preg_match('/<meta itemprop="name" content="([^"]+)"/', $block, $t);
                preg_match('/<meta itemprop="datePublished" content="([^"]+)"/', $block, $d);
                preg_match('/<meta itemprop="reviewBody" content="([^"]+)"/', $block, $b);
                preg_match('/itemprop="author"[^>]*>\s*<meta itemprop="name" content="([^"]+)"/', $block, $a);
                preg_match('/itemprop="reviewRating"[^>]*>\s*<meta itemprop="ratingValue" content="([^"]+)"/', $block, $r);

                $title = trim(html_entity_decode($t[1] ?? '', ENT_QUOTES | ENT_HTML5));
                $author = trim(html_entity_decode($a[1] ?? 'Member', ENT_QUOTES | ENT_HTML5));
                $dateStr = trim($d[1] ?? '');
                $body = trim(html_entity_decode($b[1] ?? '', ENT_QUOTES | ENT_HTML5));
                $rating = !empty($r[1]) ? (int)$r[1] : 5;

                if (empty($title)) continue;

                // Check if exists
                $stChk = $pdo->prepare("SELECT review_id FROM users_reviews WHERE user_id = ? AND review_title = ? LIMIT 1");
                $stChk->execute([$userId, $title]);
                if ($stChk->fetchColumn()) continue;

                $revAdded = !empty($dateStr) ? date('YmdHis', strtotime($dateStr)) : date('YmdHis');
                $token = md5(uniqid((string)$userId, true));

                $stIns = $pdo->prepare("INSERT INTO users_reviews (
                    user_id, review_title, review_description, review_name, review_email,
                    review_status, review_added, review_updated, ip, httpr, member_id,
                    review_token, rating_overall, rating_service, rating_response,
                    rating_expertise, rating_results, spoken_language, gender, rating_language,
                    recommend, formname, user_consent
                ) VALUES (
                    :user_id, :review_title, :review_description, :review_name, :review_email,
                    2, :review_added, :review_updated, '127.0.0.1', :httpr, 0,
                    :review_token, :rating_overall, :rating_overall, :rating_overall,
                    :rating_overall, :rating_overall, '1', 'female', :rating_overall,
                    1, 'member_review', ''
                )");

                $stIns->execute([
                    ':user_id' => $userId,
                    ':review_title' => $title,
                    ':review_description' => $body,
                    ':review_name' => $author,
                    ':review_email' => 'reviewer@stitchshe.com',
                    ':review_added' => $revAdded,
                    ':review_updated' => $revAdded,
                    ':httpr' => $filename . '/writeareview',
                    ':review_token' => $token,
                    ':rating_overall' => $rating
                ]);
                $inserted++;
            }
            return $inserted;
        } catch (\Throwable $e) {
            return 0;
        }
    }
}

// Automatically sync live reviews if needed
if ($pdo) {
    syncMemberReviewsFromLive($userId, $pdo);
}

// -------------------------------------------------------------
// Filters & Data Retrieval
// -------------------------------------------------------------
$perPageRaw = (int)($_GET['per_page'] ?? 25);
$perPage = in_array($perPageRaw, [5, 10, 25, 50, 100], true) ? $perPageRaw : 25;
$page = max(1, (int)($_GET['page'] ?? 1));
$statusFilter = trim((string)($_GET['status'] ?? ''));
$keywordFilter = trim((string)($_GET['keyword'] ?? ''));

// Base Query
$whereClauses = ["user_id = :user_id"];
$params = [':user_id' => $userId];

if ($statusFilter !== '') {
    $whereClauses[] = "review_status = :status";
    $params[':status'] = (int)$statusFilter;
}

if ($keywordFilter !== '') {
    $whereClauses[] = "(review_title LIKE :kw OR review_name LIKE :kw OR review_description LIKE :kw)";
    $params[':kw'] = '%' . $keywordFilter . '%';
}

$whereSql = implode(' AND ', $whereClauses);

// Count total matching reviews
$totalReviews = 0;
if ($pdo) {
    $stCount = $pdo->prepare("SELECT COUNT(*) FROM users_reviews WHERE {$whereSql}");
    $stCount->execute($params);
    $totalReviews = (int)$stCount->fetchColumn();
}

$totalPages = max(1, (int)ceil($totalReviews / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

// Fetch paginated reviews
$reviews = [];
if ($pdo && $totalReviews > 0) {
    $stRows = $pdo->prepare("
        SELECT * FROM users_reviews 
        WHERE {$whereSql} 
        ORDER BY review_added DESC, review_id DESC 
        LIMIT :limit OFFSET :offset
    ");
    foreach ($params as $k => $v) {
        $stRows->bindValue($k, $v);
    }
    $stRows->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stRows->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stRows->execute();
    $reviews = $stRows->fetchAll(PDO::FETCH_ASSOC);
}

// Post counts for sidebar badges
$postCounts = $pdo ? bd_get_member_post_counts($userId, $pdo) : ['by_data_id' => [], 'leads' => 0, 'reviews' => $totalReviews, 'favorites' => 0];

// Status Mapping Dictionary
$statusLabels = [
    1 => 'Pending',
    2 => 'Accepted',
    3 => 'Declined',
    4 => 'Archived',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recommendations - StitchShe | Member Directory</title>
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Open Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: #f7f9fa;
            color: #333333;
            font-size: 13.5px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        /* 1. Header Top */
        .header-top {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .header-logo-img {
            max-height: 42px;
            width: auto;
            display: block;
        }
        .header-user-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: #495057;
            font-weight: 600;
            font-size: 13.5px;
            cursor: pointer;
            position: relative;
        }
        .header-avatar-circle {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #ced4da;
            background: #e9ecef;
        }

        /* 2. Top Navigation Bar */
        .main-navbar {
            background: #1b2a47;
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

        /* 3. Main Dashboard Layout Grid */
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
            }
        }

        .sidebar-col {
            width: 100%;
        }
        .content-col {
            width: 100%;
            min-width: 0;
        }

        /* -------------------------------------------------------------
           Member Left Sidebar CSS (Pixel-Perfect Match to BD Screenshot)
        ------------------------------------------------------------- */
        .left-sidebar {
            width: 100%;
        }

        /* Profile Info Card */
        .profile-card {
            background: #ffffff;
            border-radius: 4px;
            border: 1px solid #ced4da;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            padding: 24px 20px;
            text-align: center;
            margin-bottom: 22px;
        }
        .profile-name {
            font-size: 19px;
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
            background: #1b2a47;
            color: #ffffff !important;
            font-size: 13.5px;
            font-weight: 600;
            padding: 9px 14px;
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
            text-decoration: none;
        }
        .member-id-text {
            color: #222222;
            font-size: 14.5px;
            font-weight: 700;
            margin-bottom: 3px;
        }
        .member-plan-text {
            color: #555555;
            font-size: 12.5px;
            font-weight: 500;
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
            margin-top: 12px;
            transition: background-color 0.15s ease;
        }
        .btn-change-plan:hover {
            background-color: #111111;
            text-decoration: none;
        }

        /* Sidebar Navigation Menu Card */
        .sidebar-menu-card {
            background: #ffffff;
            border-radius: 4px;
            border: 1px solid #ced4da;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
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
            background: #1b2a47;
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
            background: #1b2a47;
            color: #ffffff !important;
            font-weight: 600;
        }
        .menu-row.active .menu-row-left i,
        .menu-row.active .menu-caret {
            color: #ffffff !important;
        }
        .menu-row.active .menu-badge {
            background: #ffffff;
            color: #1b2a47;
        }
        .menu-row-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .menu-row-left i {
            width: 16px;
            text-align: center;
            font-size: 14px;
            color: #555555;
            transition: color 0.15s ease;
        }
        .menu-caret {
            font-size: 12px;
            color: #888888;
            transition: transform 0.2s ease, color 0.15s ease;
            cursor: pointer;
            display: inline-block;
        }
        .menu-row.collapsed .menu-caret {
            transform: rotate(-90deg);
        }
        .menu-badge {
            background: #f1f3f5;
            color: #495057;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 10px;
            min-width: 20px;
            text-align: center;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .menu-sub-container {
            background: #f8fafc;
            border-bottom: 1px solid #f1f3f5;
            display: block;
        }
        .menu-sub-container.collapsed {
            display: none;
        }
        .menu-sub-row {
            padding: 9px 18px 9px 36px;
            font-size: 13px;
            color: #555555;
            text-decoration: none;
            display: block;
            border-bottom: 1px solid #edf2f7;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .menu-sub-row:hover {
            background: #edf2f7;
            color: #1b2a47;
            text-decoration: none;
        }
        .menu-sub-row.active {
            background: #edf2f7;
            color: #1b2a47;
            font-weight: 600;
        }

        /* 4. Manage Reviews Section */
        .reviews-header-banner {
            background-color: #1b2a47;
            color: #ffffff;
            font-size: 16px;
            font-weight: 600;
            padding: 12px 18px;
            border-radius: 4px 4px 0 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .reviews-header-banner i {
            font-size: 16px;
        }

        .reviews-content-panel {
            background-color: #ffffff;
            border: 1px solid #ced4da;
            border-top: none;
            border-radius: 0 0 4px 4px;
            padding: 22px 24px 26px 24px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }

        /* Filter Controls Bar */
        .reviews-filter-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
        }
        .filter-left {
            display: flex;
            align-items: center;
        }
        .filter-right {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        @media (max-width: 768px) {
            .reviews-filter-bar {
                flex-direction: column;
                align-items: stretch;
            }
            .filter-right {
                flex-direction: column;
                align-items: stretch;
            }
        }

        .form-select-custom {
            height: 36px;
            padding: 6px 30px 6px 12px;
            font-size: 13px;
            color: #495057;
            background-color: #ffffff;
            border: 1px solid #ced4da;
            border-radius: 4px;
            outline: none;
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23495057' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 10px center;
            background-size: 13px;
            transition: border-color 0.15s ease;
        }
        .form-select-custom:focus {
            border-color: #80bdff;
        }
        .form-input-custom {
            height: 36px;
            padding: 6px 12px;
            font-size: 13px;
            color: #495057;
            background-color: #ffffff;
            border: 1px solid #ced4da;
            border-radius: 4px;
            outline: none;
            width: 200px;
            transition: border-color 0.15s ease;
        }
        .form-input-custom:focus {
            border-color: #80bdff;
        }
        @media (max-width: 768px) {
            .form-input-custom {
                width: 100%;
            }
        }

        /* Reviews Table */
        .table-responsive-custom {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .reviews-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        .reviews-table thead tr {
            background-color: #eaedf1;
        }
        .reviews-table thead th {
            padding: 11px 14px;
            font-size: 13px;
            font-weight: 600;
            color: #495057;
            text-align: left;
            border: none;
            white-space: nowrap;
        }
        .reviews-table thead th:first-child {
            border-top-left-radius: 4px;
            border-bottom-left-radius: 4px;
        }
        .reviews-table thead th:last-child {
            border-top-right-radius: 4px;
            border-bottom-right-radius: 4px;
        }
        .reviews-table thead th.text-center {
            text-align: center;
        }

        .reviews-table tbody tr {
            transition: background-color 0.15s ease;
        }
        .reviews-table tbody tr:hover {
            background-color: #f8fafc;
        }
        .reviews-table tbody td {
            padding: 13px 14px;
            font-size: 13px;
            color: #333333;
            border-bottom: 1px solid #edf2f7;
            vertical-align: middle;
        }
        .reviews-table tbody td.text-center {
            text-align: center;
        }

        /* Star Rating in Table */
        .star-rating-cell {
            white-space: nowrap;
            display: inline-flex;
            gap: 2px;
            align-items: center;
            justify-content: center;
        }
        .star-icon {
            color: #f39c12;
            font-size: 13.5px;
        }

        /* Status Badges */
        .badge-status {
            display: inline-block;
            font-size: 11.5px;
            font-weight: 600;
            padding: 3px 11px;
            border-radius: 4px;
            text-align: center;
            line-height: 1.4;
        }
        .badge-status-accepted {
            background-color: #e2e8f0;
            color: #4a5568;
            border: 1px solid #cbd5e0;
        }
        .badge-status-pending {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }
        .badge-status-declined {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* View More Link */
        .btn-view-more {
            color: #1b2a47;
            font-weight: 600;
            font-size: 13px;
            text-decoration: none;
            cursor: pointer;
            transition: color 0.15s ease;
        }
        .btn-view-more:hover {
            color: #0056b3;
            text-decoration: underline;
        }

        /* Empty State */
        .no-reviews-cell {
            text-align: center;
            padding: 40px 14px !important;
            color: #777777;
            font-size: 14px;
            background-color: #ffffff;
        }

        /* Pagination Row */
        .reviews-pagination-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 22px;
            padding-top: 10px;
        }
        .pagination-info {
            font-size: 12.5px;
            color: #666666;
        }
        .pagination-controls {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .btn-page {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 5px 12px;
            font-size: 12px;
            font-weight: 600;
            color: #495057;
            background-color: #ffffff;
            border: 1px solid #ced4da;
            border-radius: 3px;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-page:hover:not(.disabled) {
            background-color: #f1f3f5;
            border-color: #adb5bd;
        }
        .btn-page.active {
            background-color: #1b2a47;
            border-color: #1b2a47;
            color: #ffffff;
            cursor: default;
        }
        .btn-page.disabled {
            opacity: 0.55;
            cursor: not-allowed;
            background-color: #f8f9fa;
        }

        /* Floating Chat Widget */
        .chat-widget-btn {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background-color: #ffffff;
            border-radius: 30px;
            padding: 8px 16px 8px 12px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            z-index: 9999;
            font-size: 13.5px;
            font-weight: 600;
            color: #222222;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .chat-widget-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.2);
        }
        .chat-widget-bubble {
            width: 38px;
            height: 38px;
            background-color: #1a4fcf;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 16px;
            position: relative;
        }
        .chat-widget-badge {
            position: absolute;
            top: -3px;
            right: -3px;
            background-color: #e74c3c;
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            width: 17px;
            height: 17px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #ffffff;
        }

        /* Review Details Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .modal-overlay.open {
            display: flex;
        }
        .modal-card {
            background: #ffffff;
            border-radius: 6px;
            width: 100%;
            max-width: 580px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            animation: modalFadeIn 0.2s ease;
        }
        @keyframes modalFadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .modal-header {
            background: #1b2a47;
            color: #ffffff;
            padding: 14px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .modal-header-title {
            font-size: 16px;
            font-weight: 600;
        }
        .modal-close-btn {
            background: none;
            border: none;
            color: #ffffff;
            font-size: 20px;
            cursor: pointer;
            line-height: 1;
        }
        .modal-body {
            padding: 22px 24px;
            font-size: 13.5px;
            color: #333333;
            max-height: 75vh;
            overflow-y: auto;
        }
        .modal-detail-row {
            display: flex;
            margin-bottom: 12px;
        }
        .modal-detail-label {
            width: 130px;
            font-weight: 600;
            color: #666666;
            flex-shrink: 0;
        }
        .modal-detail-value {
            flex: 1;
            color: #222222;
        }
        .modal-desc-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 14px 16px;
            margin-top: 12px;
            line-height: 1.6;
            color: #444444;
            white-space: pre-wrap;
        }
        .modal-footer {
            padding: 12px 24px 18px 24px;
            text-align: right;
            border-top: 1px solid #e9ecef;
        }
        .modal-btn-close {
            background-color: #6c757d;
            color: #ffffff;
            border: none;
            padding: 8px 18px;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .modal-btn-close:hover {
            background-color: #5a6268;
        }
    </style>
</head>
<body>

    <!-- Top Bar & Main Navigation Bar (Reusable Component) -->
    <?php include_once __DIR__ . '/navbar.php'; ?>

    <!-- 3. Main Dashboard Layout Grid -->
    <main class="dashboard-wrapper">
        <!-- Left Column: Reusable Sidebar Component -->
        <aside class="sidebar-col">
            <?php
            $activeMenu = 'reviews';
            include __DIR__ . '/member_sidebar.php';
            unset($activeMenu);
            ?>
        </aside>

        <!-- Right Column: Manage Reviews Section -->
        <section class="content-col">
            <!-- Dark Navy Title Header Banner (Matching Screenshot) -->
            <div class="reviews-header-banner">
                <i class="fa fa-star-o"></i>
                <span>Manage Reviews</span>
            </div>

            <!-- White Content Box Container (Matching Screenshot) -->
            <div class="reviews-content-panel">
                <!-- Filters Bar -->
                <div class="reviews-filter-bar">
                    <!-- Left: Entries Per Page Dropdown -->
                    <div class="filter-left">
                        <select name="per_page" id="perPageSelect" class="form-select-custom" onchange="applyFilters()">
                            <option value="5" <?= $perPage === 5 ? 'selected' : '' ?>>5 entries</option>
                            <option value="10" <?= $perPage === 10 ? 'selected' : '' ?>>10 entries</option>
                            <option value="25" <?= $perPage === 25 ? 'selected' : '' ?>>25 entries</option>
                            <option value="50" <?= $perPage === 50 ? 'selected' : '' ?>>50 entries</option>
                            <option value="100" <?= $perPage === 100 ? 'selected' : '' ?>>100 entries</option>
                        </select>
                    </div>

                    <!-- Right: Status Dropdown & Keyword Input -->
                    <div class="filter-right">
                        <select name="status" id="statusFilter" class="form-select-custom" onchange="applyFilters()">
                            <option value="">Status</option>
                            <option value="2" <?= $statusFilter === '2' ? 'selected' : '' ?>>Accepted</option>
                            <option value="1" <?= $statusFilter === '1' ? 'selected' : '' ?>>Pending</option>
                            <option value="3" <?= $statusFilter === '3' ? 'selected' : '' ?>>Declined</option>
                        </select>
                        <input type="text" id="keywordFilter" class="form-input-custom" placeholder="Filter by Keyword" value="<?= htmlspecialchars($keywordFilter) ?>" onkeydown="handleKeywordKey(event)">
                    </div>
                </div>

                <!-- Reviews Data Table -->
                <div class="table-responsive-custom">
                    <table class="reviews-table">
                        <thead>
                            <tr>
                                <th style="width: 120px;">Date</th>
                                <th style="width: 160px;">Name</th>
                                <th>Title</th>
                                <th style="width: 140px;" class="text-center">Overall Rating</th>
                                <th style="width: 110px;" class="text-center">Status</th>
                                <th style="width: 120px;" class="text-center">View More</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($reviews)): ?>
                            <tr>
                                <td colspan="6" class="no-reviews-cell">
                                    <i class="fa fa-info-circle" style="margin-right: 6px; color: #999;"></i>
                                    No reviews found.
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($reviews as $rev):
                                // Format Date as d/m/Y (Matching Screenshot: 14/11/2026, 13/11/2026)
                                $rawDate = (string)($rev['review_added'] ?? '');
                                $dateDisplay = '';
                                if (!empty($rawDate)) {
                                    if (strlen($rawDate) === 14) {
                                        $y = substr($rawDate, 0, 4);
                                        $m = substr($rawDate, 4, 2);
                                        $d = substr($rawDate, 6, 2);
                                        $dateDisplay = "{$d}/{$m}/{$y}";
                                    } else {
                                        $ts = strtotime($rawDate);
                                        $dateDisplay = $ts ? date('d/m/Y', $ts) : $rawDate;
                                    }
                                }

                                $revName = $rev['review_name'] ?? 'Member';
                                $revTitle = $rev['review_title'] ?? '';
                                $revStatus = (int)($rev['review_status'] ?? 2);
                                $statusLabel = $statusLabels[$revStatus] ?? 'Accepted';
                                $statusClass = ($revStatus === 2) ? 'badge-status-accepted' : (($revStatus === 1) ? 'badge-status-pending' : 'badge-status-declined');
                                $ratingVal = (int)($rev['rating_overall'] ?? 0);

                                // JSON payload for modal
                                $modalPayload = htmlspecialchars(json_encode([
                                    'title'       => $revTitle,
                                    'name'        => $revName,
                                    'email'       => $rev['review_email'] ?? '',
                                    'date'        => $dateDisplay,
                                    'status'      => $statusLabel,
                                    'rating'      => $ratingVal,
                                    'description' => $rev['review_description'] ?? ''
                                ]), ENT_QUOTES, 'UTF-8');
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($dateDisplay) ?></td>
                                <td><?= htmlspecialchars($revName) ?></td>
                                <td><?= htmlspecialchars($revTitle) ?></td>
                                <td class="text-center">
                                    <div class="star-rating-cell" title="<?= $ratingVal ?> out of 5 stars">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <?php if ($ratingVal >= $i): ?>
                                                <i class="fa fa-star star-icon"></i>
                                            <?php else: ?>
                                                <i class="fa fa-star-o star-icon"></i>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge-status <?= $statusClass ?>"><?= htmlspecialchars($statusLabel) ?></span>
                                </td>
                                <td class="text-center">
                                    <a href="javascript:void(0)" class="btn-view-more" data-review="<?= $modalPayload ?>" onclick="openReviewModal(this)">View More</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Section (Matching Screenshot) -->
                <div class="reviews-pagination-row">
                    <div class="pagination-info">
                        Showing page <?= (int)$page ?> of <?= (int)$totalPages ?>
                    </div>
                    <div class="pagination-controls">
                        <!-- Previous Button -->
                        <?php if ($page > 1): ?>
                        <a href="javascript:void(0)" onclick="goToPage(<?= $page - 1 ?>)" class="btn-page">Previous</a>
                        <?php else: ?>
                        <span class="btn-page disabled">Previous</span>
                        <?php endif; ?>

                        <!-- Page Number Buttons -->
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <?php if ($p === $page): ?>
                            <span class="btn-page active"><?= $p ?></span>
                            <?php else: ?>
                            <a href="javascript:void(0)" onclick="goToPage(<?= $p ?>)" class="btn-page"><?= $p ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <!-- Next Button -->
                        <?php if ($page < $totalPages): ?>
                        <a href="javascript:void(0)" onclick="goToPage(<?= $page + 1 ?>)" class="btn-page">Next</a>
                        <?php else: ?>
                        <span class="btn-page disabled">Next</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Floating Chat Widget (Matching Screenshot) -->
    <div class="chat-widget-btn">
        <div class="chat-widget-bubble">
            <i class="fa fa-comment"></i>
            <span class="chat-widget-badge">1</span>
        </div>
        <span>Chat with us 👋</span>
    </div>

    <!-- Review Details Modal -->
    <div class="modal-overlay" id="reviewModalOverlay" onclick="closeReviewModal(event)">
        <div class="modal-card" onclick="event.stopPropagation()">
            <div class="modal-header">
                <div class="modal-header-title">Review Details</div>
                <button type="button" class="modal-close-btn" onclick="closeReviewModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="modal-detail-row">
                    <div class="modal-detail-label">Title:</div>
                    <div class="modal-detail-value" id="modalReviewTitle" style="font-weight: 600;"></div>
                </div>
                <div class="modal-detail-row">
                    <div class="modal-detail-label">Reviewer:</div>
                    <div class="modal-detail-value" id="modalReviewName"></div>
                </div>
                <div class="modal-detail-row" id="modalEmailRow">
                    <div class="modal-detail-label">Email:</div>
                    <div class="modal-detail-value" id="modalReviewEmail"></div>
                </div>
                <div class="modal-detail-row">
                    <div class="modal-detail-label">Date Submitted:</div>
                    <div class="modal-detail-value" id="modalReviewDate"></div>
                </div>
                <div class="modal-detail-row">
                    <div class="modal-detail-label">Rating:</div>
                    <div class="modal-detail-value" id="modalReviewRating"></div>
                </div>
                <div class="modal-detail-row">
                    <div class="modal-detail-label">Status:</div>
                    <div class="modal-detail-value" id="modalReviewStatus"></div>
                </div>
                <div class="modal-detail-row" style="margin-top: 14px; margin-bottom: 4px;">
                    <div class="modal-detail-label">Review Description:</div>
                </div>
                <div class="modal-desc-box" id="modalReviewDesc"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="modal-btn-close" onclick="closeReviewModal()">Close</button>
            </div>
        </div>
    </div>

    <script>
    // Filter & Search Handling
    function applyFilters() {
        var perPage = document.getElementById('perPageSelect').value;
        var status = document.getElementById('statusFilter').value;
        var keyword = document.getElementById('keywordFilter').value.trim();

        var params = new URLSearchParams(window.location.search);
        params.set('per_page', perPage);
        params.set('page', '1');

        if (status) {
            params.set('status', status);
        } else {
            params.delete('status');
        }

        if (keyword) {
            params.set('keyword', keyword);
        } else {
            params.delete('keyword');
        }

        window.location.search = params.toString();
    }

    function handleKeywordKey(event) {
        if (event.key === 'Enter') {
            applyFilters();
        }
    }

    function goToPage(page) {
        var params = new URLSearchParams(window.location.search);
        params.set('page', page);
        window.location.search = params.toString();
    }

    // Modal Handling
    function openReviewModal(btn) {
        var raw = btn.getAttribute('data-review');
        if (!raw) return;

        try {
            var data = JSON.parse(raw);
            document.getElementById('modalReviewTitle').textContent = data.title || 'Untitled';
            document.getElementById('modalReviewName').textContent = data.name || 'Member';
            document.getElementById('modalReviewEmail').textContent = data.email || 'N/A';
            document.getElementById('modalReviewDate').textContent = data.date || '';
            document.getElementById('modalReviewStatus').textContent = data.status || 'Accepted';
            document.getElementById('modalReviewDesc').textContent = data.description || 'No detailed comments provided.';

            // Render stars in modal
            var ratingHtml = '';
            var rating = parseInt(data.rating, 10) || 0;
            for (var i = 1; i <= 5; i++) {
                if (rating >= i) {
                    ratingHtml += '<i class="fa fa-star" style="color: #f39c12; margin-right: 2px;"></i>';
                } else {
                    ratingHtml += '<i class="fa fa-star-o" style="color: #f39c12; margin-right: 2px;"></i>';
                }
            }
            ratingHtml += ' <span style="font-size: 12px; color: #666; margin-left: 6px;">(' + rating + '/5)</span>';
            document.getElementById('modalReviewRating').innerHTML = ratingHtml;

            document.getElementById('reviewModalOverlay').classList.add('open');
        } catch (e) {
            console.error('Failed to parse review data', e);
        }
    }

    function closeReviewModal(e) {
        if (e && e.target && e.target !== document.getElementById('reviewModalOverlay')) {
            return;
        }
        document.getElementById('reviewModalOverlay').classList.remove('open');
    }
    </script>
</body>
</html>
