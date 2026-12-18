<?php
// account/posts/photo_album_helpers.php
// Dedicated helper functions for Multi-Photo Post Types (Classifieds 6, Photo Albums 10, Products 11, Digital Products 73)
// Handles Upload Photos & Photo Display Order tabs with two-way Brilliant Directories synchronization
declare(strict_types=1);

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../api-contact-form.php';

/**
 * Helper to resolve the Brilliant Directories group_id from local group_id via users_meta bd_sync_id
 */
if (!function_exists('resolveBdGroupId')) {
function resolveBdGroupId(int $localGroupId, ?PDO $pdo = null): int
{
    if ($localGroupId <= 0) {
        return 0;
    }
    if (!$pdo && function_exists('getDbConnection')) {
        $pdo = getDbConnection();
    }
    if ($pdo) {
        $stmt = $pdo->prepare("SELECT `value` FROM users_meta WHERE `database` = 'users_portfolio_groups' AND database_id = ? AND `key` = 'bd_sync_id' LIMIT 1");
        $stmt->execute([$localGroupId]);
        $val = (int)$stmt->fetchColumn();
        if ($val > 0) {
            return $val;
        }
    }
    return $localGroupId;
}
}

/**
 * Synchronize post cover image to Brilliant Directories without leaving ghost photo records
 */
if (!function_exists('syncPhotoAlbumCoverToBd')) {
function syncPhotoAlbumCoverToBd(int $groupId, string $coverFilename, ?int $coverPhotoId = null): void
{
    if ($groupId <= 0 || empty($coverFilename) || !function_exists('callBdApi')) {
        return;
    }
    $baseName = basename($coverFilename);
    if (empty($baseName)) {
        return;
    }

    $bdGroupId = resolveBdGroupId($groupId);

    // 1. Mark group_cover = 1 and order = 1 on the designated photo in users_portfolio via official API
    // Note: Do NOT call users_portfolio_groups/update with post_image for multi-photo post types
    // because BD's backend automatically creates an empty users_portfolio row (file = '', order = 0)
    // when post_image is passed, which causes a blank photo card to appear.
    // BD natively uses users_portfolio (ordered by order ASC, photo_id ASC) for album/post thumbnails.
    if ($coverPhotoId !== null && $coverPhotoId > 0) {
        @callBdApi('users_portfolio/update', 'PUT', [
            'photo_id'    => $coverPhotoId,
            'group_cover' => 1,
            'order'       => 1
        ], 6);
    }

    // 2. Proactively purge any empty ghost photo records created on BD so no blank card appears
    purgeBdGhostPhotos($bdGroupId);
}
}

/**
 * Alias for multi-photo post types
 */
function syncMultiPhotoCoverToBd(int $groupId, string $coverFilename, ?int $coverPhotoId = null): void
{
    syncPhotoAlbumCoverToBd($groupId, $coverFilename, $coverPhotoId);
}

/**
 * Purge empty ghost photo records created on Brilliant Directories API
 */
if (!function_exists('purgeBdGhostPhotos')) {
function purgeBdGhostPhotos(int $groupId, ?array $apiRes = null): void
{
    if ($groupId <= 0 || !function_exists('callBdApi')) {
        return;
    }

    $bdGroupId = resolveBdGroupId($groupId);
    $ghostIds = [];

    // Inspect API response if users_portfolio was returned
    if (!empty($apiRes['message']['users_portfolio'])) {
        $items = $apiRes['message']['users_portfolio'];
        if (isset($items['photo_id'])) {
            $items = [$items];
        }
        if (is_array($items)) {
            foreach ($items as $item) {
                if (is_array($item)) {
                    $pFile = trim((string)($item['file'] ?? ''));
                    $pId = (int)($item['photo_id'] ?? 0);
                    if ($pId > 0 && ($pFile === '' || $pFile === '/photos/display/' || $pFile === '/pictures/portfolio/' || $pFile === '/photos/main/')) {
                        $ghostIds[] = $pId;
                    }
                }
            }
        }
    }

    // Also verify against BD's live records for this group to ensure clean state
    $gRes = @callBdApi("users_portfolio_groups/get/{$bdGroupId}", 'GET', [], 6);
    $portfolio = $gRes['message'][0]['users_portfolio'] ?? [];
    if (isset($portfolio['photo_id'])) {
        $portfolio = [$portfolio];
    }
    if (is_array($portfolio)) {
        foreach ($portfolio as $p) {
            if (is_array($p)) {
                $pFile = trim((string)($p['file'] ?? ''));
                $pId = (int)($p['photo_id'] ?? 0);
                if ($pId > 0 && ($pFile === '' || $pFile === '/photos/display/' || $pFile === '/pictures/portfolio/' || $pFile === '/photos/main/')) {
                    $ghostIds[] = $pId;
                }
            }
        }
    }

    // Delete detected ghost photos from BD
    foreach (array_unique($ghostIds) as $gPhotoId) {
        if ($gPhotoId > 0) {
            @callBdApi('users_portfolio/delete', 'DELETE', ['photo_id' => $gPhotoId], 6);
        }
    }
}
}

/**
 * Handle Multi-Photo post image upload with two-way sync to Brilliant Directories API
 * Supports Classifieds (6), Photo Albums (10), Products (11), Digital Products (73)
 */
function handleMultiPhotoUpload(?PDO $pdo = null, int $userId = 445, int $groupId = 0, array $files = [], int $dataId = 10): array
{
    if (!$pdo) {
        $pdo = getDbConnection();
    }
    if (!$pdo) {
        return ['status' => 'error', 'message' => 'Database connection unavailable'];
    }
    if ($groupId <= 0) {
        return ['status' => 'error', 'message' => 'Invalid Post / Group ID'];
    }

    // Verify group belongs to user and matches data_id
    $stmtGrp = $pdo->prepare("SELECT group_id, group_name FROM users_portfolio_groups WHERE group_id = ? AND user_id = ? AND data_id = ? LIMIT 1");
    $stmtGrp->execute([$groupId, $userId, $dataId]);
    $album = $stmtGrp->fetch(PDO::FETCH_ASSOC);
    if (!$album) {
        return ['status' => 'error', 'message' => 'Post not found or access denied'];
    }

    $uploadDir = __DIR__ . '/../../photos/display';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0777, true);
    }
    $portfolioDir = __DIR__ . '/../../pictures/portfolio';
    if (!is_dir($portfolioDir)) {
        @mkdir($portfolioDir, 0777, true);
    }
    $propertiesDir = __DIR__ . '/../../pictures/properties';
    if (!is_dir($propertiesDir)) {
        @mkdir($propertiesDir, 0777, true);
    }

    $uploadedPhotos = [];
    $errors = [];

    $stmtOrder = $pdo->prepare("SELECT COALESCE(MAX(`order`), 0) FROM users_portfolio WHERE group_id = ? AND user_id = ? AND data_id = ?");
    $stmtOrder->execute([$groupId, $userId, $dataId]);
    $currentMaxOrder = (int)$stmtOrder->fetchColumn();

    $normalizedFiles = [];
    if (isset($files['name']) && is_array($files['name'])) {
        foreach ($files['name'] as $idx => $name) {
            if (empty($name) || ($files['error'][$idx] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) continue;
            $normalizedFiles[] = [
                'name'     => $name,
                'type'     => $files['type'][$idx] ?? '',
                'tmp_name' => $files['tmp_name'][$idx],
                'error'    => $files['error'][$idx],
                'size'     => $files['size'][$idx] ?? 0
            ];
        }
    } elseif (isset($files['tmp_name']) && is_string($files['tmp_name']) && ($files['error'] ?? UPLOAD_ERR_OK) === UPLOAD_ERR_OK) {
        $normalizedFiles[] = $files;
    }

    if (empty($normalizedFiles)) {
        return ['status' => 'error', 'message' => 'No valid images selected for upload'];
    }

    // Enforce membership plan Max. Photos / Album limit (0 = Unlimited)
    if (function_exists('bd_get_member_post_quota')) {
        $photoQuota = bd_get_member_post_quota($userId, $dataId, [], $pdo);
        $maxPhotosLimit = (int)($photoQuota['max_photos'] ?? 0);
        if ($maxPhotosLimit > 0) {
            $stCnt = $pdo->prepare("SELECT COUNT(*) FROM users_portfolio WHERE group_id = ? AND user_id = ? AND data_id = ? AND file != '' AND file NOT LIKE 'image %'");
            $stCnt->execute([$groupId, $userId, $dataId]);
            $existingPhotoCount = (int)$stCnt->fetchColumn();
            if (($existingPhotoCount + count($normalizedFiles)) > $maxPhotosLimit) {
                $remainingSlots = max(0, $maxPhotosLimit - $existingPhotoCount);
                return [
                    'status'  => 'error',
                    'message' => "Photo upload limit reached. Your membership plan allows a maximum of {$maxPhotosLimit} photos ({$existingPhotoCount} uploaded, {$remainingSlots} remaining)."
                ];
            }
        }
    }

    $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    foreach ($normalizedFiles as $fileItem) {
        $origName = $fileItem['name'];
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts, true)) {
            $errors[] = "File type not supported: {$origName}. Allowed: JPG, PNG, WEBP, GIF.";
            continue;
        }

        if (($fileItem['size'] ?? 0) > 10 * 1024 * 1024) {
            $errors[] = "File exceeds 10 MB limit: {$origName}";
            continue;
        }

        $fileName = md5(uniqid((string)$userId . '_p' . $dataId . '_', true)) . '.' . $ext;
        $destPath = $uploadDir . '/' . $fileName;

        if (!move_uploaded_file($fileItem['tmp_name'], $destPath)) {
            if (!copy($fileItem['tmp_name'], $destPath)) {
                $errors[] = "Failed to save file: {$origName}";
                continue;
            }
        }

        @copy($destPath, $portfolioDir . '/' . $fileName);
        @copy($destPath, $propertiesDir . '/' . $fileName);

        $currentMaxOrder++;
        $token = md5(uniqid('photo_', true));
        $title = pathinfo($origName, PATHINFO_FILENAME);
        $title = str_replace(['_', '-'], ' ', $title);
        $title = ucwords($title);

        $canonicalFileName = $fileName;
        $bdPhotoId = 0;
        $bdDisplayUrl = 'https://stitchshe.directoryup.com/photos/display/' . $canonicalFileName;
        $uploadSuccess = false;

        // 1. Transfer actual physical image files to Brilliant Directories Cloud into /photos/display/ and /photos/main/
        if (function_exists('uploadToBrilliantDirectoriesViaBdForge')) {
            // Upload to /photos/display/ (used by BD gallery and listing widgets)
            $dispRes = uploadToBrilliantDirectoriesViaBdForge('generic_file', $destPath, [
                'folder'         => '/photos/display/',
                'exact_filename' => $canonicalFileName,
                'apply_setting'  => '0'
            ]);

            // Upload to /photos/main/ (used by BD full-size photo view)
            $mainRes = uploadToBrilliantDirectoriesViaBdForge('generic_file', $destPath, [
                'folder'         => '/photos/main/',
                'exact_filename' => $canonicalFileName,
                'apply_setting'  => '0'
            ]);

            // Also mirror to /pictures/portfolio/ for backward compatibility
            @uploadToBrilliantDirectoriesViaBdForge('generic_file', $destPath, [
                'folder'         => '/pictures/portfolio/',
                'exact_filename' => $canonicalFileName,
                'apply_setting'  => '0'
            ]);

            if (!empty($dispRes['status']) && $dispRes['status'] === 'success') {
                $uploadSuccess = true;
            } else {
                $errDetail = is_array($dispRes) ? ($dispRes['message'] ?? 'Upload failed') : 'Upload error';
                $errors[] = "Failed to upload image file to Brilliant Directories ({$origName}): {$errDetail}";
                continue;
            }
        }

        // 2. Verify that the BD image display URL returns HTTP 200 OK before registering
        if ($uploadSuccess && function_exists('curl_init')) {
            $chV = curl_init($bdDisplayUrl);
            curl_setopt($chV, CURLOPT_NOBODY, true);
            curl_setopt($chV, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($chV, CURLOPT_TIMEOUT, 6);
            curl_setopt($chV, CURLOPT_SSL_VERIFYPEER, false);
            curl_exec($chV);
            $vCode = curl_getinfo($chV, CURLINFO_HTTP_CODE);
            curl_close($chV);

            if ($vCode !== 200) {
                $errors[] = "BD image URL verification returned HTTP {$vCode} for {$bdDisplayUrl}";
                continue;
            }
        }

        // 3. Register photo record on BD official API (POST /api/v2/users_portfolio/create)
        $bdGroupId = resolveBdGroupId($groupId, $pdo);
        if (function_exists('callBdApi')) {
            $isCoverPhoto = ($currentMaxOrder === 1);
            $bdPayload = [
                'user_id'     => $userId,
                'group_id'    => $bdGroupId,
                'title'       => $title,
                'file'        => $canonicalFileName,
                'orgfile'     => $origName,
                'photo_token' => $token,
                'order'       => $currentMaxOrder,
                'status'      => 1,
                'data_type'   => 4,
                'data_id'     => $dataId,
                'group_cover' => $isCoverPhoto ? 1 : 0
            ];
            $apiRes = callBdApi('users_portfolio/create', 'POST', $bdPayload, 8);
            if (!empty($apiRes['message']['photo_id'])) {
                $bdPhotoId = (int)$apiRes['message']['photo_id'];
            } elseif (!empty($apiRes['status']) && $apiRes['status'] === 'error') {
                $errors[] = "BD API error creating photo record ({$origName}): " . ($apiRes['message'] ?? 'API error');
                continue;
            }
        }

        // 4. Insert into local DB with verified BD mapping and status
        $stmtMaxId = $pdo->query("SELECT COALESCE(MAX(photo_id), 0) + 1 FROM users_portfolio");
        $nextLocalId = (int)$stmtMaxId->fetchColumn();
        $finalPhotoId = $bdPhotoId > 0 ? $bdPhotoId : $nextLocalId;

        $stmtIns = $pdo->prepare("INSERT INTO users_portfolio (
            photo_id, user_id, group_id, file, orgfile, title, photo_token,
            `status`, `order`, data_type, data_id, image_imported, original_image_url,
            photo_date_added, revision_timestamp
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?,
            1, ?, 4, ?, '1', ?,
            DATE_FORMAT(NOW(), '%Y%m%d%H%i%s'), NOW()
        ) ON DUPLICATE KEY UPDATE
            file = VALUES(file),
            orgfile = VALUES(orgfile),
            title = VALUES(title),
            `order` = VALUES(`order`),
            `status` = 1,
            data_id = VALUES(data_id),
            image_imported = '1',
            original_image_url = VALUES(original_image_url),
            revision_timestamp = NOW()");
        $stmtIns->execute([
            $finalPhotoId, $userId, $groupId, $canonicalFileName, $origName, $title, $token, $currentMaxOrder, $dataId, $bdDisplayUrl
        ]);

        // 5. Update cover image if post has no active cover photo
        $stmtCoverCheck = $pdo->prepare("SELECT photo_id FROM users_portfolio WHERE group_id = ? AND user_id = ? AND data_id = ? AND group_cover = 1 AND file != '' LIMIT 1");
        $stmtCoverCheck->execute([$groupId, $userId, $dataId]);
        $hasCover = (bool)$stmtCoverCheck->fetchColumn();

        if (!$hasCover || $currentMaxOrder === 1) {
            $pdo->prepare("UPDATE users_portfolio SET group_cover = 0 WHERE group_id = ? AND user_id = ? AND data_id = ?")->execute([$groupId, $userId, $dataId]);
            $pdo->prepare("UPDATE users_portfolio SET group_cover = 1 WHERE photo_id = ?")->execute([$finalPhotoId]);
            $coverUrl = '/photos/display/' . $canonicalFileName;
            $sMeta = $pdo->prepare("SELECT meta_id FROM users_meta WHERE `database` = 'users_portfolio_groups' AND database_id = ? AND `key` = 'post_image' LIMIT 1");
            $sMeta->execute([$groupId]);
            $mId = $sMeta->fetchColumn();
            if ($mId) {
                $pdo->prepare("UPDATE users_meta SET value = ?, revision_timestamp = NOW() WHERE meta_id = ?")->execute([$coverUrl, $mId]);
            } else {
                $pdo->prepare("INSERT INTO users_meta (`database`, database_id, `key`, value, date_added, revision_timestamp) VALUES ('users_portfolio_groups', ?, 'post_image', ?, ?, NOW())")->execute([$groupId, $coverUrl, date('YmdHis')]);
            }

            syncPhotoAlbumCoverToBd($groupId, $canonicalFileName, $bdPhotoId > 0 ? $bdPhotoId : null);
        }

        $siteBasePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
        $uploadedPhotos[] = [
            'photo_id' => $finalPhotoId,
            'file'     => $canonicalFileName,
            'title'    => $title,
            'desc'     => '',
            'link'     => '',
            'order'    => $currentMaxOrder,
            'url'      => $siteBasePath . '/photos/display/' . $canonicalFileName,
            'bd_url'   => $bdDisplayUrl
        ];
    }

    return [
        'status'   => !empty($uploadedPhotos) ? 'success' : 'error',
        'message'  => !empty($uploadedPhotos) ? 'Photos uploaded and synchronized successfully' : implode('; ', $errors),
        'photos'   => $uploadedPhotos,
        'errors'   => $errors
    ];
}

/**
 * Backward compatible Photo Album wrapper
 */
function handlePhotoAlbumUpload(?PDO $pdo = null, int $userId = 445, int $groupId = 0, array $files = []): array
{
    return handleMultiPhotoUpload($pdo, $userId, $groupId, $files, 10);
}

/**
 * Handle Multi-Photo image rotation (90 degrees clockwise) via GD and BD synchronization
 */
function handleMultiPhotoRotate(?PDO $pdo = null, int $userId = 445, int $groupId = 0, int $photoId = 0, int $dataId = 10): array
{
    if (!$pdo) {
        $pdo = getDbConnection();
    }
    if (!$pdo) {
        return ['status' => 'error', 'message' => 'Database connection unavailable'];
    }
    if ($photoId <= 0 || $groupId <= 0) {
        return ['status' => 'error', 'message' => 'Invalid photo ID or post ID'];
    }

    $stmt = $pdo->prepare("SELECT file FROM users_portfolio WHERE photo_id = ? AND user_id = ? AND group_id = ? AND data_id = ? LIMIT 1");
    $stmt->execute([$photoId, $userId, $groupId, $dataId]);
    $rawFile = $stmt->fetchColumn();

    if (!$rawFile) {
        return ['status' => 'error', 'message' => 'Photo not found or access denied'];
    }

    $fileName = basename((string)$rawFile);
    $paths = [
        __DIR__ . '/../../photos/display/' . $fileName,
        __DIR__ . '/../../pictures/portfolio/' . $fileName,
        __DIR__ . '/../../pictures/properties/' . $fileName
    ];

    $foundPath = null;
    foreach ($paths as $p) {
        if (file_exists($p)) {
            $foundPath = $p;
            break;
        }
    }

    if (!$foundPath) {
        return ['status' => 'error', 'message' => 'Local image file not found on server'];
    }

    $imgInfo = @getimagesize($foundPath);
    if (!$imgInfo) {
        return ['status' => 'error', 'message' => 'Unable to read image dimensions'];
    }

    $mime = $imgInfo['mime'];
    $srcImg = null;

    switch ($mime) {
        case 'image/jpeg':
            $srcImg = @imagecreatefromjpeg($foundPath);
            break;
        case 'image/png':
            $srcImg = @imagecreatefrompng($foundPath);
            break;
        case 'image/webp':
            $srcImg = @imagecreatefromwebp($foundPath);
            break;
        case 'image/gif':
            $srcImg = @imagecreatefromgif($foundPath);
            break;
    }

    if (!$srcImg) {
        return ['status' => 'error', 'message' => 'Failed to initialize GD image resource'];
    }

    // Rotate 90 degrees clockwise
    $rotated = @imagerotate($srcImg, -90, 0);
    @imagedestroy($srcImg);

    if (!$rotated) {
        return ['status' => 'error', 'message' => 'Failed to rotate image'];
    }

    // Preserve PNG transparency
    if ($mime === 'image/png') {
        imagealphablending($rotated, false);
        imagesavealpha($rotated, true);
    }

    // Save rotated image across all folders
    $saveSuccess = false;
    foreach ($paths as $savePath) {
        $dir = dirname($savePath);
        if (!is_dir($dir)) @mkdir($dir, 0777, true);

        switch ($mime) {
            case 'image/jpeg':
                $saveSuccess = @imagejpeg($rotated, $savePath, 90);
                break;
            case 'image/png':
                $saveSuccess = @imagepng($rotated, $savePath, 9);
                break;
            case 'image/webp':
                $saveSuccess = @imagewebp($rotated, $savePath, 90);
                break;
            case 'image/gif':
                $saveSuccess = @imagegif($rotated, $savePath);
                break;
        }
    }
    @imagedestroy($rotated);

    if (!$saveSuccess) {
        return ['status' => 'error', 'message' => 'Failed to write rotated image file to disk'];
    }

    // Update timestamp in local DB
    $pdo->prepare("UPDATE users_portfolio SET revision_timestamp = NOW() WHERE photo_id = ?")->execute([$photoId]);

    // Synchronize rotated image to BD via BD Forge into /photos/display/ and /photos/main/
    if (function_exists('uploadToBrilliantDirectoriesViaBdForge') && file_exists($foundPath)) {
        uploadToBrilliantDirectoriesViaBdForge('generic_file', $foundPath, [
            'folder'         => '/photos/display/',
            'exact_filename' => $fileName,
            'apply_setting'  => '0'
        ]);
        uploadToBrilliantDirectoriesViaBdForge('generic_file', $foundPath, [
            'folder'         => '/photos/main/',
            'exact_filename' => $fileName,
            'apply_setting'  => '0'
        ]);
        @uploadToBrilliantDirectoriesViaBdForge('generic_file', $foundPath, [
            'folder'         => '/pictures/portfolio/',
            'exact_filename' => $fileName,
            'apply_setting'  => '0'
        ]);
    }

    $siteBasePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
    $cacheBuster = time();
    $newUrl = $siteBasePath . '/photos/display/' . $fileName . '?v=' . $cacheBuster;

    return [
        'status'   => 'success',
        'message'  => 'Photo rotated successfully',
        'photo_id' => $photoId,
        'new_url'  => $newUrl
    ];
}

/**
 * Backward compatible Photo Album rotate wrapper
 */
function handlePhotoAlbumRotate(?PDO $pdo = null, int $userId = 445, int $groupId = 0, int $photoId = 0): array
{
    return handleMultiPhotoRotate($pdo, $userId, $groupId, $photoId, 10);
}

/**
 * Handle Multi-Photo details update (Title, Description, Video Link, Move to Group)
 */
function handleMultiPhotoDetailsUpdate(?PDO $pdo = null, int $userId = 445, int $groupId = 0, array $photos = [], int $dataId = 10): array
{
    if (!$pdo) {
        $pdo = getDbConnection();
    }
    if (!$pdo) {
        return ['status' => 'error', 'message' => 'Database connection unavailable'];
    }
    if ($groupId <= 0) {
        return ['status' => 'error', 'message' => 'Invalid post / group ID'];
    }

    $updatedCount = 0;
    foreach ($photos as $photoId => $data) {
        $photoId = (int)$photoId;
        if ($photoId <= 0) continue;

        $title = trim((string)($data['title'] ?? ''));
        $desc = trim((string)($data['desc'] ?? ''));
        $link = trim((string)($data['link'] ?? ''));
        $moveTo = (int)($data['move_to'] ?? 0);
        $targetGroup = ($moveTo > 0) ? $moveTo : $groupId;

        $stmt = $pdo->prepare("UPDATE users_portfolio SET title = ?, `desc` = ?, link = ?, group_id = ?, revision_timestamp = NOW() WHERE photo_id = ? AND user_id = ? AND data_id = ?");
        $stmt->execute([$title, $desc, $link, $targetGroup, $photoId, $userId, $dataId]);
        $updatedCount++;

        if (function_exists('callBdApi')) {
            $updatePayload = [
                'photo_id' => $photoId,
                'title'    => $title,
                'desc'     => $desc,
                'link'     => $link
            ];
            if ($moveTo > 0) {
                $updatePayload['group_id'] = $moveTo;
            }
            @callBdApi('users_portfolio/update', 'PUT', $updatePayload);
        }
    }

    return [
        'status'   => 'success',
        'message'  => 'Photo details saved and synchronized successfully!',
        'updated'  => $updatedCount
    ];
}

/**
 * Backward compatible Photo Album details wrapper
 */
function handlePhotoAlbumDetailsUpdate(?PDO $pdo = null, int $userId = 445, int $groupId = 0, array $photos = []): array
{
    return handleMultiPhotoDetailsUpdate($pdo, $userId, $groupId, $photos, 10);
}

/**
 * Handle Multi-Photo photo deletion
 */
function handleMultiPhotoDelete(?PDO $pdo = null, int $userId = 445, int $groupId = 0, int $photoId = 0, int $dataId = 10): array
{
    if (!$pdo) {
        $pdo = getDbConnection();
    }
    if (!$pdo) {
        return ['status' => 'error', 'message' => 'Database connection unavailable'];
    }
    if ($photoId <= 0 || $groupId <= 0) {
        return ['status' => 'error', 'message' => 'Invalid photo ID or post ID'];
    }

    $stmt = $pdo->prepare("SELECT file, group_cover FROM users_portfolio WHERE photo_id = ? AND user_id = ? AND group_id = ? AND data_id = ? LIMIT 1");
    $stmt->execute([$photoId, $userId, $groupId, $dataId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        return ['status' => 'error', 'message' => 'Photo not found or access denied'];
    }

    $fileName = basename((string)($row['file'] ?? ''));
    $wasCover = ((int)($row['group_cover'] ?? 0) === 1);

    // Delete from BD API
    if (function_exists('callBdApi')) {
        @callBdApi('users_portfolio/delete', 'DELETE', ['photo_id' => $photoId]);
    }

    // Delete from local DB
    $stmtDel = $pdo->prepare("DELETE FROM users_portfolio WHERE photo_id = ? AND user_id = ? AND group_id = ? AND data_id = ?");
    $stmtDel->execute([$photoId, $userId, $groupId, $dataId]);

    // Delete local files
    if ($fileName !== '') {
        @unlink(__DIR__ . '/../../photos/display/' . $fileName);
        @unlink(__DIR__ . '/../../pictures/portfolio/' . $fileName);
        @unlink(__DIR__ . '/../../pictures/properties/' . $fileName);
    }

    // If was cover, pick next photo as cover
    if ($wasCover) {
        $stmtNext = $pdo->prepare("SELECT photo_id, file FROM users_portfolio WHERE group_id = ? AND user_id = ? AND data_id = ? AND file != '' ORDER BY `order` ASC, photo_id ASC LIMIT 1");
        $stmtNext->execute([$groupId, $userId, $dataId]);
        $nextPhoto = $stmtNext->fetch(PDO::FETCH_ASSOC);
        if ($nextPhoto && !empty($nextPhoto['file'])) {
            $nextId = (int)$nextPhoto['photo_id'];
            $nextFile = basename((string)$nextPhoto['file']);
            $pdo->prepare("UPDATE users_portfolio SET group_cover = 1 WHERE photo_id = ?")->execute([$nextId]);
            $pdo->prepare("UPDATE users_meta SET value = ?, revision_timestamp = NOW() WHERE `database` = 'users_portfolio_groups' AND database_id = ? AND `key` = 'post_image'")->execute(['/photos/display/' . $nextFile, $groupId]);
            syncPhotoAlbumCoverToBd($groupId, $nextFile, $nextId);
        } else {
            $pdo->prepare("UPDATE users_meta SET value = '', revision_timestamp = NOW() WHERE `database` = 'users_portfolio_groups' AND database_id = ? AND `key` = 'post_image'")->execute([$groupId]);
            if (function_exists('callBdApi')) {
                @callBdApi('users_portfolio_groups/update', 'PUT', ['group_id' => $groupId, 'post_image' => ''], 6);
            }
        }
    }

    // Get remaining count
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM users_portfolio WHERE group_id = ? AND user_id = ? AND data_id = ? AND `status` = 1 AND file != ''");
    $stmtCount->execute([$groupId, $userId, $dataId]);
    $newCount = (int)$stmtCount->fetchColumn();

    return [
        'status'    => 'success',
        'message'   => 'Photo deleted successfully',
        'new_count' => $newCount
    ];
}

/**
 * Backward compatible Photo Album delete wrapper
 */
function handlePhotoAlbumDelete(?PDO $pdo = null, int $userId = 445, int $groupId = 0, int $photoId = 0): array
{
    return handleMultiPhotoDelete($pdo, $userId, $groupId, $photoId, 10);
}

/**
 * Handle Multi-Photo photo display order saving
 */
function handleMultiPhotoReorder(?PDO $pdo = null, int $userId = 445, int $groupId = 0, array $photoOrder = [], int $dataId = 10): array
{
    if (!$pdo) {
        $pdo = getDbConnection();
    }
    if (!$pdo) {
        return ['status' => 'error', 'message' => 'Database connection unavailable'];
    }
    if ($groupId <= 0 || empty($photoOrder)) {
        return ['status' => 'error', 'message' => 'No photo order or post ID provided'];
    }

    $updated = 0;
    $orderIndex = 1;
    $firstPhotoId = 0;

    foreach ($photoOrder as $key => $val) {
        $photoId = (is_numeric($key) && is_numeric($val) && (int)$key > 10) ? (int)$key : (int)$val;
        $order = (is_numeric($key) && is_numeric($val) && (int)$key > 10) ? (int)$val : $orderIndex;

        if ($photoId <= 0) continue;

        if ($firstPhotoId === 0) {
            $firstPhotoId = $photoId;
        }

        $isCover = ($orderIndex === 1) ? 1 : 0;

        $stmt = $pdo->prepare("UPDATE users_portfolio SET `order` = ?, group_cover = ?, revision_timestamp = NOW() WHERE photo_id = ? AND user_id = ? AND group_id = ? AND data_id = ?");
        $stmt->execute([$order, $isCover, $photoId, $userId, $groupId, $dataId]);
        $updated++;

        if (function_exists('callBdApi')) {
            @callBdApi('users_portfolio/update', 'PUT', [
                'photo_id'    => $photoId,
                'order'       => $order,
                'group_cover' => $isCover
            ]);
        }

        $orderIndex++;
    }

    // Update cover image in meta and BD
    if ($firstPhotoId > 0) {
        $stmtFirst = $pdo->prepare("SELECT file FROM users_portfolio WHERE photo_id = ? LIMIT 1");
        $stmtFirst->execute([$firstPhotoId]);
        $firstFile = $stmtFirst->fetchColumn();
        if ($firstFile) {
            $baseFirst = basename((string)$firstFile);
            $sMeta = $pdo->prepare("SELECT meta_id FROM users_meta WHERE `database` = 'users_portfolio_groups' AND database_id = ? AND `key` = 'post_image' LIMIT 1");
            $sMeta->execute([$groupId]);
            $mId = $sMeta->fetchColumn();
            if ($mId) {
                $pdo->prepare("UPDATE users_meta SET value = ?, revision_timestamp = NOW() WHERE meta_id = ?")->execute(['/photos/display/' . $baseFirst, $mId]);
            } else {
                $pdo->prepare("INSERT INTO users_meta (`database`, database_id, `key`, value, date_added, revision_timestamp) VALUES ('users_portfolio_groups', ?, 'post_image', ?, ?, NOW())")->execute([$groupId, '/photos/display/' . $baseFirst, date('YmdHis')]);
            }
            syncPhotoAlbumCoverToBd($groupId, $baseFirst, $firstPhotoId);
        }
    }

    return [
        'status'  => 'success',
        'message' => 'Photo order updated and synced between Localhost and Brilliant Directories!',
        'updated' => $updated
    ];
}

/**
 * Backward compatible Photo Album reorder wrapper
 */
function handlePhotoAlbumReorder(?PDO $pdo = null, int $userId = 445, int $groupId = 0, array $photoOrder = []): array
{
    return handleMultiPhotoReorder($pdo, $userId, $groupId, $photoOrder, 10);
}

/**
 * Two-way sync: pull latest photos from Brilliant Directories API into localhost DB
 */
function syncMultiPhotoPhotosFromBd(PDO $pdo, int $userId, int $groupId, int $dataId = 10): array
{
    if (!function_exists('callBdApi')) {
        return ['status' => 'error', 'message' => 'API function unavailable'];
    }

    try {
        $bdGroupId = resolveBdGroupId($groupId, $pdo);
        $portfolioList = [];
        if ($bdGroupId > 0) {
            $grpRes = callBdApi("users_portfolio_groups/get/{$bdGroupId}", 'GET', [], 6);
            if (!empty($grpRes['message'][0]['users_portfolio'])) {
                $portfolioList = $grpRes['message'][0]['users_portfolio'];
                if (isset($portfolioList['photo_id'])) {
                    $portfolioList = [$portfolioList];
                }
            }
        }
        if (empty($portfolioList)) {
            $portfolioList = fetchAllBdPortfolio($userId, $bdGroupId, $dataId);
            if (isset($portfolioList['photo_id'])) {
                $portfolioList = [$portfolioList];
            }
        }
        if (empty($portfolioList) || !is_array($portfolioList)) {
            return ['status' => 'success', 'synced' => 0];
        }

        $syncedCount = 0;
        $bdPhotoIds = [];

        foreach ($portfolioList as $p) {
            $bdPhotoId = (int)($p['photo_id'] ?? 0);
            $pBdGroupId = (int)($p['group_id'] ?? 0);
            $bdUserId  = (int)($p['user_id'] ?? 0);

            if ($userId > 0 && $bdUserId !== $userId) continue;
            if ($bdGroupId > 0 && $pBdGroupId > 0 && $pBdGroupId !== $bdGroupId) continue;
            if ($bdPhotoId <= 0) continue;

            $rawFile = (string)($p['file'] ?? '');
            $baseFile = basename($rawFile);
            if (empty($baseFile)) {
                if ($bdPhotoId > 0 && function_exists('callBdApi')) {
                    @callBdApi('users_portfolio/delete', 'DELETE', ['photo_id' => $bdPhotoId], 6);
                }
                continue;
            }

            $bdPhotoIds[] = $bdPhotoId;
            if (function_exists('ensureLocalPropertyPhotoFile')) {
                ensureLocalPropertyPhotoFile($baseFile);
            }

            $title = (string)($p['title'] ?? '');
            $desc  = (string)($p['desc'] ?? '');
            $link  = (string)($p['link'] ?? '');
            $order = (int)($p['order'] ?? 0);
            $status = isset($p['status']) ? (int)$p['status'] : 1;
            $cover = (int)($p['group_cover'] ?? 0);
            $token = (string)($p['photo_token'] ?? '');
            $storeFile = $baseFile;
            $bdDisplayUrl = 'https://stitchshe.directoryup.com/photos/display/' . $storeFile;

            $chk = $pdo->prepare("SELECT photo_id FROM users_portfolio WHERE photo_id = ? OR (photo_token = ? AND photo_token != '') LIMIT 1");
            $chk->execute([$bdPhotoId, $token]);
            $existingId = $chk->fetchColumn();

            if ($existingId) {
                $upd = $pdo->prepare("UPDATE users_portfolio SET
                    `order` = ?,
                    `status` = ?,
                    `title` = ?,
                    `desc` = ?,
                    `link` = ?,
                    `group_cover` = ?,
                    `file` = COALESCE(NULLIF(?, ''), `file`),
                    group_id = ?,
                    data_id = ?,
                    data_type = 4,
                    image_imported = '1',
                    original_image_url = ?,
                    revision_timestamp = NOW()
                    WHERE photo_id = ?");
                $upd->execute([$order, $status, $title, $desc, $link, $cover, $storeFile, $bdGroupId, $dataId, $bdDisplayUrl, $existingId]);
                $syncedCount++;
            } else {
                $ins = $pdo->prepare("INSERT INTO users_portfolio (
                    photo_id, user_id, group_id, file, orgfile, title, `desc`, link, photo_token,
                    `status`, `order`, group_cover, data_type, data_id, image_imported, original_image_url,
                    photo_date_added, revision_timestamp
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, 4, ?, '1', ?,
                    DATE_FORMAT(NOW(), '%Y%m%d%H%i%s'), NOW()
                )");
                $ins->execute([
                    $bdPhotoId, $userId, $bdGroupId, $storeFile, $storeFile, $title, $desc, $link,
                    $token ?: md5(uniqid('photo_', true)), $status, $order, $cover, $dataId, $bdDisplayUrl
                ]);
                $syncedCount++;
            }
        }

        // Two-way delete: if photos deleted on BD, remove locally if older than 30s
        if ($groupId > 0 && !empty($bdPhotoIds)) {
            $localStmt = $pdo->prepare("SELECT photo_id, revision_timestamp FROM users_portfolio WHERE group_id = ? AND user_id = ? AND data_id = ?");
            $localStmt->execute([$groupId, $userId, $dataId]);
            $localPhotos = $localStmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($localPhotos as $lp) {
                $lpId = (int)$lp['photo_id'];
                if (!in_array($lpId, $bdPhotoIds, true)) {
                    $revTime = !empty($lp['revision_timestamp']) ? strtotime($lp['revision_timestamp']) : 0;
                    if ($revTime < (time() - 30)) {
                        $pdo->prepare("DELETE FROM users_portfolio WHERE photo_id = ? AND user_id = ? AND data_id = ?")->execute([$lpId, $userId, $dataId]);
                    }
                }
            }
        }

        return ['status' => 'success', 'synced' => $syncedCount];
    } catch (\Throwable $e) {
        return ['status' => 'error', 'message' => $e->getMessage()];
    }
}

/**
 * Backward compatible Photo Album sync wrapper
 */
function syncPhotoAlbumPhotosFromBd(PDO $pdo, int $userId, int $groupId): array
{
    return syncMultiPhotoPhotosFromBd($pdo, $userId, $groupId, 10);
}

/**
 * Fetch multi-photo photos with formatted display URLs
 */
function fetchMultiPhotoPhotos(PDO $pdo, int $userId, int $groupId, int $dataId = 10): array
{
    if ($groupId <= 0) return [];
    $stmt = $pdo->prepare("SELECT * FROM users_portfolio WHERE group_id = ? AND user_id = ? AND data_id = ? AND `status` = 1 AND file != '' ORDER BY `order` ASC, photo_id ASC");
    $stmt->execute([$groupId, $userId, $dataId]);
    $photos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $siteBasePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
    foreach ($photos as &$p) {
        $rawFile = (string)($p['file'] ?? '');
        $cleanPath = ltrim($rawFile, '/');
        $base = basename($cleanPath);
        $p['display_url'] = $siteBasePath . '/photos/display/' . $base;
        $p['fallback_url'] = 'https://stitchshe.directoryup.com/photos/display/' . $base;
    }
    unset($p);

    return $photos;
}

/**
 * Backward compatible Photo Album fetch wrapper
 */
function fetchPhotoAlbumPhotos(PDO $pdo, int $userId, int $groupId): array
{
    return fetchMultiPhotoPhotos($pdo, $userId, $groupId, 10);
}
