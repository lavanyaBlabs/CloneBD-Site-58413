<?php
/** Shared option lists for module6/presets/<key>.php (underscore files are not loaded as presets). */
declare(strict_types=1);

/** "Order Results By" for single-image post types (live: Job, Coupon, Video, Blog, Articles, Discussion, SoundCloud). */
function m6p_order_single(): array {
    return [
        ['publish-desc', 'Date Posted (Earliest Date Last)'], ['publish-asc', 'Date Posted (Earliest Date First)'],
        ['date-start-desc', 'Start Date (Earliest Date Last) - If Applicable'], ['date-start-asc', 'Start Date (Earliest Date First) - If Applicable'],
        ['date-end-desc', 'End Date (Earliest Date Last) - If Applicable'], ['date-end-asc', 'End Date (Earliest Date First) - If Applicable'],
        ['post-id-asc', 'Post ID (Smallest to Largest)'], ['post-id-desc', 'Post ID (Largest to Smallest)'],
        ['alphabet-asc', 'Post Title A - Z'], ['alphabet-desc', 'Post Title Z - A'],
        ['advanced', 'Advanced - Edit in Search Widget'], ['random', 'Random Order'],
    ];
}

/** "Order Results By" for multi-image (group) post types (Classified, Photo Album, Product, Digital Product). */
function m6p_order_group(): array {
    return [
        ['publish-desc', 'Date Posted (Earliest Date Last)'], ['publish-asc', 'Date Posted (Earliest Date First)'],
        ['price-asc', 'Price (Lowest to Highest) - If Applicable'], ['price-desc', 'Price (Highest to Lowest) - If Applicable'],
        ['group-id-asc', 'Post ID (Smallest to Largest)'], ['group-id-desc', 'Post ID (Largest to Smallest)'],
        ['alphabet-asc', 'Post Title A - Z'], ['alphabet-desc', 'Post Title Z - A'],
        ['advanced', 'Advanced - Edit in Search Widget'], ['random', 'Random Order'],
    ];
}

/** Common General-tab rows of single-image types. */
function m6p_general_rows(): array { return ['protect', 'permalink', 'icon', 'form', 'categories']; }

/** Tiny builder: shared skeleton for the 12 types so each file only states what differs. */
function m6p_type(array $o): array {
    $group = !empty($o['group']);
    $price = !empty($o['price']);
    $photo = !empty($o['photo']);
    $add = ['post_approval'];
    if ($price) { $add[] = 'price_slider'; }
    if ($photo) { $add[] = 'photo_videos'; }
    array_push($add, 'map', 'global_search', 'webhook');
    $rows = ['protect', 'permalink', 'icon', 'form'];
    if ($photo) { $rows[] = 'photo_form'; }
    $rows[] = 'categories';
    $searchAdd = ['keyword', 'pagination', 'order_by', 'cache', 'priority', 'sidebar', 'module', 'mobile_position'];
    if ($photo) { $searchAdd[] = 'photo_slider'; }
    array_push($searchAdd, 'map', 'start_view', 'expired');
    return [
        'label' => $o['label'], 'icon' => $o['icon'], 'restore_default' => $o['restore'] ?? '147', 'form_label' => $o['form_label'],
        'tabs' => [
            'general' => ['rows' => $rows, 'additional' => $add],
            'search'  => ['additional' => $searchAdd],
        ],
        'defaults' => array_merge([
            'post_approval' => $o['approval'], 'enable_price_slider' => $price ? ($o['slider'] ?? '0') : '0', 'slider_min' => $o['min'] ?? '', 'slider_max' => $o['max'] ?? '',
            'photo_gallery_videos' => $o['gallery'] ?? '0', 'search_results_photo_slider' => '1',
            'profile_tab' => $o['tab'], 'profile_display_order' => (string)$o['order'], 'profile_per_page' => '10',
            'h1' => $o['h1'], 'h2' => $o['h2'] ?? '', 'per_page' => (string)($o['per_page'] ?? 12),
            'keyword_search_filter' => $o['keyword'] ?? 'level_2', 'enableLazyLoad' => $o['lazy'] ?? '1',
            'category_order_by' => $o['order_by'] ?? 'publish-desc', 'post_type_cache_system' => '0',
            'search_priority_flag' => $o['priority'] ?? '0', 'category_sidebar' => 'Post Search Result',
            'sidebar_search_module' => $o['module'], 'sidebar_position_mobile' => 'bottom',
            'enable_search_results_map' => '1', 'search_results_start_view' => '0', 'show_expire_post' => '0',
            'allow_post_links' => '1', 'profile_sidebar' => $o['detail_sidebar'] ?? 'Post Single Page',
        ], $o['defaults'] ?? []),
        'blank_ok' => $o['blank_ok'] ?? [],
        'options' => ['order_by' => $group ? m6p_order_group() : m6p_order_single(), 'search_module' => $o['module']],
    ];
}
