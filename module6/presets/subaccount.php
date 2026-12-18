<?php
declare(strict_types=1);
require_once __DIR__ . '/_lists.php';

/** Sub Account (data_id 72): reduced General tab (form only), no icon/permalink/categories, reduced Search additional list. */
return [
    '_ids' => [72 => 'sub_account'],
    'sub_account' => [
        'label' => 'Sub Account', 'icon' => 'fa-users', 'form_label' => 'Sub Accounts',
        'tabs' => [
            'general' => ['rows' => ['form'], 'protect_search' => false, 'additional' => []],
            'search'  => ['additional' => ['keyword', 'pagination', 'cache', 'sidebar', 'module', 'map', 'start_view', 'expired']],
        ],
        'defaults' => [
            'profile_tab' => 'Sub Accounts', 'profile_display_order' => '25', 'profile_per_page' => '9',
            'h1' => '', 'h2' => '', 'per_page' => '10',
            'keyword_search_filter' => 'level_2', 'enableLazyLoad' => '1', 'post_type_cache_system' => '0',
            'category_sidebar' => '', 'sidebar_search_module' => '', 'enable_search_results_map' => '1',
            'search_results_start_view' => '0', 'show_expire_post' => '0', 'allow_post_links' => '1', 'profile_sidebar' => '',
        ],
        'blank_ok' => ['category_sidebar', 'profile_sidebar', 'sidebar_search_module'],
        'options' => ['search_module' => ''],
    ],
];
