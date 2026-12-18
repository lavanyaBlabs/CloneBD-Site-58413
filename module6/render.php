<?php
/**
 * module6/render.php - m6_render_edit_page(): full "Edit Post Type" screen for any post type.
 *   m6_render_edit_page(8, 'event');   m6_render_edit_page(12, 'property');
 */
declare(strict_types=1);

require_once __DIR__ . '/lib.php';

function m6_render_edit_page(int $dataId, ?string $presetKey = null): void {
    $S = getSavedSettings($dataId);
    $pdo = getDbConnection();
    if ($pdo) {
        try { // always_on is the source of truth for protection flags
            $st = $pdo->prepare('SELECT `always_on` FROM `data_categories` WHERE `data_id` = ? LIMIT 1');
            $st->execute([$dataId]);
            $ao = $st->fetchColumn();
            if ($ao !== false && $ao !== null) { $S['always_on'] = (string)$ao; }
        } catch (\Throwable $e) { /* keep cached value */ }
    }
    $presetKey = $presetKey ?: m6_preset_key_for($dataId, $S);
    $P = m6_preset($presetKey);
    $S = m6_overlay_saved($S, $pdo, $dataId, $P);
    $m6 = [
        'title' => 'Edit Post Type', 'data_id' => $dataId, 'preset' => $presetKey,
        'forms' => getFeatureFormsList($pdo), 'icons' => getFontAwesomePickerIcons(),
        'back' => 'postTypes.php?form_name=data_categories&method=View',
    ];
    $dir = __DIR__ . '/partials/';
    include $dir . 'head.php';
    echo "<body class=\"body m6-page\">\n";
    include $dir . 'shell_body.php';
    ?>
        <main class="main-content m6-main">
        <p class="website_time m6-buildbar"><span class="hidden_mobile"><span style="margin-right:10px;">Build Version: 4.0</span><span style="margin-right:10px;"><b>Website Time:</b> <?php echo m6_h((new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('D, M j Y g:i a')); ?> UTC+05:30</span><a href="javascript:void(0);" class="m6-sync-bd" data-data-id="<?php echo (int)$dataId; ?>" style="color: #0d9364; font-weight: 700; text-decoration: none; margin-right: 12px; font-size: 11.5px; display: inline-flex; align-items: center; gap: 5px;"><i class="fa fa-rotate"></i> Sync from BD</a><a title="Use this button to push recent website edits faster" href="#" class="admin-refresh-cache"><i class="bi bi-arrow-clockwise"></i> Refresh Live Site</a></span></p>
        <div class="splash-content m6" id="load-html" data-m6-data-id="<?php echo (int)$dataId; ?>">
            <div class="m6-top">
                <a href="<?php echo m6_h($m6['back']); ?>" class="back-button"><i class="fa fa-reply" aria-hidden="true"></i> Back</a>
                <div class="clear"></div>
                <hr class="header-hr">
                <div class="clear"></div>
                <div id="table-header-module">
                    <h2>Edit Post Type</h2>
                    <div id="irow_filter" class="dataTables_filter"><label><input type="search" class="content_search" placeholder="Search by Keyword" aria-controls="irow"></label></div>
                    <button type="button" class="btn-sync-bd-pt pull-right m6-sync-bd" id="btnSyncThisPostType" data-data-id="<?php echo (int)$dataId; ?>" style="height: 31px; margin-right: 8px; line-height: 10px;">
                        <i class="fa fa-rotate"></i> Sync from BD
                    </button>
                    <input type="button" style="height: 31px;line-height: 10px;" id="submitbutton" class="sbuttonwiz2 pull-right m6-save" value="Save Changes">
                </div>
                <div class="clear"></div>
            </div>
            <div class="form_module_div">
            <form action="save-post-type.php" id="myform" method="post" class="form-horizontal" autocomplete="off" onsubmit="return false;">
                <input type="hidden" name="data_id" value="<?php echo (int)$dataId; ?>">
                <input type="hidden" name="form" value="myform">
                <div class="control-group" for="data_name">
                    <label class="control-label" for="m6-data_name"><span class="required">* </span>Post Type Name</label>
                    <div class="controls">
                        <input type="text" name="data_name" id="m6-data_name" value="<?php echo m6_h(m6_val($S, ['data_name', 'post_type_name'])); ?>" class="form-control" required>
                        <span class="help-block">The unique name for this type of post. This will be used to reference this type of post throughout the site.</span>
                    </div>
                </div>
                <div class="profile-tabs" id="profile-tabs">
                    <ul class="main-tabs nav-tabs-bd">
                        <li class="active"><a href="#company">General Settings</a></li>
                        <li class=""><a href="#branding">Profile Page Design</a></li>
                        <li><a href="#settings">Search Results Design</a></li>
                        <li><a href="#detail">Detail Page Design</a></li>
                    </ul>
                    <?php
                    include $dir . 'tab_general.php';
                    include $dir . 'tab_profile.php';
                    include $dir . 'tab_search.php';
                    include $dir . 'tab_detail.php';
                    ?>
                    <div id="tab-notifications"></div>
                </div>
                <div class="form-actions">
                    <input type="button" value="Save Changes" class="sbuttonwiz2 m6-save">
                    <button type="button" class="btn-sync-bd-pt m6-sync-bd" data-data-id="<?php echo (int)$dataId; ?>" style="height: 34px; margin-left: 8px; line-height: 10px;">
                        <i class="fa fa-rotate"></i> Sync from BD
                    </button>
                </div>
            </form>
            </div>
        </div>
        </main>
        </div>
    <?php
    include $dir . 'foot.php';
}
