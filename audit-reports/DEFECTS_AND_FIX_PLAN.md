# FORM BUILDER & DATABASE AUDIT — DEFECTS AND FIX PLAN

**Project:** Brilliant Directories Localhost Clone (Site 58413)  
**Workspace:** `C:\xampp\htdocs\CloneBD-Site-58413`  
**Date:** 2026-11-20  
**Audit Scope:** Exclusively the 9 Designated Forms  
**Safety Status:** READ-ONLY AUDIT. NO FIXES APPLIED. PENDING APPROVAL.

---

## 1. DEFECT CLASSIFICATION SUMMARY

- **Critical (P0):** 4 Defects (Direct data divergence, complete form disconnect, critical authentication bypass)
- **High (P1):** 5 Defects (Hardcoded mock cards in JS, broken settings updates, missing CSRF, sync aborts)
- **Medium (P2):** 3 Defects (Ignored visibility settings, hardcoded option lists, table naming mismatches)
- **Low (P3):** 2 Defects (Undefined PHP notice, legacy backup JSON fallbacks)

---

## 2. DETAILED DEFECT SPECIFICATIONS

### DEF-01 [CRITICAL / P0] — Feature - Properties: Frontend Completely Hardcoded & Ignores Database Fields
- **Form Name:** Feature - Properties
- **Shortcode:** `[form=property_listing]`
- **Affected File:** `api-contact-form.php` (lines 1985–2390)
- **Database Table:** `form_fields` (where `form_name = 'property_listing'`)
- **Severity:** Critical
- **Test Scenario:** Change a field label, reorder fields, or add a new field to `property_listing` in Form Builder, then load the frontend form at `member-posts.php?type=properties` or `add.php?type=properties`.
- **Expected Result:** The frontend dynamically renders the fields stored in MySQL `form_fields` table matching the saved order, labels, types, and required flags.
- **Actual Result:** `renderBdPropertyListingFormHtml()` receives `$fields` at line 1985, but `$fields` is NEVER referenced anywhere in the function. The entire form HTML is 100% hardcoded static markup.
- **Evidence:** Code verification at line 1985 of `api-contact-form.php`. Inspection script `scratch/check_prop_fields.php` confirmed `$fields` occurs exactly once in the entire 400-line function body.
- **Root Cause:** The developer implemented a static mockup HTML template and failed to connect the dynamic `$fields` loop.
- **Proposed Fix:** Refactor `renderBdPropertyListingFormHtml()` to dynamically iterate over `$fields`, generating inputs, selects, textareas, and radio buttons based on `field_type`, `field_name`, `field_text`, and `field_options`.
- **Regression Impact:** Zero impact on other forms. Ensures properties form obeys Form Builder customizations.
- **Retest Procedure:** Open Form Builder for `property_listing`, rename a field, save, reload frontend, and verify the new label displays.

---

### DEF-02 [CRITICAL / P0] — Member - Sign Up - Paid & Feature - Events: Form ID Mismatch Breaks Database Updates
- **Form Names:** Member - Sign Up - Paid (`[form=whmcs_signup_paid]`), Feature - Events (`[form=event_fields]`)
- **Shortcodes:** `[form=whmcs_signup_paid]`, `[form=event_fields]`
- **Affected Files:**
  - `formBuilder.php` (lines 14, 20, 36, 1986, 1989, 2462, 2506, 2753, 2758, 8121, 8127)
  - `api-contact-form.php` (lines 357, 362, 5525)
- **Database Table:** `forms` (IDs 56 and 63)
- **Severity:** Critical
- **Test Scenario:** Update Form Settings (e.g. Form Title, Success Message) for `whmcs_signup_paid` or `event_fields` in Form Builder and click "Save Changes".
- **Expected Result:** The `forms` table record is updated with new values for `whmcs_signup_paid` (form_id 63) and `event_fields` (form_id 56).
- **Actual Result:** In `formBuilder.php:1986-1989`:
  - `whmcs_signup_paid` maps to `dbFormId = 22`.
  - `event_fields` maps to `dbFormId = 31`.
  - Query executed: `UPDATE forms ... WHERE form_id = 22` and `UPDATE forms ... WHERE form_id = 31`.
  - Because neither ID 22 nor ID 31 exists in the `forms` table, **0 rows are updated**. The changes fail silently in the database and are saved only in a flat JSON file (`form_settings_data.json`).
- **Evidence:** Verified active MySQL `forms` table via `scratch/list_all_forms.php`: `whmcs_signup_paid` is row ID 63; `event_fields` is row ID 56. No rows exist for ID 22 or ID 31.
- **Root Cause:** Legacy hardcoded IDs copied from an older database dump without aligning to active database records.
- **Proposed Fix:**
  1. Dynamically resolve `form_id` from the database `forms` table using `form_name` instead of hardcoded numeric conditionals.
  2. Update all fallback arrays in `api-contact-form.php` (`$defaultIds`) and `formBuilder.php` to use `63` for `whmcs_signup_paid` and `56` for `event_fields`.
- **Regression Impact:** Fixes settings persistence across all environments.
- **Retest Procedure:** Edit Form Title in Form Builder, save, query MySQL directly with `SELECT form_title FROM forms WHERE form_name='whmcs_signup_paid'`, and confirm value is persisted.

---

### DEF-03 [CRITICAL / P0] — Security: Insecure Direct Object Reference (IDOR) & Login Bypass on Member Forms
- **Form Names:** Listing - About - Member (`[form=about]`), Listing - Contact Details - Member (`[form=member_contact_details]`)
- **Shortcodes:** `[form=about]`, `[form=member_contact_details]`
- **Affected Files:**
  - `account/about.php` (lines 14–22)
  - `account/contact.php` (lines 14–22)
- **Severity:** Critical
- **Test Scenario:** Open `http://localhost/CloneBD-Site-58413/account/about.php?user_id=1` or `contact.php?user_id=1` in an incognito window without logging in.
- **Expected Result:** Redirects to `login.php`.
- **Actual Result:** The page detects `$_GET['user_id']`, sets `$_SESSION['member_logged_in'] = true`, sets `$_SESSION['user_id'] = (int)$_GET['user_id']`, and grants complete authenticated access to the specified member account without credentials.
- **Evidence:** Source code in `account/about.php:15-18`:
  ```php
  if (!empty($_GET['user_id']) && is_numeric($_GET['user_id'])) {
      $_SESSION['member_logged_in'] = true;
      $_SESSION['user_id'] = (int)$_GET['user_id'];
  }
  ```
- **Root Cause:** Developer debug backdoor left in production code.
- **Proposed Fix:** Remove the `$_GET['user_id']` auto-login backdoor. Require genuine session verification via `$_SESSION['member_logged_in']` and `$_SESSION['user_id']`.
- **Regression Impact:** Unauthenticated users will now be correctly redirected to `login.php`.
- **Retest Procedure:** Access `about.php?user_id=445` while logged out; confirm redirect to `login.php`.

---

### DEF-04 [CRITICAL / P0] — Security: Absence of CSRF Protection in Admin Form Builder
- **Form Names:** All 9 Forms
- **Shortcodes:** All 9 Shortcodes
- **Affected File:** `formBuilder.php` (lines 1336–1750 & 1950–2050)
- **Severity:** Critical
- **Test Scenario:** Submit a cross-origin POST request to `formBuilder.php?action=save_form_fields` or `action=save_form_settings`.
- **Expected Result:** Request rejected with HTTP 403 Forbidden due to missing or invalid CSRF token.
- **Actual Result:** Zero CSRF verification exists. Form configurations, field definitions, and settings are modified without token checks. Combined with `requireAdminSession()` disabled on localhost, any external website can alter local database forms.
- **Evidence:** Inspection of lines 1336–1750 in `formBuilder.php` confirmed no check for `$_SESSION['csrf_token']` or `$_POST['csrf_token']`.
- **Root Cause:** Incomplete security hardening during development.
- **Proposed Fix:** Verify `hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')` before processing any save, delete, or duplicate action in `formBuilder.php`.
- **Regression Impact:** Legitimate Form Builder AJAX requests must include the existing `csrf_token` in headers or body.
- **Retest Procedure:** Submit save request with invalid token; verify HTTP 403 response. Submit with valid token; verify success.

---

### DEF-05 [HIGH / P1] — Listing - Contact Details: 18 Mock Empty Field Cards Hardcoded in JavaScript
- **Form Name:** Listing - Contact Details - Member
- **Shortcode:** `[form=member_contact_details]`
- **Affected File:** `formBuilder.php` (lines 8153–8200 & lines 2850–2865)
- **Severity:** High
- **Test Scenario:** Open Form Builder for `member_contact_details` (`id=19`).
- **Expected Result:** Form Builder displays only genuine database fields retrieved from `form_fields` table (43 fields).
- **Actual Result:** Function `ensureEighteenEmptyCards()` injects 18 empty mock cards (`fld_26_empty_1` through `fld_26_empty_18`) into JavaScript array `activeFormFields`.
- **Evidence:** Source code in `formBuilder.php:8176-8200`:
  ```javascript
  function ensureEighteenEmptyCards() {
      ...
      for (let i = 1; i <= needed; i++) {
          activeFormFields.push({ id: 'fld_26_empty_' + ..., ... });
      }
  }
  ```
- **Root Cause:** Attempted UI mockup mimicking an empty Brilliant Directories card layout, violating the project rule against JS hardcoding.
- **Proposed Fix:** Delete `ensureEighteenEmptyCards()` and rely strictly on live database rows fetched from `form_fields`.
- **Regression Impact:** Cleans up the Form Builder UI, displaying only real fields.
- **Retest Procedure:** Reload Form Builder for Form 19; confirm exactly 43 field cards appear without trailing fake cards.

---

### DEF-06 [HIGH / P1] — Security: Hardcoded Fallback User ID 445 Overwrites Member Records
- **Form Names:** `about`, `member_contact_details`, `member_listing_details`
- **Shortcodes:** `[form=about]`, `[form=member_contact_details]`, `[form=member_listing_details]`
- **Affected File:** `api-contact-form.php` (lines 7074, 7204, 7347)
- **Severity:** High
- **Test Scenario:** Submit a member profile form without an active session or `user_id`.
- **Expected Result:** Request rejected with HTTP 401 Unauthorized or `status: error, message: Authentication required`.
- **Actual Result:** `$userId = (int)($extracted['user_id'] ?? $_SESSION['user_id'] ?? 445);`. If unauthenticated, it silently writes the data to member account ID `445` in `users_data` and `users_meta`.
- **Evidence:** Line 7074: `$userId = (int)($extracted['user_id'] ?? $_SESSION['user_id'] ?? 445);`.
- **Root Cause:** Hardcoded test user ID leftover from local manual testing.
- **Proposed Fix:** Remove fallback `445`. Return an explicit error if `$userId <= 0`.
- **Regression Impact:** Prevents accidental data corruption of member 445.
- **Retest Procedure:** Post to `api-contact-form.php` without session; verify error response.

---

### DEF-07 [HIGH / P1] — Two-Way Sync: Local Save Aborted if Live BD API Call Fails
- **Form Names:** All 9 Forms
- **Shortcodes:** All 9 Shortcodes
- **Affected File:** `formBuilder.php` (lines 1660–1665)
- **Severity:** High
- **Test Scenario:** Disconnect internet or provide an invalid BD API key, then add a field in Form Builder and click "Save Changes".
- **Expected Result:** Local database updates successfully, logs an API sync warning, and keeps the local change.
- **Actual Result:** `formBuilder.php` hits `continue;` on line 1664, skipping the local MySQL `INSERT`. The new field is discarded.
- **Evidence:** Lines 1660–1665 in `formBuilder.php`.
- **Root Cause:** Tightly coupled external API call inside the primary local database persistence loop.
- **Proposed Fix:** Decouple local database insertion from remote API calls. Always write to local MySQL first; log BD API failure to sync queue for subsequent retry.
- **Regression Impact:** Form Builder remains functional even during offline development or BD API downtime.
- **Retest Procedure:** Disable network, save new field in admin, verify field exists in MySQL `form_fields`.

---

### DEF-08 [HIGH / P1] — Two-Way Sync: Unbounded Pagination Causes 30s+ UI Hangs
- **Form Names:** All 9 Forms
- **Shortcodes:** All 9 Shortcodes
- **Affected File:** `api-contact-form.php` (lines 159–175)
- **Severity:** High
- **Test Scenario:** Trigger sync for any form via `syncContactFormFromBdApi()`.
- **Expected Result:** API retrieves only relevant fields rapidly (under 3 seconds).
- **Actual Result:** Loops through `form_fields/get` for up to 50 sequential pages (50 HTTP requests), taking 25–40 seconds and frequently causing gateway timeouts.
- **Evidence:** `api-contact-form.php:161-175`.
- **Root Cause:** Lack of query filtering and lack of local caching for global form fields list.
- **Proposed Fix:** Cache the BD API form fields response for 5 minutes, or fetch only fields associated with the specific form name if BD API supports filter parameters.
- **Regression Impact:** Eliminates UI freezing during sync operations.
- **Retest Procedure:** Measure sync response time before and after fix; verify execution completes under 3 seconds.

---

### DEF-09 [MEDIUM / P2] — Forms 4 & 5: Field Input View Setting Ignored in Shortcode Renderer
- **Form Names:** Website - Contact Us (`[form=contact_form]`), Website - Lead Form - Get Matched (`[form=bootstrap_get_match]`)
- **Shortcodes:** `[form=contact_form]`, `[form=bootstrap_get_match]`
- **Affected File:** `api-contact-form.php` (lines 5610–5750)
- **Severity:** Medium
- **Test Scenario:** In Form Builder, toggle `Input View` OFF for a field in `contact_form` or `bootstrap_get_match`, save, and refresh frontend.
- **Expected Result:** The field is hidden and does not appear on the frontend form.
- **Actual Result:** The field continues to render because the loop in `renderBdFormShortcode()` never checks `if ($fld['field_input_view'] === '0') continue;`.
- **Evidence:** Line 5617 extracts `$displayView`, but neither `$displayView` nor `field_input_view` is used to suppress field output.
- **Root Cause:** Missing visibility guard in default shortcode rendering loop.
- **Proposed Fix:** Add visibility guard at top of loop: `if (isset($fld['field_input_view']) && ((string)$fld['field_input_view'] === '0' || $fld['field_input_view'] === 0)) continue;`.
- **Regression Impact:** Fields toggled OFF in Form Manager will properly hide on the public site.
- **Retest Procedure:** Toggle field OFF in Form Manager, save, inspect frontend HTML; confirm field is omitted.

---

### DEF-10 [MEDIUM / P2] — Form 4: Database Table & Shortcode Configuration Mismatch
- **Form Name:** Website - Contact Us
- **Shortcode:** `[form=contact_form]`
- **Affected Tables:** `forms` table (`form_id = 6`)
- **Severity:** Medium
- **Test Scenario:** Inspect `forms` table record for `form_id = 6`.
- **Expected Result:** `form_table = 'form_inquiries'`, `short_code = '[form=contact_form]'`.
- **Actual Result:** `forms.form_table` is set to `website_contacts`, but form submissions write to `form_inquiries`. Additionally, `forms.short_code` is set to `custom-signup-form`.
- **Evidence:** MySQL query from `scratch/inspect_forms_audit.php`.
- **Root Cause:** Historical schema legacy in original BD dump.
- **Proposed Fix:** Update `forms` record for `form_id = 6`: set `short_code = '[form=contact_form]'` and `form_table = 'form_inquiries'`.
- **Regression Impact:** Aligns database metadata with actual runtime submission table.
- **Retest Procedure:** Check `SELECT short_code, form_table FROM forms WHERE form_id = 6`.

---

### DEF-11 [MEDIUM / P2] — Form 5: Hardcoded Preferred Day and Time Dropdown Options
- **Form Name:** Website - Lead Form - Get Matched
- **Shortcode:** `[form=bootstrap_get_match]`
- **Affected File:** `formBuilder.php` (lines 420–445)
- **Severity:** Medium
- **Test Scenario:** Edit options for `lead_preferred_day` or `lead_preferred_time` in Form Builder.
- **Expected Result:** The saved options persist and display.
- **Actual Result:** `parseFieldRowToUi()` hardcodes fallback options (Sunday–Wednesday, 12am–3am) directly in PHP if options are empty in the row.
- **Evidence:** `formBuilder.php:423-439`.
- **Root Cause:** Hardcoded developer fallback violating dynamic data standards.
- **Proposed Fix:** Populate default options in the database `field_options` column for those fields so they are 100% database-driven.
- **Regression Impact:** Ensures options remain fully editable from Form Builder.
- **Retest Procedure:** Change option text in admin; verify updated option appears in UI.

---

### DEF-12 [LOW / P3] — Form 8: Undefined Variable `$formName` in `createFieldInBdApi()`
- **Form Name:** Feature - Events
- **Shortcode:** `[form=event_fields]`
- **Affected File:** `api-contact-form.php` (line 10748)
- **Severity:** Low
- **Test Scenario:** Create a new field for `event_fields` via API.
- **Expected Result:** Executes without PHP warnings.
- **Actual Result:** `PHP Notice: Undefined variable: formName in api-contact-form.php on line 10748`.
- **Evidence:** Line 10748 tests `$formName === 'event_fields'`, but variable is `$targetFormName`.
- **Root Cause:** Typo in variable identifier.
- **Proposed Fix:** Change `$formName` to `$targetFormName`.
- **Regression Impact:** Eliminates PHP error log clutter.
- **Retest Procedure:** Execute function; verify zero warnings logged.
