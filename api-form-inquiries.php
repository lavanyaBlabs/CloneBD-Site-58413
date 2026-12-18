<?php
// api-form-inquiries.php - Forms Inbox API & Two-Way Synchronization (Main BD <-> Localhost)
declare(strict_types=1);

require_once __DIR__ . '/config.php';

if (!function_exists('setRecordSyncStatus')) {
    require_once __DIR__ . '/api-contact-form.php';
}

/**
 * Sanitize untrusted inquiry HTML to prevent stored XSS while preserving safe table/text formatting.
 */
function sanitizeInquiryHtml(string $html): string
{
    if ($html === '') {
        return '';
    }

    // If full HTML document (from BD email template), extract body innerHTML
    if (preg_match('/<body[^>]*>(.*?)<\/body>/is', $html, $bodyMatch)) {
        $html = $bodyMatch[1];
    }

    // Strip dangerous tags and their contents
    $html = preg_replace('#<(script|style|iframe|object|embed|form|input|textarea|button|link|meta)\b[^>]*>.*?</\1>#is', '', $html);
    $html = preg_replace('#<(script|style|iframe|object|embed|form|input|textarea|button|link|meta)\b[^>]*/?>#is', '', $html);

    // Strip inline event handlers (onload, onclick, onerror, etc.) and javascript: URIs
    $html = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/is', '', $html);
    $html = preg_replace('/(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2/is', '$1=$2#$2', $html);

    return trim($html);
}

/**
 * Normalize BD date string (e.g. "01/12/2026  04:45 PM" or "20261201164515") to YmdHis.
 */
function normalizeBdInquiryDate(?string $rawDate): string
{
    $raw = trim((string)$rawDate);
    if ($raw === '') {
        return date('YmdHis');
    }
    if (preg_match('/^\d{14}$/', $raw)) {
        return $raw;
    }

    // Collapse multiple spaces (BD often sends "01/12/2026  04:45 PM")
    $clean = preg_replace('/\s+/', ' ', $raw);

    foreach (['d/m/Y h:i A', 'd/m/Y g:i A', 'm/d/Y h:i A', 'Y-m-d H:i:s', 'Y-m-d H:i'] as $fmt) {
        $dt = DateTime::createFromFormat($fmt, $clean);
        if ($dt instanceof DateTime) {
            return $dt->format('YmdHis');
        }
    }

    $ts = strtotime($clean);
    if ($ts !== false) {
        return date('YmdHis', $ts);
    }

    return date('YmdHis');
}

/**
 * Format YmdHis (or raw date) for Forms Inbox display matching Main BD ("01/12/2026 4:45 PM").
 */
function formatInquiryDisplayDate(?string $rawDate): string
{
    $norm = normalizeBdInquiryDate($rawDate);
    $dt = DateTime::createFromFormat('YmdHis', $norm);
    if ($dt instanceof DateTime) {
        return $dt->format('d/m/Y g:i A');
    }
    return (string)$rawDate;
}

/**
 * Synchronize inquiries from Main BD (GET form_inquiries/get) into local form_inquiries table.
 * Preserves local records, prevents duplicates via users_meta (bd_sync_id), and handles API errors safely.
 */
function syncFormInquiriesFromBdApi(?PDO $pdo = null, int $maxPages = 10): array
{
    if (!$pdo) {
        $pdo = getDbConnection();
    }
    if (!$pdo) {
        return ['status' => 'error', 'message' => 'Database connection unavailable.'];
    }
    if (!function_exists('callBdApi') || empty(BD_API_KEY)) {
        return ['status' => 'error', 'message' => 'BD API credentials not configured.'];
    }

    $inserted = 0;
    $updated = 0;
    $totalRemote = 0;
    $pagesFetched = 0;
    $nextPage = null;

    // Preload existing remote->local mapping from users_meta
    $remoteToLocal = [];
    try {
        $mapStmt = $pdo->query("SELECT database_id, `value` FROM users_meta WHERE `database` = 'form_inquiries' AND `key` = 'bd_sync_id' AND `value` != ''");
        while ($m = $mapStmt->fetch(PDO::FETCH_ASSOC)) {
            $remoteToLocal[(string)$m['value']] = (int)$m['database_id'];
        }
    } catch (\Throwable $e) {}

    do {
        $params = [];
        if ($nextPage !== null && $nextPage !== '') {
            $params['page'] = $nextPage;
        }

        $resp = callBdApi('form_inquiries/get', 'GET', $params, 10);
        if (!$resp || ($resp['status'] ?? '') !== 'success' || !is_array($resp['message'] ?? null)) {
            $errMsg = is_string($resp['message'] ?? null) ? $resp['message'] : 'Failed to retrieve inquiries from BD API.';
            if ($pagesFetched === 0) {
                return ['status' => 'error', 'message' => $errMsg, 'http_code' => $resp['_http_code'] ?? 0];
            }
            break;
        }

        $pagesFetched++;
        if (isset($resp['total'])) {
            $totalRemote = (int)$resp['total'];
        }

        foreach ($resp['message'] as $item) {
            if (!is_array($item) || empty($item['inquiry_id'])) {
                continue;
            }

            $remoteId = (string)$item['inquiry_id'];
            $email = trim((string)($item['inquiry_email'] ?? ''));
            $ip = trim((string)($item['inquiry_ip'] ?? ''));
            $name = trim((string)($item['yourname'] ?? ($item['full_name'] ?? ($item['fullname'] ?? ''))));
            $phone = trim((string)($item['phone'] ?? ''));
            $comments = (string)($item['comments'] ?? ($item['message'] ?? ''));
            $userId = (int)($item['inquiry_user_id'] ?? 0);
            $formName = trim((string)($item['inquiry_form'] ?? 'contact_form'));
            $content = (string)($item['inquiry_content'] ?? '');
            $status = (string)($item['inquiry_status'] ?? '0');
            $archived = (int)($item['inquiry_archived'] ?? 0);
            $remoteNotes = (string)($item['inquiry_notes'] ?? '');
            $urlOrigin = trim((string)($item['url_origin'] ?? ''));
            $dateSubmitted = normalizeBdInquiryDate((string)($item['date_submitted'] ?? ''));
            $userConsent = (string)($item['user_consent'] ?? '');

            // 1. Check existing bd_sync_id mapping
            $localId = $remoteToLocal[$remoteId] ?? 0;

            // Verify mapped row actually exists in form_inquiries
            if ($localId > 0) {
                $chk = $pdo->prepare("SELECT inquiry_id, inquiry_notes FROM form_inquiries WHERE inquiry_id = ? LIMIT 1");
                $chk->execute([$localId]);
                $existingRow = $chk->fetch(PDO::FETCH_ASSOC);
                if (!$existingRow) {
                    $localId = 0;
                }
            } else {
                $existingRow = null;
            }

            // 2. Fallback: match unmapped local row with identical (email, form, date_submitted) and no conflicting bd_sync_id
            if ($localId === 0 && $email !== '') {
                $unmappedStmt = $pdo->prepare("
                    SELECT fi.inquiry_id, fi.inquiry_notes
                    FROM form_inquiries fi
                    LEFT JOIN users_meta um ON um.`database` = 'form_inquiries' AND um.database_id = fi.inquiry_id AND um.`key` = 'bd_sync_id'
                    WHERE fi.inquiry_email = ? AND fi.inquiry_form = ? AND fi.date_submitted = ? AND (um.value IS NULL OR um.value = '')
                    LIMIT 1
                ");
                $unmappedStmt->execute([$email, $formName, $dateSubmitted]);
                $unmapped = $unmappedStmt->fetch(PDO::FETCH_ASSOC);
                if ($unmapped) {
                    $localId = (int)$unmapped['inquiry_id'];
                    $existingRow = $unmapped;
                }
            }

            if ($localId > 0 && $existingRow) {
                // Preserve local notes if remote notes are empty
                $finalNotes = $remoteNotes !== '' ? $remoteNotes : (string)($existingRow['inquiry_notes'] ?? '');
                $upd = $pdo->prepare("
                    UPDATE form_inquiries
                    SET inquiry_email = ?, inquiry_ip = ?, yourname = ?, phone = ?, comments = ?,
                        inquiry_user_id = ?, inquiry_form = ?, inquiry_content = ?,
                        inquiry_status = ?, inquiry_archived = ?, inquiry_notes = ?,
                        url_origin = ?, date_submitted = ?, user_consent = ?
                    WHERE inquiry_id = ?
                ");
                $upd->execute([
                    $email, $ip, $name, $phone, $comments,
                    $userId, $formName, $content,
                    $status, $archived, $finalNotes,
                    $urlOrigin, $dateSubmitted, $userConsent,
                    $localId
                ]);
                if (empty($remoteToLocal[$remoteId])) {
                    setRecordSyncStatus('form_inquiries', $localId, 'synced', $remoteId, null, $pdo);
                    $remoteToLocal[$remoteId] = $localId;
                }
                $updated++;
            } else {
                $ins = $pdo->prepare("
                    INSERT INTO form_inquiries
                    (inquiry_email, inquiry_ip, yourname, phone, comments, inquiry_user_id, inquiry_form, inquiry_content, inquiry_status, inquiry_archived, inquiry_notes, url_origin, date_submitted, user_consent)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $ins->execute([
                    $email, $ip, $name, $phone, $comments,
                    $userId, $formName, $content,
                    $status, $archived, $remoteNotes,
                    $urlOrigin, $dateSubmitted, $userConsent
                ]);
                $newId = (int)$pdo->lastInsertId();
                if ($newId > 0) {
                    setRecordSyncStatus('form_inquiries', $newId, 'synced', $remoteId, null, $pdo);
                    $remoteToLocal[$remoteId] = $newId;
                }
                $inserted++;
            }
        }

        $nextPage = !empty($resp['next_page']) ? (string)$resp['next_page'] : null;
    } while ($nextPage !== null && $pagesFetched < $maxPages);

    return [
        'status'        => 'success',
        'message'       => "Synchronized {$pagesFetched} page(s) from Main BD ({$inserted} added, {$updated} updated).",
        'inserted'      => $inserted,
        'updated'       => $updated,
        'total_remote'  => $totalRemote,
        'pages_fetched' => $pagesFetched
    ];
}

/**
 * Build WHERE clause and bindings for filtered inquiry queries.
 */
function buildInquiryFilterSql(array $filters): array
{
    $where = ['1=1'];
    $params = [];

    // Form filter (array of form_name strings)
    if (!empty($filters['forms']) && is_array($filters['forms'])) {
        $cleanForms = array_values(array_filter(array_map('trim', $filters['forms']), fn($v) => $v !== ''));
        if (!empty($cleanForms)) {
            $placeholders = implode(',', array_fill(0, count($cleanForms), '?'));
            $where[] = "fi.inquiry_form IN ({$placeholders})";
            foreach ($cleanForms as $fn) {
                $params[] = $fn;
            }
        }
    }

    // Sender filter: all | member | non_member
    $sender = $filters['sender'] ?? 'all';
    if ($sender === 'member') {
        $where[] = "fi.inquiry_user_id > 0";
    } elseif ($sender === 'non_member') {
        $where[] = "(fi.inquiry_user_id = 0 OR fi.inquiry_user_id IS NULL)";
    }

    // Status filter: any | new | archived
    $status = $filters['status'] ?? 'new';
    if ($status === 'new') {
        $where[] = "fi.inquiry_archived = 0";
    } elseif ($status === 'archived') {
        $where[] = "fi.inquiry_archived = 1";
    }

    // Date range filter (YYYY-MM-DD)
    $dateFrom = trim((string)($filters['date_from'] ?? ''));
    $dateTo = trim((string)($filters['date_to'] ?? ''));
    if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
        $where[] = "fi.date_submitted >= ?";
        $params[] = str_replace('-', '', $dateFrom) . '000000';
    }
    if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
        $where[] = "fi.date_submitted <= ?";
        $params[] = str_replace('-', '', $dateTo) . '235959';
    }

    // Keyword search
    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = "(fi.yourname LIKE ? OR fi.inquiry_email LIKE ? OR fi.phone LIKE ? OR fi.comments LIKE ? OR fi.inquiry_form LIKE ? OR fi.inquiry_ip LIKE ? OR fi.url_origin LIKE ? OR fi.inquiry_notes LIKE ? OR CAST(fi.inquiry_id AS CHAR) LIKE ?)";
        for ($i = 0; $i < 9; $i++) {
            $params[] = $like;
        }
    }

    return [implode(' AND ', $where), $params];
}

/**
 * Fetch paginated inquiries from local form_inquiries with member & sync metadata.
 */
function fetchLocalInquiries(PDO $pdo, array $filters = [], int $page = 1, int $limit = 10): array
{
    $page = max(1, $page);
    $limit = max(1, min(100, $limit));
    $offset = ($page - 1) * $limit;

    [$whereSql, $params] = buildInquiryFilterSql($filters);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM form_inquiries fi WHERE {$whereSql}");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $sql = "
        SELECT fi.*,
               ud.first_name AS member_first_name,
               ud.last_name AS member_last_name,
               ud.company AS member_company,
               um_id.value AS bd_sync_id,
               um_st.value AS sync_status
        FROM form_inquiries fi
        LEFT JOIN users_data ud ON ud.user_id = fi.inquiry_user_id AND fi.inquiry_user_id > 0
        LEFT JOIN users_meta um_id ON um_id.`database` = 'form_inquiries' AND um_id.database_id = fi.inquiry_id AND um_id.`key` = 'bd_sync_id'
        LEFT JOIN users_meta um_st ON um_st.`database` = 'form_inquiries' AND um_st.database_id = fi.inquiry_id AND um_st.`key` = 'sync_status'
        WHERE {$whereSql}
        ORDER BY fi.date_submitted DESC, fi.inquiry_id DESC
        LIMIT {$limit} OFFSET {$offset}
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$row) {
        $row['inquiry_id'] = (int)$row['inquiry_id'];
        $row['inquiry_user_id'] = (int)$row['inquiry_user_id'];
        $row['inquiry_archived'] = (int)$row['inquiry_archived'];
        $row['formatted_date'] = formatInquiryDisplayDate((string)$row['date_submitted']);
        $row['sanitized_content'] = sanitizeInquiryHtml((string)$row['inquiry_content']);
        if (($row['inquiry_form'] ?? '') === 'request_a_quote' && preg_match('/(<b>\s*Which Service\s*<\/b>\s*<br\s*\/?>\s*)(\d+)/i', $row['sanitized_content'], $mSvc)) {
            try {
                $svcStmt = $pdo->prepare("SELECT `name` FROM `list_services` WHERE `service_id` = ? LIMIT 1");
                $svcStmt->execute([(int)$mSvc[2]]);
                $svcName = $svcStmt->fetchColumn();
                if ($svcName !== false && trim((string)$svcName) !== '') {
                    $row['sanitized_content'] = preg_replace('/(<b>\s*Which Service\s*<\/b>\s*<br\s*\/?>\s*)(\d+)/i', '$1' . htmlspecialchars(trim((string)$svcName)), $row['sanitized_content'], 1);
                }
            } catch (\Throwable $e) {}
        }
        $memberName = trim((string)($row['member_first_name'] ?? '') . ' ' . (string)($row['member_last_name'] ?? ''));
        if ($memberName === '') {
            $memberName = trim((string)($row['member_company'] ?? ''));
        }
        $row['member_display_name'] = $memberName;
    }
    unset($row);

    return [
        'items'       => $rows,
        'total'       => $total,
        'page'        => $page,
        'limit'       => $limit,
        'total_pages' => max(1, (int)ceil($total / $limit))
    ];
}

/**
 * Fetch distinct form names available in local form_inquiries and forms tables.
 */
function fetchAvailableInquiryForms(PDO $pdo): array
{
    $formsMap = [];
    try {
        $st = $pdo->query("SELECT form_name, form_title FROM forms WHERE form_name != ''");
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $fn = trim((string)$r['form_name']);
            $ft = trim((string)$r['form_title']);
            $formsMap[$fn] = $ft !== '' ? $ft : $fn;
        }
    } catch (\Throwable $e) {}

    try {
        $st2 = $pdo->query("SELECT DISTINCT inquiry_form FROM form_inquiries WHERE inquiry_form != '' ORDER BY inquiry_form ASC");
        while ($fn = $st2->fetchColumn()) {
            $fn = trim((string)$fn);
            if (!isset($formsMap[$fn])) {
                $formsMap[$fn] = ucwords(str_replace('_', ' ', $fn));
            }
        }
    } catch (\Throwable $e) {}

    ksort($formsMap);
    return $formsMap;
}

// Direct HTTP API Handler when called directly
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'api-form-inquiries.php') {
    requireAdminSession();
    $pdo = getDbConnection();
    $action = $_REQUEST['action'] ?? 'list';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $csrf = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], (string)$csrf)) {
            header('Content-Type: application/json');
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Invalid CSRF token.']);
            exit;
        }
    }

    if ($action === 'export_csv') {
        $filters = [
            'forms'     => isset($_GET['forms']) && $_GET['forms'] !== '' ? explode(',', (string)$_GET['forms']) : [],
            'sender'    => $_GET['sender'] ?? 'all',
            'status'    => $_GET['status'] ?? 'new',
            'date_from' => $_GET['date_from'] ?? '',
            'date_to'   => $_GET['date_to'] ?? '',
            'q'         => $_GET['q'] ?? ''
        ];
        $res = fetchLocalInquiries($pdo, $filters, 1, 100);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="forms-inbox-' . date('Ymd-His') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Inquiry ID', 'BD Sync ID', 'Submitted', 'Form Name', 'Name', 'Email', 'Phone', 'Web Page', 'IP Address', 'Status', 'Internal Notes']);
        foreach ($res['items'] as $item) {
            fputcsv($out, [
                $item['inquiry_id'],
                $item['bd_sync_id'] ?? '',
                $item['formatted_date'],
                $item['inquiry_form'],
                $item['yourname'],
                $item['inquiry_email'],
                $item['phone'],
                $item['url_origin'],
                $item['inquiry_ip'],
                $item['inquiry_archived'] ? 'Archived' : 'New',
                $item['inquiry_notes']
            ]);
        }
        fclose($out);
        exit;
    }

    header('Content-Type: application/json; charset=utf-8');

    if ($action === 'sync' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        echo json_encode(syncFormInquiriesFromBdApi($pdo));
        exit;
    }

    if ($action === 'list') {
        $filters = [
            'forms'     => isset($_GET['forms']) && $_GET['forms'] !== '' ? explode(',', (string)$_GET['forms']) : [],
            'sender'    => $_GET['sender'] ?? 'all',
            'status'    => $_GET['status'] ?? 'new',
            'date_from' => $_GET['date_from'] ?? '',
            'date_to'   => $_GET['date_to'] ?? '',
            'q'         => $_GET['q'] ?? ''
        ];
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = max(1, min(100, (int)($_GET['limit'] ?? 10)));
        echo json_encode(['status' => 'success', 'data' => fetchLocalInquiries($pdo, $filters, $page, $limit)]);
        exit;
    }

    if ($action === 'save_note' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int)($_POST['inquiry_id'] ?? 0);
        $note = (string)($_POST['inquiry_notes'] ?? '');
        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid inquiry ID.']);
            exit;
        }
        $stmt = $pdo->prepare("UPDATE form_inquiries SET inquiry_notes = ? WHERE inquiry_id = ?");
        $stmt->execute([$note, $id]);
        echo json_encode(['status' => 'success', 'message' => 'Internal note saved locally.', 'inquiry_id' => $id]);
        exit;
    }

    if (($action === 'archive' || $action === 'unarchive') && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int)($_POST['inquiry_id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid inquiry ID.']);
            exit;
        }
        $archVal = ($action === 'archive') ? 1 : 0;
        $stmt = $pdo->prepare("UPDATE form_inquiries SET inquiry_archived = ? WHERE inquiry_id = ?");
        $stmt->execute([$archVal, $id]);
        echo json_encode(['status' => 'success', 'message' => $archVal ? 'Inquiry archived.' : 'Inquiry restored to New Inquiries.']);
        exit;
    }

    if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int)($_POST['inquiry_id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid inquiry ID.']);
            exit;
        }
        $stmt = $pdo->prepare("DELETE FROM form_inquiries WHERE inquiry_id = ?");
        $stmt->execute([$id]);
        echo json_encode(['status' => 'success', 'message' => 'Inquiry deleted from local database.']);
        exit;
    }

    if ($action === 'bulk' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $bulkOp = trim((string)($_POST['bulk_action'] ?? ''));
        $ids = array_values(array_filter(array_map('intval', (array)($_POST['inquiry_ids'] ?? [])), fn($v) => $v > 0));
        if (empty($ids) || !in_array($bulkOp, ['archive', 'delete'], true)) {
            echo json_encode(['status' => 'error', 'message' => 'Select inquiries and a valid bulk action.']);
            exit;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        if ($bulkOp === 'archive') {
            $stmt = $pdo->prepare("UPDATE form_inquiries SET inquiry_archived = 1 WHERE inquiry_id IN ({$placeholders})");
            $stmt->execute($ids);
            echo json_encode(['status' => 'success', 'message' => count($ids) . ' inquiry(s) archived.']);
        } else {
            $stmt = $pdo->prepare("DELETE FROM form_inquiries WHERE inquiry_id IN ({$placeholders})");
            $stmt->execute($ids);
            echo json_encode(['status' => 'success', 'message' => count($ids) . ' inquiry(s) deleted locally.']);
        }
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Unsupported action.']);
    exit;
}
