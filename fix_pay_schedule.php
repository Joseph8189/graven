<?php
/**
 * Fixes pay_schedule table to match what the app actually expects.
 * The app uses 'schedule' (not 'due_date') and also uses tid, pay_type columns.
 */
$link = mysqli_connect('127.0.0.1', 'root', '', 'xygbfpsg_loans');
mysqli_report(MYSQLI_REPORT_OFF);

function run($link, $sql, $lbl='') {
    $r = mysqli_query($link, $sql);
    $l = $lbl ?: substr(trim($sql),0,70);
    echo ($r ? "OK  " : "ERR ") . ": $l" . ($r ? "" : " -> ".mysqli_error($link)) . "\n";
    return $r;
}
function addCol($link, $table, $col, $def) {
    $r = mysqli_query($link, "SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$table' AND COLUMN_NAME='$col'");
    if ((int)mysqli_fetch_assoc($r)['c'] === 0) run($link, "ALTER TABLE `$table` ADD COLUMN `$col` $def", "ADD $table.$col");
    else echo "SKIP: $table.$col\n";
}
function hasCol($link, $table, $col) {
    $r = mysqli_query($link, "SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$table' AND COLUMN_NAME='$col'");
    return (int)mysqli_fetch_assoc($r)['c'] > 0;
}

echo "=== Fix pay_schedule ===\n";

// Rename due_date -> schedule if due_date exists and schedule doesn't
if (hasCol($link, 'pay_schedule', 'due_date') && !hasCol($link, 'pay_schedule', 'schedule')) {
    run($link, "ALTER TABLE pay_schedule CHANGE COLUMN `due_date` `schedule` DATE", "RENAME due_date -> schedule");
} elseif (!hasCol($link, 'pay_schedule', 'schedule')) {
    run($link, "ALTER TABLE pay_schedule ADD COLUMN `schedule` DATE", "ADD pay_schedule.schedule");
} else {
    echo "SKIP: pay_schedule.schedule already exists\n";
}

// Add other columns the app uses in INSERT statements
addCol($link, 'pay_schedule', 'tid',      "VARCHAR(50)");
addCol($link, 'pay_schedule', 'pay_type', "VARCHAR(30) DEFAULT 'Instalment'");

echo "\n=== Fix other missing columns across all tables ===\n";

// loan_info — used in process_loan_info.php inserts
addCol($link, 'loan_info', 'tid',              "VARCHAR(50)");
addCol($link, 'loan_info', 'loan_type',        "VARCHAR(50) DEFAULT 'Term'");
addCol($link, 'loan_info', 'pay_type',         "VARCHAR(30) DEFAULT 'Instalment'");
addCol($link, 'loan_info', 'grace_period',     "INT DEFAULT 0");
addCol($link, 'loan_info', 'processing_fee',   "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'loan_info', 'insurance_fee',    "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'loan_info', 'total_repayable',  "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'loan_info', 'monthly_instalment',"DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'loan_info', 'added_by',         "INT");
addCol($link, 'loan_info', 'approved_by',      "INT");
addCol($link, 'loan_info', 'approved_date',    "DATETIME");
addCol($link, 'loan_info', 'purpose',          "TEXT");
addCol($link, 'loan_info', 'notes',            "TEXT");

// borrowers — used in various places
addCol($link, 'borrowers', 'title',       "VARCHAR(20) DEFAULT ''");
addCol($link, 'borrowers', 'middlename',  "VARCHAR(100) DEFAULT ''");
addCol($link, 'borrowers', 'nationality', "VARCHAR(50) DEFAULT ''");
addCol($link, 'borrowers', 'district',    "VARCHAR(100) DEFAULT ''");
addCol($link, 'borrowers', 'added_by',    "INT");
addCol($link, 'borrowers', 'branch',      "INT DEFAULT 1");

// systemset — used in various places
addCol($link, 'systemset', 'loan_prefix',    "VARCHAR(20) DEFAULT 'LN'");
addCol($link, 'systemset', 'acc_prefix',     "VARCHAR(20) DEFAULT 'ACC'");
addCol($link, 'systemset', 'interest_rate',  "DECIMAL(8,4) DEFAULT 10.00");
addCol($link, 'systemset', 'penalty_rate',   "DECIMAL(8,4) DEFAULT 5.00");
addCol($link, 'systemset', 'late_fee',       "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'systemset', 'country',        "VARCHAR(50) DEFAULT 'Kenya'");
addCol($link, 'systemset', 'tax_id',         "VARCHAR(50) DEFAULT ''");

// user — the sidebar checks permissions
addCol($link, 'user', 'username',   "VARCHAR(100)");
addCol($link, 'user', 'status',     "VARCHAR(20) DEFAULT 'Active'");
addCol($link, 'user', 'last_login', "DATETIME");
run($link, "UPDATE user SET username=email WHERE username IS NULL OR username=''");

echo "\n=== Verify pay_schedule columns ===\n";
$r = mysqli_query($link, "DESCRIBE pay_schedule");
while ($row = mysqli_fetch_assoc($r)) {
    echo "  {$row['Field']} | {$row['Type']}\n";
}

echo "\nDone.\n";
