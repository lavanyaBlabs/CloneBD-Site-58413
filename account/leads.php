<?php
// account/leads.php - Manage Leads Page for Directory Members
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../bd_template_helpers.php';

// Authentication Check
if (empty($_SESSION['member_logged_in']) || empty($_SESSION['user_id'])) {
    $_SESSION['redirect_to'] = '/account/leads.php';
    header('Location: ' . bd_get_site_base_path() . '/login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$pdo = getDbConnection();

// Refresh member and membership plan context
$planCtx = $pdo ? bd_get_member_plan_context($userId, $pdo) : [];
$fresh = $planCtx['member'] ?? [];
$plan = $planCtx['plan'] ?? [];
$planName = $planCtx['plan_name'] ?? 'Standard Member';
$siteBasePath = bd_get_site_base_path();

// Permission check: Show "Manage Leads" Link In Account Sidemenu (hide_notifications / show_manage_leads)
if (empty($planCtx['allow_manage_leads'])) {
    $_SESSION['account_flash_notice'] = 'Manage Leads is not enabled for your membership plan.';
    header('Location: ' . $siteBasePath . '/account/home.php');
    exit;
}

// User details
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

// -------------------------------------------------------------
// AJAX Handlers: Update Lead Status & My Status
// -------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_REQUEST['action'])) {
    header('Content-Type: application/json; charset=utf-8');

    if ($_REQUEST['action'] === 'update_lead_status') {
        $leadId    = (int)($_POST['lead_id'] ?? 0);
        $matchId   = (int)($_POST['match_id'] ?? 0);
        $leadStatus = (int)($_POST['lead_status'] ?? 0);
        $myStatus   = trim((string)($_POST['my_status'] ?? ''));

        if ($leadId <= 0 && $matchId <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid lead identifier']);
            exit;
        }

        if (!$pdo) {
            echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
            exit;
        }

        try {
            // Find or confirm match record for this user
            if ($matchId > 0) {
                $stChk = $pdo->prepare("SELECT match_id, lead_id FROM lead_matches WHERE match_id = ? AND user_id = ? LIMIT 1");
                $stChk->execute([$matchId, $userId]);
                $matchRow = $stChk->fetch(PDO::FETCH_ASSOC);
            } else {
                $stChk = $pdo->prepare("SELECT match_id, lead_id FROM lead_matches WHERE lead_id = ? AND user_id = ? LIMIT 1");
                $stChk->execute([$leadId, $userId]);
                $matchRow = $stChk->fetch(PDO::FETCH_ASSOC);
            }

            if ($matchRow) {
                $mId = (int)$matchRow['match_id'];
                $lId = (int)$matchRow['lead_id'];

                // Update lead_matches
                $stUp = $pdo->prepare("
                    UPDATE lead_matches 
                    SET lead_status = CASE WHEN :lstatus > 0 THEN :lstatus ELSE lead_status END,
                        lead_type = :mystatus,
                        lead_rating = :mystatus2,
                        lead_updated = :updated_now
                    WHERE match_id = :mid AND user_id = :uid
                ");
                $stUp->execute([
                    ':lstatus'     => $leadStatus,
                    ':mystatus'    => $myStatus,
                    ':mystatus2'   => $myStatus,
                    ':updated_now' => date('YmdHis'),
                    ':mid'         => $mId,
                    ':uid'         => $userId,
                ]);

                // Store in users_meta for lead_matches
                $stMetaChk = $pdo->prepare("SELECT meta_id FROM users_meta WHERE `database` = 'lead_matches' AND database_id = ? AND `key` = 'my_status' LIMIT 1");
                $stMetaChk->execute([$mId]);
                $metaId = $stMetaChk->fetchColumn();

                if ($metaId) {
                    $stMetaUp = $pdo->prepare("UPDATE users_meta SET `value` = ?, revision_timestamp = NOW() WHERE meta_id = ?");
                    $stMetaUp->execute([$myStatus, $metaId]);
                } else {
                    $stMetaIn = $pdo->prepare("INSERT INTO users_meta (`database`, database_id, `key`, `value`, date_added, revision_timestamp) VALUES ('lead_matches', ?, 'my_status', ?, ?, NOW())");
                    $stMetaIn->execute([$mId, $myStatus, date('YmdHis')]);
                }

                // Attempt BD API sync if available
                if (function_exists('callBdApi')) {
                    try {
                        callBdApi('lead_matches/update', 'PUT', [
                            'match_id'    => $mId,
                            'lead_status' => $leadStatus > 0 ? $leadStatus : null,
                            'lead_type'   => $myStatus,
                        ]);
                    } catch (\Throwable $e) {}
                }

                echo json_encode([
                    'status'    => 'success',
                    'message'   => 'Lead updated successfully',
                    'lead_id'   => $lId,
                    'match_id'  => $mId,
                    'lead_status' => $leadStatus,
                    'my_status' => $myStatus,
                ]);
                exit;
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Lead match record not found or access denied']);
                exit;
            }
        } catch (\Throwable $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            exit;
        }
    }

    if ($_REQUEST['action'] === 'save_lead_notes') {
        $matchId = (int)($_POST['match_id'] ?? 0);
        $leadId  = (int)($_POST['lead_id'] ?? 0);
        $note    = trim((string)($_POST['user_lead_note'] ?? ''));

        if (!$pdo || ($matchId <= 0 && $leadId <= 0)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid lead identifier']);
            exit;
        }

        try {
            if ($matchId > 0) {
                $stChk = $pdo->prepare("SELECT match_id, lead_id FROM lead_matches WHERE match_id = ? AND user_id = ? LIMIT 1");
                $stChk->execute([$matchId, $userId]);
            } else {
                $stChk = $pdo->prepare("SELECT match_id, lead_id FROM lead_matches WHERE lead_id = ? AND user_id = ? LIMIT 1");
                $stChk->execute([$leadId, $userId]);
            }
            $matchRow = $stChk->fetch(PDO::FETCH_ASSOC);
            if (!$matchRow) {
                echo json_encode(['status' => 'error', 'message' => 'Lead match record not found or access denied']);
                exit;
            }

            $mId = (int)$matchRow['match_id'];
            $stMetaChk = $pdo->prepare("SELECT meta_id FROM users_meta WHERE `database` = 'lead_matches' AND database_id = ? AND `key` = 'user_lead_note' LIMIT 1");
            $stMetaChk->execute([$mId]);
            $metaId = $stMetaChk->fetchColumn();
            if ($metaId) {
                $pdo->prepare("UPDATE users_meta SET `value` = ?, revision_timestamp = NOW() WHERE meta_id = ?")->execute([$note, $metaId]);
            } else {
                $pdo->prepare("INSERT INTO users_meta (`database`, database_id, `key`, `value`, date_added, revision_timestamp) VALUES ('lead_matches', ?, 'user_lead_note', ?, ?, NOW())")->execute([$mId, $note, date('YmdHis')]);
            }

            if (function_exists('callBdApi')) {
                try {
                    $stSyncM = $pdo->prepare("SELECT `value` FROM users_meta WHERE `database` = 'lead_matches' AND database_id = ? AND `key` = 'bd_sync_id' LIMIT 1");
                    $stSyncM->execute([$mId]);
                    $remoteMatchId = (int)($stSyncM->fetchColumn() ?: $mId);
                    callBdApi('lead_matches/update', 'PUT', [
                        'match_id'       => $remoteMatchId,
                        'user_lead_note' => $note,
                    ]);
                } catch (\Throwable $e) {}
            }

            echo json_encode(['status' => 'success', 'message' => 'Notes saved successfully.']);
            exit;
        } catch (\Throwable $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            exit;
        }
    }

    echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
    exit;
}

// -------------------------------------------------------------
// View More: Single Lead Detail Resolution (Authorized to logged-in member)
// -------------------------------------------------------------
$requestedLeadId = (int)($_GET['lead_id'] ?? 0);
$requestedLeadToken = trim((string)($_GET['lead_token'] ?? ''));
$isLeadDetailView = ($requestedLeadId > 0 || $requestedLeadToken !== '');
$detailLead = null;
$detailDenied = false;
$detailNote = '';
$detailBudgetLabel = '';
$currencySymbol = '₹';

if ($isLeadDetailView && $pdo) {
    try {
        $stCur = $pdo->query("SELECT `result` FROM website_settings WHERE `field` = 'member_feature_currency' LIMIT 1");
        $curRaw = trim((string)$stCur->fetchColumn());
        if ($curRaw !== '') {
            $currencySymbol = html_entity_decode($curRaw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
    } catch (\Throwable $e) {}

    try {
        $stDet = $pdo->prepare("
            SELECT lm.match_id, lm.lead_id, lm.user_id, lm.lead_matched, lm.lead_status, lm.match_price,
                   lm.lead_token, COALESCE(lm.lead_type, lm.lead_rating, '') AS my_status,
                   l.lead_name, l.lead_email, l.lead_phone, l.lead_location, l.lead_message,
                   l.top_id, l.sub_id, l.url_from, l.date_added, l.lead_price,
                   lp.name AS top_category_name, ls.name AS service_name
            FROM lead_matches lm
            JOIN leads l ON l.lead_id = lm.lead_id
            LEFT JOIN list_professions lp ON lp.profession_id = l.top_id
            LEFT JOIN list_services ls ON ls.service_id = l.sub_id
            WHERE lm.user_id = :uid AND (lm.lead_id = :lid OR (:ltok != '' AND lm.lead_token = :ltok2))
            LIMIT 1
        ");
        $stDet->execute([
            ':uid'   => $userId,
            ':lid'   => $requestedLeadId,
            ':ltok'  => $requestedLeadToken,
            ':ltok2' => $requestedLeadToken,
        ]);
        $detailLead = $stDet->fetch(PDO::FETCH_ASSOC) ?: null;

        if ($detailLead) {
            $mId = (int)$detailLead['match_id'];
            $lId = (int)$detailLead['lead_id'];

            $stMeta = $pdo->prepare("SELECT `key`, `value` FROM users_meta WHERE `database` = 'lead_matches' AND database_id = ? AND `key` IN ('my_status', 'user_lead_note')");
            $stMeta->execute([$mId]);
            $mPairs = $stMeta->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
            if (empty($detailLead['my_status']) && !empty($mPairs['my_status'])) {
                $detailLead['my_status'] = (string)$mPairs['my_status'];
            }
            $detailNote = (string)($mPairs['user_lead_note'] ?? '');

            $stB = $pdo->prepare("SELECT `value` FROM users_meta WHERE `database` = 'leads' AND database_id = ? AND `key` = 'budget_range' LIMIT 1");
            $stB->execute([$lId]);
            $bVal = trim((string)$stB->fetchColumn());
            if ($bVal !== '') {
                $detailBudgetLabel = $bVal;
                $stOpts = $pdo->query("SELECT field_options FROM form_fields WHERE form_name = 'bootstrap_get_match' AND field_name = 'budget_range' LIMIT 1");
                $rawOpts = (string)$stOpts->fetchColumn();
                if ($rawOpts !== '') {
                    foreach (preg_split('/[,\r\n]+/', $rawOpts) as $ln) {
                        $ln = trim($ln);
                        if (strpos($ln, '=>') !== false) {
                            [$bk, $bl] = explode('=>', $ln, 2);
                            if (trim($bk) === $bVal) {
                                $detailBudgetLabel = html_entity_decode(trim($bl), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                                break;
                            }
                        }
                    }
                }
            }
        } else {
            $detailDenied = true;
        }
    } catch (\Throwable $e) {
        $detailDenied = true;
    }
}

// -------------------------------------------------------------
// Filters & Data Retrieval
// -------------------------------------------------------------
$filterStatus   = trim((string)($_GET['status'] ?? ''));
$filterMyStatus = trim((string)($_GET['my_status'] ?? ''));
$filterKeyword  = trim((string)($_GET['keyword'] ?? ''));
$perPageRaw     = (int)($_GET['per_page'] ?? 25);
$perPage        = in_array($perPageRaw, [25, 50, 100], true) ? $perPageRaw : 25;
$page           = max(1, (int)($_GET['page'] ?? 1));

// Fetch all leads for this user (filtering is applied via bd_get_user_leads)
$allLeads = bd_get_user_leads($userId, $pdo, [
    'status'    => $filterStatus,
    'my_status' => $filterMyStatus,
    'keyword'   => $filterKeyword,
]);

$totalLeads = count($allLeads);
$totalPages = max(1, (int)ceil($totalLeads / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;
$pagedLeads = array_slice($allLeads, $offset, $perPage);

// Post counts for sidebar badges
$postCounts = $pdo ? bd_get_member_post_counts($userId, $pdo) : ['by_data_id' => [], 'leads' => 0, 'reviews' => 0, 'favorites' => 0];
$leadCountBadge = (int)($planCtx['lead_count'] ?? $postCounts['leads'] ?? count($allLeads));

// Status dictionaries
$leadStatusLabels = [
    1 => 'Pending',
    2 => 'Accepted',
    3 => 'Declined',
    4 => 'Sold Out',
];

$myStatusLabels = [
    '1' => 'Deal Won',
    '2' => 'Deal Lost',
    '3' => 'In Progress',
    '5' => 'Needs Contact',
];

$hideMainMenu = !empty($planCtx['hide_main_menu']);
$allowAboutTab = !empty($planCtx['allow_about_tab']);
$allowListingDetails = !empty($planCtx['allow_listing_details']);
$allowAnyPhotoUpload = !empty($planCtx['allow_any_photo_upload']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leads - <?= htmlspecialchars($fullName) ?> | StitchShe</title>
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

        /* Top Header */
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

        /* Top Navigation Bar */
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

        /* Main Dashboard Container */
        .dashboard-wrapper {
            max-width: 1280px;
            margin: 28px auto 60px auto;
            padding: 0 25px;
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 25px;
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

        /* Right Column - Manage Leads Panel */
        .leads-card {
            background: #ffffff;
            border-radius: 8px;
            border: 1px solid #ced4da;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
            overflow: hidden;
        }
        .leads-card-header {
            background: #1e355b;
            color: #ffffff;
            padding: 14px 20px;
            font-size: 16px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .leads-card-header i {
            font-size: 17px;
        }
        .leads-card-body {
            padding: 20px 24px;
        }

        /* Filters Bar */
        .leads-filter-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }
        .leads-filter-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .leads-filter-right {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .filter-select {
            height: 36px;
            padding: 6px 12px;
            font-size: 13px;
            color: #495057;
            background-color: #ffffff;
            border: 1px solid #ced4da;
            border-radius: 4px;
            outline: none;
            cursor: pointer;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .filter-select:focus {
            border-color: #80bdff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.15);
        }
        .filter-keyword-input {
            height: 36px;
            padding: 6px 12px;
            font-size: 13px;
            color: #495057;
            background-color: #ffffff;
            border: 1px solid #ced4da;
            border-radius: 4px;
            width: 200px;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .filter-keyword-input:focus {
            border-color: #80bdff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.15);
        }

        /* Leads Table */
        .table-leads-container {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #eaedf1;
            border-radius: 6px;
        }
        .table-leads {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            margin: 0;
        }
        .table-leads thead th {
            background-color: #eaedf1;
            color: #333333;
            font-size: 13px;
            font-weight: 600;
            padding: 12px 16px;
            border-bottom: 1px solid #dcdfe4;
            white-space: nowrap;
        }
        .table-leads tbody td {
            padding: 14px 16px;
            font-size: 13px;
            color: #333333;
            border-bottom: 1px solid #f1f3f5;
            vertical-align: middle;
        }
        .table-leads tbody tr:last-child td {
            border-bottom: none;
        }
        .table-leads tbody tr:hover td {
            background-color: #fbfcfd;
        }

        /* Lead Status Pill / Text */
        .lead-status-pending {
            color: #9c7c38;
            font-weight: 600;
            font-size: 13px;
        }
        .lead-status-accepted {
            color: #27ae60;
            font-weight: 600;
            font-size: 13px;
        }
        .lead-status-declined {
            color: #c0392b;
            font-weight: 600;
            font-size: 13px;
        }
        .lead-status-soldout {
            color: #7f8c8d;
            font-weight: 600;
            font-size: 13px;
        }

        .my-status-tag {
            display: inline-block;
            font-size: 12px;
            font-weight: 600;
            color: #1e355b;
            background: #eef2f8;
            padding: 2px 8px;
            border-radius: 4px;
        }

        /* View More Action Link */
        .btn-view-more {
            font-size: 13.5px;
            font-weight: 700;
            color: #212529 !important;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
            transition: color 0.15s ease;
        }
        .btn-view-more:hover {
            color: #c0392b !important;
            text-decoration: underline;
        }

        /* Table Footer & Pagination */
        .leads-table-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 18px;
            flex-wrap: wrap;
            gap: 12px;
        }
        .leads-count-text {
            color: #6c757d;
            font-size: 13px;
        }
        .pagination-container {
            display: flex;
            align-items: center;
            gap: 2px;
        }
        .btn-page {
            background-color: #ffffff;
            color: #6c757d;
            border: 1px solid #ced4da;
            padding: 6px 14px;
            font-size: 13px;
            border-radius: 4px;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-page:hover:not(.disabled) {
            background-color: #e9ecef;
            color: #212529;
        }
        .btn-page.active {
            background-color: #1e355b;
            color: #ffffff !important;
            border-color: #1e355b;
            font-weight: 600;
        }
        .btn-page.disabled {
            color: #b0b8c1;
            background-color: #ffffff;
            border-color: #e2e8f0;
            cursor: not-allowed;
        }

        /* Lead Details View (Pixel-Perfect Main BD Match) */
        .ld-shell { position: relative; }
        .ld-top-row {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            position: relative;
        }
        .ld-nav-tabs {
            display: flex;
            list-style: none;
            margin: 0;
            padding: 0;
            border-bottom: 1px solid #eaeaea;
            flex: 1;
        }
        .ld-back-tab {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background-color: #ffffff;
            border: 1.2px solid #eaeaea;
            border-bottom: 1.2px solid #ffffff;
            border-radius: 8px 8px 0 0;
            color: rgb(34, 34, 34);
            font-size: 16px;
            font-weight: 600;
            line-height: 22.85px;
            padding: 10px 15px;
            text-decoration: none;
            margin-bottom: -1px;
        }
        .ld-back-tab:hover { color: rgb(34, 34, 34); text-decoration: none; background: #fafafa; }
        .ld-print-btn {
            background-color: rgb(224, 224, 224);
            border: 1.2px solid rgb(224, 224, 224);
            border-radius: 8px;
            color: rgb(66, 66, 66);
            font-size: 12px;
            font-weight: 600;
            line-height: 18px;
            padding: 5px 10px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 8px;
        }
        .ld-print-btn:hover { background-color: #d5d5d5; }
        .ld-tab-content {
            background: #ffffff;
            border: 1px solid #eaeaea;
            border-top: none;
            border-radius: 0 8px 8px 8px;
            padding: 15px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
        }
        .ld-header-bar {
            background-color: rgb(34, 34, 34);
            color: rgb(250, 250, 250);
            font-family: 'Open Sans', 'Inter', sans-serif;
            font-size: 18px;
            font-weight: 600;
            line-height: 25.2px;
            padding: 8px 16px;
            border-radius: 12px 12px 0 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-height: 43.5px;
            margin: 0;
        }
        .ld-mark-select {
            background-color: #ffffff;
            border: 1.2px solid #d1d5db;
            border-radius: 8px;
            color: rgb(85, 85, 85);
            font-family: 'Open Sans', 'Inter', sans-serif;
            font-size: 12px;
            font-weight: 600;
            padding: 5px 10px;
            height: 30px;
            width: auto;
            outline: none;
            cursor: pointer;
        }
        .ld-well {
            background-color: #f5f5f5;
            border: 1px solid #e3e3e3;
            border-top: none;
            border-radius: 0 0 8px 8px;
            padding: 15px;
        }
        .ld-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: #ffffff;
            border: 1px solid #e6e6e6;
            border-radius: 6px;
            overflow: hidden;
            margin-bottom: 16px;
        }
        .ld-table tbody tr:nth-child(odd) { background-color: #f9f9f9; }
        .ld-table tbody tr:nth-child(even) { background-color: #ffffff; }
        .ld-table td, .ld-table th {
            padding: 8px 12px;
            border-top: 1px solid rgba(66, 66, 66, 0.1);
            font-size: 15px;
            color: rgb(34, 34, 34);
            vertical-align: middle;
        }
        .ld-table tbody tr:first-child td { border-top: none; }
        .ld-table td:first-child {
            width: 200px;
            font-weight: 600;
            color: rgb(34, 34, 34);
        }
        .ld-badge-accepted {
            display: inline-block;
            background-color: rgb(212, 216, 227);
            color: #242f4b;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            line-height: 18px;
            padding: 5px 10px;
        }
        .ld-badge-pending {
            display: inline-block;
            background-color: rgb(249, 239, 213);
            color: #816927;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            line-height: 18px;
            padding: 5px 10px;
        }
        .ld-badge-declined {
            display: inline-block;
            background-color: #fde8e8;
            color: #9b1c1c;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            line-height: 18px;
            padding: 5px 10px;
        }
        .ld-badge-soldout {
            display: inline-block;
            background-color: #e5e7eb;
            color: #374151;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            line-height: 18px;
            padding: 5px 10px;
        }
        .ld-copy-link {
            color: rgb(25, 42, 86);
            font-size: 13.6px;
            font-weight: 600;
            margin-left: 10px;
            text-decoration: none;
            cursor: pointer;
        }
        .ld-copy-link:hover { text-decoration: underline; }
        .ld-origin-box {
            display: block;
            background: #ececec;
            border-radius: 6px;
            padding: 10px 12px;
            text-align: left;
        }
        .ld-origin-label {
            display: block;
            font-size: 15px;
            font-weight: 600;
            color: rgb(34, 34, 34);
        }
        .ld-origin-url {
            display: inline-block;
            margin-top: 4px;
            color: rgb(25, 42, 86);
            font-size: 13.6px;
            font-weight: 400;
            word-break: break-all;
            text-decoration: none;
        }
        .ld-origin-url:hover { text-decoration: underline; }
        .ld-pending-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-bottom: 16px;
        }
        .ld-btn-purchase {
            background-color: rgb(39, 60, 117);
            border: none;
            border-radius: 12px;
            color: #ffffff;
            font-size: 16px;
            font-weight: 600;
            padding: 12px 16px;
            min-height: 46px;
            cursor: pointer;
            width: 100%;
        }
        .ld-btn-purchase:hover { background-color: #1f3060; }
        .ld-btn-decline {
            background-color: rgb(194, 54, 22);
            border: none;
            border-radius: 12px;
            color: #ffffff;
            font-size: 16px;
            font-weight: 600;
            padding: 12px 16px;
            min-height: 46px;
            cursor: pointer;
            width: 100%;
        }
        .ld-btn-decline:hover { background-color: #a32c11; }
        .ld-notes-box {
            background: #e9e9e9;
            border-radius: 8px;
            padding: 16px;
            color: rgb(66, 66, 66);
        }
        .ld-notes-label {
            display: block;
            font-size: 16px;
            font-weight: 600;
            color: rgb(66, 66, 66);
            margin-bottom: 6px;
        }
        .ld-notes-textarea {
            width: 100%;
            min-height: 58px;
            background: #ffffff;
            border: 1.2px solid #d1d5db;
            border-radius: 8px;
            color: rgb(85, 85, 85);
            font-family: inherit;
            font-size: 13px;
            padding: 8px 12px;
            resize: vertical;
            outline: none;
        }
        .ld-save-notes-btn {
            background-color: rgb(25, 42, 86);
            border: 1.2px solid rgb(25, 42, 86);
            border-radius: 8px;
            color: #ffffff;
            font-size: 14px;
            font-weight: 400;
            line-height: 20px;
            padding: 8px 12px;
            margin-top: 8px;
            cursor: pointer;
        }
        .ld-save-notes-btn:hover { background-color: #132043; }
        @media print {
            .left-sidebar, header, nav, footer, .ld-top-row, .ld-mark-select, .ld-save-notes-btn, .ld-copy-link { display: none !important; }
            .right-column { width: 100% !important; max-width: 100% !important; }
        }

        /* Lead Details Modal */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.55);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 99999;
            padding: 15px;
        }
        .modal-overlay.show {
            display: flex;
        }
        .modal-dialog-box {
            background: #ffffff;
            border-radius: 8px;
            max-width: 620px;
            width: 100%;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            animation: modalFadeIn 0.2s ease;
        }
        @keyframes modalFadeIn {
            from { opacity: 0; transform: translateY(-15px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .modal-header-bar {
            background: #1e355b;
            color: #ffffff;
            padding: 16px 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .modal-header-bar h3 {
            font-size: 16px;
            font-weight: 700;
            margin: 0;
        }
        .modal-close-btn {
            background: none;
            border: none;
            color: #ffffff;
            font-size: 20px;
            cursor: pointer;
            line-height: 1;
        }
        .modal-body-content {
            padding: 22px;
            max-height: 75vh;
            overflow-y: auto;
        }
        .lead-detail-row {
            display: flex;
            margin-bottom: 12px;
            font-size: 13.5px;
        }
        .lead-detail-label {
            width: 130px;
            font-weight: 600;
            color: #555555;
            flex-shrink: 0;
        }
        .lead-detail-value {
            color: #222222;
            flex: 1;
            word-break: break-word;
        }
        .modal-form-group {
            margin-top: 18px;
            padding-top: 16px;
            border-top: 1px solid #e9ecef;
        }
        .modal-footer-bar {
            padding: 14px 22px;
            background: #f8fafc;
            border-top: 1px solid #e9ecef;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        .btn-modal-save {
            background: #1e355b;
            color: #ffffff;
            border: none;
            padding: 8px 18px;
            font-size: 13.5px;
            font-weight: 600;
            border-radius: 4px;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .btn-modal-save:hover {
            background: #121e3f;
        }
        .btn-modal-close {
            background: #e2e8f0;
            color: #334155;
            border: none;
            padding: 8px 16px;
            font-size: 13.5px;
            font-weight: 600;
            border-radius: 4px;
            cursor: pointer;
        }
        .btn-modal-close:hover {
            background: #cbd5e1;
        }

        /* Floating Chat Widget Mock */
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

    <!-- Main Dashboard Container -->
    <main class="dashboard-wrapper">

        <!-- LEFT SIDEBAR -->
        <?php 
        $activeMenu = 'leads';
        include __DIR__ . '/member_sidebar.php'; 
        unset($activeMenu);
        ?>

        <!-- RIGHT MAIN CONTENT: MANAGE LEADS OR LEAD DETAILS -->
        <section class="right-column">
            <?php if ($isLeadDetailView): ?>
                <?php if ($detailDenied || !$detailLead): ?>
                    <div class="ld-shell">
                        <div class="ld-top-row">
                            <ul class="ld-nav-tabs">
                                <li><a href="leads.php" class="ld-back-tab"><i class="fa fa-reply"></i> Go Back</a></li>
                            </ul>
                        </div>
                        <div class="ld-tab-content">
                            <div style="padding: 32px 20px; text-align: center; color: #b42318; font-weight: 600;">
                                <i class="fa fa-exclamation-triangle" style="margin-right: 6px;"></i>
                                Lead not found or you do not have permission to view this lead.
                            </div>
                        </div>
                    </div>
                <?php else:
                    $dStatus = (int)$detailLead['lead_status'];
                    $dMyStatus = (string)($detailLead['my_status'] ?? '');
                    $dPrice = (float)$detailLead['match_price'];
                    if ($dPrice <= 0 && (float)$detailLead['lead_price'] > 0) {
                        $dPrice = (float)$detailLead['lead_price'];
                    }
                    $rawMatched = (string)($detailLead['lead_matched'] ?: $detailLead['date_added']);
                    $dMatchedFmt = '—';
                    if (preg_match('/^\d{14}$/', $rawMatched)) {
                        $dtObj = DateTime::createFromFormat('YmdHis', $rawMatched);
                        if ($dtObj instanceof DateTime) {
                            $dMatchedFmt = $dtObj->format('d/m/Y g:i a');
                        }
                    } elseif ($rawMatched !== '') {
                        $ts = strtotime($rawMatched);
                        $dMatchedFmt = $ts ? date('d/m/Y g:i a', $ts) : $rawMatched;
                    }
                    $originRaw = trim((string)($detailLead['url_from'] ?? ''));
                    $originHref = $originRaw;
                    if ($originRaw !== '' && str_starts_with($originRaw, '/')) {
                        $originHref = rtrim((string)BD_PUBLIC_URL, '/') . $originRaw;
                    }
                ?>
                    <div class="ld-shell">
                        <div class="ld-top-row">
                            <ul class="ld-nav-tabs">
                                <li><a href="leads.php" class="ld-back-tab"><i class="fa fa-reply"></i> Go Back</a></li>
                            </ul>
                            <button type="button" class="ld-print-btn" onclick="window.print()">
                                <i class="fa fa-print"></i> Print Lead
                            </button>
                        </div>

                        <div class="ld-tab-content">
                            <h1 class="ld-header-bar">
                                <span>Lead #<?= (int)$detailLead['lead_id'] ?></span>
                                <?php if ($dStatus === 2): ?>
                                    <select id="ldMarkStatus" class="ld-mark-select" onchange="updateDetailMyStatus(this.value)">
                                        <option value="" disabled <?= $dMyStatus === '' ? 'selected' : '' ?>>Mark lead as...</option>
                                        <?php foreach ($myStatusLabels as $msKey => $msLbl): ?>
                                            <option value="<?= htmlspecialchars((string)$msKey) ?>" <?= $dMyStatus === (string)$msKey ? 'selected' : '' ?>><?= htmlspecialchars($msLbl) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php endif; ?>
                            </h1>

                            <div class="ld-well">
                                <table class="ld-table">
                                    <tbody>
                                        <tr>
                                            <td>Lead Status</td>
                                            <td id="ldStatusBadgeCell">
                                                <?php if ($dStatus === 2): ?>
                                                    <span class="ld-badge-accepted"><i class="fa fa-check"></i> Accepted</span>
                                                <?php elseif ($dStatus === 3): ?>
                                                    <span class="ld-badge-declined">Declined</span>
                                                <?php elseif ($dStatus === 4): ?>
                                                    <span class="ld-badge-soldout">Sold Out</span>
                                                <?php else: ?>
                                                    <span class="ld-badge-pending">Available - Waiting to hear from you</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Date Matched</td>
                                            <td><?= htmlspecialchars($dMatchedFmt) ?></td>
                                        </tr>
                                        <tr>
                                            <td>Lead Price</td>
                                            <td><strong><?= htmlspecialchars($currencySymbol . number_format($dPrice, 2)) ?></strong></td>
                                        </tr>
                                    </tbody>
                                </table>

                                <table class="ld-table">
                                    <tbody>
                                        <tr>
                                            <td>Name</td>
                                            <td>
                                                <span id="ldValName"><?= htmlspecialchars((string)$detailLead['lead_name']) ?></span>
                                                <a href="javascript:void(0)" class="ld-copy-link" onclick="copyLeadField('ldValName', this)"><i class="fa fa-files-o"></i> Copy</a>
                                            </td>
                                        </tr>
                                        <?php if ($dStatus === 2): ?>
                                        <tr>
                                            <td>Email</td>
                                            <td>
                                                <span id="ldValEmail"><?= htmlspecialchars((string)$detailLead['lead_email']) ?></span>
                                                <?php if (!empty($detailLead['lead_email'])): ?>
                                                    <a href="javascript:void(0)" class="ld-copy-link" onclick="copyLeadField('ldValEmail', this)"><i class="fa fa-files-o"></i> Copy</a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Phone Number</td>
                                            <td>
                                                <span id="ldValPhone"><?= htmlspecialchars((string)($detailLead['lead_phone'] ?: '—')) ?></span>
                                                <?php if (!empty($detailLead['lead_phone'])): ?>
                                                    <a href="javascript:void(0)" class="ld-copy-link" onclick="copyLeadField('ldValPhone', this)"><i class="fa fa-files-o"></i> Copy</a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endif; ?>
                                        <?php if (!empty($detailLead['lead_location'])): ?>
                                        <tr>
                                            <td>Location</td>
                                            <td><?= htmlspecialchars((string)$detailLead['lead_location']) ?></td>
                                        </tr>
                                        <?php endif; ?>
                                        <?php if (!empty($detailLead['top_category_name'])): ?>
                                        <tr>
                                            <td>Top Category</td>
                                            <td><?= htmlspecialchars((string)$detailLead['top_category_name']) ?></td>
                                        </tr>
                                        <?php endif; ?>
                                        <?php if (!empty($detailLead['service_name'])): ?>
                                        <tr>
                                            <td>Service</td>
                                            <td><?= htmlspecialchars((string)$detailLead['service_name']) ?></td>
                                        </tr>
                                        <?php endif; ?>
                                        <?php if ($detailBudgetLabel !== ''): ?>
                                        <tr>
                                            <td>Budget Range</td>
                                            <td><?= htmlspecialchars($detailBudgetLabel) ?></td>
                                        </tr>
                                        <?php endif; ?>
                                        <?php if (!empty($detailLead['lead_message'])): ?>
                                        <tr>
                                            <td>Short Message</td>
                                            <td><?= nl2br(htmlspecialchars((string)$detailLead['lead_message'])) ?></td>
                                        </tr>
                                        <?php endif; ?>
                                        <?php if ($originRaw !== ''): ?>
                                        <tr>
                                            <th colspan="2" style="padding: 8px 12px; font-weight: normal;">
                                                <span class="ld-origin-box">
                                                    <span class="ld-origin-label">Origin Page</span>
                                                    <a href="<?= htmlspecialchars($originHref) ?>" target="_blank" class="ld-origin-url">
                                                        <?= htmlspecialchars($originHref) ?> <i class="fa fa-external-link"></i>
                                                    </a>
                                                </span>
                                            </th>
                                        </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>

                                <?php if ($dStatus === 1): ?>
                                    <div class="ld-pending-actions">
                                        <button type="button" class="ld-btn-purchase" onclick="updateDetailMatchStatus(2)">Accept Lead</button>
                                        <button type="button" class="ld-btn-decline" onclick="updateDetailMatchStatus(3)">Decline Lead</button>
                                    </div>
                                <?php endif; ?>

                                <div class="ld-notes-box">
                                    <label for="ldPersonalNote" class="ld-notes-label">My Personal Notes for This Lead:</label>
                                    <textarea id="ldPersonalNote" class="ld-notes-textarea"><?= htmlspecialchars($detailNote) ?></textarea>
                                    <div style="display:flex; align-items:center; gap:12px;">
                                        <button type="button" id="ldSaveNotesBtn" class="ld-save-notes-btn" onclick="saveLeadPersonalNotes()">Save My Notes</button>
                                        <span id="ldNotesStatus" style="font-size:13px; font-weight:600;"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <script>
                    function copyLeadField(elId, linkEl) {
                        var el = document.getElementById(elId);
                        if (!el || !navigator.clipboard) return;
                        navigator.clipboard.writeText(el.textContent.trim()).then(function() {
                            var orig = linkEl.innerHTML;
                            linkEl.innerHTML = '<i class="fa fa-check"></i> Copied';
                            setTimeout(function() { linkEl.innerHTML = orig; }, 1500);
                        });
                    }
                    function updateDetailMyStatus(val) {
                        var fd = new FormData();
                        fd.append('action', 'update_lead_status');
                        fd.append('lead_id', '<?= (int)$detailLead['lead_id'] ?>');
                        fd.append('match_id', '<?= (int)$detailLead['match_id'] ?>');
                        fd.append('lead_status', '<?= (int)$dStatus ?>');
                        fd.append('my_status', val);
                        fetch('leads.php', { method: 'POST', body: fd })
                            .then(function(r) { return r.json(); })
                            .then(function(res) {
                                if (!res || res.status !== 'success') {
                                    alert((res && res.message) || 'Failed to update status.');
                                }
                            });
                    }
                    function updateDetailMatchStatus(newStatus) {
                        var fd = new FormData();
                        fd.append('action', 'update_lead_status');
                        fd.append('lead_id', '<?= (int)$detailLead['lead_id'] ?>');
                        fd.append('match_id', '<?= (int)$detailLead['match_id'] ?>');
                        fd.append('lead_status', String(newStatus));
                        fd.append('my_status', '<?= htmlspecialchars($dMyStatus) ?>');
                        fetch('leads.php', { method: 'POST', body: fd })
                            .then(function(r) { return r.json(); })
                            .then(function(res) {
                                if (res && res.status === 'success') {
                                    window.location.reload();
                                } else {
                                    alert((res && res.message) || 'Failed to update lead status.');
                                }
                            });
                    }
                    function saveLeadPersonalNotes() {
                        var btn = document.getElementById('ldSaveNotesBtn');
                        var st = document.getElementById('ldNotesStatus');
                        var note = document.getElementById('ldPersonalNote').value;
                        btn.disabled = true;
                        var fd = new FormData();
                        fd.append('action', 'save_lead_notes');
                        fd.append('lead_id', '<?= (int)$detailLead['lead_id'] ?>');
                        fd.append('match_id', '<?= (int)$detailLead['match_id'] ?>');
                        fd.append('user_lead_note', note);
                        fetch('leads.php', { method: 'POST', body: fd })
                            .then(function(r) { return r.json(); })
                            .then(function(res) {
                                btn.disabled = false;
                                if (res && res.status === 'success') {
                                    st.style.color = '#12692f';
                                    st.textContent = 'Saved!';
                                    setTimeout(function() { st.textContent = ''; }, 2500);
                                } else {
                                    st.style.color = '#b42318';
                                    st.textContent = (res && res.message) || 'Error saving notes.';
                                }
                            })
                            .catch(function() {
                                btn.disabled = false;
                                st.style.color = '#b42318';
                                st.textContent = 'Network error.';
                            });
                    }
                    </script>
                <?php endif; ?>
            <?php else: ?>
            <div class="leads-card">
                <!-- Card Header -->
                <div class="leads-card-header">
                    <i class="fa fa-check-square-o"></i>
                    <span>Manage Leads</span>
                </div>

                <!-- Card Body -->
                <div class="leads-card-body">
                    
                    <!-- Filters Bar -->
                    <form method="GET" action="<?= htmlspecialchars($siteBasePath) ?>/account/leads.php" id="leads_filter_form" class="leads-filter-bar">
                        
                        <!-- Left: Results per page -->
                        <div class="leads-filter-left">
                            <select name="per_page" id="select_per_page" class="filter-select" onchange="submitLeadsFilter()">
                                <option value="25" <?= $perPage === 25 ? 'selected' : '' ?>>25 results</option>
                                <option value="50" <?= $perPage === 50 ? 'selected' : '' ?>>50 results</option>
                                <option value="100" <?= $perPage === 100 ? 'selected' : '' ?>>100 results</option>
                            </select>
                        </div>

                        <!-- Right: My Status, Status, Keyword Filter -->
                        <div class="leads-filter-right">
                            
                            <!-- My Status Dropdown (Exact options required) -->
                            <select name="my_status" id="select_my_status" class="filter-select" onchange="submitLeadsFilter()">
                                <option value="">My Status</option>
                                <option value="1" <?= $filterMyStatus === '1' ? 'selected' : '' ?>>Deal Won</option>
                                <option value="2" <?= $filterMyStatus === '2' ? 'selected' : '' ?>>Deal Lost</option>
                                <option value="3" <?= $filterMyStatus === '3' ? 'selected' : '' ?>>In Progress</option>
                                <option value="5" <?= $filterMyStatus === '5' ? 'selected' : '' ?>>Needs Contact</option>
                            </select>

                            <!-- Status Dropdown (Exact options required) -->
                            <select name="status" id="select_status" class="filter-select" onchange="submitLeadsFilter()">
                                <option value="">Status</option>
                                <option value="1" <?= $filterStatus === '1' ? 'selected' : '' ?>>Pending</option>
                                <option value="2" <?= $filterStatus === '2' ? 'selected' : '' ?>>Accepted</option>
                                <option value="3" <?= $filterStatus === '3' ? 'selected' : '' ?>>Declined</option>
                                <option value="4" <?= $filterStatus === '4' ? 'selected' : '' ?>>Sold Out</option>
                            </select>

                            <!-- Filter by Keyword -->
                            <input type="text" name="keyword" id="input_keyword" class="filter-keyword-input" 
                                   placeholder="Filter by Keyword" 
                                   value="<?= htmlspecialchars($filterKeyword) ?>" 
                                   oninput="handleKeywordInput()">
                        </div>

                    </form>

                    <!-- Leads Table -->
                    <div class="table-leads-container">
                        <table class="table-leads" id="leads_table">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">ID</th>
                                    <th>Name</th>
                                    <th>Location</th>
                                    <th>Date Matched</th>
                                    <th>My Status</th>
                                    <th>Lead Status</th>
                                    <th style="text-align: right; width: 110px;"></th>
                                </tr>
                            </thead>
                            <tbody id="leads_tbody">
                                <?php if (!empty($pagedLeads)): ?>
                                    <?php foreach ($pagedLeads as $lead): ?>
                                    <?php
                                        $lStatus = (int)($lead['status'] ?? 1);
                                        $statusClass = match ($lStatus) {
                                            2 => 'lead-status-accepted',
                                            3 => 'lead-status-declined',
                                            4 => 'lead-status-soldout',
                                            default => 'lead-status-pending',
                                        };
                                        $statusText = $leadStatusLabels[$lStatus] ?? 'Pending';
                                        $mStatusVal = (string)($lead['my_status'] ?? '');
                                        $mStatusText = $myStatusLabels[$mStatusVal] ?? '';
                                    ?>
                                    <tr class="lead-row" 
                                        data-lead-id="<?= $lead['lead_id'] ?>" 
                                        data-match-id="<?= $lead['match_id'] ?>"
                                        data-status="<?= $lStatus ?>"
                                        data-my-status="<?= htmlspecialchars($mStatusVal) ?>"
                                        data-name="<?= htmlspecialchars(strtolower($lead['name'])) ?>"
                                        data-location="<?= htmlspecialchars(strtolower($lead['location'])) ?>"
                                        data-email="<?= htmlspecialchars(strtolower($lead['email'])) ?>"
                                        data-phone="<?= htmlspecialchars(strtolower($lead['phone'])) ?>"
                                        data-message="<?= htmlspecialchars(strtolower($lead['message'])) ?>">
                                        
                                        <td><?= (int)$lead['lead_id'] ?></td>
                                        <td><strong><?= htmlspecialchars($lead['name']) ?></strong></td>
                                        <td><?= htmlspecialchars($lead['location']) ?></td>
                                        <td><?= htmlspecialchars($lead['date_matched']) ?></td>
                                        <td>
                                            <?php if ($mStatusText !== ''): ?>
                                                <span class="my-status-tag" id="my_status_tag_<?= $lead['lead_id'] ?>"><?= htmlspecialchars($mStatusText) ?></span>
                                            <?php else: ?>
                                                <span id="my_status_tag_<?= $lead['lead_id'] ?>">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="<?= $statusClass ?>" id="lead_status_tag_<?= $lead['lead_id'] ?>"><?= htmlspecialchars($statusText) ?></span>
                                        </td>
                                        <td style="text-align: right;">
                                            <a href="leads.php?lead_id=<?= (int)$lead['lead_id'] ?>" class="btn-view-more">
                                                View More
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr id="no_leads_row">
                                        <td colspan="7" style="text-align: center; padding: 36px 20px; color: #6c757d;">
                                            <i class="fa fa-info-circle" style="margin-right: 6px; font-size: 16px;"></i> No leads found.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Table Footer: Count & Pagination -->
                    <div class="leads-table-footer">
                        <div class="leads-count-text" id="leads_count_display">
                            Showing <?= min(count($pagedLeads), 1) ?> of <?= $totalLeads ?>
                        </div>

                        <div class="pagination-container">
                            <!-- Previous -->
                            <?php if ($page > 1): ?>
                                <a href="?page=<?= $page - 1 ?>&per_page=<?= $perPage ?>&status=<?= urlencode($filterStatus) ?>&my_status=<?= urlencode($filterMyStatus) ?>&keyword=<?= urlencode($filterKeyword) ?>" class="btn-page">Previous</a>
                            <?php else: ?>
                                <span class="btn-page disabled">Previous</span>
                            <?php endif; ?>

                            <!-- Pages -->
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <?php if ($i === $page): ?>
                                    <span class="btn-page active"><?= $i ?></span>
                                <?php else: ?>
                                    <a href="?page=<?= $i ?>&per_page=<?= $perPage ?>&status=<?= urlencode($filterStatus) ?>&my_status=<?= urlencode($filterMyStatus) ?>&keyword=<?= urlencode($filterKeyword) ?>" class="btn-page"><?= $i ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <!-- Next -->
                            <?php if ($page < $totalPages): ?>
                                <a href="?page=<?= $page + 1 ?>&per_page=<?= $perPage ?>&status=<?= urlencode($filterStatus) ?>&my_status=<?= urlencode($filterMyStatus) ?>&keyword=<?= urlencode($filterKeyword) ?>" class="btn-page">Next</a>
                            <?php else: ?>
                                <span class="btn-page disabled">Next</span>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>
            </div>
            <?php endif; ?>

        </section>

    </main>

    <!-- Lead Details Modal ("View More") -->
    <div class="modal-overlay" id="leadModalOverlay" onclick="handleOverlayClick(event)">
        <div class="modal-dialog-box" onclick="event.stopPropagation()">
            <div class="modal-header-bar">
                <h3 id="modalLeadTitle">Lead Details</h3>
                <button type="button" class="modal-close-btn" onclick="closeLeadModal()">&times;</button>
            </div>
            <div class="modal-body-content">
                <div class="lead-detail-row">
                    <div class="lead-detail-label">Lead ID:</div>
                    <div class="lead-detail-value" id="modalLeadId">—</div>
                </div>
                <div class="lead-detail-row">
                    <div class="lead-detail-label">Name:</div>
                    <div class="lead-detail-value" id="modalLeadName">—</div>
                </div>
                <div class="lead-detail-row">
                    <div class="lead-detail-label">Email:</div>
                    <div class="lead-detail-value" id="modalLeadEmail">—</div>
                </div>
                <div class="lead-detail-row">
                    <div class="lead-detail-label">Phone:</div>
                    <div class="lead-detail-value" id="modalLeadPhone">—</div>
                </div>
                <div class="lead-detail-row">
                    <div class="lead-detail-label">Location:</div>
                    <div class="lead-detail-value" id="modalLeadLocation">—</div>
                </div>
                <div class="lead-detail-row">
                    <div class="lead-detail-label">Date Matched:</div>
                    <div class="lead-detail-value" id="modalLeadDate">—</div>
                </div>
                <div class="lead-detail-row">
                    <div class="lead-detail-label">Message:</div>
                    <div class="lead-detail-value" id="modalLeadMessage" style="white-space: pre-line; background: #f8fafc; padding: 10px; border-radius: 4px; border: 1px solid #e2e8f0;">—</div>
                </div>

                <div class="modal-form-group">
                    <div style="font-weight: 700; color: #1e355b; margin-bottom: 12px; font-size: 14px;">Update Lead Status</div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                        <div>
                            <label style="display: block; font-size: 12.5px; font-weight: 600; color: #555555; margin-bottom: 5px;">Lead Status</label>
                            <select id="modalSelectStatus" class="filter-select" style="width: 100%;">
                                <option value="1">Pending</option>
                                <option value="2">Accepted</option>
                                <option value="3">Declined</option>
                                <option value="4">Sold Out</option>
                            </select>
                        </div>
                        <div>
                            <label style="display: block; font-size: 12.5px; font-weight: 600; color: #555555; margin-bottom: 5px;">My Status</label>
                            <select id="modalSelectMyStatus" class="filter-select" style="width: 100%;">
                                <option value="">None Selected</option>
                                <option value="1">Deal Won</option>
                                <option value="2">Deal Lost</option>
                                <option value="3">In Progress</option>
                                <option value="5">Needs Contact</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer-bar">
                <button type="button" class="btn-modal-close" onclick="closeLeadModal()">Close</button>
                <button type="button" class="btn-modal-save" id="btnSaveLeadModal" onclick="saveLeadModal()">Save Changes</button>
            </div>
        </div>
    </div>

    <!-- Floating Chat Mock (matches screenshot) -->
    <div class="chat-widget-btn">
        <div class="chat-widget-bubble">
            <i class="fa fa-comment"></i>
            <span class="chat-widget-badge">1</span>
        </div>
        <span>Chat with us 👋</span>
    </div>

    <!-- Interactive Scripts -->
    <script>
        let currentModalLead = null;

        function submitLeadsFilter() {
            document.getElementById('leads_filter_form').submit();
        }

        // Debounced live keyword filter
        let kwTimer = null;
        function handleKeywordInput() {
            clearTimeout(kwTimer);
            kwTimer = setTimeout(function() {
                applyClientFilter();
            }, 250);
        }

        // Instant client-side filter
        function applyClientFilter() {
            const kw = (document.getElementById('input_keyword').value || '').trim().toLowerCase();
            const statusVal = document.getElementById('select_status').value;
            const myStatusVal = document.getElementById('select_my_status').value;

            const rows = document.querySelectorAll('#leads_tbody tr.lead-row');
            let visibleCount = 0;

            rows.forEach(function(row) {
                const rowStatus = row.getAttribute('data-status') || '';
                const rowMyStatus = row.getAttribute('data-my-status') || '';
                const name = row.getAttribute('data-name') || '';
                const loc = row.getAttribute('data-location') || '';
                const email = row.getAttribute('data-email') || '';
                const phone = row.getAttribute('data-phone') || '';
                const msg = row.getAttribute('data-message') || '';

                let matchStatus = !statusVal || (statusVal === rowStatus);
                let matchMyStatus = !myStatusVal || (myStatusVal === rowMyStatus);
                let matchKw = !kw || (name.includes(kw) || loc.includes(kw) || email.includes(kw) || phone.includes(kw) || msg.includes(kw));

                if (matchStatus && matchMyStatus && matchKw) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            // Update counter display
            const countDisplay = document.getElementById('leads_count_display');
            if (countDisplay) {
                countDisplay.textContent = 'Showing ' + visibleCount + ' of ' + visibleCount;
            }

            // Empty state row
            let noRow = document.getElementById('client_no_leads_row');
            if (visibleCount === 0) {
                if (!noRow) {
                    noRow = document.createElement('tr');
                    noRow.id = 'client_no_leads_row';
                    noRow.innerHTML = '<td colspan="7" style="text-align: center; padding: 36px 20px; color: #6c757d;"><i class="fa fa-info-circle" style="margin-right: 6px;"></i> No leads match your filter.</td>';
                    document.getElementById('leads_tbody').appendChild(noRow);
                }
                noRow.style.display = '';
            } else if (noRow) {
                noRow.style.display = 'none';
            }
        }

        // Modal functions
        function openLeadModal(lead) {
            currentModalLead = lead;
            document.getElementById('modalLeadTitle').textContent = 'Lead Details - #' + (lead.lead_id || '');
            document.getElementById('modalLeadId').textContent = '#' + (lead.lead_id || '');
            document.getElementById('modalLeadName').textContent = lead.name || '—';
            document.getElementById('modalLeadEmail').textContent = lead.email || '—';
            document.getElementById('modalLeadPhone').textContent = lead.phone || '—';
            document.getElementById('modalLeadLocation').textContent = lead.location || '—';
            document.getElementById('modalLeadDate').textContent = lead.date_matched || '—';
            document.getElementById('modalLeadMessage').textContent = lead.message || 'No additional message provided.';

            document.getElementById('modalSelectStatus').value = lead.status || 1;
            document.getElementById('modalSelectMyStatus').value = lead.my_status || '';

            document.getElementById('leadModalOverlay').classList.add('show');
        }

        function closeLeadModal() {
            document.getElementById('leadModalOverlay').classList.remove('show');
            currentModalLead = null;
        }

        function handleOverlayClick(e) {
            if (e.target === document.getElementById('leadModalOverlay')) {
                closeLeadModal();
            }
        }

        function saveLeadModal() {
            if (!currentModalLead) return;

            const newStatus = document.getElementById('modalSelectStatus').value;
            const newMyStatus = document.getElementById('modalSelectMyStatus').value;
            const btn = document.getElementById('btnSaveLeadModal');
            btn.disabled = true;
            btn.textContent = 'Saving...';

            const payload = new URLSearchParams();
            payload.append('action', 'update_lead_status');
            payload.append('lead_id', currentModalLead.lead_id);
            payload.append('match_id', currentModalLead.match_id || 0);
            payload.append('lead_status', newStatus);
            payload.append('my_status', newMyStatus);

            fetch('<?= htmlspecialchars($siteBasePath) ?>/account/leads.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: payload.toString()
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.textContent = 'Save Changes';
                if (data.status === 'success') {
                    // Update table in real time
                    const row = document.querySelector('tr[data-lead-id="' + currentModalLead.lead_id + '"]');
                    if (row) {
                        row.setAttribute('data-status', newStatus);
                        row.setAttribute('data-my-status', newMyStatus);

                        const statusTextMap = { '1': 'Pending', '2': 'Accepted', '3': 'Declined', '4': 'Sold Out' };
                        const statusClassMap = {
                            '1': 'lead-status-pending',
                            '2': 'lead-status-accepted',
                            '3': 'lead-status-declined',
                            '4': 'lead-status-soldout'
                        };
                        const myStatusTextMap = { '1': 'Deal Won', '2': 'Deal Lost', '3': 'In Progress', '5': 'Needs Contact' };

                        const statusTag = document.getElementById('lead_status_tag_' + currentModalLead.lead_id);
                        if (statusTag) {
                            statusTag.textContent = statusTextMap[newStatus] || 'Pending';
                            statusTag.className = statusClassMap[newStatus] || 'lead-status-pending';
                        }

                        const myStatusTag = document.getElementById('my_status_tag_' + currentModalLead.lead_id);
                        if (myStatusTag) {
                            if (newMyStatus && myStatusTextMap[newMyStatus]) {
                                myStatusTag.className = 'my-status-tag';
                                myStatusTag.textContent = myStatusTextMap[newMyStatus];
                            } else {
                                myStatusTag.className = '';
                                myStatusTag.textContent = '—';
                            }
                        }
                    }
                    closeLeadModal();
                } else {
                    alert('Error updating lead: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.textContent = 'Save Changes';
                alert('Network error while saving lead status');
            });
        }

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
    </script>
</body>
</html>
