<?php
// Widget: BDGS-CAU-ImageUpload (admin viewport)
// BD Forge generic image/file uploader. API-key deployable, shared-secret gated.
// Invoke: POST https://<site>/api/widget/json/post/BDGS-CAU-ImageUpload
//   JSON or form fields: secret, action, type, filename, image_extension,
//                        image_info (base64) | $_FILES[image_file], user_id,
//                        apply_setting, setting_key
// Placeholders __SHARED_SECRET__ and __REGISTRY_B64__ are injected at deploy.
// Never put a PHP close tag inside comments; no HTML before this block (headers).

header("Content-Type: application/json");

$__secret_expected = "__SHARED_SECRET__";
$__secret_still_placeholder = "__SHARED_" . "SECRET__";
if ($__secret_expected === "" || $__secret_expected === $__secret_still_placeholder || $__secret_expected === "REPLACE_WITH_SHARED_SECRET") {
    echo json_encode(array("status" => "error", "message" => "widget secret not configured"));
    exit;
}
$__registry = json_decode(base64_decode("__REGISTRY_B64__"), true);
if (!is_array($__registry)) { $__registry = array("targets" => array(), "_meta" => array()); }
$__meta = isset($__registry["_meta"]) ? $__registry["_meta"] : array();
$__targets = isset($__registry["targets"]) ? $__registry["targets"] : array();

// ---- read request (JSON body or form) ----
$__in = $_POST;
$__rawBody = file_get_contents("php://input");
if (empty($__in) && $__rawBody !== false && strlen($__rawBody) > 0) {
    $__maybe = json_decode($__rawBody, true);
    if (is_array($__maybe)) { $__in = $__maybe; }
}
$__get = isset($__in["secret"]) ? (string) $__in["secret"] : "";
if (isset($_SERVER["HTTP_X_BDGS_UPLOAD_SECRET"]) && $__get === "") {
    $__get = (string) $_SERVER["HTTP_X_BDGS_UPLOAD_SECRET"];
}
if (isset($__in["secret"]) === false && isset($_GET["secret"])) {
    $__get = (string) $_GET["secret"];
}
if (isset($_REQUEST["bdforge_debug"])) {
    echo json_encode(array(
        "status" => "success",
        "debug" => true,
        "raw_len" => strlen($__rawBody),
        "secret_present" => ($__get !== ""),
        "secret_len" => strlen($__get),
        "expected_len" => strlen($__secret_expected),
        "match" => ($__get === $__secret_expected),
        "version" => isset($__meta["version"]) ? $__meta["version"] : 0,
        "type_count" => count($__targets)
    ));
    exit;
}

// ---- auth (hash_equals when available; constant-ish fallback otherwise) ----
$__authok = false;
if ($__get !== "") {
    if (function_exists("hash_equals")) {
        $__authok = hash_equals($__secret_expected, $__get);
    } else {
        $__authok = (strlen($__get) === strlen($__secret_expected) && $__get === $__secret_expected);
    }
}
if (!$__authok) {
    echo json_encode(array("status" => "error", "message" => "unauthorized"));
    exit;
}

$__action = isset($__in["action"]) ? (string) $__in["action"] : "upload";

// ---- ping ----
if ($__action === "ping") {
    echo json_encode(array(
        "status" => "success",
        "module" => "BDGS-CAU-ImageUpload",
        "version" => isset($__meta["version"]) ? $__meta["version"] : 1,
        "types" => array_keys($__targets)
    ));
    exit;
}



// ---- get_image_settings (ratios/dimensions for client cropping) ----
if ($__action === "get_image_settings") {
    $__settings = array();
    if (function_exists("mysql") && class_exists("brilliantDirectories")) {
        $__q = mysql(brilliantDirectories::getDatabaseConfiguration("database"), "SELECT * FROM `image_settings`");
        if ($__q) {
            while ($__row = mysql_fetch_assoc($__q)) {
                $__name = isset($__row["setting_name"]) ? $__row["setting_name"] : "";
                if ($__name !== "") {
                    $__ratio = isset($__row["ratio"]) ? $__row["ratio"] : "free";
                    $__row["js_ratio"] = ($__ratio !== "free") ? str_replace(":", " / ", $__ratio) : "";
                    $__settings[$__name] = $__row;
                }
            }
        }
    }
    echo json_encode(array("status" => "success", "message" => $__settings));
    exit;
}

// ---- resolve type ----
$__type = isset($__in["type"]) ? (string) $__in["type"] : "";
if ($__type === "" || !isset($__targets[$__type])) {
    echo json_encode(array("status" => "error", "message" => "unknown upload type", "type" => $__type));
    exit;
}
$__cfg = $__targets[$__type];

// ---- required request params (registry "needs") ----
if ($__action === "upload" && isset($__cfg["needs"]) && is_array($__cfg["needs"])) {
    $__missingNeeds = array();
    foreach ($__cfg["needs"] as $__needKey) {
        $__needKey = (string) $__needKey;
        if ($__needKey === "") { continue; }
        $__v = isset($__in[$__needKey]) ? trim((string) $__in[$__needKey]) : "";
        if ($__v === "") {
            $__missingNeeds[] = $__needKey;
        }
    }
    if (count($__missingNeeds) > 0) {
        echo json_encode(array("status" => "error", "message" => "missing required params", "needs" => $__missingNeeds));
        exit;
    }
}
if ($__action === "upload" && isset($__cfg["needs_any"]) && is_array($__cfg["needs_any"])) {
    $__anyOk = false;
    foreach ($__cfg["needs_any"] as $__needKey) {
        $__needKey = (string) $__needKey;
        $__v = isset($__in[$__needKey]) ? trim((string) $__in[$__needKey]) : "";
        if ($__v !== "") { $__anyOk = true; break; }
    }
    if (!$__anyOk) {
        echo json_encode(array("status" => "error", "message" => "missing required params (one of)", "needs_any" => $__cfg["needs_any"]));
        exit;
    }
}
$__folder = isset($__cfg["folder"]) ? $__cfg["folder"] : "/uploads/";
if (isset($__in["folder"]) && is_string($__in["folder"]) && trim($__in["folder"]) !== "") {
    $__folder = trim((string) $__in["folder"]);
}
// normalize folder: must start and end with / and contain no traversal
if (substr($__folder, 0, 1) !== "/") { $__folder = "/" . $__folder; }
if (substr($__folder, -1) !== "/") { $__folder = $__folder . "/"; }
if (strpos($__folder, "..") !== false) {
    echo json_encode(array("status" => "error", "message" => "bad folder"));
    exit;
}

$__docroot = rtrim($_SERVER["DOCUMENT_ROOT"], "/");
$__absdir = $__docroot . $__folder;

// ---- delete_file / remove_category_image (cleanup / test revert / category image removal) ----
if ($__action === "delete_file" || $__action === "remove_category_image") {
    $__fn = isset($__in["file"]) ? basename((string) $__in["file"]) : "";
    $__fileDeleted = false;
    if ($__fn !== "") {
        $__path = $__absdir . $__fn;
        if (is_file($__path)) {
            $__fileDeleted = @unlink($__path);
        }
    }

    $__dbCleared = false;
    $__clearedDetails = array();
    if (function_exists("mysql") && class_exists("brilliantDirectories")) {
        $__db = brilliantDirectories::getDatabaseConfiguration("database");

        // Top level category check
        $__pid = isset($__in["profession_id"]) ? preg_replace("/[^0-9]/", "", (string)$__in["profession_id"]) : "";
        if ($__pid !== "") {
            // Find existing image on BD to delete if file was not already deleted
            if (!$__fileDeleted) {
                $__q = mysql($__db, "SELECT `image` FROM `list_professions` WHERE `profession_id` = '" . $__pid . "' LIMIT 1");
                if ($__q && mysql_num_rows($__q) > 0) {
                    $__row = mysql_fetch_assoc($__q);
                    if (!empty($__row["image"])) {
                        $__dbImg = (string)$__row["image"];
                        $__dbFn = basename($__dbImg);
                        if ($__dbFn !== "") {
                            $__p1 = $__absdir . $__dbFn;
                            if (is_file($__p1)) { @unlink($__p1); $__fileDeleted = true; }
                            $__p2 = $__docroot . $__dbImg;
                            if (is_file($__p2)) { @unlink($__p2); $__fileDeleted = true; }
                        }
                    }
                }
            }
            mysql($__db, "UPDATE `list_professions` SET `image` = '' WHERE `profession_id` = '" . $__pid . "' LIMIT 1");
            $__dbCleared = true;
            $__clearedDetails[] = array("table" => "list_professions", "profession_id" => $__pid);
        }

        // Sub / Sub-sub level category check
        $__sid = isset($__in["service_id"]) ? preg_replace("/[^0-9]/", "", (string)$__in["service_id"]) : "";
        if ($__sid !== "") {
            // Find existing image on BD to delete if file was not already deleted
            if (!$__fileDeleted) {
                $__q = mysql($__db, "SELECT `image` FROM `list_services` WHERE `service_id` = '" . $__sid . "' LIMIT 1");
                if ($__q && mysql_num_rows($__q) > 0) {
                    $__row = mysql_fetch_assoc($__q);
                    if (!empty($__row["image"])) {
                        $__dbImg = (string)$__row["image"];
                        $__dbFn = basename($__dbImg);
                        if ($__dbFn !== "") {
                            $__p1 = $__absdir . $__dbFn;
                            if (is_file($__p1)) { @unlink($__p1); $__fileDeleted = true; }
                            $__p2 = $__docroot . $__dbImg;
                            if (is_file($__p2)) { @unlink($__p2); $__fileDeleted = true; }
                        }
                    }
                }
            }
            mysql($__db, "UPDATE `list_services` SET `image` = '' WHERE `service_id` = '" . $__sid . "' LIMIT 1");
            mysql($__db, "UPDATE `users_meta` SET `value` = '' WHERE `database` = 'list_services' AND `database_id` = '" . $__sid . "' AND `key` = 'image'");
            $__dbCleared = true;
            $__clearedDetails[] = array("table" => "list_services", "service_id" => $__sid);
        }
    }

    if ($__fn === "" && !$__dbCleared) {
        echo json_encode(array("status" => "error", "message" => "no file or category ID specified"));
        exit;
    }

    if ($__dbCleared && class_exists("brilliantDirectories")) {
        if (method_exists("brilliantDirectories", "refreshCache")) {
            @brilliantDirectories::refreshCache("all");
        } elseif (method_exists("brilliantDirectories", "clearWebsiteCache")) {
            @brilliantDirectories::clearWebsiteCache();
        }
    }

    echo json_encode(array(
        "status"         => "success",
        "file"           => $__fn,
        "deleted"        => $__fileDeleted,
        "db_cleared"     => $__dbCleared,
        "cleared_tables" => $__clearedDetails
    ));
    exit;
}

// ===================== UPLOAD =====================

// ---- gather bytes: multipart file OR base64 image_info ----
$__data = false;
$__ext = isset($__in["image_extension"]) ? strtolower((string) $__in["image_extension"]) : "";
$__origName = isset($__in["filename"]) ? (string) $__in["filename"] : "";

if (isset($_FILES["image_file"]) && isset($_FILES["image_file"]["error"]) && $_FILES["image_file"]["error"] === UPLOAD_ERR_OK) {
    $__data = file_get_contents($_FILES["image_file"]["tmp_name"]);
    if ($__ext === "" && isset($_FILES["image_file"]["name"])) {
        $__ext = strtolower(pathinfo($_FILES["image_file"]["name"], PATHINFO_EXTENSION));
    }
    if ($__origName === "" && isset($_FILES["image_file"]["name"])) {
        $__origName = $_FILES["image_file"]["name"];
    }
} else if (isset($__in["image_info"]) && $__in["image_info"] !== "") {
    $__b64 = (string) $__in["image_info"];
    $__p = strpos($__b64, "base64,");
    if ($__p !== false) { $__b64 = substr($__b64, $__p + 7); }
    $__b64 = str_replace(" ", "+", $__b64);
    $__data = base64_decode($__b64, true);
}

if ($__data === false || strlen($__data) < 10) {
    echo json_encode(array("status" => "error", "message" => "no/invalid image data"));
    exit;
}

// ---- size cap ----
$__max = isset($__meta["max_bytes"]) ? (int) $__meta["max_bytes"] : 8388608;
if ($__max > 0 && strlen($__data) > $__max) {
    echo json_encode(array("status" => "error", "message" => "file too large", "bytes" => strlen($__data), "max" => $__max));
    exit;
}

// ---- extension allow/deny ----
if ($__ext === "" && $__origName !== "") {
    $__ext = strtolower(pathinfo($__origName, PATHINFO_EXTENSION));
}
$__allow = isset($__cfg["allow_ext"]) ? $__cfg["allow_ext"] : (isset($__meta["default_allow_ext"]) ? $__meta["default_allow_ext"] : array("png", "jpg", "jpeg", "gif", "svg", "webp"));
$__deny = isset($__meta["deny_ext"]) ? $__meta["deny_ext"] : array("php", "phar", "exe", "sh", "js", "html");
if ($__ext === "" || in_array($__ext, $__deny, true) || !in_array($__ext, $__allow, true)) {
    echo json_encode(array("status" => "error", "message" => "extension not allowed", "ext" => $__ext));
    exit;
}

// ---- raster: verify magic bytes (extension alone is not enough) ----
$__raster = array("png", "jpg", "jpeg", "gif", "webp");
if (in_array($__ext, $__raster, true)) {
    if (!function_exists("getimagesizefromstring") || @getimagesizefromstring($__data) === false) {
        echo json_encode(array("status" => "error", "message" => "not a valid image"));
        exit;
    }
}

// ---- SVG active-content reject ----
if ($__ext === "svg") {
    if (preg_match("/<script|onload=|onerror=|<iframe|<foreignobject|<!ENTITY|javascript:/i", $__data)) {
        echo json_encode(array("status" => "error", "message" => "unsafe svg"));
        exit;
    }
}

// ---- build final filename ----
$__scope = isset($__cfg["scope"]) ? $__cfg["scope"] : "site";
$__userId = isset($__in["user_id"]) ? preg_replace("/[^0-9]/", "", (string) $__in["user_id"]) : "";
$__rand = (string) rand(0, 500);
$__hash = substr(md5(uniqid("", true)), 0, 8);
if ($__scope === "user") {
    if ($__userId === "") {
        echo json_encode(array("status" => "error", "message" => "user_id required for this type"));
        exit;
    }
    $__prefix = isset($__cfg["name_prefix"]) ? $__cfg["name_prefix"] : "uimage";
    $__finalName = $__prefix . "-" . $__userId . "-" . $__rand . "-" . $__hash . "." . $__ext;
} else {
    $__base = $__origName !== "" ? pathinfo($__origName, PATHINFO_FILENAME) : "upload";
    $__base = preg_replace("/[^A-Za-z0-9._-]/", "-", $__base);
    if ($__base === "" || $__base === null) { $__base = "upload"; }
    $__finalName = $__base . "-" . $__hash . "." . $__ext;
if (isset($__in["exact_filename"]) && is_string($__in["exact_filename"]) && trim($__in["exact_filename"]) !== "") {
    $__cleanExact = basename(trim((string)$__in["exact_filename"]));
    $__cleanExact = preg_replace("/[^A-Za-z0-9._-]/", "-", $__cleanExact);
    if ($__cleanExact !== "" && strtolower(pathinfo($__cleanExact, PATHINFO_EXTENSION)) === $__ext) {
        $__finalName = $__cleanExact;
    }
}
}
$__absPath = $__absdir . $__finalName;
$__relPath = $__folder . $__finalName;

// ---- ensure dir, write file (BDFtpManager preferred, else direct) ----
$__wrote = false;
if (class_exists("BDFtpManager") && class_exists("brilliantDirectories")) {
    $__ftp = new BDFtpManager(
        brilliantDirectories::getDatabaseConfiguration("website_user"),
        brilliantDirectories::getDatabaseConfiguration("website_pass"),
        brilliantDirectories::getDatabaseConfiguration("ftp_server")
    );
    if (method_exists($__ftp, "loadCommonImageFolders")) { $__ftp->loadCommonImageFolders(); }
    if (method_exists($__ftp, "setCurrentFolder")) { $__ftp->setCurrentFolder(rtrim($__folder, "/")); }
    if (method_exists($__ftp, "openFolderPermission")) { $__ftp->openFolderPermission(true); }
    $__res = $__ftp->filePutContents($__absPath, $__data);
    $__wrote = ($__res !== false);
    if (method_exists($__ftp, "closeFolderPermission")) { $__ftp->closeFolderPermission(); }
}
if (!$__wrote) {
    if (!is_dir($__absdir)) { @mkdir($__absdir, 0755, true); }
    $__wrote = (@file_put_contents($__absPath, $__data) !== false);
}
if (!$__wrote) {
    echo json_encode(array("status" => "error", "message" => "write failed", "path" => $__relPath));
    exit;
}

// ---- site root for absolute URL ----
$__root = "";
if (class_exists("brilliantDirectories") && method_exists("brilliantDirectories", "getWebsiteUrl")) {
    $__root = brilliantDirectories::getWebsiteUrl();
} else if (isset($GLOBALS["w"]["website_url"])) {
    $__root = $GLOBALS["w"]["website_url"];
}

$__response = array(
    "status" => "success",
    "type" => $__type,
    "file" => $__finalName,
    "path" => $__relPath,
    "url" => rtrim($__root, "/") . $__relPath
);

// ---- optional: member users_photo record ----
if (isset($__cfg["db_photo"]) && is_array($__cfg["db_photo"]) && $__userId !== "" && function_exists("mysql") && class_exists("brilliantDirectories")) {
    $__ptype = isset($__cfg["db_photo"]["type"]) ? $__cfg["db_photo"]["type"] : "photo";
    $__db = brilliantDirectories::getDatabaseConfiguration("database");
    $__ptypeEsc = function_exists("mysql_real_escape_string") ? mysql_real_escape_string($__ptype) : addslashes($__ptype);
    $__fileEsc = function_exists("mysql_real_escape_string") ? mysql_real_escape_string($__finalName) : addslashes($__finalName);
    mysql($__db, "DELETE FROM `users_photo` WHERE user_id = '" . $__userId . "' AND type = '" . $__ptypeEsc . "'");
    mysql($__db, "INSERT INTO `users_photo` SET user_id = '" . $__userId . "', file = '" . $__fileEsc . "', type = '" . $__ptypeEsc . "'");
    $__response["db_photo"] = $__ptype;
}

// ---- optional: write setting rows + entity columns (brand/design/pages/posts/categories) ----
// Member uploads always touch users_photo above; other types need DB upsert when apply_setting is on.
$__apply = "0";
if (isset($__in["apply_setting"])) {
    $__applyRaw = strtolower(trim((string) $__in["apply_setting"]));
    if ($__applyRaw === "1" || $__applyRaw === "true" || $__applyRaw === "yes") {
        $__apply = "1";
    } else if ($__applyRaw === "0" || $__applyRaw === "false" || $__applyRaw === "no") {
        $__apply = "0";
    }
} else if (!empty($__cfg["auto_apply_setting"])) {
    $__hasSetting = (isset($__cfg["settings"]) && is_array($__cfg["settings"])) || (isset($__cfg["setting"]) && is_array($__cfg["setting"]));
    $__hasDb = isset($__cfg["db_apply"]) && is_array($__cfg["db_apply"]);
    if ($__hasSetting || $__hasDb) {
        $__apply = "1";
    }
}

$__settingsList = array();
if (isset($__cfg["settings"]) && is_array($__cfg["settings"])) {
    $__settingsList = $__cfg["settings"];
} else if (isset($__cfg["setting"]) && is_array($__cfg["setting"])) {
    $__settingsList = array($__cfg["setting"]);
}

$__appliedSettings = array();
$__appliedDb = array();
$__allowSettingTables = array("website_settings", "website_design_settings", "image_settings");
$__allowDbTables = array(
    "list_seo",
    "list_professions",
    "list_services",
    "data_posts",
    "users_portfolio",
    "users_portfolio_groups",
    "users_reviews"
);

if ($__apply === "1" && function_exists("mysql") && class_exists("brilliantDirectories")) {
    $__db = brilliantDirectories::getDatabaseConfiguration("database");
    $__valEsc = function_exists("mysql_real_escape_string") ? mysql_real_escape_string($__relPath) : addslashes($__relPath);

    foreach ($__settingsList as $__set) {
        if (!is_array($__set)) { continue; }
        $__table = isset($__set["table"]) ? $__set["table"] : "";
        $__keyCol = isset($__set["key_col"]) ? $__set["key_col"] : "";
        $__valCol = isset($__set["val_col"]) ? $__set["val_col"] : "";
        $__key = isset($__set["key"]) ? $__set["key"] : "";
        if ($__key === "__RUNTIME__") {
            $__key = isset($__in["setting_key"]) ? trim((string) $__in["setting_key"]) : "";
        }
        if ($__table === "" || $__keyCol === "" || $__valCol === "" || $__key === "" || !in_array($__table, $__allowSettingTables, true)) {
            continue;
        }
        $__keyEsc = function_exists("mysql_real_escape_string") ? mysql_real_escape_string($__key) : addslashes($__key);
        $__layoutGroup = isset($__in["layout_group"]) ? trim((string) $__in["layout_group"]) : "";
        if ($__table === "website_design_settings") {
            mysql($__db, "UPDATE `" . $__table . "` SET `" . $__valCol . "` = '" . $__valEsc . "' WHERE `" . $__keyCol . "` = '" . $__keyEsc . "'");
            $__chk = mysql($__db, "SELECT 1 FROM `" . $__table . "` WHERE `" . $__keyCol . "` = '" . $__keyEsc . "' AND `" . $__valCol . "` = '" . $__valEsc . "' LIMIT 1");
            $__exists = ($__chk && mysql_num_rows($__chk) > 0);
            if (!$__exists) {
                $__lg = $__layoutGroup !== "" ? $__layoutGroup : "default_layout";
                if (isset($__set["insert_cols"]["layout_group"]) && $__layoutGroup === "") {
                    $__lg = (string) $__set["insert_cols"]["layout_group"];
                }
                $__lgEsc = function_exists("mysql_real_escape_string") ? mysql_real_escape_string($__lg) : addslashes($__lg);
                $__insertCols = "`" . $__keyCol . "` = '" . $__keyEsc . "', `" . $__valCol . "` = '" . $__valEsc . "', `layout_group` = '" . $__lgEsc . "'";
                mysql($__db, "INSERT INTO `" . $__table . "` SET " . $__insertCols);
            }
        } else {
            $__chk = mysql($__db, "SELECT 1 FROM `" . $__table . "` WHERE `" . $__keyCol . "` = '" . $__keyEsc . "' LIMIT 1");
            $__exists = ($__chk && mysql_num_rows($__chk) > 0);
            if ($__exists) {
                mysql($__db, "UPDATE `" . $__table . "` SET `" . $__valCol . "` = '" . $__valEsc . "' WHERE `" . $__keyCol . "` = '" . $__keyEsc . "'");
            } else {
                $__insertCols = "`" . $__keyCol . "` = '" . $__keyEsc . "', `" . $__valCol . "` = '" . $__valEsc . "'";
                if (isset($__set["insert_cols"]) && is_array($__set["insert_cols"])) {
                    foreach ($__set["insert_cols"] as $__icKey => $__icVal) {
                        $__icKey = preg_replace("/[^a-zA-Z0-9_]/", "", (string) $__icKey);
                        if ($__icKey === "") { continue; }
                        $__icValEsc = function_exists("mysql_real_escape_string") ? mysql_real_escape_string((string) $__icVal) : addslashes((string) $__icVal);
                        $__insertCols .= ", `" . $__icKey . "` = '" . $__icValEsc . "'";
                    }
                }
                mysql($__db, "INSERT INTO `" . $__table . "` SET " . $__insertCols);
            }
        }
        $__appliedSettings[] = array("table" => $__table, "key" => $__key, "value" => $__relPath);
    }

    $__dbRules = array();
    if (isset($__cfg["db_apply"]) && is_array($__cfg["db_apply"])) {
        $__dbRules = $__cfg["db_apply"];
    }
    foreach ($__dbRules as $__rule) {
        if (!is_array($__rule)) { continue; }
        $__table = isset($__rule["table"]) ? $__rule["table"] : "";
        $__idCol = isset($__rule["id_col"]) ? $__rule["id_col"] : "";
        $__idParam = isset($__rule["id_param"]) ? $__rule["id_param"] : $__idCol;
        $__field = isset($__rule["field"]) ? $__rule["field"] : "";
        $__op = isset($__rule["op"]) ? strtolower((string) $__rule["op"]) : "update";
        if ($__table === "" || !in_array($__table, $__allowDbTables, true)) {
            continue;
        }
        if ($__field === "__RUNTIME__") {
            $__field = isset($__in["db_field"]) ? trim((string) $__in["db_field"]) : "";
            if ($__field === "" && isset($__in["review_photo_slot"])) {
                $__slot = preg_replace("/[^0-9]/", "", (string) $__in["review_photo_slot"]);
                if ($__slot === "1") {
                    $__field = "review_image";
                } else if ($__slot !== "") {
                    $__field = "review_image_" . $__slot;
                }
            }
        }
        if ($__field === "") { continue; }
        $__fieldSafe = preg_replace("/[^a-zA-Z0-9_]/", "", $__field);
        if ($__fieldSafe === "") { continue; }

        if ($__op === "insert") {
            $__insertParts = array("`" . $__fieldSafe . "` = '" . $__valEsc . "'");
            if ($__idCol !== "") {
                $__rawId = isset($__in[$__idParam]) ? preg_replace("/[^0-9]/", "", (string) $__in[$__idParam]) : "";
                if ($__rawId === "") { continue; }
                $__idColSafe = preg_replace("/[^a-zA-Z0-9_]/", "", $__idCol);
                if ($__idColSafe === "") { continue; }
                $__insertParts[] = "`" . $__idColSafe . "` = '" . $__rawId . "'";
            }
            if (isset($__rule["extra_cols"]) && is_array($__rule["extra_cols"])) {
                foreach ($__rule["extra_cols"] as $__ecKey => $__ecSpec) {
                    $__ecKeySafe = preg_replace("/[^a-zA-Z0-9_]/", "", (string) $__ecKey);
                    if ($__ecKeySafe === "") { continue; }
                    $__ecVal = "";
                    if (is_array($__ecSpec) && isset($__ecSpec["param"])) {
                        $__ecVal = isset($__in[$__ecSpec["param"]]) ? (string) $__in[$__ecSpec["param"]] : "";
                        if ($__ecVal === "" && isset($__ecSpec["default"])) {
                            $__ecVal = (string) $__ecSpec["default"];
                        }
                    } else if (!is_array($__ecSpec)) {
                        $__ecVal = (string) $__ecSpec;
                    }
                    $__ecVal = preg_replace("/[^0-9A-Za-z._-]/", "", $__ecVal);
                    if ($__ecVal === "") { continue; }
                    $__ecEsc = function_exists("mysql_real_escape_string") ? mysql_real_escape_string($__ecVal) : addslashes($__ecVal);
                    $__insertParts[] = "`" . $__ecKeySafe . "` = '" . $__ecEsc . "'";
                }
            }
            mysql($__db, "INSERT INTO `" . $__table . "` SET " . implode(", ", $__insertParts));
            $__appliedDb[] = array("table" => $__table, "op" => "insert", "field" => $__fieldSafe, "value" => $__relPath);
            continue;
        }

        if ($__idCol === "" || $__field === "") { continue; }
        $__rawId = isset($__in[$__idParam]) ? preg_replace("/[^0-9]/", "", (string) $__in[$__idParam]) : "";
        if ($__rawId === "") { continue; }
        $__idColSafe = preg_replace("/[^a-zA-Z0-9_]/", "", $__idCol);
        if ($__idColSafe === "") { continue; }
        mysql($__db, "UPDATE `" . $__table . "` SET `" . $__fieldSafe . "` = '" . $__valEsc . "' WHERE `" . $__idColSafe . "` = '" . $__rawId . "' LIMIT 1");
        $__appliedDb[] = array("table" => $__table, "op" => "update", "id_col" => $__idColSafe, "id" => $__rawId, "field" => $__fieldSafe, "value" => $__relPath);
    }
    if (isset($__in["service_id"]) && $__in["service_id"] !== "") {
        $__sid = preg_replace("/[^0-9]/", "", (string)$__in["service_id"]);
        if ($__sid !== "") {
            $__chkMeta = mysql($__db, "SELECT meta_id FROM `users_meta` WHERE `database` = 'list_services' AND `database_id` = '" . $__sid . "' AND `key` = 'image' LIMIT 1");
            if ($__chkMeta && mysql_num_rows($__chkMeta) > 0) {
                $__mRow = mysql_fetch_assoc($__chkMeta);
                mysql($__db, "UPDATE `users_meta` SET `value` = '" . $__valEsc . "' WHERE `meta_id` = '" . $__mRow["meta_id"] . "'");
            } else {
                mysql($__db, "INSERT INTO `users_meta` SET `database` = 'list_services', `database_id` = '" . $__sid . "', `key` = 'image', `value` = '" . $__valEsc . "', `date_added` = '" . date("YmdHis") . "'");
            }
            $__appliedDb[] = array("table" => "users_meta", "op" => "upsert", "service_id" => $__sid, "key" => "image", "value" => $__relPath);
        }
    }
}

if (count($__appliedSettings) > 0) {
    $__response["applied_settings"] = $__appliedSettings;
    $__response["applied_setting"] = $__appliedSettings[0];
}
if (count($__appliedDb) > 0) {
    $__response["applied_db"] = $__appliedDb;
}
if ($__apply === "1" && count($__appliedSettings) === 0 && count($__appliedDb) === 0) {
    if (count($__settingsList) > 0 || (isset($__cfg["db_apply"]) && is_array($__cfg["db_apply"]))) {
        $__response["applied_setting_error"] = "no setting/db row updated (missing runtime key or record id?)";
    }
} else if ($__apply !== "1" && (count($__settingsList) > 0 || (isset($__cfg["db_apply"]) && is_array($__cfg["db_apply"])))) {
    $__response["setting_skipped"] = "file saved only; enable apply_setting or use auto_apply type";
}

if (count($__appliedSettings) > 0 || count($__appliedDb) > 0) {
    if (class_exists("brilliantDirectories")) {
        if (method_exists("brilliantDirectories", "refreshCache")) {
            @brilliantDirectories::refreshCache("all");
            $__response["cache_refreshed"] = true;
        } elseif (method_exists("brilliantDirectories", "clearWebsiteCache")) {
            @brilliantDirectories::clearWebsiteCache();
            $__response["cache_refreshed"] = true;
        }
    }
}

echo json_encode($__response);
exit;
?>
