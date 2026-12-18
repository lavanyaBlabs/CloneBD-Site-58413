<?php
// api-webpages.php - Web Page Builder Backend API & Two-Way Synchronization Engine (Local MySQL <-> Main BD API v2)
declare(strict_types=1);

ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);

require_once __DIR__ . '/config.php';
requireAdminSession(true);

header('Content-Type: application/json; charset=utf-8');

const WP_SYNC_MAP_FILE = __DIR__ . '/data/webpage_sync_map.json';
const WP_EXTRA_SETTINGS_FILE = __DIR__ . '/data/webpage_extra_settings.json';
const WP_SYNC_LOG_FILE = __DIR__ . '/data/webpage_sync.log';

/**
 * Send clean JSON response and exit.
 */
function wp_json_response(array $payload, int $statusCode = 200): void
{
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Append a non-sensitive diagnostic line to the sync log.
 */
function wp_log_sync(string $message): void
{
    $dir = dirname(WP_SYNC_LOG_FILE);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    @file_put_contents(WP_SYNC_LOG_FILE, $line, FILE_APPEND | LOCK_EX);
}

/**
 * Load JSON file safely.
 */
function wp_load_json_file(string $path): array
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

/**
 * Save JSON file atomically.
 */
function wp_save_json_file(string $path, array $data): bool
{
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return @file_put_contents($path, $json, LOCK_EX) !== false;
}

/**
 * Extra BD fields stored in webpage_extra_settings.json (since local list_seo does not have these columns).
 */
function wp_extra_field_keys(): array
{
    return [
        'enable_hero_section',
        'h1_font_size',
        'h2_font_size',
        'h1_font_weight',
        'h2_font_weight',
        'h1_font_color',
        'h2_font_color',
        'hero_alignment',
        'hero_column_width',
        'hero_top_padding',
        'hero_bottom_padding',
        'hero_section_content',
        'hero_hide_banner_ad',
        'hero_image',
        'hero_content_font_size',
        'hero_content_font_color',
        'hero_link_url',
        'hero_link_text',
        'hero_link_color',
        'hero_link_size',
        'private_page_select',
        'linked_post_type',
        'linked_post_category',
        'hero_content_overlay_color',
        'hero_content_overlay_opacity',
        'hero_background_image_size',
        'hero_link_target_blank',
        'sidebar_position_mobile',
        'disable_css_stylesheets',
        'disable_screenshot_preview',
        'search_engine_indexing',
        'click_enlarge_images',
        'hide_main_menu',
    ];
}

/**
 * Determine if a webpage is a protected system page.
 */
function wp_is_system_page(array $row): bool
{
    $seoId = (int)($row['seo_id'] ?? 0);
    $seoType = strtolower(trim((string)($row['seo_type'] ?? '')));
    if ($seoId === 1 || $seoType === 'home') {
        return true;
    }
    return in_array($seoType, ['coming_soon_page', 'unsubscribed', 'password_retrieval_page'], true);
}

/**
 * Map BD seo_type to human-readable label.
 */
function wp_get_page_type_label(string $seoType): string
{
    $map = [
        'home' => 'Home Page',
        'content' => 'Static Page',
        'search_results_all' => 'Post Search Results',
        'data_search_results' => 'Post Search Results',
        'profile_search_results' => 'Member Search Results',
        'custom_widget' => 'Custom Widget as Web Page',
        'password_retrieval_page' => 'Password Retrieval Page',
        'unsubscribed' => 'Unsubscribed Page',
        'coming_soon_page' => 'Coming Soon Page',
    ];
    return $map[$seoType] ?? ($seoType !== '' ? ucwords(str_replace('_', ' ', $seoType)) : 'Static Page');
}

/**
 * Format BD date_updated (YYYYMMDDHHMMSS) to DD/MM/YYYY for listing table.
 */
function wp_format_date_short(?string $raw): string
{
    $raw = trim((string)$raw);
    if (preg_match('/^(\d{4})(\d{2})(\d{2})/', $raw, $m)) {
        return "{$m[3]}/{$m[2]}/{$m[1]}";
    }
    if ($raw !== '' && strtotime($raw) !== false) {
        return date('d/m/Y', strtotime($raw));
    }
    return '';
}

/**
 * Format BD date_updated (YYYYMMDDHHMMSS) to DD/MM/YYYY h:mm am/pm for Edit page.
 */
function wp_format_date_long(?string $raw): string
{
    $raw = trim((string)$raw);
    if (preg_match('/^(\d{4})(\d{2})(\d{2})(\d{2})(\d{2})(\d{2})$/', $raw, $m)) {
        $ts = mktime((int)$m[4], (int)$m[5], (int)$m[6], (int)$m[2], (int)$m[3], (int)$m[1]);
        return date('d/m/Y g:i a', $ts);
    }
    if ($raw !== '' && strtotime($raw) !== false) {
        return date('d/m/Y g:i a', strtotime($raw));
    }
    return '';
}

/**
 * Compare two YYYYMMDDHHMMSS timestamps (returns >0 if $a is newer than $b).
 */
function wp_compare_dates(?string $a, ?string $b): int
{
    $na = preg_replace('/\D/', '', (string)$a);
    $nb = preg_replace('/\D/', '', (string)$b);
    return strcmp(str_pad($na, 14, '0'), str_pad($nb, 14, '0'));
}

/**
 * List of columns in local `list_seo` table.
 */
function wp_local_columns(): array
{
    return [
        'master_id', 'seo_type', 'database', 'section', 'database_id', 'filename',
        'title', 'meta_keywords', 'meta_desc', 'seo_text', 'date_updated', 'updated_by',
        'facebook_title', 'facebook_desc', 'facebook_image', 'h1', 'h2', 'breadcrumb',
        'content_menu', 'nickname', 'content_order', 'content', 'content_footer',
        'content_active', 'show_form', 'form_name', 'content_images', 'content_css',
        'content_settings', 'menu_layout', 'hide_from_menu', 'hide_header_links',
        'hide_header', 'hide_footer', 'hide_top_right', 'org_template', 'content_group',
        'content_layout', 'content_head', 'content_sidebar', 'custom_html_placement',
        'allowed_products', 'content_footer_html'
    ];
}

/**
 * Upsert a BD API webpage record into local `list_seo` and update sync map & extra settings.
 */
function wp_upsert_local_from_bd(PDO $pdo, array $bdRow, array &$syncMap, array &$extraSettings, bool $forceOverwrite = false): string
{
    $remoteId = (int)($bdRow['seo_id'] ?? 0);
    if ($remoteId <= 0) {
        return 'skipped';
    }

    $filename = (string)($bdRow['filename'] ?? '');
    $remoteDate = (string)($bdRow['date_updated'] ?? '');

    // Find existing local record by sync map first, then by seo_id, then by non-empty filename
    $localId = 0;
    foreach ($syncMap as $lid => $meta) {
        if ((int)($meta['remote_id'] ?? 0) === $remoteId) {
            $localId = (int)$lid;
            break;
        }
    }

    if ($localId === 0) {
        $chk = $pdo->prepare("SELECT seo_id, date_updated FROM `list_seo` WHERE `seo_id` = ? LIMIT 1");
        $chk->execute([$remoteId]);
        $found = $chk->fetch(PDO::FETCH_ASSOC);
        if ($found) {
            $localId = (int)$found['seo_id'];
        } elseif ($filename !== '') {
            $chk2 = $pdo->prepare("SELECT seo_id, date_updated FROM `list_seo` WHERE `filename` = ? LIMIT 1");
            $chk2->execute([$filename]);
            $found2 = $chk2->fetch(PDO::FETCH_ASSOC);
            if ($found2) {
                $localId = (int)$found2['seo_id'];
            }
        }
    }

    $cols = wp_local_columns();
    $intCols = ['master_id', 'database_id', 'content_order', 'content_active', 'show_form', 'hide_from_menu', 'hide_header_links', 'hide_header', 'hide_footer', 'hide_top_right', 'org_template'];

    if ($localId > 0) {
        // Check conflict / timestamp comparison
        $curStmt = $pdo->prepare("SELECT date_updated FROM `list_seo` WHERE `seo_id` = ? LIMIT 1");
        $curStmt->execute([$localId]);
        $curRow = $curStmt->fetch(PDO::FETCH_ASSOC);
        $localDate = (string)($curRow['date_updated'] ?? '');
        $lastSyncedRemoteDate = (string)($syncMap[(string)$localId]['remote_date_updated'] ?? '');

        if (!$forceOverwrite && $localDate !== '' && $remoteDate !== '') {
            // If local was modified after last sync AND local is newer than remote, keep local to avoid silent overwrite
            $localNewerThanRemote = wp_compare_dates($localDate, $remoteDate) > 0;
            $remoteUnchangedSinceSync = ($lastSyncedRemoteDate !== '' && $lastSyncedRemoteDate === $remoteDate);
            if ($localNewerThanRemote && $remoteUnchangedSinceSync) {
                $syncMap[(string)$localId] = [
                    'local_id' => $localId,
                    'remote_id' => $remoteId,
                    'remote_date_updated' => $remoteDate,
                    'local_date_updated' => $localDate,
                    'last_synced_at' => date('Y-m-d H:i:s'),
                    'sync_status' => 'local_newer',
                ];
                return 'kept_local_newer';
            }
        }

        $sets = [];
        $vals = [];
        foreach ($cols as $c) {
            if (array_key_exists($c, $bdRow)) {
                $sets[] = "`$c` = ?";
                $vals[] = in_array($c, $intCols, true) ? (int)$bdRow[$c] : (string)($bdRow[$c] ?? '');
            }
        }
        if (!empty($sets)) {
            $vals[] = $localId;
            $sql = "UPDATE `list_seo` SET " . implode(', ', $sets) . " WHERE `seo_id` = ?";
            $pdo->prepare($sql)->execute($vals);
        }
        $action = 'updated';
    } else {
        // Insert new row; try preserving remote seo_id if available
        $idOccupied = (bool)$pdo->query("SELECT 1 FROM `list_seo` WHERE `seo_id` = " . $remoteId . " LIMIT 1")->fetchColumn();
        $insertCols = $idOccupied ? $cols : array_merge(['seo_id'], $cols);
        $placeholders = implode(', ', array_fill(0, count($insertCols), '?'));
        $vals = [];
        if (!$idOccupied) {
            $vals[] = $remoteId;
        }
        foreach ($cols as $c) {
            $val = $bdRow[$c] ?? (in_array($c, $intCols, true) ? 0 : '');
            $vals[] = in_array($c, $intCols, true) ? (int)$val : (string)$val;
        }
        $colSql = '`' . implode('`, `', $insertCols) . '`';
        $stmt = $pdo->prepare("INSERT INTO `list_seo` ($colSql) VALUES ($placeholders)");
        $stmt->execute($vals);
        $localId = $idOccupied ? (int)$pdo->lastInsertId() : $remoteId;
        $action = 'inserted';
    }

    // Store extra BD fields
    $extra = $extraSettings[(string)$localId] ?? [];
    foreach (wp_extra_field_keys() as $ek) {
        if (array_key_exists($ek, $bdRow)) {
            $extra[$ek] = $bdRow[$ek];
        }
    }
    $extraSettings[(string)$localId] = $extra;

    $syncMap[(string)$localId] = [
        'local_id' => $localId,
        'remote_id' => $remoteId,
        'remote_date_updated' => $remoteDate,
        'local_date_updated' => $remoteDate,
        'last_synced_at' => date('Y-m-d H:i:s'),
        'sync_status' => 'synced',
    ];

    return $action;
}

/**
 * Sync all webpages from Main BD API (`list_seo/get`) into local `list_seo`.
 */
function wp_sync_all_from_bd(PDO $pdo, bool $forceOverwrite = false): array
{
    $res = callBdApi('list_seo/get', 'GET', ['limit' => 250], 10);
    if (!is_array($res) || ($res['status'] ?? '') !== 'success' || !is_array($res['message'] ?? null)) {
        $err = $res['message'] ?? 'Failed to fetch webpages from Main BD API';
        wp_log_sync("BD->Local sync failed: " . (is_string($err) ? $err : json_encode($err)));
        return [
            'status' => 'error',
            'message' => is_string($err) ? $err : 'Main BD API returned an error',
            'http_code' => $res['_http_code'] ?? 0,
        ];
    }

    $syncMap = wp_load_json_file(WP_SYNC_MAP_FILE);
    $extraSettings = wp_load_json_file(WP_EXTRA_SETTINGS_FILE);

    $stats = ['total_remote' => count($res['message']), 'inserted' => 0, 'updated' => 0, 'kept_local_newer' => 0, 'skipped' => 0];
    foreach ($res['message'] as $bdRow) {
        if (!is_array($bdRow)) {
            continue;
        }
        $outcome = wp_upsert_local_from_bd($pdo, $bdRow, $syncMap, $extraSettings, $forceOverwrite);
        if (isset($stats[$outcome])) {
            $stats[$outcome]++;
        }
    }

    wp_save_json_file(WP_SYNC_MAP_FILE, $syncMap);
    wp_save_json_file(WP_EXTRA_SETTINGS_FILE, $extraSettings);
    wp_log_sync("BD->Local sync OK: " . json_encode($stats));

    return ['status' => 'success', 'stats' => $stats];
}

/**
 * Format a local `list_seo` row + extra settings + sync map for frontend JSON.
 */
function wp_format_row_for_ui(array $row, array $syncMap, array $extraSettings): array
{
    $localId = (int)$row['seo_id'];
    $extra = $extraSettings[(string)$localId] ?? [];
    $sync = $syncMap[(string)$localId] ?? [];
    $remoteId = (int)($sync['remote_id'] ?? $localId);
    $seoType = (string)($row['seo_type'] ?? 'content');
    $filename = (string)($row['filename'] ?? '');
    $nickname = trim((string)($row['nickname'] ?? ''));
    $title = trim((string)($row['title'] ?? ''));
    $h1 = trim((string)($row['h1'] ?? ''));

    // Display title in listing: nickname if set, else filename/slug, else h1/title
    $displayTitle = $nickname !== '' ? $nickname : ($filename !== '' ? $filename : ($h1 !== '' ? strip_tags($h1) : "Page #{$localId}"));
    $publicBase = rtrim(BD_PUBLIC_URL, '/');
    $liveUrl = $filename !== '' ? ($publicBase . '/' . ltrim($filename, '/')) : $publicBase . '/';
    $dateUpdated = (string)($row['date_updated'] ?? '');
    $thumbDate = preg_replace('/\D/', '', $dateUpdated) ?: date('YmdHis');

    $accessLevel = (string)($extra['private_page_select'] ?? '');
    if ($accessLevel === '' && trim((string)($row['allowed_products'] ?? '')) !== '') {
        $accessLevel = 'digital_products';
    }

    return array_merge($row, $extra, [
        'seo_id' => $localId,
        'remote_seo_id' => $remoteId,
        'display_title' => $displayTitle,
        'page_type_label' => wp_get_page_type_label($seoType),
        'is_system_page' => wp_is_system_page($row),
        'is_homepage' => ($localId === 1 || $seoType === 'home'),
        'last_update_short' => wp_format_date_short($dateUpdated),
        'last_update_long' => wp_format_date_long($dateUpdated),
        'live_url' => $liveUrl,
        'display_permalink' => preg_replace('#^https?://#i', '', $liveUrl),
        'thumbnail_url' => ($filename !== '' && empty($extra['disable_screenshot_preview']))
            ? 'https://bdthumbs.com/get/width/300/' . $liveUrl . '?date=' . $thumbDate
            : '',
        'access_level' => $accessLevel,
        'sync_status' => $sync['sync_status'] ?? 'unmapped',
        'last_synced_at' => $sync['last_synced_at'] ?? null,
    ]);
}

/**
 * Build BD API payload from validated input.
 */
function wp_build_bd_payload(array $input, bool $isCreate = false): array
{
    $fields = [
        'filename', 'seo_type', 'nickname', 'title', 'meta_keywords', 'meta_desc',
        'facebook_title', 'facebook_desc', 'facebook_image', 'h1', 'h2', 'breadcrumb',
        'content', 'content_css', 'content_head', 'content_footer_html', 'content_active',
        'content_layout', 'content_sidebar', 'menu_layout', 'hide_from_menu',
        'hide_header_links', 'hide_header', 'hide_footer', 'hide_top_right',
        'allowed_products', 'enable_hero_section', 'hero_alignment', 'hero_column_width',
        'hero_top_padding', 'hero_bottom_padding', 'hero_section_content', 'hero_hide_banner_ad',
        'hero_image', 'hero_content_font_size', 'hero_content_font_color', 'hero_link_url',
        'hero_link_text', 'hero_link_color', 'hero_link_size', 'private_page_select',
        'sidebar_position_mobile', 'disable_css_stylesheets',
    ];
    $payload = [];
    foreach ($fields as $f) {
        if (array_key_exists($f, $input)) {
            $payload[$f] = is_bool($input[$f]) ? ($input[$f] ? '1' : '0') : (string)$input[$f];
        }
    }
    if ($isCreate && empty($payload['seo_type'])) {
        $payload['seo_type'] = 'content';
    }
    if (!isset($payload['content_active'])) {
        $payload['content_active'] = '1';
    }
    return $payload;
}

// =========================================================================
// REQUEST ROUTER
// =========================================================================
$pdo = getDbConnection();
if (!$pdo) {
    wp_json_response(['status' => 'error', 'message' => 'Local database connection failed.'], 500);
}

$rawBody = file_get_contents('php://input');
$jsonBody = ($rawBody !== false && trim($rawBody) !== '') ? json_decode($rawBody, true) : null;
$input = is_array($jsonBody) ? $jsonBody : $_POST;
$action = strtolower(trim((string)($_GET['action'] ?? $input['action'] ?? 'list')));

// CSRF verification for state-changing requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, ['create', 'update', 'delete', 'bulk_delete'], true)) {
    $csrf = (string)($input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
        wp_json_response(['status' => 'error', 'message' => 'Invalid or missing CSRF security token.'], 403);
    }
}

try {
    switch ($action) {
        case 'sync_from_bd': {
            $force = !empty($_GET['force']) || !empty($input['force']);
            $syncRes = wp_sync_all_from_bd($pdo, $force);
            if ($syncRes['status'] !== 'success') {
                wp_json_response($syncRes, 502);
            }
            wp_json_response([
                'status' => 'success',
                'message' => 'Synchronized webpages from Main BD successfully.',
                'stats' => $syncRes['stats'],
            ]);
            break;
        }

        case 'list': {
            $syncMap = wp_load_json_file(WP_SYNC_MAP_FILE);
            // Auto-sync on first load if sync map is empty
            if (empty($syncMap) || !empty($_GET['sync'])) {
                wp_sync_all_from_bd($pdo, false);
                $syncMap = wp_load_json_file(WP_SYNC_MAP_FILE);
            }
            $extraSettings = wp_load_json_file(WP_EXTRA_SETTINGS_FILE);

            $rows = $pdo->query("SELECT * FROM `list_seo` ORDER BY `seo_id` ASC")->fetchAll(PDO::FETCH_ASSOC);
            $items = [];
            foreach ($rows as $r) {
                $items[] = wp_format_row_for_ui($r, $syncMap, $extraSettings);
            }

            // Filtering
            $q = mb_strtolower(trim((string)($_GET['q'] ?? '')));
            $access = trim((string)($_GET['access'] ?? ''));
            $type = trim((string)($_GET['type'] ?? ''));
            $sort = trim((string)($_GET['sort'] ?? 'id_asc'));

            $totalAll = count($items);
            $filtered = array_values(array_filter($items, static function ($item) use ($q, $access, $type) {
                if ($q !== '') {
                    $haystack = mb_strtolower(
                        ($item['display_title'] ?? '') . ' ' .
                        ($item['filename'] ?? '') . ' ' .
                        ($item['title'] ?? '') . ' ' .
                        ($item['seo_id'] ?? '')
                    );
                    if (mb_strpos($haystack, $q) === false) {
                        return false;
                    }
                }
                if ($access !== '') {
                    $itemAccess = (string)($item['access_level'] ?? '');
                    if ($access === 'public' && $itemAccess !== '' && $itemAccess !== 'public') {
                        return false;
                    } elseif ($access === 'members' && $itemAccess !== '1' && $itemAccess !== 'members') {
                        return false;
                    } elseif ($access === 'digital_products' && $itemAccess !== 'digital_products' && trim((string)($item['allowed_products'] ?? '')) === '') {
                        return false;
                    }
                }
                if ($type !== '') {
                    $st = (string)($item['seo_type'] ?? '');
                    if ($type === 'post_search' && !in_array($st, ['search_results_all', 'data_search_results'], true)) {
                        return false;
                    } elseif ($type !== 'post_search' && $st !== $type) {
                        return false;
                    }
                }
                return true;
            }));

            // Sorting
            usort($filtered, static function ($a, $b) use ($sort) {
                switch ($sort) {
                    case 'id_desc':
                        return (int)$b['seo_id'] <=> (int)$a['seo_id'];
                    case 'name_asc':
                        return strcasecmp((string)$a['display_title'], (string)$b['display_title']);
                    case 'name_desc':
                        return strcasecmp((string)$b['display_title'], (string)$a['display_title']);
                    case 'updated_asc':
                        return wp_compare_dates($a['date_updated'] ?? '', $b['date_updated'] ?? '');
                    case 'updated_desc':
                        return wp_compare_dates($b['date_updated'] ?? '', $a['date_updated'] ?? '');
                    case 'url_asc':
                        return strcasecmp((string)$a['filename'], (string)$b['filename']);
                    case 'url_desc':
                        return strcasecmp((string)$b['filename'], (string)$a['filename']);
                    case 'id_asc':
                    default:
                        return (int)$a['seo_id'] <=> (int)$b['seo_id'];
                }
            });

            wp_json_response([
                'status' => 'success',
                'total_all' => $totalAll,
                'total_filtered' => count($filtered),
                'items' => $filtered,
            ]);
            break;
        }

        case 'get': {
            $seoId = (int)($_GET['seo_id'] ?? 0);
            if ($seoId <= 0) {
                wp_json_response(['status' => 'error', 'message' => 'Missing seo_id'], 400);
            }
            $syncMap = wp_load_json_file(WP_SYNC_MAP_FILE);
            $extraSettings = wp_load_json_file(WP_EXTRA_SETTINGS_FILE);

            // Optionally refresh single record from BD
            if (!empty($_GET['sync'])) {
                $remoteId = (int)($syncMap[(string)$seoId]['remote_id'] ?? $seoId);
                $bdRes = callBdApi("list_seo/get/{$remoteId}", 'GET', [], 8);
                if (is_array($bdRes) && ($bdRes['status'] ?? '') === 'success' && !empty($bdRes['message'][0])) {
                    wp_upsert_local_from_bd($pdo, $bdRes['message'][0], $syncMap, $extraSettings, true);
                    wp_save_json_file(WP_SYNC_MAP_FILE, $syncMap);
                    wp_save_json_file(WP_EXTRA_SETTINGS_FILE, $extraSettings);
                }
            }

            $stmt = $pdo->prepare("SELECT * FROM `list_seo` WHERE `seo_id` = ? LIMIT 1");
            $stmt->execute([$seoId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                wp_json_response(['status' => 'error', 'message' => 'Webpage not found'], 404);
            }
            wp_json_response(['status' => 'success', 'item' => wp_format_row_for_ui($row, $syncMap, $extraSettings)]);
            break;
        }

        case 'create': {
            $filename = trim((string)($input['filename'] ?? ''), " \t\n\r\0\x0B/");
            if ($filename === '') {
                wp_json_response(['status' => 'error', 'message' => 'Page URL (filename) is required.'], 400);
            }
            // Prevent duplicate filename locally
            $dup = $pdo->prepare("SELECT seo_id FROM `list_seo` WHERE `filename` = ? LIMIT 1");
            $dup->execute([$filename]);
            if ($dup->fetchColumn()) {
                wp_json_response(['status' => 'error', 'message' => "A webpage with URL '/{$filename}' already exists."], 409);
            }

            $nowBd = date('YmdHis');
            $input['filename'] = $filename;
            $input['date_updated'] = $nowBd;
            if (empty($input['seo_type'])) {
                $input['seo_type'] = 'content';
            }

            // 1. Create in Main BD first or atomically with local DB
            $bdPayload = wp_build_bd_payload($input, true);
            $bdRes = callBdApi('list_seo/create', 'POST', $bdPayload, 10);

            if (!is_array($bdRes) || ($bdRes['status'] ?? '') !== 'success') {
                $errMsg = $bdRes['message'] ?? 'Main BD API failed to create webpage.';
                wp_log_sync("Local->BD create FAILED for /{$filename}: " . (is_string($errMsg) ? $errMsg : json_encode($errMsg)));
                wp_json_response([
                    'status' => 'error',
                    'message' => 'Synchronization failed: ' . (is_string($errMsg) ? $errMsg : json_encode($errMsg)),
                ], 502);
            }

            $remoteId = (int)($bdRes['message']['seo_id'] ?? $bdRes['seo_id'] ?? 0);
            // Confirm webpage exists in Main BD via GET
            $verifiedRow = null;
            if ($remoteId > 0) {
                $chk = callBdApi("list_seo/get/{$remoteId}", 'GET', [], 8);
                if (is_array($chk) && ($chk['status'] ?? '') === 'success' && !empty($chk['message'][0])) {
                    $verifiedRow = $chk['message'][0];
                }
            }
            if (!$verifiedRow) {
                // Fallback lookup by filename
                $allBd = callBdApi('list_seo/get', 'GET', ['limit' => 250], 8);
                if (is_array($allBd) && !empty($allBd['message'])) {
                    foreach ($allBd['message'] as $r) {
                        if (($r['filename'] ?? '') === $filename) {
                            $verifiedRow = $r;
                            $remoteId = (int)$r['seo_id'];
                            break;
                        }
                    }
                }
            }

            $syncMap = wp_load_json_file(WP_SYNC_MAP_FILE);
            $extraSettings = wp_load_json_file(WP_EXTRA_SETTINGS_FILE);
            $rowToSave = $verifiedRow ?: array_merge($input, ['seo_id' => $remoteId > 0 ? $remoteId : 0]);

            // Insert locally
            if ((int)($rowToSave['seo_id'] ?? 0) > 0) {
                wp_upsert_local_from_bd($pdo, $rowToSave, $syncMap, $extraSettings, true);
                $localId = (int)($rowToSave['seo_id']);
            } else {
                $cols = wp_local_columns();
                $intCols = ['master_id', 'database_id', 'content_order', 'content_active', 'show_form', 'hide_from_menu', 'hide_header_links', 'hide_header', 'hide_footer', 'hide_top_right', 'org_template'];
                $vals = [];
                foreach ($cols as $c) {
                    $v = $input[$c] ?? (in_array($c, $intCols, true) ? 0 : '');
                    $vals[] = in_array($c, $intCols, true) ? (int)$v : (string)$v;
                }
                $pdo->prepare("INSERT INTO `list_seo` (`" . implode('`, `', $cols) . "`) VALUES (" . implode(', ', array_fill(0, count($cols), '?')) . ")")->execute($vals);
                $localId = (int)$pdo->lastInsertId();
            }

            // Persist extra settings from input
            $extra = $extraSettings[(string)$localId] ?? [];
            foreach (wp_extra_field_keys() as $ek) {
                if (array_key_exists($ek, $input)) {
                    $extra[$ek] = $input[$ek];
                }
            }
            $extraSettings[(string)$localId] = $extra;
            wp_save_json_file(WP_SYNC_MAP_FILE, $syncMap);
            wp_save_json_file(WP_EXTRA_SETTINGS_FILE, $extraSettings);

            wp_log_sync("Local->BD create OK: local_id={$localId}, remote_id={$remoteId}, filename=/{$filename}");
            wp_json_response([
                'status' => 'success',
                'message' => 'Webpage created and verified in Main BD.',
                'seo_id' => $localId,
                'remote_seo_id' => $remoteId,
                'verified_in_bd' => (bool)$verifiedRow,
            ]);
            break;
        }

        case 'update': {
            $seoId = (int)($input['seo_id'] ?? 0);
            if ($seoId <= 0) {
                wp_json_response(['status' => 'error', 'message' => 'Missing seo_id.'], 400);
            }

            $stmt = $pdo->prepare("SELECT * FROM `list_seo` WHERE `seo_id` = ? LIMIT 1");
            $stmt->execute([$seoId]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                wp_json_response(['status' => 'error', 'message' => 'Webpage not found locally.'], 404);
            }

            // System page protections
            if ($seoId === 1 || ($existing['seo_type'] ?? '') === 'home') {
                $input['filename'] = $existing['filename']; // Homepage permalink cannot change
                unset($input['private_page_select']);
            }
            if (in_array($existing['seo_type'] ?? '', ['coming_soon_page', 'unsubscribed', 'password_retrieval_page'], true)) {
                $input['seo_type'] = $existing['seo_type'];
                unset($input['private_page_select']);
            }

            $nowBd = date('YmdHis');
            $input['date_updated'] = $nowBd;
            if (isset($input['filename'])) {
                $input['filename'] = trim((string)$input['filename'], " \t\n\r\0\x0B/");
            }

            $syncMap = wp_load_json_file(WP_SYNC_MAP_FILE);
            $extraSettings = wp_load_json_file(WP_EXTRA_SETTINGS_FILE);
            $remoteId = (int)($syncMap[(string)$seoId]['remote_id'] ?? $seoId);

            // 1. Update local DB
            $cols = wp_local_columns();
            $intCols = ['master_id', 'database_id', 'content_order', 'content_active', 'show_form', 'hide_from_menu', 'hide_header_links', 'hide_header', 'hide_footer', 'hide_top_right', 'org_template'];
            $sets = [];
            $vals = [];
            foreach ($cols as $c) {
                if (array_key_exists($c, $input)) {
                    $sets[] = "`$c` = ?";
                    $vals[] = in_array($c, $intCols, true) ? (int)$input[$c] : (string)$input[$c];
                }
            }
            if (!empty($sets)) {
                $vals[] = $seoId;
                $pdo->prepare("UPDATE `list_seo` SET " . implode(', ', $sets) . " WHERE `seo_id` = ?")->execute($vals);
            }

            $extra = $extraSettings[(string)$seoId] ?? [];
            foreach (wp_extra_field_keys() as $ek) {
                if (array_key_exists($ek, $input)) {
                    $extra[$ek] = $input[$ek];
                }
            }
            $extraSettings[(string)$seoId] = $extra;
            wp_save_json_file(WP_EXTRA_SETTINGS_FILE, $extraSettings);

            // 2. Push to Main BD API
            $bdPayload = wp_build_bd_payload($input, false);
            $bdPayload['seo_id'] = $remoteId;
            $bdRes = callBdApi('list_seo/update', 'PUT', $bdPayload, 10);

            if (!is_array($bdRes) || ($bdRes['status'] ?? '') !== 'success') {
                $errMsg = $bdRes['message'] ?? 'Main BD API update failed';
                $syncMap[(string)$seoId]['sync_status'] = 'sync_failed';
                $syncMap[(string)$seoId]['last_error'] = is_string($errMsg) ? $errMsg : json_encode($errMsg);
                wp_save_json_file(WP_SYNC_MAP_FILE, $syncMap);
                wp_log_sync("Local->BD update FAILED for local_id={$seoId}, remote_id={$remoteId}: " . $syncMap[(string)$seoId]['last_error']);
                wp_json_response([
                    'status' => 'error',
                    'local_saved' => true,
                    'message' => 'Saved locally, but Main BD synchronization failed: ' . $syncMap[(string)$seoId]['last_error'],
                ], 502);
            }

            // 3. Verify in Main BD
            $chk = callBdApi("list_seo/get/{$remoteId}", 'GET', [], 8);
            $verified = (is_array($chk) && ($chk['status'] ?? '') === 'success' && !empty($chk['message'][0]));
            $remoteDate = $verified ? (string)($chk['message'][0]['date_updated'] ?? $nowBd) : $nowBd;

            $syncMap[(string)$seoId] = [
                'local_id' => $seoId,
                'remote_id' => $remoteId,
                'remote_date_updated' => $remoteDate,
                'local_date_updated' => $nowBd,
                'last_synced_at' => date('Y-m-d H:i:s'),
                'sync_status' => 'synced',
            ];
            wp_save_json_file(WP_SYNC_MAP_FILE, $syncMap);
            wp_log_sync("Local->BD update OK: local_id={$seoId}, remote_id={$remoteId}");

            wp_json_response([
                'status' => 'success',
                'message' => 'Changes saved locally and synchronized with Main BD.',
                'seo_id' => $seoId,
                'remote_seo_id' => $remoteId,
                'verified_in_bd' => $verified,
                'last_update_long' => wp_format_date_long($nowBd),
            ]);
            break;
        }

        case 'delete':
        case 'bulk_delete': {
            $ids = [];
            if ($action === 'delete') {
                $ids[] = (int)($input['seo_id'] ?? 0);
            } else {
                foreach ((array)($input['seo_ids'] ?? []) as $id) {
                    if ((int)$id > 0) {
                        $ids[] = (int)$id;
                    }
                }
            }
            $ids = array_values(array_unique(array_filter($ids)));
            if (empty($ids)) {
                wp_json_response(['status' => 'error', 'message' => 'No valid webpage IDs selected.'], 400);
            }

            $syncMap = wp_load_json_file(WP_SYNC_MAP_FILE);
            $extraSettings = wp_load_json_file(WP_EXTRA_SETTINGS_FILE);
            $deleted = [];
            $errors = [];

            foreach ($ids as $seoId) {
                $stmt = $pdo->prepare("SELECT seo_id, seo_type, filename FROM `list_seo` WHERE `seo_id` = ? LIMIT 1");
                $stmt->execute([$seoId]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$row) {
                    $errors[] = "Page #{$seoId} not found.";
                    continue;
                }
                if (wp_is_system_page($row)) {
                    $errors[] = "System page #{$seoId} cannot be deleted.";
                    continue;
                }

                $remoteId = (int)($syncMap[(string)$seoId]['remote_id'] ?? $seoId);
                $bdRes = callBdApi('list_seo/delete', 'DELETE', ['seo_id' => $remoteId], 8);
                if (!is_array($bdRes) || ($bdRes['status'] ?? '') !== 'success') {
                    $errMsg = $bdRes['message'] ?? 'BD API delete failed';
                    $errors[] = "Page #{$seoId}: " . (is_string($errMsg) ? $errMsg : json_encode($errMsg));
                    continue;
                }

                $pdo->prepare("DELETE FROM `list_seo` WHERE `seo_id` = ?")->execute([$seoId]);
                unset($syncMap[(string)$seoId], $extraSettings[(string)$seoId]);
                $deleted[] = $seoId;
                wp_log_sync("Delete OK: local_id={$seoId}, remote_id={$remoteId}");
            }

            wp_save_json_file(WP_SYNC_MAP_FILE, $syncMap);
            wp_save_json_file(WP_EXTRA_SETTINGS_FILE, $extraSettings);

            if (empty($deleted) && !empty($errors)) {
                wp_json_response(['status' => 'error', 'message' => implode(' ', $errors)], 400);
            }

            wp_json_response([
                'status' => 'success',
                'message' => count($deleted) . ' webpage(s) deleted from localhost and Main BD.',
                'deleted_ids' => $deleted,
                'warnings' => $errors,
            ]);
            break;
        }

        default:
            wp_json_response(['status' => 'error', 'message' => "Unknown action: {$action}"], 400);
    }
} catch (Throwable $e) {
    wp_log_sync("Exception in {$action}: " . $e->getMessage());
    wp_json_response(['status' => 'error', 'message' => 'Server error: ' . $e->getMessage()], 500);
}
