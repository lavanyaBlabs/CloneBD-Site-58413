<?php
// pricing.php - StitchShe Atelier Plans & Membership Accreditations
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/config.php';
if (file_exists(__DIR__ . '/bd_template_helpers.php')) {
    require_once __DIR__ . '/bd_template_helpers.php';
}

$pdo = function_exists('getDbConnection') ? getDbConnection() : null;
$basePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
if (!defined('BASE_URL')) {
    define('BASE_URL', rtrim($basePath, '/') . '/');
}
if (!defined('RAZORPAY_KEY_ID')) {
    define('RAZORPAY_KEY_ID', 'rzp_test_stitchshe_demo');
}

if (!function_exists('e')) {
    function e($val): string {
        return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
    }
}

// User & Provider Context
$currentUser = $_SESSION['user_data'] ?? [];
$isProvider = !empty($_SESSION['member_logged_in']) || !empty($_SESSION['user_id']);
$userSubId = (int)($currentUser['subscription_id'] ?? 0);
$isProActive = ($userSubId === 2);
$currentProvider = $currentUser;

// Retrieve Custom Widget CSS from Database (widget_id 10) with local fallback
$widgetCss = '';
if ($pdo) {
    try {
        $stW = $pdo->prepare("SELECT widget_style FROM data_widgets WHERE widget_id = 10 LIMIT 1");
        $stW->execute();
        $widgetCss = (string)$stW->fetchColumn();
    } catch (\Throwable $e) {}
}
?>
<!DOCTYPE html>
<html lang="en-US" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=2.0, user-scalable=1">
    <title>Plans &amp; Membership - StitchShe</title>
    
    <!-- Bootstrap CSS & Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Inter:wght@400;500;600;700;800&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- Atelier Pricing Styles from Database Widget 10 -->
    <style>
        <?= $widgetCss ?>
    </style>
</head>
<body>

    <!-- Top Bar & Main Navigation Bar (Reusable Component) -->
    <?php
    $GLOBALS['is_getmatched_page'] = true;
    include __DIR__ . '/navbar.php';
    ?>

<div class="plans-page-wrapper">

    <!-- Top Subheader / Location Context Bar -->
    <div class="search-top-context-bar d-none d-md-block">
        <div class="container d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <span><i class="bi bi-geo-alt-fill text-danger me-1"></i> LOCATION: <strong>Chennai (T. Nagar)</strong></span>
                <span class="text-muted opacity-50">|</span>
                <span><i class="bi bi-shield-check text-success me-1"></i> Verified Master Tailors &amp; 7-Day Fit Guarantee</span>
            </div>

            <div class="d-flex align-items-center gap-3">
                <span><i class="bi bi-headset me-1 text-danger"></i> Bespoke Concierge: <strong>1800-SILAI-CARE</strong></span>
                <span class="text-muted opacity-50">|</span>
                <a href="<?= BASE_URL ?>checkout.php?plan=3" class="text-decoration-none fw-semibold">
                    <i class="bi bi-scissors me-1 text-danger"></i> LIST YOUR BOUTIQUE / JOIN AS TAILOR
                </a>
            </div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="container py-5">
        
        <!-- Page Hero Banner -->
        <div class="text-center mb-4">
            <div class="plans-hero-badge">
                <i class="bi bi-gem text-warning"></i> ZERO COMMISSION CRAFT MARKETPLACE
            </div>
            <h1 class="plans-hero-title">
                Grow Your Boutique &amp; Tailoring Atelier with StitchShe
            </h1>
            <p class="plans-hero-sub">
                A zero-commission, craft-first marketplace designed to spotlight independent women master tailors, kasavu craftswomen, and bridal studios across Chennai, Bengaluru, and beyond. Keep 100% of your stitching revenue.
            </p>

            <!-- 3 Hero Metrics -->
            <div class="plans-metrics-row">
                <div class="plans-metric-card">
                    <div class="plans-metric-label">LISTING EXPOSURE</div>
                    <div class="plans-metric-val">120+</div>
                    <div class="plans-metric-sub">Chennai &amp; Suburbs</div>
                </div>

                <div class="plans-metric-card">
                    <div class="plans-metric-label">COMMISSION TAKEN</div>
                    <div class="plans-metric-val">0%</div>
                    <div class="plans-metric-sub">Keep Every Rupee</div>
                </div>

                <div class="plans-metric-card">
                    <div class="plans-metric-label">LEAD VELOCITY</div>
                    <div class="plans-metric-val">&lt; 12h</div>
                    <div class="plans-metric-sub">To Direct WhatsApp Agre</div>
                </div>
            </div>
        </div>

        <!-- Billing Frequency Switcher -->
        <div class="billing-toggle-container">
            <div class="billing-toggle-capsule">
                <button type="button" class="btn-toggle-cycle active" id="btnMonthly" onclick="setBillingCycle('monthly')">
                    Billed Monthly
                </button>
                <button type="button" class="btn-toggle-cycle" id="btnAnnual" onclick="setBillingCycle('annual')">
                    Annual Membership <span class="save-badge-chip">SAVE 25%</span>
                </button>
            </div>
            <div class="billing-toggle-hint">
                <i class="bi bi-stars text-warning me-1"></i> Includes 2 Months Complimentary on Annual
            </div>
        </div>

        <!-- Two Plan Cards (Side-by-Side) -->
        <div class="row g-4 justify-content-center mb-5">
            
            <!-- Left Plan: Artisan Starter (Free) -->
            <div class="col-lg-5 col-md-6">
                <div class="plan-card-artisan">
                    <div class="plan-top-tag-row">
                        <span>INDIVIDUAL CRAFT</span>
                        <span>FREE FOREVER</span>
                    </div>

                    <h3 class="plan-title">Artisan Starter</h3>
                    <p class="plan-desc">
                        Essential online visibility for emerging self-employed tailors, home boutique owners, and repair seamstresses establishing local credibility.
                    </p>

                    <div class="plan-price-row">
                        <div>
                            <span class="plan-price-main">₹0</span>
                            <span class="plan-price-unit">/ forever (zero fees)</span>
                        </div>
                    </div>

                    <ul class="plan-feature-list">
                        <li class="plan-feature-item">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Standard directory profile listed in local neighborhood (T. Nagar, Anna Nagar, etc.)</span>
                        </li>
                        <li class="plan-feature-item">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Up to <strong>5 portfolio showcase items</strong> with fabric detail tags</span>
                        </li>
                        <li class="plan-feature-item">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Standard search placement (ranked below Guild Master Ateliers)</span>
                        </li>
                        <li class="plan-feature-item">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Basic profile view impressions &amp; click measurements</span>
                        </li>
                        <li class="plan-feature-item">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Standard algorithm ranking matched to Chennai searchers</span>
                        </li>
                        <li class="plan-feature-item">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>5% ESCROW FEE (covers doorstep measurement &amp; fabric transit insurance)</span>
                        </li>
                        <li class="plan-feature-item">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>WhatsApp click-to-chat button for direct terms</span>
                        </li>
                        <li class="plan-feature-item">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Standard client feedback reviews with verified badge placement</span>
                        </li>
                    </ul>

                    <div class="mt-auto">
                        <?php if ($isProvider): ?>
                            <a href="<?= BASE_URL ?>account/home.php" class="btn-plan-outline">
                                <?= $isProActive ? 'Downgrade to Starter' : 'Current Active Basic Tier' ?>
                            </a>
                        <?php else: ?>
                            <a href="<?= BASE_URL ?>checkout.php?plan=3" class="btn-plan-outline">
                                Get Started Free
                            </a>
                        <?php endif; ?>
                        <div class="plan-btn-subtext">
                            No credit card or payment authorization required • Free profile setup in 180s
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Plan: Guild Master Atelier (Featured Pro) -->
            <div class="col-lg-7 col-md-6">
                <div class="plan-card-guild">
                    <!-- Top Gold Ribbon -->
                    <div class="plan-top-ribbon">
                        <span><i class="bi bi-star-fill me-1"></i> RECOMMENDED FOR ESTABLISHED ATELIERS</span>
                        <span>UPGRADE &amp; SCALE FAST</span>
                    </div>

                    <div style="margin-top: 0.85rem;">
                        <h3 class="plan-title">
                            Guild Master Atelier <i class="bi bi-patch-check-fill text-warning"></i>
                        </h3>
                        <p class="plan-desc">
                            The flagship tier for established bespoke boutiques, high-output aari design workshops, and couture designers seeking dominant regional visibility.
                        </p>
                    </div>

                    <div class="plan-price-row">
                        <div>
                            <span class="plan-price-main" id="guildPriceText">₹1,499</span>
                            <span class="plan-price-unit" id="guildPeriodText">/ month, billed monthly</span>
                        </div>
                        <div class="plan-roi-badge">
                            FAST ROI GUARANTEE<br>
                            <span class="text-muted fw-normal" style="font-size:0.62rem;">Avg. 14-18 customer inquiries per month</span>
                        </div>
                    </div>

                    <!-- 6 Feature Highlight Micro Cards -->
                    <div class="guild-features-grid">
                        <div class="guild-feature-box">
                            <div class="guild-feature-head">
                                <i class="bi bi-patch-check-fill text-warning"></i> Master Verified Gold Badge
                            </div>
                            <p class="guild-feature-text">
                                Mobile check badge shown on profile and search cards. Boosts trust by 78%.
                            </p>
                        </div>

                        <div class="guild-feature-box">
                            <div class="guild-feature-head">
                                <i class="bi bi-infinity text-danger"></i> Unlimited HD &amp; Video Posts
                            </div>
                            <p class="guild-feature-text">
                                Full media gallery for bridal sarees, blouses, lehengas, and fittings.
                            </p>
                        </div>

                        <div class="guild-feature-box">
                            <div class="guild-feature-head">
                                <i class="bi bi-trophy-fill text-warning"></i> Top-Priority Search Ranking
                            </div>
                            <p class="guild-feature-text">
                                Placed at the top of category and neighborhood search pages.
                            </p>
                        </div>

                        <div class="guild-feature-box">
                            <div class="guild-feature-head">
                                <i class="bi bi-whatsapp text-success"></i> WhatsApp CRM &amp; Fast Dispatch
                            </div>
                            <p class="guild-feature-text">
                                Receive customer inquiries instantly via SMS and direct phone calls.
                            </p>
                        </div>

                        <div class="guild-feature-box">
                            <div class="guild-feature-head">
                                <i class="bi bi-calendar2-check-fill text-danger"></i> Doorstep Measurement Scheduler
                            </div>
                            <p class="guild-feature-text">
                                Integrated booking engine with 50% advance escrow lock.
                            </p>
                        </div>

                        <div class="guild-feature-box">
                            <div class="guild-feature-head">
                                <i class="bi bi-headset text-danger"></i> Dedicated Atelier Concierge
                            </div>
                            <p class="guild-feature-text">
                                Assigned growth manager for catalog optimization &amp; SEO runs.
                            </p>
                        </div>
                    </div>

                    <!-- Guarantee Strip -->
                    <div class="guild-guarantee-strip">
                        <i class="bi bi-lightning-charge-fill text-warning fs-6"></i>
                        <div>
                            <strong>Zero-Risk 14-Day Service Guarantee:</strong> Switch or cancel anytime with 100% refund. Direct bank / card billing.
                        </div>
                    </div>

                    <!-- Action Button -->
                    <div class="mt-auto">
                        <?php if ($isProvider): ?>
                            <?php if ($isProActive): ?>
                                <button type="button" class="btn-plan-pro-maroon" disabled style="opacity: 0.85;">
                                    <i class="bi bi-check-circle-fill"></i> Guild Master Pro Currently Active
                                </button>
                            <?php else: ?>
                                <button type="button" class="btn-plan-pro-maroon" onclick="launchGuildUpgrade()">
                                    <i class="bi bi-gem"></i> Simulate / Upgrade via Razorpay
                                </button>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="<?= BASE_URL ?>checkout.php?plan=2" class="btn-plan-pro-maroon">
                                <i class="bi bi-gem"></i> Simulate / Upgrade via Razorpay
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>

        <!-- Detailed Atelier Capability Matrix (Comparison Table) -->
        <div class="matrix-section">
            <div class="matrix-header-box">
                <div class="matrix-pretitle">SIDE-BY-SIDE COMPARISON</div>
                <h2 class="matrix-title">Detailed Atelier Capability Matrix</h2>
                <p class="matrix-sub">
                    Transparent feature breakdown between our neighborhood shop listing and premium master accreditation suite.
                </p>
            </div>

            <div class="capability-matrix-card">
                <div class="table-responsive">
                    <table class="matrix-table">
                        <thead>
                            <tr>
                                <th class="matrix-col-cap">CORE CAPABILITY</th>
                                <th class="matrix-col-starter">ARTISAN STARTER (₹0)</th>
                                <th class="matrix-col-guild">GUILD MASTER ATELIER</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Category 1 -->
                            <tr class="matrix-category-row">
                                <td colspan="3">1. PLACEMENT &amp; SEARCH VISIBILITY</td>
                            </tr>
                            <tr class="matrix-data-row">
                                <td class="matrix-col-cap">Regional Ranking</td>
                                <td class="matrix-col-starter">Standard neighborhood index</td>
                                <td class="matrix-col-guild">Pinned on Category &amp; Search Top</td>
                            </tr>
                            <tr class="matrix-data-row">
                                <td class="matrix-col-cap">Immediate Neighborhood</td>
                                <td class="matrix-col-starter">Standard radius matching</td>
                                <td class="matrix-col-guild">Instant higher radius (across entire Chennai)</td>
                            </tr>
                            <tr class="matrix-data-row">
                                <td class="matrix-col-cap">Category Badges &amp; Flags</td>
                                <td class="matrix-col-starter">Basic grey shop tag</td>
                                <td class="matrix-col-guild">Gold Master Emblem + "High Demand Atelier" flare</td>
                            </tr>

                            <!-- Category 2 -->
                            <tr class="matrix-category-row">
                                <td colspan="3">2. PORTFOLIO &amp; MEDIA SHOWCASE</td>
                            </tr>
                            <tr class="matrix-data-row">
                                <td class="matrix-col-cap">Image Upload Limit</td>
                                <td class="matrix-col-starter">5 catalog lookbook items</td>
                                <td class="matrix-col-guild">Unlimited high-definition art pieces</td>
                            </tr>
                            <tr class="matrix-data-row">
                                <td class="matrix-col-cap">Video &amp; Reel Demos</td>
                                <td class="matrix-col-starter">Not available</td>
                                <td class="matrix-col-guild">Supported (full HD lookbook &amp; finish video clips)</td>
                            </tr>
                            <tr class="matrix-data-row">
                                <td class="matrix-col-cap">Showcase Fabric Matching Options</td>
                                <td class="matrix-col-starter">Standard photo preview</td>
                                <td class="matrix-col-guild">Interactive fabric selector and swatch book</td>
                            </tr>

                            <!-- Category 3 -->
                            <tr class="matrix-category-row">
                                <td colspan="3">3. INQUIRIES &amp; LEAD EXPEDITION</td>
                            </tr>
                            <tr class="matrix-data-row">
                                <td class="matrix-col-cap">Lead Delivery Channel</td>
                                <td class="matrix-col-starter">Web inbox only (manual login required)</td>
                                <td class="matrix-col-guild">Instant WhatsApp dispatch + direct client SMS</td>
                            </tr>
                            <tr class="matrix-data-row">
                                <td class="matrix-col-cap">Client Phone / WhatsApp</td>
                                <td class="matrix-col-starter">Contact form summary</td>
                                <td class="matrix-col-guild">Immediate 1-touch click-to-call &amp; client route</td>
                            </tr>
                            <tr class="matrix-data-row">
                                <td class="matrix-col-cap">Doorstep Fitting Slot Booking</td>
                                <td class="matrix-col-starter">Manual arrangement</td>
                                <td class="matrix-col-guild">Integrated schedule with client booking calendar</td>
                            </tr>

                            <!-- Category 4 -->
                            <tr class="matrix-category-row">
                                <td colspan="3">4. TRUST, CREDENTIALS &amp; ESCROW</td>
                            </tr>
                            <tr class="matrix-data-row">
                                <td class="matrix-col-cap">Artisan Verification Level</td>
                                <td class="matrix-col-starter">Basic submission KYC</td>
                                <td class="matrix-col-guild">On-site master skill vetting + Gold Seal certificate</td>
                            </tr>
                            <tr class="matrix-data-row">
                                <td class="matrix-col-cap">Client Advance Escrow Release</td>
                                <td class="matrix-col-starter">Standard 5-day cycle</td>
                                <td class="matrix-col-guild">Fast-track 24-hour settlement upon home handoff</td>
                            </tr>

                            <!-- Category 5 -->
                            <tr class="matrix-category-row">
                                <td colspan="3">5. BUSINESS ANALYTICS &amp; TOOLS</td>
                            </tr>
                            <tr class="matrix-data-row">
                                <td class="matrix-col-cap">Analytics Suite</td>
                                <td class="matrix-col-starter">Basic impressions &amp; view counts</td>
                                <td class="matrix-col-guild">Full conversion funnel, source data &amp; exposition metrics</td>
                            </tr>
                            <tr class="matrix-data-row">
                                <td class="matrix-col-cap">External CRM Lead Sync</td>
                                <td class="matrix-col-starter">Not supported</td>
                                <td class="matrix-col-guild">Direct webhook &amp; API sync with Zoho / HubSpot</td>
                            </tr>

                            <!-- Category 6 -->
                            <tr class="matrix-category-row">
                                <td colspan="3">6. DEDICATED SUPPORT SLA</td>
                            </tr>
                            <tr class="matrix-data-row">
                                <td class="matrix-col-cap">Support Channel</td>
                                <td class="matrix-col-starter">Standard email queue (48h response)</td>
                                <td class="matrix-col-guild">Dedicated Senior Concierge Phone &amp; WhatsApp Desk</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Ethical Marketplace Pledge Banner (Maroon Card) -->
        <div class="ethical-pledge-banner">
            <div class="ethical-pledge-badge">
                <i class="bi bi-shield-shaded"></i> ETHICAL MARKETPLACE PLEDGE
            </div>
            <h2 class="ethical-pledge-title">
                Why We Don't Charge Commissions on Garment Alterations &amp; Bespoke Tailoring
            </h2>
            <p class="ethical-pledge-desc">
                Traditional marketplaces take between 15% and 30% of every custom blouse or saree order. In bespoke garment craft, materials are custom, fitting requires care, and master cutters should keep <strong>100% of their stitching fees</strong>. We operate purely on membership subscriptions—whatever revenue you generate is 100% yours straight to the boutique that crafted it.
            </p>
            <div class="ethical-pledge-chips">
                <div class="ethical-chip"><i class="bi bi-check2"></i> 100% Direct to Tailor Bank Account</div>
                <div class="ethical-chip"><i class="bi bi-check2"></i> Zero Hidden Commissions</div>
                <div class="ethical-chip"><i class="bi bi-check2"></i> Direct Escrow Settlement</div>
            </div>
        </div>

        <!-- FAQ 2x3 Grid -->
        <div class="plans-faq-section">
            <div class="matrix-header-box">
                <div class="matrix-pretitle">FREQUENTLY ASKED QUESTIONS</div>
                <h2 class="matrix-title">Everything You Need to Know</h2>
                <p class="matrix-sub">
                    Clear answers regarding membership upgrades, fit dispute verification, media upload limits, and cancellation terms.
                </p>
            </div>

            <div class="row g-4">
                <div class="col-md-6">
                    <div class="faq-card-item">
                        <h5 class="faq-card-question">
                            <i class="bi bi-question-circle-fill"></i> How does the Razorpay Test Payment simulation work?
                        </h5>
                        <p class="faq-card-answer">
                            Clicking the <strong>"Simulate / Upgrade via Razorpay"</strong> button connects to our production-gateway sandbox in Sandbox Mode. You can test your subscription setup without real currency deductions. Simulated test accounts immediately receive the Master Verified Pro status badge and priority search ranking.
                        </p>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="faq-card-item">
                        <h5 class="faq-card-question">
                            <i class="bi bi-question-circle-fill"></i> Can I switch between monthly and annual plans later?
                        </h5>
                        <p class="faq-card-answer">
                            Yes. You can switch plans at any time in your Boutique Settings console. If you upgrade from monthly to annual, any remaining days on your current billing cycle are credited as a prorated discount on your new tenure.
                        </p>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="faq-card-item">
                        <h5 class="faq-card-question">
                            <i class="bi bi-question-circle-fill"></i> What happens if I decide to cancel my membership?
                        </h5>
                        <p class="faq-card-answer">
                            There are no lock-in contracts or exit penalties. If you cancel, premium features will remain active until the end of your billing cycle, and your boutique will gracefully revert to the non-fee <strong>Artisan Starter</strong> tier without data loss.
                        </p>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="faq-card-item">
                        <h5 class="faq-card-question">
                            <i class="bi bi-question-circle-fill"></i> How are WhatsApp leads certified to prevent spam?
                        </h5>
                        <p class="faq-card-answer">
                            Every client booking requires phone OTP verification and explicit specific garment selection (e.g. blouse lining type, sleeve cut, saree material confirmation), shielding you from unqualified or fake requests.
                        </p>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="faq-card-item">
                        <h5 class="faq-card-question">
                            <i class="bi bi-question-circle-fill"></i> Do clients pay me directly or through StitchShe?
                        </h5>
                        <p class="faq-card-answer">
                            For walk-ins, clients pay directly via cash or their own UPI. For online bookings, clients pay a secure 50% advance escrow via StitchShe, which is released directly into your verified bank account within 24 hours of fabric handoff.
                        </p>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="faq-card-item">
                        <h5 class="faq-card-question">
                            <i class="bi bi-question-circle-fill"></i> What criteria is required for the Master Verified Gold Seal?
                        </h5>
                        <p class="faq-card-answer">
                            Our atelier support team verifies physical workshop existence in Chennai, examines minimum 3 years of bespoke blouse or lehenga experience, master pattern cut accuracy, and customer satisfaction SLA scores.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- The Sartorial Gazette Newsletter Card -->
        <div class="sartorial-gazette-card mt-5">
            <div>
                <div class="gazette-sub-label">THE SARTORIAL GAZETTE</div>
                <h3 class="gazette-headline">Curated Artisan Editions &amp; Fast Fitting Previews</h3>
                <p class="gazette-description">
                    Receive monthly dossiers detailing certified master tailors in Chennai, doorstep measurement slots, and transparent bespoke rates.
                </p>
            </div>

            <form class="gazette-newsletter-form" onsubmit="handleGazetteSubscribe(event)">
                <input type="email" class="gazette-email-input" placeholder="Enter your personal email" required>
                <button type="submit" class="btn-join-circle">Join Circle</button>
            </form>
        </div>

    </div>
</div>

<!-- Razorpay Official Checkout SDK -->
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
let currentCycle = 'monthly';
const monthlyPrice = 1499;
const annualMonthlyEquivalent = 1124; // 25% discount (billed ₹13,490/yr)

function setBillingCycle(cycle) {
    currentCycle = cycle;
    const btnM = document.getElementById('btnMonthly');
    const btnA = document.getElementById('btnAnnual');
    const priceEl = document.getElementById('guildPriceText');
    const periodEl = document.getElementById('guildPeriodText');

    if (cycle === 'monthly') {
        btnM.classList.add('active');
        btnA.classList.remove('active');
        priceEl.innerText = '₹' + monthlyPrice.toLocaleString();
        periodEl.innerText = '/ month, billed monthly';
    } else {
        btnA.classList.add('active');
        btnM.classList.remove('active');
        priceEl.innerText = '₹' + annualMonthlyEquivalent.toLocaleString();
        periodEl.innerText = '/ month (₹13,490 billed annually)';
    }
}

function launchGuildUpgrade() {
    <?php if ($isProvider): ?>
        const upgradeAmount = (currentCycle === 'monthly') ? 1499.00 : 13490.00;
        const keyId = '<?= RAZORPAY_KEY_ID ?>';
        
        const options = {
            "key": keyId,
            "amount": Math.round(upgradeAmount * 100),
            "currency": "INR",
            "name": "StitchShe Fast Marketplace",
            "description": "Guild Master Atelier Accreditation - " + (currentCycle.toUpperCase()),
            "image": "https://images.unsplash.com/photo-1610030469983-98e550d6193c?auto=format&fit=crop&w=200&q=80",
            "prefill": {
                "name": "<?= e($currentProvider['shop_name'] ?? ($currentUser['first_name'] ?? 'Boutique Master')) ?>",
                "email": "<?= e($currentUser['email'] ?? 'master@tailor.in') ?>",
                "contact": "<?= e($currentUser['phone'] ?? '+91 98401 23890') ?>"
            },
            "theme": {
                "color": "#691D2F"
            },
            "handler": function (response){
                syncMembershipUpgrade(response.razorpay_payment_id, response.razorpay_order_id, response.razorpay_signature, upgradeAmount);
            }
        };

        try {
            if (typeof Razorpay !== 'undefined') {
                const rzp = new Razorpay(options);
                rzp.open();
            } else {
                syncMembershipUpgrade('pay_mock_' + Math.random().toString(36).substring(2, 10), '', '', upgradeAmount);
            }
        } catch(e) {
            syncMembershipUpgrade('pay_mock_' + Math.random().toString(36).substring(2, 10), '', '', upgradeAmount);
        }
    <?php else: ?>
        window.location.href = '<?= BASE_URL ?>checkout.php?plan=2';
    <?php endif; ?>
}

function syncMembershipUpgrade(payId, orderId, sig, amount) {
    const formData = new URLSearchParams();
    formData.append('payment_type', 'membership');
    formData.append('plan_id', 2);
    formData.append('amount', amount);
    formData.append('razorpay_payment_id', payId || 'pay_pro_test');
    formData.append('razorpay_order_id', orderId || '');
    formData.append('razorpay_signature', sig || '');

    fetch('<?= BASE_URL ?>account/upgrade.php?plan_id=2&action=process_upgrade', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData.toString()
    })
    .then(res => {
        window.location.href = '<?= BASE_URL ?>account/upgrade.php?plan_id=2';
    })
    .catch(err => {
        console.error('Upgrade sync:', err);
        window.location.href = '<?= BASE_URL ?>account/upgrade.php?plan_id=2';
    });
}

function handleGazetteSubscribe(e) {
    e.preventDefault();
    alert('Welcome to The Sartorial Gazette! You have joined the Chennai bespoke artisan circle.');
    e.target.reset();
}
</script>

<?php
if (file_exists(__DIR__ . '/footer.php')) {
    require_once __DIR__ . '/footer.php';
}
?>
</body>
</html>
