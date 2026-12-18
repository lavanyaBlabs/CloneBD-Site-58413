<?php
// writeareview.php - Pixel-Perfect Member Write a Review Flow (4 Screens)
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api-search.php';
if (file_exists(__DIR__ . '/bd_template_helpers.php')) {
    require_once __DIR__ . '/bd_template_helpers.php';
}

$pdo = getDbConnection();
$siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';

// -------------------------------------------------------------
// 1. Resolve Requested Member (by slug, filename, user_id, id)
// -------------------------------------------------------------
$rawParam = trim((string)($_GET['member_slug'] ?? $_GET['filename'] ?? $_GET['id'] ?? $_GET['user_id'] ?? ''));

if (empty($rawParam)) {
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
    $relPath = preg_replace('#^/?(CloneBD-Site-58413/)?#i', '', $uriPath);
    $relPath = preg_replace('#/(writeareview(\.php)?)/?$#i', '', $relPath);
    if (!empty($relPath) && $relPath !== 'writeareview.php' && $relPath !== 'writeareview') {
        $rawParam = $relPath;
    }
}

$cleanSlug = trim($rawParam, '/');
$cleanSlug = preg_replace('#/(writeareview(\.php)?)$#i', '', $cleanSlug);

// Fetch member from search results or DB
$allMembers = getDetailedSearchResults('', '', '', 0);
$member = null;

foreach ($allMembers as $m) {
    $mFile = trim($m['filename'] ?? '', '/');
    if ($cleanSlug !== '' && ($mFile === $cleanSlug || (isset($m['id']) && (string)$m['id'] === $cleanSlug))) {
        $member = $m;
        break;
    }
}

// Fallback search by slug (last segment of path, e.g. kavitha-mani-s)
if (!$member && $cleanSlug !== '') {
    $lastSeg = basename($cleanSlug);
    $slugHyphen = strtolower(str_replace([' ', '_'], '-', $lastSeg));
    $cleanHyphen = strtolower(str_replace(' ', '-', $cleanSlug));
    foreach ($allMembers as $m) {
        $mFile = trim($m['filename'] ?? '', '/');
        $mBase = basename($mFile);
        if ($mBase === $lastSeg || $mBase === $slugHyphen || $mFile === $cleanHyphen) {
            $member = $m;
            break;
        }
    }
}

// Direct SQL lookup if still not found
$dbUser = null;
if ($cleanSlug !== '') {
    try {
        if ($pdo) {
            $slugNorm = strtolower(str_replace([' ', '_'], '-', basename($cleanSlug)));
            $stmt = $pdo->prepare("SELECT u.*, p.name AS profession_name,
                    (SELECT ph.file FROM users_photo ph WHERE ph.user_id = u.user_id ORDER BY ph.photo_id DESC LIMIT 1) AS photo_file
                FROM users_data u
                LEFT JOIN list_professions p ON u.profession_id = p.profession_id
                WHERE u.filename = :fn OR u.filename LIKE :like_fn OR u.filename LIKE :like_norm OR u.user_id = :uid
                LIMIT 1");
            $stmt->execute([
                ':fn' => $cleanSlug,
                ':like_fn' => '%' . basename($cleanSlug) . '%',
                ':like_norm' => '%' . $slugNorm . '%',
                ':uid' => is_numeric($cleanSlug) ? (int)$cleanSlug : 0
            ]);
            $dbUser = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    } catch (\Throwable $e) {
        error_log("DB lookup error in writeareview.php: " . $e->getMessage());
    }
}

if (!$member && $dbUser) {
    $fullName = trim(($dbUser['first_name'] ?? '') . ' ' . ($dbUser['last_name'] ?? '')) ?: ($dbUser['company'] ?? 'Member Specialist');
    $img = 'https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png';
    if (!empty($dbUser['photo_file'])) {
        $photoName = ltrim($dbUser['photo_file'], '/');
        if (file_exists(__DIR__ . '/pictures/profile/' . $photoName)) {
            $img = $siteBase . '/pictures/profile/' . $photoName;
        } else {
            $img = 'https://stitchshe.directoryup.com/pictures/profile/' . $photoName;
        }
    }
    $locParts = array_filter([$dbUser['city'] ?? '', $dbUser['state_code'] ?? '', $dbUser['country_code'] ?? '']);
    $member = [
        'id' => (int)$dbUser['user_id'],
        'name' => $fullName,
        'first_name' => $dbUser['first_name'] ?? '',
        'last_name' => $dbUser['last_name'] ?? '',
        'company' => $dbUser['company'] ?? '',
        'category' => $dbUser['profession_name'] ?? 'Bridal & Haute Couture',
        'city' => $dbUser['city'] ?? '',
        'state' => $dbUser['state_ln'] ?? $dbUser['state_code'] ?? '',
        'country' => $dbUser['country_ln'] ?? 'India',
        'location' => implode(', ', $locParts),
        'filename' => $dbUser['filename'] ?? '',
        'image' => $img,
        'subscription_id' => (int)($dbUser['subscription_id'] ?? 2)
    ];
}

// Fallback to first available member if not found
if (!$member && !empty($allMembers)) {
    $member = $allMembers[0];
}

if (!$member) {
    header('Location: ' . $siteBase . '/search_results.php');
    exit;
}

// Member data points
$memberId = (int)$member['id'];
$memberName = (string)($member['name'] ?? 'Member');
$memberCompany = (string)($member['company'] ?? $memberName);
$memberCategory = (string)($member['category'] ?? 'Bridal & Haute Couture');
$memberCity = (string)($member['city'] ?? 'Chennai');
$memberState = (string)($member['state'] ?? 'Tamil Nadu');
$memberCountry = (string)($member['country'] ?? 'India');
if ($memberCountry === 'IN') $memberCountry = 'India';
$memberFilename = ltrim((string)($member['filename'] ?? ''), '/');
$profileLink = $siteBase . '/' . $memberFilename;
$writeReviewUrl = $siteBase . '/' . $memberFilename . '/writeareview';

// Member image resolution
$memberImage = (string)($member['image'] ?? '');
if (empty($memberImage) || strpos($memberImage, 'png-transparent') !== false) {
    if ($pdo) {
        try {
            $stPh = $pdo->prepare("SELECT file FROM users_photo WHERE user_id = ? AND type = 'photo' ORDER BY photo_id DESC LIMIT 1");
            $stPh->execute([$memberId]);
            $phFile = $stPh->fetchColumn();
            if ($phFile) {
                $phClean = ltrim((string)$phFile, '/');
                if (file_exists(__DIR__ . '/pictures/profile/' . $phClean)) {
                    $memberImage = $siteBase . '/pictures/profile/' . $phClean;
                } else {
                    $memberImage = 'https://stitchshe.directoryup.com/pictures/profile/' . $phClean;
                }
            }
        } catch (\Throwable $e) {}
    }
}
if (empty($memberImage)) {
    $memberImage = 'https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png';
}

// Logged-in Reviewer Information
$isMemberLoggedIn = !empty($_SESSION['member_logged_in']) && !empty($_SESSION['user_id']);
$loggedUserId = $isMemberLoggedIn ? (int)$_SESSION['user_id'] : 0;
$loggedUserName = (string)($_SESSION['user_name'] ?? '');
$loggedUserEmail = (string)($_SESSION['user_email'] ?? '');

if (empty($loggedUserEmail) && $isMemberLoggedIn && $pdo) {
    try {
        $stU = $pdo->prepare("SELECT email, first_name, last_name, company FROM users_data WHERE user_id = ? LIMIT 1");
        $stU->execute([$loggedUserId]);
        $rowU = $stU->fetch(PDO::FETCH_ASSOC);
        if ($rowU) {
            $loggedUserEmail = (string)($rowU['email'] ?? '');
            if (empty($loggedUserName)) {
                $loggedUserName = trim(($rowU['first_name'] ?? '') . ' ' . ($rowU['last_name'] ?? '')) ?: ($rowU['company'] ?? '');
            }
        }
    } catch (\Throwable $e) {}
}

// Pre-fill email (default to logged in email or fallback to lavanya24.in@gmail.com for local preview consistency)
$reviewerEmail = $loggedUserEmail ?: 'lavanya24.in@gmail.com';
$reviewerBoutiqueName = $memberName ?: ($memberCompany ?: 'Kavitha mani S');

// Membership Restriction Check ("Protect Write a Review Page") & Review Settings
$memberSubId = (int)($member['subscription_id'] ?? 2);
$isReviewProtected = false;
$hideReviewsRatingOptions = false;
$allowReviewImages = false;
$hideWebsiteHeader = false;
$hideWebsiteFooter = false;

if (function_exists('getSubscription') && $memberSubId > 0) {
    $memberSub = getSubscription($memberSubId, [], true);
    $hideReviewsRatingOptions = ((string)($memberSub['hide_reviews_rating_options'] ?? '0') === '1');
    $allowReviewImages = ((string)($memberSub['allow_review_images'] ?? '0') === '1');
    $rawHeaderVal = strtolower(trim((string)($memberSub['page_header'] ?? '0')));
    $hideWebsiteHeader = ($rawHeaderVal === '1' || $rawHeaderVal === 'yes' || $rawHeaderVal === 'true');
    $rawFooterVal = strtolower(trim((string)($memberSub['page_footer'] ?? '0')));
    $hideWebsiteFooter = ($rawFooterVal === '1' || $rawFooterVal === 'yes' || $rawFooterVal === 'true');
}
if ($pdo) {
    try {
        if (!isset($memberSub)) {
            $stPlan = $pdo->prepare("SELECT value FROM users_meta WHERE `database` = 'subscription_types' AND database_id = ? AND `key` = 'hide_reviews_rating_options' LIMIT 1");
            $stPlan->execute([$memberSubId]);
            $hideReviewsRatingOptions = ((string)$stPlan->fetchColumn() === '1');

            $stImg = $pdo->prepare("SELECT value FROM users_meta WHERE `database` = 'subscription_types' AND database_id = ? AND `key` = 'allow_review_images' LIMIT 1");
            $stImg->execute([$memberSubId]);
            $allowReviewImages = ((string)$stImg->fetchColumn() === '1');
        }

        // Direct check in subscription_types table for page_header and page_footer
        if ($memberSubId > 0) {
            $stSubHdr = $pdo->prepare("SELECT page_header, page_footer FROM subscription_types WHERE subscription_id = ? LIMIT 1");
            $stSubHdr->execute([$memberSubId]);
            $subHdrRow = $stSubHdr->fetch(PDO::FETCH_ASSOC);
            if ($subHdrRow) {
                if (!$hideWebsiteHeader && isset($subHdrRow['page_header'])) {
                    $rawH = strtolower(trim((string)$subHdrRow['page_header']));
                    $hideWebsiteHeader = ($rawH === '1' || $rawH === 'yes' || $rawH === 'true');
                }
                if (!$hideWebsiteFooter && isset($subHdrRow['page_footer'])) {
                    $rawF = strtolower(trim((string)$subHdrRow['page_footer']));
                    $hideWebsiteFooter = ($rawF === '1' || $rawF === 'yes' || $rawF === 'true');
                }
            }
        }

        $stR = $pdo->prepare("SELECT value FROM users_meta WHERE `database` = 'subscription_types' AND database_id = ? AND `key` = 'membership_restriction' LIMIT 1");
        $stR->execute([$memberSubId]);
        $rawRestr = (string)$stR->fetchColumn();
        $tokens = array_map('trim', explode(',', strtolower($rawRestr)));
        if (in_array('review_page', $tokens, true) || in_array('3', $tokens, true)) {
            $isReviewProtected = true;
        }
    } catch (\Throwable $e) {}
}
$isReviewRestricted = $isReviewProtected && !$isMemberLoggedIn;
$canUploadReviewPhotos = ($allowReviewImages && !empty($isMemberLoggedIn));

// -------------------------------------------------------------
// 2. Handle Review Submission (AJAX & Standard POST)
// -------------------------------------------------------------
$isAjax = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
    || (isset($_POST['is_ajax']) && $_POST['is_ajax'] === '1');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'submit_member_review')) {
    $targetUserId = (int)($_POST['user_id'] ?? $memberId);
    $reviewTitle = trim((string)($_POST['review_title'] ?? ''));
    $reviewDesc = trim((string)($_POST['review_description'] ?? ''));
    $reviewName = trim((string)($_POST['review_name'] ?? $reviewerBoutiqueName));
    $reviewEmail = trim((string)($_POST['review_email'] ?? $reviewerEmail));
    $consentName = !empty($_POST['consent_name']) ? 1 : 0;
    $consentEmail = !empty($_POST['consent_email']) ? 1 : 0;

    // Star Ratings (1-5, fallback to 5 if omitted or hidden)
    $ratingOverall = max(1, min(5, (int)($_POST['rating_overall'] ?? 5)));
    $ratingService = max(1, min(5, (int)($_POST['rating_service'] ?? 5)));
    $ratingResponse = max(1, min(5, (int)($_POST['rating_response'] ?? 5)));
    $ratingExpertise = max(1, min(5, (int)($_POST['rating_expertise'] ?? 5)));
    $ratingResults = max(1, min(5, (int)($_POST['rating_results'] ?? 5)));
    $ratingLanguage = max(1, min(5, (int)($_POST['rating_language'] ?? 5)));
    
    // Server-side validation
    $errors = [];
    if ($reviewTitle === '') {
        $errors[] = 'Please enter a title for your review.';
    }
    if ($reviewDesc === '') {
        $errors[] = 'Please enter your review text.';
    }
    if ($reviewEmail === '' || !filter_var($reviewEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!$consentName || !$consentEmail) {
        $errors[] = 'Please accept both required consent checkboxes.';
    }

    if (!empty($errors)) {
        if ($isAjax) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode(['status' => 'error', 'message' => implode(' ', $errors)]);
            exit;
        }
        $postErrorMsg = implode(' ', $errors);
    } else {
        // Prevent immediate duplicates within 60 seconds
        $isDuplicate = false;
        if ($pdo) {
            try {
                $checkDup = $pdo->prepare("SELECT review_id FROM users_reviews 
                    WHERE user_id = ? AND review_email = ? AND review_title = ? 
                    AND review_added >= ? LIMIT 1");
                $recentCutoff = date('YmdHis', time() - 60);
                $checkDup->execute([$targetUserId, $reviewEmail, $reviewTitle, $recentCutoff]);
                $dupId = $checkDup->fetchColumn();
                if ($dupId) {
                    $isDuplicate = true;
                }
            } catch (\Throwable $e) {}
        }

        $reviewId = 0;
        $savedImages = [];

        // Server-side enforcement: Photos are ONLY permitted if allow_review_images == 1 AND reviewer is authenticated
        $isServerLoggedIn = !empty($_SESSION['member_logged_in']) && !empty($_SESSION['user_id']);
        $allowUploadsForTarget = false;
        $targetSubId = $memberSubId;
        if ($targetUserId > 0 && $pdo) {
            try {
                $stSub = $pdo->prepare("SELECT subscription_id FROM users_data WHERE user_id = ? LIMIT 1");
                $stSub->execute([$targetUserId]);
                $subVal = $stSub->fetchColumn();
                if ($subVal) {
                    $targetSubId = (int)$subVal;
                }
            } catch (\Throwable $e) {}
        }

        if (function_exists('getSubscription') && $targetSubId > 0) {
            $tSub = getSubscription($targetSubId, [], true);
            $allowUploadsForTarget = ((string)($tSub['allow_review_images'] ?? '0') === '1');
        } elseif ($pdo && $targetSubId > 0) {
            try {
                $stImg = $pdo->prepare("SELECT value FROM users_meta WHERE `database` = 'subscription_types' AND database_id = ? AND `key` = 'allow_review_images' LIMIT 1");
                $stImg->execute([$targetSubId]);
                $allowUploadsForTarget = ((string)$stImg->fetchColumn() === '1');
            } catch (\Throwable $e) {}
        }

        $canServerUploadPhotos = ($allowUploadsForTarget && $isServerLoggedIn);

        if (!$isDuplicate && $pdo) {
            // Handle Photo Uploads (Strictly permitted only when setting is 1 AND reviewer is logged in)
            if ($canServerUploadPhotos) {
                $uploadDir = __DIR__ . '/uploads/reviews';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0777, true);
                }

                if (!empty($_FILES['photos'])) {
                    $files = $_FILES['photos'];
                    $fileCount = is_array($files['name']) ? count($files['name']) : 1;

                    for ($i = 0; $i < $fileCount; $i++) {
                        $err = is_array($files['error']) ? $files['error'][$i] : $files['error'];
                        $tmp = is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'];
                        $origName = is_array($files['name']) ? $files['name'][$i] : $files['name'];
                        $size = is_array($files['size']) ? $files['size'][$i] : $files['size'];

                        if ($err === UPLOAD_ERR_OK && is_uploaded_file($tmp) && $size > 0 && $size <= (10 * 1024 * 1024)) {
                            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                            $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                            if (in_array($ext, $allowedExts, true)) {
                                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                                $mime = finfo_file($finfo, $tmp);
                                finfo_close($finfo);
                                $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                                if (in_array($mime, $allowedMimes, true)) {
                                    $uniqueName = 'review-' . $targetUserId . '-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
                                    $dest = $uploadDir . '/' . $uniqueName;
                                    if (@move_uploaded_file($tmp, $dest)) {
                                        $savedImages[] = 'uploads/reviews/' . $uniqueName;
                                    }
                                }
                            }
                        }
                    }
                }

                // Also check single photo input name 'photo'
                if (!empty($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $tmp = $_FILES['photo']['tmp_name'];
                    $origName = $_FILES['photo']['name'];
                    $size = $_FILES['photo']['size'];
                    if (is_uploaded_file($tmp) && $size > 0 && $size <= (10 * 1024 * 1024)) {
                        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                        $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                        if (in_array($ext, $allowedExts, true)) {
                            $finfo = finfo_open(FILEINFO_MIME_TYPE);
                            $mime = finfo_file($finfo, $tmp);
                            finfo_close($finfo);
                            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                            if (in_array($mime, $allowedMimes, true)) {
                                $uniqueName = 'review-' . $targetUserId . '-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
                                $dest = $uploadDir . '/' . $uniqueName;
                                if (@move_uploaded_file($tmp, $dest)) {
                                    $savedImages[] = 'uploads/reviews/' . $uniqueName;
                                }
                            }
                        }
                    }
                }
            }

            // Construct user consent JSON
            $consentJson = json_encode([
                'consent_history' => [
                    '1' => [
                        'consent_id' => 1,
                        'consent_date' => date('c'),
                        'consent_url' => $writeReviewUrl,
                        'name' => $reviewName,
                        'email' => $reviewEmail,
                        'consent_items' => [
                            'I understand that the name I choose to enter for this review will be stored, publicly available, and searchable on this website. I understand that I may request that the website remove this information at any time.',
                            'I understand that the email address I enter here will be stored on the website, but will not be publicly visible nor searchable, except for by the Administrators of the website. I understand that I may be contacted at this email address by the Administrator of the website.'
                        ]
                    ]
                ]
            ]);

            $nowDate = date('YmdHis');
            $clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $httpr = $memberFilename . '/writeareview';
            $reviewToken = md5(uniqid((string)$targetUserId, true));

            // Insert into users_reviews (review_status = 2 -> approved/visible in Brilliant Directories)
            try {
                $insReview = $pdo->prepare("INSERT INTO users_reviews (
                    user_id, review_title, review_description, review_name, review_email,
                    review_status, review_added, review_updated, ip, httpr, member_id,
                    review_token, rating_overall, rating_service, rating_response,
                    rating_expertise, rating_results, spoken_language, gender, rating_language,
                    recommend, formname, user_consent
                ) VALUES (
                    :user_id, :review_title, :review_description, :review_name, :review_email,
                    2, :review_added, :review_updated, :ip, :httpr, :member_id,
                    :review_token, :rating_overall, :rating_service, :rating_response,
                    :rating_expertise, :rating_results, '1', 'female', :rating_language,
                    0, 'member_review', :user_consent
                )");

                $insReview->execute([
                    ':user_id' => $targetUserId,
                    ':review_title' => $reviewTitle,
                    ':review_description' => $reviewDesc,
                    ':review_name' => $reviewName,
                    ':review_email' => $reviewEmail,
                    ':review_added' => $nowDate,
                    ':review_updated' => $nowDate,
                    ':ip' => $clientIp,
                    ':httpr' => $httpr,
                    ':member_id' => $loggedUserId ?: $targetUserId,
                    ':review_token' => $reviewToken,
                    ':rating_overall' => $ratingOverall,
                    ':rating_service' => $ratingService,
                    ':rating_response' => $ratingResponse,
                    ':rating_expertise' => $ratingExpertise,
                    ':rating_results' => $ratingResults,
                    ':rating_language' => $ratingLanguage,
                    ':user_consent' => $consentJson
                ]);

                $reviewId = (int)$pdo->lastInsertId();

                // Insert users_meta records
                if ($reviewId > 0) {
                    $stMeta = $pdo->prepare("INSERT INTO users_meta (`database`, database_id, `key`, value, date_added) 
                        VALUES ('users_reviews', ?, ?, ?, ?)");
                    $stMeta->execute([$reviewId, 'logged_user', (string)($loggedUserId ?: $targetUserId), $nowDate]);
                    $stMeta->execute([$reviewId, 'url_origin_pars', '/' . $httpr, $nowDate]);
                    $stMeta->execute([$reviewId, 'consent_history', '{"1":"1","2":"2"}', $nowDate]);

                    if (!empty($savedImages)) {
                        $stMeta->execute([$reviewId, 'review_images', json_encode($savedImages), $nowDate]);
                        $stMeta->execute([$reviewId, 'review_image', $savedImages[0], $nowDate]);
                    }
                }
            } catch (\Throwable $e) {
                error_log("Failed to insert review: " . $e->getMessage());
            }
        }

        $_SESSION['review_submitted_success'] = true;

        if ($isAjax) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode([
                'status' => 'success',
                'message' => 'Your review has been sent successfully.',
                'review_id' => $reviewId,
                'images' => $savedImages
            ]);
            exit;
        }

        // Standard POST redirect (PRG pattern to prevent duplicate submissions on refresh)
        header('Location: ' . $writeReviewUrl . '?success=1');
        exit;
    }
}

// Check if user is viewing success screen directly or after redirect
$showSuccessScreen = (isset($_GET['success']) && $_GET['success'] === '1');
?>
<!DOCTYPE html>
<html lang="en-US" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=2, user-scalable=1">
    <title>Rate &amp; Review <?= htmlspecialchars($memberName) ?> - StitchShe</title>

    <!-- Google Fonts & Bootstrap 3 & Font Awesome 6 -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&family=Open+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- jQuery & Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/js/bootstrap.min.js"></script>

    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }
        body {
            font-family: 'Open Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f8fafc;
            color: #334155;
            margin: 0;
            padding: 0;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        /* 1. Top White Header Bar */
        .site-top-header {
            background-color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .header-logo-wrap {
            display: flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
        }
        .header-logo-text {
            font-family: 'Open Sans', sans-serif;
            font-size: 24px;
            font-weight: 800;
            color: #b83827;
            display: flex;
            align-items: center;
            gap: 4px;
            line-height: 1;
        }
        .header-logo-text span {
            color: #192a56;
        }
        .header-tagline {
            font-size: 8.5px;
            font-weight: 700;
            letter-spacing: 0.8px;
            color: #d97706;
            margin-top: 2px;
            text-transform: uppercase;
        }
        .top-header-right {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .user-welcome-pill {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            padding: 4px 10px;
            border-radius: 20px;
            background: #f1f5f9;
            font-size: 13px;
            font-weight: 600;
            color: #1e293b;
        }
        .user-welcome-pill img {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            object-fit: cover;
        }

        /* 2. Dark Navy Navigation Bar */
        .site-main-navbar {
            background-color: #192a56;
            min-height: 46px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .navbar-links-wrapper {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            align-items: center;
            gap: 2px;
        }
        .navbar-links-wrapper li a {
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 600;
            padding: 13px 18px;
            text-decoration: none;
            display: block;
            transition: background 0.15s;
        }
        .navbar-links-wrapper li a:hover,
        .navbar-links-wrapper li a.active {
            background-color: rgba(255,255,255,0.1);
            color: #ffffff;
        }

        /* 3. Top Breadcrumb */
        .page-breadcrumb-strip {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 0;
            font-size: 12px;
            color: #64748b;
        }
        .page-breadcrumb-strip a {
            color: #475569;
            text-decoration: none;
            font-weight: 500;
        }
        .page-breadcrumb-strip a:hover {
            color: #c0392b;
            text-decoration: underline;
        }
        .page-breadcrumb-strip .sep {
            margin: 0 6px;
            color: #94a3b8;
            font-weight: 400;
        }
        .page-breadcrumb-strip .active-crumb {
            color: #334155;
            font-weight: 600;
        }

        /* 4. Screen 1: Two-Column Layout */
        .review-layout-container {
            max-width: 1140px;
            margin: 28px auto 60px auto;
            padding: 0 15px;
        }
        .member-summary-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 24px 20px 20px 20px;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
            margin-bottom: 20px;
        }
        .member-avatar-wrap {
            width: 170px;
            height: 170px;
            border-radius: 50%;
            overflow: hidden;
            margin: 0 auto 16px auto;
            box-shadow: 0 4px 14px rgba(0,0,0,0.08);
            border: 3px solid #f8fafc;
            background: #f1f5f9;
        }
        .member-avatar-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .btn-back-listing {
            background-color: #222b38;
            border: 1px solid #222b38;
            color: #ffffff !important;
            font-weight: 700;
            font-size: 13.5px;
            padding: 10px 16px;
            border-radius: 4px;
            text-decoration: none;
            display: block;
            width: 100%;
            transition: background 0.2s;
            text-align: center;
        }
        .btn-back-listing:hover {
            background-color: #111827;
            border-color: #111827;
            text-decoration: none;
        }

        .share-page-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 16px 18px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        }
        .share-card-title {
            font-size: 13px;
            font-weight: 700;
            color: #334155;
            margin: 0 0 12px 0;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .share-buttons-row {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .btn-social-share {
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 11.5px;
            font-weight: 600;
            text-decoration: none !important;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #ffffff !important;
        }
        .btn-share-fb { background-color: #1877f2; }
        .btn-share-li { background-color: #0a66c2; }
        .btn-share-x  { background-color: #000000; }
        .btn-share-link { background-color: #334155; }

        /* Review Form Card (Screen 1 Right Column) */
        .review-form-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        }
        .review-form-header {
            background-color: #222b38;
            color: #ffffff;
            padding: 13px 20px;
            font-size: 15.5px;
            font-weight: 700;
            letter-spacing: -0.2px;
        }
        .review-form-body {
            padding: 24px 26px 26px 26px;
        }
        .field-group {
            margin-bottom: 18px;
        }
        .field-label {
            font-size: 13px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 6px;
            display: block;
        }
        .field-label .req {
            color: #dc2626;
            margin-right: 2px;
        }
        .review-input-control {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 9px 12px;
            font-size: 13.5px;
            color: #1e293b;
            background: #ffffff;
            outline: none;
            transition: border-color 0.15s;
        }
        .review-input-control:focus {
            border-color: #192a56;
        }
        .review-textarea-control {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 10px 12px;
            font-size: 13.5px;
            color: #1e293b;
            background: #ffffff;
            min-height: 140px;
            resize: vertical;
            outline: none;
            transition: border-color 0.15s;
        }
        .review-textarea-control:focus {
            border-color: #192a56;
        }
        .text-counters-row {
            font-size: 11.5px;
            color: #64748b;
            text-align: right;
            margin-top: 4px;
        }
        /* Rate Your Experience (5 is Best) Table */
        .rate-experience-container {
            border: 1px solid #d1d5db;
            border-radius: 4px;
            margin: 20px 0;
            background: #ffffff;
            overflow: hidden;
        }
        .rate-exp-header {
            background: #e9ecef;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #d1d5db;
        }
        .rate-exp-title {
            font-size: 13.5px;
            font-weight: 700;
            color: #1f2937;
        }
        .rate-exp-numbers {
            width: 220px;
            display: flex;
            justify-content: space-around;
        }
        .rate-exp-num {
            width: 20%;
            text-align: center;
            font-size: 12px;
            font-weight: 700;
            color: #4b5563;
        }
        .rate-exp-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 11px 16px;
            border-bottom: 1px solid #e5e7eb;
        }
        .rate-exp-row:last-child {
            border-bottom: none;
        }
        .rate-exp-label {
            font-size: 12.5px;
            font-weight: 600;
            color: #374151;
        }
        .rate-exp-stars {
            width: 220px;
            display: flex;
            flex-direction: row-reverse;
            justify-content: space-around;
        }
        .rate-exp-stars input {
            display: none;
        }
        .rate-exp-stars label {
            width: 20%;
            text-align: center;
            cursor: pointer;
            margin: 0;
            padding: 0;
            color: #d1d5db;
            font-size: 15px;
            transition: color 0.15s ease-in-out;
        }
        .rate-exp-stars label i {
            pointer-events: none;
        }
        .rate-exp-stars input:checked ~ label,
        .rate-exp-stars:not(:hover) input:checked ~ label {
            color: #f59e0b;
        }
        .rate-exp-stars label:hover,
        .rate-exp-stars label:hover ~ label {
            color: #f59e0b !important;
        }

        .consent-box-container {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 14px 18px;
            margin: 20px 0 22px 0;
        }
        .consent-check-item {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin-bottom: 10px;
        }
        .consent-check-item:last-child {
            margin-bottom: 0;
        }
        .consent-check-item input[type="checkbox"] {
            margin-top: 3px;
            cursor: pointer;
        }
        .consent-check-item label {
            font-size: 11px;
            font-weight: 400;
            color: #555555;
            line-height: 1.45;
            margin: 0;
            cursor: pointer;
        }
        .btn-continue-step {
            background-color: #192a56;
            border: 1px solid #192a56;
            color: #ffffff !important;
            font-weight: 700;
            font-size: 14.5px;
            padding: 11px 24px;
            border-radius: 4px;
            width: 100%;
            text-align: center;
            cursor: pointer;
            transition: background 0.15s;
        }
        .btn-continue-step:hover {
            background-color: #111d3d;
        }

        /* 5. Screens 2, 3, 4: Centered Card Layout */
        .centered-screen-wrapper {
            max-width: 680px;
            margin: 36px auto 60px auto;
            padding: 0 15px;
        }
        .centered-card-panel {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 38px 30px;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }
        .centered-card-title {
            font-size: 24px;
            font-weight: 700;
            color: #222222;
            margin: 0 0 26px 0;
        }
        .two-buttons-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 16px;
            flex-wrap: wrap;
        }
        .btn-yes-photos {
            background-color: #192a56;
            border: none;
            color: #ffffff !important;
            font-weight: 700;
            font-size: 13.5px;
            padding: 11px 26px;
            border-radius: 4px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background 0.15s;
        }
        .btn-yes-photos:hover {
            background-color: #111d3d;
        }
        .btn-no-photos {
            background-color: #b83827;
            border: none;
            color: #ffffff !important;
            font-weight: 700;
            font-size: 13.5px;
            padding: 11px 26px;
            border-radius: 4px;
            cursor: pointer;
            transition: background 0.15s;
        }
        .btn-no-photos:hover {
            background-color: #992d1f;
        }

        /* Screen 3 Inner Photo Box */
        .photo-upload-inner-box {
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 22px 24px;
            background: #ffffff;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .photo-preview-wrap {
            text-align: center;
            display: none;
        }
        .photo-preview-thumb {
            width: 62px;
            height: 62px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            display: block;
            margin: 0 auto 6px auto;
        }
        .btn-clear-images {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            color: #475569;
            font-size: 11.5px;
            font-weight: 600;
            padding: 3px 10px;
            cursor: pointer;
        }
        .btn-clear-images:hover {
            background: #e2e8f0;
        }
        .btn-click-to-complete {
            background-color: #192a56;
            border: none;
            color: #ffffff !important;
            width: 100%;
            padding: 12px 24px;
            border-radius: 4px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            text-align: center;
            transition: background 0.15s;
        }
        .btn-click-to-complete:hover {
            background-color: #111d3d;
        }

        /* Screen 4 Success Styling */
        .btn-back-previous {
            background-color: #2c3e50;
            border: none;
            color: #ffffff !important;
            font-size: 14px;
            font-weight: 600;
            padding: 10px 28px;
            border-radius: 4px;
            text-decoration: none !important;
            display: inline-block;
            transition: background 0.2s;
            cursor: pointer;
        }
        .btn-back-previous:hover {
            background-color: #1a252f;
        }

        /* Bottom Newsletter Strip */
        .bottom-newsletter-strip {
            background: #192a56;
            color: #ffffff;
            padding: 14px 0;
            text-align: center;
            font-weight: 600;
            font-size: 15px;
            border-radius: 6px;
            margin: 40px 15px 0 15px;
        }

        /* Floating Chat Widget */
        .floating-chat-bubble-container {
            position: fixed;
            bottom: 25px;
            right: 25px;
            z-index: 9999;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .floating-chat-pill {
            background: #ffffff;
            color: #1e293b;
            font-size: 14px;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 20px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.12);
        }
        .floating-chat-icon-btn {
            width: 48px;
            height: 48px;
            background: #2563eb;
            color: #ffffff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            box-shadow: 0 4px 14px rgba(37,99,235,0.4);
            position: relative;
            cursor: pointer;
        }
        .floating-chat-badge {
            position: absolute;
            top: -4px;
            right: -4px;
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

        /* Members Only Restriction Card */
        .members-only-restriction-wrapper {
            background-color: #f8fafc;
            min-height: 480px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px 20px 80px 20px;
        }
        .members-only-restriction-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            width: 100%;
            max-width: 820px;
            padding: 55px 40px;
            text-align: center;
        }
        .restriction-title {
            font-size: 34px;
            font-weight: 400;
            color: #222222;
            margin: 0 0 16px 0;
        }
        .restriction-subtitle {
            font-size: 21px;
            color: #4b5563;
            margin: 0 0 32px 0;
            font-weight: 400;
        }
        .link-login {
            color: #d9534f;
            font-weight: 700;
            text-decoration: none !important;
        }
        .link-join {
            color: #1e395b;
            font-weight: 700;
            text-decoration: none !important;
        }

        .alert-review-error {
            background-color: #fee2e2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            padding: 10px 14px;
            border-radius: 4px;
            font-size: 13px;
            margin-bottom: 16px;
            display: none;
        }
    </style>
</head>
<body>

    <?php if (empty($hideWebsiteHeader)): ?>
    <!-- 1. Top White Header Bar -->
    <header class="site-top-header">
        <a href="<?= htmlspecialchars($siteBase) ?>/" class="header-logo-wrap">
            <span class="header-logo-text"><i class="fa fa-dollar-sign" style="font-size: 20px;"></i>Stitch<span>She</span></span>
            <div class="header-tagline">Women Couture Directory</div>
        </a>

        <div class="top-header-right">
            <div class="user-welcome-pill" onclick="window.location.href='<?= htmlspecialchars($siteBase) ?>/account/home.php'">
                <img src="<?= htmlspecialchars($siteBase) ?>/images/default-avatar.png" alt="Avatar">
                <span>Welcome, <?= htmlspecialchars($loggedUserName ?: 'Kavitha') ?> <i class="fa fa-caret-down" style="font-size: 11px; margin-left: 2px;"></i></span>
            </div>
        </div>
    </header>

    <!-- 2. Dark Navy Main Navigation Bar -->
    <nav class="site-main-navbar">
        <ul class="navbar-links-wrapper">
            <li><a href="<?= htmlspecialchars($siteBase) ?>/">Home</a></li>
            <li><a href="<?= htmlspecialchars($siteBase) ?>/categories">Categories</a></li>
            <li><a href="<?= htmlspecialchars($siteBase) ?>/search_results">Search Directory</a></li>
            <li><a href="<?= htmlspecialchars($siteBase) ?>/home.php#blog">Website Blog</a></li>
            <li><a href="<?= htmlspecialchars($siteBase) ?>/home.php#about">About Us</a></li>
            <li><a href="<?= htmlspecialchars($siteBase) ?>/home.php#galleries">Media Galleries</a></li>
            <li><a href="<?= htmlspecialchars($siteBase) ?>/home.php#articles">Articles</a></li>
            <li><a href="<?= htmlspecialchars($siteBase) ?>/home.php#jobs">Job</a></li>
        </ul>
    </nav>
    <?php endif; ?>

    <!-- 3. Top Breadcrumb Strip -->
    <div class="page-breadcrumb-strip">
        <div class="container">
            <a href="<?= htmlspecialchars($siteBase) ?>/">Home</a>
            <span class="sep">/</span>
            <a href="<?= htmlspecialchars($siteBase) ?>/search_results.php?country=<?= urlencode($memberCountry) ?>"><?= htmlspecialchars($memberCountry) ?></a>
            <span class="sep">/</span>
            <a href="<?= htmlspecialchars($siteBase) ?>/search_results.php?state=<?= urlencode($memberState) ?>"><?= htmlspecialchars($memberState) ?></a>
            <span class="sep">/</span>
            <a href="<?= htmlspecialchars($siteBase) ?>/search_results.php?city=<?= urlencode($memberCity) ?>"><?= htmlspecialchars($memberCity) ?></a>
            <span class="sep">/</span>
            <a href="<?= htmlspecialchars($siteBase) ?>/search_results.php?category=<?= urlencode($memberCategory) ?>"><?= htmlspecialchars($memberCategory) ?></a>
            <span class="sep">/</span>
            <a href="<?= htmlspecialchars($profileLink) ?>"><?= htmlspecialchars($memberName) ?></a>
            <span class="sep">/</span>
            <span class="active-crumb">Write A Review</span>
        </div>
    </div>

    <!-- MAIN CONTENT AREA -->
    <?php if ($isReviewRestricted): ?>
        <!-- MEMBERS ONLY RESTRICTION SCREEN -->
        <main class="members-only-restriction-wrapper">
            <div class="members-only-restriction-card">
                <h1 class="restriction-title">This Content Is For Members Only</h1>
                <p class="restriction-subtitle">
                    For access, <a href="<?= htmlspecialchars($siteBase) ?>/login.php" class="link-login">Click to Login <i class="fa fa-sign-in"></i></a> or <a href="<?= htmlspecialchars($siteBase) ?>/checkout" class="link-join">Become a Member</a>
                </p>
                <div class="restriction-btn-wrap">
                    <button type="button" class="btn-back-previous" onclick="window.location.href='<?= htmlspecialchars($profileLink) ?>'">
                        Back to Previous Page
                    </button>
                </div>
            </div>
        </main>
    <?php else: ?>

        <!-- ========================================================
             SCREEN 1: WRITE A REVIEW FORM (Initial view)
             ======================================================== -->
        <div id="screen1_container" style="<?= $showSuccessScreen ? 'display: none;' : '' ?>">
            <main class="review-layout-container">
                <div class="row">
                    
                    <!-- Left Sidebar Column: Avatar, Back to Listing, Share -->
                    <div class="col-xs-12 col-md-4 col-sm-5">
                        
                        <!-- Member Summary Card -->
                        <div class="member-summary-card">
                            <div class="member-avatar-wrap">
                                <img src="<?= htmlspecialchars($memberImage) ?>" alt="<?= htmlspecialchars($memberName) ?>" class="member-avatar-img">
                            </div>
                            <a href="<?= htmlspecialchars($profileLink) ?>" class="btn-back-listing">
                                Back to Listing
                            </a>
                        </div>

                        <!-- Share This Page Card -->
                        <div class="share-page-card">
                            <div class="share-card-title">
                                <i class="fa fa-share-alt"></i> Share This Page
                            </div>
                            <div class="share-buttons-row">
                                <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($writeReviewUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn-social-share btn-share-fb">
                                    <i class="fa-brands fa-facebook-f"></i> Facebook
                                </a>
                                <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode($writeReviewUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn-social-share btn-share-li">
                                    <i class="fa-brands fa-linkedin-in"></i> LinkedIn
                                </a>
                                <a href="https://twitter.com/intent/tweet?url=<?= urlencode($writeReviewUrl) ?>&text=<?= urlencode('Write a review for ' . $memberName) ?>" target="_blank" rel="noopener noreferrer" class="btn-social-share btn-share-x">
                                    <i class="fa-brands fa-x-twitter"></i>
                                </a>
                                <a href="javascript:void(0)" onclick="navigator.clipboard.writeText(window.location.href); alert('Link copied to clipboard!');" class="btn-social-share btn-share-link" title="Copy Link">
                                    <i class="fa fa-link"></i>
                                </a>
                            </div>
                        </div>

                    </div>

                    <!-- Right Column: Write a Review Form -->
                    <div class="col-xs-12 col-md-8 col-sm-7">
                        <div class="review-form-card">
                            
                            <div class="review-form-header">
                                Write a Review for <?= htmlspecialchars($memberName) ?>
                            </div>

                            <div class="review-form-body">
                                
                                <div id="reviewFormErrorAlert" class="alert-review-error"></div>

                                <form id="formWriteReview" method="POST" action="<?= htmlspecialchars($writeReviewUrl) ?>" enctype="multipart/form-data">
                                    <input type="hidden" name="action" value="submit_member_review">
                                    <input type="hidden" name="user_id" value="<?= $memberId ?>">

                                    <!-- 1. Review Title -->
                                    <div class="field-group">
                                        <label class="field-label" for="review_title"><span class="req">*</span> Enter a title for your review</label>
                                        <input type="text" name="review_title" id="review_title" class="review-input-control" placeholder="" required>
                                    </div>

                                    <!-- 2. Review Textarea -->
                                    <div class="field-group">
                                        <label class="field-label" for="review_description"><span class="req">*</span> Enter your review</label>
                                        <textarea name="review_description" id="review_description" class="review-textarea-control" placeholder="Type your message here..." required></textarea>
                                        <div class="text-counters-row">
                                            Words: <span id="wordCount">0</span> &nbsp;&nbsp; Characters: <span id="charCount">0</span>
                                        </div>
                                    </div>

                                    <?php if (empty($hideReviewsRatingOptions)): ?>
                                    <!-- Rate Your Experience (5 is Best) -->
                                    <div class="rate-experience-container" id="rate_experience_section">
                                        <div class="rate-exp-header">
                                            <div class="rate-exp-title">Rate Your Experience (5 is Best)</div>
                                            <div class="rate-exp-numbers">
                                                <span class="rate-exp-num">1</span>
                                                <span class="rate-exp-num">2</span>
                                                <span class="rate-exp-num">3</span>
                                                <span class="rate-exp-num">4</span>
                                                <span class="rate-exp-num">5</span>
                                            </div>
                                        </div>
                                        <div class="rate-exp-body">
                                            <!-- 1. Overall Rating -->
                                            <div class="rate-exp-row">
                                                <div class="rate-exp-label">Overall Rating</div>
                                                <div class="rate-exp-stars" role="radiogroup">
                                                    <input type="radio" id="star_overall_5" name="rating_overall" value="5">
                                                    <label for="star_overall_5"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_overall_4" name="rating_overall" value="4">
                                                    <label for="star_overall_4"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_overall_3" name="rating_overall" value="3">
                                                    <label for="star_overall_3"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_overall_2" name="rating_overall" value="2">
                                                    <label for="star_overall_2"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_overall_1" name="rating_overall" value="1">
                                                    <label for="star_overall_1"><i class="fa fa-star"></i></label>
                                                </div>
                                            </div>
                                            <!-- 2. Service -->
                                            <div class="rate-exp-row">
                                                <div class="rate-exp-label">Service</div>
                                                <div class="rate-exp-stars" role="radiogroup">
                                                    <input type="radio" id="star_service_5" name="rating_service" value="5">
                                                    <label for="star_service_5"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_service_4" name="rating_service" value="4">
                                                    <label for="star_service_4"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_service_3" name="rating_service" value="3">
                                                    <label for="star_service_3"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_service_2" name="rating_service" value="2">
                                                    <label for="star_service_2"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_service_1" name="rating_service" value="1">
                                                    <label for="star_service_1"><i class="fa fa-star"></i></label>
                                                </div>
                                            </div>
                                            <!-- 3. Responsiveness -->
                                            <div class="rate-exp-row">
                                                <div class="rate-exp-label">Responsiveness</div>
                                                <div class="rate-exp-stars" role="radiogroup">
                                                    <input type="radio" id="star_response_5" name="rating_response" value="5">
                                                    <label for="star_response_5"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_response_4" name="rating_response" value="4">
                                                    <label for="star_response_4"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_response_3" name="rating_response" value="3">
                                                    <label for="star_response_3"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_response_2" name="rating_response" value="2">
                                                    <label for="star_response_2"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_response_1" name="rating_response" value="1">
                                                    <label for="star_response_1"><i class="fa fa-star"></i></label>
                                                </div>
                                            </div>
                                            <!-- 4. Expertise -->
                                            <div class="rate-exp-row">
                                                <div class="rate-exp-label">Expertise</div>
                                                <div class="rate-exp-stars" role="radiogroup">
                                                    <input type="radio" id="star_expertise_5" name="rating_expertise" value="5">
                                                    <label for="star_expertise_5"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_expertise_4" name="rating_expertise" value="4">
                                                    <label for="star_expertise_4"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_expertise_3" name="rating_expertise" value="3">
                                                    <label for="star_expertise_3"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_expertise_2" name="rating_expertise" value="2">
                                                    <label for="star_expertise_2"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_expertise_1" name="rating_expertise" value="1">
                                                    <label for="star_expertise_1"><i class="fa fa-star"></i></label>
                                                </div>
                                            </div>
                                            <!-- 5. Results -->
                                            <div class="rate-exp-row">
                                                <div class="rate-exp-label">Results</div>
                                                <div class="rate-exp-stars" role="radiogroup">
                                                    <input type="radio" id="star_results_5" name="rating_results" value="5">
                                                    <label for="star_results_5"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_results_4" name="rating_results" value="4">
                                                    <label for="star_results_4"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_results_3" name="rating_results" value="3">
                                                    <label for="star_results_3"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_results_2" name="rating_results" value="2">
                                                    <label for="star_results_2"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_results_1" name="rating_results" value="1">
                                                    <label for="star_results_1"><i class="fa fa-star"></i></label>
                                                </div>
                                            </div>
                                            <!-- 6. Communication -->
                                            <div class="rate-exp-row">
                                                <div class="rate-exp-label">Communication</div>
                                                <div class="rate-exp-stars" role="radiogroup">
                                                    <input type="radio" id="star_language_5" name="rating_language" value="5">
                                                    <label for="star_language_5"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_language_4" name="rating_language" value="4">
                                                    <label for="star_language_4"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_language_3" name="rating_language" value="3">
                                                    <label for="star_language_3"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_language_2" name="rating_language" value="2">
                                                    <label for="star_language_2"><i class="fa fa-star"></i></label>
                                                    <input type="radio" id="star_language_1" name="rating_language" value="1">
                                                    <label for="star_language_1"><i class="fa fa-star"></i></label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>

                                    <!-- 3. Boutique / Shop Name -->
                                    <div class="field-group">
                                        <label class="field-label" for="review_name"><span class="req">*</span> Boutique / Shop Name</label>
                                        <input type="text" name="review_name" id="review_name" class="review-input-control" value="<?= htmlspecialchars($isMemberLoggedIn ? $loggedUserName : '') ?>" placeholder="" required>
                                    </div>

                                    <!-- 4. Reviewer Email Address -->
                                    <div class="field-group">
                                        <label class="field-label" for="review_email"><span class="req">*</span> Enter Email Address (will not be shown publicly)</label>
                                        <input type="email" name="review_email" id="review_email" class="review-input-control" value="<?= htmlspecialchars($isMemberLoggedIn ? $loggedUserEmail : '') ?>" placeholder="" required>
                                    </div>

                                    <!-- 5. Consent Checkbox Agreement Box -->
                                    <div class="consent-box-container">
                                        <div class="consent-check-item">
                                            <input type="checkbox" name="consent_name" id="consent_name" value="1" required>
                                            <label for="consent_name">
                                                * I understand that the name I choose to enter for this review will be stored, publicly available, and searchable on this website. I understand that I may request that the website remove this information at any time.
                                            </label>
                                        </div>
                                        <div class="consent-check-item">
                                            <input type="checkbox" name="consent_email" id="consent_email" value="1" required>
                                            <label for="consent_email">
                                                * I understand that the email address I enter here will be stored on the website, but will not be publicly visible nor searchable, except for by the Administrators of the website. I understand that I may be contacted at this email address by the Administrator of the website.
                                            </label>
                                        </div>
                                    </div>

                                    <!-- 6. Continue to Next Step Button -->
                                    <button type="button" id="btnContinueToStep2" class="btn-continue-step">
                                        Submit Review
                                    </button>

                                    <!-- Hidden File Input for Review Photos -->
                                    <input type="file" name="photos[]" id="hiddenReviewPhotoInput" accept="image/png,image/jpeg,image/jpg,image/webp" style="display: none;">
                                </form>

                            </div>

                        </div>
                    </div>

                </div>
            </main>
        </div>

        <?php if (!empty($canUploadReviewPhotos)): ?>
        <!-- ========================================================
             SCREEN 2: ADD PHOTOS TO REVIEW? (Yes / No Choice)
             ======================================================== -->
        <div id="screen2_container" class="centered-screen-wrapper" style="display: none;">
            <div class="centered-card-panel">
                <h2 class="centered-card-title">Add Photos To Review?</h2>
                <div class="two-buttons-row">
                    <button type="button" id="btnChoiceYesAddPhotos" class="btn-yes-photos">
                        <i class="fa fa-camera"></i> Yes, Click to Add Photos
                    </button>
                    <button type="button" id="btnChoiceNoSubmit" class="btn-no-photos">
                        No, Submit Without Photos
                    </button>
                </div>
            </div>
        </div>

        <!-- ========================================================
             SCREEN 3: PHOTO UPLOAD & PREVIEW SCREEN
             ======================================================== -->
        <div id="screen3_container" class="centered-screen-wrapper" style="display: none;">
            <div class="centered-card-panel">
                <h2 class="centered-card-title">Add Photos To Review?</h2>
                
                <div class="photo-upload-inner-box">
                    <button type="button" id="btnTriggerPhotoSelect" class="btn-yes-photos">
                        <i class="fa fa-camera"></i> Yes, Click to Add Photos
                    </button>

                    <div id="photoPreviewArea" class="photo-preview-wrap">
                        <img id="imgPreviewThumb" src="" alt="Thumbnail Preview" class="photo-preview-thumb">
                        <button type="button" id="btnClearSelectedImages" class="btn-clear-images">
                            Clear Images
                        </button>
                    </div>
                </div>

                <button type="button" id="btnClickToComplete" class="btn-click-to-complete">
                    Click to Complete &gt;
                </button>
            </div>
        </div>
        <?php endif; ?>

        <!-- ========================================================
             SCREEN 4: REVIEW SUCCESSFULLY SUBMITTED
             ======================================================== -->
        <div id="screen4_container" class="centered-screen-wrapper" style="<?= $showSuccessScreen ? 'display: block;' : 'display: none;' ?>">
            <div class="centered-card-panel">
                <h2 class="centered-card-title" style="font-size: 26px; margin-bottom: 28px;">Your Review Has Been Sent</h2>
                <div>
                    <a href="<?= htmlspecialchars($profileLink) ?>" class="btn-back-previous">
                        « Back To Previous Page
                    </a>
                </div>
            </div>
        </div>

    <?php endif; ?>

    <!-- Website Footer -->
    <?php if (empty($hideWebsiteFooter) && file_exists(__DIR__ . '/footer.php')): ?>
        <!-- Bottom Newsletter Strip -->
        <div class="bottom-newsletter-strip">
            Join Our Newsletter &nbsp;&nbsp;&nbsp;&nbsp;|&nbsp;&nbsp;&nbsp;&nbsp; Click to Subscribe &nbsp;<i class="fa-solid fa-circle-chevron-right"></i>
        </div>
        <?php include __DIR__ . '/footer.php'; ?>
    <?php else: ?>
        <!-- Minimal Dark Footer Strip Matching Live Screenshot -->
        <footer style="background-color: #222222; min-height: 48px; width: 100%; margin-top: 40px;"></footer>
    <?php endif; ?>

    <!-- Floating Chat Widget -->
    <?php if (!empty($hideWebsiteFooter) || !file_exists(__DIR__ . '/footer.php')): ?>
    <div class="floating-chat-bubble-container">
        <div class="floating-chat-pill">Chat with us 👋</div>
        <div class="floating-chat-icon-btn">
            <i class="fa-solid fa-comment"></i>
            <span class="floating-chat-badge">1</span>
        </div>
    </div>
    <?php endif; ?>

    <!-- Client-side Interactive Flow Script -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const canUploadPhotos = <?= !empty($canUploadReviewPhotos) ? 'true' : 'false' ?>;
        const descInput = document.getElementById('review_description');
        const wordCountSpan = document.getElementById('wordCount');
        const charCountSpan = document.getElementById('charCount');
        const fileInput = document.getElementById('hiddenReviewPhotoInput');
        const photoPreviewArea = document.getElementById('photoPreviewArea');
        const imgPreviewThumb = document.getElementById('imgPreviewThumb');
        const form = document.getElementById('formWriteReview');
        const errorAlert = document.getElementById('reviewFormErrorAlert');

        const screen1 = document.getElementById('screen1_container');
        const screen2 = document.getElementById('screen2_container');
        const screen3 = document.getElementById('screen3_container');
        const screen4 = document.getElementById('screen4_container');

        // 1. Word and Character Counter
        if (descInput) {
            descInput.addEventListener('input', function() {
                const text = this.value;
                const trimmed = text.trim();
                const words = trimmed ? trimmed.split(/\s+/).length : 0;
                if (wordCountSpan) wordCountSpan.textContent = words;
                if (charCountSpan) charCountSpan.textContent = text.length;
            });
        }

        // 2. Validate Step 1 and Transition to Step 2 (or Direct Submit if Photos Disabled)
        const btnContinue = document.getElementById('btnContinueToStep2');
        if (btnContinue) {
            btnContinue.addEventListener('click', function() {
                if (errorAlert) {
                    errorAlert.style.display = 'none';
                    errorAlert.textContent = '';
                }

                const title = document.getElementById('review_title').value.trim();
                const desc = document.getElementById('review_description').value.trim();
                const email = document.getElementById('review_email').value.trim();
                const consentName = document.getElementById('consent_name').checked;
                const consentEmail = document.getElementById('consent_email').checked;

                if (!title) {
                    showError('Please enter a title for your review.');
                    document.getElementById('review_title').focus();
                    return;
                }
                if (!desc) {
                    showError('Please enter your review text.');
                    document.getElementById('review_description').focus();
                    return;
                }
                if (!email) {
                    showError('Please enter your email address.');
                    document.getElementById('review_email').focus();
                    return;
                }
                if (!consentName || !consentEmail) {
                    showError('Please accept both consent checkboxes to proceed.');
                    return;
                }

                // If photo uploads are disabled for this plan or user is not logged in, submit directly
                if (!canUploadPhotos) {
                    btnContinue.disabled = true;
                    btnContinue.textContent = 'Submitting...';
                    submitReviewData(false);
                    return;
                }

                // Proceed to Screen 2
                if (screen1) screen1.style.display = 'none';
                if (screen2) screen2.style.display = 'block';
                window.scrollTo({ top: 120, behavior: 'smooth' });
            });
        }

        function showError(msg) {
            if (errorAlert) {
                errorAlert.textContent = msg;
                errorAlert.style.display = 'block';
                errorAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else {
                alert(msg);
            }
        }

        // 3. Screen 2: "No, Submit Without Photos"
        const btnNoSubmit = document.getElementById('btnChoiceNoSubmit');
        if (btnNoSubmit) {
            btnNoSubmit.addEventListener('click', function() {
                this.disabled = true;
                this.textContent = 'Submitting...';
                submitReviewData(false);
            });
        }

        // 4. Screen 2: "Yes, Click to Add Photos" -> Switch to Screen 3
        const btnYesAddPhotos = document.getElementById('btnChoiceYesAddPhotos');
        if (btnYesAddPhotos) {
            btnYesAddPhotos.addEventListener('click', function() {
                screen2.style.display = 'none';
                screen3.style.display = 'block';
                window.scrollTo({ top: 120, behavior: 'smooth' });
            });
        }

        // 5. Screen 3: Trigger file input
        const btnTriggerPhoto = document.getElementById('btnTriggerPhotoSelect');
        if (btnTriggerPhoto && fileInput) {
            btnTriggerPhoto.addEventListener('click', function() {
                fileInput.click();
            });
        }

        // 6. Handle file selection & thumbnail preview
        if (fileInput) {
            fileInput.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    const file = this.files[0];
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        if (imgPreviewThumb) {
                            imgPreviewThumb.src = e.target.result;
                        }
                        if (photoPreviewArea) {
                            photoPreviewArea.style.display = 'block';
                        }
                    };
                    reader.readAsDataURL(file);
                }
            });
        }

        // 7. Clear selected images
        const btnClear = document.getElementById('btnClearSelectedImages');
        if (btnClear && fileInput) {
            btnClear.addEventListener('click', function() {
                fileInput.value = '';
                if (imgPreviewThumb) imgPreviewThumb.src = '';
                if (photoPreviewArea) photoPreviewArea.style.display = 'none';
            });
        }

        // 8. Screen 3: "Click to Complete >"
        const btnComplete = document.getElementById('btnClickToComplete');
        if (btnComplete) {
            btnComplete.addEventListener('click', function() {
                this.disabled = true;
                this.textContent = 'Submitting...';
                submitReviewData(true);
            });
        }

        // 9. Submit review data via AJAX
        function submitReviewData(withPhotos) {
            const formData = new FormData(form);
            formData.set('is_ajax', '1');

            if (!withPhotos && fileInput) {
                // Clear any files if submitting without photos
                formData.delete('photos[]');
            }

            fetch('<?= htmlspecialchars($writeReviewUrl) ?>', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(function(res) {
                return res.json().catch(function() {
                    return { status: 'success' };
                });
            })
            .then(function(data) {
                if (data && data.status === 'error') {
                    alert(data.message || 'Submission failed. Please check your review.');
                    if (btnContinue) {
                        btnContinue.disabled = false;
                        btnContinue.textContent = 'Submit Review';
                    }
                    if (btnNoSubmit) {
                        btnNoSubmit.disabled = false;
                        btnNoSubmit.textContent = 'No, Submit Without Photos';
                    }
                    if (btnComplete) {
                        btnComplete.disabled = false;
                        btnComplete.textContent = 'Click to Complete >';
                    }
                    return;
                }

                // Show Screen 4
                if (screen1) screen1.style.display = 'none';
                if (screen2) screen2.style.display = 'none';
                if (screen3) screen3.style.display = 'none';
                if (screen4) screen4.style.display = 'block';
                window.scrollTo({ top: 120, behavior: 'smooth' });
            })
            .catch(function(err) {
                console.warn('Network notice, fallback to direct submission:', err);
                if (form) form.submit();
            });
        }
    });
    </script>

</body>
</html>
