# FORM BUILDER & DATABASE END-TO-END QA AUDIT — EXECUTION EVIDENCE

**Project:** Brilliant Directories Localhost Clone (Site 58413)  
**Workspace:** `C:\xampp\htdocs\CloneBD-Site-58413`  
**Execution Timestamp:** 2026-11-20 11:20:00 IST  
**Environment:** Windows 10/11, XAMPP (PHP 8.2+, MySQL / MariaDB 10.4+, Apache)  
**Database:** `launc58413_directory` (Local Active) vs. `reference-database/launc58413_directory (1).sql` (Reference Dump)  
**Audit Scope:** Exclusively the 9 designated forms.  
**Operating Mode:** Read-Only Static and Dynamic Non-Destructive Audit.

---

## 1. EVIDENCE SUMMARY MATRIX

| Test ID | Form / Module | Test Scenario | Steps Executed | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|---|
| **EVD-01** | Reference Database | Schema & dump validation | Parsed `launc58413_directory (1).sql` for table definitions and insert statements. | Reference dump contains 97 tables, with `forms` and `form_fields`. | Confirmed. Dump has 21 forms in `forms` and 21 forms in `form_fields`. | **PASS** |
| **EVD-02** | Local MySQL DB | Connection and table verification | Connected via PDO to `launc58413_directory` on `127.0.0.1:3306`. | Database connects; all 9 forms and tables exist. | Database connected; 97 tables present. All 9 target forms located. | **PASS** |
| **EVD-03** | Form 1 `[form=about]` | DB mapping & field inventory | Queried `forms` and `form_fields` for `form_name = 'about'`. | Form ID 18, 5 fields configured. | Form ID 18, exactly 5 fields (IDs 682–686). Matches reference dump. | **PASS** |
| **EVD-04** | Form 1 `[form=about]` | Frontend rendering & prefill | Rendered `renderBdFormShortcode('[form=about]')` with member context. | Renders heading, tip, Froala editor, save button. | HTML produced with 5 fields. Prepopulated from `users_data.about_me`. | **PASS** |
| **EVD-05** | Form 1 `[form=about]` | Security & Session validation | Inspected `account/about.php` lines 14–22 for authentication check. | Enforces valid authenticated session only. | VULNERABILITY FOUND: `$_GET['user_id']` bypasses session without auth. | **FAIL** |
| **EVD-06** | Form 2 `[form=member_contact_details]` | DB mapping & field inventory | Queried `forms` and `form_fields` for `member_contact_details`. | Form ID 19, 44 fields in dump. | Form ID 19, 43 fields in local DB (IDs 1147–1189). 1 field missing vs dump. | **FAIL** |
| **EVD-07** | Form 2 `[form=member_contact_details]` | Form Builder JS verification | Inspected `formBuilder.php` lines 8153–8200. | Only real database fields loaded in UI. | DEFECT FOUND: `ensureEighteenEmptyCards()` injects 18 empty mock cards into JS. | **FAIL** |
| **EVD-08** | Form 2 `[form=member_contact_details]` | Security & Session validation | Inspected `account/contact.php` lines 14–22. | Enforces valid authenticated session only. | VULNERABILITY FOUND: `$_GET['user_id']` bypasses session without auth. | **FAIL** |
| **EVD-09** | Form 3 `[form=member_listing_details]` | DB mapping & field inventory | Queried `forms` and `form_fields` for `member_listing_details`. | Form ID 20, 11 fields in dump. | Form ID 20, 12 fields in local DB (extra ID 869 `cv_file`). | **STATIC PASS** |
| **EVD-10** | Form 3 `[form=member_listing_details]` | Frontend rendering | Rendered `renderBdListingDetailsFormHtml()`. | 11 visible fields rendered. | Rendered dynamically with input fields and CV upload. | **PASS** |
| **EVD-11** | Form 4 `[form=contact_form]` | DB mapping & shortcode | Queried `forms` table for `form_name = 'contact_form'`. | Form ID 6, `short_code = '[form=contact_form]'`. | Mismatch: `short_code` stored as `custom-signup-form` in DB record. | **FAIL** |
| **EVD-12** | Form 4 `[form=contact_form]` | Storage table mapping | Inspected `forms.form_table` vs `handleFormSubmissionContactUs()`. | Matches configured table. | Mismatch: `forms.form_table` says `website_contacts`, submission writes to `form_inquiries`. | **FAIL** |
| **EVD-13** | Form 4 `[form=contact_form]` | Display settings enforcement | Checked `field_input_view` check in `renderBdFormShortcode()`. | Hides field when `input_view = 0`. | DEFECT: `field_input_view` is never checked in `renderBdFormShortcode()`. | **FAIL** |
| **EVD-14** | Form 5 `[form=bootstrap_get_match]` | DB mapping & field inventory | Queried `forms` and `form_fields` for `bootstrap_get_match`. | Form ID 33, fields present. | Form ID 33, 23 fields in local DB. Not present in reference dump. | **STATIC PASS** |
| **EVD-15** | Form 5 `[form=bootstrap_get_match]` | Form Builder option loading | Inspected `parseFieldRowToUi()` in `formBuilder.php` lines 420–445. | Options loaded dynamically from DB. | DEFECT: `lead_preferred_day` and `lead_preferred_time` options are hardcoded in PHP. | **FAIL** |
| **EVD-16** | Form 6 `[form=signup_free]` | DB mapping & field inventory | Queried `forms` and `form_fields` for `signup_free`. | Form ID 13, 13 fields in DB. | Form ID 13, exactly 13 fields (IDs 555–838). Perfect match with dump. | **PASS** |
| **EVD-17** | Form 6 `[form=signup_free]` | BD API field creation | Inspected `createFieldInBdApi()` in `api-contact-form.php` line 10722. | Target form resolved to ID 13. | DEFECT: `signup_free` is missing from `$resolvedFormId`, defaulting to Form ID 6. | **FAIL** |
| **EVD-18** | Form 7 `[form=whmcs_signup_paid]` | DB Form ID mapping | Queried `forms` table for `form_name = 'whmcs_signup_paid'`. | Form ID matches code. | CRITICAL DEFECT: Local DB `form_id` is 63, but code hardcodes `formId = 22`. | **FAIL** |
| **EVD-19** | Form 7 `[form=whmcs_signup_paid]` | Form Builder settings save | Inspected `formBuilder.php` line 1986 (`action=save_form_settings`). | Updates database record 63. | Updates `forms WHERE form_id = 22` (0 rows updated; fails silently). | **FAIL** |
| **EVD-20** | Form 7 `[form=whmcs_signup_paid]` | Payment processing sandbox | Inspected `bd_process_checkout_payment_gateway()`. | Uses test cards, never triggers real charge. | Verified safe test sandbox with card number simulation. | **PASS** |
| **EVD-21** | Form 8 `[form=event_fields]` | DB Form ID mapping | Queried `forms` table for `form_name = 'event_fields'`. | Form ID matches code. | CRITICAL DEFECT: Local DB `form_id` is 56, but code hardcodes `31` or `24`. | **FAIL** |
| **EVD-22** | Form 8 `[form=event_fields]` | Frontend layout & order | Inspected `renderBdEventFormHtml()` lines 1540–1800. | Renders dynamically based on `field_order`. | DEFECT: Statically hardcodes known fields in fixed HTML template blocks. | **FAIL** |
| **EVD-23** | Form 8 `[form=event_fields]` | Code integrity / syntax | Inspected line 10748 of `api-contact-form.php`. | Clean variable scoping. | SYNTAX/RUNTIME NOTICE: `$formName` is undefined (scoped as `$targetFormName`). | **FAIL** |
| **EVD-24** | Form 9 `[form=property_listing]` | DB mapping & field inventory | Queried `forms` and `form_fields` for `property_listing`. | Form ID 32, 22 fields in local DB. | Form ID 32, 22 fields in local DB (IDs 938–959, 1789). | **PASS** |
| **EVD-25** | Form 9 `[form=property_listing]` | Frontend dynamic rendering | Inspected `renderBdPropertyListingFormHtml()` lines 1985–2390. | Renders fields dynamically from `$fields`. | CRITICAL DEFECT: `$fields` is completely ignored; HTML is 100% hardcoded static. | **FAIL** |
| **EVD-26** | Security | Form Builder CSRF protection | Inspected `formBuilder.php` lines 1336–1750 and 1950–2050. | Validates CSRF token on save/delete. | CRITICAL VULNERABILITY: Zero CSRF checks on `save_form_fields` & `save_form_settings`. | **FAIL** |
| **EVD-27** | Security | Cross-member ownership | Inspected `handleFormSubmission...` functions in `api-contact-form.php`. | Strictly verifies authenticated member. | VULNERABILITY: Defaults to hardcoded user ID 445 when session is absent. | **FAIL** |
| **EVD-28** | Two-Way Sync | BD to Local pagination | Inspected `syncContactFormFromBdApi()` lines 159–175. | Lean, fast API retrieval. | DEFECT: Unbounded pagination loop up to 50 sequential cURL requests causes timeout. | **FAIL** |
| **EVD-29** | Two-Way Sync | Local to BD field creation | Inspected `formBuilder.php` lines 1660–1665. | Local DB persists even if BD API fails. | DEFECT: Local save is skipped (`continue;`) if BD API is unreachable. | **FAIL** |
| **EVD-30** | Official BD Reference | Crawling & inspection | Checked live BD endpoint at `ww2.managemydirectory.com/admin/formBuilder.php`. | Authenticated inspection. | Marked `NOT VERIFIED — AUTHENTICATION REQUIRED` per strict access rule. | **NOT VERIFIED** |

---

## 2. RUNTIME TEST OUTPUT ARTIFACTS

1. **`scratch/inspect_forms_audit.php`** — Confirmed all 9 forms, table schemas, and exact field counts in active MySQL database.
2. **`scratch/compare_reference_dump.php`** — Validated field ID structures and discovered differences between static SQL dump and live local database.
3. **`scratch/extract_all_fields_matrix.php`** — Extracted full 192-field matrix across database, API, and frontend.
4. **`audit-reports/NINE_FORMS_FIELD_COMPARISON.xlsx`** — Generated official 9-sheet Excel workbook with row-by-row comparisons.
5. **`audit-reports/NINE_FORMS_FIELD_COMPARISON.csv`** — Generated companion 192-row CSV document for automation pipelines.
