<?php
/**
 * module6/rows.php - renderers for the "Additional Settings" rows (General + Search tabs).
 * Each row key listed in presets.php -> tabs.<tab>.additional is rendered by m6_additional_row().
 * Add a new row type = add a case here + document it in README; adding post types never touches this file.
 */
declare(strict_types=1);

function m6_yesno_val(array $S, array $P, string $name, array $legacyNo = []): string {
    $v = m6_sv($S, $P, $name);
    if ($v === '0') { return '0'; }
    foreach ($legacyNo as $k => $no) { if (strtolower((string)($S[$k] ?? '')) === $no) { return '0'; } }
    return '1';
}

/** $tab: 'general' | 'search'. Returns the HTML of one Additional Settings row ('' for unknown keys). */
function m6_additional_row(string $tab, string $key, array $S, array $P): string {
    if ($tab === 'general') {
        switch ($key) {
            case 'post_approval':
                return m6_field(['type' => 'select', 'name' => 'post_approval', 'label' => 'Post Approval', 'value' => m6_sv($S, $P, 'post_approval'),
                    'options' => ['member_control' => 'Member Control Publish Status', 'admin_control' => 'Admin Moderates All Posts', 'publish_all' => 'Auto-Publish All Posts'],
                    'help' => 'NOTE: This is the default setting. The "Post Publishing" settings for each Membership Plan will override the option selected here.', 'help_class' => 'form-field-help-block']);
            case 'recurring':
                return m6_field(['type' => 'radio', 'name' => 'enable_recurring_events_addon', 'label' => 'Enable Recurring Events?', 'value' => m6_sv($S, $P, 'enable_recurring_events_addon') === '0' ? '0' : '1',
                    'help' => 'Activate the Recurring Events Add-On functionality, which allows posts of this type to recur multiple times between the Start Date and End Date of the post.']);
            case 'price_slider':
                $ps = m6_sv($S, $P, 'enable_price_slider') === '1' ? '1' : '0';
                return m6_field(['type' => 'select', 'name' => 'enable_price_slider', 'label' => 'Enable Price Slider?', 'value' => $ps, 'options' => ['0' => 'No', '1' => 'Yes'], 'help' => ' Select Yes if this Post Type supports a price slider '])
                    . "\n" . m6_field(['type' => 'text', 'name' => 'slider_min', 'label' => 'Price Slider Minimum Value', 'value' => m6_sv($S, $P, 'slider_min'), 'class' => 'price-slider', 'help' => ' When entering the numerical value do not add any commas or periods. '])
                    . "\n" . m6_field(['type' => 'text', 'name' => 'slider_max', 'label' => 'Price Slider Maximum Value', 'value' => m6_sv($S, $P, 'slider_max'), 'class' => 'price-slider', 'help' => ' When entering the numerical value do not add any commas or periods. ']);
            case 'photo_videos':
                return m6_field(['type' => 'select', 'name' => 'photo_gallery_videos', 'label' => 'Enable Photo Gallery Videos', 'value' => m6_sv($S, $P, 'photo_gallery_videos') === '1' ? '1' : '0', 'options' => ['0' => 'No', '1' => 'Yes'],
                    'help' => 'This will enable members to assign videos to individual photos to be displayed in the photo gallery slider']);
            case 'map':
                return m6_field(['type' => 'select', 'name' => 'enable_map', 'label' => 'Display Map When Entering Location Information?', 'value' => m6_yesno_val($S, $P, 'enable_map', ['display_map_location' => 'no']), 'options' => ['0' => 'No', '1' => 'Yes'], 'id' => 'enableMap',
                    'help' => ' Selecting "No" will hide the map on the Contact Details form in the Member Dashboard when a member enters their location information. This will not impact the member\'s ability to save a location for their profile ']);
            case 'global_search':
                return m6_field(['type' => 'select', 'name' => 'enable_global_search_results_post_setting', 'label' => 'Enable Results for Global Website Search', 'value' => m6_yesno_val($S, $P, 'enable_global_search_results_post_setting', ['enable_global_search' => 'no']), 'options' => ['0' => 'No ', '1' => 'Yes ']]);
            case 'webhook':
                return m6_field(['type' => 'select', 'name' => 'webhook_run_status', 'label' => 'Trigger Webhook for Initial Save or Every Save?',
                    'value' => (m6_sv($S, $P, 'webhook_run_status') === '0' || strtolower((string)($S['trigger_webhook_frequency'] ?? '')) === 'initial save only') ? '0' : '1',
                    'options' => ['1' => 'Every Save (default) ', '0' => 'Initial Save Only ']]);
        }
        return '';
    }

    switch ($key) { // $tab === 'search'
        case 'keyword':
            return m6_field(['type' => 'select', 'name' => 'keyword_search_filter', 'label' => 'Post Keyword Search Options', 'value' => m6_sv($S, $P, 'keyword_search_filter'), 'style' => 'display: block;',
                'options' => ['level_2' => 'Search Default Fields', 'level_3' => 'Search Default Fields + Custom Fields'],
                'help' => 'Select "Search Default Fields" for faster keyword searches using default fields. Select "Search Default Fields + Custom Fields" for slower searches of all custom fields (sites with many posts/members or custom fields can be significantly slower).']);
        case 'pagination':
            return m6_field(['type' => 'select', 'name' => 'enableLazyLoad', 'label' => 'Pagination Display Options', 'value' => m6_sv($S, $P, 'enableLazyLoad'), 'style' => 'display: block;',
                'options' => ['1' => 'Insta-Load Search Results', '0' => 'Standard Pagination', '2' => 'Hide Pagination'], 'help' => 'Select how pagination is displayed on search result pages']);
        case 'order_by':
            return m6_field(['type' => 'select', 'name' => 'category_order_by', 'label' => 'Order Results By', 'value' => m6_sv($S, $P, 'category_order_by', ['order_results_by']), 'style' => 'display: block;',
                'options' => m6_order_by_options($P),
                'help' => ' Advanced setting to control the display order of items based on a database field. <a href="https://bootstrap.brilliantdirectories.com/support/solutions/articles/12000024824-how-to-change-search-results-sorting-options" target="_blank" style="margin-left: 5px;"> More Info <i class="fa fa-external-link" aria-hidden="true"></i></a>']);
        case 'cache':
            return m6_field(['type' => 'select', 'name' => 'post_type_cache_system', 'label' => 'Enable Search Results Cache', 'value' => m6_sv($S, $P, 'post_type_cache_system'), 'style' => 'display: block;',
                'options' => ['0' => 'No', '1' => 'Yes'], 'attrs' => 'title="Search Results Cache"',
                'help' => ' Set to YES (recommended) to cache search results and load subsequent matching search results more quickly. Set to NO to always query the database for all searches. This cannot be enabled if "Order Results By" is set to "Random". ']);
        case 'priority':
            $ignore = (string)($S['category_ignore_search_priority'] ?? '');
            $val = isset($S['search_priority_flag']) ? (string)$S['search_priority_flag'] : (string)$P['defaults']['search_priority_flag']; // saved flag (users_meta overlay) -> preset default; legacy category_ignore_search_priority is hard-coded '0' in getSavedSettings so it can no longer decide
            return m6_field(['type' => 'select', 'name' => 'search_priority_flag', 'label' => 'Respect Membership Plan Search Priority?', 'value' => $val,
                'options' => ['1' => 'Yes', '0' => 'No'], 'help' => ' If YES, post search results will first be ordered by the search priority defined in membership plan settings, and then by the "Order Results By" setting above. ']);
        case 'sidebar':
            return m6_field(m6_sidebar_field('category_sidebar', 'Sidebar To Use', m6_sv($S, $P, 'category_sidebar', ['sidebar_to_use']), 'Name of the Sidebar that will be displayed on the search result pages'));
        case 'module':
            $mods = m6_search_modules((string)($P['options']['search_module'] ?? ''));
            return m6_field(['type' => 'select', 'name' => 'sidebar_search_module', 'label' => 'Sidebar Search Module', 'value' => m6_sv($S, $P, 'sidebar_search_module'), 'options' => (m6_sv($S, $P, 'sidebar_search_module') === '' ? ['' => ''] : []) + array_combine($mods, $mods),
                'help' => 'Choose which search widget you would like to display in the sidebar of search results for this post type.<br>NOTE: The "Bootstrap Theme - Search Module - Dynamic Sidebar Search" widget must be present inside the Toolbox &gt;&gt; Sidebar Manager &gt;&gt; "Sidebar To Use" chosen above in order for the Search Module to display.']);
        case 'mobile_position':
            return m6_field(['type' => 'select', 'name' => 'sidebar_position_mobile', 'label' => 'Sidebar Position on Mobile Devices', 'id' => 'sidebar_position_mobile', 'value' => strtolower(m6_sv($S, $P, 'sidebar_position_mobile', ['sidebar_mobile_position'])),
                'options' => ['top' => 'Top', 'bottom' => 'Bottom', 'hide' => 'Hide'],
                'help' => ' Select "Bottom" to display the sidebar below the results on search results pages (default). Select "Top" to display the sidebar above the results on search results pages. This will only affect the display on mobile devices. ']);
        case 'photo_slider':
            return m6_field(['type' => 'select', 'name' => 'search_results_photo_slider', 'label' => 'Enable Search Results Photo Album Slider', 'value' => m6_sv($S, $P, 'search_results_photo_slider') === '0' ? '0' : '1',
                'options' => ['1' => 'Yes', '0' => 'No'], 'help' => ' If YES, search results for this feature will have a carousel displaying the post\'s photos. ']);
        case 'map':
            return m6_field(['type' => 'select', 'name' => 'enable_search_results_map', 'label' => 'Display Google Map Option on Search Results Pages', 'id' => 'enable_search_results_map',
                'value' => m6_yesno_val($S, $P, 'enable_search_results_map', ['display_google_map_option' => 'no']), 'options' => ['0' => 'No', '1' => 'Yes'],
                'help' => ' Selecting "Yes" will display a map icon at the top of search results pages. Clicking on this icon will display the search results as pins on a Google Map. ']);
        case 'start_view':
            return m6_field(['type' => 'select', 'name' => 'search_results_start_view', 'label' => 'Start Results View In', 'value' => m6_sv($S, $P, 'search_results_start_view'),
                'options' => ['0' => 'Use Design Settings Rule (Default)', '1' => 'List View', '2' => 'Grid View', '3' => 'Map View']]);
        case 'expired':
            return m6_field(['type' => 'select', 'name' => 'show_expire_post', 'label' => 'Display Expired Posts in Search Results', 'value' => m6_sv($S, $P, 'show_expire_post'),
                'options' => ['0' => 'No', '1' => 'Yes'], 'help' => ' If YES, posts which have expired prior to the time of the search or the searched date range will show in search results. ']);
    }
    return '';
}

/** Renders the whole Additional Settings accordion for a tab ('' if the preset lists none). */
function m6_additional_rows(string $tab, array $S, array $P, string $cls = ''): string {
    $list = $P['tabs'][$tab]['additional'] ?? [];
    if (!$list) { return ''; }
    $inner = '';
    foreach ($list as $k) { $inner .= m6_additional_row($tab, (string)$k, $S, $P) . "\n"; }
    return m6_additional_section($inner, $cls);
}

