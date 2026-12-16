<?php
$src   = file_get_contents('application/include/newloans_data.php');
$lines = explode("\n", $src);
$out   = [];

// Find all foreach/for loops that appear inside <script> blocks
$inScript = false;
$scriptStart = 0;
for ($i = 0; $i < count($lines); $i++) {
    $l = $lines[$i];
    if (stripos($l, '<script') !== false && stripos($l, '</script>') === false) {
        $inScript = true;
        $scriptStart = $i + 1;
    }
    if (stripos($l, '</script>') !== false) $inScript = false;

    if ($inScript) {
        // Any PHP tag inside a script block is a potential problem
        if (strpos($l, '<?php') !== false || strpos($l, '?>') !== false) {
            $out[] = "L" . ($i+1) . " [script started L$scriptStart]: " . trim($l);
        }
    }
}

file_put_contents('_js_error_report.txt', implode("\n", $out));
echo "Done. " . count($out) . " lines written to _js_error_report.txt\n";
