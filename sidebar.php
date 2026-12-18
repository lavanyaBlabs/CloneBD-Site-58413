<?php
/**
 * Brilliant Directories Admin Sidebar Component
 * StitchShe Administration Console (#58413)
 * 
 * Works both as an included component:
 *   <?php include __DIR__ . '/sidebar.php'; ?>
 * and as a standalone preview page:
 *   http://localhost/CloneBD-Site-58413/sidebar.php
 */

$is_direct_access = (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? ''));
$current_page = basename($_SERVER['PHP_SELF'] ?? '');
?>
<?php if ($is_direct_access): ?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sidebar Preview - StitchShe Administration Console</title>
<?php endif; ?>

<!-- ==========================================================================
     Essential Fonts & Icons (Loaded safely with CORS-friendly CDNs)
     ========================================================================== -->
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<script src="https://www.optimizecdn.com/admin/jquery.min.js"></script>

<!-- ==========================================================================
     Complete Self-Contained Sidebar CSS (Base Sidebar + Flyout Dropdowns)
     ========================================================================== -->
<style id="bd-sidebar-standalone-styles">
    /* Base Reset for Sidebar Elements */
    .main_sidemenu,
    .main_sidemenu * {
        box-sizing: border-box !important;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif !important;
    }

    /* Fixed Left Sidebar Container (overflow: visible is REQUIRED for flyout submenus to extend outside) */
    .main_sidemenu.bd\:shell-side,
    .main_sidemenu {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        bottom: 0 !important;
        width: 200px !important;
        background: #1b1c1e !important; /* BD Dark Charcoal Background */
        color: #c5d0dc !important;
        overflow: visible !important; /* MUST BE VISIBLE so flyouts are not clipped! */
        z-index: 9999 !important;
        transition: width 0.2s ease, transform 0.2s ease !important;
        border-right: none !important;
        box-shadow: 2px 0 8px rgba(0, 0, 0, 0.25) !important;
    }

    /* If page has the Brilliant Directories Top Bar, offset top by 40px */
    .top_menu ~ .main_sidemenu,
    .top_menu + .main_sidemenu,
    body:has(.top_menu) .main_sidemenu {
        top: 40px !important;
    }

    /* Open & Collapsed states */
    .main_sidemenu:not(.open) {
        width: 55px !important;
    }
    .main_sidemenu.open {
        width: 200px !important;
    }

    .main_sidemenu ul {
        list-style: none !important;
        margin: 0 !important;
        padding: 0 !important;
        overflow: visible !important;
    }

    /* Website Brand Logo Card */
    .main_sidemenu li.website-details {
        padding: 12px 14px 14px 14px !important;
        background: transparent !important;
        border: none !important;
        text-align: left !important;
        list-style: none !important;
        display: block !important;
    }

    .main_sidemenu li.website-details .the-brand-image.the-logo-image,
    .main_sidemenu li.website-details img {
        background: #ffffff !important;
        border-radius: 4px !important;
        padding: 4px 8px !important;
        margin: 0 !important;
        display: inline-block !important;
        width: 140px !important;
        max-width: 140px !important;
        height: 36px !important;
        max-height: 36px !important;
        object-fit: contain !important;
        box-shadow: none !important;
        border: none !important;
    }

    /* Collapsed mode logo sizing */
    .main_sidemenu:not(.open) li.website-details {
        padding: 8px 6px !important;
    }
    .main_sidemenu:not(.open) li.website-details img {
        width: 42px !important;
        max-width: 42px !important;
        padding: 2px !important;
    }

    /* Never display raw website details dropdown */
    .main_sidemenu li.website-details ul,
    .main_sidemenu li.website-details:hover ul,
    .main_sidemenu li.website-details.hover-active ul {
        display: none !important;
        visibility: hidden !important;
    }

    /* Sidebar Menu Items */
    .main_sidemenu > ul > li:not(.website-details) {
        border: none !important;
        position: relative !important;
        margin: 0 !important;
        padding: 0 !important;
        list-style: none !important;
        display: block !important;
        overflow: visible !important;
    }

    .main_sidemenu > ul > li:not(.website-details) > a {
        display: flex !important;
        align-items: center !important;
        height: 38px !important;
        min-height: 38px !important;
        padding: 0 14px !important;
        color: #e5e7eb !important; /* Crisp soft light text */
        text-decoration: none !important;
        font-size: 14px !important;
        font-weight: 600 !important;
        letter-spacing: 0.01em !important;
        transition: background 0.15s ease, color 0.15s ease !important;
        box-sizing: border-box !important;
    }

    .main_sidemenu > ul > li:not(.website-details) > a:hover,
    .main_sidemenu > ul > li:not(.website-details).open > a,
    .main_sidemenu > ul > li:not(.website-details).active > a,
    .main_sidemenu > ul > li:not(.website-details).hover-active > a {
        background: #28292b !important;
        color: #ffffff !important;
    }

    /* Item Icons */
    .main_sidemenu > ul > li:not(.website-details) > a i {
        font-size: 17px !important;
        width: 22px !important;
        text-align: center !important;
        flex-shrink: 0 !important;
        color: #94a3b8 !important; /* Soft slate icon */
        margin-right: 12px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        transition: color 0.15s ease !important;
    }

    .main_sidemenu > ul > li:not(.website-details) > a:hover i,
    .main_sidemenu > ul > li:not(.website-details).open > a i,
    .main_sidemenu > ul > li:not(.website-details).active > a i,
    .main_sidemenu > ul > li:not(.website-details).hover-active > a i {
        color: #ffffff !important;
    }

    /* ==========================================================================
       Right Chevron Angle Arrow Icon (>)
       ========================================================================== */
    .main_sidemenu .toggle {
        position: absolute !important;
        right: 14px !important;
        top: 50% !important;
        transform: translateY(-50%) !important;
        color: #94a3b8 !important;
        font-size: 13px !important;
        cursor: pointer !important;
        transition: transform 0.2s ease, color 0.15s ease !important;
        line-height: 1 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 16px !important;
        height: 16px !important;
        font-style: normal !important;
        z-index: 2 !important;
    }

    .main_sidemenu > ul > li:not(.website-details):hover > .toggle,
    .main_sidemenu > ul > li:not(.website-details).hover-active > .toggle {
        color: #ffffff !important;
    }

    /* When submenu is opened / expanded, chevron rotates 90deg to point down (v) */
    .main_sidemenu > ul > li.open > .toggle {
        transform: translateY(-50%) rotate(90deg) !important;
        color: #38bdf8 !important;
    }

    /* Arrow Glyph: Uses Bootstrap Icons bi-chevron-right (\F285) */
    .main_sidemenu .toggle::before {
        content: "\F285" !important;
        font-family: "bootstrap-icons" !important;
        font-style: normal !important;
        font-weight: 900 !important;
        font-size: 13px !important;
        line-height: 1 !important;
        display: inline-block !important;
    }

    /* Always show toggle chevron arrow for all menu items with submenus */
    .main_sidemenu > ul > li > .toggle {
        display: inline-flex !important;
    }

    /* If parent row has a badge, keep space before arrow */
    .main_sidemenu > ul > li > a .badge {
        margin-left: auto !important;
        margin-right: 18px !important;
    }

    /* Counter Badge in parent row (e.g. Leads [2], Reviews [1], Inbox [16]) */
    .badge.bd\:shell-count,
    .main_sidemenu .badge {
        background-color: #df9543 !important; /* BD Golden amber */
        color: #000000 !important;
        padding: 2px 7px !important;
        border-radius: 10px !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        line-height: 1 !important;
        box-shadow: none !important;
        border: none !important;
        display: inline-block !important;
        margin-left: auto !important;
    }

    /* ==========================================================================
       Sidebar Submenus (Flyout Dropdown on Hover)
       ========================================================================== */
    .main_sidemenu > ul > li:not(.website-details) > ul {
        display: none !important;
        position: absolute !important;
        left: 100% !important;
        top: 0 !important;
        min-width: 205px !important;
        width: max-content !important;
        max-width: 260px !important;
        background: #28292b !important; /* Dark charcoal matching BD reference */
        border-radius: 8px !important;
        border: 1px solid rgba(255, 255, 255, 0.08) !important;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5), 0 3px 8px rgba(0, 0, 0, 0.3) !important;
        padding: 7px 0 !important;
        margin: 0 !important;
        list-style: none !important;
        z-index: 100000 !important;
        pointer-events: auto !important;
    }

    /* Invisible hover bridge to prevent cursor gap drop */
    .main_sidemenu > ul > li:not(.website-details) > ul::before {
        content: '' !important;
        position: absolute !important;
        top: -10px !important;
        bottom: -10px !important;
        left: -30px !important;
        width: 35px !important;
        background: transparent !important;
        pointer-events: auto !important;
    }

    /* Trigger flyout on hover or active class */
    .main_sidemenu > ul > li:not(.website-details):not(.toggle_button):hover > ul,
    .main_sidemenu > ul > li:not(.website-details):not(.toggle_button).hover-active > ul,
    .main_sidemenu > ul > li:not(.website-details):not(.toggle_button).open > ul {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
        pointer-events: auto !important;
        animation: bdFlyoutFadeIn 0.12s ease-out !important;
    }

    /* Explicitly closed My Content submenu stays hidden even while hovered */
    .main_sidemenu > ul > li:not(.website-details):not(.toggle_button).manual-closed > ul,
    .main_sidemenu > ul > li:not(.website-details):not(.toggle_button).manual-closed:hover > ul,
    .main_sidemenu > ul > li:not(.website-details):not(.toggle_button).manual-closed.hover-active > ul {
        display: none !important;
        visibility: hidden !important;
        opacity: 0 !important;
        pointer-events: none !important;
    }

    /* Keep My Content arrow above the submenu hover bridge when open */
    .main_sidemenu > ul > li > #content_m {
        z-index: 100001 !important;
    }
    .main_sidemenu > ul > li > #content_m + ul::before {
        left: -6px !important;
        width: 10px !important;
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
        padding: 7px 16px !important;
        color: #b6b9bf !important;
        text-decoration: none !important;
        font-size: 13px !important;
        font-weight: 500 !important;
        line-height: 1.4 !important;
        white-space: nowrap !important;
        transition: background 0.12s ease, color 0.12s ease !important;
        background: transparent !important;
        border: none !important;
        cursor: pointer !important;
    }

    .main_sidemenu > ul > li > ul > li > a i.fa,
    .main_sidemenu > ul > li > ul > li > a i.bi {
        font-size: 13px !important;
        width: 16px !important;
        text-align: center !important;
        margin-right: 4px !important;
        flex-shrink: 0 !important;
        color: #9aa0a6 !important;
        display: inline-block !important;
    }

    .main_sidemenu > ul > li > ul > li > a:hover {
        color: #ffffff !important;
        background: #34363a !important;
    }

    .main_sidemenu > ul > li > ul > li > a:hover i.fa,
    .main_sidemenu > ul > li > ul > li > a:hover i.bi {
        color: #ffffff !important;
    }

    /* Active Submenu Item (Widget Manager, Form Manager, etc.) */
    .main_sidemenu > ul > li > ul > li.active > a {
        color: #ffffff !important;
        background: #0e4d46 !important; /* BD Dark Teal Active State */
        font-weight: 600 !important;
    }
    .main_sidemenu > ul > li > ul > li.active > a i.fa,
    .main_sidemenu > ul > li > ul > li.active > a i.bi {
        color: #ffffff !important;
    }

    /* Star Badge (Business Data) */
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
        background-color: #63b39f !important; /* Soft teal */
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

    /* Bottom Collapse Button */
    .main_sidemenu .toggle_button {
        margin-top: 4px !important;
        border: none !important;
    }

    .main_sidemenu .toggle_button a {
        display: flex !important;
        align-items: center !important;
        height: 38px !important;
        min-height: 38px !important;
        padding: 0 14px !important;
        color: #e5e7eb !important;
        text-decoration: none !important;
        font-size: 14px !important;
        font-weight: 600 !important;
        cursor: pointer !important;
        transition: background 0.15s ease, color 0.15s ease !important;
    }

    .main_sidemenu .toggle_button a:hover {
        color: #ffffff !important;
        background: #252629 !important;
    }

    .main_sidemenu .toggle_button a i {
        font-size: 17px !important;
        width: 22px !important;
        text-align: center !important;
        flex-shrink: 0 !important;
        color: #94a3b8 !important;
        margin-right: 12px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    .main_sidemenu .toggle_button a:hover i {
        color: #ffffff !important;
    }

    /* Collapsed Mode Hide Text */
    .main_sidemenu:not(.open) > ul > li:not(.website-details) > a span,
    .main_sidemenu:not(.open) .toggle,
    .main_sidemenu:not(.open) .badge {
        display: none !important;
    }

    /* Scrollup Button */
    .bd\:shell-scrollup,
    .scrollup {
        position: fixed;
        bottom: 25px;
        right: 25px;
        display: none;
        width: 36px;
        height: 36px;
        background: #334155;
        color: #ffffff;
        border-radius: 50%;
        text-align: center;
        line-height: 36px;
        font-size: 14px;
        z-index: 999;
        text-decoration: none;
    }
    .scrollup:hover {
        background: #1e293b;
        color: #ffffff;
    }

    <?php if ($is_direct_access): ?>
    body {
        margin: 0;
        padding: 0;
        background: #f1f5f9;
    }
    <?php endif; ?>
</style>

<!-- ==========================================================================
     Sidebar HTML Markup
     ========================================================================== -->
<div class="main_sidemenu bdx bd:shell-side open" data-shell-side="" role="navigation" aria-label="Admin menu">
    <ul>
        <!-- Website Brand Logo Card -->
        <li class="closed website-details">
            <img class="the-brand-image the-logo-image"
                src="https://stitchshe.directoryup.com/images/logo-1790645318-9085.png" alt="StitchShe">
            <ul>
                <li class="the-website-name">StitchShe</li>
                <li>Website Status <span class="bd:chip bd:chip-dot bd:tone-success">Active</span></li>
                <li class="website-id">Website ID <span>#58413</span></li>
                <li>Website Plan <span>Lifetime Plan</span></li>
                <li>URL <span title="stitchshe.directoryup.com">stitchshe.directoryup.com</span></li>
            </ul>
        </li>

        <!-- 1. Dashboard -->
        <li class="closed <?= in_array($current_page, ['index.php', 'dashboard.php']) ? 'active' : '' ?>">
            <a href="dashboard.php">
                <i class="bi bi-house fa-fw"></i>
                <span>Dashboard</span>
            </a>
            <i class="bi bi-chevron-right toggle" id="dashboard_m" role="button" tabindex="0"
                aria-label="Show Dashboard links" aria-expanded="false"></i>
            <ul>
                <li><a href="dashboard.php">Go To Dashboard</a></li>
                <li><a href="/admin/addonStatus.php">Manage Add-Ons</a></li>
                <li><a href="/admin/websiteActivity.php">Activity Tracker</a></li>
                <li><a href="http://localhost/CloneBD-Site-58413/home.php" target="_blank">Visit My Website</a></li>
                <li>
                    <a href="/admin/viewWebsites.php?resetcache=1&amp;noheader=1&amp;newsite=58413"
                        class="admin-refresh-cache-dashboard-menu">
                        <i class="bi bi-arrow-clockwise"></i> Refresh Live Site
                    </a>
                </li>
            </ul>
        </li>

        <!-- 2. My Members -->
        <li class="closed <?= in_array($current_page, ['viewMembers.php', 'websiteServices.php', 'photoLogoResizer.php', 'importContacts.php']) ? 'active' : '' ?>">
            <a href="/admin/viewMembers.php">
                <i class="bi bi-people fa-fw"></i>
                <span>My Members</span>
            </a>
            <i class="bi bi-chevron-right toggle" id="members_m" role="button" tabindex="0"
                aria-label="Show My Members links" aria-expanded="false"></i>
            <ul>
                <li><a href="<?= htmlspecialchars((function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413') . '/viewMembers.php', ENT_QUOTES, 'UTF-8') ?>">Search Members</a></li>
                <li class="<?= $current_page === 'websiteServices.php' ? 'active' : '' ?>"><a href="websiteServices.php">Member Categories</a></li>
                <li><a href="/admin/smartlists">Smart Lists &amp; Tags</a></li>
                <li><a href="/admin/photoLogoResizer.php"><i class="fa fa-user-circle-o"></i> Member Images</a></li>
                <li><a href="/admin/importContacts.php"><i class="fa fa-plus"></i> Import Members</a></li>
                <li>
                    <a href="/admin/import-data">
                        <i class="fa fa-location-arrow"></i> Business Data
                        <span class="badge bd:shell-count bd:shell-count-star"><i class="fa fa-star"></i></span>
                    </a>
                </li>
            </ul>
        </li>

        <!-- 3. My Content -->
        <li class="closed <?= in_array($current_page, ['contentManage.php', 'viewPosts.php', 'postTypes.php', 'imageFileManager.php']) ? 'active' : '' ?>">
            <a href="contentManage.php">
                <i class="bi bi-folder2-open fa-fw"></i>
                <span>My Content</span>
            </a>
            <i class="bi bi-chevron-right toggle" id="content_m" role="button" tabindex="0"
                aria-label="Show My Content links" aria-expanded="false"></i>
            <ul>
                <li><a href="contentManage.php">Web Page Builder</a></li>
                <li><a href="viewPosts.php">Manage Posts</a></li>
                <li class="<?= $current_page === 'postTypes.php' ? 'active' : '' ?>"><a href="postTypes.php?form_name=data_categories&amp;method=View">Edit Post Settings</a></li>
                <li><a href="contentManage.php?template_type=main">SEO Templates</a></li>
                <li><a href="/admin/imageFileManager.php">Media Manager</a></li>
            </ul>
        </li>

        <!-- 4. Interactions -->
        <li class="closed <?= in_array($current_page, ['viewUserLeads.php', 'memberReviews.php', 'memberComments.php', 'manageChatMessages.php']) ? 'active' : '' ?>">
            <a href="/admin/viewUserLeads.php">
                <i aria-hidden="true" class="bi bi-chat-dots fa-fw"></i>
                <span>Interactions</span>
            </a>
            <i class="bi bi-chevron-right toggle" id="leads_m" role="button" tabindex="0"
                aria-label="Show Interactions links" aria-expanded="false"></i>
            <ul>
                <li class="openedMatchLeads">
                    <a href="viewUserLeads.php">Member Leads <span class="badge bd:shell-count">2</span></a>
                </li>
                <li><a href="/admin/memberReviews.php">Member Reviews <span class="badge bd:shell-count">1</span></a></li>
                <li><a href="/admin/memberComments.php">Post Comments</a></li>
                <li><a href="manageChatMessages.php">Private Chats</a></li>
            </ul>
        </li>

        <!-- 5. Finance -->
        <li class="closed <?= in_array($current_page, ['membershipLevels.php', 'billingHistory.php', 'billingSubscriptions.php', 'billingPromotions.php', 'paymentSettings.php', 'manageOffers.php']) ? 'active' : '' ?>">
            <a href="membershipLevels.php">
                <i class="bi bi-bar-chart fa-fw"></i>
                <span>Finance</span>
            </a>
            <i class="bi bi-chevron-right toggle" id="finance_m" role="button" tabindex="0"
                aria-label="Show Finance links" aria-expanded="false"></i>
            <ul>
                <li><a href="membershipLevels.php">Membership Plans</a></li>
                <li><a href="/admin/billingHistory.php">Transaction History</a></li>
                <li><a href="/admin/billingSubscriptions.php">Search Subscriptions</a></li>
                <li><a href="/admin/billingPromotions.php">Coupon Codes</a></li>
                <li><a href="/admin/paymentSettings.php">Payment Settings</a></li>
                <li>
                    <a href="/admin/manageOffers.php"><i class="fa fa-tag"></i> Manage Offers <span class="badge bd:shell-count bd:shell-count-star"><i class="fa fa-star"></i></span></a>
                </li>
            </ul>
        </li>

        <!-- 6. Emails -->
        <li class="closed <?= in_array($current_page, ['viewInquiries.php', 'emailOutbox.php', 'emailCompose.php', 'emailTemplates.php', 'sendNewsletter.php', 'emailManager.php', 'viewContacts.php']) ? 'active' : '' ?>">
            <a href="/admin/viewInquiries.php">
                <i class="bi bi-envelope-check fa-fw"></i>
                <span>Emails</span>
            </a>
            <i class="bi bi-chevron-right toggle" id="email_m" role="button" tabindex="0"
                aria-label="Show Emails links" aria-expanded="false"></i>
            <ul>
                <li><a href="viewInquiries.php">Forms Inbox <span class="badge bd:shell-count">16</span></a></li>
                <li><a href="/admin/emailOutbox.php">Email Outbox</a></li>
                <li><a href="/admin/emailCompose.php?noheader=1" class="popup-email">Compose Email</a></li>
                <li class="<?= $current_page === 'emailTemplates.php' ? 'active' : '' ?>"><a href="emailTemplates.php">Email Templates</a></li>
                <li><a href="/admin/sendNewsletter.php">Send Newsletter</a></li>
                <li><a href="/admin/emailManager.php">Email Accounts</a></li>
                <li><a href="/admin/viewContacts.php">View Contacts</a></li>
            </ul>
        </li>

        <!-- 7. Toolbox -->
        <li class="closed <?= in_array($current_page, ['widgets-upload.php', 'formViewWidgets.php', 'sidebarManager.php', 'menuBuilder.php', 'formBuilder.php', 'sitemapGenerator.php']) ? 'active' : '' ?>">
            <a href="formBuilder.php">
                <i class="bi bi-tools fa-fw"></i>
                <span>Toolbox</span>
            </a>
            <i class="bi bi-chevron-right toggle" id="toolbox_m" role="button" tabindex="0"
                aria-label="Show Toolbox links" aria-expanded="false"></i>
            <ul>
                <li class="<?= $current_page === 'widgets-upload.php' ? 'active' : '' ?>"><a href="widgets-upload.php">Widgets Upload</a></li>
                <li class="<?= $current_page === 'formViewWidgets.php' ? 'active' : '' ?>"><a href="/CloneBD-Site-58413/formViewWidgets.php?form_name=widgets&amp;method=View">Widget Manager</a></li>
                <li><a href="sidebarManager.php">Sidebar Manager</a></li>
                <li><a href="/admin/menuBuilder.php">Menu Manager</a></li>
                <li class="<?= $current_page === 'formBuilder.php' ? 'active' : '' ?>"><a href="formBuilder.php">Form Manager</a></li>
                <li class="sidemenu-add-on"><a href="sitemapGenerator.php">Sitemap Generator</a></li>
            </ul>
        </li>

        <!-- 8. Settings -->
        <li class="closed <?= in_array($current_page, ['viewWebsites.php', 'websiteLayout.php', 'domainManager.php', 'usersManage.php', 'textLabels.php', 'advancedSettings.php']) ? 'active' : '' ?>">
            <a href="/admin/viewWebsites.php">
                <i class="bi bi-gear fa-fw"></i>
                <span>Settings</span>
            </a>
            <i class="bi bi-chevron-right toggle" id="settings_m" role="button" tabindex="0"
                aria-label="Show Settings links" aria-expanded="false"></i>
            <ul>
                <li><a href="/admin/viewWebsites.php">General Settings</a></li>
                <li><a href="websiteLayout.php">Design Settings</a></li>
                <li><a href="/admin/domainManager.php">Domain Manager</a></li>
                <li><a href="/admin/usersManage.php">Admin Accounts</a></li>
                <li><a href="/admin/textLabels.php">Text Labels</a></li>
                <li><a href="/admin/advancedSettings.php">Advanced Settings</a></li>
            </ul>
        </li>

        <!-- 9. Plugins -->
        <li class="closed">
            <a href="#">
                <i class="bi bi-plugin fa-fw"></i>
                <span>Plugins</span>
            </a>
            <i class="bi bi-chevron-right toggle" id="developers_m" role="button" tabindex="0"
                aria-label="Show Plugins links" aria-expanded="false"></i>
            <ul>
                <li><a href="/admin/go.php?widget=test123">Lavanya plugin</a></li>
                <li><a href="/admin/go.php?widget=member">Members</a></li>
                <li><a href="/admin/go.php?widget=lead12">Zoholead</a></li>
            </ul>
        </li>

        <!-- 10. Developer Hub -->
        <li class="closed <?= $current_page === 'devTools.php' ? 'active' : '' ?>">
            <a href="devTools.php">
                <i class="bi bi-grid fa-fw"></i>
                <span>Developer Hub</span>
            </a>
        </li>

        <!-- 11. Collapse Button -->
        <li class="closed toggle_button">
            <a role="button" tabindex="0" title="Collapse or expand the menu" aria-pressed="false">
                <i class="bi bi-layout-sidebar fa-fw"></i>
                <span>Collapse</span>
            </a>
        </li>
    </ul>
</div>
<a href="#" class="scrollup bd:shell-scrollup" aria-label="Back to top"><i class="fa fa-angle-up"></i></a>



<!-- ==========================================================================
     Sidebar JavaScript Controller (Hover Flyouts, Collapse, Mobile Drawer)
     ========================================================================== -->
<script>
    (function () {
        function setupSidebar() {
            var $ = window.jQuery;
            if (!$) {
                setTimeout(setupSidebar, 50);
                return;
            }

            function getCookie(cname) {
                var name = cname + "=";
                var decodedCookie = decodeURIComponent(document.cookie);
                var ca = decodedCookie.split(';');
                for (var i = 0; i < ca.length; i++) {
                    var c = ca[i];
                    while (c.charAt(0) == ' ') { c = c.substring(1); }
                    if (c.indexOf(name) == 0) { return c.substring(name.length, c.length); }
                }
                return "";
            }

            // Collapse or expand the sidebar
            $('.toggle_button a').off('click.bdsidebar').on('click.bdsidebar', function (e) {
                e.preventDefault();
                $('.body_container').toggleClass('menu_open');
                $('.main_sidemenu').toggleClass('open');
                $('.toggle_button i').toggleClass('left');

                if (getCookie('sidemenu_toggled') == "1") {
                    document.cookie = "sidemenu_toggled=0;path=/";
                } else {
                    document.cookie = "sidemenu_toggled=1;path=/";
                }
            });

            // Accordion click toggle
            $('.main_sidemenu .toggle').off('click.bdsidebar').on('click.bdsidebar', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var $toggle = $(this);
                var $item = $toggle.closest('li');
                if ($toggle.attr('id') === 'content_m') {
                    var isCurrentlyOpen = $item.hasClass('open') || ($item.hasClass('hover-active') && !$item.hasClass('manual-closed'));
                    $item.siblings('.open').removeClass('open');
                    if (isCurrentlyOpen) {
                        $item.removeClass('open hover-active').addClass('manual-closed');
                        $toggle.attr('aria-expanded', 'false');
                    } else {
                        $item.removeClass('manual-closed').addClass('open');
                        $toggle.attr('aria-expanded', 'true');
                    }
                    return;
                }
                $item.siblings('.open').removeClass('open');
                $item.toggleClass('open');
            });

            // Sidebar Flyout Dropdown Hover Controller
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

                $('.main_sidemenu > ul > li:not(.website-details):not(.toggle_button)').each(function () {
                    var $li = $(this);
                    var $sub = $li.children('ul');
                    if (!$sub.length) return;

                    $li.off('mouseenter.bdside mouseleave.bdside')
                       .on('mouseenter.bdside', function () { openFlyout($li); })
                       .on('mouseleave.bdside', function (e) {
                           var toElement = e.relatedTarget;
                           if (toElement && ($(toElement).closest($sub).length || $(toElement).is($sub))) {
                               return;
                           }
                           if ($li.children('#content_m').length) {
                               $li.removeClass('manual-closed');
                           }
                           scheduleClose($li);
                       });

                    $sub.off('mouseenter.bdside mouseleave.bdside')
                        .on('mouseenter.bdside', function () {
                            if (hideTimer) { clearTimeout(hideTimer); hideTimer = null; }
                            $li.addClass('hover-active');
                        })
                        .on('mouseleave.bdside', function (e) {
                            var toElement = e.relatedTarget;
                            if (toElement && ($(toElement).closest($li).length || $(toElement).is($li))) {
                                return;
                            }
                            scheduleClose($li);
                        });
                });
            })();

            // Responsive Mobile Drawer
            if (window.innerWidth < 900) {
                $('.body_container').removeClass('menu_open');
                $('.main_sidemenu').removeClass('open');
            }

            $(window).off('scroll.bdscroll').on('scroll.bdscroll', function () {
                if ($(this).scrollTop() > 560) {
                    $('.scrollup').fadeIn();
                } else {
                    $('.scrollup').fadeOut();
                }
            });

            $('.scrollup').off('click.bdscroll').on('click.bdscroll', function () {
                $("html, body").animate({ scrollTop: 0 }, 600);
                return false;
            });

            var $bdnavSide = $('[data-shell-side]');
            var bdnavSync = function () {
                $bdnavSide.find('> ul > li > .toggle').each(function () {
                    $(this).attr('aria-expanded', $(this).parent().hasClass('open') ? 'true' : 'false');
                });
                $bdnavSide.find('.toggle_button a').attr('aria-pressed', $bdnavSide.hasClass('open') ? 'false' : 'true');
                $('[data-shell-menu]').attr('aria-expanded', $bdnavSide.hasClass('open') ? 'true' : 'false');
            };

            var bdnavDrawer = function (open) {
                $bdnavSide.toggleClass('open', open);
                $('[data-shell-main]').toggleClass('menu_open', open);
                bdnavSync();
            };

            $('[data-shell-menu]').off('click.bdmenu').on('click.bdmenu', function (e) {
                e.preventDefault();
                e.stopPropagation();
                bdnavDrawer(!$bdnavSide.hasClass('open'));
            });

            $('[data-shell-main]').off('click.bdmain').on('click.bdmain', function (e) {
                if (e.target === this && window.innerWidth <= 800 && $bdnavSide.hasClass('open')) {
                    bdnavDrawer(false);
                }
            });

            $(document).off('keydown.bdmenu').on('keydown.bdmenu', function (e) {
                if (e.which === 27 && window.innerWidth <= 800 && $bdnavSide.hasClass('open')) {
                    bdnavDrawer(false);
                    $('[data-shell-menu]').trigger('focus');
                }
            });

            $bdnavSide.on('click', '.toggle, .toggle_button a', function () {
                setTimeout(bdnavSync, 0);
            });

            bdnavSync();
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', setupSidebar);
        } else {
            setupSidebar();
        }
    })();
</script>

<?php if ($is_direct_access): ?>
</body>
</html>
<?php endif; ?>
