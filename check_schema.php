<?php
$link = mysqli_connect('127.0.0.1', 'root', '', 'xygbfpsg_loans');
mysqli_report(MYSQLI_REPORT_OFF);

$tables = ['pay_schedule', 'loan_info', 'borrowers', 'payments', 'systemset'];
foreach ($tables as $t) {
    echo "\n=== $t ===\n";
    $r = mysqli_query($link, "DESCRIBE `$t`");
    if (!$r) { echo "ERROR: " . mysqli_error($link) . "\n"; continue; }
    while ($row = mysqli_fetch_assoc($r)) {
        echo "  {$row['Field']} | {$row['Type']} | default: {$row['Default']}\n";
    }
}
