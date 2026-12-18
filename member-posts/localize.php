<?php
// member-posts/localize.php - CLI: downloads the public CDN assets referenced by member-posts/tpl/*.html
// into member-posts/assets/ and rewrites the templates to the local copies; strips tracking/chat/payment scripts.
// Usage: php member-posts/localize.php
declare(strict_types=1);
set_time_limit(0);
ini_set('pcre.backtrack_limit', '200000000');
ini_set('pcre.jit', '0');

$root = __DIR__;
$assets = $root . '/assets';
$ctx = stream_context_create(['http' => ['timeout' => 25, 'header' => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36\r\n"],
                              'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
$done = [];

function fetch(string $url, $ctx): ?string {
    $d = @file_get_contents($url, false, $ctx);
    return $d === false ? null : $d;
}
/** Download $url to assets/<sub>/<path>; returns the template-relative token path. */
function grab(string $url, string $sub, string $assets, $ctx, array &$done): ?string {
    $u = parse_url(str_starts_with($url, '//') ? 'https:' . $url : $url);
    if (!$u || empty($u['host']) || empty($u['path']) || substr($u['path'], -1) === '/') { return null; }
    $rel = $sub . '/' . $u['host'] . $u['path'];
    $rel = preg_replace('#[^A-Za-z0-9_./-]#', '_', $rel);
    $dest = $assets . '/' . $rel;
    if (isset($done[$dest])) { return $rel; }
    $done[$dest] = true;
    if (!is_file($dest)) {
        $data = fetch(($u['scheme'] ?? 'https') . '://' . $u['host'] . $u['path'] . (isset($u['query']) ? '?' . $u['query'] : ''), $ctx);
        if ($data === null) { fwrite(STDERR, "FAIL $url\n"); unset($done[$dest]); return null; }
        @mkdir(dirname($dest), 0777, true);
        file_put_contents($dest, $data);
        if (preg_match('#\.css$#i', $u['path'])) {
            $css = localizeCss($data, $url, $assets, $ctx, $done, dirname($rel));
            file_put_contents($dest, $css);
        }
    }
    return $rel;
}
function localizeCss(string $css, string $base, string $assets, $ctx, array &$done, string $selfDir): string {
    return preg_replace_callback('#url\(\s*([\'"]?)([^)\'"]+)\1\s*\)#i', function ($m) use ($base, $assets, $ctx, &$done, $selfDir) {
        $ref = trim($m[2]);
        if (str_starts_with($ref, 'data:') || str_starts_with($ref, '#')) { return $m[0]; }
        $abs = resolve($ref, $base);
        $path = grab($abs, 'cdn', $assets, $ctx, $done);
        if ($path === null) { return $m[0]; }
        // css file lives in assets/<selfDir>; make url relative to assets root via ../ chain
        $up = str_repeat('../', substr_count($selfDir, '/') + 1);
        return 'url(' . $m[1] . $up . $path . $m[1] . ')';
    }, $css);
}
function resolve(string $ref, string $base): string {
    if (preg_match('#^(https?:)?//#', $ref)) { return str_starts_with($ref, '//') ? 'https:' . $ref : $ref; }
    $b = parse_url($base);
    $origin = $b['scheme'] . '://' . $b['host'];
    if ($ref[0] === '/') { return $origin . $ref; }
    $dir = rtrim(dirname($b['path']), '/');
    $parts = explode('/', $dir . '/' . $ref); $out = [];
    foreach ($parts as $p) { if ($p === '..') { array_pop($out); } elseif ($p !== '.' && $p !== '') { $out[] = $p; } }
    return $origin . '/' . implode('/', $out);
}

foreach (glob($root . '/tpl/*.html') as $f) {
    $h = file_get_contents($f);
    // strip tracking / chat / payment / analytics
    $h = preg_replace('#<script[^>]+(tidio|js\.stripe|googletagmanager|google-analytics|facebook\.net|hotjar|clarity\.ms)[^>]*>\s*</script>#is', '', $h);
    $h = preg_replace_callback('#<script\b[^>]*>(.*?)</script>#is', function ($m) {
        return preg_match('#gtag\(|fbq\(|_hjSettings|tidioChatApi|Stripe\(|dataLayer#', $m[1]) ? '' : $m[0];
    }, $h) ?? $h;
    $h = preg_replace('#<script[^>]+embedly[^>]*>\s*</script>#is', '', $h);
    // CDN URLs inside inline JS strings (e.g. lazy-loaded sweetalert2)
    $h = preg_replace_callback('#(["\'])(https://(?:cdnjs\.cloudflare\.com|cdn\.jsdelivr\.net)/[^"\'\s]+\.(?:js|css))\1#i', function ($m) use ($assets, $ctx, &$done) {
        $p = grab($m[2], 'cdn', $assets, $ctx, $done);
        return $p ? $m[1] . '{{ASSETS}}/' . $p . $m[1] : $m[0];
    }, $h);
    // assets from the platform CDN (href/src/inline url())
    $h = preg_replace_callback('#((?:href|src)=)(["\'])((?:https?:)?//(?:www\.)?(?:optimizecdn\.com|cdnjs\.cloudflare\.com|cdn\.jsdelivr\.net|code\.jquery\.com|cdn\.datatables\.net)[^"\']*)\2#i', function ($m) use ($assets, $ctx, &$done) {
        $p = grab($m[3], 'cdn', $assets, $ctx, $done);
        return $p ? $m[1] . $m[2] . '{{ASSETS}}/' . $p . $m[2] : $m[0];
    }, $h);
    $h = preg_replace_callback('#url\((["\']?)((?:https?:)?//(?:www\.)?(?:optimizecdn\.com|cdnjs\.cloudflare\.com|cdn\.jsdelivr\.net|code\.jquery\.com|cdn\.datatables\.net)[^)"\']*)\1\)#i', function ($m) use ($assets, $ctx, &$done) {
        $p = grab($m[2], 'cdn', $assets, $ctx, $done);
        return $p ? 'url(' . $m[1] . '{{ASSETS}}/' . $p . $m[1] . ')' : $m[0];
    }, $h);
    // google fonts css (+ font files)
    $h = preg_replace_callback('#((?:href)=)(["\'])(https://fonts\.googleapis\.com/[^"\']*)\2#i', function ($m) use ($assets, $ctx, &$done) {
        $url = html_entity_decode($m[3]);
        $key = 'gfonts/' . substr(md5($url), 0, 10) . '.css';
        $dest = $assets . '/' . $key;
        if (!is_file($dest)) {
            $css = fetch($url, $ctx);
            if ($css === null) { return $m[0]; }
            $css = preg_replace_callback('#url\((https://fonts\.gstatic\.com[^)]+)\)#i', function ($mm) use ($assets, $ctx, &$done) {
                $p = grab($mm[1], 'gfonts', $assets, $ctx, $done);
                return $p ? 'url(' . substr($p, strlen('gfonts/')) . ')' : $mm[0];
            }, $css);
            @mkdir(dirname($dest), 0777, true);
            file_put_contents($dest, $css);
        }
        return $m[1] . $m[2] . '{{ASSETS}}/' . $key . $m[2];
    }, $h);
    // dead CDN files (404) -> drop the tag
    $h = preg_replace('#<script[^>]+html5shiv[^>]*>\s*</script>#i', '', $h);
    // site-hosted static assets referenced with root-relative paths -> assets/site/<path>
    preg_match_all('#["\'(=]/((?:uploads|images|photos|pictures|logos|covers|directory)/[^"\')\s?\\\\<>]+\.(?:png|jpe?g|gif|svg|webp|ico|css|js|woff2?|ttf))#i', $h, $mm);
    foreach (array_unique($mm[1]) as $rp) {
        $dest = $assets . '/site/' . $rp;
        if (is_file($dest)) { continue; }
        $d = fetch('https://stitchshe.directoryup.com/' . $rp, $ctx);
        if ($d === null) { fwrite(STDERR, "SITE-FAIL $rp\n"); continue; }
        @mkdir(dirname($dest), 0777, true);
        file_put_contents($dest, $d);
    }
    // the "media=print onload" non-blocking duplicates are harmless; leave. Remove preconnect to third parties.
    $h = preg_replace('#<link[^>]+rel=["\'](?:preconnect|dns-prefetch)["\'][^>]*>#i', '', $h);
    file_put_contents($f, $h);
    echo basename($f) . " done\n";
}
echo "assets: " . count($done) . " files\n";
