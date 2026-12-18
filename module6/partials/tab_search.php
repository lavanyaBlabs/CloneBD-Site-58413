<?php
/** partials/tab_search.php - "Search Results Design" tab (#tab-settings). Rows: h1, h2, per_page, code; accordion = $P['tabs']['search']['additional'] (rows.php). */
?>
<div id="tab-settings">
<?php
if (m6_on($P, 'search', 'h1')) { echo m6_field(['type' => 'text', 'name' => 'h1', 'label' => 'Search Results Page Title - H1', 'value' => m6_sv($S, $P, 'h1', ['search_results_h1'])]); }
if (m6_on($P, 'search', 'h2')) { echo m6_field(['type' => 'text', 'name' => 'h2', 'label' => 'Search Results Page Sub-Title - H2', 'value' => m6_sv($S, $P, 'h2', ['search_results_h2'])]); }
if (m6_on($P, 'search', 'per_page')) {
    echo m6_field(['type' => 'text', 'name' => 'per_page', 'label' => 'Search Results per Page', 'value' => m6_sv($S, $P, 'per_page', ['search_results_per_page']),
        'help' => 'This controls how many total results will appear on a search results page by default. NOTE: Recommended Maximum Limit 500 in order to maintain optimal website speed']);
}
if (m6_on($P, 'search', 'code')) {
    echo m6_code_group([
        'key' => 'search_results', 'id' => 'search-results', 'type' => 'search_results', 'label' => 'Search Result Code', 'button_id' => 'search_code_hidden_button', 'hidden_flag' => 'search_code_hidden',
        'restore_default' => $P['restore_default'], 'restore_btn' => 'Restore',
        'textareas' => [
            ['name' => 'category_header', 'label' => 'Page Header Code', 'short' => true, 'help' => 'This text will appear in the tab and above the data results on the category and search result pages.', 'value' => m6_val($S, ['category_header', 'search_header_code'])],
            ['name' => 'search_results_div', 'label' => 'Page Loop Code', 'help' => 'This is the layout design that will be repeated and displayed in search results', 'value' => m6_val($S, ['search_results_div', 'search_loop_code'])],
            ['name' => 'category_footer', 'label' => 'Page Footer Code', 'short' => true, 'help' => 'This text will appear in the tab and below the data results on the category and search result pages.', 'value' => m6_val($S, ['category_footer', 'search_footer_code'])],
        ],
    ]);
}
echo m6_additional_rows('search', $S, $P, 'search_results');
?>
</div>

