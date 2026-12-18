<?php
/**
 * partials/tab_general.php - "General Settings" tab (#tab-company). Fully preset-driven:
 *   rows shown  = $P['tabs']['general']['rows']   (protect, permalink, icon, form, photo_form, categories)
 *   accordion   = $P['tabs']['general']['additional'] (see rows.php)
 * Needs: $S (saved settings), $P (m6_preset), $m6 (data_id, forms[])
 */
$alwaysOn = (string)($S['always_on'] ?? '1');
$srChecked = in_array($alwaysOn, ['0', '11', '12'], true);
$dtChecked = in_array($alwaysOn, ['0', '11', '21', '2'], true);
$permalink = ltrim(trim((string)($S['data_filename'] ?? '')), '/');
$iconRaw = (string)($S['icon'] ?? '');
$iconClass = $P['icon'];
if (preg_match('/\bfa-([a-z0-9-]+)\b/i', $iconRaw, $im) && !in_array(strtolower($im[1]), ['fw', 'lg'], true)) { $iconClass = 'fa-' . strtolower($im[1]); }
if ($iconRaw === '') { $iconRaw = '<i class="fa ' . $iconClass . ' fa-fw"></i>'; }
$formSlug = trim((string)($S['form_fields_name'] ?? $S['form_name'] ?? ''));
$forms = $m6['forms'] ?? ['customized' => [], 'default' => []];
$formLabel = static fn(array $f): string => (string)($f['form_title'] ?? $f['form_name']) . ' [' . $f['form_name'] . ']';
$currentLabel = ($formSlug !== '' && $P['form_label'] !== '') ? $P['form_label'] . ' [' . $formSlug . ']' : $formSlug;
foreach (array_merge($forms['customized'] ?? [], $forms['default'] ?? []) as $fi) { if (($fi['form_name'] ?? '') === $formSlug) { $currentLabel = $formLabel($fi); break; } }
$G = $P['tabs']['general'];
?>
<div class="active" id="tab-company">
<div class="display_none"><div class="control-group" for="data_active"><label class="control-label">Is This Feature Active?</label><div class="controls">
    <input type="checkbox" class="selectYesNoCheckbox hidden" value="0" name="data_active"<?php echo ((string)($S['data_active'] ?? '1') !== '0') ? ' checked' : ''; ?>>
    <div class="yesNoSelectContainer"><div class="default"><label class="switch"><input type="checkbox" class="selectYesNoCheckbox" value="1" name="data_active"<?php echo ((string)($S['data_active'] ?? '1') !== '0') ? ' checked' : ''; ?>><span class="slider round"></span></label></div></div>
    <span class="help-block form-field-help-block">If active, you are able to assign this feature in the membership level settings</span></div></div></div>

<?php if (m6_on($P, 'general', 'protect')): ?>
<div class="control-group">
    <label class="control-label"><i class="fa fa-lock" aria-hidden="true"></i> Protect This Post Type? </label>
    <div class="controls">
        <div class="action-links-container single-column-action-links listing-members-only container-lg" id="m6MembersOnly"><span id="m6MembersOnlyText">Select Members Only Restrictions</span> <i class="fa fa-caret-down pull-right" aria-hidden="true"></i>
            <div class="action-links" style="margin-right: 1px; border-radius: 0px 0px 5px 5px;">
                <?php if (!empty($G['protect_search'])): ?><label><input type="checkbox" attr-field-name="always_on" attr-always-on-value="0" attr-permission-restriction="search_results" class="membership_restriction_checkbox"<?php echo $srChecked ? ' checked' : ''; ?>> Protect Search Results </label><?php endif; ?>
                <label><input type="checkbox" attr-field-name="always_on" attr-always-on-value="1" attr-permission-restriction="detail_page" class="membership_restriction_checkbox"<?php echo $dtChecked ? ' checked' : ''; ?>> Protect Detail Pages </label>
            </div>
        </div>
        <span class="help-block">If the post is protected, go to <a href="membershipLevels.php" target="_blank">MEMBERSHIP PLANS</a> to set which members <b>Can View</b> these posts.</span>
        <input name="always_on" hidden type="text" value="<?php echo m6_h($alwaysOn); ?>">
    </div>
</div>
<?php endif; ?>

<?php if (m6_on($P, 'general', 'permalink')): ?>
<div class="control-group">
    <label class="control-label"> URL Permalink <a target="_blank" class="pull-right permalink-a" href="#"><span class="display_permalink">/<?php echo m6_h($permalink); ?></span> <i class="fa fa-external-link" aria-hidden="true"></i></a></label>
    <div class="controls">
        <input type="text" name="data_filename" class="form-control" value="<?php echo m6_h($permalink); ?>">
        <span class="help-block">Enter the URL that will represent this post type. Only use alpha numeric characters</span>
    </div>
</div>
<?php endif; ?>

<?php if (m6_on($P, 'general', 'icon')): ?>
<div class="control-group">
    <label class="control-label"> Post Sidebar Icon <span class="small pull-right" style="font-size: 12px;"><input type="checkbox" class="form-control use_html_icon" value="properties" style="vertical-align: text-bottom;"> Use HTML Image </span></label>
    <div class="controls">
        <div class="input-group iconpicker-container" style="display: table; position: relative;">
            <input class="icp icp-auto icon_picker form-control iconpicker-element iconpicker-input" value="<?php echo m6_h($iconClass); ?>" type="text" autocomplete="off">
            <span class="input-group-addon"><i class="fa <?php echo m6_h($iconClass); ?>"></i></span>
            <div class="iconpicker-popover popover"><div class="popover-title"><input type="search" class="form-control iconpicker-search" placeholder="Type to filter"></div><div class="popover-content"><div class="iconpicker"><div class="iconpicker-items"></div></div></div></div>
        </div>
        <input style="display: none;" type="text" name="icon" class="form-control" value="<?php echo m6_h($iconRaw); ?>">
        <span class="help-block">Icon used to represent this post type in member's dashboard sidebar menu</span>
    </div>
</div>
<?php endif; ?>

<?php if (m6_on($P, 'general', 'form')): ?>
<div class="control-group" style="display: block;">
    <label class="control-label"> Select Form to Use <a target="_blank" class="pull-right form_link permalink-a" href="formManager.php?form_search=<?php echo m6_h($formSlug); ?>" style="font-size: 12px;"><span>Edit Form</span> <i class="fa fa-external-link" aria-hidden="true"></i></a></label>
    <div class="controls" style="display: block;">
        <div class="select2-container form_to_use_select2" id="m6FormSelect"><a href="javascript:void(0)" class="select2-choice" tabindex="-1"><span class="select2-chosen"><?php echo m6_h($currentLabel); ?></span><span class="select2-arrow"><b></b></span></a>
            <div class="select2-drop"><div class="select2-search"><input type="text" autocomplete="off" class="select2-input"></div><ul class="select2-results"></ul></div></div>
        <select name="form_fields_name" class="form_to_use_select2 select2-offscreen" tabindex="-1">
            <?php if ($formSlug !== ''): ?><optgroup label="Currently Using"><option selected value="<?php echo m6_h($formSlug); ?>"><?php echo m6_h($currentLabel); ?></option></optgroup><?php endif; ?>
            <optgroup label="My Customized Forms"><?php foreach (($forms['customized'] ?? []) as $fi): ?><option value="<?php echo m6_h($fi['form_name']); ?>"<?php echo ($fi['form_name'] === $formSlug) ? ' selected' : ''; ?>><?php echo m6_h($formLabel($fi)); ?></option><?php endforeach; ?></optgroup>
            <optgroup label="Default Forms"><?php foreach (($forms['default'] ?? []) as $fi): ?><option value="<?php echo m6_h($fi['form_name']); ?>"<?php echo ($fi['form_name'] === $formSlug) ? ' selected' : ''; ?>><?php echo m6_h($formLabel($fi)); ?></option><?php endforeach; ?></optgroup>
        </select>
        <span class="help-block"> This will be the form used when publishing a post <br> IMPORTANT: You can only select forms that have the word <b>"Feature"</b> in the form name </span>
    </div>
</div>
<?php endif; ?>
<?php
if (m6_on($P, 'general', 'categories')) {
    echo m6_field(['type' => 'textarea', 'name' => 'feature_categories', 'label' => 'Post Categories', 'value' => (string)($S['feature_categories'] ?? ''), 'style' => 'width:100%;box-sizing: border-box;',
        'help' => 'Comma separated list of categories for this post type. (Ex: Category 1, Category 2, Category 3)']);
}
if (m6_on($P, 'general', 'photo_form')) {
    $photoForm = m6_sv($S, $P, 'photo_form_name');
    $pfLabel = 'Feature - Photo Fields [photo_fields]';
    // live: the picked form moves to a "Currently Using" optgroup and the label gets an "Edit Form" link
    $opts = ['' => '-- No Form Selected --'];
    if ($photoForm !== '') { $opts['Currently Using'] = [$photoForm => $pfLabel]; }
    $opts['My Customized Forms'] = [];
    $opts['Default Forms'] = $photoForm === '' ? ['photo_fields' => $pfLabel] : [];
    $pfLink = $photoForm === '' ? '' : ' <a target="_blank" class="pull-right form_link permalink-a photo_form_edit_link" href="formManager.php?form_search=' . m6_h($photoForm) . '" style="font-size: 12px;"> <span>Edit Form</span> <i class="fa fa-external-link" aria-hidden="true"></i> </a> ';
    echo m6_field(['type' => 'select', 'name' => 'photo_form_name', 'label' => 'Per-Photo Custom Fields Form', 'label_extra' => $pfLink, 'value' => $photoForm, 'options' => $opts, 'style' => 'display: block;',
        'attrs' => 'class="photo_form_select2"',
        'help' => ' Select the form that controls which fields appear on the per-photo edit screen (Manage Images page). The default form includes Title, Tags, and Description. Admins can add, remove, or reorder fields via the Form Builder. Custom fields save to users_meta per photo; native fields (title, keywords, desc) save to their standard columns. <br> IMPORTANT: Only forms with <b>"Feature - Photo Fields"</b> in the name will appear here. ']);
}
?>
<div class="clear"></div>
<?php echo m6_additional_rows('general', $S, $P); ?>
</div>
