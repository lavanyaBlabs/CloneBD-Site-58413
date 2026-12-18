<?php
// member-posts/build.php - one-off CLI builder: turns captured live public pages
// (design-ref/module6a/member/live-*.html) into render templates (member-posts/tpl/*.html).
// Usage: php member-posts/build.php
declare(strict_types=1);

$src = __DIR__ . '/../design-ref/module6a/member/';
$out = __DIR__ . '/tpl/';
if (!is_dir($out)) { mkdir($out, 0777, true); }

function clean(string $h): string {
    // analytics only; everything else is kept so computed layout stays identical to live
    $h = preg_replace('#<script[^>]+googletagmanager[^>]*></script>#i', '', $h);
    $h = preg_replace('#<script>\s*window\.dataLayer.*?</script>#is', '', $h);
    return $h;
}
function cut(string $h, string $from, string $to, string $token, ?string &$piece = null): string {
    $a = strpos($h, $from);
    $b = strpos($h, $to, $a === false ? 0 : $a);
    if ($a === false || $b === false) { fwrite(STDERR, "cut failed: $from\n"); return $h; }
    $b += strlen($to);
    $piece = substr($h, $a, $b - $a);
    return substr($h, 0, $a) . $token . substr($h, $b);
}

// ---------- Events search results ----------
foreach ([['live-', ''], ['live-member-', '-member']] as [$pre, $suf]) {
$h = clean(file_get_contents($src . $pre . 'events' . ($suf ? '-list' : '') . '.html'));
$h = cut($h, '<div class="search_result row-fluid', '<span class="google-pin-location post" id="google-pin"', '{{ITEMS}}', $item);
// finish the pin span (closes at first "</span>" after it)
$pinEnd = strpos($h, '</span>', strpos($h, '{{ITEMS}}'));
// pin span was cut only up to its opening; take its remainder into the item piece
$rest = substr($h, strlen(substr($h, 0, strpos($h, '{{ITEMS}}') + 9)));
$k = strpos($rest, '</span>');
$item .= substr($rest, 0, $k + 7);
$h = substr($h, 0, strpos($h, '{{ITEMS}}') + 9) . substr($rest, $k + 7);
$h = str_replace('<span class="current__amount__js">1</span>', '<span class="current__amount__js">{{CUR}}</span>', $h);
$h = str_replace('<span class="total__js">1</span>', '<span class="total__js">{{TOTAL}}</span>', $h);
$h = str_replace('<meta itemprop="numberOfItems" content="12">', '<meta itemprop="numberOfItems" content="{{TOTAL}}">', $h);
file_put_contents($out . 'events-list' . $suf . '.html', $h);

// item: drop JSON-LD blob (not visual), tokenise record values
$item = preg_replace('#<script type="application/ld\+json">.*?</script>#is', '', $item);
$map = [
    'Chennai Haute Couture Fashion Summit 8019'          => '{{TITLE}}',
    'events/chennai-haute-couture-fashion-summit-8019'   => '{{PATH}}',
    '/india/chennai/bridal-haute-couture/kavitha-mani-s' => '{{AUTHOR_URL}}',
    'Kavitha mani S'                                     => '{{AUTHOR}}',
    '>12/11/2026<'                                       => '>{{START_DATE}}<',
    'Exclusive showcase of handloom fabrics, silk weaves, and sustainable couture garments....' => '{{EXCERPT}}',
    'Guindy, Chennai, Tamil Nadu'                        => '{{LOCATION}}',
    '/uploads/news-pictures-thumbnails/360_F_657370150_pdNeG5pjI976ZasVbKN9VqH1rfoykdYU.jpg' => '{{THUMB}}',
    '/uploads/news-pictures/360_F_657370150_pdNeG5pjI976ZasVbKN9VqH1rfoykdYU.jpg' => '{{PHOTO}}',
    '13.04824280'                                        => '{{LAT}}',
    '80.24542190'                                        => '{{LNG}}',
    '20261115'                                           => '{{EXPIRE}}',
    'data-userid="445"'                                  => 'data-userid="{{USER_ID}}"',
    '184'                                                => '{{POST_ID}}',
];
$item = strtr($item, $map);
// "Posted 05/11/2026" + start time
$item = preg_replace('#(Posted\s*)\d{2}/\d{2}/\d{4}#', '$1{{POSTED}}', $item, 1);
$item = preg_replace('#(<span class="inline-block">\s*)12:00 AM#', '$1{{START_TIME}}', $item, 1);
if (!$suf) { file_put_contents($out . 'events-item.html', $item); }

// ---------- Event detail ----------
$h = clean(file_get_contents($src . $pre . 'event-detail.html'));
$h = cut($h, '<div class="tags">', '</div>', '{{TAGS_BLOCK}}', $tags);
$dmap = [
    'Chennai Haute Couture Fashion Summit 8019'          => '{{TITLE}}',
    'chennai-haute-couture-fashion-summit-8019'          => '{{SLUG}}',
    '/india/chennai/bridal-haute-couture/kavitha-mani-s' => '{{AUTHOR_URL}}',
    'Kavitha mani S'                                     => '{{AUTHOR}}',
    'Guindy, Chennai, Tamil Nadu'                        => '{{LOCATION}}',
    'Exclusive showcase of handloom fabrics, silk weaves, and sustainable couture garments.' => '{{DESC}}',
    'data-postid="184"'                                  => 'data-postid="{{POST_ID}}"',
    'item-post-list-184'                                 => 'item-post-list-{{POST_ID}}',
    "id='number-184'"                                    => "id='number-{{POST_ID}}'",
    'data-userid="445"'                                  => 'data-userid="{{USER_ID}}"',
];
$h = strtr($h, $dmap);
$h = preg_replace('#(posted-by-snippet-date">\s*)\d{2}/\d{2}/\d{4}#', '$1{{POSTED}}', $h, 1);
foreach (['Start Date' => 'START_DATE', 'Start Time' => 'START_TIME', 'End Date' => 'END_DATE', 'End Time' => 'END_TIME'] as $lbl => $tok) {
    $h = preg_replace('#(' . preg_quote($lbl, '#') . '\s*</b>\s*<br>\s*)[^<]+#', '$1{{' . $tok . '}} ', $h, 1);
}
file_put_contents($out . 'event-detail' . $suf . '.html', $h);
if (!$suf) { file_put_contents($out . 'event-detail-tags.html', $tags); }

// ---------- Properties (seeded from live markup: no local data source exists) ----------
foreach (['properties' . ($suf ? '-list' : '') => 'properties-list', 'property-detail' => 'property-detail'] as $f => $o) {
    file_put_contents($out . $o . $suf . '.html', clean(file_get_contents($src . $pre . $f . '.html')));
}
}
echo "built: " . implode(', ', array_map('basename', glob($out . '*.html'))) . "\n";
