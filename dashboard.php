<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/admin_auth.php';

require_admin_login();
?>
<html data-theme="light">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
    <meta name="referrer" content="same-origin">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0">
    <title>StitchShe Administration Console</title>

    <!-- Preconnect -->
    <link rel="preconnect" href="https://www.optimizecdn.com" crossorigin="">
    <link rel="preconnect" href="https://stitchshe.directoryup.com" crossorgin="">
    <link rel="preconnect" href="https://widget.freshworks.com" crossorgin="">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="">
    <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin="">
    <link rel="preconnect" href="https://maps.gstatic.com" crossorigin="">
    <link rel="preconnect" href="https://maps.googleapis.com" crossorigin="">
    <link rel="preconnect" href="https://bdthumbs.com" crossorigin="">
    <link rel="dns-prefetch" href="https://bdthumbs.com">
    <link rel="preconnect" href="https://js.stripe.com" crossorigin="">
    <link rel="preconnect" href="https://m.stripe.network" crossorigin="">

    <!-- Google Fonts -->
    <link rel="stylesheet" onload="this.onload=null;this.removeAttribute('media');"
        href="https://fonts.googleapis.com/css?family=Quicksand:300,400,600,700,800,900&amp;display=swap">
    <noscript>
        <link rel="stylesheet"
            href="https://fonts.googleapis.com/css?family=Quicksand:300,400,600,700,800,900&display=swap">
    </noscript>

    <!-- Prefetch CSS -->
    <link rel="prefetch"
        href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/font-awesome/fonts/fontawesome-webfont.woff2?v=4.7.0"
        as="font" type="font/woff2" crossorigin="">
    <link rel="prefetch" href="https://widget.freshworks.com/widgetBase/static/media/frame.d7ae132c.css" as="style">
    <link rel="prefetch" href="https://www.optimizecdn.com/admin/css/daterangepicker.css" as="style">

    <!-- Prefetch JS -->
    <link rel="prefetch" href="https://www.optimizecdn.com/directory/js/jquery.min.extra.js" as="script">
    <link rel="prefetch" href="https://www.optimizecdn.com/directory/js/app.js" as="script">
    <link rel="prefetch"
        href="https://www.optimizecdn.com/directory/cdn/bootstrap/jquery-ui/1.10.4/js/jquery-ui-1.10.4.min.js"
        as="script">
    <link rel="prefetch" href="https://www.optimizecdn.com/directory/cdn/bootstrap/colorbox/jquery.colorbox.js"
        as="script">
    <link rel="prefetch"
        href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/autonumeric/1.9.41/autoNumeric.min.js"
        as="script">
    <link rel="prefetch" href="https://www.optimizecdn.com/admin/js/jquery.form.js" as="script">
    <link rel="prefetch" href="https://www.optimizecdn.com/admin/js/animatedcollapse.js" as="script">
    <link rel="prefetch" href="https://www.optimizecdn.com/admin/jquery.min.js" as="script">
    <link rel="prefetch" href="https://www.optimizecdn.com/admin/jquery.fancybox.min.js" as="script">
    <link rel="prefetch" href="https://widget.freshworks.com/widgets/12000000337.js" as="script">
    <link rel="prefetch" href="https://widget.freshworks.com/widgetBase/bootstrap.js" as="script">

    <link rel="prefetch" href="https://www.optimizecdn.com/admin/datatables/1.10.18/js/jquery.dataTables.min.js"
        as="script">
    <link rel="prefetch" href="https://www.optimizecdn.com/include/js/bulksystem.js?v=1.16" as="script">
    <link rel="prefetch" href="https://www.optimizecdn.com/admin/js/moment.min.js" as="script">
    <link rel="prefetch" href="https://www.optimizecdn.com/admin/js/daterangepicker.min.js" as="script">



    <!-- Critical CSS -->
    <link rel="stylesheet" href="https://www.optimizecdn.com/directory/cdn/bootstrap/dist/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="shell.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" type="text/css" href="styles.css">
    <link rel="stylesheet" type="text/css" href="styles_mobile.css">

    <!-- FontAwesome Icons -->
    <link rel="stylesheet" onload="this.onload=null;this.removeAttribute('media');"
        href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/font-awesome/css/font-awesome.min.css">
    <noscript>
        <link rel="stylesheet"
            href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/font-awesome/css/font-awesome.min.css">
    </noscript>
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preload" href="https://www.optimizecdn.com/admin/images/favicon.webp" as="image">

    <script src="https://www.optimizecdn.com/admin/jquery.min.js"></script>
    <script type="text/javascript" src="https://www.optimizecdn.com/directory/js/jquery.min.extra.js"></script>
    <script type="text/javascript" src="https://www.optimizecdn.com/directory/js/app.js"></script>
    <link rel="stylesheet" onload="this.onload=null;this.removeAttribute('media');"
        href="https://www.optimizecdn.com/admin/jquery.fancybox.min.css">
    <noscript>
        <link rel="stylesheet" href="https://www.optimizecdn.com/admin/jquery.fancybox.min.css">
    </noscript>
    <script src="https://www.optimizecdn.com/admin/jquery.fancybox.min.js"></script>
    <script async="" type="text/javascript" src="https://www.optimizecdn.com/admin/js/jquery.form.js"></script>
    <script
        src="https://www.optimizecdn.com/directory/cdn/bootstrap/jquery-ui/1.10.4/js/jquery-ui-1.10.4.min.js"></script>
    <script src="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/autonumeric/1.9.41/autoNumeric.min.js"
        crossorigin="anonymous"></script>
    <script src="https://www.optimizecdn.com/directory/cdn/bootstrap/dist/js/bootstrap.min.js"></script>
    <script type="text/javascript"
        src="https://www.optimizecdn.com/directory/cdn/bootstrap/bootbox/bootbox.min.js"></script>
    <script src="https://www.optimizecdn.com/directory/cdn/bootstrap/colorbox/jquery.colorbox.js"></script>
    <script>
        // Safe stubs for UI handlers (logic removed)
        window.loadAjaxWidget = function () { };
        window.inAppPurchase = function () { };
        window.closeInAppModal = function () {
            var o = document.getElementById('iapOverlay'), m = document.getElementById('iapModal');
            if (o) o.style.display = 'none';
            if (m) m.style.display = 'none';
        };
        window.openInAppModal = function () { };
        window.open_popup = function (url) { window.open(url, '_blank'); };
        window.unblockEmail = function () { };
        window.loadDateRangePickerJs = function () { };
        window.trimKeyWordSearch = function () { };
        window.swal = function () { };
        $(function () {
            if ($.fn.popover) { $('[data-toggle="popover"]').popover(); }
            $(document).on('click', '.close-banner-click, .close-sumo-banner', function (e) {
                e.preventDefault();
                $(this).closest('div').slideUp();
            });
        });
    </script>


    <style>
        #sortable {
            list-style-type: none;
            margin: 0;
            padding: 0;
            width: 100%;
            cursor: move;
            cursor: pointer;
        }

        #sortable li {
            height: auto;
            cursor: move;
            cursor: pointer;
        }
    </style>


    
    <link rel="stylesheet" onload="this.onload=null;this.removeAttribute('media');"
        href="https://www.optimizecdn.com/admin/jquery-autocomplete/jquery.autocomplete.css">
    <noscript>
        <link rel="stylesheet" href="https://www.optimizecdn.com/admin/jquery-autocomplete/jquery.autocomplete.css">
    </noscript>

    
    <link rel="stylesheet" onload="this.onload=null;this.removeAttribute('media');"
        href="https://www.optimizecdn.com/directory/cdn/bootstrap/select2/select2.css">
    <noscript>
        <link rel="stylesheet" href="https://www.optimizecdn.com/directory/cdn/bootstrap/select2/select2.css">
    </noscript>

    
    <link rel="stylesheet" onload="this.onload=null;this.removeAttribute('media');"
        href="https://www.optimizecdn.com/directory/cdn/bootstrap/sweetalert/sweetalert2/dist/sweetalert2.css">
    <noscript>
        <link rel="stylesheet"
            href="https://www.optimizecdn.com/directory/cdn/bootstrap/sweetalert/sweetalert2/dist/sweetalert2.css">
    </noscript>

    
    <style>
        .close-banner {
            color: #fff;
            padding: 1px !important;
            position: absolute;
            top: 1px;
            right: 2px;
            font-size: 12px;
        }
    </style>
    <!-- ── In-App Purchase modal (new flow). Loads the admin-whmcs2-inapp-checkout
             widget in an iframe. Used for LEGACY platforms; the new boost platforms (21-23)
             use the dashboard slider boost system instead. Mirrors the Change-Plan
             modal pattern (overlay + iframe + postMessage refresh). ── -->
    <link id="freshworks-frame-styles" rel="stylesheet"
        href="https://widget.freshworks.com/widgetBase/static/media/frame.d7ae132c.css">
    <link rel="preconnect" href="https://www.chatbase.co">
    <link rel="preconnect" href="https://www.chatbase.co" crossorigin="anonymous">
    
    <style id="cb-notif-scrollbar-style">
        [data-cb-notif-list]::-webkit-scrollbar {
            width: 8px
        }

        [data-cb-notif-list]::-webkit-scrollbar-thumb {
            background: rgba(0, 0, 0, .35);
            border-radius: 4px
        }

        [data-cb-notif-list]::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, .08);
            border-radius: 4px
        }

        [data-cb-notif-list]:focus-visible {
            outline: 2px solid #2563eb;
            outline-offset: 2px
        }
    </style>
</head>

<body id="body" class="body ">
    <div id="iapOverlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:99998;"></div>
    <div id="iapModal"
        style="display:none;position:fixed;inset:0;z-index:99999;align-items:center;justify-content:center;padding:24px;">
        <div
            style="position:relative;width:100%;max-width:860px;height:auto;max-height:92vh;background:#fff;border-radius:14px;box-shadow:0 20px 50px rgba(0,0,0,.4);display:flex;flex-direction:column;overflow:hidden;">
            <!-- No modal header — the iframe IS the content. Just a floating
                     close button overlaid on the top-right of the iframe. The
                     iframe auto-reports its content height so the modal fits. -->
            <button type="button" onclick="closeInAppModal();" title="Close"
                style="position:absolute;top:10px;right:12px;z-index:6;border:0;background:rgba(255,255,255,.85);width:30px;height:30px;border-radius:50%;cursor:pointer;font-size:14px;color:#334155;box-shadow:0 1px 4px rgba(0,0,0,.15);">×</button>
            <!-- Hidden holders kept so the title/site postMessage handler is a no-op-safe. -->
            <div id="iapTitle" style="display:none;"></div>
            <div id="iapSubtitle" style="display:none;"></div>
            <!-- Body shrink-wraps the iframe (no flex:1) so the modal fits the
                     content. The iframe height is set precisely from the widget's
                     reported content height (bd_inapp_height). -->
            <div style="position:relative;overflow:hidden;">
                <div id="iapLoading"
                    style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:#fff;min-height:240px;">
                    <div style="text-align:center;color:#64748b;font-size:14px;"><i class="fa fa-spinner fa-spin"
                            style="font-size:24px;display:block;margin-bottom:8px;"></i>Loading…</div>
                </div>
                <iframe id="iapIframe" style="width:100%;height:240px;border:0;display:none;"
                    title="In-App Purchase"></iframe>
            </div>
        </div>
    </div>

    



    <link rel="shortcut icon" href="https://www.optimizecdn.com/admin/images/favicon.webp">


    <link rel="preload"
        href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/font-awesome/css/font-awesome.min.css"
        as="style">
    <link rel="preload" href="https://www.optimizecdn.com/admin/images/admin-loading-icon.gif" as="image">
    <style>
        .row .dataTables_filter::before,
        .row .table-top-filter::before,
        .row #example_filter::before,
        .row .dataTables_filter:not(#results-table_wrapper .dataTables_filter):not(#variable_map_wrapper .dataTables_filter)::before {
            left: 55px !important;
            top: 8px !important;
        }

        .column-container .dataTables_filter::before,
        .column-container .table-top-filter::before,
        .column-container #example_filter::before,
        .column-container .dataTables_filter:not(#results-table_wrapper .dataTables_filter):not(#variable_map_wrapper .dataTables_filter)::before {
            left: 71px !important;
            top: 4px !important;
            position: relative !important;
        }

        .column-container .dataTables_wrapper .dataTables_filter input {
            background-color: #fff !important;
        }

        .column-container .dataTables_filter {
            top: 0px !important;
            position: relative !important;
        }

        .tab-pane .dataTables_filter {
            top: 0px !important;
        }

        .col-md-12 .dataTables_filter,
        .col-md-12 #example_filter,
        .col-md-12 .dataTables_filter:not(#results-table_wrapper .dataTables_filter):not(#results-table_wrapper .dataTables_filter):not(#table-header-module .dataTables_filter):not(#variable_map_filter) {
            position: relative !important;
        }

        .tab-pane .dataTables_filter::before,
        .tab-pane .table-top-filter::before,
        .tab-pane #example_filter::before,
        .tab-pane .dataTables_filter:not(#results-table_wrapper .dataTables_filter):not(#variable_map_wrapper .dataTables_filter)::before {
            left: 55px !important;
            top: 8px !important;
        }
    </style>
    <script>document.documentElement.setAttribute('data-theme', 'light');</script>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;display=swap">


    <div id="notification2"></div>
    <div class="top_menu bd:shell-top ">
        <div class="top_menu_left bd:shell-top-left">

            <button type="button" class="bd:shell-menu-btn" data-shell-menu="" aria-label="Open menu"
                aria-expanded="true"><i class="bi bi-list"></i></button>
            <a class="switch-website-link bd:shell-top-link" href="/admin/websiteDashboard.php?tab=1" target="_self"
                onclick="event.stopImmediatePropagation();">
                <i class="bi bi-arrow-left-circle fa-fw"></i>
                <span>Switch Website</span>
            </a>
            <div class="clear"></div>
        </div>

        <!-- Universal Search Widget -->

        <!-- Universal Search Container -->
        <div class="bd-universal-search" id="universalSearchContainer">
            <!-- Table Filter Dropdown -->
            <div class="universal-search-filter-wrapper">
                <select class="universal-search-filter" id="universalSearchFilter"
                    aria-label="Filter search by table type">
                    <option value="all" data-icon="bi bi-list-ul">All</option>
                    <option value="Members" data-icon="bi bi-person-circle">Members</option>
                    <option value="Single Photo Posts" data-icon="bi bi-image">Single Photo Posts</option>
                    <option value="Multi Photo Posts" data-icon="bi bi-images">Multi Photo Posts</option>
                    <option value="Reviews" data-icon="bi bi-star">Reviews</option>
                    <option value="Leads" data-icon="bi bi-chat-dots">Leads</option>
                    <option value="Form Inquiries" data-icon="bi bi-envelope-check">Form Inquiries</option>
                    <option value="Membership Plans" data-icon="bi bi-bar-chart">Membership Plans</option>
                    <option value="Widgets" data-icon="bi bi-puzzle">Widgets</option>
                    <option value="Sidebars" data-icon="bi bi-layout-sidebar">Sidebars</option>
                    <option value="Menus" data-icon="bi bi-list">Menus</option>
                    <option value="Post Settings" data-icon="bi bi-gear">Post Settings</option>
                    <option value="Forms" data-icon="bi bi-file-earmark-text">Forms</option>
                </select>
                <i class="universal-search-filter-icon bi bi-chevron-down"></i>
            </div>

            <!-- Main Search Container -->
            <div class="universal-search-main" role="search">
                <!-- Search Input -->
                <input type="text" class="universal-search-input" id="universalSearchInput"
                    placeholder="Search Website..." autocomplete="off" aria-label="Search Website..." role="searchbox"
                    data-bdx-clear="" title="Press Ctrl+K to focus search" data-original-placeholder="Search Website..."
                    data-bdx-clearable=""><button type="button" tabindex="-1" class="bd:input-clear" title="Clear"
                    aria-label="Clear"><i class="bi bi-x" aria-hidden="true"></i></button>

                <!-- Search Icon -->
                <i class="universal-search-icon bi bi-search" id="universalSearchIcon"></i>

                <!-- Loading Spinner -->
                <i class="universal-search-loading bi bi-arrow-clockwise" id="universalSearchLoading"></i>

                <!-- Search Results Dropdown -->
                <div class="universal-search-results" id="universalSearchResults" role="listbox">
                    <!-- Results will be populated here via AJAX -->
                </div>
            </div>
        </div>

        


        <div class="top_menu_right bd:shell-top-right">
            <div class="quick_links bd:shell-top-links">

                <div class="bdx bd:shell-account hidden_mobile" id="adminMyAccountWrapper" style="position: relative;">
                    <button type="button" aria-haspopup="menu" aria-expanded="false" id="adminMyAccountBtn" class="my-account-trigger-btn">
                        <i class="bi bi-person-circle" aria-hidden="true"></i><span>My Account</span><i
                            class="bi bi-chevron-down bd:menu-caret" aria-hidden="true"></i>
                    </button>
                    <div class="bd:menu my-account-dropdown-panel" id="adminMyAccountDropdown" role="menu" aria-label="My Account" style="display: none;">
                        <div class="bd:shell-account-head">
                            <i class="bi bi-person" aria-hidden="true"></i><span><small>Signed in
                                    as</small><strong><?= htmlspecialchars(get_admin_email()) ?></strong></span>
                        </div>
                        <div class="bd:menu-sep" role="separator"></div>
                        <a href="http://localhost/CloneBD-Site-58413/home.php" target="_blank" role="menuitem" class="bd:menu-item"><i class="bi bi-grid"
                                aria-hidden="true"></i><span>View My Websites</span></a>
                        <a href="https://ww2.managemydirectory.com/admin/websiteDashboard.php?view=tickets" target="_blank" role="menuitem" class="bd:menu-item"><i
                                class="bi bi-life-preserver" aria-hidden="true"></i><span>View My Tickets</span></a>
                        <a href="https://ww2.managemydirectory.com/admin/websiteDashboard.php?view=tickets&amp;action=new" target="_blank" role="menuitem"
                            class="bd:menu-item"><i class="bi bi-plus-circle" aria-hidden="true"></i><span>Create New
                                Ticket</span></a>
                        <div class="bd:menu-sep" role="separator"></div>
                        <a href="https://www.brilliantdirectories.com/refer-a-friend" target="_blank" rel="noopener"
                            role="menuitem" class="bd:menu-item bd:shell-account-refer"><i class="bi bi-gift"
                                aria-hidden="true"></i><span>Refer Friends &amp; Earn 50%</span></a>
                        <div class="bd:menu-sep" role="separator"></div>
                        <a href="/CloneBD-Site-58413/admin/logout.php" role="menuitem"
                            class="bd:menu-item header-logout-link"><i class="bi bi-box-arrow-right"
                                aria-hidden="true"></i><span>Sign Out</span></a>
                    </div>
                </div>

                <a class="hidden_mobile header-button-link bd:shell-top-action bd:shell-top-action-signature"
                    data-bdx-visual-ignore="V05" data-bdx-external=""
                    href="http://localhost/CloneBD-Site-58413/home.php"
                    target="_blank">
                    <span>
                        Visit Website
                        <i class="bi bi-box-arrow-up-right"></i>
                    </span>
                </a>

                <!-- Global CREATE actions dropdown - renders permission-based Create buttons (Member, Post, Invoice, Coupon) -->
                <div class="action-links-container header-create-actions bd:shell-quick">
                    <span><i class="bi bi-stars"></i><span>Quick Create</span><i
                            class="bi bi-chevron-down dropdown_toggle"></i></span>

                    <div class="action-links position-left">
                        <a href="/admin/createActionWizard.php?wizard=member" class="popup-fullscreen" data-hue="blue">
                            <i class="bi bi-person-fill-add"></i>
                            <span>
                                Add New Member
                                <span class="blurb">Set up a new member account</span>
                            </span>
                        </a>
                        <a href="/admin/createActionWizard.php?wizard=newsletter" class="popup-fullscreen"
                            data-hue="pink">
                            <i class="bi bi-send-fill"></i>
                            <span>
                                Create Newsletter
                                <span class="blurb">Send bulk email to members</span>
                            </span>
                        </a>
                        <a href="/admin/createActionWizard.php?wizard=invoice" class="popup-fullscreen"
                            data-hue="green">
                            <i class="bi bi-calculator"></i>
                            <span>
                                Create Invoice
                                <span class="blurb">Bill a member for payment</span>
                            </span>
                        </a>
                        <a href="/admin/createActionWizard.php?wizard=post" class="popup-fullscreen" data-hue="violet">
                            <i class="bi bi-pencil-square"></i>
                            <span>
                                Create Post
                                <span class="blurb">Publish a new article or blog</span>
                            </span>
                        </a>
                        <a href="/admin/createActionWizard.php?wizard=webpage" class="popup-fullscreen"
                            data-hue="brand">
                            <i class="bi bi-file-earmark-image"></i>
                            <span>
                                Create Web Page
                                <span class="blurb">Build page with SEO content</span>
                            </span>
                        </a>
                        <a href="/admin/createActionWizard.php?wizard=coupon" class="popup-fullscreen" data-hue="amber">
                            <i class="bi bi-tag"></i>
                            <span>
                                Create Coupon Code
                                <span class="blurb">Set up a discount code</span>
                            </span>
                        </a>
                    </div>
                </div>




            </div>
        </div>
    </div>
    <style>
        /* The only per-site style in the admin frame: the site's own logo colors (custom_5/custom_6) behind the sidebar logo from widget "Admin - Header - My Websites Dropdown"; layout is in bdx shell.css. */
        .main_sidemenu li.website-details .the-logo-image {
            --bd-site-logo-bg: rgb(250, 250, 250);
            --bd-site-logo-fg: #397aa2;
        }

        /* ==========================================================================
           Sidebar Submenus (Flyout Dropdown on Hover matching Brilliant Directories exactly)
           Extracted from reference image: media_1793010284678.png
           ========================================================================== */
        .main_sidemenu > ul > li {
            position: relative !important;
        }

        .main_sidemenu > ul > li > ul {
            display: none !important;
            position: absolute !important;
            left: 100% !important;
            top: 0 !important;
            min-width: 200px !important;
            width: max-content !important;
            max-width: 240px !important;
            background: #28292b !important; /* Exact pixel sampled dark charcoal from reference: rgb(40, 41, 43) */
            border-radius: 8px !important;
            border: 1px solid rgba(255, 255, 255, 0.05) !important;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.45), 0 3px 8px rgba(0, 0, 0, 0.25) !important;
            padding: 7px 0 !important;
            margin: 0 !important;
            list-style: none !important;
            z-index: 1050 !important;
            pointer-events: auto !important;
        }

        /* Invisible bridge so mouse moving to flyout never drops hover */
        .main_sidemenu > ul > li > ul::before {
            content: '' !important;
            position: absolute !important;
            top: 0 !important;
            left: -15px !important;
            width: 20px !important;
            height: 100% !important;
            background: transparent !important;
        }

        /* Open on hover of parent li OR when .hover-active / .open class is active */
        .main_sidemenu > ul > li:hover > ul,
        .main_sidemenu > ul > li.hover-active > ul {
            display: block !important;
            animation: bdFlyoutFadeIn 0.12s ease-out !important;
        }

        @keyframes bdFlyoutFadeIn {
            from {
                opacity: 0;
                transform: translateX(-4px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .main_sidemenu > ul > li > ul > li {
            margin: 0 !important;
            padding: 0 !important;
            list-style: none !important;
            display: block !important;
            border: none !important;
        }

        .main_sidemenu > ul > li > ul > li > a {
            display: flex !important;
            align-items: center !important;
            justify-content: flex-start !important;
            gap: 8px !important;
            padding: 6.5px 16px !important;
            color: #b6b9bf !important; /* Exact extracted text color: rgb(182, 185, 191) */
            text-decoration: none !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            line-height: 1.4 !important;
            white-space: nowrap !important;
            transition: background 0.12s ease, color 0.12s ease !important;
            background: transparent !important;
            border: none !important;
        }

        .main_sidemenu > ul > li > ul > li > a i.fa,
        .main_sidemenu > ul > li > ul > li > a i.bi {
            font-size: 13px !important;
            width: 15px !important;
            text-align: center !important;
            margin-right: 2px !important;
            flex-shrink: 0 !important;
            color: #9aa0a6 !important;
            display: inline-block !important;
        }

        .main_sidemenu > ul > li > ul > li > a:hover {
            color: #ffffff !important;
            background: #34363a !important; /* Lighter charcoal hover highlight from reference */
        }

        .main_sidemenu > ul > li > ul > li > a:hover i.fa,
        .main_sidemenu > ul > li > ul > li > a:hover i.bi {
            color: #ffffff !important;
        }

        /* Star Badge (Business Data) - Soft teal/mint circle with white star */
        .main_sidemenu > ul > li > ul > li > a .bd\:shell-count-star,
        .main_sidemenu > ul > li > ul > li > a .badge.bd\:shell-count-star,
        .main_sidemenu > ul > li > ul > li > a [class*="shell-count-star"],
        .main_sidemenu > ul > li > ul > li > a .badge:has(.fa-star) {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            width: 17px !important;
            height: 17px !important;
            min-width: 17px !important;
            max-width: 17px !important;
            padding: 0 !important;
            border-radius: 50% !important;
            background-color: #63b39f !important; /* Extracted soft teal/mint: rgb(124, 196, 181) */
            color: #ffffff !important;
            margin-left: auto !important;
            border: none !important;
            box-shadow: none !important;
            font-size: 0 !important;
        }

        .main_sidemenu > ul > li > ul > li > a .bd\:shell-count-star i,
        .main_sidemenu > ul > li > ul > li > a .badge.bd\:shell-count-star i,
        .main_sidemenu > ul > li > ul > li > a [class*="shell-count-star"] i,
        .main_sidemenu > ul > li > ul > li > a .badge:has(.fa-star) i {
            font-size: 8.5px !important;
            width: auto !important;
            color: #ffffff !important;
            margin: 0 !important;
            line-height: 1 !important;
            display: inline-block !important;
        }

        /* Numeric Count Badges (e.g. Leads [2], Reviews [1], Inbox [16]) */
        .main_sidemenu > ul > li > ul > li > a .badge:not([class*="shell-count-star"]):not(:has(.fa-star)) {
            display: inline-block !important;
            background-color: #c58138 !important;
            color: #ffffff !important;
            font-size: 11px !important;
            font-weight: 700 !important;
            line-height: 1 !important;
            padding: 2.5px 6px !important;
            border-radius: 10px !important;
            margin-left: auto !important;
            border: none !important;
        }

        /* Highlight parent row when hovering either the row or its flyout */
        .main_sidemenu > ul > li:not(.website-details):hover > a,
        .main_sidemenu > ul > li:not(.website-details).hover-active > a {
            background: #28292b !important;
            color: #ffffff !important;
        }

        .main_sidemenu > ul > li:not(.website-details):hover > a i,
        .main_sidemenu > ul > li:not(.website-details).hover-active > a i {
            color: #ffffff !important;
        }

        .main_sidemenu > ul > li:not(.website-details):hover > .toggle,
        .main_sidemenu > ul > li:not(.website-details).hover-active > .toggle {
            color: #ffffff !important;
        }
    </style>
    <div class="main_sidemenu bdx bd:shell-side open" data-shell-side="" role="navigation" aria-label="Admin menu">



        <ul>


            <li class="closed website-details">
                <img class="the-brand-image the-logo-image"
                    src="https://stitchshe.directoryup.com/images/logo-1790645318-9085.png" alt="StitchShe">

                <ul>
                    <li class="the-website-name">
                        StitchShe </li>
                    <li>
                        Website Status
                        <span class="bd:chip bd:chip-dot bd:tone-success">Active</span>
                    </li>
                    <li class="website-id">
                        Website ID
                        <span>#58413</span>
                    </li>
                    <li>
                        Website Plan
                        <span>Lifetime Plan</span>
                    </li>
                    <li>
                        URL
                        <span title="stitchshe.directoryup.com">stitchshe.directoryup.com</span>
                    </li>
                </ul>
            </li>

            <li class="closed ">
                <a href="dashboard.php">
                    <i class="bi bi-house fa-fw"></i>
                    <span>Dashboard</span>
                </a>
                <i class="fa fa-angle-right toggle" id="dashboard_m" role="button" tabindex="0"
                    aria-label="Show Dashboard links" aria-expanded="false"></i>
                <ul>
                    <li>
                        <a href="dashboard.php">Go To Dashboard</a>
                    </li>
                    <li class="">
                        <a href="/admin/addonStatus.php">Manage Add-Ons</a>
                    </li>
                    <li class="">
                        <a href="/admin/websiteActivity.php">Activity Tracker</a>
                    </li>
                    <li>
                        <a href="https://stitchshe.directoryup.com/home?bdt=a1luSHFxZkFkRmJhcGtjRFFyYTU5eXQ3VlAyUjhYdkpLV0YyNHhkMEJ5MlBIalB1OFpQWkZNT0lkbndzS3pjaGxmSTI1TXdTdlZwTzRLckMyOVd6dkIvSjJxL3czQXpIVmJNd2toR3gyNm1wU3NZdGU5a3NraHJvaEQxUHgycXlZRHVhc0Fxd1RTVmx5ZHFFSisxNFlwc0RhZ2hYMDZkd0dSNGQvcjQ1TkNwV0l3NUlNZkk1SjlNNUZPVHlwS1VNa1JWcXI1VGcweFh5NXlmWFNlZ0FDVXJWeXBUaVdjTFA2RDdUZWhvMlhXWFFZUk5MclZVRlRxRWtSRXNtMTRmbDBEQ3h0RHdtZVJsYkUzU3B6WEcrcS9vZ2dzTzkvdjJmSkVFV1d4aDhSTUZoRmxIYnF5N2ptZ1JrQzA2QlQ5bmU=|||caff93fbe3c7740400968af1a357e4d93cfa1b35b255a59ef0e56e0faa53a0ab&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                            target="_blank">Visit My Website</a>

                    </li>
                    <li>
                        <a href="/admin/viewWebsites.php?resetcache=1&amp;noheader=1&amp;newsite=58413"
                            class="admin-refresh-cache-dashboard-menu">
                            <i class="bi bi-arrow-clockwise"></i>
                            Refresh Live Site
                        </a>
                    </li>
                </ul>
            </li>

            <li class="closed ">
                <a href="/admin/viewMembers.php">
                    <i class="bi bi-people fa-fw"></i>
                    <span>My Members</span>
                </a>
                <i class="fa fa-angle-right toggle" id="members_m" role="button" tabindex="0"
                    aria-label="Show My Members links" aria-expanded="false"></i>
                <ul>
                    <li class="">
                        <a href="<?= htmlspecialchars((function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413') . '/viewMembers.php', ENT_QUOTES, 'UTF-8') ?>">
                            Search Members
                        </a>
                    </li>

                    <li class="">
                        <a href="websiteServices.php">Member Categories</a>
                    </li>
                    <li class="">
                        <a href="/admin/smartlists">Smart Lists &amp; Tags</a>
                    </li>


                    <li class="">
                        <a href="/admin/photoLogoResizer.php"><i class="fa fa-user-circle-o"></i> Member Images</a>
                    </li>
                    <li class="">
                        <a href="/admin/importContacts.php"><i class="fa fa-plus"></i> Import Members</a>
                    </li>
                    <li class="">
                        <a href="/admin/import-data">
                            <i class="fa fa-location-arrow"></i>
                            Business Data
                            <span class="badge bd:shell-count bd:shell-count-star">
                                <i class="fa fa-star"></i>
                            </span>
                        </a>
                    </li>
                </ul>
            </li>


            <li class="closed ">
                <a href="/admin/contentManage.php">
                    <i class="bi bi-folder2-open fa-fw"></i>
                    <span>My Content</span> </a>
                <i class="fa fa-angle-right toggle" id="content_m" role="button" tabindex="0"
                    aria-label="Show My Content links" aria-expanded="false"></i>
                <ul>
                    <li class="">
                        <a href="/admin/contentManage.php">Web Page Builder</a>
                    </li>

                    <li class="">

                        <a href="/admin/viewPosts.php">Manage Posts </a>
                    </li>

                    <li class="">
                        <a href="postTypes.php?form_name=data_categories&amp;method=View">Edit Post Settings</a>
                    </li>

                    <li class="">
                        <a href="/admin/contentManage.php?template_type=main">SEO Templates</a>
                    </li>

                    <li class="">
                        <a href="/admin/imageFileManager.php">Media Manager</a>
                    </li>
                </ul>
            </li>

            <li class="closed ">
                <a href="/admin/viewUserLeads.php">
                    <i aria-hidden="true" class="bi bi-chat-dots fa-fw"></i>
                    <span>Interactions</span> </a>
                <i class="fa fa-angle-right toggle" id="leads_m" role="button" tabindex="0"
                    aria-label="Show Interactions links" aria-expanded="false"></i>
                <ul>

                    <li class="openedMatchLeads ">
                        <a href="/admin/viewUserLeads.php">
                            Member Leads <span class="badge bd:shell-count">2</span> </a>
                    </li>

                    <li class="">
                        <a href="/admin/memberReviews.php">Member Reviews <span
                                class="badge bd:shell-count">1</span></a>
                    </li>

                    <li class="">
                        <a href="/admin/memberComments.php">Post Comments </a>
                    </li>
                    <li class=""><a href="manageChatMessages.php">Private Chats</a></li>
                </ul>
            </li>

            <li class="closed ">

                <a href="/admin/membershipLevels.php">
                    <i class="bi bi-bar-chart fa-fw"></i>
                    <span>Finance</span>
                </a>
                <i class="fa fa-angle-right toggle" id="finance_m" role="button" tabindex="0"
                    aria-label="Show Finance links" aria-expanded="false"></i>
                <ul>

                    <li class="">
                        <a href="membershipLevels.php">Membership Plans</a>
                    </li>
                    <li class="">
                        <a href="/admin/billingHistory.php">Transaction History</a>
                    </li>
                    <li class="">
                        <a href="/admin/billingSubscriptions.php">Search Subscriptions</a>
                    </li>
                    <li class="">
                        <a href="/admin/billingPromotions.php">Coupon Codes</a>
                    </li>
                    <li class="">
                        <a href="/admin/paymentSettings.php">Payment Settings</a>
                    </li>
                    <li class="">
                        <a href="/admin/manageOffers.php"><i class="fa fa-tag"></i> Manage Offers <span
                                class="badge bd:shell-count bd:shell-count-star"><i class="fa fa-star"></i></span></a>
                    </li>
                </ul>
            </li>

            <li class="closed ">
                <a href="/admin/viewInquiries.php">
                    <i class="bi bi-envelope-check fa-fw"></i>
                    <span>Emails</span> </a>
                <i class="fa fa-angle-right toggle" id="email_m" role="button" tabindex="0"
                    aria-label="Show Emails links" aria-expanded="false"></i>
                <ul>
                    <li class="">
                        <a href="/admin/viewInquiries.php">
                            Forms Inbox <span class="badge bd:shell-count">16</span> </a>
                    </li>
                    <li class="">
                        <a href="/admin/emailOutbox.php">
                            Email Outbox
                        </a>
                    </li>
                    <li>
                        <a href="/admin/emailCompose.php?noheader=1&amp;email_from=StitchShe@stitchshe.directoryup.com&amp;name_from=StitchShe&amp;select2=0"
                            class="popup-email">
                            Compose Email
                        </a>
                    </li>
                    <li class="">
                        <a href="emailTemplates.php">Email Templates</a>
                    </li>

                    <li class="">
                        <a href="/admin/sendNewsletter.php">Send Newsletter</a>
                    </li>

                    <li class="">
                        <a href="/admin/emailManager.php">Email Accounts</a>
                    </li>


                    <li class="">
                        <a href="/admin/viewContacts.php">View Contacts</a>
                    </li>

                </ul>
            </li>
            <li class="closed ">
                <a href="/CloneBD-Site-58413/formViewWidgets.php?form_name=widgets&amp;method=View">
                    <i class="bi bi-tools fa-fw"></i>
                    <span>Toolbox</span>
                </a>
                <i class="fa fa-angle-right toggle" id="toolbox_m" role="button" tabindex="0"
                    aria-label="Show Toolbox links" aria-expanded="false"></i>
                <ul>
                    <li class="">
                        <a href="widgets-upload.php">Widgets Upload</a>
                    </li>
                    <li class="">
                        <a href="/CloneBD-Site-58413/formViewWidgets.php?form_name=widgets&amp;method=View">Widget Manager</a>
                    </li>

                    <li class="">
                        <a href="/admin/sidebarManager.php">Sidebar Manager</a>
                    </li>

                    <li class="">
                        <a href="/admin/menuBuilder.php">Menu Manager</a>
                    </li>

                    <li class="">
                        <a href="formBuilder.php">Form Manager</a>
                    </li>

                    <li class="sidemenu-add-on "><a href="sitemapGenerator.php">Sitemap Generator</a></li>
                </ul>
            </li>

            <li class="closed ">
                <a href="/admin/viewWebsites.php">
                    <i class="bi bi-gear fa-fw"></i>
                    <span>Settings </span>
                </a>
                <i class="fa fa-angle-right toggle" id="settings_m" role="button" tabindex="0"
                    aria-label="Show Settings links" aria-expanded="false"></i>
                <ul>
                    <li class="">
                        <a href="/admin/viewWebsites.php">General Settings</a>
                    </li>

                    <li class="">
                        <a href="/admin/websiteLayout.php">
                            Design Settings
                        </a>
                    </li>

                    <li class="">
                        <a href="/admin/domainManager.php">Domain Manager </a>
                    </li>

                    <li class="">
                        <a href="/admin/usersManage.php">Admin Accounts</a>
                    </li>



                    <li class="">
                        <a href="/admin/textLabels.php">Text Labels</a>
                    </li>


                    <li class="">
                        <a href="/admin/advancedSettings.php">Advanced Settings</a>
                    </li>


                </ul>
            </li>

            <li class="closed ">
                <a href="#">
                    <i class="bi bi-plugin fa-fw"></i>
                    <span>Plugins</span>
                </a>
                <i class="fa fa-angle-right toggle" id="developers_m" role="button" tabindex="0"
                    aria-label="Show Plugins links" aria-expanded="false"></i>
                <ul>
                    <li class="">
                        <a href="/admin/go.php?widget=test123">Lavanya plugin</a>
                    </li>
                    <li class="">
                        <a href="/admin/go.php?widget=member">Members</a>
                    </li>
                    <li class="">
                        <a href="/admin/go.php?widget=lead12">Zoholead</a>
                    </li>
                </ul>
            </li>
            <li class="closed ">
                <a href="/admin/devTools.php">
                    <i class="bi bi-grid fa-fw"></i>
                    <span>Developer Hub</span>
                </a>
            </li>


            <li class="closed toggle_button">
                <a role="button" tabindex="0" title="Collapse or expand the menu" aria-pressed="false">
                    <i class="bi bi-layout-sidebar fa-fw"></i>
                    <span>Collapse</span>
                </a>
            </li>

        </ul>

    </div>
    <a href="#" class="scrollup bd:shell-scrollup" aria-label="Back to top"><i class="fa fa-angle-up"></i></a>
    <script>
        function getCookie(cname) {
            var name = cname + "=";
            var decodedCookie = decodeURIComponent(document.cookie);
            var ca = decodedCookie.split(';');
            for (var i = 0; i < ca.length; i++) {
                var c = ca[i];
                while (c.charAt(0) == ' ') {
                    c = c.substring(1);
                }
                if (c.indexOf(name) == 0) {
                    return c.substring(name.length, c.length);
                }
            }
            return "";
        }

        $(document).ready(function () {
            $('.toggle_button a').click(function (e) {
                e.preventDefault();
                $('.body_container').toggleClass('menu_open');
                $('.main_sidemenu').toggleClass('open');
                $('.toggle_button i').toggleClass('left');

                if (getCookie('sidemenu_toggled') == "1") {
                    document.cookie = "sidemenu_toggled=0";
                } else {
                    document.cookie = "sidemenu_toggled=1";
                }
            });
            /*
            $('.main_sidemenu > ul > li').click(function(){
                var menu_id = $(this).find('.toggle').attr('id');
                $(this).toggleClass("open", 350, "swing");
                $('.toggle').addClass('click-disabled');
                setTimeout(function(){ $('.toggle').removeClass('click-disabled'); }, 500);
                $('.main_sidemenu > ul > li').each(function(){
                    var li_state = $(this).attr('class');
                    var current_item = $(this).find('.toggle').attr('id');
                    if (li_state.indexOf('open') != -1 && current_item != menu_id){
                        $(this).toggleClass("open", 350, "swing");
                    }
                });
            });
            */

            /* Plain class toggles only: jQuery UI toggleClass(cls, ms) snapshots every style of the section and applies the class only when its animation ends. */
            $('.main_sidemenu .toggle').click(function () {
                var $item = $(this).parent();
                $item.siblings('.open').removeClass('open');
                $item.toggleClass('open');
            });

            /* ==============================================================
               Sidebar Flyout Dropdown Hover Controller (Exact Brilliant Directories style)
               ============================================================== */
            (function () {
                var hideTimer = null;
                var $activeItem = null;

                function openFlyout($li) {
                    if (hideTimer) {
                        clearTimeout(hideTimer);
                        hideTimer = null;
                    }
                    if ($activeItem && $activeItem[0] !== $li[0]) {
                        $activeItem.removeClass('hover-active');
                    }
                    $activeItem = $li;
                    $li.addClass('hover-active');

                    var $sub = $li.children('ul');
                    if ($sub.length) {
                        // Position check: prevent overflow off the bottom of the window
                        var liOffset = $li.offset();
                        var winH = $(window).height();
                        var scrollT = $(window).scrollTop();
                        var subH = $sub.outerHeight() || 210;

                        if (liOffset && (liOffset.top + subH > winH + scrollT - 10)) {
                            var overflowDiff = (liOffset.top + subH) - (winH + scrollT - 10);
                            $sub.css('top', '-' + Math.min(overflowDiff, Math.max(0, liOffset.top - 50)) + 'px');
                        } else {
                            $sub.css('top', '0px');
                        }
                    }
                }

                function scheduleClose($li) {
                    if (hideTimer) clearTimeout(hideTimer);
                    hideTimer = setTimeout(function () {
                        if ($activeItem) {
                            $activeItem.removeClass('hover-active');
                            $activeItem.children('ul').css('top', '0px');
                            $activeItem = null;
                        }
                    }, 140);
                }

                $('.main_sidemenu > ul > li:not(.website-details)').each(function () {
                    var $li = $(this);
                    var $sub = $li.children('ul');
                    if (!$sub.length) return;

                    // Mouseenter / mouseleave on parent li
                    $li.on('mouseenter', function () {
                        openFlyout($li);
                    }).on('mouseleave', function (e) {
                        var toElement = e.relatedTarget;
                        if (toElement && ($(toElement).closest($sub).length || $(toElement).is($sub))) {
                            return;
                        }
                        scheduleClose($li);
                    });

                    // Mouseenter / mouseleave on the flyout submenu itself
                    $sub.on('mouseenter', function () {
                        if (hideTimer) {
                            clearTimeout(hideTimer);
                            hideTimer = null;
                        }
                        $li.addClass('hover-active');
                    }).on('mouseleave', function (e) {
                        var toElement = e.relatedTarget;
                        if (toElement && ($(toElement).closest($li).length || $(toElement).is($li))) {
                            return;
                        }
                        scheduleClose($li);
                    });
                });
            })();
            $(".popup-conflicts").fancybox({
                overlayOpacity: "0.7",
                type: "iframe",
                buttons: [
                    "close"
                ],
                autoScale: true,
                afterClose: function () {
                    location.reload();
                }
            });
            var support_t_open = 0;
            var support_t_open2 = 0;
            var header_create_open = 0;
            /* Script for Get Support Dropdown Button */
            $('.dropdown_button').click(function () {
                $(this).toggleClass("open");

                if (support_t_open == 0) {
                    support_t_open = 1;

                } else {
                    support_t_open = 0;
                }
            });
            $('html').click(function () {
                /* Close all dropdowns when clicking outside */
                if (support_t_open == 1) {
                    $('.dropdown_button').toggleClass("open");
                    support_t_open = 0;
                }
                if (support_t_open2 == 1) {
                    $('.dropdown_button2').toggleClass("open");
                    support_t_open2 = 0;
                }
                if (header_create_open == 1) {
                    $('.header-create-actions').removeClass("open");
                    header_create_open = 0;
                }
            });
            $('.dropdown_button').click(function (event) {
                event.stopPropagation();
            });
            $('.dropdown_button2').click(function () {
                $(this).toggleClass("open");

                if (support_t_open2 == 0) {
                    support_t_open2 = 1;

                } else {
                    support_t_open2 = 0;
                }
            });
            $('.dropdown_button2').click(function (event) {
                event.stopPropagation();
            });

            /* JavaScript for Admin - Dashboard - Create Actions - Admin Header Dropdown */
            /* Header Create Actions - Click-based Toggle */
            $('.header-create-actions').click(function (event) {
                event.stopPropagation();
                $(this).toggleClass("open");

                if (header_create_open == 0) {
                    header_create_open = 1;
                } else {
                    header_create_open = 0;
                }
            });

            /* Prevent dropdown from closing when clicking on links inside */
            $('.header-create-actions .action-links a').click(function (event) {
                event.stopPropagation();
            });

            /* Fancybox for Create Wizards */
            $(".popup-wizard").fancybox({
                overlayOpacity: "0.8",
                type: "iframe",
                width: "95%",
                height: "95%",
                maxWidth: 1400,
                maxHeight: 900,
                buttons: ["close"],
                autoScale: true,
                centerOnScroll: true,
                modal: false,
                afterClose: function () {
                    /* Optional: refresh page or update content after wizard closes */
                }
            });

        });
    </script>
    <script>
        $(document).ready(function () {

            if (window.innerWidth < 900) {
                $('.body_container').removeClass('menu_open');
                $('.main_sidemenu').removeClass('open');
            }
            $(window).scroll(function () {

                if ($(this).scrollTop() > 560) {
                    $('.scrollup').fadeIn();

                } else {
                    $('.scrollup').fadeOut();
                }
            });
            $('.scrollup').click(function () {
                $("html, body").animate({ scrollTop: 0 }, 600);
                return false;
            });

            /* Keyboard and screen-reader support for the accordion chevrons and the Collapse row. The click handlers above stay the only owners of the open classes. */
            var $bdnavSide = $('[data-shell-side]');
            var bdnavSync = function () {
                $bdnavSide.find('> ul > li > .toggle').each(function () {
                    $(this).attr('aria-expanded', $(this).parent().hasClass('open') ? 'true' : 'false');
                });
                $bdnavSide.find('.toggle_button a').attr('aria-pressed', $bdnavSide.hasClass('open') ? 'false' : 'true');
                $('[data-shell-menu]').attr('aria-expanded', $bdnavSide.hasClass('open') ? 'true' : 'false');
            };
            /* Phone drawer: the menu button and the scrim toggle the classes without touching the sidemenu_toggled cookie, like the small-screen start state above. */
            var bdnavDrawer = function (open) {
                $bdnavSide.toggleClass('open', open);
                $('[data-shell-main]').toggleClass('menu_open', open);
                bdnavSync();
            };
            $('[data-shell-menu]').on('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                bdnavDrawer(!$bdnavSide.hasClass('open'));
            });
            $('[data-shell-main]').on('click', function (e) {
                if (e.target === this && window.innerWidth <= 800 && $bdnavSide.hasClass('open')) {
                    bdnavDrawer(false);
                }
            });
            $(document).on('keydown', function (e) {
                if (e.which === 27 && window.innerWidth <= 800 && $bdnavSide.hasClass('open')) {
                    bdnavDrawer(false);
                    $('[data-shell-menu]').trigger('focus');
                }
            });
            $bdnavSide.find('> ul > li > .toggle').each(function () {
                var $label = $(this).siblings('a').first().children('span').first().clone();
                $label.children().remove();
                var labelText = $.trim($label.text());
                $(this).attr({ role: 'button', tabindex: '0', 'aria-label': labelText !== '' ? 'Show ' + labelText + ' links' : 'Show links' });
            });
            $bdnavSide.on('keydown', '.toggle, .toggle_button a', function (e) {
                if (e.which === 13 || e.which === 32) {
                    e.preventDefault();
                    $(this).trigger('click');
                }
            });
            $bdnavSide.on('click', '.toggle, .toggle_button a', function () {
                setTimeout(bdnavSync, 0);
            });
            bdnavSync();
        });
    </script>
    <!-- Global Toast Notification Area -->
    <div id="global-activity-toast-area"
        style="position: fixed; bottom: 20px; left: 20px; z-index: 99999; max-width: 350px;"></div>

    <div class="body_container bd:shell-main menu_open" data-shell-main="">
        <div id="adminalert"></div>




        

        <style type="text/css">
            .admin-message {
                background-color: #2980b9;
                color: #ffffff;
                float: left;
                font-size: 12px;
                padding: 10px;
                text-align: left;
                width: 55%;
                line-height: 1.5em;
            }

            .promotion_banner {
                background: rgb(227, 95, 81) none repeat scroll 0 0;
                color: rgb(255, 255, 255);
                font-size: 16px;
                line-height: 1.5em;
                padding: 10px 0;
                text-align: center;
                width: 100%;
            }

            .website_time {
                box-sizing: initial;
                clear: both;
                color: #798c9c;
                display: inline-block;
                font-size: 10px;
                margin: 0 0 10px;
                padding-right: 10px;
                text-align: right;
                width: calc(100% - 10px);
                line-height: 32px;
                height: 32px;
            }

            .headlinks {
                display: inline-block;
                float: right;
                text-align: right;
            }

            .logo_block {
                float: left;
                display: inline-block;
                width: auto;
            }

            .update_banner {
                text-align: center;
                background-color: #3DB887;
                color: #fff;
            }

            .admin-refresh-cache,
            .admin-over-limit {
                border-radius: 6px;
                padding: 0 7px 0 0 !important;
                min-height: auto;
                vertical-align: middle;
                top: -2px;
                position: relative;
                overflow: hidden;
                font-size: 11px;
                line-height: 1em;
                font-weight: 400;
                height: 22px;
                line-height: 22px;
                vertical-align: middle;
            }

            .admin-refresh-cache .fa,
            .admin-over-limit .fa,
            .admin-refresh-cache i,
            .admin-over-limit i {
                padding: 5px 5px 5px 7px;
                vertical-align: baseline;
                background: rgba(0, 0, 0, .2);
                margin-right: 1px;
            }

            .header {
                position: sticky;
                top: 40px;
                z-index: 500;
            }

            .bd-maps-tip {
                position: relative;
            }

            .bd-maps-tip::after,
            .bd-maps-tip::before {
                position: absolute;
                left: 50%;
                opacity: 0;
                pointer-events: none;
                transform: translate(-50%, -4px);
                transition: opacity .16s ease, transform .16s ease;
                z-index: 1070;
            }

            .bd-maps-tip::after {
                content: attr(data-bd-tip);
                top: calc(100% + 10px);
                padding: 7px 12px;
                border-radius: 7px;
                background: #111827;
                color: #fff;
                font-size: 12px;
                font-weight: 500;
                line-height: 1.2;
                letter-spacing: .01em;
                white-space: nowrap;
                box-shadow: 0 8px 20px rgba(17, 24, 39, .22);
            }

            .bd-maps-tip::before {
                content: "";
                top: calc(100% - 2px);
                border: 6px solid transparent;
                border-bottom-color: #111827;
            }

            .bd-maps-tip:hover::after,
            .bd-maps-tip:hover::before,
            .bd-maps-tip:focus-visible::after,
            .bd-maps-tip:focus-visible::before {
                opacity: 1;
                transform: translate(-50%, 0);
            }

            .bd-maps-status-trigger {
                display: inline-flex;
                align-items: center;
                gap: 7px;
                padding: 0;
                border: 0;
                background: none;
                color: inherit;
                font: inherit;
                font-weight: 600;
                cursor: pointer;
            }

            .bd-maps-status-trigger:hover .bd-maps-status-title {
                text-decoration: underline;
                text-underline-offset: 3px;
            }

            .bd-maps-status-chevron {
                font-size: 11px;
                opacity: .7;
                transition: transform .16s ease;
            }

            .bd-maps-status-trigger:hover .bd-maps-status-chevron {
                transform: translateX(2px);
            }

            .bd-maps-status-ok {
                font-weight: 600;
            }

            .bd-maps-modal-backdrop {
                position: fixed;
                top: 0;
                right: 0;
                bottom: 0;
                left: 0;
                z-index: 100000;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 16px;
                background: rgba(17, 24, 39, .45);
                opacity: 0;
                transition: opacity .18s ease;
            }

            .bd-maps-modal-backdrop.is-open {
                opacity: 1;
            }

            .bd-maps-modal {
                width: 100%;
                max-width: 520px;
                max-height: calc(100vh - 32px);
                overflow: auto;
                border-radius: 12px;
                background: #fff;
                color: #1f2937;
                font-size: 14px;
                text-align: left;
                box-shadow: 0 24px 48px rgba(17, 24, 39, .25);
                transform: translateY(8px) scale(.98);
                transition: transform .18s ease;
            }

            .bd-maps-modal-backdrop.is-open .bd-maps-modal {
                transform: none;
            }

            .bd-maps-modal-head {
                display: flex;
                align-items: center;
                gap: 12px;
                padding: 18px 20px 14px;
                border-bottom: 1px solid #f1f5f9;
            }

            .bd-maps-modal-icon {
                display: flex;
                align-items: center;
                justify-content: center;
                flex: 0 0 34px;
                width: 34px;
                height: 34px;
                border-radius: 50%;
                font-size: 15px;
            }

            .bd-maps-sev-error .bd-maps-modal-icon {
                background: #fef2f2;
                color: #dc2626;
            }

            .bd-maps-sev-warning .bd-maps-modal-icon {
                background: #fffbeb;
                color: #b45309;
            }

            .bd-maps-modal-head h3 {
                flex: 1;
                margin: 0;
                font-size: 16px;
                font-weight: 600;
                line-height: 1.3;
            }

            .bd-maps-modal-close {
                padding: 4px;
                border: 0;
                background: none;
                color: #9ca3af;
                font-size: 24px;
                line-height: 1;
                cursor: pointer;
            }

            .bd-maps-modal-close:hover {
                color: #374151;
            }

            .bd-maps-modal-body {
                padding: 16px 20px 6px;
            }

            .bd-maps-modal-detail {
                margin: 0 0 16px;
                color: #4b5563;
                line-height: 1.55;
            }

            .bd-maps-modal-body h4 {
                margin: 0 0 10px;
                color: #6b7280;
                font-size: 12px;
                font-weight: 600;
                letter-spacing: .05em;
                text-transform: uppercase;
            }

            .bd-maps-modal-steps {
                margin: 0 0 10px;
                padding: 0;
                list-style: none;
                counter-reset: bdmapsstep;
            }

            .bd-maps-modal-steps li {
                position: relative;
                padding: 1px 0 12px 36px;
                line-height: 1.5;
                counter-increment: bdmapsstep;
            }

            .bd-maps-modal-steps li::before {
                content: counter(bdmapsstep);
                position: absolute;
                top: 0;
                left: 0;
                display: flex;
                align-items: center;
                justify-content: center;
                width: 24px;
                height: 24px;
                border-radius: 50%;
                background: #eef2ff;
                color: #4338ca;
                font-size: 12px;
                font-weight: 600;
            }

            .bd-maps-modal-actions {
                display: flex;
                flex-wrap: wrap;
                justify-content: flex-end;
                gap: 8px;
                padding: 14px 20px 18px;
                border-top: 1px solid #f1f5f9;
            }

            .bd-maps-modal-actions a {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 9px 15px;
                border-radius: 8px;
                font-size: 13px;
                font-weight: 600;
                text-decoration: none;
            }

            .bd-maps-modal-primary {
                background: #2563eb;
                color: #fff !important;
            }

            .bd-maps-modal-primary:hover {
                background: #1d4ed8;
            }

            .bd-maps-modal-secondary {
                border: 1px solid #d1d5db;
                background: #fff;
                color: #374151 !important;
            }

            .bd-maps-modal-secondary:hover {
                background: #f9fafb;
            }

            .bd-maps-sev-success .bd-maps-modal-icon {
                background: #f0fdf4;
                color: #16a34a;
            }

            .bd-maps-modal-result {
                display: none;
                margin: 0 0 14px;
                padding: 10px 12px;
                border: 1px solid #e5e7eb;
                border-radius: 8px;
                background: #f9fafb;
                color: #374151;
                font-size: 13px;
                font-weight: 600;
                line-height: 1.4;
            }

            .bd-maps-modal-result.is-success {
                border-color: #bbf7d0;
                background: #f0fdf4;
                color: #166534;
            }

            .bd-maps-modal-result.is-error {
                border-color: #fecaca;
                background: #fef2f2;
                color: #b91c1c;
            }

            .bd-maps-modal-result.is-warning {
                border-color: #fde68a;
                background: #fffbeb;
                color: #b45309;
            }

            .bd-maps-modal-actions .is-busy {
                opacity: .7;
                pointer-events: none;
            }

            .bd-maps-spin {
                display: inline-block;
                animation: bd-maps-spin .8s linear infinite;
            }

            @keyframes bd-maps-spin {
                to {
                    transform: rotate(360deg);
                }
            }

            .bd-maps-keylabel {
                margin-right: 4px;
                font-size: 11px;
                font-weight: 700;
                letter-spacing: .04em;
                text-transform: uppercase;
                opacity: .75;
            }

            .bd-maps-settings {
                margin: 6px 0 12px;
                padding: 14px 14px 12px;
                border: 1px solid #e5e7eb;
                border-radius: 10px;
                background: #f9fafb;
            }

            .bd-maps-field {
                margin-bottom: 12px;
            }

            .bd-maps-field label {
                display: block;
                margin: 0 0 5px;
                color: #111827;
                font-size: 13px;
                font-weight: 600;
            }

            .bd-maps-field label span {
                margin-left: 4px;
                color: #9ca3af;
                font-weight: 400;
            }

            .bd-maps-field input[type=text] {
                width: 100%;
                height: 36px;
                padding: 0 10px;
                border: 1px solid #d1d5db;
                border-radius: 8px;
                background: #fff;
                color: #111827;
                font-family: Menlo, Consolas, monospace;
                font-size: 13px;
            }

            .bd-maps-field input[type=text]::placeholder {
                color: #9ca3af;
            }

            .bd-maps-field input[type=text]:focus {
                border-color: #2563eb;
                outline: none;
                box-shadow: 0 0 0 3px rgba(37, 99, 235, .15);
            }

            .bd-maps-field-msg {
                margin-top: 4px;
                color: #6b7280;
                font-size: 12px;
                line-height: 1.4;
            }

            .bd-maps-field.has-error input[type=text] {
                border-color: #dc2626;
            }

            .bd-maps-field.has-error .bd-maps-field-msg {
                color: #b91c1c;
                font-weight: 600;
            }

            .bd-maps-field.is-recommended .bd-maps-field-msg {
                padding: 7px 9px;
                border-radius: 6px;
                background: #fffbeb;
                color: #92400e;
                font-weight: 600;
            }

            .bd-maps-switch {
                display: inline-flex !important;
                align-items: center;
                gap: 10px;
                cursor: pointer;
            }

            .bd-maps-switch input {
                position: absolute;
                opacity: 0;
            }

            .bd-maps-switch-track {
                position: relative;
                flex: 0 0 auto;
                width: 38px;
                height: 22px;
                margin: 0 !important;
                border-radius: 11px;
                background: #d1d5db;
                transition: background .15s;
            }

            .bd-maps-switch-track::after {
                content: "";
                position: absolute;
                top: 3px;
                left: 3px;
                width: 16px;
                height: 16px;
                border-radius: 50%;
                background: #fff;
                box-shadow: 0 1px 2px rgba(0, 0, 0, .2);
                transition: transform .15s;
            }

            .bd-maps-switch input:checked+.bd-maps-switch-track {
                background: #16a34a;
            }

            .bd-maps-switch input:checked+.bd-maps-switch-track::after {
                transform: translateX(16px);
            }

            .bd-maps-switch input:focus-visible+.bd-maps-switch-track {
                box-shadow: 0 0 0 3px rgba(37, 99, 235, .25);
            }

            .bd-maps-switch-text {
                margin: 0 !important;
                color: #111827 !important;
                font-weight: 600 !important;
            }

            .bd-maps-settings-foot {
                display: flex;
                align-items: center;
                justify-content: flex-end;
                gap: 12px;
                padding-top: 4px;
            }

            .bd-maps-settings-status {
                flex: 1 1 auto;
                color: #4b5563;
                font-size: 12px;
            }

            .bd-maps-settings-status.is-error {
                color: #b91c1c;
                font-weight: 600;
            }

            .bd-maps-settings-save {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 9px 15px;
                border: 0;
                border-radius: 8px;
                font-size: 13px;
                font-weight: 600;
            }

            .bd-maps-settings-save:disabled {
                background: #93c5fd;
                cursor: not-allowed;
            }

            .bd-maps-tip.admin-over-limit {
                overflow: visible;
            }
        </style>
        <p class="website_time"
            style="background: #fafafa none repeat scroll 0 0;box-shadow: 0 1px 0 rgba(0, 0, 0, 0.07);margin: 0 0 30px;">


            <span class="show_mobile" style="padding-top: 5px; display: inline-block;width:100%;">
                StitchShe |
                <a href="http://ww2.managemydirectory.com/admin/logout.php?noheader=1"><b>Logout</b></a>
            </span>
            <span class="hidden_mobile" style="display: inline-block;">
                <span style="margin-right:10px;">

                    Build Version: 4.0
                </span>
                <span style="margin-right:10px;">
                    <b>Website Time:</b> Thu, Oct 22 2026 03:52 pm UTC+05:30 </span>
                <a title="Use this button to push recent website edits faster"
                    href="/admin/viewWebsites.php?resetcache=1&amp;noheader=1&amp;newsite=58413"
                    class="sbuttonwiz sbuttonwiz4 admin-refresh-cache">
                    <i class="bi bi-arrow-clockwise"></i>
                    Refresh Live Site
                </a>
            </span>
        </p>
        <div class="clear"></div>
        <style>
            #chatbase-bubble-button {
                bottom: 1.1rem !important;
                right: 11rem !important;
                width: 55px !important;
            }

            #chatbase-bubble-window {
                width: 637px !important;
                max-width: 100% !important;
            }
        </style>
        
        <div class="splash-content" id="load-html">
            <style type="text/css">
                #dashboard-elements {
                    --accent-blue: #2563eb;
                    --accent-blue-alpha: rgba(59, 130, 246, 0.1);
                    --accent-blue-hover: #2563eb;
                    --accent-error-red: #c70a24;
                    --accent-green: #10b981;
                    --accent-green-alpha: rgba(16, 185, 129, 0.1);
                    --accent-green-border: #0091ae;
                    --accent-dark-green: #1b9082;
                    --accent-dark-green-alpha: #e0f2f1;
                    --accent-orange: #f59e0b;
                    --accent-orange-alpha: rgba(245, 158, 11, 0.1);
                    --accent-orange-border: #f5bb84;
                    --accent-pink: #ec4899;
                    --accent-pink-alpha: rgba(236, 72, 153, 0.1);
                    --accent-progress-good: #4ec0be;
                    --accent-purple: #8b5cf6;
                    --accent-purple-alpha: rgba(139, 92, 246, 0.1);
                    --accent-red: #ef4444;
                    --accent-red-alpha: rgba(239, 68, 68, 0.1);
                    --accent-red-border: #d99286;
                    --accent-teal: #0091ae;
                    --background-beige: #d2b48c;
                    --background-blue-light: #eff6ff;
                    --background-blue-pale: #dbeafe;
                    --background-card: #fcfcfd;
                    --background-cream: #f1ebdc;
                    --background-cream-light: #faf8f3;
                    --background-hover: #f9fafb;
                    --background-light: #f1f5f9;
                    --background-primary: #f8fafc;
                    --background-separator: #f8f9fa;
                    --background-stats: #ebeff3;
                    --background-subtle: #fafbfc;
                    --background-success-light: #eef8f4;
                    --background-success-medium: #d4ede3;
                    --background-success-pale: #d1fae5;
                    --background-video: #eaf0f6;
                    --background-warning: #fae0b5;
                    --background-white: #ffffff;
                    --border-container: #e8eaee;
                    --border-content: #e5e7eb;
                    --border-hover: #cbd5e1;
                    --border-light: #e2e8f0;
                    --border-progress: #e1e5e9;
                    --border-separator: #f1f1f1;
                    --border-standard: #dfe3e7;
                    --border-stats: #7c98b6;
                    --border-title: #e3e7eb;
                    --color-arrow: #9ca3af;
                    --color-blue-dark: #1b2f73;
                    --color-cream-text: #76634b;
                    --color-dark-text: #111827;
                    --color-dark-title: #33475b;
                    --color-darker-text: #334155;
                    --color-link-text: #919eab;
                    --color-muted-text: #6b7280;
                    --color-primary-text: #31373d;
                    --color-progress-text: #425b76;
                    --color-secondary-text: #647a8e;
                    --color-standard-text: #374151;
                    --color-stats-text: #778a9c;
                    --color-subtle-text: #64748b;
                    --color-success-dark: #226d5d;
                    --color-success-darker: #065f46;
                    --color-support-blue: #0ea5e9;
                    --color-support-green: #28a745;
                    --color-support-teal: #17a2b8;
                    --color-title-text: #475569;
                    --color-value-text: #253342;
                    --color-warning-text: #8a6116;
                    --color-white: #ffffff;
                    --gradient-title: linear-gradient(135deg, var(--background-primary) 0%, var(--background-light) 100%);
                    --overlay-loading: rgba(255, 255, 255, 0.9);
                    --shadow-analytics-hover: 0 2px 8px rgba(0, 0, 0, 0.15);
                    --shadow-badge: 0 1px 2px rgba(0, 0, 0, 0.02);
                    --shadow-badge-hover: 0 1px 2px rgba(0, 0, 0, 0.04);
                    --shadow-box: 0 0 1px var(--shadow-inset) inset, 0 0 3px var(--shadow-inset);
                    --shadow-box-elevated: 0 0 1px rgba(0, 0, 0, 0.15) inset, 0 0 2px rgba(0, 0, 0, 0.15), 0 4px 10px -3px #0000001a, 0 2px 5px -4px #0000001a;
                    --shadow-card: 0 2px 4px var(--shadow-light);
                    --shadow-card-hover: 0 4px 12px var(--shadow-hover);
                    --shadow-hover: rgba(37, 99, 235, 0.1);
                    --shadow-inset: rgba(0, 0, 0, 0.15);
                    --shadow-light: rgba(0, 0, 0, 0.05);
                    --shadow-loading: 0 2px 10px var(--shadow-standard);
                    --shadow-standard: rgba(0, 0, 0, 0.1);
                    --state-danger-bg: #fef2f2;
                    --state-danger-border: #fecaca;
                    --state-danger-text: #dc2626;
                    --state-error-bg: #f2dede;
                    --state-error-border: #ebccd1;
                    --state-error-text: #a94442;
                    --state-info-bg: #e0f1fd;
                    --state-info-border: #e0f2fe;
                    --state-info-text: #0369a1;
                    --state-success-bg: #f0fdf4;
                    --state-success-border: #bbf7d0;
                    --state-success-text: #166534;
                    --state-warning-bg: #fffbeb;
                    --state-warning-border: #fde68a;
                    --state-warning-text: #b45309;
                }

                #dashboard-elements {
                    max-width: 1500px;
                    margin: 0 auto;
                }

                #load-html::before {
                    display: none !important;
                }

                /* ===================================
   UNIVERSAL GRID SYSTEM - SORTABLE FRIENDLY
   ================================== */

                /* Dashboard Row Container - Universal Bootstrap-like Grid System */
                #dashboard-elements .dashboard-row {
                    display: grid;
                    grid-template-columns: 1fr 1fr 1fr;
                    /* Universal 3-column base grid */
                    gap: 36px;
                    margin-bottom: 36px;
                    width: 100%;
                    box-sizing: border-box;
                    position: relative;
                }

                /* Universal Grid Column Classes - Like Bootstrap col-md-X */
                #dashboard-elements .grid-col-1 {
                    grid-column: span 1;
                    /* Takes 1 grid column */
                }

                #dashboard-elements .grid-col-2 {
                    grid-column: span 2;
                    /* Takes 2 grid columns */
                }

                /* Universal Height Alignment - All box-cards in rows stretch to same height */
                #dashboard-elements .dashboard-row .box-card {
                    height: 100%;
                }

                /* Override ajax-widget min-height when it contains grid-col-1 */
                #dashboard-elements .ajax-widget-load:has(.grid-col-1) {
                    min-height: 0 !important;
                }

                #dashboard-elements .dashboard-controls {
                    text-align: right;
                    margin-bottom: 14px;
                    display: inline-block;
                    width: 100%;
                }

                /* Sticky controls when in edit mode */
                .dashboard-edit-mode #dashboard-elements .dashboard-controls {
                    position: sticky;
                    top: 70px;
                    z-index: 300;
                }

                /* Save Changes button success state */
                .edit-layout-toggle.save-mode {
                    background: var(--state-success-bg);
                    border-color: var(--state-success-border);
                    color: var(--state-success-text);
                }

                /* Edit Mode */
                .dashboard-edit-mode .dashboard-row {
                    position: relative;
                    border: 2px dashed rgba(0, 0, 0, 0.2);
                    padding: 14px;
                    border-radius: 10px;
                    transition: all 250ms ease-in-out;
                }

                .dashboard-edit-mode .dashboard-row:hover {
                    box-shadow: 0px 0px 30px 0px rgba(0, 0, 0, 0.1);
                }

                .dashboard-edit-mode [class*="grid-col-"] {
                    opacity: 0.5;
                    transition: all 250ms ease-in-out;
                    cursor: move !important;
                }

                .dashboard-edit-mode [class*="grid-col-"]:hover {
                    opacity: 1;
                }

                .dashboard-edit-mode [class*="grid-col-"] * {
                    pointer-events: none;
                }

                .dashboard-edit-mode .row-controls {
                    position: absolute;
                    right: 5px;
                    top: -13px;
                    z-index: 10;
                }

                .row-controls button {
                    padding: 4px 8px;
                    margin: 0 2px;
                    border: 1px solid #ccc;
                    background: white;
                    cursor: pointer !important;
                    border-radius: 4px;
                }

                #dashboard-elements * {
                    box-sizing: border-box;
                }

                #dashboard-elements .content-container {
                    margin: 0 auto 30px;
                }

                #dashboard-elements .link-reset {
                    text-decoration: none;
                    color: inherit;
                }

                #dashboard-elements .list-icon i,
                #dashboard-elements .icon-inherit {
                    font-size: inherit;
                    color: inherit;
                }

                #dashboard-elements .mb-20 {
                    margin-bottom: 20px;
                }

                #dashboard-elements .list-card-link {
                    text-decoration: none;
                    color: inherit;
                    display: block;
                }

                #dashboard-elements .box-card {
                    position: relative;
                    background: var(--color-white);
                    box-shadow: var(--shadow-box-elevated);
                    color: var(--color-primary-text);
                    padding: 24px;
                    border-radius: 10px;
                }

                #dashboard-elements .box-card h2 i:not(.action-links-container i) {
                    color: var(--color-value-text);
                    margin-right: 4px
                }

                #dashboard-elements .fitted-title .action-links-container,
                #dashboard-elements .fitted-title .sbuttonwiz.white-bg,
                #dashboard-elements .table-top-filter.date-filter #chartDateRange {
                    font-size: 11px;
                    background: var(--color-white) !important;
                    color: var(--color-standard-text) !important;
                    height: 26px !important;
                    padding: 0 10px;
                    box-sizing: border-box;
                    line-height: 26px !important;
                    border-radius: 4px !important;
                    min-height: 26px;
                }

                #dashboard-elements .fitted-title .sbuttonwiz.white-bg:hover {
                    box-shadow: 0 0 0 1px #ddd inset, 0 1px 2px rgba(0, 0, 0, 0), 0 0 0 .25rem #dddddd70;
                }

                #dashboard-elements .fitted-title .table-top-filter::before {
                    top: 3px !important;
                    left: 8px !important;
                    padding: 3px 0 !important;
                }

                #dashboard-elements .fitted-title .action-links-container>i {
                    margin-left: 3px;
                    margin-right: 0;
                    vertical-align: middle;
                }

                #dashboard-elements .fitted-title .action-links-container .action-links {
                    top: 23px;
                }

                #dashboard-elements .box-card h2.background {
                    margin-bottom: 10px;
                    padding: 10px
                }

                #dashboard-elements .box-card img {
                    max-width: 100%;
                    border-radius: 3px
                }

                #dashboard-elements .box-card p {
                    margin: 0 0 20px
                }

                #dashboard-elements h2.fitted-title {
                    font-size: 16px;
                    color: var(--color-value-text);
                    margin: -24px 0 20px -24px;
                    padding: 10px 20px;
                    width: calc(100% + 48px);
                    box-sizing: border-box;
                    font-weight: 600;
                    line-height: 1.6em;
                    letter-spacing: 0;
                    border-radius: 10px 10px 0 0;
                    background: var(--background-light);
                    min-height: 48px;
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                }

                #dashboard-elements .dashboard-analytics-main h2.fitted-title {
                    padding: 11px 20px;
                    margin-bottom: 8px;
                }

                #dashboard-elements h2.fitted-title .analytics-tooltip {
                    font-size: 14px;
                    font-weight: 400;
                    line-height: 1.2em;
                    text-align: center;
                    margin-left: 5px;
                }

                #dashboard-elements .text-separator {
                    margin: 0 3px;
                    color: var(--border-separator);
                }

                .popover,
                .popover * {
                    color: var(--color-standard-text) !important;
                }

                #dashboard-elements .list-card,
                #dashboard-elements .install-updates-wrapper .link_list li {
                    border-bottom: 1px solid var(--border-standard);
                    transition: all 0.3s ease;
                    box-shadow: 0 0 0 transparent;
                    margin: 0;
                    position: relative;
                    transform: translateY(0);
                    border-radius: 0;
                }

                #dashboard-elements .list-card-badge {
                    position: absolute;
                    left: -1px;
                    top: -10px;
                    background: var(--background-blue-light);
                    border-radius: 100px;
                    padding: 3px 9px;
                    font-size: 10px;
                    line-height: 1.2em;
                    color: var(--color-standard-text);
                    font-weight: 600;
                    box-sizing: border-box;
                    max-width: 48%;
                    overflow: hidden;
                    text-overflow: ellipsis;
                    white-space: nowrap;
                }

                #dashboard-elements .list-card-badge.right-badge {
                    left: auto;
                    right: 12px;
                }

                #dashboard-elements .list-card:hover,
                #dashboard-elements .install-updates-wrapper .link_list li:hover {
                    box-shadow: var(--shadow-box-elevated);
                    transform: translateY(-1px);
                    border-radius: 8px;
                }

                #dashboard-elements .sub-stat:has(a):hover {
                    box-shadow: var(--shadow-card);
                    transform: translateY(-1px);
                }

                #dashboard-elements .list-card .list-header {
                    display: flex;
                    align-items: center;
                    padding: 12px;
                    gap: 12px;
                }

                #dashboard-elements .list-card .list-icon {
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    width: 48px;
                    height: 48px;
                    flex-shrink: 0;
                    margin-right: 12px;
                }

                #dashboard-elements .list-card .list-info {
                    flex: 1;
                }

                #dashboard-elements .list-card .list-arrow {
                    color: var(--color-arrow);
                    transition: all 0.2s ease;
                }

                #dashboard-elements .list-card:hover .list-arrow {
                    color: var(--accent-blue-hover);
                    transform: translateX(2px);
                }

                #dashboard-elements .list-card:hover .list-info p a {
                    color: var(--accent-blue-hover);
                    opacity: .75;
                }

                #dashboard-elements .list-card:hover .list-info p a:hover {
                    opacity: 1;
                }

                #dashboard-elements .link-option {
                    position: relative;
                }

                #dashboard-elements .content_frame {
                    display: block;
                    margin: 10px auto 20px;
                    width: 100%;
                    padding: 0 2%;
                    box-sizing: border-box
                }

                #dashboard-elements .content-container .content-header {
                    display: none;
                }

                #dashboard-elements .flex-column {
                    display: flex;
                    flex-direction: column;
                }

                #dashboard-elements .flex-center {
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }

                #dashboard-elements .charts-wrapper {
                    display: block;
                    width: 100%;
                    box-sizing: border-box;
                }

                /* Legacy positioning rules removed - now using universal grid-col-X system */
                #dashboard-elements .quick-links-container {
                    display: grid;
                    grid-template-columns: 1fr;
                    gap: 16px;
                    flex: 1;
                }

                #dashboard-elements .dashboard-quick-links .quick-links-compact {
                    display: grid;
                    grid-template-columns: repeat(2, 1fr);
                    grid-template-rows: repeat(4, 1fr);
                    gap: 20px;
                }

                #dashboard-elements .list-card .list-icon:not(.member-photo) {
                    font-size: 20px;
                    color: var(--color-muted-text);
                    background: var(--background-light);
                    border-radius: 50%;
                }

                #dashboard-elements .list-card .list-icon.icon-color-teal {
                    color: var(--color-support-teal);
                    background: rgba(23, 162, 184, 0.1);
                }

                #dashboard-elements .list-card .list-icon.icon-color-support-blue {
                    color: var(--color-support-blue);
                    background: var(--state-info-bg);
                }

                #dashboard-elements .list-card .list-icon.icon-color-support-green {
                    color: var(--color-support-green);
                    background: rgba(40, 167, 69, 0.1);
                }

                #dashboard-elements .list-card .list-icon.icon-color-green {
                    color: var(--accent-green);
                    background: var(--accent-green-alpha);
                }

                #dashboard-elements .list-card .list-icon.icon-color-purple {
                    color: var(--accent-purple);
                    background: var(--accent-purple-alpha);
                }

                #dashboard-elements .list-card .list-icon.icon-color-blue {
                    color: var(--accent-blue);
                    background: var(--accent-blue-alpha);
                }

                #dashboard-elements .list-card .list-icon.icon-color-orange {
                    color: var(--accent-orange);
                    background: var(--accent-orange-alpha);
                }

                #dashboard-elements .list-card .list-icon.icon-color-red {
                    color: var(--accent-red);
                    background: var(--accent-red-alpha);
                }

                #dashboard-elements .list-card .list-icon.icon-color-pink {
                    color: var(--accent-pink);
                    background: var(--accent-pink-alpha);
                }

                #dashboard-elements .list-card .list-icon.icon-color-dark-green {
                    color: var(--accent-dark-green);
                    background: var(--accent-dark-green-alpha);
                }

                #dashboard-elements .dashboard-quick-links .list-icon i {
                    font-size: inherit;
                    color: inherit;
                }

                #dashboard-elements .box-card .box-card-scroll-container {
                    flex: 1;
                    overflow-y: auto;
                    display: flex;
                    flex-direction: column;
                    gap: 24px;
                    min-height: 0;
                    margin: -20px -24px -20px -22px;
                    padding: 20px 10px 20px 10px;
                    max-height: 330px;
                }

                #dashboard-elements .list-card .list-icon.member-photo {
                    width: 48px;
                    height: 48px;
                    border-radius: 50%;
                    overflow: hidden;
                    background: var(--background-light);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    margin-right: 12px;
                }

                #dashboard-elements .list-card .list-icon.member-photo img {
                    width: 100%;
                    height: 100%;
                    object-fit: cover;
                    border-radius: 50%;
                }

                #dashboard-elements .chart-controls {
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    flex-wrap: wrap;
                    margin-left: auto;
                }

                #dashboard-elements .empty-state,
                #dashboard-elements .loading-state {
                    text-align: center;
                    padding: 40px 20px;
                    color: var(--color-secondary-text);
                }

                #dashboard-elements .empty-state i,
                #dashboard-elements .loading-state i {
                    font-size: 48px;
                    margin-bottom: 10px;
                    display: block;
                    color: var(--color-muted-text);
                }

                #dashboard-elements .empty-state i.bi-arrow-clockwise,
                #dashboard-elements .loading-state i.bi-arrow-clockwise {
                    color: var(--color-muted-text);
                    animation: websiteChartSpin 1s linear infinite;
                }

                #dashboard-elements .empty-state p,
                #dashboard-elements .loading-state p {
                    margin: 0;
                    font-size: 14px;
                    color: var(--color-secondary-text);
                }

                #dashboard-elements .box-card .box-card-scroll-container:has(.loading-state) {
                    overflow-y: hidden;
                }

                #dashboard-elements .select-inline-adjust {
                    position: relative;
                    top: -4px;
                }

                #dashboard-elements .progress-group li label i {
                    color: var(--color-progress-text);
                    display: block;
                    line-height: 1em;
                    margin-bottom: 5px;
                    font-size: 40px
                }

                #dashboard-elements .progress-group label {
                    transition: all 250ms ease-in-out;
                    font-weight: 700;
                    display: block;
                    font-size: 14px;
                    color: var(--color-secondary-text);
                    text-align: center
                }

                #dashboard-elements .analytics-chart-widget {
                    position: relative;
                }

                #dashboard-elements .list-card .list-info h4 {
                    margin: 0 0 6px 0;
                    color: var(--color-standard-text);
                    font-size: 14px;
                    font-weight: 600;
                    line-height: 1.4;
                    display: -webkit-box;
                    -webkit-line-clamp: 2;
                    -webkit-box-orient: vertical;
                    overflow: hidden;
                    text-overflow: ellipsis;
                    max-height: 2.8em;
                    max-width: 100%;
                    word-break: break-word;
                }

                #dashboard-elements .list-card .list-info h4 a {
                    color: var(--color-standard-text);
                }

                #dashboard-elements .list-card .list-info p {
                    margin: 0;
                    color: var(--color-muted-text);
                    font-size: 12px;
                    line-height: 1.3;
                    display: -webkit-box;
                    -webkit-line-clamp: 2;
                    -webkit-box-orient: vertical;
                    overflow: hidden;
                    text-overflow: ellipsis;
                    max-height: 2.8em;
                    max-width: 100%;
                    word-break: break-word;
                }

                #dashboard-elements .list-card .label-item {
                    font-size: 10px;
                    min-height: 0;
                }

                #dashboard-elements .list-card-squares .list-card .list-header {
                    flex-direction: column;
                    align-items: center;
                    text-align: center;
                    padding: 20px;
                    gap: 12px;
                }

                #dashboard-elements .list-card-squares .list-card .list-icon {
                    margin-right: 0;
                    font-size: 30px;
                    width: 64px;
                    height: 64px;
                }

                #dashboard-elements .list-card-squares .list-card .list-info {
                    text-align: center;
                }

                #dashboard-elements .list-card-squares .list-card .list-info h4 {
                    font-size: 16px;
                    font-weight: 600;
                    margin-bottom: 6px;
                }

                #dashboard-elements .list-card-squares .list-card .list-info p {
                    font-size: 14px;
                    line-height: 1.4;
                    display: none;
                }

                #dashboard-elements .dashboard-quick-links .quick-links-compact.list-card-squares {
                    grid-template-columns: repeat(5, 1fr);
                    grid-template-rows: repeat(1, 1fr);
                }

                #dashboard-elements .dashboard-quick-links .quick-links-compact.list-card-squares .list-card {
                    border: 1px solid var(--border-standard);
                    border-radius: 8px;
                    background: var(--background-card);
                }

                #dashboard-elements .dashboard-quick-links .quick-links-compact.list-card-squares a>h4 {
                    margin: 10px 0 0;
                }

                #dashboard-elements .grid-col-3 {
                    grid-column: span 3;
                }

                #dashboard-elements .dashboard-quick-links .box-card {
                    margin-top: 8px;
                }

                #dashboard-elements .dashboard-quick-links .quick-links-section {
                    display: flex;
                    flex-direction: column;
                }

                #dashboard-elements .dashboard-quick-links .section-title {
                    display: flex;
                    align-items: center;
                    gap: 12px;
                    margin: 0 0 20px 0;
                    font-size: 16px;
                    font-weight: 600;
                    color: var(--color-standard-text);
                    padding: 10px 16px;
                    background: var(--gradient-title);
                    border: 1px solid var(--border-light);
                    border-radius: 8px;
                    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
                }

                #dashboard-elements .dashboard-quick-links .section-title i {
                    color: var(--color-subtle-text);
                    font-size: 18px;
                    width: 20px;
                    text-align: center;
                }

                #dashboard-elements .dashboard-quick-links .quick-links-cards {
                    display: flex;
                    flex-direction: column;
                    gap: 12px;
                }

                #dashboard-elements .support-links-card .install-updates-wrapper .box-card {
                    margin: 0;
                    border-radius: 8px;
                    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
                }

                #dashboard-elements .support-links-card .install-updates-wrapper .box-card h2 {
                    font-size: 14px;
                    margin-top: 0;
                    font-weight: bold;
                    color: var(--color-dark-title);
                    border-bottom: 3px solid rgba(0, 0, 0, .05);
                    padding-bottom: 10px;
                    margin-bottom: 15px;
                }

                #dashboard-elements .install-updates-wrapper h2 i {
                    color: var(--color-warning-text) !important;
                    border-radius: 100px;
                    background: var(--background-warning);
                    padding: 7px;
                    width: 28px;
                    display: inline-block;
                    text-align: center;
                    height: 28px;
                }

                #dashboard-elements .install-updates-wrapper .link_list {
                    max-height: 250px;
                    padding: 10px 0 0;
                    overflow: auto;
                    display: none;
                    background: transparent !important;
                    margin: 5px 0 0;
                }

                #dashboard-elements .install-updates-wrapper .link_list li {
                    display: inline-block;
                    list-style: none;
                    position: relative;
                    width: 100%;
                    margin-bottom: 10px;
                    padding: 10px;
                }

                #dashboard-elements .install-updates-wrapper .link_list span {
                    display: inline-block;
                }

                #dashboard-elements .install-updates-wrapper .link_list li span i {
                    color: #647a8e;
                    font-size: 1.5em;
                    margin-right: 0px;
                    vertical-align: middle;
                }

                #dashboard-elements .install-updates-wrapper .link_list li .sbuttonwiz {
                    font-size: 10px;
                    padding: 3px 9px;
                    min-height: 0;
                    border-radius: 3px;
                }

                #dashboard-elements.analytics-chart-widget h2.fitted-title .bi {
                    color: var(--color-white);
                    margin-right: 8px;
                    width: 1.25em;
                    text-align: center;
                }

                #dashboard-elements .table-top-filter.date-filter {
                    display: inline-block;
                    margin: 0;
                    right: 0;
                }

                #dashboard-elements .table-top-filter.date-filter #chartDateRange {
                    max-width: none;
                    width: 180px;
                    cursor: pointer;
                    box-sizing: border-box;
                    padding: 6px 8px 6px 32px !important;
                }

                #dashboard-elements .chart-container {
                    position: relative;
                    background: var(--color-white);
                }

                #dashboard-elements .chart-loading,
                #dashboard-elements .pie-chart-loading {
                    position: absolute;
                    top: 50%;
                    left: 50%;
                    transform: translate(-50%, -50%);
                    z-index: 10;
                    background: rgba(255, 255, 255, 0.9);
                    padding: 20px;
                    border-radius: 5px;
                    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
                    text-align: center;
                    color: var(--color-secondary-text);
                    font-weight: 600;
                    font-size: 14px;
                }

                #dashboard-elements .error-state {
                    padding: 20px;
                    background: var(--state-error-bg);
                    border: 1px solid var(--state-error-border);
                    border-radius: 4px;
                    color: var(--state-error-text);
                    text-align: center;
                    margin: 10px 0;
                    font-weight: 600;
                }

                #dashboard-elements .chart-error .bi {
                    margin-right: 8px;
                    color: var(--accent-error-red);
                }

                #dashboard-elements #memberJoinChart {
                    width: auto;
                    height: 380px;
                    max-height: 380px;
                    margin: 0 auto;
                    display: block;
                }

                #dashboard-elements .chart-container canvas {
                    max-width: 100%;
                    height: auto;
                }

                @keyframes websiteChartSpin {
                    0% {
                        transform: rotate(0deg);
                    }

                    100% {
                        transform: rotate(360deg);
                    }
                }

                #dashboard-elements.analytics-chart-widget:hover {
                    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
                    transition: box-shadow 250ms ease-in-out;
                }

                #dashboard-elements.analytics-chart-widget .daterangepicker {
                    z-index: 9999;
                }

                #dashboard-elements .membership-summary-chart #membership-pie-chart {
                    margin-bottom: 0;
                }

                #dashboard-elements .pie-chart-container {
                    position: relative;
                    background: var(--color-white);
                    padding: 0 15px;
                }

                #dashboard-elements .pie-chart-loading {
                    position: absolute;
                    top: 50%;
                    left: 50%;
                    transform: translate(-50%, -50%);
                    z-index: 10;
                    background: rgba(255, 255, 255, 0.9);
                    padding: 15px;
                    border-radius: 5px;
                    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
                    color: var(--color-secondary-text);
                    font-weight: 600;
                    font-size: 12px;
                }

                #dashboard-elements .pie-chart-loading .bi-arrow-clockwise {
                    font-size: 48px;
                    margin-bottom: 10px;
                    display: block;
                    color: var(--color-muted-text);
                    animation: websiteChartSpin 1s linear infinite;
                }

                #dashboard-elements .pie-chart-loading p {
                    margin: 0;
                    font-size: 14px;
                    color: var(--color-secondary-text);
                }

                #dashboard-elements .pie-chart-error {
                    padding: 15px;
                    background: var(--state-error-bg);
                    border: 1px solid var(--state-error-border);
                    border-radius: 4px;
                    color: var(--state-error-text);
                    text-align: center;
                    margin: 10px;
                    font-weight: 600;
                    font-size: 12px;
                }

                #dashboard-elements .pie-chart-error .bi {
                    margin-right: 8px;
                    color: var(--accent-error-red);
                }

                #dashboard-elements .pie-chart-canvas {
                    width: 100%;
                    max-width: 305px;
                    height: auto;
                    margin: 0 auto;
                    display: block;
                }

                #dashboard-elements .pie-chart-stats {
                    display: flex;
                    justify-content: space-around;
                    margin-top: 15px;
                    padding: 14px 0;
                    border-top: 2px solid var(--border-progress);
                    background: var(--background-primary);
                }

                #dashboard-elements .pie-stat-item {
                    text-align: center;
                    flex: 1;
                }

                #dashboard-elements .pie-stat-label {
                    display: block;
                    font-size: 14px;
                    color: var(--color-secondary-text);
                    font-weight: 600;
                    margin-bottom: 6px;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                }

                #dashboard-elements .pie-stat-value {
                    display: block;
                    font-size: 18px;
                    color: var(--color-value-text);
                    font-weight: 700;
                    line-height: 1.2;
                }

                #dashboard-elements .quick-stats-wrapper {
                    display: grid;
                    grid-template-columns: repeat(3, 1fr);
                    grid-template-rows: 1fr;
                    gap: 28px;
                    width: 100%;
                    height: auto;
                    box-sizing: border-box;
                    float: none;
                    clear: both;
                    overflow: visible;
                    align-items: stretch;
                    justify-items: stretch;
                    grid-auto-flow: row;
                    flex-direction: initial;
                    flex-wrap: initial;
                    position: relative;
                }

                #dashboard-elements .quick-stats-wrapper>div,
                #dashboard-elements .quick-stats-wrapper>* {
                    display: contents;
                }

                #dashboard-elements .pie-chart-container .quick-stats-wrapper {
                    display: block;
                    margin-top: 15px;
                }

                #dashboard-elements .pie-chart-container .quick-stats-wrapper .sub-stats {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 10px;
                }

                #dashboard-elements .stats-card {
                    background: var(--color-white);
                    border-radius: 0 0 10px 10px;
                    overflow: visible;
                    transition: box-shadow 0.3s ease;
                    display: flex;
                    flex-direction: column;
                    height: 100%;
                    margin: 0;
                    box-sizing: border-box;
                    box-shadow: var(--shadow-box-elevated);
                }

                #dashboard-elements .finance-card {
                    border-top: 3px solid var(--color-success-dark);
                }

                #dashboard-elements .members-card {
                    border-top: 3px solid var(--accent-blue);
                }

                #dashboard-elements .pending-card {
                    border-top: 3px solid var(--background-beige);
                }

                #dashboard-elements .stats-card .card-header {
                    padding: 8px 20px 6px;
                    border-bottom: 1px solid var(--border-title);
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    font-size: 13px;
                    font-weight: 600;
                    text-align: center;
                    border-radius: 10px 10px 0 0;
                    min-height: 44px;
                    box-sizing: border-box;
                }

                #dashboard-elements .quick-stats-wrapper .card-header h3,
                #dashboard-elements .dashboard-row-stats .card-header h3 {
                    text-align: center;
                    flex: 1;
                    margin: 0;
                }

                #dashboard-elements .quick-stats-wrapper .card-header h3 i,
                #dashboard-elements .dashboard-row-stats .card-header h3 i {
                    margin-right: 3px;
                    vertical-align: inherit;
                }

                #dashboard-elements .quick-stats-wrapper .card-header .badge,
                #dashboard-elements .dashboard-row-stats .card-header .badge {
                    color: white;
                    padding: 2px 8px;
                    border-radius: 12px;
                    font-size: 12px;
                    font-weight: 500;
                }

                #dashboard-elements .quick-stats-wrapper .increase-limit-badge,
                #dashboard-elements .dashboard-row-stats .increase-limit-badge {
                    background: var(--background-primary);
                    color: var(--color-title-text);
                    padding: 3px 10px;
                    border-radius: 100px;
                    font-size: 12px;
                    font-weight: 600;
                    text-decoration: none;
                    display: flex;
                    align-items: center;
                    gap: 3px;
                    transition: all 0.15s ease;
                    border: 1px solid var(--border-light);
                    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
                    flex-shrink: 0;
                }

                #dashboard-elements .quick-stats-wrapper .increase-limit-badge:hover,
                #dashboard-elements .dashboard-row-stats .increase-limit-badge:hover {
                    background: var(--background-light);
                    color: var(--color-darker-text);
                    text-decoration: none;
                    transform: none;
                    border-color: var(--border-hover);
                    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
                }

                #dashboard-elements .quick-stats-wrapper .finance-card .card-header,
                #dashboard-elements .dashboard-row-stats .finance-card .card-header {
                    background: var(--background-success-light);
                    color: var(--color-success-dark);
                }

                #dashboard-elements .quick-stats-wrapper .finance-card .card-header .badge,
                #dashboard-elements .dashboard-row-stats .finance-card .card-header .badge {
                    background: var(--background-success-pale);
                    color: var(--color-success-darker);
                }

                #dashboard-elements .quick-stats-wrapper .members-card .card-header,
                #dashboard-elements .dashboard-row-stats .members-card .card-header {
                    background: var(--background-blue-light);
                    color: var(--color-blue-dark);
                }

                #dashboard-elements .quick-stats-wrapper .members-card .card-header .badge,
                #dashboard-elements .dashboard-row-stats .members-card .card-header .badge {
                    background: var(--background-blue-pale);
                    color: var(--color-blue-dark);
                }

                #dashboard-elements .quick-stats-wrapper .pending-card .card-header,
                #dashboard-elements .dashboard-row-stats .pending-card .card-header {
                    background: var(--background-cream-light);
                    color: var(--color-cream-text);
                }

                #dashboard-elements .quick-stats-wrapper .pending-card .card-header .badge,
                #dashboard-elements .dashboard-row-stats .pending-card .card-header .badge {
                    background: var(--background-cream);
                    color: var(--color-cream-text);
                }

                #dashboard-elements .quick-stats-wrapper .card-body,
                #dashboard-elements .dashboard-row-stats .card-body {
                    padding: 7px 18px 16px;
                    flex: 1;
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    gap: 8px;
                }

                #dashboard-elements .quick-stats-wrapper .main-stat,
                #dashboard-elements .dashboard-row-stats .main-stat {
                    width: 100%;
                    margin-bottom: 0;
                    display: flex;
                    flex-direction: column;
                    justify-content: center;
                    align-items: center;
                    text-align: center;
                }

                #dashboard-elements .quick-stats-wrapper .right-section,
                #dashboard-elements .dashboard-row-stats .right-section {
                    width: 100%;
                    display: flex;
                    flex-direction: column;
                    justify-content: center;
                    gap: 12px;
                }

                #dashboard-elements .quick-stats-wrapper .stat-value,
                #dashboard-elements .dashboard-row-stats .stat-value {
                    font-size: 28px;
                    font-weight: 700;
                    color: var(--color-dark-text);
                    display: block;
                    text-align: center;
                    line-height: 1.2;
                }

                #dashboard-elements .quick-stats-wrapper .currency-symbol,
                #dashboard-elements .dashboard-row-stats .currency-symbol {
                    font-size: 0.9em;
                    margin-right: 2px;
                }

                #dashboard-elements .quick-stats-wrapper .stat-label,
                #dashboard-elements .dashboard-row-stats .stat-label {
                    font-size: 13px;
                    color: var(--color-muted-text);
                    text-align: center;
                    margin-bottom: 0;
                }

                #dashboard-elements .quick-stats-wrapper .sub-stats,
                #dashboard-elements .dashboard-row-stats .sub-stats {
                    display: grid;
                    grid-template-columns: repeat(3, 1fr);
                    gap: 8px;
                    min-width: 140px;
                }

                #dashboard-elements .quick-stats-wrapper .finance-card .sub-stats,
                #dashboard-elements .dashboard-row-stats .finance-card .sub-stats {
                    display: grid;
                    grid-template-columns: repeat(2, 1fr);
                    grid-template-rows: repeat(2, 1fr);
                    gap: 8px;
                    min-width: 140px;
                }

                #dashboard-elements .quick-stats-wrapper .sub-stat,
                #dashboard-elements .dashboard-row-stats .sub-stat {
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    justify-content: center;
                    text-align: center;
                    padding: 0 6px;
                    background: var(--background-card);
                    border-radius: 4px;
                    border: 1px solid var(--border-standard);
                    font-size: 12px;
                    min-height: 44px;
                    transition: all 0.3s ease;
                    transform: translateY(0);
                }

                #dashboard-elements .quick-stats-wrapper .pending-card .sub-stats,
                #dashboard-elements .dashboard-row-stats .pending-card .sub-stats {
                    display: grid;
                    grid-template-columns: repeat(3, 1fr);
                    grid-template-rows: repeat(2, 1fr);
                    gap: 8px;
                    width: 100%;
                }

                #dashboard-elements .quick-stats-wrapper .sub-value,
                #dashboard-elements .dashboard-row-stats .sub-value {
                    font-size: 14px;
                    font-weight: 600;
                    color: var(--color-dark-text);
                    line-height: 1.2;
                    margin-bottom: 2px;
                    display: block;
                }

                #dashboard-elements .quick-stats-wrapper .sub-label,
                #dashboard-elements .dashboard-row-stats .sub-label {
                    font-size: 11px;
                    color: var(--color-muted-text);
                    line-height: 1.3;
                    display: block;
                }

                #dashboard-elements .quick-stats-wrapper a,
                #dashboard-elements .dashboard-row-stats a {
                    text-decoration: none;
                    color: inherit;
                }

                #dashboard-elements .quick-stats-wrapper a:hover,
                #dashboard-elements .dashboard-row-stats a:hover {
                    text-decoration: none;
                }

                #dashboard-elements .quick-stats-wrapper .member-limit-notice,
                #dashboard-elements .dashboard-row-stats .member-limit-notice {
                    background: var(--background-light);
                    border: 1px solid var(--border-light);
                    border-radius: 6px;
                    padding: 8px 12px;
                    font-size: 12px;
                    color: var(--color-subtle-text);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    gap: 6px;
                    margin-top: 4px;
                    text-align: center;
                }

                #dashboard-elements .quick-stats-wrapper .simple-link-card {
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    min-height: 100px;
                }

                #dashboard-elements .quick-stats-wrapper .simple-link {
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    font-size: 14px;
                    font-weight: 600;
                    color: var(--color-standard-text);
                    text-decoration: none;
                    padding: 16px;
                    border-radius: 6px;
                    transition: background-color 0.2s;
                }

                #dashboard-elements .quick-stats-wrapper .simple-link:hover {
                    background-color: var(--background-hover);
                    text-decoration: none;
                }

                #dashboard-elements .website-resources-chart .box-card {
                    background: var(--color-white);
                    border-radius: 10px;
                    box-shadow: 0 0 1px rgba(0, 0, 0, 0.15) inset, 0 0 3px rgba(0, 0, 0, 0.15);
                    margin-bottom: 0;
                    overflow: hidden;
                }

                #dashboard-elements .box-card .box-card-alert {
                    background: var(--state-info-bg);
                    border: 1px solid var(--state-info-border);
                    border-radius: 8px;
                    padding: 12px 16px;
                    margin-bottom: 20px;
                    font-size: 13px;
                    color: var(--state-info-text);
                }

                #dashboard-elements .website-resources-chart .progress-group {
                    list-style: none;
                    padding: 0;
                    margin: 0;
                    display: grid;
                    grid-template-columns: repeat(2, 1fr);
                    gap: 20px;
                }

                #dashboard-elements .website-resources-chart .progress-group li {
                    margin-bottom: 0;
                    padding: 15px;
                    background: var(--background-subtle);
                    display: flex;
                    flex-direction: column;
                    width: 100%;
                    box-sizing: border-box;
                    position: relative;
                    border-radius: 12px;
                    overflow: hidden;
                    transition: all 0.3s ease;
                    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
                    border: 1px solid var(--border-progress);
                }

                #dashboard-elements .website-resources-chart .progress-header {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    width: 100%;
                }

                #dashboard-elements .website-resources-chart .progress-group label {
                    display: flex;
                    align-items: center;
                    justify-content: flex-start;
                    font-size: 14px;
                    font-weight: 600;
                    color: var(--color-standard-text);
                    margin-bottom: 0;
                    gap: 6px;
                    flex: 1;
                }

                #dashboard-elements .pull-right {
                    float: right;
                }

                #dashboard-elements .website-resources-chart .progress-actions .email-address-display {
                    position: absolute;
                    top: -65px;
                    right: 0;
                    color: var(--color-link-text);
                    font-size: 11px;
                    z-index: 3;
                    background: none;
                    padding: 0;
                    border: none;
                    margin: 0;
                }

                #dashboard-elements .website-resources-chart .progress-group label i {
                    width: 20px;
                    height: 20px;
                    margin: 0;
                    color: var(--color-muted-text);
                    font-size: 16px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    flex-shrink: 0;
                }

                #dashboard-elements .website-resources-chart .progress-actions {
                    display: flex;
                    gap: 8px;
                    align-items: center;
                    flex-wrap: wrap;
                    justify-content: flex-end;
                    position: absolute;
                    top: 12px;
                    right: 15px;
                    margin: 0;
                    flex-shrink: 0;
                    z-index: 2;
                    max-height: 24px;
                }

                #dashboard-elements .website-resources-chart li:has(#increase_email_limit) .progress-actions,
                #dashboard-elements .website-resources-chart .progress-actions:has(#increase_email_limit) {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 8px;
                    align-items: start;
                }

                #dashboard-elements .website-resources-chart .progress-actions #increase_email_limit,
                #dashboard-elements .website-resources-chart .progress-actions .popup {
                    width: 100%;
                    box-sizing: border-box;
                }

                #dashboard-elements .website-resources-chart .progress-container,
                #dashboard-elements .website-resources-chart .status-content {
                    height: 34px;
                    min-height: 34px;
                    max-height: 34px;
                }

                #dashboard-elements .website-resources-chart .progress-container {
                    border: 0px solid var(--border-light);
                    border-radius: 50px;
                    position: relative;
                    overflow: hidden;
                    width: 100%;
                    display: block;
                    margin: 15px 0 0 0;
                    box-sizing: border-box;
                }

                #dashboard-elements .website-resources-chart .progress-data {
                    position: absolute;
                    top: 50%;
                    left: 50%;
                    transform: translate(-50%, -50%);
                    font-size: 12px;
                    font-weight: 600;
                    z-index: 2;
                    text-align: center;
                    width: 100%;
                    line-height: 1;
                    padding: 0;
                }

                #dashboard-elements .website-resources-chart .progress-bar {
                    height: 100%;
                    transition: width 0.3s ease;
                    position: relative;
                }

                #dashboard-elements .website-resources-chart .status-content p {
                    margin: 0;
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    font-size: 13px;
                }

                #dashboard-elements .website-resources-chart .increase-limit-badge {
                    background: var(--background-primary);
                    color: var(--color-title-text);
                    padding: 3px 10px;
                    border-radius: 100px;
                    font-size: 12px;
                    font-weight: 600;
                    text-decoration: none;
                    display: flex;
                    align-items: center;
                    gap: 3px;
                    transition: all 0.15s ease;
                    border: 1px solid var(--border-light);
                    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
                    flex-shrink: 0;
                }

                #dashboard-elements .website-resources-chart .increase-limit-badge:hover {
                    background: var(--background-light);
                    color: var(--color-darker-text);
                    text-decoration: none;
                    transform: none;
                    border-color: var(--border-hover);
                    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
                }

                #dashboard-elements .website-resources-chart .status-check {
                    margin: 0;
                }

                #dashboard-elements .website-resources-chart .status-content {
                    border-radius: 8px;
                    font-size: 13px;
                    justify-content: center;
                    height: auto;
                    line-height: 1.4;
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    padding: 8px;
                    min-height: 0;
                    max-height: none;
                    margin: 8px 0 0;
                    flex-grow: 0 !important;
                    border: 1px solid var(--border-content);
                    background: var(--color-white);
                    text-align: center;
                    color: var(--color-subtle-text);
                }

                #dashboard-elements .website-resources-chart .status-content.status-error {
                    background: var(--state-danger-bg);
                    border-color: var(--state-danger-border);
                    color: var(--state-danger-text);
                }

                #dashboard-elements .website-resources-chart .status-content.status-error a {
                    background: var(--accent-red);
                    color: var(--color-white);
                    padding: 4px 12px;
                    border-radius: 4px;
                    text-decoration: none;
                    font-weight: 600;
                    display: inline-block;
                    font-size: 12px;
                }

                #dashboard-elements .website-resources-chart .status-content.status-success {
                    background: var(--state-success-bg);
                    border-color: var(--state-success-border);
                    color: var(--state-success-text);
                }

                #dashboard-elements .website-resources-chart .status-content.status-loading {
                    background: var(--background-primary);
                    border-color: var(--border-content);
                    color: var(--color-muted-text);
                }

                #dashboard-elements .website-resources-chart .status-content.status-warning {
                    background: var(--state-warning-bg);
                    border-color: var(--state-warning-border);
                    color: var(--state-warning-text);
                }

                #dashboard-elements .website-resources-chart .status-check {
                    display: flex;
                    flex-direction: column;
                    height: 100%;
                }

                #dashboard-elements .website-resources-chart .status-check .progress-header {
                    margin-bottom: 8px;
                }

                #dashboard-elements .website-resources-chart .progress-group li .progress-container {
                    flex-grow: 1;
                }

                #dashboard-elements .progress-bar-full-green {
                    width: 100%;
                    background: var(--accent-progress-good);
                }

                #dashboard-elements .progress-container {
                    background: var(--color-secondary-text);
                    color: var(--color-white);
                    font-size: 12px;
                    font-weight: bold;
                    line-height: 48px;
                    height: 48px;
                    overflow: hidden;
                    position: relative;
                    width: 90%;
                    margin: 10px auto 5px;
                    display: block;
                }

                #dashboard-elements .status-check {
                    margin: 0;
                }

                #dashboard-elements .progress-container .progress-bar {
                    padding: 2px;
                    height: 48px;
                    float: left;
                }

                #dashboard-elements .email-address-display {
                    float: right;
                    color: var(--color-link-text);
                    font-size: 11px;
                    font-weight: normal;
                }

                #dashboard-elements .loading-spinner {
                    font-size: 14px;
                    animation: spin 1s linear infinite;
                }

                #dashboard-elements .loading-text {
                    font-size: 13px;
                    font-weight: bold;
                }

                #dashboard-elements .map-api-message {
                    display: none;
                }

                #dashboard-elements .cleanup-tools-dropdown {
                    width: 175px;
                }

                #dashboard-elements .month-label {
                    margin-top: 0;
                }

                #dashboard-elements .non-appsumo-member-count {
                    background: var(--accent-progress-good);
                }

                #dashboard-elements .unblock-email-modal {
                    display: none;
                }

                #dashboard-elements .unblock-email-title {
                    font-weight: normal;
                }

                #dashboard-elements .unblock-email-input {
                    width: 90%;
                    margin-top: 5px;
                }

                #dashboard-elements .unblock-email-button {
                    margin: 15px auto 0;
                    width: 94%;
                }

                #dashboard-elements .setup-link {
                    line-height: 20px;
                    height: auto;
                    text-decoration: underline;
                    font-size: 14px;
                    display: inline;
                }

                @keyframes spin {
                    from {
                        transform: rotate(0deg);
                    }

                    to {
                        transform: rotate(360deg);
                    }
                }

                /* =================================
   MOBILE RESPONSIVE RULES
   ================================= */
                @media (max-width: 768px) {
                    #dashboard-elements .charts-wrapper {
                        display: block;
                    }

                    #dashboard-elements .pie-chart-canvas {
                        max-width: 100%;
                    }

                    #dashboard-elements .mobile-stack {
                        display: grid !important;
                        grid-template-columns: 1fr !important;
                        grid-template-rows: auto !important;
                        gap: 0;
                        margin-bottom: 20px;
                    }

                    #dashboard-elements .dashboard-stats-row.mobile-stack,
                    #dashboard-elements .quick-links-compact.mobile-stack,
                    #dashboard-elements .progress-group.mobile-stack,
                    #dashboard-elements .sub-stats.mobile-stack {
                        gap: 20px;
                        margin-bottom: 20px;
                        min-width: 0 !important;
                    }

                    #dashboard-elements .sub-stats.mobile-stack {
                        margin-bottom: 0;
                        gap: 10px !important;
                    }

                    #dashboard-elements .list-card .list-header {
                        padding: 10px;
                        gap: 0;
                    }

                    #dashboard-elements .website-analytics-chart {
                        display: block;
                        width: 100%;
                        overflow-x: auto;
                        overflow-y: hidden;
                        -webkit-overflow-scrolling: touch;
                    }

                    #dashboard-elements #memberJoinChart {
                        width: 800px;
                        min-width: 800px;
                        max-width: none;
                    }

                    #dashboard-elements .cleanup-tools-container {
                        display: none;
                    }
                }

                .bd-maps-tip {
                    position: relative;
                }

                .bd-maps-tip::after,
                .bd-maps-tip::before {
                    position: absolute;
                    left: 50%;
                    opacity: 0;
                    pointer-events: none;
                    transform: translate(-50%, -4px);
                    transition: opacity .16s ease, transform .16s ease;
                    z-index: 1070;
                }

                .bd-maps-tip::after {
                    content: attr(data-bd-tip);
                    top: calc(100% + 10px);
                    padding: 7px 12px;
                    border-radius: 7px;
                    background: #111827;
                    color: #fff;
                    font-size: 12px;
                    font-weight: 500;
                    line-height: 1.2;
                    letter-spacing: .01em;
                    white-space: nowrap;
                    box-shadow: 0 8px 20px rgba(17, 24, 39, .22);
                }

                .bd-maps-tip::before {
                    content: "";
                    top: calc(100% - 2px);
                    border: 6px solid transparent;
                    border-bottom-color: #111827;
                }

                .bd-maps-tip:hover::after,
                .bd-maps-tip:hover::before,
                .bd-maps-tip:focus-visible::after,
                .bd-maps-tip:focus-visible::before {
                    opacity: 1;
                    transform: translate(-50%, 0);
                }

                .bd-maps-status-trigger {
                    display: inline-flex;
                    align-items: center;
                    gap: 7px;
                    padding: 0;
                    border: 0;
                    background: none;
                    color: inherit;
                    font: inherit;
                    font-weight: 600;
                    cursor: pointer;
                }

                .bd-maps-status-trigger:hover .bd-maps-status-title {
                    text-decoration: underline;
                    text-underline-offset: 3px;
                }

                .bd-maps-status-chevron {
                    font-size: 11px;
                    opacity: .7;
                    transition: transform .16s ease;
                }

                .bd-maps-status-trigger:hover .bd-maps-status-chevron {
                    transform: translateX(2px);
                }

                .bd-maps-status-ok {
                    font-weight: 600;
                }

                .bd-maps-modal-backdrop {
                    position: fixed;
                    top: 0;
                    right: 0;
                    bottom: 0;
                    left: 0;
                    z-index: 100000;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    padding: 16px;
                    background: rgba(17, 24, 39, .45);
                    opacity: 0;
                    transition: opacity .18s ease;
                }

                .bd-maps-modal-backdrop.is-open {
                    opacity: 1;
                }

                .bd-maps-modal {
                    width: 100%;
                    max-width: 520px;
                    max-height: calc(100vh - 32px);
                    overflow: auto;
                    border-radius: 12px;
                    background: #fff;
                    color: #1f2937;
                    font-size: 14px;
                    text-align: left;
                    box-shadow: 0 24px 48px rgba(17, 24, 39, .25);
                    transform: translateY(8px) scale(.98);
                    transition: transform .18s ease;
                }

                .bd-maps-modal-backdrop.is-open .bd-maps-modal {
                    transform: none;
                }

                .bd-maps-modal-head {
                    display: flex;
                    align-items: center;
                    gap: 12px;
                    padding: 18px 20px 14px;
                    border-bottom: 1px solid #f1f5f9;
                }

                .bd-maps-modal-icon {
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    flex: 0 0 34px;
                    width: 34px;
                    height: 34px;
                    border-radius: 50%;
                    font-size: 15px;
                }

                .bd-maps-sev-error .bd-maps-modal-icon {
                    background: #fef2f2;
                    color: #dc2626;
                }

                .bd-maps-sev-warning .bd-maps-modal-icon {
                    background: #fffbeb;
                    color: #b45309;
                }

                .bd-maps-modal-head h3 {
                    flex: 1;
                    margin: 0;
                    font-size: 16px;
                    font-weight: 600;
                    line-height: 1.3;
                }

                .bd-maps-modal-close {
                    padding: 4px;
                    border: 0;
                    background: none;
                    color: #9ca3af;
                    font-size: 24px;
                    line-height: 1;
                    cursor: pointer;
                }

                .bd-maps-modal-close:hover {
                    color: #374151;
                }

                .bd-maps-modal-body {
                    padding: 16px 20px 6px;
                }

                .bd-maps-modal-detail {
                    margin: 0 0 16px;
                    color: #4b5563;
                    line-height: 1.55;
                }

                .bd-maps-modal-body h4 {
                    margin: 0 0 10px;
                    color: #6b7280;
                    font-size: 12px;
                    font-weight: 600;
                    letter-spacing: .05em;
                    text-transform: uppercase;
                }

                .bd-maps-modal-steps {
                    margin: 0 0 10px;
                    padding: 0;
                    list-style: none;
                    counter-reset: bdmapsstep;
                }

                .bd-maps-modal-steps li {
                    position: relative;
                    padding: 1px 0 12px 36px;
                    line-height: 1.5;
                    counter-increment: bdmapsstep;
                }

                .bd-maps-modal-steps li::before {
                    content: counter(bdmapsstep);
                    position: absolute;
                    top: 0;
                    left: 0;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    width: 24px;
                    height: 24px;
                    border-radius: 50%;
                    background: #eef2ff;
                    color: #4338ca;
                    font-size: 12px;
                    font-weight: 600;
                }

                .bd-maps-modal-actions {
                    display: flex;
                    flex-wrap: wrap;
                    justify-content: flex-end;
                    gap: 8px;
                    padding: 14px 20px 18px;
                    border-top: 1px solid #f1f5f9;
                }

                .bd-maps-modal-actions a {
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                    padding: 9px 15px;
                    border-radius: 8px;
                    font-size: 13px;
                    font-weight: 600;
                    text-decoration: none;
                }

                .bd-maps-modal-primary {
                    background: #2563eb;
                    color: #fff !important;
                }

                .bd-maps-modal-primary:hover {
                    background: #1d4ed8;
                }

                .bd-maps-modal-secondary {
                    border: 1px solid #d1d5db;
                    background: #fff;
                    color: #374151 !important;
                }

                .bd-maps-modal-secondary:hover {
                    background: #f9fafb;
                }

                .bd-maps-sev-success .bd-maps-modal-icon {
                    background: #f0fdf4;
                    color: #16a34a;
                }

                .bd-maps-modal-result {
                    display: none;
                    margin: 0 0 14px;
                    padding: 10px 12px;
                    border: 1px solid #e5e7eb;
                    border-radius: 8px;
                    background: #f9fafb;
                    color: #374151;
                    font-size: 13px;
                    font-weight: 600;
                    line-height: 1.4;
                }

                .bd-maps-modal-result.is-success {
                    border-color: #bbf7d0;
                    background: #f0fdf4;
                    color: #166534;
                }

                .bd-maps-modal-result.is-error {
                    border-color: #fecaca;
                    background: #fef2f2;
                    color: #b91c1c;
                }

                .bd-maps-modal-result.is-warning {
                    border-color: #fde68a;
                    background: #fffbeb;
                    color: #b45309;
                }

                .bd-maps-modal-actions .is-busy {
                    opacity: .7;
                    pointer-events: none;
                }

                .bd-maps-spin {
                    display: inline-block;
                    animation: bd-maps-spin .8s linear infinite;
                }

                @keyframes bd-maps-spin {
                    to {
                        transform: rotate(360deg);
                    }
                }

                .bd-maps-keylabel {
                    margin-right: 4px;
                    font-size: 11px;
                    font-weight: 700;
                    letter-spacing: .04em;
                    text-transform: uppercase;
                    opacity: .75;
                }

                .bd-maps-settings {
                    margin: 6px 0 12px;
                    padding: 14px 14px 12px;
                    border: 1px solid #e5e7eb;
                    border-radius: 10px;
                    background: #f9fafb;
                }

                .bd-maps-field {
                    margin-bottom: 12px;
                }

                .bd-maps-field label {
                    display: block;
                    margin: 0 0 5px;
                    color: #111827;
                    font-size: 13px;
                    font-weight: 600;
                }

                .bd-maps-field label span {
                    margin-left: 4px;
                    color: #9ca3af;
                    font-weight: 400;
                }

                .bd-maps-field input[type=text] {
                    width: 100%;
                    height: 36px;
                    padding: 0 10px;
                    border: 1px solid #d1d5db;
                    border-radius: 8px;
                    background: #fff;
                    color: #111827;
                    font-family: Menlo, Consolas, monospace;
                    font-size: 13px;
                }

                .bd-maps-field input[type=text]::placeholder {
                    color: #9ca3af;
                }

                .bd-maps-field input[type=text]:focus {
                    border-color: #2563eb;
                    outline: none;
                    box-shadow: 0 0 0 3px rgba(37, 99, 235, .15);
                }

                .bd-maps-field-msg {
                    margin-top: 4px;
                    color: #6b7280;
                    font-size: 12px;
                    line-height: 1.4;
                }

                .bd-maps-field.has-error input[type=text] {
                    border-color: #dc2626;
                }

                .bd-maps-field.has-error .bd-maps-field-msg {
                    color: #b91c1c;
                    font-weight: 600;
                }

                .bd-maps-field.is-recommended .bd-maps-field-msg {
                    padding: 7px 9px;
                    border-radius: 6px;
                    background: #fffbeb;
                    color: #92400e;
                    font-weight: 600;
                }

                .bd-maps-switch {
                    display: inline-flex !important;
                    align-items: center;
                    gap: 10px;
                    cursor: pointer;
                }

                .bd-maps-switch input {
                    position: absolute;
                    opacity: 0;
                }

                .bd-maps-switch-track {
                    position: relative;
                    flex: 0 0 auto;
                    width: 38px;
                    height: 22px;
                    margin: 0 !important;
                    border-radius: 11px;
                    background: #d1d5db;
                    transition: background .15s;
                }

                .bd-maps-switch-track::after {
                    content: "";
                    position: absolute;
                    top: 3px;
                    left: 3px;
                    width: 16px;
                    height: 16px;
                    border-radius: 50%;
                    background: #fff;
                    box-shadow: 0 1px 2px rgba(0, 0, 0, .2);
                    transition: transform .15s;
                }

                .bd-maps-switch input:checked+.bd-maps-switch-track {
                    background: #16a34a;
                }

                .bd-maps-switch input:checked+.bd-maps-switch-track::after {
                    transform: translateX(16px);
                }

                .bd-maps-switch input:focus-visible+.bd-maps-switch-track {
                    box-shadow: 0 0 0 3px rgba(37, 99, 235, .25);
                }

                .bd-maps-switch-text {
                    margin: 0 !important;
                    color: #111827 !important;
                    font-weight: 600 !important;
                }

                .bd-maps-settings-foot {
                    display: flex;
                    align-items: center;
                    justify-content: flex-end;
                    gap: 12px;
                    padding-top: 4px;
                }

                .bd-maps-settings-status {
                    flex: 1 1 auto;
                    color: #4b5563;
                    font-size: 12px;
                }

                .bd-maps-settings-status.is-error {
                    color: #b91c1c;
                    font-weight: 600;
                }

                .bd-maps-settings-save {
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                    padding: 9px 15px;
                    border: 0;
                    border-radius: 8px;
                    font-size: 13px;
                    font-weight: 600;
                }

                .bd-maps-settings-save:disabled {
                    background: #93c5fd;
                    cursor: not-allowed;
                }
            </style>
            <div id="dashboard-elements" class="content_frame">




                <style type="text/css">
                    /* ================================
MODERN QUICK START SECTION
CSS for Admin Dashboard Setup Widget
================================ */
                    #dashboard-elements .box-card.quick-start {
                        margin-bottom: 30px;
                    }

                    #dashboard-elements .box-card .quick-start h2 span {
                        font-size: 16px;
                        font-weight: 400;
                        letter-spacing: 0;
                        margin: 5px 0 3px;
                    }

                    /* ================================
CONTENT WRAPPER - 3 EQUAL COLUMNS
================================ */
                    #dashboard-elements .box-card .setup-content-wrapper {
                        display: flex;
                        gap: 26px;
                        align-items: stretch;
                    }

                    /* ================================
COLUMN 1: WEBSITE PREVIEW (33.33%)
================================ */
                    #dashboard-elements .box-card .website-preview-column {
                        flex: 1;
                        background: var(--background-card);
                        border-radius: 10px;
                        overflow: hidden;
                        border: 1px solid var(--border-standard);
                        box-shadow: var(--shadow-card);
                        display: flex;
                        flex-direction: column;
                    }

                    #dashboard-elements .box-card .website-preview-column h2.fitted-title {
                        margin: 0;
                        width: 100%;
                        border-radius: 0;
                    }

                    #dashboard-elements .box-card .website-preview-column h2.fitted-title span {
                        min-width: 0;
                        overflow: hidden;
                        text-overflow: ellipsis;
                        white-space: nowrap;
                        padding-left: 1px;
                    }

                    #dashboard-elements .box-card .website-screenshot-container {
                        width: 100%;
                        position: relative;
                        overflow: hidden;
                        aspect-ratio: 16 / 9;
                    }

                    #dashboard-elements .box-card .website-screenshot-container .loading-state {
                        display: flex;
                        flex-direction: column;
                        align-items: center;
                        justify-content: center;
                    }

                    #dashboard-elements .box-card .website-screenshot-container img {
                        width: 100%;
                        height: 100%;
                        display: block;
                        object-fit: cover;
                        object-position: top;
                    }

                    #dashboard-elements .box-card .website-screenshot-link {
                        display: block;
                        position: relative;
                    }

                    #dashboard-elements .box-card .website-screenshot-overlay {
                        position: absolute;
                        inset: 0;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        background: rgba(0, 0, 0, 0);
                        color: var(--color-white);
                        font-size: 22px;
                        opacity: 0;
                        transition: background 0.2s ease, opacity 0.2s ease;
                    }

                    #dashboard-elements .box-card .website-screenshot-link:hover .website-screenshot-overlay {
                        background: rgba(0, 0, 0, 0.25);
                        opacity: 1;
                    }

                    #dashboard-elements .box-card .ssl-domain-label {
                        box-shadow: 0px 6px 10px 0px rgba(0, 0, 0, 0.2);
                        position: absolute;
                        transform: rotate(30deg);
                        right: -95px;
                        top: 20px;
                        margin: 0;
                        padding: 0;
                        width: 100%;
                        z-index: 10;
                    }

                    #dashboard-elements .box-card .website-metadata {
                        padding: 20px;
                        background: var(--background-subtle);
                        display: flex;
                        flex-direction: column;
                        gap: 12px;
                        justify-content: space-between;
                        flex: 1;
                    }

                    #dashboard-elements .box-card .website-meta-item {
                        font-size: 13px;
                        color: var(--color-standard-text);
                        display: flex;
                        align-items: center;
                        gap: 6px;
                    }

                    #dashboard-elements .box-card .website-meta-item i {
                        color: var(--color-muted-text);
                        font-size: 14px;
                    }

                    #dashboard-elements .box-card .meta-value {
                        color: var(--color-dark-text);
                        font-weight: 500;
                    }

                    #dashboard-elements .box-card .meta-link {
                        color: var(--accent-blue);
                        text-decoration: none;
                        transition: opacity 0.2s ease;
                    }

                    #dashboard-elements .box-card .meta-link:hover {
                        opacity: 0.7;
                        text-decoration: underline;
                    }

                    #dashboard-elements .box-card .meta-domain {
                        font-weight: 600;
                        display: inline-flex;
                        align-items: center;
                        gap: 5px;
                    }

                    #dashboard-elements .box-card .meta-domain i {
                        font-size: 11px;
                        color: inherit;
                        opacity: 0;
                        transition: opacity 0.2s ease;
                    }

                    #dashboard-elements .box-card .meta-domain:hover i {
                        opacity: 1;
                    }

                    #dashboard-elements .box-card .meta-count {
                        font-weight: 700;
                    }

                    #dashboard-elements .box-card .meta-pill {
                        display: inline-flex;
                        align-items: center;
                        padding: 2px 10px;
                        border-radius: 50px;
                        background: var(--background-light);
                        color: var(--color-dark-text);
                        font-size: 11px;
                        font-weight: 600;
                    }

                    /* ================================
COLUMN 2: TASKS WITH PROGRESS BAR (33.33%)
================================ */
                    #dashboard-elements .box-card .tasks-column {
                        flex: 1;
                        display: flex;
                        flex-direction: column;
                        gap: 0;
                    }

                    #dashboard-elements .box-card .progress-bar-section {
                        background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
                        border-radius: 10px;
                        border: 1px solid var(--border-standard);
                        padding: 20px;
                        margin-bottom: 20px;
                    }

                    #dashboard-elements .box-card .progress-bar-container {
                        width: 100%;
                        height: 12px;
                        background: #e5e7eb;
                        border-radius: 10px;
                        overflow: hidden;
                        margin-bottom: 12px;
                    }

                    #dashboard-elements .box-card .progress-bar-fill {
                        height: 100%;
                        background: linear-gradient(90deg, #10b981 0%, #059669 100%);
                        border-radius: 10px;
                        transition: width 0.6s ease;
                    }

                    #dashboard-elements .box-card .progress-info {
                        display: flex;
                        align-items: center;
                        gap: 12px;
                        font-size: 13px;
                    }

                    #dashboard-elements .box-card .progress-percent {
                        font-size: 24px;
                        font-weight: 700;
                        color: var(--color-dark-text);
                    }

                    #dashboard-elements .box-card .progress-label {
                        font-weight: 600;
                        color: var(--color-dark-text);
                    }

                    #dashboard-elements .box-card .progress-phase {
                        margin-left: auto;
                        background: var(--color-white);
                        padding: 4px 12px;
                        border-radius: 20px;
                        font-weight: 600;
                        color: var(--color-standard-text);
                    }

                    #dashboard-elements .box-card .tasks-checklist {
                        display: flex;
                        flex-direction: column;
                        gap: 15px;
                        flex: 1;
                        justify-content: space-between;
                    }

                    #dashboard-elements .box-card .task-item {
                        background: var(--color-white);
                        border: 1px solid var(--background-blue-pale);
                        border-radius: 10px;
                        padding: 18px 20px;
                        display: flex;
                        align-items: center;
                        gap: 15px;
                        transition: all 250ms ease-in-out;
                        position: relative;
                    }

                    #dashboard-elements .box-card .task-item:not(.completed):hover {
                        background: var(--background-blue-light);
                        border-color: var(--accent-blue);
                    }

                    #dashboard-elements .box-card .task-item.completed {
                        background: var(--background-success-light);
                        border-color: var(--background-success-medium);
                    }

                    #dashboard-elements .box-card .task-checkbox {
                        font-size: 24px;
                        flex-shrink: 0;
                        color: #425b76;
                    }

                    #dashboard-elements .box-card .task-item.completed .task-checkbox {
                        color: var(--color-success-dark);
                    }

                    #dashboard-elements .box-card .task-content {
                        flex: 1;
                        display: flex;
                        flex-direction: column;
                        gap: 6px;
                    }

                    #dashboard-elements .box-card .task-title {
                        font-size: 15px;
                        font-weight: 600;
                        color: var(--color-dark-text);
                        display: block;
                        text-decoration: none;
                    }

                    #dashboard-elements .box-card .task-title:hover {
                        color: var(--color-blue-dark);
                    }

                    #dashboard-elements .box-card .task-links {
                        display: flex;
                        gap: 12px;
                    }

                    #dashboard-elements .box-card .task-links a {
                        font-size: 12px;
                        color: #425b76;
                        font-weight: 600;
                        text-decoration: none;
                        transition: opacity 0.2s ease;
                    }

                    #dashboard-elements .box-card .task-links a:hover {
                        opacity: 0.7;
                        text-decoration: none;
                    }

                    #dashboard-elements .box-card .task-links a i {
                        font-size: 11px;
                        margin-left: 2px;
                        vertical-align: text-bottom;
                    }

                    #dashboard-elements .box-card .task-action-btn {
                        background: #2563eb;
                        color: #ffffff;
                        font-size: 13px;
                        padding: 0 20px;
                        line-height: 36px;
                        border-radius: 50px;
                        font-weight: 700;
                        text-decoration: none;
                        transition: all 250ms ease-in-out;
                        border: none;
                        white-space: nowrap;
                        flex-shrink: 0;
                    }

                    #dashboard-elements .box-card .task-action-btn:hover {
                        background: #1d4ed8;
                        color: #ffffff;
                        text-decoration: none;
                    }

                    #dashboard-elements .box-card .task-action-btn.completed {
                        background: var(--background-success-medium);
                        color: var(--color-success-dark);
                    }

                    #dashboard-elements .box-card .task-action-btn.completed:hover {
                        background: var(--background-success-medium);
                        opacity: 0.9;
                    }

                    #dashboard-elements .box-card .task-action-btn i {
                        margin-right: 3px;
                    }

                    /* ================================
COLUMN 3: QUICK LINKS (33.33%)
================================ */
                    #dashboard-elements .box-card .quick-links-column {
                        flex: 1;
                        background: var(--background-card);
                        border-radius: 10px;
                        border: 1px solid var(--border-standard);
                        box-shadow: var(--shadow-card);
                        padding: 20px;
                        display: flex;
                        flex-direction: column;
                        gap: 8px;
                    }

                    #dashboard-elements .box-card .quick-links-title {
                        font-size: 16px;
                        font-weight: 600;
                        color: var(--color-dark-text);
                        margin: 0 0 12px;
                        padding-bottom: 12px;
                        border-bottom: 1px solid var(--border-standard);
                    }

                    #dashboard-elements .box-card .quick-link-item {
                        display: flex;
                        align-items: center;
                        gap: 12px;
                        padding: 12px 15px;
                        background: var(--color-white);
                        border: 1px solid var(--background-blue-pale);
                        border-radius: 8px;
                        text-decoration: none;
                        color: var(--color-standard-text);
                        font-size: 14px;
                        font-weight: 500;
                        transition: all 0.2s ease;
                    }

                    #dashboard-elements .box-card .quick-link-item:hover {
                        background: var(--background-blue-light);
                        border-color: var(--accent-blue);
                        color: var(--color-dark-text);
                        text-decoration: none;
                    }

                    #dashboard-elements .box-card .quick-link-item i:first-child {
                        font-size: 18px;
                        color: var(--accent-blue);
                    }

                    #dashboard-elements .box-card .quick-link-item span {
                        flex: 1;
                    }

                    #dashboard-elements .box-card .quick-link-item i:last-child {
                        font-size: 14px;
                        color: var(--color-standard-text);
                        opacity: 0.5;
                        transition: opacity 0.2s ease;
                    }

                    #dashboard-elements .box-card .quick-link-item:hover i:last-child {
                        opacity: 1;
                    }

                    /* AI Logo Generator CTA — matches the gradient launcher used on viewWebsites.php
   so the entry point looks identical regardless of where the admin discovers it. */
                    #dashboard-elements .box-card .quick-link-item.quick-link-item-ai-logo {
                        background: linear-gradient(45deg, #2563eb 0%, #7c3aed 100%);
                        border-color: transparent;
                        color: #fff;
                        font-weight: bold;
                    }

                    #dashboard-elements .box-card .quick-link-item.quick-link-item-ai-logo:hover {
                        background: linear-gradient(45deg, #1d4ed8 0%, #6d28d9 100%);
                        border-color: transparent;
                        color: #fff;
                    }

                    #dashboard-elements .box-card .quick-link-item.quick-link-item-ai-logo i:first-child {
                        color: #fff;
                        opacity: 1;
                    }

                    /* ================================
SETUP WIZARD BUTTON PULSE ANIMATION
================================ */
                    @keyframes setupWizardPulse {

                        0%,
                        100% {
                            background: transparent;
                            box-shadow: 0 0 0 1px inset #ebeff3;
                            transform: scale(1);
                        }

                        50% {
                            background: transparent;
                            box-shadow: 0 0 0 1px inset #ebeff3, 0 0 5px .5rem #ebeff340;
                            transform: scale(1.04);
                        }
                    }

                    #dashboard-elements .sbuttonwiz6.setupWizard {
                        animation: setupWizardPulse 3s ease-in-out infinite;
                        transition: all 0.3s ease;
                    }

                    #dashboard-elements .box-card.cockpit-mode .quick-links-column {
                        background: none;
                        border: 0;
                        border-radius: 0;
                        box-shadow: none;
                        padding: 0;
                    }

                    #dashboard-elements .sbuttonwiz6.setupWizard:hover {
                        animation: none;
                    }

                    @media (max-width: 1280px) {
                        #dashboard-elements .box-card .setup-content-wrapper {
                            flex-wrap: wrap;
                        }

                        #dashboard-elements .box-card .setup-content-wrapper>div {
                            flex: 1 1 calc(50% - 13px);
                            min-width: 0;
                        }
                    }

                    @media (max-width: 768px) {
                        #dashboard-elements .box-card .setup-content-wrapper>div {
                            flex: 1 1 100%;
                        }
                    }
                </style>
                <div class="box-card quick-start hidden_mobile">
                    <h2 style="background: linear-gradient(45deg, #253342 142px, #2563eb 0%, #7c3aed 100%);color: #fff;font-size: 20px;padding: 15px 27px;"
                        class="fitted-title">
                        <span>
                            <i style="color: #fff;" class="bi bi-rocket-takeoff"></i>
                            Start Here
                            <span style="margin-left: 25px;">
                                Complete these one-time steps to ensure your site runs smoothly.
                            </span>
                        </span>
                        <div class="pull-right">
                        </div>
                    </h2>

                    <div class="setup-content-wrapper">
                        <div class="website-preview-column">
                            <h2 class="fitted-title"><span>StitchShe</span></h2>
                            <div class="website-screenshot-container">
                                <a href="https://stitchshe.directoryup.com/home?bdt=a1luSHFxZkFkRmJhcGtjRFFyYTU5eXQ3VlAyUjhYdkpLV0YyNHhkMEJ5MlBIalB1OFpQWkZNT0lkbndzS3pjaGxmSTI1TXdTdlZwTzRLckMyOVd6dkIvSjJxL3czQXpIVmJNd2toR3gyNm1wU3NZdGU5a3NraHJvaEQxUHgycXlZRHVhc0Fxd1RTVmx5ZHFFSisxNFlwc0RhZ2hYMDZkd0dSNGQvcjQ1TkNwV0l3NUlNZkk1SjlNNUZPVHlwS1VNa1JWcXI1VGcweFh5NXlmWFNlZ0FDVXJWeXBUaVdjTFA2RDdUZWhvMlhXWFFZUk5MclZVRlRxRWtSRXNtMTRmbDBEQ3h0RHdtZVJsYkUzU3B6WEcrcS9vZ2dzTzkvdjJmSkVFV1d4aDhSTUZoRmxIYnF5N2ptZ1JrQzA2QlQ5bmU=|||caff93fbe3c7740400968af1a357e4d93cfa1b35b255a59ef0e56e0faa53a0ab&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                    target="_blank" class="website-screenshot-link">
                                    <img id="dashboard-screenshot" width="452" height="254"
                                        src="https://bdthumbs.com/get/width/600/stitchshe.directoryup.com?date=202610182359"
                                        alt="Website screenshot" style="opacity: 1; transition: opacity 0.8s;">
                                    <span class="website-screenshot-overlay"><i
                                            class="bi bi-box-arrow-up-right"></i></span>
                                </a>
                                
                            </div>
                            <div class="website-metadata">
                                <div class="website-meta-item">
                                    <i class="bi bi-link-45deg"></i> <a
                                        href="https://stitchshe.directoryup.com/home?bdt=a1luSHFxZkFkRmJhcGtjRFFyYTU5eXQ3VlAyUjhYdkpLV0YyNHhkMEJ5MlBIalB1OFpQWkZNT0lkbndzS3pjaGxmSTI1TXdTdlZwTzRLckMyOVd6dkIvSjJxL3czQXpIVmJNd2toR3gyNm1wU3NZdGU5a3NraHJvaEQxUHgycXlZRHVhc0Fxd1RTVmx5ZHFFSisxNFlwc0RhZ2hYMDZkd0dSNGQvcjQ1TkNwV0l3NUlNZkk1SjlNNUZPVHlwS1VNa1JWcXI1VGcweFh5NXlmWFNlZ0FDVXJWeXBUaVdjTFA2RDdUZWhvMlhXWFFZUk5MclZVRlRxRWtSRXNtMTRmbDBEQ3h0RHdtZVJsYkUzU3B6WEcrcS9vZ2dzTzkvdjJmSkVFV1d4aDhSTUZoRmxIYnF5N2ptZ1JrQzA2QlQ5bmU=|||caff93fbe3c7740400968af1a357e4d93cfa1b35b255a59ef0e56e0faa53a0ab&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                        target="_blank" class="meta-link meta-domain">stitchshe.directoryup.com <i
                                            class="bi bi-box-arrow-up-right"></i></a>
                                </div>
                                <div class="website-meta-item">
                                    <i class="bi bi-calendar3"></i> Start Date: <span class="meta-value">Dec 11,
                                        2025</span>
                                </div>
                                <div class="website-meta-item">
                                    <i class="bi bi-people"></i> Members: <span class="meta-value meta-count">8</span>
                                </div>
                                <div class="website-meta-item">
                                    <i class="bi bi-star"></i> Plan: <span class="meta-pill">Lifetime Plan</span>
                                </div>
                            </div>
                        </div>
                        <div class="tasks-column">
                            <div class="progress-bar-section">
                                <div class="progress-bar-container">
                                    <div class="progress-bar-fill" style="width: 67%;"></div>
                                </div>
                                <div class="progress-info">
                                    <span class="progress-percent">67%</span>
                                    <span class="progress-label">Basic Website Setup</span>
                                    <span class="progress-phase">Phase 1 of 2</span>
                                </div>
                            </div>
                            <div class="tasks-checklist">
                                <div class="task-item completed">
                                    <i class="task-checkbox bi bi-check-square-fill"></i>
                                    <div class="task-content">
                                        <a href="/admin/viewWebsites.php" class="task-title">1. Website Basics</a>
                                        <div class="task-links">
                                            <a target="_blank"
                                                href="https://support.brilliantdirectories.com/support/solutions/articles/12000019742">Article
                                                <i class="bi bi-box-arrow-up-right"></i></a>
                                            <a target="_blank"
                                                href="https://www.youtube.com/watch?v=ufyvvKgUO0o&amp;list=PLymghy2UPw3l7-jiV5ad_bdjiKfWbZW5V&amp;index=2&amp;autoplay=1">Video
                                                <i class="bi bi-play-circle"></i></a>
                                        </div>
                                    </div>
                                    <a href="/admin/viewWebsites.php" class="task-action-btn completed">
                                        <i class="bi bi-check-circle"></i> Complete </a>
                                </div>
                                <div class="task-item completed">
                                    <i class="task-checkbox bi bi-check-square-fill"></i>
                                    <div class="task-content">
                                        <a href="/admin/import-data" class="task-title">2. Add Business Listings</a>
                                        <div class="task-links">
                                            <a target="_blank"
                                                href="https://support.brilliantdirectories.com/support/solutions/articles/12000100253">Article
                                                <i class="bi bi-box-arrow-up-right"></i></a>
                                            <a target="_blank"
                                                href="https://www.brilliantdirectories.com/blog/find-more-business-records-instant-business-data-search-tips">Video
                                                <i class="bi bi-play-circle"></i></a>
                                        </div>
                                    </div>
                                    <a href="/admin/import-data" class="task-action-btn completed">
                                        <i class="bi bi-check-circle"></i> Complete </a>
                                </div>
                                <div class="task-item ">
                                    <i class="task-checkbox bi bi-square"></i>
                                    <div class="task-content">
                                        <a href="/admin/domainManager.php?action=change_domain"
                                            class="popup-fullscreen task-title">3. Connect Domain</a>
                                        <div class="task-links">
                                            <a target="_blank"
                                                href="https://support.brilliantdirectories.com/support/solutions/articles/12000065940">Article
                                                <i class="bi bi-box-arrow-up-right"></i></a>
                                            <a target="_blank"
                                                href="https://www.youtube.com/watch?v=uPraRjimVpc&amp;list=PLymghy2UPw3l7-jiV5ad_bdjiKfWbZW5V&amp;index=1&amp;autoplay=1">Video
                                                <i class="bi bi-play-circle"></i></a>
                                        </div>
                                    </div>
                                    <a href="/admin/domainManager.php?action=change_domain"
                                        class="popup-fullscreen task-action-btn ">
                                        Connect Domain </a>
                                </div>
                            </div>
                        </div>
                        <div class="quick-links-column">
                            <h3 class="quick-links-title">Explore What You Can Do</h3>
                            <a href="/admin/designSettings.php?tab=homepage" class="quick-link-item">
                                <i class="bi bi-house-door"></i>
                                <span>Edit Homepage</span>
                                <i class="bi bi-chevron-right"></i>
                            </a>
                            <a href="/admin/viewMembers.php" class="quick-link-item">
                                <i class="bi bi-people"></i>
                                <span>View Members</span>
                                <i class="bi bi-chevron-right"></i>
                            </a>
                            <a href="https://stitchshe.directoryup.com/checkout/1" target="_blank"
                                class="quick-link-item">
                                <i class="bi bi-person-check"></i>
                                <span>Test Member Sign Up</span>
                                <i class="bi bi-chevron-right"></i>
                            </a>
                            <a href="/admin/websiteLayout.php" class="quick-link-item">
                                <i class="bi bi-palette"></i>
                                <span>Design &amp; Layout</span>
                                <i class="bi bi-chevron-right"></i>
                            </a>
                            <a href="/admin/viewWebsites.php" class="quick-link-item">
                                <i class="bi bi-gear"></i>
                                <span>General Settings</span>
                                <i class="bi bi-chevron-right"></i>
                            </a>
                            <a href="/admin/createActionWizard.php?wizard=logo&amp;site=58413"
                                class="popup-fullscreen quick-link-item quick-link-item-ai-logo">
                                <i class="bi bi-stars"></i>
                                <span>Generate Logo with AI</span>
                            </a>
                        </div>
                    </div>
                    <style type="text/css">
                        #dashboard-elements .box-card .site-offers {
                            margin-top: 26px;
                        }

                        #dashboard-elements .box-card .site-offers-badge {
                            flex-shrink: 0;
                            height: 26px;
                            display: inline-flex;
                            align-items: center;
                            padding: 0 12px;
                            border-radius: 50px;
                            background: var(--color-dark-title);
                            color: var(--color-white);
                            font-size: 10px;
                            font-weight: 700;
                            text-transform: uppercase;
                            letter-spacing: 0.03em;
                            white-space: nowrap;
                        }

                        #dashboard-elements .box-card .site-offers-carousel {
                            display: flex;
                            align-items: center;
                            gap: 16px;
                            margin: 16px -24px -24px;
                            padding: 0 16px 24px;
                        }

                        #dashboard-elements .box-card .site-offers-feed {
                            flex: 1;
                            min-width: 0;
                            display: flex;
                            flex-direction: row;
                            gap: 14px;
                            overflow-x: auto;
                            overflow-y: hidden;
                            padding: 4px 2px;
                            scrollbar-width: none;
                            scroll-snap-type: x mandatory;
                        }

                        #dashboard-elements .box-card .site-offers-feed::-webkit-scrollbar {
                            display: none;
                        }

                        #dashboard-elements .box-card .site-offers-arrow {
                            flex-shrink: 0;
                            width: 32px;
                            height: 32px;
                            display: none;
                            align-items: center;
                            justify-content: center;
                            padding: 0;
                            border: 1px solid var(--border-standard);
                            border-radius: 50%;
                            background: var(--color-white);
                            color: var(--color-dark-text);
                            font-size: 14px;
                            cursor: pointer;
                            box-shadow: var(--shadow-card);
                            transition: opacity 0.2s ease;
                        }

                        #dashboard-elements .box-card .site-offers-carousel.has-overflow .site-offers-arrow {
                            display: inline-flex;
                        }

                        #dashboard-elements .box-card .site-offers-arrow:disabled {
                            opacity: 0.35;
                            cursor: default;
                        }

                        #dashboard-elements .box-card .offer-row {
                            flex-shrink: 0;
                            width: 380px;
                            scroll-snap-align: start;
                            display: flex;
                            flex-direction: row;
                            align-items: center;
                            gap: 12px;
                            padding: 12px;
                            border: 1px solid var(--border-standard);
                            border-radius: 10px;
                            background: var(--background-card);
                            transition: box-shadow 0.2s ease, transform 0.2s ease;
                        }

                        #dashboard-elements .box-card .offer-row:hover {
                            box-shadow: var(--shadow-box-elevated);
                            transform: translateY(-1px);
                        }

                        #dashboard-elements .box-card .offer-thumb {
                            flex-shrink: 0;
                            width: 150px;
                            aspect-ratio: 16 / 9;
                            border-radius: 8px;
                            overflow: hidden;
                            background: var(--background-light);
                        }

                        #dashboard-elements .box-card .offer-thumb img {
                            width: 100%;
                            height: 100%;
                            object-fit: cover;
                            display: block;
                        }

                        #dashboard-elements .box-card .offer-main {
                            flex: 1;
                            min-width: 0;
                            display: flex;
                            flex-direction: column;
                            gap: 8px;
                        }

                        #dashboard-elements .box-card .offer-info {
                            flex: 1;
                            min-width: 0;
                            display: flex;
                            flex-direction: column;
                            gap: 2px;
                        }

                        #dashboard-elements .box-card .offer-headline {
                            font-size: 13px;
                            font-weight: 600;
                            color: var(--color-dark-text);
                            line-height: 1.3;
                        }

                        #dashboard-elements .box-card .offer-caption {
                            font-size: 12px;
                            color: var(--color-muted-text);
                            line-height: 1.4;
                            display: -webkit-box;
                            -webkit-line-clamp: 2;
                            -webkit-box-orient: vertical;
                            overflow: hidden;
                        }

                        #dashboard-elements .box-card .offer-btn {
                            flex-shrink: 0;
                            align-self: flex-start;
                            background: var(--color-value-text);
                            color: var(--color-white);
                            font-size: 12px;
                            font-weight: 700;
                            padding: 0 14px;
                            line-height: 28px;
                            border-radius: 50px;
                            text-decoration: none;
                            text-align: center;
                            white-space: nowrap;
                            transition: opacity 0.2s ease;
                        }

                        #dashboard-elements .box-card .offer-btn:hover {
                            color: var(--color-white);
                            text-decoration: none;
                            opacity: 0.9;
                        }
                    </style><!-- Charts-native module (.box-card + h2.fitted-title, like the Activity/Streams cards above),
     with a horizontal offer carousel below the header. All colors via dashboard --* vars. NO Tailwind. -->
                    <div class="box-card site-offers">
                        <h2 class="fitted-title">
                            <span><i class="bi bi-lightning-charge"></i> Power Up Your Site</span>
                            <span class="site-offers-badge">Recommended</span>
                        </h2>
                        <div class="site-offers-carousel has-overflow">
                            <button type="button" class="site-offers-arrow site-offers-arrow-prev"
                                aria-label="Previous"><i class="bi bi-chevron-left"></i></button>
                            <div class="site-offers-feed">
                                <div class="offer-row">
                                    <a class="offer-thumb" href="javascript:;"
                                        onclick="inAppPurchase('checkout/6529','')">
                                        <img src="https://www.brilliantdirectories.com/wp-content/uploads/2026/06/enhanced12.webp"
                                            alt="">
                                    </a>
                                    <div class="offer-main">
                                        <div class="offer-info">
                                            <span class="offer-headline">Enhanced Hosting - 50% Off</span>
                                            <span class="offer-caption">Allow AI bots to crawl your site for better SEO
                                                visibility — $15/month</span>
                                        </div>
                                        <a class="offer-btn" href="javascript:;"
                                            onclick="inAppPurchase('checkout/6529','')">Activate</a>
                                    </div>
                                </div>
                                <div class="offer-row">
                                    <a class="offer-thumb" href="javascript:;" onclick="inAppPurchase('ai-boost','')">
                                        <img src="https://www.brilliantdirectories.com/wp-content/uploads/2026/07/ai-credits.jpg"
                                            alt="">
                                    </a>
                                    <div class="offer-main">
                                        <div class="offer-info">
                                            <span class="offer-headline">AI Credits Boost</span>
                                            <span class="offer-caption">One-time credit packs from $10 — larger packs
                                                include bonus credits</span>
                                        </div>
                                        <a class="offer-btn" href="javascript:;"
                                            onclick="inAppPurchase('ai-boost','')">Get It Now</a>
                                    </div>
                                </div>
                                <div class="offer-row">
                                    <a class="offer-thumb" href="javascript:;" onclick="inAppPurchase('data-boost','')">
                                        <img src="https://www.brilliantdirectories.com/wp-content/uploads/2026/06/instant-business-data-300x169.webp"
                                            alt="">
                                    </a>
                                    <div class="offer-main">
                                        <div class="offer-info">
                                            <span class="offer-headline">Business Data - 50% Off</span>
                                            <span class="offer-caption">Add real local business listings to pre-populate
                                                your directory site.</span>
                                        </div>
                                        <a class="offer-btn" href="javascript:;"
                                            onclick="inAppPurchase('data-boost','')">Get It Now</a>
                                    </div>
                                </div>
                                <div class="offer-row">
                                    <a class="offer-thumb" href="javascript:;"
                                        onclick="inAppPurchase('email-boost','MSw1MDAgZW1haWxzIHBlciBkYXk=')">
                                        <img src="https://www.brilliantdirectories.com/wp-content/uploads/2023/07/email-limit-boost-300x169.jpg"
                                            alt="">
                                    </a>
                                    <div class="offer-main">
                                        <div class="offer-info">
                                            <span class="offer-headline">Email Limit Boost</span>
                                            <span class="offer-caption">Reach more members with higher email limits —
                                                removes daily cap</span>
                                        </div>
                                        <a class="offer-btn" href="javascript:;"
                                            onclick="inAppPurchase('email-boost','MSw1MDAgZW1haWxzIHBlciBkYXk=')">Get It
                                            Now</a>
                                    </div>
                                </div>
                                <div class="offer-row">
                                    <a class="offer-thumb" href="javascript:;"
                                        onclick="inAppPurchase('checkout/6404','')">
                                        <img src="https://www.brilliantdirectories.com/wp-content/uploads/2026/06/lifetime10.webp"
                                            alt="">
                                    </a>
                                    <div class="offer-main">
                                        <div class="offer-info">
                                            <span class="offer-headline">Lifetime Websites - 80% Off</span>
                                            <span class="offer-caption">Rare offer — only grandfathered lifetime
                                                customers get this — $249</span>
                                        </div>
                                        <a class="offer-btn" href="javascript:;"
                                            onclick="inAppPurchase('checkout/6404','')">Get It Now</a>
                                    </div>
                                </div>
                            </div>
                            <button type="button" class="site-offers-arrow site-offers-arrow-next" aria-label="Next"><i
                                    class="bi bi-chevron-right"></i></button>
                        </div>
                    </div>
                    <script>
                        (function () {
                            var $car = $('.site-offers-carousel');
                            if (!$car.length) { return; }
                            var feed = $car.find('.site-offers-feed')[0];
                            var $prev = $car.find('.site-offers-arrow-prev');
                            var $next = $car.find('.site-offers-arrow-next');
                            if (!feed) { return; }

                            // One card width + the row gap (read from CSS so it stays in sync) — scroll exactly one card per click.
                            function step() {
                                var card = feed.querySelector('.offer-row');
                                if (!card) { return feed.clientWidth; }
                                var gap = parseFloat(getComputedStyle(feed).columnGap) || 0;
                                return card.getBoundingClientRect().width + gap;
                            }
                            // Hide arrows entirely when everything fits; otherwise disable at each end.
                            function sync() {
                                var overflow = feed.scrollWidth - feed.clientWidth > 1;
                                $car.toggleClass('has-overflow', overflow);
                                if (!overflow) { return; }
                                $prev.prop('disabled', feed.scrollLeft <= 1);
                                $next.prop('disabled', feed.scrollLeft + feed.clientWidth >= feed.scrollWidth - 1);
                            }
                            $prev.off('click').on('click', function () { feed.scrollBy({ left: -step(), behavior: 'smooth' }); });
                            $next.off('click').on('click', function () { feed.scrollBy({ left: step(), behavior: 'smooth' }); });
                            $(feed).off('scroll.offers').on('scroll.offers', sync);
                            $(window).off('resize.offers').on('resize.offers', sync);
                            sync();
                        })();
                    </script>
                    <div class="clear"></div>
                </div>



                <!-- Charts Grid - Including Quick Stats -->
                <div class="dashboard-controls">
                    <div class="action-links-container screen-options" style="margin-left: 10px;">
                        Modules
                        <i class="fa fa-caret-down fa-fw" aria-hidden="true"></i>
                        <div class="action-links" style="width:300px;">

                            <label><input type="checkbox" checked="" data-row="stats"> Snapshots</label>

                            <label><input type="checkbox" checked="" data-row="quicklinks"> Quick Create</label>

                            <label><input type="checkbox" checked="" data-row="quickaccess"> My Content</label>

                            <label><input type="checkbox" checked="" data-row="newactivity"> New Activity</label>

                            <label><input type="checkbox" data-row="topcontributors"> Top Contributors</label>

                            <label><input type="checkbox" checked="" data-row="memberinsights"> Member Insights</label>


                            <label><input type="checkbox" checked="" data-row="growthmetrics"> Growth Metrics</label>

                            <label><input type="checkbox" checked="" data-row="siteresources"> Site Resources</label>

                            <hr>
                            <a href="#" class="action-link-delete delete_member restore-default-order"
                                style="width: 100%;text-align: center;">
                                <i class="bi bi-arrow-clockwise" style="margin-right: 4px;"></i> Restore Default
                            </a>
                        </div>
                    </div>
                    <div class="action-links-container edit-layout-toggle">
                        <i class="fa fa-arrows fa-fw"></i> Order
                    </div>
                </div>

                <div class="charts-wrapper">
                    <!-- Row: Dashboard Stats -->
                    <section class="ajax-widget-load" style="min-height: 284px; display: block;"
                        id="data-widget-2680-500506" loaded="1">
                        <div class="dashboard-row dashboard-row-stats mobile-stack" data-row="stats">
                            <div class="grid-col-1" data-row-item="member-snapshot">
                                <div class="stats-card members-card">
                                    <div class="card-header">
                                        <h3>
                                            <i class="bi bi-people-fill"></i>
                                            Member Snapshot
                                        </h3>
                                    </div>
                                    <div class="card-body">
                                        <div class="main-stat">
                                            <a href="viewMembers.php" class="stat-link">
                                                <div class="stat-value">8</div>
                                                <div class="stat-label">Total Members</div>
                                            </a>
                                        </div>

                                        <div class="right-section">
                                            <div class="sub-stats">

                                                <div class="sub-stat">
                                                    <a
                                                        href="/admin/viewMembers.php?newsite=58413&amp;faction=search&amp;joinrange=2026-10-22+to+2026-10-22">
                                                        <span class="sub-value">0</span>
                                                        <span class="sub-label">Today</span>
                                                    </a>
                                                </div>
                                                <div class="sub-stat">
                                                    <a
                                                        href="/admin/viewMembers.php?newsite=58413&amp;faction=search&amp;joinrange=2026-10-15+to+2026-10-22">
                                                        <span class="sub-value">0</span>
                                                        <span class="sub-label">7 Days</span>
                                                    </a>
                                                </div>
                                                <div class="sub-stat">
                                                    <a
                                                        href="/admin/viewMembers.php?newsite=58413&amp;faction=search&amp;joinrange=2026-09-22+to+2026-10-22">
                                                        <span class="sub-value">6</span>
                                                        <span class="sub-label">30 Days</span>
                                                    </a>
                                                </div>
                                            </div>

                                            <div class="member-limit-notice">
                                                <i class="bi bi-info-circle"></i>
                                                200,000 Member Limit
                                                <a class="sbuttonwiz4 btn-xs bold "
                                                    href="javascript:inAppPurchase('member-boost','MjAwMDAw');"
                                                    style="margin-left: auto;line-height: 22px;padding: 0 4px 0 8px;border-radius: 5px !important;">
                                                    Increase Limit
                                                    <i class="bi bi-chevron-right" style="vertical-align: middle;"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div> <!-- Close card-body -->
                                </div> <!-- Close stats-card members-card -->
                            </div> <!-- Close grid-col-1 -->
                            <div class="grid-col-1" data-row-item="finance-snapshot">
                                <div class="stats-card finance-card">
                                    <div class="card-header">
                                        <h3>
                                            <i class="bi bi-bar-chart"></i>
                                            Finance Snapshot
                                        </h3>
                                    </div>
                                    <div class="card-body">
                                        <div class="main-stat">
                                            <a href="/admin/billingHistory.php" class="stat-link">
                                                <div class="stat-value">
                                                    <span class="currency-symbol">₹</span>397601<span
                                                        class="currency-decimal">.00</span>
                                                </div>
                                                <div class="stat-label">Total Revenue</div>
                                            </a>
                                        </div>
                                        <div class="right-section">
                                            <div class="sub-stats">
                                                <div class="sub-stat">
                                                    <a href="/admin/billingHistory.php">
                                                        <span class="sub-value">₹0.00</span>
                                                        <span class="sub-label">Today</span>
                                                    </a>
                                                </div>
                                                <div class="sub-stat">
                                                    <a href="/admin/billingHistory.php?status=Upcoming">
                                                        <span class="sub-value">₹0.00</span>
                                                        <span class="sub-label">Upcoming</span>
                                                    </a>
                                                </div>
                                                <div class="sub-stat">
                                                    <a href="/admin/billingHistory.php?status=Overdue">
                                                        <span class="sub-value">₹0.00</span>
                                                        <span class="sub-label">Past Due</span>
                                                    </a>
                                                </div>
                                                <div class="sub-stat">
                                                    <a href="/admin/billingHistory.php?status=Refunded">
                                                        <span class="sub-value">₹0.00</span>
                                                        <span class="sub-label">Refunded</span>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div> <!-- Close card-body -->
                                </div> <!-- Close stats-card finance-card -->
                            </div> <!-- Close grid-col-1 -->

                            <div class="grid-col-1" data-row-item="pending-items">
                                <div class="stats-card pending-card">
                                    <div class="card-header">

                                        <h3>
                                            <i class="bi bi-hourglass"></i>
                                            Moderation Tasks
                                        </h3>
                                    </div>
                                    <div class="card-body">
                                        <div class="main-stat">
                                            <span class="stat-value">19</span>
                                            <span class="stat-label">Total Pending Items</span>
                                        </div>
                                        <div class="right-section">
                                            <div class="sub-stats">
                                                <div class="sub-stat">
                                                    <a href="/admin/viewInquiries.php">
                                                        <span class="sub-value">16</span>
                                                        <span class="sub-label">Inquiries</span>
                                                    </a>
                                                </div>
                                                <div class="sub-stat">
                                                    <a href="/admin/viewUserLeads.php?status=1">
                                                        <span class="sub-value">2</span>
                                                        <span class="sub-label">Leads</span>
                                                    </a>
                                                </div>
                                                <div class="sub-stat">
                                                    <a href="/admin/memberReviews.php">
                                                        <span class="sub-value">1</span>
                                                        <span class="sub-label">Reviews</span>
                                                    </a>
                                                </div>
                                                <div class="sub-stat">
                                                    <a href="/admin/memberComments.php">
                                                        <span class="sub-value">0</span>
                                                        <span class="sub-label">Comments</span>
                                                    </a>
                                                </div>
                                                <div class="sub-stat">
                                                    <a href="/admin/viewPosts.php">
                                                        <span class="sub-value">0</span>
                                                        <span class="sub-label">Posts</span>
                                                    </a>
                                                </div>
                                                <div class="sub-stat">
                                                    <a href="/admin/billingHistory.php?status=Overdue">
                                                        <span class="sub-value">0</span>
                                                        <span class="sub-label">Past Due</span>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div> <!-- Close card-body -->
                                </div> <!-- Close stats-card pending-card -->
                            </div> <!-- Close grid-col-1 -->
                            <!-- End hide_legacy_sales_module Check -->
                        </div>
                    </section>

                    <!-- Close Row: Dashboard Stats -->

                    <!-- Row: canViewQuickLinks -->
                    <div class="dashboard-row dashboard-row-main mobile-stack" data-row="quicklinks">
                        <div class="box-card dashboard-main-left dashboard-quick-links grid-col-3"
                            data-row-item="quick-links">
                            <h2 class="fitted-title"
                                style="font-size: 22px;color: #fff;font-weight: 800;background: linear-gradient(45deg, #2563eb 0%, #7c3aed 100%);">
                                <span>
                                    <i class="bi bi-stars" style="color: #fff;"></i>
                                    What Do You Want to Do Today?
                                </span>
                            </h2>

                            <div class="quick-links-compact mobile-stack list-card-squares">
                                <div class="link-option" data-link="add-members">
                                    <a href="/admin/createActionWizard.php?wizard=member" class="popup-fullscreen">
                                        <div class="list-card">
                                            <div class="list-header">
                                                <div class="list-icon icon-color-blue"><i
                                                        class="bi icon-inherit bi-person-fill-add"></i></div>
                                                <div class="list-info">
                                                    <h4>Add New Member</h4>
                                                    <p>Create new member account</p>
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                    <a href="/admin/viewMembers.php" class="list-card-link link-reset center">
                                        <h4>View All Members</h4>
                                    </a>
                                </div>
                                <div class="link-option" data-link="create-newsletter">
                                    <a href="/admin/createActionWizard.php?wizard=newsletter" class="popup-fullscreen">
                                        <div class="list-card">
                                            <div class="list-header">
                                                <div class="list-icon icon-color-pink"><i
                                                        class="bi icon-inherit bi-send-fill"></i></div>
                                                <div class="list-info">
                                                    <h4>Create Newsletter</h4>
                                                    <p>Send email to members</p>
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                    <a href="/admin/sendNewsletter.php" class="list-card-link link-reset center">
                                        <h4>View All Newsletters</h4>
                                    </a>
                                </div>
                                <div class="link-option" data-link="bill-member">
                                    <a href="/admin/createActionWizard.php?wizard=invoice" class="popup-fullscreen">
                                        <div class="list-card">
                                            <div class="list-header">
                                                <div class="list-icon icon-color-dark-green"><i
                                                        class="bi icon-inherit bi-calculator"></i></div>
                                                <div class="list-info">
                                                    <h4>Create Invoice</h4>
                                                    <p>Start subscription or create invoice</p>
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                    <a href="/admin/billingHistory.php" class="list-card-link link-reset center">
                                        <h4>View All Transactions</h4>
                                    </a>
                                </div>

                                <div class="link-option" data-link="create-post">
                                    <a href="/admin/createActionWizard.php?wizard=post" class="popup-fullscreen">
                                        <div class="list-card">
                                            <div class="list-header">
                                                <div class="list-icon icon-color-purple"><i
                                                        class="bi icon-inherit bi-pencil-square"></i></div>
                                                <div class="list-info">
                                                    <h4>Create Post</h4>
                                                    <p>Publish new post or article</p>
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                    <a href="/admin/viewPosts.php" class="list-card-link link-reset center">
                                        <h4>View All Posts</h4>
                                    </a>
                                </div>

                                <div class="link-option" data-link="create-page">
                                    <a href="/admin/createActionWizard.php?wizard=webpage" class="popup-fullscreen">
                                        <div class="list-card">
                                            <div class="list-header">
                                                <div class="list-icon icon-color-support-blue"><i
                                                        class="bi icon-inherit bi-file-earmark-text"></i></div>
                                                <div class="list-info">
                                                    <h4>Create Web Page</h4>
                                                    <p>Build web pages with page builder</p>
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                    <a href="/admin/contentManage.php" class="list-card-link link-reset center">
                                        <h4>View All Web Pages</h4>
                                    </a>
                                </div>

                            </div>
                        </div>
                    </div> <!-- Close Row: canViewQuickLinks -->

                    <!-- Row: canViewQuickAccess -->
                    <div class="dashboard-row dashboard-row-quickaccess mobile-stack" data-row="quickaccess">
                        <div class="box-card grid-col-1" data-row-item="my-web-pages">
                            <h2 class="fitted-title">
                                <span>
                                    <i class="bi bi-file-earmark-text"></i>
                                    <span>My Web Pages</span>
                                </span>
                                <div class="action-links-container single-column-action-links"
                                    id="myWebPagesSortDropdown">
                                    Last Updated
                                    <i class="bi bi-chevron-down"></i>
                                    <div class="action-links">
                                        <a href="javascript:;" data-sort="date_updated_desc" data-target="myWebPages"
                                            class="active">Last Updated</a>
                                        <a href="javascript:;" data-sort="name_asc" data-target="myWebPages">Name A -
                                            Z</a>
                                        <a href="javascript:;" data-sort="name_desc" data-target="myWebPages">Name Z -
                                            A</a>
                                        <a href="javascript:;" data-sort="url_asc" data-target="myWebPages">URL A -
                                            Z</a>
                                        <a href="javascript:;" data-sort="url_desc" data-target="myWebPages">URL Z -
                                            A</a>
                                    </div>
                                </div>
                            </h2>
                            <div class="box-card-scroll-container" id="myWebPagesContainer">
                                <div class="list-card">
                                    <span class="list-card-badge">Oct 10, 2026</span>
                                    <span class="list-card-badge right-badge">/categories</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-support-blue"><i
                                                class="bi icon-inherit bi-file-earmark-text"></i></div>
                                        <div class="list-info">
                                            <h4>Members By Category</h4>
                                            <p>
                                                <a href="/admin/contentManage.php?faction=edittemplate&amp;seo_id=9">
                                                    <i class="bi bi-pencil"></i> Edit Page
                                                </a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/categories?bdt=VjNHMGwxRDJ1ckxEckt1YW9uSnZBV1JtTkh0TDFNcGcwV2RpUTJZTHA1Zmxtb1ZqK00wTis2YWdLSUhIOUxPVmlPdEF5ZEVmSkVOT3I2QnlUNytlV1JWUGlONy9lbHR5RTFhM3VHRFVpRkYyNndMbXZrWmQzSUN1N2FIWXdKUlI5bnZJM3FjaTNFWEJNRG1QbVJ3a1JMdVd4TGtTQ08raHNrRVJxaDJuaFhUWUxtcVRMRi90OVVONjlYSjh6K2dIeHJjWWNTUTFML2xVejVsWlk0Yzlnd25mSjlEeHgzK0tXbmRtYWdnc3laNk9QZjRsRmtGUVZmcVUwU01CWmY1MHNkTTJvbE1waEFSUnRYcVlBTWwwd21HZFN5cWtIS01sQi9qQmxUK0pKbkxTcGRxaW02SDFsbjBLOUdEV0RhVEg=|||7d946d3a61cd8b198304031c0777dc0fc3faf7f4a0a427f118d5e0ed40ae0f12&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Page
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-primary">Public Page</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">Oct 10, 2026</span>
                                    <span class="list-card-badge right-badge">/about-us</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-support-blue"><i
                                                class="bi icon-inherit bi-file-earmark-text"></i></div>
                                        <div class="list-info">
                                            <h4>about-us</h4>
                                            <p>
                                                <a href="/admin/contentManage.php?faction=edittemplate&amp;seo_id=14">
                                                    <i class="bi bi-pencil"></i> Edit Page
                                                </a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/about-us?bdt=VjNHMGwxRDJ1ckxEckt1YW9uSnZBV1JtTkh0TDFNcGcwV2RpUTJZTHA1Zmxtb1ZqK00wTis2YWdLSUhIOUxPVmlPdEF5ZEVmSkVOT3I2QnlUNytlV1JWUGlONy9lbHR5RTFhM3VHRFVpRkYyNndMbXZrWmQzSUN1N2FIWXdKUlI5bnZJM3FjaTNFWEJNRG1QbVJ3a1JMdVd4TGtTQ08raHNrRVJxaDJuaFhUWUxtcVRMRi90OVVONjlYSjh6K2dIeHJjWWNTUTFML2xVejVsWlk0Yzlnd25mSjlEeHgzK0tXbmRtYWdnc3laNk9QZjRsRmtGUVZmcVUwU01CWmY1MHNkTTJvbE1waEFSUnRYcVlBTWwwd21HZFN5cWtIS01sQi9qQmxUK0pKbkxTcGRxaW02SDFsbjBLOUdEV0RhVEg=|||7d946d3a61cd8b198304031c0777dc0fc3faf7f4a0a427f118d5e0ed40ae0f12&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Page
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-primary">Public Page</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">Oct 10, 2026</span>
                                    <span class="list-card-badge right-badge">/getmatched</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-support-blue"><i
                                                class="bi icon-inherit bi-file-earmark-text"></i></div>
                                        <div class="list-info">
                                            <h4>Get Matched Lead Form</h4>
                                            <p>
                                                <a href="/admin/contentManage.php?faction=edittemplate&amp;seo_id=10">
                                                    <i class="bi bi-pencil"></i> Edit Page
                                                </a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/getmatched?bdt=VjNHMGwxRDJ1ckxEckt1YW9uSnZBV1JtTkh0TDFNcGcwV2RpUTJZTHA1Zmxtb1ZqK00wTis2YWdLSUhIOUxPVmlPdEF5ZEVmSkVOT3I2QnlUNytlV1JWUGlONy9lbHR5RTFhM3VHRFVpRkYyNndMbXZrWmQzSUN1N2FIWXdKUlI5bnZJM3FjaTNFWEJNRG1QbVJ3a1JMdVd4TGtTQ08raHNrRVJxaDJuaFhUWUxtcVRMRi90OVVONjlYSjh6K2dIeHJjWWNTUTFML2xVejVsWlk0Yzlnd25mSjlEeHgzK0tXbmRtYWdnc3laNk9QZjRsRmtGUVZmcVUwU01CWmY1MHNkTTJvbE1waEFSUnRYcVlBTWwwd21HZFN5cWtIS01sQi9qQmxUK0pKbkxTcGRxaW02SDFsbjBLOUdEV0RhVEg=|||7d946d3a61cd8b198304031c0777dc0fc3faf7f4a0a427f118d5e0ed40ae0f12&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Page
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-primary">Public Page</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">Oct 10, 2026</span>
                                    <span class="list-card-badge right-badge">/locations</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-support-blue"><i
                                                class="bi icon-inherit bi-file-earmark-text"></i></div>
                                        <div class="list-info">
                                            <h4>Members By Location</h4>
                                            <p>
                                                <a href="/admin/contentManage.php?faction=edittemplate&amp;seo_id=8">
                                                    <i class="bi bi-pencil"></i> Edit Page
                                                </a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/locations?bdt=VjNHMGwxRDJ1ckxEckt1YW9uSnZBV1JtTkh0TDFNcGcwV2RpUTJZTHA1Zmxtb1ZqK00wTis2YWdLSUhIOUxPVmlPdEF5ZEVmSkVOT3I2QnlUNytlV1JWUGlONy9lbHR5RTFhM3VHRFVpRkYyNndMbXZrWmQzSUN1N2FIWXdKUlI5bnZJM3FjaTNFWEJNRG1QbVJ3a1JMdVd4TGtTQ08raHNrRVJxaDJuaFhUWUxtcVRMRi90OVVONjlYSjh6K2dIeHJjWWNTUTFML2xVejVsWlk0Yzlnd25mSjlEeHgzK0tXbmRtYWdnc3laNk9QZjRsRmtGUVZmcVUwU01CWmY1MHNkTTJvbE1waEFSUnRYcVlBTWwwd21HZFN5cWtIS01sQi9qQmxUK0pKbkxTcGRxaW02SDFsbjBLOUdEV0RhVEg=|||7d946d3a61cd8b198304031c0777dc0fc3faf7f4a0a427f118d5e0ed40ae0f12&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Page
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-primary">Public Page</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">Oct 10, 2026</span>
                                    <span class="list-card-badge right-badge">/about/terms</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-support-blue"><i
                                                class="bi icon-inherit bi-file-earmark-text"></i></div>
                                        <div class="list-info">
                                            <h4>Terms of Use Page</h4>
                                            <p>
                                                <a href="/admin/contentManage.php?faction=edittemplate&amp;seo_id=7">
                                                    <i class="bi bi-pencil"></i> Edit Page
                                                </a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/about/terms?bdt=VjNHMGwxRDJ1ckxEckt1YW9uSnZBV1JtTkh0TDFNcGcwV2RpUTJZTHA1Zmxtb1ZqK00wTis2YWdLSUhIOUxPVmlPdEF5ZEVmSkVOT3I2QnlUNytlV1JWUGlONy9lbHR5RTFhM3VHRFVpRkYyNndMbXZrWmQzSUN1N2FIWXdKUlI5bnZJM3FjaTNFWEJNRG1QbVJ3a1JMdVd4TGtTQ08raHNrRVJxaDJuaFhUWUxtcVRMRi90OVVONjlYSjh6K2dIeHJjWWNTUTFML2xVejVsWlk0Yzlnd25mSjlEeHgzK0tXbmRtYWdnc3laNk9QZjRsRmtGUVZmcVUwU01CWmY1MHNkTTJvbE1waEFSUnRYcVlBTWwwd21HZFN5cWtIS01sQi9qQmxUK0pKbkxTcGRxaW02SDFsbjBLOUdEV0RhVEg=|||7d946d3a61cd8b198304031c0777dc0fc3faf7f4a0a427f118d5e0ed40ae0f12&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Page
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-primary">Public Page</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">Oct 10, 2026</span>
                                    <span class="list-card-badge right-badge">/about/privacy</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-support-blue"><i
                                                class="bi icon-inherit bi-file-earmark-text"></i></div>
                                        <div class="list-info">
                                            <h4>Privacy Policy Page</h4>
                                            <p>
                                                <a href="/admin/contentManage.php?faction=edittemplate&amp;seo_id=6">
                                                    <i class="bi bi-pencil"></i> Edit Page
                                                </a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/about/privacy?bdt=VjNHMGwxRDJ1ckxEckt1YW9uSnZBV1JtTkh0TDFNcGcwV2RpUTJZTHA1Zmxtb1ZqK00wTis2YWdLSUhIOUxPVmlPdEF5ZEVmSkVOT3I2QnlUNytlV1JWUGlONy9lbHR5RTFhM3VHRFVpRkYyNndMbXZrWmQzSUN1N2FIWXdKUlI5bnZJM3FjaTNFWEJNRG1QbVJ3a1JMdVd4TGtTQ08raHNrRVJxaDJuaFhUWUxtcVRMRi90OVVONjlYSjh6K2dIeHJjWWNTUTFML2xVejVsWlk0Yzlnd25mSjlEeHgzK0tXbmRtYWdnc3laNk9QZjRsRmtGUVZmcVUwU01CWmY1MHNkTTJvbE1waEFSUnRYcVlBTWwwd21HZFN5cWtIS01sQi9qQmxUK0pKbkxTcGRxaW02SDFsbjBLOUdEV0RhVEg=|||7d946d3a61cd8b198304031c0777dc0fc3faf7f4a0a427f118d5e0ed40ae0f12&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Page
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-primary">Public Page</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">Oct 10, 2026</span>
                                    <span class="list-card-badge right-badge">/about/contact</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-support-blue"><i
                                                class="bi icon-inherit bi-file-earmark-text"></i></div>
                                        <div class="list-info">
                                            <h4>Contact Us Page</h4>
                                            <p>
                                                <a href="/admin/contentManage.php?faction=edittemplate&amp;seo_id=5">
                                                    <i class="bi bi-pencil"></i> Edit Page
                                                </a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/about/contact?bdt=VjNHMGwxRDJ1ckxEckt1YW9uSnZBV1JtTkh0TDFNcGcwV2RpUTJZTHA1Zmxtb1ZqK00wTis2YWdLSUhIOUxPVmlPdEF5ZEVmSkVOT3I2QnlUNytlV1JWUGlONy9lbHR5RTFhM3VHRFVpRkYyNndMbXZrWmQzSUN1N2FIWXdKUlI5bnZJM3FjaTNFWEJNRG1QbVJ3a1JMdVd4TGtTQ08raHNrRVJxaDJuaFhUWUxtcVRMRi90OVVONjlYSjh6K2dIeHJjWWNTUTFML2xVejVsWlk0Yzlnd25mSjlEeHgzK0tXbmRtYWdnc3laNk9QZjRsRmtGUVZmcVUwU01CWmY1MHNkTTJvbE1waEFSUnRYcVlBTWwwd21HZFN5cWtIS01sQi9qQmxUK0pKbkxTcGRxaW02SDFsbjBLOUdEV0RhVEg=|||7d946d3a61cd8b198304031c0777dc0fc3faf7f4a0a427f118d5e0ed40ae0f12&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Page
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-primary">Public Page</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">Oct 10, 2026</span>
                                    <span class="list-card-badge right-badge">/about</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-support-blue"><i
                                                class="bi icon-inherit bi-file-earmark-text"></i></div>
                                        <div class="list-info">
                                            <h4>About Page</h4>
                                            <p>
                                                <a href="/admin/contentManage.php?faction=edittemplate&amp;seo_id=4">
                                                    <i class="bi bi-pencil"></i> Edit Page
                                                </a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/about?bdt=VjNHMGwxRDJ1ckxEckt1YW9uSnZBV1JtTkh0TDFNcGcwV2RpUTJZTHA1Zmxtb1ZqK00wTis2YWdLSUhIOUxPVmlPdEF5ZEVmSkVOT3I2QnlUNytlV1JWUGlONy9lbHR5RTFhM3VHRFVpRkYyNndMbXZrWmQzSUN1N2FIWXdKUlI5bnZJM3FjaTNFWEJNRG1QbVJ3a1JMdVd4TGtTQ08raHNrRVJxaDJuaFhUWUxtcVRMRi90OVVONjlYSjh6K2dIeHJjWWNTUTFML2xVejVsWlk0Yzlnd25mSjlEeHgzK0tXbmRtYWdnc3laNk9QZjRsRmtGUVZmcVUwU01CWmY1MHNkTTJvbE1waEFSUnRYcVlBTWwwd21HZFN5cWtIS01sQi9qQmxUK0pKbkxTcGRxaW02SDFsbjBLOUdEV0RhVEg=|||7d946d3a61cd8b198304031c0777dc0fc3faf7f4a0a427f118d5e0ed40ae0f12&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Page
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-primary">Public Page</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">Oct 10, 2026</span>
                                    <span class="list-card-badge right-badge">/login</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-support-blue"><i
                                                class="bi icon-inherit bi-file-earmark-text"></i></div>
                                        <div class="list-info">
                                            <h4>Login Page</h4>
                                            <p>
                                                <a href="/admin/contentManage.php?faction=edittemplate&amp;seo_id=2">
                                                    <i class="bi bi-pencil"></i> Edit Page
                                                </a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/login?bdt=VjNHMGwxRDJ1ckxEckt1YW9uSnZBV1JtTkh0TDFNcGcwV2RpUTJZTHA1Zmxtb1ZqK00wTis2YWdLSUhIOUxPVmlPdEF5ZEVmSkVOT3I2QnlUNytlV1JWUGlONy9lbHR5RTFhM3VHRFVpRkYyNndMbXZrWmQzSUN1N2FIWXdKUlI5bnZJM3FjaTNFWEJNRG1QbVJ3a1JMdVd4TGtTQ08raHNrRVJxaDJuaFhUWUxtcVRMRi90OVVONjlYSjh6K2dIeHJjWWNTUTFML2xVejVsWlk0Yzlnd25mSjlEeHgzK0tXbmRtYWdnc3laNk9QZjRsRmtGUVZmcVUwU01CWmY1MHNkTTJvbE1waEFSUnRYcVlBTWwwd21HZFN5cWtIS01sQi9qQmxUK0pKbkxTcGRxaW02SDFsbjBLOUdEV0RhVEg=|||7d946d3a61cd8b198304031c0777dc0fc3faf7f4a0a427f118d5e0ed40ae0f12&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Page
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-primary">Public Page</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">Oct 9, 2026</span>
                                    <span class="list-card-badge right-badge">/join</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-support-blue"><i
                                                class="bi icon-inherit bi-file-earmark-text"></i></div>
                                        <div class="list-info">
                                            <h4>Pricing Page</h4>
                                            <p>
                                                <a href="/admin/contentManage.php?faction=edittemplate&amp;seo_id=3">
                                                    <i class="bi bi-pencil"></i> Edit Page
                                                </a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/join?bdt=VjNHMGwxRDJ1ckxEckt1YW9uSnZBV1JtTkh0TDFNcGcwV2RpUTJZTHA1Zmxtb1ZqK00wTis2YWdLSUhIOUxPVmlPdEF5ZEVmSkVOT3I2QnlUNytlV1JWUGlONy9lbHR5RTFhM3VHRFVpRkYyNndMbXZrWmQzSUN1N2FIWXdKUlI5bnZJM3FjaTNFWEJNRG1QbVJ3a1JMdVd4TGtTQ08raHNrRVJxaDJuaFhUWUxtcVRMRi90OVVONjlYSjh6K2dIeHJjWWNTUTFML2xVejVsWlk0Yzlnd25mSjlEeHgzK0tXbmRtYWdnc3laNk9QZjRsRmtGUVZmcVUwU01CWmY1MHNkTTJvbE1waEFSUnRYcVlBTWwwd21HZFN5cWtIS01sQi9qQmxUK0pKbkxTcGRxaW02SDFsbjBLOUdEV0RhVEg=|||7d946d3a61cd8b198304031c0777dc0fc3faf7f4a0a427f118d5e0ed40ae0f12&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Page
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-primary">Public Page</span>
                                        </div>
                                    </div>
                                </div><a href="/admin/contentManage.php" class="sbuttonwiz5 btn-block btn-sm"
                                    style="margin:-10px 0;">View All Web Pages</a>
                            </div>
                        </div>
                        <div class="box-card grid-col-1" data-row-item="my-post-types">
                            <h2 class="fitted-title">
                                <span>
                                    <i class="bi bi-folder2-open"></i>
                                    <span>My Post Types</span>
                                </span>
                                <div class="action-links-container single-column-action-links"
                                    id="myPostTypesSortDropdown">
                                    Most Posts
                                    <i class="bi bi-chevron-down"></i>
                                    <div class="action-links">
                                        <a href="javascript:;" data-sort="post_count_desc" data-target="myPostTypes"
                                            class="active">Most Posts</a>
                                        <a href="javascript:;" data-sort="post_count_asc"
                                            data-target="myPostTypes">Least Posts</a>
                                        <a href="javascript:;" data-sort="name_asc" data-target="myPostTypes">Name A -
                                            Z</a>
                                        <a href="javascript:;" data-sort="name_desc" data-target="myPostTypes">Name Z -
                                            A</a>
                                        <a href="javascript:;" data-sort="url_asc" data-target="myPostTypes">URL A -
                                            Z</a>
                                        <a href="javascript:;" data-sort="url_desc" data-target="myPostTypes">URL Z -
                                            A</a>
                                    </div>
                                </div>
                            </h2>
                            <div class="box-card-scroll-container" id="myPostTypesContainer">
                                <div class="list-card">
                                    <span class="list-card-badge">ID #15</span>
                                    <span class="list-card-badge right-badge">/articles</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-teal"><i class="fa fa-pencil fa-fw"></i></div>
                                        <div class="list-info">
                                            <h4>Community Article</h4>
                                            <p>
                                                <a href="/admin/createActionWizard.php?wizard=post"
                                                    class="popup-fullscreen"><i class="bi bi-plus-circle"></i> Create
                                                    Post</a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/articles?bdt=Vk5BN0lIVnFtTU9GblRNVXU2SFFrZ1dSWEk5eFM3Q2V3Q2ZmMHlqejNLVXpuMDNRMm5weXUyNVBoV0JiMUt4M2FjVndJc0dURW5lVTgrV0c0ZTJtcHc3d3pNZ0NBZkx0a3Z2VE5GQTNHUDVPenVob04zNnFzSXZzQ2tTcEN1aWhoWTNSdFhWTitkL0hOUkw0K1BRWEV2ZzF0S0JROFRlK0ZHWlhQQU1lMmtSaG5MRUg3T1lRR1E0akNwNlVJdHY0ckROUVNqTUkrdVIwU3BNelVrdkl4UEUreklkRDRyVFh6YVp3TXU5WVYrc2VmZ0JoWUtFUXlSekNrZ2lzMFNvTFFjNTBaMWgySUxVWWhQcjByb3ZsMnVFcGk0VndzNDBEQXMyTkVOR0hlTUl0NzhvUy8zNW9wUjdoRXRHUDVzc04=|||ccbb4c4de5ca3c700802004a861e05162dcf9d823b66dee8a302331a45cc646e&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">Live Posts <small><i
                                                            class="bi bi-box-arrow-up-right"></i></small></a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-info">15 Posts</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">ID #7</span>
                                    <span class="list-card-badge right-badge">/coupons</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-teal"><i class="fa fa-tag fa-fw"></i></div>
                                        <div class="list-info">
                                            <h4>Coupon</h4>
                                            <p>
                                                <a href="/admin/createActionWizard.php?wizard=post"
                                                    class="popup-fullscreen"><i class="bi bi-plus-circle"></i> Create
                                                    Post</a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/coupons?bdt=Vk5BN0lIVnFtTU9GblRNVXU2SFFrZ1dSWEk5eFM3Q2V3Q2ZmMHlqejNLVXpuMDNRMm5weXUyNVBoV0JiMUt4M2FjVndJc0dURW5lVTgrV0c0ZTJtcHc3d3pNZ0NBZkx0a3Z2VE5GQTNHUDVPenVob04zNnFzSXZzQ2tTcEN1aWhoWTNSdFhWTitkL0hOUkw0K1BRWEV2ZzF0S0JROFRlK0ZHWlhQQU1lMmtSaG5MRUg3T1lRR1E0akNwNlVJdHY0ckROUVNqTUkrdVIwU3BNelVrdkl4UEUreklkRDRyVFh6YVp3TXU5WVYrc2VmZ0JoWUtFUXlSekNrZ2lzMFNvTFFjNTBaMWgySUxVWWhQcjByb3ZsMnVFcGk0VndzNDBEQXMyTkVOR0hlTUl0NzhvUy8zNW9wUjdoRXRHUDVzc04=|||ccbb4c4de5ca3c700802004a861e05162dcf9d823b66dee8a302331a45cc646e&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">Live Posts <small><i
                                                            class="bi bi-box-arrow-up-right"></i></small></a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-info">14 Posts</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">ID #10</span>
                                    <span class="list-card-badge right-badge">/photo-albums</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-teal"><i class="fa fa-picture-o fa-fw"></i>
                                        </div>
                                        <div class="list-info">
                                            <h4>Photo Album</h4>
                                            <p>
                                                <a href="/admin/createActionWizard.php?wizard=post"
                                                    class="popup-fullscreen"><i class="bi bi-plus-circle"></i> Create
                                                    Post</a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/photo-albums?bdt=Vk5BN0lIVnFtTU9GblRNVXU2SFFrZ1dSWEk5eFM3Q2V3Q2ZmMHlqejNLVXpuMDNRMm5weXUyNVBoV0JiMUt4M2FjVndJc0dURW5lVTgrV0c0ZTJtcHc3d3pNZ0NBZkx0a3Z2VE5GQTNHUDVPenVob04zNnFzSXZzQ2tTcEN1aWhoWTNSdFhWTitkL0hOUkw0K1BRWEV2ZzF0S0JROFRlK0ZHWlhQQU1lMmtSaG5MRUg3T1lRR1E0akNwNlVJdHY0ckROUVNqTUkrdVIwU3BNelVrdkl4UEUreklkRDRyVFh6YVp3TXU5WVYrc2VmZ0JoWUtFUXlSekNrZ2lzMFNvTFFjNTBaMWgySUxVWWhQcjByb3ZsMnVFcGk0VndzNDBEQXMyTkVOR0hlTUl0NzhvUy8zNW9wUjdoRXRHUDVzc04=|||ccbb4c4de5ca3c700802004a861e05162dcf9d823b66dee8a302331a45cc646e&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">Live Posts <small><i
                                                            class="bi bi-box-arrow-up-right"></i></small></a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-info">7 Posts</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">ID #6</span>
                                    <span class="list-card-badge right-badge">/classifieds</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-teal"><i class="fa fa-thumb-tack fa-fw"></i>
                                        </div>
                                        <div class="list-info">
                                            <h4>Classified</h4>
                                            <p>
                                                <a href="/admin/createActionWizard.php?wizard=post"
                                                    class="popup-fullscreen"><i class="bi bi-plus-circle"></i> Create
                                                    Post</a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/classifieds?bdt=Vk5BN0lIVnFtTU9GblRNVXU2SFFrZ1dSWEk5eFM3Q2V3Q2ZmMHlqejNLVXpuMDNRMm5weXUyNVBoV0JiMUt4M2FjVndJc0dURW5lVTgrV0c0ZTJtcHc3d3pNZ0NBZkx0a3Z2VE5GQTNHUDVPenVob04zNnFzSXZzQ2tTcEN1aWhoWTNSdFhWTitkL0hOUkw0K1BRWEV2ZzF0S0JROFRlK0ZHWlhQQU1lMmtSaG5MRUg3T1lRR1E0akNwNlVJdHY0ckROUVNqTUkrdVIwU3BNelVrdkl4UEUreklkRDRyVFh6YVp3TXU5WVYrc2VmZ0JoWUtFUXlSekNrZ2lzMFNvTFFjNTBaMWgySUxVWWhQcjByb3ZsMnVFcGk0VndzNDBEQXMyTkVOR0hlTUl0NzhvUy8zNW9wUjdoRXRHUDVzc04=|||ccbb4c4de5ca3c700802004a861e05162dcf9d823b66dee8a302331a45cc646e&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">Live Posts <small><i
                                                            class="bi bi-box-arrow-up-right"></i></small></a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-info">6 Posts</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">ID #8</span>
                                    <span class="list-card-badge right-badge">/events</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-teal"><i class="fa fa-calendar fa-fw"></i>
                                        </div>
                                        <div class="list-info">
                                            <h4>Event</h4>
                                            <p>
                                                <a href="/admin/createActionWizard.php?wizard=post"
                                                    class="popup-fullscreen"><i class="bi bi-plus-circle"></i> Create
                                                    Post</a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/events?bdt=Vk5BN0lIVnFtTU9GblRNVXU2SFFrZ1dSWEk5eFM3Q2V3Q2ZmMHlqejNLVXpuMDNRMm5weXUyNVBoV0JiMUt4M2FjVndJc0dURW5lVTgrV0c0ZTJtcHc3d3pNZ0NBZkx0a3Z2VE5GQTNHUDVPenVob04zNnFzSXZzQ2tTcEN1aWhoWTNSdFhWTitkL0hOUkw0K1BRWEV2ZzF0S0JROFRlK0ZHWlhQQU1lMmtSaG5MRUg3T1lRR1E0akNwNlVJdHY0ckROUVNqTUkrdVIwU3BNelVrdkl4UEUreklkRDRyVFh6YVp3TXU5WVYrc2VmZ0JoWUtFUXlSekNrZ2lzMFNvTFFjNTBaMWgySUxVWWhQcjByb3ZsMnVFcGk0VndzNDBEQXMyTkVOR0hlTUl0NzhvUy8zNW9wUjdoRXRHUDVzc04=|||ccbb4c4de5ca3c700802004a861e05162dcf9d823b66dee8a302331a45cc646e&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">Live Posts <small><i
                                                            class="bi bi-box-arrow-up-right"></i></small></a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-info">6 Posts</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">ID #14</span>
                                    <span class="list-card-badge right-badge">/blog</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-teal"><i class="fa fa-pencil fa-fw"></i></div>
                                        <div class="list-info">
                                            <h4>Website Blog Article</h4>
                                            <p>
                                                <a href="/admin/createActionWizard.php?wizard=post"
                                                    class="popup-fullscreen"><i class="bi bi-plus-circle"></i> Create
                                                    Post</a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/blog?bdt=Vk5BN0lIVnFtTU9GblRNVXU2SFFrZ1dSWEk5eFM3Q2V3Q2ZmMHlqejNLVXpuMDNRMm5weXUyNVBoV0JiMUt4M2FjVndJc0dURW5lVTgrV0c0ZTJtcHc3d3pNZ0NBZkx0a3Z2VE5GQTNHUDVPenVob04zNnFzSXZzQ2tTcEN1aWhoWTNSdFhWTitkL0hOUkw0K1BRWEV2ZzF0S0JROFRlK0ZHWlhQQU1lMmtSaG5MRUg3T1lRR1E0akNwNlVJdHY0ckROUVNqTUkrdVIwU3BNelVrdkl4UEUreklkRDRyVFh6YVp3TXU5WVYrc2VmZ0JoWUtFUXlSekNrZ2lzMFNvTFFjNTBaMWgySUxVWWhQcjByb3ZsMnVFcGk0VndzNDBEQXMyTkVOR0hlTUl0NzhvUy8zNW9wUjdoRXRHUDVzc04=|||ccbb4c4de5ca3c700802004a861e05162dcf9d823b66dee8a302331a45cc646e&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">Live Posts <small><i
                                                            class="bi bi-box-arrow-up-right"></i></small></a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-info">6 Posts</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">ID #9</span>
                                    <span class="list-card-badge right-badge">/jobs</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-teal"><i class="fa fa-briefcase fa-fw"></i>
                                        </div>
                                        <div class="list-info">
                                            <h4>Job Listing</h4>
                                            <p>
                                                <a href="/admin/createActionWizard.php?wizard=post"
                                                    class="popup-fullscreen"><i class="bi bi-plus-circle"></i> Create
                                                    Post</a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/jobs?bdt=Vk5BN0lIVnFtTU9GblRNVXU2SFFrZ1dSWEk5eFM3Q2V3Q2ZmMHlqejNLVXpuMDNRMm5weXUyNVBoV0JiMUt4M2FjVndJc0dURW5lVTgrV0c0ZTJtcHc3d3pNZ0NBZkx0a3Z2VE5GQTNHUDVPenVob04zNnFzSXZzQ2tTcEN1aWhoWTNSdFhWTitkL0hOUkw0K1BRWEV2ZzF0S0JROFRlK0ZHWlhQQU1lMmtSaG5MRUg3T1lRR1E0akNwNlVJdHY0ckROUVNqTUkrdVIwU3BNelVrdkl4UEUreklkRDRyVFh6YVp3TXU5WVYrc2VmZ0JoWUtFUXlSekNrZ2lzMFNvTFFjNTBaMWgySUxVWWhQcjByb3ZsMnVFcGk0VndzNDBEQXMyTkVOR0hlTUl0NzhvUy8zNW9wUjdoRXRHUDVzc04=|||ccbb4c4de5ca3c700802004a861e05162dcf9d823b66dee8a302331a45cc646e&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">Live Posts <small><i
                                                            class="bi bi-box-arrow-up-right"></i></small></a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-info">5 Posts</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">ID #13</span>
                                    <span class="list-card-badge right-badge">/videos</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-teal"><i class="fa fa-video-camera fa-fw"></i>
                                        </div>
                                        <div class="list-info">
                                            <h4>Video</h4>
                                            <p>
                                                <a href="/admin/createActionWizard.php?wizard=post"
                                                    class="popup-fullscreen"><i class="bi bi-plus-circle"></i> Create
                                                    Post</a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/videos?bdt=Vk5BN0lIVnFtTU9GblRNVXU2SFFrZ1dSWEk5eFM3Q2V3Q2ZmMHlqejNLVXpuMDNRMm5weXUyNVBoV0JiMUt4M2FjVndJc0dURW5lVTgrV0c0ZTJtcHc3d3pNZ0NBZkx0a3Z2VE5GQTNHUDVPenVob04zNnFzSXZzQ2tTcEN1aWhoWTNSdFhWTitkL0hOUkw0K1BRWEV2ZzF0S0JROFRlK0ZHWlhQQU1lMmtSaG5MRUg3T1lRR1E0akNwNlVJdHY0ckROUVNqTUkrdVIwU3BNelVrdkl4UEUreklkRDRyVFh6YVp3TXU5WVYrc2VmZ0JoWUtFUXlSekNrZ2lzMFNvTFFjNTBaMWgySUxVWWhQcjByb3ZsMnVFcGk0VndzNDBEQXMyTkVOR0hlTUl0NzhvUy8zNW9wUjdoRXRHUDVzc04=|||ccbb4c4de5ca3c700802004a861e05162dcf9d823b66dee8a302331a45cc646e&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">Live Posts <small><i
                                                            class="bi bi-box-arrow-up-right"></i></small></a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-info">5 Posts</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">ID #71</span>
                                    <span class="list-card-badge right-badge">/discussions</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-teal"><i class="fa fa-bullhorn fa-fw"></i>
                                        </div>
                                        <div class="list-info">
                                            <h4>Discussion</h4>
                                            <p>
                                                <a href="/admin/createActionWizard.php?wizard=post"
                                                    class="popup-fullscreen"><i class="bi bi-plus-circle"></i> Create
                                                    Post</a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/discussions?bdt=Vk5BN0lIVnFtTU9GblRNVXU2SFFrZ1dSWEk5eFM3Q2V3Q2ZmMHlqejNLVXpuMDNRMm5weXUyNVBoV0JiMUt4M2FjVndJc0dURW5lVTgrV0c0ZTJtcHc3d3pNZ0NBZkx0a3Z2VE5GQTNHUDVPenVob04zNnFzSXZzQ2tTcEN1aWhoWTNSdFhWTitkL0hOUkw0K1BRWEV2ZzF0S0JROFRlK0ZHWlhQQU1lMmtSaG5MRUg3T1lRR1E0akNwNlVJdHY0ckROUVNqTUkrdVIwU3BNelVrdkl4UEUreklkRDRyVFh6YVp3TXU5WVYrc2VmZ0JoWUtFUXlSekNrZ2lzMFNvTFFjNTBaMWgySUxVWWhQcjByb3ZsMnVFcGk0VndzNDBEQXMyTkVOR0hlTUl0NzhvUy8zNW9wUjdoRXRHUDVzc04=|||ccbb4c4de5ca3c700802004a861e05162dcf9d823b66dee8a302331a45cc646e&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">Live Posts <small><i
                                                            class="bi bi-box-arrow-up-right"></i></small></a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-info">4 Posts</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">ID #11</span>
                                    <span class="list-card-badge right-badge">/products</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-teal"><i class="fa fa-shopping-cart fa-fw"></i>
                                        </div>
                                        <div class="list-info">
                                            <h4>Product</h4>
                                            <p>
                                                <a href="/admin/createActionWizard.php?wizard=post"
                                                    class="popup-fullscreen"><i class="bi bi-plus-circle"></i> Create
                                                    Post</a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/products?bdt=Vk5BN0lIVnFtTU9GblRNVXU2SFFrZ1dSWEk5eFM3Q2V3Q2ZmMHlqejNLVXpuMDNRMm5weXUyNVBoV0JiMUt4M2FjVndJc0dURW5lVTgrV0c0ZTJtcHc3d3pNZ0NBZkx0a3Z2VE5GQTNHUDVPenVob04zNnFzSXZzQ2tTcEN1aWhoWTNSdFhWTitkL0hOUkw0K1BRWEV2ZzF0S0JROFRlK0ZHWlhQQU1lMmtSaG5MRUg3T1lRR1E0akNwNlVJdHY0ckROUVNqTUkrdVIwU3BNelVrdkl4UEUreklkRDRyVFh6YVp3TXU5WVYrc2VmZ0JoWUtFUXlSekNrZ2lzMFNvTFFjNTBaMWgySUxVWWhQcjByb3ZsMnVFcGk0VndzNDBEQXMyTkVOR0hlTUl0NzhvUy8zNW9wUjdoRXRHUDVzc04=|||ccbb4c4de5ca3c700802004a861e05162dcf9d823b66dee8a302331a45cc646e&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">Live Posts <small><i
                                                            class="bi bi-box-arrow-up-right"></i></small></a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-info">0 Posts</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">ID #12</span>
                                    <span class="list-card-badge right-badge">/properties</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-teal"><i class="fa fa-home fa-fw"></i></div>
                                        <div class="list-info">
                                            <h4>Property</h4>
                                            <p>
                                                <a href="/admin/createActionWizard.php?wizard=post"
                                                    class="popup-fullscreen"><i class="bi bi-plus-circle"></i> Create
                                                    Post</a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/properties?bdt=Vk5BN0lIVnFtTU9GblRNVXU2SFFrZ1dSWEk5eFM3Q2V3Q2ZmMHlqejNLVXpuMDNRMm5weXUyNVBoV0JiMUt4M2FjVndJc0dURW5lVTgrV0c0ZTJtcHc3d3pNZ0NBZkx0a3Z2VE5GQTNHUDVPenVob04zNnFzSXZzQ2tTcEN1aWhoWTNSdFhWTitkL0hOUkw0K1BRWEV2ZzF0S0JROFRlK0ZHWlhQQU1lMmtSaG5MRUg3T1lRR1E0akNwNlVJdHY0ckROUVNqTUkrdVIwU3BNelVrdkl4UEUreklkRDRyVFh6YVp3TXU5WVYrc2VmZ0JoWUtFUXlSekNrZ2lzMFNvTFFjNTBaMWgySUxVWWhQcjByb3ZsMnVFcGk0VndzNDBEQXMyTkVOR0hlTUl0NzhvUy8zNW9wUjdoRXRHUDVzc04=|||ccbb4c4de5ca3c700802004a861e05162dcf9d823b66dee8a302331a45cc646e&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">Live Posts <small><i
                                                            class="bi bi-box-arrow-up-right"></i></small></a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-info">0 Posts</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">ID #5</span>
                                    <span class="list-card-badge right-badge">/audio</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-teal"><i class="fa fa-soundcloud fa-fw"></i>
                                        </div>
                                        <div class="list-info">
                                            <h4>SoundCloud Post</h4>
                                            <p>
                                                <a href="/admin/createActionWizard.php?wizard=post"
                                                    class="popup-fullscreen"><i class="bi bi-plus-circle"></i> Create
                                                    Post</a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/audio?bdt=Vk5BN0lIVnFtTU9GblRNVXU2SFFrZ1dSWEk5eFM3Q2V3Q2ZmMHlqejNLVXpuMDNRMm5weXUyNVBoV0JiMUt4M2FjVndJc0dURW5lVTgrV0c0ZTJtcHc3d3pNZ0NBZkx0a3Z2VE5GQTNHUDVPenVob04zNnFzSXZzQ2tTcEN1aWhoWTNSdFhWTitkL0hOUkw0K1BRWEV2ZzF0S0JROFRlK0ZHWlhQQU1lMmtSaG5MRUg3T1lRR1E0akNwNlVJdHY0ckROUVNqTUkrdVIwU3BNelVrdkl4UEUreklkRDRyVFh6YVp3TXU5WVYrc2VmZ0JoWUtFUXlSekNrZ2lzMFNvTFFjNTBaMWgySUxVWWhQcjByb3ZsMnVFcGk0VndzNDBEQXMyTkVOR0hlTUl0NzhvUy8zNW9wUjdoRXRHUDVzc04=|||ccbb4c4de5ca3c700802004a861e05162dcf9d823b66dee8a302331a45cc646e&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">Live Posts <small><i
                                                            class="bi bi-box-arrow-up-right"></i></small></a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-info">0 Posts</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">ID #73</span>
                                    <span class="list-card-badge right-badge">/digital-products</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-teal"><i class="fa fa-cart-plus fa-fw"></i>
                                        </div>
                                        <div class="list-info">
                                            <h4>Website - Digital Product</h4>
                                            <p>
                                                <a href="/admin/createActionWizard.php?wizard=post"
                                                    class="popup-fullscreen"><i class="bi bi-plus-circle"></i> Create
                                                    Post</a>
                                                <span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/digital-products?bdt=Vk5BN0lIVnFtTU9GblRNVXU2SFFrZ1dSWEk5eFM3Q2V3Q2ZmMHlqejNLVXpuMDNRMm5weXUyNVBoV0JiMUt4M2FjVndJc0dURW5lVTgrV0c0ZTJtcHc3d3pNZ0NBZkx0a3Z2VE5GQTNHUDVPenVob04zNnFzSXZzQ2tTcEN1aWhoWTNSdFhWTitkL0hOUkw0K1BRWEV2ZzF0S0JROFRlK0ZHWlhQQU1lMmtSaG5MRUg3T1lRR1E0akNwNlVJdHY0ckROUVNqTUkrdVIwU3BNelVrdkl4UEUreklkRDRyVFh6YVp3TXU5WVYrc2VmZ0JoWUtFUXlSekNrZ2lzMFNvTFFjNTBaMWgySUxVWWhQcjByb3ZsMnVFcGk0VndzNDBEQXMyTkVOR0hlTUl0NzhvUy8zNW9wUjdoRXRHUDVzc04=|||ccbb4c4de5ca3c700802004a861e05162dcf9d823b66dee8a302331a45cc646e&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">Live Posts <small><i
                                                            class="bi bi-box-arrow-up-right"></i></small></a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-info">0 Posts</span>
                                        </div>
                                    </div>
                                </div><a href="/admin/viewPosts.php" class="sbuttonwiz5 btn-block btn-sm"
                                    style="margin:-10px 0;">View All Posts</a>
                            </div>
                        </div>
                        <div class="box-card grid-col-1" data-row-item="my-smart-lists">
                            <h2 class="fitted-title">
                                <span>
                                    <i class="bi bi-diagram-3"></i>
                                    <span>My Smart Lists</span>
                                </span>
                                <div class="action-links-container single-column-action-links"
                                    id="mySmartListsSortDropdown">
                                    Most Contacts
                                    <i class="bi bi-chevron-down"></i>
                                    <div class="action-links">
                                        <a href="javascript:;" data-sort="contacts_desc" data-target="mySmartLists"
                                            class="active">Most Contacts</a>
                                        <a href="javascript:;" data-sort="contacts_asc" data-target="mySmartLists">Least
                                            Contacts</a>
                                        <a href="javascript:;" data-sort="name_asc" data-target="mySmartLists">Name A -
                                            Z</a>
                                        <a href="javascript:;" data-sort="name_desc" data-target="mySmartLists">Name Z -
                                            A</a>
                                    </div>
                                </div>
                            </h2>
                            <div class="box-card-scroll-container" id="mySmartListsContainer">
                                <div class="list-card">
                                    <span class="list-card-badge">ID #25</span>
                                    <span class="list-card-badge right-badge">Member List</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-support-blue"><i
                                                class="bi icon-inherit bi-people-fill"></i></div>
                                        <div class="list-info">
                                            <h4>women</h4>
                                            <p>
                                                <a href="/admin/createActionWizard.php?wizard=newsletter"
                                                    class="popup-fullscreen"><i class="bi bi-send"></i> Send Email</a>
                                                <span class="text-separator">|</span>
                                                <a href="/admin/viewMembers.php?is_smartlist=25"><i
                                                        class="bi bi-eye"></i> View List</a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-warning">8 Contacts</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">ID #22</span>
                                    <span class="list-card-badge right-badge">Member List</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-support-blue"><i
                                                class="bi icon-inherit bi-people-fill"></i></div>
                                        <div class="list-info">
                                            <h4>members</h4>
                                            <p>
                                                <a href="/admin/createActionWizard.php?wizard=newsletter"
                                                    class="popup-fullscreen"><i class="bi bi-send"></i> Send Email</a>
                                                <span class="text-separator">|</span>
                                                <a href="/admin/viewMembers.php?is_smartlist=22"><i
                                                        class="bi bi-eye"></i> View List</a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-warning">7 Contacts</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">ID #24</span>
                                    <span class="list-card-badge right-badge">Member List</span>
                                    <div class="list-header">
                                        <div class="list-icon icon-color-support-blue"><i
                                                class="bi icon-inherit bi-people-fill"></i></div>
                                        <div class="list-info">
                                            <h4>admin</h4>
                                            <p>
                                                <a href="/admin/createActionWizard.php?wizard=newsletter"
                                                    class="popup-fullscreen"><i class="bi bi-send"></i> Send Email</a>
                                                <span class="text-separator">|</span>
                                                <a href="/admin/viewMembers.php?is_smartlist=24"><i
                                                        class="bi bi-eye"></i> View List</a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-warning">—</span>
                                        </div>
                                    </div>
                                </div><a href="/admin/smartlists" class="sbuttonwiz5 btn-block btn-sm"
                                    style="margin:-10px 0;">View All Lists</a>
                            </div>
                        </div>
                    </div> <!-- Close Row: canViewQuickAccess -->

                    <!-- Row: canViewNewActivity -->
                    <div class="dashboard-row dashboard-row-revenue mobile-stack" data-row="newactivity">
                        <div class="box-card grid-col-1" data-row-item="newest-members">
                            <h2 class="fitted-title">
                                <span>
                                    <i class="bi bi-person-plus-fill" id="membersListIcon"></i>
                                    <span id="membersListTitle">New Members</span>
                                </span>
                                <div class="action-links-container single-column-action-links" id="membersTypeDropdown">
                                    New Members
                                    <i class="bi bi-chevron-down"></i>
                                    <div class="action-links">
                                        <a href="javascript:;" data-member-type="newest" data-target="membersType"
                                            class="active">New Members</a>
                                        <a href="javascript:;" data-member-type="recent-logins"
                                            data-target="membersType">Recent Logins</a>
                                    </div>
                                </div>
                            </h2>

                            <!-- Loading State -->
                            <div class="loading-state" id="membersLoading" style="display: none;">
                                <i class="bi bi-arrow-clockwise"></i>
                                <p>Loading data...</p>
                            </div>

                            <!-- Newest Members Container -->
                            <div class="box-card-scroll-container" id="newestMembersContainer"><a
                                    href="/admin/viewMembers.php?faction=view&amp;userid=f57fcfe3a430330faeb2e8a6af63fea5"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Jul 14, 2022</span>
                                        <span class="list-card-badge right-badge">Artisan Starter</span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png"
                                                    alt="Lavanya pradeep">
                                            </div>
                                            <div class="list-info">
                                                <h4 title="Lavanya pradeep">Lavanya pradeep</h4>
                                                <p>lavanya@member.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">Active</span>
                                            </div>
                                        </div>
                                    </div>
                                </a><a
                                    href="/admin/viewMembers.php?faction=view&amp;userid=39898a8694c925547db5e48a30f7637d"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 10, 2026</span>
                                        <span class="list-card-badge right-badge">Artisan Starter</span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/pictures/profile/pimage-475-97-photo.webp"
                                                    alt="abi Ramesh">
                                            </div>
                                            <div class="list-info">
                                                <h4 title="abi Ramesh">abi Ramesh</h4>
                                                <p>abi@gmail.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">Active</span>
                                            </div>
                                        </div>
                                    </div>
                                </a><a
                                    href="/admin/viewMembers.php?faction=view&amp;userid=c69aa5561241204ec2d2d2f895eb15a9"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 3, 2026</span>
                                        <span class="list-card-badge right-badge">Guild Master Atelier </span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/logos/profile/limage-449-239-photo.webp"
                                                    alt="Sangeetha Nair">
                                            </div>
                                            <div class="list-info">
                                                <h4 title="Sangeetha Nair">Sangeetha Nair</h4>
                                                <p>sangeetha@quickfit.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">Active</span>
                                            </div>
                                        </div>
                                    </div>
                                </a><a
                                    href="/admin/viewMembers.php?faction=view&amp;userid=bcd176a2a87393a61a48bc3d79d7fda3"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 3, 2026</span>
                                        <span class="list-card-badge right-badge">Guild Master Atelier </span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/logos/profile/limage-448-465-photo.webp"
                                                    alt="Farzana Begum">
                                            </div>
                                            <div class="list-info">
                                                <h4 title="Farzana Begum">Farzana Begum</h4>
                                                <p>farzana@velvetneedle.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">Active</span>
                                            </div>
                                        </div>
                                    </div>
                                </a><a
                                    href="/admin/viewMembers.php?faction=view&amp;userid=b5787d0846d8ec8c1ad0a9732130b01b"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 3, 2026</span>
                                        <span class="list-card-badge right-badge">Guild Master Atelier </span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/logos/profile/limage-447-94-photo.webp"
                                                    alt="Nandhini Devi">
                                            </div>
                                            <div class="list-info">
                                                <h4 title="Nandhini Devi">Nandhini Devi</h4>
                                                <p>nandhini@aariart.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">Active</span>
                                            </div>
                                        </div>
                                    </div>
                                </a><a
                                    href="/admin/viewMembers.php?faction=view&amp;userid=5aaacff78b8e9491ddc3030de7bc15a8"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 3, 2026</span>
                                        <span class="list-card-badge right-badge">Artisan Starter</span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/logos/profile/limage-446-479-photo.webp"
                                                    alt="Meera S">
                                            </div>
                                            <div class="list-info">
                                                <h4 title="Meera S">Meera S</h4>
                                                <p>meera@gmail.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">Active</span>
                                            </div>
                                        </div>
                                    </div>
                                </a><a
                                    href="/admin/viewMembers.php?faction=view&amp;userid=61f81427bc05fc0d642e72d0b1c51291"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 9, 2026</span>
                                        <span class="list-card-badge right-badge">Guild Master Atelier </span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/pictures/profile/pimage-445-425-photo.webp"
                                                    alt="Kavitha M">
                                            </div>
                                            <div class="list-info">
                                                <h4 title="Kavitha M">Kavitha M</h4>
                                                <p>lavanya24.in@gmail.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">Active</span>
                                            </div>
                                        </div>
                                    </div>
                                </a><a
                                    href="/admin/viewMembers.php?faction=view&amp;userid=72e782df04927e1193b15003a34827e8"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Dec 13, 2025</span>
                                        <span class="list-card-badge right-badge">Admin - Blog Contributor</span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png"
                                                    alt="Admin User -  Blog Author">
                                            </div>
                                            <div class="list-info">
                                                <h4 title="Admin User -  Blog Author">Admin User - Blog Author</h4>
                                                <p>sample3@sample.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">Active</span>
                                            </div>
                                        </div>
                                    </div>
                                </a></div> <!-- Close newest members container -->

                            <!-- Recent Logins Container -->
                            <div class="box-card-scroll-container" id="recentLoginsContainer" style="display: none;"><a
                                    href="/admin/viewMembers.php?faction=view&amp;userid=61f81427bc05fc0d642e72d0b1c51291"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 10, 2026</span>
                                        <span class="list-card-badge right-badge">Guild Master Atelier </span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/pictures/profile/pimage-445-425-photo.webp"
                                                    alt="Kavitha M">
                                            </div>
                                            <div class="list-info">
                                                <h4 title="Kavitha M">Kavitha M</h4>
                                                <p>lavanya24.in@gmail.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">Active</span>
                                            </div>
                                        </div>
                                    </div>
                                </a><a
                                    href="/admin/viewMembers.php?faction=view&amp;userid=39898a8694c925547db5e48a30f7637d"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 10, 2026</span>
                                        <span class="list-card-badge right-badge">Artisan Starter</span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/pictures/profile/pimage-475-97-photo.webp"
                                                    alt="abi Ramesh">
                                            </div>
                                            <div class="list-info">
                                                <h4 title="abi Ramesh">abi Ramesh</h4>
                                                <p>abi@gmail.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">Active</span>
                                            </div>
                                        </div>
                                    </div>
                                </a><a
                                    href="/admin/viewMembers.php?faction=view&amp;userid=72e782df04927e1193b15003a34827e8"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Dec 13, 2025</span>
                                        <span class="list-card-badge right-badge">Admin - Blog Contributor</span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png"
                                                    alt="Admin User -  Blog Author">
                                            </div>
                                            <div class="list-info">
                                                <h4 title="Admin User -  Blog Author">Admin User - Blog Author</h4>
                                                <p>sample3@sample.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">Active</span>
                                            </div>
                                        </div>
                                    </div>
                                </a><a
                                    href="/admin/viewMembers.php?faction=view&amp;userid=f57fcfe3a430330faeb2e8a6af63fea5"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Jul 14, 2022</span>
                                        <span class="list-card-badge right-badge">Artisan Starter</span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png"
                                                    alt="Lavanya pradeep">
                                            </div>
                                            <div class="list-info">
                                                <h4 title="Lavanya pradeep">Lavanya pradeep</h4>
                                                <p>lavanya@member.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">Active</span>
                                            </div>
                                        </div>
                                    </div>
                                </a></div> <!-- Close recent logins container -->
                        </div>

                        <div class="box-card grid-col-1" data-row-item="recent-payments">
                            <h2 class="fitted-title">
                                <span>
                                    <i class="bi bi-credit-card-fill"></i>
                                    <span>New Payments</span>
                                </span>
                                <a href="/admin/billingHistory.php" class="sbuttonwiz white-bg btn-xs pull-right">
                                    View All
                                </a>
                            </h2>
                            <div class="box-card-scroll-container" id="recentPaymentsContainer"><a
                                    href="/admin/billingHistory.php?email=lavanya24.in%40gmail.com"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 9, 2026</span>
                                        <span class="list-card-badge right-badge">Monthly</span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/pictures/profile/pimage-445-425-photo.webp"
                                                    alt="Kavitha M">
                                            </div>
                                            <div class="list-info">
                                                <h4>Kavitha M</h4>
                                                <p>Product: Guild Master Atelier</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">₹1599.00</span>
                                            </div>
                                        </div>
                                    </div>
                                </a></div>
                        </div>

                        <div class="box-card grid-col-1" data-row-item="newest-posts">
                            <h2 class="fitted-title">
                                <span>
                                    <i class="bi bi-pencil-square"></i>
                                    <span>New Posts</span>
                                </span>
                                <a href="/admin/viewPosts.php" class="sbuttonwiz white-bg btn-xs pull-right">
                                    View All
                                </a>
                            </h2>
                            <div class="box-card-scroll-container" id="newestPostsContainer">
                                <div class="list-card">
                                    <span class="list-card-badge">Oct 10, 2026</span>
                                    <span class="list-card-badge right-badge">Website Blog Article</span>
                                    <div class="list-header">
                                        <div class="list-icon member-photo">
                                            <img src="https://stitchshe.directoryup.com/uploads/news-pictures/5-new-york-blog-post-image-20261010172611.webp"
                                                alt="Latest Kurti and Salwar Suit Trends for Women">
                                        </div>
                                        <div class="list-info">
                                            <h4 title="Latest Kurti and Salwar Suit Trends for Women">Latest Kurti and
                                                Salwar Suit Trends</h4>
                                            <p><a href="https://stitchshe.directoryup.com/login/fromadmin/72e782df04927e1193b15003a34827e8/blog/edit/00e72c9a7f4f6f8c54a0e9c6c1c860c3?bdt=L01YMDNGbmJncDZpYVJGMUFoYXRNV1Q5Rk0wYUdRL0d6RG1rNnc0SmkyM3NSWlJYaEtwNlhSU1ZBa0ZCVWV3MUdJS1hDYndhUm8wWm9lalBvTjgxMVEvV0p5RE9CeVJVSkpGV3k3MVp5clBBMlNtVnpTeHNCVU5DTFVKV2cxaVhYS3NiTkhFTWRKQlI5eHVzaDVZWTh6ZjJLb0QrckZwMGVGTDNoLzFXaHdyQjJtY2UvVnhQNGxsb1lYcFRCL21TUDlMNEk1ZTF3dFhGOEtvRm5hamp2T21Zd3J2UktibE12L09rQThUaFdLVkNSYmRnUnNESXBNVTY0UUxSZGViWmc1dmptaHhiUjZpQ2F2bGZWTUE0cnRGSHBKT2paZVJ3L2xLVTNjb2gzM01XODRlOVRBU1MzMGtBMzhSaGZ3SjE=|||bd1fe815338919a4dca8a76ee2d899537a7e07bc437897b5e0a4215e82d08a0b&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a><span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/blog/latest-kurti-and-salwar-suit-trends-for-women?bdt=L01YMDNGbmJncDZpYVJGMUFoYXRNV1Q5Rk0wYUdRL0d6RG1rNnc0SmkyM3NSWlJYaEtwNlhSU1ZBa0ZCVWV3MUdJS1hDYndhUm8wWm9lalBvTjgxMVEvV0p5RE9CeVJVSkpGV3k3MVp5clBBMlNtVnpTeHNCVU5DTFVKV2cxaVhYS3NiTkhFTWRKQlI5eHVzaDVZWTh6ZjJLb0QrckZwMGVGTDNoLzFXaHdyQjJtY2UvVnhQNGxsb1lYcFRCL21TUDlMNEk1ZTF3dFhGOEtvRm5hamp2T21Zd3J2UktibE12L09rQThUaFdLVkNSYmRnUnNESXBNVTY0UUxSZGViWmc1dmptaHhiUjZpQ2F2bGZWTUE0cnRGSHBKT2paZVJ3L2xLVTNjb2gzM01XODRlOVRBU1MzMGtBMzhSaGZ3SjE=|||bd1fe815338919a4dca8a76ee2d899537a7e07bc437897b5e0a4215e82d08a0b&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Post
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-success">Published</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">Oct 10, 2026</span>
                                    <span class="list-card-badge right-badge">Website Blog Article</span>
                                    <div class="list-header">
                                        <div class="list-icon member-photo">
                                            <img src="https://stitchshe.directoryup.com/uploads/news-pictures/5-new-york-blog-post-image-20261010172225.webp"
                                                alt="How to Find the Best Women's Tailor Near You">
                                        </div>
                                        <div class="list-info">
                                            <h4 title="How to Find the Best Women's Tailor Near You">How to Find the
                                                Best Women's Tailor</h4>
                                            <p><a href="https://stitchshe.directoryup.com/login/fromadmin/72e782df04927e1193b15003a34827e8/blog/edit/4d379b9b34ee09022b788f2944c11948?bdt=L01YMDNGbmJncDZpYVJGMUFoYXRNV1Q5Rk0wYUdRL0d6RG1rNnc0SmkyM3NSWlJYaEtwNlhSU1ZBa0ZCVWV3MUdJS1hDYndhUm8wWm9lalBvTjgxMVEvV0p5RE9CeVJVSkpGV3k3MVp5clBBMlNtVnpTeHNCVU5DTFVKV2cxaVhYS3NiTkhFTWRKQlI5eHVzaDVZWTh6ZjJLb0QrckZwMGVGTDNoLzFXaHdyQjJtY2UvVnhQNGxsb1lYcFRCL21TUDlMNEk1ZTF3dFhGOEtvRm5hamp2T21Zd3J2UktibE12L09rQThUaFdLVkNSYmRnUnNESXBNVTY0UUxSZGViWmc1dmptaHhiUjZpQ2F2bGZWTUE0cnRGSHBKT2paZVJ3L2xLVTNjb2gzM01XODRlOVRBU1MzMGtBMzhSaGZ3SjE=|||bd1fe815338919a4dca8a76ee2d899537a7e07bc437897b5e0a4215e82d08a0b&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a><span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/blog/how-to-find-the-best-womens-tailor-near-you?bdt=L01YMDNGbmJncDZpYVJGMUFoYXRNV1Q5Rk0wYUdRL0d6RG1rNnc0SmkyM3NSWlJYaEtwNlhSU1ZBa0ZCVWV3MUdJS1hDYndhUm8wWm9lalBvTjgxMVEvV0p5RE9CeVJVSkpGV3k3MVp5clBBMlNtVnpTeHNCVU5DTFVKV2cxaVhYS3NiTkhFTWRKQlI5eHVzaDVZWTh6ZjJLb0QrckZwMGVGTDNoLzFXaHdyQjJtY2UvVnhQNGxsb1lYcFRCL21TUDlMNEk1ZTF3dFhGOEtvRm5hamp2T21Zd3J2UktibE12L09rQThUaFdLVkNSYmRnUnNESXBNVTY0UUxSZGViWmc1dmptaHhiUjZpQ2F2bGZWTUE0cnRGSHBKT2paZVJ3L2xLVTNjb2gzM01XODRlOVRBU1MzMGtBMzhSaGZ3SjE=|||bd1fe815338919a4dca8a76ee2d899537a7e07bc437897b5e0a4215e82d08a0b&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Post
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-success">Published</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">Oct 10, 2026</span>
                                    <span class="list-card-badge right-badge">Website Blog Article</span>
                                    <div class="list-header">
                                        <div class="list-icon member-photo">
                                            <img src="https://stitchshe.directoryup.com/uploads/news-pictures/5-new-york-blog-post-image-20261010171405.webp"
                                                alt="Top Women's Fashion Trends to Try in 2026">
                                        </div>
                                        <div class="list-info">
                                            <h4 title="Top Women's Fashion Trends to Try in 2026">Top Women's Fashion
                                                Trends to Try in</h4>
                                            <p><a href="https://stitchshe.directoryup.com/login/fromadmin/72e782df04927e1193b15003a34827e8/blog/edit/fe2b690cb815a4fddd1f6da7982a030e?bdt=L01YMDNGbmJncDZpYVJGMUFoYXRNV1Q5Rk0wYUdRL0d6RG1rNnc0SmkyM3NSWlJYaEtwNlhSU1ZBa0ZCVWV3MUdJS1hDYndhUm8wWm9lalBvTjgxMVEvV0p5RE9CeVJVSkpGV3k3MVp5clBBMlNtVnpTeHNCVU5DTFVKV2cxaVhYS3NiTkhFTWRKQlI5eHVzaDVZWTh6ZjJLb0QrckZwMGVGTDNoLzFXaHdyQjJtY2UvVnhQNGxsb1lYcFRCL21TUDlMNEk1ZTF3dFhGOEtvRm5hamp2T21Zd3J2UktibE12L09rQThUaFdLVkNSYmRnUnNESXBNVTY0UUxSZGViWmc1dmptaHhiUjZpQ2F2bGZWTUE0cnRGSHBKT2paZVJ3L2xLVTNjb2gzM01XODRlOVRBU1MzMGtBMzhSaGZ3SjE=|||bd1fe815338919a4dca8a76ee2d899537a7e07bc437897b5e0a4215e82d08a0b&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a><span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/blog/top-womens-fashion-trends-to-try-in-2026?bdt=L01YMDNGbmJncDZpYVJGMUFoYXRNV1Q5Rk0wYUdRL0d6RG1rNnc0SmkyM3NSWlJYaEtwNlhSU1ZBa0ZCVWV3MUdJS1hDYndhUm8wWm9lalBvTjgxMVEvV0p5RE9CeVJVSkpGV3k3MVp5clBBMlNtVnpTeHNCVU5DTFVKV2cxaVhYS3NiTkhFTWRKQlI5eHVzaDVZWTh6ZjJLb0QrckZwMGVGTDNoLzFXaHdyQjJtY2UvVnhQNGxsb1lYcFRCL21TUDlMNEk1ZTF3dFhGOEtvRm5hamp2T21Zd3J2UktibE12L09rQThUaFdLVkNSYmRnUnNESXBNVTY0UUxSZGViWmc1dmptaHhiUjZpQ2F2bGZWTUE0cnRGSHBKT2paZVJ3L2xLVTNjb2gzM01XODRlOVRBU1MzMGtBMzhSaGZ3SjE=|||bd1fe815338919a4dca8a76ee2d899537a7e07bc437897b5e0a4215e82d08a0b&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Post
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-success">Published</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">Oct 10, 2026</span>
                                    <span class="list-card-badge right-badge">Coupon</span>
                                    <div class="list-header">
                                        <div class="list-icon member-photo">
                                            <img src="https://stitchshe.directoryup.com/uploads/news-pictures/449-mumbai-blog-post-image-20261010170756.webp"
                                                alt="Flat ₹250 OFF on Express Dress Alterations &amp; Designer Gown Resizing">
                                        </div>
                                        <div class="list-info">
                                            <h4
                                                title="Flat ₹250 OFF on Express Dress Alterations &amp; Designer Gown Resizing">
                                                Flat ₹250 OFF on Express Dress Alterations</h4>
                                            <p><a href="https://stitchshe.directoryup.com/login/fromadmin/c69aa5561241204ec2d2d2f895eb15a9/coupons/edit/34d5aa17a4de99e3f1050b40261c03bd?bdt=L01YMDNGbmJncDZpYVJGMUFoYXRNV1Q5Rk0wYUdRL0d6RG1rNnc0SmkyM3NSWlJYaEtwNlhSU1ZBa0ZCVWV3MUdJS1hDYndhUm8wWm9lalBvTjgxMVEvV0p5RE9CeVJVSkpGV3k3MVp5clBBMlNtVnpTeHNCVU5DTFVKV2cxaVhYS3NiTkhFTWRKQlI5eHVzaDVZWTh6ZjJLb0QrckZwMGVGTDNoLzFXaHdyQjJtY2UvVnhQNGxsb1lYcFRCL21TUDlMNEk1ZTF3dFhGOEtvRm5hamp2T21Zd3J2UktibE12L09rQThUaFdLVkNSYmRnUnNESXBNVTY0UUxSZGViWmc1dmptaHhiUjZpQ2F2bGZWTUE0cnRGSHBKT2paZVJ3L2xLVTNjb2gzM01XODRlOVRBU1MzMGtBMzhSaGZ3SjE=|||bd1fe815338919a4dca8a76ee2d899537a7e07bc437897b5e0a4215e82d08a0b&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a><span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/coupons/flat-250-off-on-express-dress-alterations-designer-gown-resizing?bdt=L01YMDNGbmJncDZpYVJGMUFoYXRNV1Q5Rk0wYUdRL0d6RG1rNnc0SmkyM3NSWlJYaEtwNlhSU1ZBa0ZCVWV3MUdJS1hDYndhUm8wWm9lalBvTjgxMVEvV0p5RE9CeVJVSkpGV3k3MVp5clBBMlNtVnpTeHNCVU5DTFVKV2cxaVhYS3NiTkhFTWRKQlI5eHVzaDVZWTh6ZjJLb0QrckZwMGVGTDNoLzFXaHdyQjJtY2UvVnhQNGxsb1lYcFRCL21TUDlMNEk1ZTF3dFhGOEtvRm5hamp2T21Zd3J2UktibE12L09rQThUaFdLVkNSYmRnUnNESXBNVTY0UUxSZGViWmc1dmptaHhiUjZpQ2F2bGZWTUE0cnRGSHBKT2paZVJ3L2xLVTNjb2gzM01XODRlOVRBU1MzMGtBMzhSaGZ3SjE=|||bd1fe815338919a4dca8a76ee2d899537a7e07bc437897b5e0a4215e82d08a0b&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Post
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-success">Published</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">Oct 10, 2026</span>
                                    <span class="list-card-badge right-badge">Job Listing</span>
                                    <div class="list-header">
                                        <div class="list-icon member-photo">
                                            <img src="https://stitchshe.directoryup.com/uploads/news-pictures/445-chennai-blog-post-image-20261010163930.webp"
                                                alt="Boutique Sales Assistant &amp; Bridal Client Advisor">
                                        </div>
                                        <div class="list-info">
                                            <h4 title="Boutique Sales Assistant &amp; Bridal Client Advisor">Boutique
                                                Sales Assistant &amp; Bridal Client</h4>
                                            <p><a href="https://stitchshe.directoryup.com/login/fromadmin/61f81427bc05fc0d642e72d0b1c51291/jobs/edit/9b93cdf7223f6603502760cdc1f5f9e2?bdt=L01YMDNGbmJncDZpYVJGMUFoYXRNV1Q5Rk0wYUdRL0d6RG1rNnc0SmkyM3NSWlJYaEtwNlhSU1ZBa0ZCVWV3MUdJS1hDYndhUm8wWm9lalBvTjgxMVEvV0p5RE9CeVJVSkpGV3k3MVp5clBBMlNtVnpTeHNCVU5DTFVKV2cxaVhYS3NiTkhFTWRKQlI5eHVzaDVZWTh6ZjJLb0QrckZwMGVGTDNoLzFXaHdyQjJtY2UvVnhQNGxsb1lYcFRCL21TUDlMNEk1ZTF3dFhGOEtvRm5hamp2T21Zd3J2UktibE12L09rQThUaFdLVkNSYmRnUnNESXBNVTY0UUxSZGViWmc1dmptaHhiUjZpQ2F2bGZWTUE0cnRGSHBKT2paZVJ3L2xLVTNjb2gzM01XODRlOVRBU1MzMGtBMzhSaGZ3SjE=|||bd1fe815338919a4dca8a76ee2d899537a7e07bc437897b5e0a4215e82d08a0b&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a><span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/jobs/boutique-sales-assistant-bridal-client-advisor?bdt=L01YMDNGbmJncDZpYVJGMUFoYXRNV1Q5Rk0wYUdRL0d6RG1rNnc0SmkyM3NSWlJYaEtwNlhSU1ZBa0ZCVWV3MUdJS1hDYndhUm8wWm9lalBvTjgxMVEvV0p5RE9CeVJVSkpGV3k3MVp5clBBMlNtVnpTeHNCVU5DTFVKV2cxaVhYS3NiTkhFTWRKQlI5eHVzaDVZWTh6ZjJLb0QrckZwMGVGTDNoLzFXaHdyQjJtY2UvVnhQNGxsb1lYcFRCL21TUDlMNEk1ZTF3dFhGOEtvRm5hamp2T21Zd3J2UktibE12L09rQThUaFdLVkNSYmRnUnNESXBNVTY0UUxSZGViWmc1dmptaHhiUjZpQ2F2bGZWTUE0cnRGSHBKT2paZVJ3L2xLVTNjb2gzM01XODRlOVRBU1MzMGtBMzhSaGZ3SjE=|||bd1fe815338919a4dca8a76ee2d899537a7e07bc437897b5e0a4215e82d08a0b&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Post
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-success">Published</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">Oct 10, 2026</span>
                                    <span class="list-card-badge right-badge">Job Listing</span>
                                    <div class="list-header">
                                        <div class="list-icon member-photo">
                                            <img src="https://stitchshe.directoryup.com/uploads/news-pictures/449-mumbai-blog-post-image-20261010163232.webp"
                                                alt="Junior Assistant Alteration Specialist">
                                        </div>
                                        <div class="list-info">
                                            <h4 title="Junior Assistant Alteration Specialist">Junior Assistant
                                                Alteration Specialist</h4>
                                            <p><a href="https://stitchshe.directoryup.com/login/fromadmin/c69aa5561241204ec2d2d2f895eb15a9/jobs/edit/f7d59a6610ec2cb3c62c1f9c93d1dab3?bdt=L01YMDNGbmJncDZpYVJGMUFoYXRNV1Q5Rk0wYUdRL0d6RG1rNnc0SmkyM3NSWlJYaEtwNlhSU1ZBa0ZCVWV3MUdJS1hDYndhUm8wWm9lalBvTjgxMVEvV0p5RE9CeVJVSkpGV3k3MVp5clBBMlNtVnpTeHNCVU5DTFVKV2cxaVhYS3NiTkhFTWRKQlI5eHVzaDVZWTh6ZjJLb0QrckZwMGVGTDNoLzFXaHdyQjJtY2UvVnhQNGxsb1lYcFRCL21TUDlMNEk1ZTF3dFhGOEtvRm5hamp2T21Zd3J2UktibE12L09rQThUaFdLVkNSYmRnUnNESXBNVTY0UUxSZGViWmc1dmptaHhiUjZpQ2F2bGZWTUE0cnRGSHBKT2paZVJ3L2xLVTNjb2gzM01XODRlOVRBU1MzMGtBMzhSaGZ3SjE=|||bd1fe815338919a4dca8a76ee2d899537a7e07bc437897b5e0a4215e82d08a0b&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a><span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/jobs/junior-assistant-alteration-specialist?bdt=L01YMDNGbmJncDZpYVJGMUFoYXRNV1Q5Rk0wYUdRL0d6RG1rNnc0SmkyM3NSWlJYaEtwNlhSU1ZBa0ZCVWV3MUdJS1hDYndhUm8wWm9lalBvTjgxMVEvV0p5RE9CeVJVSkpGV3k3MVp5clBBMlNtVnpTeHNCVU5DTFVKV2cxaVhYS3NiTkhFTWRKQlI5eHVzaDVZWTh6ZjJLb0QrckZwMGVGTDNoLzFXaHdyQjJtY2UvVnhQNGxsb1lYcFRCL21TUDlMNEk1ZTF3dFhGOEtvRm5hamp2T21Zd3J2UktibE12L09rQThUaFdLVkNSYmRnUnNESXBNVTY0UUxSZGViWmc1dmptaHhiUjZpQ2F2bGZWTUE0cnRGSHBKT2paZVJ3L2xLVTNjb2gzM01XODRlOVRBU1MzMGtBMzhSaGZ3SjE=|||bd1fe815338919a4dca8a76ee2d899537a7e07bc437897b5e0a4215e82d08a0b&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Post
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-success">Published</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">Oct 10, 2026</span>
                                    <span class="list-card-badge right-badge">Coupon</span>
                                    <div class="list-header">
                                        <div class="list-icon member-photo">
                                            <img src="https://stitchshe.directoryup.com/uploads/news-pictures/446-bangalore-blog-post-image-20261010154752.webp"
                                                alt="Buy 2 Women's Tops &amp; Get 10% Off">
                                        </div>
                                        <div class="list-info">
                                            <h4 title="Buy 2 Women's Tops &amp; Get 10% Off">Buy 2 Women's Tops &amp;
                                                Get 10% Off</h4>
                                            <p><a href="https://stitchshe.directoryup.com/login/fromadmin/5aaacff78b8e9491ddc3030de7bc15a8/coupons/edit/6ec0c6151a7b28a3177114af024aca2d?bdt=L01YMDNGbmJncDZpYVJGMUFoYXRNV1Q5Rk0wYUdRL0d6RG1rNnc0SmkyM3NSWlJYaEtwNlhSU1ZBa0ZCVWV3MUdJS1hDYndhUm8wWm9lalBvTjgxMVEvV0p5RE9CeVJVSkpGV3k3MVp5clBBMlNtVnpTeHNCVU5DTFVKV2cxaVhYS3NiTkhFTWRKQlI5eHVzaDVZWTh6ZjJLb0QrckZwMGVGTDNoLzFXaHdyQjJtY2UvVnhQNGxsb1lYcFRCL21TUDlMNEk1ZTF3dFhGOEtvRm5hamp2T21Zd3J2UktibE12L09rQThUaFdLVkNSYmRnUnNESXBNVTY0UUxSZGViWmc1dmptaHhiUjZpQ2F2bGZWTUE0cnRGSHBKT2paZVJ3L2xLVTNjb2gzM01XODRlOVRBU1MzMGtBMzhSaGZ3SjE=|||bd1fe815338919a4dca8a76ee2d899537a7e07bc437897b5e0a4215e82d08a0b&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a><span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/coupons/buy-2-womens-tops-get-10-off?bdt=L01YMDNGbmJncDZpYVJGMUFoYXRNV1Q5Rk0wYUdRL0d6RG1rNnc0SmkyM3NSWlJYaEtwNlhSU1ZBa0ZCVWV3MUdJS1hDYndhUm8wWm9lalBvTjgxMVEvV0p5RE9CeVJVSkpGV3k3MVp5clBBMlNtVnpTeHNCVU5DTFVKV2cxaVhYS3NiTkhFTWRKQlI5eHVzaDVZWTh6ZjJLb0QrckZwMGVGTDNoLzFXaHdyQjJtY2UvVnhQNGxsb1lYcFRCL21TUDlMNEk1ZTF3dFhGOEtvRm5hamp2T21Zd3J2UktibE12L09rQThUaFdLVkNSYmRnUnNESXBNVTY0UUxSZGViWmc1dmptaHhiUjZpQ2F2bGZWTUE0cnRGSHBKT2paZVJ3L2xLVTNjb2gzM01XODRlOVRBU1MzMGtBMzhSaGZ3SjE=|||bd1fe815338919a4dca8a76ee2d899537a7e07bc437897b5e0a4215e82d08a0b&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Post
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-success">Published</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">Oct 10, 2026</span>
                                    <span class="list-card-badge right-badge">Photo Album</span>
                                    <div class="list-header">
                                        <div class="list-icon member-photo">
                                            <img src="https://stitchshe.directoryup.com/photos/display/d8a6a37633fa89cfcfdc097161e78387.webp"
                                                alt="From Fabric to Fashion – Tailoring &amp; Ready-Made Collections">
                                        </div>
                                        <div class="list-info">
                                            <h4 title="From Fabric to Fashion – Tailoring &amp; Ready-Made Collections">
                                                From Fabric to Fashion – Tailoring</h4>
                                            <p><a href="https://stitchshe.directoryup.com/login/fromadmin/5aaacff78b8e9491ddc3030de7bc15a8/photo-albums/editgroup/6ac6f12931ce017c71b68efc11d03c41?bdt=L01YMDNGbmJncDZpYVJGMUFoYXRNV1Q5Rk0wYUdRL0d6RG1rNnc0SmkyM3NSWlJYaEtwNlhSU1ZBa0ZCVWV3MUdJS1hDYndhUm8wWm9lalBvTjgxMVEvV0p5RE9CeVJVSkpGV3k3MVp5clBBMlNtVnpTeHNCVU5DTFVKV2cxaVhYS3NiTkhFTWRKQlI5eHVzaDVZWTh6ZjJLb0QrckZwMGVGTDNoLzFXaHdyQjJtY2UvVnhQNGxsb1lYcFRCL21TUDlMNEk1ZTF3dFhGOEtvRm5hamp2T21Zd3J2UktibE12L09rQThUaFdLVkNSYmRnUnNESXBNVTY0UUxSZGViWmc1dmptaHhiUjZpQ2F2bGZWTUE0cnRGSHBKT2paZVJ3L2xLVTNjb2gzM01XODRlOVRBU1MzMGtBMzhSaGZ3SjE=|||bd1fe815338919a4dca8a76ee2d899537a7e07bc437897b5e0a4215e82d08a0b&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a><span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/photo-albums/from-fabric-to-fashion-tailoring-ready-made-collections?bdt=L01YMDNGbmJncDZpYVJGMUFoYXRNV1Q5Rk0wYUdRL0d6RG1rNnc0SmkyM3NSWlJYaEtwNlhSU1ZBa0ZCVWV3MUdJS1hDYndhUm8wWm9lalBvTjgxMVEvV0p5RE9CeVJVSkpGV3k3MVp5clBBMlNtVnpTeHNCVU5DTFVKV2cxaVhYS3NiTkhFTWRKQlI5eHVzaDVZWTh6ZjJLb0QrckZwMGVGTDNoLzFXaHdyQjJtY2UvVnhQNGxsb1lYcFRCL21TUDlMNEk1ZTF3dFhGOEtvRm5hamp2T21Zd3J2UktibE12L09rQThUaFdLVkNSYmRnUnNESXBNVTY0UUxSZGViWmc1dmptaHhiUjZpQ2F2bGZWTUE0cnRGSHBKT2paZVJ3L2xLVTNjb2gzM01XODRlOVRBU1MzMGtBMzhSaGZ3SjE=|||bd1fe815338919a4dca8a76ee2d899537a7e07bc437897b5e0a4215e82d08a0b&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Post
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-success">Published</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">Oct 10, 2026</span>
                                    <span class="list-card-badge right-badge">Community Article</span>
                                    <div class="list-header">
                                        <div class="list-icon member-photo">
                                            <img src="https://stitchshe.directoryup.com/uploads/news-pictures/447-coimbatore-blog-post-image-20261010152839.webp"
                                                alt="Top 5 Trending Aari Sleeve Border Designs for South Indian Bridal Blouses">
                                        </div>
                                        <div class="list-info">
                                            <h4
                                                title="Top 5 Trending Aari Sleeve Border Designs for South Indian Bridal Blouses">
                                                Top 5 Trending Aari Sleeve Border Designs</h4>
                                            <p><a href="https://stitchshe.directoryup.com/login/fromadmin/b5787d0846d8ec8c1ad0a9732130b01b/articles/edit/13f5544618a22409ea2b31895eda1394?bdt=L01YMDNGbmJncDZpYVJGMUFoYXRNV1Q5Rk0wYUdRL0d6RG1rNnc0SmkyM3NSWlJYaEtwNlhSU1ZBa0ZCVWV3MUdJS1hDYndhUm8wWm9lalBvTjgxMVEvV0p5RE9CeVJVSkpGV3k3MVp5clBBMlNtVnpTeHNCVU5DTFVKV2cxaVhYS3NiTkhFTWRKQlI5eHVzaDVZWTh6ZjJLb0QrckZwMGVGTDNoLzFXaHdyQjJtY2UvVnhQNGxsb1lYcFRCL21TUDlMNEk1ZTF3dFhGOEtvRm5hamp2T21Zd3J2UktibE12L09rQThUaFdLVkNSYmRnUnNESXBNVTY0UUxSZGViWmc1dmptaHhiUjZpQ2F2bGZWTUE0cnRGSHBKT2paZVJ3L2xLVTNjb2gzM01XODRlOVRBU1MzMGtBMzhSaGZ3SjE=|||bd1fe815338919a4dca8a76ee2d899537a7e07bc437897b5e0a4215e82d08a0b&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a><span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/articles/top-5-trending-aari-sleeve-border-designs-for-south-indian-bridal-blouses?bdt=L01YMDNGbmJncDZpYVJGMUFoYXRNV1Q5Rk0wYUdRL0d6RG1rNnc0SmkyM3NSWlJYaEtwNlhSU1ZBa0ZCVWV3MUdJS1hDYndhUm8wWm9lalBvTjgxMVEvV0p5RE9CeVJVSkpGV3k3MVp5clBBMlNtVnpTeHNCVU5DTFVKV2cxaVhYS3NiTkhFTWRKQlI5eHVzaDVZWTh6ZjJLb0QrckZwMGVGTDNoLzFXaHdyQjJtY2UvVnhQNGxsb1lYcFRCL21TUDlMNEk1ZTF3dFhGOEtvRm5hamp2T21Zd3J2UktibE12L09rQThUaFdLVkNSYmRnUnNESXBNVTY0UUxSZGViWmc1dmptaHhiUjZpQ2F2bGZWTUE0cnRGSHBKT2paZVJ3L2xLVTNjb2gzM01XODRlOVRBU1MzMGtBMzhSaGZ3SjE=|||bd1fe815338919a4dca8a76ee2d899537a7e07bc437897b5e0a4215e82d08a0b&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Post
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-success">Published</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge">Oct 10, 2026</span>
                                    <span class="list-card-badge right-badge">Job Listing</span>
                                    <div class="list-header">
                                        <div class="list-icon member-photo">
                                            <img src="https://stitchshe.directoryup.com/uploads/news-pictures/447-coimbatore-blog-post-image-20261010152521.webp"
                                                alt="Junior Bridal Aari">
                                        </div>
                                        <div class="list-info">
                                            <h4 title="Junior Bridal Aari">Junior Bridal Aari</h4>
                                            <p><a href="https://stitchshe.directoryup.com/login/fromadmin/b5787d0846d8ec8c1ad0a9732130b01b/jobs/edit/e06439f89052225bc1974b51c234ae88?bdt=L01YMDNGbmJncDZpYVJGMUFoYXRNV1Q5Rk0wYUdRL0d6RG1rNnc0SmkyM3NSWlJYaEtwNlhSU1ZBa0ZCVWV3MUdJS1hDYndhUm8wWm9lalBvTjgxMVEvV0p5RE9CeVJVSkpGV3k3MVp5clBBMlNtVnpTeHNCVU5DTFVKV2cxaVhYS3NiTkhFTWRKQlI5eHVzaDVZWTh6ZjJLb0QrckZwMGVGTDNoLzFXaHdyQjJtY2UvVnhQNGxsb1lYcFRCL21TUDlMNEk1ZTF3dFhGOEtvRm5hamp2T21Zd3J2UktibE12L09rQThUaFdLVkNSYmRnUnNESXBNVTY0UUxSZGViWmc1dmptaHhiUjZpQ2F2bGZWTUE0cnRGSHBKT2paZVJ3L2xLVTNjb2gzM01XODRlOVRBU1MzMGtBMzhSaGZ3SjE=|||bd1fe815338919a4dca8a76ee2d899537a7e07bc437897b5e0a4215e82d08a0b&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a><span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/jobs/junior-bridal-aari?bdt=L01YMDNGbmJncDZpYVJGMUFoYXRNV1Q5Rk0wYUdRL0d6RG1rNnc0SmkyM3NSWlJYaEtwNlhSU1ZBa0ZCVWV3MUdJS1hDYndhUm8wWm9lalBvTjgxMVEvV0p5RE9CeVJVSkpGV3k3MVp5clBBMlNtVnpTeHNCVU5DTFVKV2cxaVhYS3NiTkhFTWRKQlI5eHVzaDVZWTh6ZjJLb0QrckZwMGVGTDNoLzFXaHdyQjJtY2UvVnhQNGxsb1lYcFRCL21TUDlMNEk1ZTF3dFhGOEtvRm5hamp2T21Zd3J2UktibE12L09rQThUaFdLVkNSYmRnUnNESXBNVTY0UUxSZGViWmc1dmptaHhiUjZpQ2F2bGZWTUE0cnRGSHBKT2paZVJ3L2xLVTNjb2gzM01XODRlOVRBU1MzMGtBMzhSaGZ3SjE=|||bd1fe815338919a4dca8a76ee2d899537a7e07bc437897b5e0a4215e82d08a0b&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Post
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-success">Published</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div> <!-- Close Row: canViewNewActivity -->

                    <!-- Row: canViewTopContributors -->
                    <div class="dashboard-row dashboard-row-contributors mobile-stack" data-row="topcontributors"
                        style="display: none;">
                        <div class="box-card grid-col-1" data-row-item="forms-inbox">
                            <h2 class="fitted-title">
                                <span>
                                    <i class="bi bi-inbox-fill"></i>
                                    <span>New Form Inquiries</span>
                                </span>
                                <a href="/admin/viewInquiries.php" class="sbuttonwiz white-bg btn-xs pull-right">View
                                    All</a>
                            </h2>
                            <div class="loading-state" id="formsInboxLoading" style="display: none;">
                                <i class="bi bi-arrow-clockwise"></i>
                                <p>Loading data...</p>
                            </div>
                            <div class="box-card-scroll-container" id="formsInboxContainer"><a
                                    href="/admin/viewInquiries.php?search_email=lavanyasubramani1324%40gmail.com&amp;email_status=-1"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 10, 2026</span>
                                        <span class="list-card-badge right-badge">Newsletter Modal Signup</span>
                                        <div class="list-header">
                                            <div class="list-icon">
                                                <i class="bi bi-envelope-fill"></i>
                                            </div>
                                            <div class="list-info">
                                                <h4>priya</h4>
                                                <p>lavanyasubramani1324@gmail.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-primary"><i class="bi bi-bell"></i>
                                                    New</span>
                                            </div>
                                        </div>
                                    </div>
                                </a><a
                                    href="/admin/viewInquiries.php?search_email=lavanyasubramani1324%40gmail.com&amp;email_status=-1"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 9, 2026</span>
                                        <span class="list-card-badge right-badge">Contact Form</span>
                                        <div class="list-header">
                                            <div class="list-icon">
                                                <i class="bi bi-envelope-fill"></i>
                                            </div>
                                            <div class="list-info">
                                                <h4>lavanyasubramani1324@gmail.com</h4>
                                                <p>lavanyasubramani1324@gmail.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-primary"><i class="bi bi-bell"></i>
                                                    New</span>
                                            </div>
                                        </div>
                                    </div>
                                </a><a href="/admin/viewInquiries.php?search_email=suba%40gmail.com&amp;email_status=-1"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 8, 2026</span>
                                        <span class="list-card-badge right-badge">User Signup</span>
                                        <div class="list-header">
                                            <div class="list-icon">
                                                <i class="bi bi-envelope-fill"></i>
                                            </div>
                                            <div class="list-info">
                                                <h4>suba@gmail.com</h4>
                                                <p>suba@gmail.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-primary"><i class="bi bi-bell"></i>
                                                    New</span>
                                            </div>
                                        </div>
                                    </div>
                                </a><a
                                    href="/admin/viewInquiries.php?search_email=lavanya24.in%40gmail.com&amp;email_status=-1"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 8, 2026</span>
                                        <span class="list-card-badge right-badge">User Signup</span>
                                        <div class="list-header">
                                            <div class="list-icon">
                                                <i class="bi bi-envelope-fill"></i>
                                            </div>
                                            <div class="list-info">
                                                <h4>lavanya24.in@gmail.com</h4>
                                                <p>lavanya24.in@gmail.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-primary"><i class="bi bi-bell"></i>
                                                    New</span>
                                            </div>
                                        </div>
                                    </div>
                                </a><a
                                    href="/admin/viewInquiries.php?search_email=lavanya24.in%40gmail.com&amp;email_status=-1"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 8, 2026</span>
                                        <span class="list-card-badge right-badge">Doctor Form</span>
                                        <div class="list-header">
                                            <div class="list-icon">
                                                <i class="bi bi-envelope-fill"></i>
                                            </div>
                                            <div class="list-info">
                                                <h4>lavanya24.in@gmail.com</h4>
                                                <p>lavanya24.in@gmail.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-primary"><i class="bi bi-bell"></i>
                                                    New</span>
                                            </div>
                                        </div>
                                    </div>
                                </a><a
                                    href="/admin/viewInquiries.php?search_email=lavanya24.in%40gmail.com&amp;email_status=-1"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Sep 28, 2026</span>
                                        <span class="list-card-badge right-badge">Contact Form</span>
                                        <div class="list-header">
                                            <div class="list-icon">
                                                <i class="bi bi-envelope-fill"></i>
                                            </div>
                                            <div class="list-info">
                                                <h4>lavanya24.in@gmail.com</h4>
                                                <p>lavanya24.in@gmail.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-primary"><i class="bi bi-bell"></i>
                                                    New</span>
                                            </div>
                                        </div>
                                    </div>
                                </a><a
                                    href="/admin/viewInquiries.php?search_email=lavanya24.in%40gmail.com&amp;email_status=-1"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Sep 28, 2026</span>
                                        <span class="list-card-badge right-badge">Contact Form</span>
                                        <div class="list-header">
                                            <div class="list-icon">
                                                <i class="bi bi-envelope-fill"></i>
                                            </div>
                                            <div class="list-info">
                                                <h4>lavanya24.in@gmail.com</h4>
                                                <p>lavanya24.in@gmail.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-primary"><i class="bi bi-bell"></i>
                                                    New</span>
                                            </div>
                                        </div>
                                    </div>
                                </a><a
                                    href="/admin/viewInquiries.php?search_email=lavanya24.in%40gmail.com&amp;email_status=-1"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Sep 28, 2026</span>
                                        <span class="list-card-badge right-badge">Contact Form</span>
                                        <div class="list-header">
                                            <div class="list-icon">
                                                <i class="bi bi-envelope-fill"></i>
                                            </div>
                                            <div class="list-info">
                                                <h4>lavanya24.in@gmail.com</h4>
                                                <p>lavanya24.in@gmail.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-primary"><i class="bi bi-bell"></i>
                                                    New</span>
                                            </div>
                                        </div>
                                    </div>
                                </a><a
                                    href="/admin/viewInquiries.php?search_email=lavanya24.in%40gmail.com&amp;email_status=-1"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Sep 28, 2026</span>
                                        <span class="list-card-badge right-badge">Contact Form</span>
                                        <div class="list-header">
                                            <div class="list-icon">
                                                <i class="bi bi-envelope-fill"></i>
                                            </div>
                                            <div class="list-info">
                                                <h4>lavanya24.in@gmail.com</h4>
                                                <p>lavanya24.in@gmail.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-primary"><i class="bi bi-bell"></i>
                                                    New</span>
                                            </div>
                                        </div>
                                    </div>
                                </a><a
                                    href="/admin/viewInquiries.php?search_email=lavanya24.in%40gmail.com&amp;email_status=-1"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Sep 28, 2026</span>
                                        <span class="list-card-badge right-badge">Contact Form</span>
                                        <div class="list-header">
                                            <div class="list-icon">
                                                <i class="bi bi-envelope-fill"></i>
                                            </div>
                                            <div class="list-info">
                                                <h4>lavanya24.in@gmail.com</h4>
                                                <p>lavanya24.in@gmail.com</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-primary"><i class="bi bi-bell"></i>
                                                    New</span>
                                            </div>
                                        </div>
                                    </div>
                                </a></div>
                        </div>

                        <div class="box-card grid-col-1" data-row-item="top-paying-members">
                            <h2 class="fitted-title">
                                <span>
                                    <i class="bi bi-trophy-fill"></i>
                                    Top Revenue Contributors
                                </span>
                                <div class="action-links-container single-column-action-links"
                                    id="topPayingMembersDropdown">Last Month <i class="bi bi-chevron-down"></i>
                                    <div class="action-links">
                                        <a href="javascript:;" data-range="1" data-target="topPayingMembers">Today</a>
                                        <a href="javascript:;" data-range="7" data-target="topPayingMembers">Last 7
                                            Days</a>
                                        <a href="javascript:;" data-range="30" data-target="topPayingMembers"
                                            class="">Last 30 Days</a>
                                        <a href="javascript:;" data-range="22" data-target="topPayingMembers">This
                                            Month</a>
                                        <a href="javascript:;" data-range="30" data-target="topPayingMembers"
                                            class="active">Last Month</a>
                                        <a href="javascript:;" data-range="295" data-target="topPayingMembers">Year to
                                            Date</a>
                                    </div>
                                </div>
                            </h2>
                            <div class="box-card-scroll-container" id="topPayingMembersContainer"><a
                                    href="/admin/billingHistory.php?email=lavanya24.in%40gmail.com"
                                    class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">1 Payment</span>
                                        <span class="list-card-badge right-badge">Guild Master Atelier</span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/pictures/profile/pimage-445-425-photo.webp"
                                                    alt="Kavitha M">
                                            </div>
                                            <div class="list-info">
                                                <h4>Kavitha M</h4>
                                                <p>Joined: Oct 9, 2026</p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">₹1599.00</span>
                                            </div>
                                        </div>
                                    </div>
                                </a></div>
                        </div>

                        <div class="box-card grid-col-1" data-row-item="most-posts-created">
                            <h2 class="fitted-title">
                                <span>
                                    <i class="bi bi-pencil-square"></i>
                                    Top Publishers
                                </span>
                                <div class="action-links-container single-column-action-links"
                                    id="mostPostsCreatedDropdown">Last Month <i class="bi bi-chevron-down"></i>
                                    <div class="action-links">
                                        <a href="javascript:;" data-range="1" data-target="mostPostsCreated">Today</a>
                                        <a href="javascript:;" data-range="7" data-target="mostPostsCreated">Last 7
                                            Days</a>
                                        <a href="javascript:;" data-range="30" data-target="mostPostsCreated"
                                            class="">Last 30 Days</a>
                                        <a href="javascript:;" data-range="22" data-target="mostPostsCreated">This
                                            Month</a>
                                        <a href="javascript:;" data-range="30" data-target="mostPostsCreated"
                                            class="active">Last Month</a>
                                        <a href="javascript:;" data-range="295" data-target="mostPostsCreated">Year to
                                            Date</a>
                                    </div>
                                </div>
                            </h2>
                            <div class="box-card-scroll-container" id="mostPostsCreatedContainer">
                                <div class="list-card">
                                    <span class="list-card-badge right-badge">Guild Master Atelier </span>
                                    <div class="list-header">
                                        <div class="list-icon member-photo">
                                            <img src="https://stitchshe.directoryup.com/logos/profile/limage-449-239-photo.webp"
                                                alt="Sangeetha Nair">
                                        </div>
                                        <div class="list-info">
                                            <h4 title="Sangeetha Nair">Sangeetha Nair</h4>
                                            <p>
                                                <a
                                                    href="/admin/viewMembers.php?faction=member_content&amp;userid=c69aa5561241204ec2d2d2f895eb15a9">
                                                    <i class="bi bi-eye"></i> All Posts
                                                </a><span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/india/mumbai/express-alterations/sangeetha-nair?bdt=aTcyV3VhWEM0T2xXcGk5TjVLYUJNcENkMXpjdHFIWGJnMXRVY3BKdFFNeHY0WjFFVm44RndodEZiZDRPdzZzaTRTdDdjV0Q0SFh2enREcDlYNzZRNUpQU0xiMUFpM1p6aEJpVGY1TC9BUEt5WHo1d2p0bzJnVGZ1SXdaQjV5MHJ4MHM2bUxsc0ZUVkVKYk9teEJLZll3K0grWmpyRmk5cFlBWG5BZ3RwVXowWSswVHpiODYvOXZGT3dFNE42YldhQWJlQXlVM2liQzlGYjcxc1ZOek1GdnRJOHZLcHJ4TlJmTThoTE16WTRod25CbmhqK0pLUnU5Unp6NlpHNmhXZ2ptZmhhRVRrRGFzMTBUVUJjSG02Q1lLS0s5T0g1WXpUcEQxd2N0bWRIRkVsUDNvYmc1M2M1OXR0aFJJVHNMc2c=|||5a6e4baa091997f6fd13f24be5c7a2a408ec259a1933a79ca2f2664d5fceddec&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Profile
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-success">7 Posts</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge right-badge">Admin - Blog Contributor</span>
                                    <div class="list-header">
                                        <div class="list-icon member-photo">
                                            <img src="https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png"
                                                alt="Admin User -  Blog Author">
                                        </div>
                                        <div class="list-info">
                                            <h4 title="Admin User -  Blog Author">Admin User - Blog Author</h4>
                                            <p>
                                                <a
                                                    href="/admin/viewMembers.php?faction=member_content&amp;userid=72e782df04927e1193b15003a34827e8">
                                                    <i class="bi bi-eye"></i> All Posts
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-success">6 Posts</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge right-badge">Guild Master Atelier </span>
                                    <div class="list-header">
                                        <div class="list-icon member-photo">
                                            <img src="https://stitchshe.directoryup.com/pictures/profile/pimage-445-425-photo.webp"
                                                alt="Kavitha M">
                                        </div>
                                        <div class="list-info">
                                            <h4 title="Kavitha M">Kavitha M</h4>
                                            <p>
                                                <a
                                                    href="/admin/viewMembers.php?faction=member_content&amp;userid=61f81427bc05fc0d642e72d0b1c51291">
                                                    <i class="bi bi-eye"></i> All Posts
                                                </a><span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/india/chennai/bridal-haute-couture/kavitha-m?bdt=aTcyV3VhWEM0T2xXcGk5TjVLYUJNcENkMXpjdHFIWGJnMXRVY3BKdFFNeHY0WjFFVm44RndodEZiZDRPdzZzaTRTdDdjV0Q0SFh2enREcDlYNzZRNUpQU0xiMUFpM1p6aEJpVGY1TC9BUEt5WHo1d2p0bzJnVGZ1SXdaQjV5MHJ4MHM2bUxsc0ZUVkVKYk9teEJLZll3K0grWmpyRmk5cFlBWG5BZ3RwVXowWSswVHpiODYvOXZGT3dFNE42YldhQWJlQXlVM2liQzlGYjcxc1ZOek1GdnRJOHZLcHJ4TlJmTThoTE16WTRod25CbmhqK0pLUnU5Unp6NlpHNmhXZ2ptZmhhRVRrRGFzMTBUVUJjSG02Q1lLS0s5T0g1WXpUcEQxd2N0bWRIRkVsUDNvYmc1M2M1OXR0aFJJVHNMc2c=|||5a6e4baa091997f6fd13f24be5c7a2a408ec259a1933a79ca2f2664d5fceddec&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Profile
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-success">6 Posts</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge right-badge">Artisan Starter</span>
                                    <div class="list-header">
                                        <div class="list-icon member-photo">
                                            <img src="https://stitchshe.directoryup.com/logos/profile/limage-446-479-photo.webp"
                                                alt="Meera S">
                                        </div>
                                        <div class="list-info">
                                            <h4 title="Meera S">Meera S</h4>
                                            <p>
                                                <a
                                                    href="/admin/viewMembers.php?faction=member_content&amp;userid=5aaacff78b8e9491ddc3030de7bc15a8">
                                                    <i class="bi bi-eye"></i> All Posts
                                                </a><span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/india/bengaluru/bespoke-tailoring/meera-s?bdt=aTcyV3VhWEM0T2xXcGk5TjVLYUJNcENkMXpjdHFIWGJnMXRVY3BKdFFNeHY0WjFFVm44RndodEZiZDRPdzZzaTRTdDdjV0Q0SFh2enREcDlYNzZRNUpQU0xiMUFpM1p6aEJpVGY1TC9BUEt5WHo1d2p0bzJnVGZ1SXdaQjV5MHJ4MHM2bUxsc0ZUVkVKYk9teEJLZll3K0grWmpyRmk5cFlBWG5BZ3RwVXowWSswVHpiODYvOXZGT3dFNE42YldhQWJlQXlVM2liQzlGYjcxc1ZOek1GdnRJOHZLcHJ4TlJmTThoTE16WTRod25CbmhqK0pLUnU5Unp6NlpHNmhXZ2ptZmhhRVRrRGFzMTBUVUJjSG02Q1lLS0s5T0g1WXpUcEQxd2N0bWRIRkVsUDNvYmc1M2M1OXR0aFJJVHNMc2c=|||5a6e4baa091997f6fd13f24be5c7a2a408ec259a1933a79ca2f2664d5fceddec&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Profile
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-success">6 Posts</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge right-badge">Guild Master Atelier </span>
                                    <div class="list-header">
                                        <div class="list-icon member-photo">
                                            <img src="https://stitchshe.directoryup.com/logos/profile/limage-447-94-photo.webp"
                                                alt="Nandhini Devi">
                                        </div>
                                        <div class="list-info">
                                            <h4 title="Nandhini Devi">Nandhini Devi</h4>
                                            <p>
                                                <a
                                                    href="/admin/viewMembers.php?faction=member_content&amp;userid=b5787d0846d8ec8c1ad0a9732130b01b">
                                                    <i class="bi bi-eye"></i> All Posts
                                                </a><span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/india/coimbatore/aari-zardozi-embroidery/nandhini-devi?bdt=aTcyV3VhWEM0T2xXcGk5TjVLYUJNcENkMXpjdHFIWGJnMXRVY3BKdFFNeHY0WjFFVm44RndodEZiZDRPdzZzaTRTdDdjV0Q0SFh2enREcDlYNzZRNUpQU0xiMUFpM1p6aEJpVGY1TC9BUEt5WHo1d2p0bzJnVGZ1SXdaQjV5MHJ4MHM2bUxsc0ZUVkVKYk9teEJLZll3K0grWmpyRmk5cFlBWG5BZ3RwVXowWSswVHpiODYvOXZGT3dFNE42YldhQWJlQXlVM2liQzlGYjcxc1ZOek1GdnRJOHZLcHJ4TlJmTThoTE16WTRod25CbmhqK0pLUnU5Unp6NlpHNmhXZ2ptZmhhRVRrRGFzMTBUVUJjSG02Q1lLS0s5T0g1WXpUcEQxd2N0bWRIRkVsUDNvYmc1M2M1OXR0aFJJVHNMc2c=|||5a6e4baa091997f6fd13f24be5c7a2a408ec259a1933a79ca2f2664d5fceddec&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Profile
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-success">5 Posts</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge right-badge">Artisan Starter</span>
                                    <div class="list-header">
                                        <div class="list-icon member-photo">
                                            <img src="https://stitchshe.directoryup.com/pictures/profile/pimage-475-97-photo.webp"
                                                alt="abi Ramesh">
                                        </div>
                                        <div class="list-info">
                                            <h4 title="abi Ramesh">abi Ramesh</h4>
                                            <p>
                                                <a
                                                    href="/admin/viewMembers.php?faction=member_content&amp;userid=39898a8694c925547db5e48a30f7637d">
                                                    <i class="bi bi-eye"></i> All Posts
                                                </a><span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/india/hyderabadtelangana/bridal-haute-couture/abi-ramesh?bdt=aTcyV3VhWEM0T2xXcGk5TjVLYUJNcENkMXpjdHFIWGJnMXRVY3BKdFFNeHY0WjFFVm44RndodEZiZDRPdzZzaTRTdDdjV0Q0SFh2enREcDlYNzZRNUpQU0xiMUFpM1p6aEJpVGY1TC9BUEt5WHo1d2p0bzJnVGZ1SXdaQjV5MHJ4MHM2bUxsc0ZUVkVKYk9teEJLZll3K0grWmpyRmk5cFlBWG5BZ3RwVXowWSswVHpiODYvOXZGT3dFNE42YldhQWJlQXlVM2liQzlGYjcxc1ZOek1GdnRJOHZLcHJ4TlJmTThoTE16WTRod25CbmhqK0pLUnU5Unp6NlpHNmhXZ2ptZmhhRVRrRGFzMTBUVUJjSG02Q1lLS0s5T0g1WXpUcEQxd2N0bWRIRkVsUDNvYmc1M2M1OXR0aFJJVHNMc2c=|||5a6e4baa091997f6fd13f24be5c7a2a408ec259a1933a79ca2f2664d5fceddec&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Profile
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-success">5 Posts</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card">
                                    <span class="list-card-badge right-badge">Guild Master Atelier </span>
                                    <div class="list-header">
                                        <div class="list-icon member-photo">
                                            <img src="https://stitchshe.directoryup.com/logos/profile/limage-448-465-photo.webp"
                                                alt="Farzana Begum">
                                        </div>
                                        <div class="list-info">
                                            <h4 title="Farzana Begum">Farzana Begum</h4>
                                            <p>
                                                <a
                                                    href="/admin/viewMembers.php?faction=member_content&amp;userid=bcd176a2a87393a61a48bc3d79d7fda3">
                                                    <i class="bi bi-eye"></i> All Posts
                                                </a><span class="text-separator">|</span>
                                                <a href="https://stitchshe.directoryup.com/india/hyderabad/ready-made-boutique/farzana-begum?bdt=aTcyV3VhWEM0T2xXcGk5TjVLYUJNcENkMXpjdHFIWGJnMXRVY3BKdFFNeHY0WjFFVm44RndodEZiZDRPdzZzaTRTdDdjV0Q0SFh2enREcDlYNzZRNUpQU0xiMUFpM1p6aEJpVGY1TC9BUEt5WHo1d2p0bzJnVGZ1SXdaQjV5MHJ4MHM2bUxsc0ZUVkVKYk9teEJLZll3K0grWmpyRmk5cFlBWG5BZ3RwVXowWSswVHpiODYvOXZGT3dFNE42YldhQWJlQXlVM2liQzlGYjcxc1ZOek1GdnRJOHZLcHJ4TlJmTThoTE16WTRod25CbmhqK0pLUnU5Unp6NlpHNmhXZ2ptZmhhRVRrRGFzMTBUVUJjSG02Q1lLS0s5T0g1WXpUcEQxd2N0bWRIRkVsUDNvYmc1M2M1OXR0aFJJVHNMc2c=|||5a6e4baa091997f6fd13f24be5c7a2a408ec259a1933a79ca2f2664d5fceddec&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                    target="_blank">
                                                    View Profile
                                                    <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                </a>
                                            </p>
                                        </div>
                                        <div class="list-arrow">
                                            <span class="label-item label-success">3 Posts</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div> <!-- Close Row: canViewTopContributors -->

                    <!-- Row: canViewMemberInsights -->
                    <div class="dashboard-row dashboard-row-insights mobile-stack" data-row="memberinsights">
                        <div class="box-card grid-col-1" data-row-item="member-analytics">
                            <h2 class="fitted-title">
                                <span>
                                    <i class="bi bi-person-lines-fill"></i>
                                    <span>Most Viewed Profiles</span>
                                    <span class="analytics-tooltip">
                                        <i class="fa fa-question-circle menuSelectHelp" data-placement="top"
                                            data-toggle="popover" data-trigger="hover" data-html="true"
                                            data-content="10 most viewed members who have Profile Statistics enabled, based on all page views."
                                            aria-hidden="true" data-original-title="" title=""></i>
                                    </span>
                                </span>
                                <div class="action-links-container single-column-action-links"
                                    id="memberAnalyticsDropdown">Last Month <i class="bi bi-chevron-down"></i>
                                    <div class="action-links">
                                        <a href="javascript:;" data-range="1" data-target="memberAnalytics">Today</a>
                                        <a href="javascript:;" data-range="7" data-target="memberAnalytics">Last 7
                                            Days</a>
                                        <a href="javascript:;" data-range="30" data-target="memberAnalytics"
                                            class="">Last 30 Days</a>
                                        <a href="javascript:;" data-range="22" data-target="memberAnalytics">This
                                            Month</a>
                                        <a href="javascript:;" data-range="30" data-target="memberAnalytics"
                                            class="active">Last Month</a>
                                        <a href="javascript:;" data-range="295" data-target="memberAnalytics">Year to
                                            Date</a>
                                    </div>
                                </div>
                            </h2>
                            <div class="box-card-scroll-container" id="memberAnalyticsContainer"
                                style="max-height: 410px;">
                                <div class="empty-state"><i class="bi bi-info-circle"></i>
                                    <p>No data available yet.</p>
                                </div>
                            </div>
                        </div>

                        <div class="box-card grid-col-1" data-row-item="content-analytics">
                            <h2 class="fitted-title">
                                <span>
                                    <i class="bi bi-bar-chart-fill"></i>
                                    <span>Most Viewed Posts</span>
                                    <span class="analytics-tooltip">
                                        <i class="fa fa-question-circle menuSelectHelp" data-placement="top"
                                            data-toggle="popover" data-trigger="hover" data-html="true"
                                            data-content="10 most viewed posts from members with Profile Statistics enabled, based on all page views."
                                            aria-hidden="true" data-original-title="" title=""></i>
                                    </span>
                                </span>
                                <div class="action-links-container single-column-action-links"
                                    id="contentAnalyticsDropdown">Last Month <i class="bi bi-chevron-down"></i>
                                    <div class="action-links">
                                        <a href="javascript:;" data-range="1" data-target="contentAnalytics">Today</a>
                                        <a href="javascript:;" data-range="7" data-target="contentAnalytics">Last 7
                                            Days</a>
                                        <a href="javascript:;" data-range="30" data-target="contentAnalytics"
                                            class="">Last 30 Days</a>
                                        <a href="javascript:;" data-range="22" data-target="contentAnalytics">This
                                            Month</a>
                                        <a href="javascript:;" data-range="30" data-target="contentAnalytics"
                                            class="active">Last Month</a>
                                        <a href="javascript:;" data-range="295" data-target="contentAnalytics">Year to
                                            Date</a>
                                    </div>
                                </div>
                            </h2>
                            <div class="box-card-scroll-container" id="contentAnalyticsContainer"
                                style="max-height: 410px;">
                                <div class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 3, 2026</span>
                                        <span class="list-card-badge right-badge">Community Article</span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/uploads/news-pictures/449-mumbai-blog-post-image-20261003231117.webp"
                                                    alt="The Ultimate Guide to Perfect Dress &amp; Blouse Alterations: 5 Secrets for a Flawless Fit">
                                            </div>
                                            <div class="list-info">
                                                <h4>
                                                    <a href="https://stitchshe.directoryup.com/articles/the-ultimate-guide-to-perfect-dress-blouse-alterations-5-secrets-for-a-flawless-fit?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank"
                                                        title="The Ultimate Guide to Perfect Dress &amp; Blouse Alterations: 5 Secrets for a Flawless Fit">
                                                        The Ultimate Guide to Perfect Dress &amp; Blouse Alterations: 5
                                                        Secrets for a Flawless Fit
                                                    </a>
                                                </h4>
                                                <p><a href="https://stitchshe.directoryup.com/login/fromadmin/c69aa5561241204ec2d2d2f895eb15a9/articles/edit/96495d46d4b17504af248a94db004e19?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank">
                                                        <i class="bi bi-pencil"></i> Edit
                                                    </a>
                                                    <span class="text-separator">|</span>
                                                    <a href="https://stitchshe.directoryup.com/articles/the-ultimate-guide-to-perfect-dress-blouse-alterations-5-secrets-for-a-flawless-fit?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank">
                                                        View Post
                                                        <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                    </a>
                                                </p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">9 Views</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 3, 2026</span>
                                        <span class="list-card-badge right-badge">Photo Album</span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/photos/display/7994f834ef38127c13191c77719a7574.webp"
                                                    alt="Precision Dress Alterations &amp; Fitting Portfolio">
                                            </div>
                                            <div class="list-info">
                                                <h4>
                                                    <a href="https://stitchshe.directoryup.com/photo-albums/precision-dress-alterations-fitting-portfolio?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank"
                                                        title="Precision Dress Alterations &amp; Fitting Portfolio">
                                                        Precision Dress Alterations &amp; Fitting Portfolio
                                                    </a>
                                                </h4>
                                                <p><a href="https://stitchshe.directoryup.com/login/fromadmin/c69aa5561241204ec2d2d2f895eb15a9/photo-albums/editgroup/45009b7b8123c4eaea8f7c8192cdeea9?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank">
                                                        <i class="bi bi-pencil"></i> Edit
                                                    </a>
                                                    <span class="text-separator">|</span>
                                                    <a href="https://stitchshe.directoryup.com/photo-albums/precision-dress-alterations-fitting-portfolio?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank">
                                                        View Post
                                                        <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                    </a>
                                                </p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">8 Views</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 3, 2026</span>
                                        <span class="list-card-badge right-badge">Classified</span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/photos/display/c1cb04a153bbdb83b57d666be1cce350.webp"
                                                    alt="Fitting Service">
                                            </div>
                                            <div class="list-info">
                                                <h4>
                                                    <a href="https://stitchshe.directoryup.com/classifieds/fitting-service?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank" title="Fitting Service">
                                                        Fitting Service
                                                    </a>
                                                </h4>
                                                <p><a href="https://stitchshe.directoryup.com/login/fromadmin/c69aa5561241204ec2d2d2f895eb15a9/classifieds/editgroup/90e10af1c45ee75e1816542a515fcd24?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank">
                                                        <i class="bi bi-pencil"></i> Edit
                                                    </a>
                                                    <span class="text-separator">|</span>
                                                    <a href="https://stitchshe.directoryup.com/classifieds/fitting-service?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank">
                                                        View Post
                                                        <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                    </a>
                                                </p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">3 Views</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 3, 2026</span>
                                        <span class="list-card-badge right-badge">Classified</span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/photos/display/b64e7ececbddd817e1a87bc525d500a0.webp"
                                                    alt=" Salwar Suit &amp; Kurti Tailoring">
                                            </div>
                                            <div class="list-info">
                                                <h4>
                                                    <a href="https://stitchshe.directoryup.com/classifieds/salwar-suit-kurti-tailoring?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank" title=" Salwar Suit &amp; Kurti Tailoring">
                                                        Salwar Suit &amp; Kurti Tailoring
                                                    </a>
                                                </h4>
                                                <p><a href="https://stitchshe.directoryup.com/login/fromadmin/5aaacff78b8e9491ddc3030de7bc15a8/classifieds/editgroup/a78cb6c133df3f7b3538505aa6a8c78e?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank">
                                                        <i class="bi bi-pencil"></i> Edit
                                                    </a>
                                                    <span class="text-separator">|</span>
                                                    <a href="https://stitchshe.directoryup.com/classifieds/salwar-suit-kurti-tailoring?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank">
                                                        View Post
                                                        <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                    </a>
                                                </p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">3 Views</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 8, 2026</span>
                                        <span class="list-card-badge right-badge">Discussion</span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/uploads/news-pictures/449-mumbai-blog-post-image-20261009155138.webp"
                                                    alt="Which Lining Fabric is Best for Heavy Aari Work Blouses: Cotton or Butter Crepe?">
                                            </div>
                                            <div class="list-info">
                                                <h4>
                                                    <a href="https://stitchshe.directoryup.com/discussions/which-lining-fabric-is-best-for-heavy-aari-work-blouses-cotton-or-butter-crepe?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank"
                                                        title="Which Lining Fabric is Best for Heavy Aari Work Blouses: Cotton or Butter Crepe?">
                                                        Which Lining Fabric is Best for Heavy Aari Work Blouses: Cotton
                                                        or Butter Crepe?
                                                    </a>
                                                </h4>
                                                <p><a href="https://stitchshe.directoryup.com/login/fromadmin/c69aa5561241204ec2d2d2f895eb15a9/discussions/edit/ed74bc102fe8cbdf483c7cadb469c1f6?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank">
                                                        <i class="bi bi-pencil"></i> Edit
                                                    </a>
                                                    <span class="text-separator">|</span>
                                                    <a href="https://stitchshe.directoryup.com/discussions/which-lining-fabric-is-best-for-heavy-aari-work-blouses-cotton-or-butter-crepe?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank">
                                                        View Post
                                                        <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                    </a>
                                                </p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">3 Views</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 3, 2026</span>
                                        <span class="list-card-badge right-badge">Community Article</span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/uploads/news-pictures/445-chennai-blog-post-image-20261003120420.webp"
                                                    alt="5 Essential Tips to Choose the Perfect Bridal Blouse &amp; Aari Embroidery for Muhurtham">
                                            </div>
                                            <div class="list-info">
                                                <h4>
                                                    <a href="https://stitchshe.directoryup.com/articles/5-essential-tips-to-choose-the-perfect-bridal-blouse-aari-embroidery-for-muhurtham?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank"
                                                        title="5 Essential Tips to Choose the Perfect Bridal Blouse &amp; Aari Embroidery for Muhurtham">
                                                        5 Essential Tips to Choose the Perfect Bridal Blouse &amp; Aari
                                                        Embroidery for Muhurtham
                                                    </a>
                                                </h4>
                                                <p><a href="https://stitchshe.directoryup.com/login/fromadmin/61f81427bc05fc0d642e72d0b1c51291/articles/edit/6c88c26dae866c0764d8d7849c866538?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank">
                                                        <i class="bi bi-pencil"></i> Edit
                                                    </a>
                                                    <span class="text-separator">|</span>
                                                    <a href="https://stitchshe.directoryup.com/articles/5-essential-tips-to-choose-the-perfect-bridal-blouse-aari-embroidery-for-muhurtham?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank">
                                                        View Post
                                                        <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                    </a>
                                                </p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">3 Views</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 9, 2026</span>
                                        <span class="list-card-badge right-badge">Job Listing</span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/uploads/news-pictures/449-mumbai-blog-post-image-20261009164144.webp"
                                                    alt="Senior Alteration Specialist &amp; Finishing Master Tailor">
                                            </div>
                                            <div class="list-info">
                                                <h4>
                                                    <a href="https://stitchshe.directoryup.com/jobs/senior-alteration-specialist-finishing-master-tailor?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank"
                                                        title="Senior Alteration Specialist &amp; Finishing Master Tailor">
                                                        Senior Alteration Specialist &amp; Finishing Master Tailor
                                                    </a>
                                                </h4>
                                                <p><a href="https://stitchshe.directoryup.com/login/fromadmin/c69aa5561241204ec2d2d2f895eb15a9/jobs/edit/4cf6b829f4e8ffba4495dba589f5fde3?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank">
                                                        <i class="bi bi-pencil"></i> Edit
                                                    </a>
                                                    <span class="text-separator">|</span>
                                                    <a href="https://stitchshe.directoryup.com/jobs/senior-alteration-specialist-finishing-master-tailor?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank">
                                                        View Post
                                                        <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                    </a>
                                                </p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">2 Views</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 10, 2026</span>
                                        <span class="list-card-badge right-badge">Job Listing</span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/uploads/news-pictures/445-chennai-blog-post-image-20261010064544.webp"
                                                    alt="Senior Master Bridal Tailor &amp; Pattern Cutter">
                                            </div>
                                            <div class="list-info">
                                                <h4>
                                                    <a href="https://stitchshe.directoryup.com/jobs/senior-master-bridal-tailor-pattern-cutter?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank"
                                                        title="Senior Master Bridal Tailor &amp; Pattern Cutter">
                                                        Senior Master Bridal Tailor &amp; Pattern Cutter
                                                    </a>
                                                </h4>
                                                <p><a href="https://stitchshe.directoryup.com/login/fromadmin/61f81427bc05fc0d642e72d0b1c51291/jobs/edit/92e86c13859d4569ce50685c44079eb2?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank">
                                                        <i class="bi bi-pencil"></i> Edit
                                                    </a>
                                                    <span class="text-separator">|</span>
                                                    <a href="https://stitchshe.directoryup.com/jobs/senior-master-bridal-tailor-pattern-cutter?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank">
                                                        View Post
                                                        <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                    </a>
                                                </p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">1 Views</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-card-link">
                                    <div class="list-card">
                                        <span class="list-card-badge">Oct 3, 2026</span>
                                        <span class="list-card-badge right-badge">Photo Album</span>
                                        <div class="list-header">
                                            <div class="list-icon member-photo">
                                                <img src="https://stitchshe.directoryup.com/photos/display/de13b1006e8007d6fe55c2a337482cec.webp"
                                                    alt="Handcrafted Temple Maggam &amp; Lotus Aari Collection">
                                            </div>
                                            <div class="list-info">
                                                <h4>
                                                    <a href="https://stitchshe.directoryup.com/photo-albums/handcrafted-temple-maggam-lotus-aari-collection?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank"
                                                        title="Handcrafted Temple Maggam &amp; Lotus Aari Collection">
                                                        Handcrafted Temple Maggam &amp; Lotus Aari Collection
                                                    </a>
                                                </h4>
                                                <p><a href="https://stitchshe.directoryup.com/login/fromadmin/b5787d0846d8ec8c1ad0a9732130b01b/photo-albums/editgroup/3117c0eab8ebbabf2c4cb26e99623842?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank">
                                                        <i class="bi bi-pencil"></i> Edit
                                                    </a>
                                                    <span class="text-separator">|</span>
                                                    <a href="https://stitchshe.directoryup.com/photo-albums/handcrafted-temple-maggam-lotus-aari-collection?bdt=VitpdFJGb3B5RldhcUVvSno3bjFzRTByU2JMeDBGU1JJSi9EZG1HTzU0SGdWM0tJdjFTT0xYYUFEcy9rSzB6S3d4dlhBdkFPSXZGZmNSNDg5bzQrTTBnZ2Ztb1dPdExKTXdFajJnWG02c1F2T3U1ZDkwVEpBY0RNYUo2T2JhYnJLNEZWbmtWbjdJeVh5ci9IbzExSFl6RlFDeHpwWWVsVzkzdFNxVVhxMWRwdkEzVDJlN0JibUNERGZ5TmNoZC9NTDVwTVBlOFdGL0Ewc1g4cWszYmUwUkg5RDN0ZGg1dEo4L1NkL05oR2sxdk91VWZOeDFvc1RIbnV0Q2dMQmhzQ0xNWUlyM1lTeUl1WUt2UFg1UmViSVZGMkdIUlIvbk5yaG5ZVGpaRi94dkJZclNYbm1XR2paaVNIdXpxQlE0TjM=|||bef5dab4ab8b35d05a14503e89c94af6a4494475fcc74e34decd5c203c800bbe&amp;st=da406c89c1b39b0be5cc58758be915a621b8c195c3ba6860799edd1d54464bcc"
                                                        target="_blank">
                                                        View Post
                                                        <small><i class="bi bi-box-arrow-up-right"></i></small>
                                                    </a>
                                                </p>
                                            </div>
                                            <div class="list-arrow">
                                                <span class="label-item label-success">1 Views</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="box-card grid-col-1" data-row-item="total-engagement-analytics">
                            <h2 class="fitted-title">
                                <span>
                                    <i class="bi bi-heart-pulse-fill"></i>
                                    <span>Visitor Activity</span>
                                    <span class="analytics-tooltip">
                                        <i class="fa fa-question-circle menuSelectHelp" data-placement="top"
                                            data-toggle="popover" data-trigger="hover" data-html="true"
                                            data-content="Top 10 ways visitors engage with members who have Profile Statistics enabled, based on all page views."
                                            aria-hidden="true" data-original-title="" title=""></i>
                                    </span>
                                </span>
                                <div class="action-links-container single-column-action-links"
                                    id="totalEngagementAnalyticsDropdown">Last Month <i class="bi bi-chevron-down"></i>
                                    <div class="action-links">
                                        <a href="javascript:;" data-range="1"
                                            data-target="totalEngagementAnalytics">Today</a>
                                        <a href="javascript:;" data-range="7"
                                            data-target="totalEngagementAnalytics">Last 7 Days</a>
                                        <a href="javascript:;" data-range="30" data-target="totalEngagementAnalytics"
                                            class="">Last 30 Days</a>
                                        <a href="javascript:;" data-range="22"
                                            data-target="totalEngagementAnalytics">This Month</a>
                                        <a href="javascript:;" data-range="30" data-target="totalEngagementAnalytics"
                                            class="active">Last Month</a>
                                        <a href="javascript:;" data-range="295"
                                            data-target="totalEngagementAnalytics">Year to Date</a>
                                    </div>
                                </div>
                            </h2>
                            <div class="pie-chart-container" id="totalEngagementAnalyticsContainer">
                                <div class="pie-chart-loading loading-state" id="totalEngagementChartLoading"
                                    style="display: none;">
                                    <i class="bi bi-arrow-clockwise"></i>
                                    <p>Loading data...</p>
                                </div>

                                <canvas id="totalEngagementChart" class="pie-chart-canvas" width="305" height="305"
                                    style="display: block; box-sizing: border-box; height: 305px; width: 305px;"></canvas>

                                <div class="quick-stats-wrapper" id="totalEngagementStats" style="">
                                    <div class="sub-stats responsive-compact-grid">
                                        <div class="sub-stat">
                                            <span class="sub-value" id="totalEngagementTypes">1</span>
                                            <span class="sub-label">Top Visitor Action</span>
                                        </div>
                                        <div class="sub-stat">
                                            <span class="sub-value" id="totalEngagementClicks">42</span>
                                            <span class="sub-label">Total Interactions</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div> <!-- Close Row: canViewMemberInsights -->

                    <!-- Row: canViewGrowthMetrics -->
                    <div class="dashboard-row dashboard-row-analytics mobile-stack" data-row="growthmetrics">
                        <div class="website-analytics-chart grid-col-2" data-row-item="website-analytics">
                            <div class="box-card analytics-chart-widget">
                                <h2 class="fitted-title" style="margin-bottom: 10px;">
                                    <div class="action-links-container single-column-action-links"
                                        id="analyticsTypeDropdown">
                                        Website Analytics <i class="bi bi-chevron-down"></i>
                                        <div class="action-links position-left">
                                            <a href="javascript:;" data-analytics-type="website"
                                                data-target="analyticsType" class="active">Website Analytics</a>
                                            <a href="javascript:;" data-analytics-type="financial"
                                                data-target="analyticsType">Financial Analytics</a>
                                        </div>
                                    </div>
                                    <div class="chart-controls">
                                        <div class="table-top-filter date-filter">
                                            <input class="dateRange dateRangeOutbox" onclick="loadDateRangePickerJs()"
                                                type="text" name="chartDateRange" value="2026-09-22 to 2026-10-22"
                                                placeholder="Filter By Date" id="chartDateRange"
                                                style="border: 1px solid #e6e6e6;">
                                            <div style="position: relative !important; height: 0px !important; width: 0px !important; float: left !important;"
                                                data-lastpass-icon-root=""></div>
                                        </div>
                                        <div class="action-links-container single-column-action-links"
                                            id="chartTypeDropdown">
                                            Weekly <i class="bi bi-chevron-down"></i>
                                            <div class="action-links">
                                                <a href="javascript:;" data-chart-type="daily"
                                                    data-target="chartType">Daily</a>
                                                <a href="javascript:;" data-chart-type="weekly" data-target="chartType"
                                                    class="active">Weekly</a>
                                                <a href="javascript:;" data-chart-type="monthly"
                                                    data-target="chartType">Monthly</a>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="clear clearfix"></div>
                                </h2>

                                <div class="chart-container">
                                    <div class="chart-loading loading-state" id="chartLoading" style="display: none;">
                                        <i class="bi bi-arrow-clockwise"></i>
                                        <p>Loading data...</p>
                                    </div>
                                    <canvas id="memberJoinChart" width="800" height="400"
                                        style="display: block; box-sizing: border-box; height: 400px; width: 800px;"></canvas>
                                </div>

                                <div class="chart-error error-state" id="chartError" style="display: none;">
                                    <i class="bi bi-exclamation-triangle"></i>
                                    <span>Error loading chart data. Please try again.</span>
                                </div>
                            </div> <!-- Close box-card analytics-chart-widget -->
                        </div> <!-- Close website-analytics-chart grid-col-2 -->

                        <div class="membership-summary-chart grid-col-1" data-row-item="membership-summary">
                            <div id="membership-pie-chart" class="box-card analytics-chart-widget">
                                <h2 class="fitted-title center text-center">
                                    <span>
                                        <i class="bi bi-award-fill"></i>
                                        Top Membership Plans
                                    </span>
                                    <a href="/admin/membershipLevels.php" class="sbuttonwiz white-bg btn-xs pull-right">
                                        View All
                                    </a>
                                </h2>

                                <div class="pie-chart-container">
                                    <div class="pie-chart-loading loading-state" id="pieChartLoading"
                                        style="display: none;">
                                        <i class="bi bi-arrow-clockwise"></i>
                                        <p>Loading plan data...</p>
                                    </div>
                                    <canvas id="membershipPieChart" class="pie-chart-canvas" width="242" height="242"
                                        style="display: block; box-sizing: border-box; height: 242px; width: 242px;"></canvas>
                                    <div class="quick-stats-wrapper">
                                        <div class="sub-stats responsive-compact-grid">
                                            <div class="sub-stat">
                                                <a href="/admin/membershipLevels.php">
                                                    <span class="sub-value" id="totalPlans">3</span>
                                                    <span class="sub-label">Top Plans</span>
                                                </a>
                                            </div>
                                            <div class="sub-stat">
                                                <a href="/admin/viewMembers.php">
                                                    <span class="sub-value" id="totalPlanMembers">8</span>
                                                    <span class="sub-label">Members</span>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="pie-chart-error error-state" id="pieChartError" style="display: none;">
                                    <i class="bi bi-exclamation-triangle"></i>
                                    <span>Error loading plan data.</span>
                                </div>
                            </div> <!-- Close box-card membership-pie-chart -->
                        </div> <!-- Close membership-summary-chart grid-col-1 -->

                    </div> <!-- Close Row: canViewGrowthMetrics -->

                    <!-- Row: canViewSiteResources -->
                    <div class="dashboard-row dashboard-row-resources mobile-stack" data-row="siteresources">
                        <div class="website-resources-chart dashboard-resources-main grid-col-2"
                            data-row-item="website-resources">
                            <div class="box-card">
                                <h2 class="fitted-title">
                                    <span>
                                        <i class="bi bi-activity"></i>
                                        My Website Resources
                                    </span>
                                    <div
                                        class="action-links-container single-column-action-links cleanup-tools-container">
                                        Cleanup Tools <i class="bi bi-chevron-down"></i>
                                        <div class="action-links cleanup-tools-dropdown">
                                            <a class="clean-unused-files-ei" href="#" target="_blank">
                                                Delete Unused Images
                                            </a>
                                            <a class="clean-unused-files-ei-old" href="#" target="_blank">
                                                Delete Temporary Files
                                            </a>
                                            <a class="clean-export-files-ei" href="#" target="_blank">
                                                Delete Old Export Files
                                            </a>
                                            <a class="clean-backup-files-ei" href="#" target="_blank">
                                                Delete Backup Files
                                            </a>
                                        </div>
                                    </div>
                                </h2>

                                <div class="box-card-alert">
                                    If resources are running high, contact us to help you optimize:
                                    <b>support@brilliantdirectories.com</b>
                                </div>
                                <ul class="progress-group mobile-stack">
                                    <li>
                                        <div class="progress-header">
                                            <label>
                                                <i class="bi bi-people"></i>
                                                Member Count
                                            </label>
                                        </div>
                                        <div class="progress-container progress-members"
                                            title="The amount of members that your database currently contains">
                                            <span class="progress-data">8 / 200,000</span>
                                            <span class="progress-bar"></span>
                                        </div>
                                        <div class="progress-actions">
                                            <a href="javascript:inAppPurchase(`member-boost`,`MjAwMDAw`,`8`);"
                                                class="increase-limit-badge  increase-limit-members">
                                                Increase Limit <i class="bi bi-plus-circle"></i>
                                            </a>
                                        </div>
                                    </li>

                                    <li>
                                        <div class="progress-header">
                                            <label>
                                                <i class="bi bi-hdd"></i>
                                                Available Storage </label>
                                        </div>
                                        <div class="progress-container progress-disk-space"
                                            title="The amount of storage your website requires to host images, members, content and other data">
                                            <span class="progress-data">
                                                0.17 / 20.0 GB – 0.83% Used
                                            </span>
                                            <span class="progress-bar "></span>
                                        </div>
                                        <div class="progress-actions">
                                            <a href="javascript:inAppPurchase(`storage-boost`,`MjAuMA==`,`0.17`);"
                                                class="increase-limit-badge increase-limit-disk-space">
                                                Increase Limit <i class="bi bi-plus-circle"></i>
                                            </a>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="progress-header">
                                            <label>
                                                <i class="bi bi-speedometer2"></i>
                                                October Bandwidth </label>
                                        </div>
                                        <div id="progress-bandwidth-div" class="progress-container progress-bandwidth"
                                            title="The amount of monthly data used to deliver content such as images to your website visitors">
                                            <span class="progress-data">
                                                1.47 / 20.0 GB – 7.35% Used
                                            </span>
                                            <span class="progress-bar "></span>
                                        </div>
                                        <div class="progress-actions">
                                            <a href="javascript:inAppPurchase(`bandwidth-boost`,`MjAuMA==`,`1.47`);"
                                                class="increase-limit-badge increase-limit-bandwidth">
                                                Increase Limit <i class="bi bi-plus-circle"></i>
                                            </a>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="progress-header">
                                            <label>
                                                <i class="bi bi-envelope"></i>
                                                <span id="increase_email_limit_text">Daily </span> Emails Sent
                                            </label>
                                        </div>
                                        <section id="sendgridusage">
                                            <div class="progress-container progress-email">
                                                <span class="progress-data">0 / 1,500 – 0% Used</span>
                                                <span class="progress-bar"></span>
                                            </div>

                                            <style>
                                                .progress-container.progress-email .progress-bar {
                                                    background: #4ec0be;
                                                    width: 0%;
                                                }
                                            </style>
                                        </section>
                                        <div class="progress-actions">
                                            <div id="increase_email_limit"><a
                                                    href="javascript:inAppPurchase(`email-boost`,`MSw1MDAgZW1haWxzIHBlciBkYXk=`,`0`);"
                                                    class="increase-limit-badge increase-limit-emails">
                                                    Increase Limit <i class="bi bi-plus-circle"></i></a></div>
                                            <a href="index.php?action=sendgrid_activity&amp;noheader=1"
                                                class="increase-limit-badge popup">
                                                View Last 30 Days
                                            </a>
                                        </div>
                                    </li>
                                    <li class="status-check">
                                        <div class="progress-header">
                                            <label>
                                                <i class="bi bi-geo-alt"></i>
                                                Google Maps API Status
                                            </label>
                                        </div>
                                        
                                        <div class="status-content status-success">
                                            <span id="mapApiLoading" style="display: none;">
                                                <i class="bi bi-arrow-clockwise loading-spinner"></i> Retrieving API
                                                Status
                                            </span>
                                            <div id="mapApiMessage" class="map-api-message" style="display: block;">
                                                <span class="bd-maps-status-ok"><i class="bi bi-check-circle-fill"></i>
                                                    Google Maps key is working</span></div>
                                        </div>
                                        
                                    </li>
                                    <li id="unblockresults" class="status-check">
                                        <div class="progress-header">
                                            <label>
                                                <i class="bi bi-shield-check"></i>
                                                Email Address Status
                                                <span class="email-address-display">lavanya24.in@gmail.com</span>
                                            </label>
                                        </div>
                                        <div class="status-content status-success">
                                            <i class="bi bi-shield-check"></i> Website Email is Working!
                                        </div>
                                    </li>
                                </ul>

                                
                                
                            </div>

                            <style>
                                .progress-container.progress-disk-space .progress-bar {
                                    background: #4ec0be;
                                    width: 0.83%;
                                }

                                .progress-container.progress-bandwidth .progress-bar {
                                    background: #4ec0be;
                                    width: 7.35%;
                                }

                                .progress-container.progress-members .progress-bar {
                                    background: #4ec0be;
                                    width: %;
                                }
                            </style>

                            <div class="unblock-email-modal" id="unblockEmail">
                                <h3 class="unblock-email-title">
                                    lavanya24.in@gmail.com </h3>
                                <input class="unblock-email-input" placeholder="Enter the website email" type="hidden"
                                    value="lavanya24.in@gmail.com" readonly="readonly" name="sendgridUnblockEmail">
                                <input class="unblock-email-button sbuttonwiz2" type="button"
                                    value="Continue to Unblock Email »" onclick="unblockEmail(0);">
                            </div>
                            
                        </div> <!-- Close website-resources-chart grid-col-2 -->

                        <div class="admin-sidebar-widgets dashboard-resources-sidebar grid-col-1"
                            data-row-item="support-help">
                            <div class="box-card support-links-card">
                                <h2 class="fitted-title">
                                    <span>
                                        <i class="bi bi-life-preserver"></i>
                                        Support &amp; Help </span>
                                </h2>

                                <div class="quick-links-container">
                                    <div class="install-updates-wrapper">
                                        <section class="ajax-widget-load" style="min-height: 145px; display: block;"
                                            id="data-widget-2285-477753" loaded="1">
                                            <style type="text/css">
                                                .disabled {
                                                    cursor: not-allowed;
                                                    filter: alpha(opacity=65);
                                                    -webkit-box-shadow: none;
                                                    box-shadow: none;
                                                    opacity: .65;
                                                }

                                                #loadingimg {
                                                    text-align: center;
                                                    margin-top: 18px;
                                                    padding-top: 0px;
                                                    display: none;
                                                }

                                                #loadingimg img {
                                                    position: relative;
                                                    top: 3px;
                                                }

                                                #link_list {
                                                    max-height: 250px;
                                                    padding: 10px;
                                                    overflow: auto;
                                                    display: none;
                                                    background: rgba(255, 255, 255, .75) !important;
                                                }

                                                #link_list li {
                                                    width: 100%;
                                                    margin-bottom: 10px;
                                                }

                                                .link_list li:last-child {
                                                    border: none;
                                                }

                                                .uptodate:before {
                                                    content: "\f058 ";
                                                    font-family: FontAwesome;
                                                    left: -6px;
                                                    position: relative;
                                                    top: 4px;
                                                    color: #4ec0be;
                                                    font-size: 24px;
                                                }
                                            </style>
                                            <style>
                                                div#map-bounds {
                                                    width: 100%;
                                                    height: 300px;
                                                    display: block;
                                                }

                                                .batchTitle {
                                                    margin-left: 100px;
                                                }

                                                .totalTitle,
                                                .batchTitle {
                                                    color: green;
                                                }
                                            </style>

                                            <div class="box-card"
                                                style="background: #fef8f0;border: none;box-shadow: 0 0 0 2px rgba(0,0,0,.1) inset;">
                                                <span class="pull-right"
                                                    style="font-size:10px;text-align: right;color:#33475b;line-height: 1.2em;">
                                                    <i style="font-size: 12px;vertical-align: sub;margin-right:2px;color: #4ec0be;"
                                                        class="fa fa-check-circle"></i>
                                                    <b>Last Checked</b><br>Oct 09, 2026 </span>
                                                <h2>
                                                    <i aria-hidden="true" class="bi bi-bell"></i>
                                                    INSTALL NEW UPDATES
                                                </h2>
                                                <button id="checkInstallerButton" class="sbuttonwiz2"
                                                    style="width:100%;font-size: 16px;line-height: 2em;">
                                                    <i class="fa fa-refresh fa-fw"></i> Check For Updates
                                                </button>
                                                <div id="loadingimg" style="color: #212b36;">
                                                    <i class="fa fa-spinner fa-pulse fa-fw"></i> Checking for
                                                    updates....
                                                </div>
                                                <ul class="link_list" id="link_list" style="background: #fff;">
                                                </ul>
                                            </div>



                                        </section>

                                    </div>
                                    <div class="link-option" data-link="support">
                                        <a href="https://support.brilliantdirectories.com/support/home" target="_blank"
                                            class="list-card-link link-reset">
                                            <div class="list-card">
                                                <div class="list-header">
                                                    <div class="list-icon icon-color-teal"><i
                                                            class="bi icon-inherit bi-lightbulb"></i></div>
                                                    <div class="list-info">
                                                        <h4>Support Documents</h4>
                                                        <p>Browse help articles and guides</p>
                                                    </div>
                                                    <div class="list-arrow">
                                                        <i class="bi bi-arrow-right"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </a>
                                    </div>

                                    <div class="link-option" data-link="ticket">
                                        <a href="https://ww2.managemydirectory.com/admin/websiteDashboard.php?view=tickets&amp;action=new"
                                            target="_blank" class="list-card-link link-reset">
                                            <div class="list-card">
                                                <div class="list-header">
                                                    <div class="list-icon icon-color-support-green"><i
                                                            class="bi icon-inherit bi-envelope"></i></div>
                                                    <div class="list-info">
                                                        <h4>Create Support Ticket</h4>
                                                        <p>Report a problem or ask a question</p>
                                                    </div>
                                                    <div class="list-arrow">
                                                        <i class="bi bi-arrow-right"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </a>
                                    </div>

                                    <div class="link-option" data-link="facebook">
                                        <a href="https://www.facebook.com/groups/BrilliantDirectories/" target="_blank"
                                            class="list-card-link link-reset">
                                            <div class="list-card">
                                                <div class="list-header">
                                                    <div class="list-icon icon-color-support-blue"><i
                                                            class="bi icon-inherit bi-facebook"></i></div>
                                                    <div class="list-info">
                                                        <h4>Join the Facebook Group</h4>
                                                        <p>Connect with the BD Community</p>
                                                    </div>
                                                    <div class="list-arrow">
                                                        <i class="bi bi-arrow-right"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </a>
                                    </div>

                                </div>

                            </div>
                        </div> <!-- Close admin-sidebar-widgets grid-col-1 -->
                    </div> <!-- Close Row: canViewSiteResources -->
                </div> <!-- Close charts-wrapper -->

                
                <div class="clear clearfix"></div>
            </div> <!-- Close Content Frame -->
            

            <!-- Bootstrap Tool tip -->
            <script>
                $(function () {
                    if ($.fn.popover) { $('[data-toggle="popover"]').popover(); }
                })
            </script>

            <div class="clear clearfix"></div>
        </div> <!-- Close the splash-content div -->


    </div>
    
    <div id="cboxOverlay" style="display: none;"></div>
    <div id="colorbox" class="" role="dialog" tabindex="-1" style="display: none;">
        <div id="cboxWrapper">
            <div>
                <div id="cboxTopLeft" style="float: left;"></div>
                <div id="cboxTopCenter" style="float: left;"></div>
                <div id="cboxTopRight" style="float: left;"></div>
            </div>
            <div style="clear: left;">
                <div id="cboxMiddleLeft" style="float: left;"></div>
                <div id="cboxContent" style="float: left;">
                    <div id="cboxTitle" style="float: left;"></div>
                    <div id="cboxCurrent" style="float: left;"></div><button type="button"
                        id="cboxPrevious"></button><button type="button" id="cboxNext"></button><button
                        id="cboxSlideshow"></button>
                    <div id="cboxLoadingOverlay" style="float: left;"></div>
                    <div id="cboxLoadingGraphic" style="float: left;"></div>
                </div>
                <div id="cboxMiddleRight" style="float: left;"></div>
            </div>
            <div style="clear: left;">
                <div id="cboxBottomLeft" style="float: left;"></div>
                <div id="cboxBottomCenter" style="float: left;"></div>
                <div id="cboxBottomRight" style="float: left;"></div>
            </div>
        </div>
        <div style="position: absolute; width: 9999px; visibility: hidden; display: none; max-width: none;"></div>
    </div>
    <div>
        <div class="sweet-overlay" tabindex="-1"></div>
        <div class="sweet-alert" tabindex="-1" data-bdx-buttons="">
            <div class="icon error"><span class="x-mark"><span class="line left"></span><span
                        class="line right"></span></span></div>
            <div class="icon warning"> <span class="body"></span> <span class="dot"></span> </div>
            <div class="icon info"></div>
            <div class="icon success"> <span class="line tip"></span> <span class="line long"></span>
                <div class="placeholder"></div>
                <div class="fix"></div>
            </div>
            <div class="icon custom"></div>
            <h2>Title</h2>
            <p>Text</p>
            <hr><button class="confirm">OK</button><button class="cancel">Cancel</button>
        </div>
    </div>
    <div class="bdx">
        <div x-data="{ get d() { return Alpine.store(`overlay`).dlg; } }" x-show.important="d.open"
            x-transition:leave.opacity.duration.90ms="" class="bd:fixed bd:inset-0 bd:confirm-layer"
            style="display: none !important;">
            <div class="bd:overlay"></div>
            <div id="bdx-confirm-panel" class="bd:dialog-alert" tabindex="-1" :aria-busy="d.loading || d.busy"
                @keydown.enter.self.prevent="!d.danger &amp;&amp; !d.loading &amp;&amp; $store.overlay.settle(true)"
                role="alertdialog" aria-modal="true" aria-labelledby="bdx-confirm-title"
                aria-describedby="bdx-confirm-body"><button type="button" id="bdx-confirm-close"
                    class="bd:btn bd:btn-ghost bd:btn-icon bd:dialog-alert-close" aria-label="Close" title="Close"
                    :hidden="!d.close" @click="$store.overlay.settle(false)" hidden="true"><i class="bi bi-x-lg"
                        aria-hidden="true"></i></button>
                <div class="bd:dialog-alert-icon bd:tone-brand" aria-hidden="true" :hidden="d.loading || !d.icon"
                    :class="{ error: `bd:tone-danger`, success: `bd:tone-success`, info: `bd:tone-info` }[d.icon] || ($store.overlay.dlg.icontone === `danger` ? `bd:tone-warning` : `bd:tone-brand`)">
                    <i class="bi bi-question-lg"
                        :class="{ error: `bi-x-lg`, success: `bi-check-lg`, info: `bi-info-lg`, question: `bi-question-lg` }[d.icon] || ($store.overlay.dlg.icontone === `danger` ? `bi-exclamation-lg` : ($store.overlay.dlg.cancel === `` ? `bi-info-lg` : `bi-question-lg`))"></i>
                </div>
                <div class="bd:dialog-alert-spin" :hidden="!d.loading || !!d.progress" hidden="true"><span
                        class="bd:spinner bd:spinner-xl" aria-hidden="true"></span></div><span id="bdx-confirm-title"
                    class="bd:dialog-alert-title" :hidden="d.title === ``" hidden="true"><span
                        class="bd:inline-flex bd:items-center bd:gap-2"><span
                            class="bd:spinner bd:spinner-sm bd:shrink-0" aria-hidden="true"
                            x-show.important="d.loading &amp;&amp; !!d.progress"
                            style="display: none !important;"></span><span x-text="d.title"></span></span></span><span
                    class="bd:dialog-alert-subject" :hidden="!d.subject" :data-lines="d.lines" x-text="d.subject"
                    :title="d.subject" hidden="true" data-lines="" title=""></span><span id="bdx-confirm-body"
                    class="bd:dialog-alert-body" :hidden="!d.body || !!d.html" hidden="true"><template
                        x-for="(line, i) in String(d.body).split('\n')" :key="i"><span
                            x-text="line"></span></template><span x-text="line"></span></span>
                <div class="bd:dialog-alert-body" :hidden="!d.html" x-html="d.html" hidden="true"></div><template
                    x-if="d.progress">
                    <div class="bd:progress bd:mt-3 bd:w-full bd:text-left">
                        <div class="bd:progress-head"><span class="bd:progress-label bd:min-w-0 bd:truncate"
                                x-text="d.progress.label || ``" :title="d.progress.label || ``"></span><span
                                class="bd:progress-value" x-text="d.progress.text || ``"></span></div>
                        <div class="bd:progress-track" role="progressbar" aria-valuemin="0"
                            :aria-valuemax="d.progress.max || 100" :aria-valuenow="d.progress.value || 0">
                            <div class="bd:progress-bar"
                                :style="`width: ` + Math.min(100, Math.round(100 * (d.progress.value || 0) / (d.progress.max || 100))) + `%`">
                            </div>
                        </div>
                    </div>
                </template><template x-if="d.input">
                    <div class="bd:field bd:mt-4 bd:text-left"><label for="bdx-confirm-input" class="bd:label"
                            :hidden="!d.input.label" x-text="d.input.label"></label><template
                            x-if="d.input.type === `textarea`"><textarea data-bdx-dirty-ignore="" id="bdx-confirm-input"
                                class="bd:input" :rows="d.input.rows || 4" x-model="d.value"
                                :placeholder="d.input.placeholder || ``" :aria-invalid="d.error ? `true` : null"
                                :disabled="d.busy"></textarea></template><template
                            x-if="d.input.type === `select`"><select data-bdx-dirty-ignore="" id="bdx-confirm-input"
                                class="bd:input bd:input-lg" x-model="d.value" :aria-invalid="d.error ? `true` : null"
                                :disabled="d.busy"><template x-for="o in d.input.options">
                                    <option :value="o.value" x-text="o.label" :selected="String(o.value) === d.value">
                                    </option>
                                </template></select></template><template
                            x-if="d.input.type !== `textarea` &amp;&amp; d.input.type !== `select`"><input
                                data-bdx-dirty-ignore="" id="bdx-confirm-input" class="bd:input bd:input-lg"
                                :type="d.input.type" x-model="d.value" :placeholder="d.input.placeholder || ``"
                                autocomplete="off" :aria-invalid="d.error ? `true` : null" :disabled="d.busy"
                                @keydown.enter.prevent="$store.overlay.settle(true)"></template><span
                            class="bd:help-error" role="alert" :hidden="!d.error" x-text="d.error"></span></div>
                </template><template x-if="d.match">
                    <div class="bd:dialog-match"><label for="bdx-confirm-match">Type <span x-text="d.match"></span> to
                            confirm</label><input data-bdx-dirty-ignore="" id="bdx-confirm-match" type="text"
                            class="bd:input bd:input-lg" inputmode="numeric" autocomplete="off" spellcheck="false"
                            :placeholder="d.match" x-model="d.typed"
                            @keydown.enter.prevent="$store.overlay.settle(true)"></div>
                </template>
                <div class="bd:dialog-alert-foot" :hidden="d.loading &amp;&amp; !d.stoppable"><button type="button"
                        id="bdx-confirm-cancel" class="bd:btn bd:btn-lg" :hidden="d.cancel === ``" :disabled="d.busy"
                        @click="$store.overlay.settle(false)" x-text="d.cancel">Cancel</button><button type="button"
                        id="bdx-confirm-deny" class="bd:btn bd:btn-lg bd:btn-danger"
                        :hidden="d.deny === `` || d.loading" :disabled="d.busy" @click="$store.overlay.settle(`deny`)"
                        x-text="d.deny" hidden="true"></button><button type="button" id="bdx-confirm-ok"
                        class="bd:btn bd:btn-lg bd:btn-primary" :hidden="d.loading"
                        :class="d.danger ? `bd:btn-danger-solid` : `bd:btn-primary`" :aria-busy="d.busy ? `true` : null"
                        :disabled="d.busy || (d.match !== `` &amp;&amp; d.typed.trim() !== d.match)"
                        @click="$store.overlay.settle(true)" x-text="d.confirm">Confirm</button></div>
                <div class="bd:dialog-alert-timer" :hidden="!d.timer" aria-hidden="true" hidden="true"><template
                        x-if="d.open &amp;&amp; d.timer"><span
                            :style="`--bd-timer: ` + d.timer + `ms`"></span></template></div>
            </div>
        </div>
    </div>
    <div class="bdx bdx-toasts">
        <div x-data=""><template x-for="pos in $store.toast.positions" :key="pos">
                <div class="bd:toast-stack" :data-position="pos"
                    x-show.important="$store.toast.items.some(function (i) { return i.position === pos; })"><template
                        x-for="t in $store.toast.items.filter(function (i) { return i.position === pos; })" :key="t.id">
                        <div class="bd:toast" :class="$store.toast.toneClass(t.tone)"
                            :role="t.tone === `danger` ? `alert` : `status`"
                            :aria-live="t.tone === `danger` ? `assertive` : `polite`" aria-atomic="true"
                            @mouseenter="$store.toast.pause(t.id)" @mouseleave="$store.toast.resume(t.id)"
                            @focusin="$store.toast.pause(t.id)" @focusout="$store.toast.resume(t.id)"><i
                                class="bi bd:toast-icon" :class="$store.toast.icon(t.tone)" aria-hidden="true"></i>
                            <div class="bd:toast-body"><template x-if="t.title"><span class="bd:toast-title"
                                        x-text="t.title"></span></template><span class="bd:toast-msg"
                                    x-text="t.message"></span></div><button type="button" class="bd:btn bd:btn-xs"
                                x-show.important="t.action" x-text="t.action ? t.action.label : ``"
                                @click="$store.toast.act(t.id)"></button><button type="button" class="bd:toast-close"
                                aria-label="Dismiss" title="Dismiss" @click="$store.toast.dismiss(t.id, false)"><i
                                    class="bi bi-x-lg" aria-hidden="true"></i></button>
                        </div>
                    </template></div>
            </template>
            <div class="bd:toast-stack" :data-position="pos"
                x-show.important="$store.toast.items.some(function (i) { return i.position === pos; })"
                data-position="top-left" style="display: none !important;"><template
                    x-for="t in $store.toast.items.filter(function (i) { return i.position === pos; })" :key="t.id">
                    <div class="bd:toast" :class="$store.toast.toneClass(t.tone)"
                        :role="t.tone === `danger` ? `alert` : `status`"
                        :aria-live="t.tone === `danger` ? `assertive` : `polite`" aria-atomic="true"
                        @mouseenter="$store.toast.pause(t.id)" @mouseleave="$store.toast.resume(t.id)"
                        @focusin="$store.toast.pause(t.id)" @focusout="$store.toast.resume(t.id)"><i
                            class="bi bd:toast-icon" :class="$store.toast.icon(t.tone)" aria-hidden="true"></i>
                        <div class="bd:toast-body"><template x-if="t.title"><span class="bd:toast-title"
                                    x-text="t.title"></span></template><span class="bd:toast-msg"
                                x-text="t.message"></span></div><button type="button" class="bd:btn bd:btn-xs"
                            x-show.important="t.action" x-text="t.action ? t.action.label : ``"
                            @click="$store.toast.act(t.id)"></button><button type="button" class="bd:toast-close"
                            aria-label="Dismiss" title="Dismiss" @click="$store.toast.dismiss(t.id, false)"><i
                                class="bi bi-x-lg" aria-hidden="true"></i></button>
                    </div>
                </template></div>
            <div class="bd:toast-stack" :data-position="pos"
                x-show.important="$store.toast.items.some(function (i) { return i.position === pos; })"
                data-position="top-center" style="display: none !important;"><template
                    x-for="t in $store.toast.items.filter(function (i) { return i.position === pos; })" :key="t.id">
                    <div class="bd:toast" :class="$store.toast.toneClass(t.tone)"
                        :role="t.tone === `danger` ? `alert` : `status`"
                        :aria-live="t.tone === `danger` ? `assertive` : `polite`" aria-atomic="true"
                        @mouseenter="$store.toast.pause(t.id)" @mouseleave="$store.toast.resume(t.id)"
                        @focusin="$store.toast.pause(t.id)" @focusout="$store.toast.resume(t.id)"><i
                            class="bi bd:toast-icon" :class="$store.toast.icon(t.tone)" aria-hidden="true"></i>
                        <div class="bd:toast-body"><template x-if="t.title"><span class="bd:toast-title"
                                    x-text="t.title"></span></template><span class="bd:toast-msg"
                                x-text="t.message"></span></div><button type="button" class="bd:btn bd:btn-xs"
                            x-show.important="t.action" x-text="t.action ? t.action.label : ``"
                            @click="$store.toast.act(t.id)"></button><button type="button" class="bd:toast-close"
                            aria-label="Dismiss" title="Dismiss" @click="$store.toast.dismiss(t.id, false)"><i
                                class="bi bi-x-lg" aria-hidden="true"></i></button>
                    </div>
                </template></div>
            <div class="bd:toast-stack" :data-position="pos"
                x-show.important="$store.toast.items.some(function (i) { return i.position === pos; })"
                data-position="top-right" style="display: none !important;"><template
                    x-for="t in $store.toast.items.filter(function (i) { return i.position === pos; })" :key="t.id">
                    <div class="bd:toast" :class="$store.toast.toneClass(t.tone)"
                        :role="t.tone === `danger` ? `alert` : `status`"
                        :aria-live="t.tone === `danger` ? `assertive` : `polite`" aria-atomic="true"
                        @mouseenter="$store.toast.pause(t.id)" @mouseleave="$store.toast.resume(t.id)"
                        @focusin="$store.toast.pause(t.id)" @focusout="$store.toast.resume(t.id)"><i
                            class="bi bd:toast-icon" :class="$store.toast.icon(t.tone)" aria-hidden="true"></i>
                        <div class="bd:toast-body"><template x-if="t.title"><span class="bd:toast-title"
                                    x-text="t.title"></span></template><span class="bd:toast-msg"
                                x-text="t.message"></span></div><button type="button" class="bd:btn bd:btn-xs"
                            x-show.important="t.action" x-text="t.action ? t.action.label : ``"
                            @click="$store.toast.act(t.id)"></button><button type="button" class="bd:toast-close"
                            aria-label="Dismiss" title="Dismiss" @click="$store.toast.dismiss(t.id, false)"><i
                                class="bi bi-x-lg" aria-hidden="true"></i></button>
                    </div>
                </template></div>
            <div class="bd:toast-stack" :data-position="pos"
                x-show.important="$store.toast.items.some(function (i) { return i.position === pos; })"
                data-position="bottom-left" style="display: none !important;"><template
                    x-for="t in $store.toast.items.filter(function (i) { return i.position === pos; })" :key="t.id">
                    <div class="bd:toast" :class="$store.toast.toneClass(t.tone)"
                        :role="t.tone === `danger` ? `alert` : `status`"
                        :aria-live="t.tone === `danger` ? `assertive` : `polite`" aria-atomic="true"
                        @mouseenter="$store.toast.pause(t.id)" @mouseleave="$store.toast.resume(t.id)"
                        @focusin="$store.toast.pause(t.id)" @focusout="$store.toast.resume(t.id)"><i
                            class="bi bd:toast-icon" :class="$store.toast.icon(t.tone)" aria-hidden="true"></i>
                        <div class="bd:toast-body"><template x-if="t.title"><span class="bd:toast-title"
                                    x-text="t.title"></span></template><span class="bd:toast-msg"
                                x-text="t.message"></span></div><button type="button" class="bd:btn bd:btn-xs"
                            x-show.important="t.action" x-text="t.action ? t.action.label : ``"
                            @click="$store.toast.act(t.id)"></button><button type="button" class="bd:toast-close"
                            aria-label="Dismiss" title="Dismiss" @click="$store.toast.dismiss(t.id, false)"><i
                                class="bi bi-x-lg" aria-hidden="true"></i></button>
                    </div>
                </template></div>
            <div class="bd:toast-stack" :data-position="pos"
                x-show.important="$store.toast.items.some(function (i) { return i.position === pos; })"
                data-position="bottom-center" style="display: none !important;"><template
                    x-for="t in $store.toast.items.filter(function (i) { return i.position === pos; })" :key="t.id">
                    <div class="bd:toast" :class="$store.toast.toneClass(t.tone)"
                        :role="t.tone === `danger` ? `alert` : `status`"
                        :aria-live="t.tone === `danger` ? `assertive` : `polite`" aria-atomic="true"
                        @mouseenter="$store.toast.pause(t.id)" @mouseleave="$store.toast.resume(t.id)"
                        @focusin="$store.toast.pause(t.id)" @focusout="$store.toast.resume(t.id)"><i
                            class="bi bd:toast-icon" :class="$store.toast.icon(t.tone)" aria-hidden="true"></i>
                        <div class="bd:toast-body"><template x-if="t.title"><span class="bd:toast-title"
                                    x-text="t.title"></span></template><span class="bd:toast-msg"
                                x-text="t.message"></span></div><button type="button" class="bd:btn bd:btn-xs"
                            x-show.important="t.action" x-text="t.action ? t.action.label : ``"
                            @click="$store.toast.act(t.id)"></button><button type="button" class="bd:toast-close"
                            aria-label="Dismiss" title="Dismiss" @click="$store.toast.dismiss(t.id, false)"><i
                                class="bi bi-x-lg" aria-hidden="true"></i></button>
                    </div>
                </template></div>
            <div class="bd:toast-stack" :data-position="pos"
                x-show.important="$store.toast.items.some(function (i) { return i.position === pos; })"
                data-position="bottom-right" style="display: none !important;"><template
                    x-for="t in $store.toast.items.filter(function (i) { return i.position === pos; })" :key="t.id">
                    <div class="bd:toast" :class="$store.toast.toneClass(t.tone)"
                        :role="t.tone === `danger` ? `alert` : `status`"
                        :aria-live="t.tone === `danger` ? `assertive` : `polite`" aria-atomic="true"
                        @mouseenter="$store.toast.pause(t.id)" @mouseleave="$store.toast.resume(t.id)"
                        @focusin="$store.toast.pause(t.id)" @focusout="$store.toast.resume(t.id)"><i
                            class="bi bd:toast-icon" :class="$store.toast.icon(t.tone)" aria-hidden="true"></i>
                        <div class="bd:toast-body"><template x-if="t.title"><span class="bd:toast-title"
                                    x-text="t.title"></span></template><span class="bd:toast-msg"
                                x-text="t.message"></span></div><button type="button" class="bd:btn bd:btn-xs"
                            x-show.important="t.action" x-text="t.action ? t.action.label : ``"
                            @click="$store.toast.act(t.id)"></button><button type="button" class="bd:toast-close"
                            aria-label="Dismiss" title="Dismiss" @click="$store.toast.dismiss(t.id, false)"><i
                                class="bi bi-x-lg" aria-hidden="true"></i></button>
                    </div>
                </template></div>
        </div>
    </div>
    <div class="bdx"><span class="bd:sr-only" role="status" x-data="" x-text="$store.dirty.status"></span>
        <div class="bd:context-bar" x-data="" x-show.important="$store.dirty.open" :data-dock="$store.dirty.dock"
            role="region" aria-label="Unsaved changes" data-dock="page" style="display: none !important;"><span
                class="bd:save-bar-text" :data-state="$store.dirty.saved ? `saved` : null"
                x-text="$store.dirty.text">Unsaved changes</span>
            <div class="bd:save-bar-actions"><button type="button" class="bd:btn" x-show.important="!$store.dirty.saved"
                    :disabled="$store.dirty.busy" @click="$store.dirty.discard()">Discard</button><button type="button"
                    class="bd:btn bd:btn-primary" :data-state="$store.dirty.saved ? `saved` : null"
                    :aria-busy="$store.dirty.busy ? `true` : null" @click="$store.dirty.save()"><i
                        class="bi bi-check-lg" aria-hidden="true" x-show.important="$store.dirty.saved"
                        style="display: none !important;"></i><span
                        x-text="$store.dirty.saved ? `Saved` : `Save`">Save</span></button></div>
        </div>
    </div>
    <style>
        #chatbase-bubble-button,
        #chatbase-bubble-button * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        @keyframes chatbase-bubble-entrance {
            from {
                opacity: 0;
                transform: scale(0.94);
            }

            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        #chatbase-bubble-button {
            animation: chatbase-bubble-entrance 180ms cubic-bezier(0.215, 0.61, 0.355, 1);
        }

        @media (prefers-reduced-motion: reduce) {
            #chatbase-bubble-button {
                animation: none;
            }
        }

        html.__cb_widget_active,
        html.__cb_widget_active body {
            position: fixed !important;
            top: 0;
            left: 0;
            overscroll-behavior: none;
            width: 0 !important;
            height: 0 !important;
            margin: 0 !important;
            overflow: hidden !important;
            overflow-y: hidden !important;
            overflow-x: hidden !important;
            transform: none !important;
        }

        #chatbase-bubble-window {
            border: 1px solid #F4F4F5;
            box-shadow: 0px 260px 73px 0px rgba(0, 0, 0, 0.00), 0px 166px 67px 0px rgba(0, 0, 0, 0.01), 0px 94px 56px 0px rgba(0, 0, 0, 0.02), 0px 42px 42px 0px rgba(0, 0, 0, 0.03), 0px 10px 23px 0px rgba(0, 0, 0, 0.04);
        }
    </style>
    <iframe allow="microphone" referrerpolicy="no-referrer-when-downgrade" title="BD Helpbot"
            style="height: 100%; width: 100%; border-width: medium; border-style: none; border-color: currentcolor; border-image: initial; display: flex; visibility: hidden; position: absolute;"></iframe>
    </div>

    <!-- My Account Dropdown Pixel-Perfect Styles & Script (Matching Image 3) -->
    <style>
        #adminMyAccountWrapper {
            position: relative !important;
        }
        .my-account-dropdown-panel {
            position: absolute !important;
            top: calc(100% + 8px) !important;
            right: 0 !important;
            width: 260px !important;
            background: #ffffff !important;
            border-radius: 8px !important;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.12), 0 8px 10px -6px rgba(0, 0, 0, 0.08), 0 0 0 1px rgba(0, 0, 0, 0.06) !important;
            border: 1px solid #e5e7eb !important;
            z-index: 99999 !important;
            padding: 6px 0 !important;
            text-align: left !important;
            box-sizing: border-box !important;
        }
        .my-account-dropdown-panel .bd\:shell-account-head {
            display: flex !important;
            align-items: center !important;
            gap: 12px !important;
            padding: 10px 18px 8px 18px !important;
            background: transparent !important;
        }
        .my-account-dropdown-panel .bd\:shell-account-head i {
            font-size: 22px !important;
            color: #9ca3af !important;
            flex-shrink: 0 !important;
        }
        .my-account-dropdown-panel .bd\:shell-account-head span {
            display: flex !important;
            flex-direction: column !important;
            overflow: hidden !important;
        }
        .my-account-dropdown-panel .bd\:shell-account-head small {
            font-size: 11.5px !important;
            color: #6b7280 !important;
            font-weight: 500 !important;
            line-height: 1.2 !important;
        }
        .my-account-dropdown-panel .bd\:shell-account-head strong {
            font-size: 13.5px !important;
            font-weight: 700 !important;
            color: #111827 !important;
            line-height: 1.3 !important;
            margin-top: 1px !important;
            word-break: break-all !important;
        }
        .my-account-dropdown-panel .bd\:menu-sep {
            height: 1px !important;
            background-color: #e5e7eb !important;
            margin: 5px 0 !important;
            border: none !important;
        }
        .my-account-dropdown-panel .bd\:menu-item {
            display: flex !important;
            align-items: center !important;
            gap: 12px !important;
            padding: 8px 18px !important;
            color: #374151 !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            text-decoration: none !important;
            transition: background-color 0.12s ease, color 0.12s ease !important;
            cursor: pointer !important;
            background: transparent !important;
            border: none !important;
        }
        .my-account-dropdown-panel .bd\:menu-item:hover {
            background-color: #f3f4f6 !important;
            color: #111827 !important;
            text-decoration: none !important;
        }
        .my-account-dropdown-panel .bd\:menu-item i {
            font-size: 15px !important;
            color: #6b7280 !important;
            width: 18px !important;
            text-align: center !important;
            flex-shrink: 0 !important;
        }
        .my-account-dropdown-panel .bd\:menu-item span {
            color: inherit !important;
            font-size: 13px !important;
        }
    </style>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var btn = document.getElementById('adminMyAccountBtn');
        var menu = document.getElementById('adminMyAccountDropdown');
        var wrapper = document.getElementById('adminMyAccountWrapper');

        if (btn && menu) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var isHidden = (menu.style.display === 'none' || menu.style.display === '');
                menu.style.display = isHidden ? 'block' : 'none';
                btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
            });

            document.addEventListener('click', function(e) {
                if (wrapper && !wrapper.contains(e.target)) {
                    menu.style.display = 'none';
                    btn.setAttribute('aria-expanded', 'false');
                }
            });
        }
    });
    </script>
</body>

</html>