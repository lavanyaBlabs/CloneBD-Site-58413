<?php
// contact.php - Member Specific Public Contact Page (Pixel-Perfect Match to stitchshe.directoryup.com/.../connect)
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api-search.php';
require_once __DIR__ . '/api-contact-form.php';
if (file_exists(__DIR__ . '/bd_template_helpers.php')) {
    require_once __DIR__ . '/bd_template_helpers.php';
}

$pdo = getDbConnection();
$siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';

// 1. Capture requested member identifier (member_slug, filename, id, or user_id)
$rawParam = trim((string)($_GET['member_slug'] ?? $_GET['filename'] ?? $_GET['id'] ?? $_GET['user_id'] ?? ''));

if (empty($rawParam)) {
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
    $relPath = preg_replace('#^/?(CloneBD-Site-58413/)?#i', '', $uriPath);
    $relPath = preg_replace('#/(contact\.php|connect)/?$#i', '', $relPath);
    if (!empty($relPath) && $relPath !== 'contact.php' && $relPath !== 'connect') {
        $rawParam = $relPath;
    }
}

$cleanSlug = trim($rawParam, '/');

// 2. Fetch member from detailed search results or direct DB lookup
$allMembers = getDetailedSearchResults('', '', '', 0);
$member = null;

foreach ($allMembers as $m) {
    $mFile = trim($m['filename'] ?? '', '/');
    if ($cleanSlug !== '' && ($mFile === $cleanSlug || (isset($m['id']) && (string)$m['id'] === $cleanSlug))) {
        $member = $m;
        break;
    }
}

// Fallback search by slug (last segment of path, e.g. farzana-begum)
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
        error_log("DB lookup error in contact.php: " . $e->getMessage());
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
        'category' => $dbUser['profession_name'] ?? 'Boutique & Tailor',
        'city' => $dbUser['city'] ?? '',
        'state' => $dbUser['state_code'] ?? '',
        'country' => $dbUser['country_code'] ?? 'India',
        'location' => implode(', ', $locParts),
        'filename' => $dbUser['filename'] ?? '',
        'image' => $img,
        'lat' => $dbUser['lat'] ?? '',
        'lon' => $dbUser['lon'] ?? '',
        'subscription_id' => (int)($dbUser['subscription_id'] ?? 2)
    ];
}

// Fallback if no member matches: load first available verified member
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
$memberCompany = (string)($member['company'] ?? '');
$memberCategory = (string)($member['category'] ?? 'Bespoke Tailoring');
$memberCity = (string)($member['city'] ?? '');
$memberState = (string)($member['state'] ?? '');
$memberCountry = (string)($member['country'] ?? 'India');
if ($memberCountry === 'IN') $memberCountry = 'India';
$memberLocation = (string)($member['location'] ?? trim($memberCity . ', ' . $memberCountry));
$memberImage = (string)($member['image'] ?? 'https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png');
$memberFilename = ltrim((string)($member['filename'] ?? ''), '/');
$profileLink = $siteBase . '/' . $memberFilename;
$contactCanonicalUrl = $siteBase . '/' . $memberFilename . '/contact.php';

// Coordinates for Map
$memberLat = !empty($member['lat']) ? (float)$member['lat'] : 17.3850;
$memberLng = !empty($member['lon']) ? (float)$member['lon'] : 78.4867;
if (empty($member['lat']) && stripos($memberCity, 'chennai') !== false) {
    $memberLat = 13.0827;
    $memberLng = 80.2707;
}

// 3. Dynamic Categories for "Select Top Category" Dropdown from DB
$categories = [];
try {
    if ($pdo) {
        $catStmt = $pdo->query("SELECT profession_id, name, filename FROM list_professions ORDER BY name ASC");
        $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (\Throwable $e) {
    error_log("Failed to load categories: " . $e->getMessage());
}
if (empty($categories)) {
    $categories = [
        ['profession_id' => 1, 'name' => 'Bespoke Tailorings'],
        ['profession_id' => 2, 'name' => 'Express Alterations'],
        ['profession_id' => 3, 'name' => 'Aari & Zardozi Embroidery'],
        ['profession_id' => 4, 'name' => 'Ready-Made Boutique'],
        ['profession_id' => 5, 'name' => 'Bridal & Haute Couture']
    ];
}

// 4. Handle Direct POST Submission (Fallback for Non-JS requests)
$postSuccessMsg = '';
$postErrorMsg = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (($_POST['action'] ?? '') === 'submit_contact_form' || isset($_POST['name']) || isset($_POST['email']))) {
    $_POST['form_name'] = 'contact_form';
    $_POST['user_id'] = $memberId;
    $_POST['inquiry_user_id'] = $memberId;
    $_POST['yourname'] = $_POST['name'] ?? '';
    $_POST['inquiry_email'] = $_POST['email'] ?? '';
    $_POST['comments'] = $_POST['message'] ?? '';
    $_POST['user_consent'] = !empty($_POST['consent']) ? 1 : 0;
    
    $config = getContactFormConfig('contact_form', $pdo);
    $fields = getContactFormFields('contact_form', $pdo);
    $res = handleFormSubmissionContactUs($_POST, $_FILES, $config, $fields, $pdo);
    if (!empty($res['status']) && $res['status'] === 'success') {
        $postSuccessMsg = $res['message'] ?? 'Thank you! Your message has been sent successfully.';
    } else {
        $postErrorMsg = $res['message'] ?? 'Unable to send message. Please review the form and try again.';
    }
}

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$csrfToken = $_SESSION['csrf_token'];
$isMemberLoggedIn = !empty($_SESSION['member_logged_in']) && !empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0;
$isLoggedIn = $isMemberLoggedIn;

// Fetch member's membership plan & check Protect Contact Page restriction
$memberSubId = (int)($member['subscription_id'] ?? 0);
$memberSub = [];
if ($memberSubId > 0 && function_exists('getSubscription')) {
    $memberSub = getSubscription($memberSubId);
}
$memberRestriction = trim((string)($memberSub['membership_restriction'] ?? '0'));
$mRestrTokens = array_map('trim', explode(',', strtolower($memberRestriction)));
$isContactProtected = in_array('contact_page', $mRestrTokens, true) || in_array('2', $mRestrTokens, true);
$isContactRestricted = $isContactProtected && !$isMemberLoggedIn;
?>
<!DOCTYPE html>
<html lang="en-US" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=2, user-scalable=1">

    <title>Contact <?= htmlspecialchars($memberName) ?> - StitchShe</title>
    <link rel="canonical" href="<?= htmlspecialchars($contactCanonicalUrl) ?>">

    <!-- Google Fonts & Bootstrap 3 & Font Awesome & Bootstrap Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Leaflet Map CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <!-- jQuery & Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/js/bootstrap.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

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
        .site-brand-logo-img {
            max-height: 38px;
            width: auto;
            display: block;
        }
        .top-header-right {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .guest-header-actions {
            display: flex;
            align-items: center;
            gap: 14px;
            font-size: 13px;
        }
        .guest-header-phone {
            color: #64748b;
            font-weight: 600;
        }
        .guest-header-link {
            color: #475569;
            text-decoration: none;
            font-weight: 600;
        }
        .guest-header-link:hover {
            color: #192a56;
            text-decoration: none;
        }
        .btn-guest-join {
            background-color: #192a56;
            color: #ffffff !important;
            font-weight: 700;
            padding: 7px 16px;
            border-radius: 4px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12.5px;
            transition: background 0.2s;
        }
        .btn-guest-join:hover {
            background-color: #111d3d;
            text-decoration: none;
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

        /* 4. Main Two-Column Layout */
        .contact-content-container {
            max-width: 1140px;
            margin: 28px auto 60px auto;
            padding: 0 15px;
        }

        /* Left Side Cards */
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
        .share-card-title i {
            color: #64748b;
        }
        .share-buttons-row {
            display: flex;
            gap: 6px;
            flex-wrap: nowrap;
        }
        .btn-social-share {
            flex: 1;
            padding: 6px 8px;
            border-radius: 4px;
            font-size: 11.5px;
            font-weight: 600;
            color: #ffffff !important;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            border: none;
            transition: opacity 0.2s;
        }
        .btn-social-share:hover {
            opacity: 0.9;
            text-decoration: none;
        }
        .btn-share-fb {
            background-color: #1877f2;
        }
        .btn-share-li {
            background-color: #0077b5;
        }
        .btn-share-x {
            background-color: #000000;
        }

        /* Right Side Form Card */
        .member-contact-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.04);
            overflow: hidden;
        }
        .member-contact-header {
            background-color: #232b38;
            color: #ffffff;
            padding: 14px 22px;
            font-size: 16px;
            font-weight: 700;
            margin: 0;
            letter-spacing: -0.2px;
        }
        .member-contact-body {
            padding: 24px 28px 30px 28px;
        }
        .form-field-group {
            margin-bottom: 18px;
        }
        .form-field-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }
        .form-field-label .req {
            color: #dc2626;
            margin-right: 2px;
            font-weight: 700;
        }
        .contact-form-control {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 9px 12px;
            font-size: 13.5px;
            color: #1e293b;
            background: #ffffff;
            outline: none;
            box-shadow: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .contact-form-control:focus {
            border-color: #192a56;
            box-shadow: 0 0 0 3px rgba(25, 42, 86, 0.12);
        }
        .contact-form-control::placeholder {
            color: #94a3b8;
            font-size: 13px;
        }
        textarea.contact-form-control {
            resize: vertical;
            min-height: 90px;
        }

        /* Map Preview Box */
        .contact-map-preview-wrapper {
            margin-top: 8px;
            margin-bottom: 18px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            overflow: hidden;
            height: 220px;
            position: relative;
            background: #f1f5f9;
        }
        #contactLocationMap {
            width: 100%;
            height: 100%;
        }

        /* Consent Checkbox */
        .consent-checkbox-wrap {
            margin: 20px 0 24px 0;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }
        .consent-checkbox-wrap input[type="checkbox"] {
            margin-top: 3px;
            cursor: pointer;
            width: 15px;
            height: 15px;
            accent-color: #192a56;
        }
        .consent-checkbox-wrap label {
            font-size: 12px;
            color: #475569;
            line-height: 1.5;
            font-weight: 400;
            cursor: pointer;
            margin: 0;
        }

        /* Send Message Submit Button */
        .btn-contact-submit {
            background-color: #192a56;
            border: 1px solid #192a56;
            color: #ffffff;
            font-weight: 700;
            font-size: 14.5px;
            padding: 12px 18px;
            border-radius: 4px;
            width: 100%;
            display: block;
            cursor: pointer;
            transition: background 0.2s;
            text-align: center;
        }
        .btn-contact-submit:hover {
            background-color: #111d3d;
            border-color: #111d3d;
            color: #ffffff;
        }
        .btn-contact-submit:disabled {
            background-color: #64748b;
            border-color: #64748b;
            cursor: not-allowed;
        }

        /* Alerts */
        .contact-alert-box {
            padding: 12px 16px;
            border-radius: 4px;
            font-size: 13.5px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .contact-alert-success {
            background-color: #dcfce7;
            border: 1px solid #bbf7d0;
            color: #15803d;
        }
        .contact-alert-error {
            background-color: #fee2e2;
            border: 1px solid #fecaca;
            color: #b91c1c;
        }

        /* Members Only Restriction Card - Exact Match to Screenshot */
        .members-only-restriction-wrapper {
            background-color: #f8fafc;
            min-height: 480px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px 20px 80px 20px;
            box-sizing: border-box;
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
            box-sizing: border-box;
        }
        .restriction-title {
            font-size: 34px;
            font-weight: 400;
            color: #222222;
            margin: 0 0 16px 0;
            line-height: 1.25;
            font-family: inherit;
        }
        .restriction-subtitle {
            font-size: 21px;
            color: #4b5563;
            margin: 0 0 32px 0;
            font-weight: 400;
            line-height: 1.4;
        }
        .link-login {
            color: #d9534f;
            font-weight: 700;
            text-decoration: none !important;
        }
        .link-login:hover {
            color: #c9302c;
            text-decoration: underline !important;
        }
        .link-join {
            color: #1e395b;
            font-weight: 700;
            text-decoration: none !important;
        }
        .link-join:hover {
            color: #152943;
            text-decoration: underline !important;
        }
        .restriction-btn-wrap {
            margin-top: 10px;
        }
        .btn-back-previous {
            background-color: #2c3e50;
            color: #ffffff !important;
            font-size: 14.5px;
            font-weight: 600;
            padding: 10px 28px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-back-previous:hover {
            background-color: #1a252f;
        }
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

        /* Responsive Layout */
        @media (max-width: 991px) {
            .navbar-links-wrapper {
                flex-wrap: wrap;
                justify-content: center;
            }
            .navbar-links-wrapper li a {
                padding: 10px 12px;
                font-size: 13px;
            }
        }
        @media (max-width: 768px) {
            .member-contact-body {
                padding: 20px 16px;
            }
            .share-buttons-row {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>

    <!-- 1. Top White Header Bar -->
    <header class="site-top-header">
        <div class="top-header-left">
            <a href="<?= $siteBase ?>/home.php">
                <img src="<?= $siteBase ?>/images/logo-1790645318-9085.png" alt="StitchShe" class="site-brand-logo-img" onerror="this.src='https://stitchshe.directoryup.com/images/logo-1790645318-9085.png'">
            </a>
        </div>
        <div class="top-header-right">
            <?php if ($isLoggedIn): ?>
                <?php
                $defaultAvatarUri = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Ccircle cx='32' cy='32' r='32' fill='%23e2e8f0'/%3E%3Ccircle cx='32' cy='24' r='11' fill='%2394a3b8'/%3E%3Cpath d='M12 56c3-11 11-16 20-16s17 5 20 16' fill='%2394a3b8'/%3E%3C/svg%3E";
                $headerProfilePhoto = $defaultAvatarUri;
                if (!empty($_SESSION['user_data']['photo_file'])) {
                    $headerProfilePhoto = $siteBase . '/pictures/profile/' . ltrim($_SESSION['user_data']['photo_file'], '/');
                } elseif (!empty($_SESSION['user_data']['profile_photo'])) {
                    $headerProfilePhoto = $_SESSION['user_data']['profile_photo'];
                }
                $headerUserName = !empty($_SESSION['user_name']) ? $_SESSION['user_name'] : (!empty($_SESSION['user_data']['first_name']) ? $_SESSION['user_data']['first_name'] : 'Member');
                ?>
                <div class="user-welcome-pill" onclick="window.location.href='<?= $siteBase ?>/account/profile.php'">
                    <img src="<?= htmlspecialchars($headerProfilePhoto) ?>" alt="<?= htmlspecialchars($headerUserName) ?>" onerror="this.onerror=null; this.src=&quot;<?= $defaultAvatarUri ?>&quot;;">
                    <span>Welcome, <?= htmlspecialchars($headerUserName) ?></span>
                    <i class="fa fa-chevron-down"></i>
                </div>
            <?php else: ?>
                <div class="guest-header-actions">
                    <span class="guest-header-phone">0687654321</span>
                    <a href="<?= $siteBase ?>/contact-us.php" class="guest-header-link"><i class="fa fa-envelope-o fa-fw"></i> Contact</a>
                    <a href="<?= $siteBase ?>/login.php" class="guest-header-link"><i class="fa fa-sign-in fa-fw"></i> Login</a>
                    <a href="<?= $siteBase ?>/login.php" class="btn-guest-join"><i class="bi bi-plus-circle fa-fw"></i> Boutique & Tailors – Join Today</a>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <!-- 2. Dark Navy Navigation Bar -->
    <?php if (!bd_is_member_main_menu_hidden()): ?>
    <nav class="site-main-navbar">
        <ul class="navbar-links-wrapper">
            <li><a href="<?= $siteBase ?>/home.php">Home</a></li>
            <li><a href="<?= $siteBase ?>/categories.php">Categories</a></li>
            <li><a href="<?= $siteBase ?>/search_results.php">Search Directory</a></li>
            <li><a href="<?= $siteBase ?>/home.php#blog">Website Blog</a></li>
            <li><a href="<?= $siteBase ?>/contact-us.php">About Us</a></li>
            <li><a href="<?= $siteBase ?>/home.php#galleries">Media Galleries</a></li>
            <li><a href="<?= $siteBase ?>/home.php#articles">Articles</a></li>
            <li><a href="<?= $siteBase ?>/home.php#job">Job</a></li>
        </ul>
    </nav>
    <?php endif; ?>

    <?php if (!empty($isContactRestricted)): ?>
    <!-- 3. Members-Only Access Restriction Screen Matching Exact Reference Screenshot -->
    <div class="members-only-restriction-wrapper">
        <div class="members-only-restriction-card">
            <h1 class="restriction-title">This Content Is For Members Only</h1>
            <p class="restriction-subtitle">
                For access, <a href="<?= $siteBase ?>/login.php" class="link-login">Click to Login <i class="fa fa-sign-in"></i></a> or <a href="<?= $siteBase ?>/login.php" class="link-join">Become a Member</a>
            </p>
            <div class="restriction-btn-wrap">
                <button type="button" class="btn-back-previous" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href='<?= $siteBase ?>/home.php'; }">Back to Previous Page</button>
            </div>
        </div>
    </div>

    <!-- Bottom Newsletter Bar Matching Reference Screenshot -->
    <div class="bottom-newsletter-strip">
        Join Our Newsletter &nbsp;&nbsp;&nbsp;&nbsp;|&nbsp;&nbsp;&nbsp;&nbsp; Click to Subscribe &nbsp;<i class="fa-solid fa-circle-chevron-right"></i>
    </div>

    <?php if (file_exists(__DIR__ . '/footer.php')): ?>
        <?php include __DIR__ . '/footer.php'; ?>
    <?php endif; ?>

    <!-- Floating Chat Widget -->
    <div class="floating-chat-bubble-container">
        <div class="floating-chat-pill">Chat with us 👋</div>
        <div class="floating-chat-icon-btn">
            <i class="bi bi-chat-fill"></i>
            <span class="floating-chat-badge">1</span>
        </div>
    </div>
    </body>
    </html>
    <?php exit; ?>
    <?php endif; ?>

    <!-- 3. Top Breadcrumb Matching Live BD Structure -->
    <div class="page-breadcrumb-strip">
        <div class="container" style="max-width: 1140px;">
            <a href="<?= $siteBase ?>/home.php">Home</a>
            <span class="sep">&gt;</span>
            <a href="<?= $siteBase ?>/search_results.php?location_value=<?= urlencode($memberCountry) ?>"><?= htmlspecialchars($memberCountry) ?></a>
            <?php if (!empty($memberState)): ?>
                <span class="sep">&gt;</span>
                <a href="<?= $siteBase ?>/search_results.php?location_value=<?= urlencode($memberState) ?>"><?= htmlspecialchars($memberState) ?></a>
            <?php endif; ?>
            <?php if (!empty($memberCity)): ?>
                <span class="sep">&gt;</span>
                <a href="<?= $siteBase ?>/search_results.php?location_value=<?= urlencode($memberCity) ?>"><?= htmlspecialchars($memberCity) ?></a>
            <?php endif; ?>
            <?php if (!empty($memberCategory)): ?>
                <span class="sep">&gt;</span>
                <a href="<?= $siteBase ?>/search_results.php?q=<?= urlencode($memberCategory) ?>"><?= htmlspecialchars($memberCategory) ?></a>
            <?php endif; ?>
            <span class="sep">&gt;</span>
            <a href="<?= htmlspecialchars($profileLink) ?>"><?= htmlspecialchars($memberName) ?></a>
            <span class="sep">&gt;</span>
            <span class="active-crumb">Send a Message</span>
        </div>
    </div>

    <!-- 4. Main Two-Column Layout -->
    <main class="contact-content-container">
        <div class="row">
            
            <!-- LEFT COLUMN: Member Summary Card & Share This Page -->
            <div class="col-xs-12 col-md-4 col-sm-5">
                
                <!-- Card 1: Avatar & Back to Listing -->
                <div class="member-summary-card">
                    <div class="member-avatar-wrap">
                        <img src="<?= htmlspecialchars($memberImage) ?>" alt="<?= htmlspecialchars($memberName) ?>" class="member-avatar-img">
                    </div>
                    <a href="<?= htmlspecialchars($profileLink) ?>" class="btn-back-listing">
                        Back to Listing
                    </a>
                </div>

                <!-- Card 2: Share This Page -->
                <div class="share-page-card">
                    <div class="share-card-title">
                        <i class="fa fa-share-alt"></i> Share This Page
                    </div>
                    <div class="share-buttons-row">
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($contactCanonicalUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn-social-share btn-share-fb">
                            <i class="fa-brands fa-facebook-f"></i> Facebook
                        </a>
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode($contactCanonicalUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn-social-share btn-share-li">
                            <i class="fa-brands fa-linkedin-in"></i> LinkedIn
                        </a>
                        <a href="https://twitter.com/intent/tweet?url=<?= urlencode($contactCanonicalUrl) ?>&text=<?= urlencode('Contact ' . $memberName) ?>" target="_blank" rel="noopener noreferrer" class="btn-social-share btn-share-x">
                            <i class="fa-brands fa-x-twitter"></i> X
                        </a>
                    </div>
                </div>

            </div>

            <!-- RIGHT COLUMN: Contact Form Card -->
            <div class="col-xs-12 col-md-8 col-sm-7">
                <div class="member-contact-card">
                    
                    <div class="member-contact-header">
                        Contact <?= htmlspecialchars($memberName) ?>
                    </div>

                    <div class="member-contact-body">

                        <!-- Success & Error Alert Messages -->
                        <div id="contactSuccessAlert" class="contact-alert-box contact-alert-success" style="<?= !empty($postSuccessMsg) ? '' : 'display:none;' ?>">
                            <i class="fa fa-check-circle" style="margin-right:6px;"></i> <span id="contactSuccessText"><?= htmlspecialchars($postSuccessMsg ?: 'Thank you! Your message has been sent successfully.') ?></span>
                        </div>
                        <div id="contactErrorAlert" class="contact-alert-box contact-alert-error" style="<?= !empty($postErrorMsg) ? '' : 'display:none;' ?>">
                            <i class="fa fa-exclamation-circle" style="margin-right:6px;"></i> <span id="contactErrorText"><?= htmlspecialchars($postErrorMsg ?: 'Please fill in all required fields.') ?></span>
                        </div>

                        <!-- Contact Form -->
                        <form id="publicMemberContactForm" method="POST" action="<?= $siteBase ?>/api-contact-form.php">
                            <!-- Hidden Parameters -->
                            <input type="hidden" name="action" value="submit_contact_form">
                            <input type="hidden" name="form_name" value="contact_form">
                            <input type="hidden" name="user_id" value="<?= $memberId ?>">
                            <input type="hidden" name="inquiry_user_id" value="<?= $memberId ?>">
                            <input type="hidden" name="utoken" value="<?= $memberId ?>">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                            <input type="hidden" name="url_origin" value="<?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? '') ?>">
                            <input type="hidden" name="subject" value="Contact Inquiry - <?= htmlspecialchars($memberName) ?>">

                            <!-- 1. Name -->
                            <div class="form-field-group">
                                <label class="form-field-label" for="contact_name">Name</label>
                                <input type="text" name="name" id="contact_name" class="contact-form-control" placeholder="Enter Name">
                            </div>

                            <!-- 2. Email -->
                            <div class="form-field-group">
                                <label class="form-field-label" for="contact_email"><span class="req">*</span> Email</label>
                                <input type="email" name="email" id="contact_email" class="contact-form-control" placeholder="Enter Email" required>
                            </div>

                            <!-- 3. Phone Number -->
                            <div class="form-field-group">
                                <label class="form-field-label" for="contact_phone">Phone Number</label>
                                <input type="tel" name="phone" id="contact_phone" class="contact-form-control" placeholder="Phone Number">
                            </div>

                            <!-- 4. Location -->
                            <div class="form-field-group">
                                <label class="form-field-label" for="contact_location"><span class="req">*</span> Location</label>
                                <input type="text" name="location" id="contact_location" class="contact-form-control" placeholder="City or Post Code" value="<?= htmlspecialchars($memberLocation) ?>" required>
                            </div>

                            <!-- 5. Interactive Location Map with Red Pin Marker -->
                            <div class="contact-map-preview-wrapper">
                                <div id="contactLocationMap"></div>
                            </div>

                            <!-- 6. Select Top Category -->
                            <div class="form-field-group">
                                <label class="form-field-label" for="contact_category"><span class="req">*</span> Select Top Category</label>
                                <select name="category" id="contact_category" class="contact-form-control" required>
                                    <option value="">Select an Option</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <?php
                                        $catName = (string)($cat['name'] ?? '');
                                        $isSelected = (strcasecmp($catName, $memberCategory) === 0);
                                        ?>
                                        <option value="<?= htmlspecialchars($catName) ?>" <?= $isSelected ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($catName) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- 7. Message -->
                            <div class="form-field-group">
                                <label class="form-field-label" for="contact_message">Message</label>
                                <textarea name="message" id="contact_message" class="contact-form-control" rows="4" placeholder="Write a message here..."></textarea>
                            </div>

                            <!-- 8. Consent Agreement Checkbox -->
                            <div class="consent-checkbox-wrap">
                                <input type="checkbox" name="consent" id="contact_consent" value="1" required>
                                <input type="hidden" name="user_consent" id="contact_user_consent" value="1">
                                <label for="contact_consent">
                                    <span class="req">*</span> I understand that information I enter will be stored and shared with relevant members of the site and that I may be contacted by these members and/or the admin of the website.
                                </label>
                            </div>

                            <!-- 9. Send Message Button -->
                            <button type="submit" id="btnSubmitContactForm" class="btn-contact-submit">
                                <span class="btn-text">Send Message</span>
                                <span class="btn-spinner" style="display:none;"><i class="fa fa-circle-o-notch fa-spin"></i> Sending...</span>
                            </button>

                        </form>

                    </div>

                </div>
            </div>

        </div>
    </main>

    <!-- JavaScript: Interactive Map & AJAX Form Submission -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // 1. Initialise Leaflet Map with Red Pin Marker
        var lat = <?= json_encode($memberLat) ?>;
        var lng = <?= json_encode($memberLng) ?>;
        var mapContainer = document.getElementById('contactLocationMap');

        if (mapContainer && typeof L !== 'undefined') {
            try {
                var map = L.map('contactLocationMap', {
                    center: [lat, lng],
                    zoom: 14,
                    zoomControl: true,
                    attributionControl: false
                });

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19
                }).addTo(map);

                // Custom Red Pin Marker matching BD Screenshot
                var redPinHtml = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512" width="38" height="50" style="filter: drop-shadow(0px 3px 6px rgba(0,0,0,0.35));"><path fill="#dc2626" d="M172.268 501.67C26.97 291.031 0 269.413 0 192 0 85.961 85.961 0 192 0s192 85.961 192 192c0 77.413-26.97 99.031-172.268 309.67-9.535 13.774-29.93 13.773-39.464 0z"/><circle cx="192" cy="192" r="70" fill="#ffffff"/></svg>';

                var redPinIcon = L.divIcon({
                    className: 'bd-contact-red-pin',
                    html: redPinHtml,
                    iconSize: [38, 50],
                    iconAnchor: [19, 50]
                });

                var marker = L.marker([lat, lng], { icon: redPinIcon }).addTo(map);

                // Fix tile loading if parent is hidden/resized
                setTimeout(function() {
                    map.invalidateSize();
                }, 300);
            } catch (err) {
                console.warn('Map initialization notice:', err);
            }
        }

        // 2. AJAX Form Submission Handler
        var form = document.getElementById('publicMemberContactForm');
        var submitBtn = document.getElementById('btnSubmitContactForm');
        var successAlert = document.getElementById('contactSuccessAlert');
        var errorAlert = document.getElementById('contactErrorAlert');
        var successText = document.getElementById('contactSuccessText');
        var errorText = document.getElementById('contactErrorText');

        if (form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();

                // Client-side validation
                var emailInput = document.getElementById('contact_email');
                var locationInput = document.getElementById('contact_location');
                var categoryInput = document.getElementById('contact_category');
                var consentInput = document.getElementById('contact_consent');

                if (!emailInput.value.trim() || !locationInput.value.trim() || !categoryInput.value || !consentInput.checked) {
                    if (errorAlert && errorText) {
                        errorText.innerText = 'Please fill in all required fields marked with * and accept the consent agreement.';
                        errorAlert.style.display = 'block';
                        if (successAlert) successAlert.style.display = 'none';
                        errorAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                    return;
                }

                // Show spinner
                if (submitBtn) {
                    submitBtn.disabled = true;
                    var txt = submitBtn.querySelector('.btn-text');
                    var spn = submitBtn.querySelector('.btn-spinner');
                    if (txt) txt.style.display = 'none';
                    if (spn) spn.style.display = 'inline-block';
                }

                if (successAlert) successAlert.style.display = 'none';
                if (errorAlert) errorAlert.style.display = 'none';

                var formData = new FormData(form);
                // Also provide aliases expected by api-contact-form.php
                formData.set('yourname', formData.get('name') || '');
                formData.set('inquiry_email', formData.get('email') || '');
                formData.set('comments', formData.get('message') || '');
                formData.set('subject', formData.get('subject') || 'Contact Inquiry - <?= htmlspecialchars($memberName) ?>');
                formData.set('user_consent', '1');

                fetch('<?= $siteBase ?>/api-contact-form.php', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(function(res) {
                    return res.json().catch(function() {
                        return { status: 'error', message: 'Unexpected server response.' };
                    });
                })
                .then(function(data) {
                    if (data && data.status === 'success') {
                        if (successAlert && successText) {
                            successText.innerHTML = data.message || 'Thank you! Your message has been sent successfully.';
                            successAlert.style.display = 'block';
                            successAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                        form.reset();
                    } else {
                        if (errorAlert && errorText) {
                            errorText.innerHTML = (data && data.message) ? data.message : 'Unable to send message. Please try again.';
                            errorAlert.style.display = 'block';
                            errorAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                    }
                })
                .catch(function(err) {
                    console.error('Submission error:', err);
                    if (errorAlert && errorText) {
                        errorText.innerHTML = 'Network error: could not connect to server. Please try again.';
                        errorAlert.style.display = 'block';
                        errorAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                })
                .finally(function() {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        var txt = submitBtn.querySelector('.btn-text');
                        var spn = submitBtn.querySelector('.btn-spinner');
                        if (txt) txt.style.display = 'inline-block';
                        if (spn) spn.style.display = 'none';
                    }
                });
            });
        }
    });
    </script>

</body>
</html>
