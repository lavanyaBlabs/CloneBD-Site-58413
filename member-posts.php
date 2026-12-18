<?php
// member-posts.php - Universal public search-results + detail pages for all 14 Brilliant Directories Post Types
// (/events, /properties, /articles, /classifieds, /coupons, /jobs, /photo-albums, /products, /videos, /blog, /discussions, /digital-products, /audio, /additional_locations)
// Rendered from templates captured from the live BD site (member-posts/tpl).
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/bd_template_helpers.php';
require_once __DIR__ . '/api-contact-form.php';

$rawType = trim((string)($_GET['type'] ?? 'events'), '/');
$slug = trim((string)($_GET['slug'] ?? ''), '/');
$tplDir = __DIR__ . '/member-posts/tpl/';

$basePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
if ($basePath === '' || $basePath === '.') {
    $basePath = '/CloneBD-Site-58413';
}
$liveOrigin = 'https://stitchshe.directoryup.com';

if (!function_exists('mp_e')) {
    function mp_e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

if (!function_exists('mp_render_event_stepwise_widget_html')) {
    /**
     * Dynamically renders the synced event-stepwise-filters widget (ID 188)
     * while respecting Sidebar Manager configuration and preventing duplicates.
     */
    function mp_render_event_stepwise_widget_html(?PDO $pdo, array $cat, string $basePath, string $existingHtml): string
    {
        if (strpos($existingHtml, 'id="event-stepwise-filters-module"') !== false || !function_exists('bd_render_widget')) {
            return '';
        }
        if ($pdo) {
            try {
                $stRel = $pdo->prepare("SELECT active FROM data_widgets_rel WHERE widget_id = 'event-stepwise-filters' LIMIT 1");
                $stRel->execute();
                $relVal = $stRel->fetchColumn();
                if ($relVal !== false && (int)$relVal !== 1) {
                    return '';
                }
            } catch (\Throwable $e) {
            }
        }
        $evtSlug = trim((string)($cat['data_filename'] ?? 'events'), '/');
        if ($evtSlug === '') {
            $evtSlug = 'events';
        }
        $prevGlobals = [
            'dc'   => $GLOBALS['dc'] ?? null,
            'pars' => $GLOBALS['pars'] ?? null,
            'page' => $GLOBALS['page'] ?? null,
        ];
        $GLOBALS['dc']   = $cat;
        $GLOBALS['pars'] = [$evtSlug];
        $GLOBALS['page'] = ['seo_type' => 'search_results'];

        $widgetHtml = (string)bd_render_widget('event-stepwise-filters', [
            'dc'   => $GLOBALS['dc'],
            'w'    => $GLOBALS['w'] ?? [],
            'pars' => $GLOBALS['pars'],
            'page' => $GLOBALS['page'],
        ]);

        $GLOBALS['dc']   = $prevGlobals['dc'];
        $GLOBALS['pars'] = $prevGlobals['pars'];
        $GLOBALS['page'] = $prevGlobals['page'];

        if ($widgetHtml !== '') {
            $siteBase = rtrim($basePath, '/');
            if ($siteBase !== '') {
                $widgetHtml = str_replace(
                    ['action="/' . $evtSlug . '"', 'href="/' . $evtSlug . '"'],
                    ['action="' . $siteBase . '/' . $evtSlug . '"', 'href="' . $siteBase . '/' . $evtSlug . '"'],
                    $widgetHtml
                );
            }
            // Unblock form.eventsForm and #eventStepwiseForm from template's hanging initializeGoogleMaps() submit interceptor
            $widgetHtml .= '<script>jQuery(function($){var $f=$("form.eventsForm, #eventStepwiseForm");$f.find("[type=submit]").off("click");$f.off("submit");});</script>';
        }
        return $widgetHtml;
    }
}

$pdo = function_exists('getDbConnection') ? getDbConnection() : null;

// Resolve post type against data_categories
$reqDataId = (int)($_GET['data_id'] ?? $_GET['id'] ?? 0);
$cat = null;
if ($pdo) {
    if ($reqDataId > 0) {
        $stmtCat = $pdo->prepare("SELECT * FROM data_categories WHERE data_id = ? LIMIT 1");
        $stmtCat->execute([$reqDataId]);
        $cat = $stmtCat->fetch(PDO::FETCH_ASSOC);
    }
    if (!$cat && $rawType !== '') {
        $stmtCat = $pdo->prepare("SELECT * FROM data_categories WHERE (data_filename = ? OR system_name = ?) AND data_id > 1 LIMIT 1");
        $stmtCat->execute([$rawType, $rawType]);
        $cat = $stmtCat->fetch(PDO::FETCH_ASSOC);
    }
}

// Guard: Member Listing (data_id = 1) is never handled by member-posts.php
if ($cat && (int)$cat['data_id'] === 1) {
    header("Location: search_results.php");
    exit;
}

if (!$cat) {
    if ($rawType === 'events') {
        $cat = ['data_id' => 8, 'data_type' => 20, 'data_name' => 'Event', 'data_filename' => 'events'];
    } elseif ($rawType === 'properties') {
        $cat = ['data_id' => 12, 'data_type' => 4, 'data_name' => 'Property', 'data_filename' => 'properties'];
    } else {
        $cat = ['data_id' => 15, 'data_type' => 20, 'data_name' => 'Article', 'data_filename' => $rawType];
    }
}

$dataId = (int)$cat['data_id'];
$dataType = (int)($cat['data_type'] ?? 20);
$postTypeName = $cat['data_name'] ?? 'Post';
$postTypeSlug = $cat['data_filename'] ?? $rawType;

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
$mpDenyView = static function (string $ptName, string $bp): void {
    http_response_code(403);
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Access Restricted</title></head><body style="font-family:Arial,sans-serif;background:#f8fafc;padding:40px;text-align:center;">'
        . '<div style="max-width:520px;margin:40px auto;background:#fff;border:1px solid #e2e8f0;border-radius:8px;padding:28px;">'
        . '<h2 style="margin:0 0 12px;color:#1e293b;">Membership Upgrade Required</h2>'
        . '<p style="color:#475569;font-size:14px;line-height:1.6;">Your current membership plan does not include permission to view ' . htmlspecialchars($ptName, ENT_QUOTES, 'UTF-8') . ' posts.</p>'
        . '<a href="' . htmlspecialchars($bp, ENT_QUOTES, 'UTF-8') . '/pricing.php" style="display:inline-block;margin-top:14px;padding:10px 20px;background:#192a56;color:#fff;text-decoration:none;border-radius:4px;font-weight:600;">Upgrade Membership Plan</a>'
        . '</div></body></html>';
    exit;
};
if ($slug === '' && function_exists('bd_can_member_view_post_type') && !bd_can_member_view_post_type($dataId, [], $pdo)) {
    $mpDenyView($postTypeName, $basePath);
}

// Load Dynamic Consolidated Post Type Settings from Local Database & BD API
$settings = function_exists('getSavedSettings') ? getSavedSettings($dataId) : [];

// Tab 1: General Settings
$protectSearchResults = function_exists('bd_is_post_type_search_protected')
    ? bd_is_post_type_search_protected($dataId)
    : (in_array((string)($settings['always_on'] ?? '1'), ['0', '11', '12'], true) || ((string)($settings['protect_search_results'] ?? '0') === '1'));
$protectDetailPages   = function_exists('bd_is_post_type_detail_protected')
    ? bd_is_post_type_detail_protected($dataId)
    : (in_array((string)($settings['always_on'] ?? '1'), ['0', '11', '21', '2'], true) || ((string)($settings['protect_detail_pages'] ?? '0') === '1'));
$displayMap           = ((string)($settings['enable_map'] ?? '1') === '1' && strtolower((string)($settings['display_map_location'] ?? 'yes')) !== 'no');
$postApproval         = (string)($settings['post_approval'] ?? 'member_control');
$enablePriceSlider    = ((string)($settings['enable_price_slider'] ?? '0') === '1');
$photoGalleryVideos   = ((string)($settings['photo_gallery_videos'] ?? '0') === '1');

// Tab 3: Search Results Design
$pageH1               = !empty($settings['h1']) ? $settings['h1'] : (!empty($settings['data_name']) ? $settings['data_name'] : $postTypeName);
$pageH2               = (string)($settings['h2'] ?? '');
$perPage              = (int)($settings['per_page'] ?? 12);
if ($perPage <= 0) { $perPage = 12; }
$categoryOrderBy      = (string)($settings['category_order_by'] ?? 'publish-desc');
$categoryHeaderCode   = (string)($settings['category_header'] ?? $settings['search_header_code'] ?? '');
$categoryFooterCode   = (string)($settings['category_footer'] ?? $cat['category_footer'] ?? $settings['search_footer_code'] ?? '');
$rawLoopCandidate     = (string)($settings['search_results_div'] ?? $cat['search_results_div'] ?? $settings['search_loop_code'] ?? '');
if ($rawLoopCandidate === '' && !empty($settings['search_results']) && strpos((string)$settings['search_results'], '<') !== false) {
    $rawLoopCandidate = (string)$settings['search_results'];
}
if ($rawLoopCandidate === '' && !empty($cat['search_results']) && strpos((string)$cat['search_results'], '<') !== false) {
    $rawLoopCandidate = (string)$cat['search_results'];
}
$searchLoopCode       = (strpos($rawLoopCandidate, '<') !== false) ? $rawLoopCandidate : '';
$showExpireRaw        = strtolower(trim((string)($settings['show_expire_post'] ?? '0')));
$showExpirePost       = ($showExpireRaw === '1' || $showExpireRaw === 'yes' || $showExpireRaw === 'true');
$enableResultsMap     = ((string)($settings['enable_search_results_map'] ?? '1') === '1' && strtolower((string)($settings['display_google_map_option'] ?? 'yes')) !== 'no');
$categorySidebar      = (string)($settings['category_sidebar'] ?? 'Personal Post Feed');
$sidebarPositionMobile = strtolower(trim((string)($settings['sidebar_position_mobile'] ?? $settings['sidebar_mobile_position'] ?? $cat['sidebar_position_mobile'] ?? $cat['sidebar_mobile_position'] ?? 'bottom')));
$searchResultsStartView = (string)($settings['search_results_start_view'] ?? '0');
$cacheControlSystem   = ((string)($settings['post_type_cache_system'] ?? '0') === '1');
$paginationOption     = (string)($settings['enableLazyLoad'] ?? $settings['enable_lazy_load'] ?? '0');

// Dynamic Search Query, Location & Sorting parameters
$searchQuery          = trim((string)($_GET['q'] ?? $_GET['search_query'] ?? $_GET['keyword'] ?? ''));
$locationQuery        = trim((string)($_GET['location'] ?? $_GET['location_value'] ?? ''));
$dateRangeQuery       = trim((string)($_GET['daterange'] ?? $_GET['date_range'] ?? ''));
$propertyStatusQuery  = trim((string)($_GET['property_status'] ?? ''));
$propertyTypeQuery    = $_GET['property_type'] ?? [];
$selectedPropTypes    = array_values(array_filter(array_map('trim', is_array($propertyTypeQuery) ? $propertyTypeQuery : [$propertyTypeQuery])));
$bedroomsQuery        = isset($_GET['bedrooms']) ? trim((string)$_GET['bedrooms']) : '';
$bathroomsQuery       = isset($_GET['bathrooms']) ? trim((string)$_GET['bathrooms']) : '';
$effectiveOrderBy     = !empty($_GET['order_by']) ? trim((string)$_GET['order_by']) : (!empty($_GET['sort']) ? trim((string)$_GET['sort']) : $categoryOrderBy);

// Tab 4: Detail Page Design
$detailPageCode       = (string)($settings['search_results_layout'] ?? $cat['search_results_layout'] ?? '');
$allowPostLinks       = ((string)($settings['allow_post_links'] ?? '1') === '1');
$detailSidebar        = (string)($settings['profile_sidebar'] ?? 'Post Single Page');
$commentsCode         = (string)($settings['comments_code'] ?? $cat['comments_code'] ?? '');

if (!function_exists('mp_sort_items')) {
/** Sort posts / portfolio groups dynamically matching category_order_by setting */
function mp_sort_items(array $items, string $order): array {
    usort($items, function($a, $b) use ($order) {
        switch ($order) {
            case 'publish-asc':
                return strcmp((string)($a['post_live_date'] ?? $a['revision_timestamp'] ?? ''), (string)($b['post_live_date'] ?? $b['revision_timestamp'] ?? ''));
            case 'date-start-asc':
                return strcmp((string)($a['post_start_date'] ?? ''), (string)($b['post_start_date'] ?? ''));
            case 'date-start-desc':
                return strcmp((string)($b['post_start_date'] ?? ''), (string)($a['post_start_date'] ?? ''));
            case 'date-end-asc':
                return strcmp((string)($a['post_expire_date'] ?? ''), (string)($b['post_expire_date'] ?? ''));
            case 'date-end-desc':
                return strcmp((string)($b['post_expire_date'] ?? ''), (string)($a['post_expire_date'] ?? ''));
            case 'post-id-asc':
                return ((int)($a['post_id'] ?? $a['group_id'] ?? 0)) <=> ((int)($b['post_id'] ?? $b['group_id'] ?? 0));
            case 'post-id-desc':
                return ((int)($b['post_id'] ?? $b['group_id'] ?? 0)) <=> ((int)($a['post_id'] ?? $a['group_id'] ?? 0));
            case 'alphabet-asc':
                return strcasecmp((string)($a['post_title'] ?? $a['group_name'] ?? ''), (string)($b['post_title'] ?? $b['group_name'] ?? ''));
            case 'alphabet-desc':
                return strcasecmp((string)($b['post_title'] ?? $b['group_name'] ?? ''), (string)($a['post_title'] ?? $a['group_name'] ?? ''));
            case 'publish-desc':
            default:
                return strcmp((string)($b['post_live_date'] ?? $b['revision_timestamp'] ?? ''), (string)($a['post_live_date'] ?? $a['revision_timestamp'] ?? ''));
        }
    });
    return $items;
}
}

if (!function_exists('mp_load_single_posts')) {
/** Load published, not-yet-expired Single Posts for given data_id */
function mp_load_single_posts(int $dataId): array {
    $rows = [];
    $pdo = function_exists('getDbConnection') ? getDbConnection() : null;
    if ($pdo) {
        try {
            $st = $pdo->prepare("SELECT p.* FROM data_posts p 
                INNER JOIN users_data u ON p.user_id = u.user_id 
                WHERE p.data_id = ? AND p.post_status = 1 AND u.active = '2' 
                ORDER BY p.post_id DESC");
            $st->execute([$dataId]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) { $rows[(int)$r['post_id']] = $r; }
        } catch (Throwable $e) {}
    }
    $cache = __DIR__ . '/data/cache/bd_api_posts.json';
    if (is_file($cache)) {
        $j = json_decode((string)file_get_contents($cache), true);
        foreach ((is_array($j) ? $j : []) as $r) {
            $pId = (int)($r['post_id'] ?? 0);
            if ((int)($r['data_id'] ?? 0) === $dataId && (int)($r['post_status'] ?? 0) === 1) {
                if (isset($rows[$pId])) {
                    $rows[$pId] = $rows[$pId] + $r;
                }
            }
        }
    }
    $out = array_values($rows);
    usort($out, fn($a, $b) => strcmp((string)($b['post_live_date'] ?? $b['revision_timestamp'] ?? ''), (string)($a['post_live_date'] ?? $a['revision_timestamp'] ?? '')));
    return $out;
}
}

if (!function_exists('mp_load_portfolio_groups')) {
/** Load published Portfolio Groups for given data_id */
function mp_load_portfolio_groups(int $dataId): array {
    $rows = [];
    $pdo = function_exists('getDbConnection') ? getDbConnection() : null;
    if ($pdo) {
        try {
            $st = $pdo->prepare("SELECT * FROM users_portfolio_groups WHERE data_id = ? AND group_status = 1 ORDER BY group_id DESC");
            $st->execute([$dataId]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {}
    }
    return $rows;
}
}

if (!function_exists('mp_d')) {
function mp_d($v): string {
    $d = preg_replace('/\D/', '', (string)$v);
    return strlen($d) >= 8 ? substr($d, 6, 2) . '/' . substr($d, 4, 2) . '/' . substr($d, 0, 4) : '';
}
}

if (!function_exists('mp_author')) {
function mp_author(int $userId): array {
    $a = ['name' => 'Member', 'url' => '/', 'lat' => '', 'lon' => '', 'location' => '', 'photo' => ''];
    $pdo = function_exists('getDbConnection') ? getDbConnection() : null;
    if ($pdo && $userId) {
        try {
            $st = $pdo->prepare("SELECT u.first_name, u.last_name, u.company, u.filename, u.lat, u.lon, u.city, u.state_code,
                (SELECT ph.file FROM users_photo ph WHERE ph.user_id = u.user_id AND ph.type = 'photo' ORDER BY ph.photo_id DESC LIMIT 1) AS photo_file
                FROM users_data u WHERE u.user_id = ? LIMIT 1");
            $st->execute([$userId]);
            if ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $a['name'] = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: ($r['company'] ?? 'Member');
                $fn = trim((string)($r['filename'] ?? ''), '/');
                $a['url'] = ($fn !== '') ? ('/' . $fn) : ('/profile_view.php?user_id=' . $userId);
                $a['lat'] = (string)($r['lat'] ?? '');
                $a['lon'] = (string)($r['lon'] ?? '');
                $locParts = array_filter([$r['city'] ?? '', $r['state_code'] ?? '']);
                $a['location'] = implode(', ', $locParts);
                $a['photo'] = (string)($r['photo_file'] ?? '');
            }
        } catch (\Throwable $e) {}
    }
    return $a;
}
}

if (!function_exists('mp_safe_replace_post_type')) {
function mp_safe_replace_post_type(string $html, string $postTypeName, string $postTypeSlug): string {
    $safeJsId = preg_replace('/[^a-zA-Z0-9_]/', '_', $postTypeSlug);

    // Protect JavaScript variables, function names, and CSS properties that contain 'Events' or 'events'
    $protect = [
        'captchaTriggerEvents'            => '___PROT_CAPTCHA_TRIGGER___',
        'pointerEvents'                   => '___PROT_POINTER_EVENTS_JS___',
        'pointer-events'                  => '___PROT_POINTER_EVENTS_CSS___',
        'initializeTypeheadEvents_search' => '___PROT_INIT_TYPEAHEAD___',
        'events_searchEngine'             => '___PROT_EVENTS_SEARCH_ENGINE___',
        '.events_search'                  => '___PROT_DOT_EVENTS_SEARCH___',
    ];
    $html = strtr($html, $protect);

    // Replace visible UI text, links, headings
    $html = str_replace('Event Search', $postTypeName . ' Search', $html);
    $html = str_replace('Events', $postTypeName, $html);
    $html = str_replace('events', $postTypeSlug, $html);

    // Restore protected tokens with valid JavaScript / CSS identifiers
    $restore = [
        '___PROT_CAPTCHA_TRIGGER___'      => 'captchaTriggerEvents',
        '___PROT_POINTER_EVENTS_JS___'    => 'pointerEvents',
        '___PROT_POINTER_EVENTS_CSS___'   => 'pointer-events',
        '___PROT_INIT_TYPEAHEAD___'       => 'initializeTypehead_' . $safeJsId . '_search',
        '___PROT_EVENTS_SEARCH_ENGINE___' => $safeJsId . '_searchEngine',
        '___PROT_DOT_EVENTS_SEARCH___'    => '.' . $safeJsId . '_search',
    ];
    $html = strtr($html, $restore);

    // Fail-safe cleanup: If any spaces leaked into captchaTrigger or initializeTypehead or pointer
    $html = preg_replace('/var\s+captchaTrigger[a-zA-Z0-9_ ]+?\s*=/i', 'var captchaTriggerEvents =', $html);
    $html = preg_replace('/captchaTrigger[a-zA-Z0-9_ ]+?\.forEach/i', 'captchaTriggerEvents.forEach', $html);
    $html = preg_replace('/pointer' . preg_quote($postTypeName, '/') . '/i', 'pointerEvents', $html);
    $html = str_replace('pointer-' . $postTypeSlug, 'pointer-events', $html);

    return $html;
}
}

if (!function_exists('mp_event_tokens')) {
function mp_event_tokens(array $p, string $slugPrefix = 'events'): array {
    $au = mp_author((int)($p['user_id'] ?? 0));
    $rawContent = (string)($p['post_content'] ?? ($p['group_desc'] ?? ''));
    $desc = trim(strip_tags($rawContent));
    $calDesc = str_replace(["\r", "\n", '"', '\\', "\t"], [' ', ' ', "'", '', ' '], $desc);
    $calDesc = preg_replace('/\s+/', ' ', $calDesc);
    $startT = trim((string)($p['start_time'] ?? ''));
    $endT = trim((string)($p['end_time'] ?? ''));
    if (($startT === '' || $endT === '') && !empty($p['additional_fields'])) {
        $extra = is_array($p['additional_fields']) ? $p['additional_fields'] : json_decode((string)$p['additional_fields'], true);
        if ($startT === '' && !empty($extra['start_time'])) {
            $startT = trim((string)$extra['start_time']);
        }
        if ($endT === '' && !empty($extra['end_time'])) {
            $endT = trim((string)$extra['end_time']);
        }
    }
    if ($startT === '') $startT = '12:00 AM';
    if ($endT === '') $endT = '12:00 AM';
    $img = !empty($p['post_image']) ? $p['post_image'] : (in_array($slugPrefix, ['events', 'photo-albums', 'products'], true) ? '' : '/uploads/news-pictures/360_F_657370150_pdNeG5pjI976ZasVbKN9VqH1rfoykdYU.jpg');
    $fn = !empty($p['post_filename']) ? $p['post_filename'] : ($slugPrefix . '/' . ($p['post_id'] ?? '1'));

    // Extract venue from post_venue or additional_fields JSON
    $venue = trim((string)($p['post_venue'] ?? ''));
    $extra = !empty($p['additional_fields']) ? (is_array($p['additional_fields']) ? $p['additional_fields'] : json_decode((string)$p['additional_fields'], true)) : [];
    if ($venue === '' && !empty($extra['post_venue'])) {
        $venue = trim((string)$extra['post_venue']);
    }

    // Task 36: Date badge & Price/Free badge tokens
    $dateBadgeHtml = '';
    $rawStartDigits = preg_replace('/\D/', '', (string)($p['post_start_date'] ?? ''));
    if (strlen($rawStartDigits) >= 8) {
        $dtObj = \DateTime::createFromFormat('Ymd', substr($rawStartDigits, 0, 8));
        if ($dtObj) {
            $dateBadgeHtml = '<span class="ev-card-date-badge"><i class="fa fa-calendar-o"></i> ' . mp_e($dtObj->format('d M Y')) . '</span>';
        }
    }
    $rawPromo = trim((string)($extra['post_promo'] ?? ($p['post_promo'] ?? ($p['post_price'] ?? ''))));
    if ($rawPromo === '' && !empty($p['post_id'])) {
        $pdoTmp = function_exists('getDbConnection') ? getDbConnection() : null;
        if ($pdoTmp) {
            try {
                $stPr = $pdoTmp->prepare("SELECT `value` FROM users_meta WHERE `database`='data_posts' AND database_id=? AND `key`='post_promo' LIMIT 1");
                $stPr->execute([(int)$p['post_id']]);
                $rawPromo = trim((string)$stPr->fetchColumn());
            } catch (\Throwable $e) {}
        }
    }
    $cleanPromoNum = preg_replace('/[^0-9.]/', '', $rawPromo);
    $priceBadgeClass = 'is-free';
    $priceBadgeText = 'Free';
    if ($cleanPromoNum !== '' && (float)$cleanPromoNum > 0) {
        $priceBadgeClass = 'is-paid';
        $priceBadgeText = '₹' . number_format((float)$cleanPromoNum, 2);
    }

    return [
        '{{TITLE}}' => mp_e($p['post_title'] ?? ''),
        '{{PATH}}' => mp_e($fn),
        '{{SLUG}}' => mp_e(basename((string)$fn)),
        '{{AUTHOR}}' => mp_e($au['name']), '{{AUTHOR_URL}}' => mp_e($au['url']),
        '{{POSTED}}' => mp_d($p['post_live_date'] ?? $p['revision_timestamp'] ?? ''),
        '{{START_DATE}}' => mp_d($p['post_start_date'] ?? ''),
        '{{END_DATE}}' => mp_d($p['post_expire_date'] ?? ''),
        '{{START_TIME}}' => mp_e($startT), '{{END_TIME}}' => mp_e($endT),
        '{{EXCERPT}}' => mp_e(mb_strlen($desc) > 130 ? mb_substr($desc, 0, 130) . '...' : $desc . '...'),
        '{{DESC}}' => $rawContent,
        '{{CALENDAR_DESC}}' => mp_e(mb_strlen($calDesc) > 200 ? mb_substr($calDesc, 0, 200) . '...' : $calDesc),
        '{{VENUE}}' => mp_e($venue),
        '{{POST_VENUE}}' => mp_e($venue),
        '{{LOCATION}}' => mp_e($p['post_location'] ?? ''),
        '{{THUMB}}' => mp_e($img),
        '{{PHOTO}}' => mp_e($img),
        '{{DATE_BADGE_HTML}}' => $dateBadgeHtml,
        '{{PRICE_BADGE}}' => mp_e($priceBadgeText),
        '{{PRICE_BADGE_CLASS}}' => $priceBadgeClass,
        '{{LAT}}' => mp_e($p['lat'] ?? ''), '{{LNG}}' => mp_e($p['lon'] ?? ''),
        '{{EXPIRE}}' => mp_e(preg_replace('/\D/', '', (string)($p['post_expire_date'] ?? ''))),
        '{{POST_ID}}' => (string)(int)($p['post_id'] ?? 0), '{{USER_ID}}' => (string)(int)($p['user_id'] ?? 0),
    ];
}
}

if (!function_exists('mp_build_pagination_url')) {
/** Builds frontend pagination URL preserving search query, location, and sorting parameters */
function mp_build_pagination_url(int $page, string $postTypeSlug, string $basePath): string {
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $path = parse_url($uri, PHP_URL_PATH) ?: ($basePath . '/' . $postTypeSlug);
    if (strpos($path, 'member-posts.php') !== false) {
        $path = $basePath . '/' . $postTypeSlug;
    }
    $params = $_GET;
    unset($params['type'], $params['slug'], $params['ajax']);
    if ($page > 1) {
        $params['page'] = $page;
    } else {
        unset($params['page']);
    }
    $qs = http_build_query($params);
    return $path . ($qs !== '' ? '?' . $qs : '');
}
}

if (!function_exists('mp_render_portfolio_group_item')) {
/** Render a single portfolio group card for search results */
function mp_render_portfolio_group_item(array $g, string $searchLoopCode, array $cat, array $w, string $tplDir, string $postTypeSlug, $pdo): string {
    $photo = '/uploads/news-pictures/360_F_657370150_pdNeG5pjI976ZasVbKN9VqH1rfoykdYU.jpg';
    $foundFile = '';
    if ($pdo) {
        try {
            $stPh = $pdo->prepare("SELECT file FROM users_portfolio WHERE group_id = ? AND file != '' AND file NOT LIKE 'image %' ORDER BY `order` ASC, photo_id ASC LIMIT 1");
            $stPh->execute([$g['group_id']]);
            $f = $stPh->fetchColumn();
            if ($f) {
                $fStr = (string)$f;
                $foundFile = $fStr;
                $fBase = basename($fStr);
                if (file_exists(__DIR__ . '/photos/display/' . $fBase)) {
                    $photo = '/photos/display/' . $fBase;
                } elseif (file_exists(__DIR__ . '/pictures/portfolio/' . $fBase)) {
                    $photo = '/pictures/portfolio/' . $fBase;
                } elseif (strpos($fStr, 'http') === 0) {
                    $photo = $fStr;
                } else {
                    $photo = '/photos/display/' . $fBase;
                }
            }
        } catch (\Throwable $e) {}
    }
    $tok = [
        'post_title' => $g['group_name'] ?? '',
        'post_content' => $g['group_desc'] ?? '',
        'post_location' => $g['post_location'] ?? '',
        'post_filename' => !empty($g['group_filename']) ? $g['group_filename'] : ($postTypeSlug . '/' . ($g['group_id'] ?? 0)),
        'post_image' => $photo,
        'group_picture' => $foundFile,
        'default_picture' => '/uploads/news-pictures/360_F_657370150_pdNeG5pjI976ZasVbKN9VqH1rfoykdYU.jpg',
        'post_id' => $g['group_id'] ?? 0,
        'group_id' => $g['group_id'] ?? 0,
        'user_id' => $g['user_id'] ?? 0,
        'revision_timestamp' => $g['revision_timestamp'] ?? ''
    ];
    $postItem = array_merge($g, $tok);
    if ((int)($cat['data_id'] ?? ($g['data_id'] ?? 0)) === 12 && !empty($g['group_id'])) {
        if (!empty($g['additional_fields'])) {
            $afDec = is_string($g['additional_fields']) ? json_decode($g['additional_fields'], true) : $g['additional_fields'];
            if (is_array($afDec)) {
                foreach (['property_category', 'property_beds', 'property_baths', 'property_sqr_foot', 'property_parking', 'property_floor_area', 'property_washrooms'] as $pk) {
                    if ((!isset($postItem[$pk]) || trim((string)$postItem[$pk]) === '') && isset($afDec[$pk]) && trim((string)$afDec[$pk]) !== '') {
                        $postItem[$pk] = trim((string)$afDec[$pk]);
                    }
                }
            }
        }
        if ($pdo) {
            try {
                $stPm = $pdo->prepare("SELECT `key`, `value` FROM `users_meta` WHERE `database` = 'users_portfolio_groups' AND `database_id` = ? AND `key` IN ('property_category','property_beds','property_baths','property_sqr_foot','property_parking','property_floor_area','property_washrooms')");
                $stPm->execute([(int)$g['group_id']]);
                foreach ($stPm->fetchAll(PDO::FETCH_ASSOC) ?: [] as $mr) {
                    $mk = (string)($mr['key'] ?? '');
                    $mv = trim((string)($mr['value'] ?? ''));
                    if ($mk !== '' && $mv !== '') {
                        $postItem[$mk] = $mv;
                    }
                }
            } catch (\Throwable $e) {}
        }
    }
    $renderedItem = '';
    if ($searchLoopCode !== '' && function_exists('renderPostSearchLoopItem')) {
        $renderedItem = renderPostSearchLoopItem($searchLoopCode, $postItem, $cat ?: [], $w ?: []);
    }
    if (trim($renderedItem) === '') {
        $renderedItem = strtr((string)file_get_contents($tplDir . 'events-item.html'), mp_event_tokens($tok, $postTypeSlug));
    }
    return $renderedItem;
}
}

if (!function_exists('mp_render_single_post_item')) {
/** Render a single post card for search results */
function mp_render_single_post_item(array $p, string $searchLoopCode, array $cat, array $w, string $tplDir, string $postTypeSlug): string {
    $renderedItem = '';
    if ($searchLoopCode !== '' && function_exists('renderPostSearchLoopItem')) {
        $renderedItem = renderPostSearchLoopItem($searchLoopCode, $p, $cat ?: [], $w ?: []);
    }
    if (trim($renderedItem) === '') {
        $renderedItem = strtr((string)file_get_contents($tplDir . 'events-item.html'), mp_event_tokens($p, $postTypeSlug));
    }
    if ((int)($cat['data_id'] ?? ($p['data_id'] ?? 0)) === 8 && $renderedItem !== '') {
        $genericEventPlaceholder = 'data:image/svg+xml;charset=UTF-8,' . rawurlencode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 200">'
            . '<rect width="240" height="200" fill="#f8fafc"/>'
            . '<rect x="34" y="42" width="172" height="116" rx="10" ry="10" fill="none" stroke="#9ca3af" stroke-width="8"/>'
            . '<circle cx="80" cy="82" r="14" fill="#9ca3af"/>'
            . '<polygon points="48,144 96,102 128,130 156,108 192,144" fill="#9ca3af"/>'
            . '</svg>'
        );
        $renderedItem = preg_replace(
            '#(<img\b[^>]*\bclass="[^"]*\bev-card-img\b[^"]*"[^>]*\bsrc=")(?:|[^"]*360_F_657370150_pdNeG5pjI976ZasVbKN9VqH1rfoykdYU\.jpg)(")#i',
            '$1' . $genericEventPlaceholder . '$2',
            $renderedItem
        );
    }
    return $renderedItem;
}
}

if (!function_exists('mp_render_pins_html')) {
/** Render Google Map pin spans for search results */
function mp_render_pins_html(array $items, string $postTypeSlug, int $dataId = 0): string {
    $eventVenueByPostId = [];
    $needVenueMetaIds = [];
    foreach ($items as $item) {
        $itemDataId = (int)($item['data_id'] ?? $dataId);
        if ($itemDataId !== 8) {
            continue;
        }
        $pid = (int)($item['post_id'] ?? 0);
        if ($pid <= 0) {
            continue;
        }
        $extra = !empty($item['additional_fields'])
            ? (is_array($item['additional_fields']) ? $item['additional_fields'] : json_decode((string)$item['additional_fields'], true))
            : [];
        if (!is_array($extra)) {
            $extra = [];
        }
        $vt = strtolower(trim((string)($item['event_venue_type'] ?? ($item['venue_type'] ?? ($extra['event_venue_type'] ?? ($extra['venue_type'] ?? ''))))));
        if ($vt !== '') {
            $eventVenueByPostId[$pid] = $vt;
        } else {
            $needVenueMetaIds[] = $pid;
        }
    }
    if (!empty($needVenueMetaIds) && function_exists('getDbConnection')) {
        $pdoPins = getDbConnection();
        if ($pdoPins) {
            try {
                $placeholders = implode(',', array_fill(0, count($needVenueMetaIds), '?'));
                $stVt = $pdoPins->prepare("SELECT database_id, `value` FROM users_meta WHERE `database` = 'data_posts' AND `key` IN ('event_venue_type','venue_type') AND database_id IN ($placeholders)");
                $stVt->execute(array_values($needVenueMetaIds));
                foreach ($stVt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $vtRow) {
                    $pid = (int)($vtRow['database_id'] ?? 0);
                    $val = strtolower(trim((string)($vtRow['value'] ?? '')));
                    if ($pid > 0 && $val !== '' && !isset($eventVenueByPostId[$pid])) {
                        $eventVenueByPostId[$pid] = $val;
                    }
                }
            } catch (\Throwable $e) {}
        }
    }

    $pinsHtml = '';
    $pinIndex = 0;
    foreach ($items as $item) {
        $itemDataId = (int)($item['data_id'] ?? $dataId);
        $isEvent = ($itemDataId === 8);

        $pinLat = isset($item['lat']) ? trim((string)$item['lat']) : '';
        $pinLng = isset($item['lon']) ? trim((string)$item['lon']) : (isset($item['lng']) ? trim((string)$item['lng']) : '');
        $pinTitle = (string)($item['post_title'] ?? $item['group_name'] ?? 'Post');
        $pinFn = (string)($item['post_filename'] ?? $item['group_filename'] ?? '');
        if ($pinFn === '') {
            $pinFn = $postTypeSlug . '/' . ($item['post_id'] ?? $item['group_id'] ?? $pinIndex);
        }
        $pinFn = '/' . ltrim($pinFn, '/');
        $pinPhoto = (string)($item['post_image'] ?? $item['photo'] ?? '/images/no-image.png');
        $pinLoc = (string)($item['post_location'] ?? '');

        if ($isEvent) {
            $pid = (int)($item['post_id'] ?? 0);
            if (($eventVenueByPostId[$pid] ?? '') === 'online') {
                continue;
            }
            if (
                $pinLat === '' || $pinLng === '' ||
                !is_numeric($pinLat) || !is_numeric($pinLng)
            ) {
                continue;
            }
            $latF = (float)$pinLat;
            $lngF = (float)$pinLng;
            if (
                $latF < -90.0 || $latF > 90.0 ||
                $lngF < -180.0 || $lngF > 180.0 ||
                ($latF == 0.0 && $lngF == 0.0)
            ) {
                continue;
            }
        } else {
            $userId = (int)($item['user_id'] ?? 0);
            if (($pinLat === '' || $pinLng === '') && $userId > 0) {
                $author = mp_author($userId);
                if ($pinLat === '') $pinLat = (string)($author['lat'] ?? '');
                if ($pinLng === '') $pinLng = (string)($author['lon'] ?? '');
                if ($pinLoc === '') $pinLoc = (string)($author['location'] ?? '');
            }
        }

        $idAttr = ($pinIndex === 0) ? 'id="google-pin"' : '';
        $pinsHtml .= '<span class="google-pin-location post" ' . $idAttr . ' '
            . 'data-lat="' . htmlspecialchars($pinLat, ENT_QUOTES, 'UTF-8') . '" '
            . 'data-lng="' . htmlspecialchars($pinLng, ENT_QUOTES, 'UTF-8') . '" '
            . 'data-name="' . htmlspecialchars($pinTitle, ENT_QUOTES, 'UTF-8') . '" '
            . 'data-filename="' . htmlspecialchars($pinFn, ENT_QUOTES, 'UTF-8') . '" '
            . 'data-photo="' . htmlspecialchars($pinPhoto, ENT_QUOTES, 'UTF-8') . '" '
            . 'data-location="' . htmlspecialchars($pinLoc, ENT_QUOTES, 'UTF-8') . '"></span>';
        $pinIndex++;
    }
    return $pinsHtml;
}
}

$member = (!empty($_SESSION['member_logged_in']) && !empty($_SESSION['user_id'])) || !empty($_SESSION['user_id']) || !empty($_SESSION['userid']) || !empty($_SESSION['user']) || !empty($_SESSION['member']);
$html = '';

if ($dataType === 4) {
    // Multi-Item Post Types (Properties, Classifieds, Photo Albums, Products, Digital Products)
    $groups = mp_load_portfolio_groups($dataId);

    // Apply show_expire_post filter (Tab 3)
    if (!$showExpirePost) {
        $now = date('YmdHis');
        $groups = array_filter($groups, function ($g) use ($now) {
            $rawExp = (string)($g['post_expire_date'] ?? $g['expire_date'] ?? '');
            $digits = preg_replace('/\D/', '', $rawExp);
            if ($digits !== '' && (int)$digits > 0) {
                $len = strlen($digits);
                if ($len >= 8) {
                    $compareNow = substr($now, 0, min($len, 14));
                    $expPart = substr($digits, 0, min($len, 14));
                    if ($expPart < $compareNow) {
                        return false;
                    }
                }
            }
            return true;
        });
    }

    // 1. Keyword Search filter (q / keyword / search_query)
    if ($searchQuery !== '') {
        $sq = mb_strtolower($searchQuery);
        $terms = array_values(array_filter(preg_split('/\s+/', $sq)));
        $groups = array_filter($groups, function ($g) use ($sq, $terms) {
            $author = mp_author((int)($g['user_id'] ?? 0));
            $searchableText = mb_strtolower(implode(' ', [
                (string)($g['group_name'] ?? ''),
                (string)($g['group_desc'] ?? ''),
                (string)($g['post_tags'] ?? ''),
                (string)($g['group_category'] ?? ''),
                (string)($g['post_location'] ?? ''),
                (string)($author['name'] ?? ''),
                (string)($g['property_type'] ?? ''),
                (string)($g['property_status'] ?? '')
            ]));
            if (strpos($searchableText, $sq) !== false) {
                return true;
            }
            foreach ($terms as $t) {
                if ($t !== '' && strpos($searchableText, $t) === false) {
                    return false;
                }
            }
            return !empty($terms);
        });
    }

    // 2. City / Location Search filter (location_value / location)
    if ($locationQuery !== '') {
        $lq = mb_strtolower($locationQuery);
        $rawParts = preg_split('/[,;\/]+/', $lq);
        $parts = array_values(array_filter(array_map('trim', $rawParts)));

        $groups = array_filter($groups, function ($g) use ($lq, $parts) {
            $loc = mb_strtolower(trim((string)($g['post_location'] ?? '')));
            if ($loc === '') {
                $author = mp_author((int)($g['user_id'] ?? 0));
                $loc = mb_strtolower(trim((string)($author['location'] ?? '')));
            }
            if ($loc === '') {
                return false;
            }
            if (strpos($loc, $lq) !== false || strpos($lq, $loc) !== false) {
                return true;
            }
            foreach ($parts as $part) {
                if ($part === '' || (count($parts) > 1 && in_array($part, ['india', 'usa', 'united states'], true))) {
                    continue;
                }
                if (strpos($loc, $part) !== false || strpos($part, $loc) !== false) {
                    return true;
                }
            }
            return false;
        });
    }

    // 3. Status filter (property_status)
    if ($propertyStatusQuery !== '') {
        $normQueryStatus = strtolower(str_replace('_', ' ', trim($propertyStatusQuery)));
        $groups = array_filter($groups, function ($g) use ($normQueryStatus) {
            $dbStatus = strtolower(str_replace('_', ' ', trim((string)($g['property_status'] ?? ''))));
            if ($dbStatus === '') {
                return false;
            }
            return ($dbStatus === $normQueryStatus || strpos($dbStatus, $normQueryStatus) !== false || strpos($normQueryStatus, $dbStatus) !== false);
        });
    }

    // 4. Property Type filter (property_type)
    $propTypeArr = is_array($propertyTypeQuery) ? $propertyTypeQuery : [$propertyTypeQuery];
    $selectedPropTypes = array_values(array_filter(array_map('trim', $propTypeArr)));
    if (!empty($selectedPropTypes)) {
        $normSelectedTypes = array_map('mb_strtolower', $selectedPropTypes);
        $groups = array_filter($groups, function ($g) use ($normSelectedTypes) {
            $dbType = mb_strtolower(trim((string)($g['property_type'] ?? '')));
            if ($dbType === '') {
                return false;
            }
            foreach ($normSelectedTypes as $st) {
                if ($st !== '' && (strpos($dbType, $st) !== false || strpos($st, $dbType) !== false)) {
                    return true;
                }
            }
            return false;
        });
    }

    // 5. Bedrooms filter (bedrooms) - minimum count (0+, 1+, 2+, etc.)
    if ($bedroomsQuery !== '' && is_numeric($bedroomsQuery)) {
        $minBeds = (float)$bedroomsQuery;
        $groups = array_filter($groups, function ($g) use ($minBeds) {
            $beds = isset($g['property_beds']) && is_numeric($g['property_beds']) ? (float)$g['property_beds'] : 0.0;
            return $beds >= $minBeds;
        });
    }

    // 6. Bathrooms filter (bathrooms) - minimum count (0+, 1+, 2+, etc.)
    if ($bathroomsQuery !== '' && is_numeric($bathroomsQuery)) {
        $minBaths = (float)$bathroomsQuery;
        $groups = array_filter($groups, function ($g) use ($minBaths) {
            $baths = isset($g['property_baths']) && is_numeric($g['property_baths']) ? (float)$g['property_baths'] : 0.0;
            return $baths >= $minBaths;
        });
    }

    // 7. Apply category filter
    if (!empty($_GET['category'])) {
        $cats = is_array($_GET['category']) ? $_GET['category'] : [$_GET['category']];
        $cats = array_map('mb_strtolower', array_filter(array_map('trim', $cats)));
        if (!empty($cats)) {
            $groups = array_filter($groups, function ($g) use ($cats) {
                $cVal = mb_strtolower((string)($g['group_category'] ?? ''));
                $tVal = mb_strtolower((string)($g['post_tags'] ?? ''));
                foreach ($cats as $c) {
                    if ($c !== '' && (strpos($cVal, $c) !== false || strpos($tVal, $c) !== false)) {
                        return true;
                    }
                }
                return false;
            });
        }
    }

    // 8. Apply price filter (price slider or GET price)
    if (!empty($_GET['price'])) {
        $priceParts = preg_split('/[;,\-]/', (string)$_GET['price']);
        if (count($priceParts) >= 2 && is_numeric(trim($priceParts[0])) && is_numeric(trim($priceParts[1]))) {
            $pMin = (float)trim($priceParts[0]);
            $pMax = (float)trim($priceParts[1]);
            $groups = array_filter($groups, function ($g) use ($pMin, $pMax) {
                $price = isset($g['property_price']) && is_numeric($g['property_price']) ? (float)$g['property_price'] : 0.0;
                return $price >= $pMin && $price <= $pMax;
            });
        }
    }

    // Task 51: Simple Property Filters (property_category, conditional property_beds, Sell/Rent min_price/max_price)
    if ($dataId === 12 && !empty($groups)) {
        // Task 60: Exclude Sold and Rented properties from public List, Grid & Map results, counts & pagination
        if ($pdo) {
            $t60Gids = array_values(array_unique(array_filter(array_map(static function ($g): int {
                return (int)($g['group_id'] ?? 0);
            }, $groups))));
            if (!empty($t60Gids)) {
                $t60Hidden = [];
                try {
                    $stT60 = $pdo->query("SELECT `database_id` FROM `users_meta` WHERE `database` = 'users_portfolio_groups' AND `database_id` IN (" . implode(',', $t60Gids) . ") AND `key` = 'property_availability' AND LOWER(TRIM(`value`)) IN ('sold','rented')");
                    if ($stT60) {
                        foreach ($stT60->fetchAll(PDO::FETCH_COLUMN) ?: [] as $hGid) {
                            $t60Hidden[(int)$hGid] = true;
                        }
                    }
                } catch (\Throwable $eT60) {}
                if (!empty($t60Hidden)) {
                    $groups = array_values(array_filter($groups, static function ($g) use ($t60Hidden): bool {
                        return empty($t60Hidden[(int)($g['group_id'] ?? 0)]);
                    }));
                }
            }
        }
        $t51Cat = trim((string)($_GET['property_category'] ?? ''));
        if (!in_array($t51Cat, ['Commercial', 'Residential'], true)) {
            $t51Cat = '';
        }
        $t51BedsRaw = ($t51Cat === 'Residential') ? trim((string)($_GET['property_beds'] ?? '')) : '';
        $t51MinRaw  = preg_replace('/[^0-9.]/', '', trim((string)($_GET['min_price'] ?? '')));
        $t51MaxRaw  = preg_replace('/[^0-9.]/', '', trim((string)($_GET['max_price'] ?? '')));
        $t51HasMin  = ($t51MinRaw !== '' && is_numeric($t51MinRaw));
        $t51HasMax  = ($t51MaxRaw !== '' && is_numeric($t51MaxRaw));
        $t52City    = trim((string)($_GET['step_city'] ?? ''));
        $t52Loc     = ($t52City !== '') ? trim((string)($_GET['step_locality'] ?? '')) : '';
        $t52Cat     = trim((string)($_GET['step_category'] ?? ''));
        if (!in_array($t52Cat, ['Commercial', 'Residential'], true)) {
            $t52Cat = '';
        }
        $t52Type    = ($t52Cat !== '') ? trim((string)($_GET['step_type'] ?? '')) : '';

        if ($t51Cat !== '' || $t51BedsRaw !== '' || $t51HasMin || $t51HasMax || $t52City !== '' || $t52Loc !== '' || $t52Cat !== '' || $t52Type !== '') {
            $t51MetaByGid = [];
            if ($pdo) {
                $gids = array_values(array_unique(array_filter(array_map(static function ($g): int {
                    return (int)($g['group_id'] ?? 0);
                }, $groups))));
                if (!empty($gids)) {
                    $idList = implode(',', $gids);
                    try {
                        $stT51 = $pdo->query("SELECT `database_id`, `key`, `value` FROM `users_meta` WHERE `database` = 'users_portfolio_groups' AND `database_id` IN ($idList) AND `key` IN ('property_category', 'post_promo', 'property_monthly_rent', 'city_ln')");
                        if ($stT51) {
                            foreach ($stT51->fetchAll(PDO::FETCH_ASSOC) ?: [] as $mr) {
                                $t51MetaByGid[(int)$mr['database_id']][(string)$mr['key']] = trim((string)($mr['value'] ?? ''));
                            }
                        }
                    } catch (\Throwable $e) {}
                }
            }

            $t51StatusLow = strtolower(trim((string)($_GET['property_status'] ?? '')));
            $t51IsRentQry = (strpos($t51StatusLow, 'rent') !== false || $t51StatusLow === 'for_rent' || $t51StatusLow === 'sold');
            $t51IsSellQry = (strpos($t51StatusLow, 'sell') !== false || strpos($t51StatusLow, 'sale') !== false || $t51StatusLow === 'for_sale');
            $t51MinVal = $t51HasMin ? (float)$t51MinRaw : 0.0;
            $t51MaxVal = $t51HasMax ? (float)$t51MaxRaw : 0.0;

            $groups = array_filter($groups, function ($g) use ($t51Cat, $t51BedsRaw, $t51HasMin, $t51HasMax, $t51MinVal, $t51MaxVal, $t51IsRentQry, $t51IsSellQry, $t52City, $t52Loc, $t52Cat, $t52Type, $t51MetaByGid) {
                $gid = (int)($g['group_id'] ?? 0);
                $m = $t51MetaByGid[$gid] ?? [];

                // Category filter
                if ($t51Cat !== '') {
                    $gCat = trim((string)($m['property_category'] ?? ($g['group_category'] ?? '')));
                    if (strcasecmp($gCat, $t51Cat) !== 0) {
                        return false;
                    }
                }

                // Task 52: Step-wise filters (City, Locality, Category, Subtype)
                if ($t52City !== '') {
                    $gLoc = (string)($g['post_location'] ?? '');
                    $gCityLn = (string)($m['city_ln'] ?? '');
                    if (stripos($gLoc, $t52City) === false && stripos($gCityLn, $t52City) === false) {
                        return false;
                    }
                }
                if ($t52Loc !== '') {
                    $gLoc = (string)($g['post_location'] ?? '');
                    if (stripos($gLoc, $t52Loc) === false) {
                        return false;
                    }
                }
                if ($t52Cat !== '') {
                    $gCat = trim((string)($m['property_category'] ?? ($g['group_category'] ?? '')));
                    if (strcasecmp($gCat, $t52Cat) !== 0) {
                        return false;
                    }
                }
                if ($t52Type !== '') {
                    $gType = trim((string)($g['property_type'] ?? ''));
                    if (strcasecmp($gType, $t52Type) !== 0) {
                        return false;
                    }
                }

                // Beds filter (Residential only)
                if ($t51Cat === 'Residential' && $t51BedsRaw !== '' && is_numeric($t51BedsRaw)) {
                    $beds = (isset($g['property_beds']) && is_numeric($g['property_beds'])) ? (float)$g['property_beds'] : 0.0;
                    if ($beds < (float)$t51BedsRaw) {
                        return false;
                    }
                }

                // Price range filter (Sell -> post_promo/property_price; Rent -> property_monthly_rent)
                if ($t51HasMin || $t51HasMax) {
                    $rowStatus = strtolower(trim((string)($g['property_status'] ?? '')));
                    $rowIsRent = (strpos($rowStatus, 'rent') !== false || $rowStatus === 'for_rent' || $rowStatus === 'sold');
                    $useRent = $t51IsRentQry ? true : ($t51IsSellQry ? false : $rowIsRent);
                    if ($useRent) {
                        $rawP = preg_replace('/[^0-9.]/', '', (string)($m['property_monthly_rent'] ?? ''));
                    } else {
                        $rawP = preg_replace('/[^0-9.]/', '', (string)($m['post_promo'] ?? ($g['property_price'] ?? '')));
                        if ($rawP === '' || (float)$rawP <= 0) {
                            $rawP = preg_replace('/[^0-9.]/', '', (string)($g['property_price'] ?? ''));
                        }
                    }
                    $numP = ($rawP !== '' && is_numeric($rawP)) ? (float)$rawP : 0.0;
                    if ($numP <= 0) {
                        return false;
                    }
                    if ($t51HasMin && $numP < $t51MinVal) {
                        return false;
                    }
                    if ($t51HasMax && $numP > $t51MaxVal) {
                        return false;
                    }
                }
                return true;
            });
        }
    }

    // 6. Task 35: Step-wise Event Filters (event_city + venue_type: venue / online)
    if ($dataId === 8) {
        $eventStepCity = trim((string)($_GET['event_city'] ?? ''));
        $eventStepVenue = strtolower(trim((string)($_GET['venue_type'] ?? '')));
        if (!in_array($eventStepVenue, ['venue', 'online'], true)) {
            $eventStepVenue = '';
        }

        if ($eventStepCity !== '' || $eventStepVenue !== '') {
            $metaByPost = [];
            if ($pdo && !empty($posts)) {
                $postIdsForFilter = array_values(array_filter(array_map(function ($p) {
                    return (int)($p['post_id'] ?? 0);
                }, $posts)));
                if (!empty($postIdsForFilter)) {
                    try {
                        $inPlaceholders = implode(',', array_fill(0, count($postIdsForFilter), '?'));
                        $stMeta = $pdo->prepare("SELECT database_id, `key`, value FROM users_meta WHERE `database`='data_posts' AND `key` IN ('city_ln','event_venue_type','venue_type') AND database_id IN ($inPlaceholders)");
                        $stMeta->execute($postIdsForFilter);
                        foreach ($stMeta->fetchAll(PDO::FETCH_ASSOC) as $mRow) {
                            $metaByPost[(int)$mRow['database_id']][(string)$mRow['key']] = trim((string)($mRow['value'] ?? ''));
                        }
                    } catch (\Throwable $e) {}
                }
            }

            if ($eventStepCity !== '') {
                $posts = array_filter($posts, function ($p) use ($eventStepCity, $metaByPost) {
                    $pid = (int)($p['post_id'] ?? 0);
                    $extra = !empty($p['additional_fields']) ? (is_array($p['additional_fields']) ? $p['additional_fields'] : json_decode((string)$p['additional_fields'], true)) : [];
                    $cityLn = trim((string)($extra['city_ln'] ?? ($metaByPost[$pid]['city_ln'] ?? '')));
                    $postLoc = (string)($p['post_location'] ?? '');
                    return ($cityLn !== '' && strcasecmp($cityLn, $eventStepCity) === 0)
                        || ($postLoc !== '' && stripos($postLoc, $eventStepCity) !== false);
                });
            }

            if ($eventStepVenue !== '') {
                $posts = array_filter($posts, function ($p) use ($eventStepVenue, $metaByPost) {
                    $pid = (int)($p['post_id'] ?? 0);
                    $extra = !empty($p['additional_fields']) ? (is_array($p['additional_fields']) ? $p['additional_fields'] : json_decode((string)$p['additional_fields'], true)) : [];
                    $vtVal = strtolower(trim((string)($extra['event_venue_type'] ?? ($extra['venue_type'] ?? ($metaByPost[$pid]['event_venue_type'] ?? ($metaByPost[$pid]['venue_type'] ?? ''))))));
                    return ($vtVal === $eventStepVenue);
                });
            }
        }
    }

    // Apply category_order_by sorting (Tab 3)
    $groups = mp_sort_items(array_values($groups), $effectiveOrderBy);
    $totalCount = count($groups);
    $allGroups = $groups;
    $totalPages = ($perPage > 0) ? max(1, (int)ceil($totalCount / $perPage)) : 1;

    // Handle AJAX request for Insta-Load infinite scrolling
    if ($slug === '' && isset($_GET['ajax']) && (string)$_GET['ajax'] === '1') {
        $ajaxPage = max(1, (int)($_GET['page'] ?? 1));
        $ajaxOffset = ($ajaxPage - 1) * $perPage;
        $ajaxSliced = array_slice($allGroups, $ajaxOffset, $perPage);

        $ajaxItemsHtml = '';
        foreach ($ajaxSliced as $g) {
            $ajaxItemsHtml .= mp_render_portfolio_group_item($g, $searchLoopCode, $cat ?: [], $GLOBALS['w'] ?? [], $tplDir, $postTypeSlug, $pdo);
        }

        $ajaxItemsHtml = str_replace('{{ASSETS}}', $basePath . '/member-posts/assets', $ajaxItemsHtml);
        $ajaxItemsHtml = str_replace(
            ['https://stitchshe.directoryup.com/', 'https://stitchshe.directoryup.com', 'http://stitchshe.directoryup.com/', 'http://stitchshe.directoryup.com'],
            [$basePath . '/', $basePath, $basePath . '/', $basePath],
            $ajaxItemsHtml
        );

        $pinsHtml = '';
        $canShowMapPins = ($dataId === 8) ? $enableResultsMap : ($enableResultsMap && $displayMap);
        if ($canShowMapPins) {
            $pinsHtml = mp_render_pins_html($ajaxSliced, $postTypeSlug, (int)$dataId);
        }

        $currentAmount = min($ajaxOffset + count($ajaxSliced), $totalCount);

        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        echo json_encode([
            'success' => true,
            'page' => $ajaxPage,
            'totalPages' => $totalPages,
            'count' => count($ajaxSliced),
            'total' => $totalCount,
            'currentAmount' => $currentAmount,
            'html' => $ajaxItemsHtml,
            'pinsHtml' => $pinsHtml
        ]);
        exit;
    }

    if ($slug === '') {
        if ($paginationOption === '0') {
            $currentPage = max(1, (int)($_GET['page'] ?? 1));
            if ($currentPage > $totalPages && $totalPages > 0) {
                $currentPage = $totalPages;
            }
            $offset = ($currentPage - 1) * $perPage;
        } else {
            $currentPage = 1;
            $offset = 0;
        }

        $slicedGroups = array_slice($allGroups, $offset, $perPage);
        $items = '';
        foreach ($slicedGroups as $g) {
            $items .= mp_render_portfolio_group_item($g, $searchLoopCode, $cat ?: [], $GLOBALS['w'] ?? [], $tplDir, $postTypeSlug, $pdo);
        }
        $groups = $slicedGroups;
        $n = (string)count($slicedGroups);

        $startNum = $totalCount > 0 ? ($offset + 1) : 0;
        $endNum = min($offset + count($slicedGroups), $totalCount);

        if ($totalCount === 0) {
            $items = '<div class="alert alert-no-results" role="alert" style="background-color: #D1D4DD; border: 1px solid #C4C8D2; color: #2C3E50; border-radius: 4px; padding: 8px 15px; margin: 0 0 25px 0; font-size: 14px; font-weight: 400; width: 100%; box-sizing: border-box; display: flex; align-items: center; min-height: 38px;"><i class="fa fa-info-circle bi bi-info-circle-fill" style="color: #1E263C; font-size: 15px; margin-right: 8px; flex-shrink: 0; line-height: 1;"></i><span style="color: #2C3E50; font-size: 14px; font-weight: 400; line-height: 1.4;">Sorry, we did not find any results for your search.</span></div>';
        }

        if ($dataId === 12 && is_file($tplDir . 'properties-list.html')) {
            $listTpl = $tplDir . 'properties-list' . ($member ? '-member' : '') . '.html';
            if (!is_file($listTpl)) { $listTpl = $tplDir . 'properties-list.html'; }
            $rawTpl = (string)file_get_contents($listTpl);
            $rawTpl = preg_replace('/<div class="grid-container">.*?<\/div>\s*<div class="map_container">/is', '<div class="grid-container">' . $items . '</div><div class="map_container">', $rawTpl);
            $html = strtr($rawTpl, [
                '{{CUR}}' => (string)$endNum, '{{TOTAL}}' => (string)$totalCount,
                'Properties' => $postTypeName, 'properties' => $postTypeSlug
            ]);
        } else {
            $listTpl = $tplDir . 'events-list' . ($member ? '-member' : '') . '.html';
            if (!is_file($listTpl)) { $listTpl = $tplDir . 'events-list.html'; }
            $html = strtr((string)file_get_contents($listTpl), [
                '{{ITEMS}}' => $items, '{{CUR}}' => (string)$endNum, '{{TOTAL}}' => (string)$totalCount
            ]);
            $html = mp_safe_replace_post_type($html, $postTypeName, $postTypeSlug);
        if ($dataId === 8) {
            $curDf = $eventDateFilter;
            $curPt = strtolower(trim((string)($_GET['price_type'] ?? 'all')));
            if (!in_array($curPt, ['all', 'free', 'paid'], true)) {
                $curPt = 'all';
            }
            $dfHtml = '<div class="input-group bmargin col-lg-12">'
                . '<span class="input-group-addon"><i class="fa fa-calendar-check-o"></i></span>'
                . '<select name="date_filter" id="eventDateFilter" class="form-control" aria-label="Event Date Filter">'
                . '<option value="all"' . ($curDf === 'all' ? ' selected' : '') . '>All Dates</option>'
                . '<option value="upcoming"' . ($curDf === 'upcoming' ? ' selected' : '') . '>Upcoming</option>'
                . '<option value="weekend"' . ($curDf === 'weekend' ? ' selected' : '') . '>This Weekend</option>'
                . '<option value="pick"' . ($curDf === 'pick' ? ' selected' : '') . '>Pick Date</option>'
                . '</select></div>'
                . '<div class="input-group dateRange bmargin col-lg-12" id="eventDateRangeGroup"' . ($curDf !== 'pick' ? ' style="display:none;"' : '') . '>'
                . '<span class="input-group-addon"><i class="fa fa-calendar"></i></span>'
                . '<input class="form-control daterange" type="text" id="eventDateRangeInput" placeholder="Select Date Range" value="' . mp_e($dateRangeQuery) . '" name="daterange"' . ($curDf !== 'pick' ? ' disabled' : '') . '>'
                . '</div>';
            $html = preg_replace('/<div class="input-group dateRange bmargin col-lg-12">[\s\S]*?<\/div>/i', $dfHtml, $html, 1);

            $ptAndReset = '<div class="input-group bmargin col-lg-12">'
                . '<span class="input-group-addon"><i class="fa fa-tag"></i></span>'
                . '<select name="price_type" id="eventPriceType" class="form-control" aria-label="Event Price Filter">'
                . '<option value="all"' . ($curPt === 'all' ? ' selected' : '') . '>All Prices</option>'
                . '<option value="free"' . ($curPt === 'free' ? ' selected' : '') . '>Free</option>'
                . '<option value="paid"' . ($curPt === 'paid' ? ' selected' : '') . '>Paid</option>'
                . '</select></div>'
                . '<div class="col-md-12 nopad">'
                . '<button type="submit" class="btn btn-primary btn-block">Search Now</button>'
                . '<a href="' . mp_e($basePath) . '/events" id="eventResetFiltersBtn" class="btn btn-default btn-block tmargin">Reset Filters</a>'
                . '</div>'
                . '<script>(function(){function s(){var e=document.getElementById("eventDateFilter"),g=document.getElementById("eventDateRangeGroup"),i=document.getElementById("eventDateRangeInput");if(!e||!g||!i)return;if(e.value==="pick"){g.style.display="";i.disabled=false;}else{g.style.display="none";i.disabled=true;i.value="";}}var el=document.getElementById("eventDateFilter");if(el){el.addEventListener("change",s);s();}})();</script>';
            $html = preg_replace('/<div class="col-md-12 nopad">\s*<button type="submit" class="btn btn-primary btn-block">[^<]*<\/button>\s*<\/div>/i', $ptAndReset, $html, 1);

            $headingMap = ['all' => 'All Events', 'upcoming' => 'Upcoming Events', 'weekend' => 'This Weekend Events', 'pick' => 'Events'];
            if (isset($headingMap[$curDf]) && in_array(trim((string)$pageH1), ['Upcoming Events', 'Events', 'All Events', ''], true)) {
                $pageH1 = $headingMap[$curDf];
            }

            // Task 35: Render event-stepwise-filters widget on Event results pages only
            $stepwiseHtml = mp_render_event_stepwise_widget_html(
                $pdo ?? null,
                is_array($cat ?? null) ? $cat : ['data_id' => 8, 'data_filename' => 'events', 'form_name' => 'event_fields'],
                $basePath,
                $html
            );
            if (function_exists('bd_render_upcoming_events_sidebar_html') && stripos($stepwiseHtml, 'Upcoming Events') === false && stripos($html, 'Upcoming Events') === false) {
                $stepwiseHtml .= bd_render_upcoming_events_sidebar_html($pdo ?? null, $basePath);
            }
            if (preg_match('/(<div class=["\']module newsletter-sign-up-form["\']>)/i', $html)) {
                $html = preg_replace('/(<div class=["\']module newsletter-sign-up-form["\']>)/i', $stepwiseHtml . '$1', $html, 1);
            } elseif (preg_match('/(<div class=["\']module member-join-offer["\']>[\s\S]*?<\/div>)/i', $html)) {
                $html = preg_replace('/(<div class=["\']module member-join-offer["\']>[\s\S]*?<\/div>)/i', '$1' . $stepwiseHtml, $html, 1);
            }
            $html = str_replace(
                '$(\'.grid-container\').masonry(\'destroy\');',
                'if ($(\'.grid-container\').data(\'masonry\')) { $(\'.grid-container\').masonry(\'destroy\'); }',
                $html
            );
            $html = str_replace(
                '$(\'.grid-container\').masonry({',
                'if (!$(\'.grid-container\').hasClass(\'ev-grid-mode\')) $(\'.grid-container\').masonry({',
                $html
            );
        }
        }
        $html = preg_replace('/Showing\s+1\s*-/i', 'Showing ' . $startNum . ' -', $html);
        $html = preg_replace('/<span class=["\']current__amount__js["\']>.*?<\/span>/i', '<span class="current__amount__js">' . $endNum . '</span>', $html);
        $html = preg_replace('/<span class=["\']total__js["\']>.*?<\/span>/i', '<span class="total__js">' . $totalCount . '</span>', $html);
        if ($totalCount === 1) {
            $html = preg_replace('/(<span class=["\']total__js["\']>\s*1\s*<\/span>\s*)Results\b/i', '$1Result', $html);
        } else {
            $html = preg_replace('/(<span class=["\']total__js["\']>\s*\d+\s*<\/span>\s*)Result\b(?!\w)/i', '$1Results', $html);
        }
    } else {
        $found = null;
        foreach ($groups as $g) {
            if (basename((string)($g['group_filename'] ?? '')) === basename($slug) || (int)($g['group_id'] ?? 0) === (int)$slug) {
                $found = $g;
                break;
            }
        }
        if (!$found && $pdo) {
            try {
                $stF = $pdo->prepare("SELECT * FROM users_portfolio_groups WHERE data_id = ? AND (group_filename = ? OR group_filename LIKE ? OR group_id = ?) LIMIT 1");
                $stF->execute([$dataId, $slug, '%' . $slug, (int)$slug]);
                $found = $stF->fetch(PDO::FETCH_ASSOC) ?: null;
            } catch (\Throwable $e) {}
        }
        if (!$found) {
            http_response_code(404);
            echo htmlspecialchars($postTypeName) . ' not found';
            exit;
        }
        if (function_exists('bd_can_member_view_post_type') && !bd_can_member_view_post_type($dataId, [], $pdo)) {
            $viewerUid = (int)($_SESSION['user_id'] ?? 0);
            if ($viewerUid <= 0 || (int)($found['user_id'] ?? 0) !== $viewerUid) {
                $mpDenyView($postTypeName, $basePath);
            }
        }
        $photo = in_array($dataId, [6, 10, 11, 12], true) ? '' : '/uploads/news-pictures/360_F_657370150_pdNeG5pjI976ZasVbKN9VqH1rfoykdYU.jpg';
        if ($pdo) {
            $stPh = $pdo->prepare("SELECT file FROM users_portfolio WHERE group_id = ? AND file != '' AND file NOT LIKE 'image %' ORDER BY `order` ASC, photo_id ASC LIMIT 1");
            $stPh->execute([$found['group_id']]);
            $f = $stPh->fetchColumn();
            if ($f) $photo = '/photos/display/' . $f;
        }
        $tok = [
            'post_title' => $found['group_name'],
            'post_content' => $found['group_desc'],
            'post_location' => $found['post_location'],
            'post_filename' => $found['group_filename'] ?: ($postTypeSlug . '/' . $found['group_id']),
            'post_image' => $photo,
            'post_id' => $found['group_id'],
            'user_id' => $found['user_id'],
            'revision_timestamp' => $found['revision_timestamp'] ?? ''
        ];

        // Apply Tab 4: Allow Live Links In The Post Body
        $authorUser = function_exists('getUser') ? getUser((int)$found['user_id']) : [];
        $subId = (int)($authorUser['subscription_id'] ?? $authorUser['level'] ?? 1);
        $authorPlan = function_exists('getSubscription') ? getSubscription($subId) : [];

        if (!$allowPostLinks) {
            $tok['post_content'] = preg_replace('/<a\b[^>]*>(.*?)<\/a>/is', '$1', (string)($tok['post_content'] ?? ''));
            $tok['post_content'] = preg_replace('/<\/?a\b[^>]*>/is', '', (string)$tok['post_content']);
            $found['group_desc'] = $tok['post_content'];
        } else {
            if (function_exists('bd_format_live_links')) {
                $tok['post_content'] = bd_format_live_links((string)($tok['post_content'] ?? ''), true, $authorPlan);
                $found['group_desc'] = $tok['post_content'];
            }
        }

        $t = mp_event_tokens($tok, $postTypeSlug);
        $t['{{DESC}}'] = $tok['post_content'];
        $t['{{TAGS_BLOCK}}'] = '<div class="tags"></div>';

        if ($dataId === 12 && is_file($tplDir . 'property-detail.html')) {
            $detailTpl = $tplDir . 'property-detail' . ($member ? '-member' : '') . '.html';
            if (!is_file($detailTpl)) { $detailTpl = $tplDir . 'property-detail.html'; }
            $html = (string)file_get_contents($detailTpl);
            $html = str_replace('Heritage Designer Showroom Atelier 1349', htmlspecialchars($found['group_name'] ?? 'Property'), $html);
            $html = str_replace('Khader Nawaz Khan Road, Nungambakkam, Chennai', htmlspecialchars($found['post_location'] ?? ''), $html);
            $html = strtr($html, $t);
        } else {
            $detailTpl = $tplDir . 'event-detail' . ($member ? '-member' : '') . '.html';
            if (!is_file($detailTpl)) { $detailTpl = $tplDir . 'event-detail.html'; }
            $rawHtml = (string)file_get_contents($detailTpl);
            if ($dataId !== 8) {
                $rawHtml = preg_replace('/<style[^>]*>\s*\.add-to-calendar-widget-dropdown[\s\S]*?<\/style>/i', '', $rawHtml);
                $rawHtml = preg_replace('/<div\s+class=["\'][^"\']*add-to-calendar-widget[^"\']*["\'][\s\S]*?<div\s+class=["\']clear["\']\s*><\/div>\s*<\/div>/i', '', $rawHtml);
                $rawHtml = preg_replace('/<div\s+class=["\'][^"\']*event-date-info[^"\']*["\']>[\s\S]*?<\/div>\s*<\/div>/i', '', $rawHtml);
            }
            $html = strtr($rawHtml, $t);
        }
        $html = mp_safe_replace_post_type($html, $postTypeName, $postTypeSlug);
        if ($dataId === 8) {
            $curDf = $eventDateFilter;
            $curPt = strtolower(trim((string)($_GET['price_type'] ?? 'all')));
            if (!in_array($curPt, ['all', 'free', 'paid'], true)) {
                $curPt = 'all';
            }
            $dfHtml = '<div class="input-group bmargin col-lg-12">'
                . '<span class="input-group-addon"><i class="fa fa-calendar-check-o"></i></span>'
                . '<select name="date_filter" id="eventDateFilter" class="form-control" aria-label="Event Date Filter">'
                . '<option value="all"' . ($curDf === 'all' ? ' selected' : '') . '>All Dates</option>'
                . '<option value="upcoming"' . ($curDf === 'upcoming' ? ' selected' : '') . '>Upcoming</option>'
                . '<option value="weekend"' . ($curDf === 'weekend' ? ' selected' : '') . '>This Weekend</option>'
                . '<option value="pick"' . ($curDf === 'pick' ? ' selected' : '') . '>Pick Date</option>'
                . '</select></div>'
                . '<div class="input-group dateRange bmargin col-lg-12" id="eventDateRangeGroup"' . ($curDf !== 'pick' ? ' style="display:none;"' : '') . '>'
                . '<span class="input-group-addon"><i class="fa fa-calendar"></i></span>'
                . '<input class="form-control daterange" type="text" id="eventDateRangeInput" placeholder="Select Date Range" value="' . mp_e($dateRangeQuery) . '" name="daterange"' . ($curDf !== 'pick' ? ' disabled' : '') . '>'
                . '</div>';
            $html = preg_replace('/<div class="input-group dateRange bmargin col-lg-12">[\s\S]*?<\/div>/i', $dfHtml, $html, 1);

            $ptAndReset = '<div class="input-group bmargin col-lg-12">'
                . '<span class="input-group-addon"><i class="fa fa-tag"></i></span>'
                . '<select name="price_type" id="eventPriceType" class="form-control" aria-label="Event Price Filter">'
                . '<option value="all"' . ($curPt === 'all' ? ' selected' : '') . '>All Prices</option>'
                . '<option value="free"' . ($curPt === 'free' ? ' selected' : '') . '>Free</option>'
                . '<option value="paid"' . ($curPt === 'paid' ? ' selected' : '') . '>Paid</option>'
                . '</select></div>'
                . '<div class="col-md-12 nopad">'
                . '<button type="submit" class="btn btn-primary btn-block">Search Now</button>'
                . '<a href="' . mp_e($basePath) . '/events" id="eventResetFiltersBtn" class="btn btn-default btn-block tmargin">Reset Filters</a>'
                . '</div>'
                . '<script>(function(){function s(){var e=document.getElementById("eventDateFilter"),g=document.getElementById("eventDateRangeGroup"),i=document.getElementById("eventDateRangeInput");if(!e||!g||!i)return;if(e.value==="pick"){g.style.display="";i.disabled=false;}else{g.style.display="none";i.disabled=true;i.value="";}}var el=document.getElementById("eventDateFilter");if(el){el.addEventListener("change",s);s();}})();</script>';
            $html = preg_replace('/<div class="col-md-12 nopad">\s*<button type="submit" class="btn btn-primary btn-block">[^<]*<\/button>\s*<\/div>/i', $ptAndReset, $html, 1);

            $headingMap = ['all' => 'All Events', 'upcoming' => 'Upcoming Events', 'weekend' => 'This Weekend Events', 'pick' => 'Events'];
            if (isset($headingMap[$curDf]) && in_array(trim((string)$pageH1), ['Upcoming Events', 'Events', 'All Events', ''], true)) {
                $pageH1 = $headingMap[$curDf];
            }

            // Task 35: Render event-stepwise-filters widget on Event results pages only
            $stepwiseHtml = mp_render_event_stepwise_widget_html(
                $pdo ?? null,
                is_array($cat ?? null) ? $cat : ['data_id' => 8, 'data_filename' => 'events', 'form_name' => 'event_fields'],
                $basePath,
                $html
            );
            if (function_exists('bd_render_upcoming_events_sidebar_html') && stripos($stepwiseHtml, 'Upcoming Events') === false && stripos($html, 'Upcoming Events') === false) {
                $stepwiseHtml .= bd_render_upcoming_events_sidebar_html($pdo ?? null, $basePath);
            }
            if (preg_match('/(<div class=["\']module newsletter-sign-up-form["\']>)/i', $html)) {
                $html = preg_replace('/(<div class=["\']module newsletter-sign-up-form["\']>)/i', $stepwiseHtml . '$1', $html, 1);
            } elseif (preg_match('/(<div class=["\']module member-join-offer["\']>[\s\S]*?<\/div>)/i', $html)) {
                $html = preg_replace('/(<div class=["\']module member-join-offer["\']>[\s\S]*?<\/div>)/i', '$1' . $stepwiseHtml, $html, 1);
            }
            $html = str_replace(
                '$(\'.grid-container\').masonry(\'destroy\');',
                'if ($(\'.grid-container\').data(\'masonry\')) { $(\'.grid-container\').masonry(\'destroy\'); }',
                $html
            );
            $html = str_replace(
                '$(\'.grid-container\').masonry({',
                'if (!$(\'.grid-container\').hasClass(\'ev-grid-mode\')) $(\'.grid-container\').masonry({',
                $html
            );
        }

        if ($dataId !== 8) {
            $html = preg_replace('/<style[^>]*>\s*\.add-to-calendar-widget-dropdown[\s\S]*?<\/style>/i', '', $html);
            $html = preg_replace('/<div\s+class=["\'][^"\']*add-to-calendar-widget[^"\']*["\'][\s\S]*?<div\s+class=["\']clear["\']\s*><\/div>\s*<\/div>/i', '', $html);
            $html = preg_replace('/<div\s+class=["\'][^"\']*event-date-info[^"\']*["\']>[\s\S]*?<\/div>\s*<\/div>/i', '', $html);
        }

        // Apply Tab 4: Detail Page Code (search_results_layout)
        if ($detailPageCode !== '' && function_exists('renderPostDetailLayout')) {
            $renderedDetail = renderPostDetailLayout($detailPageCode, array_merge($found, $tok), $cat ?: [], $GLOBALS['w'] ?? []);
            if ($dataId === 8 && $renderedDetail !== '') {
                $startDateDisp = mp_d($found['post_start_date'] ?? '');
                $endDateDisp = mp_d($found['post_expire_date'] ?? '');
                $evTimeExtra = !empty($found['additional_fields']) ? (is_array($found['additional_fields']) ? $found['additional_fields'] : json_decode((string)$found['additional_fields'], true)) : [];
                if (!is_array($evTimeExtra)) { $evTimeExtra = []; }
                $startTimeDisp = trim((string)($found['start_time'] ?? ($evTimeExtra['start_time'] ?? '')));
                $endTimeDisp   = trim((string)($found['end_time'] ?? ($evTimeExtra['end_time'] ?? '')));
                $evAllDayFlag  = trim((string)($found['event_all_day'] ?? ($evTimeExtra['event_all_day'] ?? '')));
                if (($startTimeDisp === '' || $endTimeDisp === '') && !empty($found['post_id']) && !empty($pdo)) {
                    try {
                        $stTm = $pdo->prepare("SELECT `key`, `value` FROM users_meta WHERE `database`='data_posts' AND database_id=? AND `key` IN ('start_time','end_time','event_all_day')");
                        $stTm->execute([(int)$found['post_id']]);
                        foreach ($stTm->fetchAll(PDO::FETCH_ASSOC) as $tmRow) {
                            $tk = (string)($tmRow['key'] ?? '');
                            $tv = trim((string)($tmRow['value'] ?? ''));
                            if ($tk === 'start_time' && $startTimeDisp === '') { $startTimeDisp = $tv; }
                            elseif ($tk === 'end_time' && $endTimeDisp === '') { $endTimeDisp = $tv; }
                            elseif ($tk === 'event_all_day' && $evAllDayFlag === '') { $evAllDayFlag = $tv; }
                        }
                    } catch (\Throwable $e) {}
                }
                if ($evAllDayFlag === '1') {
                    $startTimeDisp = '';
                    $endTimeDisp = '';
                } else {
                    foreach ([&$startTimeDisp, &$endTimeDisp] as &$tRef) {
                        if ($tRef !== '') {
                            $tNorm = preg_replace('/\s*:\s*/', ':', $tRef);
                            $ts = strtotime($tNorm);
                            $tRef = ($ts !== false) ? date('g:i A', $ts) : $tNorm;
                        }
                    }
                    unset($tRef);
                }
                if ($startDateDisp !== '' || $endDateDisp !== '' || $startTimeDisp !== '' || $endTimeDisp !== '') {
                    $dateColsHtml = '<div class="row">';
                    $dateColsHtml .= '<div class="col-xs-6 col-sm-3 xs-bmargin">' . ($startDateDisp !== '' ? '<b><i class="fa fa-calendar"></i> Start Date</b><br>' . mp_e($startDateDisp) : '') . '</div>';
                    $dateColsHtml .= '<div class="col-xs-6 col-sm-3 xs-bmargin">' . ($startTimeDisp !== '' ? '<b><i class="fa fa-clock-o"></i> Start Time</b><br>' . mp_e($startTimeDisp) : '') . '</div>';
                    $dateColsHtml .= '<div class="col-xs-6 col-sm-3">' . ($endDateDisp !== '' ? '<b><i class="fa fa-calendar"></i> End Date</b><br>' . mp_e($endDateDisp) : '') . '</div>';
                    $dateColsHtml .= '<div class="col-xs-6 col-sm-3">' . ($endTimeDisp !== '' ? '<b><i class="fa fa-clock-o"></i> End Time</b><br>' . mp_e($endTimeDisp) : '') . '</div>';
                    $dateColsHtml .= '</div>';
                    $renderedDetail = preg_replace(
                        '/(<div\b[^>]*class=["\'][^"\']*event-date-info[^"\']*["\'][^>]*>)\s*(<\/div>)/is',
                        '$1' . $dateColsHtml . '$2',
                        $renderedDetail,
                        1
                    );
                }
            }
            // Task 57: Property Detail price, deposit, Sell/Rent status & applicable facts (Localhost only)
            if ($dataId === 12 && $renderedDetail !== '') {
                $t57Gid = (int)($found['group_id'] ?? 0);
                $t57Meta = [];
                if ($t57Gid > 0 && !empty($pdo)) {
                    try {
                        $st57 = $pdo->prepare("SELECT `key`, `value` FROM `users_meta` WHERE `database` = 'users_portfolio_groups' AND `database_id` = ?");
                        $st57->execute([$t57Gid]);
                        foreach ($st57->fetchAll(PDO::FETCH_ASSOC) ?: [] as $mr57) {
                            $t57Meta[(string)$mr57['key']] = trim((string)($mr57['value'] ?? ''));
                        }
                    } catch (\Throwable $e57) {}
                }
                $t57Get = function ($k) use ($found, $t57Meta) {
                    if (isset($t57Meta[$k]) && $t57Meta[$k] !== '') return $t57Meta[$k];
                    return trim((string)($found[$k] ?? ''));
                };
                $t57Inr = function ($num) {
                    $abs = abs((float)$num);
                    $intPart = (string)(int)floor($abs);
                    $decPart = round($abs - floor($abs), 2);
                    if (strlen($intPart) > 3) {
                        $fmt = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($intPart, 0, -3)) . ',' . substr($intPart, -3);
                    } else {
                        $fmt = $intPart;
                    }
                    return $fmt . substr(number_format($decPart, 2, '.', ''), 1);
                };
                $t57Curr = (defined('SITE_CURRENCY') && SITE_CURRENCY !== '') ? SITE_CURRENCY : '₹';

                $t57StRaw  = strtolower(trim((string)($found['property_status'] ?? ($t57Meta['property_status'] ?? ''))));
                $t57IsRent = ($t57StRaw === 'sold' || $t57StRaw === 'for_rent' || strpos($t57StRaw, 'rent') !== false);
                $t57StLbl  = $t57IsRent ? 'For Rent' : (($t57StRaw === 'sell' || $t57StRaw === 'for_sale' || strpos($t57StRaw, 'sale') !== false) ? 'Sell' : trim((string)($found['property_status'] ?? '')));
                $t57Type   = trim((string)($found['property_type'] ?? ($t57Meta['property_type'] ?? '')));

                // Price & Deposit (Task 50 mappings: deposit shown ONLY for Rent)
                $t57PriceHtml = '';
                if ($t57IsRent) {
                    $rRaw = $t57Get('property_monthly_rent');
                    if ($rRaw === '' || (float)preg_replace('/[^0-9.]/', '', $rRaw) <= 0) {
                        $rRaw = trim((string)($found['property_price'] ?? ''));
                    }
                    $rClean = preg_replace('/[^0-9.]/', '', $rRaw);
                    if ($rClean !== '' && (float)$rClean > 0) {
                        $t57PriceHtml .= '<span class="h4 nomargin bold">' . mp_e($t57Curr . $t57Inr((float)$rClean)) . ' <small style="color:inherit;font-weight:500;">/ month</small></span>';
                    }
                    $dClean = preg_replace('/[^0-9.]/', '', $t57Get('property_deposit'));
                    if ($dClean !== '' && (float)$dClean > 0) {
                        $t57PriceHtml .= '<span class="inline-block" style="margin-left:14px;font-size:13px;font-weight:500;opacity:0.95;">Security Deposit: <b>' . mp_e($t57Curr . $t57Inr((float)$dClean)) . '</b></span>';
                    }
                } else {
                    $sRaw = $t57Get('post_promo');
                    if ($sRaw === '' || (float)preg_replace('/[^0-9.]/', '', $sRaw) <= 0) {
                        $sRaw = trim((string)($found['property_price'] ?? ''));
                    }
                    $sClean = preg_replace('/[^0-9.]/', '', $sRaw);
                    if ($sClean !== '' && (float)$sClean > 0) {
                        $t57PriceHtml .= '<span class="h4 nomargin bold">' . mp_e($t57Curr . $t57Inr((float)$sClean)) . '</span>';
                    }
                }
                $t57BadgeText = trim($t57Type . ' ' . $t57StLbl);
                $t57BannerInner = $t57PriceHtml
                    . ($t57BadgeText !== '' ? '<span class="pull-right badge">' . mp_e($t57BadgeText) . '</span>' : '')
                    . '<div class="clearfix"></div>';
                $renderedDetail = preg_replace(
                    '/(<div\s+class="btn-sm fpad bg-primary nomargin no-radius-bottom">)[\s\S]*?(<\/div>\s*<div\s+class="clearfix"><\/div>\s*<\/div>)/i',
                    '$1' . $t57BannerInner . '$2',
                    $renderedDetail,
                    1
                );

                // Replace raw property labels and render applicable Residential / Commercial specs
                $t57Cat    = $t57Get('property_category');
                $t57IsComm = (strcasecmp($t57Cat, 'Commercial') === 0);
                $t57Items  = [];
                if ($t57IsComm) {
                    $fl = preg_replace('/[^0-9.]/', '', $t57Get('property_floor_area'));
                    $pk = preg_replace('/[^0-9.]/', '', $t57Get('property_parking'));
                    $ws = preg_replace('/[^0-9.]/', '', $t57Get('property_washrooms'));
                    if ($fl !== '' && (float)$fl > 0) $t57Items[] = '<b><i class="fa fa-cube"></i> Floor Area:</b> ' . mp_e(number_format((float)$fl)) . ' Sqft';
                    if ($pk !== '' && is_numeric($pk)) $t57Items[] = '<b><i class="fa fa-car"></i> Parking:</b> ' . mp_e(number_format((float)$pk));
                    if ($ws !== '' && is_numeric($ws)) $t57Items[] = '<b><i class="fa fa-male"></i> Washrooms:</b> ' . mp_e(number_format((float)$ws));
                } else {
                    $bd = $t57Get('property_beds');
                    $bt = $t57Get('property_baths');
                    $sq = preg_replace('/[^0-9.]/', '', $t57Get('property_sqr_foot'));
                    $pk = preg_replace('/[^0-9.]/', '', $t57Get('property_parking'));
                    if ($bd !== '' && is_numeric($bd)) $t57Items[] = '<b><i class="fa fa-bed"></i> Beds:</b> ' . mp_e(number_format((float)$bd));
                    if ($bt !== '' && is_numeric($bt)) $t57Items[] = '<b><i class="fa fa-bath"></i> Baths:</b> ' . mp_e(rtrim(rtrim(number_format((float)$bt, 1, '.', ''), '0'), '.'));
                    if ($sq !== '' && (float)$sq > 0) $t57Items[] = '<b><i class="fa fa-cube"></i> Sqft:</b> ' . mp_e(number_format((float)$sq));
                    if ($pk !== '' && is_numeric($pk)) $t57Items[] = '<b><i class="fa fa-car"></i> Parking:</b> ' . mp_e(number_format((float)$pk));
                }
                if (!empty($t57Items)) {
                    $t57SpecsHtml = '<div class="pull-right xs-center-block xs-tmargin" id="property-applicable-specs">';
                    foreach ($t57Items as $i57 => $it57) {
                        $t57SpecsHtml .= '<span class="inline-block' . ($i57 < count($t57Items) - 1 ? ' rmargin' : '') . '">' . $it57 . '</span>';
                    }
                    $t57SpecsHtml .= '</div>';
                    if (strpos($renderedDetail, 'id="property-applicable-specs"') !== false) {
                        $renderedDetail = preg_replace('/<div[^>]*id="property-applicable-specs"[^>]*>[\s\S]*?<\/div>/i', $t57SpecsHtml, $renderedDetail, 1);
                    } else {
                        $renderedDetail = preg_replace('/(<div\s+class="col-md-12">\s*<div\s+class="btn-sm fpad bg-primary)/i', $t57SpecsHtml . '<div class="clearfix"></div>$1', $renderedDetail, 1);
                    }
                }
                $renderedDetail = str_replace(
                    ['Property Search Bedrooms', 'Property Search Bathrooms', 'Property Search Sq'],
                    ['Beds:', 'Baths:', 'Sqft:'],
                    $renderedDetail
                );
                // Task 61: Render synced property-featured-badge (Widget 202) on Property Detail page
                if (function_exists('bd_render_widget') && strpos($renderedDetail, 't61-featured-badge') === false) {
                    $t61PrevDc = $GLOBALS['dc'] ?? null;
                    $t61PrevGrp = $GLOBALS['group'] ?? null;
                    $GLOBALS['dc'] = $cat ?: ['data_id' => 12, 'data_filename' => 'properties'];
                    $GLOBALS['group'] = $found;
                    $t61DetailBadge = trim((string)bd_render_widget('property-featured-badge', [
                        'dc'    => $GLOBALS['dc'],
                        'group' => $GLOBALS['group'],
                        'w'     => $GLOBALS['w'] ?? [],
                    ]));
                    $GLOBALS['dc'] = $t61PrevDc;
                    $GLOBALS['group'] = $t61PrevGrp;
                    if ($t61DetailBadge !== '') {
                        $renderedDetail = $t61DetailBadge . $renderedDetail;
                    }
                }
                // Task 63: More Details button (next to Contact Member & Post Details sidebar card) from saved post_link
                $t63PostLink = '';
                $t63RawLink = trim((string)$t57Get('post_link'));
                if ($t63RawLink !== '') {
                    if (!preg_match('/^https?:\/\//i', $t63RawLink) && !preg_match('/^[a-z][a-z0-9+\-.]*:/i', $t63RawLink) && strpos($t63RawLink, '//') !== 0) {
                        $t63Candidate = 'https://' . ltrim($t63RawLink, '/');
                    } else {
                        $t63Candidate = $t63RawLink;
                    }
                    $t63Scheme = strtolower((string)(parse_url($t63Candidate, PHP_URL_SCHEME) ?? ''));
                    if (in_array($t63Scheme, ['http', 'https'], true) && filter_var($t63Candidate, FILTER_VALIDATE_URL)) {
                        $t63PostLink = $t63Candidate;
                    }
                }
                if ($t63PostLink !== '' && strpos($renderedDetail, 'data-t63-more-details="1"') === false) {
                    $t63EscUrl = mp_e($t63PostLink);
                    $t63BtnHtml = '<div class="col-sm-6 vmargin" data-t63-more-details="1">'
                        . '<a class="btn btn-primary btn-lg btn-block bold external-link-track" href="' . $t63EscUrl . '" target="_blank" rel="noopener noreferrer" style="background:#1e3260;border-color:#1e3260;color:#fff;font-weight:700;">'
                        . 'More Details <i class="fa fa-external-link" aria-hidden="true" style="margin-left:5px;"></i>'
                        . '</a>'
                        . '</div>';
                    // Convert full-width Contact Member col-sm-12 to col-sm-6 and insert More Details beside it
                    $renderedDetail = preg_replace(
                        '/(<div\s+class="col-sm-)12(\s+vmargin">\s*<a\s+[^>]*data-target="#contactModal"[^>]*>[\s\S]*?<\/a>[\s\S]*?<\/div>)/i',
                        '$' . '{1}6$2' . $t63BtnHtml,
                        $renderedDetail,
                        1
                    );
                    // Inject Post Details sidebar card placed right above Similar Properties / below Map
                    $t63SideCard = '<div id="t63-post-details-card" style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:16px 18px;margin-bottom:18px;box-shadow:0 1px 3px rgba(15,23,42,0.05);">'
                        . '<div style="font-size:16px;font-weight:700;color:#1f2937;margin-bottom:12px;display:flex;align-items:center;gap:7px;">'
                        . '<i class="fa fa-pencil-square-o" aria-hidden="true"></i> Post Details'
                        . '</div>'
                        . '<a href="' . $t63EscUrl . '" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-block bold external-link-track" style="background:#1e3260;border-color:#1e3260;color:#fff;font-weight:700;padding:10px 14px;border-radius:6px;">'
                        . 'More Details <i class="fa fa-external-link" aria-hidden="true" style="margin-left:5px;"></i>'
                        . '</a>'
                        . '</div>'
                        . '<script>(function(){'
                        . 'var c=document.getElementById("t63-post-details-card");if(!c)return;'
                        . 'function place(){'
                        . 'var sim=document.getElementById("property-similar-listings-module");'
                        . 'if(sim&&sim.parentNode){sim.parentNode.insertBefore(c,sim);return true;}'
                        . 'var side=document.querySelector(".member-sidebar, .col-md-4, .col-md-3, aside");'
                        . 'if(side){side.appendChild(c);return true;}'
                        . 'return false;}'
                        . 'if(!place()){document.addEventListener("DOMContentLoaded",place);setTimeout(place,150);}'
                        . '})();</script>';
                    $renderedDetail .= $t63SideCard;
                }
                // Task 59: Render synced property-similar-listings (Widget 200) into Related Posts sidebar slot
                if (function_exists('bd_render_widget') && strpos($renderedDetail, 'id="property-similar-listings-module"') === false) {
                    $t59PrevDc = $GLOBALS['dc'] ?? null;
                    $t59PrevGrp = $GLOBALS['group'] ?? null;
                    $GLOBALS['dc'] = $cat ?: ['data_id' => 12, 'data_filename' => 'properties'];
                    $GLOBALS['group'] = array_merge($found, $t57Meta);
                    $t59Html = (string)bd_render_widget('property-similar-listings', [
                        'dc'    => $GLOBALS['dc'],
                        'group' => $GLOBALS['group'],
                        'w'     => $GLOBALS['w'] ?? [],
                    ]);
                    $GLOBALS['dc'] = $t59PrevDc;
                    $GLOBALS['group'] = $t59PrevGrp;
                    if ($t59Html !== '') {
                        $t59Base = rtrim($basePath, '/');
                        $t59Html = str_replace(
                            ['src="/photos/', 'src="/images/', 'href="/properties/'],
                            ['src="' . $t59Base . '/photos/', 'src="' . $t59Base . '/images/', 'href="' . $t59Base . '/properties/'],
                            $t59Html
                        );
                        $renderedDetail .= $t59Html;
                    }
                }
                // Task 58: Render synced [form=property_visit_enquiry] (Form 111 containing Widget 199) below property description
                if (function_exists('renderBdFormShortcode') && strpos($renderedDetail, 'id="property-visit-enquiry-widget"') === false) {
                    $t58Base = rtrim($basePath, '/');
                    $t58PrevDc  = $GLOBALS['dc'] ?? null;
                    $t58PrevGrp = $GLOBALS['group'] ?? null;
                    $GLOBALS['dc']    = $cat ?: ['data_id' => 12, 'data_filename' => 'properties'];
                    $GLOBALS['group'] = array_merge($found, $t57Meta);
                    $t58Html = (string)renderBdFormShortcode('[form=property_visit_enquiry]', [
                        'action'    => $t58Base . '/api-contact-form.php',
                        'member_id' => (int)($found['user_id'] ?? 0),
                        'member'    => ['user_id' => (int)($found['user_id'] ?? 0)],
                        'theme'     => 'page',
                    ]);
                    $GLOBALS['dc']    = $t58PrevDc;
                    $GLOBALS['group'] = $t58PrevGrp;
                    if ($t58Html !== '') {
                        $t58Html .= '<script id="t58-local-ajax-js">(function(){'
                            . 'if(window.__t58LocalAjaxBound)return;'
                            . 'var w=document.getElementById("pveInquiryForm");'
                            . 'var b=document.getElementById("pveSubmitBtn");'
                            . 'var f=w?w.closest("form"):null;'
                            . 'if(!w||!b||!f)return;'
                            . 'window.__t58LocalAjaxBound=true;'
                            . 'var origBtn=b.innerHTML;'
                            . 'function showPveAlert(cls,msg){'
                            . '  var card=document.getElementById("property-visit-enquiry-widget");if(!card)return;'
                            . '  var old=card.querySelector(".t58-pve-ajax-alert");if(old)old.remove();'
                            . '  var d=document.createElement("div");d.className="alert "+cls+" t58-pve-alert t58-pve-ajax-alert";d.setAttribute("role","alert");d.textContent=msg;'
                            . '  var sub=card.querySelector(".t58-pve-sub");if(sub&&sub.parentNode)sub.parentNode.insertBefore(d,sub.nextSibling);else card.insertBefore(d,card.firstChild);'
                            . '}'
                            . 'f.addEventListener("submit",function(e){'
                            . '  if(e.defaultPrevented)return;'
                            . '  e.preventDefault();'
                            . '  var act=f.getAttribute("action")||"";'
                            . '  if(!act||act.indexOf("javascript:")===0){showPveAlert("alert-danger","Form endpoint is not configured.");b.disabled=false;b.innerHTML=origBtn;return;}'
                            . '  var fd=new FormData(f);'
                            . '  fetch(act,{method:"POST",headers:{"X-Requested-With":"XMLHttpRequest","Accept":"application/json"},body:fd})'
                            . '  .then(function(r){return r.text().then(function(t){try{return JSON.parse(t);}catch(_){throw new Error("Invalid server response (HTTP "+r.status+")");}});})'
                            . '  .then(function(data){'
                            . '    b.disabled=false;b.innerHTML=origBtn;'
                            . '    if(data&&data.status==="success"){'
                            . '      showPveAlert("alert-success",data.message||"Inquiry sent successfully.");'
                            . '      ["pve_name","pve_phone","pve_visit_date","pve_message"].forEach(function(id){var el=document.getElementById(id);if(el)el.value="";});'
                            . '    }else{'
                            . '      showPveAlert("alert-danger",(data&&data.message)?data.message:"Unable to submit inquiry. Please try again.");'
                            . '    }'
                            . '  })'
                            . '  .catch(function(err){'
                            . '    b.disabled=false;b.innerHTML=origBtn;'
                            . '    showPveAlert("alert-danger",err&&err.message?err.message:"Network error while submitting inquiry.");'
                            . '  });'
                            . '});'
                            . '})();</script>';
                        $renderedDetail .= $t58Html;
                    }
                }
                // Task 62: Render synced property-sidebar-inquiry (Widget 204) and property-sidebar-banner (Widget 203)
                if (function_exists('bd_render_widget')) {
                    $t62Base = rtrim($basePath, '/');
                    $t62PrevDc  = $GLOBALS['dc'] ?? null;
                    $t62PrevGrp = $GLOBALS['group'] ?? null;
                    $GLOBALS['dc']    = $cat ?: ['data_id' => 12, 'data_filename' => 'properties'];
                    $GLOBALS['group'] = $found;
                    if (strpos($renderedDetail, 'id="property-sidebar-inquiry-module"') === false) {
                        $t62InqHtml = (string)bd_render_widget('property-sidebar-inquiry', [
                            'dc'    => $GLOBALS['dc'],
                            'group' => $GLOBALS['group'],
                            'w'     => $GLOBALS['w'] ?? [],
                        ]);
                        if ($t62InqHtml !== '') {
                            $renderedDetail .= $t62InqHtml;
                        }
                    }
                    if (strpos($renderedDetail, 'id="property-sidebar-banner-module"') === false) {
                        $t62BanHtml = (string)bd_render_widget('property-sidebar-banner', [
                            'dc'    => $GLOBALS['dc'],
                            'group' => $GLOBALS['group'],
                            'w'     => $GLOBALS['w'] ?? [],
                        ]);
                        if ($t62BanHtml !== '') {
                            $t62BanHtml = str_replace('href="/properties"', 'href="' . $t62Base . '/properties"', $t62BanHtml);
                            $renderedDetail .= $t62BanHtml;
                        }
                    }
                    $GLOBALS['dc']    = $t62PrevDc;
                    $GLOBALS['group'] = $t62PrevGrp;
                }
            }
            $patternDetail = '/<div id="post-content">.*?<\/div>\s*(?=<style\b[^>]*>\s*\.comment_content_container|<div\b[^>]*id=["\']the-post-comments|\s*<\/div>\s*<\/div>\s*<\/main>)/is';
            if (preg_match($patternDetail, $html)) {
                $html = preg_replace($patternDetail, $renderedDetail, $html, 1);
            } elseif (preg_match('/(<div class=[\'"][^\'"]*post-detail-body[^\'"]*[\'"]>)/is', $html)) {
                $html = preg_replace('/(<div class=[\'"][^\'"]*post-detail-body[^\'"]*[\'"]>).*?(?=<div\b[^>]*id=["\']the-post-comments|\s*<\/div>\s*<\/div>\s*<\/main>)/is', '$1' . $renderedDetail, $html, 1);
            }
        }
    }
} else {
    // Single Post Types (Events, Articles, Blog, Coupons, Jobs, Videos, SoundCloud, Discussions, Sub Accounts)
    $posts = mp_load_single_posts($dataId);

    // Task 35: Build dynamic City list from active published events (data_id = 8) before filtering
    $eventStepwiseCities = [];
    if ($dataId === 8 && $slug === '') {
        $cityMap = [];
        $metaCityByPost = [];
        if ($pdo && !empty($posts)) {
            $postIdsForCity = array_values(array_filter(array_map(function ($p) {
                return (int)($p['post_id'] ?? 0);
            }, $posts)));
            if (!empty($postIdsForCity)) {
                try {
                    $inPlaceholders = implode(',', array_fill(0, count($postIdsForCity), '?'));
                    $stCities = $pdo->prepare("SELECT database_id, value FROM users_meta WHERE `database`='data_posts' AND `key`='city_ln' AND database_id IN ($inPlaceholders)");
                    $stCities->execute($postIdsForCity);
                    foreach ($stCities->fetchAll(PDO::FETCH_ASSOC) as $cRow) {
                        $metaCityByPost[(int)$cRow['database_id']] = trim((string)($cRow['value'] ?? ''));
                    }
                } catch (\Throwable $e) {}
            }
        }
        foreach ($posts as $p) {
            $pid = (int)($p['post_id'] ?? 0);
            $extra = !empty($p['additional_fields']) ? (is_array($p['additional_fields']) ? $p['additional_fields'] : json_decode((string)$p['additional_fields'], true)) : [];
            $cityVal = trim((string)($extra['city_ln'] ?? ($metaCityByPost[$pid] ?? '')));
            if ($cityVal === '') {
                $locRaw = trim((string)($p['post_location'] ?? ''));
                if ($locRaw !== '') {
                    $parts = array_values(array_filter(array_map('trim', explode(',', $locRaw)), function ($v) {
                        return $v !== '';
                    }));
                    $cnt = count($parts);
                    if ($cnt === 1 || $cnt === 2) {
                        $cityVal = ucwords(strtolower($parts[0]));
                    } elseif ($cnt >= 3) {
                        $cityVal = ucwords(strtolower($parts[$cnt - 2]));
                    }
                }
            }
            if ($cityVal !== '') {
                $normKey = strtolower($cityVal);
                if (!isset($cityMap[$normKey])) {
                    $cityMap[$normKey] = $cityVal;
                }
            }
        }
        $selCityParam = trim((string)($_GET['event_city'] ?? ''));
        if ($selCityParam !== '' && !isset($cityMap[strtolower($selCityParam)])) {
            $cityMap[strtolower($selCityParam)] = $selCityParam;
        }
        natcasesort($cityMap);
        $eventStepwiseCities = array_values($cityMap);
    }

    // Apply show_expire_post filter (Tab 3) — for Events (data_id=8), apply only when Upcoming is selected
    $eventDateFilter = 'all';
    if ($dataId === 8) {
        $eventDateFilter = strtolower(trim((string)($_GET['date_filter'] ?? '')));
        if ($eventDateFilter === '' && $dateRangeQuery !== '') {
            $eventDateFilter = 'pick';
        } elseif (!in_array($eventDateFilter, ['all', 'upcoming', 'weekend', 'pick'], true)) {
            $eventDateFilter = 'all';
        }
    }
    if (($dataId !== 8 && !$showExpirePost) || ($dataId === 8 && $eventDateFilter === 'upcoming')) {
        $now = date('YmdHis');
        $todayYmd = date('Ymd');
        $filtered = [];
        foreach ($posts as $p) {
            $rawExp = (string)($p['post_expire_date'] ?? '');
            $digits = preg_replace('/\D/', '', $rawExp);
            if ($digits === '' && $dataId === 8) {
                $digits = preg_replace('/\D/', '', (string)($p['post_start_date'] ?? ''));
            }
            if ($digits !== '' && (int)$digits > 0) {
                $len = strlen($digits);
                if ($len >= 8) {
                    $compareNow = substr($now, 0, min($len, 14));
                    $expPart = substr($digits, 0, min($len, 14));
                    if ($expPart < $compareNow || ($dataId === 8 && substr($digits, 0, 8) < $todayYmd)) {
                        continue;
                    }
                }
            }
            $filtered[] = $p;
        }
        $posts = $filtered;
    }

    // 1. Keyword Search filter (q / keyword / search_query)
    if ($searchQuery !== '') {
        $sq = mb_strtolower($searchQuery);
        $terms = array_values(array_filter(preg_split('/\s+/', $sq)));
        $posts = array_filter($posts, function ($p) use ($sq, $terms) {
            $extra = !empty($p['additional_fields']) ? (is_array($p['additional_fields']) ? $p['additional_fields'] : json_decode((string)$p['additional_fields'], true)) : [];
            $venue = (string)($p['post_venue'] ?? ($extra['post_venue'] ?? ''));
            $author = mp_author((int)($p['user_id'] ?? 0));

            $searchableText = mb_strtolower(implode(' ', [
                (string)($p['post_title'] ?? ''),
                (string)($p['post_content'] ?? ''),
                (string)($p['post_tags'] ?? ''),
                (string)($p['post_category'] ?? ''),
                $venue,
                (string)($p['post_location'] ?? ''),
                (string)($author['name'] ?? '')
            ]));

            if (strpos($searchableText, $sq) !== false) {
                return true;
            }
            foreach ($terms as $t) {
                if ($t !== '' && strpos($searchableText, $t) === false) {
                    return false;
                }
            }
            return !empty($terms);
        });
    }

    // 2. City / Location Search filter (location_value / location)
    if ($locationQuery !== '') {
        $lq = mb_strtolower($locationQuery);
        $rawParts = preg_split('/[,;\/]+/', $lq);
        $parts = array_values(array_filter(array_map('trim', $rawParts)));

        $posts = array_filter($posts, function ($p) use ($lq, $parts, $dataId, $pdo) {
            $pLoc = mb_strtolower(trim((string)($p['post_location'] ?? '')));
            if ($dataId === 8) {
                $extraLoc = !empty($p['additional_fields']) ? (is_array($p['additional_fields']) ? $p['additional_fields'] : json_decode((string)$p['additional_fields'], true)) : [];
                $metaLocParts = array_filter([
                    trim((string)($extraLoc['city_ln'] ?? '')),
                    trim((string)($extraLoc['state_ln'] ?? '')),
                    trim((string)($extraLoc['country_ln'] ?? '')),
                ]);
                if (empty($metaLocParts) && $pdo && !empty($p['post_id'])) {
                    try {
                        $stLoc = $pdo->prepare("SELECT `value` FROM users_meta WHERE `database`='data_posts' AND database_id=? AND `key` IN ('city_ln','state_ln','country_ln')");
                        $stLoc->execute([(int)$p['post_id']]);
                        $metaLocParts = array_filter(array_map('trim', $stLoc->fetchAll(PDO::FETCH_COLUMN) ?: []));
                    } catch (\Throwable $e) {}
                }
                if (!empty($metaLocParts)) {
                    $pLoc = trim($pLoc . ', ' . mb_strtolower(implode(', ', $metaLocParts)), ', ');
                }
            }
            if ($pLoc === '') {
                $author = mp_author((int)($p['user_id'] ?? 0));
                $pLoc = mb_strtolower(trim((string)($author['location'] ?? '')));
            }

            if ($pLoc === '') {
                return false;
            }

            if (strpos($pLoc, $lq) !== false || strpos($lq, $pLoc) !== false) {
                return true;
            }

            foreach ($parts as $part) {
                if ($part === '' || (count($parts) > 1 && in_array($part, ['india', 'usa', 'united states'], true))) {
                    continue;
                }
                if (strpos($pLoc, $part) !== false || strpos($part, $pLoc) !== false) {
                    return true;
                }
            }
            return false;
        });
    }

    // 3. Select Date Range filter (daterange / This Weekend / Pick Date) for Events
    if ($dataId === 8 && $eventDateFilter === 'weekend') {
        $wkDow = (int)date('N');
        $wkStartTs = time();
        $wkEndTs = time();
        if ($wkDow === 6) {
            $wkEndTs = strtotime('+1 day');
        } elseif ($wkDow !== 7) {
            $daysToSat = 6 - $wkDow;
            $wkStartTs = strtotime('+' . $daysToSat . ' days');
            $wkEndTs = strtotime('+' . ($daysToSat + 1) . ' days');
        }
        $dateRangeQuery = date('d/m/Y', $wkStartTs) . ' - ' . date('d/m/Y', $wkEndTs);
    } elseif ($dataId === 8 && ($eventDateFilter === 'all' || $eventDateFilter === 'upcoming')) {
        $dateRangeQuery = '';
    }
    if ($dateRangeQuery !== '') {
        $dateParts = explode(' - ', $dateRangeQuery);
        if (count($dateParts) === 1) {
            $dateParts[1] = $dateParts[0];
        }
        if (count($dateParts) >= 2) {
            $parseToYmd = function(string $s): string {
                $s = trim($s);
                if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $s, $m)) {
                    return sprintf('%04d%02d%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
                }
                if (preg_match('#^(\d{4})-(\d{1,2})-(\d{1,2})$#', $s, $m)) {
                    return sprintf('%04d%02d%02d', (int)$m[1], (int)$m[2], (int)$m[3]);
                }
                $d = preg_replace('/\D/', '', $s);
                if (strlen($d) >= 8) {
                    return substr($d, 0, 8);
                }
                $ts = strtotime($s);
                return $ts ? date('Ymd', $ts) : '';
            };

            $rangeStart = $parseToYmd($dateParts[0]);
            $rangeEnd = $parseToYmd($dateParts[1]);

            if ($rangeStart !== '' && $rangeEnd !== '') {
                $posts = array_filter($posts, function ($p) use ($rangeStart, $rangeEnd) {
                    $rawStart = preg_replace('/\D/', '', (string)($p['post_start_date'] ?? ''));
                    $rawEnd = preg_replace('/\D/', '', (string)($p['post_expire_date'] ?? ''));

                    $evStart = (strlen($rawStart) >= 8) ? substr($rawStart, 0, 8) : '';
                    $evEnd = (strlen($rawEnd) >= 8) ? substr($rawEnd, 0, 8) : '';

                    if ($evStart === '' && $evEnd === '') {
                        return true;
                    }
                    if ($evStart === '') $evStart = $evEnd;
                    if ($evEnd === '') $evEnd = $evStart;

                    return ($evEnd >= $rangeStart && $evStart <= $rangeEnd);
                });
            }
        }
    }

    // 4. Select Category filter (category)
    if (!empty($_GET['category'])) {
        $cats = is_array($_GET['category']) ? $_GET['category'] : [$_GET['category']];
        $cats = array_map('mb_strtolower', array_filter(array_map('trim', $cats)));
        if (!empty($cats)) {
            $posts = array_filter($posts, function ($p) use ($cats) {
                $cVal = mb_strtolower(trim((string)($p['post_category'] ?? '')));
                $tVal = mb_strtolower(trim((string)($p['post_tags'] ?? '')));
                foreach ($cats as $c) {
                    if ($c !== '' && (strpos($cVal, $c) !== false || strpos($tVal, $c) !== false || strpos($c, $cVal) !== false)) {
                        return true;
                    }
                }
                return false;
            });
        }
    }

    // 5. Price Filter (price slider + Event Free/Paid price_type)
    if ($dataId === 8 && !empty($_GET['price_type'])) {
        $eventPriceType = strtolower(trim((string)$_GET['price_type']));
        if ($eventPriceType === 'free' || $eventPriceType === 'paid') {
            $posts = array_filter($posts, function ($p) use ($eventPriceType, $pdo) {
                $extra = !empty($p['additional_fields']) ? (is_array($p['additional_fields']) ? $p['additional_fields'] : json_decode((string)$p['additional_fields'], true)) : [];
                $evType = strtolower(trim((string)($extra['event_type'] ?? '')));
                $rawPromo = trim((string)($extra['post_promo'] ?? ($p['post_price'] ?? '')));
                if (($evType === '' || $rawPromo === '') && $pdo && !empty($p['post_id'])) {
                    try {
                        $stPr = $pdo->prepare("SELECT `key`, `value` FROM users_meta WHERE `database`='data_posts' AND database_id=? AND `key` IN ('event_type','post_promo')");
                        $stPr->execute([(int)$p['post_id']]);
                        $prMap = $stPr->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
                        if ($evType === '' && isset($prMap['event_type'])) {
                            $evType = strtolower(trim((string)$prMap['event_type']));
                        }
                        if ($rawPromo === '' && isset($prMap['post_promo'])) {
                            $rawPromo = trim((string)$prMap['post_promo']);
                        }
                    } catch (\Throwable $e) {}
                }
                $cleanPromo = preg_replace('/[^0-9.]/', '', $rawPromo);
                $numPrice = ($cleanPromo !== '' && is_numeric($cleanPromo)) ? (float)$cleanPromo : 0.0;
                if ($eventPriceType === 'free') {
                    return ($numPrice <= 0.0 && $evType !== 'paid');
                }
                return ($numPrice > 0.0 || $evType === 'paid');
            });
        }
    }
    if ($enablePriceSlider && !empty($_GET['price'])) {
        $priceParts = preg_split('/[;,\-]/', (string)$_GET['price']);
        if (count($priceParts) >= 2 && is_numeric(trim($priceParts[0])) && is_numeric(trim($priceParts[1]))) {
            $pMin = (float)trim($priceParts[0]);
            $pMax = (float)trim($priceParts[1]);

            // For Events ($dataId === 8), full default range (e.g. 0 to 60000+) matches all prices
            $isDefaultFullRange = ($dataId === 8 && $pMin <= 0.0 && $pMax >= 60000.0);

            if (!$isDefaultFullRange) {
                $posts = array_filter($posts, function ($p) use ($pMin, $pMax, $dataId, $pdo) {
                    $rawP = '';
                    if ($dataId === 8) {
                        $extra = !empty($p['additional_fields']) ? (is_array($p['additional_fields']) ? $p['additional_fields'] : json_decode((string)$p['additional_fields'], true)) : [];
                        $rawP = trim((string)($extra['post_promo'] ?? ($p['post_price'] ?? '')));
                        if ($rawP === '' && $pdo && !empty($p['post_id'])) {
                            try {
                                $stPr = $pdo->prepare("SELECT `value` FROM users_meta WHERE `database`='data_posts' AND database_id=? AND `key`='post_promo' LIMIT 1");
                                $stPr->execute([(int)$p['post_id']]);
                                $rawP = trim((string)$stPr->fetchColumn());
                            } catch (\Throwable $e) {}
                        }
                    } else {
                        if (isset($p['post_price']) && is_numeric($p['post_price'])) {
                            $rawP = (string)$p['post_price'];
                        } elseif (!empty($p['additional_fields'])) {
                            $extra = is_array($p['additional_fields']) ? $p['additional_fields'] : json_decode((string)$p['additional_fields'], true);
                            if (!empty($extra['post_promo'])) {
                                $rawP = (string)$extra['post_promo'];
                            }
                        }
                    }
                    $cleanP = preg_replace('/[^0-9.]/', '', $rawP);
                    $price = ($cleanP !== '' && is_numeric($cleanP)) ? (float)$cleanP : 0.0;
                    return ($price >= $pMin && $price <= $pMax);
                });
            }
        }
    }

    // 6. Task 35: Step-wise Event Filters (event_city + venue_type: venue / online)
    if ($dataId === 8) {
        $eventStepCity = trim((string)($_GET['event_city'] ?? ''));
        $eventStepVenue = strtolower(trim((string)($_GET['venue_type'] ?? '')));
        if (!in_array($eventStepVenue, ['venue', 'online'], true)) {
            $eventStepVenue = '';
        }

        if ($eventStepCity !== '' || $eventStepVenue !== '') {
            $metaByPost = [];
            if ($pdo && !empty($posts)) {
                $postIdsForFilter = array_values(array_filter(array_map(function ($p) {
                    return (int)($p['post_id'] ?? 0);
                }, $posts)));
                if (!empty($postIdsForFilter)) {
                    try {
                        $inPlaceholders = implode(',', array_fill(0, count($postIdsForFilter), '?'));
                        $stMeta = $pdo->prepare("SELECT database_id, `key`, value FROM users_meta WHERE `database`='data_posts' AND `key` IN ('city_ln','event_venue_type','venue_type') AND database_id IN ($inPlaceholders)");
                        $stMeta->execute($postIdsForFilter);
                        foreach ($stMeta->fetchAll(PDO::FETCH_ASSOC) as $mRow) {
                            $metaByPost[(int)$mRow['database_id']][(string)$mRow['key']] = trim((string)($mRow['value'] ?? ''));
                        }
                    } catch (\Throwable $e) {}
                }
            }

            if ($eventStepCity !== '') {
                $posts = array_filter($posts, function ($p) use ($eventStepCity, $metaByPost) {
                    $pid = (int)($p['post_id'] ?? 0);
                    $extra = !empty($p['additional_fields']) ? (is_array($p['additional_fields']) ? $p['additional_fields'] : json_decode((string)$p['additional_fields'], true)) : [];
                    $cityLn = trim((string)($extra['city_ln'] ?? ($metaByPost[$pid]['city_ln'] ?? '')));
                    $postLoc = (string)($p['post_location'] ?? '');
                    return ($cityLn !== '' && strcasecmp($cityLn, $eventStepCity) === 0)
                        || ($postLoc !== '' && stripos($postLoc, $eventStepCity) !== false);
                });
            }

            if ($eventStepVenue !== '') {
                $posts = array_filter($posts, function ($p) use ($eventStepVenue, $metaByPost) {
                    $pid = (int)($p['post_id'] ?? 0);
                    $extra = !empty($p['additional_fields']) ? (is_array($p['additional_fields']) ? $p['additional_fields'] : json_decode((string)$p['additional_fields'], true)) : [];
                    $vtVal = strtolower(trim((string)($extra['event_venue_type'] ?? ($extra['venue_type'] ?? ($metaByPost[$pid]['event_venue_type'] ?? ($metaByPost[$pid]['venue_type'] ?? ''))))));
                    return ($vtVal === $eventStepVenue);
                });
            }
        }
    }

    // Apply category_order_by sorting (Tab 3)
    $posts = mp_sort_items(array_values($posts), $effectiveOrderBy);
    $totalCount = count($posts);
    $allPosts = $posts;
    $totalPages = ($perPage > 0) ? max(1, (int)ceil($totalCount / $perPage)) : 1;

    // Handle AJAX request for Insta-Load infinite scrolling
    if ($slug === '' && isset($_GET['ajax']) && (string)$_GET['ajax'] === '1') {
        $ajaxPage = max(1, (int)($_GET['page'] ?? 1));
        $ajaxOffset = ($ajaxPage - 1) * $perPage;
        $ajaxSliced = array_slice($allPosts, $ajaxOffset, $perPage);

        $ajaxItemsHtml = '';
        foreach ($ajaxSliced as $p) {
            $ajaxItemsHtml .= mp_render_single_post_item($p, $searchLoopCode, $cat ?: [], $GLOBALS['w'] ?? [], $tplDir, $postTypeSlug);
        }

        $ajaxItemsHtml = str_replace('{{ASSETS}}', $basePath . '/member-posts/assets', $ajaxItemsHtml);
        $ajaxItemsHtml = str_replace(
            ['https://stitchshe.directoryup.com/', 'https://stitchshe.directoryup.com', 'http://stitchshe.directoryup.com/', 'http://stitchshe.directoryup.com'],
            [$basePath . '/', $basePath, $basePath . '/', $basePath],
            $ajaxItemsHtml
        );

        $pinsHtml = '';
        $canShowMapPins = ($dataId === 8) ? $enableResultsMap : ($enableResultsMap && $displayMap);
        if ($canShowMapPins) {
            $pinsHtml = mp_render_pins_html($ajaxSliced, $postTypeSlug, (int)$dataId);
        }

        $currentAmount = min($ajaxOffset + count($ajaxSliced), $totalCount);

        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        echo json_encode([
            'success' => true,
            'page' => $ajaxPage,
            'totalPages' => $totalPages,
            'count' => count($ajaxSliced),
            'total' => $totalCount,
            'currentAmount' => $currentAmount,
            'html' => $ajaxItemsHtml,
            'pinsHtml' => $pinsHtml
        ]);
        exit;
    }

    if ($slug === '') {
        if ($paginationOption === '0') {
            $currentPage = max(1, (int)($_GET['page'] ?? 1));
            if ($currentPage > $totalPages && $totalPages > 0) {
                $currentPage = $totalPages;
            }
            $offset = ($currentPage - 1) * $perPage;
        } else {
            $currentPage = 1;
            $offset = 0;
        }

        $slicedPosts = array_slice($allPosts, $offset, $perPage);
        $items = '';
        foreach ($slicedPosts as $p) {
            $items .= mp_render_single_post_item($p, $searchLoopCode, $cat ?: [], $GLOBALS['w'] ?? [], $tplDir, $postTypeSlug);
        }
        $posts = $slicedPosts;
        $n = (string)count($slicedPosts);

        $startNum = $totalCount > 0 ? ($offset + 1) : 0;
        $endNum = min($offset + count($slicedPosts), $totalCount);

        if ($totalCount === 0) {
            $items = '<div class="alert alert-no-results" role="alert" style="background-color: #D1D4DD; border: 1px solid #C4C8D2; color: #2C3E50; border-radius: 4px; padding: 8px 15px; margin: 0 0 25px 0; font-size: 14px; font-weight: 400; width: 100%; box-sizing: border-box; display: flex; align-items: center; min-height: 38px;"><i class="fa fa-info-circle bi bi-info-circle-fill" style="color: #1E263C; font-size: 15px; margin-right: 8px; flex-shrink: 0; line-height: 1;"></i><span style="color: #2C3E50; font-size: 14px; font-weight: 400; line-height: 1.4;">Sorry, we did not find any results for your search.</span></div>';
        }

        $listTpl = $tplDir . 'events-list' . ($member ? '-member' : '') . '.html';
        if (!is_file($listTpl)) { $listTpl = $tplDir . 'events-list.html'; }
        $html = strtr((string)file_get_contents($listTpl), [
            '{{ITEMS}}' => $items, '{{CUR}}' => (string)$endNum, '{{TOTAL}}' => (string)$totalCount
        ]);
        $html = mp_safe_replace_post_type($html, $postTypeName, $postTypeSlug);
        if ($dataId === 8) {
            $curDf = $eventDateFilter;
            $curPt = strtolower(trim((string)($_GET['price_type'] ?? 'all')));
            if (!in_array($curPt, ['all', 'free', 'paid'], true)) {
                $curPt = 'all';
            }
            $dfHtml = '<div class="input-group bmargin col-lg-12">'
                . '<span class="input-group-addon"><i class="fa fa-calendar-check-o"></i></span>'
                . '<select name="date_filter" id="eventDateFilter" class="form-control" aria-label="Event Date Filter">'
                . '<option value="all"' . ($curDf === 'all' ? ' selected' : '') . '>All Dates</option>'
                . '<option value="upcoming"' . ($curDf === 'upcoming' ? ' selected' : '') . '>Upcoming</option>'
                . '<option value="weekend"' . ($curDf === 'weekend' ? ' selected' : '') . '>This Weekend</option>'
                . '<option value="pick"' . ($curDf === 'pick' ? ' selected' : '') . '>Pick Date</option>'
                . '</select></div>'
                . '<div class="input-group dateRange bmargin col-lg-12" id="eventDateRangeGroup"' . ($curDf !== 'pick' ? ' style="display:none;"' : '') . '>'
                . '<span class="input-group-addon"><i class="fa fa-calendar"></i></span>'
                . '<input class="form-control daterange" type="text" id="eventDateRangeInput" placeholder="Select Date Range" value="' . mp_e($dateRangeQuery) . '" name="daterange"' . ($curDf !== 'pick' ? ' disabled' : '') . '>'
                . '</div>';
            $html = preg_replace('/<div class="input-group dateRange bmargin col-lg-12">[\s\S]*?<\/div>/i', $dfHtml, $html, 1);

            $ptAndReset = '<div class="input-group bmargin col-lg-12">'
                . '<span class="input-group-addon"><i class="fa fa-tag"></i></span>'
                . '<select name="price_type" id="eventPriceType" class="form-control" aria-label="Event Price Filter">'
                . '<option value="all"' . ($curPt === 'all' ? ' selected' : '') . '>All Prices</option>'
                . '<option value="free"' . ($curPt === 'free' ? ' selected' : '') . '>Free</option>'
                . '<option value="paid"' . ($curPt === 'paid' ? ' selected' : '') . '>Paid</option>'
                . '</select></div>'
                . '<div class="col-md-12 nopad">'
                . '<button type="submit" class="btn btn-primary btn-block">Search Now</button>'
                . '<a href="' . mp_e($basePath) . '/events" id="eventResetFiltersBtn" class="btn btn-default btn-block tmargin">Reset Filters</a>'
                . '</div>'
                . '<script>(function(){function s(){var e=document.getElementById("eventDateFilter"),g=document.getElementById("eventDateRangeGroup"),i=document.getElementById("eventDateRangeInput");if(!e||!g||!i)return;if(e.value==="pick"){g.style.display="";i.disabled=false;}else{g.style.display="none";i.disabled=true;i.value="";}}var el=document.getElementById("eventDateFilter");if(el){el.addEventListener("change",s);s();}})();</script>';
            $html = preg_replace('/<div class="col-md-12 nopad">\s*<button type="submit" class="btn btn-primary btn-block">[^<]*<\/button>\s*<\/div>/i', $ptAndReset, $html, 1);

            $headingMap = ['all' => 'All Events', 'upcoming' => 'Upcoming Events', 'weekend' => 'This Weekend Events', 'pick' => 'Events'];
            if (isset($headingMap[$curDf]) && in_array(trim((string)$pageH1), ['Upcoming Events', 'Events', 'All Events', ''], true)) {
                $pageH1 = $headingMap[$curDf];
            }

            // Task 35: Render event-stepwise-filters widget on Event results pages only
            $stepwiseHtml = mp_render_event_stepwise_widget_html(
                $pdo ?? null,
                is_array($cat ?? null) ? $cat : ['data_id' => 8, 'data_filename' => 'events', 'form_name' => 'event_fields'],
                $basePath,
                $html
            );
            if (function_exists('bd_render_upcoming_events_sidebar_html') && stripos($stepwiseHtml, 'Upcoming Events') === false && stripos($html, 'Upcoming Events') === false) {
                $stepwiseHtml .= bd_render_upcoming_events_sidebar_html($pdo ?? null, $basePath);
            }
            if (preg_match('/(<div class=["\']module newsletter-sign-up-form["\']>)/i', $html)) {
                $html = preg_replace('/(<div class=["\']module newsletter-sign-up-form["\']>)/i', $stepwiseHtml . '$1', $html, 1);
            } elseif (preg_match('/(<div class=["\']module member-join-offer["\']>[\s\S]*?<\/div>)/i', $html)) {
                $html = preg_replace('/(<div class=["\']module member-join-offer["\']>[\s\S]*?<\/div>)/i', '$1' . $stepwiseHtml, $html, 1);
            }
            $html = str_replace(
                '$(\'.grid-container\').masonry(\'destroy\');',
                'if ($(\'.grid-container\').data(\'masonry\')) { $(\'.grid-container\').masonry(\'destroy\'); }',
                $html
            );
            $html = str_replace(
                '$(\'.grid-container\').masonry({',
                'if (!$(\'.grid-container\').hasClass(\'ev-grid-mode\')) $(\'.grid-container\').masonry({',
                $html
            );
        }
        $html = preg_replace('/Showing\s+1\s*-/i', 'Showing ' . $startNum . ' -', $html);
        $html = preg_replace('/<span class=["\']current__amount__js["\']>.*?<\/span>/i', '<span class="current__amount__js">' . $endNum . '</span>', $html);
        $html = preg_replace('/<span class=["\']total__js["\']>.*?<\/span>/i', '<span class="total__js">' . $totalCount . '</span>', $html);
        if ($totalCount === 1) {
            $html = preg_replace('/(<span class=["\']total__js["\']>\s*1\s*<\/span>\s*)Results\b/i', '$1Result', $html);
        } else {
            $html = preg_replace('/(<span class=["\']total__js["\']>\s*\d+\s*<\/span>\s*)Result\b(?!\w)/i', '$1Results', $html);
        }
    } else {
        $found = null;
        foreach ($posts as $p) {
            if (basename((string)($p['post_filename'] ?? '')) === basename($slug) || (int)($p['post_id'] ?? 0) === (int)$slug) {
                $found = $p;
                break;
            }
        }
        if (!$found && $pdo) {
            try {
                $stF = $pdo->prepare("SELECT * FROM data_posts WHERE data_id = ? AND (post_filename = ? OR post_filename LIKE ? OR post_id = ?) LIMIT 1");
                $stF->execute([$dataId, $slug, '%' . $slug, (int)$slug]);
                $found = $stF->fetch(PDO::FETCH_ASSOC) ?: null;
            } catch (\Throwable $e) {}
        }
        if (!$found) {
            http_response_code(404);
            echo htmlspecialchars($postTypeName) . ' not found';
            exit;
        }
        if (function_exists('bd_can_member_view_post_type') && !bd_can_member_view_post_type($dataId, [], $pdo)) {
            $viewerUid = (int)($_SESSION['user_id'] ?? 0);
            if ($viewerUid <= 0 || (int)($found['user_id'] ?? 0) !== $viewerUid) {
                $mpDenyView($postTypeName, $basePath);
            }
        }

        // Apply Tab 4: Allow Live Links In The Post Body
        $authorUser = function_exists('getUser') ? getUser((int)$found['user_id']) : [];
        $subId = (int)($authorUser['subscription_id'] ?? $authorUser['level'] ?? 1);
        $authorPlan = function_exists('getSubscription') ? getSubscription($subId) : [];

        if (!$allowPostLinks) {
            $found['post_content'] = preg_replace('/<a\b[^>]*>(.*?)<\/a>/is', '$1', (string)($found['post_content'] ?? ''));
            $found['post_content'] = preg_replace('/<\/?a\b[^>]*>/is', '', (string)$found['post_content']);
        } else {
            if (function_exists('bd_format_live_links')) {
                $found['post_content'] = bd_format_live_links((string)($found['post_content'] ?? ''), true, $authorPlan);
            }
        }

        $tags = '';
        foreach (array_filter(array_map('trim', explode(',', (string)($found['post_tags'] ?? '')))) as $t) {
            $tags .= '<a role="button" tabindex="0" style="cursor:pointer" data-search-path="' . mp_e($postTypeSlug) . '" data-search-q="' . mp_e($t) . '" title="' . mp_e($t) . '">' . mp_e($t) . '</a> ';
        }
        $tok = mp_event_tokens($found, $postTypeSlug);
        $tok['{{DESC}}'] = $found['post_content'];
        $tok['post_content'] = $found['post_content'];
        if (!$allowPostLinks) {
            $tok['{{DESC}}'] = preg_replace('/<a\b[^>]*>(.*?)<\/a>/is', '$1', (string)($tok['{{DESC}}'] ?? ''));
            $tok['{{DESC}}'] = preg_replace('/<\/?a\b[^>]*>/is', '', (string)$tok['{{DESC}}']);
            $tok['{{EXCERPT}}'] = preg_replace('/<a\b[^>]*>(.*?)<\/a>/is', '$1', (string)($tok['{{EXCERPT}}'] ?? ''));
            $tok['{{EXCERPT}}'] = preg_replace('/<\/?a\b[^>]*>/is', '', (string)$tok['{{EXCERPT}}']);
        } else {
            if (function_exists('bd_format_live_links')) {
                $tok['{{DESC}}'] = bd_format_live_links((string)($tok['{{DESC}}'] ?? ''), true, $authorPlan);
            }
        }
        $tok['{{TAGS_BLOCK}}'] = $tags !== '' ? '<div class="tags"> ' . $tags . '</div>' : '<div class="tags"></div>';

        // Additional Media Embeds (Video or SoundCloud)
        $extra = !empty($found['additional_fields']) ? (is_string($found['additional_fields']) ? json_decode($found['additional_fields'], true) : $found['additional_fields']) : [];
        if ($dataId === 13) { // Video embed
            $vUrl = !empty($found['post_video']) ? $found['post_video'] : ($extra['post_video'] ?? ($extra['video_url'] ?? ''));
            if ($vUrl && preg_match('/(?:youtube\.com\/(?:watch\?(?:.*?&)?v=|embed\/)|youtu\.be\/)([a-zA-Z0-9_-]+)/i', $vUrl, $vm)) {
                $tok['{{DESC}}'] = '<div style="margin-bottom:20px; aspect-ratio:16/9;"><iframe width="100%" height="100%" src="https://www.youtube.com/embed/' . $vm[1] . '" frameborder="0" allowfullscreen></iframe></div>' . $tok['{{DESC}}'];
            }
        } elseif ($dataId === 5) { // SoundCloud embed
            $aUrlRaw = !empty($found['post_org_url']) ? $found['post_org_url'] : ($extra['post_url'] ?? ($extra['audio_url'] ?? ''));
            if ($aUrlRaw) {
                $aUrl = urlencode($aUrlRaw);
                $tok['{{DESC}}'] = '<div style="margin-bottom:20px;"><iframe width="100%" height="166" scrolling="no" frameborder="no" allow="autoplay" src="https://w.soundcloud.com/player/?url=' . $aUrl . '&color=%23ff5500&auto_play=false&hide_related=false&show_comments=true&show_user=true&show_reposts=false&show_teaser=true"></iframe></div>' . $tok['{{DESC}}'];
            }
        }

        $detailTpl = $tplDir . 'event-detail' . ($member ? '-member' : '') . '.html';
        if (!is_file($detailTpl)) { $detailTpl = $tplDir . 'event-detail.html'; }
        $rawHtml = (string)file_get_contents($detailTpl);
        if ($dataId !== 8) {
            $rawHtml = preg_replace('/<style[^>]*>\s*\.add-to-calendar-widget-dropdown[\s\S]*?<\/style>/i', '', $rawHtml);
            $rawHtml = preg_replace('/<div\s+class=["\'][^"\']*add-to-calendar-widget[^"\']*["\'][\s\S]*?<div\s+class=["\']clear["\']\s*><\/div>\s*<\/div>/i', '', $rawHtml);
            $rawHtml = preg_replace('/<div\s+class=["\'][^"\']*event-date-info[^"\']*["\']>[\s\S]*?<\/div>\s*<\/div>/i', '', $rawHtml);
        }
        $html = strtr($rawHtml, $tok);
        $html = mp_safe_replace_post_type($html, $postTypeName, $postTypeSlug);
        if ($dataId === 8) {
            $curDf = $eventDateFilter;
            $curPt = strtolower(trim((string)($_GET['price_type'] ?? 'all')));
            if (!in_array($curPt, ['all', 'free', 'paid'], true)) {
                $curPt = 'all';
            }
            $dfHtml = '<div class="input-group bmargin col-lg-12">'
                . '<span class="input-group-addon"><i class="fa fa-calendar-check-o"></i></span>'
                . '<select name="date_filter" id="eventDateFilter" class="form-control" aria-label="Event Date Filter">'
                . '<option value="all"' . ($curDf === 'all' ? ' selected' : '') . '>All Dates</option>'
                . '<option value="upcoming"' . ($curDf === 'upcoming' ? ' selected' : '') . '>Upcoming</option>'
                . '<option value="weekend"' . ($curDf === 'weekend' ? ' selected' : '') . '>This Weekend</option>'
                . '<option value="pick"' . ($curDf === 'pick' ? ' selected' : '') . '>Pick Date</option>'
                . '</select></div>'
                . '<div class="input-group dateRange bmargin col-lg-12" id="eventDateRangeGroup"' . ($curDf !== 'pick' ? ' style="display:none;"' : '') . '>'
                . '<span class="input-group-addon"><i class="fa fa-calendar"></i></span>'
                . '<input class="form-control daterange" type="text" id="eventDateRangeInput" placeholder="Select Date Range" value="' . mp_e($dateRangeQuery) . '" name="daterange"' . ($curDf !== 'pick' ? ' disabled' : '') . '>'
                . '</div>';
            $html = preg_replace('/<div class="input-group dateRange bmargin col-lg-12">[\s\S]*?<\/div>/i', $dfHtml, $html, 1);

            $ptAndReset = '<div class="input-group bmargin col-lg-12">'
                . '<span class="input-group-addon"><i class="fa fa-tag"></i></span>'
                . '<select name="price_type" id="eventPriceType" class="form-control" aria-label="Event Price Filter">'
                . '<option value="all"' . ($curPt === 'all' ? ' selected' : '') . '>All Prices</option>'
                . '<option value="free"' . ($curPt === 'free' ? ' selected' : '') . '>Free</option>'
                . '<option value="paid"' . ($curPt === 'paid' ? ' selected' : '') . '>Paid</option>'
                . '</select></div>'
                . '<div class="col-md-12 nopad">'
                . '<button type="submit" class="btn btn-primary btn-block">Search Now</button>'
                . '<a href="' . mp_e($basePath) . '/events" id="eventResetFiltersBtn" class="btn btn-default btn-block tmargin">Reset Filters</a>'
                . '</div>'
                . '<script>(function(){function s(){var e=document.getElementById("eventDateFilter"),g=document.getElementById("eventDateRangeGroup"),i=document.getElementById("eventDateRangeInput");if(!e||!g||!i)return;if(e.value==="pick"){g.style.display="";i.disabled=false;}else{g.style.display="none";i.disabled=true;i.value="";}}var el=document.getElementById("eventDateFilter");if(el){el.addEventListener("change",s);s();}})();</script>';
            $html = preg_replace('/<div class="col-md-12 nopad">\s*<button type="submit" class="btn btn-primary btn-block">[^<]*<\/button>\s*<\/div>/i', $ptAndReset, $html, 1);

            $headingMap = ['all' => 'All Events', 'upcoming' => 'Upcoming Events', 'weekend' => 'This Weekend Events', 'pick' => 'Events'];
            if (isset($headingMap[$curDf]) && in_array(trim((string)$pageH1), ['Upcoming Events', 'Events', 'All Events', ''], true)) {
                $pageH1 = $headingMap[$curDf];
            }

            // Task 35: Render event-stepwise-filters widget on Event results pages only
            $stepwiseHtml = mp_render_event_stepwise_widget_html(
                $pdo ?? null,
                is_array($cat ?? null) ? $cat : ['data_id' => 8, 'data_filename' => 'events', 'form_name' => 'event_fields'],
                $basePath,
                $html
            );
            if (function_exists('bd_render_upcoming_events_sidebar_html') && stripos($stepwiseHtml, 'Upcoming Events') === false && stripos($html, 'Upcoming Events') === false) {
                $stepwiseHtml .= bd_render_upcoming_events_sidebar_html($pdo ?? null, $basePath);
            }
            if (preg_match('/(<div class=["\']module newsletter-sign-up-form["\']>)/i', $html)) {
                $html = preg_replace('/(<div class=["\']module newsletter-sign-up-form["\']>)/i', $stepwiseHtml . '$1', $html, 1);
            } elseif (preg_match('/(<div class=["\']module member-join-offer["\']>[\s\S]*?<\/div>)/i', $html)) {
                $html = preg_replace('/(<div class=["\']module member-join-offer["\']>[\s\S]*?<\/div>)/i', '$1' . $stepwiseHtml, $html, 1);
            }
            $html = str_replace(
                '$(\'.grid-container\').masonry(\'destroy\');',
                'if ($(\'.grid-container\').data(\'masonry\')) { $(\'.grid-container\').masonry(\'destroy\'); }',
                $html
            );
            $html = str_replace(
                '$(\'.grid-container\').masonry({',
                'if (!$(\'.grid-container\').hasClass(\'ev-grid-mode\')) $(\'.grid-container\').masonry({',
                $html
            );
        }

        if ($dataId !== 8) {
            $html = preg_replace('/<style[^>]*>\s*\.add-to-calendar-widget-dropdown[\s\S]*?<\/style>/i', '', $html);
            $html = preg_replace('/<div\s+class=["\'][^"\']*add-to-calendar-widget[^"\']*["\'][\s\S]*?<div\s+class=["\']clear["\']\s*><\/div>\s*<\/div>/i', '', $html);
            $html = preg_replace('/<div\s+class=["\'][^"\']*event-date-info[^"\']*["\']>[\s\S]*?<\/div>\s*<\/div>/i', '', $html);
        }

        // Apply Tab 4: Detail Page Code (search_results_layout)
        if ($detailPageCode !== '' && function_exists('renderPostDetailLayout')) {
            $renderedDetail = renderPostDetailLayout($detailPageCode, array_merge($found, $tok), $cat ?: [], $GLOBALS['w'] ?? []);
            if ($dataId === 8 && $renderedDetail !== '') {
                $startDateDisp = mp_d($found['post_start_date'] ?? '');
                $endDateDisp = mp_d($found['post_expire_date'] ?? '');
                $evTimeExtra = !empty($found['additional_fields']) ? (is_array($found['additional_fields']) ? $found['additional_fields'] : json_decode((string)$found['additional_fields'], true)) : [];
                if (!is_array($evTimeExtra)) { $evTimeExtra = []; }
                $startTimeDisp = trim((string)($found['start_time'] ?? ($evTimeExtra['start_time'] ?? '')));
                $endTimeDisp   = trim((string)($found['end_time'] ?? ($evTimeExtra['end_time'] ?? '')));
                $evAllDayFlag  = trim((string)($found['event_all_day'] ?? ($evTimeExtra['event_all_day'] ?? '')));
                if (($startTimeDisp === '' || $endTimeDisp === '') && !empty($found['post_id']) && !empty($pdo)) {
                    try {
                        $stTm = $pdo->prepare("SELECT `key`, `value` FROM users_meta WHERE `database`='data_posts' AND database_id=? AND `key` IN ('start_time','end_time','event_all_day')");
                        $stTm->execute([(int)$found['post_id']]);
                        foreach ($stTm->fetchAll(PDO::FETCH_ASSOC) as $tmRow) {
                            $tk = (string)($tmRow['key'] ?? '');
                            $tv = trim((string)($tmRow['value'] ?? ''));
                            if ($tk === 'start_time' && $startTimeDisp === '') { $startTimeDisp = $tv; }
                            elseif ($tk === 'end_time' && $endTimeDisp === '') { $endTimeDisp = $tv; }
                            elseif ($tk === 'event_all_day' && $evAllDayFlag === '') { $evAllDayFlag = $tv; }
                        }
                    } catch (\Throwable $e) {}
                }
                if ($evAllDayFlag === '1') {
                    $startTimeDisp = '';
                    $endTimeDisp = '';
                } else {
                    foreach ([&$startTimeDisp, &$endTimeDisp] as &$tRef) {
                        if ($tRef !== '') {
                            $tNorm = preg_replace('/\s*:\s*/', ':', $tRef);
                            $ts = strtotime($tNorm);
                            $tRef = ($ts !== false) ? date('g:i A', $ts) : $tNorm;
                        }
                    }
                    unset($tRef);
                }
                if ($startDateDisp !== '' || $endDateDisp !== '' || $startTimeDisp !== '' || $endTimeDisp !== '') {
                    $dateColsHtml = '<div class="row">';
                    $dateColsHtml .= '<div class="col-xs-6 col-sm-3 xs-bmargin">' . ($startDateDisp !== '' ? '<b><i class="fa fa-calendar"></i> Start Date</b><br>' . mp_e($startDateDisp) : '') . '</div>';
                    $dateColsHtml .= '<div class="col-xs-6 col-sm-3 xs-bmargin">' . ($startTimeDisp !== '' ? '<b><i class="fa fa-clock-o"></i> Start Time</b><br>' . mp_e($startTimeDisp) : '') . '</div>';
                    $dateColsHtml .= '<div class="col-xs-6 col-sm-3">' . ($endDateDisp !== '' ? '<b><i class="fa fa-calendar"></i> End Date</b><br>' . mp_e($endDateDisp) : '') . '</div>';
                    $dateColsHtml .= '<div class="col-xs-6 col-sm-3">' . ($endTimeDisp !== '' ? '<b><i class="fa fa-clock-o"></i> End Time</b><br>' . mp_e($endTimeDisp) : '') . '</div>';
                    $dateColsHtml .= '</div>';
                    $renderedDetail = preg_replace(
                        '/(<div\b[^>]*class=["\'][^"\']*event-date-info[^"\']*["\'][^>]*>)\s*(<\/div>)/is',
                        '$1' . $dateColsHtml . '$2',
                        $renderedDetail,
                        1
                    );
                }
            }
            // Task 57: Property Detail price, deposit, Sell/Rent status & applicable facts (Localhost only)
            if ($dataId === 12 && $renderedDetail !== '') {
                $t57Gid = (int)($found['group_id'] ?? 0);
                $t57Meta = [];
                if ($t57Gid > 0 && !empty($pdo)) {
                    try {
                        $st57 = $pdo->prepare("SELECT `key`, `value` FROM `users_meta` WHERE `database` = 'users_portfolio_groups' AND `database_id` = ?");
                        $st57->execute([$t57Gid]);
                        foreach ($st57->fetchAll(PDO::FETCH_ASSOC) ?: [] as $mr57) {
                            $t57Meta[(string)$mr57['key']] = trim((string)($mr57['value'] ?? ''));
                        }
                    } catch (\Throwable $e57) {}
                }
                $t57Get = function ($k) use ($found, $t57Meta) {
                    if (isset($t57Meta[$k]) && $t57Meta[$k] !== '') return $t57Meta[$k];
                    return trim((string)($found[$k] ?? ''));
                };
                $t57Inr = function ($num) {
                    $abs = abs((float)$num);
                    $intPart = (string)(int)floor($abs);
                    $decPart = round($abs - floor($abs), 2);
                    if (strlen($intPart) > 3) {
                        $fmt = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($intPart, 0, -3)) . ',' . substr($intPart, -3);
                    } else {
                        $fmt = $intPart;
                    }
                    return $fmt . substr(number_format($decPart, 2, '.', ''), 1);
                };
                $t57Curr = (defined('SITE_CURRENCY') && SITE_CURRENCY !== '') ? SITE_CURRENCY : '₹';

                $t57StRaw  = strtolower(trim((string)($found['property_status'] ?? ($t57Meta['property_status'] ?? ''))));
                $t57IsRent = ($t57StRaw === 'sold' || $t57StRaw === 'for_rent' || strpos($t57StRaw, 'rent') !== false);
                $t57StLbl  = $t57IsRent ? 'For Rent' : (($t57StRaw === 'sell' || $t57StRaw === 'for_sale' || strpos($t57StRaw, 'sale') !== false) ? 'Sell' : trim((string)($found['property_status'] ?? '')));
                $t57Type   = trim((string)($found['property_type'] ?? ($t57Meta['property_type'] ?? '')));

                // Price & Deposit (Task 50 mappings: deposit shown ONLY for Rent)
                $t57PriceHtml = '';
                if ($t57IsRent) {
                    $rRaw = $t57Get('property_monthly_rent');
                    if ($rRaw === '' || (float)preg_replace('/[^0-9.]/', '', $rRaw) <= 0) {
                        $rRaw = trim((string)($found['property_price'] ?? ''));
                    }
                    $rClean = preg_replace('/[^0-9.]/', '', $rRaw);
                    if ($rClean !== '' && (float)$rClean > 0) {
                        $t57PriceHtml .= '<span class="h4 nomargin bold">' . mp_e($t57Curr . $t57Inr((float)$rClean)) . ' <small style="color:inherit;font-weight:500;">/ month</small></span>';
                    }
                    $dClean = preg_replace('/[^0-9.]/', '', $t57Get('property_deposit'));
                    if ($dClean !== '' && (float)$dClean > 0) {
                        $t57PriceHtml .= '<span class="inline-block" style="margin-left:14px;font-size:13px;font-weight:500;opacity:0.95;">Security Deposit: <b>' . mp_e($t57Curr . $t57Inr((float)$dClean)) . '</b></span>';
                    }
                } else {
                    $sRaw = $t57Get('post_promo');
                    if ($sRaw === '' || (float)preg_replace('/[^0-9.]/', '', $sRaw) <= 0) {
                        $sRaw = trim((string)($found['property_price'] ?? ''));
                    }
                    $sClean = preg_replace('/[^0-9.]/', '', $sRaw);
                    if ($sClean !== '' && (float)$sClean > 0) {
                        $t57PriceHtml .= '<span class="h4 nomargin bold">' . mp_e($t57Curr . $t57Inr((float)$sClean)) . '</span>';
                    }
                }
                $t57BadgeText = trim($t57Type . ' ' . $t57StLbl);
                $t57BannerInner = $t57PriceHtml
                    . ($t57BadgeText !== '' ? '<span class="pull-right badge">' . mp_e($t57BadgeText) . '</span>' : '')
                    . '<div class="clearfix"></div>';
                $renderedDetail = preg_replace(
                    '/(<div\s+class="btn-sm fpad bg-primary nomargin no-radius-bottom">)[\s\S]*?(<\/div>\s*<div\s+class="clearfix"><\/div>\s*<\/div>)/i',
                    '$1' . $t57BannerInner . '$2',
                    $renderedDetail,
                    1
                );

                // Replace raw property labels and render applicable Residential / Commercial specs
                $t57Cat    = $t57Get('property_category');
                $t57IsComm = (strcasecmp($t57Cat, 'Commercial') === 0);
                $t57Items  = [];
                if ($t57IsComm) {
                    $fl = preg_replace('/[^0-9.]/', '', $t57Get('property_floor_area'));
                    $pk = preg_replace('/[^0-9.]/', '', $t57Get('property_parking'));
                    $ws = preg_replace('/[^0-9.]/', '', $t57Get('property_washrooms'));
                    if ($fl !== '' && (float)$fl > 0) $t57Items[] = '<b><i class="fa fa-cube"></i> Floor Area:</b> ' . mp_e(number_format((float)$fl)) . ' Sqft';
                    if ($pk !== '' && is_numeric($pk)) $t57Items[] = '<b><i class="fa fa-car"></i> Parking:</b> ' . mp_e(number_format((float)$pk));
                    if ($ws !== '' && is_numeric($ws)) $t57Items[] = '<b><i class="fa fa-male"></i> Washrooms:</b> ' . mp_e(number_format((float)$ws));
                } else {
                    $bd = $t57Get('property_beds');
                    $bt = $t57Get('property_baths');
                    $sq = preg_replace('/[^0-9.]/', '', $t57Get('property_sqr_foot'));
                    $pk = preg_replace('/[^0-9.]/', '', $t57Get('property_parking'));
                    if ($bd !== '' && is_numeric($bd)) $t57Items[] = '<b><i class="fa fa-bed"></i> Beds:</b> ' . mp_e(number_format((float)$bd));
                    if ($bt !== '' && is_numeric($bt)) $t57Items[] = '<b><i class="fa fa-bath"></i> Baths:</b> ' . mp_e(rtrim(rtrim(number_format((float)$bt, 1, '.', ''), '0'), '.'));
                    if ($sq !== '' && (float)$sq > 0) $t57Items[] = '<b><i class="fa fa-cube"></i> Sqft:</b> ' . mp_e(number_format((float)$sq));
                    if ($pk !== '' && is_numeric($pk)) $t57Items[] = '<b><i class="fa fa-car"></i> Parking:</b> ' . mp_e(number_format((float)$pk));
                }
                if (!empty($t57Items)) {
                    $t57SpecsHtml = '<div class="pull-right xs-center-block xs-tmargin" id="property-applicable-specs">';
                    foreach ($t57Items as $i57 => $it57) {
                        $t57SpecsHtml .= '<span class="inline-block' . ($i57 < count($t57Items) - 1 ? ' rmargin' : '') . '">' . $it57 . '</span>';
                    }
                    $t57SpecsHtml .= '</div>';
                    if (strpos($renderedDetail, 'id="property-applicable-specs"') !== false) {
                        $renderedDetail = preg_replace('/<div[^>]*id="property-applicable-specs"[^>]*>[\s\S]*?<\/div>/i', $t57SpecsHtml, $renderedDetail, 1);
                    } else {
                        $renderedDetail = preg_replace('/(<div\s+class="col-md-12">\s*<div\s+class="btn-sm fpad bg-primary)/i', $t57SpecsHtml . '<div class="clearfix"></div>$1', $renderedDetail, 1);
                    }
                }
                $renderedDetail = str_replace(
                    ['Property Search Bedrooms', 'Property Search Bathrooms', 'Property Search Sq'],
                    ['Beds:', 'Baths:', 'Sqft:'],
                    $renderedDetail
                );
                // Task 61: Render synced property-featured-badge (Widget 202) on Property Detail page
                if (function_exists('bd_render_widget') && strpos($renderedDetail, 't61-featured-badge') === false) {
                    $t61PrevDc = $GLOBALS['dc'] ?? null;
                    $t61PrevGrp = $GLOBALS['group'] ?? null;
                    $GLOBALS['dc'] = $cat ?: ['data_id' => 12, 'data_filename' => 'properties'];
                    $GLOBALS['group'] = $found;
                    $t61DetailBadge = trim((string)bd_render_widget('property-featured-badge', [
                        'dc'    => $GLOBALS['dc'],
                        'group' => $GLOBALS['group'],
                        'w'     => $GLOBALS['w'] ?? [],
                    ]));
                    $GLOBALS['dc'] = $t61PrevDc;
                    $GLOBALS['group'] = $t61PrevGrp;
                    if ($t61DetailBadge !== '') {
                        $renderedDetail = $t61DetailBadge . $renderedDetail;
                    }
                }
                // Task 63: More Details button (next to Contact Member & Post Details sidebar card) from saved post_link
                $t63PostLink = '';
                $t63RawLink = trim((string)$t57Get('post_link'));
                if ($t63RawLink !== '') {
                    if (!preg_match('/^https?:\/\//i', $t63RawLink) && !preg_match('/^[a-z][a-z0-9+\-.]*:/i', $t63RawLink) && strpos($t63RawLink, '//') !== 0) {
                        $t63Candidate = 'https://' . ltrim($t63RawLink, '/');
                    } else {
                        $t63Candidate = $t63RawLink;
                    }
                    $t63Scheme = strtolower((string)(parse_url($t63Candidate, PHP_URL_SCHEME) ?? ''));
                    if (in_array($t63Scheme, ['http', 'https'], true) && filter_var($t63Candidate, FILTER_VALIDATE_URL)) {
                        $t63PostLink = $t63Candidate;
                    }
                }
                if ($t63PostLink !== '' && strpos($renderedDetail, 'data-t63-more-details="1"') === false) {
                    $t63EscUrl = mp_e($t63PostLink);
                    $t63BtnHtml = '<div class="col-sm-6 vmargin" data-t63-more-details="1">'
                        . '<a class="btn btn-primary btn-lg btn-block bold external-link-track" href="' . $t63EscUrl . '" target="_blank" rel="noopener noreferrer" style="background:#1e3260;border-color:#1e3260;color:#fff;font-weight:700;">'
                        . 'More Details <i class="fa fa-external-link" aria-hidden="true" style="margin-left:5px;"></i>'
                        . '</a>'
                        . '</div>';
                    // Convert full-width Contact Member col-sm-12 to col-sm-6 and insert More Details beside it
                    $renderedDetail = preg_replace(
                        '/(<div\s+class="col-sm-)12(\s+vmargin">\s*<a\s+[^>]*data-target="#contactModal"[^>]*>[\s\S]*?<\/a>[\s\S]*?<\/div>)/i',
                        '$' . '{1}6$2' . $t63BtnHtml,
                        $renderedDetail,
                        1
                    );
                    // Inject Post Details sidebar card placed right above Similar Properties / below Map
                    $t63SideCard = '<div id="t63-post-details-card" style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:16px 18px;margin-bottom:18px;box-shadow:0 1px 3px rgba(15,23,42,0.05);">'
                        . '<div style="font-size:16px;font-weight:700;color:#1f2937;margin-bottom:12px;display:flex;align-items:center;gap:7px;">'
                        . '<i class="fa fa-pencil-square-o" aria-hidden="true"></i> Post Details'
                        . '</div>'
                        . '<a href="' . $t63EscUrl . '" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-block bold external-link-track" style="background:#1e3260;border-color:#1e3260;color:#fff;font-weight:700;padding:10px 14px;border-radius:6px;">'
                        . 'More Details <i class="fa fa-external-link" aria-hidden="true" style="margin-left:5px;"></i>'
                        . '</a>'
                        . '</div>'
                        . '<script>(function(){'
                        . 'var c=document.getElementById("t63-post-details-card");if(!c)return;'
                        . 'function place(){'
                        . 'var sim=document.getElementById("property-similar-listings-module");'
                        . 'if(sim&&sim.parentNode){sim.parentNode.insertBefore(c,sim);return true;}'
                        . 'var side=document.querySelector(".member-sidebar, .col-md-4, .col-md-3, aside");'
                        . 'if(side){side.appendChild(c);return true;}'
                        . 'return false;}'
                        . 'if(!place()){document.addEventListener("DOMContentLoaded",place);setTimeout(place,150);}'
                        . '})();</script>';
                    $renderedDetail .= $t63SideCard;
                }
                // Task 59: Render synced property-similar-listings (Widget 200) into Related Posts sidebar slot
                if (function_exists('bd_render_widget') && strpos($renderedDetail, 'id="property-similar-listings-module"') === false) {
                    $t59PrevDc = $GLOBALS['dc'] ?? null;
                    $t59PrevGrp = $GLOBALS['group'] ?? null;
                    $GLOBALS['dc'] = $cat ?: ['data_id' => 12, 'data_filename' => 'properties'];
                    $GLOBALS['group'] = array_merge($found, $t57Meta);
                    $t59Html = (string)bd_render_widget('property-similar-listings', [
                        'dc'    => $GLOBALS['dc'],
                        'group' => $GLOBALS['group'],
                        'w'     => $GLOBALS['w'] ?? [],
                    ]);
                    $GLOBALS['dc'] = $t59PrevDc;
                    $GLOBALS['group'] = $t59PrevGrp;
                    if ($t59Html !== '') {
                        $t59Base = rtrim($basePath, '/');
                        $t59Html = str_replace(
                            ['src="/photos/', 'src="/images/', 'href="/properties/'],
                            ['src="' . $t59Base . '/photos/', 'src="' . $t59Base . '/images/', 'href="' . $t59Base . '/properties/'],
                            $t59Html
                        );
                        $renderedDetail .= $t59Html;
                    }
                }
                // Task 58: Render synced [form=property_visit_enquiry] (Form 111 containing Widget 199) below property description
                if (function_exists('renderBdFormShortcode') && strpos($renderedDetail, 'id="property-visit-enquiry-widget"') === false) {
                    $t58Base = rtrim($basePath, '/');
                    $t58PrevDc  = $GLOBALS['dc'] ?? null;
                    $t58PrevGrp = $GLOBALS['group'] ?? null;
                    $GLOBALS['dc']    = $cat ?: ['data_id' => 12, 'data_filename' => 'properties'];
                    $GLOBALS['group'] = array_merge($found, $t57Meta);
                    $t58Html = (string)renderBdFormShortcode('[form=property_visit_enquiry]', [
                        'action'    => $t58Base . '/api-contact-form.php',
                        'member_id' => (int)($found['user_id'] ?? 0),
                        'member'    => ['user_id' => (int)($found['user_id'] ?? 0)],
                        'theme'     => 'page',
                    ]);
                    $GLOBALS['dc']    = $t58PrevDc;
                    $GLOBALS['group'] = $t58PrevGrp;
                    if ($t58Html !== '') {
                        $t58Html .= '<script id="t58-local-ajax-js">(function(){'
                            . 'if(window.__t58LocalAjaxBound)return;'
                            . 'var w=document.getElementById("pveInquiryForm");'
                            . 'var b=document.getElementById("pveSubmitBtn");'
                            . 'var f=w?w.closest("form"):null;'
                            . 'if(!w||!b||!f)return;'
                            . 'window.__t58LocalAjaxBound=true;'
                            . 'var origBtn=b.innerHTML;'
                            . 'function showPveAlert(cls,msg){'
                            . '  var card=document.getElementById("property-visit-enquiry-widget");if(!card)return;'
                            . '  var old=card.querySelector(".t58-pve-ajax-alert");if(old)old.remove();'
                            . '  var d=document.createElement("div");d.className="alert "+cls+" t58-pve-alert t58-pve-ajax-alert";d.setAttribute("role","alert");d.textContent=msg;'
                            . '  var sub=card.querySelector(".t58-pve-sub");if(sub&&sub.parentNode)sub.parentNode.insertBefore(d,sub.nextSibling);else card.insertBefore(d,card.firstChild);'
                            . '}'
                            . 'f.addEventListener("submit",function(e){'
                            . '  if(e.defaultPrevented)return;'
                            . '  e.preventDefault();'
                            . '  var act=f.getAttribute("action")||"";'
                            . '  if(!act||act.indexOf("javascript:")===0){showPveAlert("alert-danger","Form endpoint is not configured.");b.disabled=false;b.innerHTML=origBtn;return;}'
                            . '  var fd=new FormData(f);'
                            . '  fetch(act,{method:"POST",headers:{"X-Requested-With":"XMLHttpRequest","Accept":"application/json"},body:fd})'
                            . '  .then(function(r){return r.text().then(function(t){try{return JSON.parse(t);}catch(_){throw new Error("Invalid server response (HTTP "+r.status+")");}});})'
                            . '  .then(function(data){'
                            . '    b.disabled=false;b.innerHTML=origBtn;'
                            . '    if(data&&data.status==="success"){'
                            . '      showPveAlert("alert-success",data.message||"Inquiry sent successfully.");'
                            . '      ["pve_name","pve_phone","pve_visit_date","pve_message"].forEach(function(id){var el=document.getElementById(id);if(el)el.value="";});'
                            . '    }else{'
                            . '      showPveAlert("alert-danger",(data&&data.message)?data.message:"Unable to submit inquiry. Please try again.");'
                            . '    }'
                            . '  })'
                            . '  .catch(function(err){'
                            . '    b.disabled=false;b.innerHTML=origBtn;'
                            . '    showPveAlert("alert-danger",err&&err.message?err.message:"Network error while submitting inquiry.");'
                            . '  });'
                            . '});'
                            . '})();</script>';
                        $renderedDetail .= $t58Html;
                    }
                }
                // Task 62: Render synced property-sidebar-inquiry (Widget 204) and property-sidebar-banner (Widget 203)
                if (function_exists('bd_render_widget')) {
                    $t62Base = rtrim($basePath, '/');
                    $t62PrevDc  = $GLOBALS['dc'] ?? null;
                    $t62PrevGrp = $GLOBALS['group'] ?? null;
                    $GLOBALS['dc']    = $cat ?: ['data_id' => 12, 'data_filename' => 'properties'];
                    $GLOBALS['group'] = $found;
                    if (strpos($renderedDetail, 'id="property-sidebar-inquiry-module"') === false) {
                        $t62InqHtml = (string)bd_render_widget('property-sidebar-inquiry', [
                            'dc'    => $GLOBALS['dc'],
                            'group' => $GLOBALS['group'],
                            'w'     => $GLOBALS['w'] ?? [],
                        ]);
                        if ($t62InqHtml !== '') {
                            $renderedDetail .= $t62InqHtml;
                        }
                    }
                    if (strpos($renderedDetail, 'id="property-sidebar-banner-module"') === false) {
                        $t62BanHtml = (string)bd_render_widget('property-sidebar-banner', [
                            'dc'    => $GLOBALS['dc'],
                            'group' => $GLOBALS['group'],
                            'w'     => $GLOBALS['w'] ?? [],
                        ]);
                        if ($t62BanHtml !== '') {
                            $t62BanHtml = str_replace('href="/properties"', 'href="' . $t62Base . '/properties"', $t62BanHtml);
                            $renderedDetail .= $t62BanHtml;
                        }
                    }
                    $GLOBALS['dc']    = $t62PrevDc;
                    $GLOBALS['group'] = $t62PrevGrp;
                }
            }
            $patternDetail = '/<div id="post-content">.*?<\/div>\s*(?=<style\b[^>]*>\s*\.comment_content_container|<div\b[^>]*id=["\']the-post-comments|\s*<\/div>\s*<\/div>\s*<\/main>)/is';
            if (preg_match($patternDetail, $html)) {
                $html = preg_replace($patternDetail, $renderedDetail, $html, 1);
            } elseif (preg_match('/(<div class=[\'"][^\'"]*post-detail-body[^\'"]*[\'"]>)/is', $html)) {
                $html = preg_replace('/(<div class=[\'"][^\'"]*post-detail-body[^\'"]*[\'"]>).*?(?=<div\b[^>]*id=["\']the-post-comments|\s*<\/div>\s*<\/div>\s*<\/main>)/is', '$1' . $renderedDetail, $html, 1);
            }
        }
    }
}

// ==============================================================
// APPLY DYNAMIC SETTINGS FROM LOCALHOST ADMIN & LOCAL DATABASE
// ==============================================================

if ($slug === '') {
    // 1. Tab 1: Protect Search Results (always_on = 0 / 11 / 12)
    if ($protectSearchResults && !$member) {
        $barrierHtml = bd_render_members_only_screen($basePath, true);
        if (preg_match('/<main\b[^>]*>.*?<\/main>/is', $html)) {
            $html = preg_replace('/<main\b[^>]*>.*?<\/main>/is', '<main role="main" id="main-content">' . $barrierHtml . '</main>', $html);
        } else {
            $html = preg_replace('/<div class="grid-container">.*?<\/div>/is', $barrierHtml, $html);
        }
    } else {
        if ($totalCount === 0) {
            // 1. Physically remove mapView icon from .views safely
            $html = preg_replace('/<i\b[^>]*\bmapView\b[^>]*><\/i>\s*/is', '', $html);

            // 2. Hide map container safely via inline style to prevent broken DOM nesting
            $html = preg_replace('/class=["\']map_container["\']/i', 'class="map_container" style="display:none !important;"', $html);

            // 3. Style the <hr> divider line cleanly
            $html = preg_replace('/<hr\s*\/?>/i', '<hr style="margin: 15px 0 20px 0; border: 0; border-top: 1px solid #efefef; width: 100%; clear: both;">', $html);

            $noResultsCss = '<style id="no-results-alert-css">
.post-search-result-count-container,
.post-pagination-block,
.pagination,
#insta-load-wrapper,
.map_container,
#map-canvas,
.views .mapView {
    display: none !important;
}
.alert-no-results {
    background-color: #D1D4DD !important;
    border: 1px solid #C4C8D2 !important;
    color: #2C3E50 !important;
    border-radius: 4px !important;
    padding: 8px 15px !important;
    margin: 0 0 25px 0 !important;
    font-size: 14px !important;
    font-weight: 400 !important;
    width: 100% !important;
    clear: both !important;
    box-sizing: border-box !important;
    display: flex !important;
    align-items: center !important;
    min-height: 38px !important;
    line-height: 1.4 !important;
}
.alert-no-results i {
    color: #1E263C !important;
    font-size: 15px !important;
    margin-right: 8px !important;
    flex-shrink: 0 !important;
    display: inline-block !important;
    line-height: 1 !important;
}
.feature-results-header-row {
    display: flex !important;
    justify-content: space-between !important;
    align-items: center !important;
    width: 100% !important;
    margin: 0 0 15px 0 !important;
}
.feature-results-header-row h1 {
    font-size: 34px !important;
    margin: 0 !important;
    padding: 0 !important;
    line-height: 1.2 !important;
}
.feature-results-header-row .views {
    display: flex !important;
    align-items: center !important;
    gap: 6px !important;
    margin: 0 !important;
}
</style>';
            $html = str_replace('</head>', $noResultsCss . '</head>', $html);
        }

        // 2. Tab 3: Dynamic Search Results Page Title (H1) and Sub-Title (H2) & Header Row Unification
        $h1Replacement = '<h1 class="nopad nomargin bold" style="font-size: 34px; margin: 0; padding: 0; line-height: 1.2;">' . htmlspecialchars($pageH1) . '</h1>';
        if ($pageH2 !== '') {
            $h1Replacement .= '<h2 class="bold font-md text-muted" style="margin: 5px 0 0 0; font-size: 16px; font-weight: 500;">' . htmlspecialchars($pageH2) . '</h2>';
        }

        $mapAvailableHeader = ((($dataId === 8) ? $enableResultsMap : ($enableResultsMap && $displayMap)) || $searchResultsStartView === '3') && $totalCount > 0;
        $viewBtnsHtml = '<i class="fa bi bi-list-task activeView listView"></i>'
            . '<i class="fa bi bi-grid js-click gridView hidden-xs"></i>'
            . ($mapAvailableHeader ? '<i class="fa bi bi-geo-alt mapView"></i>' : '');

        $headerRowHtml = '<div class="feature-results-header-row" style="display: flex; justify-content: space-between; align-items: center; width: 100%; margin: 0 0 15px 0; padding: 0;">'
            . '<div class="feature_results_header" style="float: none; margin: 0; padding: 0;">'
            . $h1Replacement
            . '</div>'
            . '<div class="views" style="float: none; margin: 0; padding: 0; display: flex; align-items: center; gap: 6px;">'
            . $viewBtnsHtml
            . '</div>'
            . '</div>';

        if (preg_match('/<div\s+class=["\'][^"\']*feature_results_header[^"\']*["\']>[\s\S]*?<\/div>\s*<\/div>/i', $html)) {
            $html = preg_replace('/<div\s+class=["\'][^"\']*feature_results_header[^"\']*["\']>[\s\S]*?<\/div>\s*<\/div>/i', $headerRowHtml, $html, 1);
        } else {
            $html = preg_replace('/<h1\b[^>]*>.*?<\/h1>/is', $headerRowHtml, $html, 1);
        }
        $html = preg_replace('/<div\s+class=[\'"]views\s+pull-right\s*[\'"]>[\s\S]*?<\/div>/i', '', $html);

        // 3. Tab 3: Search Results Header Code (category_header)
        if ($categoryHeaderCode !== '') {
            $headerOutput = function_exists('renderSearchHeader')
                ? renderSearchHeader($categoryHeaderCode, $basePath, $basePath . '/' . $postTypeSlug, $cat ?: [], $GLOBALS['w'] ?? [])
                : $categoryHeaderCode;
            if (function_exists('replaceBdTokens')) {
                $headerOutput = replaceBdTokens($headerOutput, [], [], array_merge($cat ?: [], $GLOBALS['w'] ?? []));
            } elseif (function_exists('bd_process_widgets')) {
                $headerOutput = bd_process_widgets($headerOutput);
            }
            // Strip boilerplate <hr> and <div class="grid-container"> because the template already has them
            $customHeaderBody = trim(preg_replace('#</?(?:hr|div\b[^>]*)>#i', '', $headerOutput));
            if ($customHeaderBody !== '') {
                $cleanHeaderOutput = preg_replace('#<div\s+class=["\']grid-container["\'][^>]*>.*$#is', '', $headerOutput);
                $cleanHeaderOutput = preg_replace('#<hr\s*/?>\s*$#is', '', trim($cleanHeaderOutput));
                if (trim($cleanHeaderOutput) !== '') {
                    $hdr = '<div class="custom-category-header" style="margin-bottom: 20px;">' . $cleanHeaderOutput . '</div>';
                    $html = preg_replace('/(<div class="grid-container">)/i', $hdr . '$1', $html, 1);
                }
            }
        }

        // 4. Tab 3: Search Results Footer Code (category_footer)
        if ($categoryFooterCode !== '') {
            $footerOutput = function_exists('renderSearchFooter') ? renderSearchFooter($categoryFooterCode, $cat ?: [], $GLOBALS['w'] ?? []) : $categoryFooterCode;
            // Strip BD boilerplate leading </div> (which closed grid-container in BD core)
            $cleanFooterOutput = preg_replace('/^\s*<\/div>/i', '', trim($footerOutput));
            // Strip BD boilerplate map_container because the template already has it
            $cleanFooterOutput = preg_replace('/<div\s+class=["\']map_container["\'][^>]*>[\s\S]*?<\/div>/is', '', $cleanFooterOutput);
            
            $customFooterBody = trim(preg_replace('#</?(?:div|p|span|br)\b[^>]*>#i', '', $cleanFooterOutput));
            if ($customFooterBody !== '') {
                $ftr = '<div class="custom-category-footer" style="margin-top: 20px;">' . $cleanFooterOutput . '</div>';
                if (preg_match('/(<div class=["\']post-pagination-block["\'].*?<\/div>\s*<div class=["\']clearfix["\']><\/div>)/is', $html)) {
                    $html = preg_replace('/(<div class=["\']post-pagination-block["\'].*?<\/div>\s*<div class=["\']clearfix["\']><\/div>)/is', '$1' . PHP_EOL . $ftr, $html, 1);
                } elseif (preg_match('/(<div class=["\']post-pagination-block["\'].*?<\/div>)/is', $html)) {
                    $html = preg_replace('/(<div class=["\']post-pagination-block["\'].*?<\/div>)/is', '$1' . PHP_EOL . $ftr, $html, 1);
                } elseif (preg_match('/(<\/div>\s*<!--\s*<\s*div class=["\']tab-content["\']\s*-->)/is', $html)) {
                    $html = preg_replace('/(<\/div>\s*<!--\s*<\s*div class=["\']tab-content["\']\s*-->)/is', $ftr . PHP_EOL . '$1', $html, 1);
                } elseif (preg_match('/(<div class=["\']col-md-3[^"\']*sidebar-mobile-col["\'])/is', $html)) {
                    $html = preg_replace('/(<div class=["\']col-md-3[^"\']*sidebar-mobile-col["\'])/is', $ftr . PHP_EOL . '$1', $html, 1);
                } elseif (preg_match('/(<\/main>)/is', $html)) {
                    $html = preg_replace('/(<\/main>)/is', $ftr . PHP_EOL . '$1', $html, 1);
                } else {
                    $html .= PHP_EOL . $ftr;
                }
            }
        }

        // 4.5. Tab 3: Pagination Display Options (enableLazyLoad: 0=Standard, 1=Insta-Load, 2=Hide)
        if ($paginationOption === '0') {
            // 1. Standard Pagination
            if ($totalPages > 1) {
                $paginationHtml = '<ul class="pagination">' . PHP_EOL;

                // Previous button
                if ($currentPage > 1) {
                    $prevUrl = mp_build_pagination_url($currentPage - 1, $postTypeSlug, $basePath);
                    $paginationHtml .= '  <li class="prev-page"><a href="' . htmlspecialchars($prevUrl) . '" aria-label="Previous">&laquo; Prev</a></li>' . PHP_EOL;
                } else {
                    $paginationHtml .= '  <li class="prev-page disabled"><span>&laquo; Prev</span></li>' . PHP_EOL;
                }

                // Page numbers with ellipsis
                $lastP = 0;
                for ($p = 1; $p <= $totalPages; $p++) {
                    if ($p == 1 || $p == $totalPages || abs($p - $currentPage) <= 2) {
                        if ($lastP > 0 && $p - $lastP > 1) {
                            $paginationHtml .= '  <li class="disabled"><span>...</span></li>' . PHP_EOL;
                        }
                        $pageUrl = mp_build_pagination_url($p, $postTypeSlug, $basePath);
                        if ($p === $currentPage) {
                            $paginationHtml .= '  <li class="active"><a href="' . htmlspecialchars($pageUrl) . '">' . $p . '</a></li>' . PHP_EOL;
                        } else {
                            $paginationHtml .= '  <li><a href="' . htmlspecialchars($pageUrl) . '">' . $p . '</a></li>' . PHP_EOL;
                        }
                        $lastP = $p;
                    }
                }

                // Next button
                if ($currentPage < $totalPages) {
                    $nextUrl = mp_build_pagination_url($currentPage + 1, $postTypeSlug, $basePath);
                    $paginationHtml .= '  <li class="next-page"><a href="' . htmlspecialchars($nextUrl) . '" aria-label="Next">Next &raquo;</a></li>' . PHP_EOL;
                } else {
                    $paginationHtml .= '  <li class="next-page disabled"><span>Next &raquo;</span></li>' . PHP_EOL;
                }

                $paginationHtml .= '</ul>';

                if (preg_match('/<ul class=["\']pagination["\']>[\s\S]*?<\/ul>/i', $html)) {
                    $html = preg_replace('/<ul class=["\']pagination["\']>[\s\S]*?<\/ul>/i', $paginationHtml, $html, 1);
                } else {
                    $html = preg_replace('/(<div class=["\']post-pagination-block["\'].*?>)/i', '$1' . PHP_EOL . $paginationHtml, $html, 1);
                }
            } else {
                $html = preg_replace('/<ul class=["\']pagination["\']>[\s\S]*?<\/ul>/i', '', $html, 1);
                $html = preg_replace('/<div class=["\']post-pagination-block["\']/i', '<div class="post-pagination-block" style="display:none;"', $html, 1);
            }
        } elseif ($paginationOption === '1') {
            // 2. Insta-Load Search Results (Click To Load More Results)
            $instaLoadWrapper = '<style id="insta-load-btn-css">
#insta-load-wrapper {
    margin: 20px 0 30px 0 !important;
    clear: both !important;
    width: 100% !important;
}
#btn-insta-load-more {
    display: block;
    width: 100% !important;
    background-color: #222222 !important;
    color: #ffffff !important;
    font-size: 14px !important;
    font-weight: 600 !important;
    padding: 12px 20px !important;
    border-radius: 4px !important;
    border: none !important;
    margin: 15px 0 !important;
    text-align: center !important;
    cursor: pointer !important;
    outline: none !important;
    box-shadow: none !important;
    line-height: 1.5 !important;
    transition: background-color 0.15s ease-in-out !important;
}
#btn-insta-load-more:hover {
    background-color: #383838 !important;
    color: #ffffff !important;
}
#btn-insta-load-more:active, #btn-insta-load-more:focus {
    background-color: #111111 !important;
    color: #ffffff !important;
    outline: none !important;
}
#btn-insta-load-more:disabled {
    opacity: 0.65 !important;
    cursor: not-allowed !important;
}
#insta-load-spinner {
    padding: 16px !important;
    color: #192a56 !important;
    font-size: 15px !important;
    font-weight: 600 !important;
    text-align: center !important;
}
#insta-load-end {
    padding: 12px !important;
    color: #64748b !important;
    font-size: 13px !important;
    font-weight: 500 !important;
    text-align: center !important;
}
</style>
<div id="insta-load-wrapper" class="text-center">
                <button type="button" id="btn-insta-load-more" class="btn btn-default btn-block" style="' . ($totalPages <= 1 ? 'display: none !important;' : 'display: block;') . '">Click To Load More Results</button>
                <div id="insta-load-spinner" style="display: none !important;">
                    <i class="fa fa-spinner fa-spin fa-fw" style="font-size: 22px; vertical-align: middle; margin-right: 8px;"></i> Loading more results...
                </div>
                <div id="insta-load-end" style="' . ($totalCount === 0 ? 'display: none !important;' : ($totalPages <= 1 ? 'display: block;' : 'display: none;')) . '">
                    <i class="fa fa-check-circle" style="color: #27ae60; margin-right: 5px;"></i> All ' . $totalCount . ' results loaded
                </div>
            </div>';

            if (preg_match('/<ul class=["\']pagination["\']>[\s\S]*?<\/ul>/i', $html)) {
                $html = preg_replace('/<ul class=["\']pagination["\']>[\s\S]*?<\/ul>/i', $instaLoadWrapper, $html, 1);
            } else {
                $html = preg_replace('/(<div class=["\']post-pagination-block["\'].*?>)/i', '$1' . PHP_EOL . $instaLoadWrapper, $html, 1);
            }

            if ($totalPages > 1) {
                $instaLoadJs = '<script id="insta-load-script">
(function() {
    function initInstaLoad() {
        if (typeof jQuery === "undefined") {
            setTimeout(initInstaLoad, 50);
            return;
        }
        var $ = jQuery;
        var currentPage = 1;
        var totalPages = ' . (int)$totalPages . ';
        var isLoading = false;
        var loadedPages = { 1: true };

        var $btn = $("#btn-insta-load-more");
        var $spinner = $("#insta-load-spinner");
        var $end = $("#insta-load-end");

        function loadNextBatch() {
            if (isLoading || currentPage >= totalPages) return;
            var nextPage = currentPage + 1;
            if (loadedPages[nextPage]) return;

            isLoading = true;
            $btn.hide();
            $spinner.show();
            $end.hide();

            var currentSearch = window.location.search;
            var sep = currentSearch ? "&" : "?";
            var reqUrl = window.location.pathname + currentSearch + sep + "ajax=1&page=" + nextPage;

            $.ajax({
                url: reqUrl,
                type: "GET",
                dataType: "json",
                timeout: 10000,
                success: function(res) {
                    if (res && res.success && res.html) {
                        loadedPages[nextPage] = true;
                        currentPage = nextPage;

                        var $newElements = $(res.html);
                        var $target = $(".grid-container");
                        if (!$target.length) {
                            $target = $(".tab-content");
                        }

                        // Apply grid styling if grid view is currently active
                        var isGrid = $(".views .gridView").hasClass("activeView") || $("body").hasClass("bdGridDone") || $(".grid-container").hasClass("row");
                        if (isGrid) {
                            $newElements.filter(".search_result").addClass("col-xs-12 col-sm-4 col-md-4 grid").removeClass("row-fluid");
                            $newElements.find(".grid_element").addClass("well xs-center-block");
                            $newElements.find(".search_result_image").addClass("grid_image");
                        }

                        $target.append($newElements);

                        // If map pins are present, append to map-post-pins
                        if (res.pinsHtml && $("#map-post-pins").length) {
                            $("#map-post-pins").append(res.pinsHtml);
                        }

                        // Update result count display
                        if (res.currentAmount) {
                            $(".current__amount__js").text(res.currentAmount);
                        }

                        $spinner.hide();

                        if (currentPage >= totalPages) {
                            $btn.hide();
                            $end.fadeIn(200);
                        } else {
                            $btn.show();
                        }
                    } else {
                        $spinner.hide();
                        if (currentPage >= totalPages) {
                            $btn.hide();
                            $end.fadeIn(200);
                        } else {
                            $btn.show();
                        }
                    }
                    isLoading = false;
                },
                error: function() {
                    $spinner.hide();
                    $btn.show();
                    isLoading = false;
                }
            });
        }

        $btn.on("click", function(e) {
            e.preventDefault();
            loadNextBatch();
        });
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", initInstaLoad);
    } else {
        initInstaLoad();
    }
})();
</script>';
                $html = str_replace('</body>', $instaLoadJs . PHP_EOL . '</body>', $html);
            }
        } elseif ($paginationOption === '2') {
            // 3. Hide Pagination
            $html = preg_replace('/<ul class=["\']pagination["\']>[\s\S]*?<\/ul>/i', '', $html, 1);
            $html = preg_replace('/<div class=["\']post-pagination-block["\']/i', '<div class="post-pagination-block" style="display:none !important;"', $html, 1);
            $hidePaginationCss = '<style id="hide-pagination-css">.post-pagination-block, .pagination, #insta-load-wrapper { display: none !important; }</style>';
            $html = str_replace('</head>', $hidePaginationCss . '</head>', $html);
        }

        // 5. Tab 1 & Tab 3: Google Map View Option (enable_search_results_map & enable_map)
        if (!$mapAvailableHeader) {
            $mapCss = '<style>.map_container, #map_canvas, .views .fa-map-marker, .views .mapView, .views [data-view="map"], .map_view { display: none !important; }</style>';
            $html = str_replace('</head>', $mapCss . '</head>', $html);
            $disableMapJs = '<script>window.googleMapOnFormClick = function() { return Promise.resolve(); }; window.initMap = function() {}; window.setJsMapSR = function() {};</script>';
            $html = str_replace('</head>', $disableMapJs . '</head>', $html);
            $html = preg_replace('/<script\b[^>]*src=["\'][^"\']*maps\.googleapis\.com[^"\']*["\'][^>]*><\/script>/is', '', $html);
        }

        // Customize sidebar search module for post type
        if ($dataId !== 8) {
            // Remove Date Range for non-events
            $html = preg_replace('/<div\s+class=["\'][^"\']*dateRange[^"\']*["\'][^>]*>[\s\S]*?<\/div>/i', '', $html);
        }
        // Populate dynamic category dropdown options from feature_categories
        $featureCategoriesRaw = (string)($cat['feature_categories'] ?? ($settings['feature_categories'] ?? ''));
        if (empty($featureCategoriesRaw) && $pdo && $dataId > 0) {
            try {
                $stmtFeat = $pdo->prepare("SELECT feature_categories FROM data_categories WHERE data_id = ? LIMIT 1");
                $stmtFeat->execute([$dataId]);
                $featureCategoriesRaw = (string)$stmtFeat->fetchColumn();
            } catch (\Throwable $e) {}
        }
        if (!empty($featureCategoriesRaw)) {
            $catOptions = '<option value="">All Categories</option>';
            $catList = array_filter(array_map('trim', explode(',', $featureCategoriesRaw)));
            foreach ($catList as $cItem) {
                $sel = (isset($_GET['category']) && (in_array($cItem, (array)$_GET['category'], true) || $_GET['category'] === $cItem)) ? ' selected' : '';
                $catOptions .= '<option value="' . htmlspecialchars($cItem, ENT_QUOTES, 'UTF-8') . '"' . $sel . '>' . htmlspecialchars($cItem, ENT_QUOTES, 'UTF-8') . '</option>';
            }
            $html = preg_replace('/<select\b[^>]*\bclass=[\'"][^\'"]*eventPicker[^\'"]*[\'"][^>]*>[\s\S]*?<\/select>/i', '<select class="eventPicker" multiple data-selected-text-format="count>2" name="category[]" title="Select Category">' . $catOptions . '</select>', $html);
        }

        // Repopulate sidebar search fields for Events
        if ($dataId === 8) {
            // Repopulate Keyword field (q)
            $html = preg_replace_callback(
                '/<input\b([^>]*\bname=[\'"]q[\'"][^>]*)>/i',
                function($m) use ($searchQuery) {
                    $tag = $m[0];
                    $val = htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8');
                    if (preg_match('/\bvalue=([\'"])[^\'"]*\1/i', $tag)) {
                        return preg_replace('/\bvalue=([\'"])[^\'"]*\1/i', 'value="' . $val . '"', $tag);
                    }
                    return rtrim(substr($tag, 0, -1)) . ' value="' . $val . '">';
                },
                $html
            );

            // Repopulate City / Location field (location_value)
            $html = preg_replace_callback(
                '/<input\b([^>]*\bname=[\'"]location_value[\'"][^>]*)>/i',
                function($m) use ($locationQuery) {
                    $tag = $m[0];
                    $val = htmlspecialchars($locationQuery, ENT_QUOTES, 'UTF-8');
                    if (preg_match('/\bvalue=([\'"])[^\'"]*\1/i', $tag)) {
                        return preg_replace('/\bvalue=([\'"])[^\'"]*\1/i', 'value="' . $val . '"', $tag);
                    }
                    return rtrim(substr($tag, 0, -1)) . ' value="' . $val . '">';
                },
                $html
            );

            // Repopulate Date Range field (daterange)
            $html = preg_replace_callback(
                '/<input\b([^>]*\bname=[\'"]daterange[\'"][^>]*)>/i',
                function($m) use ($dateRangeQuery) {
                    $tag = $m[0];
                    $val = htmlspecialchars($dateRangeQuery, ENT_QUOTES, 'UTF-8');
                    if (preg_match('/\bvalue=([\'"])[^\'"]*\1/i', $tag)) {
                        return preg_replace('/\bvalue=([\'"])[^\'"]*\1/i', 'value="' . $val . '"', $tag);
                    }
                    return rtrim(substr($tag, 0, -1)) . ' value="' . $val . '">';
                },
                $html
            );

            if ($dateRangeQuery !== '') {
                $html = str_replace(
                    "$('.daterange').val('')});",
                    "$('.daterange').val(" . json_encode($dateRangeQuery) . ");});",
                    $html
                );
            }
        }

        // Repopulate sidebar search fields for Properties
        if ($dataId === 12) {
            // Task 51: Render synced property-simple-filters as a separate module below original Properties Search
            if (strpos($html, 'id="property-simple-filters-module"') === false && function_exists('bd_render_widget')) {
                $psfHtml = (string)bd_render_widget('property-simple-filters', [
                    'dc' => $cat ?: ['data_id' => 12, 'data_filename' => 'properties'],
                    'w'  => $GLOBALS['w'] ?? [],
                ]);
                if ($psfHtml !== '') {
                    $siteBasePsf = rtrim($basePath, '/');
                    // Task 52: Render synced property-stepwise-filters directly below property-simple-filters
                    $pswHtml = '';
                    if (strpos($html, 'id="property-stepwise-filters-module"') === false) {
                        $prevGlobals = [
                            'dc'   => $GLOBALS['dc'] ?? null,
                            'pars' => $GLOBALS['pars'] ?? null,
                            'page' => $GLOBALS['page'] ?? null,
                        ];
                        $GLOBALS['dc']   = $cat ?: ['data_id' => 12, 'data_filename' => 'properties'];
                        $GLOBALS['pars'] = ['properties'];
                        $GLOBALS['page'] = ['seo_type' => 'search_results'];
                        $pswHtml = (string)bd_render_widget('property-stepwise-filters', [
                            'dc'   => $GLOBALS['dc'],
                            'w'    => $GLOBALS['w'] ?? [],
                            'pars' => $GLOBALS['pars'],
                            'page' => $GLOBALS['page'],
                        ]);
                        $GLOBALS['dc']   = $prevGlobals['dc'];
                        $GLOBALS['pars'] = $prevGlobals['pars'];
                        $GLOBALS['page'] = $prevGlobals['page'];
                        if ($pswHtml !== '') {
                            $pswHtml = str_replace(
                                ['action="/properties"', 'href="/properties"'],
                                ['action="' . $siteBasePsf . '/properties"', 'href="' . $siteBasePsf . '/properties"'],
                                $pswHtml
                            );
                        }
                    }
                    $psfHtml = str_replace(
                        ['action="/properties"', 'href="/properties"'],
                        ['action="' . $siteBasePsf . '/properties"', 'href="' . $siteBasePsf . '/properties"'],
                        $psfHtml
                    ) . $pswHtml;
                    $injected = false;
                    if (preg_match('/(<div\b[^>]*class=["\'][^"\']*module[^"\']*["\'][^>]*>[\s\S]*?<\/div>)/i', $html)) {
                        $htmlTry = preg_replace(
                            '/(<form\b[^>]*action=["\'][^"\']*\/properties["\'][^>]*>[\s\S]*?<\/form>\s*<\/div>)/i',
                            '$1' . $psfHtml,
                            $html,
                            1,
                            $repCount
                        );
                        if ($htmlTry !== null && $repCount > 0) {
                            $html = $htmlTry;
                            $injected = true;
                        }
                    }
                    if (!$injected) {
                        $htmlTry = preg_replace('/(<div class=["\']module newsletter-sign-up-form["\']>)/i', $psfHtml . '$1', $html, 1, $repCount);
                        if ($htmlTry !== null && $repCount > 0) {
                            $html = $htmlTry;
                        } elseif (preg_match('/(<div class=["\']module member-join-offer["\']>[\s\S]*?<\/div>)/i', $html)) {
                            $htmlTry2 = preg_replace('/(<div class=["\']module member-join-offer["\']>[\s\S]*?<\/div>)/i', '$1' . $psfHtml, $html, 1);
                            if ($htmlTry2 !== null) {
                                $html = $htmlTry2;
                            }
                        }
                    }
                }
            }

            // Task 53: Scoped Properties Grid View CSS & JS (Localhost only, preserves all existing classes/IDs/data-attrs)
            if (strpos($html, 'id="t53-local-prop-grid-css"') === false) {
                $t53LocalGridAssets = <<<'T53LOCAL'
<style id="t53-local-prop-grid-css">
/* Task 53: Scoped strictly to Properties Grid View (.grid-container.t53-grid-mode) */
.views .gridView.hidden-xs {
    display: inline-block !important;
}
.t53-grid-mode:not(.hidden),
.t53-grid-mode.row:not(.hidden) {
    display: flex !important;
    flex-wrap: wrap !important;
    align-items: stretch !important;
    position: static !important;
    margin-left: -10px !important;
    margin-right: -10px !important;
    width: auto !important;
    height: auto !important;
    max-width: none !important;
    box-sizing: border-box !important;
}
.t53-grid-mode:not(.hidden) > hr,
.t53-grid-mode:not(.hidden) > .clearfix {
    display: none !important;
}
.t53-grid-mode:not(.hidden) > .search_result,
.t53-grid-mode:not(.hidden) > .search_result.grid {
    position: static !important;
    left: auto !important;
    top: auto !important;
    right: auto !important;
    bottom: auto !important;
    transform: none !important;
    float: none !important;
    display: flex !important;
    align-items: stretch !important;
    box-sizing: border-box !important;
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    flex: 0 0 100% !important;
    padding: 0 10px !important;
    margin: 0 0 20px 0 !important;
}
@media (max-width: 767px) {
    .t53-grid-mode:not(.hidden),
    .t53-grid-mode.row:not(.hidden) {
        margin-left: 0 !important;
        margin-right: 0 !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
    }
    .t53-grid-mode:not(.hidden) > .search_result,
    .t53-grid-mode:not(.hidden) > .search_result.grid {
        width: 100% !important;
        max-width: 100% !important;
        flex: 0 0 100% !important;
        padding: 0 !important;
        margin: 0 0 16px 0 !important;
    }
    .t53-grid-mode > .search_result .posted_meta_data,
    .t53-grid-mode > .search_result .favorite_button {
        float: none !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }
    .t53-grid-mode > .search_result .favorite_button {
        text-align: right !important;
        margin-bottom: 6px !important;
    }
}
.t53-grid-mode > .search_result > .grid_element .favorite_button {
    align-self: flex-end !important;
    text-align: right !important;
    width: auto !important;
    max-width: 100% !important;
    float: none !important;
    padding: 0 !important;
    margin: 0 0 6px 0 !important;
    order: 0 !important;
}
.t53-grid-mode > .search_result > .grid_element .posted_meta_data {
    order: 0 !important;
}
.t53-grid-mode > .search_result > .grid_element .favorite_button .favorite {
    display: inline-flex !important;
    align-items: center !important;
    gap: 5px !important;
    background: #ffffff !important;
    border: 1px solid #cbd5e1 !important;
    border-radius: 16px !important;
    color: #192a56 !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    padding: 4px 10px !important;
    cursor: pointer !important;
    line-height: 1.2 !important;
}
.t53-grid-mode > .search_result > .grid_element .favorite_button .favorite:hover {
    border-color: #192a56 !important;
    background: #f1f5f9 !important;
}
.t53-grid-mode > .search_result > .grid_element .favorite_button .favorite[data-state="1"],
.t53-grid-mode > .search_result > .grid_element .favorite_button .favorite.active {
    color: #dc2626 !important;
    border-color: #fca5a5 !important;
    background: #fef2f2 !important;
}
@media (min-width: 768px) {
    .t53-grid-mode:not(.hidden) > .search_result,
    .t53-grid-mode:not(.hidden) > .search_result.grid {
        width: 50% !important;
        max-width: 50% !important;
        flex: 0 0 50% !important;
    }
}
@media (min-width: 992px) {
    .t53-grid-mode:not(.hidden) > .search_result,
    .t53-grid-mode:not(.hidden) > .search_result.grid {
        width: 33.3333% !important;
        max-width: 33.3333% !important;
        flex: 0 0 33.3333% !important;
    }
}
.t53-grid-mode > .search_result > .grid_element {
    display: flex !important;
    flex-direction: column !important;
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    background: #ffffff !important;
    border: 1px solid #d9e2ec !important;
    border-radius: 6px !important;
    box-shadow: 0 2px 8px rgba(25, 42, 86, 0.06) !important;
    overflow: hidden !important;
    padding: 12px !important;
    box-sizing: border-box !important;
    margin: 0 !important;
}
.t53-grid-mode > .search_result .img_section,
.t53-grid-mode > .search_result .mid_section {
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    float: none !important;
    margin-left: 0 !important;
    margin-right: 0 !important;
    padding-left: 0 !important;
    padding-right: 0 !important;
    word-wrap: break-word !important;
    overflow-wrap: break-word !important;
}
.t53-grid-mode > .search_result .img_section {
    flex: 0 0 auto !important;
    margin-bottom: 10px !important;
    overflow: hidden !important;
}
.t53-grid-mode > .search_result .img_section .alert-secondary,
.t53-grid-mode > .search_result .img_section .carousel,
.t53-grid-mode > .search_result .img_section .carousel-inner,
.t53-grid-mode > .search_result .img_section .carousel-inner > .item,
.t53-grid-mode > .search_result .img_section .carousel-inner > .item > a,
.t53-grid-mode > .search_result .img_section .royalSlider,
.t53-grid-mode > .search_result .img_section .royalSlider .rsOverflow,
.t53-grid-mode > .search_result .img_section .royalSlider .rsSlide,
.t53-grid-mode > .search_result .img_section .royalSlider .rsContent {
    height: 200px !important;
    min-height: 200px !important;
    max-height: 200px !important;
    width: 100% !important;
    max-width: 100% !important;
    overflow: hidden !important;
}
.t53-grid-mode > .search_result .img_section img.search_result_image,
.t53-grid-mode > .search_result .img_section .carousel-inner .item img,
.t53-grid-mode > .search_result .img_section .royalSlider img.rsImg {
    width: 100% !important;
    max-width: 100% !important;
    height: 200px !important;
    min-height: 200px !important;
    max-height: 200px !important;
    margin: 0 !important;
    object-fit: cover !important;
    object-position: center !important;
    display: block !important;
}
.t53-grid-mode > .search_result .img_section .bg-primary {
    background-color: #192a56 !important;
    border-color: #192a56 !important;
    padding: 7px 10px !important;
    font-size: 12.5px !important;
}
.t53-grid-mode > .search_result .img_section .bg-secondary {
    background-color: #273c75 !important;
    color: #ffffff !important;
    font-size: 17px !important;
    font-weight: 700 !important;
    padding: 8px 10px !important;
    line-height: 1.25 !important;
    letter-spacing: 0.01em !important;
    border-radius: 0 0 4px 4px !important;
}
.t53-grid-mode > .search_result .posted_meta_data:empty {
    display: none !important;
}
.t53-grid-mode > .search_result .mid_section {
    display: flex !important;
    flex-direction: column !important;
    flex: 1 1 auto !important;
}
.t53-grid-mode > .search_result .mid_section > .clearfix {
    display: none !important;
}
.t53-grid-mode > .search_result .mid_section > a.h3 {
    order: 1 !important;
    font-size: 16px !important;
    line-height: 1.35 !important;
    color: #192a56 !important;
    margin-top: 0 !important;
    margin-bottom: 6px !important;
}
.t53-grid-mode > .search_result .mid_section > .post-location-snippet:not(.t53-specs) {
    order: 2 !important;
    margin-bottom: 6px !important;
}
.t53-grid-mode > .search_result .mid_section > p {
    order: 3 !important;
    font-size: 13px !important;
    line-height: 1.45 !important;
    margin-bottom: 10px !important;
}
.t53-grid-mode > .search_result .mid_section > .t53-specs {
    order: 4 !important;
    margin-top: 0 !important;
    margin-bottom: 12px !important;
    padding-top: 10px !important;
    border-top: 1px solid #edf2f7 !important;
    font-size: 12.5px !important;
    color: #334155 !important;
}
.t53-grid-mode > .search_result .mid_section > .t53-cta-wrap,
.t53-grid-mode > .search_result .mid_section > .t53-cta-wrap.hidden-xs {
    display: block !important;
    order: 5 !important;
    margin-top: auto !important;
    padding-top: 0 !important;
    padding-bottom: 0 !important;
    width: 100% !important;
}
.t53-grid-mode > .search_result .mid_section > .t53-cta-wrap .view-details {
    width: 100% !important;
    float: none !important;
    margin-right: 0 !important;
    display: block !important;
    text-align: center !important;
    background-color: #192a56 !important;
    border-color: #192a56 !important;
    color: #ffffff !important;
    font-weight: 600 !important;
    padding: 9px 14px !important;
    border-radius: 4px !important;
}
.t53-grid-mode > .search_result .mid_section > .t53-cta-wrap .view-details:hover {
    background-color: #273c75 !important;
    border-color: #273c75 !important;
}
/* Property Search Results: truncate description to max 2 lines with ellipsis, keep View More visible */
.search_result .mid_section > p.t62-desc-clamp {
    position: relative;
    font-size: 13px;
    line-height: 1.45;
    margin-bottom: 10px;
}
.search_result .mid_section > p.t62-desc-clamp .t62-desc-text {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
}
.search_result .mid_section > p.t62-desc-clamp a {
    display: inline-block;
    margin-top: 2px;
    font-weight: 700;
}
</style>
<script id="t53-local-prop-grid-js">
(function () {
    function tagPropCardParts(gc) {
        var mids = gc.querySelectorAll('.search_result .mid_section');
        for (var i = 0; i < mids.length; i++) {
            var mid = mids[i];
            var btn = mid.querySelector('.view-details');
            if (btn && btn.parentElement && btn.parentElement !== mid) {
                btn.parentElement.classList.add('t53-cta-wrap');
            }
            var snips = mid.querySelectorAll('.post-location-snippet.tmargin');
            for (var j = 0; j < snips.length; j++) {
                snips[j].classList.add('t53-specs');
            }
            // Wrap description text node separately so 2-line clamp preserves View More link
            var descP = mid.querySelector('p');
            if (descP && !descP.classList.contains('t62-desc-clamp')) {
                var linkEl = descP.querySelector('a');
                if (linkEl) {
                    var span = document.createElement('span');
                    span.className = 't62-desc-text';
                    while (descP.firstChild && descP.firstChild !== linkEl) {
                        span.appendChild(descP.firstChild);
                    }
                    span.textContent = (span.textContent || '').replace(/\s*\.{3}\s*$/, '').trim() + '...';
                    descP.insertBefore(span, linkEl);
                    descP.classList.add('t62-desc-clamp');
                }
            }
        }
    }

    function stripMasonry(gc) {
        gc.style.height = 'auto';
        gc.style.position = '';
        if (window.jQuery && window.jQuery.fn && window.jQuery.fn.masonry) {
            var $gc = window.jQuery(gc);
            if ($gc.data('masonry')) {
                try { $gc.masonry('destroy'); } catch (e) {}
            }
        }
        var cards = gc.querySelectorAll('.search_result');
        for (var i = 0; i < cards.length; i++) {
            cards[i].style.position = '';
            cards[i].style.left = '';
            cards[i].style.top = '';
            cards[i].style.transform = '';
        }
    }

    function syncPropGridMode() {
        var gc = document.querySelector('.grid-container');
        if (!gc) return;
        tagPropCardParts(gc);
        var gridBtn = document.querySelector('.views .gridView');
        var listBtn = document.querySelector('.views .listView');
        var mapBtn  = document.querySelector('.views .mapView');

        function applyMode() {
            tagPropCardParts(gc);
            var isGrid = !!(gridBtn && gridBtn.classList.contains('activeView'));
            if (isGrid) {
                gc.classList.add('t53-grid-mode');
                stripMasonry(gc);
                setTimeout(function () { if (gc.classList.contains('t53-grid-mode')) stripMasonry(gc); }, 180);
                setTimeout(function () { if (gc.classList.contains('t53-grid-mode')) stripMasonry(gc); }, 500);
                setTimeout(function () { if (gc.classList.contains('t53-grid-mode')) stripMasonry(gc); }, 1000);
            } else {
                gc.classList.remove('t53-grid-mode');
            }
        }

        if (!window.__t53LocalGridBound) {
            window.__t53LocalGridBound = true;
            if (gridBtn) gridBtn.addEventListener('click', function () { setTimeout(applyMode, 40); });
            if (listBtn) listBtn.addEventListener('click', function () { setTimeout(applyMode, 40); });
            if (mapBtn)  mapBtn.addEventListener('click', function () { setTimeout(applyMode, 40); });
            var resizeTimer = null;
            window.addEventListener('resize', function () {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(applyMode, 120);
            });
            document.addEventListener('click', function (ev) {
                var btn = ev.target && ev.target.closest ? ev.target.closest('.t53-grid-mode .favorite_button .favorite') : null;
                if (!btn) return;
                var prev = btn.getAttribute('data-state') || '0';
                setTimeout(function () {
                    if ((btn.getAttribute('data-state') || '0') !== prev) return;
                    var next = (prev === '1') ? '0' : '1';
                    btn.setAttribute('data-state', next);
                    btn.classList.toggle('active', next === '1');
                    var lbl = btn.querySelector('span[id^="bookmark-content"]') || btn.querySelector('span');
                    if (lbl) lbl.textContent = (next === '1') ? 'SAVED' : 'SAVE';
                }, 40);
            });
        }
        applyMode();
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', syncPropGridMode);
    } else {
        syncPropGridMode();
    }
    window.addEventListener('load', syncPropGridMode);
})();
</script>
<style id="t54-local-list-view-css">
/* Task 54: Scoped strictly to Property List View (.grid-container:not(.t53-grid-mode):not(.hidden)) */
.grid-container:not(.t53-grid-mode):not(.hidden) > hr {
    display: none !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result {
    width: 100% !important;
    margin: 0 0 18px 0 !important;
    padding: 0 !important;
    float: none !important;
    box-sizing: border-box !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result > .grid_element::before,
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result > .grid_element::after {
    content: none !important;
    display: none !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result > .grid_element {
    position: relative !important;
    display: grid !important;
    grid-template-columns: 280px minmax(0, 1fr) !important;
    grid-template-rows: auto 1fr !important;
    column-gap: 18px !important;
    row-gap: 10px !important;
    align-items: start !important;
    background: #ffffff !important;
    border: 1px solid #d9e2ec !important;
    border-radius: 6px !important;
    box-shadow: 0 2px 8px rgba(25, 42, 86, 0.06) !important;
    padding: 14px !important;
    box-sizing: border-box !important;
    width: 100% !important;
    min-width: 0 !important;
    margin-left: 0 !important;
    margin-right: 0 !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result > .grid_element > .posted_meta_data {
    grid-column: 1 / -1 !important;
    grid-row: 1 !important;
    width: 100% !important;
    float: none !important;
    padding: 0 110px 0 0 !important;
    margin: 0 !important;
    min-width: 0 !important;
    align-self: center !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result > .grid_element > .posted_meta_data:empty {
    display: none !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result > .grid_element > .favorite_button {
    position: absolute !important;
    top: 12px !important;
    right: 14px !important;
    width: auto !important;
    float: none !important;
    padding: 0 !important;
    margin: 0 !important;
    text-align: right !important;
    z-index: 3 !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result > .grid_element > .favorite_button .favorite {
    display: inline-flex !important;
    align-items: center !important;
    gap: 5px !important;
    background: #ffffff !important;
    border: 1px solid #cbd5e1 !important;
    border-radius: 16px !important;
    color: #192a56 !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    padding: 4px 10px !important;
    cursor: pointer !important;
    line-height: 1.2 !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result > .grid_element > .clearfix {
    display: none !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result > .grid_element > .img_section {
    grid-column: 1 / 2 !important;
    grid-row: 2 !important;
    width: 280px !important;
    max-width: 100% !important;
    float: none !important;
    padding: 0 !important;
    margin: 0 !important;
    overflow: hidden !important;
    border-radius: 4px !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .img_section .alert-secondary,
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .img_section .carousel,
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .img_section .carousel-inner,
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .img_section .carousel-inner > .item,
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .img_section .carousel-inner > .item > a,
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .img_section .royalSlider,
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .img_section .royalSlider .rsOverflow,
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .img_section .royalSlider .rsSlide,
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .img_section .royalSlider .rsContent {
    height: 190px !important;
    min-height: 190px !important;
    max-height: 190px !important;
    width: 100% !important;
    max-width: 100% !important;
    overflow: hidden !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .img_section img.search_result_image,
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .img_section .carousel-inner .item img,
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .img_section .royalSlider img.rsImg {
    width: 100% !important;
    height: 190px !important;
    min-height: 190px !important;
    max-height: 190px !important;
    object-fit: cover !important;
    object-position: center !important;
    display: block !important;
    margin: 0 !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .img_section .bg-primary {
    background-color: #192a56 !important;
    border-color: #192a56 !important;
    padding: 6px 10px !important;
    font-size: 12.5px !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .img_section .bg-secondary {
    background-color: #1f1f1f !important;
    color: #ffffff !important;
    font-size: 16.5px !important;
    font-weight: 700 !important;
    padding: 8px 10px !important;
    line-height: 1.25 !important;
    border-radius: 0 0 4px 4px !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result > .grid_element > .mid_section {
    grid-column: 2 / 3 !important;
    grid-row: 2 !important;
    width: 100% !important;
    min-width: 0 !important;
    float: none !important;
    padding: 0 !important;
    margin: 0 !important;
    align-self: stretch !important;
    display: flex !important;
    flex-direction: column !important;
    word-wrap: break-word !important;
    overflow-wrap: break-word !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .mid_section > .clearfix {
    display: none !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .mid_section > a.h3 {
    order: 1 !important;
    color: #192a56 !important;
    font-size: 18px !important;
    line-height: 1.3 !important;
    margin: 0 0 6px 0 !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .mid_section > .post-location-snippet:not(.t53-specs) {
    order: 2 !important;
    margin: 0 0 8px 0 !important;
    color: #475569 !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .mid_section > p {
    order: 3 !important;
    font-size: 13.5px !important;
    line-height: 1.45 !important;
    color: #334155 !important;
    margin: 0 0 10px 0 !important;
    display: -webkit-box !important;
    -webkit-line-clamp: 3 !important;
    -webkit-box-orient: vertical !important;
    overflow: hidden !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .mid_section > .t53-specs {
    order: 4 !important;
    margin: auto 0 10px 0 !important;
    padding: 10px 0 0 0 !important;
    border-top: 1px solid #edf2f7 !important;
    font-size: 13px !important;
    color: #334155 !important;
    display: flex !important;
    flex-wrap: wrap !important;
    align-items: center !important;
    gap: 8px 14px !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .mid_section > .t53-cta-wrap,
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .mid_section > .t53-cta-wrap.hidden-xs {
    order: 5 !important;
    display: block !important;
    margin: 0 !important;
    padding: 0 !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .mid_section > .t53-cta-wrap .view-details {
    background-color: #192a56 !important;
    border-color: #192a56 !important;
    color: #ffffff !important;
    font-weight: 600 !important;
    padding: 8px 20px !important;
    border-radius: 4px !important;
    width: auto !important;
    min-width: 140px !important;
    float: none !important;
    margin: 0 !important;
}
.grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .mid_section > .t53-cta-wrap .view-details:hover {
    background-color: #273c75 !important;
    border-color: #273c75 !important;
}
@media (max-width: 767px) {
    .grid-container:not(.t53-grid-mode):not(.hidden) > .search_result > .grid_element {
        grid-template-columns: minmax(0, 1fr) !important;
        grid-template-rows: auto auto auto !important;
    }
    .grid-container:not(.t53-grid-mode):not(.hidden) > .search_result > .grid_element > .favorite_button {
        grid-column: 1 / 2 !important;
    }
    .grid-container:not(.t53-grid-mode):not(.hidden) > .search_result > .grid_element > .img_section {
        grid-column: 1 / 2 !important;
        grid-row: 2 !important;
        width: 100% !important;
        max-width: 100% !important;
        margin-bottom: 0 !important;
    }
    .grid-container:not(.t53-grid-mode):not(.hidden) > .search_result > .grid_element > .mid_section {
        grid-column: 1 / 2 !important;
        grid-row: 3 !important;
        width: 100% !important;
        padding-left: 0 !important;
    }
    .grid-container:not(.t53-grid-mode):not(.hidden) > .search_result .mid_section > .t53-cta-wrap .view-details {
        width: 100% !important;
        display: block !important;
        text-align: center !important;
    }
}
</style>
T53LOCAL;
                $html = (strpos($html, '</body>') !== false)
                    ? str_replace('</body>', $t53LocalGridAssets . '</body>', $html)
                    : ($html . $t53LocalGridAssets);
            }

            // Task 53: Guard uninitialized masonry('destroy') calls on Properties page
            $html = str_replace(
                "\$('.grid-container').masonry('destroy');",
                "if (\$('.grid-container').data('masonry')) { \$('.grid-container').masonry('destroy'); }",
                $html
            );
            $html = str_replace(
                '$(".grid-container").masonry("destroy");',
                'if ($(".grid-container").data("masonry")) { $(".grid-container").masonry("destroy"); }',
                $html
            );

            // Task 53: Restore missing favorite/Save button in .favorite_button slots on Properties cards
            if (strpos($html, 'class="postItem"') !== false) {
                $t53FavIds = [];
                $t53Uid = (int)($_SESSION['user_id'] ?? $_SESSION['member_id'] ?? 0);
                if ($t53Uid > 0) {
                    $pdoFav = getDbConnection();
                    if ($pdoFav) {
                        try {
                            $stFav = $pdoFav->prepare("SELECT feature_id FROM users_favorites WHERE owner_id = ?");
                            $stFav->execute([$t53Uid]);
                            foreach ($stFav->fetchAll(PDO::FETCH_COLUMN) as $fid) {
                                $t53FavIds[(int)$fid] = true;
                            }
                        } catch (Throwable $eFav) {}
                    }
                }
                $html = preg_replace_callback(
                    '/(<div\b[^>]*\bfavorite_button\b[^>]*>[\s\S]*?<span\b[^>]*\bclass=["\']postItem["\']([^>]*)><\/span>)(\s*<div class=["\']clearfix["\']><\/div>\s*<\/div>)/i',
                    function ($m) use ($t53FavIds) {
                        if (strpos($m[1], 'favorite fa') !== false) {
                            return $m[0];
                        }
                        $attrs = $m[2];
                        $postId = 0;
                        $ownerId = 0;
                        if (preg_match('/\bdata-postid=["\'](\d+)["\']/i', $attrs, $pm)) { $postId = (int)$pm[1]; }
                        if (preg_match('/\bdata-userid=["\'](\d+)["\']/i', $attrs, $um)) { $ownerId = (int)$um[1]; }
                        $isSaved = ($postId > 0 && !empty($t53FavIds[$postId]));
                        $state = $isSaved ? '1' : '0';
                        $activeCls = $isSaved ? ' active' : '';
                        $label = $isSaved ? 'SAVED' : 'SAVE';
                        $btn = '<button type="button" class="item-post-list-' . $postId . ' favorite fa fa-heart' . $activeCls . '" aria-label="SAVE" data-count="" data-postid="' . $postId . '" data-userid="' . $ownerId . '" data-datatype="4" data-dataid="12" data-state="' . $state . '" data-activefeature="1"><span id="bookmark-content-' . $postId . '">' . $label . '</span> <span id="number-' . $postId . '"></span></button>';
                        return $m[1] . $btn . $m[3];
                    },
                    $html
                );
            }

            // Task 54: Hydrate missing List View price bar below .img_section using saved DB values
            if (strpos($html, 'class="search_result') !== false) {
                $t54PricesByGid = [];
                $pdoPr = getDbConnection();
                if ($pdoPr) {
                    try {
                        $stPr = $pdoPr->query("SELECT group_id, property_status, property_price FROM users_portfolio_groups WHERE data_id = 12");
                        if ($stPr) {
                            foreach ($stPr->fetchAll(PDO::FETCH_ASSOC) ?: [] as $prRow) {
                                $gid = (int)$prRow['group_id'];
                                $t54PricesByGid[$gid] = [
                                    'status' => strtolower(trim((string)($prRow['property_status'] ?? ''))),
                                    'col_price' => trim((string)($prRow['property_price'] ?? '')),
                                    'post_promo' => '',
                                    'monthly_rent' => '',
                                ];
                            }
                        }
                        if (!empty($t54PricesByGid)) {
                            $stPm = $pdoPr->query("SELECT database_id, `key`, `value` FROM users_meta WHERE `database` = 'users_portfolio_groups' AND `key` IN ('post_promo','property_monthly_rent')");
                            if ($stPm) {
                                foreach ($stPm->fetchAll(PDO::FETCH_ASSOC) ?: [] as $pmRow) {
                                    $gid = (int)$pmRow['database_id'];
                                    if (!isset($t54PricesByGid[$gid])) continue;
                                    $mk = (string)$pmRow['key'];
                                    $mv = trim((string)($pmRow['value'] ?? ''));
                                    if ($mk === 'post_promo') $t54PricesByGid[$gid]['post_promo'] = $mv;
                                    if ($mk === 'property_monthly_rent') $t54PricesByGid[$gid]['monthly_rent'] = $mv;
                                }
                            }
                        }
                    } catch (Throwable $ePr) {}
                }
                if (!empty($t54PricesByGid)) {
                    $t54Curr = (defined('SITE_CURRENCY') && SITE_CURRENCY !== '') ? SITE_CURRENCY : '₹';
                    $html = preg_replace_callback(
                        '/(<div\b[^>]*\bclass=["\']search_result\b[\s\S]*?<span\b[^>]*\bdata-postid=["\'](\d+)["\'][^>]*><\/span>[\s\S]*?<div\b[^>]*\bclass=["\']img_section\b[^>]*>[\s\S]*?)(\s*<\/div>\s*<div\b[^>]*\bclass=["\']mid_section\b)/i',
                        function ($m) use ($t54PricesByGid, $t54Curr) {
                            $gid = (int)$m[2];
                            if (strpos($m[1], 'class="bg-secondary') !== false || !isset($t54PricesByGid[$gid])) {
                                return $m[0];
                            }
                            $info = $t54PricesByGid[$gid];
                            $isRent = (strpos($info['status'], 'rent') !== false || $info['status'] === 'for_rent' || $info['status'] === 'sold');
                            $raw = $isRent
                                ? ($info['monthly_rent'] !== '' ? $info['monthly_rent'] : $info['col_price'])
                                : ($info['post_promo'] !== '' ? $info['post_promo'] : $info['col_price']);
                            $clean = preg_replace('/[^0-9.]/', '', $raw);
                            if ($clean === '' || (float)$clean <= 0) {
                                return $m[0];
                            }
                            $formatted = number_format((float)$clean, 2, '.', '');
                            $priceHtml = "\n" . '<div class="bg-secondary hpad font-lg text-center line-height-xl">' . htmlspecialchars($t54Curr . $formatted, ENT_QUOTES, 'UTF-8') . '</div>';
                            return $m[1] . $priceHtml . $m[3];
                        },
                        $html
                    );
                }
            }

            // Task 61: Render synced property-featured-badge (Widget 202) on eligible paid-plan Property List/Grid cards
            if (function_exists('bd_render_widget') && strpos($html, 'class="search_result') !== false && strpos($html, 't61-featured-badge') === false) {
                $t61OwnerBadgeCache = [];
                $t61PaidOwners = [];
                $pdoF = getDbConnection();
                if ($pdoF) {
                    try {
                        $stF = $pdoF->query(
                            "SELECT DISTINCT ud.user_id
                             FROM users_data AS ud
                             INNER JOIN subscription_types AS st ON st.subscription_id = ud.subscription_id
                             WHERE LOWER(TRIM(st.profile_type)) = 'paid'
                                OR CAST(st.monthly_amount AS DECIMAL(10,2)) > 0
                                OR CAST(st.yearly_amount AS DECIMAL(10,2)) > 0"
                        );
                        if ($stF) {
                            foreach ($stF->fetchAll(PDO::FETCH_COLUMN) ?: [] as $uidF) {
                                $t61PaidOwners[(int)$uidF] = true;
                            }
                        }
                    } catch (\Throwable $eF) {}
                }
                if (!empty($t61PaidOwners)) {
                    $t61DcCtx = $cat ?: ['data_id' => 12, 'data_filename' => 'properties'];
                    $html = preg_replace_callback(
                        '/(<div\b[^>]*\bclass=["\']search_result\b[\s\S]*?<span\b[^>]*\bdata-userid=["\'](\d+)["\'][^>]*><\/span>[\s\S]*?<div\b[^>]*\bclass=["\']mid_section\b[^>]*>\s*)(<a\s+class="h3 bold bmargin center-block")/i',
                        function ($m) use (&$t61OwnerBadgeCache, $t61PaidOwners, $t61DcCtx) {
                            $ownerId = (int)$m[2];
                            if (empty($t61PaidOwners[$ownerId])) {
                                return $m[0];
                            }
                            if (!array_key_exists($ownerId, $t61OwnerBadgeCache)) {
                                $prevDc  = $GLOBALS['dc'] ?? null;
                                $prevP   = $GLOBALS['p'] ?? null;
                                $GLOBALS['dc'] = $t61DcCtx;
                                $GLOBALS['p']  = ['data_id' => 12, 'user_id' => $ownerId];
                                $t61OwnerBadgeCache[$ownerId] = trim((string)bd_render_widget('property-featured-badge', [
                                    'dc' => $GLOBALS['dc'],
                                    'p'  => $GLOBALS['p'],
                                    'w'  => $GLOBALS['w'] ?? [],
                                ]));
                                $GLOBALS['dc'] = $prevDc;
                                $GLOBALS['p']  = $prevP;
                            }
                            if ($t61OwnerBadgeCache[$ownerId] === '') {
                                return $m[0];
                            }
                            return $m[1] . $t61OwnerBadgeCache[$ownerId] . "\n            " . $m[3];
                        },
                        $html
                    );
                }
            }

            // Task 55: Scoped Properties Map View CSS & JS (Localhost only; pin enrichment runs after $postPinsHtml injection)
            if (strpos($html, 'id="t55-local-prop-map-js"') === false) {

                $t55LocalMapAssets = <<<'T55LOCALMAP'
<style id="t55-local-prop-map-css">
/* Task 55: Scoped strictly to Localhost Properties Map View popup */
.map_container .gm-style-iw-c:has(.t55-map-iw) {
    padding: 0 !important;
    border-radius: 8px !important;
    box-shadow: 0 8px 24px rgba(25, 42, 86, 0.22) !important;
    max-width: 268px !important;
    overflow: visible !important;
}
.map_container .gm-style-iw-d:has(.t55-map-iw) {
    overflow: visible !important;
    max-height: none !important;
    padding: 0 !important;
}
.map_container .gm-style-iw-c:has(.t55-map-iw) .gm-ui-hover-effect {
    position: absolute !important;
    top: 6px !important;
    right: 6px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    background: rgba(255, 255, 255, 0.95) !important;
    border-radius: 50% !important;
    width: 28px !important;
    height: 28px !important;
    padding: 0 !important;
    margin: 0 !important;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.18) !important;
    overflow: hidden !important;
    z-index: 5 !important;
}
.map_container .gm-style-iw-c:has(.t55-map-iw) .gm-ui-hover-effect > span,
.map_container .gm-style-iw-c:has(.t55-map-iw) .gm-ui-hover-effect > img {
    margin: 0 !important;
    width: 16px !important;
    height: 16px !important;
    display: block !important;
}
.t55-map-iw {
    width: 256px;
    max-width: 256px;
    background: #ffffff;
    border-radius: 8px;
    overflow: hidden;
    box-sizing: border-box;
    text-align: left;
}
.t55-map-iw-media {
    position: relative;
    width: 100%;
    height: 132px;
    background: #f1f5f9;
    overflow: hidden;
}
.t55-map-iw-media img {
    width: 100%;
    height: 132px;
    object-fit: cover;
    object-position: center;
    display: block;
    margin: 0;
}
.t55-map-iw-badge {
    position: absolute;
    left: 8px;
    bottom: 8px;
    background: #192a56;
    color: #ffffff;
    font-size: 11px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 4px;
    line-height: 1.2;
}
.t55-map-iw-badge.is-rent { background: #273c75; }
.t55-map-iw-body { padding: 10px 12px 12px 12px; }
.t55-map-iw-price { font-size: 15px; font-weight: 700; color: #192a56; margin: 0 0 4px 0; line-height: 1.25; }
.t55-map-iw-title {
    display: block; font-size: 14px; font-weight: 700; color: #0f172a; margin: 0 0 4px 0;
    line-height: 1.3; text-decoration: none; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.t55-map-iw-title:hover { color: #192a56; text-decoration: none; }
.t55-map-iw-city {
    font-size: 12px; color: #64748b; margin: 0 0 10px 0; line-height: 1.3;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.t55-map-iw-cta {
    display: block; width: 100%; text-align: center; background: #192a56; color: #ffffff !important;
    font-size: 12.5px; font-weight: 600; padding: 7px 10px; border-radius: 4px; text-decoration: none !important; box-sizing: border-box;
}
.t55-map-iw-cta:hover { background: #273c75; }
</style>
<script id="t55-local-prop-map-js">
(function () {
    function escH(v) {
        var d = document.createElement('div');
        d.textContent = String(v || '');
        return d.innerHTML.replace(/"/g, '&quot;');
    }
    function priceIcon(label, isRent) {
        var txt = String(label || 'View');
        var w = Math.max(54, Math.round(txt.length * 7.6 + 20));
        var h = 28, th = h + 7, bg = isRent ? '#273c75' : '#192a56';
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' + w + '" height="' + th + '" viewBox="0 0 ' + w + ' ' + th + '">'
            + '<rect x="1" y="1" width="' + (w - 2) + '" height="' + (h - 2) + '" rx="13" ry="13" fill="' + bg + '" stroke="#ffffff" stroke-width="2"/>'
            + '<polygon points="' + (w / 2 - 5) + ',' + (h - 2) + ' ' + (w / 2 + 5) + ',' + (h - 2) + ' ' + (w / 2) + ',' + (th - 1) + '" fill="' + bg + '"/>'
            + '<text x="' + (w / 2) + '" y="' + (h / 2 + 4.5) + '" text-anchor="middle" font-family="Arial,sans-serif" font-size="11.5" font-weight="700" fill="#ffffff">' + escH(txt) + '</text>'
            + '</svg>';
        return {
            url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg),
            scaledSize: new google.maps.Size(w, th),
            anchor: new google.maps.Point(w / 2, th)
        };
    }
    function validCoord(lat, lng) {
        return isFinite(lat) && isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180 && !(lat === 0 && lng === 0);
    }
    function renderLocalT55Markers() {
        if (typeof window.mapSR === 'undefined' || !window.mapSR || typeof google === 'undefined' || !google.maps) return false;
        var pins = document.querySelectorAll('.google-pin-location:not(.t55-pinned)');
        if (!pins.length) return true;
        if (!window.__t55LocalIW) window.__t55LocalIW = new google.maps.InfoWindow({ maxWidth: 268 });
        if (!window.__t55LocalMarkers) window.__t55LocalMarkers = [];
        if (!window.__t55LocalDup) window.__t55LocalDup = {};
        var added = 0;

        for (var i = 0; i < pins.length; i++) {
            var el = pins[i];
            el.classList.add('marker-pin', 't55-pinned');
            var lat = parseFloat(el.getAttribute('data-lat'));
            var lng = parseFloat(el.getAttribute('data-lng'));
            if (!validCoord(lat, lng)) continue;

            var key = lat.toFixed(5) + ',' + lng.toFixed(5);
            var dup = window.__t55LocalDup[key] || 0;
            window.__t55LocalDup[key] = dup + 1;
            if (dup > 0) lng += (dup % 2 === 1 ? 1 : -1) * Math.ceil(dup / 2) * 0.00035;

            var title  = el.getAttribute('data-name') || '';
            var url    = el.getAttribute('data-t55-url') || el.getAttribute('data-filename') || '#';
            var photo  = el.getAttribute('data-t55-photo') || '';
            var city   = el.getAttribute('data-t55-city') || el.getAttribute('data-location') || '';
            var status = el.getAttribute('data-t55-status') || '';
            var price  = el.getAttribute('data-t55-price') || '';
            var pShort = el.getAttribute('data-t55-price-short') || price || 'View';
            var isRent = status.toLowerCase().indexOf('rent') !== -1;

            var mk = new google.maps.Marker({
                position: { lat: lat, lng: lng },
                map: window.mapSR,
                icon: priceIcon(pShort, isRent),
                title: title,
                zIndex: 100 + i
            });

            var media = photo
                ? '<div class="t55-map-iw-media"><a href="' + escH(url) + '"><img src="' + escH(photo) + '" alt="' + escH(title) + '"></a>'
                  + (status ? '<span class="t55-map-iw-badge' + (isRent ? ' is-rent' : '') + '">' + escH(status) + '</span>' : '') + '</div>'
                : '';
            var badgeInline = (!photo && status)
                ? '<div style="margin-bottom:4px;"><span class="t55-map-iw-badge' + (isRent ? ' is-rent' : '') + '" style="position:static;display:inline-block;">' + escH(status) + '</span></div>'
                : '';
            var iw = '<div class="t55-map-iw">' + media + '<div class="t55-map-iw-body">' + badgeInline
                + (price ? '<div class="t55-map-iw-price">' + escH(price) + '</div>' : '')
                + '<a class="t55-map-iw-title" href="' + escH(url) + '">' + escH(title) + '</a>'
                + (city ? '<div class="t55-map-iw-city"><i class="fa fa-map-marker text-danger"></i> ' + escH(city) + '</div>' : '')
                + '<a class="t55-map-iw-cta" href="' + escH(url) + '">View More</a></div></div>';

            (function (m, html) {
                m.addListener('click', function () {
                    window.__t55LocalIW.setContent(html);
                    window.__t55LocalIW.open(window.mapSR, m);
                });
            })(mk, iw);

            window.__t55LocalMarkers.push(mk);
            added++;
        }

        if (added > 0 && window.__t55LocalMarkers.length) {
            if (window.__t55LocalMarkers.length === 1) {
                window.mapSR.setCenter(window.__t55LocalMarkers[0].getPosition());
                window.mapSR.setZoom(14);
            } else {
                var b = new google.maps.LatLngBounds();
                for (var k = 0; k < window.__t55LocalMarkers.length; k++) b.extend(window.__t55LocalMarkers[k].getPosition());
                window.mapSR.fitBounds(b);
            }
        }
        return true;
    }
    function hookLocalMap() {
        if (typeof window.initializeMapSR === 'function' && !window.__t55LocalHooked) {
            window.__t55LocalHooked = true;
            window.initializeMapSR = function () { return renderLocalT55Markers(); };
        }
        var mapBtn = document.querySelector('.views .mapView');
        if (mapBtn && !window.__t55LocalBtnBound) {
            window.__t55LocalBtnBound = true;
            mapBtn.addEventListener('click', function () {
                var tries = 0;
                var timer = setInterval(function () {
                    tries++;
                    var ok = renderLocalT55Markers();
                    if ((ok && window.__t55LocalMarkers && window.__t55LocalMarkers.length > 0) || tries >= 30) {
                        clearInterval(timer);
                    }
                }, 200);
            });
        }
        if (window.mapSR && document.querySelectorAll('.google-pin-location:not(.t55-pinned)').length > 0) {
            renderLocalT55Markers();
        }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', hookLocalMap);
    else hookLocalMap();
    window.addEventListener('load', hookLocalMap);
})();
</script>
T55LOCALMAP;
                $html = (strpos($html, '</body>') !== false)
                    ? str_replace('</body>', $t55LocalMapAssets . '</body>', $html)
                    : ($html . $t55LocalMapAssets);
            }

            // Task 56: Professional Property Filters (Localhost only, reuses all 3 existing widgets)
            if (strpos($html, 'id="t56-local-prop-filters-js"') === false && strpos($html, 'id="t56-prop-filters-js"') === false) {
                $t56LocalFilterAssets = <<<'T56LOCAL'
<style id="t56-local-prop-filters-css">
/* Task 56: Scoped strictly to Localhost Properties Filters */
#t56-status-tabs {
    display: flex; align-items: center; gap: 6px;
    margin: 0 0 10px 0; padding: 0; border-bottom: 1px solid #e2e8f0;
}
#t56-status-tabs .t56-tab-btn {
    background: transparent; border: none; border-bottom: 3px solid transparent;
    color: #475569; font-size: 13.5px; font-weight: 600; padding: 7px 14px;
    cursor: pointer; line-height: 1.25; margin-bottom: -1px;
}
#t56-status-tabs .t56-tab-btn:hover { color: #192a56; }
#t56-status-tabs .t56-tab-btn.is-active { color: #192a56; border-bottom-color: #192a56; }
#t56-topbar-toolbar {
    background: #ffffff; border: 1px solid #d9e2ec; border-radius: 6px;
    box-shadow: 0 2px 8px rgba(25, 42, 86, 0.05); padding: 12px 14px; margin: 0 0 18px 0; clear: both;
}
#t56-topbar-toolbar .t56-tb-row { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 10px; }
#t56-topbar-toolbar .t56-tb-group { display: flex; flex-direction: column; gap: 3px; }
#t56-topbar-toolbar .t56-tb-group label { font-size: 11.5px; font-weight: 600; color: #475569; margin: 0; }
#t56-topbar-toolbar .t56-tb-group input {
    height: 34px; width: 125px; padding: 4px 8px; font-size: 13px; border: 1px solid #cbd5e1; border-radius: 4px;
}
#t56-topbar-toolbar .t56-tb-actions { display: flex; align-items: center; gap: 6px; margin-left: auto; }
#t56-topbar-toolbar .t56-tb-apply {
    height: 34px; padding: 5px 14px; font-size: 13px; font-weight: 600; color: #ffffff;
    background: #192a56; border: 1px solid #192a56; border-radius: 4px; cursor: pointer;
}
#t56-topbar-toolbar .t56-tb-apply:hover { background: #273c75; border-color: #273c75; }
#t56-topbar-toolbar .t56-tb-reset {
    height: 34px; padding: 6px 12px; font-size: 13px; font-weight: 600; color: #334155;
    background: #ffffff; border: 1px solid #cbd5e1; border-radius: 4px; text-decoration: none;
    display: inline-flex; align-items: center;
}
#property-simple-filters-module.t56-topbar-mode {
    background: #ffffff; border: 1px solid #d9e2ec; border-radius: 6px;
    box-shadow: 0 2px 8px rgba(25, 42, 86, 0.05); padding: 12px 14px; margin: 0 0 18px 0; clear: both;
}
#property-simple-filters-module.t56-topbar-mode > h3,
#property-simple-filters-module.t56-topbar-mode > .clearfix { display: none; }
#property-simple-filters-module.t56-topbar-mode #propertySimpleFiltersForm {
    display: flex; flex-wrap: wrap; align-items: flex-end; gap: 10px; margin: 0;
}
#property-simple-filters-module.t56-topbar-mode #propertySimpleFiltersForm > .form-group,
#property-simple-filters-module.t56-topbar-mode #propertySimpleFiltersForm > .row > div > .form-group { margin: 0 !important; }
#property-simple-filters-module.t56-topbar-mode #propertySimpleFiltersForm > .row {
    display: flex; gap: 8px; margin: 0 !important; flex: 0 0 auto;
}
#property-simple-filters-module.t56-topbar-mode #propertySimpleFiltersForm > .row > .col-xs-6 {
    width: 112px !important; padding: 0 !important; float: none !important;
}
#property-simple-filters-module.t56-topbar-mode .t56-hide-status { display: none !important; }
#property-simple-filters-module.t56-topbar-mode #propertySimpleFiltersForm .control-label {
    font-size: 11.5px; font-weight: 600; color: #475569; margin-bottom: 3px; display: block;
}
#property-simple-filters-module.t56-topbar-mode #propertySimpleFiltersForm .form-control {
    height: 34px; padding: 4px 8px; font-size: 13px; min-width: 110px;
}
#property-simple-filters-module.t56-topbar-mode #propertySimpleFiltersForm > #psf_beds_wrap { flex: 0 0 105px; }
#property-simple-filters-module.t56-topbar-mode #propertySimpleFiltersForm > .col-md-12.nopad.tmargin {
    width: auto !important; flex: 0 0 auto; display: flex; align-items: center; gap: 6px;
    margin: 0 0 0 auto !important; padding: 0 !important; float: none !important;
}
#property-simple-filters-module.t56-topbar-mode #propertySimpleFiltersForm button[type="submit"],
#property-simple-filters-module.t56-topbar-mode #propertySimpleFiltersForm a.btn-default {
    width: auto !important; display: inline-block !important; margin: 0 !important;
    height: 34px; padding: 5px 14px; font-size: 13px; line-height: 1.4; white-space: nowrap;
}
#property-simple-filters-module.t56-topbar-mode #propertySimpleFiltersForm button[type="submit"] {
    background-color: #192a56; border-color: #192a56;
}
#property-simple-filters-module.t56-topbar-mode #propertySimpleFiltersForm button[type="submit"]:hover {
    background-color: #273c75; border-color: #273c75;
}
#property_slider, #property_slider .ui-rangeSlider, #property_slider .ui-rangeSlider-container, #property_slider .ui-rangeSlider-innerBar {
    max-width: 100% !important; box-sizing: border-box !important;
}
#property_slider { width: 100% !important; }
#property_slider .ui-rangeSlider-bar { max-width: 100% !important; box-sizing: border-box !important; }
#property_slider .ui-rangeSlider-label { max-width: 48% !important; box-sizing: border-box !important; }
.t56-orig-search-module { max-width: 100% !important; box-sizing: border-box !important; }
#t56-mobile-filter-btn {
    display: none; align-items: center; gap: 5px; background: #192a56; color: #ffffff;
    border: 1px solid #192a56; border-radius: 4px; padding: 5px 10px; font-size: 12.5px;
    font-weight: 600; line-height: 1.2; cursor: pointer; margin-right: 8px; vertical-align: middle;
    white-space: nowrap; flex-shrink: 0; width: auto;
}
#t56-mobile-filter-btn .t56-badge {
    background: #ffffff; color: #192a56; border-radius: 10px; font-size: 10.5px;
    font-weight: 700; padding: 1px 6px; line-height: 1.2;
}
#t56-drawer-backdrop { display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.5); z-index: 9998; }
#t56-drawer-header, #t56-drawer-footer { display: none; }
@media (max-width: 767px) {
    div:has(> .feature_results_header):has(> .views) {
        flex-wrap: wrap !important;
        align-items: center !important;
        gap: 10px 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        box-sizing: border-box !important;
    }
    div:has(> .feature_results_header):has(> .views) > .feature_results_header {
        flex: 0 0 100% !important;
        width: 100% !important;
        order: 1 !important;
    }
    div:has(> .feature_results_header):has(> .views) > .feature_results_header h1 {
        font-size: 28px !important;
        line-height: 1.2 !important;
    }
    div:has(> .feature_results_header):has(> .views) > #t56-mobile-filter-btn {
        margin-right: auto !important;
        order: 2 !important;
    }
    div:has(> .feature_results_header):has(> .views) > .views {
        margin-left: auto !important;
        order: 3 !important;
        flex-shrink: 0 !important;
    }
    #t56-topbar-toolbar { display: none !important; }
    #t56-mobile-filter-btn { display: inline-flex; }
    #property-simple-filters-module.t56-topbar-mode,
    #property-simple-filters-module,
    #property-stepwise-filters-module,
    .t56-orig-search-module { display: none !important; }
    .t56-mobile-row { display: flex !important; flex-direction: column !important; }
    .t56-mobile-results { order: 1 !important; width: 100% !important; }
    .t56-mobile-sidebar { order: 2 !important; width: 100% !important; }
    body.t56-drawer-open { overflow: hidden; }
    body.t56-drawer-open #t56-drawer-backdrop { display: block; }
    .t56-sidebar-filters-host.t56-is-open {
        display: flex !important; flex-direction: column !important; position: fixed !important;
        top: 0 !important; right: 0 !important; bottom: 0 !important;
        width: min(360px, 92vw) !important; max-width: 92vw !important; background: #ffffff !important;
        z-index: 9999 !important; padding: 0 !important; margin: 0 !important;
        box-shadow: -6px 0 24px rgba(15, 23, 42, 0.25) !important; overflow: hidden !important;
    }
    .t56-sidebar-filters-host.t56-is-open #t56-drawer-header {
        display: flex; align-items: center; justify-content: space-between; padding: 12px 16px;
        background: #192a56; color: #ffffff; font-size: 15px; font-weight: 700; flex: 0 0 auto;
    }
    .t56-sidebar-filters-host.t56-is-open #t56-drawer-close {
        background: transparent; border: none; color: #ffffff; font-size: 22px;
        line-height: 1; padding: 0 4px; cursor: pointer;
    }
    .t56-sidebar-filters-host.t56-is-open #t56-drawer-body { flex: 1 1 auto; overflow-y: auto; padding: 14px 16px; }
    .t56-sidebar-filters-host.t56-is-open #t56-drawer-body #property-simple-filters-module,
    .t56-sidebar-filters-host.t56-is-open #t56-drawer-body #property-stepwise-filters-module,
    .t56-sidebar-filters-host.t56-is-open #t56-drawer-body .t56-orig-search-module {
        display: block !important; margin-bottom: 14px;
    }
    .t56-sidebar-filters-host.t56-is-open #property-simple-filters-module .t56-hide-status { display: block !important; }
    .t56-sidebar-filters-host.t56-is-open #t56-drawer-footer {
        display: flex; gap: 8px; padding: 12px 16px; border-top: 1px solid #e2e8f0;
        background: #f8fafc; flex: 0 0 auto;
    }
    .t56-sidebar-filters-host.t56-is-open #t56-drawer-apply {
        flex: 1 1 auto; background: #192a56; border: 1px solid #192a56; color: #ffffff;
        font-weight: 600; padding: 9px 12px; border-radius: 4px;
    }
    .t56-sidebar-filters-host.t56-is-open #t56-drawer-reset {
        flex: 0 0 auto; background: #ffffff; border: 1px solid #cbd5e1; color: #334155;
        font-weight: 600; padding: 9px 14px; border-radius: 4px; text-decoration: none;
    }
}
</style>
<script id="t56-local-prop-filters-js">
(function () {
    function guardMasonryDestroy() {
        if (window.jQuery && window.jQuery.fn && window.jQuery.fn.masonry && !window.__t56MasonryGuarded) {
            var origM = window.jQuery.fn.masonry;
            window.jQuery.fn.masonry = function () {
                if (arguments[0] === 'destroy' && !this.data('masonry')) return this;
                return origM.apply(this, arguments);
            };
            window.__t56MasonryGuarded = true;
        }
    }
    function findOptionVal(sel, kind) {
        if (!sel) return '';
        for (var i = 0; i < sel.options.length; i++) {
            var v = String(sel.options[i].value || '').trim();
            var vl = v.toLowerCase();
            var tl = String(sel.options[i].textContent || '').trim().toLowerCase();
            if (!v) continue;
            if (kind === 'buy' && (vl === 'sell' || vl === 'for_sale' || tl.indexOf('sell') !== -1 || tl.indexOf('buy') !== -1 || tl.indexOf('sale') !== -1)) return v;
            if (kind === 'rent' && (vl === 'sold' || vl === 'for_rent' || tl.indexOf('rent') !== -1)) return v;
        }
        return '';
    }
    function activeFilterCount() {
        var p = new URLSearchParams(window.location.search);
        var keys = ['property_status','property_category','min_price','max_price','property_beds','bedrooms','step_city','step_locality','step_category','step_type'];
        var c = 0;
        for (var i = 0; i < keys.length; i++) if ((p.get(keys[i]) || '').trim() !== '') c++;
        return c;
    }
    function initLocalTask56() {
        guardMasonryDestroy();
        if (window.__t56LocalInitialized || document.getElementById('t56-topbar-toolbar')) return;
        var mod = document.getElementById('property-simple-filters-module');
        var form = document.getElementById('propertySimpleFiltersForm');
        var statusSel = document.getElementById('psf_status');
        var gridContainer = document.querySelector('.grid-container');
        if (!mod || !form || !statusSel || !gridContainer) return;
        window.__t56LocalInitialized = true;

        var origParent = mod.parentNode, origNext = mod.nextSibling;
        var stepwiseMod = document.getElementById('property-stepwise-filters-module');
        var stepOrigParent = stepwiseMod ? stepwiseMod.parentNode : null;
        var stepOrigNext = stepwiseMod ? stepwiseMod.nextSibling : null;

        var origSearchMod = null;
        var allForms = document.querySelectorAll('form[action*="/properties"]');
        for (var f = 0; f < allForms.length; f++) {
            var fm = allForms[f];
            if (fm.id === 'propertySimpleFiltersForm' || fm.id === 'propertyStepwiseFiltersForm') continue;
            var wrap = fm.closest('.module');
            if (wrap && wrap !== mod && wrap !== stepwiseMod) {
                origSearchMod = wrap;
                origSearchMod.classList.add('t56-orig-search-module');
                break;
            }
        }
        var origSearchParent = origSearchMod ? origSearchMod.parentNode : null;
        var origSearchNext = origSearchMod ? origSearchMod.nextSibling : null;

        var resultsCol = gridContainer.closest('.col-md-9, .col-sm-9, .col-lg-9');
        var sidebarCol = origSearchMod ? origSearchMod.closest('.col-md-3, .col-sm-3, .col-lg-3') : (origParent ? origParent.closest('.col-md-3, .col-sm-3, .col-lg-3') : null);
        if (resultsCol && sidebarCol && resultsCol.parentNode === sidebarCol.parentNode) {
            resultsCol.parentNode.classList.add('t56-mobile-row');
            resultsCol.classList.add('t56-mobile-results');
            sidebarCol.classList.add('t56-mobile-sidebar');
        }

        var buyVal = findOptionVal(statusSel, 'buy');
        var rentVal = findOptionVal(statusSel, 'rent');
        var minInput = document.getElementById('psf_min_price');
        var maxInput = document.getElementById('psf_max_price');
        var resetAction = form.getAttribute('action') || '/properties';

        var toolbar = document.createElement('div');
        toolbar.id = 't56-topbar-toolbar';
        toolbar.innerHTML = '<div id="t56-status-tabs" role="tablist">'
            + '<button type="button" class="t56-tab-btn" data-t56-tab="all">All</button>'
            + '<button type="button" class="t56-tab-btn" data-t56-tab="buy">Buy</button>'
            + '<button type="button" class="t56-tab-btn" data-t56-tab="rent">Rent</button>'
            + '</div>'
            + '<div class="t56-tb-row">'
            + '<div class="t56-tb-group"><label for="t56_tb_min_price">Min Price</label><input type="number" id="t56_tb_min_price" min="0" step="any" placeholder="Min ₹" value="' + (minInput ? String(minInput.value || '').replace(/"/g, '&quot;') : '') + '"></div>'
            + '<div class="t56-tb-group"><label for="t56_tb_max_price">Max Price</label><input type="number" id="t56_tb_max_price" min="0" step="any" placeholder="Max ₹" value="' + (maxInput ? String(maxInput.value || '').replace(/"/g, '&quot;') : '') + '"></div>'
            + '<div class="t56-tb-actions">'
            + '<button type="button" class="t56-tb-apply" id="t56_tb_apply_btn">Apply</button>'
            + '<a href="' + resetAction + '" class="t56-tb-reset">Reset</a>'
            + '</div></div>';
        gridContainer.parentNode.insertBefore(toolbar, gridContainer);

        var tabs = toolbar.querySelector('#t56-status-tabs');
        var tbMin = document.getElementById('t56_tb_min_price');
        var tbMax = document.getElementById('t56_tb_max_price');

        function syncTabs() {
            var urlStatus = '';
            try {
                urlStatus = String(new URLSearchParams(window.location.search).get('property_status') || '').trim();
            } catch (e) {}
            var cur = (urlStatus !== '') ? urlStatus : String(statusSel.value || '').trim();
            var curLow = cur.toLowerCase();
            var buyLow = String(buyVal || '').trim().toLowerCase();
            var rentLow = String(rentVal || '').trim().toLowerCase();
            var k = 'all';
            if (curLow !== '') {
                if ((buyLow && curLow === buyLow) || curLow === 'sell' || curLow === 'for_sale' || curLow === 'buy') {
                    k = 'buy';
                } else if ((rentLow && curLow === rentLow) || curLow === 'sold' || curLow === 'for_rent' || curLow.indexOf('rent') !== -1) {
                    k = 'rent';
                }
            }
            var btns = tabs.querySelectorAll('.t56-tab-btn');
            for (var i = 0; i < btns.length; i++) btns[i].classList.toggle('is-active', btns[i].getAttribute('data-t56-tab') === k);
        }
        tabs.addEventListener('click', function (ev) {
            var b = ev.target && ev.target.closest ? ev.target.closest('.t56-tab-btn') : null;
            if (!b) return;
            var k = b.getAttribute('data-t56-tab');
            statusSel.value = (k === 'buy') ? buyVal : ((k === 'rent') ? rentVal : '');
            if (minInput && tbMin) minInput.value = tbMin.value;
            if (maxInput && tbMax) maxInput.value = tbMax.value;
            syncTabs();
            form.submit();
        });
        document.getElementById('t56_tb_apply_btn').addEventListener('click', function () {
            if (minInput && tbMin) minInput.value = tbMin.value;
            if (maxInput && tbMax) maxInput.value = tbMax.value;
            form.submit();
        });
        statusSel.addEventListener('change', syncTabs);
        syncTabs();

        var backdrop = document.createElement('div');
        backdrop.id = 't56-drawer-backdrop';
        document.body.appendChild(backdrop);

        var drawer = document.createElement('div');
        drawer.className = 't56-sidebar-filters-host';
        drawer.id = 't56-mobile-filter-drawer';
        drawer.style.display = 'none';
        drawer.innerHTML = '<div id="t56-drawer-header"><span>Filters</span><button type="button" id="t56-drawer-close" aria-label="Close">&times;</button></div>'
            + '<div id="t56-drawer-body"></div>'
            + '<div id="t56-drawer-footer"><button type="button" id="t56-drawer-apply">Apply Filters</button>'
            + '<a href="' + (form.getAttribute('action') || '/properties') + '" id="t56-drawer-reset">Reset</a></div>';
        document.body.appendChild(drawer);
        var drawerBody = document.getElementById('t56-drawer-body');

        var viewsEl = document.querySelector('.views');
        var cnt = activeFilterCount();
        var mobileBtn = document.createElement('button');
        mobileBtn.type = 'button';
        mobileBtn.id = 't56-mobile-filter-btn';
        mobileBtn.innerHTML = '<i class="fa fa-sliders"></i> Filters' + (cnt > 0 ? ' <span class="t56-badge">' + cnt + '</span>' : '');
        if (viewsEl && viewsEl.parentNode) viewsEl.parentNode.insertBefore(mobileBtn, viewsEl);

        function refreshSlider() {
            setTimeout(function () {
                if (window.jQuery && window.jQuery('#property_slider').length) {
                    var $ps = window.jQuery('#property_slider');
                    try {
                        if ($ps.data('rangeSlider') || $ps.hasClass('ui-rangeSlider')) $ps.rangeSlider('resize');
                    } catch (e) {}
                }
            }, 60);
        }
        function safeInsert(parent, node, ref) {
            if (!parent || !node) return;
            if (ref && ref.parentNode === parent) {
                parent.insertBefore(node, ref);
            } else {
                parent.appendChild(node);
            }
        }
        function restoreAll() {
            if (origSearchMod && origSearchParent && origSearchMod.parentNode !== origSearchParent) safeInsert(origSearchParent, origSearchMod, origSearchNext);
            if (origParent && mod.parentNode !== origParent) safeInsert(origParent, mod, origNext);
            if (stepwiseMod && stepOrigParent && stepwiseMod.parentNode !== stepOrigParent) safeInsert(stepOrigParent, stepwiseMod, stepOrigNext);
            refreshSlider();
        }
        function place() {
            if (window.innerWidth >= 768) {
                closeDrawer();
                restoreAll();
            } else {
                if (drawer.classList.contains('t56-is-open')) {
                    if (origSearchMod && origSearchMod.parentNode !== drawerBody) drawerBody.appendChild(origSearchMod);
                    if (mod.parentNode !== drawerBody) drawerBody.appendChild(mod);
                    if (stepwiseMod && stepwiseMod.parentNode !== drawerBody) drawerBody.appendChild(stepwiseMod);
                } else {
                    restoreAll();
                }
            }
            refreshSlider();
        }
        function openDrawer() {
            if (origSearchMod && origSearchMod.parentNode !== drawerBody) drawerBody.appendChild(origSearchMod);
            if (mod.parentNode !== drawerBody) drawerBody.appendChild(mod);
            if (stepwiseMod && stepwiseMod.parentNode !== drawerBody) drawerBody.appendChild(stepwiseMod);
            mod.classList.remove('t56-topbar-mode');
            drawer.style.display = '';
            drawer.classList.add('t56-is-open');
            document.body.classList.add('t56-drawer-open');
            refreshSlider();
        }
        function closeDrawer() {
            drawer.classList.remove('t56-is-open');
            drawer.style.display = 'none';
            document.body.classList.remove('t56-drawer-open');
            if (window.innerWidth < 768) restoreAll();
            refreshSlider();
        }

        mobileBtn.addEventListener('click', openDrawer);
        backdrop.addEventListener('click', closeDrawer);
        document.getElementById('t56-drawer-close').addEventListener('click', closeDrawer);
        document.getElementById('t56-drawer-apply').addEventListener('click', function () { form.submit(); });
        if (viewsEl) viewsEl.addEventListener('click', refreshSlider);

        var rTimer = null;
        window.addEventListener('resize', function () { clearTimeout(rTimer); rTimer = setTimeout(place, 120); });
        place();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initLocalTask56);
    else initLocalTask56();
    window.addEventListener('load', initLocalTask56);
})();
</script>
T56LOCAL;
                $html = (strpos($html, '</body>') !== false)
                    ? str_replace('</body>', $t56LocalFilterAssets . '</body>', $html)
                    : ($html . $t56LocalFilterAssets);
            }

            // Task 56: Move existing Join Our Newsletter module below results & pagination on mobile (<768px) only
            if (strpos($html, 'id="t56-local-newsletter-mobile-js"') === false) {
                $t56NlJs = <<<'T56NL'
<script id="t56-local-newsletter-mobile-js">
(function () {
    function initNewsletterMobilePos() {
        if (window.__t56NlPosBound) return;
        var nl = document.querySelector('.module.newsletter-sign-up-form');
        var gc = document.querySelector('.grid-container');
        if (!nl || !gc) return;
        window.__t56NlPosBound = true;

        var origMarker = document.createComment('t56-newsletter-orig');
        nl.parentNode.insertBefore(origMarker, nl);

        function placeNewsletter() {
            if (window.innerWidth < 768) {
                var anchor = document.querySelector('.post-pagination-block') || document.getElementById('insta-load-wrapper') || gc;
                if (anchor && anchor.parentNode) {
                    if (anchor.nextSibling !== nl) {
                        anchor.parentNode.insertBefore(nl, anchor.nextSibling);
                    }
                    nl.style.marginTop = '20px';
                }
            } else {
                if (origMarker.parentNode && origMarker.nextSibling !== nl) {
                    origMarker.parentNode.insertBefore(nl, origMarker.nextSibling);
                }
                nl.style.marginTop = '';
            }
        }

        var t = null;
        window.addEventListener('resize', function () {
            clearTimeout(t);
            t = setTimeout(placeNewsletter, 120);
        });
        placeNewsletter();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initNewsletterMobilePos);
    else initNewsletterMobilePos();
    window.addEventListener('load', initNewsletterMobilePos);
})();
</script>
T56NL;
                $html = (strpos($html, '</body>') !== false)
                    ? str_replace('</body>', $t56NlJs . '</body>', $html)
                    : ($html . $t56NlJs);
            }

            // 1. Repopulate Keyword field (q)
            $html = preg_replace_callback(
                '/<input\b([^>]*\bname=[\'"]q[\'"][^>]*)>/i',
                function($m) use ($searchQuery) {
                    $tag = $m[0];
                    $val = htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8');
                    if (preg_match('/\bvalue=([\'"])[^\'"]*\1/i', $tag)) {
                        return preg_replace('/\bvalue=([\'"])[^\'"]*\1/i', 'value="' . $val . '"', $tag);
                    }
                    return rtrim(substr($tag, 0, -1)) . ' value="' . $val . '">';
                },
                $html
            );

            // 2. Repopulate City / Location field (location_value)
            $html = preg_replace_callback(
                '/<input\b([^>]*\bname=[\'"]location_value[\'"][^>]*)>/i',
                function($m) use ($locationQuery) {
                    $tag = $m[0];
                    $val = htmlspecialchars($locationQuery, ENT_QUOTES, 'UTF-8');
                    if (preg_match('/\bvalue=([\'"])[^\'"]*\1/i', $tag)) {
                        return preg_replace('/\bvalue=([\'"])[^\'"]*\1/i', 'value="' . $val . '"', $tag);
                    }
                    return rtrim(substr($tag, 0, -1)) . ' value="' . $val . '">';
                },
                $html
            );

            // 3. Repopulate Status dropdown (property_status)
            if ($propertyStatusQuery !== '') {
                $html = preg_replace_callback(
                    '/<select\b([^>]*\bname=[\'"]property_status[\'"][^>]*)>([\s\S]*?)<\/select>/i',
                    function($m) use ($propertyStatusQuery) {
                        $openTag = $m[1];
                        $inner = $m[2];
                        $inner = preg_replace('/\s+selected(=([\'"])[^\'"]*\2)?/i', '', $inner);
                        $normStatus = strtolower(str_replace('_', ' ', trim($propertyStatusQuery)));
                        $inner = preg_replace_callback(
                            '/<option\b([^>]*\bvalue=([\'"])(.*?)\2[^>]*)>(.*?)<\/option>/i',
                            function($opt) use ($normStatus) {
                                $optVal = strtolower(str_replace('_', ' ', trim($opt[3])));
                                if ($optVal === $normStatus) {
                                    return '<option' . $opt[1] . ' selected="selected">' . $opt[4] . '</option>';
                                }
                                return $opt[0];
                            },
                            $inner
                        );
                        return '<select' . $openTag . '>' . $inner . '</select>';
                    },
                    $html
                );
            }

            // 4. Repopulate Property Type multi-select (property_type[])
            if (!empty($selectedPropTypes)) {
                $normSelectedTypes = array_map('mb_strtolower', $selectedPropTypes);
                $html = preg_replace_callback(
                    '/<select\b([^>]*\bname=[\'"]property_type\[\][\'"][^>]*)>([\s\S]*?)<\/select>/i',
                    function($m) use ($normSelectedTypes) {
                        $openTag = $m[1];
                        $inner = $m[2];
                        $inner = preg_replace('/\s+selected(=([\'"])[^\'"]*\2)?/i', '', $inner);
                        $inner = preg_replace_callback(
                            '/<option\b([^>]*\bvalue=([\'"])(.*?)\2[^>]*)>(.*?)<\/option>/i',
                            function($opt) use ($normSelectedTypes) {
                                $optVal = mb_strtolower(trim($opt[3]));
                                if (in_array($optVal, $normSelectedTypes, true)) {
                                    return '<option' . $opt[1] . ' selected="selected">' . $opt[4] . '</option>';
                                }
                                return $opt[0];
                            },
                            $inner
                        );
                        return '<select' . $openTag . '>' . $inner . '</select>';
                    },
                    $html
                );
            }

            // 5. Repopulate Bedrooms dropdown (bedrooms)
            if ($bedroomsQuery !== '') {
                $html = preg_replace_callback(
                    '/<select\b([^>]*\bname=[\'"]bedrooms[\'"][^>]*)>([\s\S]*?)<\/select>/i',
                    function($m) use ($bedroomsQuery) {
                        $openTag = $m[1];
                        $inner = $m[2];
                        $inner = preg_replace('/\s+selected(=([\'"])[^\'"]*\2)?/i', '', $inner);
                        $inner = preg_replace_callback(
                            '/<option\b([^>]*\bvalue=([\'"])(.*?)\2[^>]*)>(.*?)<\/option>/i',
                            function($opt) use ($bedroomsQuery) {
                                if (trim($opt[3]) === $bedroomsQuery) {
                                    return '<option' . $opt[1] . ' selected="selected">' . $opt[4] . '</option>';
                                }
                                return $opt[0];
                            },
                            $inner
                        );
                        return '<select' . $openTag . '>' . $inner . '</select>';
                    },
                    $html
                );
            }

            // 6. Repopulate Bathrooms dropdown (bathrooms)
            if ($bathroomsQuery !== '') {
                $html = preg_replace_callback(
                    '/<select\b([^>]*\bname=[\'"]bathrooms[\'"][^>]*)>([\s\S]*?)<\/select>/i',
                    function($m) use ($bathroomsQuery) {
                        $openTag = $m[1];
                        $inner = $m[2];
                        $inner = preg_replace('/\s+selected(=([\'"])[^\'"]*\2)?/i', '', $inner);
                        $inner = preg_replace_callback(
                            '/<option\b([^>]*\bvalue=([\'"])(.*?)\2[^>]*)>(.*?)<\/option>/i',
                            function($opt) use ($bathroomsQuery) {
                                if (trim($opt[3]) === $bathroomsQuery) {
                                    return '<option' . $opt[1] . ' selected="selected">' . $opt[4] . '</option>';
                                }
                                return $opt[0];
                            },
                            $inner
                        );
                        return '<select' . $openTag . '>' . $inner . '</select>';
                    },
                    $html
                );
            }

            // 7. Ensure selectpicker UI syncs with selected options
            $selectSyncJs = '<script>
(function() {
    function refreshPropertySelectpickers() {
        if (typeof jQuery !== "undefined" && jQuery.fn.selectpicker) {
            jQuery("#property_status, #type_property, #bedrooms, #bathrooms").each(function() {
                var $el = jQuery(this);
                if ($el.data("selectpicker")) {
                    $el.selectpicker("refresh");
                }
            });
        }
    }
    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", function() {
            setTimeout(refreshPropertySelectpickers, 100);
        });
    } else {
        setTimeout(refreshPropertySelectpickers, 100);
    }
})();
</script>';
            $html = str_replace('</body>', $selectSyncJs . PHP_EOL . '</body>', $html);
        }

        // 6. Tab 3: Sidebar To Use (category_sidebar)
        if ($categorySidebar === '' || strtolower($categorySidebar) === 'none' || strtolower($categorySidebar) === 'no sidebar') {
            $sidebarCss = '<style>.search_result_sidebar, #sidebar-container, .sidebar-mobile-col { display: none !important; } .feature_results_content, .search_result_body, .col-sm-8.col-md-9, .col-md-9.col-md-push-3 { width: 100% !important; float: none !important; left: auto !important; right: auto !important; }</style>';
            $html = str_replace('</head>', $sidebarCss . '</head>', $html);
        } else {
            // Guarantee side-by-side display on all desktop, laptop and tablet screens (>= 768px)
            // Neutralize Bootstrap row pseudo-elements to ensure robust flexbox column positioning
            $desktopSidebarCss = '<style id="sidebar-desktop-layout-css">
@media (min-width: 768px) {
    .content_w_sidebar {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: flex-start !important;
        justify-content: flex-start !important;
    }
    .content_w_sidebar:before,
    .content_w_sidebar:after,
    .content_w_sidebar::before,
    .content_w_sidebar::after {
        display: none !important;
        content: none !important;
        width: 0 !important;
        height: 0 !important;
    }
    .content_w_sidebar > .sidebar-mobile-col,
    .content_w_sidebar > .col-sm-4,
    .content_w_sidebar > .col-md-3,
    .sidebar-mobile-col,
    .col-md-3.col-md-pull-9,
    .search_result_sidebar {
        order: 1 !important;
        width: 25% !important;
        flex: 0 0 25% !important;
        max-width: 25% !important;
        min-width: 25% !important;
        float: none !important;
        left: 0 !important;
        right: auto !important;
        position: relative !important;
        display: block !important;
        visibility: visible !important;
        padding-left: 15px !important;
        padding-right: 15px !important;
        box-sizing: border-box !important;
    }
    .content_w_sidebar > .col-md-9,
    .content_w_sidebar > .col-sm-8,
    .col-md-9.col-md-push-3 {
        order: 2 !important;
        width: 75% !important;
        flex: 0 0 75% !important;
        max-width: 75% !important;
        min-width: 75% !important;
        float: none !important;
        left: 0 !important;
        right: auto !important;
        position: relative !important;
        display: block !important;
        padding-left: 15px !important;
        padding-right: 15px !important;
        box-sizing: border-box !important;
    }
}
</style>';
            $html = str_replace('</head>', $desktopSidebarCss . '</head>', $html);
            $html = str_replace('</body>', $desktopSidebarCss . PHP_EOL . '</body>', $html);

            // 7. Tab 3: Sidebar Position on Mobile Devices (top, hide, bottom - screens <= 767px)
            // STRICTLY APPLIES TO MOBILE ONLY
            if ($sidebarPositionMobile === 'top') {
                $mobileOrderCss = '<style id="sidebar-position-mobile-css">
@media (max-width: 767px) {
    .content_w_sidebar {
        display: flex !important;
        flex-direction: column !important;
    }
    .content_w_sidebar > .sidebar-mobile-col,
    .sidebar-mobile-col,
    .search_result_sidebar {
        order: -1 !important;
        margin-bottom: 25px !important;
        width: 100% !important;
        flex: 0 0 100% !important;
        max-width: 100% !important;
        float: none !important;
        left: auto !important;
        right: auto !important;
        display: block !important;
    }
    .content_w_sidebar > .col-md-9,
    .content_w_sidebar > .col-sm-8,
    .col-md-9.col-md-push-3 {
        order: 1 !important;
        width: 100% !important;
        flex: 0 0 100% !important;
        max-width: 100% !important;
        float: none !important;
        left: auto !important;
        right: auto !important;
    }
}
</style>';
                $html = str_replace('</head>', $mobileOrderCss . '</head>', $html);
                $html = str_replace('</body>', $mobileOrderCss . PHP_EOL . '</body>', $html);
            } elseif ($sidebarPositionMobile === 'hide') {
                $mobileOrderCss = '<style id="sidebar-position-mobile-css">
@media (max-width: 767px) {
    .content_w_sidebar > .sidebar-mobile-col,
    .sidebar-mobile-col,
    .search_result_sidebar,
    #sidebar-container {
        display: none !important;
    }
    .content_w_sidebar > .col-md-9,
    .content_w_sidebar > .col-sm-8,
    .col-md-9.col-md-push-3 {
        width: 100% !important;
        flex: 0 0 100% !important;
        max-width: 100% !important;
        float: none !important;
        left: auto !important;
        right: auto !important;
    }
}
</style>';
                $html = str_replace('</head>', $mobileOrderCss . '</head>', $html);
                $html = str_replace('</body>', $mobileOrderCss . PHP_EOL . '</body>', $html);
            } else {
                // Default: 'bottom'
                $mobileOrderCss = '<style id="sidebar-position-mobile-css">
@media (max-width: 767px) {
    .content_w_sidebar {
        display: flex !important;
        flex-direction: column !important;
    }
    .content_w_sidebar > .col-md-9,
    .content_w_sidebar > .col-sm-8,
    .col-md-9.col-md-push-3 {
        order: 1 !important;
        width: 100% !important;
        flex: 0 0 100% !important;
        max-width: 100% !important;
        float: none !important;
        left: auto !important;
        right: auto !important;
    }
    .content_w_sidebar > .sidebar-mobile-col,
    .sidebar-mobile-col,
    .search_result_sidebar {
        order: 2 !important;
        margin-top: 25px !important;
        width: 100% !important;
        flex: 0 0 100% !important;
        max-width: 100% !important;
        float: none !important;
        left: auto !important;
        right: auto !important;
        display: block !important;
    }
}
</style>';
                $html = str_replace('</head>', $mobileOrderCss . '</head>', $html);
                $html = str_replace('</body>', $mobileOrderCss . PHP_EOL . '</body>', $html);
            }
        }

        // 8. Tab 3: Display Google Map Option on Search Results Pages
        $mapAvailable = ((($dataId === 8) ? $enableResultsMap : ($enableResultsMap && $displayMap)) || $searchResultsStartView === '3') && $totalCount > 0;
        if ($mapAvailable) {
            // Dynamic Post Location Pins for Google Map View
            $displayItems = ($dataType === 4) ? ($groups ?? []) : ($posts ?? []);
            $postPinsHtml = '<div id="map-post-pins" class="map-post-pins" style="display:none !important;">'
                . mp_render_pins_html($displayItems, $postTypeSlug, (int)$dataId)
                . '</div>';

            if (strpos($html, '<div class="map_container">') !== false) {
                $html = str_replace('<div class="map_container">', '<div class="map_container">' . PHP_EOL . $postPinsHtml, $html);
            } else {
                $html = str_replace('</body>', $postPinsHtml . PHP_EOL . '</body>', $html);
            }

            // Task 55: Enrich injected .google-pin-location spans for Properties (data_id = 12) after $postPinsHtml exists
            if ($dataId === 12) {
                $t55LocalBySlug = [];
                $pdoM = getDbConnection();
                if ($pdoM) {
                    try {
                        $stM = $pdoM->query("SELECT group_id, group_filename, property_status, property_price, post_location FROM users_portfolio_groups WHERE data_id = 12");
                        $byGid = [];
                        if ($stM) {
                            foreach ($stM->fetchAll(PDO::FETCH_ASSOC) ?: [] as $mr) {
                                $gid = (int)$mr['group_id'];
                                $slug = trim((string)($mr['group_filename'] ?? ''), '/');
                                if ($slug === '') continue;
                                $byGid[$gid] = [
                                    'gid' => $gid,
                                    'slug' => $slug,
                                    'status' => strtolower(trim((string)($mr['property_status'] ?? ''))),
                                    'col_price' => trim((string)($mr['property_price'] ?? '')),
                                    'post_promo' => '',
                                    'monthly_rent' => '',
                                    'photo' => '',
                                    'city' => trim((string)($mr['post_location'] ?? '')),
                                ];
                            }
                        }
                        if (!empty($byGid)) {
                            $stMm = $pdoM->query("SELECT database_id, `key`, `value` FROM users_meta WHERE `database` = 'users_portfolio_groups' AND `key` IN ('post_promo','property_monthly_rent')");
                            if ($stMm) {
                                foreach ($stMm->fetchAll(PDO::FETCH_ASSOC) ?: [] as $mm) {
                                    $gid = (int)$mm['database_id'];
                                    if (!isset($byGid[$gid])) continue;
                                    if ($mm['key'] === 'post_promo') $byGid[$gid]['post_promo'] = trim((string)($mm['value'] ?? ''));
                                    if ($mm['key'] === 'property_monthly_rent') $byGid[$gid]['monthly_rent'] = trim((string)($mm['value'] ?? ''));
                                }
                            }
                            $stPh = $pdoM->query("SELECT group_id, file FROM users_portfolio WHERE data_id = 12 AND file IS NOT NULL AND file != '' ORDER BY `order` ASC, photo_id ASC");
                            if ($stPh) {
                                foreach ($stPh->fetchAll(PDO::FETCH_ASSOC) ?: [] as $ph) {
                                    $gid = (int)$ph['group_id'];
                                    if (!isset($byGid[$gid]) || $byGid[$gid]['photo'] !== '') continue;
                                    $f = trim((string)$ph['file']);
                                    if ($f !== '') {
                                        $byGid[$gid]['photo'] = (strpos($f, 'http') === 0 || strpos($f, '/') === 0) ? $f : (rtrim($basePath, '/') . '/photos/display/' . $f);
                                    }
                                }
                            }
                            foreach ($byGid as $entry) {
                                $t55LocalBySlug[$entry['slug']] = $entry;
                            }
                        }
                    } catch (Throwable $eM) {}
                }
                $t55FmtInr = function ($num) {
                    $abs = abs((float)$num);
                    $intPart = (string)(int)floor($abs);
                    if (strlen($intPart) > 3) {
                        $last3 = substr($intPart, -3);
                        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($intPart, 0, -3));
                        return $rest . ',' . $last3;
                    }
                    return $intPart;
                };
                $t55Short = function ($num, $curr, $isRent) {
                    $num = (float)$num;
                    if ($num >= 10000000) {
                        $t = rtrim(rtrim(number_format($num / 10000000, 2, '.', ''), '0'), '.') . 'Cr';
                    } elseif ($num >= 100000) {
                        $t = rtrim(rtrim(number_format($num / 100000, 2, '.', ''), '0'), '.') . 'L';
                    } elseif ($num >= 1000) {
                        $t = rtrim(rtrim(number_format($num / 1000, 1, '.', ''), '0'), '.') . 'k';
                    } else {
                        $t = number_format($num, 0, '.', '');
                    }
                    return $curr . $t . ($isRent ? '/mo' : '');
                };
                $t55CurrLocal = (defined('SITE_CURRENCY') && SITE_CURRENCY !== '') ? SITE_CURRENCY : '₹';
                $t55Base = rtrim($basePath, '/');
                $html = preg_replace_callback(
                    '/<span\b([^>]*\bgoogle-pin-location\b[^>]*)>/i',
                    function ($m) use ($t55LocalBySlug, $t55FmtInr, $t55Short, $t55CurrLocal, $t55Base) {
                        $attrs = $m[1];
                        if (strpos($attrs, 'data-t55-price=') !== false) return $m[0];
                        $slug = '';
                        if (preg_match('/\bdata-filename=["\']([^"\']*)["\']/i', $attrs, $fm)) {
                            $slug = trim($fm[1], '/');
                            if (strpos($slug, 'CloneBD-Site-58413/') === 0) {
                                $slug = substr($slug, strlen('CloneBD-Site-58413/'));
                            }
                        }
                        $info = $t55LocalBySlug[$slug] ?? null;
                        if (!$info && strpos($slug, 'properties/') === 0) {
                            $info = $t55LocalBySlug[substr($slug, 11)] ?? null;
                        }
                        if (!$info) return $m[0];
                        $isRent = (strpos($info['status'], 'rent') !== false || $info['status'] === 'for_rent' || $info['status'] === 'sold');
                        $stLbl  = $isRent ? 'For Rent' : (($info['status'] === 'sell' || $info['status'] === 'for_sale' || strpos($info['status'], 'sale') !== false) ? 'Sell' : '');
                        $raw    = $isRent
                            ? ($info['monthly_rent'] !== '' ? $info['monthly_rent'] : $info['col_price'])
                            : ($info['post_promo'] !== '' ? $info['post_promo'] : $info['col_price']);
                        $clean  = preg_replace('/[^0-9.]/', '', $raw);
                        $num    = ($clean !== '' && (float)$clean > 0) ? (float)$clean : 0.0;
                        $pFull  = ($num > 0) ? ($t55CurrLocal . $t55FmtInr($num) . ($isRent ? ' / month' : '')) : 'Price on Request';
                        $pShort = ($num > 0) ? $t55Short($num, $t55CurrLocal, $isRent) : ($stLbl !== '' ? $stLbl : 'View');
                        $url    = $t55Base . '/' . ltrim($slug, '/');
                        $extra  = ' data-t55-price="' . htmlspecialchars($pFull, ENT_QUOTES, 'UTF-8') . '"'
                            . ' data-t55-price-short="' . htmlspecialchars($pShort, ENT_QUOTES, 'UTF-8') . '"'
                            . ' data-t55-status="' . htmlspecialchars($stLbl, ENT_QUOTES, 'UTF-8') . '"'
                            . ' data-t55-photo="' . htmlspecialchars($info['photo'], ENT_QUOTES, 'UTF-8') . '"'
                            . ' data-t55-city="' . htmlspecialchars($info['city'], ENT_QUOTES, 'UTF-8') . '"'
                            . ' data-t55-url="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"';
                        return '<span' . $attrs . $extra . '>';
                    },
                    $html
                );
            }

            // Ensure Location / Map icon is present in .views
            if (strpos($html, 'mapView') === false && strpos($html, 'gridView') !== false) {
                $html = preg_replace('/(<i\b[^>]*\bgridView\b[^>]*><\/i>)/i', '$1 <i class="fa fa-map-marker bi bi-geo-alt mapView" title="Map View" data-view="map"></i>', $html);
            }
            $mapActiveCss = '<style id="google-map-active-css">
.views .mapView {
    display: inline-block !important;
    cursor: pointer !important;
    margin-left: 6px !important;
    font-size: 16px !important;
    vertical-align: middle !important;
}
.views .mapView:hover {
    color: #0275d8 !important;
}
.views .mapView.activeView {
    color: #1e395b !important;
}
</style>';
            $html = str_replace('</head>', $mapActiveCss . '</head>', $html);
        } else {
            // When Google Map Option is NO / disabled:
            // 1. Physically remove mapView icon elements from .views in HTML
            $html = preg_replace('/<i\b[^>]*\bmapView\b[^>]*><\/i>\s*/is', '', $html);
            // 2. Hide map container safely without breaking surrounding HTML/sidebar
            $html = preg_replace('/class=["\']map_container["\']/i', 'class="map_container" style="display:none !important;"', $html);
            // 3. Inject CSS to enforce hiding in case any JS tries to manipulate it
            $mapDisabledCss = '<style id="google-map-disabled-css">
.views .mapView, .views .bi-geo-alt, .views [data-view="map"], .map_container, #map-canvas {
    display: none !important;
    visibility: hidden !important;
    pointer-events: none !important;
}
</style>';
            $html = str_replace('</head>', $mapDisabledCss . '</head>', $html);
            $html = str_replace('</body>', $mapDisabledCss . PHP_EOL . '</body>', $html);
        }

        // 10. Tab 3: Start Results View In (0=Default/List, 1=List, 2=Grid, 3=Map) & View Switching
        $mapAvailable = ((($dataId === 8) ? $enableResultsMap : ($enableResultsMap && $displayMap)) || $searchResultsStartView === '3') && $totalCount > 0;

        // Server-Side Pre-Rendering to ensure initial layout is set before JS runs
        if ($searchResultsStartView === '2') {
            // Pre-swap activeView to gridView in HTML
            $html = preg_replace('/(<div[^>]*\bclass=[\'"][^\'"]*\bviews\b[^\'"]*[\'"][^>]*>[\s\S]*?)(\bactiveView\b)([\s\S]*?listView)/i', '$1$3', $html);
            $html = preg_replace('/(<div[^>]*\bclass=[\'"][^\'"]*\bviews\b[^\'"]*[\'"][^>]*>[\s\S]*?)(gridView)/i', '$1activeView $2', $html);
            // Pre-apply Grid layout classes to .grid-container and .search_result
            $html = preg_replace('/class=["\']grid-container["\']/i', 'class="grid-container visible row"', $html);
            $html = preg_replace('/class=(["\'])([^"\']*\bsearch_result\b[^"\']*)\brow-fluid\b([^"\']*)\1/i', 'class=$1$2col-xs-12 col-sm-4 col-md-4 grid$3$1', $html);
            $html = preg_replace('/class=(["\'])([^"\']*\bgrid_element\b[^"\']*)\1/i', 'class=$1$2 well xs-center-block$1', $html);
            $html = preg_replace('/class=(["\'])([^"\']*\bsearch_result_image\b[^"\']*)\1/i', 'class=$1$2 grid_image$1', $html);
            $html = preg_replace('/<body\b([^>]*)class=["\']([^"\']*)["\']/i', '<body$1class="$2 bdGridDone"', $html);
        } elseif ($searchResultsStartView === '3' && $mapAvailable) {
            // Pre-swap activeView to mapView in HTML
            $html = preg_replace('/(<div[^>]*\bclass=[\'"][^\'"]*\bviews\b[^\'"]*[\'"][^>]*>[\s\S]*?)(\bactiveView\b)([\s\S]*?listView)/i', '$1$3', $html);
            $html = preg_replace('/(<div[^>]*\bclass=[\'"][^\'"]*\bviews\b[^\'"]*[\'"][^>]*>[\s\S]*?)(mapView)/i', '$1activeView $2', $html);
            // Pre-hide grid and pre-show map
            $html = preg_replace('/class=["\']grid-container["\']/i', 'class="grid-container hidden" style="display:none;"', $html);
            $html = preg_replace('/class=["\']map_container["\']/i', 'class="map_container visible" style="display:block;"', $html);
            // Pre-hide pagination when starting in Map view
            $html = preg_replace('/class=["\']post-pagination-block["\']/i', 'class="post-pagination-block hidden" style="display:none;"', $html);
        }

        // Client-Side Activation using Brilliant Directories Native Triggers
        $startViewJs = '<script id="start-results-view-js">
(function() {
    window.renderMapEmbedFallback = function(element) {
        var $ = (typeof jQuery !== "undefined") ? jQuery : null;
        if (!$) return;
        var $target = element ? $(element) : $("#map-canvas");
        if (!$target.length) $target = $(".map_container");
        if (!$target.length) return;
        if ($target.find("iframe").length > 0) return;

        var firstPin = $(".google-pin-location").first();
        var lat = firstPin.attr("data-lat");
        var lng = firstPin.attr("data-lng");
        var loc = firstPin.attr("data-location") || firstPin.attr("data-name") || "";
        var q = "";
        if (lat && lng && !isNaN(parseFloat(lat)) && !isNaN(parseFloat(lng))) {
            q = encodeURIComponent(parseFloat(lat) + "," + parseFloat(lng));
        } else if (loc) {
            q = encodeURIComponent(loc);
        } else {
            q = encodeURIComponent("India");
        }
        $target.html(\'<iframe width="100%" height="500" frameborder="0" style="border:0; width:100%; height:500px; min-height:500px;" src="https://maps.google.com/maps?q=\' + q + \'&t=&z=12&ie=UTF8&iwloc=&output=embed" allowfullscreen></iframe>\');
    };

    window.gm_authFailure = function() {
        if (typeof window.renderMapEmbedFallback === "function") {
            window.renderMapEmbedFallback();
        }
    };

    function initPostViews() {
        if (typeof jQuery === "undefined") {
            setTimeout(initPostViews, 50);
            return;
        }
        var $ = jQuery;
        var startView = "' . addslashes($searchResultsStartView) . '";
        var mapEnabled = ' . ($mapAvailable ? 'true' : 'false') . ';

        // Provide safe fallback for Masonry so missing CDN never breaks execution
        if (typeof $.fn.masonry !== "function") {
            $.fn.masonry = function() { return this; };
        }

        if (!mapEnabled) {
            $(".views .mapView, .views .bi-geo-alt, .views [data-view=\"map\"]").remove();
            $(".map_container").hide().addClass("hidden");
        } else {
            function openMapView() {
                $(".views > i, .views > a, .views > span").removeClass("activeView");
                $(".views .mapView, .views [data-view=\"map\"], .views .bi-geo-alt").addClass("activeView");
                $(".grid-container").addClass("hidden").hide();
                $("#insta-load-wrapper, .post-pagination-block").hide();
                $(".map_container").removeClass("hidden").show().css({
                    "display": "block",
                    "visibility": "visible"
                });

                var $canvas = $("#map-canvas");
                if (!$canvas.length) {
                    $canvas = $("div[data-id=\"map-canvas\"]");
                    if ($canvas.length) {
                        $canvas.attr("id", "map-canvas");
                    }
                }
                $canvas.css({
                    "height": "500px",
                    "width": "100%",
                    "min-height": "500px",
                    "display": "block"
                });

                function doRefreshMap() {
                    if (typeof mapSR !== "undefined" && mapSR) {
                        google.maps.event.trigger(mapSR, "resize");
                        if (typeof bounds !== "undefined" && bounds && !bounds.isEmpty()) {
                            mapSR.fitBounds(bounds);
                            if (mapSR.getZoom() > 15) {
                                mapSR.setZoom(14);
                            }
                        } else if (typeof mapSRLat !== "undefined" && !isNaN(mapSRLat) && typeof mapSRLng !== "undefined" && !isNaN(mapSRLng)) {
                            mapSR.setCenter({ lat: mapSRLat, lng: mapSRLng });
                            if (typeof theZoom !== "undefined") {
                                mapSR.setZoom(theZoom);
                            }
                        }
                    }
                }

                function ensureMapInitialized(retryCount) {
                    retryCount = retryCount || 0;
                    if (typeof mapSR !== "undefined" && mapSR) {
                        doRefreshMap();
                        setTimeout(doRefreshMap, 100);
                    } else if (typeof google === "object" && google.maps && typeof google.maps.Map === "function") {
                        if (typeof setJsMapSR === "function") {
                            window["setJsMapSR_var"] = false;
                            setJsMapSR(document.getElementById("map-canvas"));
                            setTimeout(doRefreshMap, 150);
                        } else if (typeof initGMap === "function") {
                            initGMap();
                            setTimeout(doRefreshMap, 150);
                        }
                    } else if (retryCount < 30) {
                        setTimeout(function() {
                            ensureMapInitialized(retryCount + 1);
                        }, 150);
                    } else {
                        window.renderMapEmbedFallback(document.getElementById("map-canvas"));
                    }
                }

                if (typeof google === "object" && google.maps && typeof google.maps.Map === "function") {
                    ensureMapInitialized(0);
                } else if (typeof googleMapOnFormClick === "function") {
                    googleMapOnFormClick();
                    ensureMapInitialized(0);
                } else if (typeof initializeGoogleMaps === "function") {
                    initializeGoogleMaps();
                    ensureMapInitialized(0);
                } else {
                    ensureMapInitialized(0);
                }
            }

            $(document).on("click", ".views > i.mapView, .views .mapView, .views [data-view=\"map\"], .views .bi-geo-alt", function(e) {
                e.preventDefault();
                openMapView();
            });

            $(document).on("click", ".views > i.listView, .views .listView", function(e) {
                $(".views > i, .views > a, .views > span").removeClass("activeView");
                $(this).addClass("activeView");
                $(".map_container").addClass("hidden").hide();
                $(".grid-container").removeClass("hidden").show();
                $("#insta-load-wrapper, .post-pagination-block").show();
            });

            $(document).on("click", ".views > i.gridView, .views .gridView", function(e) {
                $(".views > i, .views > a, .views > span").removeClass("activeView");
                $(this).addClass("activeView");
                $(".map_container").addClass("hidden").hide();
                $(".grid-container").removeClass("hidden").show();
                $("#insta-load-wrapper, .post-pagination-block").show();
            });
        }

        // Trigger BD native view logic based on saved admin setting
        if (startView === "2") {
            var $gridBtn = $(".views > i.gridView, .views .gridView");
            if ($gridBtn.length) {
                $(".views > i, .views > a, .views > span").removeClass("activeView");
                $gridBtn.addClass("activeView");
                $gridBtn.trigger("click");
            }
        } else if (startView === "3" && mapEnabled) {
            openMapView();
        } else {
            var $listBtn = $(".views > i.listView, .views .listView");
            if ($listBtn.length) {
                $(".views > i, .views > a, .views > span").removeClass("activeView");
                $listBtn.addClass("activeView");
            }
        }
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", initPostViews);
    } else {
        initPostViews();
    }
})();
</script>';
        $html = str_replace('</body>', $startViewJs . PHP_EOL . '</body>', $html);

        // 11. Tab 1: Price Slider Filter (enable_price_slider, slider_min, slider_max)
        if (!$enablePriceSlider) {
            $hideSliderCss = '<style>.price-slider-group, .price-slider-container, .module-price-slider, .property_slider, #property_slider, #slider-range, [data-filter="price_slider"] { display: none !important; }</style>';
            $html = str_replace('</head>', $hideSliderCss . '</head>', $html);
            $html = preg_replace('/<div\b[^>]*\bclass=[\'"][^\'"]*(?:price-slider-group|property_slider)[^\'"]*[\'"][\s\S]*?<\/div>\s*<\/div>/i', '', $html);
            $html = preg_replace('/<input\b[^>]*\bname=[\'"]price[\'"][^>]*>/i', '', $html);
        } else {
            $sliderMinVal = trim((string)($settings['slider_min'] ?? ''));
            $sliderMaxVal = trim((string)($settings['slider_max'] ?? ''));
            $boundMin = is_numeric($sliderMinVal) ? (float)$sliderMinVal : 0.0;
            $boundMax = is_numeric($sliderMaxVal) ? (float)$sliderMaxVal : 1000000.0;
            if ($boundMin >= $boundMax) {
                $boundMax = $boundMin + 1000.0;
            }

            // Determine selected values from GET or default to bounds
            $hasExplicitPrice = !empty($_GET['price']);
            $selectedMin = $boundMin;
            $selectedMax = $boundMax;
            if ($hasExplicitPrice) {
                $pParts = preg_split('/[;,\-]/', (string)$_GET['price']);
                if (count($pParts) >= 2 && is_numeric(trim($pParts[0])) && is_numeric(trim($pParts[1]))) {
                    $selectedMin = max($boundMin, (float)trim($pParts[0]));
                    $selectedMax = min($boundMax, (float)trim($pParts[1]));
                }
            }
            $currentPriceVal = $hasExplicitPrice ? ((string)round($selectedMin) . ';' . (string)round($selectedMax)) : '';

            // 11a. Inject Price Slider HTML into search form if not present
            $sliderDivId = ($dataId === 8) ? 'events_slider' : 'property_slider';
            $sliderDivCls = ($dataId === 8) ? 'events_slider' : 'property_slider';
            if (!preg_match('/class=["\'][^"\']*\b(?:property_slider|events_slider)\b/i', $html)) {
                $sliderGroupExtraClass = ($dataId === 8) ? ' col-lg-12' : '';
                $sliderGroupStyle = ($dataId === 8) ? 'clear: both; width: 100%; box-sizing: border-box; margin-bottom: 20px;' : 'margin-bottom: 20px;';
                $sliderDivStyle = ($dataId === 8) ? ' style="width: 100%; display: block; box-sizing: border-box;"' : '';
                $eventsSliderCss = ($dataId === 8) ? '<style>'
                    . '.eventsForm .price-slider-group { clear: both; width: 100%; box-sizing: border-box; margin-top: 14px !important; margin-bottom: 18px !important; position: relative; z-index: 5; }'
                    . '#events_slider.ui-rangeSlider { width: 100% !important; display: block !important; box-sizing: border-box !important; padding-top: 28px !important; height: 50px !important; }'
                    . '#events_slider .ui-rangeSlider-label { bottom: 28px !important; z-index: 6 !important; }'
                    . '</style>' : '';
                $sliderMarkup = $eventsSliderCss
                                . '<div class="form-group hpad price-slider-group' . $sliderGroupExtraClass . '" title="Select Price Range" style="' . $sliderGroupStyle . '">' .
                                '<div id="' . $sliderDivId . '" class="' . $sliderDivCls . '"' . $sliderDivStyle . '></div>' .
                                '<input type="hidden" name="price" value="' . htmlspecialchars($currentPriceVal, ENT_QUOTES, 'UTF-8') . '">' .
                                '</div>';
                if (preg_match('/(<div\b[^>]*\b(?:col-md-12 nopad|form-group nobmargin)\b[^>]*>\s*<button\b[^>]*type=[\'"]submit[\'"])/i', $html)) {
                    $html = preg_replace('/(<div\b[^>]*\b(?:col-md-12 nopad|form-group nobmargin)\b[^>]*>\s*<button\b[^>]*type=[\'"]submit[\'"])/i', $sliderMarkup . PHP_EOL . '$1', $html, 1);
                } elseif (preg_match('/(<button\b[^>]*type=[\'"]submit[\'"][^>]*>[\s\S]*?Search Now\s*<\/button>)/i', $html)) {
                    $html = preg_replace('/(<button\b[^>]*type=[\'"]submit[\'"][^>]*>[\s\S]*?Search Now\s*<\/button>)/i', $sliderMarkup . PHP_EOL . '$1', $html, 1);
                }
            } else {
                // Ensure hidden price input has the current selected value
                if (preg_match('/<input\b[^>]*\bname=[\'"]price[\'"][^>]*\bvalue=/i', $html)) {
                    $html = preg_replace('/(<input\b[^>]*\bname=[\'"]price[\'"][^>]*\bvalue=)([\'"])[^\'"]*\2/i', '$1$2' . htmlspecialchars($currentPriceVal, ENT_QUOTES, 'UTF-8') . '$2', $html);
                } else {
                    $html = preg_replace('/(<input\b[^>]*\bname=[\'"]price[\'"][^>]*)>/i', '$1 value="' . htmlspecialchars($currentPriceVal, ENT_QUOTES, 'UTF-8') . '">', $html);
                }
            }

            // 11b. Inject jQRangeSlider asset scripts if not already in page
            $sliderScripts = '';
            if (strpos($html, 'jQRangeSlider') === false) {
                $sliderScripts .= '<script type="text/javascript" src="' . $basePath . '/member-posts/assets/cdn/www.optimizecdn.com/directory/cdn/assets/bootstrap/js/jquery.dependClass-0.1.min.js"></script>' . PHP_EOL;
                $sliderScripts .= '<script type="text/javascript" src="' . $basePath . '/member-posts/assets/cdn/www.optimizecdn.com/directory/cdn/assets/bootstrap/js/draggable-0.1.min.js"></script>' . PHP_EOL;
                $sliderScripts .= '<script type="text/javascript" src="' . $basePath . '/member-posts/assets/cdn/www.optimizecdn.com/directory/cdn/assets/bootstrap/js/jQRangeSlider-min.js"></script>' . PHP_EOL;
                $sliderScripts .= '<script type="text/javascript" src="' . $basePath . '/member-posts/assets/cdn/www.optimizecdn.com/directory/cdn/assets/bootstrap/js/numeral.min.js"></script>' . PHP_EOL;
            }

            // Remove any pre-existing hardcoded rangeSlider initialization from template
            $html = preg_replace('/(\$\(["\']\.property_slider["\']\)\.rangeSlider\(\{[\s\S]*?\}\);)/i', '', $html);

            // 11c. Unified dynamic initialization script for jQRangeSlider
            $sliderConfigJs = $sliderScripts . '<script>
(function() {
    var attempts = 0;
    function initDynamicPriceSlider() {
        if (typeof jQuery === "undefined" || !jQuery.fn.rangeSlider) {
            attempts++;
            if (attempts < 50) {
                setTimeout(initDynamicPriceSlider, 50);
            }
            return;
        }
        var $slider = jQuery("#events_slider, .property_slider");
        if (!$slider.length) return;

        try {
            if ($slider.data("ui-rangeSlider") || $slider.data("rangeSlider")) {
                $slider.rangeSlider("destroy");
            }
        } catch(e) {}

        $slider.rangeSlider({
            formatter: function(val) {
                var value = Math.round(val);
                var formatted = numeral(value).format("$0,0");
                var amountSplit = formatted.split(".");
                var thousandAmount = amountSplit[0].replace("$", "₹");
                return thousandAmount;
            },
            defaultValues: {
                min: ' . json_encode($selectedMin) . ',
                max: ' . json_encode($selectedMax) . '
            },
            arrows: false,
            bounds: {
                min: ' . json_encode($boundMin) . ',
                max: ' . json_encode($boundMax) . '
            }
        });

        jQuery(document).off("valuesChanging.bd valuesChanged.bd").on("valuesChanging.bd valuesChanged.bd", "#events_slider, .property_slider", function(e, data) {
            if (data && data.values) {
                var minVal = Math.round(data.values.min);
                var maxVal = Math.round(data.values.max);
                jQuery(\'input[name="price"]\').val(minVal + ";" + maxVal);
            }
        });

        try {
            setTimeout(function() {
                if ($slider.data("ui-rangeSlider") || $slider.data("rangeSlider")) {
                    $slider.rangeSlider("resize");
                }
            }, 60);
        } catch(e) {}
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", initDynamicPriceSlider);
    } else {
        initDynamicPriceSlider();
    }
    window.addEventListener("load", function() {
        if (typeof jQuery !== "undefined" && jQuery.fn.rangeSlider) {
            var $s = jQuery("#events_slider, .property_slider");
            if ($s.length && ($s.data("ui-rangeSlider") || $s.data("rangeSlider"))) {
                try { $s.rangeSlider("resize"); } catch(e) {}
            }
        }
    });
})();
</script>';
            $html = str_replace('</body>', $sliderConfigJs . PHP_EOL . '</body>', $html);
        }

        // 12. Tab 1: Enable Photo Gallery Videos (photo_gallery_videos)
        if (!$photoGalleryVideos) {
            $hideGalleryVideoCss = '<style>.rsVideoBtn, .rsVideoFrameHolder, [data-rsVideo-btn] { display: none !important; }</style>';
            $html = str_replace('</head>', $hideGalleryVideoCss . '</head>', $html);
        }
    }
} else {
    // 1. Tab 1: Protect Detail Pages (always_on = 0 / 11 / 21 / 2)
    if ($protectDetailPages && !$member) {
        $barrierDetail = bd_render_members_only_screen($basePath, true);
        if (preg_match('/<main\b[^>]*>.*?<\/main>/is', $html)) {
            $html = preg_replace('/<main\b[^>]*>.*?<\/main>/is', '<main role="main" id="main-content">' . $barrierDetail . '</main>', $html);
        } else {
            $html = preg_replace('/<div class="col-sm-8.*?>.*?<\/div>\s*<\/div>\s*<\/div>/is', $barrierDetail, $html);
        }
    } else {
        // 2. Tab 4: Insert Additional Code for Embeds, Schema Markup etc. (comments_code)
        // Display immediately after Single Page Template Code, before common website footer
        if ($commentsCode !== '') {
            if (strpos($html, '</main>') !== false) {
                $html = preg_replace('/(<\/main>)/i', PHP_EOL . $commentsCode . PHP_EOL . '$1', $html, 1);
            } elseif (preg_match('/(<div class=["\']footer["\'])/i', $html)) {
                $html = preg_replace('/(<div class=["\']footer["\'])/i', PHP_EOL . $commentsCode . PHP_EOL . '$1', $html, 1);
            } else {
                $html .= PHP_EOL . $commentsCode;
            }
        }

        // 3. Tab 4: Sidebar To Use on Detail Page (profile_sidebar)
        if ($detailSidebar === '' || strtolower($detailSidebar) === 'none' || strtolower($detailSidebar) === 'no sidebar') {
            $detailSbCss = '<style>.col-sm-4.sidebar, .detail-sidebar, .post-detail-sidebar, .col-sm-12.col-md-4 { display: none !important; } .col-sm-8.content, .detail-content, .post-detail-body, .col-md-8 { width: 100% !important; float: none !important; }</style>';
            $html = str_replace('</head>', $detailSbCss . '</head>', $html);
        }

        // Scoped layout & alignment enforcement for Videos, Audio, Blog, Classifieds, Jobs, Coupons
        if (in_array($dataId, [5, 6, 7, 9, 13, 14, 15], true)) {
            $scopedDetailCss = '<style id="bd-detail-alignment-fix">
.feature-jobs.content_w_sidebar,
.feature-coupons.content_w_sidebar,
.feature-classifieds.content_w_sidebar,
.feature-videos.content_w_sidebar,
.feature-audio.content_w_sidebar,
.feature-blog.content_w_sidebar,
.feature-articles.content_w_sidebar,
.feature-jobs .content_w_sidebar,
.feature-coupons .content_w_sidebar,
.feature-classifieds .content_w_sidebar,
.feature-videos .content_w_sidebar,
.feature-audio .content_w_sidebar,
.feature-blog .content_w_sidebar,
.feature-articles .content_w_sidebar {
    display: block !important;
    width: 100% !important;
    box-sizing: border-box !important;
}
.feature-jobs .post-detail-body,
.feature-coupons .post-detail-body,
.feature-classifieds .post-detail-body,
.feature-videos .post-detail-body,
.feature-audio .post-detail-body,
.feature-blog .post-detail-body,
.feature-articles .post-detail-body {
    float: left !important;
    width: 66.66666667% !important;
    box-sizing: border-box !important;
    padding-left: 15px !important;
    padding-right: 15px !important;
}
.feature-jobs .post-detail-sidebar,
.feature-coupons .post-detail-sidebar,
.feature-classifieds .post-detail-sidebar,
.feature-videos .post-detail-sidebar,
.feature-audio .post-detail-sidebar,
.feature-blog .post-detail-sidebar,
.feature-articles .post-detail-sidebar {
    float: left !important;
    width: 33.33333333% !important;
    box-sizing: border-box !important;
    padding-left: 15px !important;
    padding-right: 15px !important;
}
.feature-jobs #post-content,
.feature-coupons #post-content,
.feature-classifieds #post-content,
.feature-videos #post-content,
.feature-audio #post-content,
.feature-blog #post-content,
.feature-articles #post-content {
    width: 100% !important;
    clear: both !important;
    box-sizing: border-box !important;
}
.feature-videos .embed-responsive-16by9 {
    position: relative !important;
    padding-bottom: 56.25% !important;
    height: 0 !important;
    overflow: hidden !important;
    max-width: 100% !important;
    border-radius: 8px !important;
    margin-bottom: 20px !important;
}
.feature-videos .embed-responsive-16by9 iframe {
    position: absolute !important;
    top: 0 !important;
    left: 0 !important;
    width: 100% !important;
    height: 100% !important;
    border: 0 !important;
    border-radius: 8px !important;
}
.feature-audio .soundcloud_frame {
    width: 100% !important;
    max-width: 100% !important;
    margin-bottom: 20px !important;
}
.feature-audio .soundcloud_frame iframe {
    width: 100% !important;
    border: 0 !important;
    border-radius: 8px !important;
}
.feature-blog .post-image-container {
    text-align: center !important;
    margin-bottom: 20px !important;
    overflow: hidden !important;
    border-radius: 8px !important;
}
.feature-blog .post-image-container img.post-image {
    max-width: 100% !important;
    height: auto !important;
    margin: 0 auto !important;
    display: block !important;
    border-radius: 8px !important;
}
.feature-classifieds #gallery-1 {
    width: 100% !important;
    max-width: 100% !important;
    margin-bottom: 20px !important;
}
.feature-classifieds .royalSlider img {
    max-width: 100% !important;
    height: auto !important;
}
@media (max-width: 991px) {
    .feature-jobs .post-detail-body,
    .feature-coupons .post-detail-body,
    .feature-classifieds .post-detail-body,
    .feature-videos .post-detail-body,
    .feature-audio .post-detail-body,
    .feature-blog .post-detail-body,
    .feature-articles .post-detail-body,
    .feature-jobs .post-detail-sidebar,
    .feature-coupons .post-detail-sidebar,
    .feature-classifieds .post-detail-sidebar,
    .feature-videos .post-detail-sidebar,
    .feature-audio .post-detail-sidebar,
    .feature-blog .post-detail-sidebar,
    .feature-articles .post-detail-sidebar {
        float: none !important;
        width: 100% !important;
        display: block !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }
}
</style>';
            $html = str_replace('</head>', $scopedDetailCss . PHP_EOL . '</head>', $html);
        }
    }
}

// Tab 3: Cache Control
if ($cacheControlSystem) {
    header('Cache-Control: private, max-age=300');
} else {
    header('Cache-Control: no-cache, no-store, must-revalidate');
}

// Neutralise form actions targeting external widgets, but preserve/set search form action to local post type route
$html = preg_replace('#(<form\b[^>]*?\baction=)(["\'])[^"\']*\2#i', '$1$2javascript:void(0)$2', $html);
$html = preg_replace_callback('/<form\b([^>]*(?:\bclass=[\'"][^\'"]*(?:website-search|event-stepwise-form)[^\'"]*[\'"]|\bid=[\'"]eventStepwiseForm[\'"])[^>]*)>/i', function($m) use ($basePath, $postTypeSlug) {
    $tag = $m[1];
    $targetAction = $basePath . '/' . $postTypeSlug;
    if (preg_match('/\baction=([\'"])[^\'"]*\1/i', $tag)) {
        $tag = preg_replace('/\baction=([\'"])[^\'"]*\1/i', 'action="' . $targetAction . '"', $tag);
    } else {
        $tag .= ' action="' . $targetAction . '"';
    }
    return '<form' . $tag . '>';
}, $html);
// Restore Task 58 Property Visit Enquiry form action targeting Localhost api-contact-form.php
$html = preg_replace_callback('/<form\b([^>]*\bid=[\'"]contactForm[\'"][^>]*)>/i', function($m) use ($basePath) {
    $tag = $m[1];
    $targetAction = rtrim($basePath, '/') . '/api-contact-form.php';
    if (preg_match('/\baction=([\'"])[^\'"]*\1/i', $tag)) {
        $tag = preg_replace('/\baction=([\'"])[^\'"]*\1/i', 'action="' . $targetAction . '"', $tag);
    } else {
        $tag .= ' action="' . $targetAction . '"';
    }
    return '<form' . $tag . '>';
}, $html);

// Re-point root-relative URLs: site pages -> local base path, uploaded/CDN assets -> live origin
$html = preg_replace_callback('#(\b(?:href|src|action|data-photo|poster)=)(["\'])/(?!/)([^"\']*)\2#i',
    function ($m) use ($basePath, $liveOrigin) {
        $path = $m[3];
        $basePrefix = trim($basePath, '/');
        if ($basePrefix !== '' && ($path === $basePrefix || str_starts_with($path, $basePrefix . '/'))) {
            return $m[1] . $m[2] . '/' . $path . $m[2];
        }
        $isAsset = (bool)preg_match('#^(uploads|images|photos|directory|logos|pictures|covers|css|js|api)/#', $path)
                   || preg_match('#\.(png|jpe?g|gif|svg|webp|ico|css|js)(\?|$)#i', $path);
        $clean = strtok($path, '?');
        if ($isAsset && !is_file(__DIR__ . '/' . $clean) && str_starts_with($clean, 'uploads/news-pictures-thumbnails/')) {
            $mainImg = str_replace('uploads/news-pictures-thumbnails/', 'uploads/news-pictures/', $clean);
            if (is_file(__DIR__ . '/' . $mainImg)) {
                @copy(__DIR__ . '/' . $mainImg, __DIR__ . '/' . $clean);
                return $m[1] . $m[2] . $basePath . '/' . $path . $m[2];
            }
        }
        if ($isAsset && is_file(__DIR__ . '/' . $clean)) {
            return $m[1] . $m[2] . $basePath . '/' . $path . $m[2];
        }
        if ($isAsset && is_file(__DIR__ . '/member-posts/assets/site/' . $clean)) {
            return $m[1] . $m[2] . $basePath . '/member-posts/assets/site/' . $path . $m[2];
        }
        if ($isAsset && str_starts_with($path, 'api/')) { return $m[1] . $m[2] . '#' . $m[2]; }
        return $m[1] . $m[2] . ($isAsset ? $liveOrigin : $basePath) . '/' . $path . $m[2];
    }, $html);

$html = str_replace('{{ASSETS}}', $basePath . '/member-posts/assets', $html);

// Ensure map pin icon resolves correctly to localhost without duplicating basePath
$html = preg_replace(
    '#(?:' . preg_quote($basePath, '#') . ')?(?:/' . preg_quote($basePath, '#') . ')?/?images/noun-e62b2b-photo-64503-small\.webp#',
    $basePath . '/images/noun-e62b2b-photo-64503-small.webp',
    $html
);
if ($basePath !== '') {
    $cleanBase = trim($basePath, '/');
    $html = str_replace([
        '/' . $cleanBase . '//' . $cleanBase . '/',
        '/' . $cleanBase . '/' . $cleanBase . '/',
        $basePath . $basePath . '/'
    ], $basePath . '/', $html);

    // Ensure current_location, url_origin_pars, and redirect origins have basePath prefix
    $html = preg_replace(
        '#(current_location\s*=\s*["\'])/(?!' . preg_quote($cleanBase, '#') . '/)#i',
        '$1' . $basePath . '/',
        $html
    );
    $html = preg_replace(
        '#(name=["\'](?:url_origin_pars|origin|redirect_url|url_from)["\'][^>]*value=["\'])/(?!' . preg_quote($cleanBase, '#') . '/)#i',
        '$1' . $basePath . '/',
        $html
    );
}

// Ensure map-canvas has explicit id and 500px dimensions in template output
$html = str_replace(
    '<div data-id="map-canvas"></div>',
    '<div id="map-canvas" data-id="map-canvas" style="height: 500px; width: 100%; min-height: 500px; display: block;"></div>',
    $html
);

// Normalize all live stitchshe links strictly to localhost base path
$html = str_replace('https://stitchshe.directoryup.com/', $basePath . '/', $html);
$html = str_replace('https://stitchshe.directoryup.com', $basePath, $html);

// Dynamically resolve View Listing URL for the logged-in member dropdown in header
$dropdownUserId = (int)($_SESSION['user_id'] ?? ($_SESSION['userid'] ?? ($_SESSION['user']['user_id'] ?? 0)));
if ($dropdownUserId <= 0 && !empty($member)) {
    $dropdownUserId = 445;
}
if ($dropdownUserId > 0) {
    $loggedMemberUrl = '';
    if (!empty($pdo)) {
        try {
            $stDm = $pdo->prepare("SELECT filename FROM users_data WHERE user_id = ? LIMIT 1");
            $stDm->execute([$dropdownUserId]);
            $dmFn = trim((string)$stDm->fetchColumn(), '/');
            if ($dmFn !== '') {
                $loggedMemberUrl = rtrim($basePath, '/') . '/' . $dmFn;
            } else {
                $loggedMemberUrl = rtrim($basePath, '/') . '/profile_view.php?user_id=' . $dropdownUserId;
            }
        } catch (\Throwable $e) {}
    }
    if ($loggedMemberUrl !== '') {
        $html = str_replace('{{MEMBER_PROFILE_URL}}', htmlspecialchars($loggedMemberUrl, ENT_QUOTES), $html);
        $html = preg_replace_callback(
            '#<a\b([^>]*\bclass=["\'][^"\']*\bheader-view-listing-link\b[^"\']*["\'][^>]*)>#i',
            static function ($matches) use ($loggedMemberUrl) {
                $tag = $matches[0];
                if (preg_match('#\bhref=(["\'])[^"\']*\1#i', $tag)) {
                    return preg_replace('#\bhref=(["\'])[^"\']*\1#i', 'href="' . htmlspecialchars($loggedMemberUrl, ENT_QUOTES) . '"', $tag);
                }
                return preg_replace('#^<a\b#i', '<a href="' . htmlspecialchars($loggedMemberUrl, ENT_QUOTES) . '"', $tag);
            },
            $html
        );
    }
}

// Ensure view-listing-button href uses the actual public profile URL of the member currently being viewed
$authorUserId = (int)($found['user_id'] ?? ($tok['{{USER_ID}}'] ?? 0));
if ($authorUserId > 0) {
    $authorListingUrl = '';
    if (!empty($pdo)) {
        try {
            $stAu = $pdo->prepare("SELECT filename FROM users_data WHERE user_id = ? LIMIT 1");
            $stAu->execute([$authorUserId]);
            $auFn = trim((string)$stAu->fetchColumn(), '/');
            if ($auFn !== '') {
                $authorListingUrl = rtrim($basePath, '/') . '/' . $auFn;
            } else {
                $authorListingUrl = rtrim($basePath, '/') . '/profile_view.php?user_id=' . $authorUserId;
            }
        } catch (\Throwable $e) {}
    }
    if ($authorListingUrl !== '') {
        $html = preg_replace_callback(
            '#<a\b([^>]*\bclass=["\'][^"\']*\bview-listing-button\b[^"\']*["\'][^>]*)>#i',
            static function ($matches) use ($authorListingUrl) {
                $tag = $matches[0];
                if (preg_match('#\bhref=(["\'])[^"\']*\1#i', $tag)) {
                    return preg_replace('#\bhref=(["\'])[^"\']*\1#i', 'href="' . htmlspecialchars($authorListingUrl, ENT_QUOTES) . '"', $tag);
                }
                return preg_replace('#^<a\b#i', '<a href="' . htmlspecialchars($authorListingUrl, ENT_QUOTES) . '"', $tag);
            },
            $html
        );
    }
}

// Task 40: Event Detail Page - Task 33 fields (Organizer Name, Max Tickets, Age Limit) & Online event link/map hiding
if ($dataId === 8 && $slug !== '' && !empty($found) && is_array($found)) {
    $evExtra = !empty($found['additional_fields']) ? (is_array($found['additional_fields']) ? $found['additional_fields'] : json_decode((string)$found['additional_fields'], true)) : [];
    if (!is_array($evExtra)) { $evExtra = []; }
    $evOrganizerName = trim((string)($evExtra['organizer_name'] ?? ($found['organizer_name'] ?? '')));
    $evMaxTickets    = trim((string)($evExtra['max_tickets'] ?? ($found['max_tickets'] ?? '')));
    $evAgeLimit      = trim((string)($evExtra['age_limit'] ?? ($found['age_limit'] ?? '')));
    $evVenueType     = strtolower(trim((string)($evExtra['event_venue_type'] ?? ($found['event_venue_type'] ?? ''))));
    $evOnlineUrl     = trim((string)($evExtra['post_url'] ?? ($found['post_url'] ?? '')));

    $evPid = (int)($found['post_id'] ?? 0);
    if ($evPid > 0 && !empty($pdo)) {
        try {
            $stEvMeta = $pdo->prepare("SELECT `key`, `value` FROM users_meta WHERE `database`='data_posts' AND database_id=? AND `key` IN ('organizer_name','max_tickets','age_limit','event_venue_type','post_url')");
            $stEvMeta->execute([$evPid]);
            foreach ($stEvMeta->fetchAll(PDO::FETCH_ASSOC) as $emRow) {
                $mk = (string)($emRow['key'] ?? '');
                $mv = trim((string)($emRow['value'] ?? ''));
                if ($mv === '') { continue; }
                if ($mk === 'organizer_name' && $evOrganizerName === '') { $evOrganizerName = $mv; }
                elseif ($mk === 'max_tickets' && $evMaxTickets === '') { $evMaxTickets = $mv; }
                elseif ($mk === 'age_limit' && $evAgeLimit === '') { $evAgeLimit = $mv; }
                elseif ($mk === 'event_venue_type' && $evVenueType === '') { $evVenueType = strtolower($mv); }
                elseif ($mk === 'post_url' && $evOnlineUrl === '') { $evOnlineUrl = $mv; }
            }
        } catch (\Throwable $e) {}
    }

    $hasTask33Fields = ($evOrganizerName !== '' || $evMaxTickets !== '' || $evAgeLimit !== '');
    $isOnlineEvent   = ($evVenueType === 'online');
    if ($evOnlineUrl !== '' && strpos($evOnlineUrl, 'http') !== 0) {
        $evOnlineUrl = 'https://' . $evOnlineUrl;
    }

    $evDetailInject = '';
    if ($isOnlineEvent) {
        $evDetailInject .= '<style>#map-canvas, a[data-target="#sidebarlocationModal"] { display: none !important; }</style>'
            . '<script>(function(){function h(){var m=document.getElementById("map-canvas");if(m){var mod=m.closest(".module");if(mod){mod.style.display="none";}else{m.style.display="none";}}}if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",h);}else{h();}})();</script>';
    }
    if ($hasTask33Fields || ($isOnlineEvent && $evOnlineUrl !== '')) {
        $evDetailInject .= '<div class="module"><h3><i class="fa fa-pencil-square-o fa-fw"></i> Post Details</h3>'
            . '<div class="table-view list-inline xs-center-block bmargin task33-event-details">';
        if ($evOrganizerName !== '') {
            $evDetailInject .= '<div class="table-view-group clearfix table-display-organizer_name"><div class="col-sm-4 bold">Organizer Name</div><div class="col-sm-8">' . htmlspecialchars($evOrganizerName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</div></div>';
        }
        if ($evMaxTickets !== '') {
            $evDetailInject .= '<div class="table-view-group clearfix table-display-max_tickets"><div class="col-sm-4 bold">Max Tickets</div><div class="col-sm-8">' . htmlspecialchars($evMaxTickets, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</div></div>';
        }
        if ($evAgeLimit !== '') {
            $evDetailInject .= '<div class="table-view-group clearfix table-display-age_limit"><div class="col-sm-4 bold">Age Limit</div><div class="col-sm-8">' . htmlspecialchars($evAgeLimit, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</div></div>';
        }
        if ($isOnlineEvent && $evOnlineUrl !== '') {
            $evDetailInject .= '<div class="table-view-group clearfix table-display-online_event_link"><div class="col-sm-4 bold">Online Link</div><div class="col-sm-8"><a href="' . htmlspecialchars($evOnlineUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" target="_blank" rel="noopener nofollow">Join Online Event <i class="fa fa-external-link"></i></a></div></div>';
        }
        $evDetailInject .= '</div><div class="clearfix"></div></div>';
    }

    if ($evDetailInject !== '') {
        if (preg_match('/(#sidebar-map-canvas\s*\{[\s\S]*?<\/style>)/i', $html)) {
            $html = preg_replace('/(#sidebar-map-canvas\s*\{[\s\S]*?<\/style>)/i', '$1' . $evDetailInject, $html, 1);
        } elseif (preg_match('/(<div\b[^>]*class=["\'][^"\']*sidebar-container[^"\']*["\'][^>]*>)/i', $html)) {
            $html = preg_replace('/(<div\b[^>]*class=["\'][^"\']*sidebar-container[^"\']*["\'][^>]*>)/i', '$1' . $evDetailInject, $html, 1);
        }
    }
}

$html = str_replace('http://stitchshe.directoryup.com/', $basePath . '/', $html);
$html = str_replace('http://stitchshe.directoryup.com', $basePath, $html);

// Point header logo link to home.php instead of dashboard root
$html = preg_replace(
    '#(<a\b[^>]*\bclass=["\']logo logo-image inline-block vpad sm-nopad sm-tmargin["\'][^>]*\bhref=["\'])' . preg_quote($basePath, '#') . '/?(["\'])#i',
    '$1' . $basePath . '/home.php$2',
    $html
);

// Normalize frontend widget API endpoints to localhost base path
$html = str_replace(
    ['/api/data/html/get/data_widgets/widget_name', '/api/widget/json/get/'],
    [$basePath . '/api/data/html/get/data_widgets/widget_name', $basePath . '/api/widget/json/get/'],
    $html
);

// Failsafe for Google Maps MapTypeId.ROADMAP
$html = preg_replace('/(?:window\.)?google\.maps\.MapTypeId\.ROADMAP/i', "'roadmap'", $html);

// Failsafe for Google Places AutocompleteSessionToken
if (strpos($html, 'typeof window.google.maps.places.AutocompleteSessionToken') === false) {
    $html = str_replace(
        'request.sessionToken = new google.maps.places.AutocompleteSessionToken();',
        'if (window.google && window.google.maps && window.google.maps.places && typeof window.google.maps.places.AutocompleteSessionToken === "function") { request.sessionToken = new google.maps.places.AutocompleteSessionToken(); }',
        $html
    );
}

// Process any remaining [widget=...] shortcodes safely
if (function_exists('bd_process_widgets')) {
    $html = bd_process_widgets($html);
}
$html = preg_replace('/\[widget=[^\]]+\]/i', '', $html);

// Performance Optimizations: Instant page rendering without blocking network/GPS delays
$html = str_replace("var geocodeVisitorsSetting = '1';", "var geocodeVisitorsSetting = '0';", $html);
$html = str_replace('var shouldWaitForPreloader = isMobile && hasPreloader;', 'var shouldWaitForPreloader = false;', $html);
$html = preg_replace('/setTimeout\(\s*(initYouTubeLazyLoad|initVideoIframeLazyLoad)\s*,\s*8000\s*\);/i', '$1();', $html);
$html = preg_replace('/<img\b(?![^>]*\bloading=)([^>]*?)>/i', '<img loading="lazy"$1>', $html);

// Strip any remaining mobile-loading-message preloader from all pages
$html = preg_replace('/<script>\s*if\s*\(\s*window\.innerWidth\s*<=[\s\S]*?mobile-loading-message[\s\S]*?<\/script>/is', '', $html);
$html = preg_replace('/<div\s+id=["\']mobile-loading-message["\'][\s\S]*?<\/div>/is', '', $html);

header('Content-Type: text/html; charset=UTF-8');
echo $html;
