<?php
/**
 * my-event-bookings.php - Localhost Seller Dashboard (Task 44)
 * Renders member navbar + sidebar + bookings on events published by the
 * authenticated seller, reusing Main BD's authoritative list_bookings endpoint
 * and the local event_bookings mirror for cross-environment visibility.
 */
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/bd_template_helpers.php';

$siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';

// 1. Strict server-side authentication check (guest access restricted)
if (empty($_SESSION['member_logged_in']) || empty($_SESSION['user_id'])) {
    header('Location: ' . $siteBase . '/login');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$pdo = getDbConnection();
$authEmail = '';
$userName = (string)($_SESSION['user_name'] ?? 'Member');
$userCompany = (string)($_SESSION['user_company'] ?? '');
$userFilename = '';
$planCtx = [];
$plan = [];
$planName = 'Standard Member';

if ($pdo && $userId > 0) {
    try {
        $stUser = $pdo->prepare("SELECT user_id, email, first_name, last_name, company, filename, subscription_id FROM users_data WHERE user_id = ? LIMIT 1");
        $stUser->execute([$userId]);
        $uRow = $stUser->fetch(PDO::FETCH_ASSOC);
        if (!$uRow || empty($uRow['email'])) {
            header('Location: ' . $siteBase . '/login');
            exit;
        }
        $authEmail = strtolower(trim((string)$uRow['email']));
        $fullName = trim((string)($uRow['first_name'] ?? '') . ' ' . (string)($uRow['last_name'] ?? ''));
        if ($fullName !== '') {
            $userName = $fullName;
        } elseif (!empty($uRow['company'])) {
            $userName = (string)$uRow['company'];
        }
        $userCompany = (string)($uRow['company'] ?? $userCompany);
        $userFilename = (string)($uRow['filename'] ?? '');
        if (function_exists('bd_get_member_plan_context')) {
            $planCtx = bd_get_member_plan_context($userId, $pdo);
            $plan = $planCtx['plan'] ?? [];
            if (!empty($planCtx['plan_name'])) {
                $planName = $planCtx['plan_name'];
            }
        }
    } catch (\Throwable $e) {
        header('Location: ' . $siteBase . '/login');
        exit;
    }
}

if ($authEmail === '') {
    header('Location: ' . $siteBase . '/login');
    exit;
}

// 2. Build seller-owned event catalog (server-side ownership validation)
//    Maps both local post_id and Main BD bd_post_id strictly for $userId's events (data_id = 8).
$ownedEventsByGroupKey = []; // groupKey => ['post_id', 'bd_post_id', 'post_title', 'event_date', 'sort_date', 'bookings' => []]
$localPostIdToGroupKey = [];
$bdPostIdToGroupKey = [];

$formatEventDate = static function (string $raw): string {
    $raw = trim($raw);
    if ($raw === '') {
        return '';
    }
    $digits = preg_replace('/[^0-9]/', '', $raw);
    if (strlen($digits) >= 8) {
        $dt = DateTime::createFromFormat('Ymd', substr($digits, 0, 8));
        if ($dt) {
            return $dt->format('M d, Y');
        }
    }
    $ts = strtotime($raw);
    return ($ts !== false) ? date('M d, Y', $ts) : '';
};

$hasEventBookingsTable = false;
if ($pdo) {
    try {
        $tblChk = $pdo->query("SHOW TABLES LIKE 'event_bookings'");
        $hasEventBookingsTable = ($tblChk && $tblChk->rowCount() > 0);
    } catch (\Throwable $e) {
        $hasEventBookingsTable = false;
    }

    // Load local events owned by this seller
    try {
        $stEv = $pdo->prepare("SELECT post_id, post_title, post_filename, post_start_date FROM data_posts WHERE user_id = ? AND data_id = 8 ORDER BY post_start_date DESC, post_title ASC");
        $stEv->execute([$userId]);
        foreach ($stEv->fetchAll(PDO::FETCH_ASSOC) ?: [] as $ev) {
            $lpid = (int)$ev['post_id'];
            if ($lpid <= 0) {
                continue;
            }
            $gKey = 'local_' . $lpid;
            $evTitle = trim((string)($ev['post_title'] ?? '')) ?: ('Event #' . $lpid);
            $rawDate = trim((string)($ev['post_start_date'] ?? ''));
            $ownedEventsByGroupKey[$gKey] = [
                'post_id'    => $lpid,
                'bd_post_id' => 0,
                'post_title' => $evTitle,
                'event_date' => $formatEventDate($rawDate),
                'sort_date'  => preg_replace('/[^0-9]/', '', $rawDate),
                'bookings'   => [],
            ];
            $localPostIdToGroupKey[$lpid] = $gKey;
        }
    } catch (\Throwable $e) {}

    // Link local owned events to their Main BD bd_post_id via existing event_bookings mapping
    if ($hasEventBookingsTable && !empty($localPostIdToGroupKey)) {
        try {
            $idList = implode(',', array_map('intval', array_keys($localPostIdToGroupKey)));
            $stMap = $pdo->query("SELECT DISTINCT post_id, bd_post_id FROM event_bookings WHERE post_id IN ($idList) AND bd_post_id > 0");
            if ($stMap) {
                foreach ($stMap->fetchAll(PDO::FETCH_ASSOC) ?: [] as $mr) {
                    $lpid = (int)$mr['post_id'];
                    $bpid = (int)$mr['bd_post_id'];
                    if ($bpid > 0 && isset($localPostIdToGroupKey[$lpid])) {
                        $gKey = $localPostIdToGroupKey[$lpid];
                        $ownedEventsByGroupKey[$gKey]['bd_post_id'] = $bpid;
                        $bdPostIdToGroupKey[$bpid] = $gKey;
                    }
                }
            }
        } catch (\Throwable $e) {}
    }
}

// Fetch seller's own events from Main BD API so BD-only events owned by $userId are also included
if (function_exists('callBdApi')) {
    $bdEvRes = callBdApi('data_posts/get', 'GET', [
        'property'          => 'user_id',
        'property_value'    => (string)$userId,
        'property_operator' => 'eq',
        'limit'             => 200,
    ], 8);
    if (is_array($bdEvRes['message'] ?? null)) {
        foreach ($bdEvRes['message'] as $bp) {
            if (!is_array($bp)) {
                continue;
            }
            if ((int)($bp['user_id'] ?? 0) !== $userId || (int)($bp['data_id'] ?? 0) !== 8) {
                continue;
            }
            $bpid = (int)($bp['post_id'] ?? 0);
            if ($bpid <= 0) {
                continue;
            }
            if (isset($bdPostIdToGroupKey[$bpid])) {
                // Already mapped to a local owned event
                continue;
            }
            // Match by title/filename if not yet linked by bd_post_id
            $bTitle = trim((string)($bp['post_title'] ?? ''));
            $bSlug  = trim((string)($bp['post_filename'] ?? ''));
            $gKey = 'bd_' . $bpid;
            $rawDate = trim((string)($bp['post_start_date'] ?? ''));
            $ownedEventsByGroupKey[$gKey] = [
                'post_id'    => 0,
                'bd_post_id' => $bpid,
                'post_title' => $bTitle !== '' ? $bTitle : ('Event #' . $bpid),
                'event_date' => $formatEventDate($rawDate),
                'sort_date'  => preg_replace('/[^0-9]/', '', $rawDate),
                'bookings'   => [],
            ];
            $bdPostIdToGroupKey[$bpid] = $gKey;
        }
    }
}

// 3. Gather bookings from Main BD (authoritative) + Local event_bookings mirror,
//    deduplicated by booking_id and strictly filtered to owned events only.
$seenBookingIds = [];
$totalBookings = 0;

$attachBooking = static function (array $bk, string $gKey) use (&$ownedEventsByGroupKey, &$seenBookingIds, &$totalBookings): void {
    $bkId = trim((string)($bk['booking_id'] ?? ''));
    if ($bkId !== '' && isset($seenBookingIds[$bkId])) {
        return;
    }
    if ($bkId !== '') {
        $seenBookingIds[$bkId] = true;
    }
    $ownedEventsByGroupKey[$gKey]['bookings'][] = $bk;
    $totalBookings++;
};

// 3a. Authoritative Main BD bookings (list_bookings)
if ((!empty($bdPostIdToGroupKey) || !empty($localPostIdToGroupKey)) && defined('BD_PUBLIC_URL') && defined('BD_API_KEY') && function_exists('curl_init')) {
    $ch = curl_init(rtrim(BD_PUBLIC_URL, '/') . '/api/widget/json/get/event-ticket-booking');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query([
            'etb_action' => 'list_bookings',
            'post_id'    => 0,
            'api_key'    => BD_API_KEY,
        ]),
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $respBody = curl_exec($ch);
    $respCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($respCode >= 200 && $respCode < 300 && $respBody) {
        $json = json_decode((string)$respBody, true);
        if (is_array($json) && ($json['status'] ?? '') === 'success' && is_array($json['bookings'] ?? null)) {
            foreach ($json['bookings'] as $bk) {
                $bpid = (int)($bk['post_id'] ?? 0);
                if ($bpid > 0 && isset($bdPostIdToGroupKey[$bpid])) {
                    $attachBooking($bk, $bdPostIdToGroupKey[$bpid]);
                }
            }
        }
    }
}

// 3b. Local event_bookings mirror (ensures Localhost-created bookings appear immediately)
if ($pdo && $hasEventBookingsTable && (!empty($localPostIdToGroupKey) || !empty($bdPostIdToGroupKey))) {
    try {
        $whereParts = [];
        if (!empty($localPostIdToGroupKey)) {
            $localIds = implode(',', array_map('intval', array_keys($localPostIdToGroupKey)));
            $whereParts[] = "post_id IN ($localIds)";
        }
        if (!empty($bdPostIdToGroupKey)) {
            $bdIds = implode(',', array_map('intval', array_keys($bdPostIdToGroupKey)));
            $whereParts[] = "bd_post_id IN ($bdIds)";
        }
        if (!empty($whereParts)) {
            $sqlLoc = "SELECT booking_id, post_id, bd_post_id, visitor_name, visitor_email, ticket_name, quantity, booking_status, created_at
                       FROM event_bookings
                       WHERE " . implode(' OR ', $whereParts) . "
                       ORDER BY created_at DESC, id DESC";
            $stLocBk = $pdo->query($sqlLoc);
            if ($stLocBk) {
                foreach ($stLocBk->fetchAll(PDO::FETCH_ASSOC) ?: [] as $lbk) {
                    $lpid = (int)($lbk['post_id'] ?? 0);
                    $bpid = (int)($lbk['bd_post_id'] ?? 0);
                    $gKey = '';
                    if ($bpid > 0 && isset($bdPostIdToGroupKey[$bpid])) {
                        $gKey = $bdPostIdToGroupKey[$bpid];
                    } elseif ($lpid > 0 && isset($localPostIdToGroupKey[$lpid])) {
                        $gKey = $localPostIdToGroupKey[$lpid];
                    }
                    if ($gKey !== '') {
                        $attachBooking($lbk, $gKey);
                    }
                }
            }
        }
    } catch (\Throwable $e) {}
}

// Keep only event groups that have at least 1 booking, sorted by event date desc then title
$eventGroups = [];
foreach ($ownedEventsByGroupKey as $g) {
    if (!empty($g['bookings'])) {
        usort($g['bookings'], static function (array $a, array $b): int {
            $ta = strtotime((string)($a['created_at'] ?? '')) ?: 0;
            $tb = strtotime((string)($b['created_at'] ?? '')) ?: 0;
            return $tb <=> $ta;
        });
        $eventGroups[] = $g;
    }
}
usort($eventGroups, static function (array $a, array $b): int {
    $cmp = strcmp((string)$b['sort_date'], (string)$a['sort_date']);
    if ($cmp !== 0) {
        return $cmp;
    }
    return strcasecmp((string)$a['post_title'], (string)$b['post_title']);
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookings on My Events - <?= htmlspecialchars($userName) ?> | StitchShe</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Open Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: #f7f9fa;
            color: #333333;
            font-size: 13.5px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }
        /* Top Header & Navbar (matching account/navbar.php & my-tickets.php) */
        .header-top {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 14px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .header-logo-img {
            max-height: 44px;
            width: auto;
            display: block;
        }
        .header-user-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: #495057;
            font-weight: 600;
            font-size: 13.5px;
            cursor: pointer;
            position: relative;
        }
        .header-avatar-circle {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #ced4da;
            background: #e9ecef;
        }
        .main-navbar {
            background: #192a56;
            width: 100%;
        }
        .main-nav-inner {
            max-width: 1280px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
        }
        .nav-link-item {
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 600;
            padding: 14px 22px;
            text-decoration: none;
            display: inline-block;
            transition: background 0.15s ease;
            white-space: nowrap;
        }
        .nav-link-item:hover, .nav-link-item.active {
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
        }
        /* Left Sidebar Cards (matching account/member_sidebar.php & my-tickets.php) */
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
        .dashboard-wrapper {
            max-width: 1280px;
            margin: 28px auto 60px auto;
            padding: 0 25px;
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 25px;
            align-items: start;
        }
        .right-column {
            min-width: 0;
        }
        /* Seller Bookings Panel (matching Main BD event-my-bookings) */
        .emb-panel {
            background: #ffffff;
            border: 1px solid #d9e2ec;
            border-radius: 6px;
            box-shadow: 0 2px 8px rgba(39, 60, 117, 0.06);
            overflow: hidden;
        }
        .emb-panel-header {
            background: #273c75;
            color: #ffffff;
            padding: 15px 20px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .emb-panel-header h1 {
            margin: 0;
            font-size: 20px;
            font-weight: 700;
            color: #ffffff;
            line-height: 1.3;
        }
        .emb-count-badge {
            background: rgba(255, 255, 255, 0.18);
            color: #ffffff;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
        }
        .emb-panel-body {
            padding: 20px;
        }
        .emb-event-group {
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            margin-bottom: 18px;
            overflow: hidden;
        }
        .emb-event-group:last-child {
            margin-bottom: 0;
        }
        .emb-event-group-header {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .emb-event-group-title {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            color: #1e293b;
        }
        .emb-event-group-meta {
            font-size: 12px;
            color: #64748b;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .emb-group-count {
            background: #e2e8f0;
            color: #334155;
            padding: 2px 9px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }
        .emb-table-wrap {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .emb-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 720px;
        }
        .emb-table thead th {
            background: #ffffff;
            color: #475569;
            font-weight: 700;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.02em;
            text-align: left;
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .emb-table tbody td {
            padding: 11px 12px;
            border-bottom: 1px solid #edf2f7;
            vertical-align: middle;
            font-size: 13.5px;
            color: #334155;
            white-space: nowrap;
        }
        .emb-table tbody tr:last-child td {
            border-bottom: 0;
        }
        .emb-table tbody tr:hover {
            background: #f8fafc;
        }
        .emb-booking-id {
            font-weight: 600;
            color: #1e293b;
            font-family: monospace;
            font-size: 12.5px;
        }
        .emb-status-label {
            display: inline-block;
            padding: 4px 10px;
            font-size: 11.5px;
            font-weight: 700;
            border-radius: 4px;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .emb-status-booked {
            background: #dcfce7;
            color: #166534;
        }
        .emb-status-pending {
            background: #fef3c7;
            color: #92400e;
        }
        .emb-status-cancelled {
            background: #fee2e2;
            color: #991b1b;
        }
        .emb-empty {
            text-align: center;
            padding: 36px 16px;
            color: #475569;
        }
        .emb-empty i.fa-calendar-check-o {
            font-size: 40px;
            color: #94a3b8;
            margin-bottom: 12px;
            display: block;
        }
        .emb-empty h3 {
            margin: 0 0 8px 0;
            font-size: 18px;
            color: #1e293b;
        }
        .emb-empty p {
            margin: 0 0 16px 0;
        }
        .emb-empty-btn {
            display: inline-block;
            background-color: #273c75;
            border: 1px solid #273c75;
            color: #ffffff;
            font-weight: 600;
            font-size: 12.5px;
            padding: 8px 14px;
            border-radius: 4px;
            text-decoration: none;
            white-space: nowrap;
        }
        .emb-empty-btn:hover {
            background-color: #1e2f5c;
            border-color: #1e2f5c;
            color: #ffffff;
        }
        @media (max-width: 992px) {
            .dashboard-wrapper {
                grid-template-columns: 1fr;
                padding: 0 15px;
                margin-top: 18px;
            }
            .header-top {
                padding: 12px 15px;
            }
            .nav-link-item {
                padding: 10px 14px;
                font-size: 12px;
            }
        }
        @media (max-width: 767px) {
            .emb-panel-header {
                padding: 12px 14px;
            }
            .emb-panel-header h1 {
                font-size: 17px;
            }
            .emb-panel-body {
                padding: 12px;
            }
        }
    </style>
</head>
<body>

    <?php include_once __DIR__ . '/account/navbar.php'; ?>

    <main class="dashboard-wrapper">
        <?php
        $activeMenu = 'my-event-bookings';
        include __DIR__ . '/account/member_sidebar.php';
        unset($activeMenu);
        ?>

        <section class="right-column">
            <div id="event-my-bookings" class="emb-panel">
                <div class="emb-panel-header">
                    <h1><i class="fa fa-calendar-check-o"></i> Bookings on My Events</h1>
                    <span class="emb-count-badge"><?= (int)$totalBookings ?> Booking<?= $totalBookings === 1 ? '' : 's' ?></span>
                </div>
                <div class="emb-panel-body">
                    <?php if (empty($eventGroups)) { ?>
                        <div class="emb-empty">
                            <i class="fa fa-calendar-check-o" aria-hidden="true"></i>
                            <h3>No Bookings on Your Events Yet</h3>
                            <p>Bookings made by guests or registered members on events you publish will appear here.</p>
                            <a href="<?= htmlspecialchars($siteBase, ENT_QUOTES, 'UTF-8') ?>/account/events/view.php" class="emb-empty-btn">
                                <i class="fa fa-calendar"></i> Manage My Events
                            </a>
                        </div>
                    <?php } else { ?>
                        <?php foreach ($eventGroups as $group) {
                            $gBookings = $group['bookings'];
                            $gCount = count($gBookings);
                        ?>
                            <div class="emb-event-group">
                                <div class="emb-event-group-header">
                                    <h2 class="emb-event-group-title">
                                        <i class="fa fa-calendar" aria-hidden="true"></i>
                                        <?= htmlspecialchars($group['post_title'], ENT_QUOTES, 'UTF-8') ?>
                                    </h2>
                                    <div class="emb-event-group-meta">
                                        <?php if ($group['event_date'] !== '') { ?>
                                            <span><?= htmlspecialchars($group['event_date'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php } ?>
                                        <span class="emb-group-count"><?= (int)$gCount ?> Booking<?= $gCount === 1 ? '' : 's' ?></span>
                                    </div>
                                </div>
                                <div class="emb-table-wrap">
                                    <table class="emb-table">
                                        <thead>
                                            <tr>
                                                <th>Event Name</th>
                                                <th>Booking ID</th>
                                                <th>Buyer Name</th>
                                                <th>Buyer Email</th>
                                                <th>Ticket Quantity</th>
                                                <th>Booking Date</th>
                                                <th>Booking Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($gBookings as $bk) {
                                                $rawDate = trim((string)($bk['created_at'] ?? ''));
                                                $dateFmt = '-';
                                                if ($rawDate !== '') {
                                                    $ts = strtotime($rawDate);
                                                    if ($ts !== false) {
                                                        $dateFmt = date('M d, Y', $ts);
                                                    }
                                                }
                                                $statusRaw = strtolower(trim((string)($bk['booking_status'] ?? 'pending')));
                                                $statusCls = 'emb-status-pending';
                                                $statusLbl = 'Pending';
                                                if ($statusRaw === 'booked' || $statusRaw === 'confirmed') {
                                                    $statusCls = 'emb-status-booked';
                                                    $statusLbl = 'Booked';
                                                } elseif ($statusRaw === 'cancelled' || $statusRaw === 'canceled') {
                                                    $statusCls = 'emb-status-cancelled';
                                                    $statusLbl = 'Cancelled';
                                                }
                                            ?>
                                                <tr>
                                                    <td><strong><?= htmlspecialchars($group['post_title'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                                    <td><span class="emb-booking-id"><?= htmlspecialchars((string)($bk['booking_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></td>
                                                    <td><?= htmlspecialchars((string)($bk['visitor_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td><?= htmlspecialchars((string)($bk['visitor_email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td><strong><?= (int)($bk['quantity'] ?? 1) ?></strong></td>
                                                    <td><?= htmlspecialchars($dateFmt, ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td>
                                                        <span class="emb-status-label <?= $statusCls ?>">
                                                            <?= htmlspecialchars($statusLbl, ENT_QUOTES, 'UTF-8') ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php } ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php } ?>
                    <?php } ?>
                </div>
            </div>
        </section>
    </main>

</body>
</html>
