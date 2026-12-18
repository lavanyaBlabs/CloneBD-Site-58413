<?php
/**
 * StitchShe Administration - Membership Plans & Membership Plan Edit
 * File: membershipLevels.php
 * 100% Dynamic MySQL + Brilliant Directories Two-Way Synchronization Engine
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api-membership-plans.php';

requireAdminSession();

$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/CloneBD-Site-58413/membershipLevels.php')), '/');
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$siteBasePath = $scriptDir;
$siteOrigin = $scheme . '://' . $host . $siteBasePath;
$csrfToken = (string)($_SESSION['csrf_token'] ?? '');

$pdo = getDbConnection();
$options = [];
$plans = [];
$dbError = '';

if ($pdo) {
    if (!empty($_GET['sync']) || !empty($_GET['refresh'])) {
        mp_sync_from_bd($pdo);
    }
    $plans = mp_get_all_plans_ui($pdo, $options);
} else {
    $dbError = 'Localhost MySQL database connection is currently unavailable.';
    $options = [
        'currency_symbol' => '$',
        'signup_forms'    => [],
        'contact_forms'   => [],
        'listing_forms'   => [],
        'about_forms'     => [],
        'email_templates' => [],
        'widgets'         => [],
        'custom_widgets'  => [],
        'menus'           => [],
        'professions'     => [],
        'sidebars'        => [],
        'post_types'      => [],
    ];
}

$currencySymbol = (string)($options['currency_symbol'] ?? '$');
$currEsc = htmlspecialchars($currencySymbol, ENT_QUOTES, 'UTF-8');

// Initial request view
$initialAction = $_GET['action'] ?? 'list';
$initialId = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($initialAction === 'edit' && $initialId === 0 && !empty($plans)) {
    $initialId = (int)($plans[0]['id'] ?? 0);
}

// Handle direct POST update to membershipLevels.php if invoked without AJAX
if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST' && (!empty($_POST['subscription_id']) || !empty($_POST['id']) || !empty($_POST['name']))) {
    mp_save_plan_two_way($pdo, $_POST);
    $plans = mp_get_all_plans_ui($pdo, $options);
}

$initialPlan = null;
if ($initialId > 0 && !empty($plans)) {
    foreach ($plans as $p) {
        if ((int)($p['id'] ?? 0) === $initialId) {
            $initialPlan = $p;
            break;
        }
    }
}
$initFreeTrialOpt = trim((string)($initialPlan['enable_free_trial_options'] ?? 'free_trial_option_cc_no_authorize')) ?: 'free_trial_option_cc_no_authorize';
$initPromoSignup = strtolower(trim((string)($initialPlan['show_promo_code_signup'] ?? $initialPlan['coupon_code_position'] ?? 'left')));
$initPromoUpgrade = strtolower(trim((string)($initialPlan['show_promo_code_upgrade'] ?? $initialPlan['promo_code_position'] ?? 'left')));
$initShowSummarySignup = in_array(strtolower(trim((string)($initialPlan['show_order_summary_signup'] ?? 'yes'))), ['1', 'yes', 'true'], true) ? 'yes' : 'no';
$initShowSummaryUpgrade = in_array(strtolower(trim((string)($initialPlan['show_order_summary_upgrade'] ?? 'yes'))), ['1', 'yes', 'true'], true) ? 'yes' : 'no';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken ?? '') ?>">
    <title>StitchShe Administration - Membership Plans</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Custom Dedicated Stylesheet -->
    <link rel="stylesheet" href="membershipLevels.css">
    <style id="mp-post-popover-styles">
        .mp-post-btn-trigger {
            cursor: pointer;
            transition: background-color 0.12s ease, border-color 0.12s ease;
        }
        .mp-post-btn-trigger:hover,
        .mp-post-btn-trigger.is-pop-open {
            background-color: #f3f6fa;
            border-color: #b8c4d4;
        }
        .mp-post-popover {
            position: fixed;
            display: none;
            width: 248px;
            max-width: calc(100vw - 16px);
            background: #ffffff;
            border: 1px solid #d5dbe3;
            border-radius: 4px;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.15), 0 2px 6px rgba(15, 23, 42, 0.08);
            padding: 8px;
            z-index: 100000;
            pointer-events: auto;
        }
        .mp-post-popover.is-open {
            display: block;
        }
        .mp-post-popover-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 5px;
        }
        .mp-post-popover-item {
            background: #f2f4f7;
            color: #253342;
            border-radius: 3px;
            padding: 5px 6px;
            font-size: 11px;
            font-weight: 600;
            line-height: 1.25;
            text-align: center;
            word-break: break-word;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .mp-post-popover-empty {
            grid-column: span 2;
            padding: 8px 6px;
            font-size: 11.5px;
            color: #6b7280;
            text-align: center;
            background: #f9fafb;
            border-radius: 3px;
        }

        /* Main BD-matched Actions Dropdown */
        .actions-dropdown-menu {
            min-width: 172px !important;
            padding: 5px 0 !important;
            border-radius: 5px !important;
            border: 1px solid #d5dbe3 !important;
            box-shadow: 0 8px 22px rgba(15, 23, 42, 0.14) !important;
            background: #ffffff !important;
        }
        .actions-dropdown-menu .actions-dropdown-item {
            display: flex !important;
            align-items: center !important;
            gap: 9px !important;
            padding: 7px 14px !important;
            font-size: 12.5px !important;
            font-weight: 500 !important;
            color: #1f2937 !important;
            background: transparent !important;
            border: none !important;
            width: 100% !important;
            text-align: left !important;
            cursor: pointer !important;
            text-decoration: none !important;
            line-height: 1.4 !important;
        }
        .actions-dropdown-menu .actions-dropdown-item i {
            width: 14px !important;
            text-align: center !important;
            color: #374151 !important;
            font-size: 12.5px !important;
        }
        .actions-dropdown-menu .actions-dropdown-item:hover {
            background: #f3f6fa !important;
            color: #111827 !important;
        }
        .actions-dropdown-menu .actions-dropdown-item.is-danger,
        .actions-dropdown-menu .actions-dropdown-item.is-danger i {
            color: #dc2626 !important;
            font-weight: 600 !important;
        }
        .actions-dropdown-menu .actions-dropdown-item.is-danger:hover {
            background: #fef2f2 !important;
            color: #b91c1c !important;
        }

        /* Move Members & Compose Email Modals (Page-scoped) */
        .mp-action-modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.62);
            z-index: 100100;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .mp-action-modal-backdrop.is-open {
            display: flex;
        }
        .mp-compose-close-float {
            position: fixed;
            top: 14px;
            right: 16px;
            background: #e14b32;
            color: #ffffff;
            border: none;
            border-radius: 3px;
            padding: 6px 14px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            z-index: 100120;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.25);
        }
        .mp-compose-close-float:hover { background: #c53a22; }
        .mp-compose-dialog {
            background: #ffffff;
            width: 100%;
            max-width: 820px;
            max-height: 88vh;
            border-radius: 4px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 22px 55px rgba(0, 0, 0, 0.35);
            font-family: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .mp-compose-header {
            background: #1496a6;
            color: #ffffff;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .mp-compose-title {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 16px;
            font-weight: 600;
        }
        .mp-compose-hdr-actions {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .mp-btn-test-email {
            background: #ffffff;
            color: #1f2937;
            border: 1px solid #d1d5db;
            border-radius: 3px;
            padding: 5px 11px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .mp-btn-test-email:hover { background: #f3f4f6; }
        .mp-btn-send-email {
            background: #1e73be;
            color: #ffffff;
            border: 1px solid #185f9d;
            border-radius: 3px;
            padding: 5px 13px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .mp-btn-send-email:hover { background: #165d9c; }
        .mp-compose-body {
            padding: 16px 20px 20px 20px;
            overflow-y: auto;
            background: #ffffff;
            font-size: 12.5px;
            color: #1f2937;
        }
        .mp-ce-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px 18px;
            margin-bottom: 12px;
        }
        .mp-ce-field { display: flex; flex-direction: column; gap: 4px; }
        .mp-ce-field label { font-size: 12px; font-weight: 600; color: #374151; }
        .mp-ce-input, .mp-ce-select {
            width: 100%;
            height: 34px;
            border: 1px solid #d1d5db;
            border-radius: 3px;
            padding: 0 10px;
            font-size: 12.5px;
            color: #1f2937;
            background: #ffffff;
            box-sizing: border-box;
            outline: none;
        }
        .mp-ce-input:focus, .mp-ce-select:focus {
            border-color: #1e73be;
            box-shadow: 0 0 0 2px rgba(30, 115, 190, 0.12);
        }
        .mp-ce-hint { font-size: 11px; color: #6b7280; }
        .mp-ce-email-group {
            display: flex;
            align-items: stretch;
        }
        .mp-ce-email-group input {
            flex: 1;
            min-width: 0;
            border-radius: 3px 0 0 3px;
        }
        .mp-ce-email-at, .mp-ce-email-dom {
            display: inline-flex;
            align-items: center;
            background: #e5e7eb;
            border: 1px solid #d1d5db;
            border-left: none;
            padding: 0 8px;
            font-size: 12px;
            color: #374151;
            white-space: nowrap;
        }
        .mp-ce-email-dom { border-radius: 0 3px 3px 0; }
        .mp-ce-recip-row {
            display: flex;
            align-items: stretch;
        }
        .mp-ce-recip-row select {
            width: 128px;
            flex-shrink: 0;
            border-radius: 3px 0 0 3px;
            background: #f9fafb;
        }
        .mp-ce-recip-row input {
            flex: 1;
            min-width: 0;
            border-left: none;
            border-radius: 0;
        }
        .mp-ce-cc-toggle {
            background: #f9fafb;
            border: 1px solid #d1d5db;
            border-left: none;
            border-radius: 0 3px 3px 0;
            padding: 0 11px;
            font-size: 12px;
            font-weight: 600;
            color: #374151;
            cursor: pointer;
            white-space: nowrap;
        }
        .mp-ce-cc-toggle:hover { background: #f3f4f6; }
        .mp-ce-tabs {
            display: flex;
            border-bottom: 1px solid #d1d5db;
            margin-top: 14px;
            gap: 2px;
        }
        .mp-ce-tab {
            padding: 8px 14px;
            border: 1px solid transparent;
            border-bottom: none;
            background: transparent;
            font-size: 12.5px;
            font-weight: 600;
            color: #4b5563;
            cursor: pointer;
            border-radius: 3px 3px 0 0;
        }
        .mp-ce-tab.active {
            background: #ffffff;
            color: #111827;
            border-color: #d1d5db;
            margin-bottom: -1px;
        }
        .mp-ce-editor-wrap {
            border: 1px solid #d1d5db;
            border-top: none;
            border-radius: 0 0 3px 3px;
        }
        .mp-ce-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 3px;
            padding: 6px 8px;
            background: #f9fafb;
            border-bottom: 1px solid #e5e7eb;
            position: relative;
        }
        .mp-ce-tb-btn {
            background: transparent;
            border: 1px solid transparent;
            border-radius: 3px;
            padding: 4px 7px;
            font-size: 12px;
            color: #374151;
            cursor: pointer;
            min-width: 26px;
        }
        .mp-ce-tb-btn:hover { background: #e5e7eb; border-color: #d1d5db; }
        .mp-ce-editor {
            min-height: 220px;
            max-height: 360px;
            overflow-y: auto;
            padding: 12px 14px;
            outline: none;
            font-size: 13px;
            line-height: 1.5;
            color: #1f2937;
        }
        .mp-ce-code {
            display: none;
            width: 100%;
            min-height: 220px;
            border: none;
            padding: 12px 14px;
            font-family: Consolas, Monaco, monospace;
            font-size: 12px;
            box-sizing: border-box;
            outline: none;
            resize: vertical;
        }
        .mp-ce-preview {
            display: none;
            min-height: 220px;
            max-height: 400px;
            overflow-y: auto;
            padding: 16px;
            background: #f8fafc;
            border: 1px solid #d1d5db;
            border-top: none;
            border-radius: 0 0 3px 3px;
        }
        .mp-ce-vars-menu {
            display: none;
            position: absolute;
            top: 34px;
            left: 140px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.14);
            padding: 5px 0;
            z-index: 20;
            min-width: 220px;
        }
        .mp-ce-vars-menu.open { display: block; }
        .mp-ce-vars-menu button {
            display: block;
            width: 100%;
            padding: 6px 12px;
            background: none;
            border: none;
            text-align: left;
            font-size: 12px;
            font-family: Consolas, Monaco, monospace;
            color: #1f2937;
            cursor: pointer;
        }
        .mp-ce-vars-menu button:hover { background: #f1f5f9; color: #1e73be; }
        .mp-ce-status {
            margin-top: 10px;
            font-size: 12px;
            padding: 7px 10px;
            border-radius: 3px;
            display: none;
        }
        .mp-ce-status.ok { display: block; background: #e6f4ea; color: #137333; border: 1px solid #b7e1cd; }
        .mp-ce-status.err { display: block; background: #fce8e6; color: #b91c1c; border: 1px solid #f5c2c7; }
    </style>
</head>
<body>

<!-- Toast Notification -->
<div id="saveToast" class="toast-feedback">
    <i class="fa fa-check-circle"></i>
    <span id="toastMsg">Membership Plan saved successfully!</span>
</div>

<!-- Topbar -->
<header class="topbar">
    <div class="switch" id="topSwitchBtn"><i class="fa fa-arrow-left"></i> Switch Website &#9662;</div>
    <div class="search">
        <select aria-label="Website scope"><option>All</option></select>
        <input type="text" placeholder="Search Website..." aria-label="Search website">
    </div>
    <div class="topbar-right">
        <button class="btn-quick" type="button">&#10022; Quick Create &#9662;</button>
        <a class="btn-visit" href="http://localhost/CloneBD-Site-58413/home.php" target="_blank">Visit Website &#8599;</a>
        <div class="account">&#9673; My Account &#9662;</div><!--  -->
    </div>
</header>

<!-- Sidebar Component -->
<?php include __DIR__ . '/sidebar.php'; ?>

<!-- Main Wrapper -->
<main class="main">
    <!-- Flash Sale Banner -->
    <div class="flash">
        <div class="flash-title"><span>&#9889;</span> 24-Hour Flash Sale</div>
        <div class="flash-offer">
            <div>[FLASH SALE] Lifetime Sites &#8377;249<small>Ends Today - November 5, 2026</small></div>
            <a class="flash-btn" href="#">$249 BUY NOW &#8599;</a>
        </div>
    </div>
    <div class="meta">
        <span>Build Version: 4.0</span>
        <span>Website Time: Thu, Nov 05 2026 01:45 pm UTC+05:30</span>
        <span class="refresh">&#8635; Refresh Live Site</span>
    </div>

    <div class="content">

        <!-- ===================================================================
             1. MEMBERSHIP PLANS LIST VIEW
             =================================================================== -->
        <div id="listView" style="<?= ($initialAction === 'edit' && $initialId) ? 'display: none;' : 'display: block;' ?>">
            <div class="header-row">
                <div class="info">
                    <span class="info-icon">i</span>
                    <div><strong>Membership Plans</strong> &ndash; Create free and paid plans that visitors can sign up for. Set prices, apply restrictions and more.</div>
                </div>
                <div class="header-actions-group">
                    <button class="btn-sync-bd" id="syncBdBtn" type="button" title="Explicitly pull latest Membership Plans from Brilliant Directories API into localhost DB"><i class="fa fa-rotate"></i> Sync from BD</button>
                    <button class="btn-new" id="newPlanBtn" type="button">New Membership Plan +</button>
                </div>
            </div>

            <div id="syncAlertBanner" class="sync-alert-banner is-error" style="display: <?= !empty($dbError) ? 'flex' : 'none' ?>;">
                <span id="syncAlertText"><?= htmlspecialchars($dbError ?? '') ?></span>
                <button type="button" class="btn-close btn-sm" aria-label="Dismiss" onclick="document.getElementById('syncAlertBanner').style.display='none'"></button>
            </div>

            <div class="card-table-wrap">
                <div class="card-head">
                    <h2>Membership Plans <span id="planCount">(<?= count($plans ?? []) ?>)</span></h2>
                    <div class="card-search">
                        &#128269;&nbsp;<input type="text" id="searchInput" placeholder="Search by Keyword" aria-label="Search plans">
                    </div>
                </div>
                <table class="plans-table">
                    <thead>
                        <tr>
                            <th class="c-actions">Actions</th>
                            <th class="c-details">Plan Details</th>
                            <th class="c-members">Members</th>
                            <th class="c-post">Post Publishing</th>
                            <th class="c-pricing">Pricing</th>
                            <th class="c-rules">Search Rules</th>
                        </tr>
                    </thead>
                    <tbody id="planRows">
                        <!-- Populated dynamically from DB/API by JavaScript -->
                    </tbody>
                </table>
            </div>
            <div class="pager"><span>1</span></div>
        </div>

        <!-- ===================================================================
             2. MEMBERSHIP PLAN INTERFACE (MODAL FOR NEW PLAN / FULL PAGE FOR EDIT)
             =================================================================== -->
        <div id="editView" class="membership-modal-overlay <?= ($initialAction === 'edit' && $initialId) ? 'page-mode' : '' ?>" style="<?= ($initialAction === 'edit' && $initialId) ? 'display: block;' : 'display: none;' ?>">
            
            <!-- Back to Membership Plans Button (Positioned above the form card in page-mode, matching Live BD) -->
            <div class="edit-plan-top-bar" id="editPlanTopNav" style="<?= ($initialAction === 'edit' && $initialId) ? 'display: flex;' : 'display: none;' ?>">
                <button type="button" class="btn-back-to-list" id="backToListBtn" title="Back">
                    <i class="fa fa-reply"></i> Back
                </button>
            </div>

            <!-- Red Close Button in Top-Right (Active only in Modal Mode) -->
            <button type="button" class="btn-top-close" id="topCloseBtn" style="display: none;" title="Close Modal">
                <i class="fa fa-times"></i> Close
            </button>

            <!-- Modal Dialog Container (Transforms to Full-Page Card in Page Mode) -->
            <div class="membership-modal-dialog" id="modalDialogBox">

                <!-- Dark Header Bar -->
                <div class="modal-plan-header">
                    <div class="modal-header-left">
                        <h2 class="modal-plan-title" id="modalPlanHeading"><?= ($initialAction === 'edit' && $initialId) ? 'Edit Membership Plan' : 'Add Membership Plan' ?></h2>
                    </div>
                    <div class="modal-header-right">
                        <button type="button" class="btn-sync-bd btn-sync-bd-header" id="headerSyncBdBtn" style="<?= ($initialAction === 'edit' && $initialId) ? 'display: inline-flex;' : 'display: none;' ?>" title="Explicitly fetch latest Membership Plan settings from Brilliant Directories API">
                            <i class="fa fa-rotate"></i> BD Sync
                        </button>
                        <a href="#" target="_blank" class="btn-signup-page" id="headerSignUpPageBtn" style="display: none;">
                            Sign Up Page <i class="fa fa-external-link"></i>
                        </a>
                        <div class="modal-search-wrapper">
                            <i class="fa fa-search modal-search-icon"></i>
                            <input type="text" class="modal-search-input" id="editSearchKeyword" placeholder="Search by Keyword" aria-label="Search by keyword">
                        </div>
                        <button type="button" class="btn-modal-save" id="headerSaveChangesBtn">
                            Save Changes
                        </button>
                    </div>
                </div>

                <!-- Scrollable Modal Body -->
                <div class="modal-plan-body">

                    <div id="editSyncAlertBanner" class="sync-alert-banner is-info" style="display: none;">
                        <span id="editSyncAlertText"></span>
                        <button type="button" class="btn-close btn-sm" aria-label="Dismiss" onclick="document.getElementById('editSyncAlertBanner').style.display='none'"></button>
                    </div>

                    <!-- Membership Plan Form -->
                    <form id="membershipPlanForm" onsubmit="return false;">
                        <input type="hidden" id="plan_id" name="plan_id" value="">

                        <!-- Membership Plan Name Box (with Tab-style Badge) -->
                        <div class="plan-name-modal-wrapper">
                            <div class="plan-name-tab-badge">
                                <span class="text-danger">*</span> Membership Plan Name
                            </div>
                            <input type="text" id="membership_plan_name" name="membership_plan_name" class="plan-name-input" value="" required placeholder="Enter plan name">
                        </div>

                <!-- Navigation Tabs -->
                <div class="nav-tabs-wrapper">
                    <button type="button" class="tab-btn active" data-tab="tabSignups">Sign Ups &amp; Upgrades</button>
                    <button type="button" class="tab-btn" data-tab="tabProfile">Profile Page</button>
                    <button type="button" class="tab-btn" data-tab="tabDashboard">Member's Dashboard</button>
                    <button type="button" class="tab-btn" data-tab="tabSearch">Search Visibility</button>
                    <button type="button" class="tab-btn" data-tab="tabPost">Post Publishing</button>
                </div>

                <!-- Tab Contents Container -->
                <div class="tab-content-panel">

                    <!-- =======================================================
                         TAB 1: SIGN UPS & UPGRADES
                         ======================================================= -->
                    <div id="tabSignups" class="tab-pane active">

                        <!-- Section: Set Pricing Options for This Plan -->
                        <div class="section-heading-bar">
                            <span>Set Pricing Options for This Plan</span>
                        </div>
                        <div class="section-body-wrapper">

                            <!-- Account Configuration (Set Pricing Options for This Plan) -->
                            <div class="row g-3 mb-2" id="row_account_type_and_signup_form">
                                <div class="col-md-6" id="col_account_type">
                                    <div class="form-box">
                                        <label for="account_type" class="box-label">* Account Type</label>
                                        <select id="account_type" name="profile_type" class="form-control-select" data-field="profile_type">
                                            <option value="Paid">Paid</option>
                                            <option value="Free">Free</option>
                                            <option value="Claim">Claim</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6" id="col_claim_link_join_page" style="display: none;">
                                    <div class="form-box">
                                        <label for="claim_link_join_page" class="box-label">Claim Listing Web Link</label>
                                        <input type="text" id="claim_link_join_page" name="claim_link_join_page" class="form-control-input" placeholder="Ex: /join" data-field="claim_link_join_page" autocomplete="off">
                                        <span class="helper-text">Enter a URL on this website where the CLAIM LISTING button on member profile pages will link to (EG: /join)</span>
                                    </div>
                                </div>
                                <div class="col-md-6" id="col_signup_form">
                                    <div class="form-box" id="form_box_signup_form">
                                        <label for="signup_form_id" class="box-label">Sign Up Form</label>
                                        <select id="signup_form_id" name="signup_form_id" class="form-control-select" data-field="signup_form_id">
                                            <?php foreach (($options['signup_forms'] ?? []) as $sf): ?>
                                                <option value="<?= htmlspecialchars($sf['form_name']) ?>"><?= htmlspecialchars($sf['label']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <span class="helper-text">Form used when new members sign up for this plan. For a form to appear as an option, its name must start with 'Member - Sign Up'.</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Preferred Payment Term -->
                            <div class="row g-3 mb-2 paid-only-pricing" id="row_preferred_payment_term">
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="preferred_payment_term" class="box-label">Preferred Payment Term</label>
                                        <select id="preferred_payment_term" name="preferred_payment_term" class="form-control-select">
                                            <?php foreach (mp_payment_term_map() as $tCode => $tLabel): ?>
                                                <option value="<?= htmlspecialchars($tCode) ?>"><?= htmlspecialchars($tLabel) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <span class="helper-text">Determines which price appears on the pricing page</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Information Alert -->
                            <div class="blue-info-alert paid-only-pricing" id="row_pricing_info_alert">
                                <span class="alert-icon"><i class="fa fa-info-circle"></i></span>
                                <span><strong>Note:</strong> Changing Prices related to sign ups will only affect new members sign ups, existing subscriptions will not be changed</span>
                            </div>

                            <!-- Pricing Options Grid (Two columns) -->
                            <div class="row g-3 paid-only-pricing" id="row_pricing_grid">
                                <!-- Monthly Price -->
                                <div class="col-md-6">
                                    <div class="pricing-field-container">
                                        <label for="monthly_price">Monthly Price <span class="text-muted fw-normal">(billed every 30 days)</span></label>
                                        <div class="currency-input-group">
                                            <span class="currency-addon"><?= $currEsc ?></span>
                                            <input type="text" id="monthly_price" name="monthly_price" value="0.00">
                                        </div>
                                        <span class="helper-text">Entering a value greater than <?= $currEsc ?>0 will enable this payment option.</span>
                                        <div class="pricing-admin-checkbox">
                                            <label class="checkbox-label-item">
                                                <input type="checkbox" id="monthly_price_admin_only" name="monthly_price_admin_only">
                                                <span>Only visible when manually creating subscription within admin area?</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Quarterly Price -->
                                <div class="col-md-6">
                                    <div class="pricing-field-container">
                                        <label for="quarterly_price">Quarterly Price <span class="text-muted fw-normal">(billed every 3 months)</span></label>
                                        <div class="currency-input-group">
                                            <span class="currency-addon"><?= $currEsc ?></span>
                                            <input type="text" id="quarterly_price" name="quarterly_price" value="0.00">
                                        </div>
                                        <span class="helper-text">Entering a value greater than <?= $currEsc ?>0 will enable this payment option.</span>
                                        <div class="pricing-admin-checkbox">
                                            <label class="checkbox-label-item">
                                                <input type="checkbox" id="quarterly_price_admin_only" name="quarterly_price_admin_only">
                                                <span>Only visible when manually creating subscription within admin area?</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Semi-Yearly Price -->
                                <div class="col-md-6">
                                    <div class="pricing-field-container">
                                        <label for="semi_yearly_price">Semi-Yearly Price <span class="text-muted fw-normal">(billed every 6 months)</span></label>
                                        <div class="currency-input-group">
                                            <span class="currency-addon"><?= $currEsc ?></span>
                                            <input type="text" id="semi_yearly_price" name="semi_yearly_price" value="0.00">
                                        </div>
                                        <span class="helper-text">Entering a value greater than <?= $currEsc ?>0 will enable this payment option.</span>
                                        <div class="pricing-admin-checkbox">
                                            <label class="checkbox-label-item">
                                                <input type="checkbox" id="semi_yearly_price_admin_only" name="semi_yearly_price_admin_only">
                                                <span>Only visible when manually creating subscription within admin area?</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Yearly Price -->
                                <div class="col-md-6">
                                    <div class="pricing-field-container">
                                        <label for="yearly_price">Yearly Price <span class="text-muted fw-normal">(billed every 12 months)</span></label>
                                        <div class="currency-input-group">
                                            <span class="currency-addon"><?= $currEsc ?></span>
                                            <input type="text" id="yearly_price" name="yearly_price" value="0.00">
                                        </div>
                                        <span class="helper-text">Entering a value greater than <?= $currEsc ?>0 will enable this payment option.</span>
                                        <div class="pricing-admin-checkbox">
                                            <label class="checkbox-label-item">
                                                <input type="checkbox" id="yearly_price_admin_only" name="yearly_price_admin_only">
                                                <span>Only visible when manually creating subscription within admin area?</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Biennially Price -->
                                <div class="col-md-6">
                                    <div class="pricing-field-container">
                                        <label for="biennially_price">Biennially Price <span class="text-muted fw-normal">(billed every 2 years)</span></label>
                                        <div class="currency-input-group">
                                            <span class="currency-addon"><?= $currEsc ?></span>
                                            <input type="text" id="biennially_price" name="biennially_price" value="0.00">
                                        </div>
                                        <span class="helper-text">Entering a value greater than <?= $currEsc ?>0 will enable this payment option.</span>
                                        <div class="pricing-admin-checkbox">
                                            <label class="checkbox-label-item">
                                                <input type="checkbox" id="biennially_price_admin_only" name="biennially_price_admin_only">
                                                <span>Only visible when manually creating subscription within admin area?</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Triennially Price -->
                                <div class="col-md-6">
                                    <div class="pricing-field-container">
                                        <label for="triennially_price">Triennially Price <span class="text-muted fw-normal">(billed every 3 years)</span></label>
                                        <div class="currency-input-group">
                                            <span class="currency-addon"><?= $currEsc ?></span>
                                            <input type="text" id="triennially_price" name="triennially_price" value="0.00">
                                        </div>
                                        <span class="helper-text">Entering a value greater than <?= $currEsc ?>0 will enable this payment option.</span>
                                        <div class="pricing-admin-checkbox">
                                            <label class="checkbox-label-item">
                                                <input type="checkbox" id="triennially_price_admin_only" name="triennially_price_admin_only">
                                                <span>Only visible when manually creating subscription within admin area?</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Additional Pricing Fields -->
                            <div class="row g-3 mt-1 paid-only-pricing" id="row_one_time_setup_fee">
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="one_time_setup_fee" class="box-label">One-Time Setup Fee</label>
                                        <div class="currency-input-group">
                                            <span class="currency-addon"><?= $currEsc ?></span>
                                            <input type="text" id="one_time_setup_fee" name="one_time_setup_fee" value="0.00">
                                        </div>
                                        <span class="helper-text">Additional one-time fee that can be applied during the sign up process.</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Price to Purchase Leads & Conversion Tracking Widget (Always visible for Free & Paid) -->
                            <div class="row g-3" id="row_leads_and_conversion_widget">
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="lead_price" class="box-label">Lead Price</label>
                                        <div class="currency-input-group">
                                            <span class="currency-addon"><?= $currEsc ?></span>
                                            <input type="text" id="lead_price" name="lead_price" value="0.00">
                                        </div>
                                        <span class="helper-text">This is the price members can purchase leads from your site</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="conversion_tracking_widget" class="box-label">Successful Sign Up / Upgrade Conversion Tracking Code Widget</label>
                                        <select id="conversion_tracking_widget" name="conversion_tracking_widget" class="form-control-select">
                                            <option value="">None</option>
                                            <?php foreach (($options['widgets'] ?? []) as $wdg): ?>
                                                <option value="<?= htmlspecialchars($wdg['widget_name']) ?>"><?= htmlspecialchars($wdg['widget_name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <span class="helper-text">Select a CUSTOM WIDGET to use for tracking.</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Free Trial Settings -->
                            <div class="row g-3 mt-2 paid-only-pricing" id="row_free_trial_new_enable">
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Enable Free Trial Period (New Signups)</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="enable_free_trial_new_yes" name="enable_free_trial_new" value="yes"> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="enable_free_trial_new_no" name="enable_free_trial_new" value="no" checked> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If YES, will enable free trial periods for NEW sign ups</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3 paid-only-pricing" id="row_free_trial_new_options">
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="enable_free_trial_period" class="box-label">Number of Free Trial Days (New Signups)</label>
                                        <input type="number" id="enable_free_trial_period" name="enable_free_trial_period" class="form-control-input" value="<?= (int)($initialPlan['enable_free_trial_period'] ?? $initialPlan['free_trial_days'] ?? 0) ?>" min="0">
                                        <span class="helper-text">Enter number of FREE TRIAL days before billing starts. Leave blank or 0 to bill right away.</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="enable_free_trial_options" class="box-label">Free Trial Additional Options (New Signups)</label>
                                        <select id="enable_free_trial_options" name="enable_free_trial_options" class="form-control-select">
                                            <option value="free_trial_option_no_cc"<?= $initFreeTrialOpt === 'free_trial_option_no_cc' ? ' selected="selected"' : '' ?>>No credit card required for free trial</option>
                                            <option value="free_trial_option_cc_no_authorize"<?= $initFreeTrialOpt === 'free_trial_option_cc_no_authorize' ? ' selected="selected"' : '' ?>>Just add cc on file without any authorization</option>
                                            <option value="free_trial_option_minimun_authorize"<?= $initFreeTrialOpt === 'free_trial_option_minimun_authorize' ? ' selected="selected"' : '' ?>>Authorize ₹1.00 charge when cc is required</option>
                                            <option value="free_trial_option_full_authorize"<?= $initFreeTrialOpt === 'free_trial_option_full_authorize' ? ' selected="selected"' : '' ?>>Authorize full subscription amount when cc is required</option>
                                        </select>
                                        <span class="helper-text">Select the desired type of credit card authorization when a member signs up as a Free Trial.</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3 paid-only-pricing" id="row_free_trial_change_enable">
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Enable Free Trial Period (Plan Changes)</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="enable_free_trial_change_yes" name="enable_free_trial_change" value="yes"> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="enable_free_trial_change_no" name="enable_free_trial_change" value="no" checked> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If YES, will enable free trial periods when a member CHANGES to this plan</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3 paid-only-pricing" id="row_free_trial_change_options">
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="free_trial_days_change" class="box-label">Number of Free Trial Days (Plan Changes)</label>
                                        <input type="number" id="free_trial_days_change" name="free_trial_days_change" class="form-control-input" value="0" min="0">
                                        <span class="helper-text">Enter number of FREE TRIAL days before billing starts when changing plans. Leave blank or 0 to bill right away.</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="enable_free_trial_upgrade_options" class="box-label">Free Trial Additional Options (Plan Changes)</label>
                                        <select id="enable_free_trial_upgrade_options" name="enable_free_trial_upgrade_options" class="form-control-select">
                                            <option value="free_trial_option_no_cc">No credit card required for free trial</option>
                                            <option value="free_trial_option_cc_no_authorize" selected="selected">Just add cc on file without any authorization</option>
                                            <option value="free_trial_option_minimun_authorize">Authorize ₹1.00 charge when cc is required</option>
                                            <option value="free_trial_option_full_authorize">Authorize full subscription amount when cc is required</option>
                                        </select>
                                        <span class="helper-text">Select the desired type of credit card authorization when a member changes to this plan as a Free Trial.</span>
                                    </div>
                                </div>
                            </div>

                        </div><!-- /section-body-wrapper -->

                        <!-- Section: Sign Up Settings -->
                        <div class="section-heading-bar">
                            <span>Sign Up Settings</span>
                        </div>
                        <div class="section-body-wrapper">

                            <div class="row g-3 mb-2" id="row_disable_public_signups">
                                <div class="col-md-6" id="col_disable_public_signups">
                                    <div class="form-box" id="form_box_disable_public_signups">
                                        <label class="box-label">Disable Public Sign Ups Pages For This Membership Plan?</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="disable_public_signups_yes" name="disable_public_signups" value="yes"> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="disable_public_signups_no" name="disable_public_signups" value="no" checked> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If YES, the public sign up page for this Membership Plan will be disabled.<br>NOTE: Claim Listings plans will automatically have public sign up disabled</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="signup_email_sent" class="box-label">Sign Up Email Sent</label>
                                        <select id="signup_email_sent" name="signup_email_sent" class="form-control-select">
                                            <?php foreach (($options['email_templates'] ?? []) as $et): ?>
                                                <option value="<?= htmlspecialchars($et['email_name']) ?>"><?= htmlspecialchars($et['label']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <span class="helper-text">The email template sent after member sign up</span>
                                        <div class="mt-2">
                                            <label class="checkbox-label-item">
                                                <input type="checkbox" id="send_signup_email_copy" name="send_signup_email_copy" checked>
                                                <span>Send Copy of Email to Default Website Email Address</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="after_signup_status" class="box-label">After Sign Up, Set Account Status As:</label>
                                        <select id="after_signup_status" name="after_signup_status" class="form-control-select">
                                            <?php foreach (mp_status_map() as $stCode => $stLabel): if ($stCode === 'keep') continue; ?>
                                                <option value="<?= htmlspecialchars($stCode) ?>"><?= htmlspecialchars($stLabel) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="signup_sidebar" class="box-label">Sign Up Page Sidebar</label>
                                        <select id="signup_sidebar" name="signup_sidebar" class="form-control-select">
                                            <option value="">No Sidebar</option>
                                            <?php foreach (($options['sidebars'] ?? []) as $sbName): ?>
                                                <option value="<?= htmlspecialchars($sbName) ?>"><?= htmlspecialchars($sbName) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="signup_sidebar_position" class="box-label">Sign Up Page Sidebar Position</label>
                                        <select id="signup_sidebar_position" name="signup_sidebar_position" class="form-control-select">
                                            <option value="1">Left Slim</option>
                                            <option value="2" selected="selected">Right Slim</option>
                                            <option value="3">Left Wide</option>
                                            <option value="4">Right Wide</option>
                                            <option value="5">Do Not Display</option>
                                            <option value="6">Use Default Setting</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="preselect_top_category" class="box-label">Pre-Select Top Category</label>
                                        <select id="preselect_top_category" name="profession_id" class="form-control-select">
                                            <option value="">No Top Category Selected</option>
                                            <?php foreach (($options['professions'] ?? []) as $prof): ?>
                                                <option value="<?= (int)$prof['profession_id'] ?>"><?= htmlspecialchars($prof['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <span class="helper-text">Select if a member will have a top category selected when they signup.</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="preselect_listing_type" class="box-label">Pre-select Listing Type</label>
                                        <select id="preselect_listing_type" name="preselect_listing_type" class="form-control-select">
                                            <option value="Personal / Individual">Personal / Individual</option>
                                            <option value="Company / Business">Company / Business</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="redirect_after_signup" class="box-label">Redirect Page After Sign Up</label>
                                        <input type="text" id="redirect_after_signup" name="redirect_after_signup" class="form-control-input" value="/account/home">
                                        <span class="helper-text">The web page members are redirected to after they sign up. Default: /account/home</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="redirect_after_login" class="box-label">Redirect Page After Login</label>
                                        <input type="text" id="redirect_after_login" name="redirect_after_login" class="form-control-input" value="/account/home">
                                        <span class="helper-text">The web page members are redirected to after they log in. Default: /account/home</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3 paid-only-pricing" id="row_show_order_summary_signup">
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show Order Summary on Signup Form</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_order_summary_signup_yes" name="show_order_summary_signup" value="yes"<?= ($initShowSummarySignup !== 'no') ? ' checked' : '' ?>> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_order_summary_signup_no" name="show_order_summary_signup" value="no"<?= ($initShowSummarySignup === 'no') ? ' checked' : '' ?>> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If YES, the public sign up page will show the order summary and Coupon Code field</span>
                                        <div class="nested-control-box" id="box_show_promo_code_signup"<?= ($initShowSummarySignup === 'no') ? ' style="display: none;"' : '' ?>>
                                            <label for="show_promo_code_signup" class="box-label">Coupon Code Input Position</label>
                                            <select id="show_promo_code_signup" name="show_promo_code_signup" class="form-control-select">
                                                <option value="Left"<?= ($initPromoSignup === 'left') ? ' selected="selected"' : '' ?>>Left</option>
                                                <option value="Right"<?= ($initPromoSignup === 'right') ? ' selected="selected"' : '' ?>>Right</option>
                                                <option value="hide"<?= ($initPromoSignup === 'hide') ? ' selected="selected"' : '' ?>>Do Not Display</option>
                                            </select>
                                            <span class="helper-text">Choose the position of the Coupon Code input box next to the order's summary.</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3" id="row_signup_url">
                                <div class="col-md-6" id="col_signup_url">
                                    <div class="form-box" id="form_box_signup_url">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <label for="signup_url_suffix" class="box-label mb-0">Member Signup Page URL</label>
                                            <a href="#" target="_blank" class="url-view-link" id="urlViewLink">View Page ↗</a>
                                        </div>
                                        <div class="url-input-group">
                                            <span class="url-prefix"><?= htmlspecialchars($siteOrigin ?? '') ?>/checkout/</span>
                                            <input type="text" id="signup_url_suffix" name="signup_url_suffix" value="">
                                        </div>
                                        <span class="helper-text">The unique portion of the member signup URL for this Membership Plan. The Membership Plan ID is used by default (e.g. checkout/2).</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Member Credits Settings Subsection -->
                            <div class="sub-section-title mt-3">Member Credits Settings</div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Display Available Credits Inside Member's Dashboard?</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="display_credits_dashboard_yes" name="display_credits_dashboard" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="display_credits_dashboard_no" name="display_credits_dashboard" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If YES, the member will see the credit balance inside their member dashboard on the billing details page</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="reward_credits_signup" class="box-label">Reward Credits to Assign After Sign Up</label>
                                        <div class="currency-input-group">
                                            <span class="currency-addon"><?= $currEsc ?></span>
                                            <input type="text" id="reward_credits_signup" name="reward_credits_signup" value="0.00">
                                        </div>
                                        <span class="helper-text">Entering a value greater than <?= $currEsc ?>0 will assign credits to this member after successful sign up.</span>
                                        <div class="mt-2">
                                            <label class="checkbox-label-item">
                                                <input type="checkbox" id="assign_credits_referred_only" name="assign_credits_referred_only">
                                                <span>Only assign credits when referred by another member</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="reward_credits_plan_change" class="box-label">Reward Credits After Successful Membership Plan Change</label>
                                        <div class="currency-input-group">
                                            <span class="currency-addon"><?= $currEsc ?></span>
                                            <input type="text" id="reward_credits_plan_change" name="reward_credits_plan_change" value="0.00">
                                        </div>
                                        <span class="helper-text">Entering a value greater than <?= $currEsc ?>0 will assign credits that will be added to the member's account after they change to this plan from inside their member dashboard area</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Assign Referral Credits to Members Who Refer New Sign Ups</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="assign_referral_credits_yes" name="assign_referral_credits" value="yes"> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="assign_referral_credits_no" name="assign_referral_credits" value="no" checked> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If YES, will display an input field on sign up pages to enter a referring member's ID number</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="referral_credits_assigned" class="box-label">Credits Assigned to Referring Member</label>
                                        <div class="currency-input-group">
                                            <span class="currency-addon"><?= $currEsc ?></span>
                                            <input type="text" id="referral_credits_assigned" name="referral_credits_assigned" value="0.00">
                                        </div>
                                        <span class="helper-text">Entering a value greater than <?= $currEsc ?>0 will add credits to the REFERRING member's account for new member sign ups who use the referring member's ID number</span>
                                    </div>
                                </div>
                            </div>

                        </div><!-- /section-body-wrapper -->

                        <!-- Section: Change Plan - Upgrade/Downgrade Settings -->
                        <div class="section-heading-bar">
                            <span>Change Plan - Upgrade/Downgrade Settings</span>
                        </div>
                        <div class="section-body-wrapper">

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="upgrade_email_sent" class="box-label">Upgrade Email Sent</label>
                                        <select id="upgrade_email_sent" name="upgrade_email_sent" class="form-control-select">
                                            <?php foreach (($options['email_templates'] ?? []) as $et): ?>
                                                <option value="<?= htmlspecialchars($et['email_name']) ?>"><?= htmlspecialchars($et['label']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <span class="helper-text">The email template sent after a member upgrades to this Membership Plan</span>
                                        <div class="mt-2">
                                            <label class="checkbox-label-item">
                                                <input type="checkbox" id="send_upgrade_email_copy" name="send_upgrade_email_copy" checked>
                                                <span>Send Copy of Email to Default Website Email Address</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="after_upgrade_status" class="box-label">After Upgrading To This Plan, Set Account Status As:</label>
                                        <select id="after_upgrade_status" name="after_upgrade_status" class="form-control-select">
                                            <?php foreach (mp_status_map() as $stCode => $stLabel): ?>
                                                <option value="<?= htmlspecialchars($stCode) ?>"><?= htmlspecialchars($stLabel) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6 paid-only-pricing" id="col_show_order_summary_upgrade">
                                    <div class="form-box">
                                        <label class="box-label">Show Order Summary on Upgrade Form</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_order_summary_upgrade_yes" name="show_order_summary_upgrade" value="yes"<?= ($initShowSummaryUpgrade !== 'no') ? ' checked' : '' ?>> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_order_summary_upgrade_no" name="show_order_summary_upgrade" value="no"<?= ($initShowSummaryUpgrade === 'no') ? ' checked' : '' ?>> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If YES, the upgrade page will show the order summary and Coupon Code field</span>
                                        <div class="nested-control-box" id="box_show_promo_code_upgrade"<?= ($initShowSummaryUpgrade === 'no') ? ' style="display: none;"' : '' ?>>
                                            <label for="show_promo_code_upgrade" class="box-label">Promo Code Input Position</label>
                                            <select id="show_promo_code_upgrade" name="show_promo_code_upgrade" class="form-control-select">
                                                <option value="Left"<?= ($initPromoUpgrade === 'left') ? ' selected="selected"' : '' ?>>Left</option>
                                                <option value="Right"<?= ($initPromoUpgrade === 'right') ? ' selected="selected"' : '' ?>>Right</option>
                                                <option value="hide"<?= ($initPromoUpgrade === 'hide') ? ' selected="selected"' : '' ?>>Do Not Display</option>
                                            </select>
                                            <span class="helper-text">Choose the position of the Coupon Code input box next to the order summary.</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Subsection: Select Upgrade/Downgrade Options -->
                            <div class="sub-section-title mt-4">Select Upgrade/Downgrade Options</div>
                            <div class="blue-info-alert">
                                <span class="alert-icon"><i class="fa fa-info-circle"></i></span>
                                <span>Select Membership Plans that these members can upgrade/downgrade their accounts to.</span>
                            </div>

                            <div class="upgrade-options-controls">
                                <button type="button" class="btn-select-all" id="btnSelectAllUpgrades">Select All</button>
                                <button type="button" class="btn-deselect-all" id="btnDeselectAllUpgrades">Deselect All</button>
                            </div>

                            <div class="row g-3" id="upgradePlanCardsContainer">
                                <!-- Rendered dynamically based on active plan and other plans -->
                            </div>

                            <div class="upgrade-cards-note">
                                - Membership Plans that have the Account Type "Claim" cannot upgrade. The listing first has to be claimed by a member, and then the member can upgrade.
                            </div>

                            <!-- Rich Text Editor 1: Upgrade Page Header Content -->
                            <div class="sub-section-title mt-4">Upgrade Page Header Content</div>
                            <div class="rte-container">
                                <div class="rte-toolbar" data-editor="upgradeHeaderEditor">
                                    <button type="button" class="rte-btn" data-cmd="undo" title="Undo"><i class="fa fa-undo"></i></button>
                                    <button type="button" class="rte-btn" data-cmd="redo" title="Redo"><i class="fa fa-repeat"></i></button>
                                    <span class="rte-divider"></span>
                                    <select class="rte-select" data-cmd="fontName" title="Font Family">
                                        <option value="Arial">Font Family</option>
                                        <option value="Arial">Arial</option>
                                        <option value="Inter">Inter</option>
                                        <option value="Georgia">Georgia</option>
                                        <option value="Tahoma">Tahoma</option>
                                        <option value="Verdana">Verdana</option>
                                    </select>
                                    <span class="rte-divider"></span>
                                    <button type="button" class="rte-btn" data-cmd="bold" title="Bold"><strong>B</strong></button>
                                    <button type="button" class="rte-btn" data-cmd="italic" title="Italic"><em>I</em></button>
                                    <button type="button" class="rte-btn" data-cmd="underline" title="Underline"><u>U</u></button>
                                    <select class="rte-select" data-cmd="fontSize" title="Font Size">
                                        <option value="3">Size</option>
                                        <option value="1">10px</option>
                                        <option value="2">12px</option>
                                        <option value="3">14px</option>
                                        <option value="4">16px</option>
                                        <option value="5">18px</option>
                                        <option value="6">24px</option>
                                    </select>
                                    <span class="rte-divider"></span>
                                    <button type="button" class="rte-btn" data-cmd="justifyLeft" title="Align Left"><i class="fa fa-align-left"></i></button>
                                    <button type="button" class="rte-btn" data-cmd="justifyCenter" title="Align Center"><i class="fa fa-align-center"></i></button>
                                    <button type="button" class="rte-btn" data-cmd="justifyRight" title="Align Right"><i class="fa fa-align-right"></i></button>
                                    <button type="button" class="rte-btn" data-cmd="justifyFull" title="Justify"><i class="fa fa-align-justify"></i></button>
                                    <span class="rte-divider"></span>
                                    <button type="button" class="rte-btn" data-cmd="insertUnorderedList" title="Bullet List"><i class="fa fa-list-ul"></i></button>
                                    <button type="button" class="rte-btn" data-cmd="insertOrderedList" title="Numbered List"><i class="fa fa-list-ol"></i></button>
                                    <span class="rte-divider"></span>
                                    <button type="button" class="rte-btn" data-cmd="createLink" title="Insert Link"><i class="fa fa-link"></i></button>
                                    <button type="button" class="rte-btn" data-cmd="insertImage" title="Insert Image"><i class="fa fa-image"></i></button>
                                    <button type="button" class="rte-btn" data-cmd="insertVideo" title="Insert Video"><i class="fa fa-video"></i></button>
                                    <button type="button" class="rte-btn" data-cmd="sourceCode" title="View Source"><i class="fa fa-code"></i></button>
                                    <button type="button" class="btn-rte-premade" title="Pre-Made Elements"><i class="fa fa-cube"></i> Pre-Made Elements</button>
                                    <button type="button" class="rte-btn" data-cmd="insertEmoji" title="Emoji">😊</button>
                                </div>
                                <div class="rte-editor-area" id="upgradeHeaderEditor" contenteditable="true" spellcheck="true"></div>
                                <input type="hidden" id="upgrade_page_header_content" name="upgrade_page_header_content" value="">
                                <div class="rte-footer-bar">
                                    <span id="upgradeHeaderCharCount">Characters : 0</span>
                                </div>
                            </div>
                            <span class="helper-text mb-3">Text entered here will display above the available upgrade options on the upgrade page.</span>

                            <!-- Rich Text Editor 2: Description Why Members Should Upgrade to This Plan -->
                            <div class="sub-section-title mt-4">Description Why Members Should Upgrade to This Plan</div>
                            <div class="rte-container">
                                <div class="rte-toolbar" data-editor="upgradeDescEditor">
                                    <button type="button" class="rte-btn" data-cmd="undo" title="Undo"><i class="fa fa-undo"></i></button>
                                    <button type="button" class="rte-btn" data-cmd="redo" title="Redo"><i class="fa fa-repeat"></i></button>
                                    <span class="rte-divider"></span>
                                    <select class="rte-select" data-cmd="fontName" title="Font Family">
                                        <option value="Arial">Font Family</option>
                                        <option value="Arial">Arial</option>
                                        <option value="Inter">Inter</option>
                                        <option value="Georgia">Georgia</option>
                                        <option value="Tahoma">Tahoma</option>
                                        <option value="Verdana">Verdana</option>
                                    </select>
                                    <span class="rte-divider"></span>
                                    <button type="button" class="rte-btn" data-cmd="bold" title="Bold"><strong>B</strong></button>
                                    <button type="button" class="rte-btn" data-cmd="italic" title="Italic"><em>I</em></button>
                                    <button type="button" class="rte-btn" data-cmd="underline" title="Underline"><u>U</u></button>
                                    <select class="rte-select" data-cmd="fontSize" title="Font Size">
                                        <option value="3">Size</option>
                                        <option value="1">10px</option>
                                        <option value="2">12px</option>
                                        <option value="3">14px</option>
                                        <option value="4">16px</option>
                                        <option value="5">18px</option>
                                        <option value="6">24px</option>
                                    </select>
                                    <span class="rte-divider"></span>
                                    <button type="button" class="rte-btn" data-cmd="justifyLeft" title="Align Left"><i class="fa fa-align-left"></i></button>
                                    <button type="button" class="rte-btn" data-cmd="justifyCenter" title="Align Center"><i class="fa fa-align-center"></i></button>
                                    <button type="button" class="rte-btn" data-cmd="justifyRight" title="Align Right"><i class="fa fa-align-right"></i></button>
                                    <button type="button" class="rte-btn" data-cmd="justifyFull" title="Justify"><i class="fa fa-align-justify"></i></button>
                                    <span class="rte-divider"></span>
                                    <button type="button" class="rte-btn" data-cmd="insertUnorderedList" title="Bullet List"><i class="fa fa-list-ul"></i></button>
                                    <button type="button" class="rte-btn" data-cmd="insertOrderedList" title="Numbered List"><i class="fa fa-list-ol"></i></button>
                                    <span class="rte-divider"></span>
                                    <button type="button" class="rte-btn" data-cmd="createLink" title="Insert Link"><i class="fa fa-link"></i></button>
                                    <button type="button" class="rte-btn" data-cmd="insertImage" title="Insert Image"><i class="fa fa-image"></i></button>
                                    <button type="button" class="rte-btn" data-cmd="insertVideo" title="Insert Video"><i class="fa fa-video"></i></button>
                                    <button type="button" class="rte-btn" data-cmd="sourceCode" title="View Source"><i class="fa fa-code"></i></button>
                                    <button type="button" class="btn-rte-premade" title="Pre-Made Elements"><i class="fa fa-cube"></i> Pre-Made Elements</button>
                                    <button type="button" class="rte-btn" data-cmd="insertEmoji" title="Emoji">😊</button>
                                </div>
                                <div class="rte-editor-area" id="upgradeDescEditor" contenteditable="true" spellcheck="true"></div>
                                <input type="hidden" id="upgrade_page_description" name="upgrade_page_description" value="">
                                <div class="rte-footer-bar">
                                    <span id="upgradeDescCharCount">Characters : 0</span>
                                </div>
                            </div>

                        </div><!-- /section-body-wrapper -->

                    </div><!-- /#tabSignups -->


                    <!-- =======================================================
                         TAB 2: PROFILE PAGE
                         ======================================================= -->
                    <div id="tabProfile" class="tab-pane">

                        <!-- Section A: Select What Displays in the "Overview" Tab -->
                        <div class="section-heading-bar">
                            <span>Select What Displays in the &quot;Overview&quot; Tab</span>
                        </div>
                        <div class="section-body-wrapper">
                            <!-- Information Message -->
                            <div class="overview-info-alert">
                                <i class="fa fa-info-circle"></i>
                                <span>Select the order of items that display in the main &quot;Overview&quot; tab on member profile pages</span>
                            </div>

                            <!-- Positions Dropdowns Container -->
                            <div class="overview-positions-card">
                                <div class="overview-positions-row">
                                    <div class="overview-pos-col">
                                        <label for="overview_pos_1">Position 1</label>
                                        <select id="overview_pos_1" name="overview_pos_1" class="section_position form-control-select" data-position="1">
                                            <option value="empty">Hide Section</option>
                                            <option value="location_map" selected>Location Map</option>
                                            <option value="user_quote">User Quote</option>
                                            <option value="contact_details">Contact Details</option>
                                            <option value="listing_details">Listing Details</option>
                                            <option value="about">About Me</option>
                                            <option value="list_services_areas">List Service Areas</option>
                                        </select>
                                    </div>
                                    <div class="overview-pos-col">
                                        <label for="overview_pos_2">Position 2</label>
                                        <select id="overview_pos_2" name="overview_pos_2" class="section_position form-control-select" data-position="2">
                                            <option value="empty">Hide Section</option>
                                            <option value="location_map">Location Map</option>
                                            <option value="user_quote" selected>User Quote</option>
                                            <option value="contact_details">Contact Details</option>
                                            <option value="listing_details">Listing Details</option>
                                            <option value="about">About Me</option>
                                            <option value="list_services_areas">List Service Areas</option>
                                        </select>
                                    </div>
                                    <div class="overview-pos-col">
                                        <label for="overview_pos_3">Position 3</label>
                                        <select id="overview_pos_3" name="overview_pos_3" class="section_position form-control-select" data-position="3">
                                            <option value="empty">Hide Section</option>
                                            <option value="location_map">Location Map</option>
                                            <option value="user_quote">User Quote</option>
                                            <option value="contact_details">Contact Details</option>
                                            <option value="listing_details">Listing Details</option>
                                            <option value="about" selected>About Me</option>
                                            <option value="list_services_areas">List Service Areas</option>
                                        </select>
                                    </div>
                                    <div class="overview-pos-col">
                                        <label for="overview_pos_4">Position 4</label>
                                        <select id="overview_pos_4" name="overview_pos_4" class="section_position form-control-select" data-position="4">
                                            <option value="empty">Hide Section</option>
                                            <option value="location_map">Location Map</option>
                                            <option value="user_quote">User Quote</option>
                                            <option value="contact_details">Contact Details</option>
                                            <option value="listing_details" selected>Listing Details</option>
                                            <option value="about">About Me</option>
                                            <option value="list_services_areas">List Service Areas</option>
                                        </select>
                                    </div>
                                    <div class="overview-pos-col">
                                        <label for="overview_pos_5">Position 5</label>
                                        <select id="overview_pos_5" name="overview_pos_5" class="section_position form-control-select" data-position="5">
                                            <option value="empty">Hide Section</option>
                                            <option value="location_map">Location Map</option>
                                            <option value="user_quote">User Quote</option>
                                            <option value="contact_details">Contact Details</option>
                                            <option value="listing_details">Listing Details</option>
                                            <option value="about">About Me</option>
                                            <option value="list_services_areas" selected>List Service Areas</option>
                                        </select>
                                    </div>
                                    <div class="overview-pos-col">
                                        <label for="overview_pos_6">Position 6</label>
                                        <select id="overview_pos_6" name="overview_pos_6" class="section_position form-control-select" data-position="6">
                                            <option value="empty">Hide Section</option>
                                            <option value="location_map">Location Map</option>
                                            <option value="user_quote">User Quote</option>
                                            <option value="contact_details" selected>Contact Details</option>
                                            <option value="listing_details">Listing Details</option>
                                            <option value="about">About Me</option>
                                            <option value="list_services_areas">List Service Areas</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <!-- Underlying Database Order Fields for Two-Way Synchronization -->
                            <input type="hidden" id="location_map_order" name="location_map_order" value="1">
                            <input type="hidden" id="user_quote_order" name="user_quote_order" value="2">
                            <input type="hidden" id="contact_details_order" name="contact_details_order" value="6">
                            <input type="hidden" id="listing_details_order" name="listing_details_order" value="4">
                            <input type="hidden" id="about_order" name="about_order" value="3">
                            <input type="hidden" id="list_services_areas_order" name="list_services_areas_order" value="5">
                        </div>

                        <!-- Section B: Select Member Information to Display on Profiles -->
                        <div class="section-heading-bar">
                            <span>Select Member Information to Display on Profiles</span>
                        </div>
                        <div class="section-body-wrapper">
                            <div class="row g-3">
                                <!-- Show Website Link -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show Website Link</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="profile_show_website_yes" name="profile_show_website" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="profile_show_website_no" name="profile_show_website" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, the member's company website link will display on their profile.</span>
                                    </div>
                                </div>

                                <!-- Show Social Media Links -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show Social Media Links</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="profile_show_social_yes" name="profile_show_social" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="profile_show_social_no" name="profile_show_social" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, the member's social media links will display on their profile.</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <!-- Show Phone Number -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show Phone Number</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="profile_show_phone_yes" name="profile_show_phone" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="profile_show_phone_no" name="profile_show_phone" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, the member's phone number will display on their profile.</span>
                                    </div>
                                </div>

                                <!-- Show Street Address -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show Street Address</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="profile_layout_1" name="profile_layout" value="1" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="profile_layout_0" name="profile_layout" value="0"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, the member's address will display on their profile.</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <!-- Show "Specialties" Tab -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show &quot;Specialties&quot; Tab</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="profile_show_specialties_yes" name="profile_show_specialties" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="profile_show_specialties_no" name="profile_show_specialties" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">Select NO to hide the &quot;Specialties&quot; (Sub Categories) tab that appears on member profile pages by default.</span>
                                    </div>
                                </div>

                                <!-- Show "Click-to-Call" Button -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show &quot;Click-to-Call&quot; Button</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="profile_show_click_to_call_yes" name="profile_show_click_to_call" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="profile_show_click_to_call_no" name="profile_show_click_to_call" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, the &quot;Click to Call&quot; button will display for the member's phone number.</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section C: Page Display Settings -->
                        <div class="section-heading-bar">
                            <span>Page Display Settings</span>
                        </div>
                        <div class="section-body-wrapper">
                            <div class="row g-3">
                                <!-- Profile Page Sidebar -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <label for="profile_sidebar" class="box-label mb-0">Profile Page Sidebar</label>
                                            <a href="#" class="edit-sidebar-link" target="_blank">Edit Sidebar <i class="fa fa-external-link"></i></a>
                                        </div>
                                        <select id="profile_sidebar" name="profile_sidebar" class="form-control-select">
                                            <option value="">No Sidebar</option>
                                            <?php foreach (($options['sidebars'] ?? []) as $sbName): ?>
                                                <option value="<?= htmlspecialchars($sbName) ?>"><?= htmlspecialchars($sbName) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- "Make a Connection" / "Claim Listing" Banner Position -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="profile_connection_banner_position" class="box-label">&quot;Make a Connection&quot; / &quot;Claim Listing&quot; Banner Position</label>
                                        <select id="profile_connection_banner_position" name="profile_connection_banner_position" class="form-control-select">
                                            <?php foreach (mp_banner_pos_map() as $bpCode => $bpLbl): ?>
                                                <option value="<?= htmlspecialchars($bpCode) ?>"><?= htmlspecialchars($bpLbl) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <!-- Show Breadcrumbs -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show Breadcrumbs</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="profile_show_breadcrumbs_yes" name="profile_show_breadcrumbs" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="profile_show_breadcrumbs_no" name="profile_show_breadcrumbs" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, breadcrumbs will display on the member's public profile.</span>
                                    </div>
                                </div>

                                <!-- Show "Send Message" Buttons & Forms -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show &quot;Send Message&quot; Buttons &amp; Forms</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="profile_show_send_message_yes" name="profile_show_send_message" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="profile_show_send_message_no" name="profile_show_send_message" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to NO, all links and contact forms to send these members a direct message will be hidden.</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <!-- Enable Private Chat Messages -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Enable Private Chat Messages</label>
                                        <div class="checkbox-stack">
                                            <label class="checkbox-label-item">
                                                <input type="checkbox" id="profile_chat_receive" name="profile_chat_receive">
                                                <span>Enable Receiving Chat Messages</span>
                                            </label>
                                            <label class="checkbox-label-item">
                                                <input type="checkbox" id="profile_chat_send" name="profile_chat_send">
                                                <span>Enable Sending Chat Messages</span>
                                            </label>
                                        </div>
                                        <span class="helper-text">Control whether members on this plan can receive and/or send private chat messages.</span>
                                    </div>
                                </div>

                                <!-- Show Banner Ads On Profile -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show Banner Ads On Profile</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="profile_show_banner_ads_yes" name="profile_show_banner_ads" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="profile_show_banner_ads_no" name="profile_show_banner_ads" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, valid banner ad widgets will display on the member's profile page on their post details pages.</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <!-- Hide Website Header -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Hide Website Header</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="page_header_1" name="page_header" value="1"> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="page_header_0" name="page_header" value="0" checked> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, this will hide the website header for this Membership Plan on their profile page.</span>
                                    </div>
                                </div>

                                <!-- Hide Website Footer -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Hide Website Footer</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="page_footer_1" name="page_footer" value="1"> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="page_footer_0" name="page_footer" value="0" checked> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, this will hide the website footer for this Membership Plan on their profile page.</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section D: Member Review Settings -->
                        <div class="section-heading-bar">
                            <span>Member Review Settings</span>
                        </div>
                        <div class="section-body-wrapper">
                            <div class="row g-3">
                                <!-- Enable Receiving Reviews -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Enable Receiving Reviews</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="reviews_enable_receiving_yes" name="reviews_enable_receiving" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="reviews_enable_receiving_no" name="reviews_enable_receiving" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, the members in this Membership Plan can receive reviews on their profile pages.</span>
                                    </div>
                                </div>

                                <!-- Require All Reviews To be Approved by Admin First -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Require All Reviews To be Approved by Admin First</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="reviews_require_approval_yes" name="reviews_require_approval" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="reviews_require_approval_no" name="reviews_require_approval" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If YES, admins will be required to manually approve reviews before they are published.</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <!-- Hide Reviews Star Rating Options (Toggle) -->
                                <div class="col-md-6">
                                    <div class="form-box toggle-switch-card">
                                        <label class="box-label">Hide Reviews Star Rating Options</label>
                                        <div class="toggle-btn-wrapper">
                                            <div class="toggle-switch" id="toggle_hide_reviews_rating_options" onclick="toggleSwitch('hide_reviews_rating_options')">
                                                <span class="toggle-knob"></span>
                                                <span class="toggle-text" id="label_hide_reviews_rating_options">OFF</span>
                                            </div>
                                            <input type="hidden" id="hide_reviews_rating_options" name="hide_reviews_rating_options" value="0">
                                        </div>
                                    </div>
                                </div>

                                <!-- Ability to Accept and Delete Reviews (Toggle) -->
                                <div class="col-md-6">
                                    <div class="form-box toggle-switch-card">
                                        <label class="box-label">Ability to Accept and Delete Reviews</label>
                                        <div class="toggle-btn-wrapper">
                                            <div class="toggle-switch is-on" id="toggle_reviews_accept_delete" onclick="toggleSwitch('reviews_accept_delete')">
                                                <span class="toggle-knob"></span>
                                                <span class="toggle-text" id="label_reviews_accept_delete">ON</span>
                                            </div>
                                            <input type="hidden" id="reviews_accept_delete" name="reviews_accept_delete" value="yes">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <!-- Member Can Reply Reviews -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Member Can Reply Reviews</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="reviews_member_reply_yes" name="reviews_member_reply" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="reviews_member_reply_no" name="reviews_member_reply" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If YES, these members can write public replies to the individual reviews they receive.</span>
                                    </div>
                                </div>

                                <!-- Allow Image Uploads With Reviews -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Allow Image Uploads With Reviews</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="allow_review_images_1" name="allow_review_images" value="1"> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="allow_review_images_0" name="allow_review_images" value="0" checked> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, for the website's protection only logged in users will be allowed to add images.</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section E: Membership Plan Badges -->
                        <div class="section-heading-bar">
                            <span>Membership Plan Badges</span>
                        </div>
                        <div class="section-body-wrapper">
                            <div class="row g-4 badges-row">
                                <!-- Profile Page Badge -->
                                <div class="col-md-4 badge-col">
                                    <div class="badge-card">
                                        <h3 class="badge-title">Profile Page Badge</h3>
                                        <div class="badge-preview-wrap">
                                            <img id="preview_profile_badge" src="" alt="Profile Page Badge" class="badge-img badge-img-small">
                                        </div>
                                        <div class="badge-actions-row">
                                            <input type="file" id="file_profile_badge" class="badge-file-input" accept="image/*" style="display:none" onchange="handleBadgeUpload('file_profile_badge', 'preview_profile_badge', 'badge_profile_badge')">
                                            <button type="button" class="btn-badge-upload" onclick="document.getElementById('file_profile_badge').click()">
                                                <i class="fa fa-cloud-upload-alt"></i> Replace Image
                                            </button>
                                            <button type="button" class="btn-badge-delete" onclick="removeBadge('profile_badge')" title="Delete Badge">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                        <input type="hidden" id="badge_profile_badge" name="badge_profile_badge" value="">
                                        <div class="badge-size-helper">Recommended size 50px x 50px</div>
                                    </div>
                                </div>

                                <!-- Search Results Badge -->
                                <div class="col-md-4 badge-col">
                                    <div class="badge-card">
                                        <h3 class="badge-title">Search Results Badge</h3>
                                        <div class="badge-preview-wrap">
                                            <img id="preview_search_badge" src="" alt="Search Results Badge" class="badge-img badge-img-small">
                                        </div>
                                        <div class="badge-actions-row">
                                            <input type="file" id="file_search_badge" class="badge-file-input" accept="image/*" style="display:none" onchange="handleBadgeUpload('file_search_badge', 'preview_search_badge', 'badge_search_badge')">
                                            <button type="button" class="btn-badge-upload" onclick="document.getElementById('file_search_badge').click()">
                                                <i class="fa fa-cloud-upload-alt"></i> Replace Image
                                            </button>
                                            <button type="button" class="btn-badge-delete" onclick="removeBadge('search_badge')" title="Delete Badge">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                        <input type="hidden" id="badge_search_badge" name="badge_search_badge" value="">
                                        <div class="badge-size-helper">Recommended size 50px x 50px</div>
                                    </div>
                                </div>

                                <!-- Member Dashboard Badge -->
                                <div class="col-md-4 badge-col">
                                    <div class="badge-card">
                                        <h3 class="badge-title">Member Dashboard Badge</h3>
                                        <div class="badge-preview-wrap">
                                            <img id="preview_dashboard_member_badge" src="" alt="Member Dashboard Badge" class="badge-img badge-img-large">
                                        </div>
                                        <div class="badge-actions-row">
                                            <input type="file" id="file_dashboard_member_badge" class="badge-file-input" accept="image/*" style="display:none" onchange="handleBadgeUpload('file_dashboard_member_badge', 'preview_dashboard_member_badge', 'dashboard_member_badge')">
                                            <button type="button" class="btn-badge-upload" id="btn_upload_dashboard_member_badge" onclick="document.getElementById('file_dashboard_member_badge').click()">
                                                <i class="fa fa-cloud-upload-alt"></i> Replace Image
                                            </button>
                                            <button type="button" class="btn-badge-delete" onclick="removeBadge('dashboard_member_badge')" title="Delete Badge">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                        <input type="hidden" id="dashboard_member_badge" name="dashboard_member_badge" value="">
                                        <div class="badge-size-helper">Recommended size 250px x 250px</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div><!-- /#tabProfile -->


                    <!-- =======================================================
                         TAB 3: MEMBER'S DASHBOARD
                         ======================================================= -->
                    <div id="tabDashboard" class="tab-pane">

                        <!-- SECTION A: Select Information You Want to Collect -->
                        <div class="section-heading-bar">
                            <span>Select Information You Want to Collect</span>
                        </div>
                        <div class="section-body-wrapper">
                            <div class="row g-3">
                                <!-- Enable Contact Details Section -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Enable Contact Details Section</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="enable_contact_details_yes" name="enable_contact_details" value="yes" checked>
                                                <span>Yes &mdash; Required for Profiles to Function Properly</span>
                                            </label>
                                        </div>
                                        <span class="helper-text">Required because it saves the minimum information required for a member record.</span>
                                    </div>
                                </div>
                                <!-- Contact Details Form -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <div class="form-box-header-row">
                                            <label class="box-label">Contact Details Form</label>
                                            <a href="formView.php?form_name=listing_contact_details" target="_blank" class="form-box-link">Edit Form <i class="fa fa-external-link"></i></a>
                                        </div>
                                        <select class="form-control-select" id="contact_details_form" name="contact_details_form">
                                            <?php foreach (($options['contact_forms'] ?? []) as $cf): ?>
                                                <option value="<?= htmlspecialchars($cf['form_name']) ?>"><?= htmlspecialchars($cf['label']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <span class="helper-text">Form used in Contact Details tab of Member Dashboard. If empty will use the default form &quot;Listing - Contact Details - Member&quot;</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <!-- Enable Additional Listing Details Section -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Enable Additional Listing Details Section</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="enable_additional_details_yes" name="enable_additional_details" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="enable_additional_details_no" name="enable_additional_details" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">Shows/Hides the Additional Listing Details Tab in the Member Profile.</span>
                                    </div>
                                </div>
                                <!-- Additional Details Form -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <div class="form-box-header-row">
                                            <label class="box-label">Additional Details Form</label>
                                            <a href="formView.php?form_name=member_listing_details" target="_blank" class="form-box-link">Edit Form <i class="fa fa-external-link"></i></a>
                                        </div>
                                        <select class="form-control-select" id="additional_details_form" name="additional_details_form">
                                            <?php foreach (($options['listing_forms'] ?? []) as $lf): ?>
                                                <option value="<?= htmlspecialchars($lf['form_name']) ?>"><?= htmlspecialchars($lf['label']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <span class="helper-text">Form used in Additional Details tab of Member Dashboard. If empty will use the default form &quot;Listing - Additional Details - Member&quot;</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <!-- Enable About Me Section -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Enable About Me Section</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="enable_about_me_yes" name="enable_about_me" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="enable_about_me_no" name="enable_about_me" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">Shows/Hides the About Tab in the Member Profile</span>
                                    </div>
                                </div>
                                <!-- About Me Form -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <div class="form-box-header-row">
                                            <label class="box-label">About Me Form</label>
                                            <a href="formView.php?form_name=about" target="_blank" class="form-box-link">Edit Form <i class="fa fa-external-link"></i></a>
                                        </div>
                                        <select class="form-control-select" id="about_me_form" name="about_me_form">
                                            <?php foreach (($options['about_forms'] ?? []) as $af): ?>
                                                <option value="<?= htmlspecialchars($af['form_name']) ?>"><?= htmlspecialchars($af['label']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <span class="helper-text">Form used in About Me tab of Member Dashboard. If empty will use the default form &quot;Listing - About - Member&quot;</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SECTION B: Profile Photo Uploads -->
                        <div class="section-heading-bar">
                            <span>Profile Photo Uploads</span>
                        </div>
                        <div class="section-body-wrapper">
                            <div class="row g-3">
                                <!-- Enable Profile Photo Upload -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Enable Profile Photo Upload</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="enable_profile_photo_yes" name="enable_profile_photo" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="enable_profile_photo_no" name="enable_profile_photo" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">Shows/Hides the Profile Photo Upload option in the Profile Photo Tab in the Member's dashboard.<br><strong>NOTE:</strong> If both, Profile Photo and Company Logo are Disabled, the Profile Photo Tab will be hidden.</span>
                                    </div>
                                </div>
                                <!-- Enable Logo Upload -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Enable Logo Upload</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="enable_logo_upload_yes" name="enable_logo_upload" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="enable_logo_upload_no" name="enable_logo_upload" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">Shows/Hides the Company Logo Upload option in the Profile Photo Tab in the member' dashboard.<br><strong>NOTE:</strong> If both, Profile Photo and Company Logo are Disabled, the Profile Photo Tab will be hidden.</span>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-3">
                                <!-- Enable Profile Cover Photo -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Enable Profile Cover Photo</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="enable_cover_photo_yes" name="enable_cover_photo" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="enable_cover_photo_no" name="enable_cover_photo" value="no"> No
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SECTION C: Dashboard Display Settings -->
                        <div class="section-heading-bar">
                            <span>Dashboard Display Settings</span>
                        </div>
                        <div class="section-body-wrapper">
                            <div class="row g-3">
                                <!-- Show Profile Completeness Checklist -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show Profile Completeness Checklist</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_profile_checklist_yes" name="show_profile_checklist" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_profile_checklist_no" name="show_profile_checklist" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, will display Profile Steps module in member's dashboard.</span>
                                    </div>
                                </div>
                                <!-- Show Profile Completeness Progress Bar -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show Profile Completeness Progress Bar</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_profile_progress_bar_yes" name="show_profile_progress_bar" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_profile_progress_bar_no" name="show_profile_progress_bar" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, will display Progress Bar module in member's dashboard.</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <!-- Show "Publish Content" Quick Links -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show &quot;Publish Content&quot; Quick Links</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_publish_content_yes" name="show_publish_content" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_publish_content_no" name="show_publish_content" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, will display ADD CONTENT module in member's dashboard.</span>
                                    </div>
                                </div>
                                <!-- Show "Manage Listing" Quick Links -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show &quot;Manage Listing&quot; Quick Links</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_manage_listing_yes" name="show_manage_listing" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_manage_listing_no" name="show_manage_listing" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, will display Manage Listing module in member's dashboard.</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <!-- Show "Account Details" Snapshot -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show &quot;Account Details&quot; Snapshot</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_account_snapshot_yes" name="show_account_snapshot" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_account_snapshot_no" name="show_account_snapshot" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, will display Account Details module in member's dashboard.</span>
                                    </div>
                                </div>
                                <!-- Show Embeddable Member Badge Module -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show Embeddable Member Badge Module</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_member_badge_yes" name="show_member_badge" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_member_badge_no" name="show_member_badge" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, will display Member Badge module in member's dashboard.</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <!-- Show "QR Code" Module -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show &quot;QR Code&quot; Module</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_qr_code_yes" name="show_qr_code" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_qr_code_no" name="show_qr_code" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, will display QR Code module in member's dashboard.</span>
                                    </div>
                                </div>
                                <!-- Show "Recent Transactions" Module (Default NO) -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show &quot;Recent Transactions&quot; Module</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_recent_transactions_yes" name="show_recent_transactions" value="yes"> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_recent_transactions_no" name="show_recent_transactions" value="no" checked> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, will display mini recent transaction module in member's dashboard.</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SECTION D: Custom Dashboard Content -->
                        <div class="section-heading-bar">
                            <span>Custom Dashboard Content</span>
                        </div>
                        <div class="section-body-wrapper">
                            <!-- Logged In Member Main Menu -->
                            <div class="form-box">
                                <label class="box-label">Logged In Member Main Menu</label>
                                <select class="form-control-select" id="member_main_menu" name="member_main_menu">
                                    <option value="">None Selected</option>
                                    <option value="hidden_admin_menu">Hide Menu</option>
                                    <?php foreach (($options['menus'] ?? []) as $mn): ?>
                                        <?php if (in_array($mn['menu_name'], ['footer_menu', 'header_mini_nav', 'hidden_admin_menu'], true)) continue; ?>
                                        <option value="<?= htmlspecialchars($mn['menu_name']) ?>"><?= htmlspecialchars(($mn['menu_title'] ?: $mn['menu_name']) . ' (' . $mn['menu_name'] . ')') ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <span class="helper-text">Select a Main Menu to display when a member in this plan is logged in. Only Menus that include &quot;Main Menu&quot; in their name appear as options here</span>
                            </div>

                            <!-- Dashboard Header Content -->
                            <div class="form-box">
                                <label class="box-label">Dashboard Header Content</label>
                                <select class="form-control-select" id="user_dashboard_header_widget" name="user_dashboard_header_widget">
                                    <option value=" ">None Selected</option>
                                    <option value="dashboard_header_custom">Use Text Editor</option>
                                    <optgroup label="Use Custom Widget">
                                        <?php
                                        $dashHeadWidgets = $options['custom_widgets'] ?? [];
                                        if (empty($dashHeadWidgets) && !empty($options['widgets'])) {
                                            foreach ($options['widgets'] as $w) {
                                                $wn = is_array($w) ? ($w['widget_name'] ?? '') : (string)$w;
                                                if ($wn !== '' && stripos($wn, 'DISABLED') !== 0) {
                                                    $dashHeadWidgets[] = $wn;
                                                }
                                            }
                                        }
                                        foreach ($dashHeadWidgets as $wdgName):
                                            $wn = is_array($wdgName) ? ($wdgName['widget_name'] ?? '') : (string)$wdgName;
                                            if ($wn === '' || stripos($wn, 'DISABLED') === 0) continue;
                                        ?>
                                            <option value="<?= htmlspecialchars($wn) ?>"><?= htmlspecialchars($wn) ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                </select>
                                <span class="helper-text">Select a CUSTOM WIDGET to display in the dashboard header.</span>
                            </div>

                            <!-- Dashboard Footer Content -->
                            <div class="form-box">
                                <label class="box-label">Dashboard Footer Content</label>
                                <select class="form-control-select" id="dashboard_footer_type" name="dashboard_footer_type">
                                    <option value="None Selected" selected>None Selected</option>
                                    <option value="dashboard_header_custom">Use Text Editor</option>
                                    <?php foreach (($options['widgets'] ?? []) as $wdg): ?>
                                        <option value="<?= htmlspecialchars($wdg['widget_name']) ?>"><?= htmlspecialchars($wdg['widget_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <span class="helper-text">Select a CUSTOM WIDGET to display in the dashboard footer.</span>
                            </div>
                        </div>

                        <!-- SECTION E: Additional Settings -->
                        <div class="section-heading-bar">
                            <span>Additional Settings</span>
                        </div>
                        <div class="section-body-wrapper">
                            <div class="row g-3">
                                <!-- Show Links to Manage Billing Information -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show Links to Manage Billing Information</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_manage_billing_yes" name="show_manage_billing" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_manage_billing_no" name="show_manage_billing" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to NO, links to the Billing Details page in the member dashboard will be hidden - members will not be able to pay overdue invoices or manage their credit card on file.</span>
                                    </div>
                                </div>
                                <!-- Show "Manage Leads" Link in Account Sidemenu -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show &quot;Manage Leads&quot; Link In Account Sidemenu</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_manage_leads_yes" name="show_manage_leads" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_manage_leads_no" name="show_manage_leads" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to NO, the &quot;Manage Leads&quot; link in the member account sidemenu will be hidden.</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <!-- Show Banner Ads In Dashboard (Default NO) -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show Banner Ads In Dashboard</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_dashboard_banner_ads_yes" name="show_dashboard_banner_ads" value="yes"> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_dashboard_banner_ads_no" name="show_dashboard_banner_ads" value="no" checked> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, any valid banner ad widgets will display in the member's dashboard area.</span>
                                    </div>
                                </div>
                                <!-- Enable Profile Statistics -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Enable Profile Statistics</label>
                                        <select class="form-control-select" id="enable_profile_statistics" name="enable_profile_statistics">
                                            <option value="0">Disabled</option>
                                            <option value="1">Enable For Member And Admin</option>
                                            <option value="2" selected="">Enable Only For Admin</option>
                                        </select>
                                        <span class="helper-text">Select who can view the Profile Statistics for Members in this Plan. Select &quot;Disabled&quot; to disable tracking and display for these Members.</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <!-- Sign In with Social Login -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Sign In with Social Login</label>
                                        <div class="social-login-warning">
                                            To enable social login, website must be on live domain and SSL installed.
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <!-- Enable Personal Post Feed -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Enable Personal Post Feed</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="enable_personal_post_feed_yes" name="enable_personal_post_feed" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="enable_personal_post_feed_no" name="enable_personal_post_feed" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, the member can access a personal post feed based on members they bookmarked.</span>
                                    </div>
                                </div>
                                <!-- Stock Images Libraries -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Stock Images Libraries</label>
                                        <div class="stock-images-grid">
                                            <label class="checkbox-label-item">
                                                <input type="checkbox" id="stock_lib_pexel" name="stock_lib_pexel" checked>
                                                <span>Pexel</span>
                                            </label>
                                            <label class="checkbox-label-item">
                                                <input type="checkbox" id="stock_lib_pixabay" name="stock_lib_pixabay" checked>
                                                <span>Pixabay</span>
                                            </label>
                                            <label class="checkbox-label-item">
                                                <input type="checkbox" id="stock_lib_giphy" name="stock_lib_giphy" checked>
                                                <span>Giphy</span>
                                            </label>
                                            <label class="checkbox-label-item">
                                                <input type="checkbox" id="stock_lib_unsplash" name="stock_lib_unsplash" checked>
                                                <span>Unsplash</span>
                                            </label>
                                        </div>
                                        <span class="helper-text">Select photo libraries users can access. At least 1 needs to be selected to access any stock photo libraries.</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <!-- Show "Business Toolkit" Offers -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Show &quot;Business Toolkit&quot; Offers</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_business_toolkit_yes" name="show_business_toolkit" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="show_business_toolkit_no" name="show_business_toolkit" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, a sidemenu link for &quot;Business Toolkit&quot; will display in the member dashboard. This page will display all the enabled affiliate partnership offers. <a href="manageOffers.php" target="_blank" class="form-inline-link">Manage Offers <i class="fa fa-external-link"></i></a></span>
                                    </div>
                                </div>
                                <!-- Verify Listing -->
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Verify Listing</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="verify_listing_yes" name="verify_listing" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="verify_listing_no" name="verify_listing" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If set to YES, members can verify their listing / business with you.</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div><!-- /#tabDashboard -->


                    <!-- =======================================================
                         TAB 4: SEARCH VISIBILITY
                         ======================================================= -->
                    <!-- =======================================================
                         TAB 4: SEARCH VISIBILITY
                         ======================================================= -->
                    <div id="tabSearch" class="tab-pane">

                        <!-- SECTION A: Set Visibility Rules -->
                        <div class="section-heading-bar">
                            <span>Set Visibility Rules</span>
                        </div>
                        <div class="section-body-wrapper">
                            <!-- Row 1: Are These Members Searchable on the Website? -->
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Are These Members Searchable on the Website?</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="searchable_yes" name="searchable" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="searchable_no" name="searchable" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If YES, these members will display in search results with other members.</span>
                                        <span class="helper-text mt-0">If set to &quot;No,&quot; these members will not appear in search results, and their profile pages will be hidden.</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <!-- Empty column to match Reference Screenshot -->
                                </div>
                            </div>

                            <!-- Row 2: Can Unregistered Visitors View & Members-Only Access -->
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label class="box-label">Can Unregistered Visitors View These Members in Search Results?</label>
                                        <div class="radio-group-horizontal">
                                            <label class="radio-label-item">
                                                <input type="radio" id="search_unregistered_view_yes" name="search_unregistered_view" value="yes" checked> Yes
                                            </label>
                                            <label class="radio-label-item">
                                                <input type="radio" id="search_unregistered_view_no" name="search_unregistered_view" value="no"> No
                                            </label>
                                        </div>
                                        <span class="helper-text">If YES, these members will display in search results for users that are not logged in</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="membership_restriction_input" class="box-label"><i class="fa fa-lock" style="font-size: 11px; margin-right: 4px;"></i>Members-Only Access</label>
                                        <div class="action-links-container single-column-action-links listing-members-only container-lg" id="membersOnlyAccessContainer" style="cursor: pointer; position: relative; user-select: none;">
                                            <span id="membersOnlyAccessTriggerText">Select Members Only Restrictions</span>
                                            <i class="fa fa-caret-down pull-right" aria-hidden="true"></i>
                                            <div class="action-links" id="membersOnlyAccessDropdown" style="display: none; margin-right: 1px; border-radius: 0px 0px 5px 5px;">
                                                <label>
                                                    <input type="checkbox" name="membership_restriction[]" value="profile_pages" attr-field-name="membership_restriction" attr-always-on-value="1" attr-permission-restriction="profile_pages" class="membership_restriction_checkbox">
                                                    Protect Profile Pages
                                                </label>
                                                <label>
                                                    <input type="checkbox" name="membership_restriction[]" value="contact_page" attr-field-name="membership_restriction" attr-always-on-value="2" attr-permission-restriction="contact_page" class="membership_restriction_checkbox">
                                                    Protect Contact Page
                                                </label>
                                                <label>
                                                    <input type="checkbox" name="membership_restriction[]" value="review_page" attr-field-name="membership_restriction" attr-always-on-value="3" attr-permission-restriction="review_page" class="membership_restriction_checkbox">
                                                    Protect Write a Review Page
                                                </label>
                                            </div>
                                            <span class="help-block">Select if Member Profile Pages are public or only visible to logged in members.</span>
                                            <input name="membership_restriction" id="membership_restriction_input" hidden type="text" value="0">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Row 3: Hide Member Profile from Search Engines & Add NOFOLLOW -->
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <div class="form-box toggle-switch-card">
                                        <label class="box-label">Hide Member Profile from Search Engines?</label>
                                        <div class="toggle-btn-wrapper">
                                            <div class="toggle-switch" id="toggle_search_hide_search_engines" onclick="toggleSwitch('search_hide_search_engines')">
                                                <span class="toggle-knob"></span>
                                                <span class="toggle-text" id="label_search_hide_search_engines">OFF</span>
                                            </div>
                                            <input type="hidden" id="search_hide_search_engines" name="search_hide_search_engines" value="no">
                                        </div>
                                        <span class="helper-text">If YES, adds noindex, nofollow to member&#39;s profile page</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-box toggle-switch-card">
                                        <label class="box-label">Add &quot;NOFOLLOW&quot; to Member Web Links?</label>
                                        <div class="toggle-btn-wrapper">
                                            <div class="toggle-switch is-on" id="toggle_search_nofollow_links" onclick="toggleSwitch('search_nofollow_links')">
                                                <span class="toggle-knob"></span>
                                                <span class="toggle-text" id="label_search_nofollow_links">ON</span>
                                            </div>
                                            <input type="hidden" id="search_nofollow_links" name="search_nofollow_links" value="yes">
                                        </div>
                                        <span class="helper-text">If YES, web links and social media links on member&#39;s profile page will include the &quot;NOFOLLOW&quot; attribute</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Row 4: Search Results Priority & Max. Sub-Level Categories -->
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="search_priority" class="box-label">Search Results Priority</label>
                                        <input type="number" id="search_priority" name="search_priority" class="form-control-input" value="0" min="0">
                                        <span class="helper-text">Order in which members with this Membership Plan will appear in search results. 0 is the highest priority.</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-box">
                                        <label for="search_max_categories" class="box-label">Max. Sub-Level Categories Member Can Select</label>
                                        <input type="text" id="search_max_categories" name="search_max_categories" class="form-control-input" value="15">
                                        <span class="helper-text">Maximum sub-level categories a member can list in. Enter &#39;all&#39; to auto-list members in all the available sub categories. Enter &#39;unlimited&#39; to allow members to select as many sub-level categories as they wish.</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Row 5: Membership Plan Search Results URL -->
                            <div class="row g-3">
                                <div class="col-12">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label for="search_url_slug" class="box-label mb-0" style="font-size: 12px; font-weight: 700; color: #526B83;">Membership Plan Search Results URL</label>
                                        <a href="<?= htmlspecialchars($siteOrigin ?? '') ?>/search_results" id="searchResultsSlugLink" target="_blank" class="search-slug-link">
                                            <span id="searchResultsSlugPreview">/</span> <i class="fa fa-external-link"></i>
                                        </a>
                                    </div>
                                    <div class="form-box">
                                        <div class="input-group url-input-group mb-2">
                                            <span class="input-group-text url-prefix-text" id="urlPrefixSpan"><?= htmlspecialchars($siteOrigin ?? '') ?>/</span>
                                            <input type="text" id="search_url_slug" name="search_url_slug" class="form-control form-control-input slug-input-field" value="" placeholder="search-slug">
                                        </div>
                                        <span class="helper-text">Enter the URL slug you would like to use on your live site to display a search results page containing all of the members in this Membership Plan. IMPORTANT - It is NOT possible to use the slug &quot;pro&quot; as it will break this feature. If you need to use &quot;pro&quot;, please try &quot;pro-level&quot; to resolve this issue.</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SECTION B: Multi-Location / Service Area Settings -->
                        <div class="section-heading-bar">
                            <span>Multi-Location / Service Area Settings</span>
                        </div>
                        <div class="section-body-wrapper">
                            <!-- Location Types Member Can Select -->
                            <div class="row g-3 mb-3">
                                <div class="col-12">
                                    <div class="form-box">
                                        <label class="box-label">Location Types Member Can Select</label>
                                        <div class="checkbox-group-horizontal d-flex flex-wrap align-items-center gap-4 mb-2">
                                            <label class="checkbox-label-item d-flex align-items-center gap-2">
                                                <input type="checkbox" id="location_type_country" name="location_type_country" checked>
                                                <span>Country</span>
                                            </label>
                                            <label class="checkbox-label-item d-flex align-items-center gap-2">
                                                <input type="checkbox" id="location_type_state" name="location_type_state" checked>
                                                <span>State</span>
                                            </label>
                                            <label class="checkbox-label-item d-flex align-items-center gap-2">
                                                <input type="checkbox" id="location_type_county" name="location_type_county" checked>
                                                <span>County</span>
                                            </label>
                                            <label class="checkbox-label-item d-flex align-items-center gap-2">
                                                <input type="checkbox" id="location_type_city" name="location_type_city" checked>
                                                <span>City</span>
                                            </label>
                                            <label class="checkbox-label-item d-flex align-items-center gap-2">
                                                <input type="checkbox" id="location_type_zip" name="location_type_zip">
                                                <span>Zip</span>
                                            </label>
                                        </div>
                                        <span class="helper-text">Check types of locations (service areas) these members can list in</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Maximum Number of Locations -->
                            <div class="row g-3">
                                <div class="col-12">
                                    <div class="form-box">
                                        <label for="search_max_locations" class="box-label">Maximum Number of Locations</label>
                                        <input type="text" id="search_max_locations" name="search_max_locations" class="form-control-input" value="30">
                                        <span class="helper-text">Maximum geographical locations (service areas) these members can list in. Input &#39;all&#39; to auto-list members in all locations</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SECTION C: Highlight Member Profiles -->
                        <div class="section-heading-bar">
                            <span>Highlight Member Profiles</span>
                        </div>
                        <div class="section-body-wrapper">
                            <div class="row g-4 align-items-start">
                                <!-- Left Column: Highlight Controls -->
                                <div class="col-lg-6 col-12">
                                    <!-- Enable Search Results Highlight? -->
                                    <div class="mb-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <label class="box-label mb-0" style="font-size: 12px; font-weight: 700; color: #526B83;">Enable Search Results Highlight?</label>
                                            <div class="radio-group-horizontal d-flex align-items-center gap-3">
                                                <label class="radio-label-item d-flex align-items-center gap-1">
                                                    <input type="radio" id="highlight_enabled_yes" name="highlight_enabled" value="yes"> Yes
                                                </label>
                                                <label class="radio-label-item d-flex align-items-center gap-1">
                                                    <input type="radio" id="highlight_enabled_no" name="highlight_enabled" value="no" checked> No
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Border Color & Text Color -->
                                    <div class="row g-3 mb-3">
                                        <div class="col-sm-6 col-12">
                                            <label class="box-label" style="font-size: 12px; font-weight: 700; color: #526B83;">Border Color</label>
                                            <div>
                                                <div class="color-swatch-box" id="borderColorSwatch" title="Click to choose border color">
                                                    <input type="color" id="highlight_border_color" name="highlight_border_color" value="#7bc5a2">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-sm-6 col-12">
                                            <label class="box-label" style="font-size: 12px; font-weight: 700; color: #526B83;">Text Color</label>
                                            <div>
                                                <div class="color-swatch-box" id="textColorSwatch" title="Click to choose text color">
                                                    <input type="color" id="highlight_text_color" name="highlight_text_color" value="#ffffff">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Border Width & Border Radius -->
                                    <div class="row g-3 mb-3">
                                        <div class="col-sm-6 col-12">
                                            <label for="highlight_border_width" class="box-label" style="font-size: 12px; font-weight: 700; color: #526B83;">Border Width</label>
                                            <select id="highlight_border_width" name="highlight_border_width" class="form-control-select">
                                                <option value="0">0</option>
                                                <option value="1">1</option>
                                                <option value="2">2</option>
                                                <option value="3">3</option>
                                                <option value="4" selected>4</option>
                                                <option value="5">5</option>
                                                <option value="6">6</option>
                                                <option value="8">8</option>
                                                <option value="10">10</option>
                                            </select>
                                        </div>
                                        <div class="col-sm-6 col-12">
                                            <label for="highlight_border_radius" class="box-label" style="font-size: 12px; font-weight: 700; color: #526B83;">Border Radius</label>
                                            <select id="highlight_border_radius" name="highlight_border_radius" class="form-control-select">
                                                <option value="0" selected>0</option>
                                                <option value="2">2</option>
                                                <option value="4">4</option>
                                                <option value="6">6</option>
                                                <option value="8">8</option>
                                                <option value="10">10</option>
                                                <option value="12">12</option>
                                                <option value="16">16</option>
                                                <option value="20">20</option>
                                            </select>
                                        </div>
                                    </div>

                                    <!-- Text Message & Font Size -->
                                    <div class="row g-3 mb-3">
                                        <div class="col-sm-6 col-12">
                                            <label for="highlight_text_message" class="box-label" style="font-size: 12px; font-weight: 700; color: #526B83;">Text Message</label>
                                            <input type="text" id="highlight_text_message" name="highlight_text_message" class="form-control-input" value="Featured">
                                        </div>
                                        <div class="col-sm-6 col-12">
                                            <label for="highlight_font_size" class="box-label" style="font-size: 12px; font-weight: 700; color: #526B83;">Font Size</label>
                                            <select id="highlight_font_size" name="highlight_font_size" class="form-control-select">
                                                <option value="10">10</option>
                                                <option value="11">11</option>
                                                <option value="12">12</option>
                                                <option value="13">13</option>
                                                <option value="14">14</option>
                                                <option value="15">15</option>
                                                <option value="16" selected>16</option>
                                                <option value="18">18</option>
                                                <option value="20">20</option>
                                                <option value="22">22</option>
                                                <option value="24">24</option>
                                            </select>
                                        </div>
                                    </div>

                                    <!-- Text Position -->
                                    <div class="row g-3">
                                        <div class="col-sm-6 col-12">
                                            <label for="highlight_text_position" class="box-label" style="font-size: 12px; font-weight: 700; color: #526B83;">Text Position</label>
                                            <select id="highlight_text_position" name="highlight_text_position" class="form-control-select">
                                                <option value="Across Photo" selected>Across Photo</option>
                                                
                                                <option value="Above Name">Above Name</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <!-- Right Column: Live Sample Member Listing Preview -->
                                <div class="col-lg-6 col-12">
                                    <div class="preview-card-outer">
                                        <div id="sampleListingPreviewCard" class="sample-listing-preview-card">
                                            <!-- Ribbon Badge for card corner positions -->
                                            <div id="previewCardBadge" class="preview-card-badge" style="display: none;"></div>

                                            <!-- Left Avatar with Across-Photo Ribbon -->
                                            <div id="previewAvatarBox" class="preview-avatar-box">
                                                <div id="previewRibbon" class="preview-ribbon">Featured</div>
                                                <!-- Silhouette SVG Avatar -->
                                                <svg viewBox="0 0 100 100" class="preview-avatar-svg" preserveAspectRatio="xMidYMid meet">
                                                    <circle cx="50" cy="36" r="22" fill="#E2E8F0"></circle>
                                                    <path d="M 12 96 C 12 66 32 58 50 58 C 68 58 88 66 88 96 Z" fill="#E2E8F0"></path>
                                                </svg>
                                            </div>

                                            <!-- Middle Listing Details -->
                                            <div class="preview-details-box">
                                                <div id="previewAboveNameBadge" class="preview-above-name-badge" style="display: none;"></div>
                                                <div class="preview-title-row">
                                                    <span class="preview-listing-title">Sample Member Listing</span>
                                                    <span class="preview-company-name">Sample Company Name</span>
                                                </div>
                                                <div class="preview-rating-row">
                                                    <span class="preview-stars">★★★★★</span>
                                                    <span class="preview-rated-text">Rated 5/5 (1 Review)</span>
                                                    <span class="preview-verified-badge"><i class="fa fa-check"></i> verified</span>
                                                </div>
                                                <p class="preview-description">Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis</p>
                                                <div class="preview-meta-row">
                                                    <span class="preview-location"><i class="fa fa-map-marker-alt"></i> Los Angeles, California, 90012</span>
                                                    <span class="preview-phone"><i class="fa fa-phone"></i> 555-555-5555</span>
                                                </div>
                                            </div>

                                            <!-- Right Buttons -->
                                            <div class="preview-buttons-box">
                                                <button type="button" id="previewViewBtn" class="btn-preview-view">View Listing</button>
                                                <button type="button" id="previewContactBtn" class="btn-preview-contact">Contact Now</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SECTION D: Hidden Member Profile Settings -->
                        <div class="section-heading-bar">
                            <span>Hidden Member Profile Settings</span>
                        </div>
                        <div class="section-body-wrapper">
                            <!-- Action Toolbar -->
                            <div class="d-flex align-items-center flex-wrap gap-2 mb-3">
                                <button type="button" id="btnSelectAllHiddenPlans" class="btn-select-all">Select All</button>
                                <button type="button" id="btnDeselectAllHiddenPlans" class="btn-deselect-all">Deselect All</button>
                                <span class="hidden-plans-hint">Select which other members these members can search for</span>
                            </div>

                            <!-- Responsive Grid of Membership Plans -->
                            <div class="hidden-plans-wrapper">
                                <div class="row g-3" id="hiddenPlansGrid">
                                    <!-- Populated dynamically via JS renderHiddenPlans() -->
                                </div>

                                <!-- Helpful Notes -->
                                <div class="helpful-notes-box">
                                    <div class="notes-heading">HELPFUL NOTES</div>
                                    <div class="notes-body">
                                        <p class="mb-1">If you select all options or deselect all options, this member can search for all valid listings.</p>
                                        <p class="mb-0">You can also know which options to select above by answering the question, &quot;Who can these members search for?&quot; Select the checkboxes that answer this question.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div><!-- /#tabSearch -->


                    <!-- =======================================================
                         TAB 5: POST PUBLISHING
                         ======================================================= -->
                    <div id="tabPost" class="tab-pane">

                        <!-- Section Header Bar with Activate/Post All and Can View All -->
                        <div class="section-heading-bar post-heading-bar d-flex align-items-center justify-content-start gap-4">
                            <label class="post-header-checkbox-label d-flex align-items-center gap-2 mb-0">
                                <input type="checkbox" id="checkActivatePostAll" class="post-header-checkbox">
                                <span>Activate/Post All</span>
                            </label>
                            <label class="post-header-checkbox-label d-flex align-items-center gap-2 mb-0">
                                <input type="checkbox" id="checkCanViewAll" class="post-header-checkbox" checked>
                                <span>Can View All</span>
                            </label>
                        </div>

                        <div class="section-body-wrapper post-publishing-wrapper p-3">

                            <!-- 1. Bookmark Favorites -->
                            <div class="post-pub-row">
                                <div class="post-cat-col">
                                    <div class="post-cat-pill">
                                        <span class="post-cat-icon"><i class="fa fa-heart"></i></span>
                                        <span class="post-cat-name">Bookmark Favorites</span>
                                    </div>
                                </div>
                                <div class="post-special-col flex-grow-1">
                                    <label class="d-flex align-items-center gap-2 mb-0" style="cursor: pointer;">
                                        <input type="checkbox" id="post_bookmark_favorites_active" name="post_bookmark_favorites_active" class="post-activate-checkbox" checked>
                                        <span style="font-size: 11.5px; font-weight: 700; color: #263747;">ACTIVATE</span>
                                        <span style="font-size: 11.5px; color: #526B83;">so these members can save and bookmark their favorite posts</span>
                                    </label>
                                </div>
                            </div>

                            <!-- 2. Member Specialties -->
                            <div class="post-pub-row">
                                <div class="post-cat-col">
                                    <div class="post-cat-pill">
                                        <span class="post-cat-icon"><i class="fa fa-list"></i></span>
                                        <span class="post-cat-name">Member Specialties</span>
                                    </div>
                                </div>
                                <div class="post-special-col flex-grow-1">
                                    <label class="d-flex align-items-center gap-2 mb-0" style="cursor: pointer;">
                                        <input type="checkbox" id="post_member_specialties_active" name="post_member_specialties_active" class="post-activate-checkbox" checked>
                                        <span style="font-size: 11.5px; font-weight: 700; color: #263747;">ACTIVATE</span>
                                        <span style="font-size: 11.5px; color: #526B83;">so these members can select sub-level categories in their member dashboard area</span>
                                    </label>
                                </div>
                            </div>

                            <!-- 3. Sub Accounts -->
                            <div class="post-pub-row align-items-center">
                                <div class="post-cat-col">
                                    <div class="post-cat-pill">
                                        <span class="post-cat-icon"><i class="fa fa-users"></i></span>
                                        <span class="post-cat-name">Sub Accounts</span>
                                    </div>
                                </div>
                                <div class="post-subaccounts-col flex-grow-1 d-flex flex-column gap-1">
                                    <label class="d-flex align-items-center gap-2 mb-0" style="cursor: pointer;">
                                        <input type="checkbox" id="post_sub_accounts_active" name="post_sub_accounts_active" class="post-activate-checkbox" checked>
                                        <span style="font-size: 11.5px; font-weight: 700; color: #263747;">ACTIVATE</span>
                                        <span style="font-size: 11.5px; color: #526B83;">so these members can create and manage additional sub-account profiles</span>
                                    </label>
                                    <label class="d-flex align-items-center gap-2 mb-0" style="cursor: pointer;">
                                        <input type="checkbox" id="post_sub_accounts_hide_parent" name="post_sub_accounts_hide_parent" checked>
                                        <span style="font-size: 11.5px; font-weight: 700; color: #263747;">HIDE PARENT ACCOUNT</span>
                                        <span style="font-size: 11.5px; color: #526B83;">from search results so only sub-accounts are searchable</span>
                                    </label>
                                    <label class="d-flex align-items-center gap-2 mb-0" style="cursor: pointer;">
                                        <input type="checkbox" id="post_sub_accounts_show_tab" name="post_sub_accounts_show_tab" checked>
                                        <span style="font-size: 11.5px; font-weight: 700; color: #263747;">SHOW SUB-ACCOUNT TAB</span>
                                        <span style="font-size: 11.5px; color: #526B83;">on parent&#39;s profile page</span>
                                    </label>
                                </div>
                                <div class="post-subaccounts-limit-col d-flex align-items-center gap-2 flex-shrink-0 ms-auto">
                                    <label for="post_sub_accounts_limit" style="font-size: 11px; font-weight: 600; color: #526B83; margin: 0; white-space: nowrap;">Max. Sub-Account Limit</label>
                                    <input type="number" id="post_sub_accounts_limit" name="post_sub_accounts_limit" class="form-control-input text-center" style="width: 54px; height: 28px; font-size: 12px;" value="0" min="0">
                                    <span style="font-size: 9.5px; color: #71859A; white-space: nowrap;">Set to 0 for unlimited</span>
                                </div>
                            </div>

                            <!-- Dynamic Post Types (rendered from DB data_categories via PHP & re-synced by JS) -->
                            <div id="dynamicPostTypesContainer">
                                <?php foreach (($options['post_types'] ?? []) as $pt):
                                    $did = (int)$pt['data_id'];
                                    $isAdminOnly = in_array($did, [73, 14], true);
                                    $pName = $pt['data_name'];
                                    $pIcon = $pt['icon'] ?: 'fa-file-alt';
                                    $hasPhotos = !empty($pt['supports_photos']);
                                ?>
                                <div class="post-pub-row" data-data-id="<?= $did ?>">
                                    <div class="post-cat-col">
                                        <?php if ($isAdminOnly): ?>
                                            <div class="post-admin-alert-banner">ALERT: Only assign to website admin.</div>
                                        <?php endif; ?>
                                        <div class="post-cat-pill">
                                            <span class="post-cat-icon"><i class="fa <?= htmlspecialchars($pIcon) ?>"></i></span>
                                            <span class="post-cat-name"><?= htmlspecialchars($pName) ?></span>
                                        </div>
                                    </div>
                                    <div class="post-perm-col">
                                        <label class="d-flex align-items-center gap-2 mb-1" style="cursor: pointer;">
                                            <input type="checkbox" id="post_pt_<?= $did ?>_can_post" name="post_pt_<?= $did ?>_can_post" class="post-can-post-checkbox">
                                            <span style="font-size: 12px; font-weight: 600; color: #263747;">Can Post</span>
                                        </label>
                                        <?php if ($did === 15 || $did === 71): ?>
                                            <label class="d-flex align-items-center gap-2 mb-0 post-can-view-wrapper" style="cursor: pointer;">
                                                <input type="checkbox" id="post_pt_<?= $did ?>_can_view" name="data_settings_read[]" value="<?= $did ?>" class="post-can-view-checkbox">
                                                <span style="font-size: 12px; font-weight: 600; color: #263747;">Can View</span>
                                            </label>
                                        <?php else: ?>
                                            <span class="post-public-badge">Public for All to View</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="post-settings-col">
                                        <select id="post_pt_<?= $did ?>_setting_1" name="post_pt_<?= $did ?>_setting_1" class="form-control-select post-type-select mb-1">
                                            <option value="Free and Paid Posts">Free and Paid Posts</option>
                                            <option value="Only Free Posts">Only Free Posts</option>
                                            <option value="Only Paid Posts">Only Paid Posts</option>
                                        </select>
                                        <select id="post_pt_<?= $did ?>_setting_2" name="post_pt_<?= $did ?>_setting_2" class="form-control-select post-type-select">
                                            <option value="Use Rule from Post Setting (default)">Use Rule from Post Setting (default)</option>
                                            <option value="Require Admin Approval">Require Admin Approval</option>
                                            <option value="Publish Immediately">Publish Immediately</option>
                                        </select>
                                    </div>
                                    <div class="post-free-col">
                                        <label for="post_pt_<?= $did ?>_max_free" class="post-field-label">Max. Free Posts</label>
                                        <input type="number" id="post_pt_<?= $did ?>_max_free" name="post_pt_<?= $did ?>_max_free" class="form-control-input post-limit-input" value="0" min="0">
                                        <span class="post-helper-text">Set to 0 for unlimited free posts</span>
                                    </div>
                                    <div class="post-price-col">
                                        <label for="post_pt_<?= $did ?>_price_extra" class="post-field-label">Price/Extra Post</label>
                                        <div class="input-group input-group-sm post-price-group">
                                            <span class="input-group-text post-currency-addon"><?= $currEsc ?></span>
                                            <input type="text" id="post_pt_<?= $did ?>_price_extra" name="post_pt_<?= $did ?>_price_extra" class="form-control form-control-input post-price-input" value="1.00">
                                        </div>
                                        <span class="post-helper-text">Minimum value must be <?= $currEsc ?>1</span>
                                    </div>
                                    <?php if ($hasPhotos): ?>
                                    <div class="post-photo-col">
                                        <label for="post_pt_<?= $did ?>_max_photos" class="post-field-label">Max. Photos/Album</label>
                                        <input type="number" id="post_pt_<?= $did ?>_max_photos" name="post_pt_<?= $did ?>_max_photos" class="form-control-input post-limit-input" value="0" min="0">
                                        <span class="post-helper-text">Set to 0 for unlimited photos</span>
                                    </div>
                                    <?php else: ?>
                                    <div class="post-photo-col-empty"></div>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div><!-- /#dynamicPostTypesContainer -->

                        </div><!-- /.section-body-wrapper -->

                    </div><!-- /#tabPost -->

                </div><!-- /.tab-content-panel -->

                    </form>
                </div><!-- /.modal-plan-body -->
            </div><!-- /.membership-modal-dialog -->
        </div><!-- /#editView -->

    </div><!-- /.content -->
</main>

<!-- Floating Help Center Widget -->
<div class="floating-help-widget" id="floatingHelpCenter" title="Click for Help Center">
    <div class="help-avatar">&#128522;</div>
    <div class="help-pill">HELP CENTER</div>
</div>

<!-- =======================================================================
     JAVASCRIPT IMPLEMENTATION
     ======================================================================= -->
<script>
// Runtime context & database state rendered from MySQL (never hardcoded dummy data)
const MP_CSRF_TOKEN = <?php echo json_encode($csrfToken ?? '', JSON_UNESCAPED_SLASHES); ?>;
const MP_SITE_BASE = <?php echo json_encode($siteBasePath ?? '', JSON_UNESCAPED_SLASHES); ?>;
const MP_SITE_ORIGIN = <?php echo json_encode($siteOrigin ?? '', JSON_UNESCAPED_SLASHES); ?>;
const BD_PUBLIC_URL = <?php echo json_encode(defined('BD_PUBLIC_URL') ? BD_PUBLIC_URL : 'https://stitchshe.directoryup.com', JSON_UNESCAPED_SLASHES); ?>;
let MP_OPTIONS = <?php echo json_encode($options ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
let plans = <?php echo json_encode($plans ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
let activePlanId = null;

function resolveAssetUrl(url) {
    const clean = (url || "").trim();
    if (!clean) return "";
    if (clean.startsWith("data:") || clean.startsWith("http://") || clean.startsWith("https://")) {
        return clean;
    }
    if (clean.startsWith("/") && MP_SITE_BASE && !clean.startsWith(MP_SITE_BASE + "/")) {
        return MP_SITE_BASE + clean;
    }
    return clean;
}

function getCheckoutUrl(p) {
    const suffix = (p && p.signup_url_suffix ? String(p.signup_url_suffix).trim() : "") || String(p.id || "");
    return `${MP_SITE_ORIGIN}/checkout/${encodeURIComponent(suffix)}`;
}

function getSearchResultsUrl(p) {
    const slug = (p && p.search_url_slug ? String(p.search_url_slug).trim().replace(/^\/+/, "") : "");
    if (slug) {
        return `${MP_SITE_ORIGIN}/${encodeURIComponent(slug)}`;
    }
    return `${MP_SITE_ORIGIN}/search_results?subscription_id=${encodeURIComponent(p.id || "")}`;
}

function showSyncBanner(message, type = "info") {
    const pairs = [
        ["syncAlertBanner", "syncAlertText"],
        ["editSyncAlertBanner", "editSyncAlertText"]
    ];
    pairs.forEach(([bannerId, textId]) => {
        const banner = document.getElementById(bannerId);
        const text = document.getElementById(textId);
        if (!banner || !text) return;
        banner.classList.remove("is-success", "is-error", "is-info");
        banner.classList.add(type === "error" ? "is-error" : (type === "success" ? "is-success" : "is-info"));
        text.textContent = message;
        banner.style.display = "flex";
    });
}

function populateSelectOptions(id, items, getVal, getLabel, emptyOption = null) {
    const el = document.getElementById(id);
    if (!el) return;
    const prevVal = el.value;
    let html = "";
    if (emptyOption) {
        html += `<option value="${escapeHtml(emptyOption.value)}">${escapeHtml(emptyOption.label)}</option>`;
    }
    (items || []).forEach(item => {
        const val = String(getVal(item) ?? "");
        const lbl = String(getLabel(item) ?? val);
        html += `<option value="${escapeHtml(val)}">${escapeHtml(lbl)}</option>`;
    });
    el.innerHTML = html;
    if (prevVal !== "") {
        setSelectValue(id, prevVal);
    }
}

function renderDynamicDropdowns(options) {
    if (!options) return;
    const widgets = Object.values(options.widgets || {});
    const emailTemplates = Object.values(options.email_templates || {});
    const professions = Object.values(options.professions || {});
    const sidebars = Array.isArray(options.sidebars) ? options.sidebars : Object.values(options.sidebars || {});
    const menus = Object.values(options.menus || {});

    populateSelectOptions("signup_form_id", Object.values(options.signup_forms || {}), f => f.form_name, f => f.label);
    populateSelectOptions("conversion_tracking_widget", widgets, w => w.widget_name, w => w.widget_name, { value: "", label: "None" });
    populateSelectOptions("signup_email_sent", emailTemplates, e => e.email_name, e => e.label);
    populateSelectOptions("upgrade_email_sent", emailTemplates, e => e.email_name, e => e.label);
    populateSelectOptions("signup_sidebar", sidebars, s => s, s => s, { value: "", label: "No Sidebar" });
    populateSelectOptions("profile_sidebar", sidebars, s => s, s => s, { value: "", label: "No Sidebar" });
    populateSelectOptions("preselect_top_category", professions, p => p.profession_id, p => p.name, { value: "", label: "No Top Category Selected" });
    populateSelectOptions("contact_details_form", Object.values(options.contact_forms || {}), f => f.form_name, f => f.label);
    populateSelectOptions("additional_details_form", Object.values(options.listing_forms || {}), f => f.form_name, f => f.label);
    populateSelectOptions("about_me_form", Object.values(options.about_forms || {}), f => f.form_name, f => f.label);
    const filteredMenus = menus.filter(m => m.menu_name !== 'footer_menu' && m.menu_name !== 'header_mini_nav' && m.menu_name !== 'hidden_admin_menu');
    const menuOptions = [
        { value: "", label: "None Selected" },
        { value: "hidden_admin_menu", label: "Hide Menu" },
        ...filteredMenus.map(m => ({
            value: m.menu_name,
            label: `${m.menu_title || m.menu_name} (${m.menu_name})`
        }))
    ];
    populateSelectOptions("member_main_menu", menuOptions, m => m.value, m => m.label);

    const headerSelect = document.getElementById("user_dashboard_header_widget");
    if (headerSelect) {
        const prevVal = headerSelect.value;
        const customWidgets = Array.isArray(options.custom_widgets) && options.custom_widgets.length
            ? options.custom_widgets
            : widgets.map(w => w.widget_name).filter(n => n && !n.toLowerCase().startsWith('disabled'));

        let html = '<option value=" ">None Selected</option>';
        html += '<option value="dashboard_header_custom">Use Text Editor</option>';
        html += '<optgroup label="Use Custom Widget">';
        customWidgets.forEach(w => {
            const name = typeof w === 'string' ? w : (w.widget_name || '');
            if (name && !name.toLowerCase().startsWith('disabled')) {
                html += `<option value="${escapeHtml(name)}">${escapeHtml(name)}</option>`;
            }
        });
        html += '</optgroup>';
        headerSelect.innerHTML = html;
        if (prevVal) {
            setSelectValue("user_dashboard_header_widget", prevVal);
        }
    }

    const dashFooterItems = [
        { value: "None Selected", label: "None Selected" },
        { value: "dashboard_header_custom", label: "Use Text Editor" },
        ...widgets.map(w => ({ value: w.widget_name, label: w.widget_name }))
    ];
    populateSelectOptions("dashboard_footer_type", dashFooterItems, i => i.value, i => i.label);
}

// Toggle Switch Helpers
function toggleSwitch(inputName) {
    const input = document.getElementById(inputName);
    const toggleEl = document.getElementById("toggle_" + inputName);
    if (!input || !toggleEl) return;
    const isCurrentlyOn = toggleEl.classList.contains("is-on");
    setToggleState(inputName, !isCurrentlyOn);
}

function setToggleState(inputName, isOn) {
    const input = document.getElementById(inputName);
    const toggleEl = document.getElementById("toggle_" + inputName);
    const labelEl = document.getElementById("label_" + inputName);
    if (!input || !toggleEl) return;

    if (isOn) {
        toggleEl.classList.add("is-on");
        input.value = (inputName === "hide_reviews_rating_options") ? "1" : "yes";
        if (labelEl) labelEl.textContent = "ON";
    } else {
        toggleEl.classList.remove("is-on");
        input.value = (inputName === "hide_reviews_rating_options") ? "0" : "no";
        if (labelEl) labelEl.textContent = "OFF";
    }
}

// Badge Helpers
function setBadgePreview(badgeKey, srcUrl) {
    let preview = document.getElementById("preview_" + badgeKey);
    let input = document.getElementById(badgeKey) || document.getElementById("badge_" + badgeKey);
    if (!preview && (badgeKey === "dashboard_member_badge" || badgeKey === "dashboard_badge")) {
        preview = document.getElementById("preview_dashboard_member_badge") || document.getElementById("preview_dashboard_badge");
    }
    if (!input && (badgeKey === "dashboard_member_badge" || badgeKey === "dashboard_badge")) {
        input = document.getElementById("dashboard_member_badge") || document.getElementById("badge_dashboard_badge");
    }
    const storedVal = (srcUrl && String(srcUrl).trim()) ? String(srcUrl).trim() : "";
    const resolved = resolveAssetUrl(storedVal);
    if (preview) {
        preview.dataset.triedRemote = "";
        preview.src = resolved;
        preview.style.display = resolved ? "" : "none";
        preview.onerror = function() {
            if (storedVal && !this.dataset.triedRemote && typeof BD_PUBLIC_URL !== "undefined") {
                this.dataset.triedRemote = "1";
                this.src = BD_PUBLIC_URL.replace(/\/+$/, "") + "/" + storedVal.replace(/^\/+/, "");
            }
        };
    }
    if (input) input.value = storedVal;
    if (badgeKey === "dashboard_member_badge" || badgeKey === "dashboard_badge") {
        const altInput = document.getElementById("dashboard_member_badge") || document.getElementById("badge_dashboard_badge");
        if (altInput) altInput.value = storedVal;
    }

    // Toggle button label between 'Upload Image' and 'Replace Image'
    const card = preview ? preview.closest(".badge-card") : (input ? input.closest(".badge-card") : null);
    if (card) {
        const uploadBtn = card.querySelector(".btn-badge-upload");
        if (uploadBtn) {
            uploadBtn.innerHTML = `<i class="fa fa-cloud-upload-alt"></i> ${storedVal ? "Replace Image" : "Upload Image"}`;
        }
    }
}

function handleBadgeUpload(fileInputId, previewImgId, hiddenDataId) {
    const fileInput = document.getElementById(fileInputId);
    if (!fileInput || !fileInput.files || !fileInput.files[0]) return;
    const file = fileInput.files[0];
    const badgeKey = hiddenDataId.replace(/^badge_/, "");
    const fd = new FormData();
    fd.append("action", "upload_badge");
    fd.append("badge_key", badgeKey);
    fd.append("badge_file", file);
    fd.append("csrf_token", MP_CSRF_TOKEN);

    fetch("api-membership-plans.php?action=upload_badge", {
        method: "POST",
        headers: { "X-CSRF-Token": MP_CSRF_TOKEN },
        body: fd
    })
    .then(res => res.json())
    .then(data => {
        if (!data || !data.success || !data.url) {
            showToast((data && data.error) ? data.error : "Badge upload failed.", true);
            return;
        }
        setBadgePreview(badgeKey, data.url);
        showToast("Badge uploaded. Click 'Save Changes' to sync to database and BD.");
    })
    .catch(() => {
        showToast("Network error while uploading badge image.", true);
    });
}

function removeBadge(badgeKey) {
    setBadgePreview(badgeKey, "");
    showToast("Badge cleared. Click 'Save Changes' to apply.");
}

// -------------------------------------------------------------------------
// Overview Tab Position Dropdowns - Smart Interactive JavaScript (BD UI Design)
// -------------------------------------------------------------------------
const overviewSectionMap = [
    { key: "location_map",        field: "location_map_order",        label: "Location Map" },
    { key: "user_quote",          field: "user_quote_order",          label: "User Quote" },
    { key: "contact_details",     field: "contact_details_order",     label: "Contact Details" },
    { key: "listing_details",     field: "listing_details_order",     label: "Listing Details" },
    { key: "about",               field: "about_order",               label: "About Me" },
    { key: "list_services_areas", field: "list_services_areas_order", label: "List Service Areas" }
];

const defaultPositionKeys = {
    1: "location_map",
    2: "user_quote",
    3: "about",
    4: "listing_details",
    5: "list_services_areas",
    6: "contact_details"
};

let previousOverviewPositions = { 1: "empty", 2: "empty", 3: "empty", 4: "empty", 5: "empty", 6: "empty" };

function normalizeOverviewKey(val) {
    if (!val) return "empty";
    const str = String(val).trim().toLowerCase();
    if (str === "" || str === "0" || str === "empty" || str === "hide section" || str === "-- none --" || str === "none") {
        return "empty";
    }
    if (str === "location_map" || str === "location map" || str === "location_map_order") {
        return "location_map";
    }
    if (str === "user_quote" || str === "user quote" || str === "user_quote_order") {
        return "user_quote";
    }
    if (str === "contact_details" || str === "contact details" || str === "contact_details_order") {
        return "contact_details";
    }
    if (str === "listing_details" || str === "listing details" || str === "listing_details_order") {
        return "listing_details";
    }
    if (str === "about" || str === "about me" || str === "about_order" || str === "about_me") {
        return "about";
    }
    if (str === "list_services_areas" || str === "list service areas" || str === "list services areas" || str === "list_services_areas_order") {
        return "list_services_areas";
    }
    return "empty";
}

function getOverviewLabel(key) {
    const norm = normalizeOverviewKey(key);
    if (norm === "empty") return "Hide Section";
    const found = overviewSectionMap.find(s => s.key === norm);
    return found ? found.label : "Hide Section";
}

function getOverviewDbOrdersFromUI() {
    const dbOrders = {
        location_map_order: "0",
        user_quote_order: "0",
        contact_details_order: "0",
        listing_details_order: "0",
        about_order: "0",
        list_services_areas_order: "0"
    };

    for (let pos = 1; pos <= 6; pos++) {
        const select = document.getElementById(`overview_pos_${pos}`);
        if (!select) continue;
        const key = normalizeOverviewKey(select.value);
        if (key && key !== "empty") {
            const item = overviewSectionMap.find(s => s.key === key);
            if (item) {
                dbOrders[item.field] = String(pos);
            }
        }
    }

    // Keep the underlying hidden inputs in sync
    Object.keys(dbOrders).forEach(field => {
        const hiddenEl = document.getElementById(field);
        if (hiddenEl) hiddenEl.value = dbOrders[field];
    });

    return dbOrders;
}

function populateOverviewPositionsFromPlan(plan) {
    const posAssignments = { 1: "empty", 2: "empty", 3: "empty", 4: "empty", 5: "empty", 6: "empty" };

    overviewSectionMap.forEach(item => {
        const orderVal = plan[item.field];
        if (orderVal !== undefined && orderVal !== null && orderVal !== "") {
            const pos = parseInt(orderVal, 10);
            if (pos >= 1 && pos <= 6) {
                posAssignments[pos] = item.key;
            }
        }
    });

    // Check overview_extra_orders if present
    let extraOrders = plan.overview_extra_orders;
    if (typeof extraOrders === "string" && extraOrders.trim().startsWith("{")) {
        try { extraOrders = JSON.parse(extraOrders); } catch (e) {}
    }
    if (extraOrders && typeof extraOrders === "object") {
        for (let pos = 1; pos <= 6; pos++) {
            if (posAssignments[pos] === "empty" && extraOrders[pos]) {
                const norm = normalizeOverviewKey(extraOrders[pos]);
                if (norm !== "empty") {
                    posAssignments[pos] = norm;
                }
            }
        }
    }

    // Fallback if legacy plan data has overview_pos_1..6 labels or keys
    for (let pos = 1; pos <= 6; pos++) {
        if (posAssignments[pos] === "empty") {
            const legacyVal = plan[`overview_pos_${pos}`];
            if (legacyVal) {
                const norm = normalizeOverviewKey(legacyVal);
                if (norm !== "empty") {
                    posAssignments[pos] = norm;
                }
            }
        }
    }

    for (let pos = 1; pos <= 6; pos++) {
        setSelectValue(`overview_pos_${pos}`, posAssignments[pos]);
        const sel = document.getElementById(`overview_pos_${pos}`);
        if (sel) previousOverviewPositions[pos] = sel.value;
    }
    getOverviewDbOrdersFromUI();
    validateOverviewDuplicates();
}

function initOverviewDropdowns() {
    for (let i = 1; i <= 6; i++) {
        const select = document.getElementById(`overview_pos_${i}`);
        if (!select) continue;

        previousOverviewPositions[i] = select.value;

        select.addEventListener("focus", function() {
            previousOverviewPositions[i] = this.value;
        });

        select.addEventListener("change", function() {
            const oldVal = previousOverviewPositions[i];
            const newVal = this.value;

            // Smart-swap if same section chosen in another position (except Hide Section)
            if (newVal && newVal !== "empty" && newVal !== "0") {
                for (let j = 1; j <= 6; j++) {
                    if (j !== i) {
                        const otherSelect = document.getElementById(`overview_pos_${j}`);
                        if (otherSelect && normalizeOverviewKey(otherSelect.value) === normalizeOverviewKey(newVal)) {
                            const swapTo = (oldVal && normalizeOverviewKey(oldVal) !== "empty") ? oldVal : "empty";
                            otherSelect.value = swapTo;
                            previousOverviewPositions[j] = swapTo;
                            showToast(`Swapped ${getOverviewLabel(newVal)} with Position ${j}`);
                            break;
                        }
                    }
                }
            }

            previousOverviewPositions[i] = newVal;
            validateOverviewDuplicates();

            // Sync database fields
            const dbOrders = getOverviewDbOrdersFromUI();

            // Update in-memory active plan
            if (activePlanId) {
                const p = plans.find(p => parseInt(p.id, 10) === activePlanId);
                if (p) {
                    p[`overview_pos_${i}`] = newVal;
                    Object.assign(p, dbOrders);
                }
            }
        });
    }
    validateOverviewDuplicates();
}

function validateOverviewDuplicates() {
    const counts = {};
    for (let i = 1; i <= 6; i++) {
        const select = document.getElementById(`overview_pos_${i}`);
        if (!select) continue;
        const col = select.closest(".overview-pos-col");
        if (col) col.classList.remove("has-duplicate");

        const val = normalizeOverviewKey(select.value);
        if (val && val !== "empty") {
            if (!counts[val]) counts[val] = [];
            counts[val].push(col);
        }
    }

    Object.keys(counts).forEach(k => {
        if (counts[k].length > 1) {
            counts[k].forEach(col => {
                if (col) col.classList.add("has-duplicate");
            });
        }
    });
}

function resetOverviewPositions() {
    for (let pos = 1; pos <= 6; pos++) {
        const defKey = defaultPositionKeys[pos] || "empty";
        setSelectValue(`overview_pos_${pos}`, defKey);
        previousOverviewPositions[pos] = defKey;
    }
    getOverviewDbOrdersFromUI();
    validateOverviewDuplicates();
    showToast("Overview tab positions reset to default order.");
}

// DOM Elements
const listView = document.getElementById("listView");
const editView = document.getElementById("editView");
const planRows = document.getElementById("planRows");
const planCount = document.getElementById("planCount");
const searchInput = document.getElementById("searchInput");
const syncBdBtn = document.getElementById("syncBdBtn");
const headerSyncBdBtn = document.getElementById("headerSyncBdBtn");
const backToListBtn = document.getElementById("backToListBtn");
const headerSaveChangesBtn = document.getElementById("headerSaveChangesBtn");
const headerDeletePlanBtn = document.getElementById("headerDeletePlanBtn");
const headerSignUpPageBtn = document.getElementById("headerSignUpPageBtn");
const upgradeCardsContainer = document.getElementById("upgradePlanCardsContainer");
const saveToast = document.getElementById("saveToast");
const toastMsg = document.getElementById("toastMsg");
const topCloseBtn = document.getElementById("topCloseBtn");
const modalPlanHeading = document.getElementById("modalPlanHeading");
const editSearchKeyword = document.getElementById("editSearchKeyword");
let isNewPlan = false;

// -------------------------------------------------------------------------
// Table Row Cells Rendering
// -------------------------------------------------------------------------
function actionsCell(p) {
    const checkoutHref = getCheckoutUrl(p);
    const btn = p.signupsDisabled
        ? '<span class="pill-disabled">&#8856; Sign Ups Disabled</span>'
        : `<a class="btn-view" href="${escapeHtml(checkoutHref)}" target="_blank">&#8599; View Sign Up Page</a>`;
    const safeName = escapeHtml(p.name || ("Plan #" + p.id));
    return `<div class="stack">${btn}
        <div class="row-btns">
            <button class="btn-edit" type="button" data-id="${p.id}">Edit</button>
            <div class="actions-dropdown-wrap">
                <button class="btn-actions" type="button" data-actions-id="${p.id}">Actions &#9662;</button>
                <div class="actions-dropdown-menu" id="actions-menu-${p.id}">
                    <button type="button" class="actions-dropdown-item" data-clone-id="${p.id}" data-clone-name="${safeName}"><i class="fa fa-clone"></i> Clone</button>
                    <button type="button" class="actions-dropdown-item" data-copy-link-id="${p.id}"><i class="fa fa-link"></i> Copy Sign-Up Link</button>
                    <button type="button" class="actions-dropdown-item" data-move-id="${p.id}" data-move-name="${safeName}"><i class="fa fa-arrows-alt"></i> Move Members</button>
                    <button type="button" class="actions-dropdown-item" data-email-link-id="${p.id}"><i class="fa fa-share-square-o"></i> Email Sign Up Link</button>
                    <button type="button" class="actions-dropdown-item is-danger" data-delete-id="${p.id}" data-delete-name="${safeName}"><i class="fa fa-times"></i> Delete</button>
                </div>
            </div>
        </div>
    </div>`;
}

function detailsCell(p) {
    const archivedBadge = p.bd_sync_state === "archived"
        ? '<span class="badge-archived" title="Not returned on last BD sync; archived locally to preserve member subscriptions">Archived</span>'
        : "";
    return `<div class="plan">
        <div class="plan-name">${escapeHtml(p.name)}${archivedBadge}</div>
        <div class="plan-meta">
            <div class="id">Membership Plan ID: ${p.id}<br>${escapeHtml(p.type || ((p.account_type || "") + " Account"))}</div>
            <div class="updated">Updated: ${escapeHtml(p.updated || "")}</div>
        </div>
    </div>`;
}

function membersCell(p) {
    const planId = encodeURIComponent(p.id || "");
    const href = `viewMembers.php?action=search&subscription=${planId}`;
    const count = p.members || 0;
    const title = `View members in ${escapeHtml(p.name || ("Plan #" + (p.id || "")))}`;
    if (p.revenue) {
        return `<div class="members"><a href="${href}" class="members-box has-rev" title="${title}" style="text-decoration:none;cursor:pointer;">${count}</a><div class="revenue">${escapeHtml(p.revenue)}</div></div>`;
    }
    return `<div class="members"><a href="${href}" class="members-box" title="${title}" style="text-decoration:none;cursor:pointer;">${count}</a></div>`;
}

function getPlanPostTypeLists(p) {
    const pp = (p && p.post_publishing && typeof p.post_publishing === "object") ? p.post_publishing : {};
    const itemsObj = (pp.items && typeof pp.items === "object") ? pp.items : {};
    const allItems = Object.values(itemsObj).filter(it => it && it.data_name);
    const sortByName = (a, b) => String(a.data_name || "").localeCompare(String(b.data_name || ""), undefined, { sensitivity: "base" });

    const canPostItems = allItems.filter(it => !!it.can_post).sort(sortByName);
    const canViewAll = pp.can_view_all !== undefined ? !!pp.can_view_all : true;
    const canViewItems = (canViewAll ? allItems.slice() : allItems.filter(it => !!it.can_view)).sort(sortByName);

    return { canPostItems, canViewItems };
}

function postCell(p) {
    const hasItems = !!(p && p.post_publishing && p.post_publishing.items && Object.keys(p.post_publishing.items).length > 0);
    const lists = hasItems ? getPlanPostTypeLists(p) : null;
    const canPostCount = lists ? lists.canPostItems.length : (p.canPost || 0);
    const canViewCount = lists ? lists.canViewItems.length : (p.canView || 0);
    const pid = escapeHtml(String(p.id || ""));
    return `<div class="post">
        <div class="post-btn mp-post-btn-trigger" data-plan-id="${pid}" data-pop-type="post">&#9998; Can Post <span>(${canPostCount})</span></div>
        <div class="post-btn mp-post-btn-trigger" data-plan-id="${pid}" data-pop-type="view">&#128269; Can View <span>(${canViewCount})</span></div>
    </div>`;
}

// Single page-level floating popover for Can Post / Can View (never clipped by table container)
(function initPostPermissionPopovers() {
    let popoverEl = null;
    let hideTimer = null;
    let activeTrigger = null;

    function ensurePopover() {
        if (popoverEl) return popoverEl;
        popoverEl = document.createElement("div");
        popoverEl.className = "mp-post-popover";
        popoverEl.id = "mpPostPermissionPopover";
        popoverEl.setAttribute("role", "tooltip");
        document.body.appendChild(popoverEl);

        popoverEl.addEventListener("mouseenter", function () {
            if (hideTimer) { clearTimeout(hideTimer); hideTimer = null; }
        });
        popoverEl.addEventListener("mouseleave", function () {
            scheduleHide();
        });
        return popoverEl;
    }

    function hidePopover() {
        if (hideTimer) { clearTimeout(hideTimer); hideTimer = null; }
        if (popoverEl) popoverEl.classList.remove("is-open");
        if (activeTrigger) { activeTrigger.classList.remove("is-pop-open"); activeTrigger = null; }
    }

    function scheduleHide() {
        if (hideTimer) clearTimeout(hideTimer);
        hideTimer = setTimeout(hidePopover, 120);
    }

    function positionPopover(trigger, pop) {
        const rect = trigger.getBoundingClientRect();
        const popW = pop.offsetWidth || 248;
        const popH = pop.offsetHeight || 120;
        const gap = 4;

        let left = rect.right - popW;
        if (left < 8) left = 8;
        if (left + popW > window.innerWidth - 8) {
            left = Math.max(8, window.innerWidth - popW - 8);
        }

        let top = rect.bottom + gap;
        if (top + popH > window.innerHeight - 8 && rect.top - popH - gap >= 8) {
            top = rect.top - popH - gap;
        }

        pop.style.left = Math.round(left) + "px";
        pop.style.top = Math.round(top) + "px";
    }

    function showPopover(trigger) {
        if (hideTimer) { clearTimeout(hideTimer); hideTimer = null; }
        const planId = parseInt(trigger.getAttribute("data-plan-id"), 10);
        const type = trigger.getAttribute("data-pop-type");
        const plan = (Array.isArray(plans) ? plans : []).find(x => parseInt(x.id, 10) === planId);
        if (!plan) return;

        const { canPostItems, canViewItems } = getPlanPostTypeLists(plan);
        const items = (type === "view") ? canViewItems : canPostItems;
        const pop = ensurePopover();

        if (!items.length) {
            const label = type === "view" ? "viewing" : "publishing";
            pop.innerHTML = `<div class="mp-post-popover-grid"><div class="mp-post-popover-empty">No post types enabled for ${label}.</div></div>`;
        } else {
            pop.innerHTML = `<div class="mp-post-popover-grid">${items.map(it =>
                `<div class="mp-post-popover-item">${escapeHtml(String(it.data_name || ""))}</div>`
            ).join("")}</div>`;
        }

        if (activeTrigger && activeTrigger !== trigger) {
            activeTrigger.classList.remove("is-pop-open");
        }
        activeTrigger = trigger;
        trigger.classList.add("is-pop-open");
        pop.classList.add("is-open");
        positionPopover(trigger, pop);
    }

    document.addEventListener("mouseover", function (e) {
        const trigger = e.target.closest(".mp-post-btn-trigger");
        if (!trigger) return;
        showPopover(trigger);
    });
    document.addEventListener("mouseout", function (e) {
        const trigger = e.target.closest(".mp-post-btn-trigger");
        if (!trigger) return;
        const toEl = e.relatedTarget;
        if (toEl && (trigger.contains(toEl) || (popoverEl && popoverEl.contains(toEl)))) return;
        scheduleHide();
    });
    window.addEventListener("scroll", hidePopover, true);
    window.addEventListener("resize", hidePopover);
})();

function pricingCell(p) {
    const curr = escapeHtml((MP_OPTIONS && MP_OPTIONS.currency_symbol) || "$");
    const isPaid = (String(p.account_type || "").toLowerCase() === "paid" || String(p.profile_type || "").toLowerCase() === "paid");
    const trialDays = parseInt(p.enable_free_trial_period !== undefined ? p.enable_free_trial_period : (p.free_trial_days !== undefined ? p.free_trial_days : 0), 10);
    const showTrial = isPaid && !isNaN(trialDays) && trialDays > 0;

    let list = [];
    if (Array.isArray(p.pricing) && p.pricing.length) {
        list = p.pricing;
    } else {
        const leadPriceNum = parseFloat(p.lead_price !== undefined ? p.lead_price : (p.price_to_purchase_leads !== undefined ? p.price_to_purchase_leads : 0));
        if (parseFloat(p.monthly_price) > 0 || parseFloat(p.yearly_price) > 0 || parseFloat(p.one_time_setup_fee) > 0 || leadPriceNum > 0) {
            if (parseFloat(p.one_time_setup_fee) > 0) list.push(["One-Time Setup", `${curr}${p.one_time_setup_fee}`]);
            if (parseFloat(p.monthly_price) > 0) list.push(["Monthly", `${curr}${p.monthly_price}`]);
            if (parseFloat(p.quarterly_price) > 0) list.push(["Quarterly", `${curr}${p.quarterly_price}`]);
            if (parseFloat(p.semi_yearly_price) > 0) list.push(["Biannually", `${curr}${p.semi_yearly_price}`]);
            if (parseFloat(p.yearly_price) > 0) list.push(["Annually", `${curr}${p.yearly_price}`]);
            if (parseFloat(p.biennially_price) > 0) list.push(["Biennially", `${curr}${p.biennially_price}`]);
            if (parseFloat(p.triennially_price) > 0) list.push(["Triennially", `${curr}${p.triennially_price}`]);
            if (leadPriceNum > 0) list.push(["Lead Price", `${curr}${leadPriceNum.toFixed(2)}`]);
        }
    }

    const priceRowsHtml = list.map(([label, val]) =>
        `<div class="price-row"><span>${escapeHtml(label)}</span><span class="price-val">${escapeHtml(val)}</span></div>`
    ).join("");

    if (!priceRowsHtml && !showTrial) {
        return "";
    }

    const trialBadgeHtml = showTrial ? `<div class="free-trial-badge-row"${priceRowsHtml ? ' style="margin-bottom: 6px;"' : ''}><span class="badge free-trial-badge" style="background-color: #2869D8; color: #ffffff; font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 3px; display: inline-flex; align-items: center; justify-content: center; height: 22px; line-height: 1;">${trialDays} Days Free Trial</span></div>` : "";

    return `<div class="pricing">${trialBadgeHtml}${priceRowsHtml}</div>`;
}

function rulesCell(p) {
    const r = p.rules;
    if (!r) return "";
    if (r.nonSearchable) {
        return `<div class="rules">
            <div class="rule"><span class="rule-badge">&#8856; Non-Searchable</span></div>
            <div class="rule"><span>Category Limit</span><span class="rule-val">${escapeHtml(String(r.categoryLimit ?? 0))}</span></div>
        </div>`;
    }
    let html = `<div class="rules">`;
    if (r.searchPriority !== undefined) html += `<div class="rule"><span>Search Priority</span><span class="rule-val">${escapeHtml(String(r.searchPriority))}</span></div>`;
    if (r.categoryLimit !== undefined) html += `<div class="rule"><span>Category Limit</span><span class="rule-val">${escapeHtml(String(r.categoryLimit))}</span></div>`;
    if (r.locationLimit !== undefined) html += `<div class="rule"><span>Location Limit</span><span class="rule-val">${escapeHtml(String(r.locationLimit))}</span></div>`;
    return html + `</div>`;
}

function renderTable(list) {
    const items = Array.isArray(list) ? list : [];
    if (items.length === 0) {
        planRows.innerHTML = `<tr><td colspan="6" class="empty-plans-cell">No membership plans available in the localhost database. Click <strong>Sync from BD</strong> or <strong>New Membership Plan +</strong>.</td></tr>`;
        planCount.textContent = "(0)";
        return;
    }
    planRows.innerHTML = items.map(p => `
        <tr id="plan-row-${p.id}">
            <td class="actions-cell">${actionsCell(p)}</td>
            <td>${detailsCell(p)}</td>
            <td>${membersCell(p)}</td>
            <td>${postCell(p)}</td>
            <td>${pricingCell(p)}</td>
            <td>${rulesCell(p)}</td>
        </tr>`).join("");
    planCount.textContent = `(${items.length})`;
}

function applyPlanListFilter() {
    const q = (searchInput ? searchInput.value : "").trim().toLowerCase();
    if (!q) {
        renderTable(plans);
        return;
    }
    renderTable(plans.filter(p => (p.name || "").toLowerCase().includes(q) || String(p.id).includes(q)));
}

// -------------------------------------------------------------------------
// Switch to Edit View & Populate Specific Plan (No Dummy Fallback)
// -------------------------------------------------------------------------
function openEditPlan(id) {
    const numId = parseInt(id, 10);
    const localPlan = plans.find(p => parseInt(p.id, 10) === numId);
    if (localPlan) {
        populateEditView(localPlan);
    }
    if (!numId || numId <= 0) {
        if (!localPlan) {
            showToast("Invalid membership plan ID.", true);
            switchToList();
        }
        return;
    }
    fetch(`api-membership-plans.php?action=get_plan&subscription_id=${encodeURIComponent(numId)}`)
        .then(res => res.json().then(d => ({ ok: res.ok, d })))
        .then(({ ok, d }) => {
            if (!ok || !d || !d.success || !d.plan) {
                if (!localPlan) {
                    const errMsg = (d && d.error) ? d.error : `Membership Plan #${numId} was not found in localhost DB.`;
                    showToast(errMsg, true);
                    showSyncBanner(errMsg, "error");
                    switchToList();
                }
                return;
            }
            const idx = plans.findIndex(p => parseInt(p.id, 10) === numId);
            if (idx !== -1) plans[idx] = d.plan;
            else plans.push(d.plan);
            applyPlanListFilter();
            populateEditView(d.plan, { preserveTab: true });
        })
        .catch(() => {
            if (!localPlan) {
                showToast(`Failed loading Membership Plan #${numId} from backend API.`, true);
                switchToList();
            }
        });
}

function populateEditView(plan, opts = {}) {
    activePlanId = parseInt(plan.id, 10);

    // Populate Plan ID & Name
    document.getElementById("plan_id").value = plan.id;
    document.getElementById("membership_plan_name").value = plan.name || "";

    // Account configuration
    const acctTypeVal = plan.profile_type || plan.account_type || (plan.type && plan.type.includes("Paid") ? "Paid" : (plan.type && plan.type.includes("Claim") ? "Claim" : "Free"));
    setSelectValue("account_type", acctTypeVal);
    document.querySelectorAll('select[name="profile_type"], select[name="account_type"], #account_type').forEach(sel => {
        setSelectValue(sel.id || sel, acctTypeVal);
    });
    setInputValue("claim_link_join_page", plan.claim_link_join_page || "");
    applyAccountTypeConditionalUI(acctTypeVal);
    setSelectValue("signup_form_id", plan.signup_form_id || "");
    setSelectValue("preferred_payment_term", plan.preferred_payment_term || "yearly");

    // Pricing Fields
    setInputValue("monthly_price", plan.monthly_price !== undefined ? plan.monthly_price : "0.00");
    setCheckboxValue("monthly_price_admin_only", !!plan.monthly_price_admin_only);

    setInputValue("quarterly_price", plan.quarterly_price !== undefined ? plan.quarterly_price : "0.00");
    setCheckboxValue("quarterly_price_admin_only", !!plan.quarterly_price_admin_only);

    setInputValue("semi_yearly_price", plan.semi_yearly_price !== undefined ? plan.semi_yearly_price : "0.00");
    setCheckboxValue("semi_yearly_price_admin_only", !!plan.semi_yearly_price_admin_only);

    setInputValue("yearly_price", plan.yearly_price !== undefined ? plan.yearly_price : "0.00");
    setCheckboxValue("yearly_price_admin_only", !!plan.yearly_price_admin_only);

    setInputValue("biennially_price", plan.biennially_price !== undefined ? plan.biennially_price : "0.00");
    setCheckboxValue("biennially_price_admin_only", !!plan.biennially_price_admin_only);

    setInputValue("triennially_price", plan.triennially_price !== undefined ? plan.triennially_price : "0.00");
    setCheckboxValue("triennially_price_admin_only", !!plan.triennially_price_admin_only);

    setInputValue("one_time_setup_fee", plan.one_time_setup_fee !== undefined ? plan.one_time_setup_fee : "0.00");
    const lpVal = plan.lead_price !== undefined ? plan.lead_price : (plan.price_to_purchase_leads !== undefined ? plan.price_to_purchase_leads : "0.00");
    setInputValue("lead_price", lpVal);
    setInputValue("price_to_purchase_leads", lpVal);
    setSelectValue("conversion_tracking_widget", plan.conversion_tracking_widget || "");

    // Free Trial Settings
    setRadioValue("enable_free_trial_new", plan.enable_free_trial_new || "no");
    const trialDaysVal = plan.enable_free_trial_period !== undefined ? plan.enable_free_trial_period : (plan.free_trial_days !== undefined ? plan.free_trial_days : 0);
    setInputValue("enable_free_trial_period", trialDaysVal);
    setInputValue("free_trial_days", trialDaysVal);
    const ftoVal = plan.enable_free_trial_options || plan.free_trial_options_new || "free_trial_option_cc_no_authorize";
    setSelectValue("enable_free_trial_options", ftoVal);
    setSelectValue("free_trial_options_new", ftoVal);

    setRadioValue("enable_free_trial_change", plan.enable_free_trial_change || "no");
    setInputValue("free_trial_days_change", plan.free_trial_days_change !== undefined ? plan.free_trial_days_change : 0);
    const ftoUpgradeVal = plan.enable_free_trial_upgrade_options || plan.free_trial_options_change || "free_trial_option_cc_no_authorize";
    setSelectValue("enable_free_trial_upgrade_options", ftoUpgradeVal);
    setSelectValue("free_trial_options_change", ftoUpgradeVal);

    // Sign Up Settings
    setRadioValue("disable_public_signups", plan.disable_public_signups || (plan.signupsDisabled ? "yes" : "no"));
    setSelectValue("signup_email_sent", plan.signup_email_sent || "not-send-template");
    setCheckboxValue("send_signup_email_copy", !!plan.send_signup_email_copy);
    setSelectValue("after_signup_status", plan.after_signup_status || "active");
    setSelectValue("signup_sidebar", plan.signup_sidebar || "");
    setSidebarPositionValue("signup_sidebar_position", plan.signup_sidebar_position || "2");
    setSelectValue("preselect_top_category", plan.preselect_top_category || "");
    setSelectValue("preselect_listing_type", plan.preselect_listing_type || "Personal / Individual");
    setInputValue("redirect_after_signup", plan.redirect_after_signup !== undefined ? plan.redirect_after_signup : "/account/home");
    setInputValue("redirect_after_login", plan.redirect_after_login !== undefined ? plan.redirect_after_login : "/account/home");
    setRadioValue("show_order_summary_signup", plan.show_order_summary_signup || "no");
    const promoSignupVal = (plan.show_promo_code_signup === 'hide' || plan.coupon_code_position === 'hide') ? 'hide' : (plan.show_promo_code_signup || plan.coupon_code_position || "Left");
    setSelectValue("show_promo_code_signup", promoSignupVal);
    setSelectValue("coupon_code_position", promoSignupVal);
    updatePromoCodeVisibilitySignup();
    setInputValue("signup_url_suffix", plan.signup_url_suffix || String(plan.id));

    // Sign Up URL links
    const checkoutUrl = getCheckoutUrl(plan);
    headerSignUpPageBtn.href = checkoutUrl;
    const urlViewEl = document.getElementById("urlViewLink");
    if (urlViewEl) urlViewEl.href = checkoutUrl;

    // Member Credits Settings
    setRadioValue("display_credits_dashboard", plan.display_credits_dashboard || "no");
    setInputValue("reward_credits_signup", plan.reward_credits_signup !== undefined ? plan.reward_credits_signup : "0.00");
    setCheckboxValue("assign_credits_referred_only", !!plan.assign_credits_referred_only);
    setInputValue("reward_credits_plan_change", plan.reward_credits_plan_change !== undefined ? plan.reward_credits_plan_change : "0.00");
    setRadioValue("assign_referral_credits", plan.assign_referral_credits || "no");
    setInputValue("referral_credits_assigned", plan.referral_credits_assigned !== undefined ? plan.referral_credits_assigned : "0.00");

    // Upgrade / Downgrade Settings
    setSelectValue("upgrade_email_sent", plan.upgrade_email_sent || "not-send-template");
    setCheckboxValue("send_upgrade_email_copy", !!plan.send_upgrade_email_copy);
    setSelectValue("after_upgrade_status", plan.after_upgrade_status || "hold_req_admin");
    setRadioValue("show_order_summary_upgrade", plan.show_order_summary_upgrade || "no");
    const promoUpgradeVal = (plan.show_promo_code_upgrade === 'hide' || plan.promo_code_position === 'hide') ? 'hide' : (plan.show_promo_code_upgrade || plan.promo_code_position || "Left");
    setSelectValue("show_promo_code_upgrade", promoUpgradeVal);
    setSelectValue("promo_code_position", promoUpgradeVal);
    updatePromoCodeVisibilityUpgrade();

    // Upgrade / Downgrade Options Cards
    renderUpgradeOptionsCards(plan);

    // Rich Text Editors Content
    const headerEditor = document.getElementById("upgradeHeaderEditor");
    const descEditor = document.getElementById("upgradeDescEditor");
    headerEditor.innerHTML = normalizeRteHtml(plan.upgrade_page_header_content || "");
    descEditor.innerHTML = normalizeRteHtml(plan.upgrade_page_description || "");
    updateRteCounters();

    // Tab 2 Profile Page Settings - Overview Positions
    populateOverviewPositionsFromPlan(plan);

    // Section B: Member Information to Display
    setRadioValue("profile_show_website", plan.profile_show_website || "no");
    setRadioValue("profile_show_social", plan.profile_show_social || "no");
    setRadioValue("profile_show_phone", plan.profile_show_phone || "no");
    setRadioValue("profile_layout", (plan.profile_layout !== undefined && plan.profile_layout !== null && String(plan.profile_layout).trim() !== "") ? (String(plan.profile_layout) === "0" ? "0" : "1") : "1");
    setRadioValue("profile_show_specialties", plan.profile_show_specialties || "no");
    setRadioValue("profile_show_click_to_call", plan.profile_show_click_to_call || "no");

    // Section C: Page Display Settings
    setSelectValue("profile_sidebar", plan.profile_sidebar || "");
    setSelectValue("profile_connection_banner_position", plan.profile_connection_banner_position || plan.profile_claim_banner_position || "below_profile_photo");
    setRadioValue("profile_show_breadcrumbs", plan.profile_show_breadcrumbs || "yes");
    setRadioValue("profile_show_send_message", plan.profile_show_send_message || "yes");
    setCheckboxValue("profile_chat_receive", !!plan.profile_chat_receive);
    setCheckboxValue("profile_chat_send", !!plan.profile_chat_send);
    setRadioValue("profile_show_banner_ads", plan.profile_show_banner_ads || "no");
    const pageHeaderVal = (plan.page_header !== undefined && plan.page_header !== null && plan.page_header !== "")
        ? (String(plan.page_header) === "1" || String(plan.page_header).toLowerCase() === "yes" ? "1" : "0")
        : "0";
    setRadioValue("page_header", pageHeaderVal);

    const pageFooterVal = (plan.page_footer !== undefined && plan.page_footer !== null && plan.page_footer !== "")
        ? (String(plan.page_footer) === "1" || String(plan.page_footer).toLowerCase() === "yes" ? "1" : "0")
        : "0";
    setRadioValue("page_footer", pageFooterVal);

    // Section D: Member Review Settings
    setRadioValue("reviews_enable_receiving", plan.reviews_enable_receiving || "no");
    setRadioValue("reviews_require_approval", plan.reviews_require_approval || "no");
    setToggleState("hide_reviews_rating_options", String(plan.hide_reviews_rating_options) === "1" || plan.hide_reviews_rating_options === 1 || plan.hide_reviews_rating_options === "yes" || plan.hide_reviews_rating_options === true);
    setToggleState("reviews_accept_delete", plan.reviews_accept_delete === "yes" || plan.reviews_accept_delete === true);
    setRadioValue("reviews_member_reply", plan.reviews_member_reply || "no");
    setRadioValue("allow_review_images", (String(plan.allow_review_images) === "1" || plan.allow_review_images === 1 || plan.allow_review_images === "yes") ? "1" : "0");

    // Section E: Membership Plan Badges
    setBadgePreview("profile_badge", plan.badge_profile_badge || "");
    setBadgePreview("search_badge", plan.badge_search_badge || "");
    setBadgePreview("dashboard_member_badge", plan.dashboard_member_badge || plan.badge_dashboard_badge || "");

    // Tab 3 Member's Dashboard
    setRadioValue("enable_contact_details", plan.enable_contact_details || "yes");
    setSelectValue("contact_details_form", plan.contact_details_form || "");
    setRadioValue("enable_additional_details", plan.enable_additional_details || "yes");
    setSelectValue("additional_details_form", plan.additional_details_form || "");
    setRadioValue("enable_about_me", plan.enable_about_me || "yes");
    setSelectValue("about_me_form", plan.about_me_form || "");

    setRadioValue("enable_profile_photo", plan.enable_profile_photo || "yes");
    setRadioValue("enable_logo_upload", plan.enable_logo_upload || "yes");
    setRadioValue("enable_cover_photo", plan.enable_cover_photo || "no");

    setRadioValue("show_profile_checklist", plan.show_profile_checklist || "yes");
    setRadioValue("show_profile_progress_bar", plan.show_profile_progress_bar || "yes");
    setRadioValue("show_publish_content", plan.show_publish_content || "yes");
    setRadioValue("show_manage_listing", plan.show_manage_listing || "yes");
    setRadioValue("show_account_snapshot", plan.show_account_snapshot || "yes");
    setRadioValue("show_member_badge", plan.show_member_badge || "no");
    setRadioValue("show_qr_code", plan.show_qr_code || "no");
    setRadioValue("show_recent_transactions", plan.show_recent_transactions || "no");

    setSelectValue("member_main_menu", plan.member_main_menu || "");
    const headerWidgetVal = (plan.user_dashboard_header_widget !== undefined && plan.user_dashboard_header_widget !== null)
        ? plan.user_dashboard_header_widget
        : (plan.dashboard_header_type || " ");
    setSelectValue("user_dashboard_header_widget", headerWidgetVal);
    updateRteCounters();
    setSelectValue("dashboard_footer_type", plan.dashboard_footer_type || "None Selected");

    setRadioValue("show_manage_billing", plan.show_manage_billing || "yes");
    setRadioValue("show_manage_leads", plan.show_manage_leads || "yes");
    setRadioValue("show_dashboard_banner_ads", plan.show_dashboard_banner_ads || "no");
    const statsVal = (plan.enable_profile_statistics !== undefined && plan.enable_profile_statistics !== null && String(plan.enable_profile_statistics).trim() !== "")
        ? String(plan.enable_profile_statistics).trim()
        : "2";
    setSelectValue("enable_profile_statistics", statsVal);
    setRadioValue("enable_personal_post_feed", plan.enable_personal_post_feed || "no");
    setCheckboxValue("stock_lib_pexel", !!plan.stock_lib_pexel);
    setCheckboxValue("stock_lib_pixabay", !!plan.stock_lib_pixabay);
    setCheckboxValue("stock_lib_giphy", !!plan.stock_lib_giphy);
    setCheckboxValue("stock_lib_unsplash", !!plan.stock_lib_unsplash);
    setRadioValue("show_business_toolkit", plan.show_business_toolkit || "no");
    setRadioValue("verify_listing", plan.verify_listing || "no");

    // Tab 4 Search Visibility
    setRadioValue("searchable", (plan.searchable !== false && plan.searchable !== "no" && plan.searchable !== "0") ? "yes" : "no");
    setRadioValue("search_unregistered_view", plan.search_unregistered_view || "yes");
    syncMembersOnlyAccess(plan.membership_restriction !== undefined ? plan.membership_restriction : (plan.search_members_only_access !== undefined ? plan.search_members_only_access : "0"));
    setToggleState("search_hide_search_engines", plan.search_hide_search_engines === "yes" || plan.search_hide_search_engines === true);
    setToggleState("search_nofollow_links", plan.search_nofollow_links === "yes" || plan.search_nofollow_links === true);
    setInputValue("search_priority", plan.search_priority !== undefined ? plan.search_priority : 0);
    const catLimit = plan.search_max_categories !== undefined ? plan.search_max_categories : (plan.category_limit !== undefined ? plan.category_limit : 0);
    setInputValue("search_max_categories", catLimit);

    const slugVal = plan.search_url_slug || "";
    setInputValue("search_url_slug", slugVal);
    updateSearchUrlSlugDisplay(slugVal, plan.id);

    setCheckboxValue("location_type_country", !!plan.location_type_country);
    setCheckboxValue("location_type_state", !!plan.location_type_state);
    setCheckboxValue("location_type_county", !!plan.location_type_county);
    setCheckboxValue("location_type_city", !!plan.location_type_city);
    setCheckboxValue("location_type_zip", !!plan.location_type_zip);
    const locLimit = plan.search_max_locations !== undefined ? plan.search_max_locations : (plan.location_limit !== undefined ? plan.location_limit : 0);
    setInputValue("search_max_locations", locLimit);

    setRadioValue("highlight_enabled", plan.highlight_enabled || "no");
    setInputValue("highlight_border_color", plan.highlight_border_color || "#35b681");
    setInputValue("highlight_text_color", plan.highlight_text_color || "#ffffff");
    setSelectValue("highlight_border_width", plan.highlight_border_width !== undefined ? String(plan.highlight_border_width) : "4");
    setSelectValue("highlight_border_radius", plan.highlight_border_radius !== undefined ? String(plan.highlight_border_radius) : "0");
    setInputValue("highlight_text_message", plan.highlight_text_message !== undefined ? plan.highlight_text_message : "");
    setSelectValue("highlight_font_size", plan.highlight_font_size !== undefined ? String(plan.highlight_font_size) : "16");
    setSelectValue("highlight_text_position", plan.highlight_text_position || "Across Photo");
    updateHighlightPreview();

    renderHiddenPlans(plan);

    // Tab 5 Post Publishing (dynamic from data_categories)
    populatePostPublishingTab(plan);

    isNewPlan = false;
    if (modalPlanHeading) modalPlanHeading.textContent = "Edit Membership Plan";
    if (headerSyncBdBtn) {
        headerSyncBdBtn.style.display = "inline-flex";
        headerSyncBdBtn.dataset.planId = plan.id;
    }
    if (headerSignUpPageBtn) {
        headerSignUpPageBtn.style.display = "inline-flex";
        headerSignUpPageBtn.href = checkoutUrl;
    }
    if (headerDeletePlanBtn) {
        headerDeletePlanBtn.style.display = "none";
        delete headerDeletePlanBtn.dataset.planId;
    }

    // Switch view to FULL PAGE EDIT VIEW
    listView.style.display = "none";
    editView.classList.remove("modal-mode");
    editView.classList.add("page-mode");
    editView.style.display = "block";
    document.body.classList.remove("modal-open");

    if (topCloseBtn) topCloseBtn.style.display = "none";
    if (backToListBtn) backToListBtn.style.display = "inline-flex";
    const editPlanTopNav = document.getElementById("editPlanTopNav");
    if (editPlanTopNav) editPlanTopNav.style.display = "flex";

    if (!opts.preserveTab) {
        const editBanner = document.getElementById("editSyncAlertBanner");
        if (editBanner) editBanner.style.display = "none";
        switchTab("tabSignups");
        window.scrollTo({ top: 0, behavior: "smooth" });
        const newUrl = `${window.location.pathname}?action=edit&id=${plan.id}`;
        window.history.pushState({ action: "edit", id: plan.id }, "", newUrl);
    }
}

// -------------------------------------------------------------------------
// Switch to Add View & Open Modal with Clean Neutral Defaults (No Dummy Data)
// -------------------------------------------------------------------------
function openNewPlanModal() {
    isNewPlan = true;
    activePlanId = 0;

    if (modalPlanHeading) modalPlanHeading.textContent = "Add Membership Plan";

    if (headerSyncBdBtn) {
        headerSyncBdBtn.style.display = "none";
        delete headerSyncBdBtn.dataset.planId;
    }
    const editBanner = document.getElementById("editSyncAlertBanner");
    if (editBanner) editBanner.style.display = "none";
    if (headerSignUpPageBtn) headerSignUpPageBtn.style.display = "none";
    if (headerDeletePlanBtn) {
        headerDeletePlanBtn.style.display = "none";
        delete headerDeletePlanBtn.dataset.planId;
    }
    if (backToListBtn) backToListBtn.style.display = "none";
    const editPlanTopNav = document.getElementById("editPlanTopNav");
    if (editPlanTopNav) editPlanTopNav.style.display = "none";
    if (topCloseBtn) topCloseBtn.style.display = "inline-flex";

    if (editSearchKeyword) editSearchKeyword.value = "";
    document.querySelectorAll(".search-matched").forEach(el => el.classList.remove("search-matched"));

    document.getElementById("plan_id").value = "";
    const nameInput = document.getElementById("membership_plan_name");
    nameInput.value = "";
    nameInput.placeholder = "Enter plan name";

    const firstOptVal = (list, key, fallback = "") => {
        const arr = Array.isArray(list) ? list : Object.values(list || {});
        return (arr.length && arr[0] && arr[0][key] !== undefined) ? String(arr[0][key]) : fallback;
    };

    // Account configuration (dynamic options from DB/BD)
    setSelectValue("account_type", "Paid");
    document.querySelectorAll('select[name="profile_type"], select[name="account_type"], #account_type').forEach(sel => {
        setSelectValue(sel.id || sel, "Paid");
    });
    setInputValue("claim_link_join_page", "");
    applyAccountTypeConditionalUI("Paid");
    setSelectValue("signup_form_id", firstOptVal(MP_OPTIONS && MP_OPTIONS.signup_forms, "form_name", "signup_free"));
    setSelectValue("preferred_payment_term", "yearly");

    // Pricing Fields
    setInputValue("monthly_price", "0.00");
    setCheckboxValue("monthly_price_admin_only", false);
    setInputValue("quarterly_price", "0.00");
    setCheckboxValue("quarterly_price_admin_only", false);
    setInputValue("semi_yearly_price", "0.00");
    setCheckboxValue("semi_yearly_price_admin_only", false);
    setInputValue("yearly_price", "0.00");
    setCheckboxValue("yearly_price_admin_only", false);
    setInputValue("biennially_price", "0.00");
    setCheckboxValue("biennially_price_admin_only", false);
    setInputValue("triennially_price", "0.00");
    setCheckboxValue("triennially_price_admin_only", false);
    setInputValue("one_time_setup_fee", "0.00");
    setInputValue("lead_price", "0.00");
    setInputValue("price_to_purchase_leads", "0.00");
    setSelectValue("conversion_tracking_widget", "");

    // Free Trial defaults
    setRadioValue("enable_free_trial_new", "no");
    setInputValue("enable_free_trial_period", "0");
    setInputValue("free_trial_days", "0");
    setSelectValue("enable_free_trial_options", "free_trial_option_cc_no_authorize");
    setSelectValue("free_trial_options_new", "free_trial_option_cc_no_authorize");
    setRadioValue("enable_free_trial_change", "no");
    setInputValue("free_trial_days_change", "0");
    setSelectValue("enable_free_trial_upgrade_options", "free_trial_option_cc_no_authorize");
    setSelectValue("free_trial_options_change", "free_trial_option_cc_no_authorize");

    // Public Signups defaults
    setRadioValue("disable_public_signups", "no");
    setSelectValue("signup_email_sent", "not-send-template");
    setCheckboxValue("send_signup_email_copy", false);
    setSelectValue("after_signup_status", "active");
    setSelectValue("signup_sidebar", "");
    setSidebarPositionValue("signup_sidebar_position", "2");
    setSelectValue("preselect_top_category", "");
    setSelectValue("preselect_listing_type", "Personal / Individual");
    setInputValue("redirect_after_signup", "/account/home");
    setInputValue("redirect_after_login", "/account/home");
    setRadioValue("show_order_summary_signup", "yes");
    setSelectValue("show_promo_code_signup", "Left");
    setSelectValue("coupon_code_position", "Left");
    updatePromoCodeVisibilitySignup();
    setInputValue("signup_url_suffix", "");
    const urlViewEl = document.getElementById("urlViewLink");
    if (urlViewEl) urlViewEl.href = getCheckoutUrl({ id: "", signup_url_suffix: "" });

    // Dashboard credits defaults
    setRadioValue("display_credits_dashboard", "no");
    setInputValue("reward_credits_signup", "0.00");
    setCheckboxValue("assign_credits_referred_only", false);
    setInputValue("reward_credits_plan_change", "0.00");
    setRadioValue("assign_referral_credits", "no");
    setInputValue("referral_credits_assigned", "0.00");

    // Upgrade settings defaults
    setSelectValue("upgrade_email_sent", "not-send-template");
    setCheckboxValue("send_upgrade_email_copy", false);
    setSelectValue("after_upgrade_status", "hold_req_admin");
    setRadioValue("show_order_summary_upgrade", "yes");
    setSelectValue("show_promo_code_upgrade", "Left");
    setSelectValue("promo_code_position", "Left");
    updatePromoCodeVisibilityUpgrade();

    // Clear RTEs & Badges
    const headerEditor = document.getElementById("upgradeHeaderEditor");
    const descEditor = document.getElementById("upgradeDescEditor");
    if (headerEditor) headerEditor.innerHTML = "";
    if (descEditor) descEditor.innerHTML = "";
    updateRteCounters();

    setBadgePreview("profile_badge", "");
    setBadgePreview("search_badge", "");
    setBadgePreview("dashboard_member_badge", "");

    // Tab 2 Profile defaults
    for (let pos = 1; pos <= 6; pos++) {
        const defKey = defaultPositionKeys[pos] || "empty";
        setSelectValue(`overview_pos_${pos}`, defKey);
        const sel = document.getElementById(`overview_pos_${pos}`);
        if (sel) previousOverviewPositions[pos] = sel.value;
    }
    getOverviewDbOrdersFromUI();
    validateOverviewDuplicates();

    setRadioValue("profile_show_website", "yes");
    setRadioValue("profile_show_social", "yes");
    setRadioValue("profile_show_phone", "yes");
    setRadioValue("profile_layout", "1");
    setRadioValue("profile_show_specialties", "yes");
    setRadioValue("profile_show_click_to_call", "yes");
    setSelectValue("profile_sidebar", "");
    setSelectValue("profile_connection_banner_position", "below_profile_photo");
    setRadioValue("profile_show_breadcrumbs", "yes");
    setRadioValue("profile_show_send_message", "yes");
    setCheckboxValue("profile_chat_receive", false);
    setCheckboxValue("profile_chat_send", false);
    setRadioValue("profile_show_banner_ads", "no");
    setRadioValue("page_header", "0");
    setRadioValue("page_footer", "0");
    setRadioValue("reviews_enable_receiving", "yes");
    setRadioValue("reviews_require_approval", "yes");
    setToggleState("hide_reviews_rating_options", false);
    setToggleState("reviews_accept_delete", false);
    setRadioValue("reviews_member_reply", "yes");
    setRadioValue("allow_review_images", "1");
    setRadioValue("enable_contact_details", "yes");
    setSelectValue("contact_details_form", firstOptVal(MP_OPTIONS && MP_OPTIONS.contact_forms, "form_name", ""));
    setRadioValue("enable_additional_details", "yes");
    setSelectValue("additional_details_form", firstOptVal(MP_OPTIONS && MP_OPTIONS.listing_forms, "form_name", ""));
    setRadioValue("enable_about_me", "yes");
    setSelectValue("about_me_form", firstOptVal(MP_OPTIONS && MP_OPTIONS.about_forms, "form_name", ""));
    setRadioValue("enable_profile_photo", "yes");
    setRadioValue("enable_logo_upload", "yes");
    setRadioValue("enable_cover_photo", "no");

    // Tab 3 Dashboard defaults
    setRadioValue("show_profile_checklist", "yes");
    setRadioValue("show_profile_progress_bar", "yes");
    setRadioValue("show_publish_content", "yes");
    setRadioValue("show_manage_listing", "yes");
    setRadioValue("show_account_snapshot", "yes");
    setRadioValue("show_member_badge", "no");
    setRadioValue("show_qr_code", "no");
    setRadioValue("show_recent_transactions", "no");
    setSelectValue("member_main_menu", "");
    setSelectValue("user_dashboard_header_widget", " ");
    setSelectValue("dashboard_footer_type", "None Selected");
    setRadioValue("show_manage_billing", "yes");
    setRadioValue("show_manage_leads", "yes");
    setRadioValue("show_dashboard_banner_ads", "no");
    setSelectValue("enable_profile_statistics", "2");
    setRadioValue("enable_personal_post_feed", "no");
    setCheckboxValue("stock_lib_pexel", false);
    setCheckboxValue("stock_lib_pixabay", false);
    setCheckboxValue("stock_lib_giphy", false);
    setCheckboxValue("stock_lib_unsplash", false);
    setRadioValue("show_business_toolkit", "no");
    setRadioValue("verify_listing", "no");

    // Tab 4 Search Visibility defaults
    setRadioValue("searchable", "yes");
    setRadioValue("search_unregistered_view", "yes");
    syncMembersOnlyAccess("0");
    setToggleState("search_hide_search_engines", false);
    setToggleState("search_nofollow_links", false);
    setInputValue("search_priority", "0");
    setInputValue("search_max_categories", "0");
    setInputValue("search_url_slug", "");
    updateSearchUrlSlugDisplay("", 0);
    setCheckboxValue("location_type_country", false);
    setCheckboxValue("location_type_state", false);
    setCheckboxValue("location_type_county", false);
    setCheckboxValue("location_type_city", false);
    setCheckboxValue("location_type_zip", false);
    setInputValue("search_max_locations", "0");
    setRadioValue("highlight_enabled", "no");
    setInputValue("highlight_border_color", "#35b681");
    setInputValue("highlight_text_color", "#ffffff");
    setSelectValue("highlight_border_width", "4");
    setSelectValue("highlight_border_radius", "0");
    setInputValue("highlight_text_message", "");
    setSelectValue("highlight_font_size", "16");
    setSelectValue("highlight_text_position", "Across Photo");
    updateHighlightPreview();

    renderUpgradeOptionsCards({ id: 0, upgrade_options: [] });
    renderHiddenPlans({ id: 0, hidden_search_plans: [] });
    populatePostPublishingTab({});

    // Switch view to modal
    listView.style.display = "block";
    editView.classList.remove("page-mode");
    editView.classList.add("modal-mode");
    editView.style.display = "flex";
    document.body.classList.add("modal-open");
    if (topCloseBtn) topCloseBtn.style.display = "inline-flex";
    if (backToListBtn) backToListBtn.style.display = "none";

    switchTab("tabSignups");

    const modalBody = document.querySelector(".modal-plan-body");
    if (modalBody) modalBody.scrollTop = 0;

    setTimeout(() => {
        nameInput.focus();
    }, 120);

    const newUrl = `${window.location.pathname}?action=new`;
    window.history.pushState({ action: "new" }, "", newUrl);
}

// -------------------------------------------------------------------------
// Render Upgrade Options Cards for Other Plans
// -------------------------------------------------------------------------
function renderUpgradeOptionsCards(activePlan) {
    const otherPlans = plans.filter(p => parseInt(p.id, 10) !== parseInt(activePlan.id, 10));
    const savedUpgrades = activePlan.upgrade_options || [];

    upgradeCardsContainer.innerHTML = otherPlans.map(p => {
        const saved = savedUpgrades.find(u => parseInt(u.plan_id, 10) === parseInt(p.id, 10)) || {};
        const isClaimPlan = (
            parseInt(p.id, 10) === 6 ||
            String(p.name || '').trim().toLowerCase() === 'my claim listing' ||
            String(p.account_type || '').toLowerCase() === 'claim' ||
            String(p.profile_type || '').toLowerCase() === 'claim'
        );
        const isChecked = !isClaimPlan && !!saved.checked;
        const displayOrder = !isClaimPlan && saved.order !== undefined ? saved.order : "";
        const isPreselected = !isClaimPlan && !!saved.preselected;

        if (isClaimPlan) {
            return `
        <div class="col-md-4">
            <div class="upgrade-card-box is-disabled" style="background-color: #f8f9fa !important; border-color: #e2e8f0 !important; cursor: not-allowed !important; pointer-events: none !important; user-select: none !important;">
                <div class="upgrade-card-top" style="color: #9ca3af !important;">
                    <label class="checkbox-label-item" style="color: #9ca3af !important; cursor: not-allowed !important; pointer-events: none !important;">
                        <input type="checkbox" class="upgrade-plan-checkbox" data-target-id="${p.id}" disabled style="cursor: not-allowed !important; pointer-events: none !important; opacity: 0.45 !important;">
                        <span style="color: #9ca3af !important;">${escapeHtml(p.name)}</span>
                    </label>
                </div>
                <div class="upgrade-card-bottom" style="color: #9ca3af !important;">
                    <div class="upgrade-order-control" style="color: #9ca3af !important;">
                        <span style="color: #9ca3af !important;">Display Order</span>
                        <input type="text" class="upgrade-plan-order" data-target-id="${p.id}" value="${escapeHtml(displayOrder)}" disabled readonly style="background-color: #f1f3f5 !important; border-color: #e2e8f0 !important; color: #9ca3af !important; cursor: not-allowed !important; pointer-events: none !important;">
                    </div>
                    <label class="upgrade-preselected-control" style="color: #9ca3af !important; cursor: not-allowed !important; pointer-events: none !important;">
                        <input type="radio" name="upgrade_preselected_plan" class="upgrade-preselected-radio" value="${p.id}" disabled style="cursor: not-allowed !important; pointer-events: none !important; opacity: 0.45 !important;">
                        <span style="color: #9ca3af !important;">Pre-Selected Plan</span>
                    </label>
                </div>
            </div>
        </div>`;
        }

        return `
        <div class="col-md-4">
            <div class="upgrade-card-box">
                <div class="upgrade-card-top">
                    <label class="checkbox-label-item">
                        <input type="checkbox" class="upgrade-plan-checkbox" data-target-id="${p.id}" ${isChecked ? 'checked' : ''}>
                        <span>${escapeHtml(p.name)}</span>
                    </label>
                </div>
                <div class="upgrade-card-bottom">
                    <div class="upgrade-order-control">
                        <span>Display Order</span>
                        <input type="text" class="upgrade-plan-order" data-target-id="${p.id}" value="${escapeHtml(displayOrder)}">
                    </div>
                    <label class="upgrade-preselected-control ${isPreselected ? 'is-active' : ''}">
                        <input type="radio" name="upgrade_preselected_plan" class="upgrade-preselected-radio" value="${p.id}" ${isPreselected ? 'checked' : ''}>
                        <span>Pre-Selected Plan</span>
                    </label>
                </div>
            </div>
        </div>`;
    }).join("");

    // Radio change styling listener (only for non-disabled radios)
    upgradeCardsContainer.querySelectorAll('.upgrade-preselected-radio:not(:disabled)').forEach(r => {
        r.addEventListener('change', () => {
            upgradeCardsContainer.querySelectorAll('.upgrade-preselected-control').forEach(c => c.classList.remove('is-active'));
            if (r.checked) {
                r.closest('.upgrade-preselected-control').classList.add('is-active');
            }
        });
    });

    enforceClaimCardDisabled();
}

function enforceClaimCardDisabled() {
    if (!upgradeCardsContainer) return;
    upgradeCardsContainer.querySelectorAll('.upgrade-card-box').forEach(card => {
        const chk = card.querySelector('.upgrade-plan-checkbox');
        const cardTitle = card.querySelector('.upgrade-card-top span')?.textContent?.trim()?.toLowerCase() || '';
        const targetId = parseInt(chk?.dataset?.targetId || '0', 10);
        const targetPlan = plans.find(p => parseInt(p.id, 10) === targetId);
        const isClaim = targetId === 6 || cardTitle === 'my claim listing' || (targetPlan && (String(targetPlan.account_type).toLowerCase() === 'claim' || String(targetPlan.profile_type).toLowerCase() === 'claim'));
        if (isClaim) {
            card.classList.add('is-disabled');
            card.style.cssText = "background-color: #f8f9fa !important; border-color: #e2e8f0 !important; cursor: not-allowed !important; pointer-events: none !important; user-select: none !important;";
            if (chk) {
                chk.disabled = true;
                chk.checked = false;
                chk.style.cssText = "cursor: not-allowed !important; pointer-events: none !important; opacity: 0.45 !important;";
            }
            const ord = card.querySelector('.upgrade-plan-order');
            if (ord) {
                ord.disabled = true;
                ord.readOnly = true;
                ord.style.cssText = "background-color: #f1f3f5 !important; border-color: #e2e8f0 !important; color: #9ca3af !important; cursor: not-allowed !important; pointer-events: none !important;";
            }
            const rad = card.querySelector('.upgrade-preselected-radio');
            if (rad) {
                rad.disabled = true;
                rad.checked = false;
                rad.style.cssText = "cursor: not-allowed !important; pointer-events: none !important; opacity: 0.45 !important;";
            }
            const preCtrl = card.querySelector('.upgrade-preselected-control');
            if (preCtrl) {
                preCtrl.classList.remove('is-active');
                preCtrl.style.cssText = "color: #9ca3af !important; cursor: not-allowed !important; pointer-events: none !important;";
            }
            const topEl = card.querySelector('.upgrade-card-top');
            if (topEl) topEl.style.cssText = "color: #9ca3af !important;";
            const topSpan = card.querySelector('.upgrade-card-top span');
            if (topSpan) topSpan.style.cssText = "color: #9ca3af !important;";
            const btmEl = card.querySelector('.upgrade-card-bottom');
            if (btmEl) btmEl.style.cssText = "color: #9ca3af !important;";
            const ordCtrl = card.querySelector('.upgrade-order-control');
            if (ordCtrl) ordCtrl.style.cssText = "color: #9ca3af !important;";
            const ordSpan = card.querySelector('.upgrade-order-control span');
            if (ordSpan) ordSpan.style.cssText = "color: #9ca3af !important;";
        }
    });
}

// -------------------------------------------------------------------------
// Save Changes Functionality (Two-Way Localhost DB -> BD API Sync)
// -------------------------------------------------------------------------
function saveCurrentPlan() {
    if (!isNewPlan && !activePlanId) return;

    const planNameInput = document.getElementById("membership_plan_name");
    const planName = planNameInput.value.trim();
    if (!planName) {
        showToast("Please enter a valid Membership Plan Name.", true);
        planNameInput.focus();
        return;
    }

    const creating = !!isNewPlan;

    // Collect upgrade cards options
    const collectedUpgrades = [];
    upgradeCardsContainer.querySelectorAll('.upgrade-card-box').forEach(card => {
        const chk = card.querySelector('.upgrade-plan-checkbox');
        const ord = card.querySelector('.upgrade-plan-order');
        const rad = card.querySelector('.upgrade-preselected-radio');
        if (chk) {
            collectedUpgrades.push({
                plan_id: parseInt(chk.dataset.targetId, 10),
                checked: chk.disabled ? false : chk.checked,
                order: ord && !ord.disabled ? ord.value.trim() : "",
                preselected: rad && !rad.disabled ? rad.checked : false
            });
        }
    });

    // Collect dynamic Tab 5 post types from #dynamicPostTypesContainer
    const postItems = {};
    let activePostTypeCount = 0;
    document.querySelectorAll("#dynamicPostTypesContainer .post-pub-row[data-data-id]").forEach(row => {
        const did = String(row.getAttribute("data-data-id") || "").trim();
        if (!did) return;
        const canPost = getCheckboxValue(`post_pt_${did}_can_post`);
        if (canPost) activePostTypeCount++;
        const item = {
            data_id: parseInt(did, 10),
            can_post: canPost,
            setting_1: getSelectValue(`post_pt_${did}_setting_1`),
            setting_2: getSelectValue(`post_pt_${did}_setting_2`),
            max_free: parseInt(getInputValue(`post_pt_${did}_max_free`), 10) || 0,
            price_extra: getInputValue(`post_pt_${did}_price_extra`) || "1.00"
        };
        if (did === "15" || did === "71") {
            item.can_view = getCheckboxValue(`post_pt_${did}_can_view`);
        }
        const photosEl = document.getElementById(`post_pt_${did}_max_photos`);
        if (photosEl) {
            item.max_photos = parseInt(photosEl.value, 10) || 0;
        }
        postItems[did] = item;
    });

    const headerEditor = document.getElementById("upgradeHeaderEditor");
    const descEditor = document.getElementById("upgradeDescEditor");
    const overviewDbOrders = getOverviewDbOrdersFromUI();

    const payload = {
        csrf_token: MP_CSRF_TOKEN,
        id: creating ? 0 : activePlanId,
        name: planName,
        account_type: getSelectValue("account_type") || getAccountTypeValue(),
        profile_type: (getSelectValue("account_type") || getAccountTypeValue()).toLowerCase(),
        claim_link_join_page: getInputValue("claim_link_join_page"),
        signup_form_id: getSelectValue("signup_form_id"),
        preferred_payment_term: getSelectValue("preferred_payment_term"),

        monthly_price: getInputValue("monthly_price"),
        monthly_price_admin_only: getCheckboxValue("monthly_price_admin_only"),
        quarterly_price: getInputValue("quarterly_price"),
        quarterly_price_admin_only: getCheckboxValue("quarterly_price_admin_only"),
        semi_yearly_price: getInputValue("semi_yearly_price"),
        semi_yearly_price_admin_only: getCheckboxValue("semi_yearly_price_admin_only"),
        yearly_price: getInputValue("yearly_price"),
        yearly_price_admin_only: getCheckboxValue("yearly_price_admin_only"),
        biennially_price: getInputValue("biennially_price"),
        biennially_price_admin_only: getCheckboxValue("biennially_price_admin_only"),
        triennially_price: getInputValue("triennially_price"),
        triennially_price_admin_only: getCheckboxValue("triennially_price_admin_only"),

        one_time_setup_fee: getInputValue("one_time_setup_fee"),
        lead_price: getInputValue("lead_price") || getInputValue("price_to_purchase_leads") || "0.00",
        price_to_purchase_leads: getInputValue("lead_price") || getInputValue("price_to_purchase_leads") || "0.00",
        conversion_tracking_widget: getSelectValue("conversion_tracking_widget"),

        enable_free_trial_new: getRadioValue("enable_free_trial_new"),
        enable_free_trial_period: getInputValue("enable_free_trial_period") || getInputValue("free_trial_days") || "0",
        free_trial_days: getInputValue("enable_free_trial_period") || getInputValue("free_trial_days") || "0",
        enable_free_trial_options: getSelectValue("enable_free_trial_options") || getSelectValue("free_trial_options_new"),
        free_trial_options_new: getSelectValue("enable_free_trial_options") || getSelectValue("free_trial_options_new"),
        enable_free_trial_change: getRadioValue("enable_free_trial_change"),
        free_trial_days_change: getInputValue("free_trial_days_change"),
        enable_free_trial_upgrade_options: getSelectValue("enable_free_trial_upgrade_options") || getSelectValue("free_trial_options_change"),
        free_trial_options_change: getSelectValue("enable_free_trial_upgrade_options") || getSelectValue("free_trial_options_change"),

        disable_public_signups: getRadioValue("disable_public_signups"),
        signupsDisabled: getRadioValue("disable_public_signups") === "yes",
        signup_email_sent: getSelectValue("signup_email_sent"),
        send_signup_email_copy: getCheckboxValue("send_signup_email_copy"),
        after_signup_status: getSelectValue("after_signup_status"),
        signup_sidebar: getSelectValue("signup_sidebar"),
        signup_sidebar_position: getSelectValue("signup_sidebar_position"),
        preselect_top_category: getSelectValue("preselect_top_category"),
        preselect_listing_type: getSelectValue("preselect_listing_type"),
        redirect_after_signup: getInputValue("redirect_after_signup"),
        redirect_after_login: getInputValue("redirect_after_login"),
        show_order_summary_signup: getRadioValue("show_order_summary_signup"),
        show_promo_code_signup: getSelectValue("show_promo_code_signup") || getSelectValue("coupon_code_position") || "left",
        coupon_code_position: getSelectValue("show_promo_code_signup") || getSelectValue("coupon_code_position") || "Left",
        signup_url_suffix: getInputValue("signup_url_suffix"),

        display_credits_dashboard: getRadioValue("display_credits_dashboard"),
        reward_credits_signup: getInputValue("reward_credits_signup"),
        assign_credits_referred_only: getCheckboxValue("assign_credits_referred_only"),
        reward_credits_plan_change: getInputValue("reward_credits_plan_change"),
        assign_referral_credits: getRadioValue("assign_referral_credits"),
        referral_credits_assigned: getInputValue("referral_credits_assigned"),

        upgrade_email_sent: getSelectValue("upgrade_email_sent"),
        send_upgrade_email_copy: getCheckboxValue("send_upgrade_email_copy"),
        after_upgrade_status: getSelectValue("after_upgrade_status"),
        show_order_summary_upgrade: getRadioValue("show_order_summary_upgrade"),
        show_promo_code_upgrade: getSelectValue("show_promo_code_upgrade") || getSelectValue("promo_code_position") || "left",
        promo_code_position: getSelectValue("show_promo_code_upgrade") || getSelectValue("promo_code_position") || "Left",

        upgrade_options: collectedUpgrades,
        upgrade_page_header_content: headerEditor ? normalizeRteHtml(headerEditor.innerHTML) : "",
        upgrade_page_description: descEditor ? normalizeRteHtml(descEditor.innerHTML) : "",

        // Tab 2 Profile Page Settings
        location_map_order: overviewDbOrders.location_map_order,
        user_quote_order: overviewDbOrders.user_quote_order,
        contact_details_order: overviewDbOrders.contact_details_order,
        listing_details_order: overviewDbOrders.listing_details_order,
        about_order: overviewDbOrders.about_order,
        list_services_areas_order: overviewDbOrders.list_services_areas_order,
        overview_pos_1: getSelectValue("overview_pos_1"),
        overview_pos_2: getSelectValue("overview_pos_2"),
        overview_pos_3: getSelectValue("overview_pos_3"),
        overview_pos_4: getSelectValue("overview_pos_4"),
        overview_pos_5: getSelectValue("overview_pos_5"),
        overview_pos_6: getSelectValue("overview_pos_6"),

        profile_show_website: getRadioValue("profile_show_website"),
        profile_show_social: getRadioValue("profile_show_social"),
        profile_show_phone: getRadioValue("profile_show_phone"),
        profile_layout: getRadioValue("profile_layout") === "0" ? "0" : "1",
        profile_show_specialties: getRadioValue("profile_show_specialties"),
        profile_show_click_to_call: getRadioValue("profile_show_click_to_call"),

        profile_sidebar: getSelectValue("profile_sidebar"),
        profile_connection_banner_position: getSelectValue("profile_connection_banner_position"),
        profile_claim_banner_position: getSelectValue("profile_connection_banner_position"),
        profile_show_breadcrumbs: getRadioValue("profile_show_breadcrumbs"),
        profile_show_send_message: getRadioValue("profile_show_send_message"),
        profile_chat_receive: getCheckboxValue("profile_chat_receive"),
        profile_chat_send: getCheckboxValue("profile_chat_send"),
        profile_show_banner_ads: getRadioValue("profile_show_banner_ads"),
        page_header: getRadioValue("page_header") || "0",
        page_footer: getRadioValue("page_footer") || "0",

        reviews_enable_receiving: getRadioValue("reviews_enable_receiving"),
        reviews_require_approval: getRadioValue("reviews_require_approval"),
        hide_reviews_rating_options: (getInputValue("hide_reviews_rating_options") === "1" || getInputValue("hide_reviews_rating_options") === "yes") ? "1" : "0",
        reviews_accept_delete: getInputValue("reviews_accept_delete"),
        reviews_member_reply: getRadioValue("reviews_member_reply"),
        allow_review_images: (getRadioValue("allow_review_images") === "1" || getRadioValue("allow_review_images") === "yes") ? "1" : "0",

        badge_profile_badge: getInputValue("badge_profile_badge"),
        badge_search_badge: getInputValue("badge_search_badge"),
        dashboard_member_badge: getInputValue("dashboard_member_badge") || getInputValue("badge_dashboard_badge"),
        badge_dashboard_badge: getInputValue("dashboard_member_badge") || getInputValue("badge_dashboard_badge"),

        // Tab 3 Member's Dashboard
        enable_contact_details: getRadioValue("enable_contact_details") || "yes",
        contact_details_form: getSelectValue("contact_details_form"),
        enable_additional_details: getRadioValue("enable_additional_details") || "yes",
        additional_details_form: getSelectValue("additional_details_form"),
        enable_about_me: getRadioValue("enable_about_me") || "yes",
        about_me_form: getSelectValue("about_me_form"),

        enable_profile_photo: getRadioValue("enable_profile_photo") || "yes",
        enable_logo_upload: getRadioValue("enable_logo_upload") || "yes",
        enable_cover_photo: getRadioValue("enable_cover_photo") || "no",

        show_profile_checklist: getRadioValue("show_profile_checklist") || "yes",
        show_profile_progress_bar: getRadioValue("show_profile_progress_bar") || "yes",
        show_publish_content: getRadioValue("show_publish_content") || "yes",
        show_manage_listing: getRadioValue("show_manage_listing") || "yes",
        show_account_snapshot: getRadioValue("show_account_snapshot") || "yes",
        show_member_badge: getRadioValue("show_member_badge") || "no",
        show_qr_code: getRadioValue("show_qr_code") || "no",
        show_recent_transactions: getRadioValue("show_recent_transactions") || "no",

        member_main_menu: getSelectValue("member_main_menu"),
        user_dashboard_header_widget: getSelectValue("user_dashboard_header_widget"),
        dashboard_header_type: getSelectValue("user_dashboard_header_widget"),
        dashboard_footer_type: getSelectValue("dashboard_footer_type"),

        show_manage_billing: getRadioValue("show_manage_billing") || "yes",
        show_manage_leads: getRadioValue("show_manage_leads") || "yes",
        show_dashboard_banner_ads: getRadioValue("show_dashboard_banner_ads") || "no",
        enable_profile_statistics: getSelectValue("enable_profile_statistics") || "2",
        enable_personal_post_feed: getRadioValue("enable_personal_post_feed") || "no",
        stock_lib_pexel: getCheckboxValue("stock_lib_pexel"),
        stock_lib_pixabay: getCheckboxValue("stock_lib_pixabay"),
        stock_lib_giphy: getCheckboxValue("stock_lib_giphy"),
        stock_lib_unsplash: getCheckboxValue("stock_lib_unsplash"),
        show_business_toolkit: getRadioValue("show_business_toolkit") || "no",
        verify_listing: getRadioValue("verify_listing") || "no",

        // Tab 4 Search Visibility
        searchable: getRadioValue("searchable") === "yes",
        search_unregistered_view: getRadioValue("search_unregistered_view") || "yes",
        membership_restriction: getMembersOnlyAccessValue(),
        search_members_only_access: getMembersOnlyAccessValue(),
        search_hide_search_engines: getInputValue("search_hide_search_engines") || "no",
        search_nofollow_links: getInputValue("search_nofollow_links") || "no",
        search_priority: parseInt(getInputValue("search_priority"), 10) || 0,
        search_max_categories: getInputValue("search_max_categories") || "0",
        category_limit: parseInt(getInputValue("search_max_categories"), 10) || 0,
        search_url_slug: getInputValue("search_url_slug"),

        location_type_country: getCheckboxValue("location_type_country"),
        location_type_state: getCheckboxValue("location_type_state"),
        location_type_county: getCheckboxValue("location_type_county"),
        location_type_city: getCheckboxValue("location_type_city"),
        location_type_zip: getCheckboxValue("location_type_zip"),
        search_max_locations: getInputValue("search_max_locations") || "0",
        location_limit: parseInt(getInputValue("search_max_locations"), 10) || 0,

        highlight_enabled: getRadioValue("highlight_enabled") || "no",
        highlight_border_color: getInputValue("highlight_border_color") || "#35b681",
        highlight_text_color: getInputValue("highlight_text_color") || "#ffffff",
        highlight_border_width: getSelectValue("highlight_border_width") || "4",
        highlight_border_radius: getSelectValue("highlight_border_radius") || "0",
        highlight_text_message: getInputValue("highlight_text_message"),
        highlight_font_size: getSelectValue("highlight_font_size") || "16",
        highlight_text_position: getSelectValue("highlight_text_position") || "Across Photo",

        hidden_search_plans: Array.from(document.querySelectorAll(".hidden-plan-checkbox:checked")).map(cb => parseInt(cb.dataset.planId, 10)).filter(n => !isNaN(n)),

        data_settings_read: Array.from(document.querySelectorAll('input[name="data_settings_read[]"]:checked')).map(cb => cb.value.trim()),
        can_view_all: getCheckboxValue("checkCanViewAll"),

        // Tab 5 Post Publishing (dynamic keyed by data_id)
        post_publishing: {
            can_view_all: getCheckboxValue("checkCanViewAll"),
            data_settings_read: Array.from(document.querySelectorAll('input[name="data_settings_read[]"]:checked')).map(cb => cb.value.trim()),
            bookmark_favorites: {
                active: getCheckboxValue("post_bookmark_favorites_active")
            },
            member_specialties: {
                active: getCheckboxValue("post_member_specialties_active")
            },
            sub_accounts: {
                active: getCheckboxValue("post_sub_accounts_active"),
                hide_parent: getCheckboxValue("post_sub_accounts_hide_parent"),
                show_tab: getCheckboxValue("post_sub_accounts_show_tab"),
                limit: parseInt(getInputValue("post_sub_accounts_limit"), 10) || 0
            },
            items: postItems
        },
        canPost: activePostTypeCount
    };

    const origSaveHtml = headerSaveChangesBtn.innerHTML;
    headerSaveChangesBtn.disabled = true;
    headerSaveChangesBtn.innerHTML = `<i class="fa fa-spinner fa-spin"></i> ${creating ? "Creating & Syncing..." : "Saving & Syncing..."}`;

    const endpoint = `api-membership-plans.php?action=${creating ? "create_plan" : "save_plan"}`;
    payload.csrf_token = MP_CSRF_TOKEN;
    fetch(endpoint, {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-Token": MP_CSRF_TOKEN
        },
        body: JSON.stringify(payload)
    })
    .then(res => res.text().then(raw => {
        let parsed = null;
        try {
            parsed = JSON.parse(raw);
        } catch (e) {}
        return { ok: res.ok, status: res.status, data: parsed, raw };
    }))
    .then(({ ok, status, data, raw }) => {
        headerSaveChangesBtn.disabled = false;
        headerSaveChangesBtn.innerHTML = origSaveHtml;

        if (data && data.csrf_token) {
            window.MP_CSRF_TOKEN = data.csrf_token;
        }

        if (!ok || !data || !data.success) {
            const errMsg = (data && data.error)
                ? data.error
                : `Failed to sync membership plan with server/BD (HTTP ${status}).${raw ? " " + raw.slice(0, 140) : ""}`;
            showToast(errMsg, true);
            showSyncBanner(errMsg, "error");
            return;
        }

        if (Array.isArray(data.plans)) {
            plans = data.plans;
        } else if (data.plan) {
            const savedId = parseInt(data.plan.id, 10);
            const idx = plans.findIndex(p => parseInt(p.id, 10) === savedId);
            if (idx !== -1) {
                plans[idx] = data.plan;
            } else {
                plans.push(data.plan);
            }
        }
        if (data.options) {
            MP_OPTIONS = data.options;
            renderDynamicDropdowns(MP_OPTIONS);
            renderDynamicPostTypes(MP_OPTIONS.post_types || []);
        }

        applyPlanListFilter();
        const okMsg = data.message || `Membership Plan "${planName}" saved locally and synced to Brilliant Directories.`;
        showToast(okMsg);
        showSyncBanner(okMsg, "success");

        if (creating) {
            closeModal();
        } else if (data.plan) {
            populateEditView(data.plan);
        }
    })
    .catch(err => {
        headerSaveChangesBtn.disabled = false;
        headerSaveChangesBtn.innerHTML = origSaveHtml;
        const msg = `Network or API error while syncing plan with BD: ${err && err.message ? err.message : "Request failed"}`;
        showToast(msg, true);
        showSyncBanner(msg, "error");
    });
}

// -------------------------------------------------------------------------
// Navigation & Views
// -------------------------------------------------------------------------
function closeModal() {
    editView.style.display = "none";
    editView.classList.remove("modal-mode");
    editView.classList.remove("page-mode");
    document.body.classList.remove("modal-open");
    if (topCloseBtn) topCloseBtn.style.display = "none";
    if (backToListBtn) backToListBtn.style.display = "none";
    const editPlanTopNav = document.getElementById("editPlanTopNav");
    if (editPlanTopNav) editPlanTopNav.style.display = "none";
    if (headerSyncBdBtn) {
        headerSyncBdBtn.style.display = "none";
        delete headerSyncBdBtn.dataset.planId;
    }
    const editBanner = document.getElementById("editSyncAlertBanner");
    if (editBanner) editBanner.style.display = "none";
    if (headerDeletePlanBtn) {
        headerDeletePlanBtn.style.display = "none";
        delete headerDeletePlanBtn.dataset.planId;
    }
    closeAllActionMenus();
    listView.style.display = "block";
    activePlanId = null;
    isNewPlan = false;
    const cleanUrl = window.location.pathname;
    window.history.pushState({}, "", cleanUrl);
}

function switchToList() {
    closeModal();
}

function switchTab(targetId) {
    document.querySelectorAll(".tab-btn").forEach(btn => {
        btn.classList.toggle("active", btn.dataset.tab === targetId);
    });
    document.querySelectorAll(".tab-pane").forEach(pane => {
        pane.classList.toggle("active", pane.id === targetId);
    });
}

// -------------------------------------------------------------------------
// Rich Text Editor Helpers & Event Listeners
// -------------------------------------------------------------------------
function normalizeRteHtml(html) {
    const raw = (html === undefined || html === null) ? "" : String(html);
    if (!raw.trim()) return "";
    const tmp = document.createElement("div");
    tmp.innerHTML = raw;
    const text = (tmp.textContent || tmp.innerText || "").replace(/[\s\u00A0\u200B]+/g, "");
    const hasMedia = !!tmp.querySelector("img, video, audio, iframe, embed, object, hr, svg, table");
    return (text === "" && !hasMedia) ? "" : raw;
}

function updateRteCounters() {
    const hEd = document.getElementById("upgradeHeaderEditor");
    const dEd = document.getElementById("upgradeDescEditor");
    const hCount = document.getElementById("upgradeHeaderCharCount");
    const dCount = document.getElementById("upgradeDescCharCount");

    if (hEd && hCount) {
        hCount.textContent = `Characters : ${hEd.innerText.trim().length}`;
    }
    if (dEd && dCount) {
        dCount.textContent = `Characters : ${dEd.innerText.trim().length}`;
    }
}

document.querySelectorAll(".rte-toolbar").forEach(toolbar => {
    const targetEditorId = toolbar.dataset.editor;
    const editor = document.getElementById(targetEditorId);
    if (!editor) return;

    toolbar.querySelectorAll(".rte-btn").forEach(btn => {
        btn.addEventListener("click", () => {
            const cmd = btn.dataset.cmd;
            editor.focus();
            if (cmd === "createLink") {
                const url = prompt("Enter the URL:", "https://");
                if (url) document.execCommand(cmd, false, url);
            } else if (cmd === "insertImage") {
                const img = prompt("Enter image URL:", "https://");
                if (img) document.execCommand("insertImage", false, img);
            } else if (cmd === "insertVideo") {
                const vid = prompt("Enter video embed URL:");
                if (vid) document.execCommand("insertHTML", false, `<iframe src="${vid}" width="300" height="180"></iframe>`);
            } else if (cmd === "sourceCode") {
                const current = editor.innerHTML;
                const updated = prompt("Edit HTML Source Code:", current);
                if (updated !== null) editor.innerHTML = updated;
            } else if (cmd === "insertEmoji") {
                document.execCommand("insertText", false, "🎉");
            } else if (cmd) {
                document.execCommand(cmd, false, null);
            }
            updateRteCounters();
        });
    });

    toolbar.querySelectorAll(".rte-select").forEach(sel => {
        sel.addEventListener("change", () => {
            const cmd = sel.dataset.cmd;
            const val = sel.value;
            editor.focus();
            if (cmd && val) document.execCommand(cmd, false, val);
            updateRteCounters();
        });
    });
});

document.getElementById("upgradeHeaderEditor").addEventListener("input", updateRteCounters);
document.getElementById("upgradeDescEditor").addEventListener("input", updateRteCounters);

// -------------------------------------------------------------------------
// Tab Navigation Click Listeners
// -------------------------------------------------------------------------
document.querySelectorAll(".tab-btn").forEach(btn => {
    btn.addEventListener("click", () => {
        switchTab(btn.dataset.tab);
    });
});

// Select All / Deselect All Upgrades
document.getElementById("btnSelectAllUpgrades").addEventListener("click", () => {
    upgradeCardsContainer.querySelectorAll(".upgrade-plan-checkbox:not(:disabled)").forEach(c => c.checked = true);
    enforceClaimCardDisabled();
});
document.getElementById("btnDeselectAllUpgrades").addEventListener("click", () => {
    upgradeCardsContainer.querySelectorAll(".upgrade-plan-checkbox:not(:disabled)").forEach(c => c.checked = false);
    enforceClaimCardDisabled();
});

// Select All / Deselect All Hidden Member Profile Plans
const btnSelectAllHidden = document.getElementById("btnSelectAllHiddenPlans");
if (btnSelectAllHidden) {
    btnSelectAllHidden.addEventListener("click", () => {
        document.querySelectorAll(".hidden-plan-checkbox").forEach(c => c.checked = true);
    });
}
const btnDeselectAllHidden = document.getElementById("btnDeselectAllHiddenPlans");
if (btnDeselectAllHidden) {
    btnDeselectAllHidden.addEventListener("click", () => {
        document.querySelectorAll(".hidden-plan-checkbox").forEach(c => c.checked = false);
    });
}

// -------------------------------------------------------------------------
// Search Visibility Tab Helpers & Live Preview
// -------------------------------------------------------------------------
function updateSearchUrlSlugDisplay(slug, planId = activePlanId) {
    const cleanSlug = (slug || "").trim().replace(/^\/+/, "");
    const previewLink = document.getElementById("searchResultsSlugLink");
    const previewText = document.getElementById("searchResultsSlugPreview");
    if (previewText) {
        previewText.textContent = cleanSlug ? `/${cleanSlug}` : `/search_results?subscription_id=${planId || ""}`;
    }
    if (previewLink) {
        previewLink.href = cleanSlug
            ? `${MP_SITE_ORIGIN}/${encodeURIComponent(cleanSlug)}`
            : `${MP_SITE_ORIGIN}/search_results?subscription_id=${encodeURIComponent(planId || "")}`;
    }
}

const slugInput = document.getElementById("search_url_slug");
if (slugInput) {
    slugInput.addEventListener("input", () => {
        updateSearchUrlSlugDisplay(slugInput.value, activePlanId);
    });
}

const signupUrlSuffixInput = document.getElementById("signup_url_suffix");
if (signupUrlSuffixInput) {
    signupUrlSuffixInput.addEventListener("input", () => {
        const urlViewEl = document.getElementById("urlViewLink");
        if (urlViewEl) {
            urlViewEl.href = getCheckoutUrl({ id: activePlanId || "", signup_url_suffix: signupUrlSuffixInput.value });
        }
    });
}

function renderHiddenPlans(activePlan) {
    const container = document.getElementById("hiddenPlansGrid");
    if (!container) return;

    const checkedIds = Array.isArray(activePlan && activePlan.hidden_search_plans)
        ? activePlan.hidden_search_plans.map(n => parseInt(n, 10)).filter(n => !isNaN(n))
        : [];

    if (!plans.length) {
        container.innerHTML = `<div class="col-12" style="font-size: 12px; color: #71859A;">No membership plans available in database yet.</div>`;
        return;
    }

    container.innerHTML = plans.map(p => {
        const pId = parseInt(p.id, 10);
        const isChecked = checkedIds.includes(pId);
        return `
        <div class="col-md-4 col-sm-6 col-12">
            <div class="hidden-plan-card">
                <label>
                    <input type="checkbox" class="hidden-plan-checkbox" data-plan-id="${p.id}" ${isChecked ? 'checked' : ''}>
                    <span>${escapeHtml(p.name)} - #${p.id}</span>
                </label>
            </div>
        </div>`;
    }).join("");
}

function updateHighlightPreview() {
    const card = document.getElementById("sampleListingPreviewCard");
    const ribbon = document.getElementById("previewRibbon");
    const cardBadge = document.getElementById("previewCardBadge");
    const aboveNameBadge = document.getElementById("previewAboveNameBadge");
    const viewBtn = document.getElementById("previewViewBtn");
    const borderSwatch = document.getElementById("borderColorSwatch");
    const textSwatch = document.getElementById("textColorSwatch");

    if (!card || !ribbon) return;

    const borderColor = document.getElementById("highlight_border_color").value || "#7bc5a2";
    const textColor = document.getElementById("highlight_text_color").value || "#ffffff";
    const borderWidth = parseInt(document.getElementById("highlight_border_width").value, 10) || 0;
    const borderRadius = parseInt(document.getElementById("highlight_border_radius").value, 10) || 0;
    const textMsg = document.getElementById("highlight_text_message").value || "Featured";
    const fontSize = parseInt(document.getElementById("highlight_font_size").value, 10) || 16;
    const position = document.getElementById("highlight_text_position").value || "Across Photo";

    // Update Swatches
    if (borderSwatch) borderSwatch.style.backgroundColor = borderColor;
    if (textSwatch) textSwatch.style.backgroundColor = textColor;

    // Card styling
    card.style.borderColor = borderColor;
    card.style.borderWidth = borderWidth + "px";
    card.style.borderStyle = borderWidth > 0 ? "solid" : "none";
    card.style.borderRadius = borderRadius + "px";

    // View Listing Button color
    if (viewBtn) {
        viewBtn.style.backgroundColor = borderColor;
    }

    // Reset badges
    ribbon.style.display = "none";
    if (cardBadge) {
        cardBadge.style.display = "none";
        cardBadge.className = "preview-card-badge";
    }
    if (aboveNameBadge) {
        aboveNameBadge.style.display = "none";
    }

    // Scale font size proportionally for preview ribbon
    const previewFontSize = Math.max(9, Math.round(fontSize * 0.75));

    if (position === "Across Photo") {
        ribbon.style.display = "block";
        ribbon.textContent = textMsg;
        ribbon.style.backgroundColor = borderColor;
        ribbon.style.color = textColor;
        ribbon.style.fontSize = previewFontSize + "px";
    } else if (position === "Above Name") {
        if (aboveNameBadge) {
            aboveNameBadge.style.display = "inline-block";
            aboveNameBadge.textContent = textMsg;
            aboveNameBadge.style.backgroundColor = borderColor;
            aboveNameBadge.style.color = textColor;
            aboveNameBadge.style.fontSize = Math.max(9, previewFontSize - 1) + "px";
        }
    } else {
        if (cardBadge) {
            cardBadge.style.display = "block";
            cardBadge.textContent = textMsg;
            cardBadge.style.backgroundColor = borderColor;
            cardBadge.style.color = textColor;
            cardBadge.style.fontSize = previewFontSize + "px";

            if (position === "Top Right") cardBadge.classList.add("badge-top-right");
            else if (position === "Top Left") cardBadge.classList.add("badge-top-left");
            else if (position === "Bottom Right") cardBadge.classList.add("badge-bottom-right");
            else if (position === "Bottom Left") cardBadge.classList.add("badge-bottom-left");
        }
    }
}

// Highlight form controls change listeners
const borderColorInput = document.getElementById("highlight_border_color");
if (borderColorInput) {
    borderColorInput.addEventListener("input", updateHighlightPreview);
    borderColorInput.addEventListener("change", updateHighlightPreview);
}
const textColorInput = document.getElementById("highlight_text_color");
if (textColorInput) {
    textColorInput.addEventListener("input", updateHighlightPreview);
    textColorInput.addEventListener("change", updateHighlightPreview);
}
["highlight_border_width", "highlight_border_radius", "highlight_font_size", "highlight_text_position"].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.addEventListener("change", updateHighlightPreview);
});
const textMsgInput = document.getElementById("highlight_text_message");
if (textMsgInput) {
    textMsgInput.addEventListener("input", updateHighlightPreview);
}
document.querySelectorAll('input[name="highlight_enabled"]').forEach(r => {
    r.addEventListener("change", updateHighlightPreview);
});

// -------------------------------------------------------------------------
// Post Publishing Tab Helpers & Event Listeners
// -------------------------------------------------------------------------
function syncActivatePostAllCheckbox() {
    const postBoxes = Array.from(document.querySelectorAll(".post-can-post-checkbox, .post-activate-checkbox"));
    if (postBoxes.length === 0) return;
    const allChecked = postBoxes.every(cb => cb.checked);
    const masterCb = document.getElementById("checkActivatePostAll");
    if (!masterCb) return;
    masterCb.checked = allChecked;
}

function updateCanViewAllBadges() {
    const masterCanView = document.getElementById("checkCanViewAll");
    const isViewAll = masterCanView ? masterCanView.checked : true;
    document.querySelectorAll(".post-can-view-wrapper").forEach(wrapper => {
        wrapper.style.display = isViewAll ? "flex" : "none";
    });
}

function renderDynamicPostTypes(postTypes) {
    const container = document.getElementById("dynamicPostTypesContainer");
    if (!container) return;
    const curr = escapeHtml((MP_OPTIONS && MP_OPTIONS.currency_symbol) || "$");
    const rows = Array.isArray(postTypes) ? postTypes : [];
    if (!rows.length) {
        container.innerHTML = `<div style="padding: 16px; color: #71859A; font-size: 12px;">No post types found in database <code>data_categories</code>. Click <strong>Sync from BD</strong> to refresh.</div>`;
        return;
    }

    container.innerHTML = rows.map(pt => {
        const did = parseInt(pt.data_id, 10);
        const isAdminOnly = (did === 73 || did === 14);
        const pName = escapeHtml(pt.data_name || `Post Type #${did}`);
        const pIcon = escapeHtml(pt.icon || "fa-file-alt");
        const hasPhotos = !!pt.supports_photos;

        return `
        <div class="post-pub-row" data-data-id="${did}">
            <div class="post-cat-col">
                ${isAdminOnly ? '<div class="post-admin-alert-banner">ALERT: Only assign to website admin.</div>' : ''}
                <div class="post-cat-pill">
                    <span class="post-cat-icon"><i class="fa ${pIcon}"></i></span>
                    <span class="post-cat-name">${pName}</span>
                </div>
            </div>
            <div class="post-perm-col">
                <label class="d-flex align-items-center gap-2 mb-1" style="cursor: pointer;">
                    <input type="checkbox" id="post_pt_${did}_can_post" name="post_pt_${did}_can_post" class="post-can-post-checkbox">
                    <span style="font-size: 12px; font-weight: 600; color: #263747;">Can Post</span>
                </label>
                ${(did === 15 || did === 71) ? `
                    <label class="d-flex align-items-center gap-2 mb-0 post-can-view-wrapper" style="cursor: pointer;">
                        <input type="checkbox" id="post_pt_${did}_can_view" name="data_settings_read[]" value="${did}" class="post-can-view-checkbox">
                        <span style="font-size: 12px; font-weight: 600; color: #263747;">Can View</span>
                    </label>
                ` : `
                    <span class="post-public-badge">Public for All to View</span>
                `}
            </div>
            <div class="post-settings-col">
                <select id="post_pt_${did}_setting_1" name="post_pt_${did}_setting_1" class="form-control-select post-type-select mb-1">
                    <option value="Free and Paid Posts">Free and Paid Posts</option>
                    <option value="Only Free Posts">Only Free Posts</option>
                    <option value="Only Paid Posts">Only Paid Posts</option>
                </select>
                <select id="post_pt_${did}_setting_2" name="post_pt_${did}_setting_2" class="form-control-select post-type-select">
                    <option value="Use Rule from Post Setting (default)">Use Rule from Post Setting (default)</option>
                    <option value="Require Admin Approval">Require Admin Approval</option>
                    <option value="Publish Immediately">Publish Immediately</option>
                </select>
            </div>
            <div class="post-free-col">
                <label for="post_pt_${did}_max_free" class="post-field-label">Max. Free Posts</label>
                <input type="number" id="post_pt_${did}_max_free" name="post_pt_${did}_max_free" class="form-control-input post-limit-input" value="0" min="0">
                <span class="post-helper-text">Set to 0 for unlimited free posts</span>
            </div>
            <div class="post-price-col">
                <label for="post_pt_${did}_price_extra" class="post-field-label">Price/Extra Post</label>
                <div class="input-group input-group-sm post-price-group">
                    <span class="input-group-text post-currency-addon">${curr}</span>
                    <input type="text" id="post_pt_${did}_price_extra" name="post_pt_${did}_price_extra" class="form-control form-control-input post-price-input" value="1.00">
                </div>
                <span class="post-helper-text">Minimum value must be ${curr}1</span>
            </div>
            ${hasPhotos ? `
            <div class="post-photo-col">
                <label for="post_pt_${did}_max_photos" class="post-field-label">Max. Photos/Album</label>
                <input type="number" id="post_pt_${did}_max_photos" name="post_pt_${did}_max_photos" class="form-control-input post-limit-input" value="0" min="0">
                <span class="post-helper-text">Set to 0 for unlimited photos</span>
            </div>` : '<div class="post-photo-col-empty"></div>'}
        </div>`;
    }).join("");
}

function populatePostPublishingTab(plan) {
    const postPub = (plan && plan.post_publishing) ? plan.post_publishing : {};

    // Header checkboxes
    const canViewAll = (postPub.can_view_all !== undefined) ? !!postPub.can_view_all : true;
    setCheckboxValue("checkCanViewAll", canViewAll);

    // 1. Bookmark Favorites
    const bf = postPub.bookmark_favorites || {};
    setCheckboxValue("post_bookmark_favorites_active", !!bf.active);

    // 2. Member Specialties
    const ms = postPub.member_specialties || {};
    setCheckboxValue("post_member_specialties_active", !!ms.active);

    // 3. Sub Accounts
    const sa = postPub.sub_accounts || {};
    setCheckboxValue("post_sub_accounts_active", !!sa.active);
    setCheckboxValue("post_sub_accounts_hide_parent", !!sa.hide_parent);
    setCheckboxValue("post_sub_accounts_show_tab", sa.show_tab !== undefined ? !!sa.show_tab : true);
    setInputValue("post_sub_accounts_limit", sa.limit !== undefined ? sa.limit : 0);

    // Dynamic Post Types from data_categories
    const itemsMap = postPub.items || {};
    const postTypes = (MP_OPTIONS && Array.isArray(MP_OPTIONS.post_types) && MP_OPTIONS.post_types.length)
        ? MP_OPTIONS.post_types
        : Array.from(document.querySelectorAll("#dynamicPostTypesContainer .post-pub-row[data-data-id]")).map(r => ({
            data_id: parseInt(r.getAttribute("data-data-id"), 10),
            supports_photos: !!r.querySelector(`#post_pt_${r.getAttribute("data-data-id")}_max_photos`)
        }));

    postTypes.forEach(pt => {
        const did = String(pt.data_id);
        const data = itemsMap[did] || {};
        setCheckboxValue(`post_pt_${did}_can_post`, !!data.can_post);
        setSelectValue(`post_pt_${did}_setting_1`, data.setting_1 || "Free and Paid Posts");
        setSelectValue(`post_pt_${did}_setting_2`, data.setting_2 || "Use Rule from Post Setting (default)");
        setInputValue(`post_pt_${did}_max_free`, data.max_free !== undefined ? data.max_free : 0);
        setInputValue(`post_pt_${did}_price_extra`, data.price_extra !== undefined ? data.price_extra : "1.00");
        if (pt.supports_photos || document.getElementById(`post_pt_${did}_max_photos`)) {
            setInputValue(`post_pt_${did}_max_photos`, data.max_photos !== undefined ? data.max_photos : 0);
        }
    });

    // Populate Can View checkboxes for Community Articles (15) and Discussions (71)
    const dataReadRaw = String((postPub && postPub.data_settings_read !== undefined)
        ? postPub.data_settings_read
        : ((plan && plan.data_settings_read !== undefined) ? plan.data_settings_read : "")).trim();
    const readIds = dataReadRaw.split(",").map(s => s.trim()).filter(Boolean);

    setCheckboxValue("post_pt_15_can_view", readIds.includes("15") || !!(itemsMap["15"] && itemsMap["15"].can_view));
    setCheckboxValue("post_pt_71_can_view", readIds.includes("71") || !!(itemsMap["71"] && itemsMap["71"].can_view));

    syncActivatePostAllCheckbox();
    updateCanViewAllBadges();
}

// -------------------------------------------------------------------------
// Actions Dropdown, Explicit BD -> Local Sync, and Two-Way Delete
// -------------------------------------------------------------------------
function closeAllActionMenus() {
    document.querySelectorAll(".actions-dropdown-menu.open").forEach(m => m.classList.remove("open"));
}

function syncFromBd() {
    const syncButtons = [syncBdBtn, headerSyncBdBtn].filter(Boolean);
    if (!syncButtons.length) return;
    const origStates = syncButtons.map(btn => ({ btn, html: btn.innerHTML }));
    syncButtons.forEach(btn => {
        btn.disabled = true;
        btn.classList.add("is-syncing");
        btn.innerHTML = `<i class="fa fa-spinner fa-spin"></i> Syncing from BD...`;
    });

    const restoreButtons = () => {
        origStates.forEach(({ btn, html }) => {
            btn.disabled = false;
            btn.classList.remove("is-syncing");
            btn.innerHTML = html;
        });
    };

    const targetPlanId = activePlanId || parseInt(headerSyncBdBtn?.dataset?.planId || document.getElementById("plan_id")?.value || "0", 10) || 0;
    const syncPayload = { csrf_token: MP_CSRF_TOKEN };
    if (targetPlanId > 0) {
        syncPayload.plan_id = targetPlanId;
        syncPayload.subscription_id = targetPlanId;
    }

    const syncUrl = targetPlanId > 0
        ? `api-membership-plans.php?action=sync_from_bd&subscription_id=${encodeURIComponent(targetPlanId)}`
        : "api-membership-plans.php?action=sync_from_bd";

    fetch(syncUrl, {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-Token": MP_CSRF_TOKEN
        },
        body: JSON.stringify(syncPayload)
    })
    .then(res => res.text().then(raw => {
        let parsed = null;
        try {
            parsed = JSON.parse(raw);
        } catch (e) {}
        return { ok: res.ok, status: res.status, data: parsed, raw };
    }))
    .then(({ ok, status, data, raw }) => {
        restoreButtons();

        if (!ok || !data || !data.success) {
            const errMsg = (data && data.error)
                ? data.error
                : `BD Sync failed (HTTP ${status}).${raw ? " " + raw.slice(0, 140) : ""}`;
            showToast(errMsg, true);
            showSyncBanner(errMsg, "error");
            return;
        }

        if (Array.isArray(data.plans)) {
            plans = data.plans;
        }
        if (data.options) {
            MP_OPTIONS = data.options;
            renderDynamicDropdowns(MP_OPTIONS);
            renderDynamicPostTypes(MP_OPTIONS.post_types || []);
        }
        applyPlanListFilter();

        const summary = data.summary || {};
        const msg = data.message || `Synced ${summary.bd_total ?? plans.length} plans from BD (${summary.inserted ?? 0} added, ${summary.updated ?? 0} updated, ${summary.archived ?? 0} archived).`;
        showToast(msg);
        showSyncBanner(msg, "success");

        if (targetPlanId) {
            activePlanId = targetPlanId;
            const refreshed = plans.find(p => parseInt(p.id, 10) === parseInt(targetPlanId, 10));
            if (refreshed) {
                populateEditView(refreshed, { preserveTab: true });
            } else {
                closeModal();
                showToast(`Plan #${targetPlanId} is no longer active on Brilliant Directories and was removed from localhost.`, true);
            }
        }
    })
    .catch(err => {
        restoreButtons();
        const msg = `Network error while syncing from BD: ${err && err.message ? err.message : "Request failed"}`;
        showToast(msg, true);
        showSyncBanner(msg, "error");
    });
}

function deletePlan(planId, planName) {
    const id = parseInt(planId, 10);
    if (!id || id <= 0) return;
    const label = planName ? `"${planName}" (#${id})` : `#${id}`;
    if (!window.confirm(`Delete Membership Plan ${label}?\n\nThis removes the plan from Localhost DB and Brilliant Directories if no members are assigned.`)) {
        return;
    }

    fetch("api-membership-plans.php?action=delete_plan", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-Token": MP_CSRF_TOKEN
        },
        body: JSON.stringify({ id: id, subscription_id: id, csrf_token: MP_CSRF_TOKEN })
    })
    .then(res => res.text().then(raw => {
        let parsed = null;
        try {
            parsed = JSON.parse(raw);
        } catch (e) {}
        return { ok: res.ok, status: res.status, data: parsed, raw };
    }))
    .then(({ ok, status, data, raw }) => {
        if (!ok || !data || !data.success) {
            const errMsg = (data && data.error)
                ? data.error
                : `Failed to delete Membership Plan ${label} (HTTP ${status}).${raw ? " " + raw.slice(0, 140) : ""}`;
            showToast(errMsg, true);
            showSyncBanner(errMsg, "error");
            return;
        }

        if (Array.isArray(data.plans)) {
            plans = data.plans;
        } else {
            plans = plans.filter(p => parseInt(p.id, 10) !== id);
        }
        applyPlanListFilter();

        if (activePlanId && parseInt(activePlanId, 10) === id) {
            closeModal();
        }
        const msg = data.message || `Membership Plan ${label} deleted from Localhost and BD.`;
        showToast(msg);
        showSyncBanner(msg, "success");
    })
    .catch(err => {
        const msg = `Network error while deleting plan ${label}: ${err && err.message ? err.message : "Request failed"}`;
        showToast(msg, true);
        showSyncBanner(msg, "error");
    });
}

// Header Master Checkbox: Activate/Post All
function checkActivatePostAll() {
    const masterActivateCb = document.getElementById("checkActivatePostAll");
    if (!masterActivateCb) return;
    const targetState = masterActivateCb.checked;
    document.querySelectorAll(".post-can-post-checkbox, .post-activate-checkbox").forEach(cb => {
        cb.checked = targetState;
    });
}
window.checkActivatePostAll = checkActivatePostAll;

const masterActivateCb = document.getElementById("checkActivatePostAll");
if (masterActivateCb) {
    masterActivateCb.addEventListener("change", checkActivatePostAll);
}

// Header Master Checkbox: Can View All
function checkCanViewAll() {
    const masterCanViewCb = document.getElementById("checkCanViewAll");
    if (!masterCanViewCb) return;
    const targetState = masterCanViewCb.checked;

    const cb15 = document.querySelector('input[name="data_settings_read[]"][value="15"]') || document.getElementById("post_pt_15_can_view");
    if (cb15) {
        cb15.checked = targetState;
    }
    const cb71 = document.querySelector('input[name="data_settings_read[]"][value="71"]') || document.getElementById("post_pt_71_can_view");
    if (cb71) {
        cb71.checked = targetState;
    }

    updateCanViewAllBadges();
}
window.checkCanViewAll = checkCanViewAll;

const masterCanViewCb = document.getElementById("checkCanViewAll");
if (masterCanViewCb) {
    masterCanViewCb.addEventListener("change", checkCanViewAll);
}

// Sync from BD button (Explicit BD -> Localhost Sync only)
if (syncBdBtn) {
    syncBdBtn.addEventListener("click", syncFromBd);
}
if (headerSyncBdBtn) {
    headerSyncBdBtn.addEventListener("click", syncFromBd);
}

// New Membership Plan button
document.getElementById("newPlanBtn").addEventListener("click", () => {
    openNewPlanModal();
});

// Delete button in Edit Header
if (headerDeletePlanBtn) {
    headerDeletePlanBtn.addEventListener("click", () => {
        const targetId = parseInt(headerDeletePlanBtn.dataset.planId || activePlanId || "0", 10);
        if (!targetId) return;
        const p = plans.find(item => parseInt(item.id, 10) === targetId);
        deletePlan(targetId, p ? p.name : "");
    });
}

// Topbar red Close button
if (topCloseBtn) {
    topCloseBtn.addEventListener("click", closeModal);
}

// Click outside modal dialog to close (backdrop click) - only active in modal mode
editView.addEventListener("click", e => {
    if (editView.classList.contains("modal-mode") && e.target === editView) {
        closeModal();
    }
});

// Escape key to close modal / menus
document.addEventListener("keydown", e => {
    if (e.key === "Escape") {
        closeAllActionMenus();
        if (editView.classList.contains("modal-mode") && editView.style.display === "flex") {
            closeModal();
        }
    }
});

// Keyword search inside modal
if (editSearchKeyword) {
    editSearchKeyword.addEventListener("input", e => {
        const q = e.target.value.trim().toLowerCase();
        document.querySelectorAll(".search-matched").forEach(el => el.classList.remove("search-matched"));
        if (!q) return;

        const targets = document.querySelectorAll(".modal-plan-body label, .modal-plan-body .section-heading-bar span, .modal-plan-body .box-label");
        let firstMatch = null;
        targets.forEach(lbl => {
            if (lbl.textContent.toLowerCase().includes(q)) {
                const box = lbl.closest(".form-box, .pricing-field-container, .section-heading-bar, .plan-name-modal-wrapper");
                if (box) {
                    box.classList.add("search-matched");
                    if (!firstMatch) firstMatch = box;
                }
            }
        });
        if (firstMatch) {
            const pane = firstMatch.closest(".tab-pane");
            if (pane && !pane.classList.contains("active")) {
                switchTab(pane.id);
            }
            firstMatch.scrollIntoView({ behavior: "smooth", block: "center" });
        }
    });
}

// Event delegation for Edit, Actions Dropdown, and Delete buttons
document.addEventListener("click", e => {
    const actionsBtn = e.target.closest("[data-actions-id]");
    if (actionsBtn) {
        e.stopPropagation();
        const id = actionsBtn.getAttribute("data-actions-id");
        const menu = document.getElementById(`actions-menu-${id}`);
        const wasOpen = menu && menu.classList.contains("open");
        closeAllActionMenus();
        if (menu && !wasOpen) {
            menu.classList.add("open");
        }
        return;
    }

    const cloneDropBtn = e.target.closest("[data-clone-id]");
    if (cloneDropBtn) {
        closeAllActionMenus();
        const id = parseInt(cloneDropBtn.getAttribute("data-clone-id"), 10);
        const name = cloneDropBtn.getAttribute("data-clone-name") || "";
        if (id) clonePlan(id, name);
        return;
    }

    const copyLinkBtn = e.target.closest("[data-copy-link-id]");
    if (copyLinkBtn) {
        closeAllActionMenus();
        const id = parseInt(copyLinkBtn.getAttribute("data-copy-link-id"), 10);
        if (id) copySignUpLink(id);
        return;
    }

    const moveBtn = e.target.closest("[data-move-id]");
    if (moveBtn) {
        closeAllActionMenus();
        const id = parseInt(moveBtn.getAttribute("data-move-id"), 10);
        if (id) openMoveMembersModal(id);
        return;
    }

    const emailLinkBtn = e.target.closest("[data-email-link-id]");
    if (emailLinkBtn) {
        closeAllActionMenus();
        const id = parseInt(emailLinkBtn.getAttribute("data-email-link-id"), 10);
        if (id) openComposeSignUpEmailModal(id);
        return;
    }

    const editDropBtn = e.target.closest("[data-edit-id]");
    if (editDropBtn) {
        closeAllActionMenus();
        const id = editDropBtn.getAttribute("data-edit-id");
        if (id) openEditPlan(parseInt(id, 10));
        return;
    }

    const delBtn = e.target.closest("[data-delete-id]");
    if (delBtn) {
        closeAllActionMenus();
        const id = delBtn.getAttribute("data-delete-id");
        const name = delBtn.getAttribute("data-delete-name") || "";
        if (id) deletePlan(parseInt(id, 10), name);
        return;
    }

    if (!e.target.closest(".actions-dropdown-wrap")) {
        closeAllActionMenus();
    }

    const editBtn = e.target.closest(".btn-edit");
    if (editBtn) {
        const id = editBtn.getAttribute("data-id");
        if (id) {
            openEditPlan(parseInt(id, 10));
        }
    }
});

// Back to list button
if (backToListBtn) {
    backToListBtn.addEventListener("click", switchToList);
}

// Save Changes button
headerSaveChangesBtn.addEventListener("click", saveCurrentPlan);

// Search filter in list table
if (searchInput) {
    searchInput.addEventListener("input", applyPlanListFilter);
}

// Mobile Sidebar toggle
const topSwitchBtn = document.getElementById("topSwitchBtn");
if (topSwitchBtn) {
    topSwitchBtn.addEventListener("click", () => {
        const side = document.querySelector(".main_sidemenu") || document.getElementById("sidebar");
        if (side) side.classList.toggle("open");
    });
}

// Toast notification helper
let toastHideTimer = null;
function showToast(message, isError = false) {
    if (!toastMsg || !saveToast) return;
    toastMsg.textContent = message;
    saveToast.classList.toggle("is-error", !!isError);
    saveToast.style.backgroundColor = isError ? "#d33a3a" : "#079B82";
    saveToast.classList.add("show");
    if (toastHideTimer) clearTimeout(toastHideTimer);
    toastHideTimer = setTimeout(() => {
        saveToast.classList.remove("show");
    }, isError ? 5000 : 3500);
}

// -------------------------------------------------------------------------
// Utility Get/Set Helpers
// -------------------------------------------------------------------------
function escapeHtml(str) {
    if (str === undefined || str === null) return '';
    return String(str).replace(/[&<>"']/g, m => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[m]);
}

function setInputValue(id, val) {
    const el = document.getElementById(id);
    if (el) el.value = (val === undefined || val === null) ? "" : val;
}
function getInputValue(id) {
    const el = document.getElementById(id);
    return el ? el.value.trim() : "";
}
function setSelectValue(id, val) {
    const el = document.getElementById(id) || document.querySelector(`select[name="${id}"]`);
    if (!el) return;
    const strVal = (val === undefined || val === null) ? "" : String(val);
    const lowerVal = strVal.toLowerCase();

    if (id === "user_dashboard_header_widget" && (strVal.trim() === "" || lowerVal === "none selected")) {
        for (let i = 0; i < el.options.length; i++) {
            if (el.options[i].value === " " || el.options[i].text.toLowerCase() === "none selected") {
                el.selectedIndex = i;
                return;
            }
        }
    }

    for (let i = 0; i < el.options.length; i++) {
        if (el.options[i].value === strVal || el.options[i].text === strVal) {
            el.selectedIndex = i;
            return;
        }
    }
    for (let i = 0; i < el.options.length; i++) {
        if (el.options[i].value.toLowerCase() === lowerVal || el.options[i].text.toLowerCase() === lowerVal) {
            el.selectedIndex = i;
            return;
        }
    }
    if (strVal !== "") {
        for (let i = 0; i < el.options.length; i++) {
            const optVal = el.options[i].value.toLowerCase();
            if (optVal !== "" && (optVal.includes(lowerVal) || lowerVal.includes(optVal))) {
                el.selectedIndex = i;
                return;
            }
        }
        // Preserve unrecognized live BD identifier cleanly instead of silently blanking it
        const dynamicSelectableIds = [
            "signup_form_id", "conversion_tracking_widget", "signup_email_sent", "upgrade_email_sent",
            "signup_sidebar", "profile_sidebar", "preselect_top_category",
            "contact_details_form", "additional_details_form", "about_me_form",
            "member_main_menu", "user_dashboard_header_widget", "dashboard_footer_type"
        ];
        if (dynamicSelectableIds.includes(id)) {
            const opt = document.createElement("option");
            opt.value = strVal;
            opt.textContent = strVal;
            el.appendChild(opt);
            el.value = strVal;
        }
    }
}
function setSidebarPositionValue(id, val) {
    const el = document.getElementById(id);
    if (!el) return;
    const str = (val === undefined || val === null) ? "" : String(val).trim();
    const map = {
        "1": "1", "left slim": "1", "left-slim": "1", "left_slim": "1",
        "2": "2", "right slim": "2", "right-slim": "2", "right_slim": "2",
        "3": "3", "left wide": "3", "left-wide": "3", "left_wide": "3",
        "4": "4", "right wide": "4", "right-wide": "4", "right_wide": "4",
        "5": "5", "do not display": "5", "donotdisplay": "5", "hide": "5", "none": "5",
        "6": "6", "use default setting": "6", "default": "6"
    };
    const target = map[str.toLowerCase()] || str || "2";
    setSelectValue(id, target);
}
function getSelectValue(id) {
    const el = document.getElementById(id) || document.querySelector(`select[name="${id}"]`);
    return el ? el.value : "";
}
function setCheckboxValue(id, checked) {
    const el = document.getElementById(id);
    if (el) el.checked = !!checked;
}
function getCheckboxValue(id) {
    const el = document.getElementById(id);
    return el ? el.checked : false;
}
function setRadioValue(name, val) {
    const radios = document.querySelectorAll(`input[name="${name}"]`);
    radios.forEach(r => {
        r.checked = (r.value.toLowerCase() === String(val).toLowerCase());
    });
}
function getRadioValue(name) {
    const selected = document.querySelector(`input[name="${name}"]:checked`);
    return selected ? selected.value : "";
}

// -------------------------------------------------------------------------
// Free / Paid Account Type Conditional UI (Sign Ups & Upgrades Tab)
// -------------------------------------------------------------------------
function getAccountTypeValue() {
    const el = document.querySelector('select[name="profile_type"], select[name="account_type"], #account_type');
    return el ? el.value : "Paid";
}

function applyAccountTypeConditionalUI(rawVal) {
    const val = String(rawVal === undefined || rawVal === null ? getAccountTypeValue() : rawVal).trim().toLowerCase();
    const isFree = (val === "free");
    const isPaid = (val === "paid");
    const isClaim = (val === "claim");

    // 1. Claim Listing Web Link: Visible ONLY when Account Type is Claim
    const claimCol = document.getElementById("col_claim_link_join_page");
    if (claimCol) {
        claimCol.style.display = isClaim ? "" : "none";
    }

    // 2. Sign Up Form: Displayed for all, but Disabled Editing when Claim
    const signupFormBox = document.getElementById("form_box_signup_form") || (document.getElementById("signup_form_id") ? document.getElementById("signup_form_id").closest(".form-box") : null);
    if (signupFormBox) {
        if (isClaim) {
            signupFormBox.classList.add("claim-disabled-section");
            signupFormBox.style.opacity = "0.5";
            signupFormBox.style.pointerEvents = "none";
        } else {
            signupFormBox.classList.remove("claim-disabled-section");
            signupFormBox.style.opacity = "";
            signupFormBox.style.pointerEvents = "";
        }
    }

    // 3. Paid Pricing sections: Visible ONLY when Paid; Hidden when Free or Claim
    const paidPricingIds = [
        "row_preferred_payment_term",
        "row_pricing_info_alert",
        "row_pricing_grid",
        "row_one_time_setup_fee",
        "row_free_trial_new_enable",
        "row_free_trial_new_options",
        "row_free_trial_change_enable",
        "row_free_trial_change_options"
    ];

    paidPricingIds.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.style.display = isPaid ? "" : "none";
        }
    });

    // Also toggle any element explicitly marked with class .paid-only-pricing
    document.querySelectorAll(".paid-only-pricing").forEach(el => {
        el.style.display = isPaid ? "" : "none";
    });

    // 4. Order Summaries: Visible ONLY when Paid; Hidden when Free or Claim
    // Sign Up Settings: Hide "Show Order Summary on Signup Form"
    const signupSummaryRow = document.getElementById("row_show_order_summary_signup");
    if (signupSummaryRow) {
        signupSummaryRow.style.display = isPaid ? "" : "none";
    }

    // Change Plan - Upgrade/Downgrade Settings: Hide "Show Order Summary on Upgrade Form"
    const upgradeSummaryCol = document.getElementById("col_show_order_summary_upgrade");
    if (upgradeSummaryCol) {
        upgradeSummaryCol.style.display = isPaid ? "" : "none";
    }

    // 5. Sign Up Settings: Disable Editing for:
    //    a) "Disable Public Sign Ups Pages For This Membership Plan?"
    //    b) "Member Signup Page URL"
    const disableSignupsBox = document.getElementById("form_box_disable_public_signups") || (document.getElementById("disable_public_signups_yes") ? document.getElementById("disable_public_signups_yes").closest(".form-box") : null);
    if (disableSignupsBox) {
        if (isClaim) {
            disableSignupsBox.classList.add("claim-disabled-section");
            disableSignupsBox.style.opacity = "0.5";
            disableSignupsBox.style.pointerEvents = "none";
            const yesRadio = document.getElementById("disable_public_signups_yes");
            if (yesRadio) {
                yesRadio.checked = true;
            }
        } else {
            disableSignupsBox.classList.remove("claim-disabled-section");
            disableSignupsBox.style.opacity = "";
            disableSignupsBox.style.pointerEvents = "";
        }
    }

    const signupUrlBox = document.getElementById("form_box_signup_url") || (document.getElementById("signup_url_suffix") ? document.getElementById("signup_url_suffix").closest(".form-box") : null);
    if (signupUrlBox) {
        if (isClaim) {
            signupUrlBox.classList.add("claim-disabled-section");
            signupUrlBox.style.opacity = "0.5";
            signupUrlBox.style.pointerEvents = "none";
        } else {
            signupUrlBox.classList.remove("claim-disabled-section");
            signupUrlBox.style.opacity = "";
            signupUrlBox.style.pointerEvents = "";
        }
    }

    enforceClaimCardDisabled();
}

function handleAccountTypeChange(e) {
    const target = e.target;
    if (!target) return;
    const val = target.value;

    // Synchronize all dropdowns with name="profile_type" or id="account_type"
    const selector = 'select[name="profile_type"], select[name="account_type"], #account_type';
    document.querySelectorAll(selector).forEach(other => {
        if (other !== target && other.value !== val) {
            setSelectValue(other.id || other, val);
        }
    });

    applyAccountTypeConditionalUI(val);
}

function handleDelegatedAccountTypeChange(e) {
    if (e.target && (e.target.matches('select[name="profile_type"], select[name="account_type"], #account_type') || e.target.id === 'account_type')) {
        handleAccountTypeChange(e);
    }
}

/* ==========================================================================
   Members-Only Access Dropdown (Live Brilliant Directories Checkbox Multi-Select)
   ========================================================================== */
function syncMembersOnlyAccess(rawVal) {
    const hiddenInput = document.getElementById("membership_restriction_input");
    const triggerText = document.getElementById("membersOnlyAccessTriggerText");
    const checkboxes = document.querySelectorAll('.membership_restriction_checkbox[attr-field-name="membership_restriction"]');
    if (!checkboxes.length) return;

    const str = String(rawVal === undefined || rawVal === null ? '' : rawVal).trim();
    if (str === '' || str === '0') {
        checkboxes.forEach(cb => { cb.checked = false; });
        if (hiddenInput) hiddenInput.value = '0';
        if (triggerText) triggerText.textContent = 'Select Members Only Restrictions';
        return;
    }

    const tokens = str.split(',').map(s => s.trim().toLowerCase());
    checkboxes.forEach(cb => {
        const val = String(cb.value || '').trim().toLowerCase();
        const alwaysOn = String(cb.getAttribute('attr-always-on-value') || '').trim().toLowerCase();
        const perm = String(cb.getAttribute('attr-permission-restriction') || '').trim().toLowerCase();

        let isChecked = false;
        if (tokens.includes(perm) || (val && val !== 'on' && tokens.includes(val)) || (alwaysOn && tokens.includes(alwaysOn))) {
            isChecked = true;
        } else if (perm === 'profile_pages' && (tokens.includes('1') || tokens.includes('profile_pages'))) {
            isChecked = true;
        } else if (perm === 'contact_page' && (tokens.includes('2') || tokens.includes('contact_page'))) {
            isChecked = true;
        } else if (perm === 'review_page' && (tokens.includes('3') || tokens.includes('review_page'))) {
            isChecked = true;
        }
        cb.checked = isChecked;
    });

    updateMembersOnlyAccessUI();
}

function updateMembersOnlyAccessUI() {
    const hiddenInput = document.getElementById("membership_restriction_input");
    const triggerText = document.getElementById("membersOnlyAccessTriggerText");
    const checkboxes = document.querySelectorAll('.membership_restriction_checkbox[attr-field-name="membership_restriction"]');
    if (!checkboxes.length) return;

    const checkedValues = [];
    checkboxes.forEach(cb => {
        if (cb.checked) {
            const perm = cb.getAttribute('attr-permission-restriction') || cb.value;
            if (perm && perm !== 'on') {
                checkedValues.push(perm);
            }
        }
    });

    const count = checkedValues.length;
    if (hiddenInput) {
        hiddenInput.value = count > 0 ? checkedValues.join(',') : '0';
    }

    if (triggerText) {
        triggerText.textContent = 'Select Members Only Restrictions';
    }
}

function getMembersOnlyAccessValue() {
    const checked = Array.from(document.querySelectorAll('.membership_restriction_checkbox[attr-field-name="membership_restriction"]:checked'))
        .map(cb => cb.getAttribute('attr-permission-restriction') || cb.value)
        .filter(v => v && v !== 'on');
    const val = checked.length > 0 ? checked.join(',') : '0';
    const hiddenInput = document.getElementById("membership_restriction_input");
    if (hiddenInput) {
        hiddenInput.value = val;
    }
    return val;
}

function initMembersOnlyAccessDropdown() {
    const container = document.getElementById("membersOnlyAccessContainer");
    const dropdown = document.getElementById("membersOnlyAccessDropdown");
    if (!container || !dropdown) return;

    if (!container._hasInitListener) {
        container._hasInitListener = true;
        container.addEventListener("click", function(e) {
            if (e.target.closest("#membersOnlyAccessDropdown")) {
                return;
            }
            e.stopPropagation();
            const isOpen = container.classList.contains("open");
            if (isOpen) {
                container.classList.remove("open");
                dropdown.style.display = "none";
            } else {
                container.classList.add("open");
                dropdown.style.display = "block";
            }
        });
    }

    const checkboxes = document.querySelectorAll('.membership_restriction_checkbox[attr-field-name="membership_restriction"]');
    checkboxes.forEach(cb => {
        if (!cb._hasChangeListener) {
            cb._hasChangeListener = true;
            cb.addEventListener("change", function() {
                updateMembersOnlyAccessUI();
            });
        }
    });

    if (!document._hasMembersOnlyDocListener) {
        document._hasMembersOnlyDocListener = true;
        document.addEventListener("click", function(e) {
            const currentContainer = document.getElementById("membersOnlyAccessContainer");
            const currentDropdown = document.getElementById("membersOnlyAccessDropdown");
            if (currentContainer && !currentContainer.contains(e.target)) {
                currentContainer.classList.remove("open");
                if (currentDropdown) currentDropdown.style.display = "none";
            }
        });
    }
}

function initAccountTypeConditionalUI() {
    const selector = 'select[name="profile_type"], select[name="account_type"], #account_type';
    document.querySelectorAll(selector).forEach(dropdown => {
        dropdown.removeEventListener("change", handleAccountTypeChange);
        dropdown.addEventListener("change", handleAccountTypeChange);
        dropdown.removeEventListener("input", handleAccountTypeChange);
        dropdown.addEventListener("input", handleAccountTypeChange);
    });

    // Delegated listener to catch any dynamically added dropdowns
    document.removeEventListener("change", handleDelegatedAccountTypeChange);
    document.addEventListener("change", handleDelegatedAccountTypeChange);

    // Initial check
    applyAccountTypeConditionalUI(getAccountTypeValue());
}

// -------------------------------------------------------------------------
// Promo Code Input Position Conditional Visibility (Sign Up & Upgrade)
// -------------------------------------------------------------------------
function updatePromoCodeVisibilitySignup() {
    const val = getRadioValue("show_order_summary_signup");
    const box = document.getElementById("box_show_promo_code_signup") || document.getElementById("show_promo_code_signup")?.closest(".nested-control-box");
    if (box) {
        box.style.display = (String(val).toLowerCase() === "yes") ? "" : "none";
    }
}

function updatePromoCodeVisibilityUpgrade() {
    const val = getRadioValue("show_order_summary_upgrade");
    const box = document.getElementById("box_show_promo_code_upgrade") || document.getElementById("show_promo_code_upgrade")?.closest(".nested-control-box");
    if (box) {
        box.style.display = (String(val).toLowerCase() === "yes") ? "" : "none";
    }
}

function initPromoCodeConditionalUI() {
    document.querySelectorAll('input[name="show_order_summary_signup"]').forEach(radio => {
        radio.removeEventListener("change", updatePromoCodeVisibilitySignup);
        radio.addEventListener("change", updatePromoCodeVisibilitySignup);
    });
    document.querySelectorAll('input[name="show_order_summary_upgrade"]').forEach(radio => {
        radio.removeEventListener("change", updatePromoCodeVisibilityUpgrade);
        radio.addEventListener("change", updatePromoCodeVisibilityUpgrade);
    });
    document.addEventListener("change", e => {
        if (e.target && e.target.name === "show_order_summary_signup") {
            updatePromoCodeVisibilitySignup();
        } else if (e.target && e.target.name === "show_order_summary_upgrade") {
            updatePromoCodeVisibilityUpgrade();
        }
    });
    updatePromoCodeVisibilitySignup();
    updatePromoCodeVisibilityUpgrade();
}

// -------------------------------------------------------------------------
// Initial Load Handling (Localhost DB only; BD -> Local happens ONLY via Sync)
// -------------------------------------------------------------------------
renderTable(plans);
initOverviewDropdowns();
initAccountTypeConditionalUI();
initMembersOnlyAccessDropdown();
initPromoCodeConditionalUI();

document.addEventListener("DOMContentLoaded", () => {
    initAccountTypeConditionalUI();
    initMembersOnlyAccessDropdown();
    initPromoCodeConditionalUI();
    enforceClaimCardDisabled();
});
window.addEventListener("load", () => {
    applyAccountTypeConditionalUI(getAccountTypeValue());
    initMembersOnlyAccessDropdown();
    initPromoCodeConditionalUI();
    enforceClaimCardDisabled();
});

// If URL has ?action=edit&id=X or PHP loaded initial ID
const urlParams = new URLSearchParams(window.location.search);
const reqAction = urlParams.get("action") || "<?php echo $initialAction; ?>";
let reqId = urlParams.get("id") || "<?php echo $initialId; ?>";
const reqTab = urlParams.get("tab") || "";

if (reqAction === "edit") {
    if ((!reqId || reqId === "0") && plans.length > 0) {
        reqId = String(plans[0].id);
    }
    if (reqId && reqId !== "0") {
        openEditPlan(parseInt(reqId, 10));
        if (reqTab === "profile" || reqTab === "tabProfile") {
            switchTab("tabProfile");
        } else if (reqTab === "dashboard" || reqTab === "tabDashboard") {
            switchTab("tabDashboard");
        } else if (reqTab === "search" || reqTab === "tabSearch") {
            switchTab("tabSearch");
        } else if (reqTab === "post" || reqTab === "tabPost") {
            switchTab("tabPost");
        }
    }
} else if (reqAction === "new" || reqAction === "add") {
    openNewPlanModal();
} else {
    switchToList();
}

// Browser Back/Forward navigation support
window.addEventListener("popstate", e => {
    if (e.state && e.state.action === "edit" && e.state.id) {
        openEditPlan(e.state.id);
    } else if (e.state && (e.state.action === "new" || e.state.action === "add")) {
        openNewPlanModal();
    } else {
        switchToList();
    }
});
</script>
<!-- Move Members Modal -->
<div class="mp-action-modal-backdrop" id="mpMoveMembersModal">
    <div class="mp-compose-dialog" style="max-width:480px;">
        <div class="mp-compose-header" style="background:#1f3347;">
            <span class="mp-compose-title"><i class="fa fa-arrows-alt"></i> Move Members</span>
            <button type="button" id="mpMoveCloseX" style="background:none;border:none;color:#cbd5e1;font-size:20px;cursor:pointer;">&times;</button>
        </div>
        <div class="mp-compose-body">
            <p id="mpMoveSummary" style="margin-top:0;color:#374151;"></p>
            <div class="mp-ce-field">
                <label for="mpMoveTargetSelect">Destination Membership Plan</label>
                <select class="mp-ce-select" id="mpMoveTargetSelect"></select>
            </div>
            <div class="mp-ce-status" id="mpMoveStatus"></div>
            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:16px;">
                <button type="button" class="mp-btn-test-email" id="mpMoveCancelBtn">Cancel</button>
                <button type="button" class="mp-btn-send-email" id="mpMoveConfirmBtn">Move Members</button>
            </div>
        </div>
    </div>
</div>

<!-- Compose Email Modal (Email Sign Up Link) -->
<div class="mp-action-modal-backdrop" id="mpComposeEmailModal">
    <button type="button" class="mp-compose-close-float" id="mpComposeCloseFloat"><i class="fa fa-times"></i> Close</button>
    <div class="mp-compose-dialog" role="dialog" aria-modal="true" aria-labelledby="mpComposeTitle">
        <div class="mp-compose-header">
            <span class="mp-compose-title" id="mpComposeTitle"><i class="fa fa-envelope"></i> Compose Email</span>
            <div class="mp-compose-hdr-actions">
                <button type="button" class="mp-btn-test-email" id="mpCeSendTestBtn">Send Test Email</button>
                <button type="button" class="mp-btn-send-email" id="mpCeSendBtn">Send <i class="fa fa-arrow-circle-right"></i></button>
            </div>
        </div>
        <div class="mp-compose-body">
            <div class="mp-ce-grid">
                <div class="mp-ce-field">
                    <label for="mpCeFromName">From Name</label>
                    <input type="text" class="mp-ce-input" id="mpCeFromName" value="">
                    <span class="mp-ce-hint">Example: My Website Name</span>
                </div>
                <div class="mp-ce-field">
                    <label for="mpCeTemplate">Template</label>
                    <select class="mp-ce-select" id="mpCeTemplate"><option value="">Loading templates...</option></select>
                    <span class="mp-ce-hint">Optional: select a pre-made email template</span>
                </div>
                <div class="mp-ce-field">
                    <label for="mpCeFromLocal">From Email</label>
                    <div class="mp-ce-email-group">
                        <input type="text" class="mp-ce-input" id="mpCeFromLocal" value="">
                        <span class="mp-ce-email-at">@</span>
                        <span class="mp-ce-email-dom" id="mpCeFromDomain"></span>
                    </div>
                    <span class="mp-ce-hint" id="mpCeFromHint">Example: info@stitchshe.directoryup.com</span>
                    <label style="font-weight:500;display:flex;align-items:center;gap:5px;margin-top:3px;cursor:pointer;">
                        <input type="checkbox" id="mpCeUseReplyTo"> Use Different Reply-To Address
                    </label>
                    <input type="email" class="mp-ce-input" id="mpCeReplyTo" placeholder="reply-to@example.com" style="display:none;margin-top:4px;">
                </div>
                <div class="mp-ce-field">
                    <label for="mpCeSignature">Include Default Website Signature?</label>
                    <select class="mp-ce-select" id="mpCeSignature">
                        <option value="0">None</option>
                        <option value="1">Default Website Signature</option>
                    </select>
                </div>
            </div>

            <div class="mp-ce-field" style="margin-bottom:10px;">
                <label for="mpCeRecipients">Primary Recipients</label>
                <div class="mp-ce-recip-row">
                    <select class="mp-ce-select" id="mpCeSendMode">
                        <option value="all_one">All One Email</option>
                        <option value="individual">Individual</option>
                    </select>
                    <input type="text" class="mp-ce-input" id="mpCeRecipients" placeholder="comma separated list of recipients, hit ENTER, TAB or Comma to add every email address">
                    <button type="button" class="mp-ce-cc-toggle" id="mpCeToggleCc">+ CC/BCC</button>
                </div>
                <span class="mp-ce-hint">Maximum of 5 primary recipients</span>
            </div>

            <div class="mp-ce-grid" id="mpCeCcRow" style="display:none;">
                <div class="mp-ce-field">
                    <label for="mpCeCc">CC</label>
                    <input type="text" class="mp-ce-input" id="mpCeCc" placeholder="cc@example.com">
                </div>
                <div class="mp-ce-field">
                    <label for="mpCeBcc">BCC</label>
                    <input type="text" class="mp-ce-input" id="mpCeBcc" placeholder="bcc@example.com">
                </div>
            </div>

            <div class="mp-ce-field">
                <label for="mpCeSubject">Subject</label>
                <input type="text" class="mp-ce-input" id="mpCeSubject" value="">
            </div>

            <div class="mp-ce-tabs">
                <button type="button" class="mp-ce-tab active" data-ce-tab="content">Email Content</button>
                <button type="button" class="mp-ce-tab" data-ce-tab="preview">Preview Email</button>
            </div>

            <div id="mpCeContentPane" class="mp-ce-editor-wrap">
                <div class="mp-ce-toolbar">
                    <button type="button" class="mp-ce-tb-btn" data-cmd="undo" title="Undo"><i class="fa fa-undo"></i></button>
                    <button type="button" class="mp-ce-tb-btn" data-cmd="redo" title="Redo"><i class="fa fa-repeat"></i></button>
                    <button type="button" class="mp-ce-tb-btn" data-cmd="bold" title="Bold"><b>B</b></button>
                    <button type="button" class="mp-ce-tb-btn" data-cmd="italic" title="Italic"><i>I</i></button>
                    <button type="button" class="mp-ce-tb-btn" data-cmd="underline" title="Underline"><u>U</u></button>
                    <button type="button" class="mp-ce-tb-btn" data-cmd="strikeThrough" title="Strikethrough"><s>S</s></button>
                    <button type="button" class="mp-ce-tb-btn" data-cmd="justifyLeft" title="Align Left"><i class="fa fa-align-left"></i></button>
                    <button type="button" class="mp-ce-tb-btn" data-cmd="justifyCenter" title="Align Center"><i class="fa fa-align-center"></i></button>
                    <button type="button" class="mp-ce-tb-btn" data-cmd="justifyRight" title="Align Right"><i class="fa fa-align-right"></i></button>
                    <button type="button" class="mp-ce-tb-btn" data-cmd="insertUnorderedList" title="Bullet List"><i class="fa fa-list-ul"></i></button>
                    <button type="button" class="mp-ce-tb-btn" data-cmd="insertOrderedList" title="Numbered List"><i class="fa fa-list-ol"></i></button>
                    <button type="button" class="mp-ce-tb-btn" id="mpCeLinkBtn" title="Insert Link"><i class="fa fa-link"></i></button>
                    <button type="button" class="mp-ce-tb-btn" id="mpCeCodeBtn" title="Toggle HTML Source"><i class="fa fa-code"></i></button>
                    <button type="button" class="mp-ce-tb-btn" id="mpCeVarsBtn" title="Insert Variable"><b>{ } Variables</b></button>
                    <div class="mp-ce-vars-menu" id="mpCeVarsMenu">
                        <button type="button" data-var="%%%subscription_name%%%">%%%subscription_name%%%</button>
                        <button type="button" data-var="%%%subscription_url%%%">%%%subscription_url%%%</button>
                        <button type="button" data-var="%%%protocol_website_url%%%">%%%protocol_website_url%%%</button>
                        <button type="button" data-var="%%%website_name%%%">%%%website_name%%%</button>
                        <button type="button" data-var="%website_url%">%website_url%</button>
                    </div>
                </div>
                <div id="mpCeEditor" class="mp-ce-editor" contenteditable="true"></div>
                <textarea id="mpCeCode" class="mp-ce-code"></textarea>
            </div>
            <div id="mpCePreviewPane" class="mp-ce-preview"></div>
            <div class="mp-ce-status" id="mpCeStatus"></div>
        </div>
    </div>
</div>

<script>
(function () {
    let mpCeTemplates = [];
    let mpCeActivePlan = null;
    let mpMoveSourceId = 0;
    let mpCeCodeMode = false;

    function resolveSiteInfo() {
        const publicOrigin = <?= json_encode(defined('BD_PUBLIC_URL') ? rtrim(BD_PUBLIC_URL, '/') : 'https://stitchshe.directoryup.com') ?>;
        const origin = (publicOrigin && !/localhost|127\.0\.0\.1/i.test(publicOrigin))
            ? publicOrigin
            : ((typeof MP_SITE_ORIGIN !== "undefined" && MP_SITE_ORIGIN && !/localhost|127\.0\.0\.1/i.test(MP_SITE_ORIGIN)) ? MP_SITE_ORIGIN : "https://stitchshe.directoryup.com");
        const name = (typeof MP_OPTIONS !== "undefined" && MP_OPTIONS && MP_OPTIONS.website_name)
            ? MP_OPTIONS.website_name
            : (document.title.split("-")[0].replace(/\s*Administration\s*/i, "").trim() || "StitchShe");
        let domain = "stitchshe.directoryup.com";
        try {
            const u = new URL(origin);
            if (u.hostname && u.hostname !== "localhost" && u.hostname !== "127.0.0.1") domain = u.hostname;
        } catch (e) {}
        return { origin: origin.replace(/\/+$/, ""), name, domain };
    }

    function getPublicCheckoutUrl(plan) {
        const info = resolveSiteInfo();
        const localUrl = plan ? getCheckoutUrl(plan) : "";
        let relPath = "";
        try {
            const parsed = new URL(localUrl, window.location.origin);
            relPath = parsed.pathname.replace(/^\/CloneBD-Site-58413\/?/i, "").replace(/^\/+/, "");
        } catch (e) {
            relPath = String(localUrl).replace(/^https?:\/\/[^/]+\/?/i, "").replace(/^CloneBD-Site-58413\/?/i, "");
        }
        if (!relPath && plan && plan.id) {
            relPath = "checkout/" + encodeURIComponent(plan.id);
        }
        return relPath ? `${info.origin}/${relPath}` : info.origin;
    }

    function applyPlanPlaceholders(text, plan) {
        if (!text) return "";
        const info = resolveSiteInfo();
        const checkoutUrl = plan ? getPublicCheckoutUrl(plan) : "";
        const relPath = checkoutUrl.replace(/^https?:\/\/[^/]+\/?/i, "");
        return String(text)
            .replace(/%%%protocol_website_url%%%\/%%%%%%%%%subscription_url%%%%%%%%%/g, checkoutUrl)
            .replace(/https?:\/\/%website_url%\/%%%subscription_url%%%/g, checkoutUrl)
            .replace(/%%%subscription_name%%%/g, (plan && plan.name) ? plan.name : "")
            .replace(/%%%subscription_url%%%/g, relPath)
            .replace(/%%%protocol_website_url%%%/g, info.origin)
            .replace(/%website_url%/g, info.domain)
            .replace(/%%%website_name%%%/g, info.name);
    }

    window.clonePlan = function (planId, planName) {
        if (!window.confirm(`Clone membership plan "${planName || ("#" + planId)}"?`)) return;
        fetch("api-membership-plans.php?action=clone_plan", {
            method: "POST",
            headers: { "Content-Type": "application/json", "X-CSRF-Token": (typeof MP_CSRF_TOKEN !== "undefined" ? MP_CSRF_TOKEN : "") },
            body: JSON.stringify({ plan_id: planId, csrf_token: (typeof MP_CSRF_TOKEN !== "undefined" ? MP_CSRF_TOKEN : "") })
        })
        .then(r => r.json())
        .then(d => {
            if (!d || !d.success || !d.plan) {
                showToast((d && d.error) || "Failed to clone membership plan.", true);
                return;
            }
            plans.push(d.plan);
            applyPlanListFilter();
            showToast(d.message || "Membership plan cloned successfully.");
        })
        .catch(() => showToast("Error cloning membership plan.", true));
    };

    window.copySignUpLink = function (planId) {
        const plan = plans.find(p => parseInt(p.id, 10) === parseInt(planId, 10));
        if (!plan) return;
        const url = getCheckoutUrl(plan);
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(() => showToast(`Copied sign-up link: ${url}`))
                .catch(() => { window.prompt("Copy sign-up link:", url); });
        } else {
            window.prompt("Copy sign-up link:", url);
        }
    };

    window.openMoveMembersModal = function (planId) {
        const src = plans.find(p => parseInt(p.id, 10) === parseInt(planId, 10));
        if (!src) return;
        mpMoveSourceId = parseInt(src.id, 10);
        document.getElementById("mpMoveSummary").innerHTML = `Move <strong>${src.members || 0}</strong> member(s) from <strong>${escapeHtml(src.name || ("#" + src.id))}</strong> (#${src.id}) to:`;
        const sel = document.getElementById("mpMoveTargetSelect");
        sel.innerHTML = plans
            .filter(p => parseInt(p.id, 10) !== mpMoveSourceId)
            .map(p => `<option value="${p.id}">${escapeHtml(p.name || ("Plan #" + p.id))} (#${p.id})</option>`)
            .join("");
        const st = document.getElementById("mpMoveStatus");
        st.className = "mp-ce-status"; st.textContent = "";
        document.getElementById("mpMoveMembersModal").classList.add("is-open");
    };

    function closeMoveModal() {
        document.getElementById("mpMoveMembersModal").classList.remove("is-open");
    }
    document.getElementById("mpMoveCloseX").addEventListener("click", closeMoveModal);
    document.getElementById("mpMoveCancelBtn").addEventListener("click", closeMoveModal);
    document.getElementById("mpMoveConfirmBtn").addEventListener("click", function () {
        const toId = parseInt(document.getElementById("mpMoveTargetSelect").value, 10);
        if (!mpMoveSourceId || !toId) return;
        const st = document.getElementById("mpMoveStatus");
        fetch("api-membership-plans.php?action=move_members", {
            method: "POST",
            headers: { "Content-Type": "application/json", "X-CSRF-Token": (typeof MP_CSRF_TOKEN !== "undefined" ? MP_CSRF_TOKEN : "") },
            body: JSON.stringify({ from_plan_id: mpMoveSourceId, to_plan_id: toId, csrf_token: (typeof MP_CSRF_TOKEN !== "undefined" ? MP_CSRF_TOKEN : "") })
        })
        .then(r => r.json())
        .then(d => {
            if (!d || !d.success) {
                st.className = "mp-ce-status err"; st.textContent = (d && d.error) || "Move failed.";
                return;
            }
            const src = plans.find(p => parseInt(p.id, 10) === mpMoveSourceId);
            const dst = plans.find(p => parseInt(p.id, 10) === toId);
            if (src && dst) {
                dst.members = (parseInt(dst.members || 0, 10) + parseInt(d.moved || 0, 10));
                src.members = Math.max(0, parseInt(src.members || 0, 10) - parseInt(d.moved || 0, 10));
                applyPlanListFilter();
            }
            closeMoveModal();
            showToast(d.message || "Members moved.");
        })
        .catch(() => { st.className = "mp-ce-status err"; st.textContent = "Server error moving members."; });
    });

    function loadTemplateIntoEditor(templateId) {
        if (!templateId) return;
        fetch(`api-email-templates.php?action=get_template&id=${encodeURIComponent(templateId)}`)
            .then(r => r.json())
            .then(d => {
                const tpl = (d && d.template) ? d.template : (d && d.data ? d.data : null);
                if (!tpl) return;
                document.getElementById("mpCeSubject").value = applyPlanPlaceholders(String(tpl.email_subject || ""), mpCeActivePlan);
                document.getElementById("mpCeSignature").value = (parseInt(tpl.signature || 0, 10) > 0) ? "1" : "0";
                const html = applyPlanPlaceholders(String(tpl.email_body || ""), mpCeActivePlan);
                document.getElementById("mpCeEditor").innerHTML = html;
                document.getElementById("mpCeCode").value = html;
                updatePreviewPane();
            })
            .catch(() => {});
    }

    function updatePreviewPane() {
        const rawHtml = mpCeCodeMode
            ? document.getElementById("mpCeCode").value
            : document.getElementById("mpCeEditor").innerHTML;
        document.getElementById("mpCePreviewPane").innerHTML = applyPlanPlaceholders(rawHtml, mpCeActivePlan);
    }

    window.openComposeSignUpEmailModal = function (planId) {
        const plan = plans.find(p => parseInt(p.id, 10) === parseInt(planId, 10));
        if (!plan) return;
        mpCeActivePlan = plan;

        const info = resolveSiteInfo();
        document.getElementById("mpCeFromName").value = info.name;
        document.getElementById("mpCeFromLocal").value = info.name.replace(/\s+/g, "");
        document.getElementById("mpCeFromDomain").textContent = info.domain;
        document.getElementById("mpCeFromHint").textContent = `Example: info@${info.domain}`;
        document.getElementById("mpCeRecipients").value = "";
        document.getElementById("mpCeCc").value = "";
        document.getElementById("mpCeBcc").value = "";
        document.getElementById("mpCeStatus").className = "mp-ce-status";
        document.getElementById("mpCeStatus").textContent = "";

        document.getElementById("mpComposeEmailModal").classList.add("is-open");

        const tplSel = document.getElementById("mpCeTemplate");
        const pickAndLoad = (list) => {
            tplSel.innerHTML = `<option value="">-- Select Template --</option>` +
                list.map(t => `<option value="${t.email_id}">${escapeHtml(t.email_name)} - ${escapeHtml(t.email_subject || "")}</option>`).join("");
            const payTpl = list.find(t => String(t.email_name || "").toLowerCase() === "membership-pay-link");
            if (payTpl) {
                tplSel.value = String(payTpl.email_id);
                loadTemplateIntoEditor(payTpl.email_id);
            }
        };

        if (mpCeTemplates.length) {
            pickAndLoad(mpCeTemplates);
        } else {
            fetch("api-email-templates.php?action=get_templates")
                .then(r => r.json())
                .then(d => {
                    const list = Array.isArray(d && d.templates) ? d.templates
                        : (Array.isArray(d && d.data) ? d.data : []);
                    mpCeTemplates = list;
                    pickAndLoad(list);
                })
                .catch(() => { tplSel.innerHTML = `<option value="">Unable to load templates</option>`; });
        }
    };

    function closeComposeModal() {
        document.getElementById("mpComposeEmailModal").classList.remove("is-open");
        document.getElementById("mpCeVarsMenu").classList.remove("open");
    }
    document.getElementById("mpComposeCloseFloat").addEventListener("click", closeComposeModal);
    document.getElementById("mpCeTemplate").addEventListener("change", function () {
        if (this.value) loadTemplateIntoEditor(this.value);
    });
    document.getElementById("mpCeUseReplyTo").addEventListener("change", function () {
        document.getElementById("mpCeReplyTo").style.display = this.checked ? "block" : "none";
    });
    document.getElementById("mpCeToggleCc").addEventListener("click", function () {
        const row = document.getElementById("mpCeCcRow");
        row.style.display = (row.style.display === "none") ? "grid" : "none";
    });

    // Tabs: Email Content / Preview Email
    document.querySelectorAll("[data-ce-tab]").forEach(btn => {
        btn.addEventListener("click", function () {
            const tab = this.getAttribute("data-ce-tab");
            document.querySelectorAll("[data-ce-tab]").forEach(b => b.classList.toggle("active", b === this));
            if (tab === "preview") {
                updatePreviewPane();
                document.getElementById("mpCeContentPane").style.display = "none";
                document.getElementById("mpCePreviewPane").style.display = "block";
            } else {
                document.getElementById("mpCePreviewPane").style.display = "none";
                document.getElementById("mpCeContentPane").style.display = "block";
            }
        });
    });

    // Rich text toolbar commands
    document.querySelectorAll(".mp-ce-tb-btn[data-cmd]").forEach(btn => {
        btn.addEventListener("click", function () {
            document.getElementById("mpCeEditor").focus();
            document.execCommand(this.getAttribute("data-cmd"), false, null);
        });
    });
    document.getElementById("mpCeLinkBtn").addEventListener("click", function () {
        const url = window.prompt("Enter link URL:", mpCeActivePlan ? getCheckoutUrl(mpCeActivePlan) : "https://");
        if (url) {
            document.getElementById("mpCeEditor").focus();
            document.execCommand("createLink", false, url);
        }
    });
    document.getElementById("mpCeCodeBtn").addEventListener("click", function () {
        mpCeCodeMode = !mpCeCodeMode;
        const ed = document.getElementById("mpCeEditor");
        const cd = document.getElementById("mpCeCode");
        if (mpCeCodeMode) {
            cd.value = ed.innerHTML;
            ed.style.display = "none";
            cd.style.display = "block";
        } else {
            ed.innerHTML = cd.value;
            cd.style.display = "none";
            ed.style.display = "block";
        }
    });
    document.getElementById("mpCeVarsBtn").addEventListener("click", function (e) {
        e.stopPropagation();
        document.getElementById("mpCeVarsMenu").classList.toggle("open");
    });
    document.querySelectorAll("#mpCeVarsMenu [data-var]").forEach(btn => {
        btn.addEventListener("click", function () {
            const v = this.getAttribute("data-var");
            const ed = document.getElementById("mpCeEditor");
            if (mpCeCodeMode) {
                document.getElementById("mpCeCode").value += v;
            } else {
                ed.focus();
                document.execCommand("insertText", false, v);
            }
            document.getElementById("mpCeVarsMenu").classList.remove("open");
        });
    });

    function buildEmailPayload(isTest) {
        const fromName = document.getElementById("mpCeFromName").value.trim();
        const fromLocal = document.getElementById("mpCeFromLocal").value.trim();
        const fromDom = document.getElementById("mpCeFromDomain").textContent.trim();
        const fromEmail = `${fromLocal}@${fromDom}`;
        const rawBody = mpCeCodeMode ? document.getElementById("mpCeCode").value : document.getElementById("mpCeEditor").innerHTML;
        const subject = applyPlanPlaceholders(document.getElementById("mpCeSubject").value.trim(), mpCeActivePlan);
        const body = applyPlanPlaceholders(rawBody, mpCeActivePlan);
        const sig = document.getElementById("mpCeSignature").value;
        const tplId = document.getElementById("mpCeTemplate").value;
        const recip = document.getElementById("mpCeRecipients").value.trim();
        const payload = {
            email_id: tplId,
            from_name: fromName,
            from_email: fromEmail,
            subject: subject,
            email_body: body,
            signature: sig,
            send_mode: document.getElementById("mpCeSendMode").value,
            recipients: recip,
            cc: document.getElementById("mpCeCc").value.trim(),
            bcc: document.getElementById("mpCeBcc").value.trim(),
            reply_to: document.getElementById("mpCeUseReplyTo").checked ? document.getElementById("mpCeReplyTo").value.trim() : "",
            csrf_token: (typeof MP_CSRF_TOKEN !== "undefined" ? MP_CSRF_TOKEN : "")
        };
        if (isTest) {
            payload.to_email = recip;
        }
        return payload;
    }

    function validateEmailList(raw) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        const items = String(raw || "").split(/[\s,;]+/).map(s => s.trim()).filter(Boolean);
        const invalid = items.filter(e => !re.test(e));
        return { items, invalid };
    }

    function sendCompose(actionName, isTest) {
        const st = document.getElementById("mpCeStatus");
        const sendBtn = document.getElementById("mpCeSendBtn");
        const testBtn = document.getElementById("mpCeSendTestBtn");
        const payload = buildEmailPayload(isTest);

        const recCheck = validateEmailList(payload.recipients);
        if (!recCheck.items.length) {
            st.className = "mp-ce-status err";
            st.textContent = "Please enter at least one recipient email address.";
            return;
        }
        if (recCheck.invalid.length) {
            st.className = "mp-ce-status err";
            st.textContent = "Invalid recipient email address: " + recCheck.invalid[0];
            return;
        }
        if (payload.cc) {
            const ccCheck = validateEmailList(payload.cc);
            if (ccCheck.invalid.length) {
                st.className = "mp-ce-status err";
                st.textContent = "Invalid CC email address: " + ccCheck.invalid[0];
                return;
            }
        }
        if (payload.bcc) {
            const bccCheck = validateEmailList(payload.bcc);
            if (bccCheck.invalid.length) {
                st.className = "mp-ce-status err";
                st.textContent = "Invalid BCC email address: " + bccCheck.invalid[0];
                return;
            }
        }
        if (payload.reply_to && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(payload.reply_to)) {
            st.className = "mp-ce-status err";
            st.textContent = "Invalid Reply-To email address: " + payload.reply_to;
            return;
        }

        const prevSendHtml = sendBtn.innerHTML;
        sendBtn.disabled = true;
        testBtn.disabled = true;
        if (isTest) {
            testBtn.textContent = "Sending...";
        } else {
            sendBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Sending...';
        }
        st.className = "mp-ce-status";
        st.style.display = "block";
        st.textContent = "Sending email via SMTP...";

        fetch(`api-email-templates.php?action=${actionName}`, {
            method: "POST",
            headers: { "Content-Type": "application/json", "X-CSRF-Token": payload.csrf_token },
            body: JSON.stringify(payload)
        })
        .then(r => r.json().catch(() => ({ status: "error", message: "Unexpected server response." })))
        .then(d => {
            if (d && (d.status === "success" || d.success)) {
                st.className = "mp-ce-status ok";
                st.textContent = d.message || (isTest ? "Test email sent!" : "Email sent successfully!");
            } else {
                st.className = "mp-ce-status err";
                st.textContent = (d && (d.message || d.error)) || "Failed to send email.";
            }
        })
        .catch(() => {
            st.className = "mp-ce-status err";
            st.textContent = "Error communicating with email API.";
        })
        .finally(() => {
            sendBtn.disabled = false;
            testBtn.disabled = false;
            sendBtn.innerHTML = prevSendHtml;
            testBtn.textContent = "Send Test Email";
        });
    }

    document.getElementById("mpCeSendTestBtn").addEventListener("click", () => sendCompose("send_test_email", true));
    document.getElementById("mpCeSendBtn").addEventListener("click", () => sendCompose("send_email", false));
})();
</script>
</body>
</html>