<?php
// CLI: lists remaining absolute http(s) hosts in the localised templates (what still loads from remote).
foreach (glob(__DIR__ . '/tpl/*.html') as $f) {
    preg_match_all('#https?://[a-zA-Z0-9.-]+#', file_get_contents($f), $m);
    $c = array_count_values($m[0]);
    arsort($c);
    echo basename($f) . ': ';
    foreach ($c as $u => $n) {
        if (!preg_match('#w3\.org|schema\.org#', $u)) { echo "$u($n) "; }
    }
    echo "\n";
}
