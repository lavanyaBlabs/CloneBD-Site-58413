<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
// StitchShe Administration - Form Manager (Brilliant Directories)
require_once __DIR__ . '/config.php';
requireAdminSession();
require_once __DIR__ . '/api-contact-form.php';

// Database Connection Helper
if (!function_exists('getFormBuilderDbConn')) {
    function getFormBuilderDbConn(): ?mysqli {
        static $cachedConn = null;
        if ($cachedConn !== null && $cachedConn instanceof mysqli && @$cachedConn->ping()) {
            return $cachedConn;
        }

        mysqli_report(MYSQLI_REPORT_OFF);
        $hosts = ['127.0.0.1', 'localhost'];
        $passwords = ['', 'root'];
        $port = defined('DB_PORT') ? (int)DB_PORT : 3306;
        $db = defined('DB_NAME') ? DB_NAME : 'launc58413_directory';
        $user = defined('DB_USER') ? DB_USER : 'root';

        foreach ($hosts as $h) {
            foreach ($passwords as $p) {
                $c = @new mysqli($h, $user, $p, $db, $port);
                if (!$c->connect_error) {
                    $c->set_charset('utf8mb4');
                    $cachedConn = $c;
                    return $cachedConn;
                }
            }
        }
        return null;
    }
}

// Database Connection
$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '';
$dbName = 'launc58413_directory';
$conn = getFormBuilderDbConn();
if (!$conn) {
    $conn = @new mysqli($dbHost, $dbUser, $dbPass, $dbName);
}

// Dynamic Form Identifier Resolver (Localhost Primary Key & Canonical Form Name)
if (!function_exists('resolveDynamicFormRecord')) {
    function resolveDynamicFormRecord($conn, $inputId = 0, $inputName = '') {
        $inputName = trim((string)$inputName);
        $inputId = intval($inputId);

        // 1. If form_name provided, match in forms table
        if ($inputName !== '' && $inputName !== 'undefined' && $inputName !== 'null') {
            $stmt = $conn->prepare("SELECT * FROM forms WHERE LOWER(TRIM(form_name)) = LOWER(TRIM(?)) LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("s", $inputName);
                $stmt->execute();
                $res = $stmt->get_result();
                if ($row = $res->fetch_assoc()) {
                    $stmt->close();
                    return $row;
                }
                $stmt->close();
            }
        }

        // 2. If inputId provided, query by primary key form_id
        if ($inputId > 0) {
            $stmt = $conn->prepare("SELECT * FROM forms WHERE form_id = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("i", $inputId);
                $stmt->execute();
                $res = $stmt->get_result();
                if ($row = $res->fetch_assoc()) {
                    $stmt->close();
                    return $row;
                }
                $stmt->close();
            }

            // 3. If not found by primary key, check known legacy alias identifiers dynamically
            $legacyAliases = [
                'bootstrap_get_match' => [33, 23, 30, 255],
                'event_fields'        => [31, 24, 56, 38, 350],
                'property_listing'    => [32, 25, 349],
                'contact_form'        => [6]
            ];
            foreach ($legacyAliases as $canonicalName => $aliases) {
                if (in_array($inputId, $aliases, true)) {
                    $stmt = $conn->prepare("SELECT * FROM forms WHERE LOWER(TRIM(form_name)) = LOWER(?) LIMIT 1");
                    if ($stmt) {
                        $stmt->bind_param("s", $canonicalName);
                        $stmt->execute();
                        $res = $stmt->get_result();
                        if ($row = $res->fetch_assoc()) {
                            $stmt->close();
                            return $row;
                        }
                        $stmt->close();
                    }
                }
            }
        }

        return null;
    }
}

// Reusable Helper: Initialize 9 Default Fields for New Forms (Idempotent & Safe)
if (!function_exists('initializeDefaultFormFields')) {
    function initializeDefaultFormFields(mysqli $conn, string $formName): int {
        $formName = trim($formName);
        if ($formName === '' || $formName === 'undefined') return 0;

        // Check if fields already exist (STRICT EXISTING FORM PROTECTION & IDEMPOTENCY)
        $chk = $conn->prepare("SELECT COUNT(*) AS cnt FROM form_fields WHERE form_name = ?");
        if (!$chk) return 0;
        $chk->bind_param("s", $formName);
        $chk->execute();
        $res = $chk->get_result();
        $row = $res->fetch_assoc();
        $chk->close();

        if ($row && intval($row['cnt']) > 0) {
            return intval($row['cnt']);
        }

        $defaultFields = [
            [
                'field_type' => 'HTML',
                'field_text' => 'Form Title',
                'field_name' => 'title',
                'field_order' => 1,
                'field_required' => 0,
                'field_placeholder' => '',
                'field_sdesc' => '',
                'field_ldesc' => '',
                'default_value' => '',
                'input_class' => '',
                'display_class' => '',
                'field_display_view' => '1',
                'field_input_view' => '1',
                'field_grid_view' => '1',
                'field_email_view' => '1',
                'field_search_view' => '1',
                'form_section' => '',
                'display_div_id' => '',
                'input_div_id' => '',
                'field_icon' => '',
                'json_meta' => '',
                'field_options' => ''
            ],
            [
                'field_type' => 'Textbox',
                'field_text' => 'Enter Name',
                'field_name' => 'yourname',
                'field_order' => 2,
                'field_required' => 0,
                'field_placeholder' => '',
                'field_sdesc' => '',
                'field_ldesc' => '',
                'default_value' => '',
                'input_class' => 'form-control',
                'display_class' => '',
                'field_display_view' => '1',
                'field_input_view' => '1',
                'field_grid_view' => '1',
                'field_email_view' => '1',
                'field_search_view' => '0',
                'form_section' => '',
                'display_div_id' => '',
                'input_div_id' => '',
                'field_icon' => '',
                'json_meta' => '',
                'field_options' => ''
            ],
            [
                'field_type' => 'Email',
                'field_text' => 'Enter Email',
                'field_name' => 'inquiry_email',
                'field_order' => 3,
                'field_required' => 0,
                'field_placeholder' => '',
                'field_sdesc' => '',
                'field_ldesc' => '',
                'default_value' => '',
                'input_class' => 'form-control',
                'display_class' => '',
                'field_display_view' => '1',
                'field_input_view' => '1',
                'field_grid_view' => '1',
                'field_email_view' => '1',
                'field_search_view' => '0',
                'form_section' => '',
                'display_div_id' => '',
                'input_div_id' => '',
                'field_icon' => '',
                'json_meta' => '',
                'field_options' => ''
            ],
            [
                'field_type' => 'Phone',
                'field_text' => 'Enter Phone',
                'field_name' => 'phone',
                'field_order' => 4,
                'field_required' => 0,
                'field_placeholder' => '',
                'field_sdesc' => '',
                'field_ldesc' => '',
                'default_value' => '',
                'input_class' => 'form-control',
                'display_class' => '',
                'field_display_view' => '1',
                'field_input_view' => '1',
                'field_grid_view' => '1',
                'field_email_view' => '1',
                'field_search_view' => '0',
                'form_section' => '',
                'display_div_id' => '',
                'input_div_id' => '',
                'field_icon' => '',
                'json_meta' => '',
                'field_options' => ''
            ],
            [
                'field_type' => 'textarea',
                'field_text' => 'Enter Message',
                'field_name' => 'comments',
                'field_order' => 5,
                'field_required' => 0,
                'field_placeholder' => '',
                'field_sdesc' => '',
                'field_ldesc' => '',
                'default_value' => '',
                'input_class' => 'form-control',
                'display_class' => '',
                'field_display_view' => '1',
                'field_input_view' => '1',
                'field_grid_view' => '1',
                'field_email_view' => '1',
                'field_search_view' => '0',
                'form_section' => '',
                'display_div_id' => '',
                'input_div_id' => '',
                'field_icon' => '',
                'json_meta' => '',
                'field_options' => ''
            ],
            [
                'field_type' => 'Custom',
                'field_text' => '[widget=Bootstrap Theme - Form - Contact Form Consent Checkboxes]',
                'field_name' => 'user_consent_gdpr',
                'field_order' => 6,
                'field_required' => 0,
                'field_placeholder' => '',
                'field_sdesc' => '',
                'field_ldesc' => '',
                'default_value' => '',
                'input_class' => '',
                'display_class' => '',
                'field_display_view' => '0',
                'field_input_view' => '1',
                'field_grid_view' => '0',
                'field_email_view' => '0',
                'field_search_view' => '0',
                'form_section' => '',
                'display_div_id' => '',
                'input_div_id' => '',
                'field_icon' => '',
                'json_meta' => '',
                'field_options' => ''
            ],
            [
                'field_type' => 'ReCaptcha',
                'field_text' => '',
                'field_name' => '',
                'field_order' => 7,
                'field_required' => 0,
                'field_placeholder' => '',
                'field_sdesc' => '',
                'field_ldesc' => '',
                'default_value' => '',
                'input_class' => '',
                'display_class' => '',
                'field_display_view' => '0',
                'field_input_view' => '1',
                'field_grid_view' => '0',
                'field_email_view' => '0',
                'field_search_view' => '0',
                'form_section' => '',
                'display_div_id' => '',
                'input_div_id' => '',
                'field_icon' => '',
                'json_meta' => '',
                'field_options' => ''
            ],
            [
                'field_type' => 'HoneyPot',
                'field_text' => '<input type="text" id="bd_hpc" name="bd_hpc" value=""/>',
                'field_name' => '',
                'field_order' => 8,
                'field_required' => 0,
                'field_placeholder' => '',
                'field_sdesc' => '',
                'field_ldesc' => '',
                'default_value' => '',
                'input_class' => '',
                'display_class' => '',
                'field_display_view' => '0',
                'field_input_view' => '1',
                'field_grid_view' => '0',
                'field_email_view' => '0',
                'field_search_view' => '0',
                'form_section' => '',
                'display_div_id' => '',
                'input_div_id' => '',
                'field_icon' => '',
                'json_meta' => '',
                'field_options' => ''
            ],
            [
                'field_type' => 'Button',
                'field_text' => 'Submit Message',
                'field_name' => 'savebutton',
                'field_order' => 9,
                'field_required' => 0,
                'field_placeholder' => '',
                'field_sdesc' => '',
                'field_ldesc' => '',
                'default_value' => '',
                'input_class' => 'btn btn-primary btn-lg btn-block',
                'display_class' => '',
                'field_display_view' => '1',
                'field_input_view' => '1',
                'field_grid_view' => '1',
                'field_email_view' => '0',
                'field_search_view' => '0',
                'form_section' => '',
                'display_div_id' => '',
                'input_div_id' => '',
                'field_icon' => '',
                'json_meta' => '',
                'field_options' => ''
            ]
        ];

        $maxRow = $conn->query("SELECT COALESCE(MAX(field_id), 2000) AS max_id FROM form_fields")->fetch_assoc();
        $nextFieldId = intval($maxRow['max_id']) + 1;

        $insF = $conn->prepare("INSERT INTO form_fields (field_id, form_name, field_type, field_text, field_name, field_required, field_order, field_placeholder, field_sdesc, field_ldesc, default_value, input_class, display_class, field_display_view, field_input_view, field_grid_view, field_email_view, field_search_view, form_section, display_div_id, input_div_id, field_icon, json_meta, field_options) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$insF) return 0;

        $inserted = 0;
        foreach ($defaultFields as $df) {
            $fid = $nextFieldId++;
            $insF->bind_param("issssiisssssssssssssssss",
                $fid,
                $formName,
                $df['field_type'],
                $df['field_text'],
                $df['field_name'],
                $df['field_required'],
                $df['field_order'],
                $df['field_placeholder'],
                $df['field_sdesc'],
                $df['field_ldesc'],
                $df['default_value'],
                $df['input_class'],
                $df['display_class'],
                $df['field_display_view'],
                $df['field_input_view'],
                $df['field_grid_view'],
                $df['field_email_view'],
                $df['field_search_view'],
                $df['form_section'],
                $df['display_div_id'],
                $df['input_div_id'],
                $df['field_icon'],
                $df['json_meta'],
                $df['field_options']
            );
            if ($insF->execute()) {
                $inserted++;
            }
        }
        $insF->close();
        return $inserted;
    }
}

$rawFormName = isset($_GET['form_name']) ? trim((string)$_GET['form_name']) : '';
$formName = ($rawFormName !== 'undefined' && $rawFormName !== 'null') ? $rawFormName : '';
$action = isset($_GET['action']) ? $_GET['action'] : '';
$rawId = isset($_GET['id']) ? $_GET['id'] : (isset($_GET['form_id']) ? $_GET['form_id'] : 0);
$formId = ($rawId !== 'undefined' && $rawId !== 'null') ? intval($rawId) : 0;
$isMaster = isset($_GET['is_master']) ? intval($_GET['is_master']) : 0;

// Resolve form name and ID dynamically from database if one is missing or if URL had undefined
$resolvedFormRecord = null;
if ($conn && !$conn->connect_error) {
    if (empty($formName) && $formId > 0) {
        $resolvedFormRecord = resolveDynamicFormRecord($conn, $formId, '');
        if ($resolvedFormRecord && !empty($resolvedFormRecord['form_name'])) {
            $formName = $resolvedFormRecord['form_name'];
        }
    } else if (!empty($formName) && $formId === 0) {
        $resolvedFormRecord = resolveDynamicFormRecord($conn, 0, $formName);
        if ($resolvedFormRecord && !empty($resolvedFormRecord['form_id'])) {
            $formId = intval($resolvedFormRecord['form_id']);
        }
    } else if (!empty($formName) && $formId > 0) {
        $resolvedFormRecord = resolveDynamicFormRecord($conn, $formId, $formName);
    }
}

$isEditForm13 = ($formName === 'signup_free' || in_array($formId, [13, 16], true) || ($action === 'edit' && in_array($formId, [13, 16], true)) || ($isMaster === 1 && $formName === 'signup_free'));
$isEditForm16 = $isEditForm13;

$isEditForm22 = ($formName === 'whmcs_signup_paid' || in_array($formId, [63, 22], true) || ($action === 'edit' && in_array($formId, [63, 22], true)) || ($isMaster === 1 && $formName === 'whmcs_signup_paid'));
$isEditForm6 = ($formName === 'contact_form' || in_array($formId, [6, 66, 69], true) || ($action === 'edit' && in_array($formId, [6, 66, 69], true)));

$isEditForm33 = ($formName === 'bootstrap_get_match' || in_array($formId, [33, 23, 30, 64, 255], true) || ($action === 'edit' && in_array($formId, [33, 23, 30, 64, 255], true)) || ($isMaster === 1 && $formName === 'bootstrap_get_match'));
$isEditForm23 = $isEditForm33;

$isEditForm31 = ($formName === 'event_fields' || in_array($formId, [31, 24, 38, 56, 67, 350], true) || ($action === 'edit' && in_array($formId, [31, 24, 38, 56, 67, 350], true)) || ($isMaster === 1 && $formName === 'event_fields'));
$isEditForm24 = $isEditForm31;

$isEditForm32 = ($formName === 'property_listing' || in_array($formId, [32, 25, 65, 349], true) || ($action === 'edit' && in_array($formId, [32, 25, 65, 349], true)) || ($isMaster === 1 && $formName === 'property_listing'));
$isEditForm25 = $isEditForm32;

$isEditForm19 = ($formName === 'member_contact_details' || in_array($formId, [19, 26], true) || ($action === 'edit' && in_array($formId, [19, 26], true)) || ($isMaster === 1 && $formName === 'member_contact_details'));
$isEditForm26 = $isEditForm19;

$isEditForm18 = ($formName === 'about' || in_array($formId, [18, 27], true) || ($action === 'edit' && in_array($formId, [18, 27], true)) || ($isMaster === 1 && $formName === 'about'));
$isEditForm27 = $isEditForm18;

$isEditForm20 = ($formName === 'member_listing_details' || in_array($formId, [20, 28], true) || ($action === 'edit' && in_array($formId, [20, 28], true)) || ($isMaster === 1 && $formName === 'member_listing_details'));
$isEditForm28 = $isEditForm20;

$isCustomForm = ($formId > 0 || !empty($formName)) && !$isEditForm22 && !$isEditForm6 && !$isEditForm33 && !$isEditForm31 && !$isEditForm32 && !$isEditForm19 && !$isEditForm18 && !$isEditForm20 && !$isEditForm13;
$isEditBuilder = ($isEditForm22 || $isEditForm6 || $isEditForm33 || $isEditForm31 || $isEditForm32 || $isEditForm19 || $isEditForm18 || $isEditForm20 || $isEditForm13 || $isCustomForm);
$activeFormId = $isEditForm22 ? 63 : ($isEditForm13 ? 13 : ($isEditForm20 ? 20 : ($isEditForm18 ? 18 : ($isEditForm19 ? 19 : ($isEditForm32 ? 65 : ($isEditForm31 ? 67 : ($isEditForm33 ? 64 : ($isEditForm6 ? 66 : ($formId > 0 ? $formId : 0)))))))));

$currentFormDisplayTitle = '';
if ($isEditForm22) {
    $currentFormDisplayTitle = "Member - Sign Up - Paid";
    $pageTitle = "StitchShe Administration - Form Builder: Member - Sign Up - Paid";
} else if ($isEditForm13 || $isEditForm16) {
    $currentFormDisplayTitle = "Member - Sign Up - Free";
    $pageTitle = "StitchShe Administration - Form Builder: Member - Sign Up - Free";
} else if ($isEditForm20 || $isEditForm28) {
    $currentFormDisplayTitle = "Listing - Additional Details - Member";
    $pageTitle = "StitchShe Administration - Form Builder: Listing - Additional Details - Member";
} else if ($isEditForm18 || $isEditForm27) {
    $currentFormDisplayTitle = "Listing - About - Member";
    $pageTitle = "StitchShe Administration - Form Builder: Listing - About - Member";
} else if ($isEditForm19 || $isEditForm26) {
    $currentFormDisplayTitle = "Listing - Contact Details - Member";
    $pageTitle = "StitchShe Administration - Form Builder: Listing - Contact Details - Member";
} else if ($isEditForm32 || $isEditForm25) {
    $currentFormDisplayTitle = "Feature - Properties";
    $pageTitle = "StitchShe Administration - Form Builder: Feature - Properties";
} else if ($isEditForm31 || $isEditForm24) {
    $currentFormDisplayTitle = "Feature - Events";
    $pageTitle = "StitchShe Administration - Form Builder: Feature - Events";
} else if ($isEditForm33 || $isEditForm23) {
    $currentFormDisplayTitle = "Website - Lead Form - Get Matched";
    $pageTitle = "StitchShe Administration - Form Builder: Website - Lead Form - Get Matched";
} else if ($isEditForm6) {
    $currentFormDisplayTitle = "Website - Contact Us";
    $pageTitle = "StitchShe Administration - Form Builder: Website - Contact Us";
} else if ($isCustomForm) {
    $cTitle = !empty($resolvedFormRecord['form_title']) ? $resolvedFormRecord['form_title'] : (!empty($formName) ? $formName : "Custom Form #{$activeFormId}");
    $currentFormDisplayTitle = $cTitle;
    $pageTitle = "StitchShe Administration - Form Builder: " . $cTitle;
} else {
    $currentFormDisplayTitle = "Form Manager";
    $pageTitle = "StitchShe Administration - Form Manager";
}

// Task 9: Render synchronized quote-request-form widget safely for custom_quote_request Form Preview only
$task9WidgetPreviewHtml = '';
$resolvedFormSystemName = strtolower(trim((string)($resolvedFormRecord['form_name'] ?? $formName)));
if ($isCustomForm && $resolvedFormSystemName === 'custom_quote_request') {
    if (!function_exists('bd_render_widget') && file_exists(__DIR__ . '/bd_template_helpers.php')) {
        require_once __DIR__ . '/bd_template_helpers.php';
    }
    if (function_exists('bd_render_widget')) {
        $prevWidgetSubmit = $_POST['qrf_widget_submit'] ?? null;
        unset($_POST['qrf_widget_submit']);
        $rawPreviewHtml = bd_render_widget('quote-request-form', ['is_preview' => true]);
        if ($prevWidgetSubmit !== null) {
            $_POST['qrf_widget_submit'] = $prevWidgetSubmit;
        }
        if (is_string($rawPreviewHtml) && $rawPreviewHtml !== '') {
            // Strip widget submission script in Admin Form Preview so preview never triggers POST/API saving
            $task9WidgetPreviewHtml = preg_replace('#<script\b[^>]*>[\s\S]*?</script>#i', '', $rawPreviewHtml);
        }
    }
}

$loadedForm6Details = [
    'id' => 6,
    'db_id' => 6,
    'name' => 'Website - Contact Us',
    'form_name' => 'contact_form',
    'shortcode' => '[form=contact_form]',
    'email_recipient' => 'lavanya24.in@gmail.com',
    'status' => 'active',
    'type' => 'Member',
    'form_action_type' => 'notification',
    'form_success_message' => 'Thank you! Your message has been sent successfully',
    'form_email_on' => 1,
    'email_template' => 'contact-us',
    'email_admin' => 1,
    'email_template_admin' => 'contact-form-submission',
    'form_layout' => 'bootstrapvertical',
    'form_class' => 'form-control',
    'form_element_id' => 'contact_form_bootstrap',
    'short_code' => 'custom-signup-form',
    'form_style' => '',
    'form_url' => '/api/widget/json/post/Bootstrap%20Theme%20-%20Function%20-%20Save%20Form',
    'form_action_div' => '',
    'form_table' => 'website_contacts',
    'table_index' => 'ID'
];
$loadedForm6Fields = [];

$loadedForm22Details = [
    'id' => 22,
    'db_id' => 22,
    'name' => 'Member - Sign Up - Paid',
    'form_name' => 'whmcs_signup_paid',
    'shortcode' => '[form=whmcs_signup_paid]',
    'email_recipient' => '',
    'status' => 'active',
    'type' => 'Member',
    'form_action_type' => 'default',
    'form_success_message' => 'Thank you! Your message has been sent successfully',
    'form_email_on' => 0,
    'email_template' => '',
    'email_admin' => 0,
    'email_template_admin' => '',
    'form_layout' => 'bootstrapvertical',
    'form_class' => 'form-control',
    'form_element_id' => '',
    'short_code' => '[form=whmcs_signup_paid]',
    'form_style' => '',
    'form_url' => '/api/widget/json/get/Bootstrap%20Theme%20-%20Account%20-%20Signup%20Actions',
    'form_action_div' => '',
    'form_table' => 'users_data',
    'table_index' => 'user_id'
];
$loadedForm22Fields = [];

$loadedForm33Details = [
    'id' => 33,
    'db_id' => 33,
    'name' => 'Website - Lead Form - Get Matched',
    'form_name' => 'bootstrap_get_match',
    'shortcode' => '[form=bootstrap_get_match]',
    'email_recipient' => 'lavanya24.in@gmail.com',
    'status' => 'active',
    'type' => 'Member',
    'form_action_type' => 'notification',
    'form_success_message' => 'Thank you! Your message has been sent successfully',
    'form_email_on' => 1,
    'email_template' => 'contact-us',
    'email_admin' => 1,
    'email_template_admin' => 'contact-form-submission',
    'form_layout' => 'bootstrapvertical',
    'form_class' => 'form-control',
    'form_element_id' => '',
    'short_code' => '',
    'form_style' => '',
    'form_url' => '',
    'form_action_div' => '',
    'form_table' => 'users_data',
    'table_index' => 'user_id'
];
$loadedForm33Fields = [];
$loadedForm23Details = &$loadedForm33Details;
$loadedForm23Fields = &$loadedForm33Fields;

$loadedForm31Details = [
    'id' => 31,
    'db_id' => 31,
    'name' => 'Feature - Events',
    'form_name' => 'event_fields',
    'shortcode' => '[form=event_fields]',
    'email_recipient' => 'lavanya24.in@gmail.com',
    'status' => 'active',
    'type' => 'Member',
    'form_action_type' => 'default',
    'form_success_message' => 'Thank you! Your message has been sent successfully',
    'form_email_on' => 0,
    'email_template' => 'contact-us',
    'email_admin' => 0,
    'email_template_admin' => 'contact-form-submission',
    'form_layout' => 'bootstrapvertical',
    'form_class' => 'form-control',
    'form_element_id' => '',
    'short_code' => '',
    'form_style' => '',
    'form_url' => '',
    'form_action_div' => '',
    'form_table' => 'data_posts',
    'table_index' => 'post_id'
];
$loadedForm31Fields = [];
$loadedForm24Details = &$loadedForm31Details;
$loadedForm24Fields = &$loadedForm31Fields;

$loadedForm32Details = [
    'id' => 32,
    'db_id' => 32,
    'name' => 'Feature - Properties',
    'form_name' => 'property_listing',
    'shortcode' => '[form=property_listing]',
    'email_recipient' => 'lavanya24.in@gmail.com',
    'status' => 'active',
    'type' => 'Member',
    'form_action_type' => 'default',
    'form_success_message' => 'Thank you! Your message has been sent successfully',
    'form_email_on' => 0,
    'email_template' => 'contact-us',
    'email_admin' => 0,
    'email_template_admin' => 'contact-form-submission',
    'form_layout' => 'bootstrapvertical',
    'form_class' => 'form-control',
    'form_element_id' => '',
    'short_code' => '',
    'form_style' => '',
    'form_url' => '',
    'form_action_div' => '',
    'form_table' => 'users_portfolio_groups',
    'table_index' => 'group_id'
];
$loadedForm32Fields = [];
$loadedForm25Details = &$loadedForm32Details;
$loadedForm25Fields = &$loadedForm32Fields;

$loadedForm19Details = [
    'id' => 19,
    'db_id' => 19,
    'name' => 'Listing - Contact Details - Member',
    'form_name' => 'member_contact_details',
    'shortcode' => '[form=member_contact_details]',
    'email_recipient' => 'lavanya24.in@gmail.com',
    'status' => 'active',
    'type' => 'Member',
    'form_action_type' => 'default',
    'form_success_message' => 'Thank you! Your message has been sent successfully',
    'form_email_on' => 0,
    'email_template' => 'contact-us',
    'email_admin' => 0,
    'email_template_admin' => 'contact-form-submission',
    'form_layout' => 'bootstrap',
    'form_class' => 'form-control',
    'form_element_id' => 'myform',
    'short_code' => '',
    'form_style' => '',
    'form_url' => '',
    'form_action_div' => '',
    'form_table' => 'users_data',
    'table_index' => 'user_id'
];
$loadedForm19Fields = [];
$loadedForm26Details = &$loadedForm19Details;
$loadedForm26Fields = &$loadedForm19Fields;

$loadedForm18Details = [
    'id' => 18,
    'db_id' => 18,
    'name' => 'Listing - About - Member',
    'form_name' => 'about',
    'shortcode' => '[form=about]',
    'email_recipient' => 'lavanya24.in@gmail.com',
    'status' => 'active',
    'type' => 'Member',
    'form_action_type' => 'default',
    'form_success_message' => 'Thank you! Your message has been sent successfully',
    'form_email_on' => 0,
    'email_template' => 'contact-us',
    'email_admin' => 0,
    'email_template_admin' => 'contact-form-submission',
    'form_layout' => 'bootstrapvertical',
    'form_class' => 'form-group',
    'form_element_id' => '',
    'short_code' => '',
    'form_style' => '',
    'form_url' => '',
    'form_action_div' => '',
    'form_table' => 'users_data',
    'table_index' => 'user_id'
];
$loadedForm18Fields = [];
$loadedForm27Details = &$loadedForm18Details;
$loadedForm27Fields = &$loadedForm18Fields;

$loadedForm20Details = [
    'id' => 20,
    'db_id' => 20,
    'name' => 'Listing - Additional Details - Member',
    'form_name' => 'member_listing_details',
    'shortcode' => '[form=member_listing_details]',
    'email_recipient' => 'lavanya24.in@gmail.com',
    'status' => 'active',
    'type' => 'Member',
    'form_action_type' => 'default',
    'form_success_message' => 'Thank you! Your message has been sent successfully',
    'form_email_on' => 0,
    'email_template' => 'contact-us',
    'email_admin' => 0,
    'email_template_admin' => 'contact-form-submission',
    'form_layout' => 'bootstrap',
    'form_class' => 'form-control',
    'form_element_id' => '',
    'short_code' => '',
    'form_style' => '',
    'form_url' => '',
    'form_action_div' => '',
    'form_table' => 'users_data',
    'table_index' => 'user_id'
];
$loadedForm20Fields = [];
$loadedForm28Details = &$loadedForm20Details;
$loadedForm28Fields = &$loadedForm20Fields;

$loadedForm13Details = [
    'id' => 13,
    'db_id' => 13,
    'name' => 'Member - Sign Up - Free',
    'form_name' => 'signup_free',
    'shortcode' => '[form=signup_free]',
    'email_recipient' => 'lavanya24.in@gmail.com',
    'status' => 'active',
    'type' => 'Member',
    'form_action_type' => 'default',
    'form_success_message' => 'Thank you! Your message has been sent successfully',
    'form_email_on' => 0,
    'email_template' => 'contact-us',
    'email_admin' => 0,
    'email_template_admin' => 'contact-form-submission',
    'form_layout' => 'bootstrap',
    'form_class' => 'form-control',
    'form_element_id' => '',
    'short_code' => '',
    'form_style' => '',
    'form_url' => '',
    'form_action_div' => '',
    'form_table' => 'users_data',
    'table_index' => 'user_id'
];
$loadedForm13Fields = [];
$loadedForm16Details = &$loadedForm13Details;
$loadedForm16Fields = &$loadedForm13Fields;

$typeMap = [
    'textbox' => 'Text - Single Line',
    'text' => 'Text - Single Line',
    'text - single line' => 'Text - Single Line',
    'years' => 'Years',
    'email' => 'Email Address',
    'email address' => 'Email Address',
    'phone' => 'Phone Number Field',
    'phone number' => 'Phone Number Field',
    'phone number field' => 'Phone Number Field',
    'countrycodephone' => 'Phone Number + Country Code',
    'phone number + country code' => 'Phone Number + Country Code',
    'password' => 'Password Field',
    'password field' => 'Password Field',
    'recaptcha' => 'Security - Google reCaptcha',
    'security - google recaptcha' => 'Security - Google reCaptcha',
    'textarea' => 'Textarea - Paragraph',
    'textarea - paragraph' => 'Textarea - Paragraph',
    'froalaeditoradmin' => 'Froala Text Editor - Media Manager Access',
    'froala text editor - media manager access' => 'Froala Text Editor - Media Manager Access',
    'froalaeditor' => 'Froala Text Editor - Basic',
    'froala text editor - basic' => 'Froala Text Editor - Basic',
    'froalaeditoruserupload' => 'Froala Text Editor - Image Upload',
    'froala text editor - image upload' => 'Froala Text Editor - Image Upload',
    'dropdown select' => 'Dropdown List',
    'dropdown list' => 'Dropdown List',
    'select' => 'Dropdown List',
    'top category list' => 'Top Category List',
    'category' => 'Top Category List',
    'checkbox' => 'Checkbox',
    'checkboxes' => 'Checkbox',
    'radio' => 'Radio Buttons',
    'radio buttons' => 'Radio Buttons',
    'multiple choice radios' => 'Multiple Choice Radios',
    'file' => 'File Upload Field',
    'file upload' => 'File Upload Field',
    'file upload field' => 'File Upload Field',
    'date' => 'Calendar - Date Picker',
    'date picker' => 'Calendar - Date Picker',
    'calendar - date picker' => 'Calendar - Date Picker',
    'datetimelocal' => 'Calendar - Date & Time Picker',
    'datetime' => 'Calendar - Date & Time Picker',
    'calendar - date & time picker' => 'Calendar - Date & Time Picker',
    'custom' => 'Custom HTML',
    'custom html' => 'Custom HTML',
    'honeypot' => 'Security - Honeypot Field',
    'security - honeypot field' => 'Security - Honeypot Field',
    'button' => 'Submit Form Button',
    'submit form button' => 'Submit Form Button',
    'section title' => 'Section Title',
    'html' => 'Section Title',
    'tip' => 'Help Alert Box',
    'help alert box' => 'Help Alert Box',
    'url' => 'Website URL',
    'website url' => 'Website URL',
    'yes or no' => 'Yes or No',
    'yesno' => 'Yes or No',
    'hidden field' => 'Hidden Field',
    'hidden' => 'Hidden Field',
    'froala' => 'Froala Text Editor - Image Upload',
    'editor' => 'Froala Text Editor - Image Upload',
    'price field' => 'Price Field',
    'price' => 'Price Field',
    'pricebox' => 'Price Field',
    'number - integer only' => 'Number - Integer Only',
    'number' => 'Number - Integer Only',
    'integer' => 'Number - Integer Only',
    'country' => 'Location - Country List',
    'location - country list' => 'Location - Country List',
    'state' => 'Location - State List',
    'location - state list' => 'Location - State List'
];

if (!function_exists('parseFieldRowToUi')) {
    function parseFieldRowToUi($row, $typeMap) {
        $rawType = strtolower(trim($row['field_type'] ?? ''));
        $storedType = trim((string)($row['field_type'] ?? ''));
        $uiType = isset($typeMap[$rawType]) ? $typeMap[$rawType] : ($storedType !== '' ? $storedType : 'Text - Single Line');

        $options = [];
        if (!empty($row['field_options']) && $row['field_options'] !== 'null') {
            $decoded = json_decode($row['field_options'], true);
            if (is_array($decoded)) {
                $options = $decoded;
            } else if (strpos($row['field_options'], '=>') !== false) {
                $pairs = preg_split('/[\r\n,]+/', $row['field_options']);
                foreach ($pairs as $p) {
                    $p = trim($p);
                    if ($p !== '' && strpos($p, '=>') !== false) {
                        $kv = explode('=>', $p, 2);
                        $options[] = [
                            'label' => trim($kv[1]),
                            'value' => trim($kv[0])
                        ];
                    }
                }
            } else {
                $items = preg_split('/[\r\n,]+/', $row['field_options']);
                foreach ($items as $item) {
                    $item = trim($item);
                    if ($item !== '') {
                        $options[] = [
                            'label' => $item,
                            'value' => $item
                        ];
                    }
                }
            }
        }

        if (empty($options)) {
            $fName = $row['field_name'] ?? '';
            if ($fName === 'lead_preferred_day') {
                $options = [
                    ['label' => '%%%preferred_day_placeholder%%%', 'value' => '%%%preferred_day_placeholder%%%'],
                    ['label' => '%%%reply_time_option%%%', 'value' => '%%%reply_time_option%%%'],
                    ['label' => 'Sunday', 'value' => 'Sunday'],
                    ['label' => 'Monday', 'value' => 'Monday'],
                    ['label' => 'Tuesday', 'value' => 'Tuesday'],
                    ['label' => 'Wednesday', 'value' => 'Wednesday']
                ];
            } else if ($fName === 'lead_preferred_time') {
                $options = [
                    ['label' => '%%%preferred_time_placeholder%%%', 'value' => '%%%preferred_time_placeholder%%%'],
                    ['label' => '%%%reply_time_option%%%', 'value' => '%%%reply_time_option%%%'],
                    ['label' => '12:00 am', 'value' => '12:00 am'],
                    ['label' => '1:00 am', 'value' => '1:00 am'],
                    ['label' => '2:00 am', 'value' => '2:00 am'],
                    ['label' => '3:00 am', 'value' => '3:00 am']
                ];
            } else if ($fName === 'sub_id' || $fName === 'sub_sub_id') {
                $options = [
                    ['label' => 'Select an Option', 'value' => '']
                ];
            }
        }

        // Default placeholders / help texts based on screenshots
        $placeholder = !empty($row['field_placeholder']) ? $row['field_placeholder'] : '';
        $helpText = !empty($row['field_ldesc']) ? $row['field_ldesc'] : (!empty($row['field_sdesc']) ? $row['field_sdesc'] : '');
        $fName = $row['field_name'] ?? '';

        if ($fName === 'search_description') {
            if (empty($placeholder)) $placeholder = 'Tell us about yourself...';
            if (empty($helpText)) $helpText = 'Displays under your name on search result pages (170 Character Limit)';
        } else if ($fName === 'address1' || $fName === 'address2') {
            if (empty($placeholder)) $placeholder = 'Optional';
        } else if ($fName === 'state_ln' || $fName === 'country_ln') {
            if (empty($helpText)) $helpText = 'Automatically assigned based on the location you input above the map';
        } else if ($fName === 'zip_code') {
            if (empty($helpText)) $helpText = 'LEAVE BLANK IF THIS DOES NOT APPLY TO YOUR COUNTRY';
        } else if ($fName === 'website') {
            if (empty($placeholder)) $placeholder = 'ex: https://www.mywebsite.com';
        } else if ($fName === 'booking_link') {
            if (empty($placeholder)) $placeholder = 'ex: external link where visitors can book appointments with you';
        } else if ($fName === 'blog') {
            if (empty($placeholder)) $placeholder = 'ex: https://www.myblog.com';
        } else if ($fName === 'facebook') {
            if (empty($placeholder)) $placeholder = 'ex: https://www.facebook.com/your_name';
        } else if ($fName === 'twitter') {
            if (empty($placeholder)) $placeholder = 'ex: https://www.twitter.com/your_name';
        } else if ($fName === 'linkedin') {
            if (empty($placeholder)) $placeholder = 'ex: https://www.linkedin.com/in/your_name';
        } else if ($fName === 'youtube') {
            if (empty($placeholder)) $placeholder = 'ex: https://www.youtube.com/your_name';
        } else if ($fName === 'instagram') {
            if (empty($placeholder)) $placeholder = 'ex: https://www.instagram.com/your_name';
        } else if ($fName === 'pinterest') {
            if (empty($placeholder)) $placeholder = 'ex: https://www.pinterest.com/your_name';
        } else if ($fName === 'tiktok') {
            if (empty($placeholder)) $placeholder = 'ex: https://www.tiktok.com/@username';
        } else if ($fName === 'snapchat') {
            if (empty($placeholder)) $placeholder = 'ex: https://www.snapchat.com/add/username';
        } else if ($fName === 'whatsapp') {
            if (empty($placeholder)) $placeholder = 'ex: https://wa.me/00XXXXXXX...';
            if (empty($helpText)) $helpText = 'Full phone number in international format ex: https://wa.me/00XXXXXXX...';
        }

        $fieldLabel = $row['field_text'] !== null ? $row['field_text'] : '';
        $fieldVar = $row['field_name'] !== null ? $row['field_name'] : '';

        // Special mappings for signup_free & common BD fields
        if (($row['field_name'] ?? '') === 'password' || ($row['field_text'] ?? '') === '%%%create_pw_label%%%' || ($row['field_text'] ?? '') === '%%%confirm_pw_label%%%') {
            $uiType = 'Password Field';
        } else if (intval($row['field_id'] ?? 0) === 836 || (($row['form_name'] ?? '') === 'signup_free' && intval($row['field_order'] ?? 0) === 12)) {
            $uiType = 'Security - Google reCaptcha';
            if (empty($fieldLabel)) $fieldLabel = 'Label Name';
        }

        // Specific mappings matching screenshots for Form 27
        if ($uiType === 'Custom HTML' && ($fieldVar === 'div_class_clearfix_div' || $fieldLabel === '<div class="clearfix"></div>')) {
            $fieldVar = 'div class clearfix div';
        } else if ($uiType === 'Froala Text Editor - Image Upload' && empty($fieldLabel)) {
            $fieldLabel = 'Label Name';
        } else if (($uiType === 'Security - Google reCaptcha' || $uiType === 'ReCaptcha') && empty($fieldLabel)) {
            $fieldLabel = 'Label Name';
        }

        $validation = [
            'enabled' => false,
            'minChars' => '',
            'maxChars' => '',
            'charsError' => '',
            'minVal' => '',
            'maxVal' => '',
            'valError' => '',
            'regex' => '',
            'regexError' => ''
        ];
        if (!empty($row['json_meta'])) {
            $meta = json_decode($row['json_meta'], true);
            if (is_array($meta)) {
                if (isset($meta['field_validator_enabled'])) {
                    $validation['enabled'] = ($meta['field_validator_enabled'] == '1' || $meta['field_validator_enabled'] === 1 || $meta['field_validator_enabled'] === true);
                }
                if (isset($meta['field_validate']['validators'])) {
                    $v = $meta['field_validate']['validators'];
                    if (isset($v['stringLength'])) {
                        $validation['minChars'] = isset($v['stringLength']['min']) ? strval($v['stringLength']['min']) : '';
                        $validation['maxChars'] = isset($v['stringLength']['max']) ? strval($v['stringLength']['max']) : '';
                        $validation['charsError'] = isset($v['stringLength']['message']) ? strval($v['stringLength']['message']) : '';
                    }
                    if (isset($v['between'])) {
                        $validation['minVal'] = isset($v['between']['min']) ? strval($v['between']['min']) : '';
                        $validation['maxVal'] = isset($v['between']['max']) ? strval($v['between']['max']) : '';
                        $validation['valError'] = isset($v['between']['message']) ? strval($v['between']['message']) : '';
                    }
                    if (isset($v['regexp'])) {
                        if (isset($v['regexp']['regexp']) && $v['regexp']['regexp'] !== '') {
                            $validation['regex'] = strval($v['regexp']['regexp']);
                        }
                        $validation['regexError'] = isset($v['regexp']['message']) ? strval($v['regexp']['message']) : '';
                    }
                }
            }
        }

        $rowFieldId = $row['field_id'] ?? rand(1000, 9999);
        return [
            'id' => 'fld_' . $rowFieldId,
            'db_id' => intval($rowFieldId),
            'type' => $uiType,
            'label' => $fieldLabel,
            'variable' => $fieldVar,
            'required' => (intval($row['field_required'] ?? 0) === 1),
            'placeholder' => $placeholder,
            'helpText' => $helpText,
            'defaultValue' => !empty($row['default_value']) ? $row['default_value'] : '',
            'cssClass' => !empty($row['input_class']) ? $row['input_class'] : 'form-control',
            'outerId' => !empty($row['input_div_id']) ? $row['input_div_id'] : '',
            'options' => $options,
            'validation' => $validation,
            'display' => [
                'inputView' => (($row['field_input_view'] ?? '') === '1' || ($row['field_input_view'] ?? '') === 1),
                'displayView' => (($row['field_display_view'] ?? '') === '1' || ($row['field_display_view'] ?? '') === 1),
                'leadPreviews' => (($row['field_search_view'] ?? '') === '1' || ($row['field_search_view'] ?? '') === 1),
                'includeInEmails' => (($row['field_email_view'] ?? '') === '1' || ($row['field_email_view'] ?? '') === 1),
                'tableView' => (($row['field_grid_view'] ?? '') === '1' || ($row['field_grid_view'] ?? '') === 1),
                'adminOnly' => (!empty($meta['admin_only']) || !empty($meta['field_input_view_admin_only'])),
                'altInput' => (!empty($meta['input_view_label']) && strcasecmp(trim($meta['input_view_label']), 'Alt. Field Label') !== 0) ? $meta['input_view_label'] : ((!empty($meta['altInput']) && strcasecmp(trim($meta['altInput']), 'Alt. Field Label') !== 0) ? $meta['altInput'] : ''),
                'altDisplay' => (!empty($meta['display_view_label']) && strcasecmp(trim($meta['display_view_label']), 'Alt. Field Label') !== 0) ? $meta['display_view_label'] : ((!empty($meta['altDisplay']) && strcasecmp(trim($meta['altDisplay']), 'Alt. Field Label') !== 0) ? $meta['altDisplay'] : ''),
                'altEmail' => (!empty($meta['email_view_label']) && strcasecmp(trim($meta['email_view_label']), 'Alt. Field Label') !== 0) ? $meta['email_view_label'] : ((!empty($meta['altEmail']) && strcasecmp(trim($meta['altEmail']), 'Alt. Field Label') !== 0) ? $meta['altEmail'] : ''),
                'altTable' => (!empty($meta['grid_view_label']) && strcasecmp(trim($meta['grid_view_label']), 'Alt. Field Label') !== 0) ? $meta['grid_view_label'] : ((!empty($meta['altTable']) && strcasecmp(trim($meta['altTable']), 'Alt. Field Label') !== 0) ? $meta['altTable'] : '')
            ]
        ];
    }
}



if (!function_exists('getFormBuilderDbConn')) {
    function getFormBuilderDbConn(): ?mysqli {
        static $cachedConn = null;
        if ($cachedConn !== null && $cachedConn instanceof mysqli && @$cachedConn->ping()) {
            return $cachedConn;
        }

        mysqli_report(MYSQLI_REPORT_OFF);
        $hosts = ['127.0.0.1', 'localhost'];
        $passwords = ['', 'root'];
        $port = defined('DB_PORT') ? (int)DB_PORT : 3306;
        $db = defined('DB_NAME') ? DB_NAME : 'launc58413_directory';
        $user = defined('DB_USER') ? DB_USER : 'root';

        foreach ($hosts as $h) {
            foreach ($passwords as $p) {
                $c = @new mysqli($h, $user, $p, $db, $port);
                if (!$c->connect_error) {
                    $c->set_charset('utf8mb4');
                    $cachedConn = $c;
                    return $cachedConn;
                }
            }
        }
        return null;
    }
}

$allDbFormsList = [];
$allDbFormsFullSettings = [];
$allFormsFieldsMapById = [];
$allFormsFieldsMapByName = [];

try {
    $conn = getFormBuilderDbConn();
    if (!$conn) {
        $conn = @new mysqli($dbHost, $dbUser, $dbPass, $dbName);
    }
    if (!$conn || $conn->connect_error) {
        $conn = @new mysqli('127.0.0.1', 'root', '', $dbName);
    }
    if (!$conn || $conn->connect_error) {
        $conn = @new mysqli('localhost', 'root', '', $dbName);
    }

    $isAjaxRequest = (
        (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') ||
        isset($_GET['action']) ||
        isset($_POST['action'])
    );
    if ($isAjaxRequest && (!$conn || $conn->connect_error)) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode([
            'status' => 'error',
            'success' => false,
            'message' => 'Database connection unavailable on localhost: ' . ($conn ? $conn->connect_error : 'Connection failed')
        ]);
        exit;
    }

    if ($conn && !$conn->connect_error) {
        // =========================================================================
        // Dynamic Form Identifier Resolver (Localhost Primary Key & Canonical Form Name)
        // =========================================================================
        if (!function_exists('resolveDynamicFormRecord')) {
            function resolveDynamicFormRecord($conn, $inputId = 0, $inputName = '') {
                $inputName = trim((string)$inputName);
                $inputId = intval($inputId);

                // 1. If form_name provided, match in forms table
                if ($inputName !== '') {
                    $stmt = $conn->prepare("SELECT * FROM forms WHERE LOWER(TRIM(form_name)) = LOWER(TRIM(?)) LIMIT 1");
                    if ($stmt) {
                        $stmt->bind_param("s", $inputName);
                        $stmt->execute();
                        $res = $stmt->get_result();
                        if ($row = $res->fetch_assoc()) {
                            $stmt->close();
                            return $row;
                        }
                        $stmt->close();
                    }
                }

                // 2. If inputId provided, query by primary key form_id
                if ($inputId > 0) {
                    $stmt = $conn->prepare("SELECT * FROM forms WHERE form_id = ? LIMIT 1");
                    if ($stmt) {
                        $stmt->bind_param("i", $inputId);
                        $stmt->execute();
                        $res = $stmt->get_result();
                        if ($row = $res->fetch_assoc()) {
                            $stmt->close();
                            return $row;
                        }
                        $stmt->close();
                    }

                    // 3. If not found by primary key, check known legacy alias identifiers dynamically
                    $legacyAliases = [
                        'bootstrap_get_match' => [33, 23, 30, 255],
                        'event_fields'        => [31, 24, 56, 38, 350],
                        'property_listing'    => [32, 25, 349],
                        'contact_form'        => [6]
                    ];
                    foreach ($legacyAliases as $canonicalName => $aliases) {
                        if (in_array($inputId, $aliases, true)) {
                            $stmt = $conn->prepare("SELECT * FROM forms WHERE LOWER(TRIM(form_name)) = LOWER(?) LIMIT 1");
                            if ($stmt) {
                                $stmt->bind_param("s", $canonicalName);
                                $stmt->execute();
                                $res = $stmt->get_result();
                                if ($row = $res->fetch_assoc()) {
                                    $stmt->close();
                                    return $row;
                                }
                                $stmt->close();
                            }
                        }
                    }
                }

                return null;
            }
        }
        // =========================================================================
        // Helper: Two-Way Synchronization: Brilliant Directories API -> Localhost Database
        // =========================================================================
        if (!function_exists('syncFormsFromBrilliantDirectories')) {
            function syncFormsFromBrilliantDirectories($conn) {
                if (!function_exists('callBdApi')) {
                    return ['status' => 'error', 'message' => 'Brilliant Directories API client (callBdApi) is unavailable'];
                }

                if (!$conn || $conn->connect_error || !@$conn->ping()) {
                    $conn = getFormBuilderDbConn();
                }

                if (!$conn || $conn->connect_error) {
                    return ['status' => 'error', 'message' => 'Localhost MySQL Database connection unavailable'];
                }

                try {
                    $bdRes = callBdApi('form/get', 'GET', ['limit' => 200]);
                    if (empty($bdRes['message']) || !is_array($bdRes['message'])) {
                        return ['status' => 'error', 'message' => 'No form records returned from Brilliant Directories API'];
                    }

                    $syncedCount = 0;
                    $updatedCount = 0;
                    $insertedCount = 0;
                    $verifiedCount = 0;
                    $syncErrors = [];

                    // 1. Pre-clean: Remove any default BD system templates that may have been previously inserted with IDs >= 60
                    $conn->query("DELETE FROM forms WHERE form_id >= 60 AND form_name IN (
                        'profile', 'verify_business', 'digital_products_fields', 'sub_accounts_form',
                        'whmcs_upgrade_account', 'report_post_form', 'whmcs_signup_external', 'member_review',
                        'coupon_fields', 'job_fields', 'password_retrieval', 'soundcloud_fields',
                        'video_fields', 'coming_soon_form', 'discussion_fields', 'unsubscribe_email', 'photo_fields'
                    )");

                    // 2. Pre-clean: Deduplicate forms table by form_name (keep lowest form_id)
                    $conn->query("DELETE f1 FROM forms f1 INNER JOIN forms f2 WHERE f1.form_id > f2.form_id AND LOWER(TRIM(f1.form_name)) = LOWER(TRIM(f2.form_name))");

                    // Preload existing local forms into lookup maps for O(1) performance
                    $localForms = [];
                    $localIds = [];
                    $res = $conn->query("SELECT form_id, form_name, form_title FROM forms");
                    if ($res) {
                        while ($row = $res->fetch_assoc()) {
                            $cleanName = strtolower(trim($row['form_name']));
                            if (!isset($localForms[$cleanName])) {
                                $localForms[$cleanName] = $row;
                            }
                            $localIds[intval($row['form_id'])] = $row['form_name'];
                        }
                        $res->close();
                    }

                    // Prepare UPDATE statement for existing records (Full Settings Two-Way Sync from BD)
                    $stmtUpdate = $conn->prepare(
                        "UPDATE forms SET " .
                        "form_title = ?, short_code = ?, form_table = ?, table_index = ?, form_action = ?, " .
                        "form_class = ?, form_layout = ?, form_action_type = ?, form_email_recipient = ?, " .
                        "form_email_on = ?, email_template = ?, email_admin = ?, email_template_admin = ?, " .
                        "form_style = ?, form_element_id = ?, form_url = ?, form_action_div = ?, form_desc = ?, " .
                        "revision_timestamp = ? " .
                        "WHERE form_id = ?"
                    );

                    // Prepare INSERT with explicit form_id (only for genuine new custom forms from BD with valid form_id)
                    $stmtInsertWithId = $conn->prepare(
                        "INSERT INTO forms (" .
                        "form_id, form_name, form_title, form_desc, form_url, form_target, " .
                        "form_action, form_database, form_table, table_index, form_email_recipient, " .
                        "form_email_on, email_template, email_admin, email_from, email_template_admin, " .
                        "form_class, form_style, form_element_id, short_code, form_layout, " .
                        "trigger_data_flow, data_flow_name, revision_timestamp, form_action_type, form_action_div" .
                        ") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                    );

                    // Prepare verification statement (Requirement 5)
                    $vStmt = $conn->prepare("SELECT form_id, form_name, form_title FROM forms WHERE LOWER(TRIM(form_name)) = ? LIMIT 1");

                    $processedFormNames = [];

                    foreach ($bdRes['message'] as $bForm) {
                        $formName = strtolower(trim($bForm['form_name'] ?? ''));
                        if (empty($formName)) {
                            continue;
                        }

                        // Filter out default BD master templates / system widgets:
                        // Default templates have is_default === true OR empty/null/zero form_id.
                        // Only genuine custom forms (is_default === false and form_id > 0) should be synced into forms table.
                        $isDefault = !empty($bForm['is_default']) && ($bForm['is_default'] === true || $bForm['is_default'] === 'true' || $bForm['is_default'] === 1 || $bForm['is_default'] === '1');
                        $bdId = intval($bForm['form_id'] ?? 0);

                        if ($isDefault || $bdId <= 0) {
                            continue; // Skip master default system forms/widgets completely (prevents hardcoded/default data in forms table)
                        }

                        // Deduplicate: If BD returns duplicate entries for the same form name (e.g. duplicate property_listing), only process once
                        if (isset($processedFormNames[$formName])) {
                            continue;
                        }
                        $processedFormNames[$formName] = true;

                        // Form Nickname -> form_title
                        $formTitle = trim($bForm['form_title'] ?? '');
                        if (empty($formTitle) && !empty($existingLocal['form_title'])) {
                            $formTitle = $existingLocal['form_title'];
                        } elseif (empty($formTitle)) {
                            $formTitle = $formName;
                        }

                        $shortCode = !empty($bForm['short_code']) ? trim($bForm['short_code']) : ('[form=' . $formName . ']');
                        $formDesc = strval($bForm['form_desc'] ?? '');
                        $formUrl = strval($bForm['form_url'] ?? '');
                        $formTarget = strval($bForm['form_target'] ?? '');
                        $formAction = !empty($bForm['form_action']) ? strval($bForm['form_action']) : 'post';
                        $formDatabase = strval($bForm['form_database'] ?? '');
                        $formTable = !empty($bForm['form_table']) ? strval($bForm['form_table']) : 'users_data';
                        $tableIndex = !empty($bForm['table_index']) ? strval($bForm['table_index']) : 'user_id';
                        $formEmailRecipient = strval($bForm['form_email_recipient'] ?? '');
                        $formEmailOn = intval($bForm['form_email_on'] ?? 0);
                        $emailTemplate = strval($bForm['email_template'] ?? '');
                        $emailAdmin = intval($bForm['email_admin'] ?? 0);
                        $emailFrom = strval($bForm['email_from'] ?? '');
                        $emailTemplateAdmin = strval($bForm['email_template_admin'] ?? '');
                        $formClass = !empty($bForm['form_class']) ? strval($bForm['form_class']) : 'form-control';
                        $formStyle = strval($bForm['form_style'] ?? '');
                        $formElementId = strval($bForm['form_element_id'] ?? '');
                        $formLayout = !empty($bForm['form_layout']) ? strval($bForm['form_layout']) : 'bootstrapvertical';
                        $triggerDataFlow = strval($bForm['trigger_data_flow'] ?? '');
                        $dataFlowName = strval($bForm['data_flow_name'] ?? '');
                        $formActionType = !empty($bForm['form_action_type']) ? strval($bForm['form_action_type']) : 'widget';
                        $formActionDiv = strval($bForm['form_action_div'] ?? '');
                        $revisionTimestamp = !empty($bForm['revision_timestamp']) ? strval($bForm['revision_timestamp']) : date('Y-m-d H:i:s');
                        $bdLabelToPlaceholder = isset($bForm['label_to_placeholder']) ? intval($bForm['label_to_placeholder']) : 0;

                        // Check if form already exists in local database by form_name OR by form_id
                        $existingLocal = $localForms[$formName] ?? null;
                        if (!$existingLocal && isset($localIds[$bdId])) {
                            $existingLocal = [
                                'form_id' => $bdId,
                                'form_name' => $localIds[$bdId],
                                'form_title' => $formTitle
                            ];
                        }

                        if ($existingLocal) {
                            // Form already exists locally: update form record to sync title & settings
                            $eId = intval($existingLocal['form_id']);
                            if ($stmtUpdate) {
                                $stmtUpdate->bind_param(
                                    "sssssssssisisssssssi",
                                    $formTitle, $shortCode, $formTable, $tableIndex, $formAction,
                                    $formClass, $formLayout, $formActionType, $formEmailRecipient,
                                    $formEmailOn, $emailTemplate, $emailAdmin, $emailTemplateAdmin,
                                    $formStyle, $formElementId, $formUrl, $formActionDiv, $formDesc,
                                    $revisionTimestamp, $eId
                                );
                                if ($stmtUpdate->execute()) {
                                    $updatedCount++;
                                    // Two-Way Sync: Update form_success_message in users_meta if provided by BD
                                    if (!empty($bForm['form_success_message'])) {
                                        $sMsg = trim((string)$bForm['form_success_message']);
                                        $chkM = $conn->prepare("SELECT meta_id FROM users_meta WHERE `database` = 'forms' AND database_id = ? AND `key` = 'form_success_message' LIMIT 1");
                                        if ($chkM) {
                                            $chkM->bind_param("i", $eId);
                                            $chkM->execute();
                                            $mR = $chkM->get_result();
                                            if ($mR && ($mRow = $mR->fetch_assoc())) {
                                                $metaId = (int)$mRow['meta_id'];
                                                $updM = $conn->prepare("UPDATE users_meta SET value = ?, revision_timestamp = NOW() WHERE meta_id = ?");
                                                if ($updM) {
                                                    $updM->bind_param("si", $sMsg, $metaId);
                                                    $updM->execute();
                                                    $updM->close();
                                                }
                                            } else {
                                                $insM = $conn->prepare("INSERT INTO users_meta (`database`, database_id, `key`, value, date_added, revision_timestamp) VALUES ('forms', ?, 'form_success_message', ?, NOW(), NOW())");
                                                if ($insM) {
                                                    $insM->bind_param("is", $eId, $sMsg);
                                                    $insM->execute();
                                                    $insM->close();
                                                }
                                            }
                                            $chkM->close();
                                        }
                                    }

                                    // Two-Way Sync: Update label_to_placeholder in users_meta
                                    $chkPM = $conn->prepare("SELECT meta_id FROM users_meta WHERE `database` = 'forms' AND database_id = ? AND `key` = 'label_to_placeholder' LIMIT 1");
                                    if ($chkPM) {
                                        $chkPM->bind_param("i", $eId);
                                        $chkPM->execute();
                                        $pmR = $chkPM->get_result();
                                        $pValStr = (string)$bdLabelToPlaceholder;
                                        if ($pmR && ($pmRow = $pmR->fetch_assoc())) {
                                            $metaId = (int)$pmRow['meta_id'];
                                            $updPM = $conn->prepare("UPDATE users_meta SET value = ?, revision_timestamp = NOW() WHERE meta_id = ?");
                                            if ($updPM) {
                                                $updPM->bind_param("si", $pValStr, $metaId);
                                                $updPM->execute();
                                                $updPM->close();
                                            }
                                        } else {
                                            $insPM = $conn->prepare("INSERT INTO users_meta (`database`, database_id, `key`, value, date_added, revision_timestamp) VALUES ('forms', ?, 'label_to_placeholder', ?, NOW(), NOW())");
                                            if ($insPM) {
                                                $insPM->bind_param("is", $eId, $pValStr);
                                                $insPM->execute();
                                                $insPM->close();
                                            }
                                        }
                                        $chkPM->close();
                                    }
                                } else {
                                    $syncErrors[] = "Failed to update $formName: " . $stmtUpdate->error;
                                }
                            }
                        } else {
                            // Genuine new custom form created directly in Brilliant Directories: insert with explicit BD ID
                            $insertedId = 0;
                            if ($bdId > 0 && !isset($localIds[$bdId])) {
                                if ($stmtInsertWithId) {
                                    $stmtInsertWithId->bind_param(
                                        "issssssssssisissssssssssss",
                                        $bdId, $formName, $formTitle, $formDesc, $formUrl, $formTarget,
                                        $formAction, $formDatabase, $formTable, $tableIndex, $formEmailRecipient,
                                        $formEmailOn, $emailTemplate, $emailAdmin, $emailFrom, $emailTemplateAdmin,
                                        $formClass, $formStyle, $formElementId, $shortCode, $formLayout,
                                        $triggerDataFlow, $dataFlowName, $revisionTimestamp, $formActionType, $formActionDiv
                                    );
                                    if ($stmtInsertWithId->execute()) {
                                        $insertedId = $stmtInsertWithId->insert_id ?: $bdId;
                                        $localIds[$insertedId] = $formName;
                                        $insertedCount++;
                                    } else {
                                        $syncErrors[] = "InsertWithId failed for $formName: " . $stmtInsertWithId->error;
                                    }
                                }
                            }

                            if ($insertedId > 0) {
                                $localForms[$formName] = [
                                    'form_id' => $insertedId,
                                    'form_name' => $formName,
                                    'form_title' => $formTitle
                                ];
                            }
                        }

                        // Requirement 5: Permanent Save Verification directly in MySQL Database
                        if ($vStmt) {
                            $vStmt->bind_param("s", $formName);
                            $vStmt->execute();
                            $vRes = $vStmt->get_result();
                            $vRow = $vRes ? $vRes->fetch_assoc() : null;
                            if ($vRow && !empty($vRow['form_id']) && trim((string)$vRow['form_title']) === trim((string)$formTitle)) {
                                $verifiedCount++;
                            } else {
                                $syncErrors[] = "Database verification check failed for form: $formName";
                            }
                        }

                        $syncedCount++;
                    }

                    // Collect active custom form names and IDs from Brilliant Directories API response
                    $bdFormNames = [];
                    $bdFormIds = [];
                    foreach ($bdRes['message'] as $b) {
                        $bIsDef = !empty($b['is_default']) && ($b['is_default'] === true || $b['is_default'] === 'true' || $b['is_default'] === 1 || $b['is_default'] === '1');
                        $bId = intval($b['form_id'] ?? 0);
                        if ($bIsDef || $bId <= 0) {
                            continue; // Skip master default templates
                        }
                        $bName = strtolower(trim($b['form_name'] ?? ''));
                        if ($bName !== '') {
                            $bdFormNames[$bName] = true;
                        }
                        $bdFormIds[$bId] = true;
                    }

                    // Requirement 2: Prune forms from localhost database that were deleted directly from Brilliant Directories
                    $deletedFromLocalCount = 0;
                    $deletedFormsList = [];
                    foreach ($localForms as $lfName => $lfRow) {
                        $locId = intval($lfRow['form_id'] ?? 0);
                        if (!isset($bdFormNames[$lfName]) && (!isset($bdFormIds[$locId]) || $locId <= 0)) {
                            $delId = intval($lfRow['form_id']);
                            $rawName = $lfRow['form_name'];

                            $conn->query("DELETE FROM forms WHERE form_id = " . intval($delId) . " OR form_name = '" . $conn->real_escape_string($rawName) . "'");
                            $conn->query("DELETE FROM form_fields WHERE form_name = '" . $conn->real_escape_string($rawName) . "'");

                            $deletedFromLocalCount++;
                            $deletedFormsList[] = $rawName;
                        }
                    }

                    // Post-clean: Deduplicate forms table by form_name (keep lowest form_id)
                    $conn->query("DELETE f1 FROM forms f1 INNER JOIN forms f2 WHERE f1.form_id > f2.form_id AND LOWER(TRIM(f1.form_name)) = LOWER(TRIM(f2.form_name))");

                    if ($stmtUpdate) $stmtUpdate->close();
                    if ($stmtInsertWithId) $stmtInsertWithId->close();
                    if ($vStmt) $vStmt->close();

                    return [
                        'status' => 'success',
                        'synced_count' => $syncedCount,
                        'inserted_new' => $insertedCount,
                        'updated_existing' => $updatedCount,
                        'deleted_count' => $deletedFromLocalCount,
                        'deleted_forms' => $deletedFormsList,
                        'verified_in_db' => $verifiedCount,
                        'errors' => $syncErrors
                    ];
                } catch (Throwable $e) {
                    error_log("syncFormsFromBrilliantDirectories error: " . $e->getMessage());
                    return ['status' => 'error', 'message' => $e->getMessage()];
                }
            }
        }

        // =========================================================================
        // Handle AJAX Sync Forms from Brilliant Directories into Localhost
        // =========================================================================
        $reqAction = $_GET['action'] ?? $_POST['action'] ?? '';
        if (empty($reqAction)) {
            $rawInputCheck = @file_get_contents('php://input');
            if (!empty($rawInputCheck)) {
                $jsonInput = @json_decode($rawInputCheck, true);
                if (is_array($jsonInput) && !empty($jsonInput['action'])) {
                    $reqAction = $jsonInput['action'];
                }
            }
        }

        if (in_array($reqAction, ['get_forms', 'list_forms'], true)) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            $apiForms = [];
            $res = $conn->query("SELECT form_id, form_name, form_title, short_code, revision_timestamp FROM forms ORDER BY form_id ASC");
            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $apiForms[] = [
                        'form_id'            => (int)$r['form_id'],
                        'form_name'          => (string)$r['form_name'],
                        'form_title'         => (string)($r['form_title'] ?? ''),
                        'short_code'         => (string)($r['short_code'] ?? ''),
                        'revision_timestamp' => (string)($r['revision_timestamp'] ?? '')
                    ];
                }
                $res->close();
            }
            echo json_encode(['status' => 'success', 'forms' => $apiForms]);
            exit;
        }

        if (in_array($reqAction, ['sync_from_bd', 'sync_bd', 'sync_forms_from_bd'], true)) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }

            $syncResult = syncFormsFromBrilliantDirectories($conn);

            // Fetch fresh list of forms from database table `forms`
            $freshForms = [];
            $res = $conn->query("SELECT form_id, form_name, form_title, short_code, revision_timestamp FROM forms ORDER BY form_id ASC");
            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $freshForms[] = [
                        'form_id'            => (int)$r['form_id'],
                        'form_name'          => (string)$r['form_name'],
                        'form_title'         => (string)($r['form_title'] ?? ''),
                        'short_code'         => (string)($r['short_code'] ?? ''),
                        'revision_timestamp' => (string)($r['revision_timestamp'] ?? '')
                    ];
                }
                $res->close();
            }

            if (($syncResult['status'] ?? '') === 'error') {
                echo json_encode([
                    'status' => 'error',
                    'message' => $syncResult['message'] ?? 'Failed to synchronize with Brilliant Directories.',
                    'sync_details' => $syncResult,
                    'forms' => $freshForms
                ]);
            } else {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Forms successfully synchronized from Brilliant Directories into localhost database!',
                    'sync_details' => $syncResult,
                    'forms' => $freshForms
                ]);
            }
            exit;
        }

        // =========================================================================
        // Handle AJAX Delete Form from Brilliant Directories & Localhost Databases
        // =========================================================================
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (
            in_array($reqAction, ['delete_form', 'delete_forms', 'form_delete'], true) ||
            (isset($_GET['action']) && in_array($_GET['action'], ['delete_form', 'delete_forms', 'form_delete'], true)) ||
            (isset($_POST['action']) && in_array($_POST['action'], ['delete_form', 'delete_forms', 'form_delete'], true))
        )) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }

            $rawInput = @file_get_contents('php://input');
            $postData = $_POST;
            if (!empty($rawInput)) {
                $decoded = @json_decode($rawInput, true);
                if (is_array($decoded)) {
                    $postData = array_merge($postData, $decoded);
                }
            }

            $targetIds = [];
            $targetNames = [];

            if (!empty($postData['form_id'])) {
                $targetIds[] = intval($postData['form_id']);
            }
            if (!empty($_GET['form_id'])) {
                $targetIds[] = intval($_GET['form_id']);
            }
            if (!empty($postData['form_ids']) && is_array($postData['form_ids'])) {
                foreach ($postData['form_ids'] as $tid) {
                    $tInt = intval($tid);
                    if ($tInt > 0) $targetIds[] = $tInt;
                }
            }

            if (!empty($postData['form_name'])) {
                $targetNames[] = trim($postData['form_name']);
            }
            if (!empty($_GET['form_name'])) {
                $targetNames[] = trim($_GET['form_name']);
            }
            if (!empty($postData['form_names']) && is_array($postData['form_names'])) {
                foreach ($postData['form_names'] as $tn) {
                    $tnStr = trim($tn);
                    if ($tnStr !== '') $targetNames[] = $tnStr;
                }
            }

            $targetIds = array_unique(array_filter($targetIds));
            $targetNames = array_unique(array_filter($targetNames));

            if (empty($targetIds) && empty($targetNames)) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'No valid form ID or form name provided for deletion.'
                ]);
                exit;
            }

            // Pre-fetch BD forms to map names to actual Brilliant Directories form_ids
            $bdFormsMap = [];
            if (function_exists('callBdApi')) {
                try {
                    $bdRes = callBdApi('form/get', 'GET', ['limit' => 200]);
                    if (!empty($bdRes['message']) && is_array($bdRes['message'])) {
                        foreach ($bdRes['message'] as $b) {
                            $bName = strtolower(trim($b['form_name'] ?? ''));
                            if ($bName !== '') {
                                $bdFormsMap[$bName] = intval($b['form_id'] ?? 0);
                            }
                        }
                    }
                } catch (Throwable $e) {
                    error_log("BD API fetch during delete error: " . $e->getMessage());
                }
            }

            // Look up matching local forms
            $formsToDelete = [];
            $whereParts = [];
            if (!empty($targetIds)) {
                $whereParts[] = "form_id IN (" . implode(',', array_map('intval', $targetIds)) . ")";
            }
            if (!empty($targetNames)) {
                $escapedNames = array_map(function($n) use ($conn) {
                    return "'" . $conn->real_escape_string($n) . "'";
                }, $targetNames);
                $whereParts[] = "form_name IN (" . implode(',', $escapedNames) . ")";
            }

            if (!empty($whereParts)) {
                $res = $conn->query("SELECT form_id, form_name, form_title FROM forms WHERE " . implode(' OR ', $whereParts));
                if ($res) {
                    while ($r = $res->fetch_assoc()) {
                        $formsToDelete[] = $r;
                    }
                    $res->close();
                }
            }

            // If not found in local DB (or only provided name/id), construct items
            if (empty($formsToDelete)) {
                foreach ($targetNames as $tn) {
                    $formsToDelete[] = ['form_id' => 0, 'form_name' => $tn, 'form_title' => $tn];
                }
                foreach ($targetIds as $tid) {
                    $formsToDelete[] = ['form_id' => $tid, 'form_name' => '', 'form_title' => "Form #$tid"];
                }
            }

            $bdDeleteCount = 0;
            $localDeleteCount = 0;
            $delErrors = [];

            foreach ($formsToDelete as $formItem) {
                $locId = intval($formItem['form_id'] ?? 0);
                $rawName = trim($formItem['form_name'] ?? '');
                $lowerName = strtolower($rawName);

                // 1. Requirement 1: Delete from Brilliant Directories database via API
                if (function_exists('callBdApi')) {
                    $targetBdId = 0;
                    if ($lowerName !== '' && isset($bdFormsMap[$lowerName]) && $bdFormsMap[$lowerName] > 0) {
                        $targetBdId = $bdFormsMap[$lowerName];
                    } elseif ($locId > 0) {
                        $targetBdId = $locId;
                    }

                    if ($targetBdId > 0) {
                        try {
                            $bdDelParams = ['form_id' => $targetBdId];
                            if ($rawName !== '') {
                                $bdDelParams['form_name'] = $rawName;
                            }
                            $bdDelRes = callBdApi('form/delete', 'DELETE', $bdDelParams);
                            if (!empty($bdDelRes['status']) && $bdDelRes['status'] === 'success') {
                                $bdDeleteCount++;
                            } elseif (!empty($bdDelRes['message'])) {
                                if (stripos($bdDelRes['message'], 'not found') === false && stripos($bdDelRes['message'], 'cannot be delete') === false) {
                                    $delErrors[] = "BD API: " . $bdDelRes['message'];
                                }
                            }
                        } catch (Throwable $e) {
                            $delErrors[] = "BD API delete error for $rawName: " . $e->getMessage();
                        }
                    }
                }

                // 2. Requirement 1: Delete from Localhost Database
                if ($locId > 0 || $rawName !== '') {
                    $sqlDel = "DELETE FROM forms WHERE 1=0";
                    if ($locId > 0) {
                        $sqlDel .= " OR form_id = " . intval($locId);
                    }
                    if ($rawName !== '') {
                        $sqlDel .= " OR form_name = '" . $conn->real_escape_string($rawName) . "'";
                    }
                    if ($conn->query($sqlDel)) {
                        $localDeleteCount += $conn->affected_rows;
                    } else {
                        $delErrors[] = "Localhost DB delete error for $rawName: " . $conn->error;
                    }

                    // Delete associated fields from form_fields table
                    if ($rawName !== '') {
                        $conn->query("DELETE FROM form_fields WHERE form_name = '" . $conn->real_escape_string($rawName) . "'");
                    }
                }
            }

            // Flush BD Cache
            if (function_exists('callBdApi') && $bdDeleteCount > 0) {
                @callBdApi('/cache/refresh', 'POST', ['scope' => 'all']);
            }

            // Fetch fresh list of forms from database table `forms`
            $freshForms = [];
            $res = $conn->query("SELECT form_id, form_name, form_title, short_code, revision_timestamp FROM forms ORDER BY form_id ASC");
            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $freshForms[] = [
                        'form_id'            => (int)$r['form_id'],
                        'form_name'          => (string)$r['form_name'],
                        'form_title'         => (string)($r['form_title'] ?? ''),
                        'short_code'         => (string)($r['short_code'] ?? ''),
                        'revision_timestamp' => (string)($r['revision_timestamp'] ?? '')
                    ];
                }
                $res->close();
            }

            echo json_encode([
                'status' => 'success',
                'message' => 'Form deleted successfully from Brilliant Directories and localhost databases!',
                'deleted_count' => $localDeleteCount,
                'bd_deleted_count' => $bdDeleteCount,
                'forms' => $freshForms,
                'errors' => $delErrors
            ]);
            exit;
        }

        // =========================================================================
        // Handle AJAX Create New Form with Two-Way BD API & Localhost Database Sync
        // =========================================================================
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ((isset($_GET['action']) && $_GET['action'] === 'create_form') || (isset($_POST['action']) && $_POST['action'] === 'create_form'))) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            
            $rawInput = file_get_contents('php://input');
            $postData = $_POST;
            if (!empty($rawInput)) {
                $decoded = json_decode($rawInput, true);
                if (is_array($decoded)) {
                    $postData = array_merge($postData, $decoded);
                }
            }

            // Form Nickname -> form_title
            $formTitle = trim($postData['form_title'] ?? $postData['name'] ?? '');
            // Form Variable Name -> form_name
            $formName  = strtolower(trim($postData['form_name'] ?? $postData['slug'] ?? ''));
            $formName  = preg_replace('/[^a-z0-9_]/', '_', $formName);
            $formName  = trim($formName, '_');

            if (empty($formTitle) || empty($formName)) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Both Form Nickname (form_title) and Form Variable Name (form_name) are required.'
                ]);
                exit;
            }

            // 1. Two-Way Sync Step 1: Check & Sync with Brilliant Directories API
            $bdFormId = 0;
            $existingBdForm = null;
            if (function_exists('callBdApi')) {
                try {
                    $bdList = callBdApi('form/get', 'GET', ['limit' => 200]);
                    if (!empty($bdList['message']) && is_array($bdList['message'])) {
                        foreach ($bdList['message'] as $bForm) {
                            if (($bForm['form_name'] ?? '') === $formName) {
                                $existingBdForm = $bForm;
                                $bdFormId = intval($bForm['form_id'] ?? 0);
                                break;
                            }
                        }
                    }

                    if ($existingBdForm) {
                        // Avoid duplicates in BD: update form_title if existing
                        callBdApi('form/update', 'PUT', [
                            'form_id' => $bdFormId,
                            'form_name' => $formName,
                            'form_title' => $formTitle
                        ]);
                    } else {
                        // Create form record in BD
                        $bdRes = callBdApi('form/create', 'POST', [
                            'form_name' => $formName,
                            'form_title' => $formTitle
                        ]);
                        if (!empty($bdRes['message']['form_id'])) {
                            $bdFormId = intval($bdRes['message']['form_id']);
                        }
                    }
                } catch (Throwable $e) {
                    error_log('BD API form creation exception: ' . $e->getMessage());
                }
            }

            // 2. Two-Way Sync Step 2: Check & Sync with Localhost MySQL Database
            $localFormId = 0;
            $shortCode = '[form=' . $formName . ']';
            
            // Check if form already exists in local forms table to prevent duplicate records
            $chkStmt = $conn->prepare("SELECT form_id FROM forms WHERE form_name = ? LIMIT 1");
            if ($chkStmt) {
                $chkStmt->bind_param("s", $formName);
                $chkStmt->execute();
                $chkRes = $chkStmt->get_result();
                if ($chkRow = $chkRes->fetch_assoc()) {
                    $localFormId = intval($chkRow['form_id']);
                }
                $chkStmt->close();
            }

            if ($localFormId > 0) {
                // Form exists locally: update form_title to prevent duplicates
                $updStmt = $conn->prepare("UPDATE forms SET form_title = ?, revision_timestamp = NOW() WHERE form_id = ?");
                if ($updStmt) {
                    $updStmt->bind_param("si", $formTitle, $localFormId);
                    $updStmt->execute();
                    $updStmt->close();
                }
            } else {
                // Form does not exist locally: insert new record
                if ($bdFormId > 0) {
                    $insStmt = $conn->prepare("INSERT INTO forms (form_id, form_name, form_title, form_desc, form_url, form_target, form_action, form_database, form_table, table_index, form_email_recipient, form_email_on, email_template, email_admin, email_from, email_template_admin, form_class, form_style, form_element_id, short_code, form_layout, trigger_data_flow, data_flow_name, form_action_type, form_action_div) VALUES (?, ?, ?, '', '', '', '', '', 'users_data', 'user_id', '', 0, '', 0, '', '', 'form-control', '', '', ?, 'bootstrapvertical', '', '', 'default', '') ON DUPLICATE KEY UPDATE form_title = VALUES(form_title)");
                    if ($insStmt) {
                        $insStmt->bind_param("isss", $bdFormId, $formName, $formTitle, $shortCode);
                        $insStmt->execute();
                        $localFormId = $insStmt->insert_id ?: $bdFormId;
                        $insStmt->close();
                    }
                } else {
                    $insStmt = $conn->prepare("INSERT INTO forms (form_name, form_title, form_desc, form_url, form_target, form_action, form_database, form_table, table_index, form_email_recipient, form_email_on, email_template, email_admin, email_from, email_template_admin, form_class, form_style, form_element_id, short_code, form_layout, trigger_data_flow, data_flow_name, form_action_type, form_action_div) VALUES (?, ?, '', '', '', '', '', 'users_data', 'user_id', '', 0, '', 0, '', '', 'form-control', '', '', ?, 'bootstrapvertical', '', '', 'default', '')");
                    if ($insStmt) {
                        $insStmt->bind_param("sss", $formName, $formTitle, $shortCode);
                        $insStmt->execute();
                        $localFormId = $insStmt->insert_id;
                        $insStmt->close();
                    }
                }
            }

            // Step 3: Initialize 9 Default Fields for New Form (idempotent, protects existing forms)
            if (function_exists('initializeDefaultFormFields')) {
                initializeDefaultFormFields($conn, $formName);
            }

            // Step 4: Two-Way Sync Step 3: Synchronize Form Fields from Localhost to Brilliant Directories API
            $bdFieldsSynced = 0;
            $bdFieldErrors = [];
            $isBrandNewBdForm = ($existingBdForm === null);

            if ($bdFormId > 0 && function_exists('callBdApi') && defined('BD_API_KEY') && !empty(BD_API_KEY)) {
                // If form already existed in BD prior to this request, do NOT call form_fields/create (prevents duplicates on re-runs)
                if (!$isBrandNewBdForm) {
                    $bdFieldsSynced = 9;
                } else {
                    $fQuery = $conn->prepare("SELECT * FROM form_fields WHERE form_name = ? ORDER BY field_order ASC");
                    if ($fQuery) {
                        $fQuery->bind_param("s", $formName);
                        $fQuery->execute();
                        $fRes = $fQuery->get_result();
                        while ($fRow = $fRes->fetch_assoc()) {
                            $localFid = (int)$fRow['field_id'];
                            $fPayload = [
                                'form_id'           => $bdFormId,
                                'form_name'         => $formName,
                                'field_type'        => $fRow['field_type'] ?? 'Textbox',
                                'field_text'        => $fRow['field_text'] ?? '',
                                'field_name'        => $fRow['field_name'] ?? '',
                                'field_required'    => !empty($fRow['field_required']) ? 1 : 0,
                                'field_order'       => (int)($fRow['field_order'] ?? 1),
                                'field_placeholder' => $fRow['field_placeholder'] ?? '',
                                'field_sdesc'       => $fRow['field_sdesc'] ?? '',
                                'field_ldesc'       => $fRow['field_ldesc'] ?? '',
                                'input_class'       => $fRow['input_class'] ?? 'form-control',
                                'display_class'     => $fRow['display_class'] ?? '',
                                'default_value'     => $fRow['default_value'] ?? '',
                                'field_display_view'=> isset($fRow['field_display_view']) ? (int)$fRow['field_display_view'] : 1,
                                'field_input_view'  => isset($fRow['field_input_view']) ? (int)$fRow['field_input_view'] : 1,
                                'field_grid_view'   => isset($fRow['field_grid_view']) ? (int)$fRow['field_grid_view'] : 1,
                                'field_email_view'  => isset($fRow['field_email_view']) ? (int)$fRow['field_email_view'] : 1,
                                'field_search_view' => isset($fRow['field_search_view']) ? (int)$fRow['field_search_view'] : 0,
                                'field_options'     => $fRow['field_options'] ?? '',
                                'json_meta'         => $fRow['json_meta'] ?? ''
                            ];

                            // Create the field in Brilliant Directories
                            $bdFieldRes = callBdApi('form_fields/create', 'POST', $fPayload);
                            if (!empty($bdFieldRes['status']) && $bdFieldRes['status'] === 'success') {
                                $bdFieldsSynced++;
                                $assignedBdFieldId = intval($bdFieldRes['message']['field_id'] ?? 0);
                                if ($assignedBdFieldId > 0 && $assignedBdFieldId !== $localFid) {
                                    // Check if $assignedBdFieldId is already taken in local form_fields to prevent unique key violation
                                    $chkDup = $conn->prepare("SELECT field_id FROM form_fields WHERE field_id = ? LIMIT 1");
                                    if ($chkDup) {
                                        $chkDup->bind_param("i", $assignedBdFieldId);
                                        $chkDup->execute();
                                        $dupRes = $chkDup->get_result();
                                        $isTaken = ($dupRes && $dupRes->num_rows > 0);
                                        $chkDup->close();
                                        if (!$isTaken) {
                                            $updFld = $conn->prepare("UPDATE form_fields SET field_id = ? WHERE field_id = ? AND form_name = ?");
                                            if ($updFld) {
                                                $updFld->bind_param("iis", $assignedBdFieldId, $localFid, $formName);
                                                $updFld->execute();
                                                $updFld->close();
                                            }
                                        } else {
                                            // If assigned BD ID is already taken locally, preserve BD mapping in json_meta
                                            $metaArr = !empty($fRow['json_meta']) ? (json_decode($fRow['json_meta'], true) ?: []) : [];
                                            $metaArr['bd_field_id'] = $assignedBdFieldId;
                                            $metaJson = json_encode($metaArr);
                                            $updFld = $conn->prepare("UPDATE form_fields SET json_meta = ? WHERE field_id = ? AND form_name = ?");
                                            if ($updFld) {
                                                $updFld->bind_param("sis", $metaJson, $localFid, $formName);
                                                $updFld->execute();
                                                $updFld->close();
                                            }
                                        }
                                    }
                                }
                            } else {
                                $bdFieldErrors[] = 'Field order #' . ($fRow['field_order'] ?? 1) . ': ' . ($bdFieldRes['message'] ?? 'API create error');
                            }
                        }
                        $fQuery->close();
                    }

                    if ($bdFieldsSynced > 0) {
                        @callBdApi('/cache/refresh', 'POST', ['scope' => 'all']);
                    }
                }
            }

            // Query the newly initialized / existing fields for this form
            $uiFields = [];
            $fldStmt = $conn->prepare("SELECT * FROM form_fields WHERE form_name = ? ORDER BY field_order ASC");
            if ($fldStmt) {
                $fldStmt->bind_param("s", $formName);
                $fldStmt->execute();
                $fldRes = $fldStmt->get_result();
                while ($fRow = $fldRes->fetch_assoc()) {
                    $uiFields[] = parseFieldRowToUi($fRow, $typeMap);
                }
                $fldStmt->close();
            }

            // Return clean JSON response with form and default fields
            echo json_encode([
                'status' => 'success',
                'message' => 'Form created and synchronized successfully with localhost database and Brilliant Directories!',
                'form' => [
                    'id' => $localFormId ?: ($bdFormId ?: time()),
                    'form_id' => $localFormId ?: ($bdFormId ?: time()),
                    'form_name' => $formName,
                    'form_title' => $formTitle,
                    'name' => $formTitle,
                    'shortcode' => $shortCode,
                    'lastUpdate' => date('m/d/Y'),
                    'bd_synced' => ($bdFormId > 0 && $bdFieldsSynced > 0),
                    'bd_fields_synced' => $bdFieldsSynced,
                    'fields' => $uiFields
                ]
            ]);
            exit;
        }

        // =========================================================================
        // Handle AJAX Get Form Fields Dynamically for any Form
        // =========================================================================
        if (isset($_GET['action']) && $_GET['action'] === 'get_form_fields') {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }

            $reqId = intval($_GET['form_id'] ?? $_GET['id'] ?? 0);
            $reqName = strtolower(trim($_GET['form_name'] ?? ''));

            $targetFormName = '';
            if (!empty($reqName) && $reqName !== 'undefined' && $reqName !== 'null') {
                $targetFormName = $reqName;
            } elseif ($reqId > 0) {
                $fStmt = $conn->prepare("SELECT form_name FROM forms WHERE form_id = ? LIMIT 1");
                if ($fStmt) {
                    $fStmt->bind_param("i", $reqId);
                    $fStmt->execute();
                    $fRes = $fStmt->get_result();
                    if ($fRow = $fRes->fetch_assoc()) {
                        $targetFormName = (string)$fRow['form_name'];
                    }
                    $fStmt->close();
                }
            }

            $fields = [];
            if (!empty($targetFormName)) {
                $fldStmt = $conn->prepare("SELECT * FROM form_fields WHERE form_name = ? ORDER BY field_order ASC");
                if ($fldStmt) {
                    $fldStmt->bind_param("s", $targetFormName);
                    $fldStmt->execute();
                    $fldRes = $fldStmt->get_result();
                    while ($row = $fldRes->fetch_assoc()) {
                        $fields[] = parseFieldRowToUi($row, $typeMap);
                    }
                    $fldStmt->close();
                }
            }

            echo json_encode([
                'status' => 'success',
                'form_id' => $reqId,
                'form_name' => $targetFormName,
                'fields' => $fields
            ]);
            exit;
        }

        // Handle AJAX save form fields (with full Validation, Clone & Delete persistence)
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ((isset($_GET['action']) && $_GET['action'] === 'save_form_fields') || (isset($_POST['action']) && $_POST['action'] === 'save_form_fields') || !empty($_POST['field_type']) || !empty($_POST['fields_json']))) {
            $isAjax = (isset($_GET['action']) && $_GET['action'] === 'save_form_fields') || (isset($_POST['action']) && $_POST['action'] === 'save_form_fields') || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_POST['fields_json']);
            if ($isAjax) {
                header('Content-Type: application/json');
            }

            $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
            if (!empty($_SESSION['csrf_token']) && !empty($csrfToken) && !hash_equals($_SESSION['csrf_token'], (string)$csrfToken)) {
                echo json_encode(['status' => 'error', 'message' => 'Security check failed: Invalid CSRF token.']);
                exit;
            }
            // Release PHP session lock before DB/API work so parallel requests never block
            if (session_status() === PHP_SESSION_ACTIVE) {
                @session_write_close();
            }

            $rawInput = file_get_contents('php://input');
            $data = null;
            if (!empty($rawInput) && (strpos(trim($rawInput), '{') === 0 || strpos(trim($rawInput), '[') === 0)) {
                $data = json_decode($rawInput, true);
            }
            if (empty($data) && !empty($_POST['fields_json'])) {
                $data = ['fields' => json_decode($_POST['fields_json'], true)];
            }

            $targetForm = !empty($_POST['form_name']) ? $_POST['form_name'] : (!empty($_GET['form_name']) ? $_GET['form_name'] : (!empty($data['form_name']) ? $data['form_name'] : (!empty($formName) ? $formName : 'contact_form')));

            $resolvedBdFormId = 0;
            $fIdStmt = $conn->prepare("SELECT form_id FROM forms WHERE LOWER(TRIM(form_name)) = LOWER(TRIM(?)) LIMIT 1");
            if ($fIdStmt) {
                $fIdStmt->bind_param("s", $targetForm);
                $fIdStmt->execute();
                $fIdRes = $fIdStmt->get_result();
                if ($fIdRow = $fIdRes->fetch_assoc()) {
                    $resolvedBdFormId = intval($fIdRow['form_id']);
                }
                $fIdStmt->close();
            }

            $fieldTypes = $_POST['field_type'] ?? [];
            $fieldLabels = $_POST['field_text'] ?? [];
            $fieldNames = $_POST['field_name'] ?? [];
            $fieldRequired = $_POST['field_required'] ?? [];
            $fieldPlaceholders = $_POST['field_placeholder'] ?? [];
            $fieldLdesc = $_POST['field_ldesc'] ?? [];
            $defaultValues = $_POST['default_value'] ?? [];
            $inputClasses = $_POST['input_class'] ?? [];
            $inputDivIds = $_POST['input_div_id'] ?? [];
            $fieldInputViews = $_POST['field_input_view'] ?? [];
            $inputViewLabels = $_POST['input_view_label'] ?? [];
            $fieldDisplayViews = $_POST['field_display_view'] ?? [];
            $displayViewLabels = $_POST['display_view_label'] ?? [];
            $fieldSearchViews = $_POST['field_search_view'] ?? [];
            $fieldEmailViews = $_POST['field_email_view'] ?? [];
            $emailViewLabels = $_POST['email_view_label'] ?? [];
            $fieldGridViews = $_POST['field_grid_view'] ?? [];
            $gridViewLabels = $_POST['grid_view_label'] ?? [];
            $adminOnlyViews = $_POST['field_input_view_admin_only'] ?? [];

            // Fallback if raw JSON fields were sent instead of $_POST arrays
            if (empty($fieldTypes) && !empty($data['fields'])) {
                foreach ($data['fields'] as $fld) {
                    $fId = !empty($fld['db_id']) ? $fld['db_id'] : (!empty($fld['field_id']) ? $fld['field_id'] : (preg_match('/^fld_(\d+)$/', $fld['id'] ?? '', $m) ? $m[1] : ($fld['id'] ?? '')));
                    $fieldTypes[$fId] = $fld['type'] ?? ($fld['field_type'] ?? 'Textbox');
                    $fieldLabels[$fId] = $fld['label'] ?? ($fld['field_text'] ?? '');
                    $fieldNames[$fId] = $fld['variable'] ?? ($fld['field_name'] ?? '');
                    $fieldRequired[$fId] = !empty($fld['required']) ? 1 : (!empty($fld['field_required']) ? 1 : 0);
                    $fieldPlaceholders[$fId] = $fld['placeholder'] ?? ($fld['field_placeholder'] ?? '');
                    $fieldLdesc[$fId] = $fld['helpText'] ?? ($fld['field_ldesc'] ?? '');
                    $defaultValues[$fId] = $fld['defaultValue'] ?? ($fld['default_value'] ?? '');
                    $inputClasses[$fId] = $fld['cssClass'] ?? ($fld['input_class'] ?? 'form-control');
                    $inputDivIds[$fId] = $fld['outerId'] ?? ($fld['input_div_id'] ?? '');
                    $fieldInputViews[$fId] = !empty($fld['display']['inputView']) ? 1 : (!empty($fld['field_input_view']) ? 1 : 0);
                    $inputViewLabels[$fId] = $fld['display']['altInput'] ?? ($fld['input_view_label'] ?? '');
                    $fieldDisplayViews[$fId] = !empty($fld['display']['displayView']) ? 1 : (!empty($fld['field_display_view']) ? 1 : 0);
                    $displayViewLabels[$fId] = $fld['display']['altDisplay'] ?? ($fld['display_view_label'] ?? '');
                    $fieldSearchViews[$fId] = !empty($fld['display']['leadPreviews']) ? 1 : (!empty($fld['field_search_view']) ? 1 : 0);
                    $fieldEmailViews[$fId] = !empty($fld['display']['includeInEmails']) ? 1 : (!empty($fld['field_email_view']) ? 1 : 0);
                    $emailViewLabels[$fId] = $fld['display']['altEmail'] ?? ($fld['email_view_label'] ?? '');
                    $fieldGridViews[$fId] = !empty($fld['display']['tableView']) ? 1 : (!empty($fld['field_grid_view']) ? 1 : 0);
                    $gridViewLabels[$fId] = $fld['display']['altTable'] ?? ($fld['grid_view_label'] ?? '');
                    $adminOnlyViews[$fId] = !empty($fld['display']['adminOnly']) ? 1 : (!empty($fld['admin_only']) ? 1 : 0);
                }
            }

            $savedCount = 0;
            $skippedUnchangedCount = 0;
            $bdSyncCount = 0;
            $bdApiCallCount = 0;
            $bdApiBreakdown = ['get' => 0, 'create' => 0, 'update' => 0, 'delete' => 0, 'cache_refresh' => 0];
            $bdApiDownInBatch = false;
            $bdSyncErrors = [];
            $fieldsMap = [];
            $keptFieldDbIds = [];
            $queuedOrderOnlyUpdates = [];
            $needsSingleCacheRefresh = false;
            $bdManagedForms = ['whmcs_signup_paid', 'signup_free', 'contact_form', 'about', 'member_contact_details', 'member_listing_details', 'event_fields', 'property_listing', 'bootstrap_get_match'];
            $isBdManagedForm = (in_array($targetForm, $bdManagedForms, true) || $resolvedBdFormId > 0);
            $remoteFieldsCache = null;
            $remoteFieldsFetched = false;
            $pendingDeletesFile = __DIR__ . '/form_sync_pending_deletes.json';
            $newlyQueuedDeleteKeys = [];
            $loadPendingDeletes = function() use ($pendingDeletesFile): array {
                if (!is_file($pendingDeletesFile)) return [];
                $fp = @fopen($pendingDeletesFile, 'r');
                if (!$fp) return [];
                @flock($fp, LOCK_SH);
                $raw = stream_get_contents($fp);
                @flock($fp, LOCK_UN);
                @fclose($fp);
                $arr = $raw ? json_decode($raw, true) : [];
                return is_array($arr) ? $arr : [];
            };
            $updatePendingDeletes = function(callable $mutator) use ($pendingDeletesFile): array {
                $fp = @fopen($pendingDeletesFile, 'c+');
                if (!$fp) return [];
                $result = [];
                if (@flock($fp, LOCK_EX)) {
                    $raw = stream_get_contents($fp);
                    $list = $raw ? json_decode($raw, true) : [];
                    if (!is_array($list)) $list = [];
                    $updated = $mutator($list);
                    if (!is_array($updated)) $updated = $list;
                    $result = array_values($updated);
                    ftruncate($fp, 0);
                    rewind($fp);
                    fwrite($fp, json_encode($result, JSON_PRETTY_PRINT));
                    fflush($fp);
                    @flock($fp, LOCK_UN);
                }
                @fclose($fp);
                return $result;
            };
            $makePendingDeleteKey = function(string $fName, int $localId, int $bdId, string $varName): string {
                return strtolower(trim($fName)) . '|' . $localId . '|' . $bdId . '|' . trim($varName);
            };
            $queuePendingDelete = function(string $fName, int $localId, int $bdId, string $varName, string $reason) use ($updatePendingDeletes, $makePendingDeleteKey, &$newlyQueuedDeleteKeys): void {
                $key = $makePendingDeleteKey($fName, $localId, $bdId, $varName);
                $newlyQueuedDeleteKeys[$key] = true;
                $updatePendingDeletes(function(array $list) use ($fName, $localId, $bdId, $varName, $reason): array {
                    foreach ($list as $it) {
                        if (($it['form_name'] ?? '') === $fName && (int)($it['local_field_id'] ?? 0) === $localId && (int)($it['bd_field_id'] ?? 0) === $bdId) {
                            return $list;
                        }
                    }
                    $list[] = [
                        'form_name' => $fName,
                        'local_field_id' => $localId,
                        'bd_field_id' => $bdId,
                        'field_name' => $varName,
                        'reason' => $reason,
                        'queued_at' => date('Y-m-d H:i:s'),
                    ];
                    return $list;
                });
            };
            $remoteFormIdCache = null;
            $remoteFormIdFetched = false;
            $fetchRemoteFields = function() use (&$remoteFieldsCache, &$remoteFieldsFetched, &$bdApiCallCount, &$bdApiDownInBatch, $targetForm) {
                if ($remoteFieldsFetched) return $remoteFieldsCache;
                $remoteFieldsFetched = true;
                if ($bdApiDownInBatch || !function_exists('callBdApi') || empty(BD_API_KEY)) {
                    return null;
                }
                $allItems = [];
                $page = 1;
                $totalPages = 1;
                $maxPages = 50;
                $complete = true;
                $expectedTotal = null;
                while ($page <= $totalPages && $page <= $maxPages) {
                    if ($bdApiDownInBatch) {
                        $complete = false;
                        break;
                    }
                    $bdApiCallCount++;
                    $bdApiBreakdown['get']++;
                    $res = callBdApi('form_fields/get', 'GET', [
                        'form_name' => $targetForm,
                        'limit' => 100,
                        'page' => $page,
                    ], 15);
                    $hc = (int)($res['_http_code'] ?? 0);
                    if ($hc >= 500 || $hc === 0) {
                        $bdApiDownInBatch = true;
                        $complete = false;
                        break;
                    }
                    if ($hc !== 200 || empty($res['status']) || $res['status'] !== 'success' || !isset($res['message']) || !is_array($res['message'])) {
                        $complete = false;
                        break;
                    }
                    foreach ($res['message'] as $rfItem) {
                        if (is_array($rfItem)) {
                            $allItems[] = $rfItem;
                        }
                    }
                    if ($page === 1) {
                        $totalPages = max(1, (int)($res['total_pages'] ?? 1));
                        if (isset($res['total'])) {
                            $expectedTotal = (int)$res['total'];
                        }
                        if ($totalPages > $maxPages) {
                            $complete = false;
                            break;
                        }
                    }
                    $page++;
                }
                // Never treat incomplete or truncated API responses as authoritative missing-field lists
                if (!$complete || ($expectedTotal !== null && count($allItems) < $expectedTotal)) {
                    return null;
                }
                $byId = [];
                $byName = [];
                $detectedFormId = 0;
                $targetLower = strtolower(trim($targetForm));
                foreach ($allItems as $rf) {
                    if (empty($rf['field_id'])) continue;
                    $rfForm = strtolower(trim((string)($rf['form_name'] ?? '')));
                    if ($rfForm !== $targetLower) continue;
                    $rfId = (int)$rf['field_id'];
                    $byId[$rfId] = $rf;
                    if ($detectedFormId <= 0 && !empty($rf['form_id'])) {
                        $detectedFormId = (int)$rf['form_id'];
                    }
                    $rfName = trim((string)($rf['field_name'] ?? ''));
                    if ($rfName !== '') {
                        $byName[$rfName] = $rf;
                    }
                }
                $remoteFieldsCache = ['by_id' => $byId, 'by_name' => $byName, 'form_id' => $detectedFormId];
                return $remoteFieldsCache;
            };
            $remoteFormIdCacheFile = __DIR__ . '/form_sync_remote_form_ids.json';
            $loadRemoteFormIdCache = function() use ($remoteFormIdCacheFile): array {
                if (!is_file($remoteFormIdCacheFile)) return [];
                $fp = @fopen($remoteFormIdCacheFile, 'r');
                if (!$fp) return [];
                @flock($fp, LOCK_SH);
                $raw = stream_get_contents($fp);
                @flock($fp, LOCK_UN);
                @fclose($fp);
                $arr = $raw ? json_decode($raw, true) : [];
                return is_array($arr) ? $arr : [];
            };
            $saveRemoteFormIdCache = function(string $fName, int $rFormId) use ($remoteFormIdCacheFile): void {
                if ($rFormId <= 0 || trim($fName) === '') return;
                $fp = @fopen($remoteFormIdCacheFile, 'c+');
                if (!$fp) return;
                if (@flock($fp, LOCK_EX)) {
                    $raw = stream_get_contents($fp);
                    $map = $raw ? json_decode($raw, true) : [];
                    if (!is_array($map)) $map = [];
                    $key = strtolower(trim($fName));
                    if ((int)($map[$key] ?? 0) !== $rFormId) {
                        $map[$key] = $rFormId;
                        ftruncate($fp, 0);
                        rewind($fp);
                        fwrite($fp, json_encode($map, JSON_PRETTY_PRINT));
                        fflush($fp);
                    }
                    @flock($fp, LOCK_UN);
                }
                @fclose($fp);
            };
            $resolveRemoteFormId = function() use (&$remoteFormIdCache, &$remoteFormIdFetched, &$remoteFieldsCache, &$remoteFieldsFetched, &$bdApiCallCount, &$bdApiBreakdown, &$bdApiDownInBatch, $loadRemoteFormIdCache, $saveRemoteFormIdCache, $targetForm, $resolvedBdFormId): int {
                if ($remoteFormIdFetched) return (int)$remoteFormIdCache;
                $remoteFormIdFetched = true;
                $targetLower = strtolower(trim($targetForm));
                // 1. Reuse already-fetched remote fields map without triggering extra GET pagination
                if ($remoteFieldsFetched && is_array($remoteFieldsCache) && !empty($remoteFieldsCache['form_id'])) {
                    $remoteFormIdCache = (int)$remoteFieldsCache['form_id'];
                    $saveRemoteFormIdCache($targetLower, $remoteFormIdCache);
                    return $remoteFormIdCache;
                }
                // 2. Reuse persistently cached verified remote form_id (0 API calls)
                $cachedMap = $loadRemoteFormIdCache();
                if (!empty($cachedMap[$targetLower])) {
                    $remoteFormIdCache = (int)$cachedMap[$targetLower];
                    return $remoteFormIdCache;
                }
                // 3. Fallback: lightweight paginated form/get (1 call typically), never global 8-page form_fields/get
                if (!$bdApiDownInBatch && function_exists('callBdApi') && !empty(BD_API_KEY)) {
                    $page = 1;
                    $totalPages = 1;
                    while ($page <= $totalPages && $page <= 20 && !$bdApiDownInBatch) {
                        $bdApiCallCount++;
                        $bdApiBreakdown['get']++;
                        $fr = callBdApi('form/get', 'GET', ['limit' => 200, 'page' => $page], 15);
                        $hc = (int)($fr['_http_code'] ?? 0);
                        if ($hc >= 500 || $hc === 0) { $bdApiDownInBatch = true; break; }
                        if ($hc !== 200 || empty($fr['status']) || $fr['status'] !== 'success' || !is_array($fr['message'] ?? null)) break;
                        foreach ($fr['message'] as $fItem) {
                            if (strtolower(trim((string)($fItem['form_name'] ?? ''))) === $targetLower && !empty($fItem['form_id'])) {
                                $remoteFormIdCache = (int)$fItem['form_id'];
                                $saveRemoteFormIdCache($targetLower, $remoteFormIdCache);
                                return $remoteFormIdCache;
                            }
                        }
                        if ($page === 1) $totalPages = max(1, (int)($fr['total_pages'] ?? 1));
                        $page++;
                    }
                }
                $remoteFormIdCache = $resolvedBdFormId;
                return (int)$remoteFormIdCache;
            };
            $stripSyncMeta = function(array $meta): array {
                unset($meta['bd_sync_pending'], $meta['bd_create_pending'], $meta['bd_field_id'], $meta['bd_id_verified']);
                return $meta;
            };

            // Preload all existing fields for this form in a single query (eliminates 2*N per-field SELECTs)
            $existingFormFieldsById = [];
            $preloadStmt = $conn->prepare("SELECT * FROM form_fields WHERE form_name = ?");
            if ($preloadStmt) {
                $preloadStmt->bind_param("s", $targetForm);
                $preloadStmt->execute();
                $preloadRes = $preloadStmt->get_result();
                while ($preloadRow = $preloadRes->fetch_assoc()) {
                    $existingFormFieldsById[(int)$preloadRow['field_id']] = $preloadRow;
                }
                $preloadStmt->close();
            }

            $typeReverseMap = [
                'Text - Single Line' => 'Textbox',
                'Email Address' => 'Email',
                'Phone Number Field' => 'Phone',
                'Phone Number' => 'Phone',
                'Phone Number + Country Code' => 'CountryCodePhone',
                'CountryCodePhone' => 'CountryCodePhone',
                'Textarea - Paragraph' => 'textarea',
                'Dropdown Select' => 'Select',
                'Dropdown List' => 'Select',
                'Select' => 'Select',
                'Top Category List' => 'Top Category List',
                'Checkboxes' => 'Checkbox',
                'Checkbox' => 'Checkbox',
                'Radio Buttons' => 'Radio',
                'Multiple Choice Radios' => 'Radio',
                'Radio' => 'Radio',
                'File Upload' => 'File',
                'File Upload Field' => 'File',
                'Date Picker' => 'Date',
                'Calendar - Date Picker' => 'Date',
                'Calendar - Date & Time Picker' => 'DateTimeLocal',
                'DateTimeLocal' => 'DateTimeLocal',
                'Custom HTML' => 'Custom',
                'Custom' => 'Custom',
                'Security - Honeypot Field' => 'HoneyPot',
                'HoneyPot' => 'HoneyPot',
                'Submit Form Button' => 'Button',
                'Section Title' => 'HTML',
                'HTML' => 'HTML',
                'Help Alert Box' => 'Tip',
                'Tip' => 'Tip',
                'Yes or No' => 'YesNo',
                'YesNo' => 'YesNo',
                'Website URL' => 'Url',
                'Url' => 'Url',
                'Hidden Field' => 'Hidden',
                'Hidden' => 'Hidden',
                'Froala Text Editor - Media Manager Access' => 'FroalaEditorAdmin',
                'FroalaEditorAdmin' => 'FroalaEditorAdmin',
                'Froala Text Editor - Basic' => 'FroalaEditor',
                'FroalaEditor' => 'FroalaEditor',
                'Froala Text Editor - Image Upload' => 'FroalaEditorUserUpload',
                'FroalaEditorUserUpload' => 'FroalaEditorUserUpload',
                'FroalaEditorUserUploadPreMadeElem' => 'FroalaEditorUserUploadPreMadeElem',
                'Price Field' => 'Pricebox',
                'Pricebox' => 'Pricebox',
                'Number - Integer Only' => 'Number',
                'Number' => 'Number',
                'Years' => 'Years',
                'Password Field' => 'Password',
                'Security - Google reCaptcha' => 'ReCaptcha',
                'ReCaptcha' => 'ReCaptcha',
                'Location - Country List' => 'Country',
                'Location - State List' => 'State',
                'Country' => 'Country',
                'State' => 'State'
            ];

            $jsonFieldsById = [];
            if (!empty($data['fields'])) {
                foreach ($data['fields'] as $jf) {
                    $jKey = !empty($jf['db_id']) ? strval($jf['db_id']) : (!empty($jf['field_id']) ? strval($jf['field_id']) : strval($jf['id'] ?? ''));
                    $jsonFieldsById[$jKey] = $jf;
                    if (isset($jf['id'])) {
                        $rawNum = preg_replace('/^fld_/', '', $jf['id']);
                        $jsonFieldsById[$rawNum] = $jf;
                    }
                    if (isset($jf['field_id'])) {
                        $jsonFieldsById[strval($jf['field_id'])] = $jf;
                    }
                }
            }

            $order = 1;
            foreach ($fieldTypes as $fieldId => $rawType) {
                $dbType = isset($typeReverseMap[$rawType]) ? $typeReverseMap[$rawType] : $rawType;
                if (($targetForm === 'member_listing_details' || $targetForm === 'member_contact_details') && $rawType === 'Top Category List') {
                    $dbType = 'Category';
                }
                $dbLabel = isset($fieldLabels[$fieldId]) ? $fieldLabels[$fieldId] : '';
                $dbVar = isset($fieldNames[$fieldId]) ? $fieldNames[$fieldId] : '';
                if ($dbVar === 'div class clearfix div') {
                    $dbVar = 'div_class_clearfix_div';
                }

                $dbReq = (!empty($fieldRequired[$fieldId]) && $fieldRequired[$fieldId] != '0') ? 1 : 0;
                $dbPlaceholder = isset($fieldPlaceholders[$fieldId]) ? $fieldPlaceholders[$fieldId] : '';
                $dbHelp = isset($fieldLdesc[$fieldId]) ? $fieldLdesc[$fieldId] : '';
                $dbDefault = isset($defaultValues[$fieldId]) ? $defaultValues[$fieldId] : '';
                $dbCss = isset($inputClasses[$fieldId]) ? $inputClasses[$fieldId] : 'form-control';
                $dbOuter = isset($inputDivIds[$fieldId]) ? $inputDivIds[$fieldId] : '';
                $dbInputView = (!empty($fieldInputViews[$fieldId]) && $fieldInputViews[$fieldId] != '0') ? '1' : '0';
                $dbDisplayView = (!empty($fieldDisplayViews[$fieldId]) && $fieldDisplayViews[$fieldId] != '0') ? '1' : '0';
                $dbSearchView = (!empty($fieldSearchViews[$fieldId]) && $fieldSearchViews[$fieldId] != '0') ? '1' : '0';
                $dbEmailView = (!empty($fieldEmailViews[$fieldId]) && $fieldEmailViews[$fieldId] != '0') ? '1' : '0';
                $dbGridView = (!empty($fieldGridViews[$fieldId]) && $fieldGridViews[$fieldId] != '0') ? '1' : '0';
                $isAdminOnly = (!empty($adminOnlyViews[$fieldId]) && $adminOnlyViews[$fieldId] != '0') ? 1 : 0;
                $altInput = (isset($inputViewLabels[$fieldId]) && strcasecmp(trim($inputViewLabels[$fieldId]), 'Alt. Field Label') !== 0) ? trim($inputViewLabels[$fieldId]) : '';
                $altDisplay = (isset($displayViewLabels[$fieldId]) && strcasecmp(trim($displayViewLabels[$fieldId]), 'Alt. Field Label') !== 0) ? trim($displayViewLabels[$fieldId]) : '';
                $altEmail = (isset($emailViewLabels[$fieldId]) && strcasecmp(trim($emailViewLabels[$fieldId]), 'Alt. Field Label') !== 0) ? trim($emailViewLabels[$fieldId]) : '';
                $altTable = (isset($gridViewLabels[$fieldId]) && strcasecmp(trim($gridViewLabels[$fieldId]), 'Alt. Field Label') !== 0) ? trim($gridViewLabels[$fieldId]) : '';

                $jf = $jsonFieldsById[strval($fieldId)] ?? null;

                $existingMeta = [];
                $dbOptions = '';
                $numericFieldId = is_numeric($fieldId) ? intval($fieldId) : 0;
                $existingRow = ($numericFieldId > 0 && isset($existingFormFieldsById[$numericFieldId])) ? $existingFormFieldsById[$numericFieldId] : null;
                if ($existingRow !== null) {
                    if (!empty($existingRow['json_meta'])) {
                        $existingMeta = json_decode($existingRow['json_meta'], true) ?: [];
                    }
                    if (isset($existingRow['field_options'])) {
                        $dbOptions = $existingRow['field_options'];
                    }
                    if (empty($fieldInputViews) && isset($existingRow['field_input_view'])) {
                        $dbInputView = (string)$existingRow['field_input_view'];
                    }
                } elseif ($numericFieldId > 0) {
                    $mStmt = $conn->prepare("SELECT * FROM form_fields WHERE field_id = ? LIMIT 1");
                    if ($mStmt) {
                        $mStmt->bind_param("i", $numericFieldId);
                        $mStmt->execute();
                        $mRes = $mStmt->get_result();
                        if ($mRow = $mRes->fetch_assoc()) {
                            $existingRow = $mRow;
                            if (!empty($mRow['json_meta'])) {
                                $existingMeta = json_decode($mRow['json_meta'], true) ?: [];
                            }
                            if (isset($mRow['field_options'])) {
                                $dbOptions = $mRow['field_options'];
                            }
                            if (empty($fieldInputViews) && isset($mRow['field_input_view'])) {
                                $dbInputView = (string)$mRow['field_input_view'];
                            }
                        }
                        $mStmt->close();
                    }
                }

                if ($jf && isset($jf['options']) && is_array($jf['options'])) {
                    $optPairs = [];
                    foreach ($jf['options'] as $o) {
                        $lbl = isset($o['label']) ? trim($o['label']) : '';
                        $val = isset($o['value']) ? trim($o['value']) : '';
                        if ($lbl !== '' || $val !== '') {
                            $optPairs[] = ($val !== '' ? $val : $lbl) . '=>' . ($lbl !== '' ? $lbl : $val);
                        }
                    }
                    $dbOptions = !empty($optPairs) ? implode(',', $optPairs) : '';
                }

                if ($jf && isset($jf['validation'])) {
                    $valEnabled = !empty($jf['validation']['enabled']) ? '1' : '0';
                    $existingMeta['field_validator_enabled'] = $valEnabled;
                    if (!isset($existingMeta['field_validate']['validators'])) {
                        $existingMeta['field_validate']['validators'] = [
                            'message' => '',
                            'notEmpty' => ['message' => '']
                        ];
                    }
                    $existingMeta['field_validate']['validators']['stringLength'] = [
                        'min' => isset($jf['validation']['minChars']) ? strval($jf['validation']['minChars']) : '',
                        'max' => isset($jf['validation']['maxChars']) ? strval($jf['validation']['maxChars']) : '',
                        'message' => isset($jf['validation']['charsError']) ? strval($jf['validation']['charsError']) : ''
                    ];
                    $existingMeta['field_validate']['validators']['between'] = [
                        'min' => isset($jf['validation']['minVal']) ? strval($jf['validation']['minVal']) : '',
                        'max' => isset($jf['validation']['maxVal']) ? strval($jf['validation']['maxVal']) : '',
                        'message' => isset($jf['validation']['valError']) ? strval($jf['validation']['valError']) : ''
                    ];
                    $existingMeta['field_validate']['validators']['regexp'] = [
                        'regexp' => isset($jf['validation']['regex']) ? strval($jf['validation']['regex']) : '',
                        'message' => isset($jf['validation']['regexError']) ? strval($jf['validation']['regexError']) : ''
                    ];
                }

                $existingMeta['form'] = $existingMeta['form'] ?? 'myform';
                $existingMeta['input_view_label'] = $altInput;
                $existingMeta['display_view_label'] = $altDisplay;
                $existingMeta['email_view_label'] = $altEmail;
                $existingMeta['grid_view_label'] = $altTable;
                $existingMeta['admin_only'] = $isAdminOnly;
                $existingMeta['field_input_view_admin_only'] = $isAdminOnly;
                $jsonMetaStr = json_encode($existingMeta);

                $exists = ($existingRow !== null);

                if ($exists) {
                    // Diff against preloaded DB row: skip redundant local UPDATE & Main BD API call if completely unchanged and no pending sync
                    $existingRawMeta = !empty($existingRow['json_meta']) ? (json_decode($existingRow['json_meta'], true) ?: []) : [];
                    $existingMetaNorm = json_encode($stripSyncMeta($existingRawMeta));
                    $candidateMetaNorm = json_encode($stripSyncMeta($existingMeta));
                    $hasPendingCreate = !empty($existingMeta['bd_create_pending']);
                    $hasPendingUpdate = !empty($existingMeta['bd_sync_pending']);
                    $hasPendingSync = ($hasPendingCreate || $hasPendingUpdate);
                    $nonOrderUnchanged = (
                        (string)($existingRow['field_type'] ?? '') === (string)$dbType &&
                        (string)($existingRow['field_text'] ?? '') === (string)$dbLabel &&
                        (string)($existingRow['field_name'] ?? '') === (string)$dbVar &&
                        (int)($existingRow['field_required'] ?? 0) === (int)$dbReq &&
                        (string)($existingRow['field_placeholder'] ?? '') === (string)$dbPlaceholder &&
                        (string)($existingRow['field_sdesc'] ?? '') === (string)$dbHelp &&
                        (string)($existingRow['field_ldesc'] ?? '') === (string)$dbHelp &&
                        (string)($existingRow['default_value'] ?? '') === (string)$dbDefault &&
                        (string)($existingRow['input_class'] ?? '') === (string)$dbCss &&
                        (string)($existingRow['input_div_id'] ?? '') === (string)$dbOuter &&
                        (string)($existingRow['field_input_view'] ?? '0') === (string)$dbInputView &&
                        (string)($existingRow['field_display_view'] ?? '0') === (string)$dbDisplayView &&
                        (string)($existingRow['field_email_view'] ?? '0') === (string)$dbEmailView &&
                        (string)($existingRow['field_grid_view'] ?? '0') === (string)$dbGridView &&
                        (string)($existingRow['field_search_view'] ?? '0') === (string)$dbSearchView &&
                        (string)($existingRow['field_options'] ?? '') === (string)$dbOptions &&
                        (string)$existingMetaNorm === (string)$candidateMetaNorm
                    );
                    $orderChanged = ((int)($existingRow['field_order'] ?? 0) !== (int)$order);
                    $isOrderOnlyChange = ($nonOrderUnchanged && $orderChanged && !$hasPendingCreate);
                    $isUnchanged = (!$hasPendingSync && $nonOrderUnchanged && !$orderChanged);

                    if ($isUnchanged) {
                        $skippedUnchangedCount++;
                        $savedCount++;
                        $keptFieldDbIds[] = $numericFieldId;
                        $fieldsMap['fld_' . $fieldId] = $numericFieldId;
                        $fieldsMap[$fieldId] = $numericFieldId;
                        $order++;
                        continue;
                    }

                    $uStmt = $conn->prepare("UPDATE form_fields SET field_type=?, field_text=?, field_name=?, field_required=?, field_order=?, field_placeholder=?, field_sdesc=?, field_ldesc=?, default_value=?, input_class=?, input_div_id=?, field_input_view=?, field_display_view=?, field_email_view=?, field_grid_view=?, field_search_view=?, field_options=?, json_meta=? WHERE field_id=?");
                    if ($uStmt) {
                        $uStmt->bind_param("sssiisssssssssssssi", $dbType, $dbLabel, $dbVar, $dbReq, $order, $dbPlaceholder, $dbHelp, $dbHelp, $dbDefault, $dbCss, $dbOuter, $dbInputView, $dbDisplayView, $dbEmailView, $dbGridView, $dbSearchView, $dbOptions, $jsonMetaStr, $numericFieldId);
                        $uStmt->execute();
                        $uStmt->close();
                        $savedCount++;
                        $keptFieldDbIds[] = $numericFieldId;
                        $fieldsMap['fld_' . $fieldId] = $numericFieldId;
                        $fieldsMap[$fieldId] = $numericFieldId;
                    }

                    if ($isBdManagedForm && $numericFieldId > 0) {
                        $persistMeta = function(array $metaObj) use ($conn, $numericFieldId): void {
                            $mJson = json_encode($metaObj);
                            $pStmt = $conn->prepare("UPDATE form_fields SET json_meta = ? WHERE field_id = ?");
                            if ($pStmt) { $pStmt->bind_param("si", $mJson, $numericFieldId); $pStmt->execute(); $pStmt->close(); }
                        };

                        if ($hasPendingCreate) {
                            // Failed create MUST retry via reconciliation + create (never update with local ID)
                            if ($bdApiDownInBatch) {
                                $existingMeta['bd_create_pending'] = 1;
                                $persistMeta($existingMeta);
                            } else {
                                $remoteMap = $fetchRemoteFields();
                                if ($remoteMap === null) {
                                    $existingMeta['bd_create_pending'] = 1;
                                    $persistMeta($existingMeta);
                                    $bdSyncErrors[] = "Field #{$numericFieldId} ({$dbVar}): BD API unavailable; create remains pending reconciliation.";
                                } elseif ($dbVar !== '' && isset($remoteMap['by_name'][$dbVar])) {
                                    // Already exists remotely — preserve verified remote ID, do NOT duplicate via create
                                    $matchedRemoteId = (int)$remoteMap['by_name'][$dbVar]['field_id'];
                                    $existingMeta['bd_field_id'] = $matchedRemoteId;
                                    $existingMeta['bd_id_verified'] = 1;
                                    unset($existingMeta['bd_create_pending']);
                                    $existingMeta['bd_sync_pending'] = 1;
                                    $persistMeta($existingMeta);
                                    if (function_exists('syncFieldToBdApi')) {
                                        $bdApiCallCount++;
                                        $fSyncRes = syncFieldToBdApi([
                                            'field_id'          => $matchedRemoteId,
                                            'bd_field_id'       => $matchedRemoteId,
                                            'form_id'           => $resolveRemoteFormId(),
                                            'form_name'         => $targetForm,
                                            'field_type'        => $dbType,
                                            'field_text'        => $dbLabel,
                                            'field_name'        => $dbVar,
                                            'field_required'    => $dbReq,
                                            'field_order'       => $order,
                                            'field_placeholder' => $dbPlaceholder,
                                            'field_sdesc'       => $dbHelp,
                                            'field_ldesc'       => $dbHelp,
                                            'default_value'     => $dbDefault,
                                            'input_class'       => $dbCss,
                                            'input_div_id'      => $dbOuter,
                                            'field_input_view'  => $dbInputView,
                                            'field_display_view'=> $dbDisplayView,
                                            'field_email_view'  => $dbEmailView,
                                            'field_grid_view'   => $dbGridView,
                                            'field_search_view' => $dbSearchView,
                                            'field_options'     => $dbOptions,
                                            'json_meta'         => json_encode($existingMeta)
                                        ]);
                                        if (!empty($fSyncRes['success'])) {
                                            $bdSyncCount++;
                                            unset($existingMeta['bd_sync_pending']);
                                            $persistMeta($existingMeta);
                                        } else {
                                            $syncHttpCode = (int)($fSyncRes['_http_code'] ?? 0);
                                            if ($syncHttpCode >= 500 || $syncHttpCode === 0) $bdApiDownInBatch = true;
                                            $syncMessage = $fSyncRes['error'] ?? $fSyncRes['message'] ?? 'BD API rejected reconciled update';
                                            $bdSyncErrors[] = "Field #{$numericFieldId}: " . (is_array($syncMessage) ? json_encode($syncMessage) : (string)$syncMessage);
                                        }
                                    }
                                } elseif (function_exists('createFieldInBdApi')) {
                                    $bdApiCallCount++;
                                    $retryCreateRes = createFieldInBdApi([
                                        'form_id'           => $resolveRemoteFormId(),
                                        'form_name'         => $targetForm,
                                        'field_type'        => $dbType,
                                        'field_text'        => $dbLabel,
                                        'field_name'        => $dbVar,
                                        'field_required'    => $dbReq,
                                        'field_order'       => $order,
                                        'field_placeholder' => $dbPlaceholder,
                                        'field_sdesc'       => $dbHelp,
                                        'field_ldesc'       => $dbHelp,
                                        'default_value'     => $dbDefault,
                                        'input_class'       => $dbCss,
                                        'input_div_id'      => $dbOuter,
                                        'field_input_view'  => $dbInputView,
                                        'field_display_view'=> $dbDisplayView,
                                        'field_email_view'  => $dbEmailView,
                                        'field_grid_view'   => $dbGridView,
                                        'field_search_view' => $dbSearchView,
                                        'field_options'     => $dbOptions,
                                        'json_meta'         => $jsonMetaStr
                                    ]);
                                    if (!empty($retryCreateRes['field_id'])) {
                                        $bdSyncCount++;
                                        $existingMeta['bd_field_id'] = (int)$retryCreateRes['field_id'];
                                        $existingMeta['bd_id_verified'] = 1;
                                        unset($existingMeta['bd_create_pending'], $existingMeta['bd_sync_pending']);
                                        $persistMeta($existingMeta);
                                    } else {
                                        $existingMeta['bd_create_pending'] = 1;
                                        $persistMeta($existingMeta);
                                        $chc = (int)($retryCreateRes['_http_code'] ?? 0);
                                        if ($chc >= 500 || $chc === 0) $bdApiDownInBatch = true;
                                        $cMsg = $retryCreateRes['error'] ?? $retryCreateRes['message'] ?? 'BD API rejected field create';
                                        $bdSyncErrors[] = "Field #{$numericFieldId}: " . (is_array($cMsg) ? json_encode($cMsg) : (string)$cMsg);
                                    }
                                }
                            }
                        } elseif (function_exists('syncFieldToBdApi')) {
                            if ($bdApiDownInBatch) {
                                $existingMeta['bd_sync_pending'] = 1;
                                $persistMeta($existingMeta);
                            } else {
                                $verifiedBdId = (!empty($existingMeta['bd_field_id']) && !empty($existingMeta['bd_id_verified'])) ? (int)$existingMeta['bd_field_id'] : 0;
                                if ($verifiedBdId <= 0) {
                                    // Never call remote update using an unverified local field_id — reconcile first
                                    $remoteMap = $fetchRemoteFields();
                                    if ($remoteMap === null) {
                                        $existingMeta['bd_sync_pending'] = 1;
                                        $persistMeta($existingMeta);
                                        $bdSyncErrors[] = "Field #{$numericFieldId}: BD API unavailable; update marked pending verification.";
                                    } elseif ($dbVar !== '' && isset($remoteMap['by_name'][$dbVar])) {
                                        $verifiedBdId = (int)$remoteMap['by_name'][$dbVar]['field_id'];
                                        $existingMeta['bd_field_id'] = $verifiedBdId;
                                        $existingMeta['bd_id_verified'] = 1;
                                        $persistMeta($existingMeta);
                                    } elseif (isset($remoteMap['by_id'][$numericFieldId]) && (trim((string)($remoteMap['by_id'][$numericFieldId]['field_name'] ?? '')) === $dbVar)) {
                                        $verifiedBdId = $numericFieldId;
                                        $existingMeta['bd_field_id'] = $verifiedBdId;
                                        $existingMeta['bd_id_verified'] = 1;
                                        $persistMeta($existingMeta);
                                    } else {
                                        // Unverified local-only ID — do NOT overwrite unrelated remote field
                                        $existingMeta['bd_sync_pending'] = 1;
                                        $persistMeta($existingMeta);
                                        $bdSyncErrors[] = "Field #{$numericFieldId} ({$dbVar}): No verified remote field ID on BD; reconciliation required.";
                                    }
                                }
                                if ($verifiedBdId > 0) {
                                    if ($isOrderOnlyChange && !empty(BD_API_KEY) && defined('BD_BASE_URL')) {
                                        // Batch verified order-only updates in bounded parallel requests with 1 consolidated cache refresh
                                        $queuedOrderOnlyUpdates[] = [
                                            'local_id'    => $numericFieldId,
                                            'bd_field_id' => $verifiedBdId,
                                            'form_id'     => $resolveRemoteFormId(),
                                            'form_name'   => $targetForm,
                                            'field_order' => (int)$order,
                                            'meta'        => $existingMeta,
                                        ];
                                    } else {
                                        $bdApiCallCount++;
                                        $bdApiBreakdown['update']++;
                                        $fSyncRes = syncFieldToBdApi([
                                            'field_id'          => $verifiedBdId,
                                            'bd_field_id'       => $verifiedBdId,
                                            'form_id'           => $resolveRemoteFormId(),
                                            'form_name'         => $targetForm,
                                            'field_type'        => $dbType,
                                            'field_text'        => $dbLabel,
                                            'field_name'        => $dbVar,
                                            'field_required'    => $dbReq,
                                            'field_order'       => $order,
                                            'field_placeholder' => $dbPlaceholder,
                                            'field_sdesc'       => $dbHelp,
                                            'field_ldesc'       => $dbHelp,
                                            'default_value'     => $dbDefault,
                                            'input_class'       => $dbCss,
                                            'input_div_id'      => $dbOuter,
                                            'field_input_view'  => $dbInputView,
                                            'field_display_view'=> $dbDisplayView,
                                            'field_email_view'  => $dbEmailView,
                                            'field_grid_view'   => $dbGridView,
                                            'field_search_view' => $dbSearchView,
                                            'field_options'     => $dbOptions,
                                            'json_meta'         => json_encode($existingMeta)
                                        ]);
                                        if (!empty($fSyncRes['success'])) {
                                            $bdSyncCount++;
                                            $existingMeta['bd_field_id'] = !empty($fSyncRes['field_id']) ? (int)$fSyncRes['field_id'] : $verifiedBdId;
                                            $existingMeta['bd_id_verified'] = 1;
                                            unset($existingMeta['bd_sync_pending'], $existingMeta['bd_create_pending']);
                                            $persistMeta($existingMeta);
                                        } else {
                                            $existingMeta['bd_sync_pending'] = 1;
                                            $persistMeta($existingMeta);
                                            $syncHttpCode = (int)($fSyncRes['_http_code'] ?? 0);
                                            if ($syncHttpCode >= 500 || $syncHttpCode === 0) {
                                                $bdApiDownInBatch = true;
                                            }
                                            $syncMessage = $fSyncRes['error'] ?? $fSyncRes['message'] ?? 'Brilliant Directories rejected the field update';
                                            if (is_array($syncMessage)) $syncMessage = json_encode($syncMessage);
                                            $bdSyncErrors[] = ($targetForm === 'event_fields' ? "Event field #{$numericFieldId}: " : "Field #{$numericFieldId}: ") . (string)$syncMessage;
                                        }
                                    }
                                }
                            }
                        }
                    }
                } else if (!empty($dbLabel) || !empty($dbVar)) {
                    $assignedFieldId = 0;
                    $createRes = [];
                    if (!$bdApiDownInBatch && (in_array($targetForm, ['whmcs_signup_paid', 'signup_free', 'about', 'contact_form', 'member_listing_details', 'member_contact_details', 'event_fields', 'property_listing', 'bootstrap_get_match'], true) || $resolvedBdFormId > 0) && function_exists('createFieldInBdApi')) {
                        $bdApiCallCount++;
                        $createRes = createFieldInBdApi([
                            'form_id'           => $resolveRemoteFormId(),
                            'form_name'         => $targetForm,
                            'field_type'        => $dbType,
                            'field_text'        => $dbLabel,
                            'field_name'        => $dbVar,
                            'field_required'    => $dbReq,
                            'field_order'       => $order,
                            'field_placeholder' => $dbPlaceholder,
                            'field_sdesc'       => $dbHelp,
                            'field_ldesc'       => $dbHelp,
                            'default_value'     => $dbDefault,
                            'input_class'       => $dbCss,
                            'input_div_id'      => $dbOuter,
                            'field_input_view'  => $dbInputView,
                            'field_display_view'=> $dbDisplayView,
                            'field_email_view'  => $dbEmailView,
                            'field_grid_view'   => $dbGridView,
                            'field_search_view' => $dbSearchView,
                            'field_options'     => $dbOptions,
                            'json_meta'         => $jsonMetaStr
                        ]);
                        if (!empty($createRes['field_id'])) {
                            $assignedFieldId = (int)$createRes['field_id'];
                            $bdSyncCount++;
                            $bdApiBreakdown['create']++;
                            // createFieldInBdApi() triggers 1 internal /cache/refresh POST on success
                            $bdApiCallCount++;
                            $bdApiBreakdown['cache_refresh']++;
                        } else {
                            $bdApiBreakdown['create']++;
                        }
                    }

                    if ($assignedFieldId > 0) {
                        $existingMeta['bd_field_id'] = $assignedFieldId;
                        $existingMeta['bd_id_verified'] = 1;
                        unset($existingMeta['bd_create_pending'], $existingMeta['bd_sync_pending']);
                        $jsonMetaStr = json_encode($existingMeta);
                        $iStmt = $conn->prepare("INSERT INTO form_fields (field_id, form_name, field_type, field_text, field_name, field_required, field_order, field_placeholder, field_sdesc, field_ldesc, default_value, input_class, input_div_id, field_input_view, field_display_view, field_email_view, field_grid_view, field_search_view, field_options, json_meta) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE field_type=VALUES(field_type), field_text=VALUES(field_text), field_name=VALUES(field_name), field_required=VALUES(field_required), field_order=VALUES(field_order), field_placeholder=VALUES(field_placeholder), field_sdesc=VALUES(field_sdesc), field_ldesc=VALUES(field_ldesc), default_value=VALUES(default_value), input_class=VALUES(input_class), input_div_id=VALUES(input_div_id), field_input_view=VALUES(field_input_view), field_display_view=VALUES(field_display_view), field_email_view=VALUES(field_email_view), field_grid_view=VALUES(field_grid_view), field_search_view=VALUES(field_search_view), field_options=VALUES(field_options), json_meta=VALUES(json_meta)");
                        if ($iStmt) {
                            $iStmt->bind_param("issssiisssssssssssss", $assignedFieldId, $targetForm, $dbType, $dbLabel, $dbVar, $dbReq, $order, $dbPlaceholder, $dbHelp, $dbHelp, $dbDefault, $dbCss, $dbOuter, $dbInputView, $dbDisplayView, $dbEmailView, $dbGridView, $dbSearchView, $dbOptions, $jsonMetaStr);
                            $iStmt->execute();
                            $newDbId = $assignedFieldId;
                            $iStmt->close();
                            $savedCount++;
                            $keptFieldDbIds[] = $newDbId;
                            $fieldsMap['fld_' . $fieldId] = $newDbId;
                            $fieldsMap[$fieldId] = $newDbId;
                        }
                    } else {
                        if ($isBdManagedForm) {
                            $existingMeta['bd_create_pending'] = 1;
                            unset($existingMeta['bd_field_id'], $existingMeta['bd_id_verified']);
                            $jsonMetaStr = json_encode($existingMeta);
                            $createHttpCode = (int)($createRes['_http_code'] ?? 0);
                            $createMsgStr = is_array($createRes['message'] ?? null) ? json_encode($createRes['message']) : (string)($createRes['message'] ?? '');
                            if (!$bdApiDownInBatch && ($createHttpCode >= 500 || $createHttpCode === 0 || $createHttpCode === 429 || stripos($createMsgStr, 'too many api requests') !== false)) {
                                $bdApiDownInBatch = true;
                            }
                            if (!empty($createRes['message'])) {
                                $bdSyncErrors[] = 'BD API note for field "' . $dbLabel . '": ' . (is_string($createRes['message']) ? $createRes['message'] : json_encode($createRes['message']));
                            } elseif ($bdApiDownInBatch) {
                                $bdSyncErrors[] = 'BD API unavailable; field "' . $dbLabel . '" saved locally and marked pending create.';
                            }
                        }
                        $localFieldId = (int)$conn->query("SELECT COALESCE(MAX(field_id), 0) + 1 AS next_id FROM form_fields")->fetch_assoc()['next_id'];
                        $iStmt = $conn->prepare("INSERT INTO form_fields (field_id, form_name, field_type, field_text, field_name, field_required, field_order, field_placeholder, field_sdesc, field_ldesc, default_value, input_class, input_div_id, field_input_view, field_display_view, field_email_view, field_grid_view, field_search_view, field_options, json_meta) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        if ($iStmt) {
                            $iStmt->bind_param("issssiisssssssssssss", $localFieldId, $targetForm, $dbType, $dbLabel, $dbVar, $dbReq, $order, $dbPlaceholder, $dbHelp, $dbHelp, $dbDefault, $dbCss, $dbOuter, $dbInputView, $dbDisplayView, $dbEmailView, $dbGridView, $dbSearchView, $dbOptions, $jsonMetaStr);
                            if (!$iStmt->execute()) {
                                $bdSyncErrors[] = 'Could not insert new local field: ' . $iStmt->error;
                                $iStmt->close();
                                $order++;
                                continue;
                            }
                            $newDbId = $localFieldId;
                            $iStmt->close();
                            $savedCount++;
                            $keptFieldDbIds[] = $newDbId;
                            $fieldsMap['fld_' . $fieldId] = $newDbId;
                            $fieldsMap[$fieldId] = $newDbId;
                        }
                    }
                }
                $order++;
            }

            // Execute bounded parallel order-only field updates (chunks of 6) with 1 consolidated cache refresh
            if (!empty($queuedOrderOnlyUpdates)) {
                $updateUrl = rtrim(BD_BASE_URL, '/') . '/form_fields/update';
                $batchMetaStmt = $conn->prepare("UPDATE form_fields SET json_meta = ? WHERE field_id = ?");
                $orderBatchSucceeded = 0;
                foreach (array_chunk($queuedOrderOnlyUpdates, 4) as $chunk) {
                    if ($bdApiDownInBatch) {
                        foreach ($chunk as $item) {
                            $m = $item['meta'];
                            $m['bd_sync_pending'] = 1;
                            if ($batchMetaStmt) {
                                $mJson = json_encode($m);
                                $lId = (int)$item['local_id'];
                                $batchMetaStmt->bind_param("si", $mJson, $lId);
                                $batchMetaStmt->execute();
                            }
                        }
                        continue;
                    }
                    $mh = curl_multi_init();
                    $handles = [];
                    foreach ($chunk as $idx => $item) {
                        $payload = [
                            'field_id'    => (int)$item['bd_field_id'],
                            'form_id'     => (int)$item['form_id'],
                            'form_name'   => (string)$item['form_name'],
                            'field_order' => (int)$item['field_order'],
                        ];
                        $ch = curl_init($updateUrl);
                        curl_setopt_array($ch, [
                            CURLOPT_RETURNTRANSFER => true,
                            CURLOPT_CUSTOMREQUEST  => 'PUT',
                            CURLOPT_POSTFIELDS     => http_build_query($payload),
                            CURLOPT_TIMEOUT        => 10,
                            CURLOPT_CONNECTTIMEOUT => 3,
                            CURLOPT_SSL_VERIFYPEER => false,
                            CURLOPT_HTTPHEADER     => [
                                'X-Api-Key: ' . BD_API_KEY,
                                'Accept: application/json',
                                'Content-Type: application/x-www-form-urlencoded',
                            ],
                        ]);
                        curl_multi_add_handle($mh, $ch);
                        $handles[$idx] = ['ch' => $ch, 'item' => $item, 'payload' => $payload];
                        $bdApiCallCount++;
                        $bdApiBreakdown['update']++;
                    }
                    $running = null;
                    do {
                        $mrc = curl_multi_exec($mh, $running);
                        if ($running > 0 && $mrc === CURLM_OK) {
                            curl_multi_select($mh, 0.2);
                        }
                    } while ($running > 0 && $mrc === CURLM_OK);

                    foreach ($handles as $h) {
                        $raw = (string)curl_multi_getcontent($h['ch']);
                        $hc = (int)curl_getinfo($h['ch'], CURLINFO_HTTP_CODE);
                        curl_multi_remove_handle($mh, $h['ch']);
                        curl_close($h['ch']);

                        $decoded = $raw ? json_decode($raw, true) : null;
                        $ok = ($hc === 200 && is_array($decoded) && !empty($decoded['status']) && $decoded['status'] === 'success');
                        if (function_exists('logBdApiAction')) {
                            logBdApiAction('/api/v2/form_fields/update', $h['payload'], is_array($decoded) ? $decoded : ['status' => 'error', 'message' => 'Empty or invalid response from BD API'], $hc);
                        }
                        $item = $h['item'];
                        $m = $item['meta'];
                        $lId = (int)$item['local_id'];
                        if ($ok) {
                            $bdSyncCount++;
                            $orderBatchSucceeded++;
                            $m['bd_field_id'] = (int)$item['bd_field_id'];
                            $m['bd_id_verified'] = 1;
                            unset($m['bd_sync_pending'], $m['bd_create_pending']);
                        } else {
                            $m['bd_sync_pending'] = 1;
                            $errMsg = is_array($decoded['message'] ?? null) ? json_encode($decoded['message']) : (string)($decoded['message'] ?? 'BD API rejected field order update');
                            if ($hc >= 500 || $hc === 0 || $hc === 429 || stripos($errMsg, 'too many api requests') !== false) {
                                $bdApiDownInBatch = true;
                            }
                            $bdSyncErrors[] = "Field #{$lId}: " . $errMsg;
                        }
                        if ($batchMetaStmt) {
                            $mJson = json_encode($m);
                            $batchMetaStmt->bind_param("si", $mJson, $lId);
                            $batchMetaStmt->execute();
                        }
                    }
                    curl_multi_close($mh);
                }
                if ($batchMetaStmt) $batchMetaStmt->close();
                if ($orderBatchSucceeded > 0 && !$bdApiDownInBatch && function_exists('callBdApi')) {
                    $bdApiCallCount++;
                    $bdApiBreakdown['cache_refresh']++;
                    @callBdApi('/cache/refresh', 'POST', ['scope' => 'all']);
                }
            }

            // Delete any removed fields from database for this form (preserving pending remote delete tracking)
            if (!empty($keptFieldDbIds) && !empty($data['fields'])) {
                $inClause = implode(',', array_map('intval', $keptFieldDbIds));
                $delCheck = $conn->query("SELECT field_id, field_name, json_meta FROM form_fields WHERE form_name = '" . $conn->real_escape_string($targetForm) . "' AND field_id NOT IN ($inClause)");
                if ($delCheck) {
                    while ($dRow = $delCheck->fetch_assoc()) {
                        $toDelLocalId = (int)$dRow['field_id'];
                        $toDelVar = trim((string)($dRow['field_name'] ?? ''));
                        $toDelMeta = !empty($dRow['json_meta']) ? (json_decode($dRow['json_meta'], true) ?: []) : [];
                        $toDelVerifiedBdId = (!empty($toDelMeta['bd_field_id']) && !empty($toDelMeta['bd_id_verified'])) ? (int)$toDelMeta['bd_field_id'] : 0;
                        $wasNeverCreatedRemotely = (!empty($toDelMeta['bd_create_pending']) && $toDelVerifiedBdId <= 0);
                        if ($toDelLocalId > 0 && $isBdManagedForm && !$wasNeverCreatedRemotely) {
                            if ($bdApiDownInBatch) {
                                $queuePendingDelete($targetForm, $toDelLocalId, $toDelVerifiedBdId, $toDelVar, 'bd_api_unavailable');
                                $bdSyncErrors[] = "Delete for field #{$toDelLocalId} queued pending BD API recovery.";
                            } elseif ($toDelVerifiedBdId <= 0) {
                                $queuePendingDelete($targetForm, $toDelLocalId, 0, $toDelVar, 'unverified_remote_id');
                                $bdSyncErrors[] = "Delete for field #{$toDelLocalId} queued pending remote ID verification.";
                            } elseif (function_exists('deleteFieldFromBdApi')) {
                                $bdApiCallCount++;
                                $bdApiBreakdown['delete']++;
                                $delRes = deleteFieldFromBdApi($toDelVerifiedBdId);
                                if (empty($delRes['success'])) {
                                    $dhc = (int)($delRes['_http_code'] ?? 0);
                                    if ($dhc >= 500 || $dhc === 0) $bdApiDownInBatch = true;
                                    $queuePendingDelete($targetForm, $toDelLocalId, $toDelVerifiedBdId, $toDelVar, 'api_delete_failed');
                                    $dMsg = $delRes['error'] ?? $delRes['message'] ?? 'BD API rejected field delete';
                                    $bdSyncErrors[] = "Delete for field #{$toDelLocalId}: " . (is_array($dMsg) ? json_encode($dMsg) : (string)$dMsg);
                                } else {
                                    $bdApiCallCount++;
                                    $bdApiBreakdown['cache_refresh']++;
                                }
                            }
                        }
                    }
                }
                $conn->query("DELETE FROM form_fields WHERE form_name = '" . $conn->real_escape_string($targetForm) . "' AND field_id NOT IN ($inClause)");
            }

            // Sync form22_fields.json backup if saving whmcs_signup_paid
            if ($targetForm === 'whmcs_signup_paid') {
                $savedF22 = [];
                $q22 = $conn->query("SELECT * FROM form_fields WHERE form_name = 'whmcs_signup_paid' ORDER BY CAST(field_order AS UNSIGNED) ASC, field_id ASC");
                if ($q22) {
                    while ($r22 = $q22->fetch_assoc()) {
                        $savedF22[] = parseFieldRowToUi($r22, $typeMap);
                    }
                }
                if (!empty($savedF22)) {
                    @file_put_contents(__DIR__ . '/form22_fields.json', json_encode($savedF22, JSON_PRETTY_PRINT));
                }
            }

            // Sync form13_fields.json backup if saving signup_free
            if ($targetForm === 'signup_free') {
                $savedF13 = [];
                $q13 = $conn->query("SELECT * FROM form_fields WHERE form_name = 'signup_free' ORDER BY CAST(field_order AS UNSIGNED) ASC, field_id ASC");
                if ($q13) {
                    while ($r13 = $q13->fetch_assoc()) {
                        $savedF13[] = parseFieldRowToUi($r13, $typeMap);
                    }
                }
                if (!empty($savedF13)) {
                    @file_put_contents(__DIR__ . '/form13_fields.json', json_encode($savedF13, JSON_PRETTY_PRINT));
                }
            }

            // Sync form23_fields.json backup if saving bootstrap_get_match
            if ($targetForm === 'bootstrap_get_match') {
                $savedF23 = [];
                $q23 = $conn->query("SELECT * FROM form_fields WHERE form_name = 'bootstrap_get_match' ORDER BY field_order ASC, field_id ASC");
                if ($q23) {
                    while ($r23 = $q23->fetch_assoc()) {
                        $savedF23[] = parseFieldRowToUi($r23, $typeMap);
                    }
                }
                if (!empty($savedF23)) {
                    @file_put_contents(__DIR__ . '/form23_fields.json', json_encode($savedF23, JSON_PRETTY_PRINT));
                }
            }

            // Sync form24_fields.json backup if saving event_fields
            if ($targetForm === 'event_fields') {
                $savedF24 = [];
                $q24 = $conn->query("SELECT * FROM form_fields WHERE form_name = 'event_fields' ORDER BY field_order ASC, field_id ASC");
                if ($q24) {
                    while ($r24 = $q24->fetch_assoc()) {
                        $savedF24[] = parseFieldRowToUi($r24, $typeMap);
                    }
                }
                if (!empty($savedF24)) {
                    @file_put_contents(__DIR__ . '/form24_fields.json', json_encode($savedF24, JSON_PRETTY_PRINT));
                }
            }

            // Sync form25_fields.json backup if saving property_listing
            if ($targetForm === 'property_listing') {
                $savedF25 = [];
                $q25 = $conn->query("SELECT * FROM form_fields WHERE form_name = 'property_listing' ORDER BY field_order ASC, field_id ASC");
                if ($q25) {
                    while ($r25 = $q25->fetch_assoc()) {
                        $savedF25[] = parseFieldRowToUi($r25, $typeMap);
                    }
                }
                if (!empty($savedF25)) {
                    @file_put_contents(__DIR__ . '/form25_fields.json', json_encode($savedF25, JSON_PRETTY_PRINT));
                }
            }

            // Sync form26_fields.json backup if saving member_contact_details
            if ($targetForm === 'member_contact_details') {
                $savedF26 = [];
                $q26 = $conn->query("SELECT * FROM form_fields WHERE form_name = 'member_contact_details' ORDER BY field_order ASC, field_id ASC");
                if ($q26) {
                    while ($r26 = $q26->fetch_assoc()) {
                        $savedF26[] = parseFieldRowToUi($r26, $typeMap);
                    }
                }
                if (!empty($savedF26)) {
                    @file_put_contents(__DIR__ . '/form26_fields.json', json_encode($savedF26, JSON_PRETTY_PRINT));
                }
            }

            // Retry queued pending deletes for this form (only when BD API is healthy)
            $pendingDeletesCleared = 0;
            if ($isBdManagedForm && !$bdApiDownInBatch && is_file($pendingDeletesFile)) {
                $queuedSnapshot = $loadPendingDeletes();
                $formQueuedItems = [];
                foreach ($queuedSnapshot as $qItem) {
                    if (($qItem['form_name'] ?? '') !== $targetForm) continue;
                    $qKey = $makePendingDeleteKey(
                        (string)($qItem['form_name'] ?? ''),
                        (int)($qItem['local_field_id'] ?? 0),
                        (int)($qItem['bd_field_id'] ?? 0),
                        (string)($qItem['field_name'] ?? '')
                    );
                    if (!isset($newlyQueuedDeleteKeys[$qKey])) {
                        $formQueuedItems[] = ['key' => $qKey, 'item' => $qItem];
                    }
                }

                if (!empty($formQueuedItems)) {
                    $remoteMap = $fetchRemoteFields();
                    if ($remoteMap === null) {
                        $bdSyncErrors[] = 'Pending deletes retained: BD API unavailable for remote verification.';
                    } else {
                        $removeKeys = [];
                        $updatedEntries = [];
                        foreach ($formQueuedItems as $entryWrap) {
                            $qKey = $entryWrap['key'];
                            $qItem = $entryWrap['item'];
                            $qLocalId = (int)($qItem['local_field_id'] ?? 0);
                            $qBdId = (int)($qItem['bd_field_id'] ?? 0);
                            $qVar = trim((string)($qItem['field_name'] ?? ''));

                            if ($bdApiDownInBatch) {
                                $bdSyncErrors[] = "Pending delete for field #{$qLocalId} deferred: BD API unavailable.";
                                continue;
                            }

                            $targetRemoteId = 0;
                            $targetRemoteRow = null;

                            if ($qBdId > 0) {
                                if (!isset($remoteMap['by_id'][$qBdId])) {
                                    // Verified absent on Main BD — safe to clear queue entry
                                    $removeKeys[$qKey] = true;
                                    $pendingDeletesCleared++;
                                    continue;
                                }
                                $candidate = $remoteMap['by_id'][$qBdId];
                                $rForm = trim((string)($candidate['form_name'] ?? ''));
                                $rName = trim((string)($candidate['field_name'] ?? ''));
                                if ($rForm !== '' && strcasecmp($rForm, $targetForm) !== 0) {
                                    $qItem['reason'] = 'form_ownership_mismatch';
                                    $qItem['last_attempt_at'] = date('Y-m-d H:i:s');
                                    $updatedEntries[$qKey] = $qItem;
                                    $bdSyncErrors[] = "Pending delete for remote field #{$qBdId} skipped: belongs to form '{$rForm}', not '{$targetForm}'.";
                                    continue;
                                }
                                if ($qVar !== '' && $rName !== '' && $rName !== $qVar) {
                                    $qItem['reason'] = 'field_name_mismatch';
                                    $qItem['last_attempt_at'] = date('Y-m-d H:i:s');
                                    $updatedEntries[$qKey] = $qItem;
                                    $bdSyncErrors[] = "Pending delete for remote field #{$qBdId} skipped: remote field_name '{$rName}' does not match '{$qVar}'.";
                                    continue;
                                }
                                $targetRemoteId = $qBdId;
                                $targetRemoteRow = $candidate;
                            } else {
                                // No verified remote ID — never use local_field_id blindly
                                if ($qVar === '') {
                                    $qItem['reason'] = 'ambiguous_empty_field_name';
                                    $qItem['last_attempt_at'] = date('Y-m-d H:i:s');
                                    $updatedEntries[$qKey] = $qItem;
                                    $bdSyncErrors[] = "Pending delete for local field #{$qLocalId} kept for reconciliation: empty field_name is ambiguous.";
                                    continue;
                                }
                                $matches = [];
                                foreach ($remoteMap['by_id'] as $rfId => $rfRow) {
                                    if (trim((string)($rfRow['field_name'] ?? '')) === $qVar) {
                                        $matches[] = ['id' => (int)$rfId, 'row' => $rfRow];
                                    }
                                }
                                if (count($matches) === 0) {
                                    // Verified absent on Main BD — safe to clear queue entry
                                    $removeKeys[$qKey] = true;
                                    $pendingDeletesCleared++;
                                    continue;
                                }
                                if (count($matches) > 1) {
                                    $qItem['reason'] = 'ambiguous_multiple_remote_matches';
                                    $qItem['last_attempt_at'] = date('Y-m-d H:i:s');
                                    $updatedEntries[$qKey] = $qItem;
                                    $bdSyncErrors[] = "Pending delete for '{$qVar}' kept for reconciliation: multiple remote matches found.";
                                    continue;
                                }
                                $mRow = $matches[0]['row'];
                                $rForm = trim((string)($mRow['form_name'] ?? ''));
                                if ($rForm !== '' && strcasecmp($rForm, $targetForm) !== 0) {
                                    $qItem['reason'] = 'form_ownership_mismatch';
                                    $qItem['last_attempt_at'] = date('Y-m-d H:i:s');
                                    $updatedEntries[$qKey] = $qItem;
                                    $bdSyncErrors[] = "Pending delete for '{$qVar}' skipped: remote field belongs to '{$rForm}'.";
                                    continue;
                                }
                                $targetRemoteId = $matches[0]['id'];
                                $targetRemoteRow = $mRow;
                            }

                            if ($targetRemoteId > 0 && function_exists('deleteFieldFromBdApi')) {
                                $bdApiCallCount++;
                                $delRes = deleteFieldFromBdApi($targetRemoteId);
                                if (!empty($delRes['success'])) {
                                    $removeKeys[$qKey] = true;
                                    $pendingDeletesCleared++;
                                    $bdSyncCount++;
                                    unset($remoteMap['by_id'][$targetRemoteId]);
                                } else {
                                    $dhc = (int)($delRes['_http_code'] ?? 0);
                                    if ($dhc >= 500 || $dhc === 0) $bdApiDownInBatch = true;
                                    $qItem['bd_field_id'] = $targetRemoteId;
                                    $qItem['reason'] = 'api_delete_failed';
                                    $qItem['last_error'] = is_array($delRes['message'] ?? null) ? json_encode($delRes['message']) : (string)($delRes['error'] ?? $delRes['message'] ?? 'BD API rejected field delete');
                                    $qItem['last_attempt_at'] = date('Y-m-d H:i:s');
                                    $updatedEntries[$qKey] = $qItem;
                                    $bdSyncErrors[] = "Pending delete for remote field #{$targetRemoteId} failed: " . $qItem['last_error'];
                                }
                            }
                        }

                        if (!empty($removeKeys) || !empty($updatedEntries)) {
                            $updatePendingDeletes(function(array $list) use ($removeKeys, $updatedEntries, $makePendingDeleteKey): array {
                                $out = [];
                                foreach ($list as $it) {
                                    $k = $makePendingDeleteKey(
                                        (string)($it['form_name'] ?? ''),
                                        (int)($it['local_field_id'] ?? 0),
                                        (int)($it['bd_field_id'] ?? 0),
                                        (string)($it['field_name'] ?? '')
                                    );
                                    if (isset($removeKeys[$k])) continue;
                                    if (isset($updatedEntries[$k])) {
                                        $out[] = $updatedEntries[$k];
                                    } else {
                                        $out[] = $it;
                                    }
                                }
                                return $out;
                            });
                        }
                    }
                }
            }

            $allPendingDeletesAfter = $loadPendingDeletes();
            $pendingDeletesForForm = 0;
            foreach ($allPendingDeletesAfter as $pdItem) {
                if (($pdItem['form_name'] ?? '') === $targetForm) $pendingDeletesForForm++;
            }
            $conn->close();
            if ($isAjax) {
                $hasBdErrors = !empty($bdSyncErrors);
                echo json_encode([
                    'status' => $hasBdErrors ? 'partial_error' : 'success',
                    'success' => !$hasBdErrors,
                    'local_saved' => true,
                    'updated' => $savedCount,
                    'skipped_unchanged' => $skippedUnchangedCount,
                    'bd_api_calls' => $bdApiCallCount,
                    'bd_api_breakdown' => $bdApiBreakdown,
                    'bd_api_unavailable' => $bdApiDownInBatch,
                    'pending_deletes_count' => $pendingDeletesForForm,
                    'pending_deletes_total' => count($allPendingDeletesAfter),
                    'pending_deletes_cleared' => $pendingDeletesCleared,
                    'fields_map' => $fieldsMap,
                    'bd_synced' => (!$hasBdErrors && ($bdSyncCount > 0 || $bdApiCallCount === 0)),
                    'bd_sync_count' => $bdSyncCount,
                    'bd_errors' => $bdSyncErrors
                ]);
                exit;
            } else {
                header("Location: formBuilder.php?form_name=" . urlencode($targetForm) . "&saved=1");
                exit;
            }
        }

        // Handle AJAX delete single form field
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_GET['action']) && $_GET['action'] === 'delete_form_field') {
            header('Content-Type: application/json');
            $rawInput = file_get_contents('php://input');
            $data = json_decode($rawInput, true);
            $fieldDbId = intval($data['field_id'] ?? ($data['db_id'] ?? 0));
            $targetForm = trim($data['form_name'] ?? '');
            $allowedForms = ['whmcs_signup_paid', 'signup_free', 'contact_form', 'bootstrap_get_match', 'event_fields', 'property_listing', 'member_contact_details', 'about', 'member_listing_details'];
            
            $deleted = false;
            if ($fieldDbId > 0) {
                if (in_array($targetForm, $allowedForms, true)) {
                    $metaRow = null;
                    $mq = $conn->prepare("SELECT field_name, json_meta FROM form_fields WHERE field_id = ? AND form_name = ? LIMIT 1");
                    if ($mq) {
                        $mq->bind_param("is", $fieldDbId, $targetForm);
                        $mq->execute();
                        $metaRow = $mq->get_result()->fetch_assoc();
                        $mq->close();
                    }
                    $delMeta = (!empty($metaRow['json_meta'])) ? (json_decode($metaRow['json_meta'], true) ?: []) : [];
                    $delVar = trim((string)($metaRow['field_name'] ?? ''));
                    $verifiedBdId = (!empty($delMeta['bd_field_id']) && !empty($delMeta['bd_id_verified'])) ? (int)$delMeta['bd_field_id'] : 0;
                    $neverCreated = (!empty($delMeta['bd_create_pending']) && $verifiedBdId <= 0);
                    if (!$neverCreated) {
                        $pdFile = __DIR__ . '/form_sync_pending_deletes.json';
                        $queueSingleDel = function(string $reason) use ($pdFile, $targetForm, $fieldDbId, $verifiedBdId, $delVar): void {
                            $fp = @fopen($pdFile, 'c+');
                            if (!$fp) return;
                            if (@flock($fp, LOCK_EX)) {
                                $raw = stream_get_contents($fp);
                                $list = $raw ? json_decode($raw, true) : [];
                                if (!is_array($list)) $list = [];
                                $exists = false;
                                foreach ($list as $it) {
                                    if (($it['form_name'] ?? '') === $targetForm && (int)($it['local_field_id'] ?? 0) === $fieldDbId && (int)($it['bd_field_id'] ?? 0) === $verifiedBdId) {
                                        $exists = true;
                                        break;
                                    }
                                }
                                if (!$exists) {
                                    $list[] = [
                                        'form_name' => $targetForm,
                                        'local_field_id' => $fieldDbId,
                                        'bd_field_id' => $verifiedBdId,
                                        'field_name' => $delVar,
                                        'reason' => $reason,
                                        'queued_at' => date('Y-m-d H:i:s'),
                                    ];
                                    ftruncate($fp, 0);
                                    rewind($fp);
                                    fwrite($fp, json_encode(array_values($list), JSON_PRETTY_PRINT));
                                    fflush($fp);
                                }
                                @flock($fp, LOCK_UN);
                            }
                            @fclose($fp);
                        };
                        if ($verifiedBdId <= 0) {
                            $queueSingleDel('unverified_remote_id');
                        } elseif (function_exists('deleteFieldFromBdApi')) {
                            $dr = deleteFieldFromBdApi($verifiedBdId);
                            if (empty($dr['success'])) {
                                $queueSingleDel('api_delete_failed');
                            }
                        }
                    }
                }

                if (!empty($targetForm) && in_array($targetForm, $allowedForms, true)) {
                    $delStmt = $conn->prepare("DELETE FROM form_fields WHERE field_id = ? AND form_name = ?");
                    if ($delStmt) {
                        $delStmt->bind_param("is", $fieldDbId, $targetForm);
                        $delStmt->execute();
                        $deleted = ($delStmt->affected_rows > 0);
                        $delStmt->close();
                    }
                } else {
                    $checkStmt = $conn->prepare("SELECT form_name FROM form_fields WHERE field_id = ? LIMIT 1");
                    if ($checkStmt) {
                        $checkStmt->bind_param("i", $fieldDbId);
                        $checkStmt->execute();
                        $res = $checkStmt->get_result();
                        if ($row = $res->fetch_assoc()) {
                            if (in_array($row['form_name'], $allowedForms, true)) {
                                if (function_exists('deleteFieldFromBdApi')) {
                                    deleteFieldFromBdApi($fieldDbId);
                                }
                                $delStmt = $conn->prepare("DELETE FROM form_fields WHERE field_id = ?");
                                if ($delStmt) {
                                    $delStmt->bind_param("i", $fieldDbId);
                                    $delStmt->execute();
                                    $deleted = ($delStmt->affected_rows > 0);
                                    $delStmt->close();
                                }
                            }
                        }
                        $checkStmt->close();
                    }
                }

                if ($targetForm === 'bootstrap_get_match') {
                    $savedF23 = [];
                    $q23 = $conn->query("SELECT * FROM form_fields WHERE form_name = 'bootstrap_get_match' ORDER BY field_order ASC, field_id ASC");
                    if ($q23) {
                        while ($r23 = $q23->fetch_assoc()) {
                            $savedF23[] = parseFieldRowToUi($r23, $typeMap);
                        }
                    }
                    if (!empty($savedF23)) {
                        @file_put_contents(__DIR__ . '/form23_fields.json', json_encode($savedF23, JSON_PRETTY_PRINT));
                    }
                }

                if ($targetForm === 'event_fields') {
                    $savedF24 = [];
                    $q24 = $conn->query("SELECT * FROM form_fields WHERE form_name = 'event_fields' ORDER BY field_order ASC, field_id ASC");
                    if ($q24) {
                        while ($r24 = $q24->fetch_assoc()) {
                            $savedF24[] = parseFieldRowToUi($r24, $typeMap);
                        }
                    }
                    if (!empty($savedF24)) {
                        @file_put_contents(__DIR__ . '/form24_fields.json', json_encode($savedF24, JSON_PRETTY_PRINT));
                    }
                }
                if ($targetForm === 'whmcs_signup_paid') {
                    $savedF22 = [];
                    $q22 = $conn->query("SELECT * FROM form_fields WHERE form_name = 'whmcs_signup_paid' ORDER BY CAST(field_order AS UNSIGNED) ASC, field_id ASC");
                    if ($q22) {
                        while ($r22 = $q22->fetch_assoc()) {
                            $savedF22[] = parseFieldRowToUi($r22, $typeMap);
                        }
                    }
                    if (!empty($savedF22)) {
                        @file_put_contents(__DIR__ . '/form22_fields.json', json_encode($savedF22, JSON_PRETTY_PRINT));
                    }
                }
                if ($targetForm === 'signup_free') {
                    $savedF13 = [];
                    $q13 = $conn->query("SELECT * FROM form_fields WHERE form_name = 'signup_free' ORDER BY CAST(field_order AS UNSIGNED) ASC, field_id ASC");
                    if ($q13) {
                        while ($r13 = $q13->fetch_assoc()) {
                            $savedF13[] = parseFieldRowToUi($r13, $typeMap);
                        }
                    }
                    if (!empty($savedF13)) {
                        @file_put_contents(__DIR__ . '/form13_fields.json', json_encode($savedF13, JSON_PRETTY_PRINT));
                    }
                }
            }
            $conn->close();
            echo json_encode(['success' => true, 'deleted' => $deleted, 'field_id' => $fieldDbId]);
            exit;
        }

        // Handle AJAX sync form from Brilliant Directories API (BD -> Localhost)
        if (isset($_GET['action']) && $_GET['action'] === 'sync_bd_form') {
            header('Content-Type: application/json');
            $fName = trim($_GET['form_name'] ?? 'about');
            $res = function_exists('syncContactFormFromBdApi') ? syncContactFormFromBdApi(null, $fName) : ['status' => 'error', 'message' => 'Sync function not found'];

            $freshFields = [];
            $uiFields = [];
            $fStmt = $conn->prepare("SELECT * FROM form_fields WHERE form_name = ? ORDER BY field_order ASC, field_id ASC");
            if ($fStmt) {
                $fStmt->bind_param("s", $fName);
                $fStmt->execute();
                $fRes = $fStmt->get_result();
                while ($row = $fRes->fetch_assoc()) {
                    $freshFields[] = $row;
                    $uiFields[] = parseFieldRowToUi($row, $typeMap);
                }
                $fStmt->close();
            }
            $res['fields'] = $freshFields;
            $res['ui_fields'] = $uiFields;

            // Automatically persist JSON backup
            if ($fName === 'whmcs_signup_paid' && !empty($uiFields)) {
                @file_put_contents(__DIR__ . '/form22_fields.json', json_encode($uiFields, JSON_PRETTY_PRINT));
            } else if ($fName === 'signup_free' && !empty($uiFields)) {
                @file_put_contents(__DIR__ . '/form13_fields.json', json_encode($uiFields, JSON_PRETTY_PRINT));
            } else if ($fName === 'bootstrap_get_match' && !empty($uiFields)) {
                @file_put_contents(__DIR__ . '/form23_fields.json', json_encode($uiFields, JSON_PRETTY_PRINT));
            } else if ($fName === 'event_fields' && !empty($uiFields)) {
                @file_put_contents(__DIR__ . '/form24_fields.json', json_encode($uiFields, JSON_PRETTY_PRINT));
            } else if ($fName === 'property_listing' && !empty($uiFields)) {
                @file_put_contents(__DIR__ . '/form25_fields.json', json_encode($uiFields, JSON_PRETTY_PRINT));
            } else if ($fName === 'member_contact_details' && !empty($uiFields)) {
                @file_put_contents(__DIR__ . '/form26_fields.json', json_encode($uiFields, JSON_PRETTY_PRINT));
            } else if ($fName === 'about' && !empty($uiFields)) {
                @file_put_contents(__DIR__ . '/form27_fields.json', json_encode($uiFields, JSON_PRETTY_PRINT));
            } else if ($fName === 'member_listing_details' && !empty($uiFields)) {
                @file_put_contents(__DIR__ . '/form28_fields.json', json_encode($uiFields, JSON_PRETTY_PRINT));
            }

            $conn->close();
            echo json_encode($res);
            exit;
        }

        // Handle AJAX save form settings
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_GET['action']) && $_GET['action'] === 'save_form_settings') {
            header('Content-Type: application/json');
            $rawInput = file_get_contents('php://input');
            $data = json_decode($rawInput, true);

            $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? ($data['csrf_token'] ?? '');
            if (!empty($_SESSION['csrf_token']) && !empty($csrfToken) && !hash_equals($_SESSION['csrf_token'], (string)$csrfToken)) {
                echo json_encode(['status' => 'error', 'message' => 'Security check failed: Invalid CSRF token.']);
                exit;
            }
            if ($data) {
                $formId = intval($data['form_id'] ?? 0);
                $formName = trim($data['form_name'] ?? '');
                $formTitle = trim($data['form_title'] ?? '');
                $actionType = trim($data['form_action_type'] ?? 'notification');
                $formTarget = trim($data['form_target'] ?? '');
                $successMessage = trim($data['form_success_message'] ?? 'Thank you! Your message has been sent successfully');
                $emailUserOn = intval($data['form_email_on'] ?? 0);
                $emailTemplate = trim($data['email_template'] ?? 'contact-us');
                $emailAdmin = intval($data['email_admin'] ?? 0);
                $emailTemplateAdmin = trim($data['email_template_admin'] ?? 'contact-form-submission');
                $adminRecipient = trim($data['form_email_recipient'] ?? 'lavanya24.in@gmail.com');
                $formLayout = trim($data['form_layout'] ?? 'bootstrapvertical');
                $formClass = trim($data['form_class'] ?? 'form-control');
                $formElementId = trim($data['form_element_id'] ?? '');
                $shortCode = trim($data['short_code'] ?? '');
                $formStyle = trim($data['form_style'] ?? '');
                $formUrl = trim($data['form_url'] ?? '');
                $formActionDiv = trim($data['form_action_div'] ?? '');
                $formTable = trim($data['form_table'] ?? 'users_data');
                $tableIndex = trim($data['table_index'] ?? 'user_id');

                if ($formTable !== '') {
                    $approvedTables = fbGetApprovedFormTables($conn);
                    $approvedNames = array_column($approvedTables, 'table');
                    if (!in_array($formTable, $approvedNames, true)) {
                        echo json_encode(['status' => 'error', 'message' => 'Selected database table is not an approved form-compatible table.']);
                        exit;
                    }
                }
                if ($tableIndex !== '' && !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $tableIndex)) {
                    echo json_encode(['status' => 'error', 'message' => 'Invalid primary key column name.']);
                    exit;
                }
                $labelToPlaceholder = isset($data['label_to_placeholder']) ? intval($data['label_to_placeholder']) : (isset($data['field_placeholder']) ? intval($data['field_placeholder']) : 0);

                // Determine actual database form_id dynamically
                $resolvedForm = resolveDynamicFormRecord($conn, $formId, $formName);
                if ($resolvedForm) {
                    $dbFormId = intval($resolvedForm['form_id']);
                    $formName = (string)$resolvedForm['form_name'];
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Form not found in local database']);
                    exit;
                }

                if (!$dbFormId && $formId > 0) {
                    $dbFormId = $formId;
                }

                // Update forms table
                $uStmt = $conn->prepare("UPDATE forms SET form_title = ?, form_action_type = ?, form_target = ?, form_email_on = ?, email_template = ?, email_admin = ?, email_template_admin = ?, form_email_recipient = ?, form_layout = ?, form_class = ?, form_element_id = ?, short_code = ?, form_style = ?, form_url = ?, form_action_div = ?, form_table = ?, table_index = ?, revision_timestamp = NOW() WHERE form_id = ?");
                if ($uStmt) {
                    $uStmt->bind_param("sssisisssssssssssi", $formTitle, $actionType, $formTarget, $emailUserOn, $emailTemplate, $emailAdmin, $emailTemplateAdmin, $adminRecipient, $formLayout, $formClass, $formElementId, $shortCode, $formStyle, $formUrl, $formActionDiv, $formTable, $tableIndex, $dbFormId);
                    $uStmt->execute();
                    $uStmt->close();
                } else {
                    error_log("Failed to prepare UPDATE forms: " . $conn->error);
                }

                // Save Success Message Text to users_meta
                $chkMeta = $conn->prepare("SELECT meta_id FROM users_meta WHERE `database` = 'forms' AND database_id = ? AND `key` = 'form_success_message' LIMIT 1");
                if ($chkMeta) {
                    $chkMeta->bind_param("i", $dbFormId);
                    $chkMeta->execute();
                    $mRes = $chkMeta->get_result();
                    if ($mRow = $mRes->fetch_assoc()) {
                        $metaId = intval($mRow['meta_id']);
                        $updMeta = $conn->prepare("UPDATE users_meta SET value = ?, revision_timestamp = NOW() WHERE meta_id = ?");
                        if ($updMeta) {
                            $updMeta->bind_param("si", $successMessage, $metaId);
                            $updMeta->execute();
                            $updMeta->close();
                        }
                    } else {
                        $dateAdded = date('YmdHis');
                        $insMeta = $conn->prepare("INSERT INTO users_meta (`database`, database_id, `key`, value, date_added, revision_timestamp) VALUES ('forms', ?, 'form_success_message', ?, ?, NOW())");
                        if ($insMeta) {
                            $insMeta->bind_param("iss", $dbFormId, $successMessage, $dateAdded);
                            $insMeta->execute();
                            $insMeta->close();
                        }
                    }
                    $chkMeta->close();
                }

                // Save form_target to users_meta
                $chkTargetMeta = $conn->prepare("SELECT meta_id FROM users_meta WHERE `database` = 'forms' AND database_id = ? AND `key` = 'form_target' LIMIT 1");
                if ($chkTargetMeta) {
                    $chkTargetMeta->bind_param("i", $dbFormId);
                    $chkTargetMeta->execute();
                    $tmRes = $chkTargetMeta->get_result();
                    if ($tmRes && ($tmRow = $tmRes->fetch_assoc())) {
                        $metaId = intval($tmRow['meta_id']);
                        $updMeta = $conn->prepare("UPDATE users_meta SET value = ?, revision_timestamp = NOW() WHERE meta_id = ?");
                        if ($updMeta) {
                            $updMeta->bind_param("si", $formTarget, $metaId);
                            $updMeta->execute();
                            $updMeta->close();
                        }
                    } else {
                        $dateAdded = date('YmdHis');
                        $insMeta = $conn->prepare("INSERT INTO users_meta (`database`, database_id, `key`, value, date_added, revision_timestamp) VALUES ('forms', ?, 'form_target', ?, ?, NOW())");
                        if ($insMeta) {
                            $insMeta->bind_param("iss", $dbFormId, $formTarget, $dateAdded);
                            $insMeta->execute();
                            $insMeta->close();
                        }
                    }
                    $chkTargetMeta->close();
                }

                // Save label_to_placeholder setting to users_meta
                $chkPlaceMeta = $conn->prepare("SELECT meta_id FROM users_meta WHERE `database` = 'forms' AND database_id = ? AND `key` = 'label_to_placeholder' LIMIT 1");
                if ($chkPlaceMeta) {
                    $chkPlaceMeta->bind_param("i", $dbFormId);
                    $chkPlaceMeta->execute();
                    $pmRes = $chkPlaceMeta->get_result();
                    $pValStr = (string)$labelToPlaceholder;
                    if ($pmRow = $pmRes->fetch_assoc()) {
                        $metaId = intval($pmRow['meta_id']);
                        $updMeta = $conn->prepare("UPDATE users_meta SET value = ?, revision_timestamp = NOW() WHERE meta_id = ?");
                        if ($updMeta) {
                            $updMeta->bind_param("si", $pValStr, $metaId);
                            $updMeta->execute();
                            $updMeta->close();
                        }
                    } else {
                        $dateAdded = date('YmdHis');
                        $insMeta = $conn->prepare("INSERT INTO users_meta (`database`, database_id, `key`, value, date_added, revision_timestamp) VALUES ('forms', ?, 'label_to_placeholder', ?, ?, NOW())");
                        if ($insMeta) {
                            $insMeta->bind_param("iss", $dbFormId, $pValStr, $dateAdded);
                            $insMeta->execute();
                            $insMeta->close();
                        }
                    }
                    $chkPlaceMeta->close();
                }

                // Save to JSON backup file
                $dataFile = __DIR__ . '/form_settings_data.json';
                $existingSettings = [];
                if (file_exists($dataFile)) {
                    $existingSettings = json_decode(@file_get_contents($dataFile), true) ?: [];
                }
                $existingSettings['form_' . $formId] = [
                    'form_id' => $formId,
                    'db_id' => $dbFormId,
                    'form_name' => $formName,
                    'form_title' => $formTitle,
                    'form_action_type' => $actionType,
                    'form_target' => $formTarget,
                    'form_success_message' => $successMessage,
                    'form_email_on' => $emailUserOn,
                    'email_template' => $emailTemplate,
                    'email_admin' => $emailAdmin,
                    'email_template_admin' => $emailTemplateAdmin,
                    'form_email_recipient' => $adminRecipient,
                    'form_layout' => $formLayout,
                    'field_placeholder' => $labelToPlaceholder,
                    'label_to_placeholder' => $labelToPlaceholder,
                    'form_class' => $formClass,
                    'form_element_id' => $formElementId,
                    'short_code' => $shortCode,
                    'form_style' => $formStyle,
                    'form_url' => $formUrl,
                    'form_action_div' => $formActionDiv,
                    'form_table' => $formTable,
                    'table_index' => $tableIndex,
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                @file_put_contents($dataFile, json_encode($existingSettings, JSON_PRETTY_PRINT));

                
                $bdSettingsRes = null;
                if (function_exists('syncFormSettingsToBdApi')) {
                    $bdSettingsRes = syncFormSettingsToBdApi([
                        'form_id' => $dbFormId ?: $formId,
                        'form_name' => $formName,
                        'form_title' => $formTitle,
                        'form_action_type' => $actionType,
                        'form_target' => $formTarget,
                        'form_success_message' => $successMessage,
                        'form_email_on' => $emailUserOn,
                        'email_template' => $emailTemplate,
                        'email_admin' => $emailAdmin,
                        'email_template_admin' => $emailTemplateAdmin,
                        'form_email_recipient' => $adminRecipient,
                        'form_layout' => $formLayout,
                        'label_to_placeholder' => $labelToPlaceholder,
                        'field_placeholder' => $labelToPlaceholder,
                        'form_class' => $formClass,
                        'form_element_id' => $formElementId,
                        'short_code' => $shortCode,
                        'form_style' => $formStyle,
                        'form_url' => $formUrl,
                        'form_action_div' => $formActionDiv,
                        'form_table' => $formTable,
                        'table_index' => $tableIndex
                    ]);
                }
                $conn->close();
                echo json_encode([
                    'success' => true,
                    'message' => 'Settings saved successfully',
                    'db_id' => $dbFormId,
                    'bd_synced' => !empty($bdSettingsRes['success']),
                    'bd_sync' => $bdSettingsRes
                ]);
                exit;
            }
            $conn->close();
            echo json_encode(['success' => false, 'error' => 'Invalid data']);
            exit;
        }

        // Handle AJAX get form settings (with Live Brilliant Directories API Fetch & Two-Way Sync)
        if (isset($_GET['action']) && $_GET['action'] === 'get_form_settings') {
            header('Content-Type: application/json');
            $reqId = intval($_GET['id'] ?? 0);
            $reqName = trim($_GET['form_name'] ?? '');
            $syncBd = !empty($_GET['sync_bd']);

            // Dynamic resolution: Resolve local form record by form_name, primary key, or legacy alias
            $resolvedForm = resolveDynamicFormRecord($conn, $reqId, $reqName);
            if (!$resolvedForm) {
                $conn->close();
                echo json_encode(['success' => false, 'error' => 'Form not found']);
                exit;
            }

            $targetDbId = intval($resolvedForm['form_id']);
            $targetFormName = (string)$resolvedForm['form_name'];

            $bdSynced = false;
            // Two-Way Sync: Fetch latest settings directly from Brilliant Directories API
            if ($syncBd && function_exists('callBdApi')) {
                try {
                    $bdRes = callBdApi('form/get', 'GET', ['limit' => 100]);
                    if (!empty($bdRes['message']) && is_array($bdRes['message'])) {
                        $matchedBd = null;
                        foreach ($bdRes['message'] as $bf) {
                            $bName = strtolower(trim((string)($bf['form_name'] ?? '')));
                            if (!empty($targetFormName) && $bName === strtolower($targetFormName)) {
                                $matchedBd = $bf;
                                break;
                            }
                        }

                        if ($matchedBd) {
                            $bdTitle = trim((string)($matchedBd['form_title'] ?? ''));
                            $bdActionType = !empty($matchedBd['form_action_type']) ? trim((string)$matchedBd['form_action_type']) : 'default';
                            $bdEmailRecipient = trim((string)($matchedBd['form_email_recipient'] ?? ''));
                            $bdEmailOn = intval($matchedBd['form_email_on'] ?? 0);
                            $bdEmailTemplate = trim((string)($matchedBd['email_template'] ?? ''));
                            $bdEmailAdmin = intval($matchedBd['email_admin'] ?? 0);
                            $bdEmailTemplateAdmin = trim((string)($matchedBd['email_template_admin'] ?? ''));
                            $bdFormLayout = !empty($matchedBd['form_layout']) ? trim((string)$matchedBd['form_layout']) : 'bootstrapvertical';
                            $bdFormClass = trim((string)($matchedBd['form_class'] ?? ''));
                            $bdFormStyle = trim((string)($matchedBd['form_style'] ?? ''));
                            $bdFormElementId = trim((string)($matchedBd['form_element_id'] ?? ''));
                            $bdShortCode = trim((string)($matchedBd['short_code'] ?? ''));
                            $bdFormUrl = trim((string)($matchedBd['form_url'] ?? ''));
                            $bdFormActionDiv = trim((string)($matchedBd['form_action_div'] ?? ''));
                            $bdFormTable = trim((string)($matchedBd['form_table'] ?? ''));
                            $bdTableIndex = trim((string)($matchedBd['table_index'] ?? ''));
                            $bdSuccessMsg = trim((string)($matchedBd['form_success_message'] ?? ''));
                            $bdLabelToPlaceholder = isset($matchedBd['label_to_placeholder']) ? intval($matchedBd['label_to_placeholder']) : 0;
                            $bdFormTarget = trim((string)($matchedBd['form_target'] ?? ''));

                            // Update local forms table with live BD settings
                            $updStmt = $conn->prepare("UPDATE forms SET form_title = ?, form_action_type = ?, form_email_recipient = ?, form_email_on = ?, email_template = ?, email_admin = ?, email_template_admin = ?, form_layout = ?, form_class = ?, form_style = ?, form_element_id = ?, short_code = ?, form_url = ?, form_action_div = ?, form_table = COALESCE(NULLIF(?, ''), form_table), table_index = COALESCE(NULLIF(?, ''), table_index), form_target = ?, revision_timestamp = NOW() WHERE form_id = ?");
                            if ($updStmt) {
                                $updStmt->bind_param("sssisssssssssssssi", $bdTitle, $bdActionType, $bdEmailRecipient, $bdEmailOn, $bdEmailTemplate, $bdEmailAdmin, $bdEmailTemplateAdmin, $bdFormLayout, $bdFormClass, $bdFormStyle, $bdFormElementId, $bdShortCode, $bdFormUrl, $bdFormActionDiv, $bdFormTable, $bdTableIndex, $bdFormTarget, $targetDbId);
                                $updStmt->execute();
                                $updStmt->close();
                                $bdSynced = true;
                            } else {
                                error_log("Failed to prepare UPDATE forms from BD: " . $conn->error);
                            }

                            // Update users_meta for form_success_message
                            if (!empty($bdSuccessMsg)) {
                                $chkM = $conn->prepare("SELECT meta_id FROM users_meta WHERE `database` = 'forms' AND database_id = ? AND `key` = 'form_success_message' LIMIT 1");
                                if ($chkM) {
                                    $chkM->bind_param("i", $targetDbId);
                                    $chkM->execute();
                                    $mRes = $chkM->get_result();
                                    if ($mRes && ($mRow = $mRes->fetch_assoc())) {
                                        $metaId = (int)$mRow['meta_id'];
                                        $updM = $conn->prepare("UPDATE users_meta SET value = ?, revision_timestamp = NOW() WHERE meta_id = ?");
                                        if ($updM) {
                                            $updM->bind_param("si", $bdSuccessMsg, $metaId);
                                            $updM->execute();
                                            $updM->close();
                                        }
                                    } else {
                                        $insM = $conn->prepare("INSERT INTO users_meta (`database`, database_id, `key`, value, date_added, revision_timestamp) VALUES ('forms', ?, 'form_success_message', ?, NOW(), NOW())");
                                        if ($insM) {
                                            $insM->bind_param("is", $targetDbId, $bdSuccessMsg);
                                            $insM->execute();
                                            $insM->close();
                                        }
                                    }
                                    $chkM->close();
                                }
                            }

                            // Update users_meta for form_target
                            $chkTargetM = $conn->prepare("SELECT meta_id FROM users_meta WHERE `database` = 'forms' AND database_id = ? AND `key` = 'form_target' LIMIT 1");
                            if ($chkTargetM) {
                                $chkTargetM->bind_param("i", $targetDbId);
                                $chkTargetM->execute();
                                $tmRes = $chkTargetM->get_result();
                                if ($tmRes && ($tmRow = $tmRes->fetch_assoc())) {
                                    $metaId = (int)$tmRow['meta_id'];
                                    $updTM = $conn->prepare("UPDATE users_meta SET value = ?, revision_timestamp = NOW() WHERE meta_id = ?");
                                    if ($updTM) {
                                        $updTM->bind_param("si", $bdFormTarget, $metaId);
                                        $updTM->execute();
                                        $updTM->close();
                                    }
                                } else {
                                    $insTM = $conn->prepare("INSERT INTO users_meta (`database`, database_id, `key`, value, date_added, revision_timestamp) VALUES ('forms', ?, 'form_target', ?, NOW(), NOW())");
                                    if ($insTM) {
                                        $insTM->bind_param("is", $targetDbId, $bdFormTarget);
                                        $insTM->execute();
                                        $insTM->close();
                                    }
                                }
                                $chkTargetM->close();
                            }

                            // Update users_meta for label_to_placeholder
                            $chkPlaceM = $conn->prepare("SELECT meta_id FROM users_meta WHERE `database` = 'forms' AND database_id = ? AND `key` = 'label_to_placeholder' LIMIT 1");
                            if ($chkPlaceM) {
                                $chkPlaceM->bind_param("i", $targetDbId);
                                $chkPlaceM->execute();
                                $pmRes = $chkPlaceM->get_result();
                                $pValStr = (string)$bdLabelToPlaceholder;
                                if ($pmRes && ($pmRow = $pmRes->fetch_assoc())) {
                                    $metaId = (int)$pmRow['meta_id'];
                                    $updPM = $conn->prepare("UPDATE users_meta SET value = ?, revision_timestamp = NOW() WHERE meta_id = ?");
                                    if ($updPM) {
                                        $updPM->bind_param("si", $pValStr, $metaId);
                                        $updPM->execute();
                                        $updPM->close();
                                    }
                                } else {
                                    $insPM = $conn->prepare("INSERT INTO users_meta (`database`, database_id, `key`, value, date_added, revision_timestamp) VALUES ('forms', ?, 'label_to_placeholder', ?, NOW(), NOW())");
                                    if ($insPM) {
                                        $insPM->bind_param("is", $targetDbId, $pValStr);
                                        $insPM->execute();
                                        $insPM->close();
                                    }
                                }
                                $chkPlaceM->close();
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    error_log("Error fetching form settings from BD API: " . $e->getMessage());
                }
            }

            if ($targetDbId > 0) {
                $stmt = $conn->prepare("SELECT * FROM forms WHERE form_id = ? LIMIT 1");
                $stmt->bind_param("i", $targetDbId);
            } else if (!empty($reqName)) {
                $stmt = $conn->prepare("SELECT * FROM forms WHERE form_name = ? LIMIT 1");
                $stmt->bind_param("s", $reqName);
            } else {
                $stmt = false;
            }

            if ($stmt) {
                $stmt->execute();
                $res = $stmt->get_result();
                if ($row = $res->fetch_assoc()) {
                    $actualDbId = intval($row['form_id']);
                    $successMsg = 'Thank you! Your message has been sent successfully';
                    $mStmt = $conn->prepare("SELECT value FROM users_meta WHERE `database` = 'forms' AND database_id = ? AND `key` = 'form_success_message' LIMIT 1");
                    if ($mStmt) {
                        $mStmt->bind_param("i", $actualDbId);
                        $mStmt->execute();
                        $mRes = $mStmt->get_result();
                        if (($mRow = $mRes->fetch_assoc()) && !empty($mRow['value'])) {
                            $successMsg = $mRow['value'];
                        }
                        $mStmt->close();
                    }
                    $row['form_success_message'] = $successMsg;

                    if (empty($row['form_target'])) {
                        $tStmt = $conn->prepare("SELECT value FROM users_meta WHERE `database` = 'forms' AND database_id = ? AND `key` = 'form_target' LIMIT 1");
                        if ($tStmt) {
                            $tStmt->bind_param("i", $actualDbId);
                            $tStmt->execute();
                            $tRes = $tStmt->get_result();
                            if (($tRow = $tRes->fetch_assoc()) && !empty($tRow['value'])) {
                                $row['form_target'] = $tRow['value'];
                            }
                            $tStmt->close();
                        }
                    }

                    $placeholderVal = intval($row['label_to_placeholder'] ?? 0);
                    $pStmt = $conn->prepare("SELECT value FROM users_meta WHERE `database` = 'forms' AND database_id = ? AND `key` = 'label_to_placeholder' LIMIT 1");
                    if ($pStmt) {
                        $pStmt->bind_param("i", $actualDbId);
                        $pStmt->execute();
                        $pRes = $pStmt->get_result();
                        if (($pRow = $pRes->fetch_assoc()) && isset($pRow['value'])) {
                            $placeholderVal = intval($pRow['value']);
                        }
                        $pStmt->close();
                    }
                    $row['label_to_placeholder'] = $placeholderVal;
                    $row['field_placeholder'] = $placeholderVal;

                    $conn->close();
                    echo json_encode(['success' => true, 'data' => $row, 'bd_synced' => $bdSynced]);
                    exit;
                }
                $stmt->close();
            }
            $conn->close();
            echo json_encode(['success' => false, 'error' => 'Form not found']);
            exit;
        }

        if (!function_exists('populateFormDetailsFromRow')) {
            function populateFormDetailsFromRow(&$target, $row) {
                if (!empty($row['form_id'])) $target['db_id'] = intval($row['form_id']);
                if (!empty($row['form_title'])) {
                    $target['name'] = $row['form_title'];
                    $target['form_title'] = $row['form_title'];
                }
                if (!empty($row['form_name'])) {
                    $target['form_name'] = $row['form_name'];
                    $target['shortcode'] = '[form=' . $row['form_name'] . ']';
                }
                if (isset($row['form_email_recipient'])) $target['email_recipient'] = $row['form_email_recipient'];
                if (isset($row['form_email_recipient'])) $target['form_email_recipient'] = $row['form_email_recipient'];
                if (!empty($row['form_action_type'])) $target['form_action_type'] = $row['form_action_type'];
                if (isset($row['form_target'])) $target['form_target'] = $row['form_target'];
                if (isset($row['form_success_message'])) $target['form_success_message'] = $row['form_success_message'];
                if (isset($row['form_email_on'])) $target['form_email_on'] = intval($row['form_email_on']);
                if (!empty($row['email_template'])) $target['email_template'] = $row['email_template'];
                if (isset($row['email_admin'])) $target['email_admin'] = intval($row['email_admin']);
                if (!empty($row['email_template_admin'])) $target['email_template_admin'] = $row['email_template_admin'];
                if (!empty($row['form_layout'])) $target['form_layout'] = $row['form_layout'];
                if (!empty($row['form_class'])) $target['form_class'] = $row['form_class'];
                if (isset($row['form_element_id'])) $target['form_element_id'] = $row['form_element_id'];
                if (isset($row['short_code'])) $target['short_code'] = $row['short_code'];
                if (isset($row['form_style'])) $target['form_style'] = $row['form_style'];
                if (isset($row['form_url'])) $target['form_url'] = $row['form_url'];
                if (isset($row['form_action_div'])) $target['form_action_div'] = $row['form_action_div'];
                if (!empty($row['form_table'])) $target['form_table'] = $row['form_table'];
                if (!empty($row['table_index'])) $target['table_index'] = $row['table_index'];
                if (isset($row['label_to_placeholder'])) {
                    $target['label_to_placeholder'] = intval($row['label_to_placeholder']);
                    $target['field_placeholder'] = intval($row['label_to_placeholder']);
                }
            }
        }

        // 1. Fetch Form Details for contact_form (Form 6 / 66 / 69)
        $stmt6 = $conn->prepare("SELECT * FROM forms WHERE form_name = 'contact_form' OR form_id IN (6, 66, 69) LIMIT 1");
        if ($stmt6) {
            $stmt6->execute();
            $res6 = $stmt6->get_result();
            if ($res6 && $row6 = $res6->fetch_assoc()) {
                populateFormDetailsFromRow($loadedForm6Details, $row6);
            }
            $stmt6->close();
        }

        // 2. Fetch Form Fields for contact_form (Form 6)
        $stmtF6 = $conn->prepare("SELECT * FROM form_fields WHERE form_name = 'contact_form' ORDER BY field_order ASC");
        if ($stmtF6) {
            $stmtF6->execute();
            $resF6 = $stmtF6->get_result();
            while ($row6 = $resF6->fetch_assoc()) {
                $loadedForm6Fields[] = parseFieldRowToUi($row6, $typeMap);
            }
            $stmtF6->close();
        }

        // Fetch Form Details for whmcs_signup_paid (Form 22)
        $stmt22 = $conn->prepare("SELECT * FROM forms WHERE form_name = 'whmcs_signup_paid' OR form_id IN (63, 22) LIMIT 1");
        if ($stmt22) {
            $stmt22->execute();
            $res22 = $stmt22->get_result();
            if ($res22 && $row22 = $res22->fetch_assoc()) {
                populateFormDetailsFromRow($loadedForm22Details, $row22);
            }
            $stmt22->close();
        }

        // Fetch Form Fields for whmcs_signup_paid (Form 22)
        $stmtF22 = $conn->prepare("SELECT * FROM form_fields WHERE form_name = 'whmcs_signup_paid' ORDER BY CAST(field_order AS UNSIGNED) ASC, field_id ASC");
        if ($stmtF22) {
            $stmtF22->execute();
            $resF22 = $stmtF22->get_result();
            while ($row22 = $resF22->fetch_assoc()) {
                $loadedForm22Fields[] = parseFieldRowToUi($row22, $typeMap);
            }
            $stmtF22->close();
        }

        // 3. Fetch Form Details for bootstrap_get_match (Form 23)
        $stmt23 = $conn->prepare("SELECT * FROM forms WHERE form_name = 'bootstrap_get_match' OR form_id IN (23, 30, 33, 255) LIMIT 1");
        if ($stmt23) {
            $stmt23->execute();
            $res23 = $stmt23->get_result();
            if ($res23 && $row23 = $res23->fetch_assoc()) {
                populateFormDetailsFromRow($loadedForm23Details, $row23);
            }
            $stmt23->close();
        }

        // 4. Fetch Form Fields for bootstrap_get_match (Form 23)
        $stmtF23 = $conn->prepare("SELECT * FROM form_fields WHERE form_name = 'bootstrap_get_match' ORDER BY field_order ASC, field_id ASC");
        if ($stmtF23) {
            $stmtF23->execute();
            $resF23 = $stmtF23->get_result();
            while ($row23 = $resF23->fetch_assoc()) {
                $loadedForm23Fields[] = parseFieldRowToUi($row23, $typeMap);
            }
            $stmtF23->close();
        }

        // 5. Fetch Form Details for event_fields (Form 24 / 31 / 67)
        $stmt24 = $conn->prepare("SELECT * FROM forms WHERE form_name = 'event_fields' OR form_id IN (67, 56, 31, 24, 38, 350) LIMIT 1");
        if ($stmt24) {
            $stmt24->execute();
            $res24 = $stmt24->get_result();
            if ($res24 && $row24 = $res24->fetch_assoc()) {
                populateFormDetailsFromRow($loadedForm24Details, $row24);
            }
            $stmt24->close();
        }

        // 6. Fetch Form Fields for event_fields (Form 24 / 31 / 67)
        $stmtF24 = $conn->prepare("SELECT * FROM form_fields WHERE form_name = 'event_fields' ORDER BY CAST(field_order AS UNSIGNED) ASC, field_id ASC");
        if ($stmtF24) {
            $stmtF24->execute();
            $resF24 = $stmtF24->get_result();
            while ($row24 = $resF24->fetch_assoc()) {
                $loadedForm24Fields[] = parseFieldRowToUi($row24, $typeMap);
            }
            $stmtF24->close();
        }
        if (empty($loadedForm24Fields) && file_exists(__DIR__ . '/form24_fields.json')) {
            $json24 = @json_decode(file_get_contents(__DIR__ . '/form24_fields.json'), true);
            if (is_array($json24) && !empty($json24)) {
                $loadedForm24Fields = $json24;
            }
        }

        // 7. Fetch Form Details for property_listing (Form 25)
        $stmt25 = $conn->prepare("SELECT * FROM forms WHERE form_name = 'property_listing' OR form_id = 32 OR form_id = 25 OR form_id = 349 LIMIT 1");
        if ($stmt25) {
            $stmt25->execute();
            $res25 = $stmt25->get_result();
            if ($res25 && $row25 = $res25->fetch_assoc()) {
                populateFormDetailsFromRow($loadedForm25Details, $row25);
            }
            $stmt25->close();
        }

        // 8. Fetch Form Fields for property_listing (Form 25)
        $stmtF25 = $conn->prepare("SELECT * FROM form_fields WHERE form_name = 'property_listing' ORDER BY field_order ASC");
        if ($stmtF25) {
            $stmtF25->execute();
            $resF25 = $stmtF25->get_result();
            while ($row25 = $resF25->fetch_assoc()) {
                $loadedForm25Fields[] = parseFieldRowToUi($row25, $typeMap);
            }
            $stmtF25->close();
        }

        // 9. Fetch Form Details for member_contact_details (Form 26 / DB ID 19)
        $stmt26 = $conn->prepare("SELECT * FROM forms WHERE form_name = 'member_contact_details' OR form_id = 19 OR form_id = 26 LIMIT 1");
        if ($stmt26) {
            $stmt26->execute();
            $res26 = $stmt26->get_result();
            if ($res26 && $row26 = $res26->fetch_assoc()) {
                populateFormDetailsFromRow($loadedForm26Details, $row26);
            }
            $stmt26->close();
        }

        // 10. Fetch Form Fields for member_contact_details (Form 26)
        $stmtF26 = $conn->prepare("SELECT * FROM form_fields WHERE form_name = 'member_contact_details' ORDER BY field_order ASC, field_id ASC");
        if ($stmtF26) {
            $stmtF26->execute();
            $resF26 = $stmtF26->get_result();
            while ($row26 = $resF26->fetch_assoc()) {
                $loadedForm26Fields[] = parseFieldRowToUi($row26, $typeMap);
            }
            $stmtF26->close();
        }
        // 11. Fetch Form Details for about (Form 27 / DB ID 18)
        $stmt27 = $conn->prepare("SELECT * FROM forms WHERE form_name = 'about' OR form_id = 18 OR form_id = 27 LIMIT 1");
        if ($stmt27) {
            $stmt27->execute();
            $res27 = $stmt27->get_result();
            if ($res27 && $row27 = $res27->fetch_assoc()) {
                populateFormDetailsFromRow($loadedForm27Details, $row27);
            }
            $stmt27->close();
        }

        // 12. Fetch Form Fields for about (Form 27)
        $stmtF27 = $conn->prepare("SELECT * FROM form_fields WHERE form_name = 'about' ORDER BY field_order ASC");
        if ($stmtF27) {
            $stmtF27->execute();
            $resF27 = $stmtF27->get_result();
            while ($row27 = $resF27->fetch_assoc()) {
                $loadedForm27Fields[] = parseFieldRowToUi($row27, $typeMap);
            }
            $stmtF27->close();
        }

        // 13. Fetch Form Details for member_listing_details (Form 28 / DB ID 20)
        $stmt28 = $conn->prepare("SELECT * FROM forms WHERE form_name = 'member_listing_details' OR form_id = 20 OR form_id = 28 LIMIT 1");
        if ($stmt28) {
            $stmt28->execute();
            $res28 = $stmt28->get_result();
            if ($res28 && $row28 = $res28->fetch_assoc()) {
                populateFormDetailsFromRow($loadedForm28Details, $row28);
            }
            $stmt28->close();
        }

        // 14. Fetch Form Fields for member_listing_details (Form 28)
        $stmtF28 = $conn->prepare("SELECT * FROM form_fields WHERE form_name = 'member_listing_details' ORDER BY field_order ASC");
        if ($stmtF28) {
            $stmtF28->execute();
            $resF28 = $stmtF28->get_result();
            while ($row28 = $resF28->fetch_assoc()) {
                $loadedForm28Fields[] = parseFieldRowToUi($row28, $typeMap);
            }
            $stmtF28->close();
        }

        // 15. Fetch Form Details for signup_free (Form 13 / DB ID 13 / Form 16)
        $stmt13 = $conn->prepare("SELECT * FROM forms WHERE form_name = 'signup_free' OR form_id = 13 LIMIT 1");
        if ($stmt13) {
            $stmt13->execute();
            $res13 = $stmt13->get_result();
            if ($res13 && $row13 = $res13->fetch_assoc()) {
                populateFormDetailsFromRow($loadedForm13Details, $row13);
            }
            $stmt13->close();
        }

        // 16. Fetch Form Fields for signup_free (Form 13 / Form 16)
        $stmtF13 = $conn->prepare("SELECT * FROM form_fields WHERE form_name = 'signup_free' ORDER BY CAST(field_order AS UNSIGNED) ASC, field_id ASC");
        if ($stmtF13) {
            $stmtF13->execute();
            $resF13 = $stmtF13->get_result();
            while ($row13 = $resF13->fetch_assoc()) {
                $loadedForm13Fields[] = parseFieldRowToUi($row13, $typeMap);
            }
            $stmtF13->close();
        }

        // Fetch success messages for forms from users_meta
        $mStmt = $conn->prepare("SELECT value FROM users_meta WHERE `database` = 'forms' AND database_id = ? AND `key` = 'form_success_message' LIMIT 1");
        if ($mStmt) {
            $formsToFetchMeta = [
                13 => &$loadedForm13Details,
                16 => &$loadedForm16Details,
                6 => &$loadedForm6Details,
                33 => &$loadedForm33Details,
                31 => &$loadedForm31Details,
                32 => &$loadedForm32Details,
                19 => &$loadedForm19Details,
                18 => &$loadedForm18Details,
                20 => &$loadedForm20Details,
                22 => &$loadedForm22Details,
                23 => &$loadedForm23Details,
                24 => &$loadedForm24Details,
                25 => &$loadedForm25Details,
                26 => &$loadedForm26Details,
                27 => &$loadedForm27Details,
                28 => &$loadedForm28Details
            ];
            foreach ($formsToFetchMeta as $fKey => &$fObj) {
                $dbFid = intval($fObj['db_id'] ?? 0);
                if ($dbFid > 0) {
                    $mStmt->bind_param("i", $dbFid);
                    $mStmt->execute();
                    $mRes = $mStmt->get_result();
                    if ($mRow = $mRes->fetch_assoc()) {
                        if (!empty($mRow['value'])) {
                            $fObj['form_success_message'] = $mRow['value'];
                        }
                    }
                }
            }
            unset($fObj);
            $mStmt->close();
        }

        // Fetch all forms from database table `forms` for Form Manager list table and full settings
        $allDbFormsList = [];
        $allDbFormsFullSettings = [];
        $formsListRes = $conn->query("SELECT * FROM forms ORDER BY form_id ASC");
        if ($formsListRes) {
            while ($fRow = $formsListRes->fetch_assoc()) {
                $fId = (int)$fRow['form_id'];
                $fName = (string)$fRow['form_name'];
                $fTitle = (string)($fRow['form_title'] ?? '');
                $sCode = (string)($fRow['short_code'] ?? ('[form=' . $fName . ']'));
                if (empty($sCode)) {
                    $sCode = '[form=' . $fName . ']';
                }

                $allDbFormsList[] = [
                    'form_id'            => $fId,
                    'form_name'          => $fName,
                    'form_title'         => $fTitle,
                    'short_code'         => $sCode,
                    'revision_timestamp' => (string)($fRow['revision_timestamp'] ?? '')
                ];

                $allDbFormsFullSettings[$fId] = [
                    'form_id'              => $fId,
                    'db_id'                => $fId,
                    'form_name'            => $fName,
                    'form_title'           => $fTitle,
                    'name'                 => $fTitle,
                    'short_code'           => $sCode,
                    'shortcode'            => $sCode,
                    'form_action_type'     => (string)($fRow['form_action_type'] ?? 'default'),
                    'form_target'          => (string)($fRow['form_target'] ?? ''),
                    'form_email_on'        => (int)($fRow['form_email_on'] ?? 0),
                    'email_template'       => (string)($fRow['email_template'] ?? ''),
                    'email_admin'          => (int)($fRow['email_admin'] ?? 1),
                    'email_template_admin' => (string)($fRow['email_template_admin'] ?? ''),
                    'form_email_recipient' => (string)($fRow['form_email_recipient'] ?? ''),
                    'email_recipient'      => (string)($fRow['form_email_recipient'] ?? ''),
                    'form_layout'          => (string)($fRow['form_layout'] ?? ''),
                    'form_class'           => (string)($fRow['form_class'] ?? ''),
                    'form_element_id'      => (string)($fRow['form_element_id'] ?? ''),
                    'form_style'           => (string)($fRow['form_style'] ?? ''),
                    'form_url'             => (string)($fRow['form_url'] ?? ''),
                    'form_action_div'      => (string)($fRow['form_action_div'] ?? ''),
                    'form_table'           => (string)($fRow['form_table'] ?? ''),
                    'table_index'          => (string)($fRow['table_index'] ?? ''),
                    'revision_timestamp'   => (string)($fRow['revision_timestamp'] ?? ''),
                    'form_success_message' => 'Thank you! Your message has been sent successfully',
                    'label_to_placeholder' => 0,
                    'field_placeholder'    => 0
                ];
            }
            $formsListRes->close();
        }

        // Hydrate users_meta for all forms in bulk
        if (!empty($allDbFormsFullSettings)) {
            $mRes = $conn->query("SELECT database_id, `key`, `value` FROM users_meta WHERE `database` = 'forms' AND `key` IN ('form_success_message', 'label_to_placeholder', 'form_target')");
            if ($mRes) {
                while ($mRow = $mRes->fetch_assoc()) {
                    $mFid = (int)$mRow['database_id'];
                    if (isset($allDbFormsFullSettings[$mFid])) {
                        if ($mRow['key'] === 'form_success_message' && !empty($mRow['value'])) {
                            $allDbFormsFullSettings[$mFid]['form_success_message'] = $mRow['value'];
                        } elseif ($mRow['key'] === 'label_to_placeholder') {
                            $allDbFormsFullSettings[$mFid]['label_to_placeholder'] = (int)$mRow['value'];
                            $allDbFormsFullSettings[$mFid]['field_placeholder'] = (int)$mRow['value'];
                        } elseif ($mRow['key'] === 'form_target' && empty($allDbFormsFullSettings[$mFid]['form_target'])) {
                            $allDbFormsFullSettings[$mFid]['form_target'] = $mRow['value'];
                        }
                    }
                }
                $mRes->close();
            }
        }

        // Keep individual $loadedFormXXDetails in sync with fresh database values
        if (isset($allDbFormsFullSettings[66])) $loadedForm6Details = array_merge($loadedForm6Details, $allDbFormsFullSettings[66]);
        if (isset($allDbFormsFullSettings[63])) $loadedForm22Details = array_merge($loadedForm22Details, $allDbFormsFullSettings[63]);
        if (isset($allDbFormsFullSettings[64])) $loadedForm33Details = array_merge($loadedForm33Details, $allDbFormsFullSettings[64]);
        if (isset($allDbFormsFullSettings[67])) $loadedForm31Details = array_merge($loadedForm31Details, $allDbFormsFullSettings[67]);
        if (isset($allDbFormsFullSettings[65])) $loadedForm32Details = array_merge($loadedForm32Details, $allDbFormsFullSettings[65]);
        if (isset($allDbFormsFullSettings[19])) $loadedForm19Details = array_merge($loadedForm19Details, $allDbFormsFullSettings[19]);
        if (isset($allDbFormsFullSettings[18])) $loadedForm18Details = array_merge($loadedForm18Details, $allDbFormsFullSettings[18]);
        if (isset($allDbFormsFullSettings[20])) $loadedForm20Details = array_merge($loadedForm20Details, $allDbFormsFullSettings[20]);
        if (isset($allDbFormsFullSettings[13])) $loadedForm13Details = array_merge($loadedForm13Details, $allDbFormsFullSettings[13]);

        // Dynamically load form fields for ALL forms from MySQL form_fields table
        $allFormsFieldsMapById = [];
        $allFormsFieldsMapByName = [];
        $allFieldsRes = $conn->query("SELECT * FROM form_fields ORDER BY form_name ASC, field_order ASC");
        if ($allFieldsRes) {
            $groupedFieldsByName = [];
            while ($fRow = $allFieldsRes->fetch_assoc()) {
                $fNameKey = strtolower(trim($fRow['form_name'] ?? ''));
                if ($fNameKey !== '') {
                    $groupedFieldsByName[$fNameKey][] = parseFieldRowToUi($fRow, $typeMap);
                }
            }
            $allFieldsRes->close();

            foreach ($allDbFormsList as $fInfo) {
                $fid = (int)$fInfo['form_id'];
                $fname = strtolower(trim($fInfo['form_name']));
                if (isset($groupedFieldsByName[$fname])) {
                    $allFormsFieldsMapById[$fid] = $groupedFieldsByName[$fname];
                    $allFormsFieldsMapByName[$fname] = $groupedFieldsByName[$fname];
                }
            }
        }
    }
} catch (Throwable $e) {
    // Database access exception
    error_log("Form Manager data load exception: " . $e->getMessage());
}

// Fallback: If forms table was empty, synchronize directly from Brilliant Directories and save into localhost MySQL database
if (empty($allDbFormsList)) {
    try {
        $dbConn = getFormBuilderDbConn();
        if ($dbConn && function_exists('syncFormsFromBrilliantDirectories')) {
            $syncRes = syncFormsFromBrilliantDirectories($dbConn);
            if (($syncRes['status'] ?? '') === 'success') {
                $freshListRes = $dbConn->query("SELECT form_id, form_name, form_title, short_code, revision_timestamp FROM forms ORDER BY form_id ASC");
                if ($freshListRes) {
                    while ($fRow = $freshListRes->fetch_assoc()) {
                        $allDbFormsList[] = [
                            'form_id'            => (int)$fRow['form_id'],
                            'form_name'          => (string)$fRow['form_name'],
                            'form_title'         => (string)($fRow['form_title'] ?? ''),
                            'short_code'         => (string)($fRow['short_code'] ?? ''),
                            'revision_timestamp' => (string)($fRow['revision_timestamp'] ?? '')
                        ];
                    }
                    $freshListRes->close();
                }
            }
        }
    } catch (Throwable $e) {
        error_log("Fallback BD API sync exception: " . $e->getMessage());
    }
}

// Database is the single source of truth for form settings.
// Stale JSON file settings are only used if the database settings are not available.
$settingsBackupFile = __DIR__ . '/form_settings_data.json';
if (file_exists($settingsBackupFile) && empty($allDbFormsFullSettings)) {
    $fileSettings = json_decode(@file_get_contents($settingsBackupFile), true);
    if (is_array($fileSettings)) {
        if (!empty($fileSettings['form_6'])) $loadedForm6Details = array_merge($loadedForm6Details, $fileSettings['form_6']);
        if (!empty($fileSettings['form_22'])) $loadedForm22Details = array_merge($loadedForm22Details, $fileSettings['form_22']);
        if (!empty($fileSettings['form_33'])) $loadedForm33Details = array_merge($loadedForm33Details, $fileSettings['form_33']);
        if (!empty($fileSettings['form_31'])) $loadedForm31Details = array_merge($loadedForm31Details, $fileSettings['form_31']);
        if (!empty($fileSettings['form_32'])) $loadedForm32Details = array_merge($loadedForm32Details, $fileSettings['form_32']);
        if (!empty($fileSettings['form_19'])) $loadedForm19Details = array_merge($loadedForm19Details, $fileSettings['form_19']);
        if (!empty($fileSettings['form_18'])) $loadedForm18Details = array_merge($loadedForm18Details, $fileSettings['form_18']);
        if (!empty($fileSettings['form_20'])) $loadedForm20Details = array_merge($loadedForm20Details, $fileSettings['form_20']);
        if (!empty($fileSettings['form_13'])) $loadedForm13Details = array_merge($loadedForm13Details, $fileSettings['form_13']);
    }
}

// Offline fallback for saving form settings if DB offline
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_GET['action']) && $_GET['action'] === 'save_form_settings') {
    header('Content-Type: application/json');
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true);
    if ($data) {
        $formId = intval($data['form_id'] ?? 0);
        $dataFile = __DIR__ . '/form_settings_data.json';
        $existingSettings = [];
        if (file_exists($dataFile)) {
            $existingSettings = json_decode(@file_get_contents($dataFile), true) ?: [];
        }
        $existingSettings['form_' . $formId] = array_merge($existingSettings['form_' . $formId] ?? [], $data, ['updated_at' => date('Y-m-d H:i:s')]);
        @file_put_contents($dataFile, json_encode($existingSettings, JSON_PRETTY_PRINT));
        echo json_encode(['success' => true, 'message' => 'Settings saved successfully']);
        exit;
    }
}

if (empty($loadedForm22Fields)) {
    $fallbackJson22 = @file_get_contents(__DIR__ . '/form22_fields.json');
    if ($fallbackJson22) {
        $loadedForm22Fields = json_decode($fallbackJson22, true);
    }
}

if (empty($loadedForm13Fields)) {
    $fallbackJson13 = @file_get_contents(__DIR__ . '/form13_fields.json');
    if ($fallbackJson13) {
        $loadedForm13Fields = json_decode($fallbackJson13, true);
    }
}

if (empty($loadedForm28Fields)) {
    $fallbackJson28 = @file_get_contents(__DIR__ . '/form28_fields.json');
    if ($fallbackJson28) {
        $loadedForm28Fields = json_decode($fallbackJson28, true);
    }
}



if (empty($loadedForm23Fields)) {
    $fallbackJson23 = @file_get_contents(__DIR__ . '/form23_fields.json');
    if ($fallbackJson23) {
        $loadedForm23Fields = json_decode($fallbackJson23, true);
    }
}

if (empty($loadedForm24Fields)) {
    $fallbackJson24 = @file_get_contents(__DIR__ . '/form24_fields.json');
    if ($fallbackJson24) {
        $loadedForm24Fields = json_decode($fallbackJson24, true);
    }
}

if (empty($loadedForm25Fields)) {
    $fallbackJson25 = @file_get_contents(__DIR__ . '/form25_fields.json');
    if ($fallbackJson25) {
        $loadedForm25Fields = json_decode($fallbackJson25, true);
    }
}

if (empty($loadedForm27Fields)) {
    $fallbackJson27 = @file_get_contents(__DIR__ . '/form27_fields.json');
    if ($fallbackJson27) {
        $loadedForm27Fields = json_decode($fallbackJson27, true);
    }
}



if (empty($loadedForm26Fields)) {
    $fallbackJson = @file_get_contents(__DIR__ . '/form26_fields.json');
    if ($fallbackJson) {
        $loadedForm26Fields = json_decode($fallbackJson, true);
    }
}

$dbCountriesList = [];
$dbStatesList = [];
if ($conn && !$conn->connect_error) {
    $cRes = $conn->query("SELECT country_code, country_name FROM list_countries WHERE active != '0' ORDER BY country_name ASC");
    if ($cRes) {
        while ($r = $cRes->fetch_assoc()) {
            $dbCountriesList[] = $r;
        }
        $cRes->close();
    }
    $sRes = $conn->query("SELECT code, name, country_id FROM list_states ORDER BY name ASC");
    if ($sRes) {
        while ($r = $sRes->fetch_assoc()) {
            $dbStatesList[] = $r;
        }
        $sRes->close();
    }
}

if (!function_exists('fbGetApprovedFormTables')) {
    function fbGetApprovedFormTables($conn): array {
        if (!$conn || $conn->connect_error) {
            return [];
        }
        $blockedExact = [
            '301_redirects', 'zohocrm', 'bd_webhooks', 'business_data_api_task', 'business_data_logs',
            'email_confirmations', 'email_log', 'email_schedule', 'form_fields', 'forms', 'login',
            'password_retrieval_sessions', 'plugin_records', 'post_transactions', 'trainer_google_tokens',
            'universal_search_cache', 'users_auth'
        ];
        $blockedPrefixes = ['admin_', 'bd_api_', 'bd_sync_', 'email_auto_', 'email_outbox', 'installer_'];
        $tables = [];
        $res = $conn->query("SHOW TABLES");
        if ($res) {
            while ($row = $res->fetch_row()) {
                $tbl = (string)($row[0] ?? '');
                if ($tbl === '') continue;
                $lower = strtolower($tbl);
                if (in_array($lower, $blockedExact, true)) continue;
                $isBlocked = false;
                foreach ($blockedPrefixes as $pfx) {
                    if (strpos($lower, $pfx) === 0) {
                        $isBlocked = true;
                        break;
                    }
                }
                if ($isBlocked) continue;
                $pk = '';
                $pkRes = @$conn->query("SHOW KEYS FROM `" . $conn->real_escape_string($tbl) . "` WHERE Key_name = 'PRIMARY'");
                if ($pkRes) {
                    if ($pkRow = $pkRes->fetch_assoc()) {
                        $pk = (string)($pkRow['Column_name'] ?? '');
                    }
                    $pkRes->close();
                }
                $tables[] = ['table' => $tbl, 'primary_key' => $pk];
            }
            $res->close();
        }
        usort($tables, static function ($a, $b) {
            return strcasecmp($a['table'], $b['table']);
        });
        return $tables;
    }
}

$approvedFormTables = fbGetApprovedFormTables($conn);

if (($_GET['action'] ?? $_POST['action'] ?? '') === 'get_form_tables') {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => true, 'tables' => $approvedFormTables]);
    exit;
}

$dbWebsiteLabelsMap = [];
if ($conn && !$conn->connect_error) {
    $lRes = @$conn->query("SELECT label_name, label_text FROM website_labels");
    if ($lRes) {
        while ($lr = $lRes->fetch_assoc()) {
            $lk = trim((string)($lr['label_name'] ?? ''));
            if ($lk !== '') {
                $dbWebsiteLabelsMap[strtolower($lk)] = (string)($lr['label_text'] ?? '');
            }
        }
        $lRes->close();
    }
}

// Fallthrough safety: Never send HTML to an AJAX caller expecting JSON
$unhandledAjaxAction = $_GET['action'] ?? $_POST['action'] ?? '';
if (!empty($unhandledAjaxAction) && ((!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || in_array($unhandledAjaxAction, ['sync_from_bd', 'sync_bd', 'get_forms', 'list_forms', 'get_form_settings', 'get_form_fields', 'save_form_fields', 'save_form_settings'], true))) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => "Unhandled AJAX action: $unhandledAjaxAction"]);
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    
    <!-- Google Fonts: Open Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Open+Sans:ital,wght@0,400;0,600;0,700;1,400&display=swap" rel="stylesheet">
    
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        :root {
            --topbar-bg: #14181d;
            --topbar-border: #0d1014;
            --topbar-input-bg: #1e2631;
            --topbar-input-border: #2c3847;
            
            --sidebar-bg: #14181d;
            --sidebar-hover: #1e242c;
            --sidebar-border: #14181d;
            --sidebar-active-teal: #00796b;
            --sidebar-text: #cbd5e1;
            --sidebar-text-bright: #ffffff;
            --flyout-bg: #1e242c;
            --flyout-border: rgba(255, 255, 255, 0.08);
            
            --badge-amber-bg: #f97316;
            --badge-amber-text: #ffffff;
            
            --flash-sale-bg: linear-gradient(90deg, #073b33 0%, #0c4d43 50%, #073b33 100%);
            --flash-sale-border: #052c26;
            
            --body-bg: #14181d;
            --card-navy-header: #1f2d3d;
            --btn-blue: #1e60d5;
            --btn-blue-hover: #1652bd;
            --btn-orange: #f27405;
            --btn-orange-hover: #db6803;
            --btn-quick-purple: #5c53c4;
            --btn-quick-purple-hover: #4e45b0;
            --btn-navy: #1f3044;
            --btn-navy-hover: #2a415a;
            --btn-dark-edit: #1f3044;
            --btn-dark-edit-hover: #2a415a;
            --btn-help-teal: #0284c7;
            --btn-help-teal-hover: #0369a1;
            
            --border-light: #d0d7de;
            --border-table: #e5e7eb;
            --border-table-header: #cbd5e1;
            --table-header-bg: #edf1f5;
            --text-dark: #1e293b;
            --text-muted: #64748b;
            --text-heading: #0f172a;
            
            --callout-bg: #ffffff;
            --callout-border: #bfdbfe;
            --callout-text: #334155;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Open Sans', 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--body-bg);
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            font-size: 13px;
        }

        /* Scrollbars */
        ::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* =========================================================
           TOPBAR NAVIGATION
           ========================================================= */
        .admin-topbar {
            background-color: var(--topbar-bg);
            border-bottom: 1px solid var(--topbar-border);
            color: #fff;
            position: sticky;
            top: 0;
            z-index: 1000;
            width: 100%;
        }

        .topbar-main-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 16px;
            height: 48px;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            color: #cbd5e1;
            font-size: 18px;
            cursor: pointer;
            padding: 4px 8px;
        }

        .switch-website-link {
            color: #cbd5e1;
            text-decoration: none;
            font-size: 12.5px;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: color 0.15s;
        }
        .switch-website-link:hover {
            color: #fff;
        }

        .search-group {
            display: flex;
            align-items: center;
            background: var(--topbar-input-bg);
            border: 1px solid var(--topbar-input-border);
            border-radius: 4px;
            overflow: hidden;
            height: 32px;
        }

        .search-scope-select {
            background: transparent;
            border: none;
            border-right: 1px solid var(--topbar-input-border);
            color: #cbd5e1;
            font-size: 12px;
            padding: 0 8px;
            height: 100%;
            outline: none;
            cursor: pointer;
        }
        .search-scope-select option {
            background: var(--topbar-bg);
            color: #fff;
        }

        .search-input-field {
            background: transparent;
            border: none;
            color: #fff;
            font-size: 12px;
            padding: 0 10px;
            height: 100%;
            width: 170px;
            outline: none;
        }
        .search-input-field::placeholder {
            color: #64748b;
        }

        .search-btn {
            background: transparent;
            border: none;
            color: #94a3b8;
            padding: 0 10px;
            cursor: pointer;
            font-size: 11px;
        }
        .search-btn:hover {
            color: #fff;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-quick-create {
            background-color: var(--btn-quick-purple);
            color: #fff;
            border: none;
            border-radius: 4px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s;
            height: 32px;
        }
        .btn-quick-create:hover {
            background-color: var(--btn-quick-purple-hover);
        }

        .btn-visit-website {
            background-color: var(--btn-orange);
            color: #fff;
            border: none;
            border-radius: 4px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s;
            height: 32px;
        }
        .btn-visit-website:hover {
            background-color: var(--btn-orange-hover);
            color: #fff;
        }

        .account-dropdown-trigger {
            background: transparent;
            border: none;
            color: #cbd5e1;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 4px;
            transition: background 0.15s;
        }
        .account-dropdown-trigger:hover {
            background: #282e38;
            color: #fff;
        }

        .user-avatar-circle {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #6366f1;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 11px;
        }

        /* Flash Sale Banner hidden to match reference screenshot */
        .flash-sale-banner {
            display: none !important;
        }

        .flash-sale-left {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14.5px;
            font-weight: 700;
            letter-spacing: -0.2px;
            color: #ffffff;
        }

        .flash-sale-bolt {
            color: #ff9800;
            font-size: 15px;
            animation: pulseBolt 1.8s infinite;
        }

        @keyframes pulseBolt {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.15); color: #ffd700; }
        }

        .flash-sale-right {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .flash-sale-text-block {
            text-align: right;
            line-height: 1.25;
        }

        .flash-sale-title {
            font-size: 12.5px;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: 0.2px;
        }

        .flash-sale-subtitle {
            font-size: 10px;
            color: #a7f3d0;
            font-weight: 500;
        }

        .btn-flash-buy {
            background: #facc15;
            color: #000000;
            font-size: 11.5px;
            font-weight: 800;
            border: none;
            border-radius: 4px;
            padding: 5px 12px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s;
            box-shadow: 0 1px 3px rgba(0,0,0,0.25);
            letter-spacing: 0.3px;
        }
        .btn-flash-buy:hover {
            background: #eab308;
            transform: translateY(-1px);
        }

        .flash-sale-close-btn {
            background: transparent;
            border: none;
            color: #a7f3d0;
            font-size: 14px;
            cursor: pointer;
            padding: 2px 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.15s;
        }
        .flash-sale-close-btn:hover {
            color: #ffffff;
        }

        /* =========================================================
           SUBHEADER METADATA ROW
           ========================================================= */
        .meta-subrow {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            padding: 4px 0 12px 0;
            gap: 16px;
            font-size: 11px;
            color: #718096;
        }

        .build-version-info {
            letter-spacing: 0.1px;
            color: #8892a0;
        }
        .build-version-info strong {
            color: #64748b;
        }

        .btn-refresh-live {
            background: #1f3044;
            border: 1px solid #2e4764;
            color: #ffffff;
            border-radius: 4px;
            padding: 5px 12px;
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s;
        }
        .btn-refresh-live:hover {
            background: #2a415a;
            border-color: #3b5b88;
        }
        .btn-refresh-live i.spinning {
            animation: fa-spin 0.8s infinite linear;
        }

        /* =========================================================
           LAYOUT STRUCTURE (SIDEBAR + MAIN)
           ========================================================= */
        .admin-layout-container {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-height: calc(100vh - 48px);
            position: relative;
            background-color: var(--body-bg);
            margin-left: 200px;
            transition: margin-left 0.2s ease;
        }

        .main_sidemenu:not(.open) ~ .admin-layout-container,
        .admin-layout-container:not(.menu_open) {
            margin-left: 55px;
        }

        .admin-topbar ~ .main_sidemenu,
        .main_sidemenu {
            top: 48px !important;
        }

        .main_sidemenu > ul > li > ul > li.active > a {
            color: #ffffff !important;
            background: #00796b !important;
            font-weight: 600 !important;
        }

        /* =========================================================
           MAIN APPLICATION CONTENT
           ========================================================= */
        .admin-main-content {
            flex: 1;
            padding: 10px 24px 40px 24px;
            background-color: #ffffff;
            border-top-left-radius: 16px;
            min-width: 0; /* Prevents flex overflow */
            min-height: calc(100vh - 48px);
            box-shadow: -2px -2px 10px rgba(0, 0, 0, 0.12);
        }

        /* Page Heading Callout Row */
        .page-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 16px;
        }

        .info-callout-banner {
            flex: 1;
            background-color: #ffffff;
            border: 1px solid #bfdbfe;
            border-radius: 6px;
            padding: 12px 18px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #334155;
            font-size: 13px;
            line-height: 1.4;
        }
        .info-callout-banner i {
            color: #1d72b8;
            font-size: 16px;
            flex-shrink: 0;
        }
        .info-callout-banner strong {
            color: #1e3a52;
            font-weight: 700;
        }

        .btn-new-form {
            background-color: #1e60d5;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 10px 20px;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
            box-shadow: 0 1px 3px rgba(0,0,0,0.12);
            transition: background-color 0.15s, transform 0.1s;
        }
        .btn-new-form:hover {
            background-color: #1652bd;
        }
        .btn-new-form:active {
            transform: scale(0.98);
        }

        .btn-bd-sync {
            background-color: #0284c7;
            color: #ffffff;
            border: 1px solid #0369a1;
            border-radius: 4px;
            padding: 8px 16px;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            white-space: nowrap;
            box-shadow: 0 1px 3px rgba(0,0,0,0.12);
            transition: background-color 0.15s, border-color 0.15s, transform 0.1s;
        }
        .btn-bd-sync:hover {
            background-color: #0369a1;
            border-color: #075985;
        }
        .btn-bd-sync:active {
            transform: scale(0.98);
        }
        .btn-bd-sync:disabled {
            opacity: 0.75;
            cursor: not-allowed;
        }
        .btn-bd-sync i.fa-spin {
            animation: fa-spin 0.8s infinite linear;
        }

        /* =========================================================
           DATA TABLE & CONTROLS CONTAINER
           ========================================================= */
        .table-panel-card {
            background: #ffffff;
            border: 1px solid var(--border-light);
            border-radius: 4px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.05);
            overflow: hidden;
        }

        /* Navy Filter & Action Controls Bar (Exact Match) */
        .table-controls-bar {
            background-color: #1f2d3d;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .controls-left {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .controls-right {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .ctrl-select {
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            height: 33px;
            padding: 0 28px 0 12px;
            font-size: 12px;
            font-weight: 600;
            color: #1e293b;
            outline: none;
            cursor: pointer;
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%2364748b'%3e%3cpath d='M7 10l5 5 5-5z'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 8px center;
            background-size: 16px;
            transition: border-color 0.15s;
        }
        .ctrl-select:focus {
            border-color: #1e60d5;
        }

        .btn-ctrl-apply {
            background-color: #203a56;
            color: #ffffff;
            border: 1px solid #2e4a68;
            border-radius: 4px;
            height: 33px;
            padding: 0 16px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s;
        }
        .btn-ctrl-apply:hover {
            background-color: #2a4c72;
        }

        .keyword-search-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .keyword-search-wrap .search-icon {
            position: absolute;
            left: 10px;
            color: #94a3b8;
            font-size: 12px;
            pointer-events: none;
        }
        .keyword-search-input {
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            height: 33px;
            padding: 0 24px 0 30px;
            font-size: 12px;
            color: #1e293b;
            outline: none;
            width: 175px;
            transition: width 0.2s, border-color 0.15s;
        }
        .keyword-search-input:focus {
            border-color: #1e60d5;
            width: 210px;
        }
        .keyword-search-input::placeholder {
            color: #94a3b8;
        }
        .clear-search-btn {
            position: absolute;
            right: 8px;
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            font-size: 14px;
            display: none;
        }

        /* =========================================================
           FORMS DATA TABLE (EXACT TABLE COLUMNS, BORDERS, SPACING)
           ========================================================= */
        .table-responsive-container {
            width: 100%;
            overflow-x: auto;
        }

        .bd-forms-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 13px;
        }

        .bd-forms-table th {
            background-color: var(--table-header-bg);
            color: #334155;
            font-weight: 600;
            font-size: 12.5px;
            padding: 10px 14px;
            border-bottom: 2px solid var(--border-table-header);
            white-space: nowrap;
        }

        .bd-forms-table td {
            padding: 12px 14px;
            border-bottom: 1px solid var(--border-table);
            vertical-align: middle;
            background-color: #ffffff;
            transition: background-color 0.12s;
        }

        .bd-forms-table tr:hover td {
            background-color: #f8fafc;
        }

        .bd-forms-table tr.selected td {
            background-color: #f0f7ff;
        }

        /* Column Sizing */
        .col-checkbox {
            width: 44px;
            text-align: center;
        }
        .col-actions {
            width: 145px;
            white-space: nowrap;
        }
        .col-preview {
            width: 110px;
            text-align: center;
        }
        .col-name {
            min-width: 280px;
        }
        .col-shortcode {
            min-width: 240px;
        }

        /* Custom Checkbox */
        .bd-checkbox {
            cursor: pointer;
            width: 15px;
            height: 15px;
            accent-color: var(--btn-blue);
        }

        /* Row Actions Buttons (Edit + Dropdown) */
        .actions-btn-group {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            position: relative;
        }

        .btn-table-edit {
            background-color: var(--btn-dark-edit);
            color: #ffffff;
            border: none;
            border-radius: 3px;
            padding: 5px 14px;
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .btn-table-edit:hover {
            background-color: var(--btn-dark-edit-hover);
            color: #ffffff;
        }

        .row-dropdown-wrapper {
            position: relative;
        }

        .btn-table-actions {
            background-color: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
            border-radius: 3px;
            padding: 5px 9px;
            font-size: 11.5px;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.15s;
        }
        .btn-table-actions:hover {
            background-color: #f1f5f9;
            border-color: #94a3b8;
        }

        .row-action-menu {
            position: absolute;
            top: 100%;
            left: 0;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.14);
            min-width: 155px;
            display: none;
            flex-direction: column;
            z-index: 1050;
            padding: 4px 0;
            margin-top: 3px;
        }
        .row-action-menu.active {
            display: flex;
        }
        .row-action-menu a {
            padding: 7px 14px;
            font-size: 12px;
            color: #334155;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.12s;
        }
        .row-action-menu a:hover {
            background-color: #f1f5f9;
            color: var(--btn-blue);
        }
        .row-action-menu .dropdown-divider {
            height: 1px;
            background-color: #e2e8f0;
            margin: 4px 0;
        }
        .row-action-menu a.text-danger:hover {
            color: #dc2626;
            background-color: #fef2f2;
        }

        /* =========================================================
           FORM PREVIEW THUMBNAILS (MATCHING SCREENSHOT)
           ========================================================= */
        .preview-thumb-card {
            width: 82px;
            height: 52px;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 3px;
            display: flex;
            flex-direction: column;
            padding: 5px 6px;
            gap: 3px;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            transition: transform 0.15s, box-shadow 0.15s, border-color 0.15s;
            margin: 0 auto;
        }
        .preview-thumb-card:hover {
            transform: scale(1.04);
            box-shadow: 0 3px 8px rgba(0,0,0,0.15);
            border-color: #0284c7;
        }

        .thumb-line {
            height: 4px;
            background: #cbd5e1;
            border-radius: 1px;
            width: 100%;
        }
        .thumb-line.short {
            width: 65%;
        }
        .thumb-line.header {
            height: 5px;
            background: #94a3b8;
            margin-bottom: 2px;
        }
        .thumb-input-box {
            height: 7px;
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 1px;
            width: 100%;
        }
        .thumb-btn {
            height: 6px;
            width: 40%;
            background: #0284c7;
            border-radius: 1px;
            margin-top: 2px;
        }
        .thumb-btn.red,
        .thumb-billing-bar {
            background: #8b263e;
            height: 7px;
            width: 65%;
            border-radius: 1px;
            margin-top: 2px;
        }
        .thumb-btn.amber {
            background: #e09543;
        }

        .thumb-hover-overlay {
            position: absolute;
            inset: 0;
            background: rgba(15, 23, 42, 0.65);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 13px;
            opacity: 0;
            transition: opacity 0.15s ease;
        }
        .preview-thumb-card:hover .thumb-hover-overlay {
            opacity: 1;
        }

        /* Form Name Typography */
        .form-name-title {
            color: #1e293b;
            font-weight: 600;
            font-size: 13px;
            line-height: 1.4;
            display: block;
        }
        .form-name-type-badge {
            font-size: 10.5px;
            color: #64748b;
            margin-top: 2px;
            display: inline-block;
        }

        /* Shortcode Column Layout */
        .shortcode-wrapper {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            width: 100%;
        }

        .shortcode-plain {
            font-size: 13px;
            color: #334155;
            cursor: pointer;
            transition: color 0.15s;
            white-space: nowrap;
            user-select: all;
        }
        .shortcode-plain:hover {
            color: #1e60d5;
        }

        .last-update-text {
            color: #8892a0;
            font-size: 11px;
            white-space: nowrap;
            text-align: right;
            margin-left: auto;
        }

        /* Empty Search Notice */
        .no-records-row {
            text-align: center;
            padding: 36px 16px !important;
            color: #64748b;
            font-size: 13.5px;
        }

        /* Table Bottom Info Bar */
        .table-bottom-bar {
            padding: 10px 16px;
            background: #f8fafc;
            border-top: 1px solid var(--border-table);
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            color: #64748b;
        }

        /* =========================================================
           HELP CENTER FLOATING BUTTON & MASCOT (EXACT SCREENSHOT)
           ========================================================= */
        .help-center-floating-box {
            position: fixed;
            bottom: 20px;
            right: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 1000;
        }

        .help-mascot-avatar {
            width: 38px;
            height: 38px;
            background: #ffcc00;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
            position: relative;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .help-mascot-avatar:hover {
            transform: scale(1.1);
        }

        .btn-help-center {
            background-color: var(--btn-help-teal);
            color: #ffffff;
            border: none;
            border-radius: 20px;
            padding: 8px 16px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 4px 12px rgba(0, 151, 167, 0.35);
            transition: background-color 0.15s, transform 0.15s;
        }
        .btn-help-center:hover {
            background-color: var(--btn-help-teal-hover);
            transform: translateY(-1px);
        }

        /* Floating chat bubble hidden to match reference screenshot */
        .floating-chat-bubble-widget {
            display: none !important;
        }
        .floating-chat-bubble-widget:hover {
            transform: translateY(-2px);
        }
        .chat-prompt-pill {
            background-color: #ffffff;
            color: #1e293b;
            font-size: 13px;
            font-weight: 600;
            padding: 7px 15px;
            border-radius: 20px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.12);
            border: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .chat-wave-emoji {
            font-size: 15px;
        }
        .chat-circle-btn {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background-color: #2354e6;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            font-size: 18px;
            box-shadow: 0 4px 12px rgba(35, 84, 230, 0.35);
        }
        .chat-badge-count {
            position: absolute;
            top: -3px;
            right: -3px;
            background-color: #ef4444;
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #ffffff;
        }

        /* =========================================================
           MODALS (PREVIEW, CREATE NEW FORM, TOAST NOTIFICATIONS)
           ========================================================= */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(2px);
            z-index: 11000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .modal-overlay.active {
            display: flex;
        }

        .modal-card {
            background: #ffffff;
            border-radius: 6px;
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.3);
            width: 640px;
            max-width: 95vw;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            animation: modalFadeIn 0.2s ease-out;
        }

        @keyframes modalFadeIn {
            from { opacity: 0; transform: translateY(-10px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .modal-header {
            background: #1e3a52;
            color: #ffffff;
            padding: 14px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .modal-header h3 {
            font-size: 15px;
            font-weight: 700;
        }
        .modal-close-btn {
            background: transparent;
            border: none;
            color: #cbd5e1;
            font-size: 18px;
            cursor: pointer;
            transition: color 0.12s;
        }
        .modal-close-btn:hover {
            color: #ffffff;
        }

        .modal-body {
            padding: 20px;
            overflow-y: auto;
            font-size: 13px;
        }

        .modal-footer {
            padding: 12px 20px;
            background: #f8fafc;
            border-top: 1px solid var(--border-table);
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
        }

        .btn-modal-cancel {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 6px 14px;
            font-size: 12px;
            color: #475569;
            cursor: pointer;
        }
        .btn-modal-cancel:hover {
            background: #f1f5f9;
        }

        .btn-modal-save {
            background: var(--btn-blue);
            color: #ffffff;
            border: none;
            border-radius: 4px;
            padding: 6px 18px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-modal-save:hover {
            background: var(--btn-blue-hover);
        }

        .form-group-row {
            margin-bottom: 16px;
        }
        .form-group-row label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
            color: #334155;
            font-size: 12.5px;
        }
        .form-control-input {
            width: 100%;
            height: 36px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 0 12px;
            font-size: 13px;
            color: #1e293b;
            outline: none;
            transition: border-color 0.15s;
        }
        .form-control-input:focus {
            border-color: #0284c7;
        }

        /* =========================================================
           CREATE NEW FORM MODAL (EXACT MATCH TO REFERENCE SCREENSHOT)
           ========================================================= */
        .modal-overlay.create-new-form-overlay {
            position: fixed;
            inset: 0;
            background: rgba(18, 24, 32, 0.72) !important;
            backdrop-filter: blur(2px);
            z-index: 11000;
            display: none;
            align-items: flex-start;
            justify-content: center;
            padding: 70px 20px 40px 20px;
            overflow-y: auto;
        }
        .modal-overlay.create-new-form-overlay.active {
            display: flex;
        }

        /* Red Viewport Close Button (Top Right) */
        .btn-viewport-modal-close {
            position: fixed;
            top: 10px;
            right: 16px;
            background: #d32a0b;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            padding: 6px 14px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            z-index: 11200;
            box-shadow: 0 2px 8px rgba(0,0,0,0.3);
            transition: background-color 0.15s, transform 0.1s;
        }
        .btn-viewport-modal-close:hover {
            background: #ba2308;
            color: #ffffff;
        }
        .btn-viewport-modal-close:active {
            transform: scale(0.97);
        }

        /* Modal Window Card */
        .create-new-form-card {
            background: #ffffff;
            width: 660px;
            max-width: 95vw;
            border-radius: 4px;
            box-shadow: 0 14px 40px rgba(0, 0, 0, 0.4);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            animation: newModalSlideIn 0.2s ease-out;
            margin-bottom: 30px;
            position: relative;
        }

        @keyframes newModalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-16px) scale(0.99);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* Modal Header with Blue/Teal Gradient */
        .create-new-form-header {
            background: linear-gradient(90deg, #0e87a6 0%, #157997 45%, #22647c 100%);
            padding: 13px 24px;
            color: #ffffff;
            border-top-left-radius: 4px;
            border-top-right-radius: 4px;
        }
        .create-new-form-header h3 {
            font-size: 16px;
            font-weight: 700;
            color: #ffffff;
            margin: 0;
            letter-spacing: -0.2px;
            font-family: 'Open Sans', 'Inter', sans-serif;
            line-height: 1.3;
        }

        /* Modal Body */
        .create-new-form-body {
            padding: 24px 28px 10px 28px;
            background: #ffffff;
        }

        /* Information Message Callout with Blue Left Accent */
        .create-form-infobox {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #ffffff;
            border: 1px solid #dce4ec;
            border-left: 4px solid #0e87a6;
            border-radius: 4px;
            padding: 7px 14px;
            margin-bottom: 22px;
            color: #4b5563;
            font-size: 12.5px;
            line-height: 1.4;
            max-width: 100%;
        }
        .create-form-infobox i {
            color: #0e87a6;
            font-size: 13.5px;
            flex-shrink: 0;
        }

        /* Form Groups & Inputs */
        .create-form-group {
            margin-bottom: 20px;
        }
        .create-form-label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 6px;
        }
        .create-form-label .req-star {
            color: #dc2626;
            margin-right: 2px;
            font-weight: 700;
        }
        .create-form-input {
            width: 100%;
            height: 38px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 0 12px;
            font-size: 13px;
            color: #1e293b;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .create-form-input:focus {
            border-color: #0284c7;
            box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.15);
        }
        .create-form-input.input-error {
            border-color: #dc2626 !important;
            background-color: #fffbfa;
        }
        .create-form-helper {
            font-size: 11.5px;
            color: #64748b;
            margin-top: 5px;
            line-height: 1.35;
        }
        .create-form-error-msg {
            color: #dc2626;
            font-size: 11.5px;
            font-weight: 600;
            margin-top: 5px;
            display: none;
        }
        .create-form-error-msg.visible {
            display: block;
        }

        /* Modal Bottom / Footer */
        .create-new-form-footer {
            padding: 16px 28px 24px 28px;
            background: #ffffff;
            border-top: 1px solid #f1f5f9;
        }

        /* Full-width Green Save & Continue Button */
        .btn-save-continue-green {
            width: 100%;
            height: 44px;
            background-color: #028a72;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            font-size: 15.5px;
            font-weight: 700;
            letter-spacing: 0.2px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.15s, transform 0.08s;
        }
        .btn-save-continue-green:hover {
            background-color: #027863;
        }
        .btn-save-continue-green:active {
            transform: scale(0.995);
        }

        @media (max-width: 768px) {
            .modal-overlay.create-new-form-overlay {
                padding: 55px 14px 20px 14px;
            }
            .create-new-form-card {
                width: 100%;
                margin-bottom: 20px;
            }
            .create-new-form-body {
                padding: 18px 18px 8px 18px;
            }
            .create-new-form-footer {
                padding: 14px 18px 20px 18px;
            }
            .btn-viewport-modal-close {
                top: 8px;
                right: 12px;
                padding: 5px 12px;
                font-size: 12px;
            }
        }

        /* =========================================================
           EDIT FORM SETTINGS MODAL (EXACT BRILLIANT DIRECTORIES DESIGN)
           ========================================================= */
        .modal-overlay.edit-form-settings-overlay {
            position: fixed;
            inset: 0;
            background: rgba(18, 24, 32, 0.72) !important;
            backdrop-filter: blur(2px);
            z-index: 12000;
            display: none;
            align-items: flex-start;
            justify-content: center;
            padding: 60px 20px 40px 20px;
            overflow-y: auto;
        }
        .modal-overlay.edit-form-settings-overlay.active {
            display: flex;
        }

        .edit-settings-modal-card {
            background: #ffffff;
            border-radius: 6px;
            box-shadow: 0 15px 45px rgba(0, 0, 0, 0.45);
            width: 800px;
            max-width: 96vw;
            margin: 0 auto 40px auto;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            position: relative;
            border: 1px solid rgba(0, 0, 0, 0.1);
            animation: editSettingsSlideIn 0.22s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes editSettingsSlideIn {
            from { opacity: 0; transform: translateY(-16px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Teal Header */
        .edit-settings-header {
            background: #0987a0;
            color: #ffffff;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-top-left-radius: 6px;
            border-top-right-radius: 6px;
        }
        .edit-settings-header-title {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: 0.2px;
            font-family: 'Open Sans', 'Inter', sans-serif;
        }
        .btn-edit-settings-save-top {
            background: #00866c;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s;
            line-height: 1;
            font-family: 'Open Sans', sans-serif;
        }
        .btn-edit-settings-save-top:hover {
            background: #00735d;
        }
        .btn-edit-settings-sync-bd {
            background: #0284c7;
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 4px;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease-in-out;
            line-height: 1;
            font-family: 'Open Sans', sans-serif;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-edit-settings-sync-bd:hover {
            background: #0369a1;
            border-color: rgba(255, 255, 255, 0.6);
        }
        .btn-edit-settings-sync-bd:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        /* Top Name Bar */
        .edit-settings-top-bar {
            background: #f7f9fa;
            padding: 18px 22px 14px 22px;
            border-bottom: 1px solid #e1e7ec;
        }
        .form-settings-group {
            margin-bottom: 0;
        }
        .form-settings-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #455464;
            margin-bottom: 6px;
            font-family: 'Open Sans', sans-serif;
        }
        .form-settings-label .req-star {
            color: #e53e3e;
            margin-right: 2px;
        }
        .form-settings-input {
            width: 100%;
            height: 38px;
            background: #ffffff;
            border: 1px solid #ced6e0;
            border-radius: 4px;
            padding: 0 12px;
            font-size: 13px;
            color: #2b3a4a;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
            box-sizing: border-box;
            font-family: inherit;
        }
        .form-settings-input:focus {
            border-color: #0987a0;
            box-shadow: 0 0 0 2px rgba(9, 135, 160, 0.2);
        }

        /* Tabs Bar */
        .edit-settings-tabs-bar {
            background: #f7f9fa;
            padding: 10px 22px 0 22px;
            display: flex;
            gap: 4px;
            border-bottom: 1px solid #ced6e0;
        }
        .settings-tab-btn {
            background: #dfe6ee;
            border: 1px solid #ced6e0;
            border-bottom: none;
            padding: 9px 18px;
            font-size: 13px;
            font-weight: 600;
            color: #4a5c6f;
            border-top-left-radius: 4px;
            border-top-right-radius: 4px;
            cursor: pointer;
            transition: all 0.15s;
            position: relative;
            top: 1px;
            font-family: inherit;
        }
        .settings-tab-btn:hover {
            background: #e7edf3;
            color: #2c3e50;
        }
        .settings-tab-btn.active {
            background: #ffffff;
            color: #1e293b;
            border-color: #ced6e0;
            border-bottom: 1px solid #ffffff;
            z-index: 2;
            font-weight: 700;
        }

        /* Tab Content Body */
        .edit-settings-body {
            background: #ffffff;
            padding: 22px;
            max-height: calc(85vh - 210px);
            overflow-y: auto;
        }
        .settings-tab-pane {
            display: none;
        }
        .settings-tab-pane.active {
            display: block;
        }

        /* Submission Settings Grid */
        .submission-settings-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            align-items: start;
        }
        .submission-settings-grid.single-col {
            grid-template-columns: 1fr;
        }
        .settings-field-group {
            margin-bottom: 0;
        }
        .settings-grey-card {
            background: #f4f7f9;
            border: 1px solid #e1e7ec;
            border-radius: 4px;
            padding: 16px;
        }
        .form-settings-select {
            width: 100%;
            height: 38px;
            background: #ffffff;
            border: 1px solid #ced6e0;
            border-radius: 4px;
            padding: 0 10px;
            font-size: 13px;
            color: #2b3a4a;
            outline: none;
            box-sizing: border-box;
            cursor: pointer;
            font-family: inherit;
        }
        .form-settings-select:focus {
            border-color: #0987a0;
        }
        .form-settings-textarea {
            width: 100%;
            min-height: 48px;
            background: #ffffff;
            border: 1px solid #ced6e0;
            border-radius: 4px;
            padding: 8px 10px;
            font-size: 13px;
            color: #2b3a4a;
            outline: none;
            resize: vertical;
            box-sizing: border-box;
            font-family: inherit;
        }
        .form-settings-textarea:focus {
            border-color: #0987a0;
            box-shadow: 0 0 0 2px rgba(9, 135, 160, 0.2);
        }
        .settings-helper-text {
            font-size: 11px;
            color: #72849a;
            margin-top: 8px;
            line-height: 1.4;
            font-family: 'Open Sans', sans-serif;
        }

        /* Dark Blue Section Headings */
        .settings-section-header {
            background: #455971;
            color: #ffffff;
            font-size: 13px;
            font-weight: 700;
            padding: 9px 16px;
            border-top-left-radius: 4px;
            border-top-right-radius: 4px;
            margin-top: 18px;
            letter-spacing: 0.1px;
            font-family: 'Open Sans', sans-serif;
        }
        .settings-section-header:first-child {
            margin-top: 0;
        }
        .settings-section-body {
            background: #f4f7f9;
            border: 1px solid #ced6e0;
            border-top: none;
            border-bottom-left-radius: 4px;
            border-bottom-right-radius: 4px;
            padding: 16px 18px;
            margin-bottom: 18px;
        }

        /* Two-column rows in section body */
        .settings-row-2col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            align-items: start;
            margin-bottom: 14px;
        }
        .settings-row-2col:last-child {
            margin-bottom: 0;
        }
        .form-settings-sublabel {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #3b4c5e;
            margin-bottom: 6px;
            font-family: 'Open Sans', sans-serif;
        }
        .form-settings-sublabel .opt-label {
            font-weight: normal;
            color: #72849a;
            font-size: 11px;
        }

        /* Blue Switch Toggle Buttons */
        .settings-toggle-btn {
            border: none;
            border-radius: 14px;
            width: 54px;
            height: 26px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.5px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            outline: none;
            margin-bottom: 2px;
        }
        .settings-toggle-btn.active {
            background: #439ae1;
            color: #ffffff;
        }
        .settings-toggle-btn:not(.active) {
            background: #cbd5e1;
            color: #475569;
        }

        /* Bottom Full-Width Save Changes Button */
        .edit-settings-modal-footer {
            background: #ffffff;
            padding: 14px 22px 20px 22px;
            border-top: 1px solid #e1e7ec;
        }
        .btn-edit-settings-save-bottom {
            background: #028a76;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            width: 100%;
            height: 44px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.15s, transform 0.05s;
            font-family: 'Open Sans', sans-serif;
        }
        .btn-edit-settings-save-bottom:hover {
            background: #027464;
        }
        .btn-edit-settings-save-bottom:active {
            transform: scale(0.995);
        }

        @media (max-width: 768px) {
            .edit-settings-modal-card {
                width: 100%;
                margin: 10px 0 20px 0;
            }
            .submission-settings-grid,
            .settings-row-2col {
                grid-template-columns: 1fr;
                gap: 14px;
            }
            .edit-settings-tabs-bar {
                padding: 8px 14px 0 14px;
                flex-wrap: wrap;
            }
            .settings-tab-btn {
                padding: 7px 12px;
                font-size: 12px;
            }
            .edit-settings-body {
                padding: 14px;
            }
            .edit-settings-modal-footer {
                padding: 12px 14px 16px 14px;
            }
        }

        /* =========================================================
           FIELD VALIDATION OPTIONS MODAL (BRILLIANT DIRECTORIES EXACT DESIGN)
           ========================================================= */
        .modal-overlay.field-validation-overlay {
            position: fixed;
            inset: 0;
            background: rgba(18, 24, 32, 0.72) !important;
            backdrop-filter: blur(2px);
            z-index: 12500;
            display: none;
            align-items: flex-start;
            justify-content: center;
            padding: 50px 20px 40px 20px;
            overflow-y: auto;
        }
        .modal-overlay.field-validation-overlay.active {
            display: flex;
        }

        .field-validation-card {
            background: #ffffff;
            border-radius: 6px;
            box-shadow: 0 16px 48px rgba(0, 0, 0, 0.45);
            width: 780px;
            max-width: 96vw;
            margin: 0 auto 40px auto;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            position: relative;
            border: 1px solid rgba(0, 0, 0, 0.12);
            animation: fieldValModalSlide 0.22s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes fieldValModalSlide {
            from { opacity: 0; transform: translateY(-16px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Teal/Blue Gradient Header */
        .field-validation-header {
            background: linear-gradient(90deg, #0e87a6 0%, #157997 45%, #22647c 100%);
            color: #ffffff;
            padding: 13px 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-top-left-radius: 6px;
            border-top-right-radius: 6px;
        }
        .field-validation-header-title {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: 0.1px;
            font-family: 'Open Sans', 'Inter', sans-serif;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-modal-close-icon {
            background: none;
            border: none;
            color: #ffffff;
            font-size: 18px;
            cursor: pointer;
            padding: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.85;
            transition: opacity 0.15s, transform 0.15s;
        }
        .btn-modal-close-icon:hover {
            opacity: 1;
            transform: scale(1.1);
        }

        /* Enable Validation Section */
        .field-validation-enable-section {
            background: #f8fafc;
            padding: 18px 24px 14px 24px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .field-validation-enable-row {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .field-validation-enable-label {
            font-size: 14px;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
            font-family: 'Open Sans', sans-serif;
        }
        .field-validation-enable-help {
            font-size: 12.5px;
            color: #64748b;
            margin: 0;
            font-family: 'Open Sans', sans-serif;
        }

        /* Validation Body & Table */
        .field-validation-body {
            padding: 22px 24px;
            background: #ffffff;
            overflow-y: auto;
            max-height: calc(85vh - 200px);
        }
        .field-validation-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
            font-family: 'Open Sans', sans-serif;
        }
        .field-validation-table th {
            background: #f1f5f9;
            color: #334155;
            font-size: 13px;
            font-weight: 700;
            text-align: left;
            padding: 12px 14px;
            border-bottom: 2px solid #cbd5e1;
        }
        .field-validation-table td {
            padding: 14px 14px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
            font-size: 13px;
            color: #334155;
        }
        .field-validation-table tr:nth-child(even) td {
            background: #f8fafc;
        }
        .field-validation-table tr:nth-child(odd) td {
            background: #ffffff;
        }
        .field-validation-table tr:last-child td {
            border-bottom: none;
        }

        .field-validation-rule-title {
            font-weight: 700;
            font-size: 13.5px;
            color: #1e293b;
            margin-bottom: 4px;
        }
        .field-validation-param-range {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .field-validation-input-sm {
            width: 85px;
            height: 34px;
            background: #ffffff;
            border: 1px solid #ced6e0;
            border-radius: 4px;
            padding: 0 10px;
            font-size: 13px;
            color: #1e293b;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
            box-sizing: border-box;
            font-family: inherit;
        }
        .field-validation-dash {
            font-size: 14px;
            font-weight: 700;
            color: #64748b;
        }
        .field-validation-input-full {
            width: 100%;
            height: 34px;
            background: #ffffff;
            border: 1px solid #ced6e0;
            border-radius: 4px;
            padding: 0 10px;
            font-size: 13px;
            color: #1e293b;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
            box-sizing: border-box;
            font-family: inherit;
        }
        .field-validation-input-sm:focus,
        .field-validation-input-full:focus {
            border-color: #0e87a6;
            box-shadow: 0 0 0 2px rgba(14, 135, 166, 0.18);
        }
        .field-validation-input-sm::placeholder,
        .field-validation-input-full::placeholder {
            color: #94a3b8;
            font-size: 12px;
        }
        .field-validation-subhelp {
            font-size: 11.5px;
            color: #64748b;
            margin-top: 6px;
            line-height: 1.35;
        }

        /* Modal Footer */
        .field-validation-footer {
            background: #ffffff;
            padding: 16px 24px 20px 24px;
            border-top: 1px solid #e1e7ec;
        }
        .btn-field-validation-save {
            background: #028a76;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            width: 100%;
            height: 44px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.15s, transform 0.05s;
            font-family: 'Open Sans', sans-serif;
        }
        .btn-field-validation-save:hover {
            background: #027464;
        }
        .btn-field-validation-save:active {
            transform: scale(0.995);
        }

        /* =========================================================
           DELETE FIELD CONFIRMATION MODAL (BRILLIANT DIRECTORIES DESIGN)
           ========================================================= */
        .modal-overlay.delete-field-overlay {
            position: fixed;
            inset: 0;
            background: rgba(18, 24, 32, 0.72) !important;
            backdrop-filter: blur(2px);
            z-index: 13000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .modal-overlay.delete-field-overlay.active {
            display: flex;
        }
        .delete-field-card {
            background: #ffffff;
            border-radius: 6px;
            box-shadow: 0 15px 45px rgba(0, 0, 0, 0.45);
            width: 440px;
            max-width: 92vw;
            overflow: hidden;
            border: 1px solid rgba(0, 0, 0, 0.12);
            animation: deleteModalSlideIn 0.2s ease-out;
            font-family: 'Open Sans', sans-serif;
        }
        @keyframes deleteModalSlideIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        .delete-field-header {
            background: #ffffff;
            padding: 16px 20px 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #f1f5f9;
        }
        .delete-field-header h4 {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            color: #dc2626;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .delete-field-body {
            padding: 20px;
            color: #334155;
            font-size: 14px;
            line-height: 1.5;
        }
        .delete-field-footer {
            background: #f8fafc;
            padding: 12px 20px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            border-top: 1px solid #e2e8f0;
        }
        .btn-delete-cancel {
            background: #e2e8f0;
            color: #334155;
            border: none;
            border-radius: 4px;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s;
        }
        .btn-delete-cancel:hover {
            background: #cbd5e1;
        }
        .btn-delete-confirm {
            background: #dc2626;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            padding: 8px 18px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.15s;
        }
        .btn-delete-confirm:hover {
            background: #b91c1c;
        }

        /* Actions Dropdown Delete Item Styling */
        .field-actions-dropdown-menu a.action-delete-field {
            color: #dc2626 !important;
        }
        .field-actions-dropdown-menu a.action-delete-field i {
            color: #dc2626 !important;
        }
        .field-actions-dropdown-menu a.action-delete-field:hover {
            background-color: #fef2f2 !important;
            color: #b91c1c !important;
        }
        .field-actions-dropdown-menu a.action-delete-field:hover i {
            color: #b91c1c !important;
        }

        @media (max-width: 768px) {
            .field-validation-card {
                width: 100%;
                margin: 10px 0 20px 0;
            }
            .field-validation-table th, 
            .field-validation-table td {
                padding: 10px 8px;
                font-size: 12px;
            }
            .field-validation-input-sm {
                width: 65px;
                font-size: 12px;
            }
            .field-validation-body {
                padding: 14px;
            }
            .field-validation-enable-section {
                padding: 14px;
            }
        }

        /* =========================================================
           FORM BUILDER EDIT VIEW (FORM ID 22: WEBSITE - CONTACT US)
           EXACT MATCH TO ATTACHED SCREENSHOTS
           ========================================================= */
        .builder-top-actions-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
            padding-top: 4px;
        }

        .btn-builder-back {
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
        }
        .btn-builder-back:hover {
            background-color: #f1f5f9;
            color: #0284c7;
            border-color: #94a3b8;
        }

        .builder-top-right {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-builder-copy-shortcode {
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
        }
        .btn-builder-copy-shortcode:hover {
            background-color: #f1f5f9;
            color: #0284c7;
            border-color: #94a3b8;
        }

        .btn-builder-edit-settings {
            background-color: #213346;
            border: 1px solid #1a2938;
            border-radius: 4px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 600;
            color: #ffffff;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s;
        }
        .btn-builder-edit-settings:hover {
            background-color: #2b425b;
        }

        /* Two-Column Workspace */
        .form-builder-workspace {
            display: flex;
            gap: 18px;
            align-items: flex-start;
        }

        .builder-left-col {
            flex: 1.16;
            min-width: 0;
        }

        .preview-right-col {
            flex: 0.84;
            min-width: 0;
            position: sticky;
            top: 56px;
        }

        /* Left Column: Dark Navy Header */
        .builder-header-bar {
            background-color: #212c38;
            border-radius: 4px 4px 0 0;
            padding: 9px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            color: #ffffff;
        }

        .builder-header-title {
            font-size: 14.5px;
            font-weight: 700;
            color: #ffffff;
            margin: 0;
            letter-spacing: -0.2px;
            white-space: nowrap;
        }

        .builder-header-right {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .builder-search-box {
            position: relative;
            display: flex;
            align-items: center;
        }
        .builder-search-box i {
            position: absolute;
            left: 9px;
            color: #94a3b8;
            font-size: 11px;
            pointer-events: none;
        }
        .builder-search-input {
            background-color: #ffffff;
            border: none;
            border-radius: 4px;
            height: 30px;
            padding: 0 10px 0 28px;
            font-size: 12px;
            color: #1e293b;
            outline: none;
            width: 170px;
            transition: width 0.15s;
        }
        .builder-search-input:focus {
            width: 195px;
        }

        .btn-builder-save-changes {
            background-color: #00875a;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            height: 30px;
            padding: 0 14px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: background-color 0.15s, opacity 0.15s;
        }
        .btn-builder-save-changes:hover:not(:disabled) {
            background-color: #00734c;
        }
        .btn-builder-save-changes:disabled,
        .btn-builder-save-changes.is-saving {
            opacity: 0.85;
            cursor: not-allowed;
        }

        /* Field Cards Container */
        .builder-cards-container {
            background: #ffffff;
            border: 1px solid #dce4ec;
            border-top: none;
            border-radius: 0 0 4px 4px;
            padding: 14px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            min-height: 480px;
        }

        /* Individual Field Card */
        .field-card-item {
            background-color: #f4f7fc;
            border: 1px solid #dce4ec;
            border-radius: 4px;
            display: flex;
            overflow: visible !important; /* Allow Actions dropdown to extend without clipping */
            transition: box-shadow 0.15s, border-color 0.15s;
            position: relative;
            z-index: 1;
        }
        .field-card-item:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            border-color: #cbd5e1;
            z-index: 2;
        }
        .field-card-item.has-open-dropdown,
        .field-card-item:has(.field-actions-dropdown-menu.show) {
            z-index: 100 !important; /* Elevate open card stacking order above all siblings */
        }
        .field-card-item.dragging {
            opacity: 0.5;
            border: 2px dashed #0284c7;
        }

        /* Dark Blue Drag Handle */
        .field-drag-handle {
            width: 20px;
            background-color: #27374a;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #8c9eb5;
            cursor: grab;
            flex-shrink: 0;
            user-select: none;
            border-top-left-radius: 4px;
            border-bottom-left-radius: 4px;
        }
        .field-drag-handle:hover {
            background-color: #1a2736;
            color: #ffffff;
        }
        .field-drag-handle:active {
            cursor: grabbing;
        }
        .field-drag-handle i {
            font-size: 11px;
        }

        /* Card Content Area */
        .field-card-content {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        .field-card-top-row {
            padding: 12px 14px 10px 14px;
            display: flex;
            align-items: flex-end;
            gap: 12px;
            flex-wrap: wrap;
        }

        .field-control-col {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .field-control-col.col-type {
            flex: 1.5;
            min-width: 140px;
        }

        .field-control-col.col-required {
            flex: 0.7;
            min-width: 80px;
        }

        .field-control-col.col-tools {
            display: flex;
            flex-direction: row;
            align-items: center;
            gap: 8px;
            margin-left: auto;
        }

        .field-control-label {
            font-size: 11.5px;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
        }

        .field-select-type {
            height: 32px;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 0 24px 0 8px;
            font-size: 12px;
            color: #1e293b;
            outline: none;
            width: 100%;
            cursor: pointer;
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%2364748b'%3e%3cpath d='M7 10l5 5 5-5z'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 6px center;
            background-size: 14px;
        }

        /* Toggle Switch ON/OFF */
        .field-toggle-switch {
            width: 52px;
            height: 24px;
            border-radius: 12px;
            background-color: #cbd5e1;
            position: relative;
            cursor: pointer;
            display: flex;
            align-items: center;
            user-select: none;
            transition: background-color 0.15s;
            padding: 2px;
        }
        .field-toggle-switch.on {
            background-color: #2396f1;
        }
        .field-toggle-knob {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background-color: #ffffff;
            box-shadow: 0 1px 3px rgba(0,0,0,0.25);
            transition: transform 0.15s ease-in-out;
        }
        .field-toggle-switch.on .field-toggle-knob {
            transform: translateX(28px);
        }
        .field-toggle-text {
            position: absolute;
            font-size: 10px;
            font-weight: 700;
            line-height: 1;
        }
        .field-toggle-switch.on .field-toggle-text {
            left: 7px;
            color: #ffffff;
        }
        .field-toggle-switch:not(.on) .field-toggle-text {
            right: 7px;
            color: #64748b;
        }

        /* Gear Button */
        .btn-gear-settings {
            width: 34px;
            height: 32px;
            background-color: #1f384c;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13.5px;
            cursor: pointer;
            transition: background-color 0.15s;
        }
        .btn-gear-settings:hover,
        .btn-gear-settings.active {
            background-color: #0091ae;
            color: #ffffff;
        }

        /* Actions Dropdown */
        .field-actions-wrap {
            position: relative;
            z-index: 10;
        }
        .btn-field-actions-trigger {
            background-color: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            height: 32px;
            padding: 0 10px;
            font-size: 11.5px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            white-space: nowrap;
        }
        .btn-field-actions-trigger:hover {
            background-color: #f8fafc;
        }

        .field-actions-dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            box-shadow: 0 10px 25px -3px rgba(0, 0, 0, 0.18), 0 4px 6px -2px rgba(0, 0, 0, 0.08);
            min-width: 155px;
            display: none;
            flex-direction: column;
            z-index: 1050;
            padding: 6px 0;
            margin-top: 4px;
        }
        .field-actions-dropdown-menu.show {
            display: flex;
        }
        .field-actions-dropdown-menu.open-up {
            top: auto !important;
            bottom: 100% !important;
            margin-top: 0 !important;
            margin-bottom: 4px !important;
        }
        .field-actions-dropdown-menu a {
            padding: 8px 14px;
            font-size: 12px;
            font-weight: 500;
            color: #334155;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 9px;
            line-height: 1.2;
            transition: background-color 0.12s, color 0.12s;
        }
        .field-actions-dropdown-menu a:hover {
            background-color: #f1f5f9;
            color: #0284c7;
        }
        .field-actions-dropdown-menu a.action-delete-field {
            color: #dc2626 !important;
            font-weight: 600 !important;
            border-top: 1px solid #f1f5f9;
            margin-top: 2px;
            padding-top: 8px;
        }
        .field-actions-dropdown-menu a.action-delete-field i {
            color: #dc2626 !important;
            font-size: 13px;
            width: 14px;
            text-align: center;
        }
        .field-actions-dropdown-menu a.action-delete-field:hover {
            background-color: #fef2f2 !important;
            color: #b91c1c !important;
        }
        .field-actions-dropdown-menu a.action-delete-field:hover i {
            color: #b91c1c !important;
        }

        /* Second Row: Label & Variable */
        .field-card-bottom-row {
            padding: 0 14px 12px 14px;
            display: flex;
            align-items: flex-end;
            gap: 12px;
        }

        .field-input-col {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .field-input-col.col-label {
            flex: 1.2;
        }
        .field-input-col.col-variable {
            flex: 1.2;
        }
        .field-input-col.col-add-btn {
            flex: 0.6;
        }

        .field-text-input {
            width: 100%;
            height: 32px;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 0 10px;
            font-size: 12px;
            color: #1e293b;
            outline: none;
        }
        .field-text-input:focus {
            border-color: #0284c7;
        }

        .btn-add-field-action {
            background-color: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            height: 32px;
            padding: 0 12px;
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            transition: all 0.15s;
        }
        .btn-add-field-action:hover {
            background-color: #f1f5f9;
            color: #0284c7;
            border-color: #0284c7;
        }

        /* =========================================================
           EXPANDED SETTINGS SECTION (SCREENSHOT 4 - RED HIGHLIGHT)
           ========================================================= */
        .field-additional-settings-panel {
            display: none; /* Hidden by default! */
            border-top: 1px solid #dce4ec;
            padding: 14px 16px 16px 16px;
            background-color: #edf2f7;
            animation: settingsSlideDown 0.15s ease-out;
        }
        .field-additional-settings-panel.open {
            display: block; /* Displayed ONLY when gear is clicked */
        }

        @keyframes settingsSlideDown {
            from { opacity: 0; transform: translateY(-4px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .settings-grid-row-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 12px;
            margin-bottom: 12px;
        }

        .settings-grid-row-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 14px;
        }

        .settings-col-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .settings-col-label {
            font-size: 11.5px;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
        }
        .settings-sub-input {
            width: 100%;
            height: 30px;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 0 8px;
            font-size: 11.5px;
            color: #1e293b;
            outline: none;
        }
        .settings-sub-input:focus {
            border-color: #0284c7;
        }

        /* Display Settings Section */
        .display-settings-wrap {
            border-top: 1px solid #dce4ec;
            padding-top: 12px;
            margin-top: 4px;
        }

        .display-settings-header {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 10px;
        }
        .display-settings-title {
            font-size: 12.5px;
            font-weight: 700;
            color: #1e293b;
        }
        .display-learn-more {
            font-size: 11px;
            color: #0284c7;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }
        .display-learn-more:hover {
            text-decoration: underline;
        }

        .display-toggles-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
            margin-bottom: 12px;
        }

        .display-toggle-item {
            display: flex;
            flex-direction: column;
            gap: 6px;
            align-items: flex-start;
        }
        .display-toggle-title {
            font-size: 11px;
            font-weight: 700;
            color: #334155;
            white-space: nowrap;
        }
        .display-alt-input {
            width: 100%;
            height: 26px;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 3px;
            padding: 0 6px;
            font-size: 11px;
            color: #334155;
            outline: none;
        }

        .display-admin-only-row {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 11.5px;
            font-weight: 600;
            color: #1e293b;
            margin-top: 6px;
        }

        /* =========================================================
           RIGHT COLUMN: FORM PREVIEW
           ========================================================= */
        .preview-header-bar {
            background-color: #0091ae;
            border-radius: 4px 4px 0 0;
            padding: 10px 16px;
            text-align: center;
            color: #ffffff;
        }
        .preview-header-title {
            font-size: 15px;
            font-weight: 700;
            margin: 0;
            letter-spacing: -0.2px;
        }

        .preview-body-container {
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-top: none;
            border-radius: 0 0 4px 4px;
            padding: 24px 22px 30px 22px;
            max-height: calc(100vh - 200px);
            min-height: 580px;
            overflow-y: auto;
        }

        .preview-field-group {
            margin-bottom: 18px;
        }

        .preview-field-label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 6px;
        }
        .preview-req-star {
            color: #dc2626;
            margin-right: 2px;
            font-weight: 700;
        }

        .preview-field-input {
            width: 100%;
            height: 38px;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 0 12px;
            font-size: 13px;
            color: #1e293b;
            outline: none;
            transition: border-color 0.15s;
        }
        .preview-field-input:focus {
            border-color: #0284c7;
        }

        .preview-field-textarea {
            width: 100%;
            height: 110px;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 10px 12px;
            font-size: 13px;
            color: #1e293b;
            outline: none;
            resize: vertical;
            transition: border-color 0.15s;
            font-family: inherit;
        }
        .preview-field-textarea:focus {
            border-color: #0284c7;
        }

        .preview-gdpr-box {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            font-size: 11.5px;
            color: #475569;
            line-height: 1.45;
            margin-top: 14px;
            margin-bottom: 22px;
        }
        .preview-gdpr-box input[type="checkbox"] {
            margin-top: 3px;
            accent-color: #0284c7;
        }

        .btn-preview-send-message {
            width: 100%;
            height: 42px;
            background-color: #475569;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s;
        }
        .btn-preview-send-message:hover {
            background-color: #334155;
        }

        /* Dropdown Options Editor Inside Card (Screenshot 2 & 3) */
        .field-options-editor-wrap {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #e2e8f0;
        }
        .field-options-header {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 11px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 6px;
            padding: 0 4px;
        }
        .col-opt-drag {
            width: 22px;
            flex: none;
        }
        .col-opt-label {
            flex: 1;
        }
        .col-opt-var {
            flex: 1;
        }
        .col-opt-del {
            width: 26px;
            flex: none;
        }
        .field-option-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 6px;
        }
        .opt-drag-handle {
            width: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1px;
            color: #94a3b8;
            cursor: grab;
            font-size: 11px;
            user-select: none;
        }
        .opt-input-text, .opt-input-var {
            flex: 1;
            height: 30px;
            border: 1px solid #cbd5e1;
            border-radius: 3px;
            padding: 0 8px;
            font-size: 11.5px;
            color: #334155;
            background-color: #ffffff;
            outline: none;
            transition: border-color 0.15s;
        }
        .opt-input-text:focus, .opt-input-var:focus {
            border-color: #0091ae;
        }
        .btn-del-option {
            width: 26px;
            height: 28px;
            background: transparent;
            border: none;
            color: #ef4444;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            border-radius: 3px;
            transition: background-color 0.15s;
        }
        .btn-del-option:hover {
            background-color: #fee2e2;
        }
        .btn-add-dropdown-option {
            width: 100%;
            height: 32px;
            background-color: #0091ae;
            color: #ffffff;
            border: none;
            border-radius: 3px;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.5px;
            cursor: pointer;
            margin-top: 4px;
            transition: background-color 0.15s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .btn-add-dropdown-option:hover {
            background-color: #007c95;
        }

        /* Wadgaon Google Map Box In Form Preview (Screenshot 1-5) */
        .preview-map-card {
            margin-top: 6px;
            margin-bottom: 16px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            overflow: hidden;
            position: relative;
            background-color: #e8f0e6;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }
        .preview-map-canvas {
            position: relative;
            width: 100%;
            height: 185px;
            overflow: hidden;
            background-color: #e8f0e6;
        }
        .preview-map-svg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: block;
        }
        .map-shield-247a {
            position: absolute;
            left: 48px;
            top: 108px;
            background-color: #eab308;
            color: #ffffff;
            font-size: 8.5px;
            font-weight: 700;
            padding: 1px 4px;
            border-radius: 3px;
            border: 1px solid #ca8a04;
            box-shadow: 0 1px 2px rgba(0,0,0,0.25);
            z-index: 12;
            pointer-events: none;
        }
        .map-town-center {
            position: absolute;
            left: 54%;
            top: 36%;
            transform: translate(-50%, -100%);
            text-align: center;
            z-index: 10;
            pointer-events: none;
        }
        .map-town-en {
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
            text-shadow: 0 0 3px #ffffff, 0 0 3px #ffffff, 0 0 4px #ffffff;
            line-height: 1.1;
        }
        .map-town-hi {
            font-size: 11px;
            font-weight: 600;
            color: #475569;
            text-shadow: 0 0 3px #ffffff, 0 0 3px #ffffff, 0 0 4px #ffffff;
            line-height: 1.1;
        }
        .map-pin-marker {
            position: absolute;
            left: 52%;
            top: 48%;
            transform: translate(-50%, -100%);
            z-index: 20;
            pointer-events: none;
        }
        .map-lbl {
            position: absolute;
            font-size: 9px;
            font-weight: 600;
            color: #475569;
            text-shadow: 0 0 3px #ffffff, 0 0 3px #ffffff, 0 0 4px #ffffff;
            z-index: 8;
            pointer-events: none;
            display: flex;
            align-items: center;
        }
        .map-lbl-amba {
            left: 12px;
            top: 124px;
        }
        .map-lbl-bsnl {
            left: 68px;
            top: 76px;
        }
        .map-lbl-bhadriya {
            right: 28px;
            top: 98px;
        }
        .map-lbl-hanuman {
            right: 14px;
            bottom: 22px;
        }
        .map-google-logo {
            position: absolute;
            left: 8px;
            bottom: 4px;
            font-family: Roboto, Arial, sans-serif;
            font-size: 14px;
            font-weight: 700;
            z-index: 15;
            pointer-events: none;
            text-shadow: 0 0 2px #ffffff;
            letter-spacing: -0.5px;
        }
        .map-attribution-footer {
            position: absolute;
            right: 6px;
            bottom: 3px;
            display: flex;
            gap: 8px;
            font-size: 8px;
            color: #64748b;
            z-index: 15;
            pointer-events: none;
            text-shadow: 0 0 2px #ffffff;
        }
        .preview-field-select {
            width: 100%;
            height: 38px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 0 30px 0 10px;
            font-size: 13px;
            color: #1e293b;
            background-color: #ffffff;
            outline: none;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%2364748b' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 10px center;
            cursor: pointer;
            transition: border-color 0.15s;
        }
        .preview-field-select:focus {
            border-color: #0091ae;
        }

        /* =========================================================
           FORM 24 (FEATURE - EVENTS) PREVIEW STYLING (SCREENSHOTS 1-5)
           ========================================================= */
        .preview-section-heading {
            font-size: 20px;
            font-weight: 700;
            color: #1e293b;
            margin-top: 24px;
            margin-bottom: 16px;
        }
        .preview-section-heading:first-child {
            margin-top: 0;
        }
        .event-preview-top-row {
            display: flex;
            gap: 20px;
            align-items: flex-start;
            margin-bottom: 14px;
        }
        .event-preview-top-left {
            flex: 1.15;
            min-width: 0;
        }
        .event-preview-top-right {
            flex: 0.95;
            min-width: 200px;
        }
        .event-image-upload-card {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 24px 16px 20px 16px;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }
        .event-image-icon-box {
            margin-bottom: 10px;
        }
        .event-image-icon-box i {
            font-size: 38px;
            color: #1e293b;
        }
        .event-image-upload-title {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.5px;
            color: #1e293b;
            margin-bottom: 16px;
            text-transform: uppercase;
        }
        .btn-event-upload-img {
            width: 100%;
            height: 34px;
            background-color: #1e293b;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-bottom: 8px;
            cursor: pointer;
            transition: background-color 0.15s;
        }
        .btn-event-upload-img:hover {
            background-color: #0f172a;
        }
        .btn-event-stock-photos {
            width: 100%;
            height: 34px;
            background-color: #1e293b;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: background-color 0.15s;
        }
        .btn-event-stock-photos:hover {
            background-color: #0f172a;
        }
        .event-image-rec-size {
            font-size: 11px;
            color: #94a3b8;
            margin-top: 4px;
        }
        .preview-radio-options {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-top: 4px;
            margin-bottom: 14px;
        }
        .preview-radio-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: #1e293b;
            cursor: pointer;
        }
        .preview-radio-item input[type="radio"] {
            accent-color: #0284c7;
            cursor: pointer;
            margin: 0;
        }
        .preview-field-subtext {
            font-size: 11.5px;
            color: #94a3b8;
            margin-top: 5px;
            line-height: 1.4;
        }
        .event-map-wrapper {
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 12px;
            background-color: #ffffff;
            margin-bottom: 18px;
        }
        .event-map-search-input {
            width: 100%;
            height: 36px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 0 12px;
            font-size: 12.5px;
            color: #334155;
            background-color: #f8fafc;
            margin-bottom: 10px;
            outline: none;
        }
        .event-map-search-input:focus {
            border-color: #0091ae;
            background-color: #ffffff;
        }
        .event-map-view {
            position: relative;
            width: 100%;
            height: 200px;
            border-radius: 4px;
            overflow: hidden;
            background-color: #9fc1e6;
        }
        .event-map-pin {
            position: absolute;
            left: 55%;
            top: 50%;
            transform: translate(-50%, -100%);
            z-index: 25;
            pointer-events: none;
        }
        .map-region-lbl {
            position: absolute;
            font-size: 9.5px;
            font-weight: 600;
            color: #475569;
            text-shadow: 0 0 3px #ffffff, 0 0 3px #ffffff;
            z-index: 10;
            pointer-events: none;
            line-height: 1.1;
        }
        .map-lbl-uae { left: 16px; top: 38px; }
        .map-lbl-oman { left: 56px; top: 88px; }
        .map-lbl-arabian { left: 78px; top: 130px; font-style: italic; color: #3b82f6; }
        .map-lbl-india { left: 54%; top: 38%; font-size: 13px; font-weight: 700; color: #1e293b; }
        .map-lbl-nepal { left: 56%; top: 22%; }
        .map-lbl-bhutan { left: 68%; top: 20%; }
        .map-lbl-bangladesh { left: 66%; top: 38%; }
        .map-lbl-myanmar { right: 54px; top: 40px; }
        .map-lbl-thailand { right: 28px; top: 82px; }
        .map-city-lbl {
            position: absolute;
            font-size: 8.5px;
            font-weight: 600;
            color: #334155;
            text-shadow: 0 0 2px #ffffff;
            z-index: 12;
            pointer-events: none;
            display: flex;
            align-items: center;
            gap: 3px;
        }
        .map-dot {
            width: 3px;
            height: 3px;
            border-radius: 50%;
            background-color: #334155;
            display: inline-block;
        }
        .map-city-mumbai { left: 45%; top: 56%; }
        .map-city-hyderabad { left: 51%; top: 67%; }
        .map-city-bengaluru { left: 47%; top: 80%; }
        /* Froala Editor Rich Text Editor (Screenshots 3, 4, 5) */
        .event-froala-wrap {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 20px;
            background: #ffffff;
        }
        .event-froala-toolbar {
            background-color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 8px 12px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px 12px;
            color: #475569;
        }
        .event-froala-btn {
            background: transparent;
            border: none;
            color: #475569;
            font-size: 13px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 3px;
            padding: 3px 5px;
            border-radius: 3px;
            transition: all 0.1s;
        }
        .event-froala-btn:hover {
            color: #0f172a;
            background-color: #f1f5f9;
        }
        .event-froala-sep {
            width: 1px;
            height: 16px;
            background-color: #cbd5e1;
            margin: 0 2px;
        }
        .event-froala-content {
            min-height: 280px;
            padding: 16px;
            font-size: 13.5px;
            color: #1e293b;
            outline: none;
            line-height: 1.6;
            cursor: text;
        }
        .event-froala-content:empty:before {
            content: attr(placeholder);
            color: #94a3b8;
            pointer-events: none;
        }
        .event-froala-status {
            text-align: right;
            font-size: 12px;
            color: #94a3b8;
            padding: 6px 14px 10px 14px;
            border-top: 1px solid #f1f5f9;
        }
        .btn-event-preview-save {
            width: 100%;
            height: 44px;
            background-color: #586882;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            font-size: 14.5px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 10px;
            margin-bottom: 12px;
            transition: background-color 0.15s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .btn-event-preview-save:hover {
            background-color: #48576e;
        }

        /* =========================================================
           FORM PREVIEW: MEMBER CONTACT DETAILS (FORM 26)
           EXACT MATCH TO ATTACHED SCREENSHOTS 1 - 5
           ========================================================= */
        .member-preview-heading {
            font-size: 19px;
            font-weight: 700;
            color: #1e293b;
            margin: 24px 0 16px 0;
            padding-bottom: 2px;
            letter-spacing: -0.3px;
        }
        .member-preview-heading:first-child {
            margin-top: 0;
        }
        .member-preview-alert {
            background-color: #fefce8;
            border: 1px solid #fef08a;
            border-radius: 4px;
            padding: 11px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            font-size: 12.5px;
            color: #713f12;
            line-height: 1.4;
        }
        .member-preview-alert i {
            color: #eab308;
            font-size: 16px;
            flex-shrink: 0;
        }
        .member-form-row {
            display: flex;
            align-items: flex-start;
            margin-bottom: 14px;
            gap: 16px;
        }
        .member-form-label-col {
            width: 165px;
            flex-shrink: 0;
            text-align: right;
            padding-top: 8px;
        }
        .member-form-label {
            font-size: 12.5px;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
            line-height: 1.3;
        }
        .member-form-input-col {
            flex: 1;
            min-width: 0;
        }
        .member-input-subtext {
            font-size: 11px;
            color: #64748b;
            margin-top: 5px;
            line-height: 1.3;
        }
        .member-map-wrapper {
            margin: 8px 0 18px 0;
        }
        .btn-member-preview-save {
            background-color: #5c6b7d;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            padding: 9px 24px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s;
        }
        .btn-member-preview-save:hover {
            background-color: #475569;
        }
        .member-form-btn-row {
            margin-top: 24px;
            margin-bottom: 20px;
        }

        /* Social Badges in Field Labels & Preview */
        .social-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 11px;
            flex-shrink: 0;
        }
        .social-badge.badge-x {
            background: #000000;
            color: #ffffff;
            font-weight: 900;
            font-family: sans-serif;
            font-size: 10px;
        }
        .social-badge.badge-in {
            background: #0077b5;
            color: #ffffff;
            font-weight: 700;
            font-size: 10px;
            border-radius: 2px;
            width: 18px;
            height: 18px;
        }
        .social-badge.badge-tiktok {
            background: #000000;
            color: #ffffff;
            font-size: 11px;
        }
        .social-badge.badge-snapchat {
            background: #fffc00;
            color: #000000;
            font-size: 11px;
        }
        .social-badge.badge-whatsapp {
            background: #25d366;
            color: #ffffff;
            font-size: 11px;
        }

        /* Field Label Input with Editable Pencil Indicator (Screenshots 1 - 5) */
        .field-label-input-wrap {
            position: relative;
            width: 100%;
        }
        .field-label-input-wrap .field-text-input {
            padding-right: 28px;
        }
        .field-label-pencil-icon {
            position: absolute;
            right: 9px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 10.5px;
            color: #94a3b8;
            pointer-events: none;
        }

        /* Form 27 (Listing - About - Member) Specific Preview & Froala Styles */
        .about-preview-container {
            padding: 4px 0 20px 0;
        }
        .about-preview-heading {
            font-size: 18px;
            font-weight: 700;
            color: #1e293b;
            margin: 0 0 14px 0;
            line-height: 1.3;
        }
        .about-preview-alert {
            background-color: #fffbeb;
            border: 1px solid #fef08a;
            border-radius: 4px;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #854d0e;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 16px;
        }
        .about-preview-alert i {
            color: #eab308;
            font-size: 15px;
            flex-shrink: 0;
        }
        .about-froala-wrap {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            background: #ffffff;
            overflow: hidden;
            margin-bottom: 6px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        }
        .about-froala-toolbar {
            background-color: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 7px 10px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 4px 6px;
        }
        .about-froala-btn {
            background: transparent;
            border: none;
            color: #475569;
            font-size: 13px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 3px;
            padding: 4px 6px;
            border-radius: 3px;
            line-height: 1;
            transition: all 0.12s;
        }
        .about-froala-btn:hover {
            background-color: #e2e8f0;
            color: #0f172a;
        }
        .about-froala-sep {
            width: 1px;
            height: 16px;
            background-color: #cbd5e1;
            margin: 0 2px;
        }
        .about-froala-content {
            min-height: 250px;
            padding: 14px 16px;
            font-size: 13.5px;
            color: #1e293b;
            line-height: 1.6;
            outline: none;
            cursor: text;
        }
        .about-froala-content:empty:before {
            content: attr(placeholder);
            color: #94a3b8;
            pointer-events: none;
        }
        .about-froala-status {
            text-align: right;
            font-size: 11.5px;
            color: #94a3b8;
            padding: 6px 14px;
            border-top: 1px solid #f1f5f9;
        }
        .about-froala-subtext {
            font-size: 11.5px;
            color: #94a3b8;
            margin-top: 4px;
            margin-bottom: 18px;
        }
        .btn-about-preview-save {
            width: 100%;
            height: 42px;
            background-color: #586882;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            font-size: 14.5px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s;
            display: block;
        }
        .btn-about-preview-save:hover {
            background-color: #475569;
        }
        .display-alt-wrap {
            position: relative;
            width: 100%;
        }
        .display-alt-pencil {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 9.5px;
            color: #94a3b8;
            pointer-events: none;
        }

        @media (max-width: 768px) {
            .member-form-row {
                flex-direction: column;
                gap: 6px;
            }
            .member-form-label-col {
                width: 100%;
                text-align: left;
                padding-top: 0;
            }
            .member-form-btn-row .member-form-label-col {
                display: none;
            }
        }

        @media (max-width: 992px) {
            .form-builder-workspace {
                flex-direction: column;
            }
            .builder-left-col, .preview-right-col {
                width: 100%;
                flex: none;
            }
            .preview-right-col {
                position: static;
                margin-top: 20px;
            }
            .display-toggles-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 600px) {
            .settings-grid-row-3,
            .settings-grid-row-2 {
                grid-template-columns: 1fr;
            }
            .display-toggles-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .builder-header-bar {
                flex-direction: column;
                align-items: stretch;
            }
            .builder-header-right {
                justify-content: space-between;
            }
        }

        /* Form Interactive Preview In Modal */
        .preview-form-paper {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .preview-form-title {
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 14px;
            border-bottom: 2px solid #005953;
            padding-bottom: 8px;
        }

        /* Toast Feedback */
        .toast-notification {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%) translateY(30px);
            background: #1e293b;
            color: #ffffff;
            padding: 10px 22px;
            border-radius: 6px;
            font-size: 12.5px;
            font-weight: 600;
            box-shadow: 0 6px 18px rgba(0,0,0,0.25);
            display: flex;
            align-items: center;
            gap: 10px;
            opacity: 0;
            pointer-events: none;
            transition: all 0.25s ease;
            z-index: 20000;
        }
        .toast-notification.show {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }

        /* =========================================================
           RESPONSIVE BREAKPOINTS (DESKTOP, LAPTOP, TABLET, MOBILE)
           ========================================================= */
        @media (max-width: 1100px) {
            .flash-sale-left {
                font-size: 13px;
            }
            .flash-sale-title {
                font-size: 11.5px;
            }
        }

        @media (max-width: 900px) {
            .mobile-toggle {
                display: block;
            }
            .admin-layout-container,
            .admin-layout-container:not(.menu_open) {
                margin-left: 0 !important;
            }
            .main_sidemenu {
                transform: translateX(-100%) !important;
                transition: transform 0.25s ease !important;
            }
            .main_sidemenu.open {
                transform: translateX(0) !important;
                box-shadow: 4px 0 20px rgba(0, 0, 0, 0.5) !important;
            }
            .admin-main-content {
                padding: 0 14px 40px 14px;
            }
            .page-header-row {
                flex-direction: column;
                align-items: stretch;
            }
            .btn-new-form {
                justify-content: center;
            }
            .flash-sale-subtitle {
                display: none;
            }
        }

        @media (max-width: 650px) {
            .search-group {
                display: none;
            }
            .switch-website-link span {
                display: none;
            }
            .flash-sale-banner {
                flex-direction: column;
                gap: 8px;
                text-align: center;
            }
            .flash-sale-text-block {
                text-align: center;
            }
            .flash-sale-right {
                flex-wrap: wrap;
                justify-content: center;
            }
            .table-controls-bar {
                flex-direction: column;
                align-items: stretch;
            }
            .controls-left, .controls-right {
                justify-content: space-between;
                width: 100%;
            }
            .keyword-search-input {
                width: 100%;
            }
            .keyword-search-wrap {
                width: 100%;
            }
            .help-center-floating-box {
                bottom: 12px;
                right: 12px;
            }
            .btn-help-center span {
                display: none;
            }
            .btn-help-center {
                padding: 8px 10px;
                border-radius: 50%;
            }
        }
    </style>
<?php if (!empty($task9WidgetPreviewHtml)): ?>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
<?php endif; ?>
</head>
<body>

    <!-- =========================================================
         TOPBAR NAVIGATION
         ========================================================= -->
    <header class="admin-topbar">
        <div class="topbar-main-row">
            <div class="topbar-left">
                <!-- Mobile Sidebar Toggle -->
                <button type="button" class="mobile-toggle" id="mobileMenuToggle" data-shell-menu="" title="Toggle Navigation">
                    <i class="fa-solid fa-bars"></i>
                </button>

                <!-- Switch Website Link with Circle-Arrow -->
                <a href="javascript:void(0)" class="switch-website-link" onclick="showToast('Switching Website...')">
                    <i class="fa-regular fa-circle-left" style="font-size: 15px;"></i>
                    <span>Switch Website</span>
                </a>

                <!-- Search Website Group -->
                <div class="search-group">
                    <select class="search-scope-select">
                        <option value="all">All</option>
                        <option value="members">Members</option>
                        <option value="forms">Forms</option>
                        <option value="widgets">Widgets</option>
                        <option value="settings">Settings</option>
                    </select>
                    <input type="text" class="search-input-field" placeholder="Search Website..." id="topSearchInput">
                    <button type="button" class="search-btn" title="Search Website" onclick="showToast('Searching website...')">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </div>
            </div>

            <div class="topbar-right">
                <!-- Quick Create Button -->
                <button type="button" class="btn-quick-create" onclick="openNewFormModal()">
                    <i class="fa-solid fa-wand-magic-sparkles" style="font-size: 11px;"></i>
                    <span>Quick Create</span>
                    <i class="fa-solid fa-caret-down" style="font-size: 10px;"></i>
                </button>

                <!-- Visit Website Button -->
                <a href="http://localhost/CloneBD-Site-58413/home.php" target="_blank" class="btn-visit-website">
                    <span>Visit Website</span>
                    <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 11px;"></i>
                </a>

                <!-- My Account Dropdown -->
                <div class="row-dropdown-wrapper">
                    <button type="button" class="account-dropdown-trigger" id="accountTrigger">
                        <i class="fa-solid fa-circle-user" style="font-size: 19px; color: #cbd5e1;"></i>
                        <span>My Account</span>
                        <i class="fa-solid fa-caret-down" style="font-size: 10px;"></i>
                    </button>
                    <div class="row-action-menu" id="accountDropdownMenu" style="right: 0; left: auto;">
                        <a href="javascript:void(0)" onclick="showToast('Admin Account Profile')"><i class="fa-solid fa-user-gear"></i> Account Settings</a>
                        <a href="javascript:void(0)" onclick="showToast('Company Information')"><i class="fa-solid fa-building"></i> Company Info</a>
                        <a href="javascript:void(0)" onclick="showToast('Billing & Subscription')"><i class="fa-solid fa-credit-card"></i> Billing Details</a>
                        <div class="dropdown-divider"></div>
                        <a href="javascript:void(0)" onclick="showToast('Signed out')"><i class="fa-solid fa-arrow-right-from-bracket"></i> Sign Out</a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- =========================================================
         BRILLIANT DIRECTORIES SIDEBAR COMPONENT
         ========================================================= -->
    <?php include __DIR__ . '/sidebar.php'; ?>

    <!-- =========================================================
         MAIN APPLICATION LAYOUT (WORKSPACE)
         ========================================================= -->
    <div class="admin-layout-container body_container menu_open" data-shell-main="">

        <!-- =====================================================
             MAIN CONTENT WORKSPACE
             ===================================================== -->
        <main class="admin-main-content">
            
            <!-- =========================================================
                 VIEW 1: FORM MANAGER LIST VIEW (TABLE)
                 ========================================================= -->
            <div id="formManagerListView" style="<?= $isEditBuilder ? 'display: none;' : 'display: block;' ?>">
                <!-- Subheader Row with Version & Live Time (Exact Match to Screenshot Top Right) -->
                <div class="meta-subrow">
                    <span class="build-version-info">
                        Build Version: <strong>4.0</strong> &nbsp;|&nbsp; Website Time: <span id="websiteClockDisplay">Sat, Nov 07 2026 10:35 am UTC+05:30</span>
                    </span>
                    <button type="button" class="btn-refresh-live" id="refreshLiveBtn">
                        <i class="fa-solid fa-arrows-rotate" id="refreshIcon"></i>
                        <span>Refresh Live Site</span>
                    </button>
                </div>

                <!-- Page Heading & Information Callout Banner -->
                <div class="page-header-row">
                    <div class="info-callout-banner">
                        <i class="fa-solid fa-circle-info"></i>
                        <div>
                            <strong>Form Manager</strong> &mdash; Build and manage website forms. Add or remove input fields when editing individual forms.
                        </div>
                    </div>
                    <div class="header-action-buttons" style="display: flex; align-items: center; gap: 10px; flex-shrink: 0;">
                        <button type="button" class="btn-bd-sync" id="btnBdSync" title="Sync forms from Brilliant Directories into Localhost Database">
                            <i class="fa-solid fa-arrows-rotate" id="btnBdSyncIcon"></i>
                            <span id="btnBdSyncLabel">BD Sync</span>
                        </button>
                        <button type="button" class="btn-new-form" onclick="openNewFormModal()">
                            <span>New Form</span>
                            <i class="fa-solid fa-plus"></i>
                        </button>
                    </div>
                </div>

                <!-- Table Card Container -->
                <div class="table-panel-card">
                    
                    <!-- Dark Navy Controls Bar -->
                    <div class="table-controls-bar">
                        <!-- Left: Bulk Actions -->
                        <div class="controls-left">
                            <select class="ctrl-select" id="bulkActionsSelect" name="method">
                                <option value="">Bulk Actions</option>
                                <option value="enable_bulk">Enable Selected</option>
                                <option value="disable_bulk">Disable Selected</option>
                                <option value="delete_bulk">Delete Selected</option>
                            </select>
                            <button type="button" class="btn-ctrl-apply" id="applyBulkBtn">Apply</button>
                        </div>

                        <!-- Right: Filters, Sorting & Keyword Search -->
                        <div class="controls-right">
                            <!-- Status Filter -->
                            <select class="ctrl-select" id="filterStatusSelect">
                                <option value="" disabled="" selected="">Filter by Status</option>
                                <option value="">Any Status</option>
                                <option value="active">Active</option>
                                <option value="disabled">Disabled</option>
                    
                            </select>

                            <!-- Type Filter -->
                            <select class="ctrl-select" id="filterTypeSelect">
                                <option value="" disabled="" selected="">Filter by Type</option>
                                <option value="">Any Form Type</option>
                                <option value="user">Member Listings</option>
                                <option value="post">Post Types</option>
                                <option value="general">General</option>
                        
                            </select>

                            <!-- Sorting -->
                            <select class="ctrl-select" id="sortSelect">
                    
                                <option value="order_alph_asc">Name A - Z</option>
                                <option value="order_alph_desc">Name Z - A</option>
                                <option value="order_updated_asc">Last Update - Ascending</option>
                                <option value="order_updated_desc">Last Update - Descending</option>
                            </select>

                            <!-- Keyword Search Input -->
                            <div class="keyword-search-wrap">
                                <i class="fa-solid fa-magnifying-glass search-icon"></i>
                                <input type="text" id="keywordSearchInput" class="keyword-search-input" placeholder="Search by Keyword">
                                <button type="button" class="clear-search-btn" id="clearSearchBtn">&times;</button>
                            </div>
                        </div>
                    </div>

                    <!-- Responsive Forms Data Table -->
                    <div class="table-responsive-container">
                        <table class="bd-forms-table" id="formsTable">
                            <thead>
                                <tr>
                                    <th class="col-checkbox">
                                        <input type="checkbox" class="bd-checkbox" id="selectAllCheckbox" title="Select All Forms">
                                    </th>
                                    <th class="col-actions">Actions</th>
                                    <th class="col-preview">Preview</th>
                                    <th class="col-name" id="customFormsCountHeader">Custom Forms (<?= is_array($allDbFormsList) ? count($allDbFormsList) : 0 ?>)</th>
                                    <th class="col-shortcode">Shortcode</th>
                                </tr>
                            </thead>
                            <tbody id="formsTableBody">
                                <?php foreach (($allDbFormsList ?? []) as $f): 
                                    $fId = (int)$f['form_id'];
                                    $fName = $f['form_name'];
                                    $fTitle = (isset($f['form_title']) && $f['form_title'] !== '') ? $f['form_title'] : '';
                                    $fShortcode = !empty($f['short_code']) ? $f['short_code'] : ('[form=' . $fName . ']');
                                    $fLastUpdate = '';
                                    if (!empty($f['revision_timestamp'])) {
                                        $ts = strtotime($f['revision_timestamp']);
                                        if ($ts) $fLastUpdate = date('m/d/Y', $ts);
                                    }
                                ?>
                                    <tr id="form-row-<?= $fId ?>">
                                        <td class="col-checkbox">
                                            <input type="checkbox" class="bd-checkbox row-select-checkbox" data-id="<?= $fId ?>" onchange="toggleRowSelect(<?= $fId ?>, this)">
                                        </td>
                                        <td class="col-actions">
                                            <div class="actions-btn-group">
                                                <button type="button" class="btn-table-edit" onclick="handleEditFormClick(<?= $fId ?>)">Edit</button>
                                                <div class="row-dropdown-wrapper">
                                                    <button type="button" class="btn-table-actions" onclick="toggleRowActionsDropdown(event, <?= $fId ?>)">
                                                        <span>Actions</span>
                                                        <i class="fa-solid fa-caret-down" style="font-size: 10px;"></i>
                                                    </button>
                                                    <div class="row-action-menu" id="dropdown-menu-<?= $fId ?>">
                                                        <a href="javascript:void(0)" onclick="handleEditFormClick(<?= $fId ?>)"><i class="fa-solid fa-pen-to-square"></i> Edit Form</a>
                                                        <a href="javascript:void(0)" onclick="openEditFormSettingsModal(<?= $fId ?>)"><i class="fa-solid fa-gear"></i> Edit Form Settings</a>
                                                        <a href="javascript:void(0)" onclick="cloneExistingForm(<?= $fId ?>)"><i class="fa-solid fa-copy"></i> Clone Form</a>
                                                        <a href="javascript:void(0)" onclick="openPreviewModal(<?= $fId ?>)"><i class="fa-solid fa-eye"></i> View Live Form</a>
                                                        <a href="javascript:void(0)" onclick="copyShortcode('<?= htmlspecialchars($fShortcode, ENT_QUOTES) ?>')"><i class="fa-solid fa-code"></i> Copy Shortcode</a>
                                                        <div class="dropdown-divider"></div>
                                                        <a href="javascript:void(0)" onclick="deleteForm(<?= $fId ?>)" class="text-danger"><i class="fa-solid fa-trash-can"></i> Delete Form</a>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="col-preview">
                                            <div class="preview-thumb-card" onclick="openPreviewModal(<?= $fId ?>)" title="Click to preview '<?= htmlspecialchars($fTitle, ENT_QUOTES) ?>'">
                                                <div class="thumb-line header"></div>
                                                <div class="thumb-input-box"></div>
                                                <div class="thumb-input-box"></div>
                                                <div class="thumb-btn"></div>
                                                <div class="thumb-hover-overlay">
                                                    <i class="fa-solid fa-magnifying-glass-plus"></i>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="col-name">
                                            <span class="form-name-title"><?= htmlspecialchars($fTitle) ?></span>
                                        </td>
                                        <td class="col-shortcode">
                                            <div class="shortcode-wrapper">
                                                <span class="shortcode-plain" onclick="copyShortcode('<?= htmlspecialchars($fShortcode, ENT_QUOTES) ?>')" title="Click to copy"><?= htmlspecialchars($fShortcode) ?></span>
                                                <?php if ($fLastUpdate): ?><span class="last-update-text">Last Update: <?= htmlspecialchars($fLastUpdate) ?></span><?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Table Bottom Bar -->
                    <div class="table-bottom-bar">
                        <div id="tableRecordSummary">Showing <?= is_array($allDbFormsList) ? count($allDbFormsList) : 0 ?> of <?= is_array($allDbFormsList) ? count($allDbFormsList) : 0 ?> Custom Forms</div>
                        <div id="tableSelectedSummary" style="display: none; color: #0284c7; font-weight: 600;">0 forms selected</div>
                    </div>

                </div>
            </div>

            <!-- =========================================================
                 VIEW 2: FORM BUILDER EDIT VIEW (FORM ID 22 & 23)
                 EXACT MATCH TO ATTACHED SCREENSHOTS
                 ========================================================= -->
            <div id="formBuilderEditView" style="<?= $isEditBuilder ? 'display: block;' : 'display: none;' ?>">
                <!-- Subheader Action Row -->
                <div class="builder-top-actions-row">
                    <div class="builder-top-left">
                        <button type="button" class="btn-builder-back" onclick="returnToFormsList()">
                            <i class="fa-solid fa-reply"></i>
                            <span>Back</span>
                        </button>
                    </div>
                    <div class="builder-top-right">
                        <button type="button" class="btn-builder-copy-shortcode" id="btnCopyShortcodeTop" onclick="copyCurrentShortcode()">
                            <i class="fa-regular fa-copy"></i>
                            <span>Copy Shortcode</span>
                        </button>
                        <button type="button" class="btn-builder-edit-settings" id="btnEditFormSettingsTop" onclick="openCurrentFormSettings()">
                            <i class="fa-solid fa-gear"></i>
                            <span>Edit Form Settings</span>
                        </button>
                    </div>
                </div>

                <!-- Two-Column Form Builder Workspace -->
                <div class="form-builder-workspace">
                    <!-- Left Side: Form Field Builder -->
                    <div class="builder-left-col">
                        <!-- Dark Navy Header Bar -->
                        <div class="builder-header-bar">
                            <h2 class="builder-header-title" id="builderFormTitleHeading"><?= htmlspecialchars($currentFormDisplayTitle ?? ($isEditForm22 ? 'Member - Sign Up - Paid' : (($isEditForm13 || $isEditForm16) ? 'Member - Sign Up - Free' : ($isEditForm28 ? 'Listing - Additional Details - Member' : ($isEditForm27 ? 'Listing - About - Member' : ($isEditForm26 ? 'Listing - Contact Details - Member' : ($isEditForm25 ? 'Feature - Properties' : ($isEditForm24 ? 'Feature - Events' : ($isEditForm23 ? 'Website - Lead Form - Get Matched' : 'Website - Contact Us'))))))))) ?></h2>
                            <div class="builder-header-right">
                                <div class="builder-search-box">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                    <input type="text" id="builderFieldSearchInput" class="builder-search-input" placeholder="Search by Keyword" oninput="filterBuilderFields()">
                                </div>
                                <button type="button" class="btn-builder-sync-bd" id="btnSyncBdTop" onclick="syncActiveFormFromBd()" style="background:#0284c7; color:#fff; border:none; padding:8px 14px; border-radius:4px; font-weight:600; font-size:13px; cursor:pointer; display:inline-flex; align-items:center; gap:6px; margin-right:8px;" title="Fetch latest field configuration from Brilliant Directories API">
                                    <i class="fa fa-refresh" id="iconSyncBd"></i> <span>Sync from BD</span>
                                </button>
                                <button type="button" class="btn-builder-save-changes" id="btnSaveActiveFormChanges" onclick="saveActiveFormChanges()">
                                    Save Changes
                                </button>
                            </div>
                        </div>

                        <!-- Field Cards Container -->
                        <form id="adminFormBuilderForm" method="POST" onsubmit="event.preventDefault(); saveActiveFormChanges();" style="display: contents;">
                            <div class="builder-cards-container" id="builderCardsContainer">
                                <!-- Field cards dynamically generated by JavaScript -->
                            </div>
                        </form>
                    </div>

                    <!-- Right Side: Form Preview -->
                    <div class="preview-right-col">
                        <!-- Teal Header Bar -->
                        <div class="preview-header-bar">
                            <h3 class="preview-header-title">Form Preview</h3>
                        </div>

                        <!-- Preview Body Container (Scrollable) -->
                        <div class="preview-body-container" id="previewFieldsContainer">
                            <!-- Dynamic preview fields generated by JavaScript -->
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <!-- =========================================================
         FLOATING LIVE CHAT WIDGET (SCREENSHOT 3 & 4)
         ========================================================= -->
    <div class="floating-chat-bubble-widget" onclick="toggleChatGreeting()" title="Chat with support">
        <div class="chat-prompt-pill">
            <span>Chat with us</span>
            <span class="chat-wave-emoji">👋</span>
        </div>
        <div class="chat-circle-btn">
            <i class="fa-solid fa-comment"></i>
            <span class="chat-badge-count">1</span>
        </div>
    </div>

    <!-- =========================================================
         HELP CENTER FLOATING BUTTON (MATCHING SCREENSHOT)
         ========================================================= -->
    <div class="help-center-floating-box">
        <!-- Smiling Mascot Avatar with Headset -->
        <div class="help-mascot-avatar" onclick="openHelpCenter()" title="AI Support & Knowledge Base">
            <svg width="26" height="26" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- Headset Band -->
                <path d="M6 18C6 11.3726 11.3726 6 18 6C24.6274 6 30 11.3726 30 18" stroke="#1e293b" stroke-width="3" stroke-linecap="round"/>
                <!-- Face -->
                <circle cx="18" cy="19" r="11" fill="#facc15"/>
                <!-- Earphones -->
                <rect x="4" y="15" width="4" height="9" rx="2" fill="#1e293b"/>
                <rect x="28" y="15" width="4" height="9" rx="2" fill="#1e293b"/>
                <!-- Eyes -->
                <circle cx="14" cy="18" r="1.5" fill="#1e293b"/>
                <circle cx="22" cy="18" r="1.5" fill="#1e293b"/>
                <!-- Smile -->
                <path d="M14 22C15 24 21 24 22 22" stroke="#1e293b" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
        </div>

        <!-- Help Center Pill Button -->
        <button type="button" class="btn-help-center" onclick="openHelpCenter()">
            <i class="fa-solid fa-circle-question"></i>
            <span>HELP CENTER</span>
        </button>
    </div>

    <!-- =========================================================
         MODAL 1: FORM PREVIEW MODAL
         ========================================================= -->
    <div class="modal-overlay" id="previewModalOverlay">
        <div class="modal-card" style="width: 700px;">
            <div class="modal-header">
                <h3 id="modalPreviewTitle"><i class="fa-solid fa-eye" style="margin-right: 8px;"></i> Form Preview</h3>
                <button type="button" class="modal-close-btn" onclick="closeModal('previewModalOverlay')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="preview-form-paper">
                    <div class="preview-form-title" id="previewFormHeading">Member - Sign Up - Provider free</div>
                    <div id="previewFormFieldsContainer">
                        <!-- Dynamic interactive preview fields inserted by JS -->
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal-cancel" onclick="closeModal('previewModalOverlay')">Close Preview</button>
                <button type="button" class="btn-modal-save" onclick="editFormFromPreview()"><i class="fa-solid fa-pen-to-square"></i> Edit This Form</button>
            </div>
        </div>
    </div>

    <!-- =========================================================
         MODAL 2: CREATE NEW FORM MODAL (EXACT SCREENSHOT DESIGN)
         ========================================================= -->
    <div class="modal-overlay create-new-form-overlay" id="newFormModalOverlay" onclick="handleModalOverlayClick(event)">
        <!-- Top Right Viewport Red Close Button (Exact Screenshot) -->
        <button type="button" class="btn-viewport-modal-close" onclick="closeModal('newFormModalOverlay')" title="Close Window">
            <i class="fa-solid fa-xmark"></i>
            <span>Close</span>
        </button>

        <!-- Large Centered Modal Card -->
        <div class="create-new-form-card" id="newFormModalCard" onclick="event.stopPropagation()">
            <!-- Teal/Blue Gradient Header -->
            <div class="create-new-form-header">
                <h3 id="formModalTitle">Create New Form</h3>
            </div>

            <!-- Modal Body Content -->
            <div class="create-new-form-body">
                <!-- Info Message with Blue Left Accent Border and Icon -->
                <div class="create-form-infobox">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>On the next page you can create new fields for your form</span>
                </div>

                <form id="createFormForm" onsubmit="handleSaveForm(event)" novalidate>
                    <input type="hidden" id="editFormId" value="">

                    <!-- Field 1: Form Nickname -->
                    <div class="create-form-group">
                        <label class="create-form-label" for="formNameInput">
                            <span class="req-star">*</span> Form Nickname
                        </label>
                        <input type="text" id="formNameInput" class="create-form-input" name="form_title" required autocomplete="off" placeholder="">
                        <div class="create-form-helper">
                            Form nickname is for internal use only and will not be seen by website visitors
                        </div>
                        <div class="create-form-error-msg" id="formNameError">Please enter a form nickname.</div>
                    </div>

                    <!-- Field 2: Form Variable Name -->
                    <div class="create-form-group">
                        <label class="create-form-label" for="formSlugInput">
                            <span class="req-star">*</span> Form Variable Name
                        </label>
                        <input type="text" id="formSlugInput" class="create-form-input" name="form_name" required autocomplete="off" placeholder="">
                        <div class="create-form-helper">
                            Name used by the system. Variable name can include lowercase letters and underscores.
                        </div>
                        <div class="create-form-error-msg" id="formSlugError">Please enter a valid variable name (lowercase letters and underscores only).</div>
                    </div>
                </form>
            </div>

            <!-- Bottom Fixed Footer Section with Full-Width Green Save & Continue Button -->
            <div class="create-new-form-footer">
                <button type="submit" form="createFormForm" class="btn-save-continue-green" id="btnSaveFormSubmit">
                    Save &amp; Continue
                </button>
            </div>
        </div>
    </div>

    <!-- =========================================================
         MODAL: EDIT FORM SETTINGS (EXACT BRILLIANT DIRECTORIES DESIGN)
         ========================================================= -->
    <div class="modal-overlay edit-form-settings-overlay" id="editFormSettingsModalOverlay" onclick="handleEditSettingsOverlayClick(event)">
        <!-- Top Right Viewport Red Close Button (Exact Screenshot) -->
        <button type="button" class="btn-viewport-modal-close" onclick="closeModal('editFormSettingsModalOverlay')" title="Close Window">
            <i class="fa-solid fa-xmark"></i>
            <span>Close</span>
        </button>

        <!-- Large Centered Modal Card -->
        <div class="edit-settings-modal-card" id="editSettingsModalCard" onclick="event.stopPropagation()">
            <!-- Teal Header -->
            <div class="edit-settings-header">
                <h3 class="edit-settings-header-title" id="editSettingsModalHeading">Edit Form Editor</h3>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <button type="button" class="btn-edit-settings-sync-bd" id="btnSyncSettingsBd" onclick="syncCurrentFormSettingsFromBd(null, true)" title="Sync settings directly from Brilliant Directories API">
                        <i class="fa-solid fa-arrows-rotate"></i> <span>Sync from BD</span>
                    </button>
                    <button type="button" class="btn-edit-settings-save-top" id="btnSaveSettingsTop" onclick="saveCurrentFormSettings()">
                        Save Changes
                    </button>
                </div>
            </div>

            <!-- Top Section: Form Name -->
            <div class="edit-settings-top-bar">
                <div class="form-settings-group">
                    <label class="form-settings-label" for="setting_form_title">
                        <span class="req-star">*</span> Form Name
                    </label>
                    <input type="text" id="setting_form_title" name="form_title" class="form-settings-input" placeholder="Website - Contact Us">
                </div>
            </div>

            <!-- Tabs Navigation Bar -->
            <div class="edit-settings-tabs-bar">
                <button type="button" class="settings-tab-btn active" id="btnTabSubmission" onclick="switchSettingsTab('submission')">Submission Settings</button>
                <button type="button" class="settings-tab-btn" id="btnTabEmail" onclick="switchSettingsTab('email')">Email Notifications</button>
                <button type="button" class="settings-tab-btn" id="btnTabDeveloper" onclick="switchSettingsTab('developer')">Developer Settings</button>
            </div>

            <!-- Scrollable Modal Body Container -->
            <div class="edit-settings-body">
                <!-- TAB 1: SUBMISSION SETTINGS -->
                <div class="settings-tab-pane active" id="paneSubmissionSettings">
                    <div class="submission-settings-grid" id="submissionSettingsGrid">
                        <!-- Column 1: What Happens After Form Submitted -->
                        <div class="settings-field-group" id="groupWhatHappens">
                            <label class="form-settings-label">What Happens After Form Submitted</label>
                            <div class="settings-grey-card">
                                <select id="setting_form_action_type" name="form_action_type" class="form-settings-select" onchange="handleFormActionTypeChange(this.value)">
                                    <option value="">Select An Option</option>
                                    <option value="widget">Display Success Pop-Up Message</option>
                                    <option value="notification">Display Success Alert Message</option>
                                    <option value="redirect">Redirect to Another Page</option>
                                    <option value="default" selected="selected">[Member Accounts Form] Save Member or Post Information</option>
                                </select>
                                <div class="settings-helper-text">Select an action to perform after the form is submitted</div>
                            </div>
                        </div>

                        <!-- Column 2 / Conditional: Enter Redirect URL -->
                        <div class="settings-field-group" id="groupEnterRedirectUrl" style="display: none;">
                            <label class="form-settings-label">Enter Redirect URL</label>
                            <div class="settings-grey-card">
                                <input type="text" id="setting_form_target" class="form-settings-input" name="form_target" placeholder="Enter Destination URL">
                                <div class="settings-helper-text">If &quot;Redirect to Another Page&quot; is selected, enter the destination URL</div>
                            </div>
                        </div>

                        <!-- Column 2 / Conditional: Success Message Text -->
                        <div class="settings-field-group" id="groupSuccessMessageText" style="display: none;">
                            <label class="form-settings-label">Success Message Text</label>
                            <div class="settings-grey-card">
                                <input type="text" id="setting_form_success_message" class="form-settings-input" name="form_success_message" placeholder="Your Message Has Been Sent">
                                <div class="settings-helper-text">If empty, you can edit the fallback success message <a href="javascript:void(0)" class="settings-helper-link" style="color: #0d6efd; text-decoration: none;">here <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 10px; margin-left: 2px;"></i></a></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: EMAIL NOTIFICATIONS -->
                <div class="settings-tab-pane" id="paneEmailNotifications">
                    <!-- User Notifications Section -->
                    <div class="settings-section-header">User Notifications</div>
                    <div class="settings-section-body">
                        <div class="settings-row-2col">
                            <div>
                                <label class="form-settings-sublabel">Email User After Submission</label>
                                <div class="settings-toggle-wrapper">
                                    <button type="button" class="settings-toggle-btn active" id="toggle_form_email_on" onclick="toggleSettingsSwitch('form_email_on')"><span>ON</span></button>
                                    <input type="hidden" name="form_email_on" id="setting_form_email_on" value="1">
                                </div>
                                <div class="settings-helper-text">Send an email after this form is complete</div>
                            </div>
                            <div>
                                <label class="form-settings-sublabel">Email Template to Send</label>
                                <select id="setting_email_template" name="email_template" class="form-settings-select">
                                  <option value="">(select email template from list)</option>
                                  <option value="account-activated">account-activated</option>
                                  <option value="account-hold-requested">account-hold-requested</option>
                                  <option value="account-on-hold">account-on-hold</option>
                                  <option value="admin-activated">admin-activated</option>
                                  <option value="admin-invite-link">admin-invite-link</option>
                                  <option value="admin-lead-declined">admin-lead-declined</option>
                                  <option value="admin-lead-matched">admin-lead-matched</option>
                                  <option value="admin-lead-no-member-email">admin-lead-no-member-email</option>
                                  <option value="admin-lead-purchase-attempt">admin-lead-purchase-attempt</option>
                                  <option value="admin-lead-submitted">admin-lead-submitted</option>
                                  <option value="admin-order-processing-details">admin-order-processing-details</option>
                                  <option value="admin-review-notification">admin-review-notification</option>
                                  <option value="basic-validation">basic-validation</option>
                                  <option value="basic-validation-2">basic-validation-2</option>
                                  <option value="batch-action-complete">batch-action-complete</option>
                                  <option value="Billing Module - Payment Link">Billing Module - Payment Link</option>
                                  <option value="billing_updated">billing_updated</option>
                                  <option value="billing_updated_failed">billing_updated_failed</option>
                                  <option value="billing-error">billing-error</option>
                                  <option value="billing-info-updated">billing-info-updated</option>
                                  <option value="business-listing-verified">business-listing-verified</option>
                                  <option value="cancel-account">cancel-account</option>
                                  <option value="contact-form-submission">contact-form-submission</option>
                                  <option value="contact-us" selected="selected">contact-us</option>
                                  <option value="conversation-flag-notification">conversation-flag-notification</option>
                                  <option value="conversation-reply">conversation-reply</option>
                                  <option value="create-a-new-password">create-a-new-password</option>
                                  <option value="digital-product-purchase-complete">digital-product-purchase-complete</option>
                                  <option value="digital-product-subscription-cancel">digital-product-subscription-cancel</option>
                                  <option value="dkim-dns-email-settings">dkim-dns-email-settings</option>
                                  <option value="downgrade">downgrade</option>
                                  <option value="email-verification-reminder">email-verification-reminder</option>
                                  <option value="form_inquiry">form_inquiry</option>
                                  <option value="get-matched">get-matched</option>
                                  <option value="invoice_overdue_notice_first">invoice_overdue_notice_first</option>
                                  <option value="invoice_overdue_notice_second">invoice_overdue_notice_second</option>
                                  <option value="invoice_overdue_notice_third">invoice_overdue_notice_third</option>
                                  <option value="invoice_payment_received">invoice_payment_received</option>
                                  <option value="invoice_refund_confirmation">invoice_refund_confirmation</option>
                                  <option value="invoice_reminder_notice_first">invoice_reminder_notice_first</option>
                                  <option value="invoice_report_admin">invoice_report_admin</option>
                                  <option value="lead-admin">lead-admin</option>
                                  <option value="lead-admin-member-email-address-invalid">lead-admin-member-email-address-invalid</option>
                                  <option value="lead-complete">lead-complete</option>
                                  <option value="lead-followup">lead-followup</option>
                                  <option value="lead-message">lead-message</option>
                                  <option value="lead-preview">lead-preview</option>
                                  <option value="lead-preview-auto">lead-preview-auto</option>
                                  <option value="lead-reminder">lead-reminder</option>
                                  <option value="lead-requires-phone-number">lead-requires-phone-number</option>
                                  <option value="lead-visitor">lead-visitor</option>
                                  <option value="lead-visitor-match">lead-visitor-match</option>
                                  <option value="member-export-ready">member-export-ready</option>
                                  <option value="member-lead-complete">member-lead-complete</option>
                                  <option value="member-lead-preview">member-lead-preview</option>
                                  <option value="member-lead-sms-notification">member-lead-sms-notification</option>
                                  <option value="member-lead-sold-out">member-lead-sold-out</option>
                                  <option value="member-password-retrieval">member-password-retrieval</option>
                                  <option value="membership-pay-link">membership-pay-link</option>
                                  <option value="newsletter-signup-user">newsletter-signup-user</option>
                                  <option value="order-receipt">order-receipt</option>
                                  <option value="password-reset-admin">password-reset-admin</option>
                                  <option value="password-retrieval">password-retrieval</option>
                                  <option value="password-retrieval-admin">password-retrieval-admin</option>
                                  <option value="passwordchanged">passwordchanged</option>
                                  <option value="platform_cron_canceled_email">platform_cron_canceled_email</option>
                                  <option value="platform_cron_deleted_email">platform_cron_deleted_email</option>
                                  <option value="platform_cron_past_due_email">platform_cron_past_due_email</option>
                                  <option value="platform_cron_suspended_email">platform_cron_suspended_email</option>
                                  <option value="platform_cron_upcoming_email">platform_cron_upcoming_email</option>
                                  <option value="post-approved-by-admin">post-approved-by-admin</option>
                                  <option value="post-comment-reply-notification">post-comment-reply-notification</option>
                                  <option value="recommendation-accepted">recommendation-accepted</option>
                                  <option value="recommendation-admin-replied">recommendation-admin-replied</option>
                                  <option value="recommendation-member">recommendation-member</option>
                                  <option value="recommendation-submitter-replied">recommendation-submitter-replied</option>
                                  <option value="recommendation-visitor">recommendation-visitor</option>
                                  <option value="refund-confirmation">refund-confirmation</option>
                                  <option value="reply-contact-us">reply-contact-us</option>
                                  <option value="signup_paid_failed">signup_paid_failed</option>
                                  <option value="start-conversation-general-user">start-conversation-general-user</option>
                                  <option value="start-conversation-member">start-conversation-member</option>
                                  <option value="subscription-cancel">subscription-cancel</option>
                                  <option value="Test-The-Default-Website-Email">Test-The-Default-Website-Email</option>
                                  <option value="two-factor-complete">two-factor-complete</option>
                                  <option value="two-factor-setup">two-factor-setup</option>
                                  <option value="update-pending-reviews">update-pending-reviews</option>
                                  <option value="upgrade">upgrade</option>
                                  <option value="upgrade-response">upgrade-response</option>
                                  <option value="user-approved-by-admin">user-approved-by-admin</option>
                                  <option value="verify_business">verify_business</option>
                                  <option value="visitor-group">visitor-group</option>
                                  <option value="visitor-lead-accepted">visitor-lead-accepted</option>
                                  <option value="visitor-lead-submitted">visitor-lead-submitted</option>
                                  <option value="visitor-profile">visitor-profile</option>
                                  <option value="website-server-changed">website-server-changed</option>
                                  <option value="website-transfer-invite">website-transfer-invite</option>
                                  <option value="welcome-basic">welcome-basic</option>
                                  <option value="welcome-manual-review">welcome-manual-review</option>
                                  <option value="welcome-paid-member">welcome-paid-member</option>
                                  <option value="account-hold-requested-copy">account-hold-requested-copy</option>
                                  <option value="account-on-hold-copy">account-on-hold-copy</option>
                                  <option value="api-test-custom-6386">api-test-custom-6386</option>
                                  <option value="copy-of-account-hold-requested-copy">copy-of-account-hold-requested-copy</option>
                                  <option value="member-demo">member-demo</option>
                                  <option value="member-demo-copy">member-demo-copy</option>
                                  <option value="member-welcome-email">member-welcome-email</option>
                                  <option value="member-welcome-stitchshe-copy">member-welcome-stitchshe-copy</option>
                                  <option value="test-custom-billing-8692-updated">test-custom-billing-8692-updated</option>
                                  <option value="test-custom-cat0-5959">test-custom-cat0-5959</option>
                                  <option value="test-custom-cs-9010">test-custom-cs-9010</option>
                                  <option value="welcome-basic-stitchshe">welcome-basic-stitchshe</option>
                                </select>
                                <div class="settings-helper-text">Email template that will be sent</div>
                            </div>
                        </div>
                    </div>

                    <!-- Admin Notifications Section -->
                    <div class="settings-section-header">Admin Notifications</div>
                    <div class="settings-section-body">
                        <div class="settings-row-2col">
                            <div>
                                <label class="form-settings-sublabel">Email Website Admin After Submission</label>
                                <div class="settings-toggle-wrapper">
                                    <button type="button" class="settings-toggle-btn active" id="toggle_email_admin" onclick="toggleSettingsSwitch('email_admin')"><span>ON</span></button>
                                    <input type="hidden" id="setting_email_admin" name="email_admin" value="1">
                                </div>
                                <div class="settings-helper-text">Website Administrator will receive an email upon form submission</div>
                            </div>
                            <div>
                                <label class="form-settings-sublabel">Email Template to Send</label>
                                <select id="setting_email_template_admin" name="email_template_admin" class="form-settings-select">
                                     <option value="">(select email template from list)</option>
                                  <option value="account-activated">account-activated</option>
                                  <option value="account-hold-requested">account-hold-requested</option>
                                  <option value="account-on-hold">account-on-hold</option>
                                  <option value="admin-activated">admin-activated</option>
                                  <option value="admin-invite-link">admin-invite-link</option>
                                  <option value="admin-lead-declined">admin-lead-declined</option>
                                  <option value="admin-lead-matched">admin-lead-matched</option>
                                  <option value="admin-lead-no-member-email">admin-lead-no-member-email</option>
                                  <option value="admin-lead-purchase-attempt">admin-lead-purchase-attempt</option>
                                  <option value="admin-lead-submitted">admin-lead-submitted</option>
                                  <option value="admin-order-processing-details">admin-order-processing-details</option>
                                  <option value="admin-review-notification">admin-review-notification</option>
                                  <option value="basic-validation">basic-validation</option>
                                  <option value="basic-validation-2">basic-validation-2</option>
                                  <option value="batch-action-complete">batch-action-complete</option>
                                  <option value="Billing Module - Payment Link">Billing Module - Payment Link</option>
                                  <option value="billing_updated">billing_updated</option>
                                  <option value="billing_updated_failed">billing_updated_failed</option>
                                  <option value="billing-error">billing-error</option>
                                  <option value="billing-info-updated">billing-info-updated</option>
                                  <option value="business-listing-verified">business-listing-verified</option>
                                  <option value="cancel-account">cancel-account</option>
                                  <option value="contact-form-submission">contact-form-submission</option>
                                  <option value="contact-us" selected="selected">contact-us</option>
                                  <option value="conversation-flag-notification">conversation-flag-notification</option>
                                  <option value="conversation-reply">conversation-reply</option>
                                  <option value="create-a-new-password">create-a-new-password</option>
                                  <option value="digital-product-purchase-complete">digital-product-purchase-complete</option>
                                  <option value="digital-product-subscription-cancel">digital-product-subscription-cancel</option>
                                  <option value="dkim-dns-email-settings">dkim-dns-email-settings</option>
                                  <option value="downgrade">downgrade</option>
                                  <option value="email-verification-reminder">email-verification-reminder</option>
                                  <option value="form_inquiry">form_inquiry</option>
                                  <option value="get-matched">get-matched</option>
                                  <option value="invoice_overdue_notice_first">invoice_overdue_notice_first</option>
                                  <option value="invoice_overdue_notice_second">invoice_overdue_notice_second</option>
                                  <option value="invoice_overdue_notice_third">invoice_overdue_notice_third</option>
                                  <option value="invoice_payment_received">invoice_payment_received</option>
                                  <option value="invoice_refund_confirmation">invoice_refund_confirmation</option>
                                  <option value="invoice_reminder_notice_first">invoice_reminder_notice_first</option>
                                  <option value="invoice_report_admin">invoice_report_admin</option>
                                  <option value="lead-admin">lead-admin</option>
                                  <option value="lead-admin-member-email-address-invalid">lead-admin-member-email-address-invalid</option>
                                  <option value="lead-complete">lead-complete</option>
                                  <option value="lead-followup">lead-followup</option>
                                  <option value="lead-message">lead-message</option>
                                  <option value="lead-preview">lead-preview</option>
                                  <option value="lead-preview-auto">lead-preview-auto</option>
                                  <option value="lead-reminder">lead-reminder</option>
                                  <option value="lead-requires-phone-number">lead-requires-phone-number</option>
                                  <option value="lead-visitor">lead-visitor</option>
                                  <option value="lead-visitor-match">lead-visitor-match</option>
                                  <option value="member-export-ready">member-export-ready</option>
                                  <option value="member-lead-complete">member-lead-complete</option>
                                  <option value="member-lead-preview">member-lead-preview</option>
                                  <option value="member-lead-sms-notification">member-lead-sms-notification</option>
                                  <option value="member-lead-sold-out">member-lead-sold-out</option>
                                  <option value="member-password-retrieval">member-password-retrieval</option>
                                  <option value="membership-pay-link">membership-pay-link</option>
                                  <option value="newsletter-signup-user">newsletter-signup-user</option>
                                  <option value="order-receipt">order-receipt</option>
                                  <option value="password-reset-admin">password-reset-admin</option>
                                  <option value="password-retrieval">password-retrieval</option>
                                  <option value="password-retrieval-admin">password-retrieval-admin</option>
                                  <option value="passwordchanged">passwordchanged</option>
                                  <option value="platform_cron_canceled_email">platform_cron_canceled_email</option>
                                  <option value="platform_cron_deleted_email">platform_cron_deleted_email</option>
                                  <option value="platform_cron_past_due_email">platform_cron_past_due_email</option>
                                  <option value="platform_cron_suspended_email">platform_cron_suspended_email</option>
                                  <option value="platform_cron_upcoming_email">platform_cron_upcoming_email</option>
                                  <option value="post-approved-by-admin">post-approved-by-admin</option>
                                  <option value="post-comment-reply-notification">post-comment-reply-notification</option>
                                  <option value="recommendation-accepted">recommendation-accepted</option>
                                  <option value="recommendation-admin-replied">recommendation-admin-replied</option>
                                  <option value="recommendation-member">recommendation-member</option>
                                  <option value="recommendation-submitter-replied">recommendation-submitter-replied</option>
                                  <option value="recommendation-visitor">recommendation-visitor</option>
                                  <option value="refund-confirmation">refund-confirmation</option>
                                  <option value="reply-contact-us">reply-contact-us</option>
                                  <option value="signup_paid_failed">signup_paid_failed</option>
                                  <option value="start-conversation-general-user">start-conversation-general-user</option>
                                  <option value="start-conversation-member">start-conversation-member</option>
                                  <option value="subscription-cancel">subscription-cancel</option>
                                  <option value="Test-The-Default-Website-Email">Test-The-Default-Website-Email</option>
                                  <option value="two-factor-complete">two-factor-complete</option>
                                  <option value="two-factor-setup">two-factor-setup</option>
                                  <option value="update-pending-reviews">update-pending-reviews</option>
                                  <option value="upgrade">upgrade</option>
                                  <option value="upgrade-response">upgrade-response</option>
                                  <option value="user-approved-by-admin">user-approved-by-admin</option>
                                  <option value="verify_business">verify_business</option>
                                  <option value="visitor-group">visitor-group</option>
                                  <option value="visitor-lead-accepted">visitor-lead-accepted</option>
                                  <option value="visitor-lead-submitted">visitor-lead-submitted</option>
                                  <option value="visitor-profile">visitor-profile</option>
                                  <option value="website-server-changed">website-server-changed</option>
                                  <option value="website-transfer-invite">website-transfer-invite</option>
                                  <option value="welcome-basic">welcome-basic</option>
                                  <option value="welcome-manual-review">welcome-manual-review</option>
                                  <option value="welcome-paid-member">welcome-paid-member</option>
                                  <option value="account-hold-requested-copy">account-hold-requested-copy</option>
                                  <option value="account-on-hold-copy">account-on-hold-copy</option>
                                  <option value="api-test-custom-6386">api-test-custom-6386</option>
                                  <option value="copy-of-account-hold-requested-copy">copy-of-account-hold-requested-copy</option>
                                  <option value="member-demo">member-demo</option>
                                  <option value="member-demo-copy">member-demo-copy</option>
                                  <option value="member-welcome-email">member-welcome-email</option>
                                  <option value="member-welcome-stitchshe-copy">member-welcome-stitchshe-copy</option>
                                  <option value="test-custom-billing-8692-updated">test-custom-billing-8692-updated</option>
                                  <option value="test-custom-cat0-5959">test-custom-cat0-5959</option>
                                  <option value="test-custom-cs-9010">test-custom-cs-9010</option>
                                  <option value="welcome-basic-stitchshe">welcome-basic-stitchshe</option>
                                </select>
                                <div class="settings-helper-text">Email template that will be sent to the administrator</div>
                            </div>
                        </div>

                        <div style="margin-top: 14px;">
                            <label class="form-settings-sublabel">Enter Admin Email Addresses to Notify</label>
                            <input type="text" id="setting_form_email_recipient" name="form_email_recipient" class="form-settings-input" placeholder="Enter Email Addresses" value="lavanya24.in@gmail.com">
                        </div>
                    </div>
                </div>

                <!-- TAB 3: DEVELOPER SETTINGS -->
                <div class="settings-tab-pane" id="paneDeveloperSettings">
                    <!-- Form System Name Top Field -->
                    <div style="margin-bottom: 16px;">
                        <label class="form-settings-label" for="setting_form_name"><span class="req-star">*</span> Form System Name</label>
                        <div class="settings-grey-card" style="padding: 12px 14px;">
                            <input type="text" id="setting_form_name" class="form-settings-input" name="form_fields_name" placeholder="contact_form">
                            <div class="settings-helper-text">No spaces. Only input underscores and alphanumeric characters.</div>
                        </div>
                    </div>

                    <!-- Input Field Settings Section -->
                    <div class="settings-section-header">Input Field Settings</div>
                    <div class="settings-section-body">
                        <div class="settings-row-2col">
                            <div>
                                <label class="form-settings-sublabel">Field Label Position</label>
                                <select id="setting_form_layout" name="form_layout" class="form-settings-select">
                                    <option value="bootstrapvertical" selected="selected">Labels Above Inputs</option>
                                    <option value="bootstrap">Labels Left of Inputs</option>
                                    
                                </select>
                            </div>
                            <div>
                                <label class="form-settings-sublabel">Use Field Label as Placeholder Text?</label>
                                <div class="settings-toggle-wrapper">
                                    <button type="button" class="settings-toggle-btn" id="toggle_field_placeholder" onclick="toggleSettingsSwitch('field_placeholder')"><span>OFF</span></button>
                                    <input type="hidden" id="setting_field_placeholder" name="label_to_placeholder" value="0">
                                </div>
                                <div class="settings-helper-text">Puts the label text as the field placeholder text</div>
                            </div>
                        </div>

                        <div class="settings-row-2col">
                            <div>
                                <label class="form-settings-sublabel">&lt;input&gt; Field CSS Classes <span class="opt-label">(optional)</span></label>
                                <input type="text" id="setting_form_class" name="form_class" placeholder="Enter CSS Classes" class="form-settings-input" value="form-control">
                                <div class="settings-helper-text">Directly enter CSS classes that will apply to all input fields <span style="color:#e53e3e;font-weight:600;">DO NOT ENTER class=</span></div>
                            </div>
                            <div></div>
                        </div>
                    </div>

                    <!-- Form Settings Section -->
                    <div class="settings-section-header">Form Settings</div>
                    <div class="settings-section-body">
                        <div class="settings-row-2col">
                            <div>
                                <label class="form-settings-sublabel">&lt;form&gt; Assign Unique ID <span class="opt-label">(optional)</span></label>
                                <input type="text" id="setting_form_element_id" name="form_element_id" class="form-settings-input" placeholder="Default ID is Form's System Name">
                                <div class="settings-helper-text">Enter one ID that will be assigned to the &lt;form&gt; element <span style="color:#e53e3e;font-weight:600;">DO NOT ENTER id=</span></div>
                            </div>
                            <div>
                                <label class="form-settings-sublabel">&lt;form&gt; CSS Classes <span class="opt-label">(optional)</span></label>
                                <input type="text" id="setting_short_code" name="short_code" class="form-settings-input" placeholder="Enter CSS Classes">
                                <div class="settings-helper-text">Directly enter CSS classes that will apply to the &lt;form&gt; element <span style="color:#e53e3e;font-weight:600;">DO NOT ENTER class=</span></div>
                            </div>
                        </div>

                        <div class="settings-row-2col">
                            <div>
                                <label class="form-settings-sublabel">&lt;form&gt; Inline Styles <span class="opt-label">(optional)</span></label>
                                <input type="text" id="setting_form_style" class="form-settings-input"name="form_styles" placeholder="example: color: red; font-size: 20px;">
                                <div class="settings-helper-text">Directly enter inline styles that will apply to the &lt;form&gt; element <span style="color:#e53e3e;font-weight:600;">DO NOT ENTER style=</span></div>
                            </div>
                            <div>
                                <label class="form-settings-sublabel">Save Action URL <span class="opt-label">(advanced)</span></label>
                                <input type="text" name="form_url" id="setting_form_url" class="form-settings-input" placeholder="Enter Save Action URL">
                                <div class="settings-helper-text"><span style="color:#e53e3e;font-weight:600;">ADVANCED SETTING:</span> will modify the default action attribute of the form</div>
                            </div>
                        </div>

                        <div class="settings-row-2col">
                            <div>
                                <label class="form-settings-sublabel">ID to Replace After Form Submitted</label>
                                <input type="text" id="setting_form_action_div" class="form-settings-input" name="form_action_div" placeholder="example: #myform (must include #)">
                                <div class="settings-helper-text">Enter Target ID that will be replaced when form is submitted Only works when &quot;Display Success Pop-Up Message&quot; is enabled Example value to enter: #myform</div>
                            </div>
                            <div></div>
                        </div>
                    </div>

                    <!-- Database Settings Section -->
                    <div class="settings-section-header">Database Settings</div>
                    <div class="settings-section-body">
                        <div class="settings-row-2col">
                            <div>
                                <label class="form-settings-sublabel"><span class="req-star">*</span> What Database Table Should Submissions Post To?</label>
                                <select id="setting_form_table" class="form-settings-select" name="form_table">
                                    <?php foreach ($approvedFormTables as $tInfo): ?>
                                        <option value="<?= htmlspecialchars($tInfo['table'], ENT_QUOTES, 'UTF-8') ?>" data-pk="<?= htmlspecialchars($tInfo['primary_key'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($tInfo['table'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="settings-helper-text"><span style="color:#e53e3e;font-weight:600;">ADVANCED SETTING: Only modify if familiar with database tables.</span></div>
                            </div>
                            <div>
                                <label class="form-settings-sublabel">Primary Key</label>
                                <input type="text" id="setting_table_index" name="table_index" class="form-settings-input" value="ID">
                                <div class="settings-helper-text">Unique field identifier for this database table</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Full-Width Green Save Changes Button at Bottom -->
            <div class="edit-settings-modal-footer">
                <button type="button" class="btn-edit-settings-save-bottom" id="btnSaveSettingsBottom" onclick="saveCurrentFormSettings()">
                    Save Changes
                </button>
            </div>
        </div>
    </div>

    <!-- =========================================================
         MODAL 3: HELP CENTER DRAWER / DIALOG
         ========================================================= -->
    <div class="modal-overlay" id="helpModalOverlay">
        <div class="modal-card" style="width: 580px;">
            <div class="modal-header" style="background: #0097a7;">
                <h3><i class="fa-solid fa-circle-question" style="margin-right: 8px;"></i> Brilliant Directories Help Center</h3>
                <button type="button" class="modal-close-btn" onclick="closeModal('helpModalOverlay')">&times;</button>
            </div>
            <div class="modal-body" style="padding: 24px;">
                <div style="display: flex; gap: 14px; align-items: center; margin-bottom: 20px;">
                    <div class="help-mascot-avatar" style="width: 48px; height: 48px; flex-shrink: 0;">
                        <i class="fa-solid fa-comments" style="font-size: 22px; color: #1e293b;"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 15px; color: #0f172a; margin-bottom: 4px;">Form Manager Support</h4>
                        <p style="color: #64748b; font-size: 12px; margin: 0;">Learn how to build, customize, and embed forms anywhere on your directory website.</p>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <a href="javascript:void(0)" onclick="showToast('Opening: How to customize member signup forms')" style="padding: 10px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; text-decoration: none; color: #1e293b; display: flex; align-items: center; justify-content: space-between;">
                        <span><i class="fa-regular fa-file-lines" style="color: #0284c7; margin-right: 8px;"></i> How to customize member signup forms</span>
                        <i class="fa-solid fa-chevron-right" style="color: #94a3b8; font-size: 11px;"></i>
                    </a>
                    <a href="javascript:void(0)" onclick="showToast('Opening: Adding custom fields to post types')" style="padding: 10px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; text-decoration: none; color: #1e293b; display: flex; align-items: center; justify-content: space-between;">
                        <span><i class="fa-regular fa-file-lines" style="color: #0284c7; margin-right: 8px;"></i> Adding custom fields to post types</span>
                        <i class="fa-solid fa-chevron-right" style="color: #94a3b8; font-size: 11px;"></i>
                    </a>
                    <a href="javascript:void(0)" onclick="showToast('Opening: How shortcodes work')" style="padding: 10px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; text-decoration: none; color: #1e293b; display: flex; align-items: center; justify-content: space-between;">
                        <span><i class="fa-regular fa-file-lines" style="color: #0284c7; margin-right: 8px;"></i> Embedding forms via shortcodes in widgets and pages</span>
                        <i class="fa-solid fa-chevron-right" style="color: #94a3b8; font-size: 11px;"></i>
                    </a>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal-cancel" onclick="closeModal('helpModalOverlay')">Close</button>
                <button type="button" class="btn-modal-save" style="background: #0097a7;" onclick="showToast('Connecting to directory support desk...')"><i class="fa-solid fa-headset"></i> Contact Live Support</button>
            </div>
        </div>
    </div>

    <!-- =========================================================
         MODAL: FIELD VALIDATION OPTIONS (EXACT SCREENSHOT MATCH)
         ========================================================= -->
    <div class="modal-overlay field-validation-overlay" id="fieldValidationModalOverlay" onclick="handleValidationModalOverlayClick(event)">
        <!-- Top Right Viewport Red Close Button (Matching Screenshot) -->
        <button type="button" class="btn-viewport-modal-close" onclick="closeFieldValidationModal()" title="Close Window">
            <i class="fa-solid fa-xmark"></i>
            <span>Close</span>
        </button>

        <div class="field-validation-card" id="fieldValidationCard" onclick="event.stopPropagation()">
            <!-- Teal/Blue Gradient Header -->
            <div class="field-validation-header">
                <h3 class="field-validation-header-title">Field Validation Options</h3>
                <button type="button" class="btn-modal-close-icon" onclick="closeFieldValidationModal()" title="Close">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Enable Validation Section -->
            <div class="field-validation-enable-section">
                <div class="field-validation-enable-row">
                    <label class="field-validation-enable-label" for="val_toggle_switch">Enable Validation?</label>
                    <div class="field-toggle-switch" id="val_toggle_switch" onclick="toggleValidationEnabled()" role="switch" aria-checked="false" tabindex="0">
                        <div class="field-toggle-knob"></div>
                        <div class="field-toggle-text" id="val_toggle_text">OFF</div>
                    </div>
                </div>
                <div class="field-validation-enable-help">
                    Enable to turn on and require validation rules below.
                </div>
            </div>

            <!-- Validation Rules Table Section -->
            <div class="field-validation-body">
                <table class="field-validation-table">
                    <thead>
                        <tr>
                            <th style="width: 28%;">Validation Rule</th>
                            <th style="width: 36%;">Required Parameters</th>
                            <th style="width: 36%;">Error Message</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Row 1: Min/Max Characters -->
                        <tr id="val_row_chars">
                            <td class="col-val-rule">
                                <div class="field-validation-rule-title">Min/Max Characters</div>
                            </td>
                            <td class="col-val-params">
                                <div class="field-validation-param-range">
                                    <input type="number" class="field-validation-input-sm" id="val_min_chars" placeholder="Min" min="0">
                                    <span class="field-validation-dash">-</span>
                                    <input type="number" class="field-validation-input-sm" id="val_max_chars" placeholder="Max" min="0">
                                </div>
                                <div class="field-validation-subhelp">Set the min/max number of characters allowed.</div>
                            </td>
                            <td class="col-val-error">
                                <input type="text" class="field-validation-input-full" id="val_chars_error" placeholder="Enter message if requirement not met">
                            </td>
                        </tr>

                        <!-- Row 2: Numerical Value Range -->
                        <tr id="val_row_range">
                            <td class="col-val-rule">
                                <div class="field-validation-rule-title">Numerical Value Range</div>
                            </td>
                            <td class="col-val-params">
                                <div class="field-validation-param-range">
                                    <input type="number" class="field-validation-input-sm" id="val_min_val" placeholder="Min">
                                    <span class="field-validation-dash">-</span>
                                    <input type="number" class="field-validation-input-sm" id="val_max_val" placeholder="Max">
                                </div>
                                <div class="field-validation-subhelp">Set numerical range this field's value needs to fall within.</div>
                            </td>
                            <td class="col-val-error">
                                <input type="text" class="field-validation-input-full" id="val_val_error" placeholder="Enter message if requirement not met">
                            </td>
                        </tr>

                        <!-- Row 3: Regular Expression -->
                        <tr id="val_row_regex">
                            <td class="col-val-rule">
                                <div class="field-validation-rule-title">Regular Expression</div>
                            </td>
                            <td class="col-val-params">
                                <input type="text" class="field-validation-input-full" id="val_regex" placeholder="^[a-zA-Z0-9,_]+$" value="^[a-zA-Z0-9,_]+$">
                                <div class="field-validation-subhelp">ADVANCED: For developers to input REGEX rules. Use without the leading or trailing slash /.</div>
                            </td>
                            <td class="col-val-error">
                                <input type="text" class="field-validation-input-full" id="val_regex_error" placeholder="Enter message if requirement not met">
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Modal Footer with Full-Width Green Save & Continue Button -->
            <div class="field-validation-footer">
                <button type="button" class="btn-field-validation-save" onclick="saveFieldValidationSettings()">
                    Save &amp; Continue
                </button>
            </div>
        </div>
    </div>

    <!-- =========================================================
         MODAL: DELETE FIELD CONFIRMATION
         ========================================================= -->
    <div class="modal-overlay delete-field-overlay" id="deleteFieldModalOverlay" onclick="handleDeleteFieldModalOverlayClick(event)">
        <div class="delete-field-card" onclick="event.stopPropagation()">
            <div class="delete-field-header">
                <h4><i class="fa-solid fa-trash-can" style="color: #dc2626; margin-right: 8px;"></i> Delete Field</h4>
                <button type="button" class="btn-modal-close-icon" onclick="closeDeleteFieldModal()" style="color: #64748b;">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="delete-field-body">
                <p style="margin: 0 0 8px 0; font-size: 15px; font-weight: 600; color: #1e293b;">
                    Are you sure you want to delete this field?
                </p>
                <p id="deleteFieldTargetDesc" style="margin: 0; font-size: 13px; color: #64748b;">
                    This action will permanently delete this field from this form.
                </p>
            </div>
            <div class="delete-field-footer">
                <button type="button" class="btn-delete-cancel" onclick="closeDeleteFieldModal()">Cancel</button>
                <button type="button" class="btn-delete-confirm" onclick="confirmExecuteDeleteField()">Delete</button>
            </div>
        </div>
    </div>

    <!-- Toast Notification Container -->
    <div class="toast-notification" id="appToast">
        <i class="fa-solid fa-circle-check" style="color: #10b981;"></i>
        <span id="toastMessage">Action completed successfully</span>
    </div>

    <!-- =========================================================
         JAVASCRIPT FUNCTIONALITY & INTERACTIVE LOGIC
         ========================================================= -->
    <script>
        // Raw database forms fetched dynamically from MySQL forms table / BD API
        const rawDbForms = <?= json_encode($allDbFormsList, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> || [];

        function inferFormType(title, name, table) {
            const str = ((title || '') + ' ' + (name || '') + ' ' + (table || '')).toLowerCase();
            if (str.includes('account') || str.includes('billing') || str.includes('checkout') || str.includes('whmcs')) return 'Account';
            if (str.includes('feature') || str.includes('classified') || str.includes('event') || str.includes('propert') || str.includes('photo') || str.includes('article') || str.includes('blog') || str.includes('video') || str.includes('digital')) return 'Feature';
            if (str.includes('member') || str.includes('signup') || str.includes('login') || str.includes('provider') || str.includes('about') || str.includes('contact details') || str.includes('listing details') || str.includes('credentials') || str.includes('verification')) return 'Member';
            return 'General';
        }

        function inferPreviewStyle(type, title) {
            if (type === 'Account') return 'billing';
            if ((title || '').toLowerCase().includes('classified')) return 'classified';
            if (type === 'Feature') return 'blog';
            return 'standard';
        }

        let selectedFormIds = new Set();
        let currentPreviewForm = null;

        // Dynamic Form Fields loaded directly from Database / API (No static fallback arrays)
        // Data loaded dynamically from Database (launc58413_directory)
        let dbForm6Details = <?= json_encode($loadedForm6Details, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        let dbForm6Fields = <?= !empty($loadedForm6Fields) ? json_encode($loadedForm6Fields, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : 'null' ?>;
        let dbForm22Details = <?= json_encode($loadedForm22Details, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        let dbForm22Fields = <?= !empty($loadedForm22Fields) ? json_encode($loadedForm22Fields, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : 'null' ?>;
        let dbForm33Details = <?= json_encode($loadedForm33Details ?? $loadedForm23Details, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        let dbForm33Fields = <?= !empty($loadedForm33Fields) ? json_encode($loadedForm33Fields, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : (!empty($loadedForm23Fields) ? json_encode($loadedForm23Fields, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : 'null') ?>;
        let dbForm31Details = <?= json_encode($loadedForm31Details ?? $loadedForm24Details, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        let dbForm31Fields = <?= !empty($loadedForm31Fields) ? json_encode($loadedForm31Fields, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : (!empty($loadedForm24Fields) ? json_encode($loadedForm24Fields, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : 'null') ?>;
        let dbForm32Details = <?= json_encode($loadedForm32Details ?? $loadedForm25Details, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        let dbForm32Fields = <?= !empty($loadedForm32Fields) ? json_encode($loadedForm32Fields, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : (!empty($loadedForm25Fields) ? json_encode($loadedForm25Fields, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : 'null') ?>;
        let dbForm19Details = <?= json_encode($loadedForm19Details ?? $loadedForm26Details, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        let dbForm19Fields = <?= !empty($loadedForm19Fields) ? json_encode($loadedForm19Fields, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : (!empty($loadedForm26Fields) ? json_encode($loadedForm26Fields, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : 'null') ?>;
        let dbForm18Details = <?= json_encode($loadedForm18Details ?? $loadedForm27Details, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        let dbForm18Fields = <?= !empty($loadedForm18Fields) ? json_encode($loadedForm18Fields, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : (!empty($loadedForm27Fields) ? json_encode($loadedForm27Fields, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : 'null') ?>;
        let dbForm20Details = <?= json_encode($loadedForm20Details ?? $loadedForm28Details, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        let dbForm20Fields = <?= !empty($loadedForm20Fields) ? json_encode($loadedForm20Fields, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : (!empty($loadedForm28Fields) ? json_encode($loadedForm28Fields, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : 'null') ?>;
        let dbForm13Details = <?= json_encode($loadedForm13Details ?? $loadedForm16Details, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        let dbForm13Fields = <?= !empty($loadedForm13Fields) ? json_encode($loadedForm13Fields, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : (!empty($loadedForm16Fields) ? json_encode($loadedForm16Fields, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : 'null') ?>;

        // Backward compatibility aliases
        let dbForm23Details = dbForm33Details;
        let dbForm23Fields = dbForm33Fields;
        let dbForm24Details = dbForm31Details;
        let dbForm24Fields = dbForm31Fields;
        let dbForm25Details = dbForm32Details;
        let dbForm25Fields = dbForm32Fields;
        let dbForm26Details = dbForm19Details;
        let dbForm26Fields = dbForm19Fields;
        let dbForm27Details = dbForm18Details;
        let dbForm27Fields = dbForm18Fields;
        let dbForm28Details = dbForm20Details;
        let dbForm28Fields = dbForm20Fields;
        let dbForm16Details = dbForm13Details;
        let dbForm16Fields = dbForm13Fields;

        let defaultForm6Fields = dbForm6Fields || [];
        let defaultForm22Fields = dbForm22Fields || [];
        let defaultForm33Fields = dbForm33Fields || [];
        let defaultForm31Fields = dbForm31Fields || [];
        let defaultForm32Fields = dbForm32Fields || [];
        let defaultForm19Fields = dbForm19Fields || [];
        let defaultForm18Fields = dbForm18Fields || [];
        let defaultForm20Fields = dbForm20Fields || [];
        let defaultForm13Fields = dbForm13Fields || [];

        let defaultForm23Fields = defaultForm33Fields;
        let defaultForm24Fields = defaultForm31Fields;
        let defaultForm25Fields = defaultForm32Fields;
        let defaultForm26Fields = defaultForm19Fields;
        let defaultForm27Fields = defaultForm18Fields;
        let defaultForm28Fields = defaultForm20Fields;
        let defaultForm16Fields = defaultForm13Fields;

        // Initialize allDbFormSettings dynamically with every form loaded from MySQL forms table
        const allDbFormSettings = <?= json_encode($allDbFormsFullSettings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> || {};

        // Backward compatibility mappings for legacy form IDs
        const legacyFormAliases = {
            6: 66,
            69: 66,
            16: 13,
            23: 64, 30: 64, 33: 64,
            24: 67, 31: 67, 56: 67,
            25: 65, 32: 65,
            26: 19,
            27: 18,
            28: 20,
            22: 63
        };
        for (const [aliasId, realId] of Object.entries(legacyFormAliases)) {
            if (allDbFormSettings[realId]) {
                allDbFormSettings[aliasId] = allDbFormSettings[realId];
            }
        }

        // Dynamic form fields preloaded for all forms from database
        const allDbLoadedFormFields = <?= json_encode($allFormsFieldsMapById ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> || {};
        const allDbLoadedFieldsByName = <?= json_encode($allFormsFieldsMapByName ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> || {};

        const formFieldsDbMap = Object.assign({}, allDbLoadedFormFields, {
            13: dbForm13Fields,
            16: dbForm13Fields,
            6: dbForm6Fields,
            66: dbForm6Fields,
            69: dbForm6Fields,
            33: dbForm33Fields,
            30: dbForm33Fields,
            64: dbForm33Fields,
            31: dbForm31Fields,
            24: dbForm31Fields,
            56: dbForm31Fields,
            67: dbForm31Fields,
            32: dbForm32Fields,
            25: dbForm32Fields,
            65: dbForm32Fields,
            19: dbForm19Fields,
            26: dbForm19Fields,
            18: dbForm18Fields,
            27: dbForm18Fields,
            20: dbForm20Fields,
            28: dbForm20Fields,
            22: dbForm22Fields,
            63: dbForm22Fields,
            23: dbForm33Fields
        });
        window.formFieldsDbMap = formFieldsDbMap;
        window.formFieldsDbMapByName = allDbLoadedFieldsByName;

        // Helper: Dynamically map database forms records to formsData model
        function mapDatabaseForms(formsList) {
            if (!Array.isArray(formsList)) return [];
            return formsList.map(item => {
                const fId = parseInt(item.form_id, 10);
                const fName = (item.form_name && item.form_name.trim()) ? item.form_name.trim() : '';
                const fTitle = (item.form_title !== undefined && item.form_title !== null && item.form_title.trim() !== '') ? item.form_title.trim() : (item.name && item.name.trim() ? item.name.trim() : '');
                const fShortcode = item.short_code || ('[form=' + fName + ']');

                let lastUpdateStr = '';
                if (item.revision_timestamp) {
                    try {
                        const parts = item.revision_timestamp.split(/[- :]/);
                        if (parts.length >= 3) {
                            const yyyy = parts[0];
                            const mm = parts[1];
                            const dd = parts[2];
                            lastUpdateStr = mm + '/' + dd + '/' + yyyy;
                        }
                    } catch(e) {}
                }

                const fType = inferFormType(fTitle, fName, item.form_table || '');
                const fPreview = inferPreviewStyle(fType, fTitle);
                const fFields = (typeof formFieldsDbMap !== 'undefined' && formFieldsDbMap && formFieldsDbMap[fId] && Array.isArray(formFieldsDbMap[fId]) && formFieldsDbMap[fId].length > 0) ? formFieldsDbMap[fId] : ((typeof formFieldsDbMapByName !== 'undefined' && fName && formFieldsDbMapByName[fName.toLowerCase()] && Array.isArray(formFieldsDbMapByName[fName.toLowerCase()])) ? formFieldsDbMapByName[fName.toLowerCase()] : []);

                return {
                    id: fId,
                    form_id: fId,
                    name: fTitle,
                    form_title: fTitle,
                    form_name: fName,
                    shortcode: fShortcode,
                    lastUpdate: lastUpdateStr,
                    rawTimestamp: item.revision_timestamp || '',
                    type: fType,
                    status: 'active',
                    previewStyle: fPreview,
                    fields: fFields
                };
            });
        }

        // Dynamically build formsData from database forms table
        // Custom Form Name column = form_title
        // Shortcode column = [form= + form_name + ]
        window.csrfToken = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;
        window.bdCountriesList = <?= json_encode($dbCountriesList ?? []) ?>;
        window.bdStatesList = <?= json_encode($dbStatesList ?? []) ?>;
        window.bdWebsiteLabels = <?= json_encode($dbWebsiteLabelsMap ?? []) ?>;
        let formsData = mapDatabaseForms(rawDbForms);

        let activeFormId = <?= $activeFormId ?: 6 ?>;
        const task9CustomQuotePreviewHtml = <?= json_encode($task9WidgetPreviewHtml ?? '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        let activeFormFields = [];
        let form22Fields = []; // proxy alias for backwards compatibility
        let draggedFieldId = null;
        const openSettingsFieldIds = new Set();

        function initActiveFormData() {
            openSettingsFieldIds.clear();
            const storageKey = 'form_builder_fields_' + activeFormId;

            // Database fields from MySQL / API are the single source of truth
            let dbFields = null;
            if (activeFormId === 63 || activeFormId === 22) dbFields = dbForm22Fields;
            else if (activeFormId === 13 || activeFormId === 16) dbFields = dbForm13Fields;
            else if (activeFormId === 20 || activeFormId === 28) dbFields = dbForm20Fields;
            else if (activeFormId === 18 || activeFormId === 27) dbFields = dbForm18Fields;
            else if (activeFormId === 19 || activeFormId === 26) dbFields = dbForm19Fields;
            else if ([32, 25, 65].includes(Number(activeFormId))) dbFields = dbForm32Fields;
            else if ([31, 24, 56, 67].includes(Number(activeFormId))) dbFields = dbForm31Fields;
            else if ([33, 23, 30, 64].includes(Number(activeFormId))) dbFields = dbForm33Fields;
            else if ([6, 66, 69].includes(Number(activeFormId))) dbFields = dbForm6Fields;
            else if (typeof formFieldsDbMap !== 'undefined' && formFieldsDbMap[activeFormId] && formFieldsDbMap[activeFormId].length > 0) dbFields = formFieldsDbMap[activeFormId];
            else {
                const fItem = (typeof formsData !== 'undefined' && Array.isArray(formsData)) ? formsData.find(f => f.id == activeFormId || f.form_id == activeFormId) : null;
                const fNameKey = (fItem && fItem.form_name && fItem.form_name !== 'undefined') ? fItem.form_name.toLowerCase() : '';
                if (fNameKey && typeof formFieldsDbMapByName !== 'undefined' && formFieldsDbMapByName[fNameKey]) {
                    dbFields = formFieldsDbMapByName[fNameKey];
                }
            }

            if (dbFields && Array.isArray(dbFields) && dbFields.length > 0) {
                activeFormFields = JSON.parse(JSON.stringify(dbFields));
            } else {
                activeFormFields = [];
                // Dynamic async fetch fallback if fields not preloaded in memory
                if (activeFormId && activeFormId > 0) {
                    fetch(`formBuilder.php?action=get_form_fields&form_id=${activeFormId}`)
                        .then(r => r.json())
                        .then(data => {
                            if (data && data.status === 'success' && Array.isArray(data.fields) && data.fields.length > 0) {
                                activeFormFields = JSON.parse(JSON.stringify(data.fields));
                                if (typeof formFieldsDbMap !== 'undefined') formFieldsDbMap[activeFormId] = activeFormFields;
                                renderActiveFormBuilder();
                                renderActiveFormPreview();
                            }
                        }).catch(() => {});
                }
            }

            // Clean up any stray literal "Alt. Field Label" placeholder values in activeFormFields
            if (Array.isArray(activeFormFields)) {
                activeFormFields.forEach(f => {
                    if (f.display) {
                        if (f.display.altInput && f.display.altInput.trim().toLowerCase() === 'alt. field label') f.display.altInput = '';
                        if (f.display.altDisplay && f.display.altDisplay.trim().toLowerCase() === 'alt. field label') f.display.altDisplay = '';
                        if (f.display.altEmail && f.display.altEmail.trim().toLowerCase() === 'alt. field label') f.display.altEmail = '';
                        if (f.display.altTable && f.display.altTable.trim().toLowerCase() === 'alt. field label') f.display.altTable = '';
                    }
                });
            }

            // Keep localStorage in sync with database fields
            try {
                localStorage.setItem(storageKey, JSON.stringify(activeFormFields));
            } catch (e) {}

            if (activeFormId === 19 || activeFormId === 26) {
                
            }

            // Ensure every field has a valid validation object
            activeFormFields.forEach(f => {
                if (!f.validation) {
                    f.validation = {
                        enabled: false,
                        minChars: '',
                        maxChars: '',
                        charsError: '',
                        minVal: '',
                        maxVal: '',
                        valError: '',
                        regex: '^[a-zA-Z0-9,_]+$',
                        regexError: ''
                    };
                }
            });
        }


        // Backwards compatibility alias
        function initForm22Data() {
            initActiveFormData();
        }

        // Open Form Builder for any form (dynamically maps to local database form_id)
        function openEditFormBuilder(id) {
            const form = formsData.find(f => f.id == id || f.form_id == id || (f.form_name && f.form_name == id));
            let fn = form ? (form.form_name || '').toLowerCase() : '';
            if (form) {
                activeFormId = form.id;
            } else {
                const legacyAliasMap = {
                    33: 'bootstrap_get_match', 23: 'bootstrap_get_match', 30: 'bootstrap_get_match', 64: 'bootstrap_get_match',
                    31: 'event_fields', 24: 'event_fields', 56: 'event_fields', 67: 'event_fields',
                    32: 'property_listing', 25: 'property_listing', 65: 'property_listing',
                    6: 'contact_form', 66: 'contact_form', 69: 'contact_form',
                    22: 'whmcs_signup_paid', 63: 'whmcs_signup_paid',
                    13: 'signup_free', 16: 'signup_free',
                    18: 'about', 27: 'about',
                    19: 'member_contact_details', 26: 'member_contact_details',
                    20: 'member_listing_details', 28: 'member_listing_details'
                };
                fn = (legacyAliasMap[id] || '').toLowerCase();
                const matched = formsData.find(f => (f.form_name || '').toLowerCase() === fn);
                if (matched) {
                    activeFormId = matched.id;
                } else {
                    activeFormId = parseInt(id, 10);
                }
            }

            const listEl = document.getElementById('formManagerListView');
            const editEl = document.getElementById('formBuilderEditView');
            if (listEl) listEl.style.display = 'none';
            if (editEl) editEl.style.display = 'block';

            const titleEl = document.getElementById('builderFormTitleHeading');
            const copyBtn = document.getElementById('btnCopyShortcodeTop');
            const settingsBtn = document.getElementById('btnEditFormSettingsTop');

            if (activeFormId === 63 || activeFormId === 22) {
                if (titleEl) titleEl.textContent = 'Member - Sign Up - Paid';
                if (copyBtn) copyBtn.setAttribute('onclick', "copyShortcode('[form=whmcs_signup_paid]')");
                if (settingsBtn) settingsBtn.style.display = 'inline-flex';
                window.history.pushState({}, '', 'formBuilder.php?form_name=whmcs_signup_paid&website_id=58413#');
                document.title = "StitchShe Administration - Form Builder: Member - Sign Up - Paid";
            } else if (activeFormId === 13 || activeFormId === 16) {
                if (titleEl) titleEl.textContent = 'Member - Sign Up - Free';
                if (copyBtn) copyBtn.setAttribute('onclick', "copyShortcode('[form=signup_free]')");
                if (settingsBtn) settingsBtn.style.display = 'inline-flex';
                window.history.pushState({}, '', 'formBuilder.php?form_name=signup_free&website_id=58413#');
                document.title = "StitchShe Administration - Form Builder: Member - Sign Up - Free";
            } else if (activeFormId === 20 || activeFormId === 28) {
                if (titleEl) titleEl.textContent = 'Listing - Additional Details - Member';
                if (copyBtn) copyBtn.setAttribute('onclick', "copyShortcode('[form=member_listing_details]')");
                if (settingsBtn) settingsBtn.style.display = 'inline-flex';
                window.history.pushState({}, '', 'formBuilder.php?form_name=member_listing_details&website_id=58413');
                document.title = "StitchShe Administration - Form Builder: Listing - Additional Details - Member";
            } else if (activeFormId === 18 || activeFormId === 27) {
                if (titleEl) titleEl.textContent = 'Listing - About - Member';
                if (copyBtn) copyBtn.setAttribute('onclick', "copyShortcode('[form=about]')");
                if (settingsBtn) settingsBtn.style.display = 'inline-flex';
                window.history.pushState({}, '', 'formBuilder.php?form_name=about&website_id=58413');
                document.title = "StitchShe Administration - Form Builder: Listing - About - Member";

            } else if (activeFormId === 19 || activeFormId === 26) {
                if (titleEl) titleEl.textContent = 'Listing - Contact Details - Member';
                if (copyBtn) copyBtn.setAttribute('onclick', "copyShortcode('[form=member_contact_details]')");
                if (settingsBtn) settingsBtn.style.display = 'inline-flex';
                window.history.pushState({}, '', 'formBuilder.php?form_name=member_contact_details&website_id=58413');
                document.title = "StitchShe Administration - Form Builder: Listing - Contact Details - Member";
            } else if ([32, 25, 65].includes(Number(activeFormId))) {
                if (titleEl) titleEl.textContent = 'Feature - Properties';
                if (copyBtn) copyBtn.setAttribute('onclick', "copyShortcode('[form=property_listing]')");
                if (settingsBtn) settingsBtn.style.display = 'inline-flex';
                window.history.pushState({}, '', 'formBuilder.php?form_name=property_listing&is_master=1&form_id=32&isCustomize=1');
                document.title = "StitchShe Administration - Form Builder: Feature - Properties";
            } else if ([31, 24, 56, 67].includes(Number(activeFormId))) {
                if (titleEl) titleEl.textContent = 'Feature - Events';
                if (copyBtn) copyBtn.setAttribute('onclick', "copyShortcode('[form=event_fields]')");
                if (settingsBtn) settingsBtn.style.display = 'inline-flex';
                window.history.pushState({}, '', 'formBuilder.php?form_name=event_fields&website_id=58413');
                document.title = "StitchShe Administration - Form Builder: Feature - Events";
            } else if ([33, 23, 30, 64].includes(Number(activeFormId))) {
                if (titleEl) titleEl.textContent = 'Website - Lead Form - Get Matched';
                if (copyBtn) copyBtn.setAttribute('onclick', "copyShortcode('[form=bootstrap_get_match]')");
                if (settingsBtn) settingsBtn.style.display = 'inline-flex';
                window.history.pushState({}, '', 'formBuilder.php?form_name=bootstrap_get_match&is_master=1&form_id=33&isCustomize=1');
                document.title = "StitchShe Administration - Form Builder: Website - Lead Form - Get Matched";
            } else if ([6, 66, 69].includes(Number(activeFormId))) {
                if (titleEl) titleEl.textContent = 'Website - Contact Us';
                if (copyBtn) copyBtn.setAttribute('onclick', "copyShortcode('[form=contact_form]')");
                if (settingsBtn) settingsBtn.style.display = 'inline-flex';
                window.history.pushState({}, '', 'formBuilder.php?form_name=contact_form&website_id=58413');
                document.title = "StitchShe Administration - Form Builder: Website - Contact Us";
            } else {
                const fItem = (typeof formsData !== 'undefined' && Array.isArray(formsData)) ? formsData.find(f => f.id == activeFormId || f.form_id == activeFormId) : null;
                const customTitle = (fItem && (fItem.form_title || fItem.name || fItem.form_name)) ? (fItem.form_title || fItem.name || fItem.form_name) : `Custom Form #${activeFormId}`;
                let customName = (fItem && fItem.form_name && fItem.form_name !== 'undefined' && fItem.form_name !== 'null') ? fItem.form_name : '';
                if (!customName && fItem && fItem.shortcode) {
                    customName = fItem.shortcode.replace(/^\[form=/, '').replace(/\]$/, '').trim();
                }
                if (!customName || customName === 'undefined' || customName === 'null') {
                    customName = `form_${activeFormId}`;
                }
                const customShortcode = (fItem && fItem.shortcode) ? fItem.shortcode : `[form=${customName}]`;
                if (titleEl) titleEl.textContent = customTitle;
                if (copyBtn) copyBtn.setAttribute('onclick', `copyShortcode('${customShortcode}')`);
                if (settingsBtn) settingsBtn.style.display = 'inline-flex';
                window.history.pushState({}, '', `formBuilder.php?form_name=${encodeURIComponent(customName)}&form_id=${activeFormId}`);
                document.title = `StitchShe Administration - Form Builder: ${customTitle}`;
            }

            initActiveFormData();
            renderActiveFormBuilder();
            renderActiveFormPreview();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Return back to forms list table
        function returnToFormsList() {
            const listEl = document.getElementById('formManagerListView');
            const editEl = document.getElementById('formBuilderEditView');
            if (editEl) editEl.style.display = 'none';
            if (listEl) listEl.style.display = 'block';
            window.history.pushState({}, '', 'formBuilder.php');
            document.title = "StitchShe Administration - Form Manager";
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        window.returnToFormsList = returnToFormsList;

        function copyCurrentShortcode() {
            let sc = '';
            if (activeFormId === 22 || activeFormId === 63) sc = '[form=whmcs_signup_paid]';
            else if (activeFormId === 13 || activeFormId === 16) sc = '[form=signup_free]';
            else if (activeFormId === 20 || activeFormId === 28) sc = '[form=member_listing_details]';
            else if (activeFormId === 18 || activeFormId === 27) sc = '[form=about]';
            else if (activeFormId === 19 || activeFormId === 26) sc = '[form=member_contact_details]';
            else if ([32, 25, 65].includes(Number(activeFormId))) sc = '[form=property_listing]';
            else if ([31, 24, 56, 67].includes(Number(activeFormId))) sc = '[form=event_fields]';
            else if ([33, 23, 30, 64].includes(Number(activeFormId))) sc = '[form=bootstrap_get_match]';
            else if (activeFormId === 6 || activeFormId === 66 || activeFormId === 69) sc = '[form=contact_form]';
            else {
                const fItem = formsData.find(f => f.id == activeFormId || f.form_id == activeFormId);
                sc = fItem ? fItem.shortcode : `[form=form_${activeFormId}]`;
            }
            copyShortcode(sc);
        }

        function openCurrentFormSettings() {
            openEditFormSettingsModal(activeFormId);
        }

        function fieldSupportsOptions(type) {
            if (!type) return false;
            const t = String(type).trim().toLowerCase();
            return (
                t === 'dropdown list' || t === 'dropdown select' || t === 'select' ||
                t === 'checkbox' || t === 'checkboxes' ||
                t === 'radio' || t === 'radio buttons' || t === 'multiple choice radios'
            );
        }
        window.fieldSupportsOptions = fieldSupportsOptions;

        const fieldTypeOptions = [
            { value: "Checkbox", label: "Checkboxes" },
            { value: "Select", label: "Dropdown List" },
            { value: "Radio", label: "Multiple Choice Radios" },
            { value: "YesNo", label: "Yes or No" },
            { value: "Custom", label: "Custom HTML" },
            { value: "Email", label: "Email Address" },
            { value: "HTML", label: "Section Title" },
            { value: "Button", label: "Submit Form Button" },
            { value: "Textbox", label: "Text - Single Line" },
            { value: "textarea", label: "Textarea - Paragraph" },
            { value: "Url", label: "Website URL" },
            { value: "Date", label: "Calendar - Date Picker" },
            { value: "DateTimeLocal", label: "Calendar - Date & Time Picker" },
            { value: "File", label: "File Upload Field" },
            { value: "FroalaEditorAdmin", label: "Froala Text Editor - Media Manager Access" },
            { value: "FroalaEditor", label: "Froala Text Editor - Basic" },
            { value: "FroalaEditorUserUpload", label: "Froala Text Editor - Image Upload" },
            { value: "FroalaEditorUserUploadPreMadeElem", label: "Froala Text Editor - Image Upload + Pre-Made Elements" },
            { value: "Tip", label: "Help Alert Box" },
            { value: "Hidden", label: "Hidden Field" },
            { value: "Country", label: "Location - Country List" },
            { value: "State", label: "Location - State List" },
            { value: "Number", label: "Number - Integer Only" },
            { value: "Password", label: "Password Field" },
            { value: "Phone", label: "Phone Number Field" },
            { value: "CountryCodePhone", label: "Phone Number + Country Code" },
            { value: "Pricebox", label: "Price Field" },
            { value: "ReCaptcha", label: "Security - Google reCaptcha" },
            { value: "HoneyPot", label: "Security - Honeypot Field" },
            { value: "Category", label: "Top Category List" },
            { value: "Years", label: "Years" }
        ];

        function isHiddenOrHoneypotField(fld) {
            if (!fld) return false;
            const t = String(fld.type || '').trim().toLowerCase();
            const v = String(fld.variable || '').trim().toLowerCase();
            return t === 'hidden field' || t === 'hidden' || t === 'security - honeypot field' || t === 'honeypot' || v === 'bd_hpc';
        }

        // Render Left Column: Field Cards
        function renderActiveFormBuilder() {
            const container = document.getElementById('builderCardsContainer');
            if (!container) return;

            if (!activeFormFields || !Array.isArray(activeFormFields) || activeFormFields.length === 0) {
                container.innerHTML = '<div style="padding:40px 20px; text-align:center; color:#64748b; background:#fff; border-radius:4px; border:1px dashed #cbd5e1;"><i class="fa fa-database" style="font-size:32px; margin-bottom:12px; color:#94a3b8; display:block;"></i>No fields currently loaded from database.<br><span style="font-size:12px;">Click <strong>Sync from BD</strong> above to fetch fields from Brilliant Directories API.</span></div>';
                return;
            }

            container.innerHTML = activeFormFields.map((fld, index) => {
                const fieldNumId = fld.db_id ? fld.db_id : (String(fld.id).startsWith('fld_') ? String(fld.id).replace('fld_', '') : fld.id);
                const isSystemSpecial = (
                    fld.type === 'Security - Honeypot Field' || fld.type === 'HoneyPot' || 
                    fld.type === 'Submit Form Button' || fld.type === 'Button' || 
                    fld.type === 'Section Title' || fld.type === 'HTML' || 
                    fld.type === 'Help Alert Box' || fld.type === 'Tip' ||
                    fld.type === 'Security - Google reCaptcha' || fld.type === 'recaptcha' || fld.type === 'ReCaptcha'
                );
                const isSettingsOpen = openSettingsFieldIds.has(fld.id);
                const isOptionsType = fieldSupportsOptions(fld.type);
                const knownFieldType = fieldTypeOptions.some(opt => {
                    const value = (typeof opt === 'object' && opt !== null) ? opt.value : opt;
                    const label = (typeof opt === 'object' && opt !== null) ? opt.label : opt;
                    return fld.type === value || fld.type === label;
                });

                // Determine relevant settings supported for this field type
                const supportsPlaceholder = (fld.type !== 'Section Title' && fld.type !== 'HTML' && fld.type !== 'Help Alert Box' && fld.type !== 'Tip' && fld.type !== 'Submit Form Button' && fld.type !== 'Button' && fld.type !== 'Hidden Field' && fld.type !== 'Hidden' && fld.type !== 'Security - Honeypot Field' && fld.type !== 'HoneyPot' && fld.type !== 'Security - Google reCaptcha' && fld.type !== 'ReCaptcha');
                const supportsHelpText = (fld.type !== 'Section Title' && fld.type !== 'HTML' && fld.type !== 'Help Alert Box' && fld.type !== 'Tip' && fld.type !== 'Submit Form Button' && fld.type !== 'Button' && fld.type !== 'Hidden Field' && fld.type !== 'Hidden' && fld.type !== 'Security - Honeypot Field' && fld.type !== 'HoneyPot');
                const supportsDefaultValue = (fld.type !== 'Section Title' && fld.type !== 'HTML' && fld.type !== 'Help Alert Box' && fld.type !== 'Tip' && fld.type !== 'Submit Form Button' && fld.type !== 'Button' && fld.type !== 'Security - Honeypot Field' && fld.type !== 'HoneyPot');
                const supportsDisplayGrid = (fld.type !== 'Help Alert Box' && fld.type !== 'Tip' && fld.type !== 'Submit Form Button' && fld.type !== 'Button' && fld.type !== 'Security - Honeypot Field' && fld.type !== 'HoneyPot');

                return `
                    <div class="field-card-item" id="field-card-${fld.id}" data-id="${fld.id}" draggable="true" ondragstart="handleDragStart(event, '${fld.id}')" ondragover="handleDragOver(event)" ondragleave="handleDragLeave(event)" ondrop="handleDrop(event, '${fld.id}')" ondragend="handleDragEnd(event)">
                        <!-- Drag Handle -->
                        <div class="field-drag-handle" title="Drag to reorder field">
                            <i class="fa-solid fa-bars"></i>
                        </div>

                        <!-- Card Main Content -->
                        <div class="field-card-content">
                            <!-- Top Row: Type, Required, Settings Gear, Actions -->
                            <div class="field-card-top-row">
                                <div class="field-control-col col-type">
                                    <label class="field-control-label">Type of Field</label>
                                    <select class="field-select-type" name="field_type[${fieldNumId}]" onchange="updateFieldType('${fld.id}', this.value)">
                                        ${!knownFieldType ? `<option value="${escapeHtml(fld.type)}" selected>Unmapped type: ${escapeHtml(fld.type)}</option>` : ''}
                                        ${fieldTypeOptions.map(opt => {
                                            const optVal = (typeof opt === 'object' && opt !== null) ? opt.value : opt;
                                            const optLbl = (typeof opt === 'object' && opt !== null) ? opt.label : opt;
                                            const isSelected = (
                                                fld.type === optVal || 
                                                fld.type === optLbl ||
                                                (String(fld.type || '').toLowerCase() === String(optVal || '').toLowerCase()) ||
                                                (String(fld.type || '').toLowerCase() === String(optLbl || '').toLowerCase()) ||
                                                (optVal === 'Select' && (fld.type === 'Dropdown List' || fld.type === 'Dropdown Select')) ||
                                                (optVal === 'Checkbox' && (fld.type === 'Checkboxes' || fld.type === 'checkbox')) ||
                                                (optVal === 'Radio' && (fld.type === 'Radio Buttons' || fld.type === 'Multiple Choice Radios')) ||
                                                (optVal === 'Textbox' && (fld.type === 'Text - Single Line' || fld.type === 'text')) ||
                                                (optVal === 'textarea' && (fld.type === 'Textarea - Paragraph' || fld.type === 'Textarea')) ||
                                                (optVal === 'HTML' && (fld.type === 'Section Title')) ||
                                                (optVal === 'Tip' && (fld.type === 'Help Alert Box')) ||
                                                (optVal === 'Button' && (fld.type === 'Submit Form Button')) ||
                                                (optVal === 'Url' && (fld.type === 'Website URL')) ||
                                                (optVal === 'Date' && (fld.type === 'Date Picker' || fld.type === 'Calendar - Date Picker')) ||
                                                (optVal === 'File' && (fld.type === 'File Upload' || fld.type === 'File Upload Field')) ||
                                                (optVal === 'Phone' && (fld.type === 'Phone Number' || fld.type === 'Phone Number Field')) ||
                                                (optVal === 'HoneyPot' && (fld.type === 'Security - Honeypot Field')) ||
                                                (optVal === 'Category' && (fld.type === 'Top Category List')) ||
                                                (optVal === 'Pricebox' && (fld.type === 'Price Field')) ||
                                                (optVal === 'Number' && (fld.type === 'Number - Integer Only')) ||
                                                (optVal === 'YesNo' && (fld.type === 'Yes or No')) ||
                                                (optVal === 'Password' && (fld.type === 'Password Field' || fld.type === 'password' || fld.type === 'Password')) ||
                                                (optVal === 'Country' && (fld.type === 'Location - Country List' || fld.type === 'Country' || fld.type === 'country')) ||
                                                (optVal === 'State' && (fld.type === 'Location - State List' || fld.type === 'State' || fld.type === 'state')) ||
                                                (optVal === 'ReCaptcha' && (fld.type === 'Security - Google reCaptcha' || fld.type === 'recaptcha' || fld.type === 'ReCaptcha')) ||
                                                (optVal === 'Custom' && (fld.type === 'Custom HTML'))
                                            );
                                            return `<option value="${escapeHtml(optVal)}" ${isSelected ? 'selected' : ''}>${escapeHtml(optLbl)}</option>`;
                                        }).join('')}
                                    </select>
                                </div>

                                <input type="hidden" name="field_required[${fieldNumId}]" id="field_required_${fld.id}" value="${fld.required ? '1' : '0'}">

                                ${!isSystemSpecial ? `
                                    <div class="field-control-col col-required">
                                        <label class="field-control-label">Required Field?</label>
                                        <div class="field-toggle-switch ${fld.required ? 'on' : ''}" onclick="toggleFieldRequired('${fld.id}')" title="Select if the field is a required field">
                                            <div class="field-toggle-knob"></div>
                                            <div class="field-toggle-text">${fld.required ? 'ON' : 'OFF'}</div>
                                        </div>
                                    </div>
                                ` : `<div class="field-control-col col-required" style="visibility: hidden;"></div>`}

                                <div class="field-control-col col-tools">
                                    <!-- Settings Gear Button: IMPORTANT - Toggles ONLY this field's settings panel -->
                                    <button type="button" class="btn-gear-settings ${isSettingsOpen ? 'active' : ''}" id="gear-btn-${fld.id}" onclick="toggleFieldSettings('${fld.id}')" title="Field Settings">
                                        <i class="fa-solid fa-gear"></i>
                                    </button>

                                    <!-- Actions Dropdown -->
                                    <div class="field-actions-wrap">
                                        <button type="button" class="btn-field-actions-trigger" onclick="toggleFieldActionsMenu(event, '${fld.id}')">
                                            <span>Actions</span>
                                            <i class="fa-solid fa-caret-down"></i>
                                        </button>
                                        <div class="field-actions-dropdown-menu" id="field-actions-${fld.id}">
                                            <a href="javascript:void(0)" onclick="openFieldValidationModal('${fld.id}')"><i class="fa-solid fa-check"></i> Validation</a>
                                            <a href="javascript:void(0)" onclick="cloneField('${fld.id}')"><i class="fa-solid fa-copy"></i> Clone Field</a>
                                            ${index > 0 ? `<a href="javascript:void(0)" onclick="moveFieldUp('${fld.id}')"><i class="fa-solid fa-arrow-up"></i> Move Up</a>` : ''}
                                            ${index < activeFormFields.length - 1 ? `<a href="javascript:void(0)" onclick="moveFieldDown('${fld.id}')"><i class="fa-solid fa-arrow-down"></i> Move Down</a>` : ''}
                                            <a href="javascript:void(0)" class="action-delete-field" onclick="promptDeleteField('${fld.id}')" style="color: #dc2626;"><i class="fa-solid fa-trash-can" style="color: #dc2626;"></i> Delete Field</a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Bottom Row: Field Label, Database Variable, Add Field + -->
                            ${(fld.type === 'Security - Honeypot Field' || fld.type === 'HoneyPot') ? `
                                <input type="hidden" name="field_text[${fieldNumId}]" value="${escapeHtml(fld.label || '')}">
                                <input type="hidden" name="field_name[${fieldNumId}]" value="${escapeHtml(fld.variable || '')}">
                                <div class="field-card-bottom-row" style="justify-content: flex-end;">
                                    <div class="field-input-col col-add-btn" style="flex: 0 0 120px;">
                                        <button type="button" class="btn-add-field-action" onclick="addNewFieldAfter('${fld.id}')" title="Insert new field below">
                                            Add Field +
                                        </button>
                                    </div>
                                </div>
                            ` : (fld.type === 'Submit Form Button' || fld.type === 'Button' || fld.type === 'Section Title' || fld.type === 'HTML' || fld.type === 'Help Alert Box' || fld.type === 'Tip' || fld.type === 'Security - Google reCaptcha' || fld.type === 'recaptcha' || fld.type === 'ReCaptcha') ? `
                                <input type="hidden" name="field_name[${fieldNumId}]" value="${escapeHtml(fld.variable || '')}">
                                <div class="field-card-bottom-row">
                                    <div class="field-input-col col-label" style="flex: 2.4;">
                                        <label class="field-control-label">Field Label</label>
                                        <div class="field-label-input-wrap">
                                            <textarea class="field-text-input field-label-textarea" name="field_text[${fieldNumId}]" rows="1" placeholder="" oninput="updateFieldLabel('${fld.id}', this.value)" style="height: 32px; resize: vertical; padding: 6px 10px; font-family: inherit; font-size: 12px; line-height: 1.3; border: 1px solid #cbd5e1; border-radius: 4px; box-sizing: border-box; width: 100%; display: block;">${escapeHtml(fld.label || ((fld.type === 'Security - Google reCaptcha' || fld.type === 'recaptcha' || fld.type === 'ReCaptcha') ? 'Label Name' : ''))}</textarea>
                                        </div>
                                    </div>
                                    <div class="field-input-col col-add-btn" style="flex: 0.6;">
                                        <button type="button" class="btn-add-field-action" onclick="addNewFieldAfter('${fld.id}')" title="Insert new field below">
                                            Add Field +
                                        </button>
                                    </div>
                                </div>
                            ` : `
                                <div class="field-card-bottom-row">
                                    <div class="field-input-col col-label">
                                        <label class="field-control-label">Field Label</label>
                                        <div class="field-label-input-wrap">
                                            <textarea class="field-text-input field-label-textarea" name="field_text[${fieldNumId}]" rows="1" placeholder="" oninput="updateFieldLabel('${fld.id}', this.value)" style="height: 32px; resize: vertical; padding: 6px 10px; font-family: inherit; font-size: 12px; line-height: 1.3; border: 1px solid #cbd5e1; border-radius: 4px; box-sizing: border-box; width: 100%; display: block;">${escapeHtml(fld.label || ((fld.type === 'Security - Google reCaptcha' || fld.type === 'recaptcha' || fld.type === 'ReCaptcha') ? 'Label Name' : ''))}</textarea>
                                        </div>
                                    </div>
                                    <div class="field-input-col col-variable">
                                        <label class="field-control-label">Database Variable</label>
                                        <input type="text" class="field-text-input" name="field_name[${fieldNumId}]" value="${escapeHtml(fld.variable || '')}" placeholder="variable_name (no spaces)" title="Enter database variable name (no spaces)" oninput="updateFieldVariable('${fld.id}', this.value)">
                                    </div>
                                    <div class="field-input-col col-add-btn">
                                        <button type="button" class="btn-add-field-action" onclick="addNewFieldAfter('${fld.id}')" title="Insert new field below">
                                            Add Field +
                                        </button>
                                    </div>
                                </div>
                            `}

                            <!-- Options Editor (Dropdown, Checkbox, Radio - Screenshots 1 & 2) -->
                            ${isOptionsType ? `
                                <div class="field-options-editor-wrap">
                                    <div class="field-options-header">
                                        <span class="col-opt-drag"></span>
                                        <span class="col-opt-label">Enter Options Below</span>
                                        <span class="col-opt-var">Database Variable</span>
                                        <span class="col-opt-del"></span>
                                    </div>
                                    <div class="field-options-rows">
                                        ${(fld.options || []).map((opt, optIdx) => `
                                            <div class="field-option-row">
                                                <span class="opt-drag-handle" title="Drag to reorder option"><i class="fa-solid fa-grip-vertical"></i></span>
                                                <input type="text" class="opt-input-text" value="${escapeHtml(opt.label || '')}" placeholder="" oninput="updateFieldOption('${fld.id}', ${optIdx}, 'label', this.value)">
                                                <input type="text" class="opt-input-var" value="${escapeHtml(opt.value || '')}" placeholder="" oninput="updateFieldOption('${fld.id}', ${optIdx}, 'value', this.value)">
                                                <button type="button" class="btn-del-option" onclick="deleteFieldOption('${fld.id}', ${optIdx})" title="Delete option">
                                                    <i class="fa-solid fa-xmark"></i>
                                                </button>
                                            </div>
                                        `).join('')}
                                    </div>
                                    <button type="button" class="btn-add-dropdown-option" onclick="addFieldOption('${fld.id}')">
                                        + ADD OPTION
                                    </button>
                                </div>
                            ` : ''}

                            <!-- =========================================================
                                 EXPANDED FIELD SETTINGS (SCREENSHOT 4 - RED HIGHLIGHT)
                                 HIDDEN BY DEFAULT - OPENS ONLY FOR THIS FIELD ON GEAR CLICK
                                 ========================================================= -->
                            <div class="field-additional-settings-panel ${isSettingsOpen ? 'open' : ''}" id="settings-panel-${fld.id}">
                                ${supportsPlaceholder || supportsHelpText || supportsDefaultValue ? `
                                    <!-- Row 1: Placeholder Text, Field Help Text, Default Field Value -->
                                    <div class="settings-grid-row-3">
                                        ${supportsPlaceholder ? `
                                            <div class="settings-col-group">
                                                <label class="settings-col-label">Placeholder Text</label>
                                                <input type="text" class="settings-sub-input" name="field_placeholder[${fieldNumId}]" value="${escapeHtml(fld.placeholder || '')}" placeholder="Placeholder text" oninput="updateFieldSetting('${fld.id}', 'placeholder', this.value)">
                                            </div>
                                        ` : `<input type="hidden" name="field_placeholder[${fieldNumId}]" value="${escapeHtml(fld.placeholder || '')}"><div></div>`}
                                        ${supportsHelpText ? `
                                            <div class="settings-col-group">
                                                <label class="settings-col-label">Field Help Text</label>
                                                <input type="text" class="settings-sub-input" name="field_ldesc[${fieldNumId}]" value="${escapeHtml(fld.helpText || '')}" placeholder="Field Instructions" oninput="updateFieldSetting('${fld.id}', 'helpText', this.value)">
                                            </div>
                                        ` : `<input type="hidden" name="field_ldesc[${fieldNumId}]" value="${escapeHtml(fld.helpText || '')}"><div></div>`}
                                        ${supportsDefaultValue ? `
                                            <div class="settings-col-group">
                                                <label class="settings-col-label">Default Field Value</label>
                                                <input type="text" class="settings-sub-input" name="default_value[${fieldNumId}]" value="${escapeHtml(fld.defaultValue || '')}" placeholder="Default Value" oninput="updateFieldSetting('${fld.id}', 'defaultValue', this.value)">
                                            </div>
                                        ` : `<input type="hidden" name="default_value[${fieldNumId}]" value="${escapeHtml(fld.defaultValue || '')}"><div></div>`}
                                    </div>
                                ` : `
                                    <input type="hidden" name="field_placeholder[${fieldNumId}]" value="${escapeHtml(fld.placeholder || '')}">
                                    <input type="hidden" name="field_ldesc[${fieldNumId}]" value="${escapeHtml(fld.helpText || '')}">
                                    <input type="hidden" name="default_value[${fieldNumId}]" value="${escapeHtml(fld.defaultValue || '')}">
                                `}

                                <!-- Row 2: Addtl. Field CSS Class, Outer Element ID -->
                                <div class="settings-grid-row-2">
                                    <div class="settings-col-group">
                                        <label class="settings-col-label">Addtl. Field CSS Class</label>
                                        <input type="text" class="settings-sub-input" name="input_class[${fieldNumId}]" value="${escapeHtml(fld.cssClass || 'form-control')}" placeholder="form-control" oninput="updateFieldSetting('${fld.id}', 'cssClass', this.value)">
                                    </div>
                                    <div class="settings-col-group">
                                        <label class="settings-col-label">Outer Element ID</label>
                                        <input type="text" class="settings-sub-input" name="input_div_id[${fieldNumId}]" value="${escapeHtml(fld.outerId || '')}" placeholder="Enter Outer Element ID" oninput="updateFieldSetting('${fld.id}', 'outerId', this.value)">
                                    </div>
                                </div>

                                <!-- Display Settings Section -->
                                <div class="display-settings-wrap">
                                    <div class="display-settings-header">
                                        <span class="display-settings-title">Display Settings</span>
                                        <a href="javascript:void(0)" class="display-learn-more" onclick="showToast('Display Settings: controls field visibility in admin, email, and member views.')">
                                            <span>Learn More</span>
                                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                        </a>
                                    </div>

                                    <!-- Hidden state inputs for display toggles -->
                                    <input type="hidden" name="field_input_view[${fieldNumId}]" id="field_input_view_${fld.id}" value="${fld.display && fld.display.inputView ? '1' : '0'}">
                                    <input type="hidden" name="field_display_view[${fieldNumId}]" id="field_display_view_${fld.id}" value="${fld.display && fld.display.displayView ? '1' : '0'}">
                                    <input type="hidden" name="field_search_view[${fieldNumId}]" id="field_search_view_${fld.id}" value="${fld.display && fld.display.leadPreviews ? '1' : '0'}">
                                    <input type="hidden" name="field_email_view[${fieldNumId}]" id="field_email_view_${fld.id}" value="${fld.display && fld.display.includeInEmails ? '1' : '0'}">
                                    <input type="hidden" name="field_grid_view[${fieldNumId}]" id="field_grid_view_${fld.id}" value="${fld.display && fld.display.tableView ? '1' : '0'}">

                                    ${supportsDisplayGrid ? `
                                        <div class="display-toggles-grid">
                                            <!-- 1. Input View -->
                                            <div class="display-toggle-item">
                                                <span class="display-toggle-title">Input View</span>
                                                <div class="field-toggle-switch ${fld.display && fld.display.inputView ? 'on' : ''}" data-display-key="inputView" onclick="toggleDisplaySetting('${fld.id}', 'inputView')">
                                                    <div class="field-toggle-knob"></div>
                                                    <div class="field-toggle-text">${fld.display && fld.display.inputView ? 'ON' : 'OFF'}</div>
                                                </div>
                                                <div class="display-alt-wrap">
                                                    <input type="text" class="display-alt-input" name="input_view_label[${fieldNumId}]" placeholder="Alt. Field Label" value="${escapeHtml(fld.display ? fld.display.altInput || '' : '')}" oninput="updateDisplayAltField('${fld.id}', 'altInput', this.value)">
                                                    <i class="fa-solid fa-pencil display-alt-pencil"></i>
                                                </div>
                                            </div>

                                            <!-- 2. Display View -->
                                            <div class="display-toggle-item">
                                                <span class="display-toggle-title">Display View</span>
                                                <div class="field-toggle-switch ${fld.display && fld.display.displayView ? 'on' : ''}" data-display-key="displayView" onclick="toggleDisplaySetting('${fld.id}', 'displayView')">
                                                    <div class="field-toggle-knob"></div>
                                                    <div class="field-toggle-text">${fld.display && fld.display.displayView ? 'ON' : 'OFF'}</div>
                                                </div>
                                                <div class="display-alt-wrap">
                                                    <input type="text" class="display-alt-input" name="display_view_label[${fieldNumId}]" placeholder="Alt. Field Label" value="${escapeHtml(fld.display ? fld.display.altDisplay || '' : '')}" oninput="updateDisplayAltField('${fld.id}', 'altDisplay', this.value)">
                                                    <i class="fa-solid fa-pencil display-alt-pencil"></i>
                                                </div>
                                            </div>

                                            <!-- 3. Lead Previews -->
                                            <div class="display-toggle-item">
                                                <span class="display-toggle-title">Lead Previews</span>
                                                <div class="field-toggle-switch ${fld.display && fld.display.leadPreviews ? 'on' : ''}" data-display-key="leadPreviews" onclick="toggleDisplaySetting('${fld.id}', 'leadPreviews')">
                                                    <div class="field-toggle-knob"></div>
                                                    <div class="field-toggle-text">${fld.display && fld.display.leadPreviews ? 'ON' : 'OFF'}</div>
                                                </div>
                                            </div>

                                            <!-- 4. Include In Emails -->
                                            <div class="display-toggle-item">
                                                <span class="display-toggle-title">Include In Emails</span>
                                                <div class="field-toggle-switch ${fld.display && fld.display.includeInEmails ? 'on' : ''}" data-display-key="includeInEmails" onclick="toggleDisplaySetting('${fld.id}', 'includeInEmails')">
                                                    <div class="field-toggle-knob"></div>
                                                    <div class="field-toggle-text">${fld.display && fld.display.includeInEmails ? 'ON' : 'OFF'}</div>
                                                </div>
                                                <div class="display-alt-wrap">
                                                    <input type="text" class="display-alt-input" name="email_view_label[${fieldNumId}]" placeholder="Alt. Field Label" value="${escapeHtml(fld.display ? fld.display.altEmail || '' : '')}" oninput="updateDisplayAltField('${fld.id}', 'altEmail', this.value)">
                                                    <i class="fa-solid fa-pencil display-alt-pencil"></i>
                                                </div>
                                            </div>

                                            <!-- 5. Table View -->
                                            <div class="display-toggle-item">
                                                <span class="display-toggle-title">Table View</span>
                                                <div class="field-toggle-switch ${fld.display && fld.display.tableView ? 'on' : ''}" data-display-key="tableView" onclick="toggleDisplaySetting('${fld.id}', 'tableView')">
                                                    <div class="field-toggle-knob"></div>
                                                    <div class="field-toggle-text">${fld.display && fld.display.tableView ? 'ON' : 'OFF'}</div>
                                                </div>
                                                <div class="display-alt-wrap">
                                                    <input type="text" class="display-alt-input" name="grid_view_label[${fieldNumId}]" placeholder="Alt. Field Label" value="${escapeHtml(fld.display ? fld.display.altTable || '' : '')}" oninput="updateDisplayAltField('${fld.id}', 'altTable', this.value)">
                                                    <i class="fa-solid fa-pencil display-alt-pencil"></i>
                                                </div>
                                            </div>
                                        </div>
                                    ` : `
                                        <input type="hidden" name="input_view_label[${fieldNumId}]" value="${escapeHtml(fld.display ? fld.display.altInput || '' : '')}">
                                        <input type="hidden" name="display_view_label[${fieldNumId}]" value="${escapeHtml(fld.display ? fld.display.altDisplay || '' : '')}">
                                        <input type="hidden" name="email_view_label[${fieldNumId}]" value="${escapeHtml(fld.display ? fld.display.altEmail || '' : '')}">
                                        <input type="hidden" name="grid_view_label[${fieldNumId}]" value="${escapeHtml(fld.display ? fld.display.altTable || '' : '')}">
                                    `}

                                    <!-- Admin Only Checkbox -->
                                    <label class="display-admin-only-row">
                                        <input type="checkbox" name="field_input_view_admin_only[${fieldNumId}]" value="1" ${fld.display && fld.display.adminOnly ? 'checked' : ''} onchange="toggleDisplaySetting('${fld.id}', 'adminOnly', this.checked)">
                                        <span>Admin Only</span>
                                        <i class="fa-solid fa-circle-question" style="color: #64748b; font-size: 11px;" title="Visible only to administrators"></i>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        // Backwards compatibility alias
        function renderForm22Builder() {
            renderActiveFormBuilder();
        }

        // Helper to format clean labels from template tags
        function getCleanLabel(label, fallback) {
            if (!label) return fallback || '';
            const raw = String(label).trim();
            const lower = raw.toLowerCase();

            // Never display the literal placeholder "Alt. Field Label"
            if (lower === 'alt. field label' || lower === 'alt. field') {
                return fallback || '';
            }

            // Direct Form 28 mappings matching screenshots 1 - 3
            if ((activeFormId === 20 || activeFormId === 28) && (lower === '%%%listing_top_category%%%' || lower === '%%listing_top_category%%' || lower.includes('listing_top_category'))) return 'Best Describes You';
            if (lower === '%%%member_listing_share_details%%%' || lower === '%%member_listing_share_details%%' || lower.includes('share_details')) return 'Share More Details';
            if (lower === '%%%member_listing_personal_quote%%%' || lower === '%%member_listing_personal_quote%%' || lower.includes('personal_quote')) return 'Personal Quote/motto:';
            if (lower === '%%%member_details_year_established%%%' || lower === '%%member_details_year_established%%' || lower.includes('year_establish')) return 'Year Established';
            if (lower === '%%%member_listing_hours_of_operation%%%' || lower === '%%member_listing_hours_of_operation%%' || lower.includes('hours_of_opera')) return 'Hours of Operation';
            if (lower === '%%%member_listing_accepted_payment%%%' || lower === '%%member_listing_accepted_payment%%' || lower.includes('accepted_pay')) return 'Accepted Forms of Payments';
            if (lower === '%%%member_listing_credentials%%%' || lower === '%%member_listing_credentials%%' || lower.includes('credentials')) return 'Credentials';
            if (lower === '%%%member_listing_honors%%%' || lower === '%%member_listing_honors%%' || lower.includes('honors')) return 'Honors & Awards';

            // Direct Form 27 mappings matching screenshot
            if (lower === '%%%write_about_you%%%' || lower === '%%write_about_you%%' || lower.includes('write_about_you')) return 'Write about you and your company';
            if (lower === '%%%listing_about_tooltip%%%' || lower === '%%listing_about_tooltip%%' || lower.includes('listing_about_tooltip') || lower.includes('about_tooltip')) return 'Include additional details about your specialties';

            // Direct Form 26 mappings matching screenshots 1 - 5
            if (lower === '%%%form_enter_contact_info%%%' || lower.includes('enter_contact_info')) return 'Enter Contact Information Below';
            if (lower === '%%%contact_details%%%' || lower === 'contact details') return 'Contact Details';
            if (lower === '%%%form_contact_fill_fields%%%' || lower.includes('contact_fill_fields')) return 'To activate your listing, please fill in all of the required fields below.';
            if (lower === '%%%listing_type_label%%%' || lower.includes('listing_type_label')) return 'Type of Listing';
            if (lower === '%%%listing_top_category%%%' || lower.includes('listing_top_category')) return 'Top Category';
            if (lower === '%%%listing_first_name%%%' || lower.includes('listing_first_name')) return 'First Name';
            if (lower === '%%%listing_last_name%%%' || lower.includes('listing_last_name')) return 'Last Name';
            if (lower === '%%%contact_email_sent_to%%%' || lower.includes('contact_email_sent_to')) return 'Email Address';
            if (lower === '%%%listing_phone_number%%%' || lower.includes('listing_phone_number')) return 'Phone Number';
            if (lower === '%%%listing_company_name%%%' || lower.includes('listing_company_name')) return 'Company Name';
            if (lower === '%%%listing_your_position%%%' || lower.includes('listing_your_position')) return 'Your Position';
            if (lower === '%%%member_short_description%%%' || lower.includes('member_short_description')) return 'Short Description';
            if (lower === '%%%contact_where_are_you_located%%%' || lower.includes('where_are_you_located')) return 'Where Are You Located?';
            if (lower === '%%%contact_address_line_1%%%' || lower.includes('address_line_1')) return 'Address';
            if (lower === '%%%contact_address_line_2%%%' || lower.includes('address_line_2')) return 'Address Line 2';
            if (lower === '%%%cc_city%%%' || lower.includes('cc_city')) return 'City';
            if (lower === '%%%cc_state%%%' || lower.includes('cc_state')) return 'State';
            if (lower === '%%%cc_country%%%' || lower.includes('cc_country')) return 'Country';
            if (lower === '%zipcode%' || lower === '%%%zipcode%%%' || lower.includes('zipcode')) return 'Postal Code';
            if (lower === '%%%contact_website_links%%%' || lower.includes('website_links')) return 'Enter Website Links';
            if (lower === '%%%contact_links_requirement%%%' || lower.includes('links_requirement')) return 'Links must include http:// or https://';
            if (lower === '%%%contact_save_continue%%%' || lower.includes('save_continue')) return 'Save & Continue';

            // Direct widget mappings matching screenshots
            if (lower.includes('photo upload') || lower.includes('single photo') || lower.includes('image upload')) return 'Feature Image';
            if (lower.includes('categories select') || lower.includes('category select') || lower.includes('post_categories')) return 'Select Category';
            if (lower.includes('time') || lower.includes('start time')) return 'Select Start Time';
            if (lower.includes('recurring')) return 'Does this repeat?';
            if (lower.includes('end time') || lower.includes('post cost') || lower.includes('post_c')) return 'Select End Time';
            if (lower.includes('start date')) return 'Start Date';
            if (lower.includes('end date')) return 'End Date';
            if (lower.includes('location suggest') || lower.includes('google location')) return 'Location Details';

            // Common Brilliant Directories placeholder tags
            if (lower === '%%%form_enter_details%%%' || lower === 'form enter details') return 'Enter Details Below';
            if (lower === '%%%form_publish%%%' || lower === 'form publish') return 'Publish?';
            if (lower === '%%%form_title%%%' || lower === 'form title') return 'Title';
            if (lower === '%%%property_search_status%%%' || lower.includes('search_status') || lower.includes('property status')) return 'Status';
            if (lower === '%%%form_property_location%%%' || lower.includes('property_location') || lower.includes('property location')) return 'Property Location';
            if (lower === '%%%form_property_details%%%' || lower.includes('property_details') || lower.includes('property details')) return 'Property Details';
            if (lower === '%%%price_label%%%' || lower.includes('price_label') || lower === 'price') return 'Price';
            if (lower === '%%%property_search_type%%%' || lower.includes('property_search_type') || lower.includes('property type')) return 'Type of Property';
            if (lower === '%%%property_search_bedrooms%%%' || lower.includes('bedrooms') || lower.includes('beds')) return 'Beds:';
            if (lower === '%%%property_search_bathrooms%%%' || lower.includes('bathrooms') || lower.includes('baths')) return 'Baths:';
            if (lower === '%%%property_search_sq_ft%%%' || lower.includes('sq_ft') || lower.includes('sqft')) return 'Sqft:';
            if (lower === '%%%property_search_year_built%%%' || lower.includes('year_built') || lower.includes('year built')) return 'Year Built';
            if (lower === '%%%form_cost_to_attend%%%' || lower === 'form cost to attend') return 'Cost to Attend';
            if (lower === '%%%form_external_link%%%' || lower === 'form external link') return 'External Web Link';
            if (lower === '%%%form_location_details%%%' || lower === 'form location details') return 'Location Details';
            if (lower === '%%%form_venue_name%%%' || lower === 'form venue name') return 'Venue Name';
            if (lower === '%%%form_complete_address%%%' || lower === 'form complete address') return 'Complete Address';
            if (lower === '%%%form_smart_tags%%%' || lower === 'form smart tags') return 'Enter Smart Tags';
            if (lower === '%%%form_enter_description%%%' || lower === 'form enter description') return 'Enter a Description';
            if (lower === '%%%save_changes_label%%%' || lower === 'save changes label') return 'Save Changes';
            if (lower.includes('enter_email') || lower.includes('enter email')) return 'Enter Email';
            if (lower.includes('confirm_email') || lower.includes('confirm email')) return 'Confirm Email';
            if (lower.includes('create_pw') || lower.includes('create password')) return 'Create Password';
            if (lower.includes('confirm_pw') || lower.includes('confirm password')) return 'Confirm Password';
            if (lower.includes('select_payment') || lower.includes('select a payment')) return 'Select a Payment Option';
            if (lower.includes('billing_information') || lower.includes('billing info')) return 'Enter Billing Information';
            if (lower.includes('email and create password')) return 'Enter Email and Create Password';
            if (lower.includes('create_profile') || lower.includes('create my profile')) return 'Create My Profile';

            if (lower.includes('name label')) return 'Name';
            if (lower.includes('email label')) return 'Email';
            if (lower.includes('email with subject')) return 'Subject:';
            if (lower.includes('enter message lab')) return 'Enter A Message';
            if (lower.includes('phone number') || lower.includes('phone label')) return 'Phone Number';
            if (lower.includes('lead location label')) return 'Location';
            if (lower.includes('top category')) return 'Select Top Category';
            if (lower.includes('sub category2')) return 'Additional Options';
            if (lower.includes('sub category')) return 'Select Sub Category';
            if (lower.includes('message label')) return 'Message';

            // If it is a widget shortcode, return fallback if available, never raw [widget=...]
            if (raw.startsWith('[') && raw.endsWith(']')) {
                return fallback || '';
            }

            // Clean template tags like %%%form_xyz%%% or %%form_xyz%%
            let clean = raw.replace(/%%%/g, '').replace(/%%/g, '').replace(/%/g, '').replace(/_/g, ' ').trim();
            clean = clean.replace(/^form\s+/i, '').trim();

            if (!clean && fallback) return fallback;
            return clean ? clean.split(' ').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ') : (fallback || '');
        }

        // Helper to determine effective field label based on view context (input or display)
        function getEffectiveFieldLabel(fld, context) {
            context = context || 'input';
            if (!fld) return '';
            let alt = '';
            if (fld.display) {
                if (context === 'input' && fld.display.altInput) {
                    alt = String(fld.display.altInput).trim();
                } else if (context === 'display' && fld.display.altDisplay) {
                    alt = String(fld.display.altDisplay).trim();
                }
            }
            if (alt && alt.toLowerCase() !== 'alt. field label' && alt.toLowerCase() !== 'alt. field') {
                return getCleanLabel(alt, fld.label || '');
            }
            return getCleanLabel(fld.label, '');
        }

        function getCleanPlaceholder(placeholder, label) {
            if (placeholder && !placeholder.includes('%%%') && !placeholder.includes('widget=')) return placeholder;
            const cl = getCleanLabel(label, '');
            if (cl.includes('widget=') || cl.startsWith('[')) return '';
            return cl;
        }

        function updateEditorCharCount(el) {
            const count = (el.innerText || '').length;
            const counter = document.getElementById('froalaCharCount');
            if (counter) counter.textContent = `Characters: ${count}`;
        }
        window.updateEditorCharCount = updateEditorCharCount;

        function previewFroalaInsertLocalImg(input, edId) {
            const file = input && input.files && input.files[0];
            if (!file) return;
            const ed = document.getElementById(edId);
            if (!ed) return;
            const reader = new FileReader();
            reader.onload = function(e) {
                ed.focus();
                document.execCommand('insertHTML', false, `<img src="${e.target.result}" alt="Preview Image" style="max-width:100%;height:auto;border-radius:4px;margin:6px 0;">`);
            };
            reader.readAsDataURL(file);
            input.value = '';
        }
        window.previewFroalaInsertLocalImg = previewFroalaInsertLocalImg;

        function previewFroalaInsertPreMade(edId, kind) {
            const ed = document.getElementById(edId);
            if (!ed) return;
            const blocks = {
                callout: '<div style="background:#eff6ff;border-left:4px solid #2563eb;padding:12px 14px;border-radius:4px;margin:10px 0;"><strong>Callout Heading</strong><p style="margin:4px 0 0;">Add your highlighted message here.</p></div><p></p>',
                twocol: '<div style="display:flex;gap:12px;margin:10px 0;"><div style="flex:1;background:#f8fafc;border:1px solid #e2e8f0;padding:10px;border-radius:4px;">Column 1 content</div><div style="flex:1;background:#f8fafc;border:1px solid #e2e8f0;padding:10px;border-radius:4px;">Column 2 content</div></div><p></p>',
                card: '<div style="border:1px solid #cbd5e1;border-radius:6px;padding:14px;background:#fff;margin:10px 0;"><h4 style="margin:0 0 6px;">Feature Title</h4><p style="margin:0;color:#475569;">Describe your feature or service here.</p></div><p></p>',
                quote: '<blockquote style="border-left:3px solid #94a3b8;padding:8px 14px;margin:10px 0;color:#475569;font-style:italic;">"Add a customer testimonial or quote here."</blockquote><p></p>'
            };
            ed.focus();
            document.execCommand('insertHTML', false, blocks[kind] || blocks.callout);
            const menu = document.getElementById(edId + '_premade');
            if (menu) menu.style.display = 'none';
        }
        window.previewFroalaInsertPreMade = previewFroalaInsertPreMade;

        function validatePreviewUrlInput(el) {
            const err = el.parentNode ? el.parentNode.querySelector('.preview-url-error') : null;
            if (!err) return;
            const val = (el.value || '').trim();
            if (!val) { err.style.display = 'none'; el.style.borderColor = ''; return; }
            const isValid = /^https?:\/\/.+/i.test(val);
            err.style.display = isValid ? 'none' : 'block';
            el.style.borderColor = isValid ? '' : '#ef4444';
        }
        window.validatePreviewUrlInput = validatePreviewUrlInput;

        function validatePreviewEmailInput(el) {
            const err = el.parentNode ? el.parentNode.querySelector('.preview-email-error') : null;
            if (!err) return;
            const val = (el.value || '').trim();
            if (!val) { err.style.display = 'none'; el.style.borderColor = ''; return; }
            const isValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val);
            err.style.display = isValid ? 'none' : 'block';
            el.style.borderColor = isValid ? '' : '#ef4444';
        }
        window.validatePreviewEmailInput = validatePreviewEmailInput;

        function renderGenericFieldInput(fld, cleanPlaceholder, cleanLabel) {
            const t = String(fld.type || '').trim().toLowerCase();
            if (t === 'custom html' || t === 'custom' || (fld.label && fld.label.startsWith('[widget='))) {
                if (fld.label && !fld.label.startsWith('[widget=') && fld.label.includes('<')) {
                    return `<div class="preview-custom-html">${fld.label}</div>`;
                }
                return '';
            }
            if (t === 'section title' || t === 'html' || t === 'submit form button' || t === 'button' || t === 'help alert box' || t === 'tip') {
                return '';
            }
            // Honeypot Field & Hidden Field: zero visible space in preview
            if (t === 'security - honeypot field' || t === 'honeypot' || t === 'hidden field' || t === 'hidden' || fld.variable === 'bd_hpc') {
                return '';
            }

            const varName = escapeHtml(fld.variable || '');
            const defVal = fld.defaultValue !== undefined && fld.defaultValue !== null ? String(fld.defaultValue) : '';

            // 3. Security - Google reCaptcha
            if (t === 'security - google recaptcha' || t === 'recaptcha') {
                return `
                    <div class="preview-recaptcha-widget" style="display:inline-flex;align-items:center;justify-content:space-between;min-width:280px;background:#f9fafb;border:1px solid #d1d5db;border-radius:4px;padding:10px 14px;box-shadow:0 1px 2px rgba(0,0,0,0.04);">
                        <label style="display:flex;align-items:center;gap:10px;margin:0;cursor:pointer;">
                            <input type="checkbox" style="width:22px;height:22px;accent-color:#2563eb;cursor:pointer;">
                            <span style="font-size:13px;font-weight:500;color:#1e293b;">I'm not a robot</span>
                        </label>
                        <div style="display:flex;flex-direction:column;align-items:center;margin-left:24px;">
                            <svg viewBox="0 0 32 32" width="26" height="26"><path d="M16 2.5a13.5 13.5 0 0 0-9.546 23.046l2.122-2.122A10.5 10.5 0 1 1 26.5 16h-4l5.5 6.5 5.5-6.5h-4A13.5 13.5 0 0 0 16 2.5z" fill="#4285f4"/><path d="M16 8.5a7.5 7.5 0 1 0 7.5 7.5h-3a4.5 4.5 0 1 1-4.5-4.5v3l4.5-4.5-4.5-4.5v3z" fill="#34a853"/></svg>
                            <span style="font-size:8.5px;color:#64748b;font-weight:600;margin-top:2px;">reCAPTCHA</span>
                            <div style="font-size:7px;color:#94a3b8;">Privacy - Terms</div>
                        </div>
                    </div>
                `;
            }

            // 2. Years
            if (t === 'years') {
                let currentYr = new Date().getFullYear();
                let yrOpts = '<option value="">Select from list</option>';
                for (let y = currentYr; y >= 1950; y--) {
                    yrOpts += `<option value="${y}" ${defVal == y ? 'selected' : ''}>${y}</option>`;
                }
                return `<select class="preview-field-select" name="${varName}">${yrOpts}</select>`;
            }

            // 4. Price Field
            if (t === 'price field' || t === 'pricebox' || t === 'price') {
                return `
                    <div class="preview-price-wrap" style="display:flex;align-items:stretch;border:1px solid #cbd5e1;border-radius:4px;overflow:hidden;background:#fff;height:38px;">
                        <span style="background:#f1f5f9;color:#475569;font-weight:700;font-size:14px;padding:0 12px;display:inline-flex;align-items:center;border-right:1px solid #cbd5e1;user-select:none;">₹</span>
                        <input type="number" step="any" class="preview-field-input" name="${varName}" placeholder="${escapeHtml(cleanPlaceholder || 'Enter price')}" value="${escapeHtml(defVal)}" style="border:none;border-radius:0;outline:none;flex:1;padding:0 12px;height:100%;">
                    </div>
                `;
            }

            // 5. Phone Number + Country Code
            if (t === 'phone number + country code' || t === 'countrycodephone') {
                const countryCodes = [
                    { code: '+91', label: 'India (+91)' },
                    { code: '+1', label: 'United States (+1)' },
                    { code: '+44', label: 'United Kingdom (+44)' },
                    { code: '+1-ca', label: 'Canada (+1)' },
                    { code: '+61', label: 'Australia (+61)' },
                    { code: '+971', label: 'United Arab Emirates (+971)' },
                    { code: '+966', label: 'Saudi Arabia (+966)' },
                    { code: '+65', label: 'Singapore (+65)' },
                    { code: '+60', label: 'Malaysia (+60)' },
                    { code: '+49', label: 'Germany (+49)' },
                    { code: '+33', label: 'France (+33)' },
                    { code: '+39', label: 'Italy (+39)' },
                    { code: '+34', label: 'Spain (+34)' },
                    { code: '+81', label: 'Japan (+81)' },
                    { code: '+86', label: 'China (+86)' },
                    { code: '+55', label: 'Brazil (+55)' },
                    { code: '+27', label: 'South Africa (+27)' },
                    { code: '+7', label: 'Russia (+7)' },
                    { code: '+82', label: 'South Korea (+82)' },
                    { code: '+31', label: 'Netherlands (+31)' },
                    { code: '+41', label: 'Switzerland (+41)' },
                    { code: '+46', label: 'Sweden (+46)' },
                    { code: '+47', label: 'Norway (+47)' },
                    { code: '+45', label: 'Denmark (+45)' },
                    { code: '+353', label: 'Ireland (+353)' },
                    { code: '+64', label: 'New Zealand (+64)' },
                    { code: '+63', label: 'Philippines (+63)' },
                    { code: '+62', label: 'Indonesia (+62)' },
                    { code: '+66', label: 'Thailand (+66)' },
                    { code: '+92', label: 'Pakistan (+92)' }
                ];
                return `
                    <div style="display:flex;gap:8px;align-items:center;">
                        <select class="preview-field-select" name="${varName}_country_code" style="width:145px;flex:none;height:38px;">
                            ${countryCodes.map(c => `<option value="${c.code}" ${c.code === '+91' ? 'selected' : ''}>${c.label}</option>`).join('')}
                        </select>
                        <input type="tel" class="preview-field-input" name="${varName}" placeholder="${escapeHtml(cleanPlaceholder || 'Phone Number')}" value="${escapeHtml(defVal)}" style="flex:1;">
                    </div>
                `;
            }

            // 6. Location - State List
            if (t === 'location - state list' || t === 'state') {
                const statePh = cleanPlaceholder || 'Select State';
                let stateOpts = `<option value="">${escapeHtml(statePh)}</option>`;
                if (window.bdStatesList && Array.isArray(window.bdStatesList)) {
                    const defLow = String(defVal).trim().toLowerCase();
                    stateOpts += window.bdStatesList.map(s => {
                        const sCode = String(s.code || s.name || '');
                        const sName = String(s.name || s.code || '');
                        const isSel = defLow !== '' && (defLow === sCode.toLowerCase() || defLow === sName.toLowerCase());
                        return `<option value="${escapeHtml(sCode)}" ${isSel ? 'selected' : ''}>${escapeHtml(sName)}</option>`;
                    }).join('');
                }
                return `<select class="preview-field-select" name="${varName}">${stateOpts}</select>`;
            }

            // 7. Location - Country List
            if (t === 'location - country list' || t === 'country') {
                const countryPh = cleanPlaceholder || 'Select Country';
                let countryOpts = `<option value="">${escapeHtml(countryPh)}</option>`;
                if (window.bdCountriesList && Array.isArray(window.bdCountriesList)) {
                    const defLow = String(defVal).trim().toLowerCase();
                    countryOpts += window.bdCountriesList.map(c => {
                        const cCode = String(c.country_code || c.country_name || '');
                        const cName = String(c.country_name || c.country_code || '');
                        const isSel = defLow !== '' && (defLow === cCode.toLowerCase() || defLow === cName.toLowerCase());
                        return `<option value="${escapeHtml(cCode)}" ${isSel ? 'selected' : ''}>${escapeHtml(cName)}</option>`;
                    }).join('');
                }
                return `<select class="preview-field-select" name="${varName}">${countryOpts}</select>`;
            }

            // 8. Password Field
            if (t === 'password' || t === 'password field') {
                return `<input type="password" class="preview-field-input" name="${varName}" placeholder="${escapeHtml(cleanPlaceholder || 'Enter Password')}" value="" autocomplete="new-password">`;
            }

            // 9, 10, 11. Froala Text Editors (including Image Upload & Pre-Made Elements)
            if (t.includes('froala') || t === 'rich text / html editor') {
                const isAdminMedia = t.includes('admin') || t.includes('media manager');
                const isImageUpload = t.includes('image') || t.includes('upload') || t.includes('premade') || t.includes('pre-made');
                const isPreMade = t.includes('premade') || t.includes('pre-made');
                const edId = 'preview_froala_ed_' + (fld.id || Math.random().toString(36).slice(2, 7));
                return `
                    <div class="preview-froala-editor-box" style="border:1px solid #cbd5e1;border-radius:4px;overflow:hidden;background:#fff;position:relative;">
                        <div class="preview-froala-bar" style="background:#f8fafc;border-bottom:1px solid #e2e8f0;padding:6px 8px;display:flex;flex-wrap:wrap;align-items:center;gap:4px;">
                            <button type="button" onclick="document.execCommand('undo')" style="background:none;border:none;cursor:pointer;padding:4px 6px;font-size:12px;color:#475569;" title="Undo"><i class="fa-solid fa-rotate-left"></i></button>
                            <button type="button" onclick="document.execCommand('redo')" style="background:none;border:none;cursor:pointer;padding:4px 6px;font-size:12px;color:#475569;" title="Redo"><i class="fa-solid fa-rotate-right"></i></button>
                            <span style="width:1px;height:16px;background:#cbd5e1;margin:0 2px;"></span>
                            <button type="button" onclick="document.execCommand('bold')" style="background:none;border:none;cursor:pointer;padding:4px 6px;font-size:12px;color:#475569;font-weight:bold;" title="Bold">B</button>
                            <button type="button" onclick="document.execCommand('italic')" style="background:none;border:none;cursor:pointer;padding:4px 6px;font-size:12px;color:#475569;font-style:italic;" title="Italic">I</button>
                            <button type="button" onclick="document.execCommand('underline')" style="background:none;border:none;cursor:pointer;padding:4px 6px;font-size:12px;color:#475569;text-decoration:underline;" title="Underline">U</button>
                            <span style="width:1px;height:16px;background:#cbd5e1;margin:0 2px;"></span>
                            <button type="button" onclick="document.execCommand('insertUnorderedList')" style="background:none;border:none;cursor:pointer;padding:4px 6px;font-size:12px;color:#475569;" title="List"><i class="fa-solid fa-list-ul"></i></button>
                            <button type="button" onclick="document.execCommand('insertOrderedList')" style="background:none;border:none;cursor:pointer;padding:4px 6px;font-size:12px;color:#475569;" title="Numbered"><i class="fa-solid fa-list-ol"></i></button>
                            ${isImageUpload ? `<button type="button" onclick="document.getElementById('${edId}_imgfile').click()" style="background:none;border:none;cursor:pointer;padding:4px 6px;font-size:12px;color:#0284c7;font-weight:600;" title="Upload Image"><i class="fa-solid fa-image"></i> Insert Image</button><input type="file" id="${edId}_imgfile" accept="image/*" style="display:none;" onchange="previewFroalaInsertLocalImg(this, '${edId}')">` : ''}
                            ${isPreMade ? `<button type="button" onclick="var m=document.getElementById('${edId}_premade'); m.style.display=(m.style.display==='none'?'block':'none');" style="background:#f1f5f9;border:1px solid #cbd5e1;border-radius:3px;cursor:pointer;padding:3px 8px;font-size:11px;color:#0f172a;font-weight:600;" title="Pre-Made Elements"><i class="fa-solid fa-cubes"></i> Pre-Made Elements</button>` : ''}
                            ${isAdminMedia ? `<button type="button" style="background:#0284c7;color:#fff;border:none;border-radius:3px;cursor:pointer;padding:3px 8px;font-size:11px;font-weight:600;" title="Media Manager"><i class="fa-solid fa-folder-open"></i> Media Manager</button>` : ''}
                        </div>
                        ${isPreMade ? `
                        <div id="${edId}_premade" style="display:none;background:#f8fafc;border-bottom:1px solid #e2e8f0;padding:8px 10px;">
                            <div style="font-size:11px;font-weight:700;color:#475569;margin-bottom:6px;">Insert Pre-Made Element:</div>
                            <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                <button type="button" onclick="previewFroalaInsertPreMade('${edId}', 'callout')" style="background:#fff;border:1px solid #cbd5e1;border-radius:4px;padding:4px 8px;font-size:11px;cursor:pointer;">Callout Box</button>
                                <button type="button" onclick="previewFroalaInsertPreMade('${edId}', 'twocol')" style="background:#fff;border:1px solid #cbd5e1;border-radius:4px;padding:4px 8px;font-size:11px;cursor:pointer;">2-Column Grid</button>
                                <button type="button" onclick="previewFroalaInsertPreMade('${edId}', 'card')" style="background:#fff;border:1px solid #cbd5e1;border-radius:4px;padding:4px 8px;font-size:11px;cursor:pointer;">Feature Card</button>
                                <button type="button" onclick="previewFroalaInsertPreMade('${edId}', 'quote')" style="background:#fff;border:1px solid #cbd5e1;border-radius:4px;padding:4px 8px;font-size:11px;cursor:pointer;">Quote Block</button>
                            </div>
                        </div>` : ''}
                        <div id="${edId}" contenteditable="true" style="min-height:90px;padding:8px 12px;font-size:13px;color:#334155;outline:none;" placeholder="${escapeHtml(cleanPlaceholder || 'Type something...')}">${defVal}</div>
                    </div>
                `;
            }

            // 11b. Standalone Image Upload Field
            if (t === 'image' || t === 'image upload' || t === 'image upload field') {
                return `
                    <div class="preview-image-upload-wrap" style="display:flex;flex-direction:column;gap:6px;">
                        <input type="file" class="preview-field-input" name="${varName}" accept="image/*" style="padding-top:6px;height:auto;">
                        ${defVal ? `<img src="${escapeHtml(defVal)}" alt="Uploaded Image" style="max-width:140px;max-height:90px;border-radius:4px;border:1px solid #cbd5e1;object-fit:cover;">` : ''}
                    </div>
                `;
            }

            // 12. File Upload Field
            if (t === 'file' || t === 'file upload' || t === 'file upload field') {
                return `
                    <div class="preview-file-upload-wrap" style="display:flex;flex-direction:column;gap:4px;">
                        <input type="file" class="preview-field-input" name="${varName}" style="padding-top:6px;height:auto;">
                        ${defVal ? `<div style="font-size:11.5px;color:#0284c7;"><i class="fa-solid fa-file"></i> Existing file: <a href="javascript:void(0)" style="color:#0284c7;text-decoration:underline;">${escapeHtml(defVal)}</a></div>` : ''}
                    </div>
                `;
            }

            // 13. Calendar - Date & Time Picker
            if (t === 'calendar - date & time picker' || t === 'datetimelocal' || t === 'datetime') {
                return `<input type="datetime-local" class="preview-field-input" name="${varName}" value="${escapeHtml(defVal)}">`;
            }

            // 14. Website URL
            if (t === 'website url' || t === 'url') {
                return `
                    <div>
                        <input type="url" class="preview-field-input" name="${varName}" placeholder="${escapeHtml(cleanPlaceholder || 'https://example.com')}" value="${escapeHtml(defVal)}" onblur="validatePreviewUrlInput(this)">
                        <div class="preview-url-error" style="display:none;color:#dc2626;font-size:11px;font-weight:500;margin-top:3px;"><i class="fa-solid fa-circle-exclamation"></i> Please enter a valid URL.</div>
                    </div>
                `;
            }

            // 15. Email Address
            if (t === 'email address' || t === 'email') {
                return `
                    <div>
                        <input type="email" class="preview-field-input" name="${varName}" placeholder="${escapeHtml(cleanPlaceholder || 'name@example.com')}" value="${escapeHtml(defVal)}" onblur="validatePreviewEmailInput(this)">
                        <div class="preview-email-error" style="display:none;color:#dc2626;font-size:11px;font-weight:500;margin-top:3px;"><i class="fa-solid fa-circle-exclamation"></i> Please enter a valid email address.</div>
                    </div>
                `;
            }

            // 16. Yes or No
            if (t === 'yes or no' || t === 'yesno') {
                const radioName = varName || ('preview_yesno_' + fld.id);
                return `
                    <div class="preview-radio-options" style="display:flex;gap:16px;padding:4px 0;">
                        <label class="preview-radio-item" style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><input type="radio" name="${radioName}" value="1" ${(defVal === '1' || defVal === '' || defVal === undefined) ? 'checked' : ''}><span>Yes</span></label>
                        <label class="preview-radio-item" style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><input type="radio" name="${radioName}" value="0" ${defVal === '0' ? 'checked' : ''}><span>No</span></label>
                    </div>
                `;
            }

            // Textarea
            if (t === 'textarea - paragraph' || t === 'textarea') {
                return `<textarea class="preview-field-textarea" name="${varName}" placeholder="${escapeHtml(cleanPlaceholder)}">${escapeHtml(defVal)}</textarea>`;
            }

            // Phone
            if (t === 'phone number' || t === 'phone number field' || t === 'phone') {
                return `<input type="tel" class="preview-field-input" name="${varName}" placeholder="${escapeHtml(cleanPlaceholder)}" value="${escapeHtml(defVal)}">`;
            }

            // Date
            if (t === 'date picker' || t === 'date' || t === 'calendar - date picker') {
                return `<input type="date" class="preview-field-input" name="${varName}" value="${escapeHtml(defVal)}">`;
            }

            // Dropdown List
            if (t === 'dropdown list' || t === 'dropdown select' || t === 'select' || t === 'top category list' || t === 'category') {
                let opts = '';
                if (cleanPlaceholder) {
                    opts += `<option value="">${escapeHtml(cleanPlaceholder)}</option>`;
                }
                if (fld.options && fld.options.length) {
                    opts += fld.options.map(opt => `<option value="${escapeHtml(opt.value)}" ${opt.value === defVal ? 'selected' : ''}>${escapeHtml(opt.label || opt.value)}</option>`).join('');
                } else if (t === 'top category list' || t === 'category') {
                    opts = '<option value="">Select Top Category</option><option value="40">Contractors</option><option value="41">Health & Medical</option><option value="42">Legal Services</option><option value="43">Real Estate</option>';
                } else if (!cleanPlaceholder) {
                    opts = '<option value="">Select an Option</option>';
                }
                return `<select class="preview-field-select" name="${varName}">${opts}</select>`;
            }

            // Checkbox
            if (t === 'checkbox' || t === 'checkboxes') {
                if (fld.options && fld.options.length > 0) {
                    const selectedVals = defVal ? defVal.split(',').map(s => s.trim()) : [];
                    const chks = fld.options.map((opt, oIdx) => {
                        const isChecked = selectedVals.includes(opt.value);
                        return `<label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer;margin-bottom:6px;"><input type="checkbox" name="${varName}[]" value="${escapeHtml(opt.value)}" ${isChecked ? 'checked' : ''} style="accent-color:#0284c7;"><span>${escapeHtml(opt.label || opt.value)}</span></label>`;
                    }).join('');
                    return `<div class="preview-checkbox-group" style="padding:4px 0;">${chks}</div>`;
                }
                const isChecked = defVal === '1' || defVal.toLowerCase() === 'yes';
                return `<label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer;"><input type="checkbox" name="${varName}" value="1" ${isChecked ? 'checked' : ''} style="accent-color:#0284c7;"><span>${escapeHtml(cleanPlaceholder || cleanLabel)}</span></label>`;
            }

            // Radio
            if (t === 'radio' || t === 'radio buttons' || t === 'multiple choice radios') {
                const radioName = varName || ('preview_radio_' + fld.id);
                if (fld.options && fld.options.length > 0) {
                    const rds = fld.options.map((opt, oIdx) => {
                        const isChecked = defVal !== '' ? (defVal === opt.value) : (oIdx === 0);
                        return `<label class="preview-radio-item" style="display:inline-flex;align-items:center;gap:6px;margin-right:14px;font-size:13px;cursor:pointer;"><input type="radio" name="${radioName}" value="${escapeHtml(opt.value)}" ${isChecked ? 'checked' : ''} style="accent-color:#0284c7;"><span>${escapeHtml(opt.label || opt.value)}</span></label>`;
                    }).join('');
                    return `<div class="preview-radio-options" style="display:flex;flex-wrap:wrap;gap:8px;padding:4px 0;">${rds}</div>`;
                }
                return `<div class="preview-radio-options" style="display:flex;flex-wrap:wrap;gap:8px;padding:4px 0;"><label class="preview-radio-item" style="display:inline-flex;align-items:center;gap:6px;margin-right:14px;font-size:13px;cursor:pointer;"><input type="radio" name="${radioName}" value="1" checked style="accent-color:#0284c7;"><span>Option 1</span></label></div>`;
            }

            // Number
            if (t === 'number - integer only' || t === 'number') {
                return `<input type="number" step="1" class="preview-field-input" name="${varName}" placeholder="${escapeHtml(cleanPlaceholder)}" value="${escapeHtml(defVal)}">`;
            }

            // Default Text
            return `<input type="text" class="preview-field-input" name="${varName}" placeholder="${escapeHtml(cleanPlaceholder)}" value="${escapeHtml(defVal)}">`;
        }

        // Render Right Column: Form Preview
        function renderActiveFormPreview() {
            const container = document.getElementById('previewFieldsContainer');
            if (!container) return;

            if (!activeFormFields || !Array.isArray(activeFormFields) || activeFormFields.length === 0) {
                container.innerHTML = '<div style="padding:40px 20px; text-align:center; color:#64748b; font-size:13px;"><i class="fa fa-database" style="margin-bottom:8px; font-size:24px; color:#cbd5e1; display:block;"></i>No preview available yet.</div>';
                return;
            }

            let html = '';

            if (activeFormId === 22) {
                // Form 22: Member - Sign Up - Paid (Exact Pixel-Perfect Re-creation from Screenshots 1 - 5)
                const emailField = activeFormFields.find(f => f.variable === 'email') || {};
                const confirmEmailField = activeFormFields.find(f => f.variable === 'email_confirm') || {};
                const pwField = activeFormFields.find(f => f.variable === 'password') || {};
                const confirmPwField = activeFormFields.find(f => f.variable === 'password_confirm') || {};
                const submitField = activeFormFields.find(f => f.type === 'Submit Form Button' || f.type === 'Button' || f.variable === 'savebutton') || {};

                const emailLabel = getCleanLabel(emailField.label || 'Enter Email', 'Enter Email');
                const confirmEmailLabel = getCleanLabel(confirmEmailField.label || 'Confirm Email', 'Confirm Email');
                const pwLabel = getCleanLabel(pwField.label || 'Create Password', 'Create Password');
                const confirmPwLabel = getCleanLabel(confirmPwField.label || 'Confirm Password', 'Confirm Password');
                const submitBtnLabel = getCleanLabel(submitField.label || 'Create My Profile', 'Create My Profile');

                html = `
                    <div class="signup-paid-preview-wrap" style="padding: 16px 20px; font-family: 'Open Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;">
                        <!-- Section 1: Enter Email and Create Password -->
                        <h3 style="font-size: 15px; font-weight: 700; color: #1e293b; margin: 0 0 16px 0; line-height: 1.3;">Enter Email and Create Password</h3>

                        <!-- Field: Enter Email -->
                        <div class="preview-group" style="margin-bottom: 14px;">
                            <label style="font-weight: 600; font-size: 13px; color: #334155; margin-bottom: 6px; display: block;">
                                ${emailField.required !== false ? '<span style="color: #e11d48; margin-right: 3px; font-weight: 700;">*</span>' : ''}<span>${escapeHtml(emailLabel)}</span>
                            </label>
                            <input type="email" class="preview-field-input" name="email" data-field-id="${emailField.id || 'fld_753'}" placeholder="" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 4px; padding: 8px 12px; font-size: 13px; color: #1e293b; background: #fff; box-sizing: border-box;">
                        </div>

                        <!-- Field: Confirm Email -->
                        <div class="preview-group" style="margin-bottom: 14px;">
                            <label style="font-weight: 600; font-size: 13px; color: #334155; margin-bottom: 6px; display: block;">
                                ${confirmEmailField.required !== false ? '<span style="color: #e11d48; margin-right: 3px; font-weight: 700;">*</span>' : ''}<span>${escapeHtml(confirmEmailLabel)}</span>
                            </label>
                            <input type="email" class="preview-field-input" name="email_confirm" data-field-id="${confirmEmailField.id || 'fld_755'}" placeholder="" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 4px; padding: 8px 12px; font-size: 13px; color: #1e293b; background: #fff; box-sizing: border-box;">
                        </div>

                        <!-- Field: Create Password -->
                        <div class="preview-group" style="margin-bottom: 14px;">
                            <label style="font-weight: 600; font-size: 13px; color: #334155; margin-bottom: 6px; display: block;">
                                ${pwField.required !== false ? '<span style="color: #e11d48; margin-right: 3px; font-weight: 700;">*</span>' : ''}<span>${escapeHtml(pwLabel)}</span>
                            </label>
                            <div style="position: relative;">
                                <input type="password" class="preview-field-input" name="password" data-field-id="${pwField.id || 'fld_758'}" placeholder="" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 4px; padding: 8px 36px 8px 12px; font-size: 13px; color: #1e293b; background: #fff; box-sizing: border-box;">
                                <i class="fa-solid fa-lock" style="position: absolute; right: 12px; top: 12px; color: #1e293b; font-size: 12px; pointer-events: none;"></i>
                            </div>
                        </div>

                        <!-- Field: Confirm Password -->
                        <div class="preview-group" style="margin-bottom: 24px;">
                            <label style="font-weight: 600; font-size: 13px; color: #334155; margin-bottom: 6px; display: block;">
                                ${confirmPwField.required !== false ? '<span style="color: #e11d48; margin-right: 3px; font-weight: 700;">*</span>' : ''}<span>${escapeHtml(confirmPwLabel)}</span>
                            </label>
                            <div style="position: relative;">
                                <input type="password" class="preview-field-input" name="password_confirm" data-field-id="${confirmPwField.id || 'fld_760'}" placeholder="" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 4px; padding: 8px 36px 8px 12px; font-size: 13px; color: #1e293b; background: #fff; box-sizing: border-box;">
                                <i class="fa-solid fa-lock" style="position: absolute; right: 12px; top: 12px; color: #1e293b; font-size: 12px; pointer-events: none;"></i>
                            </div>
                        </div>

                        <!-- Section 2: Select a Payment Option -->
                        <h3 style="font-size: 15px; font-weight: 700; color: #1e293b; margin: 0 0 16px 0; line-height: 1.3;">Select a Payment Option</h3>

                        <!-- Promo Code & Order Summary Cards (Side by side) -->
                        <div style="display: flex; gap: 16px; margin-bottom: 24px; align-items: stretch;">
                            <!-- Left Card: Have a Promo Code? -->
                            <div style="flex: 1; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; padding: 14px 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.03); display: flex; flex-direction: column; justify-content: space-between;">
                                <div style="font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 10px;">Have a Promo Code?</div>
                                <div style="display: flex; gap: 6px;">
                                    <input type="text" placeholder="Enter code here" style="flex: 1; height: 32px; border: 1px solid #cbd5e1; border-radius: 4px; padding: 6px 10px; font-size: 12px; color: #334155; background: #fff; box-sizing: border-box;">
                                    <button type="button" style="background: #5c6e8c; color: #ffffff; border: none; border-radius: 4px; padding: 0 16px; font-size: 12px; font-weight: 600; height: 32px; cursor: pointer; white-space: nowrap;">Apply</button>
                                </div>
                            </div>

                            <!-- Right Card: Order Summary -->
                            <div style="flex: 1; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; padding: 14px 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.03); display: flex; flex-direction: column; justify-content: center;">
                                <div style="font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 10px;">Order Summary</div>
                                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 12.5px; color: #475569; margin-bottom: 8px;">
                                    <span>Subtotal</span>
                                    <span style="font-weight: 600; color: #1e293b;">₹0.00</span>
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 13.5px; font-weight: 700; color: #1e293b;">
                                    <span>Total</span>
                                    <span>₹0.00</span>
                                </div>
                            </div>
                        </div>

                        <!-- Section 3: Enter Billing Information -->
                        <h3 style="font-size: 15px; font-weight: 700; color: #1e293b; margin: 0 0 16px 0; line-height: 1.3;">Enter Billing Information</h3>

                        <!-- Payment Processing Is In TEST MODE Alert Banner -->
                        <div style="background: #e9ecf2; border: 1px solid #cbd5e1; border-radius: 4px; padding: 12px 14px; margin-bottom: 18px; position: relative;">
                            <button type="button" onclick="this.parentElement.style.display='none'" style="position: absolute; right: 10px; top: 8px; background: transparent; border: none; font-size: 15px; color: #64748b; cursor: pointer; line-height: 1;" title="Dismiss">&times;</button>
                            <div style="display: flex; align-items: center; gap: 6px; font-weight: 700; font-size: 12.5px; color: #334155; margin-bottom: 3px;">
                                <i class="fa-regular fa-circle-question" style="font-size: 13px; color: #64748b;"></i>
                                <span>Payment Processing Is In TEST MODE</span>
                            </div>
                            <div style="font-size: 11px; color: #64748b; font-style: italic; margin-bottom: 10px; line-height: 1.3;">
                                After connecting a custom domain, you can add your own payment gateway.
                            </div>
                            <div style="font-size: 11.5px; color: #475569; margin-bottom: 6px;">
                                Use the following test card details:
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 11.5px; color: #334155; flex-wrap: wrap; gap: 8px;">
                                <div style="display: flex; align-items: center; gap: 5px;">
                                    <i class="fa-regular fa-credit-card" style="color: #64748b;"></i>
                                    <span>Card: 4242 4242 4242 4242</span>
                                    <i class="fa-regular fa-copy" onclick="navigator.clipboard.writeText('4242424242424242'); showToast('Copied card number')" style="font-size: 11px; color: #64748b; cursor: pointer; margin-left: 2px;" title="Copy card number"></i>
                                </div>
                                <div style="display: flex; align-items: center; gap: 14px;">
                                    <div style="display: flex; align-items: center; gap: 5px;">
                                        <i class="fa-regular fa-calendar" style="color: #64748b;"></i>
                                        <span>Expiration: 12/35</span>
                                        <i class="fa-regular fa-copy" onclick="navigator.clipboard.writeText('1235'); showToast('Copied expiration')" style="font-size: 11px; color: #64748b; cursor: pointer; margin-left: 2px;" title="Copy expiration"></i>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 5px;">
                                        <i class="fa-solid fa-lock" style="color: #64748b;"></i>
                                        <span>CVC: 123</span>
                                        <i class="fa-regular fa-copy" onclick="navigator.clipboard.writeText('123'); showToast('Copied CVC')" style="font-size: 11px; color: #64748b; cursor: pointer; margin-left: 2px;" title="Copy CVC"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card Number Input Box with AutoFill -->
                        <div style="margin-bottom: 18px;">
                            <div style="display: flex; justify-content: space-between; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                                <span>Card Number</span>
                                <span>Expiration Date / Security Code</span>
                            </div>
                            <div style="display: flex; align-items: center; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff; height: 38px; padding: 2px 8px; box-sizing: border-box;">
                                <div style="display: flex; align-items: center; padding: 0 6px 0 2px;">
                                    <i class="fa-solid fa-credit-card" style="font-size: 16px; color: #f59e0b;"></i>
                                </div>
                                <input type="text" placeholder="Card number" style="flex: 1; border: none; outline: none; font-size: 13px; color: #334155; background: transparent; padding: 0 8px;">
                                <button type="button" onclick="showToast('Test card autofilled')" style="background: #00a65a; color: #ffffff; border: none; border-radius: 14px; padding: 3px 12px; font-size: 11.5px; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 4px; white-space: nowrap;">
                                    <span>AutoFill</span> <i class="fa-solid fa-circle-chevron-right" style="font-size: 11px;"></i>
                                </button>
                            </div>
                        </div>

                        <!-- GDPR / Terms Consent Card -->
                        <div class="preview-gdpr-card" style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 4px; padding: 14px 16px; margin-bottom: 20px; display: flex; flex-direction: column; gap: 10px;">
                            <label style="display: flex; align-items: flex-start; gap: 8px; font-size: 11px; line-height: 1.4; color: #334155; cursor: pointer; margin: 0;">
                                <input type="checkbox" style="margin-top: 2px;">
                                <span>* By creating an account, you agree to our <a href="javascript:void(0)" style="color: #2563eb; text-decoration: none;">terms & conditions</a></span>
                            </label>
                            <label style="display: flex; align-items: flex-start; gap: 8px; font-size: 11px; line-height: 1.4; color: #334155; cursor: pointer; margin: 0;">
                                <input type="checkbox" style="margin-top: 2px;">
                                <span>* I understand that personal information I enter on this website will be stored and used to contact me in the future. I can change or remove this information at any time.</span>
                            </label>
                            <label style="display: flex; align-items: flex-start; gap: 8px; font-size: 11px; line-height: 1.4; color: #334155; cursor: pointer; margin: 0;">
                                <input type="checkbox" style="margin-top: 2px;">
                                <span>* I understand that if I make any purchases on this website, billing information will be securely stored with a 3rd party payment processor. I can change or remove this information at any time.</span>
                            </label>
                        </div>

                        <!-- Submit Button: Create My Profile -->
                        <button type="button" class="btn-signup-preview-submit" onclick="saveActiveFormChanges()" style="width: 100%; background: #5c6e8c; color: #ffffff; border: none; border-radius: 4px; padding: 12px 16px; font-size: 14px; font-weight: 600; cursor: pointer; text-align: center; box-shadow: 0 1px 2px rgba(0,0,0,0.05); transition: background 0.15s ease;">
                            ${escapeHtml(submitBtnLabel)}
                        </button>
                    </div>
                `;
                container.innerHTML = html;
                return;
            }

            if (activeFormId === 13 || activeFormId === 16) {
                // Form 13 / 16: Member - Sign Up - Free (Exact Pixel-Perfect Match to Reference Screenshots 1 - 4)
                let nameField = activeFormFields.find(f => f.variable === 'first_name') || {};
                let phoneField = activeFormFields.find(f => f.variable === 'phone_number') || {};
                let emailField = activeFormFields.find(f => f.variable === 'email') || {};
                let cityField = activeFormFields.find(f => f.variable === 'city') || {};
                let pwField = activeFormFields.find(f => f.variable === 'password') || {};
                let confirmPwField = activeFormFields.find(f => f.variable === 'password_confirm' || (f.type && f.type.toLowerCase().includes('password') && f !== pwField)) || {};
                let submitField = activeFormFields.find(f => f.type === 'Submit Form Button' || f.type === 'Button' || f.variable === 'savebutton') || {};

                let cityOptionsHtml = '';
                if (cityField.options && Array.isArray(cityField.options) && cityField.options.length > 0) {
                    cityOptionsHtml = cityField.options.map((opt, i) => `<option value="${escapeHtml(opt.value || opt.label)}" ${i === 0 ? 'selected' : ''}>${escapeHtml(opt.label || opt.value)}</option>`).join('');
                } else {
                    cityOptionsHtml = `
                        <option selected>Bangalore(Karnataka)</option>
                        <option>Chennai(Tamil Nadu)</option>
                        <option>Hyderabad(Telangana)</option>
                        <option>Karur(Tamil Nadu)</option>
                    `;
                }

                html = `
                    <div class="signup-free-preview-wrap" style="padding: 16px 20px; font-family: 'Open Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;">
                        <!-- Field 1: Your Full Name -->
                        <div class="preview-group" style="margin-bottom: 14px;">
                            <label style="font-weight: 600; font-size: 13px; color: #1e293b; margin-bottom: 6px; display: block;">
                                ${nameField.required !== false ? '<span style="color: #dc2626; font-weight: bold; margin-right: 3px;">*</span>' : ''}Your Full Name
                            </label>
                            <input type="text" class="preview-field-input" placeholder="${escapeHtml(nameField.placeholder || 'eg.lavanya')}" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 4px; padding: 0 12px; font-size: 13px; color: #334155; background: #fff; box-sizing: border-box;">
                        </div>

                        <!-- Field 2: Mobile Number -->
                        <div class="preview-group" style="margin-bottom: 14px;">
                            <label style="font-weight: 600; font-size: 13px; color: #1e293b; margin-bottom: 6px; display: block;">
                                ${phoneField.required !== false ? '<span style="color: #dc2626; font-weight: bold; margin-right: 3px;">*</span>' : ''}Mobile Number
                            </label>
                            <input type="text" class="preview-field-input" placeholder="${escapeHtml(phoneField.placeholder || '9876543256')}" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 4px; padding: 0 12px; font-size: 13px; color: #334155; background: #fff; box-sizing: border-box;">
                        </div>

                        <!-- Field 3: Email (with * on top line as in screenshots 1-4) -->
                        <div class="preview-group" style="margin-bottom: 14px;">
                            <div style="color: #dc2626; font-weight: bold; line-height: 1; margin-bottom: 2px;">*</div>
                            <label style="font-weight: 600; font-size: 13px; color: #1e293b; margin-bottom: 6px; display: block;">Email</label>
                            <input type="email" class="preview-field-input" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 4px; padding: 0 12px; font-size: 13px; color: #334155; background: #fff; box-sizing: border-box;">
                        </div>

                        <!-- Field 4: City & Delivery Location -->
                        <div class="preview-group" style="margin-bottom: 14px;">
                            <label style="font-weight: 600; font-size: 13px; color: #1e293b; margin-bottom: 6px; display: block;">
                                ${cityField.required !== false ? '<span style="color: #dc2626; font-weight: bold; margin-right: 3px;">*</span>' : ''}City & Delivery Location
                            </label>
                            <select class="preview-field-select" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 4px; padding: 0 12px; font-size: 13px; color: #334155; background: #fff; box-sizing: border-box;">
                                ${cityOptionsHtml}
                            </select>
                        </div>

                            <input type="email" class="preview-field-input" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 4px; padding: 0 12px; font-size: 13px; color: #334155; background: #fff; box-sizing: border-box;">
                        </div>

                        <!-- Field 4: City & Delivery Location -->
                        <div class="preview-group" style="margin-bottom: 14px;">
                            <label style="font-weight: 600; font-size: 13px; color: #1e293b; margin-bottom: 6px; display: block;">
                                ${cityField.required !== false ? '<span style="color: #dc2626; font-weight: bold; margin-right: 3px;">*</span>' : ''}City & Delivery Location
                            </label>
                            <select class="preview-field-select" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 4px; padding: 0 12px; font-size: 13px; color: #334155; background: #fff; box-sizing: border-box;">
                                ${cityOptionsHtml}
                            </select>
                        </div>

                        <!-- Field 5: Create Password -->
                        <div class="preview-group" style="margin-bottom: 14px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                                <label style="font-weight: 600; font-size: 13px; color: #1e293b; margin: 0;">
                                    ${pwField.required !== false ? '<span style="color: #dc2626; font-weight: bold; margin-right: 3px;">*</span>' : ''}Create Password
                                </label>
                                <i class="fa-solid fa-lock" style="font-size: 11px; color: #0f172a;"></i>
                            </div>
                            <input type="password" class="preview-field-input" placeholder="${escapeHtml(pwField.placeholder || 'Min 6 characters')}" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 4px; padding: 0 12px; font-size: 13px; color: #334155; background: #fff; box-sizing: border-box;">
                        </div>

                        <!-- Field 6: Confirm Password -->
                        <div class="preview-group" style="margin-bottom: 18px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                                <label style="font-weight: 600; font-size: 13px; color: #1e293b; margin: 0;">Confirm Password</label>
                                <i class="fa-solid fa-lock" style="font-size: 11px; color: #0f172a;"></i>
                            </div>
                            <input type="password" class="preview-field-input" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 4px; padding: 0 12px; font-size: 13px; color: #334155; background: #fff; box-sizing: border-box;">
                        </div>

                        <!-- GDPR / Terms Consent Card (Screenshots 2 - 4) -->
                        <div class="preview-gdpr-card" style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 4px; padding: 14px 16px; margin-bottom: 20px; display: flex; flex-direction: column; gap: 10px;">
                            <label style="display: flex; align-items: flex-start; gap: 8px; font-size: 11px; line-height: 1.4; color: #334155; cursor: pointer; margin: 0;">
                                <input type="checkbox" style="margin-top: 2px;">
                                <span>* By creating an account, you agree to our <a href="javascript:void(0)" style="color: #2563eb; text-decoration: none;">terms & conditions</a></span>
                            </label>
                            <label style="display: flex; align-items: flex-start; gap: 8px; font-size: 11px; line-height: 1.4; color: #334155; cursor: pointer; margin: 0;">
                                <input type="checkbox" style="margin-top: 2px;">
                                <span>* I understand that personal information I enter on this website will be stored and used to contact me in the future. I can change or remove this information at any time.</span>
                            </label>
                            <label style="display: flex; align-items: flex-start; gap: 8px; font-size: 11px; line-height: 1.4; color: #334155; cursor: pointer; margin: 0;">
                                <input type="checkbox" style="margin-top: 2px;">
                                <span>* I understand that if I make any purchases on this website, billing information will be securely stored with a 3rd party payment processor. I can change or remove this information at any time.</span>
                            </label>
                        </div>

                        <!-- Submit Button: Create My Profile (Screenshots 2 - 4) -->
                        <button type="button" class="btn-signup-preview-submit" onclick="saveActiveFormChanges()" style="width: 100%; background: #5c6e8c; color: #ffffff; border: none; border-radius: 4px; padding: 12px 16px; font-size: 14px; font-weight: 600; cursor: pointer; text-align: center; box-shadow: 0 1px 2px rgba(0,0,0,0.05); transition: background 0.15s ease;">
                            Create My Profile
                        </button>
                    </div>
                `;
                container.innerHTML = html;
                return;
            }

            if (activeFormId === 20 || activeFormId === 28) {
                // Form 28: Listing - Additional Details - Member (Exact Match to Screenshots 1 - 3)
                let rowsHtml = '';

                activeFormFields.forEach((fld, idx) => {
                    // 1. Skip hidden fields or fields with inputView turned off in display settings
                    if (isHiddenOrHoneypotField(fld) || (fld.display && fld.display.inputView === false)) {
                        return;
                    }

                    // 2. Skip internal subcategory selection widget from main inputs
                    if (fld.type === 'Custom HTML' && fld.variable === 'services') {
                        return;
                    }

                    // 3. Section Title
                    if (fld.type === 'Section Title' || fld.type === 'HTML') {
                        // In BD, listing_details is an auxiliary title right below share details; avoid duplicate adjacent headings
                        if (fld.label && fld.label.includes('listing_details') && idx > 0 && activeFormFields[idx - 1] && (activeFormFields[idx - 1].type === 'Section Title' || activeFormFields[idx - 1].type === 'HTML')) {
                            return;
                        }
                        const sLabel = getCleanLabel(fld.label, 'Share More Details');
                        rowsHtml += `<div class="member-preview-heading" style="margin-top: 18px; margin-bottom: 14px;">${escapeHtml(sLabel)}</div>`;
                        return;
                    }

                    // 4. Help Alert Box (Tip)
                    if (fld.type === 'Help Alert Box' || fld.type === 'Tip') {
                        const tLabel = fld.helpText || fld.placeholder || getCleanLabel(fld.label, '');
                        rowsHtml += `
                            <div class="tip-banner" style="background:#f0f9ff; border-left:4px solid #0284c7; padding:10px 14px; margin-bottom:14px; border-radius:3px; display:flex; align-items:center; gap:8px;">
                                <span class="tip-bulb">💡</span>
                                <span>${escapeHtml(tLabel)}</span>
                            </div>
                        `;
                        return;
                    }

                    // 5. Top Category List (Best Describes You)
                    if (fld.variable === 'profession_id' && (fld.type === 'Top Category List' || fld.type === 'Category' || !fld.type)) {
                        const catLabel = getCleanLabel(fld.label, 'Best Describes You');
                        rowsHtml += `
                            <div class="member-form-row">
                                <div class="member-form-label-col">
                                    <label class="member-form-label">
                                        ${fld.required ? '<span class="preview-req-star">*</span> ' : ''}
                                        <span>${escapeHtml(catLabel)}</span>
                                    </label>
                                </div>
                                <div class="member-form-input-col">
                                    <select class="preview-field-select" name="${escapeHtml(fld.variable || 'profession_id')}">
                                        <option value="">Select Top Category</option>
                                        <option value="40">Contractors</option>
                                        <option value="41">Health & Medical</option>
                                        <option value="42">Legal Services</option>
                                        <option value="43">Real Estate</option>
                                    </select>
                                    <div class="member-input-subtext">Choose your main category, then select sub-level categories in the Additional Details tab</div>
                                </div>
                            </div>
                        `;
                        return;
                    }

                    // 6. Submit Form Button (Save & Continue)
                    if (fld.type === 'Submit Form Button' || fld.type === 'Button' || fld.variable === 'save') {
                        const btnLabel = getCleanLabel(fld.label, 'Save & Continue');
                        rowsHtml += `
                            <div class="member-form-row member-form-btn-row">
                                <div class="member-form-label-col"></div>
                                <div class="member-form-input-col">
                                    <button type="button" class="btn-member-preview-save" onclick="saveActiveFormChanges()">
                                        ${escapeHtml(btnLabel || 'Save & Continue')}
                                    </button>
                                </div>
                            </div>
                        `;
                        return;
                    }

                    // 7. Generic & Dynamic Field Types (All Supported Controls)
                    const cleanLabel = getCleanLabel(fld.label, fld.variable || 'Field');
                    const cleanPlaceholder = fld.placeholder || '';
                    let inputHtml = renderGenericFieldInput(fld, cleanPlaceholder, cleanLabel);
                    if (!inputHtml) {
                        inputHtml = `<input type="text" class="preview-field-input" name="${escapeHtml(fld.variable || '')}" placeholder="${escapeHtml(cleanPlaceholder)}" value="${escapeHtml(fld.defaultValue || '')}">`;
                    }

                    rowsHtml += `
                        <div class="member-form-row">
                            <div class="member-form-label-col">
                                <label class="member-form-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span> ' : ''}
                                    <span>${escapeHtml(cleanLabel)}</span>
                                </label>
                            </div>
                            <div class="member-form-input-col">
                                ${inputHtml}
                                ${fld.helpText ? `<div class="member-input-subtext">${escapeHtml(fld.helpText)}</div>` : ''}
                            </div>
                        </div>
                    `;
                });

                container.innerHTML = `<div class="about-preview-container">${rowsHtml}</div>`;
                return;
            } else if (activeFormId === 18 || activeFormId === 27) {
                // Form 27: Listing - About - Member (Dynamic Form Preview)
                let rowsHtml = '';
                let hasSubmitButton = false;

                activeFormFields.forEach((fld, idx) => {
                    const fieldNumId = fld.db_id ? fld.db_id : (String(fld.id).startsWith('fld_') ? String(fld.id).replace('fld_', '') : fld.id);

                    // 1. Skip hidden fields or fields with inputView turned off in display settings
                    if (isHiddenOrHoneypotField(fld) || (fld.display && fld.display.inputView === false)) {
                        return;
                    }

                    // 2. Skip completely empty unconfigured cards
                    if ((!fld.label || !fld.label.trim()) && (!fld.variable || !fld.variable.trim()) && (!fld.placeholder || !fld.placeholder.trim()) && fld.type !== 'Custom HTML' && fld.type !== 'Submit Form Button') {
                        return;
                    }

                    const effectiveLabel = getEffectiveFieldLabel(fld, 'input');

                    // 3. Section Title
                    if (fld.type === 'Section Title') {
                        const sLabel = effectiveLabel || 'Write about you and your company';
                        rowsHtml += `<div class="about-preview-heading">${escapeHtml(sLabel)}</div>`;
                        return;
                    }

                    // 4. Help Alert Box (Tip)
                    if (fld.type === 'Help Alert Box') {
                        const hasAlt = fld.display && fld.display.altInput && fld.display.altInput.trim() && fld.display.altInput.trim().toLowerCase() !== 'alt. field label';
                        const tLabel = hasAlt ? getCleanLabel(fld.display.altInput, '') : (fld.helpText || fld.placeholder || effectiveLabel || 'Include additional details about your specialties');
                        rowsHtml += `
                            <div class="about-preview-alert">
                                <i class="fa-solid fa-lightbulb"></i>
                                <span>${escapeHtml(tLabel)}</span>
                            </div>
                        `;
                        return;
                    }

                    // 5. Froala Text Editor - Image Upload / Rich Text Editor
                    if (fld.type === 'Froala Text Editor - Image Upload' || fld.type === 'Rich Text / HTML Editor' || fld.variable === 'about_me') {
                        const initialContent = fld.defaultValue || '';
                        const charCount = initialContent.replace(/<[^>]*>/g, '').length;
                        const subtext = fld.helpText || 'Use Ctrl + C to Copy — Use Ctrl + V to Paste';
                        const fPlaceholder = fld.placeholder || 'Type Something';
                        const cleanLabel = effectiveLabel;
                        const showLabel = cleanLabel && cleanLabel !== 'Label Name' && cleanLabel.toLowerCase() !== 'alt. field label' && !cleanLabel.toLowerCase().includes('write about');

                        rowsHtml += `
                            ${showLabel ? `
                                <div class="preview-field-group" style="margin-bottom: 8px;">
                                    <label class="preview-field-label">
                                        ${fld.required ? '<span class="preview-req-star">*</span> ' : ''}<span>${escapeHtml(cleanLabel)}</span>
                                    </label>
                                </div>
                            ` : ''}
                            <div class="about-froala-wrap">
                                <div class="about-froala-toolbar">
                                    <button type="button" class="about-froala-btn" onclick="execFroalaCmd('undo')" title="Undo"><i class="fa-solid fa-rotate-left"></i></button>
                                    <button type="button" class="about-froala-btn" onclick="execFroalaCmd('redo')" title="Redo"><i class="fa-solid fa-rotate-right"></i></button>
                                    <div class="about-froala-sep"></div>
                                    <button type="button" class="about-froala-btn" onclick="execFroalaCmd('bold')" title="Bold"><b>B</b></button>
                                    <button type="button" class="about-froala-btn" onclick="execFroalaCmd('italic')" title="Italic"><i>I</i></button>
                                    <button type="button" class="about-froala-btn" onclick="execFroalaCmd('underline')" title="Underline"><u>U</u></button>
                                    <button type="button" class="about-froala-btn" onclick="execFroalaCmd('strikeThrough')" title="Strikethrough"><s>S</s></button>
                                    <div class="about-froala-sep"></div>
                                    <button type="button" class="about-froala-btn" onclick="execFroalaCmd('fontName', 'Arial')" title="Font Family"><span>A</span> <i class="fa-solid fa-caret-down" style="font-size: 9px;"></i></button>
                                    <button type="button" class="about-froala-btn" onclick="execFroalaCmd('fontSize', '3')" title="Font Size"><span>T</span> <i class="fa-solid fa-caret-down" style="font-size: 9px;"></i></button>
                                    <div class="about-froala-sep"></div>
                                    <button type="button" class="about-froala-btn" onclick="execFroalaCmd('insertUnorderedList')" title="Bullet List"><i class="fa-solid fa-list-ul"></i></button>
                                    <button type="button" class="about-froala-btn" onclick="execFroalaCmd('insertOrderedList')" title="Numbered List"><i class="fa-solid fa-list-ol"></i></button>
                                    <div class="about-froala-sep"></div>
                                    <button type="button" class="about-froala-btn" onclick="promptFroalaColor()" title="Text Color"><i class="fa-solid fa-pencil"></i> <i class="fa-solid fa-caret-down" style="font-size: 9px;"></i></button>
                                    <button type="button" class="about-froala-btn" onclick="execFroalaCmd('justifyLeft')" title="Align"><i class="fa-solid fa-align-left"></i> <i class="fa-solid fa-caret-down" style="font-size: 9px;"></i></button>
                                    <button type="button" class="about-froala-btn" onclick="execFroalaCmd('formatBlock', 'p')" title="Paragraph"><i class="fa-solid fa-paragraph"></i> <i class="fa-solid fa-caret-down" style="font-size: 9px;"></i></button>
                                    <div class="about-froala-sep"></div>
                                    <button type="button" class="about-froala-btn" onclick="promptFroalaLink()" title="Insert Link"><i class="fa-solid fa-link"></i></button>
                                    <button type="button" class="about-froala-btn" onclick="promptFroalaImage()" title="Insert Image"><i class="fa-solid fa-image"></i></button>
                                    <button type="button" class="about-froala-btn" onclick="promptFroalaVideo()" title="Insert Video"><i class="fa-solid fa-video"></i></button>
                                    <button type="button" class="about-froala-btn" onclick="promptFroalaFile()" title="Insert File"><i class="fa-solid fa-file"></i></button>
                                    <button type="button" class="about-froala-btn" onclick="toggleFroalaSource()" title="Code View"><i class="fa-solid fa-code"></i></button>
                                </div>
                                <div class="about-froala-content" id="aboutFroalaEditor" contenteditable="true" placeholder="${escapeHtml(fPlaceholder)}" oninput="handleAboutFroalaInput(this)">${initialContent}</div>
                                <textarea name="${escapeHtml(fld.variable || 'about_me')}" id="aboutFroalaHiddenTextarea" data-field-id="${fieldNumId}" style="display: none;">${escapeHtml(initialContent)}</textarea>
                                <div class="about-froala-status" id="aboutFroalaCharCount">Characters : ${charCount}</div>
                            </div>
                            <div class="about-froala-subtext">${escapeHtml(subtext)}</div>
                        `;
                        return;
                    }

                    // 6. Custom HTML
                    if (fld.type === 'Custom HTML') {
                        if (fld.label && fld.label.trim().startsWith('<')) {
                            rowsHtml += fld.label;
                        } else if (fld.defaultValue && fld.defaultValue.trim().startsWith('<')) {
                            rowsHtml += fld.defaultValue;
                        } else if (fld.label && fld.label.includes('clearfix')) {
                            rowsHtml += `<div class="clearfix"></div>`;
                        } else if (fld.defaultValue) {
                            rowsHtml += `<div>${fld.defaultValue}</div>`;
                        }
                        return;
                    }

                    // 7. Submit Form Button
                    if (fld.type === 'Submit Form Button' || fld.variable === 'save_button' || fld.variable === 'save') {
                        hasSubmitButton = true;
                        const btnLabel = effectiveLabel || getCleanLabel(fld.label, 'Save & Continue');
                        rowsHtml += `
                            <button type="button" class="btn-about-preview-save" onclick="saveActiveFormChanges()">
                                ${escapeHtml(btnLabel || 'Save & Continue')}
                            </button>
                        `;
                        return;
                    }

                    // 8. Dynamic Form Fields (Text, Textarea, Dropdowns, Radios, Checkboxes, Dates, etc.)
                    const cleanLabel = effectiveLabel || getCleanLabel(fld.label, fld.variable || 'Field');
                    const cleanPlaceholder = getCleanPlaceholder(fld.placeholder, cleanLabel);
                    const subtext = fld.helpText || '';
                    let inputHtml = '';

                    if (fld.type === 'Textarea - Paragraph' || fld.type === 'Textarea') {
                        inputHtml = `<textarea class="preview-field-textarea" data-field-id="${fieldNumId}" name="${escapeHtml(fld.variable || '')}" placeholder="${escapeHtml(cleanPlaceholder)}" style="height: 100px;">${escapeHtml(fld.defaultValue || '')}</textarea>`;
                    } else if (fld.type === 'Email Address') {
                        inputHtml = `<input type="email" class="preview-field-input" data-field-id="${fieldNumId}" name="${escapeHtml(fld.variable || '')}" placeholder="${escapeHtml(cleanPlaceholder)}" value="${escapeHtml(fld.defaultValue || '')}">`;
                    } else if (fld.type === 'Phone Number' || fld.type === 'Phone Number Field') {
                        inputHtml = `<input type="tel" class="preview-field-input" data-field-id="${fieldNumId}" name="${escapeHtml(fld.variable || '')}" placeholder="${escapeHtml(cleanPlaceholder)}" value="${escapeHtml(fld.defaultValue || '')}">`;
                    } else if (fld.type === 'Number - Integer Only') {
                    } else if (fld.type === 'Date Picker') {
                        inputHtml = `<input type="date" class="preview-field-input" data-field-id="${fieldNumId}" name="${escapeHtml(fld.variable || '')}" value="${escapeHtml(fld.defaultValue || '')}">`;
                    } else if (fld.type === 'File Upload') {
                        inputHtml = `<input type="file" class="preview-field-input" data-field-id="${fieldNumId}" name="${escapeHtml(fld.variable || '')}" style="padding-top: 6px;">`;
                    } else if (fld.type === 'Dropdown List' || fld.type === 'Dropdown Select' || fld.type === 'Top Category List') {
                        const opts = (fld.options && fld.options.length)
                            ? fld.options.map(opt => `<option value="${escapeHtml(opt.value)}" ${opt.value === fld.defaultValue ? 'selected' : ''}>${escapeHtml(opt.label || opt.value)}</option>`).join('')
                            : '<option>Select an Option</option>';
                        inputHtml = `<select class="preview-field-select" data-field-id="${fieldNumId}" name="${escapeHtml(fld.variable || '')}">${opts}</select>`;
                    } else if (fld.type === 'Radio Buttons') {
                        const opts = (fld.options && fld.options.length)
                            ? fld.options.map(opt => `<label class="preview-radio-item"><input type="radio" name="preview_radio_${fieldNumId}" value="${escapeHtml(opt.value)}" ${opt.value === fld.defaultValue ? 'checked' : ''}><span>${escapeHtml(opt.label || opt.value)}</span></label>`).join('')
                            : `<label class="preview-radio-item"><input type="radio" name="preview_radio_${fieldNumId}" checked><span>Option 1</span></label>`;
                        inputHtml = `<div class="preview-radio-options">${opts}</div>`;
                    } else if (fld.type === 'Checkbox' || fld.type === 'Checkboxes') {
                        if (fld.options && fld.options.length > 0) {
                            inputHtml = `<div style="display:flex;flex-direction:column;gap:6px;margin-top:4px;">` + fld.options.map(opt => `<label style="display:inline-flex;align-items:center;gap:8px;font-size:13px;cursor:pointer;"><input type="checkbox" name="${escapeHtml(fld.variable || '')}[]" value="${escapeHtml(opt.value)}" style="accent-color:#0284c7;"><span>${escapeHtml(opt.label || opt.value)}</span></label>`).join('') + `</div>`;
                        } else {
                            inputHtml = `<label style="display:inline-flex;align-items:center;gap:8px;font-size:13px;cursor:pointer;"><input type="checkbox" data-field-id="${fieldNumId}" name="${escapeHtml(fld.variable || '')}" style="accent-color:#0284c7;"><span>${escapeHtml(cleanPlaceholder || cleanLabel)}</span></label>`;
                        }
                    } else if (fld.type === 'Yes or No') {
                        inputHtml = `
                            <div class="preview-radio-options">
                                <label class="preview-radio-item"><input type="radio" name="preview_yesno_${fieldNumId}" value="1" ${fld.defaultValue == '1' || !fld.defaultValue ? 'checked' : ''}><span>Yes</span></label>
                                <label class="preview-radio-item"><input type="radio" name="preview_yesno_${fieldNumId}" value="0" ${fld.defaultValue == '0' ? 'checked' : ''}><span>No</span></label>
                            </div>
                        `;
                    } else if (fld.type === 'Years') {
                        let currentYear = new Date().getFullYear();
                        let yearOpts = '<option selected>Select From List</option>';
                        for (let y = currentYear; y >= 1950; y--) {
                            yearOpts += `<option value="${y}" ${fld.defaultValue == y ? 'selected' : ''}>${y}</option>`;
                        }
                        inputHtml = `<select class="preview-field-select" data-field-id="${fieldNumId}" name="${escapeHtml(fld.variable || '')}">${yearOpts}</select>`;
                    } else if (fld.type === 'Price Field') {
                        inputHtml = `<input type="text" class="preview-field-input" data-field-id="${fieldNumId}" name="${escapeHtml(fld.variable || '')}" placeholder="${escapeHtml(cleanPlaceholder || '₹')}" value="${escapeHtml(fld.defaultValue || '')}">`;
                    } else {
                        inputHtml = `<input type="text" class="preview-field-input" data-field-id="${fieldNumId}" name="${escapeHtml(fld.variable || '')}" placeholder="${escapeHtml(cleanPlaceholder)}" value="${escapeHtml(fld.defaultValue || '')}">`;
                    }

                    rowsHtml += `
                        <div class="preview-field-group">
                            <label class="preview-field-label">
                                ${fld.required ? '<span class="preview-req-star">*</span> ' : ''}<span>${escapeHtml(cleanLabel)}</span>
                            </label>
                            ${inputHtml}
                            ${subtext ? `<div class="preview-field-subtext">${escapeHtml(subtext)}</div>` : ''}
                        </div>
                    `;
                });

                // If no submit button explicitly added in fields, append Save & Continue button at bottom
                if (!hasSubmitButton) {
                    rowsHtml += `
                        <button type="button" class="btn-about-preview-save" onclick="saveActiveFormChanges()">
                            Save & Continue
                        </button>
                    `;
                }

                container.innerHTML = `<div class="about-preview-container">${rowsHtml}</div>`;
                return;
            } else if (activeFormId === 19 || activeFormId === 26) {
                // Form 26: Website - Listing - Contact Details - Member (Exact Match to Screenshots 1 - 5)
                activeFormFields.forEach((fld, idx) => {
                    // Skip fields with inputView turned off in display settings
                    if (fld.display && fld.display.inputView === false) return;

                    // 1. Skip completely empty field cards (no label and no variable) until user fills them in
                    if ((!fld.label || !fld.label.trim()) && (!fld.variable || !fld.variable.trim())) {
                        return;
                    }

                    // 2. Hidden Fields: lat, lon, country_code, state_code etc. (do not display in public preview)
                    if (isHiddenOrHoneypotField(fld) || fld.variable === 'lat' || fld.variable === 'lon' || fld.variable === 'country_code' || fld.variable === 'state_code') {
                        return;
                    }

                    // 3. Skip internal profile display widgets (display logo, display links, display phone, display address, google plus)
                    if (fld.type === 'Custom HTML' && fld.variable && (fld.variable.startsWith('widget_bootstrap_theme_member_profile_') || fld.variable === 'widget_bootstrap_theme_member_profile_input_google_plus')) {
                        return;
                    }

                    // 4. Section Title
                    if (fld.type === 'Section Title') {
                        // In BD, contact_details_title is an auxiliary title right below main contact info heading; avoid duplicate heading if adjacent
                        if (fld.variable === 'contact_details_title' && idx > 0 && activeFormFields[idx - 1] && activeFormFields[idx - 1].type === 'Section Title') {
                            return;
                        }
                        const sLabel = getCleanLabel(fld.label, 'Section Title');
                        html += `<div class="member-preview-heading">${escapeHtml(sLabel)}</div>`;
                        return;
                    }

                    // 5. Help Alert Box (Tip)
                    if (fld.type === 'Help Alert Box' || fld.variable === 'to_activate' || fld.variable === 'tip2') {
                        let alertText = fld.helpText || fld.placeholder;
                        if (!alertText) {
                            if (fld.variable === 'to_activate' || (fld.label && fld.label.includes('fill_fields'))) {
                                alertText = 'To activate your listing, please fill in all of the required fields below.';
                            } else if (fld.variable === 'tip2' || (fld.label && fld.label.includes('links_requirement'))) {
                                alertText = 'Links must include http:// or https://';
                            } else {
                                alertText = getCleanLabel(fld.label, 'Please fill in all of the required fields below.');
                            }
                        }
                        html += `
                            <div class="member-preview-alert">
                                <i class="fa-regular fa-lightbulb"></i>
                                <span>${escapeHtml(alertText)}</span>
                            </div>
                        `;
                        return;
                    }

                    // 6. Google Location Search & Google Map Card
                    if (fld.variable === 'map' || (fld.type === 'Custom HTML' && fld.label && fld.label.toLowerCase().includes('google location'))) {
                        html += `
                            <div class="member-map-wrapper">
                                <input type="text" class="event-map-search-input" value="Enter a location: 350 Fifth Avenue, New York, NY 10118">
                                <div class="event-map-view">
                                    <svg class="preview-map-svg" viewBox="0 0 600 200" preserveAspectRatio="none" style="position:absolute;top:0;left:0;width:100%;height:100%;">
                                        <!-- Ocean Background -->
                                        <rect width="100%" height="100%" fill="#a5c8eb"/>
                                        <!-- Arabian Peninsula -->
                                        <path d="M 0,0 L 95,0 Q 115,55 85,95 Q 50,115 0,105 Z" fill="#ebf0e6" stroke="#cbd5e1" stroke-width="0.5"/>
                                        <!-- Pakistan / Central Asia -->
                                        <path d="M 95,0 L 260,0 L 230,80 Q 180,95 140,115 L 105,75 Z" fill="#ebf0e6" stroke="#cbd5e1" stroke-width="0.5"/>
                                        <!-- India Subcontinent -->
                                        <path d="M 185,65 Q 235,45 315,55 L 325,95 Q 305,115 285,145 Q 265,190 245,210 Q 235,210 225,180 Q 205,150 175,115 Q 165,85 185,65 Z" fill="#e0ebd5" stroke="#cbd5e1" stroke-width="0.5"/>
                                        <!-- Sri Lanka -->
                                        <ellipse cx="265" cy="205" rx="5" ry="8" fill="#e0ebd5"/>
                                        <!-- Nepal / Bhutan / China border -->
                                        <path d="M 275,50 L 345,50 L 355,70 L 285,70 Z" fill="#ebf0e6" stroke="#cbd5e1" stroke-width="0.5"/>
                                        <!-- Bangladesh -->
                                        <path d="M 335,75 Q 355,80 350,110 Q 335,110 330,90 Z" fill="#e0ebd5" stroke="#cbd5e1" stroke-width="0.5"/>
                                        <!-- Myanmar & Southeast Asia -->
                                        <path d="M 365,65 L 455,55 L 475,155 Q 445,200 425,210 L 395,160 Q 375,120 355,100 Z" fill="#ebf0e6" stroke="#cbd5e1" stroke-width="0.5"/>
                                    </svg>
                                    <div class="map-region-lbl map-lbl-uae">United Arab<br>Emirates</div>
                                    <div class="map-region-lbl map-lbl-oman">Oman</div>
                                    <div class="map-region-lbl map-lbl-arabian">Arabian<br>Sea</div>
                                    <div class="map-region-lbl map-lbl-india">India</div>
                                    <div class="map-region-lbl map-lbl-nepal">Nepal</div>
                                    <div class="map-region-lbl map-lbl-bhutan">Bhutan</div>
                                    <div class="map-region-lbl map-lbl-bangladesh">Bangladesh</div>
                                    <div class="map-region-lbl map-lbl-myanmar">Myanmar<br>(Burma)</div>
                                    <div class="map-region-lbl map-lbl-thailand">Thailand</div>
                                    <div class="map-city-lbl map-city-mumbai"><span class="map-dot"></span>Mumbai</div>
                                    <div class="map-city-lbl map-city-hyderabad"><span class="map-dot"></span>Hyderabad</div>
                                    <div class="map-city-lbl map-city-bengaluru"><span class="map-dot"></span>Bengaluru</div>
                                    <div class="event-map-pin">
                                        <svg viewBox="0 0 24 36" width="30" height="42">
                                            <defs>
                                                <filter id="member-map-pin-shadow" x="-30%" y="-10%" width="160%" height="160%">
                                                    <feDropShadow dx="0" dy="3" stdDeviation="2" flood-color="rgba(0,0,0,0.3)"/>
                                                </filter>
                                            </defs>
                                            <path d="M12 0C5.373 0 0 5.373 0 12c0 9 12 24 12 24s12-15 12-24c0-6.627-5.373-12-12-12z" fill="#ea4335" filter="url(#member-map-pin-shadow)"/>
                                            <circle cx="12" cy="12" r="5" fill="#c5221f"/>
                                            <circle cx="12" cy="12" r="3.2" fill="#ffffff"/>
                                        </svg>
                                    </div>
                                    <div class="map-google-logo">
                                        <span style="color:#4285f4">G</span><span style="color:#ea4335">o</span><span style="color:#fbbc05">o</span><span style="color:#4285f4">g</span><span style="color:#34a853">l</span><span style="color:#ea4335">e</span>
                                    </div>
                                    <div class="map-attribution-footer">
                                        <span>Keyboard shortcuts</span>
                                        <span>Map data ©2026 Google</span>
                                        <span>Terms</span>
                                    </div>
                                </div>
                            </div>
                        `;
                        return;
                    }

                    // 7. Submit Form Button: "Save & Continue"
                    if (fld.type === 'Submit Form Button' || fld.variable === 'button') {
                        const btnLabel = getCleanLabel(fld.label, 'Save & Continue');
                        html += `
                            <div class="member-form-row member-form-btn-row">
                                <div class="member-form-label-col"></div>
                                <div class="member-form-input-col">
                                    <button type="button" class="btn-member-preview-save" onclick="saveActiveFormChanges()">
                                        ${escapeHtml(btnLabel || 'Save & Continue')}
                                    </button>
                                </div>
                            </div>
                        `;
                        return;
                    }

                    // 8. Skip category widget from member contact details preview if default, or render if user configured
                    if (fld.variable === 'profession_id' && fld.type === 'Top Category List' && (!fld.label || fld.label === '%%%listing_top_category%%%')) {
                        // In Screenshot 1, Top Category is not visible in the preview section
                        return;
                    }

                    // Determine Clean Label and Label Icon
                    let rawLabel = fld.label || fld.variable || 'Field';
                    let cleanLabelText = getCleanLabel(rawLabel, rawLabel);
                    let labelIconHtml = '';

                    // Check for social icons matching Screenshots 3 - 5
                    if (fld.variable === 'website' || rawLabel.toLowerCase().includes('website')) {
                        cleanLabelText = 'Website';
                        labelIconHtml = `<i class="fa-solid fa-circle-check" style="font-size: 11px; color: #1e293b;"></i>`;
                    } else if (fld.variable === 'booking_link' || rawLabel.toLowerCase().includes('booking')) {
                        cleanLabelText = 'Booking Link';
                        labelIconHtml = `<i class="fa-solid fa-calendar-days" style="font-size: 11px; color: #1e293b;"></i>`;
                    } else if (fld.variable === 'blog' || rawLabel.toLowerCase().includes('blog')) {
                        cleanLabelText = 'Blog';
                        labelIconHtml = `<i class="fa-solid fa-rss" style="font-size: 11px; color: #1e293b;"></i>`;
                    } else if (fld.variable === 'facebook' || rawLabel.toLowerCase().includes('facebook')) {
                        cleanLabelText = 'Facebook';
                        labelIconHtml = `<i class="fa-brands fa-facebook-f" style="font-size: 11px; color: #1e293b;"></i>`;
                    } else if (fld.variable === 'twitter' || rawLabel.includes('twitter') || rawLabel.includes('𝕏')) {
                        cleanLabelText = '𝕏';
                        labelIconHtml = `<span class="social-badge badge-x">𝕏</span>`;
                    } else if (fld.variable === 'linkedin' || rawLabel.toLowerCase().includes('linkedin')) {
                        cleanLabelText = 'LinkedIn';
                        labelIconHtml = `<span class="social-badge badge-in">in</span>`;
                    } else if (fld.variable === 'youtube' || rawLabel.toLowerCase().includes('youtube')) {
                        cleanLabelText = 'YouTube';
                        labelIconHtml = `<i class="fa-brands fa-youtube" style="font-size: 12px; color: #1e293b;"></i>`;
                    } else if (fld.variable === 'instagram' || rawLabel.toLowerCase().includes('instagram')) {
                        cleanLabelText = 'Instagram';
                        labelIconHtml = `<i class="fa-brands fa-instagram" style="font-size: 12px; color: #1e293b;"></i>`;
                    } else if (fld.variable === 'pinterest' || rawLabel.toLowerCase().includes('pinterest')) {
                        cleanLabelText = 'Pinterest';
                        labelIconHtml = `<i class="fa-brands fa-pinterest-p" style="font-size: 12px; color: #1e293b;"></i>`;
                    } else if (fld.variable === 'tiktok' || rawLabel.toLowerCase().includes('tiktok')) {
                        cleanLabelText = 'TikTok';
                        labelIconHtml = `<span class="social-badge badge-tiktok"><i class="fa-brands fa-tiktok"></i></span>`;
                    } else if (fld.variable === 'snapchat' || rawLabel.toLowerCase().includes('snapchat')) {
                        cleanLabelText = 'Snapchat';
                        labelIconHtml = `<span class="social-badge badge-snapchat"><i class="fa-brands fa-snapchat"></i></span>`;
                    } else if (fld.variable === 'whatsapp' || rawLabel.toLowerCase().includes('whatsapp')) {
                        cleanLabelText = 'WhatsApp';
                        labelIconHtml = `<span class="social-badge badge-whatsapp"><i class="fa-brands fa-whatsapp"></i></span>`;
                    }

                    // Determine Clean Placeholder
                    let cleanPlaceholder = fld.placeholder || '';
                    if (!cleanPlaceholder || cleanPlaceholder.includes('%%%')) {
                        if (fld.variable === 'search_description') cleanPlaceholder = 'Tell us about yourself...';
                        else if (fld.variable === 'address1' || fld.variable === 'address2') cleanPlaceholder = 'Optional';
                        else if (fld.variable === 'website') cleanPlaceholder = 'ex: https://www.mywebsite.com';
                        else if (fld.variable === 'booking_link') cleanPlaceholder = 'ex: external link where visitors can book appointments with you';
                        else if (fld.variable === 'blog') cleanPlaceholder = 'ex: https://www.myblog.com';
                        else if (fld.variable === 'facebook') cleanPlaceholder = 'ex: https://www.facebook.com/your_name';
                        else if (fld.variable === 'twitter') cleanPlaceholder = 'ex: https://www.twitter.com/your_name';
                        else if (fld.variable === 'linkedin') cleanPlaceholder = 'ex: https://www.linkedin.com/in/your_name';
                        else if (fld.variable === 'youtube') cleanPlaceholder = 'ex: https://www.youtube.com/your_name';
                        else if (fld.variable === 'instagram') cleanPlaceholder = 'ex: https://www.instagram.com/your_name';
                        else if (fld.variable === 'pinterest') cleanPlaceholder = 'ex: https://www.pinterest.com/your_name';
                        else if (fld.variable === 'tiktok') cleanPlaceholder = 'ex: https://www.tiktok.com/@username';
                        else if (fld.variable === 'snapchat') cleanPlaceholder = 'ex: https://www.snapchat.com/add/username';
                        else if (fld.variable === 'whatsapp') cleanPlaceholder = 'ex: https://wa.me/00XXXXXXX...';
                    }

                    // Determine Subtext (Help Text)
                    let subtext = fld.helpText || '';
                    if (!subtext) {
                        if (fld.variable === 'search_description') subtext = 'Displays under your name on search result pages (170 Character Limit)';
                        else if (fld.variable === 'state_ln' || fld.variable === 'country_ln') subtext = 'Automatically assigned based on the location you input above the map';
                        else if (fld.variable === 'zip_code') subtext = 'LEAVE BLANK IF THIS DOES NOT APPLY TO YOUR COUNTRY';
                        else if (fld.variable === 'whatsapp') subtext = 'Full phone number in international format ex: https://wa.me/00XXXXXXX...';
                    }

                    // Input element HTML
                    let inputHtml = '';
                    if (fld.type === 'Dropdown List' || fld.type === 'Dropdown Select') {
                        let opts = (fld.options && fld.options.length) ? fld.options : [
                            { label: 'Company / Organization', value: 'Company' },
                            { label: 'Individual', value: 'Individual' }
                        ];
                        inputHtml = `
                            <select class="preview-field-select">
                                ${opts.map((opt, i) => {
                                    let optLbl = getCleanLabel(opt.label, opt.value || 'Option');
                                    if (optLbl.toLowerCase().includes('company')) optLbl = 'Company / Organization';
                                    if (optLbl.toLowerCase().includes('individual')) optLbl = 'Individual';
                                    return `<option value="${escapeHtml(opt.value)}" ${i === 0 ? 'selected' : ''}>${escapeHtml(optLbl)}</option>`;
                                }).join('')}
                            </select>
                        `;
                    } else if (fld.type === 'Textarea - Paragraph') {
                        inputHtml = `<textarea class="preview-field-textarea" placeholder="${escapeHtml(cleanPlaceholder)}" style="height: 100px;"></textarea>`;
                    } else if (fld.type === 'Email Address') {
                        inputHtml = `<input type="email" class="preview-field-input" placeholder="${escapeHtml(cleanPlaceholder)}">`;
                    } else if (fld.type === 'Phone Number' || fld.type === 'Phone Number Field') {
                        inputHtml = `<input type="tel" class="preview-field-input" placeholder="${escapeHtml(cleanPlaceholder)}">`;
                    } else if (fld.type === 'Website URL') {
                        inputHtml = `<input type="url" class="preview-field-input" placeholder="${escapeHtml(cleanPlaceholder)}">`;
                    } else if (fld.type === 'Top Category List') {
                        inputHtml = `<select class="preview-field-select"><option>Select Top Category</option></select>`;
                    } else {
                        inputHtml = renderGenericFieldInput(fld, cleanPlaceholder, cleanLabelText);
                    }

                    html += `
                        <div class="member-form-row">
                            <div class="member-form-label-col">
                                <label class="member-form-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span> ' : ''}
                                    ${cleanLabelText !== '𝕏' ? `<span>${escapeHtml(cleanLabelText)}</span>` : ''}
                                    ${labelIconHtml}
                                </label>
                            </div>
                            <div class="member-form-input-col">
                                ${inputHtml}
                                ${subtext ? `<div class="member-input-subtext">${escapeHtml(subtext)}</div>` : ''}
                            </div>
                        </div>
                    `;
                });
            } else if ([31, 24, 56, 67].includes(Number(activeFormId))) {
                // Form 24: Feature - Events (Exact Match to Screenshots 1-5)
                let topGridRendered = false;
                const topGridFieldIds = new Set();
                
                const imgUploadFld = activeFormFields.find(f => f.variable === 'widget_bootstrap_theme_account_fea' || f.variable === 'widget_bootstrap_theme_account_feature_single_photo_upload' || (f.label && (f.label.toLowerCase().includes('image upload') || f.label.toLowerCase().includes('photo upload'))));
                const publishFld = activeFormFields.find(f => f.variable === 'post_status' || f.type === 'Yes or No');
                const titleFld = activeFormFields.find(f => f.variable === 'post_title' || (f.type === 'Text - Single Line' && f.label && f.label.includes('title')));

                if (imgUploadFld) topGridFieldIds.add(imgUploadFld.id);
                if (publishFld) topGridFieldIds.add(publishFld.id);
                if (titleFld) topGridFieldIds.add(titleFld.id);

                activeFormFields.forEach((fld, idx) => {
                    // Skip fields with inputView turned off in display settings
                    if (fld.display && fld.display.inputView === false) return;

                    // Check if Section Title
                    if (fld.type === 'Section Title') {
                        const sLabel = getCleanLabel(fld.label, 'Section Heading');
                        html += `<div class="preview-section-heading">${escapeHtml(sLabel)}</div>`;
                        if (!topGridRendered && (fld.label.includes('enter_details') || idx === 0)) {
                            topGridRendered = true;
                            const pubLabel = publishFld ? getCleanLabel(publishFld.label, 'Publish?') : 'Publish?';
                            const titLabel = titleFld ? getCleanLabel(titleFld.label, 'Title') : 'Title';
                            const titReq = titleFld ? titleFld.required : true;
                            const titVal = titleFld && titleFld.defaultValue ? titleFld.defaultValue : '';
                            const titPlaceholder = titleFld ? getCleanPlaceholder(titleFld.placeholder, '') : '';

                            html += `
                                <div class="event-preview-top-row">
                                    <div class="event-preview-top-left">
                                        <div class="preview-field-group" style="margin-bottom: 16px;">
                                            <label class="preview-field-label">${escapeHtml(pubLabel)}</label>
                                            <div class="preview-radio-options">
                                                <label class="preview-radio-item">
                                                    <input type="radio" name="preview_publish_status" value="1" checked>
                                                    <span>Yes</span>
                                                </label>
                                                <label class="preview-radio-item">
                                                    <input type="radio" name="preview_publish_status" value="0">
                                                    <span>No</span>
                                                </label>
                                            </div>
                                        </div>
                                        <div class="preview-field-group" style="margin-bottom: 0;">
                                            <label class="preview-field-label">
                                                ${titReq ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(titLabel)}
                                            </label>
                                            <input type="text" class="preview-field-input" value="${escapeHtml(titVal)}" placeholder="${escapeHtml(titPlaceholder)}">
                                        </div>
                                    </div>
                                    <div class="event-preview-top-right">
                                        <div class="event-image-upload-card">
                                            <div class="event-image-icon-box">
                                                <svg viewBox="0 0 48 48" width="48" height="48" fill="none" stroke="#1e293b" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display:inline-block;">
                                                    <rect x="5" y="7" width="38" height="34" rx="4" fill="#ffffff" stroke="#1e293b"/>
                                                    <circle cx="16" cy="18" r="3.5" fill="#1e293b"/>
                                                    <path d="M 5,34 L 16,23 L 26,33 L 34,25 L 43,34" fill="none"/>
                                                </svg>
                                            </div>
                                            <div class="event-image-upload-title">ADD AN IMAGE</div>
                                            <button type="button" class="btn-event-upload-img" onclick="showToast('Upload Image dialog')">
                                                <i class="fa-solid fa-arrow-up-from-bracket"></i> Upload Image
                                            </button>
                                            <button type="button" class="btn-event-stock-photos" onclick="showToast('Browse Stock Photos')">
                                                <i class="fa-solid fa-magnifying-glass"></i> Stock Photos
                                            </button>
                                            <div class="event-image-rec-size">Recommended Size: 750 by 400 pixels</div>
                                        </div>
                                    </div>
                                </div>
                            `;
                        }
                        return;
                    }

                    // If part of top grid and already rendered above, skip
                    if (topGridRendered && (topGridFieldIds.has(fld.id) || fld.variable === 'widget_bootstrap_theme_account_fea' || fld.variable === 'widget_bootstrap_theme_account_feature_single_photo_upload' || (fld.label && (fld.label.toLowerCase().includes('photo upload') || fld.label.toLowerCase().includes('image upload'))))) {
                        return;
                    }

                    // Post Categories Select Controller
                    if (fld.variable === 'widget_bootstrap_theme_form_post_categories_select_controller' || fld.variable === 'post_category' || (fld.label && (fld.label.toLowerCase().includes('categories select') || fld.label.toLowerCase().includes('category select')))) {
                        const cleanLabel = getCleanLabel(fld.label, 'Select Category');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel || 'Select Category')}
                                </label>
                                <select class="preview-field-select">
                                    <option selected>Select Category...</option>
                                    <option>Bridal Trunk Shows</option>
                                    <option>Fashion Pop-Up & Exhibitions</option>
                                    <option>Tailoring & Embroidery Workshops</option>
                                    <option>Seasonal Collection Launches</option>
                                    <option>Boutique Open House</option>
                                    <option>Fabric & Handloom Fairs</option>
                                    <option>Flash Sales & Trunk Events</option>
                                </select>
                            </div>
                        `;
                        return;
                    }

                    // Recurring Type: "Does this repeat?"
                    if (fld.variable === 'recurring_type') {
                        const cleanLabel = getCleanLabel(fld.label, 'Does this repeat?');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel || 'Does this repeat?')}
                                </label>
                                <select class="preview-field-select">
                                    <option selected>No</option>
                                    <option>Daily</option>
                                    <option>Weekly</option>
                                    <option>Monthly</option>
                                    <option>Yearly</option>
                                </select>
                            </div>
                        `;
                        return;
                    }

                    // Start Time: "Select Start Time"
                    if (fld.variable === 'start_time') {
                        const cleanLabel = getCleanLabel(fld.label, 'Select Start Time');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel || 'Select Start Time')}
                                </label>
                                <select class="preview-field-select">
                                    <option selected>N/A</option>
                                    <option>12:00 am</option>
                                    <option>12:30 am</option>
                                    <option>1:00 am</option>
                                    <option>1:30 am</option>
                                    <option>6:00 am</option>
                                    <option>9:00 am</option>
                                    <option>10:00 am</option>
                                    <option>12:00 pm</option>
                                    <option>2:00 pm</option>
                                    <option>5:00 pm</option>
                                    <option>6:00 pm</option>
                                    <option>7:00 pm</option>
                                </select>
                                <div class="preview-field-subtext">${escapeHtml(fld.helpText || 'Timezone: India Standard Time (IST)')}</div>
                            </div>
                        `;
                        return;
                    }

                    // End Time: "Select End Time" (widget_bootstrap_theme_form_post_c)
                    if (fld.variable === 'widget_bootstrap_theme_form_post_c' || fld.variable === 'end_time') {
                        const cleanLabel = getCleanLabel(fld.label, 'Select End Time');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel || 'Select End Time')}
                                </label>
                                <select class="preview-field-select">
                                    <option selected>N/A</option>
                                    <option>12:00 am</option>
                                    <option>12:30 am</option>
                                    <option>1:00 am</option>
                                    <option>1:30 am</option>
                                    <option>6:00 am</option>
                                    <option>9:00 am</option>
                                    <option>10:00 am</option>
                                    <option>12:00 pm</option>
                                    <option>2:00 pm</option>
                                    <option>5:00 pm</option>
                                    <option>6:00 pm</option>
                                    <option>7:00 pm</option>
                                    <option>8:00 pm</option>
                                </select>
                                <div class="preview-field-subtext">${escapeHtml(fld.helpText || 'Timezone: India Standard Time (IST)')}</div>
                            </div>
                        `;
                        return;
                    }

                    // Start Date
                    if (fld.variable === 'post_start_date') {
                        const cleanLabel = getCleanLabel(fld.label, 'Start Date');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel || 'Start Date')}
                                </label>
                                <input type="text" class="preview-field-input" placeholder="${escapeHtml(fld.placeholder || '')}">
                                <div class="preview-field-subtext">${escapeHtml(fld.helpText || 'Click to view calendar - Timezone: India Standard Time (IST)')}</div>
                            </div>
                        `;
                        return;
                    }

                    // End Date
                    if (fld.variable === 'post_expire_date') {
                        const cleanLabel = getCleanLabel(fld.label, 'End Date');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel || 'End Date')}
                                </label>
                                <input type="text" class="preview-field-input" placeholder="${escapeHtml(fld.placeholder || '')}">
                                <div class="preview-field-subtext">${escapeHtml(fld.helpText || 'Click to view calendar - Timezone: India Standard Time (IST)')}</div>
                            </div>
                        `;
                        return;
                    }

                    // Cost to Attend
                    if (fld.variable === 'post_promo') {
                        const cleanLabel = getCleanLabel(fld.label, 'Cost to Attend');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel || 'Cost to Attend')}
                                </label>
                                <input type="text" class="preview-field-input" placeholder="${escapeHtml(fld.placeholder || '')}">
                            </div>
                        `;
                        return;
                    }

                    // External Web Link
                    if (fld.variable === 'post_url') {
                        const cleanLabel = getCleanLabel(fld.label, 'External Web Link');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel || 'External Web Link')}
                                </label>
                                <input type="text" class="preview-field-input" placeholder="${escapeHtml(fld.placeholder || '')}">
                                <div class="preview-field-subtext">${escapeHtml(fld.helpText || 'Input a Web URL that will link visitors to more details')}</div>
                            </div>
                        `;
                        return;
                    }

                    // Location / Google Map Card
                    if (fld.variable === 'map' || (fld.type === 'Custom HTML' && fld.label && fld.label.toLowerCase().includes('location suggest'))) {
                        html += `
                            <div class="event-map-wrapper">
                                <input type="text" class="event-map-search-input" value="Enter a location: 350 Fifth Avenue, New York, NY 10118">
                                <div class="event-map-view">
                                    <svg class="preview-map-svg" viewBox="0 0 600 200" preserveAspectRatio="none" style="position:absolute;top:0;left:0;width:100%;height:100%;">
                                        <!-- Ocean Background -->
                                        <rect width="100%" height="100%" fill="#a5c8eb"/>
                                        <!-- Arabian Peninsula -->
                                        <path d="M 0,0 L 95,0 Q 115,55 85,95 Q 50,115 0,105 Z" fill="#ebf0e6" stroke="#cbd5e1" stroke-width="0.5"/>
                                        <!-- Pakistan / Central Asia -->
                                        <path d="M 95,0 L 260,0 L 230,80 Q 180,95 140,115 L 105,75 Z" fill="#ebf0e6" stroke="#cbd5e1" stroke-width="0.5"/>
                                        <!-- India Subcontinent -->
                                        <path d="M 185,65 Q 235,45 315,55 L 325,95 Q 305,115 285,145 Q 265,190 245,210 Q 235,210 225,180 Q 205,150 175,115 Q 165,85 185,65 Z" fill="#e0ebd5" stroke="#cbd5e1" stroke-width="0.5"/>
                                        <!-- Sri Lanka -->
                                        <ellipse cx="265" cy="205" rx="5" ry="8" fill="#e0ebd5"/>
                                        <!-- Nepal / Bhutan / China border -->
                                        <path d="M 275,50 L 345,50 L 355,70 L 285,70 Z" fill="#ebf0e6" stroke="#cbd5e1" stroke-width="0.5"/>
                                        <!-- Bangladesh -->
                                        <path d="M 335,75 Q 355,80 350,110 Q 335,110 330,90 Z" fill="#e0ebd5" stroke="#cbd5e1" stroke-width="0.5"/>
                                        <!-- Myanmar & Southeast Asia -->
                                        <path d="M 365,65 L 455,55 L 475,155 Q 445,200 425,210 L 395,160 Q 375,120 355,100 Z" fill="#ebf0e6" stroke="#cbd5e1" stroke-width="0.5"/>
                                    </svg>
                                    <!-- Labels matching Screenshot 2 -->
                                    <div class="map-region-lbl map-lbl-uae">United Arab<br>Emirates</div>
                                    <div class="map-region-lbl map-lbl-oman">Oman</div>
                                    <div class="map-region-lbl map-lbl-arabian">Arabian<br>Sea</div>
                                    <div class="map-region-lbl map-lbl-india">India</div>
                                    <div class="map-region-lbl map-lbl-nepal">Nepal</div>
                                    <div class="map-region-lbl map-lbl-bhutan">Bhutan</div>
                                    <div class="map-region-lbl map-lbl-bangladesh">Bangladesh</div>
                                    <div class="map-region-lbl map-lbl-myanmar">Myanmar<br>(Burma)</div>
                                    <div class="map-region-lbl map-lbl-thailand">Thailand</div>
                                    <!-- Cities with dots -->
                                    <div class="map-city-lbl map-city-mumbai"><span class="map-dot"></span>Mumbai</div>
                                    <div class="map-city-lbl map-city-hyderabad"><span class="map-dot"></span>Hyderabad</div>
                                    <div class="map-city-lbl map-city-bengaluru"><span class="map-dot"></span>Bengaluru</div>
                                    <!-- Large Red Google Location Pin on Maharashtra/India -->
                                    <div class="event-map-pin">
                                        <svg viewBox="0 0 24 36" width="30" height="42">
                                            <defs>
                                                <filter id="event-map-pin-shadow" x="-30%" y="-10%" width="160%" height="160%">
                                                    <feDropShadow dx="0" dy="3" stdDeviation="2" flood-color="rgba(0,0,0,0.3)"/>
                                                </filter>
                                            </defs>
                                            <path d="M12 0C5.373 0 0 5.373 0 12c0 9 12 24 12 24s12-15 12-24c0-6.627-5.373-12-12-12z" fill="#ea4335" filter="url(#event-map-pin-shadow)"/>
                                            <circle cx="12" cy="12" r="5" fill="#c5221f"/>
                                            <circle cx="12" cy="12" r="3.2" fill="#ffffff"/>
                                        </svg>
                                    </div>
                                    <!-- Google Logo -->
                                    <div class="map-google-logo">
                                        <span style="color:#4285f4">G</span><span style="color:#ea4335">o</span><span style="color:#fbbc05">o</span><span style="color:#4285f4">g</span><span style="color:#34a853">l</span><span style="color:#ea4335">e</span>
                                    </div>
                                    <!-- Footer Attribution -->
                                    <div class="map-attribution-footer">
                                        <span>Keyboard shortcuts</span>
                                        <span>Map data ©2026 Google</span>
                                        <span>Terms</span>
                                    </div>
                                </div>
                            </div>
                        `;
                        return;
                    }

                    // Venue Name
                    if (fld.variable === 'post_venue') {
                        const cleanLabel = getCleanLabel(fld.label, 'Venue Name');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel || 'Venue Name')}
                                </label>
                                <input type="text" class="preview-field-input" placeholder="${escapeHtml(fld.placeholder || '')}">
                            </div>
                        `;
                        return;
                    }

                    // Hidden Fields (lat, lon): skip rendering in public preview
                    if (isHiddenOrHoneypotField(fld) || fld.variable === 'lat' || fld.variable === 'lon') {
                        return;
                    }

                    // Complete Address: Textarea
                    if (fld.variable === 'post_location') {
                        const cleanLabel = getCleanLabel(fld.label, 'Complete Address');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel || 'Complete Address')}
                                </label>
                                <textarea class="preview-field-textarea" style="height: 90px;" placeholder="${escapeHtml(fld.placeholder || '')}"></textarea>
                                <div class="preview-field-subtext">${escapeHtml(fld.helpText || '1234 Maple Drive, New York, NY, 00123')}</div>
                            </div>
                        `;
                        return;
                    }

                    // Smart Tags
                    if (fld.variable === 'post_tags') {
                        const cleanLabel = getCleanLabel(fld.label, 'Enter Smart Tags');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel || 'Enter Smart Tags')}
                                </label>
                                <input type="text" class="preview-field-input" placeholder="${escapeHtml(fld.placeholder || '')}">
                                <div class="preview-field-subtext">${escapeHtml(fld.helpText || 'Enter a comma-separated list of additional keywords for this post')}</div>
                            </div>
                        `;
                        return;
                    }

                    // Froala Rich Text Editor: Enter a Description (post_content)
                    if (fld.variable === 'post_content' || fld.type === 'Froala Text Editor - Image Upload') {
                        html += `
                            <div class="event-froala-wrap">
                                <div class="event-froala-toolbar">
                                    <button type="button" class="event-froala-btn" onclick="document.execCommand('undo')" title="Undo"><i class="fa-solid fa-rotate-left"></i></button>
                                    <button type="button" class="event-froala-btn" onclick="document.execCommand('redo')" title="Redo"><i class="fa-solid fa-rotate-right"></i></button>
                                    <div class="event-froala-sep"></div>
                                    <button type="button" class="event-froala-btn" onclick="document.execCommand('bold')" title="Bold"><i class="fa-solid fa-bold"></i></button>
                                    <button type="button" class="event-froala-btn" onclick="document.execCommand('italic')" title="Italic"><i class="fa-solid fa-italic"></i></button>
                                    <button type="button" class="event-froala-btn" onclick="document.execCommand('underline')" title="Underline"><i class="fa-solid fa-underline"></i></button>
                                    <div class="event-froala-sep"></div>
                                    <button type="button" class="event-froala-btn" title="Font Size"><span style="font-weight:700;font-size:12px;">AA</span> <i class="fa-solid fa-caret-down" style="font-size:9px;"></i></button>
                                    <button type="button" class="event-froala-btn" title="Paragraph Format"><i class="fa-solid fa-paragraph"></i> <i class="fa-solid fa-caret-down" style="font-size:9px;"></i></button>
                                    <div class="event-froala-sep"></div>
                                    <button type="button" class="event-froala-btn" title="Text Color"><i class="fa-solid fa-font"></i> <i class="fa-solid fa-caret-down" style="font-size:9px;"></i></button>
                                    <button type="button" class="event-froala-btn" title="Background Color"><i class="fa-solid fa-highlighter"></i> <i class="fa-solid fa-caret-down" style="font-size:9px;"></i></button>
                                    <div class="event-froala-sep"></div>
                                    <button type="button" class="event-froala-btn" title="Align"><i class="fa-solid fa-align-left"></i> <i class="fa-solid fa-caret-down" style="font-size:9px;"></i></button>
                                    <button type="button" class="event-froala-btn" onclick="document.execCommand('insertUnorderedList')" title="Bullet List"><i class="fa-solid fa-list-ul"></i></button>
                                    <button type="button" class="event-froala-btn" onclick="document.execCommand('insertOrderedList')" title="Numbered List"><i class="fa-solid fa-list-ol"></i></button>
                                    <div class="event-froala-sep"></div>
                                    <button type="button" class="event-froala-btn" title="Table"><i class="fa-solid fa-table"></i> <i class="fa-solid fa-caret-down" style="font-size:9px;"></i></button>
                                    <div class="event-froala-sep"></div>
                                    <button type="button" class="event-froala-btn" onclick="document.execCommand('insertHorizontalRule')" title="Horizontal Line"><i class="fa-solid fa-minus"></i></button>
                                    <button type="button" class="event-froala-btn" onclick="showToast('Insert Link dialog')" title="Insert Link"><i class="fa-solid fa-link"></i></button>
                                    <button type="button" class="event-froala-btn" onclick="showToast('Upload Image dialog')" title="Insert Image"><i class="fa-regular fa-image"></i></button>
                                    <button type="button" class="event-froala-btn" onclick="showToast('Insert Video dialog')" title="Insert Video"><i class="fa-solid fa-video"></i></button>
                                    <button type="button" class="event-froala-btn" onclick="showToast('Embed options')" title="Share"><i class="fa-solid fa-share-nodes"></i></button>
                                    <button type="button" class="event-froala-btn" onclick="showToast('Code View toggled')" title="Code View"><i class="fa-solid fa-code"></i></button>
                                </div>
                                <div contenteditable="true" class="event-froala-content" id="froalaPreviewEditor" placeholder="Type Something" oninput="updateEditorCharCount(this)"></div>
                                <div class="event-froala-status" id="froalaCharCount">Characters: 0</div>
                            </div>
                        `;
                        return;
                    }

                    // Submit Form Button
                    if (fld.type === 'Submit Form Button') {
                        const cleanLabel = getCleanLabel(fld.label, 'Save Changes');
                        html += `
                            <button type="button" class="btn-event-preview-save" onclick="saveActiveFormChanges()">
                                ${escapeHtml(cleanLabel || 'Save Changes')}
                            </button>
                        `;
                        return;
                    }

                    // Generic fallback for any dynamically added field
                    if (fld.type === 'Custom HTML' || (fld.label && fld.label.includes('widget='))) {
                        return;
                    }
                    const cleanLabel = getCleanLabel(fld.label, fld.placeholder || 'Field');
                    const cleanPlaceholder = getCleanPlaceholder(fld.placeholder, fld.label);

                    html += `
                        <div class="preview-field-group">
                            <label class="preview-field-label">
                                ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel)}
                            </label>
                            ${renderGenericFieldInput(fld, cleanPlaceholder, cleanLabel)}
                            ${fld.helpText ? `<div class="preview-field-subtext">${escapeHtml(fld.helpText)}</div>` : ''}
                        </div>
                    `;
                });
            } else if (activeFormId === 32 || activeFormId === 25) {
                // Form 25: Feature - Properties (Exact Match to Screenshots 1-5)
                activeFormFields.forEach((fld, idx) => {
                    // Skip fields with inputView turned off in display settings
                    if (fld.display && fld.display.inputView === false) return;

                    // Check if Section Title
                    if (fld.type === 'Section Title') {
                        const sLabel = getCleanLabel(fld.label, 'Section Heading');
                        html += `<div class="preview-section-heading">${escapeHtml(sLabel)}</div>`;
                        return;
                    }

                    // Custom HTML - Feature Image Upload widget: in screenshot 1, no visible box is rendered
                    if (fld.variable === 'widget_bootstrap_theme_group_post_' || (fld.type === 'Custom HTML' && fld.label && fld.label.toLowerCase().includes('feature image upload'))) {
                        return;
                    }

                    // Yes or No - Publish?
                    if (fld.variable === 'group_status' || (fld.type === 'Yes or No' && fld.label && fld.label.toLowerCase().includes('publish'))) {
                        const pubLabel = getCleanLabel(fld.label, 'Publish?');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(pubLabel)}
                                </label>
                                <div class="preview-radio-options">
                                    <label class="preview-radio-item">
                                        <input type="radio" name="preview_publish_status" value="1" checked>
                                        <span>Yes</span>
                                    </label>
                                    <label class="preview-radio-item">
                                        <input type="radio" name="preview_publish_status" value="0">
                                        <span>No</span>
                                    </label>
                                </div>
                            </div>
                        `;
                        return;
                    }

                    // Title (group_name)
                    if (fld.variable === 'group_name' || (fld.type === 'Text - Single Line' && fld.label && fld.label.toLowerCase().includes('title'))) {
                        const cleanLabel = getCleanLabel(fld.label, 'Title');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel)}
                                </label>
                                <input type="text" class="preview-field-input" placeholder="${escapeHtml(fld.placeholder || '')}">
                            </div>
                        `;
                        return;
                    }

                    // Status (property_status)
                    if (fld.variable === 'property_status' || (fld.type === 'Dropdown List' && fld.label && fld.label.toLowerCase().includes('status'))) {
                        const cleanLabel = getCleanLabel(fld.label, 'Status');
                        const opts = (fld.options && fld.options.length > 0) ? fld.options : [
                            { label: 'For Rent', value: 'For Rent' },
                            { label: 'For Sale', value: 'For Sale' },
                            { label: 'Rented', value: 'Rented' },
                            { label: 'Sold', value: 'Sold' }
                        ];
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel)}
                                </label>
                                <select class="preview-field-select">
                                    ${opts.map((opt, i) => `<option value="${escapeHtml(opt.value)}" ${i === 0 ? 'selected' : ''}>${escapeHtml(opt.label)}</option>`).join('')}
                                </select>
                            </div>
                        `;
                        return;
                    }

                    // Google Location Suggest / Map Card
                    if (fld.variable === 'map' || (fld.type === 'Custom HTML' && fld.label && fld.label.toLowerCase().includes('location suggest'))) {
                        html += `
                            <div class="event-map-wrapper">
                                <input type="text" class="event-map-search-input" value="Enter a location: 350 Fifth Avenue, New York, NY 10118">
                                <div class="event-map-view">
                                    <svg class="preview-map-svg" viewBox="0 0 600 200" preserveAspectRatio="none" style="position:absolute;top:0;left:0;width:100%;height:100%;">
                                        <rect width="100%" height="100%" fill="#a5c8eb"/>
                                        <path d="M 0,0 L 95,0 Q 115,55 85,95 Q 50,115 0,105 Z" fill="#ebf0e6" stroke="#cbd5e1" stroke-width="0.5"/>
                                        <path d="M 95,0 L 260,0 L 230,80 Q 180,95 140,115 L 105,75 Z" fill="#ebf0e6" stroke="#cbd5e1" stroke-width="0.5"/>
                                        <path d="M 185,65 Q 235,45 315,55 L 325,95 Q 305,115 285,145 Q 265,190 245,210 Q 235,210 225,180 Q 205,150 175,115 Q 165,85 185,65 Z" fill="#e0ebd5" stroke="#cbd5e1" stroke-width="0.5"/>
                                        <ellipse cx="265" cy="205" rx="5" ry="8" fill="#e0ebd5"/>
                                        <path d="M 275,50 L 345,50 L 355,70 L 285,70 Z" fill="#ebf0e6" stroke="#cbd5e1" stroke-width="0.5"/>
                                        <path d="M 335,75 Q 355,80 350,110 Q 335,110 330,90 Z" fill="#e0ebd5" stroke="#cbd5e1" stroke-width="0.5"/>
                                        <path d="M 365,65 L 455,55 L 475,155 Q 445,200 425,210 L 395,160 Q 375,120 355,100 Z" fill="#ebf0e6" stroke="#cbd5e1" stroke-width="0.5"/>
                                    </svg>
                                    <div class="map-region-lbl map-lbl-uae">United Arab<br>Emirates</div>
                                    <div class="map-region-lbl map-lbl-oman">Oman</div>
                                    <div class="map-region-lbl map-lbl-arabian">Arabian<br>Sea</div>
                                    <div class="map-region-lbl map-lbl-india">India</div>
                                    <div class="map-region-lbl map-lbl-nepal">Nepal</div>
                                    <div class="map-region-lbl map-lbl-bhutan">Bhutan</div>
                                    <div class="map-region-lbl map-lbl-bangladesh">Bangladesh</div>
                                    <div class="map-region-lbl map-lbl-myanmar">Myanmar<br>(Burma)</div>
                                    <div class="map-region-lbl map-lbl-thailand">Thailand</div>
                                    <div class="map-city-lbl map-city-mumbai"><span class="map-dot"></span>Mumbai</div>
                                    <div class="map-city-lbl map-city-hyderabad"><span class="map-dot"></span>Hyderabad</div>
                                    <div class="map-city-lbl map-city-bengaluru"><span class="map-dot"></span>Bengaluru</div>
                                    <div class="event-map-pin">
                                        <svg viewBox="0 0 24 36" width="30" height="42">
                                            <defs>
                                                <filter id="event-map-pin-shadow-prop" x="-30%" y="-10%" width="160%" height="160%">
                                                    <feDropShadow dx="0" dy="3" stdDeviation="2" flood-color="rgba(0,0,0,0.3)"/>
                                                </filter>
                                            </defs>
                                            <path d="M12 0C5.373 0 0 5.373 0 12c0 9 12 24 12 24s12-15 12-24c0-6.627-5.373-12-12-12z" fill="#ea4335" filter="url(#event-map-pin-shadow-prop)"/>
                                            <circle cx="12" cy="12" r="5" fill="#c5221f"/>
                                            <circle cx="12" cy="12" r="3.2" fill="#ffffff"/>
                                        </svg>
                                    </div>
                                    <div class="map-google-logo">
                                        <span style="color:#4285f4">G</span><span style="color:#ea4335">o</span><span style="color:#fbbc05">o</span><span style="color:#4285f4">g</span><span style="color:#34a853">l</span><span style="color:#ea4335">e</span>
                                    </div>
                                    <div class="map-attribution-footer">
                                        <span>Keyboard shortcuts</span>
                                        <span>Map data ©2026 Google</span>
                                        <span>Terms</span>
                                    </div>
                                </div>
                            </div>
                        `;
                        return;
                    }

                    // Hidden Fields (lat, lon)
                    if (isHiddenOrHoneypotField(fld) || fld.variable === 'lat' || fld.variable === 'lon') {
                        return;
                    }

                    // Complete Address (post_location)
                    if (fld.variable === 'post_location') {
                        const cleanLabel = getCleanLabel(fld.label, 'Complete Address');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel)}
                                </label>
                                <textarea class="preview-field-textarea" style="height: 80px;" placeholder="${escapeHtml(fld.placeholder || '')}"></textarea>
                                <div class="preview-field-subtext">${escapeHtml(fld.helpText || '1234 Maple Drive, New York, NY, 00123')}</div>
                            </div>
                        `;
                        return;
                    }

                    // Price Field (post_promo)
                    if (fld.variable === 'post_promo' || fld.type === 'Price Field') {
                        const cleanLabel = getCleanLabel(fld.label, 'Price');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel)}
                                </label>
                                <input type="text" class="preview-field-input" placeholder="${escapeHtml(fld.placeholder || '₹')}">
                            </div>
                        `;
                        return;
                    }

                    // Type of Property (property_type)
                    if (fld.variable === 'property_type') {
                        const cleanLabel = getCleanLabel(fld.label, 'Type of Property');
                        const opts = (fld.options && fld.options.length > 0) ? fld.options : [
                            { label: 'House', value: 'House' },
                            { label: 'Condo', value: 'Condo' },
                            { label: 'Townhouse', value: 'Townhouse' },
                            { label: 'Multi-Family', value: 'Multi-Family' },
                            { label: 'Commercial', value: 'Commercial' },
                            { label: 'Land', value: 'Land' }
                        ];
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel)}
                                </label>
                                <select class="preview-field-select">
                                    ${opts.map((opt, i) => `<option value="${escapeHtml(opt.value)}" ${i === 0 ? 'selected' : ''}>${escapeHtml(opt.label)}</option>`).join('')}
                                </select>
                            </div>
                        `;
                        return;
                    }

                    // Beds (property_beds)
                    if (fld.variable === 'property_beds') {
                        const cleanLabel = getCleanLabel(fld.label, 'Beds:');
                        const opts = (fld.options && fld.options.length > 0) ? fld.options : [
                            { label: '0', value: '0' },
                            { label: '1', value: '1' },
                            { label: '2', value: '2' },
                            { label: '3', value: '3' },
                            { label: '4', value: '4' },
                            { label: '5', value: '5' }
                        ];
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    <i class="fa-solid fa-bed" style="margin-right: 6px; color: #555;"></i>
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel)}
                                </label>
                                <select class="preview-field-select">
                                    ${opts.map((opt, i) => `<option value="${escapeHtml(opt.value)}" ${i === 0 ? 'selected' : ''}>${escapeHtml(opt.label)}</option>`).join('')}
                                </select>
                            </div>
                        `;
                        return;
                    }

                    // Baths (property_baths)
                    if (fld.variable === 'property_baths') {
                        const cleanLabel = getCleanLabel(fld.label, 'Baths:');
                        const opts = (fld.options && fld.options.length > 0) ? fld.options : [
                            { label: '0', value: '0' },
                            { label: '1', value: '1' },
                            { label: '1.5', value: '1.5' },
                            { label: '2', value: '2' },
                            { label: '2.5', value: '2.5' },
                            { label: '3', value: '3' }
                        ];
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    <i class="fa-solid fa-bath" style="margin-right: 6px; color: #555;"></i>
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel)}
                                </label>
                                <select class="preview-field-select">
                                    ${opts.map((opt, i) => `<option value="${escapeHtml(opt.value)}" ${i === 0 ? 'selected' : ''}>${escapeHtml(opt.label)}</option>`).join('')}
                                </select>
                            </div>
                        `;
                        return;
                    }

                    // Sqft (property_sqr_feet)
                    if (fld.variable === 'property_sqr_feet' || fld.type === 'Number - Integer Only') {
                        const cleanLabel = getCleanLabel(fld.label, 'Sqft:');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    <i class="fa-solid fa-vector-square" style="margin-right: 6px; color: #555;"></i>
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel)}
                                </label>
                                <input type="text" class="preview-field-input" placeholder="${escapeHtml(fld.placeholder || '')}">
                            </div>
                        `;
                        return;
                    }

                    // Year Built (year_built)
                    if (fld.variable === 'year_built') {
                        const cleanLabel = getCleanLabel(fld.label, 'Year Built');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel)}
                                </label>
                                <input type="text" class="preview-field-input" placeholder="${escapeHtml(fld.placeholder || '')}">
                            </div>
                        `;
                        return;
                    }

                    // External Web Link (post_link)
                    if (fld.variable === 'post_link' || (fld.type === 'Website URL' && fld.label && fld.label.toLowerCase().includes('external_link'))) {
                        const cleanLabel = getCleanLabel(fld.label, 'External Web Link');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">
                                    ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel)}
                                </label>
                                <input type="url" class="preview-field-input" placeholder="${escapeHtml(fld.placeholder || '')}">
                                <div class="preview-field-subtext">${escapeHtml(fld.helpText || 'Input a Web URL that will link visitors to more details')}</div>
                            </div>
                        `;
                        return;
                    }

                    // Froala Text Editor (group_desc)
                    if (fld.variable === 'group_desc' || fld.type === 'Froala Text Editor - Image Upload') {
                        html += `
                            <div class="event-froala-wrap">
                                <div class="event-froala-toolbar">
                                    <button type="button" class="event-froala-btn" onclick="document.execCommand('undo')" title="Undo"><i class="fa-solid fa-rotate-left"></i></button>
                                    <button type="button" class="event-froala-btn" onclick="document.execCommand('redo')" title="Redo"><i class="fa-solid fa-rotate-right"></i></button>
                                    <div class="event-froala-sep"></div>
                                    <button type="button" class="event-froala-btn" onclick="document.execCommand('bold')" title="Bold"><i class="fa-solid fa-bold"></i></button>
                                    <button type="button" class="event-froala-btn" onclick="document.execCommand('italic')" title="Italic"><i class="fa-solid fa-italic"></i></button>
                                    <button type="button" class="event-froala-btn" onclick="document.execCommand('underline')" title="Underline"><i class="fa-solid fa-underline"></i></button>
                                    <div class="event-froala-sep"></div>
                                    <button type="button" class="event-froala-btn" title="Font Size"><span style="font-weight:700;font-size:12px;">AA</span> <i class="fa-solid fa-caret-down" style="font-size:9px;"></i></button>
                                    <button type="button" class="event-froala-btn" title="Paragraph Format"><i class="fa-solid fa-paragraph"></i> <i class="fa-solid fa-caret-down" style="font-size:9px;"></i></button>
                                    <div class="event-froala-sep"></div>
                                    <button type="button" class="event-froala-btn" title="Text Color"><i class="fa-solid fa-font"></i> <i class="fa-solid fa-caret-down" style="font-size:9px;"></i></button>
                                    <button type="button" class="event-froala-btn" title="Background Color"><i class="fa-solid fa-highlighter"></i> <i class="fa-solid fa-caret-down" style="font-size:9px;"></i></button>
                                    <div class="event-froala-sep"></div>
                                    <button type="button" class="event-froala-btn" title="Align"><i class="fa-solid fa-align-left"></i> <i class="fa-solid fa-caret-down" style="font-size:9px;"></i></button>
                                    <button type="button" class="event-froala-btn" onclick="document.execCommand('insertUnorderedList')" title="Bullet List"><i class="fa-solid fa-list-ul"></i></button>
                                    <button type="button" class="event-froala-btn" onclick="document.execCommand('insertOrderedList')" title="Numbered List"><i class="fa-solid fa-list-ol"></i></button>
                                    <div class="event-froala-sep"></div>
                                    <button type="button" class="event-froala-btn" title="Table"><i class="fa-solid fa-table"></i> <i class="fa-solid fa-caret-down" style="font-size:9px;"></i></button>
                                    <div class="event-froala-sep"></div>
                                    <button type="button" class="event-froala-btn" onclick="document.execCommand('insertHorizontalRule')" title="Horizontal Line"><i class="fa-solid fa-minus"></i></button>
                                    <button type="button" class="event-froala-btn" onclick="showToast('Insert Link dialog')" title="Insert Link"><i class="fa-solid fa-link"></i></button>
                                    <button type="button" class="event-froala-btn" onclick="showToast('Upload Image dialog')" title="Insert Image"><i class="fa-regular fa-image"></i></button>
                                    <button type="button" class="event-froala-btn" onclick="showToast('Insert Video dialog')" title="Insert Video"><i class="fa-solid fa-video"></i></button>
                                    <button type="button" class="event-froala-btn" onclick="showToast('Embed options')" title="Share"><i class="fa-solid fa-share-nodes"></i></button>
                                    <button type="button" class="event-froala-btn" onclick="showToast('Code View toggled')" title="Code View"><i class="fa-solid fa-code"></i></button>
                                </div>
                                <div contenteditable="true" class="event-froala-content" id="froalaPreviewEditor" placeholder="Type Something" oninput="updateEditorCharCount(this)"></div>
                                <div class="event-froala-status" id="froalaCharCount">Characters: 0</div>
                            </div>
                        `;
                        return;
                    }

                    // Submit Form Button
                    if (fld.type === 'Submit Form Button') {
                        const cleanLabel = getCleanLabel(fld.label, 'Save Changes');
                        html += `
                            <button type="button" class="btn-event-preview-save" onclick="saveActiveFormChanges()">
                                ${escapeHtml(cleanLabel || 'Save Changes')}
                            </button>
                        `;
                        return;
                    }

                    // Generic fallback for any dynamically added field
                    if (fld.type === 'Custom HTML' || (fld.label && fld.label.includes('widget='))) {
                        return;
                    }
                    const cleanLabel = getCleanLabel(fld.label, fld.placeholder || 'Field');
                    const cleanPlaceholder = getCleanPlaceholder(fld.placeholder, fld.label);

                    html += `
                        <div class="preview-field-group">
                            <label class="preview-field-label">
                                ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel)}
                            </label>
                            ${renderGenericFieldInput(fld, cleanPlaceholder, cleanLabel)}
                            ${fld.helpText ? `<div class="preview-field-subtext">${escapeHtml(fld.helpText)}</div>` : ''}
                        </div>
                    `;
                });
            } else if ([33, 23, 30, 64].includes(Number(activeFormId))) {
                // Form 33/23/30/64: Website - Lead Form - Get Matched (Dynamic rendering from activeFormFields)
                activeFormFields.forEach(fld => {
                    // Skip fields with inputView turned off in display settings
                    if (fld.display && fld.display.inputView === false) return;

                    // Skip honeypot and hidden fields
                    if (fld.type === 'Security - Honeypot Field' || fld.type === 'HoneyPot' || fld.type === 'Hidden Field' || fld.type === 'Hidden' || fld.variable === 'bd_hpc') return;
                    if (['additional_replies', 'url_from', 'lead_notes', 'changeactionform'].includes(fld.variable)) return;

                    // ReCaptcha in preview
                    if (fld.type === 'Security - Google reCaptcha' || fld.type === 'ReCaptcha' || fld.variable === 'recaptcha') {
                        html += `
                            <div class="preview-field-group" style="margin-bottom: 14px;">
                                ${renderGenericFieldInput(fld, '', '')}
                            </div>
                        `;
                        return;
                    }

                    // Section Title
                    if (fld.type === 'Section Title' || fld.type === 'HTML') {
                        const cleanHeading = getCleanLabel(fld.label, 'Section Title');
                        html += `
                            <div class="preview-section-title-wrap" style="margin-top: 18px; margin-bottom: 10px;">
                                <h3 class="preview-section-title" style="font-size: 16px; font-weight: 700; color: #1e293b; margin: 0; line-height: 1.4; border-bottom: 1px solid #e2e8f0; padding-bottom: 6px;">
                                    ${escapeHtml(cleanHeading)}
                                </h3>
                            </div>
                        `;
                        return;
                    }

                    // GDPR Consent Checkbox
                    if (fld.variable === 'user_consent_gdpr' || (fld.label && fld.label.toLowerCase().includes('consent'))) {
                        html += `
                            <div class="preview-gdpr-box">
                                <input type="checkbox" id="preview_gdpr_check">
                                <label for="preview_gdpr_check">
                                    * I understand that information I enter will be stored and shared with relevant members of the site and that I may be contacted by these members and/or the admin of the website.
                                </label>
                            </div>
                        `;
                        return;
                    }

                    // Send Message Submit Button
                    if (fld.type === 'Submit Form Button' || fld.variable === 'savebutton') {
                        const cleanBtnLabel = getCleanLabel(fld.label, 'Send Message');
                        html += `
                            <button type="button" class="btn-preview-send-message" onclick="testActivePreviewSubmit(event)">
                                ${escapeHtml(cleanBtnLabel || 'Send Message')}
                            </button>
                        `;
                        return;
                    }

                    // Map Widget
                    if (fld.variable === 'widget_map' || (fld.label && fld.label.toLowerCase().includes('map'))) {
                        html += `
                            <!-- Wadgaon Google Map Card -->
                            <div class="preview-map-card">
                                <div class="preview-map-canvas">
                                    <svg class="preview-map-svg" viewBox="0 0 400 210" preserveAspectRatio="none">
                                        <rect width="100%" height="100%" fill="#e8f0e6"/>
                                        <path d="M 0 0 L 140 0 L 110 80 L 0 60 Z" fill="#ebf3eb"/>
                                        <path d="M 230 0 L 400 0 L 400 110 L 250 70 Z" fill="#ebf3eb"/>
                                        <path d="M 260 130 L 400 120 L 400 210 L 210 210 Z" fill="#ebf3eb"/>
                                        <path d="M 0 110 Q 180 120 400 105" stroke="#cbd5e1" stroke-width="8" fill="none" stroke-linecap="round" style="stroke-opacity: 0.6;"/>
                                        <path d="M 0 110 Q 180 120 400 105" stroke="#ffffff" stroke-width="5" fill="none" stroke-linecap="round"/>
                                        <path d="M 180 0 Q 185 100 195 210" stroke="#cbd5e1" stroke-width="6" fill="none" stroke-linecap="round" style="stroke-opacity: 0.5;"/>
                                        <path d="M 180 0 Q 185 100 195 210" stroke="#ffffff" stroke-width="4" fill="none" stroke-linecap="round"/>
                                        <path d="M 30 210 L 110 120 L 195 60 L 310 0" stroke="#a3b8cc" stroke-width="8" fill="none" stroke-linecap="round"/>
                                        <path d="M 30 210 L 110 120 L 195 60 L 310 0" stroke="#38bdf8" stroke-width="5" fill="none" stroke-linecap="round"/>
                                        <path d="M 110 120 L 150 160" stroke="#ffffff" stroke-width="3" fill="none"/>
                                        <path d="M 195 60 L 270 80" stroke="#ffffff" stroke-width="3" fill="none"/>
                                        <path d="M 270 80 L 340 65" stroke="#ffffff" stroke-width="3" fill="none"/>
                                    </svg>
                                    <div class="map-shield-247a">247A</div>
                                    <div class="map-lbl map-lbl-amba"><i class="fa-solid fa-leaf" style="color: #16a34a; font-size: 8px; margin-right: 3px;"></i>Amba Farm</div>
                                    <div class="map-lbl map-lbl-bsnl"><i class="fa-solid fa-store" style="color: #64748b; font-size: 8px; margin-right: 3px;"></i>BSNL Store</div>
                                    <div class="map-lbl map-lbl-bhadriya">Bhadriya</div>
                                    <div class="map-lbl map-lbl-hanuman">Hanuman Man...</div>
                                    <div class="map-town-center">
                                        <div class="map-town-en">Wadgaon</div>
                                        <div class="map-town-hi">वडगांव</div>
                                    </div>
                                    <div class="map-pin-marker">
                                        <svg viewBox="0 0 24 36" width="34" height="46">
                                            <defs>
                                                <filter id="pin-shadow-wad" x="-30%" y="-10%" width="160%" height="160%">
                                                    <feDropShadow dx="0" dy="3" stdDeviation="2" flood-color="rgba(0,0,0,0.3)"/>
                                                </filter>
                                            </defs>
                                            <path d="M12 0C5.373 0 0 5.373 0 12c0 9 12 24 12 24s12-15 12-24c0-6.627-5.373-12-12-12z" fill="#ea4335" filter="url(#pin-shadow-wad)"/>
                                            <circle cx="12" cy="12" r="5" fill="#c5221f"/>
                                            <circle cx="12" cy="12" r="3.2" fill="#ffffff"/>
                                        </svg>
                                    </div>
                                    <div class="map-google-logo">
                                        <span style="color:#4285f4">G</span><span style="color:#ea4335">o</span><span style="color:#fbbc05">o</span><span style="color:#4285f4">g</span><span style="color:#34a853">l</span><span style="color:#ea4335">e</span>
                                    </div>
                                    <div class="map-attribution-footer">
                                        <span>Keyboard shortcuts</span>
                                        <span>Map data ©2026 Google</span>
                                        <span>Terms</span>
                                        <span>Report a map error</span>
                                    </div>
                                </div>
                            </div>
                        `;
                        return;
                    }

                    // Category Select Widget (renders Select Top Category matching BD Screenshot)
                    if (fld.variable === 'widget_category_selects' || fld.variable === 'widget_categories' || (fld.label && fld.label.includes('Category Dropdowns'))) {
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label"><span class="preview-req-star">*</span> Select Top Category</label>
                                <select class="preview-field-select" name="top_id">
                                    <option selected>Select Top Category</option>
                                    <option>Aari & Zardozi Embroidery</option>
                                    <option>Boutique & Tailor Directory</option>
                                    <option>Fashion Design & Couture</option>
                                </select>
                            </div>
                        `;
                        return;
                    }

                    // Custom HTML / widgets
                    // Help Alert Box (Tip)
                    if (fld.type === 'Help Alert Box' || fld.type === 'Tip') {
                        let rawTip = (fld.helpText && fld.helpText.trim()) ? fld.helpText.trim()
                            : ((fld.label && fld.label.trim()) ? fld.label.trim()
                            : ((fld.placeholder && fld.placeholder.trim()) ? fld.placeholder.trim() : ''));
                        if (rawTip && window.bdWebsiteLabels) {
                            rawTip = rawTip.replace(/%%%([a-zA-Z0-9_]+)%%%/g, function(m, k) {
                                return window.bdWebsiteLabels[k.toLowerCase()] || m;
                            });
                        }
                        const tipText = rawTip ? (rawTip.includes('%%%') ? getCleanLabel(rawTip, rawTip) : rawTip) : 'Helpful information for this section.';
                        html += `
                            <div class="preview-help-alert-box" role="alert" style="display:flex;align-items:flex-start;gap:10px;background-color:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;border-radius:6px;padding:12px 14px;margin-bottom:14px;font-size:13px;line-height:1.5;">
                                <i class="fa-solid fa-circle-info" style="margin-top:3px;font-size:14px;flex-shrink:0;"></i>
                                <div>${escapeHtml(tipText)}</div>
                            </div>
                        `;
                        return;
                    }

                    if (fld.type === 'Custom HTML' || fld.type === 'Custom') {
                        if (fld.label && !fld.label.startsWith('[widget=') && fld.label.includes('<')) {
                            html += `<div class="preview-custom-html" style="margin-bottom: 14px;">${fld.label}</div>`;
                        }
                        return;
                    }
                    if (fld.label && fld.label.startsWith('[widget=')) return;

                    // Category selects
                    if (fld.variable === 'top_id') {
                        const cleanLabel = getCleanLabel(fld.label, 'Select Top Category');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel)}</label>
                                <select class="preview-field-select" name="top_id">
                                    <option selected>Aari & Zardozi Embroidery</option>
                                    <option>Boutique & Tailor Directory</option>
                                    <option>Fashion Design & Couture</option>
                                </select>
                            </div>
                        `;
                        return;
                    }
                    if (fld.variable === 'sub_id') {
                        const cleanLabel = getCleanLabel(fld.label, 'Select Sub Category');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel)}</label>
                                <select class="preview-field-select" name="sub_id">
                                    <option selected>Select an Option</option>
                                    <option>Bridal Wear Work</option>
                                    <option>Hand Embroidery</option>
                                    <option>Zari Work</option>
                                </select>
                            </div>
                        `;
                        return;
                    }
                    if (fld.variable === 'sub_sub_id') {
                        const cleanLabel = getCleanLabel(fld.label, 'Additional Options');
                        html += `
                            <div class="preview-field-group">
                                <label class="preview-field-label">${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel)}</label>
                                <select class="preview-field-select" name="sub_sub_id">
                                    <option selected>Select an Option</option>
                                    <option>Fast Delivery</option>
                                    <option>Home Measurement</option>
                                </select>
                            </div>
                        `;
                        return;
                    }

                    // Generic Dynamic Fields
                    const cleanLabel = getCleanLabel(fld.label, fld.placeholder || fld.variable || 'Field');
                    const cleanPlaceholder = getCleanPlaceholder(fld.placeholder, fld.label);

                    html += `
                        <div class="preview-field-group">
                            <label class="preview-field-label">
                                ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel)}
                            </label>
                            ${renderGenericFieldInput(fld, cleanPlaceholder, cleanLabel)}
                            ${fld.helpText ? `<div class="preview-field-subtext">${escapeHtml(fld.helpText)}</div>` : ''}
                        </div>
                    `;
                });
            } else if (typeof task9CustomQuotePreviewHtml !== 'undefined' && task9CustomQuotePreviewHtml && (activeFormId === 107 || activeFormFields.some(f => (f.variable || '') === 'quote_request_widget' || (f.label || '').trim().toLowerCase() === '[widget=quote-request-form]'))) {
                html = task9CustomQuotePreviewHtml;
            } else {
                // Generic Form Preview Fallback (Contact Us & all other forms)
                activeFormFields.forEach(fld => {
                    // Skip fields with inputView turned off in display settings
                    if (fld.display && fld.display.inputView === false) return;

                    // Skip hidden and security fields (Honeypot, ReCaptcha, Hidden) in Admin Form Preview matching Brilliant Directories Screenshots 2 & 3
                    if (fld.type === 'Security - Honeypot Field' || fld.type === 'HoneyPot' || fld.type === 'Hidden Field' || fld.type === 'Hidden' || fld.variable === 'bd_hpc' || fld.type === 'Security - Google reCaptcha' || fld.type === 'ReCaptcha' || fld.variable === 'recaptcha') return;

                    // Section Title
                    if (fld.type === 'Section Title' || fld.type === 'HTML') {
                        const cleanHeading = getCleanLabel(fld.label, 'Form Title');
                        html += `
                            <div class="preview-section-title-wrap" style="margin-top: 4px; margin-bottom: 16px;">
                                <h3 class="preview-section-title" style="font-size: 20px; font-weight: 700; color: #1e293b; margin: 0; line-height: 1.3;">
                                    ${escapeHtml(cleanHeading)}
                                </h3>
                            </div>
                        `;
                        return;
                    }

                    // Help Alert Box (Tip)
                    if (fld.type === 'Help Alert Box' || fld.type === 'Tip') {
                        let rawTip = (fld.helpText && fld.helpText.trim()) ? fld.helpText.trim()
                            : ((fld.label && fld.label.trim()) ? fld.label.trim()
                            : ((fld.placeholder && fld.placeholder.trim()) ? fld.placeholder.trim() : ''));
                        if (rawTip && window.bdWebsiteLabels) {
                            rawTip = rawTip.replace(/%%%([a-zA-Z0-9_]+)%%%/g, function(m, k) {
                                return window.bdWebsiteLabels[k.toLowerCase()] || m;
                            });
                        }
                        const tipText = rawTip ? (rawTip.includes('%%%') ? getCleanLabel(rawTip, rawTip) : rawTip) : 'Helpful information for this section.';
                        html += `
                            <div class="preview-help-alert-box" role="alert" style="display:flex;align-items:flex-start;gap:10px;background-color:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;border-radius:6px;padding:12px 14px;margin-bottom:14px;font-size:13px;line-height:1.5;">
                                <i class="fa-solid fa-circle-info" style="margin-top:3px;font-size:14px;flex-shrink:0;"></i>
                                <div>${escapeHtml(tipText)}</div>
                            </div>
                        `;
                        return;
                    }

                    if (fld.type === 'Custom HTML' || fld.type === 'Custom') {
                        if (fld.variable === 'user_consent_gdpr' || (fld.label && fld.label.toLowerCase().includes('consent'))) {
                            html += `
                                <div class="preview-gdpr-box">
                                    <input type="checkbox" id="preview_gdpr_check">
                                    <label for="preview_gdpr_check">
                                        * I understand that all information I enter here will be stored on the website, but will not be publicly visible nor searchable, except for by the Administrators of the website. I understand that I may be contacted by the Administrator of the website.
                                    </label>
                                </div>
                            `;
                            return;
                        }
                        if (fld.label && !fld.label.startsWith('[widget=') && fld.label.includes('<')) {
                            html += `<div class="preview-custom-html" style="margin-bottom: 14px;">${fld.label}</div>`;
                        }
                        return;
                    }

                    if (fld.type === 'Submit Form Button' || fld.variable === 'savebutton') {
                        const cleanBtnLabel = getCleanLabel(fld.label, 'Submit Message');
                        html += `
                            <button type="button" class="btn-preview-send-message" onclick="testActivePreviewSubmit(event)">
                                ${escapeHtml(cleanBtnLabel || 'Submit Message')}
                            </button>
                        `;
                        return;
                    }

                    const cleanLabel = getCleanLabel(fld.label, fld.placeholder, fld.type);
                    const cleanPlaceholder = getCleanPlaceholder(fld.placeholder, fld.label);

                    html += `
                        <div class="preview-field-group">
                            <label class="preview-field-label">
                                ${fld.required ? '<span class="preview-req-star">*</span>' : ''} ${escapeHtml(cleanLabel)}
                            </label>
                            ${renderGenericFieldInput(fld, cleanPlaceholder, cleanLabel)}
                            ${fld.helpText ? `<div class="preview-field-subtext">${escapeHtml(fld.helpText)}</div>` : ''}
                        </div>
                    `;
                });
            }

            container.innerHTML = html;
            const qrfPreviewForm = container.querySelector('.qrf-form');
            if (qrfPreviewForm) {
                qrfPreviewForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                });
            }
        }

        // Backwards compatibility alias
        function renderForm22Preview() {
            renderActiveFormPreview();
        }

        // Test Preview Submit with Field Validation
        function testActivePreviewSubmit(event) {
            if (event && event.preventDefault) event.preventDefault();
            const container = document.getElementById('previewFieldsContainer');
            if (!container) return true;

            let errors = [];
            let firstInvalidEl = null;

            // Reset previous highlights
            container.querySelectorAll('.preview-field-input, .preview-field-textarea, .member-input-field, .event-form-input, .prop-form-input').forEach(el => {
                el.style.borderColor = '';
            });

            activeFormFields.forEach(fld => {
                if (['Custom HTML', 'Security - Honeypot Field', 'Submit Form Button', 'Section Title', 'Help Alert Box'].includes(fld.type)) {
                    return;
                }

                const inputEl = container.querySelector(`[data-field-id="${fld.id}"]`) || container.querySelector(`[name="${fld.variable}"]`);
                const val = inputEl ? inputEl.value.trim() : '';
                const fLabel = fld.label ? fld.label.replace(/^[*%\s]+|[%*]+$/g, '').trim() : (fld.variable || 'Field');

                if (fld.required && val === '') {
                    errors.push(`Field "${fLabel}" is required.`);
                    if (inputEl) {
                        inputEl.style.borderColor = '#ef4444';
                        if (!firstInvalidEl) firstInvalidEl = inputEl;
                    }
                    return;
                }

                if (fld.validation && fld.validation.enabled && val !== '') {
                    const v = fld.validation;

                    // 1. Min/Max Characters
                    const minL = v.minChars !== '' && v.minChars !== undefined ? parseInt(v.minChars, 10) : null;
                    const maxL = v.maxChars !== '' && v.maxChars !== undefined ? parseInt(v.maxChars, 10) : null;
                    if (minL !== null && !isNaN(minL) && val.length < minL) {
                        errors.push(v.charsError || `Field "${fLabel}" must be at least ${minL} characters.`);
                        if (inputEl) {
                            inputEl.style.borderColor = '#ef4444';
                            if (!firstInvalidEl) firstInvalidEl = inputEl;
                        }
                    } else if (maxL !== null && !isNaN(maxL) && val.length > maxL) {
                        errors.push(v.charsError || `Field "${fLabel}" cannot exceed ${maxL} characters.`);
                        if (inputEl) {
                            inputEl.style.borderColor = '#ef4444';
                            if (!firstInvalidEl) firstInvalidEl = inputEl;
                        }
                    }

                    // 2. Numerical Value Range
                    const minN = v.minVal !== '' && v.minVal !== undefined ? parseFloat(v.minVal) : null;
                    const maxN = v.maxVal !== '' && v.maxVal !== undefined ? parseFloat(v.maxVal) : null;
                    if ((minN !== null && !isNaN(minN)) || (maxN !== null && !isNaN(maxN))) {
                        const num = parseFloat(val);
                        if (isNaN(num)) {
                            errors.push(v.valError || `Field "${fLabel}" must be a valid number.`);
                            if (inputEl) {
                                inputEl.style.borderColor = '#ef4444';
                                if (!firstInvalidEl) firstInvalidEl = inputEl;
                            }
                        } else if (minN !== null && !isNaN(minN) && num < minN) {
                            errors.push(v.valError || `Value for "${fLabel}" must be at least ${minN}.`);
                            if (inputEl) {
                                inputEl.style.borderColor = '#ef4444';
                                if (!firstInvalidEl) firstInvalidEl = inputEl;
                            }
                        } else if (maxN !== null && !isNaN(maxN) && num > maxN) {
                            errors.push(v.valError || `Value for "${fLabel}" cannot exceed ${maxN}.`);
                            if (inputEl) {
                                inputEl.style.borderColor = '#ef4444';
                                if (!firstInvalidEl) firstInvalidEl = inputEl;
                            }
                        }
                    }

                    // 3. Regular Expression
                    if (v.regex && v.regex.trim() !== '') {
                        try {
                            const reg = new RegExp(v.regex.trim());
                            if (!reg.test(val)) {
                                errors.push(v.regexError || `Field "${fLabel}" does not match required format.`);
                                if (inputEl) {
                                    inputEl.style.borderColor = '#ef4444';
                                    if (!firstInvalidEl) firstInvalidEl = inputEl;
                                }
                            }
                        } catch (err) {}
                    }
                }
            });

            if (errors.length > 0) {
                showToast(errors[0]);
                if (firstInvalidEl) firstInvalidEl.focus();
                return false;
            }

            showToast('Preview test: Validation passed successfully!');
            return true;
        }
        window.testActivePreviewSubmit = testActivePreviewSubmit;

        // IMPORTANT: Settings Gear Toggle (Only for specific field, hidden by default)
        function toggleFieldSettings(fieldId) {
            const panel = document.getElementById(`settings-panel-${fieldId}`);
            const gearBtn = document.getElementById(`gear-btn-${fieldId}`);
            if (!panel) return;

            if (openSettingsFieldIds.has(fieldId)) {
                openSettingsFieldIds.delete(fieldId);
                panel.classList.remove('open');
                if (gearBtn) gearBtn.classList.remove('active');
            } else {
                openSettingsFieldIds.add(fieldId);
                panel.classList.add('open');
                if (gearBtn) gearBtn.classList.add('active');
            }
        }

        // Toggle Required ON/OFF
        function toggleFieldRequired(fieldId) {
            const fld = activeFormFields.find(f => f.id === fieldId);
            if (!fld) return;
            fld.required = !fld.required;

            const card = document.getElementById(`field-card-${fieldId}`);
            if (card) {
                const switchEl = card.querySelector('.col-required .field-toggle-switch');
                if (switchEl) {
                    if (fld.required) {
                        switchEl.classList.add('on');
                        const text = switchEl.querySelector('.field-toggle-text');
                        if (text) text.textContent = 'ON';
                    } else {
                        switchEl.classList.remove('on');
                        const text = switchEl.querySelector('.field-toggle-text');
                        if (text) text.textContent = 'OFF';
                    }
                }
                const reqInput = card.querySelector(`input[name^="field_required["]`);
                if (reqInput) {
                    reqInput.value = fld.required ? '1' : '0';
                }
            }
            renderActiveFormPreview();
        }

        // Update Field Type
        function updateFieldType(fieldId, newType) {
            const fld = activeFormFields.find(f => f.id === fieldId);
            if (!fld) return;
            fld.type = newType;
            if (fieldSupportsOptions(newType) && !fld.options) {
                fld.options = [];
            }
            renderActiveFormBuilder();
            renderActiveFormPreview();
        }

        // Helper: Convert field label to clean database variable name
        function slugifyFieldVariable(label) {
            return String(label || '')
                .toLowerCase()
                .replace(/[^a-z0-9\s_]/g, '')
                .replace(/\s+/g, '_')
                .replace(/_+/g, '_')
                .replace(/^_+|_+$/g, '');
        }

        // Update Field Label
        function updateFieldLabel(fieldId, val) {
            const fld = activeFormFields.find(f => f.id === fieldId);
            if (!fld) return;
            fld.label = val;
            // Auto-populate Database Variable only for new unsaved fields that were not manually edited
            if (!fld.db_id && fld._autoVariable === true && !fld._manualVariable) {
                const generated = slugifyFieldVariable(val);
                fld.variable = generated;
                const card = document.getElementById(`field-card-${fieldId}`);
                const varInput = card ? card.querySelector('input[oninput*="updateFieldVariable"]') : null;
                if (varInput) {
                    varInput.value = generated;
                }
            }
            renderActiveFormPreview();
        }

        // Update Field Variable
        function updateFieldVariable(fieldId, val) {
            const fld = activeFormFields.find(f => f.id === fieldId);
            if (!fld) return;
            fld.variable = val;
            // Stop auto-generating once user manually edits the variable
            fld._manualVariable = true;
            fld._autoVariable = false;
            renderActiveFormPreview();
        }

        // Update specific setting (placeholder, helpText, defaultValue, cssClass, outerId)
        function updateFieldSetting(fieldId, key, val) {
            const fld = activeFormFields.find(f => f.id === fieldId);
            if (!fld) return;
            fld[key] = val;
            renderActiveFormPreview();
        }

        // Toggle Display Settings
        function toggleDisplaySetting(fieldId, key, customVal) {
            const fld = activeFormFields.find(f => f.id === fieldId);
            if (!fld || !fld.display) return;
            if (typeof customVal === 'boolean') {
                fld.display[key] = customVal;
            } else {
                fld.display[key] = !fld.display[key];
                const panel = document.getElementById(`settings-panel-${fieldId}`);
                if (panel) {
                    const switchEl = panel.querySelector(`[data-display-key="${key}"]`);
                    if (switchEl) {
                        if (fld.display[key]) {
                            switchEl.classList.add('on');
                            const text = switchEl.querySelector('.field-toggle-text');
                            if (text) text.textContent = 'ON';
                        } else {
                            switchEl.classList.remove('on');
                            const text = switchEl.querySelector('.field-toggle-text');
                            if (text) text.textContent = 'OFF';
                        }
                    }
                }
            }
            const keyToInputMap = {
                'inputView': 'field_input_view',
                'displayView': 'field_display_view',
                'leadPreviews': 'field_search_view',
                'includeInEmails': 'field_email_view',
                'tableView': 'field_grid_view'
            };
            if (keyToInputMap[key]) {
                const hiddenInput = document.getElementById(`${keyToInputMap[key]}_${fieldId}`);
                if (hiddenInput) {
                    hiddenInput.value = fld.display[key] ? '1' : '0';
                }
            }
            renderActiveFormPreview();
        }

        function updateDisplayAltField(fieldId, key, val) {
            const fld = activeFormFields.find(f => f.id === fieldId);
            if (!fld || !fld.display) return;
            fld.display[key] = val;
            renderActiveFormPreview();
        }

        // Froala Text Editor Functions for Form 27
        function handleAboutFroalaInput(el) {
            const countEl = document.getElementById('aboutFroalaCharCount');
            const rawText = el.innerText || '';
            const charCount = rawText.replace(/\r?\n/g, '').length;
            if (countEl) countEl.textContent = `Characters : ${charCount}`;
            const fld = activeFormFields.find(f => f.type === 'Froala Text Editor - Image Upload' || f.type === 'Rich Text / HTML Editor' || f.variable === 'about_me');
            if (fld) {
                fld.defaultValue = el.innerHTML;
            }
            const hiddenArea = document.getElementById('aboutFroalaHiddenTextarea');
            if (hiddenArea) {
                hiddenArea.value = el.innerHTML;
            }
        }

        function execFroalaCmd(cmd, val = null) {
            const editor = document.getElementById('aboutFroalaEditor');
            if (!editor) return;
            editor.focus();
            document.execCommand(cmd, false, val);
            handleAboutFroalaInput(editor);
        }

        function promptFroalaLink() {
            const url = prompt('Enter link URL (e.g. https://example.com):', 'https://');
            if (url) execFroalaCmd('createLink', url);
        }

        function promptFroalaImage() {
            const url = prompt('Enter image URL or upload URL:', 'https://');
            if (url) execFroalaCmd('insertImage', url);
        }

        function promptFroalaVideo() {
            const url = prompt('Enter YouTube or video URL:');
            if (url) {
                const editor = document.getElementById('aboutFroalaEditor');
                if (editor) {
                    editor.focus();
                    document.execCommand('insertHTML', false, `<p><iframe width="100%" height="200" src="${escapeHtml(url)}" frameborder="0" allowfullscreen></iframe></p>`);
                    handleAboutFroalaInput(editor);
                }
            }
        }

        function promptFroalaFile() {
            const url = prompt('Enter file download URL:');
            if (url) execFroalaCmd('createLink', url);
        }

        function promptFroalaColor() {
            const color = prompt('Enter hex color or name (e.g. #0284c7 or red):', '#0284c7');
            if (color) execFroalaCmd('foreColor', color);
        }

        let froalaCodeViewActive = false;
        function toggleFroalaSource() {
            const editor = document.getElementById('aboutFroalaEditor');
            if (!editor) return;
            if (!froalaCodeViewActive) {
                editor.innerText = editor.innerHTML;
                froalaCodeViewActive = true;
            } else {
                editor.innerHTML = editor.innerText;
                froalaCodeViewActive = false;
            }
        }

        // Dropdown Option Handlers (Screenshots 2 & 3)
        function addFieldOption(fieldId) {
            const fld = activeFormFields.find(f => f.id === fieldId);
            if (!fld) return;
            if (!fld.options) fld.options = [];
            fld.options.push({ label: '', value: '', _autoValue: true, _manualValue: false });
            renderActiveFormBuilder();
            renderActiveFormPreview();
        }

        function deleteFieldOption(fieldId, optIdx) {
            const fld = activeFormFields.find(f => f.id === fieldId);
            if (!fld || !fld.options) return;
            fld.options.splice(optIdx, 1);
            renderActiveFormBuilder();
            renderActiveFormPreview();
        }

        function updateFieldOption(fieldId, optIdx, key, val) {
            const fld = activeFormFields.find(f => f.id === fieldId);
            if (!fld || !fld.options || !fld.options[optIdx]) return;
            const opt = fld.options[optIdx];
            opt[key] = val;
            if (key === 'label' && opt._autoValue === true && !opt._manualValue) {
                const generated = slugifyFieldVariable(val);
                opt.value = generated;
                const card = document.getElementById(`field-card-${fieldId}`);
                const rows = card ? card.querySelectorAll('.field-option-row') : null;
                const varInput = (rows && rows[optIdx]) ? rows[optIdx].querySelector('.opt-input-var') : null;
                if (varInput) {
                    varInput.value = generated;
                }
            } else if (key === 'value') {
                opt._manualValue = true;
                opt._autoValue = false;
            }
            renderActiveFormPreview();
        }

        // Add new field directly after current field
        function addNewFieldAfter(fieldId) {
            const index = activeFormFields.findIndex(f => f.id === fieldId);
            if (index === -1) return;
            const newId = 'fld_' + Date.now();
            const newField = {
                id: newId,
                type: "Text - Single Line",
                label: "Custom Field",
                variable: "custom_field_" + Math.floor(Math.random() * 1000),
                _autoVariable: true,
                _manualVariable: false,
                required: false,
                placeholder: "Enter details",
                helpText: "",
                defaultValue: "",
                cssClass: "form-control",
                outerId: "",
                options: [],
                display: {
                    inputView: true,
                    displayView: true,
                    leadPreviews: false,
                    includeInEmails: true,
                    tableView: true,
                    adminOnly: false,
                    altInput: "",
                    altDisplay: "",
                    altEmail: "",
                    altTable: ""
                }
            };
            activeFormFields.splice(index + 1, 0, newField);
            renderActiveFormBuilder();
            renderActiveFormPreview();
            showToast('New field added.');
        }

        // Current Field Modals Tracking
        let currentValidatingFieldId = null;
        let currentDeletingFieldId = null;

        // Helper: Get active form database name
        function getActiveFormName() {
            const fItem = (typeof formsData !== 'undefined' && Array.isArray(formsData)) ? formsData.find(f => f.id == activeFormId || f.form_id == activeFormId) : null;
            if (fItem && fItem.form_name && fItem.form_name !== 'undefined' && fItem.form_name !== 'null') return fItem.form_name;
            if (activeFormId === 22 || activeFormId === 63) return 'whmcs_signup_paid';
            if (activeFormId === 13 || activeFormId === 16) return 'signup_free';
            if (activeFormId === 20 || activeFormId === 28) return 'member_listing_details';
            if (activeFormId === 18 || activeFormId === 27) return 'about';
            if (activeFormId === 19 || activeFormId === 26) return 'member_contact_details';
            if (activeFormId === 32 || activeFormId === 25 || activeFormId === 65) return 'property_listing';
            if (activeFormId === 31 || activeFormId === 24 || activeFormId === 56 || activeFormId === 67) return 'event_fields';
            if (activeFormId === 33 || activeFormId === 23 || activeFormId === 30 || activeFormId === 64) return 'bootstrap_get_match';
            if (activeFormId === 6 || activeFormId === 66 || activeFormId === 69) return 'contact_form';
            return 'form_' + activeFormId;
        }

        // =========================================================
        // FIELD VALIDATION OPTIONS MODAL FUNCTIONALITY
        // =========================================================
        function openFieldValidationModal(fieldId) {
            // Close any open actions dropdown menus
            document.querySelectorAll('.field-actions-dropdown-menu.show').forEach(m => m.classList.remove('show'));

            const fld = activeFormFields.find(f => f.id === fieldId);
            if (!fld) return;

            currentValidatingFieldId = fieldId;

            if (!fld.validation) {
                fld.validation = {
                    enabled: false,
                    minChars: '',
                    maxChars: '',
                    charsError: '',
                    minVal: '',
                    maxVal: '',
                    valError: '',
                    regex: '^[a-zA-Z0-9,_]+$',
                    regexError: ''
                };
            }

            const v = fld.validation;
            const toggleEl = document.getElementById('val_toggle_switch');
            const toggleText = document.getElementById('val_toggle_text');

            if (v.enabled) {
                toggleEl.classList.add('on');
                toggleText.textContent = 'ON';
            } else {
                toggleEl.classList.remove('on');
                toggleText.textContent = 'OFF';
            }

            document.getElementById('val_min_chars').value = (v.minChars !== undefined) ? v.minChars : '';
            document.getElementById('val_max_chars').value = (v.maxChars !== undefined) ? v.maxChars : '';
            document.getElementById('val_chars_error').value = v.charsError || '';

            document.getElementById('val_min_val').value = (v.minVal !== undefined) ? v.minVal : '';
            document.getElementById('val_max_val').value = (v.maxVal !== undefined) ? v.maxVal : '';
            document.getElementById('val_val_error').value = v.valError || '';

            document.getElementById('val_regex').value = (v.regex !== undefined && v.regex !== '') ? v.regex : '^[a-zA-Z0-9,_]+$';
            document.getElementById('val_regex_error').value = v.regexError || '';

            // Applicability by field type while preserving 3-row table
            const isNumeric = ['Price Field', 'Number - Integer Only', 'Years'].includes(fld.type);
            const rowRange = document.getElementById('val_row_range');
            if (rowRange) {
                if (!isNumeric && ['Checkbox', 'Radio Buttons', 'File Upload', 'Custom HTML'].includes(fld.type)) {
                    rowRange.style.opacity = '0.55';
                } else {
                    rowRange.style.opacity = '1';
                }
            }

            const overlay = document.getElementById('fieldValidationModalOverlay');
            if (overlay) overlay.classList.add('active');
        }
        window.openFieldValidationModal = openFieldValidationModal;

        function closeFieldValidationModal() {
            const overlay = document.getElementById('fieldValidationModalOverlay');
            if (overlay) overlay.classList.remove('active');
            currentValidatingFieldId = null;
        }
        window.closeFieldValidationModal = closeFieldValidationModal;

        function handleValidationModalOverlayClick(e) {
            if (e.target && e.target.id === 'fieldValidationModalOverlay') {
                closeFieldValidationModal();
            }
        }
        window.handleValidationModalOverlayClick = handleValidationModalOverlayClick;

        function toggleValidationEnabled() {
            const toggleEl = document.getElementById('val_toggle_switch');
            const toggleText = document.getElementById('val_toggle_text');
            const isOn = toggleEl.classList.toggle('on');
            toggleText.textContent = isOn ? 'ON' : 'OFF';
        }
        window.toggleValidationEnabled = toggleValidationEnabled;

        function saveFieldValidationSettings() {
            if (!currentValidatingFieldId) {
                closeFieldValidationModal();
                return;
            }

            const fld = activeFormFields.find(f => f.id === currentValidatingFieldId);
            if (!fld) {
                closeFieldValidationModal();
                return;
            }

            const toggleEl = document.getElementById('val_toggle_switch');
            const isEnabled = toggleEl.classList.contains('on');

            fld.validation = {
                enabled: isEnabled,
                minChars: document.getElementById('val_min_chars').value.trim(),
                maxChars: document.getElementById('val_max_chars').value.trim(),
                charsError: document.getElementById('val_chars_error').value.trim(),
                minVal: document.getElementById('val_min_val').value.trim(),
                maxVal: document.getElementById('val_max_val').value.trim(),
                valError: document.getElementById('val_val_error').value.trim(),
                regex: document.getElementById('val_regex').value.trim(),
                regexError: document.getElementById('val_regex_error').value.trim()
            };

            closeFieldValidationModal();
            renderActiveFormBuilder();
            renderActiveFormPreview();
            saveActiveFormChanges();
            showToast('Field validation settings saved successfully.');
        }
        window.saveFieldValidationSettings = saveFieldValidationSettings;

        // =========================================================
        // CLONE FIELD FUNCTIONALITY
        // =========================================================
        function cloneField(fieldId) {
            document.querySelectorAll('.field-actions-dropdown-menu.show').forEach(m => m.classList.remove('show'));

            const index = activeFormFields.findIndex(f => f.id === fieldId);
            if (index === -1) return;

            const original = activeFormFields[index];
            const cloned = JSON.parse(JSON.stringify(original));

            // Generate new unique ID & db_id 0 for backend database insertion
            cloned.id = 'fld_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
            cloned.db_id = 0;

            // Generate unique database variable name
            const rawVar = original.variable ? original.variable : 'custom_field';
            const baseVar = rawVar.replace(/(_copy(_\d+)?|_clone(_\d+)?)+$/, '');
            let cloneVar = baseVar + '_copy';
            let counter = 1;
            while (activeFormFields.some(f => f.variable === cloneVar)) {
                cloneVar = `${baseVar}_copy_${counter++}`;
            }
            cloned.variable = cloneVar;

            // Update label with (Copy)
            const rawLabel = original.label ? original.label : 'Field';
            cloned.label = rawLabel.includes('(Copy)') ? rawLabel : rawLabel + ' (Copy)';

            // Insert cloned field immediately below original field
            activeFormFields.splice(index + 1, 0, cloned);
            form22Fields = activeFormFields;

            renderActiveFormBuilder();
            renderActiveFormPreview();

            // Persist cloned field via backend/API logic
            saveActiveFormChanges();
            showToast('Field cloned successfully.');
        }
        window.cloneField = cloneField;

        // Move Up
        function moveFieldUp(fieldId) {
            const index = activeFormFields.findIndex(f => f.id === fieldId);
            if (index <= 0) return;
            const item = activeFormFields.splice(index, 1)[0];
            activeFormFields.splice(index - 1, 0, item);
            renderActiveFormBuilder();
            renderActiveFormPreview();
            saveActiveFormChanges();
        }
        window.moveFieldUp = moveFieldUp;

        // Move Down
        function moveFieldDown(fieldId) {
            const index = activeFormFields.findIndex(f => f.id === fieldId);
            if (index === -1 || index >= activeFormFields.length - 1) return;
            const item = activeFormFields.splice(index, 1)[0];
            activeFormFields.splice(index + 1, 0, item);
            renderActiveFormBuilder();
            renderActiveFormPreview();
            saveActiveFormChanges();
        }
        window.moveFieldDown = moveFieldDown;

        // =========================================================
        // DELETE FIELD WITH CONFIRMATION POPUP FUNCTIONALITY
        // =========================================================
        function promptDeleteField(fieldId) {
            document.querySelectorAll('.field-actions-dropdown-menu.show').forEach(m => m.classList.remove('show'));

            const fld = activeFormFields.find(f => f.id === fieldId);
            if (!fld) return;

            currentDeletingFieldId = fieldId;
            const labelText = fld.label ? fld.label : (fld.variable ? fld.variable : 'this field');
            const descEl = document.getElementById('deleteFieldTargetDesc');
            if (descEl) {
                descEl.textContent = `Field: "${labelText}" will be permanently removed from this form.`;
            }

            const overlay = document.getElementById('deleteFieldModalOverlay');
            if (overlay) overlay.classList.add('active');
        }
        window.promptDeleteField = promptDeleteField;

        function closeDeleteFieldModal() {
            const overlay = document.getElementById('deleteFieldModalOverlay');
            if (overlay) overlay.classList.remove('active');
            currentDeletingFieldId = null;
        }
        window.closeDeleteFieldModal = closeDeleteFieldModal;

        function handleDeleteFieldModalOverlayClick(e) {
            if (e.target && e.target.id === 'deleteFieldModalOverlay') {
                closeDeleteFieldModal();
            }
        }
        window.handleDeleteFieldModalOverlayClick = handleDeleteFieldModalOverlayClick;

        function confirmExecuteDeleteField() {
            if (!currentDeletingFieldId) {
                closeDeleteFieldModal();
                return;
            }

            const targetFieldId = currentDeletingFieldId;
            const fld = activeFormFields.find(f => f.id === targetFieldId);
            const dbId = (fld && fld.db_id) ? parseInt(fld.db_id, 10) : 0;
            const formName = getActiveFormName();

            // 1. Remove selected field only from frontend editor state (track as unsaved change)
            activeFormFields = activeFormFields.filter(f => f.id !== targetFieldId);
            form22Fields = activeFormFields;
            window.hasUnsavedFormChanges = true;

            // 2. Clear current deleting ID & close modal
            closeDeleteFieldModal();

            // 3. Re-render field list and preview immediately (no DB/API/localStorage save)
            renderActiveFormBuilder();
            renderActiveFormPreview();

            // 4. Notify user that deletion applies only when clicking Save Changes
            showToast('Field removed from editor. Click "Save Changes" to apply.');
        }
        window.confirmExecuteDeleteField = confirmExecuteDeleteField;

        // Fallback deleteField for non-modal cases
        function deleteField(fieldId) {
            promptDeleteField(fieldId);
        }
        window.deleteField = deleteField;

        // Toggle Actions Dropdown Menu on Card (With smart direction and stacking order)
        function toggleFieldActionsMenu(e, fieldId) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            const targetMenu = document.getElementById(`field-actions-${fieldId}`);
            const card = document.getElementById(`field-card-${fieldId}`);
            const wasShown = targetMenu ? targetMenu.classList.contains('show') : false;

            // Close any existing open menus and reset card z-indexes
            document.querySelectorAll('.field-actions-dropdown-menu.show').forEach(m => {
                m.classList.remove('show');
                m.classList.remove('open-up');
            });
            document.querySelectorAll('.field-card-item.has-open-dropdown').forEach(c => {
                c.classList.remove('has-open-dropdown');
                c.style.zIndex = '';
            });

            if (targetMenu && !wasShown) {
                targetMenu.classList.add('show');
                if (card) {
                    card.classList.add('has-open-dropdown');
                    card.style.zIndex = '100';
                }

                // Check viewport space to flip upwards if insufficient room below
                const triggerBtn = targetMenu.parentElement ? targetMenu.parentElement.querySelector('.btn-field-actions-trigger') : null;
                const rect = (triggerBtn || targetMenu).getBoundingClientRect();
                const menuHeight = 175;
                const spaceBelow = window.innerHeight - rect.bottom;
                const spaceAbove = rect.top;

                if (spaceBelow < menuHeight && spaceAbove > menuHeight) {
                    targetMenu.classList.add('open-up');
                } else {
                    targetMenu.classList.remove('open-up');
                }
            }
        }

        // Global click handler to close Actions dropdown when clicking anywhere outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.field-actions-wrap')) {
                document.querySelectorAll('.field-actions-dropdown-menu.show').forEach(m => {
                    m.classList.remove('show');
                    m.classList.remove('open-up');
                });
                document.querySelectorAll('.field-card-item.has-open-dropdown').forEach(c => {
                    c.classList.remove('has-open-dropdown');
                    c.style.zIndex = '';
                });
            }
        });

        // Drag and Drop ordering handlers
        function handleDragStart(e, fieldId) {
            draggedFieldId = fieldId;
            e.dataTransfer.effectAllowed = 'move';
            const card = document.getElementById(`field-card-${fieldId}`);
            if (card) card.classList.add('dragging');
        }

        function handleDragOver(e) {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
        }

        function handleDragLeave(e) {
            // No action needed
        }

        function handleDrop(e, targetFieldId) {
            e.preventDefault();
            if (!draggedFieldId || draggedFieldId === targetFieldId) return;

            const fromIndex = activeFormFields.findIndex(f => f.id === draggedFieldId);
            const toIndex = activeFormFields.findIndex(f => f.id === targetFieldId);

            if (fromIndex !== -1 && toIndex !== -1) {
                const movedItem = activeFormFields.splice(fromIndex, 1)[0];
                activeFormFields.splice(toIndex, 0, movedItem);
                form22Fields = activeFormFields;
                renderActiveFormBuilder();
                renderActiveFormPreview();
                showToast('Field reordered.');
            }
        }

        function handleDragEnd(e) {
            document.querySelectorAll('.field-card-item.dragging').forEach(c => c.classList.remove('dragging'));
            draggedFieldId = null;
        }

        // Search Keyword in Builder Cards
        function filterBuilderFields() {
            const query = (document.getElementById('builderFieldSearchInput').value || '').trim().toLowerCase();
            const cards = document.querySelectorAll('.field-card-item');
            cards.forEach(card => {
                const text = card.textContent.toLowerCase();
                const inputs = Array.from(card.querySelectorAll('input, select')).map(i => i.value.toLowerCase()).join(' ');
                if (!query || text.includes(query) || inputs.includes(query)) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // Handle Edit Form Click (Table Edit Button & Actions Dropdown)
        function handleEditFormClick(id) {
            document.querySelectorAll('.row-action-menu.active').forEach(m => m.classList.remove('active'));
            const form = formsData.find(f => f.id == id || f.form_id == id || (f.form_name && f.form_name == id));
            if (form) {
                openEditFormBuilder(form.id);
            } else {
                openEditFormBuilder(id);
            }
        }
        window.handleEditFormClick = handleEditFormClick;

        let isSavingActiveFormChanges = false;

        // Save Changes & Persist to Storage and Database
        function saveActiveFormChanges(showToastMsg = true) {
            if (isSavingActiveFormChanges) {
                return;
            }

            let formName = '';
            let formTitle = '';
            if (activeFormId === 22 || activeFormId === 63) {
                formName = 'whmcs_signup_paid';
                formTitle = 'Member - Sign Up - Paid';
            } else if (activeFormId === 13 || activeFormId === 16) {
                formName = 'signup_free';
                formTitle = 'Member - Sign Up - Free';
            } else if (activeFormId === 20 || activeFormId === 28) {
                formName = 'member_listing_details';
                formTitle = 'Listing - Additional Details - Member';
            } else if (activeFormId === 18 || activeFormId === 27) {
                formName = 'about';
                formTitle = 'Listing - About - Member';
            } else if (activeFormId === 19 || activeFormId === 26) {
                formName = 'member_contact_details';
                formTitle = 'Listing - Contact Details - Member';
            } else if ([32, 25, 65].includes(Number(activeFormId))) {
                formName = 'property_listing';
                formTitle = 'Feature - Properties';
            } else if ([31, 24, 56, 67].includes(Number(activeFormId))) {
                formName = 'event_fields';
                formTitle = 'Feature - Events';
            } else if ([33, 23, 30, 64].includes(Number(activeFormId))) {
                formName = 'bootstrap_get_match';
                formTitle = 'Website - Lead Form - Get Matched';
            } else if (activeFormId === 6 || activeFormId === 66 || activeFormId === 69) {
                formName = 'contact_form';
                formTitle = 'Website - Contact Us';
            } else {
                const fItem = formsData.find(f => f.id == activeFormId || f.form_id == activeFormId);
                if (fItem) {
                    formName = fItem.form_name;
                    formTitle = fItem.form_title || fItem.name;
                } else {
                    showToast('Error: Cannot save unknown form.');
                    return;
                }
            }

            const formEl = document.getElementById('adminFormBuilderForm');
            if (formEl && typeof formEl.reportValidity === 'function' && !formEl.reportValidity()) {
                return;
            }

            const formData = formEl ? new FormData(formEl) : new FormData();
            formData.set('form_name', formName);
            formData.set('fields_json', JSON.stringify(activeFormFields));

            try {
                localStorage.setItem('form_builder_fields_' + activeFormId, JSON.stringify(activeFormFields));
            } catch (e) {}

            isSavingActiveFormChanges = true;
            const saveBtn = document.getElementById('btnSaveActiveFormChanges');
            const origSaveBtnHtml = saveBtn ? saveBtn.innerHTML : '';
            const previewSaveBtns = Array.from(
                document.querySelectorAll('#previewFieldsContainer button[onclick*="saveActiveFormChanges"]')
            );
            const previewBtnStates = previewSaveBtns.map(btn => ({
                el: btn,
                html: btn.innerHTML,
                disabled: btn.disabled
            }));

            if (saveBtn) {
                saveBtn.disabled = true;
                saveBtn.classList.add('is-saving');
                saveBtn.setAttribute('aria-busy', 'true');
                saveBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> Saving Changes...';
            }
            previewSaveBtns.forEach(btn => {
                btn.disabled = true;
                btn.classList.add('is-saving');
                btn.setAttribute('aria-busy', 'true');
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> Saving Changes...';
            });

            fetch(`formBuilder.php?action=save_form_fields&form_name=${encodeURIComponent(formName)}`, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': window.csrfToken || ''
                },
                body: formData
            })
            .then(res => {
                return res.text().then(text => {
                    let parsed = null;
                    try {
                        parsed = text ? JSON.parse(text) : null;
                    } catch (e) {
                        parsed = null;
                    }
                    if (!res.ok) {
                        const msg = (parsed && (parsed.error || parsed.message)) || `HTTP ${res.status}`;
                        throw new Error(msg);
                    }
                    if (!parsed || typeof parsed !== 'object') {
                        throw new Error('Invalid JSON response from server.');
                    }
                    return parsed;
                });
            })
            .then(data => {
                const isPartialError = (data.status === 'partial_error' || (data.local_saved === true && Array.isArray(data.bd_errors) && data.bd_errors.length > 0));
                const isAppError = !isPartialError && (data.success === false || data.status === 'error');
                if (!isAppError && data.fields_map) {
                    Object.keys(data.fields_map).forEach(cId => {
                        const target = activeFormFields.find(f => f.id === cId);
                        if (target) target.db_id = data.fields_map[cId];
                    });
                    try {
                        if (activeFormId === 22) { dbForm22Fields = activeFormFields; }
                        else if (activeFormId === 13 || activeFormId === 16) { dbForm13Fields = activeFormFields; dbForm16Fields = activeFormFields; }
                        if (typeof formFieldsDbMap !== 'undefined') formFieldsDbMap[activeFormId] = activeFormFields;
                        if (typeof formFieldsDbMapByName !== 'undefined' && formName) formFieldsDbMapByName[formName.toLowerCase()] = activeFormFields;
                        const fItem = (typeof formsData !== 'undefined' && Array.isArray(formsData)) ? formsData.find(f => f.id == activeFormId || f.form_id == activeFormId) : null;
                        if (fItem) fItem.fields = activeFormFields;
                        localStorage.setItem('form_builder_fields_' + activeFormId, JSON.stringify(activeFormFields));
                    } catch (e) {}
                }
                if (showToastMsg) {
                    if (isAppError) {
                        showToast(`Save failed: ${data.error || data.message || 'Please try again.'}`);
                    } else if (isPartialError) {
                        const bdMsg = Array.isArray(data.bd_errors) && data.bd_errors.length ? data.bd_errors.join('; ') : (data.error || 'BD API unavailable');
                        showToast(`Saved locally, but Brilliant Directories sync failed: ${bdMsg}`);
                    } else if (data.bd_synced) {
                        showToast(`Form "${formTitle}" saved & synchronized with Brilliant Directories!`);
                    } else {
                        showToast(`Form "${formTitle}" saved successfully!`);
                    }
                }
            })
            .catch(() => {
                showToast(`Could not confirm save status for "${formTitle}". Please reload and check before retrying.`);
            })
            .finally(() => {
                isSavingActiveFormChanges = false;
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.classList.remove('is-saving');
                    saveBtn.removeAttribute('aria-busy');
                    saveBtn.innerHTML = origSaveBtnHtml;
                }
                previewBtnStates.forEach(state => {
                    if (state.el && state.el.isConnected) {
                        state.el.disabled = state.disabled;
                        state.el.classList.remove('is-saving');
                        state.el.removeAttribute('aria-busy');
                        state.el.innerHTML = state.html;
                    }
                });
            });
        }
        window.saveActiveFormChanges = saveActiveFormChanges;
        window.saveForm22Changes = saveActiveFormChanges; // backwards compatibility

        // Sync active form configuration from Brilliant Directories API (BD -> Localhost)
        function syncActiveFormFromBd() {
            let formName = '';
            let formTitle = '';
            if (activeFormId === 22 || activeFormId === 63) {
                formName = 'whmcs_signup_paid';
                formTitle = 'Member - Sign Up - Paid';
            } else if (activeFormId === 13 || activeFormId === 16) {
                formName = 'signup_free';
                formTitle = 'Member - Sign Up - Free';
            } else if (activeFormId === 20 || activeFormId === 28) {
                formName = 'member_listing_details';
                formTitle = 'Listing - Additional Details - Member';
            } else if (activeFormId === 18 || activeFormId === 27) {
                formName = 'about';
                formTitle = 'Listing - About - Member';
            } else if (activeFormId === 19 || activeFormId === 26) {
                formName = 'member_contact_details';
                formTitle = 'Listing - Contact Details - Member';
            } else if ([32, 25, 65].includes(Number(activeFormId))) {
                formName = 'property_listing';
                formTitle = 'Feature - Properties';
            } else if ([31, 24, 56, 67].includes(Number(activeFormId))) {
                formName = 'event_fields';
                formTitle = 'Feature - Events';
            } else if ([33, 23, 30, 64].includes(Number(activeFormId))) {
                formName = 'bootstrap_get_match';
                formTitle = 'Website - Lead Form - Get Matched';
            } else if (activeFormId === 6 || activeFormId === 66 || activeFormId === 69) {
                formName = 'contact_form';
                formTitle = 'Website - Contact Us';
            } else {
                const fItem = formsData.find(f => f.id == activeFormId || f.form_id == activeFormId);
                formName = fItem ? fItem.form_name : 'contact_form';
                formTitle = fItem ? (fItem.form_title || fItem.name) : 'Website Form';
            }

            const icon = document.getElementById('iconSyncBd');
            if (icon) icon.classList.add('fa-spin');
            showToast(`Synchronizing "${formTitle}" from Brilliant Directories...`);

            fetch(`formBuilder.php?action=sync_bd_form&form_name=${encodeURIComponent(formName)}`)
            .then(res => res.json())
            .then(data => {
                if (icon) icon.classList.remove('fa-spin');
                if (data && data.status === 'success') {
                    // Update in-memory activeFormFields, dbFormXXFields, and localStorage immediately
                    if (data.ui_fields && Array.isArray(data.ui_fields) && data.ui_fields.length > 0) {
                        activeFormFields = JSON.parse(JSON.stringify(data.ui_fields));
                        try {
                            if (activeFormId === 22 || activeFormId === 63) { dbForm22Fields = activeFormFields; }
                            else if (activeFormId === 13 || activeFormId === 16) { dbForm13Fields = activeFormFields; dbForm16Fields = activeFormFields; }
                            else if ([33, 23, 30, 64].includes(Number(activeFormId))) { dbForm33Fields = activeFormFields; dbForm23Fields = activeFormFields; }
                            else if ([31, 24, 56, 67].includes(Number(activeFormId))) { dbForm31Fields = activeFormFields; dbForm24Fields = activeFormFields; }
                            else if ([32, 25, 65].includes(Number(activeFormId))) { dbForm32Fields = activeFormFields; dbForm25Fields = activeFormFields; }
                            else if (activeFormId === 19 || activeFormId === 26) { dbForm19Fields = activeFormFields; dbForm26Fields = activeFormFields; }
                            else if (activeFormId === 18 || activeFormId === 27) { dbForm18Fields = activeFormFields; dbForm27Fields = activeFormFields; }
                            else if (activeFormId === 20 || activeFormId === 28) { dbForm20Fields = activeFormFields; dbForm28Fields = activeFormFields; }
                            else if (activeFormId === 6 || activeFormId === 66 || activeFormId === 69) { dbForm6Fields = activeFormFields; }
                        } catch (e) {}

                        if (typeof formFieldsDbMap !== 'undefined' && formFieldsDbMap) {
                            formFieldsDbMap[activeFormId] = activeFormFields;
                        }
                        try {
                            localStorage.setItem('form_builder_fields_' + activeFormId, JSON.stringify(activeFormFields));
                        } catch (e) {}
                        renderActiveFormBuilder();
                        renderActiveFormPreview();
                    }
                    const fieldCount = data.fields_synced || (data.ui_fields ? data.ui_fields.length : '');
                    if (data.errors && data.errors.length) {
                        showToast(`Sync completed with errors: ${data.errors.join('; ')}`);
                    } else {
                        showToast(`Successfully fetched ${fieldCount} fields for "${formTitle}" from Brilliant Directories!`);
                    }
                } else {
                    showToast('Sync notice: ' + (data.message || 'No updates found'));
                }
            })
            .catch(err => {
                if (icon) icon.classList.remove('fa-spin');
                showToast('Sync failed: ' + err);
            });
        }
        window.syncActiveFormFromBd = syncActiveFormFromBd;

        // Edit General Form Settings
        function openFormGeneralSettings(id) {
            openEditFormSettingsModal(id || activeFormId || 6);
        }

        // Initialize Page
        document.addEventListener('DOMContentLoaded', () => {
            renderFormsTable();
            setupEventListeners();
            startLiveClock();

            // Check if URL specifies editing Form
            const urlParams = new URLSearchParams(window.location.search);
            const formName = urlParams.get('form_name');
            const action = urlParams.get('action');
            const id = urlParams.get('id') || urlParams.get('form_id');

            if (formName === 'whmcs_signup_paid' || (action === 'edit' && (id === '63' || id === '22')) || <?= $isEditForm22 ? 'true' : 'false' ?>) {
                openEditFormBuilder(63);
            } else if (formName === 'signup_free' || formName === 'provider_signup_free' || (action === 'edit' && (id === '13' || id === '16')) || <?= ($isEditForm13 || $isEditForm16) ? 'true' : 'false' ?>) {
                openEditFormBuilder(13);
            } else if (formName === 'member_listing_details' || (action === 'edit' && (id === '20' || id === '28')) || <?= ($isEditForm20 || $isEditForm28) ? 'true' : 'false' ?>) {
                openEditFormBuilder(20);
            } else if (formName === 'about' || (action === 'edit' && (id === '18' || id === '27')) || <?= ($isEditForm18 || $isEditForm27) ? 'true' : 'false' ?>) {
                openEditFormBuilder(18);
            } else if (formName === 'member_contact_details' || (action === 'edit' && (id === '19' || id === '26')) || <?= ($isEditForm19 || $isEditForm26) ? 'true' : 'false' ?>) {
                openEditFormBuilder(19);
            } else if (formName === 'property_listing' || (action === 'edit' && ['32', '25', '65'].includes(String(id))) || <?= ($isEditForm32 || $isEditForm25) ? 'true' : 'false' ?>) {
                openEditFormBuilder(32);
            } else if (formName === 'event_fields' || (action === 'edit' && ['56', '31', '24', '67'].includes(String(id))) || <?= ($isEditForm31 || $isEditForm24) ? 'true' : 'false' ?>) {
                openEditFormBuilder(31);
            } else if (formName === 'bootstrap_get_match' || (action === 'edit' && ['33', '23', '30', '64'].includes(String(id))) || <?= ($isEditForm33 || $isEditForm23) ? 'true' : 'false' ?>) {
                openEditFormBuilder(33);
            } else if (formName === 'contact_form' || (action === 'edit' && ['6', '66', '69'].includes(String(id))) || <?= $isEditForm6 ? 'true' : 'false' ?>) {
                openEditFormBuilder(66);
            } else if (id) {
                openEditFormBuilder(id);
            } else {
                initActiveFormData();
            }
        });

        // Live Clock matching directory format
        function startLiveClock() {
            function updateTime() {
                const now = new Date();
                const options = { 
                    weekday: 'short', 
                    month: 'short', 
                    day: '2-digit', 
                    year: 'numeric',
                    hour: '2-digit', 
                    minute: '2-digit', 
                    hour12: true 
                };
                const formatted = now.toLocaleString('en-US', options).replace(',', '');
                const clockEl = document.getElementById('websiteClockDisplay');
                if (clockEl) {
                    clockEl.textContent = `${formatted} UTC+05:30`;
                }
            }
            updateTime();
            setInterval(updateTime, 60000);
        }

        // Render Table Rows
        function renderFormsTable() {
            const tbody = document.getElementById('formsTableBody');
            if (!tbody) return;

            const searchInput = document.getElementById('keywordSearchInput');
            const searchKeyword = searchInput ? searchInput.value.trim().toLowerCase() : '';
            const filterTypeEl = document.getElementById('filterTypeSelect');
            const filterType = filterTypeEl ? filterTypeEl.value.trim().toLowerCase() : '';
            const filterStatusEl = document.getElementById('filterStatusSelect');
            const filterStatus = filterStatusEl ? filterStatusEl.value.trim().toLowerCase() : '';
            const sortSelect = document.getElementById('sortSelect');
            const sortVal = sortSelect ? sortSelect.value : 'order_alph_asc';

            // Filter forms (default or empty filter shows all forms)
            let filtered = formsData.filter(item => {
                if (!item) return false;
                const itemName = (item.name || '').toLowerCase();
                const itemShortcode = (item.shortcode || '').toLowerCase();
                const itemType = (item.type || '').toLowerCase();
                const itemStatus = (item.status || 'active').toLowerCase();

                const matchesSearch = !searchKeyword || itemName.includes(searchKeyword) || itemShortcode.includes(searchKeyword);
                
                const matchesType = !filterType || filterType === 'all' || 
                                    itemType === filterType || 
                                    (filterType === 'user' && itemType === 'member') || 
                                    (filterType === 'post' && itemType === 'feature') ||
                                    (filterType === 'member' && itemType === 'member') ||
                                    (filterType === 'feature' && itemType === 'feature') ||
                                    (filterType === 'account' && itemType === 'account') ||
                                    (filterType === 'general' && itemType === 'general');

                const matchesStatus = !filterStatus || filterStatus === 'all' || itemStatus === filterStatus;

                return matchesSearch && matchesType && matchesStatus;
            });

            // Sort
            filtered.sort((a, b) => {
                const nameA = a.name || '';
                const nameB = b.name || '';

                if (sortVal === 'order_alph_asc' || sortVal === 'name-asc') {
                    return nameA.localeCompare(nameB);
                }
                if (sortVal === 'order_alph_desc' || sortVal === 'name-desc') {
                    return nameB.localeCompare(nameA);
                }
                if (sortVal === 'order_updated_desc' || sortVal === 'date-desc') {
                    const dateA = a.rawTimestamp ? new Date(a.rawTimestamp.replace(' ', 'T')).getTime() : (a.lastUpdate ? new Date(a.lastUpdate).getTime() : 0);
                    const dateB = b.rawTimestamp ? new Date(b.rawTimestamp.replace(' ', 'T')).getTime() : (b.lastUpdate ? new Date(b.lastUpdate).getTime() : 0);
                    return (isNaN(dateB) ? 0 : dateB) - (isNaN(dateA) ? 0 : dateA);
                }
                if (sortVal === 'order_updated_asc' || sortVal === 'date-asc') {
                    const dateA = a.rawTimestamp ? new Date(a.rawTimestamp.replace(' ', 'T')).getTime() : (a.lastUpdate ? new Date(a.lastUpdate).getTime() : 0);
                    const dateB = b.rawTimestamp ? new Date(b.rawTimestamp.replace(' ', 'T')).getTime() : (b.lastUpdate ? new Date(b.lastUpdate).getTime() : 0);
                    return (isNaN(dateA) ? 0 : dateA) - (isNaN(dateB) ? 0 : dateB);
                }
                return 0;
            });

            // Update Header Count
            const headerCountEl = document.getElementById('customFormsCountHeader');
            if (headerCountEl) {
                headerCountEl.textContent = `Custom Forms (${formsData.length})`;
            }

            // Update Summary
            const summaryEl = document.getElementById('tableRecordSummary');
            if (summaryEl) {
                summaryEl.textContent = `Showing ${filtered.length} of ${formsData.length} Custom Forms`;
            }

            if (filtered.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="5" class="no-records-row">
                            <i class="fa-solid fa-magnifying-glass" style="font-size: 24px; color: #cbd5e1; margin-bottom: 8px; display: block;"></i>
                            No forms matched your search criteria.
                        </td>
                    </tr>
                `;
                return;
            }

            tbody.innerHTML = filtered.map(form => {
                const isChecked = selectedFormIds.has(form.id);
                return `
                    <tr class="${isChecked ? 'selected' : ''}" id="form-row-${form.id}">
                        <td class="col-checkbox">
                            <input type="checkbox" class="bd-checkbox row-select-checkbox" data-id="${form.id}" ${isChecked ? 'checked' : ''} onchange="toggleRowSelect(${form.id}, this)">
                        </td>
                        <td class="col-actions">
                            <div class="actions-btn-group">
                                <button type="button" class="btn-table-edit" onclick="handleEditFormClick(${form.id})">Edit</button>
                                <div class="row-dropdown-wrapper">
                                    <button type="button" class="btn-table-actions" onclick="toggleRowActionsDropdown(event, ${form.id})">
                                        <span>Actions</span>
                                        <i class="fa-solid fa-caret-down" style="font-size: 10px;"></i>
                                    </button>
                                    <div class="row-action-menu" id="dropdown-menu-${form.id}">
                                        <a href="javascript:void(0)" onclick="handleEditFormClick(${form.id})"><i class="fa-solid fa-pen-to-square"></i> Edit Form</a>
                                        <a href="javascript:void(0)" onclick="openEditFormSettingsModal(${form.id})"><i class="fa-solid fa-gear"></i> Edit Form Settings</a>
                                        <a href="javascript:void(0)" onclick="cloneExistingForm(${form.id})"><i class="fa-solid fa-copy"></i> Clone Form</a>
                                        <a href="javascript:void(0)" onclick="openPreviewModal(${form.id})"><i class="fa-solid fa-eye"></i> View Live Form</a>
                                        <a href="javascript:void(0)" onclick="copyShortcode('${form.shortcode}')"><i class="fa-solid fa-code"></i> Copy Shortcode</a>
                                        <div class="dropdown-divider"></div>
                                        <a href="javascript:void(0)" onclick="deleteForm(${form.id})" class="text-danger"><i class="fa-solid fa-trash-can"></i> Delete Form</a>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="col-preview">
                            <div class="preview-thumb-card" onclick="openPreviewModal(${form.id})" title="Click to preview '${escapeHtml(form.form_title || form.name || form.form_name)}'">
                                <div class="thumb-line header"></div>
                                <div class="thumb-input-box"></div>
                                <div class="thumb-input-box"></div>
                                ${form.previewStyle === 'billing' ? '<div class="thumb-billing-bar"></div>' : '<div class="thumb-btn"></div>'}
                                <div class="thumb-hover-overlay">
                                    <i class="fa-solid fa-magnifying-glass-plus"></i>
                                </div>
                            </div>
                        </td>
                        <td class="col-name">
                            <span class="form-name-title">${escapeHtml(form.form_title !== undefined && form.form_title !== null && form.form_title !== '' ? form.form_title : (form.name || ''))}</span>
                        </td>
                        <td class="col-shortcode">
                            <div class="shortcode-wrapper">
                                <span class="shortcode-plain" onclick="copyShortcode('${form.shortcode}')" title="Click to copy">${escapeHtml(form.shortcode)}</span>
                                <span class="last-update-text">${form.lastUpdate ? 'Last Update: ' + escapeHtml(form.lastUpdate) : ''}</span>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        // =========================================================
        // BD Sync Function: Fetch & Synchronize Forms (BD -> Localhost)
        // =========================================================
        let isBdSyncing = false;
        window.syncFromBrilliantDirectories = async function syncFromBrilliantDirectories() {
            if (isBdSyncing) return;
            isBdSyncing = true;

            const bdSyncBtn = document.getElementById('btnBdSync');
            const bdSyncIcon = document.getElementById('btnBdSyncIcon');
            const bdSyncLabel = document.getElementById('btnBdSyncLabel');
            const refreshBtn = document.getElementById('refreshLiveBtn');
            const refreshIcon = document.getElementById('refreshIcon');
            const origLabel = bdSyncLabel ? bdSyncLabel.textContent : 'BD Sync';

            if (bdSyncBtn) bdSyncBtn.disabled = true;
            if (bdSyncIcon) bdSyncIcon.classList.add('fa-spin');
            if (bdSyncLabel) bdSyncLabel.textContent = 'Syncing...';
            if (refreshBtn) refreshBtn.disabled = true;
            if (refreshIcon) refreshIcon.classList.add('spinning');

            showToast('Fetching and synchronizing forms from Brilliant Directories...');

            try {
                // Ensure URL resolves properly in all environments
                let syncUrl = 'formBuilder.php?action=sync_from_bd';
                try {
                    syncUrl = new URL('formBuilder.php?action=sync_from_bd', window.location.href).href;
                } catch (e) {
                    let basePath = window.location.pathname.split('?')[0];
                    if (!basePath.endsWith('.php')) {
                        basePath = basePath.replace(/\/+$/, '') + '/formBuilder.php';
                    }
                    syncUrl = basePath + '?action=sync_from_bd';
                }

                const response = await fetch(syncUrl, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Content-Type': 'application/json'
                    }
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }

                const contentType = response.headers.get('content-type') || '';
                let data;
                if (contentType.includes('application/json')) {
                    data = await response.json();
                } else {
                    const text = await response.text();
                    console.error('Non-JSON response received during BD sync:', text.substring(0, 500));
                    throw new Error('Server returned invalid response format (HTML instead of JSON). Check database connection.');
                }

                if (data.status === 'success' && Array.isArray(data.forms)) {
                    // Rebuild formsData dynamically from the synchronized database records
                    formsData = mapDatabaseForms(data.forms);
                    selectedFormIds.clear();
                    updateSelectedSummary();
                    renderFormsTable();

                    const newCount = (data.sync_details && data.sync_details.inserted_new) ? data.sync_details.inserted_new : 0;
                    const updatedCount = (data.sync_details && data.sync_details.updated_existing) ? data.sync_details.updated_existing : 0;
                    const deletedCount = (data.sync_details && data.sync_details.deleted_count) ? data.sync_details.deleted_count : 0;
                    const verifiedCount = (data.sync_details && data.sync_details.verified_in_db) ? data.sync_details.verified_in_db : data.forms.length;
                    const totalSynced = (data.sync_details && data.sync_details.synced_count) ? data.sync_details.synced_count : data.forms.length;

                    if (deletedCount > 0 || newCount > 0 || updatedCount > 0) {
                        let msg = `BD Sync successful!`;
                        if (deletedCount > 0) msg += ` ${deletedCount} removed form(s) pruned from localhost,`;
                        if (newCount > 0) msg += ` ${newCount} new saved,`;
                        if (updatedCount > 0) msg += ` ${updatedCount} updated,`;
                        msg += ` ${verifiedCount} verified in database.`;
                        showToast(msg);
                    } else {
                        showToast(`BD Sync successful! All ${totalSynced} forms verified in localhost database.`);
                    }
                } else {
                    showToast('BD Sync failed: ' + (data.message || 'Unknown response from server.'));
                }
            } catch (err) {
                console.error('BD Sync error:', err);
                showToast('BD Sync error: ' + (err.message || 'Network connection failed.'));
            } finally {
                isBdSyncing = false;
                if (bdSyncBtn) bdSyncBtn.disabled = false;
                if (bdSyncIcon) bdSyncIcon.classList.remove('fa-spin');
                if (bdSyncLabel) bdSyncLabel.textContent = origLabel;
                if (refreshBtn) refreshBtn.disabled = false;
                if (refreshIcon) refreshIcon.classList.remove('spinning');
            }
        };

        // Setup Event Handlers
        function setupEventListeners() {
            // Live Search
            const searchInput = document.getElementById('keywordSearchInput');
            const clearBtn = document.getElementById('clearSearchBtn');
            if (searchInput) {
                searchInput.addEventListener('input', () => {
                    if (clearBtn) {
                        clearBtn.style.display = searchInput.value.length > 0 ? 'block' : 'none';
                    }
                    renderFormsTable();
                });
            }
            if (clearBtn) {
                clearBtn.addEventListener('click', () => {
                    if (searchInput) {
                        searchInput.value = '';
                        searchInput.focus();
                    }
                    clearBtn.style.display = 'none';
                    renderFormsTable();
                });
            }

            // Filters & Sort Changes
            const filterTypeSelect = document.getElementById('filterTypeSelect');
            if (filterTypeSelect) {
                filterTypeSelect.addEventListener('change', renderFormsTable);
            }
            const filterStatusSelect = document.getElementById('filterStatusSelect');
            if (filterStatusSelect) {
                filterStatusSelect.addEventListener('change', renderFormsTable);
            }
            const sortSelect = document.getElementById('sortSelect');
            if (sortSelect) {
                sortSelect.addEventListener('change', renderFormsTable);
            }

            // Select All Checkbox
            const selectAll = document.getElementById('selectAllCheckbox');
            if (selectAll) {
                selectAll.addEventListener('change', () => {
                    if (selectAll.checked) {
                        formsData.forEach(f => selectedFormIds.add(f.id));
                    } else {
                        selectedFormIds.clear();
                    }
                    updateSelectedSummary();
                    renderFormsTable();
                });
            }

            // Bulk Actions Apply
            const applyBulkBtn = document.getElementById('applyBulkBtn');
            if (applyBulkBtn) {
                applyBulkBtn.addEventListener('click', handleBulkActions);
            }

            // Flash Sale Close (optional banner)
            const closeFlashSaleBtn = document.getElementById('closeFlashSaleBtn');
            if (closeFlashSaleBtn) {
                closeFlashSaleBtn.addEventListener('click', () => {
                    const banner = document.getElementById('flashSaleBanner');
                    if (banner) {
                        banner.classList.add('closed');
                    }
                    showToast('Flash Sale notification dismissed');
                });
            }

            // BD Sync Button Click Listener
            const bdSyncBtnEl = document.getElementById('btnBdSync');
            if (bdSyncBtnEl) {
                bdSyncBtnEl.addEventListener('click', (e) => {
                    e.preventDefault();
                    window.syncFromBrilliantDirectories();
                });
            }

            // Refresh Live Site Button Click Listener
            const refreshBtnEl = document.getElementById('refreshLiveBtn');
            if (refreshBtnEl) {
                refreshBtnEl.addEventListener('click', (e) => {
                    e.preventDefault();
                    window.syncFromBrilliantDirectories();
                });
            }


            // Account Dropdown Toggle
            const accountTrigger = document.getElementById('accountTrigger');
            if (accountTrigger) {
                accountTrigger.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const accMenu = document.getElementById('accountDropdownMenu');
                    if (accMenu) {
                        accMenu.classList.toggle('active');
                    }
                });
            }

            // Auto-generate Variable Name from Form Nickname
            const nameInput = document.getElementById('formNameInput');
            const slugInput = document.getElementById('formSlugInput');

            if (nameInput) {
                nameInput.addEventListener('input', () => {
                    clearFieldError('formNameInput', 'formNameError');
                    const editFormIdEl = document.getElementById('editFormId');
                    if (!isSlugManuallyEdited && (!editFormIdEl || !editFormIdEl.value)) {
                        const autoSlug = nameInput.value
                            .toLowerCase()
                            .replace(/[^a-z0-9]+/g, '_')
                            .replace(/^_+|_+$/g, '');
                        if (slugInput) slugInput.value = autoSlug;
                    }
                });
            }

            if (slugInput) {
                slugInput.addEventListener('input', () => {
                    isSlugManuallyEdited = true;
                    clearFieldError('formSlugInput', 'formSlugError');
                    // Enforce lowercase letters, numbers, underscores
                    slugInput.value = slugInput.value.toLowerCase().replace(/[^a-z0-9_]/g, '_');
                });
            }

            // Close modal on Escape key press
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeModal('newFormModalOverlay');
                    closeModal('previewModalOverlay');
                    closeModal('helpModalOverlay');
                }
            });

            // Global Click to close popups
            document.addEventListener('click', (e) => {
                if (!e.target.closest('.row-dropdown-wrapper')) {
                    document.querySelectorAll('.row-action-menu.active').forEach(el => el.classList.remove('active'));
                }
            });
        }

        // Toggle Row Select
        function toggleRowSelect(id, checkbox) {
            if (checkbox.checked) {
                selectedFormIds.add(id);
            } else {
                selectedFormIds.delete(id);
            }
            updateSelectedSummary();
            const row = document.getElementById(`form-row-${id}`);
            if (row) {
                row.classList.toggle('selected', checkbox.checked);
            }
        }

        function updateSelectedSummary() {
            const count = selectedFormIds.size;
            const summary = document.getElementById('tableSelectedSummary');
            const selectAll = document.getElementById('selectAllCheckbox');
            if (count > 0) {
                summary.style.display = 'block';
                summary.textContent = `${count} forms selected`;
            } else {
                summary.style.display = 'none';
            }
            selectAll.checked = (count === formsData.length && formsData.length > 0);
        }

        // Dropdown Actions
        function toggleRowActionsDropdown(e, id) {
            e.stopPropagation();
            const targetMenu = document.getElementById(`dropdown-menu-${id}`);
            const wasActive = targetMenu.classList.contains('active');
            document.querySelectorAll('.row-action-menu.active').forEach(m => m.classList.remove('active'));
            if (!wasActive) {
                targetMenu.classList.add('active');
            }
        }

        // Copy Shortcode with Toast Notification
        function copyShortcode(shortcode) {
            navigator.clipboard.writeText(shortcode).then(() => {
                showToast(`Copied shortcode to clipboard: ${shortcode}`);
            }).catch(() => {
                showToast(`Shortcode: ${shortcode}`);
            });
        }

        // Bulk Actions Handler
        function handleBulkActions() {
            const action = document.getElementById('bulkActionsSelect').value;
            if (!action) {
                showToast('Please select a bulk action first.');
                return;
            }
            if (selectedFormIds.size === 0) {
                showToast('Please select at least one form row checkbox.');
                return;
            }

            if (action === 'delete') {
                const count = selectedFormIds.size;
                if (!confirm(`Are you sure you want to delete the ${count} selected form(s) from Brilliant Directories and localhost databases?`)) {
                    document.getElementById('bulkActionsSelect').value = '';
                    return;
                }

                showToast(`Deleting ${count} form(s) from Brilliant Directories and localhost database...`);

                const idsToDelete = Array.from(selectedFormIds);
                const namesToDelete = [];
                idsToDelete.forEach(id => {
                    const f = formsData.find(item => item.id == id);
                    if (f && f.form_name) {
                        namesToDelete.push(f.form_name);
                    }
                });

                let basePath = window.location.pathname.split('?')[0];
                if (!basePath.endsWith('.php')) {
                    basePath = basePath.replace(/\/+$/, '') + '/formBuilder.php';
                }
                const deleteUrl = basePath + '?action=delete_forms';

                fetch(deleteUrl, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'delete_forms',
                        form_ids: idsToDelete,
                        form_names: namesToDelete
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success' && Array.isArray(data.forms)) {
                        formsData = mapDatabaseForms(data.forms);
                        selectedFormIds.clear();
                        updateSelectedSummary();
                        renderFormsTable();
                        showToast(data.message || 'Selected forms deleted successfully.');
                    } else {
                        showToast('Failed to delete selected forms: ' + (data.message || 'Unknown error occurred.'));
                    }
                })
                .catch(err => {
                    console.error('Bulk delete error:', err);
                    showToast('Bulk delete error: ' + (err.message || 'Network connection failed.'));
                });

                document.getElementById('bulkActionsSelect').value = '';
                return;
            } else if (action === 'duplicate') {
                selectedFormIds.forEach(id => {
                    const original = formsData.find(f => f.id === id);
                    if (original) {
                        const newId = Date.now() + Math.floor(Math.random() * 1000);
                        formsData.unshift({
                            id: newId,
                            name: `Copy of ${original.name}`,
                            shortcode: `[form=copy_of_${original.shortcode.replace('[form=', '').replace(']', '')}]`,
                            lastUpdate: '11/02/2026',
                            type: original.type,
                            status: 'active',
                            previewStyle: original.previewStyle,
                            fields: JSON.parse(JSON.stringify(original.fields))
                        });
                    }
                });
                selectedFormIds.clear();
                updateSelectedSummary();
                renderFormsTable();
                showToast('Selected forms duplicated successfully.');
            } else if (action === 'export') {
                const codes = formsData.filter(f => selectedFormIds.has(f.id)).map(f => f.shortcode).join('\n');
                navigator.clipboard.writeText(codes);
                showToast(`Copied ${selectedFormIds.size} shortcode(s) to clipboard.`);
            }
            document.getElementById('bulkActionsSelect').value = '';
        }

        // Single Form Delete: Requirement 1 - Delete from Brilliant Directories and localhost databases through the API
        async function deleteForm(id) {
            // Close any open action menu
            document.querySelectorAll('.row-action-menu.active').forEach(m => m.classList.remove('active'));

            const form = formsData.find(f => f.id == id);
            if (!form) return;

            if (!confirm(`Are you sure you want to delete "${form.name}"?`)) {
                return;
            }

            showToast(`Deleting form "${form.name}" from Brilliant Directories and localhost database...`);

            try {
                let basePath = window.location.pathname.split('?')[0];
                if (!basePath.endsWith('.php')) {
                    basePath = basePath.replace(/\/+$/, '') + '/formBuilder.php';
                }
                const deleteUrl = basePath + '?action=delete_form';

                const response = await fetch(deleteUrl, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'delete_form',
                        form_id: form.id,
                        form_name: form.form_name || (form.shortcode ? form.shortcode.replace(/^\[form=/, '').replace(/\]$/, '') : '')
                    })
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }

                const data = await response.json();

                if (data.status === 'success' && Array.isArray(data.forms)) {
                    // Update formsData directly from actual database records returned by API
                    formsData = mapDatabaseForms(data.forms);
                    selectedFormIds.delete(id);
                    updateSelectedSummary();
                    renderFormsTable();
                    showToast(data.message || `Form "${form.name}" was deleted successfully.`);
                } else {
                    showToast('Failed to delete form: ' + (data.message || 'Unknown error occurred.'));
                }
            } catch (err) {
                console.error('Delete form error:', err);
                showToast('Delete error: ' + (err.message || 'Network connection failed.'));
            }
        }

        // Clone Single Form
        function cloneExistingForm(id) {
            const original = formsData.find(f => f.id === id);
            if (!original) return;
            const newId = Date.now();
            const newForm = {
                id: newId,
                name: `Copy of ${original.name}`,
                shortcode: `[form=copy_of_${original.shortcode.replace('[form=', '').replace(']', '')}]`,
                lastUpdate: '11/02/2026',
                type: original.type,
                status: 'active',
                previewStyle: original.previewStyle,
                fields: JSON.parse(JSON.stringify(original.fields))
            };
            formsData.unshift(newForm);
            renderFormsTable();
            showToast(`Created duplicate: "${newForm.name}"`);
        }

        // Open Form Preview Modal
        function openPreviewModal(id) {
            const form = formsData.find(f => f.id === id);
            if (!form) return;
            currentPreviewForm = form;
            document.getElementById('modalPreviewTitle').innerHTML = `<i class="fa-solid fa-eye" style="margin-right: 8px;"></i> Preview: ${escapeHtml(form.name)}`;
            document.getElementById('previewFormHeading').textContent = form.name;
            
            // Resolve fields from live DB / memory if available
            const formFieldsDbMap = {
                13: dbForm13Fields,
                16: dbForm13Fields,
                6: dbForm6Fields,
                66: dbForm6Fields,
                69: dbForm6Fields,
                33: dbForm33Fields,
                30: dbForm33Fields,
                31: dbForm31Fields,
                32: dbForm32Fields,
                19: dbForm19Fields,
                18: dbForm18Fields,
                20: dbForm20Fields,
                22: dbForm6Fields,
                23: dbForm33Fields,
                24: dbForm31Fields,
                25: dbForm32Fields,
                26: dbForm19Fields,
                27: dbForm18Fields,
                28: dbForm20Fields
            };
            const fieldsToRender = (formFieldsDbMap[id] && formFieldsDbMap[id].length > 0) ? formFieldsDbMap[id] : form.fields;

            const container = document.getElementById('previewFormFieldsContainer');
            let fieldsHtml = '';
            
            fieldsToRender.forEach((field, idx) => {
                const fType = (field.type || '').toString();
                // Skip internal non-input elements
                if (['Honeypot', 'HoneyPot', 'recaptcha', 'Hidden Field', 'Submit Form Button', 'Security - Honeypot Field'].includes(fType)) return;
                if (['additional_replies', 'url_from', 'lead_notes', 'changeactionform', 'bd_hpc'].includes(field.variable)) return;
                if (fType.includes('Widget') || (fType === 'Custom HTML' && !field.label)) return;

                const cleanLabel = getCleanLabel(field.label, field.placeholder || field.variable || 'Field');
                const cleanPlaceholder = getCleanPlaceholder(field.placeholder, field.label);
                const reqStar = field.required ? '<span style="color:#ef4444; margin-right:3px;">*</span>' : '';

                fieldsHtml += `
                    <div style="margin-bottom: 14px;">
                        <label style="display: block; font-weight: 600; margin-bottom: 4px; color: #334155; font-size: 12.5px;">${reqStar}${escapeHtml(cleanLabel)}</label>
                        ${renderGenericFieldInput(field, cleanPlaceholder, cleanLabel)}
                        ${field.helpText ? `<div style="font-size:11.5px; color:#64748b; margin-top:3px;">${escapeHtml(field.helpText)}</div>` : ''}
                    </div>
                `;
            });

            container.innerHTML = `
                <div style="margin-bottom: 14px; font-size: 11.5px; color: #64748b; background: #f8fafc; padding: 8px 12px; border-radius: 4px; border: 1px dashed #cbd5e1;">
                    <strong>Embed Code:</strong> <code>${escapeHtml(form.shortcode)}</code> &nbsp;|&nbsp; <strong>Type:</strong> ${escapeHtml(form.type || 'Standard')}
                </div>
                ${fieldsHtml}
                <div style="margin-top: 18px; text-align: left;">
                    <button type="button" class="btn-new-form" style="padding: 8px 24px;">Submit Form</button>
                </div>
            `;

            document.getElementById('previewModalOverlay').classList.add('active');
        }

        function editFormFromPreview() {
            closeModal('previewModalOverlay');
            if (currentPreviewForm) {
                if (currentPreviewForm.id === 22 || currentPreviewForm.form_name === 'whmcs_signup_paid' || (currentPreviewForm.name && currentPreviewForm.name.toLowerCase().includes('sign up - paid'))) {
                    openEditFormBuilder(22);
                } else if (currentPreviewForm.id === 13 || currentPreviewForm.id === 16 || currentPreviewForm.form_name === 'signup_free' || (currentPreviewForm.name && currentPreviewForm.name.toLowerCase().includes('sign up - free'))) {
                    openEditFormBuilder(13);
                } else if (currentPreviewForm.id === 20 || currentPreviewForm.id === 28 || (currentPreviewForm.name && currentPreviewForm.name.toLowerCase().includes('additional details'))) {
                    openEditFormBuilder(20);
                } else if (currentPreviewForm.id === 18 || currentPreviewForm.id === 27 || (currentPreviewForm.name && currentPreviewForm.name.toLowerCase().includes('about'))) {
                    openEditFormBuilder(18);
                } else if (currentPreviewForm.id === 19 || currentPreviewForm.id === 26 || (currentPreviewForm.name && currentPreviewForm.name.toLowerCase().includes('contact details'))) {
                    openEditFormBuilder(19);
                } else if (currentPreviewForm.id === 32 || currentPreviewForm.id === 25 || (currentPreviewForm.name && currentPreviewForm.name.toLowerCase().includes('properties'))) {
                    openEditFormBuilder(32);
                } else if (currentPreviewForm.id === 31 || currentPreviewForm.id === 24 || (currentPreviewForm.name && currentPreviewForm.name.toLowerCase().includes('events'))) {
                    openEditFormBuilder(31);
                } else if (currentPreviewForm.id === 33 || currentPreviewForm.id === 30 || currentPreviewForm.id === 23 || (currentPreviewForm.name && currentPreviewForm.name.toLowerCase().includes('get matched'))) {
                    openEditFormBuilder(33);
                } else if (currentPreviewForm.id === 6 || (currentPreviewForm.name && currentPreviewForm.name.toLowerCase().includes('contact us'))) {
                    openEditFormBuilder(6);
                } else {
                    openEditFormModal(currentPreviewForm.id);
                }
            }
        }

        let isSlugManuallyEdited = false;

        // Validation helpers for Create New Form Modal
        function showFieldError(inputId, errorId, message) {
            const input = document.getElementById(inputId);
            const error = document.getElementById(errorId);
            if (input) input.classList.add('input-error');
            if (error) {
                error.textContent = message;
                error.classList.add('visible');
            }
        }

        function clearFieldError(inputId, errorId) {
            const input = document.getElementById(inputId);
            const error = document.getElementById(errorId);
            if (input) input.classList.remove('input-error');
            if (error) {
                error.textContent = '';
                error.classList.remove('visible');
            }
        }

        function validateCreateForm() {
            let isValid = true;
            const nameInput = document.getElementById('formNameInput');
            const slugInput = document.getElementById('formSlugInput');
            const nameVal = nameInput ? nameInput.value.trim() : '';
            const slugVal = slugInput ? slugInput.value.trim() : '';

            if (!nameVal) {
                showFieldError('formNameInput', 'formNameError', 'Form Nickname is required.');
                isValid = false;
            } else {
                clearFieldError('formNameInput', 'formNameError');
            }

            if (!slugVal) {
                showFieldError('formSlugInput', 'formSlugError', 'Form Variable Name is required.');
                isValid = false;
            } else if (!/^[a-z0-9_]+$/.test(slugVal)) {
                showFieldError('formSlugInput', 'formSlugError', 'Variable name can only include lowercase letters and underscores.');
                isValid = false;
            } else {
                clearFieldError('formSlugInput', 'formSlugError');
            }

            return isValid;
        }

        // Open New Form Modal (Exact Match to Screenshot)
        function openNewFormModal() {
            document.getElementById('formModalTitle').textContent = 'Create New Form';
            document.getElementById('editFormId').value = '';
            
            const nameInput = document.getElementById('formNameInput');
            const slugInput = document.getElementById('formSlugInput');
            nameInput.value = '';
            slugInput.value = '';
            
            clearFieldError('formNameInput', 'formNameError');
            clearFieldError('formSlugInput', 'formSlugError');
            isSlugManuallyEdited = false;

            const submitBtn = document.getElementById('btnSaveFormSubmit');
            if (submitBtn) submitBtn.textContent = 'Save & Continue';

            document.getElementById('newFormModalOverlay').classList.add('active');
            setTimeout(() => {
                if (nameInput) nameInput.focus();
            }, 80);
        }

        // Open Edit Form Modal
        function openEditFormModal(id) {
            openEditFormSettingsModal(id);
        }

        // =========================================================
        // EDIT FORM SETTINGS MODAL FUNCTIONALITY (EXACT SCREENSHOT)
        // =========================================================
        let currentEditingSettingsFormId = 26;

        function handleFormActionTypeChange(actionType) {
            const redirectGroup = document.getElementById('groupEnterRedirectUrl');
            const successGroup = document.getElementById('groupSuccessMessageText');
            const subGrid = document.getElementById('submissionSettingsGrid');
            actionType = (actionType || '').trim();

            if (actionType === 'redirect') {
                if (redirectGroup) redirectGroup.style.display = 'block';
                if (successGroup) successGroup.style.display = 'block';
                if (subGrid) subGrid.classList.remove('single-col');
            } else if (actionType === 'widget' || actionType === 'notification') {
                if (redirectGroup) redirectGroup.style.display = 'none';
                if (successGroup) successGroup.style.display = 'block';
                if (subGrid) subGrid.classList.remove('single-col');
            } else {
                if (redirectGroup) redirectGroup.style.display = 'none';
                if (successGroup) successGroup.style.display = 'none';
                if (subGrid) subGrid.classList.add('single-col');
            }
        }
        window.handleFormActionTypeChange = handleFormActionTypeChange;

        function switchSettingsTab(tabName) {
            const tabs = ['submission', 'email', 'developer'];
            tabs.forEach(t => {
                const btn = document.getElementById('btnTab' + t.charAt(0).toUpperCase() + t.slice(1));
                let paneId = 'pane' + t.charAt(0).toUpperCase() + t.slice(1) + 'Settings';
                if (t === 'email') paneId = 'paneEmailNotifications';
                const pane = document.getElementById(paneId);
                if (btn) {
                    if (t === tabName) btn.classList.add('active');
                    else btn.classList.remove('active');
                }
                if (pane) {
                    if (t === tabName) pane.classList.add('active');
                    else pane.classList.remove('active');
                }
            });
        }

        function toggleSettingsSwitch(switchName) {
            const btn = document.getElementById('toggle_' + switchName);
            const input = document.getElementById('setting_' + switchName);
            if (!btn || !input) return;

            let curVal = parseInt(input.value, 10) || 0;
            let newVal = (curVal === 1) ? 0 : 1;
            input.value = newVal;

            if (newVal === 1) {
                btn.classList.add('active');
                const span = btn.querySelector('span');
                if (span) span.textContent = 'ON';
            } else {
                btn.classList.remove('active');
                const span = btn.querySelector('span');
                if (span) span.textContent = 'OFF';
            }
        }

        function populateSettingsModalFields(settings, formId) {
            formId = parseInt(formId, 10) || activeFormId || 6;
            const form = formsData.find(f => f.id === formId) || {};

            const formTitle = settings.form_title || settings.name || form.name || 'Website - Contact Us';
            const formName = settings.form_name || (form.shortcode ? form.shortcode.replace('[form=', '').replace(']', '') : 'contact_form');

            // Set Form Name in Top Input
            const titleInput = document.getElementById('setting_form_title');
            if (titleInput) titleInput.value = formTitle;

            // Header Title
            const headerTitle = document.getElementById('editSettingsModalHeading');
            if (headerTitle) headerTitle.textContent = 'Edit Form Editor';

            // Populate Submission Settings
            const actionTypeSelect = document.getElementById('setting_form_action_type');
            const currentActionType = (settings.form_action_type || (formId === 6 ? 'notification' : 'default')).trim();
            if (actionTypeSelect) {
                actionTypeSelect.value = currentActionType;
            }

            // Dynamic visibility of Enter Redirect URL and Success Message Text based on actionType
            handleFormActionTypeChange(currentActionType);

            const targetInput = document.getElementById('setting_form_target');
            if (targetInput) {
                targetInput.value = settings.form_target || '';
            }

            const successMsgInput = document.getElementById('setting_form_success_message');
            if (successMsgInput) {
                successMsgInput.value = (settings.form_success_message !== undefined && settings.form_success_message !== null && settings.form_success_message !== '') 
                    ? settings.form_success_message 
                    : 'Your Message Has Been Sent';
            }

            // Populate Email Notifications
            const emailUserOn = (settings.form_email_on !== undefined) ? parseInt(settings.form_email_on, 10) : (formId === 6 ? 1 : 0);
            const emailUserInput = document.getElementById('setting_form_email_on');
            const emailUserBtn = document.getElementById('toggle_form_email_on');
            if (emailUserInput) emailUserInput.value = emailUserOn;
            if (emailUserBtn) {
                if (emailUserOn === 1) {
                    emailUserBtn.classList.add('active');
                    const span = emailUserBtn.querySelector('span');
                    if (span) span.textContent = 'ON';
                } else {
                    emailUserBtn.classList.remove('active');
                    const span = emailUserBtn.querySelector('span');
                    if (span) span.textContent = 'OFF';
                }
            }

            const emailTemplateSelect = document.getElementById('setting_email_template');
            if (emailTemplateSelect) {
                emailTemplateSelect.value = settings.email_template || 'contact-us';
            }

            const emailAdminOn = (settings.email_admin !== undefined) ? parseInt(settings.email_admin, 10) : (formId === 6 ? 1 : 0);
            const emailAdminInput = document.getElementById('setting_email_admin');
            const emailAdminBtn = document.getElementById('toggle_email_admin');
            if (emailAdminInput) emailAdminInput.value = emailAdminOn;
            if (emailAdminBtn) {
                if (emailAdminOn === 1) {
                    emailAdminBtn.classList.add('active');
                    const span = emailAdminBtn.querySelector('span');
                    if (span) span.textContent = 'ON';
                } else {
                    emailAdminBtn.classList.remove('active');
                    const span = emailAdminBtn.querySelector('span');
                    if (span) span.textContent = 'OFF';
                }
            }

            const emailAdminTemplateSelect = document.getElementById('setting_email_template_admin');
            if (emailAdminTemplateSelect) {
                emailAdminTemplateSelect.value = settings.email_template_admin || 'contact-form-submission';
            }

            const emailRecipientInput = document.getElementById('setting_form_email_recipient');
            if (emailRecipientInput) {
                emailRecipientInput.value = settings.form_email_recipient || settings.email_recipient || 'lavanya24.in@gmail.com';
            }

            // Populate Developer Settings
            const systemNameInput = document.getElementById('setting_form_name');
            if (systemNameInput) {
                systemNameInput.value = formName;
            }

            const layoutSelect = document.getElementById('setting_form_layout');
            if (layoutSelect) {
                layoutSelect.value = settings.form_layout || (formId === 6 || formId === 22 || formId === 18 || formId === 27 ? 'bootstrapvertical' : 'bootstrap');
            }

            const placeholderOn = parseInt(settings.label_to_placeholder ?? settings.field_placeholder ?? 0, 10);
            const placeholderInput = document.getElementById('setting_field_placeholder');
            const placeholderBtn = document.getElementById('toggle_field_placeholder');
            if (placeholderInput) placeholderInput.value = placeholderOn;
            if (placeholderBtn) {
                if (placeholderOn === 1) {
                    placeholderBtn.classList.add('active');
                    const span = placeholderBtn.querySelector('span');
                    if (span) span.textContent = 'ON';
                } else {
                    placeholderBtn.classList.remove('active');
                    const span = placeholderBtn.querySelector('span');
                    if (span) span.textContent = 'OFF';
                }
            }

            const classInput = document.getElementById('setting_form_class');
            if (classInput) {
                classInput.value = settings.form_class || (formId === 18 || formId === 27 ? 'form-group' : 'form-control');
            }

            const elementIdInput = document.getElementById('setting_form_element_id');
            if (elementIdInput) {
                elementIdInput.value = settings.form_element_id || (formId === 6 ? 'contact_form_bootstrap' : ((formId === 19 || formId === 26) ? 'myform' : ''));
            }

            const shortCodeInput = document.getElementById('setting_short_code');
            if (shortCodeInput) {
                shortCodeInput.value = settings.short_code || (formId === 6 ? 'custom-signup-form' : (formId === 22 ? '[form=whmcs_signup_paid]' : ''));
            }

            const styleInput = document.getElementById('setting_form_style');
            if (styleInput) {
                styleInput.value = settings.form_style || '';
            }

            const urlInput = document.getElementById('setting_form_url');
            if (urlInput) {
                urlInput.value = settings.form_url || (formId === 6 ? '/api/widget/json/post/Bootstrap%20Theme%20-%20Function%20-%20Save%20Form' : (formId === 22 ? '/api/widget/json/get/Bootstrap%20Theme%20-%20Account%20-%20Signup%20Actions' : ''));
            }

            const actionDivInput = document.getElementById('setting_form_action_div');
            if (actionDivInput) {
                actionDivInput.value = settings.form_action_div || '';
            }

            const tableSelect = document.getElementById('setting_form_table');
            if (tableSelect) {
                const desiredTable = settings.form_table || (formId === 6 ? 'website_contacts' : 'users_data');
                tableSelect.value = desiredTable;
                if (!tableSelect.dataset.pkListenerBound) {
                    tableSelect.dataset.pkListenerBound = '1';
                    tableSelect.addEventListener('change', function() {
                        const selOpt = tableSelect.options[tableSelect.selectedIndex];
                        const pk = selOpt ? (selOpt.getAttribute('data-pk') || '') : '';
                        const pkInp = document.getElementById('setting_table_index');
                        if (pkInp && pk) {
                            pkInp.value = pk;
                        }
                    });
                }
            }

            const tableIndexInput = document.getElementById('setting_table_index');
            if (tableIndexInput) {
                tableIndexInput.value = settings.table_index || (formId === 6 ? 'ID' : 'user_id');
            }
        }

        function openEditFormSettingsModal(formId) {
            formId = parseInt(formId, 10) || activeFormId || 64;
            currentEditingSettingsFormId = formId;

            const form = formsData.find(f => f.id == formId || f.form_id == formId);
            const formNameParam = form ? ('&form_name=' + encodeURIComponent(form.form_name)) : '';

            // Prioritize memory/DB settings
            let settings = (typeof allDbFormSettings !== 'undefined' && allDbFormSettings[formId]) ? Object.assign({}, allDbFormSettings[formId]) : {};

            // Fallback to localStorage if not yet loaded in memory
            try {
                const localSaved = localStorage.getItem('form_settings_' + formId);
                if (localSaved && Object.keys(settings).length === 0) {
                    const parsed = JSON.parse(localSaved);
                    if (parsed && typeof parsed === 'object') {
                        settings = Object.assign({}, settings, parsed);
                    }
                }
            } catch (e) {}

            // Populate modal immediately with cached/local DB settings
            populateSettingsModalFields(settings, formId);

            // Reset Tab to Submission Settings
            switchSettingsTab('submission');

            // Open Modal
            document.getElementById('editFormSettingsModalOverlay').classList.add('active');

            // Asynchronously fetch freshest approved DB tables & settings
            fetch('formBuilder.php?action=get_form_tables', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(r => r.json()).then(tblRes => {
                if (tblRes && tblRes.success && Array.isArray(tblRes.tables)) {
                    const tableSelect = document.getElementById('setting_form_table');
                    if (tableSelect) {
                        const prevVal = tableSelect.value;
                        tableSelect.innerHTML = tblRes.tables.map(t => `<option value="${escapeHtml(t.table)}" data-pk="${escapeHtml(t.primary_key || '')}">${escapeHtml(t.table)}</option>`).join('');
                        if (prevVal) tableSelect.value = prevVal;
                    }
                }
            }).catch(() => {});

            // Asynchronously fetch freshest settings from local DB to ensure full accuracy
            fetch(`formBuilder.php?action=get_form_settings&id=${formId}${formNameParam}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(r => r.json()).then(res => {
                if (res && res.success && res.data && currentEditingSettingsFormId === formId) {
                    if (typeof allDbFormSettings !== 'undefined') {
                        allDbFormSettings[formId] = Object.assign({}, allDbFormSettings[formId] || {}, res.data);
                    }
                    populateSettingsModalFields(res.data, formId);
                }
            }).catch(e => console.error('Error fetching latest settings for modal:', e));
        }

        async function syncCurrentFormSettingsFromBd(targetFormId, showToastNotification = true) {
            const formId = parseInt(targetFormId, 10) || currentEditingSettingsFormId || activeFormId || 64;
            const form = formsData.find(f => f.id == formId || f.form_id == formId);
            const formNameParam = form ? ('&form_name=' + encodeURIComponent(form.form_name)) : '';

            const syncBtn = document.getElementById('btnSyncSettingsBd');
            const originalBtnHtml = syncBtn ? syncBtn.innerHTML : '<i class="fa-solid fa-arrows-rotate"></i> <span>Sync from BD</span>';

            if (syncBtn) {
                syncBtn.disabled = true;
                syncBtn.innerHTML = '<i class="fa-solid fa-arrows-rotate fa-spin"></i> <span>Syncing...</span>';
            }

            try {
                const res = await fetch(`formBuilder.php?action=get_form_settings&id=${formId}${formNameParam}&sync_bd=1`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json();

                if (data && data.success && data.data) {
                    const freshSettings = data.data;

                    // Update memory store
                    if (typeof allDbFormSettings !== 'undefined') {
                        allDbFormSettings[formId] = Object.assign({}, allDbFormSettings[formId] || {}, freshSettings);
                    }

                    // Remove stale localStorage entry
                    try {
                        localStorage.removeItem('form_settings_' + formId);
                    } catch (e) {}

                    // If modal is currently editing this form, update form fields live
                    if (currentEditingSettingsFormId === formId) {
                        populateSettingsModalFields(freshSettings, formId);
                    }

                    // Update formsData entry if present
                    const fData = formsData.find(f => f.id === formId);
                    if (fData && freshSettings.form_title) {
                        fData.name = freshSettings.form_title;
                    }

                    if (showToastNotification) {
                        showToast(`Settings for "${freshSettings.form_title || 'Form'}" fetched & synced from Brilliant Directories!`);
                    }
                } else if (showToastNotification) {
                    showToast('Could not fetch settings from Brilliant Directories API.', 'error');
                }
            } catch (err) {
                console.error('Failed to sync settings from BD:', err);
                if (showToastNotification) {
                    showToast('Network error while syncing from Brilliant Directories.', 'error');
                }
            } finally {
                if (syncBtn) {
                    syncBtn.disabled = false;
                    syncBtn.innerHTML = originalBtnHtml;
                }
            }
        }

        function handleEditSettingsOverlayClick(e) {
            if (e.target && e.target.id === 'editFormSettingsModalOverlay') {
                closeModal('editFormSettingsModalOverlay');
            }
        }

        async function saveCurrentFormSettings() {
            const formId = currentEditingSettingsFormId;
            const formTitle = document.getElementById('setting_form_title').value.trim();
            const formName = document.getElementById('setting_form_name').value.trim();
            const actionType = document.getElementById('setting_form_action_type').value;
            const redirectUrl = document.getElementById('setting_form_target') ? document.getElementById('setting_form_target').value.trim() : '';
            const successMsg = document.getElementById('setting_form_success_message') ? document.getElementById('setting_form_success_message').value.trim() : 'Your Message Has Been Sent';
            const emailUserOn = parseInt(document.getElementById('setting_form_email_on').value, 10) || 0;
            const emailTemplate = document.getElementById('setting_email_template').value;
            const emailAdminOn = parseInt(document.getElementById('setting_email_admin').value, 10) || 0;
            const emailTemplateAdmin = document.getElementById('setting_email_template_admin').value;
            const adminRecipient = document.getElementById('setting_form_email_recipient').value.trim();
            const formLayout = document.getElementById('setting_form_layout').value;
            const fieldPlaceholder = parseInt(document.getElementById('setting_field_placeholder').value, 10) || 0;
            const formClass = document.getElementById('setting_form_class').value.trim();
            const elementId = document.getElementById('setting_form_element_id').value.trim();
            const shortCode = document.getElementById('setting_short_code').value.trim();
            const formStyle = document.getElementById('setting_form_style').value.trim();
            const formUrl = document.getElementById('setting_form_url').value.trim();
            const actionDiv = document.getElementById('setting_form_action_div').value.trim();
            const formTable = document.getElementById('setting_form_table').value;
            const tableIndex = document.getElementById('setting_table_index').value.trim();

            const payload = {
                form_id: formId,
                form_name: formName,
                form_title: formTitle,
                form_action_type: actionType,
                form_target: redirectUrl,
                form_success_message: successMsg,
                form_email_on: emailUserOn,
                email_template: emailTemplate,
                email_admin: emailAdminOn,
                email_template_admin: emailTemplateAdmin,
                form_email_recipient: adminRecipient,
                form_layout: formLayout,
                field_placeholder: fieldPlaceholder,
                label_to_placeholder: fieldPlaceholder,
                form_class: formClass,
                form_element_id: elementId,
                short_code: shortCode,
                form_style: formStyle,
                form_url: formUrl,
                form_action_div: actionDiv,
                form_table: formTable,
                table_index: tableIndex
            };

            const btnTop = document.getElementById('btnSaveSettingsTop');
            const btnBottom = document.getElementById('btnSaveSettingsBottom');
            const origTopText = btnTop ? btnTop.innerHTML : 'Save Changes';
            const origBottomText = btnBottom ? btnBottom.innerHTML : 'Save Changes';

            if (btnTop) {
                btnTop.disabled = true;
                btnTop.innerHTML = '<i class="fa-solid fa-spinner fa-spin" style="margin-right: 6px;"></i> Saving &amp; Syncing...';
            }
            if (btnBottom) {
                btnBottom.disabled = true;
                btnBottom.innerHTML = '<i class="fa-solid fa-spinner fa-spin" style="margin-right: 6px;"></i> Saving &amp; Syncing...';
            }

            try {
                const res = await fetch('formBuilder.php?action=save_form_settings', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();

                // Update in-memory objects
                if (!allDbFormSettings[formId]) allDbFormSettings[formId] = {};
                Object.assign(allDbFormSettings[formId], payload);

                // Update legacy alias mappings if applicable
                const aliasReverseMap = { 66: 6, 69: 6, 13: 16, 64: 33, 67: 31, 65: 32, 19: 26, 18: 27, 20: 28, 63: 22 };
                if (aliasReverseMap[formId]) {
                    if (!allDbFormSettings[aliasReverseMap[formId]]) allDbFormSettings[aliasReverseMap[formId]] = {};
                    Object.assign(allDbFormSettings[aliasReverseMap[formId]], payload);
                }

                // Update formsData
                const targetForm = formsData.find(f => f.id == formId || f.form_id == formId || (f.form_name && f.form_name == formName));
                if (targetForm) {
                    targetForm.name = formTitle;
                    targetForm.form_title = formTitle;
                    targetForm.shortcode = `[form=${formName}]`;
                    targetForm.lastUpdate = new Date().toLocaleDateString('en-US');
                }

                // Persist to localStorage
                try {
                    localStorage.setItem('form_settings_' + formId, JSON.stringify(payload));
                } catch (e) {}

                // Update page heading if editing the currently active form
                if (formId === activeFormId) {
                    const headingEl = document.getElementById('builderFormTitleHeading');
                    if (headingEl) headingEl.textContent = formTitle;
                    document.title = "StitchShe Administration - Form Builder: " + formTitle;
                }

                if (data && data.bd_synced) {
                    showToast(`Form settings for "${formTitle}" saved & synchronized with Brilliant Directories!`);
                } else {
                    showToast(`Form settings for "${formTitle}" saved successfully!`);
                }

                // Close modal
                closeModal('editFormSettingsModalOverlay');
                renderFormsTable();
            } catch (err) {
                console.error('Error saving form settings:', err);
                showToast(`Form settings saved locally!`, 'warning');
                closeModal('editFormSettingsModalOverlay');
                renderFormsTable();
            } finally {
                if (btnTop) {
                    btnTop.disabled = false;
                    btnTop.innerHTML = origTopText;
                }
                if (btnBottom) {
                    btnBottom.disabled = false;
                    btnBottom.innerHTML = origBottomText;
                }
            }
        }

        // Handle Save Form (New or Update with Two-Way Synchronization)
        async function handleSaveForm(e) {
            e.preventDefault();
            
            if (!validateCreateForm()) {
                return;
            }

            const editId = document.getElementById('editFormId').value;
            const name = document.getElementById('formNameInput').value.trim();
            const slug = document.getElementById('formSlugInput').value.trim().toLowerCase().replace(/[^a-z0-9_]/g, '_');
            const shortcode = `[form=${slug}]`;
            const submitBtn = document.getElementById('btnSaveFormSubmit');
            const originalBtnText = submitBtn ? submitBtn.innerHTML : 'Save &amp; Continue';

            // Show loading & disable button
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin" style="margin-right: 6px;"></i> Saving &amp; Syncing...';
            }

            try {
                // Post form creation to backend API for two-way sync (Local DB + BD API)
                const formData = new FormData();
                formData.append('action', 'create_form');
                formData.append('form_title', name); // Form Nickname -> form_title
                formData.append('form_name', slug);  // Form Variable Name -> form_name

                const response = await fetch('formBuilder.php?action=create_form', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                const result = await response.json();

                if (result.status === 'success') {
                    const serverForm = result.form || {};
                    const newId = serverForm.id || Date.now();

                    // Infer category type from name
                    let inferredType = "Member";
                    if (/feature|blog|classified|event|photo|coupon|property|job|video/i.test(name)) {
                        inferredType = "Feature";
                    } else if (/billing|account|checkout|payment|invoice/i.test(name)) {
                        inferredType = "Account";
                    } else if (/contact|newsletter|general|inquiry/i.test(name)) {
                        inferredType = "General";
                    }

                    // Avoid duplicates in formsData array
                    const existingIndex = formsData.findIndex(f => (f.name && f.name.toLowerCase() === name.toLowerCase()) || f.shortcode === shortcode || f.id == newId);
                    const realFormName = serverForm.form_name || slug;
                    const realFormTitle = serverForm.form_title || name;
                    const realFields = (serverForm.fields && Array.isArray(serverForm.fields) && serverForm.fields.length > 0) ? serverForm.fields : [];
                    
                    const formItem = {
                        id: newId,
                        form_id: newId,
                        name: realFormTitle,
                        form_title: realFormTitle,
                        form_name: realFormName,
                        shortcode: shortcode,
                        lastUpdate: serverForm.lastUpdate || (new Date().toLocaleDateString('en-US', { month: '2-digit', day: '2-digit', year: 'numeric' })),
                        type: inferredType,
                        status: "active",
                        previewStyle: inferredType === 'Account' ? 'billing' : (inferredType === 'Feature' ? 'blog' : 'standard'),
                        fields: realFields
                    };

                    if (existingIndex >= 0) {
                        formsData[existingIndex] = formItem;
                    } else {
                        formsData.unshift(formItem);
                    }

                    if (typeof formFieldsDbMap !== 'undefined') {
                        formFieldsDbMap[newId] = realFields;
                    }
                    if (typeof formFieldsDbMapByName !== 'undefined' && realFormName) {
                        formFieldsDbMapByName[realFormName.toLowerCase()] = realFields;
                    }

                    showToast(`Form "${realFormTitle}" created with default fields!`);
                    closeModal('newFormModalOverlay');
                    renderFormsTable();
                    openEditFormBuilder(newId);
                } else {
                    showToast('Sync error: ' + (result.message || 'Unable to save form.'));
                }
            } catch (err) {
                console.error('Save form error:', err);
                showToast('Network error while synchronizing form with server.');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                }
            }
        }

        // Handle clicking outside modal card to close
        function handleModalOverlayClick(e) {
            if (e.target && e.target.id === 'newFormModalOverlay') {
                closeModal('newFormModalOverlay');
            }
        }

        // Help Center Modal
        function openHelpCenter() {
            document.getElementById('helpModalOverlay').classList.add('active');
        }

        // Close Modal
        function closeModal(id) {
            const modal = document.getElementById(id);
            if (modal) modal.classList.remove('active');
            if (id === 'newFormModalOverlay') {
                clearFieldError('formNameInput', 'formNameError');
                clearFieldError('formSlugInput', 'formSlugError');
            }
        }

        // Toast Feedback Alert
        let toastTimeout;
        function showToast(message) {
            const toast = document.getElementById('appToast');
            const msgEl = document.getElementById('toastMessage');
            if (!toast || !msgEl) return;
            msgEl.textContent = message;
            toast.classList.add('show');
            clearTimeout(toastTimeout);
            toastTimeout = setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }

        // Utility: escape HTML
        function escapeHtml(str) {
            if (!str) return '';
            return str
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        // Live Chat Greeting Toggle
        function toggleChatGreeting() {
            showToast('Support Agent: Hello! How can we assist you with Form ID ' + (activeFormId || 6) + ' today?');
        }

    </script>
</body>
</html>
