<?php
/**
 * module6/lib.php - reusable renderers for the BD "Edit Post Type" screen.
 * See module6/README.md for the full partial API.
 */
declare(strict_types=1);

if (!function_exists('m6_h')) {
    function m6_h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

/** Master default sidebars (BD core, never returned by Sidebar Manager). */
function m6_default_sidebars(): array {
    return ['Global Website Search', 'Member Profile Page', 'Member Search Result', 'Personal Post Feed', 'Post Search Result', 'Post Single Page'];
}

/** Sidebar Search Module widget names (BD > Toolbox > Widget Manager). */
function m6_search_modules(string $first = ''): array {
    $list = [
        'No Search Module - None', 'Bootstrap Theme - Search Module - Keyword Only',
        'Bootstrap Theme - Search Module - Keyword_Location', 'Bootstrap Theme - Search Module - Local Radius Search',
        'Bootstrap Theme - Search Module - Top Category Only', 'Bootstrap Theme - Search Module - Top_Category_Location',
        'Bootstrap Theme - Search Module - Top_Sub_Category', 'Bootstrap Theme - Search Module - Top_Sub_Location',
        'Bootstrap Theme - Search Module - Top_Sub_Sub-Sub_Category', 'Bootstrap Theme - Search Module - Top_Sub_Sub-Sub_Location',
        'Bootstrap Theme - Search Module - Sub Category Only', 'Bootstrap Theme - Search Module - Sub_Location',
        'Bootstrap Theme - Search Module - Sub_Sub_Sub_Location', 'Bootstrap Theme - Module - Member Article Search',
        'Bootstrap Theme - Module - Digital Products Search', 'Bootstrap Theme - Module - Audio Search',
        'Bootstrap Theme - Module - Blog Articles Search', 'Bootstrap Theme - Module - Classifieds Search',
        'Bootstrap Theme - Module - Coupons Search', 'Bootstrap Theme - Module - Discussion Search', 'Bootstrap Theme - Module - Event Search',
        'Bootstrap Theme - Module - Jobs Search', 'Bootstrap Theme - Module - Photo Albums Search',
        'Bootstrap Theme - Dynamic Category Filter - Top Level Category', 'Bootstrap Theme - Dynamic Category Filter - Top Level Category + Location',
        'Bootstrap Theme - Dynamic Category Filter - Top + Sub Level Category', 'Bootstrap Theme - Dynamic Category Filter - Top + Sub Level Category + Location',
        'Bootstrap Theme - Dynamic Category Filter - Sub + Sub-Sub Level Category', 'Bootstrap Theme - Dynamic Category Filter - Sub + Sub-Sub Level Category + Location',
        'Bootstrap Theme - Dynamic Category Filter - Top + Sub + Sub-Sub Level Category', 'Bootstrap Theme - Dynamic Category Filter - Top + Sub + Sub-Sub Level Category + Location',
        'Bootstrap Theme - Module - Products Search', 'Bootstrap Theme - Module - Property Search', 'Bootstrap Theme - Module - Videos Search',
        'Bootstrap Theme - Module - Reviews Search', 'Bootstrap Theme - Search Module - Custom 1', 'Bootstrap Theme - Search Module - Custom 2',
        'Bootstrap Theme - Search Module - Custom 3',
    ];
    if ($first !== '') { $list = array_merge([$first], array_values(array_diff($list, [$first]))); }
    return $list;
}

/** "Restore Default Code" master post-type list (value = master data_id). */
function m6_restore_options(): array {
    return ['157' => 'Classified', '148' => 'Community Article', '156' => 'Coupon', '173' => 'Discussion', '155' => 'Event', '154' => 'Job Listing', '147' => 'Member Listings'];
}

function m6_profile_order_options(): array {
    $o = ['0' => '0', '1' => '1 (Member Listings, list)', '2' => '2', '3' => '3 (Member Reviews)', '4' => '4 (Website Blog Article, Community Article)',
        '5' => '5 (SoundCloud Post)', '6' => '6 (Classified)', '7' => '7 (Coupon)', '8' => '8 (Event)', '9' => '9 (Job Listing)',
        '10' => '10 (Photo Album, Website - Digital Product)', '11' => '11 (Product)', '12' => '12 (Property)', '13' => '13 (Video)', '14' => '14 (Discussion)'];
    for ($i = 15; $i <= 24; $i++) { $o[(string)$i] = (string)$i; }
    $o['25'] = '25 (Sub Account)';
    $o['-1'] = 'Hide on Profile Pages';
    return $o;
}

/** "Order Results By" choices for a preset: $P['options']['order_by'] = list of [value, label]. */
function m6_order_by_options(array $P): array {
    $o = [];
    foreach (($P['options']['order_by'] ?? []) as $pair) { $o[(string)$pair[0]] = (string)$pair[1]; }
    return $o;
}
/** Value lookup helper: first non-empty key in $keys, else $default. */
function m6_val(array $S, $keys, string $default = ''): string {
    foreach ((array)$keys as $k) {
        if (isset($S[$k]) && $S[$k] !== '' && $S[$k] !== null) { return (string)$S[$k]; }
    }
    return $default;
}

/**
 * Render one BD control-group.
 * $f keys: type(text|select|radio|textarea|html|code-btn), name, label, help(html), value, options(array|[group=>[..]]),
 *          hidden(bool), class, style, label_extra(html), for, attrs(string), controls_style
 */
function m6_field(array $f): string {
    $type = $f['type'] ?? 'text';
    $name = (string)($f['name'] ?? '');
    $cls  = trim('control-group ' . ($f['class'] ?? ''));
    $style = (string)($f['style'] ?? '');
    if (!empty($f['hidden'])) { $style .= 'display: none;'; }
    $forAttr = isset($f['for']) ? ' for="' . m6_h($f['for']) . '"' : '';
    $out = '<div class="' . m6_h($cls) . '"' . $forAttr . ($style !== '' ? ' style="' . m6_h($style) . '"' : '') . '>';
    $label = (string)($f['label'] ?? '');
    $id = (string)($f['id'] ?? ($name !== '' ? 'm6-' . $name : ''));
    if ($label !== '' || !empty($f['label_extra'])) {
        $out .= '<label class="control-label"' . ($id !== '' && $type !== 'radio' ? ' for="' . m6_h($id) . '"' : '') . '>' . $label . ($f['label_extra'] ?? '') . '</label>';
    }
    $out .= '<div class="controls">';
    $val = (string)($f['value'] ?? '');
    switch ($type) {
        case 'text':
            $out .= '<input type="text" name="' . m6_h($name) . '" id="' . m6_h($id) . '" autocomplete="off" value="' . m6_h($val) . '" class="form-control">';
            break;
        case 'select':
            $out .= '<select name="' . m6_h($name) . '" id="' . m6_h($id) . '"' . (!empty($f['attrs']) ? ' ' . $f['attrs'] : '') . '>';
            foreach (($f['options'] ?? []) as $ov => $ol) {
                if (is_array($ol)) { // optgroup
                    $out .= '<optgroup label="' . m6_h($ov) . '">';
                    foreach ($ol as $gv => $gl) { $out .= '<option value="' . m6_h($gv) . '"' . ((string)$gv === $val ? ' selected' : '') . '>' . m6_h($gl) . '</option>'; }
                    $out .= '</optgroup>';
                } else {
                    $out .= '<option value="' . m6_h($ov) . '"' . ((string)$ov === $val ? ' selected' : '') . '>' . m6_h($ol) . '</option>';
                }
            }
            $out .= '</select>';
            break;
        case 'radio':
            foreach (['1' => 'Yes', '0' => 'No'] as $rv => $rl) {
                $out .= '<label class="radio-inline lmargin"><input type="radio" name="' . m6_h($name) . '" value="' . $rv . '"' . ($val === (string)$rv ? ' checked="checked"' : '') . '> ' . $rl . ' </label>';
            }
            break;
        case 'textarea':
            $out .= '<textarea rows="3" style="height: auto;" name="' . m6_h($name) . '" id="' . m6_h($id) . '" autocomplete="off">' . m6_h($val) . '</textarea>';
            break;
        case 'switch':
            $on = ($val === '1');
            $out .= '<input type="checkbox" class="selectYesNoCheckbox hidden" value="0" name="' . m6_h($name) . '"' . ($on ? ' checked' : '') . '>'
                . '<div class="yesNoSelectContainer"><div class="default"><label class="switch"><input type="checkbox" class="selectYesNoCheckbox" value="1" name="' . m6_h($name) . '"' . ($on ? ' checked' : '') . '><span class="slider round"></span></label></div></div>';
            break;
        case 'html':
            $out .= (string)($f['html'] ?? '');
            break;
    }
    if (!empty($f['help'])) { $out .= '<span class="help-block' . (($f['help_class'] ?? '') ? ' ' . $f['help_class'] : '') . '">' . $f['help'] . '</span>'; }
    $out .= '</div></div>';
    return $out;
}

function m6_fields(array $list): string {
    $o = '';
    foreach ($list as $f) { $o .= m6_field($f) . "\n"; }
    return $o;
}

/**
 * Code group (button "Click To View/Edit Code" + revision bar + hidden CodeMirror textareas).
 * $g: ['key'=>'profile','type'=>'profile_page'|'search_results'|'detail_page','label'=>'Profile Page Code',
 *      'button_id'=>..., 'textareas'=>[['name'=>'profile_header','label'=>'Page Header Code','rows'=>4,'short'=>true,'value'=>...],...],
 *      'restore_default'=>'155','restore_btn'=>'Restore','hidden_flag'=>'profile_code_hidden']
 */
function m6_code_group(array $g): string {
    $key = $g['key'];
    $o  = '<div id="button-' . m6_h($g['id'] ?? $key) . '-holder" class="control-group pull-left" data-m6-code-btn="' . m6_h($key) . '">';
    $o .= '<label class="control-label">' . $g['label'] . '</label><div class="controls">';
    $o .= '<a href="javascript:void(0);" class="sbuttonwiz4" id="' . m6_h($g['button_id']) . '" data-m6-code-open="' . m6_h($key) . '"><i class="fa fa-code fa-fw"></i> Click To View/Edit Code </a>';
    $o .= '<input type="hidden" name="' . m6_h($g['hidden_flag']) . '" value="1"></div></div>';
    if (!empty($g['clear_after_button'])) { $o .= '<div class="clear"></div>'; }
    $o .= '<div class="m6-codebar" id="table-header-module" data-m6-codebar="' . m6_h($key) . '" style="display:none;">';
    $o .= '<div class="bd-history" id="bd-history-' . m6_h($g['type']) . '"><div class="pull-left" id="restore-backup-dropdown">'
        . '<select id="backup_id_' . m6_h($key) . '" name="history_id_' . m6_h($key) . '" class="bulk_action backup_id select-sm" style="width:200px"><option value="" selected disabled>Select Revision</option></select>'
        . '<button type="button" class="sbuttonwiz6 sbuttonwiz-sm restore_backup" data-m6-load-revision="' . m6_h($key) . '"> Load Revision<i aria-hidden="true" class="fa fa-power"></i> </button></div></div>';
    $o .= '<div class="pull-right restore-default-code" id="' . m6_h($key) . '_restore_code"><select class="copy_from_master_' . m6_h($key) . '_select select-sm"><option value="0" disabled>Restore Default Code</option>';
    foreach (m6_restore_options() as $v => $l) { $o .= '<option value="' . $v . '"' . ((string)$v === (string)($g['restore_default'] ?? '') ? ' selected' : '') . '>' . m6_h($l) . '</option>'; }
    $o .= '</select> <button type="button" class="sbuttonwiz2 sbuttonwiz-sm perform_copy_btn" data-m6-restore="' . m6_h($key) . '"> ' . m6_h($g['restore_btn'] ?? 'Restore') . ' <i class="fa fa-angle-right fa-fw"></i></button><div class="clear"></div></div></div>';
    $o .= '<div class="clear"></div>';
    foreach ($g['textareas'] as $t) {
        $o .= '<div class="control-group" for="' . m6_h($t['name']) . '" style="display: none;" data-m6-code-group="' . m6_h($key) . '"><label class="control-label">' . $t['label'] . '</label><div class="controls">'
            . '<textarea rows="4" name="' . m6_h($t['name']) . '" autocomplete="off" class="codemirror' . (!empty($t['short']) ? ' short' : '') . '" id="m6-' . m6_h($t['name']) . '">' . m6_h($t['value'] ?? '') . '</textarea>'
            . (!empty($t['help']) ? '<span class="help-block form-field-help-block">' . $t['help'] . '</span>' : '') . '</div></div>';
    }
    return $o;
}

/** Additional Settings accordion wrapper. */
function m6_additional_section(string $inner, string $cls = ''): string {
    return '<div class="additional_section ' . m6_h($cls) . '"><h3> Additional Settings <a class="expand_module"><i class="fa fa-chevron-down"></i></a></h3>'
        . '<div class="additional_section_content ' . m6_h($cls) . '">' . $inner . '</div></div>';
}

/** Sidebar <select> (No Sidebar + Default Sidebars optgroup). */
function m6_sidebar_field(string $name, string $label, string $value, string $help): array {
    $opts = ['' => 'No Sidebar', 'Default Sidebars' => array_combine(m6_default_sidebars(), m6_default_sidebars())];
    return ['type' => 'select', 'name' => $name, 'label' => $label, 'value' => $value, 'options' => $opts, 'help' => $help, 'style' => 'display: block;'];
}

/** Recursive merge where lists REPLACE and associative arrays merge. */
function m6_merge(array $base, array $over): array {
    foreach ($over as $k => $v) {
        if (is_array($v) && isset($base[$k]) && is_array($base[$k]) && !array_is_list($v) && !array_is_list($base[$k])) { $base[$k] = m6_merge($base[$k], $v); }
        else { $base[$k] = $v; }
    }
    return $base;
}

/** All preset definitions (presets.php). */
function m6_presets(): array {
    static $all = null;
    if ($all === null) { $all = require __DIR__ . '/presets.php'; }
    return $all;
}

/** Resolved preset = _base merged with the type's entry (unknown keys fall back to 'default'). */
function m6_preset(string $key): array {
    $all = m6_presets();
    $own = $all[$key] ?? $all['default'] ?? [];
    $P = m6_merge($all['_base'], $own);
    $P['key'] = $key;
    return $P;
}

/** Preset key for a data_id / system_name. */
function m6_preset_key_for(int $dataId, array $S): string {
    $all = m6_presets();
    if (isset($all['_ids'][$dataId])) { return $all['_ids'][$dataId]; }
    $sys = strtolower((string)($S['system_name'] ?? ''));
    return $all['_system_names'][$sys] ?? 'default';
}

/** Is row $row enabled on tab $tab ('general'|'profile'|'search'|'detail') for this preset? */
function m6_on(array $P, string $tab, string $row): bool {
    return in_array($row, $P['tabs'][$tab]['rows'] ?? [], true);
}

/** Saved value -> preset default -> $fallback. $aliases = extra legacy keys to look at first. */
function m6_sv(array $S, array $P, string $name, array $aliases = [], string $fallback = ''): string {
    return m6_val($S, array_merge([$name], $aliases), (string)($P['defaults'][$name] ?? $fallback));
}


/**
 * Overlay what getSavedSettings() does not map onto $S: the post-type's users_meta rows (database=data_categories) for the keys this page
 * renders, plus (for presets that list them in 'blank_ok') genuinely empty data_categories columns (e.g. Sub Account has no sidebar/module).
 */
function m6_overlay_saved(array $S, $pdo, int $dataId, array $P): array {
    if (!$pdo) { return $S; }
    $metaKeys = ['search_priority_flag', 'photo_form_name', 'photo_gallery_videos', 'search_results_photo_slider', 'enable_map', 'enable_search_results_map', 'enable_price_slider', 'slider_min', 'slider_max', 'post_approval',
        'enable_global_search_results_post_setting', 'search_results_start_view', 'show_expire_post', 'post_type_cache_system', 'keyword_search_filter', 'enableLazyLoad',
        'category_order_by', 'sidebar_position_mobile', 'allow_post_links', 'profile_sidebar', 'category_sidebar', 'sidebar_search_module'];
    try {
        $r = $pdo->prepare('SELECT * FROM `data_categories` WHERE `data_id` = ? LIMIT 1');
        $r->execute([$dataId]);
        $row = $r->fetch(PDO::FETCH_ASSOC) ?: [];
        $st = $pdo->prepare("SELECT `key`, `value` FROM `users_meta` WHERE `database` = 'data_categories' AND `database_id` = ?");
        $st->execute([$dataId]);
        $meta = $st->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach ($metaKeys as $k) {
            if (isset($meta[$k]) && $meta[$k] !== '') { $S[$k] = (string)$meta[$k]; }
            elseif (isset($P['defaults'][$k]) && (string)($row[$k] ?? '') === '') { $S[$k] = (string)$P['defaults'][$k]; } // getSavedSettings() hard-codes Member-Listings fallbacks; use the type's own default
        }
        if (isset($S['enable_map'])) { $S['display_map_location'] = (string)$S['enable_map'] === '0' ? 'No' : 'Yes'; }
        if (isset($S['enable_search_results_map'])) { $S['display_google_map_option'] = (string)$S['enable_search_results_map'] === '0' ? 'No' : 'Yes'; }
        foreach (($P['blank_ok'] ?? []) as $k) {
            if (array_key_exists($k, $row) && (string)$row[$k] === '') {
                $S[$k] = '';
                if ($k === 'category_sidebar') { $S['sidebar_to_use'] = ''; }
            }
        }
    } catch (\Throwable $e) { /* keep $S */ }    return $S;
}
require_once __DIR__ . '/rows.php';



