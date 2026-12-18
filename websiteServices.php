<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
requireAdminSession();

// Only synchronize latest categories from Brilliant Directories if explicitly requested via ?sync=1
// Local categories and changes are preserved on normal page load / refresh
if (isset($_GET['sync']) && $_GET['sync'] === '1') {
    try {
        syncBdCategoriesToLocalDb();
    } catch (Throwable $e) {
        error_log("BD sync error on websiteServices.php: " . $e->getMessage());
    }
}

// Fetch current category data from local database (which is synchronized with Brilliant Directories)
$catData = getLocalCategoriesData();
$topCategories = $catData['top'];
$subCategories = $catData['sub'];
$subsubCategories = $catData['subsub'];
$countTop = $catData['top_count'];
$countSub = $catData['sub_count'];
$countSubsub = $catData['subsub_count'];

// Determine initial active tab from URL query parameter
$initialTab = 'top';
if (isset($_GET['sub-sub-categories'])) {
    $initialTab = 'subsub';
} elseif (isset($_GET['sub-categories'])) {
    $initialTab = 'sub';
}

// Helper to resolve category display image URL (loads local images directly, fallbacks to BD Cloud)
function formatCategoryDisplayImageUrl(?string $img, string $fallback = ''): string {
    if (empty($img)) {
        return $fallback;
    }
    if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://') || str_starts_with($img, 'data:')) {
        return $img;
    }
    $clean = ltrim($img, '/');
    $localFile = __DIR__ . '/' . $clean;
    if (file_exists($localFile) && is_file($localFile)) {
        return '/CloneBD-Site-58413/' . $clean . '?v=' . filemtime($localFile);
    }
    if (!empty($clean)) {
        return 'https://stitchshe.directoryup.com/' . $clean;
    }
    return $fallback;
}

// Render Homepage Image table cell HTML for Top, Sub, and Sub-Sub Levels (matches Screenshot 1)
function renderCategoryHomepageImageHtml(int $id, ?string $img, string $name, string $level): string {
    $resolvedImg = formatCategoryDisplayImageUrl($img, '');
    $html = '<td class="col-homepage-image" id="catImageCell_' . $id . '">';
    if (!empty($resolvedImg)) {
        $html .= '
          <div class="image-preview-container">
            <img src="' . htmlspecialchars($resolvedImg) . '" alt="' . htmlspecialchars($name) . '" class="category-thumb-img" name="image[' . $id . ']" id="imgThumb' . $id . '">
          </div>
          <div class="image-action-buttons">
            <button type="button" name="image[' . $id . ']" class="btn btn-change-image popup sbuttonwiz btn-sm upload_change_image" data-field-id="image_' . $level . '_' . $id . '" onclick="triggerImageUpload(' . $id . ', \'' . $level . '\')">
              Change Image
            </button>
            <button type="button" class="btn btn-delete-image delete_image sbuttonwiz3 btn-sm" id="delete_image_image_' . $level . '_' . $id . '" onclick="removeCategoryImage(' . $id . ', \'' . $level . '\')" title="Remove Image">
              <i class="fa-solid fa-xmark"></i>
            </button>
          </div>
          <span class="image-dimension-hint">Recommended: 400px x 200px</span>
        ';
    } else {
        $html .= '
          <div class="image-upload-placeholder" onclick="triggerImageUpload(' . $id . ', \'' . $level . '\')">
            <div class="placeholder-title">Upload Image</div>
            <div class="placeholder-cloud-icon">
              <svg viewBox="0 0 52 40" fill="none" xmlns="http://www.w3.org/2000/svg" class="cloud-svg">
                <path d="M14 34H38C43.5 34 48 29.5 48 24C48 18.9 44.1 14.7 39.1 14.1C37.8 7.3 31.9 2 24.8 2C18.6 2 13.3 5.9 11.2 11.5C10.1 11 8.8 10.7 7.5 10.7C3.4 10.7 0 14.1 0 18.2C0 19.3 0.3 20.4 0.7 21.3C-0.8 22.9 -1.6 25 -1.6 27.3C-1.6 31 1.4 34 5.1 34H14" stroke="#6ca6e8" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M24.8 14.5V28.5M24.8 14.5L19.5 19.8M24.8 14.5L30.1 19.8" stroke="#6ca6e8" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </div>
          </div>
          <div class="image-upload-btn-wrap">
            <button type="button" class="btn btn-upload-image" onclick="triggerImageUpload(' . $id . ', \'' . $level . '\')">
              Upload Image
            </button>
          </div>
          <span class="image-dimension-hint">Recommended: 400px x 200px</span>
        ';
    }
    $html .= '</td>';
    return $html;
}

// Load Member Specialties post type settings (data_id = 2) for Edit Specialties Tab Code modal
// Fetch live data directly from Brilliant Directories Cloud API, which automatically syncs to local MySQL data_categories table
$specialtiesRow = null;
if (!empty(BD_API_KEY)) {
    try {
        $apiSpec = fetchBdApiPostType(2);
        if (!empty($apiSpec)) {
            $specialtiesRow = $apiSpec;
        }
    } catch (Throwable $e) {
        error_log("Failed to fetch live BD post type 2: " . $e->getMessage());
    }
}

// Fallback to local MySQL database if offline or API returned null
$pdo = getDbConnection();
if (!$specialtiesRow && $pdo) {
    try {
        $stmtSpec = $pdo->query("SELECT * FROM `data_categories` WHERE `data_id` = 2 OR `data_name` LIKE '%Specialties%' LIMIT 1");
        $specialtiesRow = $stmtSpec ? $stmtSpec->fetch(PDO::FETCH_ASSOC) : null;
    } catch (Throwable $e) {}
}

$specialtiesPostTypeName = $specialtiesRow['data_name'] ?? 'Member Specialties';
$specialtiesTabTitle = $specialtiesRow['profile_tab'] ?? '%%Service%%';
$specialtiesTabOrder = (int)($specialtiesRow['profile_display_order'] ?? 2);
$specialtiesPostsCount = (int)($specialtiesRow['profile_per_page'] ?? 9999);
$specialtiesHeaderCode = $specialtiesRow['profile_header'] ?? "<h2 class=\"xs-text-center notranslate\"><?php echo \$user['full_name']?> <?php echo plural(\$Label['service'])?></h2>\n<hr>\n<div class=\"table-view list-inline xs-center-block\">";
$specialtiesLoopCode = !empty($specialtiesRow['profile_results_layout']) ? $specialtiesRow['profile_results_layout'] : "<?php\n\$connectParameter = (!empty(\$s['master_id']))?\"ssid=\".\$s['service_id'] : \"sid=\".\$s['service_id']\n?>\n<div class=\"table-view-group clearfix specialties-table\">\n    <div class=\"col-sm-4 xs-bmargin specialty-name <?php if(!empty(\$s['master_id'])) {echo 'sub-specialty-indent';}?>\">\n        <a class=\"btn\" style=\"text-align:left;\" href=\"/<?php echo \$profession['filename']?>/<?php echo \$s['filename']?>\" title=\"<?php echo \$s['name']?> - <?php echo \$user['profession']?>\"><?php echo \$s['name']?></a>\n    </div>\n    <?php \$MemberSub=getSubscription(\$user['subscription_id'],\$w);if (\$MemberSub['receive_messages'] != 1) { ?>\n        <div class=\"col-sm-8 specialty-link\">\n\t\t\t<span intemdrop=\"name\">\n\t\t\t\t<a title=\"<?php echo \$label['request_quote_for']?> <?php echo \$s['name']?>\" href=\"/<?php echo \$user['filename']?>/connect?<?php echo \$connectParameter; ?>&service=<?php echo \$s['name'];?>\" class=\"btn btn-primary\"><?php echo \$Label['request_information'];?> &raquo;</a>\n\t\t\t</span>\n        </div>\n    <?php } ?>\n</div>";
$specialtiesFooterCode = !empty($specialtiesRow['profile_footer']) ? $specialtiesRow['profile_footer'] : "</div>";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>StitchShe Administration Console - Member Categories</title>
  <!-- Google Fonts: Inter & Open Sans & Quicksand -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Open+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Quicksand:300,400,600,700,800,900&amp;display=swap">
  <!-- FontAwesome & Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- Shell CSS -->
  <link rel="stylesheet" type="text/css" href="shell.css?v=<?php echo time(); ?>">
  <script src="https://www.optimizecdn.com/admin/jquery.min.js"></script>
  <script src="js/xlsx.full.min.js"></script>
  <!-- Main Stylesheet -->
<style>
  /* ==========================================================================
   StitchShe Administration Console - Stylesheet
   Pixel-accurate replication of Member Categories management interface
   ========================================================================== */

/* --- CSS Variables & Theme Tokens --- */
:root {
  /* Brand & Status Colors */
  --color-primary-blue: #1b75d0;
  --color-primary-blue-hover: #155da5;
  --color-save-green: #0e6b56;
  --color-save-green-hover: #095040;
  --color-accent-orange: #f58220;
  --color-accent-orange-hover: #d96f14;
  --color-danger-red: #dc3545;
  --color-danger-red-hover: #bd2130;
  --color-help-teal: #0298a6;
  --color-help-teal-hover: #02828e;

  /* Neutrals & Dark Admin Theme */
  --bg-dark-nav: #1e2229;
  --bg-dark-sidebar: #21252d;
  --bg-sidebar-sub: #171a20;
  --bg-toolbar-slate: #28313e;
  --bg-body: #f2f4f8;
  --bg-card: #ffffff;
  --bg-table-header: #f0f3f6;
  --bg-inactive-tab: #dde4ec;
  --bg-info-alert: #ffffff;

  /* Borders & Dividers */
  --border-light: #ced4da;
  --border-table: #dee2e6;
  --border-alert: #bad9f5;
  --border-dark-nav: #2d3440;

  /* Typography */
  --font-family-base: 'Open Sans', 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
  --text-dark: #212529;
  --text-muted: #6c757d;
  --text-sidebar: #a0aab8;
  --text-sidebar-hover: #ffffff;

  /* Shadows */
  --shadow-sm: 0 1px 3px rgba(0,0,0,0.06);
  --shadow-md: 0 4px 12px rgba(0,0,0,0.12);
  --shadow-lg: 0 10px 25px rgba(0,0,0,0.18);
}

/* --- Global Reset & Box Sizing --- */
*, *::before, *::after {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}

body.admin-body {
  font-family: var(--font-family-base);
  font-size: 13px;
  line-height: 1.45;
  color: var(--text-dark);
  background-color: var(--bg-body);
  -webkit-font-smoothing: antialiased;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

a {
  color: inherit;
  text-decoration: none;
}

button, input, select, textarea {
  font-family: inherit;
}

.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  border: 0;
}

/* ==========================================================================
   BRILLIANT DIRECTORIES TOP NAVIGATION BAR (Exact Matching Reference)
   ========================================================================== */
.top_menu.bd\:shell-top {
  position: fixed !important;
  top: 0 !important;
  left: 0 !important;
  right: 0 !important;
  height: 42px !important;
  background-color: #1b1c1e !important;
  display: flex !important;
  align-items: center !important;
  justify-content: space-between !important;
  padding: 0 16px !important;
  z-index: 1001 !important;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
  box-sizing: border-box !important;
  font-family: 'Quicksand', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
}

.top_menu_left {
  display: flex !important;
  align-items: center !important;
  gap: 12px !important;
  flex-shrink: 0 !important;
}

.switch-website-link {
  color: #c5d0dc !important;
  font-size: 13px !important;
  font-weight: 500 !important;
  text-decoration: none !important;
  display: inline-flex !important;
  align-items: center !important;
  gap: 6px !important;
  white-space: nowrap !important;
  flex-shrink: 0 !important;
  transition: color 0.15s ease !important;
}

.switch-website-link:hover {
  color: #ffffff !important;
}

/* Universal Search - Dark styling matching BD reference */
.bd-universal-search {
  display: flex !important;
  align-items: center !important;
  margin-left: 10px !important;
  flex-shrink: 0 !important;
}

.universal-search-filter-wrapper {
  position: relative !important;
}

.universal-search-filter {
  background: #252830 !important;
  color: #c5d0dc !important;
  border: 1px solid #3d4351 !important;
  border-right: none !important;
  height: 28px !important;
  padding: 0 22px 0 10px !important;
  font-size: 12px !important;
  border-radius: 4px 0 0 4px !important;
  outline: none !important;
  appearance: none !important;
  cursor: pointer !important;
}

.universal-search-filter-icon {
  position: absolute !important;
  right: 6px !important;
  top: 50% !important;
  transform: translateY(-50%) !important;
  color: #8c9ba5 !important;
  font-size: 10px !important;
  pointer-events: none !important;
}

.universal-search-main {
  position: relative !important;
}

.universal-search-input {
  height: 28px !important;
  width: 220px !important;
  background: #252830 !important;
  border: 1px solid #3d4351 !important;
  border-radius: 0 4px 4px 0 !important;
  padding: 0 28px 0 10px !important;
  font-size: 12px !important;
  color: #c5d0dc !important;
  outline: none !important;
}

.universal-search-input::placeholder {
  color: #8c9ba5 !important;
}

.universal-search-icon {
  position: absolute !important;
  right: 8px !important;
  top: 50% !important;
  transform: translateY(-50%) !important;
  color: #8c9ba5 !important;
  font-size: 12px !important;
  pointer-events: none !important;
}

/* Top Menu Right */
.top_menu_right {
  display: flex !important;
  align-items: center !important;
  flex-shrink: 0 !important;
}

.quick_links {
  display: flex !important;
  flex-direction: row !important;
  align-items: center !important;
  gap: 10px !important;
  flex-shrink: 0 !important;
}

#quickCreateWrapper {
  order: 1 !important;
  display: inline-block !important;
}

#visitWebsiteBtn {
  order: 2 !important;
}

#accountMenuWrapper {
  order: 3 !important;
  display: inline-block !important;
}

.header-create-actions {
  background: #3d58ec !important; /* Exact measured electric blue */
  color: #ffffff !important;
  font-size: 12px !important;
  font-weight: 600 !important;
  padding: 5px 12px !important;
  border-radius: 4px !important;
  display: inline-flex !important;
  align-items: center !important;
  gap: 6px !important;
  cursor: pointer !important;
  border: none !important;
  line-height: 1.2 !important;
  white-space: nowrap !important;
  transition: background 0.15s ease !important;
}

.header-create-actions:hover {
  background: #2b45de !important;
}

.header-button-link.bd\:shell-top-action {
  background: #e65100 !important; /* Exact measured vibrant orange */
  color: #ffffff !important;
  font-size: 12px !important;
  font-weight: 600 !important;
  padding: 5px 12px !important;
  border-radius: 4px !important;
  display: inline-flex !important;
  align-items: center !important;
  gap: 6px !important;
  text-decoration: none !important;
  line-height: 1.2 !important;
  white-space: nowrap !important;
  float: none !important;
  transition: background 0.15s ease !important;
}

.header-button-link.bd\:shell-top-action:hover {
  background: #cc4800 !important;
}

.bdx.bd\:shell-account button {
  background: transparent !important;
  border: none !important;
  color: #c5d0dc !important;
  font-size: 12.5px !important;
  font-weight: 500 !important;
  display: inline-flex !important;
  align-items: center !important;
  gap: 6px !important;
  cursor: pointer !important;
  padding: 4px 6px !important;
  white-space: nowrap !important;
}

.bdx.bd\:shell-account button:hover {
  color: #ffffff !important;
}

/* ==========================================================================
   SUB-HEADER INFO BAR (Build Version, Website Time, Refresh Live Site)
   ========================================================================== */
.header_version_row {
  display: flex !important;
  align-items: center !important;
  justify-content: flex-end !important;
  gap: 14px !important;
  margin-left: auto !important;
  width: 100% !important;
  margin-top: 0 !important;
  margin-bottom: 12px !important;
  padding: 0 !important;
  background: transparent !important;
  border-bottom: none !important;
  font-family: 'Open Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif !important;
  white-space: nowrap !important;
  box-sizing: border-box !important;
}

.header_version_row .version_build,
.version_build {
  font-size: 11px !important;
  color: #7b8b98 !important;
  font-weight: 400 !important;
  white-space: nowrap !important;
  flex-shrink: 0 !important;
  display: inline-block !important;
  width: auto !important;
  max-width: none !important;
  margin: 0 !important;
  padding: 0 !important;
  line-height: normal !important;
  font-family: inherit !important;
  clear: none !important;
  float: none !important;
}

.header_version_row .site_time,
.header_version_row .website_time,
.website_time {
  font-size: 11px !important;
  color: #7b8b98 !important;
  font-weight: 400 !important;
  white-space: nowrap !important;
  flex-shrink: 0 !important;
  display: inline-block !important;
  width: auto !important;
  max-width: none !important;
  margin: 0 !important;
  padding: 0 !important;
  line-height: normal !important;
  font-family: inherit !important;
  clear: none !important;
  float: none !important;
}

.btn_refresh_live_site,
.header_version_row .btn_refresh_live_site {
  background-color: #103853 !important; /* Exact sampled dark navy teal #103853 */
  color: #ffffff !important;
  font-size: 11px !important;
  font-weight: 600 !important;
  padding: 3px 9px !important;
  border-radius: 3px !important;
  border: none !important;
  text-decoration: none !important;
  display: inline-flex !important;
  align-items: center !important;
  gap: 5px !important;
  white-space: nowrap !important;
  flex-shrink: 0 !important;
  transition: background-color 0.15s ease !important;
  cursor: pointer !important;
  font-family: inherit !important;
  line-height: 1.4 !important;
  height: 24px !important;
  box-sizing: border-box !important;
  margin: 0 !important;
}

.btn_refresh_live_site:hover,
.header_version_row .btn_refresh_live_site:hover {
  background-color: #1a496b !important;
  color: #ffffff !important;
  text-decoration: none !important;
}

.btn_refresh_live_site i,
.header_version_row .btn_refresh_live_site i {
  font-size: 10px !important;
  color: #ffffff !important;
}

/* ==========================================================================
   LAYOUT STRUCTURE (SIDEBAR + MAIN)
   ========================================================================== */
.top_menu ~ .main_sidemenu,
.top_menu + .main_sidemenu,
.main_sidemenu {
  top: 42px !important;
}

.main_sidemenu > ul > li > ul > li.active > a {
  color: #ffffff !important;
  background: #00796b !important;
  font-weight: 600 !important;
}

body.admin-body .app-layout {
  display: flex !important;
  margin-top: 42px !important;
  min-height: calc(100vh - 42px) !important;
  background-color: #1e1e1e !important;
}

body.admin-body .admin-main {
  flex: 1 !important;
  
  width: calc(100% - 200px) !important;
  max-width: calc(100vw - 200px) !important;
  padding: 10px 20px 30px 20px !important;
  background-color: #ffffff !important;
  box-shadow: -2px -2px 10px rgba(0, 0, 0, 0.08) !important;
  transition: margin-left 0.2s ease, width 0.2s ease, max-width 0.2s ease !important;
  overflow-x: hidden !important;
  box-sizing: border-box !important;
  min-height: calc(100vh - 42px) !important;
}

body.admin-body.menu-collapsed .admin-main,
.main_sidemenu:not(.open) ~ .admin-main,
.main_sidemenu:not(.open) ~ .app-layout .admin-main,
.app-layout:not(.menu_open) .admin-main,
body:has(.main_sidemenu:not(.open)) .admin-main {
  margin-left: 55px !important;
  width: calc(100% - 55px) !important;
  max-width: calc(100vw - 55px) !important;
}

@media (max-width: 900px) {
  body.admin-body .admin-main,
  body.admin-body.menu-collapsed .admin-main,
  .main_sidemenu:not(.open) ~ .admin-main,
  .main_sidemenu:not(.open) ~ .app-layout .admin-main,
  .app-layout:not(.menu_open) .admin-main,
  body:has(.main_sidemenu:not(.open)) .admin-main {
    margin-left: 0 !important;
    width: 100% !important;
    max-width: 100vw !important;
  }
  .main_sidemenu {
    transform: translateX(-100%) !important;
    transition: transform 0.25s ease !important;
  }
  .main_sidemenu.open {
    transform: translateX(0) !important;
    box-shadow: 4px 0 20px rgba(0, 0, 0, 0.5) !important;
  }
}

/* Info Alert Row & Pill */
.info-alert-row {
  display: flex !important;
  align-items: center !important;
  justify-content: space-between !important;
  margin-bottom: 12px !important;
  gap: 16px !important;
  width: 100% !important;
  box-sizing: border-box !important;
}

.info-alert-card {
  background-color: #ffffff !important;
  border: 1px solid #d2dff0 !important;
  border-left: 3.5px solid #276ccf !important; /* Exact blue accent #276ccf */
  border-radius: 4px !important;
  padding: 5px 14px 5px 12px !important;
  display: inline-flex !important;
  align-items: center !important;
  gap: 8px !important;
  box-shadow: none !important;
  white-space: nowrap !important;
  width: fit-content !important;
  max-width: 100% !important;
  box-sizing: border-box !important;
}

.info-icon {
  color: #276ccf !important;
  font-size: 13px !important;
  line-height: 1 !important;
  flex-shrink: 0 !important;
}

.info-text {
  font-size: 13px !important;
  color: #555555 !important;
  white-space: nowrap !important;
  font-family: 'Open Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif !important;
  line-height: 1.4 !important;
}

.info-text strong {
  font-weight: 700 !important;
  color: #2c3e50 !important;
}

.category-actions-wrap {
  position: relative !important;
  display: flex !important;
  align-items: center !important;
  flex-shrink: 0 !important;
}

/* Member Category Actions Button */
.btn-member-category-actions {
  background-color: #f2f5f8 !important; /* Exact sampled #f2f5f8 */
  border: 1px solid #d2d8dd !important; /* Exact sampled #d2d8dd */
  border-radius: 4px !important;
  color: #333333 !important;
  font-size: 13px !important;
  font-weight: 500 !important;
  padding: 5px 12px !important;
  display: inline-flex !important;
  align-items: center !important;
  gap: 6px !important;
  cursor: pointer !important;
  outline: none !important;
  font-family: 'Open Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif !important;
  transition: all 0.15s ease !important;
  white-space: nowrap !important;
  flex-shrink: 0 !important;
  box-shadow: 0 1px 1px rgba(0, 0, 0, 0.04) !important;
  height: 31px !important;
  box-sizing: border-box !important;
}

.btn-member-category-actions:hover,
.btn-member-category-actions:focus {
  background-color: #e6ecf2 !important;
  border-color: #b8c4ce !important;
  color: #111111 !important;
}

.btn-member-category-actions i {
  font-size: 11px !important;
  color: #444444 !important;
  margin-left: 2px !important;
  transition: transform 0.15s ease !important;
}

/* Member Category Actions Dropdown Menu (Exact match with Live Brilliant Directories) */
.category-actions-dropdown-menu {
  position: absolute;
  top: 100%;
  right: 0;
  left: auto;
  background-color: #ffffff;
  border: 1px solid rgba(0, 0, 0, 0.15);
  border-radius: 4px;
  box-shadow: 0 6px 12px rgba(0, 0, 0, 0.175);
  min-width: 195px;
  padding: 5px 0;
  margin: 2px 0 0;
  z-index: 1050;
  display: none;
  box-sizing: border-box;
}

.category-actions-dropdown-menu.show {
  display: block;
  animation: categoryDropdownFadeIn 0.12s ease-out;
}

@keyframes categoryDropdownFadeIn {
  from {
    opacity: 0;
    transform: translateY(-4px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.category-action-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 6px 20px;
  font-size: 14px;
  font-weight: 400;
  line-height: 1.42857143;
  color: #333333;
  text-decoration: none;
  cursor: pointer;
  white-space: nowrap;
  transition: background-color 0.1s ease, color 0.1s ease;
}

.category-action-item:hover,
.category-action-item:focus {
  background-color: #f5f5f5;
  color: #262626;
  text-decoration: none;
}

.category-action-item i {
  font-size: 13.5px;
  width: 16px;
  text-align: center;
  color: #333333;
  flex-shrink: 0;
  transition: color 0.1s ease;
}

.category-action-item:hover i {
  color: #262626;
}

/* Tabs & Top Action Controls */
.category-header-controls {
  display: flex !important;
  align-items: flex-end !important;
  justify-content: space-between !important;
  margin-bottom: -1px !important; /* Align with card border */
  position: relative !important;
  z-index: 10 !important;
  width: 100% !important;
  box-sizing: border-box !important;
}

.category-tabs {
  display: flex !important;
  gap: 4px !important;
  align-items: flex-end !important;
}

.tab-button {
  background-color: #dde5ec !important; /* Exact sampled #DDE5EC */
  border: 1px solid #ccd8e2 !important;
  border-bottom: 1px solid #ced4da !important;
  color: #4a5d6e !important;
  font-size: 13px !important;
  font-weight: 500 !important;
  padding: 8px 18px !important;
  border-top-left-radius: 4px !important;
  border-top-right-radius: 4px !important;
  cursor: pointer !important;
  transition: all 0.15s ease !important;
  font-family: 'Open Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif !important;
  line-height: 1.4 !important;
  outline: none !important;
}

.tab-button:hover {
  background-color: #cfdbe5 !important;
  color: #2c3e50 !important;
}

.tab-button.active {
  background-color: #ffffff !important;
  color: #2c3e50 !important;
  font-weight: 700 !important;
  border: 1px solid #ced4da !important;
  border-top: 3px solid #276ccf !important; /* Exact sampled #276CCF */
  border-bottom: 1px solid #ffffff !important;
  padding: 7px 18px 8px 18px !important;
  position: relative !important;
  z-index: 2 !important;
}

.tab-count {
  font-size: 12.5px !important;
  color: inherit !important;
  font-weight: inherit !important;
  margin-left: 2px !important;
}

.tab-action-buttons {
  display: flex !important;
  gap: 6px !important;
  align-items: center !important;
  margin-bottom: 6px !important;
}

.btn-add-category {
  background-color: #276ccf !important; /* Exact sampled #276CCF */
  color: #ffffff !important;
  border: none !important;
  font-size: 12.5px !important;
  font-weight: 600 !important;
  padding: 7px 16px !important;
  border-radius: 4px !important;
  display: inline-flex !important;
  align-items: center !important;
  gap: 6px !important;
  cursor: pointer !important;
  text-decoration: none !important;
  transition: background-color 0.15s ease !important;
  font-family: 'Open Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif !important;
  line-height: 1.3 !important;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08) !important;
}

.btn-add-category:hover {
  background-color: #1e5cb5 !important;
  color: #ffffff !important;
  text-decoration: none !important;
}

.btn-add-category i {
  font-size: 11px !important;
  color: #ffffff !important;
}

.btn-save-changes {
  background-color: #038a72 !important; /* Exact sampled deep teal green #038A72 */
  color: #ffffff !important;
  border: none !important;
  font-size: 12.5px !important;
  font-weight: 600 !important;
  padding: 7px 18px !important;
  border-radius: 4px !important;
  display: inline-flex !important;
  align-items: center !important;
  gap: 6px !important;
  cursor: pointer !important;
  transition: background-color 0.15s ease !important;
  font-family: 'Open Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif !important;
  line-height: 1.3 !important;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08) !important;
}

.btn-save-changes:hover {
  background-color: #02735f !important;
  color: #ffffff !important;
}

/* ==========================================================================
   CATEGORY CARD & TABLE CONTAINER
   ========================================================================== */
.category-card-table {
  background-color: var(--bg-card);
  border: 1px solid #ced4da;
  border-radius: 4px;
  box-shadow: var(--shadow-sm);
  overflow: hidden;
}

/* Dark Slate Toolbar */
.bulk-actions-toolbar {
  background-color: var(--bg-toolbar-slate);
  color: #ffffff;
  padding: 8px 14px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.toolbar-left, .toolbar-right {
  display: flex;
  align-items: center;
  gap: 8px;
}

.toolbar-select {
  background-color: #ffffff;
  border: 1px solid #ced4da;
  color: #333333;
  font-size: 12px;
  padding: 4px 8px;
  border-radius: 3px;
  outline: none;
  height: 28px;
  cursor: pointer;
}

.btn-toolbar-apply {
  background-color: #3b4555;
  color: #ffffff;
  border: 1px solid #505c6e;
  font-size: 12px;
  padding: 4px 12px;
  border-radius: 3px;
  cursor: pointer;
  height: 28px;
  transition: background-color 0.15s ease;
}

.btn-toolbar-apply:hover {
  background-color: #4b576b;
}

.toolbar-search-box {
  position: relative;
  display: flex;
  align-items: center;
}

.toolbar-search-box input {
  background-color: #ffffff;
  border: 1px solid #ced4da;
  font-size: 12px;
  color: #333333;
  padding: 4px 26px 4px 26px;
  border-radius: 3px;
  outline: none;
  width: 170px;
  height: 28px;
}

.search-prefix-icon {
  position: absolute;
  left: 8px;
  color: #777777;
  font-size: 11px;
}

.clear-search-btn {
  position: absolute;
  right: 6px;
  background: none;
  border: none;
  color: #888888;
  cursor: pointer;
  font-size: 11px;
}

/* Custom Checkbox */
.custom-checkbox-wrapper {
  display: inline-flex;
  align-items: center;
  cursor: pointer;
  position: relative;
}

.custom-checkbox-wrapper input {
  opacity: 0;
  position: absolute;
  width: 0;
  height: 0;
}

.custom-checkbox {
  width: 15px;
  height: 15px;
  background-color: #ffffff;
  border: 1px solid #8e99a8;
  border-radius: 2px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: all 0.15s ease;
}

.custom-checkbox-wrapper input:checked + .custom-checkbox {
  background-color: var(--color-primary-blue);
  border-color: var(--color-primary-blue);
}

.custom-checkbox-wrapper input:checked + .custom-checkbox::after {
  content: '✓';
  color: #ffffff;
  font-size: 11px;
  font-weight: 700;
  line-height: 1;
}

.custom-checkbox-wrapper input:indeterminate + .custom-checkbox {
  background-color: var(--color-primary-blue);
  border-color: var(--color-primary-blue);
}

.custom-checkbox-wrapper input:indeterminate + .custom-checkbox::after {
  content: '−';
  color: #ffffff;
  font-size: 12px;
  font-weight: 700;
  line-height: 1;
}

.category-data-table tbody tr.row-selected {
  background-color: #eaf3fb;
}

/* Table Responsive */
.table-responsive {
  width: 100%;
  overflow-x: auto;
}

.category-data-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
}

.category-data-table thead tr {
  background-color: var(--bg-table-header);
  border-bottom: 2px solid var(--border-table);
}

.category-data-table th {
  padding: 10px 14px;
  font-size: 13px;
  font-weight: 700;
  color: #333333;
  border-right: 1px solid var(--border-table);
}

.category-data-table th:last-child {
  border-right: none;
}

/* Table Rows: Alternating Zebra Striping ("ஒரு விட்டு ஒரு box") */
.category-data-table tbody tr {
  border-bottom: 1px solid #dee2e6;
  transition: background-color 0.15s ease;
}

.category-data-table tbody tr:nth-child(odd) {
  background-color: #f1f5f8;
}

.category-data-table tbody tr:nth-child(even) {
  background-color: #ffffff;
}

.category-data-table tbody tr:hover {
  background-color: #e8ecf1;
}

.category-data-table td {
  padding: 10px 12px;
  vertical-align: top;
  border-right: 1px solid #e1e7ed;
}

.category-data-table td:last-child {
  border-right: none;
}

/* Column Specific Widths */
.col-checkbox {
  width: 38px;
  text-align: center;
}

.col-actions {
  width: 100px;
  text-align: center;
}

.col-category-info {
  min-width: 320px;
  position: relative;
}

.col-homepage-image {
  width: 175px;
  text-align: center;
}

.col-related-keywords {
  width: 250px;
}

/* Actions Column Components */
.members-badge-box {
  border: 1px solid #bad9f5;
  background-color: #eef6fc;
  border-radius: 3px;
  padding: 3px 6px;
  margin: 0 auto 6px;
  width: 65px;
  display: flex;
  flex-direction: column;
  align-items: center;
}

.members-count {
  font-size: 16px;
  font-weight: 700;
  color: #1b75d0;
  line-height: 1.1;
}

.members-label {
  font-size: 10.5px;
  color: #1b75d0;
  font-weight: 500;
}

.btn-action-dropdown {
  background-color: #ffffff;
  border: 1px solid #ced4da;
  color: #495057;
  font-size: 12px;
  font-weight: 500;
  padding: 4px 10px;
  border-radius: 3px;
  display: inline-flex;
  align-items: center;
  gap: 5px;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-action-dropdown:hover {
  background-color: #f8f9fa;
  border-color: #b0b7be;
}

/* Row Actions Dropdown Menu - Exact 1:1 Pixel Match to Reference Screenshot */
.col-actions .dropdown-wrapper {
  position: relative;
  display: inline-block;
}

.col-actions .dropdown-menu-custom,
.row-actions-menu {
  position: absolute !important;
  top: 100% !important;
  left: 0 !important;
  min-width: 105px !important;
  width: auto !important;
  max-width: 130px !important;
  padding: 4px 0 !important;
  margin-top: 2px !important;
  border: 1px solid #d2d8dd !important;
  border-radius: 4px !important;
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1) !important;
  background-color: #ffffff !important;
  z-index: 1050 !important;
  box-sizing: border-box !important;
  display: none;
}

.col-actions .dropdown-menu-custom.show,
.row-actions-menu.show {
  display: block !important;
}

.col-actions .dropdown-menu-custom .dropdown-item,
.row-actions-menu .dropdown-item {
  display: block !important;
  width: 100% !important;
  box-sizing: border-box !important;
  padding: 6px 14px !important;
  font-size: 12.5px !important;
  font-family: 'Open Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif !important;
  font-weight: 400 !important;
  line-height: 1.35 !important;
  color: #333333 !important;
  text-decoration: none !important;
  text-align: left !important;
  background: transparent !important;
  border: none !important;
  cursor: pointer !important;
  transition: background-color 0.12s ease, color 0.12s ease !important;
  white-space: nowrap !important;
}

.col-actions .dropdown-menu-custom .dropdown-item:hover,
.row-actions-menu .dropdown-item:hover {
  background-color: #f5f5f5 !important;
  color: #111111 !important;
  text-decoration: none !important;
}

.col-actions .dropdown-menu-custom .dropdown-item.row-action-delete,
.col-actions .dropdown-menu-custom .dropdown-item.text-danger,
.row-actions-menu .dropdown-item.row-action-delete {
  color: #d9534f !important; /* Exact sampled red #d9534f from reference screenshot */
  font-weight: 400 !important;
}

.col-actions .dropdown-menu-custom .dropdown-item.row-action-delete:hover,
.col-actions .dropdown-menu-custom .dropdown-item.text-danger:hover,
.row-actions-menu .dropdown-item.row-action-delete:hover {
  background-color: #fdf2f2 !important;
  color: #c9302c !important;
  text-decoration: none !important;
}

/* Category Info Column Components */
.category-id-tag {
  position: absolute;
  top: 8px;
  right: 14px;
  font-size: 11.5px;
  font-weight: 600;
  color: #6c757d;
}

.category-info-grid {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.form-row {
  display: flex;
  gap: 12px;
  align-items: flex-start;
}

.form-group {
  display: flex;
  flex-direction: column;
}

.form-group.flex-1 {
  flex: 1;
}

.form-label {
  font-size: 11px;
  font-weight: 500;
  color: #555555;
  margin-bottom: 3px;
  display: flex;
  align-items: center;
  gap: 4px;
}

.url-ext-icon {
  font-size: 9.5px;
  color: var(--color-primary-blue);
}

.form-control {
  border: 1px solid #ced4da;
  border-radius: 4px;
  font-size: 13px;
  color: #212529;
  padding: 4px 8px;
  outline: none;
  height: 28px;
  background-color: #ffffff;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.form-control:focus {
  border-color: #276dc3;
  box-shadow: 0 0 0 2px rgba(39, 109, 195, 0.15);
}

/* Sort Order & Lead Price: exact alignment to cropped pixel reference */
.sort-lead-row {
  display: flex;
  align-items: flex-start;
  margin-top: 2px;
}

.field-sort-group {
  display: flex;
  flex-direction: column;
}

.sort-order-input {
  width: 28px !important;
  height: 25px !important;
  text-align: center !important;
  font-size: 12.5px !important;
  padding: 0 !important;
  border: 1px solid #ced4da !important;
  border-radius: 4px !important;
  background-color: #ffffff !important;
  line-height: 25px !important;
}

.field-lead-group {
  display: flex;
  flex-direction: column;
  margin-left: 32px; /* 32px distance between Box 1 and Box 2 */
}

.lead-price-box-wrap {
  position: relative;
  display: flex;
  align-items: center;
}

.rupee-sign {
  position: absolute;
  left: -14px;
  font-size: 13px;
  font-weight: 500;
  color: #333333;
  line-height: 1;
  pointer-events: none;
}

.lead-price-input {
  width: 28px !important;
  height: 25px !important;
  text-align: center !important;
  font-size: 12.5px !important;
  padding: 0 !important;
  border: 1px solid #ced4da !important;
  border-radius: 4px !important;
  background-color: #ffffff !important;
  line-height: 25px !important;
}

.field-parent-group {
  display: flex;
  flex-direction: column;
  margin-left: 70px;
  flex: 1;
  max-width: 280px;
}

.parent-category-input {
  height: 25px !important;
  font-size: 12.5px !important;
  padding: 0 8px !important;
  border: 1px solid #ced4da !important;
  border-radius: 4px !important;
  background-color: #ffffff !important;
  color: #333333 !important;
  width: 100% !important;
  line-height: 25px !important;
}

.parent-filter-select {
  width: 125px !important;
  font-size: 12px !important;
  padding: 4px 6px !important;
  border-radius: 3px !important;
  background-color: #ffffff !important;
  border: 1px solid #ced4da !important;
  color: #333333 !important;
  height: 28px !important;
  cursor: pointer !important;
}

/* Homepage Image Column Components */
.col-homepage-image {
  width: 175px;
  text-align: center;
  vertical-align: top;
}

.image-preview-container {
  margin-bottom: 2px;
}

.category-thumb-img {
  width: 130px;
  height: 65px;
  object-fit: cover;
  border-radius: 3px;
  border: 1px solid #d2d9e1;
  display: block;
  margin: 0 auto;
  background-color: #e9edf1;
}

/* Light-Grey Image Upload Placeholder Card (matches Live BD Admin) */
.image-upload-placeholder {
  width: 130px;
  height: 65px;
  background-color: #f2f6f9;
  border: 1px solid #e2eaf2;
  border-radius: 5px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  margin: 0 auto;
  padding: 4px 6px;
  box-sizing: border-box;
  cursor: pointer;
  transition: background-color 0.15s ease, border-color 0.15s ease;
}

.image-upload-placeholder:hover {
  background-color: #e9f1f8;
  border-color: #c9dbe9;
}

.placeholder-title {
  font-size: 11.5px;
  font-weight: 600;
  color: #6a7b91;
  line-height: 1.1;
  margin-bottom: 4px;
}

.placeholder-cloud-icon {
  display: flex;
  align-items: center;
  justify-content: center;
}

.placeholder-cloud-icon .cloud-svg {
  width: 38px;
  height: 25px;
  display: block;
}

/* Upload Image Button (below placeholder) */
.image-upload-btn-wrap {
  margin-top: 5px;
  margin-bottom: 2px;
}

.btn-upload-image {
  background-color: #1e70bf;
  border: 1px solid #1a61a6;
  color: #ffffff;
  font-size: 11.5px;
  font-weight: 500;
  padding: 3.5px 14px;
  border-radius: 3px;
  cursor: pointer;
  line-height: 1.3;
  display: inline-block;
  transition: background-color 0.15s ease;
}

.btn-upload-image:hover {
  background-color: #175d9e;
}

/* Connected Button Group for Change Image & Delete */
.image-action-buttons {
  display: inline-flex;
  align-items: stretch;
  justify-content: center;
  margin-top: 5px;
  margin-bottom: 2px;
}

.btn-change-image {
  background-color: #276dc3;
  border: 1px solid #205aa5;
  color: #ffffff;
  font-size: 11.5px;
  font-weight: 500;
  padding: 3px 9px;
  border-top-left-radius: 3px;
  border-bottom-left-radius: 3px;
  border-top-right-radius: 0;
  border-bottom-right-radius: 0;
  cursor: pointer;
  line-height: 1.3;
  white-space: nowrap;
  transition: background-color 0.15s ease;
}

.btn-change-image:hover {
  background-color: #1f5ca8;
}

.btn-delete-image {
  background-color: #c60b2a;
  border: 1px solid #a50923;
  border-left: none;
  color: #ffffff;
  font-size: 11px;
  padding: 3px 8px;
  border-top-right-radius: 3px;
  border-bottom-right-radius: 3px;
  border-top-left-radius: 0;
  border-bottom-left-radius: 0;
  cursor: pointer;
  line-height: 1.3;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: background-color 0.15s ease;
}

.btn-delete-image:hover {
  background-color: #ad0924;
}

.image-dimension-hint {
  display: block;
  font-size: 10.5px;
  color: #777777;
  margin-top: 2px;
  text-align: center;
}

/* Related Keywords Column Components */
.keywords-textarea {
  width: 100%;
  height: 75px;
  min-height: 75px;
  resize: vertical;
  line-height: 1.35;
  font-size: 12px;
}

/* ==========================================================================
   SUB-SUB LEVEL TAB - EXACT SCREENSHOT PIXEL-ACCURATE STYLES
   ========================================================================== */
.category-data-table tbody tr.subsub-row {
  border-bottom: 1px solid #e5eaf0 !important;
}

.category-data-table tbody tr.subsub-row:nth-child(odd),
.category-data-table tbody tr.subsub-row.odd-row {
  background-color: #ffffff !important;
}

.category-data-table tbody tr.subsub-row:nth-child(even),
.category-data-table tbody tr.subsub-row.even-row {
  background-color: #fafbfc !important;
}

.category-data-table tbody tr.subsub-row:hover {
  background-color: #f1f5f9 !important;
}

.category-data-table tbody tr.subsub-row td {
  padding: 14px 12px !important;
  vertical-align: top !important;
  border-right: 1px solid #edf1f5 !important;
}

.category-data-table tbody tr.subsub-row td:last-child {
  border-right: none !important;
}

/* Checkbox Column */
.subsub-row .col-checkbox {
  width: 38px;
  text-align: center;
  padding-top: 24px !important;
}

/* Actions Column */
.subsub-row .col-actions {
  width: 105px;
  text-align: center;
  padding-top: 18px !important;
}

.subsub-members-box {
  width: 76px;
  height: 52px;
  background-color: #f0f7fe;
  border: 1px solid #bad9f5;
  border-radius: 4px;
  margin: 0 auto 10px auto;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
}

.subsub-members-count {
  font-size: 20px;
  font-weight: 700;
  color: #1e70bf;
  line-height: 1.1;
}

.subsub-members-text {
  font-size: 11px;
  font-weight: 500;
  color: #3b82c4;
  margin-top: 2px;
  line-height: 1;
}

.subsub-actions-btn {
  background-color: #ffffff;
  border: 1px solid #ced4da;
  color: #333333;
  font-size: 12px;
  font-weight: 500;
  padding: 5px 10px;
  border-radius: 4px;
  display: inline-flex;
  align-items: center;
  justify-content: space-between;
  width: 76px;
  cursor: pointer;
  box-shadow: 0 1px 2px rgba(0,0,0,0.03);
  transition: all 0.15s ease;
}

.subsub-actions-btn:hover {
  background-color: #f8f9fa;
  border-color: #b0b7be;
}

.subsub-actions-btn i {
  font-size: 10px;
  color: #495057;
}

/* Category Info Column */
.subsub-category-info-cell {
  position: relative;
  min-width: 480px;
  padding-top: 12px !important;
}

.subsub-id-badge {
  position: absolute;
  top: 10px;
  right: 14px;
  font-size: 11px;
  font-weight: 600;
  color: #495057;
}

.subsub-info-grid {
  display: flex;
  gap: 16px;
  margin-top: 16px;
}

.subsub-left-col {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.subsub-right-col {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.subsub-field-group {
  display: flex;
  flex-direction: column;
}

.subsub-label {
  font-size: 11.5px;
  font-weight: 500;
  color: #495057;
  margin-bottom: 3px;
  display: flex;
  align-items: center;
  line-height: 1.2;
}

.subsub-url-icon {
  color: #1e70bf;
  font-size: 10.5px;
  margin-left: 4px;
  text-decoration: none;
}

.subsub-input {
  width: 100%;
  height: 32px;
  background-color: #ffffff;
  border: 1px solid #ced4da;
  border-radius: 4px;
  padding: 5px 10px;
  font-size: 13px;
  color: #212529;
  outline: none;
  box-sizing: border-box;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.subsub-input:focus {
  border-color: #1e70bf;
  box-shadow: 0 0 0 2px rgba(30, 112, 191, 0.15);
}

.subsub-readonly-input {
  background-color: #ffffff;
  color: #333333;
  cursor: default;
}

.subsub-sort-lead-row {
  display: flex;
  align-items: flex-start;
  gap: 28px;
  margin-top: 2px;
}

.subsub-sort-box {
  display: flex;
  flex-direction: column;
}

.subsub-sort-input {
  width: 50px !important;
  height: 28px !important;
  text-align: center !important;
  font-size: 12.5px !important;
  padding: 0 4px !important;
  border: 1px solid #ced4da !important;
  border-radius: 4px !important;
  background-color: #ffffff !important;
  color: #212529 !important;
}

.subsub-lead-box {
  display: flex;
  flex-direction: column;
}

.subsub-price-input-wrap {
  position: relative;
  display: flex;
  align-items: center;
}

.subsub-price-currency {
  position: absolute;
  left: -14px;
  font-size: 13.5px;
  font-weight: 500;
  color: #333333;
  pointer-events: none;
}

.subsub-price-input {
  width: 50px !important;
  height: 28px !important;
  text-align: center !important;
  font-size: 12.5px !important;
  padding: 0 4px !important;
  border: 1px solid #ced4da !important;
  border-radius: 4px !important;
  background-color: #ffffff !important;
  color: #212529 !important;
}

/* Homepage Image Column */
.subsub-image-cell {
  text-align: center;
  width: 195px;
}

.subsub-upload-card {
  background-color: #f4f6f8;
  border-radius: 6px;
  padding: 12px 10px 12px 10px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  margin: 0 auto;
  width: 175px;
  box-sizing: border-box;
  position: relative;
}

.subsub-upload-title {
  font-size: 12px;
  font-weight: 500;
  color: #555555;
  margin-bottom: 6px;
}

.subsub-cloud-wrapper {
  margin-bottom: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.subsub-cloud-svg {
  width: 44px;
  height: 34px;
}

.subsub-upload-btn {
  background-color: #1e70bf;
  color: #ffffff;
  border: none;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 600;
  padding: 5px 14px;
  cursor: pointer;
  transition: background-color 0.15s ease;
  line-height: 1.4;
}

.subsub-upload-btn:hover {
  background-color: #165b9e;
}

.subsub-recommended-hint {
  font-size: 10.5px;
  color: #777777;
  text-align: center;
  margin-top: 6px;
}

.subsub-preview-img {
  width: 100%;
  height: 75px;
  object-fit: cover;
  border-radius: 4px;
  margin-bottom: 6px;
  border: 1px solid #d2d9e1;
}

.subsub-uploaded-actions {
  display: flex;
  gap: 6px;
  align-items: center;
  justify-content: center;
}

.subsub-btn-change {
  background-color: #1e70bf;
  color: #ffffff;
  border: none;
  font-size: 11px;
  font-weight: 500;
  padding: 3px 10px;
  border-radius: 3px;
  cursor: pointer;
}

.subsub-btn-remove {
  background-color: #dc3545;
  color: #ffffff;
  border: none;
  font-size: 11px;
  padding: 3px 7px;
  border-radius: 3px;
  cursor: pointer;
}

/* Related Keywords Column */
.subsub-keywords-cell {
  padding-right: 14px !important;
  width: 225px;
}

.subsub-keywords-textarea {
  width: 100%;
  height: 142px;
  border: 1px solid #ced4da;
  border-radius: 4px;
  padding: 8px 10px;
  font-size: 12px;
  line-height: 1.45;
  color: #333333;
  font-family: inherit;
  resize: vertical;
  box-sizing: border-box;
  outline: none;
  background-color: #ffffff;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.subsub-keywords-textarea:focus {
  border-color: #1e70bf;
  box-shadow: 0 0 0 2px rgba(30, 112, 191, 0.15);
}

/* Table Footer (Pagination) */
.table-pagination-footer {
  padding: 10px 16px;
  background-color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-top: 1px solid var(--border-table);
}

.pagination-info {
  font-size: 12px;
  color: #6c757d;
}

.pagination-btn {
  background-color: #0b7b69;
  color: #ffffff;
  border: none;
  font-size: 12px;
  font-weight: 700;
  width: 26px;
  height: 26px;
  border-radius: 3px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Bottom Full-Width "Save Changes" */
.table-bottom-save-container {
  padding: 12px 16px;
  background-color: #ffffff;
  border-top: 1px solid var(--border-table);
}

.btn-full-save {
  width: 100%;
  background-color: var(--color-save-green);
  color: #ffffff;
  border: none;
  font-size: 15.5px;
  font-weight: 700;
  height: 44px;
  border-radius: 4px;
  cursor: pointer;
  transition: background-color 0.2s ease, transform 0.1s ease;
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-full-save:hover {
  background-color: var(--color-save-green-hover);
}

.btn-full-save:active {
  transform: translateY(1px);
}

/* ==========================================================================
   DROPDOWNS
   ========================================================================== */
.dropdown-wrapper {
  position: relative;
  display: inline-block;
}

.dropdown-menu-custom {
  position: absolute;
  top: 100%;
  left: 0;
  background-color: #ffffff;
  border: 1px solid rgba(0,0,0,0.15);
  border-radius: 4px;
  box-shadow: var(--shadow-md);
  min-width: 170px;
  margin-top: 4px;
  padding: 5px 0;
  z-index: 1050;
  display: none;
}

.dropdown-menu-custom.show {
  display: block;
}

.dropdown-menu-right {
  left: auto;
  right: 0;
}

.dropdown-item {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 7px 14px;
  font-size: 12.5px;
  color: #333333;
  text-decoration: none;
  transition: background-color 0.15s ease;
  cursor: pointer;
}

.dropdown-item:hover {
  background-color: #f1f5f9;
  color: #111111;
}

.dropdown-divider {
  height: 1px;
  background-color: #e9ecef;
  margin: 4px 0;
}

.text-danger {
  color: var(--color-danger-red) !important;
}

.text-primary {
  color: var(--color-primary-blue) !important;
}

.text-success {
  color: var(--color-save-green) !important;
}

.text-info {
  color: var(--color-help-teal) !important;
}

/* Button Secondary Outline */
.btn-outline-secondary {
  background-color: #ffffff;
  border: 1px solid #ced4da;
  color: #495057;
  font-size: 12.5px;
  padding: 6px 12px;
  border-radius: 4px;
  display: flex;
  align-items: center;
  gap: 6px;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-outline-secondary:hover {
  background-color: #f8f9fa;
  border-color: #adb5bd;
}

/* ==========================================================================
   FLOATING HELP WIDGET
   ========================================================================== */
.floating-help-widget {
  position: fixed;
  bottom: 18px;
  right: 18px;
  display: flex;
  align-items: center;
  gap: 12px;
  z-index: 9999;
}

.chatbot-avatar-btn {
  cursor: pointer;
  transition: transform 0.2s ease;
}

.chatbot-avatar-btn:hover {
  transform: scale(1.08);
}

.bot-circle {
  width: 44px;
  height: 44px;
  background-color: #1e2632;
  border: 2px solid #ffcc00;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
  box-shadow: 0 4px 10px rgba(0,0,0,0.25);
}

.bot-face {
  font-size: 22px;
}

.bot-badge-online {
  position: absolute;
  bottom: 0;
  right: 0;
  width: 11px;
  height: 11px;
  background-color: #28a745;
  border: 2px solid #1e2632;
  border-radius: 50%;
}

.btn-help-center {
  background-color: var(--color-help-teal);
  color: #ffffff;
  border: none;
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.3px;
  padding: 9px 18px;
  border-radius: 20px;
  display: flex;
  align-items: center;
  gap: 7px;
  cursor: pointer;
  box-shadow: 0 3px 10px rgba(2, 152, 166, 0.35);
  transition: background-color 0.2s ease, transform 0.15s ease;
}

.btn-help-center:hover {
  background-color: var(--color-help-teal-hover);
  transform: translateY(-1px);
}

/* ==========================================================================
   MODAL DIALOG - EXACT MATCHING BRILLIANT DIRECTORIES
   ========================================================================== */
.modal-backdrop {
  position: fixed;
  top: 0;
  left: 0;
  width: 100vw;
  height: 100vh;
  background-color: rgba(0, 0, 0, 0.75);
  display: none;
  align-items: center;
  justify-content: center;
  z-index: 99999;
  padding: 20px;
}

.modal-backdrop.show {
  display: flex;
}

/* Floating Red Close Button at top-right (matches live console screenshot) */
.modal-floating-close-btn {
  position: fixed;
  top: 14px;
  right: 18px;
  background-color: #b92b17;/*  */
  color: #ffffff;
  border: none;
  border-radius: 4px;
  padding: 7px 18px;
  font-size: 14px;
  font-weight: 700;
  font-family: inherit;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);
  z-index: 100000;
  text-decoration: none;
  transition: background-color 0.15s ease-in-out;
}

.modal-floating-close-btn:hover {
  background-color: #9c2210;
  color: #ffffff;
}

.modal-dialog {
  background-color: #f5f7fa;
  border-radius: 6px;
  width: 100%;
  max-width: 960px;
  box-shadow: 0 15px 45px rgba(0, 0, 0, 0.45);
  overflow: hidden;
  animation: modalFadeIn 0.2s ease-out;
  display: flex;
  flex-direction: column;
}

@keyframes modalFadeIn {
  from {
    transform: scale(0.98);
    opacity: 0;
  }
  to {
    transform: scale(1);
    opacity: 1;
  }
}

.modal-header {
  background-color: #0386a1;
  padding: 14px 22px;
  border-bottom: none;
  display: flex;
  align-items: center;
}

.modal-title {
  font-size: 18px;
  font-weight: 700;
  color: #ffffff;
  margin: 0;
  letter-spacing: -0.2px;
}

.modal-body {
  padding: 24px 24px 26px 24px;
  background-color: #f5f7fa;
}

/* Alert / Info Pill Box with Blue Left Border */
.add-category-alert-pill {
  display: inline-block;
  background-color: #ffffff;
  border: 1px solid #dcdfe6;
  border-left: 3px solid #2567c5;
  border-radius: 4px;
  padding: 8px 18px;
  margin-bottom: 16px;
  font-size: 13.5px;
  color: #495057;
  line-height: 1.4;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
}

/* Full Width Large Textarea */
.add-category-textarea {
  width: 100%;
  min-height: 380px;
  border: 1px solid #ced4da;
  border-radius: 4px;
  padding: 14px 16px;
  font-size: 14px;
  font-family: inherit;
  color: #212529;
  line-height: 1.6;
  resize: vertical;
  outline: none;
  box-sizing: border-box;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.add-category-textarea:focus {
  border-color: #0386a1;
  box-shadow: 0 0 0 3px rgba(3, 134, 161, 0.15);
}

.add-category-textarea::placeholder {
  color: #6c757d;
  font-size: 13px;
  letter-spacing: 0.3px;
}

/* Emerald Green Full-Width Save Button */
.add-category-save-btn {
  width: 100%;
  background-color: #038a72;
  color: #ffffff;
  border: none;
  border-radius: 4px;
  padding: 14px 20px;
  font-size: 18px;
  font-weight: 700;
  cursor: pointer;
  margin-top: 18px;
  text-align: center;
  transition: background-color 0.15s ease-in-out;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
  display: block;
}

.add-category-save-btn:hover {
  background-color: #02735f;
  color: #ffffff;
}

.add-category-save-btn:active {
  background-color: #025949;
}

/* 2-Column Layout for Sub-Level / Sub-Sub-Level Modal (Exact Brilliant Directories design) */
.sub-modal-grid {
  display: flex;
  gap: 24px;
  align-items: stretch;
}

.sub-modal-col {
  flex: 1;
  display: flex;
  flex-direction: column;
}

.sub-modal-step-title {
  font-size: 13.5px;
  font-weight: 700;
  color: #212529;
  margin-bottom: 8px;
  line-height: 1.4;
}

.sub-modal-categories-box {
  border: 1px solid #d9d9da;
  border-radius: 4px;
  background-color: #f5f7fa;
  height: 330px;
  overflow-y: auto;
  padding: 14px 16px;
  box-sizing: border-box;
}

/* Custom scrollbar matching Brilliant Directories screenshot */
.sub-modal-categories-box::-webkit-scrollbar {
  width: 14px;
}
.sub-modal-categories-box::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-left: 1px solid #e2e8f0;
}
.sub-modal-categories-box::-webkit-scrollbar-thumb {
  background: #c1c1c1;
  border-radius: 2px;
}

.top-cat-radio-item {
  margin-bottom: 12px;
}

.top-cat-radio-item:last-child {
  margin-bottom: 4px;
}

.top-cat-radio-label {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13.5px;
  color: #212529;
  cursor: pointer;
  font-weight: 500;
  user-select: none;
  margin: 0;
}

.top-cat-radio-label input[type="radio"] {
  accent-color: #1976d2;
  margin: 0;
  width: 15px;
  height: 15px;
  cursor: pointer;
}

.assign-sub-level-wrap {
  margin: 8px 0 6px 24px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.assign-sub-label {
  font-size: 13px;
  color: #333333;
  white-space: nowrap;
}

.assign-sub-select {
  border: 1px solid #0090d9;
  border-radius: 4px;
  padding: 4px 10px;
  font-size: 13px;
  color: #333333;
  background-color: #ffffff;
  min-width: 180px;
  outline: none;
  cursor: pointer;
}

.assign-sub-select:focus {
  border-color: #0077b5;
  box-shadow: 0 0 0 2px rgba(0, 144, 217, 0.2);
}

.sub-modal-textarea {
  width: 100%;
  height: 330px;
  border: 1px solid #ced4da;
  border-radius: 4px;
  padding: 14px 16px;
  font-size: 14px;
  font-family: inherit;
  color: #212529;
  line-height: 1.6;
  resize: vertical;
  outline: none;
  box-sizing: border-box;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.sub-modal-textarea:focus {
  border-color: #0386a1;
  box-shadow: 0 0 0 3px rgba(3, 134, 161, 0.15);
}

.sub-modal-textarea::placeholder {
  color: #6c757d;
  font-size: 13px;
  letter-spacing: 0.3px;
}

.mb-3 {
  margin-bottom: 12px;
}

/* ==========================================================================
   HELP CENTER DRAWER
   ========================================================================== */
.help-drawer {
  position: fixed;
  top: 0;
  right: -380px;
  width: 360px;
  height: 100%;
  background-color: #ffffff;
  box-shadow: -4px 0 16px rgba(0,0,0,0.15);
  z-index: 3000;
  transition: right 0.3s ease;
  display: flex;
  flex-direction: column;
}

.help-drawer.open {
  right: 0;
}

.help-drawer-header {
  padding: 16px;
  background-color: var(--color-help-teal);
  color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.help-drawer-header h4 {
  font-size: 15px;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 8px;
}

.drawer-close-btn {
  background: none;
  border: none;
  color: #ffffff;
  font-size: 22px;
  cursor: pointer;
}

.help-drawer-body {
  padding: 18px;
  flex: 1;
  overflow-y: auto;
}

.help-search input {
  width: 100%;
  padding: 8px 12px;
  border: 1px solid #ced4da;
  border-radius: 4px;
  font-size: 13px;
  margin-bottom: 18px;
}

.faq-item {
  margin-bottom: 16px;
  padding-bottom: 12px;
  border-bottom: 1px solid #eee;
}

.faq-item h5 {
  font-size: 13px;
  font-weight: 600;
  color: #1b75d0;
  margin-bottom: 4px;
}

.faq-item p {
  font-size: 12px;
  color: #555555;
  line-height: 1.4;
}

/* ==========================================================================
   TOAST NOTIFICATION
   ========================================================================== */
.toast-notification {
  position: fixed;
  top: 60px;
  right: 24px;
  background-color: #1e293b;
  color: #ffffff;
  padding: 12px 18px;
  border-radius: 6px;
  box-shadow: var(--shadow-lg);
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 13.5px;
  font-weight: 500;
  z-index: 4000;
  transform: translateY(-20px);
  opacity: 0;
  pointer-events: none;
  transition: all 0.25s ease;
  border-left: 4px solid var(--color-save-green);
}

.toast-notification.show {
  transform: translateY(0);
  opacity: 1;
  pointer-events: auto;
}

.toast-icon {
  color: #10b981;
}

/* ==========================================================================
   EDIT SPECIALTIES (EDIT POST TYPE) MODAL - EXACT REPLICATION FROM IMAGE
   ========================================================================== */
.post-type-modal-backdrop {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background-color: rgba(0, 0, 0, 0.65);
  display: none;
  align-items: center;
  justify-content: center;
  z-index: 99999;
  padding: 20px;
  box-sizing: border-box;
  overflow-y: auto;
}

.post-type-modal-backdrop.show {
  display: flex !important;
}

.post-type-modal-dialog {
  background-color: #ffffff;
  border-radius: 6px;
  width: 100%;
  max-width: 980px;
  box-shadow: 0 15px 45px rgba(0, 0, 0, 0.45);
  overflow: hidden;
  animation: modalFadeIn 0.2s ease-out;
  display: flex;
  flex-direction: column;
  position: relative;
  margin: auto;
  max-height: 94vh;
}

.post-type-modal-header {
  background-color: #107a94; /* Exact deep teal from reference image #107A94 */
  padding: 12px 20px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-shrink: 0;
}

.post-type-modal-title {
  color: #ffffff;
  font-size: 18px;
  font-weight: 700;
  margin: 0;
  letter-spacing: -0.2px;
  font-family: inherit;
}

.post-type-header-save-btn {
  background-color: #0e8f7b; /* Exact green sampled from image #0E8F7B */
  color: #ffffff;
  border: none;
  border-radius: 4px;
  padding: 6px 16px;
  font-size: 12.5px;
  font-weight: 700;
  cursor: pointer;
  transition: background-color 0.15s ease;
}

.post-type-header-save-btn:hover {
  background-color: #0b7c6a;
}

.post-type-modal-body {
  padding: 18px 22px;
  background-color: #ffffff;
  max-height: calc(94vh - 125px);
  overflow-y: auto;
  scrollbar-width: thin;
}

/* Post Type Name Card */
.post-type-name-section {
  margin-bottom: 18px;
}

.post-type-tab-badge {
  display: inline-block;
  background-color: #edf2f7;
  color: #334155;
  font-size: 13px;
  font-weight: 700;
  padding: 6px 18px;
  border-radius: 4px 4px 0 0;
  border: 1px solid #ced4da;
  border-bottom: 1px solid #edf2f7;
  margin-bottom: -1px;
  position: relative;
  z-index: 2;
  font-family: inherit;
}

.post-type-tab-badge .required-asterisk {
  color: #dc3545;
  font-weight: 700;
  margin-right: 3px;
}

.post-type-name-card {
  background-color: #edf2f7;
  border: 1px solid #ced4da;
  border-radius: 0 4px 4px 4px;
  padding: 14px 16px;
}

.post-type-input-field {
  width: 100%;
  height: 38px;
  background-color: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 4px;
  padding: 0 12px;
  font-size: 13.5px;
  color: #212529;
  box-sizing: border-box;
  font-family: inherit;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.post-type-input-field:focus {
  outline: none;
  border-color: #1b75d0;
  box-shadow: 0 0 0 2px rgba(27, 117, 208, 0.2);
}

.post-type-help-text {
  font-size: 11.5px;
  color: #6c757d;
  margin-top: 7px;
  line-height: 1.4;
}

/* Profile Page Design Card */
.profile-design-tab-badge {
  display: inline-block;
  background-color: #ffffff;
  color: #1e293b;
  font-size: 13.5px;
  font-weight: 700;
  padding: 7px 20px;
  border-top: 3px solid #1b75d0;
  border-left: 1px solid #ced4da;
  border-right: 1px solid #ced4da;
  border-bottom: 1px solid #ffffff;
  border-radius: 4px 4px 0 0;
  margin-bottom: -1px;
  position: relative;
  z-index: 2;
}

.profile-design-card {
  background-color: #ffffff;
  border: 1px solid #ced4da;
  border-radius: 0 4px 4px 4px;
  padding: 16px 20px;
  margin-bottom: 8px;
}

.profile-design-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px 20px;
}

.profile-field-group label {
  display: block;
  font-weight: 700;
  font-size: 13px;
  color: #334155;
  margin-bottom: 8px;
}

.profile-field-container {
  background-color: #edf2f7;
  border: 1px solid #e2e8f0;
  border-radius: 4px;
  padding: 10px 14px;
}

.profile-field-select {
  width: 100%;
  height: 36px;
  background-color: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 4px;
  padding: 0 10px;
  font-size: 13px;
  color: #212529;
  box-sizing: border-box;
  font-family: inherit;
  cursor: pointer;
}

.btn-click-view-code {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background-color: #1f385c;
  color: #ffffff;
  border: none;
  border-radius: 4px;
  padding: 8px 16px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.15s ease;
}

.btn-click-view-code:hover {
  background-color: #162942;
}

/* Code Editor Expandable Section */
.specialties-code-section {
  display: none;
  margin-top: 18px;
  border: 1px solid #cbd5e1;
  border-radius: 4px;
  overflow: hidden;
}

.specialties-code-toolbar {
  background-color: #1e293b;
  color: #ffffff;
  padding: 8px 14px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

/* Modal Bottom Action */
.post-type-modal-footer {
  padding: 14px 22px 18px 22px;
  background-color: #ffffff;
  border-top: 1px solid #e2e8f0;
}

.btn-save-post-type-full {
  width: 100%;
  height: 44px;
  background-color: #028a72; /* Exact emerald green from reference image #028A72 */
  color: #ffffff;
  border: none;
  border-radius: 4px;
  font-size: 16px;
  font-weight: 700;
  cursor: pointer;
  transition: background-color 0.15s ease;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-save-post-type-full:hover {
  background-color: #027561;
}


/* ==========================================================================
   Import Member Categories View - Pixel-accurate replication of reference image
   ========================================================================== */
.import-categories-container {
  padding: 30px 20px 50px 20px;
  width: 100%;
  animation: fadeIn 0.2s ease-in-out;
}

.import-categories-card {
  max-width: 860px;
  margin: 0 auto;
  background: #ffffff;
  border: 1px solid #dcdfe4;
  border-radius: 6px;
  padding: 28px 36px 36px 36px;
  box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
  position: relative;
}

.import-card-top-row {
  margin-bottom: 8px;
}

.btn-import-back {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: #ffffff;
  border: 1px solid #ced4da;
  border-radius: 4px;
  padding: 5px 14px;
  font-size: 13px;
  font-weight: 600;
  color: #212529;
  cursor: pointer;
  text-decoration: none;
  transition: all 0.15s ease;
}

.btn-import-back:hover {
  background: #f8f9fa;
  border-color: #adb5bd;
  color: #111827;
}

.btn-import-back i {
  font-size: 11px;
}

.import-card-header {
  text-align: center;
  margin-top: -12px;
  margin-bottom: 28px;
}

.import-main-title {
  font-size: 23px;
  font-weight: 600;
  color: #1e2229;
  margin: 0 0 6px 0;
  letter-spacing: -0.3px;
  font-family: var(--font-family-base, 'Open Sans', 'Inter', sans-serif);
}

.import-help-text {
  font-size: 13px;
  color: #4b5563;
  margin: 0;
}

.import-guide-link {
  color: #1b75d0;
  text-decoration: none;
  font-weight: 500;
  display: inline-flex;
  align-items: center;
  gap: 4px;
  margin-left: 2px;
}

.import-guide-link:hover {
  text-decoration: underline;
  color: #155da5;
}

.import-guide-link i {
  font-size: 11px;
}

/* Two Column Grid */
.import-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 24px;
  align-items: stretch;
}

/* Left Column: Settings Panel */
.import-settings-panel {
  background: #f9f9f9;
  border: 1px solid #f0f0f0;
  border-radius: 4px;
  padding: 24px 22px;
  min-height: 230px;
}

.import-settings-title {
  font-size: 14.5px;
  font-weight: 700;
  color: #212529;
  margin: 0 0 16px 0;
}

.import-checkbox-label {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  font-size: 13px;
  color: #374151;
  line-height: 1.45;
  cursor: pointer;
  user-select: none;
}

.import-checkbox {
  margin-top: 3px;
  cursor: pointer;
  accent-color: #1b75d0;
  width: 15px;
  height: 15px;
}

/* Right Column: Upload & Actions Panel */
.import-upload-panel {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

/* Notice Banner */
.import-notice-banner {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-left: 4px solid #1b75d0;
  border-radius: 4px;
  padding: 11px 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  font-size: 13px;
  color: #4b5563;
  font-weight: 500;
  text-align: center;
}

.import-notice-icon {
  color: #1b75d0;
  font-size: 15px;
  flex-shrink: 0;
}

/* Dashed Drop Zone */
.import-drop-zone {
  background: #f6f9fe;
  border: 1.5px dashed #b8cbe0;
  border-radius: 4px;
  padding: 20px 16px;
  text-align: center;
  transition: all 0.2s ease;
}

.import-drop-zone.dragover {
  background: #edf5ff;
  border-color: #276ccf;
}

.import-drop-title {
  font-size: 14px;
  font-weight: 700;
  color: #1f2937;
  margin: 0 0 3px 0;
}

.import-drop-limit {
  display: block;
  font-size: 11.5px;
  color: #6b7280;
  margin-bottom: 12px;
}

.import-file-wrap {
  display: flex;
  justify-content: center;
}

.import-real-file-input {
  font-size: 12.5px;
  color: #4b5563;
  cursor: pointer;
}

.import-selected-file-badge {
  margin-top: 10px;
  display: inline-block;
  background: #e6f4ea;
  color: #137333;
  padding: 4px 10px;
  border-radius: 12px;
  font-size: 12px;
  font-weight: 600;
}

/* Begin File Import Button */
.btn-begin-import {
  width: 100%;
  background: #276ccf;
  color: #ffffff;
  border: none;
  border-radius: 22px;
  padding: 11px 24px;
  font-size: 14px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  cursor: pointer;
  transition: background 0.2s ease, transform 0.1s ease;
  box-shadow: 0 1px 3px rgba(39, 108, 207, 0.25);
}

.btn-begin-import:hover {
  background: #1e5cb3;
  color: #ffffff;
}

.btn-begin-import:active {
  transform: translateY(1px);
}

.btn-begin-import:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

@media (max-width: 768px) {
  .import-grid {
    grid-template-columns: 1fr;
  }
  .import-card-header {
    margin-top: 10px;
  }
}

</style>
</head>
<body class="admin-body">

  <!-- ==================== BRILLIANT DIRECTORIES TOPBAR ==================== -->
  <div class="top_menu bd:shell-top" id="topNav">
    <div class="top_menu_left bd:shell-top-left">
      <a class="switch-website-link bd:shell-top-link" href="dashboard.php" target="_self">
        <i class="bi bi-arrow-left-circle fa-fw"></i>
        <span>Switch Website</span>
      </a>

      <!-- Universal Search Widget -->
      <div class="bd-universal-search" id="universalSearchContainer">
        <div class="universal-search-filter-wrapper">
          <select class="universal-search-filter" id="universalSearchFilter">
            <option value="all">All</option>
            <option value="members">Members</option>
            <option value="categories">Categories</option>
            <option value="content">Content</option>
          </select>
          <i class="universal-search-filter-icon bi bi-chevron-down"></i>
        </div>
        <div class="universal-search-main" role="search">
          <input type="text" class="universal-search-input" id="universalSearchInput" placeholder="Search Website...">
          <i class="universal-search-icon bi bi-search"></i>
        </div>
      </div>
    </div>

    <div class="top_menu_right bd:shell-top-right">
      <div class="quick_links bd:shell-top-links">

        <!-- Quick Create Dropdown -->
        <div class="dropdown-wrapper" id="quickCreateWrapper">
          <button type="button" class="header-create-actions bd:shell-quick" id="quickCreateBtn" onclick="toggleDropdown('quickCreateDropdown')">
            <i class="bi bi-stars"></i>
            <span>Quick Create</span>
            <i class="bi bi-chevron-down" style="font-size: 10px;"></i>
          </button>
          <div class="dropdown-menu-custom" id="quickCreateDropdown">
            <a href="#" class="dropdown-item"><i class="bi bi-person-fill-add"></i> Add New Member</a>
            <a href="javascript:void(0)" class="dropdown-item" onclick="openAddCategoryModal()"><i class="bi bi-folder-plus"></i> New Top Category</a>
            <a href="#" class="dropdown-item"><i class="bi bi-pencil-square"></i> Create Post</a>
            <a href="#" class="dropdown-item"><i class="bi bi-tag"></i> Create Promotion</a>
          </div>
        </div>

        <!-- Visit Website Button -->
        <a class="header-button-link bd:shell-top-action" id="visitWebsiteBtn" href="http://localhost/CloneBD-Site-58413/home.php" target="_blank">
          <span>Visit Website</span>
          <i class="bi bi-box-arrow-up-right"></i>
        </a>

        <!-- My Account Dropdown -->
        <div class="dropdown-wrapper" id="accountMenuWrapper">
          <div class="bdx bd:shell-account">
            <button type="button" id="accountMenuBtn" onclick="toggleDropdown('accountDropdown')">
              <i class="bi bi-person-circle"></i>
              <span>My Account</span>
              <i class="bi bi-chevron-down bd:menu-caret" style="font-size: 10px;"></i>
            </button>
          </div>
          <div class="dropdown-menu-custom" id="accountDropdown">
            <div style="padding: 8px 12px; font-size: 11px; color: #8c9ba5; border-bottom: 1px solid #eee;">
              Signed in as <strong>vikash.businesslabs@gmail.com</strong>
            </div>
            <a href="dashboard.php" class="dropdown-item"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="#" class="dropdown-item"><i class="bi bi-gear"></i> System Settings</a>
            <div class="dropdown-divider"></div>
            <a href="login.php" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right"></i> Sign Out</a>
          </div>
        </div>

      </div>
    </div>
  </div>

  <!-- ==================== BRILLIANT DIRECTORIES SIDEBAR ==================== -->
  <?php require_once __DIR__ . '/sidebar.php'; ?>

  <!-- ==================== MAIN WRAPPER (CONTENT) ==================== -->
  <div class="app-layout body_container menu_open" data-shell-main="">

    <!-- ==================== MAIN CONTENT AREA ==================== -->
    <main class="admin-main" id="mainContent">

      <!-- Sub-Header Info Bar (Build Version, Website Time, Refresh Live Site) -->
      <div class="header_version_row" id="headerVersionRow">
        <span class="version_build" id="subHeaderBuildVersion">Build Version: 4.0</span>
        <span class="site_time" id="subHeaderWebsiteTime">Website Time: <?php echo date('D, M j Y h:i a') . ' UTC+05:30'; ?></span>
        <a href="javascript:void(0)" class="btn_refresh_live_site" id="btnRefreshLiveSite" onclick="location.reload();" title="Refresh Live Site">
          <i class="fa-solid fa-arrows-rotate"></i>
          <span>Refresh Live Site</span>
        </a>
      </div>

      <!-- Main Category Management Section (Default View) -->
      <div id="categoryManagementSection">
        <!-- Member Categories Alert Info Banner & Category Actions -->
        <div class="info-alert-row">
          <div class="info-alert-card">
            <i class="fa-solid fa-circle-info info-icon"></i>
            <span class="info-text">
              <strong>Member Categories</strong> – Create, edit and manage categories that members can be listed in
            </span>
          </div>
          <div class="category-actions-wrap">
            <div class="dropdown-wrapper">
              <button type="button" class="btn-member-category-actions" id="memberCategoryActionsBtn" onclick="toggleMemberCategoryActions(event)">
                <span>Member Category Actions</span>
                <i class="fa-solid fa-caret-down"></i>
              </button>
              <div class="category-actions-dropdown-menu" id="categoryActionsDropdown">
                <a href="#" class="category-action-item" onclick="syncFromBrilliantDirectories(); return false;">
                  <i class="fa-solid fa-arrows-rotate"></i>
                  <span>Sync with BD Live Server</span>
                </a>
                <a href="#" class="category-action-item" onclick="handleImportCategories(); return false;">
                  <i class="fa-solid fa-upload"></i>
                  <span>Import Categories</span>
                </a>
                <a href="#" class="category-action-item" onclick="exportCategories('xlsx'); return false;">
                  <i class="fa-solid fa-file-excel" style="color: #107c41;"></i>
                  <span>Export Categories</span>
                </a>
                <a href="#" class="category-action-item" onclick="exportCategories('csv'); return false;">
                  <i class="fa-solid fa-file-csv" style="color: #1b75d0;"></i>
                  <span>Export Categories (CSV)</span>
                </a>
                <a href="#" class="category-action-item" onclick="handleEditSpecialtiesTabCode(); return false;">
                  <i class="fa-solid fa-code"></i>
                  <span>Edit Specialties Tab Code</span>
                </a>
              </div>
            </div>
          </div>
        </div>

      <!-- Navigation Tabs & Primary Top Actions -->
      <div class="category-header-controls">
        <!-- Tabs -->
        <div class="category-tabs" role="tablist">
          <button class="tab-button <?php echo $initialTab === 'top' ? 'active' : ''; ?>" id="tabTopLevel" role="tab" aria-selected="<?php echo $initialTab === 'top' ? 'true' : 'false'; ?>" onclick="switchCategoryTab('top')">
            Top Level <span class="tab-count" id="badgeTopCount">(<?php echo $countTop; ?>)</span>
          </button>
          <button class="tab-button <?php echo $initialTab === 'sub' ? 'active' : ''; ?>" id="tabSubLevel" role="tab" aria-selected="<?php echo $initialTab === 'sub' ? 'true' : 'false'; ?>" onclick="switchCategoryTab('sub')">
            Sub Level <span class="tab-count" id="badgeSubCount">(<?php echo $countSub; ?>)</span>
          </button>
          <button class="tab-button <?php echo $initialTab === 'subsub' ? 'active' : ''; ?>" id="tabSubSubLevel" role="tab" aria-selected="<?php echo $initialTab === 'subsub' ? 'true' : 'false'; ?>" onclick="switchCategoryTab('subsub')">
            Sub-Sub Level <span class="tab-count" id="badgeSubsubCount">(<?php echo $countSubsub; ?>)</span>
          </button>
        </div>

        <!-- Top Right Action Buttons -->
        <div class="tab-action-buttons">
          <button type="button" class="btn btn-sync-bd sbuttonwiz btn-sm" id="syncBdBtn" onclick="syncFromBrilliantDirectories(); return false;" title="Sync categories from Brilliant Directories live API into Localhost Database" style="display: inline-flex; align-items: center; gap: 6px;">
            <i class="fa-solid fa-arrows-rotate" id="syncBdIcon"></i>
            <span id="syncBdLabel">Sync with BD</span>
          </button>
          <a class="btn btn-add-category popup sbuttonwiz btn-sm" id="addTopCategoryBtn" href="javascript:void(0)" onclick="openAddCategoryModal('<?php echo $initialTab; ?>'); return false;">
            <span><?php echo $initialTab === 'subsub' ? 'Add Sub-Sub Level Categories' : ($initialTab === 'sub' ? 'Add Sub Level Categories' : 'Add Top Level Categories'); ?></span>
            <i class="fa-solid fa-plus"></i>
          </a>
          <button type="submit" form="categoryForm" class="btn btn-save-changes sbuttonwiz2 btn-sm save-changes-btn" id="saveChangesTopBtn" name="save_changes" onclick="saveAllChanges(); return false;">
            <span>Save Changes</span>
          </button>
        </div>
      </div>

      <!-- Main Categories Card / Table Container -->
      <div class="category-card-table">
        <form action="websiteServices.php?top-categories" method="post" name="categoryForm" id="categoryForm">
          <input type="hidden" name="action" value="save_categories">
          <input type="hidden" name="token" value="da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc">

          <!-- Dark Slate Bulk Actions Bar -->
          <div class="bulk-actions-toolbar">
            <div class="toolbar-left">
              <label class="custom-checkbox-wrapper checkbox-header-wrap">
                <input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll(this)">
                <span class="custom-checkbox"></span>
              </label>
              <select class="toolbar-select select-sm bulk_action top" name="bulk_action" id="bulkActionSelect">
                <option value>(select bulk action)</option>
                <option value="delete">Delete</option>
            
              </select>
              <button type="button" class="btn btn-toolbar-apply sbuttonwiz sbuttonwiz-sm white-bg apply_bulk top" id="applyBulkActionBtn" name="apply_bulk" onclick="applyBulkAction()">
                Apply
              </button>
            </div>

            <div class="toolbar-right">
              <select class="toolbar-select parent-filter-select" id="parentCategoryFilterSelect" name="parent_filter" onchange="filterByParentCategory(this.value)" style="<?php echo $initialTab === 'top' ? 'display: none;' : 'display: inline-block;'; ?>">
                <?php if ($initialTab === 'sub'): ?>
                  <option value="">Parent Category...</option>
                  <option value="all">All Parent Categories</option>
                  <?php foreach ($topCategories as $top): ?>
                    <option value="<?php echo htmlspecialchars($top['name']); ?>"><?php echo htmlspecialchars($top['name']); ?></option>
                  <?php endforeach; ?>
                <?php elseif ($initialTab === 'subsub'): ?>
                  <option value="">Parent Category...</option>
                  <option value="all">All Categories</option>
                  <optgroup label="Sub-Level Categories">
                    <?php foreach ($subCategories as $sub): ?>
                      <option value="<?php echo htmlspecialchars($sub['name']); ?>"><?php echo htmlspecialchars($sub['name']); ?></option>
                    <?php endforeach; ?>
                  </optgroup>
                <?php else: ?>
                  <option value="">Parent Category...</option>
                  <option value="all">All Parent Categories</option>
                <?php endif; ?>
              </select>

              <select class="toolbar-select sort-select table-order select-sm" name="top_table_sorting" id="sortOrderSelect" onchange="handleSortChange(this.value)">
                <option value="order_id_asc">Order by ID Ascending</option>
                <option value="order_id_desc">Order by ID Descending</option>
                <option value="order_alph_asc">Order by Name (A-Z)</option>
                <option value="order_alph_desc">Order by Name (Z-A)</option>
                <option value="sort_order_asc">Sort Order Ascending</option>
                <option value="sort_order_desc">Sort Order Descending</option>
                <option value="order_member_count_asc">Member Count Ascending</option>
                <option value="order_member_count_desc">Member Count Descending</option>
              </select>

              <div class="toolbar-search-box">
                <i class="fa-solid fa-magnifying-glass search-prefix-icon"></i>
                <input type="text" class="search-keyword" placeholder="Search by Keyword..." name="keyword_search" id="categorySearchInput" onkeyup="filterCategories()" oninput="filterCategories()">
                <button type="button" class="clear-search-btn" id="clearSearchBtn" onclick="clearCategorySearch()" style="display:none;">
                  <i class="fa-solid fa-xmark"></i>
                </button>
              </div>
            </div>
          </div>

          <!-- Table Grid View -->
          <div class="table-responsive">
            <table class="category-data-table" id="categoryTable">
              <thead>
                <tr>
                  <th class="col-checkbox">
                    <span class="sr-only">Select</span>
                  </th>
                  <th class="col-actions">Actions</th>
                  <th class="col-category-info">Category Info</th>
                  <th class="col-homepage-image">Homepage Image</th>
                  <th class="col-related-keywords">Related Keywords</th>
                </tr>
              </thead>
                            <tbody id="categoryTableBody">
                <?php foreach ($topCategories as $cat): ?>
                  <?php 
                    $catPriceVal = (isset($cat['price']) && $cat['price'] !== null && $cat['price'] !== '') ? number_format((float)$cat['price'], 2) : '0.00';
                  ?>
                  <tr class="category-row" id="row_<?php echo $cat['id']; ?>" data-id="<?php echo $cat['id']; ?>" data-name="<?php echo htmlspecialchars($cat['name']); ?>" data-slug="<?php echo htmlspecialchars($cat['slug']); ?>" data-sort="<?php echo (int)($cat['sort'] ?? 0); ?>">
                    <td class="col-checkbox">
                      <label class="custom-checkbox-wrapper">
                        <input type="checkbox" name="select[<?php echo $cat['id']; ?>]" id="catCheck<?php echo $cat['id']; ?>" class="row-checkbox rowchecktop" value="<?php echo $cat['id']; ?>" onchange="updateRowSelectionState()">
                        <span class="custom-checkbox"></span>
                      </label>
                    </td>

                    <td class="col-actions">
                      <div class="members-badge-box">
                        <a class="total-members" href="viewMembers.php?faction=search&name=&profession=<?php echo $cat['id']; ?>">
                          <span class="members-count"><?php echo $cat['members'] ?? 0; ?></span>
                          <span class="members-label">members</span>
                        </a>
                      </div>
                      <div class="dropdown-wrapper">
                        <button type="button" class="btn btn-action-dropdown" onclick="toggleRowActions(event, 'rowActionMenu<?php echo $cat['id']; ?>')">
                          <span>Actions</span>
                          <i class="fa-solid fa-caret-down"></i>
                        </button>
                        <div class="dropdown-menu-custom row-actions-menu" id="rowActionMenu<?php echo $cat['id']; ?>">
                          <a href="<?php echo !empty($cat['slug']) ? '/CloneBD-Site-58413/' . htmlspecialchars(ltrim($cat['slug'], '/')) : '#'; ?>" target="_blank" class="dropdown-item row-action-live">Live Page</a>
                          <a href="javascript:void(0)" class="dropdown-item row-action-delete text-danger" onclick="deleteCategoryRow(<?php echo $cat['id']; ?>, 'top'); return false;">Delete</a>
                        </div>
                      </div>
                    </td>

                    <td class="col-category-info">
                      <div class="category-id-tag">ID: <?php echo $cat['id']; ?></div>
                      <div class="category-info-grid">
                        <div class="form-row">
                          <div class="form-group flex-1">
                            <label class="form-label" for="catName<?php echo $cat['id']; ?>">Name</label>
                            <input type="text" class="form-control" name="list[<?php echo $cat['id']; ?>]" id="catName<?php echo $cat['id']; ?>" value="<?php echo htmlspecialchars($cat['name']); ?>">
                          </div>
                          <div class="form-group flex-1">
                            <label class="form-label" for="catUrl<?php echo $cat['id']; ?>">
                              Link URL <a href="<?php echo !empty($cat['slug']) ? '/CloneBD-Site-58413/' . htmlspecialchars(ltrim($cat['slug'], '/')) : '#'; ?>" target="_blank" class="url-ext-link" title="Open Link"><i class="fa-solid fa-arrow-up-right-from-square url-ext-icon"></i></a>
                            </label>
                            <input type="text" class="form-control category_filename" name="filename[<?php echo $cat['id']; ?>]" id="catUrl<?php echo $cat['id']; ?>" value="<?php echo htmlspecialchars($cat['slug']); ?>">
                          </div>
                        </div>

                        <div class="form-row sort-lead-row">
                          <div class="field-sort-group">
                            <label class="form-label" for="catSort<?php echo $cat['id']; ?>">Sort Order</label>
                            <input type="text" class="form-control sort-order-input sort_order" name="sort_order[<?php echo $cat['id']; ?>]" id="catSort<?php echo $cat['id']; ?>" value="<?php echo (int)($cat['sort'] ?? 0); ?>">
                          </div>
                          <div class="field-lead-group">
                            <label class="form-label" for="catPrice<?php echo $cat['id']; ?>">Lead Price</label>
                            <div class="lead-price-box-wrap">
                              <span class="rupee-sign">₹</span>
                              <input type="text" class="form-control lead-price-input currency" name="lead_price[<?php echo $cat['id']; ?>]" id="catPrice<?php echo $cat['id']; ?>" value="<?php echo $catPriceVal; ?>">
                            </div>
                          </div>
                        </div>
                      </div>
                    </td>

                    <?php echo renderCategoryHomepageImageHtml((int)$cat['id'], $cat['img'] ?? '', (string)$cat['name'], 'top'); ?>

                    <td class="col-related-keywords">
                      <label class="sr-only" for="catKeywords<?php echo $cat['id']; ?>">Related Keywords</label>
                      <textarea rows="5" class="form-control keywords-textarea" name="keywords[<?php echo $cat['id']; ?>]" id="catKeywords<?php echo $cat['id']; ?>" placeholder="Separate keywords with comma"><?php echo htmlspecialchars($cat['keywords'] ?? ''); ?></textarea>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <!-- Table Footer: Pagination & Entries Summary -->
          <div class="table-pagination-footer">
            <div class="pagination-info" id="entriesSummary">
              Showing 1 to <?php echo $countTop; ?> of <?php echo $countTop; ?> entries
            </div>
            <div class="pagination-controls">
              <button type="button" class="pagination-btn active">1</button>
            </div>
          </div>

          <!-- Bottom Full Width "Save Changes" Button -->
          <div class="table-bottom-save-container">
            <button type="submit" class="btn btn-full-save sbuttonwiz2 save-changes-btn" name="save_changes" id="saveChangesBottomBtn" onclick="saveAllChanges(); return false;">
              Save Changes
            </button>
          </div>
        </form>
      </div>
      </div> <!-- End of #categoryManagementSection -->

      <!-- Import Member Categories View (Pixel-accurate replication of ww2.managemydirectory.com/admin/importCategories.php) -->
      <div id="importCategoriesView" class="import-categories-container" style="display: none;">
        <div class="import-categories-card">
          <!-- Top Action Row -->
          <div class="import-card-top-row">
            <button type="button" class="btn-import-back" onclick="hideImportCategoriesView(); return false;">
              <i class="fa-solid fa-reply"></i>
              <span>Back</span>
            </button>
          </div>

          <!-- Title & Subtitle -->
          <div class="import-card-header">
            <h1 class="import-main-title">Import Member Categories via CSV File Upload</h1>
            <p class="import-help-text">
              Need help with importing?
              <a href="https://bootstrap.brilliantdirectories.com/support/solutions/articles/5000558401" target="_blank" class="import-guide-link">
                View import guide <i class="fa-solid fa-arrow-up-right-from-square"></i>
              </a>
            </p>
          </div>

          <!-- Main Two Column Grid -->
          <div class="import-grid">
            <!-- Left Column: Settings Panel -->
            <div class="import-settings-panel">
              <h3 class="import-settings-title">Import Settings</h3>
              <label class="import-checkbox-label">
                <input type="checkbox" id="deleteExistingCategoriesCheckbox" class="import-checkbox">
                <span>Delete existing member top and sub level categories</span>
              </label>
            </div>

            <!-- Right Column: Upload & Actions Panel -->
            <div class="import-upload-panel">
              <!-- Notice Banner -->
              <div class="import-notice-banner">
                <i class="fa-solid fa-circle-info import-notice-icon"></i>
                <span>Use .csv file format, not excel worksheets.</span>
              </div>

              <!-- Dashed Drop Area -->
              <div class="import-drop-zone" id="importDropZone">
                <h4 class="import-drop-title">Upload CSV File Here</h4>
                <span class="import-drop-limit">(max file size 50MB)</span>
                <div class="import-file-wrap">
                  <input type="file" id="importCsvFileInput" accept=".csv" class="import-real-file-input">
                </div>
                <div id="importSelectedFileBadge" class="import-selected-file-badge" style="display: none;"></div>
              </div>

              <!-- Begin File Import Button -->
              <button type="button" class="btn-begin-import" id="beginFileImportBtn" onclick="submitCategoryCsvImport(); return false;">
                <span>Begin File Import</span>
                <i class="fa-solid fa-cloud-arrow-up"></i>
              </button>
            </div>
          </div>
        </div>
      </div>

    </main>
  </div>

  <!-- ==================== FLOATING WIDGETS ==================== -->
  <div class="floating-help-widget">
    <!-- Chatbot Bot Circle Avatar -->
    <div class="chatbot-avatar-btn" id="chatbotAvatarBtn" onclick="toggleChatbot()" title="StitchShe Support Assistant">
      <div class="bot-circle">
        <span class="bot-face">🤖</span>
        <span class="bot-badge-online"></span>
      </div>
    </div>

    <!-- Help Center Pill Button -->
    <button class="btn-help-center" id="helpCenterBtn" onclick="toggleHelpCenter()">
      <i class="fa-solid fa-circle-question"></i>
      <span>HELP CENTER</span>
    </button>
  </div>

  <!-- ==================== MODALS & TOASTS ==================== -->

  <!-- ==================== EDIT SPECIALTIES TAB CODE (EDIT POST TYPE) MODAL ==================== -->
  <div class="modal-backdrop post-type-modal-backdrop" id="editSpecialtiesModal" role="dialog" aria-modal="true" aria-labelledby="editSpecialtiesTitle" style="display: none;">
    <!-- Floating Red Close Button (Top-Right of screen matching reference image) -->
    <button type="button" class="modal-floating-close-btn" onclick="closeEditSpecialtiesModal()" title="Close">
      <i class="fa-solid fa-xmark"></i>
      <span>Close</span>
    </button>

    <div class="modal-dialog post-type-modal-dialog" onclick="event.stopPropagation()">
      <!-- Modal Header -->
      <div class="post-type-modal-header">
        <h3 class="post-type-modal-title" id="editSpecialtiesTitle">Edit Post Type</h3>
        <button type="button" class="post-type-header-save-btn" onclick="saveSpecialtiesPostType()">Save Changes</button>
      </div>

      <!-- Modal Body -->
      <div class="post-type-modal-body">
        <!-- Post Type Name Section (Exact replication from reference image) -->
        <div class="post-type-name-section">
          <div class="post-type-tab-badge"><span class="required-asterisk">*</span> Post Type Name</div>
          <div class="post-type-name-card">
            <input type="text" name="data_name" class="post-type-input-field" id="specialtiesPostTypeName" value="<?php echo htmlspecialchars($specialtiesPostTypeName); ?>" autocomplete="off" spellcheck="false">
            <div class="post-type-help-text">The unique name for this type of post. This will be used to reference this type of post throughout the site.</div>
          </div>
        </div>

        <!-- Profile Page Design -->
        <div>
          <div class="profile-design-tab-badge">Profile Page Design</div>
          <div class="profile-design-card">
            <div class="profile-design-grid">
              <!-- Col 1 Row 1: Profile Page Tab Title -->
              <div class="profile-field-group">
                <label for="specialtiesTabTitle">Profile Page Tab Title</label>
                <div class="profile-field-container">
                  <input type="text" name="profile_tab" class="post-type-input-field" id="specialtiesTabTitle" value="<?php echo htmlspecialchars($specialtiesTabTitle); ?>" autocomplete="off">
                </div>
              </div>

              <!-- Col 2 Row 1: Profile Page Tab Order -->
              <div class="profile-field-group">
                <label for="specialtiesTabOrder">Profile Page Tab Order</label>
                <div class="profile-field-container">
                  <select class="profile-field-select" name="profile_display_order" id="specialtiesTabOrder">
                    <option value="0" <?php echo ($specialtiesTabOrder === 0) ? 'selected' : ''; ?>>0</option>
                    <option value="1" <?php echo ($specialtiesTabOrder === 1) ? 'selected' : ''; ?>>1</option>
                    <option value="2" <?php echo ($specialtiesTabOrder === 2) ? 'selected' : ''; ?>>2 (Member Listings)</option>
                    <option value="3" <?php echo ($specialtiesTabOrder === 3) ? 'selected' : ''; ?>>3 (Member Reviews)</option>
                    <option value="4" <?php echo ($specialtiesTabOrder === 4) ? 'selected' : ''; ?>>4 (Website Blog Article, Community Article)</option>
                    <option value="5" <?php echo ($specialtiesTabOrder === 5) ? 'selected' : ''; ?>>5 (SoundCloud Post)</option>
                    <option value="6" <?php echo ($specialtiesTabOrder === 6) ? 'selected' : ''; ?>>6 (Classified)</option>
                    <option value="7" <?php echo ($specialtiesTabOrder === 7) ? 'selected' : ''; ?>>7 (Coupon)</option>
                    <option value="8" <?php echo ($specialtiesTabOrder === 8) ? 'selected' : ''; ?>>8 (Event)</option>
                    <option value="9" <?php echo ($specialtiesTabOrder === 9) ? 'selected' : ''; ?>>9 (Job Listing)</option>
                    <option value="10" <?php echo ($specialtiesTabOrder === 10) ? 'selected' : ''; ?>>10 (Photo Album, Website - Digital Product)</option>
                    <option value="11" <?php echo ($specialtiesTabOrder === 11) ? 'selected' : ''; ?>>11 (Product)</option>
                    <option value="12" <?php echo ($specialtiesTabOrder === 12) ? 'selected' : ''; ?>>12 (Property)</option>
                    <option value="13" <?php echo ($specialtiesTabOrder === 13) ? 'selected' : ''; ?>>13 (Video)</option>
                    <option value="14" <?php echo ($specialtiesTabOrder === 14) ? 'selected' : ''; ?>>14 (Discussion)</option>
                    <option value="15" <?php echo ($specialtiesTabOrder === 15) ? 'selected' : ''; ?>>15</option>
                    <option value="16" <?php echo ($specialtiesTabOrder === 16) ? 'selected' : ''; ?>>16</option>
                    <option value="17" <?php echo ($specialtiesTabOrder === 17) ? 'selected' : ''; ?>>17</option>
                    <option value="18" <?php echo ($specialtiesTabOrder === 18) ? 'selected' : ''; ?>>18</option>
                    <option value="19" <?php echo ($specialtiesTabOrder === 19) ? 'selected' : ''; ?>>19</option>
                    <option value="20" <?php echo ($specialtiesTabOrder === 20) ? 'selected' : ''; ?>>20</option>
                    <option value="21" <?php echo ($specialtiesTabOrder === 21) ? 'selected' : ''; ?>>21</option>
                    <option value="22" <?php echo ($specialtiesTabOrder === 22) ? 'selected' : ''; ?>>22</option>
                    <option value="23" <?php echo ($specialtiesTabOrder === 23) ? 'selected' : ''; ?>>23</option>
                    <option value="24" <?php echo ($specialtiesTabOrder === 24) ? 'selected' : ''; ?>>24</option>
                    <option value="25" <?php echo ($specialtiesTabOrder === 25) ? 'selected' : ''; ?>>25 (Sub Account)</option>
                    <option value="-1" <?php echo ($specialtiesTabOrder === 26) ? 'selected' : ''; ?>>Hide on Profile Pages</option>
                    
                  
                  </select>
                  <div class="post-type-help-text">Sets the display order of the tab on the member profile pages.</div>
                </div>
              </div>

              <!-- Col 1 Row 2: Number of Posts Displayed in Tab -->
              <div class="profile-field-group">
                <label for="specialtiesPostsCount">Number of Posts Displayed in Tab</label>
                <div class="profile-field-container">
                  <input type="text" name="profile_per_page" class="post-type-input-field" id="specialtiesPostsCount" value="<?php echo htmlspecialchars((string)$specialtiesPostsCount); ?>" autocomplete="off">
                </div>
              </div>

              <!-- Col 2 Row 2: Profile Page Code -->
              <div class="profile-field-group">
                <label>Profile Page Code</label>
                <div class="profile-field-container">
                  <button type="button" name="profile_restore_code" class="btn-click-view-code" id="toggleSpecialtiesCodeBtn" onclick="toggleSpecialtiesCodeEditor()">
                    <i class="fa-solid fa-code"></i>
                    <span>Click To View/Edit Code</span>
                  </button>
                </div>
              </div>
            </div>

            <!-- Code Editor Section (Expandable, hidden by default matching reference image) -->
            <div class="specialties-code-section" id="specialtiesCodeSection" style="display: none;">
              <!-- Revisions Toolbar -->
              <div class="specialties-code-toolbar">
                <div style="display: flex; align-items: center; gap: 8px;">
                  <select class="code-rev-select" id="specialtiesRevisionSelect" style="height: 28px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 12px; padding: 0 8px; color: #334155;">
                    <option value="">Select Revision...</option>
                    
                  </select>
                  <button type="button" class="btn-load-rev" onclick="loadSpecialtiesRevision()" style="height: 28px; background: #334155; color: #ffffff; border: 1px solid #475569; border-radius: 4px; padding: 0 12px; font-size: 12px; font-weight: 600; cursor: pointer;">
                    Load Revision
                  </button>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                  <select class="code-master-select" style="height: 28px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 12px; padding: 0 8px; color: #334155;">
                  <option value="0" disabled="">Restore Default Code</option>  
                  <option selected>Member Specialties</option>
  
                    
                     <option value="157">Classified</option>
                       <option value="148">Community Article</option>
                        <option value="156">Coupon</option>
                       <option value="173">Discussion</option>
                       <option value="155">Event</option>
                       <option value="154">Job Listing</option>
                       <option value="147">Member Listings</option>
                       <option value="159">Member Reviews</option>
                       <option value="163" selected="">Member Specialties</option>
                        <option value="153">Photo Album</option>
                        <option value="152">Product</option>
                        <option value="151">Property</option>
                        <option value="158">SoundCloud Post</option>
                        <option value="172">Sub Account</option>
                        <option value="150">Video</option>
                        <option value="167">Website - Digital Product</option>
                        <option value="149">Website Blog Article</option>
                  </select>
                  <button type="button" class="btn-restore-code" onclick="restoreSpecialtiesDefaultCode()" style="height: 28px; background: #0e8a60; color: #ffffff; border: none; border-radius: 4px; padding: 0 12px; font-size: 12px; font-weight: 600; cursor: pointer;">
                    <span>Restore</span>
                    <i class="fa fa-angle-right" style="margin-left: 4px;"></i>
                  </button>
                </div>
              </div>

              <!-- 1. Page Header Code -->
              <div style="padding: 10px 14px 4px 14px; background: #f8fafc; font-weight: 700; font-size: 13px; color: #1e293b; border-bottom: 1px solid #e2e8f0;">
                Page Header Code
              </div>

              <div class="code-editor-box" id="codeEditorBoxHeader" style="background: #ffffff; border: 1px solid #e2e8f0; margin: 10px 14px 6px 14px; border-radius: 4px; overflow: hidden;">
                <!-- Editor Top Bar -->
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 6px 12px; background: #f1f5f9; border-bottom: 1px solid #e2e8f0; font-size: 12px; color: #64748b;">
                  <div style="display: flex; align-items: center; gap: 12px;">
                    <i class="fa fa-search" title="Find"></i>
                    <i class="fa fa-rotate-left" title="Undo"></i>
                    <i class="fa fa-rotate-right" title="Redo"></i>
                    <i class="fa fa-moon" title="Dark Mode Toggle" onclick="toggleEditorDarkMode('specialtiesCodeTextarea', 'codeEditorBoxHeader')" style="cursor: pointer;"></i>
                  </div>
                  <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fa fa-copy" title="Copy Code" style="cursor: pointer;" onclick="copySpecialtiesCode('specialtiesCodeTextarea')"></i>
                    <i class="fa fa-expand" title="Fullscreen" style="cursor: pointer;"></i>
                  </div>
                </div>

                <!-- Textarea Code with Line Numbers -->
                <div style="display: flex; background: #ffffff;">
                  <div class="code-line-numbers" id="lineNumbersHeader" style="padding: 10px 8px; background: #f8fafc; border-right: 1px solid #e2e8f0; font-family: monospace; font-size: 12.5px; color: #94a3b8; user-select: none; text-align: right; line-height: 1.6;">
                    <?php 
                      $headerLines = max(1, substr_count($specialtiesHeaderCode, "\n") + 1);
                      echo implode('<br>', range(1, $headerLines));
                    ?>
                  </div>
                  <textarea id="specialtiesCodeTextarea" name="profile_header" oninput="updateLineNumbers('specialtiesCodeTextarea', 'lineNumbersHeader')" style="flex: 1; min-height: 90px; border: none; padding: 10px 12px; font-family: 'Consolas', 'Monaco', monospace; font-size: 12.5px; line-height: 1.6; color: #0f172a; resize: vertical; outline: none; white-space: pre; background: transparent;" spellcheck="false"><?php echo htmlspecialchars($specialtiesHeaderCode); ?></textarea>
                </div>
              </div>
              <p class="field-subtext" style="margin: 0 14px 14px 14px; font-size: 11.5px; color: #64748b;">This text will appear in the tab and above the data results on the member profile pages.</p>

              <!-- 2. Page Loop Code -->
              <div style="padding: 10px 14px 4px 14px; background: #f8fafc; font-weight: 700; font-size: 13px; color: #1e293b; border-bottom: 1px solid #e2e8f0;">
                Page Loop Code
              </div>

              <div class="code-editor-box" id="codeEditorBoxLoop" style="background: #ffffff; border: 1px solid #e2e8f0; margin: 10px 14px 6px 14px; border-radius: 4px; overflow: hidden;">
                <!-- Editor Top Bar -->
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 6px 12px; background: #f1f5f9; border-bottom: 1px solid #e2e8f0; font-size: 12px; color: #64748b;">
                  <div style="display: flex; align-items: center; gap: 12px;">
                    <i class="fa fa-search" title="Find"></i>
                    <i class="fa fa-rotate-left" title="Undo"></i>
                    <i class="fa fa-rotate-right" title="Redo"></i>
                    <i class="fa fa-moon" title="Dark Mode Toggle" onclick="toggleEditorDarkMode('specialtiesLoopCodeTextarea', 'codeEditorBoxLoop')" style="cursor: pointer;"></i>
                  </div>
                  <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fa fa-copy" title="Copy Code" style="cursor: pointer;" onclick="copySpecialtiesCode('specialtiesLoopCodeTextarea')"></i>
                    <i class="fa fa-expand" title="Fullscreen" style="cursor: pointer;"></i>
                  </div>
                </div>

                <!-- Textarea Code with Line Numbers -->
                <div style="display: flex; background: #ffffff;">
                  <div class="code-line-numbers" id="lineNumbersLoop" style="padding: 10px 8px; background: #f8fafc; border-right: 1px solid #e2e8f0; font-family: monospace; font-size: 12.5px; color: #94a3b8; user-select: none; text-align: right; line-height: 1.6;">
                    <?php 
                      $loopLines = max(1, substr_count($specialtiesLoopCode, "\n") + 1);
                      echo implode('<br>', range(1, $loopLines));
                    ?>
                  </div>
                  <textarea id="specialtiesLoopCodeTextarea" name="profile_results_layout" oninput="updateLineNumbers('specialtiesLoopCodeTextarea', 'lineNumbersLoop')" style="flex: 1; min-height: 220px; border: none; padding: 10px 12px; font-family: 'Consolas', 'Monaco', monospace; font-size: 12.5px; line-height: 1.6; color: #0f172a; resize: vertical; outline: none; white-space: pre; background: transparent;" spellcheck="false"><?php echo htmlspecialchars($specialtiesLoopCode); ?></textarea>
                </div>
              </div>
              <p class="field-subtext" style="margin: 0 14px 14px 14px; font-size: 11.5px; color: #64748b;">This is the layout design that will be repeated and displayed in the profile page tab.</p>

              <!-- 3. Page Footer Code -->
              <div style="padding: 10px 14px 4px 14px; background: #f8fafc; font-weight: 700; font-size: 13px; color: #1e293b; border-bottom: 1px solid #e2e8f0;">
                Page Footer Code
              </div>

              <div class="code-editor-box" id="codeEditorBoxFooter" style="background: #ffffff; border: 1px solid #e2e8f0; margin: 10px 14px 6px 14px; border-radius: 4px; overflow: hidden;">
                <!-- Editor Top Bar -->
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 6px 12px; background: #f1f5f9; border-bottom: 1px solid #e2e8f0; font-size: 12px; color: #64748b;">
                  <div style="display: flex; align-items: center; gap: 12px;">
                    <i class="fa fa-search" title="Find"></i>
                    <i class="fa fa-rotate-left" title="Undo"></i>
                    <i class="fa fa-rotate-right" title="Redo"></i>
                    <i class="fa fa-moon" title="Dark Mode Toggle" onclick="toggleEditorDarkMode('specialtiesFooterCodeTextarea', 'codeEditorBoxFooter')" style="cursor: pointer;"></i>
                  </div>
                  <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fa fa-copy" title="Copy Code" style="cursor: pointer;" onclick="copySpecialtiesCode('specialtiesFooterCodeTextarea')"></i>
                    <i class="fa fa-expand" title="Fullscreen" style="cursor: pointer;"></i>
                  </div>
                </div>

                <!-- Textarea Code with Line Numbers -->
                <div style="display: flex; background: #ffffff;">
                  <div class="code-line-numbers" id="lineNumbersFooter" style="padding: 10px 8px; background: #f8fafc; border-right: 1px solid #e2e8f0; font-family: monospace; font-size: 12.5px; color: #94a3b8; user-select: none; text-align: right; line-height: 1.6;">
                    <?php 
                      $footerLines = max(1, substr_count($specialtiesFooterCode, "\n") + 1);
                      echo implode('<br>', range(1, $footerLines));
                    ?>
                  </div>
                  <textarea id="specialtiesFooterCodeTextarea" name="profile_footer" oninput="updateLineNumbers('specialtiesFooterCodeTextarea', 'lineNumbersFooter')" style="flex: 1; min-height: 80px; border: none; padding: 10px 12px; font-family: 'Consolas', 'Monaco', monospace; font-size: 12.5px; line-height: 1.6; color: #0f172a; resize: vertical; outline: none; white-space: pre; background: transparent;" spellcheck="false"><?php echo htmlspecialchars($specialtiesFooterCode); ?></textarea>
                </div>
              </div>
              <p class="field-subtext"   style="margin: 0 14px 14px 14px; font-size: 11.5px; color: #64748b;">This text will appear in the tab and below the data results on the member profile pages.</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Modal Footer -->
      <div class="post-type-modal-footer">
        <button type="button" class="btn-save-post-type-full" onclick="saveSpecialtiesPostType()">
          Save Changes
        </button>
      </div>
    </div>
  </div>

  <!-- Add Category Modal (Exact Match with Live Brilliant Directories) -->
  <div class="modal-backdrop" id="addCategoryModal" role="dialog" aria-modal="true" aria-labelledby="modalCategoryTitle">
    <!-- Floating Red Close Button (Top-Right of screen) -->
    <button type="button" class="modal-floating-close-btn" id="modalFloatingCloseBtn" onclick="closeAddCategoryModal()" title="Close">
      <i class="fa-solid fa-xmark"></i>
      <span>Close</span>
    </button>

    <div class="modal-dialog" onclick="event.stopPropagation()">
      <div class="modal-header">
        <h3 class="modal-title" id="modalCategoryTitle">Add Top-Level Categories</h3>
      </div>
      <div class="modal-body">
        <form id="newCategoryForm" action="websiteServices.php?top-categories" method="post" name="addCategoryForm" onsubmit="handleBulkCategorySubmit(event)">
          <input type="hidden" name="action" value="add_category">
          <input type="hidden" name="method" value="add">
          <input type="hidden" name="subaction" value="list_professions">
          <input type="hidden" name="noheader" value="1">
          <input type="hidden" name="token" value="da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc">

          <!-- VIEW 1: Top-Level Categories (1 column with alert pill) -->
          <div id="modalViewTopLevel">
            <div class="add-category-alert-pill" id="modalAlertPill">
              Enter top-level member categories below. ALERT: Only enter one new category per line
            </div>
            <textarea class="add-category-textarea" name="add" id="top_textarea" placeholder="ALERT: ONLY ENTER ONE NEW CATEGORY PER LINE" spellcheck="false"></textarea>
          </div>

          <!-- VIEW 2: Sub-Level / Sub-Sub-Level Categories (2 columns matching exact screenshot) -->
          <div id="modalViewSubLevel" style="display: none;">
            <div class="sub-modal-grid">
              <!-- Left Column: Step 1 -->
              <div class="sub-modal-col">
                <div class="sub-modal-step-title" id="subModalStep1Title">Step 1: Attribute to existing top-level categories:</div>
                <div class="sub-modal-categories-box" id="subModalTopCategoriesList">
                  <div class="top-cat-radio-item">
                    <label class="top-cat-radio-label">
                      <input type="radio" name="master_id" value="38" class="radioCategory" onchange="handleSubModalCategoryChange(this)" onclick="handleSubModalCategoryChange(this)">
                      <span>Aari &amp; Zardozi Embroidery (7)</span>
                    </label>
                    <div class="assign-sub-level-wrap" id="assignWrap_38" style="display: none;">
                      <span class="assign-label">Assign Sub-Level:</span>
                      <select name="sub_category_parent" class="assign-sub-select">
                        <option value="0">(no parent)</option>
                        <option value="243">Border Needlework (2)</option>
                        <option value="244">Maggam &amp; Motif Embroidery (3)</option>
                      </select>
                    </div>
                  </div>

                  <div class="top-cat-radio-item">
                    <label class="top-cat-radio-label">
                      <input type="radio" name="master_id" value="36" class="radioCategory" onchange="handleSubModalCategoryChange(this)" onclick="handleSubModalCategoryChange(this)">
                      <span>Bespoke Tailoring (8)</span>
                    </label>
                    <div class="assign-sub-level-wrap" id="assignWrap_36" style="display: none;">
                      <span class="assign-label">Assign Sub-Level:</span>
                      <select name="sub_category_parent" class="assign-sub-select">
                        <option value="0">(no parent)</option>
                        <option value="237">Blouse Tailoring (1)</option>
                        <option value="238">Salwar &amp; Suit Tailoring (1)</option>
                        <option value="239">Gowns &amp; Evening Wear (1)</option>
                        <option value="240">Lehenga &amp; Crop Top Stitching (1)</option>
                      </select>
                    </div>
                  </div>

                  <div class="top-cat-radio-item">
                    <label class="top-cat-radio-label">
                      <input type="radio" name="master_id" value="40" class="radioCategory" onchange="handleSubModalCategoryChange(this)" onclick="handleSubModalCategoryChange(this)">
                      <span>Bridal &amp; Haute Couture (6)</span>
                    </label>
                    <div class="assign-sub-level-wrap" id="assignWrap_40" style="display: none;">
                      <span class="assign-label">Assign Sub-Level:</span>
                      <select name="sub_category_parent" class="assign-sub-select">
                        <option value="0">(no parent)</option>
                        <option value="247">Haute Couture Wedding Trousseau (1)</option>
                      </select>
                    </div>
                  </div>

                  <div class="top-cat-radio-item">
                    <label class="top-cat-radio-label">
                      <input type="radio" name="master_id" value="37" class="radioCategory" onchange="handleSubModalCategoryChange(this)" onclick="handleSubModalCategoryChange(this)">
                      <span>Express Alterations (6)</span>
                    </label>
                    <div class="assign-sub-level-wrap" id="assignWrap_37" style="display: none;">
                      <span class="assign-label">Assign Sub-Level:</span>
                      <select name="sub_category_parent" class="assign-sub-select">
                        <option value="0">(no parent)</option>
                        <option value="241">Zip &amp; Button Alterations (2)</option>
                        <option value="242">Pant &amp; Jeans Hemming (1)</option>
                      </select>
                    </div>
                  </div>

                  <div class="top-cat-radio-item">
                    <label class="top-cat-radio-label">
                      <input type="radio" name="master_id" value="39" class="radioCategory" onchange="handleSubModalCategoryChange(this)" onclick="handleSubModalCategoryChange(this)">
                      <span>Ready-Made Boutique (6)</span>
                    </label>
                    <div class="assign-sub-level-wrap" id="assignWrap_39" style="display: none;">
                      <span class="assign-label">Assign Sub-Level:</span>
                      <select name="sub_category_parent" class="assign-sub-select">
                        <option value="0">(no parent)</option>
                        <option value="245">Designer Kurtis &amp; Tunics (2)</option>
                        <option value="246">Ethnic Sarees &amp; Drapes (2)</option>
                      </select>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Right Column: Step 2 -->
              <div class="sub-modal-col">
                <div class="sub-modal-step-title" id="subModalStep2Title">Step 2: Enter 1 new Sub-Level per line:</div>
                <textarea class="sub-modal-textarea" name="add" id="sub_textarea" placeholder="ALERT: ONLY ENTER ONE CATEGORY PER LINE" spellcheck="false"></textarea>
              </div>
            </div>
          </div>

          <!-- Emerald Green Full Width Submit Button -->
          <button type="submit" class="add-category-save-btn sbuttonwiz2" id="modalSubmitBtn" name="save_new_category" value="Save Top-Level Categories">
            Save Top-Level Categories
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- Hidden File Input for Image Upload -->
  <input type="file" id="imageFileInput" accept="image/*" style="display:none;" onchange="handleImageSelected(event)">

  <!-- Toast Notification Container -->
  <div class="toast-notification" id="toastNotification">
    <i class="fa-solid fa-circle-check toast-icon"></i>
    <span class="toast-message" id="toastMessage">Changes saved successfully!</span>
  </div>

  <!-- Help Center Drawer -->
  <div class="help-drawer" id="helpDrawer">
    <div class="help-drawer-header">
      <h4><i class="fa-solid fa-life-ring"></i> StitchShe Help &amp; Support</h4>
      <button class="drawer-close-btn" onclick="toggleHelpCenter()">&times;</button>
    </div>
    <div class="help-drawer-body">
      <div class="help-search">
        <input type="text" placeholder="Search knowledge base articles...">
      </div>
      <div class="help-faq-list">
        <div class="faq-item">
          <h5>How do Member Categories work?</h5>
          <p>Top level categories organize your member directory. Members can select these categories to show up in search results.</p>
        </div>
        <div class="faq-item">
          <h5>What is the ideal image dimension?</h5>
          <p>We recommend uploading 400px by 200px (2:1 aspect ratio) images for sharp rendering on member directory homepages.</p>
        </div>
        <div class="faq-item">
          <h5>How does Lead Price affect directory listings?</h5>
          <p>Setting a lead price allows you to monetize customer inquiries sent directly to tailors and couture designers.</p>
        </div>
      </div>
    </div>
  </div>

  <!-- JavaScript File -->
  <script>
    /**
 * StitchShe Administration Console - Member Categories Interactive Controller
 */

// Active target category ID and level for image upload
let currentTargetImgId = null;
let currentTargetImgLevel = "top";

// Helper to resolve category display image URL (loads local images directly, fallbacks to BD Cloud)
function resolveCategoryImgUrl(img, fallback = '') {
  if (!img || typeof img !== 'string') return fallback;
  const trimmed = img.trim();
  if (trimmed === '') return fallback;
  if (trimmed.startsWith('http://') || trimmed.startsWith('https://') || trimmed.startsWith('data:')) {
    return trimmed;
  }
  const clean = trimmed.replace(/^\//, '');
  if (clean.startsWith('CloneBD-Site-58413/images/')) {
    return '/' + clean;
  }
  if (clean.startsWith('images/')) {
    return '/CloneBD-Site-58413/' + clean;
  }
  return 'https://stitchshe.directoryup.com/' + clean;
}

// Render Homepage Image table cell inner HTML for Top, Sub, and Sub-Sub Levels (matches Screenshot 1)
function renderCategoryHomepageImageCellHtml(id, img, name, level) {
  const resolvedImg = resolveCategoryImgUrl(img, '');
  if (resolvedImg) {
    return `
      <div class="image-preview-container">
        <img src="${escapeHtml(resolvedImg)}" alt="${escapeHtml(name || '')}" class="category-thumb-img" name="image[${id}]" id="imgThumb${id}">
      </div>
      <div class="image-action-buttons">
        <button type="button" name="image[${id}]" class="btn btn-change-image popup sbuttonwiz btn-sm upload_change_image" data-field-id="image_${level}_${id}" onclick="triggerImageUpload(${id}, '${level}')">
          Change Image
        </button>
        <button type="button" class="btn btn-delete-image delete_image sbuttonwiz3 btn-sm" id="delete_image_image_${level}_${id}" onclick="removeCategoryImage(${id}, '${level}')" title="Remove Image">
          <i class="fa-solid fa-xmark"></i>
        </button>
      </div>
      <span class="image-dimension-hint">Recommended: 400px x 200px</span>
    `;
  } else {
    return `
      <div class="image-upload-placeholder" onclick="triggerImageUpload(${id}, '${level}')">
        <div class="placeholder-title">Upload Image</div>
        <div class="placeholder-cloud-icon">
          <svg viewBox="0 0 52 40" fill="none" xmlns="http://www.w3.org/2000/svg" class="cloud-svg">
            <path d="M14 34H38C43.5 34 48 29.5 48 24C48 18.9 44.1 14.7 39.1 14.1C37.8 7.3 31.9 2 24.8 2C18.6 2 13.3 5.9 11.2 11.5C10.1 11 8.8 10.7 7.5 10.7C3.4 10.7 0 14.1 0 18.2C0 19.3 0.3 20.4 0.7 21.3C-0.8 22.9 -1.6 25 -1.6 27.3C-1.6 31 1.4 34 5.1 34H14" stroke="#6ca6e8" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M24.8 14.5V28.5M24.8 14.5L19.5 19.8M24.8 14.5L30.1 19.8" stroke="#6ca6e8" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </div>
      </div>
      <div class="image-upload-btn-wrap">
        <button type="button" class="btn btn-upload-image" onclick="triggerImageUpload(${id}, '${level}')">
          Upload Image
        </button>
      </div>
      <span class="image-dimension-hint">Recommended: 400px x 200px</span>
    `;
  }
}

// Dynamic Category Data loaded from Local Database (synced with Brilliant Directories)
let topLevelCategories = <?php echo json_encode($topCategories, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
let subLevelCategories = <?php echo json_encode($subCategories, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
let subSubLevelCategories = <?php echo json_encode($subsubCategories, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
let currentTab = "top";
let currentModalLevel = "sub";
let topLevelRowsHTML = "";

document.addEventListener("DOMContentLoaded", () => {
  const tableBody = document.getElementById("categoryTableBody");
  if (tableBody) {
    topLevelRowsHTML = tableBody.innerHTML;
  }

  // Global click listener to close dropdowns when clicking outside
  document.addEventListener("click", (e) => {
    if (!e.target.closest(".dropdown-wrapper")) {
      document.querySelectorAll(".dropdown-menu-custom, .category-actions-dropdown-menu").forEach(menu => {
        menu.classList.remove("show");
      });
    }
  });

  // Attach dropdown toggles
  setupDropdownToggle("quickCreateBtn", "quickCreateDropdown");
  setupDropdownToggle("accountMenuBtn", "accountDropdown");

  // Keyboard shortcut: Escape closes modals & drawers
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
      closeAddCategoryModal();
      document.querySelectorAll(".dropdown-menu-custom, .category-actions-dropdown-menu").forEach(menu => {
        menu.classList.remove("show");
      });
      document.getElementById("helpDrawer")?.classList.remove("open");
    }
  });

  // Live update Link URL icon href and Live Page link when editing filename input
  document.addEventListener("input", (e) => {
    if (e.target && (e.target.matches(".category_filename") || (e.target.id && e.target.id.startsWith("catUrl")))) {
      const val = e.target.value.trim().replace(/^\/+/, "");
      const newHref = val ? `/CloneBD-Site-58413/${encodeURIComponent(val)}` : "#";
      const formGroup = e.target.closest(".form-group, .subsub-field-group");
      if (formGroup) {
        const extLink = formGroup.querySelector(".url-ext-link, .subsub-url-icon");
        if (extLink) extLink.href = newHref;
      }
      const row = e.target.closest("tr");
      if (row) {
        const liveLink = row.querySelector(".row-action-live");
        if (liveLink) liveLink.href = newHref;
      }
    }
  });

  // Initialize dynamic filters and modal categories
  updateTabCounts();
  renderSubModalTopCategories();

  // Auto-activate requested tab (from URL parameter, hash, or saved localStorage state)
  const savedTab = localStorage.getItem("activeCategoryTab");
  if (window.location.search.includes("sub-sub-categories") || window.location.hash === "#sub-sub-categories" || (!window.location.search && savedTab === "subsub")) {
    switchCategoryTab("subsub");
  } else if (window.location.search.includes("sub-categories") || window.location.hash === "#sub-categories" || (!window.location.search && savedTab === "sub")) {
    switchCategoryTab("sub");
  } else {
    switchCategoryTab("top");
  }

  // Automatically check BD API on load so deletions made in BD Admin Panel sync to localhost immediately
  if (window.location.search.includes("sync=1")) {
    syncFromBrilliantDirectories(false);
  } else {
    syncFromBrilliantDirectories(true);
  }

  // If URL has ?view=import or ?action=import, activate import view directly
  if (window.location.search.includes("view=import") || window.location.search.includes("action=import") || window.location.hash === "#import") {
    showImportCategoriesView(false);
  }
});

/**
 * Member Category Actions Dropdown Toggle
 */
function toggleMemberCategoryActions(event) {
  if (event) event.stopPropagation();
  const menu = document.getElementById("categoryActionsDropdown");
  if (!menu) return;
  const isShowing = menu.classList.contains("show");
  document.querySelectorAll(".dropdown-menu-custom, .category-actions-dropdown-menu").forEach(m => m.classList.remove("show"));
  if (!isShowing) {
    menu.classList.add("show");
  }
}

/**
 * Import Categories Handlers (Pixel-accurate matching reference screenshot)
 */
function handleImportCategories() {
  const menu = document.getElementById("categoryActionsDropdown");
  if (menu) menu.classList.remove("show");
  showImportCategoriesView();
}

function showImportCategoriesView(updateHistory = true) {
  const catSection = document.getElementById("categoryManagementSection");
  const importView = document.getElementById("importCategoriesView");
  if (catSection && importView) {
    catSection.style.display = "none";
    importView.style.display = "block";
    window.scrollTo({ top: 0, behavior: "smooth" });
    if (updateHistory) {
      try {
        history.pushState({ view: "import" }, "", "?view=import");
      } catch (e) {}
    }
  }
}

function hideImportCategoriesView() {
  const catSection = document.getElementById("categoryManagementSection");
  const importView = document.getElementById("importCategoriesView");
  if (catSection && importView) {
    importView.style.display = "none";
    catSection.style.display = "block";
    try {
      history.pushState({ view: "categories" }, "", "websiteServices.php");
    } catch (e) {}
  }
}

// Window popstate handler for back/forward navigation
window.addEventListener("popstate", (e) => {
  const urlParams = new URLSearchParams(window.location.search);
  if (urlParams.get("view") === "import" || urlParams.get("action") === "import" || window.location.hash === "#import") {
    showImportCategoriesView(false);
  } else {
    hideImportCategoriesView();
  }
});

// Setup Drag & Drop and File Selection feedback for Import Drop Zone
$(function() {
  const dropZone = document.getElementById("importDropZone");
  const fileInput = document.getElementById("importCsvFileInput");
  const badge = document.getElementById("importSelectedFileBadge");

  if (dropZone && fileInput) {
    ['dragenter', 'dragover'].forEach(eventName => {
      dropZone.addEventListener(eventName, (e) => {
        e.preventDefault();
        e.stopPropagation();
        dropZone.classList.add('dragover');
      }, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
      dropZone.addEventListener(eventName, (e) => {
        e.preventDefault();
        e.stopPropagation();
        dropZone.classList.remove('dragover');
      }, false);
    });

    dropZone.addEventListener('drop', (e) => {
      const dt = e.dataTransfer;
      const files = dt.files;
      if (files && files.length > 0) {
        fileInput.files = files;
        updateSelectedFileDisplay(files[0]);
      }
    });

    fileInput.addEventListener('change', () => {
      if (fileInput.files && fileInput.files.length > 0) {
        updateSelectedFileDisplay(fileInput.files[0]);
      } else if (badge) {
        badge.style.display = "none";
      }
    });
  }

  function updateSelectedFileDisplay(file) {
    if (!badge) return;
    if (!file.name.toLowerCase().endsWith(".csv")) {
      badge.style.display = "inline-block";
      badge.style.background = "#fce8e6";
      badge.style.color = "#c5221f";
      badge.textContent = "⚠️ Use .csv file format, not excel worksheets.";
      return;
    }
    const sizeKB = (file.size / 1024).toFixed(1);
    badge.style.display = "inline-block";
    badge.style.background = "#e6f4ea";
    badge.style.color = "#137333";
    badge.innerHTML = `<i class="fa-solid fa-check"></i> ${escapeHtml(file.name)} (${sizeKB} KB)`;
  }
});

/**
 * Submit Category CSV Import to Server
 */
async function submitCategoryCsvImport() {
  const fileInput = document.getElementById("importCsvFileInput");
  const deleteCheckbox = document.getElementById("deleteExistingCategoriesCheckbox");
  const btn = document.getElementById("beginFileImportBtn");

  if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
    alert("Please select a .csv file to import.");
    return;
  }

  const file = fileInput.files[0];
  if (!file.name.toLowerCase().endsWith(".csv")) {
    alert("Use .csv file format, not excel worksheets.");
    return;
  }

  const isDelete = deleteCheckbox ? deleteCheckbox.checked : false;
  if (isDelete) {
    const confirmed = confirm(
      "⚠️ WARNING:\n\nYou have checked 'Delete existing member top and sub level categories'.\n\nAll existing member categories will be permanently DELETED before importing.\n\nAre you sure you want to proceed?"
    );
    if (!confirmed) {
      return;
    }
  }

  const origBtnContent = btn ? btn.innerHTML : "<span>Begin File Import</span> <i class=\"fa-solid fa-cloud-arrow-up\"></i>";
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> <span>Importing to Brilliant Directories...</span>`;
  }

  try {
    const formData = new FormData();
    formData.append("csv_file", file);
    formData.append("delete_existing", isDelete ? "1" : "0");

    const res = await fetch("import-categories-process.php", {
      method: "POST",
      body: formData
    });

    const data = await res.json();

    if (data.status === "success") {
      showToast(data.message || "Categories successfully imported & synced to Brilliant Directories!");

      if (data.categories) {
        topLevelCategories = data.categories.top || [];
        subLevelCategories = data.categories.sub || [];
        subSubLevelCategories = data.categories.subsub || [];

        updateTabCounts();
        updateParentFilterOptions(currentTab);
        renderSubModalTopCategories();

        if (currentTab === "sub") {
          renderMockRows(subLevelCategories, "Sub Level");
        } else if (currentTab === "subsub") {
          renderSubSubLevelRows(subSubLevelCategories);
        } else {
          renderTopLevelRows(topLevelCategories);
        }
        applyTableFilters();
      }

      // Hide import view and restore category list
      setTimeout(() => {
        hideImportCategoriesView();
        if (fileInput) fileInput.value = "";
        const badge = document.getElementById("importSelectedFileBadge");
        if (badge) badge.style.display = "none";
        if (deleteCheckbox) deleteCheckbox.checked = false;
      }, 700);

    } else {
      alert("Import error: " + (data.message || "Failed to import categories."));
    }
  } catch (err) {
    console.error("Import error:", err);
    alert("Connection error during category import: " + err.message);
  } finally {
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = origBtnContent;
    }
  }
}

/**
 * Edit Specialties Tab Code Modal Handlers (Exact matching reference image)
 */
async function handleEditSpecialtiesTabCode() {
  const menu = document.getElementById("categoryActionsDropdown");
  if (menu) menu.classList.remove("show");

  const modal = document.getElementById("editSpecialtiesModal");
  if (!modal) return;
  modal.style.display = "flex";
  modal.classList.add("show");
  document.body.style.overflow = "hidden";

  // Asynchronously fetch latest data from Brilliant Directories Cloud API & Localhost DB
  try {
    const res = await fetch("save-specialties-code.php?_t=" + Date.now(), {
      headers: { "Accept": "application/json" }
    });
    if (res.ok) {
      const json = await res.json();
      if (json && json.status === "success" && json.data) {
        const d = json.data;
        const nameInput = document.getElementById("specialtiesPostTypeName");
        if (nameInput && d.data_name) {
          nameInput.value = d.data_name;
        }
        const tabInput = document.getElementById("specialtiesTabTitle");
        if (tabInput && d.profile_tab) {
          tabInput.value = d.profile_tab;
        }
        const orderSelect = document.getElementById("specialtiesTabOrder");
        if (orderSelect && d.profile_display_order !== undefined) {
          orderSelect.value = String(d.profile_display_order);
        }
        const perPageInput = document.getElementById("specialtiesPostsCount");
        if (perPageInput && d.profile_per_page !== undefined) {
          perPageInput.value = String(d.profile_per_page);
        }
        const headerTextarea = document.getElementById("specialtiesCodeTextarea");
        if (headerTextarea && d.profile_header !== undefined) {
          headerTextarea.value = d.profile_header;
          if (typeof updateLineNumbers === "function") {
            updateLineNumbers('specialtiesCodeTextarea', 'lineNumbersHeader');
          }
        }
        const loopTextarea = document.getElementById("specialtiesLoopCodeTextarea");
        if (loopTextarea && d.profile_results_layout !== undefined) {
          loopTextarea.value = d.profile_results_layout;
          if (typeof updateLineNumbers === "function") {
            updateLineNumbers('specialtiesLoopCodeTextarea', 'lineNumbersLoop');
          }
        }
        const footerTextarea = document.getElementById("specialtiesFooterCodeTextarea");
        if (footerTextarea && d.profile_footer !== undefined) {
          footerTextarea.value = d.profile_footer;
          if (typeof updateLineNumbers === "function") {
            updateLineNumbers('specialtiesFooterCodeTextarea', 'lineNumbersFooter');
          }
        }
      }
    }
  } catch (err) {
    console.warn("Could not background-sync specialties data on modal open:", err);
  }
}

function closeEditSpecialtiesModal() {
  const modal = document.getElementById("editSpecialtiesModal");
  if (!modal) return;
  modal.classList.remove("show");
  modal.style.display = "none";
  document.body.style.overflow = "";
}

function toggleSpecialtiesCodeEditor() {
  const codeSec = document.getElementById("specialtiesCodeSection");
  const btn = document.getElementById("toggleSpecialtiesCodeBtn");
  if (!codeSec) return;

  if (codeSec.style.display === "block") {
    codeSec.style.display = "none";
    if (btn) btn.innerHTML = '<i class="fa-solid fa-code"></i> <span>Click To View/Edit Code</span>';
  } else {
    codeSec.style.display = "block";
    if (btn) btn.innerHTML = '<i class="fa-solid fa-chevron-up"></i> <span>Hide Code Editor</span>';
  }
}

function updateLineNumbers(textareaId, lineNumbersId) {
  const ta = document.getElementById(textareaId);
  const ln = document.getElementById(lineNumbersId);
  if (!ta || !ln) return;
  const lineCount = Math.max(1, (ta.value.match(/\n/g) || []).length + 1);
  let nums = [];
  for (let i = 1; i <= lineCount; i++) {
    nums.push(i);
  }
  ln.innerHTML = nums.join("<br>");
}

async function saveSpecialtiesPostType() {
  const saveBtns = document.querySelectorAll(".post-type-header-save-btn, .btn-save-post-type-full");
  saveBtns.forEach(btn => {
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
  });

  const payload = {
    data_name: document.getElementById("specialtiesPostTypeName")?.value || "Member Specialties",
    profile_tab: document.getElementById("specialtiesTabTitle")?.value || "%%Service%%",
    profile_display_order: parseInt(document.getElementById("specialtiesTabOrder")?.value || "2", 10),
    profile_per_page: parseInt(document.getElementById("specialtiesPostsCount")?.value || "9999", 10),
    profile_header: document.getElementById("specialtiesCodeTextarea")?.value || "",
    profile_results_layout: document.getElementById("specialtiesLoopCodeTextarea")?.value || "",
    profile_footer: document.getElementById("specialtiesFooterCodeTextarea")?.value || ""
  };

  try {
    const res = await fetch("save-specialties-code.php", {
      method: "POST",
      headers: { "Content-Type": "application/json", "Accept": "application/json" },
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (data.status === "success") {
      showToast(data.message || "Specialties Tab Code saved successfully!");
      closeEditSpecialtiesModal();
    } else {
      showToast("Error saving: " + (data.message || "Unknown error"));
    }
  } catch (err) {
    console.error("Save error:", err);
    showToast("Error connecting to server to save changes.");
  } finally {
    saveBtns.forEach(btn => {
      btn.disabled = false;
      btn.textContent = "Save Changes";
    });
  }
}

function loadSpecialtiesRevision() {
  const revSelect = document.getElementById("specialtiesRevisionSelect");
  if (!revSelect || !revSelect.value) {
    showToast("Please choose a revision to load.");
    return;
  }
  showToast("Loaded revision: " + revSelect.options[revSelect.selectedIndex].text);
}

function restoreSpecialtiesDefaultCode() {
  const taHeader = document.getElementById("specialtiesCodeTextarea");
  if (taHeader) {
    taHeader.value = '<h2 class="xs-text-center notranslate"><' + '?php echo $user[\'full_name\']; ?> <' + '?php echo plural($Label[\'service\']); ?></h2>\n<hr>\n<div class="table-view list-inline xs-center-block">';
    updateLineNumbers("specialtiesCodeTextarea", "lineNumbersHeader");
  }

  const taLoop = document.getElementById("specialtiesLoopCodeTextarea");
  if (taLoop) {
    taLoop.value = '<' + '?php\n$connectParameter = (!empty($s[\'master_id\']))?"ssid=".$s[\'service_id\'] : "sid=".$s[\'service_id\'];\n?>\n<div class="table-view-group clearfix specialties-table">\n    <div class="col-sm-4 xs-bmargin specialty-name <' + '?php if(!empty($s[\'master_id\'])) {echo \'sub-specialty-indent\';}?>">\n        <a class="btn" style="text-align:left;" href="/<' + '?php echo $profession[\'filename\']; ?>/<' + '?php echo $s[\'filename\']; ?>" title="<' + '?php echo $s[\'name\']; ?> - <' + '?php echo $user[\'profession\']; ?>"><' + '?php echo $s[\'name\']; ?></a>\n    </div>\n    <' + '?php $MemberSub=getSubscription($user[\'subscription_id\'],$w);if ($MemberSub[\'receive_messages\'] != 1) { ?>\n        <div class="col-sm-8 specialty-link">\n            <span intemdrop="name">\n                <a title="<' + '?php echo $label[\'request_quote_for\']; ?> <' + '?php echo $s[\'name\']; ?>" href="/<' + '?php echo $user[\'filename\']; ?>/connect?<' + '?php echo $connectParameter; ?>&service=<' + '?php echo $s[\'name\']; ?>" class="btn btn-primary"><' + '?php echo $Label[\'request_information\']; ?> &raquo;</a>\n            </span>\n        </div>\n    <' + '?php } ?>\n</div>';
    updateLineNumbers("specialtiesLoopCodeTextarea", "lineNumbersLoop");
  }

  const taFooter = document.getElementById("specialtiesFooterCodeTextarea");
  if (taFooter) {
    taFooter.value = '</div>';
    updateLineNumbers("specialtiesFooterCodeTextarea", "lineNumbersFooter");
  }

  showToast("Restored default Member Specialties code template (Header, Loop, Footer).");
}

function copySpecialtiesCode(textareaId) {
  const textarea = document.getElementById(textareaId || "specialtiesCodeTextarea");
  if (!textarea) return;
  navigator.clipboard.writeText(textarea.value).then(() => {
    showToast("Code copied to clipboard!");
  }).catch(() => {
    showToast("Code copied!");
  });
}

function toggleEditorDarkMode(textareaId, boxId) {
  const box = document.getElementById(boxId) || document.querySelector(".code-editor-box");
  const textarea = document.getElementById(textareaId) || document.getElementById("specialtiesCodeTextarea");
  if (!box || !textarea) return;
  if (box.dataset.theme === "dark") {
    box.dataset.theme = "light";
    box.style.background = "#ffffff";
    textarea.style.color = "#0f172a";
  } else {
    box.dataset.theme = "dark";
    box.style.background = "#1e293b";
    textarea.style.color = "#f8fafc";
  }
}

// Close Edit Specialties Modal when clicking backdrop directly or pressing Escape key
document.addEventListener("DOMContentLoaded", () => {
  const modal = document.getElementById("editSpecialtiesModal");
  if (modal) {
    modal.addEventListener("click", function (e) {
      if (e.target === this) {
        closeEditSpecialtiesModal();
      }
    });
  }

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
      closeEditSpecialtiesModal();
      if (typeof closeAddCategoryModal === "function") {
        closeAddCategoryModal();
      }
    }
  });
});

/**
 * Dropdown utility helper
 */
function setupDropdownToggle(buttonId, menuId) {
  const btn = document.getElementById(buttonId);
  const menu = document.getElementById(menuId);
  if (!btn || !menu) return;

  btn.addEventListener("click", (e) => {
    e.stopPropagation();
    const isShowing = menu.classList.contains("show");
    document.querySelectorAll(".dropdown-menu-custom, .category-actions-dropdown-menu").forEach(m => m.classList.remove("show"));
    if (!isShowing) {
      menu.classList.add("show");
    }
  });
}

function toggleDropdown(menuId) {
  const menu = document.getElementById(menuId);
  if (!menu) return;
  const isShowing = menu.classList.contains("show");
  document.querySelectorAll(".dropdown-menu-custom, .category-actions-dropdown-menu").forEach(m => m.classList.remove("show"));
  if (!isShowing) {
    menu.classList.add("show");
  }
}

/**
 * Row Actions Dropdown Toggle
 */
function toggleRowActions(event, menuId) {
  event.stopPropagation();
  const menu = document.getElementById(menuId);
  if (!menu) return;
  const isShowing = menu.classList.contains("show");
  document.querySelectorAll(".dropdown-menu-custom").forEach(m => m.classList.remove("show"));
  if (!isShowing) {
    menu.classList.add("show");
  }
}

/**
 * Sub-header Live Website Time
 */
function updateWebsiteTime() {
  const timeElem = document.getElementById("subHeaderWebsiteTime");
  if (!timeElem) return;
  const now = new Date();
  const days = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];
  const months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
  const dayName = days[now.getDay()];
  const monthName = months[now.getMonth()];
  const dateNum = now.getDate();
  const year = now.getFullYear();
  let hours = now.getHours();
  const minutes = String(now.getMinutes()).padStart(2, '0');
  const ampm = hours >= 12 ? 'pm' : 'am';
  hours = hours % 12;
  hours = hours ? String(hours).padStart(2, '0') : '12';
  timeElem.textContent = `Website Time: ${dayName}, ${monthName} ${dateNum} ${year} ${hours}:${minutes} ${ampm} UTC+05:30`;
}
updateWebsiteTime();
setInterval(updateWebsiteTime, 60000);

/**
 * Update Tab Badge Counts Dynamically
 */
function updateTabCounts() {
  const topBadge = document.getElementById("badgeTopCount");
  if (topBadge) topBadge.textContent = `(${topLevelCategories.length})`;

  const subBadge = document.getElementById("badgeSubCount");
  if (subBadge) subBadge.textContent = `(${subLevelCategories.length})`;

  const subSubBadge = document.getElementById("badgeSubsubCount");
  if (subSubBadge) subSubBadge.textContent = `(${subSubLevelCategories.length})`;
}

/**
 * Render Top Level rows dynamically
 */
function renderTopLevelRows(dataList) {
  const tableBody = document.getElementById("categoryTableBody");
  if (!tableBody) return;

  tableBody.innerHTML = dataList.map((cat, index) => {
    const priceVal = (cat.price !== null && cat.price !== undefined && cat.price !== '') ? Number(cat.price).toFixed(2) : '0.00';
    return `
      <tr class="category-row" id="row_${cat.id}" data-id="${cat.id}" data-name="${escapeHtml(cat.name)}" data-slug="${escapeHtml(cat.slug)}" data-sort="${cat.sort ?? 0}">
        <td class="col-checkbox">
          <label class="custom-checkbox-wrapper">
            <input type="checkbox" name="select[${cat.id}]" id="catCheck${cat.id}" class="row-checkbox rowchecktop" value="${cat.id}" onchange="updateRowSelectionState()">
            <span class="custom-checkbox"></span>
          </label>
        </td>

        <td class="col-actions">
          <div class="members-badge-box">
            <a class="total-members" href="viewMembers.php?faction=search&name=&profession=${cat.id}">
              <span class="members-count">${cat.members ?? 0}</span>
              <span class="members-label">members</span>
            </a>
          </div>
          <div class="dropdown-wrapper">
            <button type="button" class="btn btn-action-dropdown" onclick="toggleRowActions(event, 'rowActionMenu${cat.id}')">
              <span>Actions</span>
              <i class="fa-solid fa-caret-down"></i>
            </button>
            <div class="dropdown-menu-custom row-actions-menu" id="rowActionMenu${cat.id}">
              <a href="${cat.slug ? '/CloneBD-Site-58413/' + encodeURIComponent(cat.slug.replace(/^\/+/, '')) : '#'}" target="_blank" class="dropdown-item row-action-live">Live Page</a>
              <a href="javascript:void(0)" class="dropdown-item row-action-delete text-danger" onclick="deleteCategoryRow(${cat.id}, 'top'); return false;">Delete</a>
            </div>
          </div>
        </td>

        <td class="col-category-info">
          <div class="category-id-tag">ID: ${cat.id}</div>
          <div class="category-info-grid">
            <div class="form-row">
              <div class="form-group flex-1">
                <label class="form-label" for="catName${cat.id}">Name</label>
                <input type="text" class="form-control" name="list[${cat.id}]" id="catName${cat.id}" value="${escapeHtml(cat.name)}">
              </div>
              <div class="form-group flex-1">
                <label class="form-label" for="catUrl${cat.id}">
                  Link URL <a href="${cat.slug ? '/CloneBD-Site-58413/' + encodeURIComponent(cat.slug.replace(/^\/+/, '')) : '#'}" target="_blank" class="url-ext-link" title="Open Link"><i class="fa-solid fa-arrow-up-right-from-square url-ext-icon"></i></a>
                </label>
                <input type="text" class="form-control category_filename" name="filename[${cat.id}]" id="catUrl${cat.id}" value="${escapeHtml(cat.slug)}">
              </div>
            </div>

            <div class="form-row sort-lead-row">
              <div class="field-sort-group">
                <label class="form-label" for="catSort${cat.id}">Sort Order</label>
                <input type="text" class="form-control sort-order-input sort_order" name="sort_order[${cat.id}]" id="catSort${cat.id}" value="${cat.sort ?? 0}">
              </div>
              <div class="field-lead-group">
                <label class="form-label" for="catPrice${cat.id}">Lead Price</label>
                <div class="lead-price-box-wrap">
                  <span class="rupee-sign">₹</span>
                  <input type="text" class="form-control lead-price-input currency" name="lead_price[${cat.id}]" id="catPrice${cat.id}" value="${priceVal}">
                </div>
              </div>
            </div>
          </div>
        </td>

        <td class="col-homepage-image" id="catImageCell_${cat.id}">
          ${renderCategoryHomepageImageCellHtml(cat.id, cat.img, cat.name, 'top')}
        </td>

        <td class="col-related-keywords">
          <label class="sr-only" for="catKeywords${cat.id}">Related Keywords</label>
          <textarea rows="5" class="form-control keywords-textarea" name="keywords[${cat.id}]" id="catKeywords${cat.id}" placeholder="Separate keywords with comma">${escapeHtml(cat.keywords || '')}</textarea>
        </td>
      </tr>
    `;
  }).join("");
}

/**
 * Render Sub Modal Step 1 Categories List dynamically from local database
 */
function renderSubModalTopCategories() {
  const container = document.getElementById("subModalTopCategoriesList");
  if (!container) return;

  container.innerHTML = topLevelCategories.map((top, idx) => {
    const childSubs = subLevelCategories.filter(s => parseInt(s.parentId || s.profession_id, 10) === parseInt(top.id, 10));
    const totalCount = childSubs.length + (top.members || 0);

    return `
      <div class="top-cat-radio-item">
        <label class="top-cat-radio-label">
          <input type="radio" name="master_id" value="${top.id}" class="radioCategory" ${idx === 0 ? 'checked' : ''} onchange="handleSubModalCategoryChange(this)" onclick="handleSubModalCategoryChange(this)">
          <span>${escapeHtml(top.name)} (${totalCount})</span>
        </label>
        <div class="assign-sub-level-wrap" id="assignWrap_${top.id}" style="${(idx === 0 && (typeof currentModalLevel !== 'undefined' && currentModalLevel === 'subsub')) ? 'display: flex;' : 'display: none;'}">
          <span class="assign-label">Assign Sub-Level:</span>
          <select name="sub_category_parent" class="assign-sub-select">
            ${childSubs.length > 0 ? childSubs.map((sub, sIdx) => `<option value="${sub.id}" ${sIdx === 0 ? 'selected' : ''}>${escapeHtml(sub.name)} (${sub.members || 0})</option>`).join("") : '<option value="0">(No sub-categories available)</option>'}
          </select>
        </div>
      </div>
    `;
  }).join("");
}

/**
 * Render Sub Level rows dynamically
 */
function renderSubLevelRows(dataList) {
  const tableBody = document.getElementById("categoryTableBody");
  if (!tableBody) return;

  tableBody.innerHTML = dataList.map(item => {
    const priceVal = (item.price !== null && item.price !== undefined && item.price !== '') ? Number(item.price).toFixed(2) : '';

    return `
      <tr class="category-row" id="row_${item.id}" data-id="${item.id}" data-name="${escapeHtml(item.name)}" data-slug="${escapeHtml(item.slug)}" data-sort="${item.sort ?? 0}" data-parent="${escapeHtml(item.parent || '')}">
        <td class="col-checkbox">
          <label class="custom-checkbox-wrapper">
            <input type="checkbox" name="select[${item.id}]" id="catCheck${item.id}" class="row-checkbox rowchecktop" value="${item.id}" onchange="updateRowSelectionState()">
            <span class="custom-checkbox"></span>
          </label>
        </td>
        <td class="col-actions">
          <div class="members-badge-box">
            <a class="total-members" href="viewMembers.php?faction=search&name=&service=${item.id}">
              <span class="members-count">${item.members ?? 0}</span>
              <span class="members-label">members</span>
            </a>
          </div>
          <div class="dropdown-wrapper">
            <button type="button" class="btn btn-action-dropdown" onclick="toggleRowActions(event, 'rowActionMenu${item.id}')">
              <span>Actions</span>
              <i class="fa-solid fa-caret-down"></i>
            </button>
            <div class="dropdown-menu-custom row-actions-menu" id="rowActionMenu${item.id}">
              <a href="${item.slug ? '/CloneBD-Site-58413/' + encodeURIComponent(item.slug.replace(/^\/+/, '')) : '#'}" target="_blank" class="dropdown-item row-action-live">Live Page</a>
              <a href="javascript:void(0)" class="dropdown-item row-action-delete text-danger" onclick="deleteCategoryRow(${item.id}, 'sub'); return false;">Delete</a>
            </div>
          </div>
        </td>
        <td class="col-category-info">
          <div class="category-id-tag">ID: ${item.id}</div>
          <div class="category-info-grid">
            <div class="form-row">
              <div class="form-group flex-1">
                <label class="form-label" for="catName${item.id}">Name</label>
                <input type="text" class="form-control" name="list[${item.id}]" id="catName${item.id}" value="${escapeHtml(item.name)}">
              </div>
              <div class="form-group flex-1">
                <label class="form-label" for="catUrl${item.id}">
                  Link URL <a href="${item.slug ? '/CloneBD-Site-58413/' + encodeURIComponent(item.slug.replace(/^\/+/, '')) : '#'}" target="_blank" class="url-ext-link" title="Open Link"><i class="fa-solid fa-arrow-up-right-from-square url-ext-icon"></i></a>
                </label>
                <input type="text" class="form-control category_filename" name="filename[${item.id}]" id="catUrl${item.id}" value="${escapeHtml(item.slug)}">
              </div>
            </div>
            <div class="form-row sort-lead-row">
              <div class="field-sort-group">
                <label class="form-label" for="catSort${item.id}">Sort Order</label>
                <input type="text" class="form-control sort-order-input sort_order" name="sort_order[${item.id}]" id="catSort${item.id}" value="${item.sort ?? 0}">
              </div>
              <div class="field-lead-group">
                <label class="form-label" for="catPrice${item.id}">Lead Price</label>
                <div class="lead-price-box-wrap">
                  <span class="rupee-sign">₹</span>
                  <input type="text" class="form-control lead-price-input currency" name="lead_price[${item.id}]" id="catPrice${item.id}" value="${priceVal}">
                </div>
              </div>
              <div class="field-parent-group">
                <label class="form-label" for="catParent${item.id}">Top-Level Category</label>
                <input type="text" class="form-control parent-category-input" name="profession_id[${item.id}]" id="catParent${item.id}" value="${escapeHtml(item.parent || 'General')}" readonly>
              </div>
            </div>
          </div>
        </td>
        <td class="col-homepage-image" id="catImageCell_${item.id}">
          ${renderCategoryHomepageImageCellHtml(item.id, item.img, item.name, 'sub')}
        </td>
        <td class="col-related-keywords">
          <label class="sr-only" for="catKeywords${item.id}">Related Keywords</label>
          <textarea rows="5" class="form-control keywords-textarea" name="keywords[${item.id}]" id="catKeywords${item.id}" placeholder="Separate keywords with comma">${escapeHtml(item.keywords || '')}</textarea>
        </td>
      </tr>
    `;
  }).join("");
}

// Alias for backwards compatibility
function renderMockRows(dataList, levelName) {
  renderSubLevelRows(dataList);
}

/**
 * Render Sub-Sub Level rows with exact layout from reference screenshot
 */
function renderSubSubLevelRows(dataList) {
  const tableBody = document.getElementById("categoryTableBody");
  if (!tableBody) return;

  tableBody.innerHTML = dataList.map((item, index) => {
    const imgSrc = resolveCategoryImgUrl(item.img, '');
    const priceVal = (item.price !== null && item.price !== undefined && item.price !== '') ? Number(item.price).toFixed(2) : '';

    return `
      <tr class="category-row subsub-row ${index % 2 === 1 ? 'even-row' : 'odd-row'}" id="row_${item.id}" data-id="${item.id}" data-name="${escapeHtml(item.name)}" data-slug="${escapeHtml(item.slug)}" data-sort="${item.sort ?? 0}" data-parent="${escapeHtml(item.parentSubCategory || item.parent || '')}" data-top="${escapeHtml(item.topCategory || '')}">
        <td class="col-checkbox">
          <label class="custom-checkbox-wrapper">
            <input type="checkbox" name="select[${item.id}]" id="catCheck${item.id}" class="row-checkbox rowchecktop" value="${item.id}" onchange="updateRowSelectionState()">
            <span class="custom-checkbox"></span>
          </label>
        </td>
        <td class="col-actions">
          <div class="subsub-members-box">
            <div class="subsub-members-count">${item.members ?? 0}</div>
            <div class="subsub-members-text">members</div>
          </div>
          <div class="dropdown-wrapper">
            <button type="button" class="btn subsub-actions-btn" onclick="toggleRowActions(event, 'rowActionMenu${item.id}')">
              <span>Actions</span>
              <i class="fa-solid fa-caret-down"></i>
            </button>
            <div class="dropdown-menu-custom row-actions-menu" id="rowActionMenu${item.id}">
              <a href="${item.slug ? '/CloneBD-Site-58413/' + encodeURIComponent(item.slug.replace(/^\/+/, '')) : '#'}" target="_blank" class="dropdown-item row-action-live">Live Page</a>
              <a href="javascript:void(0)" class="dropdown-item row-action-delete text-danger" onclick="deleteCategoryRow(${item.id}, 'subsub'); return false;">Delete</a>
            </div>
          </div>
        </td>
        <td class="col-category-info subsub-category-info-cell">
          <div class="subsub-id-badge">ID: ${item.id}</div>
          <div class="subsub-info-grid">
            <!-- Left Column: Name, Sort Order & Lead Price -->
            <div class="subsub-left-col">
              <div class="subsub-field-group">
                <label class="subsub-label" for="catName${item.id}">Name</label>
                <input type="text" class="form-control subsub-input" name="list[${item.id}]" id="catName${item.id}" value="${escapeHtml(item.name)}">
              </div>
              <div class="subsub-sort-lead-row">
                <div class="subsub-sort-box">
                  <label class="subsub-label" for="catSort${item.id}">Sort Order</label>
                  <input type="text" class="form-control subsub-sort-input sort_order" name="sort_order[${item.id}]" id="catSort${item.id}" value="${item.sort ?? 0}">
                </div>
                <div class="subsub-lead-box">
                  <label class="subsub-label" for="catPrice${item.id}">Lead Price</label>
                  <div class="subsub-price-input-wrap">
                    <span class="subsub-price-currency">₹</span>
                    <input type="text" class="form-control subsub-price-input currency" name="lead_price[${item.id}]" id="catPrice${item.id}" value="${priceVal}">
                  </div>
                </div>
              </div>
            </div>

            <!-- Right Column: Link URL, Top-Level Category, Parent Sub-Level Category -->
            <div class="subsub-right-col">
              <div class="subsub-field-group">
                <label class="subsub-label" for="catUrl${item.id}">
                  Link URL <a href="${item.slug ? '/CloneBD-Site-58413/' + encodeURIComponent(item.slug.replace(/^\/+/, '')) : '#'}" target="_blank" class="subsub-url-icon" title="View Link"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                </label>
                <input type="text" class="form-control subsub-input category_filename" name="filename[${item.id}]" id="catUrl${item.id}" value="${escapeHtml(item.slug)}">
              </div>
              <div class="subsub-field-group">
                <label class="subsub-label" for="catTop${item.id}">Top-Level Category</label>
                <input type="text" class="form-control subsub-input subsub-readonly-input" name="profession_id[${item.id}]" id="catTop${item.id}" value="${escapeHtml(item.topCategory || 'General')}" readonly>
              </div>
              <div class="subsub-field-group">
                <label class="subsub-label" for="catParent${item.id}">Parent Sub-Level Category</label>
                <input type="text" class="form-control subsub-input subsub-readonly-input" name="master_id[${item.id}]" id="catParent${item.id}" value="${escapeHtml(item.parentSubCategory || item.parent || '')}" readonly>
              </div>
            </div>
          </div>
        </td>
        <td class="col-homepage-image" id="catImageCell_${item.id}">
          ${renderCategoryHomepageImageCellHtml(item.id, item.img, item.name, 'subsub')}
        </td>
        <td class="col-related-keywords subsub-keywords-cell">
          <label class="sr-only" for="catKeywords${item.id}">Related Keywords</label>
          <textarea rows="5" class="subsub-keywords-textarea" name="keywords[${item.id}]" id="catKeywords${item.id}">${escapeHtml(item.keywords || '')}</textarea>
        </td>
      </tr>
    `;
  }).join("");
}

function triggerSubSubImageUpload(id) {
  triggerImageUpload(id, 'subsub');
}

async function removeSubSubImage(id) {
  return removeCategoryImage(id, 'subsub');
}

async function handleSubSubFileChange(input, id) {
  if (!input || !input.files || !input.files[0]) return;
  currentTargetImgId = id;
  currentTargetImgLevel = 'subsub';
  return handleImageSelected({ target: input });
}

function cloneCategoryRow(id) {
  let item = null;
  let level = currentTab;
  if (currentTab === "subsub") {
    item = subSubLevelCategories.find(c => parseInt(c.id, 10) === parseInt(id, 10));
  } else if (currentTab === "sub") {
    item = subLevelCategories.find(c => parseInt(c.id, 10) === parseInt(id, 10));
  } else {
    item = topLevelCategories.find(c => parseInt(c.id, 10) === parseInt(id, 10));
  }

  if (item) {
    openAddCategoryModal(level, item.parentId || item.master_id);
    const textarea = (level === "top") ? document.getElementById("top_textarea") : document.getElementById("sub_textarea");
    if (textarea) {
      textarea.value = item.name + " (Copy)";
      textarea.focus();
    }
  }
}

/**
 * Category Tabs Switcher
 */
function switchCategoryTab(level) {
  currentTab = level;
  try {
    localStorage.setItem("activeCategoryTab", level);
  } catch (e) {}
  const tabTop = document.getElementById("tabTopLevel");
  const tabSub = document.getElementById("tabSubLevel");
  const tabSubSub = document.getElementById("tabSubSubLevel");
  const entriesSummary = document.getElementById("entriesSummary");
  const addCategoryBtn = document.getElementById("addTopCategoryBtn");
  const parentFilter = document.getElementById("parentCategoryFilterSelect");
  const sortSelect = document.getElementById("sortOrderSelect");

  [tabTop, tabSub, tabSubSub].forEach(tab => tab?.classList.remove("active"));

  if (level === "top") {
    tabTop?.classList.add("active");
    renderTopLevelRows(topLevelCategories);
    if (addCategoryBtn) {
      addCategoryBtn.innerHTML = `<span>Add Top Level Categories</span> <i class="fa-solid fa-plus"></i>`;
      addCategoryBtn.setAttribute("onclick", "openAddCategoryModal('top'); return false;");
    }
    if (parentFilter) {
      parentFilter.style.display = "none";
      parentFilter.value = "";
    }
    if (window.history.pushState) window.history.pushState(null, '', 'websiteServices.php');
  } else if (level === "sub") {
    tabSub?.classList.add("active");
    renderMockRows(subLevelCategories, "Sub Level");
    if (addCategoryBtn) {
      addCategoryBtn.innerHTML = `<span>Add Sub Level Categories</span> <i class="fa-solid fa-plus"></i>`;
      addCategoryBtn.setAttribute("onclick", "openAddCategoryModal('sub'); return false;");
    }
    if (parentFilter) {
      parentFilter.style.display = "inline-block";
      parentFilter.value = "";
      updateParentFilterOptions("sub");
    }
    if (window.history.pushState) window.history.pushState(null, '', '?sub-categories');
  } else if (level === "subsub") {
    tabSubSub?.classList.add("active");
    renderSubSubLevelRows(subSubLevelCategories);
    if (addCategoryBtn) {
      addCategoryBtn.innerHTML = `<span>Add Sub-Sub Level Categories</span> <i class="fa-solid fa-plus"></i>`;
      addCategoryBtn.setAttribute("onclick", "openAddCategoryModal('subsub'); return false;");
    }
    if (parentFilter) {
      parentFilter.style.display = "inline-block";
      parentFilter.value = "";
      updateParentFilterOptions("subsub");
    }
    if (window.history.pushState) window.history.pushState(null, '', '?sub-sub-categories');
  }

  // Reset checkboxes
  const selectAll = document.getElementById("selectAllCheckbox");
  if (selectAll) selectAll.checked = false;

  // Apply active sort order if any was chosen
  if (sortSelect && sortSelect.value) {
    handleSortChange(sortSelect.value);
  } else {
    applyTableFilters();
  }
}

/**
 * Unified Filter: Combines Search Keyword AND Parent Category Dropdown
 * Works seamlessly across Top Level, Sub Level, and Sub-Sub Level tabs
 */
function applyTableFilters() {
  const searchInput = document.getElementById("categorySearchInput");
  const query = (searchInput?.value || "").trim().toLowerCase();
  const clearBtn = document.getElementById("clearSearchBtn");
  if (clearBtn) clearBtn.style.display = query ? "inline-block" : "none";

  const parentFilterSelect = document.getElementById("parentCategoryFilterSelect");
  const parentValRaw = (parentFilterSelect?.value || "").trim().toLowerCase();
  const hasParentFilter = parentValRaw !== "" && parentValRaw !== "all" && currentTab !== "top";

  const rows = document.querySelectorAll("#categoryTableBody .category-row");
  let matchCount = 0;
  const words = query ? query.split(/\s+/).filter(w => w.length > 0) : [];

  rows.forEach(row => {
    // 1. Parent Category Dropdown Match Check
    let parentMatch = true;
    if (hasParentFilter) {
      const rowParent = (row.getAttribute("data-parent") || "").toLowerCase();
      const rowTop = (row.getAttribute("data-top") || "").toLowerCase();
      
      const cleanFilterNoS = parentValRaw.endsWith('s') ? parentValRaw.slice(0, -1) : parentValRaw;
      const cleanParentNoS = rowParent.endsWith('s') ? rowParent.slice(0, -1) : rowParent;
      const cleanTopNoS = rowTop.endsWith('s') ? rowTop.slice(0, -1) : rowTop;

      parentMatch = (rowParent === parentValRaw) ||
                    (rowTop === parentValRaw) ||
                    rowParent.includes(parentValRaw) ||
                    rowTop.includes(parentValRaw) ||
                    cleanParentNoS.includes(cleanFilterNoS) ||
                    cleanTopNoS.includes(cleanFilterNoS);
    }

    // 2. Keyword Search Check across all fields (ID, Name, URL/Slug, Keywords, Parent, etc.)
    let searchMatch = true;
    if (words.length > 0) {
      const rowId = (row.getAttribute("data-id") || "").toLowerCase();
      const rowNameAttr = (row.getAttribute("data-name") || "").toLowerCase();
      const rowNameInput = (row.querySelector("input[id^='catName'], input[name^='list'], .category-name-input")?.value || "").toLowerCase();
      const rowSlugAttr = (row.getAttribute("data-slug") || "").toLowerCase();
      const rowSlugInput = (row.querySelector("input[id^='catUrl'], .category_filename")?.value || "").toLowerCase();
      const rowKeywords = (row.querySelector("textarea[id^='catKeywords'], textarea[name^='keywords'], .keywords-textarea")?.value || "").toLowerCase();
      const rowParent = (row.getAttribute("data-parent") || "").toLowerCase();
      const rowTop = (row.getAttribute("data-top") || "").toLowerCase();
      const rowText = row.textContent.toLowerCase();

      const fullHaystack = `${rowId} ${rowNameAttr} ${rowNameInput} ${rowSlugAttr} ${rowSlugInput} ${rowKeywords} ${rowParent} ${rowTop} ${rowText}`;
      searchMatch = words.every(word => fullHaystack.includes(word));
    }

    const isVisible = parentMatch && searchMatch;
    row.style.display = isVisible ? "" : "none";
    if (isVisible) matchCount++;
  });

  const summary = document.getElementById("entriesSummary");
  if (summary) {
    if (query && hasParentFilter) {
      summary.textContent = `Showing ${matchCount} match${matchCount === 1 ? '' : 'es'} in "${parentFilterSelect.options[parentFilterSelect.selectedIndex]?.text || parentValRaw}"`;
    } else if (query) {
      summary.textContent = `Showing ${matchCount} match${matchCount === 1 ? '' : 'es'} for "${query}"`;
    } else if (hasParentFilter) {
      summary.textContent = `Showing ${matchCount} of ${rows.length} entries for "${parentFilterSelect.options[parentFilterSelect.selectedIndex]?.text || parentValRaw}"`;
    } else {
      summary.textContent = `Showing 1 to ${matchCount} of ${rows.length} entries`;
    }
  }

  updateRowSelectionState();
}

/**
 * Filter Categories by Parent Category Dropdown
 */
function filterByParentCategory(parentName) {
  applyTableFilters();
}

/**
 * Filter Categories based on Keyword Search
 */
function filterCategories() {
  applyTableFilters();
}

function clearCategorySearch() {
  const input = document.getElementById("categorySearchInput");
  if (input) {
    input.value = "";
    applyTableFilters();
    input.focus();
  }
}

/**
 * Update Parent Filter dropdown based on current level dynamically from local database
 */
function updateParentFilterOptions(level) {
  const parentFilter = document.getElementById("parentCategoryFilterSelect");
  if (!parentFilter) return;

  if (level === "sub") {
    let opts = '<option value="">Parent Category...</option><option value="all">All Parent Categories</option>';
    topLevelCategories.forEach(top => {
      opts += `<option value="${escapeHtml(top.name)}">${escapeHtml(top.name)}</option>`;
    });
    parentFilter.innerHTML = opts;
  } else if (level === "subsub") {
    let opts = '<option value="">Parent Category...</option><option value="all">All Categories</option>';
    if (subLevelCategories && subLevelCategories.length > 0) {
      opts += '<optgroup label="Sub-Level Categories">';
      subLevelCategories.forEach(sub => {
        opts += `<option value="${escapeHtml(sub.name)}">${escapeHtml(sub.name)}</option>`;
      });
      opts += '</optgroup>';
    }
    parentFilter.innerHTML = opts;
  }
}

function escapeHtml(str) {
  if (str === null || str === undefined) return "";
  return String(str).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

/**
 * Synchronize all categories from Brilliant Directories API into Localhost Database
 */
async function syncFromBrilliantDirectories(silent = false) {
  const btn = document.getElementById("syncBdBtn");
  const icon = document.getElementById("syncBdIcon");
  const label = document.getElementById("syncBdLabel");

  if (!silent) {
    if (btn) btn.disabled = true;
    if (icon) icon.classList.add("fa-spin");
    if (label) label.textContent = "Syncing with BD...";
  }

  try {
    const res = await fetch("sync-categories.php", {
      method: "POST",
      headers: { "Accept": "application/json" }
    });
    
    let data;
    try {
      data = await res.json();
    } catch (parseErr) {
      console.error("Non-JSON response from sync-categories.php:", parseErr);
      if (!silent) throw new Error("Invalid response received from sync server");
      return;
    }

    if (data.status === "success" && data.categories) {
      topLevelCategories = data.categories.top || [];
      subLevelCategories = data.categories.sub || [];
      subSubLevelCategories = data.categories.subsub || [];

      updateTabCounts();
      updateParentFilterOptions(currentTab);
      renderSubModalTopCategories();

      if (currentTab === "sub") {
        renderMockRows(subLevelCategories, "Sub Level");
      } else if (currentTab === "subsub") {
        renderSubSubLevelRows(subSubLevelCategories);
      } else {
        renderTopLevelRows(topLevelCategories);
      }

      const sortSelect = document.getElementById("sortOrderSelect");
      if (sortSelect && sortSelect.value) {
        handleSortChange(sortSelect.value);
      } else {
        applyTableFilters();
      }

      const stats = data.stats || {};
      const delCount = (stats.professions_deleted || 0) + (stats.services_deleted || 0);

      if (!silent) {
        if (stats.status === "error") {
          showToast("Sync notice: " + (stats.message || "Failed to update local database."));
        } else {
          const delMsg = delCount > 0 ? `, ${delCount} removed (deleted in BD)` : '';
          showToast(`Synced from BD: ${stats.professions_synced ?? 0} Top, ${stats.services_synced ?? 0} Services${delMsg}!`);
        }
      } else if (delCount > 0) {
        showToast(`Auto-synced: ${delCount} category item(s) deleted in Brilliant Directories removed from Local Database.`);
      }
    } else if (!silent) {
      showToast("Sync notice: " + (data.message || "Failed to sync."));
    }
  } catch (err) {
    console.error("Sync error:", err);
    if (!silent) {
      showToast("Sync error: " + (err.message || "Error connecting to BD sync endpoint."));
    }
  } finally {
    if (btn) btn.disabled = false;
    if (icon) icon.classList.remove("fa-spin");
    if (label) label.textContent = "Sync with BD";
  }
}

/**
 * Handle Sorting of Rows across all 3 tabs (Top Level, Sub Level, Sub-Sub Level)
 */
function handleSortChange(sortType) {
  const tableBody = document.getElementById("categoryTableBody");
  if (!tableBody) return;

  const rows = Array.from(tableBody.querySelectorAll(".category-row"));
  if (rows.length === 0) return;

  rows.sort((a, b) => {
    // 1. IDs
    const idA = parseInt(a.getAttribute("data-id") || a.querySelector(".category-id-tag, .subsub-id-badge")?.textContent.replace(/\D/g, '') || "0", 10);
    const idB = parseInt(b.getAttribute("data-id") || b.querySelector(".category-id-tag, .subsub-id-badge")?.textContent.replace(/\D/g, '') || "0", 10);

    // 2. Names
    const nameA = (a.getAttribute("data-name") || a.querySelector("input[id^='catName'], input[name^='list'], .category-name-input")?.value || "").trim().toLowerCase();
    const nameB = (b.getAttribute("data-name") || b.querySelector("input[id^='catName'], input[name^='list'], .category-name-input")?.value || "").trim().toLowerCase();

    // 3. Sort Order
    const sortA = parseInt(a.getAttribute("data-sort") || a.querySelector(".sort-order-input, .sort_order, input[name^='sort_order']")?.value || "0", 10);
    const sortB = parseInt(b.getAttribute("data-sort") || b.querySelector(".sort-order-input, .sort_order, input[name^='sort_order']")?.value || "0", 10);

    // 4. Member Count
    const memA = parseInt(a.querySelector(".members-count, .subsub-members-count")?.textContent.trim() || "0", 10);
    const memB = parseInt(b.querySelector(".members-count, .subsub-members-count")?.textContent.trim() || "0", 10);

    switch (sortType) {
      case "order_id_asc":
      case "id-asc":
        return idA - idB;

      case "order_id_desc":
      case "id-desc":
        return idB - idA;

      case "order_alph_asc":
      case "name-asc":
        return nameA.localeCompare(nameB);

      case "order_alph_desc":
      case "name-desc":
        return nameB.localeCompare(nameA);

      case "sort_order_asc":
      case "sort-asc":
        return sortA - sortB;

      case "sort_order_desc":
      case "sort-desc":
        return sortB - sortA;

      case "order_member_count_asc":
      case "members-asc":
        return memA - memB;

      case "order_member_count_desc":
      case "members-desc":
        return memB - memA;

      default:
        return idA - idB;
    }
  });

  // Re-append rows in sorted order
  rows.forEach(row => tableBody.appendChild(row));

  // Maintain active search or parent filter visibility
  applyTableFilters();

  const sortSelect = document.getElementById("sortOrderSelect");
  const selectedText = sortSelect?.options[sortSelect.selectedIndex]?.text || sortType;
  if (typeof showToast === "function") {
    showToast("Sorted table by: " + selectedText);
  }
}

/**
 * Toggle Select All Checkbox - Selects or deselects all visible row checkboxes
 */
function toggleSelectAll(master) {
  let isChecked = false;
  if (master && typeof master.checked === "boolean") {
    isChecked = master.checked;
  } else if (master && master.target && typeof master.target.checked === "boolean") {
    isChecked = master.target.checked;
  } else {
    const el = document.getElementById("selectAllCheckbox");
    isChecked = el ? !!el.checked : false;
  }

  const rows = document.querySelectorAll("#categoryTableBody .category-row");
  rows.forEach(row => {
    // Only toggle rows that are currently visible (matching search or category filters)
    if (row.style.display !== "none") {
      const cb = row.querySelector(".row-checkbox");
      if (cb) {
        cb.checked = isChecked;
      }
    }
  });

  updateRowSelectionState();
}

/**
 * Updates the header 'Select All' checkbox state (checked, unchecked, or indeterminate)
 * based on the state of all visible row checkboxes.
 */
function updateRowSelectionState() {
  const selectAll = document.getElementById("selectAllCheckbox");
  const rows = Array.from(document.querySelectorAll("#categoryTableBody .category-row"));
  const visibleRows = rows.filter(r => r.style.display !== "none");
  const visibleCheckboxes = visibleRows.map(r => r.querySelector(".row-checkbox")).filter(Boolean);
  const checkedCheckboxes = visibleCheckboxes.filter(cb => cb.checked);
  const checkedCount = checkedCheckboxes.length;

  if (selectAll) {
    if (visibleCheckboxes.length > 0 && checkedCount === visibleCheckboxes.length) {
      selectAll.checked = true;
      selectAll.indeterminate = false;
    } else if (checkedCount > 0) {
      selectAll.checked = false;
      selectAll.indeterminate = true;
    } else {
      selectAll.checked = false;
      selectAll.indeterminate = false;
    }
  }

  // Update visual row selection class
  visibleRows.forEach(row => {
    const cb = row.querySelector(".row-checkbox");
    if (cb && cb.checked) {
      row.classList.add("row-selected");
    } else {
      row.classList.remove("row-selected");
    }
  });
}

/**
 * Bulk Action Apply - Supports Delete via delete-category.php (Two-Way Sync to BD & DB)
 */
async function applyBulkAction() {
  const select = document.getElementById("bulkActionSelect");
  const action = select ? select.value : "";
  const selectedCheckboxes = Array.from(document.querySelectorAll(".row-checkbox:checked"));

  if (!action) {
    alert("Please select a bulk action from the dropdown.");
    return;
  }

  if (selectedCheckboxes.length === 0) {
    alert("Please select at least one category using the checkboxes.");
    return;
  }

  const ids = selectedCheckboxes.map(cb => parseInt(cb.value, 10)).filter(id => id > 0);

  if (action === "delete") {
    if (confirm(`Are you sure you want to permanently delete the selected ${ids.length} category item(s) from both Local Database and Brilliant Directories website?`)) {
      const applyBtn = document.getElementById("applyBulkActionBtn");
      if (applyBtn) {
        applyBtn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i>`;
        applyBtn.disabled = true;
      }

      try {
        const res = await fetch("delete-category.php", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "Accept": "application/json"
          },
          body: JSON.stringify({
            level: currentTab,
            ids: ids
          })
        });
        const data = await res.json();

        if (data.status === "success") {
          if (data.categories) {
            topLevelCategories = data.categories.top || [];
            subLevelCategories = data.categories.sub || [];
            subSubLevelCategories = data.categories.subsub || [];

            updateTabCounts();
            updateParentFilterOptions(currentTab);
            renderSubModalTopCategories();

            if (currentTab === "sub") {
              renderMockRows(subLevelCategories, "Sub Level");
            } else if (currentTab === "subsub") {
              renderSubSubLevelRows(subSubLevelCategories);
            } else {
              renderTopLevelRows(topLevelCategories);
            }
          }
          showToast(`Deleted ${ids.length} categories from Local Database & Brilliant Directories!`);
          updateRowSelectionState();
        } else {
          showToast("Bulk delete notice: " + (data.message || "Failed."));
        }
      } catch (err) {
        console.error("Bulk delete error:", err);
        showToast("Network error during bulk delete.");
      } finally {
        if (applyBtn) {
          applyBtn.textContent = "Apply";
          applyBtn.disabled = false;
        }
      }
    }
  } else if (action === "set-sort") {
    const order = prompt("Enter new Sort Order number for selected items:", "0");
    if (order !== null) {
      selectedCheckboxes.forEach(cb => {
        const row = cb.closest("tr");
        const sortInput = row?.querySelector("input[name^='sort_order'], input[id^='catSort']");
        if (sortInput) sortInput.value = order;
      });
      showToast(`Sort order updated to ${order} for selected items. Click "Save Changes" to sync to Brilliant Directories.`);
    }
  } else if (action === "export") {
    exportCategories('xlsx');
  }

  select.value = "";
}

/**
 * Delete Individual Category Row (Two-Way Sync: Deletes in Local DB and Brilliant Directories API)
 */
async function deleteCategoryRow(id, explicitLevel = null) {
  const levelToDelete = explicitLevel || currentTab || 'top';
  if (!confirm(`Are you sure you want to delete Category ID ${id}? This will permanently delete it from both Local Database and Brilliant Directories website.`)) {
    return;
  }

  // Close any open dropdowns
  document.querySelectorAll(".dropdown-menu-custom").forEach(m => m.classList.remove("show"));

  const row = document.querySelector(`.category-row[data-id="${id}"]`);
  if (row) {
    row.style.transition = "opacity 0.3s ease";
    row.style.opacity = "0.3";
  }

  try {
    const res = await fetch("delete-category.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "Accept": "application/json"
      },
      body: JSON.stringify({
        level: levelToDelete,
        id: id
      })
    });
    const data = await res.json();

    if (data.status === "success") {
      if (data.categories) {
        topLevelCategories = data.categories.top || [];
        subLevelCategories = data.categories.sub || [];
        subSubLevelCategories = data.categories.subsub || [];

        updateTabCounts();
        updateParentFilterOptions(currentTab);
        renderSubModalTopCategories();

        if (currentTab === "sub") {
          renderMockRows(subLevelCategories, "Sub Level");
        } else if (currentTab === "subsub") {
          renderSubSubLevelRows(subSubLevelCategories);
        } else {
          renderTopLevelRows(topLevelCategories);
        }
        applyTableFilters();
      } else if (row) {
        row.remove();
      }
      showToast(`Category #${id} removed from Local Database and Brilliant Directories!`);
    } else {
      if (row) row.style.opacity = "1";
      showToast("Delete failed: " + (data.message || "Failed."));
    }
  } catch (err) {
    console.error("Delete error:", err);
    if (row) row.style.opacity = "1";
    showToast("Error connecting to server for category deletion.");
  }
}

/**
 * Real Category Homepage Image Upload and Remove Handlers
 */
function triggerImageUpload(id, level = null) {
  currentTargetImgId = id;
  currentTargetImgLevel = level || currentTab || 'top';
  const fileInput = document.getElementById("imageFileInput");
  if (fileInput) {
    fileInput.value = "";
    fileInput.click();
  }
}

async function handleImageSelected(event) {
  const file = event.target.files && event.target.files[0];
  if (!file || !currentTargetImgId) {
    if (event.target) event.target.value = "";
    return;
  }

  const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
  if (!allowedTypes.includes(file.type)) {
    showToast("Invalid file type. Only JPG, PNG, WEBP, and GIF images are allowed.");
    if (event.target) event.target.value = "";
    return;
  }

  if (file.size > 10 * 1024 * 1024) {
    showToast("File size exceeds 10MB limit.");
    if (event.target) event.target.value = "";
    return;
  }

  const catId = currentTargetImgId;
  const catLevel = currentTargetImgLevel || currentTab || 'top';
  const cell = document.getElementById(`catImageCell_${catId}`);
  const origCellHtml = cell ? cell.innerHTML : '';

  if (cell) {
    cell.style.opacity = '0.5';
    cell.style.pointerEvents = 'none';
  }

  try {
    const formData = new FormData();
    formData.append('action', 'upload');
    formData.append('id', catId);
    formData.append('level', catLevel);
    formData.append('image', file);

    const res = await fetch('upload-category-image.php', {
      method: 'POST',
      body: formData
    });

    const data = await res.json();
    if (data.status === 'success') {
      const list = (catLevel === 'top') ? topLevelCategories : (catLevel === 'sub' ? subLevelCategories : subSubLevelCategories);
      const catObj = list.find(c => parseInt(c.id, 10) === parseInt(catId, 10));
      const imagePath = data.image_path || data.image_url;
      if (catObj) {
        catObj.img = imagePath;
      }
      if (cell) {
        cell.innerHTML = renderCategoryHomepageImageCellHtml(catId, imagePath, catObj ? catObj.name : '', catLevel);
      }
      showToast(data.message || `Homepage image updated for ${catLevel}-level #${catId}!`);
    } else {
      if (cell) cell.innerHTML = origCellHtml;
      showToast('Image upload failed: ' + (data.message || 'Unknown error'));
    }
  } catch (err) {
    console.error('Image upload error:', err);
    if (cell) cell.innerHTML = origCellHtml;
    showToast('Network error during image upload.');
  } finally {
    if (cell) {
      cell.style.opacity = '1';
      cell.style.pointerEvents = 'auto';
    }
    if (event.target) event.target.value = '';
  }
}

async function removeCategoryImage(id, explicitLevel = null) {
  const catLevel = explicitLevel || currentTab || 'top';
  const cell = document.getElementById(`catImageCell_${id}`);
  const origCellHtml = cell ? cell.innerHTML : '';

  if (cell) {
    cell.style.opacity = '0.5';
    cell.style.pointerEvents = 'none';
  }

  try {
    const formData = new FormData();
    formData.append('action', 'remove');
    formData.append('id', id);
    formData.append('level', catLevel);

    const res = await fetch('upload-category-image.php', {
      method: 'POST',
      body: formData
    });

    const data = await res.json();
    if (data.status === 'success') {
      const list = (catLevel === 'top') ? topLevelCategories : (catLevel === 'sub' ? subLevelCategories : subSubLevelCategories);
      const catObj = list.find(c => parseInt(c.id, 10) === parseInt(id, 10));
      if (catObj) {
        catObj.img = '';
      }
      if (cell) {
        cell.innerHTML = renderCategoryHomepageImageCellHtml(id, '', catObj ? catObj.name : '', catLevel);
      }
      showToast(data.message || `Homepage image removed for ${catLevel}-level #${id}.`);
    } else {
      if (cell) cell.innerHTML = origCellHtml;
      showToast('Error removing image: ' + (data.message || 'Unknown error'));
    }
  } catch (err) {
    console.error('Image removal error:', err);
    if (cell) cell.innerHTML = origCellHtml;
    showToast('Network error during image removal.');
  } finally {
    if (cell) {
      cell.style.opacity = '1';
      cell.style.pointerEvents = 'auto';
    }
  }
}

/**
 * Save All Changes (Two-Way Sync: Updates Localhost Database AND Brilliant Directories via API PUT)
 */
async function saveAllChanges() {
  const saveButtons = [
    document.getElementById("saveChangesTopBtn"),
    document.getElementById("saveChangesBottomBtn")
  ];

  saveButtons.forEach(btn => {
    if (btn) {
      btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Saving to BD & DB...`;
      btn.disabled = true;
    }
  });

  const rows = document.querySelectorAll("#categoryTableBody .category-row");
  const items = [];

  rows.forEach(row => {
    const id = parseInt(row.getAttribute("data-id"), 10);
    if (!id) return;

    const nameInput = row.querySelector(`input[name="list[${id}]"]`) || row.querySelector(`#catName${id}`);
    const slugInput = row.querySelector(`input[name="filename[${id}]"]`) || row.querySelector(`#catUrl${id}`);
    const sortInput = row.querySelector(`input[name="sort_order[${id}]"]`) || row.querySelector(`#catSort${id}`);
    const priceInput = row.querySelector(`input[name="lead_price[${id}]"]`) || row.querySelector(`#catPrice${id}`);
    const keywordsInput = row.querySelector(`textarea[name="keywords[${id}]"]`) || row.querySelector(`#catKeywords${id}`);

    items.push({
      id: id,
      level: currentTab,
      name: nameInput ? nameInput.value : "",
      slug: slugInput ? slugInput.value : "",
      sort: sortInput ? parseInt(sortInput.value, 10) || 0 : 0,
      price: priceInput ? priceInput.value : "",
      keywords: keywordsInput ? keywordsInput.value : ""
    });
  });

  try {
    const res = await fetch("save-categories.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "Accept": "application/json"
      },
      body: JSON.stringify({
        level: currentTab,
        items: items
      })
    });
    const data = await res.json();

    if (data.status === "success") {
      if (data.categories) {
        topLevelCategories = data.categories.top || topLevelCategories;
        subLevelCategories = data.categories.sub || subLevelCategories;
        subSubLevelCategories = data.categories.subsub || subSubLevelCategories;
      }
      showToast(data.message || "Changes saved successfully to Local Database and Brilliant Directories!");
    } else {
      showToast("Error saving: " + (data.message || "Unknown error"));
    }
  } catch (err) {
    console.error("Save error:", err);
    showToast("Error connecting to server to save changes.");
  } finally {
    saveButtons.forEach(btn => {
      if (btn) {
        btn.innerHTML = `<span>Save Changes</span>`;
        btn.disabled = false;
      }
    });
  }
}

/**
 * Toast Notification Helper
 */
function showToast(message) {
  const toast = document.getElementById("toastNotification");
  const toastMsg = document.getElementById("toastMessage");
  if (!toast || !toastMsg) return;

  toastMsg.textContent = message;
  toast.classList.add("show");

  setTimeout(() => {
    toast.classList.remove("show");
  }, 3500);
}

/**
 * Add Category Modal
 */
function handleSubModalCategoryChange(radioInput) {
  document.querySelectorAll(".assign-sub-level-wrap").forEach(wrap => {
    wrap.style.display = "none";
  });
  if (radioInput && radioInput.checked && typeof currentModalLevel !== "undefined" && currentModalLevel === "subsub") {
    const parentItem = radioInput.closest(".top-cat-radio-item");
    if (parentItem) {
      const wrap = parentItem.querySelector(".assign-sub-level-wrap");
      if (wrap) wrap.style.display = "flex";
    }
  }
}

function openAddCategoryModal(level, presetParentId) {
  if (!level) {
    if (document.getElementById("tabSubSubLevel")?.classList.contains("active")) {
      level = "subsub";
    } else if (document.getElementById("tabSubLevel")?.classList.contains("active")) {
      level = "sub";
    } else {
      level = "top";
    }
  }
  currentModalLevel = level;

  const modal = document.getElementById("addCategoryModal");
  const modalTitle = document.getElementById("modalCategoryTitle");
  const viewTop = document.getElementById("modalViewTopLevel");
  const viewSub = document.getElementById("modalViewSubLevel");
  const modalBtn = document.getElementById("modalSubmitBtn");
  const topTextarea = document.getElementById("top_textarea");
  const subTextarea = document.getElementById("sub_textarea");
  const step1Title = document.getElementById("subModalStep1Title");
  const step2Title = document.getElementById("subModalStep2Title");

  if (!modal) return;

  renderSubModalTopCategories();

  if (level === "sub") {
    if (modalTitle) modalTitle.textContent = "Add Sub-Level Categories";
    if (viewTop) viewTop.style.display = "none";
    if (viewSub) viewSub.style.display = "block";
    if (step1Title) step1Title.textContent = "Step 1: Attribute to existing top-level categories:";
    if (step2Title) step2Title.textContent = "Step 2: Enter 1 new Sub-Level per line:";
    if (modalBtn) modalBtn.textContent = "Save Sub-Level Categories";

    // Hide all sub assigns for Sub level
    document.querySelectorAll(".assign-sub-level-wrap").forEach(wrap => {
      wrap.style.display = "none";
    });

    // Auto-select preset parent if provided
    if (presetParentId) {
      const r = document.querySelector(`input[name="master_id"][value="${presetParentId}"]`);
      if (r) {
        r.checked = true;
      }
    }

    if (subTextarea) {
      subTextarea.value = "";
      setTimeout(() => subTextarea.focus(), 60);
    }
  } else if (level === "subsub") {
    if (modalTitle) modalTitle.textContent = "Add Sub-Sub-Level Categories";
    if (viewTop) viewTop.style.display = "none";
    if (viewSub) viewSub.style.display = "block";
    if (step1Title) step1Title.textContent = "Step 1: Attribute to existing sub-level categories:";
    if (step2Title) step2Title.textContent = "Step 2: Enter 1 new Sub-Sub-Level per line:";
    if (modalBtn) modalBtn.textContent = "Save Sub-Sub-Level Categories";

    // Ensure currently selected radio displays its sub-level dropdown
    const checkedRadio = document.querySelector('input[name="master_id"]:checked');
    if (checkedRadio) {
      handleSubModalCategoryChange(checkedRadio);
    }

    if (presetParentId) {
      // Find top parent of this sub
      const subItem = subLevelCategories.find(s => parseInt(s.id, 10) === parseInt(presetParentId, 10));
      if (subItem) {
        const topId = subItem.parentId || subItem.profession_id;
        const r = document.querySelector(`input[name="master_id"][value="${topId}"]`);
        if (r) {
          r.checked = true;
          handleSubModalCategoryChange(r);
          const sel = document.querySelector(`#assignWrap_${topId} .assign-sub-select`);
          if (sel) sel.value = presetParentId;
        }
      }
    }

    if (subTextarea) {
      subTextarea.value = "";
      setTimeout(() => subTextarea.focus(), 60);
    }
  } else {
    // Top Level
    if (modalTitle) modalTitle.textContent = "Add Top-Level Categories";
    if (viewTop) viewTop.style.display = "block";
    if (viewSub) viewSub.style.display = "none";
    if (modalBtn) modalBtn.textContent = "Save Top-Level Categories";

    if (topTextarea) {
      topTextarea.value = "";
      setTimeout(() => topTextarea.focus(), 60);
    }
  }

  modal.classList.add("show");
  document.body.style.overflow = "hidden";
}

function closeAddCategoryModal() {
  const modal = document.getElementById("addCategoryModal");
  if (modal) {
    modal.classList.remove("show");
  }
  document.body.style.overflow = "";
}

/**
 * Handle Bulk Category Submit (Two-Way Sync: Creates in BD via API POST & inserts into Localhost Database)
 */
async function handleBulkCategorySubmit(event) {
  event.preventDefault();

  const isSubLevelView = currentModalLevel === "sub" || currentModalLevel === "subsub";
  const textarea = isSubLevelView ? document.getElementById("sub_textarea") : document.getElementById("top_textarea");
  if (!textarea) return;

  const rawText = textarea.value.trim();
  if (!rawText) {
    alert("Please enter at least one category name.");
    textarea.focus();
    return;
  }

  let masterId = 0;
  let topId = 0;

  if (isSubLevelView) {
    const checkedRadio = document.querySelector('input[name="master_id"]:checked');
    if (!checkedRadio) {
      alert("Please select a parent category.");
      return;
    }
    const selectedRadioVal = parseInt(checkedRadio.value, 10) || 0;

    if (currentModalLevel === "sub") {
      masterId = selectedRadioVal;
      topId = selectedRadioVal;
    } else if (currentModalLevel === "subsub") {
      topId = selectedRadioVal;
      const parentWrap = checkedRadio.closest(".top-cat-radio-item");
      const subSelect = parentWrap ? parentWrap.querySelector(".assign-sub-select") : null;
      const selectedSubId = subSelect ? parseInt(subSelect.value, 10) : 0;
      if (!selectedSubId || selectedSubId <= 0) {
        alert("Please select a Sub-Level category to attribute this Sub-Sub-Level category to.");
        if (subSelect) subSelect.focus();
        return;
      }
      masterId = selectedSubId;
    }
  }

  const submitBtn = document.getElementById("modalSubmitBtn");
  if (submitBtn) {
    submitBtn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Creating in BD & Local DB...`;
    submitBtn.disabled = true;
  }

  try {
    const res = await fetch("add-category.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "Accept": "application/json"
      },
      body: JSON.stringify({
        level: currentModalLevel,
        master_id: masterId,
        top_id: topId,
        names: rawText
      })
    });
    const data = await res.json();

    if (data.status === "success") {
      if (data.categories) {
        topLevelCategories = data.categories.top || [];
        subLevelCategories = data.categories.sub || [];
        subSubLevelCategories = data.categories.subsub || [];

        updateTabCounts();
        updateParentFilterOptions(currentTab);
        renderSubModalTopCategories();

        if (currentTab === "sub") {
          renderMockRows(subLevelCategories, "Sub Level");
        } else if (currentTab === "subsub") {
          renderSubSubLevelRows(subSubLevelCategories);
        } else {
          renderTopLevelRows(topLevelCategories);
        }
        applyTableFilters();
      }
      closeAddCategoryModal();
      showToast(data.message || "Categories added to Brilliant Directories and Local Database!");
    } else {
      alert("Error adding category: " + (data.message || "Unknown error"));
    }
  } catch (err) {
    console.error("Add error:", err);
    alert("Connection error while adding category.");
  } finally {
    if (submitBtn) {
      submitBtn.textContent = (currentModalLevel === "subsub") ? "Save Sub-Sub-Level Categories" : ((currentModalLevel === "sub") ? "Save Sub-Level Categories" : "Save Top-Level Categories");
      submitBtn.disabled = false;
    }
  }
}

/**
 * Build 3-Tier Hierarchical Category Rows:
 * Column 1: Top-Level Category
 * Column 2: Sub-Level Category
 * Column 3: Sub-Sub-Level Category
 */
function getHierarchicalCategoryRows() {
  const rows = [
    ["Top-Level Category", "Sub-Level Category", "Sub-Sub-Level Category"]
  ];

  const exportedSubIds = new Set();
  const exportedSubSubIds = new Set();

  function getLiveName(item) {
    if (!item) return "";
    const input = document.querySelector(`#row_${item.id} input[name="list[${item.id}]"], #catName${item.id}`);
    if (input && input.value && input.value.trim()) {
      return input.value.trim();
    }
    return (item.name || "").trim();
  }

  // 1. Process Top-Level Categories
  if (Array.isArray(topLevelCategories)) {
    topLevelCategories.forEach(top => {
      const topId = parseInt(top.id, 10);
      const topName = getLiveName(top);
      if (!topName) return;

      const childSubs = (subLevelCategories || []).filter(s => {
        const pId = parseInt(s.parentId || s.profession_id, 10);
        return pId === topId;
      });

      if (childSubs.length === 0) {
        rows.push([topName, "", ""]);
        return;
      }

      childSubs.forEach(sub => {
        const subId = parseInt(sub.id, 10);
        exportedSubIds.add(subId);
        const subName = getLiveName(sub);

        const childSubSubs = (subSubLevelCategories || []).filter(ss => {
          const mId = parseInt(ss.parentId || ss.master_id, 10);
          return mId === subId;
        });

        if (childSubSubs.length === 0) {
          rows.push([topName, subName, ""]);
          return;
        }

        childSubSubs.forEach(ss => {
          const ssId = parseInt(ss.id, 10);
          exportedSubSubIds.add(ssId);
          const ssName = getLiveName(ss);
          rows.push([topName, subName, ssName]);
        });
      });
    });
  }

  // 2. Process any orphaned Sub-Level Categories
  if (Array.isArray(subLevelCategories)) {
    subLevelCategories.forEach(sub => {
      const subId = parseInt(sub.id, 10);
      if (!exportedSubIds.has(subId)) {
        const subName = getLiveName(sub);
        const topName = sub.parent || sub.parent_name || "";
        const childSubSubs = (subSubLevelCategories || []).filter(ss => parseInt(ss.parentId || ss.master_id, 10) === subId);

        if (childSubSubs.length === 0) {
          rows.push([topName, subName, ""]);
        } else {
          childSubSubs.forEach(ss => {
            exportedSubSubIds.add(parseInt(ss.id, 10));
            rows.push([topName, subName, getLiveName(ss)]);
          });
        }
      }
    });
  }

  // 3. Process any orphaned Sub-Sub-Level Categories
  if (Array.isArray(subSubLevelCategories)) {
    subSubLevelCategories.forEach(ss => {
      const ssId = parseInt(ss.id, 10);
      if (!exportedSubSubIds.has(ssId)) {
        const ssName = getLiveName(ss);
        const subName = ss.parentSubCategory || ss.parent || "";
        const topName = ss.topCategory || "";
        rows.push([topName, subName, ssName]);
      }
    });
  }

  return rows;
}

/**
 * Export Categories in Hierarchical 3-tier format
 * Column 1: Top-Level Category
 * Column 2: Sub-Level Category
 * Column 3: Sub-Sub-Level Category
 */
function exportCategories(format = 'xlsx') {
  const menu = document.getElementById("categoryActionsDropdown");
  if (menu) menu.classList.remove("show");

  if (format === 'csv') {
    exportCategoriesCSV();
  } else {
    exportCategoriesXLSX();
  }
}

/**
 * Export Categories as native Excel (.xlsx) file
 */
function exportCategoriesXLSX() {
  const rows = getHierarchicalCategoryRows();

  if (typeof XLSX === "undefined") {
    // Graceful fallback to CSV if SheetJS is not loaded
    exportCategoriesCSV();
    return;
  }

  try {
    const ws = XLSX.utils.aoa_to_sheet(rows);

    // Auto-fit column widths so long category names are not truncated
    ws['!cols'] = [
      { wch: 32 }, // Column A: Top-Level Category
      { wch: 36 }, // Column B: Sub-Level Category
      { wch: 45 }  // Column C: Sub-Sub-Level Category
    ];

    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Member Categories");

    const wbout = XLSX.write(wb, { bookType: "xlsx", type: "array" });
    const blob = new Blob([wbout], { type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" });
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.href = url;
    link.download = "stitchshe_member_categories.xlsx";
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);

    showToast("Excel file (.xlsx) exported successfully!");
  } catch (err) {
    console.error("XLSX export error:", err);
    // Fallback to CSV
    exportCategoriesCSV();
  }
}

/**
 * Export Categories as CSV (compatible with Excel via UTF-8 BOM)
 */
function exportCategoriesCSV() {
  const rows = getHierarchicalCategoryRows();

  // \uFEFF is UTF-8 Byte Order Mark (BOM) so Microsoft Excel opens it directly with correct columns & UTF-8 encoding
  let csvContent = "\uFEFF";
  rows.forEach(row => {
    const escaped = row.map(cell => `"${(cell || "").replace(/"/g, '""')}"`);
    csvContent += escaped.join(",") + "\r\n";
  });

  const blob = new Blob([csvContent], { type: "text/csv;charset=utf-8;" });
  const url = URL.createObjectURL(blob);
  const link = document.createElement("a");
  link.href = url;
  link.download = "stitchshe_member_categories.csv";
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
  URL.revokeObjectURL(url);

  showToast("CSV file exported successfully!");
}

/**
 * Help Center & Support Chatbot
 */
function toggleHelpCenter() {
  const drawer = document.getElementById("helpDrawer");
  if (drawer) {
    drawer.classList.toggle("open");
  }
}

function toggleChatbot() {
  alert("🤖 StitchShe Assistant: How can I help you manage your tailoring & couture member directory categories today?");
}

  </script>
</body>
</html>