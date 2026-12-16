<?php
$link = mysqli_connect('127.0.0.1', 'root', '', 'xygbfpsg_loans');
mysqli_report(MYSQLI_REPORT_OFF);
$r = mysqli_query($link, "SELECT COUNT(*) AS c FROM bank_accounts");
$c = (int)mysqli_fetch_assoc($r)['c'];
echo "bank_accounts rows: $c\n";
if ($c === 0) {
    $ins = mysqli_query($link, "INSERT INTO bank_accounts (id,accountNumber,accountName,balance,gl_code,accountType) VALUES (1,'1122','Cash / M-Pesa Collection',500000.00,'13006','Cash')");
    echo $ins ? "Inserted OK\n" : "ERR: " . mysqli_error($link) . "\n";
} else {
    echo "Already has data\n";
}
// Also seed gl_codes if empty
$r2 = mysqli_query($link, "SELECT COUNT(*) AS c FROM gl_codes");
if ((int)mysqli_fetch_assoc($r2)['c'] === 0) {
    mysqli_query($link, "INSERT IGNORE INTO gl_codes (id,code,name,balance) VALUES (1,'13006','Loan Receivables',500000.00),(2,'40001','Interest Income',0.00),(3,'40002','Fees Income',0.00),(4,'99001','Loan Overpayments',0.00)");
    echo "Seeded gl_codes\n";
}
echo "Done\n";
