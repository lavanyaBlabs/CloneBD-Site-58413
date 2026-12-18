<?php
/** partials/tab_profile.php - "Profile Page Design" tab (#tab-branding). Rows from $P['tabs']['profile']['rows']: tab_title, tab_order, per_page, code. */
?>
<div id="tab-branding">
<?php
if (m6_on($P, 'profile', 'tab_title')) {
    echo m6_field(['type' => 'text', 'name' => 'profile_tab', 'label' => 'Profile Page Tab Title', 'value' => m6_sv($S, $P, 'profile_tab', ['profile_tab_title']), 'for' => 'profile_tab']);
}
if (m6_on($P, 'profile', 'tab_order')) {
    echo m6_field(['type' => 'select', 'name' => 'profile_display_order', 'label' => 'Profile Page Tab Order', 'value' => m6_sv($S, $P, 'profile_display_order', ['profile_tab_order']),
        'options' => m6_profile_order_options(), 'help' => 'Sets the display order of the tab on the member profile pages.', 'help_class' => 'form-field-help-block']);
}
if (m6_on($P, 'profile', 'per_page')) {
    echo m6_field(['type' => 'text', 'name' => 'profile_per_page', 'label' => 'Number of Posts Displayed in Tab', 'value' => m6_sv($S, $P, 'profile_per_page'), 'for' => 'profile_per_page']);
}
if (m6_on($P, 'profile', 'code')) {
    echo m6_code_group([
        'key' => 'profile', 'id' => 'profile-page', 'type' => 'profile_page', 'label' => 'Profile Page Code', 'button_id' => 'profile_code_hidden_button', 'hidden_flag' => 'profile_code_hidden',
        'restore_default' => $P['restore_default'], 'restore_btn' => 'Restore',
        'textareas' => [
            ['name' => 'profile_header', 'label' => 'Page Header Code', 'short' => true, 'help' => 'This text will appear in the tab and above the data results on the member profile pages.', 'value' => m6_val($S, ['profile_header', 'profile_header_code'])],
            ['name' => 'profile_results_layout', 'label' => 'Page Loop Code', 'value' => m6_val($S, ['profile_results_layout', 'profile_loop_code'])],
            ['name' => 'profile_footer', 'label' => 'Page Footer Code', 'short' => true, 'value' => m6_val($S, ['profile_footer', 'profile_footer_code'])],
        ],
    ]);
}
?>
</div>

