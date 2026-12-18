<?php
// bd_template_helpers.php - Brilliant Directories Template Evaluation Helpers
declare(strict_types=1);

if (!defined('userid')) define('userid', 'userid');
if (!defined('user_id')) define('user_id', 'user_id');
if (!defined('data_id')) define('data_id', 'data_id');
if (!defined('post_tags')) define('post_tags', 'post_tags');
if (!defined('WEBSITE_DB')) define('WEBSITE_DB', 'launc58413_directory');
if (!defined('MAIN_DB')) define('MAIN_DB', WEBSITE_DB);

if (!class_exists('BrilliantDirectories')) {
    class BrilliantDirectories {
        public static function prepareSpecialCharacter($str) {
            return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
        }
        public static function isAddonActive($addon): bool {
            return true;
        }
        public static function getDatabaseConfiguration($key = 'database'): string {
            return 'launc58413_directory';
        }
        public static function getCurrencySymbol(): string {
            return defined('SITE_CURRENCY') && SITE_CURRENCY !== '' ? (string)SITE_CURRENCY : '₹';
        }
        public static function getCurrencySuffix(): string {
            return '';
        }
        public static function cdnUrl($path = '', $type = ''): string {
            $base = 'https://stitchshe.directoryup.com';
            if ($path === '' || $path === null) return $base;
            return $base . '/' . ltrim((string)$path, '/');
        }
        public static function __callStatic($name, $arguments) {
            return '';
        }
    }
}

if (!class_exists('list_seo')) {
    class list_seo {
        public function get($where = []): array {
            $pdo = function_exists('getDbConnection') ? getDbConnection() : null;
            if (!$pdo) return [];
            try {
                $sql = "SELECT seo_id, filename, title, nickname FROM list_seo ORDER BY seo_id ASC";
                return $pdo->query($sql)->fetchAll(PDO::FETCH_OBJ) ?: [];
            } catch (\Throwable $e) {
                return [];
            }
        }
    }
}

if (!class_exists('email_templates')) {
    class email_templates {
        private $db;
        public function __construct($db = null) {
            $this->db = $db;
        }
        public function get($where = []): array {
            $pdo = function_exists('getDbConnection') ? getDbConnection() : null;
            if (!$pdo) return [];
            try {
                $sql = "SELECT email_id, email_name, email_type, email_subject FROM email_templates";
                $params = [];
                if (is_array($where) && !empty($where)) {
                    $conds = [];
                    foreach ($where as $w) {
                        $col = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($w['column'] ?? ''));
                        $logic = in_array((string)($w['logic'] ?? '='), ['=', '!=', '<', '>', '<=', '>='], true) ? $w['logic'] : '=';
                        if ($col !== '') {
                            $conds[] = "`{$col}` {$logic} ?";
                            $params[] = $w['value'] ?? '';
                        }
                    }
                    if (!empty($conds)) {
                        $sql .= " WHERE " . implode(' AND ', $conds);
                    }
                }
                $sql .= " ORDER BY email_name ASC";
                $st = $pdo->prepare($sql);
                $st->execute($params);
                return $st->fetchAll(PDO::FETCH_OBJ) ?: [];
            } catch (\Throwable $e) {
                return [];
            }
        }
    }
}

if (!class_exists('BdMysqlResult')) {
    class BdMysqlResult {
        public $stmt;
        public $rows = [];
        public $cursor = 0;
        public function __construct($stmt) {
            $this->stmt = $stmt;
            if ($stmt) {
                $this->rows = $stmt->fetchAll(PDO::FETCH_BOTH);
            }
        }
    }
}

if (!function_exists('mysql')) {
    function mysql($database, $query) {
        $pdo = getDbConnection();
        if (!$pdo) return false;
        try {
            if (stripos($query, 'SELECT FOUND_ROWS()') !== false) {
                $count = isset($GLOBALS['last_mysql_found_rows'])
                    ? (int)$GLOBALS['last_mysql_found_rows']
                    : (int)($GLOBALS['last_mysql_count'] ?? 0);
                $stmt = $pdo->query("SELECT {$count} AS `count`");
                return new BdMysqlResult($stmt);
            }
            $hasCalcRows = (stripos($query, 'SQL_CALC_FOUND_ROWS') !== false);
            $stmt = $pdo->query($query);
            $res = new BdMysqlResult($stmt);
            $GLOBALS['last_mysql_count'] = count($res->rows);
            if ($hasCalcRows) {
                $frStmt = $pdo->query('SELECT FOUND_ROWS()');
                $GLOBALS['last_mysql_found_rows'] = $frStmt ? (int)$frStmt->fetchColumn() : count($res->rows);
            }
            return $res;
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('mysql_query')) {
    function mysql_query($query, $link = null) {
        return mysql(null, $query);
    }
}

if (!function_exists('mysql_num_rows')) {
    function mysql_num_rows($res) {
        if ($res instanceof BdMysqlResult) {
            return count($res->rows);
        }
        return 0;
    }
}

if (!function_exists('mysql_fetch_array')) {
    function mysql_fetch_array($res) {
        if ($res instanceof BdMysqlResult) {
            if ($res->cursor < count($res->rows)) {
                $row = $res->rows[$res->cursor];
                $res->cursor++;
                return $row;
            }
        }
        return false;
    }
}

if (!function_exists('mysql_fetch_assoc')) {
    function mysql_fetch_assoc($res) {
        if ($res instanceof BdMysqlResult) {
            if ($res->cursor < count($res->rows)) {
                $row = $res->rows[$res->cursor];
                $res->cursor++;
                return array_filter($row, function($k) { return !is_int($k); }, ARRAY_FILTER_USE_KEY);
            }
        }
        return false;
    }
}

if (!function_exists('mysql_real_escape_string')) {
    function mysql_real_escape_string($str, $link = null) {
        $pdo = getDbConnection();
        if ($pdo) {
            $quoted = $pdo->quote((string)$str);
            return substr($quoted, 1, -1);
        }
        return addslashes((string)$str);
    }
}

if (!function_exists('mysql_escape_string')) {
    function mysql_escape_string($str) {
        return mysql_real_escape_string($str);
    }
}

if (!function_exists('displayNumberFormat')) {
    function displayNumberFormat($num) {
        return number_format((float)$num);
    }
}

if (!function_exists('listProfessions')) {
    function listProfessions($selected = '', $format = 'option', $w = []) {
        $html = '';
        try {
            $pdo = getDbConnection();
            if ($pdo) {
                $stmt = $pdo->query("SELECT profession_id, name FROM list_professions WHERE 1 ORDER BY name ASC");
                while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $sel = ($selected == $r['profession_id']) ? ' selected' : '';
                    $html .= '<option value="' . htmlspecialchars($r['profession_id']) . '"' . $sel . '>' . htmlspecialchars($r['name']) . '</option>';
                }
            }
        } catch (\Throwable $e) {}
        return $html;
    }
}

if (!function_exists('getUser')) {
    function getUser($userId, $w = []): array {
        $pdo = getDbConnection();
        if (!$pdo || empty($userId)) return [];
        try {
            $stmt = $pdo->prepare("SELECT * FROM users_data WHERE user_id = ? LIMIT 1");
            $stmt->execute([(int)$userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return [];
            }
            $stmtMeta = $pdo->prepare("SELECT `key`, `value` FROM users_meta WHERE `database` = 'users_data' AND database_id = ?");
            $stmtMeta->execute([(int)$userId]);
            while ($mRow = $stmtMeta->fetch(PDO::FETCH_ASSOC)) {
                $mKey = trim((string)($mRow['key'] ?? ''));
                if ($mKey !== '' && (!array_key_exists($mKey, $row) || trim((string)$row[$mKey]) === '')) {
                    $row[$mKey] = (string)($mRow['value'] ?? '');
                }
            }
            return $row;
        } catch (\Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('getDataCategory')) {
    function getDataCategory($val, $col = 'data_id', $w = []): array {
        $pdo = getDbConnection();
        if (!$pdo || empty($val)) return [];
        try {
            $col = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$col);
            $stmt = $pdo->prepare("SELECT * FROM data_categories WHERE `$col` = ? LIMIT 1");
            $stmt->execute([(string)$val]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }
}

if (!class_exists('post_payment_controller')) {
    class post_payment_controller {
        const LIMIT = 'limit';
        public static function canPost($dataId, $userId, $action, $limit, $isGroup, $postLimited): bool {
            if ((int)$userId > 0 && (int)$dataId > 0 && function_exists('bd_get_member_post_quota')) {
                $q = bd_get_member_post_quota((int)$userId, (int)$dataId);
                return !empty($q['can_create']);
            }
            return true;
        }
        public static function amountOfCreditsLeft($dataId, $userId, $action, $limit): int {
            if ((int)$userId > 0 && (int)$dataId > 0 && function_exists('bd_get_member_post_quota')) {
                $q = bd_get_member_post_quota((int)$userId, (int)$dataId);
                return (int)($q['remaining'] ?? 0);
            }
            $pdo = getDbConnection();
            if ($pdo && !empty($userId)) {
                try {
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM data_posts WHERE user_id = ? AND data_id = ? AND post_status != 2");
                    $stmt->execute([(int)$userId, (int)$dataId]);
                    $used = (int)$stmt->fetchColumn();
                    $total = is_numeric($limit) && (int)$limit > 0 ? (int)$limit : 0;
                    return $total > 0 ? max(0, $total - $used) : 9999;
                } catch (\Throwable $e) {}
            }
            return 0;
        }
        public static function checkCredit($invoiceId, $action, $userId, $dataId): bool {
            return true;
        }
        public static function getDataPostCount($userId, $dataId): int {
            $pdo = getDbConnection();
            if (!$pdo) return 0;
            try {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM data_posts WHERE user_id = ? AND data_id = ? AND post_status != 2");
                $stmt->execute([(int)$userId, (int)$dataId]);
                return (int)$stmt->fetchColumn();
            } catch (\Throwable $e) {
                return 0;
            }
        }
    }
}

if (!class_exists('users_controller')) {
    class users_controller {
        public static function canCreateSubAccounts($active, $dataType): bool {
            return false;
        }
        public static function getFieldValue($val, $field): string {
            return (string)$val;
        }
        public static function getPostViewCountByPostId($id): int {
            return 0;
        }
    }
}

if (!class_exists('bd_controller')) {
    class bd_controller {
        public static function form_fields($db = '') {
            return new class {
                public function get($where = []) {
                    return false;
                }
            };
        }
    }
}

if (!class_exists('user')) {
    class user {
        public $subscription_id = 2;
        public function getUserById($id): bool {
            return true;
        }
        public static function isUserLogged($cookie = []): bool {
            return !empty($_SESSION['user_id']) || !empty($_COOKIE['userid']) || !empty($_SESSION['member_logged_in']);
        }
    }
}

if (!class_exists('BDFtpManager')) {
    class BDFtpManager {
        public $closeConnection = false;
        public $executePermissions = false;
        public function __construct($u = '', $p = '', $s = '') {}
        public function openFTPConnection($b = true) { return true; }
        public function closeFTPConnection() { return true; }
        public function setCurrentFolder($f) {}
        public function openFolderPermission($b = true) {}
        public function closeFolderPermission($b = true) {}
        public function getError(): array { return []; }
        public function uploadFile($folder): string { return ''; }
        public function deleteFile($file, $b = true): bool { return true; }
    }
}

if (!class_exists('oembed_controller')) {
    class oembed_controller {
        public function __construct($link = '', $a = null, $b = null) {}
        public function getOembedData(): array { return []; }
        public function getThumbnailHtml($post): string { return ''; }
    }
}

if (!class_exists('users_meta')) {
    class users_meta {
        public $value = 'default';
        public function get($sub_where) { return $this; }
    }
}

if (!class_exists('users_favorite')) {
    class users_favorite {
        public static function getFavoritesCountPerPost($id): int { return 0; }
    }
}

if (!class_exists('form_controller')) {
    class form_controller {
        public static function getFieldDisplayValue($form = '', $field = '', $value = ''): string {
            return (string)$value;
        }
        public static function __callStatic($name, $arguments) {
            return $arguments[2] ?? ($arguments[0] ?? '');
        }
    }
}

if (!class_exists('websiteSettingsController')) {
    class websiteSettingsController {
        public static function fixPriceValue($price = 0) {
            return is_numeric($price) ? number_format((float)$price, 2) : (string)$price;
        }
        public static function __callStatic($name, $arguments) {
            return $arguments[0] ?? '';
        }
    }
}

if (!class_exists('subscription_types_controller')) {
    class subscription_types_controller {
        public static function isBookMarkCountEnable($s): bool { return false; }
    }
}

if (!class_exists('user_statistics_controller')) {
    class user_statistics_controller {
        public static function getPostViewCountByPostId($id): int { return 0; }
    }
}

if (!function_exists('getMetaData')) {
    function getMetaData($table, $id, $post, $w) {
        if (!is_array($post)) {
            $post = [];
        }
        if (!empty($post['additional_fields'])) {
            $af = is_array($post['additional_fields'])
                ? $post['additional_fields']
                : json_decode((string)$post['additional_fields'], true);
            if (is_array($af)) {
                foreach ($af as $k => $v) {
                    if ($k !== '' && (!isset($post[$k]) || $post[$k] === '')) {
                        $post[$k] = $v;
                    }
                }
            }
        }
        $dbTable = trim((string)$table);
        $dbId = (int)$id;
        if ($dbTable !== '' && $dbId > 0 && function_exists('getDbConnection')) {
            $pdo = getDbConnection();
            if ($pdo) {
                try {
                    $st = $pdo->prepare("SELECT `key`, `value` FROM `users_meta` WHERE `database` = ? AND `database_id` = ?");
                    $st->execute([$dbTable, $dbId]);
                    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                        $mk = (string)($row['key'] ?? '');
                        if ($mk !== '' && (!isset($post[$mk]) || $post[$mk] === '')) {
                            $post[$mk] = $row['value'];
                        }
                    }
                } catch (\Throwable $e) {}
            }
        }
        return $post;
    }
}

if (!function_exists('getForm')) {
    function getForm($formId = '', $formName = '', $w = []): array {
        $pdo = function_exists('getDbConnection') ? getDbConnection() : null;
        if (!$pdo) return [];
        try {
            $fn = trim((string)$formName);
            $fi = is_numeric($formId) ? (int)$formId : 0;
            if ($fn !== '') {
                $st = $pdo->prepare("SELECT * FROM `forms` WHERE `form_name` = ? LIMIT 1");
                $st->execute([$fn]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if (is_array($row)) return $row;
            }
            if ($fi > 0) {
                $st = $pdo->prepare("SELECT * FROM `forms` WHERE `form_id` = ? LIMIT 1");
                $st->execute([$fi]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if (is_array($row)) return $row;
            }
        } catch (\Throwable $e) {}
        return [];
    }
}

if (!function_exists('transformDate')) {
    function transformDate($date, $format = 'QB'): string {
        if (empty($date)) return '';
        $s = (string)$date;
        if (strlen($s) === 8) {
            return substr($s, 6, 2) . '/' . substr($s, 4, 2) . '/' . substr($s, 0, 4);
        }
        $ts = strtotime($s);
        return $ts ? date('d/m/Y', $ts) : $s;
    }
}

if (!function_exists('showMessage')) {
    function showMessage($msg, $type = 'info', $w = []): string {
        $alertClass = ($type === 'good' || $type === 'success') ? 'alert-success' : (($type === 'error' || $type === 'danger') ? 'alert-danger' : 'alert-info');
        return '<div class="alert ' . $alertClass . '">' . htmlspecialchars((string)$msg) . '</div>';
    }
}

if (!function_exists('displayPrice')) {
    function displayPrice($amount, $w = []): string {
        $currency = $w['currency']
            ?? $w['member_feature_currency']
            ?? (function_exists('bd_get_currency_symbol') ? bd_get_currency_symbol() : '$');
        $cleanAmount = is_string($amount) ? str_replace(',', '', trim($amount)) : $amount;
        $num = is_numeric($cleanAmount) ? (float)$cleanAmount : 0.0;
        return $currency . number_format($num, 2);
    }
}

if (!class_exists('posts_view')) {
    class posts_view {
        public static function renderView($view, $data = []): string {
            return '';
        }
    }
}

if (!function_exists('deleteUser')) {
    function deleteUser($userId, $w = []) { return true; }
}

if (!function_exists('websiteNotification')) {
    function websiteNotification(...$args) { return true; }
}

if (!function_exists('additionalFields')) {
    function additionalFields($post, $w = []) { return $post; }
}

if (!function_exists('bd_clear_widgets_cache')) {
    function bd_clear_widgets_cache(): void {
        $GLOBALS['bd_widget_memory_cache'] = [];
    }
}

if (!function_exists('bd_fetch_widget_from_api')) {
    function bd_fetch_widget_from_api(string $widgetName): string {
        $widgetName = trim($widgetName);
        if ($widgetName === '') {
            return '';
        }

        if (!isset($GLOBALS['bd_widget_memory_cache']) || !is_array($GLOBALS['bd_widget_memory_cache'])) {
            $GLOBALS['bd_widget_memory_cache'] = [];
        }

        if (array_key_exists($widgetName, $GLOBALS['bd_widget_memory_cache'])) {
            return $GLOBALS['bd_widget_memory_cache'][$widgetName];
        }

        // 1. Check local MySQL data_widgets table first (ultra-fast, zero network latency)
        $pdo = getDbConnection();
        if ($pdo) {
            try {
                $isNum = is_numeric($widgetName);
                $widVal = $isNum ? (int)$widgetName : -1;
                $stmt = $pdo->prepare("SELECT widget_data, widget_style, widget_javascript FROM data_widgets WHERE widget_name = ? OR (widget_id = ? AND widget_id > 0) LIMIT 1");
                $stmt->execute([$widgetName, $widVal]);
                $wRow = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($wRow && ($wRow['widget_data'] !== null || $wRow['widget_style'] !== null || $wRow['widget_javascript'] !== null)) {
                    $assembled = (string)($wRow['widget_data'] ?? '');
                    $wStyle = trim((string)($wRow['widget_style'] ?? ''));
                    $wJs = trim((string)($wRow['widget_javascript'] ?? ''));

                    if ($wStyle !== '' && stripos($assembled, $wStyle) === false) {
                        $styleNorm = preg_replace('/\s+/', '', $wStyle);
                        $assembledNorm = preg_replace('/\s+/', '', $assembled);
                        $styleSample = ($styleNorm !== '' && strlen($styleNorm) > 60) ? substr($styleNorm, 0, 60) : $styleNorm;
                        if ($styleSample === '' || stripos($assembledNorm, $styleSample) === false) {
                            $assembled .= (stripos($wStyle, '<style') !== false) ? ("\n" . $wStyle . "\n") : ("\n<style>\n" . $wStyle . "\n</style>\n");
                        }
                    }
                    if ($wJs !== '' && stripos($assembled, $wJs) === false) {
                        $jsNorm = preg_replace('/\s+/', '', $wJs);
                        $assembledNorm = preg_replace('/\s+/', '', $assembled);
                        $jsSample = ($jsNorm !== '' && strlen($jsNorm) > 60) ? substr($jsNorm, 0, 60) : $jsNorm;
                        if ($jsSample === '' || stripos($assembledNorm, $jsSample) === false) {
                            $trimmedJs = trim($wJs);
                            if (preg_match('/^<\?(php)?/i', $trimmedJs)) {
                                $assembled .= "\n" . $trimmedJs . "\n";
                            } elseif (stripos($trimmedJs, '<script') !== false) {
                                $assembled .= "\n" . $trimmedJs . "\n";
                            } elseif (str_starts_with($trimmedJs, '$') || str_starts_with($trimmedJs, 'echo') || str_starts_with($trimmedJs, 'if')) {
                                $assembled .= "\n<?php\n" . $trimmedJs . "\n?>\n";
                            } else {
                                $assembled .= "\n<script>\n" . $trimmedJs . "\n</script>\n";
                            }
                        }
                    }

                    $GLOBALS['bd_widget_memory_cache'][$widgetName] = $assembled;
                    return $assembled;
                }
            } catch (\Throwable $e) {}
        }

        // 2. Fallback to Live Brilliant Directories Cloud API (with lean timeout, only once per request)
        if (function_exists('callBdApi') && defined('BD_API_KEY') && !empty(BD_API_KEY)) {
            try {
                $res = callBdApi('/data_widgets/get', 'GET', [
                    'property'          => 'widget_name',
                    'property_value'    => $widgetName,
                    'property_operator' => 'eq'
                ], 4);
                if (!empty($res['message']) && is_array($res['message'])) {
                    foreach ($res['message'] as $w) {
                        if (strcasecmp((string)($w['widget_name'] ?? ''), $widgetName) === 0 && !empty($w['widget_data'])) {
                            $data = (string)$w['widget_data'];
                            $wStyle = trim((string)($w['widget_style'] ?? ''));
                            $wJs = trim((string)($w['widget_javascript'] ?? ''));
                            if ($pdo) {
                                try {
                                    $stmt = $pdo->prepare("INSERT INTO data_widgets (widget_name, widget_data, widget_style, widget_javascript, date_updated, revision_timestamp) 
                                        VALUES (?, ?, ?, ?, NOW(), NOW()) 
                                        ON DUPLICATE KEY UPDATE widget_data = VALUES(widget_data), widget_style = VALUES(widget_style), widget_javascript = VALUES(widget_javascript), revision_timestamp = NOW()");
                                    $stmt->execute([$widgetName, $data, $wStyle, $wJs]);
                                } catch (\Throwable $e) {}
                            }
                            $assembled = $data;
                            if ($wStyle !== '' && stripos($assembled, $wStyle) === false && stripos($assembled, '<style') === false) {
                                $assembled .= "\n<style>\n" . $wStyle . "\n</style>\n";
                            }
                            if ($wJs !== '' && stripos($assembled, $wJs) === false && stripos($assembled, '<script') === false) {
                                $trimmedJs = trim($wJs);
                                if (preg_match('/^<\?(php)?/i', $trimmedJs)) {
                                    $assembled .= "\n" . $trimmedJs . "\n";
                                } elseif (str_starts_with($trimmedJs, '$') || str_starts_with($trimmedJs, 'echo') || str_starts_with($trimmedJs, 'if')) {
                                    $assembled .= "\n<?php\n" . $trimmedJs . "\n?>\n";
                                } else {
                                    $assembled .= "\n<script>\n" . $trimmedJs . "\n</script>\n";
                                }
                            }
                            $GLOBALS['bd_widget_memory_cache'][$widgetName] = $assembled;
                            return $assembled;
                        }
                    }
                }
            } catch (\Throwable $e) {}
        }

        $GLOBALS['bd_widget_memory_cache'][$widgetName] = '';
        return '';
    }
}

if (!class_exists('bdString')) {
    class bdString {
        public static function __callStatic($name, $arguments) {
            return $arguments[0] ?? '';
        }
    }
}

if (!class_exists('addonController')) {
    class addonController {
        public static function isAddonActive($addon): bool {
            return true;
        }
        public static function __callStatic($name, $arguments) {
            return false;
        }
    }
}

if (!function_exists('limitWords')) {
    function limitWords($string, $words = 170): string {
        $clean = strip_tags((string)$string);
        $w = explode(' ', $clean);
        if (count($w) > $words) {
            return implode(' ', array_slice($w, 0, $words)) . '...';
        }
        return $clean;
    }
}

if (!function_exists('getAddOnInfo')) {
    function getAddOnInfo($name, $key = ''): array {
        $addonWidgets = [
            'member_listing_badges' => 'member_listing_badges',
            'click_to_phone' => 'click_to_phone',
            'user_statistics_addon' => 'user_statistics_addon'
        ];
        return [
            'status' => 'success',
            'active' => 1,
            'widget' => $addonWidgets[$name] ?? (string)$name
        ];
    }
}

if (!function_exists('getMemberSubCategory')) {
    function getMemberSubCategory($user_id, $type = 'all', $source = 'settings', $limit = 5, $format = 'text'): string {
        $m = $GLOBALS['current_member'] ?? [];
        if (isset($m['specialties']) && (int)($m['id'] ?? $m['user_id'] ?? 0) === (int)$user_id) {
            return (string)$m['specialties'];
        }
        if (!empty($user_id)) {
            $pdo = getDbConnection();
            if ($pdo) {
                try {
                    $stmtS = $pdo->prepare("
                        SELECT DISTINCT s.name
                        FROM rel_services r
                        INNER JOIN list_services s ON s.service_id = r.service_id
                        WHERE r.user_id = ?
                        ORDER BY s.sort_order ASC, s.name ASC
                    ");
                    $stmtS->execute([(int)$user_id]);
                    $names = $stmtS->fetchAll(PDO::FETCH_COLUMN);
                    if (!empty($names)) {
                        if ($limit > 0) {
                            $names = array_slice($names, 0, (int)$limit);
                        }
                        return implode(', ', $names);
                    }
                } catch (\Throwable $e) {}
            }
        }
        return '';
    }
}

if (!function_exists('widget')) {
    function widget($name, $param2 = '', $website_id = '', $w = []): string {
        $name = trim((string)$name);
        if ($name === '') {
            return '';
        }
        $context = is_array($w) ? $w : ['w' => $w];
        $context['param2'] = $param2;
        $context['website_id'] = $website_id;
        if (!empty($w['user_data']) && empty($context['user'])) {
            $context['user'] = $w['user_data'];
        }
        return bd_render_widget($name, $context);
    }
}

/**
 * Get website and system labels dictionary with local database overrides
 */
function bd_get_website_labels(): array {
    static $labels = null;
    if ($labels !== null) {
        return $labels;
    }
    // Default system labels
    $labels = [
        'view_listing_label' => 'View Listing',
        'contact_now_label' => 'Send Message',
        'search_results_position_label' => 'Position:',
        'search_results_category_label' => 'Category:',
        'serves_this_area' => 'Serves This Area',
        'show_phone_number_icon' => '<i class="fa fa-phone"></i> ',
        'contact_member_label' => 'Contact Member',
        'Service' => 'Specialties',
        'posted_on' => 'Posted on',
        'by_label' => 'By',
        'posted_by_membership_features' => 'Posted By:',
        'start_date_membership_feature_details' => 'Start Date',
        'more_details_membership_feature' => 'More Details',
        'unpaid_membership_features' => 'Free',
        'view_more_label' => 'View More',
        'results_view_details_link' => 'View Details',
        'search_results_verified_member' => 'Verified Member',
        'verified_badge_content' => '<span class="verified-pill" style="background:#1e395b; color:#ffffff; border-radius:20px; padding:3px 10px; font-size:11px; font-weight:600; display:inline-flex; align-items:center; gap:5px;"><i class="fa fa-check-circle" style="color:#2ecc71;"></i> Verified</span>',
        'add_a_new_label' => 'Add A New',
        'you_have_credits' => 'You Have Credits',
        'featured_datatable_published' => 'Published',
        'feature_datatable_draftsaved' => 'Draft',
        'feature_datatable_expired' => 'Expired',
        'photo_albums_actions' => 'Actions',
        'photo_albums_view_post' => 'View Post',
        'photo_albums_edit' => 'Edit',
        'delete_label' => 'Delete',
        'clone_label' => 'Clone',
        'created_datatable_label' => 'Created:',
        'starts_datatable_label' => 'Starts:',
        'ends_datatable_label' => 'Ends:',
        'location_label' => 'Location',
        'No_image_label' => 'No Image',
        'not_active_label' => 'Not Active',
        'active_label' => 'Active',
        'canceled_label' => 'Canceled',
        'dashboard_onhold' => 'On Hold',
        'Posts_label' => 'Posts',
        'Photo' => 'Photo',
        'photo' => 'Photo',
        'Photos' => 'Photos',
        'photos' => 'Photos',
        'inside_label' => 'Inside',
        'inside' => 'Inside',
        'photo_albums_views' => 'Views',
        'photo_albums_preview' => 'Preview',
        'photo_albums_view_post' => 'View Post',
        'photo_album_photos' => 'Manage Photos',
        'photo_albums_status' => 'Status',
        'photo_albums_picture' => 'Picture',
        'feature_datatable_video' => 'Video',
        'data_table_status' => 'Status',
        'data_table_actions' => 'Actions',
        // Digital Products (data_id = 73) Widget Labels
        'payment_type' => 'Payment Type',
        'free_product' => 'Free',
        'one_time_payment_billing' => 'One-Time Payment',
        'recurring_subscription' => 'Recurring Subscription',
        'custom_donation_amount' => 'Custom Donation Amount',
        'custom_donation_amount_help_text' => 'For "Custom Donation Amount", buyers will input a custom payment amount during checkout.',
        'buy_button_field_digital_product' => 'Buy Button Text - Call to Action',
        'enter_additional_details' => 'Enter additional details...',
        'digital_product_price' => 'Price',
        'leave_blank_for_free_product' => 'Leave blank or ₹0.00 to keep this product free.',
        'enable_payment_cycle_dp_form' => 'Enable Payment Cycles',
        'enable_monthly_dp' => 'Monthly',
        'enable_quarterly_dp' => 'Quarterly',
        'enable_semi_annually_dp' => 'Semi-Annually',
        'enable_annually_dp' => 'Annually',
        'enable_biennially_dp' => 'Biennially',
        'enable_triennially_dp' => 'Triennially',
        'enable_one_time_dp' => 'One-Time Option',
        'credits_to_add_after_purchase' => 'Credits to Add After Initial Purchase',
        'credits_help_text_dp' => 'Buyers will receive this credit amount one time after initial purchase. Leave blank if no credits are granted.',
        'use_of_existing_credits_for_purchase_dp' => 'Allow Use of Existing Credits for Purchase?',
        'allow_use_of_existing_credits_for_purchase_dropdown_yes' => 'Yes - Allow Credits to Be Used',
        'allow_use_of_existing_credits_for_purchase_dropdown_no' => 'No - Require Payment Method',
        'allow_use_of_existing_credits_for_purchase_dropdown_helptext' => 'Select "Yes" to allow buyers to use existing credits towards this purchase, or "No" to require the use of a payment method.',
        'digital_product_thank_you_page_title' => 'Redirect Buyers To Thank You Page?',
        'digital_product_thank_you_page_option_label' => 'Selected Page',
        'digital_product_thank_you_page_default_selection' => 'No Thank You Page',
        'digital_product_thank_you_page_description' => 'This Will Be The Page Buyers Are Redirected To After Completing A Purchase',
        'digital_product_email_template_title' => 'Send Confirmation Email After Purchase?',
        'digital_product_email_template_option_label' => 'Selected Template',
        'digital_product_email_template_default_selection' => 'No Email Template',
        'digital_product_email_template_customized_label' => 'Customized Templates',
        'digital_product_email_template_master_label' => 'Master Templates',
        'digital_product_email_template_description' => 'Email Template Sent To The Buyer After A Purchase.',
        'digital_product_admin_email_template_title' => 'Send Email Notification To Post Publisher After Purchase?',
        'digital_product_admin_email_template_option_label' => 'Selected Template',
        'digital_product_admin_email_template_default_selection' => 'No Email Template',
        'digital_product_admin_email_template_customized_label' => 'Customized Templates',
        'digital_product_admin_email_template_master_label' => 'Master Templates',
        'digital_product_admin_email_template_description' => 'Email Template Sent To The Post\'s Author After A Purchase.',
    ];

    if (function_exists('getDbConnection')) {
        try {
            $pdo = getDbConnection();
            if ($pdo) {
                $stmt = $pdo->query("SELECT field, result FROM website_labels WHERE field IS NOT NULL AND field != ''");
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    if (!empty($row['result'])) {
                        $labels[$row['field']] = $row['result'];
                    }
                }
            }
        } catch (\Throwable $e) {
            // use defaults
        }
    }

    return $labels;
}

/**
 * Process [widget=Widget Name] and [widget=Widget Name,param1] shortcodes
 */
function bd_process_widgets(string $html, array $context = []): string {
    return preg_replace_callback('/\[widget=([^\]]+)\]/i', function($m) use ($context) {
        $call = trim($m[1]);
        $parts = explode(',', $call);
        $wName = trim($parts[0]);
        $param2 = isset($parts[1]) ? trim($parts[1]) : '';
        return bd_render_widget($wName, array_merge($context, ['param2' => $param2]));
    }, $html);
}

/**
 * Process [form=Form Name] and [form=123] shortcodes
 */
function bd_process_form_shortcodes(string $html, array $context = []): string {
    if (stripos($html, '[form') === false) {
        return $html;
    }
    if (!function_exists('renderBdFormShortcode') && file_exists(__DIR__ . '/api-contact-form.php')) {
        require_once __DIR__ . '/api-contact-form.php';
    }
    return preg_replace_callback('/\[form(?:\s*=\s*["\']?([a-zA-Z0-9_\-]+)["\']?|\s+(?:name|id)\s*=\s*["\']?([a-zA-Z0-9_\-]+)["\']?|\s*=\s*([^\]]+))\]/i', function($m) use ($context) {
        $rawShortcode = $m[0];
        if (function_exists('renderBdFormShortcode')) {
            return renderBdFormShortcode($rawShortcode, $context);
        }
        return $rawShortcode;
    }, $html);
}

/**
 * Replace %%%token%%% in rendered BD HTML and evaluate widget and form shortcodes
 */
function replaceBdTokens(string $html, array $userData = [], array $user = [], array $context = []): string {
    $merged = array_merge($userData, $user, $context);

    // 1. Process widget shortcodes first
    $html = bd_process_widgets($html, $merged);

    // 2. Process form shortcodes
    $html = bd_process_form_shortcodes($html, $merged);

    // 3. Pluralize/Singularize Photo counts cleanly (e.g. "1 Photo Inside", "3 Photos Inside")
    $html = preg_replace_callback('/(\d+)\s*(?:%%%|%%)Photo(?:%%%|%%)/i', function($m) {
        $count = (int)$m[1];
        return $count === 1 ? ($count . ' Photo') : ($count . ' Photos');
    }, $html);

    // 4. Replace website and system labels
    $labels = bd_get_website_labels();
    foreach ($labels as $k => $v) {
        if (is_scalar($v)) {
            $html = str_replace(['%%%' . $k . '%%%', '%%%' . $k . '%%', '%%' . $k . '%%'], (string)$v, $html);
        }
    }

    // 5. Replace member / user tokens
    foreach ($merged as $k => $v) {
        if (is_scalar($v)) {
            $html = str_replace(['%%%' . $k . '%%%', '%%%' . $k . '%%', '%%' . $k . '%%'], (string)$v, $html);
        }
    }

    // 6. Clean up any remaining unparsed %%%...%%% or %%...%% placeholders nicely so raw tokens never show
    $html = preg_replace_callback('/(?:%%%|%%)([^%]+)(?:%%%|%%)/i', function($m) {
        $token = $m[1];
        $cleaned = preg_replace('/_label$/i', '', $token);
        return ucwords(str_replace(['_', '-'], ' ', $cleaned));
    }, $html);

    return $html;
}

/**
 * Render Search Header Code (category_header)
 */
function renderSearchHeader(string $headerTemplate, string $schemaBaseUrl, string $schemaCollectionUrl, array $dc, array $w): string {
    if (trim($headerTemplate) === '') {
        return '<hr><div class="grid-container">';
    }

    $schema_base_url = $schemaBaseUrl;
    $schema_collection_url = $schemaCollectionUrl;

    ob_start();
    try {
        $evalResult = @eval('?>' . $headerTemplate);
        if ($evalResult === false) {
            ob_end_clean();
            return '<hr><div class="grid-container">';
        }
        $output = ob_get_clean();
    } catch (\Throwable $e) {
        ob_end_clean();
        error_log('Error rendering Search Header Code: ' . $e->getMessage());
        return '<hr><div class="grid-container">';
    }
    $rendered = replaceBdTokens($output, [], [], array_merge($dc, $w));
    return preg_replace('#href="/(india|united-states|pro)/#i', 'href="/CloneBD-Site-58413/$1/', $rendered);
}

/**
 * Render Search Loop Item (search_results_div)
 */
function renderSearchLoopItem(string $loopTemplate, array $m, int $index, string $schemaBaseUrl, string $schemaCollectionUrl, array $dc, array $w): string {
    $subId = (int)($m['subscription_id'] ?? $m['level'] ?? 2);
    $userData = [
        'user_id' => $m['id'],
        'subscription_id' => $subId,
        'verified' => !empty($m['verified']) ? '1' : '0',
        'full_name' => $m['name'] ?? '',
        'first_name' => $m['first_name'] ?? '',
        'last_name' => $m['last_name'] ?? '',
        'company' => $m['company'] ?? '',
        'filename' => $m['filename'] ?? '',
        'search_description' => $m['description'] ?? '',
        'about_me' => $m['description'] ?? '',
        'address1' => $m['address'] ?? '',
        'city' => $m['city'] ?? '',
        'state_code' => $m['state'] ?? '',
        'state_ln' => $m['state_ln'] ?? $m['state'] ?? '',
        'zip_code' => $m['zip_code'] ?? '',
        'country_code' => $m['country_code'] ?? 'IN',
        'country_ln' => $m['country_ln'] ?? $m['country'] ?? '',
        'lat' => $m['lat'] ?? '',
        'lon' => $m['lon'] ?? '',
        'listing_type' => 'Individual',
        'position' => $m['position'] ?? '',
        'profession' => $m['category'] ?? '',
        'profession_name' => $m['category'] ?? '',
        'specialties' => $m['specialties'] ?? '',
        'service_area' => '',
        'area_id_big_location' => '',
        'service_distance' => ''
    ];

    $user = [
        'image_main_file' => $m['image'] ?? '',
        'phone_number' => $m['phone'] ?? '',
        'nationwide' => '0',
        'full_name' => $m['name'] ?? ''
    ];

    if (trim($loopTemplate) === '') {
        return renderDefaultCard($m, $index);
    }

    $user_data = $userData;
    $GLOBALS['search_result_position'] = $index;
    $GLOBALS['current_member'] = array_merge($userData, $user, $m);
    $schema_base_url = $schemaBaseUrl;
    $schema_collection_url = $schemaCollectionUrl;
    $allLabels = bd_get_website_labels();
    $Label = $allLabels;
    $label = $allLabels;
    $subId = (int)($m['subscription_id'] ?? $m['level'] ?? 0);
    $loadedSub = (!empty($m['subscription']) && is_array($m['subscription'])) ? $m['subscription'] : getSubscription($subId);
    $subscription = array_merge([
        'profile_layout'   => '1',
        'show_phone'       => 1,
        'receive_messages' => 0,
        'category_badge'   => ''
    ], $loadedSub);
    $GLOBALS['current_subscription'] = $subscription;
    $userData['subscription_id'] = $subId;
    $w = array_merge([
        'website_id' => '1',
        'website_name' => 'StitchShe',
        'profile_services_display_limit' => 5,
        'default_connect_url' => 'contact.php',
        'member_position_in_results' => '1',
        'top_category_in_results' => '1',
        'sub_category_in_results' => '1',
        'profession' => 'Boutique & Tailorl'
    ], $w);
    $rating = [];
    $exact = '';
    $totalreviews = 0;
    $distance = '';

    $normalizedTemplate = bd_normalize_php_template($loopTemplate);

    ob_start();
    try {
        $evalResult = @eval('?>' . $normalizedTemplate);
        if ($evalResult === false) {
            ob_end_clean();
            return renderDefaultCard($m, $index, $dc);
        }
        $output = ob_get_clean();
    } catch (\Throwable $e) {
        ob_end_clean();
        error_log('Error rendering Search Loop Code: ' . $e->getMessage());
        return renderDefaultCard($m, $index, $dc);
    }

    $rendered = replaceBdTokens($output, $userData, $user, array_merge($dc, $w));

    // Ensure SAVE button is present if not already in loop template
    if (strpos($rendered, 'favorite') === false && strpos($rendered, 'SAVE') === false) {
        $saveBtn = '<button type="button" class="btn btn-default btn-xs favorite fa fa-heart pull-right" aria-label="SAVE" style="border-radius:14px; background:#f8fafc; border:1px solid #cbd5e1; color:#475569; font-weight:600; padding:4px 12px; font-size:11px; float:right; margin-top:2px;"> <span>SAVE</span></button>';
        if (preg_match('#(<div class="[^"]*mid_section[^"]*"[^>]*>)#is', $rendered)) {
            $rendered = preg_replace('#(<div class="[^"]*mid_section[^"]*"[^>]*>)#is', '$1' . "\n\t\t\t\t" . $saveBtn, $rendered, 1);
        }
    }

    // Ensure Specialties is always present in order if member has specialties
    if (!empty($m['specialties']) && strpos($rendered, 'sub_category_in_results') === false && strpos($rendered, 'member_specialties_in_results') === false) {
        $specHtml = '<p class="small nomargin sub_category_in_results member_specialties_in_results"><b class="line-height-xl">Specialties:</b> ' . htmlspecialchars($m['specialties']) . '</p>';
        if (preg_match('#<p class="[^"]*top_category_in_results[^"]*">.*?<\/p>#is', $rendered)) {
            $rendered = preg_replace('#(<p class="[^"]*top_category_in_results[^"]*">.*?<\/p>)#is', '$1' . "\n\t\t\t\t\t" . $specHtml, $rendered, 1);
        } elseif (preg_match('#<p class="[^"]*member_position_in_results[^"]*">.*?<\/p>#is', $rendered)) {
            $rendered = preg_replace('#(<p class="[^"]*member_position_in_results[^"]*">.*?<\/p>)#is', '$1' . "\n\t\t\t\t\t" . $specHtml, $rendered, 1);
        }
    }

    // Ensure Location is formatted in exact order: City, State, Country, Zip Code
    if (!empty($m['location'])) {
        $locHtml = '<span class="member-search-location rmargin"><i class="fa fa-map-marker text-danger"></i> <small>' . htmlspecialchars($m['location']) . '</small></span>';
        $rendered = preg_replace('#<span class="member-search-location[^>]*>[\s\S]*?<\/small>\s*<\/span>#is', $locHtml, $rendered);
    } else {
        $rendered = preg_replace('#<span class="member-search-location[^>]*>[\s\S]*?<\/small>\s*<\/span>#is', '', $rendered);
    }

    // Fallback: Ensure Membership Plan Search Results Badge is rendered if configured on plan and not yet present in output
    $badgePath = trim((string)($subscription['category_badge'] ?? ''));
    if ($badgePath !== '' && strpos($rendered, 'superior-badge-img') === false && strpos($rendered, 'superior.png') === false && strpos($rendered, htmlspecialchars($badgePath)) === false) {
        $basePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '';
        $badgeUrl = $badgePath;
        if (!preg_match('#^https?://#i', $badgeUrl)) {
            if ($badgeUrl[0] !== '/') {
                $badgeUrl = '/' . $badgeUrl;
            }
            if ($basePath !== '' && !str_starts_with($badgeUrl, $basePath . '/')) {
                $badgeUrl = $basePath . $badgeUrl;
            }
        }
        $profUrl = !empty($m['filename']) ? ('/' . ltrim((string)$m['filename'], '/')) : '';
        if ($profUrl !== '' && $basePath !== '' && !str_starts_with($profUrl, $basePath . '/')) {
            $profUrl = $basePath . $profUrl;
        }
        $memName = htmlspecialchars((string)($m['name'] ?? $m['full_name'] ?? 'Member'), ENT_QUOTES, 'UTF-8');
        $badgeMarkup = ($profUrl !== '')
            ? '<a href="' . htmlspecialchars($profUrl, ENT_QUOTES, 'UTF-8') . '" title="' . $memName . '"><img alt="' . $memName . '" src="' . htmlspecialchars($badgeUrl, ENT_QUOTES, 'UTF-8') . '" class="superior-badge-img img-responsive center-block" style="max-height:85px; width:auto; margin:0 auto; display:block;" onerror="this.style.display=\'none\'" /></a><div class="clearfix bpad"></div>'
            : '<img alt="' . $memName . '" src="' . htmlspecialchars($badgeUrl, ENT_QUOTES, 'UTF-8') . '" class="superior-badge-img img-responsive center-block" style="max-height:85px; width:auto; margin:0 auto; display:block;" onerror="this.style.display=\'none\'" /><div class="clearfix bpad"></div>';
        
        if (preg_match('#(<a[^>]*class="[^"]*search_view_listing_button[^"]*"[^>]*>)#is', $rendered)) {
            $rendered = preg_replace('#(<a[^>]*class="[^"]*search_view_listing_button[^"]*"[^>]*>)#is', $badgeMarkup . "\n$1", $rendered, 1);
        }
    }

    // Ensure all member profile links and local images resolve inside /CloneBD-Site-58413/ on localhost
    $basePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '';
    if ($basePath !== '') {
        $rendered = preg_replace('#src="/images/#i', 'src="' . $basePath . '/images/', $rendered);
        $rendered = preg_replace('#href="/images/#i', 'href="' . $basePath . '/images/', $rendered);
        $rendered = preg_replace('#href="/(india|united-states|pro)/#i', 'href="' . $basePath . '/$1/', $rendered);
    } else {
        $rendered = preg_replace('#href="/(india|united-states|pro)/#i', 'href="/CloneBD-Site-58413/$1/', $rendered);
    }
    return $rendered;
}

/**
 * Render Search Footer Code (category_footer)
 */
function renderSearchFooter(string $footerTemplate, array $dc = [], array $w = []): string {
    if (trim($footerTemplate) === '') {
        return '';
    }
    // Normalize short open tags to standard php tags and fix unquoted array keys
    $normalizedTemplate = preg_replace('/<\?(?!php|=|xml)/i', '<?php ', $footerTemplate);
    $normalizedTemplate = str_replace(['$w[website_id]', '$w[user_id]'], ['$w[\'website_id\']', '$w[\'user_id\']'], $normalizedTemplate);
    ob_start();
    try {
        $evalResult = @eval('?>' . $normalizedTemplate);
        if ($evalResult === false) {
            ob_end_clean();
            return $footerTemplate;
        }
        $output = ob_get_clean();
    } catch (\Throwable $e) {
        ob_end_clean();
        error_log('Error rendering Search Footer Code: ' . $e->getMessage());
        return $footerTemplate;
    }
    $rendered = replaceBdTokens($output, [], [], array_merge($dc, $w));
    return preg_replace('#href="/(india|united-states|pro)/#i', 'href="/CloneBD-Site-58413/$1/', $rendered);
}

// ==============================================================
// Profile Page Design Dynamic Rendering (tab-profile)
// ==============================================================

if (!function_exists('showFormFields')) {
    function showFormFields(string $formName, $pre = '', $vars = [], $w = []): string {
        $m = $GLOBALS['current_member'] ?? [];
        if ($formName === 'service_areas') {
            $mUserId = (int)($m['user_id'] ?? 0);
            if ($mUserId > 0) {
                try {
                    $pdo = getDbConnection();
                    if ($pdo) {
                        $sStmt = $pdo->prepare("SELECT address, city, state_sn FROM service_areas WHERE user_id = ? ORDER BY area_id DESC");
                        $sStmt->execute([$mUserId]);
                        $sRows = $sStmt->fetchAll(PDO::FETCH_ASSOC);
                        if (!empty($sRows)) {
                            $areasList = [];
                            foreach ($sRows as $sr) {
                                $areasList[] = htmlspecialchars($sr['address'] ?: ($sr['city'] . ($sr['state_sn'] ? ', ' . $sr['state_sn'] : '')));
                            }
                            return '<tr><td class="table-label-col">Service Areas</td><td class="table-val-col">' . implode(', ', $areasList) . '</td></tr>';
                        }
                    }
                } catch (\Throwable $e) {}
            }
            $city = htmlspecialchars($m['city'] ?? 'Chennai');
            return '<tr><td class="table-label-col">Service Areas</td><td class="table-val-col">' . $city . '</td></tr>';
        }
        return '';
    }
}

if (!function_exists('basicFormFields')) {
    function basicFormFields(string $type = 'default', $user = [], $vars = [], $w = []): string {
        return '';
    }
}

if (!function_exists('bd_normalize_php_template')) {
    /**
     * Normalizes legacy Brilliant Directories PHP template code for PHP 8+ compatibility.
     * Fixes short open tags and unquoted associative array keys like $user[full_name], $dc[data_name].
     */
    function bd_normalize_php_template(string $tpl): string {
        if (trim($tpl) === '') {
            return '';
        }
        // Normalize short tags <? (excluding <?php, <?=, <?xml)
        $tpl = preg_replace('/<\?(?!php|=|xml)/i', '<?php ', $tpl);
        // Normalize unquoted array keys like $user[full_name], $dc[data_name], $post[title] for PHP 8+ compatibility
        $tpl = preg_replace('/\$([a-zA-Z0-9_]+)\[([a-zA-Z_][a-zA-Z0-9_]*)\]/', '$$1[\'$2\']', $tpl);
        $tpl = preg_replace('/\]\[([a-zA-Z_][a-zA-Z0-9_]*)\]/', '][\'$1\']', $tpl);
        return $tpl;
    }
}

function renderProfileHeader(string $headerTemplate, array $member = [], array $w = [], array $postCategory = []): string {
    if (trim($headerTemplate) === '') {
        return '';
    }
    $GLOBALS['current_member'] = $member;
    $user = $member;
    if (empty($user['full_name'])) {
        $user['full_name'] = $user['name'] ?? trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
    }
    if (empty($user['name'])) {
        $user['name'] = $user['full_name'];
    }
    $user_data = $user;
    $dc = $postCategory;
    $post_type = $postCategory;
    $w = !empty($w) ? $w : ($GLOBALS['w'] ?? []);
    $Label = $GLOBALS['label'] ?? ($GLOBALS['Label'] ?? []);
    $label = $Label;
    $siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';

    $normalizedTemplate = bd_normalize_php_template($headerTemplate);

    ob_start();
    try {
        $evalResult = @eval('?>' . $normalizedTemplate);
        if ($evalResult === false) {
            ob_end_clean();
            return $headerTemplate;
        }
        $output = ob_get_clean();
    } catch (\Throwable $e) {
        ob_end_clean();
        error_log('Error rendering Profile Header Code: ' . $e->getMessage());
        return $headerTemplate;
    }
    return $output;
}

function renderProfileLoop(string $loopTemplate, array $member = [], array $dbRow = [], array $w = []): string {
    if (trim($loopTemplate) === '') {
        return '';
    }
    $GLOBALS['current_member'] = array_merge($member, $dbRow);
    $user = $GLOBALS['current_member'];
    $user_data = $GLOBALS['current_member'];
    $subId = (int)($member['subscription_id'] ?? $dbRow['subscription_id'] ?? 0);
    $loadedSub = (!empty($member['subscription']) && is_array($member['subscription'])) ? $member['subscription'] : getSubscription($subId);
    $subscription = array_merge([
        'profile_layout'     => '1',
        'show_about_tab'     => 1,
        'show_phone'         => 1,
        'receive_messages'   => 0,
        'category_badge'     => '',
        'enable_profile_map' => 1
    ], $loadedSub);
    $pre = '';
    $vars = [];

    $normalizedTemplate = bd_normalize_php_template($loopTemplate);

    ob_start();
    try {
        $evalResult = @eval('?>' . $normalizedTemplate);
        if ($evalResult === false) {
            ob_end_clean();
            return '';
        }
        $output = ob_get_clean();
    } catch (\Throwable $e) {
        ob_end_clean();
        error_log('Error rendering Profile Loop Code: ' . $e->getMessage());
        return '';
    }
    return $output;
}

function renderProfileFooter(string $footerTemplate, array $member = [], array $w = [], array $postCategory = []): string {
    if (trim($footerTemplate) === '') {
        return '';
    }
    $GLOBALS['current_member'] = $member;
    $user = $member;
    if (empty($user['full_name'])) {
        $user['full_name'] = $user['name'] ?? trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
    }
    if (empty($user['name'])) {
        $user['name'] = $user['full_name'];
    }
    $user_data = $user;
    $dc = $postCategory;
    $post_type = $postCategory;
    $w = !empty($w) ? $w : ($GLOBALS['w'] ?? []);
    $Label = $GLOBALS['label'] ?? ($GLOBALS['Label'] ?? []);
    $label = $Label;
    $siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';

    $subId = (int)($member['subscription_id'] ?? 0);
    $loadedSub = (!empty($member['subscription']) && is_array($member['subscription'])) ? $member['subscription'] : getSubscription($subId);
    $subscription = array_merge([
        'profile_layout'     => '1',
        'location_map_order' => 0,
        'enable_profile_map' => 1
    ], $loadedSub);

    $normalizedTemplate = bd_normalize_php_template($footerTemplate);

    ob_start();
    try {
        $evalResult = @eval('?>' . $normalizedTemplate);
        if ($evalResult === false) {
            ob_end_clean();
            return $footerTemplate;
        }
        $output = ob_get_clean();
    } catch (\Throwable $e) {
        ob_end_clean();
        error_log('Error rendering Profile Footer Code: ' . $e->getMessage());
        return $footerTemplate;
    }
    return $output;
}

if (!function_exists('getSubscription')) {
    function getSubscription($subscription_id = 0, $w = [], bool $fresh = false): array {
        static $cache = [];
        $sid = (int)$subscription_id;
        if (!$fresh && $sid > 0 && isset($cache[$sid])) {
            return $cache[$sid];
        }

        $sub = [
            'subscription_id' => $sid,
            '__found'         => false,
        ];
        if ($sid > 0 && function_exists('getDbConnection')) {
            $pdo = getDbConnection();
            if ($pdo) {
                try {
                    $stmt = $pdo->prepare("SELECT * FROM subscription_types WHERE subscription_id = ? LIMIT 1");
                    $stmt->execute([$sid]);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($row) {
                        $sub = array_merge($sub, $row);
                        $sub['__found'] = true;
                    }
                    $stmtMeta = $pdo->prepare("SELECT `key`, `value` FROM users_meta WHERE `database` = 'subscription_types' AND database_id = ?");
                    $stmtMeta->execute([$sid]);
                    while ($mRow = $stmtMeta->fetch(PDO::FETCH_ASSOC)) {
                        if ($row && array_key_exists($mRow['key'], $row)) {
                            continue;
                        }
                        $sub[$mRow['key']] = $mRow['value'];
                    }
                } catch (\Throwable $e) {
                    error_log('getSubscription error: ' . $e->getMessage());
                }
            }
        }
        if ($sid > 0 && !empty($sub['__found'])) {
            $cache[$sid] = $sub;
        }
        return $sub;
    }
}

if (!function_exists('bd_get_site_base_path')) {
    function bd_get_site_base_path(): string {
        $docRoot = str_replace('\\', '/', rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\'));
        $appRoot = str_replace('\\', '/', rtrim(__DIR__, '/\\'));
        if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
            $rel = trim(substr($appRoot, strlen($docRoot)), '/');
            return $rel !== '' ? ('/' . $rel) : '';
        }
        $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
        if (preg_match('#^(/[^/]+)#', $script, $m) && file_exists(__DIR__ . '/config.php')) {
            if (basename(__DIR__) === ltrim($m[1], '/')) {
                return $m[1];
            }
        }
        return '/' . basename(__DIR__);
    }
}

if (!function_exists('bd_get_post_type_urls')) {
    /**
     * Resolves dynamic localhost Search URL and Detail URL for any Post Type and individual post.
     *
     * @param int $dataId Post Type ID (e.g. 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 71, 72, 73)
     * @param int|null $postId Optional post ID (data_posts.post_id or users_portfolio_groups.group_id)
     * @param PDO|null $pdo Database connection
     * @return array ['search_url' => string, 'detail_url' => string, 'prefix' => string, 'slug' => string, 'is_group' => bool, 'base_url' => string]
     */
    function bd_get_post_type_urls(int $dataId, ?int $postId = null, ?PDO $pdo = null): array {
        static $catCache = [];
        if (!$pdo && function_exists('getDbConnection')) {
            $pdo = getDbConnection();
        }

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $httpHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
        $localhostBase = $scheme . '://' . $httpHost . $siteBase;

        // Default canonical mapping fallback
        $defaultPrefixes = [
            5  => 'audio',
            6  => 'classifieds',
            7  => 'coupons',
            8  => 'events',
            9  => 'jobs',
            10 => 'photo-albums',
            11 => 'products',
            12 => 'properties',
            13 => 'videos',
            14 => 'blog',
            15 => 'articles',
            71 => 'discussions',
            72 => 'additional_locations',
            73 => 'digital-products',
            1  => 'search_results'
        ];

        $prefix = $defaultPrefixes[$dataId] ?? '';
        $dataType = 20;

        if ($pdo && !isset($catCache[$dataId])) {
            try {
                $st = $pdo->prepare("SELECT data_id, data_type, data_filename, system_name FROM data_categories WHERE data_id = ? LIMIT 1");
                $st->execute([$dataId]);
                $catCache[$dataId] = $st->fetch(PDO::FETCH_ASSOC) ?: false;
            } catch (\Throwable $e) {
                $catCache[$dataId] = false;
            }
        }

        if (!empty($catCache[$dataId])) {
            $c = $catCache[$dataId];
            $dataType = (int)($c['data_type'] ?? 20);
            if (!empty($c['data_filename'])) {
                $prefix = trim((string)$c['data_filename'], '/');
            }
        }

        if ($prefix === '' && isset($defaultPrefixes[$dataId])) {
            $prefix = $defaultPrefixes[$dataId];
        }

        $searchUrl = ($dataId === 1 || $prefix === 'search_results')
            ? $localhostBase . '/search_results'
            : $localhostBase . '/' . ltrim($prefix, '/');

        $detailUrl = '';
        $slug = '';
        $isGroup = ($dataType === 4);

        if ($postId !== null && $postId > 0 && $pdo) {
            try {
                if ($isGroup) {
                    $stP = $pdo->prepare("SELECT group_filename, group_id FROM users_portfolio_groups WHERE data_id = ? AND group_id = ? LIMIT 1");
                    $stP->execute([$dataId, $postId]);
                    $row = $stP->fetch(PDO::FETCH_ASSOC);
                    if ($row) {
                        $slug = !empty($row['group_filename']) ? basename((string)$row['group_filename']) : (string)$row['group_id'];
                    }
                } else {
                    $stP = $pdo->prepare("SELECT post_filename, post_id FROM data_posts WHERE data_id = ? AND post_id = ? LIMIT 1");
                    $stP->execute([$dataId, $postId]);
                    $row = $stP->fetch(PDO::FETCH_ASSOC);
                    if ($row) {
                        $slug = !empty($row['post_filename']) ? basename((string)$row['post_filename']) : (string)$row['post_id'];
                    }
                }
            } catch (\Throwable $e) {}

            if ($slug === '') {
                $slug = (string)$postId;
            }
            $detailUrl = $searchUrl . '/' . $slug;
        }

        return [
            'search_url' => $searchUrl,
            'detail_url' => $detailUrl,
            'prefix'     => '/' . ltrim($prefix, '/'),
            'slug'       => $slug,
            'is_group'   => $isGroup,
            'base_url'   => $localhostBase
        ];
    }
}

if (!function_exists('bd_get_currency_symbol')) {
    function bd_get_currency_symbol(?PDO $pdo = null): string {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }
        if (!$pdo && function_exists('getDbConnection')) {
            $pdo = getDbConnection();
        }
        if ($pdo) {
            try {
                $stmt = $pdo->prepare("SELECT `result` FROM `website_settings` WHERE `field` = 'member_feature_currency' LIMIT 1");
                $stmt->execute();
                $res = trim((string)$stmt->fetchColumn());
                if ($res !== '') {
                    $cached = html_entity_decode($res, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    return $cached;
                }
            } catch (\Throwable $e) {}
        }
        $cached = '$';
        return $cached;
    }
}

if (!function_exists('bd_normalize_local_redirect')) {
    function bd_normalize_local_redirect(?string $url, string $default = '/account/home'): string {
        $base = bd_get_site_base_path();
        $raw = trim((string)$url);
        if ($raw === '') {
            $raw = $default;
        }
        if (defined('BD_PUBLIC_URL') && BD_PUBLIC_URL !== '') {
            $pub = rtrim((string)BD_PUBLIC_URL, '/');
            if (stripos($raw, $pub) === 0) {
                $raw = substr($raw, strlen($pub));
            }
        }
        if (preg_match('#^https?://#i', $raw)) {
            $parsed = @parse_url($raw);
            $localHost = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
            if (!empty($parsed['host']) && strcasecmp($parsed['host'], $localHost) !== 0) {
                $raw = (string)($parsed['path'] ?? $default);
                if (!empty($parsed['query'])) {
                    $raw .= '?' . $parsed['query'];
                }
            } else {
                return $raw;
            }
        }
        if ($base !== '' && strpos($raw, $base . '/') === 0) {
            return $raw;
        }
        return $base . '/' . ltrim($raw, '/');
    }
}

if (!function_exists('bd_resolve_subscription_plan')) {
    function bd_resolve_subscription_plan($identifier, ?PDO $pdo = null): ?array {
        if (!$pdo && function_exists('getDbConnection')) {
            $pdo = getDbConnection();
        }
        if (!$pdo) {
            return null;
        }
        $raw = trim((string)$identifier);
        if ($raw === '') {
            return null;
        }
        try {
            if (ctype_digit($raw)) {
                $id = (int)$raw;
                $stmt = $pdo->prepare("SELECT subscription_id FROM subscription_types WHERE subscription_id = ? LIMIT 1");
                $stmt->execute([$id]);
                $foundId = $stmt->fetchColumn();
                if ($foundId !== false) {
                    $sub = getSubscription((int)$foundId);
                    return !empty($sub['__found']) ? $sub : null;
                }
            }

            // Match custom_checkout_url in users_meta (prefer active sub_active = 0)
            $cleanSlug = ltrim($raw, '/');
            $stmtMeta = $pdo->prepare("
                SELECT st.subscription_id
                FROM users_meta um
                INNER JOIN subscription_types st ON st.subscription_id = um.database_id
                WHERE um.`database` = 'subscription_types'
                  AND um.`key` = 'custom_checkout_url'
                  AND TRIM(LEADING '/' FROM TRIM(um.`value`)) = ?
                ORDER BY COALESCE(st.sub_active, 0) ASC, st.subscription_id ASC
                LIMIT 1
            ");
            $stmtMeta->execute([$cleanSlug]);
            $foundId = $stmtMeta->fetchColumn();
            if ($foundId !== false) {
                $sub = getSubscription((int)$foundId);
                return !empty($sub['__found']) ? $sub : null;
            }

            // Match subscription_filename (search results slug)
            $stmtFn = $pdo->prepare("
                SELECT subscription_id
                FROM subscription_types
                WHERE TRIM(LEADING '/' FROM TRIM(subscription_filename)) = ?
                ORDER BY COALESCE(sub_active, 0) ASC, subscription_id ASC
                LIMIT 1
            ");
            $stmtFn->execute([$cleanSlug]);
            $foundId = $stmtFn->fetchColumn();
            if ($foundId !== false) {
                $sub = getSubscription((int)$foundId);
                return !empty($sub['__found']) ? $sub : null;
            }
        } catch (\Throwable $e) {
            error_log('bd_resolve_subscription_plan error: ' . $e->getMessage());
        }
        return null;
    }
}

if (!function_exists('bd_parse_plan_post_limits')) {
    function bd_parse_plan_post_limits(array $sub): array {
        $canPostRaw = (string)($sub['data_settings'] ?? '');
        $canPostIds = array_values(array_unique(array_filter(array_map('intval', preg_split('/\s*,\s*/', $canPostRaw, -1, PREG_SPLIT_NO_EMPTY)), function ($v) {
            return $v > 0;
        })));

        $canReadRaw = (string)($sub['data_settings_read'] ?? '');
        $canReadIds = array_values(array_unique(array_filter(array_map('intval', preg_split('/\s*,\s*/', $canReadRaw, -1, PREG_SPLIT_NO_EMPTY)), function ($v) {
            return $v > 0;
        })));

        $decodeJson = static function ($val): array {
            if (is_array($val)) {
                return $val;
            }
            $s = trim((string)$val);
            if ($s === '') {
                return [];
            }
            $d = json_decode($s, true);
            return is_array($d) ? $d : [];
        };

        $limits = $decodeJson($sub['data_settings_limit'] ?? '');
        $photoLimits = $decodeJson($sub['data_settings_photo_limit'] ?? '');
        $postLimited = $decodeJson($sub['data_post_limitted'] ?? '');
        $priceLimits = $decodeJson($sub['data_price_limit'] ?? '');

        $items = [];
        foreach ($canPostIds as $did) {
            $k = (string)$did;
            $limMode = is_array($postLimited[$k] ?? null) ? (string)($postLimited[$k]['post_limitted'] ?? '0') : '0';
            $priceExtra = is_array($priceLimits[$k] ?? null) ? (string)($priceLimits[$k]['price'] ?? '0.00') : '0.00';
            $approval = (string)($sub['post_approval_data' . $did] ?? 'default');
            $items[$did] = [
                'data_id'      => $did,
                'can_post'     => true,
                'max_free'     => (int)($limits[$k] ?? 0),
                'max_photos'   => (int)($photoLimits[$k] ?? 0),
                'post_mode'    => $limMode,
                'price_extra'  => $priceExtra,
                'approval'     => $approval,
            ];
        }

        return [
            'can_post_ids'  => $canPostIds,
            'can_read_ids'  => $canReadIds,
            'can_view_all'  => in_array('0', preg_split('/\s*,\s*/', trim($canReadRaw), -1, PREG_SPLIT_NO_EMPTY), true) || !empty($canReadIds),
            'limits'        => $limits,
            'photo_limits'  => $photoLimits,
            'items'         => $items,
        ];
    }
}

if (!function_exists('bd_get_member_plan_context')) {
    function bd_get_member_plan_context(int $userId, ?PDO $pdo = null): array {
        if (!$pdo && function_exists('getDbConnection')) {
            $pdo = getDbConnection();
        }
        $member = [];
        if ($pdo && $userId > 0) {
            try {
                $stmt = $pdo->prepare("SELECT * FROM users_data WHERE user_id = ? LIMIT 1");
                $stmt->execute([$userId]);
                $member = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {}
        }
        $subId = (int)($member['subscription_id'] ?? 0);
        $plan = ($subId > 0) ? getSubscription($subId, [], true) : ['subscription_id' => 0, '__found' => false];
        $postRules = bd_parse_plan_post_limits($plan);

        // Upgradable plans from upgradable_membership / upgrade_order
        $upgradeIds = array_values(array_unique(array_filter(array_map('intval', preg_split('/\s*,\s*/', (string)($plan['upgradable_membership'] ?? ''), -1, PREG_SPLIT_NO_EMPTY)), function ($v) {
            return $v > 0;
        })));
        $upgradePlans = [];
        if ($pdo && !empty($upgradeIds)) {
            try {
                $ph = implode(',', array_fill(0, count($upgradeIds), '?'));
                $stUp = $pdo->prepare("SELECT * FROM subscription_types WHERE subscription_id IN ($ph) AND COALESCE(sub_active, 0) = 0 ORDER BY subscription_id ASC");
                $stUp->execute($upgradeIds);
                while ($r = $stUp->fetch(PDO::FETCH_ASSOC)) {
                    $upgradePlans[(int)$r['subscription_id']] = getSubscription((int)$r['subscription_id']);
                }
            } catch (\Throwable $e) {}
        }

        // Photo permissions: show_profile_photo/profile_photo, show_logo_upload, coverPhoto
        $allowProfilePhoto   = ((string)($plan['show_profile_photo'] ?? $plan['profile_photo'] ?? '1') !== '0');
        $allowLogoUpload     = ((string)($plan['show_logo_upload'] ?? '1') !== '0');
        $allowCoverPhoto     = ((string)($plan['coverPhoto'] ?? '0') === '1');
        $allowListingDetails = ((string)($plan['show_listing_details'] ?? '1') !== '0');
        $allowAboutTab       = ((string)($plan['show_about_tab'] ?? '1') !== '0');
        // Combined condition: Both must be NO to completely hide the profile photo tab
        $allowAnyPhotoUpload = ($allowProfilePhoto || $allowLogoUpload);

        // Member's Dashboard Custom Content: Logged In Member Main Menu (Hide Menu = hidden_admin_menu)
        $memberMainMenu = trim((string)($plan['member_main_menu'] ?? ''));
        $hideMainMenu   = ($memberMainMenu === 'hidden_admin_menu');

        // Member's Dashboard: Show "Recent Transactions" Module (show_dashboard_transaction_history / show_recent_transactions)
        $showRecentTransactions = (
            ((string)($plan['show_dashboard_transaction_history'] ?? '0') === '1') ||
            (strtolower(trim((string)($plan['show_recent_transactions'] ?? ''))) === 'yes')
        );

        // Show "Manage Leads" Link In Account Sidemenu (hide_notifications / show_manage_leads)
        // Admin setting: YES -> show, NO -> hide.
        // In BD schema: hide_notifications = 1 means HIDE; 0 means SHOW.
        // show_manage_leads = 'no' means HIDE; 'yes' means SHOW.
        $allowManageLeads = (
            ((string)($plan['hide_notifications'] ?? '0') !== '1') &&
            (strtolower(trim((string)($plan['show_manage_leads'] ?? 'yes'))) !== 'no')
        );

        // Show "Business Toolkit" Offers (show_business_toolkit)
        // Admin setting: YES -> show, NO -> hide.
        $valToolkit = strtolower(trim((string)($plan['show_business_toolkit'] ?? '0')));
        $allowBusinessToolkit = ($valToolkit === '1' || $valToolkit === 'yes' || $valToolkit === 'true');

        // Enable Profile Statistics (profile_statistics / enable_profile_statistics)
        // Options:
        // 0: Disabled -> Hide from member sidebar, block direct access to account/stats.php
        // 1: Enable For Member And Admin -> Show in member sidebar, allow access to account/stats.php
        // 2: Enable Only For Admin -> Hide from regular member sidebar, block direct access for regular members
        $statsSetting = trim((string)($plan['profile_statistics'] ?? $plan['enable_profile_statistics'] ?? '2'));
        $isAdminViewer = !empty($_SESSION['admin_id']) || !empty($_SESSION['is_admin']) || !empty($_SESSION['admin_role']) || (!empty($_SESSION['admin_logged_in']) && empty($_SESSION['member_logged_in']));
        if ($statsSetting === '1') {
            $allowProfileStats = true;
        } elseif ($statsSetting === '2') {
            $allowProfileStats = $isAdminViewer;
        } else {
            $allowProfileStats = false;
        }

        // Show Links to Manage Billing Information (hide_billing_links / show_manage_billing)
        // Admin setting: YES -> show, NO -> hide.
        // In BD schema: hide_billing_links = '1' means HIDE; '0' means SHOW.
        // show_manage_billing = 'no' means HIDE; 'yes' means SHOW.
        $hideBillingVal = trim((string)($plan['hide_billing_links'] ?? '0'));
        $showBillingVal = strtolower(trim((string)($plan['show_manage_billing'] ?? '')));
        if ($showBillingVal !== '') {
            $allowManageBilling = ($showBillingVal === 'yes' || $showBillingVal === '1' || $showBillingVal === 'true');
        } else {
            $allowManageBilling = ($hideBillingVal !== '1');
        }
        $allowBillingAccess = $allowManageBilling || $isAdminViewer;

        $leadCount = 0;
        if ($userId > 0 && $pdo) {
            try {
                $stL = $pdo->prepare("SELECT COUNT(*) FROM lead_matches WHERE user_id = ?");
                $stL->execute([$userId]);
                $leadCount = (int)$stL->fetchColumn();
                if ($leadCount === 0) {
                    $stU = $pdo->prepare("SELECT COUNT(*) FROM leads WHERE utoken = ?");
                    $stU->execute([(string)$userId]);
                    $leadCount = (int)$stU->fetchColumn();
                }
            } catch (\Throwable $e) {}
        }

        return [
            'member'                => $member,
            'subscription_id'       => $subId,
            'plan'                  => $plan,
            'plan_name'             => trim((string)($plan['subscription_name'] ?? '')),
            'currency_symbol'       => bd_get_currency_symbol($pdo),
            'post_rules'            => $postRules,
            'upgrade_plans'         => $upgradePlans,
            'allow_profile_photo'   => $allowProfilePhoto,
            'allow_logo_upload'     => $allowLogoUpload,
            'allow_cover_photo'     => $allowCoverPhoto,
            'allow_listing_details' => $allowListingDetails,
            'allow_about_tab'       => $allowAboutTab,
            'allow_any_photo_upload'=> $allowAnyPhotoUpload,
            'allow_manage_leads'    => $allowManageLeads,
            'allow_business_toolkit'=> $allowBusinessToolkit,
            'allow_profile_stats'   => $allowProfileStats,
            'profile_statistics_setting' => $statsSetting,
            'allow_manage_billing'  => $allowManageBilling,
            'allow_billing_access'  => $allowBillingAccess,
            'lead_count'            => $leadCount,
            'member_main_menu'      => $memberMainMenu,
            'hide_main_menu'        => $hideMainMenu,
            'show_recent_transactions' => $showRecentTransactions,
        ];
    }
}

if (!function_exists('bd_is_member_main_menu_hidden')) {
    /**
     * Determines whether the main header navigation menu is hidden for the current logged-in member's plan.
     */
    function bd_is_member_main_menu_hidden(?int $userId = null, ?PDO $pdo = null): bool {
        if ($userId === null) {
            if (session_status() === PHP_SESSION_NONE) {
                @session_start();
            }
            if (empty($_SESSION['member_logged_in']) || empty($_SESSION['user_id'])) {
                return false;
            }
            $userId = (int)$_SESSION['user_id'];
        }
        if ($userId <= 0) {
            return false;
        }
        $ctx = bd_get_member_plan_context($userId, $pdo);
        return !empty($ctx['hide_main_menu']);
    }
}

if (!function_exists('bd_check_account_page_access')) {
    /**
     * Backend access validation for member dashboard pages based on membership plan.
     */
    function bd_check_account_page_access(string $page, int $userId, ?PDO $pdo = null, ?array $customCtx = null): array {
        // Administrators always have access to preview and manage all account pages
        if (!empty($_SESSION['admin_logged_in']) || !empty($_SESSION['admin_id'])) {
            $ctx = $customCtx !== null ? $customCtx : bd_get_member_plan_context($userId, $pdo);
            return [
                'allowed' => true,
                'reason'  => '',
                'context' => $ctx
            ];
        }

        $ctx = $customCtx !== null ? $customCtx : bd_get_member_plan_context($userId, $pdo);
        $planName = !empty($ctx['plan_name']) ? (string)$ctx['plan_name'] : 'Standard Member';
        $allowed = true;
        $reason = '';

        switch ($page) {
            case 'resume':
            case 'resume.php':
            case 'listing_details':
                if (empty($ctx['allow_listing_details'])) {
                    $allowed = false;
                    $reason = 'The Additional Listing Details section is disabled for your membership plan (' . $planName . ').';
                }
                break;
            case 'about':
            case 'about.php':
            case 'about_me':
                if (empty($ctx['allow_about_tab'])) {
                    $allowed = false;
                    $reason = 'The About Me section is disabled for your membership plan (' . $planName . ').';
                }
                break;
            case 'profile':
            case 'profile.php':
            case 'profile_photo':
                // Both must be NO to block access
                if (empty($ctx['allow_any_photo_upload'])) {
                    $allowed = false;
                    $reason = 'Photo and logo uploads are disabled for your membership plan (' . $planName . ').';
                }
                break;
            case 'business-toolkit':
            case 'business-toolkit.php':
            case 'toolkit':
                if (empty($ctx['allow_business_toolkit'])) {
                    $allowed = false;
                    $reason = 'The Business Toolkit is disabled for your membership plan (' . $planName . ').';
                }
                break;
            case 'leads':
            case 'leads.php':
                if (empty($ctx['allow_manage_leads'])) {
                    $allowed = false;
                    $reason = 'Manage Leads is disabled for your membership plan (' . $planName . ').';
                }
                break;
            case 'stats':
            case 'stats.php':
            case 'profile-statistics':
            case 'profile_statistics':
                if (empty($ctx['allow_profile_stats'])) {
                    $allowed = false;
                    $reason = 'Profile Statistics is disabled for your membership plan (' . $planName . ').';
                }
                break;
            case 'billing':
            case 'billing.php':
            case 'changelisting':
            case 'changelisting.php':
            case 'password':
            case 'password.php':
                if (empty($ctx['allow_billing_access'])) {
                    $allowed = false;
                    $reason = 'Access to billing and account management is disabled for your membership plan (' . $planName . ').';
                }
                break;
        }

        return [
            'allowed' => $allowed,
            'reason'  => $reason,
            'context' => $ctx
        ];
    }
}

if (!function_exists('bd_get_member_post_counts')) {
    function bd_get_member_post_counts(int $userId, ?PDO $pdo = null): array {
        $counts = [
            'by_data_id' => [],
            'leads'      => 0,
            'reviews'    => 0,
            'favorites'  => 0,
        ];
        if (!$pdo && function_exists('getDbConnection')) {
            $pdo = getDbConnection();
        }
        if (!$pdo || $userId <= 0) {
            return $counts;
        }
        try {
            $st1 = $pdo->prepare("SELECT data_id, COUNT(*) AS cnt FROM data_posts WHERE user_id = ? AND post_status != 2 GROUP BY data_id");
            $st1->execute([$userId]);
            foreach ($st1->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $did = (int)$r['data_id'];
                $counts['by_data_id'][$did] = ($counts['by_data_id'][$did] ?? 0) + (int)$r['cnt'];
            }
        } catch (\Throwable $e) {}
        try {
            $st2 = $pdo->prepare("SELECT data_id, COUNT(*) AS cnt FROM users_portfolio_groups WHERE user_id = ? AND group_status != 2 GROUP BY data_id");
            $st2->execute([$userId]);
            foreach ($st2->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $did = (int)$r['data_id'];
                $counts['by_data_id'][$did] = max((int)($counts['by_data_id'][$did] ?? 0), (int)$r['cnt']);
            }
        } catch (\Throwable $e) {}
        try {
            $stL = $pdo->prepare("SELECT COUNT(*) FROM lead_matches WHERE user_id = ?");
            $stL->execute([$userId]);
            $counts['leads'] = (int)$stL->fetchColumn();
            if ($counts['leads'] === 0) {
                $stU = $pdo->prepare("SELECT COUNT(*) FROM leads WHERE utoken = ?");
                $stU->execute([(string)$userId]);
                $counts['leads'] = (int)$stU->fetchColumn();
            }
        } catch (\Throwable $e) {}
        try {
            $stR = $pdo->prepare("SELECT COUNT(*) FROM users_reviews WHERE user_id = ?");
            $stR->execute([$userId]);
            $counts['reviews'] = (int)$stR->fetchColumn();
        } catch (\Throwable $e) {}
        try {
            $stF = $pdo->prepare("SELECT COUNT(*) FROM users_favorites WHERE owner_id = ?");
            $stF->execute([$userId]);
            $counts['favorites'] = (int)$stF->fetchColumn();
        } catch (\Throwable $e) {}
        return $counts;
    }
}

if (!function_exists('bd_is_multi_photo_data_id')) {
    function bd_is_multi_photo_data_id(int $dataId, ?PDO $pdo = null): bool {
        static $cache = [];
        if (isset($cache[$dataId])) {
            return $cache[$dataId];
        }
        if (!$pdo && function_exists('getDbConnection')) {
            $pdo = getDbConnection();
        }
        if ($pdo && $dataId > 0) {
            try {
                $st = $pdo->prepare("SELECT data_type FROM data_categories WHERE data_id = ? LIMIT 1");
                $st->execute([$dataId]);
                $dt = $st->fetchColumn();
                if ($dt !== false && $dt !== null && $dt !== '') {
                    return $cache[$dataId] = ((int)$dt === 4);
                }
            } catch (\Throwable $e) {}
        }
        return $cache[$dataId] = in_array($dataId, [6, 10, 11, 12, 73], true);
    }
}

if (!function_exists('bd_get_effective_post_approval')) {
    function bd_get_effective_post_approval(int $dataId, array $quota = []): string {
        $planApproval = strtolower(trim((string)($quota['approval'] ?? 'default')));
        if ($planApproval === 'admin_control') {
            return 'admin_control';
        }
        if ($planApproval === 'publish') {
            return 'publish_all';
        }
        if ($dataId <= 0 && !empty($quota['data_id'])) {
            $dataId = (int)$quota['data_id'];
        }
        if ($dataId > 0) {
            $typeApproval = '';
            $pdoLocal = function_exists('getDbConnection') ? getDbConnection() : null;
            if ($pdoLocal) {
                try {
                    $stPa = $pdoLocal->prepare("SELECT `value` FROM `users_meta` WHERE `database` = 'data_categories' AND `database_id` = ? AND `key` = 'post_approval' LIMIT 1");
                    $stPa->execute([$dataId]);
                    $valPa = $stPa->fetchColumn();
                    if ($valPa !== false && $valPa !== null && trim((string)$valPa) !== '') {
                        $typeApproval = strtolower(trim((string)$valPa));
                    }
                } catch (\Throwable $e) {}
            }
            if ($typeApproval === '' && function_exists('getSavedSettings')) {
                $catSettings = getSavedSettings($dataId);
                $typeApproval = strtolower(trim((string)($catSettings['post_approval'] ?? 'member_control')));
            }
            if ($typeApproval === 'admin_control') {
                return 'admin_control';
            }
            if ($typeApproval === 'publish_all' || $typeApproval === 'publish') {
                return 'publish_all';
            }
        }
        return 'member_control';
    }
}

if (!function_exists('bd_should_show_publish_field')) {
    function bd_should_show_publish_field(int $dataId, int $userId = 0, ?PDO $pdo = null): bool {
        if ($dataId <= 0) {
            return true;
        }
        $quota = [];
        if ($userId > 0 && function_exists('bd_get_member_post_quota')) {
            $quota = bd_get_member_post_quota($userId, $dataId, [], $pdo);
        }
        return bd_get_effective_post_approval($dataId, $quota) === 'member_control';
    }
}

if (!function_exists('bd_resolve_post_approval_status')) {
    function bd_resolve_post_approval_status(int $submittedStatus, array $quota, int $dataId = 0): int {
        if ($dataId <= 0 && !empty($quota['data_id'])) {
            $dataId = (int)$quota['data_id'];
        }
        $approval = bd_get_effective_post_approval($dataId, $quota);
        if ($approval === 'admin_control') {
            return 0;
        }
        if ($approval === 'publish_all') {
            return 1;
        }
        return $submittedStatus;
    }
}

if (!function_exists('bd_can_member_view_post_type')) {
    function bd_can_member_view_post_type(int $dataId, array $planCtx = [], ?PDO $pdo = null): bool {
        if ($dataId <= 0) {
            return true;
        }
        if (!empty($_SESSION['admin_logged_in']) || !empty($_SESSION['admin_id'])) {
            return true;
        }
        if (empty($_SESSION['member_logged_in']) || empty($_SESSION['user_id'])) {
            return true; // Guests retain public viewing access
        }
        $uid = (int)$_SESSION['user_id'];
        if ($uid <= 0) {
            return true;
        }
        if (empty($planCtx)) {
            $planCtx = bd_get_member_plan_context($uid, $pdo);
        }
        $plan = $planCtx['plan'] ?? [];
        if (empty($plan['__found'])) {
            return true;
        }
        $canViewAllVal = $plan['can_view_all'] ?? '1';
        $canViewAll = ($canViewAllVal === '1' || $canViewAllVal === 1 || $canViewAllVal === true || strtolower((string)$canViewAllVal) === 'yes');
        if ($canViewAll) {
            return true;
        }
        $canReadIds = $planCtx['post_rules']['can_read_ids'] ?? [];
        return in_array($dataId, $canReadIds, true);
    }
}

if (!function_exists('bd_get_member_post_quota')) {
    function bd_get_member_post_quota(int $userId, int $dataId, array $planCtx = [], ?PDO $pdo = null): array {
        if (!$pdo && function_exists('getDbConnection')) {
            $pdo = getDbConnection();
        }
        if (empty($planCtx)) {
            $planCtx = bd_get_member_plan_context($userId, $pdo);
        }
        $plan = $planCtx['plan'] ?? [];
        $postRules = $planCtx['post_rules'] ?? ['can_post_ids' => [], 'items' => [], 'limits' => []];
        $hasConfiguredPostList = !empty($plan['__found']) && trim((string)($plan['data_settings'] ?? '')) !== '';
        $canPost = !$hasConfiguredPostList || in_array($dataId, $postRules['can_post_ids'] ?? [], true);
        $itemRule = $postRules['items'][$dataId] ?? [];
        $maxFree = isset($itemRule['max_free']) ? (int)$itemRule['max_free'] : (int)($postRules['limits'][(string)$dataId] ?? 0);
        $maxPhotos = (int)($itemRule['max_photos'] ?? $postRules['photo_limits'][(string)$dataId] ?? 0);
        $postMode = (string)($itemRule['post_mode'] ?? '0');

        $used = 0;
        if ($pdo && $userId > 0) {
            try {
                if (bd_is_multi_photo_data_id($dataId, $pdo)) {
                    $stC = $pdo->prepare("SELECT COUNT(*) FROM users_portfolio_groups WHERE user_id = ? AND data_id = ? AND group_status != 2");
                } else {
                    $stC = $pdo->prepare("SELECT COUNT(*) FROM data_posts WHERE user_id = ? AND data_id = ? AND post_status != 2");
                }
                $stC->execute([$userId, $dataId]);
                $used = (int)$stC->fetchColumn();
            } catch (\Throwable $e) {}
        }

        // In BD: max_free === 0 means Unlimited free posts when post_mode != '2' (Only Paid Posts)
        $isUnlimited = $canPost && ($postMode !== '2') && ($maxFree <= 0);
        $remaining = !$canPost ? 0 : ($postMode === '2' ? 0 : ($isUnlimited ? 9999 : max(0, $maxFree - $used)));
        $requiresPayment = $canPost && !$isUnlimited && (($postMode === '2') || ($postMode === '0' && $remaining <= 0));
        // Unpaid extra/paid-only posts cannot be created until payment is verified
        $canCreate = $canPost && !$requiresPayment && ($isUnlimited || $remaining > 0);

        return [
            'data_id'          => $dataId,
            'can_post'         => $canPost,
            'is_unlimited'     => $isUnlimited,
            'limit'            => $maxFree,
            'used'             => $used,
            'remaining'        => $remaining,
            'can_create'       => $canCreate,
            'requires_payment' => $requiresPayment,
            'max_photos'       => $maxPhotos,
            'post_mode'        => $postMode,
            'price_extra'      => (string)($itemRule['price_extra'] ?? '0.00'),
            'approval'         => (string)($itemRule['approval'] ?? 'default'),
        ];
    }
}

if (!function_exists('plural')) {
    function plural($str): string {
        if (empty($str)) return '';
        $last = strtolower(substr((string)$str, -1));
        if ($last === 'y') {
            return substr((string)$str, 0, -1) . 'ies';
        }
        if ($last === 's') {
            return (string)$str;
        }
        return (string)$str . 's';
    }
}

/**
 * Render Member Specialties Header using data_categories (data_id = 2) profile_header
 */
function renderSpecialtiesHeader(string $headerTemplate, array $member = [], array $w = []): string {
    if (trim($headerTemplate) === '') {
        $name = htmlspecialchars($member['name'] ?? 'Member');
        return '<h2 class="profile-h2-heading xs-text-center notranslate">' . $name . ' Specialties</h2><hr><div class="table-view list-inline xs-center-block">';
    }

    $GLOBALS['current_member'] = $member;
    $user = [
        'user_id'         => $member['id'] ?? 0,
        'full_name'       => $member['name'] ?? '',
        'name'            => $member['name'] ?? '',
        'company'         => $member['company'] ?? '',
        'profession'      => $member['category'] ?? 'Bespoke Tailoring',
        'filename'        => !empty($member['filename']) ? trim($member['filename'], '/') : '',
        'subscription_id' => $member['subscription_id'] ?? 1
    ];
    $user_data = $user;
    $Label = [
        'service'  => 'Specialty',
        'services' => 'Specialties'
    ];
    $label = [
        'service'  => 'Specialty',
        'services' => 'Specialties'
    ];

    ob_start();
    try {
        $evalResult = @eval('?>' . $headerTemplate);
        if ($evalResult === false) {
            ob_end_clean();
            return $headerTemplate;
        }
        $output = ob_get_clean();
    } catch (\Throwable $e) {
        ob_end_clean();
        error_log('Error rendering Specialties Header Code: ' . $e->getMessage());
        return $headerTemplate;
    }
    return $output;
}

/**
 * Render Member Specialties Loop Item using data_categories (data_id = 2) profile_results_layout
 */
function renderSpecialtiesLoopItem(string $loopTemplate, array $s, array $member = [], array $profession = [], array $w = []): string {
    if (trim($loopTemplate) === '') {
        $isSub = !empty($s['master_id']);
        $connParam = $isSub ? "ssid=" . (int)$s['service_id'] : "sid=" . (int)$s['service_id'];
        $profSlug = !empty($profession['filename']) ? $profession['filename'] : 'bespoke-tailoring';
        $servSlug = !empty($s['filename']) ? $s['filename'] : (!empty($s['name']) ? strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', (string)$s['name']), '-')) : 'service-' . (int)$s['service_id']);
        $servLink = '/CloneBD-Site-58413/search_results.php?category=' . urlencode($servSlug);
        $memFile = !empty($member['filename']) ? trim($member['filename'], '/') : 'meera-s';
        $connectLink = '/CloneBD-Site-58413/' . $memFile . '/connect?' . $connParam . '&service=' . urlencode($s['name']);

        return '
        <div class="table-view-group clearfix specialties-table" data-service-id="' . (int)$s['service_id'] . '" data-category-url="' . htmlspecialchars($servLink) . '" data-slug="' . htmlspecialchars($servSlug) . '">
            <div class="col-sm-4 xs-bmargin specialty-name ' . ($isSub ? 'sub-specialty-indent' : '') . '">
                <a class="btn" style="text-align:left; cursor:pointer;" href="' . htmlspecialchars($servLink) . '" data-category-url="' . htmlspecialchars($servLink) . '" data-slug="' . htmlspecialchars($servSlug) . '" title="' . htmlspecialchars($s['name'] . ' - ' . ($member['company'] ?? '')) . '">
                    ' . htmlspecialchars($s['name']) . '
                </a>
            </div>
            <div class="col-sm-8 specialty-link">
                <span intemdrop="name">
                    <a title="Request information for ' . htmlspecialchars($s['name']) . '" href="' . htmlspecialchars($connectLink) . '" class="btn btn-primary">
                        Request Information &raquo;
                    </a>
                </span>
            </div>
        </div>';
    }

    $GLOBALS['current_member'] = $member;
    $user = [
        'user_id'         => $member['id'] ?? 0,
        'full_name'       => $member['name'] ?? '',
        'name'            => $member['name'] ?? '',
        'company'         => $member['company'] ?? '',
        'profession'      => $member['category'] ?? ($profession['name'] ?? 'Bespoke Tailoring'),
        'filename'        => !empty($member['filename']) ? trim($member['filename'], '/') : 'india/bengaluru/bespoke-tailoring/meera-s',
        'subscription_id' => $member['subscription_id'] ?? 1
    ];
    $user_data = $user;

    $profSlug = !empty($profession['filename']) ? $profession['filename'] : 'bespoke-tailoring';
    $profession = [
        'filename' => $profSlug,
        'name'     => $profession['name'] ?? ($member['category'] ?? 'Bespoke Tailoring')
    ];

    $Label = [
        'request_information' => 'Request Information',
        'service'             => 'Specialty'
    ];
    $label = [
        'request_quote_for'   => 'Request information for'
    ];

    $MemberSub = getSubscription($user['subscription_id'], $w);

    $normalizedTemplate = bd_normalize_php_template($loopTemplate);

    ob_start();
    try {
        $evalResult = @eval('?>' . $normalizedTemplate);
        if ($evalResult === false) {
            ob_end_clean();
            return '';
        }
        $output = ob_get_clean();
    } catch (\Throwable $e) {
        ob_end_clean();
        error_log('Error rendering Specialties Loop Item: ' . $e->getMessage());
        return '';
    }

    // Dynamically generate the category URL using category data from database
    $catSlug = !empty($s['filename']) ? $s['filename'] : (!empty($s['name']) ? strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', (string)$s['name']), '-')) : 'service-' . (int)($s['service_id'] ?? 0));
    $dynamicCategoryUrl = '/CloneBD-Site-58413/search_results.php?category=' . urlencode($catSlug);

    // Replace category link in specialty-name with the dynamic category URL and ensure cursor pointer
    $rendered = preg_replace_callback(
        '#(<div[^>]*class="[^"]*specialty-name[^"]*"[^>]*>\s*)(<a\b[^>]*>)(.*?)(</a>)#is',
        function ($m) use ($dynamicCategoryUrl, $catSlug) {
            $prefix = $m[1];
            $tag    = $m[2];
            $text   = $m[3];
            $suffix = $m[4];

            // Replace href with dynamic category URL
            if (preg_match('/\bhref="[^"]*"/i', $tag)) {
                $tag = preg_replace('/\bhref="[^"]*"/i', 'href="' . htmlspecialchars($dynamicCategoryUrl) . '"', $tag);
            } else {
                $tag = preg_replace('/<a\b/i', '<a href="' . htmlspecialchars($dynamicCategoryUrl) . '"', $tag);
            }

            // Remove existing data-category-url or data-slug if any, then insert them
            $tag = preg_replace('/\s*data-category-url="[^"]*"/i', '', $tag);
            $tag = preg_replace('/\s*data-slug="[^"]*"/i', '', $tag);
            $tag = preg_replace('/<a\b/i', '<a data-category-url="' . htmlspecialchars($dynamicCategoryUrl) . '" data-slug="' . htmlspecialchars($catSlug) . '"', $tag);

            // Clean up style attribute so cursor: pointer !important is guaranteed without duplicates
            if (preg_match('/style="([^"]*)"/i', $tag, $sMatch)) {
                $currentStyle = trim($sMatch[1]);
                if (stripos($currentStyle, 'cursor:') === false) {
                    $currentStyle = rtrim($currentStyle, ';') . '; cursor: pointer !important;';
                }
                $tag = preg_replace('/style="[^"]*"/i', 'style="' . htmlspecialchars($currentStyle) . '"', $tag);
            } else {
                $tag = preg_replace('/<a\b/i', '<a style="cursor: pointer !important;"', $tag);
            }

            return $prefix . $tag . $text . $suffix;
        },
        $output
    );
    if (empty($rendered)) {
        $rendered = $output;
    }

    // Ensure link paths stay within /CloneBD-Site-58413/ on localhost
    $rendered = preg_replace('#href="/(india|bespoke-tailoring|united-states|pro)/#i', 'href="/CloneBD-Site-58413/$1/', $rendered);
    if (strpos($rendered, 'data-service-id') === false) {
        $rendered = preg_replace('/class="([^"]*specialties-table[^"]*)"/', 'class="$1" data-service-id="' . (int)$s['service_id'] . '" data-category-url="' . htmlspecialchars($dynamicCategoryUrl) . '" data-slug="' . htmlspecialchars($catSlug) . '"', $rendered, 1);
    }
    return $rendered;
}

/**
 * Render Member Specialties Footer using data_categories (data_id = 2) profile_footer
 */
function renderSpecialtiesFooter(string $footerTemplate, array $member = [], array $w = []): string {
    if (trim($footerTemplate) === '') {
        return '</div><div class="clearfix"></div>';
    }

    $GLOBALS['current_member'] = $member;
    $user = $member;
    $user_data = $member;

    ob_start();
    try {
        $evalResult = @eval('?>' . $footerTemplate);
        if ($evalResult === false) {
            ob_end_clean();
            return $footerTemplate;
        }
        $output = ob_get_clean();
    } catch (\Throwable $e) {
        ob_end_clean();
        error_log('Error rendering Specialties Footer Code: ' . $e->getMessage());
        return $footerTemplate;
    }
    return $output;
}

/**
 * Render Post Loop Item using data_categories profile_results_layout (Page Loop Code)
 * Applied to all post types except Member Listing (data_id = 1).
 */
function renderProfilePostLoopItem(string $loopTemplate, array $post, array $member = [], array $postCategory = [], array $w = []): string {
    if (trim($loopTemplate) === '') {
        return '';
    }

    // Exclude Member Listing (data_id = 1) from post loop evaluation
    if ((int)($postCategory['data_id'] ?? 0) === 1) {
        return '';
    }

    $GLOBALS['current_member'] = $member;
    $GLOBALS['current_post'] = $post;

    // Normalize $post attributes for compatibility with all post formats (posts & portfolio groups)
    if (!isset($post['title']) && isset($post['post_title'])) {
        $post['title'] = $post['post_title'];
    } elseif (!isset($post['title']) && isset($post['group_name'])) {
        $post['title'] = $post['group_name'];
    }
    if (!isset($post['post_title']) && isset($post['group_name'])) {
        $post['post_title'] = $post['group_name'];
    }
    if (!isset($post['post_content']) && isset($post['group_desc'])) {
        $post['post_content'] = $post['group_desc'];
    }
    if (!isset($post['post_filename']) && isset($post['group_filename'])) {
        $post['post_filename'] = $post['group_filename'];
    }
    if (!isset($post['post_id']) && isset($post['group_id'])) {
        $post['post_id'] = $post['group_id'];
    }
    $post_data = $post;

    $user = [
        'user_id'         => $member['id'] ?? $member['user_id'] ?? 0,
        'full_name'       => $member['name'] ?? trim(($member['first_name'] ?? '') . ' ' . ($member['last_name'] ?? '')),
        'name'            => $member['name'] ?? trim(($member['first_name'] ?? '') . ' ' . ($member['last_name'] ?? '')),
        'first_name'      => $member['first_name'] ?? '',
        'last_name'       => $member['last_name'] ?? '',
        'company'         => $member['company'] ?? '',
        'profession'      => $member['category'] ?? ($member['profession'] ?? ''),
        'filename'        => !empty($member['filename']) ? trim($member['filename'], '/') : '',
        'subscription_id' => $member['subscription_id'] ?? ($member['level'] ?? 1)
    ];
    $user = array_merge($member, $user);
    $user_data = $user;

    $dc = $postCategory;
    $post_type = $postCategory;
    $w = !empty($w) ? $w : ($GLOBALS['w'] ?? []);
    $Label = $GLOBALS['label'] ?? ($GLOBALS['Label'] ?? []);
    $label = $Label;
    $siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';

    $normalizedTemplate = bd_normalize_php_template($loopTemplate);

    ob_start();
    try {
        $evalResult = @eval('?>' . $normalizedTemplate);
        if ($evalResult === false) {
            ob_end_clean();
            return $loopTemplate;
        }
        $output = ob_get_clean();
    } catch (\Throwable $e) {
        ob_end_clean();
        error_log('Error rendering Profile Post Loop Item: ' . $e->getMessage());
        return '<!-- Loop render error: ' . htmlspecialchars($e->getMessage()) . ' -->';
    }

    return $output;
}

if (!function_exists('getSearchLoopUser')) {
/**
 * Cached helper to fetch member/user array for search post loop rendering
 */
function getSearchLoopUser(int $userId): array {
    static $userCache = [];
    if (isset($userCache[$userId])) {
        return $userCache[$userId];
    }
    $user = [
        'user_id' => $userId,
        'subscription_id' => 1,
        'name' => 'Member',
        'full_name' => 'Member',
        'first_name' => '',
        'last_name' => '',
        'company' => '',
        'filename' => '',
        'profession' => '',
        'phone_number' => '',
        'email' => ''
    ];
    if ($userId > 0) {
        $pdo = function_exists('getDbConnection') ? getDbConnection() : null;
        if ($pdo) {
            try {
                $st = $pdo->prepare("SELECT * FROM users_data WHERE user_id = ? LIMIT 1");
                $st->execute([$userId]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $user = array_merge($user, $row);
                    if (empty($user['subscription_id'])) {
                        $user['subscription_id'] = $row['plan_id'] ?? 1;
                    }
                    $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
                    if ($name === '') {
                        $name = $row['company'] ?? 'Member';
                    }
                    $user['name'] = $name;
                    $user['full_name'] = $name;
                }
            } catch (\Throwable $e) {}
        }
    }
    $userCache[$userId] = $user;
    return $user;
}
}

/**
 * Render Post Search Loop Item using data_categories search_results_div (Page Loop Code)
 * Applied dynamically to all post types except Member Listing (data_id = 1).
 */
function renderPostSearchLoopItem(string $loopTemplate, array $post, array $postCategory = [], array $w = []): string {
    if (trim($loopTemplate) === '' || strpos($loopTemplate, '<') === false) {
        return '';
    }

    // Exclude Member Listing (data_id = 1) from post search loop evaluation
    if ((int)($postCategory['data_id'] ?? 0) === 1) {
        return '';
    }

    $userId = (int)($post['user_id'] ?? 0);
    $user = function_exists('getSearchLoopUser') ? getSearchLoopUser($userId) : ['user_id' => $userId, 'subscription_id' => 1];
    $GLOBALS['current_member'] = $user;
    $GLOBALS['current_post'] = $post;
    $GLOBALS['data_category'] = $postCategory;

    // Normalize $post attributes for compatibility with both single posts (data_posts) and multi-item portfolio groups (users_portfolio_groups)
    if (!isset($post['title']) && isset($post['post_title'])) {
        $post['title'] = $post['post_title'];
    } elseif (!isset($post['title']) && isset($post['group_name'])) {
        $post['title'] = $post['group_name'];
    }
    if (!isset($post['post_title']) && isset($post['group_name'])) {
        $post['post_title'] = $post['group_name'];
    }
    if (!isset($post['post_content']) && isset($post['group_desc'])) {
        $post['post_content'] = $post['group_desc'];
    }
    if (!isset($post['post_filename']) && isset($post['group_filename'])) {
        $post['post_filename'] = $post['group_filename'];
    }
    if (!isset($post['post_id']) && isset($post['group_id'])) {
        $post['post_id'] = $post['group_id'];
    }

    // $p is often used in BD multi-item loop code (e.g. properties)
    $p = $post;
    if (!isset($p['group_id']) && isset($post['post_id'])) {
        $p['group_id'] = $post['post_id'];
    }
    if (!isset($p['group_name']) && isset($post['post_title'])) {
        $p['group_name'] = $post['post_title'];
    }
    if (!isset($p['group_desc']) && isset($post['post_content'])) {
        $p['group_desc'] = $post['post_content'];
    }
    if (!isset($p['group_filename']) && isset($post['post_filename'])) {
        $p['group_filename'] = $post['post_filename'];
    }

    $g = $p;
    $post_data = $post;
    $user_data = $user;
    $dc = $postCategory;
    $post_type = $postCategory;
    $w = !empty($w) ? $w : ($GLOBALS['w'] ?? []);
    $Label = $GLOBALS['label'] ?? ($GLOBALS['Label'] ?? []);
    $label = $Label;
    $siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';

    // Normalize PHP short open tags to standard php tags
    $normalizedTemplate = preg_replace('/<\?(?!php|=|xml)/i', '<?php ', $loopTemplate);

    ob_start();
    try {
        $evalResult = @eval('?>' . $normalizedTemplate);
        if ($evalResult === false) {
            ob_end_clean();
            return $loopTemplate;
        }
        $output = ob_get_clean();
    } catch (\Throwable $e) {
        ob_end_clean();
        error_log('Error rendering Search Post Loop Item: ' . $e->getMessage());
        return '<!-- Loop render error: ' . htmlspecialchars($e->getMessage()) . ' -->';
    }

    $rendered = replaceBdTokens($output, $user, $post, array_merge($dc, $w));
    return preg_replace('#href="/(india|united-states|pro)/#i', 'href="/CloneBD-Site-58413/$1/', $rendered);
}

/**
 * Render Post Detail Layout Code (Tab 4: Detail Page Code - search_results_layout)
 * Dynamically evaluates PHP/HTML layout for the current post type.
 * Excludes Member Listing (data_id = 1).
 */
function renderPostDetailLayout(string $detailTemplate, array $post, array $postCategory = [], array $w = []): string {
    if (trim($detailTemplate) === '') {
        return '';
    }

    // Exclude Member Listing (data_id = 1) from post detail layout evaluation
    if ((int)($postCategory['data_id'] ?? 0) === 1) {
        return '';
    }

    $userId = (int)($post['user_id'] ?? 0);
    $user = function_exists('getSearchLoopUser') ? getSearchLoopUser($userId) : ['user_id' => $userId, 'subscription_id' => 1];
    if (empty($user['user_id'])) {
        $user['user_id'] = $userId;
    }
    if (!isset($user['active'])) {
        $user['active'] = 2;
    }
    $member = $user;

    $subId = (int)($user['subscription_id'] ?? $user['level'] ?? 1);
    $subscription = function_exists('getSubscription') ? getSubscription($subId) : ['receive_messages' => 0, 'nofollow_links' => 0];
    if (!isset($subscription['receive_messages'])) { $subscription['receive_messages'] = 0; }
    if (!isset($subscription['nofollow_links'])) { $subscription['nofollow_links'] = 0; }

    $GLOBALS['current_member'] = $user;
    $GLOBALS['current_post'] = $post;
    $GLOBALS['data_category'] = $postCategory;
    $GLOBALS['current_subscription'] = $subscription;

    // Normalize $post attributes for compatibility with all post formats (posts & portfolio groups)
    if (!isset($post['title']) && isset($post['post_title'])) {
        $post['title'] = $post['post_title'];
    } elseif (!isset($post['title']) && isset($post['group_name'])) {
        $post['title'] = $post['group_name'];
    }
    if (!isset($post['post_title']) && isset($post['group_name'])) {
        $post['post_title'] = $post['group_name'];
    }
    if (!isset($post['post_content']) && isset($post['group_desc'])) {
        $post['post_content'] = $post['group_desc'];
    }
    if (!isset($post['post_filename']) && isset($post['group_filename'])) {
        $post['post_filename'] = $post['group_filename'];
    }
    if (!isset($post['post_id']) && isset($post['group_id'])) {
        $post['post_id'] = $post['group_id'];
    }

    // Keys expected in BD detail templates
    if (!isset($post['post_content_clean'])) {
        $post['post_content_clean'] = $post['post_content'] ?? '';
    }
    if (!isset($post['post_location'])) { $post['post_location'] = ''; }
    if (!isset($post['post_venue'])) { $post['post_venue'] = ''; }
    if (!isset($post['post_start_date'])) { $post['post_start_date'] = ''; }
    if (!isset($post['post_expire_date'])) { $post['post_expire_date'] = ''; }
    if (!isset($post['post_promo'])) { $post['post_promo'] = ''; }
    $t50StatusDet = strtolower(trim((string)($post['property_status'] ?? '')));
    $t50IsRentDet = (strpos($t50StatusDet, 'rent') !== false || $t50StatusDet === 'for_rent' || $t50StatusDet === 'sold');
    if (!$t50IsRentDet && trim((string)$post['post_promo']) === '' && (int)($postCategory['data_id'] ?? ($post['data_id'] ?? 0)) === 12 && isset($post['property_price']) && is_numeric($post['property_price']) && (float)$post['property_price'] > 0) {
        $currSym = !empty($w['currency_symbol']) ? (string)$w['currency_symbol'] : '₹';
        $post['post_promo'] = $currSym . number_format((float)$post['property_price'], 2, '.', '');
    }
    if (!isset($post['post_job'])) { $post['post_job'] = ''; }
    if (!isset($post['post_price'])) { $post['post_price'] = '0'; }
    if (!isset($post['post_image'])) { $post['post_image'] = ''; }
    if (!isset($post['post_alt'])) { $post['post_alt'] = $post['post_title'] ?? ''; }
    if (!isset($post['post_url'])) { $post['post_url'] = ''; }
    if (!isset($post['post_tags'])) { $post['post_tags'] = ''; }
    if (!isset($post['post_link'])) { $post['post_link'] = $post['post_url']; }

    // Normalize media fields from additional_fields / database columns for Videos, Audio, Blog
    $siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
    $extraFields = !empty($post['additional_fields']) ? (is_string($post['additional_fields']) ? json_decode($post['additional_fields'], true) : $post['additional_fields']) : [];
    if (!is_array($extraFields)) { $extraFields = []; }

    // Normalize post_video (convert YouTube / Vimeo URLs to responsive iframe)
    if (empty($post['post_video'])) {
        $post['post_video'] = $extraFields['post_video'] ?? ($extraFields['video_url'] ?? '');
    }
    if (!empty($post['post_video']) && is_string($post['post_video'])) {
        $rawVid = trim($post['post_video']);
        if (!str_starts_with($rawVid, '<iframe')) {
            if (preg_match('#(?:https?:)?//(?:www\.)?(?:youtube\.com/(?:watch\?(?:.*?&)?v=|embed/)|youtu\.be/)([a-zA-Z0-9_-]+)#i', $rawVid, $yMatch)) {
                $ytId = $yMatch[1];
                $post['post_video'] = '<iframe class="embed-responsive-item" src="https://www.youtube.com/embed/' . htmlspecialchars($ytId) . '" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0; border-radius: 8px;"></iframe>';
            } elseif (preg_match('#(?:https?:)?//(?:www\.)?vimeo\.com/([0-9]+)#i', $rawVid, $vMatch)) {
                $vimId = $vMatch[1];
                $post['post_video'] = '<iframe class="embed-responsive-item" src="https://player.vimeo.com/video/' . htmlspecialchars($vimId) . '" frameborder="0" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0; border-radius: 8px;"></iframe>';
            }
        }
    }
    if (!isset($post['post_video_type'])) {
        $post['post_video_type'] = '';
    }

    // Normalize post_url / audio_url (for Audio/SoundCloud post type)
    if (empty($post['post_url'])) {
        $post['post_url'] = $extraFields['post_url'] ?? ($extraFields['audio_url'] ?? ($post['post_org_url'] ?? ''));
    }
    if (empty($post['post_link'])) {
        $post['post_link'] = $post['post_url'];
    }

    // Normalize post_image (for Blog / Articles)
    if (!empty($post['post_image']) && is_string($post['post_image'])) {
        $post['post_image'] = trim($post['post_image']);
        if (!preg_match('#^https?://#i', $post['post_image']) && !str_starts_with($post['post_image'], $siteBase . '/')) {
            $post['post_image'] = $siteBase . '/' . ltrim($post['post_image'], '/');
        }
    }
    if (!isset($post['property_price'])) { $post['property_price'] = $post['post_price']; }
    if (!isset($post['property_beds'])) { $post['property_beds'] = ''; }
    if (!isset($post['property_baths'])) { $post['property_baths'] = ''; }
    if (!isset($post['property_sqr_foot'])) { $post['property_sqr_foot'] = ''; }
    if (!isset($post['property_status'])) { $post['property_status'] = ''; }
    if (!isset($post['property_type'])) { $post['property_type'] = ''; }
    if (!isset($post['post_availability'])) { $post['post_availability'] = ''; }

    $p = $post;
    $group = $post;
    $group['group_name'] = $post['post_title'];
    $group['group_desc_clean'] = $post['post_content_clean'];
    $group['group_desc'] = $post['post_content_clean'];
    $group['group_id'] = $post['group_id'] ?? ($post['post_id'] ?? 0);
    $group['group_filename'] = $post['group_filename'] ?? ($post['post_filename'] ?? '');
    $group['data_id'] = (int)($postCategory['data_id'] ?? ($post['data_id'] ?? 0));

    // Apply Allow Live Links In The Post Body for all post types except Member Listing (data_id=1)
    $catDataId = (int)($postCategory['data_id'] ?? 0);
    if ($catDataId > 1) {
        $catSettings = function_exists('getSavedSettings') ? getSavedSettings($catDataId) : [];
        $allowPostLinks = ((string)($catSettings['allow_post_links'] ?? '1') === '1');
        if (!$allowPostLinks) {
            $post['post_content'] = preg_replace('/<a\b[^>]*>(.*?)<\/a>/is', '$1', (string)($post['post_content'] ?? ''));
            $post['post_content_clean'] = preg_replace('/<a\b[^>]*>(.*?)<\/a>/is', '$1', (string)($post['post_content_clean'] ?? ''));
            $group['group_desc'] = preg_replace('/<a\b[^>]*>(.*?)<\/a>/is', '$1', (string)($group['group_desc'] ?? ''));
            $group['group_desc_clean'] = preg_replace('/<a\b[^>]*>(.*?)<\/a>/is', '$1', (string)($group['group_desc_clean'] ?? ''));
            $p['post_content'] = $post['post_content'];
            $p['post_content_clean'] = $post['post_content_clean'];
        } else {
            if (function_exists('bd_format_live_links')) {
                $post['post_content'] = bd_format_live_links((string)($post['post_content'] ?? ''), true, $subscription);
                $post['post_content_clean'] = $post['post_content'];
                $group['group_desc'] = bd_format_live_links((string)($group['group_desc'] ?? ''), true, $subscription);
                $group['group_desc_clean'] = $group['group_desc'];
                $p['post_content'] = $post['post_content'];
                $p['post_content_clean'] = $post['post_content_clean'];
            }
        }
    }

    // Multi-item photo gallery
    $photogroup = [];
    $groupId = (int)($group['group_id'] ?? 0);
    if ($groupId > 0) {
        $pdo = function_exists('getDbConnection') ? getDbConnection() : null;
        if ($pdo) {
            try {
                $stPh = $pdo->prepare("SELECT * FROM users_portfolio WHERE group_id = ? ORDER BY photo_id ASC");
                $stPh->execute([$groupId]);
                $photogroup = $stPh->fetchAll(PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {}
        }
    }
    $total = count($photogroup);

    // Tags block
    $postTypeSlug = (string)($postCategory['data_filename'] ?? '');
    $tags = '';
    foreach (array_filter(array_map('trim', explode(',', (string)($post['post_tags'] ?? '')))) as $t) {
        $tags .= '<a role="button" tabindex="0" style="cursor:pointer" data-search-path="' . htmlspecialchars($postTypeSlug) . '" data-search-q="' . htmlspecialchars($t) . '" title="' . htmlspecialchars($t) . '">' . htmlspecialchars($t) . '</a> ';
    }

    $g = $p;
    $post_data = $post;
    $user_data = $user;
    $dc = $postCategory;
    $post_type = $postCategory;
    $w = !empty($w) ? $w : ($GLOBALS['w'] ?? []);
    if (empty($w['photo_folder'])) {
        $w['photo_folder'] = 'photos';
    }
    $Label = function_exists('bd_get_website_labels') ? bd_get_website_labels() : ($GLOBALS['label'] ?? ($GLOBALS['Label'] ?? []));
    $label = $Label;
    $siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';

    // Normalize PHP short open tags to standard php tags
    $normalizedTemplate = preg_replace('/<\?(?!php|=|xml)/i', '<?php ', $detailTemplate);

    // Normalize legacy PHP unquoted array keys (e.g. $group[post_promo] -> $group['post_promo']) for PHP 8+ compatibility
    $normalizedTemplate = preg_replace('/\$([a-zA-Z0-9_]+)\[([a-zA-Z_][a-zA-Z0-9_]*)\]/', '$$1[\'$2\']', $normalizedTemplate);

    ob_start();
    try {
        $evalResult = @eval('?>' . $normalizedTemplate);
        if ($evalResult === false) {
            ob_end_clean();
            return $detailTemplate;
        }
        $output = ob_get_clean();
    } catch (\Throwable $e) {
        ob_end_clean();
        error_log('Error rendering Post Detail Layout: ' . $e->getMessage());
        return '<!-- Detail render error: ' . htmlspecialchars($e->getMessage()) . ' -->';
    }

    // Process language tokens & widget shortcodes
    $langTokens = [
        '%%%start_date_membership_feature_details%%%' => 'Start Date: ',
        '%%%contact_member_label%%%' => ($label['contact_member_label'] ?? 'Contact Member'),
        '%%%more_details_membership_feature%%%' => ($label['more_details_membership_feature'] ?? 'More Details'),
        '%%%unpaid_membership_features%%%' => ($label['unpaid_membership_features'] ?? 'Free')
    ];
    $output = strtr($output, $langTokens);

    if (function_exists('bd_process_widgets')) {
        $output = bd_process_widgets($output, ['post' => $post, 'user' => $user, 'cat' => $postCategory]);
    }

    if (function_exists('replaceBdTokens')) {
        $output = replaceBdTokens($output, $user, $post, array_merge($dc, $w));
    }

    // Audio / SoundCloud: Inject responsive iframe into .soundcloud_frame for instant offline/local rendering
    if (!empty($post['post_url']) && stripos($post['post_url'], 'soundcloud') !== false) {
        $scEmbed = '<iframe width="100%" height="166" scrolling="no" frameborder="no" allow="autoplay" src="https://w.soundcloud.com/player/?url=' . urlencode($post['post_url']) . '&color=%23ff5500&auto_play=false&hide_related=false&show_comments=true&show_user=true&show_reposts=false&show_teaser=true" style="width: 100%; height: 166px; border: 0; border-radius: 8px;"></iframe>';
        $output = preg_replace('/<div class="soundcloud_frame">\s*<\/div>/i', '<div class="soundcloud_frame">' . $scEmbed . '</div>', $output);
    }

    // Multi-item RoyalSlider: Ensure each <a class="rsImg"> contains a visible high-res image
    if (strpos($output, 'rsImg') !== false) {
        $output = preg_replace_callback('/<a\b([^>]*class=[\'"][^\'"]*\brsImg\b[^\'"]*[\'"][^>]*)>(.*?)<\/a>/is', function($matches) use ($siteBase, $post) {
            $aAttrs = $matches[1];
            $inner = $matches[2];
            $postTitle = htmlspecialchars($post['post_title'] ?? $post['title'] ?? 'Post photo');

            // Extract bigimg or href URL
            $imgUrl = '';
            if (preg_match('/data-rsbigimg=[\'"]([^\'"]+)[\'"]/i', $aAttrs, $um)) {
                $imgUrl = $um[1];
            } elseif (preg_match('/href=[\'"]([^\'"]+)[\'"]/i', $aAttrs, $um)) {
                $imgUrl = $um[1];
            }

            // Normalize //main/... or //display/... or /photos/...
            if (str_starts_with($imgUrl, '//')) {
                $imgUrl = '/photos/' . ltrim(substr($imgUrl, 2), '/');
            }
            if ($imgUrl !== '' && !preg_match('#^https?://#i', $imgUrl) && !str_starts_with($imgUrl, $siteBase . '/')) {
                $imgUrl = $siteBase . '/' . ltrim($imgUrl, '/');
            }

            // If no visible main image tag is inside this <a>, inject one
            if (!preg_match('/<img\b[^>]*class=[\'"][^\'"]*\brsImg\b/i', $inner) && !preg_match('/<img\b[^>]*class=[\'"][^\'"]*\brsMainSlideImage\b/i', $inner)) {
                $displayTag = '<img fetchpriority="high" class="rsImg img-responsive center-block" src="' . htmlspecialchars($imgUrl) . '" alt="' . $postTitle . '" style="max-height: 550px; width: auto; margin: 0 auto; display: block; border-radius: 8px;">';
                $inner = $displayTag . $inner;
            }

            return '<a' . $aAttrs . '>' . $inner . '</a>';
        }, $output);
    }

    // Fallback for multi-item post types with 0 photos in portfolio (skip for Classifieds 6, Photo Albums 10, Products 11 & Properties 12 so empty gallery & default image are hidden)
    $skipEmptyGalleryFallback = in_array((int)($postCategory['data_id'] ?? ($post['data_id'] ?? 0)), [6, 10, 11, 12], true);
    if (!$skipEmptyGalleryFallback && in_array((int)($postCategory['data_type'] ?? 0), [4, 10, 28, 29], true)) {
        if (strpos($output, 'rsImg') === false && strpos($output, 'id="gallery-1"') === false && strpos($output, 'class="royalSlider"') === false) {
            $fallbackImg = !empty($post['post_image']) ? $post['post_image'] : ($siteBase . '/uploads/news-pictures/360_F_657370150_pdNeG5pjI976ZasVbKN9VqH1rfoykdYU.jpg');
            if (!preg_match('#^https?://#i', $fallbackImg) && !str_starts_with($fallbackImg, $siteBase . '/')) {
                $fallbackImg = $siteBase . '/' . ltrim($fallbackImg, '/');
            }
            $postTitle = htmlspecialchars($post['post_title'] ?? $post['title'] ?? 'Photo Gallery');
            $galleryPlaceholder = '
            <div id="gallery-1" class="royalSlider rsDefault text-center bmargin" style="width: 100%; min-height: 250px; background: rgba(0,0,0,0.03); border-radius: 8px; padding: 15px; margin-bottom: 25px;">
                <img fetchpriority="high" class="center-block img-responsive" src="' . htmlspecialchars($fallbackImg) . '" alt="' . $postTitle . '" style="max-height: 480px; margin: 0 auto; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08);">
            </div>';
            if (preg_match('/(<div class=[\'"][^\'"]*well\b)/i', $output)) {
                $output = preg_replace('/(<div class=[\'"][^\'"]*well\b)/i', $galleryPlaceholder . '$1', $output, 1);
            } else {
                $output = $galleryPlaceholder . $output;
            }
        }
    }

    // If RoyalSlider markup is present, inject RoyalSlider assets and script
    if (strpos($output, 'royalSlider') !== false || strpos($output, 'rsImg') !== false) {
        $rsAssets = '
<link href="' . $siteBase . '/member-posts/assets/cdn/www.optimizecdn.com/directory/cdn/assets/bootstrap/RoyalSlider/royalslider.min.css" rel="stylesheet">
<link href="' . $siteBase . '/member-posts/assets/cdn/www.optimizecdn.com/directory/cdn/assets/bootstrap/RoyalSlider/skins/default/rs-default.min.css" rel="stylesheet">
<script src="' . $siteBase . '/member-posts/assets/cdn/www.optimizecdn.com/directory/cdn/assets/bootstrap/RoyalSlider/jquery.royalslider.min.js"></script>
<script>
$(document).ready(function() {
    if (typeof $.fn.royalSlider === "function" && $("#gallery-1").length) {
        $("#gallery-1").royalSlider({
            fullscreen: { enabled: true, nativeFS: false },
            controlNavigation: "thumbnails",
            autoScaleSlider: true,
            autoScaleSliderWidth: 960,
            autoScaleSliderHeight: 600,
            globalCaption: true,
            loop: true,
            imageScaleMode: "fit-if-smaller",
            navigateByClick: true,
            numImagesToPreload: 2,
            arrowsNav: true,
            arrowsNavAutoHide: true
        });
    }
});
</script>';
        $output .= $rsAssets;
    }

    // Prefix relative asset paths with $siteBase so browser fetches properly on localhost
    $output = preg_replace('#(src|href|data-rsbigimg)=([\'"])/(photos|uploads|pictures|images)/#i', '$1=$2' . $siteBase . '/$3/', $output);

    return preg_replace('#href="/(india|united-states|pro)/#i', 'href="/CloneBD-Site-58413/$1/', $output);
}

// 6. Default Fallback Card Template - Matches Screenshot Exactly
function renderDefaultCard(array $m, int $index, array $dc = []): string {
    $pos = $index + 1;
    $subId = (int)($m['subscription_id'] ?? $m['level'] ?? 0);
    $sub = (!empty($m['subscription']) && is_array($m['subscription'])) ? $m['subscription'] : getSubscription($subId);
    $profileLink = !empty($m['filename']) ? bd_get_site_base_path() . '/' . ltrim($m['filename'], '/') : 'search_results.php';
    $connectLink = !empty($m['filename']) ? bd_get_site_base_path() . '/' . ltrim($m['filename'], '/') . '/contact.php' : 'search_results.php';
    $rawBadge = !empty($m['badge']) ? (string)$m['badge'] : trim((string)($sub['category_badge'] ?? ''));
    $badgeImg = '';
    if ($rawBadge !== '') {
        $basePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '';
        if (preg_match('#^https?://#i', $rawBadge)) {
            $badgeImg = $rawBadge;
        } else {
            $cleaned = '/' . ltrim($rawBadge, '/');
            $badgeImg = ($basePath !== '' && !str_starts_with($cleaned, $basePath . '/')) ? ($basePath . $cleaned) : $cleaned;
        }
    }
    $phone = $m['phone'] ?? '';
    $showPhone = ((string)($sub['show_phone'] ?? '1') !== '0');
    $receiveMessages = ((string)($sub['receive_messages'] ?? '0') === '0');
    $enableClickCall = ((string)($sub['enable_click_Call'] ?? '1') !== '0');
    $isMemberLoggedIn = !empty($_SESSION['member_logged_in']) && !empty($_SESSION['user_id']);
    $memberRestriction = trim((string)($sub['membership_restriction'] ?? '0'));
    $mRestrTokens = array_map('trim', explode(',', $memberRestriction));
    $rawPerms = trim((string)($sub['search_membership_permissions'] ?? 'visitor'));
    $permTokens = array_values(array_filter(array_map('strtolower', array_map('trim', explode(',', $rawPerms))), static fn($t) => $t !== ''));
    $isProfileProtected = in_array('1', $mRestrTokens, true) || in_array('profile_pages', $mRestrTokens, true);
    $isContactProtected = in_array('2', $mRestrTokens, true) || in_array('contact_page', $mRestrTokens, true);
    $protectActive = !$isMemberLoggedIn && (
        $isProfileProtected
        || $rawPerms === 'members_only'
        || (!empty($permTokens) && !in_array('visitor', $permTokens, true))
    );
    $isContactRestricted = $isContactProtected && !$isMemberLoggedIn;

    $hlPrefix = $subId > 0 ? ($subId . '_') : '_';
    $hlEnabled = ((string)($sub[$hlPrefix . 'member_results_highlight'] ?? $sub['_member_results_highlight'] ?? '0') === '1');

    ob_start();
    ?>
    <div class="row-fluid member_results level_<?= $subId ?> search_result clearfix search-result-card" data-position="<?= $pos ?>">
        <!-- Schema Microdata -->
        <div style="display:none;" itemscope itemtype="https://schema.org/LocalBusiness">
            <span itemprop="name"><?= htmlspecialchars($m['name'] ?? '') ?></span>
            <div itemprop="address" itemscope itemtype="https://schema.org/PostalAddress">
                <span itemprop="addressLocality"><?= htmlspecialchars($m['city'] ?? '') ?></span>
                <span itemprop="addressRegion"><?= htmlspecialchars($m['state'] ?? '') ?></span>
                <span itemprop="postalCode"><?= htmlspecialchars($m['zip_code'] ?? '') ?></span>
                <span itemprop="addressCountry"><?= htmlspecialchars($m['country'] ?? 'IN') ?></span>
            </div>
            <?php if (!empty($m['lat']) && !empty($m['lon'])): ?>
            <div itemprop="geo" itemscope itemtype="https://schema.org/GeoCoordinates">
                <meta itemprop="latitude" content="<?= htmlspecialchars($m['lat']) ?>">
                <meta itemprop="longitude" content="<?= htmlspecialchars($m['lon']) ?>">
            </div>
            <?php endif; ?>
            <link itemprop="mainEntityOfPage" href="<?= htmlspecialchars($profileLink) ?>#page">
        </div>
        
        <div class="grid_element" style="display:flex; align-items:flex-start; gap:20px; flex-wrap:wrap;">
            <!-- Left: Circle Profile Photo -->
            <div class="img_section" style="width:140px; min-width:140px; text-align:center;">
                <a title="<?= htmlspecialchars($m['name'] ?? '') ?> - Boutique &amp; Tailorl" href="<?= htmlspecialchars($profileLink) ?>" target="_blank">
                    <img class="search_result_image center-block" loading="auto" width="130" height="130" alt="<?= htmlspecialchars($m['name'] ?? '') ?>" src="<?= htmlspecialchars($m['image'] ?? '') ?>" style="width:130px; height:130px; border-radius:50% !important; object-fit:cover; display:block; margin:0 auto; box-shadow:0 4px 14px rgba(0,0,0,0.08);" />
                </a>
            </div>

            <!-- Center: Member Information in Red/Crimson theme -->
            <div class="mid_section" style="flex:1 1 350px;">
                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:4px;">
                    <div>
                        <a class="member-search-full-name notranslate" title="<?= htmlspecialchars($m['name'] ?? '') ?>" href="<?= htmlspecialchars($profileLink) ?>" target="_blank" style="font-size:22px; font-weight:700; color:#192a56; text-decoration:none;">
                            <?= htmlspecialchars($m['name'] ?? '') ?>
                        </a>
                        <?php if (!empty($m['company'])): ?>
                        <span class="member-search-company notranslate" style="font-size:14px; color:#64748b; font-weight:500; margin-left:10px;">
                            <?= htmlspecialchars($m['company']) ?>
                        </span>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="btn btn-default btn-xs favorite fa fa-heart" aria-label="SAVE" style="border-radius:14px; background:#f1f5f9; border:1px solid #e2e8f0; color:#475569; font-weight:600; padding:4px 12px; font-size:11px;">
                        <span>SAVE</span>
                    </button>
                </div>

                <!-- Verified Pill Badge -->
                <?php if (!empty($m['verified'])): ?>
                <div style="margin:6px 0 10px 0;">
                    <span class="verified-pill" style="background:#581c2e; color:#ffffff; border-radius:20px; padding:2px 10px; font-size:11px; font-weight:600; display:inline-flex; align-items:center; gap:4px;">
                        <i class="bi bi-check-circle-fill" style="font-size:11px;"></i> Verified
                    </span>
                </div>
                <?php endif; ?>

                <!-- Metadata Rows in Red/Maroon as in BD Screenshots -->
                <?php if (!empty($m['position'])): ?>
                <p class="small nomargin member_position_in_results" style="margin:0 0 4px 0; font-size:13px; color:#b71c1c; line-height:1.4;">
                    <b style="color:#b71c1c; font-weight:700;">Position:</b> <?= htmlspecialchars($m['position']) ?>
                </p>
                <?php endif; ?>

                <?php if (!empty($m['category'])): ?>
                <p class="small nomargin top_category_in_results" style="margin:0 0 4px 0; font-size:13px; color:#b71c1c; line-height:1.4;">
                    <b style="color:#b71c1c; font-weight:700;">Category:</b> <?= htmlspecialchars($m['category']) ?>
                </p>
                <?php endif; ?>

                <?php if (!empty($m['specialties'])): ?>
                <p class="small nomargin member_specialties_in_results sub_category_in_results" style="margin:0 0 4px 0; font-size:13px; color:#b71c1c; line-height:1.4;">
                    <b style="color:#b71c1c; font-weight:700;">Specialties:</b> <?= htmlspecialchars($m['specialties']) ?>
                </p>
                <?php endif; ?>

                <?php if (!empty($m['description'])): ?>
                <p class="small nomargin member-search-description" style="margin:6px 0 8px 0; font-size:13px; color:#b71c1c; line-height:1.5;">
                    <?= htmlspecialchars($m['description']) ?>
                </p>
                <?php endif; ?>

                <?php if (!empty($m['location'])): ?>
                <p class="small nomargin member-search-location" style="margin:0; font-size:13px; color:#b71c1c;">
                    <i class="fa fa-map-marker" style="color:#c0392b; margin-right:4px;"></i>
                    <?= htmlspecialchars($m['location']) ?>
                </p>
                <?php endif; ?>
            </div>

            <!-- Right: Action Box with Membership Plan Badge -->
            <div class="info_section" style="width:220px; min-width:220px; background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; padding:16px 14px; text-align:center; box-shadow:0 2px 8px rgba(0,0,0,0.03);">
                <?php if ($badgeImg !== ''): ?>
                <a title="<?= htmlspecialchars($m['name'] ?? '') ?>" href="<?= htmlspecialchars($profileLink) ?>" target="_blank">
                    <img src="<?= htmlspecialchars($badgeImg) ?>" alt="Membership Badge" class="superior-badge-img img-responsive center-block" style="max-height:85px; width:auto; margin:0 auto 14px auto; display:block;" onerror="this.style.display='none'">
                </a>
                <div class="clearfix bpad"></div>
                <?php endif; ?>
                <a title="View Listing - <?= htmlspecialchars($m['name'] ?? '') ?>" class="btn btn-sm btn-block bold search_view_listing_button" href="<?= htmlspecialchars($profileLink) ?>" target="_blank" style="background:#192a56; color:#ffffff; font-weight:700; font-size:13px; padding:8px 12px; border-radius:6px; text-decoration:none; margin-bottom:8px; border:none; display:block;">View Listing</a>
                <?php if ($receiveMessages): ?>
                    <?php if ($isContactRestricted): ?>
                    <a title="Send Message (Members Only) - <?= htmlspecialchars($m['name'] ?? '') ?>" class="btn btn-sm btn-block bold search_contact_now_button" href="<?= htmlspecialchars($connectLink) ?>" target="_blank" style="background:#475569; color:#ffffff; font-weight:700; font-size:13px; padding:8px 12px; border-radius:6px; text-decoration:none; margin-bottom:8px; border:none; display:block;">
                        <i class="fa fa-lock" style="margin-right:5px;"></i> Send Message (Members Only)
                    </a>
                    <?php else: ?>
                    <a title="Send Message - <?= htmlspecialchars($m['name'] ?? '') ?>" class="btn btn-sm btn-block bold search_contact_now_button" href="<?= htmlspecialchars($connectLink) ?>" target="_blank" style="background:#c0392b; color:#ffffff; font-weight:700; font-size:13px; padding:8px 12px; border-radius:6px; text-decoration:none; margin-bottom:8px; border:none; display:block;">Send Message</a>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($protectActive && $showPhone && !empty($phone)): ?>
                <button type="button" onclick="window.location.href='login.php'" class="btn btn-sm btn-block bold click-to-call-button" style="background:#ffffff; border:1px solid #cbd5e1; color:#64748b; font-weight:700; font-size:12px; padding:7px 10px; border-radius:6px; display:block;">
                    <i class="fa fa-lock" style="margin-right:4px;"></i> Members Only Phone
                </button>
                <?php elseif (!$protectActive): ?>
                    <?php if ($showPhone && $enableClickCall && !empty($phone)): ?>
                    <div>
                        <button type="button" onclick="clickToCall(this)" data-token="<?= $m['id'] ?? '' ?>" class="btn btn-sm btn-block bold click-to-call-button" style="background:#ffffff; border:1px solid #c0392b; color:#c0392b; font-weight:700; font-size:12px; padding:7px 10px; border-radius:6px; display:block;">
                            <i class="fa fa-phone" style="margin-right:4px;"></i> See Phone Number
                        </button>
                        <div class="hide myphoneHide" style="display:none; margin-top:6px;">
                            <a href="tel:<?= htmlspecialchars($phone) ?>" style="color:#c0392b; font-weight:700; text-decoration:underline;">Call: <u><?= htmlspecialchars($phone) ?></u></a>
                        </div>
                    </div>
                    <?php elseif ($showPhone && !empty($phone)): ?>
                    <div style="margin-top:6px;">
                        <a href="tel:<?= htmlspecialchars($phone) ?>" class="btn btn-sm btn-block bold" style="background:#ffffff; border:1px solid #c0392b; color:#c0392b; font-weight:700; font-size:12px; padding:7px 10px; border-radius:6px; display:block;"><i class="fa fa-phone" style="margin-right:4px;"></i> <?= htmlspecialchars($phone) ?></a>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Fetch Categories for Search Sidebar
 * Strictly fetches top-level from list_professions and ONLY sub-categories (master_id = 0) from list_services
 */
function bd_get_search_categories(): array {
    $db = getDbConnection();
    $top = [];
    $sub = [];
    if ($db) {
        try {
            // 1. Top-Level Categories from list_professions joined with users_data
            $stmtTop = $db->query("
                SELECT p.profession_id as id, p.name, p.filename as slug,
                       COUNT(DISTINCT CASE WHEN u.active IN ('1','2') THEN u.user_id END) as members
                FROM `list_professions` p
                LEFT JOIN `users_data` u ON u.profession_id = p.profession_id
                GROUP BY p.profession_id
                ORDER BY p.sort_order ASC, p.name ASC
            ");
            $top = $stmtTop ? $stmtTop->fetchAll(PDO::FETCH_ASSOC) : [];

            // 2. Sub-Categories ONLY (strictly master_id = 0, never sub-sub categories) from list_services
            // joined with rel_services and users_data
            $stmtSub = $db->query("
                SELECT s.service_id as id, s.profession_id, s.master_id, s.name, s.filename as slug,
                       COUNT(DISTINCT CASE WHEN u.active IN ('1','2') THEN r.user_id END) as members
                FROM `list_services` s
                LEFT JOIN `rel_services` r ON r.service_id = s.service_id
                LEFT JOIN `users_data` u ON u.user_id = r.user_id
                WHERE (s.master_id = 0 OR s.master_id IS NULL OR s.master_id = '')
                GROUP BY s.service_id
                ORDER BY s.sort_order ASC, s.name ASC
            ");
            $sub = $stmtSub ? $stmtSub->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (\Throwable $e) {
            error_log("bd_get_search_categories query error: " . $e->getMessage());
        }
    }
    return ['top' => $top, 'sub' => $sub];
}

/**
 * Return widget list for a given sidebar name
 */
function bd_get_sidebar_widgets(string $sidebarName): array {
    // Task 11: Dynamically load Member Search Result sidebar from sidebars + data_widgets_rel
    if (strcasecmp(trim($sidebarName), 'Member Search Result') === 0 && function_exists('getDbConnection')) {
        $pdo = getDbConnection();
        if ($pdo) {
            try {
                // In BD sidebars table, active = 0 denotes Enabled, active = 1 denotes Disabled
                $stSb = $pdo->prepare("SELECT sidebar_id FROM sidebars WHERE LOWER(TRIM(name)) = LOWER(TRIM(?)) AND active = 0 LIMIT 1");
                $stSb->execute(['Member Search Result']);
                $sbId = (int)($stSb->fetchColumn() ?: 0);
                if ($sbId > 0) {
                    $stRel = $pdo->prepare("SELECT widget_id FROM data_widgets_rel WHERE sidebar_id = ? AND active = 1 ORDER BY display_order ASC, rel_id ASC");
                    $stRel->execute([$sbId]);
                    $rows = $stRel->fetchAll(PDO::FETCH_COLUMN) ?: [];
                    $rows = array_values(array_filter(array_map('trim', $rows), static fn($v) => $v !== ''));
                    if (!empty($rows)) {
                        return $rows;
                    }
                }
            } catch (\Throwable $e) {
                error_log('bd_get_sidebar_widgets dynamic lookup error: ' . $e->getMessage());
            }
        }
    }

    return [
        'Bootstrap Theme - Module - Member Search Results Filters',
        'Newsletter Signup Widget',
        'Bootstrap Theme - Module - Join Free or Paid'
    ];
}

/**
 * Render an individual sidebar widget
 */
/**
 * Task 9 Localhost Persistence Helper for quote-request-form widget.
 * Reuses handleFormSubmissionContactUs() so inquiries save locally and sync via localhost BD_API_KEY.
 */
if (!function_exists('bd_task9_save_local_quote_inquiry')) {
    function bd_task9_save_local_quote_inquiry(array $extracted, string $defaultSuccessMsg = ''): array {
        if (!function_exists('handleFormSubmissionContactUs') && file_exists(__DIR__ . '/api-contact-form.php')) {
            require_once __DIR__ . '/api-contact-form.php';
        }
        $pdo = function_exists('getDbConnection') ? getDbConnection() : null;
        if (!$pdo || !function_exists('handleFormSubmissionContactUs')) {
            return ['status' => 'error', 'message' => 'Local inquiry saving service unavailable.'];
        }
        $config = [
            'form_name' => 'custom_quote_request',
            'form_success_message' => $defaultSuccessMsg ?: 'Thank you! Your quote request has been submitted successfully. We will get back to you shortly.',
        ];
        return handleFormSubmissionContactUs($extracted, [], $config, [], $pdo);
    }
}

function bd_render_widget(string $widgetId, array $context = [], string $customData = ''): string {
    $widgetId = trim($widgetId);
    if ($widgetId === '') {
        return '';
    }

    $categoryQuery = $context['categoryQuery'] ?? '';
    $subCategoryQuery = $context['subCategoryQuery'] ?? '';
    $locationQuery = $context['locationQuery'] ?? '';

    // Grid View Toggle (view switchers are natively embedded in search results templates)
    if ($widgetId === 'Bootstrap Theme - Grid View Toggle' || stripos($widgetId, 'Grid View Toggle') !== false) {
        return '';
    }

    // Start DateTime Picker Widget (Website Blog Article data_id=14)
    if (strcasecmp($widgetId, 'Bootstrap Theme - Start DateTime Picker') === 0) {
        $istTz = new \DateTimeZone('Asia/Kolkata');
        $postArr = is_array($context['post'] ?? null) ? $context['post'] : [];
        $extraArr = is_array($context['additional_fields'] ?? null) ? $context['additional_fields'] : [];
        $isReq = !empty($context['is_required']);
        $rawLabel = trim((string)($context['label'] ?? 'Publish Date'));
        if ($rawLabel === '' || stripos($rawLabel, '[widget=') !== false) {
            $rawLabel = 'Publish Date';
        }

        $rawStartDate = trim((string)($postArr['post_start_date'] ?? ''));
        $rawStartTime = trim((string)($extraArr['post_start_time'] ?? ''));

        $dtObj = null;
        if ($rawStartDate !== '' && $rawStartDate !== '0000-00-00' && $rawStartDate !== '00000000') {
            $digits = preg_replace('/[^0-9]/', '', $rawStartDate);
            if (strlen($digits) >= 8) {
                $y = substr($digits, 0, 4);
                $m = substr($digits, 4, 2);
                $d = substr($digits, 6, 2);
                $timeStr = ($rawStartTime !== '' && preg_match('/^\d{1,2}:\d{2}/', $rawStartTime))
                    ? substr($rawStartTime, 0, 5)
                    : ((strlen($digits) >= 12) ? (substr($digits, 8, 2) . ':' . substr($digits, 10, 2)) : '00:00');
                $dtObj = \DateTime::createFromFormat('Y-m-d H:i', "{$y}-{$m}-{$d} {$timeStr}", $istTz) ?: null;
            }
            if (!$dtObj) {
                try {
                    $dtObj = new \DateTime($rawStartDate, $istTz);
                    if ($rawStartTime !== '' && preg_match('/^(\d{1,2}):(\d{2})/', $rawStartTime, $tm)) {
                        $dtObj->setTime((int)$tm[1], (int)$tm[2], 0);
                    }
                } catch (\Throwable $e) {
                    $dtObj = null;
                }
            }
        }
        if (!$dtObj) {
            $dtObj = new \DateTime('now', $istTz);
        }
        $displayVal = $dtObj->format('d/m/Y h:i A');

        ob_start();
        ?>
        <div class="form-group-custom bd-start-dtp-group">
            <label id="startdatetimepickerLabel" class="form-label-custom control-label" for="startdatetimepicker">
                <?= $isReq ? '<span style="color:#d9534f; margin-right:3px;">*</span>' : '' ?><?= htmlspecialchars($rawLabel, ENT_QUOTES, 'UTF-8') ?>
            </label>
            <div class="bd-start-dtp-wrap" style="position: relative;">
                <input
                    autocomplete="off"
                    type="text"
                    name="post_start_date"
                    id="startdatetimepicker"
                    class="form-control form-control-custom half-width"
                    value="<?= htmlspecialchars($displayVal, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="DD/MM/YYYY hh:mm AM/PM"
                    <?= $isReq ? 'required' : '' ?>>
                <div id="bdStartDtpPopup" class="bd-start-dtp-popup" style="display:none; position:absolute; top:calc(100% + 6px); left:0; z-index:1050; background:#fff; border:1px solid #cbd5e1; border-radius:6px; box-shadow:0 10px 25px rgba(15,23,42,0.14); padding:12px; width:290px; font-family:inherit;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                        <button type="button" id="bdDtpPrev" style="border:1px solid #e2e8f0; background:#f8fafc; border-radius:4px; width:28px; height:28px; cursor:pointer;">&lsaquo;</button>
                        <strong id="bdDtpMonthLabel" style="font-size:13px; color:#0f172a;"></strong>
                        <button type="button" id="bdDtpNext" style="border:1px solid #e2e8f0; background:#f8fafc; border-radius:4px; width:28px; height:28px; cursor:pointer;">&rsaquo;</button>
                    </div>
                    <div style="display:grid; grid-template-columns:repeat(7,1fr); text-align:center; font-size:11px; font-weight:700; color:#64748b; margin-bottom:4px;">
                        <span>Su</span><span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span>
                    </div>
                    <div id="bdDtpDays" style="display:grid; grid-template-columns:repeat(7,1fr); gap:2px; margin-bottom:10px;"></div>
                    <div style="border-top:1px solid #e2e8f0; padding-top:10px; display:flex; align-items:center; justify-content:space-between; gap:6px;">
                        <select id="bdDtpHour" style="border:1px solid #cbd5e1; border-radius:4px; padding:4px 6px; font-size:12px;">
                            <?php for ($h = 1; $h <= 12; $h++): $hs = str_pad((string)$h, 2, '0', STR_PAD_LEFT); ?>
                                <option value="<?= $hs ?>"><?= $hs ?></option>
                            <?php endfor; ?>
                        </select>
                        <span style="font-weight:700;">:</span>
                        <select id="bdDtpMin" style="border:1px solid #cbd5e1; border-radius:4px; padding:4px 6px; font-size:12px;">
                            <?php for ($m = 0; $m < 60; $m++): $ms = str_pad((string)$m, 2, '0', STR_PAD_LEFT); ?>
                                <option value="<?= $ms ?>"><?= $ms ?></option>
                            <?php endfor; ?>
                        </select>
                        <select id="bdDtpAmPm" style="border:1px solid #cbd5e1; border-radius:4px; padding:4px 6px; font-size:12px;">
                            <option value="AM">AM</option>
                            <option value="PM">PM</option>
                        </select>
                        <button type="button" id="bdDtpApply" style="background:#1d4ed8; color:#fff; border:none; border-radius:4px; padding:5px 10px; font-size:12px; font-weight:600; cursor:pointer;">Done</button>
                    </div>
                </div>
            </div>
            <div class="field-helper-text">Click to view calendar - Timezone: India Standard Time (IST)</div>
        </div>
        <script>
        (function() {
            if (window.__bdStartDtpInit) return;
            window.__bdStartDtpInit = true;
            function initStartDtp() {
                var inp = document.getElementById('startdatetimepicker');
                var popup = document.getElementById('bdStartDtpPopup');
                if (!inp || !popup || inp.dataset.bdDtpBound === '1') return;
                inp.dataset.bdDtpBound = '1';

                var monthLbl = document.getElementById('bdDtpMonthLabel');
                var daysEl = document.getElementById('bdDtpDays');
                var hrSel = document.getElementById('bdDtpHour');
                var minSel = document.getElementById('bdDtpMin');
                var ampmSel = document.getElementById('bdDtpAmPm');
                var prevBtn = document.getElementById('bdDtpPrev');
                var nextBtn = document.getElementById('bdDtpNext');
                var doneBtn = document.getElementById('bdDtpApply');
                var months = ['January','February','March','April','May','June','July','August','September','October','November','December'];

                function pad2(n) { return (n < 10 ? '0' : '') + n; }
                function parseVal(str) {
                    var m = String(str || '').trim().match(/^(\d{2})\/(\d{2})\/(\d{4})\s+(\d{1,2}):(\d{2})\s*(AM|PM)$/i);
                    if (m) {
                        return {
                            day: parseInt(m[1], 10),
                            month: parseInt(m[2], 10) - 1,
                            year: parseInt(m[3], 10),
                            hour: pad2(parseInt(m[4], 10)),
                            min: pad2(parseInt(m[5], 10)),
                            ampm: m[6].toUpperCase()
                        };
                    }
                    var now = new Date();
                    var h24 = now.getHours();
                    return {
                        day: now.getDate(),
                        month: now.getMonth(),
                        year: now.getFullYear(),
                        hour: pad2(h24 % 12 || 12),
                        min: pad2(now.getMinutes()),
                        ampm: h24 >= 12 ? 'PM' : 'AM'
                    };
                }

                var state = parseVal(inp.value);
                var viewYear = state.year;
                var viewMonth = state.month;

                function syncInput() {
                    inp.value = pad2(state.day) + '/' + pad2(state.month + 1) + '/' + state.year + ' ' + state.hour + ':' + state.min + ' ' + state.ampm;
                    inp.dispatchEvent(new Event('change', { bubbles: true }));
                }

                function renderCal() {
                    monthLbl.textContent = months[viewMonth] + ' ' + viewYear;
                    hrSel.value = state.hour;
                    minSel.value = state.min;
                    ampmSel.value = state.ampm;
                    daysEl.innerHTML = '';

                    var firstDow = new Date(viewYear, viewMonth, 1).getDay();
                    var daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
                    for (var i = 0; i < firstDow; i++) {
                        daysEl.appendChild(document.createElement('span'));
                    }
                    for (var d = 1; d <= daysInMonth; d++) {
                        (function(dayNum) {
                            var btn = document.createElement('button');
                            btn.type = 'button';
                            btn.textContent = String(dayNum);
                            var isSel = (dayNum === state.day && viewMonth === state.month && viewYear === state.year);
                            btn.style.cssText = 'border:none;border-radius:4px;padding:5px 0;font-size:12px;cursor:pointer;' +
                                (isSel ? 'background:#1d4ed8;color:#fff;font-weight:700;' : 'background:#fff;color:#334155;');
                            btn.addEventListener('click', function(e) {
                                e.stopPropagation();
                                state.day = dayNum;
                                state.month = viewMonth;
                                state.year = viewYear;
                                syncInput();
                                renderCal();
                            });
                            daysEl.appendChild(btn);
                        })(d);
                    }
                }

                inp.addEventListener('click', function(e) {
                    e.stopPropagation();
                    state = parseVal(inp.value);
                    viewYear = state.year;
                    viewMonth = state.month;
                    renderCal();
                    popup.style.display = 'block';
                });
                inp.addEventListener('focus', function() {
                    state = parseVal(inp.value);
                    viewYear = state.year;
                    viewMonth = state.month;
                    renderCal();
                    popup.style.display = 'block';
                });
                popup.addEventListener('click', function(e) { e.stopPropagation(); });
                prevBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    viewMonth--;
                    if (viewMonth < 0) { viewMonth = 11; viewYear--; }
                    renderCal();
                });
                nextBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    viewMonth++;
                    if (viewMonth > 11) { viewMonth = 0; viewYear++; }
                    renderCal();
                });
                hrSel.addEventListener('change', function() { state.hour = hrSel.value; syncInput(); });
                minSel.addEventListener('change', function() { state.min = minSel.value; syncInput(); });
                ampmSel.addEventListener('change', function() { state.ampm = ampmSel.value; syncInput(); });
                doneBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    syncInput();
                    popup.style.display = 'none';
                });
                document.addEventListener('click', function(e) {
                    if (!popup.contains(e.target) && e.target !== inp) {
                        popup.style.display = 'none';
                    }
                });
                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape') popup.style.display = 'none';
                });
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initStartDtp);
            } else {
                initStartDtp();
            }
        })();
        </script>
        <?php
        return ob_get_clean();
    }

    // Event Visitor Ticket Booking Widget (Task 42 - Event Detail Page only)
    if ($widgetId === 'event-ticket-booking') {
        $postArr = $GLOBALS['current_post'] ?? ($context['post'] ?? []);
        $dcArr   = $GLOBALS['data_category'] ?? ($context['cat'] ?? []);
        $postId  = (int)($postArr['post_id'] ?? 0);
        $dataId  = (int)($postArr['data_id'] ?? ($dcArr['data_id'] ?? 0));
        if ($postId <= 0 || $dataId !== 8) {
            return '';
        }

        if (file_exists(__DIR__ . '/event-ticket-booking-api.php')) {
            require_once __DIR__ . '/event-ticket-booking-api.php';
        }

        $ticketName  = trim((string)($postArr['ticket_name'] ?? ''));
        $ticketPrice = (isset($postArr['ticket_price']) && is_numeric($postArr['ticket_price'])) ? max(0.0, round((float)$postArr['ticket_price'], 2)) : 0.0;
        $rawQty      = trim((string)($postArr['ticket_quantity'] ?? ''));
        $ticketQty   = ($rawQty !== '' && is_numeric($rawQty)) ? max(0, (int)$rawQty) : 0;
        $soldCount   = (isset($postArr['sold_count']) && is_numeric($postArr['sold_count'])) ? max(0, (int)$postArr['sold_count']) : 0;
        $pendingCnt  = (isset($postArr['pending_count']) && is_numeric($postArr['pending_count'])) ? max(0, (int)$postArr['pending_count']) : 0;
        $postExpire  = trim((string)($postArr['post_expire_date'] ?? ''));
        $postStart   = trim((string)($postArr['post_start_date'] ?? ''));
        $endTime     = trim((string)($postArr['end_time'] ?? ''));
        $allDay      = trim((string)($postArr['event_all_day'] ?? '0'));
        $eventTz     = trim((string)($postArr['event_timezone'] ?? ($postArr['timezone'] ?? '')));
        $liveDateRef = trim((string)($postArr['post_live_date'] ?? ''));

        $pdo = function_exists('getDbConnection') ? getDbConnection() : null;
        if ($pdo) {
            try {
                $stM = $pdo->prepare("SELECT `key`, `value` FROM `users_meta` WHERE `database` = 'data_posts' AND `database_id` = ? AND `key` IN ('ticket_name','ticket_price','ticket_quantity','sold_count','pending_count','end_time','event_all_day','post_expire_date','event_timezone','timezone')");
                $stM->execute([$postId]);
                foreach ($stM->fetchAll(PDO::FETCH_ASSOC) as $mr) {
                    $mk = (string)($mr['key'] ?? '');
                    $mv = trim((string)($mr['value'] ?? ''));
                    if ($mk === 'ticket_name' && $mv !== '') {
                        $ticketName = $mv;
                    } elseif ($mk === 'ticket_price' && $mv !== '' && is_numeric($mv)) {
                        $ticketPrice = max(0.0, round((float)$mv, 2));
                    } elseif ($mk === 'ticket_quantity' && $mv !== '') {
                        $rawQty = $mv;
                        if (is_numeric($mv)) {
                            $ticketQty = max(0, (int)$mv);
                        }
                    } elseif ($mk === 'sold_count' && is_numeric($mv)) {
                        $soldCount = max(0, (int)$mv);
                    } elseif ($mk === 'pending_count' && is_numeric($mv)) {
                        $pendingCnt = max(0, (int)$mv);
                    } elseif ($mk === 'end_time' && $mv !== '') {
                        $endTime = $mv;
                    } elseif ($mk === 'event_all_day' && $mv !== '') {
                        $allDay = $mv;
                    } elseif ($mk === 'post_expire_date' && $mv !== '' && $postExpire === '') {
                        $postExpire = $mv;
                    } elseif (($mk === 'event_timezone' || $mk === 'timezone') && $mv !== '' && $eventTz === '') {
                        $eventTz = $mv;
                    }
                }
            } catch (\Throwable $e) {}

            // Sync latest authoritative inventory & event timing from Main BD (read-only lookup, never exposes keys)
            if (function_exists('etbResolveBdPostByLocalId')) {
                try {
                    $resolved = etbResolveBdPostByLocalId($pdo, $postId);
                    $bdPost = $resolved['bd'] ?? null;
                    if (is_array($bdPost) && !empty($bdPost['post_id'])) {
                        if (isset($bdPost['ticket_name']) && trim((string)$bdPost['ticket_name']) !== '') {
                            $ticketName = trim((string)$bdPost['ticket_name']);
                        }
                        if (isset($bdPost['ticket_price']) && is_numeric($bdPost['ticket_price'])) {
                            $ticketPrice = max(0.0, round((float)$bdPost['ticket_price'], 2));
                        }
                        if (isset($bdPost['ticket_quantity']) && trim((string)$bdPost['ticket_quantity']) !== '' && is_numeric($bdPost['ticket_quantity'])) {
                            $rawQty = trim((string)$bdPost['ticket_quantity']);
                            $ticketQty = max(0, (int)$bdPost['ticket_quantity']);
                        }
                        if (isset($bdPost['sold_count']) && is_numeric($bdPost['sold_count'])) {
                            $soldCount = max(0, (int)$bdPost['sold_count']);
                            if (function_exists('etbLocalUpsertMeta')) {
                                etbLocalUpsertMeta($pdo, $postId, 'sold_count', (string)$soldCount);
                            }
                        }
                        if (isset($bdPost['pending_count']) && is_numeric($bdPost['pending_count'])) {
                            $pendingCnt = max(0, (int)$bdPost['pending_count']);
                            if (function_exists('etbLocalUpsertMeta')) {
                                etbLocalUpsertMeta($pdo, $postId, 'pending_count', (string)$pendingCnt);
                            }
                        }
                        if (isset($bdPost['post_expire_date']) && trim((string)$bdPost['post_expire_date']) !== '') {
                            $postExpire = trim((string)$bdPost['post_expire_date']);
                        }
                        if (isset($bdPost['post_start_date']) && trim((string)$bdPost['post_start_date']) !== '') {
                            $postStart = trim((string)$bdPost['post_start_date']);
                        }
                        if (isset($bdPost['end_time']) && trim((string)$bdPost['end_time']) !== '') {
                            $endTime = trim((string)$bdPost['end_time']);
                        }
                        if (isset($bdPost['event_all_day'])) {
                            $allDay = trim((string)$bdPost['event_all_day']);
                        }
                        if (!empty($bdPost['event_timezone'])) {
                            $eventTz = trim((string)$bdPost['event_timezone']);
                        } elseif (!empty($bdPost['timezone'])) {
                            $eventTz = trim((string)$bdPost['timezone']);
                        }
                        if (!empty($bdPost['post_live_date'])) {
                            $liveDateRef = trim((string)$bdPost['post_live_date']);
                        }
                    }
                } catch (\Throwable $e) {}
            }
        }

        // Determine whether the event has ended in its saved timezone (Event Ended takes priority over Sold Out)
        $isEventEnded = false;
        $rawEndDate = ($postExpire !== '') ? $postExpire : $postStart;
        if ($rawEndDate !== '') {
            $endDigits = preg_replace('/[^0-9]/', '', $rawEndDate);
            if (strlen($endDigits) >= 8) {
                $endYmd = substr($endDigits, 0, 4) . '-' . substr($endDigits, 4, 2) . '-' . substr($endDigits, 6, 2);
                $evTz = null;
                if ($eventTz !== '') {
                    try {
                        $evTz = new \DateTimeZone($eventTz);
                    } catch (\Throwable $e) {
                        $evTz = null;
                    }
                }
                if (!$evTz && $liveDateRef !== '') {
                    try {
                        $refDt = new \DateTime($liveDateRef);
                        $evTz = $refDt->getTimezone();
                    } catch (\Throwable $e) {
                        $evTz = null;
                    }
                }
                if (!$evTz) {
                    try {
                        $evTz = new \DateTimeZone(date_default_timezone_get() ?: 'UTC');
                    } catch (\Throwable $e) {
                        $evTz = new \DateTimeZone('UTC');
                    }
                }

                $endDt = false;
                if ($allDay === '1' || $endTime === '') {
                    if ($allDay !== '1' && strlen($endDigits) >= 14) {
                        $timePart = substr($endDigits, 8, 2) . ':' . substr($endDigits, 10, 2) . ':' . substr($endDigits, 12, 2);
                        $endDt = \DateTime::createFromFormat('Y-m-d H:i:s', $endYmd . ' ' . $timePart, $evTz);
                    }
                    if (!$endDt) {
                        $endDt = \DateTime::createFromFormat('Y-m-d H:i:s', $endYmd . ' 23:59:59', $evTz);
                    }
                } else {
                    foreach (['Y-m-d g:i A', 'Y-m-d g:i:s A', 'Y-m-d h:i A', 'Y-m-d H:i', 'Y-m-d H:i:s'] as $fmt) {
                        $tryDt = \DateTime::createFromFormat($fmt, $endYmd . ' ' . $endTime, $evTz);
                        if ($tryDt instanceof \DateTime) {
                            $endDt = $tryDt;
                            break;
                        }
                    }
                    if (!$endDt) {
                        try {
                            $endDt = new \DateTime($endYmd . ' ' . $endTime, $evTz);
                        } catch (\Throwable $e) {
                            $endDt = \DateTime::createFromFormat('Y-m-d H:i:s', $endYmd . ' 23:59:59', $evTz);
                        }
                    }
                }

                if ($endDt instanceof \DateTime) {
                    $nowDt = new \DateTime('now', $evTz);
                    $isEventEnded = ($nowDt >= $endDt);
                }
            }
        }

        $hasTicket = ($ticketName !== '' || $rawQty !== '');
        $available = max(0, $ticketQty - $soldCount - $pendingCnt);
        $isFree    = ($ticketPrice <= 0);
        $isSoldOut = (!$isEventEnded && (!$hasTicket || $available <= 0));
        $dispName  = $ticketName !== '' ? $ticketName : 'General Admission';
        $currSym   = function_exists('bd_get_currency_symbol') ? bd_get_currency_symbol($pdo) : '$';
        $priceLbl  = $isFree ? 'Free' : ($currSym . number_format($ticketPrice, 2));
        $maxQty    = $isFree ? 1 : max(1, min($available, 20));
        $basePath  = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
        $apiUrl    = rtrim($basePath, '/') . '/event-ticket-booking-api.php';

        // Ensure $_ENV['form_name'] is available for widgets that call getForm('', $_ENV['form_name'], $w)
        if (empty($_ENV['form_name']) && !empty($context['form_name'])) {
            $_ENV['form_name'] = (string)$context['form_name'];
        }
        ob_start();
        ?>
<style>
#event-ticket-booking-card {
    margin: 20px 0;
    border: 1px solid #d9e2ec;
    border-radius: 6px;
    background: #ffffff;
    box-shadow: 0 2px 8px rgba(39, 60, 117, 0.08);
    overflow: hidden;
}
#event-ticket-booking-card .etb-header {
    background: #273c75;
    color: #ffffff;
    padding: 14px 18px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
#event-ticket-booking-card .etb-title {
    margin: 0;
    font-size: 17px;
    font-weight: 700;
    color: #ffffff;
}
#event-ticket-booking-card .etb-price-pill {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 700;
    background: <?php echo $isFree ? '#16a34a' : '#f59e0b'; ?>;
    color: #ffffff;
}
#event-ticket-booking-card .etb-body {
    padding: 18px;
}
#event-ticket-booking-card .etb-meta-row {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 16px;
    padding-bottom: 12px;
    border-bottom: 1px solid #edf2f7;
    font-size: 14px;
    color: #334155;
}
#event-ticket-booking-card .etb-meta-item strong {
    color: #1e293b;
}
#event-ticket-booking-card .form-group label {
    font-weight: 600;
    color: #1e293b;
    font-size: 13px;
}
#event-ticket-booking-card .form-control {
    height: 38px;
    border-radius: 4px;
    border: 1px solid #cbd5e1;
    box-shadow: none;
}
#event-ticket-booking-card .form-control:focus {
    border-color: #273c75;
    box-shadow: 0 0 0 2px rgba(39, 60, 117, 0.12);
}
#event-ticket-booking-card .etb-spots-badge {
    display: inline-block;
    margin-left: auto;
    padding: 4px 12px;
    border-radius: 999px;
    font-size: 13px;
    font-weight: 700;
    color: #166534;
    background: #dcfce7;
    border: 1px solid #bbf7d0;
    white-space: nowrap;
}
#event-ticket-booking-card .etb-submit-btn {
    background-color: #273c75;
    border-color: #273c75;
    color: #ffffff;
    font-weight: 700;
    font-size: 14.5px;
    min-height: 44px;
    height: auto;
    padding: 10px 24px;
    margin-top: 4px;
    border-radius: 5px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}
#event-ticket-booking-card .etb-submit-btn:hover,
#event-ticket-booking-card .etb-submit-btn:focus {
    background-color: #1e2f5c;
    border-color: #1e2f5c;
    color: #ffffff;
}
#event-ticket-booking-card .etb-submit-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}
#event-ticket-booking-card .etb-notice {
    font-size: 12.5px;
    color: #64748b;
    margin-top: 8px;
}
@media (max-width: 767px) {
    #event-ticket-booking-card .etb-header {
        padding: 12px 14px;
    }
    #event-ticket-booking-card .etb-body {
        padding: 14px;
    }
    #event-ticket-booking-card .etb-spots-badge {
        margin-left: 0;
    }
    #event-ticket-booking-card .etb-submit-btn {
        width: 100%;
        display: flex;
    }
}
</style>

<div id="event-ticket-booking-card" class="etb-wrapper">
    <div class="etb-header">
        <h3 class="etb-title"><i class="fa fa-ticket"></i> <?php echo htmlspecialchars($dispName, ENT_QUOTES, 'UTF-8'); ?></h3>
        <span class="etb-price-pill"><?php echo htmlspecialchars($priceLbl, ENT_QUOTES, 'UTF-8'); ?></span>
    </div>
    <div class="etb-body">
        <div class="etb-meta-row">
            <div class="etb-meta-item">
                <strong>Available:</strong>
                <span id="etb-available-count"><?php echo (int)$available; ?></span>
                <?php if ($hasTicket) { ?>
                    / <?php echo (int)$ticketQty; ?>
                <?php } ?>
            </div>
            <div class="etb-meta-item">
                <strong>Booked:</strong>
                <span id="etb-sold-count"><?php echo (int)$soldCount; ?></span>
            </div>
            <?php if ($pendingCnt > 0) { ?>
            <div class="etb-meta-item">
                <strong>Pending Approval:</strong>
                <span id="etb-pending-count"><?php echo (int)$pendingCnt; ?></span>
            </div>
            <?php } ?>
            <?php if (!$isEventEnded && !$isSoldOut && $hasTicket) { ?>
            <span id="etb-spots-left" class="etb-spots-badge">
                <?php echo (int)$available === 1 ? '1 ticket left' : ((int)$available . ' tickets left'); ?>
            </span>
            <?php } ?>
        </div>

        <div id="etb-feedback" class="alert" style="display:none;" role="alert"></div>

        <?php if ($isEventEnded) { ?>
            <div id="etb-status-banner" class="alert alert-danger nomargin">
                <i class="fa fa-calendar-times-o"></i> <strong>Event Ended</strong> &mdash; Bookings are closed for this event.
            </div>
        <?php } elseif ($isSoldOut) { ?>
            <div id="etb-status-banner" class="alert alert-warning nomargin">
                <i class="fa fa-info-circle"></i>
                <?php if ($hasTicket) { ?>
                    <strong>Sold Out</strong> &mdash; No tickets are currently remaining for this event.
                <?php } else { ?>
                    Tickets are not currently available for booking.
                <?php } ?>
            </div>
        <?php } else { ?>
            <form id="etb-booking-form" novalidate>
                <input type="hidden" name="etb_action" value="book">
                <input type="hidden" name="post_id" value="<?php echo (int)$postId; ?>">
                <input type="hidden" name="idempotency_key" id="etb-idempotency-key" value="">

                <div class="row">
                    <div class="col-sm-4">
                        <div class="form-group">
                            <label for="etb-visitor-name">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="etb-visitor-name" name="visitor_name" placeholder="Enter your name" required>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="form-group">
                            <label for="etb-visitor-email">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="etb-visitor-email" name="visitor_email" placeholder="you@example.com" required>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="form-group">
                            <label for="etb-quantity">Quantity <span class="text-danger">*</span></label>
                            <?php if ($isFree) { ?>
                                <input type="text" class="form-control" value="1 (Free Ticket)" readonly disabled>
                                <input type="hidden" id="etb-quantity" name="quantity" value="1">
                            <?php } else { ?>
                                <select class="form-control" id="etb-quantity" name="quantity">
                                    <?php for ($q = 1; $q <= $maxQty; $q++) { ?>
                                        <option value="<?php echo $q; ?>"><?php echo $q; ?> (<?php echo htmlspecialchars($currSym . number_format($ticketPrice * $q, 2), ENT_QUOTES, 'UTF-8'); ?>)</option>
                                    <?php } ?>
                                </select>
                            <?php } ?>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-12">
                        <button type="submit" id="etb-submit-btn" class="btn etb-submit-btn">
                            <i class="fa fa-check-circle"></i> <?php echo $isFree ? 'Book Free Ticket' : 'Reserve Paid Ticket'; ?>
                        </button>
                        <?php if (!$isFree) { ?>
                            <p class="etb-notice">
                                <i class="fa fa-clock-o"></i> Online payment is not yet enabled. Paid reservations are recorded with <strong>Pending</strong> status subject to trainer approval.
                            </p>
                        <?php } ?>
                    </div>
                </div>
            </form>
        <?php } ?>
    </div>
</div>

<script>
(function() {
    var form = document.getElementById('etb-booking-form');
    if (!form) return;

    var idemInput = document.getElementById('etb-idempotency-key');
    var submitBtn = document.getElementById('etb-submit-btn');
    var feedback  = document.getElementById('etb-feedback');
    var availEl   = document.getElementById('etb-available-count');
    var soldEl    = document.getElementById('etb-sold-count');
    var pendEl    = document.getElementById('etb-pending-count');
    var spotsEl   = document.getElementById('etb-spots-left');

    function newIdemKey() {
        return 'etb_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);
    }
    if (idemInput && !idemInput.value) {
        idemInput.value = newIdemKey();
    }

    function showMsg(type, text) {
        feedback.className = 'alert alert-' + type;
        feedback.textContent = text;
        feedback.style.display = 'block';
    }

    var inFlight = false;
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        if (inFlight) return;

        var nameVal  = (document.getElementById('etb-visitor-name').value || '').trim();
        var emailVal = (document.getElementById('etb-visitor-email').value || '').trim();
        var qtyVal   = (document.getElementById('etb-quantity').value || '1').trim();

        if (nameVal.length < 2) {
            showMsg('danger', 'Please enter your full name.');
            return;
        }
        if (emailVal.indexOf('@') < 1 || emailVal.indexOf('.', emailVal.indexOf('@')) < 0 || emailVal.indexOf(' ') >= 0) {
            showMsg('danger', 'Please enter a valid email address.');
            return;
        }

        inFlight = true;
        submitBtn.disabled = true;
        var origHtml = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Processing...';

        var params = new URLSearchParams();
        params.append('etb_action', 'book');
        params.append('post_id', form.querySelector('input[name="post_id"]').value);
        params.append('visitor_name', nameVal);
        params.append('visitor_email', emailVal);
        params.append('quantity', qtyVal);
        params.append('idempotency_key', idemInput.value);

        var xhr = new XMLHttpRequest();
        xhr.open('POST', <?php echo json_encode($apiUrl); ?>, true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
        xhr.onreadystatechange = function() {
            if (xhr.readyState !== 4) return;
            inFlight = false;
            var res = null;
            try {
                res = JSON.parse(xhr.responseText);
            } catch (err) {
                res = null;
            }
            if (xhr.status >= 200 && xhr.status < 300 && res && res.status === 'success') {
                showMsg('success', res.message || 'Booking recorded.');
                if (availEl && typeof res.available !== 'undefined') {
                    availEl.textContent = res.available;
                }
                if (soldEl && typeof res.sold_count !== 'undefined') {
                    soldEl.textContent = res.sold_count;
                }
                if (pendEl && typeof res.pending_count !== 'undefined') {
                    pendEl.textContent = res.pending_count;
                }
                if (spotsEl && typeof res.available !== 'undefined') {
                    var remQty = Math.max(0, parseInt(res.available, 10) || 0);
                    if (remQty <= 0) {
                        spotsEl.style.display = 'none';
                    } else {
                        spotsEl.textContent = (remQty === 1) ? '1 ticket left' : (remQty + ' tickets left');
                    }
                }
                form.reset();
                idemInput.value = newIdemKey();
                if (typeof res.available !== 'undefined' && parseInt(res.available, 10) <= 0) {
                    if (spotsEl) spotsEl.style.display = 'none';
                    form.style.display = 'none';
                    var banner = document.createElement('div');
                    banner.id = 'etb-status-banner';
                    banner.className = 'alert alert-warning nomargin';
                    banner.innerHTML = '<i class="fa fa-info-circle"></i> <strong>Sold Out</strong> &mdash; No tickets are currently remaining for this event.';
                    form.parentNode.appendChild(banner);
                } else {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origHtml;
                }
            } else {
                submitBtn.disabled = false;
                submitBtn.innerHTML = origHtml;
                showMsg('danger', (res && res.message) ? res.message : 'Unable to complete booking. Please try again.');
            }
        };
        xhr.send(params.toString());
    });
})();
</script>
        <?php
        return ob_get_clean();
    }

    // Member Listing Badges Widget (Search Results Badge from Membership Plan)
    if ($widgetId === 'member_listing_badges' || stripos($widgetId, 'member_listing_badges') !== false || stripos($widgetId, 'Member Listing Badges') !== false) {
        $m = $GLOBALS['current_member'] ?? [];
        $sub = $GLOBALS['current_subscription'] ?? [];
        $rawBadge = trim((string)($sub['category_badge'] ?? $m['category_badge'] ?? ''));
        if ($rawBadge === '') {
            $subId = (int)($m['subscription_id'] ?? $m['level'] ?? 0);
            if ($subId > 0 && function_exists('getSubscription')) {
                $sub = getSubscription($subId);
                $rawBadge = trim((string)($sub['category_badge'] ?? ''));
            }
        }
        if ($rawBadge === '') {
            return '';
        }

        $badgeUrl = $rawBadge;
        $basePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '';
        if (!preg_match('#^https?://#i', $badgeUrl)) {
            if ($badgeUrl[0] !== '/') {
                $badgeUrl = '/' . $badgeUrl;
            }
            if ($basePath !== '' && !str_starts_with($badgeUrl, $basePath . '/')) {
                $badgeUrl = $basePath . $badgeUrl;
            }
        }

        $filename = trim((string)($m['filename'] ?? ''));
        $profileUrl = '';
        if ($filename !== '') {
            $profileUrl = '/' . ltrim($filename, '/');
            if ($basePath !== '' && !str_starts_with($profileUrl, $basePath . '/')) {
                $profileUrl = $basePath . $profileUrl;
            }
        }

        $memberName = htmlspecialchars((string)($m['name'] ?? $m['full_name'] ?? 'Member'), ENT_QUOTES, 'UTF-8');
        
        // Ensure $_ENV['form_name'] is available for widgets that call getForm('', $_ENV['form_name'], $w)
        if (empty($_ENV['form_name']) && !empty($context['form_name'])) {
            $_ENV['form_name'] = (string)$context['form_name'];
        }
        ob_start();
        if ($profileUrl !== '') {
            ?>
            <a href="<?= htmlspecialchars($profileUrl, ENT_QUOTES, 'UTF-8') ?>" title="<?= $memberName ?>">
                <img alt="<?= $memberName ?>" src="<?= htmlspecialchars($badgeUrl, ENT_QUOTES, 'UTF-8') ?>" class="superior-badge-img img-responsive center-block" style="max-height:85px; width:auto; margin:0 auto; display:block;" onerror="this.style.display='none'" />
            </a>
            <div class="clearfix bpad"></div>
            <?php
        } else {
            ?>
            <img alt="<?= $memberName ?>" src="<?= htmlspecialchars($badgeUrl, ENT_QUOTES, 'UTF-8') ?>" class="superior-badge-img img-responsive center-block" style="max-height:85px; width:auto; margin:0 auto; display:block;" onerror="this.style.display='none'" />
            <div class="clearfix bpad"></div>
            <?php
        }
        return ob_get_clean();
    }

    // Member Verified Badge Widget
    if (stripos($widgetId, 'Member Verified Badge') !== false || stripos($widgetId, 'Verified Badge') !== false) {
        $isVerified = !empty($context['verified']) || !empty($GLOBALS['current_member']['verified']);
        if ($isVerified) {
            return '<span class="verified-pill" style="background:#1e395b; color:#ffffff; border-radius:20px; padding:3px 10px; font-size:11px; font-weight:600; display:inline-flex; align-items:center; gap:5px;"><i class="fa fa-check-circle" style="color:#2ecc71;"></i> Verified</span>';
        }
        return '';
    }

    // Click to Phone Widget (Exact Match to Screenshot 1)
    if ($widgetId === 'click_to_phone' || stripos($widgetId, 'click_to_phone') !== false) {
        $m = $GLOBALS['current_member'] ?? [];
        $phone = trim((string)($m['phone'] ?? $m['phone_number'] ?? ''));
        if ($phone === '') {
            return '';
        }
        // Ensure $_ENV['form_name'] is available for widgets that call getForm('', $_ENV['form_name'], $w)
        if (empty($_ENV['form_name']) && !empty($context['form_name'])) {
            $_ENV['form_name'] = (string)$context['form_name'];
        }
        ob_start();
        ?>
        <div class="clearfix fpad-sm nobpad"></div>
        <a href="tel:<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm btn-default btn-block bold search_phone_button" style="background:#ffffff; color:#333333; border:1px solid #ccd0d5; padding:6px 12px; border-radius:4px; font-weight:600; font-size:12px; text-decoration:none; display:block; margin-top:6px;" onclick="if(this.getAttribute('data-revealed') !== '1'){ this.setAttribute('data-revealed', '1'); this.innerHTML = '<i class=\'fa fa-phone\'></i> <?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>'; return false; }">
            <i class="fa fa-phone" style="margin-right:4px;"></i> See Phone Number
        </a>
        <?php
        return ob_get_clean();
    }

    // Multi-Photo Post Types: Bootstrap Theme - Search Results - Display Image Slider
    if ($widgetId === 'Bootstrap Theme - Search Results - Display Image Slider' || stripos($widgetId, 'Display Image Slider') !== false) {
        $p = $GLOBALS['current_post'] ?? [];
        $groupId = (int)($p['group_id'] ?? $p['post_id'] ?? 0);
        $title = (string)($p['group_name'] ?? $p['post_title'] ?? $p['title'] ?? 'Listing');
        $fn = trim((string)($p['group_filename'] ?? $p['post_filename'] ?? ''));
        $basePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
        
        $itemUrl = $fn !== '' ? '/' . ltrim($fn, '/') : '#';
        if ($itemUrl !== '#' && $basePath !== '' && !str_starts_with($itemUrl, $basePath . '/')) {
            $itemUrl = $basePath . $itemUrl;
        }

        $pdo = function_exists('getDbConnection') ? getDbConnection() : null;

        // Check if photo slider is enabled for this post type (Property data_id = 12 ONLY)
        $dataId = (int)($p['data_id'] ?? ($GLOBALS['data_category']['data_id'] ?? 0));
        $isProperty = ($dataId === 12);
        $sliderSetting = '0';
        if ($isProperty) {
            if (isset($p['search_results_photo_slider'])) {
                $sliderSetting = (string)$p['search_results_photo_slider'];
            } elseif (isset($GLOBALS['data_category']['search_results_photo_slider'])) {
                $sliderSetting = (string)$GLOBALS['data_category']['search_results_photo_slider'];
            } else {
                $saved = function_exists('getSavedSettings') ? getSavedSettings(12) : [];
                $sliderSetting = (string)($saved['search_results_photo_slider'] ?? '0');
            }
        }
        $isSliderEnabled = ($isProperty && ($sliderSetting === '1' || strtolower($sliderSetting) === 'yes'));

        $allPhotos = [];
        if ($pdo && $groupId > 0) {
            try {
                $st = $pdo->prepare("SELECT photo_id, file, title FROM users_portfolio WHERE group_id = ? AND file != '' AND file NOT LIKE 'image %' ORDER BY `order` ASC, photo_id ASC");
                $st->execute([$groupId]);
                $allPhotos = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {}
        }

        $photoCount = count($allPhotos);

        // Multiple photo carousel ONLY when setting is enabled, dataId is 12, and photoCount > 1
        if ($isSliderEnabled && $photoCount > 1) {
            // Ensure local photo files exist or fetch if missing
            foreach ($allPhotos as $ph) {
                $phFile = (string)($ph['file'] ?? '');
                if ($phFile !== '') {
                    $localPhotoPath = __DIR__ . '/photos/display/' . $phFile;
                    if (!file_exists($localPhotoPath)) {
                        $remoteUrl = 'https://stitchshe.directoryup.com/photos/display/' . $phFile;
                        $ch = curl_init($remoteUrl);
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
                        curl_setopt($ch, CURLOPT_TIMEOUT, 3);
                        $d = curl_exec($ch);
                        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                        curl_close($ch);
                        if ($code === 200 && strlen($d) > 200) {
                            @mkdir(dirname($localPhotoPath), 0777, true);
                            @file_put_contents($localPhotoPath, $d);
                        }
                    }
                }
            }

            // Ensure $_ENV['form_name'] is available for widgets that call getForm('', $_ENV['form_name'], $w)
        if (empty($_ENV['form_name']) && !empty($context['form_name'])) {
            $_ENV['form_name'] = (string)$context['form_name'];
        }
        ob_start();
            $carouselId = 'property-carousel-' . $groupId;
            static $carouselStylesLoaded = false;
            if (!$carouselStylesLoaded) {
                $carouselStylesLoaded = true;
                ?>
                <style>
                .property-search-carousel .carousel-control {
                    background-image: none !important;
                    text-shadow: none !important;
                    transition: opacity 0.2s ease;
                }
                .property-search-carousel .carousel-control:hover {
                    opacity: 1 !important;
                }
                .property-search-carousel .carousel-control:hover span.fa {
                    background: rgba(0,0,0,0.85) !important;
                    transform: scale(1.08);
                }
                .property-search-carousel span.fa {
                    transition: all 0.2s ease;
                }
                </style>
                <?php
            }
            ?>
            <div id="<?= $carouselId ?>" class="carousel slide property-search-carousel" data-ride="carousel" data-interval="false" style="position:relative; width:100%; overflow:hidden;">
                <div class="carousel-inner" role="listbox">
                    <?php foreach ($allPhotos as $idx => $ph): ?>
                        <?php
                        $phFile = (string)($ph['file'] ?? '');
                        $phUrl = $phFile !== '' ? ($basePath . '/photos/display/' . $phFile) : ($basePath . '/uploads/news-pictures/360_F_657370150_pdNeG5pjI976ZasVbKN9VqH1rfoykdYU.jpg');
                        $phTitle = htmlspecialchars((string)($ph['title'] ?? $title), ENT_QUOTES, 'UTF-8');
                        ?>
                        <div class="item <?= $idx === 0 ? 'active' : '' ?>">
                            <a href="<?= htmlspecialchars($itemUrl, ENT_QUOTES, 'UTF-8') ?>" style="display:block;">
                                <img class="search_result_image center-block" alt="<?= $phTitle ?>" title="<?= $phTitle ?>" src="<?= htmlspecialchars($phUrl, ENT_QUOTES, 'UTF-8') ?>" />
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
                <!-- Carousel Controls: Left and Right Navigation Arrows -->
                <a class="left carousel-control" href="#<?= $carouselId ?>" role="button" data-slide="prev" onclick="event.preventDefault(); event.stopPropagation(); $('#<?= $carouselId ?>').carousel('prev');" style="background:none; text-shadow:none; width:36px; height:36px; top:50%; margin-top:-18px; left:8px; opacity:0.85; z-index:10; display:flex; align-items:center; justify-content:center;">
                    <span class="fa fa-chevron-left" aria-hidden="true" style="font-size:16px; color:#ffffff; background:rgba(0,0,0,0.55); width:32px; height:32px; line-height:32px; border-radius:50%; text-align:center; display:inline-block; box-shadow:0 1px 3px rgba(0,0,0,0.3);"></span>
                    <span class="sr-only">Previous</span>
                </a>
                <a class="right carousel-control" href="#<?= $carouselId ?>" role="button" data-slide="next" onclick="event.preventDefault(); event.stopPropagation(); $('#<?= $carouselId ?>').carousel('next');" style="background:none; text-shadow:none; width:36px; height:36px; top:50%; margin-top:-18px; right:8px; opacity:0.85; z-index:10; display:flex; align-items:center; justify-content:center;">
                    <span class="fa fa-chevron-right" aria-hidden="true" style="font-size:16px; color:#ffffff; background:rgba(0,0,0,0.55); width:32px; height:32px; line-height:32px; border-radius:50%; text-align:center; display:inline-block; box-shadow:0 1px 3px rgba(0,0,0,0.3);"></span>
                    <span class="sr-only">Next</span>
                </a>
            </div>
            <?php
            return ob_get_clean();
        }

        // Single Image Mode: When setting is No (0), or photoCount <= 1, or non-property post
        $photoFile = !empty($allPhotos[0]['file']) ? (string)$allPhotos[0]['file'] : '';
        if ($photoFile === '' && !empty($p['group_picture'])) {
            $photoFile = (string)$p['group_picture'];
        }

        if ($photoFile !== '') {
            $localPhotoPath = __DIR__ . '/photos/display/' . $photoFile;
            if (!file_exists($localPhotoPath)) {
                $remoteUrl = 'https://stitchshe.directoryup.com/photos/display/' . $photoFile;
                $ch = curl_init($remoteUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
                curl_setopt($ch, CURLOPT_TIMEOUT, 3);
                $d = curl_exec($ch);
                $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($code === 200 && strlen($d) > 200) {
                    @mkdir(dirname($localPhotoPath), 0777, true);
                    @file_put_contents($localPhotoPath, $d);
                }
            }
            $photoUrl = $basePath . '/photos/display/' . $photoFile;
        } elseif (!empty($p['post_image'])) {
            $pImg = ltrim($p['post_image'], '/');
            $photoUrl = (str_starts_with($p['post_image'], $basePath) ? '' : $basePath . '/') . $pImg;
        } elseif (!empty($p['default_picture'])) {
            $photoUrl = $basePath . '/' . ltrim($p['default_picture'], '/');
        } else {
            $photoUrl = $basePath . '/uploads/news-pictures/360_F_657370150_pdNeG5pjI976ZasVbKN9VqH1rfoykdYU.jpg';
        }

        // Ensure $_ENV['form_name'] is available for widgets that call getForm('', $_ENV['form_name'], $w)
        if (empty($_ENV['form_name']) && !empty($context['form_name'])) {
            $_ENV['form_name'] = (string)$context['form_name'];
        }
        ob_start();
        ?>
        <a href="<?= htmlspecialchars($itemUrl, ENT_QUOTES, 'UTF-8') ?>">
            <img class="search_result_image center-block" alt="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>" src="<?= htmlspecialchars($photoUrl, ENT_QUOTES, 'UTF-8') ?>" />
        </a>
        <?php
        return ob_get_clean();
    }

    // Google Pins / Map Locations Widget
    if (stripos($widgetId, 'Google Pins') !== false || stripos($widgetId, 'Locations') !== false) {
        return '';
    }

    // Grid View Toggle Widget (already included in search results templates)
    if (stripos($widgetId, 'Grid View Toggle') !== false) {
        return '';
    }

    // 1. Member Search Results Filters Widget
    if (stripos($widgetId, 'Member Search Results Filters') !== false || stripos($widgetId, 'Search Module') !== false) {
        $catData = bd_get_search_categories();
        $topCategories = $catData['top'] ?? [];
        $subCategories = $catData['sub'] ?? [];

        // Dynamically resolve selected top-level profession ID
        $selectedTopId = 0;
        if (!empty($categoryQuery)) {
            $catTrim = trim($categoryQuery);
            $catTrimNoS = rtrim($catTrim, "sS \t\n\r\0\x0B");
            foreach ($topCategories as $top) {
                if (strcasecmp($catTrim, (string)$top['name']) === 0 || 
                    $catTrim === (string)$top['id'] || 
                    (isset($top['slug']) && strcasecmp($catTrim, (string)$top['slug']) === 0) ||
                    (strcasecmp($catTrimNoS, rtrim((string)$top['name'], "sS \t\n\r\0\x0B")) === 0)) {
                    $selectedTopId = (int)$top['id'];
                    break;
                }
            }
        }

        // Ensure $_ENV['form_name'] is available for widgets that call getForm('', $_ENV['form_name'], $w)
        if (empty($_ENV['form_name']) && !empty($context['form_name'])) {
            $_ENV['form_name'] = (string)$context['form_name'];
        }
        ob_start();
        ?>
        <div class="sidebar-widget-card sidebar-filter-card">
            <h3 class="sidebar-widget-title">Find Boutique & Tailorls</h3>
            <form action="search_results.php" method="GET" class="sidebar-filter-form" id="sidebar_filter_form">
                <!-- Field 1: Category dropdown (Top Level from list_professions) -->
                <div class="form-group">
                    <label for="sidebar_category_select">What do you need:</label>
                    <select name="category" id="sidebar_category_select" class="form-control">
                        <option value="">Select Category</option>
                        <?php foreach ($topCategories as $top): 
                            $isTopSelected = ($selectedTopId > 0 && (int)$top['id'] === $selectedTopId);
                        ?>
                            <option value="<?= htmlspecialchars($top['name']) ?>" data-id="<?= (int)$top['id'] ?>" data-slug="<?= htmlspecialchars($top['slug'] ?? '') ?>" <?= $isTopSelected ? 'selected' : '' ?>>
                                <?= htmlspecialchars($top['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Field 2: Specializing in: (Sub-Category from list_services & rel_services ONLY - strictly master_id = 0, no sub-sub categories) -->
                <div class="form-group" id="sidebar_subcategory_group">
                    <label for="sidebar_subcategory_select">Specializing in:</label>
                    <select name="sub_category" id="sidebar_subcategory_select" class="form-control" <?= ($selectedTopId <= 0) ? 'disabled' : '' ?>>
                        <option value=""><?= ($selectedTopId > 0) ? 'Select Sub-Category' : 'Select Category First' ?></option>
                        <?php 
                        if ($selectedTopId > 0) {
                            foreach ($subCategories as $sub): 
                                // STRICT RULE: Only sub-categories belonging to selectedTopId AND master_id = 0
                                if ((int)($sub['profession_id'] ?? 0) !== $selectedTopId || !empty($sub['master_id'])) {
                                    continue;
                                }
                                $isSubSelected = (strcasecmp($subCategoryQuery, $sub['name']) === 0 || $subCategoryQuery == (string)$sub['id'] || (isset($sub['slug']) && $subCategoryQuery === $sub['slug']));
                        ?>
                                <option value="<?= htmlspecialchars($sub['name']) ?>" data-parent-id="<?= (int)($sub['profession_id'] ?? 0) ?>" data-id="<?= (int)$sub['id'] ?>" <?= $isSubSelected ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($sub['name']) ?>
                                </option>
                        <?php 
                            endforeach; 
                        }
                        ?>
                    </select>
                </div>

                <!-- Field 3: Search by location: -->
                <div class="form-group">
                    <label for="location_input">Search by location:</label>
                    <div class="location-input-wrap">
                        <input type="text" name="location_value" id="location_input" value="<?= htmlspecialchars($locationQuery) ?>" placeholder="City or Post Code" class="form-control">
                        <i class="bi bi-crosshair location-detect-icon" id="detect_location_btn" title="Use My Current Location" onclick="detectSidebarUserLocation()"></i>
                    </div>
                </div>

                <button type="submit" class="btn btn-search-submit" style="background-color: #192a56 !important; border-color: #192a56 !important; color: #ffffff !important; font-weight:700;">Search Now</button>
            </form>
        </div>

        <script>
        (function() {
            function initSidebarFilter() {
                var catSelect = document.getElementById('sidebar_category_select');
                var subSelect = document.getElementById('sidebar_subcategory_select');
                if (!catSelect || !subSelect) return;

                var apiBaseUrl = (window.location.pathname.indexOf('/CloneBD-Site-58413/') !== -1 ? '/CloneBD-Site-58413/api-categories.php' : 'api-categories.php');

                function filterSubs(initialLoad) {
                    var selectedCatOpt = catSelect.options[catSelect.selectedIndex];
                    var selectedParentId = (selectedCatOpt && selectedCatOpt.value) ? selectedCatOpt.getAttribute('data-id') : '';
                    var selectedCatName = (selectedCatOpt && selectedCatOpt.value) ? selectedCatOpt.value : '';
                    var currentSubVal = subSelect.getAttribute('data-initial-val') || subSelect.value;

                    // If no top-level category is selected:
                    if (!selectedParentId && !selectedCatName) {
                        subSelect.innerHTML = '<option value="">Select Category First</option>';
                        subSelect.disabled = true;
                        subSelect.removeAttribute('data-initial-val');
                        return;
                    }

                    // Category is selected: enable and show loading state
                    subSelect.disabled = false;
                    if (!initialLoad || subSelect.options.length <= 1) {
                        subSelect.innerHTML = '<option value="">Loading sub-categories...</option>';
                    }

                    var apiUrl = apiBaseUrl + '?profession_id=' + encodeURIComponent(selectedParentId || '') + '&category=' + encodeURIComponent(selectedCatName || '');

                    fetch(apiUrl, { cache: 'no-cache' })
                    .then(function(res) {
                        if (!res.ok) throw new Error('Network response was not ok');
                        return res.json();
                    })
                    .then(function(data) {
                        // Guard: check if selected category changed during fetch
                        var currentCatOpt = catSelect.options[catSelect.selectedIndex];
                        var curParentId = (currentCatOpt && currentCatOpt.value) ? currentCatOpt.getAttribute('data-id') : '';
                        if (curParentId !== selectedParentId && currentCatOpt.value !== selectedCatName) {
                            return;
                        }

                        var rawItems = data.subcategories || data.sub || [];
                        // STRICT RULE: Only sub-categories! Never sub-sub categories!
                        var subCategories = rawItems.filter(function(s) {
                            return (!s.master_id || parseInt(s.master_id, 10) === 0);
                        });

                        subSelect.innerHTML = '';
                        var defaultOpt = document.createElement('option');
                        defaultOpt.value = '';
                        defaultOpt.textContent = 'Select Sub-Category';
                        subSelect.appendChild(defaultOpt);

                        if (subCategories.length === 0) {
                            defaultOpt.textContent = 'No sub-categories found';
                            return;
                        }

                        subCategories.forEach(function(s) {
                            var opt = document.createElement('option');
                            opt.value = s.name;
                            opt.textContent = s.name;
                            opt.setAttribute('data-id', s.id || s.service_id);
                            opt.setAttribute('data-parent-id', s.profession_id);

                            if (currentSubVal && (
                                s.name.toLowerCase() === currentSubVal.toLowerCase() ||
                                String(s.id) === String(currentSubVal) ||
                                String(s.service_id) === String(currentSubVal) ||
                                (s.slug && s.slug.toLowerCase() === currentSubVal.toLowerCase())
                            )) {
                                opt.selected = true;
                            }
                            subSelect.appendChild(opt);
                        });

                        subSelect.removeAttribute('data-initial-val');
                    })
                    .catch(function(err) {
                        console.error('Error fetching subcategories:', err);
                        if (subSelect.options.length <= 1) {
                            subSelect.innerHTML = '<option value="">All Sub-Categories</option>';
                        }
                    });
                }

                // Store initial sub-category value if set
                if (subSelect.value) {
                    subSelect.setAttribute('data-initial-val', subSelect.value);
                }

                catSelect.addEventListener('change', function() {
                    subSelect.removeAttribute('data-initial-val');
                    filterSubs(false);
                });

                // If on initial load a category is already selected, populate via API
                if (catSelect.value) {
                    filterSubs(true);
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initSidebarFilter);
            } else {
                initSidebarFilter();
            }
        })();

        function detectSidebarUserLocation() {
            var input = document.getElementById('location_input');
            var btn = document.getElementById('detect_location_btn');
            if (!navigator.geolocation) {
                alert('Geolocation is not supported by your browser');
                return;
            }
            if (btn) btn.className = 'bi bi-arrow-repeat location-detect-icon fa-spin';
            navigator.geolocation.getCurrentPosition(function(pos) {
                if (input) input.value = 'Current Location';
                if (btn) btn.className = 'bi bi-crosshair location-detect-icon';
            }, function() {
                if (btn) btn.className = 'bi bi-crosshair location-detect-icon';
            });
        }
        </script>
        <?php
        return ob_get_clean();
    }

    // 2. Join Free or Paid Widget -> Matches Screenshot 1 "Join Our Community"
    if (stripos($widgetId, 'Join Free or Paid') !== false || stripos($widgetId, 'List Your Business') !== false || stripos($widgetId, 'Join Our Community') !== false) {
        return '<div class="sidebar-widget-card sidebar-join-card" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:22px 20px; box-shadow:0 1px 4px rgba(0,0,0,0.03); margin-bottom:22px;">
            <h3 class="sidebar-widget-title" style="font-size:18px; font-weight:700; color:#1e293b; margin:0 0 14px 0; border-bottom:none; padding-bottom:0;">Join Our Community</h3>
            <ol style="padding-left:18px; margin:0; color:#334155; font-size:13.5px; line-height:1.9;">
                <li>Register an account</li>
                <li>Create a searchable listing</li>
                <li>Connect with more clients</li>
            </ol>
        </div>';
    }

    // 3. Dynamic Category Filter Widget
    if (stripos($widgetId, 'Dynamic Category Filter') !== false || stripos($widgetId, 'Category Groups') !== false) {
        $catData = bd_get_search_categories();
        $topCategories = $catData['top'] ?? [];
        $catList = '';
        foreach ($topCategories as $top) {
            $catName = (string)($top['name'] ?? '');
            if (empty($catName)) continue;
            $count = (int)($top['members'] ?? 0);
            $isActive = (strcasecmp($categoryQuery, $catName) === 0 || $categoryQuery == (string)$top['id']) ? 'active' : '';
            $catList .= '<li><a href="search_results.php?category=' . urlencode($catName) . '" class="' . $isActive . '"><span>' . htmlspecialchars($catName) . '</span> <span class="cat-count">' . $count . '</span></a></li>';
        }
        return '<div class="sidebar-widget-card sidebar-categories-card">
            <h3 class="sidebar-widget-title"><i class="fa fa-th-large"></i> Popular Categories</h3>
            <ul class="sidebar-categories-list">' . $catList . '</ul>
        </div>';
    }

    // 4. Member Contact Form Concierge Widget
    if (stripos($widgetId, 'Member Contact Form') !== false || stripos($widgetId, 'Concierge') !== false) {
        return '<div class="sidebar-widget-card sidebar-contact-card">
            <h3 class="sidebar-widget-title"><i class="fa fa-comments"></i> Concierge Inquiry</h3>
            <p style="font-size:13px; color:#64748b; margin-bottom:12px;">Need help finding a bespoke artisan? Submit your requirements and we\'ll match you.</p>
            <a href="account/contact.php" class="btn-join-cta" style="background:#0e8f7b; border-color:#028a72;">Contact Concierge</a>
        </div>';
    }

    // 5. Newsletter Signup Widget -> Matches Screenshot 1 "Join Our Newsletter"
    if (stripos($widgetId, 'Newsletter') !== false) {
        return '<div class="sidebar-widget-card sidebar-newsletter-card" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:22px 20px; box-shadow:0 1px 4px rgba(0,0,0,0.03); margin-bottom:22px; text-align:center;">
            <h3 class="sidebar-widget-title" style="font-size:18px; font-weight:700; color:#1e293b; margin:0 0 14px 0; border:none; padding-bottom:0; text-align:center;">Join Our Newsletter</h3>
            <a href="javascript:void(0)" onclick="alert(\'Thank you for subscribing to our newsletter!\')" class="btn btn-search-submit" style="background-color:#192a56 !important; border-color:#192a56 !important; color:#ffffff !important; font-weight:700; font-size:13.5px; height:42px; line-height:26px; border-radius:6px; display:block; text-decoration:none; width:100%; box-shadow:0 2px 6px rgba(25, 42, 86, 0.25);">Click to Subscribe <i class="fa fa-chevron-right" style="font-size:11px; margin-left:4px;"></i></a>
        </div>';
    }

    // Fallback: Check if widget exists in data_widgets table or fetch from BD API
    $widgetCode = bd_fetch_widget_from_api($widgetId);
    if (!empty($widgetCode)) {
        // Ensure member context variables ($user, $member, $user_data) are available
        if (empty($context['user'])) {
            if (!empty($context['user_data'])) {
                $context['user'] = $context['user_data'];
            } elseif (!empty($context['member'])) {
                $context['user'] = $context['member'];
            } elseif (!empty($_SESSION['user_data'])) {
                $context['user'] = $_SESSION['user_data'];
            } elseif (!empty($_SESSION['user_id'])) {
                $uId = (int)$_SESSION['user_id'];
                $pdo = function_exists('getDbConnection') ? getDbConnection() : null;
                if ($pdo) {
                    try {
                        $stU = $pdo->prepare("SELECT * FROM users_data WHERE user_id = ? LIMIT 1");
                        $stU->execute([$uId]);
                        $context['user'] = $stU->fetch(PDO::FETCH_ASSOC) ?: [];
                    } catch (\Throwable $e) {}
                }
            }
        }
        if (!empty($context['user'])) {
            if (empty($context['user_data'])) $context['user_data'] = $context['user'];
            if (empty($context['member'])) $context['member'] = $context['user'];
        }
        if (!isset($context['w'])) {
            $context['w'] = $context;
        }
        if (!isset($context['wa'])) {
            $context['wa'] = [];
        }
        if (!isset($context['pars'])) {
            $context['pars'] = [];
        }

        $cleanWidgetCode = preg_replace('/brilliantDirectories::getDatabaseConfiguration\([^)]*\)/i', "'launc58413_directory'", $widgetCode);

        // Task 9: Narrowly scoped localhost integration for quote-request-form
        if (strcasecmp($widgetId, 'quote-request-form') === 0) {
            if (!function_exists('bdGetRecaptchaSiteKey') && file_exists(__DIR__ . '/api-contact-form.php')) {
                require_once __DIR__ . '/api-contact-form.php';
            }
            $devRecaptchaSiteKey = trim((string)(getenv('TASK9_RECAPTCHA_SITE_KEY') ?: ($_ENV['TASK9_RECAPTCHA_SITE_KEY'] ?? '')));
            $devRecaptchaSecretKey = trim((string)(getenv('TASK9_RECAPTCHA_SECRET_KEY') ?: ($_ENV['TASK9_RECAPTCHA_SECRET_KEY'] ?? '')));
            if ($devRecaptchaSiteKey !== '' && $devRecaptchaSecretKey !== '') {
                $context['w']['recaptcha_site_key'] = $devRecaptchaSiteKey;
                $context['w']['recaptcha_secret_key'] = $devRecaptchaSecretKey;
            } else {
                if (empty($context['w']['recaptcha_site_key']) && function_exists('bdGetRecaptchaSiteKey')) {
                    $context['w']['recaptcha_site_key'] = bdGetRecaptchaSiteKey();
                }
                if (empty($context['w']['recaptcha_secret_key']) && function_exists('bdGetRecaptchaSecretKey')) {
                    $context['w']['recaptcha_secret_key'] = bdGetRecaptchaSecretKey();
                }
            }
            if (empty($context['label']) || !is_array($context['label'])) {
                $context['label'] = [];
            }
            // Neutralize any Main BD API credential literal in memory so it is never executed or exposed on localhost
            $cleanWidgetCode = preg_replace('/(\$apiToken\s*=\s*)[\'"][^\'"]*[\'"]\s*;/', '$1\'\';', $cleanWidgetCode);
            // Route persistence after widget validation/CAPTCHA through localhost handleFormSubmissionContactUs()
            $localPersistCode = <<<'PHP'
$qrfRes = function_exists('bd_task9_save_local_quote_inquiry')
                ? bd_task9_save_local_quote_inquiry([
                    'yourname'            => $yourname,
                    'inquiry_email'       => $inquiryEmail,
                    'phone'               => $phone,
                    'quote_service'       => (string)$selectedServiceId,
                    'quote_required_date' => $quoteDate,
                    'comments'            => $comments,
                    'user_consent'        => $userConsent,
                    'url_origin'          => (string)($_SERVER['REQUEST_URI'] ?? '/get-a-quote'),
                    'inquiry_user_id'     => (!empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0),
                ], $defaultSuccessMsg)
                : ['status' => 'error', 'message' => 'Local inquiry handler unavailable.'];
            if (($qrfRes['status'] ?? '') === 'success') {
                $submitResult = [
                    'status'     => 'success',
                    'message'    => $defaultSuccessMsg,
                    'inquiry_id' => (int)($qrfRes['record_id'] ?? 0),
                ];
                $oldValues = [
                    'yourname'            => '',
                    'inquiry_email'       => '',
                    'phone'               => '',
                    'quote_service'       => '',
                    'quote_required_date' => '',
                    'comments'            => '',
                    'user_consent'        => '',
                ];
            } else {
                $submitResult = [
                    'status'  => 'error',
                    'message' => (string)($qrfRes['message'] ?? 'Unable to save quote request. Please try again.'),
                ];
            }
PHP;
            $cleanWidgetCode = preg_replace('#//\s*3\.\s*Persist via official BD Form Inquiries API[\s\S]*?(?=\n\s*\}\s*\n\s*if\s*\(\s*\$isAjax\s*\))#', $localPersistCode, $cleanWidgetCode, 1);
        }

        // Normalize short open tags <? (not <?=) to <?php so PHP parses them even if short_open_tag is Off
        $cleanWidgetCode = preg_replace('/<\?(?!php|=|xml)/i', '<?php ', $cleanWidgetCode);

        // If widget code has no PHP opening tags and does not start with HTML/style/script markup, wrap bare PHP statements
        if (!str_contains($cleanWidgetCode, '<?') && !preg_match('/^\s*<(?:style|script|div|span|section|form|table|ul|ol|p|h[1-6]|a|img|link|meta|!--)/i', $cleanWidgetCode) && (str_contains($cleanWidgetCode, '$') || str_contains($cleanWidgetCode, 'echo ') || str_contains($cleanWidgetCode, 'return '))) {
            $cleanWidgetCode = "<" . "?php\n" . $cleanWidgetCode . "\n?" . ">";
        }

        // Extract context variables into local scope for the widget
        extract($context, EXTR_SKIP);

        // Guard Bootstrap Theme - Group Post Form Patch against missing $_ENV['sub']['property_price']
        if (strcasecmp($widgetId, 'Bootstrap Theme - Group Post Form Patch') === 0) {
            if (!isset($_ENV['sub']) || !is_array($_ENV['sub'])) {
                $_ENV['sub'] = [];
            }
            if (!isset($_ENV['sub']['property_price']) || trim((string)$_ENV['sub']['property_price']) === '') {
                $ctxGroup = (isset($context['group']) && is_array($context['group']))
                    ? $context['group']
                    : ((isset($GLOBALS['existingGroup']) && is_array($GLOBALS['existingGroup'])) ? $GLOBALS['existingGroup'] : []);
                $resolvedPrice = '';
                if (!empty($ctxGroup['property_price']) && is_numeric($ctxGroup['property_price']) && (float)$ctxGroup['property_price'] > 0) {
                    $resolvedPrice = (string)$ctxGroup['property_price'];
                } elseif (!empty($ctxGroup['post_promo']) && is_numeric($ctxGroup['post_promo'])) {
                    $resolvedPrice = (string)$ctxGroup['post_promo'];
                }
                $_ENV['sub']['property_price'] = $resolvedPrice;
            }
            $cleanWidgetCode = str_replace(
                "price       = Math.ceil(price);\n\t        \$('input[name=\"post_promo\"]').val(numberWithCommas(price));",
                "if (price !== '' && !isNaN(parseFloat(price))) { price = Math.ceil(parseFloat(price)); \$('input[name=\"post_promo\"]').val(numberWithCommas(price)); }",
                $cleanWidgetCode
            );
            $cleanWidgetCode = str_replace(
                "price       = Math.ceil(price);\r\n\t        \$('input[name=\"post_promo\"]').val(numberWithCommas(price));",
                "if (price !== '' && !isNaN(parseFloat(price))) { price = Math.ceil(parseFloat(price)); \$('input[name=\"post_promo\"]').val(numberWithCommas(price)); }",
                $cleanWidgetCode
            );
        }

        // Ensure property-price-condition hides the full .prop-form-group (including label & asterisk) on Localhost
        if (strcasecmp($widgetId, 'property-price-condition') === 0) {
            $cleanWidgetCode = str_replace(
                "el.closest('.form-group')",
                "el.closest('.prop-form-group') || el.closest('.form-group')",
                $cleanWidgetCode
            );
            // Keep .prop-form-control / .prop-control-addon styling instead of overriding with plain 34px input CSS
            $cleanWidgetCode = str_replace(
                "el.classList.add('form-control', 't50-price-input');",
                "el.classList.add('form-control');",
                $cleanWidgetCode
            );
        }

        // Ensure PHP 8 compatibility for Digital Product Template Email widget
        if (strcasecmp($widgetId, 'Bootstrap Theme - Form - Digital Product - Template Email') === 0) {
            $tempCustomEmailTemplateOptions = [];
            $tempDefaultEmailTemplateOptions = [];
            $cleanWidgetCode = str_replace(
                [
                    'echo implode("\n",$tempCustomEmailTemplateOptions);',
                    'echo implode("\n",$tempDefaultEmailTemplateOptions);',
                ],
                [
                    'echo implode("\n", is_array($tempCustomEmailTemplateOptions ?? null) ? $tempCustomEmailTemplateOptions : $customEmailTemplateOptions);',
                    'echo implode("\n", is_array($tempDefaultEmailTemplateOptions ?? null) ? $tempDefaultEmailTemplateOptions : $defaultEmailTemplateOptions);',
                ],
                $cleanWidgetCode
            );
        }

        // Ensure $_ENV['form_name'] is available for widgets that call getForm('', $_ENV['form_name'], $w)
        if (empty($_ENV['form_name']) && !empty($context['form_name'])) {
            $_ENV['form_name'] = (string)$context['form_name'];
        }
        ob_start();
        try {
            eval('?' . '>' . $cleanWidgetCode);
            $renderedWidget = ob_get_clean();

            // Security guard: Ensure unparsed raw PHP tags or comments are never leaked to frontend
            if (strpos($renderedWidget, '<' . '?php') !== false || strpos($renderedWidget, '<' . '?') !== false) {
                $renderedWidget = preg_replace('/<\?php[\s\S]*?\?' . '>/i', '', $renderedWidget);
                $renderedWidget = preg_replace('/<\?[\s\S]*?\?' . '>/i', '', $renderedWidget);
            }

            $renderedOut = bd_process_form_shortcodes(bd_process_widgets($renderedWidget, $context), $context);
            // Prefix root-relative /wapi/widget AJAX endpoints with Localhost base path
            if (str_contains($renderedOut, '"/wapi/widget"') || str_contains($renderedOut, "'/wapi/widget'")) {
                $siteBaseWapi = function_exists('bd_get_site_base_path') ? rtrim((string)bd_get_site_base_path(), '/') : '/CloneBD-Site-58413';
                if ($siteBaseWapi !== '') {
                    $renderedOut = str_replace(
                        ['"/wapi/widget"', "'/wapi/widget'"],
                        ['"' . $siteBaseWapi . '/wapi/widget"', "'" . $siteBaseWapi . "/wapi/widget'"],
                        $renderedOut
                    );
                }
            }
            if (strcasecmp($widgetId, 'member-search-filters') === 0) {
                $siteBase = function_exists('bd_get_site_base_path') ? rtrim((string)bd_get_site_base_path(), '/') : '/CloneBD-Site-58413';
                if ($siteBase !== '') {
                    $renderedOut = str_replace(
                        ['action="/search_results"', 'href="/search_results'],
                        ['action="' . $siteBase . '/search_results"', 'href="' . $siteBase . '/search_results'],
                        $renderedOut
                    );
                }
            }
            return $renderedOut;
        } catch (\Throwable $e) {
            ob_end_clean();
            error_log("BD Widget Execution Error in [{$widgetId}]: " . $e->getMessage());
            return '';
        }
    }

    return '';
}

/**
 * Render Full Sidebar with its configured widgets
 */
function bd_render_sidebar(string $sidebarName, array $context): string {
    $widgets = bd_get_sidebar_widgets($sidebarName);
    $html = '';
    foreach ($widgets as $wId) {
        $html .= bd_render_widget($wId, $context);
    }
    return $html;
}

/**
 * Generate dynamic CSS for Membership Plan Highlight Settings on Search Results
 */
function bd_get_membership_highlight_css(?PDO $pdo = null): string {
    if (!$pdo) {
        if (function_exists('getDbConnection')) {
            $pdo = getDbConnection();
        }
    }
    if (!$pdo) {
        return '';
    }

    if (!function_exists('mp_get_all_plans_ui')) {
        require_once __DIR__ . '/api-membership-plans.php';
    }

    try {
        $plans = mp_get_all_plans_ui($pdo);
    } catch (\Throwable $e) {
        error_log('bd_get_membership_highlight_css error: ' . $e->getMessage());
        return '';
    }

    $css = "\n/* ==========================================================================\n";
    $css .= "   Dynamic Membership Plan Highlight Styles (Frontend Search Results)\n";
    $css .= "   ========================================================================== */\n";

    $hasAnyHighlight = false;

    foreach ($plans as $p) {
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0) {
            continue;
        }

        $hlEnabled = (($p['highlight_enabled'] ?? 'no') === 'yes' || (string)($p['member_results_highlight'] ?? '') === '1');
        if (!$hlEnabled) {
            continue;
        }

        $hasAnyHighlight = true;
        $borderColor = trim((string)($p['highlight_border_color'] ?? '#35b681'));
        if ($borderColor === '' || $borderColor[0] !== '#') {
            $borderColor = '#' . ltrim($borderColor, '#');
        }
        $textColor = trim((string)($p['highlight_text_color'] ?? '#ffffff'));
        if ($textColor === '' || $textColor[0] !== '#') {
            $textColor = '#' . ltrim($textColor, '#');
        }
        $borderWidth = max(1, (int)($p['highlight_border_width'] ?? 4));
        $borderRadius = max(0, (int)($p['highlight_border_radius'] ?? 0));
        $textMsg = trim((string)($p['highlight_text_message'] ?? 'Featured'));
        $fontSize = max(9, (int)($p['highlight_font_size'] ?? 16));
        $textPos = trim((string)($p['highlight_text_position'] ?? 'Across Photo'));

        $safeMsg = htmlspecialchars($textMsg, ENT_QUOTES, 'UTF-8');
        $safeMsg = addslashes($safeMsg);

        $css .= "/* Plan {$id}: " . htmlspecialchars($p['name'] ?? '', ENT_QUOTES, 'UTF-8') . " */\n";

        // 1. Full listing card border, width & radius
        $css .= ".member_results.level_{$id},\n";
        $css .= ".members-stream-container.view-grid > .member_results.level_{$id} {\n";
        $css .= "    border-style: solid !important;\n";
        $css .= "    border-color: {$borderColor} !important;\n";
        $css .= "    border-width: {$borderWidth}px !important;\n";
        $css .= "    border-radius: {$borderRadius}px !important;\n";
        $css .= "}\n";

        // Ensure proper padding and relative positioning
        $css .= ".member_results.level_{$id} {\n";
        $css .= "    padding: 15px !important;\n";
        $css .= "    position: relative !important;\n";
        $css .= "    background: #ffffff !important;\n";
        $css .= "}\n";
        $css .= ".members-stream-container.view-grid > .member_results.level_{$id} {\n";
        $css .= "    padding: 20px 14px 18px 14px !important;\n";
        $css .= "}\n";

        // 2. View Listing Button matches Border Color
        $css .= ".member_results.level_{$id} .search_view_listing_button {\n";
        $css .= "    background-color: {$borderColor} !important;\n";
        $css .= "    border-color: {$borderColor} !important;\n";
        $css .= "    color: #ffffff !important;\n";
        $css .= "}\n";
        $css .= ".member_results.level_{$id} .search_view_listing_button:hover {\n";
        $css .= "    filter: brightness(0.9) !important;\n";
        $css .= "}\n";

        // 3. Featured Ribbon / Badge according to Text Position
        if ($textMsg !== '') {
            if ($textPos === 'Across Photo' || $textPos === '0') {
                $css .= ".member_results.level_{$id} {\n";
                $css .= "    overflow: hidden !important;\n";
                $css .= "}\n";
                $css .= ".member_results.level_{$id}::before {\n";
                $css .= "    content: '{$safeMsg}' !important;\n";
                $css .= "    position: absolute !important;\n";
                $css .= "    top: 24px !important;\n";
                $css .= "    left: -62px !important;\n";
                $css .= "    width: 200px !important;\n";
                $css .= "    text-align: center !important;\n";
                $css .= "    transform: rotate(-45deg) !important;\n";
                $css .= "    -webkit-transform: rotate(-45deg) !important;\n";
                $css .= "    z-index: 10 !important;\n";
                $css .= "    line-height: 1.2em !important;\n";
                $css .= "    padding: 6px 0 !important;\n";
                $css .= "    font-weight: bold !important;\n";
                $css .= "    letter-spacing: 1px !important;\n";
                $css .= "    background-color: {$borderColor} !important;\n";
                $css .= "    color: {$textColor} !important;\n";
                $css .= "    font-size: {$fontSize}px !important;\n";
                $css .= "    box-shadow: 0 2px 6px rgba(0,0,0,0.15) !important;\n";
                $css .= "    pointer-events: none !important;\n";
                $css .= "}\n";
                $css .= "@media only screen and (max-width: 767px) {\n";
                $css .= "    .member_results.level_{$id}::before {\n";
                $css .= "        top: -1px !important;\n";
                $css .= "        left: -1px !important;\n";
                $css .= "        transform: none !important;\n";
                $css .= "        -webkit-transform: none !important;\n";
                $css .= "        font-size: 11px !important;\n";
                $css .= "        letter-spacing: 0 !important;\n";
                $css .= "        width: auto !important;\n";
                $css .= "        padding: 3px 8px !important;\n";
                $css .= "        border-radius: 0 0 4px 0 !important;\n";
                $css .= "    }\n";
                $css .= "}\n";
            } elseif ($textPos === 'Top Right' || $textPos === '1') {
                $css .= ".member_results.level_{$id}::before {\n";
                $css .= "    content: '{$safeMsg}' !important;\n";
                $css .= "    position: absolute !important;\n";
                $css .= "    top: 10px !important;\n";
                $css .= "    right: 14px !important;\n";
                $css .= "    left: auto !important;\n";
                $css .= "    bottom: auto !important;\n";
                $css .= "    width: auto !important;\n";
                $css .= "    transform: none !important;\n";
                $css .= "    -webkit-transform: none !important;\n";
                $css .= "    z-index: 10 !important;\n";
                $css .= "    line-height: 1.3em !important;\n";
                $css .= "    padding: 4px 12px !important;\n";
                $css .= "    font-weight: 700 !important;\n";
                $css .= "    border-radius: 4px !important;\n";
                $css .= "    background-color: {$borderColor} !important;\n";
                $css .= "    color: {$textColor} !important;\n";
                $css .= "    font-size: {$fontSize}px !important;\n";
                $css .= "    box-shadow: 0 2px 6px rgba(0,0,0,0.12) !important;\n";
                $css .= "    pointer-events: none !important;\n";
                $css .= "}\n";
            } elseif ($textPos === 'Top Left' || $textPos === '2') {
                $css .= ".member_results.level_{$id}::before {\n";
                $css .= "    content: '{$safeMsg}' !important;\n";
                $css .= "    position: absolute !important;\n";
                $css .= "    top: 10px !important;\n";
                $css .= "    left: 14px !important;\n";
                $css .= "    right: auto !important;\n";
                $css .= "    bottom: auto !important;\n";
                $css .= "    width: auto !important;\n";
                $css .= "    transform: none !important;\n";
                $css .= "    -webkit-transform: none !important;\n";
                $css .= "    z-index: 10 !important;\n";
                $css .= "    line-height: 1.3em !important;\n";
                $css .= "    padding: 4px 12px !important;\n";
                $css .= "    font-weight: 700 !important;\n";
                $css .= "    border-radius: 4px !important;\n";
                $css .= "    background-color: {$borderColor} !important;\n";
                $css .= "    color: {$textColor} !important;\n";
                $css .= "    font-size: {$fontSize}px !important;\n";
                $css .= "    box-shadow: 0 2px 6px rgba(0,0,0,0.12) !important;\n";
                $css .= "    pointer-events: none !important;\n";
                $css .= "}\n";
            } elseif ($textPos === 'Bottom Right' || $textPos === '3') {
                $css .= ".member_results.level_{$id}::before {\n";
                $css .= "    content: '{$safeMsg}' !important;\n";
                $css .= "    position: absolute !important;\n";
                $css .= "    bottom: 10px !important;\n";
                $css .= "    right: 14px !important;\n";
                $css .= "    top: auto !important;\n";
                $css .= "    left: auto !important;\n";
                $css .= "    width: auto !important;\n";
                $css .= "    transform: none !important;\n";
                $css .= "    -webkit-transform: none !important;\n";
                $css .= "    z-index: 10 !important;\n";
                $css .= "    line-height: 1.3em !important;\n";
                $css .= "    padding: 4px 12px !important;\n";
                $css .= "    font-weight: 700 !important;\n";
                $css .= "    border-radius: 4px !important;\n";
                $css .= "    background-color: {$borderColor} !important;\n";
                $css .= "    color: {$textColor} !important;\n";
                $css .= "    font-size: {$fontSize}px !important;\n";
                $css .= "    box-shadow: 0 2px 6px rgba(0,0,0,0.12) !important;\n";
                $css .= "    pointer-events: none !important;\n";
                $css .= "}\n";
            } elseif ($textPos === 'Bottom Left' || $textPos === '4') {
                $css .= ".member_results.level_{$id}::before {\n";
                $css .= "    content: '{$safeMsg}' !important;\n";
                $css .= "    position: absolute !important;\n";
                $css .= "    bottom: 10px !important;\n";
                $css .= "    left: 14px !important;\n";
                $css .= "    top: auto !important;\n";
                $css .= "    right: auto !important;\n";
                $css .= "    width: auto !important;\n";
                $css .= "    transform: none !important;\n";
                $css .= "    -webkit-transform: none !important;\n";
                $css .= "    z-index: 10 !important;\n";
                $css .= "    line-height: 1.3em !important;\n";
                $css .= "    padding: 4px 12px !important;\n";
                $css .= "    font-weight: 700 !important;\n";
                $css .= "    border-radius: 4px !important;\n";
                $css .= "    background-color: {$borderColor} !important;\n";
                $css .= "    color: {$textColor} !important;\n";
                $css .= "    font-size: {$fontSize}px !important;\n";
                $css .= "    box-shadow: 0 2px 6px rgba(0,0,0,0.12) !important;\n";
                $css .= "    pointer-events: none !important;\n";
                $css .= "}\n";
            } elseif ($textPos === 'Above Name' || $textPos === '5') {
                $css .= ".member_results.level_{$id} .member-search-full-name::before {\n";
                $css .= "    content: '{$safeMsg}' !important;\n";
                $css .= "    display: block !important;\n";
                $css .= "    width: fit-content !important;\n";
                $css .= "    background-color: {$borderColor} !important;\n";
                $css .= "    color: {$textColor} !important;\n";
                $css .= "    font-size: {$fontSize}px !important;\n";
                $css .= "    padding: 2px 8px !important;\n";
                $css .= "    border-radius: 3px !important;\n";
                $css .= "    margin-bottom: 5px !important;\n";
                $css .= "    font-weight: 700 !important;\n";
                $css .= "    letter-spacing: normal !important;\n";
                $css .= "    line-height: 1.3em !important;\n";
                $css .= "}\n";
                $css .= ".members-stream-container.view-grid .member_results.level_{$id} .member-search-full-name::before {\n";
                $css .= "    margin: 0 auto 6px auto !important;\n";
                $css .= "}\n";
            }
        }
    }

    return $hasAnyHighlight ? $css : '';
}

if (!function_exists('bd_get_user_recent_transactions')) {
    /**
     * Retrieve recent transactions/invoices for a member.
     * Uses BD API /user/transactions with intelligent local caching and MySQL fallback.
     */
    function bd_get_user_recent_transactions(int $userId, ?PDO $pdo = null): array {
        if ($userId <= 0) {
            return [];
        }
        if (!$pdo && function_exists('getDbConnection')) {
            $pdo = getDbConnection();
        }

        $cacheDir = __DIR__ . '/data/cache';
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0777, true);
        }
        $cacheFile = $cacheDir . '/transactions_' . $userId . '.json';

        // 1. Try Live Brilliant Directories API (with 3-second timeout)
        if (function_exists('callBdApi') && defined('BD_API_KEY') && !empty(BD_API_KEY)) {
            try {
                $apiRes = callBdApi('/user/transactions', 'POST', ['user_id' => $userId], 3);
                if (is_array($apiRes) && ($apiRes['status'] ?? '') === 'success' && isset($apiRes['message']['invoices'])) {
                    $rawInvoices = (array)$apiRes['message']['invoices'];
                    $txList = [];
                    foreach ($rawInvoices as $inv) {
                        $invDetails = $inv['invoice_details'] ?? [];
                        $subDetails = $inv['subscription_details'] ?? [];
                        $items = $invDetails['items'] ?? [];

                        $title = '';
                        if (!empty($items[0]['description'])) {
                            $title = (string)$items[0]['description'];
                        } elseif (!empty($subDetails['domain'])) {
                            $title = 'Membership Subscription';
                        }

                        if (stripos($title, ' Setup Fee') !== false) {
                            $shortTitle = trim(str_ireplace(' Setup Fee', '', $title));
                        } else {
                            $shortTitle = trim($title);
                        }

                        $rawDate = (string)($invDetails['date'] ?? $invDetails['datepaid'] ?? '');
                        $formattedDate = '';
                        if ($rawDate !== '' && $rawDate !== '0000-00-00' && $rawDate !== '0000-00-00 00:00:00') {
                            $ts = strtotime($rawDate);
                            if ($ts > 0) {
                                $formattedDate = date('d/m/Y', $ts);
                            }
                        }

                        $total = (float)($invDetails['total'] ?? $subDetails['firstpaymentamount'] ?? $subDetails['amount'] ?? 0);
                        $invId = (string)($invDetails['id'] ?? '');

                        $txList[] = [
                            'id'          => $invId,
                            'title'       => $shortTitle ?: 'Subscription',
                            'full_title'  => $title ?: 'Membership Subscription',
                            'amount'      => $total,
                            'date'        => $rawDate,
                            'date_format' => $formattedDate ?: date('d/m/Y'),
                            'status'      => (string)($invDetails['status'] ?? 'Paid'),
                        ];
                    }

                    @file_put_contents($cacheFile, json_encode($txList, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                    return $txList;
                }
            } catch (\Throwable $e) {}
        }

        // 2. Read from Cache File if available
        if (file_exists($cacheFile)) {
            $cached = json_decode((string)file_get_contents($cacheFile), true);
            if (is_array($cached)) {
                return $cached;
            }
        }

        // 3. Fallback: Local database users_meta / post_transactions
        if ($pdo) {
            try {
                $stmtM = $pdo->prepare("SELECT `key`, `value` FROM users_meta WHERE `database` = 'users_data' AND database_id = ?");
                $stmtM->execute([$userId]);
                $uMeta = [];
                while ($row = $stmtM->fetch(PDO::FETCH_ASSOC)) {
                    $uMeta[$row['key']] = $row['value'];
                }

                if (!empty($uMeta['invoiceid'])) {
                    $subName = $uMeta['subscription_name'] ?? 'Membership Subscription';
                    $signupDate = '';
                    $stUser = $pdo->prepare("SELECT signup_date, subscription_id FROM users_data WHERE user_id = ? LIMIT 1");
                    $stUser->execute([$userId]);
                    $uRow = $stUser->fetch(PDO::FETCH_ASSOC) ?: [];
                    $sd = (string)($uRow['signup_date'] ?? '');
                    if (strlen($sd) >= 8) {
                        $signupDate = substr($sd, 6, 2) . '/' . substr($sd, 4, 2) . '/' . substr($sd, 0, 4);
                    }

                    $amount = 0.0;
                    $subId = (int)($uRow['subscription_id'] ?? 0);
                    if ($subId > 0) {
                        $stSub = $pdo->prepare("SELECT monthly_amount, initial_amount FROM subscription_types WHERE subscription_id = ? LIMIT 1");
                        $stSub->execute([$subId]);
                        if ($sRow = $stSub->fetch(PDO::FETCH_ASSOC)) {
                            $amount = (float)$sRow['monthly_amount'] + (float)$sRow['initial_amount'];
                        }
                    }

                    return [
                        [
                            'id'          => (string)$uMeta['invoiceid'],
                            'title'       => $subName,
                            'full_title'  => $subName,
                            'amount'      => $amount > 0 ? $amount : 1599.00,
                            'date'        => $sd,
                            'date_format' => $signupDate ?: date('d/m/Y'),
                            'status'      => 'Paid',
                        ]
                    ];
                }
            } catch (\Throwable $e) {}
        }

        return [];
    }
}

if (!function_exists('bd_format_lead_date')) {
    /**
     * Formats Brilliant Directories raw date (e.g. 20261021185218) into '21/10/2026 6:52 pm'
     */
    function bd_format_lead_date($raw): string {
        if (!$raw) return '';
        $digits = preg_replace('/[^0-9]/', '', (string)$raw);
        if (strlen($digits) >= 12) {
            $y = substr($digits, 0, 4);
            $m = substr($digits, 4, 2);
            $d = substr($digits, 6, 2);
            $h = (int)substr($digits, 8, 2);
            $min = substr($digits, 10, 2);
            $ampm = $h >= 12 ? 'pm' : 'am';
            $h12 = $h % 12;
            if ($h12 === 0) $h12 = 12;
            return "$d/$m/$y $h12:$min $ampm";
        }
        $ts = strtotime((string)$raw);
        return $ts > 0 ? date('d/m/Y g:i a', $ts) : (string)$raw;
    }
}

if (!function_exists('bd_get_user_leads')) {
    /**
     * Fetch member leads from database (lead_matches + leads) with optional status/keyword filters
     */
    function bd_get_user_leads(int $userId, ?PDO $pdo = null, array $filters = []): array {
        if ($userId <= 0) return [];
        if (!$pdo && function_exists('getDbConnection')) {
            $pdo = getDbConnection();
        }
        if (!$pdo) return [];

        $sql = "
            SELECT 
                COALESCE(lm.match_id, 0) AS match_id,
                l.lead_id,
                lm.user_id,
                COALESCE(lm.lead_matched, l.date_added, l.DATE) AS lead_matched,
                COALESCE(lm.lead_status, l.status, 1) AS lead_status,
                COALESCE(lm.lead_type, lm.lead_rating, '') AS my_status,
                COALESCE(lm.lead_points, 0) AS lead_points,
                COALESCE(lm.match_price, l.lead_price, 0.00) AS match_price,
                l.lead_name,
                l.lead_email,
                l.lead_phone,
                l.lead_location,
                l.lead_message,
                l.date_added AS lead_date_added
            FROM leads l
            LEFT JOIN lead_matches lm ON l.lead_id = lm.lead_id AND lm.user_id = :user_id
            WHERE (lm.user_id = :user_id OR l.utoken = :user_id_str)
        ";

        $params = [
            ':user_id' => $userId,
            ':user_id_str' => (string)$userId,
        ];

        // Status filter: 1 = Pending, 2 = Accepted, 3 = Declined, 4 = Sold Out
        $statusFilter = trim((string)($filters['status'] ?? ''));
        if ($statusFilter !== '') {
            $sql .= " AND COALESCE(lm.lead_status, l.status, 1) = :status_filter";
            $params[':status_filter'] = (int)$statusFilter;
        }

        // My Status filter: 1 = Deal Won, 2 = Deal Lost, 3 = In Progress, 5 = Needs Contact
        $myStatusFilter = trim((string)($filters['my_status'] ?? ''));
        if ($myStatusFilter !== '') {
            $sql .= " AND (COALESCE(lm.lead_type, lm.lead_rating, '') = :my_status_filter)";
            $params[':my_status_filter'] = $myStatusFilter;
        }

        // Keyword filter
        $keyword = trim((string)($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $sql .= " AND (l.lead_name LIKE :kw OR l.lead_email LIKE :kw OR l.lead_location LIKE :kw OR l.lead_message LIKE :kw OR l.lead_phone LIKE :kw)";
            $params[':kw'] = '%' . $keyword . '%';
        }

        $sql .= " GROUP BY l.lead_id ORDER BY lead_matched DESC";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Read any users_meta for lead_matches to populate my_status if needed
            $matchIds = array_filter(array_map('intval', array_column($rows, 'match_id')));
            $metaMyStatus = [];
            if (!empty($matchIds)) {
                $ph = implode(',', array_fill(0, count($matchIds), '?'));
                $stmtM = $pdo->prepare("SELECT database_id, `value` FROM users_meta WHERE `database` = 'lead_matches' AND `key` = 'my_status' AND database_id IN ($ph)");
                $stmtM->execute(array_values($matchIds));
                while ($m = $stmtM->fetch(PDO::FETCH_ASSOC)) {
                    $metaMyStatus[(int)$m['database_id']] = (string)$m['value'];
                }
            }

            $leads = [];
            foreach ($rows as $r) {
                $mid = (int)$r['match_id'];
                $myStatus = $r['my_status'];
                if (($myStatus === '' || $myStatus === null) && isset($metaMyStatus[$mid])) {
                    $myStatus = $metaMyStatus[$mid];
                }

                $leads[] = [
                    'match_id'      => $mid,
                    'lead_id'       => (int)$r['lead_id'],
                    'name'          => (string)($r['lead_name'] ?: 'Inquiry'),
                    'email'         => (string)($r['lead_email'] ?? ''),
                    'phone'         => (string)($r['lead_phone'] ?? ''),
                    'location'      => (string)($r['lead_location'] ?: 'â€”'),
                    'message'       => (string)($r['lead_message'] ?? ''),
                    'raw_date'      => (string)$r['lead_matched'],
                    'date_matched'  => bd_format_lead_date($r['lead_matched']),
                    'status'        => (int)($r['lead_status'] ?: 1),
                    'my_status'     => (string)$myStatus,
                    'price'         => (float)$r['match_price'],
                ];
            }

            return $leads;
        } catch (\Throwable $e) {
            error_log('bd_get_user_leads error: ' . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('bd_get_business_toolkit_offers')) {
    /**
     * Retrieve all active business toolkit / marketing offers grouped by category
     */
    function bd_get_business_toolkit_offers(?PDO $pdo = null): array {
        if (!$pdo && function_exists('getDbConnection')) {
            $pdo = getDbConnection();
        }
        if (!$pdo) return [];

        try {
            $stmt = $pdo->query("SELECT * FROM marketing_offers WHERE (type = 'toolkit' OR type = 'banner' OR type = '') AND status = 1 ORDER BY `order` ASC, `id` ASC");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $grouped = [];
            foreach ($rows as $r) {
                $cat = trim((string)($r['category'] ?: 'Other Tools'));
                if (!isset($grouped[$cat])) {
                    $grouped[$cat] = [];
                }
                $grouped[$cat][] = $r;
            }
            return $grouped;
        } catch (\Throwable $e) {
            error_log('bd_get_business_toolkit_offers error: ' . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('bd_get_member_profile_statistics')) {
    /**
     * Retrieve logged-in member's actual profile and post statistics from users_clicks.
     * Enforces strict user_id scoping to prevent cross-member data access.
     */
    function bd_get_member_profile_statistics(int $userId, ?PDO $pdo = null): array {
        if (!$pdo && function_exists('getDbConnection')) {
            $pdo = getDbConnection();
        }
        $result = [
            'total_post_views'    => 0,
            'total_profile_views' => 0,
            'total_views'         => 0,
            'yearly_breakdown'    => [],
            'all_clicks'          => [],
        ];
        if (!$pdo || $userId <= 0) {
            return $result;
        }

        try {
            // Strict user_id scoping to prevent cross-member data access
            $stmt = $pdo->prepare("SELECT click_id, user_id, click_type, click_name, click_from, date_clicked, click_url, post_id, is_single_post FROM users_clicks WHERE user_id = ? ORDER BY date_clicked ASC");
            $stmt->execute([$userId]);
            $clicks = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $result['all_clicks'] = $clicks;

            $totalPost = 0;
            $totalProfile = 0;
            $byYearMonth = [];
            $currentYear = date('Y');

            // Initialize current year so table always has 2026 even if empty
            $byYearMonth[$currentYear] = [
                'totals' => 0,
                'months' => [
                    '12' => 0, '11' => 0, '10' => 0, '09' => 0,
                    '08' => 0, '07' => 0, '06' => 0, '05' => 0,
                    '04' => 0, '03' => 0, '02' => 0, '01' => 0
                ]
            ];

            foreach ($clicks as $c) {
                $cType = trim((string)($c['click_type'] ?? ''));
                if (stripos($cType, 'post') !== false) {
                    $totalPost++;
                } elseif (stripos($cType, 'profile') !== false) {
                    $totalProfile++;
                }

                $d = trim((string)($c['date_clicked'] ?? ''));
                if (strlen($d) >= 6) {
                    $y = substr($d, 0, 4);
                    $m = substr($d, 4, 2);
                    if (!isset($byYearMonth[$y])) {
                        $byYearMonth[$y] = [
                            'totals' => 0,
                            'months' => [
                                '12' => 0, '11' => 0, '10' => 0, '09' => 0,
                                '08' => 0, '07' => 0, '06' => 0, '05' => 0,
                                '04' => 0, '03' => 0, '02' => 0, '01' => 0
                            ]
                        ];
                    }
                    $byYearMonth[$y]['totals']++;
                    if (isset($byYearMonth[$y]['months'][$m])) {
                        $byYearMonth[$y]['months'][$m]++;
                    }
                }
            }

            // Ensure years are sorted descending
            krsort($byYearMonth);

            $result['total_post_views']    = $totalPost;
            $result['total_profile_views'] = $totalProfile;
            $result['total_views']         = count($clicks);
            $result['yearly_breakdown']    = $byYearMonth;
        } catch (\Throwable $e) {
            error_log('bd_get_member_profile_statistics error: ' . $e->getMessage());
        }

        return $result;
    }
}

if (!function_exists('bd_sanitize_post_content')) {
    /**
     * Sanitize post content and control hyperlinks based on allow_post_links setting
     * and membership plan nofollow_links.
     *
     * @param string $content Raw HTML post body
     * @param bool $allowLiveLinks Whether hyperlinks are allowed
     * @param array|null $authorPlan Membership plan row (e.g. from getSubscription)
     * @return string Sanitized HTML
     */
    function bd_sanitize_post_content(string $content, bool $allowLiveLinks = true, ?array $authorPlan = null): string {
        if (trim($content) === '') {
            return '';
        }

        // 1. Remove dangerous script, object, embed, iframe, form, style, and applet tags (XSS Prevention)
        $content = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $content);
        $content = preg_replace('#<(?:object|embed|applet|form|button|style|meta|link)\b[^>]*>.*?</(?:object|embed|applet|form|button|style|meta|link)>#is', '', $content);
        $content = preg_replace('#<(?:object|embed|applet|form|button|style|meta|link)\b[^>]*\/?>#is', '', $content);

        // Strip non-whitelisted iframes (allow only trusted youtube/vimeo/soundcloud/google maps)
        $content = preg_replace_callback('#<iframe\b([^>]*)>.*?</iframe>#is', function($m) {
            $attrs = $m[1];
            if (preg_match('#src\s*=\s*["\'](https?://(?:www\.)?(?:youtube\.com|youtu\.be|player\.vimeo\.com|w\.soundcloud\.com|maps\.google\.com|www\.google\.com/maps)[^"\']*)["\']#i', $attrs)) {
                return $m[0];
            }
            return '';
        }, $content);

        // 2. Remove inline event handlers (onload, onerror, onclick, onmouseover, etc.)
        $content = preg_replace('/\s+on[a-zA-Z]+\s*=\s*(["\'][^"\']*["\']|[^\s>]+)/i', '', $content);

        // 3. Neutralize dangerous script protocols in attributes (javascript:, vbscript:, data:)
        $content = preg_replace('#\b(href|src)\s*=\s*(["\'])\s*(?:javascript|vbscript|data(?!\s*:\s*image)):.*?\2#i', '$1="#"', $content);

        // 4. Handle Links
        if (!$allowLiveLinks) {
            // NO: Strip all <a> tags while preserving the inner anchor text
            $content = preg_replace('/<a\b[^>]*>(.*?)<\/a>/is', '$1', $content);
            $content = preg_replace('/<\/?a\b[^>]*>/is', '', $content);
        } else {
            // YES: Normalize all <a> tags, add secure attributes and plan-specific rel
            $nofollow = (!empty($authorPlan) && ((int)($authorPlan['nofollow_links'] ?? 0) === 1 || (string)($authorPlan['nofollow_links'] ?? '') === '1'));
            $relValue = $nofollow ? 'noopener noreferrer nofollow' : 'noopener noreferrer';

            $content = preg_replace_callback('/<a\b([^>]*)>(.*?)<\/a>/is', function($m) use ($relValue) {
                $attrs = $m[1];
                $text = $m[2];

                if (preg_match('/href\s*=\s*(["\'])(.*?)\1/i', $attrs, $hm)) {
                    $href = trim($hm[2]);
                    if (preg_match('/^(?:javascript|vbscript|data):/i', $href)) {
                        return $text;
                    }
                    $isExternal = preg_match('#^(https?:)?//#i', $href);
                    $target = $isExternal ? ' target="_blank"' : '';
                    return '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '"' . $target . ' rel="' . $relValue . '">' . $text . '</a>';
                }
                return $text;
            }, $content);
        }

        return $content;
    }
}

if (!function_exists('bd_render_upcoming_events_sidebar_html')) {
    /**
     * Task 46: Render the Upcoming Events sidebar module (matching Main BD widget 194).
     * Strictly intended for Event Results pages only, rendered directly below Step-wise Filters.
     */
    function bd_render_upcoming_events_sidebar_html(?PDO $pdo, string $basePath): string {
        $basePath = rtrim($basePath, '/');
        if (!$pdo && function_exists('getDbConnection')) {
            try {
                $pdo = getDbConnection();
            } catch (\Throwable $e) {
                $pdo = null;
            }
        }

        // Resolve default website timezone dynamically (matching Main BD: website_timezone -> PHP default -> UTC)
        $defaultTzName = '';
        if ($pdo) {
            try {
                $stTz = $pdo->query("SELECT `result` FROM `website_settings` WHERE `field` = 'website_timezone' AND TRIM(COALESCE(`result`, '')) != '' LIMIT 1");
                if ($stTz) {
                    $tzVal = trim((string)$stTz->fetchColumn());
                    if ($tzVal !== '') {
                        $defaultTzName = $tzVal;
                    }
                }
            } catch (\Throwable $e) {}
        }
        $defaultTz = null;
        foreach ([$defaultTzName, date_default_timezone_get(), 'UTC'] as $tzCand) {
            $tzCand = trim((string)$tzCand);
            if ($tzCand === '') {
                continue;
            }
            try {
                $defaultTz = new \DateTimeZone($tzCand);
                break;
            } catch (\Throwable $e) {
                $defaultTz = null;
            }
        }
        if (!$defaultTz) {
            $defaultTz = new \DateTimeZone('UTC');
        }

        $parseDateTime = static function (string $rawDate, string $rawTime, string $allDay, \DateTimeZone $tz, bool $isEnd): ?\DateTime {
            $rawDate = trim($rawDate);
            if ($rawDate === '') {
                return null;
            }
            $digits = preg_replace('/[^0-9]/', '', $rawDate);
            if (strlen($digits) < 8) {
                return null;
            }
            $ymd = substr($digits, 0, 4) . '-' . substr($digits, 4, 2) . '-' . substr($digits, 6, 2);
            $rawTime = trim($rawTime);
            $dt = false;

            if ($allDay === '1' || $rawTime === '') {
                if ($allDay !== '1' && strlen($digits) >= 14) {
                    $tStr = substr($digits, 8, 2) . ':' . substr($digits, 10, 2) . ':' . substr($digits, 12, 2);
                    $dt = \DateTime::createFromFormat('Y-m-d H:i:s', $ymd . ' ' . $tStr, $tz);
                }
                if (!$dt) {
                    $fallbackTime = $isEnd ? '23:59:59' : '00:00:00';
                    $dt = \DateTime::createFromFormat('Y-m-d H:i:s', $ymd . ' ' . $fallbackTime, $tz);
                }
            } else {
                foreach (['Y-m-d g:i A', 'Y-m-d g:i:s A', 'Y-m-d h:i A', 'Y-m-d H:i', 'Y-m-d H:i:s'] as $fmt) {
                    $tryDt = \DateTime::createFromFormat($fmt, $ymd . ' ' . $rawTime, $tz);
                    if ($tryDt instanceof \DateTime) {
                        $dt = $tryDt;
                        break;
                    }
                }
                if (!$dt) {
                    try {
                        $dt = new \DateTime($ymd . ' ' . $rawTime, $tz);
                    } catch (\Throwable $e) {
                        $fallbackTime = $isEnd ? '23:59:59' : '00:00:00';
                        $dt = \DateTime::createFromFormat('Y-m-d H:i:s', $ymd . ' ' . $fallbackTime, $tz);
                    }
                }
            }
            return ($dt instanceof \DateTime) ? $dt : null;
        };

        $upcomingEvents = [];
        if ($pdo) {
            try {
                $ueRows = [];
                $ueIds = [];
                $st = $pdo->query("SELECT
                        dp.post_id,
                        dp.post_title,
                        dp.post_filename,
                        dp.post_image,
                        dp.post_start_date,
                        dp.post_expire_date,
                        dp.post_live_date,
                        dp.post_location,
                        dp.post_status
                    FROM `data_posts` AS dp
                    INNER JOIN `users_data` AS ud ON dp.user_id = ud.user_id
                    WHERE dp.data_id = 8
                      AND dp.post_status = 1
                      AND ud.active = 2
                      AND TRIM(COALESCE(dp.post_filename, '')) != ''
                    ORDER BY dp.post_start_date ASC, dp.post_id ASC");
                if ($st) {
                    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                        $pid = (int)($row['post_id'] ?? 0);
                        if ($pid > 0) {
                            $ueRows[] = $row;
                            $ueIds[] = $pid;
                        }
                    }
                }

                $ueMeta = [];
                if (!empty($ueIds)) {
                    $idList = implode(',', array_unique(array_map('intval', $ueIds)));
                    $stM = $pdo->query("SELECT `database_id`, `key`, `value` FROM `users_meta` WHERE `database` = 'data_posts' AND `database_id` IN ($idList) AND `key` IN ('start_time', 'end_time', 'event_all_day', 'event_venue_type', 'event_timezone', 'timezone', 'post_venue')");
                    if ($stM) {
                        foreach ($stM->fetchAll(PDO::FETCH_ASSOC) ?: [] as $mr) {
                            $mid = (int)($mr['database_id'] ?? 0);
                            $mk  = (string)($mr['key'] ?? '');
                            $mv  = trim((string)($mr['value'] ?? ''));
                            if ($mid > 0 && $mk !== '') {
                                $ueMeta[$mid][$mk] = $mv;
                            }
                        }
                    }
                }

                foreach ($ueRows as $row) {
                    $pid = (int)$row['post_id'];
                    $m   = $ueMeta[$pid] ?? [];
                    $allDay      = trim((string)($m['event_all_day'] ?? '0'));
                    $startTime   = trim((string)($m['start_time'] ?? ''));
                    $endTime     = trim((string)($m['end_time'] ?? ''));
                    $venueType   = strtolower(trim((string)($m['event_venue_type'] ?? '')));
                    $postVenue   = trim((string)($m['post_venue'] ?? ''));
                    $eventTzName = !empty($m['event_timezone']) ? $m['event_timezone'] : ($m['timezone'] ?? '');

                    $evTz = $defaultTz;
                    if ($eventTzName !== '') {
                        try {
                            $evTz = new \DateTimeZone($eventTzName);
                        } catch (\Throwable $e) {
                            $evTz = $defaultTz;
                        }
                    }

                    $nowDt = new \DateTime('now', $evTz);
                    $startRaw = trim((string)($row['post_start_date'] ?? ''));
                    $endRaw   = trim((string)($row['post_expire_date'] ?? ''));
                    if ($startRaw === '') {
                        continue;
                    }

                    $startDt = $parseDateTime($startRaw, $startTime, $allDay, $evTz, false);
                    if (!$startDt) {
                        continue;
                    }
                    $endDt = $parseDateTime($endRaw !== '' ? $endRaw : $startRaw, $endTime, $allDay, $evTz, true);
                    if (!$endDt) {
                        $endDt = clone $startDt;
                    }

                    // Exclude past, already-started, and ended events
                    if ($startDt <= $nowDt || $endDt <= $nowDt) {
                        continue;
                    }

                    $title = trim((string)($row['post_title'] ?? ''));
                    if ($title === '') {
                        continue;
                    }
                    $slug = ltrim(trim((string)($row['post_filename'] ?? '')), '/');
                    if ($slug === '') {
                        continue;
                    }
                    $href = $basePath . '/' . $slug;

                    $img = trim(str_replace("'", '', (string)($row['post_image'] ?? '')));
                    if ($venueType === 'online') {
                        $locText = 'Online Event';
                    } else {
                        $locRaw = trim((string)($row['post_location'] ?? ''));
                        $locText = ($locRaw !== '') ? $locRaw : (($postVenue !== '') ? $postVenue : 'Online Event');
                    }

                    $dateLabel = $startDt->format('M j, Y');
                    if ($allDay !== '1' && $startTime !== '') {
                        $dateLabel .= ' &middot; ' . $startDt->format('g:i A');
                    }

                    $upcomingEvents[] = [
                        'post_id'    => $pid,
                        'title'      => $title,
                        'href'       => $href,
                        'image'      => $img,
                        'date_label' => $dateLabel,
                        'location'   => $locText,
                        'is_online'  => ($locText === 'Online Event'),
                        'start_ts'   => $startDt->getTimestamp(),
                    ];
                }
            } catch (\Throwable $e) {
                $upcomingEvents = [];
            }
        }

        usort($upcomingEvents, static function (array $a, array $b): int {
            if ($a['start_ts'] === $b['start_ts']) {
                return $a['post_id'] <=> $b['post_id'];
            }
            return $a['start_ts'] <=> $b['start_ts'];
        });
        $upcomingEvents = array_slice($upcomingEvents, 0, 3);

        // Ensure $_ENV['form_name'] is available for widgets that call getForm('', $_ENV['form_name'], $w)
        if (empty($_ENV['form_name']) && !empty($context['form_name'])) {
            $_ENV['form_name'] = (string)$context['form_name'];
        }
        ob_start();
        ?>
<style>
#event-upcoming-events-module .ue-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin: 0;
    padding: 0;
    list-style: none;
}
#event-upcoming-events-module .ue-item {
    display: flex;
    gap: 10px;
    align-items: flex-start;
    padding-bottom: 12px;
    border-bottom: 1px solid #edf2f7;
}
#event-upcoming-events-module .ue-item:last-child {
    padding-bottom: 0;
    border-bottom: 0;
}
#event-upcoming-events-module .ue-thumb-link {
    flex: 0 0 56px;
    width: 56px;
    height: 56px;
    border-radius: 5px;
    overflow: hidden;
    background: #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #e2e8f0;
    text-decoration: none;
}
#event-upcoming-events-module .ue-thumb-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
#event-upcoming-events-module .ue-thumb-placeholder {
    color: #94a3b8;
    font-size: 20px;
}
#event-upcoming-events-module .ue-body {
    flex: 1 1 auto;
    min-width: 0;
}
#event-upcoming-events-module .ue-title {
    margin: 0 0 4px 0;
    font-size: 13.5px;
    font-weight: 700;
    line-height: 1.3;
    color: #1e293b;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
#event-upcoming-events-module .ue-title a {
    color: #1e293b;
    text-decoration: none;
}
#event-upcoming-events-module .ue-title a:hover {
    color: #273c75;
    text-decoration: underline;
}
#event-upcoming-events-module .ue-meta {
    font-size: 12px;
    color: #475569;
    line-height: 1.4;
    margin-bottom: 3px;
    word-break: break-word;
}
#event-upcoming-events-module .ue-meta i {
    width: 13px;
    text-align: center;
    color: #273c75;
    margin-right: 3px;
}
#event-upcoming-events-module .ue-view-link {
    display: inline-block;
    margin-top: 5px;
    padding: 3px 9px;
    font-size: 11.5px;
    font-weight: 600;
    color: #ffffff;
    background: #273c75;
    border-radius: 3px;
    text-decoration: none;
    line-height: 1.4;
}
#event-upcoming-events-module .ue-view-link:hover,
#event-upcoming-events-module .ue-view-link:focus {
    background: #1e2f5c;
    color: #ffffff;
    text-decoration: none;
}
#event-upcoming-events-module .ue-empty {
    margin: 0;
    padding: 10px 4px;
    text-align: center;
    font-size: 13px;
    color: #64748b;
}
</style>
<div class="module" id="event-upcoming-events-module">
    <h3 class="sm-text-center">Upcoming Events</h3>
    <div class="clearfix"></div>
    <?php if (empty($upcomingEvents)) { ?>
        <p class="ue-empty">No upcoming events</p>
    <?php } else { ?>
        <ul class="ue-list">
            <?php foreach ($upcomingEvents as $ue) { ?>
                <li class="ue-item">
                    <a href="<?php echo htmlspecialchars($ue['href'], ENT_QUOTES, 'UTF-8'); ?>" class="ue-thumb-link" aria-label="<?php echo htmlspecialchars($ue['title'], ENT_QUOTES, 'UTF-8'); ?>">
                        <?php if ($ue['image'] !== '') { ?>
                            <img src="<?php echo htmlspecialchars($ue['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($ue['title'], ENT_QUOTES, 'UTF-8'); ?>" class="ue-thumb-img" loading="lazy">
                        <?php } else { ?>
                            <i class="fa fa-calendar ue-thumb-placeholder" aria-hidden="true"></i>
                        <?php } ?>
                    </a>
                    <div class="ue-body">
                        <h4 class="ue-title">
                            <a href="<?php echo htmlspecialchars($ue['href'], ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars($ue['title'], ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                        </h4>
                        <div class="ue-meta">
                            <i class="fa fa-clock-o" aria-hidden="true"></i>
                            <?php echo $ue['date_label']; ?>
                        </div>
                        <div class="ue-meta">
                            <i class="fa <?php echo $ue['is_online'] ? 'fa-globe' : 'fa-map-marker'; ?>" aria-hidden="true"></i>
                            <?php echo htmlspecialchars($ue['location'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <a href="<?php echo htmlspecialchars($ue['href'], ENT_QUOTES, 'UTF-8'); ?>" class="ue-view-link">
                            View Event
                        </a>
                    </div>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>
    <div class="clearfix"></div>
</div>
        <?php
        return (string)ob_get_clean();
    }
}

if (!function_exists('bd_render_upcoming_events_sidebar_html')) {
    /**
     * Task 46: Render the Upcoming Events sidebar module (matching Main BD widget 194).
     * Strictly intended for Event Results pages only, rendered directly below Step-wise Filters.
     */
    function bd_render_upcoming_events_sidebar_html(?PDO $pdo, string $basePath): string {
        $basePath = rtrim($basePath, '/');
        if (!$pdo && function_exists('getDbConnection')) {
            try {
                $pdo = getDbConnection();
            } catch (\Throwable $e) {
                $pdo = null;
            }
        }

        // Resolve default website timezone dynamically (matching Main BD: website_timezone -> PHP default -> UTC)
        $defaultTzName = '';
        if ($pdo) {
            try {
                $stTz = $pdo->query("SELECT `result` FROM `website_settings` WHERE `field` = 'website_timezone' AND TRIM(COALESCE(`result`, '')) != '' LIMIT 1");
                if ($stTz) {
                    $tzVal = trim((string)$stTz->fetchColumn());
                    if ($tzVal !== '') {
                        $defaultTzName = $tzVal;
                    }
                }
            } catch (\Throwable $e) {}
        }
        $defaultTz = null;
        foreach ([$defaultTzName, date_default_timezone_get(), 'UTC'] as $tzCand) {
            $tzCand = trim((string)$tzCand);
            if ($tzCand === '') {
                continue;
            }
            try {
                $defaultTz = new \DateTimeZone($tzCand);
                break;
            } catch (\Throwable $e) {
                $defaultTz = null;
            }
        }
        if (!$defaultTz) {
            $defaultTz = new \DateTimeZone('UTC');
        }

        $parseDateTime = static function (string $rawDate, string $rawTime, string $allDay, \DateTimeZone $tz, bool $isEnd): ?\DateTime {
            $rawDate = trim($rawDate);
            if ($rawDate === '') {
                return null;
            }
            $digits = preg_replace('/[^0-9]/', '', $rawDate);
            if (strlen($digits) < 8) {
                return null;
            }
            $ymd = substr($digits, 0, 4) . '-' . substr($digits, 4, 2) . '-' . substr($digits, 6, 2);
            $rawTime = trim($rawTime);
            $dt = false;

            if ($allDay === '1' || $rawTime === '') {
                if ($allDay !== '1' && strlen($digits) >= 14) {
                    $tStr = substr($digits, 8, 2) . ':' . substr($digits, 10, 2) . ':' . substr($digits, 12, 2);
                    $dt = \DateTime::createFromFormat('Y-m-d H:i:s', $ymd . ' ' . $tStr, $tz);
                }
                if (!$dt) {
                    $fallbackTime = $isEnd ? '23:59:59' : '00:00:00';
                    $dt = \DateTime::createFromFormat('Y-m-d H:i:s', $ymd . ' ' . $fallbackTime, $tz);
                }
            } else {
                foreach (['Y-m-d g:i A', 'Y-m-d g:i:s A', 'Y-m-d h:i A', 'Y-m-d H:i', 'Y-m-d H:i:s'] as $fmt) {
                    $tryDt = \DateTime::createFromFormat($fmt, $ymd . ' ' . $rawTime, $tz);
                    if ($tryDt instanceof \DateTime) {
                        $dt = $tryDt;
                        break;
                    }
                }
                if (!$dt) {
                    try {
                        $dt = new \DateTime($ymd . ' ' . $rawTime, $tz);
                    } catch (\Throwable $e) {
                        $fallbackTime = $isEnd ? '23:59:59' : '00:00:00';
                        $dt = \DateTime::createFromFormat('Y-m-d H:i:s', $ymd . ' ' . $fallbackTime, $tz);
                    }
                }
            }
            return ($dt instanceof \DateTime) ? $dt : null;
        };

        $upcomingEvents = [];
        if ($pdo) {
            try {
                $ueRows = [];
                $ueIds = [];
                $st = $pdo->query("SELECT
                        dp.post_id,
                        dp.post_title,
                        dp.post_filename,
                        dp.post_image,
                        dp.post_start_date,
                        dp.post_expire_date,
                        dp.post_live_date,
                        dp.post_location,
                        dp.post_status
                    FROM `data_posts` AS dp
                    INNER JOIN `users_data` AS ud ON dp.user_id = ud.user_id
                    WHERE dp.data_id = 8
                      AND dp.post_status = 1
                      AND ud.active = 2
                      AND TRIM(COALESCE(dp.post_filename, '')) != ''
                    ORDER BY dp.post_start_date ASC, dp.post_id ASC");
                if ($st) {
                    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                        $pid = (int)($row['post_id'] ?? 0);
                        if ($pid > 0) {
                            $ueRows[] = $row;
                            $ueIds[] = $pid;
                        }
                    }
                }

                $ueMeta = [];
                if (!empty($ueIds)) {
                    $idList = implode(',', array_unique(array_map('intval', $ueIds)));
                    $stM = $pdo->query("SELECT `database_id`, `key`, `value` FROM `users_meta` WHERE `database` = 'data_posts' AND `database_id` IN ($idList) AND `key` IN ('start_time', 'end_time', 'event_all_day', 'event_venue_type', 'event_timezone', 'timezone', 'post_venue')");
                    if ($stM) {
                        foreach ($stM->fetchAll(PDO::FETCH_ASSOC) ?: [] as $mr) {
                            $mid = (int)($mr['database_id'] ?? 0);
                            $mk  = (string)($mr['key'] ?? '');
                            $mv  = trim((string)($mr['value'] ?? ''));
                            if ($mid > 0 && $mk !== '') {
                                $ueMeta[$mid][$mk] = $mv;
                            }
                        }
                    }
                }

                foreach ($ueRows as $row) {
                    $pid = (int)$row['post_id'];
                    $m   = $ueMeta[$pid] ?? [];
                    $allDay      = trim((string)($m['event_all_day'] ?? '0'));
                    $startTime   = trim((string)($m['start_time'] ?? ''));
                    $endTime     = trim((string)($m['end_time'] ?? ''));
                    $venueType   = strtolower(trim((string)($m['event_venue_type'] ?? '')));
                    $postVenue   = trim((string)($m['post_venue'] ?? ''));
                    $eventTzName = !empty($m['event_timezone']) ? $m['event_timezone'] : ($m['timezone'] ?? '');

                    $evTz = $defaultTz;
                    if ($eventTzName !== '') {
                        try {
                            $evTz = new \DateTimeZone($eventTzName);
                        } catch (\Throwable $e) {
                            $evTz = $defaultTz;
                        }
                    }

                    $nowDt = new \DateTime('now', $evTz);
                    $startRaw = trim((string)($row['post_start_date'] ?? ''));
                    $endRaw   = trim((string)($row['post_expire_date'] ?? ''));
                    if ($startRaw === '') {
                        continue;
                    }

                    $startDt = $parseDateTime($startRaw, $startTime, $allDay, $evTz, false);
                    if (!$startDt) {
                        continue;
                    }
                    $endDt = $parseDateTime($endRaw !== '' ? $endRaw : $startRaw, $endTime, $allDay, $evTz, true);
                    if (!$endDt) {
                        $endDt = clone $startDt;
                    }

                    // Exclude past, already-started, and ended events
                    if ($startDt <= $nowDt || $endDt <= $nowDt) {
                        continue;
                    }

                    $title = trim((string)($row['post_title'] ?? ''));
                    if ($title === '') {
                        continue;
                    }
                    $slug = ltrim(trim((string)($row['post_filename'] ?? '')), '/');
                    if ($slug === '') {
                        continue;
                    }
                    $href = $basePath . '/' . $slug;

                    $img = trim(str_replace("'", '', (string)($row['post_image'] ?? '')));
                    if ($venueType === 'online') {
                        $locText = 'Online Event';
                    } else {
                        $locRaw = trim((string)($row['post_location'] ?? ''));
                        $locText = ($locRaw !== '') ? $locRaw : (($postVenue !== '') ? $postVenue : 'Online Event');
                    }

                    $dateLabel = $startDt->format('M j, Y');
                    if ($allDay !== '1' && $startTime !== '') {
                        $dateLabel .= ' &middot; ' . $startDt->format('g:i A');
                    }

                    $upcomingEvents[] = [
                        'post_id'    => $pid,
                        'title'      => $title,
                        'href'       => $href,
                        'image'      => $img,
                        'date_label' => $dateLabel,
                        'location'   => $locText,
                        'is_online'  => ($locText === 'Online Event'),
                        'start_ts'   => $startDt->getTimestamp(),
                    ];
                }
            } catch (\Throwable $e) {
                $upcomingEvents = [];
            }
        }

        usort($upcomingEvents, static function (array $a, array $b): int {
            if ($a['start_ts'] === $b['start_ts']) {
                return $a['post_id'] <=> $b['post_id'];
            }
            return $a['start_ts'] <=> $b['start_ts'];
        });
        $upcomingEvents = array_slice($upcomingEvents, 0, 3);

        // Ensure $_ENV['form_name'] is available for widgets that call getForm('', $_ENV['form_name'], $w)
        if (empty($_ENV['form_name']) && !empty($context['form_name'])) {
            $_ENV['form_name'] = (string)$context['form_name'];
        }
        ob_start();
        ?>
<style>
#event-upcoming-events-module .ue-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin: 0;
    padding: 0;
    list-style: none;
}
#event-upcoming-events-module .ue-item {
    display: flex;
    gap: 10px;
    align-items: flex-start;
    padding-bottom: 12px;
    border-bottom: 1px solid #edf2f7;
}
#event-upcoming-events-module .ue-item:last-child {
    padding-bottom: 0;
    border-bottom: 0;
}
#event-upcoming-events-module .ue-thumb-link {
    flex: 0 0 56px;
    width: 56px;
    height: 56px;
    border-radius: 5px;
    overflow: hidden;
    background: #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #e2e8f0;
    text-decoration: none;
}
#event-upcoming-events-module .ue-thumb-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
#event-upcoming-events-module .ue-thumb-placeholder {
    color: #94a3b8;
    font-size: 20px;
}
#event-upcoming-events-module .ue-body {
    flex: 1 1 auto;
    min-width: 0;
}
#event-upcoming-events-module .ue-title {
    margin: 0 0 4px 0;
    font-size: 13.5px;
    font-weight: 700;
    line-height: 1.3;
    color: #1e293b;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
#event-upcoming-events-module .ue-title a {
    color: #1e293b;
    text-decoration: none;
}
#event-upcoming-events-module .ue-title a:hover {
    color: #273c75;
    text-decoration: underline;
}
#event-upcoming-events-module .ue-meta {
    font-size: 12px;
    color: #475569;
    line-height: 1.4;
    margin-bottom: 3px;
    word-break: break-word;
}
#event-upcoming-events-module .ue-meta i {
    width: 13px;
    text-align: center;
    color: #273c75;
    margin-right: 3px;
}
#event-upcoming-events-module .ue-view-link {
    display: inline-block;
    margin-top: 5px;
    padding: 3px 9px;
    font-size: 11.5px;
    font-weight: 600;
    color: #ffffff;
    background: #273c75;
    border-radius: 3px;
    text-decoration: none;
    line-height: 1.4;
}
#event-upcoming-events-module .ue-view-link:hover,
#event-upcoming-events-module .ue-view-link:focus {
    background: #1e2f5c;
    color: #ffffff;
    text-decoration: none;
}
#event-upcoming-events-module .ue-empty {
    margin: 0;
    padding: 10px 4px;
    text-align: center;
    font-size: 13px;
    color: #64748b;
}
</style>
<div class="module" id="event-upcoming-events-module">
    <h3 class="sm-text-center">Upcoming Events</h3>
    <div class="clearfix"></div>
    <?php if (empty($upcomingEvents)) { ?>
        <p class="ue-empty">No upcoming events</p>
    <?php } else { ?>
        <ul class="ue-list">
            <?php foreach ($upcomingEvents as $ue) { ?>
                <li class="ue-item">
                    <a href="<?php echo htmlspecialchars($ue['href'], ENT_QUOTES, 'UTF-8'); ?>" class="ue-thumb-link" aria-label="<?php echo htmlspecialchars($ue['title'], ENT_QUOTES, 'UTF-8'); ?>">
                        <?php if ($ue['image'] !== '') { ?>
                            <img src="<?php echo htmlspecialchars($ue['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($ue['title'], ENT_QUOTES, 'UTF-8'); ?>" class="ue-thumb-img" loading="lazy">
                        <?php } else { ?>
                            <i class="fa fa-calendar ue-thumb-placeholder" aria-hidden="true"></i>
                        <?php } ?>
                    </a>
                    <div class="ue-body">
                        <h4 class="ue-title">
                            <a href="<?php echo htmlspecialchars($ue['href'], ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars($ue['title'], ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                        </h4>
                        <div class="ue-meta">
                            <i class="fa fa-clock-o" aria-hidden="true"></i>
                            <?php echo $ue['date_label']; ?>
                        </div>
                        <div class="ue-meta">
                            <i class="fa <?php echo $ue['is_online'] ? 'fa-globe' : 'fa-map-marker'; ?>" aria-hidden="true"></i>
                            <?php echo htmlspecialchars($ue['location'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <a href="<?php echo htmlspecialchars($ue['href'], ENT_QUOTES, 'UTF-8'); ?>" class="ue-view-link">
                            View Event
                        </a>
                    </div>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>
    <div class="clearfix"></div>
</div>
        <?php
        return (string)ob_get_clean();
    }
}

if (!function_exists('bd_format_live_links')) {
    /**
     * Format hyperlinks in post body for frontend display.
     * When allowLiveLinks is true: ensures clickable links and auto-links plain text URLs safely.
     * When allowLiveLinks is false: ensures no hyperlinks are clickable in the post body.
     *
     * @param string $content
     * @param bool $allowLiveLinks
     * @param array|null $authorPlan
     * @return string
     */
    function bd_format_live_links(string $content, bool $allowLiveLinks = true, ?array $authorPlan = null): string {
        if (trim($content) === '') {
            return '';
        }

        if (!$allowLiveLinks) {
            // Strip any existing <a> tags
            $content = preg_replace('/<a\b[^>]*>(.*?)<\/a>/is', '$1', $content);
            return preg_replace('/<\/?a\b[^>]*>/is', '', $content);
        }

        // Sanitize existing markup
        $content = bd_sanitize_post_content($content, true, $authorPlan);

        // Auto-link plain text URLs not already enclosed in <a> tags or attributes
        $nofollow = (!empty($authorPlan) && ((int)($authorPlan['nofollow_links'] ?? 0) === 1 || (string)($authorPlan['nofollow_links'] ?? '') === '1'));
        $relValue = $nofollow ? 'noopener noreferrer nofollow' : 'noopener noreferrer';

        $pattern = '~(?:<a\b[^>]*>.*?</a>|<[^>]+>)|(?P<url>(?:https?://|www\.)[^\s<]+[^\s<.,:;"\'\]\)])~is';
        $content = preg_replace_callback($pattern, function($m) use ($relValue) {
            if (!empty($m['url'])) {
                $url = $m['url'];
                $href = (stripos($url, 'http') === 0) ? $url : 'https://' . $url;
                return '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="' . $relValue . '">' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '</a>';
            }
            return $m[0];
        }, $content);

        return $content;
    }
}

if (!function_exists('bd_render_upcoming_events_sidebar_html')) {
    /**
     * Task 46: Render the Upcoming Events sidebar module (matching Main BD widget 194).
     * Strictly intended for Event Results pages only, rendered directly below Step-wise Filters.
     */
    function bd_render_upcoming_events_sidebar_html(?PDO $pdo, string $basePath): string {
        $basePath = rtrim($basePath, '/');
        if (!$pdo && function_exists('getDbConnection')) {
            try {
                $pdo = getDbConnection();
            } catch (\Throwable $e) {
                $pdo = null;
            }
        }

        // Resolve default website timezone dynamically (matching Main BD: website_timezone -> PHP default -> UTC)
        $defaultTzName = '';
        if ($pdo) {
            try {
                $stTz = $pdo->query("SELECT `result` FROM `website_settings` WHERE `field` = 'website_timezone' AND TRIM(COALESCE(`result`, '')) != '' LIMIT 1");
                if ($stTz) {
                    $tzVal = trim((string)$stTz->fetchColumn());
                    if ($tzVal !== '') {
                        $defaultTzName = $tzVal;
                    }
                }
            } catch (\Throwable $e) {}
        }
        $defaultTz = null;
        foreach ([$defaultTzName, date_default_timezone_get(), 'UTC'] as $tzCand) {
            $tzCand = trim((string)$tzCand);
            if ($tzCand === '') {
                continue;
            }
            try {
                $defaultTz = new \DateTimeZone($tzCand);
                break;
            } catch (\Throwable $e) {
                $defaultTz = null;
            }
        }
        if (!$defaultTz) {
            $defaultTz = new \DateTimeZone('UTC');
        }

        $parseDateTime = static function (string $rawDate, string $rawTime, string $allDay, \DateTimeZone $tz, bool $isEnd): ?\DateTime {
            $rawDate = trim($rawDate);
            if ($rawDate === '') {
                return null;
            }
            $digits = preg_replace('/[^0-9]/', '', $rawDate);
            if (strlen($digits) < 8) {
                return null;
            }
            $ymd = substr($digits, 0, 4) . '-' . substr($digits, 4, 2) . '-' . substr($digits, 6, 2);
            $rawTime = trim($rawTime);
            $dt = false;

            if ($allDay === '1' || $rawTime === '') {
                if ($allDay !== '1' && strlen($digits) >= 14) {
                    $tStr = substr($digits, 8, 2) . ':' . substr($digits, 10, 2) . ':' . substr($digits, 12, 2);
                    $dt = \DateTime::createFromFormat('Y-m-d H:i:s', $ymd . ' ' . $tStr, $tz);
                }
                if (!$dt) {
                    $fallbackTime = $isEnd ? '23:59:59' : '00:00:00';
                    $dt = \DateTime::createFromFormat('Y-m-d H:i:s', $ymd . ' ' . $fallbackTime, $tz);
                }
            } else {
                foreach (['Y-m-d g:i A', 'Y-m-d g:i:s A', 'Y-m-d h:i A', 'Y-m-d H:i', 'Y-m-d H:i:s'] as $fmt) {
                    $tryDt = \DateTime::createFromFormat($fmt, $ymd . ' ' . $rawTime, $tz);
                    if ($tryDt instanceof \DateTime) {
                        $dt = $tryDt;
                        break;
                    }
                }
                if (!$dt) {
                    try {
                        $dt = new \DateTime($ymd . ' ' . $rawTime, $tz);
                    } catch (\Throwable $e) {
                        $fallbackTime = $isEnd ? '23:59:59' : '00:00:00';
                        $dt = \DateTime::createFromFormat('Y-m-d H:i:s', $ymd . ' ' . $fallbackTime, $tz);
                    }
                }
            }
            return ($dt instanceof \DateTime) ? $dt : null;
        };

        $upcomingEvents = [];
        if ($pdo) {
            try {
                $ueRows = [];
                $ueIds = [];
                $st = $pdo->query("SELECT
                        dp.post_id,
                        dp.post_title,
                        dp.post_filename,
                        dp.post_image,
                        dp.post_start_date,
                        dp.post_expire_date,
                        dp.post_live_date,
                        dp.post_location,
                        dp.post_status
                    FROM `data_posts` AS dp
                    INNER JOIN `users_data` AS ud ON dp.user_id = ud.user_id
                    WHERE dp.data_id = 8
                      AND dp.post_status = 1
                      AND ud.active = 2
                      AND TRIM(COALESCE(dp.post_filename, '')) != ''
                    ORDER BY dp.post_start_date ASC, dp.post_id ASC");
                if ($st) {
                    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                        $pid = (int)($row['post_id'] ?? 0);
                        if ($pid > 0) {
                            $ueRows[] = $row;
                            $ueIds[] = $pid;
                        }
                    }
                }

                $ueMeta = [];
                if (!empty($ueIds)) {
                    $idList = implode(',', array_unique(array_map('intval', $ueIds)));
                    $stM = $pdo->query("SELECT `database_id`, `key`, `value` FROM `users_meta` WHERE `database` = 'data_posts' AND `database_id` IN ($idList) AND `key` IN ('start_time', 'end_time', 'event_all_day', 'event_venue_type', 'event_timezone', 'timezone', 'post_venue')");
                    if ($stM) {
                        foreach ($stM->fetchAll(PDO::FETCH_ASSOC) ?: [] as $mr) {
                            $mid = (int)($mr['database_id'] ?? 0);
                            $mk  = (string)($mr['key'] ?? '');
                            $mv  = trim((string)($mr['value'] ?? ''));
                            if ($mid > 0 && $mk !== '') {
                                $ueMeta[$mid][$mk] = $mv;
                            }
                        }
                    }
                }

                foreach ($ueRows as $row) {
                    $pid = (int)$row['post_id'];
                    $m   = $ueMeta[$pid] ?? [];
                    $allDay      = trim((string)($m['event_all_day'] ?? '0'));
                    $startTime   = trim((string)($m['start_time'] ?? ''));
                    $endTime     = trim((string)($m['end_time'] ?? ''));
                    $venueType   = strtolower(trim((string)($m['event_venue_type'] ?? '')));
                    $postVenue   = trim((string)($m['post_venue'] ?? ''));
                    $eventTzName = !empty($m['event_timezone']) ? $m['event_timezone'] : ($m['timezone'] ?? '');

                    $evTz = $defaultTz;
                    if ($eventTzName !== '') {
                        try {
                            $evTz = new \DateTimeZone($eventTzName);
                        } catch (\Throwable $e) {
                            $evTz = $defaultTz;
                        }
                    }

                    $nowDt = new \DateTime('now', $evTz);
                    $startRaw = trim((string)($row['post_start_date'] ?? ''));
                    $endRaw   = trim((string)($row['post_expire_date'] ?? ''));
                    if ($startRaw === '') {
                        continue;
                    }

                    $startDt = $parseDateTime($startRaw, $startTime, $allDay, $evTz, false);
                    if (!$startDt) {
                        continue;
                    }
                    $endDt = $parseDateTime($endRaw !== '' ? $endRaw : $startRaw, $endTime, $allDay, $evTz, true);
                    if (!$endDt) {
                        $endDt = clone $startDt;
                    }

                    // Exclude past, already-started, and ended events
                    if ($startDt <= $nowDt || $endDt <= $nowDt) {
                        continue;
                    }

                    $title = trim((string)($row['post_title'] ?? ''));
                    if ($title === '') {
                        continue;
                    }
                    $slug = ltrim(trim((string)($row['post_filename'] ?? '')), '/');
                    if ($slug === '') {
                        continue;
                    }
                    $href = $basePath . '/' . $slug;

                    $img = trim(str_replace("'", '', (string)($row['post_image'] ?? '')));
                    if ($venueType === 'online') {
                        $locText = 'Online Event';
                    } else {
                        $locRaw = trim((string)($row['post_location'] ?? ''));
                        $locText = ($locRaw !== '') ? $locRaw : (($postVenue !== '') ? $postVenue : 'Online Event');
                    }

                    $dateLabel = $startDt->format('M j, Y');
                    if ($allDay !== '1' && $startTime !== '') {
                        $dateLabel .= ' &middot; ' . $startDt->format('g:i A');
                    }

                    $upcomingEvents[] = [
                        'post_id'    => $pid,
                        'title'      => $title,
                        'href'       => $href,
                        'image'      => $img,
                        'date_label' => $dateLabel,
                        'location'   => $locText,
                        'is_online'  => ($locText === 'Online Event'),
                        'start_ts'   => $startDt->getTimestamp(),
                    ];
                }
            } catch (\Throwable $e) {
                $upcomingEvents = [];
            }
        }

        usort($upcomingEvents, static function (array $a, array $b): int {
            if ($a['start_ts'] === $b['start_ts']) {
                return $a['post_id'] <=> $b['post_id'];
            }
            return $a['start_ts'] <=> $b['start_ts'];
        });
        $upcomingEvents = array_slice($upcomingEvents, 0, 3);

        // Ensure $_ENV['form_name'] is available for widgets that call getForm('', $_ENV['form_name'], $w)
        if (empty($_ENV['form_name']) && !empty($context['form_name'])) {
            $_ENV['form_name'] = (string)$context['form_name'];
        }
        ob_start();
        ?>
<style>
#event-upcoming-events-module .ue-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin: 0;
    padding: 0;
    list-style: none;
}
#event-upcoming-events-module .ue-item {
    display: flex;
    gap: 10px;
    align-items: flex-start;
    padding-bottom: 12px;
    border-bottom: 1px solid #edf2f7;
}
#event-upcoming-events-module .ue-item:last-child {
    padding-bottom: 0;
    border-bottom: 0;
}
#event-upcoming-events-module .ue-thumb-link {
    flex: 0 0 56px;
    width: 56px;
    height: 56px;
    border-radius: 5px;
    overflow: hidden;
    background: #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #e2e8f0;
    text-decoration: none;
}
#event-upcoming-events-module .ue-thumb-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
#event-upcoming-events-module .ue-thumb-placeholder {
    color: #94a3b8;
    font-size: 20px;
}
#event-upcoming-events-module .ue-body {
    flex: 1 1 auto;
    min-width: 0;
}
#event-upcoming-events-module .ue-title {
    margin: 0 0 4px 0;
    font-size: 13.5px;
    font-weight: 700;
    line-height: 1.3;
    color: #1e293b;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
#event-upcoming-events-module .ue-title a {
    color: #1e293b;
    text-decoration: none;
}
#event-upcoming-events-module .ue-title a:hover {
    color: #273c75;
    text-decoration: underline;
}
#event-upcoming-events-module .ue-meta {
    font-size: 12px;
    color: #475569;
    line-height: 1.4;
    margin-bottom: 3px;
    word-break: break-word;
}
#event-upcoming-events-module .ue-meta i {
    width: 13px;
    text-align: center;
    color: #273c75;
    margin-right: 3px;
}
#event-upcoming-events-module .ue-view-link {
    display: inline-block;
    margin-top: 5px;
    padding: 3px 9px;
    font-size: 11.5px;
    font-weight: 600;
    color: #ffffff;
    background: #273c75;
    border-radius: 3px;
    text-decoration: none;
    line-height: 1.4;
}
#event-upcoming-events-module .ue-view-link:hover,
#event-upcoming-events-module .ue-view-link:focus {
    background: #1e2f5c;
    color: #ffffff;
    text-decoration: none;
}
#event-upcoming-events-module .ue-empty {
    margin: 0;
    padding: 10px 4px;
    text-align: center;
    font-size: 13px;
    color: #64748b;
}
</style>
<div class="module" id="event-upcoming-events-module">
    <h3 class="sm-text-center">Upcoming Events</h3>
    <div class="clearfix"></div>
    <?php if (empty($upcomingEvents)) { ?>
        <p class="ue-empty">No upcoming events</p>
    <?php } else { ?>
        <ul class="ue-list">
            <?php foreach ($upcomingEvents as $ue) { ?>
                <li class="ue-item">
                    <a href="<?php echo htmlspecialchars($ue['href'], ENT_QUOTES, 'UTF-8'); ?>" class="ue-thumb-link" aria-label="<?php echo htmlspecialchars($ue['title'], ENT_QUOTES, 'UTF-8'); ?>">
                        <?php if ($ue['image'] !== '') { ?>
                            <img src="<?php echo htmlspecialchars($ue['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($ue['title'], ENT_QUOTES, 'UTF-8'); ?>" class="ue-thumb-img" loading="lazy">
                        <?php } else { ?>
                            <i class="fa fa-calendar ue-thumb-placeholder" aria-hidden="true"></i>
                        <?php } ?>
                    </a>
                    <div class="ue-body">
                        <h4 class="ue-title">
                            <a href="<?php echo htmlspecialchars($ue['href'], ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars($ue['title'], ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                        </h4>
                        <div class="ue-meta">
                            <i class="fa fa-clock-o" aria-hidden="true"></i>
                            <?php echo $ue['date_label']; ?>
                        </div>
                        <div class="ue-meta">
                            <i class="fa <?php echo $ue['is_online'] ? 'fa-globe' : 'fa-map-marker'; ?>" aria-hidden="true"></i>
                            <?php echo htmlspecialchars($ue['location'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <a href="<?php echo htmlspecialchars($ue['href'], ENT_QUOTES, 'UTF-8'); ?>" class="ue-view-link">
                            View Event
                        </a>
                    </div>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>
    <div class="clearfix"></div>
</div>
        <?php
        return (string)ob_get_clean();
    }
}

