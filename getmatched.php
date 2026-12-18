<?php
// getmatched.php - StitchShe Get Matched Quote Request Page with Dynamic Brilliant Directories Form
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}

require_once __DIR__ . '/config.php';
$pdo = getDbConnection();

// Page-isolated backend category validation for /getmatched POST/AJAX submissions
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (($_POST['action'] ?? '') === 'submit_contact_form' || isset($_POST['lead_email']) || isset($_POST['lead_name']))) {
    $gmTopId = (int)($_POST['top_id'] ?? 0);
    $gmSubId = (int)($_POST['sub_id'] ?? 0);
    $gmCatValid = false;
    if ($gmTopId === 4 && $gmSubId > 0 && $pdo) {
        try {
            $stCatChk = $pdo->prepare("SELECT 1 FROM list_services WHERE service_id = ? AND profession_id = 4 AND (master_id = 0 OR master_id IS NULL) LIMIT 1");
            $stCatChk->execute([$gmSubId]);
            $gmCatValid = (bool)$stCatChk->fetchColumn();
        } catch (\Throwable $e) {}
    }
    if (!$gmCatValid) {
        $gmErrRes = ['status' => 'error', 'message' => 'Please select a valid Business service category.'];
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
               || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($gmErrRes);
            exit;
        }
    }
}

require_once __DIR__ . '/api-contact-form.php';
if (file_exists(__DIR__ . '/bd_template_helpers.php')) {
    require_once __DIR__ . '/bd_template_helpers.php';
}

$siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';

// Authentication context: respect actual session login state
$userId = (int)($_SESSION['user_id'] ?? 0);

// Initial sync on request or if local form_fields is empty
if (isset($_GET['sync']) && $_GET['sync'] === '1') {
    syncContactFormFromBdApi($pdo, 'bootstrap_get_match');
}

// Handle Direct POST Submission
$postMessage = '';
$postStatus = '';
$isSuccess = false;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (($_POST['action'] ?? '') === 'submit_contact_form' || isset($_POST['lead_email']) || isset($_POST['lead_name']))) {
    $gmTopId = (int)($_POST['top_id'] ?? 0);
    $gmSubId = (int)($_POST['sub_id'] ?? 0);
    $gmCatValid = false;
    if ($gmTopId === 4 && $gmSubId > 0 && $pdo) {
        try {
            $stCatChk = $pdo->prepare("SELECT 1 FROM list_services WHERE service_id = ? AND profession_id = 4 AND (master_id = 0 OR master_id IS NULL) LIMIT 1");
            $stCatChk->execute([$gmSubId]);
            $gmCatValid = (bool)$stCatChk->fetchColumn();
        } catch (\Throwable $e) {}
    }
    if (!$gmCatValid) {
        $result = ['status' => 'error', 'message' => 'Please select a valid Business service category.'];
    } else {
        $result = handleDynamicFormSubmission($_POST, $_FILES, $pdo);
    }
    $postStatus = $result['status'] ?? 'error';
    $postMessage = $result['message'] ?? '';
    if ($postStatus === 'success') {
        $isSuccess = true;
    }
    // Return JSON if requested via AJAX
    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
           || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($result);
        exit;
    }
}

// Fetch SEO data from list_seo
$seoTitle = "Get Free Boutique & Tailorl Quotes - StitchShe | Compare Tailoring Prices";
$seoH1 = 'GET QUOTES FROM MEMBERS';
$seoH2 = 'Connect With The Best Matches';
if ($pdo) {
    try {
        $stmtSeo = $pdo->prepare("SELECT title, h1, h2 FROM list_seo WHERE filename = 'getmatched' LIMIT 1");
        $stmtSeo->execute();
        $seoRow = $stmtSeo->fetch(PDO::FETCH_ASSOC);
        if ($seoRow) {
            if (!empty($seoRow['title'])) {
                $seoTitle = str_replace(
                    ['%%%profession%%%', '%%%website_name%%%', '%%Profession~ao%%'],
                    ['Boutique & Tailorl', 'StitchShe', 'Boutique & Tailorl'],
                    $seoRow['title']
                );
            }
            if (!empty($seoRow['h1'])) $seoH1 = $seoRow['h1'];
            if (!empty($seoRow['h2'])) $seoH2 = $seoRow['h2'];
        }
    } catch (\Throwable $e) {}
}

$heroBgImage = $siteBase . '/images/pexel-photo-996329-large.webp';
if (!file_exists(__DIR__ . '/images/pexel-photo-996329-large.webp')) {
    $heroBgImage = 'https://stitchshe.directoryup.com/images/pexel-photo-996329-large.webp';
}
?>
<!DOCTYPE html>
<html lang="en-US" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=2, user-scalable=1">

    <title><?= htmlspecialchars($seoTitle) ?></title>
    <link rel="canonical" href="https://stitchshe.directoryup.com/getmatched">

    <!-- Preconnect & Favicon -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="icon" type="image/webp" href="https://stitchshe.directoryup.com/images/noun-de6eae-photo-9886-small.webp">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 3.4 & Font Awesome -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- jQuery & Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/js/bootstrap.min.js"></script>
    <?php
    $gmMapsApiKey = '';
    if ($pdo) {
        try {
            $stGmKey = $pdo->query("SELECT `result` FROM `website_settings` WHERE `field` = 'google_maps_api_key' LIMIT 1");
            $gmMapsApiKey = trim((string)$stGmKey->fetchColumn());
        } catch (\Throwable $e) {}
    }
    if ($gmMapsApiKey !== ''):
    ?>
    <script src="https://maps.googleapis.com/maps/api/js?key=<?= rawurlencode($gmMapsApiKey) ?>&libraries=places&language=en"></script>
    <?php endif; ?>

    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }
        html, body {
            margin: 0;
            padding: 0;
            background-color: #ffffff;
            color: #1f2937;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 14px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* Hero Banner Section (Pixel-Perfect Match with Screenshot 1) */
        .getmatched-hero-section {
            background-image: url('<?= htmlspecialchars($heroBgImage) ?>');
            background-position: center center;
            background-repeat: no-repeat;
            background-size: cover;
            position: relative;
            width: 100%;
            padding: 58px 15px;
            text-align: center;
            box-sizing: border-box;
        }
        .getmatched-hero-section::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.45);
            z-index: 1;
        }
        .getmatched-hero-section .container {
            position: relative;
            z-index: 2;
            max-width: 1140px;
            margin: 0 auto;
        }
        .hero-subheading {
            color: #ffffff;
            font-size: 15px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin: 0 0 10px 0;
            font-family: 'Inter', sans-serif;
            opacity: 0.95;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
        }
        .hero-main-title {
            color: #ffffff;
            font-size: 40px;
            font-weight: 700;
            margin: 0;
            line-height: 1.25;
            font-family: 'Inter', sans-serif;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.35);
        }

        @media (max-width: 768px) {
            .getmatched-hero-section {
                padding: 40px 15px;
            }
            .hero-subheading {
                font-size: 13px;
                letter-spacing: 0.5px;
            }
            .hero-main-title {
                font-size: 26px;
            }
        }

        /* Main Content Container */
        .getmatched-content-container {
            width: 100%;
            padding: 45px 0 20px 0;
            background-color: #ffffff;
        }
        .getmatched-content-container .container {
            max-width: 1140px;
            margin: 0 auto;
            padding-left: 15px;
            padding-right: 15px;
        }

        /* Two-Column Layout */
        .getmatched-two-col-row {
            display: flex;
            flex-wrap: wrap;
            margin-left: -18px;
            margin-right: -18px;
            align-items: flex-start;
        }
        .getmatched-left-col,
        .getmatched-right-col {
            padding-left: 18px;
            padding-right: 18px;
            box-sizing: border-box;
        }
        .getmatched-left-col {
            width: 50%;
            flex: 0 0 50%;
        }
        .getmatched-right-col {
            width: 50%;
            flex: 0 0 50%;
        }

        @media (max-width: 991px) {
            .getmatched-two-col-row {
                display: block;
                margin-left: -15px;
                margin-right: -15px;
            }
            .getmatched-left-col,
            .getmatched-right-col {
                width: 100%;
                flex: none;
                padding-left: 15px;
                padding-right: 15px;
            }
            .getmatched-right-col {
                margin-top: 40px;
            }
        }

        /* Left Column: Form Card (Pixel-Perfect Match with Screenshot 1) */
        .getquotes-form-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 30px 28px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
            box-sizing: border-box;
        }
        .getquotes-card-title {
            font-size: 22px;
            font-weight: 700;
            color: #111827;
            margin: 0 0 20px 0;
            font-family: 'Inter', sans-serif;
            line-height: 1.3;
        }

        /* Dynamic Form Manager Styles */
        .bd-contact-form {
            width: 100%;
        }
        .bd-contact-form .sidebar-form-label {
            display: block;
            font-size: 13.5px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 6px;
            margin-top: 14px;
            line-height: 1.4;
        }
        .bd-contact-form .sidebar-form-label:first-of-type {
            margin-top: 0;
        }
        .bd-contact-form .sidebar-form-label .req {
            color: #ca1212;
            font-weight: 700;
            margin-right: 2px;
        }
        .bd-contact-form .sidebar-form-input,
        .bd-contact-form .form-control {
            width: 100% !important;
            height: 42px !important;
            padding: 8px 14px !important;
            font-size: 14px !important;
            color: #1f2937 !important;
            background-color: #ffffff !important;
            border: 1px solid #d1d5db !important;
            border-radius: 6px !important;
            box-shadow: none !important;
            transition: border-color 0.15s, box-shadow 0.15s !important;
            box-sizing: border-box !important;
            font-family: inherit !important;
        }
        .bd-contact-form .sidebar-form-input:focus,
        .bd-contact-form .form-control:focus {
            border-color: #192a56 !important;
            outline: none !important;
            box-shadow: 0 0 0 3px rgba(25, 42, 86, 0.12) !important;
        }
        .bd-contact-form .sidebar-form-input::placeholder,
        .bd-contact-form .form-control::placeholder {
            color: #9ca3af !important;
            opacity: 1 !important;
        }
        .bd-contact-form select.sidebar-form-input {
            appearance: auto !important;
            -webkit-appearance: auto !important;
            background-image: none !important;
            cursor: pointer;
        }
        .bd-contact-form .sidebar-form-textarea {
            width: 100% !important;
            min-height: 95px !important;
            padding: 10px 14px !important;
            font-size: 14px !important;
            color: #1f2937 !important;
            border: 1px solid #d1d5db !important;
            border-radius: 6px !important;
            box-sizing: border-box !important;
            transition: border-color 0.15s, box-shadow 0.15s !important;
            font-family: inherit !important;
            resize: vertical !important;
        }
        .bd-contact-form .sidebar-form-textarea:focus {
            border-color: #192a56 !important;
            outline: none !important;
            box-shadow: 0 0 0 3px rgba(25, 42, 86, 0.12) !important;
        }

        /* Map Widget (Matching Screenshot 1 with Center Pin) */
        .sidebar-mini-map-box {
            position: relative;
            width: 100%;
            height: 190px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            overflow: hidden;
            margin-top: 8px;
            margin-bottom: 16px;
            background: #eef2f6;
            box-sizing: border-box;
        }
        .sidebar-mini-map-box iframe {
            width: 100%;
            height: 100%;
            border: none;
            display: block;
        }
        .custom-map-center-pin {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -100%);
            pointer-events: none;
            z-index: 10;
            color: #ca1212;
            font-size: 34px;
            filter: drop-shadow(0 2px 5px rgba(0, 0, 0, 0.35));
        }

        /* Consent Checkbox */
        .bd-contact-form .sidebar-consent-text {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin: 18px 0;
            font-size: 11.5px;
            line-height: 1.5;
            color: #6b7280;
        }
        .bd-contact-form .sidebar-consent-text input[type="checkbox"] {
            margin-top: 3px;
            cursor: pointer;
            flex-shrink: 0;
        }

        /* Submit Button */
        .bd-contact-form .btn-sidebar-submit-msg,
        .bd-contact-form .btn-primary {
            display: block;
            width: 100% !important;
            background-color: #ca1212 !important;
            border: 1px solid #ca1212 !important;
            color: #ffffff !important;
            font-size: 15px !important;
            font-weight: 700 !important;
            padding: 12px 20px !important;
            border-radius: 6px !important;
            cursor: pointer;
            text-align: center;
            transition: background 0.2s, box-shadow 0.2s !important;
            box-shadow: 0 2px 6px rgba(202, 18, 18, 0.25) !important;
            margin-top: 14px;
        }
        .bd-contact-form .btn-sidebar-submit-msg:hover,
        .bd-contact-form .btn-primary:hover {
            background-color: #a80e0e !important;
            border-color: #a80e0e !important;
        }

        /* Right Column: Benefits Section (Pixel-Perfect Match with Screenshot 1) */
        .benefits-block {
            padding: 10px 10px 10px 15px;
        }
        .benefits-title {
            font-size: 24px;
            font-weight: 700;
            color: #111827;
            margin: 5px 0 35px 0;
            font-family: 'Inter', sans-serif;
            text-align: center;
            line-height: 1.3;
        }
        .benefits-list {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }
        .benefit-item {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            font-size: 14px;
            line-height: 1.65;
            color: #374151;
        }
        .benefit-bullet {
            font-size: 16px;
            line-height: 1.6;
            color: #1f2937;
            flex-shrink: 0;
        }
        .benefit-desc {
            flex-grow: 1;
        }
        .benefit-desc strong {
            font-weight: 700;
            color: #111827;
        }

        /* Frequently Asked Questions Section (Pixel-Perfect Match with Screenshot 2) */
        .getmatched-faq-container {
            margin-top: 65px;
            padding-top: 40px;
            border-top: 1px solid #e5e7eb;
        }
        .faq-section-title {
            font-size: 32px;
            font-weight: 700;
            color: #111827;
            text-align: center;
            margin: 0 0 45px 0;
            font-family: 'Inter', sans-serif;
            line-height: 1.25;
        }
        .faq-grid-row {
            display: flex;
            flex-wrap: wrap;
            margin-left: -20px;
            margin-right: -20px;
        }
        .faq-col {
            padding-left: 20px;
            padding-right: 20px;
            box-sizing: border-box;
        }
        .faq-col:nth-child(1) {
            width: 50%;
            flex: 0 0 50%;
        }
        .faq-col:nth-child(2) {
            width: 50%;
            flex: 0 0 50%;
        }

        @media (max-width: 991px) {
            .faq-grid-row {
                display: block;
            }
            .faq-col:nth-child(1),
            .faq-col:nth-child(2) {
                width: 100%;
                flex: none;
            }
        }

        .faq-item {
            margin-bottom: 30px;
        }
        .faq-q-title {
            font-size: 15px;
            font-weight: 700;
            color: #111827;
            margin: 0 0 8px 0;
            line-height: 1.4;
            font-family: 'Inter', sans-serif;
        }
        .faq-a-desc {
            font-size: 13.5px;
            line-height: 1.65;
            color: #4b5563;
            margin: 0;
        }

        /* Newsletter Section (Pixel-Perfect Match with Screenshot 2) */
        .getmatched-newsletter-strip {
            background-color: #edf1f6;
            padding: 28px 15px;
            margin-top: 50px;
            border-top: 1px solid #e2e8f0;
            width: 100%;
            box-sizing: border-box;
        }
        .getmatched-newsletter-strip .container {
            max-width: 1140px;
            margin: 0 auto;
        }
        .newsletter_footer_button {
            display: inline-flex;
            align-items: center;
            background-color: #192a56;
            color: #ffffff !important;
            border-radius: 6px;
            text-decoration: none !important;
            font-size: 14px;
            font-weight: 700;
            box-shadow: 0 2px 8px rgba(25, 42, 86, 0.25);
            transition: background-color 0.2s ease, transform 0.15s ease;
            overflow: hidden;
            border: none;
            cursor: pointer;
        }
        .newsletter_footer_button:hover {
            background-color: #213770;
            transform: translateY(-1px);
        }
        .newsletter_button_left {
            padding: 11px 24px;
            border-right: 1px solid rgba(255, 255, 255, 0.2);
            letter-spacing: 0.2px;
            display: inline-block;
        }
        .newsletter_button_right {
            padding: 11px 24px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            letter-spacing: 0.2px;
        }

        @media (max-width: 767px) {
            .newsletter_footer_button {
                flex-direction: column;
                width: 100%;
                max-width: 320px;
            }
            .newsletter_button_left {
                border-right: none;
                border-bottom: 1px solid rgba(255, 255, 255, 0.2);
                width: 100%;
                padding: 10px;
            }
            .newsletter_button_right {
                width: 100%;
                padding: 10px;
                justify-content: center;
            }
        }

        /* Success Confirmation Screen (Pixel-Perfect Match with Screenshot media_1795095158115_9bc6d5c4.png) */
        .getmatched-success-container {
            width: 100%;
            background-color: #ffffff;
            padding: 68px 15px 95px 15px;
            box-sizing: border-box;
            min-height: 440px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .getmatched-success-container .container {
            max-width: 1140px;
            margin: 0 auto;
            padding-left: 15px;
            padding-right: 15px;
            display: flex;
            justify-content: center;
        }
        .getmatched-success-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 42px 35px 38px 35px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
            box-sizing: border-box;
            width: 100%;
            max-width: 720px;
            text-align: center;
            margin: 0 auto;
        }
        .success-card-title {
            font-size: 32px;
            font-weight: 400;
            color: #1f2937;
            margin: 0 0 28px 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            line-height: 1.3;
            text-align: center;
            letter-spacing: -0.2px;
        }
        .success-card-divider {
            border: 0;
            border-top: 1px solid #e5e7eb;
            margin: 0 0 28px 0;
            width: 100%;
        }
        .success-card-btn-wrap {
            text-align: center;
            margin: 0;
        }
        .btn-back-previous {
            display: inline-block;
            background-color: #212529;
            color: #ffffff !important;
            border: 1px solid #212529;
            border-radius: 6px;
            padding: 10px 26px;
            font-size: 14.5px;
            font-weight: 600;
            cursor: pointer;
            line-height: 1.5;
            text-decoration: none !important;
            transition: background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.06);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .btn-back-previous:hover {
            background-color: #000000;
            border-color: #000000;
            color: #ffffff !important;
            text-decoration: none !important;
        }
        .btn-back-previous:active {
            transform: translateY(1px);
        }
        @media (max-width: 768px) {
            .getmatched-success-container {
                padding: 40px 15px 60px 15px;
                min-height: 350px;
            }
            .getmatched-success-card {
                padding: 30px 20px 26px 20px;
            }
            .success-card-title {
                font-size: 24px;
                margin-bottom: 20px;
            }
            .success-card-divider {
                margin-bottom: 22px;
            }
            .btn-back-previous {
                padding: 9px 20px;
                font-size: 13.5px;
            }
        }
    </style>
</head>
<body>

    <!-- 1. Header / Navbar (Loaded through existing navbar.php) -->
    <?php include __DIR__ . '/navbar.php'; ?>

    <?php if ($isSuccess): ?>
        <!-- SUCCESS CONFIRMATION SCREEN (Pixel-Perfect Match with Screenshot media_1795095158115_9bc6d5c4.png) -->
        <main class="getmatched-success-container" id="getmatchedSuccessContainer">
            <div class="container text-center">
                <div class="getmatched-success-card">
                    <h1 class="success-card-title">Your Message Has Been Sent</h1>
                    <hr class="success-card-divider">
                    <div class="success-card-btn-wrap">
                        <button type="button" class="btn-back-previous" onclick="handleBackToPrevious(event)">
                            &laquo; Back To Previous Page
                        </button>
                    </div>
                </div>
            </div>
        </main>
    <?php else: ?>
        <!-- 2. Hero Section (Pixel-Perfect Match with Screenshot 1) -->
        <section class="getmatched-hero-section" id="getmatchedHeroSection">
            <div class="container text-center">
                <h1 class="hero-subheading"><?= htmlspecialchars($seoH1) ?></h1>
                <h2 class="hero-main-title"><?= htmlspecialchars($seoH2) ?></h2>
            </div>
        </section>

        <!-- 3. Main Content – Two-Column Layout -->
        <main class="getmatched-content-container" id="getmatchedMainContent">
            <div class="container">
                <?php if (!empty($postMessage) && $postStatus === 'error'): ?>
                    <div class="alert alert-danger" style="border-radius:6px; margin-bottom:24px;">
                        <?= htmlspecialchars($postMessage) ?>
                    </div>
                <?php endif; ?>

                <div class="row getmatched-two-col-row">
                    <!-- Left Side: Get Quotes Today Form inside Card -->
                    <div class="col-md-6 col-sm-12 getmatched-left-col">
                        <div class="getquotes-form-card">
                            <h2 class="getquotes-card-title">Get Quotes Today</h2>
                            <div class="getquotes-form-body">
                                <?= renderBdFormShortcode('[form=bootstrap_get_match]', ['pdo' => $pdo, 'theme' => 'sidebar', 'action' => '', 'is_getmatched_page' => true]) ?>
                            </div>
                        </div>
                    </div>

                    <!-- Right Side: The Best Way To Get Quotes -->
                    <div class="col-md-6 col-sm-12 getmatched-right-col">
                        <div class="benefits-block">
                            <h2 class="benefits-title">The Best Way To Get Quotes</h2>
                            <div class="benefits-list">
                                <div class="benefit-item">
                                    <span class="benefit-bullet">&bull;</span>
                                    <div class="benefit-desc">
                                        <strong>Direct Quotes from Verified Boutiques:</strong> Receive custom stitching estimates for bridal blouses, lehengas, gowns, and salwar suits without endless store visits.
                                    </div>
                                </div>
                                <div class="benefit-item">
                                    <span class="benefit-bullet">&bull;</span>
                                    <div class="benefit-desc">
                                        <strong>Tailored to Your Style &amp; Budget:</strong> Share your fabric details, Pinterest design references, and deadline to receive accurate price quotes.
                                    </div>
                                </div>
                                <div class="benefit-item">
                                    <span class="benefit-bullet">&bull;</span>
                                    <div class="benefit-desc">
                                        <strong>100% Free &amp; No Obligation:</strong> Compare rates, portfolios, and turn-around times from multiple master tailors with zero booking fees.
                                    </div>
                                </div>
                                <div class="benefit-item">
                                    <span class="benefit-bullet">&bull;</span>
                                    <div class="benefit-desc">
                                        <strong>Dedicated Fit Guarantee:</strong> Connect with verified artisans who provide doorstep measurement options and guaranteed trial fittings.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. Frequently Asked Questions (Pixel-Perfect Match with Screenshot 2) -->
                <section class="getmatched-faq-container" id="getmatchedFaqSection">
                    <h2 class="faq-section-title">Frequently Asked Questions</h2>
                    <div class="row faq-grid-row">
                        <!-- Left FAQ Column -->
                        <div class="col-md-6 col-sm-12 faq-col">
                            <div class="faq-item">
                                <h4 class="faq-q-title">How does the StitchShe quote matching service work?</h4>
                                <p class="faq-a-desc">Simply submit your garment details, city, and required completion date above. We instantly share your request with top-rated verified boutiques and master tailors in your area, who will reach out to you with personalized quotes.</p>
                            </div>
                            <div class="faq-item">
                                <h4 class="faq-q-title">Can I share design references from Pinterest or Instagram?</h4>
                                <p class="faq-a-desc">Absolutely! You can describe your design reference in the form and share photos or sketches directly with the tailor via WhatsApp to customize your neckline, sleeve pattern, or Aari embroidery.</p>
                            </div>
                        </div>
                        <!-- Right FAQ Column -->
                        <div class="col-md-6 col-sm-12 faq-col">
                            <div class="faq-item">
                                <h4 class="faq-q-title">Is requesting a quote completely free for customers?</h4>
                                <p class="faq-a-desc">Yes, requesting quotes and comparing tailor rate cards on StitchShe is 100% free with absolutely no hidden charges or booking commitments.</p>
                            </div>
                            <div class="faq-item">
                                <h4 class="faq-q-title">How quickly will I receive responses from local tailors?</h4>
                                <p class="faq-a-desc">Most verified boutiques and tailoring studios respond within 2 to 6 business hours with custom pricing estimates and timeline details.</p>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </main>

        <!-- Success Container (Hidden by default, used when submitted via AJAX) -->
        <main class="getmatched-success-container" id="getmatchedSuccessContainer" style="display: none;">
            <div class="container text-center">
                <div class="getmatched-success-card">
                    <h1 class="success-card-title">Your Message Has Been Sent</h1>
                    <hr class="success-card-divider">
                    <div class="success-card-btn-wrap">
                        <button type="button" class="btn-back-previous" onclick="handleBackToPrevious(event)">
                            &laquo; Back To Previous Page
                        </button>
                    </div>
                </div>
            </div>
        </main>
    <?php endif; ?>

    <!-- 5. Newsletter Section (Pixel-Perfect Match with Screenshot 2) -->
    <section class="getmatched-newsletter-strip">
        <div class="container text-center">
            <a href="#" data-toggle="modal" data-target="#newsletter_subscribe_modal" class="newsletter_footer_button">
                <span class="newsletter_button_left">Join Our Newsletter</span>
                <span class="newsletter_button_right">Click to Subscribe &nbsp;<i class="fa fa-chevron-circle-right"></i></span>
            </a>
        </div>
    </section>

    <!-- Newsletter Subscription Modal -->
    <div class="modal fade" id="newsletter_subscribe_modal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-sm">
            <div class="modal-content" style="border-radius:8px; overflow:hidden;">
                <div class="modal-header" style="background:#192a56; color:#ffffff; padding:15px 20px;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#ffffff; opacity:0.9;">&times;</button>
                    <h4 class="modal-title bold" style="margin:0; font-size:17px; color:#ffffff;">Join Our Newsletter</h4>
                </div>
                <div class="modal-body" style="padding:20px;">
                    <p style="font-size:13px; color:#555; margin-bottom:15px;">Stay updated on exclusive designer trends, bespoke blouse motifs, and seasonal tailoring offers.</p>
                    <form id="newsletterModalForm" method="POST" action="api-contact-form.php">
                        <input type="hidden" name="action" value="submit_newsletter">
                        <div class="form-group" style="margin-bottom:14px;">
                            <input type="email" name="email" required placeholder="Enter Email Address" class="form-control" style="height:40px; border-radius:6px; font-size:13.5px;">
                        </div>
                        <button type="submit" class="btn btn-primary btn-block" style="background:#ca1212; border-color:#ca1212; height:40px; font-weight:700; border-radius:6px;">Subscribe Now</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- 5. Footer (Loaded through existing footer.php) -->
    <?php include_once __DIR__ . '/footer.php'; ?>

    <!-- Interactive Location Map & Submission Enhancement Script -->
    <script>
    // Navigation handler for Back To Previous Page button
    function handleBackToPrevious(e) {
        if (e && e.preventDefault) {
            e.preventDefault();
        }
        if (document.referrer && document.referrer !== window.location.href && document.referrer.indexOf('/getmatched') === -1) {
            window.location.href = document.referrer;
        } else if (window.history.length > 1) {
            window.history.back();
        } else {
            window.location.href = '<?= htmlspecialchars($siteBase) ?>/home.php';
        }
    }

    $(document).ready(function() {
        // 1. Relocate mini-map directly underneath Location field to match Screenshot 1
        var $locInput = $('input[name="lead_location"], #field_1345');
        var $mapBox = $('#sidebar-mini-map');
        if ($locInput.length && $mapBox.length) {
            $locInput.after($mapBox);
        }

        // 2. Interactive Google Maps Embed with Pin
        function updateLocationMap(city) {
            if (!city || city.trim() === '') {
                city = 'Delhi, India';
            }
            var q = encodeURIComponent(city.trim());
            var el = document.getElementById('sidebar-mini-map');
            if (el) {
                el.innerHTML = '<iframe width="100%" height="190" frameborder="0" style="border:0;" src="https://maps.google.com/maps?q=' + q + '&t=&z=14&ie=UTF8&iwloc=&output=embed" allowfullscreen loading="lazy"></iframe>' +
                               '<div class="custom-map-center-pin"><i class="fa-solid fa-location-dot"></i></div>';
            }
        }

        var initialCity = $locInput.val() || 'Delhi, India';
        updateLocationMap(initialCity);

        $locInput.on('change blur', function() {
            var val = $(this).val();
            if (val && val.trim().length > 1) {
                updateLocationMap(val);
            }
        });

        // 3. Form Submit Validation & AJAX Handler
        $('#contactForm').on('submit', function(e) {
            var form = this;
            var $btn = $(this).find('#contactSubmitBtn');
            var alertError = document.getElementById('formAlertError');
            var alertErrorText = document.getElementById('formAlertErrorText');
            var alertSuccess = document.getElementById('formAlertSuccess');

            if (alertError) alertError.style.display = 'none';
            if (alertSuccess) alertSuccess.style.display = 'none';

            // Reset field error styles
            var inputs = form.querySelectorAll('.contact-input, .sidebar-form-input, .sidebar-form-textarea');
            inputs.forEach(function(el) {
                el.classList.remove('has-error');
                el.style.borderColor = '';
            });

            var isValid = true;
            var firstInvalid = null;
            var errorMessages = [];

            // Required fields validation
            var requiredFields = form.querySelectorAll('[data-required="1"], [required]');
            requiredFields.forEach(function(field) {
                if (field.disabled) {
                    return;
                }
                if (field.type === 'checkbox') {
                    if (!field.checked) {
                        isValid = false;
                        errorMessages.push('Please check the consent agreement to proceed.');
                        if (!firstInvalid) firstInvalid = field;
                    }
                } else if (field.value.trim() === '') {
                    isValid = false;
                    field.classList.add('has-error');
                    field.style.borderColor = '#ca1212';
                    var labelEl = field.closest('.form-group') ? field.closest('.form-group').querySelector('label') : null;
                    if (!labelEl && field.id) {
                        labelEl = document.querySelector('label[for="' + field.id + '"]');
                    }
                    var fieldLabel = labelEl ? labelEl.textContent.replace('*', '').trim() : (field.getAttribute('name') || 'This field');
                    errorMessages.push('Please fill in "' + fieldLabel + '".');
                    if (!firstInvalid) firstInvalid = field;
                } else if (field.type === 'email') {
                    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(field.value.trim())) {
                        isValid = false;
                        field.classList.add('has-error');
                        field.style.borderColor = '#ca1212';
                        errorMessages.push('Please enter a valid email address.');
                        if (!firstInvalid) firstInvalid = field;
                    }
                }
            });

            var topInput = form.querySelector('input[name="top_id"]:not(:disabled), select[name="top_id"]:not(:disabled)');
            if (!topInput || topInput.value.trim() !== '4') {
                isValid = false;
                errorMessages.push('Please select a valid Business category.');
            }

            if (!isValid) {
                e.preventDefault();
                if (alertError && alertErrorText) {
                    alertErrorText.innerHTML = errorMessages.join('<br>');
                    alertError.style.display = 'block';
                    alertError.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
                if (firstInvalid) firstInvalid.focus();
                return false;
            }

            // AJAX Submission for instant transition to success screen
            e.preventDefault();
            $btn.prop('disabled', true);
            $btn.find('.btn-text').hide();
            $btn.find('.btn-spinner').show();

            var formData = new FormData(form);
            var actionUrl = form.getAttribute('action') || window.location.href;

            fetch(actionUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(function(res) {
                return res.json();
            })
            .then(function(data) {
                if (data && data.status === 'success') {
                    // Hide hero, main form content and FAQ
                    $('#getmatchedHeroSection').hide();
                    $('#getmatchedMainContent').hide();
                    $('#getmatchedFaqSection').hide();

                    // Display success confirmation card
                    var $successContainer = $('#getmatchedSuccessContainer');
                    if ($successContainer.length) {
                        $successContainer.show().css('display', 'flex');
                    }
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else {
                    $btn.prop('disabled', false);
                    $btn.find('.btn-spinner').hide();
                    $btn.find('.btn-text').show();

                    var msg = (data && data.message) ? data.message : 'An error occurred. Please try again.';
                    if (alertError && alertErrorText) {
                        alertErrorText.innerHTML = msg;
                        alertError.style.display = 'block';
                        alertError.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    } else {
                        alert(msg);
                    }
                }
            })
            .catch(function(err) {
                // If fetch fails, fallback to native submit
                form.submit();
            });
        });
    });
    </script>

</body>
</html>
