<?php
$src = file_get_contents('config/connect.php');
preg_match_all("/mysqli_connect\s*\(\s*'([^']*)'\s*,\s*'([^']*)'\s*,\s*'([^']*)'\s*,\s*'([^']*)'/", $src, $all);
$n = count($all[1]);
echo "$n connection(s) found:\n";
for ($i=0; $i<$n; $i++) {
    echo "  [$i] host={$all[1][$i]} user={$all[2][$i]} db={$all[4][$i]}\n";
}
file_put_contents('_creds_out.txt', print_r($all, true));
echo "Written to _creds_out.txt\n";
