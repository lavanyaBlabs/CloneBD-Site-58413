<?php
// StitchShe Administration - Member Management (viewMembers.php)
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api-members.php';
requireAdminSession();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = (string)$_SESSION['csrf_token'];

$pdo = getDbConnection();
$initialFacets = $pdo ? fetchMemberFilterFacets($pdo) : [
    'plans' => [], 'top_categories' => [], 'sub_categories' => [], 'sub_sub_categories' => [],
    'statuses' => [], 'joined_via' => [], 'forms' => [], 'tags' => [], 'ip_countries' => [],
    'pending_geocode' => 0, 'currency' => '₹',
];
$initialPlans = [];
$rawSubParam = $_GET['subscription'] ?? '';
if (is_array($rawSubParam)) {
    $initialPlans = array_values(array_filter(array_map('intval', $rawSubParam), static fn($v) => $v > 0));
} elseif (is_string($rawSubParam) && trim($rawSubParam) !== '') {
    foreach (explode(',', $rawSubParam) as $part) {
        $pid = (int)trim($part);
        if ($pid > 0) {
            $initialPlans[] = $pid;
        }
    }
}
$initialPlans = array_values(array_unique($initialPlans));

$initialFilters = ['sort' => 'id_desc'];
if (!empty($initialPlans)) {
    $initialFilters['plans'] = $initialPlans;
}
$initialData = $pdo ? fetchLocalMembers($pdo, $initialFilters, 1, 50) : [
    'items' => [], 'total' => 0, 'page' => 1, 'limit' => 50, 'total_pages' => 1, 'from' => 0, 'to' => 0, 'currency' => '₹', 'pending_geocode' => 0,
];
$websiteTime = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('D, M j Y h:i a \U\T\C+05:30');
$publicUrl = defined('BD_PUBLIC_URL') ? rtrim(BD_PUBLIC_URL, '/') : 'https://stitchshe.directoryup.com';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StitchShe Administration Console - Member Management</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --vm-topbar-bg: #1b1c1e;
            --vm-bg: #ffffff;
            --vm-border: #d2d6dc;
            --vm-border-light: #e5e7eb;
            --vm-text: #1f2937;
            --vm-muted: #6b7280;
            --vm-link: #1d6ec9;
            --vm-teal: #00897b;
            --vm-teal-hover: #007568;
            --vm-navy: #1d3247;
            --vm-navy-bar: #213242;
            --vm-blue-btn: #1f6ed4;
            --vm-blue-btn-hover: #185ab0;
            --vm-orange: #ea580c;
            --vm-purple-a: #3b4be3;
            --vm-purple-b: #7428c9;
            --vm-red-text: #a61b1b;
            --vm-danger: #dc2626;
        }

        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            background: var(--vm-bg);
            color: var(--vm-text);
            font-family: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 13px;
            line-height: 1.45;
        }

        /* ============================================================
           TOP BAR (40px height matches sidebar.php top offset)
           ============================================================ */
        .top_menu {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 40px;
            background: var(--vm-topbar-bg);
            color: #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 14px;
            z-index: 10050;
            border-bottom: 1px solid #111315;
            gap: 12px;
        }
        .vm-top-left {
            display: flex;
            align-items: center;
            gap: 18px;
            min-width: 0;
        }
        .vm-switch-link {
            color: #d1d5db;
            text-decoration: none;
            font-size: 12.5px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }
        .vm-switch-link:hover { color: #fff; }
        .vm-global-search {
            display: flex;
            align-items: center;
            background: #141517;
            border: 1px solid #30343a;
            border-radius: 4px;
            height: 28px;
            overflow: hidden;
            width: 300px;
            max-width: 36vw;
        }
        .vm-global-search select {
            background: #141517;
            color: #e5e7eb;
            border: none;
            border-right: 1px solid #30343a;
            padding: 0 8px;
            font-size: 12px;
            height: 100%;
            outline: none;
            cursor: pointer;
        }
        .vm-global-search input {
            flex: 1;
            min-width: 0;
            background: transparent;
            border: none;
            color: #fff;
            padding: 0 8px;
            font-size: 12px;
            outline: none;
        }
        .vm-global-search input::placeholder { color: #8c95a3; }
        .vm-global-search button {
            background: transparent;
            border: none;
            color: #9ca3af;
            padding: 0 8px;
            cursor: pointer;
            height: 100%;
        }
        .vm-top-right {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .vm-butler-pill {
            background: linear-gradient(90deg, #4f46e5, #8b5cf6);
            color: #fff;
            border: none;
            border-radius: 4px;
            height: 26px;
            padding: 0 11px;
            font-size: 11.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
        }
        .vm-visit-btn {
            background: var(--vm-orange);
            color: #fff;
            text-decoration: none;
            border-radius: 4px;
            height: 26px;
            padding: 0 11px;
            font-size: 11.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
        }
        .vm-visit-btn:hover { background: #c2410c; color: #fff; }
        .vm-account-link {
            color: #d1d5db;
            font-size: 12px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 0 6px;
            text-decoration: none;
            white-space: nowrap;
        }
        .vm-account-link:hover { color: #fff; }

        /* ============================================================
           MAIN WORKSPACE
           ============================================================ */
        .vm-main {
            margin-left: 200px;
            padding-top: 40px;
            min-height: 100vh;
            background: #f5f6f8;
            transition: margin-left 0.2s ease;
        }
        .main_sidemenu:not(.open) ~ .vm-main {
            margin-left: 55px;
        }
        .vm-meta-bar {
            background: #ffffff;
            border-bottom: 1px solid #e6e8ec;
            padding: 6px 20px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 14px;
            font-size: 11.5px;
            color: #4b5563;
            flex-wrap: wrap;
        }
        .vm-meta-bar strong { color: #1f2937; font-weight: 600; }
        .vm-meta-btn {
            background: #1f3347;
            color: #fff;
            border: none;
            border-radius: 3px;
            padding: 4px 10px;
            font-size: 11.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            text-decoration: none;
        }
        .vm-meta-btn:hover { background: #142230; color: #fff; }
        .vm-meta-btn.vm-sync-btn {
            background: #0b5c55;
        }
        .vm-meta-btn.vm-sync-btn:hover { background: #08443f; }

        .vm-page-card {
            background: #ffffff;
            padding: 18px 20px 30px 20px;
        }

        /* ============================================================
           TOP FILTER + ACTION RAIL
           ============================================================ */
        .vm-top-grid {
            display: flex;
            gap: 24px;
            align-items: flex-start;
            margin-bottom: 18px;
        }
        .vm-filters-wrap {
            flex: 1;
            min-width: 0;
        }
        .vm-filter-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 8px 10px;
        }
        .vm-input,
        .vm-select {
            width: 100%;
            height: 36px;
            padding: 0 10px;
            border: 1px solid #d4d8df;
            border-radius: 4px;
            background: #ffffff;
            color: #1f2937;
            font-size: 12.5px;
            font-family: inherit;
            outline: none;
            transition: border-color 0.12s ease, box-shadow 0.12s ease;
        }
        .vm-input::placeholder { color: #8c95a3; }
        .vm-input:focus, .vm-select:focus {
            border-color: var(--vm-blue-btn);
            box-shadow: 0 0 0 2px rgba(31, 110, 212, 0.12);
        }
        .vm-search-btn {
            grid-column: span 3;
            height: 36px;
            background: var(--vm-blue-btn);
            color: #ffffff;
            border: none;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .vm-search-btn:hover { background: var(--vm-blue-btn-hover); }

        /* Custom Multi-Select Dropdown */
        .vm-ms {
            position: relative;
            width: 100%;
        }
        .vm-ms-btn {
            width: 100%;
            height: 36px;
            padding: 0 24px 0 10px;
            border: 1px solid #d4d8df;
            border-radius: 4px;
            background: #ffffff;
            color: #1f2937;
            font-size: 12.5px;
            font-family: inherit;
            text-align: left;
            cursor: pointer;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            position: relative;
        }
        .vm-ms-btn::after {
            content: "\f0d7";
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            position: absolute;
            right: 9px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 11px;
            color: #374151;
        }
        .vm-ms-btn.has-selection {
            border-color: var(--vm-blue-btn);
            background: #f0f6ff;
            font-weight: 600;
            color: #124a94;
        }
        .vm-ms-menu {
            display: none;
            position: absolute;
            top: calc(100% + 2px);
            left: 0;
            min-width: 220px;
            width: 100%;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.14);
            z-index: 600;
            padding: 6px;
        }
        .vm-ms.open .vm-ms-menu { display: block; }
        .vm-ms-search {
            width: 100%;
            height: 28px;
            border: 1px solid #d1d5db;
            border-radius: 3px;
            padding: 0 8px;
            font-size: 12px;
            margin-bottom: 5px;
            outline: none;
        }
        .vm-ms-tools {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            margin-bottom: 4px;
            padding: 0 2px;
        }
        .vm-ms-tools button {
            background: none;
            border: none;
            color: var(--vm-link);
            cursor: pointer;
            padding: 0;
            font-size: 11px;
            font-weight: 600;
        }
        .vm-ms-list {
            max-height: 190px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .vm-ms-item {
            display: flex;
            align-items: center;
            gap: 7px;
            padding: 4px 6px;
            border-radius: 3px;
            font-size: 12px;
            color: #1f2937;
            cursor: pointer;
            user-select: none;
        }
        .vm-ms-item:hover { background: #f3f4f6; }
        .vm-ms-item input { margin: 0; cursor: pointer; }
        .vm-ms-empty { padding: 6px; color: #9ca3af; font-size: 11.5px; text-align: center; }

        /* Date Range Compact Input */
        .vm-daterange-wrap { position: relative; }
        .vm-daterange-pop {
            display: none;
            position: absolute;
            top: calc(100% + 2px);
            right: 0;
            width: 240px;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.14);
            padding: 10px;
            z-index: 600;
        }
        .vm-daterange-wrap.open .vm-daterange-pop { display: block; }
        .vm-daterange-pop label {
            display: block;
            font-size: 11px;
            font-weight: 600;
            color: #4b5563;
            margin-bottom: 3px;
        }
        .vm-daterange-pop input[type="date"] {
            width: 100%;
            height: 30px;
            border: 1px solid #d1d5db;
            border-radius: 3px;
            padding: 0 6px;
            font-size: 12px;
            margin-bottom: 8px;
        }
        .vm-daterange-actions {
            display: flex;
            justify-content: space-between;
            gap: 6px;
        }

        /* Right Stacked Action Rail */
        .vm-action-rail {
            width: 268px;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            gap: 9px;
        }
        .vm-add-btn {
            width: 100%;
            height: 68px;
            background: var(--vm-teal);
            color: #ffffff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            font-weight: 700;
            font-size: 13px;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            transition: background 0.15s ease;
        }
        .vm-add-btn:hover { background: var(--vm-teal-hover); }
        .vm-add-btn i { font-size: 20px; }

        .vm-geo-btn {
            width: 100%;
            height: 40px;
            background: var(--vm-navy);
            color: #ffffff;
            border: none;
            border-radius: 5px;
            padding: 0 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .vm-geo-btn:hover { background: #142435; }
        .vm-geo-btn .vm-geo-label { display: inline-flex; align-items: center; gap: 7px; }
        .vm-geo-badge {
            background: #ea580c;
            color: #fff;
            border-radius: 10px;
            padding: 1px 7px;
            font-size: 11px;
            font-weight: 700;
            min-width: 20px;
            text-align: center;
        }

        .vm-list-actions {
            position: relative;
            width: 100%;
        }
        .vm-list-actions-btn {
            width: 100%;
            height: 40px;
            background: #ffffff;
            color: #1f2937;
            border: 1px solid #d4d8df;
            border-radius: 5px;
            padding: 0 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
        }
        .vm-list-actions-btn:hover { background: #f9fafb; }
        .vm-list-actions-menu {
            display: none;
            position: absolute;
            top: calc(100% + 3px);
            right: 0;
            left: 0;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.14);
            padding: 5px 0;
            z-index: 650;
        }
        .vm-list-actions.open .vm-list-actions-menu { display: block; }
        .vm-list-actions-menu a,
        .vm-list-actions-menu button {
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100%;
            padding: 8px 12px;
            background: none;
            border: none;
            text-align: left;
            color: #1f2937;
            font-size: 12.5px;
            text-decoration: none;
            cursor: pointer;
            font-family: inherit;
        }
        .vm-list-actions-menu a:hover,
        .vm-list-actions-menu button:hover {
            background: #f3f4f6;
            color: var(--vm-link);
        }

        .vm-butler-card-btn {
            width: 100%;
            min-height: 52px;
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
            background: linear-gradient(100deg, var(--vm-purple-a), var(--vm-purple-b));
            color: #ffffff;
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.3;
            cursor: pointer;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .vm-butler-card-btn:hover { opacity: 0.94; }

        /* ============================================================
           RESULTS SUMMARY + SORT BAR
           ============================================================ */
        .vm-results-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
            gap: 12px;
            flex-wrap: wrap;
        }
        .vm-results-count {
            font-size: 12.5px;
            color: #374151;
        }
        .vm-sort-select {
            height: 32px;
            padding: 0 28px 0 10px;
            border: 1px solid #d4d8df;
            border-radius: 4px;
            background: #fff;
            color: #1f2937;
            font-size: 12.5px;
            font-family: inherit;
            cursor: pointer;
        }

        /* ============================================================
           MEMBER TABLE & BULK ACTIONS BAR
           ============================================================ */
        .vm-table-card {
            border: 1px solid #e2e6ec;
            border-radius: 6px;
            overflow: visible;
            background: #ffffff;
        }
        .vm-bulk-bar {
            background: var(--vm-navy-bar);
            padding: 9px 14px;
            border-radius: 5px 5px 0 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .vm-bulk-select {
            height: 32px;
            min-width: 145px;
            padding: 0 10px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            background: #ffffff;
            color: #111827;
            font-size: 12.5px;
            font-weight: 500;
            font-family: inherit;
        }
        .vm-bulk-apply {
            height: 32px;
            padding: 0 14px;
            background: transparent;
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.45);
            border-radius: 4px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
        }
        .vm-bulk-apply:hover { background: rgba(255, 255, 255, 0.12); }
        .vm-selected-hint {
            margin-left: 8px;
            color: #cbd5e1;
            font-size: 12px;
        }

        .vm-table {
            width: 100%;
            border-collapse: collapse;
        }
        .vm-table thead th {
            background: #f4f5f7;
            color: #374151;
            font-size: 12.5px;
            font-weight: 700;
            padding: 10px 12px;
            border-bottom: 1px solid #e2e6ec;
            text-align: left;
            white-space: nowrap;
        }
        .vm-table thead th.col-check { width: 44px; text-align: center; }
        .vm-table thead th.col-status { width: 112px; text-align: center; }
        .vm-table thead th.col-contact { width: 44%; }
        .vm-table thead th.col-membership { width: 30%; }
        .vm-table thead th.col-revenue { width: 130px; text-align: center; }

        .vm-table tbody tr {
            border-bottom: 1px solid #eceff3;
            transition: background 0.1s ease;
        }
        .vm-table tbody tr:last-child { border-bottom: none; }
        .vm-table tbody tr:hover { background: #fafbfc; }
        .vm-table tbody td {
            padding: 16px 12px;
            vertical-align: top;
        }
        .vm-table tbody td.col-check {
            text-align: center;
            vertical-align: middle;
        }
        .vm-table tbody td.col-status {
            text-align: center;
        }
        .vm-table tbody td.col-revenue {
            text-align: center;
            vertical-align: middle;
        }

        /* Avatar + Status Pill */
        .vm-avatar {
            width: 68px;
            height: 68px;
            border-radius: 50%;
            object-fit: cover;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #e9ecef;
            color: #9aa0a6;
            margin: 0 auto 8px auto;
            border: 1px solid #e2e6ec;
            overflow: hidden;
            cursor: pointer;
        }
        .vm-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .vm-status-pill {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 4px;
            font-size: 11.5px;
            font-weight: 600;
            line-height: 1.5;
        }
        .vm-status-success { background: #dff4ee; color: #0b6e58; }
        .vm-status-neutral { background: #edf0f4; color: #475569; }
        .vm-status-warning { background: #fef3c7; color: #92400e; }
        .vm-status-danger  { background: #fee2e2; color: #b91c1c; }
        .vm-status-info    { background: #e0f2fe; color: #0369a1; }

        /* Contact Information Cell */
        .vm-contact-cell {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 14px;
        }
        .vm-contact-info {
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 3px;
        }
        .vm-contact-line {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12.5px;
            color: #374151;
            flex-wrap: wrap;
        }
        .vm-copy-btn {
            background: none;
            border: none;
            color: #4f79b7;
            cursor: pointer;
            padding: 0 2px;
            font-size: 12px;
            line-height: 1;
            opacity: 0.85;
        }
        .vm-copy-btn:hover { opacity: 1; color: var(--vm-blue-btn); }
        .vm-member-name {
            color: var(--vm-link);
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .vm-member-name:hover { text-decoration: underline; }
        .vm-type-tag {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 11.5px;
            color: #4b5563;
            margin-left: 4px;
        }
        .vm-verified-badge {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            font-size: 11px;
            color: #0b6e58;
            font-weight: 600;
        }
        .vm-geo-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            color: #c2410c;
            text-decoration: none;
            cursor: pointer;
            font-weight: 500;
        }
        .vm-geo-link.has-geo { color: var(--vm-link); }
        .vm-geo-link:hover { text-decoration: underline; }
        .vm-social-row {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 3px;
        }
        .vm-social-row a {
            color: #64748b;
            font-size: 12.5px;
            text-decoration: none;
        }
        .vm-social-row a:hover { color: var(--vm-blue-btn); }

        /* Right side of Contact cell: Actions + Profile Views */
        .vm-contact-aside {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 8px;
            flex-shrink: 0;
        }
        .vm-row-actions { position: relative; }
        .vm-row-actions-btn {
            height: 30px;
            padding: 0 11px;
            background: #ffffff;
            color: #1f2937;
            border: 1px solid #d4d8df;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .vm-row-actions-btn:hover { background: #f3f4f6; }

        /* Exact 2-column Actions Popover */
        .vm-row-actions-menu {
            display: none;
            position: absolute;
            top: calc(100% + 4px);
            right: 0;
            width: 268px;
            background: #ffffff;
            border: 1px solid #d4d8df;
            border-radius: 5px;
            box-shadow: 0 10px 26px rgba(15, 23, 42, 0.16);
            padding: 8px 6px;
            z-index: 800;
            grid-template-columns: 1fr 1fr;
            gap: 2px 4px;
        }
        .vm-row-actions.open .vm-row-actions-menu { display: grid; }
        .vm-row-actions-menu button,
        .vm-row-actions-menu a {
            background: none;
            border: none;
            text-align: left;
            padding: 6px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: 500;
            color: #1f2937;
            cursor: pointer;
            text-decoration: none;
            font-family: inherit;
            white-space: nowrap;
        }
        .vm-row-actions-menu button:hover,
        .vm-row-actions-menu a:hover {
            background: #f3f4f6;
            color: #111827;
        }
        .vm-row-actions-menu .vm-danger-item {
            color: var(--vm-danger);
            font-weight: 600;
        }
        .vm-row-actions-menu .vm-danger-item:hover {
            background: #fef2f2;
            color: #b91c1c;
        }

        .vm-views-card {
            min-width: 78px;
            padding: 6px 10px;
            border-radius: 4px;
            background: #eef4fc;
            border: 1px solid #dce8f8;
            text-align: center;
            cursor: pointer;
            text-decoration: none;
            display: block;
        }
        .vm-views-card:hover { background: #e3eefc; }
        .vm-views-num {
            display: block;
            font-size: 20px;
            font-weight: 600;
            color: #1d6ec9;
            line-height: 1.1;
        }
        .vm-views-lbl {
            display: block;
            font-size: 10.5px;
            color: #374151;
            margin-top: 2px;
            font-weight: 500;
        }

        /* Membership Cell */
        .vm-membership-cell {
            font-size: 12px;
            color: #374151;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .vm-membership-cell .vm-plan-link {
            color: var(--vm-link);
            text-decoration: none;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .vm-membership-cell .vm-plan-link:hover { text-decoration: underline; }
        .vm-sync-chip {
            display: inline-block;
            font-size: 10.5px;
            padding: 1px 6px;
            border-radius: 3px;
            margin-top: 4px;
            width: fit-content;
        }
        .vm-sync-ok { background: #e6f4ea; color: #137333; }
        .vm-sync-err { background: #fce8e6; color: #c5221f; }

        /* Revenue Cell */
        .vm-rev-none {
            color: var(--vm-red-text);
            font-weight: 700;
            font-size: 12.5px;
        }
        .vm-rev-amt {
            color: #0b6e58;
            font-weight: 700;
            font-size: 13px;
        }
        .vm-credits-link {
            display: block;
            margin-top: 4px;
            font-size: 11.5px;
            color: var(--vm-link);
            text-decoration: none;
        }

        /* Empty & Loading */
        .vm-empty {
            text-align: center;
            padding: 36px 20px;
            color: #6b7280;
            font-size: 13px;
        }

        /* Pagination */
        .vm-pagination {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 14px;
            font-size: 12.5px;
            color: #4b5563;
            flex-wrap: wrap;
            gap: 10px;
        }
        .vm-page-btns { display: flex; gap: 4px; align-items: center; }
        .vm-page-btn {
            min-width: 32px;
            height: 30px;
            padding: 0 9px;
            border: 1px solid #d4d8df;
            background: #fff;
            color: #1f2937;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }
        .vm-page-btn.active {
            background: var(--vm-blue-btn);
            color: #fff;
            border-color: var(--vm-blue-btn);
            font-weight: 600;
        }
        .vm-page-btn:disabled { opacity: 0.45; cursor: not-allowed; }

        /* Toast notifications */
        .vm-toast-wrap {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 12000;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .vm-toast {
            background: #1f2937;
            color: #fff;
            padding: 10px 16px;
            border-radius: 5px;
            font-size: 12.5px;
            box-shadow: 0 8px 22px rgba(0, 0, 0, 0.25);
            max-width: 360px;
            border-left: 4px solid #10b981;
        }
        .vm-toast.error { border-left-color: #ef4444; }
        .vm-toast.warning { border-left-color: #f59e0b; }

        /* Modals */
        .vm-modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            z-index: 11000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .vm-modal-backdrop.open { display: flex; }
        .vm-modal {
            background: #fff;
            border-radius: 7px;
            width: 100%;
            max-width: 640px;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.3);
            overflow: hidden;
        }
        .vm-modal.modal-sm { max-width: 440px; }
        .vm-modal.modal-lg { max-width: 780px; }
        .vm-modal-hdr {
            padding: 14px 18px;
            background: #1f3347;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .vm-modal-hdr h3 { margin: 0; font-size: 15px; font-weight: 600; }
        .vm-modal-close {
            background: none;
            border: none;
            color: #cbd5e1;
            font-size: 20px;
            line-height: 1;
            cursor: pointer;
        }
        .vm-modal-close:hover { color: #fff; }
        .vm-modal-body {
            padding: 18px;
            overflow-y: auto;
        }
        .vm-modal-ftr {
            padding: 12px 18px;
            border-top: 1px solid #e5e7eb;
            background: #f9fafb;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }
        .vm-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        .vm-form-group { display: flex; flex-direction: column; gap: 4px; }
        .vm-form-group.full { grid-column: span 2; }
        .vm-form-group label { font-size: 12px; font-weight: 600; color: #374151; }
        .vm-btn {
            height: 34px;
            padding: 0 14px;
            border-radius: 4px;
            border: 1px solid #d1d5db;
            background: #fff;
            color: #1f2937;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
        }
        .vm-btn:hover { background: #f3f4f6; }
        .vm-btn-primary { background: var(--vm-blue-btn); color: #fff; border-color: var(--vm-blue-btn); }
        .vm-btn-primary:hover { background: var(--vm-blue-btn-hover); }
        .vm-btn-teal { background: var(--vm-teal); color: #fff; border-color: var(--vm-teal); }
        .vm-btn-teal:hover { background: var(--vm-teal-hover); }
        .vm-btn-danger { background: var(--vm-danger); color: #fff; border-color: var(--vm-danger); }
        .vm-btn-danger:hover { background: #b91c1c; }

        .vm-detail-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
        .vm-detail-table th, .vm-detail-table td {
            padding: 7px 10px;
            border-bottom: 1px solid #f1f5f9;
            text-align: left;
            vertical-align: top;
        }
        .vm-detail-table th { width: 160px; color: #4b5563; font-weight: 600; background: #f9fafb; }

        @media (max-width: 1180px) {
            .vm-top-grid { flex-direction: column; }
            .vm-action-rail { width: 100%; display: grid; grid-template-columns: repeat(2, 1fr); }
            .vm-filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .vm-search-btn { grid-column: span 2; }
        }
    </style>
</head>
<body>

<!-- Top Admin Bar -->
<div class="top_menu">
    <div class="vm-top-left">
        <a href="dashboard.php" class="vm-switch-link"><i class="fa-regular fa-circle-left"></i> Switch Website</a>
        <form class="vm-global-search" id="vmGlobalSearchForm" onsubmit="return false;">
            <select id="vmGlobalSearchScope" aria-label="Search scope">
                <option value="all">All</option>
                <option value="members" selected>Members</option>
                <option value="posts">Multi Photo Posts</option>
                <option value="leads">Leads</option>
                <option value="inquiries">Form Inquiries</option>
                <option value="plans">Membership Plans</option>
            </select>
            <input type="text" id="vmGlobalSearchInput" placeholder="Search Website..." aria-label="Search Website">
            <button type="submit" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>
    </div>
    <div class="vm-top-right">
        <button type="button" class="vm-butler-pill" id="vmTopButlerBtn"><i class="fa-solid fa-wand-magic-sparkles"></i> BD Butler</button>
        <a href="<?= htmlspecialchars($publicUrl) ?>" target="_blank" class="vm-visit-btn">Visit Website <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
        <a href="dashboard.php" class="vm-account-link"><i class="fa-regular fa-circle-user"></i> My Account</a>
    </div>
</div>

<!-- Existing Shared Sidebar (Unmodified) -->
<?php include __DIR__ . '/sidebar.php'; ?>

<!-- Main Content -->
<div class="vm-main">
    <!-- Slim Meta Strip -->
    <div class="vm-meta-bar">
        <span>Build Version: <strong>4.0</strong></span>
        <span>Website Time: <strong id="vmWebsiteTime"><?= htmlspecialchars($websiteTime) ?></strong></span>
        <button type="button" class="vm-meta-btn vm-sync-btn" id="vmBdSyncBtn" title="Pull latest members from Main BD into Localhost">
            <i class="fa-solid fa-arrows-rotate"></i> BD Sync
        </button>
        <a href="<?= htmlspecialchars($publicUrl) ?>" target="_blank" class="vm-meta-btn">
            <i class="fa-solid fa-rotate-right"></i> Refresh Live Site
        </a>
    </div>

    <div class="vm-page-card">
        <!-- Filters + Right Action Rail -->
        <div class="vm-top-grid">
            <div class="vm-filters-wrap">
                <form id="vmFilterForm" class="vm-filter-grid" autocomplete="off">
                    <!-- Row 1 -->
                    <input type="text" class="vm-input" id="fKeyword" placeholder="Search Name, ID, URL or Token">
                    <div class="vm-ms" id="msPlans" data-placeholder="Membership Plan"></div>
                    <select class="vm-select" id="fTopCat"><option value="">Select a Top-Level Category</option></select>
                    <div class="vm-daterange-wrap" id="drJoined">
                        <input type="text" class="vm-input" id="fJoinedLabel" placeholder="Joined Date Range" readonly style="cursor:pointer;">
                        <div class="vm-daterange-pop">
                            <label for="fJoinedFrom">From Date</label>
                            <input type="date" id="fJoinedFrom">
                            <label for="fJoinedTo">To Date</label>
                            <input type="date" id="fJoinedTo">
                            <div class="vm-daterange-actions">
                                <button type="button" class="vm-btn" data-dr-clear="joined" style="height:28px;font-size:11.5px;">Clear</button>
                                <button type="button" class="vm-btn vm-btn-primary" data-dr-apply="joined" style="height:28px;font-size:11.5px;">Apply</button>
                            </div>
                        </div>
                    </div>

                    <!-- Row 2 -->
                    <input type="text" class="vm-input" id="fEmail" placeholder="Search email address">
                    <div class="vm-ms" id="msStatus" data-placeholder="Account Status"></div>
                    <select class="vm-select" id="fSubCat"><option value="">Select a Sub Category</option></select>
                    <div class="vm-daterange-wrap" id="drLogin">
                        <input type="text" class="vm-input" id="fLoginLabel" placeholder="Login Date Range" readonly style="cursor:pointer;">
                        <div class="vm-daterange-pop">
                            <label for="fLoginFrom">From Date</label>
                            <input type="date" id="fLoginFrom">
                            <label for="fLoginTo">To Date</label>
                            <input type="date" id="fLoginTo">
                            <div class="vm-daterange-actions">
                                <button type="button" class="vm-btn" data-dr-clear="login" style="height:28px;font-size:11.5px;">Clear</button>
                                <button type="button" class="vm-btn vm-btn-primary" data-dr-apply="login" style="height:28px;font-size:11.5px;">Apply</button>
                            </div>
                        </div>
                    </div>

                    <!-- Row 3 -->
                    <div class="vm-ms" id="msVerified" data-placeholder="Verified Status"></div>
                    <div class="vm-ms" id="msTxTypes" data-placeholder="Transaction Types"></div>
                    <select class="vm-select" id="fSubSubCat"><option value="">Select a Sub-Sub Category</option></select>
                    <div class="vm-ms" id="msJoinedVia" data-placeholder="Joined Via"></div>

                    <!-- Row 4 -->
                    <input type="text" class="vm-input" id="fLocation" placeholder="Search Location">
                    <div class="vm-ms" id="msMemberType" data-placeholder="Member Type"></div>
                    <div class="vm-ms" id="msFormsSub" data-placeholder="Forms Submitted"></div>
                    <div class="vm-ms" id="msFormsNotSub" data-placeholder="Forms Not Submitted"></div>

                    <!-- Row 5 -->
                    <div class="vm-ms" id="msIpCountry" data-placeholder="User IP Country"></div>
                    <input type="text" class="vm-input" id="fUserIp" placeholder="User IP">
                    <div class="vm-ms" id="msDuplicates" data-placeholder="Find Duplicates"></div>
                    <div class="vm-ms" id="msTags" data-placeholder="Member Tags"></div>

                    <!-- Row 6 -->
                    <div class="vm-ms" id="msProfileImages" data-placeholder="Profile Images"></div>
                    <button type="submit" class="vm-search-btn" id="vmSearchBtn">Search Members</button>
                </form>
            </div>

            <!-- Right Stacked Action Rail -->
            <div class="vm-action-rail">
                <button type="button" class="vm-add-btn" id="vmAddMemberBtn">
                    <i class="fa-solid fa-user-plus"></i>
                    <span>ADD NEW MEMBER</span>
                </button>

                <button type="button" class="vm-geo-btn" id="vmGeocodeBtn">
                    <span class="vm-geo-label"><i class="fa-solid fa-rotate"></i> Sync Members with Google Maps</span>
                    <span class="vm-geo-badge" id="vmPendingGeoCount"><?= (int)($initialData['pending_geocode'] ?? 0) ?></span>
                </button>

                <div class="vm-list-actions" id="vmListActionsWrap">
                    <button type="button" class="vm-list-actions-btn" id="vmListActionsBtn">
                        <span><i class="fa-solid fa-folder"></i> &nbsp;List Actions</span>
                        <i class="fa-solid fa-caret-down"></i>
                    </button>
                    <div class="vm-list-actions-menu">
                        <a href="importCategories.php"><i class="fa-solid fa-file-import"></i> Import Members via CSV File</a>
                        <button type="button" id="vmExportCsvBtn"><i class="fa-solid fa-file-export"></i> Export List of Current Member Results</button>
                        <button type="button" id="vmCreateSmartListBtn"><i class="fa-solid fa-list-check"></i> Create Smart List from Current Results</button>
                    </div>
                </div>

                <button type="button" class="vm-butler-card-btn" id="vmButlerCardBtn">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                    <span>Ask BD Butler — Member Insights &amp; More</span>
                </button>
            </div>
        </div>

        <!-- Results Summary + Sort -->
        <div class="vm-results-bar">
            <div class="vm-results-count" id="vmResultsCount">
                Showing <?= (int)$initialData['from'] ?> – <?= (int)$initialData['to'] ?> of <?= (int)$initialData['total'] ?> member results
            </div>
            <div>
                <select class="vm-sort-select" id="vmSortSelect" aria-label="Sort members">
                    <option value="name_asc">Sort Name A-Z</option>
                    <option value="name_desc">Sort Name Z-A</option>
                    <option value="id_desc" selected>Sort ID Highest</option>
                    <option value="id_asc">Sort ID Lowest</option>
                    <option value="newest">Sort Newest First</option>
                    <option value="oldest">Sort Oldest First</option>
                    <option value="revenue_desc">Sort Most Revenue</option>
                    <option value="revenue_asc">Sort Least Revenue</option>
                    <option value="credits_desc">Sort Most Credits</option>
                    <option value="credits_asc">Sort Least Credits</option>
                    <option value="likes_desc">Sort Most Likes</option>
                    <option value="likes_asc">Sort Least Likes</option>
                    <option value="views_desc">Sort Most Views</option>
                    <option value="views_asc">Sort Least Views</option>
                </select>
            </div>
        </div>

        <!-- Member Table Card -->
        <div class="vm-table-card">
            <div class="vm-bulk-bar">
                <select class="vm-bulk-select" id="vmBulkSelect" aria-label="Bulk Actions">
                    <option value="">Bulk Actions</option>
                    <option value="update_status">Update Account Status</option>
                    <option value="update_verified">Update Verified Status</option>
                    <option value="update_listing_type">Update Listing Type</option>
                    <option value="update_top_category">Update Top Level Category</option>
                    <option value="update_all_categories">Update All Category Levels</option>
                    <option value="update_join_date">Update Join Date</option>
                    <option value="update_plan">Membership Plan</option>
                    <option value="update_tags">Add/Remove Tags</option>
                    <option value="update_credits">Add/Remove Credits</option>
                    <option value="create_smart_list">Create Smart List</option>
                    <option value="change_post_ownership">Change Post Ownership</option>
                    <option value="change_parent_member">Change Parent Member</option>
                    <option value="delete_members">Delete Members</option>
                </select>
                <button type="button" class="vm-bulk-apply" id="vmBulkApplyBtn">Apply</button>
                <span class="vm-selected-hint" id="vmSelectedHint"></span>
            </div>

            <table class="vm-table" id="vmTable">
                <thead>
                    <tr>
                        <th class="col-check"><input type="checkbox" id="vmSelectAll" aria-label="Select all members"></th>
                        <th class="col-status">Status</th>
                        <th class="col-contact">Contact Information</th>
                        <th class="col-membership">Membership</th>
                        <th class="col-revenue">Revenue</th>
                    </tr>
                </thead>
                <tbody id="vmTableBody">
                    <tr><td colspan="5" class="vm-empty">Loading members...</td></tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="vm-pagination" id="vmPagination"></div>
    </div>
</div>

<!-- Toast Container -->
<div class="vm-toast-wrap" id="vmToastWrap"></div>

<!-- Add / Quick Edit Member Modal -->
<div class="vm-modal-backdrop" id="vmMemberModal">
    <div class="vm-modal modal-lg">
        <div class="vm-modal-hdr">
            <h3 id="vmMemberModalTitle">Add New Member</h3>
            <button type="button" class="vm-modal-close" data-close="vmMemberModal">&times;</button>
        </div>
        <form id="vmMemberForm">
            <input type="hidden" id="mUserId" value="">
            <div class="vm-modal-body">
                <div class="vm-form-grid">
                    <div class="vm-form-group"><label>First Name</label><input class="vm-input" id="mFirstName"></div>
                    <div class="vm-form-group"><label>Last Name</label><input class="vm-input" id="mLastName"></div>
                    <div class="vm-form-group"><label>Email Address *</label><input class="vm-input" type="email" id="mEmail" required></div>
                    <div class="vm-form-group"><label>Password <span id="mPassHint" style="font-weight:400;color:#6b7280;">(leave blank to keep/auto-generate)</span></label><input class="vm-input" type="password" id="mPassword"></div>
                    <div class="vm-form-group"><label>Company</label><input class="vm-input" id="mCompany"></div>
                    <div class="vm-form-group"><label>Phone Number</label><input class="vm-input" id="mPhone"></div>
                    <div class="vm-form-group"><label>Membership Plan</label><select class="vm-select" id="mPlan"></select></div>
                    <div class="vm-form-group"><label>Account Status</label><select class="vm-select" id="mActive"></select></div>
                    <div class="vm-form-group"><label>Listing Type</label>
                        <select class="vm-select" id="mListingType">
                            <option value="Individual">Individual</option>
                            <option value="Company">Company</option>
                        </select>
                    </div>
                    <div class="vm-form-group"><label>Verified Status</label>
                        <select class="vm-select" id="mVerified">
                            <option value="0">Not Verified</option>
                            <option value="1">Verified</option>
                        </select>
                    </div>
                    <div class="vm-form-group"><label>Top-Level Category</label><select class="vm-select" id="mTopCat"></select></div>
                    <div class="vm-form-group"><label>Featured Order</label><input class="vm-input" type="number" id="mFeatured" min="0" value="0"></div>
                    <div class="vm-form-group"><label>Address</label><input class="vm-input" id="mAddress1"></div>
                    <div class="vm-form-group"><label>City</label><input class="vm-input" id="mCity"></div>
                    <div class="vm-form-group"><label>State Code</label><input class="vm-input" id="mStateCode"></div>
                    <div class="vm-form-group"><label>Country Code</label><input class="vm-input" id="mCountryCode"></div>
                    <div class="vm-form-group"><label>ZIP / Postal Code</label><input class="vm-input" id="mZipCode"></div>
                    <div class="vm-form-group"><label>Website URL</label><input class="vm-input" id="mWebsite" placeholder="https://"></div>
                </div>
            </div>
            <div class="vm-modal-ftr">
                <button type="button" class="vm-btn" data-close="vmMemberModal">Cancel</button>
                <button type="submit" class="vm-btn vm-btn-teal" id="vmMemberSaveBtn">Save &amp; Sync to Main BD</button>
            </div>
        </form>
    </div>
</div>

<!-- Account Details Modal -->
<div class="vm-modal-backdrop" id="vmDetailsModal">
    <div class="vm-modal modal-lg">
        <div class="vm-modal-hdr">
            <h3 id="vmDetailsTitle">Member Account Details</h3>
            <button type="button" class="vm-modal-close" data-close="vmDetailsModal">&times;</button>
        </div>
        <div class="vm-modal-body" id="vmDetailsBody">Loading...</div>
        <div class="vm-modal-ftr">
            <button type="button" class="vm-btn" data-close="vmDetailsModal">Close</button>
            <button type="button" class="vm-btn vm-btn-primary" id="vmDetailsEditBtn">Quick Edit</button>
        </div>
    </div>
</div>

<!-- Generic Action Modal (Bulk / Password / Geocode / Smart List / Butler Insights) -->
<div class="vm-modal-backdrop" id="vmActionModal">
    <div class="vm-modal modal-sm" id="vmActionModalBox">
        <div class="vm-modal-hdr">
            <h3 id="vmActionModalTitle">Action</h3>
            <button type="button" class="vm-modal-close" data-close="vmActionModal">&times;</button>
        </div>
        <div class="vm-modal-body" id="vmActionModalBody"></div>
        <div class="vm-modal-ftr" id="vmActionModalFooter">
            <button type="button" class="vm-btn" data-close="vmActionModal">Close</button>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    var CSRF_TOKEN = <?= json_encode($csrfToken) ?>;
    var INITIAL_FACETS = <?= json_encode($initialFacets, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    var INITIAL_DATA = <?= json_encode($initialData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    var INITIAL_PLANS = <?= json_encode(array_map('strval', $initialPlans)) ?>;
    var API_URL = 'api-members.php';

    var state = {
        facets: INITIAL_FACETS || {},
        items: (INITIAL_DATA && INITIAL_DATA.items) || [],
        total: (INITIAL_DATA && INITIAL_DATA.total) || 0,
        page: (INITIAL_DATA && INITIAL_DATA.page) || 1,
        limit: (INITIAL_DATA && INITIAL_DATA.limit) || 50,
        totalPages: (INITIAL_DATA && INITIAL_DATA.total_pages) || 1,
        selectedIds: {},
        multi: {
            msPlans: Array.isArray(INITIAL_PLANS) ? INITIAL_PLANS.slice() : [],
            msStatus: [],
            msVerified: [],
            msTxTypes: [],
            msJoinedVia: [],
            msMemberType: [],
            msFormsSub: [],
            msFormsNotSub: [],
            msIpCountry: [],
            msDuplicates: [],
            msTags: [],
            msProfileImages: []
        }
    };

    function esc(str) {
        if (str === null || str === undefined) return '';
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function showToast(msg, type) {
        var wrap = document.getElementById('vmToastWrap');
        var el = document.createElement('div');
        el.className = 'vm-toast' + (type ? ' ' + type : '');
        el.textContent = msg;
        wrap.appendChild(el);
        setTimeout(function () { el.remove(); }, 4200);
    }

    function apiRequest(method, url, payload, cb) {
        var xhr = new XMLHttpRequest();
        xhr.open(method, url, true);
        xhr.setRequestHeader('X-CSRF-Token', CSRF_TOKEN);
        xhr.onreadystatechange = function () {
            if (xhr.readyState !== 4) return;
            var res = null;
            try { res = JSON.parse(xhr.responseText); } catch (e) { res = { status: 'error', message: 'Invalid server response' }; }
            cb(xhr.status, res);
        };
        if (method === 'POST') {
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
            xhr.send(payload);
        } else {
            xhr.send();
        }
    }

    function toFormBody(obj) {
        var parts = ['csrf_token=' + encodeURIComponent(CSRF_TOKEN)];
        Object.keys(obj).forEach(function (k) {
            var v = obj[k];
            if (Array.isArray(v)) {
                v.forEach(function (item) {
                    parts.push(encodeURIComponent(k + '[]') + '=' + encodeURIComponent(item));
                });
            } else if (v !== null && v !== undefined) {
                parts.push(encodeURIComponent(k) + '=' + encodeURIComponent(v));
            }
        });
        return parts.join('&');
    }

    /* ---------------- Multi-select Widget ---------------- */
    function initMultiSelect(id, options) {
        var root = document.getElementById(id);
        if (!root) return;
        var placeholder = root.getAttribute('data-placeholder') || 'Select';
        var selected = state.multi[id] || [];

        root.innerHTML =
            '<button type="button" class="vm-ms-btn">' + esc(placeholder) + '</button>' +
            '<div class="vm-ms-menu">' +
                '<input type="text" class="vm-ms-search" placeholder="Search by Keyword">' +
                '<div class="vm-ms-tools">' +
                    '<button type="button" data-ms-all>Select All</button>' +
                    '<button type="button" data-ms-clear>Clear</button>' +
                '</div>' +
                '<div class="vm-ms-list"></div>' +
            '</div>';

        var btn = root.querySelector('.vm-ms-btn');
        var search = root.querySelector('.vm-ms-search');
        var list = root.querySelector('.vm-ms-list');

        function renderList(filterText) {
            var q = (filterText || '').toLowerCase();
            var filtered = options.filter(function (o) {
                return o.label.toLowerCase().indexOf(q) !== -1;
            });
            if (!filtered.length) {
                list.innerHTML = '<div class="vm-ms-empty">No matching options</div>';
                return;
            }
            list.innerHTML = filtered.map(function (o) {
                var chk = selected.indexOf(String(o.value)) !== -1 ? ' checked' : '';
                return '<label class="vm-ms-item"><input type="checkbox" value="' + esc(o.value) + '"' + chk + '> <span>' + esc(o.label) + '</span></label>';
            }).join('');
        }

        function updateLabel() {
            state.multi[id] = selected.slice();
            if (!selected.length) {
                btn.textContent = placeholder;
                btn.classList.remove('has-selection');
            } else if (selected.length === 1) {
                var found = options.find(function (o) { return String(o.value) === selected[0]; });
                btn.textContent = found ? found.label : (selected.length + ' selected');
                btn.classList.add('has-selection');
            } else {
                btn.textContent = placeholder + ' (' + selected.length + ')';
                btn.classList.add('has-selection');
            }
        }

        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var wasOpen = root.classList.contains('open');
            closeAllMenus();
            if (!wasOpen) {
                root.classList.add('open');
                renderList(search.value);
                search.focus();
            }
        });

        search.addEventListener('input', function () { renderList(search.value); });
        search.addEventListener('click', function (e) { e.stopPropagation(); });

        list.addEventListener('change', function (e) {
            if (e.target.type !== 'checkbox') return;
            var val = String(e.target.value);
            var idx = selected.indexOf(val);
            if (e.target.checked && idx === -1) selected.push(val);
            if (!e.target.checked && idx !== -1) selected.splice(idx, 1);
            updateLabel();
        });

        root.querySelector('[data-ms-all]').addEventListener('click', function (e) {
            e.stopPropagation();
            selected = options.map(function (o) { return String(o.value); });
            renderList(search.value);
            updateLabel();
        });

        root.querySelector('[data-ms-clear]').addEventListener('click', function (e) {
            e.stopPropagation();
            selected = [];
            renderList(search.value);
            updateLabel();
        });

        root.querySelector('.vm-ms-menu').addEventListener('click', function (e) { e.stopPropagation(); });

        renderList('');
        updateLabel();
    }

    function populateFacets() {
        var f = state.facets;

        initMultiSelect('msPlans', (f.plans || []).map(function (p) {
            return { value: String(p.id), label: p.name + ' (#' + p.id + ')' };
        }));
        initMultiSelect('msStatus', (f.statuses || []).map(function (s) {
            return { value: String(s.value), label: s.label };
        }));
        initMultiSelect('msVerified', [
            { value: '1', label: 'Verified' },
            { value: '0', label: 'Not Verified' }
        ]);
        initMultiSelect('msTxTypes', [
            { value: 'paid', label: 'Paid Orders' },
            { value: 'none', label: 'No Revenue' },
            { value: 'credits', label: 'Has Credits' }
        ]);
        initMultiSelect('msJoinedVia', (f.joined_via || []).map(function (v) {
            return { value: v, label: v };
        }));
        initMultiSelect('msMemberType', [
            { value: 'Individual', label: 'Individual' },
            { value: 'Company', label: 'Company' }
        ]);
        initMultiSelect('msFormsSub', (f.forms || []).map(function (fn) {
            return { value: fn, label: fn };
        }));
        initMultiSelect('msFormsNotSub', (f.forms || []).map(function (fn) {
            return { value: fn, label: fn };
        }));
        initMultiSelect('msIpCountry', (f.ip_countries || []).map(function (c) {
            return { value: c.code, label: c.name + ' (' + c.code + ')' };
        }));
        initMultiSelect('msDuplicates', [
            { value: 'email', label: 'Duplicate Email' },
            { value: 'company', label: 'Duplicate Company' },
            { value: 'phone', label: 'Duplicate Phone' }
        ]);
        initMultiSelect('msTags', (f.tags || []).map(function (t) {
            return { value: String(t.id), label: t.name };
        }));
        initMultiSelect('msProfileImages', [
            { value: 'has_photo', label: 'Has Profile Photo' },
            { value: 'no_photo', label: 'No Profile Photo' },
            { value: 'has_logo', label: 'Has Logo' },
            { value: 'no_logo', label: 'No Logo' }
        ]);

        // Category dropdowns
        var topSel = document.getElementById('fTopCat');
        topSel.innerHTML = '<option value="">Select a Top-Level Category</option>' +
            (f.top_categories || []).map(function (c) {
                return '<option value="' + c.id + '">' + esc(c.name) + '</option>';
            }).join('');

        var subSel = document.getElementById('fSubCat');
        subSel.innerHTML = '<option value="">Select a Sub Category</option><option value="none">No Sub-Level Assigned</option>' +
            (f.sub_categories || []).map(function (c) {
                return '<option value="' + c.id + '">' + esc(c.name) + '</option>';
            }).join('');

        var subSubSel = document.getElementById('fSubSubCat');
        subSubSel.innerHTML = '<option value="">Select a Sub-Sub Category</option><option value="none">No Sub-Sub-Level Assigned</option>' +
            (f.sub_sub_categories || []).map(function (c) {
                return '<option value="' + c.id + '">' + esc(c.name) + '</option>';
            }).join('');

        // Modal dropdowns
        document.getElementById('mPlan').innerHTML = (f.plans || []).map(function (p) {
            return '<option value="' + p.id + '">' + esc(p.name) + ' (#' + p.id + ')</option>';
        }).join('');
        document.getElementById('mActive').innerHTML = (f.statuses || []).map(function (s) {
            return '<option value="' + s.value + '">' + esc(s.label) + '</option>';
        }).join('');
        document.getElementById('mTopCat').innerHTML = '<option value="0">— Unassigned —</option>' +
            (f.top_categories || []).map(function (c) {
                return '<option value="' + c.id + '">' + esc(c.name) + '</option>';
            }).join('');

        document.getElementById('vmPendingGeoCount').textContent = String(f.pending_geocode || 0);
    }

    function closeAllMenus() {
        document.querySelectorAll('.vm-ms.open, .vm-row-actions.open, .vm-list-actions.open, .vm-daterange-wrap.open').forEach(function (el) {
            el.classList.remove('open');
        });
    }

    function getFilters() {
        return {
            q: document.getElementById('fKeyword').value.trim(),
            email: document.getElementById('fEmail').value.trim(),
            location: document.getElementById('fLocation').value.trim(),
            user_ip: document.getElementById('fUserIp').value.trim(),
            plans: state.multi.msPlans,
            statuses: state.multi.msStatus,
            verified: state.multi.msVerified,
            joined_via: state.multi.msJoinedVia,
            member_type: state.multi.msMemberType,
            forms_submitted: state.multi.msFormsSub,
            forms_not_submitted: state.multi.msFormsNotSub,
            ip_country: state.multi.msIpCountry,
            duplicates: state.multi.msDuplicates,
            tags: state.multi.msTags,
            profile_images: state.multi.msProfileImages,
            top_category: document.getElementById('fTopCat').value,
            sub_category: document.getElementById('fSubCat').value,
            sub_sub_category: document.getElementById('fSubSubCat').value,
            joined_from: document.getElementById('fJoinedFrom').value,
            joined_to: document.getElementById('fJoinedTo').value,
            login_from: document.getElementById('fLoginFrom').value,
            login_to: document.getElementById('fLoginTo').value,
            sort: document.getElementById('vmSortSelect').value
        };
    }

    function loadMembers(page) {
        state.page = page || 1;
        var tbody = document.getElementById('vmTableBody');
        tbody.innerHTML = '<tr><td colspan="5" class="vm-empty"><i class="fa-solid fa-spinner fa-spin"></i> Loading members...</td></tr>';
        var filtersJson = encodeURIComponent(JSON.stringify(getFilters()));
        apiRequest('GET', API_URL + '?action=list&page=' + state.page + '&limit=' + state.limit + '&filters=' + filtersJson, null, function (code, res) {
            if (!res || res.status !== 'success') {
                tbody.innerHTML = '<tr><td colspan="5" class="vm-empty">Failed to load members.</td></tr>';
                showToast((res && res.message) || 'Failed to load members', 'error');
                return;
            }
            state.items = res.items || [];
            state.total = res.total || 0;
            state.totalPages = res.total_pages || 1;
            document.getElementById('vmPendingGeoCount').textContent = String(res.pending_geocode || 0);
            document.getElementById('vmResultsCount').textContent =
                'Showing ' + (res.from || 0) + ' – ' + (res.to || 0) + ' of ' + state.total + ' member results';
            renderTable();
            renderPagination();
        });
    }

    function defaultAvatarSvg() {
        return '<svg width="46" height="46" viewBox="0 0 24 24" fill="#9ca3af" aria-hidden="true"><circle cx="12" cy="8" r="4.2"/><path d="M4 20c0-4.2 3.6-6.8 8-6.8s8 2.6 8 6.8"/></svg>';
    }

    function copyText(text, label) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function () {
                showToast('Copied ' + label + ': ' + text);
            });
        } else {
            showToast(label + ': ' + text);
        }
    }

    function renderTable() {
        var tbody = document.getElementById('vmTableBody');
        if (!state.items.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="vm-empty">No members matched your current filters.</td></tr>';
            updateSelectedHint();
            return;
        }

        tbody.innerHTML = state.items.map(function (m) {
            var checked = state.selectedIds[m.user_id] ? ' checked' : '';
            var avatarHtml = m.avatar_url
                ? '<img src="' + esc(m.avatar_url) + '" alt="' + esc(m.full_name) + '" loading="lazy">'
                : defaultAvatarSvg();
            var typeIcon = m.listing_type === 'Company' ? 'fa-building' : 'fa-user-tie';
            var verifiedHtml = m.verified
                ? ' <span class="vm-verified-badge" title="Verified"><i class="fa-solid fa-circle-check"></i> Verified</span>'
                : '';

            var socialIcons = '';
            if (m.website) socialIcons += '<a href="' + esc(m.website) + '" target="_blank" title="Website"><i class="fa-solid fa-globe"></i></a>';
            if (m.facebook) socialIcons += '<a href="' + esc(m.facebook) + '" target="_blank" title="Facebook"><i class="fa-brands fa-facebook"></i></a>';
            if (m.twitter) socialIcons += '<a href="' + esc(m.twitter) + '" target="_blank" title="X / Twitter"><i class="fa-brands fa-x-twitter"></i></a>';
            if (m.linkedin) socialIcons += '<a href="' + esc(m.linkedin) + '" target="_blank" title="LinkedIn"><i class="fa-brands fa-linkedin"></i></a>';
            if (m.instagram) socialIcons += '<a href="' + esc(m.instagram) + '" target="_blank" title="Instagram"><i class="fa-brands fa-instagram"></i></a>';
            if (m.youtube) socialIcons += '<a href="' + esc(m.youtube) + '" target="_blank" title="YouTube"><i class="fa-brands fa-youtube"></i></a>';

            var geoHtml = m.has_geo
                ? '<a class="vm-geo-link has-geo" data-act="geocode" data-id="' + m.user_id + '"><i class="fa-solid fa-location-dot"></i> ' + esc(m.geo_label) + '</a>'
                : '<a class="vm-geo-link" data-act="geocode" data-id="' + m.user_id + '"><i class="fa-solid fa-earth-americas"></i> Find Geocode</a>';

            var revHtml = m.revenue_amount > 0
                ? '<span class="vm-rev-amt">' + esc(m.currency) + m.revenue_amount.toFixed(2) + '</span>'
                : '<span class="vm-rev-none">No Revenue</span>';
            if (m.credit_amount > 0) {
                revHtml += '<a class="vm-credits-link" data-act="details" data-id="' + m.user_id + '">' + esc(m.currency) + m.credit_amount.toFixed(2) + ' Credits</a>';
            }

            var syncChip = m.sync_status === 'failed'
                ? '<span class="vm-sync-chip vm-sync-err" title="' + esc(m.sync_error) + '"><i class="fa-solid fa-triangle-exclamation"></i> Sync warning</span>'
                : '';

            return '<tr data-uid="' + m.user_id + '">' +
                '<td class="col-check"><input type="checkbox" class="vm-row-chk" value="' + m.user_id + '"' + checked + '></td>' +
                '<td class="col-status">' +
                    '<div class="vm-avatar" data-act="details" data-id="' + m.user_id + '">' + avatarHtml + '</div>' +
                    '<div><span class="vm-status-pill vm-status-' + esc(m.status_tone) + '">' + esc(m.status_label) + '</span></div>' +
                '</td>' +
                '<td class="col-contact">' +
                    '<div class="vm-contact-cell">' +
                        '<div class="vm-contact-info">' +
                            '<div class="vm-contact-line">' +
                                '<button type="button" class="vm-copy-btn" data-copy="' + esc(m.full_name) + '" data-label="Name" title="Copy Name"><i class="fa-regular fa-clipboard"></i></button>' +
                                '<a class="vm-member-name" data-act="details" data-id="' + m.user_id + '">' + esc(m.full_name) + '</a>' +
                                '<span class="vm-type-tag"><i class="fa-solid ' + typeIcon + '"></i> ' + esc(m.listing_type) + '</span>' +
                                verifiedHtml +
                            '</div>' +
                            (m.email ? '<div class="vm-contact-line"><button type="button" class="vm-copy-btn" data-copy="' + esc(m.email) + '" data-label="Email" title="Copy Email"><i class="fa-regular fa-clipboard"></i></button><span>' + esc(m.email) + '</span></div>' : '') +
                            (m.company ? '<div class="vm-contact-line"><button type="button" class="vm-copy-btn" data-copy="' + esc(m.company) + '" data-label="Company" title="Copy Company"><i class="fa-regular fa-clipboard"></i></button><span>' + esc(m.company) + '</span></div>' : '') +
                            (m.phone_number ? '<div class="vm-contact-line"><button type="button" class="vm-copy-btn" data-copy="' + esc(m.phone_number) + '" data-label="Phone" title="Copy Phone"><i class="fa-regular fa-clipboard"></i></button><span>' + esc(m.phone_number) + '</span></div>' : '') +
                            (m.location_label ? '<div class="vm-contact-line" style="color:#4b5563;"><i class="fa-solid fa-map-pin" style="width:12px;text-align:center;"></i> ' + esc(m.location_label) + '</div>' : '') +
                            '<div class="vm-contact-line" style="margin-top:2px;">' + geoHtml + '</div>' +
                            (socialIcons ? '<div class="vm-social-row">' + socialIcons + '</div>' : '') +
                        '</div>' +
                        '<div class="vm-contact-aside">' +
                            '<div class="vm-row-actions">' +
                                '<button type="button" class="vm-row-actions-btn" data-toggle-actions="' + m.user_id + '">Actions <i class="fa-solid fa-caret-down"></i></button>' +
                                '<div class="vm-row-actions-menu">' +
                                    '<button type="button" data-act="details" data-id="' + m.user_id + '">Account Details</button>' +
                                    (m.live_url ? '<a href="' + esc(m.live_url) + '" target="_blank">View Live Profile</a>' : '<button type="button" disabled style="opacity:.45;">View Live Profile</button>') +
                                    '<button type="button" data-act="edit" data-id="' + m.user_id + '">Quick Edit</button>' +
                                    '<button type="button" data-act="login_as_member" data-id="' + m.user_id + '">Login as Member</button>' +
                                    '<a href="viewInquiries.php?search=' + encodeURIComponent(m.email) + '">Compose Email</a>' +
                                    '<button type="button" data-act="details" data-id="' + m.user_id + '">Payment History</button>' +
                                    '<button type="button" data-act="edit" data-id="' + m.user_id + '">Update Credit Card</button>' +
                                    '<button type="button" data-act="password" data-id="' + m.user_id + '">Change Password</button>' +
                                    '<button type="button" class="vm-danger-item" data-act="delete" data-id="' + m.user_id + '">Delete Account</button>' +
                                    '<button type="button" data-act="clone" data-id="' + m.user_id + '">Clone Account</button>' +
                                '</div>' +
                            '</div>' +
                            '<a class="vm-views-card" data-act="stats" data-id="' + m.user_id + '">' +
                                '<span class="vm-views-num">' + m.view_count + '</span>' +
                                '<span class="vm-views-lbl">Profile Views</span>' +
                            '</a>' +
                        '</div>' +
                    '</div>' +
                '</td>' +
                '<td class="col-membership">' +
                    '<div class="vm-membership-cell">' +
                        '<div>Member ID: #' + m.user_id + '</div>' +
                        '<div><a class="vm-plan-link" href="membershipLevels.php">' + esc(m.plan_name) + ' <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:10px;"></i></a></div>' +
                        (m.joined_display ? '<div>Joined via ' + esc(m.joined_via) + ' ' + esc(m.joined_display) + '</div>' : '<div>Joined via ' + esc(m.joined_via) + '</div>') +
                        (m.login_display ? '<div style="color:#6b7280;">Last Login: ' + esc(m.login_display) + '</div>' : '') +
                        (m.profession_name ? '<div style="color:#4b5563;">Category: <strong>' + esc(m.profession_name) + '</strong></div>' : '') +
                        syncChip +
                    '</div>' +
                '</td>' +
                '<td class="col-revenue">' + revHtml + '</td>' +
            '</tr>';
        }).join('');

        updateSelectedHint();
    }

    function renderPagination() {
        var wrap = document.getElementById('vmPagination');
        if (state.total <= state.limit && state.totalPages <= 1) {
            wrap.innerHTML = '';
            return;
        }
        var btns = '<button type="button" class="vm-page-btn" data-page="' + (state.page - 1) + '"' + (state.page <= 1 ? ' disabled' : '') + '>&laquo; Prev</button>';
        for (var p = 1; p <= state.totalPages; p++) {
            btns += '<button type="button" class="vm-page-btn' + (p === state.page ? ' active' : '') + '" data-page="' + p + '">' + p + '</button>';
        }
        btns += '<button type="button" class="vm-page-btn" data-page="' + (state.page + 1) + '"' + (state.page >= state.totalPages ? ' disabled' : '') + '>Next &raquo;</button>';
        wrap.innerHTML = '<div>Page ' + state.page + ' of ' + state.totalPages + '</div><div class="vm-page-btns">' + btns + '</div>';
    }

    function getSelectedIds() {
        return Object.keys(state.selectedIds).filter(function (k) { return state.selectedIds[k]; }).map(Number);
    }

    function updateSelectedHint() {
        var ids = getSelectedIds();
        document.getElementById('vmSelectedHint').textContent = ids.length ? (ids.length + ' selected') : '';
    }

    /* ---------------- Modals ---------------- */
    function openModal(id) { document.getElementById(id).classList.add('open'); }
    function closeModal(id) { document.getElementById(id).classList.remove('open'); }

    function openAddMemberModal() {
        document.getElementById('vmMemberModalTitle').textContent = 'Add New Member';
        document.getElementById('mUserId').value = '';
        document.getElementById('vmMemberForm').reset();
        document.getElementById('mActive').value = '2';
        document.getElementById('mEmail').required = true;
        openModal('vmMemberModal');
    }

    function openQuickEditModal(uid) {
        apiRequest('GET', API_URL + '?action=get_member&user_id=' + uid, null, function (code, res) {
            if (!res || res.status !== 'success') {
                showToast((res && res.message) || 'Could not load member', 'error');
                return;
            }
            var m = res.member;
            document.getElementById('vmMemberModalTitle').textContent = 'Quick Edit — Member #' + m.user_id;
            document.getElementById('mUserId').value = m.user_id;
            document.getElementById('mFirstName').value = m.first_name || '';
            document.getElementById('mLastName').value = m.last_name || '';
            document.getElementById('mEmail').value = m.email || '';
            document.getElementById('mPassword').value = '';
            document.getElementById('mCompany').value = m.company || '';
            document.getElementById('mPhone').value = m.phone_number || '';
            document.getElementById('mPlan').value = String(m.subscription_id || 3);
            document.getElementById('mActive').value = String(m.active !== undefined ? m.active : 2);
            document.getElementById('mListingType').value = m.listing_type || 'Individual';
            document.getElementById('mVerified').value = String(m.verified || 0);
            document.getElementById('mTopCat').value = String(m.profession_id || 0);
            document.getElementById('mFeatured').value = String(m.featured || 0);
            document.getElementById('mAddress1').value = m.address1 || '';
            document.getElementById('mCity').value = m.city || '';
            document.getElementById('mStateCode').value = m.state_code || '';
            document.getElementById('mCountryCode').value = m.country_code || '';
            document.getElementById('mZipCode').value = m.zip_code || '';
            document.getElementById('mWebsite').value = m.website || '';
            openModal('vmMemberModal');
        });
    }

    function openDetailsModal(uid) {
        var body = document.getElementById('vmDetailsBody');
        body.innerHTML = '<div style="text-align:center;padding:24px;"><i class="fa-solid fa-spinner fa-spin"></i> Loading member details...</div>';
        document.getElementById('vmDetailsEditBtn').onclick = function () { closeModal('vmDetailsModal'); openQuickEditModal(uid); };
        openModal('vmDetailsModal');
        apiRequest('GET', API_URL + '?action=get_member&user_id=' + uid, null, function (code, res) {
            if (!res || res.status !== 'success') {
                body.innerHTML = '<div style="color:#dc2626;">Failed to load member details.</div>';
                return;
            }
            var m = res.member;
            document.getElementById('vmDetailsTitle').textContent = 'Account Details — #' + m.user_id + ' ' + ((m.first_name || '') + ' ' + (m.last_name || '')).trim();
            body.innerHTML =
                '<table class="vm-detail-table">' +
                '<tr><th>Member ID</th><td>#' + esc(m.user_id) + '</td></tr>' +
                '<tr><th>Name</th><td>' + esc(((m.first_name || '') + ' ' + (m.last_name || '')).trim()) + '</td></tr>' +
                '<tr><th>Email</th><td>' + esc(m.email) + '</td></tr>' +
                '<tr><th>Company</th><td>' + esc(m.company || '—') + '</td></tr>' +
                '<tr><th>Phone</th><td>' + esc(m.phone_number || '—') + '</td></tr>' +
                '<tr><th>Listing Type</th><td>' + esc(m.listing_type || 'Individual') + '</td></tr>' +
                '<tr><th>Account Status</th><td>' + esc(m.status_label) + '</td></tr>' +
                '<tr><th>Membership Plan</th><td>' + esc(m.subscription_name || 'Unassigned') + '</td></tr>' +
                '<tr><th>Top Category</th><td>' + esc(m.profession_name || 'Unassigned') + '</td></tr>' +
                '<tr><th>Location</th><td>' + esc([m.address1, m.city, m.state_code, m.country_code, m.zip_code].filter(Boolean).join(', ') || '—') + '</td></tr>' +
                '<tr><th>Coordinates</th><td>' + esc((m.lat && m.lon) ? (m.lat + ', ' + m.lon) : 'Not geocoded') + '</td></tr>' +
                '<tr><th>Joined</th><td>' + esc(m.joined_display || '—') + '</td></tr>' +
                '<tr><th>Last Login</th><td>' + esc(m.login_display || '—') + '</td></tr>' +
                '<tr><th>Sync Status</th><td>' + esc((m.meta && m.meta.sync_status) || 'synced') + '</td></tr>' +
                '</table>';
        });
    }

    function openActionModal(title, bodyHtml, footerHtml, sizeClass) {
        var box = document.getElementById('vmActionModalBox');
        box.className = 'vm-modal ' + (sizeClass || 'modal-sm');
        document.getElementById('vmActionModalTitle').textContent = title;
        document.getElementById('vmActionModalBody').innerHTML = bodyHtml;
        document.getElementById('vmActionModalFooter').innerHTML = footerHtml;
        openModal('vmActionModal');
    }

    function openPasswordModal(uid) {
        openActionModal(
            'Change Password — Member #' + uid,
            '<div class="vm-form-group"><label>New Password</label><input type="password" class="vm-input" id="actNewPwd" placeholder="Enter new password"></div>',
            '<button type="button" class="vm-btn" data-close="vmActionModal">Cancel</button><button type="button" class="vm-btn vm-btn-primary" id="actSavePwdBtn">Update Password</button>'
        );
        document.getElementById('actSavePwdBtn').onclick = function () {
            var pwd = document.getElementById('actNewPwd').value;
            if (pwd.length < 4) { showToast('Password must be at least 4 characters.', 'warning'); return; }
            apiRequest('POST', API_URL + '?action=update_member', toFormBody({ user_id: uid, new_password: pwd }), function (c, res) {
                showToast((res && res.message) || 'Updated', res && res.status === 'success' ? '' : 'error');
                if (res && res.status === 'success') closeModal('vmActionModal');
            });
        };
    }

    function openGeocodeEditModal(uid) {
        var m = state.items.find(function (x) { return x.user_id === uid; });
        openActionModal(
            'Manual Geocoding — Member #' + uid,
            '<p style="margin-top:0;color:#4b5563;">Update latitude and longitude coordinates for <strong>' + esc(m ? m.full_name : ('#' + uid)) + '</strong>:</p>' +
            '<div class="vm-form-grid">' +
                '<div class="vm-form-group"><label>Latitude</label><input class="vm-input" id="actLat" value="' + esc(m ? m.lat : '') + '" placeholder="e.g. 12.9716"></div>' +
                '<div class="vm-form-group"><label>Longitude</label><input class="vm-input" id="actLon" value="' + esc(m ? m.lon : '') + '" placeholder="e.g. 77.5946"></div>' +
            '</div>',
            '<button type="button" class="vm-btn" data-close="vmActionModal">Cancel</button><button type="button" class="vm-btn vm-btn-primary" id="actSaveGeoBtn">Save Coordinates</button>'
        );
        document.getElementById('actSaveGeoBtn').onclick = function () {
            var lat = document.getElementById('actLat').value.trim();
            var lon = document.getElementById('actLon').value.trim();
            apiRequest('POST', API_URL + '?action=update_member', toFormBody({ user_id: uid, lat: lat, lon: lon }), function (c, res) {
                showToast((res && res.message) || 'Updated', res && res.status === 'success' ? '' : 'error');
                if (res && res.status === 'success') { closeModal('vmActionModal'); loadMembers(state.page); }
            });
        };
    }

    function openPendingGeocodeModal() {
        openActionModal('Sync Members with Google Maps', '<div style="padding:16px;text-align:center;"><i class="fa-solid fa-spinner fa-spin"></i> Checking pending members...</div>', '<button type="button" class="vm-btn" data-close="vmActionModal">Close</button>', 'modal-lg');
        apiRequest('GET', API_URL + '?action=pending_geocode', null, function (c, res) {
            if (!res || res.status !== 'success') return;
            var rows = res.items || [];
            if (!rows.length) {
                document.getElementById('vmActionModalBody').innerHTML = '<div style="padding:16px;text-align:center;color:#0b6e58;"><i class="fa-solid fa-circle-check"></i> All members with addresses are geocoded!</div>';
                return;
            }
            document.getElementById('vmActionModalBody').innerHTML =
                '<p style="margin-top:0;color:#4b5563;">The following <strong>' + rows.length + '</strong> member(s) have a location/address but no latitude/longitude coordinates yet:</p>' +
                '<table class="vm-detail-table"><thead><tr><th>ID</th><th>Member</th><th>Location</th><th>Action</th></tr></thead><tbody>' +
                rows.map(function (r) {
                    var name = ((r.first_name || '') + ' ' + (r.last_name || '')).trim() || r.company || ('#' + r.user_id);
                    var loc = [r.address1, r.city, r.state_code, r.country_code, r.zip_code].filter(Boolean).join(', ');
                    return '<tr><td>#' + r.user_id + '</td><td>' + esc(name) + '</td><td>' + esc(loc) + '</td><td><button type="button" class="vm-btn vm-btn-primary" style="height:26px;font-size:11.5px;" onclick="window.vmOpenGeo(' + r.user_id + ')">Set Lat/Lon</button></td></tr>';
                }).join('') + '</tbody></table>';
        });
    }
    window.vmOpenGeo = function (uid) { closeModal('vmActionModal'); openGeocodeEditModal(uid); };

    function openStatsModal(uid) {
        openActionModal('Profile Statistics — Member #' + uid, '<div style="text-align:center;padding:16px;"><i class="fa-solid fa-spinner fa-spin"></i></div>', '<button type="button" class="vm-btn" data-close="vmActionModal">Close</button>', 'modal-lg');
        apiRequest('GET', API_URL + '?action=get_member&user_id=' + uid, null, function (c, res) {
            if (!res || res.status !== 'success') return;
            var clicks = res.member.recent_clicks || [];
            if (!clicks.length) {
                document.getElementById('vmActionModalBody').innerHTML = '<div style="padding:18px;text-align:center;color:#6b7280;">No recorded profile clicks yet for this member.</div>';
                return;
            }
            document.getElementById('vmActionModalBody').innerHTML =
                '<table class="vm-detail-table"><thead><tr><th>Type</th><th>Name</th><th>Date</th></tr></thead><tbody>' +
                clicks.map(function (cl) {
                    return '<tr><td>' + esc(cl.click_type) + '</td><td>' + esc(cl.click_name || cl.click_url || '—') + '</td><td>' + esc(cl.date_clicked) + '</td></tr>';
                }).join('') + '</tbody></table>';
        });
    }

    function openSmartListModal(bulkIds) {
        openActionModal(
            'Create Smart List',
            '<div class="vm-form-group"><label>Smart List Name</label><input class="vm-input" id="actSlName" placeholder="e.g. Active Boutique Owners"></div>',
            '<button type="button" class="vm-btn" data-close="vmActionModal">Cancel</button><button type="button" class="vm-btn vm-btn-teal" id="actSlSaveBtn">Create Smart List</button>'
        );
        document.getElementById('actSlSaveBtn').onclick = function () {
            var name = document.getElementById('actSlName').value.trim();
            if (!name) { showToast('Enter a Smart List name', 'warning'); return; }
            if (bulkIds && bulkIds.length) {
                apiRequest('POST', API_URL + '?action=bulk_action', toFormBody({ bulk_type: 'create_smart_list', value: name, user_ids: bulkIds }), function (c, res) {
                    showToast((res && res.message) || 'Done', res && res.status === 'success' ? '' : 'error');
                    if (res && res.status === 'success') closeModal('vmActionModal');
                });
            } else {
                apiRequest('POST', API_URL + '?action=create_smart_list', toFormBody({ name: name, filters: JSON.stringify(getFilters()) }), function (c, res) {
                    showToast((res && res.message) || 'Done', res && res.status === 'success' ? '' : 'error');
                    if (res && res.status === 'success') closeModal('vmActionModal');
                });
            }
        };
    }

    function openInsightsModal() {
        var activeCount = state.items.filter(function (m) { return m.active === 2; }).length;
        var verifiedCount = state.items.filter(function (m) { return m.verified === 1; }).length;
        var geoMissing = document.getElementById('vmPendingGeoCount').textContent;
        openActionModal(
            'Member Insights Summary',
            '<table class="vm-detail-table">' +
                '<tr><th>Total Matching Members</th><td><strong>' + state.total + '</strong></td></tr>' +
                '<tr><th>Active (Current Page)</th><td><strong>' + activeCount + '</strong></td></tr>' +
                '<tr><th>Verified (Current Page)</th><td><strong>' + verifiedCount + '</strong></td></tr>' +
                '<tr><th>Pending Geocode Sync</th><td><strong>' + esc(geoMissing) + '</strong></td></tr>' +
            '</table>',
            '<button type="button" class="vm-btn vm-btn-primary" data-close="vmActionModal">Close</button>'
        );
    }

    /* ---------------- Bulk Actions ---------------- */
    function handleBulkApply() {
        var type = document.getElementById('vmBulkSelect').value;
        var ids = getSelectedIds();
        if (!type) { showToast('Please select a bulk action.', 'warning'); return; }
        if (!ids.length) { showToast('Please check at least one member row.', 'warning'); return; }

        if (type === 'create_smart_list') { openSmartListModal(ids); return; }

        if (type === 'delete_members') {
            openActionModal(
                'Delete ' + ids.length + ' Member(s)?',
                '<p style="color:#b91c1c;margin:0;">This will permanently remove the selected <strong>' + ids.length + '</strong> member(s) locally and send delete requests to Main BD.</p>',
                '<button type="button" class="vm-btn" data-close="vmActionModal">Cancel</button><button type="button" class="vm-btn vm-btn-danger" id="actBulkGo">Delete Permanently</button>'
            );
            document.getElementById('actBulkGo').onclick = function () {
                apiRequest('POST', API_URL + '?action=bulk_action', toFormBody({ bulk_type: 'delete_members', user_ids: ids }), function (c, res) {
                    showToast((res && res.message) || 'Done', res && res.status === 'success' ? '' : 'error');
                    if (res && res.status === 'success') { state.selectedIds = {}; closeModal('vmActionModal'); loadMembers(state.page); }
                });
            };
            return;
        }

        var fieldHtml = '';
        var f = state.facets;
        if (type === 'update_status') {
            fieldHtml = '<select class="vm-select" id="actBulkVal">' + (f.statuses || []).map(function (s) { return '<option value="' + s.value + '">' + esc(s.label) + '</option>'; }).join('') + '</select>';
        } else if (type === 'update_verified') {
            fieldHtml = '<select class="vm-select" id="actBulkVal"><option value="1">Verified</option><option value="0">Not Verified</option></select>';
        } else if (type === 'update_listing_type') {
            fieldHtml = '<select class="vm-select" id="actBulkVal"><option value="Individual">Individual</option><option value="Company">Company</option></select>';
        } else if (type === 'update_top_category') {
            fieldHtml = '<select class="vm-select" id="actBulkVal"><option value="0">Unassigned</option>' + (f.top_categories || []).map(function (c) { return '<option value="' + c.id + '">' + esc(c.name) + '</option>'; }).join('') + '</select>';
        } else if (type === 'update_all_categories') {
            fieldHtml = '<div class="vm-form-group" style="margin-bottom:8px;"><label>Top-Level Category</label><select class="vm-select" id="actBulkVal"><option value="0">Unassigned</option>' + (f.top_categories || []).map(function (c) { return '<option value="' + c.id + '">' + esc(c.name) + '</option>'; }).join('') + '</select></div>' +
                '<div class="vm-form-group"><label>Sub Category</label><select class="vm-select" id="actBulkSub"><option value="0">Keep / None</option>' + (f.sub_categories || []).map(function (c) { return '<option value="' + c.id + '">' + esc(c.name) + '</option>'; }).join('') + '</select></div>';
        } else if (type === 'update_join_date') {
            fieldHtml = '<input type="date" class="vm-input" id="actBulkVal">';
        } else if (type === 'update_plan') {
            fieldHtml = '<select class="vm-select" id="actBulkVal">' + (f.plans || []).map(function (p) { return '<option value="' + p.id + '">' + esc(p.name) + ' (#' + p.id + ')</option>'; }).join('') + '</select>';
        } else if (type === 'update_tags') {
            fieldHtml = '<div class="vm-form-group" style="margin-bottom:8px;"><label>Tag</label><select class="vm-select" id="actBulkVal">' + (f.tags || []).map(function (t) { return '<option value="' + t.id + '">' + esc(t.name) + '</option>'; }).join('') + '</select></div>' +
                '<div class="vm-form-group"><label>Action</label><select class="vm-select" id="actBulkSub"><option value="add">Add Tag</option><option value="remove">Remove Tag</option></select></div>';
        } else if (type === 'update_credits') {
            fieldHtml = '<div class="vm-form-group" style="margin-bottom:8px;"><label>Amount</label><input type="number" step="0.01" min="0" class="vm-input" id="actBulkVal" value="0"></div>' +
                '<div class="vm-form-group"><label>Action</label><select class="vm-select" id="actBulkSub"><option value="add">Add Credits</option><option value="remove">Remove Credits</option></select></div>';
        } else {
            fieldHtml = '<input type="number" min="0" class="vm-input" id="actBulkVal" placeholder="Enter Member ID">';
        }

        openActionModal(
            'Bulk Action (' + ids.length + ' selected)',
            fieldHtml,
            '<button type="button" class="vm-btn" data-close="vmActionModal">Cancel</button><button type="button" class="vm-btn vm-btn-primary" id="actBulkGo">Apply &amp; Sync</button>'
        );
        document.getElementById('actBulkGo').onclick = function () {
            var valEl = document.getElementById('actBulkVal');
            var subEl = document.getElementById('actBulkSub');
            var payload = { bulk_type: type, user_ids: ids, value: valEl ? valEl.value : '', sub_value: subEl ? subEl.value : '' };
            apiRequest('POST', API_URL + '?action=bulk_action', toFormBody(payload), function (c, res) {
                showToast((res && res.message) || 'Done', res && res.status === 'success' ? '' : 'error');
                if (res && res.status === 'success') { state.selectedIds = {}; closeModal('vmActionModal'); loadMembers(state.page); }
            });
        };
    }

    /* ---------------- Event Wiring ---------------- */
    document.addEventListener('click', function (e) {
        var closeBtn = e.target.closest('[data-close]');
        if (closeBtn) { closeModal(closeBtn.getAttribute('data-close')); return; }

        if (e.target.classList.contains('vm-modal-backdrop')) {
            e.target.classList.remove('open');
            return;
        }

        var copyBtn = e.target.closest('[data-copy]');
        if (copyBtn) { copyText(copyBtn.getAttribute('data-copy'), copyBtn.getAttribute('data-label')); return; }

        var toggleAct = e.target.closest('[data-toggle-actions]');
        if (toggleAct) {
            e.stopPropagation();
            var wrap = toggleAct.closest('.vm-row-actions');
            var wasOpen = wrap.classList.contains('open');
            closeAllMenus();
            if (!wasOpen) wrap.classList.add('open');
            return;
        }

        var actEl = e.target.closest('[data-act]');
        if (actEl) {
            var act = actEl.getAttribute('data-act');
            var uid = parseInt(actEl.getAttribute('data-id'), 10);
            closeAllMenus();
            if (act === 'details') openDetailsModal(uid);
            else if (act === 'edit') openQuickEditModal(uid);
            else if (act === 'login_as_member') {
                var f = document.createElement('form');
                f.method = 'POST';
                f.action = API_URL + '?action=login_as_member';
                f.target = '_blank';
                f.style.display = 'none';
                var iUid = document.createElement('input');
                iUid.type = 'hidden';
                iUid.name = 'user_id';
                iUid.value = String(uid);
                var iCsrf = document.createElement('input');
                iCsrf.type = 'hidden';
                iCsrf.name = 'csrf_token';
                iCsrf.value = CSRF_TOKEN;
                f.appendChild(iUid);
                f.appendChild(iCsrf);
                document.body.appendChild(f);
                f.submit();
                setTimeout(function () { f.remove(); }, 500);
            }
            else if (act === 'password') openPasswordModal(uid);
            else if (act === 'geocode') openGeocodeEditModal(uid);
            else if (act === 'stats') openStatsModal(uid);
            else if (act === 'clone') {
                apiRequest('POST', API_URL + '?action=clone_member', toFormBody({ user_id: uid }), function (c, res) {
                    showToast((res && res.message) || 'Cloned', res && res.status === 'success' ? '' : 'error');
                    if (res && res.status === 'success') loadMembers(1);
                });
            } else if (act === 'delete') {
                openActionModal(
                    'Delete Member #' + uid + '?',
                    '<p style="color:#b91c1c;margin:0;">Are you sure you want to permanently delete Member #' + uid + '? This will sync the deletion to Main BD.</p>',
                    '<button type="button" class="vm-btn" data-close="vmActionModal">Cancel</button><button type="button" class="vm-btn vm-btn-danger" id="actDelOne">Delete Account</button>'
                );
                document.getElementById('actDelOne').onclick = function () {
                    apiRequest('POST', API_URL + '?action=delete_member', toFormBody({ user_id: uid }), function (c, res) {
                        showToast((res && res.message) || 'Deleted', res && res.status === 'success' ? '' : 'error');
                        if (res && res.status === 'success') { closeModal('vmActionModal'); loadMembers(state.page); }
                    });
                };
            }
            return;
        }

        var pageBtn = e.target.closest('[data-page]');
        if (pageBtn && !pageBtn.disabled) {
            loadMembers(parseInt(pageBtn.getAttribute('data-page'), 10));
            return;
        }

        var drClear = e.target.closest('[data-dr-clear]');
        if (drClear) {
            var which = drClear.getAttribute('data-dr-clear');
            if (which === 'joined') {
                document.getElementById('fJoinedFrom').value = '';
                document.getElementById('fJoinedTo').value = '';
                document.getElementById('fJoinedLabel').value = '';
            } else {
                document.getElementById('fLoginFrom').value = '';
                document.getElementById('fLoginTo').value = '';
                document.getElementById('fLoginLabel').value = '';
            }
            closeAllMenus();
            return;
        }

        var drApply = e.target.closest('[data-dr-apply]');
        if (drApply) {
            var w = drApply.getAttribute('data-dr-apply');
            var fEl = document.getElementById(w === 'joined' ? 'fJoinedFrom' : 'fLoginFrom');
            var tEl = document.getElementById(w === 'joined' ? 'fJoinedTo' : 'fLoginTo');
            var lbl = document.getElementById(w === 'joined' ? 'fJoinedLabel' : 'fLoginLabel');
            lbl.value = (fEl.value || tEl.value) ? ((fEl.value || 'Any') + ' – ' + (tEl.value || 'Any')) : '';
            closeAllMenus();
            return;
        }

        if (!e.target.closest('.vm-ms, .vm-row-actions, .vm-list-actions, .vm-daterange-wrap')) {
            closeAllMenus();
        }
    });

    document.getElementById('vmFilterForm').addEventListener('submit', function (e) { e.preventDefault(); loadMembers(1); });
    document.getElementById('vmSortSelect').addEventListener('change', function () { loadMembers(1); });
    document.getElementById('vmAddMemberBtn').addEventListener('click', openAddMemberModal);
    document.getElementById('vmGeocodeBtn').addEventListener('click', openPendingGeocodeModal);
    document.getElementById('vmBulkApplyBtn').addEventListener('click', handleBulkApply);
    document.getElementById('vmButlerCardBtn').addEventListener('click', openInsightsModal);
    document.getElementById('vmTopButlerBtn').addEventListener('click', openInsightsModal);
    document.getElementById('vmCreateSmartListBtn').addEventListener('click', function () { closeAllMenus(); openSmartListModal(null); });
    document.getElementById('vmExportCsvBtn').addEventListener('click', function () {
        closeAllMenus();
        window.location.href = API_URL + '?action=export_csv&filters=' + encodeURIComponent(JSON.stringify(getFilters()));
    });

    document.getElementById('vmListActionsBtn').addEventListener('click', function (e) {
        e.stopPropagation();
        var wrap = document.getElementById('vmListActionsWrap');
        var wasOpen = wrap.classList.contains('open');
        closeAllMenus();
        if (!wasOpen) wrap.classList.add('open');
    });

    ['drJoined', 'drLogin'].forEach(function (id) {
        var wrap = document.getElementById(id);
        wrap.querySelector('input[readonly]').addEventListener('click', function (e) {
            e.stopPropagation();
            var wasOpen = wrap.classList.contains('open');
            closeAllMenus();
            if (!wasOpen) wrap.classList.add('open');
        });
        wrap.querySelector('.vm-daterange-pop').addEventListener('click', function (e) { e.stopPropagation(); });
    });

    document.getElementById('vmSelectAll').addEventListener('change', function (e) {
        var checked = e.target.checked;
        document.querySelectorAll('.vm-row-chk').forEach(function (chk) {
            chk.checked = checked;
            state.selectedIds[chk.value] = checked;
        });
        updateSelectedHint();
    });

    document.getElementById('vmTableBody').addEventListener('change', function (e) {
        if (!e.target.classList.contains('vm-row-chk')) return;
        state.selectedIds[e.target.value] = e.target.checked;
        updateSelectedHint();
    });

    document.getElementById('vmMemberForm').addEventListener('submit', function (e) {
        e.preventDefault();
        var uid = document.getElementById('mUserId').value;
        var payload = {
            first_name: document.getElementById('mFirstName').value.trim(),
            last_name: document.getElementById('mLastName').value.trim(),
            email: document.getElementById('mEmail').value.trim(),
            company: document.getElementById('mCompany').value.trim(),
            phone_number: document.getElementById('mPhone').value.trim(),
            subscription_id: document.getElementById('mPlan').value,
            active: document.getElementById('mActive').value,
            listing_type: document.getElementById('mListingType').value,
            verified: document.getElementById('mVerified').value,
            profession_id: document.getElementById('mTopCat').value,
            featured: document.getElementById('mFeatured').value,
            address1: document.getElementById('mAddress1').value.trim(),
            city: document.getElementById('mCity').value.trim(),
            state_code: document.getElementById('mStateCode').value.trim(),
            country_code: document.getElementById('mCountryCode').value.trim(),
            zip_code: document.getElementById('mZipCode').value.trim(),
            website: document.getElementById('mWebsite').value.trim()
        };
        var pwd = document.getElementById('mPassword').value;
        if (uid) {
            payload.user_id = uid;
            if (pwd) payload.new_password = pwd;
        } else if (pwd) {
            payload.password = pwd;
        }
        var btn = document.getElementById('vmMemberSaveBtn');
        btn.disabled = true;
        btn.textContent = 'Saving...';
        apiRequest('POST', API_URL + '?action=' + (uid ? 'update_member' : 'create_member'), toFormBody(payload), function (c, res) {
            btn.disabled = false;
            btn.textContent = 'Save & Sync to Main BD';
            showToast((res && res.message) || 'Saved', res && res.status === 'success' ? (res.bd_synced === false ? 'warning' : '') : 'error');
            if (res && res.status === 'success') {
                closeModal('vmMemberModal');
                loadMembers(uid ? state.page : 1);
            }
        });
    });

    // Manual BD Sync button (BD -> Localhost pull sync ONLY via this button)
    document.getElementById('vmBdSyncBtn').addEventListener('click', function () {
        var btn = this;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Syncing...';
        apiRequest('POST', API_URL + '?action=bd_sync', toFormBody({}), function (c, res) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-arrows-rotate"></i> BD Sync';
            showToast((res && res.message) || 'BD Sync finished', res && res.status === 'success' ? '' : 'error');
            if (res && res.status === 'success') {
                apiRequest('GET', API_URL + '?action=facets', null, function (fc, fRes) {
                    if (fRes && fRes.status === 'success') { state.facets = fRes.facets; populateFacets(); }
                });
                loadMembers(1);
            }
        });
    });

    // Top global search shortcut for Members
    document.getElementById('vmGlobalSearchForm').addEventListener('submit', function () {
        var q = document.getElementById('vmGlobalSearchInput').value.trim();
        document.getElementById('fKeyword').value = q;
        loadMembers(1);
    });

    // Initial render straight from server-hydrated DB data (instant load, zero JS hardcoding)
    populateFacets();
    renderTable();
    renderPagination();
})();
</script>
</body>
</html>
