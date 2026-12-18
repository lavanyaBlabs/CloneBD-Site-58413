<?php
/**
 * Renders a captured live member-dashboard page (member-posts/tpl/member-*.html,
 * localised by member-posts/localize.php) with local member data.
 * Frontend only: all data/save logic stays in the calling account/*.php page.
 *
 * mp_member_render('events-view', [
 *   'user' => ['id'=>445,'name'=>'..','plan'=>'..','avatar'=>'file.webp'],
 *   'datatable_url' => '<base>/account/events/view.php',
 * ]);
 */
function mp_member_render(string $tpl, array $ctx): void
{
    $file = __DIR__ . '/tpl/member-' . $tpl . '.html';
    if (!is_file($file)) { return; }               // fall back to legacy markup
    $html = file_get_contents($file);

    $script   = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
    $basePath = rtrim(preg_replace('#/(account|member-posts)(/.*)?$#', '', $script), '/');
    $live     = 'https://stitchshe.directoryup.com';
    $u        = $ctx['user'] ?? [];
    $e        = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

    // --- member identity (sidebar) ---
    if (!empty($u['name']))  { $html = str_replace('Kavitha mani S', $e($u['name']), $html); }
    if (!empty($u['id']))    { $html = str_replace('Member ID #445', 'Member ID #' . (int)$u['id'], $html); }
    if (!empty($u['plan']))  { $html = str_replace('Plan: Guild Master Atelier', 'Plan: ' . $e($u['plan']), $html); }
    if (!empty($u['avatar'])) {
        $html = str_replace('/pictures/profile/pimage-445-371-photo.webp', '/pictures/profile/' . $u['avatar'], $html);
    }

    // --- DataTables server-side endpoint -> local page (same JSON protocol) ---
    if (!empty($ctx['datatable_url'])) {
        $html = preg_replace(
            '#/wapi/widget\?widget_name=Bootstrap%20Theme%20-%20Account%20-%20(?:Feature%20Body|Photo%20Albums)%20datatable&request_type=GET&header_type=json&external_action=getresults&#',
            str_replace('\\', '\\\\', $ctx['datatable_url']) . '?header_type=json&external_action=getresults&',
            $html
        );
    }

    // --- the one local form keeps a local action (+ hidden save fields); every other form is neutralised ---
    if (!empty($ctx['form_action'])) {
        $done = false;
        $html = preg_replace_callback('#<form\b[^>]*\bid=(["\'])(?:event_fields|property_listing)[^"\']*\1[^>]*>#i',
            function ($m) use ($ctx, &$done) {
                if ($done) { return $m[0]; }
                $done = true;
                $tag = preg_replace('#\baction=(["\'])[^"\']*\1#i', 'action="__LF__"', $m[0]);
                $hid = '';
                foreach (($ctx['hidden'] ?? []) as $k => $v) {
                    $hid .= '<input type="hidden" name="' . htmlspecialchars($k, ENT_QUOTES) . '" value="' . htmlspecialchars((string)$v, ENT_QUOTES) . '">';
                }
                $note = !empty($ctx['notice']) ? '<div class="alert alert-danger" role="alert">' . htmlspecialchars($ctx['notice'], ENT_QUOTES) . '</div>' : '';
                return $note . $tag . $hid;
            }, $html);
    }
    if (!empty($ctx['fill'])) { $html = mp_fill_form($html, $ctx['fill']); }
    $html = preg_replace('#(<form\b[^>]*?\baction=)(["\'])(?!__LF__)[^"\']*\2#i', '$1$2javascript:void(0)$2', $html);
    if (!empty($ctx['form_action'])) { $html = str_replace('__LF__', htmlspecialchars($ctx['form_action'], ENT_QUOTES), $html); }

    // --- root-relative URLs: assets -> local copy / live, pages -> local ---
    $html = preg_replace_callback('#(\b(?:href|src|action|data-photo|poster)=)(["\'])/(?!/)([^"\']*)\2#i',
        function ($m) use ($basePath, $live) {
            $path = $m[3];
            $isAsset = preg_match('#^(uploads|images|photos|pictures|logos|covers|directory|css|js|fonts)/#', $path) || preg_match('#\.(png|jpe?g|gif|webp|svg|ico|css|js|woff2?)(\?|$)#i', $path);
            if (strpos($path, 'api/') === 0 || strpos($path, 'wapi/') === 0) { return $m[1] . $m[2] . '#' . $m[2]; }
            $localSite = __DIR__ . '/assets/site/' . strtok($path, '?');
            if ($isAsset && is_file($localSite)) { return $m[1] . $m[2] . $basePath . '/member-posts/assets/site/' . $path . $m[2]; }
            return $m[1] . $m[2] . ($isAsset ? $live : $basePath) . '/' . $path . $m[2];
        }, $html);
    // JS-side root-relative widget lookups -> local stand-in
    $html = str_replace("'/wapi/widget?widget_name=Bootstrap%20Theme%20-%20Google%20Maps", "'" . $basePath . '/wapi/widget?widget_name=Bootstrap%20Theme%20-%20Google%20Maps', $html);
    // absolute links to the live site (logo, canonical, rss) stay inside the local app
    $html = preg_replace('#\bhref=(["\'])' . preg_quote($live, '#') . '/?#i', 'href=$1' . $basePath . '/', $html);
    $html = str_replace('{{ASSETS}}', $basePath . '/member-posts/assets', $html);

    header('Content-Type: text/html; charset=UTF-8');
    echo $html;
    exit;
}

/** Prefill inputs/textarea/select/radio of captured live form by field name. */
function mp_fill_form(string $html, array $vals): string
{
    $e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    foreach ($vals as $name => $val) {
        $n = preg_quote($name, '#');
        // radios / checkboxes
        $html = preg_replace_callback('#<input\b(?=[^>]*\bname=["\']' . $n . '["\'])(?=[^>]*\btype=["\'](?:radio|checkbox)["\'])[^>]*>#i', function ($m) use ($val) {
            $tag = preg_replace('#\s+checked(?:=(["\'])checked\1)?#i', '', $m[0]);
            if (preg_match('#\bvalue=["\']([^"\']*)["\']#i', $tag, $v) && (string)$v[1] === (string)$val) {
                $tag = preg_replace('#/?>$#', ' checked="checked"$0', $tag);
            }
            return $tag;
        }, $html);
        // text-like inputs (value attr, possibly bare "value")
        $html = preg_replace_callback('#<input\b(?=[^>]*\bname=["\']' . $n . '["\'])(?![^>]*\btype=["\'](?:radio|checkbox|file)["\'])[^>]*>#i', function ($m) use ($e, $val) {
            $tag = $m[0];
            if (preg_match('#\bvalue=(["\'])[^"\']*\1#i', $tag)) {
                return preg_replace('#\bvalue=(["\'])[^"\']*\1#i', 'value="' . $e($val) . '"', $tag, 1);
            }
            if (preg_match('#\bvalue(?=[\s/>])#i', $tag)) {
                return preg_replace('#\bvalue(?=[\s/>])#i', 'value="' . $e($val) . '"', $tag, 1);
            }
            return preg_replace('#/?>$#', ' value="' . $e($val) . '"$0', $tag);
        }, $html);
        // textarea
        $html = preg_replace_callback('#(<textarea\b[^>]*\bname=["\']' . $n . '["\'][^>]*>)(.*?)(</textarea>)#is', fn($m) => $m[1] . $e($val) . $m[3], $html);
        // select
        $html = preg_replace_callback('#(<select\b[^>]*\bname=["\']' . $n . '["\'][^>]*>)(.*?)(</select>)#is', function ($m) use ($e, $val) {
            $opts = preg_replace('#\s+selected(?:=(["\'])selected\1)?#i', '', $m[2]);
            $opts = preg_replace_callback('#<option\b[^>]*>#i', function ($o) use ($val) {
                return (preg_match('#\bvalue=["\']([^"\']*)["\']#i', $o[0], $v) && (string)$v[1] === (string)$val)
                    ? preg_replace('#>$#', ' selected="selected">', $o[0]) : $o[0];
            }, $opts);
            return $m[1] . $opts . $m[3];
        }, $html);
    }
    return $html;
}
/** Avatar file + base path helpers shared by member pages. */
function mp_member_avatar(?PDO $pdo, int $userId): string
{
    if (!$pdo || $userId <= 0) { return ''; }
    try {
        $st = $pdo->prepare("SELECT file FROM users_photo WHERE user_id = ? AND type = 'photo' ORDER BY photo_id DESC LIMIT 1");
        $st->execute([$userId]);
        return (string)($st->fetchColumn() ?: '');
    } catch (\Throwable $e) { return ''; }
}
function mp_base_path(): string
{
    return rtrim(preg_replace('#/(account|member-posts)(/.*)?$#', '', str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/')), '/');
}
function mp_ui_date($raw): string
{
    $s = preg_replace('/\D/', '', (string)$raw);
    if (strlen($s) >= 8) { return substr($s, 6, 2) . '/' . substr($s, 4, 2) . '/' . substr($s, 0, 4); }
    $ts = strtotime((string)$raw);
    return $ts ? date('d/m/Y', $ts) : '';
}
