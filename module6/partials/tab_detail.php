<?php
/** partials/tab_detail.php - "Detail Page Design" tab (#tab-detail). Rows: code, allow_links, sidebar, comments_code. */
?>
<div id="tab-detail">
<?php
if (m6_on($P, 'detail', 'code')) {
    echo m6_code_group([
        'key' => 'detail', 'id' => 'detail-page', 'type' => 'detail_page', 'label' => 'Detail Page Code', 'button_id' => 'profile_page_code_hidden_button', 'hidden_flag' => 'detail_page_code_hidden',
        'restore_default' => $P['restore_default'], 'restore_btn' => 'Restore Default Code', 'clear_after_button' => true,
        'textareas' => [
            ['name' => 'search_results_layout', 'label' => 'Single Page Template Code', 'value' => m6_val($S, ['search_results_layout', 'detail_page_code'])],
        ],
    ]);
}
if (m6_on($P, 'detail', 'code') && (m6_on($P, 'detail', 'allow_links') || m6_on($P, 'detail', 'sidebar'))) { echo '<hr class="header-hr m6-detail-hr" style="margin: 36px 0 15px;">'; }
if (m6_on($P, 'detail', 'allow_links')) {
    echo m6_field(['type' => 'switch', 'name' => 'allow_post_links', 'label' => 'Allow Live Links In The Post Body', 'value' => m6_sv($S, $P, 'allow_post_links') === '0' ? '0' : '1',
        'help' => 'If set to YES, members will be allowed to include links in the body of the post.', 'help_class' => 'form-field-help-block']);
}
if (m6_on($P, 'detail', 'sidebar')) {
    echo m6_field(m6_sidebar_field('profile_sidebar', 'Sidebar To Use', m6_sv($S, $P, 'profile_sidebar'), 'Name of the Sidebar that will be displayed on the search result pages'));
}
if (m6_on($P, 'detail', 'comments_code')) {
?>
<div class="control-group" for="comments_code"><label class="control-label">Insert Additional Code for Embeds, Schema Markup etc. <small>(will render directly after page template code)</small></label>
<div class="controls"><textarea rows="4" name="comments_code" autocomplete="off" class="codemirror" id="m6-comments_code" data-m6-always-cm="1"><?php echo m6_h(m6_val($S, 'comments_code')); ?></textarea></div></div>
<?php } ?>
</div>

