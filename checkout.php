<?php
// checkout.php - Brilliant Directories Member Checkout & Signup
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api-contact-form.php';
if (file_exists(__DIR__ . '/bd_template_helpers.php')) {
    require_once __DIR__ . '/bd_template_helpers.php';
}

$pdo = getDbConnection();
$siteBase = bd_get_site_base_path();
$currencySymbol = bd_get_currency_symbol($pdo);

// Seamless Membership Upgrade Flow for Logged-In Members (Only when explicitly requesting an upgrade)
if (!empty($_SESSION['member_logged_in']) && !empty($_SESSION['user_id'])) {
    $isSignupPost = (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') && (
        isset($_POST['whmcs_signup_paid'])
        || isset($_POST['signup_free'])
        || (isset($_POST['action']) && $_POST['action'] === 'submit_contact_form')
        || (isset($_POST['form_name']) && in_array($_POST['form_name'], ['whmcs_signup_paid', 'signup_free'], true))
    );
    $isExplicitUpgrade = isset($_GET['upgrade']) || isset($_GET['from_dashboard']) || (isset($_POST['action']) && $_POST['action'] === 'process_upgrade');

    if (!$isSignupPost && $isExplicitUpgrade) {
        $planParam = trim((string)($_GET['subscription_id'] ?? $_GET['plan'] ?? $_GET['id'] ?? ''));
        if ($planParam !== '') {
            $resolvedSub = bd_resolve_subscription_plan($planParam, $pdo);
            $_GET['plan_id'] = !empty($resolvedSub['subscription_id']) ? (string)$resolvedSub['subscription_id'] : $planParam;
            require __DIR__ . '/account/upgrade.php';
            exit;
        }
    }
}

// Logged-In Frontend Member Guard (strictly frontend member session; never admin session)
$isMemberLoggedIn = !empty($_SESSION['member_logged_in']) && !empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0;
$loggedInMemberName = '';
if ($isMemberLoggedIn) {
    $memberUserId = (int)$_SESSION['user_id'];
    $memberRow = null;
    if ($pdo) {
        try {
            $stmtMember = $pdo->prepare("SELECT company, first_name, last_name, email FROM users_data WHERE user_id = ? LIMIT 1");
            $stmtMember->execute([$memberUserId]);
            $memberRow = $stmtMember->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (\Throwable $e) {
            error_log("Error fetching logged-in member name for checkout guard: " . $e->getMessage());
        }
    }
    if ($memberRow) {
        $loggedInMemberName = trim((string)($memberRow['company'] ?? ''));
        if ($loggedInMemberName === '') {
            $loggedInMemberName = trim(((string)($memberRow['first_name'] ?? '')) . ' ' . ((string)($memberRow['last_name'] ?? '')));
        }
        if ($loggedInMemberName === '') {
            $loggedInMemberName = trim((string)($memberRow['email'] ?? ''));
        }
    }
    if ($loggedInMemberName === '') {
        $loggedInMemberName = trim((string)($_SESSION['user_company'] ?? ''));
    }
    if ($loggedInMemberName === '') {
        $loggedInMemberName = trim((string)($_SESSION['user_name'] ?? ''));
    }
    if ($loggedInMemberName === '') {
        $loggedInMemberName = trim((string)($_SESSION['user_email'] ?? ''));
    }
    if ($loggedInMemberName === '') {
        $loggedInMemberName = 'Member';
    }
}

// 1. Identify Requested Subscription Plan Dynamically (No Hardcoded Plan IDs or Names)
$subParam = trim((string)($_GET['subscription_id'] ?? $_GET['plan'] ?? $_GET['id'] ?? ''));
$subscription = null;
$subscriptionId = 0;

if ($subParam !== '') {
    $subscription = bd_resolve_subscription_plan($subParam, $pdo);
} elseif ($pdo) {
    // When /checkout is opened without an ID, pick first active plan with public signups enabled
    try {
        $stFirst = $pdo->query("SELECT subscription_id FROM subscription_types WHERE COALESCE(sub_active, 0) = 0 ORDER BY subscription_id ASC");
        while ($candId = $stFirst->fetchColumn()) {
            $cand = getSubscription((int)$candId);
            if (!empty($cand['__found']) && (string)($cand['disallow_signups'] ?? '0') !== '1') {
                $subscription = $cand;
                break;
            }
        }
    } catch (\Throwable $e) {
        error_log("Error finding default checkout plan: " . $e->getMessage());
    }
}

$planNotFound = (empty($subscription) || empty($subscription['__found']));
if (!$planNotFound) {
    $subscriptionId = (int)$subscription['subscription_id'];
}

$isArchived = !$planNotFound && ((int)($subscription['sub_active'] ?? 0) !== 0);
$disallowSignups = !$planNotFound && ((string)($subscription['disallow_signups'] ?? '0') === '1');
$signupsBlocked = $planNotFound || $isArchived || $disallowSignups;

$isPaidPlan = !$planNotFound && (
    strtolower((string)($subscription['profile_type'] ?? '')) === 'paid'
    || (float)($subscription['monthly_amount'] ?? 0) > 0
    || (float)($subscription['yearly_amount'] ?? 0) > 0
    || (float)($subscription['initial_amount'] ?? 0) > 0
);
$formName = !$planNotFound ? trim((string)($subscription['signup_form'] ?? '')) : '';
if ($formName === '') {
    $formName = $isPaidPlan ? 'whmcs_signup_paid' : 'signup_free';
}
$formShortcode = '[form=' . $formName . ']';

$subscriptionName = $planNotFound
    ? 'Membership Plan Not Found'
    : trim((string)($subscription['subscription_name'] ?? ('Plan #' . $subscriptionId)));
$isFreePlan = !$isPaidPlan;

// 2. Fetch/Sync form and fields from Brilliant Directories API if requested or empty
if (!$isMemberLoggedIn && !$signupsBlocked) {
    if (isset($_GET['sync']) && $_GET['sync'] === '1') {
        syncContactFormFromBdApi($pdo, $formName);
    } else {
        $fieldsCount = 0;
        if ($pdo) {
            try {
                $stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM form_fields WHERE form_name = ?");
                $stmtCnt->execute([$formName]);
                $fieldsCount = (int)$stmtCnt->fetchColumn();
            } catch (\Throwable $e) {}
        }
        if ($fieldsCount === 0) {
            syncContactFormFromBdApi($pdo, $formName);
        }
    }
} elseif (!$isMemberLoggedIn && $planNotFound && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(404);
}

// 3. Handle Form Submission (POST)
$postMessage = '';
$postStatus = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if ($isMemberLoggedIn) {
        $result = [
            'status'  => 'error',
            'message' => 'You are currently logged in as ' . htmlspecialchars($loggedInMemberName) . '. Please log out before registering a new account.'
        ];
    } elseif ($signupsBlocked) {
        $result = [
            'status'  => 'error',
            'message' => $planNotFound
                ? 'The requested membership plan does not exist.'
                : 'Sign ups are currently disabled for this membership plan.'
        ];
    } else {
        if (empty($_POST['subscription_id']) && $subscriptionId > 0) {
            $_POST['subscription_id'] = $subscriptionId;
        }
        if (empty($_POST['form_name']) && !empty($formName)) {
            $_POST['form_name'] = $formName;
        }
        $result = handleDynamicFormSubmission($_POST, $_FILES, $pdo);
    }
    $postStatus = $result['status'] ?? 'error';
    $postMessage = $result['message'] ?? '';

    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || (isset($_SERVER['HTTP_ACCEPT']) && stripos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
        || isset($_POST['sized']);

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        if ($isMemberLoggedIn) {
            http_response_code(403);
        } elseif ($signupsBlocked) {
            http_response_code($planNotFound ? 404 : 403);
        }
        echo json_encode($result);
        exit;
    }

    if ($isMemberLoggedIn) {
        http_response_code(403);
    }

    if ($postStatus === 'success' && !empty($result['redirect'])) {
        header("Location: " . $result['redirect']);
        exit;
    }
}

// 4. Render Dynamic Form using Configured Signup Shortcode
$renderedFormHtml = '';
if (!$isMemberLoggedIn && !$signupsBlocked) {
    $actionSlug = $subParam !== '' ? $subParam : (string)$subscriptionId;
    $shortcodeContext = [
        'subscription_id' => $subscriptionId,
        'subscription'    => $subscription,
        'action'          => $siteBase . '/checkout/' . rawurlencode($actionSlug),
        'pdo'             => $pdo
    ];
    if (function_exists('bd_process_form_shortcodes')) {
        $renderedFormHtml = bd_process_form_shortcodes($formShortcode, $shortcodeContext);
    } elseif (function_exists('renderBdFormShortcode')) {
        $renderedFormHtml = renderBdFormShortcode($formShortcode, $shortcodeContext);
    }
}

$freeTrialEnabled = !$planNotFound && ((string)($subscription['enable_free_trial'] ?? '0') === '1') && ((int)($subscription['enable_free_trial_period'] ?? 0) > 0);
$freeTrialDays = (int)($subscription['enable_free_trial_period'] ?? 0);
$freeTrialOpt = trim((string)($subscription['enable_free_trial_options'] ?? ''));

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$canonicalUrl = $scheme . '://' . $host . $siteBase . '/checkout/' . rawurlencode($subParam !== '' ? $subParam : (string)$subscriptionId);
$pageTitle = htmlspecialchars($subscriptionName) . ' Account Secure Signup';
?>
<!DOCTYPE html>
<html lang="en-US" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=2, user-scalable=1">
    <title><?= $pageTitle ?></title>

    <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl) ?>">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 3.4 & Font Awesome -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- jQuery & Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/js/bootstrap.min.js"></script>

    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body {
            margin: 0; padding: 0;
            background-color: #f8fafc;
            color: #1f2937;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 14px;
            line-height: 1.5;
        }

        /* Checkout Layout matching Brilliant Directories */
        .checkout-main-container {
            max-width: 1140px;
            margin: 0 auto;
            padding: 30px 15px 60px;
        }
        .checkout-page-body {
            float: none;
            margin-left: auto;
            margin-right: auto;
            max-width: 680px;
        }
        .pagehead.checkout-title {
            text-align: center;
            margin: 20px 0 24px;
        }
        .pagehead.checkout-title h1 {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
        }
        .pagehead.checkout-title .center-block {
            display: block;
        }

        .checkout-page-body .well {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 36px 40px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
            margin-bottom: 40px;
        }

        /* Form Controls & Labels */
        .checkout-page-body label {
            font-weight: 600;
            color: #334155;
            font-size: 13.5px;
            margin-bottom: 6px;
            display: block;
        }
        .checkout-page-body label span.required {
            color: #b94a48;
            font-weight: bold;
        }
        .checkout-page-body .form-control {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            height: 42px;
            padding: 8px 14px;
            font-size: 14px;
            box-shadow: none;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        .checkout-page-body .form-control:focus {
            border-color: #008767;
            box-shadow: 0 0 0 3px rgba(0, 135, 103, 0.15);
            outline: none;
        }
        .checkout-page-body .btn-success {
            background-color: #008767;
            border-color: #008767;
            color: #ffffff;
            font-weight: 600;
            padding: 12px 20px;
            font-size: 16px;
            border-radius: 4px;
            transition: all 0.2s;
        }
        .checkout-page-body .btn-success:hover,
        .checkout-page-body .btn-success:focus {
            background-color: #006c52;
            border-color: #006c52;
            color: #ffffff;
        }

        /* Consent Box */
        .signup-consent-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 16px 18px;
            margin-bottom: 18px;
        }
        .signup-consent-box .checkbox label {
            font-weight: normal;
            color: #475569;
            font-size: 13px;
            line-height: 1.45;
            margin-bottom: 0;
        }

        /* Logged-In Member Notice Card (matches Main BD /checkout) */
        .checkout-logged-in-card {
            background-color: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 36px 40px 38px;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06);
            max-width: 680px;
            margin: 48px auto 60px;
            text-align: center;
        }
        .checkout-logged-in-title {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 28px;
            font-weight: 400;
            color: #1f2937;
            margin: 0 0 22px;
            line-height: 1.3;
        }
        .checkout-logged-in-title strong {
            font-weight: 700;
            color: #111827;
        }
        .checkout-logged-in-divider {
            border: 0;
            border-top: 1px solid #e5e7eb;
            margin: 0 0 26px;
        }
        .checkout-logged-in-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 28px;
            flex-wrap: wrap;
        }
        .checkout-logged-in-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 220px;
            height: 44px;
            padding: 0 28px;
            border-radius: 7px;
            font-size: 14px;
            font-weight: 600;
            color: #ffffff !important;
            text-decoration: none !important;
            transition: background-color 0.15s ease, transform 0.1s ease;
        }
        .checkout-btn-dashboard {
            background-color: #1e2f5c;
        }
        .checkout-btn-dashboard:hover,
        .checkout-btn-dashboard:focus {
            background-color: #162347;
        }
        .checkout-btn-logout {
            background-color: #c53b12;
        }
        .checkout-btn-logout:hover,
        .checkout-btn-logout:focus {
            background-color: #a5300d;
        }
        @media (max-width: 575px) {
            .checkout-logged-in-card {
                padding: 28px 20px 30px;
                margin: 24px auto 40px;
            }
            .checkout-logged-in-title {
                font-size: 22px;
            }
            .checkout-logged-in-actions {
                gap: 12px;
            }
            .checkout-logged-in-btn {
                width: 100%;
                min-width: 0;
            }
        }
    </style>
</head>
<body>

    <!-- Main Checkout Container -->
    <main class="checkout-main-container">
        <?php if ($isMemberLoggedIn): ?>
            <div class="checkout-logged-in-card">
                <h2 class="checkout-logged-in-title">
                    You Are Currently Logged In As <strong><?= htmlspecialchars($loggedInMemberName) ?></strong>
                </h2>
                <hr class="checkout-logged-in-divider">
                <div class="checkout-logged-in-actions">
                    <a href="<?= htmlspecialchars($siteBase . '/account/home') ?>" class="checkout-logged-in-btn checkout-btn-dashboard">
                        Go To Dashboard
                    </a>
                    <a href="<?= htmlspecialchars($siteBase . '/logout') ?>" class="checkout-logged-in-btn checkout-btn-logout">
                        Logout
                    </a>
                </div>
            </div>
        <?php else: ?>
        <!-- Page Title Header -->
        <div class="col-md-offset-2 col-md-8 checkout-page-body">
            <div class="pagehead checkout-title">
                <h1>
                    <small></small> <span class="center-block"><?= htmlspecialchars($subscriptionName) ?></span>
                </h1>
                <div class="clearfix"></div>
            </div>
            <div class="clearfix"></div>
        </div>
        <div class="clearfix"></div>

        <!-- Open Sign Page Body with [form=signup_free] -->
        <div class="col-md-offset-2 col-md-8 checkout-page-body">
            <div class="well">
                <style type="text/css">
                    label span.required { color: #B94A48; }
                    span.help-inline, span.help-block { font-size: .9em; }
                </style>

                <?php if (!empty($postMessage)): ?>
                    <div class="alert alert-<?= $postStatus === 'success' ? 'success' : 'danger' ?>" style="border-radius: 4px; margin-bottom: 20px;">
                        <?= $postMessage ?>
                    </div>
                <?php endif; ?>

                <?php if ($signupsBlocked): ?>
                    <div class="alert alert-warning" style="border-radius: 6px; padding: 18px; margin-bottom: 16px;">
                        <h4 style="margin-top:0; font-weight:700;">
                            <i class="fa fa-ban" style="margin-right:6px;"></i>
                            <?= $planNotFound ? 'Membership Plan Not Found' : 'Sign Ups Disabled' ?>
                        </h4>
                        <p style="margin-bottom: 12px;">
                            <?= $planNotFound
                                ? 'The membership plan requested in the URL was not found in the database.'
                                : 'Public sign ups are currently disabled for ' . htmlspecialchars($subscriptionName) . '.' ?>
                        </p>
                        <a href="<?= htmlspecialchars($siteBase . '/') ?>" class="btn btn-default">Return to Home</a>
                    </div>
                <?php else: ?>
                    <?php if ($freeTrialEnabled): ?>
                        <div class="alert alert-info" style="border-radius: 6px; padding: 12px 16px; margin-bottom: 20px; background:#eff6ff; border-color:#bfdbfe; color:#1e40af;">
                            <i class="fa fa-gift" style="margin-right:6px;"></i>
                            <strong>Free Trial Included:</strong> <?= $freeTrialDays ?>-day free trial
                            <?php if ($freeTrialOpt === 'free_trial_option_no_cc'): ?>
                                (No credit card required)
                            <?php elseif ($freeTrialOpt === 'free_trial_option_cc_required'): ?>
                                (Credit card required, billed after trial)
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Dynamic Signup Form for Membership Plan #<?= (int)$subscriptionId ?> -->
                    <?= $renderedFormHtml ?>
                <?php endif; ?>

                <div class="clearfix"></div>
                <div id="notification" class="alert alert-warning hidden"></div>
            </div>
        </div>
        <!-- Close Sign Page Body -->
        <div class="clearfix clearfix-lg"></div>
        <?php endif; ?>
    </main>

    <!-- Global Footer -->
    <?php
    if (file_exists(__DIR__ . '/footer.php')) {
        include __DIR__ . '/footer.php';
    }
    ?>

</body>
</html>

