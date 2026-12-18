<?php
/**
 * module6/presets.php - DATA ONLY. One entry per post type; no partial/JS/CSS needs to change for a new type.
 * See module6/README.md ("Presets") for every key. Entries are merged over '_base':
 *   - associative arrays merge recursively, lists (rows / additional / ...) REPLACE the base list wholesale.
 */
declare(strict_types=1);

$presets = [
    /** data_id / system_name -> preset key (used by m6_preset_key_for()). */
    '_ids' => [
        8  => 'event',
        12 => 'property',
    ],
    '_system_names' => [
        'event' => 'event',
        'property' => 'property',
    ],

    /** Everything a standard post type shows. */
    '_base' => [
        'label'           => '',                 // display name (informational)
        'icon'            => 'fa-file-text',     // fallback icon class when the post type has none saved
        'restore_default' => '147',              // master data_id preselected in "Restore Default Code" (see m6_restore_options())
        'form_label'      => '',                 // e.g. 'Feature - Events': label used for the form picker when the saved form is not in the feature-forms list
        'tabs' => [
            // Rows are rendered in the order the partial defines; presence is controlled by these lists.
            'general' => [
                'rows'           => ['protect', 'permalink', 'icon', 'form', 'categories'],
                // optional rows: protect, permalink, icon, form, photo_form, categories
                'protect_search' => true,        // false hides the "Protect Search Results" checkbox
                'additional'     => ['post_approval', 'price_slider', 'map', 'global_search', 'webhook'],
                // additional keys: post_approval, recurring, price_slider, photo_videos, map, global_search, webhook
            ],
            'profile' => ['rows' => ['tab_title', 'tab_order', 'per_page', 'code']],
            'search'  => [
                'rows'       => ['h1', 'h2', 'per_page', 'code'],
                'additional' => ['keyword', 'pagination', 'order_by', 'cache', 'priority', 'sidebar', 'module', 'mobile_position', 'map', 'start_view', 'expired'],
                // additional keys: keyword, pagination, order_by, cache, priority, sidebar, module, mobile_position, photo_slider, map, start_view, expired
            ],
            'detail'  => ['rows' => ['code', 'allow_links', 'sidebar', 'comments_code']],
        ],
        // Used when the saved settings have no value. Keys are the DB/form field names.
        'defaults' => [
            'post_approval' => 'member_control', 'enable_price_slider' => '0', 'slider_min' => '', 'slider_max' => '',
            'photo_gallery_videos' => '0', 'search_results_photo_slider' => '1', 'enable_map' => '1',
            'enable_global_search_results_post_setting' => '1', 'webhook_run_status' => '1', 'enable_recurring_events_addon' => '1',
            'profile_tab' => '', 'profile_display_order' => '1', 'profile_per_page' => '10',
            'h1' => '', 'h2' => '', 'per_page' => '12',
            'keyword_search_filter' => 'level_3', 'enableLazyLoad' => '0', 'category_order_by' => 'alphabet-asc',
            'post_type_cache_system' => '0', 'search_priority_flag' => '1', 'category_sidebar' => 'Post Search Result',
            'sidebar_search_module' => '', 'sidebar_position_mobile' => 'bottom', 'enable_search_results_map' => '1',
            'search_results_start_view' => '0', 'show_expire_post' => '0',
            'allow_post_links' => '1', 'profile_sidebar' => 'Post Single Page',
        ],
        // Option-list switches.
        'options' => [
            // "Order Results By" choices as a LIST of [value, label] pairs (lists replace, not merge, per type).
            'order_by' => [
                ['publish-desc', 'Date Posted (Earliest Date Last)'], ['publish-asc', 'Date Posted (Earliest Date First)'],
                ['date-start-desc', 'Start Date (Earliest Date Last) - If Applicable'], ['date-start-asc', 'Start Date (Earliest Date First) - If Applicable'],
                ['date-end-desc', 'End Date (Earliest Date Last) - If Applicable'], ['date-end-asc', 'End Date (Earliest Date First) - If Applicable'],
                ['post-id-asc', 'Post ID (Smallest to Largest)'], ['post-id-desc', 'Post ID (Largest to Smallest)'],
                ['alphabet-asc', 'Post Title A - Z'], ['alphabet-desc', 'Post Title Z - A'],
            ],
            // Search widget that is listed FIRST in "Sidebar Search Module" (rest keep canonical order). '' = canonical order only.
            'search_module' => '',
        ],
    ],

    'default' => [],

    'event' => [
        'label' => 'Event', 'icon' => 'fa-calendar', 'restore_default' => '155', 'form_label' => 'Feature - Events',
        'tabs' => ['general' => ['additional' => ['post_approval', 'recurring', 'price_slider', 'map', 'global_search', 'webhook']]],
        'defaults' => ['sidebar_search_module' => 'Bootstrap Theme - Module - Event Search'],
        'options' => ['search_module' => 'Bootstrap Theme - Module - Event Search'],
    ],

    'property' => [
        'label' => 'Property', 'icon' => 'fa-home', 'restore_default' => '155', 'form_label' => 'Feature - Properties',
        'tabs' => [
            'general' => [
                'rows'       => ['protect', 'permalink', 'icon', 'form', 'photo_form'],
                'additional' => ['post_approval', 'price_slider', 'photo_videos', 'map', 'global_search', 'webhook'],
            ],
            'search'  => [
                'additional' => ['keyword', 'pagination', 'order_by', 'cache', 'priority', 'sidebar', 'module', 'mobile_position', 'photo_slider', 'map', 'start_view', 'expired'],
            ],
        ],
        'defaults' => ['keyword_search_filter' => 'level_2', 'search_priority_flag' => '0', 'sidebar_search_module' => 'Bootstrap Theme - Module - Property Search'],
        'options' => [
            'search_module' => 'Bootstrap Theme - Module - Property Search',
            'order_by' => [
                ['publish-desc', 'Date Posted (Earliest Date Last)'], ['publish-asc', 'Date Posted (Earliest Date First)'],
                ['price-asc', 'Price (Lowest to Highest) - If Applicable'], ['price-desc', 'Price (Highest to Lowest) - If Applicable'],
                ['group-id-asc', 'Post ID (Smallest to Largest)'], ['group-id-desc', 'Post ID (Largest to Smallest)'],
                ['alphabet-asc', 'Post Title A - Z'], ['alphabet-desc', 'Post Title Z - A'],
                ['advanced', 'Advanced - Edit in Search Widget'], ['random', 'Random Order'],
            ],
        ],
    ],
];

/** Per-type presets live in module6/presets/<key>.php (files starting with '_' are shared helpers). Each returns ['_ids'=>[id=>key], '_system_names'=>[..], '<key>'=>[..]]. */
foreach (glob(__DIR__ . '/presets/[!_]*.php') ?: [] as $pf) {
    foreach ((array)require $pf as $k => $v) {
        if ($k === '_ids' || $k === '_system_names') { $presets[$k] = ($presets[$k] ?? []) + $v; } else { $presets[$k] = $v; }
    }
}

return $presets;

