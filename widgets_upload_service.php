<?php
// widgets_upload_service.php - Core Backend Service for Widgets Upload Functionality
declare(strict_types=1);

require_once __DIR__ . '/config.php';

class WidgetsUploadService
{
    private static ?array $registryCache = null;

    /**
     * Get the full catalog registry from data/upload_targets.json
     */
    public static function getRegistry(): array
    {
        if (self::$registryCache !== null) {
            return self::$registryCache;
        }

        $regPath = defined('BD_UPLOAD_TARGETS_FILE') ? BD_UPLOAD_TARGETS_FILE : __DIR__ . '/data/upload_targets.json';
        if (!file_exists($regPath)) {
            throw new RuntimeException("Upload targets registry file not found: {$regPath}");
        }

        $jsonRaw = file_get_contents($regPath);
        $data = json_decode($jsonRaw, true);
        if (!is_array($data) || !isset($data['targets'])) {
            throw new RuntimeException("Invalid upload targets registry JSON format");
        }

        self::$registryCache = $data;
        return self::$registryCache;
    }

    /**
     * Get target configuration for a specific upload type
     */
    public static function getTargetConfig(string $typeKey): array
    {
        $reg = self::getRegistry();
        if (!isset($reg['targets'][$typeKey])) {
            throw new InvalidArgumentException("Unknown upload type: '{$typeKey}'");
        }
        return $reg['targets'][$typeKey];
    }

    /**
     * Get all target keys grouped by category
     */
    public static function getCatalogSummary(): array
    {
        $reg = self::getRegistry();
        $meta = $reg['_meta'] ?? [];
        $targets = $reg['targets'] ?? [];
        $groups = $meta['groups'] ?? [];

        $byGroup = [];
        foreach ($targets as $key => $spec) {
            $grp = $spec['group'] ?? 'other';
            if (!isset($byGroup[$grp])) {
                $byGroup[$grp] = [];
            }
            $byGroup[$grp][] = array_merge(['key' => $key], $spec);
        }

        return [
            'meta'       => $meta,
            'groups'     => $groups,
            'targets'    => $targets,
            'by_group'   => $byGroup,
            'type_count' => count($targets),
            'widget_name'=> defined('BD_UPLOAD_WIDGET_NAME') ? BD_UPLOAD_WIDGET_NAME : 'BDGS-CAU-ImageUpload'
        ];
    }

    /**
     * Compile deployable widget PHP code with shared secret and registry embedded
     */
    public static function buildWidgetCode(?string $secret = null): string
    {
        $secret = $secret ?: (defined('BD_UPLOAD_SECRET') ? BD_UPLOAD_SECRET : '');
        if (empty($secret) || strlen($secret) < 12) {
            throw new InvalidArgumentException("Upload secret must be at least 12 characters long");
        }

        $srcPath = __DIR__ . '/data/BDGS-CAU-ImageUpload.php';
        if (!file_exists($srcPath)) {
            $srcPath = __DIR__ . '/scratch/reference/bd-forge-upload-module/bd/BDGS-CAU-ImageUpload.php';
        }
        if (!file_exists($srcPath)) {
            throw new RuntimeException("Source widget template BDGS-CAU-ImageUpload.php not found");
        }

        $php = file_get_contents($srcPath);
        $reg = self::getRegistry();
        $regJson = json_encode($reg, JSON_UNESCAPED_SLASHES);
        $regB64 = base64_encode($regJson);

        $php = str_replace('__SHARED_SECRET__', $secret, $php);
        $php = str_replace('__REGISTRY_B64__', $regB64, $php);

        if (str_contains($php, '__SHARED_SECRET__') || str_contains($php, '__REGISTRY_B64__')) {
            throw new RuntimeException("Widget placeholder substitution failed");
        }

        // Verify no backslashes in code because BD strips backslashes when rendering widget_data
        if (str_contains($php, '\\')) {
            throw new RuntimeException("Widget PHP contains backslashes which will be stripped by BD parser");
        }

        if (!str_ends_with(trim($php), '?>')) {
            throw new RuntimeException("Widget PHP must end with closing tag ?>");
        }

        return $php;
    }

    /**
     * Deploy or update the widget on local database and live BD Cloud API
     */
    public static function deployWidget(?string $secret = null): array
    {
        $secret = $secret ?: (defined('BD_UPLOAD_SECRET') ? BD_UPLOAD_SECRET : '');
        $widgetName = defined('BD_UPLOAD_WIDGET_NAME') ? BD_UPLOAD_WIDGET_NAME : 'BDGS-CAU-ImageUpload';
        $phpCode = self::buildWidgetCode($secret);
        $results = [
            'status'     => 'success',
            'widget'     => $widgetName,
            'local_db'   => false,
            'live_api'   => false,
            'details'    => []
        ];

        // 1. Deploy to Local MySQL Database (data_widgets table)
        $pdo = getDbConnection();
        if ($pdo) {
            try {
                $stmtChk = $pdo->prepare("SELECT widget_id FROM `data_widgets` WHERE `widget_name` = :name LIMIT 1");
                $stmtChk->execute([':name' => $widgetName]);
                $existingId = $stmtChk->fetchColumn();

                if ($existingId) {
                    $stmtUpd = $pdo->prepare("
                        UPDATE `data_widgets` SET 
                            `widget_data` = :data, 
                            `widget_viewport` = 'admin',
                            `date_updated` = NOW(),
                            `revision_timestamp` = NOW()
                        WHERE `widget_id` = :id
                    ");
                    $stmtUpd->execute([
                        ':data' => $phpCode,
                        ':id'   => $existingId
                    ]);
                    $results['local_db'] = ['action' => 'updated', 'widget_id' => (int)$existingId];
                } else {
                    $stmtIns = $pdo->prepare("
                        INSERT INTO `data_widgets` 
                        (`widget_name`, `widget_type`, `widget_data`, `widget_viewport`, `date_updated`, `bootstrap_enabled`, `ssl_enabled`, `mobile_enabled`, `revision_timestamp`)
                        VALUES
                        (:name, 'Widget', :data, 'admin', NOW(), 1, 1, 1, NOW())
                    ");
                    $stmtIns->execute([
                        ':name' => $widgetName,
                        ':data' => $phpCode
                    ]);
                    $results['local_db'] = ['action' => 'created', 'widget_id' => (int)$pdo->lastInsertId()];
                }
            } catch (Throwable $e) {
                $results['local_db_error'] = $e->getMessage();
            }
        }

        // 2. Deploy to Live Brilliant Directories Cloud API
        if (!empty(BD_API_KEY)) {
            try {
                // Check if widget exists on BD Cloud
                $listRes = callBdApi('/data_widgets/get', 'GET', [
                    'property'          => 'widget_name',
                    'property_value'    => $widgetName,
                    'property_operator' => 'eq'
                ]);

                $liveWidgetId = null;
                if (!empty($listRes['message']) && is_array($listRes['message'])) {
                    foreach ($listRes['message'] as $row) {
                        if (($row['widget_name'] ?? '') === $widgetName) {
                            $liveWidgetId = $row['widget_id'] ?? null;
                            break;
                        }
                    }
                }

                if ($liveWidgetId) {
                    $updRes = callBdApi('/data_widgets/update', 'PUT', [
                        'widget_id'   => $liveWidgetId,
                        'widget_data' => $phpCode
                    ]);
                    $results['live_api'] = ['action' => 'updated', 'widget_id' => $liveWidgetId, 'response' => $updRes];
                } else {
                    $createRes = callBdApi('/data_widgets/create', 'POST', [
                        'widget_name'     => $widgetName,
                        'widget_data'     => $phpCode,
                        'widget_viewport' => 'admin'
                    ]);
                    $newId = $createRes['message']['widget_id'] ?? null;
                    $results['live_api'] = ['action' => 'created', 'widget_id' => $newId, 'response' => $createRes];
                }

                // Refresh cache on live site
                @callBdApi('/cache/refresh', 'POST', ['scope' => 'all']);
                $results['cache_refreshed'] = true;
            } catch (Throwable $e) {
                $results['live_api_error'] = $e->getMessage();
            }
        }

        return $results;
    }

    /**
     * Undeploy / remove the widget from local DB and live BD Cloud API
     */
    public static function undeployWidget(): array
    {
        $widgetName = defined('BD_UPLOAD_WIDGET_NAME') ? BD_UPLOAD_WIDGET_NAME : 'BDGS-CAU-ImageUpload';
        $results = [
            'status'   => 'success',
            'widget'   => $widgetName,
            'local_db' => false,
            'live_api' => false
        ];

        // 1. Remove from local DB
        $pdo = getDbConnection();
        if ($pdo) {
            try {
                $stmt = $pdo->prepare("DELETE FROM `data_widgets` WHERE `widget_name` = :name");
                $stmt->execute([':name' => $widgetName]);
                $results['local_db'] = ['deleted' => $stmt->rowCount() > 0];
            } catch (Throwable $e) {
                $results['local_db_error'] = $e->getMessage();
            }
        }

        // 2. Remove from live BD site
        if (!empty(BD_API_KEY)) {
            try {
                $listRes = callBdApi('/data_widgets/get', 'GET', [
                    'property'          => 'widget_name',
                    'property_value'    => $widgetName,
                    'property_operator' => 'eq'
                ]);

                if (!empty($listRes['message']) && is_array($listRes['message'])) {
                    foreach ($listRes['message'] as $row) {
                        if (($row['widget_name'] ?? '') === $widgetName && !empty($row['widget_id'])) {
                            $delRes = callBdApi('/data_widgets/' . $row['widget_id'], 'DELETE');
                            $results['live_api'] = ['deleted' => true, 'widget_id' => $row['widget_id'], 'response' => $delRes];
                            break;
                        }
                    }
                }
            } catch (Throwable $e) {
                $results['live_api_error'] = $e->getMessage();
            }
        }

        return $results;
    }

    /**
     * Ping the live widget on BD Cloud
     */
    public static function pingLiveWidget(?string $secret = null, ?string $siteUrl = null): array
    {
        $secret = $secret ?: (defined('BD_UPLOAD_SECRET') ? BD_UPLOAD_SECRET : '');
        $siteUrl = $siteUrl ?: (defined('BD_PUBLIC_URL') ? BD_PUBLIC_URL : 'https://stitchshe.directoryup.com');
        $widgetName = defined('BD_UPLOAD_WIDGET_NAME') ? BD_UPLOAD_WIDGET_NAME : 'BDGS-CAU-ImageUpload';

        $endpoint = rtrim($siteUrl, '/') . '/api/widget/json/post/' . rawurlencode($widgetName);

        $payload = [
            'action' => 'ping',
            'secret' => $secret
        ];

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'X-Bdgs-Upload-Secret: ' . $secret,
                'Accept: application/json'
            ],
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => false
        ]);

        $raw = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            return [
                'status'    => 'error',
                'message'   => "cURL failed: {$err}",
                'http_code' => $httpCode,
                'endpoint'  => $endpoint
            ];
        }

        $decoded = json_decode((string)$raw, true);
        if (is_array($decoded)) {
            $decoded['http_code'] = $httpCode;
            $decoded['endpoint'] = $endpoint;
            return $decoded;
        }

        return [
            'status'    => 'error',
            'message'   => 'Non-JSON response from widget endpoint',
            'raw'       => substr((string)$raw, 0, 500),
            'http_code' => $httpCode,
            'endpoint'  => $endpoint
        ];
    }

    /**
     * Retrieve crop ratios and image settings from local DB image_settings or live widget
     */
    public static function getImageSettings(): array
    {
        $settings = [];
        $pdo = getDbConnection();
        if ($pdo) {
            try {
                $stmt = $pdo->query("SELECT * FROM `image_settings`");
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $name = $row['setting_name'] ?? '';
                    if (!empty($name)) {
                        $ratio = $row['ratio'] ?? 'free';
                        $row['js_ratio'] = ($ratio !== 'free') ? str_replace(':', ' / ', $ratio) : '';
                        $settings[$name] = $row;
                    }
                }
            } catch (Throwable $e) {}
        }

        if (empty($settings)) {
            // Fallback to pinging live widget get_image_settings
            $siteUrl = defined('BD_PUBLIC_URL') ? BD_PUBLIC_URL : 'https://stitchshe.directoryup.com';
            $secret = defined('BD_UPLOAD_SECRET') ? BD_UPLOAD_SECRET : '';
            $endpoint = rtrim($siteUrl, '/') . '/api/widget/json/post/' . rawurlencode(BD_UPLOAD_WIDGET_NAME);

            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode(['action' => 'get_image_settings', 'secret' => $secret]),
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_SSL_VERIFYPEER => false
            ]);
            $raw = curl_exec($ch);
            curl_close($ch);

            $json = json_decode((string)$raw, true);
            if (!empty($json['message']) && is_array($json['message'])) {
                $settings = $json['message'];
            }
        }

        return $settings;
    }

    /**
     * Complete Upload Processing:
     * - Validates target type against registry
     * - Validates required parameters
     * - Validates file size, extension, raster image decodability, SVG active content
     * - Stores file locally on disk with proper collision-free naming
     * - Updates local MySQL database tables (users_photo, settings, categories, posts, etc.)
     * - Synchronizes file & database with live BD Cloud site via BDGS-CAU-ImageUpload widget
     * - Flushes cache
     */
    public static function processUpload(array $params, ?array $fileData = null): array
    {
        $typeKey = trim((string)($params['type'] ?? ''));
        if (empty($typeKey)) {
            throw new InvalidArgumentException("Missing required parameter: 'type'");
        }

        $cfg = self::getTargetConfig($typeKey);
        $reg = self::getRegistry();
        $meta = $reg['_meta'] ?? [];

        // 1. Parameter Validation (needs & needs_any)
        if (!empty($cfg['needs']) && is_array($cfg['needs'])) {
            $missing = [];
            foreach ($cfg['needs'] as $needKey) {
                $val = trim((string)($params[$needKey] ?? ''));
                if ($val === '') {
                    $missing[] = $needKey;
                }
            }
            if (!empty($missing)) {
                throw new InvalidArgumentException("Missing required parameter(s): " . implode(', ', $missing));
            }
        }

        if (!empty($cfg['needs_any']) && is_array($cfg['needs_any'])) {
            $anyFound = false;
            foreach ($cfg['needs_any'] as $needKey) {
                if (trim((string)($params[$needKey] ?? '')) !== '') {
                    $anyFound = true;
                    break;
                }
            }
            if (!$anyFound) {
                throw new InvalidArgumentException("Missing required parameter (one of): " . implode(', ', $cfg['needs_any']));
            }
        }

        // 2. Extract Binary File Data (from $_FILES or base64)
        $binary = false;
        $origName = trim((string)($params['filename'] ?? ''));
        $ext = strtolower(trim((string)($params['image_extension'] ?? '')));

        if (!empty($fileData) && isset($fileData['tmp_name']) && is_uploaded_file($fileData['tmp_name'])) {
            if ($fileData['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException("File upload failed with error code: " . $fileData['error']);
            }
            $binary = file_get_contents($fileData['tmp_name']);
            if (empty($origName)) {
                $origName = $fileData['name'] ?? 'upload';
            }
            if (empty($ext)) {
                $ext = strtolower(pathinfo($fileData['name'], PATHINFO_EXTENSION));
            }
        } elseif (!empty($params['image_info'])) {
            $b64 = (string)$params['image_info'];
            $p = strpos($b64, 'base64,');
            if ($p !== false) {
                $b64 = substr($b64, $p + 7);
            }
            $b64 = str_replace(' ', '+', $b64);
            $binary = base64_decode($b64, true);
        } elseif (!empty($params['image_b64'])) {
            $b64 = (string)$params['image_b64'];
            $p = strpos($b64, 'base64,');
            if ($p !== false) {
                $b64 = substr($b64, $p + 7);
            }
            $b64 = str_replace(' ', '+', $b64);
            $binary = base64_decode($b64, true);
        }

        if ($binary === false || strlen($binary) < 10) {
            throw new InvalidArgumentException("No valid image/file binary data received");
        }

        // 3. File Size Validation
        $maxBytes = (int)($meta['max_bytes'] ?? 8388608); // 8MB default
        if (strlen($binary) > $maxBytes) {
            $mbLimit = round($maxBytes / 1048576, 2);
            throw new RuntimeException("File size exceeds maximum allowed limit of {$mbLimit}MB");
        }

        // 4. Extension Allow/Deny Validation
        if (empty($ext) && !empty($origName)) {
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        }
        if (empty($ext)) {
            $ext = 'png';
        }

        $allowExt = $cfg['allow_ext'] ?? ($meta['default_allow_ext'] ?? ['png', 'jpg', 'jpeg', 'gif', 'svg', 'webp']);
        $denyExt = $meta['deny_ext'] ?? ['php', 'phtml', 'phar', 'exe', 'sh', 'bat', 'cmd', 'js', 'html', 'htm'];

        if (in_array($ext, $denyExt, true) || !in_array($ext, $allowExt, true)) {
            throw new RuntimeException("File extension '.{$ext}' is not permitted for upload type '{$typeKey}'");
        }

        // 5. Deep Content Validation
        $raster = ['png', 'jpg', 'jpeg', 'gif', 'webp'];
        if (in_array($ext, $raster, true)) {
            if (!function_exists('getimagesizefromstring') || @getimagesizefromstring($binary) === false) {
                throw new RuntimeException("Uploaded file is corrupted or not a valid raster image");
            }
        } elseif ($ext === 'svg') {
            if (preg_match("/<script|onload=|onerror=|<iframe|<foreignobject|<!ENTITY|javascript:/i", $binary)) {
                throw new RuntimeException("SVG file rejected: Contains prohibited scripts or active content");
            }
        }

        // 6. Resolve Destination Folder & Filename
        $folder = $cfg['folder'] ?? '/uploads/';
        if (!str_starts_with($folder, '/')) {
            $folder = '/' . $folder;
        }
        if (!str_ends_with($folder, '/')) {
            $folder = $folder . '/';
        }
        if (str_contains($folder, '..')) {
            throw new RuntimeException("Invalid target folder path traversal detected");
        }

        $scope = $cfg['scope'] ?? 'site';
        $userId = isset($params['user_id']) ? preg_replace('/[^0-9]/', '', (string)$params['user_id']) : '';
        $rand = (string)rand(100, 999);
        $hash = substr(md5(uniqid('', true)), 0, 8);

        if ($scope === 'user') {
            if (empty($userId)) {
                throw new InvalidArgumentException("User ID (user_id) is required for user-scoped uploads");
            }
            $prefix = $cfg['name_prefix'] ?? 'uimage';
            $finalName = "{$prefix}-{$userId}-{$rand}-{$hash}.{$ext}";
        } else {
            if (!empty($params['exact_filename'])) {
                $cleanExact = basename(trim((string)$params['exact_filename']));
                $cleanExact = preg_replace('/[^A-Za-z0-9._-]/', '-', $cleanExact);
                if (!empty($cleanExact) && strtolower(pathinfo($cleanExact, PATHINFO_EXTENSION)) === $ext) {
                    $finalName = $cleanExact;
                } else {
                    $finalName = "{$cleanExact}.{$ext}";
                }
            } elseif (!empty($params['name_prefix'])) {
                $prefix = preg_replace('/[^A-Za-z0-9_-]/', '', (string)$params['name_prefix']);
                $finalName = "{$prefix}-{$hash}.{$ext}";
            } else {
                $base = !empty($origName) ? pathinfo($origName, PATHINFO_FILENAME) : 'upload';
                $base = preg_replace('/[^A-Za-z0-9._-]/', '-', $base);
                $base = trim($base, '-');
                if (empty($base)) {
                    $base = 'upload';
                }
                $finalName = "{$base}-{$hash}.{$ext}";
            }
        }

        $cleanRel = ltrim($folder, '/') . $finalName;
        $relPath = '/' . $cleanRel;
        $absDir = __DIR__ . '/' . ltrim($folder, '/');
        $absPath = $absDir . $finalName;

        // Check if Dry Run requested
        $dryRun = isset($params['dry_run']) && in_array(strtolower((string)$params['dry_run']), ['1', 'true', 'yes'], true);
        if ($dryRun) {
            return [
                'status'         => 'success',
                'dry_run'        => true,
                'type'           => $typeKey,
                'filename'       => $finalName,
                'path'           => $relPath,
                'bytes'          => strlen($binary),
                'validation'     => 'All validations passed successfully (dry run mode active)'
            ];
        }

        // 7. Store File to Local Disk
        if (!is_dir($absDir)) {
            @mkdir($absDir, 0777, true);
        }
        $wroteLocal = @file_put_contents($absPath, $binary);
        if ($wroteLocal === false) {
            throw new RuntimeException("Failed to write uploaded file to local disk: {$absPath}");
        }
        @chmod($absPath, 0644);

        // 8. Determine if Settings or DB Rows Should be Updated
        $apply = false;
        if (isset($params['apply_setting'])) {
            $applyVal = strtolower(trim((string)$params['apply_setting']));
            $apply = in_array($applyVal, ['1', 'true', 'yes'], true);
        } elseif (!empty($cfg['auto_apply_setting'])) {
            $apply = true;
        }

        $appliedSettings = [];
        $appliedDb = [];
        $pdo = getDbConnection();

        // Member Photo Record handling (users_photo & users_data)
        if ($scope === 'user' && !empty($userId) && $pdo) {
            $ptype = $cfg['db_photo']['type'] ?? ($typeKey === 'member_logo' ? 'logo' : ($typeKey === 'member_cover' ? 'cover_photo' : 'photo'));
            try {
                // Delete existing photo of this type for member
                $stmtDel = $pdo->prepare("DELETE FROM `users_photo` WHERE `user_id` = :uid AND `type` = :ptype");
                $stmtDel->execute([':uid' => $userId, ':ptype' => $ptype]);

                // Insert new photo record in users_photo
                $stmtIns = $pdo->prepare("INSERT INTO `users_photo` (`user_id`, `file`, `type`) VALUES (:uid, :file, :ptype)");
                $stmtIns->execute([':uid' => $userId, ':file' => $finalName, ':ptype' => $ptype]);

                $appliedDb[] = [
                    'table' => 'users_photo',
                    'op'    => 'insert',
                    'type'  => $ptype,
                    'file'  => $finalName,
                    'user_id' => $userId
                ];

                // If cover_photo, duplicate to legacy cover folders for full compatibility
                if ($ptype === 'cover_photo') {
                    $covDir = __DIR__ . '/covers/profile';
                    $legCovDir = __DIR__ . '/pictures/cover';
                    if (!is_dir($covDir)) @mkdir($covDir, 0777, true);
                    if (!is_dir($legCovDir)) @mkdir($legCovDir, 0777, true);
                    @copy($absPath, $covDir . '/' . $finalName);
                    @copy($absPath, $legCovDir . '/' . $finalName);
                }
            } catch (Throwable $e) {
                error_log("DB users_photo update error: " . $e->getMessage());
            }
        }

        // Apply Setting tables & Entity DB tables
        if ($apply && $pdo) {
            $settingsList = [];
            if (!empty($cfg['settings']) && is_array($cfg['settings'])) {
                $settingsList = $cfg['settings'];
            } elseif (!empty($cfg['setting']) && is_array($cfg['setting'])) {
                $settingsList = [$cfg['setting']];
            }

            foreach ($settingsList as $set) {
                if (!is_array($set)) continue;
                $table = $set['table'] ?? '';
                $keyCol = $set['key_col'] ?? '';
                $valCol = $set['val_col'] ?? '';
                $key = $set['key'] ?? '';
                if ($key === '__RUNTIME__') {
                    $key = trim((string)($params['setting_key'] ?? ''));
                }
                if (empty($table) || empty($keyCol) || empty($valCol) || empty($key)) {
                    continue;
                }

                $allowedSettingTables = ['website_settings', 'website_design_settings', 'image_settings'];
                if (!in_array($table, $allowedSettingTables, true)) {
                    continue;
                }

                try {
                    if ($table === 'website_design_settings') {
                        $stmtUpd = $pdo->prepare("UPDATE `{$table}` SET `{$valCol}` = :val WHERE `{$keyCol}` = :key");
                        $stmtUpd->execute([':val' => $relPath, ':key' => $key]);

                        $stmtChk = $pdo->prepare("SELECT 1 FROM `{$table}` WHERE `{$keyCol}` = :key AND `{$valCol}` = :val LIMIT 1");
                        $stmtChk->execute([':key' => $key, ':val' => $relPath]);
                        if (!$stmtChk->fetchColumn()) {
                            $lg = trim((string)($params['layout_group'] ?? ''));
                            if (empty($lg)) {
                                $lg = $set['insert_cols']['layout_group'] ?? 'default_layout';
                            }
                            $stmtIns = $pdo->prepare("INSERT INTO `{$table}` (`{$keyCol}`, `{$valCol}`, `layout_group`) VALUES (:key, :val, :lg)");
                            $stmtIns->execute([':key' => $key, ':val' => $relPath, ':lg' => $lg]);
                        }
                    } else {
                        $stmtChk = $pdo->prepare("SELECT 1 FROM `{$table}` WHERE `{$keyCol}` = :key LIMIT 1");
                        $stmtChk->execute([':key' => $key]);
                        if ($stmtChk->fetchColumn()) {
                            $stmtUpd = $pdo->prepare("UPDATE `{$table}` SET `{$valCol}` = :val WHERE `{$keyCol}` = :key");
                            $stmtUpd->execute([':val' => $relPath, ':key' => $key]);
                        } else {
                            $stmtIns = $pdo->prepare("INSERT INTO `{$table}` (`{$keyCol}`, `{$valCol}`) VALUES (:key, :val)");
                            $stmtIns->execute([':key' => $key, ':val' => $relPath]);
                        }
                    }
                    $appliedSettings[] = ['table' => $table, 'key' => $key, 'value' => $relPath];
                } catch (Throwable $e) {
                    error_log("Settings update error ({$table}.{$key}): " . $e->getMessage());
                }
            }

            // Entity DB Tables (list_seo, list_professions, list_services, data_posts, etc.)
            $dbRules = $cfg['db_apply'] ?? [];
            if (is_array($dbRules)) {
                $allowedDbTables = [
                    'list_seo', 'list_professions', 'list_services',
                    'data_posts', 'users_portfolio', 'users_portfolio_groups', 'users_reviews'
                ];

                foreach ($dbRules as $rule) {
                    if (!is_array($rule)) continue;
                    $table = $rule['table'] ?? '';
                    $idCol = $rule['id_col'] ?? '';
                    $idParam = $rule['id_param'] ?? $idCol;
                    $field = $rule['field'] ?? '';
                    $op = strtolower((string)($rule['op'] ?? 'update'));

                    if (!in_array($table, $allowedDbTables, true)) continue;

                    if ($field === '__RUNTIME__') {
                        $field = trim((string)($params['db_field'] ?? ''));
                        if (empty($field) && !empty($params['review_photo_slot'])) {
                            $slot = preg_replace('/[^0-9]/', '', (string)$params['review_photo_slot']);
                            $field = ($slot === '1') ? 'review_image' : "review_image_{$slot}";
                        }
                    }
                    $field = preg_replace('/[^a-zA-Z0-9_]/', '', $field);
                    if (empty($field)) continue;

                    try {
                        if ($op === 'insert') {
                            $cols = ["`{$field}` = :val"];
                            $binds = [':val' => $relPath];
                            if (!empty($idCol)) {
                                $rawId = preg_replace('/[^0-9]/', '', (string)($params[$idParam] ?? ''));
                                if (!empty($rawId)) {
                                    $idColSafe = preg_replace('/[^a-zA-Z0-9_]/', '', $idCol);
                                    $cols[] = "`{$idColSafe}` = :idVal";
                                    $binds[':idVal'] = $rawId;
                                }
                            }
                            $sql = "INSERT INTO `{$table}` SET " . implode(', ', $cols);
                            $pdo->prepare($sql)->execute($binds);
                            $appliedDb[] = ['table' => $table, 'op' => 'insert', 'field' => $field, 'value' => $relPath];
                        } else {
                            $rawId = preg_replace('/[^0-9]/', '', (string)($params[$idParam] ?? ''));
                            if (!empty($rawId) && !empty($idCol)) {
                                $idColSafe = preg_replace('/[^a-zA-Z0-9_]/', '', $idCol);
                                $sql = "UPDATE `{$table}` SET `{$field}` = :val WHERE `{$idColSafe}` = :idVal LIMIT 1";
                                $pdo->prepare($sql)->execute([':val' => $relPath, ':idVal' => $rawId]);
                                $appliedDb[] = ['table' => $table, 'op' => 'update', 'field' => $field, 'id' => $rawId, 'value' => $relPath];
                            }
                        }
                    } catch (Throwable $e) {
                        error_log("DB entity update error ({$table}.{$field}): " . $e->getMessage());
                    }
                }
            }

            // Sub & Sub-Sub Categories: users_meta upsert when service_id is supplied
            if (!empty($params['service_id'])) {
                $sid = preg_replace('/[^0-9]/', '', (string)$params['service_id']);
                if ($sid !== '') {
                    try {
                        $stmtMetaChk = $pdo->prepare("SELECT `meta_id` FROM `users_meta` WHERE `database` = 'list_services' AND `database_id` = :sid AND `key` = 'image' LIMIT 1");
                        $stmtMetaChk->execute([':sid' => $sid]);
                        $existingMetaId = $stmtMetaChk->fetchColumn();

                        if ($existingMetaId) {
                            $stmtMetaUpd = $pdo->prepare("
                                UPDATE `users_meta` SET
                                    `value` = :value,
                                    `revision_timestamp` = NOW()
                                WHERE `meta_id` = :meta_id
                            ");
                            $stmtMetaUpd->execute([
                                ':value'   => $relPath,
                                ':meta_id' => $existingMetaId
                            ]);
                        } else {
                            $stmtMetaIns = $pdo->prepare("
                                INSERT INTO `users_meta`
                                (`database`, `database_id`, `key`, `value`, `date_added`, `revision_timestamp`)
                                VALUES
                                ('list_services', :sid, 'image', :value, :date_added, NOW())
                            ");
                            $stmtMetaIns->execute([
                                ':sid'        => $sid,
                                ':value'      => $relPath,
                                ':date_added' => date('YmdHis')
                            ]);
                        }
                        $appliedDb[] = ['table' => 'users_meta', 'op' => 'upsert', 'service_id' => $sid, 'key' => 'image', 'value' => $relPath];
                    } catch (Throwable $e) {
                        error_log("DB users_meta category update error: " . $e->getMessage());
                    }
                }
            }
        }

        // 9. Synchronize with Live BD Cloud via Widget Endpoint
        $liveSyncRes = null;
        $syncLive = isset($params['sync_live']) ? in_array(strtolower((string)$params['sync_live']), ['1', 'true', 'yes'], true) : true;

        if ($syncLive && !empty(BD_API_KEY)) {
            $secret = defined('BD_UPLOAD_SECRET') ? BD_UPLOAD_SECRET : '';
            $siteUrl = defined('BD_PUBLIC_URL') ? BD_PUBLIC_URL : 'https://stitchshe.directoryup.com';
            $widgetName = defined('BD_UPLOAD_WIDGET_NAME') ? BD_UPLOAD_WIDGET_NAME : 'BDGS-CAU-ImageUpload';
            $endpoint = rtrim($siteUrl, '/') . '/api/widget/json/post/' . rawurlencode($widgetName);

            $forwardPayload = [
                'action'          => 'upload',
                'secret'          => $secret,
                'type'            => $typeKey,
                'filename'        => $finalName,
                'exact_filename'  => $finalName,
                'image_extension' => $ext,
                'image_info'      => base64_encode($binary),
                'apply_setting'   => $apply ? '1' : '0'
            ];

            // Pass through all contextual parameters
            $passthrough = [
                'user_id', 'profession_id', 'service_id', 'post_id',
                'group_id', 'seo_id', 'review_id', 'review_photo_slot',
                'setting_key', 'db_field', 'photo_order', 'layout_group',
                'exact_filename', 'folder', 'name_prefix'
            ];
            foreach ($passthrough as $pk) {
                if (isset($params[$pk]) && trim((string)$params[$pk]) !== '') {
                    $forwardPayload[$pk] = trim((string)$params[$pk]);
                }
            }

            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($forwardPayload),
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'X-Bdgs-Upload-Secret: ' . $secret,
                    'Accept: application/json'
                ],
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT        => 35,
                CURLOPT_SSL_VERIFYPEER => false
            ]);

            $rawLive = curl_exec($ch);
            $liveHttp = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $liveErr = curl_error($ch);
            curl_close($ch);

            if ($rawLive) {
                $decodedLive = json_decode((string)$rawLive, true);
                $liveSyncRes = is_array($decodedLive) ? $decodedLive : ['raw' => substr((string)$rawLive, 0, 500)];
            } else {
                $liveSyncRes = ['status' => 'error', 'message' => $liveErr ?: 'Empty live response', 'http_code' => $liveHttp];
            }
        }

        // 10. Cache Refresh
        $cacheRefreshed = false;
        if (!empty(BD_API_KEY)) {
            @callBdApi('/cache/refresh', 'POST', ['scope' => 'all']);
            $cacheRefreshed = true;
        }

        // Build Response
        $publicBase = defined('BD_PUBLIC_URL') ? BD_PUBLIC_URL : 'https://stitchshe.directoryup.com';
        $localWebUrl = '/CloneBD-Site-58413' . $relPath;
        $remoteWebUrl = rtrim($publicBase, '/') . $relPath;

        return [
            'status'           => 'success',
            'type'             => $typeKey,
            'file'             => $finalName,
            'path'             => $relPath,
            'local_path'       => $absPath,
            'local_url'        => $localWebUrl,
            'remote_url'       => $remoteWebUrl,
            'url'              => $remoteWebUrl,
            'size_bytes'       => strlen($binary),
            'extension'        => $ext,
            'applied_settings' => $appliedSettings,
            'applied_db'       => $appliedDb,
            'live_sync'        => $liveSyncRes,
            'cache_refreshed'  => $cacheRefreshed
        ];
    }

    /**
     * Delete an uploaded file from local storage and remote BD Cloud, and optionally clear BD database records
     */
    public static function deleteFile(string $typeKey, string $filename = '', array $extraParams = []): array
    {
        $filename = basename(trim($filename));
        $hasEntityParam = !empty($extraParams['profession_id']) || !empty($extraParams['service_id']) || !empty($extraParams['user_id']);
        if (empty($filename) && !$hasEntityParam) {
            throw new InvalidArgumentException("Filename or entity ID is required for deletion");
        }

        $cfg = self::getTargetConfig($typeKey);
        $folder = $cfg['folder'] ?? '/uploads/';
        $absPath = __DIR__ . '/' . ltrim($folder, '/') . $filename;

        $deletedLocal = false;
        if (!empty($filename) && is_file($absPath)) {
            $deletedLocal = @unlink($absPath);
        }

        // Delete from live BD Cloud widget
        $deletedRemote = false;
        $dbClearedRemote = false;
        $remoteResponse = null;
        if (!empty(BD_API_KEY)) {
            $siteUrl = defined('BD_PUBLIC_URL') ? BD_PUBLIC_URL : 'https://stitchshe.directoryup.com';
            $secret = defined('BD_UPLOAD_SECRET') ? BD_UPLOAD_SECRET : '';
            $endpoint = rtrim($siteUrl, '/') . '/api/widget/json/post/' . rawurlencode(BD_UPLOAD_WIDGET_NAME);

            $payload = array_merge([
                'action' => 'delete_file',
                'secret' => $secret,
                'type'   => $typeKey,
                'folder' => $folder,
                'file'   => $filename
            ], $extraParams);

            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($payload),
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_SSL_VERIFYPEER => false
            ]);
            $raw = curl_exec($ch);
            curl_close($ch);
            $remoteResponse = json_decode((string)$raw, true);
            $deletedRemote = !empty($remoteResponse['deleted']);
            $dbClearedRemote = !empty($remoteResponse['db_cleared']);
        }

        $overallSuccess = $deletedLocal || $deletedRemote || $dbClearedRemote || (!empty($remoteResponse['status']) && $remoteResponse['status'] === 'success');

        return [
            'status'            => $overallSuccess ? 'success' : 'error',
            'file'              => $filename,
            'deleted_local'     => $deletedLocal,
            'deleted_remote'    => $deletedRemote,
            'db_cleared_remote' => $dbClearedRemote,
            'remote_response'   => $remoteResponse
        ];
    }

    /**
     * Verify whether a file exists locally and/or is accessible remotely
     */
    public static function verifyFile(string $relPathOrUrl): array
    {
        $relPath = ltrim($relPathOrUrl, '/');
        if (str_starts_with($relPath, 'CloneBD-Site-58413/')) {
            $relPath = substr($relPath, 19);
        }

        $localAbs = __DIR__ . '/' . $relPath;
        $localExists = file_exists($localAbs) && is_file($localAbs);
        $localSize = $localExists ? filesize($localAbs) : 0;

        $publicBase = defined('BD_PUBLIC_URL') ? BD_PUBLIC_URL : 'https://stitchshe.directoryup.com';
        $remoteUrl = rtrim($publicBase, '/') . '/' . $relPath;

        $remoteStatus = 0;
        $ch = curl_init($remoteUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_NOBODY         => true,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_SSL_VERIFYPEER => false
        ]);
        curl_exec($ch);
        $remoteStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'status'        => 'success',
            'path'          => '/' . $relPath,
            'local_exists'  => $localExists,
            'local_size'    => $localSize,
            'remote_url'    => $remoteUrl,
            'remote_status' => $remoteStatus,
            'remote_ok'     => ($remoteStatus >= 200 && $remoteStatus < 400)
        ];
    }
}
