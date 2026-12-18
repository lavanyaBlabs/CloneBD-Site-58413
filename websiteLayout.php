<?php
// websiteLayout.php - Design Settings Console (Main BD UI Parity + Two-Way API Sync)
declare(strict_types=1);

require_once __DIR__ . '/config.php';
requireAdminSession();

$current_page = 'websiteLayout.php';
date_default_timezone_set('Asia/Kolkata');
$websiteTimeStr = date('D, M j Y g:i a') . ' UTC+05:30';
$csrfToken = (string)($_SESSION['csrf_token'] ?? '');
$siteBase = function_exists('bd_get_site_base_path') ? rtrim((string)bd_get_site_base_path(), '/') : '/CloneBD-Site-58413';
$bdPublicUrl = defined('BD_PUBLIC_URL') ? rtrim((string)BD_PUBLIC_URL, '/') : 'https://stitchshe.directoryup.com';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>StitchShe Administration Console - Design Settings</title>

    <link rel="stylesheet" href="https://www.optimizecdn.com/directory/cdn/bootstrap/dist/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="shell.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <style>
        :root {
            --sidebar-bg: #1b1c1e;
            --ds-green: #0f8266;
            --ds-green-hover: #0b6952;
            --ds-blue-top: #2b6cb0;
            --ds-tab-inactive: #e4ebf1;
            --ds-acc-header: #e8edf2;
            --ds-acc-body: #f1f4f7;
            --ds-border: #cfd7df;
            --ds-text: #222b35;
            --ds-muted: #5b6775;
        }
        html, body.body {
            background-color: var(--sidebar-bg) !important;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            margin: 0;
            padding: 0;
            max-width: 100%;
            overflow-x: hidden;
        }
        .body_container.bd\:shell-main {
            background-color: #f4f6f9;
            min-height: calc(100vh - 42px);
            padding: 0 22px 48px 22px;
            border-top-left-radius: 12px;
        }
        @media (max-width: 1200px) {
            .body_container.bd\:shell-main,
            .body_container.bd\:shell-main.menu_open {
                margin-left: 0 !important;
                border-top-left-radius: 0;
                padding: 0 14px 36px 14px;
            }
        }
        .ds-top-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 0 8px 0;
            font-size: 11.5px;
            color: #636f7c;
            flex-wrap: wrap;
        }
        .ds-meta-right {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .ds-info-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 14px;
        }
        .ds-info-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #ffffff;
            border: 1px solid #d5dce4;
            border-radius: 6px;
            padding: 8px 14px;
            font-size: 13px;
            color: #334155;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        }
        .ds-info-pill i {
            color: #1d6fa5;
            font-size: 14px;
        }
        .ds-top-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .ds-btn-sync {
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            color: #1e293b;
            font-weight: 600;
            font-size: 12.5px;
            padding: 6px 12px;
            border-radius: 4px;
        }
        .ds-btn-sync:hover {
            background-color: #f1f5f9;
        }
        .ds-dirty-pill {
            display: none;
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
            border-radius: 20px;
            padding: 3px 10px;
            font-size: 11.5px;
            font-weight: 600;
        }
        .ds-dirty-pill.visible {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        /* Tabs Row + Right Keyword Search matching Main BD */
        .ds-tabs-row {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }
        .ds-nav-tabs {
            border-bottom: none;
            margin-bottom: 0;
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
        }
        .ds-nav-tabs > li {
            margin-bottom: -1px;
        }
        .ds-nav-tabs > li > a {
            border: 1px solid #d5dce4 !important;
            border-top: 3px solid transparent !important;
            border-bottom: 1px solid #d5dce4 !important;
            background: var(--ds-tab-inactive) !important;
            color: #334155 !important;
            font-weight: 500;
            font-size: 13px;
            padding: 9px 18px;
            border-radius: 0 !important;
            outline: none !important;
            box-shadow: none !important;
        }
        .ds-nav-tabs > li > a:hover {
            background: #edf2f7 !important;
            color: #0f172a !important;
        }
        .ds-nav-tabs > li > a:focus-visible {
            outline: 2px solid #2b6cb0 !important;
            outline-offset: -2px;
        }
        .ds-nav-tabs > li.active > a,
        .ds-nav-tabs > li.active > a:hover,
        .ds-nav-tabs > li.active > a:focus {
            background: #ffffff !important;
            color: #0f172a !important;
            font-weight: 600;
            border-top: 3px solid var(--ds-blue-top) !important;
            border-left: 1px solid #d5dce4 !important;
            border-right: 1px solid #d5dce4 !important;
            border-bottom: 1px solid #ffffff !important;
            outline: none !important;
            box-shadow: none !important;
        }
        .ds-search-box {
            position: relative;
            width: 210px;
            margin-bottom: 5px;
        }
        .ds-search-box input {
            padding-left: 30px;
            height: 32px;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            font-size: 12.5px;
            background: #ffffff;
        }
        .ds-search-box .ds-search-ico {
            position: absolute;
            left: 10px;
            top: 9px;
            color: #94a3b8;
            font-size: 12px;
        }
        /* Main White Tab Content Panel */
        .ds-tab-panel-shell {
            background: #ffffff;
            border: 1px solid #d5dce4;
            padding: 20px 22px 24px 22px;
        }
        .ds-panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 14px;
        }
        .ds-panel-title {
            margin: 0;
            font-size: 20px;
            font-weight: 600;
            color: #222b35;
            display: flex;
            align-items: center;
            gap: 9px;
        }
        .ds-btn-save {
            background-color: var(--ds-green);
            border: 1px solid var(--ds-green);
            color: #ffffff;
            font-weight: 600;
            font-size: 13px;
            padding: 7px 16px;
            border-radius: 4px;
            line-height: 1.35;
        }
        .ds-btn-save:hover, .ds-btn-save:focus {
            background-color: var(--ds-green-hover);
            border-color: var(--ds-green-hover);
            color: #ffffff;
        }
        .ds-btn-save-full {
            display: block;
            width: 100%;
            margin-top: 18px;
            padding: 9px 18px;
            font-size: 13.5px;
        }
        .ds-banner-note {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 10px 14px;
            font-size: 12.5px;
            color: #334155;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .ds-banner-note i {
            color: #1d6fa5;
        }
        .ds-visibility-box {
            background: #f9fafb;
            border: 1px solid #d5dce4;
            border-radius: 4px;
            padding: 12px 16px;
            max-width: 470px;
            margin-bottom: 18px;
            font-size: 13px;
        }
        .ds-visibility-row {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
            margin-bottom: 4px;
        }
        .ds-visibility-help {
            font-size: 12px;
            color: #64748b;
            margin: 0;
        }
        /* Two-Column Layout for Banner Ads (Main BD parity) */
        .ds-banner-columns {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            align-items: start;
        }
        @media (max-width: 991px) {
            .ds-banner-columns {
                grid-template-columns: 1fr;
            }
        }
        .ds-banner-col {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .ds-section-heading {
            font-size: 13.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #475569;
            margin: 18px 0 10px 0;
        }
        /* Main BD Rectangular Grey-Blue Accordions */
        .ds-accordion-card {
            background: #ffffff;
            border: 1px solid var(--ds-border);
            border-radius: 0;
            margin-bottom: 10px;
            overflow: hidden;
        }
        .ds-banner-col .ds-accordion-card {
            margin-bottom: 0;
        }
        .ds-accordion-header {
            padding: 10px 14px;
            background: var(--ds-acc-header);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-weight: 600;
            font-size: 13.5px;
            color: #1e293b;
            border-bottom: 1px solid transparent;
            user-select: none;
            min-height: 42px;
        }
        .ds-accordion-header:hover {
            background: #dfe7ef;
        }
        .ds-accordion-card.open .ds-accordion-header {
            border-bottom-color: var(--ds-border);
        }
        .ds-acc-chevron {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #23384d;
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            flex: 0 0 auto;
            transition: transform 0.15s ease;
        }
        .ds-accordion-card.open .ds-acc-chevron {
            transform: rotate(180deg);
        }
        .ds-accordion-body {
            display: none;
            padding: 14px 16px;
            background: var(--ds-acc-body);
        }
        .ds-accordion-card.open .ds-accordion-body {
            display: block;
        }
        .ds-static-card {
            background: var(--ds-acc-header);
            border: 1px solid var(--ds-border);
            border-radius: 0;
            padding: 12px 14px;
        }
        .ds-static-card-title {
            font-weight: 600;
            font-size: 13.5px;
            color: #1e293b;
            margin: 0 0 10px 0;
        }
        .ds-field-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 14px 18px;
        }
        .ds-banner-col .ds-field-grid {
            grid-template-columns: 1fr;
            gap: 12px;
        }
        .ds-field-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .ds-field-item.ds-full-row {
            grid-column: 1 / -1;
        }
        .ds-field-label {
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            margin: 0;
        }
        .ds-field-help {
            font-size: 11.5px;
            color: #64748b;
            margin: 2px 0 0 0;
        }
        .ds-color-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .ds-color-swatch {
            width: 36px;
            height: 32px;
            padding: 2px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            cursor: pointer;
            background: #fff;
            flex: 0 0 auto;
        }
        .ds-image-card {
            border: 1px solid #d5dce4;
            border-radius: 4px;
            padding: 10px;
            background: #ffffff;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .ds-image-preview {
            width: 84px;
            height: 64px;
            object-fit: contain;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
        }
        .ds-image-actions {
            display: flex;
            flex-direction: column;
            gap: 6px;
            flex: 1 1 180px;
        }
        .ds-btn-row {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .ds-code-editor {
            font-family: Consolas, Monaco, 'Courier New', monospace;
            font-size: 13px;
            line-height: 1.5;
            background: #0f172a;
            color: #e2e8f0;
            border: 1px solid #334155;
            border-radius: 4px;
            padding: 12px;
            width: 100%;
            min-height: 200px;
            resize: vertical;
        }
        .ds-code-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 6px;
            font-size: 12px;
            color: #475569;
        }
        .ds-colorset-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 16px;
        }
        .ds-colorset-pill {
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            border-radius: 20px;
            padding: 5px 14px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
        }
        .ds-colorset-pill.active {
            background: var(--ds-green);
            border-color: var(--ds-green);
            color: #ffffff;
        }
        .ds-colorset-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 14px;
        }
        .ds-colorset-card {
            background: #f8fafc;
            border: 1px solid #d5dce4;
            border-radius: 4px;
            padding: 14px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .ds-swatch-row {
            display: flex;
            gap: 6px;
        }
        .ds-swatch-dot {
            width: 24px;
            height: 24px;
            border-radius: 4px;
            border: 1px solid rgba(15,23,42,0.12);
        }
        .ds-media-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
            gap: 12px;
            max-height: 360px;
            overflow-y: auto;
            padding: 4px;
        }
        .ds-media-item {
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 8px;
            text-align: center;
            cursor: pointer;
            background: #ffffff;
        }
        .ds-media-item:hover {
            border-color: var(--ds-green);
            box-shadow: 0 2px 8px rgba(15, 130, 102, 0.15);
        }
        .ds-media-item img {
            width: 100%;
            height: 80px;
            object-fit: contain;
            margin-bottom: 6px;
        }
        .ds-media-item span {
            display: block;
            font-size: 11px;
            color: #475569;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
    </style>
</head>
<body class="body">
    <?php include __DIR__ . '/sidebar.php'; ?>

    <div class="body_container bd:shell-main menu_open" id="dsBodyContainer">
        <div class="ds-top-meta">
            <span id="dsDirtyPill" class="ds-dirty-pill"><i class="fa fa-circle"></i> <span id="dsDirtyCount">0</span> unsaved change(s)</span>
            <div class="ds-meta-right">
                <span>Website Time: <?php echo htmlspecialchars($websiteTimeStr, ENT_QUOTES, 'UTF-8'); ?></span>
                <span id="dsSyncTimestamp"><i class="fa fa-refresh"></i> Last synced: checking...</span>
            </div>
        </div>

        <div class="ds-info-bar">
            <div class="ds-info-pill">
                <i class="fa fa-info-circle" aria-hidden="true"></i>
                <span><strong>Design Settings</strong> &ndash; Update settings related to the design elements of the website</span>
            </div>
            <div class="ds-top-actions">
                <button type="button" id="dsSyncBtn" class="btn ds-btn-sync">
                    <i class="fa fa-cloud-download"></i> Sync from Main BD
                </button>
                <a href="<?php echo htmlspecialchars($siteBase . '/home.php', ENT_QUOTES, 'UTF-8'); ?>" target="_blank" class="btn ds-btn-sync">
                    <i class="fa fa-external-link"></i> View Site
                </a>
            </div>
        </div>

        <div id="dsAlertBox" class="alert" style="display:none;margin-bottom:12px;" role="alert"></div>

        <div class="ds-tabs-row">
            <ul class="nav nav-tabs ds-nav-tabs" id="dsMainTabs" role="tablist">
                <li role="presentation" class="active"><a href="#custom_design" aria-controls="custom_design" role="tab" data-toggle="tab">General</a></li>
                <li role="presentation"><a href="#homepage_layout" aria-controls="homepage_layout" role="tab" data-toggle="tab">Homepage</a></li>
                <li role="presentation"><a href="#design_themes" aria-controls="design_themes" role="tab" data-toggle="tab">Color Sets</a></li>
                <li role="presentation"><a href="#banner_ads" aria-controls="banner_ads" role="tab" data-toggle="tab">Banner Ads</a></li>
                <li role="presentation"><a href="#custom_css" aria-controls="custom_css" role="tab" data-toggle="tab">Custom CSS / HEAD</a></li>
            </ul>
            <div class="ds-search-box">
                <i class="fa fa-search ds-search-ico"></i>
                <input type="text" id="dsKeywordSearch" class="form-control" placeholder="Search by Keyword">
            </div>
        </div>

        <div class="ds-tab-panel-shell">
            <div class="tab-content" id="dsTabContent">
                <div role="tabpanel" class="tab-pane active" id="custom_design"></div>
                <div role="tabpanel" class="tab-pane" id="homepage_layout"></div>
                <div role="tabpanel" class="tab-pane" id="design_themes"></div>
                <div role="tabpanel" class="tab-pane" id="banner_ads"></div>
                <div role="tabpanel" class="tab-pane" id="custom_css"></div>
            </div>
        </div>
    </div>

    <!-- Media Manager & Image Upload Modal -->
    <div class="modal fade" id="dsMediaModal" tabindex="-1" role="dialog" aria-labelledby="dsMediaModalTitle">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="dsMediaModalTitle"><i class="fa fa-picture-o"></i> Design Media Manager</h4>
                </div>
                <div class="modal-body">
                    <div class="well well-sm" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
                        <div>
                            <strong>Upload New Image</strong>
                            <span class="text-muted" style="font-size:12px;">(JPG, PNG, GIF, WEBP, SVG &mdash; max 5 MB)</span>
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <input type="file" id="dsMediaFileInput" accept="image/*">
                            <button type="button" id="dsMediaUploadBtn" class="btn btn-primary btn-sm">Upload</button>
                        </div>
                    </div>
                    <div id="dsMediaGrid" class="ds-media-grid"></div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
    <script>
    (function () {
        const CSRF_TOKEN = <?php echo json_encode($csrfToken); ?>;
        const SITE_BASE = <?php echo json_encode($siteBase); ?>;
        const BD_PUBLIC_URL = <?php echo json_encode($bdPublicUrl); ?>;

        function dsSyncResponsiveShell() {
            const container = document.getElementById('dsBodyContainer');
            if (!container) return;
            if (window.innerWidth <= 1200) {
                container.classList.remove('menu_open');
            } else {
                container.classList.add('menu_open');
            }
        }
        window.addEventListener('resize', dsSyncResponsiveShell);
        dsSyncResponsiveShell();

        let initialSettings = {};
        let currentSettings = {};
        let settingsMeta = {};
        let activeMediaField = null;

        const FONT_OPTIONS = ['Inter', 'Open Sans', 'Poppins', 'Roboto', 'Lato', 'Montserrat', 'Playfair Display', 'Merriweather', 'Source Sans Pro', 'Nunito'];
        const FONT_SIZE_OPTIONS = ['10', '11', '12', '13', '14', '15', '16', '18', '20', '22', '24', '26', '28', '30', '32', '34', '36', '40', '44', '48', '56', '68', '72'];
        const ALIGN_OPTIONS = [['left', 'Left'], ['center', 'Center'], ['right', 'Right']];

        const BANNER_LEFT_SLOTS = [
            { title: 'Sidebar Banner Ad', img: 'custom_226', mode: 'custom_227', url: 'custom_228' },
            { title: 'Header Banner Ad', img: 'custom_229', mode: 'custom_230', url: 'custom_231' },
            { title: 'Below Header Banner Ad', img: 'custom_232', mode: 'custom_233', url: 'custom_234' },
            { title: 'Footer Banner Ad', img: 'custom_235', mode: 'custom_236', url: 'custom_237' },
            { title: 'Photo Albums Banner Ad', img: 'photo_albums_banner_ad', mode: 'photo_albums_banner_type', url: 'photo_albums_banner_custom_code' }
        ];

        const BANNER_RIGHT_SLOTS = [
            { title: 'Extra Banner Ad - 1', img: 'custom_238', mode: 'custom_239', url: 'custom_240' },
            { title: 'Extra Banner Ad - 2', img: 'custom_241', mode: 'custom_242', url: 'custom_243' },
            { title: 'Extra Banner Ad - 3', img: 'custom_244', mode: 'custom_245', url: 'custom_246' },
            { title: 'Extra Banner Ad - 4', img: 'custom_247', mode: 'custom_248', url: 'custom_249' },
            { title: 'Extra Banner Ad - 5', img: 'custom_303', mode: 'custom_302', url: 'custom_304' }
        ];

        const COLOR_SETS = [
            { name: 'StitchShe Navy (Current)', tag: 'Blue', colors: { custom_1: 'rgb(250, 250, 250)', custom_4: 'rgb(25, 42, 86)', custom_11: 'rgb(25, 42, 86)', custom_58: 'rgb(25, 42, 86)', custom_69: 'rgb(25, 42, 86)' } },
            { name: 'Marine Blue', tag: 'Blue', colors: { custom_1: 'rgb(248, 250, 252)', custom_4: 'rgb(30, 58, 138)', custom_11: 'rgb(30, 64, 175)', custom_58: 'rgb(30, 58, 138)', custom_69: 'rgb(15, 23, 42)' } },
            { name: 'Emerald Studio', tag: 'Green', colors: { custom_1: 'rgb(248, 250, 252)', custom_4: 'rgb(15, 95, 76)', custom_11: 'rgb(11, 74, 59)', custom_58: 'rgb(15, 95, 76)', custom_69: 'rgb(15, 95, 76)' } },
            { name: 'Rose Noir', tag: 'Pink', colors: { custom_1: 'rgb(253, 242, 248)', custom_4: 'rgb(157, 23, 77)', custom_11: 'rgb(131, 24, 67)', custom_58: 'rgb(157, 23, 77)', custom_69: 'rgb(80, 7, 36)' } },
            { name: 'Plum Mono Dark', tag: 'Purple', colors: { custom_1: 'rgb(250, 245, 255)', custom_4: 'rgb(107, 33, 168)', custom_11: 'rgb(88, 28, 135)', custom_58: 'rgb(107, 33, 168)', custom_69: 'rgb(59, 7, 100)' } },
            { name: 'Warm Terracotta', tag: 'Warm', colors: { custom_1: 'rgb(255, 251, 235)', custom_4: 'rgb(180, 83, 9)', custom_11: 'rgb(146, 64, 14)', custom_58: 'rgb(180, 83, 9)', custom_69: 'rgb(120, 53, 15)' } },
            { name: 'Minimal Mono', tag: 'Mono', colors: { custom_1: 'rgb(255, 255, 255)', custom_4: 'rgb(31, 41, 55)', custom_11: 'rgb(17, 24, 39)', custom_58: 'rgb(31, 41, 55)', custom_69: 'rgb(17, 24, 39)' } }
        ];

        function esc(str) {
            return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function toHexColor(val) {
            const s = String(val || '').trim();
            if (/^#[0-9a-f]{6}$/i.test(s)) return s;
            const m = s.match(/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/i);
            if (!m) return '#192a56';
            return '#' + [m[1], m[2], m[3]].map(n => Math.max(0, Math.min(255, parseInt(n, 10))).toString(16).padStart(2, '0')).join('');
        }

        function resolveImgPreview(val) {
            const v = String(val || '').trim();
            if (!v) return '';
            if (/^https?:\/\//i.test(v)) return v;
            if (v.startsWith('/images/design-uploads/')) return SITE_BASE + v;
            return BD_PUBLIC_URL + '/' + v.replace(/^\/+/, '');
        }

        function showAlert(type, msg) {
            const box = document.getElementById('dsAlertBox');
            box.className = 'alert alert-' + type;
            box.textContent = msg;
            box.style.display = 'block';
            box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        function updateDirtyCount() {
            let count = 0;
            Object.keys(currentSettings).forEach(k => {
                if ((currentSettings[k] ?? '') !== (initialSettings[k] ?? '')) count++;
            });
            document.getElementById('dsDirtyCount').textContent = String(count);
            document.getElementById('dsDirtyPill').classList.toggle('visible', count > 0);
        }

        function saveButtonHtml(fullWidth = false) {
            return `<button type="button" class="btn ds-btn-save${fullWidth ? ' ds-btn-save-full' : ''} js-ds-save-btn">Save Changes</button>`;
        }

        function panelHeaderHtml(iconCls, title) {
            return `<div class="ds-panel-header">
                <h2 class="ds-panel-title"><i class="fa ${esc(iconCls)}" aria-hidden="true"></i> ${esc(title)}</h2>
                ${saveButtonHtml(false)}
            </div>`;
        }

        function renderField(cfg) {
            const name = cfg.name;
            const val = currentSettings[name] ?? '';
            const id = 'ds_f_' + name;
            const fullCls = cfg.full ? ' ds-full-row' : '';
            const helpHtml = cfg.help ? `<p class="ds-field-help">${esc(cfg.help)}</p>` : '';

            if (cfg.type === 'color') {
                return `<div class="ds-field-item${fullCls}" data-ds-search="${esc(cfg.label)}">
                    <label class="ds-field-label" for="${id}">${esc(cfg.label)}</label>
                    <div class="ds-color-wrap">
                        <input type="color" class="ds-color-swatch" data-color-for="${esc(name)}" value="${esc(toHexColor(val))}">
                        <input type="text" class="form-control input-sm ds-input" id="${id}" data-setting="${esc(name)}" value="${esc(val)}">
                    </div>
                    ${helpHtml}
                </div>`;
            }

            if (cfg.type === 'select') {
                const opts = (cfg.options || []).map(o => {
                    const ov = Array.isArray(o) ? String(o[0]) : String(o);
                    const ol = Array.isArray(o) ? String(o[1]) : String(o);
                    const sel = (String(val) === ov) ? ' selected' : '';
                    return `<option value="${esc(ov)}"${sel}>${esc(ol)}</option>`;
                }).join('');
                return `<div class="ds-field-item${fullCls}" data-ds-search="${esc(cfg.label)}">
                    <label class="ds-field-label" for="${id}">${esc(cfg.label)}</label>
                    <select class="form-control input-sm ds-input" id="${id}" data-setting="${esc(name)}">${opts}</select>
                    ${helpHtml}
                </div>`;
            }

            if (cfg.type === 'image') {
                const preview = resolveImgPreview(val);
                return `<div class="ds-field-item ds-full-row" data-ds-search="${esc(cfg.label)}">
                    <label class="ds-field-label" for="${id}">${esc(cfg.label)}</label>
                    <div class="ds-image-card">
                        ${preview ? `<img src="${esc(preview)}" class="ds-image-preview" id="prev_${esc(name)}" alt="Preview">` : `<div class="ds-image-preview" id="prev_${esc(name)}" style="display:flex;align-items:center;justify-content:center;color:#94a3b8;font-size:11px;">No Image</div>`}
                        <div class="ds-image-actions">
                            <input type="text" class="form-control input-sm ds-input" id="${id}" data-setting="${esc(name)}" value="${esc(val)}" placeholder="/images/...">
                            <div class="ds-btn-row">
                                <button type="button" class="btn btn-default btn-xs ds-open-media" data-target="${esc(name)}"><i class="fa fa-picture-o"></i> Replace / Upload Image</button>
                                <button type="button" class="btn btn-danger btn-xs ds-clear-img" data-target="${esc(name)}"><i class="fa fa-times"></i> Delete</button>
                            </div>
                        </div>
                    </div>
                    ${helpHtml}
                </div>`;
            }

            if (cfg.type === 'textarea') {
                return `<div class="ds-field-item ds-full-row" data-ds-search="${esc(cfg.label)}">
                    <label class="ds-field-label" for="${id}">${esc(cfg.label)}</label>
                    <textarea class="form-control ds-input" id="${id}" data-setting="${esc(name)}" rows="3" placeholder="${esc(cfg.placeholder || '')}">${esc(val)}</textarea>
                    ${helpHtml}
                </div>`;
            }

            if (cfg.type === 'code') {
                return `<div class="ds-field-item ds-full-row" data-ds-search="${esc(cfg.label)}">
                    <div class="ds-code-toolbar">
                        <label class="ds-field-label" for="${id}" style="margin:0;">${esc(cfg.label)}</label>
                        <button type="button" class="btn btn-default btn-xs ds-copy-code" data-target="${id}"><i class="fa fa-copy"></i> Copy Code</button>
                    </div>
                    <textarea class="ds-code-editor ds-input" id="${id}" data-setting="${esc(name)}">${esc(val)}</textarea>
                </div>`;
            }

            return `<div class="ds-field-item${fullCls}" data-ds-search="${esc(cfg.label)}">
                <label class="ds-field-label" for="${id}">${esc(cfg.label)}</label>
                <input type="text" class="form-control input-sm ds-input" id="${id}" data-setting="${esc(name)}" value="${esc(val)}" placeholder="${esc(cfg.placeholder || '')}">
                ${helpHtml}
            </div>`;
        }

        function renderAccordion(title, fields, openByDefault = false) {
            return `<div class="ds-accordion-card${openByDefault ? ' open' : ''}">
                <div class="ds-accordion-header">
                    <span>${esc(title)}</span>
                    <span class="ds-acc-chevron" aria-hidden="true"><i class="fa fa-chevron-down"></i></span>
                </div>
                <div class="ds-accordion-body">
                    <div class="ds-field-grid">${fields.map(renderField).join('')}</div>
                </div>
            </div>`;
        }

        function renderAllTabs() {
            // 1. GENERAL TAB
            const genHtml = `
                ${panelHeaderHtml('fa-sliders', 'General Design Settings')}
                <div class="ds-section-heading">Website Design</div>
                ${renderAccordion('Main Design', [
                    { name: 'custom_3', label: 'Body Font Family', type: 'select', options: FONT_OPTIONS },
                    { name: 'custom_208', label: 'Heading Font Family', type: 'select', options: FONT_OPTIONS },
                    { name: 'custom_37', label: 'Body Font Size (px)', type: 'select', options: FONT_SIZE_OPTIONS },
                    { name: 'custom_34', label: 'Website Body Width', type: 'select', options: [['initial', 'Standard (Default)'], ['100%', 'Extra Wide']] },
                    { name: 'custom_132', label: 'Google Map Theme', type: 'select', options: [['0', 'Classic Colors'], ['1', 'Apple Colors'], ['2', 'Modern Colors'], ['3', 'Midnight Colors'], ['4', 'Black & White Colors']] },
                    { name: 'custom_1', label: 'Body Background', type: 'color' },
                    { name: 'custom_2', label: 'Body Font Color', type: 'color' },
                    { name: 'custom_12', label: 'Breadcrumb Link Color', type: 'color' },
                    { name: 'custom_4', label: 'Hyperlink Color', type: 'color' },
                    { name: 'custom_11', label: 'Hyperlink Hover Color', type: 'color' }
                ], true)}
                ${renderAccordion('Header Design', [
                    { name: 'custom_43', label: 'Display Header', type: 'select', options: [['block', 'Yes - Display Header'], ['none', 'No - Hide Header']] },
                    { name: 'header_public_menu', label: 'Public Header Menu', type: 'select', options: [['hidden_admin_menu', 'Hide Menu'], ['header_mini_nav', 'Top Header Menu [header_mini_nav]']] },
                    { name: 'header_logged_in_menu', label: 'Logged In Header Menu', type: 'select', options: [['hidden_admin_menu', 'Hide Menu'], ['header_mini_nav', 'Top Header Menu [header_mini_nav]']] },
                    { name: 'header_font_link_size', label: 'Link & Font Size (px)', type: 'select', options: FONT_SIZE_OPTIONS },
                    { name: 'header_menu_alignment', label: 'Header Menu Item Alignment', type: 'select', options: [['0', 'Align Right (Default)'], ['1', 'Align Justify']] },
                    { name: 'custom_20', label: 'Header Background', type: 'color' },
                    { name: 'custom_19', label: 'Header Link & Font Color', type: 'color' },
                    { name: 'custom_23', label: 'Signup Button Background', type: 'color' },
                    { name: 'custom_24', label: 'Signup Button Font Color', type: 'color' }
                ])}
                ${renderAccordion('Logo Designer', [
                    { name: 'custom_150', label: 'Logo Title / Company Name', type: 'text' },
                    { name: 'custom_151', label: 'Logo Slogan', type: 'text' },
                    { name: 'custom_13', label: 'Logo Font Family', type: 'select', options: FONT_OPTIONS },
                    { name: 'custom_135', label: 'Logo Font Size (px)', type: 'select', options: FONT_SIZE_OPTIONS },
                    { name: 'custom_14', label: 'Select Logo Icon', type: 'text' },
                    { name: 'custom_15', label: 'Logo Title Color', type: 'color' },
                    { name: 'custom_16', label: 'Logo Slogan Color', type: 'color' },
                    { name: 'custom_17', label: 'Logo Icon Color', type: 'color' }
                ])}
                ${renderAccordion('Footer Design', [
                    { name: 'custom_46', label: 'Display Footer', type: 'select', options: [['1', 'Yes - Display Footer'], ['0', 'No - Hide Footer']] },
                    { name: 'custom_52', label: 'Footer Background Color', type: 'color' },
                    { name: 'custom_53', label: 'Footer Font & Link Color', type: 'color' },
                    { name: 'custom_54', label: 'Footer Link Hover Color', type: 'color' },
                    { name: 'custom_113', label: 'Display Newsletter Bar', type: 'select', options: [['1', 'Yes - Display Footer Newsletter'], ['0', 'No - Hide Footer Newsletter']] },
                    { name: 'custom_109', label: 'Newsletter Bar Background', type: 'color' },
                    { name: 'custom_111', label: 'Newsletter Button Background', type: 'color' },
                    { name: 'custom_112', label: 'Newsletter Button Font Color', type: 'color' }
                ])}
                ${renderAccordion('Main Menu Design', [
                    { name: 'custom_48', label: 'Display Main Menu', type: 'select', options: [['1', 'Yes - Display Main Menu'], ['0', 'No - Hide Main Menu']] },
                    { name: 'custom_68', label: 'Menu Font Family', type: 'select', options: FONT_OPTIONS },
                    { name: 'custom_69', label: 'Menu Bar Background', type: 'color' },
                    { name: 'custom_71', label: 'Menu Link Color', type: 'color' },
                    { name: 'custom_72', label: 'Drop-Down Background', type: 'color' },
                    { name: 'custom_73', label: 'Drop-Down Link Color', type: 'color' }
                ])}
                ${renderAccordion('Button Colors', [
                    { name: 'custom_58', label: 'Primary Button Background', type: 'color' },
                    { name: 'custom_59', label: 'Primary Button Text', type: 'color' },
                    { name: 'custom_60', label: 'Success Button Background', type: 'color' },
                    { name: 'custom_61', label: 'Success Button Text', type: 'color' },
                    { name: 'custom_62', label: 'Info Button Background', type: 'color' },
                    { name: 'custom_63', label: 'Info Button Text', type: 'color' },
                    { name: 'custom_64', label: 'Warning Button Background', type: 'color' },
                    { name: 'custom_65', label: 'Warning Button Text', type: 'color' },
                    { name: 'custom_66', label: 'Danger Button Background', type: 'color' },
                    { name: 'custom_67', label: 'Danger Button Text', type: 'color' },
                    { name: 'custom_161', label: 'Favorite Icon', type: 'text' },
                    { name: 'custom_162', label: 'Favorite Icon Active Color', type: 'color' },
                    { name: 'custom_163', label: 'Favorite Icon Disabled Color', type: 'color' }
                ])}
                <div class="ds-section-heading">Additional Settings</div>
                ${renderAccordion('Member Profile Pages', [
                    { name: 'profile_photo_style', label: 'Profile Photo Style', type: 'select', options: [['0', 'Standard Corners'], ['1', 'Circled Corners']] },
                    { name: 'profile_full_width_header', label: 'Profile Page Header', type: 'select', options: [['0', 'Align Header with Sidebar (Default)'], ['1', 'Full-Width Header Above Sidebar']] },
                    { name: 'display_tab_totals', label: 'Display Post Count in Tab Title', type: 'select', options: [['1', 'Yes - Display Post Count'], ['0', 'No - Hide Post Count']] }
                ])}
                ${renderAccordion('Search Result Pages', [
                    { name: 'custom_199', label: 'Main Title Font Size (px)', type: 'select', options: FONT_SIZE_OPTIONS },
                    { name: 'custom_200', label: 'Sub-Title Font Size (px)', type: 'select', options: FONT_SIZE_OPTIONS },
                    { name: 'display-filter-star-rating', label: 'Display Star Rating Filter?', type: 'select', options: [['0', 'Disable'], ['1', 'Enable']] },
                    { name: 'location-auto-fill', label: 'Detect Visitor Locations', type: 'select', options: [['0', 'Disable'], ['1', 'Enable']] },
                    { name: 'location_icon', label: 'Location Icon', type: 'text' },
                    { name: 'searchResultsCarousel', label: 'Albums Search Results Carousel', type: 'select', options: [['0', 'Disable'], ['1', 'Enable']] },
                    { name: 'custom_159', label: 'Member Search Layout', type: 'select', options: [['0', 'Start in List View'], ['1', 'Start in Grid View'], ['2', 'Start in Map View']] },
                    { name: 'custom_160', label: 'Post Search Layout', type: 'select', options: [['0', 'Start in List View'], ['1', 'Start in Grid View']] }
                ])}
                ${renderAccordion('Content Boxes & Backgrounds', [
                    { name: 'custom_220', label: 'Box Background', type: 'color' },
                    { name: 'custom_221', label: 'Box Font Color', type: 'color' },
                    { name: 'custom_222', label: 'Box Title Color', type: 'color' },
                    { name: 'post_image_bg_color', label: 'Post Image Background', type: 'text' }
                ])}
                ${renderAccordion('Sidebar Alignment', [
                    { name: 'custom_sidebar_personalPostFeed', label: 'Personal Post Feed Sidebar Alignment', type: 'select', options: [['0', 'Left'], ['1', 'Right']] },
                    { name: 'selected_sidebar_personalPostFeed', label: 'Personal Post Feed Sidebar', type: 'text' }
                ])}
                ${renderAccordion('Website Announcement Message', [
                    { name: 'announcement_bar_addon_display', label: 'Display', type: 'select', options: [['0', 'Disable'], ['1', 'Always Display'], ['2', 'Display Only For Visitors'], ['3', 'Display Only For Members']] },
                    { name: 'announcement_bar_addon_show_close_btn', label: 'Show Close Button', type: 'select', options: [['0', 'No'], ['1', 'Yes']] },
                    { name: 'announcement_bar_addon_fsize', label: 'Font Size (px)', type: 'select', options: FONT_SIZE_OPTIONS },
                    { name: 'announcement_bar_addon_tposition', label: 'Text Position', type: 'select', options: ALIGN_OPTIONS },
                    { name: 'announcement_bar_addon_hide', label: 'Hide on Mobile?', type: 'select', options: [['0', 'No'], ['1', 'Yes']] },
                    { name: 'announcement_bar_addon_btn_target', label: 'Open Link in New Tab?', type: 'select', options: [['0', 'No'], ['1', 'Yes']] }
                ])}
                ${saveButtonHtml(true)}
            `;
            document.getElementById('custom_design').innerHTML = genHtml;

            // 2. HOMEPAGE TAB
            const slideFields = [];
            for (let i = 1; i <= 7; i++) {
                const imgKey = 'custom_' + (80 + i * 2);
                const enKey = 'custom_' + (81 + i * 2);
                slideFields.push({ name: enKey, label: `Slide ${i} Status`, type: 'select', options: [['1', 'Enable This Slide'], ['0', 'Disable This Slide']] });
                slideFields.push({ name: imgKey, label: `Slide ${i} Image`, type: 'image' });
            }
            slideFields.push({ name: 'homepage_slide_8_enable', label: 'Slide 8 Status', type: 'select', options: [['1', 'Enable This Slide'], ['0', 'Disable This Slide']] });
            slideFields.push({ name: 'homepage_slide_8_image', label: 'Slide 8 Image', type: 'image' });

            const hpHtml = `
                ${panelHeaderHtml('fa-home', 'Homepage Layout Settings')}
                <div class="ds-section-heading">Top Hero Section</div>
                ${renderAccordion('Primary Hero Content', [
                    { name: 'custom_25', label: 'Content Alignment', type: 'select', options: ALIGN_OPTIONS },
                    { name: 'custom_27', label: 'Hero Font Family', type: 'select', options: FONT_OPTIONS },
                    { name: 'custom_136', label: 'Main Title Size (H1 px)', type: 'select', options: FONT_SIZE_OPTIONS },
                    { name: 'custom_137', label: 'Sub-Title Size (H2 px)', type: 'select', options: FONT_SIZE_OPTIONS },
                    { name: 'custom_26', label: 'Main Title Color', type: 'color' },
                    { name: 'custom_28', label: 'Sub-Title Color', type: 'color' }
                ], true)}
                ${renderAccordion('Search Box / Call to Action', [
                    { name: 'custom_30', label: 'Call to Action Widget', type: 'text' },
                    { name: 'custom_29', label: 'Search Box Layout', type: 'select', options: [['vertical', 'Vertical Style'], ['horizontal', 'Horizontal Style']] },
                    { name: 'custom_32', label: 'Require Member Login', type: 'select', options: [['0', 'No - Do Not Display Login Form'], ['1', 'Yes - First Display Login Form']] }
                ])}
                ${renderAccordion('Hero Background Image', [
                    { name: 'custom_76', label: 'Desktop Hero Background Image', type: 'image' },
                    { name: 'mobile_custom_76', label: 'Mobile Hero Background Image', type: 'image' },
                    { name: 'custom_164', label: 'Top Spacing (padding px)', type: 'text' },
                    { name: 'custom_165', label: 'Bottom Spacing (padding px)', type: 'text' },
                    { name: 'custom_77', label: 'Background Movement', type: 'select', options: [['0', 'Scroll (Default)'], ['1', 'Fixed']] }
                ])}
                ${renderAccordion('Search Box Design', [
                    { name: 'custom_35', label: 'Search Box Background', type: 'color' },
                    { name: 'custom_38', label: 'Search Box Font Color', type: 'color' },
                    { name: 'custom_39', label: 'Search Button Background', type: 'color' }
                ])}
                <div class="ds-section-heading">Enable Additional Sections</div>
                ${renderAccordion('Section Settings & Title Font', [
                    { name: 'streaming_title_family', label: 'Section Title Font Family', type: 'select', options: FONT_OPTIONS },
                    { name: 'custom_212', label: 'Card Text Alignment', type: 'select', options: [['1', 'Left'], ['2', 'Center'], ['3', 'Right']] },
                    { name: 'custom_213', label: 'Section Spacing', type: 'text' }
                ])}
                ${renderAccordion('Select Content to Display', [
                    { name: 'custom_96', label: 'Section 1 Content', type: 'text' },
                    { name: 'custom_97', label: 'Section 2 Content', type: 'text' },
                    { name: 'custom_98', label: 'Section 3 Content', type: 'text' },
                    { name: 'custom_99', label: 'Section 4 Content', type: 'text' },
                    { name: 'custom_100', label: 'Section 5 Content', type: 'text' },
                    { name: 'custom_101', label: 'Section 6 Content', type: 'text' },
                    { name: 'custom_102', label: 'Section 7 Content', type: 'text' }
                ])}
                <div class="ds-section-heading">Background Image Slider</div>
                ${renderAccordion('Image Slider Settings', [
                    { name: 'custom_80', label: 'Rotation Interval (ms)', type: 'text' },
                    { name: 'custom_133', label: 'Transition Duration (ms)', type: 'text' },
                    { name: 'custom_81', label: 'Transition Effect', type: 'select', options: [['fade', 'Fade'], ['slideLeft', 'Slide Left'], ['slideRight', 'Slide Right'], ['zoomIn', 'Zoom In'], ['zoomOut', 'Zoom Out']] },
                    { name: 'custom_79', label: 'Slider Background Color', type: 'color' },
                    ...slideFields
                ])}
                ${saveButtonHtml(true)}
            `;
            document.getElementById('homepage_layout').innerHTML = hpHtml;

            // 3. COLOR SETS TAB
            renderColorSets('All');

            // 4. BANNER ADS TAB (Exact Main BD 2-Column Layout & Order)
            const bannerModeOpts = [['0', 'Disable Banner Ad'], ['1', 'Use Image Banner Ad'], ['3', 'Use Custom Embed Code']];
            const showAdsVal = String(currentSettings['custom_250'] ?? '1');
            const bannerHtml = `
                ${panelHeaderHtml('fa-tags', 'Manage Banner Advertisements')}
                <div class="ds-banner-note">
                    <i class="fa fa-info-circle" aria-hidden="true"></i>
                    <span>Manage static banner ads on your website. Arrange sidebar banner ads using the <strong>Sidebar Manager</strong>. <strong>Note:</strong> This tool does not manage rotating banner ads.</span>
                </div>
                <div class="ds-visibility-box" data-ds-search="Display Banner Advertisements">
                    <div class="ds-visibility-row">
                        <strong style="color:#1e293b;">Display Banner Advertisements?</strong>
                        <label class="radio-inline" style="margin-top:0;"><input type="radio" name="ds_r_custom_250" class="ds-radio" data-setting="custom_250" value="1"${showAdsVal === '1' ? ' checked' : ''}> Yes</label>
                        <label class="radio-inline" style="margin-top:0;"><input type="radio" name="ds_r_custom_250" class="ds-radio" data-setting="custom_250" value="0"${showAdsVal === '0' ? ' checked' : ''}> No</label>
                    </div>
                    <p class="ds-visibility-help">If YES, banner ads will be visible on your website</p>
                </div>

                <div class="ds-banner-columns">
                    <div class="ds-banner-col">
                        ${BANNER_LEFT_SLOTS.map(slot => renderAccordion(slot.title, [
                            { name: slot.mode, label: 'Advertisement Type', type: 'select', options: bannerModeOpts },
                            { name: slot.img, label: 'Banner Image', type: 'image' },
                            { name: slot.url, label: 'Destination URL or Custom Embed Code', type: 'textarea' }
                        ], false)).join('')}

                        ${renderAccordion('AdBlocker Message', [
                            { name: 'custom_260', label: 'AdBlocker Notice Mode', type: 'select', options: [['0', 'Disabled'], ['1', 'Enable: Notification Mode'], ['2', 'Enable: Block Content Mode']] },
                            { name: 'custom_261', label: 'Title:', type: 'text', placeholder: 'AdBlocker Detected.' },
                            { name: 'custom_262', label: 'Message:', type: 'text', placeholder: 'Please disable AdBlock to support us :)' }
                        ], true)}

                        <div class="ds-static-card" data-ds-search="Enter Ads.txt Content">
                            <div class="ds-static-card-title">Enter Ads.txt Content</div>
                            <textarea class="form-control ds-input" id="ds_f_custom_273" data-setting="custom_273" rows="3" placeholder="google.com, pub-123456789, DIRECT, abcd12345">${esc(currentSettings['custom_273'] ?? '')}</textarea>
                            <p class="ds-field-help">Please allow up to 24 hours for Google and other networks to reflect changes.</p>
                        </div>
                    </div>

                    <div class="ds-banner-col">
                        ${BANNER_RIGHT_SLOTS.map(slot => renderAccordion(slot.title, [
                            { name: slot.mode, label: 'Advertisement Type', type: 'select', options: bannerModeOpts },
                            { name: slot.img, label: 'Banner Image', type: 'image' },
                            { name: slot.url, label: 'Destination URL or Custom Embed Code', type: 'textarea' }
                        ], false)).join('')}
                    </div>
                </div>
                ${saveButtonHtml(true)}
            `;
            document.getElementById('banner_ads').innerHTML = bannerHtml;

            // 5. CUSTOM CSS / HEAD TAB
            const cssHtml = `
                ${panelHeaderHtml('fa-code', 'Custom CSS / HEAD')}
                ${renderAccordion('Additional CSS', [
                    { name: 'website_css', label: 'Website Custom CSS', type: 'code' }
                ], true)}
                ${renderAccordion('Additional HEAD Code', [
                    { name: 'website_head', label: 'Custom HEAD HTML / Scripts', type: 'code' }
                ], true)}
                ${renderAccordion('Additional Footer Code', [
                    { name: 'website_footer', label: 'Custom Footer HTML / Scripts', type: 'code' }
                ], true)}
                ${saveButtonHtml(true)}
            `;
            document.getElementById('custom_css').innerHTML = cssHtml;

            bindDynamicEvents();
        }

        function renderColorSets(filterTag) {
            const tags = ['All', 'Blue', 'Green', 'Pink', 'Purple', 'Warm', 'Mono'];
            const pillsHtml = tags.map(t => `<button type="button" class="ds-colorset-pill${t === filterTag ? ' active' : ''}" data-tag="${t}">${t}</button>`).join('');
            const cardsHtml = COLOR_SETS.filter(cs => filterTag === 'All' || cs.tag === filterTag).map(cs => {
                const dots = Object.values(cs.colors).map(c => `<span class="ds-swatch-dot" style="background:${esc(c)};"></span>`).join('');
                return `<div class="ds-colorset-card">
                    <strong style="font-size:13.5px;color:#0f172a;">${esc(cs.name)}</strong>
                    <div class="ds-swatch-row">${dots}</div>
                    <button type="button" class="btn btn-default btn-xs ds-apply-colorset" data-idx="${COLOR_SETS.indexOf(cs)}">Apply Color Set</button>
                </div>`;
            }).join('');
            document.getElementById('design_themes').innerHTML = `
                ${panelHeaderHtml('fa-paint-brush', 'Preset Color Sets')}
                <div class="ds-colorset-pills">${pillsHtml}</div>
                <div class="ds-colorset-grid">${cardsHtml}</div>
                ${saveButtonHtml(true)}
            `;
        }

        function bindDynamicEvents() {
            document.querySelectorAll('.ds-accordion-header').forEach(hdr => {
                hdr.onclick = () => hdr.closest('.ds-accordion-card').classList.toggle('open');
            });

            document.querySelectorAll('.js-ds-save-btn').forEach(btn => {
                btn.onclick = saveChanges;
            });

            document.querySelectorAll('.ds-input').forEach(el => {
                const handler = () => {
                    const key = el.getAttribute('data-setting');
                    currentSettings[key] = el.value;
                    const swatch = document.querySelector(`.ds-color-swatch[data-color-for="${key}"]`);
                    if (swatch) swatch.value = toHexColor(el.value);
                    const prev = document.getElementById('prev_' + key);
                    if (prev && prev.tagName === 'IMG') {
                        const u = resolveImgPreview(el.value);
                        if (u) prev.src = u;
                    }
                    updateDirtyCount();
                };
                el.addEventListener('input', handler);
                el.addEventListener('change', handler);
            });

            document.querySelectorAll('.ds-color-swatch').forEach(sw => {
                sw.addEventListener('input', () => {
                    const key = sw.getAttribute('data-color-for');
                    const inp = document.querySelector(`.ds-input[data-setting="${key}"]`);
                    if (inp) {
                        inp.value = sw.value;
                        currentSettings[key] = sw.value;
                        updateDirtyCount();
                    }
                });
            });

            document.querySelectorAll('.ds-radio').forEach(rad => {
                rad.addEventListener('change', () => {
                    if (rad.checked) {
                        currentSettings[rad.getAttribute('data-setting')] = rad.value;
                        updateDirtyCount();
                    }
                });
            });

            document.querySelectorAll('.ds-open-media').forEach(btn => {
                btn.onclick = () => openMediaModal(btn.getAttribute('data-target'));
            });

            document.querySelectorAll('.ds-clear-img').forEach(btn => {
                btn.onclick = () => {
                    const key = btn.getAttribute('data-target');
                    const inp = document.querySelector(`.ds-input[data-setting="${key}"]`);
                    if (inp) {
                        inp.value = '';
                        currentSettings[key] = '';
                        updateDirtyCount();
                    }
                };
            });

            document.querySelectorAll('.ds-copy-code').forEach(btn => {
                btn.onclick = () => {
                    const ta = document.getElementById(btn.getAttribute('data-target'));
                    if (ta && navigator.clipboard) {
                        navigator.clipboard.writeText(ta.value);
                        showAlert('info', 'Copied code to clipboard.');
                    }
                };
            });

            document.getElementById('design_themes').onclick = (e) => {
                const pill = e.target.closest('.ds-colorset-pill');
                if (pill) {
                    renderColorSets(pill.getAttribute('data-tag'));
                    bindDynamicEvents();
                    return;
                }
                const applyBtn = e.target.closest('.ds-apply-colorset');
                if (applyBtn) {
                    const cs = COLOR_SETS[parseInt(applyBtn.getAttribute('data-idx'), 10)];
                    if (!cs) return;
                    Object.entries(cs.colors).forEach(([k, v]) => {
                        currentSettings[k] = v;
                        const inp = document.querySelector(`.ds-input[data-setting="${k}"]`);
                        if (inp) inp.value = v;
                        const sw = document.querySelector(`.ds-color-swatch[data-color-for="${k}"]`);
                        if (sw) sw.value = toHexColor(v);
                    });
                    updateDirtyCount();
                    showAlert('info', `Applied "${cs.name}" color values. Click Save Changes to persist.`);
                }
            };
        }

        async function loadSettings(syncFirst = false) {
            try {
                const res = await fetch('api-design-settings.php?action=load' + (syncFirst ? '&sync=1' : ''), { credentials: 'same-origin' });
                const data = await res.json();
                if (data.status !== 'success') {
                    showAlert('danger', data.message || 'Failed to load design settings.');
                    return;
                }
                initialSettings = Object.assign({}, data.settings || {});
                currentSettings = Object.assign({}, data.settings || {});
                settingsMeta = data.meta || {};
                const syncAt = (data.sync_state && data.sync_state.last_synced_at) ? data.sync_state.last_synced_at : 'Not synced yet';
                document.getElementById('dsSyncTimestamp').innerHTML = `<i class="fa fa-refresh"></i> Last synced: ${esc(syncAt)}`;
                if (data.sync_warning) {
                    showAlert('warning', 'Sync warning: ' + data.sync_warning);
                }
                renderAllTabs();
                updateDirtyCount();
            } catch (err) {
                showAlert('danger', 'Network error loading design settings.');
            }
        }

        async function saveChanges() {
            const changes = {};
            const loadedRevs = {};
            Object.keys(currentSettings).forEach(k => {
                const cur = currentSettings[k] ?? '';
                const ini = initialSettings[k] ?? '';
                if (cur !== ini) {
                    changes[k] = cur;
                    if (settingsMeta[k] && settingsMeta[k].revision_timestamp) {
                        loadedRevs[k] = settingsMeta[k].revision_timestamp;
                    }
                }
            });

            if (Object.keys(changes).length === 0) {
                showAlert('info', 'No settings were modified.');
                return;
            }

            const saveBtns = document.querySelectorAll('.js-ds-save-btn');
            saveBtns.forEach(b => { b.disabled = true; b.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...'; });

            try {
                const res = await fetch('api-design-settings.php?action=save', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ csrf_token: CSRF_TOKEN, changes, loaded_revisions: loadedRevs })
                });
                const data = await res.json();
                if (data.status === 'success') {
                    Object.entries(data.updated || {}).forEach(([k, info]) => {
                        initialSettings[k] = info.setting_value;
                        currentSettings[k] = info.setting_value;
                        if (settingsMeta[k]) settingsMeta[k].revision_timestamp = info.revision_timestamp;
                    });
                    updateDirtyCount();
                    showAlert('success', data.message || 'Design settings saved and synchronized.');
                } else if (data.status === 'conflict') {
                    showAlert('warning', (data.message || 'Conflict detected.') + ' Please click "Sync from Main BD" to load the latest remote values.');
                } else {
                    showAlert('danger', data.message || 'Failed to save changes.');
                }
            } catch (err) {
                showAlert('danger', 'Network error saving design settings.');
            } finally {
                saveBtns.forEach(b => { b.disabled = false; b.textContent = 'Save Changes'; });
            }
        }

        async function openMediaModal(targetField) {
            activeMediaField = targetField;
            $('#dsMediaModal').modal('show');
            const grid = document.getElementById('dsMediaGrid');
            grid.innerHTML = '<p class="text-muted">Loading media...</p>';
            try {
                const res = await fetch('api-design-settings.php?action=media_list', { credentials: 'same-origin' });
                const data = await res.json();
                const items = data.items || [];
                if (items.length === 0) {
                    grid.innerHTML = '<p class="text-muted">No images found.</p>';
                    return;
                }
                grid.innerHTML = items.map(it => `<div class="ds-media-item" data-path="${esc(it.path)}">
                    <img src="${esc(it.url)}" alt="${esc(it.name)}">
                    <span>${esc(it.name)}</span>
                </div>`).join('');
                grid.querySelectorAll('.ds-media-item').forEach(card => {
                    card.onclick = () => {
                        const p = card.getAttribute('data-path');
                        const inp = document.querySelector(`.ds-input[data-setting="${activeMediaField}"]`);
                        if (inp) {
                            inp.value = p;
                            inp.dispatchEvent(new Event('change'));
                        }
                        $('#dsMediaModal').modal('hide');
                    };
                });
            } catch (e) {
                grid.innerHTML = '<p class="text-danger">Failed to load media library.</p>';
            }
        }

        document.getElementById('dsMediaUploadBtn').addEventListener('click', async () => {
            const fileInput = document.getElementById('dsMediaFileInput');
            if (!fileInput.files || !fileInput.files[0]) {
                showAlert('warning', 'Please choose an image file first.');
                return;
            }
            const fd = new FormData();
            fd.append('csrf_token', CSRF_TOKEN);
            fd.append('image', fileInput.files[0]);
            const res = await fetch('api-design-settings.php?action=media_upload', { method: 'POST', credentials: 'same-origin', body: fd });
            const data = await res.json();
            if (data.status === 'success' && activeMediaField) {
                const inp = document.querySelector(`.ds-input[data-setting="${activeMediaField}"]`);
                if (inp) {
                    inp.value = data.path;
                    inp.dispatchEvent(new Event('change'));
                }
                $('#dsMediaModal').modal('hide');
                showAlert('info', data.warning || 'Image uploaded.');
            } else {
                showAlert('danger', data.message || 'Image upload failed.');
            }
        });

        document.getElementById('dsSyncBtn').addEventListener('click', async () => {
            const btn = document.getElementById('dsSyncBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Syncing...';
            try {
                const fd = new FormData();
                fd.append('csrf_token', CSRF_TOKEN);
                const res = await fetch('api-design-settings.php?action=sync_from_bd', { method: 'POST', credentials: 'same-origin', body: fd });
                const data = await res.json();
                if (data.status === 'success') {
                    await loadSettings(false);
                    showAlert('success', data.message || 'Synchronized from Main BD.');
                } else {
                    showAlert('danger', data.message || 'Sync failed.');
                }
            } catch (e) {
                showAlert('danger', 'Network error during Main BD sync.');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa fa-cloud-download"></i> Sync from Main BD';
            }
        });

        document.getElementById('dsKeywordSearch').addEventListener('input', (e) => {
            const q = e.target.value.trim().toLowerCase();
            document.querySelectorAll('.ds-accordion-card').forEach(card => {
                const items = card.querySelectorAll('.ds-field-item');
                if (!items.length) return;
                let anyMatch = false;
                items.forEach(it => {
                    const txt = (it.getAttribute('data-ds-search') || '').toLowerCase();
                    const match = (q === '' || txt.includes(q));
                    it.style.display = match ? '' : 'none';
                    if (match) anyMatch = true;
                });
                card.style.display = anyMatch ? '' : 'none';
                if (q !== '' && anyMatch) card.classList.add('open');
            });
        });

        loadSettings(false);
    })();
    </script>
</body>
</html>
