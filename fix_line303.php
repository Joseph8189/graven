<?php
/**
 * Fixes the broken echo on line 303 of the live applynewloan_data.php
 */
$file = 'C:/xampp/htdocs/grazuri/application/include/applynewloan_data.php';
$lines = file($file, FILE_IGNORE_NEW_LINES);

echo "Total lines: " . count($lines) . "\n";
echo "Line 303 preview: " . substr($lines[302], 0, 100) . "\n\n";

if (strpos($lines[302], 'btnViewOpenLoans') === false) {
    echo "ERROR: btnViewOpenLoans not found on line 303\n";
    exit(1);
}

// Replace line 302 (0-indexed) and insert clean lines
$before = array_slice($lines, 0, 302);

$insert = [];
$insert[] = '								echo "<div class=\'alert alert-warning\' style=\'margin-top:10px;\'>";';
$insert[] = '								echo "<i class=\'fa fa-exclamation-triangle\'></i> <strong>This customer has open loan(s) with an outstanding balance.</strong><br>";';
$insert[] = '								echo "You must review and clear the open loan(s) before creating a new loan.<br><br>";';
$insert[] = '								$btnId = (int)$id;';
$insert[] = '								$btnName = htmlspecialchars(strtoupper($borrower[\'fname\']).\' \'.strtoupper($borrower[\'lname\']), ENT_QUOTES);';
$insert[] = '								echo "<button type=\'button\' class=\'btn btn-warning btn-sm\' id=\'btnViewOpenLoans\' data-borrower-id=\'$btnId\' data-borrower-name=\'$btnName\'><i class=\'fa fa-list\'></i>&nbsp; View &amp; Manage Open Loans</button>";';
$insert[] = '								echo "</div>";';

$after = array_slice($lines, 303); // skip the broken line 302, resume from 303

$newLines = array_merge($before, $insert, $after);

file_put_contents($file, implode("\n", $newLines) . "\n");
echo "Fixed. New line count: " . count($newLines) . "\n";

// Syntax check via shell
$out = shell_exec('"C:/xampp/php/php.exe" -l "' . $file . '" 2>&1');
echo "Syntax check: $out\n";

// Show the fixed lines
$verify = file($file, FILE_IGNORE_NEW_LINES);
echo "\nLines 300-312 after fix:\n";
for ($i = 299; $i <= 311; $i++) {
    echo ($i+1) . ": " . $verify[$i] . "\n";
}
