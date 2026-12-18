<?php
// StitchShe Administration - Email Templates & Email Editor
declare(strict_types=1);

require_once __DIR__ . '/api-email-templates.php';
requireAdminSession();

$action = $_GET['action'] ?? 'list';
$pageAction = $action;
$editId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$activeTab = $_GET['tab'] ?? 'premade';
if ($activeTab === 'newsletter') {
    $activeTab = 'premade';
}

$pdo = getDbConnection();

// Initial sync check or explicit sync parameter (Brilliant Directories -> Localhost)
if (($action === 'sync') || (isset($_GET['sync']) && $_GET['sync'] === '1')) {
    syncEmailTemplatesFromBdApi($pdo);
}

$allTemplates = fetchEmailTemplatesFromDb($pdo);

// Strict classification matching Brilliant Directories:
// A template appears under Custom Templates when is_custom = 1
$isCustomTemplate = static function (array $t): bool {
    return (!empty($t['is_custom']) && (int)$t['is_custom'] === 1);
};

$customTemplates = array_values(array_filter($allTemplates, $isCustomTemplate));
$premadeTemplates = array_values(array_filter($allTemplates, fn($t) => !$isCustomTemplate($t)));

$premadeCount = count($premadeTemplates);
$customCount = count($customTemplates);

// Prepare templates map for JavaScript engine
$templatesDataMap = [];
foreach ($allTemplates as $t) {
    $isCustom = $isCustomTemplate($t) ? 1 : 0;
    $templatesDataMap[$t['email_id']] = [
        'email_id'          => (int)$t['email_id'],
        'email_name'        => $t['email_name'],
        'email_subject'     => $t['email_subject'],
        'email_body'        => $t['email_body'],
        'category_id'       => (int)$t['category_id'],
        'category_name'     => $t['category_name'] ?? getEmailCategoryName((int)$t['category_id']),
        'email_type'        => $t['email_type'],
        'signature'         => (int)$t['signature'],
        'notemplate'        => (int)$t['notemplate'],
        'unsubscribe_link'  => (int)$t['unsubscribe_link'],
        'email_from'        => $t['email_from'],
        'is_custom'         => $isCustom,
    ];
}

$editTemplate = null;
if (($pageAction === 'edit' || $pageAction === 'customize') && $editId > 0) {
    $editTemplate = fetchSingleEmailTemplateFromDb($editId, $pdo);
}

// Fetch dynamic email template logo from website_settings or default
$emailLogoUrl = 'images/stitchshe-template-logo-e7836fb8.jpg';
if ($pdo) {
    try {
        $stLogo = $pdo->query("SELECT result FROM `website_settings` WHERE `field` = 'email_logo' LIMIT 1");
        $dbLogo = trim((string)$stLogo->fetchColumn());
        if (!empty($dbLogo)) {
            $emailLogoUrl = ltrim($dbLogo, '/');
        }
    } catch (\Throwable $e) {}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StitchShe Administration - Email Templates</title>
    <!-- Google Fonts: Open Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Open+Sans:ital,wght@0,400;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        :root {
            --topbar-bg: #1e242b;
            --topbar-border: #14181d;
            --topbar-input-bg: #262d36;
            --topbar-input-border: #323b46;
            --body-bg: #f0f2f5;
            --card-navy: #1b2a44;
            --btn-blue: #1976d2;
            --btn-blue-hover: #1565c0;
            --btn-orange: #ea580c;
            --btn-orange-hover: #d84315;
            --btn-navy: #1b2a44;
            --btn-navy-hover: #253b5c;
            --btn-green: #00a65a;
            --btn-green-hover: #008d4c;
            --pill-teal: #0097a7;
            --badge-orange: #ea580c;
            --tab-inactive-bg: #dce4ed;
            --tab-inactive-hover: #cfd9e4;
            --border-light: #cbd5e1;
            --border-extra-light: #e2e8f0;
            --text-dark: #1e293b;
            --text-muted: #64748b;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Open Sans', 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--body-bg);
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            font-size: 13px;
        }

        /* Scrollbars */
        ::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* =========================================================
           TOPBAR NAVIGATION
           ========================================================= */
        .admin-topbar {
            background-color: var(--topbar-bg);
            border-bottom: 1px solid var(--topbar-border);
            color: #fff;
            position: sticky;
            top: 0;
            z-index: 1000;
            width: 100%;
        }

        .topbar-main-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 16px;
            height: 48px;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            color: #cbd5e1;
            font-size: 18px;
            cursor: pointer;
            padding: 4px 8px;
        }

        .switch-website-link {
            color: #cbd5e1;
            text-decoration: none;
            font-size: 12.5px;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: color 0.15s;
        }
        .switch-website-link:hover {
            color: #fff;
        }

        .search-group {
            display: flex;
            align-items: center;
            background: var(--topbar-input-bg);
            border: 1px solid var(--topbar-input-border);
            border-radius: 4px;
            overflow: hidden;
            height: 32px;
        }

        .search-scope-select {
            background: transparent;
            border: none;
            border-right: 1px solid var(--topbar-input-border);
            color: #cbd5e1;
            font-size: 12px;
            padding: 0 8px;
            height: 100%;
            outline: none;
            cursor: pointer;
        }
        .search-scope-select option {
            background: var(--topbar-bg);
            color: #fff;
        }

        .search-input-field {
            background: transparent;
            border: none;
            color: #fff;
            font-size: 12px;
            padding: 0 10px;
            height: 100%;
            width: 170px;
            outline: none;
        }
        .search-input-field::placeholder {
            color: #64748b;
        }

        .search-btn {
            background: transparent;
            border: none;
            color: #94a3b8;
            padding: 0 10px;
            cursor: pointer;
            font-size: 11px;
        }
        .search-btn:hover {
            color: #fff;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-quick-create {
            background-color: var(--btn-blue);
            color: #fff;
            border: none;
            border-radius: 4px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s;
            height: 32px;
        }
        .btn-quick-create:hover {
            background-color: var(--btn-blue-hover);
        }

        .btn-visit-website {
            background-color: var(--btn-orange);
            color: #fff;
            border: none;
            border-radius: 4px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s;
            height: 32px;
        }
        .btn-visit-website:hover {
            background-color: var(--btn-orange-hover);
            color: #fff;
        }

        .account-dropdown-trigger {
            background: transparent;
            border: none;
            color: #cbd5e1;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 4px;
            transition: background 0.15s;
        }
        .account-dropdown-trigger:hover {
            background: #282e38;
            color: #fff;
        }

        .user-avatar-circle {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: #7e22ce;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 12px;
        }

        /* Subheader Bar */
        .topbar-subrow {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            padding: 4px 0 12px 0;
            gap: 16px;
            font-size: 11px;
            color: #8392a5;
        }

        .build-info-text {
            letter-spacing: 0.2px;
        }

        .btn-refresh-live {
            background: var(--btn-navy);
            border: 1px solid #2e4363;
            color: #fff;
            border-radius: 4px;
            padding: 4px 10px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s;
        }
        .btn-refresh-live:hover {
            background: var(--btn-navy-hover);
            border-color: #3b5b88;
        }
        .btn-refresh-live i.spinning {
            animation: fa-spin 1s infinite linear;
        }

        /* Dropdowns */
        .dropdown-relative {
            position: relative;
        }
        .dropdown-menu-custom {
            position: absolute;
            top: 100%;
            right: 0;
            background: #fff;
            border: 1px solid var(--border-light);
            border-radius: 4px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.12);
            min-width: 175px;
            display: none;
            flex-direction: column;
            z-index: 1050;
            padding: 4px 0;
            margin-top: 4px;
        }
        .dropdown-menu-custom.active,
        .dropdown-menu-custom.show,
        .dropdown-relative.open .dropdown-menu-custom {
            display: flex !important;
            visibility: visible !important;
            opacity: 1 !important;
            z-index: 1050 !important;
        }
        .dropdown-menu-custom a, 
        .dropdown-menu-custom button {
            padding: 8px 14px;
            color: #334155;
            text-decoration: none;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            background: none;
            border: none;
            width: 100%;
            text-align: left;
            cursor: pointer;
            transition: background 0.12s;
        }
        .dropdown-menu-custom a:hover, 
        .dropdown-menu-custom button:hover {
            background: #f1f5f9;
            color: var(--btn-blue);
        }
        .dropdown-divider {
            height: 1px;
            background: #e2e8f0;
            margin: 4px 0;
        }

        /* Card Actions Dropdown (Exact Match to Reference Images) */
        .card-header-navy .dropdown-menu-custom,
        .dropdown-menu-card-actions {
            min-width: 106px;
            width: max-content;
            padding: 4px 0;
            border-radius: 3px;
            border: 1px solid #cbd5e1;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
            margin-top: 3px;
            background: #ffffff;
        }
        .card-header-navy .dropdown-menu-custom a,
        .dropdown-menu-card-actions a {
            padding: 5px 14px;
            font-size: 12px;
            font-weight: 500;
            color: #334155;
            display: block;
            width: 100%;
            text-align: left;
            gap: 0;
            line-height: 1.45;
            white-space: nowrap;
        }
        .card-header-navy .dropdown-menu-custom a:hover,
        .dropdown-menu-card-actions a:hover {
            background-color: #f1f5f9;
            color: #0284c7;
        }

        /* =========================================================
           EMAIL PREVIEW MODAL (EXACT REFERENCE DESIGN)
           ========================================================= */
        .preview-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.72);
            z-index: 10000;
            display: none;
            align-items: flex-start;
            justify-content: center;
            padding: 25px 16px;
            overflow-y: auto;
            backdrop-filter: blur(2px);
        }
        .preview-modal-overlay.active {
            display: flex;
        }

        .preview-modal-card {
            width: 720px;
            max-width: 95vw;
            background: #f1f5f9;
            border-radius: 4px;
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.35);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            margin: 20px auto 40px auto;
            animation: fadeInComposeModal 0.2s ease-out;
        }

        .preview-modal-header {
            background: #17748b;
            color: #ffffff;
            padding: 12px 22px;
            font-size: 14.5px;
            font-weight: 700;
            line-height: 1.3;
            border-top-left-radius: 4px;
            border-top-right-radius: 4px;
        }

        .preview-modal-body {
            background: #f1f5f9;
            padding: 24px 28px;
        }

        .preview-email-paper {
            background: #ffffff;
            padding: 36px 40px;
            border-radius: 2px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
        }

        .preview-brand-header {
            display: flex;
            align-items: center;
            margin-bottom: 12px;
        }
        .preview-brand-logo-wrap {
            display: flex;
            align-items: center;
        }
        .preview-template-logo {
            max-height: 52px;
            max-width: 280px;
            width: auto;
            height: auto;
            object-fit: contain;
            display: block;
        }

        .preview-email-hr {
            border: none;
            border-top: 1px solid #e2e8f0;
            margin: 22px 0 24px 0;
        }

        .preview-email-content {
            font-size: 13px;
            line-height: 1.65;
            color: #334155;
            font-family: 'Open Sans', system-ui, -apple-system, sans-serif;
        }
        .preview-email-content h2,
        .preview-email-content h3 {
            color: #0284c7;
            font-size: 19px;
            font-weight: 600;
            margin-top: 0;
            margin-bottom: 16px;
        }
        .preview-email-content p {
            margin-bottom: 14px;
            line-height: 1.65;
        }

        /* =========================================================
           COMPOSE EMAIL / SEND TEST MODAL (EXACT REFERENCE DESIGN)
           ========================================================= */
        .compose-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.72);
            z-index: 10000;
            display: none;
            align-items: flex-start;
            justify-content: center;
            padding: 25px 16px;
            overflow-y: auto;
            backdrop-filter: blur(2px);
        }
        .compose-modal-overlay.active {
            display: flex;
        }

        .btn-top-close-modal {
            position: fixed;
            top: 110px;
            right: 14px;
            z-index: 10005;
            background: #dc2626;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            padding: 7px 18px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.35);
            transition: background 0.15s, transform 0.1s;
        }
        .btn-top-close-modal:hover {
            background: #b91c1c;
            transform: translateY(-1px);
        }

        /* Compose Email Modal Close Button Positioning & Alignment */
        .compose-modal-overlay .btn-top-close-modal {
            position: absolute;
            top: 49px;
            right: calc(max(2.5vw, 50% - 440px) + 16px);
            z-index: 10005;
            background: #dc2626;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 2px 6px rgba(220, 38, 38, 0.35);
            transition: background 0.15s, transform 0.1s;
        }
        .compose-modal-overlay .btn-top-close-modal:hover {
            background: #b91c1c;
            transform: translateY(-1px);
        }
        .compose-modal-overlay .btn-top-close-modal + .compose-modal-card .compose-modal-header-right {
            margin-right: 85px;
        }

        .compose-modal-card {
            width: 880px;
            max-width: 95vw;
            background: #ffffff;
            border-radius: 4px;
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.35);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            margin: 15px auto 40px auto;
            animation: fadeInComposeModal 0.2s ease-out;
        }
        @keyframes fadeInComposeModal {
            from { opacity: 0; transform: translateY(-12px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .compose-modal-header {
            background: #17748b;
            color: #ffffff;
            padding: 10px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-top-left-radius: 4px;
            border-top-right-radius: 4px;
        }
        .compose-modal-header-left {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14.5px;
            font-weight: 600;
            color: #ffffff;
        }
        .compose-modal-header-left i {
            color: #e0f2fe;
            font-size: 14px;
        }
        .compose-modal-header-right {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-compose-send-test {
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
            border-radius: 3px;
            font-size: 11.5px;
            font-weight: 600;
            padding: 5px 12px;
            display: flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            transition: all 0.12s;
        }
        .btn-compose-send-test:hover {
            background: #f8fafc;
            color: #0284c7;
        }

        /* Send Test Email Popover Dropdown */
        .send-test-dropdown-wrapper {
            position: relative;
            display: inline-block;
        }

        .send-test-popover-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            margin-top: 6px;
            width: 340px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.25), 0 8px 10px -6px rgba(0, 0, 0, 0.15);
            z-index: 10050;
            padding: 12px 14px;
            text-align: left;
            display: none;
            color: #1e293b;
        }

        .send-test-popover-dropdown.active {
            display: block !important;
        }

        .send-test-popover-header {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 8px;
            padding-bottom: 6px;
            border-bottom: 1px solid #e2e8f0;
        }

        .send-test-popover-header i {
            color: #0284c7;
        }

        .send-test-popover-label {
            display: block;
            font-size: 11.5px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 5px;
        }

        .send-test-popover-input-group {
            display: flex;
            gap: 6px;
            align-items: center;
        }

        .send-test-popover-input {
            flex: 1;
            height: 34px;
            padding: 6px 10px;
            font-size: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
            background: #ffffff;
            color: #1e293b;
            box-sizing: border-box;
        }

        .send-test-popover-input:focus {
            border-color: #0284c7;
            box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.15);
        }

        .btn-send-test-submit {
            height: 34px;
            padding: 0 14px;
            background: #0284c7;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
            transition: background 0.15s;
        }

        .btn-send-test-submit:hover {
            background: #0369a1;
        }

        .btn-send-test-submit:disabled {
            background: #94a3b8;
            cursor: not-allowed;
        }

        .send-test-popover-hint {
            font-size: 10.5px;
            color: #64748b;
            margin-top: 6px;
            line-height: 1.35;
        }

        .btn-compose-send-main {
            background: #0284c7;
            color: #ffffff;
            border: none;
            border-radius: 3px;
            font-size: 11.5px;
            font-weight: 600;
            padding: 5px 14px;
            display: flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            transition: background 0.15s;
        }
        .btn-compose-send-main:hover {
            background: #0369a1;
        }

        .compose-modal-body {
            padding: 20px 24px;
            max-height: calc(85vh - 110px);
            overflow-y: auto;
            background: #ffffff;
        }

        .compose-row-2col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 14px;
        }
        .compose-label {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 5px;
        }
        .compose-input, .compose-select {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 3px;
            padding: 6px 10px;
            font-size: 12.5px;
            color: #1e293b;
            background: #ffffff;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .compose-input:focus, .compose-select:focus {
            border-color: #0284c7;
            box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.15);
        }
        .compose-hint {
            font-size: 11px;
            color: #64748b;
            margin-top: 4px;
        }

        .compose-input-group {
            display: flex;
            width: 100%;
            align-items: stretch;
        }
        .compose-addon {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-left: none;
            border-right: none;
            padding: 6px 12px;
            font-size: 12.5px;
            color: #64748b;
            display: flex;
            align-items: center;
        }
        .compose-domain-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 0 3px 3px 0;
            padding: 6px 12px;
            font-size: 12px;
            color: #475569;
            display: flex;
            align-items: center;
            white-space: nowrap;
        }

        .compose-checkbox-label {
            font-size: 11.5px;
            color: #334155;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            user-select: none;
        }

        .compose-recipients-type {
            border: 1px solid #cbd5e1;
            border-right: none;
            border-radius: 3px 0 0 3px;
            background: #ffffff;
            padding: 6px 10px;
            font-size: 12px;
            color: #334155;
            outline: none;
        }
        .compose-btn-cc {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: none;
            border-radius: 0 3px 3px 0;
            padding: 6px 12px;
            font-size: 11.5px;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .compose-btn-cc:hover {
            background: #f1f5f9;
            color: #0284c7;
        }

        .compose-subject-wrap {
            position: relative;
            width: 100%;
        }
        .compose-subject-wrap .compose-input {
            padding-right: 36px;
        }
        .btn-subject-emoji-compose {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            font-size: 16px;
            color: #64748b;
            cursor: pointer;
        }
        .btn-subject-emoji-compose:hover {
            color: #f59e0b;
        }

        .compose-tabs-wrap {
            display: flex;
            gap: 4px;
            margin-top: 14px;
            border-bottom: 1px solid #cbd5e1;
        }
        .compose-tab-btn {
            padding: 8px 18px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 4px 4px 0 0;
            border: 1px solid transparent;
            border-bottom: none;
            cursor: pointer;
            background: #f1f5f9;
            color: #64748b;
            transition: all 0.12s;
        }
        .compose-tab-btn.active {
            background: #ffffff;
            color: #0284c7;
            border-color: #cbd5e1;
            border-top: 2px solid #0284c7;
            margin-bottom: -1px;
        }

        .compose-editor-box {
            border: 1px solid #cbd5e1;
            border-radius: 0 4px 4px 4px;
            background: #ffffff;
        }
        .compose-toolbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 6px 8px;
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            align-items: center;
        }
        .compose-toolbar .tb-btn {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 3px;
            padding: 4px 7px;
            font-size: 11.5px;
            color: #475569;
            cursor: pointer;
            min-width: 26px;
            height: 26px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .compose-toolbar .tb-btn:hover {
            background: #f1f5f9;
            color: #0284c7;
        }
        .btn-variables-compose {
            background: #f8fafc !important;
            border-color: #cbd5e1 !important;
            font-size: 11px !important;
            font-weight: 600 !important;
            color: #0284c7 !important;
            padding: 3px 8px !important;
            width: auto !important;
        }

        .compose-editable-area {
            min-height: 220px;
            padding: 16px;
            font-size: 13px;
            line-height: 1.6;
            color: #334155;
            outline: none;
            overflow-y: auto;
            max-height: 340px;
        }
        .compose-editor-footer {
            border-top: 1px solid #f1f5f9;
            padding: 6px 14px;
            text-align: right;
            font-size: 11px;
            color: #64748b;
            background: #fafafa;
        }

        .compose-modal-footer {
            padding: 12px 24px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom-left-radius: 4px;
            border-bottom-right-radius: 4px;
        }
        .btn-compose-cancel {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 3px;
            padding: 6px 16px;
            font-size: 12px;
            font-weight: 500;
            color: #475569;
            cursor: pointer;
            transition: all 0.12s;
        }
        .btn-compose-cancel:hover {
            background: #f1f5f9;
        }
        .btn-compose-send-bottom {
            background: #0284c7;
            color: #ffffff;
            border: none;
            border-radius: 3px;
            padding: 6px 20px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s;
        }
        .btn-compose-send-bottom:hover {
            background: #0369a1;
        }

        /* =========================================================
           LAYOUT STRUCTURE (SIDEBAR + MAIN)
           ========================================================= */
        .admin-layout-container {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-height: calc(100vh - 48px);
            position: relative;
            background-color: var(--body-bg);
            margin-left: 200px;
            transition: margin-left 0.2s ease;
        }

        .main_sidemenu:not(.open) ~ .admin-layout-container,
        .admin-layout-container:not(.menu_open) {
            margin-left: 55px;
        }

        .admin-topbar ~ .main_sidemenu,
        .main_sidemenu {
            top: 48px !important;
        }

        .main_sidemenu > ul > li > ul > li.active > a {
            color: #ffffff !important;
            background: #00796b !important;
            font-weight: 600 !important;
        }

        /* =========================================================
           MAIN WORKSPACE
           ========================================================= */
        .admin-main-content {
            flex: 1;
            padding: 16px 24px 40px 24px;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            max-width: 100%;
            background-color: #ffffff;
            border-top-left-radius: 16px;
            min-width: 0;
            min-height: calc(100vh - 48px);
            box-shadow: -2px -2px 10px rgba(0, 0, 0, 0.08);
        }

        /* =========================================================
           VIEW 1: TEMPLATES LIST VIEW
           ========================================================= */
        #templateListView {
            display: <?php echo ($action === 'add' || $action === 'edit') ? 'none' : 'block'; ?>;
        }

        .filter-control-card {
            background: #ffffff;
            border: 1px solid var(--border-light);
            border-radius: 4px;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
            gap: 12px;
            flex-wrap: wrap;
        }

        .filter-inputs-group {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .input-filter {
            height: 36px;
            border: 1px solid var(--border-light);
            border-radius: 4px;
            padding: 0 12px;
            font-size: 12.5px;
            color: #1e293b;
            outline: none;
            background-color: #fff;
            transition: border-color 0.15s;
        }
        .input-filter:focus {
            border-color: var(--btn-blue);
            box-shadow: 0 0 0 2px rgba(25, 118, 210, 0.15);
        }
        .input-filter-keyword {
            width: 220px;
        }
        .select-filter-category {
            width: 200px;
            cursor: pointer;
        }

        .btn-new-template {
            background-color: var(--btn-blue);
            color: #fff;
            border: none;
            border-radius: 4px;
            padding: 0 16px;
            height: 36px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s;
            white-space: nowrap;
        }
        .btn-new-template:hover {
            background-color: var(--btn-blue-hover);
        }

        .templates-tabs-nav {
            display: flex;
            align-items: flex-end;
            gap: 3px;
            margin-bottom: -1px;
            position: relative;
            z-index: 2;
        }

        .tab-btn {
            background-color: var(--tab-inactive-bg);
            border: 1px solid var(--border-light);
            border-bottom: 1px solid var(--border-light);
            color: #475569;
            font-size: 13px;
            font-weight: 500;
            padding: 9px 20px;
            border-radius: 4px 4px 0 0;
            cursor: pointer;
            transition: all 0.15s;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .tab-btn:hover {
            background-color: var(--tab-inactive-hover);
        }
        .tab-btn.active {
            background-color: #ffffff;
            color: #0f172a;
            font-weight: 700;
            border-top: 1px solid var(--border-light);
            border-left: 1px solid var(--border-light);
            border-right: 1px solid var(--border-light);
            border-bottom: 2px solid #ffffff;
            position: relative;
        }
        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            right: 0;
            height: 3px;
            background: #ffffff;
        }

        .templates-content-wrapper {
            background: #ffffff;
            border: 1px solid var(--border-light);
            border-radius: 0 4px 4px 4px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
            flex: 1;
            min-height: 540px;
        }

        .tab-panel {
            display: none;
        }
        .tab-panel.active,
        .tab-panel.show {
            display: block;
        }

        .templates-cards-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
        }

        .template-card {
            background: #ffffff;
            border: 1px solid var(--border-light);
            border-radius: 4px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
            transition: box-shadow 0.2s, transform 0.15s;
            position: relative;
        }
        .template-card:hover {
            box-shadow: 0 4px 10px rgba(0,0,0,0.08);
        }
        .template-card.dropdown-open,
        .template-card.dropdown-active {
            z-index: 500 !important;
            overflow: visible !important;
        }

        .card-header-navy {
            background-color: var(--card-navy);
            color: #ffffff;
            padding: 7px 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #162238;
            position: relative;
            z-index: 20;
        }

        .card-header-info {
            display: flex;
            flex-direction: column;
            overflow: hidden;
            padding-right: 6px;
        }
        .card-category-tag {
            font-size: 10.5px;
            color: #94a3b8;
            font-style: italic;
            line-height: 1.1;
            margin-bottom: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .card-title-id {
            font-size: 11.5px;
            font-weight: 700;
            color: #ffffff;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.2;
        }

        .btn-card-actions {
            background: #ffffff;
            border: 1px solid var(--border-light);
            border-radius: 3px;
            color: #334155;
            font-size: 11px;
            font-weight: 600;
            padding: 3px 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
            flex-shrink: 0;
            transition: all 0.15s;
        }
        .btn-card-actions:hover {
            background: #f1f5f9;
            color: var(--btn-blue);
        }

        .card-subject-row {
            padding: 6px 10px;
            background: #ffffff;
            border-bottom: 1px solid var(--border-extra-light);
            font-size: 11px;
            color: #334155;
            display: flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-weight: 600;
        }
        .card-subject-row i {
            color: #64748b;
            font-size: 11px;
            flex-shrink: 0;
        }

        .card-preview-viewport {
            height: 165px;
            overflow-y: scroll;
            padding: 10px;
            background: #ffffff;
            font-size: 11px;
            line-height: 1.45;
            color: #475569;
            border-bottom: 1px solid var(--border-extra-light);
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .preview-heading-blue {
            color: #0284c7;
            font-weight: 700;
            font-size: 11.5px;
        }

        .preview-variable {
            color: #0369a1;
            background: #e0f2fe;
            padding: 1px 3px;
            border-radius: 2px;
            font-family: monospace;
            font-size: 10.5px;
        }

        .preview-login-box {
            margin-top: 4px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 3px;
            padding: 6px 8px;
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 10.5px;
        }
        .preview-login-box input {
            background: #fff;
            border: 1px solid #cbd5e1;
            padding: 2px 6px;
            font-size: 10.5px;
            color: #334155;
            border-radius: 2px;
            width: 100%;
            outline: none;
        }

        .btn-preview-action {
            background-color: #22c55e;
            color: #ffffff;
            text-decoration: none;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 10.5px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            width: fit-content;
            margin: 4px auto;
        }

        .preview-link {
            color: #0284c7;
            text-decoration: underline;
            cursor: pointer;
        }

        .card-footer-desc {
            padding: 8px 10px;
            background: #f8fafc;
            font-size: 10.5px;
            color: #64748b;
            line-height: 1.35;
            min-height: 48px;
            display: flex;
            align-items: center;
        }

        /* =========================================================
           VIEW 2: NEW / EDIT EMAIL TEMPLATE EDITOR (EXACT MATCH!)
           ========================================================= */
        #templateEditorView {
            display: <?php echo ($action === 'add' || $action === 'edit') ? 'block' : 'none'; ?>;
        }

        /* Top Back Button */
        .editor-top-controls {
            margin-bottom: 12px;
        }

        .btn-editor-back {
            background: #ffffff;
            border: 1px solid var(--border-light);
            border-radius: 4px;
            padding: 6px 14px;
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.03);
            transition: all 0.15s;
        }
        .btn-editor-back:hover {
            background: #f8fafc;
            color: var(--btn-blue);
            border-color: #94a3b8;
        }

        /* Email Subject Row */
        .editor-subject-wrapper {
            position: relative;
            margin-bottom: 16px;
        }

        .input-editor-subject {
            width: 100%;
            height: 44px;
            background: #ffffff;
            border: 1px solid var(--border-light);
            border-radius: 4px;
            padding: 0 45px 0 16px;
            font-size: 14.5px;
            color: #1e293b;
            outline: none;
            box-shadow: 0 1px 2px rgba(0,0,0,0.02);
            transition: border-color 0.15s;
        }
        .input-editor-subject:focus {
            border-color: var(--btn-blue);
            box-shadow: 0 0 0 2px rgba(25, 118, 210, 0.15);
        }
        .input-editor-subject::placeholder {
            color: #94a3b8;
            font-weight: 400;
        }

        .btn-subject-emoji {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #64748b;
            font-size: 18px;
            cursor: pointer;
            padding: 4px;
            transition: color 0.15s;
        }
        .btn-subject-emoji:hover {
            color: #0284c7;
        }

        /* 2-Column Editor Layout */
        .editor-layout-grid {
            display: flex;
            gap: 20px;
            align-items: flex-start;
        }

        /* Left Column: Rich Text Canvas */
        .editor-left-column {
            flex: 1;
            min-width: 0;
            background: #ffffff;
            border: 1px solid var(--border-light);
            border-radius: 4px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
            display: flex;
            flex-direction: column;
        }

        /* Editor Toolbar */
        .rich-editor-toolbar {
            background: #ffffff;
            border-bottom: 1px solid var(--border-extra-light);
            padding: 8px 12px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .toolbar-row {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 4px;
        }

        .tb-btn {
            background: transparent;
            border: 1px solid transparent;
            color: #475569;
            width: 28px;
            height: 28px;
            border-radius: 3px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.12s;
        }
        .tb-btn:hover {
            background: #f1f5f9;
            color: #0f172a;
            border-color: #e2e8f0;
        }

        .tb-select {
            background: transparent;
            border: 1px solid #e2e8f0;
            border-radius: 3px;
            height: 28px;
            padding: 0 6px;
            font-size: 11.5px;
            color: #475569;
            cursor: pointer;
            outline: none;
        }
        .tb-select:hover {
            border-color: #cbd5e1;
        }

        .tb-divider {
            width: 1px;
            height: 18px;
            background: #e2e8f0;
            margin: 0 4px;
        }

        .btn-variables-dropdown {
            background: #f8fafc;
            border: 1px solid var(--border-light);
            border-radius: 3px;
            height: 28px;
            padding: 0 8px;
            font-size: 11.5px;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-left: 4px;
            transition: all 0.12s;
        }
        .btn-variables-dropdown:hover {
            background: #e2e8f0;
            color: #0f172a;
        }

        /* Editor Content Canvas */
        .editor-canvas-container {
            padding: 16px 20px;
            min-height: 480px;
            display: flex;
            flex-direction: column;
            position: relative;
        }

        /* BD Butler Floating Pill */
        .btn-bd-butler {
            background: #4f46e5;
            background: linear-gradient(135deg, #4338ca 0%, #3b82f6 100%);
            color: #ffffff;
            border: none;
            border-radius: 4px;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            width: fit-content;
            margin-bottom: 14px;
            box-shadow: 0 2px 6px rgba(59, 130, 246, 0.3);
            transition: transform 0.15s, box-shadow 0.15s;
        }
        .btn-bd-butler:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(59, 130, 246, 0.4);
        }

        .editor-editable-area {
            flex: 1;
            min-height: 400px;
            outline: none;
            font-size: 13.5px;
            line-height: 1.6;
            color: #334155;
            position: relative;
        }
        .editor-editable-area:empty::before {
            content: attr(data-placeholder);
            color: #94a3b8;
            pointer-events: none;
        }

        /* Editor Bottom Characters Counter */
        .editor-canvas-footer {
            border-top: 1px solid var(--border-extra-light);
            padding: 8px 16px;
            text-align: right;
            font-size: 11px;
            color: #94a3b8;
            background: #fafbfc;
        }

        /* Right Column: Settings & Content Blocks */
        .editor-right-column {
            width: 320px;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        /* Big Green Save Template Button */
        .btn-save-template-primary {
            background-color: var(--btn-green);
            color: #ffffff;
            border: none;
            border-radius: 4px;
            height: 42px;
            width: 100%;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 2px 5px rgba(0, 121, 107, 0.25);
            transition: background-color 0.15s, transform 0.1s;
        }
        .btn-save-template-primary:hover {
            background-color: var(--btn-green-hover);
        }
        .btn-save-template-primary:active {
            transform: scale(0.99);
        }

        /* Right Settings Card */
        .editor-settings-card {
            background: #ffffff;
            border: 1px solid var(--border-light);
            border-radius: 4px;
            padding: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .settings-field-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .settings-field-label {
            font-size: 12px;
            font-weight: 700;
            color: #334155;
        }
        .settings-field-input,
        .settings-field-select {
            height: 36px;
            border: 1px solid var(--border-light);
            border-radius: 4px;
            padding: 0 10px;
            font-size: 12.5px;
            color: #1e293b;
            background-color: #fff;
            outline: none;
            transition: border-color 0.15s;
        }
        .settings-field-input:focus,
        .settings-field-select:focus {
            border-color: var(--btn-blue);
            box-shadow: 0 0 0 2px rgba(25, 118, 210, 0.15);
        }
        .settings-field-help {
            font-size: 10.5px;
            color: #8392a5;
            line-height: 1.3;
            margin-top: 2px;
        }

        /* Draggable Content Blocks Card */
        .draggable-blocks-card {
            background: #ffffff;
            border: 1px solid var(--border-light);
            border-radius: 4px;
            padding: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .draggable-blocks-title {
            font-size: 13.5px;
            font-weight: 700;
            text-align: center;
            color: #1e293b;
            padding-bottom: 4px;
        }

        .draggable-block-item {
            border: 1px solid var(--border-light);
            border-radius: 4px;
            padding: 10px;
            background: #ffffff;
            cursor: grab;
            transition: all 0.15s;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .draggable-block-item:hover {
            border-color: var(--btn-blue);
            box-shadow: 0 3px 8px rgba(0,0,0,0.06);
            transform: translateY(-1px);
        }

        .draggable-block-name {
            font-size: 11.5px;
            font-weight: 700;
            color: #334155;
            text-align: center;
        }

        /* Wireframe Visuals */
        .wireframe-box {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 4px;
            padding: 10px;
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .wireframe-lines {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .wireframe-line {
            height: 6px;
            background: #cbd5e1;
            border-radius: 2px;
        }
        .wireframe-line.short {
            width: 70%;
        }
        .wireframe-image-box {
            width: 70px;
            height: 50px;
            background: #e2e8f0;
            border: 1px solid #cbd5e1;
            border-radius: 3px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #94a3b8;
            font-size: 20px;
            flex-shrink: 0;
        }

        /* Floating Help Center Widget */
        .help-center-widget {
            position: fixed;
            bottom: 20px;
            right: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
            z-index: 1000;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .help-center-widget:hover {
            transform: translateY(-2px);
        }

        .help-avatar-circle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #facc15;
            border: 2px solid #ffffff;
            box-shadow: 0 3px 8px rgba(0,0,0,0.18);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }
        .help-avatar-circle i {
            color: #1e293b;
            font-size: 18px;
        }

        .help-pill-btn {
            background-color: var(--pill-teal);
            color: #ffffff;
            font-size: 11.5px;
            font-weight: 700;
            padding: 8px 14px;
            border-radius: 20px;
            box-shadow: 0 3px 8px rgba(0,0,0,0.18);
            display: flex;
            align-items: center;
            gap: 6px;
            letter-spacing: 0.3px;
        }

        /* Modals & Dropdown for Variables */
        .variables-popup-menu {
            position: absolute;
            top: 100%;
            left: 0;
            background: #fff;
            border: 1px solid var(--border-light);
            border-radius: 4px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.15);
            width: 240px;
            max-height: 280px;
            overflow-y: auto;
            z-index: 1200;
            display: none;
            padding: 4px 0;
        }
        .variables-popup-menu.active {
            display: block;
        }
        .variables-popup-menu a {
            display: block;
            padding: 6px 12px;
            color: #334155;
            text-decoration: none;
            font-size: 11.5px;
            font-family: monospace;
            transition: background 0.12s;
        }
        .variables-popup-menu a:hover {
            background: #e0f2fe;
            color: #0369a1;
        }

        /* Modal Overlay */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(2px);
            z-index: 2000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .modal-overlay.active {
            display: flex;
        }

        .modal-card {
            background: #ffffff;
            border-radius: 6px;
            width: 620px;
            max-width: 95vw;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            overflow: hidden;
            animation: modalFadeIn 0.2s ease-out;
        }
        @keyframes modalFadeIn {
            from { opacity: 0; transform: translateY(-15px) scale(0.97); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .modal-header {
            background: var(--card-navy);
            color: #ffffff;
            padding: 12px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .modal-title {
            font-size: 14px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-modal-close {
            background: none;
            border: none;
            color: #94a3b8;
            font-size: 18px;
            cursor: pointer;
            transition: color 0.15s;
        }
        .btn-modal-close:hover {
            color: #fff;
        }

        .modal-body {
            padding: 18px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .modal-footer {
            background: #f8fafc;
            border-top: 1px solid var(--border-light);
            padding: 12px 18px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
        }

        .btn-cancel {
            background: #e2e8f0;
            color: #334155;
            border: none;
            border-radius: 4px;
            padding: 7px 14px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-cancel:hover {
            background: #cbd5e1;
        }

        /* Toast */
        .toast-notification {
            position: fixed;
            bottom: 24px;
            left: 50%;
            transform: translateX(-50%) translateY(80px);
            background: #0f172a;
            color: #ffffff;
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 6px 18px rgba(0,0,0,0.25);
            z-index: 3000;
            opacity: 0;
            transition: all 0.25s ease-out;
        }
        .toast-notification.show {
            transform: translateX(-50%) translateY(0);
            opacity: 1;
        }
        .toast-notification.success i {
            color: #22c55e;
        }

        /* Responsive Breakpoints */
        @media (max-width: 1280px) {
            .templates-cards-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 1050px) {
            .editor-layout-grid {
                flex-direction: column;
            }
            .editor-right-column {
                width: 100%;
            }
        }

        @media (max-width: 992px) {
            .templates-cards-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .admin-layout-container,
            .admin-layout-container:not(.menu_open) {
                margin-left: 0 !important;
            }
            .main_sidemenu {
                transform: translateX(-100%) !important;
                transition: transform 0.25s ease !important;
            }
            .main_sidemenu.open {
                transform: translateX(0) !important;
                box-shadow: 4px 0 20px rgba(0, 0, 0, 0.5) !important;
            }
            .mobile-toggle {
                display: block;
            }
        }

        @media (max-width: 680px) {
            .templates-cards-grid {
                grid-template-columns: 1fr;
            }
            .topbar-main-row {
                padding: 6px 10px;
                height: auto;
                flex-wrap: wrap;
                gap: 8px;
            }
            .topbar-left, .topbar-right {
                width: 100%;
                justify-content: space-between;
            }
            .admin-main-content {
                padding: 12px 10px;
            }
        }
    </style>
</head>
<body>

    <!-- =========================================================
         TOP NAVIGATION BAR
         ========================================================= -->
    <header class="admin-topbar">
        <div class="topbar-main-row">
            <div class="topbar-left">
                <!-- Mobile Sidebar Toggle -->
                <button type="button" class="mobile-toggle" id="mobileSidebarToggle" data-shell-menu="" title="Toggle Navigation Menu">
                    <i class="fa-solid fa-bars"></i>
                </button>

                <!-- Switch Website Link -->
                <a href="#" class="switch-website-link">
                    <i class="fa-regular fa-circle-left"></i>
                    <span>Switch Website</span>
                </a>

                <!-- Website Search Bar -->
                <div class="search-group">
                    <select class="search-scope-select">
                        <option value="all">All</option>
                        <option value="members">Members</option>
                        <option value="content">Content</option>
                        <option value="templates">Templates</option>
                        <option value="settings">Settings</option>
                    </select>
                    <input type="text" class="search-input-field" placeholder="Search Website..." id="topGlobalSearch">
                    <button class="search-btn" title="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
                </div>
            </div>

            <div class="topbar-right">
                <!-- Quick Create Dropdown -->
                <div class="dropdown-relative">
                    <button class="btn-quick-create" id="quickCreateBtn">
                        <i class="fa-solid fa-plus"></i>
                        <span>Quick Create</span>
                        <i class="fa-solid fa-chevron-down" style="font-size: 10px;"></i>
                    </button>
                    <div class="dropdown-menu-custom" id="quickCreateMenu">
                        <a href="javascript:void(0)" onclick="openNewTemplateEditor()"><i class="fa-solid fa-envelope"></i> Email Template</a>
                        <a href="javascript:void(0)" onclick="showToast('Add Member dialog opened!')"><i class="fa-solid fa-user-plus"></i> New Member</a>
                        <a href="javascript:void(0)" onclick="showToast('Create Article opened!')"><i class="fa-solid fa-newspaper"></i> Blog Article</a>
                        <a href="javascript:void(0)" onclick="showToast('New Lead opened!')"><i class="fa-solid fa-bullhorn"></i> New Lead</a>
                        <div class="dropdown-divider"></div>
                        <a href="javascript:void(0)" onclick="showToast('Coupon creation opened!')"><i class="fa-solid fa-tag"></i> Promotion / Coupon</a>
                    </div>
                </div>

                <!-- Visit Website Button -->
                <a href="http://localhost/CloneBD-Site-58413/home.php" target="_blank" class="btn-visit-website">
                    <span>Visit Website</span>
                    <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 11px;"></i>
                </a>

                <!-- My Account Dropdown -->
                <div class="dropdown-relative">
                    <button class="account-dropdown-trigger" id="myAccountBtn">
                        <div class="user-avatar-circle">L</div>
                        <span>My Account</span>
                        <i class="fa-solid fa-chevron-down" style="font-size: 10px;"></i>
                    </button>
                    <div class="dropdown-menu-custom" id="myAccountMenu">
                        <a href="javascript:void(0)" onclick="showToast('Account Settings opened')"><i class="fa-solid fa-user-gear"></i> Account Settings</a>
                        <a href="javascript:void(0)" onclick="showToast('Company Info opened')"><i class="fa-solid fa-building"></i> Company Info</a>
                        <a href="javascript:void(0)" onclick="showToast('Billing opened')"><i class="fa-solid fa-credit-card"></i> Billing & Invoices</a>
                        <div class="dropdown-divider"></div>
                        <a href="javascript:void(0)" onclick="showToast('Logged out successfully')"><i class="fa-solid fa-arrow-right-from-bracket"></i> Sign Out</a>
                    </div>
                </div>
            </div>
        </div>

    </header>

    <!-- =========================================================
         BRILLIANT DIRECTORIES SIDEBAR COMPONENT
         ========================================================= -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <!-- =========================================================
         MAIN APPLICATION LAYOUT (WORKSPACE)
         ========================================================= -->
    <div class="admin-layout-container body_container menu_open" data-shell-main="">

        <!-- =====================================================
             MAIN CONTENT AREA
             ===================================================== -->
        <main class="admin-main-content">

            <!-- Subheader Row with Version & Live Time -->
            <div class="topbar-subrow">
                <span class="build-info-text">
                    Build Version: <strong>4.0</strong> &nbsp;|&nbsp; Website Time: <span id="liveClockDisplay">Fri, Oct 30 2026 10:47 am UTC+05:30</span>
                </span>
                <button type="button" class="btn-refresh-live" id="refreshLiveBtn">
                    <i class="fa-solid fa-arrows-rotate" id="refreshIcon"></i>
                    <span>Refresh Live Site</span>
                </button>
            </div>

            <!-- =================================================
                 VIEW 1: TEMPLATES DIRECTORY LIST (PRE-MADE & NEWSLETTER)
                 ================================================= -->
            <div id="templateListView" style="<?php echo ($pageAction === 'add' || $pageAction === 'edit') ? 'display: none;' : ''; ?>">
                <!-- Top Filter Bar & New Template Action -->
                <div class="filter-control-card">
                    <div class="filter-inputs-group">
                        <input type="text" class="input-filter input-filter-keyword" id="filterKeywordInput" placeholder="Filter By Keyword">
                        <select class="input-filter select-filter-category" name="category_filter" id="filterCategorySelect">
                            <option value="ALL">Filter By Category</option>
                            <option name="15">Billing</option>
                            <option name="1">Customer Service</option>
                            <option name="4">Lead Emails</option>
                            
                            <option name="3">System Email</option>
                            <option name="0">My Saved Templates</option>
                        </select>
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <button type="button" class="btn-sync-api" id="btnSyncBdApi" onclick="syncTemplatesWithBd(this)" style="background: #0f172a; color: #ffffff; border: 1px solid #334155; padding: 0 14px; height: 38px; border-radius: 4px; font-size: 13px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 7px; transition: all 0.2s;" title="Two-Way Sync with Brilliant Directories API">
                            <i class="fa-solid fa-rotate"></i>
                            <span>Sync with BD API</span>
                        </button>
                        <button type="button" class="btn-new-template" onclick="openNewTemplateEditor()">
                            <i class="fa-solid fa-plus"></i>
                            <span>New Email Template</span>
                        </button>
                    </div>
                </div>

                <!-- Tabs Navigation -->
                <div class="templates-tabs-nav">
                    <button type="button" class="tab-btn<?php echo ($activeTab === 'premade') ? ' active' : ''; ?>" id="tabPremadeBtn" onclick="switchTab('premade', event)">
                        Pre-Made Templates (<span id="premadeCountBadge"><?php echo $premadeCount; ?></span>)
                    </button>
                    <button type="button" class="tab-btn<?php echo ($activeTab === 'custom') ? ' active' : ''; ?>" id="tabCustomBtn" onclick="switchTab('custom', event)">
                        Custom Templates (<span id="customCountBadge"><?php echo $customCount; ?></span>)
                    </button>
                </div>

                <!-- Content Container -->
                <div class="templates-content-wrapper">

                    <!-- TAB: PRE-MADE TEMPLATES -->
                    <div class="tab-panel<?php echo ($activeTab === 'premade') ? ' active show' : ''; ?>" id="premadeTabPanel" style="<?php echo ($activeTab === 'premade') ? 'display: block;' : 'display: none;'; ?>">
                        <div class="templates-cards-grid" id="premadeCardsGrid">
                            <?php
                            if (empty($premadeTemplates)) {
                                echo '<div class="no-templates-msg" style="padding: 24px; color: #64748b; font-style: italic;">No pre-made templates found. Click "New Email Template" to create one.</div>';
                            } else {
                                foreach ($premadeTemplates as $tpl) {
                                    echo renderTemplateCardHtml($tpl);
                                }
                            }
                            ?>
                        </div>
                    </div>

                    <!-- TAB 3: CUSTOM TEMPLATES -->
                    <div class="tab-panel<?php echo ($activeTab === 'custom') ? ' active show' : ''; ?>" id="customTabPanel" style="<?php echo ($activeTab === 'custom') ? 'display: block;' : 'display: none;'; ?>">
                        <div class="templates-cards-grid" id="customCardsGrid">
                            <?php
                            if (empty($customTemplates)) {
                                echo '<div class="no-templates-msg" style="padding: 24px; color: #64748b; font-style: italic;">No custom templates found. Customize a pre-made template to create one.</div>';
                            } else {
                                foreach ($customTemplates as $tpl) {
                                    echo renderTemplateCardHtml($tpl);
                                }
                            }
                            ?>
                        </div>
                    </div>

                </div>
            </div>

            <!-- =================================================
                 VIEW 2: NEW / EDIT EMAIL TEMPLATE (EXACT REFERENCE!)
                 ================================================= -->
            <div id="templateEditorView" style="<?php echo ($pageAction === 'add' || $pageAction === 'edit' || $pageAction === 'customize') ? 'display: block;' : 'display: none;'; ?>">
                <input type="hidden" id="editorTemplateId" name="email_id" value="<?php echo ($pageAction === 'edit' && $editTemplate) ? (int)$editTemplate['email_id'] : ''; ?>">
                <input type="hidden" id="editorCustomizingPremade" value="<?php echo ($pageAction === 'customize') ? '1' : '0'; ?>">
                <input type="hidden" id="editorSourceTemplateId" value="<?php echo ($pageAction === 'customize') ? (int)$editId : ''; ?>">
                <!-- Top Back Control -->
                <div class="editor-top-controls">
                    <button type="button" class="btn-editor-back" onclick="goBackToList()">
                        <i class="fa-solid fa-arrow-left"></i>
                        <span>Back</span>
                    </button>
                </div>

                <!-- Subject Line Input with Emoji -->
                <div class="editor-subject-wrapper">
                    <input type="text" class="input-editor-subject" name="email_subject" id="editorSubjectLine" placeholder="Enter Email Subject Line" value="<?php echo $editTemplate ? htmlspecialchars($editTemplate['email_subject'], ENT_QUOTES) : ''; ?>">
                    <button type="button" class="btn-subject-emoji" onclick="insertEmojiToSubject(' 😊 ')" title="Insert Emoji">
                        <i class="fa-regular fa-face-smile"></i>
                    </button>
                </div>

                <!-- Two Column Layout: Editor Canvas + Settings Sidebar -->
                <div class="editor-layout-grid">

                    <!-- Left: WYSIWYG Editor Canvas -->
                    <div class="editor-left-column">
                        <!-- Toolbar -->
                        <div class="rich-editor-toolbar">
                            <!-- Row 1 -->
                            <div class="toolbar-row">
                                <button type="button" class="tb-btn" onclick="execCmd('undo')" title="Undo"><i class="fa-solid fa-rotate-left"></i></button>
                                <button type="button" class="tb-btn" onclick="execCmd('redo')" title="Redo"><i class="fa-solid fa-rotate-right"></i></button>
                                
                                <select class="tb-select" onchange="execCmdVal('fontName', this.value); this.selectedIndex=0;" title="Font Family">
                                    <option value="">Font Family</option>
                                    <option value="Arial">Arial</option>
                                    <option value="'Open Sans', sans-serif">Open Sans</option>
                                    <option value="'Inter', sans-serif">Inter</option>
                                    <option value="Helvetica">Helvetica</option>
                                    <option value="Georgia">Georgia</option>
                                    <option value="'Times New Roman'">Times New Roman</option>
                                    <option value="Courier New">Courier New</option>
                                </select>

                                <span class="tb-divider"></span>

                                <button type="button" class="tb-btn" onclick="execCmd('bold')" title="Bold"><i class="fa-solid fa-bold"></i></button>
                                <button type="button" class="tb-btn" onclick="execCmd('italic')" title="Italic"><i class="fa-solid fa-italic"></i></button>
                                <button type="button" class="tb-btn" onclick="execCmd('underline')" title="Underline"><i class="fa-solid fa-underline"></i></button>
                                <button type="button" class="tb-btn" onclick="execCmd('strikeThrough')" title="Strikethrough"><i class="fa-solid fa-strikethrough"></i></button>
                                
                                <select class="tb-select" onchange="execCmdVal('fontSize', this.value); this.selectedIndex=0;" title="Font Size" style="width: 55px;">
                                    <option value="">AA</option>
                                    <option value="1">10px</option>
                                    <option value="2">12px</option>
                                    <option value="3">14px</option>
                                    <option value="4">16px</option>
                                    <option value="5">18px</option>
                                    <option value="6">24px</option>
                                    <option value="7">32px</option>
                                </select>

                                <button type="button" class="tb-btn" onclick="promptColor()" title="Text Color"><i class="fa-solid fa-pen-fancy"></i></button>

                                <select class="tb-select" onchange="execCmdVal('formatBlock', this.value); this.selectedIndex=0;" title="Paragraph Format" style="width: 50px;">
                                    <option value="">¶</option>
                                    <option value="p">Paragraph</option>
                                    <option value="h1">Heading 1</option>
                                    <option value="h2">Heading 2</option>
                                    <option value="h3">Heading 3</option>
                                </select>

                                <button type="button" class="tb-btn" onclick="execCmd('insertUnorderedList')" title="Bullet List"><i class="fa-solid fa-list-ul"></i></button>
                                <button type="button" class="tb-btn" onclick="execCmd('insertOrderedList')" title="Numbered List"><i class="fa-solid fa-list-ol"></i></button>
                                <button type="button" class="tb-btn" onclick="execCmd('outdent')" title="Decrease Indent"><i class="fa-solid fa-outdent"></i></button>
                                <button type="button" class="tb-btn" onclick="execCmd('indent')" title="Increase Indent"><i class="fa-solid fa-indent"></i></button>
                            </div>

                            <!-- Row 2 -->
                            <div class="toolbar-row">
                                <select class="tb-select" onchange="execCmd(this.value); this.selectedIndex=0;" title="Alignment" style="width: 48px;">
                                    <option value="">≡</option>
                                    <option value="justifyLeft">Left</option>
                                    <option value="justifyCenter">Center</option>
                                    <option value="justifyRight">Right</option>
                                    <option value="justifyFull">Justify</option>
                                </select>

                                <button type="button" class="tb-btn" onclick="execCmd('insertHorizontalRule')" title="Horizontal Rule"><i class="fa-solid fa-minus"></i></button>
                                <button type="button" class="tb-btn" onclick="insertTable()" title="Insert Table"><i class="fa-solid fa-table"></i></button>
                                <button type="button" class="tb-btn" onclick="execCmd('removeFormat')" title="Clear Formatting"><i class="fa-solid fa-eraser"></i></button>
                                
                                <span class="tb-divider"></span>

                                <button type="button" class="tb-btn" onclick="promptInsertLink()" title="Insert Link"><i class="fa-solid fa-link"></i></button>
                                <button type="button" class="tb-btn" onclick="promptInsertImage()" title="Insert Image"><i class="fa-regular fa-image"></i></button>
                                <button type="button" class="tb-btn" onclick="insertEditorContent(' 😊 ')" title="Insert Emoji"><i class="fa-regular fa-face-smile"></i></button>
                                <button type="button" class="tb-btn" onclick="insertEditorContent(' ⭐ ')" title="Star"><i class="fa-regular fa-star"></i></button>
                                <button type="button" class="tb-btn" onclick="toggleCodeView()" title="Code View"><i class="fa-solid fa-code"></i></button>

                                <!-- Variables Dropdown Button -->
                                <div class="dropdown-relative" style="display: inline-block;">
                                    <button type="button" class="btn-variables-dropdown" id="variablesDropdownBtn" onclick="toggleVariablesMenu(event)">
                                        <span>{} Variables</span>
                                        <i class="fa-solid fa-caret-down" style="font-size: 10px;"></i>
                                    </button>
                                    <div class="variables-popup-menu" id="variablesPopupMenu">
                                        <a href="javascript:void(0)" onclick="insertVariable('%%%website_name%%%')">%%%website_name%%%</a>
                                        <a href="javascript:void(0)" onclick="insertVariable('%%%website_url%%%')">%%%website_url%%%</a>
                                        <a href="javascript:void(0)" onclick="insertVariable('%%%first_name%%%')">%%%first_name%%%</a>
                                        <a href="javascript:void(0)" onclick="insertVariable('%%%last_name%%%')">%%%last_name%%%</a>
                                        <a href="javascript:void(0)" onclick="insertVariable('%%%full_name%%%')">%%%full_name%%%</a>
                                        <a href="javascript:void(0)" onclick="insertVariable('%%%email%%%')">%%%email%%%</a>
                                        <a href="javascript:void(0)" onclick="insertVariable('%%%password%%%')">%%%password%%%</a>
                                        <a href="javascript:void(0)" onclick="insertVariable('%%%login_url%%%')">%%%login_url%%%</a>
                                        <a href="javascript:void(0)" onclick="insertVariable('%%%lead_id%%%')">%%%lead_id%%%</a>
                                        <a href="javascript:void(0)" onclick="insertVariable('%%%details%%%')">%%%details%%%</a>
                                        <a href="javascript:void(0)" onclick="insertVariable('%%%subscription_name%%%')">%%%subscription_name%%%</a>
                                        <a href="javascript:void(0)" onclick="insertVariable('%%%unsubscribe_link%%%')">%%%unsubscribe_link%%%</a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Canvas Area -->
                        <div class="editor-canvas-container" id="editorCanvasContainer">
                            <!-- BD Butler AI Assistant Button -->
                            <button type="button" class="btn-bd-butler" onclick="openBdButlerModal()">
                                <i class="fa-solid fa-wand-magic-sparkles"></i>
                                <span>BD Butler</span>
                            </button>

                            <!-- Contenteditable Div with Type Something Placeholder -->
                            <div class="editor-editable-area" id="richEditorArea" contenteditable="true" data-placeholder="Type something"><?php echo $editTemplate ? $editTemplate['email_body'] : ''; ?></div>
                        </div>

                        <!-- Canvas Bottom Footer (Characters Counter) -->
                        <div class="editor-canvas-footer">
                            <span>Characters : <strong id="editorCharCount">0</strong></span>
                        </div>
                    </div>

                    <!-- Right: Save Action, Template Settings & Draggable Blocks -->
                    <div class="editor-right-column">
                        <!-- Top Save Changes Green Button -->
                        <button type="button" class="btn-save-template-primary" id="btnSaveTemplate" onclick="saveTemplateFromEditor()">
                            <i class="fa-solid fa-floppy-disk"></i>
                            <span>Save Changes</span>
                        </button>

                        <!-- Settings Card Box -->
                        <div class="editor-settings-card">
                            <div class="settings-field-group">
                                <label class="settings-field-label" for="editorTemplateName">Template # Name:</label>
                                <input type="text" class="settings-field-input" name="email_name" id="editorTemplateName" placeholder="e.g. member-welcome-promo" value="<?php 
                                    if ($editTemplate) {
                                        $nameVal = (string)$editTemplate['email_name'];
                                        if ($pageAction === 'customize' && stripos($nameVal, '-custom') === false && stripos($nameVal, '-copy') === false) {
                                            $nameVal .= '-custom';
                                        }
                                        echo htmlspecialchars($nameVal, ENT_QUOTES);
                                    }
                                ?>">
                                <span class="settings-field-help">No Spaces. Only enter lower cases letters and dashes.</span>
                            </div>

                            <div class="settings-field-group">
                                <label class="settings-field-label" name="category_id" for="editorTemplateCategory">Template Category:</label>
                                <select class="settings-field-select" id="editorTemplateCategory">
                                    <option value="15">Billing</option>
                                    <option value="1">Customer Service</option>
                                    <option value="4">Lead Emails</option>
                                    <option value="3">System Email</option>
                                    <option value="0" selected>My Saved Templates</option>
                                </select>
                            </div>

                            <div class="settings-field-group">
                                <label class="settings-field-label" for="editorIncludeSignature">Include Signature:</label>
                                <select class="settings-field-select" name="signature" id="editorIncludeSignature">
                                    <option value="0"<?php echo ($editTemplate && empty($editTemplate['signature'])) || !$editTemplate ? ' selected' : ''; ?>>No</option>
                                    <option value="1"<?php echo ($editTemplate && !empty($editTemplate['signature'])) ? ' selected' : ''; ?>>Yes</option>
                                </select>
                                <span class="settings-field-help">Add a signature at the end of this email.</span>
                            </div>

                            <div class="settings-field-group">
                                <label class="settings-field-label" for="editorIncludeDefaultLogo">Include Default Template w/Logo:</label>
                                <select class="settings-field-select" name="notemplate" id="editorIncludeDefaultLogo">
                                    <option value="0"<?php echo (!$editTemplate || (isset($editTemplate['notemplate']) && (int)$editTemplate['notemplate'] === 0)) ? ' selected' : ''; ?>>Yes, Template + Logo Left</option>
                                    <option value="2"<?php echo ($editTemplate && isset($editTemplate['notemplate']) && (int)$editTemplate['notemplate'] === 2) ? ' selected' : ''; ?>>Yes, Template + Logo Center</option>
                                    <option value="3"<?php echo ($editTemplate && isset($editTemplate['notemplate']) && (int)$editTemplate['notemplate'] === 3) ? ' selected' : ''; ?>>Yes, Template + Logo Right</option>
                                    <option value="4"<?php echo ($editTemplate && isset($editTemplate['notemplate']) && (int)$editTemplate['notemplate'] === 4) ? ' selected' : ''; ?>>Yes, Template + No Logo</option>
                                    <option value="1"<?php echo ($editTemplate && isset($editTemplate['notemplate']) && (int)$editTemplate['notemplate'] === 1) ? ' selected' : ''; ?>>No, Do Not Use Template or Logo</option>
                                </select>
                            </div>

                            <div class="settings-field-group">
                                <label class="settings-field-label" for="editorIncludeUnsubscribe">Include Unsubscribe Link:</label>
                                <select class="settings-field-select" name="unsubscribe_link" id="editorIncludeUnsubscribe">
                                    <option value="1"<?php echo (!$editTemplate || (isset($editTemplate['unsubscribe_link']) && (int)$editTemplate['unsubscribe_link'] === 1)) ? ' selected' : ''; ?>>Yes</option>
                                    <option value="0"<?php echo ($editTemplate && isset($editTemplate['unsubscribe_link']) && (int)$editTemplate['unsubscribe_link'] === 0) ? ' selected' : ''; ?>>No</option>
                                </select>
                                <span class="settings-field-help">Add an Unsubscribe link at the end of this email.</span>
                            </div>
                        </div>

                        <!-- Draggable Content Blocks Card -->
                        <div class="draggable-blocks-card">
                            <div class="draggable-blocks-title">Draggable Content Blocks</div>

                            <!-- Block 1: Text with Image Right -->
                            <div class="draggable-block-item" draggable="true" onclick="insertContentBlock('image-right')" title="Click or drag into editor">
                                <div class="draggable-block-name">Text with Image Right</div>
                                <div class="wireframe-box">
                                    <div class="wireframe-lines">
                                        <div class="wireframe-line"></div>
                                        <div class="wireframe-line"></div>
                                        <div class="wireframe-line"></div>
                                        <div class="wireframe-line short"></div>
                                    </div>
                                    <div class="wireframe-image-box">
                                        <i class="fa-regular fa-image"></i>
                                    </div>
                                </div>
                            </div>

                            <!-- Block 2: Text with Image Left -->
                            <div class="draggable-block-item" draggable="true" onclick="insertContentBlock('image-left')" title="Click or drag into editor">
                                <div class="draggable-block-name">Text with Image Left</div>
                                <div class="wireframe-box">
                                    <div class="wireframe-image-box">
                                        <i class="fa-regular fa-image"></i>
                                    </div>
                                    <div class="wireframe-lines">
                                        <div class="wireframe-line"></div>
                                        <div class="wireframe-line"></div>
                                        <div class="wireframe-line"></div>
                                        <div class="wireframe-line short"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Block 3: Call to Action Button Block -->
                            <div class="draggable-block-item" draggable="true" onclick="insertContentBlock('button-cta')" title="Click or drag into editor">
                                <div class="draggable-block-name">Call to Action Button</div>
                                <div class="wireframe-box" style="justify-content: center;">
                                    <div style="background: #22c55e; color: #fff; font-size: 10px; font-weight: bold; padding: 4px 12px; border-radius: 12px;">Click to Accept ></div>
                                </div>
                            </div>
                        </div>

                    </div>

                </div>
            </div>

        </main>

    </div>

    <!-- =========================================================
         FLOATING HELP CENTER WIDGET
         ========================================================= -->
    <div class="help-center-widget" id="helpCenterWidget" title="Help & Support Center">
        <div class="help-avatar-circle">
            <i class="fa-solid fa-face-smile"></i>
        </div>
        <div class="help-pill-btn">
            <i class="fa-regular fa-circle-question"></i>
            <span>HELP CENTER</span>
        </div>
    </div>

    <!-- =========================================================
         MODAL: BD BUTLER AI ASSISTANT
         ========================================================= -->
    <div class="modal-overlay" id="bdButlerModalOverlay">
        <div class="modal-card">
            <div class="modal-header" style="background: linear-gradient(135deg, #1e1b4b 0%, #312e81 100%);">
                <div class="modal-title">
                    <i class="fa-solid fa-wand-magic-sparkles" style="color: #60a5fa;"></i>
                    <span>BD Butler - AI Email Generator</span>
                </div>
                <button type="button" class="btn-modal-close" onclick="closeBdButlerModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p style="font-size: 12.5px; color: #475569;">Select a pre-designed smart template or prompt BD Butler to write professional copy tailored for directory members:</p>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <button type="button" class="btn-cancel" onclick="generateWithButler('welcome')">🎉 Member Welcome</button>
                    <button type="button" class="btn-cancel" onclick="generateWithButler('renewal')">💳 Account Renewal</button>
                    <button type="button" class="btn-cancel" onclick="generateWithButler('lead')">🎯 New Lead Alert</button>
                    <button type="button" class="btn-cancel" onclick="generateWithButler('newsletter')">📰 Monthly Newsletter</button>
                </div>
                <div style="display: flex; flex-direction: column; gap: 6px; margin-top: 8px;">
                    <label style="font-weight: 600; font-size: 12px;">Custom Prompt or Keywords:</label>
                    <textarea class="settings-field-input" id="butlerCustomPrompt" style="height: 80px; padding: 8px; resize: none;" placeholder="e.g. Write an engaging email welcoming a new tailor with 20% discount on priority listing."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeBdButlerModal()">Cancel</button>
                <button type="button" class="btn-save-template-primary" style="width: auto; padding: 0 16px; height: 36px;" onclick="generateWithButler('custom')">
                    <i class="fa-solid fa-bolt"></i> Generate Copy
                </button>
            </div>
        </div>
    </div>

    <!-- =========================================================
         MODAL: PREVIEW EMAIL TEMPLATE
         ========================================================= -->
    <!-- =========================================================
         MODAL: PREVIEW EMAIL TEMPLATE (EXACT REFERENCE!)
         ========================================================= -->
    <div class="preview-modal-overlay" id="previewModalOverlay">
        <!-- Floating Red Close Button at Top-Right (Exact Match to Reference Screenshot) -->
        <button type="button" class="btn-top-close-modal" onclick="closePreviewModal()">
            <i class="fa-solid fa-xmark"></i> Close
        </button>

        <div class="preview-modal-card">
            <!-- Modal Header with Subject -->
            <div class="preview-modal-header">
                <span id="previewModalHeaderSubject">Subject: StitchShe - Your account is on hold</span>
            </div>

            <!-- Modal Body with Centered White Letter Paper -->
            <div class="preview-modal-body">
                <div class="preview-email-paper">
                    <!-- Brand Logo Header -->
                    <div class="preview-brand-header">
                        <div class="preview-brand-logo-wrap">
                            <img src="<?= htmlspecialchars($emailLogoUrl) ?>" alt="StitchShe - Women Couture Directory" class="preview-template-logo">
                        </div>
                    </div>

                    <hr class="preview-email-hr">

                    <!-- Dynamic Letter Content -->
                    <div class="preview-email-content" id="previewEmailContentArea">
                        <!-- Populated by JavaScript according to template clicked -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- =========================================================
         MODAL: COMPOSE EMAIL / SEND TEST (EXACT REFERENCE!)
         ========================================================= -->
    <div class="compose-modal-overlay" id="composeEmailModalOverlay">
        <!-- Floating Red Close Button at Top-Right (Exact Match to Reference Screenshot) -->
        <button type="button" class="btn-top-close-modal" onclick="closeComposeEmailModal()">
            <i class="fa-solid fa-xmark"></i> Close
        </button>

        <div class="compose-modal-card">
            <!-- Modal Header -->
            <div class="compose-modal-header">
                <div class="compose-modal-header-left">
                    <i class="fa-solid fa-envelope"></i>
                    <span>Compose Email</span>
                </div>
                <div class="compose-modal-header-right">
                    <div class="send-test-dropdown-wrapper">
                        <button type="button" class="btn-compose-send-test" id="btnComposeSendTestToggle" onclick="toggleSendTestDropdown(event)">
                            <span>Send Test Email</span> <i class="fa-solid fa-angle-down" id="sendTestCaretIcon"></i>
                        </button>
                        <div class="send-test-popover-dropdown" id="sendTestPopoverDropdown">
                            <div class="send-test-popover-header">
                                <i class="fa-solid fa-paper-plane"></i>
                                <span>Send Test Email</span>
                            </div>
                            <div class="send-test-popover-content">
                                <label for="testEmailRecipientInput" class="send-test-popover-label">Recipient Email Address:</label>
                                <div class="send-test-popover-input-group">
                                    <input type="email" id="testEmailRecipientInput" class="send-test-popover-input" placeholder="e.g. name@example.com" value="lavanya24.in@gmail.com" onkeydown="if(event.key==='Enter'){event.preventDefault();executeSendTestEmail();}">
                                    <button type="button" class="btn-send-test-submit" id="btnSubmitTestEmail" onclick="executeSendTestEmail()">
                                        <span>Send</span> <i class="fa-solid fa-arrow-right"></i>
                                    </button>
                                </div>
                                <div class="send-test-popover-hint">Live preview will be dispatched via SMTP to this address.</div>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn-compose-send-main" onclick="submitSendMainEmail()">
                        <span>Send</span> <i class="fa-solid fa-circle-arrow-right"></i>
                    </button>
                </div>
            </div>

            <!-- Modal Scrollable Body -->
            <div class="compose-modal-body">
                <!-- Row 1: From Name + Template -->
                <div class="compose-row-2col">
                    <div>
                        <label class="compose-label">From Name</label>
                        <input type="text" class="compose-input" name="name_from" id="composeFromName" value="StitchShe">
                        <div class="compose-hint">Example: My Website Name</div>
                    </div>
                    <div>
                        <label class="compose-label">Template</label>
                        <select class="compose-select" id="composeTemplateSelect" onchange="onComposeTemplateChange(this.value)">
                            <?php foreach ($allTemplates as $tpl): ?>
                                <option value="<?php echo (int)$tpl['email_id']; ?>">
                                    <?php echo htmlspecialchars($tpl['email_name'] . ' - ' . $tpl['email_subject']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="compose-hint">Optional: select a pre-made email template</div>
                    </div>
                </div>

                <!-- Row 2: From Email + Include Default Website Signature -->
                <div class="compose-row-2col">
                    <div>
                        <label class="compose-label">From Email</label>
                        <div class="compose-input-group">
                            <input type="text" class="compose-input" name="email_from" id="composeFromEmailPrefix" value="StitchShe" style="border-top-right-radius: 0; border-bottom-right-radius: 0;">
                            <span class="compose-addon">@</span>
                            <span class="compose-domain-box">stitchshe.directoryup.com</span>
                        </div>
                        <div class="compose-hint">Example: info@stitchshe.directoryup.com</div>
                        <div style="margin-top: 6px;">
                            <label class="compose-checkbox-label">
                                <input type="checkbox" name="use_reply_to" id="composeDiffReplyTo">
                                <span>Use Different Reply-To Address</span>
                            </label>
                        </div>
                    </div>
                    <div>
                        <label class="compose-label">Include Default Website Signature?</label>
                        <select class="compose-select" name="email_signature" id="composeSignatureSelect">
                            <option value="0" selected>None</option>
                            <option value="1">Website Signature</option>
                            <option value="2">My Admin Signature</option>
                        </select>
                    </div>
                </div>

                <!-- Row 3: Primary Recipients -->
                <div style="margin-bottom: 14px;">
                    <label class="compose-label">Primary Recipients</label>
                    <div class="compose-input-group">
                        <select name="send_individually" class="compose-recipients-type" id="composeRecipientType">
                            <option value="0" selected>All One Email</option>
                            <option value="1">One Per Recipient</option>
                        </select>
                        <input type="text" class="compose-input" name="email_recipients" id="composeRecipientInput" placeholder="comma separated list of recipients, hit ENTER, TAB or Comma to add every email address" style="border-radius: 0; flex: 1;">
                        <button type="button" class="compose-btn-cc" onclick="toggleCcBccFields()">+ CC/BCC <i class="fa-solid fa-angle-down" style="font-size: 10px;"></i></button>
                    </div>
                    <div class="compose-hint">Maximum of 5 primary recipients</div>
                    <div id="composeCcBccContainer" style="display: none; margin-top: 8px; gap: 8px; flex-direction: column;">
                        <input type="text" class="compose-input" name="email_cc" placeholder="CC recipients (comma separated)">
                        <input type="text" class="compose-input" name="email_bcc" placeholder="BCC recipients (comma separated)">
                    </div>
                </div>

                <!-- Row 4: Subject -->
                <div style="margin-bottom: 16px;">
                    <label class="compose-label">Subject</label>
                    <div class="compose-subject-wrap">
                        <input type="text" class="compose-input" name="email_subject" id="composeSubjectInput" value="%%%website_name%%% - Your Account is Activated!">
                        <button type="button" class="btn-subject-emoji-compose" onclick="insertComposeEmoji(' 😊 ')" title="Insert Emoji">
                            <i class="fa-regular fa-face-smile"></i>
                        </button>
                    </div>
                </div>

                <!-- Row 5: Content / Preview Tabs -->
                <div class="compose-tabs-wrap">
                    <button type="button" class="compose-tab-btn active" id="composeTabContentBtn" onclick="switchComposeTab('content')">Email Content</button>
                    <button type="button" class="compose-tab-btn" id="composeTabPreviewBtn" onclick="switchComposeTab('preview')">Preview Email</button>
                </div>

                <!-- Tab Pane 1: Email Content (WYSIWYG Editor) -->
                <div id="composeTabContentPane">
                    <div class="compose-editor-box">
                        <!-- Toolbar Row 1 -->
                        <div class="compose-toolbar">
                            <button type="button" class="tb-btn" onclick="execComposeCmd('undo')" title="Undo"><i class="fa-solid fa-rotate-left"></i></button>
                            <button type="button" class="tb-btn" onclick="execComposeCmd('redo')" title="Redo"><i class="fa-solid fa-rotate-right"></i></button>
                            <select class="tb-select" onchange="execComposeCmdVal('fontName', this.value); this.selectedIndex=0;" title="Font Family">
                                <option value="">Font Family</option>
                                <option value="Open Sans">Open Sans</option>
                                <option value="Arial">Arial</option>
                                <option value="Helvetica">Helvetica</option>
                                <option value="Georgia">Georgia</option>
                                <option value="Times New Roman">Times New Roman</option>
                            </select>
                            <button type="button" class="tb-btn" onclick="execComposeCmd('bold')" title="Bold"><strong>B</strong></button>
                            <button type="button" class="tb-btn" onclick="execComposeCmd('italic')" title="Italic"><em>I</em></button>
                            <button type="button" class="tb-btn" onclick="execComposeCmd('underline')" title="Underline"><u>U</u></button>
                            <button type="button" class="tb-btn" onclick="execComposeCmd('strikeThrough')" title="Strikethrough"><s>S</s></button>
                            <select class="tb-select" onchange="execComposeCmdVal('fontSize', this.value); this.selectedIndex=0;" title="Font Size">
                                <option value="">AA ▾</option>
                                <option value="1">10px</option>
                                <option value="2">12px</option>
                                <option value="3">14px</option>
                                <option value="4">16px</option>
                                <option value="5">18px</option>
                                <option value="6">24px</option>
                            </select>
                            <input type="color" onchange="execComposeCmdVal('foreColor', this.value)" title="Text Color" style="width: 24px; height: 24px; border: none; cursor: pointer; padding: 0; background: none;">
                            <button type="button" class="tb-btn" onclick="execComposeCmd('justifyLeft')" title="Align Left"><i class="fa-solid fa-align-left"></i></button>
                            <button type="button" class="tb-btn" onclick="execComposeCmd('justifyCenter')" title="Align Center"><i class="fa-solid fa-align-center"></i></button>
                            <button type="button" class="tb-btn" onclick="execComposeCmd('justifyRight')" title="Align Right"><i class="fa-solid fa-align-right"></i></button>
                            <button type="button" class="tb-btn" onclick="execComposeCmd('justifyFull')" title="Justify"><i class="fa-solid fa-align-justify"></i></button>
                            <button type="button" class="tb-btn" onclick="execComposeCmd('insertUnorderedList')" title="Bullet List"><i class="fa-solid fa-list-ul"></i></button>
                            <button type="button" class="tb-btn" onclick="execComposeCmd('insertOrderedList')" title="Numbered List"><i class="fa-solid fa-list-ol"></i></button>
                        </div>
                        <!-- Toolbar Row 2 -->
                        <div class="compose-toolbar" style="border-top: none; padding-top: 2px;">
                            <button type="button" class="tb-btn" onclick="insertComposeTable()" title="Insert Table"><i class="fa-solid fa-table"></i></button>
                            <button type="button" class="tb-btn" onclick="execComposeCmd('insertHorizontalRule')" title="Horizontal Line"><i class="fa-solid fa-minus"></i></button>
                            <button type="button" class="tb-btn" onclick="insertComposeLink()" title="Insert Link"><i class="fa-solid fa-link"></i></button>
                            <button type="button" class="tb-btn" onclick="insertComposeImage()" title="Insert Image"><i class="fa-regular fa-image"></i></button>
                            <button type="button" class="tb-btn" onclick="insertComposeEmoji(' 😊 ')" title="Emoji"><i class="fa-regular fa-face-smile"></i></button>
                            <button type="button" class="tb-btn" onclick="execComposeCmd('insertText', ' ⭐ ')" title="Star"><i class="fa-regular fa-star"></i></button>
                            <button type="button" class="tb-btn" onclick="toggleComposeCodeView()" title="Code View">&lt; &gt;</button>
                            <button type="button" class="tb-btn btn-variables-compose" onclick="toggleComposeVariables(event)" title="Insert Variables">
                                <span>{ } Variables</span>
                            </button>
                        </div>

                        <!-- Editable Area -->
                        <div class="compose-editable-area" id="composeEditableArea" contenteditable="true" oninput="updateComposeCharCount()">
                            <!-- Template Content Populated Here Dynamically -->
                        </div>

                        <!-- Character Counter Footer -->
                        <div class="compose-editor-footer">
                            <span id="composeCharCount">Characters : 463</span>
                        </div>
                    </div>
                </div>

                <!-- Tab Pane 2: Preview Email (Rendered View) -->
                <div id="composeTabPreviewPane" style="display: none;">
                    <div style="border: 1px solid #cbd5e1; border-radius: 0 4px 4px 4px; padding: 20px; background: #ffffff;">
                        <div style="border-bottom: 1px solid #e2e8f0; padding-bottom: 12px; margin-bottom: 16px;">
                            <div style="font-size: 11px; color: #64748b;">Subject:</div>
                            <div id="composePreviewSubject" style="font-weight: 700; font-size: 14px; color: #0f172a;"></div>
                            <div style="font-size: 11px; color: #64748b; margin-top: 6px;">From: <span id="composePreviewFrom" style="color: #334155; font-weight: 600;">StitchShe &lt;stitchshe@stitchshe.directoryup.com&gt;</span></div>
                        </div>
                        <div id="composePreviewBody" style="font-size: 13.5px; line-height: 1.6; color: #334155;"></div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer (Exact Match to Screenshot 3) -->
            <div class="compose-modal-footer">
                <button type="button" class="btn-compose-cancel" onclick="closeComposeEmailModal()">Cancel</button>
                <button type="button" class="btn-compose-send-bottom" onclick="submitSendMainEmail()">
                    <span>Send</span> <i class="fa-solid fa-circle-arrow-right"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div class="toast-notification success" id="toastBox">
        <i class="fa-solid fa-circle-check"></i>
        <span id="toastMessage">Action completed successfully!</span>
    </div>

    <!-- =========================================================
         JAVASCRIPT ENGINE
         ========================================================= -->
    <script>
        // Real-time Clock display
        function updateLiveClock() {
            const clockEl = document.getElementById('liveClockDisplay');
            if (!clockEl) return;
            const now = new Date();
            const days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            
            const dayName = days[now.getDay()];
            const monthName = months[now.getMonth()];
            const dayNum = now.getDate();
            const year = now.getFullYear();
            
            let hours = now.getHours();
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            const ampm = hours >= 12 ? 'pm' : 'am';
            hours = hours % 12;
            hours = hours ? hours : 12;
            
            clockEl.textContent = `${dayName}, ${monthName} ${dayNum} ${year} ${hours}:${minutes}:${seconds} ${ampm} UTC+05:30`;
        }
        setInterval(updateLiveClock, 1000);
        updateLiveClock();

        // Refresh Live Site Animation
        const refreshLiveBtn = document.getElementById('refreshLiveBtn');
        const refreshIcon = document.getElementById('refreshIcon');
        if (refreshLiveBtn && refreshIcon) {
            refreshLiveBtn.addEventListener('click', function() {
                refreshIcon.classList.add('spinning');
                showToast('Synchronizing cache and refreshing live site...');
                setTimeout(() => {
                    refreshIcon.classList.remove('spinning');
                    showToast('Live site cache refreshed successfully!');
                }, 1000);
            });
        }

        // Topbar Dropdowns
        const quickCreateBtn = document.getElementById('quickCreateBtn');
        const quickCreateMenu = document.getElementById('quickCreateMenu');
        const myAccountBtn = document.getElementById('myAccountBtn');
        const myAccountMenu = document.getElementById('myAccountMenu');

        if (quickCreateBtn && quickCreateMenu) {
            quickCreateBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                closeAllDropdowns();
                quickCreateMenu.classList.toggle('active');
            });
        }

        if (myAccountBtn && myAccountMenu) {
            myAccountBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                closeAllDropdowns();
                myAccountMenu.classList.toggle('active');
            });
        }

        function closeAllDropdowns() {
            document.querySelectorAll('.dropdown-menu-custom').forEach(menu => {
                menu.classList.remove('active');
                menu.classList.remove('show');
            });
            document.querySelectorAll('.dropdown-relative.open').forEach(el => el.classList.remove('open'));
            document.querySelectorAll('.template-card.dropdown-open, .template-card.dropdown-active').forEach(card => {
                card.classList.remove('dropdown-open');
                card.classList.remove('dropdown-active');
                card.style.zIndex = '';
            });
            const varMenu = document.getElementById('variablesPopupMenu');
            if (varMenu) varMenu.classList.remove('active');
            const compVarMenu = document.getElementById('composeVariablesMenu');
            if (compVarMenu) compVarMenu.classList.remove('active');
            const testPop = document.getElementById('sendTestPopoverDropdown');
            if (testPop) testPop.classList.remove('active');
            const caret = document.getElementById('sendTestCaretIcon');
            if (caret) caret.className = 'fa-solid fa-angle-down';
        }

        document.addEventListener('click', function(e) {
            if (e.target && (
                e.target.closest('.dropdown-menu-custom') || 
                e.target.closest('.btn-card-actions') || 
                e.target.closest('#variablesPopupMenu') || 
                e.target.closest('#variablesSelectBtn') ||
                e.target.closest('.send-test-dropdown-wrapper')
            )) {
                return;
            }
            closeAllDropdowns();
        });

        const composeModalOverlay = document.getElementById('composeEmailModalOverlay');
        if (composeModalOverlay) {
            composeModalOverlay.addEventListener('click', function(e) {
                if (e.target === composeModalOverlay) {
                    closeComposeEmailModal();
                }
            });
        }

        const previewModalOverlay = document.getElementById('previewModalOverlay');
        if (previewModalOverlay) {
            previewModalOverlay.addEventListener('click', function(e) {
                if (e.target === previewModalOverlay) {
                    closePreviewModal();
                }
            });
        }

        // Card Actions Dropdown
        function toggleCardActions(btn, event) {
            if (event) {
                event.stopPropagation();
                event.preventDefault();
            }
            const parent = btn.closest('.dropdown-relative');
            const menu = parent ? parent.querySelector('.dropdown-menu-custom') : null;
            if (!menu) return;

            const isOpen = menu.classList.contains('active') || menu.classList.contains('show') || parent.classList.contains('open');
            closeAllDropdowns();

            if (!isOpen) {
                menu.classList.add('active');
                menu.classList.add('show');
                parent.classList.add('open');
                const card = btn.closest('.template-card');
                if (card) {
                    card.classList.add('dropdown-open');
                    card.classList.add('dropdown-active');
                    card.style.zIndex = '500';
                }
            }
        }

        // Tabs Switching
        function switchTab(tabType, event) {
            if (event) {
                event.preventDefault();
            }
            const premadeBtn = document.getElementById('tabPremadeBtn');
            const customBtn = document.getElementById('tabCustomBtn');
            const premadePanel = document.getElementById('premadeTabPanel');
            const customPanel = document.getElementById('customTabPanel');

            if (premadeBtn) premadeBtn.classList.remove('active');
            if (customBtn) customBtn.classList.remove('active');

            [premadePanel, customPanel].forEach(panel => {
                if (panel) {
                    panel.classList.remove('active');
                    panel.classList.remove('show');
                    panel.style.setProperty('display', 'none', 'important');
                }
            });

            let activeBtn = premadeBtn;
            let activePanel = premadePanel;

            if (tabType === 'custom') {
                activeBtn = customBtn;
                activePanel = customPanel;
            } else {
                activeBtn = premadeBtn;
                activePanel = premadePanel;
            }

            if (activeBtn) activeBtn.classList.add('active');
            if (activePanel) {
                activePanel.classList.add('active');
                activePanel.classList.add('show');
                activePanel.style.setProperty('display', 'block', 'important');
            }

            updateCounters();
            filterTemplates();
        }

        // Live Filtering
        const filterKeywordInput = document.getElementById('filterKeywordInput');
        const filterCategorySelect = document.getElementById('filterCategorySelect');

        if (filterKeywordInput) filterKeywordInput.addEventListener('input', filterTemplates);
        if (filterCategorySelect) filterCategorySelect.addEventListener('change', filterTemplates);

        function filterTemplates() {
            const query = (filterKeywordInput.value || '').trim().toLowerCase();
            const category = filterCategorySelect.value;
            const activePanel = document.querySelector('.tab-panel.active');
            if (!activePanel) return;

            const cards = activePanel.querySelectorAll('.template-card');
            cards.forEach(card => {
                const cardCategory = card.getAttribute('data-category') || '';
                const cardName = card.getAttribute('data-name') || '';
                const cardId = card.getAttribute('data-id') || '';
                const cardText = card.textContent.toLowerCase();

                const matchesCategory = (category === 'ALL' || cardCategory.toLowerCase() === category.toLowerCase());
                const matchesKeyword = !query || cardText.includes(query) || cardName.toLowerCase().includes(query) || cardId.includes(query);

                if (matchesCategory && matchesKeyword) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // =========================================================
        // VIEW SWITCHING: LIST VIEW <---> NEW / EDIT EDITOR VIEW
        // =========================================================
        function openNewTemplateEditor() {
            closeAllDropdowns();
            document.getElementById('templateListView').style.display = 'none';
            document.getElementById('templateEditorView').style.display = 'block';
            
            // Reset editor fields
            document.getElementById('editorTemplateId').value = '';
            const customFlagEl = document.getElementById('editorCustomizingPremade');
            if (customFlagEl) customFlagEl.value = '0';
            const sourceIdEl = document.getElementById('editorSourceTemplateId');
            if (sourceIdEl) sourceIdEl.value = '';

            document.getElementById('editorSubjectLine').value = '';
            document.getElementById('editorTemplateName').value = '';
            document.getElementById('editorTemplateCategory').value = '0';
            if (document.getElementById('editorIncludeSignature')) {
                document.getElementById('editorIncludeSignature').value = '0';
            }
            if (document.getElementById('editorIncludeDefaultLogo')) {
                document.getElementById('editorIncludeDefaultLogo').value = '0';
            }
            if (document.getElementById('editorIncludeUnsubscribe')) {
                document.getElementById('editorIncludeUnsubscribe').value = '1';
            }
            document.getElementById('richEditorArea').innerHTML = '';
            updateCharCount();

            // Update URL without refresh
            history.pushState({ action: 'add' }, '', 'emailTemplates.php?action=add');
            document.getElementById('editorSubjectLine').focus();
        }

        function goBackToList() {
            closeAllDropdowns();
            document.getElementById('templateEditorView').style.display = 'none';
            document.getElementById('templateListView').style.display = 'block';

            // Reset customize flags
            const customFlagEl = document.getElementById('editorCustomizingPremade');
            if (customFlagEl) customFlagEl.value = '0';
            const sourceIdEl = document.getElementById('editorSourceTemplateId');
            if (sourceIdEl) sourceIdEl.value = '';
            document.getElementById('editorTemplateId').value = '';

            history.pushState({}, '', 'emailTemplates.php');
        }

        window.addEventListener('popstate', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const act = urlParams.get('action');
            if (act === 'add' || act === 'edit' || act === 'customize') {
                document.getElementById('templateListView').style.display = 'none';
                document.getElementById('templateEditorView').style.display = 'block';
            } else {
                document.getElementById('templateEditorView').style.display = 'none';
                document.getElementById('templateListView').style.display = 'block';
            }
        });

        // Auto-format Template Name (lowercase and hyphens)
        const editorTemplateName = document.getElementById('editorTemplateName');
        if (editorTemplateName) {
            editorTemplateName.addEventListener('input', function() {
                this.value = this.value.toLowerCase().replace(/[^a-z0-9-]/g, '-').replace(/-+/g, '-');
            });
        }

        // Rich Text Area Character Counter
        const richEditorArea = document.getElementById('richEditorArea');
        const editorCharCount = document.getElementById('editorCharCount');

        if (richEditorArea) {
            richEditorArea.addEventListener('input', updateCharCount);
            richEditorArea.addEventListener('keyup', updateCharCount);
        }

        function updateCharCount() {
            if (!richEditorArea || !editorCharCount) return;
            const text = richEditorArea.innerText || '';
            editorCharCount.textContent = text.length;
        }

        // Formatting Commands
        function execCmd(command) {
            document.execCommand(command, false, null);
            richEditorArea.focus();
            updateCharCount();
        }

        function execCmdVal(command, value) {
            if (value) {
                document.execCommand(command, false, value);
            }
            richEditorArea.focus();
            updateCharCount();
        }

        function promptColor() {
            const color = prompt('Enter a color name or HEX (e.g. #0284c7, red):', '#0284c7');
            if (color) execCmdVal('foreColor', color);
        }

        function promptInsertLink() {
            const url = prompt('Enter the link URL:', 'https://');
            if (url) execCmdVal('createLink', url);
        }

        function promptInsertImage() {
            const url = prompt('Enter the image URL:', 'https://placehold.co/600x200');
            if (url) execCmdVal('insertImage', url);
        }

        function insertTable() {
            const html = `
                <table style="width: 100%; border-collapse: collapse; margin: 12px 0;">
                    <tr>
                        <td style="border: 1px solid #cbd5e1; padding: 8px;">Column 1</td>
                        <td style="border: 1px solid #cbd5e1; padding: 8px;">Column 2</td>
                    </tr>
                    <tr>
                        <td style="border: 1px solid #cbd5e1; padding: 8px;">Data A</td>
                        <td style="border: 1px solid #cbd5e1; padding: 8px;">Data B</td>
                    </tr>
                </table>
            `;
            insertEditorContent(html);
        }

        function toggleCodeView() {
            const isHtml = richEditorArea.getAttribute('data-mode') === 'html';
            if (!isHtml) {
                richEditorArea.setAttribute('data-mode', 'html');
                richEditorArea.textContent = richEditorArea.innerHTML;
                showToast('HTML Code View enabled');
            } else {
                richEditorArea.removeAttribute('data-mode');
                richEditorArea.innerHTML = richEditorArea.textContent;
                showToast('Visual Editor enabled');
            }
        }

        function insertEditorContent(html) {
            richEditorArea.focus();
            document.execCommand('insertHTML', false, html);
            updateCharCount();
        }

        function insertEmojiToSubject(emoji) {
            const subject = document.getElementById('editorSubjectLine');
            subject.value += emoji;
            subject.focus();
        }

        // Variables Dropdown
        function toggleVariablesMenu(e) {
            e.stopPropagation();
            const menu = document.getElementById('variablesPopupMenu');
            menu.classList.toggle('active');
        }

        function insertVariable(variableTag) {
            closeAllDropdowns();
            insertEditorContent(` <span class="preview-variable" style="background:#e0f2fe; color:#0369a1; padding:2px 4px; border-radius:3px; font-family:monospace;">${variableTag}</span> `);
        }

        // Draggable Content Blocks Click / Drag Insert
        function insertContentBlock(blockType) {
            let html = '';
            if (blockType === 'image-right') {
                html = `
                    <table style="width: 100%; border-collapse: collapse; margin: 16px 0;">
                        <tr>
                            <td style="vertical-align: top; padding-right: 16px;">
                                <h3 style="color: #0284c7; margin-bottom: 8px;">Exclusive Tailoring Services for %%%first_name%%%</h3>
                                <p style="color: #475569; line-height: 1.5;">Discover verified master tailors and boutiques nearby. Update your preferences today to receive tailor-made offers tailored specifically for you.</p>
                            </td>
                            <td style="width: 140px; vertical-align: top;">
                                <img src="https://placehold.co/140x100/e2e8f0/64748b?text=Preview+Image" style="width: 140px; border-radius: 4px; border: 1px solid #cbd5e1;" alt="Image">
                            </td>
                        </tr>
                    </table>
                `;
            } else if (blockType === 'image-left') {
                html = `
                    <table style="width: 100%; border-collapse: collapse; margin: 16px 0;">
                        <tr>
                            <td style="width: 140px; vertical-align: top; padding-right: 16px;">
                                <img src="https://placehold.co/140x100/e2e8f0/64748b?text=Preview+Image" style="width: 140px; border-radius: 4px; border: 1px solid #cbd5e1;" alt="Image">
                            </td>
                            <td style="vertical-align: top;">
                                <h3 style="color: #0284c7; margin-bottom: 8px;">Featured Directory Collection</h3>
                                <p style="color: #475569; line-height: 1.5;">Connect with trusted fashion designers across your city. Increase exposure and get direct inquiries right into your inbox.</p>
                            </td>
                        </tr>
                    </table>
                `;
            } else if (blockType === 'button-cta') {
                html = `
                    <div style="text-align: center; margin: 18px 0;">
                        <a href="%%%login_url%%%" style="background-color: #22c55e; color: #ffffff; text-decoration: none; padding: 10px 24px; border-radius: 20px; font-weight: bold; font-size: 13px; display: inline-block;">
                            Click to Accept Invitation &gt;
                        </a>
                    </div>
                `;
            }
            insertEditorContent(html);
            showToast(`Inserted block: ${blockType}`);
        }

        // Dynamic templates cache mapped from database
        window.templatesData = <?php echo json_encode($templatesDataMap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?> || {};
        // Dynamic website email signature HTML
        window.websiteSignatureHtml = <?php echo json_encode(getDynamicWebsiteEmailSignature($pdo), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?> || '';

        // Fetch fresh email templates from API
        function fetchTemplatesFromApi(callback) {
            fetch('api-email-templates.php?action=get_templates')
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success' && Array.isArray(data.templates)) {
                        window.templatesData = {};
                        data.templates.forEach(t => {
                            window.templatesData[t.email_id] = t;
                        });
                        if (typeof callback === 'function') callback(data);
                    }
                })
                .catch(err => console.error('Error fetching templates from API:', err));
        }

        // SAVE TEMPLATE FROM EDITOR (Connected to Backend API)
        function saveTemplateFromEditor() {
            const isCustomizingPremade = (document.getElementById('editorCustomizingPremade')?.value === '1');
            const sourceId = document.getElementById('editorSourceTemplateId')?.value || '';
            let templateId = document.getElementById('editorTemplateId').value;

            // When customizing a pre-made template, force templateId to 0 so a brand new custom record is saved
            if (isCustomizingPremade) {
                templateId = '';
            }

            const subject = document.getElementById('editorSubjectLine').value.trim();
            const name = document.getElementById('editorTemplateName').value.trim();
            const categorySelect = document.getElementById('editorTemplateCategory');
            const categoryId = categorySelect ? categorySelect.value : 0;
            const signature = document.getElementById('editorIncludeSignature') ? document.getElementById('editorIncludeSignature').value : 0;
            const notemplate = document.getElementById('editorIncludeDefaultLogo') ? document.getElementById('editorIncludeDefaultLogo').value : 0;
            const unsubscribeLink = document.getElementById('editorIncludeUnsubscribe') ? document.getElementById('editorIncludeUnsubscribe').value : 1;
            const content = richEditorArea.innerHTML.trim();

            if (!subject) {
                alert('Please enter an Email Subject Line.');
                document.getElementById('editorSubjectLine').focus();
                return;
            }

            if (!name) {
                alert('Please enter a Template # Name (e.g. member-welcome).');
                document.getElementById('editorTemplateName').focus();
                return;
            }

            const saveBtn = document.querySelector('.btn-save-template-primary');
            const origHtml = saveBtn ? saveBtn.innerHTML : '';
            if (saveBtn) {
                saveBtn.disabled = true;
                saveBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
            }

            const isNewTemplate = (!templateId || parseInt(templateId, 10) <= 0 || isCustomizingPremade);
            const isCustom = 1; // All templates created or saved from editor are Custom Templates
            const payload = {
                email_id: templateId ? parseInt(templateId, 10) : 0,
                is_custom: 1,
                is_new_template: isNewTemplate ? 1 : 0,
                is_customizing_premade: isCustomizingPremade ? 1 : 0,
                source_template_id: sourceId ? parseInt(sourceId, 10) : 0,
                email_type: 'custom',
                email_name: name,
                email_subject: subject,
                email_body: content,
                category_id: categoryId,
                signature: signature,
                notemplate: notemplate,
                unsubscribe_link: unsubscribeLink
            };

            fetch('api-email-templates.php?action=save_template', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = origHtml;
                }

                if (data.status === 'success' && data.template) {
                    const savedTpl = data.template;
                    const newCardId = savedTpl.email_id;
                    const categoryName = savedTpl.category_name || (savedTpl.category_id == 16 ? 'Newsletter Emails' : (savedTpl.is_custom ? 'My Saved Templates' : 'System Email'));
                    
                    // Update cache
                    window.templatesData[newCardId] = savedTpl;

                    // If updating an existing template, remove old card from either grid
                    if (!isCustomizingPremade && templateId) {
                        const existingCard = document.querySelector(`.template-card[data-id="${templateId}"]`);
                        if (existingCard) {
                            existingCard.remove();
                        }
                    }

                    // Create card element
                    const cardEl = document.createElement('div');
                    cardEl.className = 'template-card';
                    cardEl.setAttribute('data-category', categoryName);
                    cardEl.setAttribute('data-id', newCardId);
                    cardEl.setAttribute('data-name', savedTpl.email_name);
                    cardEl.setAttribute('data-is-custom', savedTpl.is_custom ? '1' : '0');
                    cardEl.setAttribute('data-signature', (savedTpl.signature && savedTpl.signature != '0') ? '1' : '0');
                    cardEl.setAttribute('data-unsubscribe-link', (savedTpl.unsubscribe_link && savedTpl.unsubscribe_link != '0') ? '1' : '0');

                    cardEl.innerHTML = `
                        <div class="card-header-navy">
                            <div class="card-header-info">
                                <div class="card-category-tag">${escapeHtml(categoryName)}</div>
                                <div class="card-title-id">ID: #${newCardId} - ${escapeHtml(savedTpl.email_name)}</div>
                            </div>
                            <div class="dropdown-relative">
                                <button type="button" class="btn-card-actions" onclick="toggleCardActions(this, event)">
                                    <span>Actions</span> <i class="fa-solid fa-caret-down"></i>
                                </button>
                                <div class="dropdown-menu-custom">
                                    <a href="javascript:void(0)" onclick="previewTemplate(this); return false;">Preview</a>
                                    <a href="javascript:void(0)" onclick="sendTestEmail(this); return false;">Send Test</a>
                                    <a href="javascript:void(0)" onclick="editInEditor(this, ${newCardId}); return false;">Edit</a>
                                    <a href="javascript:void(0)" onclick="cloneTemplate(this, ${newCardId}); return false;">Clone</a>
                                    <a href="javascript:void(0)" onclick="deleteCard(this, ${newCardId}); return false;">Delete</a>
                                </div>
                            </div>
                        </div>
                        <div class="card-subject-row" title="${escapeHtml(savedTpl.email_subject)}">
                            <i class="fa-solid fa-envelope"></i>
                            <span>${escapeHtml(savedTpl.email_subject)}</span>
                        </div>
                        <div class="card-preview-viewport">
                            ${savedTpl.email_body || '<p>Template content configured by administrator.</p>'}
                        </div>
                        <div class="card-footer-desc">
                            ${savedTpl.is_custom ? 'Custom email template saved for ' : 'Email template for '}${escapeHtml(categoryName)}.
                        </div>
                    `;

                    // Newly created or edited templates are saved and displayed only under Custom Templates grid
                    const targetGridId = 'customCardsGrid';
                    const grid = document.getElementById(targetGridId);
                    if (grid) {
                        const emptyMsg = grid.querySelector('.no-templates-msg');
                        if (emptyMsg) emptyMsg.remove();
                        grid.prepend(cardEl);
                    }

                    // Update compose modal dropdown option
                    const composeSelect = document.getElementById('composeTemplateSelect');
                    if (composeSelect) {
                        let opt = composeSelect.querySelector(`option[value="${newCardId}"]`);
                        if (!opt) {
                            opt = document.createElement('option');
                            opt.value = newCardId;
                            composeSelect.appendChild(opt);
                        }
                        opt.textContent = `${savedTpl.email_name} - ${savedTpl.email_subject}`;
                    }

                    // Reset customizing flags
                    const customFlagEl = document.getElementById('editorCustomizingPremade');
                    if (customFlagEl) customFlagEl.value = '0';
                    const sourceIdEl = document.getElementById('editorSourceTemplateId');
                    if (sourceIdEl) sourceIdEl.value = '';
                    document.getElementById('editorTemplateId').value = '';

                    // Update tab counters dynamically
                    updateCounters();

                    // Return to list view and switch to Custom Templates tab
                    goBackToList();
                    switchTab('custom');

                    showToast(data.message || `Template "ID: #${newCardId} - ${savedTpl.email_name}" saved successfully!`);
                } else {
                    alert('Error saving template: ' + (data.message || 'Unknown error occurred.'));
                }
            })
            .catch(err => {
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = origHtml;
                }
                alert('Connection error while saving template: ' + err.message);
            });
        }

        // Customize a pre-made template: opens editor with existing content loaded, sets flags for saving a separate custom copy
        function customizePremadeTemplate(triggerOrId, idParam) {
            closeAllDropdowns();

            let id = null;
            let card = null;
            if (triggerOrId instanceof HTMLElement) {
                card = triggerOrId.closest('.template-card');
                id = idParam || (card ? card.getAttribute('data-id') : null);
            } else if (typeof triggerOrId === 'number' || (typeof triggerOrId === 'string' && !isNaN(triggerOrId))) {
                id = triggerOrId;
                card = document.querySelector(`.template-card[data-id="${id}"]`);
            } else if (idParam) {
                id = idParam;
                card = document.querySelector(`.template-card[data-id="${id}"]`);
            }

            if (!id) {
                showToast('Template ID not found');
                return;
            }

            const tpl = (window.templatesData && window.templatesData[id]) ? window.templatesData[id] : null;

            openNewTemplateEditor();

            // Explicitly mark that we are customizing a pre-made template
            const customFlagEl = document.getElementById('editorCustomizingPremade');
            if (customFlagEl) customFlagEl.value = '1';
            const sourceIdEl = document.getElementById('editorSourceTemplateId');
            if (sourceIdEl) sourceIdEl.value = String(id);

            // Clear editorTemplateId so saving creates a separate new custom copy instead of overwriting the premade template
            document.getElementById('editorTemplateId').value = '';

            let baseName = tpl ? tpl.email_name : (card ? card.getAttribute('data-name') : '');
            let subject = tpl ? tpl.email_subject : (card ? (card.querySelector('.card-subject-row span')?.textContent || '') : '');
            let category = tpl ? (tpl.category_name || tpl.category_id) : (card ? card.getAttribute('data-category') : 'My Saved Templates');

            // Suggest a custom name to prevent duplicate BD template name collision
            let suggestedName = baseName;
            if (suggestedName && !suggestedName.includes('-custom') && !suggestedName.includes('-copy')) {
                suggestedName = suggestedName + '-custom';
            }

            document.getElementById('editorSubjectLine').value = subject || '';
            document.getElementById('editorTemplateName').value = suggestedName || '';

            const catSelect = document.getElementById('editorTemplateCategory');
            if (catSelect) {
                let found = false;
                for (let i = 0; i < catSelect.options.length; i++) {
                    if (catSelect.options[i].text.toLowerCase() === (String(category) || '').toLowerCase() || catSelect.options[i].value == category) {
                        catSelect.selectedIndex = i;
                        found = true;
                        break;
                    }
                }
                if (!found && catSelect.options.length > 0) catSelect.selectedIndex = 0;
            }

            let bodyContent = '';
            if (tpl) {
                bodyContent = tpl.email_body || '';
                if (document.getElementById('editorIncludeSignature')) {
                    document.getElementById('editorIncludeSignature').value = (tpl.signature == 1 || tpl.signature === '1') ? '1' : '0';
                }
                if (document.getElementById('editorIncludeDefaultLogo')) {
                    document.getElementById('editorIncludeDefaultLogo').value = tpl.notemplate || '0';
                }
                if (document.getElementById('editorIncludeUnsubscribe')) {
                    document.getElementById('editorIncludeUnsubscribe').value = (tpl.unsubscribe_link !== undefined) ? tpl.unsubscribe_link : '1';
                }
            } else if (card) {
                const vp = card.querySelector('.card-preview-viewport');
                if (vp) bodyContent = vp.innerHTML;
                if (document.getElementById('editorIncludeSignature')) {
                    document.getElementById('editorIncludeSignature').value = (card.getAttribute('data-signature') === '1') ? '1' : '0';
                }
                if (document.getElementById('editorIncludeUnsubscribe')) {
                    const cardUnsub = card.getAttribute('data-unsubscribe-link');
                    document.getElementById('editorIncludeUnsubscribe').value = (cardUnsub !== null && cardUnsub !== undefined) ? cardUnsub : '1';
                }
            }

            richEditorArea.innerHTML = bodyContent || '';
            updateCharCount();
            history.pushState({ action: 'customize', id: id }, '', `emailTemplates.php?action=customize&id=${id}`);
        }

        // Edit Card in Editor with dynamic database content
        function editInEditor(triggerOrId, idParam, legacyCat, legacySub) {
            let id = null;
            let card = null;
            if (triggerOrId instanceof HTMLElement) {
                card = triggerOrId.closest('.template-card');
                id = idParam || (card ? card.getAttribute('data-id') : null);
            } else if (typeof triggerOrId === 'number' || (typeof triggerOrId === 'string' && !isNaN(triggerOrId))) {
                id = triggerOrId;
                card = document.querySelector(`.template-card[data-id="${id}"]`);
            } else if (idParam) {
                id = idParam;
            }

            const tpl = (window.templatesData && id && window.templatesData[id]) ? window.templatesData[id] : null;
            const isCustom = tpl ? (tpl.is_custom == 1 || tpl.email_type === 'custom') : (card ? card.getAttribute('data-is-custom') === '1' : false);

            // If this is a pre-made template, clicking customize/edit must customize as new copy
            if (!isCustom) {
                customizePremadeTemplate(triggerOrId, idParam, legacyCat, legacySub);
                return;
            }

            closeAllDropdowns();
            openNewTemplateEditor();

            const customFlagEl = document.getElementById('editorCustomizingPremade');
            if (customFlagEl) customFlagEl.value = '0';
            const sourceIdEl = document.getElementById('editorSourceTemplateId');
            if (sourceIdEl) sourceIdEl.value = '';

            document.getElementById('editorTemplateId').value = id || '';

            let name = tpl ? tpl.email_name : (card ? card.getAttribute('data-name') : (typeof triggerOrId === 'string' && isNaN(triggerOrId) ? triggerOrId : ''));
            let subject = tpl ? tpl.email_subject : (card ? (card.querySelector('.card-subject-row span')?.textContent || '') : (legacySub || ''));
            let category = tpl ? (tpl.category_name || tpl.category_id) : (card ? card.getAttribute('data-category') : (legacyCat || 'My Saved Templates'));

            document.getElementById('editorSubjectLine').value = subject || '';
            document.getElementById('editorTemplateName').value = name || '';

            const catSelect = document.getElementById('editorTemplateCategory');
            if (catSelect) {
                let found = false;
                for (let i = 0; i < catSelect.options.length; i++) {
                    if (catSelect.options[i].text.toLowerCase() === (String(category) || '').toLowerCase() || catSelect.options[i].value == category) {
                        catSelect.selectedIndex = i;
                        found = true;
                        break;
                    }
                }
                if (!found && catSelect.options.length > 0) catSelect.selectedIndex = 0;
            }

            // Retrieve actual body content from dynamic template record
            let bodyContent = '';
            if (tpl) {
                bodyContent = tpl.email_body || '';
                if (document.getElementById('editorIncludeSignature')) {
                    document.getElementById('editorIncludeSignature').value = (tpl.signature == 1 || tpl.signature === '1') ? '1' : '0';
                }
                if (document.getElementById('editorIncludeDefaultLogo')) {
                    document.getElementById('editorIncludeDefaultLogo').value = tpl.notemplate || '0';
                }
                if (document.getElementById('editorIncludeUnsubscribe')) {
                    document.getElementById('editorIncludeUnsubscribe').value = (tpl.unsubscribe_link !== undefined) ? tpl.unsubscribe_link : '1';
                }
            } else if (card) {
                const vp = card.querySelector('.card-preview-viewport');
                if (vp) bodyContent = vp.innerHTML;
                if (document.getElementById('editorIncludeSignature')) {
                    document.getElementById('editorIncludeSignature').value = (card.getAttribute('data-signature') === '1') ? '1' : '0';
                }
                if (document.getElementById('editorIncludeUnsubscribe')) {
                    const cardUnsub = card.getAttribute('data-unsubscribe-link');
                    document.getElementById('editorIncludeUnsubscribe').value = (cardUnsub !== null && cardUnsub !== undefined) ? cardUnsub : '1';
                }
            }

            richEditorArea.innerHTML = bodyContent || `
                <div class="preview-heading-blue" style="color: #0284c7; font-weight: bold; margin-bottom: 6px;">Welcome to %%%website_name%%%!</div>
                <p>Hello %First_name%,</p>
                <p>Your directory profile is now active. Log in at %%%login_url%%% to expand your boutique visibility.</p>
            `;
            updateCharCount();
            history.pushState({ action: 'edit', id: id }, '', `emailTemplates.php?action=edit&id=${id || ''}`);
        }

        // BD Butler AI Assistant
        function openBdButlerModal() {
            document.getElementById('bdButlerModalOverlay').classList.add('active');
        }
        function closeBdButlerModal() {
            document.getElementById('bdButlerModalOverlay').classList.remove('active');
        }

        function generateWithButler(type) {
            let subject = '';
            let content = '';

            if (type === 'welcome') {
                subject = 'Welcome to %%%website_name%%% - Your Directory Profile is Active!';
                content = `
                    <div style="font-size: 15px; font-weight: bold; color: #0284c7; margin-bottom: 8px;">Welcome to the %%%website_name%%% Family!</div>
                    <p>Dear %First_name%,</p>
                    <p>Thank you for joining <strong>%%%website_name%%%</strong>. Your profile has been reviewed and successfully activated in our directory network.</p>
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; padding: 10px; margin: 12px 0;">
                        <strong>Your Log In Details:</strong><br>
                        Email: <span class="preview-variable">%%%email%%%</span><br>
                        Directory Link: <a href="%%%login_url%%%" style="color: #0284c7;">%%%login_url%%%</a>
                    </div>
                    <p>Best regards,<br>The %%%website_name%%% Team</p>
                `;
            } else if (type === 'renewal') {
                subject = '%First_name%, Important: Renew your %%%website_name%%% listing';
                content = `
                    <div style="font-size: 15px; font-weight: bold; color: #e65100; margin-bottom: 8px;">Subscription Renewal Notice</div>
                    <p>Hello %First_name%,</p>
                    <p>Your <strong>%subscription_name%</strong> membership on %%%website_name%%% is scheduled to renew shortly. Ensure your payment information is up to date to maintain uninterrupted leads and search prominence.</p>
                `;
            } else if (type === 'lead') {
                subject = 'New Customer Lead Matched for %%%full_name%%%!';
                content = `
                    <div style="font-size: 15px; font-weight: bold; color: #16a34a; margin-bottom: 8px;">New Lead #%%%lead_id%%% Available</div>
                    <p>A new customer has requested tailoring assistance in your location:</p>
                    <div style="background: #f1f5f9; padding: 10px; border-radius: 4px; margin: 10px 0;">
                        <span class="preview-variable">%%%details%%%</span>
                    </div>
                `;
            } else {
                const customPrompt = document.getElementById('butlerCustomPrompt').value.trim() || 'Welcome tailoring email';
                subject = `Special Announcement from %%%website_name%%%`;
                content = `
                    <div style="font-size: 15px; font-weight: bold; color: #0284c7; margin-bottom: 8px;">Exclusive Update for %%%first_name%%%</div>
                    <p>Hello %First_name%,</p>
                    <p>Based on your interest in ${customPrompt}, we have introduced new directory features to showcase your boutique designs to thousands of prospective clients.</p>
                `;
            }

            document.getElementById('editorSubjectLine').value = subject;
            richEditorArea.innerHTML = content;
            updateCharCount();
            closeBdButlerModal();
            showToast('BD Butler generated email copy successfully!');
        }

        // =========================================================
        // PREVIEW MODAL CONTROLLER (DYNAMIC TEMPLATE RENDERING)
        // =========================================================
        function previewTemplate(trigger) {
            closeAllDropdowns();
            closeComposeEmailModal();

            let card = null;
            if (trigger instanceof HTMLElement) {
                card = trigger.closest('.template-card');
            } else if (typeof trigger === 'string') {
                const idMatch = trigger.match(/#?(\d+)/);
                if (idMatch) {
                    card = document.querySelector(`.template-card[data-id="${idMatch[1]}"]`);
                }
            }
            if (!card && window.event && window.event.target instanceof HTMLElement) {
                card = window.event.target.closest('.template-card');
            }
            if (!card) {
                const activeTab = document.querySelector('.tab-panel.active');
                if (activeTab) card = activeTab.querySelector('.template-card');
            }

            let cardId = card ? card.getAttribute('data-id') : '1';
            let tpl = (window.templatesData && window.templatesData[cardId]) ? window.templatesData[cardId] : null;

            let rawSubject = tpl ? tpl.email_subject : (card ? card.querySelector('.card-subject-row span')?.textContent : 'StitchShe Notification');
            let cleanSubject = (rawSubject || '').replace(/%%%website_name%%%/g, 'StitchShe').replace(/%website_name%/g, 'StitchShe');
            if (!cleanSubject.toLowerCase().includes('stitchshe')) {
                cleanSubject = 'StitchShe - ' + cleanSubject;
            }

            const headerEl = document.getElementById('previewModalHeaderSubject');
            if (headerEl) {
                headerEl.textContent = `Subject: ${cleanSubject}`;
            }

            const contentArea = document.getElementById('previewEmailContentArea');
            if (contentArea) {
                let rawBody = tpl ? tpl.email_body : (card ? card.querySelector('.card-preview-viewport')?.innerHTML : '');
                if (!rawBody) {
                    rawBody = getTemplateDefaultHtml(cardId);
                }
                
                // Replace variables for dynamic preview
                const dynamicBody = rawBody
                    .replace(/%%%website_name%%%/g, 'StitchShe')
                    .replace(/%website_name%/g, 'StitchShe')
                    .replace(/%%%login_url%%%/g, 'https://stitchshe.directoryup.com/login')
                    .replace(/%login_url%/g, 'https://stitchshe.directoryup.com/login')
                    .replace(/%%%protocol_website_url%%%/g, 'https://stitchshe.directoryup.com')
                    .replace(/%protocol_website_url%/g, 'https://stitchshe.directoryup.com')
                    .replace(/%%%email%%%/g, 'member@stitchshe.com')
                    .replace(/%email%/g, 'member@stitchshe.com')
                    .replace(/%%%first_name%%%/g, 'Valued Member')
                    .replace(/%First_name%/g, 'Valued Member')
                    .replace(/%first_name%/g, 'Valued Member')
                    .replace(/%%%full_name%%%/g, 'Boutique Designer')
                    .replace(/%full_name%/g, 'Boutique Designer')
                    .replace(/%%%lead_id%%%/g, '1042')
                    .replace(/%%%details%%%/g, 'Custom Bridal Couture Inquiry - New York')
                    .replace(/%%%subscription_name%%%/g, 'Premium Boutique Member');

                let hasSig = (tpl && (tpl.signature == 1 || tpl.signature === '1')) || 
                             (!tpl && card && card.getAttribute('data-signature') === '1');
                if (hasSig && window.websiteSignatureHtml) {
                    contentArea.innerHTML = dynamicBody + window.websiteSignatureHtml;
                } else {
                    contentArea.innerHTML = dynamicBody;
                }

                let hasUnsub = (tpl && (tpl.unsubscribe_link == 1 || tpl.unsubscribe_link === '1')) || 
                               (!tpl && card && card.getAttribute('data-unsubscribe-link') === '1');
                if (hasUnsub) {
                    const unsubUrl = 'https://stitchshe.directoryup.com/unsubscribe?email=member@stitchshe.com';
                    contentArea.innerHTML += '<p class="email-template-unsubscribe-link" style="margin: 20px 0 0; padding: 14px 0 0; text-align: center; border-top: 1px solid #e2e8f0; font-family: Helvetica, Arial, sans-serif;"><a style="font-size: 12px; color: #64748b; text-decoration: underline;" href="' + unsubUrl + '" target="_blank">Update Email Preferences</a></p>';
                }
            }

            // Adjust header logo alignment according to template settings (notemplate)
            const brandHeader = document.querySelector('.preview-brand-header');
            const hrDivider = document.querySelector('.preview-email-hr');
            const notemplateVal = tpl ? parseInt(tpl.notemplate, 10) : 0;
            if (brandHeader) {
                if (notemplateVal === 1 || notemplateVal === 4) {
                    brandHeader.style.display = 'none';
                    if (hrDivider) hrDivider.style.display = 'none';
                } else {
                    brandHeader.style.display = 'flex';
                    if (hrDivider) hrDivider.style.display = 'block';
                    if (notemplateVal === 2) {
                        brandHeader.style.justifyContent = 'center';
                    } else if (notemplateVal === 3) {
                        brandHeader.style.justifyContent = 'flex-end';
                    } else {
                        brandHeader.style.justifyContent = 'flex-start';
                    }
                }
            }

            const overlay = document.getElementById('previewModalOverlay');
            if (overlay) overlay.classList.add('active');
        }

        function closePreviewModal() {
            const overlay = document.getElementById('previewModalOverlay');
            if (overlay) overlay.classList.remove('active');
        }

        // =========================================================
        // COMPOSE EMAIL / SEND TEST MODAL CONTROLLER (DYNAMIC)
        // =========================================================
        function sendTestEmail(trigger) {
            closeAllDropdowns();
            closePreviewModal();

            let card = null;
            if (trigger instanceof HTMLElement) {
                card = trigger.closest('.template-card');
            }
            if (!card && window.event && window.event.target instanceof HTMLElement) {
                card = window.event.target.closest('.template-card');
            }
            if (!card) {
                const activeTab = document.querySelector('.tab-panel.active');
                if (activeTab) {
                    card = activeTab.querySelector('.template-card');
                }
            }
            openComposeEmailModal(card);
        }

        function openComposeEmailModal(card) {
            const overlay = document.getElementById('composeEmailModalOverlay');
            if (!overlay) return;

            let templateId = '1';
            let subject = '%%%website_name%%% - Your Account is Activated!';
            let htmlContent = '';

            if (card) {
                templateId = card.getAttribute('data-id') || '1';
            }

            const tpl = (window.templatesData && window.templatesData[templateId]) ? window.templatesData[templateId] : null;
            if (tpl) {
                subject = tpl.email_subject || subject;
                htmlContent = tpl.email_body || '';
            } else if (card) {
                const subjectEl = card.querySelector('.card-subject-row span');
                if (subjectEl) subject = subjectEl.textContent.trim();
                const viewport = card.querySelector('.card-preview-viewport');
                if (viewport) htmlContent = viewport.innerHTML;
            }

            // Sync Template Dropdown
            const selectEl = document.getElementById('composeTemplateSelect');
            if (selectEl) {
                selectEl.value = templateId;
                if (!selectEl.value && selectEl.options.length > 0) {
                    selectEl.selectedIndex = 0;
                }
            }

            // Set Subject
            const subjectInput = document.getElementById('composeSubjectInput');
            if (subjectInput) subjectInput.value = subject;

            // Set Content
            const editable = document.getElementById('composeEditableArea');
            if (editable) {
                editable.innerHTML = htmlContent || getTemplateDefaultHtml(templateId);
                updateComposeCharCount();
            }

            // Sync Include Signature Dropdown
            const sigSelect = document.getElementById('composeSignatureSelect');
            if (sigSelect) {
                const hasSig = (tpl && (tpl.signature == 1 || tpl.signature === '1')) || 
                               (!tpl && card && card.getAttribute('data-signature') === '1');
                sigSelect.value = hasSig ? '1' : '0';
            }

            // Switch to Content tab by default
            switchComposeTab('content');

            overlay.classList.add('active');
        }

        function closeComposeEmailModal() {
            const overlay = document.getElementById('composeEmailModalOverlay');
            if (overlay) overlay.classList.remove('active');
            const varMenu = document.getElementById('composeVariablesMenu');
            if (varMenu) varMenu.classList.remove('active');
            const testPop = document.getElementById('sendTestPopoverDropdown');
            if (testPop) testPop.classList.remove('active');
            const caret = document.getElementById('sendTestCaretIcon');
            if (caret) caret.className = 'fa-solid fa-angle-down';
        }

        function switchComposeTab(tab) {
            const contentBtn = document.getElementById('composeTabContentBtn');
            const previewBtn = document.getElementById('composeTabPreviewBtn');
            const contentPane = document.getElementById('composeTabContentPane');
            const previewPane = document.getElementById('composeTabPreviewPane');

            if (tab === 'content') {
                contentBtn.classList.add('active');
                previewBtn.classList.remove('active');
                contentPane.style.display = 'block';
                previewPane.style.display = 'none';
            } else {
                previewBtn.classList.add('active');
                contentBtn.classList.remove('active');
                contentPane.style.display = 'none';
                previewPane.style.display = 'block';

                // Update Preview content dynamically
                const subject = document.getElementById('composeSubjectInput').value;
                const bodyHtml = document.getElementById('composeEditableArea').innerHTML;
                const fromName = document.getElementById('composeFromName').value;
                const fromPrefix = document.getElementById('composeFromEmailPrefix').value;
                document.getElementById('composePreviewSubject').textContent = subject;
                document.getElementById('composePreviewFrom').textContent = `${fromName} <${fromPrefix}@stitchshe.directoryup.com>`;
                
                const sigSelect = document.getElementById('composeSignatureSelect');
                const showSig = sigSelect ? (sigSelect.value !== '0') : false;
                let previewHtml = bodyHtml;
                if (showSig && window.websiteSignatureHtml) {
                    previewHtml += window.websiteSignatureHtml;
                }
                const selectEl = document.getElementById('composeTemplateSelect');
                const curTplId = selectEl ? selectEl.value : '';
                const curTpl = (window.templatesData && curTplId && window.templatesData[curTplId]) ? window.templatesData[curTplId] : null;
                const showUnsub = curTpl ? (curTpl.unsubscribe_link == 1 || curTpl.unsubscribe_link === '1') : true;
                if (showUnsub) {
                    previewHtml += '<p class="email-template-unsubscribe-link" style="margin: 20px 0 0; padding: 14px 0 0; text-align: center; border-top: 1px solid #e2e8f0; font-family: Helvetica, Arial, sans-serif;"><a style="font-size: 12px; color: #64748b; text-decoration: underline;" href="https://stitchshe.directoryup.com/unsubscribe?email=member@stitchshe.com" target="_blank">Update Email Preferences</a></p>';
                }
                document.getElementById('composePreviewBody').innerHTML = previewHtml;
            }
        }

        function onComposeTemplateChange(templateId) {
            const tpl = (window.templatesData && window.templatesData[templateId]) ? window.templatesData[templateId] : null;
            if (tpl) {
                if (tpl.email_subject) document.getElementById('composeSubjectInput').value = tpl.email_subject;
                if (tpl.email_body) {
                    document.getElementById('composeEditableArea').innerHTML = tpl.email_body;
                    updateComposeCharCount();
                }
            } else {
                const card = document.querySelector(`.template-card[data-id="${templateId}"]`);
                if (card) {
                    const subjectEl = card.querySelector('.card-subject-row span');
                    if (subjectEl) document.getElementById('composeSubjectInput').value = subjectEl.textContent.trim();
                    const viewport = card.querySelector('.card-preview-viewport');
                    if (viewport) {
                        document.getElementById('composeEditableArea').innerHTML = viewport.innerHTML;
                        updateComposeCharCount();
                    }
                } else {
                    document.getElementById('composeEditableArea').innerHTML = getTemplateDefaultHtml(templateId);
                    updateComposeCharCount();
                }
            }

            const sigSelect = document.getElementById('composeSignatureSelect');
            if (sigSelect) {
                const card = document.querySelector(`.template-card[data-id="${templateId}"]`);
                const hasSig = (tpl && (tpl.signature == 1 || tpl.signature === '1')) || 
                               (!tpl && card && card.getAttribute('data-signature') === '1');
                sigSelect.value = hasSig ? '1' : '0';
            }
        }

        function getTemplateDefaultHtml(id) {
            return `
                <h3 style="color: #0284c7; font-size: 18px; font-weight: 700; margin-bottom: 12px;">Welcome to the StitchShe family!</h3>
                <p style="margin-bottom: 10px; line-height: 1.5; color: #334155;">Your account has been activated. You may now add your company information to the online directory. To improve your exposure, try to provide as much information about your company as possible.</p>
                <p style="font-weight: 700; color: #0284c7; margin-top: 14px; margin-bottom: 6px;">Your Log In Details:</p>
                <p style="margin-bottom: 4px;"><strong>Username:</strong> %%%email%%%</p>
                <p style="margin-bottom: 4px;"><strong>Password:</strong> (Entered During Signup)</p>
                <p style="margin-bottom: 12px;"><strong>Login Here:</strong> <a href="https://stitchshe.directoryup.com/login" style="color: #0284c7;">https://stitchshe.directoryup.com/login</a></p>
                <p style="margin-bottom: 10px;">If you need any assistance while using our website, please reply directly to this email.</p>
                <p style="margin-bottom: 2px;">Thank you,</p>
                <p>The StitchShe Team</p>
            `;
        }

        function updateComposeCharCount() {
            const editable = document.getElementById('composeEditableArea');
            const counter = document.getElementById('composeCharCount');
            if (!editable || !counter) return;
            const text = editable.textContent || editable.innerText || '';
            counter.textContent = `Characters : ${text.length}`;
        }

        function insertComposeEmoji(emoji) {
            const subject = document.getElementById('composeSubjectInput');
            if (subject) {
                subject.value += emoji;
                subject.focus();
            }
        }

        function toggleCcBccFields() {
            const box = document.getElementById('composeCcBccContainer');
            if (box) {
                box.style.display = box.style.display === 'none' ? 'flex' : 'none';
            }
        }

        function execComposeCmd(command, value = null) {
            document.execCommand(command, false, value);
            updateComposeCharCount();
        }

        function execComposeCmdVal(command, value) {
            if (!value) return;
            document.execCommand(command, false, value);
            updateComposeCharCount();
        }

        function insertComposeLink() {
            const url = prompt('Enter the link URL:', 'https://');
            if (url) {
                execComposeCmd('createLink', url);
            }
        }

        function insertComposeImage() {
            const url = prompt('Enter image URL:', 'https://');
            if (url) {
                execComposeCmd('insertImage', url);
            }
        }

        function insertComposeTable() {
            const tableHtml = `
                <table style="width: 100%; border-collapse: collapse; margin: 10px 0; border: 1px solid #cbd5e1;">
                    <tr>
                        <th style="border: 1px solid #cbd5e1; padding: 6px; background: #f1f5f9;">Header 1</th>
                        <th style="border: 1px solid #cbd5e1; padding: 6px; background: #f1f5f9;">Header 2</th>
                    </tr>
                    <tr>
                        <td style="border: 1px solid #cbd5e1; padding: 6px;">Data 1</td>
                        <td style="border: 1px solid #cbd5e1; padding: 6px;">Data 2</td>
                    </tr>
                </table>
            `;
            document.execCommand('insertHTML', false, tableHtml);
            updateComposeCharCount();
        }

        function toggleComposeCodeView() {
            const editable = document.getElementById('composeEditableArea');
            if (!editable) return;
            if (editable.getAttribute('data-codeview') === 'true') {
                editable.innerHTML = editable.textContent;
                editable.removeAttribute('data-codeview');
                editable.style.fontFamily = 'inherit';
            } else {
                editable.textContent = editable.innerHTML;
                editable.setAttribute('data-codeview', 'true');
                editable.style.fontFamily = 'monospace';
            }
            updateComposeCharCount();
        }

        function toggleComposeVariables(e) {
            e.stopPropagation();
            let varMenu = document.getElementById('composeVariablesMenu');
            if (!varMenu) {
                varMenu = document.createElement('div');
                varMenu.id = 'composeVariablesMenu';
                varMenu.className = 'dropdown-menu-custom';
                varMenu.style.position = 'absolute';
                varMenu.style.zIndex = '11000';
                varMenu.innerHTML = `
                    <a href="javascript:void(0)" onclick="insertComposeVar('%%%website_name%%%')">%%%website_name%%%</a>
                    <a href="javascript:void(0)" onclick="insertComposeVar('%%%email%%%')">%%%email%%%</a>
                    <a href="javascript:void(0)" onclick="insertComposeVar('%%%first_name%%%')">%%%first_name%%%</a>
                    <a href="javascript:void(0)" onclick="insertComposeVar('%%%last_name%%%')">%%%last_name%%%</a>
                    <a href="javascript:void(0)" onclick="insertComposeVar('%%%login_url%%%')">%%%login_url%%%</a>
                    <a href="javascript:void(0)" onclick="insertComposeVar('%%%subscription_name%%%')">%%%subscription_name%%%</a>
                `;
                document.body.appendChild(varMenu);
            }
            const rect = e.currentTarget.getBoundingClientRect();
            varMenu.style.left = `${rect.left}px`;
            varMenu.style.top = `${rect.bottom + window.scrollY + 4}px`;
            varMenu.classList.toggle('active');
        }

        function insertComposeVar(variableTag) {
            const menu = document.getElementById('composeVariablesMenu');
            if (menu) menu.classList.remove('active');
            const editable = document.getElementById('composeEditableArea');
            if (editable) {
                editable.focus();
                document.execCommand('insertText', false, variableTag);
                updateComposeCharCount();
            }
        }

        // =========================================================
        // SEND TEST EMAIL DROPDOWN & SUBMISSION (DYNAMIC SMTP VIA PHPMAILER)
        // =========================================================
        function toggleSendTestDropdown(e) {
            if (e) {
                e.stopPropagation();
                e.preventDefault();
            }
            const popover = document.getElementById('sendTestPopoverDropdown');
            const caret = document.getElementById('sendTestCaretIcon');
            if (!popover) return;
            const isOpen = popover.classList.contains('active');
            if (isOpen) {
                popover.classList.remove('active');
                if (caret) caret.className = 'fa-solid fa-angle-down';
            } else {
                popover.classList.add('active');
                if (caret) caret.className = 'fa-solid fa-angle-up';
                const input = document.getElementById('testEmailRecipientInput');
                if (input) {
                    input.focus();
                    input.select();
                }
            }
        }

        function executeSendTestEmail() {
            const recipientInput = document.getElementById('testEmailRecipientInput');
            const primaryRecipientInput = document.getElementById('composeRecipientInput');
            let recipient = (recipientInput ? recipientInput.value : '').trim();

            if (!recipient && primaryRecipientInput) {
                recipient = primaryRecipientInput.value.trim();
            }

            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!recipient || !emailRegex.test(recipient)) {
                alert('Please enter a valid recipient email address (e.g. name@example.com).');
                if (recipientInput) recipientInput.focus();
                return;
            }

            const selectEl = document.getElementById('composeTemplateSelect');
            const templateId = selectEl ? selectEl.value : '1';
            const subject = (document.getElementById('composeSubjectInput').value || '').trim();
            const bodyHtml = document.getElementById('composeEditableArea').innerHTML;
            const fromName = document.getElementById('composeFromName').value.trim();
            const fromEmailPrefix = document.getElementById('composeFromEmailPrefix').value.trim();
            const signature = document.getElementById('composeSignatureSelect') ? document.getElementById('composeSignatureSelect').value : 0;

            let unsubSetting = 1;
            const editorView = document.getElementById('templateEditorView');
            const editorUnsubEl = document.getElementById('editorIncludeUnsubscribe');
            const editorIdEl = document.getElementById('editorTemplateId');
            if (editorView && editorView.style.display !== 'none' && editorUnsubEl && editorIdEl && parseInt(editorIdEl.value, 10) === parseInt(templateId, 10)) {
                unsubSetting = parseInt(editorUnsubEl.value, 10);
            } else {
                const activeTpl = (window.templatesData && window.templatesData[templateId]) ? window.templatesData[templateId] : null;
                if (activeTpl && activeTpl.unsubscribe_link !== undefined) {
                    unsubSetting = parseInt(activeTpl.unsubscribe_link, 10);
                } else {
                    const activeCard = document.querySelector(`.template-card[data-id="${templateId}"]`);
                    if (activeCard && activeCard.getAttribute('data-unsubscribe-link') !== null) {
                        unsubSetting = parseInt(activeCard.getAttribute('data-unsubscribe-link'), 10);
                    }
                }
            }

            const sendBtn = document.getElementById('btnSubmitTestEmail');
            const toggleBtn = document.getElementById('btnComposeSendTestToggle');
            const origSendHtml = sendBtn ? sendBtn.innerHTML : '<span>Send</span> <i class="fa-solid fa-arrow-right"></i>';

            if (sendBtn) {
                sendBtn.disabled = true;
                sendBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Sending...</span>';
            }
            if (toggleBtn) {
                toggleBtn.disabled = true;
            }

            const payload = {
                email_id: parseInt(templateId, 10),
                subject: subject,
                email_body: bodyHtml,
                from_name: fromName || 'StitchShe',
                from_email: fromEmailPrefix ? `${fromEmailPrefix}@stitchshe.directoryup.com` : '',
                recipient: recipient,
                signature: signature,
                unsubscribe_link: unsubSetting
            };

            fetch('api-email-templates.php?action=send_test_email', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                if (sendBtn) {
                    sendBtn.disabled = false;
                    sendBtn.innerHTML = origSendHtml;
                }
                if (toggleBtn) {
                    toggleBtn.disabled = false;
                }

                if (data.status === 'success') {
                    const testPop = document.getElementById('sendTestPopoverDropdown');
                    if (testPop) testPop.classList.remove('active');
                    const caret = document.getElementById('sendTestCaretIcon');
                    if (caret) caret.className = 'fa-solid fa-angle-down';

                    closeComposeEmailModal();
                    showToast(data.message || `Test email successfully sent to ${recipient}!`);
                } else {
                    alert('Error sending test email:\n' + (data.message || 'Unknown error occurred.'));
                }
            })
            .catch(err => {
                if (sendBtn) {
                    sendBtn.disabled = false;
                    sendBtn.innerHTML = origSendHtml;
                }
                if (toggleBtn) {
                    toggleBtn.disabled = false;
                }
                alert('Connection error while sending test email: ' + err.message);
            });
        }

        // Backward-compatible alias
        function submitSendTestEmail() {
            toggleSendTestDropdown();
        }

        // =========================================================
        // SUBMIT MAIN EMAIL (CAMPAIGN DISPATCH VIA API)
        // =========================================================
        function submitSendMainEmail() {
            const selectEl = document.getElementById('composeTemplateSelect');
            const templateId = selectEl ? selectEl.value : '1';
            const subject = (document.getElementById('composeSubjectInput').value || '').trim();
            const bodyHtml = document.getElementById('composeEditableArea').innerHTML;
            const fromName = document.getElementById('composeFromName').value.trim();
            const fromEmailPrefix = document.getElementById('composeFromEmailPrefix').value.trim();
            const recipientInput = document.getElementById('composeRecipientInput');
            const recipients = (recipientInput && recipientInput.value.trim()) ? recipientInput.value.trim() : '';
            const signature = document.getElementById('composeSignatureSelect') ? document.getElementById('composeSignatureSelect').value : 0;

            if (!recipients) {
                alert('Please enter at least one recipient email address.');
                if (recipientInput) recipientInput.focus();
                return;
            }

            const sendBtns = document.querySelectorAll('.btn-compose-send-main, .btn-compose-send-bottom');
            sendBtns.forEach(b => {
                b.disabled = true;
                b.innerHTML = '<span>Sending...</span> <i class="fa-solid fa-spinner fa-spin"></i>';
            });

            const payload = {
                email_id: parseInt(templateId, 10),
                recipients: recipients,
                subject: subject,
                email_body: bodyHtml,
                from_name: fromName || 'StitchShe',
                from_email: fromEmailPrefix ? `${fromEmailPrefix}@stitchshe.directoryup.com` : 'StitchShe@stitchshe.directoryup.com',
                signature: signature
            };

            fetch('api-email-templates.php?action=send_email', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                sendBtns.forEach(b => {
                    b.disabled = false;
                    b.innerHTML = '<span>Send</span> <i class="fa-solid fa-circle-arrow-right"></i>';
                });

                if (data.status === 'success') {
                    closeComposeEmailModal();
                    showToast(data.message || 'Email campaign dispatched successfully!');
                } else {
                    alert('Error sending email: ' + (data.message || 'Unknown error occurred.'));
                }
            })
            .catch(err => {
                sendBtns.forEach(b => {
                    b.disabled = false;
                    b.innerHTML = '<span>Send</span> <i class="fa-solid fa-circle-arrow-right"></i>';
                });
                alert('Connection error while sending campaign: ' + err.message);
            });
        }

        // =========================================================
        // CLONE TEMPLATE (CONNECTED TO BACKEND API)
        // =========================================================
        function cloneTemplate(triggerOrTitle, id) {
            closeAllDropdowns();
            let templateId = null;
            if (triggerOrTitle instanceof HTMLElement) {
                const card = triggerOrTitle.closest('.template-card');
                templateId = id || (card ? card.getAttribute('data-id') : null);
            } else if (id) {
                templateId = id;
            } else if (typeof triggerOrTitle === 'number' || (typeof triggerOrTitle === 'string' && !isNaN(triggerOrTitle))) {
                templateId = triggerOrTitle;
            } else if (window.event && window.event.target) {
                templateId = window.event.target.closest('.template-card')?.getAttribute('data-id');
            }

            fetch(`api-email-templates.php?action=clone_template&id=${templateId || ''}`, {
                method: 'POST'
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success' && data.template) {
                    const cloned = data.template;
                    window.templatesData[cloned.email_id] = cloned;
                    
                    const isCustom = (cloned.is_custom == 1 || cloned.email_type === 'custom');
                    const isNewsletter = (cloned.category_id == 16 || cloned.email_type === 'newsletter');
                    const categoryName = cloned.category_name || (isCustom ? 'My Saved Templates' : (isNewsletter ? 'Newsletter Emails' : 'Customer Service'));
                    
                    const actionItemHtml = isNewsletter ? '' : (
                        isCustom
                            ? `<a href="javascript:void(0)" onclick="editInEditor(this, ${cloned.email_id}); return false;">Edit</a>`
                            : `<a href="javascript:void(0)" onclick="customizePremadeTemplate(this, ${cloned.email_id}); return false;">Customize</a>`
                    );

                    const dropdownItemsHtml = `
                        <a href="javascript:void(0)" onclick="previewTemplate(this); return false;">Preview</a>
                        <a href="javascript:void(0)" onclick="sendTestEmail(this); return false;">Send Test</a>
                        ${actionItemHtml}
                        <a href="javascript:void(0)" onclick="cloneTemplate(this, ${cloned.email_id}); return false;">Clone</a>
                        <a href="javascript:void(0)" onclick="deleteCard(this, ${cloned.email_id}); return false;">Delete</a>
                    `;

                    const cardEl = document.createElement('div');
                    cardEl.className = 'template-card';
                    cardEl.setAttribute('data-category', categoryName);
                    cardEl.setAttribute('data-id', cloned.email_id);
                    cardEl.setAttribute('data-name', cloned.email_name);
                    cardEl.setAttribute('data-is-custom', isCustom ? '1' : '0');
                    cardEl.setAttribute('data-signature', (cloned.signature && cloned.signature != '0') ? '1' : '0');
                    cardEl.setAttribute('data-unsubscribe-link', (cloned.unsubscribe_link && cloned.unsubscribe_link != '0') ? '1' : '0');

                    cardEl.innerHTML = `
                        <div class="card-header-navy">
                            <div class="card-header-info">
                                <div class="card-category-tag">${escapeHtml(categoryName)}</div>
                                <div class="card-title-id">ID: #${cloned.email_id} - ${escapeHtml(cloned.email_name)}</div>
                            </div>
                            <div class="dropdown-relative">
                                <button type="button" class="btn-card-actions" onclick="toggleCardActions(this, event)">
                                    <span>Actions</span> <i class="fa-solid fa-caret-down"></i>
                                </button>
                                <div class="dropdown-menu-custom">
                                    ${dropdownItemsHtml}
                                </div>
                            </div>
                        </div>
                        <div class="card-subject-row" title="${escapeHtml(cloned.email_subject)}">
                            <i class="fa-solid fa-envelope"></i>
                            <span>${escapeHtml(cloned.email_subject)}</span>
                        </div>
                        <div class="card-preview-viewport">
                            ${cloned.email_body || '<p>Template content configured by administrator.</p>'}
                        </div>
                        <div class="card-footer-desc">
                            Custom email template cloned for ${escapeHtml(categoryName)}.
                        </div>
                    `;

                    if (isCustom) {
                        const grid = document.getElementById('customCardsGrid');
                        if (grid) {
                            const emptyMsg = grid.querySelector('.no-templates-msg');
                            if (emptyMsg) emptyMsg.remove();
                            grid.prepend(cardEl);
                        }
                        switchTab('custom');
                    } else if (isNewsletter) {
                        const grid = document.getElementById('newsletterCardsGrid');
                        if (grid) {
                            const emptyMsg = grid.querySelector('.no-templates-msg');
                            if (emptyMsg) emptyMsg.remove();
                            grid.prepend(cardEl);
                        }
                    } else {
                        const grid = document.getElementById('premadeCardsGrid');
                        if (grid) {
                            const emptyMsg = grid.querySelector('.no-templates-msg');
                            if (emptyMsg) emptyMsg.remove();
                            grid.prepend(cardEl);
                        }
                    }

                    const composeSelect = document.getElementById('composeTemplateSelect');
                    if (composeSelect) {
                        const opt = document.createElement('option');
                        opt.value = cloned.email_id;
                        opt.textContent = `${cloned.email_name} - ${cloned.email_subject}`;
                        composeSelect.appendChild(opt);
                    }

                    updateCounters();
                    showToast(data.message || `Cloned template: ${title} (copy created)`);
                } else {
                    showToast(data.message || 'Failed to clone template');
                }
            })
            .catch(err => {
                showToast('Clone error: ' + err.message);
            });
        }

        // =========================================================
        // DELETE CARD (CONNECTED TO BACKEND API)
        // =========================================================
        function deleteCard(btn, id) {
            closeAllDropdowns();
            const card = btn ? btn.closest('.template-card') : null;
            const templateId = id || (card ? card.getAttribute('data-id') : null);

            if (!templateId) return;

            if (confirm('Are you sure you want to delete this template from the database?')) {
                fetch(`api-email-templates.php?action=delete_template&id=${templateId}`, {
                    method: 'POST'
                })
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success') {
                        if (card) {
                            const parentGrid = card.parentElement;
                            card.remove();
                            if (parentGrid && parentGrid.querySelectorAll('.template-card').length === 0) {
                                if (parentGrid.id === 'customCardsGrid') {
                                    parentGrid.innerHTML = '<div class="no-templates-msg" style="padding: 24px; color: #64748b; font-style: italic;">No custom templates found. Customize a pre-made template to create one.</div>';
                                } else if (parentGrid.id === 'premadeCardsGrid') {
                                    parentGrid.innerHTML = '<div class="no-templates-msg" style="padding: 24px; color: #64748b; font-style: italic;">No pre-made templates found. Click "New Email Template" to create one.</div>';
                                } else if (parentGrid.id === 'newsletterCardsGrid') {
                                    parentGrid.innerHTML = '<div class="no-templates-msg" style="padding: 24px; color: #64748b; font-style: italic;">No newsletter templates found. Click "New Email Template" to create one.</div>';
                                }
                            }
                        }
                        delete window.templatesData[templateId];

                        const composeSelect = document.getElementById('composeTemplateSelect');
                        if (composeSelect) {
                            const opt = composeSelect.querySelector(`option[value="${templateId}"]`);
                            if (opt) opt.remove();
                        }

                        updateCounters();
                        showToast(data.message || 'Template deleted successfully!');
                    } else {
                        alert('Error deleting template: ' + (data.message || 'Failed to delete'));
                    }
                })
                .catch(err => {
                    alert('Connection error while deleting: ' + err.message);
                });
            }
        }

        // =========================================================
        // TWO-WAY SYNCHRONIZATION WITH BRILLIANT DIRECTORIES API
        // =========================================================
        function syncTemplatesWithBd(btn) {
            const originalHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-rotate fa-spin"></i> <span>Syncing...</span>';
            }

            fetch('api-email-templates.php?action=sync_templates', {
                method: 'POST'
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {
                    showToast(data.message || `Synchronized ${data.total_bd || data.total} templates with Brilliant Directories!`);
                    setTimeout(() => {
                        window.location.href = 'emailTemplates.php';
                    }, 800);
                } else {
                    alert('Sync error: ' + (data.message || 'Failed to sync with Brilliant Directories API.'));
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = originalHtml;
                    }
                }
            })
            .catch(err => {
                alert('Connection error during sync: ' + err.message);
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                }
            });
        }

        function updateCounters() {
            const premadeCount = document.querySelectorAll('#premadeCardsGrid .template-card').length;
            const customCount = document.querySelectorAll('#customCardsGrid .template-card').length;
            const pmBadge = document.getElementById('premadeCountBadge');
            const cmBadge = document.getElementById('customCountBadge');
            if (pmBadge) pmBadge.textContent = premadeCount;
            if (cmBadge) cmBadge.textContent = customCount;
        }

        function showToast(message) {
            const toast = document.getElementById('toastBox');
            const toastMsg = document.getElementById('toastMessage');
            if (!toast || !toastMsg) return;
            toastMsg.textContent = message;
            toast.classList.add('show');
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }

        function escapeHtml(text) {
            if (!text) return '';
            return String(text)
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        // Tab switching event bindings
        const tabPremadeBtn = document.getElementById('tabPremadeBtn');
        const tabCustomBtn = document.getElementById('tabCustomBtn');

        if (tabPremadeBtn) {
            tabPremadeBtn.addEventListener('click', function(e) {
                switchTab('premade', e);
            });
        }
        if (tabCustomBtn) {
            tabCustomBtn.addEventListener('click', function(e) {
                switchTab('custom', e);
            });
        }

        // Initialize dynamic counters on page load
        updateCounters();
    </script>
</body>
</html>
