<?php
/**
 * api-membership-plans.php
 * Complete Two-Way Brilliant Directories API <-> Local MySQL Engine for Membership Plans
 * Supports:
 *   - Dynamic reads from Local DB (list_plans, get_plan, get_options)
 *   - Explicit Manual BD -> Localhost Sync (sync_from_bd)
 *   - Automatic Localhost -> BD Create / Update / Delete (create_plan, save_plan, delete_plan)
 *   - Badge Image Upload (upload_badge)
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

if (!function_exists('logBdApiAction')) {
    function logBdApiAction(
        string $url,
        $postPayload,
        $response,
        int $httpStatus = 200,
        ?PDO $pdo = null
    ): void {
        if (!$pdo) {
            $pdo = getDbConnection();
        }
        if (!$pdo) {
            return;
        }
        try {
            $clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $reqPost = is_string($postPayload) ? $postPayload : json_encode($postPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $resBody = is_string($response) ? $response : json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $apiKey = defined('BD_API_KEY') ? BD_API_KEY : '';
            $host = defined('BD_BASE_URL') ? BD_BASE_URL : '';

            $stmt = $pdo->prepare("INSERT INTO bd_api_logs (
                api_token, api_url, api_request_post, api_request_headers,
                api_response, api_response_headers, api_response_status,
                api_request_ip, api_host, created
            ) VALUES (?, ?, ?, '', ?, '', ?, ?, ?, NOW())");
            $stmt->execute([
                $apiKey,
                $url,
                substr((string)$reqPost, 0, 65000),
                substr((string)$resBody, 0, 65000),
                $httpStatus,
                substr((string)$clientIp, 0, 16),
                $host,
            ]);
        } catch (\Throwable $e) {
            error_log('logBdApiAction error: ' . $e->getMessage());
        }
    }
}

/**
 * Core subscription_types table columns in launc58413_directory
 */
function mp_subscription_types_columns(): array
{
    return [
        'subscription_id', 'subscription_name', 'subscription_type', 'monthly_amount',
        'yearly_amount', 'profile_type', 'profile_photo', 'photo_limit', 'style_limit',
        'service_limit', 'website_link', 'social_link', 'seal_link', 'show_about',
        'show_experience', 'show_education', 'show_background', 'show_affiliations',
        'show_publications', 'show_awards', 'show_slogan', 'show_sofware', 'sub_active',
        'lead_price', 'location_limit', 'show_phone', 'index_rule', 'nofollow_links',
        'payment_default', 'menu_name', 'profile_layout', 'searchable', 'search_priority',
        'about_form', 'listing_details_form', 'contact_details_form', 'receive_messages',
        'location_settings', 'data_settings', 'data_settings_read', 'login_redirect',
        'initial_amount', 'page_header', 'page_footer', 'display_ads', 'category_badge',
        'profile_badge', 'dashboard_badge', 'dashboard_member_badge', 'subscription_filename', 'signup_sidebar', 'profile_sidebar',
        'signup_email_template', 'upgrade_email_template', 'email_member',
        'signup_promotion_widget', 'revision_timestamp', 'search_membership_permissions',
        'upgradable_membership', 'hide_specialties', 'hide_reviews_rating_options',
        'admin_accept_delete_reviews', 'hide_notifications', 'enable_free_trial_options',
        'show_promo_code_signup', 'show_promo_code_upgrade',
    ];
}

/**
 * Keys returned in BD /subscription_types/get that are form artifacts rather than plan settings
 */
function mp_ignored_meta_keys(): array
{
    return [
        'tablesExists', 'form_security_token', 'form_name', 'myid', 'method',
        'noheader', 'id', 'save', 'save_', 'result', 'website_id', 'mailchimp_list_id',
    ];
}

/**
 * Normalize WYSIWYG/contenteditable empty artifacts (e.g. "<p><br></p>", "<br>", "&nbsp;") to ""
 */
function mp_normalize_empty_rte_html(?string $html): string
{
    $raw = (string)($html ?? '');
    if (trim($raw) === '') {
        return '';
    }
    $plain = html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $plain = preg_replace('/[\s\x{00A0}\x{200B}]+/u', '', (string)$plain);
    if ($plain === '' && !preg_match('/<(img|video|audio|iframe|embed|object|hr|svg|table)\b/i', $raw)) {
        return '';
    }
    return $raw;
}

/**
 * Normalize CSS color (supports hex 3/6 digit & rgb()) to 7-char #rrggbb for <input type="color">
 */
function mp_normalize_hex_color(?string $val, string $fallback = '#7bc5a2'): string
{
    $v = trim((string)$val);
    if ($v === '') {
        return $fallback;
    }
    if (preg_match('/^#([0-9a-fA-F]{6})$/', $v, $m)) {
        return '#' . strtolower($m[1]);
    }
    if (preg_match('/^#([0-9a-fA-F]{3})$/', $v, $m)) {
        $h = strtolower($m[1]);
        return '#' . $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
    }
    if (preg_match('/rgb\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*\)/i', $v, $m)) {
        $r = max(0, min(255, (int)$m[1]));
        $g = max(0, min(255, (int)$m[2]));
        $b = max(0, min(255, (int)$m[3]));
        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }
    return $fallback;
}

/**
 * Normalize badge src URL to local-friendly path while preserving valid remote URLs
 */
function mp_normalize_badge_url(?string $val): string
{
    $v = trim((string)$val);
    if ($v === '' || $v === '0' || strcasecmp($v, 'none') === 0) {
        return '';
    }
    if (str_starts_with($v, 'data:image/')) {
        return $v;
    }
    if (preg_match('#^https?://#i', $v)) {
        return $v;
    }
    if (str_starts_with($v, '/CloneBD-Site-58413/')) {
        $rel = substr($v, strlen('/CloneBD-Site-58413'));
        return $rel;
    }
    return $v[0] === '/' ? $v : '/' . $v;
}

function mp_download_badge_from_bd_if_missing(string $badgeUrl): void
{
    $clean = trim($badgeUrl);
    if ($clean === '' || str_starts_with($clean, 'data:') || $clean === '0' || strcasecmp($clean, 'none') === 0) {
        return;
    }
    if (preg_match('#^https?://#i', $clean)) {
        return;
    }
    $localPath = __DIR__ . '/' . ltrim($clean, '/');
    if (file_exists($localPath)) {
        return;
    }
    $dir = dirname($localPath);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $bdBase = rtrim(defined('BD_PUBLIC_URL') ? BD_PUBLIC_URL : 'https://stitchshe.directoryup.com', '/');
    $remoteUrl = $bdBase . '/' . ltrim($clean, '/');
    try {
        $ch = curl_init($remoteUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) CloneBD'
        ]);
        $data = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code === 200 && $data !== false && strlen($data) > 0) {
            @file_put_contents($localPath, $data);
        }
    } catch (\Throwable $e) {}
}

/**
 * Save uploaded base64 data URI badge image into /images/badges/ so DB/BD receive a clean file path
 */
function mp_persist_base64_badge_if_needed(string $val, string $prefix = 'badge'): string
{
    $v = trim($val);
    if (!preg_match('#^data:image/(png|jpe?g|gif|webp);base64,(.+)$#is', $v, $m)) {
        return mp_normalize_badge_url($v);
    }
    $ext = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
    $bin = base64_decode($m[2], true);
    if ($bin === false || strlen($bin) === 0 || strlen($bin) > 5 * 1024 * 1024) {
        return '';
    }
    $dir = __DIR__ . '/images/badges';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $filename = preg_replace('/[^a-zA-Z0-9_-]/', '', $prefix) . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (@file_put_contents($dir . '/' . $filename, $bin) === false) {
        return '';
    }

    // Forward badge image to live Brilliant Directories site via BDGS-CAU-ImageUpload bridge so file exists on BD host too
    if (defined('BD_PUBLIC_URL') && defined('BD_UPLOAD_SECRET') && defined('BD_UPLOAD_WIDGET_NAME')) {
        try {
            $endpoint = rtrim(BD_PUBLIC_URL, '/') . '/api/widget/json/post/' . rawurlencode(BD_UPLOAD_WIDGET_NAME);
            $uploadPayload = [
                'action'          => 'upload',
                'secret'          => BD_UPLOAD_SECRET,
                'type'            => 'generic_file',
                'folder'          => '/images/badges/',
                'filename'        => $filename,
                'image_extension' => $ext,
                'image_info'      => 'data:image/' . ($ext === 'jpg' ? 'jpeg' : $ext) . ';base64,' . base64_encode($bin)
            ];
            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($uploadPayload),
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'X-Bdgs-Upload-Secret: ' . BD_UPLOAD_SECRET,
                    'Accept: application/json'
                ],
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_SSL_VERIFYPEER => false
            ]);
            curl_exec($ch);
            curl_close($ch);
        } catch (\Throwable $e) {}
    }

    return '/images/badges/' . $filename;
}

function mp_get_currency_symbol(PDO $pdo): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    try {
        $stmt = $pdo->prepare("SELECT `result` FROM `website_settings` WHERE `field` = 'member_feature_currency' LIMIT 1");
        $stmt->execute();
        $res = trim((string)$stmt->fetchColumn());
        if ($res !== '') {
            $cached = html_entity_decode($res, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return $cached;
        }
    } catch (\Throwable $e) {
        error_log('mp_get_currency_symbol error: ' . $e->getMessage());
    }
    $cached = '$';
    return $cached;
}

/**
 * Standard icon map for BD data_id post types (UI icon presentation only)
 */
function mp_post_type_icon_map(): array
{
    return [
        6  => 'fa-tags',
        15 => 'fa-pen',
        7  => 'fa-ticket-alt',
        71 => 'fa-comments',
        8  => 'fa-calendar-alt',
        9  => 'fa-briefcase',
        10 => 'fa-camera',
        11 => 'fa-shopping-bag',
        12 => 'fa-home',
        5  => 'fa-music',
        13 => 'fa-video',
        73 => 'fa-cloud-download-alt',
        14 => 'fa-newspaper',
    ];
}

/**
 * Fetch all dynamic dropdown/metadata options from Local MySQL (+ cached BD sidebars)
 */
function mp_get_options(PDO $pdo, array $existingPlansRaw = []): array
{
    $currency = mp_get_currency_symbol($pdo);

    // 1. Forms
    $signupForms = [];
    $contactForms = [];
    $listingForms = [];
    $aboutForms = [];
    try {
        $rows = $pdo->query("SELECT form_id, form_name, form_title, form_table FROM `forms` ORDER BY form_id ASC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $fName = trim((string)$r['form_name']);
            $fTitle = trim((string)$r['form_title']);
            if ($fName === '') {
                continue;
            }
            $entry = [
                'form_id'    => (int)$r['form_id'],
                'form_name'  => $fName,
                'form_title' => $fTitle !== '' ? $fTitle : $fName,
                'label'      => ($fTitle !== '' ? $fTitle : $fName) . ' (' . $fName . ')',
            ];
            if (stripos($fTitle, 'Sign Up') !== false || str_contains($fName, 'signup')) {
                $signupForms[$fName] = $entry;
            }
            if (stripos($fTitle, 'Contact Details') !== false || str_contains($fName, 'contact_details')) {
                $contactForms[$fName] = $entry;
            }
            if (stripos($fTitle, 'Additional Details') !== false || str_contains($fName, 'listing_details')) {
                $listingForms[$fName] = $entry;
            }
            if (stripos($fTitle, 'About') !== false || $fName === 'about') {
                $aboutForms[$fName] = $entry;
            }
        }
    } catch (\Throwable $e) {
        error_log('mp_get_options forms error: ' . $e->getMessage());
    }

    // 2. Email Templates
    $emailTemplates = [];
    try {
        $rows = $pdo->query("SELECT email_id, email_name, email_subject FROM `email_templates` ORDER BY email_name ASC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $eName = trim((string)$r['email_name']);
            if ($eName === '') {
                continue;
            }
            $eSubj = trim((string)($r['email_subject'] ?? ''));
            $emailTemplates[$eName] = [
                'email_id'      => (int)$r['email_id'],
                'email_name'    => $eName,
                'email_subject' => $eSubj,
                'label'         => $eSubj !== '' ? ($eName . ' -- ' . $eSubj) : $eName,
            ];
        }
    } catch (\Throwable $e) {
        error_log('mp_get_options email_templates error: ' . $e->getMessage());
    }
    if (!isset($emailTemplates['not-send-template'])) {
        $emailTemplates['not-send-template'] = [
            'email_id'      => 0,
            'email_name'    => 'not-send-template',
            'email_subject' => 'Do Not Send Template',
            'label'         => 'not-send-template -- Do Not Send Template',
        ];
    }

    // 3. Widgets
    $widgets = [];
    $customWidgets = [];
    try {
        $rows = $pdo->query("SELECT widget_id, widget_name FROM `data_widgets` WHERE widget_name NOT LIKE 'DISABLED%' ORDER BY widget_id ASC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $wName = trim((string)$r['widget_name']);
            if ($wName !== '') {
                $widgets[$wName] = ['widget_id' => (int)$r['widget_id'], 'widget_name' => $wName];
                $customWidgets[] = $wName;
            }
        }
    } catch (\Throwable $e) {
        error_log('mp_get_options widgets error: ' . $e->getMessage());
    }

    // 4. Menus
    $menus = [];
    try {
        $rows = $pdo->query("SELECT menu_id, menu_name, menu_title FROM `menus` ORDER BY menu_id ASC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $mName = trim((string)$r['menu_name']);
            if ($mName !== '' && !in_array($mName, ['footer_menu', 'header_mini_nav'], true)) {
                $menus[$mName] = [
                    'menu_id'    => (int)$r['menu_id'],
                    'menu_name'  => $mName,
                    'menu_title' => trim((string)($r['menu_title'] ?? '')) ?: $mName,
                ];
            }
        }
    } catch (\Throwable $e) {
        error_log('mp_get_options menus error: ' . $e->getMessage());
    }

    // 5. Professions (Top Categories)
    $professions = [];
    try {
        $rows = $pdo->query("SELECT profession_id, name FROM `list_professions` ORDER BY profession_id ASC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $pid = (string)$r['profession_id'];
            $professions[$pid] = [
                'profession_id' => (int)$r['profession_id'],
                'name'          => trim((string)$r['name']),
            ];
        }
    } catch (\Throwable $e) {
        error_log('mp_get_options professions error: ' . $e->getMessage());
    }

    // 6. Sidebars (from BD cache in users_meta + local sidebars table + any values present on existing plans)
    $sidebars = [];
    try {
        $stmtMeta = $pdo->prepare("SELECT `value` FROM `users_meta` WHERE `database` = 'website_cache' AND `key` = 'bd_sidebars' LIMIT 1");
        $stmtMeta->execute();
        $cachedJson = (string)$stmtMeta->fetchColumn();
        if ($cachedJson !== '') {
            $decoded = json_decode($cachedJson, true);
            if (is_array($decoded)) {
                foreach ($decoded as $sbName) {
                    $sbName = trim((string)$sbName);
                    if ($sbName !== '') {
                        $sidebars[$sbName] = $sbName;
                    }
                }
            }
        }
        $rows = $pdo->query("SELECT * FROM `sidebars`")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $sbName = trim((string)($r['sidebar_name'] ?? $r['name'] ?? ''));
            if ($sbName !== '') {
                $sidebars[$sbName] = $sbName;
            }
        }
    } catch (\Throwable $e) {
        error_log('mp_get_options sidebars error: ' . $e->getMessage());
    }

    // 7. Data Categories (Post Types for Tab 5 Post Publishing)
    $postTypes = [];
    $iconMap = mp_post_type_icon_map();
    try {
        $rows = $pdo->query("SELECT data_id, data_name, data_type, data_active, profile_display_order, form_name FROM `data_categories` WHERE data_id NOT IN (1, 2, 3, 4, 72, 74) AND data_type IN (4, 9, 20) ORDER BY FIELD(data_id, 6, 15, 7, 71, 8, 9, 10, 11, 12, 5, 13, 73, 14), data_id ASC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $did = (int)$r['data_id'];
            $dName = trim((string)$r['data_name']);
            if ($did <= 0 || $dName === '') {
                continue;
            }
            $postTypes[] = [
                'data_id'         => $did,
                'data_name'       => $dName,
                'data_type'       => (int)$r['data_type'],
                'data_active'     => (int)$r['data_active'],
                'supports_photos' => ((int)$r['data_type'] === 4),
                'icon'            => $iconMap[$did] ?? 'fa-file-alt',
            ];
        }
    } catch (\Throwable $e) {
        error_log('mp_get_options data_categories error: ' . $e->getMessage());
    }

    // Ensure any plan-referenced values appear in select lists so existing plans render cleanly
    foreach ($existingPlansRaw as $ep) {
        foreach (['signup_sidebar', 'profile_sidebar'] as $sbField) {
            $val = trim((string)($ep[$sbField] ?? ''));
            if ($val !== '' && !isset($sidebars[$val])) {
                $sidebars[$val] = $val;
            }
        }
        foreach (['signup_email_template', 'upgrade_email_template'] as $emField) {
            $val = trim((string)($ep[$emField] ?? ''));
            if ($val !== '' && !isset($emailTemplates[$val])) {
                $emailTemplates[$val] = [
                    'email_id' => 0, 'email_name' => $val, 'email_subject' => $val, 'label' => $val,
                ];
            }
        }
        $sf = trim((string)($ep['signup_form'] ?? ''));
        if ($sf !== '' && !isset($signupForms[$sf])) {
            $signupForms[$sf] = ['form_id' => (int)($ep['pid'] ?? 0), 'form_name' => $sf, 'form_title' => $sf, 'label' => $sf];
        }
        $cw = trim((string)($ep['conversion_tracking_code'] ?? ''));
        if ($cw !== '' && !isset($widgets[$cw])) {
            $widgets[$cw] = ['widget_id' => 0, 'widget_name' => $cw];
        }
        $prof = trim((string)($ep['profession_id'] ?? $ep['preselect_top_category'] ?? ''));
        if ($prof !== '' && $prof !== '0' && ctype_digit($prof) && !isset($professions[$prof])) {
            $professions[$prof] = ['profession_id' => (int)$prof, 'name' => 'Top Category #' . $prof . ' (BD)'];
        }
        $mm = trim((string)($ep['member_main_menu'] ?? ''));
        if ($mm !== '' && !in_array($mm, ['footer_menu', 'header_mini_nav'], true) && !isset($menus[$mm])) {
            $menus[$mm] = ['menu_id' => 0, 'menu_name' => $mm, 'menu_title' => ($mm === 'hidden_admin_menu' ? 'Hide Menu' : $mm)];
        }
    }

    return [
        'currency_symbol' => $currency,
        'signup_forms'    => array_values($signupForms),
        'contact_forms'   => array_values($contactForms),
        'listing_forms'   => array_values($listingForms),
        'about_forms'     => array_values($aboutForms),
        'email_templates' => array_values($emailTemplates),
        'widgets'         => array_values($widgets),
        'custom_widgets'  => $customWidgets,
        'menus'           => array_values($menus),
        'professions'     => array_values($professions),
        'sidebars'        => array_values($sidebars),
        'post_types'      => $postTypes,
    ];
}

// =========================================================================
// BIDIRECTIONAL FIELD MAPPING (BD API/DB <-> Admin UI Model)
// =========================================================================

function mp_payment_term_map(): array
{
    return [
        'monthly'     => 'Monthly (Bill every month)',
        'quarterly'   => 'Quarterly (Bill every 3 months)',
        'semiyearly'  => 'Semi-Yearly (Bill every 6 months)',
        'yearly'      => 'Yearly (Bill once per year)',
        'once'        => 'One Time / Lifetime',
        'biennially'  => 'Biennially (Bill every 2 years)',
        'triennially' => 'Triennially (Bill every 3 years)',
    ];
}

function mp_free_trial_opt_map(): array
{
    return [
        'free_trial_option_no_cc'           => 'No credit card required for Free trial',
        'free_trial_option_cc_no_authorize' => 'Require credit card - do not authorize',
        'free_trial_option_cc_authorize'    => 'Require credit card - authorize $1',
    ];
}

function mp_sidebar_position_options(): array
{
    return [
        '1' => 'Left Slim',
        '2' => 'Right Slim',
        '3' => 'Left Wide',
        '4' => 'Right Wide',
        '5' => 'Do Not Display',
        '6' => 'Use Default Setting',
    ];
}

function mp_normalize_sidebar_position(string $val): string
{
    $v = strtolower(trim($val));
    return match ($v) {
        '1', 'left slim', 'left-slim', 'left_slim' => '1',
        '2', 'right slim', 'right-slim', 'right_slim' => '2',
        '3', 'left wide', 'left-wide', 'left_wide' => '3',
        '4', 'right wide', 'right-wide', 'right_wide' => '4',
        '5', 'do not display', 'donotdisplay', 'hide', 'none' => '5',
        '6', 'use default setting', 'default' => '6',
        default => '2',
    };
}

function mp_status_map(): array
{
    return [
        'hold_req_admin' => 'On Hold, Requires Admin Approval',
        'active'         => 'Active',
        'inactive'       => 'Inactive',
        'keep'           => 'Keep Current Status',
    ];
}

function mp_banner_pos_map(): array
{
    return [
        'above_profile_photo' => 'Above Profile Photo',
        'below_profile_photo' => 'Below Profile Photo',
        'hide'                => 'Hide - Do Not Display',
    ];
}

function mp_profile_stats_map(): array
{
    return [
        '0' => 'Disabled',
        '1' => 'Enable For Member And Admin',
        '2' => 'Enable Only For Admin',
    ];
}

function mp_highlight_pos_map(): array
{
    return [
        '0' => 'Across Photo',
        '1' => 'Top Right',
        '2' => 'Top Left',
        '3' => 'Bottom Right',
        '4' => 'Bottom Left',
        '5' => 'Above Name',
    ];
}

function mp_membership_restriction_map(): array
{
    return [
        ''  => 'Select Members Only Restrictions',
        '0' => 'Select Members Only Restrictions',
        '1' => 'Only Logged-In Members Can View Search Results & Profile Pages',
        '2' => 'Only Logged-In Members Can View Profile Pages',
        '3' => 'Public - Anyone Can View Profile Pages',
    ];
}

function mp_overview_field_labels(): array
{
    return [
        'location_map_order'        => 'Location Map',
        'user_quote_order'          => 'User Quote',
        'about_order'               => 'About Me',
        'listing_details_order'     => 'Listing Details',
        'list_services_areas_order' => 'List Service Areas',
        'contact_details_order'     => 'Contact Details',
    ];
}

/**
 * Convert raw merged BD record (`subscription_types` row + `users_meta` map) into structured UI model
 */
function mp_bd_record_to_ui_model(
    array $raw,
    array $allPlansRaw,
    array $postTypesMeta,
    int $memberCount,
    string $currencySymbol
): array {
    $id = (int)($raw['subscription_id'] ?? 0);
    $get = static function (string $key, $default = '') use ($raw) {
        return array_key_exists($key, $raw) && $raw[$key] !== null ? $raw[$key] : $default;
    };

    $profileTypeRaw = strtolower(trim((string)$get('profile_type', 'paid')));
    $accountType = match ($profileTypeRaw) {
        'free'  => 'Free',
        'claim' => 'Claim',
        default => 'Paid',
    };

    $pTermRaw = strtolower(trim((string)$get('payment_default', 'yearly')));
    $pTermMap = mp_payment_term_map();
    $preferredTerm = isset($pTermMap[$pTermRaw]) ? $pTermRaw : 'yearly';

    $disallowSignups = ((string)$get('disallow_signups', '0') === '1');
    $customCheckout = trim((string)$get('custom_checkout_url', ''));
    if ($customCheckout === '') {
        $customCheckout = (string)$id;
    }

    // Pricing summary rows
    $pricingSummary = [];
    $priceFields = [
        'initial_amount'          => 'One-Time Setup',
        'monthly_amount'          => 'Monthly',
        'quarterly_amount'        => 'Quarterly',
        'semiyearly_amount'       => 'Biannually',
        'yearly_amount'           => 'Annually',
        'biennially_amount'       => 'Biennially',
        'triennially_amount'      => 'Triennially',
        'lead_price'              => 'Lead Price',
    ];
    foreach ($priceFields as $pCol => $pLbl) {
        $val = $get($pCol, null);
        if ($pCol === 'lead_price' && ($val === null || $val === '')) {
            $val = $get('price_to_purchase_leads', null);
        }
        $valFloat = (float)($val ?? 0);
        if ($valFloat > 0) {
            $pricingSummary[] = [$pLbl, $currencySymbol . number_format($valFloat, 2, '.', '')];
        }
    }

    // Search visibility & member permissions
    $searchable = ((string)$get('searchable', '1') === '1');
    $permsRaw = array_values(array_filter(array_map('trim', explode(',', (string)$get('search_membership_permissions', ''))), static fn($v) => $v !== ''));
    $unregisteredView = in_array('visitor', $permsRaw, true);
    $allowedPlanIds = [];
    foreach ($permsRaw as $tok) {
        if (ctype_digit($tok)) {
            $allowedPlanIds[] = (int)$tok;
        }
    }

    // Location types
    $locSettingsRaw = array_map('strtolower', array_filter(array_map('trim', explode(',', (string)$get('location_settings', '')))));
    $locLimitVal = trim((string)$get('location_limit', '0'));
    $catLimitVal = trim((string)$get('service_limit', '0'));

    // Highlight settings (BD stores per-plan keys `<id>_highlight_*` AND `<id>_member_results_highlight`)
    $hlEnabled = ((string)$get($id . '_member_results_highlight', $get('_member_results_highlight', '0')) === '1');
    $hlBorderColor = mp_normalize_hex_color((string)$get($id . '_highlight_border_color', $get('_highlight_border_color', '#35b681')), '#35b681');
    $hlTextColor = mp_normalize_hex_color((string)$get($id . '_highlight_text_color', $get('_highlight_text_color', '#ffffff')), '#ffffff');
    $hlBorderWidth = trim((string)$get($id . '_highlight_border_width', $get('_highlight_border_width', '4')));
    $hlBorderRadius = trim((string)$get($id . '_highlight_border_radius', $get('_highlight_border_radius', '0')));
    $hlMessage = trim((string)$get($id . '_highlight_text_message', $get('_highlight_text_message', 'Featured')));
    $hlFontSize = trim((string)$get($id . '_highlight_font_size', $get('_highlight_font_size', '16')));
    $hlPosRaw = trim((string)$get($id . '_highlight_text_position', $get('_highlight_text_position', '0')));
    $hlPosMap = mp_highlight_pos_map();
    $hlPosLabel = $hlPosMap[$hlPosRaw] ?? (in_array($hlPosRaw, $hlPosMap, true) ? $hlPosRaw : 'Across Photo');

    // Upgrade options
    $upgradableIds = array_values(array_map('intval', array_filter(array_map('trim', explode(',', (string)$get('upgradable_membership', ''))), 'ctype_digit')));
    $defaultUpgradeId = (int)trim((string)$get('default_upgrade_option', '0'));
    $upgradeOrderRaw = trim((string)$get('upgrade_order', ''));
    $upgradeOrderDecoded = $upgradeOrderRaw !== '' ? json_decode($upgradeOrderRaw, true) : null;
    $upgradeOptions = [];
    $otherIdx = 0;
    foreach ($allPlansRaw as $otherRaw) {
        $oid = (int)($otherRaw['subscription_id'] ?? 0);
        if ($oid === 0 || $oid === $id) {
            continue;
        }
        $orderVal = '';
        if (is_array($upgradeOrderDecoded)) {
            if (array_key_exists((string)$oid, $upgradeOrderDecoded)) {
                $orderVal = (string)$upgradeOrderDecoded[(string)$oid];
            } elseif (isset($upgradeOrderDecoded[$otherIdx]) && !array_is_list($upgradeOrderDecoded)) {
                $orderVal = '';
            }
        }
        $upgradeOptions[] = [
            'plan_id'     => $oid,
            'checked'     => in_array($oid, $upgradableIds, true),
            'order'       => $orderVal,
            'preselected' => ($defaultUpgradeId > 0 && $defaultUpgradeId === $oid),
        ];
        $otherIdx++;
    }

    // Overview positions 1..6
    $overviewPositions = [1 => '-- None --', 2 => '-- None --', 3 => '-- None --', 4 => '-- None --', 5 => '-- None --', 6 => '-- None --'];
    $extraOverviewJson = trim((string)$get('overview_extra_orders', ''));
    if ($extraOverviewJson !== '') {
        $dec = json_decode($extraOverviewJson, true);
        if (is_array($dec)) {
            for ($i = 1; $i <= 6; $i++) {
                if (!empty($dec[(string)$i])) {
                    $overviewPositions[$i] = (string)$dec[(string)$i];
                }
            }
        }
    }
    foreach (mp_overview_field_labels() as $ordKey => $lbl) {
        $pos = (int)$get($ordKey, 0);
        if ($pos >= 1 && $pos <= 6 && $overviewPositions[$pos] === '-- None --') {
            $overviewPositions[$pos] = $lbl;
        }
    }

    $getOrderVal = static function (string $key, string $defaultVal, string $label) use ($get, $overviewPositions): string {
        $val = (string)$get($key, '');
        if ($val !== '' && ctype_digit($val) && (int)$val >= 0 && (int)$val <= 6) {
            return $val;
        }
        foreach ($overviewPositions as $pos => $itemLabel) {
            if ($itemLabel === $label) {
                return (string)$pos;
            }
        }
        return $defaultVal;
    };

    // Post publishing maps from BD users_meta + data_settings
    $dataSettingsIds = array_values(array_filter(array_map('trim', explode(',', (string)$get('data_settings', ''))), static fn($v) => $v !== '' && $v !== '0'));
    $dataReadRaw = trim((string)$get('data_settings_read', '0'));
    $canViewAllVal = (string)$get('can_view_all', '');
    $canViewAll = ($canViewAllVal !== '') ? ($canViewAllVal !== '0') : true;
    $dataReadIds = array_values(array_filter(array_map('trim', explode(',', $dataReadRaw)), static fn($v) => $v !== '' && $v !== '0'));
    $limitsMap = json_decode((string)$get('data_settings_limit', '{}'), true);
    if (!is_array($limitsMap)) {
        $limitsMap = [];
    }
    $limittedMap = json_decode((string)$get('data_post_limitted', '{}'), true);
    if (!is_array($limittedMap)) {
        $limittedMap = [];
    }
    $priceLimitMap = json_decode((string)$get('data_price_limit', '{}'), true);
    if (!is_array($priceLimitMap)) {
        $priceLimitMap = [];
    }
    $photoLimitMap = json_decode((string)$get('data_settings_photo_limit', '{}'), true);
    if (!is_array($photoLimitMap)) {
        $photoLimitMap = [];
    }

    $postItems = [];
    $canPostCount = 0;
    foreach ($postTypesMeta as $pt) {
        $did = (string)$pt['data_id'];
        $canPost = in_array($did, $dataSettingsIds, true);
        if ($canPost) {
            $canPostCount++;
        }
        $s1Code = (string)($limittedMap[$did]['post_limitted'] ?? '0');
        $s1Label = match ($s1Code) {
            '1'     => 'Only Free Posts',
            '2'     => 'Only Paid Posts',
            default => 'Free and Paid Posts',
        };
        $s2Raw = strtolower(trim((string)$get('post_approval_data' . $did, 'default')));
        $s2Label = match ($s2Raw) {
            'admin_control' => 'Require Admin Approval',
            'publish', 'auto', '1' => 'Publish Immediately',
            default => 'Use Rule from Post Setting (default)',
        };
        $maxFree = isset($limitsMap[$did]) ? (int)$limitsMap[$did] : 0;
        $priceExtraVal = isset($priceLimitMap[$did]['price']) ? number_format((float)$priceLimitMap[$did]['price'], 2, '.', '') : '1.00';
        $maxPhotosVal = isset($photoLimitMap[$did]) ? (int)$photoLimitMap[$did] : 0;

        $postItems[$did] = [
            'data_id'         => (int)$did,
            'data_name'       => $pt['data_name'],
            'icon'            => $pt['icon'],
            'supports_photos' => $pt['supports_photos'],
            'can_post'        => $canPost,
            'can_view'        => in_array($did, $dataReadIds, true),
            'setting_1'       => $s1Label,
            'setting_2'       => $s2Label,
            'max_free'        => $maxFree,
            'price_extra'     => $priceExtraVal,
            'max_photos'      => $maxPhotosVal,
        ];
    }

    $canViewCount = $canViewAll ? count($postTypesMeta) : count(array_filter(array_map('trim', explode(',', $dataReadRaw)), static fn($v) => $v !== '' && $v !== '0'));

    // Stock libraries
    $stockLibs = array_map('strtolower', array_filter(array_map('trim', explode(',', (string)$get('stock_libraries', '')))));

    // Preselect top category (from profession_id or preselect_top_category)
    $topCatVal = trim((string)$get('profession_id', ''));
    if ($topCatVal === '' || !ctype_digit($topCatVal) || $topCatVal === '0') {
        $topCatVal = trim((string)$get('preselect_top_category', ''));
    }
    if ($topCatVal === '0') {
        $topCatVal = '';
    }

    // Sign Up Sidebar Position (BD subscription_types.signup_promotion_widget & users_meta.signup_sidebar_position)
    $sbPosRaw = trim((string)$get('signup_sidebar_position', ''));
    if ($sbPosRaw === '') {
        $sbPosRaw = trim((string)$get('signup_promotion_widget', '2'));
    }
    $sbPosCode = mp_normalize_sidebar_position($sbPosRaw);

    // Listing type
    $listTypeRaw = trim((string)$get('listing_type', ''));
    $listingTypeUi = match (strtolower($listTypeRaw)) {
        'company' => 'Company / Business',
        default   => 'Personal / Individual',
    };

    // Dashboard header widget type
    $dashHeadWidgetRaw = (string)$get('user_dashboard_header_widget', '');
    $dashHeadWidgetTrimmed = trim($dashHeadWidgetRaw);
    if ($dashHeadWidgetTrimmed === '' || strcasecmp($dashHeadWidgetTrimmed, 'None Selected') === 0) {
        $dashHeadWidget = ' ';
    } else {
        $dashHeadWidget = $dashHeadWidgetTrimmed;
    }
    $dashFootWidget = trim((string)$get('user_dashboard_footer_widget', ''));
    if ($dashFootWidget === '') {
        $dashFootWidget = 'None Selected';
    }

    // Monthly revenue estimate from active members * monthly amount (or yearly/12)
    $mAmt = (float)$get('monthly_amount', '0');
    $yAmt = (float)$get('yearly_amount', '0');
    $unitRev = $mAmt > 0 ? $mAmt : ($yAmt > 0 ? ($yAmt / 12.0) : 0.0);
    $revStr = ($memberCount > 0 && $unitRev > 0) ? ($currencySymbol . number_format($memberCount * $unitRev, 2, '.', '')) : '';

    // Date formatted cleanly
    $revTs = trim((string)$get('revision_timestamp', ''));
    $updatedDisplay = $revTs !== '' ? date('m/d/Y', strtotime($revTs) ?: time()) : date('m/d/Y');

    // Sync state marker if archived
    $syncState = trim((string)$get('bd_sync_state', 'synced'));

    return [
        'id'                        => $id,
        'name'                      => trim((string)$get('subscription_name', '')),
        'type'                      => $accountType . ' Account',
        'account_type'              => $accountType,
        'profile_type'              => strtolower($accountType),
        'updated'                   => $updatedDisplay,
        'revision_timestamp'        => $revTs,
        'bd_sync_state'             => $syncState,
        'signupsDisabled'           => $disallowSignups,
        'members'                   => $memberCount,
        'revenue'                   => $revStr,
        'canPost'                   => $canPostCount,
        'canView'                   => $canViewCount,
        'pricing'                   => $pricingSummary,
        'rules'                     => [
            'nonSearchable'  => !$searchable,
            'searchPriority' => (int)$get('search_priority', 0),
            'categoryLimit'  => $catLimitVal === '' ? '0' : $catLimitVal,
            'locationLimit'  => $locLimitVal === '' ? '0' : $locLimitVal,
        ],

        // Tab 1: Sign Ups & Upgrades
        'signup_form_id'            => trim((string)$get('signup_form', '')),
        'claim_link_join_page'      => trim((string)$get('claim_link_join_page', '')),
        'preferred_payment_term'    => $preferredTerm,
        'monthly_price'             => number_format((float)$get('monthly_amount', '0'), 2, '.', ''),
        'monthly_price_admin_only'  => ((string)$get('hide_monthly_amount', '0') === '1'),
        'quarterly_price'           => number_format((float)$get('quarterly_amount', '0'), 2, '.', ''),
        'quarterly_price_admin_only'=> ((string)$get('hide_quarterly_amount', '0') === '1'),
        'semi_yearly_price'         => number_format((float)$get('semiyearly_amount', '0'), 2, '.', ''),
        'semi_yearly_price_admin_only' => ((string)$get('hide_semiyearly_amount', '0') === '1'),
        'yearly_price'              => number_format((float)$get('yearly_amount', '0'), 2, '.', ''),
        'yearly_price_admin_only'   => ((string)$get('hide_yearly_amount', '0') === '1'),
        'biennially_price'          => number_format((float)$get('biennially_amount', '0'), 2, '.', ''),
        'biennially_price_admin_only' => ((string)$get('hide_biennially_amount', '0') === '1'),
        'triennially_price'         => number_format((float)$get('triennially_amount', '0'), 2, '.', ''),
        'triennially_price_admin_only' => ((string)$get('hide_triennially_amount', '0') === '1'),
        'one_time_setup_fee'        => number_format((float)$get('initial_amount', '0'), 2, '.', ''),
        'lead_price'                => number_format((float)($get('lead_price', $get('price_to_purchase_leads', '0')) ?: 0), 2, '.', ''),
        'price_to_purchase_leads'   => number_format((float)($get('lead_price', $get('price_to_purchase_leads', '0')) ?: 0), 2, '.', ''),
        'conversion_tracking_widget'=> trim((string)$get('conversion_tracking_code', '')),

        'enable_free_trial_new'     => ((string)$get('enable_free_trial', '0') === '1') ? 'yes' : 'no',
        'enable_free_trial_period'  => (string)(int)$get('enable_free_trial_period', '0'),
        'free_trial_days'           => (string)(int)$get('enable_free_trial_period', '0'),
        'enable_free_trial_options' => trim((string)$get('enable_free_trial_options', 'free_trial_option_cc_no_authorize')) ?: 'free_trial_option_cc_no_authorize',
        'free_trial_options_new'    => trim((string)$get('enable_free_trial_options', 'free_trial_option_cc_no_authorize')) ?: 'free_trial_option_cc_no_authorize',
        'enable_free_trial_change'  => ((string)$get('enable_free_trial_upgrade', '0') === '1') ? 'yes' : 'no',
        'free_trial_days_change'    => (string)(int)$get('enable_free_trial_upgrade_period', '0'),
        'enable_free_trial_upgrade_options' => trim((string)$get('enable_free_trial_upgrade_options', 'free_trial_option_cc_no_authorize')) ?: 'free_trial_option_cc_no_authorize',
        'free_trial_options_change'         => trim((string)$get('enable_free_trial_upgrade_options', 'free_trial_option_cc_no_authorize')) ?: 'free_trial_option_cc_no_authorize',

        'disable_public_signups'    => $disallowSignups ? 'yes' : 'no',
        'signup_email_sent'         => trim((string)$get('signup_email_template', 'not-send-template')) ?: 'not-send-template',
        'send_signup_email_copy'    => ((string)$get('signup_email_admin', '0') === '1'),
        'after_signup_status'       => trim((string)$get('auto_activate', 'active')) ?: 'active',
        'signup_sidebar'            => trim((string)$get('signup_sidebar', '')),
        'signup_sidebar_position'   => $sbPosCode,
        'preselect_top_category'    => $topCatVal,
        'preselect_listing_type'    => $listingTypeUi,
        'redirect_after_signup'     => trim((string)$get('signup_redirect', '/account/home')),
        'redirect_after_login'      => trim((string)$get('login_redirect', '/account/home')),
        'show_order_summary_signup' => in_array(strtolower(trim((string)$get('show_order_summary_signup', '1'))), ['1', 'yes', 'true'], true) ? 'yes' : 'no',
        'show_promo_code_signup'    => (static function ($raw) {
            $v = strtolower(trim((string)$raw));
            return match ($v) {
                'right' => 'Right',
                'hide', '0', 'none', 'off', 'no', 'do not display' => 'hide',
                default => 'Left',
            };
        })($get('show_promo_code_signup') ?: $get('coupon_code_position', 'left')),
        'coupon_code_position'      => (static function ($raw) {
            $v = strtolower(trim((string)$raw));
            return match ($v) {
                'right' => 'Right',
                'hide', '0', 'none', 'off', 'no', 'do not display' => 'hide',
                default => 'Left',
            };
        })($get('show_promo_code_signup') ?: $get('coupon_code_position', 'left')),
        'signup_url_suffix'         => $customCheckout,

        'display_credits_dashboard' => ((string)$get('enable_credits', '0') === '1') ? 'yes' : 'no',
        'reward_credits_signup'     => number_format((float)$get('enable_credits_signup', '0'), 2, '.', ''),
        'assign_credits_referred_only' => ((string)$get('referral_credits', '0') === '1'),
        'reward_credits_plan_change'=> number_format((float)$get('enable_credits_upgrade', '0'), 2, '.', ''),
        'assign_referral_credits'   => ((string)$get('enable_credits_referrals', '0') === '1') ? 'yes' : 'no',
        'referral_credits_assigned' => number_format((float)$get('enable_credits_referrals_amount', '0'), 2, '.', ''),

        'upgrade_email_sent'        => trim((string)$get('upgrade_email_template', 'not-send-template')) ?: 'not-send-template',
        'send_upgrade_email_copy'   => ((string)$get('upgrade_email_admin', '0') === '1'),
        'after_upgrade_status'      => trim((string)$get('status_after_upgrade', 'hold_req_admin')) ?: 'hold_req_admin',
        'show_order_summary_upgrade'=> in_array(strtolower(trim((string)$get('show_order_summary_upgrade', '1'))), ['1', 'yes', 'true'], true) ? 'yes' : 'no',
        'show_promo_code_upgrade'   => (static function ($raw) {
            $v = strtolower(trim((string)$raw));
            return match ($v) {
                'right' => 'Right',
                'hide', '0', 'none', 'off', 'no', 'do not display' => 'hide',
                default => 'Left',
            };
        })($get('show_promo_code_upgrade') ?: $get('promo_code_position', 'left')),
        'promo_code_position'       => (static function ($raw) {
            $v = strtolower(trim((string)$raw));
            return match ($v) {
                'right' => 'Right',
                'hide', '0', 'none', 'off', 'no', 'do not display' => 'hide',
                default => 'Left',
            };
        })($get('show_promo_code_upgrade') ?: $get('promo_code_position', 'left')),
        'upgrade_options'           => $upgradeOptions,
        'upgrade_page_header_content'=> mp_normalize_empty_rte_html((string)$get('subscription_upgrade_description', '')),
        'upgrade_page_description'  => mp_normalize_empty_rte_html((string)$get('subscription_upgrade_external_description', '')),

        // Tab 2: Profile Page
        'overview_pos_1'            => $overviewPositions[1],
        'overview_pos_2'            => $overviewPositions[2],
        'overview_pos_3'            => $overviewPositions[3],
        'overview_pos_4'            => $overviewPositions[4],
        'overview_pos_5'            => $overviewPositions[5],
        'overview_pos_6'            => $overviewPositions[6],

        'location_map_order'        => $getOrderVal('location_map_order', '1', 'Location Map'),
        'user_quote_order'          => $getOrderVal('user_quote_order', '2', 'User Quote'),
        'contact_details_order'     => $getOrderVal('contact_details_order', '6', 'Contact Details'),
        'listing_details_order'     => $getOrderVal('listing_details_order', '4', 'Listing Details'),
        'about_order'               => $getOrderVal('about_order', '3', 'About Me'),
        'list_services_areas_order' => $getOrderVal('list_services_areas_order', '5', 'List Service Areas'),

        'profile_show_website'      => ((string)$get('website_link', '1') === '1') ? 'yes' : 'no',
        'profile_show_social'       => ((string)$get('social_link', '0') === '1') ? 'yes' : 'no',
        'profile_show_phone'        => ((string)$get('show_phone', '1') === '1') ? 'yes' : 'no',
        'profile_layout'            => ((string)$get('profile_layout', '1') === '0') ? '0' : '1',
        'profile_show_specialties'  => ((string)$get('hide_specialties', '0') === '1') ? 'no' : 'yes',
        'profile_show_click_to_call'=> ((string)$get('enable_click_Call', '1') === '1') ? 'yes' : 'no',

        'profile_sidebar'           => trim((string)$get('profile_sidebar', '')),
        'profile_connection_banner_position' => trim((string)$get('profile_connection_banner_position', $get('profile_claim_banner_position', 'below_profile_photo'))) ?: 'below_profile_photo',
        'profile_claim_banner_position' => trim((string)$get('profile_connection_banner_position', $get('profile_claim_banner_position', 'below_profile_photo'))) ?: 'below_profile_photo',
        'profile_show_breadcrumbs'  => ((string)$get('show_breadcrumbs', '1') === '1') ? 'yes' : 'no',
        'profile_show_send_message' => ((string)$get('receive_messages', '0') === '1') ? 'no' : 'yes',
        'profile_chat_receive'      => ((string)$get('enable_receiving_chat_messages', '0') === '1'),
        'profile_chat_send'         => ((string)$get('enable_sending_chat_messages', '0') === '1'),
        'profile_show_banner_ads'   => ((string)$get('display_ads', '0') === '1') ? 'yes' : 'no',
        'page_header'               => ((string)$get('page_header', '0') === '1' || strtolower((string)$get('page_header', '')) === 'yes') ? '1' : '0',
        'page_footer'               => ((string)$get('page_footer', '0') === '1' || strtolower((string)$get('page_footer', '')) === 'yes') ? '1' : '0',

        'reviews_enable_receiving'  => ((string)$get('reviews_enabled', '0') === '1') ? 'yes' : 'no',
        'reviews_require_approval'  => ((string)$get('admin_accept_delete_reviews', '0') === '1') ? 'yes' : 'no',
        'hide_reviews_rating_options' => ((string)$get('hide_reviews_rating_options', '0') === '1' || strtolower((string)$get('hide_reviews_rating_options', '')) === 'yes') ? '1' : '0',
        'reviews_accept_delete'     => ((string)$get('accept_delete_reviews', '1') === '1') ? 'yes' : 'no',
        'reviews_member_reply'      => ((string)$get('reply_visitor_review', '0') === '1') ? 'yes' : 'no',
        'allow_review_images'       => ((string)$get('allow_review_images', '0') === '1' || strtolower((string)$get('allow_review_images', '')) === 'yes') ? '1' : '0',

        'badge_profile_badge'       => mp_normalize_badge_url((string)$get('profile_badge', '')),
        'badge_search_badge'        => mp_normalize_badge_url((string)$get('category_badge', '')),
        'dashboard_member_badge'    => mp_normalize_badge_url((string)($get('dashboard_member_badge', '') ?: $get('dashboard_badge', ''))),
        'badge_dashboard_badge'     => mp_normalize_badge_url((string)($get('dashboard_member_badge', '') ?: $get('dashboard_badge', ''))),

        // Tab 3: Member's Dashboard
        'enable_contact_details'    => ((string)$get('show_contact_detail', '1') === '1') ? 'yes' : 'no',
        'contact_details_form'      => trim((string)$get('contact_details_form', 'member_contact_details')) ?: 'member_contact_details',
        'enable_additional_details' => ((string)$get('show_listing_details', '1') === '1') ? 'yes' : 'no',
        'additional_details_form'   => trim((string)$get('listing_details_form', 'member_listing_details')) ?: 'member_listing_details',
        'enable_about_me'           => ((string)$get('show_about_tab', '1') === '1') ? 'yes' : 'no',
        'about_me_form'             => trim((string)$get('about_form', 'about')) ?: 'about',

        'enable_profile_photo'      => ((string)$get('show_profile_photo', '1') === '1') ? 'yes' : 'no',
        'enable_logo_upload'        => ((string)$get('show_logo_upload', '1') === '1') ? 'yes' : 'no',
        'enable_cover_photo'        => ((string)$get('coverPhoto', $get('show_cover_upload', '0')) === '1') ? 'yes' : 'no',

        'show_profile_checklist'    => ((string)$get('show_dashboard_steps', '1') === '1') ? 'yes' : 'no',
        'show_profile_progress_bar' => ((string)$get('show_dashboard_progress_bar', '1') === '1') ? 'yes' : 'no',
        'show_publish_content'      => ((string)$get('show_add_content', '1') === '1') ? 'yes' : 'no',
        'show_manage_listing'       => ((string)$get('show_dashboard_manage_listing', '1') === '1') ? 'yes' : 'no',
        'show_account_snapshot'     => ((string)$get('show_dashboard_account_details', '1') === '1') ? 'yes' : 'no',
        'show_member_badge'         => ((string)$get('show_dashboard_member_badge', '0') === '1') ? 'yes' : 'no',
        'show_qr_code'              => ((string)$get('show_dashboard_qr_code', '0') === '1') ? 'yes' : 'no',
        'show_recent_transactions'  => ((string)$get('show_dashboard_transaction_history', '0') === '1') ? 'yes' : 'no',

        'member_main_menu'             => trim((string)$get('member_main_menu', '')),
        'dashboard_header_type'        => $dashHeadWidget,
        'user_dashboard_header_widget' => $dashHeadWidget,
        'dashboard_header_content'     => mp_normalize_empty_rte_html((string)$get('membership_dashboard_header_content', '')),
        'dashboard_footer_type'     => $dashFootWidget,

        'show_manage_billing'       => ((string)$get('hide_billing_links', '0') === '1') ? 'no' : 'yes',
        'show_manage_leads'         => ((string)$get('hide_notifications', '0') === '1') ? 'no' : 'yes',
        'show_dashboard_banner_ads' => ((string)$get('display_ads_dashboard', '0') === '1') ? 'yes' : 'no',
        'enable_profile_statistics' => (trim((string)$get('profile_statistics', '')) !== '') ? trim((string)$get('profile_statistics', '')) : '2',
        'enable_personal_post_feed' => ((string)$get('enable_post_feed', '0') === '1') ? 'yes' : 'no',
        'stock_lib_pexel'           => in_array('pexel', $stockLibs, true),
        'stock_lib_pixabay'         => in_array('pixabay', $stockLibs, true),
        'stock_lib_giphy'           => in_array('giphy', $stockLibs, true),
        'stock_lib_unsplash'        => in_array('unsplash', $stockLibs, true),
        'show_business_toolkit'     => ((string)$get('show_business_toolkit', '0') === '1') ? 'yes' : 'no',
        'verify_listing'            => ((string)$get('promote_feature_verify', '0') === '1') ? 'yes' : 'no',

        // Tab 4: Search Visibility
        'searchable'                => $searchable,
        'search_unregistered_view'  => $unregisteredView ? 'yes' : 'no',
        'search_members_only_access'=> trim((string)$get('membership_restriction', '')),
        'membership_restriction'     => trim((string)$get('membership_restriction', '')),
        'search_hide_search_engines'=> ((string)$get('index_rule', '0') === '1') ? 'yes' : 'no',
        'search_nofollow_links'     => ((string)$get('nofollow_links', '0') === '1') ? 'yes' : 'no',
        'search_priority'           => (int)$get('search_priority', 0),
        'search_max_categories'     => $catLimitVal,
        'category_limit'            => $catLimitVal,
        'search_url_slug'           => trim((string)$get('subscription_filename', '')),
        'location_type_country'     => in_array('country', $locSettingsRaw, true),
        'location_type_state'       => in_array('state', $locSettingsRaw, true),
        'location_type_county'      => in_array('county', $locSettingsRaw, true),
        'location_type_city'        => in_array('city', $locSettingsRaw, true),
        'location_type_zip'         => in_array('zip', $locSettingsRaw, true),
        'search_max_locations'      => $locLimitVal,
        'location_limit'            => $locLimitVal,

        'highlight_enabled'         => $hlEnabled ? 'yes' : 'no',
        'highlight_border_color'    => $hlBorderColor,
        'highlight_text_color'      => $hlTextColor,
        'highlight_border_width'    => $hlBorderWidth,
        'highlight_border_radius'   => $hlBorderRadius,
        'highlight_text_message'    => $hlMessage,
        'highlight_font_size'       => $hlFontSize,
        'highlight_text_position'   => $hlPosLabel,
        'hidden_search_plans'       => $allowedPlanIds,

        // Tab 5: Post Publishing
        'post_publishing'           => [
            'can_view_all'             => $canViewAll,
            'data_settings_read'       => $dataReadRaw,
            'data_settings_read_array' => $dataReadIds,
            'bookmark_favorites'  => [
                'active' => ((string)$get('fav_button', '0') === '1') || in_array('4', $dataSettingsIds, true),
            ],
            'member_specialties'  => [
                'active' => in_array('2', $dataSettingsIds, true),
            ],
            'sub_accounts'        => [
                'active'      => in_array('72', $dataSettingsIds, true),
                'hide_parent' => str_contains((string)$get('hide_parent_accounts', '0'), '1'),
                'show_tab'    => ((string)$get('show_subaccounts_tab', '0') === '1'),
                'limit'       => isset($limitsMap['72']) ? (int)$limitsMap['72'] : 0,
            ],
            'items'               => $postItems,
        ],
    ];
}

/**
 * Convert UI Save/Create Payload into exact BD API parameters (covering subscription_types + users_meta)
 */
function mp_ui_payload_to_bd_params(array $payload, int $planId, ?PDO $pdo = null, array $existingRaw = []): array
{
    $yn = static fn($v, string $default = 'no'): string => (strtolower(trim((string)($v ?? $default))) === 'yes' || $v === true || $v === '1' || $v === 1) ? '1' : '0';
    $chk = static fn($v): string => (!empty($v) && $v !== '0' && $v !== 'false') ? '1' : '0';
    $money = static fn($v): string => number_format(max(0.0, (float)$v), 2, '.', '');

    // 1. Account type -> profile_type
    $acct = strtolower(trim((string)($payload['profile_type'] ?? $payload['account_type'] ?? 'Paid')));
    $profileType = match ($acct) {
        'free'  => 'free',
        'claim' => 'claim',
        default => 'paid',
    };

    // 2. Sign up form -> signup_form + matching form_id -> pid
    $signupForm = trim((string)($payload['signup_form_id'] ?? 'whmcs_signup_paid'));
    if ($signupForm === '') {
        $signupForm = ($profileType === 'paid') ? 'whmcs_signup_paid' : 'signup_free';
    }
    $pid = (string)($existingRaw['pid'] ?? ($signupForm === 'whmcs_signup_paid' ? '12' : '13'));
    if ($pdo) {
        try {
            $stForm = $pdo->prepare("SELECT form_id FROM `forms` WHERE form_name = ? LIMIT 1");
            $stForm->execute([$signupForm]);
            $fid = $stForm->fetchColumn();
            if ($fid) {
                $pid = (string)$fid;
            }
        } catch (\Throwable $e) {}
    }

    // 3. Payment term
    $pTerm = strtolower(trim((string)($payload['preferred_payment_term'] ?? 'yearly')));
    $pTermReverse = [
        'monthly (bill every month)'     => 'monthly',
        'quarterly (bill every 3 months)'=> 'quarterly',
        'semi-yearly (bill every 6 months)' => 'semiyearly',
        'yearly (bill once per year)'    => 'yearly',
        'yearly (bill every 12 months)'  => 'yearly',
        'one time / lifetime'            => 'once',
        'biennially (bill every 2 years)'=> 'biennially',
        'triennially (bill every 3 years)' => 'triennially',
    ];
    if (isset($pTermReverse[$pTerm])) {
        $pTerm = $pTermReverse[$pTerm];
    } elseif (!isset(mp_payment_term_map()[$pTerm])) {
        $pTerm = 'yearly';
    }

    // 4. Listing type & top category & sidebar position
    $lTypeRaw = trim((string)($payload['preselect_listing_type'] ?? ''));
    $listingType = stripos($lTypeRaw, 'company') !== false ? 'Company' : 'Individual';
    $topCategory = trim((string)($payload['preselect_top_category'] ?? ''));
    if ($topCategory === '' || stripos($topCategory, 'No Top Category') !== false) {
        $topCategory = '0';
    }
    $sbPos = mp_normalize_sidebar_position((string)($payload['signup_sidebar_position'] ?? '2'));

    // 5. Status mappings
    $mapStatus = static function (string $val, string $fallback = 'active'): string {
        $v = trim($val);
        if (in_array($v, ['active', 'inactive', 'hold_req_admin', 'keep'], true)) {
            return $v;
        }
        return match (strtolower($v)) {
            'active' => 'active',
            'inactive' => 'inactive',
            'keep current status' => 'keep',
            'on hold, requires admin approval' => 'hold_req_admin',
            default => $fallback,
        };
    };

    // 6. Free trial option mapping
    $mapTrialOpt = static function (string $val): string {
        $v = trim($val);
        $allowed = [
            'free_trial_option_no_cc'             => true,
            'free_trial_option_cc_no_authorize'   => true,
            'free_trial_option_minimun_authorize' => true,
            'free_trial_option_minimum_authorize' => true,
            'free_trial_option_full_authorize'    => true,
            'free_trial_option_cc_authorize'      => true,
        ];
        if (isset($allowed[$v])) {
            return $v;
        }
        if (isset(mp_free_trial_opt_map()[$v])) {
            return $v;
        }
        foreach (mp_free_trial_opt_map() as $k => $lbl) {
            if (strcasecmp($v, $lbl) === 0) {
                return $k;
            }
        }
        return 'free_trial_option_no_cc';
    };

    // 7. Conversion tracking widget / sidebars / menus
    $convWidget = trim((string)($payload['conversion_tracking_widget'] ?? ''));
    if ($convWidget === '' || strcasecmp($convWidget, 'None') === 0) {
        $convWidget = ' ';
    }
    $signupSidebar = trim((string)($payload['signup_sidebar'] ?? ''));
    if (strcasecmp($signupSidebar, 'No Sidebar') === 0) {
        $signupSidebar = '';
    }
    $profileSidebar = trim((string)($payload['profile_sidebar'] ?? ''));
    if (strcasecmp($profileSidebar, 'No Sidebar') === 0) {
        $profileSidebar = '';
    }
    $dashHeadType = trim((string)($payload['user_dashboard_header_widget'] ?? $payload['dashboard_header_type'] ?? ''));
    if ($dashHeadType === '' || strcasecmp($dashHeadType, 'None Selected') === 0) {
        $dashHeadType = ' ';
    } elseif (strcasecmp($dashHeadType, 'Use Text Editor') === 0) {
        $dashHeadType = 'dashboard_header_custom';
    }
    $dashFootType = trim((string)($payload['dashboard_footer_type'] ?? ''));
    if ($dashFootType === '' || strcasecmp($dashFootType, 'None Selected') === 0) {
        $dashFootType = ' ';
    }
    $mainMenu = trim((string)($payload['member_main_menu'] ?? ''));

    // 8. Email templates
    $parseEmailSlug = static function (string $val): string {
        $v = trim($val);
        if (str_contains($v, ' -- ')) {
            $v = trim(explode(' -- ', $v, 2)[0]);
        }
        return $v !== '' ? $v : 'not-send-template';
    };

    // 9. Overview Order Fields (Two-Way Sync with BD & Localhost DB)
    $orderFieldKeys = [
        'location_map_order'        => ['label' => 'Location Map',       'default' => '1'],
        'user_quote_order'          => ['label' => 'User Quote',         'default' => '2'],
        'contact_details_order'     => ['label' => 'Contact Details',    'default' => '6'],
        'listing_details_order'     => ['label' => 'Listing Details',    'default' => '4'],
        'about_order'               => ['label' => 'About Me',           'default' => '3'],
        'list_services_areas_order' => ['label' => 'List Service Areas', 'default' => '5'],
    ];

    $orders = [];
    foreach ($orderFieldKeys as $okey => $meta) {
        if (isset($payload[$okey])) {
            $v = trim((string)$payload[$okey]);
            $orders[$okey] = (ctype_digit($v) && (int)$v >= 0 && (int)$v <= 6) ? $v : '0';
        }
    }

    // Fallback if legacy payload format (overview_pos_1..6)
    if (count($orders) < 6) {
        $labelToOrderKey = array_flip(mp_overview_field_labels());
        for ($i = 1; $i <= 6; $i++) {
            $sel = trim((string)($payload['overview_pos_' . $i] ?? ''));
            if (isset($labelToOrderKey[$sel]) && !isset($orders[$labelToOrderKey[$sel]])) {
                $orders[$labelToOrderKey[$sel]] = (string)$i;
            }
        }
        foreach ($orderFieldKeys as $okey => $meta) {
            if (!isset($orders[$okey])) {
                $orders[$okey] = $meta['default'];
            }
        }
    }

    $extraOverview = [];
    $orderKeyToLabel = mp_overview_field_labels();
    for ($i = 1; $i <= 6; $i++) {
        $extraOverview[(string)$i] = '-- None --';
    }
    foreach ($orders as $okey => $posStr) {
        $posInt = (int)$posStr;
        if ($posInt >= 1 && $posInt <= 6 && isset($orderKeyToLabel[$okey])) {
            $extraOverview[(string)$posInt] = $orderKeyToLabel[$okey];
        }
    }

    // 10. Claim banner position & stats & restriction
    $bannerPos = trim((string)($payload['profile_connection_banner_position'] ?? ($payload['profile_claim_banner_position'] ?? 'below_profile_photo')));
    $bannerRev = array_flip(mp_banner_pos_map());
    if (isset($bannerRev[$bannerPos])) {
        $bannerPos = $bannerRev[$bannerPos];
    }

    $statsVal = trim((string)($payload['enable_profile_statistics'] ?? '2'));
    if (!in_array($statsVal, ['0', '1', '2'], true)) {
        $statsRev = array_flip(mp_profile_stats_map());
        if (isset($statsRev[$statsVal])) {
            $statsVal = (string)$statsRev[$statsVal];
        } else {
            $statsVal = '2';
        }
    }

    $rawRestrict = $payload['membership_restriction'] ?? $payload['search_members_only_access'] ?? '';
    if (is_array($rawRestrict)) {
        $rTokens = array_map('trim', $rawRestrict);
    } else {
        $rTokens = array_filter(array_map('trim', explode(',', (string)$rawRestrict)), static fn($t) => $t !== '');
    }

    $validMap = [
        'profile_pages' => 'profile_pages',
        'contact_page'  => 'contact_page',
        'review_page'   => 'review_page',
        '1'             => 'profile_pages',
        '2'             => 'contact_page',
        '3'             => 'review_page',
    ];

    $selectedRestrictions = [];
    foreach ($rTokens as $tok) {
        $low = strtolower($tok);
        if ($low === '0' || $low === '') {
            continue;
        }
        if (isset($validMap[$low])) {
            $val = $validMap[$low];
            $selectedRestrictions[$val] = $val;
        }
    }

    $orderedKeys = ['profile_pages', 'contact_page', 'review_page'];
    $finalList = [];
    foreach ($orderedKeys as $k) {
        if (isset($selectedRestrictions[$k])) {
            $finalList[] = $k;
        }
    }
    $restrictVal = !empty($finalList) ? implode(',', $finalList) : '0';

    // 11. Upgrade options -> upgradable_membership, default_upgrade_option, upgrade_order
    $upgradeCheckedIds = [];
    $preselectedUpgrade = '';
    $upgradeOrderMap = [];
    foreach (($payload['upgrade_options'] ?? []) as $uo) {
        $tid = (int)($uo['plan_id'] ?? 0);
        if ($tid <= 0) {
            continue;
        }
        if (!empty($uo['checked'])) {
            $upgradeCheckedIds[] = $tid;
        }
        if (!empty($uo['preselected'])) {
            $preselectedUpgrade = (string)$tid;
        }
        if (isset($uo['order']) && trim((string)$uo['order']) !== '') {
            $upgradeOrderMap[(string)$tid] = trim((string)$uo['order']);
        }
    }
    $upgradableStr = !empty($upgradeCheckedIds) ? (implode(',', $upgradeCheckedIds) . ',') : '';

    // 12. Search permissions & locations & stock libs
    $permParts = [];
    if ($yn($payload['search_unregistered_view'] ?? 'yes') === '1') {
        $permParts[] = 'visitor';
    }
    foreach (($payload['hidden_search_plans'] ?? []) as $hpid) {
        if ((int)$hpid > 0) {
            $permParts[] = (string)(int)$hpid;
        }
    }
    $searchPermsStr = !empty($permParts) ? (implode(',', $permParts) . ',') : ',';

    $locParts = [];
    if (!empty($payload['location_type_country'])) $locParts[] = 'Country';
    if (!empty($payload['location_type_state']))   $locParts[] = 'State';
    if (!empty($payload['location_type_county']))  $locParts[] = 'County';
    if (!empty($payload['location_type_city']))    $locParts[] = 'City';
    if (!empty($payload['location_type_zip']))     $locParts[] = 'Zip';
    $locationSettingsStr = !empty($locParts) ? (implode(',', $locParts) . ',') : '';

    $stockParts = [];
    if (!empty($payload['stock_lib_pexel']))    $stockParts[] = 'pexel';
    if (!empty($payload['stock_lib_pixabay']))  $stockParts[] = 'pixabay';
    if (!empty($payload['stock_lib_giphy']))    $stockParts[] = 'giphy';
    if (!empty($payload['stock_lib_unsplash'])) $stockParts[] = 'unsplash';
    $stockLibStr = !empty($stockParts) ? (implode(',', $stockParts) . ',') : '';

    // 13. Highlight settings (BD stores plan-prefixed keys `<planId>_highlight_*`)
    $hlPosInput = trim((string)($payload['highlight_text_position'] ?? 'Across Photo'));
    $hlPosRev = array_flip(mp_highlight_pos_map());
    $hlPosCode = (string)($hlPosRev[$hlPosInput] ?? (ctype_digit($hlPosInput) ? $hlPosInput : '0'));
    $hlEnabledFlag = $yn($payload['highlight_enabled'] ?? 'no');
    $hlBorderCol = mp_normalize_hex_color((string)($payload['highlight_border_color'] ?? '#35b681'), '#35b681');
    $hlTextCol = mp_normalize_hex_color((string)($payload['highlight_text_color'] ?? '#ffffff'), '#ffffff');
    $hlWidth = (string)(int)($payload['highlight_border_width'] ?? 4);
    $hlRadius = (string)(int)($payload['highlight_border_radius'] ?? 0);
    $hlMsg = trim((string)($payload['highlight_text_message'] ?? 'Featured'));
    $hlFont = (string)(int)($payload['highlight_font_size'] ?? 16);

    // 14. Post publishing serialization
    $pp = $payload['post_publishing'] ?? [];
    $reviewsEnabled = $yn($payload['reviews_enable_receiving'] ?? 'yes');

    $existingDataIds = array_values(array_filter(array_map('trim', explode(',', (string)($existingRaw['data_settings'] ?? ''))), static fn($v) => $v !== '' && $v !== '0'));
    $dsIds = [];
    // Keep Member Listings (1) & list (74)
    $dsIds[] = '1';
    if (in_array('74', $existingDataIds, true)) {
        $dsIds[] = '74';
    }
    if ($reviewsEnabled === '1') {
        $dsIds[] = '3';
    }
    $favActive = !empty($pp['bookmark_favorites']['active']);
    if ($favActive) {
        $dsIds[] = '4';
    }
    if (!empty($pp['member_specialties']['active'])) {
        $dsIds[] = '2';
    }
    if (!empty($pp['sub_accounts']['active'])) {
        $dsIds[] = '72';
    }

    $limitsMap = json_decode((string)($existingRaw['data_settings_limit'] ?? '{}'), true);
    if (!is_array($limitsMap)) $limitsMap = [];
    $limittedMap = json_decode((string)($existingRaw['data_post_limitted'] ?? '{}'), true);
    if (!is_array($limittedMap)) $limittedMap = [];
    $priceMap = json_decode((string)($existingRaw['data_price_limit'] ?? '{}'), true);
    if (!is_array($priceMap)) $priceMap = [];
    $photoMap = json_decode((string)($existingRaw['data_settings_photo_limit'] ?? '{}'), true);
    if (!is_array($photoMap)) $photoMap = [];

    $limitsMap['72'] = (string)(int)($pp['sub_accounts']['limit'] ?? 0);
    $postApprovalMeta = [];
    $favReadIds = ['1', '2', '3', '4'];

    foreach (($pp['items'] ?? []) as $didKey => $item) {
        $did = (string)(int)($item['data_id'] ?? $didKey);
        if ((int)$did <= 0) {
            continue;
        }
        $favReadIds[] = $did;
        if (!empty($item['can_post'])) {
            $dsIds[] = $did;
        }
        $s1 = trim((string)($item['setting_1'] ?? 'Free and Paid Posts'));
        $limittedMap[$did] = [
            'post_limitted' => match ($s1) {
                'Only Free Posts' => '1',
                'Only Paid Posts' => '2',
                default           => '0',
            },
        ];
        $s2 = trim((string)($item['setting_2'] ?? 'Use Rule from Post Setting (default)'));
        $postApprovalMeta['post_approval_data' . $did] = match ($s2) {
            'Require Admin Approval' => 'admin_control',
            'Publish Immediately'    => 'publish',
            default                  => 'default',
        };
        $limitsMap[$did] = (string)max(0, (int)($item['max_free'] ?? 0));
        $pExtra = max(1.0, (float)($item['price_extra'] ?? 1.0));
        $priceMap[$did] = ['price' => number_format($pExtra, 2, '.', '')];
        if (isset($item['max_photos'])) {
            $photoMap[$did] = (string)max(0, (int)$item['max_photos']);
        }
    }

    $dsIds = array_values(array_unique($dsIds));
    $dsIds[] = '0';

    $canViewAll = array_key_exists('can_view_all', $pp)
        ? !empty($pp['can_view_all'])
        : (array_key_exists('can_view_all', $payload) ? !empty($payload['can_view_all']) : true);

    // data_settings_read handling:
    // Community Articles = 15, Discussions = 71
    $dataReadInput = $payload['data_settings_read'] ?? $pp['data_settings_read'] ?? null;
    if ($dataReadInput !== null) {
        if (is_array($dataReadInput)) {
            $selectedReadIds = array_values(array_filter(array_map('trim', $dataReadInput), static fn($v) => $v !== '' && $v !== '0'));
        } else {
            $selectedReadIds = array_values(array_filter(array_map('trim', explode(',', (string)$dataReadInput)), static fn($v) => $v !== '' && $v !== '0'));
        }
        $existingReadIds = array_values(array_filter(array_map('trim', explode(',', (string)($existingRaw['data_settings_read'] ?? ''))), static fn($v) => $v !== '' && $v !== '0' && $v !== '15' && $v !== '71'));
        $allReadIds = array_values(array_unique(array_merge($existingReadIds, $selectedReadIds)));
        $dataSettingsRead = !empty($allReadIds) ? implode(',', $allReadIds) : '0';
    } else {
        $dataSettingsRead = (string)($existingRaw['data_settings_read'] ?? '0');
        if ($dataSettingsRead === '') {
            $dataSettingsRead = '0';
        }
    }

    // 15. Badges (persist uploaded data URLs to disk first)
    $pBadge = mp_persist_base64_badge_if_needed((string)($payload['badge_profile_badge'] ?? ''), 'profile_' . $planId);
    $sBadge = mp_persist_base64_badge_if_needed((string)($payload['badge_search_badge'] ?? ''), 'search_' . $planId);
    $dBadge = mp_persist_base64_badge_if_needed((string)($payload['dashboard_member_badge'] ?? $payload['badge_dashboard_badge'] ?? ''), 'dashboard_' . $planId);

    $checkoutSuffix = trim((string)($payload['signup_url_suffix'] ?? ''));
    if ($checkoutSuffix === '' && $planId > 0) {
        $checkoutSuffix = (string)$planId;
    }

    $params = array_merge([
        'subscription_name'          => trim((string)($payload['name'] ?? '')),
        'subscription_type'          => 'member',
        'sub_active'                 => '0',
        'profile_type'               => $profileType,
        'claim_link_join_page'       => trim((string)($payload['claim_link_join_page'] ?? '')),
        'signup_form'                => $signupForm,
        'pid'                        => $pid,
        'payment_default'            => $pTerm,
        'monthly_amount'             => $money($payload['monthly_price'] ?? 0),
        'hide_monthly_amount'        => $chk($payload['monthly_price_admin_only'] ?? false),
        'quarterly_amount'           => $money($payload['quarterly_price'] ?? 0),
        'hide_quarterly_amount'      => $chk($payload['quarterly_price_admin_only'] ?? false),
        'semiyearly_amount'          => $money($payload['semi_yearly_price'] ?? 0),
        'hide_semiyearly_amount'     => $chk($payload['semi_yearly_price_admin_only'] ?? false),
        'yearly_amount'              => $money($payload['yearly_price'] ?? 0),
        'hide_yearly_amount'         => $chk($payload['yearly_price_admin_only'] ?? false),
        'biennially_amount'          => $money($payload['biennially_price'] ?? 0),
        'hide_biennially_amount'     => $chk($payload['biennially_price_admin_only'] ?? false),
        'triennially_amount'         => $money($payload['triennially_price'] ?? 0),
        'hide_triennially_amount'    => $chk($payload['triennially_price_admin_only'] ?? false),
        'initial_amount'             => $money($payload['one_time_setup_fee'] ?? 0),
        'lead_price'                 => $money($payload['lead_price'] ?? $payload['price_to_purchase_leads'] ?? 0),
        'conversion_tracking_code'   => $convWidget,

        'enable_free_trial'                => $yn($payload['enable_free_trial_new'] ?? 'no'),
        'enable_free_trial_period'         => (string)max(0, (int)($payload['enable_free_trial_period'] ?? $payload['free_trial_days'] ?? 0)),
        'enable_free_trial_options'        => $mapTrialOpt((string)($payload['enable_free_trial_options'] ?? $payload['free_trial_options_new'] ?? '')),
        'enable_free_trial_upgrade'        => $yn($payload['enable_free_trial_change'] ?? 'no'),
        'enable_free_trial_upgrade_period' => (string)max(0, (int)($payload['free_trial_days_change'] ?? 0)),
        'enable_free_trial_upgrade_options'=> $mapTrialOpt((string)($payload['enable_free_trial_upgrade_options'] ?? $payload['free_trial_options_change'] ?? '')),

        'disallow_signups'           => $yn($payload['disable_public_signups'] ?? 'no'),
        'signup_email_template'      => $parseEmailSlug((string)($payload['signup_email_sent'] ?? 'not-send-template')),
        'signup_email_admin'         => $chk($payload['send_signup_email_copy'] ?? false),
        'auto_activate'              => $mapStatus((string)($payload['after_signup_status'] ?? 'active'), 'active'),
        'signup_sidebar'             => $signupSidebar,
        'signup_sidebar_position'    => $sbPos,
        'signup_promotion_widget'    => $sbPos,
        'profession_id'              => $topCategory,
        'preselect_top_category'     => $topCategory,
        'listing_type'               => $listingType,
        'signup_redirect'            => trim((string)($payload['redirect_after_signup'] ?? '/account/home')) ?: '/account/home',
        'login_redirect'             => trim((string)($payload['redirect_after_login'] ?? '/account/home')) ?: '/account/home',
        'show_order_summary_signup'  => $yn($payload['show_order_summary_signup'] ?? 'yes'),
        'show_promo_code_signup'     => (static function ($val) {
            $v = strtolower(trim((string)$val));
            return match ($v) {
                'right' => 'right',
                'hide', '0', 'none', 'off', 'no', 'do not display' => 'hide',
                default => 'left',
            };
        })($payload['show_promo_code_signup'] ?? $payload['coupon_code_position'] ?? 'left'),
        'custom_checkout_url'        => $checkoutSuffix,

        'enable_credits'                  => $yn($payload['display_credits_dashboard'] ?? 'no'),
        'enable_credits_signup'           => $money($payload['reward_credits_signup'] ?? 0),
        'referral_credits'                => $chk($payload['assign_credits_referred_only'] ?? false),
        'enable_credits_upgrade'          => $money($payload['reward_credits_plan_change'] ?? 0),
        'enable_credits_referrals'        => $yn($payload['assign_referral_credits'] ?? 'no'),
        'enable_credits_referrals_amount' => $money($payload['referral_credits_assigned'] ?? 0),

        'upgrade_email_template'          => $parseEmailSlug((string)($payload['upgrade_email_sent'] ?? 'not-send-template')),
        'upgrade_email_admin'             => $chk($payload['send_upgrade_email_copy'] ?? false),
        'status_after_upgrade'            => $mapStatus((string)($payload['after_upgrade_status'] ?? 'hold_req_admin'), 'hold_req_admin'),
        'show_order_summary_upgrade'      => $yn($payload['show_order_summary_upgrade'] ?? 'yes'),
        'show_promo_code_upgrade'         => (static function ($val) {
            $v = strtolower(trim((string)$val));
            return match ($v) {
                'right' => 'right',
                'hide', '0', 'none', 'off', 'no', 'do not display' => 'hide',
                default => 'left',
            };
        })($payload['show_promo_code_upgrade'] ?? $payload['promo_code_position'] ?? 'left'),
        'upgradable_membership'           => $upgradableStr,
        'default_upgrade_option'          => $preselectedUpgrade,
        'upgrade_order'                   => !empty($upgradeOrderMap) ? json_encode($upgradeOrderMap, JSON_UNESCAPED_SLASHES) : '',
        'subscription_upgrade_description'=> mp_normalize_empty_rte_html((string)($payload['upgrade_page_header_content'] ?? '')),
        'subscription_upgrade_external_description' => mp_normalize_empty_rte_html((string)($payload['upgrade_page_description'] ?? '')),

        'overview_extra_orders'      => json_encode($extraOverview, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),

        'website_link'               => $yn($payload['profile_show_website'] ?? 'yes'),
        'social_link'                => $yn($payload['profile_show_social'] ?? 'yes'),
        'show_phone'                 => $yn($payload['profile_show_phone'] ?? 'yes'),
        'profile_layout'             => ((string)($payload['profile_layout'] ?? '1') === '0') ? '0' : '1',
        'show_address'               => ((string)($payload['profile_layout'] ?? '1') === '0') ? '0' : '1',
        'hide_specialties'           => ($yn($payload['profile_show_specialties'] ?? 'yes') === '1') ? '0' : '1',
        'enable_click_Call'          => $yn($payload['profile_show_click_to_call'] ?? 'yes'),

        'profile_sidebar'            => $profileSidebar,
        'profile_connection_banner_position' => $bannerPos,
        'profile_claim_banner_position'      => $bannerPos,
        'show_breadcrumbs'           => $yn($payload['profile_show_breadcrumbs'] ?? 'yes'),
        'receive_messages'           => ($yn($payload['profile_show_send_message'] ?? 'yes') === '1') ? '0' : '1',
        'enable_receiving_chat_messages' => $chk($payload['profile_chat_receive'] ?? false),
        'enable_sending_chat_messages'   => $chk($payload['profile_chat_send'] ?? false),
        'display_ads'                => $yn($payload['profile_show_banner_ads'] ?? 'no'),
        'page_header'                => $yn($payload['page_header'] ?? '0', '0'),
        'page_footer'                => $yn($payload['page_footer'] ?? '0', '0'),

        'reviews_enabled'            => $reviewsEnabled,
        'admin_accept_delete_reviews'=> $yn($payload['reviews_require_approval'] ?? 'yes'),
        'hide_reviews_rating_options'=> $yn($payload['hide_reviews_rating_options'] ?? '0', '0'),
        'accept_delete_reviews'      => $yn($payload['reviews_accept_delete'] ?? 'yes'),
        'reply_visitor_review'       => $yn($payload['reviews_member_reply'] ?? 'yes'),
        'allow_review_images'        => $yn($payload['allow_review_images'] ?? '0', '0'),

        'profile_badge'              => ($pBadge !== '') ? $pBadge : ' ',
        'category_badge'             => ($sBadge !== '') ? $sBadge : ' ',
        'dashboard_badge'            => ($dBadge !== '') ? $dBadge : '',
        'dashboard_member_badge'     => ($dBadge !== '') ? $dBadge : '',

        'show_contact_detail'        => $yn($payload['enable_contact_details'] ?? 'yes'),
        'contact_details_form'       => trim((string)($payload['contact_details_form'] ?? 'member_contact_details')),
        'show_listing_details'       => $yn($payload['enable_additional_details'] ?? 'yes'),
        'listing_details_form'       => trim((string)($payload['additional_details_form'] ?? 'member_listing_details')),
        'show_about_tab'             => $yn($payload['enable_about_me'] ?? 'yes'),
        'about_form'                 => trim((string)($payload['about_me_form'] ?? 'about')),

        'show_profile_photo'         => $yn($payload['enable_profile_photo'] ?? 'yes'),
        'show_logo_upload'           => $yn($payload['enable_logo_upload'] ?? 'yes'),
        'coverPhoto'                 => $yn($payload['enable_cover_photo'] ?? 'no'),
        'show_cover_upload'          => $yn($payload['enable_cover_photo'] ?? 'no'),

        'show_dashboard_steps'       => $yn($payload['show_profile_checklist'] ?? 'yes'),
        'show_dashboard_progress_bar'=> $yn($payload['show_profile_progress_bar'] ?? 'yes'),
        'show_add_content'           => $yn($payload['show_publish_content'] ?? 'yes'),
        'show_dashboard_manage_listing' => $yn($payload['show_manage_listing'] ?? 'yes'),
        'show_dashboard_account_details'=> $yn($payload['show_account_snapshot'] ?? 'yes'),
        'show_dashboard_member_badge'=> $yn($payload['show_member_badge'] ?? 'yes'),
        'show_dashboard_qr_code'     => $yn($payload['show_qr_code'] ?? 'no'),
        'show_dashboard_transaction_history' => $yn($payload['show_recent_transactions'] ?? 'no'),

        'member_main_menu'           => $mainMenu,
        'user_dashboard_header_widget' => $dashHeadType,
        'membership_dashboard_header_content' => mp_normalize_empty_rte_html((string)($payload['dashboard_header_content'] ?? '')),
        'user_dashboard_footer_widget' => $dashFootType,

        'hide_billing_links'         => ($yn($payload['show_manage_billing'] ?? 'yes') === '1') ? '0' : '1',
        'hide_notifications'         => ($yn($payload['show_manage_leads'] ?? 'yes') === '1') ? '0' : '1',
        'display_ads_dashboard'      => $yn($payload['show_dashboard_banner_ads'] ?? 'no'),
        'profile_statistics'         => $statsVal,
        'enable_post_feed'           => $yn($payload['enable_personal_post_feed'] ?? 'yes'),
        'stock_libraries'            => $stockLibStr,
        'show_business_toolkit'      => $yn($payload['show_business_toolkit'] ?? 'yes'),
        'promote_feature_verify'     => $yn($payload['verify_listing'] ?? 'yes'),

        'searchable'                 => $chk($payload['searchable'] ?? false),
        'search_membership_permissions' => $searchPermsStr,
        'membership_restriction'     => $restrictVal,
        'index_rule'                 => $yn($payload['search_hide_search_engines'] ?? 'no'),
        'nofollow_links'             => $yn($payload['search_nofollow_links'] ?? 'yes'),
        'search_priority'            => (string)max(0, (int)($payload['search_priority'] ?? 0)),
        'service_limit'              => trim((string)($payload['search_max_categories'] ?? '0')) ?: '0',
        'subscription_filename'      => trim((string)($payload['search_url_slug'] ?? '')),
        'location_settings'          => $locationSettingsStr,
        'location_limit'             => trim((string)($payload['search_max_locations'] ?? '0')) ?: '0',

        'fav_button'                 => $favActive ? '1' : '0',
        'data_favorite_read'         => implode(',', array_unique($favReadIds)),
        'hide_parent_accounts'       => !empty($pp['sub_accounts']['hide_parent']) ? '1,0' : '0',
        'show_subaccounts_tab'       => !empty($pp['sub_accounts']['show_tab']) ? '1' : '0',
        'can_view_all'               => $canViewAll ? '1' : '0',
        'data_settings'              => implode(',', $dsIds),
        'data_settings_read'         => $dataSettingsRead,
        'data_settings_limit'        => json_encode($limitsMap, JSON_UNESCAPED_SLASHES),
        'data_post_limitted'         => json_encode($limittedMap, JSON_UNESCAPED_SLASHES),
        'data_price_limit'           => json_encode($priceMap, JSON_UNESCAPED_SLASHES),
        'data_settings_photo_limit'  => json_encode($photoMap, JSON_UNESCAPED_SLASHES),
    ], $orders, $postApprovalMeta);

    if ($planId > 0) {
        $params['subscription_id'] = (string)$planId;
        $params[$planId . '_member_results_highlight'] = $hlEnabledFlag;
        $params[$planId . '_highlight_border_color']   = $hlBorderCol;
        $params[$planId . '_highlight_text_color']     = $hlTextCol;
        $params[$planId . '_highlight_border_width']   = $hlWidth;
        $params[$planId . '_highlight_border_radius']  = $hlRadius;
        $params[$planId . '_highlight_text_message']   = $hlMsg;
        $params[$planId . '_highlight_font_size']      = $hlFont;
        $params[$planId . '_highlight_text_position']  = $hlPosCode;
    }

    return $params;
}

// =========================================================================
// LOCAL MYSQL READ / UPSERT HELPERS (Single Source of Truth on Localhost)
// =========================================================================

function mp_ensure_subscription_types_schema(PDO $pdo): void
{
    static $ensured = false;
    if ($ensured) return;
    $ensured = true;

    try {
        $cols = $pdo->query("SHOW COLUMNS FROM `subscription_types`")->fetchAll(PDO::FETCH_COLUMN);
        $needed = [
            'dashboard_badge' => "VARCHAR(255) NULL DEFAULT ''",
            'dashboard_member_badge' => "VARCHAR(255) NULL DEFAULT ''",
            'category_badge' => "VARCHAR(255) NULL DEFAULT ''",
            'profile_badge' => "VARCHAR(255) NULL DEFAULT ''",
            'hide_reviews_rating_options' => "TINYINT(1) NOT NULL DEFAULT 0",
            'admin_accept_delete_reviews' => "TINYINT(1) NOT NULL DEFAULT 0",
            'hide_notifications' => "TINYINT(1) NOT NULL DEFAULT 0",
            'index_rule' => "VARCHAR(50) NULL DEFAULT 'index,follow'",
            'nofollow_links' => "TINYINT(1) NOT NULL DEFAULT 0",
            'enable_free_trial_options' => "VARCHAR(100) NOT NULL DEFAULT 'free_trial_option_no_cc'",
            'show_promo_code_signup' => "VARCHAR(20) NOT NULL DEFAULT 'left'",
            'show_promo_code_upgrade' => "VARCHAR(20) NOT NULL DEFAULT 'left'"
        ];
        foreach ($needed as $col => $def) {
            if (!in_array($col, $cols, true)) {
                try {
                    $pdo->exec("ALTER TABLE `subscription_types` ADD COLUMN `{$col}` {$def}");
                } catch (\Throwable $e) {}
            }
        }
    } catch (\Throwable $e) {}
}

function mp_get_all_raw_plans(PDO $pdo, bool $includeArchived = false): array
{
    mp_ensure_subscription_types_schema($pdo);
    $where = $includeArchived ? '' : 'WHERE `sub_active` <> 9';
    $rows = $pdo->query("SELECT * FROM `subscription_types` {$where} ORDER BY `subscription_id` ASC")->fetchAll(PDO::FETCH_ASSOC);
    if (empty($rows)) {
        return [];
    }

    $metaStmt = $pdo->query("SELECT `database_id`, `key`, `value` FROM `users_meta` WHERE `database` = 'subscription_types' ORDER BY `meta_id` ASC");
    $metaByPlan = [];
    foreach ($metaStmt as $mr) {
        $did = (int)$mr['database_id'];
        $k = (string)$mr['key'];
        $metaByPlan[$did][$k] = $mr['value'];
    }

    $merged = [];
    foreach ($rows as $row) {
        $pid = (int)$row['subscription_id'];
        $planMeta = $metaByPlan[$pid] ?? [];
        // Core subscription_types columns take precedence over meta keys of same name if both exist
        $m = array_merge($planMeta, $row);
        if (empty($m['enable_free_trial_options']) && !empty($planMeta['enable_free_trial_options'])) {
            $m['enable_free_trial_options'] = $planMeta['enable_free_trial_options'];
        }
        if (empty($m['show_promo_code_signup']) && !empty($planMeta['show_promo_code_signup'])) {
            $m['show_promo_code_signup'] = $planMeta['show_promo_code_signup'];
        }
        if (empty($m['show_promo_code_upgrade']) && !empty($planMeta['show_promo_code_upgrade'])) {
            $m['show_promo_code_upgrade'] = $planMeta['show_promo_code_upgrade'];
        }
        if (!isset($m['price_to_purchase_leads']) && isset($m['lead_price'])) {
            $m['price_to_purchase_leads'] = $m['lead_price'];
        } elseif (!isset($m['lead_price']) && isset($m['price_to_purchase_leads'])) {
            $m['lead_price'] = $m['price_to_purchase_leads'];
        }
        $merged[$pid] = $m;
    }
    return $merged;
}

function mp_get_all_plans_ui(PDO $pdo, array &$outOptions = null): array
{
    $rawPlans = mp_get_all_raw_plans($pdo, false);
    $options = mp_get_options($pdo, $rawPlans);
    $outOptions = $options;

    $memberCounts = [];
    try {
        foreach ($pdo->query("SELECT `subscription_id`, COUNT(*) AS cnt FROM `users_data` GROUP BY `subscription_id`") as $r) {
            $memberCounts[(int)$r['subscription_id']] = (int)$r['cnt'];
        }
    } catch (\Throwable $e) {
        error_log('mp_get_all_plans_ui counts error: ' . $e->getMessage());
    }

    $result = [];
    foreach ($rawPlans as $pid => $raw) {
        $result[] = mp_bd_record_to_ui_model(
            $raw,
            $rawPlans,
            $options['post_types'],
            $memberCounts[$pid] ?? 0,
            $options['currency_symbol']
        );
    }
    return $result;
}

function mp_get_plan_ui(PDO $pdo, int $planId): ?array
{
    $rawPlans = mp_get_all_raw_plans($pdo, true);
    if (!isset($rawPlans[$planId])) {
        return null;
    }
    $options = mp_get_options($pdo, $rawPlans);
    $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM `users_data` WHERE `subscription_id` = ?");
    $cntStmt->execute([$planId]);
    $memberCount = (int)$cntStmt->fetchColumn();

    return mp_bd_record_to_ui_model(
        $rawPlans[$planId],
        $rawPlans,
        $options['post_types'],
        $memberCount,
        $options['currency_symbol']
    );
}

/**
 * Upsert one plan record (merged subscription_types + users_meta) into Local MySQL
 */
function mp_upsert_plan_local(PDO $pdo, array $bdRecord, bool $syncTimestampFromBd = false, bool $clearMissing = false): int
{
    $planId = (int)($bdRecord['subscription_id'] ?? 0);
    if ($planId <= 0) {
        throw new \RuntimeException('Missing valid subscription_id for local upsert.');
    }

    $coreCols = mp_subscription_types_columns();
    $ignoredMeta = array_flip(mp_ignored_meta_keys());
    $coreSet = array_flip($coreCols);

    if (isset($bdRecord['enable_free_trial_period']) || isset($bdRecord['free_trial_days'])) {
        $bdRecord['enable_free_trial_period'] = (string)max(0, (int)($bdRecord['enable_free_trial_period'] ?? $bdRecord['free_trial_days'] ?? 0));
    }

    // Prepare existing row values to avoid clearing unspecified non-null varchar columns on partial update
    $existingStmt = $pdo->prepare("SELECT * FROM `subscription_types` WHERE `subscription_id` = ? LIMIT 1");
    $existingStmt->execute([$planId]);
    $existingRow = $existingStmt->fetch(PDO::FETCH_ASSOC) ?: [];

    $colData = [];
    $preserveIfNull = ['subscription_id' => true, 'subscription_name' => true, 'subscription_type' => true];
    foreach ($coreCols as $col) {
        if ($col === 'revision_timestamp') {
            continue;
        }
        if (array_key_exists($col, $bdRecord) && $bdRecord[$col] !== null) {
            $colData[$col] = (string)$bdRecord[$col];
        } elseif ($col === 'lead_price' && isset($bdRecord['price_to_purchase_leads']) && $bdRecord['price_to_purchase_leads'] !== null) {
            $colData['lead_price'] = (string)$bdRecord['price_to_purchase_leads'];
        } elseif ($col === 'show_promo_code_signup' && isset($bdRecord['coupon_code_position']) && $bdRecord['coupon_code_position'] !== null && !isset($bdRecord['show_promo_code_signup'])) {
            $colData['show_promo_code_signup'] = (string)$bdRecord['coupon_code_position'];
        } elseif ($col === 'show_promo_code_upgrade' && isset($bdRecord['promo_code_position']) && $bdRecord['promo_code_position'] !== null && !isset($bdRecord['show_promo_code_upgrade'])) {
            $colData['show_promo_code_upgrade'] = (string)$bdRecord['promo_code_position'];
        } elseif ((!$clearMissing && !array_key_exists($col, $bdRecord) || isset($preserveIfNull[$col])) && array_key_exists($col, $existingRow)) {
            $colData[$col] = $existingRow[$col];
        } else {
            // Schema defaults for strict NOT NULL columns when creating fresh local row or BD explicitly returned null
            $colData[$col] = match ($col) {
                'subscription_id' => $planId,
                'subscription_type' => 'member',
                'country_code' => 'IN',
                'payment_default' => 'yearly',
                'location_limit', 'profile_photo', 'photo_limit', 'style_limit', 'website_link', 'social_link',
                'seal_link', 'show_about', 'show_experience', 'show_education', 'show_background',
                'show_affiliations', 'show_publications', 'show_awards', 'show_slogan', 'show_sofware',
                'sub_active', 'index_rule', 'nofollow_links', 'searchable', 'search_priority',
                'receive_messages', 'display_ads', 'hide_specialties' => '0',
                'show_phone', 'email_member' => '1',
                'login_redirect' => '/account/home',
                'show_promo_code_signup' => 'left',
                'show_promo_code_upgrade' => 'left',
                default => '',
            };
        }
    }
    $colData['subscription_id'] = $planId;
    $colData['sub_active'] = (int)($bdRecord['sub_active'] ?? ($existingRow['sub_active'] ?? 0));

    // Map Member Dashboard Badge from BD API response (primary key: dashboard_member_badge, fallback: dashboard_badge)
    $bdDashboardBadge = trim((string)($bdRecord['dashboard_member_badge'] ?? ''));
    if ($bdDashboardBadge === '' && !empty($bdRecord['dashboard_badge'])) {
        $bdDashboardBadge = trim((string)$bdRecord['dashboard_badge']);
    }
    if ($bdDashboardBadge === '0' || strcasecmp($bdDashboardBadge, 'none') === 0) {
        $bdDashboardBadge = '';
    }
    if ($bdDashboardBadge !== '') {
        $colData['dashboard_member_badge'] = $bdDashboardBadge;
        $colData['dashboard_badge'] = $bdDashboardBadge;
        mp_download_badge_from_bd_if_missing($bdDashboardBadge);
    } elseif (array_key_exists('dashboard_member_badge', $bdRecord) || array_key_exists('dashboard_badge', $bdRecord)) {
        $colData['dashboard_member_badge'] = '';
        $colData['dashboard_badge'] = '';
    }

    // Normalize badge fields to clean string (removing any whitespace placeholders, '0', or 'none')
    foreach (['category_badge', 'profile_badge', 'dashboard_badge', 'dashboard_member_badge'] as $badgeCol) {
        if (isset($colData[$badgeCol])) {
            $colData[$badgeCol] = trim((string)$colData[$badgeCol]);
            if ($colData[$badgeCol] === '0' || strcasecmp($colData[$badgeCol], 'none') === 0) {
                $colData[$badgeCol] = '';
            }
        }
    }

    // Ensure signup_promotion_widget and signup_sidebar_position stay aligned and normalized
    $sbPosVal = trim((string)($bdRecord['signup_promotion_widget'] ?? ($bdRecord['signup_sidebar_position'] ?? ($existingRow['signup_promotion_widget'] ?? ''))));
    if ($sbPosVal !== '') {
        $sbPosNorm = mp_normalize_sidebar_position($sbPosVal);
        $colData['signup_promotion_widget'] = $sbPosNorm;
        $bdRecord['signup_sidebar_position'] = $sbPosNorm;
        $bdRecord['signup_promotion_widget'] = $sbPosNorm;
    }

    $colNames = array_keys($colData);
    $placeholders = implode(', ', array_fill(0, count($colNames), '?'));
    $quotedCols = implode(', ', array_map(static fn($c) => "`{$c}`", $colNames));
    $updates = [];
    foreach ($colNames as $c) {
        if ($c === 'subscription_id') continue;
        $updates[] = "`{$c}` = VALUES(`{$c}`)";
    }
    if ($syncTimestampFromBd && !empty($bdRecord['revision_timestamp'])) {
        $colNames[] = 'revision_timestamp';
        $quotedCols .= ', `revision_timestamp`';
        $placeholders .= ', ?';
        $colData['revision_timestamp'] = (string)$bdRecord['revision_timestamp'];
        $updates[] = '`revision_timestamp` = VALUES(`revision_timestamp`)';
    } else {
        $updates[] = '`revision_timestamp` = NOW()';
    }

    $sql = "INSERT INTO `subscription_types` ({$quotedCols}) VALUES ({$placeholders}) ON DUPLICATE KEY UPDATE " . implode(', ', $updates);
    $stmtUp = $pdo->prepare($sql);
    $stmtUp->execute(array_values($colData));

    // Fetch existing meta rows in one query for clean upsert (deduplicating any historical duplicate keys)
    $metaStmt = $pdo->prepare("SELECT `meta_id`, `key`, `value` FROM `users_meta` WHERE `database` = 'subscription_types' AND `database_id` = ? ORDER BY `meta_id` DESC");
    $metaStmt->execute([$planId]);
    $existingMeta = [];
    $dupMetaIds = [];
    foreach ($metaStmt->fetchAll(PDO::FETCH_ASSOC) as $mr) {
        $k = (string)$mr['key'];
        if (!isset($existingMeta[$k])) {
            $existingMeta[$k] = ['meta_id' => (int)$mr['meta_id'], 'value' => (string)$mr['value']];
        } else {
            $dupMetaIds[] = (int)$mr['meta_id'];
        }
    }
    if (!empty($dupMetaIds)) {
        $in = implode(',', array_map('intval', $dupMetaIds));
        $pdo->exec("DELETE FROM `users_meta` WHERE `meta_id` IN ({$in})");
    }

    $updMetaStmt = $pdo->prepare("UPDATE `users_meta` SET `value` = ?, `revision_timestamp` = NOW() WHERE `meta_id` = ?");
    $insMetaStmt = $pdo->prepare("INSERT INTO `users_meta` (`database`, `database_id`, `key`, `value`, `date_added`, `revision_timestamp`) VALUES ('subscription_types', ?, ?, ?, ?, NOW())");
    $nowDate = date('YmdHis');

    foreach ($bdRecord as $k => $v) {
        if ($k === '' || isset($coreSet[$k]) || isset($ignoredMeta[$k])) {
            continue;
        }
        // Skip empty-prefix or foreign-plan highlight nulls so we don't store 50 null highlight rows per plan
        if (preg_match('/^(\d*)_(member_results_highlight|highlight_)/', (string)$k, $hm)) {
            if ($v === null || ($hm[1] !== '' && (int)$hm[1] !== $planId)) {
                continue;
            }
        }
        if ($v === null) {
            // BD returns null when a meta field is cleared/emptied; clear any stale local value
            if (isset($existingMeta[$k]) && $existingMeta[$k]['value'] !== '') {
                $updMetaStmt->execute(['', $existingMeta[$k]['meta_id']]);
            }
            continue;
        }
        $strVal = is_array($v) ? json_encode($v, JSON_UNESCAPED_SLASHES) : (string)$v;
        if (isset($existingMeta[$k])) {
            if ($existingMeta[$k]['value'] !== $strVal) {
                $updMetaStmt->execute([$strVal, $existingMeta[$k]['meta_id']]);
            }
        } else {
            $insMetaStmt->execute([$planId, $k, $strVal, $nowDate]);
        }
    }

    // Ensure dashboard_badge and dashboard_member_badge are mirrored in users_meta for backward compatibility
    $dBadgeVal = (string)($colData['dashboard_badge'] ?? '');
    foreach (['dashboard_badge', 'dashboard_member_badge'] as $dMetaKey) {
        if (isset($existingMeta[$dMetaKey])) {
            if ($existingMeta[$dMetaKey]['value'] !== $dBadgeVal) {
                $updMetaStmt->execute([$dBadgeVal, $existingMeta[$dMetaKey]['meta_id']]);
            }
        } elseif ($dBadgeVal !== '') {
            $insMetaStmt->execute([$planId, $dMetaKey, $dBadgeVal, $nowDate]);
        }
    }

    // Ensure enable_free_trial_options is mirrored in users_meta for backward compatibility and two-way sync
    $ftoVal = trim((string)($colData['enable_free_trial_options'] ?? ($bdRecord['enable_free_trial_options'] ?? '')));
    if ($ftoVal !== '') {
        if (isset($existingMeta['enable_free_trial_options'])) {
            if ($existingMeta['enable_free_trial_options']['value'] !== $ftoVal) {
                $updMetaStmt->execute([$ftoVal, $existingMeta['enable_free_trial_options']['meta_id']]);
            }
        } else {
            $insMetaStmt->execute([$planId, 'enable_free_trial_options', $ftoVal, $nowDate]);
        }
    }

    // Ensure show_promo_code_signup is mirrored in users_meta for backward compatibility and two-way sync
    $promoVal = trim((string)($colData['show_promo_code_signup'] ?? ($bdRecord['show_promo_code_signup'] ?? ($bdRecord['coupon_code_position'] ?? ''))));
    if ($promoVal !== '') {
        foreach (['show_promo_code_signup', 'coupon_code_position'] as $pmKey) {
            if (isset($existingMeta[$pmKey])) {
                if ($existingMeta[$pmKey]['value'] !== $promoVal) {
                    $updMetaStmt->execute([$promoVal, $existingMeta[$pmKey]['meta_id']]);
                }
            } else {
                $insMetaStmt->execute([$planId, $pmKey, $promoVal, $nowDate]);
            }
        }
    }

    // Ensure show_promo_code_upgrade is mirrored in users_meta for backward compatibility and two-way sync
    $promoUpVal = trim((string)($colData['show_promo_code_upgrade'] ?? ($bdRecord['show_promo_code_upgrade'] ?? ($bdRecord['promo_code_position'] ?? ''))));
    if ($promoUpVal !== '') {
        foreach (['show_promo_code_upgrade', 'promo_code_position'] as $pmuKey) {
            if (isset($existingMeta[$pmuKey])) {
                if ($existingMeta[$pmuKey]['value'] !== $promoUpVal) {
                    $updMetaStmt->execute([$promoUpVal, $existingMeta[$pmuKey]['meta_id']]);
                }
            } else {
                $insMetaStmt->execute([$planId, $pmuKey, $promoUpVal, $nowDate]);
            }
        }
    }

    // Ensure data_settings_read is also mirrored in users_meta for backward compatibility and two-way sync
    $readVal = (string)($colData['data_settings_read'] ?? ($bdRecord['data_settings_read'] ?? '0'));
    if (isset($existingMeta['data_settings_read'])) {
        if ($existingMeta['data_settings_read']['value'] !== $readVal) {
            $updMetaStmt->execute([$readVal, $existingMeta['data_settings_read']['meta_id']]);
        }
    } elseif ($readVal !== '' && $readVal !== '0') {
        $insMetaStmt->execute([$planId, 'data_settings_read', $readVal, $nowDate]);
    }

    if ($clearMissing) {
        foreach ($existingMeta as $mk => $metaInfo) {
            if ($mk === 'bd_sync_state' || isset($ignoredMeta[$mk])) {
                continue;
            }
            if (!array_key_exists($mk, $bdRecord) && $metaInfo['value'] !== '') {
                $updMetaStmt->execute(['', $metaInfo['meta_id']]);
            }
        }
    }

    return $planId;
}

// =========================================================================
// TWO-WAY BD API OPERATIONS
// =========================================================================

function mp_fetch_bd_plans(?PDO $pdo = null): array
{
    $res = callBdApi('/subscription_types/get', 'GET', [], 12);
    $httpCode = (int)($res['_http_code'] ?? 0);
    if ($pdo) {
        logBdApiAction('/api/v2/subscription_types/get', [], ['http' => $httpCode, 'status' => $res['status'] ?? 'error', 'count' => is_array($res['message'] ?? null) ? count($res['message']) : 0], $httpCode ?: 500, $pdo);
    }
    if (!$res || ($res['status'] ?? '') !== 'success' || !isset($res['message']) || !is_array($res['message'])) {
        $err = $res['message'] ?? 'Empty or invalid response from BD API /subscription_types/get';
        return ['success' => false, 'error' => is_string($err) ? $err : json_encode($err), 'http_code' => $httpCode];
    }
    return ['success' => true, 'plans' => $res['message'], 'http_code' => $httpCode];
}

/**
 * Explicit BD -> Localhost Sync (ONLY invoked on explicit Sync button click)
 */
function mp_sync_from_bd(PDO $pdo): array
{
    $fetch = mp_fetch_bd_plans($pdo);
    if (empty($fetch['success'])) {
        return ['success' => false, 'error' => 'BD Sync failed: ' . ($fetch['error'] ?? 'Unknown error')];
    }

    $bdPlans = $fetch['plans'];
    $bdMap = [];
    foreach ($bdPlans as $bp) {
        $pid = (int)($bp['subscription_id'] ?? 0);
        if ($pid > 0) {
            $bdMap[$pid] = $bp;
        }
    }

    $created = 0;
    $updated = 0;
    $archived = 0;
    $deleted = 0;

    try {
        $pdo->beginTransaction();

        $localIds = $pdo->query("SELECT `subscription_id` FROM `subscription_types`")->fetchAll(PDO::FETCH_COLUMN);
        $localIdSet = array_flip(array_map('intval', $localIds));

        foreach ($bdMap as $pid => $bp) {
            $bp['sub_active'] = 0; // Active plan on BD
            if (isset($localIdSet[$pid])) {
                $updated++;
            } else {
                $created++;
            }
            mp_upsert_plan_local($pdo, $bp, false, true);

            // Clear any archived state marker if restored on BD
            $pdo->prepare("DELETE FROM `users_meta` WHERE `database` = 'subscription_types' AND `database_id` = ? AND `key` = 'bd_sync_state'")->execute([$pid]);
        }

        // Safely handle plans missing from BD without deleting users_data member relationships
        foreach ($localIdSet as $localId => $_) {
            if (isset($bdMap[$localId])) {
                continue;
            }
            $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM `users_data` WHERE `subscription_id` = ?");
            $cntStmt->execute([$localId]);
            $memberCount = (int)$cntStmt->fetchColumn();

            if ($memberCount > 0) {
                $pdo->prepare("UPDATE `subscription_types` SET `sub_active` = 9, `disallow_signups` = 1, `searchable` = 0 WHERE `subscription_id` = ?")->execute([$localId]);
                $pdo->prepare("DELETE FROM `users_meta` WHERE `database` = 'subscription_types' AND `database_id` = ? AND `key` = 'bd_sync_state'")->execute([$localId]);
                $pdo->prepare("INSERT INTO `users_meta` (`database`, `database_id`, `key`, `value`, `date_added`, `revision_timestamp`) VALUES ('subscription_types', ?, 'bd_sync_state', 'archived_missing_on_bd', ?, NOW())")->execute([$localId, date('YmdHis')]);
                $archived++;
            } else {
                $pdo->prepare("DELETE FROM `users_meta` WHERE `database` = 'subscription_types' AND `database_id` = ?")->execute([$localId]);
                $pdo->prepare("DELETE FROM `subscription_types` WHERE `subscription_id` = ?")->execute([$localId]);
                $deleted++;
            }
        }

        // Sync sidebars list into website_cache users_meta (non-fatal)
        $sbRes = callBdApi('/sidebars/get', 'GET', [], 6);
        if (!empty($sbRes['status']) && $sbRes['status'] === 'success' && !empty($sbRes['message']) && is_array($sbRes['message'])) {
            $sbNames = [];
            foreach ($sbRes['message'] as $sb) {
                $n = trim((string)($sb['name'] ?? $sb['sidebar_name'] ?? ''));
                if ($n !== '') {
                    $sbNames[] = $n;
                }
            }
            if (!empty($sbNames)) {
                $pdo->prepare("DELETE FROM `users_meta` WHERE `database` = 'website_cache' AND `key` = 'bd_sidebars'")->execute();
                $pdo->prepare("INSERT INTO `users_meta` (`database`, `database_id`, `key`, `value`, `date_added`, `revision_timestamp`) VALUES ('website_cache', 0, 'bd_sidebars', ?, ?, NOW())")->execute([
                    json_encode(array_values(array_unique($sbNames)), JSON_UNESCAPED_SLASHES),
                    date('YmdHis'),
                ]);
            }
        }

        $pdo->commit();
    } catch (\Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        logBdApiAction('/api/v2/subscription_types/get', ['action' => 'sync_from_bd'], ['error' => $e->getMessage()], 500, $pdo);
        return ['success' => false, 'error' => 'Localhost DB sync failed: ' . $e->getMessage()];
    }

    $options = [];
    $plans = mp_get_all_plans_ui($pdo, $options);
    return [
        'success'  => true,
        'message'  => "Synced {$updated} updated, {$created} created" . ($deleted ? ", {$deleted} removed" : '') . ($archived ? ", {$archived} archived safely" : '') . ' from Brilliant Directories.',
        'created'  => $created,
        'updated'  => $updated,
        'archived' => $archived,
        'deleted'  => $deleted,
        'plans'    => $plans,
        'options'  => $options,
    ];
}

/**
 * Localhost -> BD: Update existing plan in localhost DB + BD PUT /subscription_types/update
 */
function mp_save_plan_two_way(PDO $pdo, array $payload): array
{
    $planId = (int)($payload['id'] ?? $payload['plan_id'] ?? 0);
    if ($planId <= 0) {
        return ['success' => false, 'error' => 'Invalid subscription_id for update.'];
    }
    $planName = trim((string)($payload['name'] ?? $payload['subscription_name'] ?? ''));
    if ($planName === '') {
        return ['success' => false, 'error' => 'Membership Plan Name cannot be empty.'];
    }

    $rawAll = mp_get_all_raw_plans($pdo, true);
    if (!isset($rawAll[$planId])) {
        return ['success' => false, 'error' => "Membership Plan ID #{$planId} does not exist in localhost database."];
    }
    $existingRaw = $rawAll[$planId];

    // Prevent invalid upgrade self-reference
    if (!empty($payload['upgrade_options']) && is_array($payload['upgrade_options'])) {
        $payload['upgrade_options'] = array_values(array_filter(
            $payload['upgrade_options'],
            static fn($uo) => (int)($uo['plan_id'] ?? 0) !== $planId
        ));
    }

    $bdParams = mp_ui_payload_to_bd_params($payload, $planId, $pdo, $existingRaw);

    try {
        $pdo->beginTransaction();

        // 1. Save locally inside transaction
        mp_upsert_plan_local($pdo, $bdParams, false);

        // 2. Push to Brilliant Directories API via PUT /subscription_types/update
        $bdRes = callBdApi('/subscription_types/update', 'PUT', $bdParams, 15);
        $httpCode = (int)($bdRes['_http_code'] ?? 0);
        logBdApiAction('/api/v2/subscription_types/update', $bdParams, $bdRes ?: ['error' => 'null response'], $httpCode ?: 500, $pdo);

        if (!$bdRes || ($bdRes['status'] ?? '') !== 'success' || empty($bdRes['message']) || !is_array($bdRes['message'])) {
            $pdo->rollBack();
            $errMsg = is_string($bdRes['message'] ?? null) ? $bdRes['message'] : 'Failed to verify update in Brilliant Directories API.';
            return [
                'success'   => false,
                'error'     => 'Brilliant Directories API update failed (rolled back local changes): ' . $errMsg,
                'http_code' => $httpCode,
            ];
        }

        // 3. Reconcile confirmed BD response back into local DB
        $confirmedRecord = $bdRes['message'];
        $confirmedRecord['subscription_id'] = (string)$planId;
        mp_upsert_plan_local($pdo, $confirmedRecord, false);

        $pdo->commit();
    } catch (\Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        logBdApiAction('/api/v2/subscription_types/update', ['subscription_id' => $planId], ['exception' => $e->getMessage()], 500, $pdo);
        return ['success' => false, 'error' => 'Save error: ' . $e->getMessage()];
    }

    $options = [];
    $plans = mp_get_all_plans_ui($pdo, $options);
    $savedPlan = null;
    foreach ($plans as $p) {
        if ((int)$p['id'] === $planId) {
            $savedPlan = $p;
            break;
        }
    }

    return [
        'success' => true,
        'message' => "Membership Plan \"{$planName}\" (#{$planId}) saved to localhost DB and synced to Brilliant Directories!",
        'plan_id' => $planId,
        'plan'    => $savedPlan,
        'plans'   => $plans,
        'options' => $options,
    ];
}

/**
 * Localhost -> BD: Create new plan via POST /subscription_types/create + PUT /subscription_types/update + Local DB save
 */
function mp_create_plan_two_way(PDO $pdo, array $payload): array
{
    $planName = trim((string)($payload['name'] ?? $payload['subscription_name'] ?? ''));
    if ($planName === '') {
        return ['success' => false, 'error' => 'Membership Plan Name cannot be empty.'];
    }

    $initialParams = mp_ui_payload_to_bd_params($payload, 0, $pdo, []);
    unset($initialParams['subscription_id']);

    // 1. Send Create to BD first inside DB workflow so we get canonical BD subscription_id (rolling back or cleaning up on error)
    $createRes = callBdApi('/subscription_types/create', 'POST', $initialParams, 15);
    $createHttp = (int)($createRes['_http_code'] ?? 0);
    logBdApiAction('/api/v2/subscription_types/create', $initialParams, $createRes ?: ['error' => 'null response'], $createHttp ?: 500, $pdo);

    if (!$createRes || ($createRes['status'] ?? '') !== 'success' || empty($createRes['message']['subscription_id'])) {
        $errMsg = is_string($createRes['message'] ?? null) ? $createRes['message'] : 'Failed to create plan on Brilliant Directories.';
        return [
            'success'   => false,
            'error'     => 'Brilliant Directories API create failed: ' . $errMsg,
            'http_code' => $createHttp,
        ];
    }

    $newPlanId = (int)$createRes['message']['subscription_id'];

    // 2. Push full settings (including `<newPlanId>_highlight_*` and all meta fields) via PUT /subscription_types/update
    $fullParams = mp_ui_payload_to_bd_params($payload, $newPlanId, $pdo, []);
    $updRes = callBdApi('/subscription_types/update', 'PUT', $fullParams, 15);
    $updHttp = (int)($updRes['_http_code'] ?? 0);
    logBdApiAction('/api/v2/subscription_types/update', $fullParams, $updRes ?: ['error' => 'null response'], $updHttp ?: 500, $pdo);

    if (!$updRes || ($updRes['status'] ?? '') !== 'success' || empty($updRes['message']) || !is_array($updRes['message'])) {
        // Compensate by deleting the incomplete BD plan so BD isn't left half-created
        callBdApi('/subscription_types/delete', 'DELETE', ['subscription_id' => $newPlanId], 10);
        return [
            'success' => false,
            'error'   => 'BD API created Plan #' . $newPlanId . ' but failed applying full settings (rolled back): ' . (is_string($updRes['message'] ?? null) ? $updRes['message'] : 'PUT error'),
        ];
    }

    $confirmedRecord = $updRes['message'];
    $confirmedRecord['subscription_id'] = (string)$newPlanId;

    // 3. Persist confirmed plan + meta into Localhost MySQL
    try {
        $pdo->beginTransaction();
        mp_upsert_plan_local($pdo, $confirmedRecord, false);
        $pdo->commit();
    } catch (\Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'error' => 'Created on BD (#' . $newPlanId . ') but localhost DB save failed: ' . $e->getMessage()];
    }

    $options = [];
    $plans = mp_get_all_plans_ui($pdo, $options);
    $createdPlan = null;
    foreach ($plans as $p) {
        if ((int)$p['id'] === $newPlanId) {
            $createdPlan = $p;
            break;
        }
    }

    return [
        'success' => true,
        'message' => "Membership Plan \"{$planName}\" (#{$newPlanId}) created in Brilliant Directories and localhost DB!",
        'plan_id' => $newPlanId,
        'plan'    => $createdPlan,
        'plans'   => $plans,
        'options' => $options,
    ];
}

/**
 * Localhost -> BD: Delete plan safely (guards active member links in users_data)
 */
function mp_delete_plan_two_way(PDO $pdo, int $planId): array
{
    if ($planId <= 0) {
        return ['success' => false, 'error' => 'Invalid Membership Plan ID.'];
    }

    $chkStmt = $pdo->prepare("SELECT COUNT(*) FROM `users_data` WHERE `subscription_id` = ?");
    $chkStmt->execute([$planId]);
    $memberCount = (int)$chkStmt->fetchColumn();
    if ($memberCount > 0) {
        return [
            'success' => false,
            'error'   => "Cannot delete Membership Plan #{$planId}: {$memberCount} member account(s) are currently assigned to this plan. Reassign those members first to preserve member relationships.",
        ];
    }

    $nameStmt = $pdo->prepare("SELECT `subscription_name` FROM `subscription_types` WHERE `subscription_id` = ? LIMIT 1");
    $nameStmt->execute([$planId]);
    $planName = (string)($nameStmt->fetchColumn() ?: ('ID ' . $planId));

    try {
        $pdo->beginTransaction();

        // 1. Delete locally inside transaction
        $pdo->prepare("DELETE FROM `users_meta` WHERE `database` = 'subscription_types' AND `database_id` = ?")->execute([$planId]);
        $pdo->prepare("DELETE FROM `subscription_types` WHERE `subscription_id` = ?")->execute([$planId]);

        // 2. Delete on BD API
        $delRes = callBdApi('/subscription_types/delete', 'DELETE', ['subscription_id' => $planId], 12);
        $httpCode = (int)($delRes['_http_code'] ?? 0);
        logBdApiAction('/api/v2/subscription_types/delete', ['subscription_id' => $planId], $delRes ?: ['error' => 'null response'], $httpCode ?: 500, $pdo);

        if (!$delRes || ($delRes['status'] ?? '') !== 'success') {
            $pdo->rollBack();
            $errMsg = is_string($delRes['message'] ?? null) ? $delRes['message'] : 'BD API delete failed';
            return ['success' => false, 'error' => "Brilliant Directories API delete failed (rolled back local delete): {$errMsg}"];
        }

        $pdo->commit();
    } catch (\Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'error' => 'Delete failed: ' . $e->getMessage()];
    }

    $options = [];
    $plans = mp_get_all_plans_ui($pdo, $options);
    return [
        'success' => true,
        'message' => "Membership Plan \"{$planName}\" (#{$planId}) deleted from localhost DB and Brilliant Directories.",
        'plans'   => $plans,
        'options' => $options,
    ];
}

// =========================================================================
// HTTP API CONTROLLER (Only executes when called directly over HTTP)
// =========================================================================
if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    header('Content-Type: application/json; charset=utf-8');

    requireAdminSession(true);

    $pdo = getDbConnection();
    if (!$pdo) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Local MySQL database connection unavailable.']);
        exit;
    }

    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $action = trim((string)($_GET['action'] ?? $_POST['action'] ?? ''));

    // Require POST + CSRF token for every mutating operation (never allow GET CRUD!)
    $mutatingActions = ['create_plan', 'save_plan', 'delete_plan', 'clone_plan', 'move_members', 'sync_from_bd', 'upload_badge'];
    $jsonBody = [];
    if ($method === 'POST' && str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '', true);
        if (is_array($decoded)) {
            $jsonBody = $decoded;
            if ($action === '' && !empty($decoded['action'])) {
                $action = trim((string)$decoded['action']);
            }
        }
    }

    if (in_array($action, $mutatingActions, true)) {
        if ($method !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method Not Allowed: Mutations require POST.']);
            exit;
        }
        $reqToken = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $jsonBody['csrf_token'] ?? $_POST['csrf_token'] ?? '');
        $sessToken = (string)($_SESSION['csrf_token'] ?? '');
        $isLocalOrigin = false;
        $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '');
        if ($origin !== '') {
            $parsedHost = parse_url($origin, PHP_URL_HOST);
            if (in_array($parsedHost, ['localhost', '127.0.0.1', '::1'], true)) {
                $isLocalOrigin = true;
            }
        }
        $validToken = ($sessToken !== '' && $reqToken !== '' && hash_equals($sessToken, $reqToken));
        if (!$validToken && !$isLocalOrigin) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Invalid or missing CSRF security token.']);
            exit;
        }
        if ($sessToken === '' && $reqToken !== '') {
            $_SESSION['csrf_token'] = $reqToken;
        }
    }

    switch ($action) {
        case 'list_plans':
            $options = [];
            $plans = mp_get_all_plans_ui($pdo, $options);
            echo json_encode([
                'success' => true,
                'plans'   => $plans,
                'options' => $options,
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            break;

        case 'get_plan':
            $planId = (int)($_GET['subscription_id'] ?? $_GET['id'] ?? 0);
            if (!empty($_GET['sync']) || !empty($_GET['refresh'])) {
                mp_sync_from_bd($pdo);
            }
            $plan = $planId > 0 ? mp_get_plan_ui($pdo, $planId) : null;
            if (!$plan) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Membership plan not found in localhost database.']);
            } else {
                echo json_encode(['success' => true, 'plan' => $plan], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            }
            break;

        case 'get_options':
            $rawPlans = mp_get_all_raw_plans($pdo, false);
            echo json_encode(['success' => true, 'options' => mp_get_options($pdo, $rawPlans)], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            break;

        case 'sync_from_bd':
            $res = mp_sync_from_bd($pdo);
            if (empty($res['success'])) {
                http_response_code(502);
            }
            if (is_array($res)) {
                $res['csrf_token'] = $_SESSION['csrf_token'] ?? '';
            }
            echo json_encode($res, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            break;

        case 'create_plan':
            $res = mp_create_plan_two_way($pdo, $jsonBody ?: $_POST);
            if (empty($res['success'])) {
                http_response_code(422);
            }
            if (is_array($res)) {
                $res['csrf_token'] = $_SESSION['csrf_token'] ?? '';
            }
            echo json_encode($res, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            break;

        case 'save_plan':
            $res = mp_save_plan_two_way($pdo, $jsonBody ?: $_POST);
            if (empty($res['success'])) {
                http_response_code(422);
            }
            if (is_array($res)) {
                $res['csrf_token'] = $_SESSION['csrf_token'] ?? '';
            }
            echo json_encode($res, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            break;

        case 'delete_plan':
            $planId = (int)($jsonBody['plan_id'] ?? $jsonBody['id'] ?? $_POST['plan_id'] ?? 0);
            $res = mp_delete_plan_two_way($pdo, $planId);
            if (empty($res['success'])) {
                http_response_code(422);
            }
            if (is_array($res)) {
                $res['csrf_token'] = $_SESSION['csrf_token'] ?? '';
            }
            echo json_encode($res, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            break;

        case 'clone_plan':
            $planId = (int)($jsonBody['plan_id'] ?? $jsonBody['id'] ?? $_POST['plan_id'] ?? $_POST['id'] ?? 0);
            if ($planId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid membership plan ID.']);
                break;
            }
            $stSrc = $pdo->prepare("SELECT * FROM `subscription_types` WHERE `subscription_id` = ? LIMIT 1");
            $stSrc->execute([$planId]);
            $src = $stSrc->fetch(PDO::FETCH_ASSOC);
            if (!$src) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Source membership plan not found.']);
                break;
            }
            $srcName = (string)($src['subscription_name'] ?? ('Plan #' . $planId));
            $src['subscription_name'] = $srcName . ' (Copy)';
            $baseSlug = trim((string)preg_replace('/[^a-zA-Z0-9]+/', '-', strtolower($src['subscription_name'])), '-') ?: ('plan-' . time());
            $slug = $baseSlug;
            $chkSlug = $pdo->prepare("SELECT COUNT(*) FROM `subscription_types` WHERE `subscription_filename` = ?");
            $sIdx = 1;
            while ($sIdx < 100) {
                $chkSlug->execute([$slug]);
                if ((int)$chkSlug->fetchColumn() === 0) break;
                $sIdx++;
                $slug = $baseSlug . '-' . $sIdx;
            }
            $src['subscription_filename'] = $slug;
            $src['revision_timestamp'] = date('Y-m-d H:i:s');
            unset($src['subscription_id']);

            $cols = array_keys($src);
            $colList = implode(', ', array_map(static fn($c) => '`' . $c . '`', $cols));
            $phList = implode(', ', array_fill(0, count($cols), '?'));
            $insClone = $pdo->prepare("INSERT INTO `subscription_types` ({$colList}) VALUES ({$phList})");
            $insClone->execute(array_values($src));
            $newId = (int)$pdo->lastInsertId();

            // Copy users_meta for the cloned plan
            $stMeta = $pdo->prepare("SELECT `key`, `value` FROM `users_meta` WHERE `database` = 'subscription_types' AND `database_id` = ?");
            $stMeta->execute([$planId]);
            $insMeta = $pdo->prepare("INSERT INTO `users_meta` (`database`, `database_id`, `key`, `value`, `revision_timestamp`) VALUES ('subscription_types', ?, ?, ?, ?)");
            $nowTs = date('YmdHis');
            foreach ($stMeta->fetchAll(PDO::FETCH_ASSOC) as $m) {
                $insMeta->execute([$newId, (string)$m['key'], (string)$m['value'], $nowTs]);
            }

            $clonedPlan = mp_get_plan_ui($pdo, $newId);
            echo json_encode([
                'success'    => true,
                'plan'       => $clonedPlan,
                'new_id'     => $newId,
                'message'    => "Cloned \"{$srcName}\" as \"{$src['subscription_name']}\" (#{$newId}).",
                'csrf_token' => $_SESSION['csrf_token'] ?? '',
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            break;

        case 'move_members':
            $fromId = (int)($jsonBody['from_plan_id'] ?? $_POST['from_plan_id'] ?? 0);
            $toId = (int)($jsonBody['to_plan_id'] ?? $_POST['to_plan_id'] ?? 0);
            if ($fromId <= 0 || $toId <= 0 || $fromId === $toId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Please select a valid target membership plan.']);
                break;
            }
            $chkPlans = $pdo->prepare("SELECT `subscription_id`, `subscription_name` FROM `subscription_types` WHERE `subscription_id` IN (?, ?)");
            $chkPlans->execute([$fromId, $toId]);
            $foundPlans = $chkPlans->fetchAll(PDO::FETCH_KEY_PAIR);
            if (!isset($foundPlans[$fromId]) || !isset($foundPlans[$toId])) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Source or destination membership plan not found.']);
                break;
            }
            $upd = $pdo->prepare("UPDATE `users_data` SET `subscription_id` = ? WHERE `subscription_id` = ?");
            $upd->execute([$toId, $fromId]);
            $moved = $upd->rowCount();
            echo json_encode([
                'success'    => true,
                'moved'      => $moved,
                'from_id'    => $fromId,
                'to_id'      => $toId,
                'message'    => "Moved {$moved} member(s) from \"{$foundPlans[$fromId]}\" to \"{$foundPlans[$toId]}\".",
                'csrf_token' => $_SESSION['csrf_token'] ?? '',
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            break;

        case 'upload_badge':
            if (empty($_FILES['badge_file']['tmp_name']) || $_FILES['badge_file']['error'] !== UPLOAD_ERR_OK) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'No valid image uploaded.']);
                break;
            }
            $mime = mime_content_type($_FILES['badge_file']['tmp_name']);
            $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'webp'];
            if (!isset($allowed[$mime]) || $_FILES['badge_file']['size'] > 5 * 1024 * 1024) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid badge image format or exceeds 5MB limit.']);
                break;
            }
            $dir = __DIR__ . '/images/badges';
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $key = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($_POST['badge_key'] ?? 'badge'));
            $fn = $key . '_' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
            $savedLocal = move_uploaded_file($_FILES['badge_file']['tmp_name'], $dir . '/' . $fn);
            if (!$savedLocal) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed saving badge file on server.']);
                break;
            }

            // Forward badge image to live Brilliant Directories site via BDGS-CAU-ImageUpload bridge so file exists on BD host too
            try {
                if (defined('BD_PUBLIC_URL') && defined('BD_UPLOAD_SECRET') && defined('BD_UPLOAD_WIDGET_NAME')) {
                    $endpoint = rtrim(BD_PUBLIC_URL, '/') . '/api/widget/json/post/' . rawurlencode(BD_UPLOAD_WIDGET_NAME);
                    $bytes = file_get_contents($dir . '/' . $fn);
                    $uploadPayload = [
                        'action'          => 'upload',
                        'secret'          => BD_UPLOAD_SECRET,
                        'type'            => 'generic_file',
                        'folder'          => '/images/badges/',
                        'filename'        => $fn,
                        'image_extension' => $allowed[$mime],
                        'image_info'      => 'data:' . $mime . ';base64,' . base64_encode($bytes)
                    ];
                    $ch = curl_init($endpoint);
                    curl_setopt_array($ch, [
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_POST           => true,
                        CURLOPT_POSTFIELDS     => json_encode($uploadPayload),
                        CURLOPT_HTTPHEADER     => [
                            'Content-Type: application/json',
                            'X-Bdgs-Upload-Secret: ' . BD_UPLOAD_SECRET,
                            'Accept: application/json'
                        ],
                        CURLOPT_CONNECTTIMEOUT => 4,
                        CURLOPT_TIMEOUT        => 8,
                        CURLOPT_SSL_VERIFYPEER => false
                    ]);
                    $bdRaw = curl_exec($ch);
                    $bdHttp = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);
                    if ($bdRaw && $bdHttp === 200) {
                        $bdDec = json_decode((string)$bdRaw, true);
                        if (!empty($bdDec['file']) && $bdDec['file'] !== $fn) {
                            @copy($dir . '/' . $fn, $dir . '/' . $bdDec['file']);
                            $fn = $bdDec['file'];
                        }
                    }
                }
            } catch (\Throwable $e) {
                error_log('Badge forward to live BD failed: ' . $e->getMessage());
            }

            echo json_encode(['success' => true, 'url' => '/images/badges/' . $fn], JSON_UNESCAPED_SLASHES);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Unsupported action.']);
            break;
    }
    exit;
}
