<?php
// StitchShe Administration - Forms Inbox (viewInquiries.php)
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api-form-inquiries.php';
requireAdminSession();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = (string)$_SESSION['csrf_token'];

$pdo = getDbConnection();
$syncNotice = null;

// Optional explicit sync via ?sync=1
if (isset($_GET['sync']) && $_GET['sync'] === '1') {
    $syncNotice = syncFormInquiriesFromBdApi($pdo);
}

$initialFilters = [
    'forms'     => [],
    'sender'    => 'all',
    'status'    => 'new',
    'date_from' => '',
    'date_to'   => '',
    'q'         => ''
];
$initialData = $pdo ? fetchLocalInquiries($pdo, $initialFilters, 1, 10) : ['items' => [], 'total' => 0, 'page' => 1, 'limit' => 10, 'total_pages' => 1];
$availableForms = $pdo ? fetchAvailableInquiryForms($pdo) : [];

// Fetch email logo for View Full Inquiry modal
$emailLogoUrl = 'images/stitchshe-template-logo-e7836fb8.jpg';
if ($pdo) {
    try {
        $stLogo = $pdo->query("SELECT result FROM `website_settings` WHERE `field` = 'email_logo' LIMIT 1");
        $dbLogo = trim((string)$stLogo->fetchColumn());
        if ($dbLogo !== '') {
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
    <title>StitchShe Administration - Forms Inbox</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --topbar-bg: #1e242b;
            --topbar-border: #14181d;
            --topbar-input-bg: #13171c;
            --topbar-input-border: #2c3540;
            --btn-blue: #2563eb;
            --btn-blue-hover: #1d4ed8;
            --btn-orange: #ea580c;
            --btn-orange-hover: #c2410c;
            --btn-navy: #1d2d44;
            --btn-navy-hover: #243854;
            --bdx-bg: #f5f4f2;
            --bdx-surface: #ffffff;
            --bdx-row-hover: #faf9f7;
            --bdx-text: #253342;
            --bdx-muted: #636f7c;
            --bdx-border: #dddddd;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            background-color: var(--bdx-bg);
            color: var(--bdx-text);
            font-family: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 13px;
            line-height: 1.5;
        }

        /* Topbar matching existing localhost admin pages */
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
        .topbar-left { display: flex; align-items: center; gap: 12px; }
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
        }
        .switch-website-link:hover { color: #fff; }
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
        .search-btn {
            background: transparent;
            border: none;
            color: #94a3b8;
            padding: 0 10px;
            cursor: pointer;
            font-size: 11px;
        }
        .topbar-right { display: flex; align-items: center; gap: 10px; }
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
            height: 32px;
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
            height: 32px;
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
            font-weight: 700;
            font-size: 12px;
        }

        /* Layout container matching sidebar.php */
        .admin-layout-container {
            display: flex;
            min-height: calc(100vh - 48px);
            padding-left: 220px;
            transition: padding-left 0.2s ease;
        }
        .admin-main-content {
            flex: 1;
            min-width: 0;
            padding: 14px 24px 72px;
        }
        .topbar-subrow {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            padding: 0 0 12px 0;
            gap: 14px;
            font-size: 11px;
            color: #8392a5;
        }
        .btn-refresh-live {
            background: var(--btn-navy);
            border: 1px solid #2e4363;
            color: #fff;
            border-radius: 4px;
            padding: 5px 11px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-refresh-live:hover { background: var(--btn-navy-hover); }
        .btn-refresh-live i.spinning { animation: spin 0.9s linear infinite; }
        @keyframes spin { 100% { transform: rotate(360deg); } }

        /* Forms Inbox Header Row: Info Banner + List Actions */
        .fi-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }
        .alert.alert_info {
            margin: 0;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-left: 4px solid #276ccf;
            border-radius: 7px;
            padding: 15px 18px;
            font-size: 14px;
            line-height: 21px;
            color: #636f7c;
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
            min-width: 280px;
            max-width: 845px;
        }
        .alert.alert_info i {
            color: #276ccf;
            font-size: 16px;
            flex-shrink: 0;
        }
        .alert.alert_info strong { color: #253342; }

        /* List Actions Dropdown */
        .fi-dropdown-wrap { position: relative; display: inline-block; }
        .btn-list-actions {
            background: #f2f5f8;
            border: 0;
            box-shadow: inset 0 0 0 1px #dddddd, 0 1px 2px rgba(0,0,0,0.03);
            color: #253342;
            font-size: 13px;
            font-weight: 600;
            line-height: 19.5px;
            padding: 10px 14px;
            border-radius: 7px;
            height: 40px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-list-actions:hover { background: #e8edf2; }
        .fi-dropdown-menu {
            position: absolute;
            top: calc(100% + 4px);
            right: 0;
            min-width: 220px;
            background: #ffffff;
            border: 1px solid #dddddd;
            border-radius: 6px;
            box-shadow: 0 6px 18px rgba(0,0,0,0.12);
            padding: 6px 0;
            display: none;
            z-index: 600;
        }
        .fi-dropdown-menu.open { display: block; }
        .fi-dropdown-menu a,
        .fi-dropdown-menu button {
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100%;
            text-align: left;
            background: none;
            border: none;
            padding: 8px 14px;
            font-size: 12.5px;
            color: #253342;
            text-decoration: none;
            cursor: pointer;
            font-family: inherit;
        }
        .fi-dropdown-menu a:hover,
        .fi-dropdown-menu button:hover {
            background: #f2f5f8;
        }

        /* Main Table Card */
        .fi-card {
            background: #ffffff;
            border: 1px solid #dddddd;
            border-radius: 7px;
            overflow: visible;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }

        /* Dark Filter Toolbar (#table-header-module) */
        #table-header-module {
            background: #1f2b38;
            padding: 10px 14px;
            border-radius: 6px 6px 0 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .fi-toolbar-left,
        .fi-toolbar-right {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .fi-select-sm {
            background-color: #ffffff;
            color: #000000;
            border: 1px solid #e6e6e6;
            border-radius: 5px;
            padding: 0 24px 0 12px;
            font-size: 11px;
            font-weight: 600;
            height: 34px;
            min-width: 145px;
            cursor: pointer;
            outline: none;
            font-family: inherit;
        }
        .btn-apply-bulk {
            background: transparent;
            color: #ebeff3;
            border: 0;
            box-shadow: inset 0 0 0 1px #ebeff3;
            border-radius: 5px;
            padding: 0 15px;
            font-size: 12px;
            font-weight: 600;
            height: 34px;
            cursor: pointer;
        }
        .btn-apply-bulk:hover { background: rgba(255,255,255,0.08); }

        .fi-icon-input-wrap {
            position: relative;
            display: inline-flex;
            align-items: center;
        }
        .fi-icon-input-wrap i {
            position: absolute;
            left: 11px;
            color: #636f7c;
            font-size: 12px;
            pointer-events: none;
        }
        .fi-input-sm {
            background: #ffffff;
            color: #444444;
            border: 1px solid #ffffff;
            border-radius: 5px;
            padding: 6px 8px 6px 32px;
            font-size: 11px;
            font-weight: 500;
            width: 155px;
            height: 34px;
            outline: none;
            font-family: inherit;
        }
        .fi-input-sm::placeholder { color: #636f7c; }

        /* Filter Forms Multiselect Popover */
        .fi-multiselect-btn {
            background: #ffffff;
            color: #000000;
            border: 1px solid #e6e6e6;
            border-radius: 5px;
            padding: 0 12px;
            font-size: 11px;
            font-weight: 600;
            height: 34px;
            min-width: 145px;
            display: inline-flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            cursor: pointer;
        }
        .fi-multiselect-popover,
        .fi-date-popover {
            position: absolute;
            top: calc(100% + 4px);
            right: 0;
            width: 260px;
            background: #ffffff;
            border: 1px solid #dddddd;
            border-radius: 6px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.15);
            padding: 10px;
            display: none;
            z-index: 700;
            color: #253342;
        }
        .fi-multiselect-popover.open,
        .fi-date-popover.open { display: block; }
        .fi-ms-search {
            width: 100%;
            padding: 6px 10px;
            border: 1px solid #dddddd;
            border-radius: 4px;
            font-size: 12px;
            margin-bottom: 8px;
        }
        .fi-ms-actions {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            margin-bottom: 6px;
            padding-bottom: 6px;
            border-bottom: 1px solid #eeeeee;
        }
        .fi-ms-actions button {
            background: none;
            border: none;
            color: #276ccf;
            font-weight: 600;
            cursor: pointer;
            padding: 0;
            font-size: 11px;
        }
        .fi-ms-list {
            max-height: 180px;
            overflow-y: auto;
        }
        .fi-ms-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 4px 2px;
            font-size: 12px;
            cursor: pointer;
        }
        .fi-date-popover label {
            display: block;
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 4px;
            color: #475569;
        }
        .fi-date-popover input[type="date"] {
            width: 100%;
            padding: 6px 8px;
            border: 1px solid #dddddd;
            border-radius: 4px;
            font-size: 12px;
            margin-bottom: 10px;
        }
        .fi-date-popover-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }

        /* Inquiry Table */
        .fi-table-responsive {
            width: 100%;
            overflow-x: auto;
        }
        table#irow {
            width: 100%;
            border-collapse: collapse;
            background: #ffffff;
        }
        table#irow thead th {
            background-color: #e8edf2;
            color: #253342;
            font-size: 14px;
            font-weight: 600;
            padding: 10px 15px;
            text-align: left;
            border-right: 1px solid #dddddd;
            border-bottom: 1px solid #dddddd;
            white-space: nowrap;
        }
        table#irow thead th:last-child { border-right: 0; }
        table#irow thead th.one-percent-width,
        table#irow tbody td.one-percent-width {
            width: 1%;
            white-space: nowrap;
        }
        table#irow tbody tr {
            border-bottom: 1px solid #e5e7eb;
            transition: background-color 0.12s;
        }
        table#irow tbody tr:hover { background-color: var(--bdx-row-hover); }
        table#irow tbody td {
            padding: 14px 15px;
            vertical-align: top;
            border-right: 1px solid #f1f5f9;
        }
        table#irow tbody td:last-child { border-right: 0; }

        /* Actions Column */
        .fi-actions-stack {
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 178px;
        }
        .btn-view-inquiry {
            background-color: #038a72;
            color: #ffffff;
            border: none;
            border-radius: 3px;
            padding: 0 15px;
            font-size: 12px;
            font-weight: 700;
            height: 34px;
            line-height: 34px;
            width: 100%;
            text-align: center;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-view-inquiry:hover { background-color: #02735f; color: #ffffff; }
        .fi-actions-row2 {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .btn-reply-inquiry {
            background-color: #264966;
            color: #ffffff;
            border: none;
            border-radius: 3px;
            padding: 0 15px;
            font-size: 12px;
            font-weight: 600;
            height: 34px;
            line-height: 34px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-reply-inquiry:hover { background-color: #1d3950; color: #ffffff; }
        .btn-row-actions {
            background-color: #f2f5f8;
            box-shadow: inset 0 0 0 1px #dddddd;
            border: 0;
            border-radius: 5px;
            color: #253342;
            padding: 0 12px;
            font-size: 12px;
            font-weight: 600;
            height: 34px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-row-actions:hover { background-color: #e8edf2; }

        /* Inquiry Details Column */
        .fi-details-grid {
            display: grid;
            grid-template-columns: minmax(260px, 1.3fr) minmax(220px, 1fr);
            gap: 8px 24px;
            font-size: 13px;
            color: #253342;
        }
        .fi-detail-line {
            margin-bottom: 6px;
            word-break: break-word;
        }
        .fi-detail-line strong {
            font-weight: 700;
            color: #253342;
        }
        .fi-detail-line a {
            color: #276ccf;
            text-decoration: none;
        }
        .fi-detail-line a:hover { text-decoration: underline; }
        .fi-member-link {
            display: inline-block;
            margin-top: 4px;
            color: #636f7c !important;
            font-size: 12px;
        }
        .block-ip-badge {
            background-color: #c70a24;
            color: #ffffff;
            font-size: 10px;
            font-weight: 600;
            padding: 3px 10px;
            border-radius: 3px;
            margin-left: 6px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            vertical-align: middle;
        }

        /* Internal Notes Column */
        .fi-notes-wrap {
            width: 250px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .inquiry-notes-textarea {
            width: 250px;
            min-height: 57px;
            resize: vertical;
            background: #ffffff;
            color: #444444;
            border: 1px solid #e6e6e6;
            border-radius: 7px;
            padding: 8px 14px;
            font-size: 13px;
            font-family: inherit;
            outline: none;
        }
        .inquiry-notes-textarea:focus { border-color: #276ccf; }
        .save-inquiry-notes {
            background-color: #276ccf;
            color: #ffffff;
            border: none;
            border-radius: 3px;
            padding: 0 15px;
            font-size: 12px;
            font-weight: 600;
            height: 34px;
            width: 250px;
            cursor: pointer;
        }
        .save-inquiry-notes:hover { background-color: #1e59b0; }
        .save-note-feedback {
            font-size: 11px;
            color: #038a72;
            min-height: 15px;
        }

        /* Pagination Footer */
        .fi-pagination-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 16px;
            border-top: 1px solid #e5e7eb;
            background: #ffffff;
            border-radius: 0 0 7px 7px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .dataTables_info {
            font-size: 13px;
            color: #636f7c;
        }
        .dataTables_paginate {
            display: inline-flex;
            align-items: center;
            border: 1px solid #dddddd;
            border-radius: 4px;
            overflow: hidden;
        }
        .paginate_button {
            background: transparent;
            color: #2e3f50;
            border: 0;
            border-left: 1px solid #dddddd;
            padding: 0 10px;
            font-size: 13px;
            min-width: 30px;
            height: 30px;
            line-height: 30px;
            cursor: pointer;
            font-family: inherit;
        }
        .paginate_button:first-child { border-left: 0; }
        .paginate_button:hover:not(.disabled):not(.current) { background: #f2f5f8; }
        .paginate_button.current {
            background-color: #0091ae;
            color: #ffffff;
            font-weight: 900;
        }
        .paginate_button.disabled {
            color: #94a3b8;
            cursor: default;
        }

        /* View Full Inquiry Modal (Matches Main BD Fancybox Modal) */
        .fi-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.72);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            padding: 24px 16px;
        }
        .fi-modal-backdrop.open { display: flex; }
        .fi-modal-shell {
            position: relative;
            width: 100%;
            max-width: 1000px;
            max-height: 90vh;
            background: #f8fafc;
            border-radius: 10px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 20px 50px rgba(0,0,0,0.35);
        }
        .fi-modal-close-tab {
            position: absolute;
            top: 0;
            right: 20px;
            background-color: #cd290c;
            color: #ffffff;
            width: 90px;
            height: 40px;
            border: none;
            border-radius: 0 0 10px 10px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            z-index: 10;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .fi-modal-close-tab:hover { background-color: #b02109; }
        .fi-modal-header {
            background: linear-gradient(45deg, #0091ae, #33475b);
            color: #ffffff;
            font-size: 18px;
            font-weight: 600;
            height: 50px;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            flex-shrink: 0;
        }
        .fi-modal-body {
            padding: 24px 20px;
            overflow-y: auto;
            flex: 1;
        }
        .fi-email-preview-card {
            max-width: 650px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 24px;
            font-family: Helvetica, Arial, sans-serif;
            color: #1e293b;
            font-size: 14px;
            line-height: 1.6;
        }
        .fi-email-preview-logo {
            max-width: 240px;
            height: auto;
            display: block;
            margin-bottom: 14px;
        }
        .fi-email-preview-divider {
            border: 0;
            border-top: 1px solid #e2e8f0;
            margin: 16px 0;
        }
        .fi-email-preview-card table.form-inquiry-details {
            width: 100%;
            border-collapse: collapse;
        }
        .fi-email-preview-card table.form-inquiry-details tr:nth-child(odd) {
            background: #f8fafc;
        }
        .fi-email-preview-card table.form-inquiry-details td {
            padding: 8px 12px;
            border-bottom: 1px solid #f1f5f9;
        }
        .fi-email-preview-footer {
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid #e2e8f0;
            font-size: 13px;
            color: #475569;
        }

        /* Toast feedback */
        .fi-toast {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background: #1e293b;
            color: #ffffff;
            padding: 10px 18px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            box-shadow: 0 8px 24px rgba(0,0,0,0.2);
            display: none;
            z-index: 3000;
        }
        .fi-toast.show { display: block; }
        .fi-toast.error { background: #b91c1c; }
        .fi-toast.success { background: #038a72; }

        .fi-empty-state {
            text-align: center;
            padding: 48px 20px;
            color: #636f7c;
            font-size: 14px;
        }

        @media (max-width: 991px) {
            .mobile-toggle { display: inline-block; }
            .admin-layout-container { padding-left: 0; }
            .fi-details-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .admin-main-content { padding: 12px; }
            .fi-notes-wrap, .inquiry-notes-textarea, .save-inquiry-notes { width: 100%; }
            .fi-input-sm, .fi-select-sm, .fi-multiselect-btn { width: 100%; min-width: 0; }
            .fi-toolbar-left, .fi-toolbar-right { width: 100%; }
        }
    </style>
</head>
<body>

    <header class="admin-topbar">
        <div class="topbar-main-row">
            <div class="topbar-left">
                <button type="button" class="mobile-toggle" id="mobileSidebarBtn" aria-label="Toggle Menu">
                    <i class="fa fa-bars"></i>
                </button>
                <a href="dashboard.php" class="switch-website-link">
                    <i class="fa-solid fa-circle-arrow-left"></i> Switch Website
                </a>
                <div class="search-group">
                    <select class="search-scope-select" aria-label="Search Scope">
                        <option value="all">All</option>
                    </select>
                    <input type="text" class="search-input-field" placeholder="Search Website..." id="topbarSearchInput">
                    <button type="button" class="search-btn" aria-label="Search"><i class="fa fa-search"></i></button>
                </div>
            </div>
            <div class="topbar-right">
                <button type="button" class="btn-quick-create" onclick="window.location.href='formBuilder.php'">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> BD Butler
                </button>
                <a href="home.php" target="_blank" class="btn-visit-website">
                    Visit Website <i class="fa-solid fa-arrow-up-right-from-square"></i>
                </a>
                <button type="button" class="account-dropdown-trigger">
                    <span class="user-avatar-circle">A</span>
                    <span>My Account</span>
                </button>
            </div>
        </div>
    </header>

    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <div class="admin-layout-container body_container menu_open" data-shell-main="">
        <main class="admin-main-content">

            <div class="topbar-subrow">
                <span class="build-info-text">
                    Build Version: <strong>4.0</strong> &nbsp;|&nbsp; Website Time: <span id="liveClockDisplay"><?= date('D, M d Y g:i a') ?> UTC+05:30</span>
                </span>
                <button type="button" class="btn-refresh-live" id="refreshLiveSyncBtn" title="Synchronize latest inquiries from Main BD">
                    <i class="fa-solid fa-rotate" id="refreshLiveIcon"></i> Refresh Live Site
                </button>
            </div>

            <?php if ($syncNotice && ($syncNotice['status'] ?? '') === 'error'): ?>
                <div class="alert alert_info" style="border-left-color:#c70a24; margin-bottom:12px; max-width:100%;">
                    <i class="fa-solid fa-triangle-exclamation" style="color:#c70a24;"></i>
                    <span>Sync notice: <?= htmlspecialchars((string)$syncNotice['message']) ?> (Showing locally cached inquiries.)</span>
                </div>
            <?php endif; ?>

            <div class="fi-header-row">
                <p class="alert alert_info">
                    <i class="fa-solid fa-circle-info"></i>
                    <span><strong>Forms Inbox</strong> &ndash; Inquiries submitted via the website "Contact Us" form or other custom landing page forms are saved here</span>
                </p>

                <div class="fi-dropdown-wrap">
                    <button type="button" class="btn-list-actions" id="listActionsBtn">
                        <i class="fa-regular fa-folder-open"></i> List Actions <i class="fa-solid fa-caret-down"></i>
                    </button>
                    <div class="fi-dropdown-menu" id="listActionsMenu">
                        <button type="button" id="exportResultsBtn">
                            <i class="fa-solid fa-file-csv"></i> Export Current Results
                        </button>
                        <button type="button" id="smartListInfoBtn">
                            <i class="fa-solid fa-list-check"></i> Create Smart List from Results
                        </button>
                    </div>
                </div>
            </div>

            <div class="fi-card">
                <div id="table-header-module">
                    <div class="fi-toolbar-left">
                        <select class="fi-select-sm bulk-select-action" id="bulkActionSelect" aria-label="Bulk Actions">
                            <option value="">Bulk Actions</option>
                            <option value="archive">Archive</option>
                            <option value="delete">Delete</option>
                        </select>
                        <button type="button" class="btn-apply-bulk" id="applyBulkBtn">Apply</button>
                    </div>

                    <div class="fi-toolbar-right">
                        <div class="fi-dropdown-wrap">
                            <button type="button" class="fi-multiselect-btn" id="filterFormsBtn">
                                <span id="filterFormsLabel">Filter Forms</span>
                                <i class="fa-solid fa-caret-down"></i>
                            </button>
                            <div class="fi-multiselect-popover" id="filterFormsPopover">
                                <input type="text" class="fi-ms-search" id="filterFormsSearch" placeholder="Search by Keyword">
                                <div class="fi-ms-actions">
                                    <button type="button" id="filterFormsSelectAll">Select All</button>
                                    <button type="button" id="filterFormsClear">Clear</button>
                                </div>
                                <div class="fi-ms-list" id="filterFormsList">
                                    <?php foreach ($availableForms as $fName => $fTitle): ?>
                                        <label class="fi-ms-item">
                                            <input type="checkbox" class="filter-form-checkbox" value="<?= htmlspecialchars($fName) ?>">
                                            <span><?= htmlspecialchars($fTitle) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <select class="fi-select-sm" id="senderFilterSelect" aria-label="Sender Filter">
                            <option value="all">From Everyone</option>
                            <option value="member">Member Submissions</option>
                            <option value="non_member">Non-Member Submissions</option>
                        </select>

                        <select class="fi-select-sm" id="statusFilterSelect" aria-label="Inquiry Status Filter">
                            <option value="any">Any Status</option>
                            <option value="new" selected>New Inquiries</option>
                            <option value="archived">Archived</option>
                        </select>

                        <div class="fi-dropdown-wrap">
                            <div class="fi-icon-input-wrap">
                                <i class="fa-regular fa-calendar"></i>
                                <input type="text" class="fi-input-sm" id="dateRangeDisplay" placeholder="Filter By Date" readonly style="cursor:pointer;">
                            </div>
                            <div class="fi-date-popover" id="dateFilterPopover">
                                <label for="dateFromInput">From Date</label>
                                <input type="date" id="dateFromInput">
                                <label for="dateToInput">To Date</label>
                                <input type="date" id="dateToInput">
                                <div class="fi-date-popover-actions">
                                    <button type="button" class="btn-row-actions" id="clearDateFilterBtn">Clear</button>
                                    <button type="button" class="btn-reply-inquiry" id="applyDateFilterBtn">Apply</button>
                                </div>
                            </div>
                        </div>

                        <div class="fi-icon-input-wrap">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="search" class="fi-input-sm" id="keywordSearchInput" placeholder="Search by Keyword">
                        </div>
                    </div>
                </div>

                <div class="fi-table-responsive">
                    <table id="irow">
                        <thead>
                            <tr>
                                <th style="width: 38px;"><input type="checkbox" id="selectAllInquiries" aria-label="Select All Inquiries"></th>
                                <th class="one-percent-width">Actions</th>
                                <th>Inquiry Details</th>
                                <th class="one-percent-width">Internal Notes</th>
                            </tr>
                        </thead>
                        <tbody id="inquiriesTableBody">
                            <!-- Rendered dynamically from local DB -->
                        </tbody>
                    </table>
                </div>

                <div class="fi-pagination-bar">
                    <div class="dataTables_info" id="inquiriesInfoText">Showing 0 to 0 of 0 entries</div>
                    <div class="dataTables_paginate" id="inquiriesPagination"></div>
                </div>
            </div>

        </main>
    </div>

    <!-- View Full Inquiry Modal -->
    <div class="fi-modal-backdrop" id="viewInquiryModal" role="dialog" aria-modal="true" aria-labelledby="viewInquiryModalTitle">
        <div class="fi-modal-shell">
            <button type="button" class="fi-modal-close-tab" id="closeInquiryModalBtn">&times; Close</button>
            <div class="fi-modal-header" id="viewInquiryModalTitle">View Inquiry</div>
            <div class="fi-modal-body">
                <div class="fi-email-preview-card">
                    <img src="<?= htmlspecialchars($emailLogoUrl) ?>" alt="StitchShe" class="fi-email-preview-logo">
                    <hr class="fi-email-preview-divider">
                    <p id="modalInquiryIntro">You have received a new inquiry from the <strong id="modalFormName">contact_form</strong> form.</p>
                    <p>Here are the details of the inquiry:</p>
                    <div id="modalInquiryContent"></div>
                    <div class="fi-email-preview-footer">
                        <strong>The StitchShe Team</strong><br>
                        Women&rsquo;s Fashion &amp; Boutique Directory
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="fi-toast" id="fiToast"></div>

    <script>
    (function() {
        var csrfToken = <?= json_encode($csrfToken) ?>;
        var initialState = <?= json_encode($initialData) ?>;

        var state = {
            page: initialState.page || 1,
            limit: initialState.limit || 10,
            total: initialState.total || 0,
            total_pages: initialState.total_pages || 1,
            items: initialState.items || [],
            forms: [],
            sender: 'all',
            status: 'new',
            date_from: '',
            date_to: '',
            q: ''
        };

        var tbody = document.getElementById('inquiriesTableBody');
        var infoText = document.getElementById('inquiriesInfoText');
        var paginationEl = document.getElementById('inquiriesPagination');
        var selectAllCheckbox = document.getElementById('selectAllInquiries');
        var toastEl = document.getElementById('fiToast');
        var toastTimer = null;

        function showToast(msg, type) {
            toastEl.textContent = msg;
            toastEl.className = 'fi-toast show ' + (type || '');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(function() {
                toastEl.className = 'fi-toast';
            }, 3200);
        }

        function escHtml(str) {
            return String(str === null || str === undefined ? '' : str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function formatWebPage(url) {
            var u = String(url || '').trim();
            if (!u) return '.../';
            return u;
        }

        function buildFallbackModalHtml(item) {
            var rows = [
                ['Name', item.yourname],
                ['Email', item.inquiry_email],
                ['Phone', item.phone],
                ['Message', item.comments]
            ];
            var html = '<table class="table table-striped form-inquiry-details"><tbody>';
            rows.forEach(function(pair) {
                if (pair[1]) {
                    html += '<tr><td><p style="margin-bottom:10px;font-size:14px;line-height:1.6em;"><b>' + escHtml(pair[0]) + '</b><br>' + escHtml(pair[1]) + '</p></td></tr>';
                }
            });
            html += '</tbody></table>';
            return html;
        }

        function renderTable() {
            selectAllCheckbox.checked = false;

            if (!state.items || state.items.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" class="fi-empty-state">No form inquiries match your current filters.</td></tr>';
            } else {
                var html = '';
                state.items.forEach(function(item, idx) {
                    var webPage = formatWebPage(item.url_origin);
                    var webPageHtml = (webPage.indexOf('http') === 0 || webPage.indexOf('/') === 0)
                        ? '<a href="' + escHtml(webPage) + '" target="_blank" rel="noopener noreferrer">' + escHtml(webPage) + '</a>'
                        : escHtml(webPage);

                    var memberHtml = '';
                    if (item.inquiry_user_id > 0) {
                        var mName = item.member_display_name ? (' - ' + item.member_display_name) : '';
                        memberHtml = '<div class="fi-detail-line"><a class="fi-member-link" href="viewMembers.php?faction=view&userid=' + item.inquiry_user_id + '" target="_blank">Member ID #' + item.inquiry_user_id + escHtml(mName) + ' <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:10px;"></i></a></div>';
                    }

                    var ipVal = item.inquiry_ip ? escHtml(item.inquiry_ip) : 'N/A';
                    var archAction = item.inquiry_archived ? 'unarchive' : 'archive';
                    var archLabel = item.inquiry_archived ? 'Restore to New' : 'Archive';

                    html += '<tr data-inquiry-id="' + item.inquiry_id + '">';
                    html += '<td><input type="checkbox" class="inquiry-row-check" value="' + item.inquiry_id + '" aria-label="Select inquiry #' + item.inquiry_id + '"></td>';
                    html += '<td class="one-percent-width"><div class="fi-actions-stack">';
                    html += '<button type="button" class="btn-view-inquiry" data-idx="' + idx + '">View Full Inquiry</button>';
                    html += '<div class="fi-actions-row2">';
                    html += '<a class="btn-reply-inquiry" href="mailto:' + escHtml(item.inquiry_email) + '?subject=' + encodeURIComponent('Re: Your Inquiry #' + item.inquiry_id) + '"><i class="fa-solid fa-reply"></i> Reply</a>';
                    html += '<div class="fi-dropdown-wrap">';
                    html += '<button type="button" class="btn-row-actions row-actions-toggle">Actions <i class="fa-solid fa-caret-down"></i></button>';
                    html += '<div class="fi-dropdown-menu row-actions-menu">';
                    html += '<button type="button" class="row-archive-btn" data-id="' + item.inquiry_id + '" data-op="' + archAction + '"><i class="fa-solid fa-box-archive"></i> ' + archLabel + '</button>';
                    html += '<button type="button" class="row-delete-btn" data-id="' + item.inquiry_id + '" style="color:#c70a24;"><i class="fa-solid fa-xmark"></i> Delete</button>';
                    html += '</div></div></div></div></td>';

                    html += '<td><div class="fi-details-grid">';
                    html += '<div>';
                    html += '<div class="fi-detail-line"><strong>Submitted:</strong> ' + escHtml(item.formatted_date) + '</div>';
                    html += '<div class="fi-detail-line"><strong>Web Page:</strong> ' + webPageHtml + '</div>';
                    html += '<div class="fi-detail-line"><strong>Email:</strong> ' + escHtml(item.inquiry_email) + '</div>';
                    html += memberHtml;
                    html += '</div>';
                    html += '<div>';
                    html += '<div class="fi-detail-line"><strong>Inquiry ID:</strong> #' + item.inquiry_id + (item.bd_sync_id ? ' <span style="font-size:11px;color:#636f7c;" title="Synced with Main BD Inquiry #' + escHtml(item.bd_sync_id) + '">(BD #' + escHtml(item.bd_sync_id) + ')</span>' : '') + '</div>';
                    html += '<div class="fi-detail-line"><strong>Form Name:</strong> ' + escHtml(item.inquiry_form) + '</div>';
                    html += '<div class="fi-detail-line"><strong>IP Address:</strong> ' + ipVal + ' <span class="block-ip-badge" title="IP Address"><i class="fa-solid fa-ban"></i> IP</span></div>';
                    html += '</div></div></td>';

                    html += '<td class="one-percent-width"><div class="fi-notes-wrap">';
                    html += '<textarea class="inquiry-notes-textarea" placeholder="Add an internal note..." data-id="' + item.inquiry_id + '">' + escHtml(item.inquiry_notes || '') + '</textarea>';
                    html += '<button type="button" class="save-inquiry-notes" data-id="' + item.inquiry_id + '">Save Note</button>';
                    html += '<div class="save-note-feedback" id="noteFeedback-' + item.inquiry_id + '"></div>';
                    html += '</div></td>';
                    html += '</tr>';
                });
                tbody.innerHTML = html;
            }

            // Info text
            var start = state.total === 0 ? 0 : ((state.page - 1) * state.limit) + 1;
            var end = Math.min(state.total, state.page * state.limit);
            infoText.textContent = 'Showing ' + start + ' to ' + end + ' of ' + state.total + ' entries';

            // Pagination buttons
            var pagHtml = '<button type="button" class="paginate_button ' + (state.page <= 1 ? 'disabled' : '') + '" data-page="' + (state.page - 1) + '">Previous</button>';
            var maxPages = state.total_pages || 1;
            var pStart = Math.max(1, state.page - 2);
            var pEnd = Math.min(maxPages, pStart + 4);
            if (pEnd - pStart < 4) pStart = Math.max(1, pEnd - 4);
            for (var p = pStart; p <= pEnd; p++) {
                pagHtml += '<button type="button" class="paginate_button ' + (p === state.page ? 'current' : '') + '" data-page="' + p + '">' + p + '</button>';
            }
            pagHtml += '<button type="button" class="paginate_button ' + (state.page >= maxPages ? 'disabled' : '') + '" data-page="' + (state.page + 1) + '">Next</button>';
            paginationEl.innerHTML = pagHtml;
        }

        function loadInquiries(pageNum) {
            state.page = pageNum || 1;
            var params = new URLSearchParams({
                action: 'list',
                page: String(state.page),
                limit: String(state.limit),
                forms: state.forms.join(','),
                sender: state.sender,
                status: state.status,
                date_from: state.date_from,
                date_to: state.date_to,
                q: state.q
            });
            fetch('api-form-inquiries.php?' + params.toString(), { headers: { 'Accept': 'application/json' } })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res && res.status === 'success' && res.data) {
                        state.items = res.data.items || [];
                        state.total = res.data.total || 0;
                        state.page = res.data.page || 1;
                        state.total_pages = res.data.total_pages || 1;
                        renderTable();
                    } else {
                        showToast((res && res.message) || 'Failed to load inquiries.', 'error');
                    }
                })
                .catch(function() {
                    showToast('Network error loading inquiries.', 'error');
                });
        }

        // Open View Full Inquiry Modal
        var modal = document.getElementById('viewInquiryModal');
        var modalFormName = document.getElementById('modalFormName');
        var modalContent = document.getElementById('modalInquiryContent');

        function openInquiryModal(idx) {
            var item = state.items[idx];
            if (!item) return;
            modalFormName.textContent = item.inquiry_form || 'contact_form';
            modalContent.innerHTML = item.sanitized_content ? item.sanitized_content : buildFallbackModalHtml(item);
            modal.classList.add('open');
        }

        document.getElementById('closeInquiryModalBtn').addEventListener('click', function() {
            modal.classList.remove('open');
        });
        modal.addEventListener('click', function(e) {
            if (e.target === modal) modal.classList.remove('open');
        });

        // Table event delegation
        tbody.addEventListener('click', function(e) {
            var viewBtn = e.target.closest('.btn-view-inquiry');
            if (viewBtn) {
                openInquiryModal(parseInt(viewBtn.getAttribute('data-idx'), 10));
                return;
            }

            var rowToggle = e.target.closest('.row-actions-toggle');
            if (rowToggle) {
                e.stopPropagation();
                var menu = rowToggle.nextElementSibling;
                document.querySelectorAll('.row-actions-menu.open').forEach(function(m) {
                    if (m !== menu) m.classList.remove('open');
                });
                menu.classList.toggle('open');
                return;
            }

            var saveBtn = e.target.closest('.save-inquiry-notes');
            if (saveBtn) {
                var id = saveBtn.getAttribute('data-id');
                var ta = tbody.querySelector('.inquiry-notes-textarea[data-id="' + id + '"]');
                var fb = document.getElementById('noteFeedback-' + id);
                var fd = new FormData();
                fd.append('action', 'save_note');
                fd.append('inquiry_id', id);
                fd.append('inquiry_notes', ta ? ta.value : '');
                fd.append('csrf_token', csrfToken);
                saveBtn.disabled = true;
                fetch('api-form-inquiries.php', { method: 'POST', body: fd })
                    .then(function(r) { return r.json(); })
                    .then(function(res) {
                        if (res && res.status === 'success') {
                            if (fb) fb.textContent = 'Saved';
                            showToast('Internal note saved.', 'success');
                        } else {
                            showToast((res && res.message) || 'Failed to save note.', 'error');
                        }
                    })
                    .catch(function() { showToast('Network error saving note.', 'error'); })
                    .finally(function() { saveBtn.disabled = false; });
                return;
            }

            var archBtn = e.target.closest('.row-archive-btn');
            if (archBtn) {
                var id = archBtn.getAttribute('data-id');
                var op = archBtn.getAttribute('data-op');
                var fd = new FormData();
                fd.append('action', op);
                fd.append('inquiry_id', id);
                fd.append('csrf_token', csrfToken);
                fetch('api-form-inquiries.php', { method: 'POST', body: fd })
                    .then(function(r) { return r.json(); })
                    .then(function(res) {
                        if (res && res.status === 'success') {
                            showToast(res.message, 'success');
                            loadInquiries(state.page);
                        } else {
                            showToast((res && res.message) || 'Action failed.', 'error');
                        }
                    });
                return;
            }

            var delBtn = e.target.closest('.row-delete-btn');
            if (delBtn) {
                var id = delBtn.getAttribute('data-id');
                if (!confirm('Delete inquiry #' + id + ' from local Forms Inbox?')) return;
                var fd = new FormData();
                fd.append('action', 'delete');
                fd.append('inquiry_id', id);
                fd.append('csrf_token', csrfToken);
                fetch('api-form-inquiries.php', { method: 'POST', body: fd })
                    .then(function(r) { return r.json(); })
                    .then(function(res) {
                        if (res && res.status === 'success') {
                            showToast(res.message, 'success');
                            loadInquiries(state.page);
                        } else {
                            showToast((res && res.message) || 'Delete failed.', 'error');
                        }
                    });
            }
        });

        // Pagination click
        paginationEl.addEventListener('click', function(e) {
            var btn = e.target.closest('.paginate_button');
            if (!btn || btn.classList.contains('disabled') || btn.classList.contains('current')) return;
            var p = parseInt(btn.getAttribute('data-page'), 10);
            if (p >= 1 && p <= state.total_pages) {
                loadInquiries(p);
            }
        });

        // Select All checkbox
        selectAllCheckbox.addEventListener('change', function() {
            var checked = selectAllCheckbox.checked;
            tbody.querySelectorAll('.inquiry-row-check').forEach(function(cb) {
                cb.checked = checked;
            });
        });

        // Bulk Actions
        document.getElementById('applyBulkBtn').addEventListener('click', function() {
            var op = document.getElementById('bulkActionSelect').value;
            var ids = [];
            tbody.querySelectorAll('.inquiry-row-check:checked').forEach(function(cb) {
                ids.push(cb.value);
            });
            if (!op || ids.length === 0) {
                showToast('Select at least one inquiry and a bulk action.', 'error');
                return;
            }
            if (op === 'delete' && !confirm('Delete ' + ids.length + ' selected inquiry(s) from local database?')) {
                return;
            }
            var fd = new FormData();
            fd.append('action', 'bulk');
            fd.append('bulk_action', op);
            fd.append('csrf_token', csrfToken);
            ids.forEach(function(id) { fd.append('inquiry_ids[]', id); });
            fetch('api-form-inquiries.php', { method: 'POST', body: fd })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res && res.status === 'success') {
                        showToast(res.message, 'success');
                        loadInquiries(1);
                    } else {
                        showToast((res && res.message) || 'Bulk action failed.', 'error');
                    }
                });
        });

        // Filter Forms multiselect
        var filterFormsBtn = document.getElementById('filterFormsBtn');
        var filterFormsPopover = document.getElementById('filterFormsPopover');
        var filterFormsLabel = document.getElementById('filterFormsLabel');
        filterFormsBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            filterFormsPopover.classList.toggle('open');
        });
        function syncSelectedForms() {
            var sel = [];
            document.querySelectorAll('.filter-form-checkbox:checked').forEach(function(cb) {
                sel.push(cb.value);
            });
            state.forms = sel;
            filterFormsLabel.textContent = sel.length ? ('Forms (' + sel.length + ')') : 'Filter Forms';
            loadInquiries(1);
        }
        document.getElementById('filterFormsList').addEventListener('change', syncSelectedForms);
        document.getElementById('filterFormsSelectAll').addEventListener('click', function() {
            document.querySelectorAll('.filter-form-checkbox').forEach(function(cb) { cb.checked = true; });
            syncSelectedForms();
        });
        document.getElementById('filterFormsClear').addEventListener('click', function() {
            document.querySelectorAll('.filter-form-checkbox').forEach(function(cb) { cb.checked = false; });
            syncSelectedForms();
        });
        document.getElementById('filterFormsSearch').addEventListener('input', function(e) {
            var q = e.target.value.toLowerCase();
            document.querySelectorAll('#filterFormsList .fi-ms-item').forEach(function(lbl) {
                lbl.style.display = lbl.textContent.toLowerCase().indexOf(q) !== -1 ? 'flex' : 'none';
            });
        });

        // Sender & Status filters
        document.getElementById('senderFilterSelect').addEventListener('change', function(e) {
            state.sender = e.target.value;
            loadInquiries(1);
        });
        document.getElementById('statusFilterSelect').addEventListener('change', function(e) {
            state.status = e.target.value;
            loadInquiries(1);
        });

        // Date Filter Popover
        var dateDisplay = document.getElementById('dateRangeDisplay');
        var datePopover = document.getElementById('dateFilterPopover');
        dateDisplay.addEventListener('click', function(e) {
            e.stopPropagation();
            datePopover.classList.toggle('open');
        });
        document.getElementById('applyDateFilterBtn').addEventListener('click', function() {
            state.date_from = document.getElementById('dateFromInput').value;
            state.date_to = document.getElementById('dateToInput').value;
            dateDisplay.value = (state.date_from || state.date_to) ? ((state.date_from || '...') + ' to ' + (state.date_to || '...')) : '';
            datePopover.classList.remove('open');
            loadInquiries(1);
        });
        document.getElementById('clearDateFilterBtn').addEventListener('click', function() {
            document.getElementById('dateFromInput').value = '';
            document.getElementById('dateToInput').value = '';
            state.date_from = '';
            state.date_to = '';
            dateDisplay.value = '';
            datePopover.classList.remove('open');
            loadInquiries(1);
        });

        // Keyword search (debounced)
        var kwTimer = null;
        document.getElementById('keywordSearchInput').addEventListener('input', function(e) {
            clearTimeout(kwTimer);
            var val = e.target.value;
            kwTimer = setTimeout(function() {
                state.q = val;
                loadInquiries(1);
            }, 250);
        });

        // List Actions Dropdown
        var listActionsBtn = document.getElementById('listActionsBtn');
        var listActionsMenu = document.getElementById('listActionsMenu');
        listActionsBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            listActionsMenu.classList.toggle('open');
        });
        document.getElementById('exportResultsBtn').addEventListener('click', function() {
            var params = new URLSearchParams({
                action: 'export_csv',
                forms: state.forms.join(','),
                sender: state.sender,
                status: state.status,
                date_from: state.date_from,
                date_to: state.date_to,
                q: state.q
            });
            window.location.href = 'api-form-inquiries.php?' + params.toString();
            listActionsMenu.classList.remove('open');
        });
        document.getElementById('smartListInfoBtn').addEventListener('click', function() {
            listActionsMenu.classList.remove('open');
            showToast('Smart List creation is not exposed by Main BD API v2.', '');
        });

        // Refresh Live Site -> Sync from Main BD
        document.getElementById('refreshLiveSyncBtn').addEventListener('click', function() {
            var icon = document.getElementById('refreshLiveIcon');
            icon.classList.add('spinning');
            var fd = new FormData();
            fd.append('action', 'sync');
            fd.append('csrf_token', csrfToken);
            fetch('api-form-inquiries.php', { method: 'POST', body: fd })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res && res.status === 'success') {
                        showToast(res.message, 'success');
                        loadInquiries(1);
                    } else {
                        showToast((res && res.message) || 'Sync failed; showing cached inquiries.', 'error');
                    }
                })
                .catch(function() {
                    showToast('BD API unavailable; showing cached inquiries.', 'error');
                })
                .finally(function() {
                    icon.classList.remove('spinning');
                });
        });

        // Close open popovers on outside click
        document.addEventListener('click', function(e) {
            if (!e.target.closest('#listActionsMenu') && !e.target.closest('#listActionsBtn')) {
                listActionsMenu.classList.remove('open');
            }
            if (!e.target.closest('#filterFormsPopover') && !e.target.closest('#filterFormsBtn')) {
                filterFormsPopover.classList.remove('open');
            }
            if (!e.target.closest('#dateFilterPopover') && !e.target.closest('#dateRangeDisplay')) {
                datePopover.classList.remove('open');
            }
            if (!e.target.closest('.row-actions-menu') && !e.target.closest('.row-actions-toggle')) {
                document.querySelectorAll('.row-actions-menu.open').forEach(function(m) {
                    m.classList.remove('open');
                });
            }
        });

        // Initial render
        renderTable();
    })();
    </script>
</body>
</html>
