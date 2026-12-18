<?php
// account/password.php - Member Change Password
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../bd_template_helpers.php';

// Authentication Check: User must be logged in
if (empty($_SESSION['member_logged_in']) || empty($_SESSION['user_id'])) {
    $_SESSION['redirect_to'] = '/account/password.php';
    header('Location: ' . bd_get_site_base_path() . '/login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$pdo = getDbConnection();
$siteBasePath = bd_get_site_base_path();

// Refresh member and membership plan context
$planCtx = $pdo ? bd_get_member_plan_context($userId, $pdo) : [];
$fresh = $planCtx['member'] ?? [];
$plan = $planCtx['plan'] ?? [];
$planName = $planCtx['plan_name'] ?? 'Standard Member';

// Backend Access Control: Validate membership plan "Show Links to Manage Billing Information"
$accessCheck = function_exists('bd_check_account_page_access') 
    ? bd_check_account_page_access('password', $userId, $pdo, $planCtx)
    : ['allowed' => !empty($planCtx['allow_billing_access'])];

if (empty($accessCheck['allowed'])) {
    $_SESSION['account_flash_notice'] = !empty($accessCheck['reason']) 
        ? $accessCheck['reason'] 
        : 'Access to billing and account management is disabled for your membership plan (' . htmlspecialchars($planName) . ').';
    header('Location: ' . $siteBasePath . '/account/home.php');
    exit;
}

// Generate CSRF token if needed
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$successMsg = '';
$errorMsg = '';

// Handle Password Change Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $submittedToken = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals((string)$_SESSION['csrf_token'], $submittedToken)) {
        $errorMsg = 'Security validation failed. Please refresh the page and try again.';
    } else {
        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword     = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $errorMsg = 'All password fields are required.';
        } elseif ($newPassword !== $confirmPassword) {
            $errorMsg = 'The new password and confirmation password do not match.';
        } elseif (strlen($newPassword) < 6) {
            $errorMsg = 'Your new password must be at least 6 characters long.';
        } else {
            // Fetch current password hash from database
            $dbPassword = '';
            if ($pdo) {
                try {
                    $stP = $pdo->prepare("SELECT password FROM users_data WHERE user_id = ? LIMIT 1");
                    $stP->execute([$userId]);
                    $dbPassword = (string)$stP->fetchColumn();
                } catch (\Throwable $e) {}
            }

            // Validate current password (supports standard bcrypt and md5)
            $isValidCurrent = false;
            if ($dbPassword !== '') {
                if (password_verify($currentPassword, $dbPassword)) {
                    $isValidCurrent = true;
                } elseif ($dbPassword === md5($currentPassword)) {
                    $isValidCurrent = true;
                }
            }

            if (!$isValidCurrent) {
                $errorMsg = 'Your current password does not match our records.';
            } else {
                // Securely hash new password
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                try {
                    $updStmt = $pdo->prepare("UPDATE users_data SET password = ? WHERE user_id = ?");
                    $updStmt->execute([$newHash, $userId]);
                    $successMsg = 'Your password has been changed successfully!';
                } catch (\Throwable $e) {
                    $errorMsg = 'Failed to update password. Please try again.';
                }
            }
        }
    }
}

// User details for header & sidebar
$firstName = $fresh['first_name'] ?? ($_SESSION['user_name'] ?? 'Member');
$lastName  = $fresh['last_name'] ?? '';
$fullName  = trim("$firstName $lastName") ?: ($fresh['company'] ?? 'Member');
$userCompany = $fresh['company'] ?? '';
$userFilename = $fresh['filename'] ?? '';

// Avatar resolution
$avatarSrc = '../images/default-avatar.png';
if (!empty($userFilename)) {
    if (file_exists(__DIR__ . '/../pictures/profile/' . $userFilename)) {
        $avatarSrc = '../pictures/profile/' . $userFilename;
    } elseif (file_exists(__DIR__ . '/../photos/display/' . $userFilename)) {
        $avatarSrc = '../photos/display/' . $userFilename;
    } elseif (file_exists(__DIR__ . '/../pictures/profile/profile-user-' . $userId . '.jpg')) {
        $avatarSrc = '../pictures/profile/profile-user-' . $userId . '.jpg';
    }
}

// Member public profile URL
$publicProfileUrl = $siteBasePath . '/profile.php?user_id=' . $userId;
if (!empty($fresh['filename'])) {
    $publicProfileUrl = $siteBasePath . '/' . ltrim((string)$fresh['filename'], '/');
}

// Post counts for sidebar badges
$postCounts = $pdo ? bd_get_member_post_counts($userId, $pdo) : ['by_data_id' => [], 'leads' => 0, 'reviews' => 0, 'favorites' => 0];
$leadCountBadge = (int)($planCtx['lead_count'] ?? $postCounts['leads'] ?? 0);

$hideMainMenu = !empty($planCtx['hide_main_menu']);
$allowAboutTab = !empty($planCtx['allow_about_tab']);
$allowListingDetails = !empty($planCtx['allow_listing_details']);
$allowManageLeads = !empty($planCtx['allow_manage_leads']);
$allowBusinessToolkit = !empty($planCtx['allow_business_toolkit']);
$allowProfileStats = !empty($planCtx['allow_profile_stats']);
$allowManageBilling = !empty($planCtx['allow_manage_billing']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password - StitchShe</title>
    
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&family=Open+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Open Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f7f9fb;
            color: #333333;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        /* Top Header */
        .header-top {
            background: #ffffff;
            border-bottom: 1px solid #e9ecef;
            padding: 12px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .header-logo-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }
        .header-logo-fallback {
            font-family: 'Montserrat', sans-serif;
            font-weight: 800;
            font-size: 22px;
            color: #c0392b;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .header-logo-fallback span {
            color: #192a56;
        }

        /* Header User Dropdown */
        .header-user-menu {
            position: relative;
            display: flex;
            align-items: center;
        }
        .user-dropdown-btn {
            background: #f1f3f5;
            border: 1px solid #dee2e6;
            border-radius: 20px;
            padding: 4px 14px 4px 6px;
            display: flex;
            align-items: center;
            gap: 9px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            color: #333333;
            transition: all 0.15s ease;
        }
        .user-dropdown-btn:hover {
            background: #e9ecef;
        }
        .user-avatar-mini {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #ced4da;
        }
        .user-dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            top: 110%;
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.1);
            min-width: 190px;
            z-index: 1000;
            overflow: hidden;
        }
        .user-dropdown-content.show {
            display: block;
        }
        .dropdown-item-link {
            padding: 9px 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            color: #495057;
            text-decoration: none;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .dropdown-item-link:hover {
            background: #192a56;
            color: #ffffff;
        }

        /* Navy Navigation Bar */
        .nav-bar-main {
            background: #192a56;
            padding: 0 30px;
            display: flex;
            align-items: center;
            gap: 24px;
            overflow-x: auto;
            white-space: nowrap;
        }
        .nav-link-item {
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 600;
            padding: 13px 4px;
            text-decoration: none;
            display: inline-block;
            transition: background 0.15s ease;
            white-space: nowrap;
        }
        .nav-link-item:hover, .nav-link-item.active {
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
        }

        /* Main Dashboard Grid */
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
                padding: 12px 15px;
            }
            .nav-link-item {
                padding: 10px 14px;
                font-size: 12px;
            }
        }

        /* Left Column Cards */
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

        /* Left Sidebar Menu Card */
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
        .menu-row:hover {
            background: #192a56;
            color: #ffffff;
        }
        .menu-row:hover .menu-row-left i,
        .menu-row:hover .menu-caret {
            color: #ffffff;
        }
        .menu-row.active {
            background: #192a56;
            color: #ffffff !important;
        }
        .menu-row.active .menu-row-left i,
        .menu-row.active .menu-caret {
            color: #ffffff !important;
        }
        .menu-row.active .menu-badge {
            background: #ffffff;
            color: #192a56;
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
        .menu-sub-list {
            display: none;
        }
        .menu-sub-list.show {
            display: block;
        }
        .menu-sub-row {
            padding: 9px 18px 9px 44px;
            font-size: 13px;
            color: #555555;
            text-decoration: none;
            display: block;
            border-bottom: 1px solid #edf2f7;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .menu-sub-row:hover {
            background: #edf2f7;
            color: #192a56;
        }

        /* RIGHT CONTENT - CHANGE PASSWORD */
        .content-col {
            width: 100%;
        }

        /* Top Tabs Bar */
        .account-tabs-bar {
            display: flex;
            align-items: flex-end;
            gap: 4px;
            border-bottom: 1px solid #dee2e6;
            margin-bottom: 22px;
        }
        .account-tab-link {
            padding: 9px 18px;
            font-size: 13.5px;
            font-weight: 600;
            color: #495057;
            text-decoration: none;
            background: #f1f3f5;
            border: 1px solid #dee2e6;
            border-bottom: none;
            border-radius: 4px 4px 0 0;
            transition: all 0.15s ease;
            position: relative;
            bottom: -1px;
        }
        .account-tab-link:hover {
            background: #e9ecef;
            color: #192a56;
        }
        .account-tab-link.active {
            background: #ffffff;
            color: #192a56;
            border-color: #dee2e6 #dee2e6 #ffffff #dee2e6;
            padding-top: 10px;
            font-weight: 700;
        }

        /* Password Card */
        .password-content-card {
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 30px 32px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            margin-bottom: 24px;
        }
        .password-card-title {
            font-size: 18px;
            font-weight: 700;
            color: #212529;
            margin-bottom: 22px;
            letter-spacing: -0.2px;
        }

        .form-group-field {
            margin-bottom: 20px;
        }
        .field-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #333333;
            margin-bottom: 7px;
        }
        .field-label span.req {
            color: #c0392b;
        }
        .input-wrap-with-icon {
            position: relative;
            display: flex;
            align-items: center;
        }
        .input-password-field {
            width: 100%;
            padding: 10px 40px 10px 14px;
            font-size: 13.5px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            color: #495057;
            outline: none;
            transition: border-color 0.15s ease;
        }
        .input-password-field:focus {
            border-color: #192a56;
            box-shadow: 0 0 0 2px rgba(25, 42, 86, 0.1);
        }
        .input-lock-icon {
            position: absolute;
            right: 14px;
            color: #333333;
            font-size: 14px;
            pointer-events: none;
        }

        .btn-save-changes {
            width: 100%;
            background: #192a56;
            color: #ffffff !important;
            font-size: 14px;
            font-weight: 600;
            padding: 11px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 10px;
            transition: background 0.15s ease;
        }
        .btn-save-changes:hover {
            background: #121e3f;
        }

        .alert-box {
            padding: 12px 16px;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-box-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        .alert-box-error {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }

        /* Floating Chat Widget */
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
</head>
<body>

    <!-- Top Bar & Main Navigation Bar (Reusable Component) -->
    <?php include_once __DIR__ . '/navbar.php'; ?>

    <!-- Main Container -->
    <main class="dashboard-wrapper">

        <!-- LEFT SIDEBAR -->
        <?php 
        $activeMenu = 'password';
        include __DIR__ . '/member_sidebar.php'; 
        unset($activeMenu);
        ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var accSub = document.getElementById('account_subitems');
            var accHead = document.getElementById('account_menu_header');
            if (accSub && accHead) {
                accSub.style.display = 'block';
                accSub.classList.remove('collapsed');
                accHead.classList.add('active');
                accHead.setAttribute('aria-expanded', 'true');
            }
        });
        </script>

        <!-- RIGHT CONTENT: CHANGE PASSWORD -->
        <section class="content-col">

            <!-- Top Tabs Bar (Visible when plan setting Show Links to Manage Billing is Yes) -->
            <?php if ($allowManageBilling): ?>
            <div class="account-tabs-bar">
                <a href="<?= htmlspecialchars($siteBasePath) ?>/account/billing.php" class="account-tab-link">Billing Information</a>
                <a href="<?= htmlspecialchars($siteBasePath) ?>/account/changelisting.php" class="account-tab-link">Manage Account</a>
                <a href="<?= htmlspecialchars($siteBasePath) ?>/account/password.php" class="account-tab-link active">Change Password</a>
            </div>
            <?php endif; ?>

            <!-- Change Password Card Panel -->
            <div class="password-content-card">
                
                <h2 class="password-card-title">Change Your Password Below</h2>

                <?php if ($successMsg !== ''): ?>
                <div class="alert-box alert-box-success">
                    <i class="fa fa-check-circle"></i> <?= htmlspecialchars($successMsg) ?>
                </div>
                <?php endif; ?>

                <?php if ($errorMsg !== ''): ?>
                <div class="alert-box alert-box-error">
                    <i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($errorMsg) ?>
                </div>
                <?php endif; ?>

                <form method="POST" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>">
                    <input type="hidden" name="action" value="change_password">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$_SESSION['csrf_token']) ?>">

                    <!-- Current Password -->
                    <div class="form-group-field">
                        <label class="field-label" for="current_password"><span class="req">*</span> Current Password</label>
                        <div class="input-wrap-with-icon">
                            <input type="password" id="current_password" name="current_password" class="input-password-field" required autocomplete="current-password">
                            <i class="fa fa-lock input-lock-icon"></i>
                        </div>
                    </div>

                    <!-- New Password -->
                    <div class="form-group-field">
                        <label class="field-label" for="new_password"><span class="req">*</span> New Password</label>
                        <div class="input-wrap-with-icon">
                            <input type="password" id="new_password" name="new_password" class="input-password-field" required autocomplete="new-password">
                            <i class="fa fa-lock input-lock-icon"></i>
                        </div>
                    </div>

                    <!-- Confirm Password -->
                    <div class="form-group-field">
                        <label class="field-label" for="confirm_password"><span class="req">*</span> Confirm Password</label>
                        <div class="input-wrap-with-icon">
                            <input type="password" id="confirm_password" name="confirm_password" class="input-password-field" required autocomplete="new-password">
                            <i class="fa fa-lock input-lock-icon"></i>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="btn-save-changes">Save Changes</button>
                </form>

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
        function toggleSubMenu(id, caretId) {
            const el = document.getElementById(id);
            const caret = document.getElementById(caretId);
            if (el) {
                el.classList.toggle('show');
            }
            if (caret) {
                caret.style.transform = el.classList.contains('show') ? 'rotate(180deg)' : '';
            }
        }

        // Close user dropdown if clicked outside
        window.addEventListener('click', function(e) {
            const btn = document.querySelector('.user-dropdown-btn');
            const drop = document.getElementById('userDropdown');
            if (drop && btn && !btn.contains(e.target) && !drop.contains(e.target)) {
                drop.classList.remove('show');
            }
        });
    </script>
</body>
</html>
