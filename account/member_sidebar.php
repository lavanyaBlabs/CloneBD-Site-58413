<?php
// account/member_sidebar.php - Reusable Brilliant Directories Member Left Sidebar Component
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}

require_once __DIR__ . '/../config.php';
if (file_exists(__DIR__ . '/../bd_template_helpers.php')) {
    require_once __DIR__ . '/../bd_template_helpers.php';
}

$siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';

// 1. Resolve User & Session Context
$userId = (int)($userId ?? $_SESSION['user_id'] ?? 0);
if ($userId <= 0 && !empty($_SESSION['member_logged_in'])) {
    $userId = (int)($_SESSION['user_id'] ?? 0);
}

if (!isset($pdo) || !$pdo) {
    $pdo = getDbConnection();
}

// Ensure plan context is loaded
if (empty($planCtx) && $pdo && $userId > 0 && function_exists('bd_get_member_plan_context')) {
    $planCtx = bd_get_member_plan_context($userId, $pdo);
}

if (!isset($plan) || !is_array($plan)) {
    $plan = $planCtx['plan'] ?? [];
}
if (!isset($planName) || $planName === '') {
    $planName = $planCtx['plan_name'] ?? 'Standard Member';
}

if (!isset($userName) || $userName === '') {
    $userName = $_SESSION['user_name'] ?? 'Member';
    if ($pdo && $userId > 0) {
        try {
            $stU = $pdo->prepare("SELECT first_name, last_name, company, filename FROM users_data WHERE user_id = ? LIMIT 1");
            $stU->execute([$userId]);
            $uRow = $stU->fetch(PDO::FETCH_ASSOC);
            if ($uRow) {
                $f = trim(($uRow['first_name'] ?? '') . ' ' . ($uRow['last_name'] ?? ''));
                $userName = $f ?: ($uRow['company'] ?? $userName);
                if (empty($userFilename) && !empty($uRow['filename'])) {
                    $userFilename = $uRow['filename'];
                }
            }
        } catch (\Throwable $e) {}
    }
}

if (!isset($userFilename) || $userFilename === '') {
    $userFilename = $_SESSION['user_data']['filename'] ?? '';
    if (empty($userFilename) && $pdo && $userId > 0) {
        try {
            $stF = $pdo->prepare("SELECT filename FROM users_data WHERE user_id = ? LIMIT 1");
            $stF->execute([$userId]);
            $userFilename = $stF->fetchColumn() ?: '';
        } catch (\Throwable $e) {}
    }
}

// Avatar resolution
$defaultAvatarPlaceholder = 'https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png';
if (!isset($avatarFallbackUrl) || empty($avatarFallbackUrl)) {
    $avatarFallbackUrl = $defaultAvatarPlaceholder;
}

if (!isset($avatarPath) || empty($avatarPath)) {
    $avatarFile = '';
    $logoFile = '';
    if ($pdo && $userId > 0) {
        try {
            $stmtP = $pdo->prepare("SELECT file FROM users_photo WHERE user_id = ? AND type = 'photo' ORDER BY photo_id DESC LIMIT 1");
            $stmtP->execute([$userId]);
            $avatarFile = $stmtP->fetchColumn() ?: '';
        } catch (\Throwable $e) {}
        try {
            $stmtL = $pdo->prepare("SELECT file FROM users_photo WHERE user_id = ? AND type = 'logo' ORDER BY photo_id DESC LIMIT 1");
            $stmtL->execute([$userId]);
            $logoFile = $stmtL->fetchColumn() ?: '';
        } catch (\Throwable $e) {}
    }

    if (!empty($avatarFile)) {
        if (file_exists(__DIR__ . '/../pictures/profile/' . $avatarFile)) {
            $avatarPath = $siteBase . '/pictures/profile/' . $avatarFile . '?v=' . filemtime(__DIR__ . '/../pictures/profile/' . $avatarFile);
        } else {
            $avatarPath = 'https://stitchshe.directoryup.com/pictures/profile/' . $avatarFile;
        }
        $avatarFallbackUrl = 'https://stitchshe.directoryup.com/pictures/profile/' . $avatarFile;
    } elseif (!empty($logoFile)) {
        if (file_exists(__DIR__ . '/../logos/profile/' . $logoFile)) {
            $avatarPath = $siteBase . '/logos/profile/' . $logoFile . '?v=' . filemtime(__DIR__ . '/../logos/profile/' . $logoFile);
        } else {
            $avatarPath = 'https://stitchshe.directoryup.com/logos/profile/' . $logoFile;
        }
        $avatarFallbackUrl = 'https://stitchshe.directoryup.com/logos/profile/' . $logoFile;
    } else {
        $avatarPath = $defaultAvatarPlaceholder;
        $avatarFallbackUrl = $defaultAvatarPlaceholder;
    }
}

if (!isset($publicListingUrl) || empty($publicListingUrl)) {
    $publicListingUrl = !empty($userFilename)
        ? ($siteBase . '/' . ltrim($userFilename, '/'))
        : ($siteBase . '/profile_view.php?user_id=' . $userId);
}

// Plan flags & helper
if (!isset($planFlag) || !is_callable($planFlag)) {
    $planFlag = static function (string $key, bool $default = true) use ($plan): bool {
        if (!is_array($plan) || !array_key_exists($key, $plan) || $plan[$key] === '' || $plan[$key] === null) {
            return $default;
        }
        $v = strtolower(trim((string)$plan[$key]));
        return ($v === '1' || $v === 'yes' || $v === 'true');
    };
}

$showManageListing   = $showManageListing ?? $planFlag('show_dashboard_manage_listing', true);
$showProfileStats    = $showProfileStats ?? (!empty($planCtx['allow_profile_stats']));
$allowAnyPhotoUpload = $allowAnyPhotoUpload ?? (!empty($planCtx['allow_any_photo_upload']));
$allowListingDetails = $allowListingDetails ?? (!empty($planCtx['allow_listing_details']));
$allowAboutTab       = $allowAboutTab ?? (!empty($planCtx['allow_about_tab']));
$showBusinessToolkit = $showBusinessToolkit ?? (!empty($planCtx['allow_business_toolkit']) || $planFlag('show_business_toolkit', false));
$hideNotifications   = $hideNotifications ?? $planFlag('hide_notifications', false);

if (!isset($canPostIds) || !is_array($canPostIds)) {
    $canPostIds = $planCtx['post_rules']['can_post_ids'] ?? [];
}
if (!isset($canPublishDataId) || !is_callable($canPublishDataId)) {
    $hasConfiguredCanPost = !empty($plan['__found']) && trim((string)($plan['data_settings'] ?? '')) !== '';
    $canPublishDataId = static function (int $did) use ($hasConfiguredCanPost, $canPostIds): bool {
        return !$hasConfiguredCanPost || in_array($did, $canPostIds, true);
    };
}

// Bookmark Favorite (post_bookmark_favorites_active / fav_button / data_id 4)
if (!isset($showBookmarkFavorites)) {
    if (empty($plan) && $pdo && $userId > 0) {
        try {
            $stSub = $pdo->prepare("SELECT subscription_id FROM users_data WHERE user_id = ? LIMIT 1");
            $stSub->execute([$userId]);
            $resolvedSubId = (int)$stSub->fetchColumn();
            if ($resolvedSubId > 0 && function_exists('getSubscription')) {
                $plan = getSubscription($resolvedSubId, [], true);
            }
        } catch (\Throwable $e) {}
    }

    $rawPlanDataSettings = (string)($plan['data_settings'] ?? '');
    $planDataSettingsIds = array_values(array_filter(array_map('trim', explode(',', $rawPlanDataSettings)), static fn($v) => $v !== '' && $v !== '0'));
    $hasDataId4 = in_array('4', $planDataSettingsIds, true) || in_array(4, $canPostIds, true);
    $favButtonVal = (string)($plan['fav_button'] ?? '');
    $isFavButtonEnabled = ($favButtonVal === '1' || strtolower($favButtonVal) === 'yes' || strtolower($favButtonVal) === 'true');
    $explicitFav = $plan['post_bookmark_favorites_active'] ?? ($plan['bookmark_favorites_active'] ?? null);

    if ($explicitFav !== null) {
        $showBookmarkFavorites = ($explicitFav === '1' || $explicitFav === 1 || $explicitFav === true || strtolower((string)$explicitFav) === 'yes');
    } else {
        $showBookmarkFavorites = ($isFavButtonEnabled || $hasDataId4);
    }
}

if (!isset($postCounts) || !is_array($postCounts)) {
    $postCounts = ($pdo && $userId > 0 && function_exists('bd_get_member_post_counts'))
        ? bd_get_member_post_counts($userId, $pdo)
        : ['by_data_id' => [], 'leads' => 0, 'reviews' => 0, 'favorites' => 0];
}
if (!isset($byDataId) || !is_array($byDataId)) {
    $byDataId = $postCounts['by_data_id'] ?? [];
}

// Dynamic Post Sidebar Icons Resolution (General Settings -> Post Sidebar Icon)
// Excludes Member Listing (data_id=1). Zero hardcoded icon mappings.
$sidebarPostTypeIcons = [];
if ($pdo) {
    try {
        $stIcons = $pdo->query("SELECT data_id, icon FROM data_categories WHERE data_id > 1");
        if ($stIcons) {
            while ($rowIcon = $stIcons->fetch(PDO::FETCH_ASSOC)) {
                $did = (int)$rowIcon['data_id'];
                $sidebarPostTypeIcons[$did] = trim((string)($rowIcon['icon'] ?? ''));
            }
        }
    } catch (\Throwable $e) {}
}

$formatIconTag = static function (string $val): string {
    $val = trim($val);
    if ($val === '') {
        return '';
    }
    if (strpos($val, '<') !== false) {
        return $val;
    }
    $parts = preg_split('/\s+/', $val);
    $hasPrefix = false;
    foreach ($parts as $p) {
        if ($p === 'fa' || $p === 'fas' || $p === 'far' || $p === 'fal' || $p === 'bi' || $p === 'glyphicon') {
            $hasPrefix = true;
            break;
        }
    }
    if (!$hasPrefix) {
        if (strpos($val, 'bi-') === 0) {
            $val = 'bi ' . $val;
        } else {
            $val = 'fa ' . $val;
        }
    }
    return '<i class="' . htmlspecialchars($val, ENT_QUOTES, 'UTF-8') . '"></i>';
};

$renderPostSidebarIcon = static function (int $did, string $defaultIconClass = '') use (&$sidebarPostTypeIcons, $formatIconTag): string {
    // Member Listing (data_id=1) is strictly excluded and preserved
    if ($did <= 1) {
        return '<i class="fa fa-user"></i>';
    }

    if (array_key_exists($did, $sidebarPostTypeIcons)) {
        $rawIcon = $sidebarPostTypeIcons[$did];
        if ($rawIcon !== '') {
            return $formatIconTag($rawIcon);
        }
        return $formatIconTag($defaultIconClass) ?: '<i class="fa fa-file-text-o"></i>';
    }

    // Fall back to getSavedSettings if not present in batch map
    if (function_exists('getSavedSettings')) {
        $settings = getSavedSettings($did);
        $rawIcon = trim((string)($settings['icon'] ?? ''));
        $sidebarPostTypeIcons[$did] = $rawIcon;
        if ($rawIcon !== '') {
            return $formatIconTag($rawIcon);
        }
    }

    return $formatIconTag($defaultIconClass) ?: '<i class="fa fa-file-text-o"></i>';
};

// 2. Active Menu Highlighting
$currentUri = $_SERVER['REQUEST_URI'] ?? '';
$currentScript = basename($_SERVER['PHP_SELF'] ?? '');
if (!isset($activeMenu) && !isset($currentActiveTab)) {
    if ($currentScript === 'home.php' || strpos($currentUri, '/account/home') !== false) {
        $activeMenu = 'dashboard';
    } elseif ($currentScript === 'contact.php' || strpos($currentUri, '/account/contact') !== false) {
        $activeMenu = 'contact';
    } elseif ($currentScript === 'profile.php' || strpos($currentUri, '/account/profile') !== false) {
        $activeMenu = 'profile';
    } elseif ($currentScript === 'resume.php' || strpos($currentUri, '/account/resume') !== false) {
        $activeMenu = 'resume';
    } elseif ($currentScript === 'about.php' || strpos($currentUri, '/account/about') !== false) {
        $activeMenu = 'about';
    } elseif ($currentScript === 'locations.php' || strpos($currentUri, '/account/locations') !== false) {
        $activeMenu = 'locations';
    } elseif ($currentScript === 'stats.php' || strpos($currentUri, '/account/stats') !== false) {
        $activeMenu = 'stats';
    } elseif ($currentScript === 'leads.php' || strpos($currentUri, '/account/leads') !== false) {
        $activeMenu = 'leads';
    } elseif ($currentScript === 'billing.php' || strpos($currentUri, '/account/billing') !== false) {
        $activeMenu = 'billing';
    } elseif ($currentScript === 'changelisting.php' || strpos($currentUri, '/account/changelisting') !== false) {
        $activeMenu = 'changelisting';
    } elseif ($currentScript === 'password.php' || strpos($currentUri, '/account/password') !== false) {
        $activeMenu = 'password';
    } else {
        $activeMenu = '';
    }
} else {
    $activeMenu = $activeMenu ?? $currentActiveTab ?? '';
}
?>
<!-- LEFT SIDEBAR -->
<aside class="left-sidebar left-column" id="sidebarContainer">

    <!-- Profile Info Card -->
    <div class="profile-card">
        <h2 class="profile-name"><?= htmlspecialchars($userName) ?></h2>
        <div class="profile-avatar-wrap">
            <img src="<?= htmlspecialchars($avatarPath) ?>" alt="<?= htmlspecialchars($userName) ?>" class="profile-avatar-img" id="sidebar_avatar_img" onerror="if(this.src.indexOf('stitchshe.directoryup.com')===-1 && '<?= htmlspecialchars($avatarFallbackUrl) ?>'){this.src='<?= htmlspecialchars($avatarFallbackUrl) ?>';}">
        </div>
        <a href="<?= htmlspecialchars($publicListingUrl) ?>" class="btn-view-public">
            View Public Listing <i class="fa fa-external-link"></i>
        </a>
        <div class="member-id-text">Member ID #<?= (int)$userId ?></div>
        <div class="member-plan-text">Plan: <?= htmlspecialchars($planName) ?></div>
        <a href="<?= htmlspecialchars($siteBase) ?>/account/upgrade" class="btn-change-plan">Change Membership Plan</a>
    </div>

    <!-- Sidebar Navigation Menu Card -->
    <div class="sidebar-menu-card">
        <a href="<?= htmlspecialchars($siteBase) ?>/account/home" class="menu-row <?= ($activeMenu === 'dashboard') ? 'active' : '' ?>">
            <span class="menu-row-left"><i class="fa fa-home"></i> My Dashboard</span>
        </a>
        <?php if ($showManageListing): ?>
        <div class="menu-row <?= in_array($activeMenu, ['contact', 'profile', 'resume', 'about', 'locations'], true) ? 'active' : '' ?>" id="manage_listing_menu_header" role="button" aria-expanded="true" tabindex="0">
            <span class="menu-row-left"><i class="fa fa-user"></i> Manage Listing</span>
            <i class="fa fa-caret-down menu-caret" id="manage_listing_caret"></i>
        </div>
        <div class="menu-sub-container" id="manage_listing_subitems">
            <a href="<?= htmlspecialchars($siteBase) ?>/account/contact" class="menu-sub-row <?= ($activeMenu === 'contact') ? 'active' : '' ?>">
                <span class="menu-sub-left">— Basic Information</span>
            </a>
            <?php if ($allowAnyPhotoUpload): ?>
            <a href="<?= htmlspecialchars($siteBase) ?>/account/profile" class="menu-sub-row <?= ($activeMenu === 'profile') ? 'active' : '' ?>">
                <span class="menu-sub-left">— Profile Photo</span>
            </a>
            <?php endif; ?>
            <?php if ($allowListingDetails): ?>
            <a href="<?= htmlspecialchars($siteBase) ?>/account/resume" class="menu-sub-row <?= ($activeMenu === 'resume') ? 'active' : '' ?>">
                <span class="menu-sub-left">— Additional Details</span>
            </a>
            <?php endif; ?>
            <?php if ($allowAboutTab): ?>
            <a href="<?= htmlspecialchars($siteBase) ?>/account/about" class="menu-sub-row <?= ($activeMenu === 'about') ? 'active' : '' ?>">
                <span class="menu-sub-left">— About Me</span>
            </a>
            <?php endif; ?>
            <a href="<?= htmlspecialchars($siteBase) ?>/account/locations" class="menu-sub-row <?= ($activeMenu === 'locations') ? 'active' : '' ?>">
                <span class="menu-sub-left">— Service Areas</span>
            </a>
        </div>
        <?php endif; ?>
        <?php if ($showProfileStats): ?>
        <a href="<?= htmlspecialchars($siteBase) ?>/account/stats.php" class="menu-row <?= ($activeMenu === 'stats') ? 'active' : '' ?>">
            <span class="menu-row-left"><i class="fa fa-bar-chart"></i> Profile Statistics</span>
        </a>
        <?php endif; ?>
        <?php if (!empty($planCtx['allow_manage_leads'])): ?>
        <a href="<?= htmlspecialchars($siteBase) ?>/account/leads.php" class="menu-row <?= ($activeMenu === 'leads') ? 'active' : '' ?>">
            <span class="menu-row-left"><i class="fa fa-check-square-o"></i> Manage Leads</span>
            <span class="menu-badge"><?= (int)($postCounts['leads'] ?? 0) ?></span>
        </a>
        <?php endif; ?>
        <a href="<?= htmlspecialchars($siteBase) ?>/account/recommendations.php" class="menu-row <?= ($activeMenu === 'reviews' || $activeMenu === 'recommendations') ? 'active' : '' ?>">
            <span class="menu-row-left"><i class="fa fa-star-o"></i> Manage Reviews</span>
            <?php if (!$hideNotifications && (int)($postCounts['reviews'] ?? 0) > 0): ?>
            <span class="menu-badge"><?= (int)$postCounts['reviews'] ?></span>
            <?php endif; ?>
        </a>
        <?php if ($showBusinessToolkit): ?>
        <a href="<?= htmlspecialchars($siteBase) ?>/account/business-toolkit.php" class="menu-row <?= ($activeMenu === 'business-toolkit') ? 'active' : '' ?>">
            <span class="menu-row-left"><i class="fa fa-briefcase"></i> Business Toolkit</span>
        </a>
        <?php endif; ?>
        <?php if ($showBookmarkFavorites): ?>
        <div class="menu-row">
            <span class="menu-row-left"><i class="fa fa-heart"></i> My Favorites</span>
            <i class="fa fa-caret-down menu-caret"></i>
        </div>
        <?php endif; ?>
        <a href="<?= htmlspecialchars($siteBase) ?>/my-tickets" class="menu-row <?= ($activeMenu === 'my-tickets') ? 'active' : '' ?>">
            <span class="menu-row-left"><i class="fa fa-ticket"></i> My Tickets</span>
        </a>
        <a href="<?= htmlspecialchars($siteBase) ?>/my-event-bookings" class="menu-row <?= ($activeMenu === 'my-event-bookings') ? 'active' : '' ?>">
            <span class="menu-row-left"><i class="fa fa-calendar-check-o"></i> Bookings on My Events</span>
        </a>

        <!-- Sub-items dynamically gated by synchronized Plan Post Publishing (data_settings) -->
        <?php if ($canPublishDataId(15)): ?>
        <a href="<?= htmlspecialchars($siteBase) ?>/account/posts/view.php?data_id=15" class="menu-sub-row">
            <span class="menu-sub-left"><?= $renderPostSidebarIcon(15, 'fa-pencil') ?> Community Articles</span>
            <span class="menu-badge"><?= (int)($byDataId[15] ?? 0) ?></span>
        </a>
        <?php endif; ?>
        <?php if ($canPublishDataId(6)): ?>
        <a href="<?= htmlspecialchars($siteBase) ?>/account/posts/viewgroup.php?data_id=6" class="menu-sub-row">
            <span class="menu-sub-left"><?= $renderPostSidebarIcon(6, 'fa-thumb-tack') ?> Classifieds</span>
            <span class="menu-badge"><?= (int)($byDataId[6] ?? 0) ?></span>
        </a>
        <?php endif; ?>
        <?php if ($canPublishDataId(7)): ?>
        <a href="<?= htmlspecialchars($siteBase) ?>/account/posts/view.php?data_id=7" class="menu-sub-row">
            <span class="menu-sub-left"><?= $renderPostSidebarIcon(7, 'fa-tag') ?> Coupons</span>
            <span class="menu-badge"><?= (int)($byDataId[7] ?? 0) ?></span>
        </a>
        <?php endif; ?>
        <?php if ($canPublishDataId(8)): ?>
        <a href="<?= htmlspecialchars($siteBase) ?>/account/events/view.php" class="menu-sub-row">
            <span class="menu-sub-left"><?= $renderPostSidebarIcon(8, 'fa-calendar') ?> Events</span>
            <span class="menu-badge"><?= (int)($byDataId[8] ?? 0) ?></span>
        </a>
        <?php endif; ?>
        <?php if ($canPublishDataId(9)): ?>
        <a href="<?= htmlspecialchars($siteBase) ?>/account/posts/view.php?data_id=9" class="menu-sub-row">
            <span class="menu-sub-left"><?= $renderPostSidebarIcon(9, 'fa-briefcase') ?> Job Listings</span>
            <span class="menu-badge"><?= (int)($byDataId[9] ?? 0) ?></span>
        </a>
        <?php endif; ?>
        <?php if ($canPublishDataId(10)): ?>
        <a href="<?= htmlspecialchars($siteBase) ?>/account/posts/viewgroup.php?data_id=10" class="menu-sub-row">
            <span class="menu-sub-left"><?= $renderPostSidebarIcon(10, 'fa-picture-o') ?> Photo Albums</span>
            <span class="menu-badge"><?= (int)($byDataId[10] ?? 0) ?></span>
        </a>
        <?php endif; ?>
        <?php if ($canPublishDataId(11)): ?>
        <a href="<?= htmlspecialchars($siteBase) ?>/account/posts/viewgroup.php?data_id=11" class="menu-sub-row">
            <span class="menu-sub-left"><?= $renderPostSidebarIcon(11, 'fa-shopping-bag') ?> Products</span>
            <span class="menu-badge"><?= (int)($byDataId[11] ?? 0) ?></span>
        </a>
        <?php endif; ?>
        <?php if ($canPublishDataId(12)): ?>
        <a href="<?= htmlspecialchars($siteBase) ?>/account/properties/view.php" class="menu-sub-row">
            <span class="menu-sub-left"><?= $renderPostSidebarIcon(12, 'fa-home') ?> Properties</span>
            <span class="menu-badge"><?= (int)($byDataId[12] ?? 0) ?></span>
        </a>
        <?php endif; ?>
        <?php if ($canPublishDataId(13)): ?>
        <a href="<?= htmlspecialchars($siteBase) ?>/account/posts/view.php?data_id=13" class="menu-sub-row">
            <span class="menu-sub-left"><?= $renderPostSidebarIcon(13, 'fa-video-camera') ?> Videos</span>
            <span class="menu-badge"><?= (int)($byDataId[13] ?? 0) ?></span>
        </a>
        <?php endif; ?>
        <?php if ($canPublishDataId(14)): ?>
        <a href="<?= htmlspecialchars($siteBase) ?>/account/posts/view.php?data_id=14" class="menu-sub-row">
            <span class="menu-sub-left"><?= $renderPostSidebarIcon(14, 'fa-rss') ?> Blog Articles</span>
            <span class="menu-badge"><?= (int)($byDataId[14] ?? 0) ?></span>
        </a>
        <?php endif; ?>
        <?php if ($canPublishDataId(71)): ?>
        <a href="<?= htmlspecialchars($siteBase) ?>/account/posts/view.php?data_id=71" class="menu-sub-row">
            <span class="menu-sub-left"><?= $renderPostSidebarIcon(71, 'fa-comments-o') ?> Discussions</span>
            <span class="menu-badge"><?= (int)($byDataId[71] ?? 0) ?></span>
        </a>
        <?php endif; ?>
        <?php if ($canPublishDataId(72) && !$planFlag('hide_parent_accounts', false)): ?>
        <a href="<?= htmlspecialchars($siteBase) ?>/account/posts/view.php?data_id=72" class="menu-sub-row">
            <span class="menu-sub-left"><?= $renderPostSidebarIcon(72, 'fa-users') ?> Sub Accounts</span>
            <span class="menu-badge"><?= (int)($byDataId[72] ?? 0) ?></span>
        </a>
        <?php endif; ?>
        <?php if ($canPublishDataId(73)): ?>
        <a href="<?= htmlspecialchars($siteBase) ?>/account/posts/viewgroup.php?data_id=73" class="menu-sub-row">
            <span class="menu-sub-left"><?= $renderPostSidebarIcon(73, 'fa-download') ?> Digital Products</span>
            <span class="menu-badge"><?= (int)($byDataId[73] ?? 0) ?></span>
        </a>
        <?php endif; ?>
        <?php if ($canPublishDataId(5)): ?>
        <a href="<?= htmlspecialchars($siteBase) ?>/account/posts/view.php?data_id=5" class="menu-sub-row">
            <span class="menu-sub-left"><?= $renderPostSidebarIcon(5, 'fa-music') ?> SoundCloud Audio</span>
            <span class="menu-badge"><?= (int)($byDataId[5] ?? 0) ?></span>
        </a>
        <?php endif; ?>
        <?php
        if ($pdo) {
            try {
                $stExtraCats = $pdo->query("SELECT data_id, data_name, data_type FROM data_categories WHERE data_id NOT IN (1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,71,72,73,74,75) AND data_active = 1 ORDER BY display_order ASC, data_id ASC");
                foreach ($stExtraCats->fetchAll(PDO::FETCH_ASSOC) ?: [] as $exCat) {
                    $exDid = (int)$exCat['data_id'];
                    if ($exDid <= 0 || !$canPublishDataId($exDid)) {
                        continue;
                    }
                    $exTarget = ((int)($exCat['data_type'] ?? 0) === 4) ? 'viewgroup.php' : 'view.php';
                    ?>
        <a href="<?= htmlspecialchars($siteBase) ?>/account/posts/<?= $exTarget ?>?data_id=<?= $exDid ?>" class="menu-sub-row">
            <span class="menu-sub-left"><?= $renderPostSidebarIcon($exDid, 'fa-file-text-o') ?> <?= htmlspecialchars((string)($exCat['data_name'] ?? ('Post Type #' . $exDid))) ?></span>
            <span class="menu-badge"><?= (int)($byDataId[$exDid] ?? 0) ?></span>
        </a>
                    <?php
                }
            } catch (\Throwable $e) {}
        }
        ?>

        <div class="menu-row" id="account_menu_header" role="button" aria-expanded="false" tabindex="0">
            <span class="menu-row-left"><i class="fa fa-cog"></i> Account</span>
            <i class="fa fa-caret-down menu-caret" id="account_caret"></i>
        </div>
        <div class="menu-sub-container collapsed" id="account_subitems" style="display: none;">
            <?php if (!empty($planCtx['allow_manage_billing'])): ?>
            <a href="<?= htmlspecialchars($siteBase) ?>/account/billing.php" class="menu-sub-row list-group-item <?= ($activeMenu === 'billing') ? 'active' : '' ?>">– Billing Information</a>
            <?php endif; ?>
            <a href="<?= htmlspecialchars($siteBase) ?>/account/changelisting.php" class="menu-sub-row list-group-item <?= ($activeMenu === 'changelisting') ? 'active' : '' ?>">– Manage Account</a>
            <a href="<?= htmlspecialchars($siteBase) ?>/account/password.php" class="menu-sub-row list-group-item change-password-sidebar <?= ($activeMenu === 'password') ? 'active' : '' ?>">– Change Password</a>
            <a href="<?= htmlspecialchars($siteBase) ?>/contact-us.php" class="menu-sub-row list-group-item">– Contact Us</a>
            <a href="<?= htmlspecialchars($siteBase) ?>/logout.php" class="menu-sub-row list-group-item">– Logout</a>
        </div>
    </div>

</aside>
<script>
(function() {
    function initSidebarAccordion(headerId, subId, caretId) {
        const header = document.getElementById(headerId);
        const sub = document.getElementById(subId);
        if (!header || !sub || header.dataset.accordionBound === '1') return;
        header.dataset.accordionBound = '1';

        function toggleSubmenu(e) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            const isCollapsed = sub.classList.contains('collapsed') || window.getComputedStyle(sub).display === 'none';
            if (isCollapsed) {
                sub.style.display = 'block';
                sub.classList.remove('collapsed');
                header.classList.remove('collapsed');
                header.classList.add('active');
                header.setAttribute('aria-expanded', 'true');
            } else {
                sub.style.display = 'none';
                sub.classList.add('collapsed');
                header.classList.add('collapsed');
                header.classList.remove('active');
                header.setAttribute('aria-expanded', 'false');
            }
        }

        header.addEventListener('click', toggleSubmenu);
        header.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                toggleSubmenu(e);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            initSidebarAccordion('manage_listing_menu_header', 'manage_listing_subitems', 'manage_listing_caret');
            initSidebarAccordion('account_menu_header', 'account_subitems', 'account_caret');
        });
    } else {
        initSidebarAccordion('manage_listing_menu_header', 'manage_listing_subitems', 'manage_listing_caret');
        initSidebarAccordion('account_menu_header', 'account_subitems', 'account_caret');
    }
})();
</script>
