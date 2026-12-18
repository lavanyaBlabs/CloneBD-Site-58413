<?php
/**
 * module6/manage/presets.php - data-driven presets for the admin "Manage Posts" screen
 * (My Content > Manage Posts, viewPosts.php).  One preset per post type; the page
 * renderer (module6/manage_posts.php) reads ONLY from these arrays.
 *
 *   m6a_post_types()          -> list shown in "Select Post Type" + "Publish New Post" modal
 *   m6a_preset(int $dataId)   -> preset array (see keys below)
 *
 * Preset keys
 *   key        string  preset id (event|property|default)
 *   data_id    int     BD data_categories.data_id
 *   data_type  int     20 = single image post (data_posts), 4 = multi image post (users_portfolio_groups)
 *   name       string  post type name
 *   prefix     string  public url prefix (/events/slug)
 *   table      string  data_posts | users_portfolio_groups
 *   dates      string[] which date lines to show: created,last_edit,start,end,id
 *   sticky     bool    featured-post box uses the "-true" id suffix (single-image posts)
 *   rows       array   seeded rows (see m6a_row_defaults())
 */
declare(strict_types=1);

/** All post types (id, name, data_type, seeded post count) - mirrors the live "Select Post Type" list. */
function m6a_post_types(): array {
    return [
        ['id' => 6,  'name' => 'Classified',            'type' => 4,  'count' => 6],
        ['id' => 15, 'name' => 'Community Article',     'type' => 20, 'count' => 7],
        ['id' => 7,  'name' => 'Coupon',                'type' => 20, 'count' => 5],
        ['id' => 71, 'name' => 'Discussion',            'type' => 20, 'count' => 4],
        ['id' => 8,  'name' => 'Event',                 'type' => 20, 'count' => 3],
        ['id' => 9,  'name' => 'Job Listing',           'type' => 20, 'count' => 5],
        ['id' => 10, 'name' => 'Photo Album',           'type' => 4,  'count' => 6],
        ['id' => 11, 'name' => 'Product',               'type' => 4,  'count' => 0],
        ['id' => 12, 'name' => 'Property',              'type' => 4,  'count' => 3],
        ['id' => 5,  'name' => 'SoundCloud Post',       'type' => 20, 'count' => 0],
        ['id' => 13, 'name' => 'Video',                 'type' => 9,  'count' => 0],
        ['id' => 73, 'name' => 'Website - Digital Prod...', 'type' => 4, 'count' => 0, 'full' => 'Website - Digital Product'],
        ['id' => 14, 'name' => 'Website Blog Article',  'type' => 20, 'count' => 6],
    ];
}

/** Shared author block for seeded rows (live: member #445, plan "Guild Master Atelier"). */
function m6a_author(): array {
    return [
        'plan' => 'Guild Master Atelier', 'plan_id' => 2,
        'name' => 'Kavitha mani S', 'id' => 445,
        'img'  => 'https://stitchshe.directoryup.com/pictures/profile/pimage-445-371-photo.webp',
    ];
}

/** Batch 6B manage-post rows captured from live admin (design-ref/module6b data JSON). */
function m6a_snapshot_preset(int $dataId, string $key, string $name, string $prefix, int $dataType, bool $sticky, array $dates): ?array {
    $path = dirname(__DIR__, 2) . '/design-ref/module6b/data/manage-' . $dataId . '.json';
    if (!is_file($path)) { return null; }
    $j = json_decode((string)file_get_contents($path), true);
    if (!is_array($j)) { return null; }
    $rows = [];
    foreach ($j['rows'] ?? [] as $r) {
        $rows[] = [
            'id' => $r['id'], 'status' => $r['status'], 'title' => $r['title'], 'slug' => $r['slug'],
            'desc' => $r['desc'] ?? '', 'thumb' => $r['thumb'], 'author' => $r['author'],
            'created' => $r['created'] ?? '', 'last_edit' => $r['last_edit'] ?? '',
            'start' => $r['start'] ?? '', 'end' => $r['end'] ?? '',
            'img_edit' => !empty($r['img_edit']),
        ];
    }
    return [
        'key' => $key, 'data_id' => $dataId, 'data_type' => $dataType, 'name' => $name, 'prefix' => $prefix,
        'table' => $dataType === 4 ? 'users_portfolio_groups' : 'data_posts',
        'pk' => $dataType === 4 ? 'group_id' : 'post_id',
        'sticky' => $sticky, 'dates' => $dates,
        'col_widths' => $j['col_widths'] ?? [24, 225, 195, 753],
        'rows' => $rows,
    ];
}

/** Batch B manage presets (module6/manage/presets/<id>.php); batch A may add more. */
function m6a_registry(): array {
    static $reg = null;
    if ($reg !== null) {
        return $reg;
    }
    $reg = [];
    foreach (glob(__DIR__ . '/presets/[!_]*.php') ?: [] as $pf) {
        if (!preg_match('/^\d+\.php$/', basename($pf))) {
            continue;
        }
        $chunk = (array)require $pf;
        foreach ($chunk['_ids'] ?? [] as $id => $key) {
            if (isset($chunk[$key]) && is_array($chunk[$key])) {
                $reg[(int)$id] = $chunk[$key];
            }
        }
    }
    return $reg;
}

function m6a_preset(int $dataId): array {
    $reg = m6a_registry();
    if (isset($reg[$dataId])) {
        return $reg[$dataId];
    }
    $author = m6a_author();
    $ph = 'https://stitchshe.directoryup.com/uploads/news-pictures-thumbnails/360_F_657370150_pdNeG5pjI976ZasVbKN9VqH1rfoykdYU.jpg';
    $phGroup = 'https://stitchshe.directoryup.com//images/360_F_657370150_pdNeG5pjI976ZasVbKN9VqH1rfoykdYU.jpg';

    if ($dataId === 8) {
        return [
            'key' => 'event', 'data_id' => 8, 'data_type' => 20, 'name' => 'Event', 'prefix' => 'events',
            'table' => 'data_posts', 'pk' => 'post_id', 'sticky' => true,
            'dates' => ['created', 'last_edit', 'start', 'end', 'id'], 'col_widths' => [23, 176, 152, 589],
            'rows' => [
                ['id' => 196, 'status' => 2, 'title' => 'demo', 'slug' => 'demo', 'desc' => '', 'thumb' => $ph, 'author' => $author,
                 'created' => '11/11/2026', 'last_edit' => '11/11/2026', 'start' => '11/11/2026', 'end' => '11/11/2026', 'img_edit' => false],
                ['id' => 193, 'status' => 2, 'title' => 'welcome test1', 'slug' => 'welcome-test1', 'desc' => '', 'thumb' => 'https://stitchshe.directoryup.com/pictures/post/event-445-1794222984-776-e775f5da.png', 'author' => $author,
                 'created' => '09/11/2026', 'last_edit' => '11/11/2026', 'start' => '10/11/2026', 'end' => '10/11/2026', 'img_edit' => true],
                ['id' => 184, 'status' => 1, 'title' => 'Chennai Haute Couture Fashion Summit 8019', 'slug' => 'chennai-haute-couture-fashion-summit-8019',
                 'desc' => 'Exclusive showcase of handloom fabrics, silk weaves, and sustainable couture garments.', 'thumb' => $ph, 'author' => $author,
                 'created' => '05/11/2026', 'last_edit' => '07/11/2026', 'start' => '12/11/2026', 'end' => '15/11/2026', 'img_edit' => false],
            ],
        ];
    }
    $batchA = [
        5  => ['soundcloud', 'SoundCloud Post', 'audio', 20, true,  ['created', 'last_edit', 'id']],
        6  => ['classified', 'Classified', 'classifieds', 4, false, ['created', 'last_edit', 'id']],
        7  => ['coupon', 'Coupon', 'coupons', 20, true,  ['created', 'last_edit', 'end', 'id']],
        9  => ['job', 'Job Listing', 'jobs', 20, true,  ['created', 'last_edit', 'start', 'id']],
        10 => ['photo_album', 'Photo Album', 'photo-albums', 4, false, ['created', 'last_edit', 'id']],
    ];
    if (isset($batchA[$dataId])) {
        [$key, $name, $prefix, $type, $sticky, $dates] = $batchA[$dataId];
        $snap = m6a_snapshot_preset($dataId, $key, $name, $prefix, $type, $sticky, $dates);
        if ($snap !== null) { return $snap; }
    }
    if ($dataId === 12) {
        return [
            'key' => 'property', 'data_id' => 12, 'data_type' => 4, 'name' => 'Property', 'prefix' => 'properties',
            'table' => 'users_portfolio_groups', 'pk' => 'group_id', 'sticky' => true,
            'dates' => ['created', 'last_edit', 'id'], 'col_widths' => [23, 176, 152, 589],
            'rows' => [
                ['id' => 47, 'status' => 1, 'title' => 'demo updated test123', 'slug' => 'demo-updated-test123', 'desc' => '', 'thumb' => $phGroup, 'author' => $author,
                 'created' => '', 'last_edit' => '11/11/2026', 'img_edit' => false],
                ['id' => 36, 'status' => 1, 'title' => 'Heritage Designer Showroom Atelier 7745', 'slug' => 'heritage-designer-showroom-atelier-7745',
                 'desc' => 'Spacious designer studio with natural lighting, fitting rooms, and display galleries.', 'thumb' => $phGroup, 'author' => $author,
                 'created' => '', 'last_edit' => '05/11/2026', 'img_edit' => false],
                ['id' => 30, 'status' => 1, 'title' => 'Heritage Designer Showroom Atelier 1349', 'slug' => 'heritage-designer-showroom-atelier-1349',
                 'desc' => 'Spacious designer studio with natural lighting, fitting rooms, and display galleries.', 'thumb' => $phGroup, 'author' => $author,
                 'created' => '', 'last_edit' => '04/11/2026', 'img_edit' => false],
            ],
        ];
    }
    // generic fallback: an empty list for any other post type id
    $name = 'Post';
    $type = 20;
    foreach (m6a_post_types() as $t) {
        if ($t['id'] === $dataId) { $name = $t['full'] ?? $t['name']; $type = $t['type']; }
    }
    return [
        'key' => 'default', 'data_id' => $dataId, 'data_type' => $type, 'name' => $name, 'prefix' => strtolower($name) . 's',
        'table' => $type === 4 ? 'users_portfolio_groups' : 'data_posts', 'pk' => $type === 4 ? 'group_id' : 'post_id',
        'sticky' => $type !== 4, 'dates' => ['created', 'last_edit', 'id'], 'rows' => [],
    ];
}
