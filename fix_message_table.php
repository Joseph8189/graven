<?php
$link = mysqli_connect('127.0.0.1', 'root', '', 'xygbfpsg_loans');
mysqli_report(MYSQLI_REPORT_OFF);

function run($link, $sql, $lbl='') {
    $r = mysqli_query($link, $sql);
    $l = $lbl ?: substr(trim($sql),0,60);
    echo ($r ? "OK  " : "ERR ") . ": $l" . ($r ? "" : " -> ".mysqli_error($link)) . "\n";
    return $r;
}
function addCol($link, $table, $col, $def) {
    $r = mysqli_query($link, "SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$table' AND COLUMN_NAME='$col'");
    if ((int)mysqli_fetch_assoc($r)['c'] === 0) run($link, "ALTER TABLE `$table` ADD COLUMN `$col` $def", "ADD $table.$col");
    else echo "SKIP: $table.$col\n";
}

echo "=== Fix message table ===\n";
// Drop and recreate with correct schema
run($link, "DROP TABLE IF EXISTS message");
run($link, "CREATE TABLE message (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT,
    name      VARCHAR(150),
    msg_to    INT,
    subject   VARCHAR(255),
    message   TEXT,
    sent_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
    status    TINYINT DEFAULT 0
) ENGINE=InnoDB");

echo "\n=== Fix remaining missing columns ===\n";

// loan_info — check what the app actually queries
addCol($link, 'loan_info', 'disbursement_status', "VARCHAR(30) DEFAULT ''");
addCol($link, 'loan_info', 'gl_code',             "VARCHAR(30) DEFAULT '13006'");
addCol($link, 'loan_info', 'interest_value',      "DECIMAL(15,2) DEFAULT 0.00");

// payments — check what columns are used
addCol($link, 'payments', 'status', "VARCHAR(10) DEFAULT ''");

// borrowers_salaries — check it exists with right columns
$r = mysqli_query($link, "SHOW TABLES LIKE 'borrowers_salaries'");
if (mysqli_num_rows($r) === 0) {
    run($link, "CREATE TABLE borrowers_salaries (
        id INT AUTO_INCREMENT PRIMARY KEY, borrower INT,
        basic_pay DECIMAL(15,2) DEFAULT 0.00,
        additional_fixed_allowance DECIMAL(15,2) DEFAULT 0.00,
        gross_pay DECIMAL(15,2) DEFAULT 0.00,
        statutory_deductions DECIMAL(15,2) DEFAULT 0.00,
        net_pay DECIMAL(15,2) DEFAULT 0.00,
        loan_instalments DECIMAL(15,2) DEFAULT 0.00,
        other_bank_loans DECIMAL(15,2) DEFAULT 0.00,
        monthly_living_expenses DECIMAL(15,2) DEFAULT 0.00,
        max_available DECIMAL(15,2) DEFAULT 0.00) ENGINE=InnoDB");
}

// Scan error log for any remaining issues
echo "\n=== Scanning error log ===\n";
$log = @file_get_contents('C:/xampp/apache/logs/error.log');
preg_match_all("/Table '.*?\.(.*?)' doesn't exist/", $log, $m1);
preg_match_all("/Unknown column '(.*?)' in/", $log, $m2);

$tables = array_unique($m1[1]);
$cols   = array_unique($m2[1]);

$stillMissing = [];
foreach ($tables as $t) {
    $r = mysqli_query($link, "SHOW TABLES LIKE '$t'");
    if (mysqli_num_rows($r) === 0) $stillMissing[] = "TABLE: $t";
}

if (count($stillMissing) === 0) echo "All tables now exist ✅\n";
else foreach ($stillMissing as $s) echo "STILL MISSING: $s\n";

echo "\nColumns referenced in errors (verify manually if needed):\n";
foreach ($cols as $c) echo "  - $c\n";

echo "\nDone.\n";
