<?php
// StitchShe Home Page - Connected via Brilliant Directories API & Local DB
require_once __DIR__ . '/api-search.php';

$searchQuery = trim((string)($_GET['q'] ?? ''));
$liveMembers = getBdMembers($searchQuery, 12);
$allMembers  = empty($searchQuery) ? $liveMembers : getBdMembers('', 12);
?>
<!DOCTYPE HTML>
<html xmlns="http://www.w3.org/1999/xhtml" dir="ltr" lang="en-US">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=2, user-scalable=1">
    
    	
	<!-- Preconnect -->
    <link rel="preconnect" href="https://www.optimizecdn.com" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="apple-touch-icon" href="https://stitchshe.directoryup.com/images/noun-de6eae-photo-9886-small.webp">
    <link rel="icon" type="image/webp" href="https://stitchshe.directoryup.com/images/noun-de6eae-photo-9886-small.webp">
	
    <!-- Site Meta Data -->
    <title>Boutique &amp; Tailorl Directory - Find Verified Women's Tailors, Bridal Couture &amp; Boutiques - StitchShe</title>
    <meta name="description" content="Search the most complete boutique & tailorl directory on StitchShe. Connect with 1,400+ verified women tailors, bridal Aari studios, lehenga designers & alteration hubs.">
    <meta name="keywords" content="Women's Clothing, Boutique & Tailorl, StitchShe, bespoke tailoring, bridal couture, aari embroidery, maggam blouse, wedding lehenga, express alterations, ready made boutique, list your boutique">
    <meta name="robots" content="index, follow">

    <!-- Canonical URL -->
	<link rel="canonical" href="http://localhost:8080/">	
	<link rel="alternate" type="application/rss+xml" title="StitchShe RSS Feed" href="http://localhost:8080/rss" />
	
    	<!-- Social Media Meta Data -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="http://localhost:8080">
    <meta property="og:site_name" content="StitchShe">
    <meta property="og:title" content="StitchShe: Find Verified Boutique &amp; Tailorl Specialists, Bridal Couture &amp; Ateliers">
    <meta property="og:description" content="India's premier marketplace exclusively for women's bespoke tailoring, bridal Aari embroidery, custom wedding lehengas & express alterations. Connect with 1,400+ master craftswomen on StitchShe..">
    <meta property="og:image" content="https://stitchshe.directoryup.com/images/noun-de6eae-photo-9886-small.webp">
	<script>
	if (window.innerWidth <= 768 && !document.referrer && ('; ' + document.cookie).indexOf('; mobile_preloader=') === -1) {
	document.write('<div id="mobile-loading-message" aria-hidden="true" onwheel="event.preventDefault()" ontouchmove="event.preventDefault()" style="display:block;position:sticky;top:0;width:100vw;height:100vh;background:#f5f5f5;color:#ca1212;z-index:9999;font-family:Arial,sans-serif;font-size:16px;line-height:24px;padding-top:50px;text-align:center;touch-action:none;overscroll-behavior:none;pointer-events:auto;"><div style="width:24px;height:24px;border:3px solid rgba(99,111,124,0.2);border-top-color:rgb(99,111,124);border-radius:50%;animation:spin 1.5s linear infinite;margin:10px auto"></div><span class="text" role="status">Loading<br>StitchShe</span></div><style>@keyframes spin{to{transform:rotate(360deg);}}</style>');
	document.cookie='mobile_preloader=1; Max-Age=2678400; Path=/; SameSite=Lax';
	setTimeout(function(){var p=document.getElementById('mobile-loading-message');if(p){p.style.display='none';p.classList.add('hidden-xs','hide');}},7500);}
	else if (document.referrer || ('; ' + document.cookie).indexOf('; mobile_preloader=') !== -1) {
	var siteInfoSpan=document.createElement('span');
	siteInfoSpan.style.cssText='position:absolute;color:transparent;width:100%;z-index:-1;height:50px;top:0;';
	siteInfoSpan.textContent='stitchshe.directoryup.com - StitchShe';
	document.documentElement.appendChild(siteInfoSpan);}
	</script>

	<!-- Preload -->
	<link rel="preload" as="style" href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/css/critical-styles.pkgd.min.css?v=09.05.26" fetchpriority="high" crossorigin>
	<link rel="preload" as="style" href="https://fonts.googleapis.com/css?family=Inter:300,400,600,700,800,900|Poppins:300,400,600,700,800,900|Open+Sans:300,400,600,700,800,900&display=swap" fetchpriority="high">
		
    <!-- Non-Critical Stylesheet - Render Before Critical Styles -->
	<link rel="stylesheet" media="print" onload="this.onload=null;this.removeAttribute('media');" href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/css/non-critical-styles.pkgd.min.css?v=3.3.0" crossorigin>
	<noscript>
		<link rel="stylesheet" href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/css/non-critical-styles.pkgd.min.css" crossorigin>
	</noscript>
		
	<!-- Critical Stylesheet -->
	<link rel="stylesheet" href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/css/critical-styles.pkgd.min.css?v=09.05.26" crossorigin>
    	
    <!-- Google Fonts Stylesheet -->    
    <link rel="stylesheet" media="print" onload="this.onload=null;this.removeAttribute('media');" href="https://fonts.googleapis.com/css?family=Inter:300,400,600,700,800,900|Poppins:300,400,600,700,800,900|Open+Sans:300,400,600,700,800,900&display=swap">
    <noscript>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,600,700,800,900|Poppins:300,400,600,700,800,900|Open+Sans:300,400,600,700,800,900&display=swap">
    </noscript>
	
    <!-- FontAwesome Stylesheet -->
    <link rel="stylesheet" media="print" onload="this.onload=null;this.removeAttribute('media');" href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/font-awesome/css/font-awesome.min.css" crossorigin>
    <noscript>
        <link rel="stylesheet" href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/font-awesome/css/font-awesome.min.css" crossorigin>
    </noscript>
	
    <!-- Bootstrap Icons Stylesheet -->
    <link rel="stylesheet" media="print" onload="this.onload=null;this.removeAttribute('media');" href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/fonts/bootstrap-icons.min.css?v=1.13.1" crossorigin>
    <noscript>
        <link rel="stylesheet" href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/fonts/bootstrap-icons.min.css?v=1.13.1" crossorigin>
    </noscript>
	
    <!-- Critical JavaScript -->
    <script src="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/libraries/latest/jquery.min.js"></script>
	<script src="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/libraries/latest/bootstrap.min.js"></script>
	<script>
		/* jQuery.event.special.touchstart = {
			setup: function( _, ns, handle ) {
				this.addEventListener("touchstart", handle, { passive: !ns.includes("noPreventDefault") });
			}
		}; */
		jQuery.event.special.touchmove = {
			setup: function( _, ns, handle ) {
				this.addEventListener("touchmove", handle, { passive: !ns.includes("noPreventDefault") });
			}
		};
		jQuery.event.special.wheel = {
			setup: function( _, ns, handle ){
				this.addEventListener("wheel", handle, { passive: true });
			}
		};
		jQuery.event.special.mousewheel = {
			setup: function( _, ns, handle ){
				this.addEventListener("mousewheel", handle, { passive: true });
			}
		};
	</script>

		
	
    <!-- Prefetch -->
    <link rel="prefetch" href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/jquery.lazy/1.7.9/jquery.lazy.min.js" as="script">
    <link rel="prefetch" href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/js/websiteScripts.min.js?v=8.0.0" as="script">

        
</head>

<body class="general-session"><!--
IMPORTANT: It is not recommended to customize this widget as it directly connects to fields in DESIGN SETTINGS. If new design settings are created and this widget is already customized, then the website will not be able to apply any new design setitngs.

INSTEAD: If custom CSS rules are needed, add them directly into the DESIGN SETTINGS > CUSTOM CSS section.
-->
<style>
    .upload-form-field::before {
        content: "choose files";
        display: inline-block;
        border: 1px solid #999;
        border-radius: 3px;
        padding: 5px 8px;
    }
    #first_container span.input-group-addon,#first_container .datepicker *,#first_container .input-group-addon, #first_container .input-group-addon *,#first_container .fr-action-buttons .fr-submit,.fr-popup .fr-layer.fr-color-hex-layer .fr-action-buttons button.fr-command {
        white-space: nowrap !important;
    }
    /* Main Website Design */
    body,.modal-header,.modal-content,.modal-body,.modal-footer {
        background: #f5f5f5;
        color: #ca1212;
        font-family: 'Inter';
        font-size: 15px;
    }
    .select2-container .select2-choice {
        font-family: 'Inter'!important;
    }
        .bootstrap-datetimepicker-widget *:not(.active,[data-action="togglePeriod"]) a, .bootstrap-datetimepicker-widget *:not(.active,[data-action="togglePeriod"]) td,.datepicker th.picker-switch,.datepicker .dow {
        color: #000 !important;
    }    
    a,a.h1,a.h2,a.h3,a.h4,a.h5,a.h6,.pricing_menu li ul li a:not(.btn) {
        color: rgb(25, 42, 86);
    }
    a:hover, a:focus,.pricing_menu li ul li a:not(.btn):hover,.pricing_menu li ul li a:not(.btn):focus,.btn:hover,.btn:focus {
        color: rgb(25, 42, 86);
    }
    .breadcrumb a{
            color: rgba(34, 34, 34,0.9);
    }
    .breadcrumb a:hover, .breadcrumb a:focus,.breadcrumb > .active {
        color: rgb(34, 34, 34);
    }
    .help-inline, .help-block {
            color: rgba(,0.5);
    }
    .h1, .h2, .h3, .h4, .h5, .h6, h1, h2, h3, h4, h5, h6 {
        font-family: 'Open Sans';
    }
        @media (min-width:1200px) {
        .container {
            width:1420px;
			max-width: 95vw;
        }
		.fr-view .froala-table td .froala-table {   
			max-width: 1420px;
			max-width: min(95vw, 1420px);
		}
	}
        /* Header Design */
    .header, .mobile_website_logo img {
        background: rgb(250, 250, 250);
    }
    .header .mini-nav li a:not(.btn):not(.network-icon), .header .mini-nav span {
        color: #bc4e4e;
            font-size: 14px;
        }
    .header .mini-nav li a:not(.btn):hover {
            color: rgba(#bc4e4e,0.95);
    }
    .header .btn_get_listed {
		background-color: rgb(34, 34, 34);
        border: 1px solid rgb(34, 34, 34);
        color: rgb(250, 250, 250)!important;
    }
    .header .btn_get_listed:hover, .header .btn_get_listed:focus {
		        background-color: rgba(34, 34, 34,0.97);        
    }
    .header .btn_search {
            background-color: rgba(25, 42, 86,0.97);
        border: 1px solid rgb(25, 42, 86);
        color: rgb(255, 255, 255);
    }
    .header .btn_search:hover, .header .btn_search:focus {
        background-color: rgb(25, 42, 86);
        color: rgb(255, 255, 255);
    }

    /* Logo Design */
    .logo,.logo:hover,.logo:focus {
        color: rgb(25, 42, 86);
        font-family: 'Inter';
    }
    .logo .slogan {
        color: rgb(66, 66, 66);
    }
    .logo .fa {
        color: rgb(25, 42, 86);
        }

    /* Main Menu Design */
    .member-profile-tabs > ul, .member-profile-tabs .tabs-container {
        background: rgb(234, 234, 234);
        position: sticky;
        z-index: 1;
            top: 50px;
        }
	/* Google Translate When Main Menu Sticky Top */
		.skiptranslate:not([style*="display: none;"]) ~ .header .navbar-fixed-top {
		top: 39px;
	}
	.skiptranslate iframe, .skiptranslate:not(.skiptranslate.goog-te-gadget) {
		position: fixed !important;
		top: 0 !important;
		z-index: 999;
	}   
	    @media only screen and (max-width: 1100px) {
        .member-profile-tabs > ul, .member-profile-tabs .tabs-container {
                    top: 50px;
                }
    }
    .header ul.nav.navbar-nav li ul {
        background-color: rgb(255, 255, 255);
    }
    .header ul.nav.navbar-nav li ul li a, .header ul.nav.navbar-nav li ul li span {
        color: rgb(39, 60, 117);
                font-weight: 600;
            }
    .header .navbar-default, .pagination > .active > a {
        background-color: rgb(25, 42, 86);
    }
    .header ul.nav.navbar-nav li ul li a:hover, .header ul.nav.navbar-nav li ul li a:focus{
        border-left-color: rgb(39, 60, 117);
        background: rgb(39, 60, 117);
        color: rgb(255, 255, 255);
    }
    .navbar-default .navbar-toggle .icon-bar {
        background-color: rgb(255, 255, 255);
    }
	.user_sidebar, .main_menu, .compact-mobile-search {
        color: rgb(255, 255, 255);
    }
    .navbar-default .navbar-nav > li > a, .navbar-default .navbar-nav > li > span  {
        color: rgb(255, 255, 255);
                font-weight: 600;
            }
    .navbar-default .navbar-nav > li:hover > a,.navbar-default .navbar-nav > li > a:hover,.navbar-default .navbar-nav > li > a:active, .navbar-default .navbar-nav > li > a:focus {
        color: rgb(255, 255, 255);
    }
    .navbar-default .navbar-nav > li {
        font-family: 'Inter';
    }
    
        #website_logo .logo-image {
        max-width: 140px;
    }
    

    /* Footer Design */
    .footer {
        background-color: rgb(34, 34, 34);
        display: none;
    }
    .footer, .footer_menu a,.footer_terms a,.footer_menu .content {
        color: rgb(250, 250, 250);
    }
    .footer_menu a:hover, .footer_terms a:hover, .footer_menu a:focus, .footer_terms a:focus {
        color: rgb(250, 250, 250);
    }
    .footer_menu .head {
        color: rgb(250, 250, 250);
    }
    .btn_footer_get_listed {
		background-color: rgb(25, 42, 86);
        border: 1px solid rgb(25, 42, 86);
        color: rgb(255, 255, 255)!important;
    }
    .btn_footer_get_listed:hover, .btn_footer_get_listed:focus{
				background-color: rgba(25, 42, 86,0.95);        
    }
    
    /* Homepage Design */
        #first_container,.vegas-wrapper {
        box-shadow:inset 0 0 0 6000px rgba(9, 19, 29,.2);
    }
        .homepage_settings h1, .homepage_settings h2, .homepage_map h1, .homepage_map h2 {
        font-family: 'Poppins';
    }
    .homepage_settings h1, .homepage_map h1 {
        color: rgb(255, 255, 255);
            font-weight: 600;
            text-align: center;
    }
    .homepage_settings h2, .homepage_map h2 {
        color: rgb(255, 255, 255);
            font-weight: 400;
            text-align: left;

    }
    .homepage_settings .search_box label {
        color: rgb(250, 250, 250);
    }
    .btn_home_search, .search_box input[type=submit] {
		background-color: rgb(194, 54, 22);
        border: 1px solid rgb(194, 54, 22);
        color: rgb(255, 255, 255);
    }
    .btn_home_search:hover, .btn_home_search:focus, .search_box input[type=submit]:hover, .search_box input[type=submit]:focus {
		        background-color: rgba(194, 54, 22,0.97);        
        color: rgb(255, 255, 255);
    }
	.homepage_settings .search_box {
				padding: 20px;
		
				background-color: rgba( 34, 34, 34, 0.0);
	}

    /* Homepage Steps Module */
    .homepage_steps {
            background: none;
        box-shadow: none;
        padding: 0;
                color: rgb(255, 255, 255);
            }
    .homepage_steps a.homepage_step_link,.homepage_steps a.homepage_step_link:hover,.homepage_steps a.homepage_step_link:active{
        color: rgb(255, 255, 255)!important;
    }
    .homepage_steps .fa {
        color: rgb(255, 255, 255);
            background-color: rgba(255, 255, 255,0.075);
    }
	.homepage_steps h2 + p {
        opacity: .6;
	}

    /* Blog Posts Slider Settings */
    #myCarousel h2 a, .carousel-caption p,#myCarousel .list-group-item h2, #myCarousel li.list-group-item h4 {
            color: rgb(255, 255, 255);
        }
    #myCarousel .list-group-item {
            background-color: rgba(32, 80, 129,0.9);
        border-color: rgba(32, 80, 129,0.80);
    }
    #myCarousel .carousel-caption {
            background-color: rgba(32, 80, 129,0.8);
    }
    #myCarousel .list-group, #myCarousel .carousel-inner {
            background-color: rgb(32, 80, 129)        }
    #myCarousel .list-group .active, #myCarousel .list-group-item:hover {
            background-color: rgb(32, 80, 129)        }
    #myCarousel .list-group .active h2, #myCarousel .list-group-item:hover h2{
            color: rgb(250, 250, 250);
        }

    /* Additional Settings */
    .well blockquote {
        background: #f5f5f5 none repeat scroll 0 0;
        border-color: rgb(234, 234, 234);
        color: #ca1212;
        padding: 10px 20px;
    }
    .account-form-box form table tr td table {
        background-color: transparent!important;
        border: none!important;
    }

    .account-form-box form table tr td table td {
        background-color: transparent!important;
        color: #ca1212!important;
        border: none!important;
    }
    div.dataTables_length label, div.dataTables_filter label, .dataTables_wrapper .dataTables_paginate .paginate_button.disabled, .dataTables_wrapper .dataTables_paginate .paginate_button.disabled:hover, .dataTables_wrapper .dataTables_paginate .paginate_button.disabled:active{
        color: #ca1212!important;
    }
	.table.dataTable > thead > tr > th, .table > thead > tr > th, .fr-view table th, .fr-view table tfoot td {
				border-color: rgba(66, 66, 66,0.1);
		background-color: rgb(224, 224, 224);
		color: rgb(66, 66, 66);
		font-weight:600;
		border-left: none;
		border-bottom-width: 1px;
	}
	.table > tbody > tr > td, .table > tbody > tr > th, .table > tfoot > tr > td, .table > tfoot > tr > th, .table > thead > tr > td, table.dataTable.no-footer {
				border-color: rgba(66, 66, 66,0.1);
	}
	.table > tfoot > tr > td:not(:last-child) {
		border-right: 1px solid rgba(66, 66, 66,0.1);
	}
	table.dataTable.no-footer, table.dataTable {
		border: 1px solid rgb(234, 234, 234)!important;
	}
	.table-view li:not(.table-display-about_me li, .froala-data li), .table-view .table-view-group > div {
		border-top:1px solid rgb(234, 234, 234);
	}
	.table-view .table-view-group:last-child {
		border-bottom:1px solid rgb(234, 234, 234);
	}
	table.dataTable tbody tr, .table-striped.dataTable, .table-striped, .fr-view .table-striped {
		background-color: rgb(255, 255, 255)!important;
	}
	.table-striped.dataTable, .table-striped, .fr-view .table-striped {
				border: 1px solid rgba(66, 66, 66,0.15);
		border-collapse: separate;
		overflow: hidden;
	}
	table#feature-body-datatable:has(.dropdown.open),table#digital-products-transactions:has(.dropdown.open), table#example:has(.dropdown.open) { 
    	overflow: visible;
	}
	.table-striped.dataTable tbody > tr:nth-of-type(2n+1),.table-striped > tbody > tr:nth-of-type(2n+1) {
				background-color: rgba(#f5f5f5,0.5)!important;
	}
	.nav-tabs, hr, .account-menu-title, .modal-header {
		border-color: rgb(234, 234, 234);
	}
    .sidemenu_panel .list-group-item{
        background-color: transparent!important;
        color: rgb(34, 34, 34)!important;
    }
    .img-thumbnail {
        background-color: rgb(255, 255, 255)!important;
        border: 1px solid rgb(234, 234, 234);
    }
    .member_admin_sidemenu p, .member_admin_sidemenu h3 {
        color: rgb(34, 34, 34)!important;
    }
    .close {
        color: #ca1212;
        opacity: 1;
    }
    .member_results_header h1, .content_w_sidebar.feature-search h1, .feature_results_header h1 {
        font-size:34px;
        display: block;
    }
    .member_results_header h2, .feature_results_header h2 {
        font-size:28px;
        display: block;
    }
    .homepage_settings {
        padding-top: 180px;
        padding-bottom: 180px;
    }
    @media (max-width: 768px) { .mobile_website_logo .visible-xs {display: block !important;}} 
    @media only screen and (max-width: 768px) {
                #website_logo {display: none;}
                    .member-profile-header .favorite {float:none}
    }
    

    @media only screen and (max-width: 1100px) {
        }
    .views > i.fa.activeView, .views > i.fa:hover {
        background-color: #ca1212;
        color: #f5f5f5;
    }
	.views > i.fa {
		        background-color: rgba(,0.1);
		color: #ca1212;
	}
    .ui-rangeSlider-label {
        background-color: rgb(25, 42, 86)!important;
        color: rgb(255, 255, 255)!important;
    }
    .pricing_menu li .title {
        background: rgb(64, 115, 158);
        color: rgb(255, 255, 255);
    }
    p.account-tip{
        color: #ca1212;
    }
    .circled_number {
        background: rgb(32, 80, 129);
        color: rgb(255, 255, 255);
    }
    .pic {
            background-color: rgba(34, 34, 34,0.8);
        color: rgb(250, 250, 250);
        background-repeat: no-repeat;
        background-position: center;
        }
    .pic .pic-caption {
            background: linear-gradient(0deg, rgba(0, 0, 0, 0) 0%,rgba(34, 34, 34,0.85) 50%);
        color: rgb(250, 250, 250);
    }
    .slick-prev-fa i, .slick-next-fa i{
        color: rgb(34, 34, 34);
    }
    .module, .well, .tab-content, .nav-tabs>li.active>a, .nav-tabs>li.active>a:focus, .nav-tabs>li.active>a:hover, .nav-tabs>li>a:focus, .nav-tabs>li>a:hover, .nav-tabs.nav-justified>li.active>a, .nav-tabs.nav-justified>li.active>a:focus, .nav-tabs.nav-justified>li.active>a:hover, .nav-tab.nav-justified>li>a:focus, .nav-tabs.nav-justified>li>a:hover, .account-form-box,.account-form-box .module .module,.account-form-box .module .well,.account-form-box .well .well,.account-form-box .well .module,.module .module .module,.module .well .well,.module .module .well,.module .well .module,.well .well .well,.well .module .module,.well .well .module,.well .module .well, .froala-table.module, .froala-table td.module {
        background-color: rgb(255, 255, 255);
        border-color: rgb(234, 234, 234);
        color: rgb(34, 34, 34);
    }
    .nav-pills > li.active a, .nav-pills > li > a:hover {
        background-color: rgb(25, 42, 86)!important;
        border-color: rgb(25, 42, 86)!important;
        color: rgb(255, 255, 255)!important;
    }
    .sidemenu_panel .panel-heading {
        color: rgb(34, 34, 34)!important;
        background-color: rgb(255, 255, 255)!important;
    }
    .member-profile-tabs .nav-tabs > li:not(.active) > a, .login-register-tabs.nav-tabs > li:not(.active) > a, .nav-tabs > li:not(.active) > a {
            background: rgba(255, 255, 255,0.5);
        color:  #404040;
    }
    .member-profile-tabs .nav-tabs > li:not(.active) > a:hover, .login-register-tabs.nav-tabs > li:not(.active) > a:hover, .nav-tabs > li:not(.active) > a:hover {
            background: rgba(255, 255, 255,1);
        color:  #ca1212;
    }
    .author-snapshot .well:not(.well.bg-default) {
        background-color: rgb(255, 255, 255)!important;
        border-color: rgb(234, 234, 234)!important;
        color: rgb(34, 34, 34)!important;
    }
    .nav-tabs>li>a, .nav-pills>li>a {
        font-weight: 600;
    }
        .module .help-inline,.module .help-block,.well .help-inline,.well .help-block,.account-form-box .help-inline,.account-form-box .help-block,.account-form-box p.account-tip{
            color: rgba(34, 34, 34,0.5);
    }
    #service_areas_table td,#service_areas_table_wrapper label, #service_areas_table_info, #service_areas_table_paginate > a {
        color: rgb(34, 34, 34) !important;
    }
    .popover {
        background-color: rgb(255, 255, 255);
        border-color: rgb(255, 255, 255);
        padding:0;
        text-align:left;
    }
    .popover-title, .popover-content {
        background-color: rgb(255, 255, 255);
        color: rgb(34, 34, 34);
        border-color: rgb(255, 255, 255);
        text-align:left;
    }
    .popover-content {
    		background-color: rgba(34, 34, 34,.05);
		border-radius: 4px;
		transform: translate(-1px, -1px);
		width: calc(100% + 2px);
		margin-bottom: -2px;
    }
    .popover.left > .arrow::after {
        border-left-color: rgb(255, 255, 255)!important;
    }
    .popover.right > .arrow::after {
        border-right-color: rgb(255, 255, 255)!important;
    }
    .popover.bottom > .arrow::after {
        border-bottom-color: rgb(255, 255, 255)!important;
    }
    .popover.top > .arrow::after {
        border-top-color: rgb(255, 255, 255)!important;
    }
    .progress, .table-view .table-view-group:nth-child(2n-1),.tab-content .well, .tab-content .module,#account-tabs .well,#account-tabs .module,.account-form-box .module,.account-form-box .well,.module .module,.well .well,.module .well,.well .module{
        background-color: #f5f5f5;
        color: #ca1212;
    }
    .module h1, .module h2, .module h3, .module h4, .module h5 {
        color: rgb(34, 34, 34);
    }
    .module p:not(.fr-box.fr-basic .fr-element p) {
        color: rgb(34, 34, 34);
    }
    .pagination>.active>a {
            border-color: rgba(255, 255, 255,0.2);
    }
    .pagination>.active>a {
        color: rgb(255, 255, 255);
    }
    .pagination > .active > a:hover, .pagination > .active > a:focus {
            border-color: rgba(255, 255, 255,0.2);
        background-color: rgb(25, 42, 86);
        color: rgb(255, 255, 255);
    }
    .pagination > li > a {
        color: rgb(25, 42, 86);
            border-color: rgba(25, 42, 86,0.2);
        background-color: rgb(255, 255, 255);
    }
    .pagination > li > a:focus, .pagination > li > a:hover, .pagination > li > span:focus, .pagination > li > span:hover {
        background-color: rgb(25, 42, 86);
        border-color: rgb(25, 42, 86);
        color: rgb(255, 255, 255);
    }

    .nav-pills.nav-wizard > li a, .nav-pills.nav-wizard > li a:hover{
        background-color: rgb(238, 238, 238)!important;
        color: rgb(85, 85, 85)!important;
    }
    .member_wizard2 li.incomplete a, .member_wizard2 li.incomplete a:hover {
        background-color: rgb(225, 177, 44)!important;
        border-color: rgb(225, 177, 44);
        color: rgb(255, 255, 255);
    }
    .nav-pills.nav-wizard > li.active a, .nav-pills.member_wizard > li.active:hover a {
        background-color: rgb(51, 122, 183)!important;
        color: rgb(255, 255, 255)!important;
    }
    .member_wizard2 li.completed a, .member_wizard2 li.completed a:hover {
        background-color: rgb(39, 60, 117)!important;
        border-color: rgb(39, 60, 117);
        color: rgb(255, 255, 255);
    }

        .nav-pills.nav-wizard > li.active .nav-arrow, .nav-pills.nav-wizard > li.active:hover .nav-arrow {
        border-color: transparent transparent transparent rgb(51, 122, 183)!important;
    }
    .nav-pills.nav-wizard > li.active .nav-wedge, .nav-pills.nav-wizard > li.active:hover .nav-wedge{
        border-color: rgb(51, 122, 183) rgb(51, 122, 183) rgb(51, 122, 183) transparent!important;
    }
    
        li.completed .nav-wedge, .nav-pills.nav-wizard > li.completed:hover .nav-wedge {
        border-color: rgb(30, 166, 154) rgb(30, 166, 154) rgb(30, 166, 154) transparent!important;
    }
    
        li.incomplete .nav-wedge, .nav-pills.nav-wizard > li.incomplete:hover .nav-wedge {
        border-color: rgb(238, 238, 238) rgb(238, 238, 238) rgb(238, 238, 238) transparent!important;
    }
    
    .nav-pills.member_wizard > li.completed a, .nav-pills.member_wizard > li.completed a:hover {
        background-color: rgb(30, 166, 154)!important;
        color: rgb(255, 255, 255)!important;
    }

    .member_wizard2 li {
        color: rgb(255, 255, 255);
        border-right: 10px solid #f5f5f5;
    }

        li.completed .nav-arrow, .nav-pills.nav-wizard > li.completed:hover .nav-arrow {
        border-color: transparent transparent transparent rgb(30, 166, 154)!important;
    }
    
        li.incomplete .nav-arrow, .nav-pills.nav-wizard > li.incomplete:hover .nav-arrow{
        border-color: transparent transparent transparent rgb(238, 238, 238)!important;
    }
    
    /* Default Colors */
    .btn-primary, .btn-primary.disabled, .btn-primary.disabled.active, .btn-primary.disabled.focus, .btn-primary.disabled:active, .btn-primary.disabled:focus, .btn-primary.disabled:hover, .btn-primary[disabled], .btn-primary[disabled].active, .btn-primary[disabled].focus, .btn-primary[disabled]:active, .btn-primary[disabled]:focus, .btn-primary[disabled]:hover, fieldset[disabled] .btn-primary, fieldset[disabled] .btn-primary.active, fieldset[disabled] .btn-primary.focus, fieldset[disabled] .btn-primary:active, fieldset[disabled] .btn-primary:focus, fieldset[disabled] .btn-primary:hover, .btn.dropdown-toggle.btn-primary,.navbar-default .navbar-nav > li > a.btn-primary, .navbar-default .navbar-nav > li > span.btn-primary,.mobile-main-menu .sidebar-nav li a.btn-primary, .mobile-main-menu .sidebar-nav li span.btn-primary {
    	background-color: rgb(25, 42, 86);
        border-color: rgb(25, 42, 86);
        color: rgb(255, 255, 255);
    }
    .btn-primary:hover, .btn-primary:focus, .btn-primary:active,.btn-primary:active:focus, .btn-primary:active:hover, .nav > li > a.btn-primary:focus, .nav > li > a.btn-primary:hover,.btn-primary.active,.open > .dropdown-toggle.btn-primary, .btn-primary.active.focus, .btn-primary.active:focus, .btn-primary.active:hover, .btn-primary:active.focus, .open>.dropdown-toggle.btn-primary:hover, .open>.dropdown-toggle.btn-primary:focus, .open>.dropdown-toggle.btn-primary.focus,a.bg-primary:focus,a.bg-primary:hover, .panel-primary .panel-heading, .btn.dropdown-toggle.btn-primary:hover,.upload-form-field,.upload-form-field:hover,.upload-form-field:active:focus,.upload-form-field:before, .label-primary[href]:focus, .label-primary[href]:hover {        
		        background-color: rgba(25, 42, 86,0.95);
        border-color: rgb(25, 42, 86);
        color: rgb(255, 255, 255);
    }
	.panel-primary {
        background-color: #dddfe6;
		border-color: rgb(25, 42, 86);
	}
    .bg-primary,.progress-bar-primary,.module p.bg-primary,.label-primary,.badge-primary,.pricing_menu .title.bg-primary, .well .well.bg-primary, .module .well.bg-primary, .well .module.bg-primary,.tab-content .module.bg-primary,.tab-content .well.bg-primary {
        background-color: rgb(25, 42, 86);
        color: rgb(255, 255, 255);
    }
    .bg-primary .badge {
        background-color:rgb(255, 255, 255);
        color: rgb(25, 42, 86);
    }
    .btn-primary.btn-outline {
        background: transparent;
        color: rgb(25, 42, 86);
        transition: all 250ms ease-in-out 0ms;
    }
    .btn-primary.btn-outline:hover {
            background: rgba(25, 42, 86,0.1);
		color: rgb(25, 42, 86);
    }
    .alert-primary {
            background-color:rgba(25, 42, 86,0.7);
        border-color:rgba(25, 42, 86,0.2);
            color: rgba(255, 255, 255,0.9);
    }
	.alert-primary-subtle, .label-primary-subtle, .badge-primary-subtle {
		background-color: #d1d4dd;
		border-color: #d1d4dd;
		color: rgb(25, 42, 86);
		color: color-mix(in srgb, rgb(25, 42, 86) 50%, #ca1212 50%);
	}
    .btn.dropdown-toggle.btn-primary *, .btn-primary a {
        color: rgb(255, 255, 255);
    }
    .text-primary{
        color: rgb(25, 42, 86);
    }
    .btn-info, .btn-info.disabled, .btn-info.disabled.active, .btn-info.disabled.focus, .btn-info.disabled:active, .btn-info.disabled:focus, .btn-info.disabled:hover, .btn-info[disabled], .btn-info[disabled].active, .btn-info[disabled].focus, .btn-info[disabled]:active, .btn-info[disabled]:focus, .btn-info[disabled]:hover, fieldset[disabled] .btn-info, fieldset[disabled] .btn-info.active, fieldset[disabled] .btn-info.focus, fieldset[disabled] .btn-info:active, fieldset[disabled] .btn-info:focus, fieldset[disabled] .btn-info:hover, .btn.dropdown-toggle.btn-info,.navbar-default .navbar-nav > li > a.btn-info, .navbar-default .navbar-nav > li > span.btn-info,.mobile-main-menu .sidebar-nav li a.btn-info, .mobile-main-menu .sidebar-nav li span.btn-info {
		background-color: rgb(64, 115, 158);
        border-color: rgb(64, 115, 158);
        color: rgb(255, 255, 255);
    }
    .btn-info:hover, .btn-info:focus, .btn-info:active,.btn-info:active:focus, .btn-info:active:hover, .nav > li > a.btn-info:focus, .nav > li > a.btn-info:hover,.btn-info.active,.open > .dropdown-toggle.btn-info, .btn-info.active.focus, .btn-info.active:focus, .btn-info.active:hover, .btn-info:active.focus, .open>.dropdown-toggle.btn-info:hover, .open>.dropdown-toggle.btn-info:focus, .open>.dropdown-toggle.btn-info.focus,a.bg-info:focus,a.bg-info:hover, .panel-info .panel-heading, .btn.dropdown-toggle.btn-info:hover, .label-info[href]:focus, .label-info[href]:hover {
		        background-color: rgba(64, 115, 158,0.95);
        border-color: rgb(64, 115, 158);
        color: rgb(255, 255, 255);
    }
	.panel-info {
        background-color: #e2eaf0;
		border-color: rgb(64, 115, 158);
	}
    .bg-info,.progress-bar-info,.module p.bg-info,.label-info,.badge-info,.pricing_menu .title.bg-info, .well .well.bg-info, .module .well.bg-info, .well .module.bg-info,.tab-content .module.bg-info,.tab-content .well.bg-info {
        background-color: rgb(64, 115, 158);
        color: rgb(255, 255, 255);
    }
    .bg-info .badge {
        background-color:rgb(255, 255, 255);
        color: rgb(64, 115, 158);
    }
    .btn-info.btn-outline {
        background: transparent;
        color: rgb(64, 115, 158);
        transition: all 250ms ease-in-out 0ms;
    }
    .btn-info.btn-outline:hover {
            background: rgba(64, 115, 158,0.1);
		color: rgb(64, 115, 158);
    }
    .alert-info {
            background-color:rgba(64, 115, 158,0.7);
        border-color:rgba(64, 115, 158,0.2);
            color: rgba(255, 255, 255,0.9);
    }
	.alert-info-subtle, .label-info-subtle, .badge-info-subtle {
		background-color: #d9e3ec;
		border-color: #d9e3ec;
		color: rgb(64, 115, 158);
		color: color-mix(in srgb, rgb(64, 115, 158) 50%, #ca1212 50%);
	}
    .btn.dropdown-toggle.btn-info *, .btn-info a {
        color: rgb(255, 255, 255);
    }
    .text-info{
        color: rgb(64, 115, 158);
    }
    .btn-success, .btn-success.disabled, .btn-success.disabled.active, .btn-success.disabled.focus, .btn-success.disabled:active, .btn-success.disabled:focus, .btn-success.disabled:hover, .btn-success[disabled], .btn-success[disabled].active, .btn-success[disabled].focus, .btn-success[disabled]:active, .btn-success[disabled]:focus, .btn-success[disabled]:hover, fieldset[disabled] .btn-success, fieldset[disabled] .btn-success.active, fieldset[disabled] .btn-success.focus, fieldset[disabled] .btn-success:active, fieldset[disabled] .btn-success:focus, fieldset[disabled] .btn-success:hover, .btn.dropdown-toggle.btn-success,.navbar-default .navbar-nav > li > a.btn-success, .navbar-default .navbar-nav > li > span.btn-success,.mobile-main-menu .sidebar-nav li a.btn-success, .mobile-main-menu .sidebar-nav li span.btn-success {
		background-color: rgb(39, 60, 117);
        border-color: rgb(39, 60, 117);
        color: rgb(255, 255, 255);
    }
    .btn-success:hover, .btn-success:focus, .btn-success:active,.btn-success:active:focus, .btn-success:active:hover, .nav > li > a.btn-success:focus, .nav > li > a.btn-success:hover,.btn-success.active,.open > .dropdown-toggle.btn-success, .btn-success.active.focus, .btn-success.active:focus, .btn-success.active:hover, .btn-success:active.focus, .open>.dropdown-toggle.btn-success:hover, .open>.dropdown-toggle.btn-success:focus, .open>.dropdown-toggle.btn-success.focus,a.bg-success:focus,a.bg-success:hover, .panel-success .panel-heading, .btn.dropdown-toggle.btn-success:hover, .label-success[href]:focus, .label-success[href]:hover {        
		        background-color: rgba(39, 60, 117,0.95);
        border-color: rgb(39, 60, 117);
        color: rgb(255, 255, 255);
    }
    .panel-success {
        background-color: #dfe2ea;
        border-color: rgb(39, 60, 117);
    }
    .bg-success,.progress-bar-success,.module p.bg-success,.label-success,.badge-success,.pricing_menu .title.bg-success, .well .well.bg-success, .module .well.bg-success, .well .module.bg-success,.tab-content .module.bg-success,.tab-content .well.bg-success {
        background-color: rgb(39, 60, 117);
        color: rgb(255, 255, 255);
    }
    .bg-success .badge {
        background-color: rgb(255, 255, 255);
        color: rgb(39, 60, 117);
    }
    .btn-success.btn-outline {
        background: transparent;
        color: rgb(39, 60, 117);
        transition: all 250ms ease-in-out 0ms;
    }
    .btn-success.btn-outline:hover {
            background: rgba(39, 60, 117,0.1);
		color: rgb(39, 60, 117);
    }
    .alert-success {
            background-color:rgba(39, 60, 117,0.7);
        border-color:rgba(39, 60, 117,0.2);
            color: rgba(255, 255, 255,0.9);
    }
	.alert-success-subtle, .label-success-subtle, .badge-success-subtle {
		background-color: #d4d8e3;
		border-color: #d4d8e3;
		color: rgb(39, 60, 117);
		color: color-mix(in srgb, rgb(39, 60, 117) 50%, #ca1212 50%);
	}
    .btn.dropdown-toggle.btn-success *, .btn-success a {
        color: rgb(255, 255, 255);
    }
    .text-success{
        color: rgb(39, 60, 117);
    }
    .btn-warning, .btn-warning.disabled, .btn-warning.disabled.active, .btn-warning.disabled.focus, .btn-warning.disabled:active, .btn-warning.disabled:focus, .btn-warning.disabled:hover, .btn-warning[disabled], .btn-warning[disabled].active, .btn-warning[disabled].focus, .btn-warning[disabled]:active, .btn-warning[disabled]:focus, .btn-warning[disabled]:hover, fieldset[disabled] .btn-warning, fieldset[disabled] .btn-warning.active, fieldset[disabled] .btn-warning.focus, fieldset[disabled] .btn-warning:active, fieldset[disabled] .btn-warning:focus, fieldset[disabled] .btn-warning:hover, .btn.dropdown-toggle.btn-warning,.navbar-default .navbar-nav > li > a.btn-warning, .navbar-default .navbar-nav > li > span.btn-warning,.mobile-main-menu .sidebar-nav li a.btn-warning, .mobile-main-menu .sidebar-nav li span.btn-warning {
		background-color: rgb(225, 177, 44);
        border-color: rgb(225, 177, 44);
        color: rgb(255, 255, 255);
    }
    .btn-warning:hover, .btn-warning:focus, .btn-warning:active,.btn-warning:active:focus, .btn-warning:active:hover, .nav > li > a.btn-warning:focus, .nav > li > a.btn-warning:hover,.btn-warning.active,.open > .dropdown-toggle.btn-warning, .btn-warning.active.focus, .btn-warning.active:focus, .btn-warning.active:hover, .btn-warning:active.focus, .open>.dropdown-toggle.btn-warning:hover, .open>.dropdown-toggle.btn-warning:focus, .open>.dropdown-toggle.btn-warning.focus,a.bg-warning:focus,a.bg-warning:hover, .panel-warning .panel-heading, .btn.dropdown-toggle.btn-warning:hover, .label-warning[href]:focus, .label-warning[href]:hover {        
		        background-color: rgba(225, 177, 44,0.95);
        border-color: rgb(225, 177, 44);
        color: rgb(255, 255, 255);
    }
	.panel-warning {
        background-color: #fbf3df;
		border-color: rgb(225, 177, 44);
	}
    .bg-warning,.progress-bar-warning,.module p.bg-warning,.label-warning,.badge-warning,.pricing_menu .title.bg-warning, .well .well.bg-warning, .module .well.bg-warning, .well .module.bg-warning,.tab-content .module.bg-warning,.tab-content .well.bg-warning {
        background-color: rgb(225, 177, 44);
        color: rgb(255, 255, 255);
    }
    .bg-warning .badge {
        background-color: rgb(255, 255, 255);
        color: rgb(225, 177, 44);
    }
    .btn-warning.btn-outline {
        background: transparent;
        color: rgb(225, 177, 44);
        transition: all 250ms ease-in-out 0ms;
    }
    .btn-warning.btn-outline:hover {
            background: rgba(225, 177, 44,0.1);
		color: rgb(225, 177, 44);
    }
    .alert-warning {
            background-color:rgba(225, 177, 44,0.7);
        border-color:rgba(225, 177, 44,0.2);
            color: rgba(255, 255, 255,0.9);
    }
	.alert-warning-subtle, .label-warning-subtle, .badge-warning-subtle {
		background-color: #f9efd5;
		border-color: #f9efd5;
		color: rgb(225, 177, 44);
		color: color-mix(in srgb, rgb(225, 177, 44) 50%, #ca1212 50%);
	}
    .btn.dropdown-toggle.btn-warning *, .btn-warning a {
        color: rgb(255, 255, 255);
    }
    .text-warning {
        color: rgb(225, 177, 44);
    }
    .btn-danger, .btn-danger.disabled, .btn-danger.disabled.active, .btn-danger.disabled.focus, .btn-danger.disabled:active, .btn-danger.disabled:focus, .btn-danger.disabled:hover, .btn-danger[disabled], .btn-danger[disabled].active, .btn-danger[disabled].focus, .btn-danger[disabled]:active, .btn-danger[disabled]:focus, .btn-danger[disabled]:hover, fieldset[disabled] .btn-danger, fieldset[disabled] .btn-danger.active, fieldset[disabled] .btn-danger.focus, fieldset[disabled] .btn-danger:active, fieldset[disabled] .btn-danger:focus, fieldset[disabled] .btn-danger:hover, .btn.dropdown-toggle.btn-danger,.navbar-default .navbar-nav > li > a.btn-danger, .navbar-default .navbar-nav > li > span.btn-danger,.mobile-main-menu .sidebar-nav li a.btn-danger, .mobile-main-menu .sidebar-nav li span.btn-danger {
		background-color: rgb(194, 54, 22);
        border-color: rgb(194, 54, 22);
        color: rgb(255, 255, 255);
    }
    .btn-danger:hover, .btn-danger:focus, .btn-danger:active,.btn-danger:active:focus, .btn-danger:active:hover, .nav > li > a.btn-danger:focus, .nav > li > a.btn-danger:hover,.btn-danger.active,.open > .dropdown-toggle.btn-danger, .btn-danger.active.focus, .btn-danger.active:focus, .btn-danger.active:hover, .btn-danger:active.focus, .open>.dropdown-toggle.btn-danger:hover, .open>.dropdown-toggle.btn-danger:focus, .open>.dropdown-toggle.btn-danger.focus,a.bg-danger:focus,a.bg-danger:hover, .panel-danger .panel-heading, .btn.dropdown-toggle.btn-danger:hover, .label-danger[href]:focus, .label-danger[href]:hover {        
		        background-color: rgba(194, 54, 22,0.95);
        border-color: rgb(194, 54, 22);
        color: rgb(255, 255, 255);
    }
    .has-error .form-control {
        border-color: rgb(194, 54, 22);
    }
    .has-error .help-block:not(.form-field-help-block), .has-error ~ .help-block:not(.form-field-help-block),.has-error .help-block:not(.form-field-help-block) a, .has-error ~ .help-block:not(.form-field-help-block) a {
        background: rgb(194, 54, 22);
        color: rgb(255, 255, 255) !important;
    }
    .has-error .checkbox, .has-error .checkbox-inline, .has-error .control-label, .has-error .help-block, .has-error .radio, .has-error .radio-inline, .has-error.checkbox label, .has-error.checkbox-inline label, .has-error.radio label, .has-error.radio-inline label {
        color: rgb(194, 54, 22);
    }
	.panel-danger {
        background-color: #f6e1dc;
		border-color: rgb(194, 54, 22);
	}
    .bg-danger,.progress-bar-danger,.module p.bg-danger,.label-danger,.badge-danger,.pricing_menu .title.bg-danger, .well .well.bg-danger, .module .well.bg-danger, .well .module.bg-danger,.tab-content .module.bg-danger,.tab-content .well.bg-danger {
        background-color: rgb(194, 54, 22);
        color: rgb(255, 255, 255);
    }
    .bg-danger .badge {
        background-color: rgb(255, 255, 255);
        color: rgb(194, 54, 22);
    }
    .btn-danger.btn-outline {
        background: transparent;
        color: rgb(194, 54, 22);
        transition: all 250ms ease-in-out 0ms;
    }
    .btn-danger.btn-outline:hover {
            background: rgba(194, 54, 22,0.1);
		color: rgb(194, 54, 22);
    }
    .alert-danger {
            background-color:rgba(194, 54, 22,0.7);
        border-color:rgba(194, 54, 22,0.2);
            color: rgba(255, 255, 255,0.9);
    }
	.alert-danger-subtle, .label-danger-subtle, .badge-danger-subtle {
		background-color: #f3d7d0;
		border-color: #f3d7d0;
		color: rgb(194, 54, 22);
		color: color-mix(in srgb, rgb(194, 54, 22) 50%, #ca1212 50%);
	}	
    .btn.dropdown-toggle.btn-danger *, .btn-danger a {
        color: rgb(255, 255, 255);
    }
    .text-danger{
        color: rgb(194, 54, 22);
    }
    .btn-default, .tags a, .btn-default.disabled, .btn-default.disabled.active, .btn-default.disabled.focus, .btn-default.disabled:active, .btn-default.disabled:focus, .btn-default.disabled:hover, .btn-default[disabled], .btn-default[disabled].active, .btn-default[disabled].focus, .btn-default[disabled]:active, .btn-default[disabled]:focus, .btn-default[disabled]:hover, fieldset[disabled] .btn-default, fieldset[disabled] .btn-default.active, fieldset[disabled] .btn-default.focus, fieldset[disabled] .btn-default:active, fieldset[disabled] .btn-default:focus, fieldset[disabled] .btn-default:hover, .btn.dropdown-toggle.btn-default, #popover .mini_profile_pic,.navbar-default .navbar-nav > li > a.btn-default, .navbar-default .navbar-nav > li > span.btn-default,.mobile-main-menu .sidebar-nav li a.btn-default, .mobile-main-menu .sidebar-nav li span.btn-default {
		background-color: rgb(224, 224, 224);
        border-color: rgb(224, 224, 224);
        color: rgb(66, 66, 66);
    }
    .btn-default:hover, .btn-default:focus, .btn-default:active,.btn-default:active:focus, .btn-default:active:hover,.tags a:hover, .nav > li > a.btn-default:focus, .nav > li > a.btn-default:hover,.btn-default.active,.open > .dropdown-toggle.btn-default, .btn-default.active.focus, .btn-default.active:focus, .btn-default.active:hover, .btn-default:active.focus, .open>.dropdown-toggle.btn-default:hover, .open>.dropdown-toggle.btn-default:focus, .open>.dropdown-toggle.btn-default.focus,a.bg-default:focus,a.bg-default:hover, .panel-default .panel-heading, .member_accounts .panel-default > .panel-heading, .panel-default.categories-panel .panel-heading, .btn.dropdown-toggle.btn-default:hover, #popover .mini_profile_pic, .label-default[href]:focus, .label-default[href]:hover {        
		        background-color: rgba(224, 224, 224,0.95);
        border-color: rgb(224, 224, 224);
        color: rgb(66, 66, 66);
    }
    .sidemenu_panel .panel-default .panel_heading {
        background-color: rgb(224, 224, 224)!important;
        border-color: rgb(224, 224, 224)!important;
        color: rgb(66, 66, 66)!important;
    }
	.panel-default .panel-heading, .member_accounts .panel-default > .panel-heading, .panel-default.categories-panel .panel-heading {
				
		box-shadow: 0 0 1000px 0 rgba(66, 66, 66,0.02) inset;
		background-color: rgb(224, 224, 224);
	}
    .panel-default, .member_accounts .panel-default {
			
        background-color: rgba(224, 224, 224,0.15);
		border-color: #fcfcfc;
		border-color: color-mix(in srgb,rgb(224, 224, 224) 100%,rgba(224, 224, 224) 10%);
	}
	.member_admin_sidemenu .panel-default {
		background-color: transparent;
	}
    .bg-default,.progress-bar-default,.module p.bg-default,.label-default,.badge-default,.pricing_menu .title.bg-default, .well .well.bg-default, .module .well.bg-default, .well .module.bg-default,.tab-content .module.bg-default,.tab-content .well.bg-default {
        background-color: rgb(224, 224, 224);
        color: rgb(66, 66, 66);
    }
    .bg-default .badge {
        background-color: rgb(66, 66, 66);
        color: rgb(224, 224, 224);
    }
    .btn-default.btn-outline {
        background: transparent;
        color: rgb(224, 224, 224);
        transition: all 250ms ease-in-out 0ms;
    }
    .btn-default.btn-outline:hover {
            background: rgba(224, 224, 224,0.1);
		color: rgb(224, 224, 224);
    }
	.alert-default {
		background-color:rgb(224, 224, 224);
		border-color:rgb(224, 224, 224);
		color: rgb(66, 66, 66);
	}
	.alert-default-subtle, .label-default-subtle, .badge-default-subtle {
				background-color:rgba(224, 224, 224,0.5);
		border-color: rgba(224, 224, 224,0.5);
		color: rgb(66, 66, 66);
		color: color-mix(in srgb, rgb(66, 66, 66) 50%, #ca1212 50%);
	}	
    .btn.dropdown-toggle.btn-default *, .btn-default a {
        color: rgb(66, 66, 66);
    }
    .text-default{
        color: rgb(224, 224, 224);
    }
    .btn-secondary, .btn.dropdown-toggle.btn-secondary,.navbar-default .navbar-nav > li > a.btn-secondary, .navbar-default .navbar-nav > li > span.btn-secondary,.mobile-main-menu .sidebar-nav li a.btn-secondary, .mobile-main-menu .sidebar-nav li span.btn-secondary {
		background-color: #ca1212;
        border: 1px solid #ca1212;
        color: #f5f5f5;
    }
    .btn-secondary:hover, .btn-secondary:focus, .btn-secondary:active,.btn-secondary:active:focus, .btn-secondary:active:hover, .nav > li > a.btn-secondary:focus, .nav > li > a.btn-secondary:hover,.btn-secondary.active,.open > .dropdown-toggle.btn-secondary, .btn-secondary.active.focus, .btn-secondary.active:focus, .btn-secondary.active:hover, .btn-secondary:active.focus, .open>.dropdown-toggle.btn-secondary:hover, .open>.dropdown-toggle.btn-secondary:focus, .open>.dropdown-toggle.btn-secondary.focus,a.bg-secondary:focus,a.bg-secondary:hover,.btn.dropdown-toggle.btn-secondary:hover, .panel-secondary .panel-heading, .label-secondary[href]:focus, .label-secondary[href]:hover {        
		        background-color: rgba(,0.95);
        border-color: #ca1212;
        color: #f5f5f5;
    }
    .bg-secondary,.progress-bar-secondary,.module p.bg-secondary,.module p.bg-secondary:not(.fr-box.fr-basic .fr-element p),.label-secondary,.badge-secondary,.pricing_menu .title.bg-secondary, .well .well.bg-secondary, .module .well.bg-secondary, .well .module.bg-secondary,.tab-content .module.bg-secondary,.tab-content .well.bg-secondary {
        background-color: #ca1212;
        color: #f5f5f5;
    }
    .bg-secondary .badge {
        background-color:#f5f5f5;
        color: #ca1212;
    }
    .btn-secondary.btn-outline {
        background: transparent;
        color: #ca1212;
        transition: all 250ms ease-in-out 0ms;
    }
    .btn-secondary.btn-outline:hover {
            background: rgba(,0.1);
		color: #ca1212;
    }
	.panel-secondary {
        background-color: #d9d9d9;
		border-color: #ca1212;
	}
	.alert-secondary {
		background-color:#ca1212;
		border-color:#ca1212;
		color: #f5f5f5;
	}
	.alert-secondary-subtle, .label-secondary-subtle, .badge-secondary-subtle {
				background-color:rgba(,0.8);
		border-color: rgba(,0.5);
		color: #f5f5f5;
	}
	.btn-outline {
		-webkit-backdrop-filter: blur(5px);
		backdrop-filter: blur(5px);
	}
	.btn-body, .btn-body.disabled, .btn-body.disabled.active, .btn-body.disabled.focus, .btn-body.disabled:active, .btn-body.disabled:focus, .btn-body.disabled:hover, .btn-body[disabled], .btn-body[disabled].active, .btn-body[disabled].focus, .btn-body[disabled]:active, .btn-body[disabled]:focus, .btn-body[disabled]:hover, fieldset[disabled] .btn-body, fieldset[disabled] .btn-body.active, fieldset[disabled] .btn-body.focus, fieldset[disabled] .btn-body:active, fieldset[disabled] .btn-body:focus, fieldset[disabled] .btn-body:hover, .btn.dropdown-toggle.btn-body,.navbar-default .navbar-nav > li > a.btn-body, .navbar-default .navbar-nav > li > span.btn-body,.mobile-main-menu .sidebar-nav li a.btn-body, .mobile-main-menu .sidebar-nav li span.btn-body {
		background-color: #f5f5f5;
		border: 1px solid #f5f5f5;
		color: #ca1212;
	}
	.btn-body:hover, .btn-body:focus, .btn-body:active,.btn-body:active:focus, .btn-body:active:hover, .nav > li > a.btn-body:focus, .nav > li > a.btn-body:hover,.btn-body.active,.open > .dropdown-toggle.btn-body, .btn-body.active.focus, .btn-body.active:focus, .btn-body.active:hover, .btn-body:active.focus, .open>.dropdown-toggle.btn-body:hover, .open>.dropdown-toggle.btn-body:focus, .open>.dropdown-toggle.btn-body.focus,a.bg-body:focus,a.bg-body:hover, .panel-body .panel-heading, .btn.dropdown-toggle.btn-body:hover, .label-body[href]:focus, .label-body[href]:hover {        
				background-color: rgba(#f5f5f5,0.95);
		border: 1px solid #f5f5f5;
		color: #ca1212;
	}	
	.btn.btn-body.dropdown-toggle * {
		color: #ca1212	
	}
	.btn-body.dropdown-toggle + ul li, .daterangepicker .ranges {
		color: #333;
	}
    .bg-body {
        background: #f5f5f5;
        color: #ca1212;
    }
    .bg-content-box {
        background: rgb(255, 255, 255);
        color: rgb(34, 34, 34);
    }
    .bg-content-box-border {
        background: rgb(234, 234, 234);
    }
    .btn.dropdown-toggle.btn-secondary *, .btn-secondary a {
        color: #f5f5f5;
    }
    .text-secondary {
        color: #ca1212;
    }
	.text-body {
		color: #f5f5f5;
	}
    .feature-post #post-content .alert-secondary.btn-block, .feature-search .img_section .alert-secondary.btn-block, .search_result .img_section  .alert-secondary {
		border-radius: 10px;
        background-color: rgba(41, 41, 41,0.2);
    }

    /* Footer Newsletter Row */
    .newsletter_row .alert {
        color: rgb(255, 255, 255);
    }
    .newsletter_row {
        background-color: rgb(234, 234, 234);
        color: rgb(255, 255, 255);
    }
    .newsletter_row input[type="submit"],.newsletter_footer_button {
            background-color: rgba(39, 60, 117,0.97);
        color: rgb(255, 255, 255);
        border-color: rgb(39, 60, 117);
    }
    .newsletter_row input[type="submit"]:hover,.newsletter_row input[type="submit"]:focus,.newsletter_footer_button:hover,.newsletter_footer_button:focus {
        background-color: rgb(39, 60, 117);
        color: rgb(255, 255, 255);
    }
    .newsletter_button_left {
            border-right: 1px solid rgba(255, 255, 255,0.2);
    }
    .newsletter_button_right {
        border-left: 1px solid rgba(255, 255, 255,0.2);
    }
    .newsletter_row small.help-block {
        background: rgb(255, 255, 255);
        margin-top: -5px;
        float: left;
        padding: 8px;
        border-radius: 1px;
        color: rgb(234, 234, 234);
        text-transform: capitalize;
    }
    .newsletter_row .has-success .checkbox,.newsletter_row .has-error .checkbox{
        color: rgb(255, 255, 255);
    }
    @media only screen and (max-width: 767px) {
        .newsletter_button_right,.newsletter_button_left{
            border: none;
            margin: 5px 0;
        }
    }

    /* Font Sizes */

    .navbar-default .navbar-nav > li > a, .navbar-default .navbar-nav > li > span {
        font-size: 16px;
    }
    .header .logo {
        font-size: 32px;
    }
    .homepage_title h1, .homepage_settings h1 {
		letter-spacing: -1px;
        font-size: 68px;
					margin-bottom: 30px;
				    }
    @media only screen and (max-width: 768px) {
        .homepage_title h1, .homepage_settings h1 {margin-bottom: 15px;}
    }	
    .homepage_settings h2 {
        font-size: 28px;
    }

    .ui-rangeSlider-bar{
        background: rgb(194, 54, 22)!important;
    }

    
    
    @media only screen and (max-width: 1024px){
        .modal {margin-top: 40px;}
    }
    @media only screen and (max-width: 768px){
        .modal {margin-top: 60px;}
    }

    /* Calendar Styles */

    #cal-slide-content {
        color: rgb(66, 66, 66)!important;
        background-color: rgb(224, 224, 224)!important;
        -webkit-box-shadow: none!important;
        box-shadow: none!important;
    }
    #cal-slide-content a.event-item {
        color: rgb(66, 66, 66)!important;
        font-weight:bold!important;
    }
    #cal-slide-content a.event-item small {
        display: inline-block;
    }
    .cal-month-box, .cal-year-box, .cal-week-box {
        border: 1px solid rgb(234, 234, 234)!important;
    }
    .cal-year-box .row-fluid, .cal-month-box .cal-row-fluid {
        border-bottom: 1px solid rgb(234, 234, 234)!important;
    }
    .cal-year-box [class*="span"], .cal-month-box [class*="cal-cell"] {
        border-right: 1px solid rgb(234, 234, 234)!important;
    }
    .cal-year-box .row-fluid, .cal-row-fluid, #cal-day-box .cal-day-hour:nth-child(odd) {
        background-color: #f5f5f5!important;
    }
    .cal-month-day span:not(.pull-right):not(.events-count-label):not(.events-label) {
        color: rgb(66, 66, 66)!important;
    }
    .cal-day-today span[data-cal-date] {
        color: #ca1212!important;
    }
    .cal-year-box .row-fluid [class*="span"]:last-child, .cal-month-box .cal-row-fluid [class*="cal-cell"]:last-child {
        border: 0!important;
    }
    .cal-row-head {
        background: rgb(255, 255, 255)!important;
    }
    .day-highlight:hover, .day-highlight {
        background-color: rgb(234, 234, 234)!important;
    }
    .cal-event-list .event.pull-left {
        background-color: #ca1212!important;
        opacity: 0.4;
        margin-top: 7px!important;
    }
    .cal-day-today {
        background-color: rgb(234, 234, 234)!important;
    }
    #cal-day-tick {
        border: 1px solid rgb(234, 234, 234)!important;
        background-color: rgb(234, 234, 234)!important;
    }
    .cal-day-weekend span[data-cal-date]{
        color: #ca1212!important;
    }
        .rsDefault, .rsDefault .rsOverflow, .rsDefault .rsSlide, .rsDefault .rsVideoFrameHolder, .rsDefault .rsThumbs {
		border-radius: 10px;
        background: rgb(0, 0, 0)!important;
    }
	.img_section .no-radius-bottom + .alert-secondary .rsDefault .rsSlide, .img_section .no-radius-bottom + .alert-secondary  .rsDefault .rsOverflow {
		border-radius:0;
	}
    
    #first_container .favorite, #first_container .fa.favorite {
        color: rgb(66, 66, 66);
        background: rgb(224, 224, 224);
        border: 1px solid rgb(224, 224, 224);
        white-space:nowrap!important;
		height:24px;
		padding:0 6px;
		border-radius:8px;
    }
    #first_container .favorite span, #first_container .fa.favorite span {
        font-family: 'Inter';
        white-space:nowrap!important;
    }
    #first_container .favoriteActive:not(.favorite.comments-count-badge), #first_container .fa.favoriteActive:not(.favorite.comments-count-badge .fa) {
        color: rgb(194, 54, 22);
    }
        #first_container .favorite::after, #first_container .fa.favorite::after {
        font-family: 'Inter';
        margin-left: 3px;
    }
    #first_container .favorite span, #first_container .fa.favorite span{
        padding-left: 4px;
        font-family: 'Inter';
        font-size: 11px;
		letter-spacing:.5px;
		top:-1px;
		position:relative;
		font-weight:700;		
    }
	#first_container .favorite span:empty, #first_container .fa.favorite span:empty {
		padding: 0;
	}
	#first_container .favorite .bookmark-number, #first_container .fa.favorite .bookmark-number {
		padding: 1px 0;
		border-radius: 100px;
		display: inline-block;
		font-weight: bold;
		min-width: 15px;
		font-size: .8em;
		vertical-align: bottom;
		height: 15px;
		line-height: 13px;
		margin-left: 3px;
		text-align: center;
	}
    #first_container .favorite.favoriteActive .bookmark-number:not(.comments-count-badge .bookmark-number), #first_container .fa.favorite.favoriteActive .bookmark-number {
        background: rgb(194, 54, 22);
		color: #fff;
    }
    
    span.checkbox_value::after {
        content: ', ';
    }

    span.checkbox_value:last-child::after {
        content: '';
    }
        #first_container .member-profile-tabs .profile-tabs-nav {
        overflow-x: auto;
        overflow-y: hidden;
        display: flex;
        flex-direction: row
    }

    #first_container .member-profile-tabs .profile-tabs-nav > li * {
        white-space: nowrap !important
    }

    .member-profile-tabs .profile-tabs-nav::-webkit-scrollbar {
        display: none
    }

    .member-profile-tabs .profile-tabs-nav {
        scrollbar-width: none
    }

    .member-profile-tabs .tabs-container {
        display: flex;
        align-items: center;
        border-radius:8px 8px 0 0;
    }
    .member-profile-tabs .tabs-container > ul {
        border: none;
    }
    .member-profile-tabs .scroll-arrow {
        display: none;
        cursor: pointer;
        z-index: 2;
        padding: 0 15px;
        background-color: rgb(224, 224, 224);
        color: rgb(66, 66, 66);
        height: 41px;
        line-height: 42px;
        margin-top: 2px;
        margin-left: 5px;
        border-radius:4px;
    }

    .member-profile-tabs .scroll-arrow.left-arrow {
        margin-right: -6px;
    }

    .member-profile-tabs .scroll-arrow.right-arrow {
        margin-left: -10px;
        margin-right: 5px;
    }
    
    .member_results .grid_element{
	position:relative;
	overflow:hidden;
	display: inline-block;
	width:100%;
}
.member_results .grid_element::before {
	position: absolute;
	top: 24px;
	text-align: center;
	width: 200px;
	left: -62px;
	transform: rotate(-45deg);
	-webkit-transform: rotate(-45deg);
	z-index: 1;
	line-height: 1.2em;
	padding: 6px 0;
	font-weight: bold;
	letter-spacing: 1px;
}
@media only screen and (max-width: 767px) {
	.member_results .grid-container > hr {
		border-color: transparent;
	}
	.member_results .grid_element{
		overflow:visible;
	}
	.member_results .grid_element::before {
		top: -19px!important;
		transform: rotate(0deg);
		-webkit-transform: rotate(0deg);
		font-size: 10px !important;
		letter-spacing: 0;
		width: auto;
		padding: 3px 6px;
	}
}



                .member_results.level_3 .grid_element {
                    border-style: solid;
                    border-radius:0px;border-width:4px;border-color:rgb(208, 161, 127); }			
                .member_results.level_3 .grid_element::before {
					border-bottom-left-radius:0!important;
                    border-radius:0px;color: #fff ;background-color:rgb(208, 161, 127);font-size:16px;content:'Featured ';					
                }
				.member_results.level_3 .grid_element {
					padding:10px;
				}				
                @media only screen and (max-width: 767px) {
                    .member_results.level_3 .grid_element::before {
                    left:-4px;}}    .popover .popover-content img,.member_results .info_window img,.member_results .search_result_image, .featured-member-image img, .recent-member-image img, .member-review-image img, .member-profile-header > div:not(.member-badges) img, .review_photo, .contact-image, .member_result > div > div img, .member_sidebar .member_admin_sidemenu .img-thumbnail, .current-photo-container img, .current-logo-container img, .author-snapshot .search_result_image, .saved-member {
        border-radius: 1000px!important;
    }
    
        @media only screen and (max-width: 767px) {
        body #first_container {height: 0 !important;overflow: hidden!important;}
    }
    

    /*  Homepage Sections Background Color Logic */

    
    .homepage-section-1 {
        padding: 40px 0 0px;
    }

    
    .homepage-section-2 {
        padding: 40px 0 40px;
    }

    
    .homepage-section-3 {
        padding: 40px 0 40px;
    }

    
    .homepage-section-4 {
        padding: 40px 0 40px;
    }

    
    .homepage-section-5 {
        padding: 40px 0 40px;
    }

    
    .homepage-section-6 {
        padding: 40px 0 40px;
    }

    
    .homepage-section-7 {
        padding: 40px 0 40px;
    }

    
    .homepage-section-8 {
        padding: 40px 0 40px;
    }

    
    .homepage-section-9 {
        padding: 40px 0 40px;
    }

    
    .homepage-section-10 {
        padding: 40px 0 40px;
    }

    
    .homepage-section-11 {
        padding: 40px 0 40px;
    }

    
    .homepage-section-12 {
        padding: 40px 0 40px;
    }

    
    .homepage-section-13 {
        padding: 40px 0 40px;
    }

    
    .homepage-section-14 {
        padding: 40px 0 40px;
    }

    
    .homepage-section-15 {
        padding: 40px 0 40px;
    }

    
    /* Additional Settings */

    
    /* Streaming Widgets Title Settings */

    .streaming-title {
        text-align: center;
        font-size: 48px;
		line-height:1.5em;
            font-weight: 600;
                font-family: 'Inter';
            padding-bottom: 50px;
    }
	
	@media only screen and (max-width: 990px) {
		.streaming-title {
			line-height:1.1em;
		}
	}

            .streaming-title + hr {
        display: none;
    }
    
    .homepage-join-module .module h2:first-of-type {
        color: rgb(62, 62, 62);
    }

    .homepage-join-module .module{
        background: rgb(250, 250, 250);
        border-color: rgb(238, 238, 238);
    }

    .homepage-about-module .module h2:first-of-type {
        color: rgb(62, 62, 62);
    }

    .homepage-about-module .module{
        background: rgb(250, 250, 250);
        border-color: rgb(238, 238, 238);

	}

	.the-post-description > :is(h2, h3, h4, h5):not(:first-child) {
		font-weight: 600;
		margin-top: 20px;
	}
	
	/* Keep: Ensure ul/ol respect padding and margins */
	.the-post-description > :is(ul, ol) {
		display: flow-root;
	}
	.the-post-description li {
		margin-bottom: 8px;
	}

    
        .write_comment_container, .tab-content, .well:not(.well .well):not(.module .well):not(.tab-content .well):not(.well.make-connection):not(.slick-slide .well), .module:not(.module .module):not(.well .module):not(.tab-content .module):not(.search_box .module):not(.posted-by-snippet), .panel, .pic:not(.slick-slide .pic), .member_accounts > .account-form-box {
        box-shadow: 0 8px 8px -4px #0000001a,0 4px 4px -4px #0000001a;
    }
    
    .img-circle, .img-rounded.img-circle, .img-circle img, .img-rounded.img-circle img, img.fr-dib.img-circle, img.fr-dib.img-rounded.img-circle {
        border-radius:1000px!important;
    }

    .img-rounded img, img.fr-dib.img-rounded{
        border-radius: 10px!important;
    }
        .homepage-sections .content-container.custom-homepage-content > .container, .homepage-sections .content-container > .container:has([class*="homepage_content_"]) {
        max-width: 100%;
        padding: 0;
        margin: 0;
        width: 100%;
    }
    
    /* Google Translate Module */
        .skiptranslate{font-size:0}
    .goog-te-gadget-simple{border:1px solid #ccc;border-radius:4px;box-shadow:0 1px 1px rgba(0,0,0,0.075) inset;color:#555}
    .skiptranslate.goog-te-gadget span,img.goog-te-gadget-icon{display:none!important}
    .goog-te-gadget .goog-te-combo{margin-bottom:-4px}
    .skiptranslate.goog-te-gadget select{border:1px solid #ddd;border-radius:3px;font-size:12px;padding:2px 4px;width:100%;background:#fff;margin:0;height:30px;line-height:30px;display:block;color:#555;box-shadow:inset 0 1px 1px rgba(0,0,0,.075)}
    @media only screen and (max-width: 1100px) {
        .skiptranslate:not(.skiptranslate[style="display: none;"]){height:39px}
        .skiptranslate:not(.skiptranslate[style="display: none;"]) ~ .header{margin-top:10px!important}
        .skiptranslate:not(.skiptranslate[style="display: none;"]) ~ .announcement-bar{margin-top:10px}
        .skiptranslate:not(.skiptranslate[style="display: none;"]) ~ .announcement-bar ~ .header{margin-top:0!important}
        .skiptranslate:not(.skiptranslate[style="display: none;"]) ~ .header .mobile-main-menu{top:89px!important;height:calc(100% - 90px)!important}
        .skiptranslate:not(.skiptranslate[style="display: none;"]) ~ .header .navbar{top:39px}
        .skiptranslate:not(.skiptranslate[style="display: none;"]) ~ #first_container .member_sidebar.open{top: 89px;}
    }
    @media only screen and (max-width: 767px) {
        .skiptranslate:not(.skiptranslate[style="display: none;"]) ~ .announcement-bar.hidden-xs ~ .header{margin-top:10px!important}
    }

        /* Streaming modules: Card View (streaming_info_display = card_view).
       Converts the .pic hover-reveal tiles into flat cards: image on top,
       body below with title/meta/button. Placed last in this style block so
       source order beats the earlier .pic rules at equal specificity. */
    .pic {
        display: flex;
        flex-direction: column;
        height: 100% !important;
        background-size: 0 0 !important;
        background-color: rgb(255, 255, 255);
        border: 1px solid rgb(234, 234, 234);
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0,0,0,0.06);
        animation: none;
        transform: translateZ(0);
        will-change: transform;
        transition: box-shadow 0.2s ease-out, transform 0.2s ease-out;
    }
    .pic:hover {
        transform: translateY(-3px) translateZ(0);
        box-shadow: 0 6px 16px rgba(0,0,0,0.10);
    }
    .pic *,
    .pic *::before,
    .pic *::after {
        transition: none;
    }
        .pic::before {
        content: "";
        display: block;
        width: 100%;
        aspect-ratio: 16 / 9;
        background-image: inherit;
        background-size: cover;
        background-position: center center;
        background-repeat: no-repeat;
        background-color: #ededed;
        flex: 0 0 auto;
    }
    @supports not (aspect-ratio: 1) {
        .pic::before {
            height: 0;
            padding-top: 56.25%;
        }
    }
        .pic .pic-caption,
    .pic:hover .pic-caption {
        position: relative;
        z-index: 2;
        pointer-events: none;
        transform: none !important;
        transition: none;
        height: auto;
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
        row-gap: 10px;
        opacity: 1;
        padding: 14px 16px 16px;
        text-align: left;
        color: rgb(34, 34, 34);
        background: none;
    }
    .pic .pic-caption a,
    .pic .pic-caption .btn {
        pointer-events: auto;
    }
    .pic .pic-caption .pic-title,
    .pic:hover .pic-title {
        height: auto;
        overflow: visible;
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        line-height: 1.3;
        transition: none;
    }
    .pic .pic-caption p {
        display: block !important;
        margin: 0;
        font-size: 13px;
        opacity: 0.85;
    }
    .pic .pic-caption .streaming-meta-chips {
        display: flex !important;
        flex-wrap: wrap;
        justify-content: flex-start;
        gap: 6px;
        margin-bottom: 4px;
    }
    .pic .pic-caption .streaming-meta-chips > .label {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        font-size: 11px;
        font-weight: 600;
        border-radius: 999px;
        white-space: normal;
        text-align: left;
    }
    .pic .pic-caption .streaming-meta-chips > span:not(.label) {
        flex: 1 1 100%;
    }
    .pic .pic-caption hr {
        display: none;
    }
        .pic .pic-caption .view-more {
        position: static !important;
        order: 99;
        margin-top: auto;
        width: 100%;
        display: block;
        height: 38px;
        padding: 8px 14px !important;
        font-size: 14px !important;
        line-height: 20px !important;
        border-radius: 8px !important;
    }
    .pic .homepage-link-element {
        z-index: 1;
    }
    .pic .homepage-link-element.hidden-xs {
        display: block !important;
    }
    .view-all-btn-desktop {
        top: 18px;
    }
    /* Items are col-sm-6 col-md-N: no width below 768px, where a flex item shrink-wraps instead of filling */
    @media (min-width: 768px) {
        .homepage-sections .col-md-12[class*="slick"]:not(.slick-initialized) {
            display: flex;
            flex-wrap: wrap;
            row-gap: 20px;
        }
        .homepage-sections .col-md-12[class*="slick"]:not(.slick-initialized) > [class*="col-"] {
            display: flex;
            flex-direction: column;
            float: none;
            margin-bottom: 0;
        }
    }
    .slick-list {
        padding-top: 6px !important;
        padding-bottom: 24px !important;
        margin-top: -6px !important;
        margin-bottom: -24px !important;
    }
    .homepage-sections .slick-track {
        display: flex;
    }
    .homepage-sections .slick-slide {
        display: flex;
        flex-direction: column;
        height: auto;
        float: none;
    }
    .homepage-sections .slick-slide .pic {
        height: 100% !important;
    }
    
    
</style>

<!--GOOGLE TAG MANAGER CODE-->    <style>
.announcement-bar {
    background-color: ;
    color: ;
    font-size: 30px;
    font-family: Array;
    text-align: left;
    line-height: 1.1em;
    position: relative;
}

		


.announcement-bar .btnAnnouncement {
    background-color: ;
    color: ;
    vertical-align: middle;
	line-height:1em;
	font-weight:bold;
}

.announcement-close-btn {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: ;
    font-size: max(30px, 24px);
    font-weight: bold;
    cursor: pointer;
    padding: 0;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0.7;
    transition: opacity 0.3s ease;
}

.announcement-close-btn:hover {
    opacity: 1;
}

.announcement-bar.hidden,
.announcement-bar-closed #announcementBar {
    display: none;
}

@media (max-width: 1100px) {

			.announcement-bar {
        margin-top: 50px;			z-index:8;
		}
	
    body #announcementBar + .header {
        margin-top: 0;
    }

}


@media (max-width: 992px) {
    .btnAnnouncement {
        margin-top: 10px;
    }
    
    .announcement-close-btn {
        right: 10px;
        font-size: 20px;
    }
}




</style>
        <div class='announcement-bar vpad ' id="announcementBar">
        <div class="container">
                                </div>
            </div>

<div class="header">
            <div class="container">
			<div class="row header-main-row">
				<style type='text/css'> .logo-text:has(.logo_title:empty) {
	display:none
} </style><div id="website_logo" class="col-md-5 xs-nopad xs-hpad sm-text-center xs-bmargin header-left-container">
			<a class="logo logo-image inline-block vpad sm-nopad sm-tmargin" href="home.php" title="StitchShe">
			<img width="442" height="120" src="https://stitchshe.directoryup.com/images/logo-1790645318-9085.png" alt="StitchShe">
		</a>
		<div class="clearfix"></div>
</div>
									<style type='text/css'> body input.tt-hint,body input.form-control.normal-autosuggest-input.tt-query {
	background-color: white !important;
}
.mini-nav:not(:has(li)) {
	display: none!important;
}
/* Parent Container - Main List */
.mini-nav li:has(ul) {
	position: relative;
	border-radius: 8px 8px 0 0;
}
.mini-nav > li:has(ul) {
	padding-left: 0;
	padding-right: 0;
	background: rgb(250, 250, 250);
}
.mini-nav > li:has(ul) > a:not(.btn), .mini-nav > li:has(ul) > span {
	padding: 10px 15px;
	margin: 0!important;
}
.mini-nav > li:hover:has(ul), .mini-nav > li:hover:has(ul) {
	box-shadow: 0 -1px 3px rgba(#bc4e4e,0.25);
}
/* Parent Links */
.mini-nav > li > a:not(.btn), .mini-nav > li > span:not(.btn) {
	display:inline-block;
	border-radius: 8px 8px 0 0;
}
.mini-nav > li:hover > a:not(.btn), .mini-nav > li:hover > span {
	background: rgb(250, 250, 250);
	display: inline-block;
	position: relative;
	z-index: 1000;
}
/* First Level Dropdowns */
.mini-nav li ul {
	background: rgb(250, 250, 250);
	box-shadow: 0 0px 3px rgba(#bc4e4e,0.25), 0 5px 5px 5px rgba(#bc4e4e,0.05);
	text-align: left;
	display: none;
	border-radius: 0 8px 8px 8px;
	list-style: none;
	padding: 10px;
	position: absolute;
	white-space: nowrap;
	min-width: 130%;
	width: auto;
	top: 100%;
	left: 0;
	z-index: 999;
	margin-top: -1px;
}
.mini-nav li:hover > ul {
	display: block;
}
/* First Level Dropdown Items */
.mini-nav li ul li {
	position: relative;
	display: block;
	width: 100%;
}
.mini-nav li ul li a, .mini-nav li ul li span {
	font-size: 12.95px !important;
	display: block;
	font-weight: 400;
	padding: 8px 12px;
	border-radius: 8px;
	text-decoration: none;
	width: 100%;
}
.mini-nav li ul li a:hover, .mini-nav li ul li span:hover {
	box-shadow: 0 0 0 25px rgba(#bc4e4e,0.05) inset;
}
/* Second Level Dropdowns */
.mini-nav li ul li ul {
	display: none;
	position: absolute;
	top: 0;
	left: 100%;
	margin: 0;
	border-radius: 8px;
}
.mini-nav li ul li:hover > ul {
	display: block;
}
/* Edge Positioning - Last Child Dropdowns */
.mini-nav > li:last-child ul {
	right: 0;
	left: auto;
	border-radius: 8px 0 8px 8px;
}
.mini-nav > li:last-child ul li ul {
	right: 100%;
	left: auto;
}
/* Flex Spacing Utility */
.mini-nav.mini-nav-flex-spaced {
	display: flex;
	justify-content: space-between;
	align-items: center;
	flex-wrap: wrap;
	row-gap: 0;
}
.mini-nav.mini-nav-flex-spaced > li {
	flex: none;
	padding: 0;
	margin: 2px 0;
	order: 2;
}
.mini-nav.mini-nav-flex-spaced > li.header-member-account-links,
.mini-nav:has(li ul) > li.header-member-account-links {
	order: 1;
	margin-left: auto;
	width: 100%;
	margin-bottom: 10px;
}
.logged-in-member-header .mini-nav.mini-nav-flex-spaced.list-inline > li {
	line-height: 1em;
	min-height: 0;
}
@media (min-width: 992px) {
	.header-main-row {
		display: flex;
		align-items: center;
		flex-wrap: wrap;
	}
}
@media (max-width: 991px) {
	.mini-nav.mini-nav-flex-spaced {
		justify-content: center;
	}
	.mini-nav.mini-nav-flex-spaced > li {
		margin-left: 5px !important;
		margin-right: 5px !important;
	}
} </style><div class="col-md-7 text-right sm-text-center header-right-container nolpad xs-hpad">
            <ul class="mini-nav  nobmargin list-inline xs-nopad xs-tmargin tpad">
            <li class='bmargin xs-nomargin'><span id='link427'  class='bmargin bold'> 0987654323</span></li><li class='bmargin xs-nomargin'><a href='contact-us.php' id='link428'  class='fpad-sm bold'><i class="fa fa-envelope-o fa-fw"></i> Contact</a></li><li class='bmargin xs-nomargin'><a href='login.php' id='link429'  class='fpad-sm bold'><i class="fa fa-sign-in fa-fw"></i> Login</a></li><li class='bmargin norpad xs-vmargin lmargin'><a href='checkout/2' id='link430'  class='btn btn_get_listed '><i class='bi bi-plus-circle fa-fw'></i> Boutique & Tailorls – Join Today</a></li>        </ul>
            <div class="clearfix"></div>
    </div>
				            </div>
        </div>
        <style type='text/css'> .mobile-main-menu .hasChildren span a {
	padding: 0px;
}

.user_sidebar > img {
	width: 32px;
	height: 32px;
	position: absolute;
	z-index: 10;
	border-radius: 100px;
	top: -1px;
	object-fit: cover;
	left: -10px;
	background: rgb(224, 224, 224);
}
#member_sidebar_toggle img+.fa {
	display: none;
}
.main_menu, .user_sidebar, .compact-mobile-search {
	padding: 5px 8px;
	margin-right:0;
	min-height: 33.0333px;
	min-width: 38.116px;	
}
.main_menu i, .user_sidebar i {
	font-size: 16px;
}
.navbar-nav li {
	float: none!Important;
}
.navbar-default{
	-webkit-transition: all .6s ease-in-out;
	-moz-transition: all .6s ease-in-out;
	-o-transition: all .6s ease-in-out;
	transition: all .6s ease-in-out;
}
.transparent_menu {
		background-color: rgba(25, 42, 86,0.95)!important;
}
@media only screen and (max-width: 991px) {
	#popover {display: none}
}
@media only screen and (max-width: 1100px){
	.mobile-main-menu{display:block!important}
	.navbar-toggle {display: block}
	#bs-main_menu .nav {display: none!important}
}
.mobile-main-menu {
	position: fixed;
	height: calc(100% - 50px)!important;
	width: 250px;
	background: rgb(25, 42, 86);
	z-index: 99999;
	right: -250px;
	top: 50px;
	display: none;
	-webkit-transition: all .6s ease-in-out;
	-moz-transition: all .6s ease-in-out;
	-o-transition: all .6s ease-in-out;
	transition: all .6s ease-in-out;
	overflow-y: auto!important;
	overflow-x: hidden!important;
}
.mobile-main-menu ul li i {
	color: rgb(255, 255, 255);
	cursor: pointer;
	float: right;
	padding: 13px;
}
.mobile-main-menu.opened{
	right: 0px!important;
}
.mobile-main-menu ul li a, .mobile-main-menu ul li span {
	display: inline-block;
	float: left;
	-webkit-touch-callout: none;
	-webkit-user-select: none;
	-khtml-user-select: none;
	-moz-user-select: none;
	-ms-user-select: none;
	user-select: none;
	padding: 10px 0px;
	width: 80%;
	width: calc(100% - 40px);
}
.mobile-main-menu .sidebar-nav li ul {
	height: 0px;
	overflow: hidden;
	list-style: none;
	color: rgb(255, 255, 255);
	padding-left: 10px;
}
.mobile-main-menu .sidebar-nav li.sub_open > ul{
	height: 100%;
}
.mobile-main-menu ul.sidebar-nav {
	position: absolute;
	width: 250px;
	margin: 0;
	padding: 0;
	list-style: none;
	font-size: 14px;
}
.mobile-main-menu .sidebar-nav > li {
	display: block;
	line-height: 20px;
	padding: 0 15px 0 20px;
}
.mobile-main-menu .sidebar-nav li a, .mobile-main-menu .sidebar-nav li span {
	text-decoration: none;
	color: rgb(255, 255, 255);
	padding-left:10px;
}
.mobile-main-menu .sidebar-nav li a i, .mobile-main-menu .sidebar-nav li span i {
	display: none;
}

	@media only screen and (max-width: 991px) {
		.header .website-search {
			display: none;
			position: fixed;
			top: 50px;
			background: rgb(250, 250, 250);
			width: 100%;
			padding: 20px;
			left: 0;
			z-index: 9999;
			box-shadow: 0px 15px 30px 0px rgba(0, 0, 0, 0.1);
		}
		.header .website-search input[type="submit"] {
			margin-bottom:0!important;
			vertical-align: top;
		}
	}
	@media only screen and (min-width: 992px) {
		.header .website-search {
			display: block!important;
		}
	}
 </style><div class="mobile-main-menu">
	<ul class="sidebar-nav">
		<li class=''><a href='home.php' id='link420'>Home</a></li><li class=''><a href='/CloneBD-Site-58413/categories.php' id='link426'>Categories</a><ul><li class=''><a href='/bespoke-tailoring' id='link433'>Bespoke Tailoring</a><ul><li class=''><a href='/blouse-tailoring' id='link438'>Blouse Tailoring</a></li><li class=''><a href='/salwar-suit-tailoring' id='link439'>Salwar & Suit Tailoring</a></li><li class=''><a href='/gowns' id='link440'>Gowns</a></li></ul></li><li class=''><a href='/bridal-haute-couture' id='link434'>Bridal & Haute Couture</a><ul><li class=''><a href='/bridal-blouses' id='link447'>Bridal Blouses</a></li><li class=''><a href='/bridal-lehengas' id='link448'>Bridal Lehengas</a></li></ul></li><li class=''><a href='/aari-zardozi-embroidery' id='link435'>Aari & Zardozi Embroidery</a><ul><li class=''><a href='/maggam-motif-embroidery' id='link443'>Maggam & Motif Embroidery</a></li><li class=''><a href='/border-needlework' id='link444'>Border Needlework</a></li></ul></li><li class=''><a href='/express-alterations' id='link436'>Express Alterations</a><ul><li class=''><a href='/fitting-resizing' id='link441'>Fitting & Resizing</a></li><li class=''><a href='/fasteners-repairs' id='link442'>Fasteners & Repairs</a></li></ul></li><li class=''><a href='/ready-made-boutique' id='link437'>Ready-Made Boutique</a><ul><li class=''><a href='/coord-sets-suits' id='link445'>Coord Sets & Suits</a></li><li class=''><a href='/festive-ensembles' id='link446'>Festive Ensembles</a></li></ul></li></ul></li><li class=''><a href='search_results.php' id='link421'>Search Directory</a></li><li class=''><a href='/blog' id='link423'>Website Blog</a></li><li class=''><a href='/about-us' id='link424'>About Us</a></li><li class=''><span id='link457'> Media Galleries</span><ul><li class=''><a href='/photo-albums' id='link459'>Photo Albums</a></li></ul></li><li class=''><a href='/articles' id='link458'>Articles</a></li><li class=''><a href='/jobs' id='link456'>Job</a></li>	</ul>
</div>
<nav class="navbar navbar-default lockedonscroll">
	<div class="container container-fluid">

		<div class="navbar-header">
						<div class="mobile_website_logo">
				<a href="home.php" title="StitchShe" class="visible-xs">
										<img width="200" height="200" src="https://stitchshe.directoryup.com/images/noun-de6eae-photo-9886-small.webp" alt="StitchShe">
									</a>
			</div>
						<button type="button" class="navbar-toggle collapsed main_menu" data-toggle="collapse" aria-label="main_menu">
								<i class="fa fa-bars fa-fw"></i>
							</button>

			
			
		</div>


		<div class="tablet-menu collapse navbar-collapse nopad" id="bs-main_menu">
			<ul class="tablet-menu-ul nav navbar-nav nav-justified">
				<li class=''><a href='home.php' id='link420'>Home</a></li><li class=''><a href='/CloneBD-Site-58413/categories.php' id='link426'>Categories</a><ul><li class=''><a href='/bespoke-tailoring' id='link433'>Bespoke Tailoring</a><ul><li class=''><a href='/blouse-tailoring' id='link438'>Blouse Tailoring</a></li><li class=''><a href='/salwar-suit-tailoring' id='link439'>Salwar & Suit Tailoring</a></li><li class=''><a href='/gowns' id='link440'>Gowns</a></li></ul></li><li class=''><a href='/bridal-haute-couture' id='link434'>Bridal & Haute Couture</a><ul><li class=''><a href='/bridal-blouses' id='link447'>Bridal Blouses</a></li><li class=''><a href='/bridal-lehengas' id='link448'>Bridal Lehengas</a></li></ul></li><li class=''><a href='/aari-zardozi-embroidery' id='link435'>Aari & Zardozi Embroidery</a><ul><li class=''><a href='/maggam-motif-embroidery' id='link443'>Maggam & Motif Embroidery</a></li><li class=''><a href='/border-needlework' id='link444'>Border Needlework</a></li></ul></li><li class=''><a href='/express-alterations' id='link436'>Express Alterations</a><ul><li class=''><a href='/fitting-resizing' id='link441'>Fitting & Resizing</a></li><li class=''><a href='/fasteners-repairs' id='link442'>Fasteners & Repairs</a></li></ul></li><li class=''><a href='/ready-made-boutique' id='link437'>Ready-Made Boutique</a><ul><li class=''><a href='/coord-sets-suits' id='link445'>Coord Sets & Suits</a></li><li class=''><a href='/festive-ensembles' id='link446'>Festive Ensembles</a></li></ul></li></ul></li><li class=''><a href='search_results.php' id='link421'>Search Directory</a></li><li class=''><a href='/blog' id='link423'>Website Blog</a></li><li class=''><a href='/about-us' id='link424'>About Us</a></li><li class=''><span id='link457'> Media Galleries</span><ul><li class=''><a href='/photo-albums' id='link459'>Photo Albums</a></li></ul></li><li class=''><a href='/articles' id='link458'>Articles</a></li><li class=''><a href='/jobs' id='link456'>Job</a></li>			</ul>
		</div>
	</div>
</nav>
<!--CSS IF MENU IS FIXED TOP-->

</div>
<div class="clearfix"></div>
<!-- Begin  Content -->
<main role="main" id="main-content">
<div id="first_container" class="content-container fr-view">
        <div class="container">
                        <div class="clearfix body-content"></div>
        <style type='text/css'> 	.body-content {margin:0px;}
	#first_container {
		background-position: center center;
	background-repeat: no-repeat;
	position: relative;
			background-attachment: fixed;
				background-size: cover;
		}


.search_box,.homepage_settings .center-block {
float:
	none!important;
}

/* Rules for devices that do not support Fixed */
@supports (-webkit-touch-callout: none) and (-webkit-overflow-scrolling: touch) {
  #first_container { background-attachment: scroll !important; }
}
/* Blanket fallback: all touch contexts */
@media (any-hover: none) and (any-pointer: coarse) {
  #first_container { background-attachment: scroll !important; }
  @supports not (-webkit-overflow-scrolling: touch) {
    /* Non-iOS touch (e.g., Android) → allow fixed again */
    #first_container { background-attachment: fixed !important; }
  }
}
/* Accessibility & print quality */
@media (prefers-reduced-motion: reduce) {
  #first_container { background-attachment: scroll !important; }
}
@media print {
  #first_container { background-attachment: scroll !important; }
}

@media only screen and (max-width: 768px) {
	#first_container {
		background-position: center center;
			}
	.homepage_title,.homepage_settings h2,.search_box {
		float:none!important;
	}
			#first_container {
		background-image:none;
		}
	}

[class^="homepage-section-"]:empty {
	display: none;
}
.primary-hero-content .search_box, .secondary-hero-content  .search_box {
	width: 100%;
}
.homepage_settings:has(.secondary-hero-content) {
	display: flex;
	align-items: center;
	flex-wrap: wrap;
}
.homepage_settings:has(.secondary-hero-content) > * {
	order: 10;
}

 </style></div></div> <!-- closes header container -->

<!-- 1. Bootstrap Icons CDN & Google Fonts -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@1,600;1,700&display=swap" rel="stylesheet">

<!-- 2. Fully Responsive CSS -->
<style>
/* Base & Desktop Styles */
.hero-editorial {
    width: 100% !important;
    max-width: 100% !important;
    padding: 50px 25px 30px !important;
    background: linear-gradient(180deg, #fdf8f7 0%, #ffffff 100%) !important;
    font-family: 'Plus Jakarta Sans', sans-serif !important;
    box-sizing: border-box !important;
}

.hero-pill-badge {
    display: inline-block !important;
    background: #ffebe9 !important;
    color: #9c1c24 !important;
    font-size: 11px !important;
    font-weight: 700 !important;
    letter-spacing: 0.6px !important;
    padding: 6px 14px !important;
    border-radius: 50px !important;
    border: 1px solid #ffd5d1 !important;
    margin-bottom: 12px !important;
    line-height: 1.4 !important;
}

.hero-editorial-title {
    font-size: 38px !important;
    font-weight: 800 !important;
    line-height: 1.25 !important;
    color: #1f1f1f !important;
    margin-bottom: 15px !important;
}

.italic-serif-accent {
    font-family: 'Playfair Display', Georgia, serif !important;
    font-style: italic !important;
    font-weight: 700 !important;
    color: #8c1d40 !important;
}

.hero-editorial-subtitle {
    font-size: 15px !important;
    color: #555555 !important;
    line-height: 1.6 !important;
    margin-bottom: 22px !important;
}

/* Search Box Container */
.hero-search-bar-card {
    background: #ffffff !important;
    padding: 8px 12px !important;
    border-radius: 14px !important;
    box-shadow: 0 10px 30px rgba(140, 29, 64, 0.08) !important;
    border: 1px solid #f0e6e6 !important;
    margin-bottom: 15px !important;
}

.hero-search-input, .hero-city-select {
    border: none !important;
    outline: none !important;
    box-shadow: none !important;
    font-size: 14px !important;
    padding: 10px 8px !important;
    background: transparent !important;
    color: #333 !important;
    width: 100% !important;
}

.btn-search-wine {
    background: #8c1d40 !important;
    color: #ffffff !important;
    font-weight: 700 !important;
    font-size: 14px !important;
    border-radius: 10px !important;
    padding: 11px 18px !important;
    border: none !important;
    transition: all 0.3s ease !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 6px !important;
    cursor: pointer !important;
    width: 100% !important;
}

.btn-search-wine:hover {
    background: #6e1531 !important;
    color: #ffffff !important;
    box-shadow: 0 6px 16px rgba(140, 29, 64, 0.3) !important;
}

/* Image Showcase */
.hero-visual-wrapper img {
    width: 100% !important;
    max-height: 400px !important;
    object-fit: cover !important;
    border-radius: 18px !important;
    box-shadow: 0 12px 35px rgba(0,0,0,0.1) !important;
}

/* Stat Cards */
.hero-stats-row {
    margin-top: 25px !important;
}

.hero-stat-card {
    display: flex !important;
    align-items: center !important;
    gap: 12px !important;
    background: #ffffff !important;
    padding: 14px 14px !important;
    border-radius: 14px !important;
    border: 1px solid #f2eded !important;
    box-shadow: 0 4px 12px rgba(0,0,0,0.03) !important;
    height: 100% !important;
    box-sizing: border-box !important;
}

.hero-stat-icon-box {
    width: 44px !important;
    min-width: 44px !important;
    height: 44px !important;
    border-radius: 10px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    font-size: 20px !important;
    flex-shrink: 0 !important;
}

.hero-stat-number {
    font-size: 16px !important;
    font-weight: 800 !important;
    color: #1a1a1a !important;
    line-height: 1.2 !important;
    white-space: nowrap !important;
}

.hero-stat-label {
    font-size: 11px !important;
    color: #666666 !important;
    margin: 2px 0 0 0 !important;
    line-height: 1.3 !important;
}

/* Icon Box Colors */
.bg-danger-box { background: #fee2e2 !important; color: #dc2626 !important; }
.bg-warning-box { background: #fef3c7 !important; color: #d97706 !important; }
.bg-success-box { background: #dcfce7 !important; color: #16a34a !important; }
.bg-primary-box { background: #e0e7ff !important; color: #4338ca !important; }

/* 📱 MOBILE SPECIFIC RESPONSIVE OVERRIDES (< 768px) */
@media (max-width: 767px) {
    .hero-editorial {
        padding: 24px 12px 20px !important;
    }
    .hero-pill-badge {
        font-size: 9.5px !important;
        padding: 5px 10px !important;
        letter-spacing: 0.3px !important;
    }
    .hero-editorial-title {
        font-size: 23px !important;
        line-height: 1.28 !important;
        margin-bottom: 12px !important;
    }
    .hero-editorial-subtitle {
        font-size: 13px !important;
        line-height: 1.5 !important;
        margin-bottom: 16px !important;
    }
    .hero-stats-row {
        margin-top: 16px !important;
    }
    /* Mobile Stat Cards: Compact Vertical Center Layout */
    .hero-stat-col {
        padding-left: 5px !important;
        padding-right: 5px !important;
        margin-bottom: 10px !important;
    }
    .hero-stat-card {
        flex-direction: column !important;
        text-align: center !important;
        justify-content: center !important;
        padding: 12px 6px !important;
        gap: 6px !important;
    }
    .hero-stat-icon-box {
        width: 36px !important;
        min-width: 36px !important;
        height: 36px !important;
        font-size: 17px !important;
        border-radius: 8px !important;
        margin: 0 auto !important;
    }
    .hero-stat-number {
        font-size: 14px !important;
        white-space: nowrap !important;
        word-break: normal !important;
    }
    .hero-stat-label {
        font-size: 10px !important;
        line-height: 1.2 !important;
        word-break: normal !important;
    }
    .hero-visual-wrapper {
        margin-top: 20px !important;
    }
}
</style>

<!-- 3. Fully Responsive HTML Structure -->
<section class="hero-editorial">
    <div class="container-fluid" style="max-width: 1240px; margin: 0 auto; padding: 0;">
        <div class="row align-items-center" style="margin: 0;">
            
            <!-- Left Content & Search -->
            <div class="col-md-7 col-xs-12" style="padding: 0 10px;">
                <div>
                    <span class="hero-pill-badge">
                        <i class="bi bi-patch-check-fill text-danger"></i> 100% EXCLUSIVELY FOR WOMEN'S BESPOKE ATTIRE
                    </span>
                </div>
                
                <h1 class="hero-editorial-title">
                    Celebrating the Art of <span class="italic-serif-accent">Female Tailoring</span> & Bespoke Craft.
                </h1>
                
                <p class="hero-editorial-subtitle">
                    From bespoke bridal blouses and lehengas to hand-embroidered artisanal dupattas for women. Meet verified women artisans crafting clothes made just for you.
                </p>

                <!-- Search Widget -->
                
                    <style type='text/css'> /* ========================================================
   DIRECTORYUP / STITCHSHE RESPONSIVE FIXES
   ======================================================== */

/* 1. Prevent Horizontal Scrollbar on Mobile */
html, body {
    overflow-x: hidden !important;
    max-width: 100% !important;
}

/* 2. Hero Section & Container Responsive Fix */
.hero-section, 
.homepage-hero, 
section.hero {
    width: 100% !important;
    padding: 30px 15px !important;
    box-sizing: border-box !important;
}

/* 3. Hero Layout (Flex/Grid Wrap for Mobile & Tablet) */
@media (max-width: 991px) {
    /* Main Hero Row stacks vertically */
    .hero-section .row,
    .homepage-hero .row {
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
    }

    .hero-section .col-md-6,
    .hero-section .col-lg-6,
    .homepage-hero .col-md-6 {
        width: 100% !important;
        max-width: 100% !important;
        text-align: center !important;
    }

    /* Hero Main Image */
    .hero-section img,
    .homepage-hero img {
        width: 100% !important;
        max-width: 500px !important;
        height: auto !important;
        margin-top: 25px !important;
        border-radius: 16px !important;
    }

    /* Hero Heading Scaling */
    .hero-section h1, 
    .homepage-hero h1 {
        font-size: 28px !important;
        line-height: 1.3 !important;
    }
}

/* 4. Search Box Mobile Responsiveness */
.search-box-wrapper, 
.search-container,
div[class*="search"] {
    max-width: 100% !important;
    box-sizing: border-box !important;
}

div[class*="search"] input {
    width: 100% !important;
    box-sizing: border-box !important;
}

div[class*="search"] button,
div[class*="search"] .btn {
    width: 100% !important;
    box-sizing: border-box !important;
}

/* 5. Bottom 4 Stats Cards (1400+, 35000+...) Responsive Grid */
@media (max-width: 768px) {
    /* Mobile-ல் 4 Boxes 2x2 ஆக அல்லது 1 column-ஆக அழகாக மாறும் */
    .stats-row, 
    .features-row,
    .row.justify-content-center {
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 12px !important;
        margin: 20px 0 !important;
    }

    .stats-row > div,
    .features-row > div {
        flex: 1 1 calc(50% - 12px) !important; /* 2 boxes per row on mobile */
        min-width: 140px !important;
        padding: 12px !important;
        box-sizing: border-box !important;
    }
}

@media (max-width: 480px) {
    .stats-row > div,
    .features-row > div {
        flex: 1 1 100% !important; /* Full width on very small screens */
    }

    .hero-section h1, 
    .homepage-hero h1 {
        font-size: 24px !important;
    }
}
 </style><div class="module">
    <h3>Search Website</h3>

    <?php
    $siteSearchAction = (stripos($_SERVER['REQUEST_URI'] ?? '', '/CloneBD-Site-58413') !== false)
        ? '/CloneBD-Site-58413/sitesearch'
        : '/sitesearch';
    ?>
    <form class="form website-search" action="<?= $siteSearchAction ?>" method="get">
        <div class="input-group md-autosuggest bmargin">
            <span class="input-group-addon"><i class="fa fa-search"></i></span>
            <input type="text" class="form-control global_search md-autosuggest-input" id="keyword"
                   placeholder="Search by Keyword" name="q" value="">
        </div>
        <div class="form-group nobmargin">
            <button type="submit" class="btn btn-primary btn-block">Search Now</button>
        </div>
    </form>
</div>
               
            </div>

            <!-- Right Hero Image Showcase -->
            <div class="col-md-5 col-xs-12 hero-visual-wrapper text-center" style="padding: 0 10px;">
                <img src="https://stitchshe.directoryup.com/images/banner.png" alt="Master Tailor at Work">
            </div>

        </div>

        <!-- 4 Stat Cards Row (Perfect 2x2 grid on mobile & 4 in a row on Desktop) -->
        <div class="row hero-stats-row" style="margin-left: -5px; margin-right: -5px;">
            
            <div class="col-md-3 col-sm-6 col-xs-6 hero-stat-col">
                <div class="hero-stat-card">
                    <div class="hero-stat-icon-box bg-danger-box">
                        <i class="bi bi-person-hearts"></i>
                    </div>
                    <div>
                        <div class="hero-stat-number">1,400+</div>
                        <p class="hero-stat-label">Verified Artisans</p>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6 col-xs-6 hero-stat-col">
                <div class="hero-stat-card">
                    <div class="hero-stat-icon-box bg-warning-box">
                        <i class="bi bi-scissors"></i>
                    </div>
                    <div>
                        <div class="hero-stat-number">35,000+</div>
                        <p class="hero-stat-label">Outfits Handcrafted</p>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6 col-xs-6 hero-stat-col">
                <div class="hero-stat-card">
                    <div class="hero-stat-icon-box bg-success-box">
                        <i class="bi bi-star-fill"></i>
                    </div>
                    <div>
                        <div class="hero-stat-number">4.95 / 5</div>
                        <p class="hero-stat-label">Avg Satisfaction</p>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6 col-xs-6 hero-stat-col">
                <div class="hero-stat-card">
                    <div class="hero-stat-icon-box bg-primary-box">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <div>
                        <div class="hero-stat-number">Zero Men's</div>
                        <p class="hero-stat-label">Exclusively for Women</p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>


<?php if (!empty($searchQuery)): ?>
<!-- Dynamic Live Search Results Section Powered by BD API -->
<section id="search-results-section" style="background:#fdf6f6; padding: 40px 0; border-top: 1px solid #f0dede; border-bottom: 2px solid #e5c3c3;">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; margin-bottom: 25px; border-bottom: 2px solid #ecd5d5; padding-bottom: 15px;">
                    <div>
                        <h2 class="nomargin bold" style="color: #900c3f; font-size:26px;">
                            <i class="fa fa-search"></i> Search Results for &ldquo;<?= htmlspecialchars($searchQuery) ?>&rdquo;
                        </h2>
                        <p class="text-muted" style="margin: 6px 0 0 0; font-size:14px;">
                            Found <strong><?= count($liveMembers) ?></strong> verified artisan(s) / boutique(s) via Live BD API
                        </p>
                    </div>
                    <div>
                        <a href="home.php" class="btn btn-default" style="font-weight:600;">
                            <i class="fa fa-times text-danger"></i> Clear Search
                        </a>
                    </div>
                </div>
            </div>
            <div class="clearfix"></div>
            <div class="col-md-12">
                <?php if (empty($liveMembers)): ?>
                    <div class="alert alert-warning text-center" style="padding: 35px 20px; font-size:16px; border-radius:8px;">
                        <i class="fa fa-search fa-3x text-muted" style="display:block; margin-bottom:12px;"></i>
                        No verified boutiques or tailors found matching &ldquo;<strong><?= htmlspecialchars($searchQuery) ?></strong>&rdquo;.<br>
                        <span class="text-muted" style="font-size:14px;">Try searching for <em>Bridal, Aari, Chennai, Blouse, Bespoke</em>, etc.</span><br>
                        <a href="home.php" class="btn btn-primary" style="margin-top:15px;"><i class="fa fa-arrow-left"></i> View All Tailors</a>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($liveMembers as $m): ?>
                            <div class="col-xs-12 col-sm-6 col-md-4 bmargin">
                                <div class="well" style="min-height: 230px; box-shadow: 0 4px 15px rgba(0,0,0,0.06); border-radius: 8px; border:1px solid #e8dbdb; background:#fff; padding:16px;">
                                    <div class="row">
                                        <div class="col-xs-4 nopad text-center">
                                            <img class="img-rounded" loading="lazy" width="90" height="90" alt="<?= htmlspecialchars($m['name']) ?>" src="<?= htmlspecialchars($m['image']) ?>" style="object-fit:cover; width:90px; height:90px; border-radius:8px; border:2px solid #ecd5d5; box-shadow:0 2px 6px rgba(0,0,0,0.08);">
                                            <div class="star_rating small text-warning" style="margin-top:8px; color:#f39c12; font-size:12px;">
                                                <i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i>
                                            </div>
                                        </div>
                                        <div class="col-xs-8">
                                            <h4 class="bold nomargin" style="color:#222; font-size:16px; line-height:1.3;"><?= htmlspecialchars($m['name']) ?></h4>
                                            <p class="small bold" style="margin:4px 0 2px 0; color:#ca1212;"><?= htmlspecialchars($m['company']) ?></p>
                                            <p class="small text-muted" style="margin:2px 0;"><i class="fa fa-map-marker text-danger"></i> <?= htmlspecialchars($m['location'] ?: 'India') ?></p>
                                            <?php if (!empty($m['phone'])): ?>
                                                <p class="small" style="margin:2px 0;"><a href="tel:<?= htmlspecialchars($m['phone']) ?>" style="color:#337ab7; font-weight:600;"><i class="fa fa-phone"></i> <?= htmlspecialchars($m['phone']) ?></a></p>
                                            <?php endif; ?>
                                            <p class="small text-muted" style="margin-top:6px; line-height:1.35;"><?= htmlspecialchars(mb_strimwidth($m['description'], 0, 75, '...')) ?></p>
                                            <button type="button" class="btn btn-xs btn-primary btn-block view-member-modal-trigger" style="margin-top:8px;" data-member='<?= htmlspecialchars(json_encode($m), ENT_QUOTES, 'UTF-8') ?>'>
                                                <i class="fa fa-id-card-o"></i> View Details
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<div class="homepage-sections fr-view">
            <div class="content-container custom-homepage-content homepage-section-1">
            <div class="container">
                            </div>
        </div>
        <div class="homepage-section-2"><div class="clearfix"></div>
<div id="popular-categories" class="content-container top-level-category-stream">
	<div class="clearfix"></div>
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                                    <a href="home.php#popular-categories" class="view-all-btn-desktop hidden-xs btn btn-info">
                        View All
                    </a>
                                <h2 class="nomargin sm-text-center streaming-title" style="color: rgb(41, 41, 41)">
                    Search Popular Categories                    
                </h2>
                <hr>
            </div>
			<div class="clearfix"></div>
<div class="row">
<div class="col-md-12 slickTopCategories">
    <div class="top-category-single col-sm-6 col-md-4 text-center bmargin bpad">
                     <div class="pic lazyloader" data-src="https://stitchshe.directoryup.com/images/hero_women_tailoring_1.jpg">
                    <span class="pic-caption bottom-to-top" onclick>
                <h3 class="pic-title bmargin">
                    Aari & Zardozi Embroidery  
                </h3>
                <hr>
                <a alt="Aari & Zardozi Embroidery" title="Aari & Zardozi Embroidery" href="home.php?q=Aari#search-results-section" title="Aari & Zardozi Embroidery" class="btn btn-secondary fpad-lg vpad view-more">
                    View Category
                </a>
            </span>
			<a aria-label="View Category" alt="Aari & Zardozi Embroidery" title="Aari & Zardozi Embroidery" href="home.php?q=Aari#search-results-section" class="homepage-link-element "></a>
        </div>
    </div>
    <div class="top-category-single col-sm-6 col-md-4 text-center bmargin bpad">
                     <div class="pic lazyloader" data-src="https://stitchshe.directoryup.com/images/f2ef9054-d715-4e98-8699-69c9309da28a.png">
                    <span class="pic-caption bottom-to-top" onclick>
                <h3 class="pic-title bmargin">
                    Bespoke Tailoring  
                </h3>
                <hr>
                <a alt="Bespoke Tailoring" title="Bespoke Tailoring" href="home.php?q=Bespoke#search-results-section" title="Bespoke Tailoring" class="btn btn-secondary fpad-lg vpad view-more">
                    View Category
                </a>
            </span>
			<a aria-label="View Category" alt="Bespoke Tailoring" title="Bespoke Tailoring" href="home.php?q=Bespoke#search-results-section" class="homepage-link-element "></a>
        </div>
    </div>
    <div class="top-category-single col-sm-6 col-md-4 text-center bmargin bpad">
                     <div class="pic lazyloader" data-src="https://stitchshe.directoryup.com/images/images-17.jpg">
                    <span class="pic-caption bottom-to-top" onclick>
                <h3 class="pic-title bmargin">
                    Bridal & Haute Couture  
                </h3>
                <hr>
                <a alt="Bridal & Haute Couture" title="Bridal & Haute Couture" href="home.php?q=Bridal#search-results-section" title="Bridal & Haute Couture" class="btn btn-secondary fpad-lg vpad view-more">
                    View Category
                </a>
            </span>
			<a aria-label="View Category" alt="Bridal & Haute Couture" title="Bridal & Haute Couture" href="home.php?q=Bridal#search-results-section" class="homepage-link-element "></a>
        </div>
    </div>
    <div class="top-category-single col-sm-6 col-md-4 text-center bmargin bpad">
                     <div class="pic lazyloader" data-src="https://stitchshe.directoryup.com/images/images-10.jpg">
                    <span class="pic-caption bottom-to-top" onclick>
                <h3 class="pic-title bmargin">
                    Express Alterations  
                </h3>
                <hr>
                <a alt="Express Alterations" title="Express Alterations" href="home.php?q=Alteration#search-results-section" title="Express Alterations" class="btn btn-secondary fpad-lg vpad view-more">
                    View Category
                </a>
            </span>
			<a aria-label="View Category" alt="Express Alterations" title="Express Alterations" href="home.php?q=Alteration#search-results-section" class="homepage-link-element "></a>
        </div>
    </div>
    <div class="top-category-single col-sm-6 col-md-4 text-center bmargin bpad">
                     <div class="pic lazyloader" data-src="https://stitchshe.directoryup.com/images/images-11_1.jpg">
                    <span class="pic-caption bottom-to-top" onclick>
                <h3 class="pic-title bmargin">
                    Ready-Made Boutique  
                </h3>
                <hr>
                <a alt="Ready-Made Boutique" title="Ready-Made Boutique" href="home.php?q=Boutique#search-results-section" title="Ready-Made Boutique" class="btn btn-secondary fpad-lg vpad view-more">
                    View Category
                </a>
            </span>
			<a aria-label="View Category" alt="Ready-Made Boutique" title="Ready-Made Boutique" href="home.php?q=Boutique#search-results-section" class="homepage-link-element "></a>
        </div>
    </div>
</div>
    <div class="clearfix"></div>
            <div class="col-md-6">
            <a href="home.php#popular-categories" class="btn btn-lg btn-info btn-block visible-xs-block">View All</a>
        </div>
    </div>
</div>
</div>
</div>
    	    <script type="text/javascript" src="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/slick-carousel/1.8.1/slick.min.js"></script>
        <link rel="stylesheet" type="text/css" href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/slick-carousel/1.8.1/slick.min.css"/>
                <script>
        $('.slickTopCategories').slick({
            infinite: true,
            slidesToShow: 3,
            slidesToScroll: 1,
            prevArrow: '<button aria-label="Scroll Left" type="button" class="slick-prev-fa"><i class="fa fa-angle-left" aria-hidden="true"></i></button>',
            nextArrow: '<button aria-label="Scroll Right" type="button" class="slick-next-fa"><i class="fa fa-angle-right" aria-hidden="true"></i></button>',
            rtl: false,
            responsive: [
                {
                    breakpoint: 9999,
                    settings: {
                        slidesToShow: 3,
                        infinite: true,
                        
                    }
                },
                /* slick applies a bucket when width < breakpoint, so these must be the Bootstrap
                   tier values themselves to line up with col-md-* (992) and col-sm-* (768) */
                {
                    breakpoint: 992,
                    settings: {
                        slidesToShow: 2,
                        slidesToScroll: 1
                    }
                },
                {
                    breakpoint: 768,
                    settings: {
                        slidesToShow: 1,
                        slidesToScroll: 1,
                        dots: true,
                        arrows: false
                    }
                },
                {
                    breakpoint: 480,
                    settings: {
                        slidesToShow: 1,
                        slidesToScroll: 1,
                        dots: true,
                        arrows: false
                    }
                }
            ]
        });
        </script>
    </div>
        <div class="homepage-section-3"><style type='text/css'> .display-recent-members .recent-member {
	vertical-align:top;
}
.recent-member-image {
	height:112px;
}
.recent-member-image img {
	max-height:112px;
}
.recent-member.smaller-image img {
	max-height: 100px;
}
.recent-member-info p {
	min-height:75px;
}
.streaming-recent-member-stars.stars-with-image .the-rating-text{
	display:block;
}
.streaming-recent-member-stars .the-average-rating{
	display:none;
}
.streaming-recent-member-stars .the-star-icons {
	letter-spacing: -1px;
}
.streaming-recent-member-stars .the-review-count {
  font-size: 11px;
}
.streaming-recent-member-stars .star_rating {
    white-space: nowrap;
}
 </style>    <div class="clearfix"></div>
    <div class="content-container">
        <div class="clearfix"></div>
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                                            <a href="home.php#recent-members" class="view-all-btn-desktop hidden-xs btn btn-info">
                            View All
                        </a>
                                        <h2 class="nomargin sm-text-center bold streaming-title" style="color: rgb(0, 0, 0)">
                        Our Newest Boutique & Tailorls                    </h2>
                    <hr>
                </div>
                <div class="clearfix"></div>
                <div id="recent-members" class="grid-container display-recent-members ">
                    <div class="row">
                        <div class="slickMembers col-md-12">
    <?php foreach ($allMembers as $m): ?>
        <div class="col-xs-12 col-sm-6 col-md-3 member recent-member smaller-image">
            <div class="well">
                <a class="h4 bold bmargin inline-block notranslate view-member-modal-trigger" title="<?= htmlspecialchars($m['name']) ?> - View Listing" href="javascript:void(0);" data-member='<?= htmlspecialchars(json_encode($m), ENT_QUOTES, 'UTF-8') ?>'>
                    <?= htmlspecialchars($m['name']) ?>
                </a>
                <div class="clearfix fpad-sm nobpad"></div>
                <div class="col-xs-4 nopad text-center recent-member-image">
                    <a class="view-member-modal-trigger" title="<?= htmlspecialchars($m['name']) ?> - View Listing" href="javascript:void(0);" data-member='<?= htmlspecialchars(json_encode($m), ENT_QUOTES, 'UTF-8') ?>'>
                        <img class="img-rounded center-block" loading="lazy" width="400" height="400" alt="<?= htmlspecialchars($m['name']) ?>" src="<?= htmlspecialchars($m['image']) ?>" style="object-fit:cover; width:100%; height:80px; border-radius:6px; box-shadow:0 2px 4px rgba(0,0,0,0.1);">
                    </a>
                    <div class="star_rating small streaming-recent-member-stars stars-with-image" style="line-height:1em;margin-top: 4px;">
                        <small><span class="the-star-icons" style="color:#f39c12;"><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i></span></small>
                    </div>
                </div>
                <div class="col-xs-8 norpad small recent-member-info">
                    <p>
                        <strong style="color:#ca1212; display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?= htmlspecialchars($m['company']) ?></strong>
                        <?= htmlspecialchars(mb_strimwidth($m['description'], 0, 55, '...')) ?>
                        <span class="tmargin bold center-block">
                            Located in
                        </span>
                        <?= htmlspecialchars($m['location'] ?: 'India') ?>
                    </p>
                    <button type="button" class="tmargin btn btn-sm btn-primary btn-block view-member-modal-trigger" data-member='<?= htmlspecialchars(json_encode($m), ENT_QUOTES, 'UTF-8') ?>'>
                        View Listing
                    </button>
                </div>
                <div class="clearfix"></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
</div><div class="clearfix"></div>
                        <div class="col-md-6">
                            <a href="home.php#recent-members" class="btn btn-lg btn-info btn-block visible-xs-block">
                                View All
                            </a>
                        </div>
                                    </div>
                <div class="clearfix"></div>
            </div>
        </div>
    </div>

        	    <script type="text/javascript" src="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/slick-carousel/1.8.1/slick.min.js"></script>
        <link rel="stylesheet" type="text/css" href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/slick-carousel/1.8.1/slick.min.css"/>
                <script>
        $('.slickMembers').slick({
            infinite: true,
            slidesToShow: 4,
            slidesToScroll: 1,
            prevArrow: '<button aria-label="Scroll Left" type="button" class="slick-prev-fa"><i class="fa fa-angle-left" aria-hidden="true"></i></button>',
            nextArrow: '<button aria-label="Scroll Right" type="button" class="slick-next-fa"><i class="fa fa-angle-right" aria-hidden="true"></i></button>',
            rtl: false,
            responsive: [
                {
                    breakpoint: 9999,
                    settings: {
                        slidesToShow: 4,
                        infinite: true,
                        
                    }
                },
                /* slick applies a bucket when width < breakpoint, so these must be the Bootstrap
                   tier values themselves to line up with col-md-* (992) and col-sm-* (768) */
                {
                    breakpoint: 992,
                    settings: {
                        slidesToShow: 2,
                        slidesToScroll: 1
                    }
                },
                {
                    breakpoint: 768,
                    settings: {
                        slidesToShow: 1,
                        slidesToScroll: 1,
                        dots: true,
                        arrows: false
                    }
                },
                {
                    breakpoint: 480,
                    settings: {
                        slidesToShow: 1,
                        slidesToScroll: 1,
                        dots: true,
                        arrows: false
                    }
                }
            ]
        });
        </script>
    </div>
        <div class="homepage-section-4">    <div class="clearfix"></div>
    <div class="content-container">
		<div class="clearfix"></div>
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                					<a href="#albums" class="view-all-btn-desktop hidden-xs btn btn-info">
						View All
					</a>
                                    <h2 class="nomargin sm-text-center streaming-title" style="color: rgb(41, 41, 41)">
						Newest Photo Albums                    </h2>
                    <hr>
                </div>
				<div class="clearfix"></div>
                <div class="row">
                    <div class="col-md-12 slickPhotoAlbums">
                                                    <div class="col-sm-6 col-md-4 text-center bmargin">
                                                            <div class="pic lazyloader" data-src="https://stitchshe.directoryup.com/photos/main/d8a6a37633fa89cfcfdc097161e78387.webp">
                                                                <span class="pic-caption bottom-to-top" onclick>
                                        <h3 class="pic-title">From Fabric to Fashion – Tailoring & Rea...</h3>
                                        <p>Curated Atelier &amp; Pr&ecirc;t ShowcaseFrom Fabr...</p>
                                        <a href="/photo-albums/from-fabric-to-fashion-tailoring-ready-made-collections" class="btn btn-secondary fpad-lg vpad view-more">
                                            View More
                                        </a>
                                    </span>
									<a aria-label="View More" href="/photo-albums/from-fabric-to-fashion-tailoring-ready-made-collections" class="homepage-link-element "></a>
                                </div>
                            </div>
                                                    <div class="col-sm-6 col-md-4 text-center bmargin">
                                                            <div class="pic lazyloader" data-src="https://stitchshe.directoryup.com/photos/main/694da7803d676bf05bc2bc5ff5833cdc.webp">
                                                                <span class="pic-caption bottom-to-top" onclick>
                                        <h3 class="pic-title">Elegant Western Evening Gown Designs</h3>
                                        <p>Western Couture &amp; Gown GalleryElegant Western ...</p>
                                        <a href="/photo-albums/elegant-western-evening-gown-designs" class="btn btn-secondary fpad-lg vpad view-more">
                                            View More
                                        </a>
                                    </span>
									<a aria-label="View More" href="/photo-albums/elegant-western-evening-gown-designs" class="homepage-link-element "></a>
                                </div>
                            </div>
                                                    <div class="col-sm-6 col-md-4 text-center bmargin">
                                                            <div class="pic lazyloader" data-src="https://stitchshe.directoryup.com/photos/main/7994f834ef38127c13191c77719a7574.webp">
                                                                <span class="pic-caption bottom-to-top" onclick>
                                        <h3 class="pic-title">Precision Dress Alterations & Fitting Po...</h3>
                                        <p>✂️ Flawless Designer Dress Fitting AlterationExecu...</p>
                                        <a href="/photo-albums/precision-dress-alterations-fitting-portfolio" class="btn btn-secondary fpad-lg vpad view-more">
                                            View More
                                        </a>
                                    </span>
									<a aria-label="View More" href="/photo-albums/precision-dress-alterations-fitting-portfolio" class="homepage-link-element "></a>
                                </div>
                            </div>
                                            </div>
                </div>
                <div class="clearfix"></div>
                                    <div class="col-md-6">
                        <a href="photo-albums" class="btn btn-lg btn-info btn-block visible-xs-block">View All</a>
                    </div>
                    <div class="clearfix"></div>
                            </div>
        </div>
    </div>
        	    <script type="text/javascript" src="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/slick-carousel/1.8.1/slick.min.js"></script>
        <link rel="stylesheet" type="text/css" href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/slick-carousel/1.8.1/slick.min.css"/>
                <script>
        $('.slickPhotoAlbums').slick({
            infinite: true,
            slidesToShow: 3,
            slidesToScroll: 1,
            prevArrow: '<button aria-label="Scroll Left" type="button" class="slick-prev-fa"><i class="fa fa-angle-left" aria-hidden="true"></i></button>',
            nextArrow: '<button aria-label="Scroll Right" type="button" class="slick-next-fa"><i class="fa fa-angle-right" aria-hidden="true"></i></button>',
            rtl: false,
            responsive: [
                {
                    breakpoint: 9999,
                    settings: {
                        slidesToShow: 3,
                        infinite: true,
                        
                    }
                },
                /* slick applies a bucket when width < breakpoint, so these must be the Bootstrap
                   tier values themselves to line up with col-md-* (992) and col-sm-* (768) */
                {
                    breakpoint: 992,
                    settings: {
                        slidesToShow: 2,
                        slidesToScroll: 1
                    }
                },
                {
                    breakpoint: 768,
                    settings: {
                        slidesToShow: 1,
                        slidesToScroll: 1,
                        dots: true,
                        arrows: false
                    }
                },
                {
                    breakpoint: 480,
                    settings: {
                        slidesToShow: 1,
                        slidesToScroll: 1,
                        dots: true,
                        arrows: false
                    }
                }
            ]
        });
        </script>
    </div>
        <div class="homepage-section-5">    <div class="clearfix"></div>
    <div class="content-container">
        <div class="clearfix"></div>
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                                            <a href="/classifieds" class="view-all-btn-desktop hidden-xs btn btn-info">
                            View All
                        </a>
                                        <h2 class="nomargin sm-text-center streaming-title" style="color: rgb(41, 41, 41)">
                        Newest Classifieds                        
                    </h2>
                    <hr>
                </div>
                <div class="clearfix"></div>
                <div class="row">
                    <div class="col-md-12 slickClassifieds">
                                        
                            <div class="col-sm-6 col-md-4 text-center bmargin">
                                                            <div class="pic lazyloader" data-src="https://stitchshe.directoryup.com/photos/main/bc7280f83521d5a2fe8938e91c316336.webp">
                                                                <span class="pic-caption bottom-to-top" onclick>
                                        <h3 class="pic-title">Handcrafted Crimson Red B...</h3>
                                        <p>
                                            <b>
                                                ₹4500.00 Exclusive Atelier PieceHandcrafted Brida...                                            </b>
                                        </p>
                                        <a href="/classifieds/handcrafted-crimson-red-bridal-raw-silk-blouse-with-antique-zardozi-aari-embroidery-custom-stitching-included" class="btn btn-secondary fpad-lg vpad view-more">
                                            View More
                                        </a>
                                    </span>
                                    <a aria-label="View More" href="/classifieds/handcrafted-crimson-red-bridal-raw-silk-blouse-with-antique-zardozi-aari-embroidery-custom-stitching-included" class="homepage-link-element "></a>
                                </div>
                            </div>
                                        
                            <div class="col-sm-6 col-md-4 text-center bmargin">
                                                            <div class="pic lazyloader" data-src="https://stitchshe.directoryup.com/photos/main/c1cb04a153bbdb83b57d666be1cce350.webp">
                                                                <span class="pic-caption bottom-to-top" onclick>
                                        <h3 class="pic-title">Fitting Service</h3>
                                        <p>
                                            <b>
                                                ₹400.00 ✂️ 24-Hour Express Dress Hemming &amp; F...                                            </b>
                                        </p>
                                        <a href="/classifieds/fitting-service" class="btn btn-secondary fpad-lg vpad view-more">
                                            View More
                                        </a>
                                    </span>
                                    <a aria-label="View More" href="/classifieds/fitting-service" class="homepage-link-element "></a>
                                </div>
                            </div>
                                        
                            <div class="col-sm-6 col-md-4 text-center bmargin">
                                                            <div class="pic lazyloader" data-src="https://stitchshe.directoryup.com/photos/main/88aedf15063f08310b4b01e481a2fc78.webp">
                                                                <span class="pic-caption bottom-to-top" onclick>
                                        <h3 class="pic-title">Ready-Made Silk Banarasi ...</h3>
                                        <p>
                                            <b>
                                                ₹4999.00 ✨ Ready-Made Silk Banarasi Coord Set (₹4...                                            </b>
                                        </p>
                                        <a href="/classifieds/ready-made-silk-banarasi-coord-set-sharara-12" class="btn btn-secondary fpad-lg vpad view-more">
                                            View More
                                        </a>
                                    </span>
                                    <a aria-label="View More" href="/classifieds/ready-made-silk-banarasi-coord-set-sharara-12" class="homepage-link-element "></a>
                                </div>
                            </div>
                                            </div>
                </div>
                <div class="clearfix"></div>
                                    <div class="col-md-6">
                        <a href="classifieds" class="btn btn-lg btn-info btn-block visible-xs-block">View All</a>
                    </div>
                    <div class="clearfix"></div>
                            </div>
        </div>
    </div>
        </div>
        <div class="homepage-section-6"><div class="clearfix"></div>
<div class="content-container">
    <div class="container">
        <div class="row">
            <div class="col-md-12 homepage_content_4">
                <p><!-- 1. Bootstrap Icons & Google Fonts -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@1,600;1,700&display=swap" rel="stylesheet">

<!-- 2. Responsive CSS -->
<style>
/* CSS Reset & Box Sizing */
.section-pricing-cta,
.section-pricing-cta * {
    box-sizing: border-box;
}

.section-pricing-cta {
    padding: 70px 20px;
    background: #faf7f7;
    font-family: 'Plus Jakarta Sans', sans-serif;
    color: #1a1a1a;
}

.pricing-container {
    max-width: 1060px;
    margin: 0 auto;
    width: 100%;
}

/* Header Area */
.pricing-header {
    text-align: center;
    margin-bottom: 45px;
}

.section-eyebrow {
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 1.5px;
    color: #8c1d40;
    text-transform: uppercase;
    display: inline-block;
    margin-bottom: 6px;
}

.section-title-editorial {
    font-size: clamp(24px, 4vw, 36px);
    font-weight: 800;
    color: #1a1a1a;
    font-family: 'Playfair Display', Georgia, serif;
    font-style: italic;
    line-height: 1.25;
    margin: 6px 0 12px;
}

.section-subtitle {
    color: #666666;
    max-width: 580px;
    margin: 0 auto;
    font-size: clamp(14px, 2vw, 15px);
    line-height: 1.6;
}

/* Pricing Grid Layout */
.pricing-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 28px;
    justify-content: center;
    align-items: stretch;
    max-width: 920px;
    margin: 0 auto;
}

/* Base Pricing Card */
.pricing-card-bespoke {
    background: #ffffff;
    border: 1px solid #eadede;
    border-radius: 20px;
    padding: 35px 28px;
    display: flex;
    flex-direction: column;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.04);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    height: 100%;
}

.pricing-card-bespoke:hover {
    transform: translateY(-5px);
    box-shadow: 0 16px 32px rgba(140, 29, 64, 0.1);
}

/* Highlighted (Gold Master) Card */
.pricing-card-bespoke.highlighted {
    background: linear-gradient(150deg, #701a2b 0%, #3a0812 100%);
    border: 2px solid #eab308;
    color: #ffffff;
    box-shadow: 0 14px 35px rgba(112, 26, 43, 0.28);
}

.pricing-card-bespoke.highlighted:hover {
    box-shadow: 0 18px 40px rgba(112, 26, 43, 0.38);
}

/* Card Header & Badges */
.pricing-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 16px;
    flex-wrap: wrap;
}

.pricing-tier-tag {
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.pricing-badge {
    font-size: 11px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 20px;
    white-space: nowrap;
}

.badge-free {
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #cbd5e1;
}

.badge-gold {
    background: #f59e0b;
    color: #000000;
    font-weight: 800;
}

/* Price Display */
.pricing-price-box {
    display: flex;
    align-items: baseline;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 10px;
}

.pricing-amount {
    font-size: clamp(32px, 5vw, 40px);
    font-weight: 800;
    line-height: 1;
}

.pricing-period {
    font-size: 13.5px;
    font-weight: 500;
    color: #777777;
}

.pricing-card-bespoke.highlighted .pricing-period {
    color: #fce7f3;
}

.pricing-desc {
    font-size: 13.5px;
    line-height: 1.5;
    color: #666666;
    margin-bottom: 16px;
    min-height: 40px;
}

.pricing-card-bespoke.highlighted .pricing-desc {
    color: #fce7f3;
}

.pricing-divider {
    border: 0;
    border-top: 1px solid #f0e6e6;
    margin: 12px 0 20px;
}

.pricing-card-bespoke.highlighted .pricing-divider {
    border-top: 1px solid rgba(255, 255, 255, 0.2);
}

/* Features List */
.pricing-feature-list {
    list-style: none;
    padding: 0;
    margin: 0 0 30px;
    flex-grow: 1;
}

.pricing-feature-list li {
    font-size: 14px;
    margin-bottom: 14px;
    display: flex;
    align-items: flex-start;
    gap: 12px;
    line-height: 1.45;
}

.pricing-feature-list li i {
    font-size: 16px;
    flex-shrink: 0;
    margin-top: 2px;
}

.pricing-card-bespoke.highlighted .pricing-feature-list li {
    color: #fdf2f8;
}

/* CTA Buttons */
.btn-pricing {
    width: 100%;
    padding: 13px 20px;
    font-size: 14.5px;
    font-weight: 700;
    border-radius: 12px;
    text-align: center;
    text-decoration: none;
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    transition: all 0.25s ease;
    cursor: pointer;
}

.btn-outline-custom {
    background: transparent;
    color: #1a1a1a;
    border: 2px solid #1a1a1a;
}

.btn-outline-custom:hover {
    background: #1a1a1a;
    color: #ffffff;
}

.btn-gold-cta {
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    color: #000000;
    font-weight: 800;
    border: 2px solid transparent;
}

.btn-gold-cta:hover {
    background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
    color: #000000;
    box-shadow: 0 6px 18px rgba(245, 158, 11, 0.4);
    transform: translateY(-2px);
}

/* Responsive Breakpoints */
@media (max-width: 600px) {
    .section-pricing-cta {
        padding: 45px 15px;
    }
    .pricing-card-bespoke {
        padding: 26px 20px;
    }
    .pricing-desc {
        min-height: auto;
    }
}
</style>

<!-- 3. Clean HTML Structure -->
<section class="section-pricing-cta">
    <div class="pricing-container">
        
        <!-- Header -->
        <div class="pricing-header">
            <span class="section-eyebrow">ARE YOU A TAILOR OR DESIGNER?</span>
            <h2 class="section-title-editorial">List Your Boutique &amp; Grow Your Client Ledger</h2>
            <p class="section-subtitle">
                Join India's premier women's bespoke marketplace. Over 35,000+ orders booked this year.
            </p>
        </div>

        <!-- Cards Grid -->
        <div class="pricing-grid">
            
            <!-- Free Starter Card -->
            <div class="pricing-card-bespoke">
                <div class="pricing-card-header">
                    <span class="pricing-tier-tag" style="color: #8c1d40;">FREE STARTER</span>
                    <span class="pricing-badge badge-free">Free Forever</span>
                </div>

                <div class="pricing-price-box">
                    <span class="pricing-amount" style="color: #1a1a1a;">₹ 0</span>
                    <span class="pricing-period">/ month</span>
                </div>

                <p class="pricing-desc">
                    Perfect for local independent home tailors and emerging fashion designers.
                </p>

                <hr class="pricing-divider">

                <ul class="pricing-feature-list">
                    <li><i class="bi bi-check-circle-fill" style="color: #16a34a;"></i> Standard Listing in City Directory</li>
                    <li><i class="bi bi-check-circle-fill" style="color: #16a34a;"></i> Up to 5 Portfolio Photo Uploads</li>
                    <li><i class="bi bi-check-circle-fill" style="color: #16a34a;"></i> Direct Customer Inquiry Chat</li>
                    <li><i class="bi bi-check-circle-fill" style="color: #16a34a;"></i> Standard 10% Platform Booking Fee</li>
                    <li><i class="bi bi-check-circle-fill" style="color: #16a34a;"></i> Basic Listing Badge</li>
                </ul>

				<a href="checkout/3" class="btn-pricing btn-outline-custom">
                    Join As Free Tailor
                </a>
            </div>

            <!-- Gold Master Studio Card (Highlighted) -->
            <div class="pricing-card-bespoke highlighted">
                <div class="pricing-card-header">
                    <span class="pricing-tier-tag" style="color: #fde047;">GOLD MASTER STUDIO</span>
                    <span class="pricing-badge badge-gold">★ Recommended</span>
                </div>

                <div class="pricing-price-box">
                    <span class="pricing-amount" style="color: #fde047;">₹ 1,499</span>
                    <span class="pricing-period">/ 6-Month Membership</span>
                </div>

                <p class="pricing-desc">
                    For established boutiques, designer studios, and high-volume artisan houses.
                </p>

                <hr class="pricing-divider">

                <ul class="pricing-feature-list">
                    <li><i class="bi bi-patch-check-fill" style="color: #f59e0b;"></i> Verified Gold Maker Badge &amp; SEO Priority</li>
                    <li><i class="bi bi-patch-check-fill" style="color: #f59e0b;"></i> Unlimited HD Portfolio &amp; Video Gallery</li>
                    <li><i class="bi bi-patch-check-fill" style="color: #f59e0b;"></i> 0% Commission on Direct Inquiries</li>
                    <li><i class="bi bi-patch-check-fill" style="color: #f59e0b;"></i> WhatsApp Direct Lead &amp; Booking Connect</li>
                    <li><i class="bi bi-patch-check-fill" style="color: #f59e0b;"></i> Dedicated Concierge Priority Support</li>
                </ul>

				<a href="checkout/2" class="btn-pricing btn-gold-cta">
                    Register Studio with Gold Pass <i class="bi bi-arrow-right"></i>
                </a>
            </div>

        </div>
    </div>
</section>
</p>                                <div class="clearfix"></div>
            </div>
        </div>
    </div>
</div>
</div>
        <div class="homepage-section-7"><div class="clearfix"></div>
<div class="content-container">
    <div class="container">
        <div class="row">
            <div class="col-md-12 homepage_content_5">
                <p></p>                                <div class="clearfix"></div>
            </div>
        </div>
    </div>
</div></div>
    </div>
<script>
(function(){
    if (typeof performance === 'undefined' || performance.navigation.type !== 2) return;

    var path = window.location.pathname.split('/').join('_');
    var storedSid  = sessionStorage.getItem('select2-sid' + path);
    var storedTid  = sessionStorage.getItem('select2-tid' + path);
    var storedTtid = sessionStorage.getItem('select2-ttid' + path);

    if (!storedSid && !storedTid && !storedTtid) return;

    window._bdCategoryPreloaded = true;

    function waitForSelect2(selector, callback, maxWait) {
        maxWait = maxWait || 5000;
        var start = Date.now();
        var check = setInterval(function() {
            var $el = $(selector);
            if ($el.length && $el.data('select2')) {
                clearInterval(check);
                callback($el);
            } else if (Date.now() - start > maxWait) {
                clearInterval(check);
            }
        }, 100);
    }

    function waitForOptions(selector, callback, maxWait) {
        maxWait = maxWait || 5000;
        var start = Date.now();
        var check = setInterval(function() {
            var $el = $(selector);
            if ($el.length && $el.data('select2') && $el.find('option').length > 1) {
                clearInterval(check);
                callback($el);
            } else if (Date.now() - start > maxWait) {
                clearInterval(check);
            }
        }, 100);
    }

    $(document).ready(function(){
        if (typeof select2OnFormClick !== 'function') return;

        // Clean up stale select2 DOM from bfcache before re-initializing
        var staleContainers = document.querySelectorAll('.select2-container');
        for (var i = 0; i < staleContainers.length; i++) {
            staleContainers[i].parentNode.removeChild(staleContainers[i]);
        }
        var offscreenSelects = document.querySelectorAll('.select2-offscreen');
        for (var j = 0; j < offscreenSelects.length; j++) {
            offscreenSelects[j].className = offscreenSelects[j].className.replace('select2-offscreen', '').trim();
            offscreenSelects[j].style.display = '';
        }

        var initPromise = select2OnFormClick();
        var afterInit = function(){
            if (storedSid && $("#sid").length) {
                waitForSelect2('#sid', function($sid) {
                    $sid.select2('val', storedSid);
                    $sid.trigger('change');
                });
            }

            $(".infinite-chained[name='sid']").each(function(){
                var el = this;
                if (storedSid && el.id !== 'sid') {
                    waitForSelect2('#' + el.id, function($el) {
                        $el.select2('val', storedSid);
                        $el.trigger('change');
                    });
                }
            });

            if (storedTid) {
                waitForOptions('#tid', function($tid) {
                    $tid.select2('val', storedTid);
                    $tid.trigger('change');
                });
            }

            if (storedTtid) {
                waitForOptions('#ttid', function($ttid) {
                    $ttid.select2('val', storedTtid);
                });
            }
        };

        if (initPromise && typeof initPromise.then === 'function') {
            initPromise.then(afterInit);
        } else {
            setTimeout(afterInit, 500);
        }
    });
})();
</script>



        <div class="clearfix"></div>
    </div>
</div>
</main>
<!-- End Content -->
<div class="clearfix footer-clear-element "></div>

<style type='text/css'> .newsletter_row input[type="email"] {
    float: none;
    margin-left: auto;
    margin-right: auto;    
    width: 62% !important;
} </style><div class="content-container newsletter_row">
	<div class="container text-center vpad">
		<div class="col-md-12 xs-nopad">
			<style type='text/css'> @media only screen and (min-width: 768px) {
	.newsletter_footer_button {
		display: flex;
		align-items: center;
		margin-left: auto;
		margin-right: auto;
	}
} </style><a href="#" data-toggle="modal" data-target="#newsletter_subscribe_modal" class="btn btn-lg newsletter_footer_button col-xs-12 col-md-6 nofloat fpad bold">
            <div class="col-sm-6 nopad newsletter_button_left">
            Join Our Newsletter
        </div> 
        <div class="col-sm-6 nopad newsletter_button_right">
            Click to Subscribe
            <i class='fa fa-chevron-circle-right fa-fw'></i>
        </div>
        
	<div class="clearfix"></div>
</a>
		</div>
	</div>
</div>
<!-- Legacy footer removed; footer.php is called at the end of home.php -->
<style type='text/css'> .scrollup {
  border-radius: 3px;
  width: 40px;
  height: 40px;
  opacity: 0.4;
  position: fixed;
  bottom: 30px;
  right: 30px;
  display: none;
  background: rgba(119, 119, 119, 0.8);
  z-index: 1000000;
}
.scrollup i {
  font-size: 36px;
  color: white;
  position: relative;
  top: 0px;
  left: 10px;
} </style>


    <link rel="stylesheet" type="text/css" href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/limonte-sweetalert2/6.11.2/sweetalert2.min.css">
<script src="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/limonte-sweetalert2/6.11.2/sweetalert2.min.js"></script>

<script>
    function clearContent(thisObj){
        var size;
        if(thisObj.hasClass('input-sm') || thisObj.parents('.input-group').hasClass('input-group-sm')){
            size = "small";
        } else if (thisObj.hasClass('input-lg') || thisObj.parents('.input-group').hasClass('large-autosuggest')){
            size = "large";
        } else {
            size = "medium";
        }
        if(!thisObj.parent().hasClass('input_wrapper')){
            if(thisObj.parent().hasClass('input-group-sm')){
                thisObj.wrap('<span class="input-group-sm input_wrapper"></span>');
            } else if (thisObj.parent().hasClass('input-group-lg')){
                thisObj.wrap('<span class="input-group-lg input_wrapper"></span>');
            } else {
                thisObj.wrap('<span class="input_wrapper"></span>');
            }
        }
        if(thisObj.val() != ""){
            if(thisObj.hasClass('googleSuggest')){
                thisObj.parent().find('.fill_location').remove();
            }
            if (!thisObj.parent().find('.clear_content').length){
                thisObj.parent().append(`<span class="clear_content ${size}"><i class="fa fa-times-circle" aria-hidden="true"></i></span>`);
                if (thisObj.hasClass("tt-input")) {
            		thisObj.focus();
        		}

            }
        }
                if (thisObj.hasClass('googleSuggest') && thisObj.val().length == 0) {
            thisObj.parent().append(`<span class="fill_location ${size}"><i class="fa fa-crosshairs" title="Use Current Location" aria-hidden="true"></i></span>`);
        }
        if (thisObj.val() == "" && thisObj.parent().find('.clear_content').length){
            thisObj.parent().find('.clear_content').remove();
        }
            }

    $(document).on('click', '.drp-buttons .applyBtn', function(){
        clearContent($(".dateRange input"));
    });

    $('.sm-autosuggest input, .googleSuggest, .large-autosuggest input, .md-autosuggest input, .normal-autosuggest input, .google-writen-location, .dateRange input').keyup(function(){
        clearContent($(this));
    });

    $(document).ready(function(){
        $('.sm-autosuggest input, input.googleSuggest, .large-autosuggest input, .md-autosuggest input, .normal-autosuggest input, .google-writen-location, .dateRange input').each(function(){
            clearContent($(this));
        })
    })

    $(document).on('click', '.clear_content', function(){
        /* Google Location Suggest locks the value after a suggestion is picked; release it or val('') is ignored. */
        if (window.protectedInputId && $(this).parent().find('input').filter(function(){ return this.id === window.protectedInputId; }).length) {
            window.inputValueProtected = false;
            window.expectedInputValue = null;
            window.protectedInputId = null;
        }
        $(this).parent().find('input').val('');
        //tt-input its a class for typeahead auto-suggest
        if ($(this).parent().find('input').hasClass("tt-input")) {
            $(this).parent().find('input').typeahead('val','');
        }
        clearContent($(this).parent().find('input'));
        $(this).remove();
    });

	$(window).on('load', function () {
		setTimeout(function() {
			// add missing href attribute to multi-category options in search modules
			$('.bootstrap-select.show-tick .dropdown-menu a').attr('href', '#');
		}, 2000);
                    setTimeout(() => {
                let fillLocation = document.querySelector('.fill_location');
                if (typeof fillLocation != "undefined" && fillLocation != null) {
                    fillLocation.click()
                }
            }, 500);
        	});
</script>



<a href="#" class="scrollup" title="scrollup">
    <i class="fa fa-caret-up" aria-hidden="true"></i>
</a>
<script>
        $(document).ready(function () {

        if ($('.navbar-default').length > 0) {
            var menu = $('.navbar-default');
            var origOffsetY = menu.offset().top;

            function scroll() {

                if ($(window).scrollTop() > origOffsetY) {
                    $('.navbar-default').addClass('navbar-fixed-top');
                    $('.navbar-default').addClass('transparent_menu');

                } else {
                    $('.navbar-default').removeClass('navbar-fixed-top');
                    $('.navbar-default').removeClass('transparent_menu');
                }
            }
            document.onscroll = scroll;
        };
    });
        $(document).ready(function(){
        // .progressbar() comes from bootstrap-progressbar.min.js, loaded only by widgets 1236/1318.
        // Elsewhere it used to fall through to jQuery UI's; jQuery UI is no longer global, so an
        // unguarded call throws and kills the rest of this ready() handler (scrollup, crop button).
        if ($.fn.progressbar) {
            $('.progress .progress-bar').progressbar({
                display_text: 'fill'
            });
        }
        $(window).scroll(function(){

            if ($(this).scrollTop() > 600) {
                $('.scrollup').fadeIn();

            } else {
                $('.scrollup').fadeOut();
            }
        });
        $('.scrollup').click(function(){
            $("html, body").animate({
                scrollTop: 0
            }, 600);
            return false;
        });
        $('#cropButton').click(function(){
            var iframe = $("#cropiFrame");
            iframe.attr("src", iframe.data("src"));
        });
    });
</script>
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-XB6F4RYZS1"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'G-XB6F4RYZS1');
    </script>
        <script type="text/javascript">
    /* CT dissolved its county governments in 1960, so Google returns its 8 counties as
       colloquial_area instead of administrative_area_level_2 — they must never reach a
       city field. Google translates the component name to the site language, so the
       language-stable place_id is checked first and the word list only backs it up. */
    if (typeof window.bdIsColloquialCounty !== 'function') {
        window.bdIsColloquialCounty = function (componentName, resultPlaceId) {
            var countyPlaceIds = [
                'ChIJWRM2Nakw5okRoTCxHvz_5xw', /* Middlesex County, CT */
                'ChIJmeTbuDYH6IkR3xgeNvszpgg', /* Fairfield County, CT */
                'ChIJiT24cvvP54kR2fSPHkp0Akc', /* New Haven County, CT */
                'ChIJvYe7N7eQ54kRL6nZaXRwPkI', /* Litchfield County, CT */
                'ChIJtxC3p6qs54kRIvK-2bctar0', /* Hartford County, CT */
                'ChIJj-lvZQli5okRGCuGRd6xKt0', /* Tolland County, CT */
                'ChIJRWKqeLdi5okRLXWDlSEGeTY', /* Windham County, CT */
                'ChIJwTIQbvVv5okRU5_gSJczUTQ'  /* New London County, CT */
            ];

            if (typeof resultPlaceId === 'string' && resultPlaceId !== ''
                && countyPlaceIds.indexOf(resultPlaceId) !== -1) {
                return true;
            }

            if (typeof componentName !== 'string' || componentName === '') {
                return false;
            }

            var name = componentName.toLowerCase();

            /* Only unambiguous county words — generic ones (region, district) would strip
               legitimate colloquial areas, and their languages already match on place_id.
               Word-boundary matched so names like "Countyline, OK" are left alone. */
            var wordTokens = ['county', 'condado', 'comté', 'contea',
                              'comitatul', 'hrabstwo', 'megye', 'konderria'];
            var isAlnum = function (ch) {
                return (ch >= 'a' && ch <= 'z') || (ch >= '0' && ch <= '9');
            };

            for (var t = 0; t < wordTokens.length; t++) {
                var token = wordTokens[t];
                var from = 0;
                while (true) {
                    var at = name.indexOf(token, from);
                    if (at === -1) {
                        break;
                    }
                    var before = (at > 0) ? name.charAt(at - 1) : ' ';
                    var after = ((at + token.length) < name.length) ? name.charAt(at + token.length) : ' ';
                    if (!isAlnum(before) && !isAlnum(after)) {
                        return true;
                    }
                    from = at + 1;
                }
            }

            /* Non-latin scripts have no alphanumeric word boundary. */
            var scriptTokens = ['каунти', 'کاؤنٹی', 'काउंटी', '카운티'];
            for (var s = 0; s < scriptTokens.length; s++) {
                if (name.indexOf(scriptTokens[s]) !== -1) {
                    return true;
                }
            }

            return false;
        };
    }

            // Debug mode variable
            var isDevMode = ``;
            
            var cityTypes       = [
                'colloquial_area',
                'locality',
                'sublocality',
                'sublocality_level_1',
                'sublocality_level_2',
                'sublocality_level_3',
                'sublocality_level_4',
                'sublocality_level_5',
                'neighborhood',
                'ward',
                'postal_town'
            ];

            var postalTypes = [
                'postal_code',
                'postal_code_prefix',
                'postal_code_suffix',
                'street_number',
                'premise',
                'subpremise',
                'route',
                'intersection',
                'street_address',
                'floor',
                'room',
                'post_box',
                'delivery_address'
            ];

            var localizedMainCountry = '';
            // Add debugging for Google Maps loading
            window.gm_authFailure = function() {
                const errorMessage = document.createElement('div');
                errorMessage.className = 'alert alert-danger';
                errorMessage.innerHTML = `Google Maps authentication failed. Please check the console for more details.`;
                document.body.insertBefore(errorMessage, document.body.firstChild);
            };

            // Try to load coordinates from sessionStorage on page load
            var vlat = 0;
            var vlon = 0;
            try {
                var savedLat = sessionStorage.getItem('bd_geolocation_lat');
                var savedLon = sessionStorage.getItem('bd_geolocation_lon');
                if (savedLat && savedLon) {
                    vlat = parseFloat(savedLat);
                    vlon = parseFloat(savedLon);
                }
            } catch(e) {}
            var isSubmit = false;
            var mapsLoaded = false;
            var mapsLoading = false;
            var placesInitialized = false;
            let newestRequestId = 0;
            var cachedSelectedOption = null;
            var warningMessageWasTriggered = false; // Track if warning message was shown
            var isGettingLocation = false; // Flag to prevent multiple simultaneous geolocation requests
            
            // Function to save coordinates to sessionStorage
            function saveCoordinatesToSession(lat, lon) {
                try {
                    sessionStorage.setItem('bd_geolocation_lat', lat.toString());
                    sessionStorage.setItem('bd_geolocation_lon', lon.toString());
                } catch(e) {}
            }
            
            // Function to get coordinates from sessionStorage if current ones are 0
            function getCoordinatesFromSession() {
                if (vlat === 0 && vlon === 0) {
                    try {
                        var savedLat = sessionStorage.getItem('bd_geolocation_lat');
                        var savedLon = sessionStorage.getItem('bd_geolocation_lon');
                        if (savedLat && savedLon) {
                            vlat = parseFloat(savedLat);
                            vlon = parseFloat(savedLon);
                            return true;
                        }
                    } catch(e) {}
                }
                return false;
            }

            var gmapScriptLoading = false;
            var gmapScriptPromise = null;

            function googleMapOnFormClick() {
                if (typeof google !== "undefined" && google.hasOwnProperty('maps')) {
                    return Promise.resolve();
                }
                if (gmapScriptLoading && gmapScriptPromise) {
                    return gmapScriptPromise;
                }
                gmapScriptLoading = true;
                gmapScriptPromise = new Promise((resolve, reject) => {
                    window.isSubmittingMainSearch = false;
                    let mapUri = "https://maps.googleapis.com/maps/api/js?v=quarterly&libraries=places&region=IN&callback=initializeGoogleMaps&language=en&key=AIzaSyB5jOVLsJBkI5tSeaJTEcOqkzCbVtArdXE";

                    let script = document.createElement('script');
                    script.type = 'text/javascript';
                    script.src = mapUri;
                    script.async = true;
                    script.onload = function () {
                        resolve("ok");
                    };
                    script.onerror = function () {
                        gmapScriptLoading = false;
                        reject("Failed to load Google Maps script.");
                    };
                    document.head.appendChild(script);
                });
                return gmapScriptPromise;
            }

            function loadGoogleMaps() {
                return new Promise((resolve, reject) => {
                    if (mapsLoaded) {
                        resolve();
                        return;
                    }

                    if (mapsLoading) {
                        const checkLoaded = setInterval(() => {
                            if (mapsLoaded) {
                                clearInterval(checkLoaded);
                                resolve();
                            }
                        }, 100);
                        return;
                    }

                    mapsLoading = true;

                    // Remove any existing Google Maps scripts
                    const existingScripts = document.querySelectorAll('script[src*="maps.googleapis.com"]');
                    existingScripts.forEach(script => script.remove());

                    window.initMap = async function() {
                        try {
                            let mapExists = document.querySelectorAll('[id^="map"]').length > 0;
                            const functionsToInvoke = {
                                setJsMap: true,
                                setJsMapOverview: mapExists,
                                setJsMapSR: mapExists,
                                setJsMapSidebar: mapExists
                            };
                            if (window['maps_loaded'] !== true) {
                                for (let func in functionsToInvoke) {
                                    if (typeof window[func] === 'function' && functionsToInvoke[func]) {
                                        window['maps_loaded'] = true;
                                        window[func]();
                                    }
                                }
                            }
                            mapsLoaded = true;
                            mapsLoading = false;
                            resolve();
                        } catch (error) {
                            reject(error);
                        }
                    };

                   /* const script = document.createElement('script');
                    script.type = 'text/javascript';
                    script.src = `https://maps.googleapis.com/maps/api/js?key=AIzaSyB5jOVLsJBkI5tSeaJTEcOqkzCbVtArdXE&libraries=places&callback=initMap&language=en`;
                    script.async = true;
                    script.defer = true;
                    script.onerror = function(error) {
                        console.error('Failed to load Google Maps:', error);
                        mapsLoading = false;
                        reject(error);
                    };
                    */
                    //document.head.appendChild(script);
                    if((typeof google == "undefined" || !google.hasOwnProperty('maps')) && typeof googleMapOnFormClick !== 'undefined' && typeof googleMapOnFormClick === 'function'){
                        googleMapOnFormClick().then(() => {
                            initMap();
                        });
                    }else{
                        initMap();
                    }
                });
            }

            function normalizePlaceToGeocoder(place) {
                if (!place) return null;

                return {
                    formatted_address: place.formattedAddress || null,
                    place_id: place.id || null,
                    types: place.types || [],
                    address_components: place.addressComponents?.map(comp => ({
                        long_name: comp.longText || "",
                        short_name: comp.shortText || "",
                        types: comp.types || []
                    })) || [],
                    geometry: {
                        bounds: place.viewport || null,
                        location: place.location || null,
                        viewport: place.viewport || null
                    }
                };
            }

            async function initializeAutocomplete() {
                if (placesInitialized) {
                    return;
                }

                try {
                    if (!window.google || !window.google.maps) {
                        throw new Error('Maps API not available');
                    }

                    const inputs = document.querySelectorAll('.googleSuggest, #location_google_maps_header, .google-writen-location, input[name="lead_location"], .fill_location');
                    
                            inputs.forEach(input => {
                                if (input.getAttribute('data-autocomplete-initialized')) {
                                    return;
                                }
                                
                                // Add value setter interceptor to block unauthorized value changes
                                const originalValueSetter = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value')?.set;
                                if (originalValueSetter) {
                                    let valueSetterInterceptor = function(newValue) {
                                        const stack = new Error().stack;
                                        const caller = stack.split('\n')[2]?.trim() || 'unknown';
                                        
                                        // Protect the input value if it was set by a valid suggestion selection
                                        if (window.inputValueProtected && 
                                            window.protectedInputId === this.id &&
                                            window.expectedInputValue &&
                                            newValue !== window.expectedInputValue) {
                                            if (isDevMode) {
                                                console.warn('🚫 BLOCKED: Attempt to change protected input value');
                                            }
                                            return;
                                        }
                                        
                                        // Allow value changes if a suggestion is being clicked (legitimate selection)
                                        if (window.suggestionBeingClicked) {
                                            const expectedValue = window.expectedInputValue || 
                                                                 (window.cachedSelectedOption && 
                                                                  window.cachedSelectedOption[0] &&
                                                                  (window.cachedSelectedOption[0].displayName || 
                                                                   window.cachedSelectedOption[0].formatted_address || 
                                                                   window.cachedSelectedOption[0].name));
                                            
                                            const isFromOurCode = caller.includes('javascript.php') || 
                                                                  caller.includes('connect?devmode') ||
                                                                  caller.includes('sample-member');
                                            
                                            if (expectedValue && newValue === expectedValue) {
                                                window.inputClearedByUser = false;
                                                window.clearedInputId = null;
                                            } else if (expectedValue && newValue !== expectedValue) {
                                                if (isDevMode) {
                                                    console.warn('🚫 BLOCKED: Value doesnt match selected suggestion');
                                                }
                                                return;
                                            } else if (!isFromOurCode) {
                                                // Block external scripts from setting values when suggestion is being clicked
                                                if (isDevMode) {
                                                    console.warn('🚫 BLOCKED: External script trying to set value while suggestion is being clicked');
                                                }
                                                return;
                                            }
                                        }
                                        // Block value changes if input was recently cleared by user
                                        else if (window.inputClearedByUser && 
                                            window.clearedInputId === this.id &&
                                            Date.now() - window.inputClearedTimestamp < 2000 &&
                                            newValue && newValue.trim() !== '') {
                                            if (isDevMode) {
                                                console.warn('🚫 BLOCKED: Attempt to set value after user cleared input');
                                            }
                                            return;
                                        }
                                        
                                        return originalValueSetter.call(this, newValue);
                                    };
                                    
                                    try {
                                        Object.defineProperty(input, 'value', {
                                            get: Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value')?.get,
                                            set: valueSetterInterceptor,
                                            configurable: true
                                        });
                                    } catch (e) {
                                        // Ignore if we can't intercept
                                    }
                                }
                        
                        try {
                            // Create the request object with initial configuration
                            const websiteLanguage = 'en';
                            const countryRegion = '';
                            
                            const request = {
                                input: '',
                                language: 'en',
                                includedRegionCodes: localizedMainCountry ? [ localizedMainCountry ] : [],
                                sessionToken: null
                            };

                            // Create and style the suggestions container
                            const suggestionsContainer = document.createElement('div');
                            suggestionsContainer.className = 'pac-container pac-logo';
                            suggestionsContainer.setAttribute('data-input-id', input.id || 'input-' + Math.random().toString(36).substr(2, 9));
                            suggestionsContainer.style.cssText = `
                                position: absolute;
                                z-index: 1000;
                                background-color: #fff;
                                border: 1px solid rgba(0,0,0,0.2);
                                box-shadow: 0 2px 6px rgba(0,0,0,0.3);
                                -moz-box-sizing: border-box;
                                -webkit-box-sizing: border-box;
                                box-sizing: border-box;
                                overflow: hidden;
                                font-family: Arial, sans-serif;
                                margin-top: 1px;
                                display: none;
                            `;
                                                        
                            // Add PAC banner header
                            const header = document.createElement('div');
                            header.className = 'pac-header';
                            header.setAttribute('role', 'note');
                            header.setAttribute('aria-hidden', 'true');
                            header.innerHTML = "<span>REQUIRED: Select Location</span>";
                            
                            suggestionsContainer.appendChild(header);
                                                        document.body.appendChild(suggestionsContainer);
                            
                            // Add styles for suggestion items
                            const style = document.createElement('style');
                            style.textContent = `
                                .pac-container {
                                    background-color: #fff;
                                    position: absolute;
                                    z-index: 1000;
                                    border-radius: 2px;
                                    border-top: 1px solid #d9d9d9;
                                    font-family: Arial, sans-serif;
                                    box-shadow: 0 2px 6px rgba(0,0,0,0.3);
                                    -moz-box-sizing: border-box;
                                    -webkit-box-sizing: border-box;
                                    box-sizing: border-box;
                                    overflow: hidden;
                                    visibility: hidden;
                                    opacity: 0;
                                }
                                .pac-container.visible {
                                    visibility: visible;
                                    opacity: 1;
                                }
                                .pac-item {
                                    cursor: default;
                                    padding: 0 4px;
                                    text-overflow: ellipsis;
                                    overflow: hidden;
                                    white-space: nowrap;
                                    line-height: 30px;
                                    text-align: left;
                                    border-top: 1px solid #e6e6e6;
                                    font-size: 11px;
                                    color: #999;
                                    height: 40px;
                                    display: flex;
                                    align-items: center;
                                }
                                .pac-item:first-child {
                                    border-top: none;
                                }
                                .pac-item:hover {
                                    background-color: #fafafa;
                                }
                                .pac-item-query {
                                    font-size: 13px;
                                    padding-right: 3px;
                                    color: #000;
                                }
                                .pac-matched {
                                    font-weight: 700;
                                }
                                .pac-icon-marker {
                                    width: 15px !important;
                                    height: 20px;
                                    margin-right: 7px;
                                    margin-top: 6px;
                                    display: inline-block;
                                    vertical-align: top;
                                    background-image: url(https://maps.gstatic.com/mapfiles/api-3/images/autocomplete-icons.png);
                                    background-position: -1px -161px;
                                    -webkit-background-size: 34px;
                                    background-size: 34px;
                                    min-width: 15px;
                                    box-sizing: content-box;
                                }
                            `;
                            document.head.appendChild(style);

                            // Function to update container position
                            function updateContainerPosition() {
                                const inputRect = input.getBoundingClientRect();
                                const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
                                const scrollLeft = window.pageXOffset || document.documentElement.scrollLeft;
                                
                                suggestionsContainer.style.top = `${inputRect.bottom + scrollTop}px`;
                                suggestionsContainer.style.left = `${inputRect.left + scrollLeft}px`;
                                suggestionsContainer.style.width = `${inputRect.width}px`;
                                suggestionsContainer.style.zIndex = '9999';
                            }

                            // Update position on scroll and resize
                            window.addEventListener('scroll', updateContainerPosition);
                            window.addEventListener('resize', updateContainerPosition);

                            // Helper function to refresh the session token
                            function refreshToken() {
                                request.sessionToken = new google.maps.places.AutocompleteSessionToken();
                            }

                            // Handle input changes
                            let debounceTimer;
                            input.addEventListener('input', async () => {
                                clearTimeout(debounceTimer);
                                const query = input.value.trim();

                                // Clear cached selection when user types new text
                                if (window.cachedSelectedOption && window.cachedSelectedOption[0]) {
                                    const currentValue = window.cachedSelectedOption[0].displayName || window.cachedSelectedOption[0].formatted_address || window.cachedSelectedOption[0].name || '';
                                    
                                    if (query !== currentValue) {
                                        // User is typing new text - remove input value protection
                                        window.inputValueProtected = false;
                                        window.expectedInputValue = null;
                                        window.protectedInputId = null;
                                        window.cachedSelectedOption = null;
                                        sessionStorage.removeItem("google_result");
                                        
                                        // Show warning when user modifies the text
                                        if (query.length > 0) {
                                            // Add a small delay to allow for suggestion selection
                                            setTimeout(() => {
                                                // Only show warning if no new suggestion was selected during the delay
                                                if (!window.cachedSelectedOption || !window.cachedSelectedOption[0]) {
                                                    window.replaceClearIconWithWarning(input);
                                                }
                                            }, 500);
                                        }
                                    }
                                }

                                // Update the request with the latest input
                                request.input = query;

                                // Store the request ID to avoid race conditions
                                const requestId = ++newestRequestId;
                                
                                // Handle case when user deletes all text
                                if (query.length === 0) {
                                    suggestionsContainer.style.display = 'none';
                                    suggestionsContainer.classList.remove('visible');
                                    window.cachedSelectedOption = null;
                                    sessionStorage.removeItem("google_result");
                                    
                                    // Clear any existing warning
                                    const clearIcon = input.parentElement.querySelector('.clear_content.large, .clear_content.medium, .clear_content');
                                    if (clearIcon) {
                                        // Clear any pending warning timeout
                                        if (clearIcon.dataset.warningTimeoutId) {
                                            clearTimeout(parseInt(clearIcon.dataset.warningTimeoutId));
                                            delete clearIcon.dataset.warningTimeoutId;
                                        }
                                        
                                        $(clearIcon).popover('hide');
                                        $(clearIcon).popover('destroy');
                                        clearIcon.classList.remove('clicked');
                                        
                                        // Restore original icon if it was changed
                                        const iconElement = clearIcon.querySelector('i');
                                        if (iconElement && iconElement.className.includes('fa-exclamation-circle')) {
                                            iconElement.className = 'fa fa-times-circle';
                                        }
                                        
                                        warningMessageWasTriggered = false;
                                    }
                                    return;
                                }

                                debounceTimer = setTimeout(async () => {
                                    try {
                                        if (query.length < 2) {
                                            suggestionsContainer.style.display = 'none';
                                            suggestionsContainer.classList.remove('visible');
                                            return;
                                        }

                                        // Fetch autocomplete suggestions
                                        const { suggestions } = await google.maps.places.AutocompleteSuggestion.fetchAutocompleteSuggestions(request);

                                        // If the request has been superseded by a newer request, do not render
                                        if (requestId !== newestRequestId) {
                                            return;
                                        }

                                        // Filter out unwanted suggestions and limit to 5 items
                                        const filteredSuggestions = suggestions;

                                        if (isDevMode) {
                                            console.log(filteredSuggestions);
                                        }

                                        // Only show container and update if we have suggestions
                                        if (filteredSuggestions.length > 0) {
                                            // Preserve the header when clearing the container
                                            const existingHeader = suggestionsContainer.querySelector('.pac-header');
                                            suggestionsContainer.innerHTML = '';
                                            
                                            // Re-add the header if it existed
                                            if (existingHeader) {
                                                suggestionsContainer.appendChild(existingHeader);
                                            }
                                            
                                            suggestionsContainer.style.display = 'block';
                                            suggestionsContainer.classList.add('visible');
                                            updateContainerPosition();

                                            for (const suggestion of filteredSuggestions) {
                                                const placePrediction   = suggestion.placePrediction;
                                                // Don't fetch full details here - save API credits
                                                // Only get basic place object for logging
                                                const placeObject       = await placePrediction.toPlace();
                                                if (isDevMode) {
                                                    console.log('place object (basic)',placeObject);
                                                    console.log('placePrediction object',placePrediction);
                                                    console.log('suggestion',suggestion);
                                                }
                                                const suggestionElement = document.createElement('div');
                                                suggestionElement.className = 'pac-item';
                                                
                                                // Debug the available properties
                                                let mainText = '';
                                                let secondaryText = '';

                                                if(isDevMode){
                                                    console.log('formatted text',placePrediction.formattedSuggestion);
                                                    console.log('structured_formatting',placePrediction.structured_formatting);
                                                    console.log('description',placePrediction.description);
                                                }
                                                
                                                // Try different ways to get the text
                                                if (placePrediction.formattedSuggestion && placePrediction.formattedSuggestion.mainText) {
                                                    mainText = placePrediction.formattedSuggestion.mainText;
                                                    secondaryText = placePrediction.formattedSuggestion.secondaryText || '';
                                                    
                                                    // Clean up the secondary text to remove country
                                                    if (secondaryText) {
                                                        secondaryText = secondaryText.split(',')
                                                            .map(part => part.trim())
                                                            .filter(part => part !== 'USA')
                                                            .join(', ');
                                                    }
                                                } else if (placePrediction.structured_formatting) {
                                                    mainText = placePrediction.structured_formatting.main_text;
                                                    secondaryText = placePrediction.structured_formatting.secondary_text || '';
                                                    
                                                    // Clean up the secondary text to remove country
                                                    if (secondaryText) {
                                                        secondaryText = secondaryText.split(',')
                                                            .map(part => part.trim())
                                                            .filter(part => part !== 'USA')
                                                            .join(', ');
                                                    }
                                                } else if (placePrediction.description) {
                                                    const parts = placePrediction.description.split(',').map(part => part.trim());
                                                    mainText = parts[0];
                                                    // Filter out USA and join remaining parts
                                                    secondaryText = parts.slice(1)
                                                        .filter(part => part !== 'USA')
                                                        .join(', ');
                                                } else if (placePrediction.text) {
                                                    mainText  = secondaryText = placePrediction.text.toString();
                                                } else {
                                                    const parts = (placePrediction.displayName || placePrediction.name || 'Unknown location').split(',').map(part => part.trim());
                                                    mainText = parts[0];
                                                    // Filter out USA and join remaining parts
                                                    secondaryText = parts.slice(1)
                                                        .filter(part => part !== 'USA')
                                                        .join(', ');
                                                }
                                                
                                                
                                                // Create the suggestion element with the map marker icon
                                                suggestionElement.innerHTML = `
                                                    <span class="pac-icon-marker" style="width: 15px !important; min-width: 15px;"></span>
                                                    <span class="pac-item-query">${mainText}</span>
                                                    <span>${secondaryText}</span>
                                                `;
                                                
                                                // Handle suggestion selection with proper mouse event handling
                                                const handleSuggestionSelection = async () => {
                                                    try {
                                                        // Set flag to prevent warning when suggestion is clicked
                                                        window.suggestionBeingClicked = true;
                                                        
                                                        // Clear the input clearing protection since user is selecting a suggestion
                                                        window.inputClearedByUser = false;
                                                        window.clearedInputId = null;
                                                        
                                                        // Set a temporary expected value based on the prediction text to block external scripts
                                                        const predictionText = placePrediction.text ? placePrediction.text.toString() : '';
                                                        if (predictionText) {
                                                            const parts = predictionText.split(',').map(part => part.trim());
                                                            const tempDisplayName = parts.filter(part => part !== 'USA').join(', ');
                                                            window.expectedInputValue = tempDisplayName;
                                                            window.inputValueProtected = true;
                                                            window.protectedInputId = input.id;
                                                        }
                                                        
                                                        // Clear any existing warnings immediately when suggestion is clicked
                                                        const clearIcon = input.parentElement.querySelector('.clear_content.large, .clear_content.medium, .clear_content');
                                                        if (clearIcon) {
                                                            // Clear any pending warning timeout
                                                            if (clearIcon.dataset.warningTimeoutId) {
                                                                clearTimeout(parseInt(clearIcon.dataset.warningTimeoutId));
                                                                delete clearIcon.dataset.warningTimeoutId;
                                                            }
                                                            
                                                            $(clearIcon).popover('hide');
                                                            $(clearIcon).popover('destroy');
                                                            clearIcon.classList.remove('clicked');
                                                            
                                                            // Restore original icon
                                                            const iconElement = clearIcon.querySelector('i');
                                                            if (iconElement && iconElement.className.includes('fa-exclamation-circle')) {
                                                                iconElement.className = 'fa fa-times-circle';
                                                            }
                                                        }
                                                        
                                                        // Store the original input value before setting the suggestion
                                                        const originalInputValue = input.value;
                                                        
                                                        // Fetch full place details only when user clicks (saves API credits)
                                                        const place = await placePrediction.toPlace();
                                                        if (isDevMode) {
                                                            console.log('Place session token:', place.sessionToken);
                                                            console.log('Prediction session token:', placePrediction.sessionToken);
                                                        }
                                                        await place.fetchFields({
                                                            fields: [
                                                                'addressComponents',
                                                                'adrFormatAddress',
                                                                'formattedAddress',
                                                                'location',
                                                                'plusCode',
                                                                'postalAddress',
                                                                'types',
                                                                'viewport'
                                                            ]
                                                        });

                                                        if (!place.location) {
                                                            if (isDevMode) console.warn('No location found for selected place');
                                                            return;
                                                        }

                                                        const cachedOption = normalizePlaceToGeocoder(place);
                                                        cachedOption.suggestion_address = placePrediction.text.toString() ;

                                                        if (placePrediction.text) {
                                                            const parts = placePrediction.text.toString().split(',').map(part => part.trim());
                                                            displayName = parts.filter(part => part !== 'USA').join(', ');
                                                        } else {
                                                            const parts = displayName.split(',').map(part => part.trim());
                                                            displayName = parts.filter(part => part !== 'USA').join(', ');
                                                        }
                                                        
                                                        // Store both the full formatted address and the display name
                                                        cachedOption.displayName = displayName;
                                                        window.cachedSelectedOption = [cachedOption];
                                                        
                                                        // Store the expected value to protect it from being changed
                                                        window.expectedInputValue = displayName;
                                                        window.inputValueProtected = true;
                                                        window.protectedInputId = input.id;

                                                        input.value = displayName;
                                                        suggestionsContainer.style.display = 'none';
                                                        suggestionsContainer.classList.remove('visible');
                                                        
                                                        // Check if the text actually changed after setting the suggestion
                                                        const textChanged = originalInputValue !== displayName;
                                                        
                                                        // If text didn't change, mark this as a valid selection to prevent warning
                                                        if (!textChanged && !window.cachedSelectedOption) {
                                                            window.cachedSelectedOption = [{
                                                                formatted_address: displayName,
                                                                name: displayName,
                                                                displayName: displayName
                                                            }];
                                                        }
                                                        
                                                        if (typeof makeSearch === 'function') {
                                                            makeSearch(cachedOption);
                                                        }
                                                        
                                                        // Refresh the session token after a selection
                                                        refreshToken();
                                                        warningMessageWasTriggered = false; // Reset flag when suggestion is selected
                                                    } catch (error) {
                                                        if (isDevMode) {
                                                            console.error('Error fetching place details:', error);
                                                            console.error('Error stack:', error.stack);
                                                        }
                                                    } finally {
                                                        // Reset the flag after a delay to ensure blur event doesn't interfere
                                                        setTimeout(() => {
                                                            window.suggestionBeingClicked = false;
                                                        }, 500);
                                                    }
                                                };
                                                
                                                // Track if mouse was pressed down on this element
                                                let mouseDownOnElement = false;
                                                
                                                // Handle mousedown to track where the press started
                                                suggestionElement.addEventListener('mousedown', (e) => {
                                                    mouseDownOnElement = true;
                                                    if (isDevMode) console.log('🖱️ Mouse down on suggestion');
                                                    e.preventDefault(); // Prevent text selection during drag
                                                });
                                                
                                                // Handle mouseup to trigger selection if press started on this element
                                                suggestionElement.addEventListener('mouseup', async (e) => {
                                                    if (mouseDownOnElement) {
                                                        if (isDevMode) console.log('🖱️ Mouse up on same suggestion - triggering selection');
                                                        e.preventDefault();
                                                        e.stopPropagation();
                                                        await handleSuggestionSelection();
                                                    }
                                                    mouseDownOnElement = false;
                                                });
                                                
                                                // Handle mouseleave to reset flag if user drags away
                                                suggestionElement.addEventListener('mouseleave', () => {
                                                    if (mouseDownOnElement && isDevMode) {
                                                        console.log('🖱️ Mouse left suggestion during press');
                                                    }
                                                    mouseDownOnElement = false;
                                                });
                                                
                                                // Keep click handler as fallback for accessibility (keyboard, etc.)
                                                suggestionElement.addEventListener('click', async (e) => {
                                                    // Only handle click if mouseup didn't already handle it
                                                    if (!window.suggestionBeingClicked) {
                                                        if (isDevMode) console.log('🖱️ Click event fallback triggered');
                                                        await handleSuggestionSelection();
                                                    }
                                                });

                                                suggestionsContainer.appendChild(suggestionElement);
                                            }
                                        }
                                    } catch (error) {
                                        console.error('Error fetching suggestions:', error);
                                    }
                                }, 300);
                            });

                            // Function to replace clear icon with warning icon (moved to global scope)
                            if (typeof window.replaceClearIconWithWarning === 'undefined') {
                                window.replaceClearIconWithWarning = function(inputElement) {
                                    // Check if this input has a valid suggestion selected
                                    const hasValidSuggestion = window.cachedSelectedOption && 
                                                             Array.isArray(window.cachedSelectedOption) && 
                                                             window.cachedSelectedOption.length > 0 &&
                                                             window.cachedSelectedOption[0] && 
                                                             window.cachedSelectedOption[0].formatted_address &&
                                                             window.cachedSelectedOption[0].formatted_address !== '';
                                    
                                    // Don't show warning if a valid suggestion is selected AND the input value matches
                                    if (hasValidSuggestion) {
                                        const cachedValue = window.cachedSelectedOption[0].displayName || window.cachedSelectedOption[0].formatted_address || window.cachedSelectedOption[0].name || '';
                                        const currentValue = inputElement.value.trim();
                                        
                                        if (currentValue === cachedValue) {
                                            return;
                                        }
                                    }
                                    
                                    const clearIcon = inputElement.parentElement.querySelector('.clear_content.large, .clear_content.medium, .clear_content');
                                    if (clearIcon) {
                                        // Store original icon class and container class
                                        const originalIconClass = clearIcon.querySelector('i').className;
                                        const originalContainerClass = clearIcon.className;
                                        
                                        // Replace icon class but preserve the container class (large/medium)
                                        clearIcon.querySelector('i').className = 'fa fa-exclamation-circle';
                                        
                                        // Add clicked class for tooltip
                                        clearIcon.classList.add('clicked');
                                        
                                        // Show tooltip with error message
                                        $(clearIcon).popover({
                                            content: `Please select a location from the suggestions dropdown to continue.`,
                                            container: 'body',
                                            placement: 'top',
                                            trigger: 'manual'
                                        });
                                        $(clearIcon).popover('show');
                                        warningMessageWasTriggered = true;
                                        
                                        // Restore original icon after 3 seconds
                                        const warningTimeoutId = setTimeout(() => {
                                            if (clearIcon.querySelector('i').className.includes('fa-exclamation-circle')) {
                                                clearIcon.querySelector('i').className = originalIconClass;
                                                clearIcon.className = originalContainerClass;
                                                
                                                $(clearIcon).popover('hide');
                                                $(clearIcon).popover('destroy');
                                                clearIcon.classList.remove('clicked');
                                                warningMessageWasTriggered = false;
                                            }
                                        }, 3000);
                                        
                                        // Store the timeout ID on the icon element for potential cancellation
                                        clearIcon.dataset.warningTimeoutId = warningTimeoutId;
                                    }
                                };
                            }
                            
                            // Handle focus/blur
                            input.addEventListener('focus', () => {
                                // Clear any existing tooltips when user focuses into the field
                                const clearIcon = input.parentElement.querySelector('.clear_content.large, .clear_content.medium, .clear_content');
                                if (clearIcon) {
                                    // Clear any pending warning timeout
                                    if (clearIcon.dataset.warningTimeoutId) {
                                        clearTimeout(parseInt(clearIcon.dataset.warningTimeoutId));
                                        delete clearIcon.dataset.warningTimeoutId;
                                    }
                                    
                                    $(clearIcon).popover('hide');
                                    $(clearIcon).popover('destroy');
                                    clearIcon.classList.remove('clicked');
                                    
                                    // Restore original icon if it was changed
                                    const iconElement = clearIcon.querySelector('i');
                                    if (iconElement && iconElement.className.includes('fa-exclamation-circle')) {
                                        iconElement.className = 'fa fa-times-circle';
                                    }
                                }
                                
                                if (input.value.trim().length >= 2) {
                                    updateContainerPosition();
                                    suggestionsContainer.style.display = 'block';
                                }
                            });
                            
                            // Handle blur event - when user leaves the field
                            input.addEventListener('blur', () => {
                                // Don't show warning if user is clicking a suggestion
                                if (window.suggestionBeingClicked) {
                                    return;
                                }
                                
                                // Store the value at blur start to detect if Google's autocomplete changes it
                                const valueAtBlurStart = input.value;
                                
                                // Check if there's a valid suggestion selected
                                const hasValidSuggestion = window.cachedSelectedOption && 
                                                         Array.isArray(window.cachedSelectedOption) && 
                                                         window.cachedSelectedOption.length > 0 &&
                                                         window.cachedSelectedOption[0] && 
                                                         window.cachedSelectedOption[0].formatted_address &&
                                                         window.cachedSelectedOption[0].formatted_address !== '';
                                
                                // Wait a bit to see if Google's autocomplete widget changes the value
                                setTimeout(() => {
                                    // Don't clear if a suggestion is being clicked
                                    if (window.suggestionBeingClicked) {
                                        return;
                                    }
                                    
                                    // Re-check if a suggestion was selected during the delay
                                    const currentHasValidSuggestion = window.cachedSelectedOption && 
                                                                     Array.isArray(window.cachedSelectedOption) && 
                                                                     window.cachedSelectedOption.length > 0 &&
                                                                     window.cachedSelectedOption[0] && 
                                                                     window.cachedSelectedOption[0].formatted_address &&
                                                                     window.cachedSelectedOption[0].formatted_address !== '';
                                    
                                    const valueAfterBlur = input.value;
                                    
                                    // If no valid suggestion was selected, prevent any auto-filled values
                                    if (!currentHasValidSuggestion) {
                                        // Check if the value changed (Google's autocomplete might have auto-filled)
                                        if (valueAfterBlur !== valueAtBlurStart) {
                                            // Restore the original value the user typed
                                            input.value = valueAtBlurStart;
                                        }
                                        
                                        // If the original value was just partial text (like "Lo"), clear it completely
                                        const preloaded_location_value = ``;
                                        const hasPreloadedValue = preloaded_location_value && 
                                                                 preloaded_location_value !== '' && 
                                                                 preloaded_location_value !== 'undefined';
                                        
                                        if ((!hasPreloadedValue || valueAtBlurStart !== preloaded_location_value) &&
                                            (valueAtBlurStart.length < 3 || (!valueAtBlurStart.includes(',') && !valueAtBlurStart.match(/\d/)))) {
                                            // Set a flag to prevent other scripts from setting values
                                            window.inputClearedByUser = true;
                                            window.inputClearedTimestamp = Date.now();
                                            window.clearedInputId = input.id;
                                            
                                            // Clear the input
                                            input.value = '';
                                            
                                            // Monitor and block any attempts to set a value for the next 2 seconds
                                            const blockValueChanges = () => {
                                                if (input.value && input.value.trim() !== '' && input.value !== valueAtBlurStart) {
                                                    input.value = '';
                                                }
                                            };
                                            
                                            // Check immediately and repeatedly
                                            blockValueChanges();
                                            setTimeout(blockValueChanges, 10);
                                            setTimeout(blockValueChanges, 50);
                                            setTimeout(blockValueChanges, 100);
                                            setTimeout(blockValueChanges, 200);
                                            setTimeout(blockValueChanges, 500);
                                            setTimeout(blockValueChanges, 1000);
                                            
                                            // Remove the flag after 2 seconds
                                            setTimeout(() => {
                                                window.inputClearedByUser = false;
                                                window.clearedInputId = null;
                                            }, 2000);
                                        }
                                    }
                                }, 200);
                                
                                // Check if we should show warning
                                const hasValue = input.value && input.value.trim().length > 0;
                                
                                // Check if there's preloaded data from URL parameters
                                const preloaded_place_id = ``;
                                const preloaded_location_value = ``;
                                const hasPreloadedData = (preloaded_place_id && preloaded_place_id !== '' && preloaded_place_id !== 'undefined') || 
                                                       (preloaded_location_value && preloaded_location_value !== '' && preloaded_location_value !== 'undefined');
                                
                                // Check if current input value matches preloaded data
                                const currentValue = input.value.trim();
                                const preloadedValueMatches = preloaded_location_value && 
                                                             preloaded_location_value !== '' && 
                                                             preloaded_location_value !== 'undefined' && 
                                                             currentValue === preloaded_location_value;
                                
                                // Hide suggestions container after a short delay to allow for clicks
                                setTimeout(() => {
                                    suggestionsContainer.style.display = 'none';
                                    suggestionsContainer.classList.remove('visible');
                                }, 150);
                                
                                // Show warning if:
                                // 1. Input has value AND
                                // 2. No valid suggestion AND (no preloaded data OR preloaded value doesn't match) AND
                                // 3. Values don't match (if there is a valid suggestion)
                                if (hasValue) {
                                    // If we have preloaded data AND the current value matches the preloaded value, don't show warning
                                    if (hasPreloadedData && preloadedValueMatches) {
                                        return;
                                    }
                                    
                                    if (!hasValidSuggestion) {
                                        // Add a small delay to allow for suggestion selection
                                        setTimeout(() => {
                                            const currentHasValidSuggestion = window.cachedSelectedOption && 
                                                                             Array.isArray(window.cachedSelectedOption) && 
                                                                             window.cachedSelectedOption.length > 0 &&
                                                                             window.cachedSelectedOption[0] && 
                                                                             window.cachedSelectedOption[0].formatted_address &&
                                                                             window.cachedSelectedOption[0].formatted_address !== '';
                                            
                                            if (!currentHasValidSuggestion && !window.suggestionBeingClicked) {
                                                window.replaceClearIconWithWarning(input);
                                            }
                                        }, 100);
                                    } else {
                                        // Check if values match
                                        const cachedValue = window.cachedSelectedOption[0].displayName || window.cachedSelectedOption[0].formatted_address || window.cachedSelectedOption[0].name || '';
                                        const currentValue = input.value.trim();
                                        
                                        if (currentValue !== cachedValue) {
                                            window.replaceClearIconWithWarning(input);
                                        }
                                    }
                                }
                            });

                            // Close suggestions when clicking outside
                            document.addEventListener('click', (e) => {
                                if (!input.contains(e.target) && !suggestionsContainer.contains(e.target)) {
                                    suggestionsContainer.style.display = 'none';
                                }
                            });

                            // Handle keyboard navigation
                            input.addEventListener('keydown', (e) => {
                                const pacItems = suggestionsContainer.querySelectorAll('.pac-item');
                                const selectedItem = suggestionsContainer.querySelector('.pac-item.selected');
                                let currentIndex = selectedItem ? Array.from(pacItems).indexOf(selectedItem) : -1;

                                // Prevent form submission when suggestions are visible
                                if (e.key === 'Enter' || e.keyCode === 13) {
                                    const visibleContainers = document.querySelectorAll('.pac-container');
                                    let visibleCount = 0;
                                    visibleContainers.forEach(container => {
                                        if (container.style.display !== 'none') {
                                            visibleCount++;
                                        }
                                    });
                                    if (visibleCount > 0) {
                                        e.preventDefault();
                                        if (selectedItem) {
                                            // Create and dispatch a click event on the selected item
                                            const clickEvent = new MouseEvent('click', {
                                                bubbles: true,
                                                cancelable: true,
                                                view: window
                                            });
                                            selectedItem.dispatchEvent(clickEvent);
                                            suggestionsContainer.style.display = 'none';
                                        }
                                        return;
                                    }
                                }

                                if (e.key === 'ArrowDown') {
                                    e.preventDefault();
                                    if (suggestionsContainer.style.display !== 'none' && pacItems.length > 0) {
                                        // Remove selection from current item
                                        if (selectedItem) {
                                            selectedItem.classList.remove('selected');
                                        }
                                        // Select next item or first item if at end
                                        currentIndex = (currentIndex + 1) % pacItems.length;
                                        pacItems[currentIndex].classList.add('selected');
                                    }
                                } else if (e.key === 'ArrowUp') {
                                    e.preventDefault();
                                    if (suggestionsContainer.style.display !== 'none' && pacItems.length > 0) {
                                        // Remove selection from current item
                                        if (selectedItem) {
                                            selectedItem.classList.remove('selected');
                                        }
                                        // Select previous item or last item if at start
                                        currentIndex = currentIndex <= 0 ? pacItems.length - 1 : currentIndex - 1;
                                        pacItems[currentIndex].classList.add('selected');
                                    }
                                } else if (e.key === 'Escape') {
                                    suggestionsContainer.style.display = 'none';
                                }
                            });

                            // Add styles for selected item
                            const selectedStyle = document.createElement('style');
                            selectedStyle.textContent = `
                                .pac-item.selected {
                                    background-color: #f5f5f5;
                                }
                                .pac-item {
                                    cursor: pointer;
                                }
                            `;
                            document.head.appendChild(selectedStyle);

                            // Initialize with a session token
                            refreshToken();

                            // Set initialization flags
                            input.setAttribute('data-autocomplete-initialized', 'true');
                            input.setAttribute('data-google-autocomplete-initialized', 'true');
                            input.setAttribute('data-pac-initialized', 'true');
                        } catch (error) {
                            console.error('Error initializing autocomplete:', error);
                            input.setAttribute('data-autocomplete-error', 'true');
                        }
                    });

                    placesInitialized = true;
                    

                    
                    // Trigger PAC banners after places are initialized
                   // console.log('Checking if triggerPacBanners function exists...');
                    if (typeof window.triggerPacBanners === 'function') {
                        window.triggerPacBanners();
                    } else {
                      //  console.log('triggerPacBanners function not found');
                    }

                } catch (error) {
                    console.error('Failed to initialize Places API:', error);
                    throw error;
                }
            }

            // Initialize Google Maps when needed
            async function initializeGoogleMaps() {
                try {
                    await loadGoogleMaps();
                    await initializeAutocomplete();
                } catch (error) {
                    console.error('Error in Google Maps initialization:', error);
                }
            }

            // Initialize event listeners once DOM is loaded
            document.addEventListener('DOMContentLoaded', () => {
                // Restore cached data from sessionStorage if it exists
                const cachedData = sessionStorage.getItem("google_result");
				
                if (cachedData) {
                    try {
                        const parsedData = JSON.parse(cachedData);
                        
                        // Reconstruct the geometry object with proper methods
                        if (parsedData[0] && parsedData[0].geometry) {
                            const lat = parsedData[0].geometry.location.lat;
                            const lng = parsedData[0].geometry.location.lng;
                            const sw = parsedData[0].geometry.viewport.sw;
                            const ne = parsedData[0].geometry.viewport.ne;
                            
                            parsedData[0].geometry = {
                                location: {
                                    lat: () => lat,
                                    lng: () => lng
                                },
                                viewport: {
                                    getSouthWest: () => ({
                                        lat: () => sw.lat,
                                        lng: () => sw.lng
                                    }),
                                    getNorthEast: () => ({
                                        lat: () => ne.lat,
                                        lng: () => ne.lng
                                    })
                                },
                                bounds: {
                                    getSouthWest: () => ({
                                        lat: () => sw.lat,
                                        lng: () => sw.lng
                                    }),
                                    getNorthEast: () => ({
                                        lat: () => ne.lat,
                                        lng: () => ne.lng
                                    })
                                }
                            };
                        }
                        
                        window.cachedSelectedOption = parsedData;
                        
                        // Update the input field with the cached location
                        const inputs = document.querySelectorAll('.googleSuggest, #location_google_maps_header, .google-writen-location, input[name="lead_location"], .fill_location');
                        inputs.forEach(input => {
                            if (parsedData[0] && parsedData[0].name) {
                                input.value = parsedData[0].name;
                            }
                        });
                    } catch (error) {
                        console.error('Error restoring cached data:', error);
                    }
                }

                const inputs = document.querySelectorAll('.googleSuggest, #location_google_maps_header, .google-writen-location, input[name="lead_location"], .fill_location');
                
                inputs.forEach(input => {
                    if (input.getAttribute('data-listeners-initialized')) {
                        return;
                    }
                    /** 
                     * 
                     * <div class="views pull-right ">
                    <i class="fa fa-th-list activeView listView"></i>
                            <i class="fa fa-th js-click gridView hidden-xs"></i>
                            <i class="fa fa-map-marker mapView" style="display: inline-block;"></i>
            </div>
                    */
					
                    // Initialize immediately for the header location input
					input.addEventListener('focus', initializeGoogleMaps, { once: true });
                    // Add input change handler to clear cache when input is manually changed
                    let lastValue = input.value;
                    input.addEventListener('input', () => {
                        if (input.value !== lastValue) {
                            lastValue = input.value;
                            
                            // Clear cached selection when user types new text
                            if (window.cachedSelectedOption && window.cachedSelectedOption[0]) {
                                const currentValue = window.cachedSelectedOption[0].formatted_address || window.cachedSelectedOption[0].name || '';
                                
                                if (input.value !== currentValue) {
                                    window.cachedSelectedOption = null;
                                    sessionStorage.removeItem("google_result");
                                }
                            }
                            
                            if (!input.value.trim()) {
                                window.cachedSelectedOption = null;
                                sessionStorage.removeItem("google_result");
                            }
                        }
                    });

                    input.setAttribute('data-listeners-initialized', 'true');
                });
                // Add form submission handler
                $('.website-search').submit(function (e) {
                    if (window.isSubmittingMainSearch) {
                        e.preventDefault();
                        return false;
                    }

                    var currentForm = $(this);
                    var locationInput = $(this).find(".googleLocation");
                    cachedSelectedOption = window.cachedSelectedOption;

                    var $submitButton = currentForm.find('input[type=submit], button[type=submit]');
                    

                    if (locationInput.val() != "" && typeof locationInput.val() != 'undefined') {
                        // Check if a valid suggestion was selected
                        const hasValidSuggestion = window.cachedSelectedOption && 
                                                 Array.isArray(window.cachedSelectedOption) && 
                                                 window.cachedSelectedOption.length > 0 &&
                                                 window.cachedSelectedOption[0] && 
                                                 window.cachedSelectedOption[0].formatted_address &&
                                                 window.cachedSelectedOption[0].formatted_address !== '';
                        
                        // Check if there's preloaded data from URL parameters
                        const preloaded_place_id = ``;
                        const preloaded_location_value = ``;
                        const hasPreloadedData = (preloaded_place_id && preloaded_place_id !== '' && preloaded_place_id !== 'undefined') || 
                                               (preloaded_location_value && preloaded_location_value !== '' && preloaded_location_value !== 'undefined');
                        
                        // Check if current input value matches preloaded data
                        const currentInputValue = locationInput.val().trim();
                        const preloadedValueMatches = preloaded_location_value && 
                                                     preloaded_location_value !== '' && 
                                                     preloaded_location_value !== 'undefined' && 
                                                     currentInputValue === preloaded_location_value;
                        
                        if (isDevMode) {
                            console.log('Location input value:', currentInputValue);
                            console.log('Preloaded location value:', preloaded_location_value);
                            console.log('Preloaded value matches current input:', preloadedValueMatches);
                        }
                        
                        if (!hasValidSuggestion && !(hasPreloadedData && preloadedValueMatches)) {
                            if (isDevMode) {
                                console.log('❌ No valid suggestion selected and preloaded data does not match current input - preventing form submission');
                                console.log('cachedSelectedOption:', window.cachedSelectedOption);
                                console.log('hasPreloadedData:', hasPreloadedData);
                                console.log('preloadedValueMatches:', preloadedValueMatches);
                            }
                            
                            // Show warning icon and prevent submission
                            const inputElement = locationInput[0];
                            if (inputElement && typeof window.replaceClearIconWithWarning === 'function') {
                                window.replaceClearIconWithWarning(inputElement);
                            }
                            
                            e.preventDefault();
                            return false;
                        }
                        
                        if (hasPreloadedData && preloadedValueMatches) {
                            if (isDevMode) console.log('✅ Preloaded data matches current input - allowing form submission');
                        }
                        
                        // Check if warning message was triggered
                        if (warningMessageWasTriggered) {
                            if (isDevMode) console.log('❌ Warning message was triggered - preventing form submission');
                            e.preventDefault();
                            return false;
                        }
                        
                        if (isDevMode) console.log('✅ Valid suggestion selected - allowing form submission');
                        
                        // Disable submit button immediately
                        window.isSubmittingMainSearch = true;
                        $submitButton.prop('disabled', true);
                        
                        e.preventDefault();
                        var form = currentForm;
                        var urlGET = form.serialize();
                        var formActionUrl = form.attr("action");
                        var locationValue = locationInput.val();
                        var place_id_in_url = ``;
                        var location_value_in_url = ``;
                        const mainCountry = '';
                        var inputOptions  = {};
                        var placeIdFound = false;
                        
                        // Prioritize selected suggestion over preloaded data
                        if(cachedSelectedOption && cachedSelectedOption[0] && cachedSelectedOption[0].formatted_address && cachedSelectedOption[0].formatted_address != ''){
                            if (isDevMode) console.log('???? Using selected suggestion for geocoding:', cachedSelectedOption[0].formatted_address);
                            inputOptions = {
                                address:cachedSelectedOption[0].formatted_address
                            }
                        }else if (place_id_in_url != '' && place_id_in_url != 'undefined' && place_id_in_url != null){
                            if (isDevMode) console.log('???? Using preloaded place_id for geocoding:', place_id_in_url);
                            inputOptions = {
                                placeId:place_id_in_url
                            }
                            placeIdFound = true;
                        }else{
                            if (isDevMode) console.log('???? Using current input value for geocoding:', locationValue);
                            inputOptions = {
                                address:locationValue
                            }
                        }

                        const language = "en";

                        if (language) {
                            inputOptions.language = language;
                        }
                        if (mainCountry && placeIdFound == false) {
                            inputOptions.componentRestrictions = {country: mainCountry};
                            inputOptions.region = mainCountry;
                        }

                        if (typeof cachedSelectedOption == 'undefined' || !cachedSelectedOption || typeof cachedSelectedOption[0] == 'undefined') {
                            cachedSelectedOption = [{
                                'formatted_address': ''
                            }];
                        }

                        if (isDevMode) {
                            console.log(inputOptions);
                            console.log('cachedSelectedOption',cachedSelectedOption);
                        }

                        if (isDevMode) {
                            console.log('locationValue',locationValue);
                            if (cachedSelectedOption && cachedSelectedOption[0]) {
                                console.log('cachedSelectedOption[0][formatted_address]',cachedSelectedOption[0]['formatted_address']);
                            } else {
                                console.log('cachedSelectedOption[0][formatted_address]', 'null or undefined');
                            }
                        }
                        geocoder = new google.maps.Geocoder();
                        geocoder.geocode(inputOptions, function (results, status) {
                            if (status == google.maps.GeocoderStatus.OK) {
                                if(isDevMode){
                                    console.log('geocode result with formatted_address:',results[0].formatted_address);
                                    console.log('original geocode result',results[0]);
                                }

                                // Prioritize selected suggestion over preloaded data for formatted_address
                                if(cachedSelectedOption && cachedSelectedOption[0] && cachedSelectedOption[0]['suggestion_address'] != '' && cachedSelectedOption[0]['suggestion_address'] != 'undefined' && cachedSelectedOption[0]['suggestion_address'] != null){
                                    if (isDevMode) console.log('???? Using selected suggestion address:', cachedSelectedOption[0]['suggestion_address']);
                                    results[0].formatted_address = cachedSelectedOption[0]['suggestion_address'];
                                }else if(location_value_in_url != '' && location_value_in_url != 'undefined' && location_value_in_url != null){
                                    if (isDevMode) console.log('???? Using preloaded location value:', location_value_in_url);
                                    results[0].formatted_address = location_value_in_url;
                                }

                                if(cachedSelectedOption && cachedSelectedOption[0] && cachedSelectedOption[0]['geometry']){
                                    results[0].geometry = cachedSelectedOption[0]['geometry'];
                                }

                                if(cachedSelectedOption && cachedSelectedOption[0] && cachedSelectedOption[0]['types']){
                                    results[0].types = cachedSelectedOption[0]['types'];
                                }

                                parseInfoToSearch(results, urlGET, formActionUrl);
                            } else {
                                var urlPath = formActionUrl;
                                var redirect = urlPath + "?" + urlGET;
                                window.location.href = redirect;
                            }
                        });
                        
                    }
                });

                // Add click handlers for submit buttons
                $('.website-search [type=submit]').click(async function (e) {
                    e.preventDefault();
                    var nativeForm = $(this).closest('form')[0];
                    if (nativeForm && typeof nativeForm.reportValidity === 'function' && !nativeForm.reportValidity()) {
                        return false;
                    }
                    await initializeGoogleMaps();
                    $(this).closest('form').submit();
                });

                // Auto-detect location on page load if settings are enabled
                var geocodeVisitorsSetting = '1';
                var geocodingMethod = 'HTML5';
                if (geocodeVisitorsSetting == 1 && (geocodingMethod === "HTML5" || geocodingMethod === "IP") && $('.googleSuggest').length > 0 && $('.googleSuggest').val() == '') {
                    initializeGoogleMaps().then(function() {
                        populateSearchFields();
                    });
                }
            });

            function parseInfoToSearch(results, urlGET, formActionUrl) {
                var parameters = {};
                
                if (!results || !results.length) {
                    return;
                }

                const result = results[0];
               // console.log('geocode result',result);

                let remainingComponents = [...(result.address_components || [])];
                
                // Find components in hierarchical order and remove them from the search pool
                const countryComponent = remainingComponents.find(comp => comp.types.includes('country'));
                if (countryComponent) {
                    remainingComponents = remainingComponents.filter(comp => comp !== countryComponent);
                }

                const stateComponent = remainingComponents.find(comp => comp.types.includes('administrative_area_level_1'));
                if (stateComponent) {
                    remainingComponents = remainingComponents.filter(comp => comp !== stateComponent);
                }

                const countyComponent = remainingComponents.find(comp => comp.types.includes('administrative_area_level_2'));
                if (countyComponent) {
                    remainingComponents = remainingComponents.filter(comp => comp !== countyComponent);
                }

                const cityComponent = remainingComponents.find(comp => {
                    if (!comp.types.some(type => cityTypes.includes(type))) {
                        return false;
                    }
                    /* CT counties come back as colloquial_area — never match them as the city. */
                    if (comp.types.includes('colloquial_area')
                        && window.bdIsColloquialCounty(comp.long_name, result.place_id)) {
                        return false;
                    }
                    return true;
                });
                if (cityComponent) {
                    remainingComponents = remainingComponents.filter(comp => comp !== cityComponent);
                }

                // Match ONLY true postal-code types. postalTypes also contains
                // street_number/route/premise (used for city detection), which on
                // a premise result captured the street number as the ZIP.
                const postalComponent = remainingComponents.find(comp => comp.types.some(type => ['postal_code', 'postal_code_prefix'].includes(type)));
                if (postalComponent) {
                    remainingComponents = remainingComponents.filter(comp => comp !== postalComponent);
                }

                // Set location value using the formatted address but remove USA
                if (result.formatted_address) {
                    const addressParts = result.formatted_address.split(',').map(part => part.trim());
                    // Remove USA from the end if present
                    if (addressParts[addressParts.length - 1].trim() === 'USA') {
                        addressParts.pop();
                    }
                    parameters.location_value = addressParts.join(', ');
                } else if (result.name) {
                    parameters.location_value = result.name;
                }

                // Set address components.
                // Preserve the (cityComponent || postalComponent) guard so postal-only
                // geocodes still trigger downstream city handling, but only assign
                // long_name when cityComponent is actually defined — filtering out
                // CT colloquial counties (above) makes cityComponent undefined more
                // often, and the previous unconditional .long_name access would throw.
                if (cityComponent || postalComponent) {
                    if (cityComponent) {
                        parameters.city = cityComponent.long_name;
                    }
                }
                if (countyComponent) {
                    // Remove the extra "County" word
                    parameters.county_sn = countyComponent.long_name;
                    if (parameters.county_sn.endsWith('County County')) {
                        parameters.county_sn = parameters.county_sn.replace('County County', 'County');
                    }
                }
                if (stateComponent) {
                    parameters.adm_lvl_1_sn = stateComponent.short_name;
                    parameters.stateSearchLN = stateComponent.long_name;
                    parameters.stateSearch = stateComponent.short_name;
                }
                if (countryComponent) {
                    parameters.country_sn = countryComponent.short_name;
                }
                if (postalComponent) {
                    parameters.postal_code = postalComponent.long_name;
                }

                // Improved location type handling
                const types = result.types || [];

                // Map Google Places types to our location types
                const typeMapping = {
                    'route': 'route',
                    'street_address': 'street_address',
                    'premise': 'premise',
                    'locality': 'locality',
                    'postal_code': 'postal_code',
                    'administrative_area_level_2': 'administrative_area_level_2',
                    'administrative_area_level_1': 'administrative_area_level_1',
                    'country': 'country',
                    'colloquial_area': 'locality',
                    'sublocality': 'locality',
                    'sublocality_level_1': 'locality',
                    'sublocality_level_2': 'locality',
                    'sublocality_level_3': 'locality',
                    'sublocality_level_4': 'locality',
                    'sublocality_level_5': 'locality',
                    'neighborhood': 'locality',
                    'political': 'locality',
                    'postal_town': 'locality',
                    'natural_feature': 'natural_feature',
                    'point_of_interest': 'point_of_interest',
                    'establishment': 'establishment',
                    'intersection': 'intersection',
                    'park': 'park',
                    'ward': 'locality'
                };

                // Find the first matching type
                parameters.location_type = null;
                for (const type of types) {
                    if (typeMapping[type]) {
                        parameters.location_type = typeMapping[type];
                        break;
                    }
                }

                // If no matching type found, use a default
                if (!parameters.location_type) {
                    parameters.location_type = 'locality';
                }

                // When searching by city/locality, omit postal_code — Google returns
                // a partial zip prefix that doesn't match all members in the city
                if (parameters.location_type == 'locality' && parameters.postal_code) {
                    delete parameters.postal_code;
                }

                // Set formatted address without USA
                if (result.formatted_address) {
                    parameters.faddress = result.formatted_address.split(',').map(part => part.trim()).filter(part => part !== 'USA').join(', ');
                } else {
                    parameters.faddress = parameters.location_value;
                }

                // Handle geometry and bounds
                if (result.geometry) {
                    const location = result.geometry.location;
                    const viewport = result.geometry.viewport;

                    if (location) {
                        parameters.lat = typeof location.lat === 'function' ? location.lat() : location.lat;
                        parameters.lng = typeof location.lng === 'function' ? location.lng() : location.lng;
                    }

                    if (viewport) {
                        const sw = typeof viewport.getSouthWest === 'function' ? viewport.getSouthWest() : viewport.sw;
                        const ne = typeof viewport.getNorthEast === 'function' ? viewport.getNorthEast() : viewport.ne;

                        parameters.swlat = typeof sw.lat === 'function' ? sw.lat() : sw.lat;
                        parameters.nelat = typeof ne.lat === 'function' ? ne.lat() : ne.lat;
                        parameters.swlng = typeof sw.lng === 'function' ? sw.lng() : sw.lng;
                        parameters.nelng = typeof ne.lng === 'function' ? ne.lng() : ne.lng;
                    }
                }

                parameters.place_id = result.place_id;

                // Parse urlGET into a URLSearchParams object
                const mergedParams = new URLSearchParams(urlGET);

                // Add/override with new parameters
                Object.entries(parameters).forEach(([key, value]) => {
                    if (value !== undefined && value !== null && value !== '') {
                        mergedParams.set(key, value); // set() will override if already present
                    }
                });

                // Get the final URL
                const finalUrl = formActionUrl + "?" + mergedParams.toString();
                window.location.href = finalUrl;
            }

            async function populateSearchFields(){
                var prePopulateLocationSetting = '1';
                var geolocationMethod = 'HTML5';

                // If coordinates are 0, try to get from sessionStorage
                if (vlat === 0 || vlon === 0) {
                    getCoordinatesFromSession();
                }

                if (typeof google != 'undefined' && prePopulateLocationSetting == 1 && (geolocationMethod === "HTML5" || geolocationMethod === "IP") && (vlat !== '' && vlon !== '' && vlat != undefined && vlon != undefined && vlat != 0 && vlon != 0)) {
                    const visitorLatLng = new google.maps.LatLng(parseFloat(vlat), parseFloat(vlon));
                    const geocoder = new google.maps.Geocoder();
                    
                    try {
                        const results = await geocoder.geocode({ location: visitorLatLng });
                        
                        if (results.results && results.results[0]) {
                            const formattedAddress = [];
                            window.cachedSelectedOption = results.results;
                            const preFormattedStructure = {
                                "locality": "long_name",
                                "administrative_area_level_2": "long_name",
                                "administrative_area_level_1": "long_name",
                                "country": "long_name"
                            };

                            Object.entries(preFormattedStructure).forEach(([type, nameType]) => {
                                const component = results.results[0].address_components.find(comp => comp.types[0] === type);
                                if (component) {
                                    formattedAddress.push(component[nameType]);
                                }
                            });

                            $('.googleSuggest').each(function () {
                                if ($(this).val() == '') {
                                    if (formattedAddress.length > 0) {
                                        $(this).val(formattedAddress.join(', '));
                                        clearContent($(this));
                                    }
                                }
                            });
                        }
                    } catch (error) {
                        $('.googleSuggest').each(function () {
                            $(this).val('');
                        });
                    }
                }
            }

            function showError(error) {
                switch (error.code) {
                    case error.PERMISSION_DENIED:
                        $('.fill_location.clicked').popover({
                            content: `Your local browser settings have prevented location targeting. Please enable location permissions in your browser settings.`,
                            container: 'body'
                        });
                        $('.fill_location.clicked').popover('toggle');
                        setTimeout(function () {
                            $('.fill_location.clicked').popover('hide');
                            $('.fill_location.clicked').removeClass('clicked');
                        }, 2000);
                        break;
                    case error.POSITION_UNAVAILABLE:
                        console.log("Location information is unavailable.");
                        break;
                    case error.TIMEOUT:
                        console.log("The request to get user location timed out.");
                        break;
                    case error.UNKNOWN_ERROR:
                        console.log("An unknown error occurred.");
                        break;
                }
            }

            if (navigator.geolocation) {
                if ($(".googleSuggest")[0]) {
                    $(document).on('click', '.fill_location', function getCXPosition() {
                        // Prevent multiple simultaneous geolocation requests
                        if (isGettingLocation) {
                            return;
                        }
                        
                        var $button = $(this);
                        $button.addClass('clicked');
                        var startPos;
                        
                        // Set flag to prevent concurrent requests
                        isGettingLocation = true;
                        
                        // Function to actually get the position
                        var attemptGetPosition = function() {
                            // Try with shorter timeout first for faster response
                            var geoOptions = {
                                enableHighAccuracy: false, // Use false for faster response
                                timeout: 8000, // 8 second timeout (reduced for faster failure)
                                maximumAge: 300000 // Accept cached position up to 5 minutes old
                            };
                            
                            navigator.geolocation.getCurrentPosition(function (position) {
                            startPos = position;
                            vlat = startPos.coords.latitude;
                            vlon = startPos.coords.longitude;
                            
                            // Validate coordinates before proceeding
                            if (!vlat || !vlon || vlat === 0 || vlon === 0) {
                                isGettingLocation = false;
                                $button.removeClass('clicked');
                                return;
                            }
                            
                            // Save coordinates to sessionStorage
                            saveCoordinatesToSession(vlat, vlon);
                            
                            $.get("/api/data/html/get/data_widgets/widget_name", {
                                "vlat": vlat,
                                "vlon": vlon,
                                "name": "Website - Save Coordinates Session"
                            });
                            (async function () {
                                await initializeGoogleMaps();
                                populateSearchFields();
                                isGettingLocation = false;
                                $button.removeClass('clicked');
                            })();
                        }, function(error) {
                            // Clear flag on error
                            isGettingLocation = false;
                            $button.removeClass('clicked');
                            
                            // For timeout errors, try sessionStorage as fallback
                            if (error.code === 3) {
                                if (getCoordinatesFromSession()) {
                                    // Use cached coordinates
                                    $.get("/api/data/html/get/data_widgets/widget_name", {
                                        "vlat": vlat,
                                        "vlon": vlon,
                                        "name": "Website - Save Coordinates Session"
                                    });
                                    (async function () {
                                        await initializeGoogleMaps();
                                        populateSearchFields();
                                        isGettingLocation = false;
                                        $button.removeClass('clicked');
                                    })();
                                } else {
                                    $button.popover({
                                        content: `Location request timed out. Please ensure location services are enabled and grant permission when prompted.`,
                                        container: 'body'
                                    });
                                    $button.popover('show');
                                    setTimeout(function() {
                                        $button.popover('hide');
                                    }, 5000);
                                }
                            } else {
                                showError(error);
                            }
                        }, geoOptions);
                        };
                        
                        // Check if geolocation permission is already denied (but don't block if it's prompt)
                        if (navigator.permissions && navigator.permissions.query) {
                            navigator.permissions.query({name: 'geolocation'}).then(function(result) {
                                if (result.state === 'denied') {
                                    isGettingLocation = false;
                                    $button.removeClass('clicked');
                                    showError({code: 1, message: 'Permission denied'});
                                    return;
                                } else {
                                    // Permission is granted or prompt - proceed with geolocation
                                    attemptGetPosition();
                                }
                            }).catch(function(err) {
                                // If permission API not supported, proceed anyway
                                attemptGetPosition();
                            });
                        } else {
                            // Permission API not available, proceed with geolocation
                            attemptGetPosition();
                        }
                    })
                }
            } else {
                console.log('Geolocation is not supported for this Browser/OS version yet.');
            }

            function getUrlParameter(sParam) {
                var sPageURL = window.location.search.substring(1);
                var sURLVariables = sPageURL.split('&');

                for (var i = 0; i < sURLVariables.length; i++) {
                    var sParameterName = sURLVariables[i].split('=');

                    if (sParameterName[0] == sParam) {
                        return decodeURIComponent(sParameterName[1]);
                    }
                }
            }
        </script>
        <style>
/* YouTube Lazy Load Styles */
.youtube-lazy-container {
	position: relative;
	display: block;
	cursor: pointer;
	overflow: hidden;
	background: #000;
	margin: 0;
}
.youtube-lazy-thumbnail {
	display: block !important;
	width: 100% !important;
	height: 100% !important;
	object-fit: cover !important;
	position: absolute !important;
	top: 0 !important;
	left: 0 !important;
	transition: opacity 0.3s;
}
.youtube-lazy-container iframe {
	display: block !important;
	width: 100% !important;
	height: 100% !important;
	position: absolute !important;
	top: 0 !important;
	left: 0 !important;
	border: 0 !important;
}
.youtube-lazy-play {
	position: absolute;
	top: 50%;
	left: 50%;
	transform: translate(-50%, -50%);
	width: clamp(40px, 12vw, 68px);
	height: clamp(28px, 8.5vw, 48px);
	background: rgba(255, 0, 0, 0.8);
	border-radius: clamp(8px, 2vw, 12px);
	display: flex;
	align-items: center;
	justify-content: center;
	transition: background 0.2s;
	z-index: 1;
}
.youtube-lazy-container:hover .youtube-lazy-play {
	background: rgba(255, 0, 0, 1);
}
.youtube-lazy-play::before {
	content: '\F4F4';
	font-family: 'bootstrap-icons';
	color: white;
	font-size: clamp(14px, 4vw, 24px);
	display: flex;
	align-items: center;
	justify-content: center;
}
.fr-view .fr-video {
	visibility: hidden;
}
.fr-box[role="application"] .fr-video {
	visibility: visible !important;
}
.fr-view .fr-video.fr-dvi.fr-fvc:has(.youtube-lazy-container) {
	display: inline-block;
	position: relative;
	left: 50%;
	transform: translateX(-50%);
}
@media only screen and (max-width: 768px) {
	.youtube-lazy-container {
		aspect-ratio: 16 / 9 !important;
		max-width: calc(100vw - 30px) !important;
		padding-bottom: 56.25% !important;
	}
	.fr-video, div:not(.fr-element) p .fr-video.fr-dvi.fr-fvr {
		float: none !important;
		margin: 0 auto !important;
		width: 100% !important;
		text-align: center !important;
		display: block !important;
		max-width: 100% !important;
	}
}
</style>
<script>
/* YouTube Lazy Load Script */
(function() {
	/* CRITICAL: Remove src IMMEDIATELY to prevent YouTube from loading */
	var iframes = document.querySelectorAll('iframe[src*="youtube.com/embed"], iframe[src*="youtube-nocookie.com/embed"]');
	if (!iframes.length) return;
	var firstIframe = iframes[0];
	/* ULTRA-PRIORITY: Preload first thumbnail BEFORE anything else for maximum LCP speed */
	try {
		var rect = firstIframe.getBoundingClientRect();
		if (rect && rect.top < (window.innerHeight + 50)) {
			var src = firstIframe.src || firstIframe.getAttribute('data-src');
			if (src) {
				var videoId = null;
				var playlistMatch = src.match(/[?&]playlist=([a-zA-Z0-9_-]+)/);
				if (playlistMatch && playlistMatch[1]) {
					videoId = playlistMatch[1];
				} else {
					var embedMatch = src.match(/youtube(?:-nocookie)?\.com\/embed\/([a-zA-Z0-9_-]+)/);
					if (embedMatch && embedMatch[1]) {
						videoId = embedMatch[1];
					}
				}
				if (videoId && document.head) {
					var thumbnailUrl = 'https://img.youtube.com/vi/' + videoId + '/sddefault.jpg';
					var preloadLink = document.createElement('link');
					preloadLink.rel = 'preload';
					preloadLink.as = 'image';
					preloadLink.href = thumbnailUrl;
					preloadLink.fetchpriority = 'high';
					document.head.appendChild(preloadLink);
					var img = new Image();
					img.fetchpriority = 'high';
					img.src = thumbnailUrl;
				}
			}
		}
	} catch(e) {};
	Array.prototype.forEach.call(iframes, function(iframe) {
		if (!iframe.getAttribute('data-youtube-lazy')) {
			iframe.setAttribute('data-youtube-src', iframe.src);
			iframe.removeAttribute('src');
			iframe.setAttribute('data-youtube-lazy', 'src-removed');
		}
	});
	var playerPreconnected = false;
	var debounceTimer;
	/* Check if we should wait for mobile preloader */
	var isMobile = window.innerWidth <= 768;
	var hasPreloader = document.getElementById('mobile-loading-message');
	var shouldWaitForPreloader = isMobile && hasPreloader;
	/* Parse pixel values from styles */
	function parsePxValue(value) {
		if (!value) return null;
		var str = String(value);
		if (str.indexOf('%') > -1) return null;
		var num = parseInt(str, 10);
		return (num > 0) ? num : null;
	}
	/* Extract video ID from URL */
	function extractYouTubeVideoId(src) {
		if (!src) return null;
		/* Check for playlist param first (priority) */
		var playlistMatch = src.match(/[?&]playlist=([a-zA-Z0-9_-]+)/);
		if (playlistMatch && playlistMatch[1]) {
			return playlistMatch[1];
		}
		/* Fallback to embed ID */
		var embedMatch = src.match(/youtube(?:-nocookie)?\.com\/embed\/([a-zA-Z0-9_-]+)/);
		if (embedMatch && embedMatch[1]) {
			return embedMatch[1];
		}
		return null;
	}
	/* Preconnect to www.youtube.com on demand (for player) */
	function preconnectYouTube() {
		if (playerPreconnected) return;
		if (!document.head) return;
		playerPreconnected = true;
		var link = document.createElement('link');
		link.rel = 'preconnect';
		link.href = 'https://www.youtube.com';
		document.head.appendChild(link);
	}
	/* Handle thumbnail loading with fallback */
	function setThumbnailErrorHandler(thumbnail) {
		thumbnail.onerror = function() {
			thumbnail.style.background = '#333';
			thumbnail.onerror = null;
		};
	}
	/* Load thumbnail with play button */
	function loadThumbnail(container, videoId, iframe, width, height, parentElement) {
		var thumbnail = new Image();
		thumbnail.className = 'youtube-lazy-thumbnail img-rounded';
		var finalWidth = width || 640;
		var finalHeight = height || 360;
		thumbnail.width = finalWidth;
		thumbnail.height = finalHeight;
		thumbnail.style.aspectRatio = finalWidth + ' / ' + finalHeight;
		var iframeTitle = iframe.getAttribute('title') || iframe.getAttribute('alt');
		if (iframeTitle) {
			thumbnail.alt = iframeTitle;
		}
		var isInViewport = false;
		try {
			var rect = container.getBoundingClientRect();
			isInViewport = rect.top < (window.innerHeight + 50);
		} catch(e) {
			isInViewport = true;
		}
		thumbnail.loading = isInViewport ? 'eager' : 'lazy';
		if (isInViewport) {
			thumbnail.fetchPriority = 'high';
			thumbnail.decoding = 'sync';
		}
		if (parentElement) {
			var revealed = false;
			var revealParent = function() {
				if (!revealed && parentElement.style.visibility === 'hidden') {
					revealed = true;
					parentElement.style.visibility = 'visible';
				}
			};
			thumbnail.onload = thumbnail.onerror = revealParent;
			setTimeout(revealParent, 3000);
		}
		if (isInViewport) {
			thumbnail.src = 'https://img.youtube.com/vi/' + videoId + '/sddefault.jpg';
			setThumbnailErrorHandler(thumbnail);
			container.appendChild(thumbnail);
		} else {
			if (typeof IntersectionObserver !== 'undefined') {
				thumbnail.style.opacity = '0';
				container.appendChild(thumbnail);
				var observer = new IntersectionObserver(function(entries) {
					entries.forEach(function(entry) {
						if (entry.isIntersecting) {
							thumbnail.src = 'https://img.youtube.com/vi/' + videoId + '/sddefault.jpg';
							setThumbnailErrorHandler(thumbnail);
							thumbnail.style.transition = 'opacity 0.3s';
							thumbnail.style.opacity = '1';
							observer.unobserve(container);
						}
					});
				}, { rootMargin: '100px' });
				observer.observe(container);
			} else {
				thumbnail.src = 'https://img.youtube.com/vi/' + videoId + '/sddefault.jpg';
				setThumbnailErrorHandler(thumbnail);
				container.appendChild(thumbnail);
			}
		}
		/* Add play button and click handler */
		var playButton = document.createElement('div');
		playButton.className = 'youtube-lazy-play';
		container.appendChild(playButton);
		var isLoading = false;
		container.addEventListener('mouseenter', preconnectYouTube, { once: true });
		container.addEventListener('click', function() {
			if (isLoading) return;
			isLoading = true;
			preconnectYouTube();
			playButton.style.display = 'none';
			thumbnail.style.pointerEvents = 'none';
			var iframeSrc = iframe.getAttribute('data-youtube-src');
			if (!iframeSrc) return;
			/* Mobile: the tap gesture is delegated to the iframe via allow="autoplay" so playback can start unmuted */
			var isMobile = window.innerWidth <= 768;
			if (isMobile) {
				var allowAttr = iframe.getAttribute('allow') || '';
				if (allowAttr.indexOf('autoplay') === -1) {
					iframe.setAttribute('allow', (allowAttr ? allowAttr + '; ' : '') + 'autoplay');
				}
				iframeSrc += (iframeSrc.indexOf('?') > -1 ? '&' : '?') + 'autoplay=1&playsinline=1';
			} else {
				iframeSrc += (iframeSrc.indexOf('?') > -1 ? '&' : '?') + 'autoplay=1';
			}
			iframe.setAttribute('loading', 'lazy');
			iframe.src = iframeSrc;
			iframe.className = (iframe.className + ' img-rounded').trim();
			iframe.style.opacity = '0';
			container.appendChild(iframe);
			setTimeout(function() {
				thumbnail.style.transition = 'opacity 0.3s';
				thumbnail.style.opacity = '0';
				iframe.style.transition = 'opacity 0.3s';
				iframe.style.opacity = '1';
			}, 250);
		});
	}
	/* Process all YouTube iframes on page */
	function processYouTubeIframes() {
		var iframes = document.querySelectorAll('iframe[src*="youtube.com/embed"], iframe[src*="youtube-nocookie.com/embed"], iframe[data-youtube-src*="youtube.com/embed"], iframe[data-youtube-src*="youtube-nocookie.com/embed"]');
		Array.prototype.forEach.call(iframes, function(iframe) {
			var lazyState = iframe.getAttribute('data-youtube-lazy');
			if (lazyState === 'processed' || lazyState === 'pending') return;
			/* Get src - prioritize data-youtube-src over src */
			var originalSrc = iframe.getAttribute('data-youtube-src') || iframe.src;
			if (!originalSrc) return;
			/* Skip nolazy/forceplay iframes - check for params in URL */
			var hasNoLazy = originalSrc.indexOf('nolazy=1') > -1;
			var hasForcePlay = originalSrc.indexOf('forceplay=1') > -1;
			if (hasNoLazy || hasForcePlay) {
				var cleanSrc = originalSrc.replace(/[?&](nolazy|forceplay)=1/g, '').replace(/\?&/, '?').replace(/[&?]$/, '');
				if (hasForcePlay) {
					var separator = cleanSrc.indexOf('?') > -1 ? '&' : '?';
					iframe.src = cleanSrc + separator + 'autoplay=1&mute=1&playsinline=1';
				} else {
					iframe.src = cleanSrc;
				}
				iframe.className = (iframe.className + ' img-rounded').trim();
				/* Reveal parent fr-video span if hidden */
				var parentElement = iframe.parentNode;
				if (parentElement && parentElement.classList && parentElement.classList.contains('fr-video')) {
					parentElement.style.visibility = 'visible';
				}
				iframe.setAttribute('data-youtube-lazy', 'processed');
				return;
			}
			/* Check if iframe is in or near viewport */
			var rect = iframe.getBoundingClientRect();
			var isNearViewport = rect.top < (window.innerHeight + 200);
			if (!isNearViewport) {
				/* Below fold - mark as pending */
				iframe.setAttribute('data-youtube-lazy', 'pending');
				/* Set up IntersectionObserver to process later */
				var observer = new IntersectionObserver(function(entries) {
					entries.forEach(function(entry) {
						if (entry.isIntersecting) {
							processSingleIframe(entry.target);
							observer.unobserve(entry.target);
						}
					});
				}, { rootMargin: '200px' });
				observer.observe(iframe);
				return;
			}
			/* In/near viewport - process immediately */
			processSingleIframe(iframe);
		});
	}
	/* Process a single iframe */
	function processSingleIframe(iframe) {
		if (iframe.getAttribute('data-youtube-lazy') === 'processed') return;
		iframe.setAttribute('data-youtube-lazy', 'processed');
		var src = iframe.getAttribute('data-youtube-src');
		if (!src) return;
		var videoId = extractYouTubeVideoId(src);
		if (!videoId) return;
		/* Set title for accessibility if missing */
		if (!iframe.getAttribute('title')) {
			iframe.setAttribute('title', 'YouTube video player - ' + videoId);
		}
		/* Create container with proper dimensions */
		var container = document.createElement('div');
		container.className = 'youtube-lazy-container img-rounded';
		var inlineWidth = parsePxValue(iframe.style.width);
		var inlineHeight = parsePxValue(iframe.style.height);
		var attrWidth = parsePxValue(iframe.getAttribute('width'));
		var attrHeight = parsePxValue(iframe.getAttribute('height'));
		var width = inlineWidth || attrWidth || iframe.offsetWidth || null;
		var height = inlineHeight || attrHeight || iframe.offsetHeight || null;
		if (!width && !height) {
			width = 560;
			height = 315;
		} else if (width && !height) {
			height = Math.round(width * 9 / 16);
		} else if (!width && height) {
			width = Math.round(height * 16 / 9);
		}
		if (width <= 0 || height <= 0) {
			width = 560;
			height = 315;
		}
		/* Find constraining parent width (skip wrapper containers like fr-video and embed-responsive) */
		var parentElement = iframe.parentNode;
		var constrainingWidth = null;
		var isFrVideo = parentElement && parentElement.classList && parentElement.classList.contains('fr-video');
		var isEmbedResponsive = parentElement && parentElement.classList && parentElement.classList.contains('embed-responsive');
		if (parentElement) {
			if (isFrVideo) {
				/* For fr-video, check grandparent width, use smaller of 2 */
				var grandparent = parentElement.parentNode;
				if (grandparent) {
					constrainingWidth = grandparent.offsetWidth;
				}
			} else if (isEmbedResponsive) {
				/* For embed-responsive, check grandparent width and use it (ignore iframe dimensions) */
				var grandparent = parentElement.parentNode;
				if (grandparent) {
					constrainingWidth = grandparent.offsetWidth;
				}
			} else {
				constrainingWidth = parentElement.offsetWidth;
			}
		}
		/* Set responsive dimensions with padding-bottom trick */
		var maxWidth;
		if (isEmbedResponsive && constrainingWidth && constrainingWidth > 0) {
			/* For embed-responsive, always use grandparent width (fluid container) */
			maxWidth = constrainingWidth;
		} else {
			/* For fr-video and others, use smaller of: grandparent or iframe width */
			maxWidth = (constrainingWidth && constrainingWidth > 0 && constrainingWidth < width) ? constrainingWidth : width;
		}
		var paddingBottom = ((height / width) * 100).toFixed(2) + '%';
		container.style.width = '100%';
		container.style.paddingBottom = paddingBottom;
		container.style.height = '0';
		/* Set parent fr-video span dimensions to prevent CLS */
		if (isFrVideo) {
			parentElement.style.visibility = 'hidden';
			parentElement.className = (parentElement.className + ' img-rounded').trim();
			parentElement.style.width = '100%';
			parentElement.style.maxWidth = maxWidth + 'px';
			parentElement.style.aspectRatio = width + ' / ' + height;
			parentElement.setAttribute('width', maxWidth);
			parentElement.setAttribute('height', Math.round(maxWidth * (height / width)));
		}
		if (iframe.style.cssText) {
			var inlineStyles = iframe.style.cssText.split(';');
			for (var i = 0; i < inlineStyles.length; i++) {
				var style = inlineStyles[i].trim();
				if (style && style.indexOf('width') === -1 && style.indexOf('height') === -1) {
					container.style.cssText += style + ';';
				}
			}
		}
		var clonedIframe = iframe.cloneNode(true);
		var outerWrapper = document.createElement('div');
		outerWrapper.className = 'youtube-lazy-outer bmargin img-rounded';
		outerWrapper.style.maxWidth = maxWidth + 'px';
		outerWrapper.style.aspectRatio = width + ' / ' + height;
		outerWrapper.setAttribute('width', maxWidth);
		outerWrapper.setAttribute('height', Math.round(maxWidth * (height / width)));
		outerWrapper.appendChild(container);
		iframe.parentNode.replaceChild(outerWrapper, iframe);
		loadThumbnail(container, videoId, clonedIframe, width, height, isFrVideo ? parentElement : null);
	}
	/* Remove src from dynamically added iframes (used by MutationObserver) */
	function removeSrcFromAllIframes() {
		var iframes = document.querySelectorAll('iframe[src*="youtube.com/embed"], iframe[src*="youtube-nocookie.com/embed"]');
		Array.prototype.forEach.call(iframes, function(iframe) {
			if (!iframe.getAttribute('data-youtube-lazy')) {
				iframe.setAttribute('data-youtube-src', iframe.src);
				iframe.removeAttribute('src');
				iframe.setAttribute('data-youtube-lazy', 'src-removed');
			}
		});
	}
	/* Wait for preloader on mobile, then init */
	document.addEventListener('DOMContentLoaded', function() {
		if (shouldWaitForPreloader) {
			setTimeout(initYouTubeLazyLoad, 8000);
		} else {
			initYouTubeLazyLoad();
		}
	});
	/* Initialize lazy load and watch for new videos */
	function initYouTubeLazyLoad() {
		try {
			processYouTubeIframes();
			if (typeof MutationObserver !== 'undefined') {
				var observer = new MutationObserver(function(mutations) {
					clearTimeout(debounceTimer);
					debounceTimer = setTimeout(function() {
						var hasNewIframes = false;
						mutations.forEach(function(mutation) {
							if (mutation.addedNodes.length > 0) {
								mutation.addedNodes.forEach(function(node) {
									if (node.nodeType === 1) {
										if (node.tagName === 'IFRAME' || (node.querySelectorAll && node.querySelectorAll('iframe').length > 0)) {
											hasNewIframes = true;
										}
									}
								});
							}
						});
						if (hasNewIframes) {
							removeSrcFromAllIframes();
							processYouTubeIframes();
						}
					}, 100);
				});
				if (document.body) {
					observer.observe(document.body, {
						childList: true,
						subtree: true
					});
				}
			}
		} catch(e) {
			// Silently fail - prevent page breaking
		}
	}
})();
</script>
<script>
/* === NON-YOUTUBE VIDEO PROVIDERS LAZY LOAD === */
/* Added for Vimeo, Wistia, Spotify, etc. - Independent of YouTube system */
(function() {
	try {
	var videoProviders = ["brightcove","dailymotion","embedly","facebook.com","giphy","imgur","instagram.com","jwplatform","khanacademy","linkedin.com","loom","pinterest.com","podcasts.apple","reddit","rumble","soundcloud","spotify.com","streamable","ted.com","tiktok","twitch","twitter.com","udemy","vimeo","vidyard","wistia","x.com"];
	if (!videoProviders || videoProviders.length === 0) return;
	/* Check if iframe domain matches provider list */
	function isVideoProvider(src) {
		if (!src) return false;
		var domainMatch = src.match(/^https?:\/\/([^\/\?#]+)/);
		if (!domainMatch) return false;
		var domain = domainMatch[1].toLowerCase();
		for (var i = 0; i < videoProviders.length; i++) {
			if (domain.indexOf(videoProviders[i]) > -1) return true;
		}
		return false;
	}
	/* Parse pixel values from styles */
	function parsePx(value) {
		if (!value) return null;
		var str = String(value);
		if (str.indexOf('%') > -1) return null;
		var num = parseInt(str, 10);
		return (num > 0) ? num : null;
	}
	/* Check if we should wait for mobile preloader */
	var isMobile = window.innerWidth <= 768;
	var hasPreloader = document.getElementById('mobile-loading-message');
	var shouldWaitForPreloader = isMobile && hasPreloader;
	/* Strip src from video provider iframes immediately */
	var iframes = document.querySelectorAll('iframe[src]');
	Array.prototype.forEach.call(iframes, function(iframe) {
		if (!iframe.getAttribute('data-video-lazy') && isVideoProvider(iframe.src)) {
			iframe.setAttribute('data-video-src', iframe.src);
			iframe.removeAttribute('src');
			iframe.setAttribute('data-video-lazy', 'removed');
		}
	});
	/* Process video iframes */
	function processVideoIframes() {
		var iframes = document.querySelectorAll('iframe[data-video-src], iframe[src]');
		Array.prototype.forEach.call(iframes, function(iframe) {
			var state = iframe.getAttribute('data-video-lazy');
			if (state === 'processed') return;
			var src = iframe.getAttribute('data-video-src') || iframe.src;
			if (!src || !isVideoProvider(src)) return;
			/* Set title for accessibility if missing (do this early for PageSpeed) */
			if (!iframe.getAttribute('title')) {
				var providerName = 'Video';
				for (var i = 0; i < videoProviders.length; i++) {
					if (src.indexOf(videoProviders[i]) > -1) {
						providerName = videoProviders[i].charAt(0).toUpperCase() + videoProviders[i].slice(1);
						break;
					}
				}
				iframe.setAttribute('title', providerName + ' embed player');
			}
			/* Check for nolazy/forceplay params */
			if (src.indexOf('nolazy=1') > -1 || src.indexOf('forceplay=1') > -1) {
				var cleanSrc = src.replace(/[?&](nolazy|forceplay)=1/g, '').replace(/\?&/, '?').replace(/[&?]$/, '');
				iframe.src = cleanSrc;
				iframe.setAttribute('data-video-lazy', 'processed');
				return;
			}
			/* Check viewport position */
			var rect = iframe.getBoundingClientRect();
			var isNearViewport = rect.top < (window.innerHeight + 200);
			if (!isNearViewport) {
				iframe.setAttribute('data-video-lazy', 'pending');
				if (typeof IntersectionObserver !== 'undefined') {
					var observer = new IntersectionObserver(function(entries) {
						entries.forEach(function(entry) {
							if (entry.isIntersecting) {
								loadVideoIframe(entry.target);
								observer.unobserve(entry.target);
							}
						});
					}, { rootMargin: '200px' });
					observer.observe(iframe);
				}
				return;
			}
			/* In viewport - load immediately */
			loadVideoIframe(iframe);
		});
	}
	/* Load iframe by restoring src */
	function loadVideoIframe(iframe) {
		if (iframe.getAttribute('data-video-lazy') === 'processed') return;
		iframe.setAttribute('data-video-lazy', 'processed');
		var src = iframe.getAttribute('data-video-src');
		if (!src) return;
		/* Check if wrapped in Froala .fr-video span */
		var parentElement = iframe.parentNode;
		var isFrVideo = parentElement && parentElement.classList && parentElement.classList.contains('fr-video');
		/* Check if wrapped in Bootstrap .embed-responsive container - its CSS already sizes the iframe to 100% of the container, so inline px dimensions would clobber the responsive sizing */
		var isEmbedResponsive = parentElement && parentElement.classList && parentElement.classList.contains('embed-responsive');
		/* Calculate and set dimensions to prevent CLS */
		var inlineWidth = parsePx(iframe.style.width);
		var inlineHeight = parsePx(iframe.style.height);
		var attrWidth = parsePx(iframe.getAttribute('width'));
		var attrHeight = parsePx(iframe.getAttribute('height'));
		var width = inlineWidth || attrWidth || iframe.offsetWidth || 640;
		var height = inlineHeight || attrHeight || iframe.offsetHeight || 360;
		if (width <= 0 || height <= 0) {
			width = 640;
			height = 360;
		}
		if (!isEmbedResponsive) {
			iframe.style.width = width + 'px';
			iframe.style.height = height + 'px';
			iframe.style.aspectRatio = width + ' / ' + height;
		}
		/* Reveal parent .fr-video after load or timeout */
		if (isFrVideo) {
			var revealed = false;
			var revealParent = function() {
				if (!revealed) {
					revealed = true;
					parentElement.style.visibility = 'visible';
				}
			};
			iframe.onload = revealParent;
			setTimeout(revealParent, 3000);
		}
		iframe.src = src;
	}
	/* Watch for dynamically added iframes */
	function removeNewIframeSrc() {
		var iframes = document.querySelectorAll('iframe[src]');
		Array.prototype.forEach.call(iframes, function(iframe) {
			if (!iframe.getAttribute('data-video-lazy') && isVideoProvider(iframe.src)) {
				iframe.setAttribute('data-video-src', iframe.src);
				iframe.removeAttribute('src');
				iframe.setAttribute('data-video-lazy', 'removed');
			}
		});
	}
	/* Initialize video iframe lazy load */
	function initVideoIframeLazyLoad() {
		processVideoIframes();
		if (typeof MutationObserver !== 'undefined') {
			var debounce;
			var observer = new MutationObserver(function(mutations) {
				clearTimeout(debounce);
				debounce = setTimeout(function() {
					var hasIframes = false;
					mutations.forEach(function(mutation) {
						if (mutation.addedNodes.length > 0) {
							mutation.addedNodes.forEach(function(node) {
								if (node.nodeType === 1 && (node.tagName === 'IFRAME' || (node.querySelectorAll && node.querySelectorAll('iframe').length > 0))) {
									hasIframes = true;
								}
							});
						}
					});
					if (hasIframes) {
						removeNewIframeSrc();
						processVideoIframes();
					}
				}, 100);
			});
			if (document.body) {
				observer.observe(document.body, { childList: true, subtree: true });
			}
		}
	}
	/* Wait for preloader on mobile, then init */
	document.addEventListener('DOMContentLoaded', function() {
		if (shouldWaitForPreloader) {
			setTimeout(initVideoIframeLazyLoad, 8000);
		} else {
			initVideoIframeLazyLoad();
		}
	});
	} catch(e) {
		// Silently fail - prevent page breaking
	}
})();
</script>
<script>
	// switchClass() is jQuery UI (Effects), which is no longer loaded on every page.
	// removeClass().addClass() is the same class swap, applied immediately instead of
	// after animateClass()'s queued 400ms default.
	$(document).ready(function(){
		$('.navbar-header .navbar-toggle.main_menu').click(function(){
			$('.mobile-main-menu').toggleClass('opened');
		});
		$('.mobile-main-menu .sidebar-nav').find('li').each(function(){
			$(this).addClass('hasChildren');
			if ($(this).children('ul').length > 0){
				$(this).prepend('<i class="fa fa-plus" aria-hidden="true"></i>');
				$(this).find('a').after('<div class="clearfix"></div>');
				$(this).find('span').after('<div class="clearfix"></div>');
			}
			$(this).append('<div class="clearfix"></div>');
		});

		$('.mobile-main-menu .sidebar-nav li i').click(function(){
			if ($(this).parent().children('ul').length > 0){
				$(this).parent().toggleClass('sub_open');
			}
			if ($(this).hasClass('fa-plus')){
				$(this).removeClass('fa-plus').addClass('fa-minus');
			} else {
				$(this).removeClass('fa-minus').addClass('fa-plus');
			}
		});
	})

	if ($(window).width() > 740 && $(window).width() < 1100) {

		$(document).ready(function(){
			$('.tablet-menu .tablet-menu-ul').find('li').each(function(){

				if ($(this).children('ul').length > 0){
					$(this).prepend('<i class="fa fa-plus tablet-fa hidden-sm hidden-md hidden-lg" aria-hidden="true"></i>');
					$(this).find('a').after('<div class="clearfix"></div>');
					var this_link = $(this).children('a').text().replace(/[^\x00-\x7F]/g, "");;
					$(this).children('a').html(this_link);
					$(this).find('span').after('<div class="clearfix"></div>');
				}
				$(this).append('<div class="clearfix"></div>');
			});

			$('.tablet-menu .tablet-menu-ul li i').click(function(){

				if ($(this).parent().children('ul').length > 0){
					$(this).parent().toggleClass('sub_open');

					if ($(this).siblings( "ul" ).hasClass('tablet-block')){
						$(this).siblings( "ul" ).removeClass('tablet-block').addClass('tablet-none');
					} else {
						$(this).siblings( "ul" ).addClass( "tablet-block" );

						if ($(this).siblings( "ul" ).hasClass('tablet-none')){
							$(this).siblings( "ul" ).removeClass('tablet-none')
						}

						if ($(this).parent().siblings().children('ul').hasClass('tablet-block')) {
							$(this).parent().siblings().children('ul').removeClass('tablet-block').addClass('tablet-none');
							$(this).parent().siblings().children('i').removeClass('fa-minus').addClass('fa-plus');
						}

						if ($(this).parent().siblings().children('ul').children().children('ul').hasClass('tablet-block')) {
							$(this).parent().siblings().children('ul').children().children('ul').removeClass('tablet-block').addClass('tablet-none');
							$(this).parent().siblings().children('ul').children().children('i').removeClass('fa-minus').addClass('fa-plus');
						}

						if ($(this).siblings('ul').children('ul').children().children('ul').hasClass('tablet-block')) {
							$(this).siblings('ul').children('ul').children().children('ul').removeClass('tablet-block').addClass('tablet-none');
							$(this).siblings('ul').children('ul').children().children('i').removeClass('fa-minus').addClass('fa-plus');
						}

					}

				}

				if ($(this).hasClass('fa-plus')){
					$(this).removeClass('fa-plus').addClass('fa-minus');
				} else {
					$(this).removeClass('fa-minus').addClass('fa-plus');
				}
			});
		})
	}
	// Append unique ID attribute for mobile main menu links
	$('.mobile-main-menu a,.mobile-main-menu span').attr("id", function() { return $(this).attr("id") + "-mobile" });
</script>

	<script>
		$(document).ready(function() {
			$('#compact-mobile-search').on('click', function() {
				$('.header .website-search').stop(true, true).slideToggle(250);
			});
		});
	</script>
<script>
/* Keeps the announcement bar flush with the navbar: this widget's CSS emits static 50px
   offsets that are blind to the hide-menu settings, so a hidden or fixed compact-logo
   navbar leaves a gap or an overlap. Measure the real navbar state and own the offset. */
(function () {
    function alignAnnouncementToNavbar() {
        var ann = document.querySelector('.announcement-bar');
        if (!ann) { return; }
        /* above the widget's own offset breakpoints: restore stylesheet values */
        if (window.innerWidth > 1100) {
            ann.style.removeProperty('margin-top');
            ann.style.removeProperty('top');
            return;
        }
        var navbar = document.querySelector('.header nav.navbar.navbar-default');
        var navStyle = navbar ? window.getComputedStyle(navbar) : null;
        /* navbar hidden: the 50px offsets have nothing to clear, sit flush */
        if (!navbar || navStyle.display === 'none') {
            ann.style.setProperty('margin-top', '0px', 'important');
            ann.style.setProperty('top', '0px', 'important');
            return;
        }
        if (window.innerWidth >= 768) { return; }
        /* only act while the navbar is pinned and showing the compact logo */
        if (navStyle.position !== 'fixed') { return; }
        var logo = navbar.querySelector('.mobile_website_logo');
        if (!logo || window.getComputedStyle(logo).display === 'none') { return; }
        var navRect = navbar.getBoundingClientRect();
        var annRect = ann.getBoundingClientRect();
        var delta = Math.round(navRect.bottom - annRect.top); /* >0 overlap, <0 gap */
        if (delta === 0) { return; }
        var currentMt = parseFloat(window.getComputedStyle(ann).marginTop) || 0;
        var nextMt = currentMt + delta;
        /* a transient element above the bar during load can inflate the measure; a
           negative margin would pull the bar behind the navbar, so clamp at 0 */
        if (nextMt < 0) { nextMt = 0; }
        /* !important to beat the widget's "margin-top: 50px !important" rule */
        ann.style.setProperty('margin-top', nextMt + 'px', 'important');
    }

    function run() {
        alignAnnouncementToNavbar();
        /* re-run after late layout shifts (fonts, async embeds) */
        window.setTimeout(alignAnnouncementToNavbar, 250);
        window.setTimeout(alignAnnouncementToNavbar, 1200);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run);
    } else {
        run();
    }
    window.addEventListener('load', alignAnnouncementToNavbar);
    var resizeTimer;
    window.addEventListener('resize', function () {
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(alignAnnouncementToNavbar, 150);
    });
})();
</script>
<script>
	$(document).ready(function() {
				/* Card View: convert structured meta segments into subtle chips.
		   Segments are delimited by <br> or " - " text separators. Segments longer
		   than 40 chars (article excerpts, descriptions) stay as plain text. */
		$(".pic .pic-caption > p, .pic .pic-caption > span").each(function() {
			var meta = $(this);
			if (meta.hasClass("streaming-meta-chips")) { return; }
			var nodes = meta.contents().toArray();
			var segments = [];
			var current = document.createElement("span");
			var n, x, parts;
			for (n = 0; n < nodes.length; n++) {
				if (nodes[n].nodeType === 1 && nodes[n].tagName === "BR") {
					segments.push(current);
					current = document.createElement("span");
				} else if (nodes[n].nodeType === 3 && nodes[n].nodeValue.indexOf(" - ") !== -1) {
					parts = nodes[n].nodeValue.split(" - ");
					for (x = 0; x < parts.length; x++) {
						if (x > 0) { segments.push(current); current = document.createElement("span"); }
						current.appendChild(document.createTextNode(parts[x]));
					}
				} else {
					current.appendChild(nodes[n]);
				}
			}
			segments.push(current);
			var out = [];
			var prevPlain = null;
			for (n = 0; n < segments.length; n++) {
				var segText = $(segments[n]).text().trim();
				if (segText === "" && segments[n].children.length === 0) { continue; }
				if (segText.length <= 40 && /[a-z0-9]/i.test(segText)) {
					$(segments[n]).addClass("label label-default-subtle");
					out.push(segments[n]);
					prevPlain = null;
				} else if (prevPlain) {
					/* Merge consecutive plain segments so trailing text like an
					   ellipsis stays inline with the excerpt before it. */
					prevPlain.appendChild(document.createTextNode(" "));
					while (segments[n].firstChild) {
						prevPlain.appendChild(segments[n].firstChild);
					}
				} else {
					out.push(segments[n]);
					prevPlain = segments[n];
				}
			}
			meta.empty().addClass("streaming-meta-chips");
			for (n = 0; n < out.length; n++) { meta.append(out[n]); }
		});
			});
</script><script src="//code.tidio.co/oxmfzxac5ah3xfhbodwma1vnshtlunrv.js" async></script><script>
    $('#captchaContainer').removeClass('form-control ');
    $(".website_url_field").keyup(function(){
        var fieldName = $(this).attr('name');
        $(this).val($(this).val().replace(/\s+/g, ''));
        $('#myform').formValidation('revalidateField', fieldName);
    });
</script>
<script>
     $('#newsletter input[name="email"]').on('keypress', function() {
        $("#newsletter > .gdpr_consent_email").show();
    });
	$('#newsletter_signup_footer input[name="email"]').on('keypress', function() {
        $("#newsletter_signup_footer > .gdpr_consent_email").show();
    });
</script>                <script src="https://www.optimizecdn.com/directory/cdn/bootstrap/formvalidation/current/dist/js/formValidation.min.js"></script>
                <script src="https://www.optimizecdn.com/directory/cdn/bootstrap/formvalidation/current/dist/js/framework/bootstrap.min.js"></script>
                <script type="text/javascript">
                    function decodeHtml(html) {
                        var txt = document.createElement("textarea");
                        txt.innerHTML = html;
                        return txt.value;
                    }
                    
                    // Override FormValidation URI validator to prevent recursion with URLs that contain @ characters
                    $(function() {
                        function applyFix() {
                            // Check if FormValidation library and URI validator are loaded
                            if (FormValidation && FormValidation.Validator && FormValidation.Validator.uri) {
                                FormValidation.Validator.uri.validate = function(validator, $field, options) {
                                    var value = validator.getFieldValue($field, 'uri').trim();
                                    return value === '' || new RegExp('^https?://[^\\s]+\\.[^\\s]{2,}').test(value);
                                };
                                return true;
                            }
                            return false;
                        }
                        
                        if (!applyFix()) {
                            setTimeout(applyFix, 50);
                        }
                    });
                </script>
                        <script type="text/javascript">

        var counterSubmit = 0;
        $(document).ready(function() {
            /* grecaptcha.reset() with no argument always resets widget 0. On a page with two
               captcha holders that clears the wrong checkbox, so the widget the visitor solved
               keeps a token Google has already spent and every retry fails the security check.
               captchaHolders is published by widget 1995 keyed by "<formId>-google-recaptcha";
               an undefined id means no per-form id is known and the arg-less call is used,
               exactly as before. */
            function bdCaptchaWidgetId(formId) {
                if (typeof captchaHolders === "undefined" || !formId) {
                    return undefined;
                }
                /* recaptcha.php renames each holder to "<id>-<counter>" before render (recaptcha.php ~L84),
                   so captchaHolders is keyed by the RENAMED id - not "<formId>-google-recaptcha". Resolve from
                   the holder element itself so the counter never has to be reconstructed. */
                var form = document.getElementById(formId);
                var holder = form && form.querySelector(".g-recaptcha");
                return holder ? captchaHolders[holder.id] : undefined;
            }

            function bdCaptchaReset(formId) {
                if (typeof grecaptcha === "undefined" || typeof grecaptcha.reset !== "function") {
                    return;
                }
                var widgetId = bdCaptchaWidgetId(formId);
                if (widgetId === undefined) {
                    grecaptcha.reset();
                } else {
                    grecaptcha.reset(widgetId);
                }
            }

            // Ghost-field strip (card d4tk1CMp): the server-side validator config can carry
            // rules for fields that are NOT rendered in this form (conditionally-rendered or
            // duplicated form configs). Those phantom rules make formValidation mis-evaluate
            // isValid(), so an empty required field bypasses validation and submits natively.
            // Remove any rule whose field has no matching element before initializing.
            // NOTE: this is the ONLY layer re-applied from reverted PR #5902. It strictly
            // REMOVES rules (never adds validators, never overrides native submit, never
            // intercepts on capture phase, never re-validates on click) — so it cannot
            // reproduce the "Save button slides down / nav broken / no success message"
            // regression that caused #5902 to be rolled back on site 19413.
            var validatorConfig = {"framework":"bootstrap","addOns":{"reCaptcha2":{"element":"captchaContainer","language":"en","theme":"light","siteKey":"6LdogtktAAAAAMkxuiuAOBPcl37Pu1nI90fhGlJO","timeout":"120","message":"The captcha is not valid"}},"fields":{"email":{"validators":{"notEmpty":{"message":"Required Field"},"emailAddress":{"message":"Please enter a valid email address"}}}}};
            var formElement = $(`form[name='newsletter_modal_signup_380']`);
            if(validatorConfig && validatorConfig.fields) {
                Object.keys(validatorConfig.fields).forEach(function(fieldName) {
                    if(formElement.find('[name="' + fieldName + '"]').length === 0) {
                        delete validatorConfig.fields[fieldName];
                    }
                });
            }

            // Scroll to the first invalid field when submit fails validation,
            // so the user can immediately see why the form will not submit
            formElement.on('err.form.fv', function(e) {
                var $firstError = $(e.target).find('.form-group.has-error').first();
                if ($firstError.length) {
                    $('html, body').animate({ scrollTop: $firstError.offset().top - 100 }, 700);
                }
            });

            formElement.formValidation(validatorConfig).on('success.form.fv', function(e,fvdata) {

                if('newsletter_modal_signup' == 'unsubscribe_email'){
                    return true;
                }
                // Prevent form submission
                e.preventDefault();
                $form = $(e.target),
                fv = $form.data('formValidation');

                // Check HTML5 required fields that FormValidation may not know about
                var requiredEmpty = false;
                $form.find('[required]').each(function() {
                    var val = $(this).val();
                    if (val === '' || val === null || (typeof val === 'string' && val.trim() === '')) {
                        requiredEmpty = true;
                        $(this).closest('.form-group').addClass('has-error');
                        if ($(this).siblings('.required-error').length === 0) {
                            $(this).after('<small class="required-error help-block" style="color:#a94442;">Required Field</small>');
                        }
                    } else {
                        var $reqGroup = $(this).closest('.form-group');
                        $(this).siblings('.required-error').remove();
                        // Keep has-error if another validator is still failing for this field
                        if ($reqGroup.find('small[data-fv-validator][data-fv-result="INVALID"]').length === 0) {
                            $reqGroup.removeClass('has-error');
                        }
                    }
                });
                if (requiredEmpty) {
                    fv.disableSubmitButtons(false);
                    counterSubmit = 0;
                    // Scroll to the first field with an error (HTML5-required scan does
                    // not trigger err.form.fv, so handle the scroll here too)
                    var $firstReqError = $form.find('.form-group.has-error').first();
                    if ($firstReqError.length) {
                        $('html, body').animate({ scrollTop: $firstReqError.offset().top - 100 }, 700);
                    }
                    return false;
                }

                var values = $(this).serialize();

                
                var locationFieldCorrect = true;

                if($("#newsletter_modal_signup_380 .location_required").length > 0){
                    $("#newsletter_modal_signup_380 .location_required").each(function (index) {
                        if($(this).data('state') == 1){
                            if($('#newsletter_modal_signup_380 input[name="lead_location"]').val() == "" || $('#newsletter_modal_signup_380 input[name="lat"]').val() == "" || $('#newsletter_modal_signup_380 input[name="lng"]').val() == "") {
                                locationFieldCorrect = false;
                            }
                        }
                    });
                }

                if(locationFieldCorrect === false){
                    //check that there is a latitude or longitude
                    swal(`Whoops!`, `The location information is required to submit this form`, "error");
                    return false;
                }
                        

                if (!$(this).attr("action")) {
                    var action = '';

                } else {
                    var action = $(this).attr("action");
                }
                if (!$(this).attr("method")) {
                    var method = 'post';

                } else {
                    var method = $(this).attr("method");
                }
                if (!$(this).attr("form_action_type")) {
                    var form_action_type = 'notification';

                } else {
                    var form_action_type = $(this).attr("form_action_type");
                }
                if (!$(this).attr("form_action_div")) {
                    /* Empty "ID to Replace" default: prefer #main-content, fall back to legacy #first_container if absent */
                    var form_action_div = $('#main-content').length ? '#main-content' : '#first_container';

                } else {
                    var form_action_div = $(this).attr("form_action_div");
                }
                if (!$(this).attr("return_data_type")) {
                    var return_data_type = 'json';

                } else {
                    var return_data_type = $(this).attr("return_data_type");
                }
                var submitInFlight = counterSubmit != 0 || (Date.now() - ($form.data('bdLastSubmitAt') || 0) < 5000);
                if (!submitInFlight) {
                    if ($("#newsletter_modal_signup_380-notification").html() != "") {
                        $("#newsletter_modal_signup_380-notification").remove();
                    }
                    if ($(this).find('input[type="submit"]').length > 0) {
                        $(this).find('input[type="submit"]').before('<div id="newsletter_modal_signup_380-notification" class="alert"></div>');

                    } else {
                        $(this).prepend('<div id="newsletter_modal_signup_380-notification" class="alert"></div>');
                    }
                }
                var notification = $("#newsletter_modal_signup_380-notification");

                if ((form_action_type == "" || form_action_type == "default") && action.indexOf("account") >= 0) {
                    notification.html(`Processing Request...`).addClass("alert-warning-subtle");
                    setTimeout(function(){
                        fv.defaultSubmit();
                    }, 100);
                } else {
                    notification.html(`Processing Request...`).addClass("alert-warning-subtle");
                    if(!submitInFlight) {
                        counterSubmit++;
                        $form.data('bdLastSubmitAt', Date.now());

                        var fields      = $(this).serializeArray();
                        var formField   = [];
                        var processData = true;
                        var contentType = "application/x-www-form-urlencoded; charset=UTF-8";
                        
                        

                        if($("#newsletter_modal_signup_380 input[type=file]").length > 0){
                            
                            var formObject  = new FormData();
                            processData     = false;
                            contentType     = false;

                            $(fields).each(function(index,field){
                                formField.push(field.name+"="+field.value);
                            });

                            values  = formField.join("&");

                            $(formField).each(function(index,fieldValue){
                                var fieldInfo = fieldValue.split('=');
                                formObject.append(fieldInfo[0],fieldInfo[1]);
                            });

                            $("#newsletter_modal_signup_380 input[type=file]").each(function(index,node){
                                var file = this.files[0];
                                if(typeof file != "undefined"){
                                    formObject.append("file_addon["+$(node).attr('name')+"]", file, file.name);
                                }
                            });
                        }else{
                            
                            $(fields).each(function(index,field){
                                formField.push(field.name+"="+encodeURIComponent(field.value));
                            });

                            var formObject  = formField.join("&");
                        } 
                        
                        $.ajax({
                            url: action,
                            type: method,
                            data: formObject,
                            dataType: return_data_type,
                            processData: processData,
                            contentType: contentType,
                            success: function (data) {
                                // Re-query live node: success.form.fv fires twice, orphaning the closure ref captured above.
                                notification = $("#newsletter_modal_signup_380-notification");
                                if (return_data_type == "html") {
                                    var result = 'success';

                                    if (!data != "") {
                                        var result_widget = data['result_widget'];
                                    }

                                } else {


                                    if (!data['result']) {
                                        var result = 'error';
                                    } else {
                                        var result = data['result'];
                                    }
                                    if (!data['result_widget']) {
                                        var result_widget = '';

                                    } else {
                                        var result_widget = data['result_widget'];
                                    }
                                }
                                if (result == "success") {

                                    if (!data['message']) {
                                        var message = `Your information has submitted successfully!`;

                                    } else {
                                        var message = data['message'];
                                    }
                                    if (!data['redirect_url']) {
                                        var redirect_url = '';

                                    } else {
                                        var redirect_url = data['redirect_url'];
                                    }



                                    if (form_action_type == "notification") {
                                        if (redirect_url && (action.indexOf('Member%20Login%20Page') >= 0 || action.indexOf('Member Login Page') >= 0)) {
                                            if (redirect_url.substring(0, 1) != "/" && redirect_url.substring(0, 1) != "h") {
                                                redirect_url = "/" + redirect_url;
                                            }
                                            if (notification.parents('.modal').length) {
                                                $('.modal-backdrop').hide();
                                                $('.modal').modal('hide');
                                            }
                                            window.location.href = redirect_url;
                                            fv.resetForm(true);
                                        } else {
                                        notification.html(message + '<button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>')
                                            .addClass('alert-dismissible')
                                            .addClass("alert-success-subtle")
                                            .removeClass("alert-danger-subtle")
                                            .removeClass("alert-warning-subtle")
                                        
                                            

                                        if(notification.parents('.modal').length && 'newsletter_modal_signup_380' == 'whmcs_billing_address'){
                                            setTimeout(function(){
                                                notification.parents('.modal').modal('hide');
                                            }, 1000);
                                        }
                                        }

                                    } else if (form_action_type == "widget") {

                                        if (result_widget != '') {

                                            setTimeout(function(){
                                                if(form_action_div != '.newsletter_modal_form_container'){
                                                    $("html, body").animate({ scrollTop: 0 }, 600);
                                                }                                                
                                                $(form_action_div).html(decodeHtml(result_widget)).text();

                                            }, 1000);
                                        }

                                    } else if (form_action_type == "redirect") {

                                        if (redirect_url == "") {
                                            redirect_url = decodeURIComponent("");
                                        }

                                        if (redirect_url.substring(0, 1) != "/" && redirect_url.substring(0, 1) != "h") {
                                            redirect_url = "/" + redirect_url;
                                        }
                                        current_location = "/home";
                                        refresh_pages_string = "/login";
                                        refresh_pages_string = refresh_pages_string.replace(/ /g,'');
                                        refresh_pages_array = refresh_pages_string.split(',');
                                        notification.html(message)
                                            .addClass("alert-success-subtle")
                                            .removeClass("alert-danger-subtle")
                                            .removeClass("alert-warning-subtle")
                                            .delay(2000).slideUp();
                                            if(action == "/api/widget/json/get/Bootstrap%20Theme%20-%20Member%20Login%20Page" && current_location.indexOf("/login") == -1 && refresh_pages_string != '' && (!refresh_pages_array.includes(current_location) || refresh_pages_string == "/login" )){
                                                                                                    window.location.href = window.location.href+'?logged';
                                                                                            } else {
                                                window.location.href = redirect_url;
                                            }

                                        fv.resetForm(true);
                                    }
                                    if(form_action_div != '.newsletter_modal_form_container' && 'newsletter_modal_signup_380' != 'whmcs_billing_address'){
                                        $('.modal-backdrop').hide();
                                    }
                                } else {
                                    bdCaptchaReset(formElement.attr('id'));
                                    if (!data['message']) {
                                        var message = `You entered invalid data. Please try to save again.`;

                                    } else {
                                        var message = data['message'];
                                    }
                                    $("#newsletter_modal_signup_380-notification").html(message)
                                        .addClass("alert-danger-subtle")
                                        .removeClass("alert-success-subtle")
                                        .removeClass("alert-warning-subtle")
                                        .fadeIn();
                                    fv.disableSubmitButtons(false);
                                }
                                counterSubmit = 0;
                            },
                            error: function (e) {
                                bdCaptchaReset(formElement.attr('id'));
                                $("#newsletter_modal_signup_380-notification").html(`A connection error occurred while saving. Please try to save again.`)
                                    .addClass("alert-warning-subtle")
                                    .removeClass("alert-success-subtle")
                                    .removeClass("alert-danger-subtle")
                                    .fadeIn();
                                fv.disableSubmitButtons(false);
                                counterSubmit = 0;
                            }
                        });/// End Ajax
                    }
                }//END else
            }).bind('keydown', function(event) {

                if (event.ctrlKey || event.metaKey) {

                    switch (String.fromCharCode(event.which).toLowerCase()) {

                        case 's':
                            var nativeForm = $(this)[0];
                            if (nativeForm && typeof nativeForm.reportValidity === 'function' && !nativeForm.reportValidity()) {
                                event.preventDefault();
                                return false;
                            }
                            $(this).submit();
                            break;
                    }
                }
            });

            /// This will turn any select2 that are required in the form builder to being required elements.
            $('#newsletter_modal_signup_380 select').each(function (i, obj) {
                setTimeout(function(){
                    if ($(obj).prop("required") && $(obj).attr("style") == "display: none;") {
                        $(obj).css("z-index","-999");
                        $(obj).css("height","0");
                        $(obj).css("width","0");
                        $(obj).css("display","block");  
                        $(obj).css("position","absolute");  
                    }
                }, 3000);
            });

            // Clear required-error messages when user fills in a required field
            $('#newsletter_modal_signup_380').on('keyup change', '[required]', function() {
                var val = $(this).val();
                if (val !== '' && val !== null && val.trim() !== '') {
                    var $group = $(this).closest('.form-group');
                    // Remove only this handler's own required message
                    $(this).siblings('.required-error').remove();
                    // Keep has-error if another FormValidation validator is still failing
                    // (e.g. stringLength, regexp). has-error is shared, so removing it
                    // wholesale would clobber other validators' red styling.
                    if ($group.find('small[data-fv-validator][data-fv-result="INVALID"]').length === 0) {
                        $group.removeClass('has-error');
                    }
                }
            });

        });//END $('# echo $_SERVER[form_element_id]; ').formValidation(
    </script>
        <div class="modal fade" id="newsletter_subscribe_modal" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="container-fluid">
				<div class="row">
					<div class="col-md-12">
						<br>
						<button type="button" class="close" data-dismiss="modal" aria-label="Close">
							<span aria-hidden="true">&times;</span>
						</button>
						<h3 class="nomargin">
							Join Our Newsletter
						</h3>
						<hr>
						<div class="newsletter_modal_form_container">
							 <style type="text/css">label span.required { color: #B94A48; }span.help-inline, span.help-block {font-size: .9em; }</style><form action="/api/widget/json/get/Bootstrap%20Theme%20-%20Module%20-%20Newsletter%20Actions" id="newsletter_modal_signup_380" method="post" labelwidth="100" labelpaddingtop="0.5em" enctype="multipart/form-data" form_action_type="widget" form_action_div=".newsletter_modal_form_container" return_data_type="" name="newsletter_modal_signup_380" class=" "><input type="hidden" name="sized" value="0" id="newsletter_modal_signup_380-element-0"/><input type="hidden" name="form" value="myform" id="newsletter_modal_signup_380-element-1"/><input type="hidden" name="formname" value="newsletter_modal_signup" id="newsletter_modal_signup_380-element-2"/><input type="hidden" name="dowiz" value="1" id="newsletter_modal_signup_380-element-3"/><input type="hidden" name="save" value="1" id="newsletter_modal_signup_380-element-4"/><input type="hidden" name="url_origin_pars" value="/home" id="newsletter_modal_signup_380-element-5"/><input type="hidden" name="action" autocomplete="off" value="subscribe" id="newsletter_modal_signup_380-element-6"/><div class="form-group"><input type="text" name="first_name" placeholder="Name" autocomplete="off" value class="form-control control-group  form-control " id="newsletter_modal_signup_380-element-7"/></div><div class="form-group"><input type="email" name="email" required placeholder="Enter email address" autocomplete="off" value class="form-control control-group form-control" id="newsletter_modal_signup_380-element-8"/></div>	<div class="clearfix"></div>
	<div class="gdpr_consent_email well bmargin">
						<div class="form-group nomargin text-left">
					<div class="checkbox nomargin">
						<label class="bmargin small"> <input type="checkbox" class="consent_history" name="consent_history[1]" autocomplete="off" value="1" required="required" data-fv-notempty="true" data-fv-notempty-message="You must agree to the GDPR consent terms"/>
							<span class="required">* </span> I understand that the email I enter will be stored by the website. I understand that I may be contacted by the Admin of the website at this email.						</label>
					</div>
				</div>
				</div>
<div class="form-group"><div class="form-group security_question_label">
            <div id="newsletter_modal_signup_380-captchaContainer" class="control-group">
        <div class="g-recaptcha"  id="newsletter_modal_signup_380-google-recaptcha"></div>
    </div>
    <small class="help-block" id="recaptcha_error" style="display:none;" data-fv-validator="notEmpty" data-fv-for="recaptcha" data-fv-result="INVALID" />The security check was not completed successfully.</small>
    <div class="clearfix bmargin"></div>
    <input type="hidden" name="recaptcha" id="newsletter_modal_signup_380-rcap">
</div>
    <style>
        .modal .g-recaptcha-scale, .col-md-4 .g-recaptcha-scale, .col-md-3 .g-recaptcha-scale, .col-lg-3 .g-recaptcha-scale, .col-lg-4 .g-recaptcha-scale {
            transform: scale(0.77);
            -webkit-transform: scale(0.77);
            transform-origin: 0 0;
            -webkit-transform-origin: 0 0;
            margin-bottom: -15px;
        }

        .modal #newsletter_modal_signup_380-captchaContainer, .col-md-4 #newsletter_modal_signup_380-captchaContainer, .col-md-3 #newsletter_modal_signup_380-captchaContainer, .col-lg-3 #newsletter_modal_signup_380-captchaContainer, .col-lg-4 #newsletter_modal_signup_380-captchaContainer {
            transform: scale(0.77);
            -webkit-transform: scale(0.77);
            transform-origin: 0 0;
            -webkit-transform-origin: 0 0;
            margin-bottom: -15px;
        }
    </style>
    <script type="text/javascript">
        if(typeof formsFound == "undefined"){
            var formID                  = '';
            var currentCaptcha          = {};
            var captchaHolders          = {};
            var formsFound              = {};
            var captchaApiRequested     = false;
            /* The forms the visitor has actually interacted with - only these get a widget. */
            var captchaArmedForms       = [];
            /* api.js stays lazy - nothing is fetched from Google until the visitor actually
               touches the form. 'click' alone was too narrow: a keyboard-only visitor tabs in
               and presses Enter without ever clicking, so api.js never loaded, the captcha
               never rendered, and the form POSTed an empty token. */
            var captchaTriggerEvents    = ['click', 'keydown', 'focusin', 'touchstart'];

            window.addEventListener('load', () => {
                formID = document.querySelectorAll('[name="recaptcha"]');
                if (typeof formID != "undefined" && formID !== null) {
                    for (let i = 0; i < formID.length; i++) {
                        let formIDForm      = formID[i].closest('form');
                        let captchaHolder   = formIDForm.querySelector(".g-recaptcha");

                        if (typeof formsFound[formIDForm.id] != "undefined") {
                            formsFound[formIDForm.id]['counter']++;
                        }else{
                            formsFound[formIDForm.id] = {'counter' : 1};
                        }

                        formIDForm.setAttribute('data-counter', formsFound[formIDForm.id]['counter']);
                        captchaHolder.setAttribute('id',captchaHolder.id+'-'+formsFound[formIDForm.id]['counter']);

                        if (typeof formIDForm != "undefined" && formIDForm !== null) {
                            captchaTriggerEvents.forEach( evt =>
                                formIDForm.addEventListener(evt, reCaptchaOnFormInteraction, false)
                            );
                        }
                    }
                }
            });
        }

        function reCaptchaOnFormInteraction(event) {
            if (event && event.currentTarget) {
                captchaArmForm(event.currentTarget);
            }
            if (captchaApiRequested) {
                renderArmedCaptchas();
                return;
            }
            captchaApiRequested = true;

            var head    = document.getElementsByTagName('head')[0];
            var script  = document.createElement('script');
            script.type = 'text/javascript';
            script.src  = 'https://www.google.com/recaptcha/api.js?onload=onloadCallback&render=explicit&hl=en';
            head.appendChild(script);
        }

        var captchaArmForm = function (formEl) {
            if (!formEl) {
                return;
            }
            for (var a = 0; a < captchaArmedForms.length; a++) {
                if (captchaArmedForms[a] === formEl) {
                    return;
                }
            }
            captchaArmedForms.push(formEl);
        };

        var captchaSolvedCallback = function (holder) {
            return function () {
                var formEl = holder.closest('form');
                if (!formEl) {
                    return;
                }
                $(formEl).find('.security_question_label').removeClass('has-error');
                $(formEl).find('#recaptcha_error').css('display', 'none');
                var notification = document.getElementById(formEl.id + '-notification');
                if (notification && notification.classList.contains('alert-danger-subtle')) {
                    $(notification).slideUp();
                }
            };
        };

        var renderArmedCaptchas = function () {
            if (typeof grecaptcha === "undefined" || typeof grecaptcha.render !== "function") {
                return;
            }
            for (var f = 0; f < captchaArmedForms.length; f++) {
                var holder = captchaArmedForms[f].querySelector('div[class=g-recaptcha]');

                if (!holder || !holder.id || holder.getClientRects().length === 0) {
                    continue;
                }
                /* Guard a second render: grecaptcha throws on an element it already claimed. */
                if (typeof captchaHolders[holder.id] === "undefined") {
                    captchaHolders[holder.id] = grecaptcha.render(holder.id, {
                        'sitekey': '6LdogtktAAAAAMkxuiuAOBPcl37Pu1nI90fhGlJO',
                        'callback': captchaSolvedCallback(holder)
                    });
                }
            }
        };

        var onloadCallback = function (event) {
            renderArmedCaptchas();
        };

    </script>
<script>
    $(document).ready(function(){
        /* Implicit submission (Enter inside a field) fires 'submit' without firing a click on
           the submit button, so the click guard below never sees it and the form POSTed an
           empty token. Bound on document/capture so it runs before FormValidation's own
           handler on the form - at AT_TARGET the capture flag does not order listeners, so a
           listener on the form itself would not reliably win. Native HTMLFormElement.submit()
           does not dispatch 'submit', so the solved-captcha path below is unaffected. */
        var captchaGuardedForm = document.getElementById('newsletter_modal_signup_380');
        if (captchaGuardedForm) {
            document.addEventListener('submit', function (event) {
                if (event.target !== captchaGuardedForm) {
                    return;
                }

                var formId              = captchaGuardedForm.id;
                var captchaHolderKey    = formId + "-google-recaptcha-" + $(captchaGuardedForm).data('counter');
                var captchaRendered     = typeof captchaHolders[captchaHolderKey] != "undefined";

                if (captchaRendered && grecaptcha.getResponse(captchaHolders[captchaHolderKey]) !== "") {
                    $("#" + formId + " .security_question_label").removeClass("has-error");
                    $("#" + formId + " #recaptcha_error").css("display", "none");
                    return;
                }

                /* Unsolved, or api.js still in flight: either way there is no token to send. */
                event.preventDefault();
                event.stopImmediatePropagation();
                $("#" + formId + " .security_question_label").addClass("has-error");
                $("#" + formId + " #recaptcha_error").css("display", "block");
                return false;
            }, true);
        }
        $("#newsletter_modal_signup_380 input[type=submit]").unbind('click');
        $("#newsletter_modal_signup_380 input[type=submit]").click(function (event) {

            var formId = $(this.form).attr('id');
            var captchaHolderKey = formId + "-google-recaptcha-" +$(this.form).data('counter');

            if (typeof captchaHolders[captchaHolderKey] != "undefined") {
                if (grecaptcha.getResponse(captchaHolders[captchaHolderKey]) === "") {
                    event.preventDefault();
                    $("#" + formId).formValidation('validate');
                    $("#" + formId + " .security_question_label").addClass("has-error");
                    $("#" + formId + " #recaptcha_error").css("display", "block");
                    return false;
                }

                /* Solved captcha: clear the error UI and let the click proceed untouched.
                   The browser then fires a REAL, button-initiated submit event, so
                   FormValidation runs its normal chain (success.form.fv -> AJAX modal on
                   checkout / native POST on login). Re-submitting here artificially broke
                   both ways: native form.submit() skips the FV chain (checkout rendered the
                   raw JSON response), and jQuery .submit() fires a synthetic submit that FV
                   refuses, leaving the form stuck after the first error (Bug 2). */
                $("#" + formId + " .security_question_label").removeClass("has-error");
                $("#" + formId + " #recaptcha_error").css("display", "none");
            }
        });
    });
</script></div><div class="form-group"><input type="hidden" name="bd_hpc" autocomplete="off" value class="form-control control-group " id="newsletter_modal_signup_380-element-11"/></div><div class="form-actions"><input type="submit" value="Subscribe Now" name class="btn btn-primary btn-block btn-lg  bold " id="newsletter_modal_signup_380-element-12"/></div><input type='hidden' name='origin' value='/home'></form><script type="text/javascript">jQuery(document).ready(function() {		jQuery("#newsletter_modal_signup_380").bind("submit", function() { 
		});}); </script> 						</div>						
						<br>
					</div> 
				</div>
			</div>
		</div>
	</div>
</div>    <script>
        window.addEventListener('load', (event) => {
            setTimeout(() => {
                    }, 501);
        });
    </script>
<script>
	function decision(message, url) {
		if (confirm(message)) {
			setTimeout(function () {
				window.location = url;
			}, 0);
		}
	}
</script>
<script>
	// Function to add alt, width, and height attributes to <img> elements without them
	function addAttributesToImages() {
		var images = document.querySelectorAll('img:not([alt]), img:not([width]), img:not([height])');
		Array.prototype.forEach.call(images, function(img) {
			// Skip if we've already processed this image
			if (img.dataset.processed === 'true') {
				return;
			}
			
			// Mark this image as being processed
			img.dataset.processed = 'true';
			
			// Add alt attribute if missing
			if (!img.hasAttribute('alt')) {
				var src = img.getAttribute('src') || 'image';  // Default src to 'image' if missing
				var altText = src.split('/').pop().split('?')[0].replace(/\.\w+$/, '');

				try {
					altText = decodeURIComponent(altText)
					.replace(/[_\-+,.:;]+/g, ' ')
					.replace(/\s+/g, ' ')
					.trim();
				} catch (e) {
					altText = 'image';  // Fallback to 'image' if decoding fails
				}

				// Ensure altText is not empty, otherwise use 'image'
				altText = altText || 'image';

				img.setAttribute('alt', altText);
			}

			// Add width and height attributes if missing
			if (!img.hasAttribute('width') || !img.hasAttribute('height')) {
				// Handle SVG differently
				if (img.src && img.src.endsWith('.svg')) {
					// For SVG, use the viewBox to set width and height, if available
					fetch(img.src)
					.then(response => {
						if (!response.ok) {
							throw new Error('Failed to fetch SVG: ' + response.status);
						}
						return response.text();
					})
					.then(svgText => {
						var parser = new DOMParser();
						var svgDoc = parser.parseFromString(svgText, "image/svg+xml");
						var svgElement = svgDoc.querySelector('svg');
						
						if (svgElement) {
							var viewBox = svgElement.getAttribute('viewBox');
							if (viewBox) {
								var viewBoxValues = viewBox.split(' ');
								var width = viewBoxValues[2];
								var height = viewBoxValues[3];

								if (!img.hasAttribute('width')) {
									img.setAttribute('width', width);
								}
								if (!img.hasAttribute('height')) {
									img.setAttribute('height', height);
								}
							}
						}
					})
					.catch(error => {
						// Fallback to default dimensions for SVG
						if (!img.hasAttribute('width')) {
							img.setAttribute('width', '100');
						}
						if (!img.hasAttribute('height')) {
							img.setAttribute('height', '100');
						}
					});
				} else {
					// For non-SVG images, use natural dimensions
					var tempImg = new Image();
					tempImg.src = img.src;
					
					tempImg.onload = function() {
						if (!img.hasAttribute('width')) {
							img.setAttribute('width', tempImg.naturalWidth);
						}
						if (!img.hasAttribute('height')) {
							img.setAttribute('height', tempImg.naturalHeight);
						}
					};
					
					tempImg.onerror = function() {
						// Fallback to default dimensions
						if (!img.hasAttribute('width')) {
							img.setAttribute('width', '100');
						}
						if (!img.hasAttribute('height')) {
							img.setAttribute('height', '100');
						}
					};
				}
			}
		});
	}

	document.addEventListener('DOMContentLoaded', function() {
		// Run the function initially to catch images already in the DOM
		addAttributesToImages();

		// Create a MutationObserver to monitor the DOM for added/changed images
		var observer = new MutationObserver(function(mutations) {
			mutations.forEach(function(mutation) {
				if (mutation.addedNodes.length > 0 || mutation.type === 'attributes') {
					// Only process if we have new images or src attribute changes
					var hasNewImages = false;
					
					if (mutation.addedNodes.length > 0) {
						mutation.addedNodes.forEach(function(node) {
							if (node.nodeType === 1) { // Element node
								if (node.tagName === 'IMG' || node.querySelectorAll) {
									hasNewImages = true;
								}
							}
						});
					}
					
					if (mutation.type === 'attributes' && mutation.attributeName === 'src') {
						hasNewImages = true;
					}
					
					if (hasNewImages) {
						addAttributesToImages();
					}
				}
			});
		});

		// Start observing the document body for changes
		observer.observe(document.body, {
			childList: true, // Watch for added or removed nodes
			subtree: true, // Watch the entire subtree
			attributes: true, // Watch for attribute changes
			attributeFilter: ['src'] // Specifically watch for changes in the 'src' attribute
		});
	});
</script><style type='text/css'> select#sid[disabled], select#tid[disabled], select.combobox[disabled], select#bd-chained[disabled], select#category-chained[disabled], select.infinite-chained[disabled], select.subcategory-chained[disabled], select.search-chained[disabled], select#country-chained[disabled], select#state-chained[disabled], select#country-chained-2[disabled], select#state-chained-2[disabled], select#profession_id[disabled] {
    cursor: wait
}
select.select2-preload {
    line-height: initial;
}

select#sid, select#tid, select#ttid, select.combobox, select#bd-chained, select#category-chained, select.infinite-chained, select.subcategory-chained, select.search-chained, select#country-chained, select#state-chained, select#country-chained-2, select#state-chained-2, select#profession_id, [name^="bd_phone_country_code"] {
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
    background-image: url(/images/select2ArrowDown.png) !important;
    background-repeat: no-repeat !important;
    background-size: 10px 9px !important;
    background-position: 99% 16px;
    border-radius: 6px;
    overflow: hidden;
}
.module select#sid, .module select#tid, .module select.combobox, .module select#bd-chained, .module select#category-chained, .module select.infinite-chained, .module select.subcategory-chained, .module select.search-chained, .module select#country-chained, .module select#state-chained, .module select#country-chained-2, .module select#state-chained-2, .module select#profession_id, [name^="bd_phone_country_code"] {
    background-position: 98.2% 12px;
} </style>    <!-- DROPDOWN SELECT SCRIPT -->
    <!-- Select2 CSS Included in website-styles.pkgd.min.css -->
    <!--[if lt IE 9]>
    <script defer src="https://www.optimizecdn.com/directory/cdn/assets/html5shiv/3.7.2/html5shiv.min.js"></script>
    <script defer src="https://www.optimizecdn.com/directory/cdn/bootstrap/select2/master/js/respond.min.js"></script>
    <![endif]-->
    <script>

        var preloaded_ttid  = false;
        var preloaded_tid   = false;
        var preloaded_sid   = false;
        var path2            = window.location.pathname.replace(/\//g, "_");

        if (performance.navigation.type !== 2) {
            if (sessionStorage.getItem('select2-ttid'+path2) !== null) {
                sessionStorage.removeItem('select2-ttid'+path2);
            }

            if (sessionStorage.getItem('select2-tid'+path2) !== null) {
                sessionStorage.removeItem('select2-tid'+path2);
            }

            if (sessionStorage.getItem('select2-sid'+path2) !== null) {
                sessionStorage.removeItem('select2-sid'+path2);
            }

        }else if(performance.navigation.type === 2){
            if (sessionStorage.getItem('select2-ttid'+path2) !== null) {
                preloaded_ttid = sessionStorage.getItem('select2-ttid'+path2);
            }

            if (sessionStorage.getItem('select2-tid'+path2) !== null) {
                preloaded_tid = sessionStorage.getItem('select2-tid'+path2);
            }

            if (sessionStorage.getItem('select2-sid'+path2) !== null) {
                preloaded_sid = sessionStorage.getItem('select2-sid'+path2);
            }
        }

        window.addEventListener('load', () => {
            let select2Inputs = document.querySelectorAll('.select-category-chained,#sid,#tid,.combobox,#bd-chained,#category-chained,.infinite-chained,.subcategory-chained,.search-chained,select#country-chained,#state-chained,#country-chained-2,#state-chained-2,#profession_id,[name^="bd_phone_country_code"]');
            if (typeof select2Inputs != "undefined") {
                for (let i = 0; i < select2Inputs.length; i++) {
                    let inputPlaceHolder = select2Inputs[i].getAttribute('placeholder');
                    if (!select2Inputs[i].getAttribute('placeholder')) {
                        inputPlaceHolder = select2Inputs[i].getAttribute('data-placeholder');
                    }
                    let countryCode = select2Inputs[i].getAttribute('data-country-code');
                    if (select2Inputs[i].getAttribute('data-country-code') != null && countryCode > 0 && typeof isoCountries != 'undefined') {
                        for (let c = 0; c < isoCountries.length; c++) {
                            if(isoCountries[c].id == countryCode){
                                //   select2Inputs[i].querySelector('option:first-child').text = isoCountries[c].text;
                                select2Inputs[i].text = isoCountries[c].text;
                            }
                        }

                    }
                    if(select2Inputs[i].hasAttribute('data-country-code')){
                        inputPlaceHolder = null; //reset the input
                    }
                    if (inputPlaceHolder != '' && inputPlaceHolder !== null) {
                        select2Inputs[i].querySelector('option:first-child').text = inputPlaceHolder;
                        select2Inputs[i].style.color = "#a8a8a8";
                        if(!select2Inputs[i].querySelector('option:first-child').hasAttribute('value')){
                            select2Inputs[i].querySelector('option:first-child').value='';
                        }
                    }
                    select2Inputs[i].classList.add("select2-preload");
                    select2Inputs[i].addEventListener('mousedown', select2OnFormClick, false);
                }
            }
        });

        function select2OnFormClick(event = false) {
            let elemtClicked = '';
            if (event !== false) {
                event.preventDefault();
                event.stopImmediatePropagation();
                elemtClicked = event.target;
                elemtClicked.disabled = true;
            }

            let loadScriptAsync = function (uri) {
                return new Promise((resolve, reject) => {
                    let script = document.createElement('script');
                    script.type = 'text/javascript';
                    script.src = uri;
                    script.async = true;
                    script.onload = function () {
                        if (event !== false) {
                            elemtClicked.disabled = false;
                            select2Initialize();
                            $(elemtClicked).select2('open');
                            $(elemtClicked).on("select2-close", function () {
                                setTimeout(function() {
                                    $('.select2-container-active').removeClass('select2-container-active');
                                    $(':focus').blur();
                                }, 1);
                            });
                            if (elemtClicked.hasAttribute('data-fv-field')) {
                                if (window.getComputedStyle(elemtClicked).display === "none") {
                                    // if element is display none, the formvalition can not read
                                    elemtClicked.style.cssText = "display: block;position: absolute;visibility: hidden !important;height: 0;width: 0;opacity: 0 !important;"
                                }
                            }
                        } else {
                            select2Initialize();
                        }
                        resolve("ok");
                    };
                    let head = document.getElementsByTagName('head')[0];
                    head.appendChild(script);
                });
            }

            let select2Inputs = document.querySelectorAll('.select-category-chained,#sid,#tid,.combobox,#bd-chained,#category-chained,.infinite-chained,.subcategory-chained,.search-chained,select#country-chained,#state-chained,#country-chained-2,#state-chained-2,#profession_id,[name^="bd_phone_country_code"]');

            if (typeof select2Inputs != "undefined") {
                for (let i = 0; i < select2Inputs.length; i++) {
                    let inputPlaceHolder = select2Inputs[i].getAttribute('placeholder');
                    if (!select2Inputs[i].getAttribute('placeholder')) {
                        inputPlaceHolder = select2Inputs[i].getAttribute('data-placeholder');
                    }
                    if(select2Inputs[i].hasAttribute('data-country-code')){
                        inputPlaceHolder = null; //reset the input
                    }
                    if (inputPlaceHolder != '' && inputPlaceHolder !== null) {
                        select2Inputs[i].querySelector('option:first-child').text = '';
                    }
                    select2Inputs[i].removeEventListener('mousedown', select2OnFormClick, false);
                }
            }
            let scriptLoaded = loadScriptAsync('https://www.optimizecdn.com/directory/cdn/bootstrap/select2/3.5.2/select2.min.js?v=3.5.5');
            return scriptLoaded;
        }

        function select2Initialize(){
            function getSecondLevel(div,id) {
                $("#" + div).select2("data", {
                    id: "",
                    text: `Loading...`
                });
                $.ajax({
                    url : '/ajaxsearch/get-services',
                    type : "GET",
                    data : {
                        'specialty_id' : id
                    },
                    dataType: "json",
                    success : function(data) {
                        var options = '';

                        for (var i = 0; i < data.length; i++) {
                            options += '<option value="' + data[i].value + '">' + data[i].title + '</option>';
                        }
                        if (div == "tid"){
                            $("#ttid").select2("data", {
                                id: "",
                                text: "No options available"
                            });


                            $("#ttid").select2("enable", false);

                            $("#" + div).change(function () {
                                sessionStorage.setItem("select2-tid"+path2,$(this).val());
                            });
                        }
                        if (data.length > 1) {
                            $("#" + div).select2("enable",true);
                            $("#" + div).html(options);
                            $("#" + div).select2("val", "");
                            
                        } else {
                            $("#"+div).select2("data", {
                                id: "",
                                text: "No options available"
                            });
                            $("#"+div).select2("val", "");
                        }

                        if(div == 'tid' && preloaded_tid !== false){
                            $("#" + div).select2("val", preloaded_tid);
                            $("#" + div).trigger('change');
                        }
                    }
                });
            }
            function getSecondLevelAccount(div,id) {
                $("#" + div).select2("data", {
                    id: "",
                    text: `Loading...`
                });
                $.ajax({
                    url : '/ajaxsearch/get-services',
                    type : "GET",
                    data : {
                        'specialty_id' : id
                    },
                    dataType: "json",
                    success : function(data) {
                        var options = '';

                        for (var i = 0; i < data.length; i++) {
                            options += '<option value="' + data[i].value + '">' + data[i].title + '</option>';
                        }
                        if (data.length > 1) {
                            $("#" + div).select2("close");
                            $("#" + div).select2("val", "");
                            $("#" + div).select2("enable",true);
                            $("#" + div).html(options);

                            
                        } else {
                            $("#"+div).select2("data", {
                                id: "",
                                text: "No options available"
                            });
                            $("#"+div).select2("val", "");
                        }
                    }
                });
            }
            function getThirdLevel(div,id,id2) {
                $("#"+div).select2("data", {
                    id: "",
                    text: `Loading...`
                });

                $.ajax({
                    url : '/ajaxsearch/get-locations',
                    type : "GET",
                    data : {
                        'specialty_id' : id,
                        'treatment_id' : id2,
                    },
                    dataType: "json",
                    success : function(data) {
                        var options = '';

                        for (var i = 0; i < data.length; i++) {
                            options += '<option value="' + data[i].value + '">' + data[i].title + '</option>';
                        }
                        if (data.length > 1) {
                            $("#" + div).select2("enable",true);
                            $("#" + div).html(options);
                            $("#" + div).select2("val", "");
                            
                        } else {
                            $("#"+div).select2("data", {
                                id: "",
                                text: "No options available"
                            });
                            $("#"+div).select2("val", "");
                        }
                    }
                });
            }
            var current_country = '';
            function getStateList(div,id) {
                if (id != current_country) {
                    current_country = id; /* BUGFIX p949P6dS: record the country being fetched so the select2-open re-fetch handler short-circuits at this guard instead of looping forever. current_country was declared (line 274) but never assigned, so this guard was always true: success -> select2("open") re-fired the open handler -> getStateList(id) -> re-fetch -> "Loading..." re-pinned -> infinite loop (Singapore = 2 regions). */

                    $("#"+div).select2("data", {
                        id: "",
                        text: `Loading...`
                    });
                    $.ajax({
                        url : '/ajaxsearch/get-states',
                        type : "GET",
                        data : {
                            'country' : id
                        },
                        dataType: "json",
                        success : function(data) {
                            $("#" + div).html(''); // clear options

                            /* p949P6dS: data[0] is always the server-side "(Select from List)" placeholder,
                               so <=2 entries means the country has at most 1 real region (Singapore,
                               Martinique, zero-region). Client wants those to read "No State/Province
                               Available" instead of "(Select from List)"; the single real region stays
                               selectable. Reset/enable now runs on EVERY response (was gated behind
                               data.length > 1, which left zero-region countries stuck on "Loading..."
                               and disabled); auto-open stays multi-region only. */
                            var hasStates = (data.length > 2);
                            for (var i = 0; i < data.length; i++) {
                                var optionTitle = (!hasStates && data[i].value === "") ? `No State/Province Available for This Country` : data[i].title;
                                var newOption = new Option(optionTitle, data[i].value, false, false);
                                $("#" + div).append(newOption).trigger('change');

                            }
                            if (data.length === 0) {
                                $("#" + div).append(new Option(`No State/Province Available for This Country`, "", false, false)).trigger('change');
                            }

                            $("#" + div).select2("enable",true);
                            $("#" + div).prop("disabled", false);
                            $("#" + div).select2("val", "");
                            if (hasStates) {
                                                                $("#" + div).select2("open");
                                                            }
                        }
                    });
                } else {
                    /* p949P6dS AC#3: the select2-open handler runs select2("enable",false) BEFORE
                       re-calling getStateList, and for a country with <=2 options (Singapore,
                       Martinique) that re-call short-circuits here on the id == current_country
                       guard. This branch previously only reset the value, so the field was left
                       permanently disabled: select2-container-disabled, clicks never open it, the
                       single real region is unselectable. Mirror the success path's re-enable so a
                       short-circuited re-open leaves the field usable. Multi-region countries never
                       hit this (their open handler is gated behind count <= 2). */
                    $("#" + div).select2("enable", true);
                    $("#" + div).prop("disabled", false);
                    $("#" + div).select2("val", "");
                }
            }
            /* p949P6dS: keep the checkout/billing required-State validation in sync with the
               server-side waiver, on BOTH layers. When the selected country has selectable
               sub-regions (Canada, US, ...) FormValidation validates state_code (inline "Required
               Field" on submit); when it has none (Singapore, Martinique, zero-region) the state_code
               validator is disabled + un-flagged so those countries are not blocked. Delegated so it
               binds even though the billing form is revealed after step 1; guarded to no-op on any
               page/form without FormValidation + a state_code field. The server still enforces the
               same rule (bd-core-files form_controller), so this is UX only, not the security gate. */
            function bdSyncStateRequired(hasStates) {
                var $stField = $("#state-chained");
                var $stForm = $stField.closest("form");
                var stFv = ($stForm.length) ? ($stForm.data("formValidation") || $stForm.data("bootstrapValidator")) : null;
                if (!stFv || !stFv.options || !stFv.options.fields || !stFv.options.fields.state_code) {
                    return;
                }
                stFv.options.fields.state_code.excluded = hasStates ? false : true;
                try { stFv.enableFieldValidators("state_code", hasStates); } catch (e) {}

                /* p949P6dS: keep the visible "* " required marker on the State label in sync with the
                   waiver. functions_up.php renders <span class="required">* </span> on the state_code
                   label when AVS forces the field required; for a no-state country (Singapore,
                   Martinique) the field is genuinely waived so the asterisk must go away, and come
                   back when the country has selectable states again. Scoped to the state label. */
                var $stReq = $("label[for='state-chained'] .required", $stForm);
                $stReq.css("display", hasStates ? "" : "none");

                /* p949P6dS: the ACTUAL blocker. The billing form carries a SECOND required layer,
                   independent of FormValidation: the form's success.form.fv handler loops
                   $form.find('[required]') and, for any empty one, appends <small class="required-error">
                   Required Field</small> + returns false, hard-blocking the submit. AVS renders the
                   state_code <select> with the HTML5 `required` attribute, so a no-state country
                   (empty state) stayed blocked with "Required Field" even after the FormValidation
                   waiver above. Drop the `required` attribute (+ clear its custom error) when the
                   country has no selectable states, and restore it when it does. Remember the server-
                   rendered original so we never ADD required to a field AVS left optional. */
                if ($stField.attr("data-bd-orig-required") === undefined) {
                    $stField.attr("data-bd-orig-required",
                        ($stField.prop("required") || $stField.attr("required") !== undefined) ? "1" : "0");
                }
                var stOrigRequired = ($stField.attr("data-bd-orig-required") === "1");

                var $stRow = $stField.closest(".form-group,.fv-row,.row");
                if (!hasStates) {
                    try { if (typeof stFv.resetField === "function") { stFv.resetField("state_code", true); } } catch (e) {}
                    $stRow.removeClass("has-error has-success");
                    $stRow.find(".help-block[data-fv-validator]").css("display", "none");
                    /* drop the HTML5 required gate + its "Required Field" message for no-state country */
                    $stField.removeAttr("required").prop("required", false);
                    $stField.siblings(".required-error").remove();
                    $stRow.find(".required-error").remove();

                    /* p949P6dS: on the Member-Dashboard billing modal the Save button is disabled by
                       FormValidation until the whole form is valid; for a no-state country the user
                       has no state to pick, so nothing re-enables it and Save stays stuck disabled ->
                       "cannot save". Re-enable it directly. IMPORTANT: do NOT call stFv.validate()
                       here — in this FormValidation build validate() on an already-valid form fires
                       success.form.fv (a real submit), which saved the address on the country change
                       AND consumed the one-time CSRF token, so the actual Save click then failed with
                       "You entered invalid data. Please try to save again." disableSubmitButtons only
                       toggles the button; no submit. Scoped to the billing modal so checkout is
                       untouched. */
                    if ($stForm.closest("#billing_address_modal").length) {
                        try { if (typeof stFv.disableSubmitButtons === "function") { stFv.disableSubmitButtons(false); } } catch (e) {}
                        $stForm.find("input.submitter, button.submitter, [type=submit]")
                               .removeClass("disabled").prop("disabled", false).removeAttr("disabled");
                    }
                } else if (stOrigRequired) {
                    /* country has states again — restore the required gate AVS originally set */
                    $stField.attr("required", "required").prop("required", true);
                }
            }
            $(document).off("change.bdStateReq").on("change.bdStateReq", "#country-chained", function() {
                var bdCc = $(this).val();
                var $bdForm = $("#state-chained").closest("form");
                var bdFv = ($bdForm.length) ? ($bdForm.data("formValidation") || $bdForm.data("bootstrapValidator")) : null;
                if (!bdFv || !bdFv.options || !bdFv.options.fields || !bdFv.options.fields.state_code || bdCc === "") {
                    return;
                }
                $.ajax({
                    url: "/ajaxsearch/get-states",
                    type: "GET",
                    data: { "country": bdCc },
                    dataType: "text",
                    success: function(bdResp) {
                        /* count entries without regex (DB+eval mangles backslashes): split on the
                           literal "value" key; total entries = splits - 1; >2 means placeholder + 2+
                           real regions == has selectable states. Text parse also survives the
                           malformed-JSON zero-region response. */
                        var bdTotal = bdResp.split(`"value"`).length - 1;
                        bdSyncStateRequired(bdTotal > 2);
                    }
                });
            });
            /* p949P6dS: the Member Dashboard billing modal (widget 1861) pre-selects the member's
               SAVED country_code at document.ready without firing a change event, so the handler
               above never ran for it and an AVS-forced required State (functions_up.php forces
               field_required=1 on state_code when whmcs_avs_on / stripe_accept_intl_payments is on)
               stayed active for a saved no-state country — blocking the save with "Required Field"
               on a country that has no state to pick. Sync once for an already-selected country.
               The namespaced trigger fires only this handler (not select2/getStateList), and the
               handler no-ops when the country is empty or state_code is not a validated field, so
               checkout and every other chained-select page are unaffected. */
            $("#country-chained").each(function() {
                if ($(this).val() !== "") {
                    $(this).trigger("change.bdStateReq");
                }
            });
            function getInfinityChained(div,id) {
                $("#"+div).select2("data", {
                    id: "",
                    text: `Loading...`
                });
                $.ajax({
                    url : '/ajaxsearch/get-subcategory',
                    type : "GET",
                    data : {
                        'parent' : id
                    },
                    dataType: "json",
                    success : function(data) {
                        var options = '';

                        for (var i = 0; i < data.length; i++) {
                            options += '<option value="' + data[i].value + '">' + data[i].title + '</option>';
                        }
                        if (data.length > 1) {
                            $("#" + div).select2("enable",true);
                            $("#" + div).html(options);
                            if(div == 'tid' && '' != ''){
                                $("#" + div).select2("val", "");
                                $("#" + div).trigger('change');
                            } else if(div == 'tid' && preloaded_tid !== false){
                                $("#" + div).select2("val", preloaded_tid);
                                $("#" + div).trigger('change');
                            }else {
                                $("#" + div).select2("val", "");
                            }



                            
                        } else {
                            $("#" + div).select2("data", {
                                id: "",
                                text: "No options available"
                            });
                        }
                    }
                });
            }
            function categoryChained(div,id) {
                $("#" + div).select2("data", {
                    id: "",
                    text: `Loading...`
                });
                if(div == "tid") {
                    url_link = '/ajaxsearch/get-services'
                    data_passed = {'specialty_id' : id}
                } else {
                    url_link = '/ajaxsearch/category-list';
                    data_passed = {'parent' : id} ;
                }

                var selectName = $("select[next="+div+"]").prop("name");


                if( (selectName == "ttid" || selectName == "sid" || selectName == "tid") ){

                    sessionStorage.setItem("select2-"+selectName+path2,id);
                }

                $.ajax({
                    url : url_link,
                    type : "GET",
                    data : data_passed,
                    dataType: "json",
                    success : function(data) {
                        var options = '';

                        for (var i = 0; i < data.length; i++) {
                            options += '<option value="' + data[i].value + '">' + data[i].title + '</option>';
                        }

                        if (data.length > 1) {
                            $("#" + div).select2("enable",true);
                            $("#" + div).html(options);

                            if(div == "ttid" && preloaded_ttid !== false){
                                $("#" + div).select2("val", preloaded_ttid);
                                $("#" + div).trigger('change');
                            }else if(div == "tid" && preloaded_tid !== false){
                                $("#" + div).select2("val", preloaded_tid);
                                $("#" + div).trigger('change');
                            }else{
                                $("#" + div).select2("val", "");
                            }


                            
                        } else {
                            $("#" + div).select2("data", {
                                id: "",
                                text: "No options available"
                            });
                        }
                    }
                });
            }
            function formatCountry(country) {
                if (!country.id && country.text.includes("+")) {
                    let dataCountry = country.text;
                    dataCountry = dataCountry.split('+')
                    country.code = dataCountry[0].trim();
                    country.id = dataCountry[1].trim();
                    return country;
                } else if (!country.code) {
                    return country.text;
                }
                var $country = $(
                    '<span class="flag-icon flag-icon-' + country.code.toLowerCase() + ' flag-icon-squared"></span>' +
                    '<span class="flag-text" style="margin-left:10px;">' + country.text + '</span>'
                );
                return $country;
            }

            let phoneCountryCode = document.querySelector("[name^='bd_phone_country_code']");
            if (typeof phoneCountryCode != 'undefined' && phoneCountryCode != null && typeof isoCountries != 'undefined') {
                $("[name^='bd_phone_country_code']").select2({
                    placeholder:`Country`,
                    data:isoCountries,
                    searchInputPlaceholder: `Enter Country Code`,
                    formatResult : formatCountry,
                    dropdownAutoWidth: true,
                    width: "resolve",
                }).on("select2-opening", function (e) {
                    if (typeof e.currentTarget.attributes['data-default-country-code'] !== "undefined") {
                        $(this).val(e.currentTarget.attributes['data-default-country-code'].value)
                            .removeAttr("data-default-country-code")
                            .trigger('change')
                            .trigger('open');
                    }
                }).change(function (e) {
                    let select2Span = $(this).attr('id');
                    if (e.val) {
                        $('#'+$(this).attr('id')+'--flag').remove();
                        $('#s2id_' + select2Span + ' a span.select2-chosen').prepend('<span class="flag-icon flag-icon-' + e.added.code.toLowerCase() + ' flag-icon-squared" style="margin-right:10px"></span>')
                    }else{
                        $('#s2id_' + select2Span + ' a span.select2-chosen').prepend('<span class="flag-icon flag-icon-' + $(this).attr('data-default-country-flag').toLowerCase() + ' flag-icon-squared" style="margin-right:10px"></span>')
                    }
                    $(this).removeAttr("data-default-country-flag");

                });
            }
            $("#bd-chained").select2({
                title: "Select Category",
                placeholder: "Select Category",
                allowClear: true,
                formatNoMatches: function () {
                    return "No matches found";
                }
            }).change(function () {
                var id = $(this).val();
                $("#tid").select2("enable",false);
                getInfinityChained("tid",id);
                            });
            $("#category-chained").select2({
                title: "Select Category",
                placeholder: "Select Category",
                allowClear: true
            }).change(function () {
                var id = $(this).val();
                $("#subcategory-chained").select2("enable",false);
                categoryChained("subcategory-chained",id);
                            });

            $(".select-category-chained").select2({
                title: "Select Category",
                placeholder: "Select Category",
                allowClear: true
            })
            $(".infinite-chained").select2({
                title: "Select option from list",
                placeholder: "Click to select an option",
                allowClear: true,
                formatNoMatches: function () {
                    return "No matches found";
                }
            }).change(function () {
                var id          = $(this).val();
                var attr        = $(this).attr('next');
                var selectName  = $(this).prop('name');
                if ( selectName=='ttid' || attr =='ttid' ) {
                    $("#" + attr).select2("enable",false);
                    categoryChained(attr,id);
                                        sessionStorage.setItem("select2-"+selectName+path2,id);
                }
            }).on("select2-close", function () {
                setTimeout(function() {
                    $('.select2-container-active').removeClass('select2-container-active');
                    $(':focus').blur();
                }, 1);
            });
            $("#subcategory-chained").select2();
            $(".combobox").select2();
            $(".search-chained").select2();

            $("select#country-chained").select2({
                title: "",
                placeholder: "",
                val: "",
                allowClear: true,
                formatNoMatches: function () {
                    return "No matches found";
                }
            }).change(function () {
                var id = $(this).val();
                $("#state-chained").select2("enable",false);
                getStateList("state-chained",id);
                var state = "";

                if (id == "CA") {
                    state = "Province";

                } else if (id == "UK") {
                    state = "Region";

                } else if (id == "US" || id == "AU") {
                    state = "State";

                } else {
                    state = "Region";
                }
                $("#state-chained").prev(".control-label").text(state);
            });
            $("#state-chained").select2();

            $("#state-chained").on("select2-open", function(event) {
                event.preventDefault();
                var id = $("#country-chained").val();
                var count = $('#state-chained option').length;

                if (id != "" && count <= 2) {
                    $("#state-chained").select2("enable",false);
                    getStateList("state-chained",id);
                    var state = "";

                    if (id == "CA") {
                        state = "Province";

                    } else if (id == "UK") {
                        state = "Region";

                    } else if (id == "US" || id == "AU") {
                        state = "State";

                    } else {
                        state = "Region";
                    }
                    $("#state-chained").prev(".control-label").text(state);
                }
            });

            $("#country-chained-2").select2({
                title: "Select Country",
                placeholder: "(select country)",
                val: "",
                allowClear: true,
                formatNoMatches: function () {
                    return "No matches found";
                }
            }).change(function () {
                var id = $(this).val();
                $("#state-chained-2").select2("enable",false);
                getStateList("state-chained-2",id);
                var state = "";

                if (id == "CA") {
                    state = "Province";

                } else if (id == "UK") {
                    state = "Region";

                } else if (id == "US" || id == "AU") {
                    state = "State";

                } else {
                    state = "Region";
                }
                $("#state-chained-2").prev(".control-label").text(state);
            });

            $("#state-chained-2").select2();
            $("#profession_id").select2({
                placeholder: "Select From List",
                allowClear: true,
                formatNoMatches: function () {
                    return "No matches found";
                }
            }).change(function () {
                var id = $(this).val();
                getSecondLevelAccount("category_id",id);
                            });
                        $("#sid").select2({
                title: "Select Category",
                placeholder: "Select Category",
                allowClear: true,
                formatNoMatches: function () {
                    return "No matches found";
                }
            }).change(function () {
                var id = $(this).val();
                $("#tid").select2("enable",false);
                getSecondLevel("tid",id);
                $("#tid").select2("open");
                sessionStorage.setItem("select2-sid"+path2,id);
            });
            $("#location_value_dropdown").select2({
                title: "More Options",
                placeholder: "More Options",
                allowClear: true,
                formatNoMatches: function () {
                    return "No matches found";
                }
            });
            $("#tid").select2({
                title: "Select Sub-category",
                placeholder: "Select Sub-category",
                allowClear: true,
                formatNoMatches: function () {
                    return "No matches found";
                }
                            });
            $("#location_value_dropdown").select2({
                title: "More Options",
                placeholder: "More Options",
                allowClear: true
            });
        }

        if(preloaded_ttid !== false || preloaded_tid !== false || preloaded_sid !== false){
            $(document).ready(function(){
                // Skip if homepage widget already handles preload
                if(window._bdCategoryPreloaded) return;

                if(preloaded_sid !== false && $("#sid").length > 0){
                    select2OnFormClick();
                    setTimeout(() => {
                        $("#sid").select2('val', preloaded_sid);
                        $('#sid').trigger('change');
                    }, 500);
                }else if(preloaded_tid !== false && $("#sid").length <= 0){
                    select2OnFormClick();
                    setTimeout(() => {
                        $("#tid").select2('val', preloaded_tid);
                        $('#tid').trigger('change');
                    }, 500);
                }
            });
        }
    </script>
<script>
    // Function to add aria-label to <select> elements without it, for better pagespeed accessibility score
    $(document).ready(function() {
        var ariaLabelCounter = {}; // Object to keep track of aria-label counts for uniqueness

        // Iterate over each select element that does not have an aria-label
        $('select:not([aria-label])').each(function() {
            // Use the ID or placeholder as the base for the aria-label, stripping HTML tags
            var baseLabel = this.id || $(this).attr('placeholder') || 'select';
            baseLabel = baseLabel.replace(/<[^>]*>/g, '').trim(); // Remove HTML tags and trim

            // Ensure uniqueness of each aria-label
            ariaLabelCounter[baseLabel] = (ariaLabelCounter[baseLabel] || 0) + 1;
            var ariaLabel = baseLabel + '-' + ariaLabelCounter[baseLabel];

            // Truncate aria-label to 100 characters
            ariaLabel = ariaLabel.length > 100 ? ariaLabel.substring(0, 100) : ariaLabel;

            // Set the aria-label attribute to the unique label
            $(this).attr('aria-label', ariaLabel);
        });
    });
</script>
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@graph": [
        {
            "@type": "WebSite",
            "@id": "http://localhost:8080/#website",
            "name": "StitchShe",
            "url": "http://localhost:8080/",
            "inLanguage": "en-US",
            "potentialAction": {
                "@type": "SearchAction",
                "target": "http://localhost:8080/sitesearch?q={search_term_string}",
                "query-input": "required name=search_term_string",
                "name": "Search Directory: StitchShe"
            },
            "publisher": {
                "@id": "http://localhost:8080/#organization"
            }
        },
        {
            "@type": "Organization",
            "@id": "http://localhost:8080/#organization",
            "name": "StitchShe",
            "description": "Search the most complete boutique & tailorl directory on StitchShe. Connect with 1,400+ verified women tailors, bridal Aari studios, lehenga designers & alteration hubs.",
            "url": "http://localhost:8080/",
            "mainEntityOfPage": {
                "@type": "WebPage",
                "@id": "http://localhost:8080/#webpage"
            },
            "contactPoint": [
                {
                    "@type": "ContactPoint",
                    "email": "stitchshe@stitchshe.directoryup.com",
                    "contactType": "customer support",
                    "availableLanguage": [
                        "en"
                    ],
                    "areaServed": "IN"
                }
            ],
            "areaServed": {
                "@type": "Country",
                "name": "IN"
            },
            "telephone": "0987654323",
            "sameAs": [
                "https://www.facebook.com/",
                "https://www.twitter.com/CompanyTwitter",
                "https://www.linkedin.com/",
                "https://www.youtube.com/",
                "https://www.instagram.com/",
                "https://wa.me/0987654321",
                "https://www.snapchat.com/add/username"
            ],
            "logo": {
                "@type": "ImageObject",
                "@id": "http://localhost:8080/#logo",
                "url": "http://localhost:8080/images/logo-1790645318-9085.png"
            },
            "image": {
                "@type": "ImageObject",
                "@id": "http://localhost:8080/#image",
                "url": "http://localhost:8080/images/logo-1790645318-9085.png"
            },
            "keywords": [
                "Women's Clothing",
                "Boutique & Tailorl",
                "StitchShe",
                "bespoke tailoring",
                "bridal couture",
                "aari embroidery",
                "maggam blouse",
                "wedding lehenga",
                "express alterations",
                "ready made boutique",
                "list your boutique",
                "StitchShe",
                "Boutique & Tailorl",
                "Women's Clothing"
            ]
        },
        {
            "@type": "WebPage",
            "@id": "http://localhost:8080/#webpage",
            "url": "http://localhost:8080/",
            "name": "Boutique & Tailorl Directory - Find Verified Women's Tailors, Bridal Couture & Boutiques - StitchShe",
            "description": "Search the most complete boutique & tailorl directory on StitchShe. Connect with 1,400+ verified women tailors, bridal Aari studios, lehenga designers & alteration hubs.",
            "inLanguage": "en-US",
            "copyrightYear": "2026",
            "copyrightHolder": {
                "@id": "http://localhost:8080/#organization"
            },
            "about": "StitchShe",
            "spatialCoverage": {
                "@type": "Place",
                "address": {
                    "@type": "PostalAddress",
                    "addressCountry": "IN"
                }
            },
            "mainEntityOfPage": {
                "@id": "http://localhost:8080/#webpage"
            },
            "isPartOf": {
                "@id": "http://localhost:8080/#website"
            },
            "publisher": {
                "@id": "http://localhost:8080/#organization"
            },
            "keywords": [
                "Women's Clothing",
                "Boutique & Tailorl",
                "StitchShe",
                "bespoke tailoring",
                "bridal couture",
                "aari embroidery",
                "maggam blouse",
                "wedding lehenga",
                "express alterations",
                "ready made boutique",
                "list your boutique",
                "StitchShe",
                "Boutique & Tailorl",
                "Women's Clothing"
            ],
            "dateModified": "2026-10-09T13:11:39+05:30",
            "primaryImageOfPage": {
                "@id": "http://localhost:8080/#image"
            }
        }
    ]
}</script>

<script>
// Bootstrap Icons fallback loader - ensures Bootstrap Icons work even if HEAD widget is customized, do not delete
(function() {
    if (!document.querySelector('link[href*="bootstrap-icons"]')) {
        var link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = 'https://www.optimizecdn.com/directory/cdn/assets/bootstrap/fonts/bootstrap-icons.min.css?v=1.13.1';
        document.head.appendChild(link);
    }
})();
</script><script src="//code.tidio.co/oxmfzxac5ah3xfhbodwma1vnshtlunrv.js" async></script>
<style type='text/css'> .input-group.normal-autosuggest input,.input-group.sm-autosuggest input, .input-group.md-autosuggest input {
			border-radius: 0 8px 8px 0 !important;
	}
.normal-autosuggest .twitter-typeahead, .sm-autosuggest .twitter-typeahead, .md-autosuggest .twitter-typeahead, .large-autosuggest .twitter-typeahead {
	display: inline-block;
	height: 25px;
	position: relative;
	width: 100%;
}
.input-group.normal-autosuggest .twitter-typeahead, .input-group.sm-autosuggest .twitter-typeahead, .input-group.large-autosuggest .twitter-typeahead:not(.search_box .twitter-typeahead) {
	width: inherit;
}
.normal-autosuggest .twitter-typeahead .clear_content.medium{
	bottom: 0px;
}
.sm-autosuggest .twitter-typeahead .clear_content.small{
	bottom: -4px;
}
.md-autosuggest.input-group .twitter-typeahead .clear_content.medium  {
    bottom: -2px;
}
.md-autosuggest .twitter-typeahead {
	height: 32px;
}
.md-autosuggest .input-group-addon + .input_wrapper .twitter-typeahead {
	height: 38px;
	vertical-align: top;
}
.md-autosuggest-input + .clear_content.medium {
    bottom: 0px;
}
.large-autosuggest .twitter-typeahead {
	height: 40px;
}
.normal-autosuggest .twitter-typeahead{
	height: 38px;
}
.normal-autosuggest .twitter-typeahead .tt-hint, .sm-autosuggest .twitter-typeahead .tt-hint {
	background: #fff !important;
	border: 1px solid #ccc!important;
	border-radius: 0 8px 8px 0;
	box-shadow: 0 1px 1px rgba(0, 0, 0, 0.075) inset!important;
	color: transparent;
	left: 0;
	padding: 4px 11px;
	position: absolute;
	top: 0;
	width: 100%;
	font-size:12px;
}
.normal-autosuggest.input-group-addon .fa, .sm-autosuggest .input-group-addon .fa, .input-group-sm .input-group-addon .fa {font-size:12px}
.md-autosuggest .twitter-typeahead .tt-hint {
	height: 100%;
	background: #ffffff none repeat scroll 0 0 !important;
	border: 1px solid #cccccc !important;
	border-radius: 0 8px 8px 0;
	box-shadow: 0 1px 1px rgba(0, 0, 0, 0.075) inset !important;
	color: rgba(0, 0, 0, 0);
	left: 0;
	padding: 6px 11px;
	position: absolute;
	top: 0;
	width: 100%;
}
.large-autosuggest {background: #fff !important;border-radius:10px;}
.large-autosuggest input {width: 100%!important;box-shadow:none; border-radius: 10px;}
	.input-group.large-autosuggest input,.input-group.large-autosuggest .twitter-typeahead .tt-hint {
		border-radius: 0 10px 10px 0!important;
	}
	.large-autosuggest .twitter-typeahead .tt-hint {
	background: #fff !important;
	border: 1px solid #ccc!important;
	border-radius: 10px;
	box-shadow: 0 1px 1px rgba(0, 0, 0, 0.075) inset!important;
	color: transparent;
	left: 0;
	position: absolute;
	top: 0;
	width: 100%;
	font-size: 18px;
	height: 46px;
	line-height: 1.33333;
	padding: 10px 15px;
}	
.tt-dataset .empty-message {
	display: none !important;
}
.twitter-typeahead .tt-query {background-color:#fff!important}
.input-group.large-autosuggest span:first-child .tt-hint {border-radius: 0 !important;}
span.tt-dropdown-menu {
	border: 1px solid #FCFCFC;
	border-radius: 5px;
	box-shadow: 0 5px 10px rgba(0,0,0,.2);
	width: 100% !important;
}
.tt-is-under-cursor a.suggest-link {
	background: #55ACEE;
}

.tt-is-under-cursor .media-heading,
.tt-is-under-cursor .suggest-origin,
.tt-is-under-cursor .location{
	color:#fff!important;
}
.tt-suggestion .media .media-body .suggest-origin {
		color: rgba(45, 91, 137,0.9);
	padding: 1px 0;
	border-radius: 6px;
	font-weight: bold;
	line-height: 12px;
}
.tt-suggestion {
	background: #fff;
	border-bottom: 1px solid #eee;
	-webkit-transition: all 0.3s ease-in-out;
	-moz-transition: all 0.3s ease-in-out;
	-o-transition: all 0.3s ease-in-out;
	transition: all 0.3s ease-in-out;
}
body .tt-suggestions .media.br-bottom img {
	max-width: 45px;
	height: auto;
}
body .tt-suggestions .media-body span {
	font-size: 10px;
}
body .tt-suggestions .media-body h4 {
	font-size: 12px;
	margin: 2px 0px;
	text-transform: capitalize;
}
a.suggest-link {
	padding: 5px;
	display: block;
}
a.suggest-link img {
	border-radius: 100px;
	display: block;
	margin: 0 auto;
	height: 100%!important;
	width: 100%;
	object-fit: cover;
}
.left-suggest-col {
	display: inline-block;
	vertical-align: middle;
	width: 44px;
	height: 44px;
}
.right-suggest-col {
	display: inline-block;
	padding-left: 1%;
	text-align: left;
	vertical-align: middle;
	width: calc(100% - 1% - 50px);
}
p.media-heading {
	color: #333;
	font-size: 12px;
	font-weight: 600;
	margin-bottom: 0;
}
p.suggest-origin {
	font-size: 10px;
	color: #333;
	margin:0;
}
p.location {
	color: #333;
	font-size: 10px;
	margin: 2px 0;
}
body .tt-is-under-cursor a.suggest-link {
	background: #F7F7F7;
}
body .tt-is-under-cursor .media-heading, body .tt-is-under-cursor .suggest-origin, body .tt-is-under-cursor .location {
	color: #333!important;
}
a.suggest-link[data-heading="heading"] {
	 pointer-events: none;
  	cursor: default;
  	text-decoration: none;
}
body .tt-is-under-cursor a.suggest-link[data-heading="heading"] {
	background: rgb(25, 42, 86);
}
/* --- all the novalue css --- */
a.suggest-link .suggest-origin[data-state="novalue"] {
	display: none;
}
a.suggest-link .location[data-state="novalue"] {
	display: none;
}
a.suggest-link img[data-state="novalue"] {
	display: none;
}
a.suggest-link .suggest-origin[data-state="heading"] {
	display: none;
}
a.suggest-link .media-heading[data-heading="heading"] {
	color:rgb(255, 255, 255)!important;
	font-weight: bold;
	padding: 4px;
	font-size: 13px;
}
.left-suggest-col[data-photo="novalue"], .left-suggest-col[data-photo="undefined"] {
	display: none;
}
.right-suggest-col[data-photo="novalue"], .right-suggest-col[data-photo="undefined"] {
	width: 100%;
}
a.suggest-link[href="novalue"] {
	cursor: default !important;
	pointer-events: none;
}
a.suggest-link[data-heading="heading"] {
	background-color: rgb(25, 42, 86);
}
div.content-shell {
	overflow: inherit;
}
span.tt-dropdown-menu div {
	float: none;
}
.tt-menu {
	border-radius: 0 0 6px 6px;
	box-shadow: 0 0 3px rgba(0, 0, 0, 0.2);
	overflow: hidden;
	width: 100%;
	z-index: 150 !important;
}
.tt-menu .tt-dataset {
    overflow-y: auto;
    max-height: 200px;
} </style>        <script type="text/javascript">
            
            if (typeof decodeHtml != "function") {
                function decodeHtml(html) {
                    var txt = document.createElement("textarea");
                    txt.innerHTML = html;
                    return txt.value;
                }
            }
                        function initializeTypeheadGlobal_search() {
                var global_searchEngine = new Bloodhound({
                    initialize: false,
                    datumTokenizer: function (d) {
                        return Bloodhound.tokenizers.whitespace(value);
                    },
                    queryTokenizer: Bloodhound.tokenizers.whitespace,
                    remote: {
                        url: `/api/suggest/json/get/6,users_portfolio_groups,Classifieds,1,1,1,1,1,3|10,users_portfolio_groups,Photo Albums,1,1,1,1,1,3|8,data_posts,Events,1,1,1,1,1,3|9,data_posts,Job Listings,1,1,1,1,1,3|12,users_portfolio_groups,Properties,1,1,1,1,1,3|11,users_portfolio_groups,Products,1,1,1,1,1,3|7,data_posts,Coupons,1,1,1,1,1,3|13,data_posts,Videos,1,1,1,1,1,3|5,data_posts,SoundCloud Posts,1,1,1,1,1,3|14,data_posts,Website Blog Articles,1,1,1,1,1,3|15,data_posts,Community Articles,1,1,1,1,1,3|1,users_data,Member Listings,1,1,1,1,1,3|71,data_posts,Discussions,1,1,1,1,1,3?tID=47&q=%QUERY`,
                        wildcard: '%QUERY',
                        filter: function (response) {

                            if (response != null) {
                                //var response = response.slice(1);
                                $.each(
                                    response, function (key, value) {
                                        response[key]['value'] = decodeHtml(value['value']);
                                        response[key]['comes_f'] = decodeHtml(value['comes_f']);
                                        response[key]['location'] = decodeHtml(value['location']);

                                        if (response[key]['value'].indexOf('-/-') >= 0) {
                                            var splitResult = response[key]['value'].split('-/-');
                                            response[key]['value'] = splitResult[0];
                                        }
                                    }
                                );

                            } else {
                                response = {error: "null"};
                            }

                            return response;
                        }
                    }
                });
                var global_searchDataSrc = global_searchEngine.initialize();

                global_searchDataSrc
                    .done(function () { /*console.log('Autosuggestions engine initialized.'); */
                    })
                    .fail(function () { /*console.log('err, something went wrong while initializing autosuggestions engine:(');*/
                    })

                $('.global_search').typeahead({
                        minLength:  3,
                        highlight: true,
                        hint: false                    },
                    {
                        display: 'value',
                        source: global_searchEngine.ttAdapter(),
                        limit: 5,
                        templates: {
                            empty: [
                                '<div class="empty-message">',
                                'Result not found',
                                '</div>'
                            ].join(" "),
                            notFound: [
                                '<div class="notFound-message">',
                                'Result not found',
                                '</div>'
                            ].join(" "),
                            suggestion: function (data) {

                                if (data == "null") {
                                    strTemplate = '<div class="empty-message">Result not found</div>';

                                } else {
                                    strTemplate = '<a class="suggest-link" href="' + data.link + '" data-state="' + data.link + '" data-heading="' + data.comes_f + '"> <div class="left-suggest-col" data-photo="' + data.photo + '"> <img src="' + data.photo + '" data-state="' + data.photo + '"> </div> <div class="right-suggest-col" data-photo="' + data.photo + '"> <p class="media-heading" data-state="' + data.value + '" data-heading="' + data.comes_f + '">' + data.value + '</p> <p class="suggest-origin" data-state="' + data.comes_f + '">' + data.comes_f + '</p> <p class="location" data-state="' + data.location + '">' + data.location + '</p> </div> </a> ';

                                    if ((data.link == undefined) || (data.link == "") || (data.link == "novalue")) {
                                        strTemplate = strTemplate.replace(/href=".*?"/, "href='#'");
                                    }

                                    if ((data.photo == undefined) || (data.photo == "") || (data.photo == "novalue")) {
                                        strTemplate = strTemplate.replace(/<img src=".*?>/, "");
                                    }
                                }

                                return strTemplate;
                            }
                        },
                    }).on('typeahead:selected', function (obj, datum) {
                    /*
                    console.log(obj);
                    console.log(datum);
                    */
                });

                $('.global_search').each(function () {
                    var inputWidth = $(this).outerWidth();
                    $(this).siblings('.tt-dropdown-menu').css('width', inputWidth + 'px');
                });
            }
        </script>
            <script>
        let typeheadElement = '.global_search';
        let TypeheadNameListFunction = 'initializeTypeheadGlobal_search';
        let typeheadFormElement = undefined;
        window.addEventListener('load', () => {
            if(typeheadElement.length > 1) {
                typeheadFormElement = document.querySelectorAll(typeheadElement);
            }
            if (typeof typeheadFormElement != "undefined") {
                for (let i = 0; i < typeheadFormElement.length; i++) {
                    let closestForm = typeheadFormElement[i].closest('form');
                    if (typeof closestForm != "undefined" && closestForm != null) {
                        closestForm.addEventListener('focus', typeheadFormClick, false);
                    }
                    typeheadFormElement[i].addEventListener('focus', typeheadFormClick, false);
                }
            }
        });
        function initializeTypehead(){
            let splitFunctionNames= TypeheadNameListFunction.split(',');
            for ( let funcName of splitFunctionNames)
                if (typeof funcName != 'function') {
                    window[funcName](); // execute the function

                }
        }
        function typeheadFormClick(event) {

            let head = document.getElementsByTagName('head')[0];
            let script = document.createElement('script');
            let elementClicked = event.target;
            script.type = 'text/javascript';
            script.src = "https://cdnjs.cloudflare.com/ajax/libs/corejs-typeahead/0.11.1/typeahead.bundle.min.js";
            script.onload = function () {
                initializeTypehead();
                elementClicked.focus();
            };
            head.appendChild(script);
            if (typeof typeheadFormElement != "undefined") {
                for (let i = 0; i < typeheadFormElement.length; i++) {
                    let closestForm = typeheadFormElement[i].closest('form');
                    if (typeof closestForm != "undefined" && closestForm != null) {
                        closestForm.removeEventListener('focus', typeheadFormClick, false);
                    }
                    typeheadFormElement[i].removeEventListener('focus', typeheadFormClick, false)
                }
            }
        }


    </script>

    <script>
    window.addEventListener('load', () => {
        let embedlyClass = document.querySelector('.fr-embedly');
        if (typeof embedlyClass != "undefined" && embedlyClass != null) {
            let embedlyURI = "https://www.optimizecdn.com/directory/cdn/assets/bootstrap/js/embedly_widget.min.js";
            let head = document.getElementsByTagName("head")[0];
            let script = document.createElement('script');
            script.type = 'text/javascript';
            script.src = embedlyURI;
            script.async = true;
            script.onload = function() {
                setTimeout(function() {
                    if (typeof embedly !== 'undefined' && embedly.card) {
                        document.querySelectorAll('.embedly-card').forEach(function(card) {
                            embedly.card(card);
                        });
                    }
                }, 500);
            };
            head.appendChild(script);
        }
    });
</script><script type="text/javascript" src="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/jquery.lazy/1.7.9/jquery.lazy.min.js"></script><script>
                            $(function () {
                                $(".lazyloader").Lazy({
                                    afterLoad: function(element) {
                                        $(".gridView.activeView").click();
                                    }
                                });
                                
                            });
                            $("button[class*='slick'],button[id*='slick']").click(function () {
                              $(this).parents(".row").find(".lazyloader").lazy({
                                    bind: "event",
                                    delay: 0
                                });
                            });
                            $("[class*='slick'],[id*='slick']").on("swipe",function(){
                              $(this).parents(".row").find(".lazyloader").lazy({
                                    bind: "event",
                                    delay: 0
                                });
                            });
                        </script><script defer src="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/js/websiteScripts.min.js?v=8.0.0"></script>
            <!-- Member Profile Modal (Pure Local Interactive View) -->
<div class="modal fade" id="memberDetailModal" tabindex="-1" role="dialog" aria-labelledby="memberModalLabel" style="z-index:99999;">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content" style="border-radius:12px; overflow:hidden; box-shadow:0 15px 35px rgba(0,0,0,0.3);">
            <div class="modal-header" style="background:#900c3f; color:#fff; border-bottom:none; padding:18px 24px;">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff; opacity:0.9; font-size:26px;"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title bold" id="memberModalLabel" style="font-size:20px; color:#fff;">
                    <i class="fa fa-id-card-o"></i> Artisan Profile Details
                </h4>
            </div>
            <div class="modal-body" style="padding:24px;">
                <div class="row">
                    <div class="col-sm-4 text-center">
                        <img id="modalMemberImg" src="" alt="Artisan Photo" class="img-responsive img-rounded" style="width:130px; height:130px; object-fit:cover; margin:0 auto 12px auto; border-radius:10px; border:3px solid #f3d4d4; box-shadow:0 4px 10px rgba(0,0,0,0.1);">
                        <div id="modalMemberRating" style="color:#f39c12; font-size:16px;">
                            <i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i>
                        </div>
                        <span class="label label-success" style="display:inline-block; margin-top:8px; font-size:11px; padding:4px 8px;"><i class="fa fa-check-circle"></i> Verified Member</span>
                    </div>
                    <div class="col-sm-8">
                        <h3 id="modalMemberName" class="bold nomargin" style="color:#111; font-size:22px;"></h3>
                        <h5 id="modalMemberCompany" class="bold text-danger" style="margin:5px 0 12px 0; font-size:15px; color:#ca1212;"></h5>
                        
                        <p style="margin:4px 0; font-size:14px;"><i class="fa fa-map-marker text-danger fa-fw"></i> <span id="modalMemberLocation" class="text-muted"></span></p>
                        <p id="modalPhoneWrapper" style="margin:4px 0; font-size:14px;"><i class="fa fa-phone text-success fa-fw"></i> <a id="modalMemberPhone" href="" style="font-weight:600; color:#337ab7;"></a></p>
                        <p id="modalEmailWrapper" style="margin:4px 0; font-size:14px;"><i class="fa fa-envelope text-info fa-fw"></i> <a id="modalMemberEmail" href="" style="color:#337ab7;"></a></p>
                        
                        <div style="margin-top:15px; padding-top:12px; border-top:1px solid #eee;">
                            <h6 class="bold text-uppercase text-muted" style="letter-spacing:0.5px; margin-bottom:6px;">About / Specialties</h6>
                            <p id="modalMemberDesc" style="font-size:13px; line-height:1.5; color:#555; max-height:140px; overflow-y:auto;"></p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="background:#fafafa; border-top:1px solid #eee; padding:12px 24px;">
                <a id="modalCallBtn" href="" class="btn btn-success" style="font-weight:600;"><i class="fa fa-phone"></i> Call Now</a>
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
// Live Interactive Member Modal & AJAX Search Handlers
$(document).ready(function() {
    // 1. Open Member Details Modal
    $(document).on('click', '.view-member-modal-trigger', function(e) {
        e.preventDefault();
        var rawData = $(this).attr('data-member');
        if (!rawData) return;
        try {
            var m = JSON.parse(rawData);
            $('#modalMemberName').text(m.name || 'Artisan Specialist');
            $('#modalMemberCompany').text(m.company || '');
            $('#modalMemberLocation').text(m.location || 'India');
            $('#modalMemberDesc').text(m.description || 'Verified artisan boutique specialist.');
            $('#modalMemberImg').attr('src', m.image || 'https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png');
            
            if (m.phone) {
                $('#modalPhoneWrapper').show();
                $('#modalMemberPhone').text(m.phone).attr('href', 'tel:' + m.phone);
                $('#modalCallBtn').attr('href', 'tel:' + m.phone).show();
            } else {
                $('#modalPhoneWrapper').hide();
                $('#modalCallBtn').hide();
            }

            if (m.email) {
                $('#modalEmailWrapper').show();
                $('#modalMemberEmail').text(m.email).attr('href', 'mailto:' + m.email);
            } else {
                $('#modalEmailWrapper').hide();
            }

            $('#memberDetailModal').modal('show');
        } catch (err) {
            console.error('Error parsing member data:', err);
        }
    });

    // 2. Live AJAX Search Autosuggest
    var searchTimer;
    var $keywordInput = $('#keyword');
    var $dropdown = $('#liveSearchDropdown');

    $keywordInput.on('input', function() {
        var query = $(this).val().trim();
        clearTimeout(searchTimer);

        if (query.length < 2) {
            $dropdown.hide().empty();
            return;
        }

        searchTimer = setTimeout(function() {
            $.ajax({
                url: 'api-search.php',
                type: 'GET',
                data: { action: 'search', q: query },
                dataType: 'json',
                success: function(resp) {
                    if (resp.status === 'success' && resp.members && resp.members.length > 0) {
                        var html = '';
                        resp.members.forEach(function(m) {
                            var jsonStr = JSON.stringify(m).replace(/"/g, '&quot;');
                            html += '<div class="live-search-item view-member-modal-trigger" data-member="' + jsonStr + '" style="padding:8px 14px; cursor:pointer; display:flex; align-items:center; gap:10px; border-bottom:1px solid #f2f2f2; transition:background 0.15s;">' +
                                '<img src="' + m.image + '" style="width:36px; height:36px; border-radius:50%; object-fit:cover; flex-shrink:0;">' +
                                '<div style="flex-grow:1; overflow:hidden;">' +
                                    '<div style="font-weight:600; color:#222; font-size:13px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">' + m.name + ' <small class="text-danger">(' + m.company + ')</small></div>' +
                                    '<div style="font-size:11px; color:#888;"><i class="fa fa-map-marker"></i> ' + (m.location || 'India') + '</div>' +
                                '</div>' +
                                '<span class="badge" style="background:#900c3f; font-size:10px;">View</span>' +
                            '</div>';
                        });
                        $dropdown.html(html).show();
                    } else {
                        $dropdown.html('<div style="padding:12px; color:#888; font-size:12px; text-align:center;">No matching artisans found for "' + query + '"</div>').show();
                    }
                }
            });
        }, 250);
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('#heroLiveSearchForm').length) {
            $dropdown.hide();
        }
    });

    $(document).on('mouseenter', '.live-search-item', function() {
        $(this).css('background', '#fff4f4');
    }).on('mouseleave', '.live-search-item', function() {
        $(this).css('background', '#fff');
    });
});
</script>

<?php include_once __DIR__ . '/footer.php'; ?>
</body>
</html>