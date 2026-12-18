<?php
// api-sidebars.php - Sidebar Manager Backend API & Two-Way Synchronization Engine (Local MySQL <-> Main BD API v2)
declare(strict_types=1);

ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);

require_once __DIR__ . '/config.php';
requireAdminSession(true);

header('Content-Type: application/json; charset=utf-8');

const SM_SYNC_MAP_FILE = __DIR__ . '/data/sidebar_sync_map.json';
const SM_DEFAULTS_CACHE_FILE = __DIR__ . '/data/sidebar_defaults_cache.json';
const SM_HISTORY_FILE = __DIR__ . '/data/sidebar_history.json';

function sm_json_response(array $payload, int $statusCode = 200): void
{
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function sm_load_json(string $path): array
{
    if (!file_exists($path)) {
        return [];
    }
    $raw = @file_get_contents($path);
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function sm_save_json(string $path, array $data): bool
{
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return @file_put_contents($path, $json, LOCK_EX) !== false;
}

function sm_load_sync_map(): array
{
    $map = sm_load_json(SM_SYNC_MAP_FILE);
    if (!isset($map['sidebars']) || !is_array($map['sidebars'])) {
        $map['sidebars'] = [];
    }
    if (!isset($map['rel']) || !is_array($map['rel'])) {
        $map['rel'] = [];
    }
    if (!isset($map['pending']) || !is_array($map['pending'])) {
        $map['pending'] = [];
    }
    return $map;
}

function sm_save_sync_map(array $map): void
{
    sm_save_json(SM_SYNC_MAP_FILE, $map);
}

/**
 * Format BD date_updated (YYYYMMDDHHMMSS) or timestamp to display string.
 */
function sm_format_bd_date(?string $rawDate, ?string $revTs = null): array
{
    $raw = trim((string)$rawDate);
    $ts = 0;
    if (preg_match('/^\d{14}$/', $raw)) {
        $dt = DateTime::createFromFormat('YmdHis', $raw);
        if ($dt) {
            $ts = $dt->getTimestamp();
        }
    }
    if ($ts <= 0 && !empty($revTs)) {
        $parsed = strtotime((string)$revTs);
        if ($parsed !== false) {
            $ts = $parsed;
        }
    }
    if ($ts <= 0) {
        return ['date' => '—', 'time' => '', 'iso' => ''];
    }
    return [
        'date' => date('M j, Y', $ts),
        'time' => strtolower(date('g:i a', $ts)),
        'iso'  => date('Y-m-d', $ts),
    ];
}

/**
 * Known BD default sidebars metadata (populated dynamically from BD API + local data_widgets_rel).
 */
function sm_get_default_sidebars(PDO $pdo): array
{
    $cached = sm_load_json(SM_DEFAULTS_CACHE_FILE);
    if (!empty($cached) && count($cached) >= 6) {
        return $cached;
    }

    // Fetch from BD API sidebars/get
    $remoteDefaults = [];
    $defaultIdLookup = [
        'Personal Post Feed'    => 44,
        'Global Website Search' => 43,
        'Post Single Page'      => 41,
        'Member Profile Page'   => 40,
        'Post Search Result'    => 38,
        'Member Search Result'  => 7,
    ];

    if (function_exists('callBdApi') && !empty(BD_API_KEY)) {
        for ($page = 1; $page <= 3; $page++) {
            $res = callBdApi('sidebars/get', 'GET', ['page' => $page, 'limit' => 25], 6);
            if (($res['status'] ?? '') !== 'success' || empty($res['message']) || !is_array($res['message'])) {
                break;
            }
            foreach ($res['message'] as $row) {
                $name = trim((string)($row['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                if (!empty($row['is_default']) || isset($defaultIdLookup[$name])) {
                    $defId = (int)($defaultIdLookup[$name] ?? 0);
                    if ($defId > 0) {
                        $remoteDefaults[$defId] = [
                            'sidebar_id'         => $defId,
                            'name'               => $name,
                            'short_code'         => '[sidebar=' . $name . ']',
                            'is_default'         => true,
                            'revision_timestamp' => (string)($row['revision_timestamp'] ?? ''),
                        ];
                    }
                }
            }
            $totalPages = (int)($res['total_pages'] ?? 1);
            if ($page >= $totalPages) {
                break;
            }
        }
    }

    // Ensure all default sidebars present in BD's default set are represented if API omitted customized override
    foreach ($defaultIdLookup as $dName => $dId) {
        if (!isset($remoteDefaults[$dId])) {
            $remoteDefaults[$dId] = [
                'sidebar_id'         => $dId,
                'name'               => $dName,
                'short_code'         => '[sidebar=' . $dName . ']',
                'is_default'         => true,
                'revision_timestamp' => '',
            ];
        }
    }

    // Sort in BD order: 44, 43, 41, 40, 38, 7
    krsort($remoteDefaults, SORT_NUMERIC);
    $list = array_values($remoteDefaults);
    if (!empty($list)) {
        sm_save_json(SM_DEFAULTS_CACHE_FILE, $list);
    }
    return $list;
}

/**
 * Sync custom sidebars from Main BD (GET /api/v2/sidebars/get) into local MySQL `sidebars`.
 */
/**
 * Fetch all data_widgets_rel records from Main BD using complete pagination.
 * Never treats incomplete API responses as complete.
 */
function sm_fetch_all_bd_widget_rels(int $limit = 25, int $maxPages = 50): array
{
    if (!function_exists('callBdApi') || empty(BD_API_KEY)) {
        return ['complete' => false, 'rows' => [], 'error' => 'BD_API_KEY is not configured.'];
    }
    $rows = [];
    for ($page = 1; $page <= $maxPages; $page++) {
        $res = callBdApi('data_widgets_rel/get', 'GET', ['page' => $page, 'limit' => $limit], 8);
        if (($res['status'] ?? '') !== 'success' || !is_array($res['message'] ?? null)) {
            return [
                'complete' => false,
                'rows'     => $rows,
                'error'    => (string)($res['message'] ?? 'Failed to fetch data_widgets_rel from Main BD (page ' . $page . ').'),
            ];
        }
        foreach ($res['message'] as $row) {
            if (is_array($row)) {
                $rows[] = $row;
            }
        }
        $totalPages = max(1, (int)($res['total_pages'] ?? 1));
        if ($page >= $totalPages) {
            return ['complete' => true, 'rows' => $rows, 'error' => ''];
        }
    }
    return ['complete' => false, 'rows' => $rows, 'error' => 'Exceeded maximum pagination limit while fetching data_widgets_rel.'];
}

/**
 * Dynamically resolve default sidebar IDs from cached/API metadata (no hardcoded IDs).
 */
function sm_get_default_sidebar_ids(?PDO $pdo = null): array
{
    static $cachedIds = null;
    if ($cachedIds !== null) {
        return $cachedIds;
    }
    $defaults = sm_load_json(SM_DEFAULTS_CACHE_FILE);
    if (empty($defaults) && $pdo instanceof PDO) {
        $defaults = sm_get_default_sidebars($pdo);
    }
    $ids = [];
    if (is_array($defaults)) {
        foreach ($defaults as $d) {
            $id = (int)($d['sidebar_id'] ?? 0);
            if ($id > 0 && !empty($d['is_default'])) {
                $ids[] = $id;
            }
        }
    }
    $cachedIds = array_values(array_unique($ids));
    return $cachedIds;
}

/**
 * Check whether a remote data_widgets_rel row is owned by the given custom sidebar ID.
 * Protects default sidebars (resolved dynamically from metadata) and unrelated assignments.
 */
function sm_bd_rel_belongs_to_sidebar(array $relRow, int $remoteSidebarId, ?PDO $pdo = null): bool
{
    if ($remoteSidebarId <= 0) {
        return false;
    }
    $defaultIds = sm_get_default_sidebar_ids($pdo);
    if (in_array($remoteSidebarId, $defaultIds, true)) {
        return false;
    }
    $rDataId = trim((string)($relRow['data_id'] ?? ''));
    $rSidebarId = (int)($relRow['sidebar_id'] ?? 0);

    // Canonical Main BD custom sidebar placement: sidebar_id = 0, data_id = <remoteSidebarId>
    if ($rSidebarId === 0 && $rDataId === (string)$remoteSidebarId) {
        return true;
    }
    // Legacy fallback if any row was previously written with sidebar_id = <remoteSidebarId> and empty data_id
    if ($rSidebarId === $remoteSidebarId && $rDataId === '') {
        return true;
    }
    return false;
}

/**
 * Sync custom sidebars and their widget placements from Main BD into local MySQL.
 */
function sm_sync_from_bd(PDO $pdo): array
{
    if (!function_exists('callBdApi') || empty(BD_API_KEY)) {
        return ['status' => 'error', 'message' => 'BD_API_KEY is not configured.'];
    }

    $syncMap = sm_load_sync_map();
    $remoteSidebars = [];
    for ($page = 1; $page <= 20; $page++) {
        $res = callBdApi('sidebars/get', 'GET', ['page' => $page, 'limit' => 25], 8);
        if (($res['status'] ?? '') !== 'success' || !is_array($res['message'] ?? null)) {
            return ['status' => 'error', 'message' => (string)($res['message'] ?? 'Failed to fetch sidebars from Main BD.')];
        }
        foreach ($res['message'] as $row) {
            $remoteSidebars[] = $row;
        }
        $totalPages = max(1, (int)($res['total_pages'] ?? 1));
        if ($page >= $totalPages) {
            break;
        }
    }

    // Fetch all data_widgets_rel records with complete pagination before mutating local widget rows
    $relFetch = sm_fetch_all_bd_widget_rels(25, 50);
    if (!$relFetch['complete']) {
        return [
            'status'  => 'error',
            'message' => 'Aborted sync: incomplete data_widgets_rel response from Main BD (' . $relFetch['error'] . ').',
        ];
    }
    $allRemoteRels = $relFetch['rows'];

    $inserted = 0;
    $updated = 0;
    $widgetsSynced = 0;
    $conflicts = [];
    $seenRemoteIds = [];

    foreach ($remoteSidebars as $row) {
        if (!empty($row['is_default'])) {
            continue;
        }
        $remoteId = (int)($row['sidebar_id'] ?? 0);
        if ($remoteId <= 0) {
            continue;
        }
        $seenRemoteIds[] = $remoteId;

        $name = trim((string)($row['name'] ?? ''));
        $desc = (string)($row['desc'] ?? '');
        $active = (int)($row['active'] ?? 0); // BD sidebars: 0 = Enabled, 1 = Disabled
        $separator = (string)($row['separator'] ?? '');
        $css = (string)($row['css'] ?? '');
        $script = (string)($row['script'] ?? '');
        $dateUpdated = (string)($row['date_updated'] ?? date('YmdHis'));
        $updatedBy = (string)($row['updated_by'] ?? '');
        $shortCode = (string)($row['short_code'] ?? '');
        $type = (string)($row['type'] ?? 'Left');
        $divId = (string)($row['div_id'] ?? '');
        $divClass = (string)($row['div_class'] ?? '');
        $revTs = (string)($row['revision_timestamp'] ?? date('Y-m-d H:i:s'));

        // Resolve local sidebar_id from sync map or existing local row
        $localId = (int)($syncMap['sidebars'][(string)$remoteId] ?? 0);
        if ($localId <= 0) {
            $chk = $pdo->prepare("SELECT sidebar_id FROM sidebars WHERE sidebar_id = ? LIMIT 1");
            $chk->execute([$remoteId]);
            $found = $chk->fetchColumn();
            if ($found) {
                $localId = (int)$found;
            }
        }

        // Preserve unsynchronized local changes if marked pending
        if ($localId > 0 && !empty($syncMap['pending'][(string)$localId])) {
            $conflicts[] = [
                'local_sidebar_id'  => $localId,
                'remote_sidebar_id' => $remoteId,
                'name'              => $name,
                'reason'            => 'Pending unsynchronized local changes preserved.',
            ];
            continue;
        }

        if ($localId > 0) {
            $stUpd = $pdo->prepare("UPDATE sidebars SET `name` = ?, `desc` = ?, `active` = ?, `separator` = ?, `css` = ?, `script` = ?, `date_updated` = ?, `updated_by` = ?, `short_code` = ?, `type` = ?, `div_id` = ?, `div_class` = ?, `revision_timestamp` = ? WHERE sidebar_id = ?");
            $stUpd->execute([$name, $desc, $active, $separator, $css, $script, $dateUpdated, $updatedBy, $shortCode, $type, $divId, $divClass, $revTs, $localId]);
            $updated++;
        } else {
            $stIns = $pdo->prepare("INSERT INTO sidebars (`sidebar_id`, `name`, `desc`, `active`, `separator`, `css`, `script`, `date_updated`, `updated_by`, `short_code`, `type`, `div_id`, `div_class`, `revision_timestamp`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stIns->execute([$remoteId, $name, $desc, $active, $separator, $css, $script, $dateUpdated, $updatedBy, $shortCode, $type, $divId, $divClass, $revTs]);
            $localId = (int)$pdo->lastInsertId();
            if ($localId <= 0) {
                $localId = $remoteId;
            }
            $inserted++;
        }
        $syncMap['sidebars'][(string)$remoteId] = $localId;

        // Collect remote widget placements owned by this remote sidebar ID
        $remoteWidgets = [];
        foreach ($allRemoteRels as $relRow) {
            if (sm_bd_rel_belongs_to_sidebar($relRow, $remoteId)) {
                $remoteWidgets[] = $relRow;
            }
        }
        usort($remoteWidgets, static function (array $a, array $b): int {
            $cmp = ((int)($a['display_order'] ?? 0)) <=> ((int)($b['display_order'] ?? 0));
            return $cmp !== 0 ? $cmp : (((int)($a['rel_id'] ?? 0)) <=> ((int)($b['rel_id'] ?? 0)));
        });

        // Replace local widget placements for this custom sidebar (never touches sidebar_id = 0 default sidebars)
        $pdo->prepare("DELETE FROM data_widgets_rel WHERE sidebar_id = ?")->execute([$localId]);
        $stRelIns = $pdo->prepare("INSERT INTO data_widgets_rel (widget_id, data_id, page_type, active, display_order, date_updated, updated_by, sidebar_id, website_id) VALUES (?, '', ?, ?, ?, ?, ?, ?, ?)");

        $mappedRelIds = [];
        $seenKeys = [];
        $fallbackOrder = 1;
        foreach ($remoteWidgets as $rw) {
            $wName = trim((string)($rw['widget_id'] ?? ''));
            if ($wName === '') {
                continue;
            }
            $dOrder = (int)($rw['display_order'] ?? $fallbackOrder);
            $wActive = isset($rw['active']) ? (int)$rw['active'] : 1;
            $dedupKey = strtolower($wName) . '|' . $dOrder;
            if (isset($seenKeys[$dedupKey])) {
                continue;
            }
            $seenKeys[$dedupKey] = true;

            $wPageType = (string)($rw['page_type'] ?? '');
            $wUpdated = (string)($rw['date_updated'] ?? date('YmdHis'));
            $wUpdatedBy = (string)($rw['updated_by'] ?? 'sync');
            $stRelIns->execute([$wName, $wPageType, $wActive, $dOrder, $wUpdated, $wUpdatedBy, $localId, (int)BD_WEBSITE_ID]);

            $rRelId = (int)($rw['rel_id'] ?? 0);
            if ($rRelId > 0) {
                $mappedRelIds[] = $rRelId;
            }
            $widgetsSynced++;
            $fallbackOrder++;
        }
        $syncMap['rel'][(string)$localId] = $mappedRelIds;
    }

    // Refresh defaults cache as well
    @unlink(SM_DEFAULTS_CACHE_FILE);
    sm_get_default_sidebars($pdo);
    sm_save_sync_map($syncMap);

    return [
        'status'    => 'success',
        'message'   => "Synchronized sidebars from Main BD ({$inserted} added, {$updated} updated, {$widgetsSynced} widget placements synced).",
        'conflicts' => $conflicts,
        'stats'     => [
            'inserted'       => $inserted,
            'updated'        => $updated,
            'widgets_synced' => $widgetsSynced,
            'total'          => count($seenRemoteIds),
        ],
    ];
}

/**
 * Sync local widget placements for a custom sidebar to Main BD via data_widgets_rel API.
 * Reconciles stale sync map IDs and verifies remote sidebar ownership before deleting.
 */
function sm_sync_widgets_to_bd(PDO $pdo, int $localSidebarId, int $remoteSidebarId, array &$syncMap): array
{
    $errors = [];
    if (!function_exists('callBdApi') || empty(BD_API_KEY) || $remoteSidebarId <= 0) {
        return ['BD_API_KEY is not configured or remote sidebar ID is invalid.'];
    }

    // 1. Fetch actual remote data_widgets_rel records to verify ownership & reconcile stale map IDs
    $relFetch = sm_fetch_all_bd_widget_rels(25, 50);
    if (!$relFetch['complete']) {
        return ['Incomplete data_widgets_rel response from Main BD: ' . $relFetch['error']];
    }

    $verifiedRemoteRelIds = [];
    foreach ($relFetch['rows'] as $rRow) {
        if (sm_bd_rel_belongs_to_sidebar($rRow, $remoteSidebarId)) {
            $rid = (int)($rRow['rel_id'] ?? 0);
            if ($rid > 0) {
                $verifiedRemoteRelIds[$rid] = true;
            }
        }
    }

    // Also inspect mapped rel_ids, keeping only those verified to exist and belong to this remoteSidebarId
    $existingRelMap = $syncMap['rel'][(string)$localSidebarId] ?? [];
    $idsToDelete = array_keys($verifiedRemoteRelIds);
    if (is_array($existingRelMap)) {
        foreach ($existingRelMap as $oldRemoteRelId) {
            $oldId = (int)$oldRemoteRelId;
            if ($oldId > 0 && isset($verifiedRemoteRelIds[$oldId]) && !in_array($oldId, $idsToDelete, true)) {
                $idsToDelete[] = $oldId;
            }
        }
    }

    foreach ($idsToDelete as $delId) {
        $delRes = callBdApi('data_widgets_rel/delete', 'DELETE', ['rel_id' => $delId], 6);
        if (($delRes['status'] ?? '') !== 'success') {
            $errors[] = 'Failed to delete remote widget placement #' . $delId . ': ' . (string)($delRes['message'] ?? 'Unknown error');
        }
    }
    if (!empty($errors)) {
        return $errors;
    }

    // 2. Create canonical Main BD placements (sidebar_id = 0, data_id = remoteSidebarId)
    $newRemoteRelIds = [];
    $st = $pdo->prepare("SELECT rel_id, widget_id, display_order, active FROM data_widgets_rel WHERE sidebar_id = ? ORDER BY display_order ASC, rel_id ASC");
    $st->execute([$localSidebarId]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $seenWidgets = [];
    foreach ($rows as $row) {
        $wName = trim((string)($row['widget_id'] ?? ''));
        $dOrder = (int)($row['display_order'] ?? 1);
        $wActive = isset($row['active']) ? (int)$row['active'] : 1;
        if ($wName === '') {
            continue;
        }
        $dedupKey = strtolower($wName) . '|' . $dOrder;
        if (isset($seenWidgets[$dedupKey])) {
            continue;
        }
        $seenWidgets[$dedupKey] = true;

        $payload = [
            'widget_id'     => $wName,
            'data_id'       => (string)$remoteSidebarId,
            'sidebar_id'    => 0,
            'display_order' => $dOrder,
            'active'        => $wActive,
            'website_id'    => (int)BD_WEBSITE_ID,
        ];
        $res = callBdApi('data_widgets_rel/create', 'POST', $payload, 6);
        if (($res['status'] ?? '') === 'success') {
            $createdRelId = (int)($res['message']['rel_id'] ?? $res['message']['id'] ?? 0);
            if ($createdRelId > 0) {
                $newRemoteRelIds[] = $createdRelId;
            }
        } else {
            $errors[] = 'Failed to sync widget "' . $wName . '": ' . (string)($res['message'] ?? 'Unknown error');
        }
    }

    $syncMap['rel'][(string)$localSidebarId] = $newRemoteRelIds;
    return $errors;
}

/**
 * Get widgets assigned to a custom or default sidebar.
 */
function sm_get_sidebar_widgets(PDO $pdo, int $sidebarId, bool $isDefault): array
{
    if ($isDefault) {
        $st = $pdo->prepare("SELECT rel_id, widget_id, display_order FROM data_widgets_rel WHERE data_id = ? AND sidebar_id = 0 AND active = 1 ORDER BY display_order ASC, rel_id ASC");
        $st->execute([(string)$sidebarId]);
    } else {
        $st = $pdo->prepare("SELECT rel_id, widget_id, display_order FROM data_widgets_rel WHERE sidebar_id = ? AND active = 1 ORDER BY display_order ASC, rel_id ASC");
        $st->execute([$sidebarId]);
    }
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    // Look up widget_id in data_widgets for Edit Widget links
    $wLookup = [];
    try {
        $stW = $pdo->query("SELECT widget_id, widget_name FROM data_widgets");
        foreach ($stW->fetchAll(PDO::FETCH_ASSOC) as $wr) {
            $wLookup[strtolower(trim((string)$wr['widget_name']))] = (int)$wr['widget_id'];
        }
    } catch (\Throwable $e) {}

    $items = [];
    foreach ($rows as $r) {
        $wName = trim((string)$r['widget_id']);
        $items[] = [
            'rel_id'        => (int)$r['rel_id'],
            'widget_name'   => $wName,
            'widget_db_id'  => $wLookup[strtolower($wName)] ?? 0,
            'display_order' => (int)$r['display_order'],
            'short_code'    => '[widget=' . $wName . ']',
        ];
    }
    return $items;
}

$pdo = getDbConnection();
if (!$pdo) {
    sm_json_response(['status' => 'error', 'message' => 'Database connection failed.'], 500);
}

$action = strtolower(trim((string)($_GET['action'] ?? $_POST['action'] ?? 'list')));

if ($action === 'sync_from_bd') {
    sm_json_response(sm_sync_from_bd($pdo));
}

if ($action === 'list') {
    // Auto-seed from Main BD on first load if local sidebars table is empty
    $localCount = (int)$pdo->query("SELECT COUNT(*) FROM sidebars")->fetchColumn();
    if ($localCount === 0) {
        sm_sync_from_bd($pdo);
    }

    $statusFilter = strtolower(trim((string)($_GET['status'] ?? '')));
    $search = trim((string)($_GET['search'] ?? ''));
    $dateField = strtolower(trim((string)($_GET['date_field'] ?? 'updated')));
    $dateFrom = trim((string)($_GET['date_from'] ?? ''));
    $dateTo = trim((string)($_GET['date_to'] ?? ''));
    $sortBy = strtolower(trim((string)($_GET['sort'] ?? 'id_desc')));

    $rows = $pdo->query("SELECT * FROM sidebars ORDER BY sidebar_id DESC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $syncMap = sm_load_sync_map();
    $localToRemote = array_flip($syncMap['sidebars']);

    $customList = [];
    foreach ($rows as $r) {
        $sid = (int)$r['sidebar_id'];
        // BD sidebars convention: active = 0 means Enabled, active = 1 means Disabled
        $isEnabled = ((int)$r['active'] === 0);
        $statusLabel = $isEnabled ? 'enabled' : 'disabled';

        if ($statusFilter === 'enabled' && !$isEnabled) {
            continue;
        }
        if ($statusFilter === 'disabled' && $isEnabled) {
            continue;
        }

        $name = (string)$r['name'];
        $shortcode = '[sidebar=' . $name . ']';
        if ($search !== '') {
            if (stripos($name, $search) === false && stripos($shortcode, $search) === false && (string)$sid !== $search) {
                continue;
            }
        }

        $createdFmt = sm_format_bd_date((string)$r['date_updated'], (string)$r['revision_timestamp']);
        $updatedFmt = sm_format_bd_date((string)$r['date_updated'], (string)$r['revision_timestamp']);
        $targetIso = ($dateField === 'created') ? $createdFmt['iso'] : $updatedFmt['iso'];
        if ($dateFrom !== '' && $targetIso !== '' && $targetIso < $dateFrom) {
            continue;
        }
        if ($dateTo !== '' && $targetIso !== '' && $targetIso > $dateTo) {
            continue;
        }

        $customList[] = [
            'sidebar_id'       => $sid,
            'remote_id'        => (int)($localToRemote[$sid] ?? $sid),
            'name'             => $name,
            'short_code'       => $shortcode,
            'active'           => (int)$r['active'],
            'status'           => $statusLabel,
            'type'             => (string)($r['type'] ?: 'Left'),
            'created_date'     => $createdFmt['date'],
            'created_time'     => $createdFmt['time'],
            'updated_date'     => $updatedFmt['date'],
            'updated_time'     => $updatedFmt['time'],
            'updated_raw'      => (string)($r['date_updated'] ?: $r['revision_timestamp']),
        ];
    }

    usort($customList, static function (array $a, array $b) use ($sortBy): int {
        return match ($sortBy) {
            'id_asc'       => $a['sidebar_id'] <=> $b['sidebar_id'],
            'name_asc'     => strcasecmp($a['name'], $b['name']),
            'name_desc'    => strcasecmp($b['name'], $a['name']),
            'status_asc'   => strcmp($a['status'], $b['status']),
            'status_desc'  => strcmp($b['status'], $a['status']),
            'updated_asc'  => strcmp($a['updated_raw'], $b['updated_raw']),
            'updated_desc' => strcmp($b['updated_raw'], $a['updated_raw']),
            default        => $b['sidebar_id'] <=> $a['sidebar_id'],
        };
    });

    $defaults = sm_get_default_sidebars($pdo);
    $customNames = array_map(static fn($c) => strtolower(trim($c['name'])), $rows);
    foreach ($defaults as &$d) {
        $d['has_custom_override'] = in_array(strtolower(trim((string)$d['name'])), $customNames, true);
    }
    unset($d);

    sm_json_response([
        'status'           => 'success',
        'custom_sidebars'  => $customList,
        'default_sidebars' => $defaults,
    ]);
}

if ($action === 'get_sidebar') {
    $sidebarId = (int)($_GET['sidebar_id'] ?? 0);
    $isCustomize = !empty($_GET['isCustomize']);
    if ($sidebarId <= 0) {
        sm_json_response(['status' => 'error', 'message' => 'Invalid sidebar ID.'], 400);
    }

    // Load all available widgets dynamically from local data_widgets
    $allWidgets = [];
    try {
        $stW = $pdo->query("SELECT widget_id, widget_name, widget_type FROM data_widgets WHERE widget_name != '' ORDER BY widget_name ASC");
        $allWidgets = $stW->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (\Throwable $e) {}

    // Load all sidebars for Switch Sidebar dropdown
    $allCustom = $pdo->query("SELECT sidebar_id, name FROM sidebars ORDER BY sidebar_id ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $allDefault = sm_get_default_sidebars($pdo);

    if ($isCustomize) {
        $defTarget = null;
        foreach ($allDefault as $d) {
            if ((int)$d['sidebar_id'] === $sidebarId) {
                $defTarget = $d;
                break;
            }
        }
        if (!$defTarget) {
            sm_json_response(['status' => 'error', 'message' => 'Default sidebar not found.'], 404);
        }
        $widgets = sm_get_sidebar_widgets($pdo, $sidebarId, true);
        sm_json_response([
            'status'          => 'success',
            'is_default'      => true,
            'sidebar'         => $defTarget,
            'widgets'         => $widgets,
            'all_widgets'     => $allWidgets,
            'switch_custom'   => $allCustom,
            'switch_default'  => $allDefault,
        ]);
    } else {
        $st = $pdo->prepare("SELECT * FROM sidebars WHERE sidebar_id = ? LIMIT 1");
        $st->execute([$sidebarId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            sm_json_response(['status' => 'error', 'message' => 'Custom sidebar not found.'], 404);
        }
        $widgets = sm_get_sidebar_widgets($pdo, $sidebarId, false);
        sm_json_response([
            'status'          => 'success',
            'is_default'      => false,
            'sidebar'         => [
                'sidebar_id' => (int)$row['sidebar_id'],
                'name'       => (string)$row['name'],
                'short_code' => '[sidebar=' . $row['name'] . ']',
                'active'     => (int)$row['active'],
                'status'     => ((int)$row['active'] === 0) ? 'enabled' : 'disabled',
                'type'       => (string)($row['type'] ?: 'Left'),
                'desc'       => (string)$row['desc'],
            ],
            'widgets'         => $widgets,
            'all_widgets'     => $allWidgets,
            'switch_custom'   => $allCustom,
            'switch_default'  => $allDefault,
        ]);
    }
}

if ($action === 'render_preview') {
    $input = json_decode((string)file_get_contents('php://input'), true);
    $widgetNames = is_array($input['widgets'] ?? null) ? $input['widgets'] : [];
    if (!function_exists('bd_render_widget') && file_exists(__DIR__ . '/bd_template_helpers.php')) {
        require_once __DIR__ . '/bd_template_helpers.php';
    }
    $html = '';
    $sbLabels = function_exists('bd_get_website_labels') ? bd_get_website_labels() : [];
    $sbPrefix = function_exists('bd_get_site_base_path') ? rtrim((string)bd_get_site_base_path(), '/') : '';
    foreach ($widgetNames as $wn) {
        $wn = trim((string)$wn);
        if ($wn === '') continue;
        if (function_exists('bd_render_widget')) {
            $rendered = bd_render_widget($wn, []);
            if ($rendered !== '') {
                if (strpos($rendered, '%%%') !== false && !empty($sbLabels)) {
                    $rendered = preg_replace_callback(
                        '/%%%([a-zA-Z0-9_]+)%%%/',
                        static function (array $m) use ($sbLabels, $sbPrefix): string {
                            $key = $m[1];
                            if (isset($sbLabels[$key]) && $sbLabels[$key] !== '') {
                                $val = (string)$sbLabels[$key];
                                if ($key === 'default_signup_url' && strpos($val, '/') === 0 && $sbPrefix !== '' && strpos($val, $sbPrefix . '/') !== 0) {
                                    $val = $sbPrefix . $val;
                                }
                                return $val;
                            }
                            return $key === 'banner_ad_alt_txt' ? 'Banner Ad' : $m[0];
                        },
                        $rendered
                    );
                }
                if (strpos($rendered, 'fa-id-card-o') !== false) {
                    $rendered = str_replace('class="fa fa-id-card-o"', 'class="fa-regular fa-id-card"', $rendered);
                }
                $html .= '<div class="sm-prev-widget">' . $rendered . '</div>';
            } else {
                $html .= '<div class="sm-prev-placeholder"><strong>' . htmlspecialchars($wn, ENT_QUOTES, 'UTF-8') . '</strong><br><small>[widget=' . htmlspecialchars($wn, ENT_QUOTES, 'UTF-8') . ']</small></div>';
            }
        }
    }
    if ($html === '') {
        $html = '<div style="padding:36px 16px;text-align:center;color:#64748b;font-size:13px;">No widgets in this sidebar yet. Add widgets on the left to preview them here.</div>';
    }
    sm_json_response(['status' => 'success', 'html' => $html]);
}

// Mutating endpoints require POST + CSRF token
$body = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($body)) {
    $body = $_POST;
}
$csrf = (string)($body['csrf_token'] ?? '');
if ($csrf === '' || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $csrf)) {
    sm_json_response(['status' => 'error', 'message' => 'Invalid CSRF token.'], 403);
}

if ($action === 'create') {
    $name = trim((string)($body['name'] ?? ''));
    if ($name === '') {
        sm_json_response(['status' => 'error', 'message' => 'Sidebar nickname is required.'], 400);
    }

    $nowBd = date('YmdHis');
    $nowTs = date('Y-m-d H:i:s');
    $shortCode = '[sidebar=' . $name . ']';

    // 1. Create in Main BD via official API first so we confirm remote creation & get canonical ID
    $remoteId = 0;
    if (function_exists('callBdApi') && !empty(BD_API_KEY)) {
        $apiRes = callBdApi('sidebars/create', 'POST', [
            'name'         => $name,
            'active'       => 0,
            'type'         => 'Left',
            'short_code'   => $shortCode,
            'date_updated' => $nowBd,
        ], 8);
        if (($apiRes['status'] ?? '') !== 'success') {
            sm_json_response(['status' => 'error', 'message' => 'Main BD API error: ' . (string)($apiRes['message'] ?? 'Unable to create sidebar.')], 502);
        }
        $remoteId = (int)($apiRes['message']['sidebar_id'] ?? $apiRes['message']['id'] ?? 0);
    }

    // 2. Insert into local MySQL sidebars
    $stIns = $pdo->prepare("INSERT INTO sidebars (`name`, `desc`, `active`, `separator`, `css`, `script`, `date_updated`, `updated_by`, `short_code`, `type`, `div_id`, `div_class`, `revision_timestamp`) VALUES (?, '', 0, '', '', '', ?, 'admin', ?, 'Left', '', '', ?)");
    $stIns->execute([$name, $nowBd, $shortCode, $nowTs]);
    $localId = (int)$pdo->lastInsertId();

    $syncMap = sm_load_sync_map();
    if ($remoteId > 0) {
        $syncMap['sidebars'][(string)$remoteId] = $localId;
        sm_save_sync_map($syncMap);
    }

    sm_json_response([
        'status'     => 'success',
        'message'    => 'Sidebar created and synchronized with Main BD.',
        'sidebar_id' => $localId,
        'remote_id'  => $remoteId,
    ]);
}

if ($action === 'update') {
    $sidebarId = (int)($body['sidebar_id'] ?? 0);
    $isCustomize = !empty($body['is_customize']);
    $name = trim((string)($body['name'] ?? ''));
    $widgets = is_array($body['widgets'] ?? null) ? $body['widgets'] : [];
    $active = isset($body['active']) ? (int)$body['active'] : 0;
    $nowBd = date('YmdHis');
    $nowTs = date('Y-m-d H:i:s');
    $syncMap = sm_load_sync_map();

    if ($isCustomize) {
        // Customize Default Sidebar -> Create a new custom copy locally + in Main BD (never overwrite default)
        $defaults = sm_get_default_sidebars($pdo);
        $defName = '';
        foreach ($defaults as $d) {
            if ((int)$d['sidebar_id'] === $sidebarId) {
                $defName = (string)$d['name'];
                break;
            }
        }
        if ($defName === '') {
            sm_json_response(['status' => 'error', 'message' => 'Default sidebar not found.'], 404);
        }

        // Check if custom override already exists
        $stChk = $pdo->prepare("SELECT sidebar_id FROM sidebars WHERE LOWER(TRIM(name)) = LOWER(TRIM(?)) LIMIT 1");
        $stChk->execute([$defName]);
        $existingId = (int)($stChk->fetchColumn() ?: 0);

        if ($existingId > 0) {
            $sidebarId = $existingId;
            $name = $defName;
        } else {
            $remoteId = 0;
            if (function_exists('callBdApi') && !empty(BD_API_KEY)) {
                $apiRes = callBdApi('sidebars/create', 'POST', [
                    'name'         => $defName,
                    'active'       => 0,
                    'type'         => 'Left',
                    'short_code'   => '[sidebar=' . $defName . ']',
                    'date_updated' => $nowBd,
                ], 8);
                if (($apiRes['status'] ?? '') !== 'success') {
                    sm_json_response(['status' => 'error', 'message' => 'Main BD API error: ' . (string)($apiRes['message'] ?? 'Unable to create custom copy.')], 502);
                }
                $remoteId = (int)($apiRes['message']['sidebar_id'] ?? $apiRes['message']['id'] ?? 0);
            }
            $stIns = $pdo->prepare("INSERT INTO sidebars (`name`, `desc`, `active`, `separator`, `css`, `script`, `date_updated`, `updated_by`, `short_code`, `type`, `div_id`, `div_class`, `revision_timestamp`) VALUES (?, '', 0, '', '', '', ?, 'admin', ?, 'Left', '', '', ?)");
            $stIns->execute([$defName, $nowBd, '[sidebar=' . $defName . ']', $nowTs]);
            $sidebarId = (int)$pdo->lastInsertId();
            if ($remoteId > 0) {
                $syncMap['sidebars'][(string)$remoteId] = $sidebarId;
            }
            $name = $defName;
        }
    }

    if ($sidebarId <= 0 || $name === '') {
        sm_json_response(['status' => 'error', 'message' => 'Invalid sidebar data.'], 400);
    }

    // Update local sidebar record
    $stUpd = $pdo->prepare("UPDATE sidebars SET `name` = ?, `active` = ?, `short_code` = ?, `date_updated` = ?, `revision_timestamp` = ? WHERE sidebar_id = ?");
    $stUpd->execute([$name, $active, '[sidebar=' . $name . ']', $nowBd, $nowTs, $sidebarId]);

    // Replace widget placements in exact order (preventing duplicates)
    $pdo->prepare("DELETE FROM data_widgets_rel WHERE sidebar_id = ?")->execute([$sidebarId]);
    $stRelIns = $pdo->prepare("INSERT INTO data_widgets_rel (widget_id, data_id, page_type, active, display_order, date_updated, updated_by, sidebar_id, website_id) VALUES (?, '', '', ?, ?, ?, 'admin', ?, ?)");
    $order = 1;
    $seenWidgetKeys = [];
    foreach ($widgets as $wItem) {
        $wn = is_array($wItem) ? trim((string)($wItem['widget_name'] ?? $wItem['widget_id'] ?? '')) : trim((string)$wItem);
        $wAct = is_array($wItem) && isset($wItem['active']) ? (int)$wItem['active'] : 1;
        if ($wn === '') continue;
        $dedupKey = strtolower($wn) . '|' . $order;
        if (isset($seenWidgetKeys[$dedupKey])) continue;
        $seenWidgetKeys[$dedupKey] = true;
        $stRelIns->execute([$wn, $wAct, $order, $nowBd, $sidebarId, (int)BD_WEBSITE_ID]);
        $order++;
    }

    // Sync update + widget placements to Main BD
    $localToRemote = array_flip($syncMap['sidebars']);
    $remoteId = (int)($localToRemote[$sidebarId] ?? $sidebarId);
    if (!function_exists('callBdApi') || empty(BD_API_KEY) || $remoteId <= 0) {
        $syncMap['pending'][(string)$sidebarId] = true;
        sm_save_sync_map($syncMap);
        sm_json_response(['status' => 'error', 'message' => 'Saved locally, but Main BD API is not configured for synchronization.'], 502);
    }

    $apiUpd = callBdApi('sidebars/update', 'PUT', [
        'sidebar_id'   => $remoteId,
        'name'         => $name,
        'active'       => $active,
        'short_code'   => '[sidebar=' . $name . ']',
        'date_updated' => $nowBd,
    ], 8);
    if (($apiUpd['status'] ?? '') !== 'success') {
        $syncMap['pending'][(string)$sidebarId] = true;
        sm_save_sync_map($syncMap);
        sm_json_response(['status' => 'error', 'message' => 'Saved locally, but Main BD update failed: ' . (string)($apiUpd['message'] ?? 'Unknown error')], 502);
    }

    $relErrors = sm_sync_widgets_to_bd($pdo, $sidebarId, $remoteId, $syncMap);
    if (!empty($relErrors)) {
        $syncMap['pending'][(string)$sidebarId] = true;
        sm_save_sync_map($syncMap);
        sm_json_response([
            'status'  => 'error',
            'message' => 'Sidebar saved locally, but widget synchronization to Main BD failed: ' . implode('; ', $relErrors),
        ], 502);
    }

    unset($syncMap['pending'][(string)$sidebarId]);
    sm_save_sync_map($syncMap);

    sm_json_response([
        'status'     => 'success',
        'message'    => 'Changes saved and synchronized with Main BD.',
        'sidebar_id' => $sidebarId,
        'remote_id'  => $remoteId,
    ]);
}

if ($action === 'toggle_status') {
    $sidebarId = (int)($body['sidebar_id'] ?? 0);
    $st = $pdo->prepare("SELECT * FROM sidebars WHERE sidebar_id = ? LIMIT 1");
    $st->execute([$sidebarId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        sm_json_response(['status' => 'error', 'message' => 'Sidebar not found.'], 404);
    }
    $newActive = ((int)$row['active'] === 0) ? 1 : 0;
    $nowBd = date('YmdHis');
    $nowTs = date('Y-m-d H:i:s');
    $pdo->prepare("UPDATE sidebars SET `active` = ?, `date_updated` = ?, `revision_timestamp` = ? WHERE sidebar_id = ?")->execute([$newActive, $nowBd, $nowTs, $sidebarId]);

    $syncMap = sm_load_sync_map();
    $localToRemote = array_flip($syncMap['sidebars']);
    $remoteId = (int)($localToRemote[$sidebarId] ?? $sidebarId);
    if (!function_exists('callBdApi') || empty(BD_API_KEY) || $remoteId <= 0) {
        $syncMap['pending'][(string)$sidebarId] = true;
        sm_save_sync_map($syncMap);
        sm_json_response(['status' => 'error', 'message' => 'Status updated locally, but Main BD API is not configured.'], 502);
    }
    $apiUpd = callBdApi('sidebars/update', 'PUT', [
        'sidebar_id'   => $remoteId,
        'active'       => $newActive,
        'date_updated' => $nowBd,
    ], 6);
    if (($apiUpd['status'] ?? '') !== 'success') {
        $syncMap['pending'][(string)$sidebarId] = true;
        sm_save_sync_map($syncMap);
        sm_json_response(['status' => 'error', 'message' => 'Status updated locally, but Main BD sync failed: ' . (string)($apiUpd['message'] ?? 'Unknown error')], 502);
    }
    unset($syncMap['pending'][(string)$sidebarId]);
    sm_save_sync_map($syncMap);

    sm_json_response([
        'status'  => 'success',
        'message' => $newActive === 0 ? 'Sidebar enabled.' : 'Sidebar disabled.',
        'active'  => $newActive,
    ]);
}

if ($action === 'clone') {
    $sidebarId = (int)($body['sidebar_id'] ?? 0);
    $st = $pdo->prepare("SELECT * FROM sidebars WHERE sidebar_id = ? LIMIT 1");
    $st->execute([$sidebarId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        sm_json_response(['status' => 'error', 'message' => 'Sidebar not found.'], 404);
    }
    $newName = trim((string)$row['name']) . ' (Copy)';
    $nowBd = date('YmdHis');
    $nowTs = date('Y-m-d H:i:s');
    $syncMap = sm_load_sync_map();
    $remoteId = 0;

    if (function_exists('callBdApi') && !empty(BD_API_KEY)) {
        $apiRes = callBdApi('sidebars/create', 'POST', [
            'name'         => $newName,
            'active'       => (int)$row['active'],
            'type'         => (string)($row['type'] ?: 'Left'),
            'short_code'   => '[sidebar=' . $newName . ']',
            'date_updated' => $nowBd,
        ], 8);
        if (($apiRes['status'] ?? '') !== 'success') {
            sm_json_response(['status' => 'error', 'message' => 'Main BD clone failed: ' . (string)($apiRes['message'] ?? 'Unknown error')], 502);
        }
        $remoteId = (int)($apiRes['message']['sidebar_id'] ?? $apiRes['message']['id'] ?? 0);
    }

    $stIns = $pdo->prepare("INSERT INTO sidebars (`name`, `desc`, `active`, `separator`, `css`, `script`, `date_updated`, `updated_by`, `short_code`, `type`, `div_id`, `div_class`, `revision_timestamp`) VALUES (?, ?, ?, ?, ?, ?, ?, 'admin', ?, ?, ?, ?, ?)");
    $stIns->execute([$newName, $row['desc'], $row['active'], $row['separator'], $row['css'], $row['script'], $nowBd, '[sidebar=' . $newName . ']', $row['type'], $row['div_id'], $row['div_class'], $nowTs]);
    $newLocalId = (int)$pdo->lastInsertId();

    $stW = $pdo->prepare("SELECT widget_id, display_order, active FROM data_widgets_rel WHERE sidebar_id = ? ORDER BY display_order ASC, rel_id ASC");
    $stW->execute([$sidebarId]);
    $stRelIns = $pdo->prepare("INSERT INTO data_widgets_rel (widget_id, data_id, page_type, active, display_order, date_updated, updated_by, sidebar_id, website_id) VALUES (?, '', '', ?, ?, ?, 'admin', ?, ?)");
    foreach ($stW->fetchAll(PDO::FETCH_ASSOC) as $wr) {
        $stRelIns->execute([$wr['widget_id'], (int)$wr['active'], (int)$wr['display_order'], $nowBd, $newLocalId, (int)BD_WEBSITE_ID]);
    }

    if ($remoteId > 0) {
        $syncMap['sidebars'][(string)$remoteId] = $newLocalId;
        $relErrors = sm_sync_widgets_to_bd($pdo, $newLocalId, $remoteId, $syncMap);
        if (!empty($relErrors)) {
            $syncMap['pending'][(string)$newLocalId] = true;
            sm_save_sync_map($syncMap);
            sm_json_response([
                'status'     => 'error',
                'message'    => 'Sidebar cloned locally, but widget sync to Main BD failed: ' . implode('; ', $relErrors),
                'sidebar_id' => $newLocalId,
            ], 502);
        }
        sm_save_sync_map($syncMap);
    }

    sm_json_response(['status' => 'success', 'message' => 'Sidebar cloned.', 'sidebar_id' => $newLocalId]);
}

if ($action === 'save_history') {
    $sidebarId = (int)($body['sidebar_id'] ?? 0);
    $st = $pdo->prepare("SELECT * FROM sidebars WHERE sidebar_id = ? LIMIT 1");
    $st->execute([$sidebarId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        sm_json_response(['status' => 'error', 'message' => 'Sidebar not found.'], 404);
    }
    $history = sm_load_json(SM_HISTORY_FILE);
    $widgets = sm_get_sidebar_widgets($pdo, $sidebarId, false);
    $history[(string)$sidebarId][] = [
        'saved_at' => date('Y-m-d H:i:s'),
        'name'     => $row['name'],
        'active'   => (int)$row['active'],
        'widgets'  => array_column($widgets, 'widget_name'),
    ];
    sm_save_json(SM_HISTORY_FILE, $history);
    sm_json_response(['status' => 'success', 'message' => 'Sidebar snapshot saved to history.']);
}

if ($action === 'delete') {
    $sidebarId = (int)($body['sidebar_id'] ?? 0);
    if ($sidebarId <= 0) {
        sm_json_response(['status' => 'error', 'message' => 'Invalid sidebar ID.'], 400);
    }
    $syncMap = sm_load_sync_map();
    $localToRemote = array_flip($syncMap['sidebars']);
    $remoteId = (int)($localToRemote[$sidebarId] ?? $sidebarId);

    if (function_exists('callBdApi') && !empty(BD_API_KEY) && $remoteId > 0) {
        $relFetch = sm_fetch_all_bd_widget_rels(25, 50);
        if (!$relFetch['complete']) {
            sm_json_response(['status' => 'error', 'message' => 'Aborted delete: could not verify remote widget relationships (' . $relFetch['error'] . ').'], 502);
        }
        foreach ($relFetch['rows'] as $rRow) {
            if (sm_bd_rel_belongs_to_sidebar($rRow, $remoteId)) {
                $oldRelId = (int)($rRow['rel_id'] ?? 0);
                if ($oldRelId > 0) {
                    $delRelRes = callBdApi('data_widgets_rel/delete', 'DELETE', ['rel_id' => $oldRelId], 6);
                    if (($delRelRes['status'] ?? '') !== 'success') {
                        sm_json_response(['status' => 'error', 'message' => 'Failed to delete remote widget placement #' . $oldRelId . ': ' . (string)($delRelRes['message'] ?? 'Unknown error')], 502);
                    }
                }
            }
        }
        $delRes = callBdApi('sidebars/delete', 'DELETE', ['sidebar_id' => $remoteId], 8);
        if (($delRes['status'] ?? '') !== 'success') {
            sm_json_response(['status' => 'error', 'message' => 'Main BD delete failed: ' . (string)($delRes['message'] ?? 'Unknown error')], 502);
        }
        unset($syncMap['sidebars'][(string)$remoteId]);
    }
    unset($syncMap['rel'][(string)$sidebarId], $syncMap['pending'][(string)$sidebarId]);
    sm_save_sync_map($syncMap);

    $pdo->prepare("DELETE FROM data_widgets_rel WHERE sidebar_id = ?")->execute([$sidebarId]);
    $pdo->prepare("DELETE FROM sidebars WHERE sidebar_id = ?")->execute([$sidebarId]);

    sm_json_response(['status' => 'success', 'message' => 'Sidebar deleted from localhost and Main BD.']);
}

sm_json_response(['status' => 'error', 'message' => 'Unsupported action.'], 400);
