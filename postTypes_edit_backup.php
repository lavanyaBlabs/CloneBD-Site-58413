<?php
// postTypes_edit_backup.php - Edit Post Type (Event / General Settings & Design Tabs)
declare(strict_types=1);
require_once __DIR__ . '/config.php';
requireAdminSession();

$dataId = (int)($_GET['data_id'] ?? $_GET['myid'] ?? BD_POST_TYPE_ID);
if ($dataId <= 0) {
    $dataId = BD_POST_TYPE_ID;
}
// For Member Listing (data_id = 1), load the original Member Listing UI (Undo Module 6)
if ($dataId === 1) {
    require_once __DIR__ . '/postTypes_member_listing.php';
    exit;
}
$savedSettings = getSavedSettings($dataId);

$pdo = getDbConnection();
if ($pdo) {
    try {
        $stmtFreshAO = $pdo->prepare("SELECT `always_on` FROM `data_categories` WHERE `data_id` = ? LIMIT 1");
        $stmtFreshAO->execute([$dataId]);
        $freshAO = $stmtFreshAO->fetchColumn();
        if ($freshAO !== false && $freshAO !== null) {
            $aoStr = (string)$freshAO;
            $savedSettings['always_on'] = $aoStr;
            $isSrProt = in_array($aoStr, ['0', '11', '12'], true);
            $isDtProt = in_array($aoStr, ['0', '11', '21', '2'], true);
            $savedSettings['protect_search_results'] = $isSrProt ? '1' : '0';
            $savedSettings['protect_detail_pages']   = $isDtProt ? '1' : '0';
            $savedSettings['members_only_access'] = ($isSrProt && $isDtProt)
                ? 'Protect Search Results, Protect Detail Pages'
                : ($isSrProt ? 'Protect Search Results' : ($isDtProt ? 'Protect Detail Pages' : 'Public'));
        }
    } catch (\Throwable $e) {
    }
}

$featureForms = getFeatureFormsList($pdo);
$pickerIcons  = getFontAwesomePickerIcons();

$isEventFeature = (
    ((string)($savedSettings['is_event_feature'] ?? '') === '1') ||
    (strtolower((string)($savedSettings['system_name'] ?? '')) === 'event') ||
    ($dataId === 8)
);
$hasDetailProtection = ($dataId !== 1);

// Identify post types that do not have price slider dynamically using existing database records
// (Video id=13, Discussion id=71, Community Article id=15, Website Blog Article id=14, SoundCloud Post id=5)
$noPriceSliderIds = [];
if ($pdo) {
    try {
        $stmtNoPrice = $pdo->query("
            SELECT data_id 
            FROM data_categories 
            WHERE data_filename IN ('videos', 'discussions', 'articles', 'blog', 'audio') 
               OR data_name IN ('Video', 'Discussion', 'Community Article', 'Website Blog Article', 'SoundCloud Post')
               OR data_id IN (13, 71, 15, 14, 5)
        ");
        $noPriceSliderIds = array_map('intval', $stmtNoPrice->fetchAll(PDO::FETCH_COLUMN));
    } catch (\Throwable $e) {}
}
if (empty($noPriceSliderIds)) {
    $noPriceSliderIds = [13, 71, 15, 14, 5];
}
$hasPriceSlider = !in_array($dataId, $noPriceSliderIds, true);
$isSubAccount = ($dataId === 72);

// Identify post types that support "Per-Photo Custom Fields Form" dynamically using existing database records
// (Property id=12, Photo Album id=10, Classified id=6, Product id=11, Website - Digital Product id=73)
$photoFormPostTypeIds = [];
if ($pdo) {
    try {
        $stmtPhotoTypes = $pdo->query("
            SELECT data_id 
            FROM data_categories 
            WHERE data_filename IN ('properties', 'photo-albums', 'classifieds', 'products', 'digital-products') 
               OR system_name IN ('property', 'photo_album', 'classified', 'product', 'website_digital_product')
               OR data_name IN ('Property', 'Photo Album', 'Classified', 'Product', 'Website - Digital Product')
               OR data_id IN (12, 10, 6, 11, 73)
        ");
        $photoFormPostTypeIds = array_map('intval', $stmtPhotoTypes->fetchAll(PDO::FETCH_COLUMN));
    } catch (\Throwable $e) {}
}
if (empty($photoFormPostTypeIds)) {
    $photoFormPostTypeIds = [12, 10, 6, 11, 73];
}
$hasPhotoCustomFields = in_array($dataId, $photoFormPostTypeIds, true);

$photoForms = getPhotoFeatureFormsList($pdo);
$currentPhotoFormSlug = trim((string)($savedSettings['photo_form_name'] ?? ''));
if ($currentPhotoFormSlug === '' && in_array($dataId, $photoFormPostTypeIds, true)) {
    $currentPhotoFormSlug = 'photo_fields';
}
$currentPhotoFormTitle = $currentPhotoFormSlug;
foreach (array_merge($photoForms['customized'] ?? [], $photoForms['default'] ?? []) as $pfItem) {
    if (($pfItem['form_name'] ?? '') === $currentPhotoFormSlug) {
        $currentPhotoFormTitle = (string)($pfItem['form_title'] ?? $currentPhotoFormSlug);
        break;
    }
}
$currentPhotoFormOptionText = $currentPhotoFormSlug !== '' ? ($currentPhotoFormTitle . ' [' . $currentPhotoFormSlug . ']') : '-- No Form Selected --';

if ($isSubAccount) {
    $hasSubForm = false;
    foreach (array_merge($featureForms['customized'] ?? [], $featureForms['default'] ?? []) as $f) {
        if (($f['form_name'] ?? '') === 'sub_accounts_form') {
            $hasSubForm = true;
            break;
        }
    }
    if (!$hasSubForm) {
        $featureForms['default'][] = ['form_name' => 'sub_accounts_form', 'form_title' => 'Sub Accounts'];
        usort($featureForms['default'], static fn($a, $b) => strcasecmp($a['form_title'], $b['form_title']));
    }
}

$currentFormSlug  = trim((string)($savedSettings['form_fields_name'] ?? $savedSettings['form_name'] ?? ''));
$currentFormTitle = $currentFormSlug;
foreach (array_merge($featureForms['customized'] ?? [], $featureForms['default'] ?? []) as $fItem) {
    if (($fItem['form_name'] ?? '') === $currentFormSlug) {
        $currentFormTitle = (string)($fItem['form_title'] ?? $currentFormSlug);
        break;
    }
}
if ($currentFormSlug === 'sub_accounts_form' && $currentFormTitle === 'sub_accounts_form') {
    $currentFormTitle = 'Sub Accounts';
}
$currentFormOptionText = $currentFormSlug !== '' ? ($currentFormTitle . ' [' . $currentFormSlug . ']') : '';

$initialIconRaw = (string)($savedSettings['icon'] ?? '');
$initialIconClass = 'fa-calendar';
if (preg_match('/\bfa-([a-z0-9-]+)\b/i', $initialIconRaw, $iconMatch)) {
    $candIcon = strtolower($iconMatch[1]);
    if ($candIcon !== 'fw' && $candIcon !== 'lg') {
        $initialIconClass = 'fa-' . $candIcon;
    }
}
if ($initialIconRaw === '' && $dataId === 8) {
    $initialIconRaw = '<i class="fa fa-calendar fa-fw"></i>';
}

$alwaysOnVal = (string)($savedSettings['always_on'] ?? '1');
$isSearchChecked = in_array($alwaysOnVal, ['0', '11', '12'], true) || ((string)($savedSettings['protect_search_results'] ?? '0') === '1');
$isDetailChecked = in_array($alwaysOnVal, ['0', '11', '21', '2'], true) || ((string)($savedSettings['protect_detail_pages'] ?? '0') === '1');
$restrictionCount = ($isSearchChecked ? 1 : 0) + ($hasDetailProtection && $isDetailChecked ? 1 : 0);
$membersTriggerLabel = $restrictionCount === 0
    ? 'Select Members Only Restrictions'
    : ($restrictionCount === 1 ? '1 Restriction Selected' : $restrictionCount . ' Restrictions Selected');

$siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$httpHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$localhostBase = $scheme . '://' . $httpHost . $siteBase;

$dataFilenameSlug = ltrim(trim((string)($savedSettings['data_filename'] ?? '')), '/');
$postApprovalVal = (string)($savedSettings['post_approval'] ?? 'member_control');
$enableRecurringVal = ((string)($savedSettings['enable_recurring_events_addon'] ?? '1') === '0') ? '0' : '1';
$enablePriceSliderVal = ((string)($savedSettings['enable_price_slider'] ?? '0') === '1') ? '1' : '0';
$enableMapVal = ((string)($savedSettings['enable_map'] ?? '1') === '0' || strtolower((string)($savedSettings['display_map_location'] ?? '')) === 'no') ? '0' : '1';
$enableGlobalSearchVal = ((string)($savedSettings['enable_global_search_results_post_setting'] ?? '1') === '0' || strtolower((string)($savedSettings['enable_global_search'] ?? '')) === 'no') ? '0' : '1';
$webhookRunVal = ((string)($savedSettings['webhook_run_status'] ?? '1') === '0' || strtolower((string)($savedSettings['trigger_webhook_frequency'] ?? '')) === 'initial save only') ? '0' : '1';
$photoGalleryVideosVal = ((string)($savedSettings['photo_gallery_videos'] ?? '0') === '1') ? '1' : '0';

if (!function_exists('getVal')) {
    function getVal(array $data, string $key, string $default = ''): string {
        return htmlspecialchars((string)($data[$key] ?? $default), ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('isSel')) {
    function isSel(array $data, string $key, string $val, bool $default = false): string {
        if (isset($data[$key]) && $data[$key] !== '') {
            return ((string)$data[$key] === (string)$val) ? 'selected' : '';
        }
        return $default ? 'selected' : '';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
    <title>StitchShe Administration Console - Edit Post Type</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Open+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&family=Roboto+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://www.optimizecdn.com/directory/cdn/bootstrap/dist/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="shell.css?v=<?php echo @filemtime(__DIR__ . '/shell.css') ?: time(); ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/v4-shims.min.css">
    <link rel="stylesheet" type="text/css" href="postTypesEdit.css?v=<?php echo @filemtime(__DIR__ . '/postTypesEdit.css') ?: time(); ?>">
    <style>
        .layout-container {
            display: block !important;
            width: 100% !important;
            overflow-x: hidden !important;
        }
        .main-content.body_container,
        .main-content {
            margin-top: 42px !important;
            margin-left: 200px !important;
            max-width: calc(100% - 200px) !important;
            transition: margin-left 0.2s ease, max-width 0.2s ease !important;
        }
        .main_sidemenu:not(.open) ~ .layout-container .main-content,
        .main_sidemenu:not(.open) ~ .main-content,
        .main-content:not(.menu_open) {
            margin-left: 55px !important;
            max-width: calc(100% - 55px) !important;
        }
        @media (max-width: 900px) {
            .main-content.body_container,
            .main-content {
                margin-left: 0 !important;
                max-width: 100% !important;
            }
        }
    </style>
</head>
<body>

    <!-- ==========================================================================
         TOP NAVIGATION BAR (HEIGHT: 42px, COLOR: #1b1c1e)
         ========================================================================== -->
    <div class="top_menu bd:shell-top">
        <div class="top_menu_left bd:shell-top-left">
            <button type="button" class="mobile-nav-toggle-btn" id="mobileNavToggleBtn" aria-label="Toggle Navigation">
                <i class="bi bi-list"></i>
            </button>
            <a class="switch-website-link bd:shell-top-link" href="dashboard.php" target="_self">
                <i class="bi bi-arrow-left-circle fa-fw"></i>
                <span class="switch-website-text">Switch Website</span>
            </a>
        </div>

        <!-- Universal Search -->
        <div class="bd-universal-search" id="universalSearchContainer">
            <div class="universal-search-filter-wrapper">
                <select class="universal-search-filter" id="universalSearchFilter" aria-label="Filter search">
                    <option value="all" selected>All</option>
                    <option value="Members">Members</option>
                    <option value="Post Settings">Post Settings</option>
                    <option value="Forms">Forms</option>
                </select>
                <i class="universal-search-filter-icon bi bi-chevron-down"></i>
            </div>
            <div class="universal-search-main" role="search">
                <input type="text" class="universal-search-input" id="universalSearchInput" placeholder="Search Website..." autocomplete="off">
                <i class="universal-search-icon bi bi-search"></i>
            </div>
        </div>

        <!-- Right Quick Actions -->
        <div class="top_menu_right bd:shell-top-right">
            <div class="quick_links bd:shell-top-links">
                <div class="action-links-container header-create-actions bd:shell-quick">
                    <span><i class="bi bi-stars"></i><span>Quick Create</span><i class="bi bi-chevron-down dropdown_toggle"></i></span>
                </div>
                <a class="header-button-link bd:shell-top-action" href="http://localhost/CloneBD-Site-58413/home.php" target="_blank">
                    <span>Visit Website <i class="bi bi-box-arrow-up-right"></i></span>
                </a>
                <div class="bdx bd:shell-account">
                    <button type="button">
                        <i class="bi bi-person-circle"></i><span>My Account</span><i class="bi bi-chevron-down bd:menu-caret"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN CONTAINER WITH SIDEBAR & CONTENT -->
    <div class="layout-container">
        
        <!-- ==========================================================================
             BRILLIANT DIRECTORIES ADMIN SIDEBAR COMPONENT
             ========================================================================== -->
        <?php include_once __DIR__ . '/sidebar.php'; ?>

        <!-- MAIN CONTENT -->
        <main class="main-content body_container menu_open" data-shell-main="">
            
            <!-- SUB-HEADER BAR -->
            <div class="sub-header-bar">
                <a class="bd-back-btn" href="postTypes.php?form_name=data_categories&amp;method=View">
                    <i class="fa fa-reply" aria-hidden="true"></i>
                    <span>Back</span>
                </a>
                <div class="site-meta-right">
                    <span>Build Version: <strong>4.0</strong></span>
                    <span>Website Time: <strong id="currentWebsiteTime"><?php echo date('D, M d Y h:i a') . ' UTC+05:30'; ?></strong></span>
                    <button type="button" class="btn-sync-bd-pt" id="btnSyncBdSubheader" onclick="syncFromBdApi(<?php echo (int)$dataId; ?>)" title="Fetch latest settings from Brilliant Directories API and sync to local database">
                        <i class="fa fa-refresh" aria-hidden="true"></i>
                        <span>Sync from BD</span>
                    </button>
                    <button type="button" class="bd-refresh-btn" onclick="location.reload()">
                        <i class="fa fa-refresh" aria-hidden="true"></i>
                        <span>Refresh Live Site</span>
                    </button>
                </div>
            </div>
            <hr class="bd-header-hr">

            <!-- FORM WRAPPER -->
            <form id="postTypeForm" onsubmit="event.preventDefault(); saveAllChanges();">
                <input type="hidden" name="data_id" value="<?php echo (int)$dataId; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

                <div class="bd-post-card-shell">
                    <!-- DARK NAVY CARD HEADER (#253342) -->
                    <div id="table-header-module">
                        <h2 class="bd-card-title">Edit Post Type</h2>
                        <div class="header-right-controls">
                            <div class="bd-search-group">
                                <span class="bd-search-addon"><i class="fa fa-search" aria-hidden="true"></i></span>
                                <input type="text" class="bd-search-input" id="irow_filter" placeholder="Search by Keyword" autocomplete="off">
                            </div>
                            <button type="button" class="btn-sync-bd-pt" id="btnSyncThisPostType" onclick="syncFromBdApi(<?php echo (int)$dataId; ?>)" title="Sync settings from Brilliant Directories API into Localhost">
                                <i class="fa fa-refresh"></i> Sync from BD
                            </button>
                            <button type="submit" class="header-save-btn">Save Changes</button>
                        </div>
                    </div>

                    <div class="form_module_div">
                        <!-- POST TYPE NAME -->
                        <div class="post-name-section">
                            <label class="post-name-tab-label" for="post_type_name">
                                <span class="bd-required">*</span> Post Type Name
                            </label>
                            <input type="text" class="bd-form-control" id="post_type_name" name="data_name" value="<?php echo getVal($savedSettings, 'data_name', (string)($savedSettings['post_type_name'] ?? ('Post Type #' . $dataId))); ?>">
                            <span class="bd-help-block">The unique name for this type of post. This will be used to reference this type of post throughout the site.</span>
                        </div>

                        <!-- 4-TAB NAVIGATION & PANELS -->
                        <div id="profile-tabs" class="bd-tabs-wrapper">
                            <ul class="main-tabs">
                                <li><button type="button" class="tab-btn bd-tab-btn active" data-target="tab-general">General Settings</button></li>
                                <li><button type="button" class="tab-btn bd-tab-btn" data-target="tab-profile">Profile Page Design</button></li>
                                <?php if (!$isSubAccount): ?>
                                <li><button type="button" class="tab-btn bd-tab-btn" data-target="tab-search">Search Results Design</button></li>
                                <li><button type="button" class="tab-btn bd-tab-btn" data-target="tab-detail">Detail Page Design</button></li>
                                <?php endif; ?>
                            </ul>

                            <div class="bd-tab-content">
                                <!-- TAB 1: GENERAL SETTINGS -->
                                <div class="tab-panel active" id="tab-general">
                                    <div class="bd-tab-card">
                                        <div class="display_none">
                                            <input type="hidden" name="data_active" value="<?php echo getVal($savedSettings, 'data_active', '1'); ?>">
                                        </div>

                                        <?php if ($isSubAccount): ?>
                                        <div class="bd-two-col-grid">
                                            <!-- Select Form to Use -->
                                            <div class="bd-field-group">
                                                <div class="bd-label-row">
                                                    <label class="bd-control-label" for="formFieldsSelect">Select Form to Use</label>
                                                    <a target="_blank" class="bd-header-action-link form_link" id="editFormLink" href="formBuilder.php?form_name=<?php echo urlencode($currentFormSlug); ?>&amp;action=edit">
                                                        <span>Edit Form</span>
                                                        <i class="fa fa-external-link" aria-hidden="true"></i>
                                                    </a>
                                                </div>
                                                <div class="bd-controls">
                                                    <div class="bd-select2-wrapper" id="formSelectWrapper">
                                                        <button type="button" class="bd-select2-choice" id="formSelectChoiceBtn">
                                                            <span id="formSelectChoiceLabel"><?php echo htmlspecialchars($currentFormOptionText ?: 'Select Form to Use', ENT_QUOTES, 'UTF-8'); ?></span>
                                                        </button>
                                                        <div class="bd-select2-drop" id="formSelectDrop">
                                                            <input type="text" class="bd-select2-search-input" id="formSelectSearchInput" placeholder="Search forms..." autocomplete="off">
                                                            <ul class="bd-select2-results" id="formSelectResults"></ul>
                                                        </div>
                                                        <select id="formFieldsSelect" name="form_fields_name" class="bd-select2-native-hidden">
                                                            <?php if ($currentFormSlug !== ''): ?>
                                                            <optgroup label="Currently Using">
                                                                <option value="<?php echo htmlspecialchars($currentFormSlug, ENT_QUOTES, 'UTF-8'); ?>" selected><?php echo htmlspecialchars($currentFormOptionText, ENT_QUOTES, 'UTF-8'); ?></option>
                                                            </optgroup>
                                                            <?php endif; ?>
                                                            <optgroup label="My Customized Forms">
                                                                <?php foreach (($featureForms['customized'] ?? []) as $cf): ?>
                                                                    <?php $cfSlug = (string)$cf['form_name']; $cfLabel = (string)$cf['form_title'] . ' [' . $cfSlug . ']'; ?>
                                                                    <option value="<?php echo htmlspecialchars($cfSlug, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($cfSlug === $currentFormSlug) ? 'selected' : ''; ?>><?php echo htmlspecialchars($cfLabel, ENT_QUOTES, 'UTF-8'); ?></option>
                                                                <?php endforeach; ?>
                                                            </optgroup>
                                                            <optgroup label="Default Forms">
                                                                <?php foreach (($featureForms['default'] ?? []) as $df): ?>
                                                                    <?php $dfSlug = (string)$df['form_name']; $dfLabel = (string)$df['form_title'] . '  [' . $dfSlug . ']'; ?>
                                                                    <option value="<?php echo htmlspecialchars($dfSlug, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($dfSlug === $currentFormSlug) ? 'selected' : ''; ?>><?php echo htmlspecialchars($dfLabel, ENT_QUOTES, 'UTF-8'); ?></option>
                                                                <?php endforeach; ?>
                                                            </optgroup>
                                                        </select>
                                                    </div>
                                                    <span class="bd-help-block">This will be the form used when publishing a post<br>IMPORTANT: You can only select forms that have the word <b>"Feature"</b> in the form name</span>
                                                </div>
                                            </div>
                                        </div>
                                        <?php else: ?>
                                        <div class="bd-two-col-grid">
                                            <!-- Row 1 Left: Protect This Post Type? -->
                                            <div class="bd-field-group">
                                                <label class="bd-control-label" for="membersOnlyTrigger">
                                                    <i class="fa fa-lock" aria-hidden="true"></i> Protect This Post Type?
                                                </label>
                                                <div class="bd-controls">
                                                    <div class="listing-members-only" id="membersOnlyContainer">
                                                        <div class="listing-members-only-trigger" id="membersOnlyTrigger" tabindex="0">
                                                            <span id="membersOnlyTriggerText"><?php echo htmlspecialchars($membersTriggerLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                                                            <i class="fa fa-caret-down" aria-hidden="true"></i>
                                                        </div>
                                                        <div class="action-links" id="membersOnlyMenu">
                                                            <label for="always_on_chk_0">
                                                                <input type="checkbox" id="always_on_chk_0" name="protect_search_results" value="1" attr-field-name="always_on" attr-always-on-value="0" attr-permission-restriction="search_results" class="membership_restriction_checkbox" <?php echo $isSearchChecked ? 'checked' : ''; ?>>
                                                                <span>Protect Search Results</span>
                                                            </label>
                                                            <?php if ($hasDetailProtection): ?>
                                                            <label for="always_on_chk_1">
                                                                <input type="checkbox" id="always_on_chk_1" name="protect_detail_pages" value="1" attr-field-name="always_on" attr-always-on-value="1" attr-permission-restriction="detail_page" class="membership_restriction_checkbox" <?php echo $isDetailChecked ? 'checked' : ''; ?>>
                                                                <span>Protect Detail Pages</span>
                                                            </label>
                                                            <?php endif; ?>
                                                        </div>
                                                        <input type="hidden" name="always_on" id="always_on_val" value="<?php echo htmlspecialchars($alwaysOnVal, ENT_QUOTES, 'UTF-8'); ?>">
                                                    </div>
                                                    <span class="bd-help-block">If the post is protected, go to <a href="membershipLevels.php" target="_blank">MEMBERSHIP PLANS</a> to set which members <b>Can View</b> these posts.</span>
                                                </div>
                                            </div>

                                            <!-- Row 1 Right: URL Permalink -->
                                            <div class="bd-field-group">
                                                <div class="bd-label-row">
                                                    <label class="bd-control-label" for="data_filename">URL Permalink</label>
                                                    <a target="_blank" class="bd-header-action-link permalink-a" id="permalinkPreviewLink" data-base-url="<?php echo htmlspecialchars(rtrim($localhostBase, '/'), ENT_QUOTES, 'UTF-8'); ?>" href="<?php echo htmlspecialchars(rtrim($localhostBase, '/') . '/' . $dataFilenameSlug, ENT_QUOTES, 'UTF-8'); ?>">
                                                        <span class="display_permalink" id="permalinkPreviewText">/<?php echo htmlspecialchars($dataFilenameSlug, ENT_QUOTES, 'UTF-8'); ?></span>
                                                        <i class="fa fa-external-link" aria-hidden="true"></i>
                                                    </a>
                                                </div>
                                                <div class="bd-controls">
                                                    <input type="text" id="data_filename" name="data_filename" class="bd-form-control" value="<?php echo htmlspecialchars($dataFilenameSlug, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off">
                                                    <span class="bd-help-block">Enter the URL that will represent this post type. Only use alpha numeric characters</span>
                                                </div>
                                            </div>

                                            <!-- Row 2 Left: Post Sidebar Icon -->
                                            <div class="bd-field-group">
                                                <div class="bd-label-row">
                                                    <label class="bd-control-label" for="iconPickerText">Post Sidebar Icon</label>
                                                    <label class="use-html-label" for="useHtmlIconCheckbox">
                                                        <input type="checkbox" id="useHtmlIconCheckbox" class="use_html_icon">
                                                        <span>Use HTML Image</span>
                                                    </label>
                                                </div>
                                                <div class="bd-controls">
                                                    <div class="bd-iconpicker-group" id="iconPickerGroup">
                                                        <input type="text" id="iconPickerText" class="bd-form-control bd-icp-input" value="<?php echo htmlspecialchars($initialIconClass, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off">
                                                        <button type="button" class="bd-input-addon" id="iconPickerToggleBtn" title="Choose Sidebar Icon">
                                                            <i id="iconPreviewGlyph" class="fa <?php echo htmlspecialchars($initialIconClass, ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></i>
                                                        </button>
                                                    </div>
                                                    <input type="text" id="iconActualInput" name="icon" class="bd-form-control" style="display: none;" value="<?php echo htmlspecialchars($initialIconRaw, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off">
                                                    <div class="bd-iconpicker-popover" id="iconPickerPopover">
                                                        <div class="popover-title">
                                                            <input type="search" id="iconPickerSearch" class="iconpicker-search" placeholder="Type to filter">
                                                        </div>
                                                        <div class="popover-content">
                                                            <div class="iconpicker-items">
                                                                <?php foreach ($pickerIcons as $icCls): ?>
                                                                    <a role="button" href="javascript:void(0);" class="iconpicker-item<?php echo ($icCls === $initialIconClass) ? ' bg-primary' : ''; ?>" data-icon="<?php echo htmlspecialchars($icCls, ENT_QUOTES, 'UTF-8'); ?>" title=".<?php echo htmlspecialchars($icCls, ENT_QUOTES, 'UTF-8'); ?>">
                                                                        <i class="fa <?php echo htmlspecialchars($icCls, ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></i>
                                                                    </a>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <span class="bd-help-block">Icon used to represent this post type in member's dashboard sidebar menu</span>
                                                </div>
                                            </div>

                                            <!-- Row 2 Right: Select Form to Use -->
                                            <div class="bd-field-group">
                                                <div class="bd-label-row">
                                                    <label class="bd-control-label" for="formFieldsSelect">Select Form to Use</label>
                                                    <a target="_blank" class="bd-header-action-link form_link" id="editFormLink" href="formBuilder.php?form_name=<?php echo urlencode($currentFormSlug); ?>&amp;action=edit">
                                                        <span>Edit Form</span>
                                                        <i class="fa fa-external-link" aria-hidden="true"></i>
                                                    </a>
                                                </div>
                                                <div class="bd-controls">
                                                    <div class="bd-select2-wrapper" id="formSelectWrapper">
                                                        <button type="button" class="bd-select2-choice" id="formSelectChoiceBtn">
                                                            <span id="formSelectChoiceLabel"><?php echo htmlspecialchars($currentFormOptionText ?: 'Select Form to Use', ENT_QUOTES, 'UTF-8'); ?></span>
                                                        </button>
                                                        <div class="bd-select2-drop" id="formSelectDrop">
                                                            <input type="text" class="bd-select2-search-input" id="formSelectSearchInput" placeholder="Search forms..." autocomplete="off">
                                                            <ul class="bd-select2-results" id="formSelectResults"></ul>
                                                        </div>
                                                        <select id="formFieldsSelect" name="form_fields_name" class="bd-select2-native-hidden">
                                                            <?php if ($currentFormSlug !== ''): ?>
                                                            <optgroup label="Currently Using">
                                                                <option value="<?php echo htmlspecialchars($currentFormSlug, ENT_QUOTES, 'UTF-8'); ?>" selected><?php echo htmlspecialchars($currentFormOptionText, ENT_QUOTES, 'UTF-8'); ?></option>
                                                            </optgroup>
                                                            <?php endif; ?>
                                                            <optgroup label="My Customized Forms">
                                                                <?php foreach (($featureForms['customized'] ?? []) as $cf): ?>
                                                                    <?php $cfSlug = (string)$cf['form_name']; $cfLabel = (string)$cf['form_title'] . ' [' . $cfSlug . ']'; ?>
                                                                    <option value="<?php echo htmlspecialchars($cfSlug, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($cfSlug === $currentFormSlug) ? 'selected' : ''; ?>><?php echo htmlspecialchars($cfLabel, ENT_QUOTES, 'UTF-8'); ?></option>
                                                                <?php endforeach; ?>
                                                            </optgroup>
                                                            <optgroup label="Default Forms">
                                                                <?php foreach (($featureForms['default'] ?? []) as $df): ?>
                                                                    <?php $dfSlug = (string)$df['form_name']; $dfLabel = (string)$df['form_title'] . '  [' . $dfSlug . ']'; ?>
                                                                    <option value="<?php echo htmlspecialchars($dfSlug, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($dfSlug === $currentFormSlug) ? 'selected' : ''; ?>><?php echo htmlspecialchars($dfLabel, ENT_QUOTES, 'UTF-8'); ?></option>
                                                                <?php endforeach; ?>
                                                            </optgroup>
                                                        </select>
                                                    </div>
                                                    <span class="bd-help-block">This will be the form used when publishing a post<br>IMPORTANT: You can only select forms that have the word <b>"Feature"</b> in the form name</span>
                                                </div>
                                            </div>

                                            <!-- Full Width Row: Post Categories -->
                                            <?php if ($dataId !== 12): ?>
                                            <div class="bd-field-group bd-full-width">
                                                <label class="bd-control-label" for="feature_categories">Post Categories</label>
                                                <div class="bd-controls">
                                                    <textarea id="feature_categories" name="feature_categories" rows="3" class="bd-form-textarea" autocomplete="off"><?php echo getVal($savedSettings, 'feature_categories', ''); ?></textarea>
                                                    <span class="bd-help-block">Comma separated list of categories for this post type. (Ex: Category 1, Category 2, Category 3)</span>
                                                </div>
                                            </div>
                                            <?php else: ?>
                                            <input type="hidden" id="feature_categories" name="feature_categories" value="<?php echo getVal($savedSettings, 'feature_categories', ''); ?>">
                                            <?php endif; ?>

                                            <?php if ($hasPhotoCustomFields): ?>
                                            <!-- Row: Per-Photo Custom Fields Form -->
                                            <div class="bd-field-group" id="photoCustomFieldsGroup">
                                                <div class="bd-label-row">
                                                    <label class="bd-control-label" for="photoFormSelect">Per-Photo Custom Fields Form</label>
                                                    <a target="_blank" class="bd-header-action-link form_link" id="editPhotoFormLink" href="<?php echo $currentPhotoFormSlug !== '' ? ('formBuilder.php?form_name=' . urlencode($currentPhotoFormSlug) . '&amp;action=edit') : 'javascript:void(0);'; ?>" <?php echo $currentPhotoFormSlug === '' ? 'style="opacity: 0.5; cursor: not-allowed;" title="No form selected"' : ''; ?>>
                                                        <span>Edit Form</span>
                                                        <i class="fa fa-external-link" aria-hidden="true"></i>
                                                    </a>
                                                </div>
                                                <div class="bd-controls">
                                                    <div class="bd-select2-wrapper" id="photoFormSelectWrapper">
                                                        <button type="button" class="bd-select2-choice" id="photoFormSelectChoiceBtn">
                                                            <span id="photoFormSelectChoiceLabel"><?php echo htmlspecialchars($currentPhotoFormOptionText, ENT_QUOTES, 'UTF-8'); ?></span>
                                                        </button>
                                                        <div class="bd-select2-drop" id="photoFormSelectDrop">
                                                            <input type="text" class="bd-select2-search-input" id="photoFormSelectSearchInput" placeholder="Search forms..." autocomplete="off">
                                                            <ul class="bd-select2-results" id="photoFormSelectResults"></ul>
                                                        </div>
                                                        <select id="photoFormSelect" name="photo_form_name" class="bd-select2-native-hidden photo_form_select2">
                                                            <option value="" <?php echo ($currentPhotoFormSlug === '') ? 'selected' : ''; ?>>-- No Form Selected --</option>
                                                            <?php if ($currentPhotoFormSlug !== ''): ?>
                                                            <optgroup label="Currently Using">
                                                                <option value="<?php echo htmlspecialchars($currentPhotoFormSlug, ENT_QUOTES, 'UTF-8'); ?>" selected><?php echo htmlspecialchars($currentPhotoFormOptionText, ENT_QUOTES, 'UTF-8'); ?></option>
                                                            </optgroup>
                                                            <?php endif; ?>
                                                            <?php if (!empty($photoForms['customized'])): ?>
                                                            <optgroup label="My Customized Forms">
                                                                <?php foreach ($photoForms['customized'] as $cf): ?>
                                                                    <?php $cfSlug = (string)$cf['form_name']; $cfLabel = (string)$cf['form_title'] . ' [' . $cfSlug . ']'; ?>
                                                                    <option value="<?php echo htmlspecialchars($cfSlug, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($cfSlug === $currentPhotoFormSlug) ? 'selected' : ''; ?>><?php echo htmlspecialchars($cfLabel, ENT_QUOTES, 'UTF-8'); ?></option>
                                                                <?php endforeach; ?>
                                                            </optgroup>
                                                            <?php endif; ?>
                                                            <optgroup label="Default Forms">
                                                                <?php foreach (($photoForms['default'] ?? []) as $df): ?>
                                                                    <?php $dfSlug = (string)$df['form_name']; $dfLabel = (string)$df['form_title'] . ' [' . $dfSlug . ']'; ?>
                                                                    <option value="<?php echo htmlspecialchars($dfSlug, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($dfSlug === $currentPhotoFormSlug) ? 'selected' : ''; ?>><?php echo htmlspecialchars($dfLabel, ENT_QUOTES, 'UTF-8'); ?></option>
                                                                <?php endforeach; ?>
                                                            </optgroup>
                                                        </select>
                                                    </div>
                                                    <span class="bd-help-block">Select the form that controls which fields appear on the per-photo edit screen (Manage Images page). The default form includes Title, Tags, and Description. Admins can add, remove, or reorder fields via the Form Builder. Custom fields save to users_meta per photo; native fields (title, keywords, desc) save to their standard columns.<br>IMPORTANT: Only forms with "Feature - Photo Fields" in the name will appear here.</span>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- ADDITIONAL SETTINGS SECTION (Screenshots 2 & 3) -->
                                        <div class="additional_section">
                                            <h3 class="bd-additional-header" id="accHeaderGeneral">
                                                <span>Additional Settings</span>
                                                <span class="expand_module" aria-hidden="true"><i class="fa fa-chevron-down"></i></span>
                                            </h3>
                                            <div class="additional_section_content show" id="accContentGeneral">
                                                <div class="bd-additional-grid">
                                                    <?php if ($dataId === 73 || $dataId === 12): ?>
                                                    <!-- Row 1 Left: Post Approval -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="post_approval">Post Approval</label>
                                                        <div class="bd-controls">
                                                            <select id="post_approval" name="post_approval" class="bd-form-select">
                                                                <option value="member_control" <?php echo ($postApprovalVal === 'member_control') ? 'selected' : ''; ?>>Member Control Publish Status</option>
                                                                <option value="admin_control" <?php echo ($postApprovalVal === 'admin_control') ? 'selected' : ''; ?>>Admin Moderates All Posts</option>
                                                                <option value="publish_all" <?php echo ($postApprovalVal === 'publish_all') ? 'selected' : ''; ?>>Auto-Publish All Posts</option>
                                                            </select>
                                                            <span class="bd-help-block">NOTE: This is the default setting. The "Post Publishing" settings for each Membership Plan will override the option selected here.</span>
                                                        </div>
                                                    </div>

                                                    <!-- Row 1 Right: Enable Price Slider? -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="enable_price_slider">Enable Price Slider?</label>
                                                        <div class="bd-controls">
                                                            <select id="enable_price_slider" name="enable_price_slider" class="bd-form-select">
                                                                <option value="0" <?php echo ($enablePriceSliderVal === '0') ? 'selected' : ''; ?>>No</option>
                                                                <option value="1" <?php echo ($enablePriceSliderVal === '1') ? 'selected' : ''; ?>>Yes</option>
                                                            </select>
                                                            <span class="bd-help-block">Select Yes if this Post Type supports a price slider</span>
                                                        </div>
                                                    </div>

                                                    <!-- Row 2 Left: Price Slider Minimum Value -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="slider_min">Price Slider Minimum Value</label>
                                                        <div class="bd-controls">
                                                            <input type="text" id="slider_min" name="slider_min" class="bd-form-control" autocomplete="off" value="<?php echo getVal($savedSettings, 'slider_min', ''); ?>">
                                                            <span class="bd-help-block">When entering the numerical value do not add any commas or periods.</span>
                                                        </div>
                                                    </div>

                                                    <!-- Row 2 Right: Price Slider Maximum Value -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="slider_max">Price Slider Maximum Value</label>
                                                        <div class="bd-controls">
                                                            <input type="text" id="slider_max" name="slider_max" class="bd-form-control" autocomplete="off" value="<?php echo getVal($savedSettings, 'slider_max', ''); ?>">
                                                            <span class="bd-help-block">When entering the numerical value do not add any commas or periods.</span>
                                                        </div>
                                                    </div>

                                                    <!-- Row 3 Left: Enable Photo Gallery Videos -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="myform-element-9">Enable Photo Gallery Videos</label>
                                                        <div class="bd-controls">
                                                            <select name="photo_gallery_videos" autocomplete="off" id="myform-element-9" class="bd-form-select">
                                                                <option value="0" <?php echo ($photoGalleryVideosVal === '0') ? 'selected' : ''; ?>>No</option>
                                                                <option value="1" <?php echo ($photoGalleryVideosVal === '1') ? 'selected' : ''; ?>>Yes</option>
                                                            </select>
                                                            <span class="bd-help-block">This will enable members to assign videos to individual photos to be displayed in the photo gallery slider</span>
                                                        </div>
                                                    </div>

                                                    <!-- Row 3 Right: Display Map When Entering Location Information? -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="display_map_location">Display Map When Entering Location Information?</label>
                                                        <div class="bd-controls">
                                                            <select id="display_map_location" name="enable_map" class="bd-form-select">
                                                                <option value="0" <?php echo ($enableMapVal === '0') ? 'selected' : ''; ?>>No</option>
                                                                <option value="1" <?php echo ($enableMapVal === '1') ? 'selected' : ''; ?>>Yes</option>
                                                            </select>
                                                            <span class="bd-help-block">Selecting "No" will hide the map on the Contact Details form in the Member Dashboard when a member enters their location information. This will not impact the member's ability to save a location for their profile</span>
                                                        </div>
                                                    </div>

                                                    <!-- Row 4 Left: Enable Results for Global Website Search -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="enable_global_search">Enable Results for Global Website Search</label>
                                                        <div class="bd-controls">
                                                            <select id="enable_global_search" name="enable_global_search_results_post_setting" class="bd-form-select">
                                                                <option value="0" <?php echo ($enableGlobalSearchVal === '0') ? 'selected' : ''; ?>>No</option>
                                                                <option value="1" <?php echo ($enableGlobalSearchVal === '1') ? 'selected' : ''; ?>>Yes</option>
                                                            </select>
                                                        </div>
                                                    </div>

                                                    <!-- Row 4 Right: Trigger Webhook for Initial Save or Every Save? -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="trigger_webhook_frequency">Trigger Webhook for Initial Save or Every Save?</label>
                                                        <div class="bd-controls">
                                                            <select id="trigger_webhook_frequency" name="webhook_run_status" class="bd-form-select">
                                                                <option value="1" <?php echo ($webhookRunVal === '1') ? 'selected' : ''; ?>>Every Save (default)</option>
                                                                <option value="0" <?php echo ($webhookRunVal === '0') ? 'selected' : ''; ?>>Initial Save Only</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <?php else: ?>
                                                    <!-- Row 1 Left: Post Approval -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="post_approval">Post Approval</label>
                                                        <div class="bd-controls">
                                                            <select id="post_approval" name="post_approval" class="bd-form-select">
                                                                <option value="member_control" <?php echo ($postApprovalVal === 'member_control') ? 'selected' : ''; ?>>Member Control Publish Status</option>
                                                                <option value="admin_control" <?php echo ($postApprovalVal === 'admin_control') ? 'selected' : ''; ?>>Admin Moderates All Posts</option>
                                                                <option value="publish_all" <?php echo ($postApprovalVal === 'publish_all') ? 'selected' : ''; ?>>Auto-Publish All Posts</option>
                                                            </select>
                                                            <span class="bd-help-block">NOTE: This is the default setting. The "Post Publishing" settings for each Membership Plan will override the option selected here.</span>
                                                        </div>
                                                    </div>

                                                    <!-- Row 1 Right: Enable Recurring Events? -->
                                                    <?php if ($isEventFeature): ?>
                                                    <div class="bd-field-group">
                                                        <span class="bd-control-label">Enable Recurring Events?</span>
                                                        <div class="bd-controls">
                                                            <div class="bd-radio-row">
                                                                <label class="bd-radio-inline" for="enable_recurring_events_yes">
                                                                    <input id="enable_recurring_events_yes" type="radio" name="enable_recurring_events_addon" value="1" <?php echo ($enableRecurringVal === '1') ? 'checked' : ''; ?>>
                                                                    <span>Yes</span>
                                                                </label>
                                                                <label class="bd-radio-inline" for="enable_recurring_events_no">
                                                                    <input id="enable_recurring_events_no" type="radio" name="enable_recurring_events_addon" value="0" <?php echo ($enableRecurringVal === '0') ? 'checked' : ''; ?>>
                                                                    <span>No</span>
                                                                </label>
                                                            </div>
                                                            <span class="bd-help-block">Activate the Recurring Events Add-On functionality, which allows posts of this type to recur multiple times between the Start Date and End Date of the post.</span>
                                                        </div>
                                                    </div>
                                                    <?php endif; ?>

                                                    <?php if ($hasPriceSlider): ?>
                                                    <!-- Row 2 Left: Enable Price Slider? -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="enable_price_slider">Enable Price Slider?</label>
                                                        <div class="bd-controls">
                                                            <select id="enable_price_slider" name="enable_price_slider" class="bd-form-select">
                                                                <option value="0" <?php echo ($enablePriceSliderVal === '0') ? 'selected' : ''; ?>>No</option>
                                                                <option value="1" <?php echo ($enablePriceSliderVal === '1') ? 'selected' : ''; ?>>Yes</option>
                                                            </select>
                                                            <span class="bd-help-block">Select Yes if this Post Type supports a price slider</span>
                                                        </div>
                                                    </div>
                                                    <?php endif; ?>

                                                    <!-- Row 2 Right: Display Map When Entering Location Information? -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="display_map_location">Display Map When Entering Location Information?</label>
                                                        <div class="bd-controls">
                                                            <select id="display_map_location" name="enable_map" class="bd-form-select">
                                                                <option value="0" <?php echo ($enableMapVal === '0') ? 'selected' : ''; ?>>No</option>
                                                                <option value="1" <?php echo ($enableMapVal === '1') ? 'selected' : ''; ?>>Yes</option>
                                                            </select>
                                                            <span class="bd-help-block">Selecting "No" will hide the map on the Contact Details form in the Member Dashboard when a member enters their location information. This will not impact the member's ability to save a location for their profile</span>
                                                        </div>
                                                    </div>

                                                    <?php if ($hasPriceSlider): ?>
                                                    <!-- Conditional Price Slider Min / Max -->
                                                    <div class="bd-price-slider-row<?php echo ($enablePriceSliderVal === '1') ? '' : ' is-hidden'; ?>" id="priceSliderRangeRow">
                                                        <div class="bd-field-group">
                                                            <label class="bd-control-label" for="slider_min">Price Slider Minimum Value</label>
                                                            <div class="bd-controls">
                                                                <input type="text" id="slider_min" name="slider_min" class="bd-form-control" autocomplete="off" value="<?php echo getVal($savedSettings, 'slider_min', ''); ?>">
                                                                <span class="bd-help-block">When entering the numerical value do not add any commas or periods.</span>
                                                            </div>
                                                        </div>
                                                        <div class="bd-field-group">
                                                            <label class="bd-control-label" for="slider_max">Price Slider Maximum Value</label>
                                                            <div class="bd-controls">
                                                                <input type="text" id="slider_max" name="slider_max" class="bd-form-control" autocomplete="off" value="<?php echo getVal($savedSettings, 'slider_max', ''); ?>">
                                                                <span class="bd-help-block">When entering the numerical value do not add any commas or periods.</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <?php endif; ?>

                                                    <!-- Row 3 Left: Enable Results for Global Website Search -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="enable_global_search">Enable Results for Global Website Search</label>
                                                        <div class="bd-controls">
                                                            <select id="enable_global_search" name="enable_global_search_results_post_setting" class="bd-form-select">
                                                                <option value="0" <?php echo ($enableGlobalSearchVal === '0') ? 'selected' : ''; ?>>No</option>
                                                                <option value="1" <?php echo ($enableGlobalSearchVal === '1') ? 'selected' : ''; ?>>Yes</option>
                                                            </select>
                                                        </div>
                                                    </div>

                                                    <!-- Row 3 Right: Trigger Webhook for Initial Save or Every Save? -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="trigger_webhook_frequency">Trigger Webhook for Initial Save or Every Save?</label>
                                                        <div class="bd-controls">
                                                            <select id="trigger_webhook_frequency" name="webhook_run_status" class="bd-form-select">
                                                                <option value="1" <?php echo ($webhookRunVal === '1') ? 'selected' : ''; ?>>Every Save (default)</option>
                                                                <option value="0" <?php echo ($webhookRunVal === '0') ? 'selected' : ''; ?>>Initial Save Only</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Full Width Bottom Save Changes Button (Screenshot 3) -->
                                    <div class="bd-form-actions" style="display: flex; gap: 10px; justify-content: flex-end; align-items: center;">
                                        <button type="button" class="btn-sync-bd-pt" onclick="syncFromBdApi(<?php echo (int)$dataId; ?>)" title="Fetch and sync settings from Brilliant Directories API" style="height: 42px; font-size: 13px;">
                                            <i class="fa fa-refresh"></i> Sync from BD
                                        </button>
                                        <button type="submit" class="bottom-save-btn-bd">Save Changes</button>
                                    </div>
                                </div>

                                <!-- TAB 2: PROFILE PAGE DESIGN -->
                                <div class="tab-panel" id="tab-profile">
                                    <?php
                                    $profilePdo = isset($pdo) && $pdo ? $pdo : getDbConnection();
                                    $profileOrderOptions = getProfileDisplayOrderOptions($profilePdo);
                                    $codeTemplateOptions = getPostTypeCodeTemplates($profilePdo);
                                    $profileRevisions = getPostTypeRevisions((int)$dataId);
                                    $currentTabOrder = (string)($savedSettings['profile_display_order'] ?? $savedSettings['profile_tab_order'] ?? '1');
                                    $currentTabOrderNum = preg_match('/^-?\d+/', trim($currentTabOrder), $mOrder) ? $mOrder[0] : '1';
                                    $currentProfilePerPage = (string)($savedSettings['profile_per_page'] ?? '10');
                                    $profileHeaderVal = (string)($savedSettings['profile_header_code'] ?? $savedSettings['profile_header'] ?? '');
                                    $profileLoopVal   = (string)($savedSettings['profile_loop_code'] ?? $savedSettings['profile_results_layout'] ?? '');
                                    $profileFooterVal = (string)($savedSettings['profile_footer_code'] ?? $savedSettings['profile_footer'] ?? '');
                                    if (($profileHeaderVal === '' || $profileLoopVal === '' || $profileFooterVal === '') && $profilePdo) {
                                        try {
                                            $stmtPtCode = $profilePdo->prepare("SELECT profile_header, profile_results_layout, profile_footer FROM data_categories WHERE data_id = ? LIMIT 1");
                                            $stmtPtCode->execute([(int)$dataId]);
                                            $ptCodeRow = $stmtPtCode->fetch(PDO::FETCH_ASSOC);
                                            if ($ptCodeRow) {
                                                if ($profileHeaderVal === '' && !empty($ptCodeRow['profile_header'])) {
                                                    $profileHeaderVal = (string)$ptCodeRow['profile_header'];
                                                }
                                                if ($profileLoopVal === '' && !empty($ptCodeRow['profile_results_layout'])) {
                                                    $profileLoopVal = (string)$ptCodeRow['profile_results_layout'];
                                                }
                                                if ($profileFooterVal === '' && !empty($ptCodeRow['profile_footer'])) {
                                                    $profileFooterVal = (string)$ptCodeRow['profile_footer'];
                                                }
                                            }
                                        } catch (\Throwable $e) {}
                                    }
                                    ?>
                                    <div class="bd-tab-card">
                                        <div class="bd-two-col-grid bd-profile-grid">
                                            <!-- Row 1 Left: Profile Page Tab Title -->
                                            <div class="bd-field-group">
                                                <label class="bd-control-label" for="profile_tab_title">Profile Page Tab Title</label>
                                                <div class="bd-controls">
                                                    <input type="text" class="bd-form-control" id="profile_tab_title" name="profile_tab" value="<?php echo htmlspecialchars((string)($savedSettings['profile_tab'] ?? 'Overview'), ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off">
                                                </div>
                                            </div>

                                            <!-- Row 1 Right: Profile Page Tab Order -->
                                            <div class="bd-field-group">
                                                <label class="bd-control-label" for="profile_tab_order">Profile Page Tab Order</label>
                                                <div class="bd-controls">
                                                    <select class="bd-form-select" id="profile_tab_order" name="profile_display_order">
                                                        <?php foreach ($profileOrderOptions as $orderOpt): ?>
                                                            <option value="<?php echo htmlspecialchars($orderOpt['value'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($currentTabOrderNum === $orderOpt['value']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($orderOpt['label'], ENT_QUOTES, 'UTF-8'); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <span class="bd-help-block">Sets the display order of the tab on the member profile pages.</span>
                                                </div>
                                            </div>

                                            <!-- Row 2 Left: Number of Posts Displayed in Tab -->
                                            <div class="bd-field-group">
                                                <label class="bd-control-label" for="profile_per_page">Number of Posts Displayed in Tab</label>
                                                <div class="bd-controls">
                                                    <input type="text" inputmode="numeric" class="bd-form-control" id="profile_per_page" name="profile_per_page" value="<?php echo htmlspecialchars($currentProfilePerPage, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off">
                                                </div>
                                            </div>

                                            <!-- Row 2 Right: Profile Page Code Button Holder -->
                                            <div class="bd-field-group" id="button-profile-page-holder">
                                                <label class="bd-control-label" for="profile_code_hidden_button">Profile Page Code</label>
                                                <div class="bd-controls">
                                                    <a href="javascript:void(0);" class="sbuttonwiz4 bd-code-reveal-btn" id="profile_code_hidden_button" role="button" onclick="toggleProfileCodeSection()">
                                                        <i class="fa fa-code fa-fw" aria-hidden="true"></i>
                                                        <span>Click To View/Edit Code</span>
                                                    </a>
                                                    <input type="hidden" id="profile_restore_code" name="profile_restore_code" value="<?php echo getVal($savedSettings, 'profile_restore_code', '1'); ?>">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Expandable Profile Code Editors Section -->
                                        <div id="profileCodeEditors" class="bd-profile-code-section" style="display: none;">
                                            <!-- Dark Navy Revisions & Restore Bar -->
                                            <div class="bd-code-header-bar">
                                                <div class="bd-code-bar-left">
                                                    <select class="bd-code-header-select bd-rev-select" id="profile_revision_select" aria-label="Select Revision">
                                                        <option value="">Select Revision</option>
                                                        <?php foreach ($profileRevisions as $rev): ?>
                                                            <option value="<?php echo htmlspecialchars((string)$rev['revision_id'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string)$rev['label'], ENT_QUOTES, 'UTF-8'); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="button" class="bd-btn-load-revision" onclick="loadRevision('profile')">Load Revision</button>
                                                </div>
                                                <div class="bd-code-bar-right">
                                                    <select class="bd-code-header-select bd-tpl-select" id="profile_template_select" aria-label="Restore Default Code">
                                                        <option value="0" disabled>Restore Default Code</option>
                                                        <?php foreach ($codeTemplateOptions as $tplOpt): ?>
                                                            <option value="<?php echo (int)$tplOpt['data_id']; ?>" <?php echo ((int)$tplOpt['data_id'] === (int)$dataId) ? 'selected' : ''; ?>><?php echo htmlspecialchars($tplOpt['data_name'], ENT_QUOTES, 'UTF-8'); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="button" class="bd-btn-restore-code" onclick="restoreDefaultCode('profile')">Restore &gt;</button>
                                                </div>
                                            </div>

                                            <!-- Page Header Code -->
                                            <div class="bd-field-group bd-full-width bd-code-field-group">
                                                <label class="bd-control-label" for="profile_header_code">Page Header Code</label>
                                                <div class="bd-controls">
                                                    <div class="bd-cm-wrapper" data-editor-id="profile_header_code">
                                                        <div class="bd-cm-toolbar">
                                                            <div class="bd-cm-tools-left">
                                                                <button type="button" class="bd-cm-tool-btn bd-cm-search-btn" title="Find in Code" onclick="toggleCmFind(this)">
                                                                    <i class="fa fa-search" aria-hidden="true"></i>
                                                                </button>
                                                            </div>
                                                            <div class="bd-cm-tools-right">
                                                                <button type="button" class="bd-cm-tool-btn" title="Undo" onclick="cmUndo(this)"><i class="fa fa-undo" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Redo" onclick="cmRedo(this)"><i class="fa fa-repeat" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Toggle Dark Mode" onclick="toggleCmDark(this)"><i class="fa-regular fa-moon" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Copy Code" onclick="copyCode('profile_header_code')"><i class="fa-regular fa-copy" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Toggle Fullscreen" onclick="toggleCmFullscreen(this)"><i class="fa fa-expand" aria-hidden="true"></i></button>
                                                            </div>
                                                        </div>
                                                        <div class="bd-cm-find-bar" style="display: none;">
                                                            <input type="text" class="bd-cm-find-input" placeholder="Find code...">
                                                            <span class="bd-cm-find-count"></span>
                                                            <button type="button" class="bd-cm-find-nav" data-dir="prev" title="Previous Match">&#9650;</button>
                                                            <button type="button" class="bd-cm-find-nav" data-dir="next" title="Next Match">&#9660;</button>
                                                            <button type="button" class="bd-cm-find-close" title="Close Find">&times;</button>
                                                        </div>
                                                        <div class="bd-cm-body">
                                                            <div class="bd-cm-gutter" aria-hidden="true">1</div>
                                                            <textarea class="bd-cm-textarea" id="profile_header_code" name="profile_header" spellcheck="false"><?php echo htmlspecialchars($profileHeaderVal, ENT_QUOTES, 'UTF-8'); ?></textarea>
                                                        </div>
                                                    </div>
                                                    <span class="bd-help-block">This text will appear in the tab and above the data results on the member profile pages.</span>
                                                </div>
                                            </div>

                                            <!-- Page Loop Code -->
                                            <div class="bd-field-group bd-full-width bd-code-field-group">
                                                <label class="bd-control-label" for="profile_loop_code">Page Loop Code</label>
                                                <div class="bd-controls">
                                                    <div class="bd-cm-wrapper" data-editor-id="profile_loop_code">
                                                        <div class="bd-cm-toolbar">
                                                            <div class="bd-cm-tools-left">
                                                                <button type="button" class="bd-cm-tool-btn bd-cm-search-btn" title="Find in Code" onclick="toggleCmFind(this)">
                                                                    <i class="fa fa-search" aria-hidden="true"></i>
                                                                </button>
                                                            </div>
                                                            <div class="bd-cm-tools-right">
                                                                <button type="button" class="bd-cm-tool-btn" title="Undo" onclick="cmUndo(this)"><i class="fa fa-undo" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Redo" onclick="cmRedo(this)"><i class="fa fa-repeat" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Toggle Dark Mode" onclick="toggleCmDark(this)"><i class="fa-regular fa-moon" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Copy Code" onclick="copyCode('profile_loop_code')"><i class="fa-regular fa-copy" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Toggle Fullscreen" onclick="toggleCmFullscreen(this)"><i class="fa fa-expand" aria-hidden="true"></i></button>
                                                            </div>
                                                        </div>
                                                        <div class="bd-cm-find-bar" style="display: none;">
                                                            <input type="text" class="bd-cm-find-input" placeholder="Find code...">
                                                            <span class="bd-cm-find-count"></span>
                                                            <button type="button" class="bd-cm-find-nav" data-dir="prev" title="Previous Match">&#9650;</button>
                                                            <button type="button" class="bd-cm-find-nav" data-dir="next" title="Next Match">&#9660;</button>
                                                            <button type="button" class="bd-cm-find-close" title="Close Find">&times;</button>
                                                        </div>
                                                        <div class="bd-cm-body">
                                                            <div class="bd-cm-gutter" aria-hidden="true">1</div>
                                                            <textarea class="bd-cm-textarea" id="profile_loop_code" name="profile_results_layout" spellcheck="false"><?php echo htmlspecialchars($profileLoopVal, ENT_QUOTES, 'UTF-8'); ?></textarea>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Page Footer Code -->
                                            <div class="bd-field-group bd-full-width bd-code-field-group">
                                                <label class="bd-control-label" for="profile_footer_code">Page Footer Code</label>
                                                <div class="bd-controls">
                                                    <div class="bd-cm-wrapper" data-editor-id="profile_footer_code">
                                                        <div class="bd-cm-toolbar">
                                                            <div class="bd-cm-tools-left">
                                                                <button type="button" class="bd-cm-tool-btn bd-cm-search-btn" title="Find in Code" onclick="toggleCmFind(this)">
                                                                    <i class="fa fa-search" aria-hidden="true"></i>
                                                                </button>
                                                            </div>
                                                            <div class="bd-cm-tools-right">
                                                                <button type="button" class="bd-cm-tool-btn" title="Undo" onclick="cmUndo(this)"><i class="fa fa-undo" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Redo" onclick="cmRedo(this)"><i class="fa fa-repeat" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Toggle Dark Mode" onclick="toggleCmDark(this)"><i class="fa-regular fa-moon" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Copy Code" onclick="copyCode('profile_footer_code')"><i class="fa-regular fa-copy" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Toggle Fullscreen" onclick="toggleCmFullscreen(this)"><i class="fa fa-expand" aria-hidden="true"></i></button>
                                                            </div>
                                                        </div>
                                                        <div class="bd-cm-find-bar" style="display: none;">
                                                            <input type="text" class="bd-cm-find-input" placeholder="Find code...">
                                                            <span class="bd-cm-find-count"></span>
                                                            <button type="button" class="bd-cm-find-nav" data-dir="prev" title="Previous Match">&#9650;</button>
                                                            <button type="button" class="bd-cm-find-nav" data-dir="next" title="Next Match">&#9660;</button>
                                                            <button type="button" class="bd-cm-find-close" title="Close Find">&times;</button>
                                                        </div>
                                                        <div class="bd-cm-body">
                                                            <div class="bd-cm-gutter" aria-hidden="true">1</div>
                                                            <textarea class="bd-cm-textarea" id="profile_footer_code" name="profile_footer" spellcheck="false"><?php echo htmlspecialchars($profileFooterVal, ENT_QUOTES, 'UTF-8'); ?></textarea>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Full Width Bottom Save Changes Button -->
                                    <div class="bd-form-actions" style="display: flex; gap: 10px; justify-content: flex-end; align-items: center;">
                                        <button type="button" class="btn-sync-bd-pt" onclick="syncFromBdApi(<?php echo (int)$dataId; ?>)" title="Fetch and sync settings from Brilliant Directories API" style="height: 42px; font-size: 13px;">
                                            <i class="fa fa-refresh"></i> Sync from BD
                                        </button>
                                        <button type="submit" class="bottom-save-btn-bd">Save Changes</button>
                                    </div>
                                </div>

                                <?php if (!$isSubAccount): ?>
                                <!-- TAB 3: SEARCH RESULTS DESIGN -->
                                <div class="tab-panel" id="tab-search">
                                    <?php
                                    $searchPdo = isset($pdo) && $pdo ? $pdo : getDbConnection();
                                    $searchTemplateOptions = isset($codeTemplateOptions) ? $codeTemplateOptions : getPostTypeCodeTemplates($searchPdo);
                                    $searchRevisions = getPostTypeRevisions((int)$dataId);
                                    $searchHeaderVal = (string)($savedSettings['search_header_code'] ?? $savedSettings['category_header'] ?? '');
                                    $searchLoopVal   = (string)($savedSettings['search_results_div'] ?? $savedSettings['search_loop_code'] ?? $savedSettings['search_results'] ?? '');
                                    $searchFooterVal = (string)($savedSettings['search_footer_code'] ?? $savedSettings['category_footer'] ?? '');

                                    $kwFilter = (string)($savedSettings['keyword_search_filter'] ?? $savedSettings['post_keyword_search'] ?? 'level_3');
                                    $lazyOpt = (string)($savedSettings['enableLazyLoad'] ?? $savedSettings['enable_lazy_load'] ?? '0');
                                    $orderOpt = (string)($savedSettings['category_order_by'] ?? $savedSettings['order_results_by'] ?? 'alphabet-asc');
                                    $cacheOpt = (string)($savedSettings['post_type_cache_system'] ?? '0');
                                    $priorityFlag = (string)($savedSettings['search_priority_flag'] ?? $savedSettings['category_ignore_search_priority'] ?? '0');
                                    $curSidebar = (string)($savedSettings['category_sidebar'] ?? $savedSettings['sidebar_to_use'] ?? 'Post Search Result');
                                    $curSearchModule = (string)($savedSettings['sidebar_search_module'] ?? 'Bootstrap Theme - Module - Event Search');
                                    $sbPos = strtolower((string)($savedSettings['sidebar_position_mobile'] ?? $savedSettings['sidebar_mobile_position'] ?? 'bottom'));
                                    $startView = (string)($savedSettings['search_results_start_view'] ?? '0');
                                    $showExpire = (string)($savedSettings['show_expire_post'] ?? '0');
                                    $photoSlider = (string)($savedSettings['search_results_photo_slider'] ?? '0');

                                    if (isset($savedSettings['enable_search_results_map'])) {
                                        $isMapOptionYes = ((string)$savedSettings['enable_search_results_map'] === '1' || strtolower((string)$savedSettings['enable_search_results_map']) === 'yes');
                                    } elseif (isset($savedSettings['display_google_map_option'])) {
                                        $isMapOptionYes = (strtolower((string)$savedSettings['display_google_map_option']) === 'yes' || (string)$savedSettings['display_google_map_option'] === '1');
                                    } else {
                                        $isMapOptionYes = true;
                                    }

                                    $orderOptions = [
                                        'publish-desc'    => 'Date Posted (Earliest Date Last)',
                                        'publish-asc'     => 'Date Posted (Earliest Date First)',
                                        'date-start-desc' => 'Start Date (Earliest Date Last) - If Applicable',
                                        'date-start-asc'  => 'Start Date (Earliest Date First) - If Applicable',
                                        'date-end-desc'   => 'End Date (Earliest Date Last) - If Applicable',
                                        'date-end-asc'    => 'End Date (Earliest Date First) - If Applicable',
                                        'post-id-asc'     => 'Post ID (Smallest to Largest)',
                                        'post-id-desc'    => 'Post ID (Largest to Smallest)',
                                        'alphabet-asc'    => 'Post Title A - Z',
                                        'alphabet-desc'   => 'Post Title Z - A'
                                    ];
                                    if ($orderOpt !== '' && !isset($orderOptions[$orderOpt])) {
                                        $orderOptions[$orderOpt] = $orderOpt;
                                    }

                                    $defaultSidebars = [
                                        'Global Website Search',
                                        'Member Profile Page',
                                        'Member Search Result',
                                        'Personal Post Feed',
                                        'Post Search Result',
                                        'Post Single Page'
                                    ];
                                    $customSidebars = [];
                                    if ($searchPdo) {
                                        try {
                                            $sbStmt = $searchPdo->query("SELECT `sidebar_name` FROM `sidebars` WHERE `sidebar_name` <> '' ORDER BY `sidebar_name` ASC");
                                            if ($sbStmt) {
                                                while ($sbRow = $sbStmt->fetch(PDO::FETCH_ASSOC)) {
                                                    $sbName = trim((string)($sbRow['sidebar_name'] ?? ''));
                                                    if ($sbName !== '' && !in_array($sbName, $defaultSidebars, true)) {
                                                        $customSidebars[] = $sbName;
                                                    }
                                                }
                                            }
                                        } catch (Throwable $e) {
                                            // Ignore optional custom sidebars query errors
                                        }
                                    }

                                    $searchModuleOptions = [
                                        'Bootstrap Theme - Module - Event Search',
                                        'No Search Module - None',
                                        'Bootstrap Theme - Search Module - Keyword Only',
                                        'Bootstrap Theme - Search Module - Keyword_Location',
                                        'Bootstrap Theme - Search Module - Local Radius Search',
                                        'Bootstrap Theme - Search Module - Top Category Only',
                                        'Bootstrap Theme - Search Module - Top_Category_Location',
                                        'Bootstrap Theme - Search Module - Top_Sub_Category',
                                        'Bootstrap Theme - Search Module - Top_Sub_Location',
                                        'Bootstrap Theme - Search Module - Top_Sub_Sub-Sub_Category',
                                        'Bootstrap Theme - Search Module - Top_Sub_Sub-Sub_Location',
                                        'Bootstrap Theme - Search Module - Sub Category Only',
                                        'Bootstrap Theme - Search Module - Sub_Location',
                                        'Bootstrap Theme - Search Module - Sub_Sub_Sub_Location',
                                        'Bootstrap Theme - Module - Member Article Search',
                                        'Bootstrap Theme - Module - Digital Products Search',
                                        'Bootstrap Theme - Module - Audio Search',
                                        'Bootstrap Theme - Module - Blog Articles Search',
                                        'Bootstrap Theme - Module - Classifieds Search',
                                        'Bootstrap Theme - Module - Coupons Search',
                                        'Bootstrap Theme - Module - Discussion Search',
                                        'Bootstrap Theme - Module - Jobs Search',
                                        'Bootstrap Theme - Module - Photo Albums Search',
                                        'Bootstrap Theme - Dynamic Category Filter - Top Level Category',
                                        'Bootstrap Theme - Dynamic Category Filter - Top Level Category + Location',
                                        'Bootstrap Theme - Dynamic Category Filter - Top + Sub Level Category',
                                        'Bootstrap Theme - Dynamic Category Filter - Top + Sub Level Category + Location',
                                        'Bootstrap Theme - Dynamic Category Filter - Sub + Sub-Sub Level Category',
                                        'Bootstrap Theme - Dynamic Category Filter - Sub + Sub-Sub Level Category + Location',
                                        'Bootstrap Theme - Dynamic Category Filter - Top + Sub + Sub-Sub Level Category',
                                        'Bootstrap Theme - Dynamic Category Filter - Top + Sub + Sub-Sub Level Category + Location',
                                        'Bootstrap Theme - Module - Products Search',
                                        'Bootstrap Theme - Module - Property Search',
                                        'Bootstrap Theme - Module - Videos Search',
                                        'Bootstrap Theme - Module - Reviews Search',
                                        'Bootstrap Theme - Search Module - Custom 1',
                                        'Bootstrap Theme - Search Module - Custom 2',
                                        'Bootstrap Theme - Search Module - Custom 3'
                                    ];
                                    if ($curSearchModule !== '' && !in_array($curSearchModule, $searchModuleOptions, true)) {
                                        array_unshift($searchModuleOptions, $curSearchModule);
                                    }
                                    ?>
                                    <div class="bd-tab-card">
                                        <div class="display_none">
                                            <input type="hidden" id="category_tab" name="category_tab" value="<?php echo getVal($savedSettings, 'category_tab', 'Tab Name'); ?>">
                                            <input type="hidden" id="display_order" name="display_order" value="<?php echo getVal($savedSettings, 'display_order', '0'); ?>">
                                        </div>

                                        <!-- Top Grid: H1, H2, Search Results per Page, Search Result Code -->
                                        <div class="bd-two-col-grid bd-search-grid">
                                            <!-- Row 1 Left: Search Results Page Title - H1 -->
                                            <div class="bd-field-group">
                                                <label class="bd-control-label" for="h1">Search Results Page Title - H1</label>
                                                <div class="bd-controls">
                                                    <input type="text" class="bd-form-control" id="h1" name="h1" value="<?php echo htmlspecialchars((string)($savedSettings['h1'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off">
                                                </div>
                                            </div>

                                            <!-- Row 1 Right: Search Results Page Sub-Title - H2 -->
                                            <div class="bd-field-group">
                                                <label class="bd-control-label" for="h2">Search Results Page Sub-Title  - H2</label>
                                                <div class="bd-controls">
                                                    <input type="text" class="bd-form-control" id="h2" name="h2" value="<?php echo htmlspecialchars((string)($savedSettings['h2'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off">
                                                </div>
                                            </div>

                                            <!-- Row 2 Left: Search Results per Page -->
                                            <div class="bd-field-group">
                                                <label class="bd-control-label" for="search_results_per_page">Search Results per Page</label>
                                                <div class="bd-controls">
                                                    <input type="text" inputmode="numeric" class="bd-form-control" id="search_results_per_page" name="per_page" value="<?php echo htmlspecialchars((string)($savedSettings['per_page'] ?? '12'), ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off">
                                                    <span class="bd-help-block">This controls how many total results will appear on a search results page by default. NOTE: Recommended Maximum Limit 500 in order to maintain optimal website speed</span>
                                                </div>
                                            </div>

                                            <!-- Row 2 Right: Search Result Code -->
                                            <div class="bd-field-group" id="button-search-results-holder">
                                                <label class="bd-control-label" for="search_code_hidden_button">Search Result Code</label>
                                                <div class="bd-controls">
                                                    <a href="javascript:void(0);" class="sbuttonwiz4 bd-code-reveal-btn" id="search_code_hidden_button" role="button" onclick="toggleSearchCodeSection()">
                                                        <i class="fa fa-code fa-fw" aria-hidden="true"></i>
                                                        <span>Click To View/Edit Code</span>
                                                    </a>
                                                    <input type="hidden" id="search_code_hidden" name="search_code_hidden" value="<?php echo getVal($savedSettings, 'search_code_hidden', '1'); ?>">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Expandable Search Result Code Editors Section -->
                                        <div id="searchCodeEditors" class="bd-profile-code-section" style="display: none;">
                                            <!-- Dark Navy Revisions & Restore Bar -->
                                            <div class="bd-code-header-bar">
                                                <div class="bd-code-bar-left">
                                                    <select class="bd-code-header-select bd-rev-select" id="search_revision_select" aria-label="Select Revision">
                                                        <option value="">Select Revision</option>
                                                        <?php foreach ($searchRevisions as $rev): ?>
                                                            <option value="<?php echo htmlspecialchars((string)$rev['revision_id'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string)$rev['label'], ENT_QUOTES, 'UTF-8'); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="button" class="bd-btn-load-revision" onclick="loadRevision('search')">Load Revision</button>
                                                </div>
                                                <div class="bd-code-bar-right">
                                                    <select class="bd-code-header-select bd-tpl-select" id="search_template_select" aria-label="Restore Default Code">
                                                        <option value="0" disabled>Restore Default Code</option>
                                                        <?php foreach ($searchTemplateOptions as $tplOpt): ?>
                                                            <option value="<?php echo (int)$tplOpt['data_id']; ?>" <?php echo ((int)$tplOpt['data_id'] === (int)$dataId) ? 'selected' : ''; ?>><?php echo htmlspecialchars($tplOpt['data_name'], ENT_QUOTES, 'UTF-8'); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="button" class="bd-btn-restore-code" onclick="restoreDefaultCode('search')">Restore &gt;</button>
                                                </div>
                                            </div>

                                            <!-- Page Header Code -->
                                            <div class="bd-field-group bd-full-width bd-code-field-group">
                                                <label class="bd-control-label" for="search_header_code">Page Header Code</label>
                                                <div class="bd-controls">
                                                    <div class="bd-cm-wrapper" data-editor-id="search_header_code">
                                                        <div class="bd-cm-toolbar">
                                                            <div class="bd-cm-tools-left">
                                                                <button type="button" class="bd-cm-tool-btn bd-cm-search-btn" title="Find in Code" onclick="toggleCmFind(this)">
                                                                    <i class="fa fa-search" aria-hidden="true"></i>
                                                                </button>
                                                            </div>
                                                            <div class="bd-cm-tools-right">
                                                                <button type="button" class="bd-cm-tool-btn" title="Undo" onclick="cmUndo(this)"><i class="fa fa-undo" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Redo" onclick="cmRedo(this)"><i class="fa fa-repeat" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Toggle Dark Mode" onclick="toggleCmDark(this)"><i class="fa-regular fa-moon" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Copy Code" onclick="copyCode('search_header_code')"><i class="fa-regular fa-copy" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Toggle Fullscreen" onclick="toggleCmFullscreen(this)"><i class="fa fa-expand" aria-hidden="true"></i></button>
                                                            </div>
                                                        </div>
                                                        <div class="bd-cm-find-bar" style="display: none;">
                                                            <input type="text" class="bd-cm-find-input" placeholder="Find code...">
                                                            <span class="bd-cm-find-count"></span>
                                                            <button type="button" class="bd-cm-find-nav" data-dir="prev" title="Previous Match">&#9650;</button>
                                                            <button type="button" class="bd-cm-find-nav" data-dir="next" title="Next Match">&#9660;</button>
                                                            <button type="button" class="bd-cm-find-close" title="Close Find">&times;</button>
                                                        </div>
                                                        <div class="bd-cm-body">
                                                            <div class="bd-cm-gutter" aria-hidden="true">1</div>
                                                            <textarea class="bd-cm-textarea" id="search_header_code" name="category_header" spellcheck="false"><?php echo htmlspecialchars($searchHeaderVal, ENT_QUOTES, 'UTF-8'); ?></textarea>
                                                        </div>
                                                    </div>
                                                    <span class="bd-help-block">This text will appear in the tab and above the data results on the category and search result pages.</span>
                                                </div>
                                            </div>

                                            <!-- Page Loop Code -->
                                            <div class="bd-field-group bd-full-width bd-code-field-group">
                                                <label class="bd-control-label" for="search_loop_code">Page Loop Code</label>
                                                <div class="bd-controls">
                                                    <div class="bd-cm-wrapper" data-editor-id="search_loop_code">
                                                        <div class="bd-cm-toolbar">
                                                            <div class="bd-cm-tools-left">
                                                                <button type="button" class="bd-cm-tool-btn bd-cm-search-btn" title="Find in Code" onclick="toggleCmFind(this)">
                                                                    <i class="fa fa-search" aria-hidden="true"></i>
                                                                </button>
                                                            </div>
                                                            <div class="bd-cm-tools-right">
                                                                <button type="button" class="bd-cm-tool-btn" title="Undo" onclick="cmUndo(this)"><i class="fa fa-undo" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Redo" onclick="cmRedo(this)"><i class="fa fa-repeat" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Toggle Dark Mode" onclick="toggleCmDark(this)"><i class="fa-regular fa-moon" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Copy Code" onclick="copyCode('search_loop_code')"><i class="fa-regular fa-copy" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Toggle Fullscreen" onclick="toggleCmFullscreen(this)"><i class="fa fa-expand" aria-hidden="true"></i></button>
                                                            </div>
                                                        </div>
                                                        <div class="bd-cm-find-bar" style="display: none;">
                                                            <input type="text" class="bd-cm-find-input" placeholder="Find code...">
                                                            <span class="bd-cm-find-count"></span>
                                                            <button type="button" class="bd-cm-find-nav" data-dir="prev" title="Previous Match">&#9650;</button>
                                                            <button type="button" class="bd-cm-find-nav" data-dir="next" title="Next Match">&#9660;</button>
                                                            <button type="button" class="bd-cm-find-close" title="Close Find">&times;</button>
                                                        </div>
                                                        <div class="bd-cm-body">
                                                            <div class="bd-cm-gutter" aria-hidden="true">1</div>
                                                            <textarea class="bd-cm-textarea" id="search_loop_code" name="search_results_div" spellcheck="false"><?php echo htmlspecialchars($searchLoopVal, ENT_QUOTES, 'UTF-8'); ?></textarea>
                                                        </div>
                                                    </div>
                                                    <span class="bd-help-block">This is the layout design that will be repeated and displayed in search results</span>
                                                </div>
                                            </div>

                                            <!-- Page Footer Code -->
                                            <div class="bd-field-group bd-full-width bd-code-field-group">
                                                <label class="bd-control-label" for="search_footer_code">Page Footer Code</label>
                                                <div class="bd-controls">
                                                    <div class="bd-cm-wrapper" data-editor-id="search_footer_code">
                                                        <div class="bd-cm-toolbar">
                                                            <div class="bd-cm-tools-left">
                                                                <button type="button" class="bd-cm-tool-btn bd-cm-search-btn" title="Find in Code" onclick="toggleCmFind(this)">
                                                                    <i class="fa fa-search" aria-hidden="true"></i>
                                                                </button>
                                                            </div>
                                                            <div class="bd-cm-tools-right">
                                                                <button type="button" class="bd-cm-tool-btn" title="Undo" onclick="cmUndo(this)"><i class="fa fa-undo" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Redo" onclick="cmRedo(this)"><i class="fa fa-repeat" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Toggle Dark Mode" onclick="toggleCmDark(this)"><i class="fa-regular fa-moon" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Copy Code" onclick="copyCode('search_footer_code')"><i class="fa-regular fa-copy" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Toggle Fullscreen" onclick="toggleCmFullscreen(this)"><i class="fa fa-expand" aria-hidden="true"></i></button>
                                                            </div>
                                                        </div>
                                                        <div class="bd-cm-find-bar" style="display: none;">
                                                            <input type="text" class="bd-cm-find-input" placeholder="Find code...">
                                                            <span class="bd-cm-find-count"></span>
                                                            <button type="button" class="bd-cm-find-nav" data-dir="prev" title="Previous Match">&#9650;</button>
                                                            <button type="button" class="bd-cm-find-nav" data-dir="next" title="Next Match">&#9660;</button>
                                                            <button type="button" class="bd-cm-find-close" title="Close Find">&times;</button>
                                                        </div>
                                                        <div class="bd-cm-body">
                                                            <div class="bd-cm-gutter" aria-hidden="true">1</div>
                                                            <textarea class="bd-cm-textarea" id="search_footer_code" name="category_footer" spellcheck="false"><?php echo htmlspecialchars($searchFooterVal, ENT_QUOTES, 'UTF-8'); ?></textarea>
                                                        </div>
                                                    </div>
                                                    <span class="bd-help-block">This text will appear in the tab and below the data results on the category and search result pages.</span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- ADDITIONAL SETTINGS SECTION (Single-Column Full-Width Stack, Expanded by Default) -->
                                        <div class="additional_section search_results">
                                            <h3 class="bd-additional-header" id="accHeaderSearch">
                                                <span>ADDITIONAL SETTINGS</span>
                                                <a href="javascript:void(0);" class="expand_module" role="button" aria-label="Toggle Search Additional Settings">
                                                    <i class="fa fa-chevron-down" aria-hidden="true"></i>
                                                </a>
                                            </h3>
                                            <div class="additional_section_content show" id="accContentSearch">
                                                <div class="bd-additional-stack">
                                                    <!-- 1. Post Keyword Search Options -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="post_keyword_search_options">Post Keyword Search Options</label>
                                                        <div class="bd-controls">
                                                            <select class="bd-form-select" id="post_keyword_search_options" name="keyword_search_filter">
                                                                <option value="level_2" <?php echo $kwFilter === 'level_2' ? 'selected' : ''; ?>>Search Default Fields</option>
                                                                <option value="level_3" <?php echo $kwFilter === 'level_3' ? 'selected' : ''; ?>>Search Default Fields + Custom Fields</option>
                                                            </select>
                                                            <span class="bd-help-block">Select &quot;Search Default Fields&quot; for faster keyword searches using default fields. Select &quot;Search Default Fields + Custom Fields&quot; for slower searches of all custom fields (sites with many posts/members or custom fields can be significantly slower).</span>
                                                        </div>
                                                    </div>

                                                    <!-- 2. Pagination Display Options -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="pagination_display_options">Pagination Display Options</label>
                                                        <div class="bd-controls">
                                                            <select class="bd-form-select" id="pagination_display_options" name="enableLazyLoad">
                                                                <option value="1" <?php echo $lazyOpt === '1' ? 'selected' : ''; ?>>Insta-Load Search Results</option>
                                                                <option value="0" <?php echo $lazyOpt === '0' ? 'selected' : ''; ?>>Standard Pagination</option>
                                                                <option value="2" <?php echo $lazyOpt === '2' ? 'selected' : ''; ?>>Hide Pagination</option>
                                                            </select>
                                                            <span class="bd-help-block">Select how pagination is displayed on search result pages</span>
                                                        </div>
                                                    </div>

                                                    <!-- 3. Order Results By -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="order_results_by">Order Results By</label>
                                                        <div class="bd-controls">
                                                            <select class="bd-form-select" id="order_results_by" name="category_order_by">
                                                                <?php foreach ($orderOptions as $ordVal => $ordLabel): ?>
                                                                    <option value="<?php echo htmlspecialchars((string)$ordVal, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($orderOpt === (string)$ordVal) ? 'selected' : ''; ?>><?php echo htmlspecialchars((string)$ordLabel, ENT_QUOTES, 'UTF-8'); ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                            <span class="bd-help-block">Advanced setting to control the display order of items based on a database field. <a href="https://bootstrap.brilliantdirectories.com/support/solutions/articles/12000024824-how-to-change-search-results-sorting-options" target="_blank" style="margin-left: 5px;">More Info <i class="fa fa-external-link" aria-hidden="true"></i></a></span>
                                                        </div>
                                                    </div>

                                                    <!-- 4. Enable Search Results Cache -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="enable_search_cache">Enable Search Results Cache</label>
                                                        <div class="bd-controls">
                                                            <select class="bd-form-select" id="enable_search_cache" name="post_type_cache_system">
                                                                <option value="0" <?php echo $cacheOpt === '0' ? 'selected' : ''; ?>>No</option>
                                                                <option value="1" <?php echo $cacheOpt === '1' ? 'selected' : ''; ?>>Yes</option>
                                                            </select>
                                                            <span class="bd-help-block">Set to YES (recommended) to cache search results and load subsequent matching search results more quickly. Set to NO to always query the database for all searches. This cannot be enabled if &quot;Order Results By&quot; is set to &quot;Random&quot;.</span>
                                                        </div>
                                                    </div>

                                                    <!-- 5. Respect Membership Plan Search Priority? -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="respect_membership_priority">Respect Membership Plan Search Priority?</label>
                                                        <div class="bd-controls">
                                                            <select class="bd-form-select" id="respect_membership_priority" name="search_priority_flag">
                                                                <option value="1" <?php echo $priorityFlag === '1' ? 'selected' : ''; ?>>Yes</option>
                                                                <option value="0" <?php echo $priorityFlag !== '1' ? 'selected' : ''; ?>>No</option>
                                                            </select>
                                                            <span class="bd-help-block">If YES, post search results will first be ordered by the search priority defined in membership plan settings, and then by the &quot;Order Results By&quot; setting above.</span>
                                                        </div>
                                                    </div>

                                                    <!-- 6. Sidebar To Use -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="sidebar_to_use">Sidebar To Use</label>
                                                        <div class="bd-controls">
                                                            <select class="bd-form-select" id="sidebar_to_use" name="category_sidebar">
                                                                <option value="" <?php echo empty($curSidebar) ? 'selected' : ''; ?>>No Sidebar</option>
                                                                <optgroup label="Default Sidebars">
                                                                    <?php foreach ($defaultSidebars as $sbOpt): ?>
                                                                        <option value="<?php echo htmlspecialchars($sbOpt, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($curSidebar === $sbOpt) ? 'selected' : ''; ?>><?php echo htmlspecialchars($sbOpt, ENT_QUOTES, 'UTF-8'); ?></option>
                                                                    <?php endforeach; ?>
                                                                </optgroup>
                                                                <?php if (!empty($customSidebars)): ?>
                                                                <optgroup label="Custom Sidebars">
                                                                    <?php foreach ($customSidebars as $csbOpt): ?>
                                                                        <option value="<?php echo htmlspecialchars($csbOpt, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($curSidebar === $csbOpt) ? 'selected' : ''; ?>><?php echo htmlspecialchars($csbOpt, ENT_QUOTES, 'UTF-8'); ?></option>
                                                                    <?php endforeach; ?>
                                                                </optgroup>
                                                                <?php endif; ?>
                                                            </select>
                                                            <span class="bd-help-block">Name of the Sidebar that will be displayed on the search result pages</span>
                                                        </div>
                                                    </div>

                                                    <!-- 7. Sidebar Search Module -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="sidebar_search_module">Sidebar Search Module</label>
                                                        <div class="bd-controls">
                                                            <select class="bd-form-select" id="sidebar_search_module" name="sidebar_search_module" autocomplete="off">
                                                                <?php foreach ($searchModuleOptions as $modOpt): ?>
                                                                    <option value="<?php echo htmlspecialchars($modOpt, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($curSearchModule === $modOpt) ? 'selected' : ''; ?>><?php echo htmlspecialchars($modOpt, ENT_QUOTES, 'UTF-8'); ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                            <span class="bd-help-block">Choose which search widget you would like to display in the sidebar of search results for this post type.<br>NOTE: The &quot;Bootstrap Theme - Search Module - Dynamic Sidebar Search&quot; widget must be present inside the Toolbox &gt;&gt; Sidebar Manager &gt;&gt; &quot;Sidebar To Use&quot; chosen above for your chosen search module widget to display.</span>
                                                        </div>
                                                    </div>

                                                    <!-- 8. Sidebar Position on Mobile Devices -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="sidebar_mobile_position">Sidebar Position on Mobile Devices</label>
                                                        <div class="bd-controls">
                                                            <select class="bd-form-select" id="sidebar_mobile_position" name="sidebar_position_mobile">
                                                                <option value="top" <?php echo $sbPos === 'top' ? 'selected' : ''; ?>>Top</option>
                                                                <option value="bottom" <?php echo $sbPos === 'bottom' ? 'selected' : ''; ?>>Bottom</option>
                                                                <option value="hide" <?php echo $sbPos === 'hide' ? 'selected' : ''; ?>>Hide</option>
                                                            </select>
                                                            <span class="bd-help-block">Select &quot;Bottom&quot; to display the sidebar below the results on search results pages (default). Select &quot;Top&quot; to display the sidebar above the results on search results pages. This will only affect the display on mobile devices.</span>
                                                        </div>
                                                    </div>

                                                    <!-- Enable Search Results Photo Album Slider (Property data_id=12 only) -->
                                                    <?php if ($dataId === 12): ?>
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="search_results_photo_slider">Enable Search Results Photo Album Slider</label>
                                                        <div class="bd-controls">
                                                            <select class="bd-form-select" id="search_results_photo_slider" name="search_results_photo_slider">
                                                                <option value="0" <?php echo ($photoSlider !== '1') ? 'selected' : ''; ?>>No</option>
                                                                <option value="1" <?php echo ($photoSlider === '1') ? 'selected' : ''; ?>>Yes</option>
                                                            </select>
                                                            <span class="bd-help-block">If YES, search results for this feature will have a carousel displaying the post's photos.</span>
                                                        </div>
                                                    </div>
                                                    <?php endif; ?>

                                                    <!-- 9. Display Google Map Option on Search Results Pages -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="display_google_map_option">Display Google Map Option on Search Results Pages</label>
                                                        <div class="bd-controls">
                                                            <select class="bd-form-select" id="display_google_map_option" name="enable_search_results_map">
                                                                <option value="0" <?php echo !$isMapOptionYes ? 'selected' : ''; ?>>No</option>
                                                                <option value="1" <?php echo $isMapOptionYes ? 'selected' : ''; ?>>Yes</option>
                                                            </select>
                                                            <span class="bd-help-block">Selecting &quot;Yes&quot; will display a map icon at the top of search results pages. Clicking on this icon will display the search results as pins on a Google Map.</span>
                                                        </div>
                                                    </div>

                                                    <!-- 10. Start Results View In -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="search_results_start_view">Start Results View In</label>
                                                        <div class="bd-controls">
                                                            <select class="bd-form-select" id="search_results_start_view" name="search_results_start_view">
                                                                <option value="0" <?php echo $startView === '0' ? 'selected' : ''; ?>>Use Design Settings Rule (Default)</option>
                                                                <option value="1" <?php echo $startView === '1' ? 'selected' : ''; ?>>List View</option>
                                                                <option value="2" <?php echo $startView === '2' ? 'selected' : ''; ?>>Grid View</option>
                                                                <option value="3" <?php echo $startView === '3' ? 'selected' : ''; ?>>Map View</option>
                                                            </select>
                                                        </div>
                                                    </div>

                                                    <!-- 11. Display Expired Posts in Search Results -->
                                                    <div class="bd-field-group">
                                                        <label class="bd-control-label" for="show_expire_post">Display Expired Posts in Search Results</label>
                                                        <div class="bd-controls">
                                                            <select class="bd-form-select" id="show_expire_post" name="show_expire_post">
                                                                <option value="0" <?php echo $showExpire !== '1' ? 'selected' : ''; ?>>No</option>
                                                                <option value="1" <?php echo $showExpire === '1' ? 'selected' : ''; ?>>Yes</option>
                                                            </select>
                                                            <span class="bd-help-block">If YES, posts which have expired prior to the time of the search or the searched date range will show in search results.</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Full Width Bottom Save Changes Button -->
                                    <div class="bd-form-actions" style="display: flex; gap: 10px; justify-content: flex-end; align-items: center;">
                                        <button type="button" class="btn-sync-bd-pt" onclick="syncFromBdApi(<?php echo (int)$dataId; ?>)" title="Fetch and sync settings from Brilliant Directories API" style="height: 42px; font-size: 13px;">
                                            <i class="fa fa-refresh"></i> Sync from BD
                                        </button>
                                        <button type="submit" class="bottom-save-btn-bd">Save Changes</button>
                                    </div>
                                </div>

                                <!-- TAB 4: DETAIL PAGE DESIGN -->
                                <div class="tab-panel" id="tab-detail">
                                    <?php
                                    $detailPdo = isset($pdo) && $pdo ? $pdo : getDbConnection();
                                    $detailTemplateOptions = isset($searchTemplateOptions) ? $searchTemplateOptions : getPostTypeCodeTemplates($detailPdo);
                                    $detailRevisions = isset($searchRevisions) ? $searchRevisions : getPostTypeRevisions((int)$dataId);
                                    $detailDefaultSidebars = isset($defaultSidebars) ? $defaultSidebars : [
                                        'Global Website Search',
                                        'Member Profile Page',
                                        'Member Search Result',
                                        'Personal Post Feed',
                                        'Post Search Result',
                                        'Post Single Page'
                                    ];
                                    $detailCustomSidebars = isset($customSidebars) ? $customSidebars : [];
                                    $detailTemplateVal = (string)($savedSettings['search_results_layout'] ?? '');
                                    $detailAdditionalCodeVal = (string)($savedSettings['comments_code'] ?? '');
                                    $detailSidebarVal = (string)($savedSettings['profile_sidebar'] ?? 'Post Single Page');
                                    $isAllowPostLinks = ((string)($savedSettings['allow_post_links'] ?? '1') === '1');
                                    ?>
                                    <div class="bd-tab-card">
                                        <!-- Initial Collapsed Detail Page Code Button (Left Column) -->
                                        <div class="bd-two-col-grid bd-detail-top-grid" id="button-detail-page-holder">
                                            <div class="bd-field-group">
                                                <label class="bd-control-label">Detail Page Code</label>
                                                <div class="bd-controls">
                                                    <a href="javascript:void(0);" class="sbuttonwiz4 bd-code-reveal-btn" id="detail_page_code_hidden_button" role="button" onclick="toggleDetailCodeSection()">
                                                        <i class="fa fa-code fa-fw" aria-hidden="true"></i>
                                                        <span>Click To View/Edit Code</span>
                                                    </a>
                                                    <input type="hidden" id="detail_page_code_hidden" name="detail_page_code_hidden" value="1">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Expandable Detail Page Code Editor Section (hidden until button clicked) -->
                                        <div id="detailCodeEditors" class="bd-profile-code-section bd-detail-code-section" style="display: none;">
                                            <!-- Dark Navy Revisions & Restore Bar -->
                                            <div class="bd-code-header-bar">
                                                <div class="bd-code-bar-left">
                                                    <select class="bd-code-header-select bd-rev-select" id="detail_revision_select" aria-label="Select Revision">
                                                        <option value="">Select Revision</option>
                                                        <?php foreach ($detailRevisions as $rev): ?>
                                                            <option value="<?php echo htmlspecialchars((string)$rev['revision_id'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string)$rev['label'], ENT_QUOTES, 'UTF-8'); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="button" class="bd-btn-load-revision" onclick="loadRevision('detail')">Load Revision</button>
                                                </div>
                                                <div class="bd-code-bar-right">
                                                    <select class="bd-code-header-select bd-tpl-select" id="detail_template_select" aria-label="Restore Default Code">
                                                        <option value="0" disabled>Restore Default Code</option>
                                                        <?php foreach ($detailTemplateOptions as $tplOpt): ?>
                                                            <option value="<?php echo (int)$tplOpt['data_id']; ?>" <?php echo ((int)$tplOpt['data_id'] === (int)$dataId) ? 'selected' : ''; ?>><?php echo htmlspecialchars($tplOpt['data_name'], ENT_QUOTES, 'UTF-8'); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="button" class="bd-btn-restore-code" onclick="restoreDefaultCode('detail')">Restore Default Code &gt;</button>
                                                </div>
                                            </div>

                                            <!-- Single Page Template Code -->
                                            <div class="bd-field-group bd-full-width bd-code-field-group">
                                                <label class="bd-control-label" for="detail_single_page_code">Single Page Template Code</label>
                                                <div class="bd-controls">
                                                    <div class="bd-cm-wrapper" data-editor-id="detail_single_page_code">
                                                        <div class="bd-cm-toolbar">
                                                            <div class="bd-cm-tools-left">
                                                                <button type="button" class="bd-cm-tool-btn bd-cm-search-btn" title="Find in Code" onclick="toggleCmFind(this)">
                                                                    <i class="fa fa-search" aria-hidden="true"></i>
                                                                </button>
                                                            </div>
                                                            <div class="bd-cm-tools-right">
                                                                <button type="button" class="bd-cm-tool-btn" title="Undo" onclick="cmUndo(this)"><i class="fa fa-undo" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Redo" onclick="cmRedo(this)"><i class="fa fa-repeat" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Toggle Dark Mode" onclick="toggleCmDark(this)"><i class="fa-regular fa-moon" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Copy Code" onclick="copyCode('detail_single_page_code')"><i class="fa-regular fa-copy" aria-hidden="true"></i></button>
                                                                <button type="button" class="bd-cm-tool-btn" title="Toggle Fullscreen" onclick="toggleCmFullscreen(this)"><i class="fa fa-expand" aria-hidden="true"></i></button>
                                                            </div>
                                                        </div>
                                                        <div class="bd-cm-find-bar" style="display: none;">
                                                            <input type="text" class="bd-cm-find-input" placeholder="Find code...">
                                                            <span class="bd-cm-find-count"></span>
                                                            <button type="button" class="bd-cm-find-nav" data-dir="prev" title="Previous Match">&#9650;</button>
                                                            <button type="button" class="bd-cm-find-nav" data-dir="next" title="Next Match">&#9660;</button>
                                                            <button type="button" class="bd-cm-find-close" title="Close Find">&times;</button>
                                                        </div>
                                                        <div class="bd-cm-body">
                                                            <div class="bd-cm-gutter" aria-hidden="true">1</div>
                                                            <textarea class="bd-cm-textarea" id="detail_single_page_code" name="search_results_layout" spellcheck="false"><?php echo htmlspecialchars($detailTemplateVal, ENT_QUOTES, 'UTF-8'); ?></textarea>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <hr class="bd-detail-divider">

                                        <!-- Two Column Settings Row -->
                                        <div class="bd-two-col-grid bd-detail-grid">
                                            <!-- Left: Allow Live Links In The Post Body -->
                                            <div class="bd-field-group">
                                                <label class="bd-control-label" for="allow_post_links">Allow Live Links In The Post Body</label>
                                                <div class="bd-controls">
                                                    <div class="bd-yesno-switch-wrap">
                                                        <label class="bd-toggle-switch" for="allow_post_links">
                                                            <input type="checkbox" class="bd-toggle-checkbox" id="allow_post_links" name="allow_post_links" value="1" <?php echo $isAllowPostLinks ? 'checked' : ''; ?>>
                                                            <span class="bd-toggle-slider"></span>
                                                        </label>
                                                    </div>
                                                    <span class="bd-help-block">If set to YES, members will be allowed to include links in the body of the post.</span>
                                                </div>
                                            </div>

                                            <!-- Right: Sidebar To Use -->
                                            <div class="bd-field-group">
                                                <label class="bd-control-label" for="detail_sidebar_to_use">Sidebar To Use</label>
                                                <div class="bd-controls">
                                                    <select class="bd-form-select" id="detail_sidebar_to_use" name="profile_sidebar">
                                                        <option value="" <?php echo empty($detailSidebarVal) ? 'selected' : ''; ?>>No Sidebar</option>
                                                        <optgroup label="Default Sidebars">
                                                            <?php foreach ($detailDefaultSidebars as $sbOpt): ?>
                                                                <option value="<?php echo htmlspecialchars($sbOpt, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($detailSidebarVal === $sbOpt) ? 'selected' : ''; ?>><?php echo htmlspecialchars($sbOpt, ENT_QUOTES, 'UTF-8'); ?></option>
                                                            <?php endforeach; ?>
                                                        </optgroup>
                                                        <?php if (!empty($detailCustomSidebars)): ?>
                                                        <optgroup label="Custom Sidebars">
                                                            <?php foreach ($detailCustomSidebars as $csbOpt): ?>
                                                                <option value="<?php echo htmlspecialchars($csbOpt, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($detailSidebarVal === $csbOpt) ? 'selected' : ''; ?>><?php echo htmlspecialchars($csbOpt, ENT_QUOTES, 'UTF-8'); ?></option>
                                                            <?php endforeach; ?>
                                                        </optgroup>
                                                        <?php endif; ?>
                                                    </select>
                                                    <span class="bd-help-block">Name of the Sidebar that will be displayed on the search result pages</span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Full Width: Insert Additional Code for Embeds, Schema Markup etc. -->
                                        <div class="bd-field-group bd-full-width bd-detail-additional-code">
                                            <label class="bd-control-label" for="detail_additional_code">
                                                Insert Additional Code for Embeds, Schema Markup etc.
                                                <small class="bd-label-inline-note">(will render directly after page template code)</small>
                                            </label>
                                            <div class="bd-controls">
                                                <div class="bd-cm-wrapper bd-cm-short" data-editor-id="detail_additional_code">
                                                    <div class="bd-cm-toolbar">
                                                        <div class="bd-cm-tools-left">
                                                            <button type="button" class="bd-cm-tool-btn bd-cm-search-btn" title="Find in Code" onclick="toggleCmFind(this)">
                                                                <i class="fa fa-search" aria-hidden="true"></i>
                                                            </button>
                                                        </div>
                                                        <div class="bd-cm-tools-right">
                                                            <button type="button" class="bd-cm-tool-btn" title="Undo" onclick="cmUndo(this)"><i class="fa fa-undo" aria-hidden="true"></i></button>
                                                            <button type="button" class="bd-cm-tool-btn" title="Redo" onclick="cmRedo(this)"><i class="fa fa-repeat" aria-hidden="true"></i></button>
                                                            <button type="button" class="bd-cm-tool-btn" title="Toggle Dark Mode" onclick="toggleCmDark(this)"><i class="fa-regular fa-moon" aria-hidden="true"></i></button>
                                                            <button type="button" class="bd-cm-tool-btn" title="Copy Code" onclick="copyCode('detail_additional_code')"><i class="fa-regular fa-copy" aria-hidden="true"></i></button>
                                                            <button type="button" class="bd-cm-tool-btn" title="Toggle Fullscreen" onclick="toggleCmFullscreen(this)"><i class="fa fa-expand" aria-hidden="true"></i></button>
                                                        </div>
                                                    </div>
                                                    <div class="bd-cm-find-bar" style="display: none;">
                                                        <input type="text" class="bd-cm-find-input" placeholder="Find code...">
                                                        <span class="bd-cm-find-count"></span>
                                                        <button type="button" class="bd-cm-find-nav" data-dir="prev" title="Previous Match">&#9650;</button>
                                                        <button type="button" class="bd-cm-find-nav" data-dir="next" title="Next Match">&#9660;</button>
                                                        <button type="button" class="bd-cm-find-close" title="Close Find">&times;</button>
                                                    </div>
                                                    <div class="bd-cm-body">
                                                        <div class="bd-cm-gutter" aria-hidden="true">1</div>
                                                        <textarea class="bd-cm-textarea" id="detail_additional_code" name="comments_code" spellcheck="false"><?php echo htmlspecialchars($detailAdditionalCodeVal, ENT_QUOTES, 'UTF-8'); ?></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Full Width Bottom Save Changes Button -->
                                    <div class="bd-form-actions" style="display: flex; gap: 10px; justify-content: flex-end; align-items: center;">
                                        <button type="button" class="btn-sync-bd-pt" onclick="syncFromBdApi(<?php echo (int)$dataId; ?>)" title="Fetch and sync settings from Brilliant Directories API" style="height: 42px; font-size: 13px;">
                                            <i class="fa fa-refresh"></i> Sync from BD
                                        </button>
                                        <button type="submit" class="bottom-save-btn-bd">Save Changes</button>
                                    </div>
                                </div>
                                <?php endif; /* !$isSubAccount */ ?>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

        </main>
    </div>


    <!-- PIXEL PERFECT SWEETALERT-STYLE SUCCESS MODAL -->
    <div class="modal-overlay" id="successModalOverlay">
        <div class="swal-modal-card">
            <div class="swal-icon-circle">
                <i class="fa-solid fa-check"></i>
            </div>
            <h2 class="swal-title">Success!</h2>
            <p class="swal-subtitle">Changes Saved & Database Synced!</p>
            
            <!-- Database Tables Synced Status -->
            <div class="table-sync-box" id="tableSyncContainer">
                <div class="table-sync-badge">
                    <span class="table-name"><i class="fa-solid fa-database" style="color:#00796b;"></i> data_categories</span>
                    <span class="sync-status"><i class="fa-solid fa-circle-check"></i> Updated & Synced</span>
                </div>
                <div class="table-sync-badge">
                    <span class="table-name"><i class="fa-solid fa-database" style="color:#00796b;"></i> users_data</span>
                    <span class="sync-status"><i class="fa-solid fa-circle-check"></i> Updated & Synced</span>
                </div>
                <div class="table-sync-badge">
                    <span class="table-name"><i class="fa-solid fa-database" style="color:#00796b;"></i> users_meta</span>
                    <span class="sync-status"><i class="fa-solid fa-circle-check"></i> Updated & Synced</span>
                </div>
            </div>

            <!-- Updated Data List Box -->
            <div class="updated-data-card" id="updatedDataContent">
                <div class="updated-data-title">
                    <i class="fa-solid fa-circle-info" style="color: #0284c7;"></i>
                    <span>Updated Configuration Data:</span>
                </div>
                <div id="dataFieldsList"></div>
            </div>

            <button type="button" class="swal-btn-ok" id="btnModalOk" onclick="closeSuccessModal()">OK</button>
        </div>
    </div>

    <!-- Floating Help Center Button -->
    <a href="javascript:void(0);" class="floating-help-center" title="Help Center">
        <span class="bot-avatar">🤖</span>
        <span>HELP CENTER</span>
    </a>

    <!-- Shell Interactive Scripts -->
    <script src="https://www.optimizecdn.com/admin/jquery.min.js"></script>
    <script src="postTypesEdit.js?v=<?php echo @filemtime(__DIR__ . '/postTypesEdit.js') ?: time(); ?>"></script>
</body>
</html>
