<?php
declare(strict_types=1);
/** One-off: write batch-B manage preset PHP files from design-ref extraction. */
require_once __DIR__ . '/_lists.php';
$raw = file_get_contents(dirname(__DIR__, 3) . '/design-ref/module6b/data/manage-batch-b.raw');
$raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
$raw = preg_replace('/^(?:\s*Warning:.*\n)+/m', '', $raw);
$keys = [11 => 'product', 13 => 'video', 14 => 'blog', 15 => 'article', 71 => 'discussion', 72 => 'sub_account', 73 => 'digital_product'];
$dir = __DIR__;
foreach (preg_split('/\r?\n---\r?\n/', $raw) as $chunk) {
    $chunk = trim($chunk);
    if ($chunk === '' || $chunk[0] !== '{') continue;
    $j = json_decode($chunk, true);
    if (!$j || !isset($keys[$j['id']])) continue;
    $id = (int)$j['id'];
    $key = $keys[$id];
    $m = $j['meta'];
    $m['data_id'] = $id;
    $m['col_widths'] = $j['col_widths'];
    $m['dates'] = $j['dates'];
    $rows = $j['rows'];
    $extra = [];
    if (!empty($m['empty_msg'])) {
        $extra['empty_message'] = $m['empty_msg'];
    }
    $shell = m6a_shell($key, $m, $rows, $extra);
    $php = "<?php\ndeclare(strict_types=1);\nrequire_once __DIR__ . '/_lists.php';\n\nreturn [\n"
        . "    '_ids' => [$id => '$key'],\n"
        . "    '$key' => " . var_export($shell, true) . ",\n];\n";
    file_put_contents("$dir/{$id}.php", $php);
    echo "wrote $id.php (" . count($rows) . " rows)\n";
}
