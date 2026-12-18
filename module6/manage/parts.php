<?php
/**
 * module6/manage/parts.php - markup builders for the Manage Posts screen.
 * Every function takes a preset (m6a_preset()) and returns an HTML string.
 */
declare(strict_types=1);

/** Header bar (#table-header-module): post-type picker + bulk actions. */
function m6a_toolbar(array $P, array $types): string {
    $cur = $P['name'] . ($P['rows'] ? ' (' . count($P['rows']) . ')' : '');
    $li = '';
    foreach ($types as $t) {
        $count = $t['id'] === $P['data_id'] ? count($P['rows']) : (int)$t['count'];
        $label = $t['name'] . ($count ? ' (' . $count . ')' : '');
        $li .= '<li data-type="' . (int)$t['type'] . '" data-id="' . (int)$t['id'] . '" data-name="' . m6_h($label) . '"' . ($t['id'] === $P['data_id'] ? ' class="active"' : '') . '>'
            . '<a data-total="' . $count . '" href="viewPosts.php?data_id=' . (int)$t['id'] . '" title="' . m6_h($t['full'] ?? $t['name']) . '">'
            . '<span class="feature_name">' . m6_h($t['name']) . '</span> <span class="post_count">' . ($count ? '(' . $count . ')' : '') . '</span><div class="clear"></div></a></li>';
    }
    $total = count($P['rows']);
    return '<div id="table-header-module" style="position: relative">'
        . '<ul class="main-tabs content-tabs pull-right select-post-filter">'
        . '<span style="line-height: 30px;font-weight:bold;vertical-align:middle;margin-right:5px;">Select Post Type:</span>'
        . '<div class="action-links-container sbuttonwiz7 single-column-action-links">'
        . '<span class="current_filtered_post_type">' . m6_h($cur) . '</span> <i aria-hidden="true" class="fa fa-caret-down"></i>'
        . '<div style="min-width: 200px; " class="action-links features_posts_count">' . $li . '</div></div></ul>'
        . '<div class="bulk-action pull-left"><div id="bottom-actions">'
        . '<select class="select-sm bulk_action bulk_action-select pull-left" name="action" id="bulk-action-type">'
        . '<option value="">Bulk Actions</option><option value="publishm">Set to Published</option><option value="draftm">Set to Unpublished</option>'
        . '<option value="movem">Assign New Author</option><option value="changeCategorym">Change Category</option><option value="deletem">Delete</option></select> '
        . '<a href="#" class="sbuttonwiz6 sbuttonwiz-sm btn-apply-all pull-left perform-bulk"> Apply </a> '
        . '<a href="javascript:void(0);" class="select-all-results select-all" style="display:none;"><i class="fa fa-square-o"></i> Select All <span class="total-count">' . $total . '</span></a> '
        . '<a href="javascript:void(0);" class="select-all-results red-bg deselect-all" style="display:none;"><i class="fa fa-check-square-o"></i> Deselect All <span class="total-count">' . $total . '</span></a>'
        . '</div></div></div>';
}

/** Filter/sort/search toolbars + results table + pagination (inside #irow_wrapper). */
function m6a_listing(array $P): string {
    $h = '<div class="toolbar filter"><select class="post_status_select select-sm" name="post_status">'
        . '<option value=""> Filter By Status</option><option value="1"> Published</option><option value="0"> Not Published</option>'
        . '<option value="3"> Pending Approval</option><option value="featured"> Featured Post</option><option value="expired"> Expired</option></select></div>'
        . '<div class="toolbar sort"><select class="sort_by_select select-sm" name="sort_by">'
        . '<option value=""> Sort By</option><option value="name_a_z"> Name A - Z</option><option value="name_z_a"> Name Z - A</option>'
        . '<option value="newest"> Creation Date (Newest First)</option><option value="oldest"> Creation Date (Newest Last)</option>'
        . '<option value="most_comments"> Most Comments</option><option value="most_likes"> Most Likes</option><option value="least_likes"> Least Likes</option>'
        . '<option value="most_views"> Most Views</option><option value="least_views"> Least Views</option></select></div>'
        . '<div id="irow_filter" class="dataTables_filter"><label><input type="search" class="" placeholder="Search by Keyword" aria-controls="irow"></label></div>'
        . '<div id="irow_processing" class="dataTables_processing" style="display: none;">Processing...</div>';
    // DataTables writes explicit th widths at init; presets carry them (col_widths) so auto-layout matches live
    $cw = $P['col_widths'] ?? [];
    $w = static fn(int $i): string => isset($cw[$i]) ? ' style="width: ' . (int)$cw[$i] . 'px;"' : '';
    $h .= '<table id="irow" class="regtext dataTable no-footer" role="grid"><thead><tr role="row">'
        . '<th class="one-percent-width center sorting_disabled"' . $w(0) . '><input type="checkbox" class="toggle-all"></th>'
        . '<th class="sorting_disabled"' . $w(1) . '>Actions</th><th class="sorting_disabled"' . $w(2) . '>Thumbnail</th><th class="sorting_disabled"' . $w(3) . '>Post Details</th></tr></thead><tbody>';
    if (!$P['rows']) {
        $empty = $P['empty_message'] ?? 'No data available in table';
        $h .= '<tr class="odd"><td valign="top" colspan="4" class="dataTables_empty">' . m6_h($empty) . '</td></tr>';
    }
    foreach ($P['rows'] as $i => $r) {
        $h .= m6a_row($P, $r, $i % 2 === 0 ? 'odd' : 'even');
    }
    $h .= '</tbody></table>';
    $n = count($P['rows']);
    $h .= '<div class="dataTables_info" id="irow_info" role="status" aria-live="polite">'
        . ($n ? 'Showing 1 to ' . $n . ' of ' . $n . ' entries' : 'Showing 0 to 0 of 0 entries') . '</div>';
    $h .= '<div class="dataTables_paginate paging_simple_numbers" id="irow_paginate"><a class="paginate_button previous disabled" id="irow_previous">Previous</a>'
        . '<span><a class="paginate_button current">1</a></span><a class="paginate_button next disabled" id="irow_next">Next</a></div>';
    return $h;
}

/** One post row (checkbox | actions + author card | thumbnail | details). */
function m6a_row(array $P, array $r, string $cls): string {
    $a = $r['author'];
    $id = (int)$r['id'];
    $urlInfo = function_exists('bd_get_post_type_urls') 
        ? bd_get_post_type_urls((int)($P['data_id'] ?? 0), $id) 
        : null;
    if ($urlInfo && !empty($urlInfo['detail_url'])) {
        $url = $urlInfo['detail_url'];
    } else {
        $siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $httpHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $localhostBase = $scheme . '://' . $httpHost . $siteBase;
        $url = $localhostBase . '/' . ltrim((string)($P['prefix'] ?? ''), '/') . '/' . ltrim((string)($r['slug'] ?? (string)$id), '/');
    }
    $published = (int)$r['status'] === 1;
    $statusLabel = $published ? 'Published' : 'Expired';

    $links = '<a href="' . m6_h($url) . '" target="_blank"><i class="bi bi-box-arrow-up-right fa-fw"></i> View Post</a>';
    $links .= $published
        ? '<a href="#" class="individualUpdate unpublish"><i class="bi bi-arrow-counterclockwise fa-fw"></i> Set to Unpublished</a>'
        : '<a href="#" class="individualUpdate publish "><i class="bi bi-check-circle fa-fw"></i> Set to Published</a>';
    $links .= '<a href="#" class="individualUpdate moveOwnership"><i class="bi bi-person-plus fa-fw"></i> Assign New Author </a>';
    if (!empty($r['img_edit'])) {
        $links .= '<a href="#" class="individualUpdate editImage" post-table="' . m6_h($P['table']) . '" post-id="' . $id . '"'
            . ' data-img="' . m6_h($r['thumb']) . '"><i class="bi bi-card-image fa-fw"></i> Edit Image Data</a>';
    }
    $links .= '<a href="#" class="individualUpdate changeFilename" post-table="' . m6_h($P['table']) . '" post-id="' . $id . '" post-data-type="' . (int)$P['data_type'] . '"'
        . ' post-filename="' . m6_h($r['slug']) . '" data-category-url="' . m6_h($P['prefix']) . '"><i class="bi bi-link-45deg fa-fw"></i> Customize URL</a>'
        . '<hr> <a href="#" class="deleterow action-link-delete" data-value="' . $id . '|' . m6_h($P['table']) . '|' . m6_h($P['pk']) . '"><i class="bi bi-x-circle fa-fw"></i> Delete</a>';

    $memberLinks = [
        ['fa-user-circle', 'View Account'], ['fa-external-link', 'Live Profile'], ['fa-pencil-square-o', 'Quick Edit'],
        ['fa-external-link', 'Member Login'], ['fa-share-square-o', 'Email Member'],
    ];
    $ml = '';
    foreach ($memberLinks as $m) {
        $ml .= '<a href="#" target="_blank"><small><i class="fa ' . $m[0] . ' fa-fw" aria-hidden="true"></i></small> ' . $m[1] . '</a> ';
    }

    $dates = '';
    $map = ['created' => 'Created:', 'last_edit' => 'Last Edit:', 'start' => 'Start/Publish:', 'end' => 'End/Expire:'];
    foreach ($P['dates'] as $d) {
        if ($d === 'id') { $dates .= '<li><b>ID:</b> ' . $id . '</li> '; }
        else { $dates .= '<li><b>' . $map[$d] . '</b> ' . m6_h($r[$d] ?? '') . '</li> '; }
    }
    $sx = $P['sticky'] ? 'true' : 'false';

    return '<tr role="row" class="' . $cls . '" data-post-id="' . $id . '">'
        . '<td><input type="checkbox" name="select[]" value="' . $id . '|' . m6_h($P['table']) . '|' . m6_h($P['pk']) . '|' . (int)$a['id'] . '" class="check-bulk"></td>'
        . '<td><div class="th-mod" style="padding: 7px 10px;">'
        . '<a href="' . ($P['key'] === 'property' ? 'account/properties/newgroup.php?user_id=' . (int)$a['id'] . '&amp;group_id=' : 'account/events/add.php?user_id=' . (int)$a['id'] . '&amp;post_id=') . $id . '" class="sbuttonwiz white-bg btn-sm" target="_blank">Edit Post <small><i class="fa fa-external-link"></i></small></a>'
        . '<div class="action-links-container single-column-action-links">Actions <i style="margin-top:0" class="fa fa-caret-down" aria-hidden="true"></i>'
        . '<div class="action-links position-left">' . $links . '</div></div></div>'
        . '<table class="regtext post-data' . ($P['key'] === 'property' ? ' m6a-plan-block' : '') . '"><tbody>'
        . '<tr><td style="line-height:1.3em"><small><b>Author\'s Membership Plan</b></small><br><a href="#">' . m6_h($a['plan']) . '</a></td></tr>'
        . '<tr><th><div class="action-links-container" style="width: 100%;box-sizing: border-box;min-width:250px;">'
        . '<div class="member-image"><img src="' . m6_h($a['img']) . '" alt=""></div>'
        . ($P['key'] === 'event'
            ? ' <span title="' . m6_h($a['name']) . '">' . m6_h($a['name']) . '</span> '
            : '<span title="' . m6_h($a['name']) . '"> ' . m6_h($a['name']) . ' </span>')
        . '<small style="float:right"> #' . (int)$a['id'] . ' <i style="font-size: 12px;margin-top: 0;" class="fa fa-caret-down" aria-hidden="true"></i></small>'
        . '<div class="action-links">' . $ml . '</div><div class="clear"></div></div></th></tr>'
        . '</tbody></table></td>'
        . '<td><img src="' . m6_h($r['thumb']) . '" class="row-image" alt=""></td>'
        . '<td><span class="post-status post-status-' . (int)$r['status'] . '">' . $statusLabel . '</span> <div class="clear"></div>'
        . '<strong style="font-size:1.2em"><a target="_blank" href="' . m6_h($url) . '">' . m6_h($r['title']) . '<span style="font-size:10px;margin-left:5px;"><i class="fa fa-external-link"></i></span></a></strong>'
        . '<hr style="margin:5px 0;"> <small>' . m6_h($r['desc']) . '</small> <div class="clear" style="margin-bottom:10px;"></div>'
        . '<ul class="dates"> ' . $dates . '</ul>'
        . '<div class="featured-post"><i class="fa fa-question-circle menuSelectHelp" data-placement="top" data-toggle="popover" data-trigger="hover"'
        . ' data-content="Checking this box will force this post to <br> display at the top of the search results." aria-hidden="true" style="color: #72afd9;"></i> '
        . '<label> <input style="vertical-align: text-top;margin-top: 1px;" id="checkbox-' . $id . '-' . $sx . '" type="checkbox"> Set As Featured Post </label> '
        . '<input id="date-picker-' . $id . '-' . $sx . '" placeholder="Set End Date" type="text" value="" class="form-control input-sm sticky_post_picker" name="">'
        . ' <a title="Clear End Date" href="javascript:" class="delete_image" style="display:none;"><i aria-hidden="true" class="fa fa-times"></i> <span style="font-size:10px;">Clear</span></a>'
        . '</div></td></tr>';
}

/** All modal dialogs (hidden until manage.js opens them). Post-type options come from $types. */
function m6a_modals(array $P, array $types): string {
    $opts = '<option>Select Post Type</option>';
    foreach ($types as $t) {
        $opts .= '<option value="' . (int)$t['id'] . '">' . m6_h($t['full'] ?? $t['name']) . ' [ID #' . (int)$t['id'] . ']</option>';
    }
    $s2 = static fn(string $name): string =>
        '<div class="m6a-s2" data-name="' . $name . '"><div class="m6a-s2-choice"><span class="m6a-s2-chosen">Search for a Member</span></div>'
        . '<div class="m6a-s2-drop"><input type="text" autocomplete="off" spellcheck="false"><ul class="m6a-s2-results"><li class="none">Please enter 1 or more characters</li></ul></div></div>';
    $dc = '/' . $P['prefix'] . '/';
    return '<div class="m6a-overlay" id="m6a-overlay"></div>'
        . '<div class="m6a-modal" id="m6a-publish" role="alertdialog" aria-modal="true"><h2>What Do You Want to Publish?</h2>'
        . '<div class="m6a-p"><select class="data_id" style="margin-top: 16px; font-size: 14px;">' . $opts . '</select>'
        . '<div class="member_select" style="margin-top: 16px;"><b class="m6a-member-title">Which Member Will Be The Author?</b>' . $s2('publishing_member') . '</div></div>'
        . '<button type="button" class="m6a-btn confirm">Login To Create Post <small><i class="fa fa-external-link" aria-hidden="true"></i></small></button>'
        . '<button type="button" class="m6a-btn cancel">No, cancel</button></div>'
        . '<div class="m6a-modal" id="m6a-assign" role="alertdialog" aria-modal="true"><h2>Assign New Author</h2>'
        . '<div class="m6a-p"><div style="margin-top:16px;text-align:left"><label style="display:block;text-align:center;font-size:13px;font-weight:600;line-height:20px;">Enter New Owner\'s Name or Member ID</label>'
        . str_replace('class="m6a-s2"', 'class="m6a-s2" style="margin-top:12px"', $s2('new_member')) . '</div></div>'
        . '<button type="button" class="m6a-btn confirm">Yes, continue</button><button type="button" class="m6a-btn cancel">No, cancel</button></div>'
        . '<div class="m6a-modal" id="m6a-url" role="alertdialog" aria-modal="true"><h2>Post URL Settings</h2>'
        . '<div class="m6a-p"><div class="select_url_type_container"><select class="url_type"><option value="default">Use Default Post URL</option><option value="custom">Use Custom Post URL</option></select></div>'
        . '<div class="url_container"><span class="dc_filename">' . m6_h($dc) . '</span> <input class="post_filename not-allowed" type="text" disabled placeholder="custom-post-url" value="" name="post_custom_url"></div>'
        . '<span class="changeFilename_helptext"><b>Default URL:</b> URL updates based on the post\'s title <br><b>Custom URL:</b> Set a custom static URL for this Post</span></div>'
        . '<button type="button" class="m6a-btn confirm">Save Changes</button><button type="button" class="m6a-btn cancel">Cancel</button></div>'
        . '<div class="m6a-modal" id="m6a-image" role="alertdialog" aria-modal="true"><h2>Update Image Data</h2>'
        . '<div class="m6a-p"><div class="img-data-container"><div class="active"><div class="active-image"><img src="" alt=""></div>'
        . '<div class="active-inputs"><div class="filename-container"><label>Image Filename</label><div class="input-group">'
        . '<input type="text" class="input-sm" placeholder="Enter Image Filename" value="" name="filename"><div class="input-group-append">'
        . '<span class="input-group-text restore" title="Revert Original"><i class="fa fa-undo" aria-hidden="true"></i></span><span class="input-group-text img-ext">.png</span></div></div></div>'
        . '<div class="label-container"><label>Alt Tag</label><input type="text" class="input-sm" placeholder="Enter Alt Tag" value="" name="alt"></div></div></div></div></div>'
        . '<button type="button" class="m6a-btn confirm">Save Changes</button><button type="button" class="m6a-btn cancel">Cancel</button></div>'
        . '<div class="m6a-modal" id="m6a-delete" role="alertdialog" aria-modal="true"><div class="m6a-icon-warning"></div><h2>Are You Sure?</h2>'
        . '<div class="m6a-p" style="margin-bottom:12px">The post will be deleted and this action cannot be undone</div>'
        . '<button type="button" class="m6a-btn confirm danger">Yes, continue</button><button type="button" class="m6a-btn cancel">No, cancel</button></div>';
}
