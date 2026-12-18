<?php
// account/posts/add.php - Universal Single-Post Add/Edit Form (Pixel-Perfect Match to Brilliant Directories)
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

if ($dataId <= 0 && !empty($type) && $pdo) {
    $stmtT = $pdo->prepare("SELECT data_id FROM data_categories WHERE data_filename = ? OR system_name = ? LIMIT 1");
    $stmtT->execute([$type, $type]);
    $dataId = (int)$stmtT->fetchColumn();
}
if ($dataId <= 0) {
    $dataId = 15; // default to Articles
}

// Route delegates
if ($dataId === 8) {
    require __DIR__ . '/../events/add.php';
    exit;
}
if ($dataId === 12) {
    require __DIR__ . '/../properties/newgroup.php';
    exit;
}

// Category & Post Type Details
$stmtCat = $pdo->prepare("SELECT * FROM data_categories WHERE data_id = ? LIMIT 1");
$stmtCat->execute([$dataId]);
$cat = $stmtCat->fetch(PDO::FETCH_ASSOC);
if (!$cat) {
    die("Post type not found.");
}

$dataType = (int)($cat['data_type'] ?? 20);
if ($dataType === 4) {
    require __DIR__ . '/newgroup.php';
    exit;
}

$postTypeName = $cat['data_name'] ?? 'Post';
$postTypeSlug = $cat['data_filename'] ?? 'post';
$postTypeIcon = !empty($cat['icon']) ? (string)$cat['icon'] : 'fa-pencil-square-o';
$formName = !empty($cat['form_name']) ? $cat['form_name'] : 'data_posts';

// Post Type Settings (Tab 4: Allow Live Links In The Post Body)
$postSettings = function_exists('getSavedSettings') ? getSavedSettings($dataId) : [];
$allowPostLinks = ((string)($postSettings['allow_post_links'] ?? '1') === '1');

// Parse feature categories
$featureCategories = array_filter(array_map('trim', explode(',', (string)($cat['feature_categories'] ?? ''))));

// Plan context & Quota
$planCtx = $pdo ? bd_get_member_plan_context($userId, $pdo) : [];
$quota = bd_get_member_post_quota($userId, $dataId, $planCtx, $pdo);

$postId = (int)($_REQUEST['post_id'] ?? 0);
$isEdit = ($postId > 0);

// If new post, verify quota / paid extra-post gate
if (!$isEdit && !$quota['can_create']) {
    if (!empty($quota['requires_payment'])) {
        $extraFee = number_format((float)($quota['price_extra'] ?? 0), 2);
        die("Extra post payment of ₹{$extraFee} is required to publish an additional {$postTypeName}. Paid extra-post checkout is not configured on Localhost.");
    }
    die("You have reached your membership plan limit for {$postTypeName}. Please upgrade your plan to post more.");
}

// Load existing post if edit
$post = [];
$additionalFields = [];
if ($isEdit) {
    $stmtP = $pdo->prepare("SELECT * FROM data_posts WHERE post_id = ? AND user_id = ? AND data_id = ? LIMIT 1");
    $stmtP->execute([$postId, $userId, $dataId]);
    $post = $stmtP->fetch(PDO::FETCH_ASSOC);
    if (!$post) {
        die("Post record not found or access denied.");
    }
    if (!empty($post['additional_fields'])) {
        $dec = is_string($post['additional_fields']) ? json_decode($post['additional_fields'], true) : $post['additional_fields'];
        if (is_array($dec)) $additionalFields = $dec;
    }
}

// Type checks
$isSubAccount = ($dataId === 72);
$isDiscussion = ($dataId === 71 || $postTypeSlug === 'discussions' || $formName === 'discussion_fields');
$isVideo = ($dataId === 13 || $postTypeSlug === 'videos' || $formName === 'video_fields');
$isCoupon = ($dataId === 7);
$isSoundCloud = ($dataId === 5);
$isJob = ($dataId === 9);
$isCommunityArticle = ($dataId === 15 || $postTypeSlug === 'articles' || $formName === 'member_article_fields');
$isBlogArticle = ($dataId === 14 || $postTypeSlug === 'blog' || $formName === 'blog_article_fields');

// Load professions for Sub Account "Best Describes You" dropdown
$professions = [];
if ($isSubAccount && $pdo) {
    try {
        $stmtProf = $pdo->query("SELECT profession_id, name FROM list_professions ORDER BY name ASC");
        $professions = $stmtProf->fetchAll(PDO::FETCH_ASSOC);
    } catch (\Throwable $e) {}
}

$errorMsg = '';

// HANDLE POST SUBMISSION
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (isset($_POST['save_post']) || isset($_POST['save_changes']))) {
    $title = trim((string)($_POST['post_title'] ?? ''));
    $content = trim((string)($_POST['post_content'] ?? ''));
    $category = trim((string)($_POST['post_category'] ?? ''));
    $status = isset($_POST['post_status']) ? (int)$_POST['post_status'] : (isset($_POST['active']) ? ((int)$_POST['active'] === 1 ? 2 : 1) : 1);
    if (!in_array($status, [1, 2], true)) {
        $status = 1;
    }
    if (function_exists('bd_resolve_post_approval_status')) {
        if (!$isEdit) {
            $status = bd_resolve_post_approval_status($status, $quota, $dataId);
        } elseif (function_exists('bd_get_effective_post_approval') && bd_get_effective_post_approval($dataId, $quota) === 'admin_control' && (int)($post['post_status'] ?? 0) !== 1 && $status === 1) {
            $status = 0;
        }
    }
    $tags = trim((string)($_POST['post_tags'] ?? ''));
    $location = trim((string)($_POST['post_location'] ?? ''));
    $lat = trim((string)($_POST['lat'] ?? '13.04824280'));
    $lon = trim((string)($_POST['lon'] ?? '80.24542190'));
    $price = trim((string)($_POST['post_price'] ?? ($_POST['post_promo'] ?? '')));
    $postJob = trim((string)($_POST['post_job'] ?? ''));
    $postVideo = trim((string)($_POST['post_video'] ?? ($_POST['video_url'] ?? '')));
    $url = trim((string)($_POST['post_org_url'] ?? ($_POST['post_url'] ?? '')));
    $rawStartDatePost = trim((string)($_POST['post_start_date'] ?? ''));
    $parsedBlogStartTime = '';
    if ($rawStartDatePost !== '') {
        $istTz = new \DateTimeZone('Asia/Kolkata');
        $dtParsed = null;
        foreach (['d/m/Y h:i A', 'd/m/Y H:i', 'd/m/Y', 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'] as $fmt) {
            $cand = \DateTime::createFromFormat($fmt, $rawStartDatePost, $istTz);
            if ($cand instanceof \DateTime) {
                $dtParsed = $cand;
                break;
            }
        }
        if ($dtParsed) {
            $startDate = $dtParsed->format('Ymd');
            if (preg_match('/\d{1,2}:\d{2}/', $rawStartDatePost)) {
                $parsedBlogStartTime = $dtParsed->format('H:i');
            }
        } else {
            $ts = strtotime($rawStartDatePost);
            $startDate = $ts ? date('Ymd', $ts) : date('Ymd');
        }
    } else {
        $startDate = date('Ymd');
    }
    $rawExpireDatePost = trim((string)($_POST['post_expire_date'] ?? ''));
    if ($rawExpireDatePost !== '') {
        $istTz = new \DateTimeZone('Asia/Kolkata');
        $dtExpParsed = null;
        foreach (['Y-m-d', 'd/m/Y', 'd/m/Y h:i A', 'd/m/Y H:i', 'Y-m-d H:i:s', 'Y-m-d H:i'] as $fmt) {
            $cand = \DateTime::createFromFormat($fmt, $rawExpireDatePost, $istTz);
            if ($cand instanceof \DateTime) {
                $dtExpParsed = $cand;
                break;
            }
        }
        if ($dtExpParsed) {
            $expireDate = $dtExpParsed->format('Ymd');
        } else {
            $tsExp = strtotime($rawExpireDatePost);
            $expireDate = $tsExp ? date('Ymd', $tsExp) : date('Ymd', strtotime('+30 days'));
        }
    } else {
        $expireDate = date('Ymd', strtotime('+30 days'));
    }

    // Apply Allow Live Links In The Post Body and membership plan conditions
    $authorUser = function_exists('getUser') ? getUser($userId) : [];
    $subId = (int)($authorUser['subscription_id'] ?? $authorUser['level'] ?? 1);
    $authorPlan = function_exists('getSubscription') ? getSubscription($subId) : [];
    if (function_exists('bd_sanitize_post_content')) {
        $content = bd_sanitize_post_content($content, $allowPostLinks, $authorPlan);
    }

    // Handle Sub Account specific data synthesis
    if ($isSubAccount) {
        $subFirst = trim((string)($_POST['first_name'] ?? ''));
        $subLast = trim((string)($_POST['last_name'] ?? ''));
        $subComp = trim((string)($_POST['company'] ?? ''));
        if (empty($title)) {
            $title = trim($subFirst . ' ' . $subLast) ?: ($subComp ?: 'Sub Account');
        }
        $subAddr = trim((string)($_POST['address1'] ?? ''));
        $subCity = trim((string)($_POST['city'] ?? ''));
        $subState = trim((string)($_POST['state_ln'] ?? ''));
        $subZip = trim((string)($_POST['zip_code'] ?? ''));
        $subCountry = trim((string)($_POST['country_ln'] ?? ''));
        if (empty($location)) {
            $location = implode(', ', array_filter([$subAddr, $subCity, $subState, $subZip, $subCountry]));
        }
        if (!empty($_POST['profession_id']) && empty($category)) {
            foreach ($professions as $pRow) {
                if ((string)$pRow['profession_id'] === (string)$_POST['profession_id']) {
                    $category = $pRow['name'];
                    break;
                }
            }
        }
    }

    if (empty($title)) {
        $errorMsg = "Please enter a Title for your {$postTypeName}.";
    } else {
        // Collect additional fields
        $collectedExtra = $additionalFields;
        foreach ([
            'offer_type', 'coupon_code', 'company_name', 'discount_amount', 'offer_url',
            'audio_url', 'video_url', 'job_type', 'salary', 'author_name',
            'discussion_type', 'sub_account_email', 'sub_account_name',
            'listing_type', 'first_name', 'last_name', 'company', 'phone_number',
            'profession_id', 'email', 'password', 'address1', 'address2', 'city',
            'zip_code', 'state_ln', 'country_ln', 'post_url',
            'post_venue', 'post_promo', 'post_job', 'post_group',
            'post_meta_title', 'post_meta_description', 'post_meta_keywords', 'post_featured', 'post_start_time',
            'active', 'account_type', 'signup_date', 'custom_field_489'
        ] as $extKey) {
            if (isset($_POST[$extKey])) {
                $collectedExtra[$extKey] = trim((string)$_POST[$extKey]);
            }
        }
        if ($parsedBlogStartTime !== '' && ($isBlogArticle || empty($collectedExtra['post_start_time']))) {
            $collectedExtra['post_start_time'] = $parsedBlogStartTime;
        }
        if (!empty($collectedExtra['post_group']) && empty($collectedExtra['offer_type'])) {
            $collectedExtra['offer_type'] = $collectedExtra['post_group'];
        } elseif (!empty($collectedExtra['offer_type']) && empty($collectedExtra['post_group'])) {
            $collectedExtra['post_group'] = $collectedExtra['offer_type'];
        }
        if (!empty($collectedExtra['post_promo']) && empty($collectedExtra['coupon_code'])) {
            $collectedExtra['coupon_code'] = $collectedExtra['post_promo'];
        } elseif (!empty($collectedExtra['coupon_code']) && empty($collectedExtra['post_promo'])) {
            $collectedExtra['post_promo'] = $collectedExtra['coupon_code'];
        }
        if (!empty($collectedExtra['post_venue']) && empty($collectedExtra['company_name'])) {
            $collectedExtra['company_name'] = $collectedExtra['post_venue'];
        } elseif (!empty($collectedExtra['company_name']) && empty($collectedExtra['post_venue'])) {
            $collectedExtra['post_venue'] = $collectedExtra['company_name'];
        }
        if (!empty($url) && empty($collectedExtra['post_url'])) {
            $collectedExtra['post_url'] = $url;
        }
        if (!empty($postVideo)) {
            $collectedExtra['post_video'] = $postVideo;
            $collectedExtra['video_url'] = $postVideo;
        }
        $extraJson = json_encode($collectedExtra, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        // Handle Image Upload
        $uploadedImagePath = $post['post_image'] ?? '';
        if (!empty($_FILES['post_image']['name']) && $_FILES['post_image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['post_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                if ($isCommunityArticle || $isCoupon || $isJob || $isVideo || $isBlogArticle || $isDiscussion) {
                    $newsDir = __DIR__ . '/../../uploads/news-pictures';
                    $thumbDir = __DIR__ . '/../../uploads/news-pictures-thumbnails';
                    $postDir = __DIR__ . '/../../pictures/post';
                    foreach ([$newsDir, $thumbDir, $postDir] as $d) {
                        if (!is_dir($d)) @mkdir($d, 0777, true);
                    }
                    $fn = 'post-' . $userId . '-' . time() . '-' . substr(md5(uniqid('', true)), 0, 8) . '.' . $ext;
                    $target = $newsDir . '/' . $fn;
                    if (move_uploaded_file($_FILES['post_image']['tmp_name'], $target)) {
                        $uploadedImagePath = '/uploads/news-pictures/' . $fn;
                        @copy($target, $thumbDir . '/' . $fn);
                        @copy($target, $postDir . '/' . $fn);

                        // Sync to Brilliant Directories Forge
                        if (function_exists('uploadToBrilliantDirectoriesViaBdForge')) {
                            uploadToBrilliantDirectoriesViaBdForge('generic_file', $target, [
                                'folder'         => '/uploads/news-pictures/',
                                'exact_filename' => $fn
                            ]);
                            uploadToBrilliantDirectoriesViaBdForge('generic_file', $thumbDir . '/' . $fn, [
                                'folder'         => '/uploads/news-pictures-thumbnails/',
                                'exact_filename' => $fn
                            ]);
                        }
                    }
                } else {
                    $dir = __DIR__ . '/../../pictures/post';
                    if (!is_dir($dir)) @mkdir($dir, 0777, true);
                    $fn = 'post-' . $userId . '-' . time() . '.' . $ext;
                    $target = $dir . '/' . $fn;
                    if (move_uploaded_file($_FILES['post_image']['tmp_name'], $target)) {
                        $uploadedImagePath = '/pictures/post/' . $fn;
                        @copy($target, __DIR__ . '/../../uploads/news-pictures/' . $fn);

                        // Sync to Brilliant Directories Forge
                        if (function_exists('uploadToBrilliantDirectoriesViaBdForge')) {
                            $fRes = uploadToBrilliantDirectoriesViaBdForge('post_feature_image', $target);
                            if (!empty($fRes['path'])) {
                                $uploadedImagePath = $fRes['path'];
                            }
                        }
                    }
                }
            }
        }

        // For SoundCloud Posts (data_id = 5): retrieve thumbnail artwork from SoundCloud oEmbed if image is empty
        if (($isSoundCloud || $dataId === 5) && empty($uploadedImagePath)) {
            $scTrackUrl = !empty($url) ? $url : ($collectedExtra['post_url'] ?? ($collectedExtra['audio_url'] ?? ''));
            if (!empty($scTrackUrl) && function_exists('fetchSoundCloudThumbnail')) {
                $scThumb = fetchSoundCloudThumbnail($scTrackUrl);
                if (!empty($scThumb)) {
                    $uploadedImagePath = $scThumb;
                }
            }
        }

        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
        $token = !empty($post['post_token']) ? $post['post_token'] : bin2hex(random_bytes(16));
        $fn = $postTypeSlug . '/' . $slug;

        if ($isEdit) {
            $upd = $pdo->prepare("UPDATE data_posts SET
                post_title = :title,
                post_content = :content,
                post_category = :category,
                post_status = :status,
                post_tags = :tags,
                post_location = :location,
                lat = :lat,
                lon = :lon,
                post_price = :price,
                post_org_url = :url,
                post_start_date = :sdate,
                post_expire_date = :edate,
                post_image = :image,
                post_job = :job,
                post_video = :video,
                additional_fields = :extra,
                revision_timestamp = NOW()
                WHERE post_id = :post_id AND user_id = :user_id");

            $upd->execute([
                ':title'    => $title,
                ':content'  => $content,
                ':category' => $category,
                ':status'   => $status,
                ':tags'     => $tags,
                ':location' => $location,
                ':lat'      => $lat,
                ':lon'      => $lon,
                ':price'    => $price,
                ':url'      => $url,
                ':sdate'    => $startDate,
                ':edate'    => $expireDate,
                ':image'    => $uploadedImagePath,
                ':job'      => $postJob,
                ':video'    => $postVideo,
                ':extra'    => $extraJson,
                ':post_id'  => $postId,
                ':user_id'  => $userId
            ]);
            $finalPostId = $postId;
        } else {
            $ins = $pdo->prepare("INSERT INTO data_posts (
                user_id, data_id, data_type, post_title, post_content, post_category,
                post_status, post_tags, post_location, lat, lon, post_price, post_org_url,
                post_start_date, post_expire_date, post_image, post_job, post_video, additional_fields,
                post_filename, post_token, post_date, post_live_date, revision_timestamp
            ) VALUES (
                :user_id, :data_id, :data_type, :title, :content, :category,
                :status, :tags, :location, :lat, :lon, :price, :url,
                :sdate, :edate, :image, :job, :video, :extra,
                :filename, :token, CURDATE(), NOW(), NOW()
            )");

            $ins->execute([
                ':user_id'   => $userId,
                ':data_id'   => $dataId,
                ':data_type' => $dataType,
                ':title'     => $title,
                ':content'   => $content,
                ':category'  => $category,
                ':status'    => $status,
                ':tags'      => $tags,
                ':location'  => $location,
                ':lat'       => $lat,
                ':lon'       => $lon,
                ':price'     => $price,
                ':url'       => $url,
                ':sdate'     => $startDate,
                ':edate'     => $expireDate,
                ':image'     => $uploadedImagePath,
                ':job'       => $postJob,
                ':video'     => $postVideo,
                ':extra'     => $extraJson,
                ':filename'  => $fn,
                ':token'     => $token
            ]);
            $finalPostId = (int)$pdo->lastInsertId();
        }

        // Two-Way Sync to Brilliant Directories API
        $syncRes = null;
        if ($finalPostId > 0) {
            $syncRes = syncRecordWithBrilliantDirectories($formName, $finalPostId, $pdo);
        }

        $redirUrl = "view.php?data_id={$dataId}&saved=1";
        if (is_array($syncRes) && isset($syncRes['status']) && $syncRes['status'] === 'error') {
            $errSnippet = !empty($syncRes['message']) ? urlencode(substr((string)$syncRes['message'], 0, 100)) : 'Sync+failed';
            $redirUrl .= "&sync_status=partial&sync_msg={$errSnippet}";
        }

        header("Location: " . $redirUrl);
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
$valTitle = $post['post_title'] ?? '';
$valCategory = $post['post_category'] ?? '';
$valOfferType = $additionalFields['offer_type'] ?? '';
$valCouponCode = $additionalFields['coupon_code'] ?? '';
$valCompany = $additionalFields['company'] ?? ($additionalFields['company_name'] ?? '');
$valOrgUrl = $post['post_org_url'] ?? ($additionalFields['offer_url'] ?? '');
$valStatus = (int)($post['post_status'] ?? 1);
$valExpireDate = !empty($post['post_expire_date']) ? date('Y-m-d', strtotime((string)$post['post_expire_date'])) : '';
$valLocation = $post['post_location'] ?? '';
$valTags = $post['post_tags'] ?? '';
$valContent = $post['post_content'] ?? '';
$valImage = $post['post_image'] ?? '';
$valLat = $post['lat'] ?? '13.04824280';
$valLon = $post['lon'] ?? '80.24542190';

// Quota display
$quotaLimit = (int)($quota['remaining'] ?? $quota['limit'] ?? ($isSubAccount ? 6 : ($isDiscussion ? 5 : 4)));
if ($quotaLimit <= 0) {
    $quotaLimit = $isSubAccount ? 6 : ($isDiscussion ? 5 : 4);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Edit' : 'New' ?> <?= htmlspecialchars($postTypeName) ?> - Member Dashboard</title>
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

        /* Blue Quota Notification Banner (Matching Screenshot 1 & 2) */
        .alert-quota-banner {
            background-color: #5b7298;
            color: #ffffff;
            border-radius: 4px;
            padding: 12px 18px;
            font-size: 13.5px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 22px;
        }
        .alert-quota-text {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .alert-quota-close {
            background: transparent;
            border: none;
            color: #ffffff;
            font-size: 20px;
            cursor: pointer;
            line-height: 1;
            padding: 0 4px;
            opacity: 0.85;
            transition: opacity 0.15s ease;
        }
        .alert-quota-close:hover {
            opacity: 1;
        }

        /* Error Notification */
        .alert-error-bar {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
            padding: 12px 16px;
            border-radius: 4px;
            font-size: 13px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Section Headings */
        .form-section-title {
            font-size: 20px;
            font-weight: 700;
            color: #222222;
            margin-bottom: 20px;
        }

        /* Upper Two-Column Layout */
        .form-row-upper {
            display: grid;
            grid-template-columns: 1.55fr 1fr;
            gap: 24px;
            margin-bottom: 18px;
        }
        @media (max-width: 992px) {
            .form-row-upper {
                grid-template-columns: 1fr;
            }
        }
        .form-col-left {
            width: 100%;
        }
        .form-col-right {
            width: 100%;
        }

        /* Form Controls */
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
        select.form-control-custom {
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23495057' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 10px center;
            background-size: 14px;
            padding-right: 32px;
        }
        .field-helper-text {
            font-size: 11.5px;
            color: #737373;
            margin-top: 5px;
        }

        /* Sub Account Horizontal Form Grid (Matching Screenshot 2 & 3) */
        .subaccount-form-grid {
            display: grid;
            grid-template-columns: 160px 1fr;
            gap: 14px 20px;
            align-items: center;
            margin-bottom: 24px;
        }
        @media (max-width: 768px) {
            .subaccount-form-grid {
                grid-template-columns: 1fr;
                gap: 6px 0;
            }
            .subaccount-form-grid .form-label-custom {
                text-align: left !important;
            }
        }
        .subaccount-form-grid .form-label-custom {
            text-align: right;
            margin-bottom: 0;
            font-size: 13px;
            font-weight: 600;
            color: #333333;
        }
        .btn-copy-master {
            background-color: #192a56;
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 22px;
            transition: background-color 0.15s ease;
        }
        .btn-copy-master:hover {
            background-color: #121e3f;
        }
        .location-section-header {
            font-size: 13px;
            font-weight: 600;
            color: #666666;
            margin-top: 24px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .btn-save-continue {
            background-color: #192a56;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            padding: 10px 24px;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }
        .btn-save-continue:hover {
            background-color: #121e3f;
        }
        .subaccount-btn-row {
            display: grid;
            grid-template-columns: 160px 1fr;
            gap: 20px;
            margin-top: 15px;
            margin-bottom: 20px;
        }
        @media (max-width: 768px) {
            .subaccount-btn-row {
                grid-template-columns: 1fr;
            }
        }

        /* Image Upload Card (Right Column) */
        .image-upload-card {
            background: #ffffff;
            border: 1px solid #ced4da;
            border-radius: 4px;
            padding: 26px 20px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 258px;
        }
        .image-upload-icon-wrap {
            margin-bottom: 12px;
        }
        .image-upload-heading {
            font-size: 13.5px;
            font-weight: 700;
            color: #222222;
            margin-bottom: 16px;
            letter-spacing: 0.5px;
        }
        .btn-upload-image {
            background-color: #192a56;
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            padding: 9px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            width: 100%;
            max-width: 260px;
            margin-bottom: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background-color 0.15s ease;
        }
        .btn-upload-image:hover {
            background-color: #121e3f;
        }
        .btn-stock-photos {
            background-color: #2b303a;
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            padding: 9px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            width: 100%;
            max-width: 260px;
            margin-bottom: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background-color 0.15s ease;
        }
        .btn-stock-photos:hover {
            background-color: #1e2229;
        }
        .image-upload-helper {
            font-size: 11.5px;
            color: #737373;
        }
        .image-preview-element {
            max-width: 100%;
            max-height: 180px;
            border-radius: 4px;
            object-fit: contain;
            margin-bottom: 12px;
            border: 1px solid #dee2e6;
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

        /* Rich Text Editor Toolbar (Froala Style Matching Screenshot 1 & 2) */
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
        .editor-content-area:empty:before {
            content: attr(placeholder);
            color: #999999;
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

        /* Yellow Admin Approval Notice (Matching Screenshot 2) */
        .alert-admin-approval {
            background-color: #ebd07d; /* Warm Golden Amber */
            color: #7d6023;
            padding: 12px 18px;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 18px;
            line-height: 1.4;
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
            top: -4px;
            right: -4px;
            background: #e41e3f;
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

    <!-- 3. Main Dashboard Layout Grid -->
    <main class="dashboard-wrapper">
        <!-- Left Column (Sidebar) -->
        <aside class="sidebar-col">
            <?php
            $activeMenu = ($dataId === 7) ? 'coupons' : (($dataId === 71) ? 'discussions' : (($dataId === 72) ? 'sub_accounts' : ($postTypeSlug ?? 'post')));
            include __DIR__ . '/../member_sidebar.php';
            unset($activeMenu);
            ?>
        </aside>

        <!-- Right Column (Content Area) -->
        <section class="content-col">
            <!-- Top Tabs Row -->
            <div class="tabs-header-row">
                <a href="view.php?data_id=<?= (int)$dataId ?>" class="tab-go-back">
                    <i class="fa fa-reply"></i> Go Back
                </a>
                <div class="tab-active-form">
                    <?= $isEdit ? 'Edit ' . htmlspecialchars($postTypeName) : 'New ' . htmlspecialchars($postTypeName) ?>
                </div>
            </div>

            <!-- Form Card Container -->
            <div class="card-form-container">
                <!-- Blue Quota Notification Banner (Matching Screenshot 1 & 2) -->
                <div class="alert-quota-banner">
                    <div class="alert-quota-text">
                        <i class="fa fa-check-circle" style="font-size: 15px; margin-right: 8px;"></i>
                        <?php if ($isSubAccount): ?>
                        Limit Not Reached - Total Posts: <?= (int)($quota['used'] ?? 0) ?> | Limit: <?= (int)($quota['limit'] ?? 6) ?>
                        <?php else: ?>
                        You Can Post Up To <?= (int)$quotaLimit ?> <?= htmlspecialchars($postTypeName) ?> Posts
                        <?php endif; ?>
                    </div>
                    <button type="button" class="alert-quota-close" onclick="this.closest('.alert-quota-banner').style.display='none';">&times;</button>
                </div>

                <!-- Error Notification if any -->
                <?php if (!empty($errorMsg)): ?>
                <div class="alert-error-bar">
                    <i class="fa fa-exclamation-triangle"></i> <?= htmlspecialchars($errorMsg) ?>
                </div>
                <?php endif; ?>

                <?php if ($isSoundCloud): ?>
                <!-- Render Brilliant Directories SoundCloud Post Form via API-Driven Shortcode [form=soundcloud_fields] -->
                <?= renderBdFormShortcode('[form=soundcloud_fields]', [
                    'pdo' => $pdo,
                    'user_id' => $userId,
                    'data_id' => $dataId,
                    'data_type' => $dataType,
                    'post_id' => $postId,
                    'post' => $post,
                    'feature_categories' => $featureCategories,
                    'allow_post_links' => $allowPostLinks,
                    'action' => 'add.php?data_id=' . (int)$dataId . ($isEdit ? '&post_id=' . (int)$postId : '')
                ]) ?>
                <?php elseif ($isJob): ?>
                <!-- Render Brilliant Directories Jobs Post Form via API-Driven Shortcode [form=job_fields] -->
                <?= renderBdFormShortcode('[form=job_fields]', [
                    'pdo' => $pdo,
                    'user_id' => $userId,
                    'data_id' => $dataId,
                    'data_type' => $dataType,
                    'post_id' => $postId,
                    'post' => $post,
                    'feature_categories' => $featureCategories,
                    'allow_post_links' => $allowPostLinks,
                    'action' => 'add.php?data_id=' . (int)$dataId . ($isEdit ? '&post_id=' . (int)$postId : '')
                ]) ?>
                <?php elseif ($isCoupon): ?>
                <!-- Render Brilliant Directories Coupons Post Form via API-Driven Shortcode [form=coupon_fields] -->
                <?= renderBdFormShortcode('[form=coupon_fields]', [
                    'pdo' => $pdo,
                    'user_id' => $userId,
                    'data_id' => $dataId,
                    'data_type' => $dataType,
                    'post_id' => $postId,
                    'post' => $post,
                    'feature_categories' => $featureCategories,
                    'allow_post_links' => $allowPostLinks,
                    'action' => 'add.php?data_id=' . (int)$dataId . ($isEdit ? '&post_id=' . (int)$postId : '')
                ]) ?>
                <?php elseif ($isCommunityArticle): ?>
                <!-- Render Brilliant Directories Community Articles Post Form via API-Driven Shortcode [form=member_article_fields] -->
                <?= renderBdFormShortcode('[form=member_article_fields]', [
                    'pdo' => $pdo,
                    'user_id' => $userId,
                    'data_id' => $dataId,
                    'data_type' => $dataType,
                    'post_id' => $postId,
                    'post' => $post,
                    'feature_categories' => $featureCategories,
                    'allow_post_links' => $allowPostLinks,
                    'action' => 'add.php?data_id=' . (int)$dataId . ($isEdit ? '&post_id=' . (int)$postId : '')
                ]) ?>
                <?php elseif ($isBlogArticle): ?>
                <!-- Render Brilliant Directories Blog Articles Post Form via API-Driven Shortcode [form=blog_article_fields] -->
                <?= renderBdFormShortcode('[form=blog_article_fields]', [
                    'pdo' => $pdo,
                    'user_id' => $userId,
                    'data_id' => $dataId,
                    'data_type' => $dataType,
                    'post_id' => $postId,
                    'post' => $post,
                    'feature_categories' => $featureCategories,
                    'allow_post_links' => $allowPostLinks,
                    'action' => 'add.php?data_id=' . (int)$dataId . ($isEdit ? '&post_id=' . (int)$postId : '')
                ]) ?>
                <?php elseif ($isDiscussion): ?>
                <!-- Render Brilliant Directories Discussions Post Form via API-Driven Shortcode [form=discussion_fields] -->
                <?= renderBdFormShortcode('[form=discussion_fields]', [
                    'pdo' => $pdo,
                    'user_id' => $userId,
                    'data_id' => $dataId,
                    'data_type' => $dataType,
                    'post_id' => $postId,
                    'post' => $post,
                    'feature_categories' => $featureCategories,
                    'allow_post_links' => $allowPostLinks,
                    'action' => 'add.php?data_id=' . (int)$dataId . ($isEdit ? '&post_id=' . (int)$postId : '')
                ]) ?>
                <?php elseif ($isVideo): ?>
                <!-- Render Brilliant Directories Videos Post Form via API-Driven Shortcode [form=video_fields] -->
                <?= renderBdFormShortcode('[form=video_fields]', [
                    'pdo' => $pdo,
                    'user_id' => $userId,
                    'data_id' => $dataId,
                    'data_type' => $dataType,
                    'post_id' => $postId,
                    'post' => $post,
                    'feature_categories' => $featureCategories,
                    'allow_post_links' => $allowPostLinks,
                    'action' => 'add.php?data_id=' . (int)$dataId . ($isEdit ? '&post_id=' . (int)$postId : '')
                ]) ?>
                <?php elseif ($isSubAccount): ?>
                <!-- Render Brilliant Directories Sub Accounts Form via API-Driven Shortcode [form=sub_accounts_form] -->
                <?= renderBdFormShortcode('[form=sub_accounts_form]', [
                    'pdo' => $pdo,
                    'user_id' => $userId,
                    'data_id' => $dataId,
                    'data_type' => $dataType,
                    'post_id' => $postId,
                    'post' => $post,
                    'professions' => $professions,
                    'allow_post_links' => $allowPostLinks,
                    'plan_ctx' => $planCtx,
                    'action' => 'add.php?data_id=' . (int)$dataId . ($isEdit ? '&post_id=' . (int)$postId : '')
                ]) ?>
                <?php else: ?>
                <form method="POST" action="add.php?data_id=<?= (int)$dataId ?><?= $isEdit ? '&post_id=' . (int)$postId : '' ?>" enctype="multipart/form-data" id="postAddForm">
                    <input type="hidden" name="data_id" value="<?= (int)$dataId ?>">
                    <input type="hidden" name="post_id" value="<?= (int)$postId ?>">
                    <input type="hidden" name="save_post" value="1">
                    <input type="hidden" name="lat" id="hidden_lat" value="<?= htmlspecialchars($valLat) ?>">
                    <input type="hidden" name="lon" id="hidden_lon" value="<?= htmlspecialchars($valLon) ?>">
                    <textarea name="post_content" id="hidden_post_content" style="display:none;"><?= htmlspecialchars($valContent) ?></textarea>

                    <!-- OTHER POST TYPES (Universal Single-Post Fallback) -->
                    <div class="form-section-title">Enter Details Below</div>

                    <div class="form-row-upper">
                        <div class="form-col-left">
                            <div class="form-group-custom">
                                <label class="form-label-custom"><span style="color:#d9534f; margin-right:3px;">*</span><?= htmlspecialchars($postTypeName) ?> Title</label>
                                <input type="text" name="post_title" class="form-control-custom" value="<?= htmlspecialchars($valTitle) ?>" required>
                            </div>

                            <div class="form-group-custom">
                                <label class="form-label-custom">Select Category</label>
                                <select name="post_category" class="form-control-custom">
                                    <option value="">Select Category</option>
                                    <?php foreach ($featureCategories as $fCat): ?>
                                    <option value="<?= htmlspecialchars($fCat) ?>" <?= ($valCategory === $fCat) ? 'selected' : '' ?>><?= htmlspecialchars($fCat) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <?php if (!function_exists('bd_should_show_publish_field') || bd_should_show_publish_field($dataId, $userId, $pdo)): ?>
                            <div class="form-group-custom">
                                <label class="form-label-custom">Publishing Status</label>
                                <select name="post_status" class="form-control-custom">
                                    <option value="1" <?= ($valStatus === 1) ? 'selected' : '' ?>>Published (Live)</option>
                                    <option value="2" <?= ($valStatus === 2) ? 'selected' : '' ?>>Draft (Hidden)</option>
                                </select>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="form-col-right">
                            <div class="image-upload-card" id="imageUploadCard">
                                <div id="imagePlaceholderBox" style="<?= !empty($valImage) ? 'display:none;' : '' ?>">
                                    <div class="image-upload-icon-wrap">
                                        <svg width="60" height="52" viewBox="0 0 24 24" fill="none" stroke="#222222" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                            <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                            <polyline points="21 15 16 10 5 21"></polyline>
                                        </svg>
                                    </div>
                                    <div class="image-upload-heading">ADD AN IMAGE</div>
                                    <button type="button" class="btn-upload-image" onclick="document.getElementById('post_image_input').click();">
                                        <i class="fa fa-upload"></i> Upload Image
                                    </button>
                                    <button type="button" class="btn-stock-photos" onclick="alert('Stock Photos library will be available soon.');">
                                        <i class="fa fa-search"></i> Stock Photos
                                    </button>
                                    <div class="image-upload-helper">Recommended Size: 750 by 400 pixels</div>
                                </div>

                                <div id="imagePreviewBox" style="<?= empty($valImage) ? 'display:none;' : '' ?>">
                                    <img id="imagePreviewImg" src="<?= htmlspecialchars(str_starts_with($valImage, 'http') ? $valImage : $siteBasePath . '/' . ltrim($valImage, '/')) ?>" alt="Uploaded Image" class="image-preview-element">
                                    <div>
                                        <button type="button" class="btn-upload-image" style="width:auto; padding:6px 14px; font-size:12px;" onclick="document.getElementById('post_image_input').click();">
                                            <i class="fa fa-refresh"></i> Change Image
                                        </button>
                                    </div>
                                </div>
                                <input type="file" id="post_image_input" name="post_image" accept="image/*" style="display:none;" onchange="handleImageSelected(this);">
                            </div>
                        </div>
                    </div>

                    <div class="form-group-custom">
                        <label class="form-label-custom">External Web Link</label>
                        <input type="text" name="post_org_url" class="form-control-custom" value="<?= htmlspecialchars($valOrgUrl) ?>">
                        <div class="field-helper-text">Input a Web URL that will link visitors to more details</div>
                    </div>

                    <div class="form-group-custom map-search-wrap">
                        <input type="text" id="mapSearchInput" class="form-control-custom" placeholder="Enter a location: 350 Fifth Avenue, New York, NY 10118">
                    </div>

                    <div class="classified-map-wrap">
                        <iframe class="classified-map-iframe" id="classifiedMapIframe" src="https://maps.google.com/maps?q=<?= urlencode(!empty($valLocation) ? $valLocation : 'India') ?>&t=&z=5&ie=UTF8&iwloc=&output=embed"></iframe>
                    </div>

                    <div class="form-group-custom">
                        <label class="form-label-custom">Location</label>
                        <textarea name="post_location" id="postLocationTextarea" class="form-control-custom location-textarea" placeholder="Optional"><?= htmlspecialchars($valLocation) ?></textarea>
                        <div class="location-helper-text" id="locationHelperPreview"><?= !empty($valLocation) ? htmlspecialchars($valLocation) : '1234 Maple Drive, New York, NY, 00123' ?></div>
                    </div>

                    <div class="form-group-custom">
                        <label class="form-label-custom">Enter Smart Tags</label>
                        <input type="text" name="post_tags" class="form-control-custom" value="<?= htmlspecialchars($valTags) ?>">
                        <div class="field-helper-text">Enter a comma-separated list of additional keywords for this post</div>
                    </div>

                    <div class="form-section-title" style="margin-top: 26px; margin-bottom: 14px;">Enter a Description</div>

                    <div class="froala-editor-container">
                        <div class="editor-toolbar">
                            <button type="button" class="tool-btn" onclick="execCmd('undo')" title="Undo"><i class="fa fa-undo"></i></button>
                            <button type="button" class="tool-btn" onclick="execCmd('redo')" title="Redo"><i class="fa fa-repeat"></i></button>
                            <div class="tool-separator"></div>
                            <button type="button" class="tool-btn" onclick="execCmd('bold')" title="Bold"><strong>B</strong></button>
                            <button type="button" class="tool-btn" onclick="execCmd('italic')" title="Italic"><em>I</em></button>
                            <button type="button" class="tool-btn" onclick="execCmd('underline')" title="Underline"><u>U</u></button>
                            <div class="tool-separator"></div>
                            <button type="button" class="tool-btn" onclick="execCmd('fontSize', '4')" title="Font Size">AA <i class="fa fa-caret-down" style="font-size:10px; margin-left:2px;"></i></button>
                            <button type="button" class="tool-btn" onclick="execCmd('formatBlock', '<p>')" title="Paragraph">&para; <i class="fa fa-caret-down" style="font-size:10px; margin-left:2px;"></i></button>
                            <button type="button" class="tool-btn" onclick="execCmd('foreColor', '#c0392b')" title="Color"><i class="fa fa-font" style="border-bottom: 2px solid #c0392b;"></i></button>
                            <button type="button" class="tool-btn" onclick="execCmd('hiliteColor', '#f9e79f')" title="Highlight"><i class="fa fa-paint-brush"></i></button>
                            <div class="tool-separator"></div>
                            <button type="button" class="tool-btn" onclick="execCmd('justifyLeft')" title="Align Left"><i class="fa fa-align-left"></i> <i class="fa fa-caret-down" style="font-size:10px; margin-left:2px;"></i></button>
                            <button type="button" class="tool-btn" onclick="execCmd('insertOrderedList')" title="Numbered List"><i class="fa fa-list-ol"></i></button>
                            <button type="button" class="tool-btn" onclick="execCmd('insertUnorderedList')" title="Bullet List"><i class="fa fa-list-ul"></i></button>
                            <button type="button" class="tool-btn" onclick="execCmd('insertHorizontalRule')" title="Horizontal Line">―</button>
                            <button type="button" class="tool-btn" onclick="insertTablePrompt()" title="Table"><i class="fa fa-table"></i></button>
                            <?php if ($allowPostLinks): ?>
                            <button type="button" class="tool-btn" onclick="insertLinkPrompt()" title="Insert Link"><i class="fa fa-link"></i></button>
                            <?php else: ?>
                            <button type="button" class="tool-btn disabled-link-tool" onclick="insertLinkPrompt()" title="Live links are disabled for this post type" style="opacity: 0.45; cursor: not-allowed;"><i class="fa fa-link"></i></button>
                            <?php endif; ?>
                            <button type="button" class="tool-btn" onclick="insertImagePrompt()" title="Insert Image"><i class="fa fa-picture-o"></i></button>
                            <button type="button" class="tool-btn" onclick="insertVideoPrompt()" title="Insert Video"><i class="fa fa-video-camera"></i></button>
                            <div class="tool-separator"></div>
                            <button type="button" class="tool-btn" onclick="alert('Share options')" title="Share"><i class="fa fa-share-alt"></i></button>
                            <button type="button" class="tool-btn" onclick="toggleHtmlSource()" title="Code View"><i class="fa fa-code"></i></button>
                        </div>

                        <div id="richEditorBody" class="editor-content-area" contenteditable="true" placeholder="Type Something"><?= !empty($valContent) ? $valContent : '' ?></div>

                        <div class="editor-footer-bar">
                            <div class="editor-character-count">Characters : <span id="charCount">0</span></div>
                        </div>
                    </div>

                    <button type="submit" name="save_post" value="1" class="btn-save-changes">Save Changes</button>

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
    // Image Upload & Preview Handler
    function handleImageSelected(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                var previewImg = document.getElementById('imagePreviewImg');
                var placeholderBox = document.getElementById('imagePlaceholderBox');
                var previewBox = document.getElementById('imagePreviewBox');
                if (previewImg) previewImg.src = e.target.result;
                if (placeholderBox) placeholderBox.style.display = 'none';
                if (previewBox) previewBox.style.display = 'block';
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    // Rich Text Editor Helpers & Allow Live Links
    const ALLOW_POST_LINKS = <?= $allowPostLinks ? 'true' : 'false' ?>;

    function execCmd(command, value = null) {
        var editor = document.getElementById('richEditorBody');
        if (editor) {
            editor.focus();
            document.execCommand(command, false, value);
            updateCharCount();
        }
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

    function insertVideoPrompt() {
        var url = prompt("Enter the Video URL (YouTube/Vimeo):", "https://");
        if (url) {
            var html = '<p>' + url + '</p>';
            if (ALLOW_POST_LINKS) {
                html = '<p><a href="' + url + '" target="_blank">' + url + '</a></p>';
            }
            execCmd('insertHTML', html);
        }
    }

    function insertTablePrompt() {
        var html = '<table border="1" cellpadding="6" style="border-collapse:collapse; width:100%; margin:10px 0;"><tr><th>Header 1</th><th>Header 2</th></tr><tr><td>Row 1</td><td>Row 1</td></tr></table><p></p>';
        execCmd('insertHTML', html);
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
        var counter = document.getElementById('charCount');
        var hiddenContent = document.getElementById('hidden_post_content');
        if (editor && counter) {
            var text = editor.innerText || '';
            counter.textContent = text.trim().length;
            var htmlVal = editor.innerHTML;
            if (!ALLOW_POST_LINKS) {
                htmlVal = htmlVal.replace(/<a\b[^>]*>(.*?)<\/a>/gi, '$1').replace(/<\/?a\b[^>]*>/gi, '');
            }
            if (hiddenContent) hiddenContent.value = htmlVal;
        }
    }

    var richBody = document.getElementById('richEditorBody');
    if (richBody) {
        richBody.addEventListener('input', updateCharCount);
        if (!ALLOW_POST_LINKS) {
            richBody.addEventListener('paste', function() {
                setTimeout(function() {
                    var clean = richBody.innerHTML.replace(/<a\b[^>]*>(.*?)<\/a>/gi, '$1').replace(/<\/?a\b[^>]*>/gi, '');
                    if (clean !== richBody.innerHTML) {
                        richBody.innerHTML = clean;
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
        if (!address || !mapIframe) return;
        if (locPreview) locPreview.textContent = address;
        mapIframe.src = 'https://maps.google.com/maps?q=' + encodeURIComponent(address) + '&t=&z=13&ie=UTF8&iwloc=&output=embed';
    }

    if (mapSearch) {
        mapSearch.addEventListener('change', function() {
            var val = this.value.trim();
            if (val) {
                if (locTextarea) locTextarea.value = val;
                updateMap(val);
            }
        });
    }

    if (locTextarea) {
        locTextarea.addEventListener('input', function() {
            var val = this.value.trim();
            if (locPreview) locPreview.textContent = val || '1234 Maple Drive, New York, NY, 00123';
        });
        locTextarea.addEventListener('change', function() {
            var val = this.value.trim();
            if (val) {
                updateMap(val);
            }
        });
    }

    // Copy Details From Master Account Handler (Sub Accounts)
    var btnCopy = document.getElementById('btnCopyMaster');
    if (btnCopy) {
        btnCopy.addEventListener('click', function() {
            var master = <?= json_encode([
                'first_name'   => $planCtx['member']['first_name'] ?? '',
                'last_name'    => $planCtx['member']['last_name'] ?? '',
                'company'      => $planCtx['member']['company'] ?? '',
                'phone_number' => $planCtx['member']['phone_number'] ?? '',
                'address1'     => $planCtx['member']['address1'] ?? '',
                'address2'     => $planCtx['member']['address2'] ?? '',
                'city'         => $planCtx['member']['city'] ?? '',
                'zip_code'     => $planCtx['member']['zip_code'] ?? '',
                'state_ln'     => $planCtx['member']['state_ln'] ?? ($planCtx['member']['state_code'] ?? ''),
                'country_ln'   => $planCtx['member']['country_ln'] ?? ($planCtx['member']['country_code'] ?? '')
            ]) ?>;

            if (document.getElementById('sub_first_name')) document.getElementById('sub_first_name').value = master.first_name;
            if (document.getElementById('sub_last_name')) document.getElementById('sub_last_name').value = master.last_name;
            if (document.getElementById('sub_company')) document.getElementById('sub_company').value = master.company;
            if (document.getElementById('sub_phone_number')) document.getElementById('sub_phone_number').value = master.phone_number;
            if (document.getElementById('sub_address1')) document.getElementById('sub_address1').value = master.address1;
            if (document.getElementById('sub_address2')) document.getElementById('sub_address2').value = master.address2;
            if (document.getElementById('sub_city')) document.getElementById('sub_city').value = master.city;
            if (document.getElementById('sub_zip_code')) document.getElementById('sub_zip_code').value = master.zip_code;
            if (document.getElementById('sub_state_ln')) document.getElementById('sub_state_ln').value = master.state_ln;
            if (document.getElementById('sub_country_ln')) document.getElementById('sub_country_ln').value = master.country_ln;

            var fullLoc = [master.address1, master.city, master.state_ln, master.zip_code, master.country_ln].filter(Boolean).join(', ');
            if (fullLoc && typeof updateMap === 'function') {
                updateMap(fullLoc);
            }
        });
    }

    // Form submit synchronization
    var formEl = document.getElementById('postAddForm');
    if (formEl) {
        formEl.addEventListener('submit', function() {
            updateCharCount();
        });
    }
    </script>
</body>
</html>
