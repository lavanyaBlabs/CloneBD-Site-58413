<?php
// viewPosts.php - admin "My Content > Manage Posts" (frontend UI, module6/manage_posts.php).
//   viewPosts.php?data_id=8   Event        viewPosts.php?data_id=12  Property
declare(strict_types=1);
require_once __DIR__ . '/config.php';
requireAdminSession();
require_once __DIR__ . '/module6/manage_posts.php';

$dataId = (int)($_GET['data_id'] ?? $_GET['typeId'] ?? 15);
m6a_render_manage_page($dataId > 0 ? $dataId : 15);
