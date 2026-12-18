<?php
// contact-us.php - StitchShe Contact Us Page with Dynamic Brilliant Directories Form Integration
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api-contact-form.php';
if (file_exists(__DIR__ . '/bd_template_helpers.php')) {
    require_once __DIR__ . '/bd_template_helpers.php';
}

$pdo = getDbConnection();

// Initial sync on request or if local form_fields is empty
if (isset($_GET['sync']) && $_GET['sync'] === '1') {
    syncContactFormFromBdApi($pdo, 'contact_form');
}

// Handle Direct POST Submission (Progressive Enhancement fallback)
$postMessage = '';
$postStatus = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (($_POST['action'] ?? '') === 'submit_contact_form' || isset($_POST['yourname']) || isset($_POST['inquiry_email']))) {
    $result = handleContactFormSubmission($_POST, $pdo);
    $postStatus = $result['status'] ?? 'error';
    $postMessage = $result['message'] ?? '';
}

// Fetch dynamic form settings
$formConfig = getContactFormConfig('contact_form', $pdo);
$siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
$contactPageUrl = rtrim($siteBase, '/') . '/about/contact';
$syncedSuccessMessage = (string)($formConfig['form_success_message'] ?? 'Thank you for contacting us! Your message has been submitted successfully. Our team will get back to you shortly.');
$isPostSuccess = ($postStatus === 'success');
$pageH1 = "We Are Here to Assist You";
$pageSubtitle = "Have questions about an order, boutique onboarding, or need custom fitting advice? Reach out anytime.";
$formCardTitle = "Send Us a Message";
?>
<!DOCTYPE html>
<html lang="en-US" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=2, user-scalable=1">

    <title>Contact Us - StitchShe</title>
    <link rel="canonical" href="https://stitchshe.directoryup.com/about/contact">

    <!-- Fonts: Playfair Display, Inter & Open Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 3.4 & Font Awesome & Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- jQuery & Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/js/bootstrap.min.js"></script>

    <style>
        /* Base Reset & Typography */
        *, *::before, *::after {
            box-sizing: border-box;
        }
        html, body {
            margin: 0;
            padding: 0;
            background-color: #f8fafc;
            color: #1f2937;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 14px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            overflow-x: hidden;
        }

        /* 1. Top Navigation Bar (Dark Navy) */
        .stitchshe-navbar-wrapper {
            background-color: #152238;
            width: 100%;
            height: 48px;
            position: relative;
            z-index: 1000;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        .stitchshe-nav-container {
            max-width: 1200px;
            height: 100%;
            margin: 0 auto;
            padding: 0 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .nav-left-action {
            display: none;
            align-items: center;
        }
        .nav-toggle-btn {
            background: #101a2c;
            border: 1px solid #243452;
            color: #cbd5e1;
            width: 34px;
            height: 34px;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 15px;
            transition: all 0.2s ease;
        }
        .nav-toggle-btn:hover {
            color: #ffffff;
            background: #243452;
        }
        .stitchshe-nav-menu {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 1;
            gap: 4px;
        }
        .stitchshe-nav-menu li {
            position: relative;
        }
        .stitchshe-nav-menu li a {
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 600;
            padding: 14px 16px;
            text-decoration: none;
            display: block;
            transition: color 0.15s ease, background-color 0.15s ease;
            white-space: nowrap;
        }
        .stitchshe-nav-menu li a:hover,
        .stitchshe-nav-menu li.active a {
            color: #ffffff;
            background-color: rgba(255, 255, 255, 0.08);
            border-radius: 4px;
        }
        .mobile-nav-collapse {
            display: none;
            background: #152238;
            padding: 10px 16px;
            border-top: 1px solid #243452;
        }
        .mobile-nav-collapse.in {
            display: block;
        }
        .mobile-nav-collapse ul {
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .mobile-nav-collapse ul li a {
            color: #ffffff;
            font-weight: 600;
            padding: 10px 0;
            display: block;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            text-decoration: none;
        }

        /* 2. Hero Section (Dark Maroon / Deep Wine) */
        .stitchshe-hero-section {
            background-color: #280c1d;
            background: linear-gradient(180deg, #2a0c1e 0%, #240a19 100%);
            padding: 50px 20px 48px;
            text-align: center;
            color: #ffffff;
            border-bottom: 1px solid #3d142c;
        }
        .hero-inner {
            max-width: 820px;
            margin: 0 auto;
        }
        .hero-heading {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 34px;
            font-weight: 700;
            margin: 0 0 12px 0;
            color: #ffffff;
            letter-spacing: -0.3px;
            line-height: 1.25;
        }
        .hero-subtitle {
            font-family: 'Inter', -apple-system, sans-serif;
            font-size: 15px;
            font-weight: 400;
            color: #f1f5f9;
            margin: 0;
            line-height: 1.5;
            opacity: 0.95;
        }

        /* 3. Main Body Container & Grid */
        .contact-page-wrapper {
            padding: 40px 0 80px;
        }
        .contact-container {
            max-width: 1180px;
            margin: 0 auto;
            padding: 0 20px;
        }
        .contact-row {
            display: flex;
            align-items: flex-start;
            gap: 30px;
        }
        .contact-col-left {
            flex: 0 0 58%;
            max-width: 58%;
        }
        .contact-col-right {
            flex: 0 0 calc(42% - 30px);
            max-width: calc(42% - 30px);
        }

        /* 4. Left Column - Contact Form Card */
        .contact-card {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 34px 38px 36px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
        }
        .contact-card-title {
            font-family: 'Inter', -apple-system, sans-serif;
            font-size: 23px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 24px 0;
            line-height: 1.3;
        }
        .contact-form-group {
            margin-bottom: 18px;
        }
        .contact-label {
            font-size: 13.5px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 6px;
            display: block;
        }
        .contact-input {
            width: 100%;
            height: 44px;
            padding: 10px 14px;
            font-size: 14px;
            color: #1e293b;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
            box-shadow: none;
        }
        .contact-input::placeholder {
            color: #94a3b8;
            opacity: 1;
        }
        .contact-input:focus {
            border-color: #152238;
            outline: none;
            box-shadow: 0 0 0 3px rgba(21, 34, 56, 0.1);
        }
        .contact-textarea {
            height: 110px;
            resize: vertical;
            line-height: 1.5;
        }
        .contact-input.has-error {
            border-color: #ef4444 !important;
            background-color: #fef2f2 !important;
        }

        /* Consent Box */
        .contact-consent-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 14px 16px;
            margin: 18px 0 22px 0;
        }
        .consent-checkbox-label {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin: 0;
            cursor: pointer;
            font-weight: normal;
        }
        .consent-checkbox-label input[type="checkbox"] {
            margin-top: 3px;
            width: 15px;
            height: 15px;
            cursor: pointer;
            flex-shrink: 0;
            accent-color: #152238;
        }
        .consent-text {
            font-size: 12px;
            line-height: 1.5;
            color: #475569;
        }

        /* Send Message Button */
        .contact-submit-btn {
            background-color: #152238 !important;
            border: none !important;
            color: #ffffff !important;
            font-size: 15px !important;
            font-weight: 600 !important;
            height: 48px;
            border-radius: 8px !important;
            width: 100%;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.2s ease, transform 0.1s ease;
            box-shadow: 0 2px 4px rgba(21, 34, 56, 0.2);
        }
        .contact-submit-btn:hover {
            background-color: #0d1728 !important;
            transform: translateY(-1px);
        }
        .contact-submit-btn:active {
            transform: translateY(0);
        }
        .contact-submit-btn:disabled {
            background-color: #64748b !important;
            cursor: not-allowed;
            transform: none;
        }

        /* 5. Right Column - Contact Information Widgets */
        .bd-hq-wrapper {
            width: 100%;
            box-sizing: border-box;
        }
        .bd-hq-card {
            background-color: #F2F7F6 !important;
            border: 1px solid #E0ECE9 !important;
            border-radius: 16px !important;
            padding: 24px !important;
            margin-bottom: 20px !important;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
        }
        .bd-hq-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 20px !important;
            font-weight: 700;
            color: #1a1a1a;
            margin-top: 0 !important;
            margin-bottom: 18px !important;
            line-height: 1.3;
        }
        .bd-info-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-bottom: 18px;
        }
        .bd-info-item {
            display: flex;
            align-items: flex-start;
            gap: 14px;
        }
        .bd-icon-circle {
            width: 42px;
            height: 42px;
            min-width: 42px;
            background: #ffffff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
            color: #5A6268;
            margin-top: 2px;
        }
        .bd-icon-circle svg {
            width: 18px;
            height: 18px;
            fill: currentColor;
        }
        .bd-info-content {
            flex: 1;
        }
        .bd-info-label {
            font-weight: 700;
            color: #1f2328;
            font-size: 15px !important;
            margin-bottom: 2px;
            line-height: 1.3;
        }
        .bd-info-text {
            color: #5e6871;
            font-size: 14px !important;
            line-height: 1.45;
            word-break: break-word;
        }

        /* Map Embed */
        .bd-map-container {
            position: relative;
            width: 100%;
            height: 200px;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #d4e3df;
            background: #EFE8E3;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .bd-map-container iframe {
            width: 100%;
            height: 100%;
            border: 0;
            display: block;
        }
        .bd-map-btn {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: #ffffff;
            color: #212529 !important;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12.5px;
            font-weight: 600;
            text-decoration: none !important;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.18);
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
            z-index: 2;
        }
        .bd-map-btn:hover {
            background: #f8f9fa;
            color: #000000 !important;
            transform: translateY(-1px);
        }

        /* Card 2: Quick Question? */
        .bd-question-card {
            background-color: #EEF2F6 !important;
            border: 1px solid #DCE3EA !important;
            border-radius: 16px !important;
            padding: 20px 22px !important;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
        }
        .bd-question-title {
            font-size: 16.5px !important;
            font-weight: 700;
            color: #1a1a1a;
            margin-top: 0;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 7px;
        }
        .bd-question-title svg {
            width: 18px;
            height: 18px;
            fill: #0d6efd;
        }
        .bd-question-desc {
            color: #5e6871;
            font-size: 14px !important;
            line-height: 1.55;
            margin: 0;
        }
        .bd-question-link {
            font-weight: 700;
            color: #1f2328 !important;
            text-decoration: underline !important;
        }
        .bd-question-link:hover {
            color: #0d6efd !important;
        }

        /* 6. Floating Live Chat Widget */
        .floating-chat-container {
            position: fixed;
            bottom: 24px;
            right: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 9999;
            cursor: pointer;
            transition: transform 0.2s ease;
        }
        .floating-chat-container:hover {
            transform: translateY(-2px);
        }
        .floating-chat-pill {
            background: #ffffff;
            color: #1e293b;
            font-size: 13.5px;
            font-weight: 600;
            padding: 8px 14px;
            border-radius: 20px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.12);
            border: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .floating-chat-btn {
            width: 50px;
            height: 50px;
            background: #1d4ed8;
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 16px rgba(29, 78, 216, 0.35);
            position: relative;
            color: #ffffff;
            font-size: 20px;
        }
        .floating-chat-badge {
            position: absolute;
            top: -2px;
            right: -2px;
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

        /* 7. Responsive Breakpoints */
        @media (max-width: 991px) {
            .nav-left-action {
                display: flex;
            }
            .contact-row {
                flex-direction: column;
            }
            .contact-col-left {
                flex: 0 0 100%;
                max-width: 100%;
            }
            .contact-col-right {
                flex: 0 0 100%;
                max-width: 100%;
                margin-top: 10px;
            }
            .stitchshe-nav-menu {
                display: none;
            }
        }

        @media (max-width: 768px) {
            .stitchshe-hero-section {
                padding: 38px 16px 36px;
            }
            .hero-heading {
                font-size: 26px;
            }
            .hero-subtitle {
                font-size: 14px;
            }
            .contact-card {
                padding: 24px 20px;
            }
            .bd-hq-card, .bd-question-card {
                padding: 20px 18px !important;
            }
            .bd-map-container {
                height: 180px;
            }
            .floating-chat-container {
                bottom: 16px;
                right: 16px;
            }
        }

        /* 8. Contact Form Success Screen (Matches Main BD Thank You Card) */
        body.contact-success-active {
            background-color: #ffffff;
        }
        .contact-success-screen {
            display: none;
            width: 100%;
            padding: 12px 16px;
        }
        .contact-success-card {
            max-width: 730px;
            margin: 56px auto 72px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.06);
            padding: 46px 48px 42px;
            text-align: center;
        }
        .contact-success-message {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 27px;
            line-height: 1.42;
            font-weight: 400;
            color: #1f2937;
            margin: 0 0 28px 0;
        }
        .contact-success-divider {
            border: 0;
            border-top: 1px solid #f1f5f9;
            margin: 0 auto 24px;
            width: 100%;
        }
        .contact-success-back-btn {
            display: inline-block;
            background-color: #1f2428;
            color: #ffffff;
            font-size: 14px;
            font-weight: 500;
            padding: 11px 22px;
            border-radius: 7px;
            text-decoration: none;
            border: 1px solid #1f2428;
            transition: background-color 0.15s ease;
        }
        .contact-success-back-btn:hover,
        .contact-success-back-btn:focus {
            background-color: #111827;
            color: #ffffff;
            text-decoration: none;
        }
        @media (max-width: 768px) {
            .contact-success-card {
                margin: 28px auto 40px;
                padding: 30px 22px;
            }
            .contact-success-message {
                font-size: 20px;
                margin-bottom: 22px;
            }
        }
    </style>
</head>
<body<?= $isPostSuccess ? ' class="contact-success-active"' : '' ?>>

    <!-- ========================================== -->
    <!-- 1. TOP NAVIGATION BAR                      -->
    <!-- ========================================== -->
    <header class="stitchshe-navbar-wrapper">
        <div class="stitchshe-nav-container">
            <div class="nav-left-action">
                <button type="button" class="nav-toggle-btn" id="mobileNavToggleBtn" aria-label="Toggle navigation">
                    <i class="fa fa-bars"></i>
                </button>
            </div>
            <ul class="stitchshe-nav-menu">
                <li><a href="home.php">Home</a></li>
                <li><a href="categories.php">Categories</a></li>
                <li><a href="search_results.php">Search Directory</a></li>
                <li><a href="home.php#blog">Website Blog</a></li>
                <li class="active"><a href="contact-us.php">About Us</a></li>
                <li><a href="home.php#galleries">Media Galleries</a></li>
                <li><a href="home.php#articles">Articles</a></li>
                <li><a href="home.php#job">Job</a></li>
            </ul>
        </div>
        <div class="mobile-nav-collapse" id="mobileNavMenu">
            <ul>
                <li><a href="home.php">Home</a></li>
                <li><a href="categories.php">Categories</a></li>
                <li><a href="search_results.php">Search Directory</a></li>
                <li><a href="home.php#blog">Website Blog</a></li>
                <li><a href="contact-us.php">About Us</a></li>
                <li><a href="home.php#galleries">Media Galleries</a></li>
                <li><a href="home.php#articles">Articles</a></li>
                <li><a href="home.php#job">Job</a></li>
            </ul>
        </div>
    </header>

    <!-- ========================================== -->
    <!-- 2. DARK MAROON HERO SECTION                -->
    <!-- ========================================== -->
    <section class="stitchshe-hero-section" id="contactHeroSection"<?= $isPostSuccess ? ' style="display: none;"' : '' ?>>
        <div class="hero-inner">
            <h1 class="hero-heading"><?= htmlspecialchars($pageH1) ?></h1>
            <p class="hero-subtitle"><?= htmlspecialchars($pageSubtitle) ?></p>
        </div>
    </section>

    <!-- ========================================== -->
    <!-- 3. MAIN CONTENT: TWO-COLUMN LAYOUT         -->
    <!-- ========================================== -->
    <main class="contact-page-wrapper">
        <div class="contact-container">
            <div class="contact-success-screen" id="contactSuccessScreen"<?= $isPostSuccess ? ' style="display: block;"' : '' ?>>
                <div class="contact-success-card">
                    <p class="contact-success-message" id="contactSuccessMessage"><?= htmlspecialchars($isPostSuccess && !empty($postMessage) ? $postMessage : $syncedSuccessMessage) ?></p>
                    <hr class="contact-success-divider">
                    <a href="<?= htmlspecialchars($contactPageUrl) ?>" id="backToContactBtn" class="contact-success-back-btn">Back To Previous Page</a>
                </div>
            </div>
            <div class="contact-row" id="contactMainRow"<?= $isPostSuccess ? ' style="display: none;"' : '' ?>>

                <!-- --------------------------------------- -->
                <!-- LEFT SIDE: DYNAMIC BD CONTACT FORM CARD -->
                <!-- --------------------------------------- -->
                <div class="contact-col-left">
                    <div class="contact-card">
                        <h2 class="contact-card-title"><?= htmlspecialchars($formCardTitle) ?></h2>

                        <?php if (!empty($postMessage)): ?>
                            <div class="alert alert-<?= $postStatus === 'success' ? 'success' : 'danger' ?>" style="border-radius:8px; margin-bottom:20px;">
                                <?= $postMessage ?>
                            </div>
                        <?php endif; ?>

                        <!-- DYNAMIC FORM LOADED VIA BRILLIANT DIRECTORIES SHORTCODE: [form=contact_form] -->
                        <?= renderBdFormShortcode('[form=contact_form]', ['action' => 'api-contact-form.php']) ?>
                    </div>
                </div>

                <!-- --------------------------------------- -->
                <!-- RIGHT SIDE: CONTACT INFO & MAP (BD WIDGET) -->
                <!-- --------------------------------------- -->
                <div class="contact-col-right">
                    <div class="bd-hq-wrapper">
                        <?php
                        // Check if contact-rightsection widget is available from data_widgets
                        $renderedWidget = '';
                        if (function_exists('bd_render_widget')) {
                            $renderedWidget = bd_render_widget('contact-rightsection');
                        }

                        if (!empty($renderedWidget)):
                            echo $renderedWidget;
                        else:
                            // Pixel-perfect fallback matching database & screenshot
                            $hqAddress = 'No. 42, G.N. Chetty Road, T. Nagar, Chennai, Tamil Nadu - 600017';
                            $hqEmail   = 'support@stitchshe.com / help@womensclothing.com';
                            $hqPhone   = '+91 98765 43210 (Mon-Sat, 9:30 AM - 7:00 PM)';
                            $hqMapsUrl  = 'https://www.google.com/maps/search/?api=1&query=' . urlencode('StitchShe Headquarters, ' . $hqAddress);
                            $hqEmbedUrl = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3886.862413728639!2d80.2312644758784!3d13.044439013289052!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3a52665a31b43929%3A0xb3514a275f1b203c!2sG.N.Chetty%20Rd%2C%20T.%20Nagar%2C%20Chennai%2C%20Tamil%20Nadu!5e0!3m2!1sen!2sin!4v1728000000000!5m2!1sen!2sin';
                            $plansUrl = '/CloneBD-Site-58413/account.php';
                        ?>
                            <!-- Card 1: Headquarters & Support -->
                            <div class="bd-hq-card">
                                <h4 class="bd-hq-title">Headquarters &amp; Support</h4>

                                <div class="bd-info-list">
                                    <!-- Office Address -->
                                    <div class="bd-info-item">
                                        <div class="bd-icon-circle">
                                            <svg viewBox="0 0 24 24">
                                                <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
                                            </svg>
                                        </div>
                                        <div class="bd-info-content">
                                            <div class="bd-info-label">Office Address</div>
                                            <div class="bd-info-text"><?= htmlspecialchars($hqAddress) ?></div>
                                        </div>
                                    </div>

                                    <!-- Email Support -->
                                    <div class="bd-info-item">
                                        <div class="bd-icon-circle">
                                            <svg viewBox="0 0 24 24">
                                                <path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>
                                            </svg>
                                        </div>
                                        <div class="bd-info-content">
                                            <div class="bd-info-label">Email Support</div>
                                            <div class="bd-info-text"><?= htmlspecialchars($hqEmail) ?></div>
                                        </div>
                                    </div>

                                    <!-- Helpline Phone -->
                                    <div class="bd-info-item">
                                        <div class="bd-icon-circle">
                                            <svg viewBox="0 0 24 24">
                                                <path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/>
                                            </svg>
                                        </div>
                                        <div class="bd-info-content">
                                            <div class="bd-info-label">Helpline Phone</div>
                                            <div class="bd-info-text"><?= htmlspecialchars($hqPhone) ?></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Interactive Map -->
                                <div class="bd-map-container">
                                    <iframe 
                                        title="Headquarters Location Map"
                                        loading="lazy" 
                                        allowfullscreen 
                                        referrerpolicy="no-referrer-when-downgrade"
                                        src="<?= $hqEmbedUrl ?>">
                                    </iframe>
                                    <a href="<?= $hqMapsUrl ?>" target="_blank" rel="noopener noreferrer" class="bd-map-btn" title="Open in Google Maps">
                                        <svg viewBox="0 0 24 24" style="width: 13px; height: 13px; fill: #dc3545;">
                                            <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
                                        </svg>
                                        Open in Google Maps
                                        <svg viewBox="0 0 24 24" style="width: 11px; height: 11px; fill: #6c757d;">
                                            <path d="M19 19H5V5h7V3H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2v-7h-2v7zM14 3v2h3.59l-9.83 9.83 1.41 1.41L19 6.41V10h2V3h-7z"/>
                                        </svg>
                                    </a>
                                </div>
                            </div>

                            <!-- Card 2: Quick Question? -->
                            <div class="bd-question-card">
                                <h5 class="bd-question-title">
                                    <svg viewBox="0 0 24 24">
                                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 16h-2v-2h2v2zm1.07-7.75l-.9.92C12.45 11.9 12 12.5 12 14h-2v-.5c0-1.1.45-2.1 1.17-2.83l1.24-1.26c.37-.36.59-.86.59-1.41 0-1.1-.9-2-2-2s-2 .9-2 2H7c0-2.76 2.24-5 5-5s5 2.24 5 5c0 1.04-.42 1.99-1.07 2.75z"/>
                                    </svg>
                                    Quick Question?
                                </h5>
                                <p class="bd-question-desc">
                                    Are you a boutique looking to list your tailoring services? You can sign up directly through our <a href="<?= $plansUrl ?>" class="bd-question-link">Partner Onboarding Portal</a> in less than 2 minutes.
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <!-- ========================================== -->
    <!-- 4. FLOATING LIVE CHAT PILL                 -->
    <!-- ========================================== -->
    <div class="floating-chat-container" onclick="alert('Hello! How can we assist you today?')" title="Chat with us">
        <div class="floating-chat-pill">
            Chat with us 👋
        </div>
        <div class="floating-chat-btn">
            <i class="bi bi-chat-dots-fill"></i>
            <span class="floating-chat-badge">1</span>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- 5. CLIENT-SIDE VALIDATION & AJAX SYNC JS   -->
    <!-- ========================================== -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Mobile Navigation Toggle
        var navToggleBtn = document.getElementById('mobileNavToggleBtn');
        var mobileNavMenu = document.getElementById('mobileNavMenu');
        if (navToggleBtn && mobileNavMenu) {
            navToggleBtn.addEventListener('click', function() {
                mobileNavMenu.classList.toggle('in');
            });
        }

        // Set origin URL dynamically
        var originInput = document.getElementById('url_origin_input');
        if (originInput) {
            originInput.value = window.location.href;
        }

        // AJAX Form Submission Handler
        var contactForm = document.getElementById('contactForm');
        var submitBtn = document.getElementById('contactSubmitBtn');
        var alertSuccess = document.getElementById('formAlertSuccess');
        var alertError = document.getElementById('formAlertError');
        var alertSuccessText = document.getElementById('formAlertSuccessText');
        var alertErrorText = document.getElementById('formAlertErrorText');

        if (contactForm) {
            contactForm.addEventListener('submit', function(e) {
                e.preventDefault();

                // Reset states
                alertSuccess.style.display = 'none';
                alertError.style.display = 'none';
                var inputs = contactForm.querySelectorAll('.contact-input');
                inputs.forEach(function(el) { el.classList.remove('has-error'); });

                // Client-side required field check
                var isValid = true;
                var firstInvalid = null;
                var errorMessages = [];

                var requiredFields = contactForm.querySelectorAll('[data-required="1"], [required]');
                requiredFields.forEach(function(field) {
                    if (field.type === 'checkbox') {
                        if (!field.checked) {
                            isValid = false;
                            errorMessages.push('Please check the consent box to proceed.');
                            if (!firstInvalid) firstInvalid = field;
                        }
                    } else if (field.value.trim() === '') {
                        isValid = false;
                        field.classList.add('has-error');
                        var labelEl = field.closest('.form-group') ? field.closest('.form-group').querySelector('label') : null;
                        var fieldLabel = labelEl ? labelEl.textContent.replace('*', '').trim() : field.getAttribute('name');
                        errorMessages.push('Please fill in "' + fieldLabel + '".');
                        if (!firstInvalid) firstInvalid = field;
                    } else if (field.type === 'email') {
                        var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                        if (!emailRegex.test(field.value.trim())) {
                            isValid = false;
                            field.classList.add('has-error');
                            errorMessages.push('Please enter a valid email address.');
                            if (!firstInvalid) firstInvalid = field;
                        }
                    }
                });

                // Custom validation rules configured via Form Builder
                var customValInputs = contactForm.querySelectorAll('[data-validate="1"]');
                customValInputs.forEach(function(el) {
                    var v = el.value ? el.value.trim() : '';
                    if (v === '') return; // Empty fields handled by required check if applicable

                    var labelEl = el.closest('.form-group') ? el.closest('.form-group').querySelector('label') : null;
                    var fieldLabel = labelEl ? labelEl.textContent.replace('*', '').trim() : (el.getAttribute('name') || 'Field');

                    // 1. Min/Max Characters
                    var minLen = el.getAttribute('data-val-min-len');
                    var maxLen = el.getAttribute('data-val-max-len');
                    var lenMsg = el.getAttribute('data-val-len-msg');
                    if (minLen !== null && minLen !== '' && v.length < parseInt(minLen, 10)) {
                        isValid = false;
                        el.classList.add('has-error');
                        errorMessages.push(lenMsg || ('Field "' + fieldLabel + '" must be at least ' + minLen + ' characters.'));
                        if (!firstInvalid) firstInvalid = el;
                    } else if (maxLen !== null && maxLen !== '' && v.length > parseInt(maxLen, 10)) {
                        isValid = false;
                        el.classList.add('has-error');
                        errorMessages.push(lenMsg || ('Field "' + fieldLabel + '" cannot exceed ' + maxLen + ' characters.'));
                        if (!firstInvalid) firstInvalid = el;
                    }

                    // 2. Numerical Value Range
                    var minNum = el.getAttribute('data-val-min-num');
                    var maxNum = el.getAttribute('data-val-max-num');
                    var numMsg = el.getAttribute('data-val-num-msg');
                    if ((minNum !== null && minNum !== '') || (maxNum !== null && maxNum !== '')) {
                        var num = parseFloat(v);
                        if (isNaN(num)) {
                            isValid = false;
                            el.classList.add('has-error');
                            errorMessages.push(numMsg || ('Field "' + fieldLabel + '" must be a valid number.'));
                            if (!firstInvalid) firstInvalid = el;
                        } else if (minNum !== null && minNum !== '' && num < parseFloat(minNum)) {
                            isValid = false;
                            el.classList.add('has-error');
                            errorMessages.push(numMsg || ('Value for "' + fieldLabel + '" must be at least ' + minNum + '.'));
                            if (!firstInvalid) firstInvalid = el;
                        } else if (maxNum !== null && maxNum !== '' && num > parseFloat(maxNum)) {
                            isValid = false;
                            el.classList.add('has-error');
                            errorMessages.push(numMsg || ('Value for "' + fieldLabel + '" cannot exceed ' + maxNum + '.'));
                            if (!firstInvalid) firstInvalid = el;
                        }
                    }

                    // 3. Regular Expression
                    var regexStr = el.getAttribute('data-val-regex');
                    var regexMsg = el.getAttribute('data-val-regex-msg');
                    if (regexStr) {
                        try {
                            var reg = new RegExp(regexStr);
                            if (!reg.test(v)) {
                                isValid = false;
                                el.classList.add('has-error');
                                errorMessages.push(regexMsg || ('Field "' + fieldLabel + '" does not match required format.'));
                                if (!firstInvalid) firstInvalid = el;
                            }
                        } catch (err) {}
                    }
                });

                if (!isValid) {
                    alertErrorText.innerHTML = errorMessages.join('<br>');
                    alertError.style.display = 'block';
                    if (firstInvalid) firstInvalid.focus();
                    return;
                }

                // Show loading spinner
                if (submitBtn) {
                    submitBtn.disabled = true;
                    var txtSpan = submitBtn.querySelector('.btn-text');
                    var spnSpan = submitBtn.querySelector('.btn-spinner');
                    if (txtSpan) txtSpan.style.display = 'none';
                    if (spnSpan) spnSpan.style.display = 'inline-block';
                }

                var formData = new FormData(contactForm);

                // Send AJAX request
                var targetUrl = contactForm.getAttribute('action') || 'api-contact-form.php';
                fetch(targetUrl, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'Accept': 'application/json'
                    }
                })
                .then(function(res) {
                    return res.json();
                })
                .then(function(data) {
                    if (data && data.status === 'success') {
                        var heroSection = document.getElementById('contactHeroSection');
                        var mainRow = document.getElementById('contactMainRow');
                        var successScreen = document.getElementById('contactSuccessScreen');
                        var successMessageEl = document.getElementById('contactSuccessMessage');

                        if (successMessageEl && data.message) {
                            successMessageEl.textContent = data.message;
                        }
                        if (heroSection) heroSection.style.display = 'none';
                        if (mainRow) mainRow.style.display = 'none';
                        document.body.classList.add('contact-success-active');
                        if (successScreen) successScreen.style.display = 'block';
                        contactForm.reset();
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    } else {
                        alertErrorText.innerHTML = (data && data.message) ? data.message : 'An error occurred while sending your message. Please try again.';
                        alertError.style.display = 'block';
                        alertError.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                })
                .catch(function(err) {
                    console.error('Submission error:', err);
                    alertErrorText.innerHTML = 'Network error: could not connect to server. Please try again.';
                    alertError.style.display = 'block';
                })
                .finally(function() {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        var txtSpan = submitBtn.querySelector('.btn-text');
                        var spnSpan = submitBtn.querySelector('.btn-spinner');
                        if (txtSpan) txtSpan.style.display = 'inline-block';
                        if (spnSpan) spnSpan.style.display = 'none';
                    }
                });
            });
        }
    });
    </script>
</body>
</html>

