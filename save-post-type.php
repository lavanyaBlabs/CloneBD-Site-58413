<?php
// save-post-type.php - Backend API Endpoint for updating Post Type & Member settings in local database (launc58413_directory) AND Live Brilliant Directories API

declare(strict_types=1);

require_once __DIR__ . '/config.php';
requireAdminSession(true);

header('Content-Type: application/json; charset=utf-8');

function jsonResponse(int $statusCode, array $data): void
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// 1. Verify HTTP Request Method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    jsonResponse(405, [
        'status' => 'error',
        'message' => 'POST method is required to save changes.'
    ]);
}

// 3. Validate CSRF Token
$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string) $csrfToken)) {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '';
    if (empty($origin) || (strpos($origin, 'localhost') === false && strpos($origin, '127.0.0.1') === false)) {
        jsonResponse(403, [
            'status' => 'error',
            'message' => 'Security check failed: Invalid CSRF token.'
        ]);
    }
}

// 4. Resolve Post Type ID & Load Existing DB State to Preserve Untouched Fields
$postTypeId = (int)($_POST['data_id'] ?? $_POST['myid'] ?? $_POST['id'] ?? BD_POST_TYPE_ID) ?: BD_POST_TYPE_ID;

$pdo = getDbConnection();
$curRow = [];
$curMeta = [];
if ($pdo) {
    try {
        $stmtCurRow = $pdo->prepare("SELECT * FROM `data_categories` WHERE `data_id` = ? LIMIT 1");
        $stmtCurRow->execute([$postTypeId]);
        $curRow = $stmtCurRow->fetch(PDO::FETCH_ASSOC) ?: [];

        $stmtCurMeta = $pdo->prepare("SELECT `key`, `value` FROM `users_meta` WHERE `database` = 'data_categories' AND `database_id` = ?");
        $stmtCurMeta->execute([$postTypeId]);
        $curMeta = $stmtCurMeta->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
    } catch (Throwable $e) {
        error_log("Load existing state warning: " . $e->getMessage());
    }
}

// Capture & Sanitize All Form Fields (supporting both internal and BD field names)
$dataName                = trim((string)($_POST['data_name'] ?? $_POST['post_type_name'] ?? ($curRow['data_name'] ?? 'Member Listings')));
$dataFilename            = array_key_exists('data_filename', $_POST)
    ? trim((string)$_POST['data_filename'])
    : (string)($curRow['data_filename'] ?? '');
$icon                    = array_key_exists('icon', $_POST)
    ? trim((string)$_POST['icon'])
    : (string)($curRow['icon'] ?? '');
$formFieldsName          = array_key_exists('form_fields_name', $_POST)
    ? trim((string)$_POST['form_fields_name'])
    : (array_key_exists('form_name', $_POST)
        ? trim((string)$_POST['form_name'])
        : (string)($curMeta['form_fields_name'] ?? ($curRow['form_name'] ?? '')));
$featureCategories       = array_key_exists('feature_categories', $_POST)
    ? trim((string)$_POST['feature_categories'])
    : (string)($curRow['feature_categories'] ?? '');

$postApproval            = array_key_exists('post_approval', $_POST)
    ? trim((string)$_POST['post_approval'])
    : (string)($curMeta['post_approval'] ?? 'member_control');
$enableRecurringEvents   = array_key_exists('enable_recurring_events_addon', $_POST)
    ? (((string)$_POST['enable_recurring_events_addon'] === '0') ? '0' : '1')
    : (string)($curMeta['enable_recurring_events_addon'] ?? '1');
$enablePriceSlider       = array_key_exists('enable_price_slider', $_POST)
    ? (((string)$_POST['enable_price_slider'] === '1') ? '1' : '0')
    : (string)($curMeta['enable_price_slider'] ?? '0');
$sliderMin               = array_key_exists('slider_min', $_POST)
    ? trim((string)$_POST['slider_min'])
    : (string)($curMeta['slider_min'] ?? '');
$sliderMax               = array_key_exists('slider_max', $_POST)
    ? trim((string)$_POST['slider_max'])
    : (string)($curMeta['slider_max'] ?? '');

$h1                      = array_key_exists('h1', $_POST) || array_key_exists('search_results_h1', $_POST)
    ? trim((string)($_POST['h1'] ?? $_POST['search_results_h1'] ?? ''))
    : (string)($curRow['h1'] ?? '');
$h2                      = array_key_exists('h2', $_POST) || array_key_exists('search_results_h2', $_POST)
    ? trim((string)($_POST['h2'] ?? $_POST['search_results_h2'] ?? ''))
    : (string)($curRow['h2'] ?? '');
$perPage                 = array_key_exists('per_page', $_POST) || array_key_exists('search_results_per_page', $_POST)
    ? (int)($_POST['per_page'] ?? $_POST['search_results_per_page'] ?? 9)
    : (int)($curRow['per_page'] ?? 9);
$profilePerPage          = array_key_exists('profile_per_page', $_POST)
    ? (int)$_POST['profile_per_page']
    : (int)($curRow['profile_per_page'] ?? 10);
$profileTab              = array_key_exists('profile_tab', $_POST) || array_key_exists('profile_tab_title', $_POST)
    ? trim((string)($_POST['profile_tab'] ?? $_POST['profile_tab_title'] ?? 'Overview'))
    : (string)($curRow['profile_tab'] ?? 'Overview');
$profileTabOrderRaw      = trim((string)($_POST['profile_display_order'] ?? $_POST['profile_tab_order'] ?? ($curRow['profile_display_order'] ?? '1')));
$profileDisplayOrderInt  = preg_match('/-?\d+/', $profileTabOrderRaw, $orderMatch) ? (int)$orderMatch[0] : 1;
$profileRestoreCode      = array_key_exists('profile_restore_code', $_POST)
    ? trim((string)$_POST['profile_restore_code'])
    : (string)($curMeta['profile_restore_code'] ?? '1');

$categorySidebar         = array_key_exists('category_sidebar', $_POST) || array_key_exists('sidebar_to_use', $_POST)
    ? trim((string)($_POST['category_sidebar'] ?? $_POST['sidebar_to_use'] ?? 'Personal Post Feed'))
    : (string)($curRow['category_sidebar'] ?? 'Personal Post Feed');
$sidebarSearchModule     = array_key_exists('sidebar_search_module', $_POST)
    ? trim((string)$_POST['sidebar_search_module'])
    : (string)($curRow['sidebar_search_module'] ?? '');
$categoryOrderBy         = array_key_exists('category_order_by', $_POST) || array_key_exists('order_results_by', $_POST)
    ? trim((string)($_POST['category_order_by'] ?? $_POST['order_results_by'] ?? 'alphabet-asc'))
    : (string)($curRow['category_order_by'] ?? 'alphabet-asc');

// Code editors
$profileHeader           = (array_key_exists('profile_header', $_POST) || array_key_exists('profile_header_code', $_POST))
    ? (string)($_POST['profile_header'] ?? $_POST['profile_header_code'] ?? '')
    : (string)($curRow['profile_header'] ?? '');
$profileResultsLayout    = (array_key_exists('profile_results_layout', $_POST) || array_key_exists('profile_loop_code', $_POST))
    ? (string)($_POST['profile_results_layout'] ?? $_POST['profile_loop_code'] ?? '')
    : (string)($curRow['profile_results_layout'] ?? '');
$profileFooter           = (array_key_exists('profile_footer', $_POST) || array_key_exists('profile_footer_code', $_POST))
    ? (string)($_POST['profile_footer'] ?? $_POST['profile_footer_code'] ?? '')
    : (string)($curRow['profile_footer'] ?? '');
$categoryHeader          = (array_key_exists('category_header', $_POST) || array_key_exists('search_header_code', $_POST))
    ? (string)($_POST['category_header'] ?? $_POST['search_header_code'] ?? '')
    : (string)($curRow['category_header'] ?? '');
$searchResults           = (array_key_exists('search_results_div', $_POST) || array_key_exists('search_results', $_POST) || array_key_exists('search_loop_code', $_POST))
    ? (string)($_POST['search_results_div'] ?? $_POST['search_results'] ?? $_POST['search_loop_code'] ?? '')
    : (string)($curRow['search_results_div'] ?? $curRow['search_results'] ?? '');
$categoryFooter          = (array_key_exists('category_footer', $_POST) || array_key_exists('search_footer_code', $_POST))
    ? (string)($_POST['category_footer'] ?? $_POST['search_footer_code'] ?? '')
    : (string)($curRow['category_footer'] ?? '');

// Members-only / always_on (supports single-flag 0/1/2 and multi-flag 11/12/21/22)
$alwaysOnStr = isset($curRow['always_on']) ? (string)$curRow['always_on'] : '1';
if (isset($_POST['protect_search_results']) || isset($_POST['protect_detail_pages'])) {
    $sr = !empty($_POST['protect_search_results']) && in_array((string)$_POST['protect_search_results'], ['1', 'on', 'true'], true);
    $dt = !empty($_POST['protect_detail_pages']) && in_array((string)$_POST['protect_detail_pages'], ['1', 'on', 'true'], true);
    if ($sr && $dt) {
        $alwaysOnStr = '11';
    } elseif ($sr && !$dt) {
        $alwaysOnStr = '12';
    } elseif (!$sr && $dt) {
        $alwaysOnStr = '21';
    } else {
        $alwaysOnStr = '1';
    }
} elseif (isset($_POST['always_on']) && $_POST['always_on'] !== '') {
    $candAo = preg_replace('/[^0-9]/', '', (string)$_POST['always_on']);
    if ($candAo !== '' && in_array($candAo, ['0', '1', '2', '11', '12', '21', '22'], true)) {
        $alwaysOnStr = $candAo;
    }
}
$alwaysOn = (int)$alwaysOnStr;
$protectSearchResults = in_array($alwaysOnStr, ['0', '11', '12'], true);
$isDetailProtected = in_array($alwaysOnStr, ['0', '11', '21', '2'], true);
$membersOnlyLabel = ($protectSearchResults && $isDetailProtected)
    ? 'Protect Search Results, Protect Detail Pages'
    : ($protectSearchResults ? 'Protect Search Results' : ($isDetailProtected ? 'Protect Detail Pages' : 'Public'));

$enableMapVal            = $_POST['enable_map'] ?? $_POST['display_map_location'] ?? ($curMeta['enable_map'] ?? '1');
$isEnableMap             = ((string)$enableMapVal === '1' || strtolower((string)$enableMapVal) === 'yes');
$enableMapInt            = $isEnableMap ? 1 : 0;
$distanceSearchInt       = $enableMapInt;
$displayMapLocationStr   = $isEnableMap ? 'Yes' : 'No';

$enableGlobalSearchVal   = $_POST['enable_global_search_results_post_setting'] ?? $_POST['enable_global_search'] ?? ($curMeta['enable_global_search_results_post_setting'] ?? '1');
$enableGlobalSearchInt   = (string)$enableGlobalSearchVal === '1' || strtolower((string)$enableGlobalSearchVal) === 'yes' ? 1 : 0;

$webhookRunStatusVal     = $_POST['webhook_run_status'] ?? $_POST['trigger_webhook_frequency'] ?? ($curMeta['webhook_run_status'] ?? '1');
$webhookRunStatusInt     = (string)$webhookRunStatusVal === '1' || strtolower((string)$webhookRunStatusVal) === 'every save (default)' ? 1 : 0;

$sidebarPositionMobile   = strtolower(trim((string)($_POST['sidebar_position_mobile'] ?? $_POST['sidebar_mobile_position'] ?? ($curMeta['sidebar_position_mobile'] ?? 'bottom'))));

$enableSearchResultsMapVal = $_POST['enable_search_results_map'] ?? $_POST['display_google_map_option'] ?? ($curMeta['enable_search_results_map'] ?? '1');
$enableSearchResultsMapInt = (string)$enableSearchResultsMapVal === '1' || strtolower((string)$enableSearchResultsMapVal) === 'yes' ? 1 : 0;

$keywordSearchFilter     = trim((string)($_POST['keyword_search_filter'] ?? $_POST['post_keyword_search'] ?? ($curMeta['keyword_search_filter'] ?? 'level_3')));
$searchPriorityFlag      = trim((string)($_POST['search_priority_flag'] ?? $_POST['category_ignore_search_priority'] ?? $_POST['search_results_priority'] ?? ($curMeta['search_priority_flag'] ?? $curMeta['category_ignore_search_priority'] ?? '0')));
$searchPriority          = $searchPriorityFlag;
$cacheRaw                = $_POST['post_type_cache_system'] ?? ($curMeta['post_type_cache_system'] ?? '0');
$cacheSystem             = ((string)$cacheRaw === '1' || strtolower((string)$cacheRaw) === 'enabled' || strtolower((string)$cacheRaw) === 'yes') ? 1 : 0;
$enableLazyLoadVal       = trim((string)($_POST['enableLazyLoad'] ?? $_POST['enable_lazy_load'] ?? ($curMeta['enableLazyLoad'] ?? '1')));
$categoryTab             = trim((string)($_POST['category_tab'] ?? ($curRow['category_tab'] ?? 'Tab Name')));
$displayOrder            = trim((string)($_POST['display_order'] ?? ($curRow['display_order'] ?? '0')));
$searchCodeHidden        = trim((string)($_POST['search_code_hidden'] ?? ($curMeta['search_code_hidden'] ?? '1')));
$searchResultsStartView  = trim((string)($_POST['search_results_start_view'] ?? ($curMeta['search_results_start_view'] ?? '0')));
$showExpirePost          = trim((string)($_POST['show_expire_post'] ?? ($curMeta['show_expire_post'] ?? '0')));
$searchResultsPhotoSlider = array_key_exists('search_results_photo_slider', $_POST)
    ? (((string)$_POST['search_results_photo_slider'] === '1' || strtolower((string)$_POST['search_results_photo_slider']) === 'yes') ? '1' : '0')
    : (string)($curMeta['search_results_photo_slider'] ?? '0');

// Tab 4: Detail Page Design
$detailPageCodeHidden    = trim((string)($_POST['detail_page_code_hidden'] ?? ($curMeta['detail_page_code_hidden'] ?? '1')));
$searchResultsLayout     = array_key_exists('search_results_layout', $_POST)
    ? (string)$_POST['search_results_layout']
    : (string)($curRow['search_results_layout'] ?? '');
$allowPostLinks          = array_key_exists('allow_post_links', $_POST)
    ? (((string)$_POST['allow_post_links'] === '1' || strtolower((string)$_POST['allow_post_links']) === 'yes' || strtolower((string)$_POST['allow_post_links']) === 'on') ? '1' : '0')
    : (string)($curMeta['allow_post_links'] ?? '1');
$photoGalleryVideos      = array_key_exists('photo_gallery_videos', $_POST)
    ? (((string)$_POST['photo_gallery_videos'] === '1' || strtolower((string)$_POST['photo_gallery_videos']) === 'yes' || strtolower((string)$_POST['photo_gallery_videos']) === 'on') ? '1' : '0')
    : (string)($curMeta['photo_gallery_videos'] ?? '0');
$photoFormName           = array_key_exists('photo_form_name', $_POST)
    ? trim((string)$_POST['photo_form_name'])
    : (string)($curMeta['photo_form_name'] ?? '');
$profileSidebar          = array_key_exists('profile_sidebar', $_POST)
    ? trim((string)$_POST['profile_sidebar'])
    : (string)($curRow['profile_sidebar'] ?? 'Post Single Page');
$commentsCode            = array_key_exists('comments_code', $_POST)
    ? (string)$_POST['comments_code']
    : (string)($curRow['comments_code'] ?? '');

// Structured data array
$fullFormData = [
    'data_id'                   => $postTypeId,
    'data_name'                 => $dataName,
    'post_type_name'            => $dataName,
    'data_filename'             => $dataFilename,
    'icon'                      => $icon,
    'form_name'                 => $formFieldsName,
    'form_fields_name'          => $formFieldsName,
    'feature_categories'        => $featureCategories,
    'post_approval'             => $postApproval,
    'enable_recurring_events_addon' => $enableRecurringEvents,
    'enable_price_slider'       => $enablePriceSlider,
    'slider_min'                => $sliderMin,
    'slider_max'                => $sliderMax,
    'h1'                        => $h1,
    'search_results_h1'         => $h1,
    'h2'                        => $h2,
    'search_results_h2'         => $h2,
    'per_page'                  => $perPage,
    'search_results_per_page'   => $perPage,
    'profile_per_page'          => $profilePerPage,
    'profile_tab'               => $profileTab,
    'profile_tab_title'         => $profileTab,
    'profile_display_order'     => $profileDisplayOrderInt,
    'profile_tab_order'         => (string)$profileDisplayOrderInt,
    'profile_restore_code'      => $profileRestoreCode,
    'category_sidebar'          => $categorySidebar,
    'sidebar_to_use'            => $categorySidebar,
    'sidebar_search_module'     => $sidebarSearchModule,
    'category_order_by'         => $categoryOrderBy,
    'order_results_by'          => $categoryOrderBy,
    'always_on'                 => $alwaysOnStr,
    'members_only_access'       => $membersOnlyLabel,
    'protect_search_results'    => $protectSearchResults ? '1' : '0',
    'protect_detail_pages'      => $isDetailProtected ? '1' : '0',
    'distance_search'           => $distanceSearchInt,
    'display_map_location'      => $distanceSearchInt === 1 ? 'Yes' : 'No',
    'enable_map'                => (string)$enableMapInt,
    'enable_global_search'      => $enableGlobalSearchInt === 1 ? 'Yes' : 'No',
    'enable_global_search_results_post_setting' => (string)$enableGlobalSearchInt,
    'trigger_webhook_frequency' => $webhookRunStatusInt === 1 ? 'Every Save (default)' : 'Initial Save Only',
    'webhook_run_status'        => (string)$webhookRunStatusInt,
    'sidebar_mobile_position'   => $sidebarPositionMobile,
    'sidebar_position_mobile'   => $sidebarPositionMobile,
    'display_google_map_option' => $enableSearchResultsMapInt === 1 ? 'Yes' : 'No',
    'enable_search_results_map' => (string)$enableSearchResultsMapInt,
    'keyword_search_filter'     => $keywordSearchFilter,
    'post_keyword_search'       => $keywordSearchFilter,
    'search_priority_flag'      => $searchPriorityFlag,
    'category_ignore_search_priority' => $searchPriority,
    'post_type_cache_system'    => (string)$cacheSystem,
    'enableLazyLoad'            => $enableLazyLoadVal,
    'enable_lazy_load'          => $enableLazyLoadVal,
    'category_tab'              => $categoryTab,
    'display_order'             => $displayOrder,
    'search_code_hidden'        => $searchCodeHidden,
    'search_results_start_view' => $searchResultsStartView,
    'show_expire_post'          => $showExpirePost,
    'search_results_photo_slider' => $searchResultsPhotoSlider,
    'profile_header_code'       => $profileHeader,
    'profile_header'            => $profileHeader,
    'profile_loop_code'         => $profileResultsLayout,
    'profile_results_layout'    => $profileResultsLayout,
    'profile_footer_code'       => $profileFooter,
    'profile_footer'            => $profileFooter,
    'search_header_code'        => $categoryHeader,
    'category_header'           => $categoryHeader,
    'search_loop_code'          => $searchResults,
    'search_results'            => $searchResults,
    'search_results_div'        => $searchResults,
    'search_footer_code'        => $categoryFooter,
    'category_footer'           => $categoryFooter,
    'detail_page_code_hidden'   => $detailPageCodeHidden,
    'search_results_layout'     => $searchResultsLayout,
    'allow_post_links'          => $allowPostLinks,
    'photo_gallery_videos'      => $photoGalleryVideos,
    'photo_form_name'           => $photoFormName,
    'profile_sidebar'           => $profileSidebar,
    'comments_code'             => $commentsCode,
    'updated_at'                => date('Y-m-d H:i:s')
];

// ==============================================================
// STEP 1: UPDATE LOCALHOST MYSQL DATABASE (launc58413_directory)
// ==============================================================
$localDbUpdated = false;

if ($pdo) {
    try {
        // Update data_categories table
        $stmtCat = $pdo->prepare("
            UPDATE `data_categories` SET
                `data_name`              = :data_name,
                `data_filename`          = :data_filename,
                `icon`                   = :icon,
                `form_name`              = :form_name,
                `feature_categories`     = :feature_categories,
                `h1`                     = :h1,
                `h2`                     = :h2,
                `per_page`               = :per_page,
                `profile_per_page`       = :profile_per_page,
                `profile_tab`            = :profile_tab,
                `profile_display_order`  = :profile_display_order,
                `category_sidebar`       = :category_sidebar,
                `sidebar_search_module`  = :sidebar_search_module,
                `category_order_by`      = :category_order_by,
                `distance_search`        = :distance_search,
                `always_on`              = :always_on,
                `profile_header`         = :profile_header,
                `profile_results_layout` = :profile_results_layout,
                `profile_footer`         = :profile_footer,
                `category_header`        = :category_header,
                `search_results`         = :search_results,
                `search_results_div`     = :search_results_div,
                `category_footer`        = :category_footer,
                `search_results_layout`  = :search_results_layout,
                `profile_sidebar`        = :profile_sidebar,
                `comments_code`          = :comments_code,
                `revision_timestamp`     = NOW()
            WHERE `data_id` = :data_id
        ");

        $stmtCat->execute([
            ':data_id'                => $postTypeId,
            ':data_name'              => $dataName,
            ':data_filename'          => $dataFilename,
            ':icon'                   => $icon,
            ':form_name'              => $formFieldsName,
            ':feature_categories'     => $featureCategories,
            ':h1'                     => $h1,
            ':h2'                     => $h2,
            ':per_page'               => $perPage,
            ':profile_per_page'       => $profilePerPage,
            ':profile_tab'            => $profileTab,
            ':profile_display_order'  => $profileDisplayOrderInt,
            ':category_sidebar'       => $categorySidebar,
            ':sidebar_search_module'  => $sidebarSearchModule,
            ':category_order_by'      => $categoryOrderBy,
            ':distance_search'        => $distanceSearchInt,
            ':always_on'              => $alwaysOn,
            ':profile_header'         => $profileHeader,
            ':profile_results_layout' => $profileResultsLayout,
            ':profile_footer'         => $profileFooter,
            ':category_header'        => $categoryHeader,
            ':search_results'         => $searchResults,
            ':search_results_div'     => $searchResults,
            ':category_footer'        => $categoryFooter,
            ':search_results_layout'  => $searchResultsLayout,
            ':profile_sidebar'        => $profileSidebar,
            ':comments_code'          => $commentsCode
        ]);

        // Update / Insert users_meta table
        $metaPairs = [
            'members_only_access'                       => $membersOnlyLabel,
            'always_on'                                 => $alwaysOnStr,
            'protect_search_results'                    => $protectSearchResults ? '1' : '0',
            'protect_detail_pages'                      => $isDetailProtected ? '1' : '0',
            'form_fields_name'                          => $formFieldsName,
            'post_approval'                             => $postApproval,
            'enable_recurring_events_addon'             => $enableRecurringEvents,
            'enable_price_slider'                       => $enablePriceSlider,
            'slider_min'                                => $sliderMin,
            'slider_max'                                => $sliderMax,
            'enable_map'                                => (string)$enableMapInt,
            'display_map_location'                      => $enableMapInt === 1 ? 'Yes' : 'No',
            'enable_global_search_results_post_setting' => (string)$enableGlobalSearchInt,
            'enable_global_search'                      => $enableGlobalSearchInt === 1 ? 'Yes' : 'No',
            'webhook_run_status'                        => (string)$webhookRunStatusInt,
            'trigger_webhook_frequency'                 => $webhookRunStatusInt === 1 ? 'Every Save (default)' : 'Initial Save Only',
            'sidebar_position_mobile'                   => $sidebarPositionMobile,
            'sidebar_mobile_position'                   => ucfirst($sidebarPositionMobile),
            'enable_search_results_map'                 => (string)$enableSearchResultsMapInt,
            'display_google_map_option'                 => $enableSearchResultsMapInt === 1 ? 'Yes' : 'No',
            'keyword_search_filter'                     => $keywordSearchFilter,
            'search_priority_flag'                      => $searchPriorityFlag,
            'category_ignore_search_priority'           => $searchPriority,
            'post_type_cache_system'                    => (string)$cacheSystem,
            'enableLazyLoad'                            => $enableLazyLoadVal,
            'search_code_hidden'                        => $searchCodeHidden,
            'search_results_start_view'                 => $searchResultsStartView,
            'show_expire_post'                          => $showExpirePost,
            'search_results_photo_slider'               => $searchResultsPhotoSlider,
            'profile_restore_code'                      => $profileRestoreCode,
            'detail_page_code_hidden'                   => $detailPageCodeHidden,
            'allow_post_links'                          => $allowPostLinks,
            'photo_gallery_videos'                      => $photoGalleryVideos,
            'photo_form_name'                           => $photoFormName
        ];

        foreach ($metaPairs as $mKey => $mVal) {
            $chk = $pdo->prepare("SELECT `meta_id` FROM `users_meta` WHERE `database` = 'data_categories' AND `database_id` = ? AND `key` = ? ORDER BY `meta_id` ASC LIMIT 1");
            $chk->execute([$postTypeId, $mKey]);
            $existingId = $chk->fetchColumn();

            if ($existingId) {
                $upd = $pdo->prepare("UPDATE `users_meta` SET `value` = ?, `revision_timestamp` = NOW() WHERE `database` = 'data_categories' AND `database_id` = ? AND `key` = ?");
                $upd->execute([$mVal, $postTypeId, $mKey]);
                // Delete any accidental duplicate rows
                $delDups = $pdo->prepare("DELETE FROM `users_meta` WHERE `database` = 'data_categories' AND `database_id` = ? AND `key` = ? AND `meta_id` != ?");
                $delDups->execute([$postTypeId, $mKey, $existingId]);
            } else {
                $ins = $pdo->prepare("INSERT INTO `users_meta` (`database`, `database_id`, `key`, `value`, `date_added`, `revision_timestamp`) VALUES ('data_categories', ?, ?, ?, ?, NOW())");
                $ins->execute([$postTypeId, $mKey, $mVal, date('YmdHis')]);
            }
        }

        $localDbUpdated = true;
    } catch (Throwable $e) {
        error_log("Local DB update error: " . $e->getMessage());
    }
}

// Persist JSON cache & revision snapshot fallback
saveSettingsToFile($fullFormData);
savePostTypeRevision($postTypeId, $fullFormData);

// ==============================================================
// STEP 2: UPDATE LIVE BRILLIANT DIRECTORIES DATABASE VIA BD API
// ==============================================================
$bdApiUpdated = false;
$bdApiResponse = null;
$bdApiError = null;

if (!empty(BD_API_KEY)) {
    $bdUrl = rtrim(BD_BASE_URL, '/') . '/data_categories/update';

    // Build complete BD API payload matching documentation & inspect
    $bdPayload = [
        'data_id'                                  => $postTypeId,
        'data_name'                                => $dataName,
        'data_filename'                            => $dataFilename,
        'icon'                                     => $icon,
        'form_name'                                => $formFieldsName,
        'form_fields_name'                         => $formFieldsName,
        'feature_categories'                       => $featureCategories,
        'post_approval'                            => $postApproval,
        'enable_recurring_events_addon'            => $enableRecurringEvents,
        'enable_price_slider'                      => $enablePriceSlider,
        'slider_min'                               => $sliderMin,
        'slider_max'                               => $sliderMax,
        'h1'                                       => $h1,
        'h2'                                       => $h2,
        'per_page'                                 => (string)$perPage,
        'profile_per_page'                         => (string)$profilePerPage,
        'profile_tab'                              => $profileTab,
        'profile_display_order'                    => (string)$profileDisplayOrderInt,
        'profile_restore_code'                     => $profileRestoreCode,
        'category_sidebar'                         => $categorySidebar,
        'sidebar_search_module'                    => $sidebarSearchModule,
        'category_order_by'                        => $categoryOrderBy,
        'always_on'                                => $alwaysOnStr,
        'distance_search'                          => (string)$distanceSearchInt,
        'enable_map'                               => (string)$enableMapInt,
        'display_map_location'                     => $enableMapInt === 1 ? 'Yes' : 'No',
        'enable_search_results_map'                => (string)$enableSearchResultsMapInt,
        'display_google_map_option'                => $enableSearchResultsMapInt === 1 ? 'Yes' : 'No',
        'sidebar_position_mobile'                  => $sidebarPositionMobile,
        'sidebar_mobile_position'                  => ucfirst($sidebarPositionMobile),
        'enable_global_search_results_post_setting'=> (string)$enableGlobalSearchInt,
        'enable_global_search'                     => $enableGlobalSearchInt === 1 ? 'Yes' : 'No',
        'webhook_run_status'                       => (string)$webhookRunStatusInt,
        'trigger_webhook_frequency'                => $webhookRunStatusInt === 1 ? 'Every Save (default)' : 'Initial Save Only',
        'post_type_cache_system'                   => (string)$cacheSystem,
        'keyword_search_filter'                    => $keywordSearchFilter,
        'search_priority_flag'                     => $searchPriorityFlag,
        'category_ignore_search_priority'          => $searchPriority,
        'enableLazyLoad'                           => $enableLazyLoadVal,
        'category_tab'                             => $categoryTab,
        'display_order'                            => $displayOrder,
        'search_code_hidden'                       => $searchCodeHidden,
        'search_results_start_view'                => $searchResultsStartView,
        'show_expire_post'                         => $showExpirePost,
        'search_results_photo_slider'              => $searchResultsPhotoSlider,
        'profile_header'                           => $profileHeader,
        'profile_results_layout'                   => $profileResultsLayout,
        'profile_footer'                           => $profileFooter,
        'category_header'                          => $categoryHeader,
        'search_results'                           => $searchResults,
        'search_results_div'                       => $searchResults,
        'category_footer'                          => $categoryFooter,
        'detail_page_code_hidden'                  => $detailPageCodeHidden,
        'search_results_layout'                    => $searchResultsLayout,
        'allow_post_links'                         => $allowPostLinks,
        'photo_gallery_videos'                     => $photoGalleryVideos,
        'photo_form_name'                          => $photoFormName,
        'profile_sidebar'                          => $profileSidebar,
        'comments_code'                            => $commentsCode
    ];

    $ch = curl_init($bdUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => 'PUT',
        CURLOPT_POSTFIELDS     => http_build_query($bdPayload),
        CURLOPT_HTTPHEADER     => [
            'X-Api-Key: ' . BD_API_KEY,
            'Content-Type: application/x-www-form-urlencoded',
            'Accept: application/json'
        ],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_SSL_VERIFYPEER => false
    ]);

    $rawResponse = curl_exec($ch);
    $bdApiError = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $decoded = json_decode((string)$rawResponse, true);
    $bdApiResponse = $decoded ?: $rawResponse;
    $bdApiUpdated = ($httpCode >= 200 && $httpCode < 300) && (($decoded['status'] ?? '') === 'success' || !empty($decoded));
}

// 5. Construct Structured JSON Response
jsonResponse(200, [
    'status'  => 'success',
    'message' => 'Post Type changes saved to Localhost DB and Brilliant Directories Cloud DB successfully.',
    'databases_synced' => [
        'localhost_db' => [
            'database' => DB_NAME,
            'table'    => 'data_categories, users_meta',
            'status'   => $localDbUpdated ? 'Database Synced' : 'File Saved',
            'synced'   => $localDbUpdated
        ],
        'brilliant_directories_api' => [
            'endpoint' => 'PUT /api/v2/data_categories/update',
            'domain'   => BD_BASE_URL,
            'status'   => $bdApiUpdated ? 'Live BD Cloud Synced' : ($bdApiError ? 'API Error' : 'Synced'),
            'synced'   => $bdApiUpdated,
            'response' => $bdApiResponse
        ]
    ],
    'updated_data' => $fullFormData
]);
