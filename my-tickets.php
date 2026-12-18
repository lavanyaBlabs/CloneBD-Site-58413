<?php
/**
 * my-tickets.php - Localhost Buyer Dashboard (Task 43)
 * Renders member navbar + sidebar + authenticated buyer's event ticket bookings
 * using Main BD's authoritative booking storage (list_bookings).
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

// 2. Fetch authoritative bookings via Main BD authenticated list_bookings endpoint
$bookings = [];
$usedAuthoritativeApi = false;

if (defined('BD_PUBLIC_URL') && defined('BD_API_KEY') && function_exists('curl_init')) {
    $ch = curl_init(rtrim(BD_PUBLIC_URL, '/') . '/api/widget/json/get/event-ticket-booking');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'etb_action' => 'list_bookings',
            'post_id'    => 0,
            'api_key'    => BD_API_KEY,
        ]),
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $respBody = curl_exec($ch);
    $respCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($respCode >= 200 && $respCode < 300 && $respBody) {
        $json = json_decode((string)$respBody, true);
        if (is_array($json) && ($json['status'] ?? '') === 'success' && is_array($json['bookings'] ?? null)) {
            $usedAuthoritativeApi = true;
            foreach ($json['bookings'] as $bk) {
                $bkEmail = strtolower(trim((string)($bk['visitor_email'] ?? '')));
                if ($bkEmail === $authEmail) {
                    $bookings[] = $bk;
                }
            }
        }
    }
}

// Fallback to local event_bookings mirror if Main BD endpoint is unreachable
if (!$usedAuthoritativeApi && $pdo) {
    try {
        $tblChk = $pdo->query("SHOW TABLES LIKE 'event_bookings'");
        if ($tblChk && $tblChk->rowCount() > 0) {
            $stBk = $pdo->prepare("SELECT booking_id, post_id, bd_post_id, ticket_name, ticket_price, quantity, total_amount, booking_status, payment_status, created_at FROM event_bookings WHERE LOWER(TRIM(visitor_email)) = ? ORDER BY created_at DESC, id DESC");
            $stBk->execute([$authEmail]);
            $bookings = $stBk->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    } catch (\Throwable $e) {}
}

// 3. Resolve Event metadata (title, date, filename) for each booking's post_id
$eventMetaByBdPostId = [];
if (!empty($bookings)) {
    $bdPostIds = [];
    foreach ($bookings as $bk) {
        $pid = (int)($bk['bd_post_id'] ?? $bk['post_id'] ?? 0);
        if ($pid > 0) {
            $bdPostIds[$pid] = true;
        }
    }

    // Check local mirror mapping first
    if ($pdo && !empty($bdPostIds)) {
        try {
            $tblChk = $pdo->query("SHOW TABLES LIKE 'event_bookings'");
            if ($tblChk && $tblChk->rowCount() > 0) {
                $idList = implode(',', array_map('intval', array_keys($bdPostIds)));
                $stMap = $pdo->query("SELECT DISTINCT eb.bd_post_id, dp.post_title, dp.post_filename, dp.post_start_date FROM event_bookings eb INNER JOIN data_posts dp ON dp.post_id = eb.post_id WHERE eb.bd_post_id IN ($idList) AND dp.data_id = 8");
                if ($stMap) {
                    foreach ($stMap->fetchAll(PDO::FETCH_ASSOC) as $mr) {
                        $eventMetaByBdPostId[(int)$mr['bd_post_id']] = $mr;
                    }
                }
            }
        } catch (\Throwable $e) {}
    }

    // Resolve any remaining BD post_ids via Main BD data_posts/get
    foreach (array_keys($bdPostIds) as $bdPid) {
        if (isset($eventMetaByBdPostId[$bdPid])) {
            continue;
        }
        $dpRes = callBdApi('data_posts/get', 'GET', [
            'property' => 'post_id',
            'property_value' => (string)$bdPid,
            'property_operator' => 'eq',
            'limit' => 1
        ], 6);
        $bp = $dpRes['message'][0] ?? null;
        if (is_array($bp) && !empty($bp['post_id'])) {
            $eventMetaByBdPostId[$bdPid] = [
                'post_title' => (string)($bp['post_title'] ?? ''),
                'post_filename' => (string)($bp['post_filename'] ?? ''),
                'post_start_date' => (string)($bp['post_start_date'] ?? ''),
            ];
        } elseif ($pdo) {
            // Fallback to local data_posts by post_id
            try {
                $stLoc = $pdo->prepare("SELECT post_title, post_filename, post_start_date FROM data_posts WHERE post_id = ? AND data_id = 8 LIMIT 1");
                $stLoc->execute([$bdPid]);
                $lr = $stLoc->fetch(PDO::FETCH_ASSOC);
                if ($lr) {
                    $eventMetaByBdPostId[$bdPid] = $lr;
                }
            } catch (\Throwable $e) {}
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Tickets - <?= htmlspecialchars($userName) ?> | StitchShe</title>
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
        /* Top Header & Navbar (matching account/leads.php & account/navbar.php) */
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
        /* Left Sidebar Cards (matching account/member_sidebar.php) */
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
        .mt-panel {
            background: #ffffff;
            border: 1px solid #d9e2ec;
            border-radius: 6px;
            box-shadow: 0 2px 8px rgba(39, 60, 117, 0.06);
            overflow: hidden;
        }
        .mt-panel-header {
            background: #273c75;
            color: #ffffff;
            padding: 15px 20px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .mt-panel-header h1 {
            margin: 0;
            font-size: 20px;
            font-weight: 700;
            color: #ffffff;
            line-height: 1.3;
        }
        .mt-count-badge {
            background: rgba(255, 255, 255, 0.18);
            color: #ffffff;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
        }
        .mt-panel-body {
            padding: 20px;
        }
        .mt-table-wrap {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .mt-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }
        .mt-table thead th {
            background: #f8fafc;
            color: #1e293b;
            font-weight: 700;
            font-size: 13px;
            text-align: left;
            padding: 11px 12px;
            border-bottom: 2px solid #e2e8f0;
            white-space: nowrap;
        }
        .mt-table tbody td {
            padding: 12px;
            border-bottom: 1px solid #edf2f7;
            vertical-align: middle;
            font-size: 14px;
            color: #334155;
            white-space: nowrap;
        }
        .mt-table tbody td:first-child {
            white-space: normal;
            min-width: 200px;
        }
        .mt-table tbody tr:hover {
            background: #f8fafc;
        }
        .mt-event-title {
            font-weight: 700;
            color: #1e293b;
            display: block;
        }
        .mt-booking-ref {
            font-size: 12px;
            color: #64748b;
            display: block;
            margin-top: 2px;
        }
        .mt-status-label {
            display: inline-block;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 700;
            border-radius: 4px;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .mt-status-booked {
            background: #dcfce7;
            color: #166534;
        }
        .mt-status-pending {
            background: #fef3c7;
            color: #92400e;
        }
        .mt-status-cancelled {
            background: #fee2e2;
            color: #991b1b;
        }
        .mt-view-btn {
            display: inline-block;
            background-color: #273c75;
            border: 1px solid #273c75;
            color: #ffffff;
            font-weight: 600;
            font-size: 12px;
            padding: 6px 12px;
            border-radius: 4px;
            text-decoration: none;
            white-space: nowrap;
        }
        .mt-view-btn:hover {
            background-color: #1e2f5c;
            border-color: #1e2f5c;
            color: #ffffff;
        }
        .mt-empty {
            text-align: center;
            padding: 36px 16px;
            color: #475569;
        }
        .mt-empty i.fa-ticket {
            font-size: 40px;
            color: #94a3b8;
            margin-bottom: 12px;
            display: block;
        }
        .mt-empty h3 {
            margin: 0 0 8px 0;
            font-size: 18px;
            color: #1e293b;
        }
        .mt-empty p {
            margin: 0 0 16px 0;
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
            .mt-panel-header {
                padding: 12px 14px;
            }
            .mt-panel-header h1 {
                font-size: 17px;
            }
            .mt-panel-body {
                padding: 12px;
            }
        }
    </style>
</head>
<body>

    <?php include_once __DIR__ . '/account/navbar.php'; ?>

    <main class="dashboard-wrapper">
        <?php
        $activeMenu = 'my-tickets';
        include __DIR__ . '/account/member_sidebar.php';
        unset($activeMenu);
        ?>

        <section class="right-column">
            <div id="event-my-tickets" class="mt-panel">
                <div class="mt-panel-header">
                    <h1><i class="fa fa-ticket"></i> My Tickets</h1>
                    <span class="mt-count-badge"><?= count($bookings) ?> Booking<?= count($bookings) === 1 ? '' : 's' ?></span>
                </div>
                <div class="mt-panel-body">
                    <?php if (empty($bookings)) { ?>
                        <div class="mt-empty">
                            <i class="fa fa-ticket" aria-hidden="true"></i>
                            <h3>No Tickets Booked Yet</h3>
                            <p>You do not have any event ticket bookings under <strong><?= htmlspecialchars($authEmail, ENT_QUOTES, 'UTF-8') ?></strong>.</p>
                            <a href="<?= htmlspecialchars($siteBase, ENT_QUOTES, 'UTF-8') ?>/events" class="mt-view-btn">
                                <i class="fa fa-calendar"></i> Browse Events
                            </a>
                        </div>
                    <?php } else { ?>
                        <div class="mt-table-wrap">
                            <table class="mt-table">
                                <thead>
                                    <tr>
                                        <th>Event</th>
                                        <th>Event Date</th>
                                        <th>Quantity</th>
                                        <th>Status</th>
                                        <th style="text-align:right;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bookings as $bk) {
                                        $bdPid = (int)($bk['bd_post_id'] ?? $bk['post_id'] ?? 0);
                                        $meta  = $eventMetaByBdPostId[$bdPid] ?? [];
                                        $evTitle = trim((string)($meta['post_title'] ?? ''));
                                        if ($evTitle === '') {
                                            $evTitle = 'Event #' . $bdPid;
                                        }
                                        $evDateRaw = trim((string)($meta['post_start_date'] ?? ''));
                                        $evDateFmt = '-';
                                        if ($evDateRaw !== '') {
                                            $digits = preg_replace('/[^0-9]/', '', $evDateRaw);
                                            if (strlen($digits) >= 8) {
                                                $dt = DateTime::createFromFormat('Ymd', substr($digits, 0, 8));
                                                if ($dt) {
                                                    $evDateFmt = $dt->format('M d, Y');
                                                }
                                            }
                                        }
                                        $statusRaw = strtolower(trim((string)($bk['booking_status'] ?? 'pending')));
                                        $statusCls = 'mt-status-pending';
                                        $statusLbl = 'Pending';
                                        if ($statusRaw === 'booked' || $statusRaw === 'confirmed') {
                                            $statusCls = 'mt-status-booked';
                                            $statusLbl = 'Booked';
                                        } elseif ($statusRaw === 'cancelled' || $statusRaw === 'canceled') {
                                            $statusCls = 'mt-status-cancelled';
                                            $statusLbl = 'Cancelled';
                                        }
                                        $evSlug = trim((string)($meta['post_filename'] ?? ''));
                                        $evHref = $evSlug !== ''
                                            ? (rtrim($siteBase, '/') . '/' . ltrim($evSlug, '/'))
                                            : (rtrim($siteBase, '/') . '/events');
                                    ?>
                                    <tr>
                                        <td>
                                            <span class="mt-event-title"><?= htmlspecialchars($evTitle, ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="mt-booking-ref">
                                                <?= htmlspecialchars((string)($bk['ticket_name'] ?? 'Ticket'), ENT_QUOTES, 'UTF-8') ?> &middot; Ref: <?= htmlspecialchars((string)($bk['booking_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($evDateFmt, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><strong><?= (int)($bk['quantity'] ?? 1) ?></strong></td>
                                        <td>
                                            <span class="mt-status-label <?= $statusCls ?>">
                                                <?= htmlspecialchars($statusLbl, ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>
                                        <td style="text-align:right;">
                                            <a href="<?= htmlspecialchars($evHref, ENT_QUOTES, 'UTF-8') ?>" class="mt-view-btn">
                                                <i class="fa fa-external-link"></i> View Event
                                            </a>
                                        </td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </section>
    </main>

</body>
</html>
