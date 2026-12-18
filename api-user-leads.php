<?php
// api-user-leads.php - Member Leads API & Two-Way Synchronization (Main BD <-> Localhost)
declare(strict_types=1);

require_once __DIR__ . '/config.php';

if (!function_exists('setRecordSyncStatus')) {
    require_once __DIR__ . '/api-contact-form.php';
}

/**
 * Lead status dictionary matching Main BD Member Leads.
 */
function getLeadStatusMap(): array
{
    return [
        1 => ['label' => 'Unmatched', 'tone' => 'warning', 'group' => 'open'],
        2 => ['label' => 'Matched',   'tone' => 'brand',   'group' => 'open'],
        3 => ['label' => 'Accepted',  'tone' => 'success', 'group' => 'open'],
        4 => ['label' => 'Follow-Up', 'tone' => 'info',    'group' => 'open'],
        5 => ['label' => 'Bad Lead',  'tone' => 'danger',  'group' => 'closed'],
        6 => ['label' => 'Closed',    'tone' => 'neutral', 'group' => 'closed'],
        7 => ['label' => 'Sold Out',  'tone' => 'neutral', 'group' => 'closed'],
    ];
}

/**
 * Lead match status dictionary (lead_matches.lead_status).
 */
function getLeadMatchStatusMap(): array
{
    return [
        1 => ['label' => 'Pending',  'tone' => 'warning'],
        2 => ['label' => 'Accepted', 'tone' => 'success'],
        3 => ['label' => 'Declined', 'tone' => 'danger'],
        4 => ['label' => 'Sold Out', 'tone' => 'neutral'],
    ];
}

/**
 * Normalize BD API date string (e.g. "2026-11-30T16:52:58+00:00" or "20261130165258") to YmdHis
 * preserving the wall-clock timestamp digits used by BD.
 */
function normalizeBdLeadDate(?string $rawDate): string
{
    $raw = trim((string)$rawDate);
    if ($raw === '' || str_starts_with($raw, '1970-01-01') || $raw === '0000-00-00 00:00:00') {
        return '';
    }
    if (preg_match('/^\d{14}$/', $raw)) {
        return $raw;
    }
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2}):(\d{2})/', $raw, $m)) {
        return $m[1] . $m[2] . $m[3] . $m[4] . $m[5] . $m[6];
    }
    $ts = strtotime($raw);
    if ($ts !== false && $ts > 0) {
        return date('YmdHis', $ts);
    }
    return '';
}

/**
 * Format YmdHis into ["date" => "Nov 30, 2026", "time" => "4:52 pm", "full" => "Nov 30, 2026 4:52 pm"].
 */
function formatLeadDisplayDate(?string $rawDate): array
{
    $norm = normalizeBdLeadDate($rawDate);
    if ($norm === '') {
        return ['date' => '—', 'time' => '', 'full' => '—'];
    }
    $dt = DateTime::createFromFormat('YmdHis', $norm);
    if (!$dt instanceof DateTime) {
        return ['date' => (string)$rawDate, 'time' => '', 'full' => (string)$rawDate];
    }
    $d = $dt->format('M j, Y');
    $t = strtolower($dt->format('g:i a'));
    return ['date' => $d, 'time' => $t, 'full' => $d . ' ' . $t];
}

/**
 * Read lead-related configuration from website_settings dynamically.
 */
function getLeadModuleSettings(PDO $pdo): array
{
    $settings = [
        'max_matches' => 5,
        'currency'    => '₹',
        'lead_price'  => 0.00,
        'timezone'    => 'UTC',
    ];
    try {
        $st = $pdo->query("SELECT `field`, `result` FROM `website_settings` WHERE `field` IN ('max_matches', 'member_feature_currency', 'lead_price', 'default_lead_price', 'timezone')");
        $pairs = $st->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
        if (isset($pairs['max_matches']) && (int)$pairs['max_matches'] > 0) {
            $settings['max_matches'] = (int)$pairs['max_matches'];
        }
        if (!empty($pairs['member_feature_currency'])) {
            $settings['currency'] = html_entity_decode((string)$pairs['member_feature_currency'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        if (isset($pairs['lead_price']) && is_numeric($pairs['lead_price'])) {
            $settings['lead_price'] = (float)$pairs['lead_price'];
        } elseif (isset($pairs['default_lead_price']) && is_numeric($pairs['default_lead_price'])) {
            $settings['lead_price'] = (float)$pairs['default_lead_price'];
        }
        if (!empty($pairs['timezone'])) {
            $settings['timezone'] = (string)$pairs['timezone'];
        }
    } catch (\Throwable $e) {}

    // Check list_professions.lead_price if website_settings doesn't specify one
    if ($settings['lead_price'] <= 0) {
        try {
            $lp = $pdo->query("SELECT MAX(CAST(lead_price AS DECIMAL(10,2))) FROM list_professions WHERE lead_price IS NOT NULL AND lead_price != ''")->fetchColumn();
            if ($lp !== false && is_numeric($lp) && (float)$lp > 0) {
                $settings['lead_price'] = (float)$lp;
            }
        } catch (\Throwable $e) {}
    }

    return $settings;
}

/**
 * Build remote->local mapping for leads using users_meta (bd_sync_id) and leads.token.
 */
function getLeadSyncMaps(PDO $pdo): array
{
    $remoteToLocal = [];
    $localToRemote = [];
    $tokenToLocal  = [];

    try {
        $st = $pdo->query("SELECT database_id, `value` FROM users_meta WHERE `database` = 'leads' AND `key` = 'bd_sync_id' AND `value` != ''");
        while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            $locId = (int)$row['database_id'];
            $remId = (string)$row['value'];
            if ($locId > 0 && $remId !== '') {
                $remoteToLocal[$remId] = $locId;
                $localToRemote[$locId] = $remId;
            }
        }
    } catch (\Throwable $e) {}

    try {
        $st2 = $pdo->query("SELECT lead_id, token FROM leads WHERE token != ''");
        while ($row = $st2->fetch(PDO::FETCH_ASSOC)) {
            $tok = trim((string)$row['token']);
            if ($tok !== '') {
                $tokenToLocal[$tok] = (int)$row['lead_id'];
            }
        }
    } catch (\Throwable $e) {}

    return [
        'remoteToLocal' => $remoteToLocal,
        'localToRemote' => $localToRemote,
        'tokenToLocal'  => $tokenToLocal,
    ];
}

/**
 * Synchronize leads and lead_matches from Main BD API into localhost MySQL.
 * Preserves local unsynced leads and prevents duplicate leads or matches.
 */
function syncLeadsFromBdApi(?PDO $pdo = null, int $maxPages = 10): array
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

    $maps = getLeadSyncMaps($pdo);
    $remoteToLocal = $maps['remoteToLocal'];
    $tokenToLocal  = $maps['tokenToLocal'];

    // Preload member remote->local map
    $memberRemoteToLocal = [];
    try {
        $stMem = $pdo->query("SELECT database_id, `value` FROM users_meta WHERE `database` = 'users_data' AND `key` = 'bd_sync_id' AND `value` != ''");
        while ($m = $stMem->fetch(PDO::FETCH_ASSOC)) {
            $memberRemoteToLocal[(string)$m['value']] = (int)$m['database_id'];
        }
        $stMemDirect = $pdo->query("SELECT user_id FROM users_data");
        while ($uid = $stMemDirect->fetchColumn()) {
            $uidStr = (string)$uid;
            if (!isset($memberRemoteToLocal[$uidStr])) {
                $memberRemoteToLocal[$uidStr] = (int)$uid;
            }
        }
    } catch (\Throwable $e) {}

    $inserted = 0;
    $updated = 0;
    $matchesInserted = 0;
    $matchesUpdated = 0;
    $pagesFetched = 0;
    $page = 1;
    $totalRemote = 0;

    $stmtInsertLead = $pdo->prepare("INSERT INTO `leads` (
        `lead_name`, `lead_email`, `lead_phone`, `token`, `date_added`,
        `status`, `lead_price`, `lead_more`, `lead_notes`, `lead_message`,
        `top_id`, `sub_id`, `lat`, `lng`, `swlat`, `swlng`, `nelat`, `nelng`,
        `location_type`, `lead_location`, `utoken`, `country_sn`, `adm_lvl_1_sn`,
        `flow_source`, `formname`, `CONTACT_TYPE`, `additional_replies`,
        `url_from`, `DATE`, `origin_ip`, `user_consent`
    ) VALUES (
        ?, ?, ?, ?, ?,
        ?, ?, ?, ?, ?,
        ?, ?, ?, ?, ?, ?, ?, ?,
        ?, ?, ?, ?, ?,
        ?, ?, ?, ?,
        ?, ?, ?, ?
    )");

    $stmtUpdateLead = $pdo->prepare("UPDATE `leads` SET
        `lead_name` = ?, `lead_email` = ?, `lead_phone` = ?, `date_added` = ?, `status` = ?,
        `lead_price` = ?, `lead_notes` = ?, `lead_message` = ?,
        `top_id` = ?, `sub_id` = ?, `lead_location` = ?,
        `lat` = CASE WHEN ? != '' THEN ? ELSE `lat` END,
        `lng` = CASE WHEN ? != '' THEN ? ELSE `lng` END,
        `swlat` = CASE WHEN ? != '' THEN ? ELSE `swlat` END,
        `swlng` = CASE WHEN ? != '' THEN ? ELSE `swlng` END,
        `nelat` = CASE WHEN ? != '' THEN ? ELSE `nelat` END,
        `nelng` = CASE WHEN ? != '' THEN ? ELSE `nelng` END,
        `location_type` = CASE WHEN ? != '' THEN ? ELSE `location_type` END,
        `country_sn` = CASE WHEN ? != '' THEN ? ELSE `country_sn` END,
        `adm_lvl_1_sn` = CASE WHEN ? != '' THEN ? ELSE `adm_lvl_1_sn` END,
        `url_from` = ?, `origin_ip` = ?
        WHERE `lead_id` = ? LIMIT 1");

    $nextPageCursor = null;
    $seenCursors = [];

    do {
        $qParams = ['limit' => 50];
        if ($nextPageCursor !== null && $nextPageCursor !== '') {
            $qParams['page'] = $nextPageCursor;
        }
        $resp = callBdApi('leads/get', 'GET', $qParams, 10);
        if (!$resp || ($resp['status'] ?? '') !== 'success' || !is_array($resp['message'] ?? null)) {
            $errMsg = is_string($resp['message'] ?? null) ? $resp['message'] : 'Failed to retrieve leads from BD API.';
            if ($pagesFetched === 0) {
                return ['status' => 'error', 'message' => $errMsg, 'http_code' => $resp['_http_code'] ?? 0];
            }
            break;
        }

        $pagesFetched++;
        if (isset($resp['total'])) {
            $totalRemote = (int)$resp['total'];
        }
        $items = $resp['message'];
        if (empty($items)) {
            break;
        }

        foreach ($items as $item) {
            if (!is_array($item) || empty($item['lead_id'])) {
                continue;
            }
            $remoteId = (string)$item['lead_id'];
            $token = trim((string)($item['token'] ?? ''));
            $leadName = trim((string)($item['lead_name'] ?? ''));
            $leadEmail = trim((string)($item['lead_email'] ?? ''));
            $leadPhone = trim((string)($item['lead_phone'] ?? ''));
            $dateAdded = normalizeBdLeadDate((string)($item['date_added'] ?? ''));
            if ($dateAdded === '') {
                $dateAdded = normalizeBdLeadDate((string)($item['DATE'] ?? '')) ?: date('YmdHis');
            }
            $dateCol = normalizeBdLeadDate((string)($item['DATE'] ?? '')) ?: $dateAdded;
            $status = (string)($item['status'] ?? '1');
            $leadPrice = is_numeric($item['lead_price'] ?? null) ? (float)$item['lead_price'] : 0.00;
            $leadMore = (int)($item['lead_more'] ?? 0);
            $leadNotes = (string)($item['lead_notes'] ?? '');
            $leadMsg = (string)($item['lead_message'] ?? '');
            $topId = (int)($item['top_id'] ?? 0);
            $subId = (int)($item['sub_id'] ?? 0);
            $leadLocation = trim((string)($item['lead_location'] ?? ''));
            $utoken = trim((string)($item['utoken'] ?? ''));
            $countrySn = trim((string)($item['country_sn'] ?? ''));
            $admLvl1 = trim((string)($item['adm_lvl_1_sn'] ?? ''));
            $flowSource = trim((string)($item['flow_source'] ?? 'default_flow'));
            $formName = trim((string)($item['formname'] ?? 'bootstrap_get_match'));
            $contactType = trim((string)($item['CONTACT_TYPE'] ?? $formName));
            $addReplies = trim((string)($item['additional_replies'] ?? ''));
            $urlFrom = trim((string)($item['url_from'] ?? ''));
            $originIp = trim((string)($item['origin_ip'] ?? ''));
            $userConsent = is_array($item['user_consent'] ?? null)
                ? json_encode($item['user_consent'])
                : (string)($item['user_consent'] ?? '');

            $localId = $remoteToLocal[$remoteId] ?? ($token !== '' ? ($tokenToLocal[$token] ?? 0) : 0);

            $rLat = trim((string)($item['lat'] ?? ''));
            $rLng = trim((string)($item['lng'] ?? ''));
            $rSwLat = trim((string)($item['swlat'] ?? ''));
            $rSwLng = trim((string)($item['swlng'] ?? ''));
            $rNeLat = trim((string)($item['nelat'] ?? ''));
            $rNeLng = trim((string)($item['nelng'] ?? ''));
            $rLocType = trim((string)($item['location_type'] ?? ''));
            $rBudgetRange = trim((string)($item['budget_range'] ?? ''));

            if ($localId > 0) {
                $stmtUpdateLead->execute([
                    $leadName, $leadEmail, $leadPhone, $dateAdded, $status,
                    $leadPrice, $leadNotes, $leadMsg,
                    $topId, $subId, $leadLocation,
                    $rLat, $rLat, $rLng, $rLng,
                    $rSwLat, $rSwLat, $rSwLng, $rSwLng,
                    $rNeLat, $rNeLat, $rNeLng, $rNeLng,
                    $rLocType, $rLocType,
                    $countrySn, $countrySn, $admLvl1, $admLvl1,
                    $urlFrom, $originIp,
                    $localId
                ]);
                if (!isset($remoteToLocal[$remoteId])) {
                    setRecordSyncStatus('leads', $localId, 'synced', $remoteId, null, $pdo);
                    $remoteToLocal[$remoteId] = $localId;
                }
                $updated++;
            } else {
                $useToken = $token !== '' ? $token : md5('bd_lead_' . $remoteId . '_' . microtime(true));
                $stmtInsertLead->execute([
                    $leadName, $leadEmail, $leadPhone, $useToken, $dateAdded,
                    $status, $leadPrice, $leadMore, $leadNotes, $leadMsg,
                    $topId, $subId,
                    $rLat, $rLng,
                    $rSwLat, $rSwLng,
                    $rNeLat, $rNeLng,
                    $rLocType, $leadLocation, $utoken, $countrySn, $admLvl1,
                    $flowSource, $formName, $contactType, $addReplies,
                    $urlFrom, $dateCol, $originIp, $userConsent
                ]);
                $localId = (int)$pdo->lastInsertId();
                if ($localId > 0) {
                    setRecordSyncStatus('leads', $localId, 'synced', $remoteId, null, $pdo);
                    $remoteToLocal[$remoteId] = $localId;
                    $tokenToLocal[$useToken] = $localId;
                    $inserted++;
                }
            }

            // Persist budget_range metadata for Get Matched leads without duplicates
            if ($localId > 0 && $rBudgetRange !== '' && $formName === 'bootstrap_get_match' && ((string)$utoken === '' || (int)$utoken === 0)) {
                try {
                    $stBChk = $pdo->prepare("SELECT meta_id FROM users_meta WHERE `database` = 'leads' AND database_id = ? AND `key` = 'budget_range' LIMIT 1");
                    $stBChk->execute([$localId]);
                    $bMetaId = $stBChk->fetchColumn();
                    if ($bMetaId) {
                        $pdo->prepare("UPDATE users_meta SET `value` = ?, revision_timestamp = NOW() WHERE meta_id = ?")->execute([$rBudgetRange, $bMetaId]);
                    } else {
                        $pdo->prepare("INSERT INTO users_meta (`database`, database_id, `key`, `value`, date_added, revision_timestamp) VALUES ('leads', ?, 'budget_range', ?, ?, NOW())")->execute([$localId, $rBudgetRange, date('YmdHis')]);
                    }
                } catch (\Throwable $e) {}
            }

            // Persist any additional registered form_fields metadata (e.g. preferred_visit_date) returned by Main BD
            if ($localId > 0 && $formName !== '' && is_array($item)) {
                static $formMetaKeysCache = [];
                if (!isset($formMetaKeysCache[$formName])) {
                    $formMetaKeysCache[$formName] = [];
                    try {
                        $stFk = $pdo->prepare("SELECT DISTINCT `field_name`, `field_type` FROM `form_fields` WHERE `form_name` = ? AND `field_name` != ''");
                        $stFk->execute([$formName]);
                        while ($fkRow = $stFk->fetch(PDO::FETCH_ASSOC)) {
                            $fKey = trim((string)($fkRow['field_name'] ?? ''));
                            $fTyp = strtolower(trim((string)($fkRow['field_type'] ?? '')));
                            if ($fKey !== '' && !in_array($fTyp, ['custom', 'html', 'tip', 'button', 'honeypot'], true)) {
                                $formMetaKeysCache[$formName][] = $fKey;
                            }
                        }
                    } catch (\Throwable $e) {}
                }
                static $leadTableColsCache = null;
                if ($leadTableColsCache === null) {
                    $leadTableColsCache = [];
                    try {
                        $stLc = $pdo->query("SHOW COLUMNS FROM `leads`");
                        while ($stLc && ($lc = $stLc->fetch(PDO::FETCH_ASSOC))) {
                            if (!empty($lc['Field'])) $leadTableColsCache[$lc['Field']] = true;
                        }
                    } catch (\Throwable $e) {}
                }
                foreach ($formMetaKeysCache[$formName] as $mKey) {
                    if (isset($leadTableColsCache[$mKey]) || !array_key_exists($mKey, $item)) continue;
                    $mVal = trim((string)($item[$mKey] ?? ''));
                    if ($mVal === '') continue;
                    try {
                        $stMChk = $pdo->prepare("SELECT meta_id FROM users_meta WHERE `database` = 'leads' AND database_id = ? AND `key` = ? LIMIT 1");
                        $stMChk->execute([$localId, $mKey]);
                        $mId = $stMChk->fetchColumn();
                        if ($mId) {
                            $pdo->prepare("UPDATE users_meta SET `value` = ?, revision_timestamp = NOW() WHERE meta_id = ?")->execute([$mVal, $mId]);
                        } else {
                            $pdo->prepare("INSERT INTO users_meta (`database`, database_id, `key`, `value`, date_added, revision_timestamp) VALUES ('leads', ?, ?, ?, ?, NOW())")->execute([$localId, $mKey, $mVal, date('YmdHis')]);
                        }
                    } catch (\Throwable $e) {}
                }
            }
        }

        $rawNextPage = $resp['next_page'] ?? null;
        $nextCursorCandidate = is_scalar($rawNextPage) ? trim((string)$rawNextPage) : '';
        if ($nextCursorCandidate !== '' && !isset($seenCursors[$nextCursorCandidate])) {
            $seenCursors[$nextCursorCandidate] = true;
            $nextPageCursor = $nextCursorCandidate;
            $page++;
        } else {
            break;
        }
    } while ($pagesFetched < $maxPages);

    // Sync lead_matches from BD API (lead_matches/get)
    $matchRemoteToLocal = [];
    $matchTokenToLocal = [];
    $matchPairToLocal = [];
    try {
        $stM1 = $pdo->query("SELECT database_id, `value` FROM users_meta WHERE `database` = 'lead_matches' AND `key` = 'bd_sync_id' AND `value` != ''");
        while ($row = $stM1->fetch(PDO::FETCH_ASSOC)) {
            $matchRemoteToLocal[(string)$row['value']] = (int)$row['database_id'];
        }
        $stM2 = $pdo->query("SELECT match_id, lead_id, user_id, lead_token FROM lead_matches");
        while ($row = $stM2->fetch(PDO::FETCH_ASSOC)) {
            $mid = (int)$row['match_id'];
            if (!empty($row['lead_token'])) {
                $matchTokenToLocal[(string)$row['lead_token']] = $mid;
            }
            $matchPairToLocal[(int)$row['lead_id'] . ':' . (int)$row['user_id']] = $mid;
        }
    } catch (\Throwable $e) {}

    $mPage = 1;
    $mPagesFetched = 0;
    $stmtInsertMatch = $pdo->prepare("INSERT INTO `lead_matches` (
        `lead_id`, `user_id`, `lead_matched`, `lead_points`, `lead_match_notes`,
        `lead_status`, `match_price`, `lead_token`, `lead_matched_by`, `lead_viewed`,
        `lead_type`, `lead_distance`, `lead_rating`, `lead_chosen`, `lead_response`,
        `lead_accepted`, `lead_updated`
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmtUpdateMatch = $pdo->prepare("UPDATE `lead_matches` SET
        `lead_status` = ?, `match_price` = ?, `lead_matched_by` = ?,
        `lead_viewed` = ?, `lead_accepted` = ?, `lead_updated` = ?,
        `lead_match_notes` = ?, `lead_response` = ?
        WHERE `match_id` = ? LIMIT 1");

    $mNextCursor = null;
    $mSeenCursors = [];

    do {
        $mParams = ['limit' => 50];
        if ($mNextCursor !== null && $mNextCursor !== '') {
            $mParams['page'] = $mNextCursor;
        }
        $mResp = callBdApi('lead_matches/get', 'GET', $mParams, 10);
        if (!$mResp || ($mResp['status'] ?? '') !== 'success' || !is_array($mResp['message'] ?? null)) {
            break;
        }
        $mPagesFetched++;
        $mItems = $mResp['message'];
        if (empty($mItems)) {
            break;
        }
        $mTotal = (int)($mResp['total'] ?? 0);

        foreach ($mItems as $mItem) {
            if (!is_array($mItem) || empty($mItem['match_id'])) {
                continue;
            }
            $remoteMatchId = (string)$mItem['match_id'];
            $remoteLeadId  = (string)($mItem['lead_id'] ?? '');
            $remoteUserId  = (string)($mItem['user_id'] ?? '');
            $localLeadId   = $remoteToLocal[$remoteLeadId] ?? 0;
            $localUserId   = $memberRemoteToLocal[$remoteUserId] ?? (int)$remoteUserId;

            if ($localLeadId <= 0 || $localUserId <= 0) {
                continue;
            }

            $leadToken     = trim((string)($mItem['lead_token'] ?? ''));
            $leadStatus    = (int)($mItem['lead_status'] ?? 1);
            $matchPrice    = is_numeric($mItem['match_price'] ?? null) ? (float)$mItem['match_price'] : 0.00;
            $leadMatched   = normalizeBdLeadDate((string)($mItem['lead_matched'] ?? '')) ?: date('YmdHis');
            $leadAccepted  = normalizeBdLeadDate((string)($mItem['lead_accepted'] ?? ''));
            $leadUpdated   = normalizeBdLeadDate((string)($mItem['lead_updated'] ?? '')) ?: $leadMatched;
            $leadViewed    = normalizeBdLeadDate((string)($mItem['lead_viewed'] ?? ''));
            $matchedBy     = trim((string)($mItem['lead_matched_by'] ?? 'system'));
            $matchNotes    = (string)($mItem['lead_match_notes'] ?? '');
            $leadResponse  = (string)($mItem['lead_response'] ?? '');

            $pairKey = $localLeadId . ':' . $localUserId;
            $localMatchId = $matchRemoteToLocal[$remoteMatchId]
                ?? ($leadToken !== '' ? ($matchTokenToLocal[$leadToken] ?? 0) : 0)
                ?: ($matchPairToLocal[$pairKey] ?? 0);

            if ($localMatchId > 0) {
                $stmtUpdateMatch->execute([
                    $leadStatus, $matchPrice, $matchedBy,
                    $leadViewed, $leadAccepted, $leadUpdated,
                    $matchNotes, $leadResponse,
                    $localMatchId
                ]);
                if (!isset($matchRemoteToLocal[$remoteMatchId])) {
                    setRecordSyncStatus('lead_matches', $localMatchId, 'synced', $remoteMatchId, null, $pdo);
                    $matchRemoteToLocal[$remoteMatchId] = $localMatchId;
                }
                $matchesUpdated++;
            } else {
                $useMatchToken = $leadToken !== '' ? $leadToken : md5('bd_match_' . $remoteMatchId . '_' . $localLeadId . '_' . $localUserId);
                $stmtInsertMatch->execute([
                    $localLeadId, $localUserId, $leadMatched,
                    (int)($mItem['lead_points'] ?? 0), $matchNotes,
                    $leadStatus, $matchPrice, $useMatchToken, $matchedBy, $leadViewed,
                    (string)($mItem['lead_type'] ?? ''), (string)($mItem['lead_distance'] ?? ''),
                    (string)($mItem['lead_rating'] ?? ''), (int)($mItem['lead_chosen'] ?? 0),
                    $leadResponse, $leadAccepted, $leadUpdated
                ]);
                $localMatchId = (int)$pdo->lastInsertId();
                if ($localMatchId > 0) {
                    setRecordSyncStatus('lead_matches', $localMatchId, 'synced', $remoteMatchId, null, $pdo);
                    $matchRemoteToLocal[$remoteMatchId] = $localMatchId;
                    $matchTokenToLocal[$useMatchToken] = $localMatchId;
                    $matchPairToLocal[$pairKey] = $localMatchId;
                    $matchesInserted++;
                }
            }
        }

        $rawMNext = $mResp['next_page'] ?? null;
        $mNextCandidate = is_scalar($rawMNext) ? trim((string)$rawMNext) : '';
        if ($mNextCandidate !== '' && !isset($mSeenCursors[$mNextCandidate])) {
            $mSeenCursors[$mNextCandidate] = true;
            $mNextCursor = $mNextCandidate;
            $mPage++;
        } else {
            break;
        }
    } while ($mPagesFetched < $maxPages);

    return [
        'status'           => 'success',
        'message'          => "Synced {$inserted} new, {$updated} updated leads ({$matchesInserted} new, {$matchesUpdated} updated matches).",
        'inserted'         => $inserted,
        'updated'          => $updated,
        'matches_inserted' => $matchesInserted,
        'matches_updated'  => $matchesUpdated,
        'total_remote'     => $totalRemote,
    ];
}

/**
 * Push a local lead record to Main BD (leads/create).
 */
function pushLocalLeadToBdApi(int $localLeadId, PDO $pdo): array
{
    if (!function_exists('callBdApi') || empty(BD_API_KEY)) {
        return ['status' => 'error', 'message' => 'BD API credentials not configured.'];
    }

    $st = $pdo->prepare("SELECT * FROM leads WHERE lead_id = ? LIMIT 1");
    $st->execute([$localLeadId]);
    $lead = $st->fetch(PDO::FETCH_ASSOC);
    if (!$lead) {
        return ['status' => 'error', 'message' => 'Local lead not found.'];
    }

    $payload = [
        'lead_name'     => (string)$lead['lead_name'],
        'lead_email'    => (string)$lead['lead_email'],
        'lead_phone'    => (string)$lead['lead_phone'],
        'lead_location' => (string)$lead['lead_location'],
        'lead_message'  => (string)$lead['lead_message'],
        'lead_notes'    => (string)$lead['lead_notes'],
        'utoken'        => (string)$lead['utoken'],
        'formname'      => (string)($lead['formname'] ?: 'bootstrap_get_match'),
        'CONTACT_TYPE'  => (string)($lead['CONTACT_TYPE'] ?: 'bootstrap_get_match'),
        'url_from'      => (string)($lead['url_from'] ?: '/getmatched'),
        'origin_ip'     => (string)($lead['origin_ip'] ?: '127.0.0.1'),
    ];
    if ((int)$lead['top_id'] > 0) $payload['top_id'] = (int)$lead['top_id'];
    if ((int)$lead['sub_id'] > 0) $payload['sub_id'] = (int)$lead['sub_id'];
    foreach (['lat', 'lng', 'swlat', 'swlng', 'nelat', 'nelng', 'location_type', 'country_sn', 'adm_lvl_1_sn'] as $geoCol) {
        if (!empty($lead[$geoCol])) {
            $payload[$geoCol] = (string)$lead[$geoCol];
        }
    }
    try {
        $stB = $pdo->prepare("SELECT `value` FROM users_meta WHERE `database` = 'leads' AND database_id = ? AND `key` = 'budget_range' LIMIT 1");
        $stB->execute([$localLeadId]);
        $bVal = trim((string)$stB->fetchColumn());
        if ($bVal !== '') {
            $payload['budget_range'] = $bVal;
        }
    } catch (\Throwable $e) {}

    $res = callBdApi('leads/create', 'POST', $payload, 10);
    if (!empty($res['status']) && $res['status'] === 'success') {
        $bdLeadId = !empty($res['message']['lead_id']) ? (string)$res['message']['lead_id'] : '';
        // Reconcile authoritative Main BD status if returned (never blindly mark Matched)
        if (isset($res['message']['status']) && $res['message']['status'] !== '') {
            try {
                $pdo->prepare("UPDATE `leads` SET `status` = ? WHERE `lead_id` = ?")->execute([(string)$res['message']['status'], $localLeadId]);
            } catch (\Throwable $e) {}
        }
        setRecordSyncStatus('leads', $localLeadId, 'synced', $bdLeadId, null, $pdo);
        return ['status' => 'success', 'bd_lead_id' => $bdLeadId, 'response' => $res];
    }

    $err = is_string($res['message'] ?? null) ? $res['message'] : 'BD API lead creation failed';
    setRecordSyncStatus('leads', $localLeadId, 'failed', null, $err, $pdo);
    return ['status' => 'error', 'message' => $err, 'response' => $res];
}

/**
 * Resolve remote Main BD lead_id for a local lead_id from users_meta or token.
 */
function resolveRemoteLeadId(int $localLeadId, PDO $pdo): string
{
    try {
        $st = $pdo->prepare("SELECT `value` FROM users_meta WHERE `database` = 'leads' AND database_id = ? AND `key` = 'bd_sync_id' LIMIT 1");
        $st->execute([$localLeadId]);
        $val = trim((string)$st->fetchColumn());
        if ($val !== '') {
            return $val;
        }
    } catch (\Throwable $e) {}
    return '';
}

/**
 * Fetch filtered, paginated leads from local MySQL database with match stats & member details.
 */
function fetchLocalLeads(PDO $pdo, array $filters = [], int $page = 1, int $limit = 50): array
{
    $settings = getLeadModuleSettings($pdo);
    $maxMatches = $settings['max_matches'];
    $statusMap = getLeadStatusMap();

    $where = ['1=1'];
    $params = [];

    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = "(CAST(l.lead_id AS CHAR) LIKE ? OR l.lead_name LIKE ? OR l.lead_email LIKE ? OR l.lead_phone LIKE ? OR l.lead_message LIKE ? OR l.lead_location LIKE ? OR l.origin_ip LIKE ?)";
        array_push($params, $like, $like, $like, $like, $like, $like, $like);
    }

    $dateFrom = preg_replace('/[^0-9]/', '', (string)($filters['date_from'] ?? ''));
    if (strlen($dateFrom) === 8) {
        $where[] = "LEFT(l.date_added, 8) >= ?";
        $params[] = $dateFrom;
    }
    $dateTo = preg_replace('/[^0-9]/', '', (string)($filters['date_to'] ?? ''));
    if (strlen($dateTo) === 8) {
        $where[] = "LEFT(l.date_added, 8) <= ?";
        $params[] = $dateTo;
    }

    $statuses = array_values(array_filter(array_map('intval', (array)($filters['statuses'] ?? [])), fn($v) => $v >= 1 && $v <= 7));
    if (!empty($statuses)) {
        $ph = implode(',', array_fill(0, count($statuses), '?'));
        $where[] = "CAST(l.status AS UNSIGNED) IN ($ph)";
        array_push($params, ...$statuses);
    }

    $topId = (int)($filters['top_id'] ?? 0);
    if ($topId > 0) {
        $where[] = "l.top_id = ?";
        $params[] = $topId;
    }

    // Activity filter via subquery/HAVING conditions
    $activities = array_values(array_filter(array_map('strval', (array)($filters['activity'] ?? []))));
    if (!empty($activities)) {
        $actConds = [];
        foreach ($activities as $act) {
            switch ($act) {
                case 'no_accepts':
                    $actConds[] = "(CAST(l.status AS UNSIGNED) IN (1,2,3,4) AND COALESCE(ms.accepted_count, 0) = 0)";
                    break;
                case 'no_matches':
                    $actConds[] = "(CAST(l.status AS UNSIGNED) IN (1,2,3,4) AND COALESCE(ms.matched_count, 0) = 0)";
                    break;
                case 'waiting_on_members':
                    $actConds[] = "(CAST(l.status AS UNSIGNED) IN (1,2,3,4) AND COALESCE(ms.pending_count, 0) > 0)";
                    break;
                case 'all_declined':
                    $actConds[] = "(CAST(l.status AS UNSIGNED) IN (1,2,3,4) AND COALESCE(ms.matched_count, 0) > 0 AND COALESCE(ms.declined_count, 0) = COALESCE(ms.matched_count, 0))";
                    break;
                case 'partly_accepted':
                    $actConds[] = "(CAST(l.status AS UNSIGNED) IN (1,2,3,4) AND COALESCE(ms.accepted_count, 0) > 0 AND COALESCE(ms.accepted_count, 0) < " . (int)$maxMatches . ")";
                    break;
                case 'fully_matched':
                    $actConds[] = "(CAST(l.status AS UNSIGNED) IN (1,2,3,4) AND COALESCE(ms.matched_count, 0) >= " . (int)$maxMatches . " AND CAST(l.status AS UNSIGNED) != 7)";
                    break;
                case 'generated_revenue':
                    $actConds[] = "(COALESCE(ms.revenue_total, 0) > 0 OR CAST(l.lead_price AS DECIMAL(10,2)) > 0)";
                    break;
            }
        }
        if (!empty($actConds)) {
            $where[] = '(' . implode(' OR ', $actConds) . ')';
        }
    }

    $whereSql = implode(' AND ', $where);

    $matchAggSql = "SELECT
        lead_id,
        COUNT(*) AS matched_count,
        SUM(CASE WHEN lead_status = 2 THEN 1 ELSE 0 END) AS accepted_count,
        SUM(CASE WHEN lead_status = 1 THEN 1 ELSE 0 END) AS pending_count,
        SUM(CASE WHEN lead_status = 3 THEN 1 ELSE 0 END) AS declined_count,
        SUM(CASE WHEN lead_status = 2 THEN CAST(match_price AS DECIMAL(10,2)) ELSE 0 END) AS revenue_total
        FROM lead_matches
        GROUP BY lead_id";

    $countSql = "SELECT COUNT(*) FROM leads l LEFT JOIN ($matchAggSql) ms ON ms.lead_id = l.lead_id WHERE $whereSql";
    $stCount = $pdo->prepare($countSql);
    $stCount->execute($params);
    $total = (int)$stCount->fetchColumn();

    $sortBy = (string)($filters['sort_by'] ?? 'id');
    $sortDir = strtolower((string)($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
    $orderCol = match ($sortBy) {
        'status'    => 'CAST(l.status AS UNSIGNED)',
        'lead'      => 'l.lead_location',
        'revenue'   => 'COALESCE(ms.revenue_total, l.lead_price)',
        'submitted' => 'l.date_added',
        'ip'        => 'l.origin_ip',
        default     => 'l.lead_id',
    };

    $page = max(1, $page);
    $limit = max(1, min(100, $limit));
    $offset = ($page - 1) * $limit;

    $sql = "SELECT
        l.*,
        lp.name AS top_category_name,
        ls.name AS sub_category_name,
        COALESCE(ms.matched_count, 0) AS matched_count,
        COALESCE(ms.accepted_count, 0) AS accepted_count,
        COALESCE(ms.pending_count, 0) AS pending_count,
        COALESCE(ms.declined_count, 0) AS declined_count,
        COALESCE(ms.revenue_total, 0) AS revenue_total
        FROM leads l
        LEFT JOIN ($matchAggSql) ms ON ms.lead_id = l.lead_id
        LEFT JOIN list_professions lp ON lp.profession_id = l.top_id
        LEFT JOIN list_services ls ON ls.service_id = l.sub_id
        WHERE $whereSql
        ORDER BY $orderCol $sortDir, l.lead_id DESC
        LIMIT $limit OFFSET $offset";

    $stRows = $pdo->prepare($sql);
    $stRows->execute($params);
    $rows = $stRows->fetchAll(PDO::FETCH_ASSOC);

    // Batch-fetch lead_matches + member details + sync IDs + budget_range for displayed leads
    $leadIds = array_map(fn($r) => (int)$r['lead_id'], $rows);
    $matchesByLead = [];
    $syncIdByLead = [];
    $budgetByLead = [];
    $budgetLabelMap = [];

    try {
        $stBudgetOpts = $pdo->query("SELECT field_options FROM form_fields WHERE form_name = 'bootstrap_get_match' AND field_name = 'budget_range' LIMIT 1");
        $rawBudgetOpts = (string)$stBudgetOpts->fetchColumn();
        if ($rawBudgetOpts !== '') {
            $lines = preg_split('/[,\r\n]+/', $rawBudgetOpts);
            foreach ($lines as $ln) {
                $ln = trim($ln);
                if ($ln === '') continue;
                if (strpos($ln, '=>') !== false) {
                    [$bk, $bl] = explode('=>', $ln, 2);
                    $budgetLabelMap[trim($bk)] = html_entity_decode(trim($bl), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                }
            }
        }
    } catch (\Throwable $e) {}

    $metaByLead = [];
    if (!empty($leadIds)) {
        $ph = implode(',', array_fill(0, count($leadIds), '?'));

        // Sync IDs, Budget Range & all custom lead metadata
        $stSync = $pdo->prepare("SELECT database_id, `key`, `value` FROM users_meta WHERE `database` = 'leads' AND database_id IN ($ph)");
        $stSync->execute($leadIds);
        while ($sRow = $stSync->fetch(PDO::FETCH_ASSOC)) {
            $did = (int)$sRow['database_id'];
            $mk = (string)$sRow['key'];
            $mv = (string)$sRow['value'];
            $metaByLead[$did][$mk] = $mv;
            if ($mk === 'bd_sync_id') {
                $syncIdByLead[$did] = $mv;
            } elseif ($mk === 'budget_range' && trim($mv) !== '') {
                $budgetByLead[$did] = trim($mv);
            }
        }

        // Matches + Member Info
        $stMatches = $pdo->prepare("SELECT
            lm.*,
            u.first_name, u.last_name, u.company, u.email AS member_email,
            u.phone_number AS member_phone, u.filename AS member_filename,
            u.subscription_id, u.active AS member_active,
            sp.subscription_name,
            (SELECT up.file FROM users_photo up WHERE up.user_id = lm.user_id AND up.type IN ('logo','photo') ORDER BY (up.type = 'logo') DESC, up.photo_id DESC LIMIT 1) AS member_photo
            FROM lead_matches lm
            LEFT JOIN users_data u ON u.user_id = lm.user_id
            LEFT JOIN subscription_types sp ON sp.subscription_id = u.subscription_id
            WHERE lm.lead_id IN ($ph)
            ORDER BY (lm.lead_status = 2) DESC, lm.match_id ASC");
        $stMatches->execute($leadIds);
        while ($m = $stMatches->fetch(PDO::FETCH_ASSOC)) {
            $lid = (int)$m['lead_id'];
            $displayName = trim((string)($m['company'] ?? ''));
            if ($displayName === '') {
                $displayName = trim(((string)($m['first_name'] ?? '')) . ' ' . ((string)($m['last_name'] ?? '')));
            }
            if ($displayName === '') {
                $displayName = 'Member #' . (int)$m['user_id'];
            }
            $contactName = trim(((string)($m['first_name'] ?? '')) . ' ' . ((string)($m['last_name'] ?? '')));
            $photoFile = trim((string)($m['member_photo'] ?? ''));
            $avatarUrl = '';
            if ($photoFile !== '') {
                $localPhotoPath = __DIR__ . '/pictures/profile/' . ltrim($photoFile, '/');
                if (file_exists($localPhotoPath)) {
                    $avatarUrl = 'pictures/profile/' . ltrim($photoFile, '/');
                }
            }

            $mStatusId = (int)$m['lead_status'];
            $mStatusMeta = getLeadMatchStatusMap()[$mStatusId] ?? ['label' => 'Pending', 'tone' => 'warning'];

            $matchesByLead[$lid][] = [
                'match_id'          => (int)$m['match_id'],
                'lead_id'           => $lid,
                'user_id'           => (int)$m['user_id'],
                'display_name'      => $displayName,
                'contact_name'      => $contactName,
                'company'           => (string)($m['company'] ?? ''),
                'email'             => (string)($m['member_email'] ?? ''),
                'phone'             => (string)($m['member_phone'] ?? ''),
                'filename'          => (string)($m['member_filename'] ?? ''),
                'subscription_id'   => (int)($m['subscription_id'] ?? 0),
                'subscription_name' => (string)($m['subscription_name'] ?? ''),
                'member_active'     => (int)($m['member_active'] ?? 0),
                'avatar_url'        => $avatarUrl,
                'lead_status'       => $mStatusId,
                'status_label'      => $mStatusMeta['label'],
                'status_tone'       => $mStatusMeta['tone'],
                'match_price'       => (float)$m['match_price'],
                'lead_matched'      => formatLeadDisplayDate((string)$m['lead_matched'])['full'],
                'lead_accepted'     => formatLeadDisplayDate((string)$m['lead_accepted'])['full'],
                'lead_matched_by'   => (string)($m['lead_matched_by'] ?? 'system'),
            ];
        }
    }

    // Preload registered form_fields definitions for dynamic Details panel rendering (deduplicated per form_name + field_name)
    $formFieldsByName = [];
    $seenFormVars = [];
    $distinctForms = [];
    foreach ($rows as $r) {
        $fn = trim((string)($r['formname'] ?? ''));
        if ($fn !== '') $distinctForms[$fn] = true;
    }
    if (!empty($distinctForms)) {
        $fPh = implode(',', array_fill(0, count($distinctForms), '?'));
        try {
            $stDef = $pdo->prepare("SELECT form_name, field_name, field_text, field_type, field_order, field_display_view, field_search_view FROM form_fields WHERE form_name IN ($fPh) AND field_display_view = 1 ORDER BY CAST(field_order AS UNSIGNED) ASC, field_id ASC");
            $stDef->execute(array_keys($distinctForms));
            while ($df = $stDef->fetch(PDO::FETCH_ASSOC)) {
                $fTyp = strtolower(trim((string)($df['field_type'] ?? '')));
                $fVar = trim((string)($df['field_name'] ?? ''));
                $fNameKey = (string)$df['form_name'];
                if ($fVar === '' || in_array($fTyp, ['custom', 'custom html', 'html', 'tip', 'button', 'honeypot', 'hidden'], true)) {
                    continue;
                }
                if (isset($seenFormVars[$fNameKey][$fVar])) {
                    continue;
                }
                $seenFormVars[$fNameKey][$fVar] = true;
                $formFieldsByName[$fNameKey][] = $df;
            }
        } catch (\Throwable $e) {}
    }

    // Ensure existing BD text-label resolver is available for %%%label_key%%% placeholders
    if (!function_exists('resolveBdFieldToken') && is_file(__DIR__ . '/api-contact-form.php')) {
        require_once __DIR__ . '/api-contact-form.php';
    }
    $bdLabelsMap = function_exists('bd_get_website_labels') ? bd_get_website_labels() : [];

    $items = [];
    foreach ($rows as $r) {
        $lid = (int)$r['lead_id'];
        $statusCode = (int)$r['status'];
        if (!isset($statusMap[$statusCode])) {
            $statusCode = 1;
        }
        $stInfo = $statusMap[$statusCode];
        $dateFmt = formatLeadDisplayDate((string)$r['date_added']);

        $titleText = trim((string)$r['lead_location']);
        if ($titleText === '') {
            $titleText = trim((string)$r['lead_message']);
        }
        if ($titleText === '') {
            $titleText = trim((string)$r['lead_name']) ?: ('Lead #' . $lid);
        }

        $rev = (float)$r['revenue_total'];
        if ($rev <= 0 && (float)$r['lead_price'] > 0) {
            $rev = (float)$r['lead_price'];
        }

        $leadFormName = trim((string)($r['formname'] ?? ''));
        $lMeta = $metaByLead[$lid] ?? [];
        $detailFields = [];
        if ($leadFormName !== '' && !empty($formFieldsByName[$leadFormName])) {
            foreach ($formFieldsByName[$leadFormName] as $df) {
                $fVar = trim((string)$df['field_name']);
                $rawLabel = trim(strip_tags((string)$df['field_text']));
                $fLabel = $rawLabel;
                if ($rawLabel !== '' && strpos($rawLabel, '%') !== false) {
                    $fLabel = preg_replace_callback('/%{2,3}([a-zA-Z0-9_\-]+)%{2,3}/i', static function ($tm) use ($bdLabelsMap) {
                        $tKey = trim($tm[1]);
                        $tLow = strtolower($tKey);
                        if (array_key_exists($tKey, $bdLabelsMap)) {
                            return (string)$bdLabelsMap[$tKey];
                        }
                        if (array_key_exists($tLow, $bdLabelsMap)) {
                            return (string)$bdLabelsMap[$tLow];
                        }
                        if (function_exists('resolveBdFieldToken')) {
                            $resolved = trim((string)resolveBdFieldToken($tm[0]));
                            if ($resolved !== $tm[0]) {
                                return $resolved;
                            }
                        }
                        return '';
                    }, $rawLabel);
                    $fLabel = trim((string)$fLabel);
                    // Respect intentionally empty or unset heading labels
                    if ($fLabel === '') {
                        continue;
                    }
                } elseif ($fLabel === '') {
                    continue;
                }
                // Resolve value dynamically from leads row or users_meta
                if ($fVar === 'top_id') {
                    $fLabel = 'Top Category';
                    $val = trim((string)($r['top_category_name'] ?? ''));
                } elseif ($fVar === 'sub_id') {
                    $fLabel = 'Sub Category';
                    $val = trim((string)($r['sub_category_name'] ?? ''));
                } elseif ($fVar === 'sub_sub_id') {
                    $fLabel = 'Sub-Sub Category';
                    $ssId = (int)($r['sub_sub_id'] ?? ($lMeta['sub_sub_id'] ?? 0));
                    if ($ssId > 0) {
                        static $ssNameCache = [];
                        if (!array_key_exists($ssId, $ssNameCache)) {
                            $ssNameCache[$ssId] = '';
                            try {
                                $stSs = $pdo->prepare("SELECT `name` FROM `list_services` WHERE `service_id` = ? LIMIT 1");
                                $stSs->execute([$ssId]);
                                $ssNameCache[$ssId] = trim((string)($stSs->fetchColumn() ?: ''));
                            } catch (\Throwable $e) {}
                        }
                        $val = $ssNameCache[$ssId];
                    } else {
                        $val = '';
                        $notesTxt = (string)($r['lead_notes'] ?? '');
                        if (preg_match('/Sub-Subcategory:\s*(.+)/i', $notesTxt, $nm)) {
                            $val = trim($nm[1]);
                        }
                    }
                } elseif ($fVar === 'budget_range') {
                    $bKey = trim((string)($budgetByLead[$lid] ?? ($lMeta['budget_range'] ?? '')));
                    $val = $bKey !== '' ? ($budgetLabelMap[$bKey] ?? $bKey) : '';
                } elseif (array_key_exists($fVar, $r)) {
                    $val = trim((string)($r[$fVar] ?? ''));
                } else {
                    $val = trim((string)($lMeta[$fVar] ?? ''));
                }
                $detailFields[] = [
                    'key'   => $fVar,
                    'label' => $fLabel,
                    'value' => $val,
                ];
            }
        }

        $items[] = [
            'lead_id'           => $lid,
            'bd_sync_id'        => $syncIdByLead[$lid] ?? '',
            'detail_fields'     => $detailFields,
            'lead_meta'         => $lMeta,
            'status'            => $statusCode,
            'status_label'      => $stInfo['label'],
            'status_tone'       => $stInfo['tone'],
            'title'             => $titleText,
            'lead_name'         => (string)$r['lead_name'],
            'lead_email'        => (string)$r['lead_email'],
            'lead_phone'        => (string)$r['lead_phone'],
            'lead_message'      => (string)$r['lead_message'],
            'lead_location'     => (string)$r['lead_location'],
            'lead_notes'        => (string)$r['lead_notes'],
            'top_id'            => (int)$r['top_id'],
            'sub_id'            => (int)$r['sub_id'],
            'top_category_name' => (string)($r['top_category_name'] ?? ''),
            'sub_category_name' => (string)($r['sub_category_name'] ?? ''),
            'budget_range'      => $budgetByLead[$lid] ?? '',
            'budget_range_label'=> isset($budgetByLead[$lid]) ? ($budgetLabelMap[$budgetByLead[$lid]] ?? $budgetByLead[$lid]) : '',
            'formname'          => (string)($r['formname'] ?? 'bootstrap_get_match'),
            'url_from'          => (string)($r['url_from'] ?? ''),
            'origin_ip'         => (string)($r['origin_ip'] ?? ''),
            'country_sn'        => (string)($r['country_sn'] ?? ''),
            'date_added_raw'    => (string)$r['date_added'],
            'submitted_date'    => $dateFmt['date'],
            'submitted_time'    => $dateFmt['time'],
            'submitted_full'    => $dateFmt['full'],
            'matched_count'     => (int)$r['matched_count'],
            'accepted_count'    => (int)$r['accepted_count'],
            'pending_count'     => (int)$r['pending_count'],
            'declined_count'    => (int)$r['declined_count'],
            'max_matches'       => $maxMatches,
            'revenue_total'     => $rev,
            'lead_price'        => (float)$r['lead_price'],
            'matches'           => $matchesByLead[$lid] ?? [],
        ];
    }

    return [
        'items'       => $items,
        'total'       => $total,
        'page'        => $page,
        'limit'       => $limit,
        'total_pages' => max(1, (int)ceil($total / $limit)),
        'settings'    => $settings,
    ];
}

/**
 * Compute dynamic filter option counts (Status, Member Activity, Top Categories) from local DB.
 */
function fetchLeadFilterFacets(PDO $pdo): array
{
    $settings = getLeadModuleSettings($pdo);
    $maxMatches = $settings['max_matches'];

    $statusCounts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0, 6 => 0, 7 => 0];
    $activityCounts = [
        'no_accepts'         => 0,
        'no_matches'         => 0,
        'waiting_on_members' => 0,
        'all_declined'       => 0,
        'partly_accepted'    => 0,
        'fully_matched'      => 0,
        'generated_revenue'  => 0,
    ];

    try {
        $sql = "SELECT
            CAST(l.status AS UNSIGNED) AS st,
            CAST(l.lead_price AS DECIMAL(10,2)) AS lp,
            COALESCE(ms.matched_count, 0) AS mc,
            COALESCE(ms.accepted_count, 0) AS ac,
            COALESCE(ms.pending_count, 0) AS pc,
            COALESCE(ms.declined_count, 0) AS dc,
            COALESCE(ms.revenue_total, 0) AS rt
            FROM leads l
            LEFT JOIN (
                SELECT lead_id,
                    COUNT(*) AS matched_count,
                    SUM(CASE WHEN lead_status = 2 THEN 1 ELSE 0 END) AS accepted_count,
                    SUM(CASE WHEN lead_status = 1 THEN 1 ELSE 0 END) AS pending_count,
                    SUM(CASE WHEN lead_status = 3 THEN 1 ELSE 0 END) AS declined_count,
                    SUM(CASE WHEN lead_status = 2 THEN CAST(match_price AS DECIMAL(10,2)) ELSE 0 END) AS revenue_total
                FROM lead_matches GROUP BY lead_id
            ) ms ON ms.lead_id = l.lead_id";

        foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $st = (int)$r['st'];
            if (!isset($statusCounts[$st])) $st = 1;
            $statusCounts[$st]++;

            $isOpen = in_array($st, [1, 2, 3, 4], true);
            $mc = (int)$r['mc'];
            $ac = (int)$r['ac'];
            $pc = (int)$r['pc'];
            $dc = (int)$r['dc'];
            $rt = (float)$r['rt'];
            $lp = (float)$r['lp'];

            if ($isOpen && $ac === 0) $activityCounts['no_accepts']++;
            if ($isOpen && $mc === 0) $activityCounts['no_matches']++;
            if ($isOpen && $pc > 0) $activityCounts['waiting_on_members']++;
            if ($isOpen && $mc > 0 && $dc === $mc) $activityCounts['all_declined']++;
            if ($isOpen && $ac > 0 && $ac < $maxMatches) $activityCounts['partly_accepted']++;
            if ($isOpen && $mc >= $maxMatches && $st !== 7) $activityCounts['fully_matched']++;
            if ($rt > 0 || $lp > 0) $activityCounts['generated_revenue']++;
        }
    } catch (\Throwable $e) {}

    $topCategories = [];
    try {
        $stCat = $pdo->query("SELECT profession_id, name FROM list_professions ORDER BY sort_order ASC, name ASC");
        $topCategories = $stCat->fetchAll(PDO::FETCH_ASSOC);
    } catch (\Throwable $e) {}

    return [
        'status_counts'   => $statusCounts,
        'activity_counts' => $activityCounts,
        'top_categories'  => $topCategories,
    ];
}

// =========================================================================
// HTTP API DISPATCHER (Only runs when api-user-leads.php is called directly)
// =========================================================================
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'api-user-leads.php') {
    requireAdminSession(true);
    $pdo = getDbConnection();

    $action = (string)($_REQUEST['action'] ?? 'list');

    if ($action === 'export_csv') {
        if (!$pdo) {
            http_response_code(500);
            echo 'Database unavailable';
            exit;
        }
        $filters = [
            'q'         => (string)($_GET['q'] ?? ''),
            'date_from' => (string)($_GET['date_from'] ?? ''),
            'date_to'   => (string)($_GET['date_to'] ?? ''),
            'statuses'  => isset($_GET['statuses']) ? explode(',', (string)$_GET['statuses']) : [],
            'activity'  => isset($_GET['activity']) ? explode(',', (string)$_GET['activity']) : [],
            'top_id'    => (int)($_GET['top_id'] ?? 0),
            'sort_by'   => (string)($_GET['sort_by'] ?? 'id'),
            'sort_dir'  => (string)($_GET['sort_dir'] ?? 'desc'),
        ];
        $res = fetchLocalLeads($pdo, $filters, 1, 100);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="member-leads-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID', 'Status', 'Name', 'Email', 'Phone', 'Location', 'Message', 'Matched', 'Accepted', 'Revenue', 'Submitted', 'IP Address']);
        foreach ($res['items'] as $row) {
            fputcsv($out, [
                $row['lead_id'],
                $row['status_label'],
                $row['lead_name'],
                $row['lead_email'],
                $row['lead_phone'],
                $row['lead_location'],
                $row['lead_message'],
                $row['matched_count'] . '/' . $row['max_matches'],
                $row['accepted_count'] . '/' . $row['max_matches'],
                number_format((float)$row['revenue_total'], 2, '.', ''),
                $row['submitted_full'],
                $row['origin_ip'],
            ]);
        }
        fclose($out);
        exit;
    }

    header('Content-Type: application/json; charset=utf-8');
    if (!$pdo) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Database connection failed.']);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $filters = [
            'q'         => (string)($_GET['q'] ?? ''),
            'date_from' => (string)($_GET['date_from'] ?? ''),
            'date_to'   => (string)($_GET['date_to'] ?? ''),
            'statuses'  => !empty($_GET['statuses']) ? explode(',', (string)$_GET['statuses']) : [],
            'activity'  => !empty($_GET['activity']) ? explode(',', (string)$_GET['activity']) : [],
            'top_id'    => (int)($_GET['top_id'] ?? 0),
            'sort_by'   => (string)($_GET['sort_by'] ?? 'id'),
            'sort_dir'  => (string)($_GET['sort_dir'] ?? 'desc'),
        ];
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = max(1, min(100, (int)($_GET['limit'] ?? 50)));
        $data = fetchLocalLeads($pdo, $filters, $page, $limit);
        $facets = fetchLeadFilterFacets($pdo);
        echo json_encode(['status' => 'success', 'data' => $data, 'facets' => $facets], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // State-changing POST requests require CSRF token
    $csrf = (string)($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Invalid CSRF token.']);
        exit;
    }

    if ($action === 'sync') {
        $syncRes = syncLeadsFromBdApi($pdo);
        echo json_encode($syncRes, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'update_status') {
        $leadId = (int)($_POST['lead_id'] ?? 0);
        $newStatus = (int)($_POST['status'] ?? 0);
        if ($leadId <= 0 || !isset(getLeadStatusMap()[$newStatus])) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid lead ID or status.']);
            exit;
        }
        $pdo->prepare("UPDATE leads SET status = ? WHERE lead_id = ? LIMIT 1")->execute([(string)$newStatus, $leadId]);

        $remoteSynced = false;
        $remoteId = resolveRemoteLeadId($leadId, $pdo);
        if ($remoteId !== '' && function_exists('callBdApi') && !empty(BD_API_KEY)) {
            $apiRes = callBdApi('leads/update', 'PUT', ['lead_id' => $remoteId, 'status' => $newStatus], 8);
            $remoteSynced = !empty($apiRes['status']) && $apiRes['status'] === 'success';
        }

        echo json_encode([
            'status'       => 'success',
            'message'      => 'Lead status updated.',
            'synced_to_bd' => $remoteSynced,
        ]);
        exit;
    }

    if ($action === 'save_details') {
        $leadId = (int)($_POST['lead_id'] ?? 0);
        $newStatus = (int)($_POST['status'] ?? 0);
        $leadNotes = trim((string)($_POST['lead_notes'] ?? ''));
        if ($leadId <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid lead ID.']);
            exit;
        }
        if (isset(getLeadStatusMap()[$newStatus])) {
            $pdo->prepare("UPDATE leads SET status = ?, lead_notes = ? WHERE lead_id = ? LIMIT 1")->execute([(string)$newStatus, $leadNotes, $leadId]);
        } else {
            $pdo->prepare("UPDATE leads SET lead_notes = ? WHERE lead_id = ? LIMIT 1")->execute([$leadNotes, $leadId]);
        }

        $remoteSynced = false;
        $remoteId = resolveRemoteLeadId($leadId, $pdo);
        if ($remoteId !== '' && function_exists('callBdApi') && !empty(BD_API_KEY)) {
            $payload = ['lead_id' => $remoteId, 'lead_notes' => $leadNotes];
            if (isset(getLeadStatusMap()[$newStatus])) {
                $payload['status'] = $newStatus;
            }
            $apiRes = callBdApi('leads/update', 'PUT', $payload, 8);
            $remoteSynced = !empty($apiRes['status']) && $apiRes['status'] === 'success';
        }

        echo json_encode([
            'status'       => 'success',
            'message'      => 'Lead details saved.',
            'synced_to_bd' => $remoteSynced,
        ]);
        exit;
    }

    if ($action === 'create_lead') {
        $name = trim((string)($_POST['lead_name'] ?? ''));
        $email = trim((string)($_POST['lead_email'] ?? ''));
        $phone = trim((string)($_POST['lead_phone'] ?? ''));
        $location = trim((string)($_POST['lead_location'] ?? ''));
        $message = trim((string)($_POST['lead_message'] ?? ''));
        $notes = trim((string)($_POST['lead_notes'] ?? ''));
        $topId = (int)($_POST['top_id'] ?? 0);
        $subId = (int)($_POST['sub_id'] ?? 0);

        if ($name === '' || $email === '') {
            echo json_encode(['status' => 'error', 'message' => 'Name and Email are required.']);
            exit;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['status' => 'error', 'message' => 'Please provide a valid email address.']);
            exit;
        }

        $now = date('YmdHis');
        $token = md5(uniqid((string)mt_rand(), true));
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');

        $st = $pdo->prepare("INSERT INTO `leads` (
            `lead_name`, `lead_email`, `lead_phone`, `token`, `date_added`,
            `status`, `lead_price`, `lead_more`, `lead_notes`, `lead_message`,
            `top_id`, `sub_id`, `lat`, `lng`, `swlat`, `swlng`, `nelat`, `nelng`,
            `location_type`, `lead_location`, `utoken`, `country_sn`, `adm_lvl_1_sn`,
            `flow_source`, `formname`, `CONTACT_TYPE`, `additional_replies`,
            `url_from`, `DATE`, `origin_ip`, `user_consent`
        ) VALUES (
            ?, ?, ?, ?, ?,
            '1', 0.00, 0, ?, ?,
            ?, ?, '', '', '', '', '', '',
            '', ?, '', '', '',
            'default_flow', 'bootstrap_get_match', 'bootstrap_get_match', '',
            '/admin/viewUserLeads.php', ?, ?, ''
        )");
        $st->execute([$name, $email, $phone, $token, $now, $notes, $message, $topId, $subId, $location, $now, $ip]);
        $newLeadId = (int)$pdo->lastInsertId();

        $pushRes = $newLeadId > 0 ? pushLocalLeadToBdApi($newLeadId, $pdo) : ['status' => 'error'];
        echo json_encode([
            'status'       => 'success',
            'message'      => 'Lead #' . $newLeadId . ' created' . (($pushRes['status'] ?? '') === 'success' ? ' and synced to Main BD.' : ' locally.'),
            'lead_id'      => $newLeadId,
            'bd_lead_id'   => $pushRes['bd_lead_id'] ?? '',
            'synced_to_bd' => ($pushRes['status'] ?? '') === 'success',
        ]);
        exit;
    }

    if ($action === 'clone_lead') {
        $leadId = (int)($_POST['lead_id'] ?? 0);
        $st = $pdo->prepare("SELECT * FROM leads WHERE lead_id = ? LIMIT 1");
        $st->execute([$leadId]);
        $orig = $st->fetch(PDO::FETCH_ASSOC);
        if (!$orig) {
            echo json_encode(['status' => 'error', 'message' => 'Lead not found.']);
            exit;
        }
        $now = date('YmdHis');
        $token = md5(uniqid((string)mt_rand(), true));
        $stIn = $pdo->prepare("INSERT INTO `leads` (
            `lead_name`, `lead_email`, `lead_phone`, `token`, `date_added`,
            `status`, `lead_price`, `lead_more`, `lead_notes`, `lead_message`,
            `top_id`, `sub_id`, `lat`, `lng`, `swlat`, `swlng`, `nelat`, `nelng`,
            `location_type`, `lead_location`, `utoken`, `country_sn`, `adm_lvl_1_sn`,
            `flow_source`, `formname`, `CONTACT_TYPE`, `additional_replies`,
            `url_from`, `DATE`, `origin_ip`, `user_consent`
        ) VALUES (?, ?, ?, ?, ?, '1', ?, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stIn->execute([
            $orig['lead_name'], $orig['lead_email'], $orig['lead_phone'], $token, $now,
            $orig['lead_price'], $orig['lead_notes'], $orig['lead_message'],
            $orig['top_id'], $orig['sub_id'], $orig['lat'], $orig['lng'],
            $orig['swlat'], $orig['swlng'], $orig['nelat'], $orig['nelng'],
            $orig['location_type'], $orig['lead_location'], $orig['utoken'],
            $orig['country_sn'], $orig['adm_lvl_1_sn'], $orig['flow_source'],
            $orig['formname'], $orig['CONTACT_TYPE'], $orig['additional_replies'],
            $orig['url_from'], $now, $orig['origin_ip'], $orig['user_consent']
        ]);
        $newId = (int)$pdo->lastInsertId();
        $pushRes = $newId > 0 ? pushLocalLeadToBdApi($newId, $pdo) : ['status' => 'error'];
        echo json_encode([
            'status'       => 'success',
            'message'      => "Cloned Lead #{$leadId} as Lead #{$newId}.",
            'lead_id'      => $newId,
            'synced_to_bd' => ($pushRes['status'] ?? '') === 'success',
        ]);
        exit;
    }

    if ($action === 'delete_lead') {
        $leadId = (int)($_POST['lead_id'] ?? 0);
        if ($leadId <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid lead ID.']);
            exit;
        }
        $remoteId = resolveRemoteLeadId($leadId, $pdo);
        $pdo->prepare("DELETE FROM lead_matches WHERE lead_id = ?")->execute([$leadId]);
        $pdo->prepare("DELETE FROM leads WHERE lead_id = ? LIMIT 1")->execute([$leadId]);
        $pdo->prepare("DELETE FROM users_meta WHERE `database` = 'leads' AND database_id = ?")->execute([$leadId]);

        $remoteDeleted = false;
        if ($remoteId !== '' && function_exists('callBdApi') && !empty(BD_API_KEY)) {
            $apiRes = callBdApi('leads/delete', 'DELETE', ['lead_id' => $remoteId], 8);
            $remoteDeleted = !empty($apiRes['status']) && $apiRes['status'] === 'success';
        }
        echo json_encode([
            'status'       => 'success',
            'message'      => "Lead #{$leadId} deleted.",
            'synced_to_bd' => $remoteDeleted,
        ]);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Unsupported action.']);
    exit;
}
