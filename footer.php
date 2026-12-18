<?php
$is_direct_access = (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? ''));
$footerBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
?>
<?php if ($is_direct_access): ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>StitchShe Footer</title>
  <style>
    body {
      margin: 0;
      padding: 0;
      background-color: #111827;
      font-family: 'Open Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      justify-content: flex-end;
    }
  </style>
<?php endif; ?>
  
  <!-- ==========================================================================
       CSS STYLES (Scoped under .stitchshe-footer)
       ========================================================================== -->
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700&display=swap');

    /* --------------------------------------------------------------------------
       FOOTER CORE STYLES (No Top Border)
       -------------------------------------------------------------------------- */
    .stitchshe-footer {
      background-color: #222222;
      color: #ffffff;
      font-family: 'Open Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      font-size: 12px;
      line-height: 1.5;
      width: 100%;
      box-sizing: border-box;
      position: relative;
      border-top: none;
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
    }

    .stitchshe-footer *,
    .stitchshe-footer *::before,
    .stitchshe-footer *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    /* 1024px reference container */
    .ssf-container {
      width: 100%;
      max-width: 1024px;
      margin: 0 auto;
      padding: 28px 53px 40px 53px;
      box-sizing: border-box;
    }

    /* Main 2-column flex layout: Left (450px) + Right (430px) */
    .ssf-grid {
      display: flex;
      justify-content: flex-start;
      align-items: flex-start;
      width: 100%;
    }

    /* Left Column: About & Social Icons */
    .ssf-about-col {
      width: 450px;
      flex: 0 0 450px;
      display: flex;
      flex-direction: column;
    }

    .ssf-heading {
      color: #ffffff;
      font-size: 14px;
      font-weight: 700;
      line-height: 1;
      margin-bottom: 12px;
      letter-spacing: 0.15px;
    }

    .ssf-about-text {
      color: #ffffff;
      font-size: 11.5px;
      font-weight: 400;
      line-height: 15px;
      max-width: 336px;
      margin-bottom: 30px;
      letter-spacing: 0.05px;
    }

    .ssf-social-list {
      display: flex;
      align-items: center;
      gap: 6px;
      list-style: none;
      padding: 0;
      margin: 0;
      height: 29px;
    }

    .ssf-social-item {
      display: inline-flex;
    }

    .ssf-social-link {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 26px;
      height: 26px;
      border-radius: 50%;
      text-decoration: none;
      transition: transform 0.18s ease, filter 0.18s ease, box-shadow 0.18s ease;
      flex-shrink: 0;
    }

    .ssf-social-link:hover {
      transform: translateY(-2px);
      filter: brightness(1.12);
      box-shadow: 0 3px 8px rgba(0, 0, 0, 0.4);
    }

    .ssf-social-link:active {
      transform: translateY(0);
    }

    .ssf-social-link svg {
      display: block;
    }

    /* Brand Colors */
    .ssf-social-link.ssf-email { background-color: #2AB27B; }
    .ssf-social-link.ssf-facebook { background-color: #3B5998; }
    .ssf-social-link.ssf-x { background-color: #000000; }
    .ssf-social-link.ssf-linkedin { background-color: #1784BB; }
    .ssf-social-link.ssf-youtube { background-color: #C8232C; }
    .ssf-social-link.ssf-instagram {
      background: radial-gradient(circle at 30% 107%, #fdf497 0%, #fdf497 5%, #fd5949 45%, #d6249f 60%, #285AEB 90%);
    }
    .ssf-social-link.ssf-whatsapp { background-color: #25D366; }
    .ssf-social-link.ssf-snapchat { background-color: #FFFC00; }

    /* Right Section: 3 Link Columns + Join Today Button */
    .ssf-right-section {
      width: 430px;
      flex: 0 0 430px;
      display: flex;
      flex-direction: column;
    }

    .ssf-links-grid {
      display: flex;
      width: 100%;
      margin-bottom: 27px;
    }

    .ssf-link-group:nth-child(1) { width: 150px; flex: 0 0 150px; }
    .ssf-link-group:nth-child(2) { width: 151px; flex: 0 0 151px; }
    .ssf-link-group:nth-child(3) { width: 129px; flex: 0 0 129px; }

    .ssf-link-list {
      list-style: none;
      display: flex;
      flex-direction: column;
      padding: 0;
      margin: 0;
    }

    .ssf-link {
      color: #ffffff;
      font-size: 12px;
      font-weight: 400;
      line-height: 17px;
      margin-bottom: 2px;
      text-decoration: none;
      transition: color 0.15s ease;
      display: inline-block;
      width: fit-content;
    }

    .ssf-link:hover {
      color: #e2e8f0;
      text-decoration: underline;
    }

    /* "Boutique & Tailorls – Join Today" Button */
    .ssf-btn-join {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 7px;
      width: 100%;
      height: 29px;
      background-color: #192A56;
      color: #ffffff;
      font-size: 12px;
      font-weight: 700;
      text-decoration: none;
      border-radius: 6px;
      border: none;
      cursor: pointer;
      letter-spacing: 0.15px;
      transition: background-color 0.2s ease, box-shadow 0.2s ease, transform 0.15s ease;
    }

    .ssf-btn-join:hover {
      background-color: #213770;
      box-shadow: 0 3px 10px rgba(25, 42, 86, 0.45);
    }

    .ssf-btn-join:active {
      transform: scale(0.99);
      background-color: #142246;
    }

    .ssf-btn-icon {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }

    /* Bottom Bar: Copyright & Legal Policies */
    .ssf-bottom-bar {
      margin-top: 28px;
      text-align: center;
      color: #ffffff;
      font-size: 11px;
      font-weight: 400;
      line-height: 1.4;
      letter-spacing: 0.1px;
    }

    .ssf-copyright-text {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      flex-wrap: wrap;
      gap: 6px;
    }

    .ssf-legal-link {
      color: #ffffff;
      text-decoration: none;
      transition: color 0.15s ease;
    }

    .ssf-legal-link:hover {
      text-decoration: underline;
      color: #e0e0e0;
    }

    /* Floating Widgets: Chat Bubble, Notification Badge & Scroll to Top */
    .ssf-floating-widgets {
      position: fixed;
      bottom: 0px;
      right: 15px;
      z-index: 99999;
      display: flex;
      flex-direction: column;
      align-items: flex-end;
      pointer-events: none;
    }

    .ssf-chat-container {
      display: flex;
      align-items: center;
      margin-bottom: 2px;
      pointer-events: auto;
    }

    .ssf-chat-pill {
      background-color: #ffffff;
      color: #111823;
      font-size: 12px;
      font-weight: 500;
      padding: 4px 10px;
      border-radius: 13px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.16);
      margin-right: 8px;
      display: flex;
      align-items: center;
      gap: 4px;
      cursor: pointer;
      user-select: none;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .ssf-chat-pill:hover {
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    }

    .ssf-chat-pill-wave {
      display: inline-block;
      transform-origin: 70% 70%;
      animation: ssfWave 2.5s infinite;
    }

    @keyframes ssfWave {
      0%, 60%, 100% { transform: rotate(0deg); }
      10%, 30% { transform: rotate(14deg); }
      20% { transform: rotate(-8deg); }
      40% { transform: rotate(-4deg); }
      50% { transform: rotate(10deg); }
    }

    .ssf-chat-btn {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background-color: #2A27DA;
      border: none;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      position: relative;
      box-shadow: 0 3px 12px rgba(42, 39, 218, 0.35);
      transition: transform 0.2s ease, background-color 0.2s ease;
    }

    .ssf-chat-btn:hover {
      transform: scale(1.05);
      background-color: #3835e0;
    }

    .ssf-chat-badge {
      position: absolute;
      top: -3px;
      right: -3px;
      width: 14px;
      height: 14px;
      background-color: #E50914;
      color: #ffffff;
      border-radius: 50%;
      font-size: 9px;
      font-weight: 700;
      display: flex;
      align-items: center;
      justify-content: center;
      line-height: 1;
    }

    .ssf-scroll-top-btn {
      width: 26px;
      height: 18px;
      background-color: #3D3D3D;
      border: none;
      border-radius: 3px 3px 0 0;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #9e9e9e;
      pointer-events: auto;
      transition: background-color 0.2s ease, color 0.2s ease;
      margin-right: 5px;
    }

    .ssf-scroll-top-btn:hover {
      background-color: #4a4a4a;
      color: #ffffff;
    }

    /* Mock Chat Dialog Window */
    .ssf-chat-dialog {
      display: none;
      position: fixed;
      bottom: 75px;
      right: 20px;
      width: 320px;
      background: #ffffff;
      border-radius: 12px;
      box-shadow: 0 8px 30px rgba(0, 0, 0, 0.25);
      overflow: hidden;
      z-index: 100000;
      flex-direction: column;
      animation: ssfSlideUp 0.25s ease forwards;
    }

    .ssf-chat-dialog.ssf-open { display: flex; }

    @keyframes ssfSlideUp {
      from { opacity: 0; transform: translateY(12px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .ssf-chat-header {
      background: #2A27DA;
      color: #ffffff;
      padding: 12px 16px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      font-size: 14px;
      font-weight: 600;
    }

    .ssf-chat-close-btn {
      background: transparent;
      border: none;
      color: #ffffff;
      font-size: 18px;
      cursor: pointer;
      line-height: 1;
    }

    .ssf-chat-body {
      padding: 16px;
      color: #333333;
      font-size: 13px;
      line-height: 1.45;
      max-height: 240px;
      overflow-y: auto;
    }

    .ssf-chat-msg {
      background: #f0f2f5;
      padding: 10px 14px;
      border-radius: 8px;
      margin-bottom: 8px;
      width: fit-content;
      max-width: 85%;
    }

    /* Responsive Queries */
    @media (max-width: 960px) {
      .ssf-container { padding: 28px 24px 36px 24px; }
      .ssf-grid { flex-direction: column; gap: 32px; }
      .ssf-about-col, .ssf-right-section { width: 100%; flex: none; }
      .ssf-about-text { max-width: 100%; margin-bottom: 20px; }
      .ssf-links-grid { justify-content: space-between; }
      .ssf-link-group:nth-child(1), .ssf-link-group:nth-child(2), .ssf-link-group:nth-child(3) { width: auto; flex: 1; }
      .ssf-btn-join { max-width: 100%; }
    }

    @media (max-width: 580px) {
      .ssf-container { padding: 24px 16px 32px 16px; }
      .ssf-links-grid { flex-wrap: wrap; gap: 20px; }
      .ssf-link-group:nth-child(1), .ssf-link-group:nth-child(2) { flex: 0 0 45%; }
      .ssf-link-group:nth-child(3) { flex: 0 0 100%; }
      .ssf-social-list { flex-wrap: wrap; height: auto; gap: 8px; }
      .ssf-btn-join { height: 36px; font-size: 13px; }
      .ssf-copyright-text { font-size: 11px; flex-direction: column; gap: 4px; }
      .ssf-chat-pill { display: none; }
    }
  </style>
<?php if ($is_direct_access): ?>
</head>
<body>
<?php endif; ?>

  <!-- ==========================================================================
       FOOTER HTML MARKUP
       ========================================================================== -->
  <footer class="stitchshe-footer" role="contentinfo">
    <div class="ssf-container">
      <div class="ssf-grid">
        
        <!-- Left: About & Social Badges -->
        <div class="ssf-about-col">
          <h3 class="ssf-heading">About</h3>
          <p class="ssf-about-text">
            Finding boutique &amp; tailorls is easy with StitchShe. Easily connect with boutique &amp; tailorls in your area. For boutique &amp; tailorls, our website is a powerful tool for attracting more customers.
          </p>
          <ul class="ssf-social-list" aria-label="Social media channels">
            <!-- 1. Email -->
            <li class="ssf-social-item">
              <a href="mailto:info@stitchshe.com" class="ssf-social-link ssf-email" aria-label="Email" title="Email">
                <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                  <path d="M22 6l-10 7L2 6"></path>
                </svg>
              </a>
            </li>
            <!-- 2. Facebook -->
            <li class="ssf-social-item">
              <a href="https://facebook.com" target="_blank" rel="noopener noreferrer" class="ssf-social-link ssf-facebook" aria-label="Facebook" title="Facebook">
                <svg viewBox="0 0 24 24" width="13" height="13" fill="#ffffff">
                  <path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z"></path>
                </svg>
              </a>
            </li>
            <!-- 3. X (Twitter) -->
            <li class="ssf-social-item">
              <a href="https://twitter.com" target="_blank" rel="noopener noreferrer" class="ssf-social-link ssf-x" aria-label="X" title="X (Twitter)">
                <svg viewBox="0 0 24 24" width="11" height="11" fill="#ffffff">
                  <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"></path>
                </svg>
              </a>
            </li>
            <!-- 4. LinkedIn -->
            <li class="ssf-social-item">
              <a href="https://linkedin.com" target="_blank" rel="noopener noreferrer" class="ssf-social-link ssf-linkedin" aria-label="LinkedIn" title="LinkedIn">
                <svg viewBox="0 0 24 24" width="12" height="12" fill="#ffffff">
                  <path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"></path>
                </svg>
              </a>
            </li>
            <!-- 5. YouTube -->
            <li class="ssf-social-item">
              <a href="https://youtube.com" target="_blank" rel="noopener noreferrer" class="ssf-social-link ssf-youtube" aria-label="YouTube" title="YouTube">
                <svg viewBox="0 0 24 24" width="13" height="13" fill="#ffffff">
                  <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"></path>
                </svg>
              </a>
            </li>
            <!-- 6. Instagram -->
            <li class="ssf-social-item">
              <a href="https://instagram.com" target="_blank" rel="noopener noreferrer" class="ssf-social-link ssf-instagram" aria-label="Instagram" title="Instagram">
                <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                  <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                  <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                </svg>
              </a>
            </li>
            <!-- 7. WhatsApp -->
            <li class="ssf-social-item">
              <a href="https://whatsapp.com" target="_blank" rel="noopener noreferrer" class="ssf-social-link ssf-whatsapp" aria-label="WhatsApp" title="WhatsApp">
                <svg viewBox="0 0 24 24" width="13" height="13" fill="#ffffff">
                  <path d="M17.472 14.382c-.301-.15-1.78-.879-2.056-.98-.276-.1-.477-.15-.678.15-.201.302-.779.98-.955 1.18-.176.202-.352.227-.653.076-.301-.15-1.272-.469-2.424-1.496-.895-.799-1.5-1.787-1.676-2.088-.176-.301-.019-.464.132-.614.136-.135.301-.352.452-.527.151-.176.201-.302.301-.503.101-.201.05-.377-.025-.527-.075-.151-.678-1.633-.929-2.235-.245-.587-.494-.508-.678-.517-.176-.009-.377-.01-.578-.01-.201 0-.527.075-.804.377-.276.302-1.055 1.03-1.055 2.511s1.08 2.913 1.231 3.114c.151.201 2.126 3.246 5.15 4.553.719.311 1.28.497 1.718.636.722.23 1.378.198 1.898.12.579-.087 1.78-.728 2.03-1.431.251-.703.251-1.306.176-1.431-.075-.126-.276-.201-.577-.352zm-5.467 7.618a10.02 10.02 0 0 1-5.116-1.393l-.367-.218-3.799.996 1.014-3.702-.239-.38a10.038 10.038 0 0 1-1.538-5.303c0-5.545 4.512-10.057 10.06-10.057 2.686 0 5.212 1.047 7.11 2.946a9.98 9.98 0 0 1 2.943 7.114c0 5.546-4.512 10.058-10.067 10.058zm8.528-18.586A11.966 11.966 0 0 0 12.005 0C5.385 0 .002 5.383 0 12.004c0 2.113.551 4.175 1.6 5.993L0 24l6.176-1.62a11.95 11.95 0 0 0 5.829 1.508h.005c6.621 0 12.005-5.384 12.005-12.005 0-3.208-1.25-6.223-3.512-8.487z"></path>
                </svg>
              </a>
            </li>
            <!-- 8. Snapchat -->
            <li class="ssf-social-item">
              <a href="https://snapchat.com" target="_blank" rel="noopener noreferrer" class="ssf-social-link ssf-snapchat" aria-label="Snapchat" title="Snapchat">
                <svg viewBox="0 0 24 24" width="13" height="13" fill="#ffffff">
                  <path d="M12.003 2c-3.15 0-5.542 2.378-5.542 5.578 0 .563.078 1.162.203 1.705-.487.112-.962.302-1.157.733-.216.478.03.953.308 1.341-.12.441-.303.968-.53 1.488-.363.834-.847 1.656-1.748 1.956-.376.126-.537.45-.448.74.156.505.748.815 1.52.887.413.039.882-.016 1.378-.145.228.397.568.736.993.993.81.489 1.834.623 2.802.441.748-.14 1.503-.497 2.221-.497.712 0 1.467.357 2.215.497.969.182 1.993.048 2.803-.441.425-.257.765-.596.993-.993.496.129.965.184 1.378.145.772-.072 1.364-.382 1.52-.887.089-.29-.072-.614-.448-.74-.901-.3-1.385-1.122-1.748-1.956-.227-.52-.41-1.047-.53-1.488.278-.388.524-.863.308-1.341-.195-.431-.67-.621-1.157-.733.125-.543.203-1.142.203-1.705 0-3.2-2.392-5.578-5.542-5.578z"></path>
                </svg>
              </a>
            </li>
          </ul>
        </div>

        <!-- Right: 3 Link Columns + Join Today Button -->
        <div class="ssf-right-section">
          <div class="ssf-links-grid">
            <div class="ssf-link-group">
              <h3 class="ssf-heading">Website</h3>
              <ul class="ssf-link-list">
                <li><a href="#how-it-works" class="ssf-link">How It Works</a></li>
                <li><a href="<?= htmlspecialchars($footerBase) ?>/contact-us.php" class="ssf-link">Contact Us</a></li>
              </ul>
            </div>
            <div class="ssf-link-group">
              <h3 class="ssf-heading">Search</h3>
              <ul class="ssf-link-list">
                <li><a href="#browse-directory" class="ssf-link">Browse Directory</a></li>
                <li><a href="#search-by-category" class="ssf-link">Search by Category</a></li>
              </ul>
            </div>
            <div class="ssf-link-group">
              <h3 class="ssf-heading">Support</h3>
              <ul class="ssf-link-list">
                <li><a href="#member-login" class="ssf-link">Member Login</a></li>
                <li><a href="#reset-password" class="ssf-link">Reset Password</a></li>
              </ul>
            </div>
          </div>

          <a href="#join-today" class="ssf-btn-join" id="ssfJoinBtn" role="button">
            <span class="ssf-btn-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="16"></line>
                <line x1="8" y1="12" x2="16" y2="12"></line>
              </svg>
            </span>
            <span>Boutique &amp; Tailorls – Join Today</span>
          </a>
        </div>
      </div>

      <!-- Bottom Bar -->
      <div class="ssf-bottom-bar">
        <p class="ssf-copyright-text">
          <span class="ssf-copyright-notice">&copy; <span id="ssfYear">2026</span> StitchShe All Rights Reserved</span>
          <a href="#terms-of-use" class="ssf-legal-link">Terms of Use</a>
          <a href="#privacy-policy" class="ssf-legal-link">Privacy Policy</a>
        </p>
      </div>
    </div>

    <!-- Floating Chat & Scroll Support -->
    <aside class="ssf-floating-widgets" aria-label="Customer support">
      <div class="ssf-chat-container">
        <div class="ssf-chat-pill" id="ssfChatPill" role="button" tabindex="0" aria-label="Chat with us">
          <span>Chat with us</span>
          <span class="ssf-chat-pill-wave" aria-hidden="true">&#x1F44B;</span>
        </div>
        <button type="button" class="ssf-chat-btn" id="ssfChatBtn" aria-label="Open chat" aria-expanded="false">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="#ffffff" aria-hidden="true">
            <path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"></path>
          </svg>
          <span class="ssf-chat-badge" aria-label="1 unread message">1</span>
        </button>
      </div>

      <button type="button" class="ssf-scroll-top-btn" id="ssfScrollTopBtn" aria-label="Scroll to top" title="Scroll to top">
        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="18 15 12 9 6 15"></polyline>
        </svg>
      </button>
    </aside>

    <!-- Interactive Mock Chat Modal -->
    <section class="ssf-chat-dialog" id="ssfChatDialog" role="dialog" aria-modal="true" aria-labelledby="ssfChatTitle" aria-hidden="true">
      <div class="ssf-chat-header">
        <span id="ssfChatTitle">StitchShe Support</span>
        <button type="button" class="ssf-chat-close-btn" id="ssfChatCloseBtn" aria-label="Close chat">&times;</button>
      </div>
      <div class="ssf-chat-body">
        <div class="ssf-chat-msg">
          Hello! &#x1F44B; Welcome to StitchShe. How can we help you find the best boutiques &amp; tailorls in your area?
        </div>
      </div>
    </section>
  </footer>

  <!-- ==========================================================================
       JAVASCRIPT (Self-contained vanilla JS)
       ========================================================================== -->
  <script>
    (function () {
      'use strict';

      var footer = document.querySelector('.stitchshe-footer');
      var chatBtn = document.getElementById('ssfChatBtn');
      var chatPill = document.getElementById('ssfChatPill');
      var chatDialog = document.getElementById('ssfChatDialog');
      var chatCloseBtn = document.getElementById('ssfChatCloseBtn');
      var scrollTopBtn = document.getElementById('ssfScrollTopBtn');
      var joinBtn = document.getElementById('ssfJoinBtn');

      function isChatOpen() {
        return chatDialog && chatDialog.classList.contains('ssf-open');
      }

      function openChat() {
        if (!chatDialog) return;
        chatDialog.classList.add('ssf-open');
        chatDialog.setAttribute('aria-hidden', 'false');
        if (chatBtn) chatBtn.setAttribute('aria-expanded', 'true');
        var badge = footer ? footer.querySelector('.ssf-chat-badge') : null;
        if (badge) badge.style.display = 'none';
      }

      function closeChat() {
        if (!chatDialog) return;
        chatDialog.classList.remove('ssf-open');
        chatDialog.setAttribute('aria-hidden', 'true');
        if (chatBtn) {
          chatBtn.setAttribute('aria-expanded', 'false');
          chatBtn.focus();
        }
      }

      function toggleChat() {
        if (isChatOpen()) closeChat();
        else openChat();
      }

      if (chatBtn) {
        chatBtn.addEventListener('click', function (e) {
          e.preventDefault();
          toggleChat();
        });
      }

      if (chatPill) {
        chatPill.addEventListener('click', function (e) {
          e.preventDefault();
          toggleChat();
        });
        chatPill.addEventListener('keydown', function (e) {
          if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            toggleChat();
          }
        });
      }

      if (chatCloseBtn) {
        chatCloseBtn.addEventListener('click', function (e) {
          e.preventDefault();
          closeChat();
        });
      }

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && isChatOpen()) closeChat();
      });

      document.addEventListener('click', function (e) {
        if (
          isChatOpen() &&
          chatDialog &&
          !chatDialog.contains(e.target) &&
          chatBtn &&
          !chatBtn.contains(e.target) &&
          chatPill &&
          !chatPill.contains(e.target)
        ) {
          closeChat();
        }
      });

      if (scrollTopBtn) {
        scrollTopBtn.addEventListener('click', function (e) {
          e.preventDefault();
          window.scrollTo({ top: 0, behavior: 'smooth' });
        });
      }

      if (joinBtn) {
        joinBtn.addEventListener('click', function () {
          console.log('StitchShe Join button clicked');
        });
      }
    })();
  </script>
<?php if ($is_direct_access): ?>
</body>
</html>
<?php endif; ?>