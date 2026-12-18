<?php
/** partials/foot.php - scripts. Needs $m6 (icons[]). */
$m6mt = static fn(string $f): string => (string)(@filemtime(dirname(__DIR__, 2) . '/' . $f) ?: time());
?>
<script>window.M6_ICONS = <?php echo json_encode(array_values($m6['icons'] ?? []), JSON_UNESCAPED_UNICODE); ?>; window.M6_SAVE_URL = 'save-post-type.php';</script>
<script src="https://www.optimizecdn.com/admin/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.15/codemirror.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.15/mode/xml/xml.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.15/mode/javascript/javascript.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.15/mode/css/css.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.15/mode/htmlmixed/htmlmixed.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.15/mode/php/php.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.15/mode/clike/clike.min.js"></script>
<script src="module6/module6.js?v=<?php echo $m6mt('module6/module6.js'); ?>"></script>
</body>
</html>
