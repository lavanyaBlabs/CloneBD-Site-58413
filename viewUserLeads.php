<?php
// StitchShe Administration - Member Leads (viewUserLeads.php)
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api-user-leads.php';
requireAdminSession();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = (string)$_SESSION['csrf_token'];

$pdo = getDbConnection();
$syncNotice = null;
if (isset($_GET['sync']) && $_GET['sync'] === '1' && $pdo) {
    $syncNotice = syncLeadsFromBdApi($pdo);
}

$initialFilters = [
    'q'         => '',
    'date_from' => '',
    'date_to'   => '',
    'statuses'  => [],
    'activity'  => [],
    'top_id'    => 0,
    'sort_by'   => 'id',
    'sort_dir'  => 'desc',
];

$initialData = $pdo
    ? fetchLocalLeads($pdo, $initialFilters, 1, 50)
    : ['items' => [], 'total' => 0, 'page' => 1, 'limit' => 50, 'total_pages' => 1, 'settings' => ['max_matches' => 5, 'currency' => '₹', 'lead_price' => 35.00]];
$initialFacets = $pdo
    ? fetchLeadFilterFacets($pdo)
    : ['status_counts' => [], 'activity_counts' => [], 'top_categories' => []];

$leadSettings = $initialData['settings'] ?? ['max_matches' => 5, 'currency' => '₹', 'lead_price' => 35.00];
$currencySymbol = (string)($leadSettings['currency'] ?? '₹');
$headerLeadPrice = (float)($leadSettings['lead_price'] ?? 0.00);
if ($headerLeadPrice <= 0) {
    $headerLeadPrice = 35.00;
}
$statusMap = getLeadStatusMap();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StitchShe Administration - Member Leads</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --topbar-bg: #1b1c1e;
            --topbar-border: #14181d;
            --topbar-input-bg: #13171c;
            --topbar-input-border: #2c3540;
            --btn-blue: #2563eb;
            --btn-orange: #ea580c;
            --btn-navy: #1d2d44;
            --bdx-bg: #faf9f8;
            --bdx-surface: #ffffff;
            --bdx-surface-alt: #f2f1ee;
            --bdx-text: #1a1917;
            --bdx-text-secondary: #56534f;
            --bdx-muted: #726d68;
            --bdx-border: #d0cecc;
            --bdx-border-light: #e6e4e0;
            --bdx-brand: #0b5c55;
            --bdx-brand-dark: #08443f;
            --bdx-brand-soft: #dcebe7;
            --bdx-brand-border: #c2dcd6;
            --bdx-shadow-sm: 0 1px 2px rgba(28, 25, 23, 0.04);
            --bdx-shadow-pop: 0 8px 24px rgba(24, 23, 23, 0.12), 0 2px 6px rgba(24, 23, 23, 0.06);
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            background-color: var(--bdx-bg);
            color: var(--bdx-text);
            font-family: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 14px;
            line-height: 1.5;
        }

        /* Topbar matching existing localhost admin shell */
        .admin-topbar {
            background-color: var(--topbar-bg);
            border-bottom: 1px solid var(--topbar-border);
            color: #fff;
            position: sticky;
            top: 0;
            z-index: 1100;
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
            font-size: 16px;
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
            height: 28px;
        }
        .search-scope-select {
            background: transparent;
            color: #cbd5e1;
            border: none;
            border-right: 1px solid var(--topbar-input-border);
            padding: 0 8px;
            font-size: 12px;
            height: 100%;
            outline: none;
        }
        .search-input-field {
            background: transparent;
            border: none;
            color: #fff;
            padding: 0 10px;
            font-size: 12px;
            width: 180px;
            outline: none;
        }
        .search-btn {
            background: transparent;
            border: none;
            color: #94a3b8;
            padding: 0 10px;
            cursor: pointer;
        }
        .topbar-right { display: flex; align-items: center; gap: 10px; }
        .btn-quick-create {
            background: linear-gradient(135deg, #3b82f6, #6366f1);
            color: #fff;
            border: none;
            border-radius: 4px;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .btn-visit-website {
            background-color: var(--btn-orange);
            color: #fff;
            text-decoration: none;
            border-radius: 4px;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .account-dropdown-trigger {
            background: transparent;
            border: none;
            color: #e2e8f0;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
        }
        .user-avatar-circle {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #334155;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 600;
        }

        .admin-layout-container {
            padding-left: 220px;
            min-height: calc(100vh - 48px);
            transition: padding-left 0.2s ease;
        }
        .admin-main-content {
            padding: 10px 20px 80px 20px;
            max-width: 100%;
        }

        .topbar-subrow {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
            font-size: 11.5px;
            color: var(--bdx-muted);
        }
        .btn-refresh-live {
            background-color: var(--btn-navy);
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 5px 11px;
            font-size: 11.5px;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-refresh-live:hover { background-color: #243854; }
        .spinning { animation: bdxSpin 0.8s linear infinite; }
        @keyframes bdxSpin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }

        /* Page Header (bd:page-head) */
        .bd-page-head {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .bd-page-title {
            font-size: 24px;
            font-weight: 700;
            line-height: 32px;
            letter-spacing: -0.24px;
            color: var(--bdx-text);
            margin: 0;
        }
        .bd-page-desc {
            font-size: 13px;
            font-weight: 400;
            line-height: 20px;
            color: var(--bdx-text-secondary);
            margin: 4px 0 0 0;
            max-width: 672px;
        }
        .bd-page-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        /* Buttons */
        .bd-btn {
            height: 32px;
            padding: 0 12px;
            border: 1px solid var(--bdx-border);
            border-radius: 8px;
            background-color: var(--bdx-surface);
            color: var(--bdx-text);
            box-shadow: var(--bdx-shadow-sm);
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            line-height: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            white-space: nowrap;
            text-decoration: none;
            transition: background-color 0.12s ease, border-color 0.12s ease;
        }
        .bd-btn:hover { background-color: #f7f6f4; border-color: #bebbb7; }
        .bd-btn-new {
            background-color: var(--bdx-brand);
            border-color: var(--bdx-brand);
            color: #f5f4f2;
            font-weight: 500;
        }
        .bd-btn-new:hover { background-color: var(--bdx-brand-dark); border-color: var(--bdx-brand-dark); }
        .bd-btn-sm {
            height: 28px;
            padding: 0 12px;
            font-size: 12px;
            font-weight: 600;
            line-height: 12px;
            gap: 6px;
        }
        .bd-btn-icon {
            width: 32px;
            height: 32px;
            padding: 0;
        }
        .bd-btn-danger-outline {
            color: #b42318;
            border-color: #f3c6c3;
            background: #fff;
        }
        .bd-btn-danger-outline:hover { background: #fef3f2; }

        /* Table Card App */
        .bd-table-app {
            background: var(--bdx-surface);
            border: 1px solid var(--bdx-border-light);
            border-radius: 12px;
            box-shadow: var(--bdx-shadow-sm);
        }

        /* Filter Toolbar */
        .bd-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 12px 16px;
            border-bottom: 1px solid var(--bdx-border-light);
            flex-wrap: wrap;
        }
        .bd-toolbar-left {
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 1 1 auto;
            flex-wrap: wrap;
        }
        .bd-toolbar-right {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }
        .bd-input-wrap {
            position: relative;
            display: inline-flex;
            align-items: center;
        }
        .bd-input-icon {
            position: absolute;
            left: 11px;
            color: var(--bdx-muted);
            font-size: 13px;
            pointer-events: none;
        }
        .bd-input {
            height: 32px;
            padding: 2px 12px;
            border: 1px solid var(--bdx-border);
            border-radius: 8px;
            background: var(--bdx-surface);
            color: var(--bdx-text);
            font-family: inherit;
            font-size: 13px;
            font-weight: 400;
            line-height: 20px;
            box-shadow: var(--bdx-shadow-sm);
            outline: none;
        }
        .bd-input:focus { border-color: var(--bdx-brand); }
        .bd-search-input {
            width: 240px;
            max-width: 100%;
            padding-left: 32px;
        }
        .bd-date-input {
            width: 185px;
            padding-left: 32px;
            cursor: pointer;
        }
        .bd-combo-wrap { position: relative; display: inline-block; }
        .bd-combo-trigger {
            height: 32px;
            padding: 2px 28px 2px 12px;
            border: 1px solid var(--bdx-border);
            border-radius: 8px;
            background: var(--bdx-surface);
            color: var(--bdx-text);
            font-family: inherit;
            font-size: 13px;
            font-weight: 400;
            box-shadow: var(--bdx-shadow-sm);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='8' height='5' viewBox='0 0 8 5'%3E%3Cpath fill='%23726d68' d='M0 0l4 5 4-5z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 10px center;
        }
        .bd-combo-trigger.active-filter {
            border-color: var(--bdx-brand);
            background-color: #f4faf8;
            color: var(--bdx-brand-dark);
            font-weight: 500;
        }
        .bd-table-count {
            color: var(--bdx-text-secondary);
            font-size: 13px;
            font-variant-numeric: tabular-nums;
            min-width: 75px;
            text-align: right;
            margin-right: 4px;
        }

        /* Popovers & Dropdown Menus */
        .bd-popover {
            position: absolute;
            top: calc(100% + 6px);
            left: 0;
            min-width: 250px;
            background: var(--bdx-surface);
            border: 1px solid var(--bdx-border);
            border-radius: 10px;
            box-shadow: var(--bdx-shadow-pop);
            z-index: 1200;
            padding: 6px;
            display: none;
        }
        .bd-popover.right { left: auto; right: 0; }
        .bd-popover.open { display: block; }
        .bd-pop-group {
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: var(--bdx-muted);
            padding: 8px 10px 4px;
        }
        .bd-pop-item {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 8px;
            padding: 7px 10px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            color: var(--bdx-text);
            border: none;
            background: transparent;
            width: 100%;
            text-align: left;
            font-family: inherit;
        }
        .bd-pop-item:hover { background: #f5f4f2; }
        .bd-pop-item-left { display: flex; align-items: flex-start; gap: 8px; }
        .bd-pop-item-desc { display: block; font-size: 11.5px; color: var(--bdx-muted); margin-top: 2px; line-height: 1.35; }
        .bd-pop-count { font-size: 12px; color: var(--bdx-muted); font-variant-numeric: tabular-nums; }

        /* Table */
        .bd-table-scroll {
            width: 100%;
            overflow-x: auto;
        }
        .bd-table-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 13px;
            color: var(--bdx-text);
        }
        .bd-table-grid thead th {
            text-align: left;
            padding: 10px 12px;
            border-bottom: 1px solid var(--bdx-border-light);
            background: #faf9f8;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.6px;
            line-height: 18px;
            text-transform: uppercase;
            color: var(--bdx-text-secondary);
            white-space: nowrap;
        }
        .bd-table-sort {
            background: none;
            border: none;
            padding: 4px 8px;
            margin: -4px -8px;
            border-radius: 6px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            color: var(--bdx-text-secondary);
            display: inline-flex;
            align-items: center;
            gap: 4px;
            cursor: pointer;
        }
        .bd-table-sort:hover { background: #efede9; color: var(--bdx-text); }
        .bd-table-sort.active { color: var(--bdx-text); }

        .bd-table-grid tbody tr {
            transition: background-color 0.12s ease;
        }
        .bd-table-grid tbody tr:hover { background-color: #faf9f8; }
        .bd-table-grid tbody td {
            padding: 12px 10px;
            border-bottom: 1px solid var(--bdx-border-light);
            vertical-align: middle;
        }
        .bd-table-grid.compact tbody td {
            padding: 7px 12px;
        }
        .bd-check {
            width: 16px;
            height: 16px;
            border-radius: 4px;
            accent-color: var(--bdx-brand);
            cursor: pointer;
        }

        /* Status Chips */
        .bd-chip {
            height: 24px;
            padding: 0 8px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 600;
            line-height: 12px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border: 1px solid transparent;
            white-space: nowrap;
            font-family: inherit;
        }
        .bd-chip-btn { cursor: pointer; }
        .bd-chip-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            flex-shrink: 0;
        }
        .bd-tone-success { background: #e9f3ec; border-color: #c3ddca; color: #12692f; }
        .bd-tone-success .bd-chip-dot { background: #12692f; }
        .bd-tone-brand { background: #dcebe7; border-color: #c2dcd6; color: #08443f; }
        .bd-tone-brand .bd-chip-dot { background: #0b5c55; }
        .bd-tone-warning { background: #f9f0dd; border-color: #e6d3a6; color: #92610c; }
        .bd-tone-warning .bd-chip-dot { background: #92610c; }
        .bd-tone-info { background: #e8f0f9; border-color: #c4d7ee; color: #1d5fa8; }
        .bd-tone-info .bd-chip-dot { background: #1d5fa8; }
        .bd-tone-danger { background: #fdecec; border-color: #f4c7c7; color: #b42318; }
        .bd-tone-danger .bd-chip-dot { background: #b42318; }
        .bd-tone-neutral { background: #f2f1ee; border-color: #d6d3cd; color: #56534f; }
        .bd-tone-neutral .bd-chip-dot { background: #726d68; }

        /* Lead Column */
        .bd-lead-cell { max-width: 290px; }
        .bd-lead-title {
            color: var(--bdx-brand);
            font-size: 13px;
            font-weight: 600;
            line-height: 19.5px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            cursor: pointer;
            background: none;
            border: none;
            padding: 0;
            font-family: inherit;
            text-align: left;
        }
        .bd-lead-title:hover { text-decoration: underline; }
        .bd-lead-msg {
            font-size: 13px;
            color: var(--bdx-text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 270px;
        }
        .bd-lead-subline {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            color: var(--bdx-brand);
            font-weight: 500;
            line-height: 17px;
        }
        .bd-lead-email {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 12px;
        }
        .bd-copy-btn {
            opacity: 0;
            background: none;
            border: none;
            color: var(--bdx-muted);
            cursor: pointer;
            padding: 0 3px;
            font-size: 11px;
            transition: opacity 0.12s ease;
        }
        tr:hover .bd-copy-btn, .bd-copy-btn:focus { opacity: 1; }
        .bd-copy-btn:hover { color: var(--bdx-brand); }

        /* Sent To Column */
        .bd-member-btn {
            min-height: 32px;
            min-width: 155px;
            max-width: 230px;
            padding: 4px 10px 4px 4px;
            border-radius: 999px;
            background-color: var(--bdx-surface-alt);
            box-shadow: inset 0 0 0 1px #d6d3cd;
            border: none;
            color: var(--bdx-text);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            font-family: inherit;
            font-size: 13px;
            font-weight: 500;
        }
        .bd-member-btn:hover { background-color: #ebe9e4; }
        .bd-avatar-wrap {
            position: relative;
            width: 24px;
            height: 24px;
            flex-shrink: 0;
        }
        .bd-avatar-img, .bd-avatar-fallback {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            object-fit: cover;
            background: #dcd9d3;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 600;
            color: var(--bdx-text);
        }
        .bd-avatar-dot {
            position: absolute;
            right: -1px;
            bottom: -1px;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #16a34a;
            border: 1.5px solid #fff;
        }
        .bd-member-name {
            flex: 1;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            text-align: left;
        }
        .bd-table-sub {
            display: block;
            color: var(--bdx-muted);
            font-size: 12px;
            line-height: 17px;
            font-variant-numeric: tabular-nums;
            margin-top: 2px;
        }

        /* Matches Column */
        .bd-matches-wrap { position: relative; min-width: 130px; }
        .bd-matches-top {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .bd-progress-track {
            width: 56px;
            height: 6px;
            border-radius: 999px;
            background: #e6e4e0;
            overflow: hidden;
            flex-shrink: 0;
        }
        .bd-progress-fill {
            height: 100%;
            background: var(--bdx-brand);
            border-radius: 999px;
            transition: width 0.2s ease;
        }
        .bd-matches-tooltip {
            display: none;
            position: absolute;
            bottom: calc(100% + 6px);
            left: 0;
            background: #fff;
            border: 1px solid var(--bdx-border);
            border-radius: 10px;
            box-shadow: var(--bdx-shadow-pop);
            padding: 10px 12px;
            min-width: 175px;
            z-index: 1100;
            font-size: 12px;
        }
        .bd-matches-wrap:hover .bd-matches-tooltip { display: block; }
        .bd-mt-title { font-weight: 600; margin-bottom: 6px; color: var(--bdx-text); }
        .bd-mt-row { display: flex; justify-content: space-between; align-items: center; padding: 2px 0; color: var(--bdx-text-secondary); }

        /* Submitted & IP */
        .bd-date-main { display: block; color: var(--bdx-muted); font-size: 13px; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .bd-date-sub { display: block; color: var(--bdx-muted); font-size: 12px; font-variant-numeric: tabular-nums; }
        .bd-ip-link {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 13px;
            font-weight: 500;
            color: var(--bdx-brand);
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }
        .bd-country-badge {
            font-family: "Inter", sans-serif;
            font-size: 10px;
            font-weight: 700;
            padding: 1px 4px;
            border-radius: 3px;
            background: #f2f1ee;
            color: #56534f;
            border: 1px solid #d6d3cd;
        }

        /* Pagination Footer */
        .bd-pagination {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 16px;
            font-size: 13px;
            color: var(--bdx-text-secondary);
            flex-wrap: wrap;
            gap: 12px;
        }
        .bd-pag-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .bd-page-btn {
            min-width: 30px;
            height: 30px;
            padding: 0 8px;
            border: 1px solid var(--bdx-border);
            border-radius: 6px;
            background: #fff;
            color: var(--bdx-text);
            cursor: pointer;
            font-family: inherit;
            font-size: 13px;
        }
        .bd-page-btn.active {
            background: var(--bdx-brand);
            border-color: var(--bdx-brand);
            color: #fff;
            font-weight: 600;
        }
        .bd-page-btn:disabled { opacity: 0.45; cursor: not-allowed; }

        /* Slide-over Lead Details Drawer */
        .bd-drawer-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(24, 23, 23, 0.35);
            z-index: 4990;
            display: none;
        }
        .bd-drawer-backdrop.open { display: block; }
        .bd-drawer {
            position: fixed;
            top: 0;
            right: -680px;
            bottom: 0;
            width: 660px;
            max-width: 100vw;
            background: var(--bdx-bg);
            z-index: 5000;
            box-shadow: -10px 0 30px rgba(24, 23, 23, 0.13), -44px 0 96px rgba(24, 23, 23, 0.22);
            display: flex;
            flex-direction: column;
            transition: right 0.22s ease;
        }
        .bd-drawer.open { right: 0; }
        .bd-drawer-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 24px;
            background: #fff;
            border-bottom: 1px solid var(--bdx-border-light);
        }
        .bd-drawer-title-wrap { display: flex; align-items: center; gap: 10px; }
        .bd-drawer-title { font-size: 18px; font-weight: 700; margin: 0; }
        .bd-drawer-tabs {
            display: flex;
            gap: 20px;
            padding: 0 24px;
            background: #fff;
            border-bottom: 1px solid var(--bdx-border-light);
        }
        .bd-drawer-tab {
            background: none;
            border: none;
            border-bottom: 2px solid transparent;
            padding: 10px 2px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            color: var(--bdx-muted);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .bd-drawer-tab.active {
            color: var(--bdx-brand);
            border-bottom-color: var(--bdx-brand);
        }
        .bd-drawer-tab-count {
            background: #efede9;
            color: var(--bdx-text);
            border-radius: 999px;
            padding: 1px 7px;
            font-size: 11px;
        }
        .bd-drawer-body {
            flex: 1;
            overflow-y: auto;
            padding: 20px 24px;
        }
        .bd-drawer-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-bottom: 16px;
        }
        .bd-field-label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: var(--bdx-text);
            margin-bottom: 5px;
        }
        .bd-drawer-card {
            background: #fff;
            border: 1px solid var(--bdx-border-light);
            border-radius: 10px;
            padding: 14px 16px;
            margin-bottom: 16px;
        }
        .bd-kv-row {
            display: grid;
            grid-template-columns: 130px 1fr;
            gap: 10px;
            padding: 7px 0;
            border-bottom: 1px solid #f4f3f0;
            font-size: 13px;
        }
        .bd-kv-row:last-child { border-bottom: none; }
        .bd-kv-label { color: var(--bdx-muted); font-weight: 500; }
        .bd-kv-val { color: var(--bdx-text); word-break: break-word; }
        .bd-drawer-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 24px;
            background: #fff;
            border-top: 1px solid var(--bdx-border-light);
            gap: 8px;
        }

        /* Modal for New Lead */
        .bd-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(24, 23, 23, 0.45);
            z-index: 5100;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .bd-modal-backdrop.open { display: flex; }
        .bd-modal {
            background: #fff;
            border-radius: 12px;
            width: 520px;
            max-width: 100%;
            box-shadow: var(--bdx-shadow-pop);
            overflow: hidden;
        }
        .bd-modal-head {
            padding: 16px 20px;
            border-bottom: 1px solid var(--bdx-border-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .bd-modal-body { padding: 18px 20px; display: grid; gap: 12px; }
        .bd-modal-foot {
            padding: 12px 20px;
            border-top: 1px solid var(--bdx-border-light);
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            background: #faf9f8;
        }

        /* Toast */
        .bd-toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #1b1c1e;
            color: #fff;
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            z-index: 6000;
            box-shadow: var(--bdx-shadow-pop);
            display: none;
        }
        .bd-toast.show { display: block; }
        .bd-toast.error { background: #b42318; }
        .bd-toast.success { background: #0b5c55; }

        .col-hidden { display: none !important; }

        @media (max-width: 991px) {
            .mobile-toggle { display: inline-block; }
            .admin-layout-container { padding-left: 0; }
            .bd-drawer-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .admin-main-content { padding: 10px 12px 60px; }
            .bd-search-input, .bd-date-input { width: 100%; }
        }
    </style>
</head>
<body>

    <header class="admin-topbar">
        <div class="topbar-main-row">
            <div class="topbar-left">
                <button type="button" class="mobile-toggle" id="mobileSidebarBtn" aria-label="Toggle Menu" data-shell-menu="">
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
        <main class="admin-main-content" id="memberLeadsBdx">

            <div class="topbar-subrow">
                <span class="build-info-text">
                    Build Version: <strong>4.0</strong> &nbsp;|&nbsp; Website Time: <span id="liveClockDisplay"><?= date('D, M d Y g:i a') ?> UTC+05:30</span>
                </span>
                <button type="button" class="btn-refresh-live" id="refreshLiveSyncBtn" title="Synchronize latest leads and matches from Main BD">
                    <i class="fa-solid fa-rotate" id="refreshLiveIcon"></i> Refresh Live Site
                </button>
            </div>

            <?php if ($syncNotice && ($syncNotice['status'] ?? '') === 'error'): ?>
                <div class="bd-drawer-card" style="border-color:#f4c7c7; background:#fdecec; color:#b42318; margin-bottom:14px;">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    Sync notice: <?= htmlspecialchars((string)$syncNotice['message']) ?> (Showing locally cached leads.)
                </div>
            <?php endif; ?>

            <header class="bd-page-head">
                <div>
                    <h1 class="bd-page-title">Member Leads</h1>
                    <p class="bd-page-desc">Manage leads generated from member listings and the Get Matched form.</p>
                </div>
                <div class="bd-page-actions">
                    <button type="button" class="bd-btn" id="btnCreateSmartList">
                        <i class="fa-solid fa-list-ul"></i> Create Smart List
                    </button>
                    <button type="button" class="bd-btn" id="btnLeadSettings">
                        <i class="fa-solid fa-gear"></i> Lead Settings
                    </button>
                    <button type="button" class="bd-btn bd-btn-new" id="btnNewLead">
                        <i class="fa-solid fa-plus"></i> New Lead
                    </button>
                </div>
            </header>

            <div class="bd-table-app">
                <!-- Filter Toolbar -->
                <div class="bd-toolbar">
                    <div class="bd-toolbar-left">
                        <div class="bd-input-wrap">
                            <i class="fa-solid fa-magnifying-glass bd-input-icon"></i>
                            <input type="text" class="bd-input bd-search-input" id="leadSearchInput" placeholder="Search">
                        </div>

                        <div class="bd-combo-wrap">
                            <div class="bd-input-wrap">
                                <i class="fa-regular fa-calendar bd-input-icon"></i>
                                <input type="text" class="bd-input bd-date-input" id="dateFilterDisplay" placeholder="Date submitted" readonly>
                            </div>
                            <div class="bd-popover" id="dateFilterPopover" style="width:270px; padding:12px;">
                                <label class="bd-field-label">From Date</label>
                                <input type="date" class="bd-input" id="dateFromInput" style="width:100%; margin-bottom:10px;">
                                <label class="bd-field-label">To Date</label>
                                <input type="date" class="bd-input" id="dateToInput" style="width:100%; margin-bottom:12px;">
                                <div style="display:flex; justify-content:space-between;">
                                    <button type="button" class="bd-btn bd-btn-sm" id="clearDateBtn">Clear</button>
                                    <button type="button" class="bd-btn bd-btn-sm bd-btn-new" id="applyDateBtn">Apply</button>
                                </div>
                            </div>
                        </div>

                        <div class="bd-combo-wrap">
                            <button type="button" class="bd-combo-trigger" id="statusFilterBtn">Any status</button>
                            <div class="bd-popover" id="statusFilterPopover" style="width:240px;">
                                <div class="bd-pop-group">Open to Members</div>
                                <?php foreach ($statusMap as $code => $meta): if ($meta['group'] !== 'open') continue; ?>
                                    <label class="bd-pop-item">
                                        <span class="bd-pop-item-left">
                                            <input type="checkbox" class="status-filter-cb" value="<?= $code ?>">
                                            <span><?= htmlspecialchars($meta['label']) ?></span>
                                        </span>
                                        <span class="bd-pop-count" data-status-count="<?= $code ?>"><?= (int)($initialFacets['status_counts'][$code] ?? 0) ?></span>
                                    </label>
                                <?php endforeach; ?>
                                <div class="bd-pop-group">Closed to Members</div>
                                <?php foreach ($statusMap as $code => $meta): if ($meta['group'] !== 'closed') continue; ?>
                                    <label class="bd-pop-item">
                                        <span class="bd-pop-item-left">
                                            <input type="checkbox" class="status-filter-cb" value="<?= $code ?>">
                                            <span><?= htmlspecialchars($meta['label']) ?></span>
                                        </span>
                                        <span class="bd-pop-count" data-status-count="<?= $code ?>"><?= (int)($initialFacets['status_counts'][$code] ?? 0) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="bd-combo-wrap">
                            <button type="button" class="bd-combo-trigger" id="activityFilterBtn">Member Activity</button>
                            <div class="bd-popover" id="activityFilterPopover" style="width:310px;">
                                <?php
                                $activityDefs = [
                                    'no_accepts'         => ['No Accepts Yet', 'Open leads no member has accepted.'],
                                    'no_matches'         => ['No Matches Yet', 'Open leads not matched with any member.'],
                                    'waiting_on_members' => ['Waiting on Members', 'Open leads with pending member matches.'],
                                    'all_declined'       => ['All Matches Declined', 'Open leads every matched member declined.'],
                                    'partly_accepted'    => ['Partly Accepted', 'Open leads some members accepted.'],
                                    'fully_matched'      => ['Fully Matched', 'Open leads at max matches.'],
                                    'generated_revenue'  => ['Generated Revenue', 'Leads members paid for.'],
                                ];
                                foreach ($activityDefs as $key => [$label, $desc]):
                                ?>
                                    <label class="bd-pop-item">
                                        <span class="bd-pop-item-left">
                                            <input type="checkbox" class="activity-filter-cb" value="<?= $key ?>" style="margin-top:3px;">
                                            <span>
                                                <strong><?= htmlspecialchars($label) ?></strong>
                                                <span class="bd-pop-item-desc"><?= htmlspecialchars($desc) ?></span>
                                            </span>
                                        </span>
                                        <span class="bd-pop-count" data-activity-count="<?= $key ?>"><?= (int)($initialFacets['activity_counts'][$key] ?? 0) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="bd-combo-wrap">
                            <select class="bd-combo-trigger" id="topCategorySelect" aria-label="Top Category">
                                <option value="0">Top Category</option>
                                <?php foreach ($initialFacets['top_categories'] as $cat): ?>
                                    <option value="<?= (int)$cat['profession_id'] ?>"><?= htmlspecialchars((string)$cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="bd-toolbar-right">
                        <span class="bd-table-count" id="recordCountDisplay"><?= (int)$initialData['total'] ?> records</span>
                        <button type="button" class="bd-btn bd-btn-icon" id="exportCsvBtn" title="Export CSV">
                            <i class="fa-solid fa-download"></i>
                        </button>
                        <div class="bd-combo-wrap">
                            <button type="button" class="bd-btn bd-btn-icon" id="colVisBtn" title="Show or hide columns">
                                <i class="fa-solid fa-table-columns"></i>
                            </button>
                            <div class="bd-popover right" id="colVisPopover" style="width:190px;">
                                <label class="bd-pop-item"><span class="bd-pop-item-left"><input type="checkbox" class="col-vis-cb" data-col="status" checked> Status</span></label>
                                <label class="bd-pop-item"><span class="bd-pop-item-left"><input type="checkbox" class="col-vis-cb" data-col="sent_to" checked> Sent To</span></label>
                                <label class="bd-pop-item"><span class="bd-pop-item-left"><input type="checkbox" class="col-vis-cb" data-col="matches" checked> Matches</span></label>
                                <label class="bd-pop-item"><span class="bd-pop-item-left"><input type="checkbox" class="col-vis-cb" data-col="revenue" checked> Revenue</span></label>
                                <label class="bd-pop-item"><span class="bd-pop-item-left"><input type="checkbox" class="col-vis-cb" data-col="submitted" checked> Submitted</span></label>
                                <label class="bd-pop-item"><span class="bd-pop-item-left"><input type="checkbox" class="col-vis-cb" data-col="ip" checked> IP Address</span></label>
                            </div>
                        </div>
                        <button type="button" class="bd-btn bd-btn-icon" id="compactRowsBtn" title="Compact rows">
                            <i class="fa-solid fa-sliders"></i>
                        </button>
                    </div>
                </div>

                <!-- Leads Table -->
                <div class="bd-table-scroll">
                    <table class="bd-table-grid" id="leadsTableGrid">
                        <thead>
                            <tr>
                                <th style="width:38px;"><input type="checkbox" class="bd-check" id="selectAllCheckbox" aria-label="Select all"></th>
                                <th style="width:60px;">
                                    <button type="button" class="bd-table-sort active" data-sort="id">ID <i class="fa-solid fa-arrow-down"></i></button>
                                </th>
                                <th style="width:105px;"></th>
                                <th data-col="status" style="width:130px;">
                                    <button type="button" class="bd-table-sort" data-sort="status">Status <i class="fa-solid fa-sort"></i></button>
                                </th>
                                <th style="min-width:250px;">
                                    <button type="button" class="bd-table-sort" data-sort="lead">Lead <i class="fa-solid fa-sort"></i></button>
                                </th>
                                <th data-col="sent_to" style="min-width:190px;">Sent To</th>
                                <th data-col="matches" style="min-width:165px;">Matches</th>
                                <th data-col="revenue" style="width:110px;">
                                    <button type="button" class="bd-table-sort" data-sort="revenue" title="Default lead price">
                                        <i class="fa-regular fa-circle-question"></i> <?= htmlspecialchars($currencySymbol . number_format($headerLeadPrice, 2)) ?> <i class="fa-solid fa-sort"></i>
                                    </button>
                                </th>
                                <th data-col="submitted" style="width:125px;">
                                    <button type="button" class="bd-table-sort" data-sort="submitted">Submitted <i class="fa-solid fa-sort"></i></button>
                                </th>
                                <th data-col="ip" style="width:140px;">
                                    <button type="button" class="bd-table-sort" data-sort="ip">IP Address <i class="fa-solid fa-sort"></i></button>
                                </th>
                            </tr>
                        </thead>
                        <tbody id="leadsTableBody"></tbody>
                    </table>
                </div>

                <!-- Pagination Footer -->
                <div class="bd-pagination">
                    <div id="paginationRangeText">1–<?= count($initialData['items']) ?> of <?= (int)$initialData['total'] ?></div>
                    <div class="bd-pag-right">
                        <label style="display:inline-flex; align-items:center; gap:6px;">
                            Rows per page
                            <select class="bd-input" id="rowsPerPageSelect" style="height:30px; padding:0 8px;">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50" selected>50</option>
                                <option value="100">100</option>
                            </select>
                        </label>
                        <div id="paginationButtons" style="display:inline-flex; gap:4px;"></div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Lead Details Slide-Over Drawer -->
    <div class="bd-drawer-backdrop" id="drawerBackdrop"></div>
    <aside class="bd-drawer" id="leadDrawer" aria-hidden="true">
        <div class="bd-drawer-header">
            <div class="bd-drawer-title-wrap">
                <h2 class="bd-drawer-title" id="drawerLeadTitle">Lead #—</h2>
                <span id="drawerStatusChip"></span>
            </div>
            <div style="display:flex; gap:8px;">
                <button type="button" class="bd-btn" id="drawerCloseBtn">Close</button>
                <button type="button" class="bd-btn bd-btn-new" id="drawerSaveBtn">Save</button>
            </div>
        </div>
        <div class="bd-drawer-tabs">
            <button type="button" class="bd-drawer-tab active" data-tab="details">Details</button>
            <button type="button" class="bd-drawer-tab" data-tab="matches">Matches <span class="bd-drawer-tab-count" id="drawerMatchCount">0</span></button>
            <button type="button" class="bd-drawer-tab" data-tab="find_matches">Find Matches</button>
        </div>
        <div class="bd-drawer-body" id="drawerBody"></div>
        <div class="bd-drawer-footer">
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <button type="button" class="bd-btn bd-btn-sm" id="drawerCloneBtn"><i class="fa-regular fa-clone"></i> Clone Lead</button>
                <a class="bd-btn bd-btn-sm" id="drawerEmailBtn" href="#"><i class="fa-regular fa-envelope"></i> Email Submitter</a>
            </div>
            <button type="button" class="bd-btn bd-btn-sm bd-btn-danger-outline" id="drawerDeleteBtn"><i class="fa-regular fa-trash-can"></i> Delete Lead</button>
        </div>
    </aside>

    <!-- New Lead Modal -->
    <div class="bd-modal-backdrop" id="newLeadModal">
        <div class="bd-modal">
            <div class="bd-modal-head">
                <h3 style="margin:0; font-size:16px; font-weight:700;">New Lead</h3>
                <button type="button" class="bd-btn bd-btn-sm" id="closeNewLeadModal">Close</button>
            </div>
            <form id="newLeadForm">
                <div class="bd-modal-body">
                    <div>
                        <label class="bd-field-label">Visitor Name *</label>
                        <input type="text" class="bd-input" name="lead_name" required style="width:100%;">
                    </div>
                    <div>
                        <label class="bd-field-label">Email *</label>
                        <input type="email" class="bd-input" name="lead_email" required style="width:100%;">
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div>
                            <label class="bd-field-label">Phone Number</label>
                            <input type="text" class="bd-input" name="lead_phone" style="width:100%;">
                        </div>
                        <div>
                            <label class="bd-field-label">Location</label>
                            <input type="text" class="bd-input" name="lead_location" style="width:100%;">
                        </div>
                    </div>
                    <div>
                        <label class="bd-field-label">Top Category</label>
                        <select class="bd-input" name="top_id" style="width:100%;">
                            <option value="0">Select Top Category</option>
                            <?php foreach ($initialFacets['top_categories'] as $cat): ?>
                                <option value="<?= (int)$cat['profession_id'] ?>"><?= htmlspecialchars((string)$cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="bd-field-label">Message</label>
                        <textarea class="bd-input" name="lead_message" rows="3" style="width:100%; height:auto; padding:8px 12px;"></textarea>
                    </div>
                    <div>
                        <label class="bd-field-label">Note to Matched Members</label>
                        <input type="text" class="bd-input" name="lead_notes" style="width:100%;">
                    </div>
                </div>
                <div class="bd-modal-foot">
                    <button type="button" class="bd-btn" id="cancelNewLeadBtn">Cancel</button>
                    <button type="submit" class="bd-btn bd-btn-new" id="submitNewLeadBtn">Create Lead</button>
                </div>
            </form>
        </div>
    </div>

    <div class="bd-toast" id="bdToast"></div>

    <script>
    (function() {
        const csrfToken = <?= json_encode($csrfToken) ?>;
        const currencySymbol = <?= json_encode($currencySymbol) ?>;
        const statusMap = <?= json_encode($statusMap) ?>;
        let state = {
            items: <?= json_encode($initialData['items'], JSON_UNESCAPED_UNICODE) ?>,
            total: <?= (int)$initialData['total'] ?>,
            page: <?= (int)$initialData['page'] ?>,
            limit: <?= (int)$initialData['limit'] ?>,
            total_pages: <?= (int)$initialData['total_pages'] ?>,
            q: '',
            date_from: '',
            date_to: '',
            statuses: [],
            activity: [],
            top_id: 0,
            sort_by: 'id',
            sort_dir: 'desc',
            activeLead: null,
            activeDrawerTab: 'details'
        };

        const tbody = document.getElementById('leadsTableBody');
        const recordCountEl = document.getElementById('recordCountDisplay');
        const pagRangeEl = document.getElementById('paginationRangeText');
        const pagBtnsEl = document.getElementById('paginationButtons');
        const toastEl = document.getElementById('bdToast');

        function esc(str) {
            return String(str ?? '').replace(/[&<>"']/g, function(m) {
                return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];
            });
        }

        function showToast(msg, type) {
            toastEl.textContent = msg;
            toastEl.className = 'bd-toast show ' + (type || '');
            clearTimeout(toastEl._t);
            toastEl._t = setTimeout(function() { toastEl.classList.remove('show'); }, 3200);
        }

        function copyText(text, label) {
            if (!navigator.clipboard) return;
            navigator.clipboard.writeText(text).then(function() {
                showToast((label || 'Copied') + ': ' + text, 'success');
            });
        }

        function closeAllPopovers(except) {
            document.querySelectorAll('.bd-popover.open').forEach(function(p) {
                if (p !== except) p.classList.remove('open');
            });
        }

        function buildQueryParams(pageOverride) {
            const p = new URLSearchParams();
            p.set('page', String(pageOverride || state.page));
            p.set('limit', String(state.limit));
            if (state.q) p.set('q', state.q);
            if (state.date_from) p.set('date_from', state.date_from);
            if (state.date_to) p.set('date_to', state.date_to);
            if (state.statuses.length) p.set('statuses', state.statuses.join(','));
            if (state.activity.length) p.set('activity', state.activity.join(','));
            if (state.top_id > 0) p.set('top_id', String(state.top_id));
            p.set('sort_by', state.sort_by);
            p.set('sort_dir', state.sort_dir);
            return p;
        }

        function loadLeads(pageOverride) {
            const params = buildQueryParams(pageOverride);
            fetch('api-user-leads.php?' + params.toString())
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res && res.status === 'success' && res.data) {
                        state.items = res.data.items || [];
                        state.total = res.data.total || 0;
                        state.page = res.data.page || 1;
                        state.limit = res.data.limit || 50;
                        state.total_pages = res.data.total_pages || 1;
                        if (res.facets) updateFacets(res.facets);
                        renderTable();
                    }
                })
                .catch(function() { showToast('Failed to load leads.', 'error'); });
        }

        function updateFacets(facets) {
            if (facets.status_counts) {
                Object.keys(facets.status_counts).forEach(function(k) {
                    const el = document.querySelector('[data-status-count="' + k + '"]');
                    if (el) el.textContent = facets.status_counts[k];
                });
            }
            if (facets.activity_counts) {
                Object.keys(facets.activity_counts).forEach(function(k) {
                    const el = document.querySelector('[data-activity-count="' + k + '"]');
                    if (el) el.textContent = facets.activity_counts[k];
                });
            }
        }

        function renderStatusChip(statusCode, label, tone, withCaret) {
            return '<span class="bd-chip bd-tone-' + esc(tone) + '">' +
                '<span class="bd-chip-dot"></span>' +
                '<span>' + esc(label) + '</span>' +
                (withCaret ? ' <i class="fa-solid fa-chevron-down" style="font-size:9px; margin-left:2px;"></i>' : '') +
                '</span>';
        }

        function renderSentToCell(lead) {
            const matches = lead.matches || [];
            if (!matches.length) {
                return '<span style="color:var(--bdx-muted);">None</span>';
            }
            const first = matches[0];
            const extra = matches.length - 1;
            const initials = (first.display_name || 'M').trim().charAt(0).toUpperCase();
            const avatarHtml = first.avatar_url
                ? '<img class="bd-avatar-img" src="' + esc(first.avatar_url) + '" alt="" onerror="this.style.display=\'none\'; this.nextElementSibling.style.display=\'flex\';"><span class="bd-avatar-fallback" style="display:none;">' + esc(initials) + '</span>'
                : '<span class="bd-avatar-fallback">' + esc(initials) + '</span>';

            return '<div class="bd-combo-wrap">' +
                '<button type="button" class="bd-member-btn" data-member-pop="' + lead.lead_id + '">' +
                    '<span class="bd-avatar-wrap">' + avatarHtml + '<span class="bd-avatar-dot"></span></span>' +
                    '<span class="bd-member-name">' + esc(first.display_name) + '</span>' +
                    '<i class="fa-solid fa-chevron-down" style="font-size:10px; color:var(--bdx-muted);"></i>' +
                '</button>' +
                '<div class="bd-popover" id="memberPop-' + lead.lead_id + '" style="width:270px; padding:12px;">' +
                    '<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">' +
                        '<strong>#' + first.user_id + ' ' + esc(first.display_name) + '</strong>' +
                        '<span class="bd-chip bd-tone-' + (first.member_active ? 'success' : 'neutral') + '" style="height:20px; font-size:10.5px;">' + (first.member_active ? 'Active' : 'Inactive') + '</span>' +
                    '</div>' +
                    (first.subscription_name ? '<div style="font-size:12px; color:var(--bdx-brand); margin-bottom:6px;">' + esc(first.subscription_name) + '</div>' : '') +
                    (first.contact_name ? '<div style="font-size:12px; color:var(--bdx-text-secondary);">Contact: ' + esc(first.contact_name) + '</div>' : '') +
                    (first.email ? '<div style="font-size:12px; color:var(--bdx-text-secondary);">Email: ' + esc(first.email) + '</div>' : '') +
                    (first.phone ? '<div style="font-size:12px; color:var(--bdx-text-secondary);">Phone: ' + esc(first.phone) + '</div>' : '') +
                    (first.filename ? '<div style="margin-top:8px;"><a class="bd-btn bd-btn-sm" href="' + esc(first.filename) + '" target="_blank">View Live Profile</a></div>' : '') +
                '</div>' +
                '<span class="bd-table-sub">Member #' + first.user_id + (extra > 0 ? '<br>+' + extra + ' more' : '') + '</span>' +
            '</div>';
        }

        function renderMatchesCell(lead) {
            const matched = lead.matched_count || 0;
            const accepted = lead.accepted_count || 0;
            const pending = lead.pending_count || 0;
            const declined = lead.declined_count || 0;
            const maxM = lead.max_matches || 5;
            const pct = maxM > 0 ? Math.min(100, Math.round((matched / maxM) * 100)) : 0;

            const topLabel = matched > 0 ? (matched + ' / ' + maxM + ' matched') : 'No matches';
            let subLabel = accepted + ' / ' + maxM + ' accepted';
            if (pending > 0) subLabel += ' &middot; ' + pending + ' pending';
            const revStr = lead.revenue_total > 0 ? (currencySymbol + Number(lead.revenue_total).toFixed(2)) : 'None';

            return '<div class="bd-matches-wrap">' +
                '<div class="bd-matches-top">' +
                    '<span>' + topLabel + '</span>' +
                    '<div class="bd-progress-track"><div class="bd-progress-fill" style="width:' + pct + '%;"></div></div>' +
                '</div>' +
                '<span class="bd-table-sub">' + subLabel + '</span>' +
                '<div class="bd-matches-tooltip">' +
                    '<div class="bd-mt-title">Lead #' + lead.lead_id + ' Matches</div>' +
                    '<div class="bd-mt-row"><span>Matched</span><strong>' + matched + ' of ' + maxM + '</strong></div>' +
                    '<div class="bd-mt-row"><span>Accepted</span><strong>' + accepted + ' of ' + maxM + '</strong></div>' +
                    '<div class="bd-mt-row"><span>Pending</span><strong>' + pending + '</strong></div>' +
                    '<div class="bd-mt-row"><span>Declined</span><strong>' + declined + '</strong></div>' +
                    '<div class="bd-mt-row"><span>Revenue</span><strong>' + esc(revStr) + '</strong></div>' +
                '</div>' +
            '</div>';
        }

        function renderTable() {
            recordCountEl.textContent = state.total + ' records';
            const start = state.total === 0 ? 0 : ((state.page - 1) * state.limit + 1);
            const end = Math.min(state.total, state.page * state.limit);
            pagRangeEl.textContent = start + '–' + end + ' of ' + state.total;

            if (!state.items.length) {
                tbody.innerHTML = '<tr><td colspan="10" style="text-align:center; padding:42px 16px; color:var(--bdx-muted);">No member leads match your current filters.</td></tr>';
            } else {
                tbody.innerHTML = state.items.map(function(lead) {
                    const revHtml = lead.revenue_total > 0
                        ? '<span class="bd-chip bd-tone-success">' + esc(currencySymbol + Number(lead.revenue_total).toFixed(2)) + '</span>'
                        : '<span class="bd-chip bd-tone-neutral">None</span>';

                    const statusPopItems = Object.keys(statusMap).map(function(code) {
                        const m = statusMap[code];
                        const isSel = Number(code) === Number(lead.status);
                        return '<button type="button" class="bd-pop-item status-change-opt" data-lead-id="' + lead.lead_id + '" data-status="' + code + '">' +
                            '<span class="bd-pop-item-left">' +
                                '<input type="radio" ' + (isSel ? 'checked' : '') + ' style="pointer-events:none; margin-top:3px;">' +
                                renderStatusChip(code, m.label, m.tone, false) +
                            '</span>' +
                        '</button>';
                    }).join('');

                    return '<tr data-lead-row="' + lead.lead_id + '">' +
                        '<td><input type="checkbox" class="bd-check row-select-cb" value="' + lead.lead_id + '"></td>' +
                        '<td style="font-variant-numeric:tabular-nums;">' + lead.lead_id + '</td>' +
                        '<td>' +
                            '<div class="bd-combo-wrap">' +
                                '<button type="button" class="bd-btn bd-btn-sm row-actions-btn" data-lead-id="' + lead.lead_id + '">Actions <i class="fa-solid fa-chevron-down" style="font-size:10px;"></i></button>' +
                                '<div class="bd-popover" id="rowActions-' + lead.lead_id + '" style="width:180px;">' +
                                    '<button type="button" class="bd-pop-item act-view" data-lead-id="' + lead.lead_id + '"><span>View Details</span></button>' +
                                    '<button type="button" class="bd-pop-item act-clone" data-lead-id="' + lead.lead_id + '"><span>Clone Lead</span></button>' +
                                    '<a class="bd-pop-item" href="mailto:' + esc(lead.lead_email) + '" style="text-decoration:none;"><span>Email Submitter</span></a>' +
                                    '<button type="button" class="bd-pop-item act-delete" data-lead-id="' + lead.lead_id + '" style="color:#b42318;"><span>Delete Lead</span></button>' +
                                '</div>' +
                            '</div>' +
                        '</td>' +
                        '<td data-col="status">' +
                            '<div class="bd-combo-wrap">' +
                                '<button type="button" class="bd-chip bd-chip-btn bd-tone-' + esc(lead.status_tone) + ' row-status-btn" data-lead-id="' + lead.lead_id + '">' +
                                    '<span class="bd-chip-dot"></span><span>' + esc(lead.status_label) + '</span><i class="fa-solid fa-chevron-down" style="font-size:9px; margin-left:2px;"></i>' +
                                '</button>' +
                                '<div class="bd-popover" id="rowStatus-' + lead.lead_id + '" style="width:175px;">' + statusPopItems + '</div>' +
                            '</div>' +
                        '</td>' +
                        '<td class="bd-lead-cell">' +
                            '<button type="button" class="bd-lead-title open-drawer-btn" data-lead-id="' + lead.lead_id + '">' +
                                '<span>' + esc(lead.title) + '</span> <span aria-hidden="true">&rarr;</span>' +
                            '</button>' +
                            (lead.lead_message ? '<div class="bd-lead-msg" title="' + esc(lead.lead_message) + '">' + esc(lead.lead_message) + '</div>' : '') +
                            '<div class="bd-lead-subline">' +
                                '<span>' + esc(lead.lead_name) + '</span>' +
                                '<button type="button" class="bd-copy-btn" data-copy="' + esc(lead.lead_name) + '" title="Copy name"><i class="fa-regular fa-copy"></i></button>' +
                            '</div>' +
                            '<div class="bd-lead-subline">' +
                                '<span class="bd-lead-email">' + esc(lead.lead_email) + '</span>' +
                                '<button type="button" class="bd-copy-btn" data-copy="' + esc(lead.lead_email) + '" title="Copy email"><i class="fa-regular fa-copy"></i></button>' +
                            '</div>' +
                        '</td>' +
                        '<td data-col="sent_to">' + renderSentToCell(lead) + '</td>' +
                        '<td data-col="matches">' + renderMatchesCell(lead) + '</td>' +
                        '<td data-col="revenue">' + revHtml + '</td>' +
                        '<td data-col="submitted">' +
                            '<span class="bd-date-main">' + esc(lead.submitted_date) + '</span>' +
                            '<span class="bd-date-sub">' + esc(lead.submitted_time) + '</span>' +
                        '</td>' +
                        '<td data-col="ip">' +
                            '<span class="bd-ip-link">' +
                                (lead.country_sn ? '<span class="bd-country-badge">' + esc(lead.country_sn) + '</span>' : '') +
                                '<span>' + esc(lead.origin_ip || '—') + '</span>' +
                                (lead.origin_ip ? '<button type="button" class="bd-copy-btn" data-copy="' + esc(lead.origin_ip) + '" title="Copy IP"><i class="fa-regular fa-copy"></i></button>' : '') +
                            '</span>' +
                        '</td>' +
                    '</tr>';
                }).join('');
            }

            applyColumnVisibility();
            renderPagination();
        }

        function renderPagination() {
            let html = '<button type="button" class="bd-page-btn" data-page="' + (state.page - 1) + '" ' + (state.page <= 1 ? 'disabled' : '') + '>&lsaquo;</button>';
            for (let i = 1; i <= state.total_pages; i++) {
                if (i === 1 || i === state.total_pages || Math.abs(i - state.page) <= 1) {
                    html += '<button type="button" class="bd-page-btn ' + (i === state.page ? 'active' : '') + '" data-page="' + i + '">' + i + '</button>';
                }
            }
            html += '<button type="button" class="bd-page-btn" data-page="' + (state.page + 1) + '" ' + (state.page >= state.total_pages ? 'disabled' : '') + '>&rsaquo;</button>';
            pagBtnsEl.innerHTML = html;
        }

        function applyColumnVisibility() {
            document.querySelectorAll('.col-vis-cb').forEach(function(cb) {
                const col = cb.getAttribute('data-col');
                document.querySelectorAll('[data-col="' + col + '"]').forEach(function(el) {
                    el.classList.toggle('col-hidden', !cb.checked);
                });
            });
        }

        function openDrawer(leadId) {
            const lead = state.items.find(function(x) { return Number(x.lead_id) === Number(leadId); });
            if (!lead) return;
            state.activeLead = lead;
            state.activeDrawerTab = 'details';
            document.getElementById('drawerLeadTitle').textContent = 'Lead #' + lead.lead_id;
            document.getElementById('drawerStatusChip').innerHTML = renderStatusChip(lead.status, lead.status_label, lead.status_tone, false);
            document.getElementById('drawerMatchCount').textContent = String((lead.matches || []).length);
            document.getElementById('drawerEmailBtn').href = 'mailto:' + encodeURIComponent(lead.lead_email || '');
            document.querySelectorAll('.bd-drawer-tab').forEach(function(t) {
                t.classList.toggle('active', t.getAttribute('data-tab') === 'details');
            });
            renderDrawerBody();
            document.getElementById('drawerBackdrop').classList.add('open');
            const dr = document.getElementById('leadDrawer');
            dr.classList.add('open');
            dr.setAttribute('aria-hidden', 'false');
        }

        function closeDrawer() {
            document.getElementById('drawerBackdrop').classList.remove('open');
            const dr = document.getElementById('leadDrawer');
            dr.classList.remove('open');
            dr.setAttribute('aria-hidden', 'true');
        }

        function renderDrawerBody() {
            const lead = state.activeLead;
            if (!lead) return;
            const body = document.getElementById('drawerBody');

            if (state.activeDrawerTab === 'details') {
                const statusOpts = Object.keys(statusMap).map(function(code) {
                    return '<option value="' + code + '" ' + (Number(code) === Number(lead.status) ? 'selected' : '') + '>' + esc(statusMap[code].label) + '</option>';
                }).join('');

                body.innerHTML =
                    '<div class="bd-drawer-grid">' +
                        '<div>' +
                            '<label class="bd-field-label">Lead Status</label>' +
                            '<select class="bd-input" id="drawerStatusSelect" style="width:100%;">' + statusOpts + '</select>' +
                        '</div>' +
                        '<div>' +
                            '<label class="bd-field-label">Origin Page</label>' +
                            '<input type="text" class="bd-input" value="' + esc(lead.url_from || '—') + '" readonly style="width:100%; background:#f7f6f4;">' +
                        '</div>' +
                        '<div>' +
                            '<label class="bd-field-label">Date Submitted</label>' +
                            '<input type="text" class="bd-input" value="' + esc(lead.submitted_full) + '" readonly style="width:100%; background:#f7f6f4;">' +
                        '</div>' +
                        '<div>' +
                            '<label class="bd-field-label">Submitter IP</label>' +
                            '<div style="display:flex; gap:6px;">' +
                                '<input type="text" class="bd-input" value="' + esc(lead.origin_ip || '—') + '" readonly style="flex:1; background:#f7f6f4;">' +
                                '<button type="button" class="bd-btn bd-btn-sm" onclick="navigator.clipboard && navigator.clipboard.writeText(\'' + esc(lead.origin_ip) + '\')">Copy</button>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="bd-drawer-card">' +
                        (Array.isArray(lead.detail_fields) && lead.detail_fields.length > 0
                            ? lead.detail_fields.filter(function(df) {
                                return String(df.value || '').trim() !== '';
                              }).map(function(df) {
                                return '<div class="bd-kv-row"><div class="bd-kv-label">' + esc(df.label) + '</div><div class="bd-kv-val">' + esc(df.value) + '</div></div>';
                              }).join('')
                            : ('<div class="bd-kv-row"><div class="bd-kv-label">Name</div><div class="bd-kv-val">' + esc(lead.lead_name || '—') + '</div></div>' +
                               '<div class="bd-kv-row"><div class="bd-kv-label">Email</div><div class="bd-kv-val">' + esc(lead.lead_email || '—') + '</div></div>' +
                               '<div class="bd-kv-row"><div class="bd-kv-label">Phone Number</div><div class="bd-kv-val">' + esc(lead.lead_phone || '—') + '</div></div>' +
                               '<div class="bd-kv-row"><div class="bd-kv-label">Top Category</div><div class="bd-kv-val">' + esc(lead.top_category_name || '—') + '</div></div>' +
                               '<div class="bd-kv-row"><div class="bd-kv-label">Sub Category</div><div class="bd-kv-val">' + esc(lead.sub_category_name || '—') + '</div></div>' +
                               '<div class="bd-kv-row"><div class="bd-kv-label">Location</div><div class="bd-kv-val">' + esc(lead.lead_location || '—') + '</div></div>' +
                               (lead.budget_range_label ? '<div class="bd-kv-row"><div class="bd-kv-label">Budget Range</div><div class="bd-kv-val">' + esc(lead.budget_range_label) + '</div></div>' : '') +
                               '<div class="bd-kv-row"><div class="bd-kv-label">Message</div><div class="bd-kv-val">' + esc(lead.lead_message || '—') + '</div></div>')
                        ) +
                        '<div class="bd-kv-row"><div class="bd-kv-label">Form</div><div class="bd-kv-val">' + esc(lead.formname || '—') + '</div></div>' +
                    '</div>' +
                    '<div class="bd-drawer-card">' +
                        '<label class="bd-field-label">Note to Matched Members</label>' +
                        '<textarea class="bd-input" id="drawerNotesInput" rows="3" style="width:100%; height:auto; padding:8px 12px;">' + esc(lead.lead_notes || '') + '</textarea>' +
                        '<div style="font-size:12px; color:var(--bdx-muted); margin-top:6px;">Matched members see this with the lead details.</div>' +
                    '</div>';
            } else if (state.activeDrawerTab === 'matches') {
                const matches = lead.matches || [];
                const rowsHtml = matches.length
                    ? matches.map(function(m) {
                        return '<tr>' +
                            '<td>' + renderStatusChip(m.lead_status, m.status_label, m.status_tone, false) + '</td>' +
                            '<td><strong>' + esc(m.display_name) + '</strong><span class="bd-table-sub">Member #' + m.user_id + '</span></td>' +
                            '<td><span class="bd-table-sub">Matched: ' + esc(m.lead_matched) + '</span>' +
                                (m.lead_accepted !== '—' ? '<span class="bd-table-sub">Accepted: ' + esc(m.lead_accepted) + '</span>' : '') +
                            '</td>' +
                            '<td>' + (m.match_price > 0 ? esc(currencySymbol + m.match_price.toFixed(2)) : 'Free') + '</td>' +
                        '</tr>';
                    }).join('')
                    : '<tr><td colspan="4" style="text-align:center; padding:24px; color:var(--bdx-muted);">No member matches recorded for this lead.</td></tr>';

                body.innerHTML =
                    '<div class="bd-drawer-card" style="display:flex; justify-content:space-between; align-items:center;">' +
                        '<div><strong>Matched ' + lead.matched_count + ' of ' + lead.max_matches + '</strong> &middot; ' + lead.accepted_count + ' of ' + lead.max_matches + ' Accepted</div>' +
                        '<span class="bd-table-count">' + matches.length + ' records</span>' +
                    '</div>' +
                    '<div class="bd-drawer-card" style="padding:0; overflow:hidden;">' +
                        '<table class="bd-table-grid"><thead><tr><th>Status</th><th>Member</th><th>Details</th><th>Price</th></tr></thead><tbody>' + rowsHtml + '</tbody></table>' +
                    '</div>';
            } else {
                body.innerHTML = '<div class="bd-drawer-card">' +
                    '<p style="margin:0 0 8px; font-weight:600;">Find Matches</p>' +
                    '<p style="margin:0; font-size:13px; color:var(--bdx-text-secondary);">Automatic and manual lead matching is managed by Main BD\'s matching engine. Use <strong>Refresh Live Site</strong> to pull newly matched members from Main BD.</p>' +
                '</div>';
            }
        }

        function postLeadAction(formData) {
            formData.append('csrf_token', csrfToken);
            return fetch('api-user-leads.php', { method: 'POST', body: formData }).then(function(r) { return r.json(); });
        }

        // Event Delegation
        document.addEventListener('click', function(e) {
            const copyBtn = e.target.closest('.bd-copy-btn');
            if (copyBtn) {
                e.stopPropagation();
                copyText(copyBtn.getAttribute('data-copy') || '', 'Copied');
                return;
            }

            const openDrawerBtn = e.target.closest('.open-drawer-btn');
            if (openDrawerBtn) {
                closeAllPopovers();
                openDrawer(openDrawerBtn.getAttribute('data-lead-id'));
                return;
            }

            const rowActionsBtn = e.target.closest('.row-actions-btn');
            if (rowActionsBtn) {
                e.stopPropagation();
                const pop = document.getElementById('rowActions-' + rowActionsBtn.getAttribute('data-lead-id'));
                closeAllPopovers(pop);
                if (pop) pop.classList.toggle('open');
                return;
            }

            const rowStatusBtn = e.target.closest('.row-status-btn');
            if (rowStatusBtn) {
                e.stopPropagation();
                const pop = document.getElementById('rowStatus-' + rowStatusBtn.getAttribute('data-lead-id'));
                closeAllPopovers(pop);
                if (pop) pop.classList.toggle('open');
                return;
            }

            const memberBtn = e.target.closest('.bd-member-btn');
            if (memberBtn) {
                e.stopPropagation();
                const pop = document.getElementById('memberPop-' + memberBtn.getAttribute('data-member-pop'));
                closeAllPopovers(pop);
                if (pop) pop.classList.toggle('open');
                return;
            }

            const statusOpt = e.target.closest('.status-change-opt');
            if (statusOpt) {
                const lid = statusOpt.getAttribute('data-lead-id');
                const st = statusOpt.getAttribute('data-status');
                closeAllPopovers();
                const fd = new FormData();
                fd.append('action', 'update_status');
                fd.append('lead_id', lid);
                fd.append('status', st);
                postLeadAction(fd).then(function(res) {
                    if (res && res.status === 'success') {
                        showToast(res.message + (res.synced_to_bd ? ' (Synced to Main BD)' : ''), 'success');
                        loadLeads();
                    } else {
                        showToast((res && res.message) || 'Failed to update status.', 'error');
                    }
                });
                return;
            }

            const actView = e.target.closest('.act-view');
            if (actView) {
                closeAllPopovers();
                openDrawer(actView.getAttribute('data-lead-id'));
                return;
            }

            const actClone = e.target.closest('.act-clone');
            if (actClone) {
                closeAllPopovers();
                const fd = new FormData();
                fd.append('action', 'clone_lead');
                fd.append('lead_id', actClone.getAttribute('data-lead-id'));
                postLeadAction(fd).then(function(res) {
                    if (res && res.status === 'success') {
                        showToast(res.message, 'success');
                        loadLeads(1);
                    } else {
                        showToast((res && res.message) || 'Clone failed.', 'error');
                    }
                });
                return;
            }

            const actDelete = e.target.closest('.act-delete');
            if (actDelete) {
                closeAllPopovers();
                const lid = actDelete.getAttribute('data-lead-id');
                if (!confirm('Delete Lead #' + lid + '?')) return;
                const fd = new FormData();
                fd.append('action', 'delete_lead');
                fd.append('lead_id', lid);
                postLeadAction(fd).then(function(res) {
                    if (res && res.status === 'success') {
                        showToast(res.message, 'success');
                        loadLeads();
                    } else {
                        showToast((res && res.message) || 'Delete failed.', 'error');
                    }
                });
                return;
            }

            const pageBtn = e.target.closest('.bd-page-btn');
            if (pageBtn && !pageBtn.disabled) {
                loadLeads(Number(pageBtn.getAttribute('data-page')));
                return;
            }

            if (!e.target.closest('.bd-combo-wrap')) {
                closeAllPopovers();
            }
        });

        // Toolbar controls
        let searchTimer = null;
        document.getElementById('leadSearchInput').addEventListener('input', function() {
            state.q = this.value.trim();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function() { loadLeads(1); }, 260);
        });

        ['dateFilterDisplay', 'statusFilterBtn', 'activityFilterBtn', 'colVisBtn'].forEach(function(id) {
            const popMap = {
                dateFilterDisplay: 'dateFilterPopover',
                statusFilterBtn: 'statusFilterPopover',
                activityFilterBtn: 'activityFilterPopover',
                colVisBtn: 'colVisPopover'
            };
            document.getElementById(id).addEventListener('click', function(e) {
                e.stopPropagation();
                const pop = document.getElementById(popMap[id]);
                closeAllPopovers(pop);
                pop.classList.toggle('open');
            });
        });

        document.getElementById('applyDateBtn').addEventListener('click', function() {
            state.date_from = document.getElementById('dateFromInput').value;
            state.date_to = document.getElementById('dateToInput').value;
            document.getElementById('dateFilterDisplay').value = (state.date_from || state.date_to)
                ? ((state.date_from || '...') + ' to ' + (state.date_to || '...'))
                : '';
            closeAllPopovers();
            loadLeads(1);
        });

        document.getElementById('clearDateBtn').addEventListener('click', function() {
            document.getElementById('dateFromInput').value = '';
            document.getElementById('dateToInput').value = '';
            document.getElementById('dateFilterDisplay').value = '';
            state.date_from = '';
            state.date_to = '';
            closeAllPopovers();
            loadLeads(1);
        });

        document.querySelectorAll('.status-filter-cb').forEach(function(cb) {
            cb.addEventListener('change', function() {
                state.statuses = Array.from(document.querySelectorAll('.status-filter-cb:checked')).map(function(x) { return x.value; });
                const btn = document.getElementById('statusFilterBtn');
                btn.textContent = state.statuses.length ? ('Status (' + state.statuses.length + ')') : 'Any status';
                btn.classList.toggle('active-filter', state.statuses.length > 0);
                loadLeads(1);
            });
        });

        document.querySelectorAll('.activity-filter-cb').forEach(function(cb) {
            cb.addEventListener('change', function() {
                state.activity = Array.from(document.querySelectorAll('.activity-filter-cb:checked')).map(function(x) { return x.value; });
                const btn = document.getElementById('activityFilterBtn');
                btn.textContent = state.activity.length ? ('Activity (' + state.activity.length + ')') : 'Member Activity';
                btn.classList.toggle('active-filter', state.activity.length > 0);
                loadLeads(1);
            });
        });

        document.getElementById('topCategorySelect').addEventListener('change', function() {
            state.top_id = Number(this.value || 0);
            loadLeads(1);
        });

        document.getElementById('rowsPerPageSelect').addEventListener('change', function() {
            state.limit = Number(this.value || 50);
            loadLeads(1);
        });

        document.querySelectorAll('.bd-table-sort').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const col = this.getAttribute('data-sort');
                if (state.sort_by === col) {
                    state.sort_dir = state.sort_dir === 'desc' ? 'asc' : 'desc';
                } else {
                    state.sort_by = col;
                    state.sort_dir = 'desc';
                }
                document.querySelectorAll('.bd-table-sort').forEach(function(b) { b.classList.remove('active'); });
                this.classList.add('active');
                loadLeads(1);
            });
        });

        document.querySelectorAll('.col-vis-cb').forEach(function(cb) {
            cb.addEventListener('change', applyColumnVisibility);
        });

        document.getElementById('compactRowsBtn').addEventListener('click', function() {
            document.getElementById('leadsTableGrid').classList.toggle('compact');
        });

        document.getElementById('exportCsvBtn').addEventListener('click', function() {
            const params = buildQueryParams(1);
            params.set('action', 'export_csv');
            window.location.href = 'api-user-leads.php?' + params.toString();
        });

        document.getElementById('selectAllCheckbox').addEventListener('change', function() {
            const checked = this.checked;
            document.querySelectorAll('.row-select-cb').forEach(function(cb) { cb.checked = checked; });
        });

        // Unsupported top-right modules: report honestly without fake success
        document.getElementById('btnCreateSmartList').addEventListener('click', function() {
            showToast('Smart Lists module is managed on Main BD and not yet available locally.', '');
        });
        document.getElementById('btnLeadSettings').addEventListener('click', function() {
            showToast('Lead Settings module is managed on Main BD and not yet available locally.', '');
        });

        // New Lead Modal
        document.getElementById('btnNewLead').addEventListener('click', function() {
            document.getElementById('newLeadModal').classList.add('open');
        });
        ['closeNewLeadModal', 'cancelNewLeadBtn'].forEach(function(id) {
            document.getElementById(id).addEventListener('click', function() {
                document.getElementById('newLeadModal').classList.remove('open');
            });
        });
        document.getElementById('newLeadForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const fd = new FormData(this);
            fd.append('action', 'create_lead');
            postLeadAction(fd).then(function(res) {
                if (res && res.status === 'success') {
                    document.getElementById('newLeadModal').classList.remove('open');
                    document.getElementById('newLeadForm').reset();
                    showToast(res.message, 'success');
                    loadLeads(1);
                } else {
                    showToast((res && res.message) || 'Failed to create lead.', 'error');
                }
            });
        });

        // Drawer events
        document.getElementById('drawerCloseBtn').addEventListener('click', closeDrawer);
        document.getElementById('drawerBackdrop').addEventListener('click', closeDrawer);
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && document.getElementById('leadDrawer').classList.contains('open')) {
                closeDrawer();
            }
        });
        document.querySelectorAll('.bd-drawer-tab').forEach(function(tab) {
            tab.addEventListener('click', function() {
                state.activeDrawerTab = this.getAttribute('data-tab');
                document.querySelectorAll('.bd-drawer-tab').forEach(function(t) { t.classList.remove('active'); });
                this.classList.add('active');
                renderDrawerBody();
            });
        });
        document.getElementById('drawerSaveBtn').addEventListener('click', function() {
            if (!state.activeLead) return;
            const stEl = document.getElementById('drawerStatusSelect');
            const notesEl = document.getElementById('drawerNotesInput');
            const fd = new FormData();
            fd.append('action', 'save_details');
            fd.append('lead_id', String(state.activeLead.lead_id));
            if (stEl) fd.append('status', stEl.value);
            if (notesEl) fd.append('lead_notes', notesEl.value);
            postLeadAction(fd).then(function(res) {
                if (res && res.status === 'success') {
                    showToast(res.message + (res.synced_to_bd ? ' (Synced to Main BD)' : ''), 'success');
                    closeDrawer();
                    loadLeads();
                } else {
                    showToast((res && res.message) || 'Save failed.', 'error');
                }
            });
        });
        document.getElementById('drawerCloneBtn').addEventListener('click', function() {
            if (!state.activeLead) return;
            const fd = new FormData();
            fd.append('action', 'clone_lead');
            fd.append('lead_id', String(state.activeLead.lead_id));
            postLeadAction(fd).then(function(res) {
                if (res && res.status === 'success') {
                    showToast(res.message, 'success');
                    closeDrawer();
                    loadLeads(1);
                }
            });
        });
        document.getElementById('drawerDeleteBtn').addEventListener('click', function() {
            if (!state.activeLead) return;
            if (!confirm('Delete Lead #' + state.activeLead.lead_id + '?')) return;
            const fd = new FormData();
            fd.append('action', 'delete_lead');
            fd.append('lead_id', String(state.activeLead.lead_id));
            postLeadAction(fd).then(function(res) {
                if (res && res.status === 'success') {
                    showToast(res.message, 'success');
                    closeDrawer();
                    loadLeads();
                }
            });
        });

        // Refresh Live Site -> Sync from Main BD
        document.getElementById('refreshLiveSyncBtn').addEventListener('click', function() {
            const icon = document.getElementById('refreshLiveIcon');
            icon.classList.add('spinning');
            const fd = new FormData();
            fd.append('action', 'sync');
            postLeadAction(fd).then(function(res) {
                if (res && res.status === 'success') {
                    showToast(res.message, 'success');
                    loadLeads(1);
                } else {
                    showToast((res && res.message) || 'Sync failed; showing cached leads.', 'error');
                }
            }).catch(function() {
                showToast('BD API unavailable; showing cached leads.', 'error');
            }).finally(function() {
                icon.classList.remove('spinning');
            });
        });

        renderTable();
    })();
    </script>
</body>
</html>
