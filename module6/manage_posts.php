<?php
/**
 * module6/manage_posts.php - admin "My Content > Manage Posts" (viewPosts.php) screen.
 *
 *   m6a_render_manage_page(8);    // Event
 *   m6a_render_manage_page(12);   // Property
 *
 * Frontend UI only: rows come from module6/manage/presets.php (m6a_preset()).
 * Reuses module6/partials (head / shell_body) unchanged; extra CSS/JS and the
 * "Manage Posts" nav state are injected by post-processing the captured output so
 * the shared partials do not need to be edited.
 */
declare(strict_types=1);

require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/manage/presets.php';
require_once __DIR__ . '/manage/parts.php';

function m6a_render_manage_page(int $dataId): void {
    $P = m6a_preset($dataId);
    $types = m6a_post_types();
    $mt = static fn(string $f): string => (string)(@filemtime(dirname(__DIR__) . '/' . $f) ?: time());
    $m6 = [
        'title' => 'Manage Posts', 'data_id' => $dataId, 'preset' => $P['key'],
        'icons' => [],
    ];
    $dir = __DIR__ . '/partials/';

    ob_start();
    include $dir . 'head.php';
    $head = (string)ob_get_clean();
    $head = str_replace(
        '</head>',
        '    <link rel="stylesheet" href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/font-awesome/css/font-awesome.min.css">' . "\n"
        . '    <link rel="stylesheet" href="module6/manage.css?v=' . $mt('module6/manage.css') . '">' . "\n</head>",
        $head
    );
    echo $head;
    echo "<body class=\"body m6-page\">\n";

    ob_start();
    include $dir . 'shell_body.php';
    $shell = (string)ob_get_clean();
    // "Manage Posts" becomes the selected sub-menu entry and links to this page.
    $shell = str_replace(
        [
            '<li class="submenu-item"><a href="javascript:void(0)">Manage Posts</a></li>',
            '<li class="submenu-item selected"><a href="postTypes.php?form_name=data_categories&method=View">Edit Post Settings</a></li>',
        ],
        [
            '<li class="submenu-item selected"><a href="viewPosts.php">Manage Posts</a></li>',
            '<li class="submenu-item"><a href="postTypes.php?form_name=data_categories&method=View">Edit Post Settings</a></li>',
        ],
        $shell
    );
    echo $shell;
    ?>
        <main class="main-content m6-main">
        <p class="website_time m6-buildbar"><span class="hidden_mobile"><span style="margin-right:10px;">Build Version: 4.0</span><span style="margin-right:10px;"><b>Website Time:</b> <?php echo m6_h((new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('D, M j Y g:i a')); ?> UTC+05:30</span><a title="Use this button to push recent website edits faster" href="#" class="admin-refresh-cache"><i class="bi bi-arrow-clockwise"></i> Refresh Live Site</a></span></p>
        <div class="splash-content m6 m6a" id="load-html" data-m6a-data-id="<?php echo (int)$dataId; ?>">
            <div style="display: inline-block; width: 100%;">
                <p class="alert alert_info" style="margin:0;"><i class="fa fa-info-circle"></i><b>Manage Posts</b> – View, edit and delete content published by members (e.g. events, articles, etc)</p>
                <a style="margin-left: 10px;" class="publish_new_post sbuttonwiz pull-right" href="#">Publish New Post <i style="margin-left:2px;" class="fa fa-plus" aria-hidden="true"></i></a>
                <div class="action-links-container single-column-action-links container-lg" style="margin-right: 10px;">
                    <i aria-hidden="true" class="fa fa-folder-open fa-fw"></i> List Actions <i aria-hidden="true" class="fa fa-caret-down pull-right"></i>
                    <div class="action-links" style="text-align: left;width: 255px;border-radius: 0 0 5px 5px;">
                        <a id="import-single-post" href="#"><i aria-hidden="true" class="fa fa-upload fa-fw"></i> Import Posts via CSV File</a>
                        <a href="javascript:void(0)" class="m6a-export"><i aria-hidden="true" class="fa fa-external-link fa-fw"></i> Export List of Current Results</a>
                        <a href="#"><i aria-hidden="true" class="fa fa-refresh fa-fw"></i> Sync Posts with Google Maps</a>
                        <div id="download-file" style="width: 0;height: 0;"></div>
                        <a class="fetch_unassigned_posts"><i style="margin-right:2px;" class="fa fa-refresh" aria-hidden="true"></i> Check for Unassigned Posts</a>
                    </div>
                </div>
                <div class="clear"></div>
            </div>
            <div class="clear"></div>
            <hr class="header-hr">
            <div class="tabs-container settings_page">
                <?php echo m6a_toolbar($P, $types); ?>
                <div id="irow_wrapper" class="dataTables_wrapper no-footer">
                    <?php echo m6a_listing($P); ?>
                </div>
            </div>
        </div>
        </main>
        </div>
    <?php
    echo m6a_modals($P, $types);

    // partials/foot.php loads CodeMirror + module6.js (edit-screen only); this screen needs just manage.js.
    echo '<script src="module6/manage.js?v=' . $mt('module6/manage.js') . "\"></script>\n</body>\n</html>\n";
}
