<?php
/**
 * Part 2: Creates all remaining missing tables and columns
 * in xygbfpsg_loans so the app loads without errors.
 */
$link = mysqli_connect('127.0.0.1', 'root', '', 'xygbfpsg_loans');
if (!$link) die("Cannot connect: " . mysqli_connect_error() . "\n");
mysqli_report(MYSQLI_REPORT_OFF);
echo "Connected to xygbfpsg_loans\n\n";

function run($link, $sql, $label = '') {
    $r = mysqli_query($link, $sql);
    $lbl = $label ?: substr(trim($sql), 0, 70);
    if ($r) echo "OK  : $lbl\n";
    else    echo "ERR : $lbl -> " . mysqli_error($link) . "\n";
    return $r;
}
function addCol($link, $table, $col, $def) {
    $r = mysqli_query($link, "SELECT COUNT(*) AS c FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$table' AND COLUMN_NAME='$col'");
    if ((int)mysqli_fetch_assoc($r)['c'] === 0)
        run($link, "ALTER TABLE `$table` ADD COLUMN `$col` $def", "ADD $table.$col");
    else echo "SKIP: $table.$col\n";
}
function makeTable($link, $name, $ddl) {
    $r = mysqli_query($link, "SHOW TABLES LIKE '$name'");
    if (mysqli_num_rows($r) === 0) run($link, $ddl, "CREATE $name");
    else echo "SKIP: table $name\n";
}

// ── Missing tables ────────────────────────────────────────────────────────────
echo "=== Missing tables ===\n";

makeTable($link, 'message', "CREATE TABLE message (
    id INT AUTO_INCREMENT PRIMARY KEY, sender INT, receiver INT,
    subject VARCHAR(255), body TEXT, is_read TINYINT DEFAULT 0,
    sent_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");

makeTable($link, 'bank_accounts', "CREATE TABLE bank_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY, accountNumber VARCHAR(50),
    accountName VARCHAR(150), balance DECIMAL(15,2) DEFAULT 0.00,
    gl_code VARCHAR(30), accountType VARCHAR(30) DEFAULT 'Cash') ENGINE=InnoDB");
run($link, "INSERT IGNORE INTO bank_accounts (id,accountNumber,accountName,balance,gl_code,accountType)
    VALUES (1,'1122','Cash / M-Pesa Collection',500000.00,'13006','Cash')");

makeTable($link, 'borrowers_salaries', "CREATE TABLE borrowers_salaries (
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

makeTable($link, 'employer_details', "CREATE TABLE employer_details (
    id INT AUTO_INCREMENT PRIMARY KEY, borrower INT,
    employer VARCHAR(150), address VARCHAR(255), telephone VARCHAR(30),
    email VARCHAR(150), name VARCHAR(150), portfolio VARCHAR(100)) ENGINE=InnoDB");

makeTable($link, 'loan_disbursements', "CREATE TABLE loan_disbursements (
    id INT AUTO_INCREMENT PRIMARY KEY, loan_id INT, disbursement_date DATE,
    amount DECIMAL(15,2) DEFAULT 0.00, disbursement_status VARCHAR(30) DEFAULT 'Pending',
    reference VARCHAR(100), disbursed_by INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");

makeTable($link, 'penalty_log', "CREATE TABLE penalty_log (
    id INT AUTO_INCREMENT PRIMARY KEY, loan_id INT,
    penalty_amt DECIMAL(15,2) DEFAULT 0.00,
    added_on DATETIME DEFAULT CURRENT_TIMESTAMP,
    added_by INT, notes TEXT) ENGINE=InnoDB");

makeTable($link, 'next_of_kin_details', "CREATE TABLE next_of_kin_details (
    id INT AUTO_INCREMENT PRIMARY KEY, borrower INT,
    name VARCHAR(150), relationship VARCHAR(50),
    phone VARCHAR(30), address VARCHAR(255)) ENGINE=InnoDB");

makeTable($link, 'collateral', "CREATE TABLE collateral (
    id INT AUTO_INCREMENT PRIMARY KEY, loan_id INT,
    description TEXT, value DECIMAL(15,2) DEFAULT 0.00,
    added_by INT, added_on DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");

makeTable($link, 'loan_guarantors', "CREATE TABLE loan_guarantors (
    id INT AUTO_INCREMENT PRIMARY KEY, loan_id INT, borrower_id INT,
    name VARCHAR(150), phone VARCHAR(30), id_number VARCHAR(50),
    added_on DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");

makeTable($link, 'comments', "CREATE TABLE comments (
    id INT AUTO_INCREMENT PRIMARY KEY, loan_id INT, user_id INT,
    comment TEXT, added_on DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");

makeTable($link, 'attachment', "CREATE TABLE attachment (
    id INT AUTO_INCREMENT PRIMARY KEY, loan_id INT, borrower_id INT,
    filename VARCHAR(255), filepath VARCHAR(255), doc_type VARCHAR(100),
    uploaded_on DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");

makeTable($link, 'sms_messages', "CREATE TABLE sms_messages (
    id INT AUTO_INCREMENT PRIMARY KEY, recipient VARCHAR(30),
    message TEXT, status VARCHAR(20) DEFAULT 'Pending',
    sent_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");

makeTable($link, 'sms', "CREATE TABLE sms (
    id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(100),
    password VARCHAR(100), api VARCHAR(255),
    status VARCHAR(20) DEFAULT 'Activated') ENGINE=InnoDB");

makeTable($link, 'documents_required', "CREATE TABLE documents_required (
    id INT AUTO_INCREMENT PRIMARY KEY, doc_name VARCHAR(150),
    required TINYINT DEFAULT 1) ENGINE=InnoDB");

makeTable($link, 'additional_fees', "CREATE TABLE additional_fees (
    id INT AUTO_INCREMENT PRIMARY KEY, loan_id INT, fee_name VARCHAR(100),
    amount DECIMAL(15,2) DEFAULT 0.00, gl_code VARCHAR(30),
    added_on DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");

// ── Missing columns ───────────────────────────────────────────────────────────
echo "\n=== Missing columns ===\n";

// bank_accounts
addCol($link, 'bank_accounts', 'accountType', "VARCHAR(30) DEFAULT 'Cash'");
addCol($link, 'bank_accounts', 'gl_name',     "VARCHAR(150)");

// loan_info
addCol($link, 'loan_info', 'disbursement_status',   "VARCHAR(30) DEFAULT ''");
addCol($link, 'loan_info', 'gl_code',               "VARCHAR(30) DEFAULT '13006'");
addCol($link, 'loan_info', 'interest',              "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'loan_info', 'interest_value',        "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'loan_info', 'instalment_no',         "INT DEFAULT 12");
addCol($link, 'loan_info', 'overdue_days',          "INT DEFAULT 0");
addCol($link, 'loan_info', 'overdue_interest_rate', "DECIMAL(8,4) DEFAULT 0.00");
addCol($link, 'loan_info', 'principal_payment',     "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'loan_info', 'loan',                  "DECIMAL(15,2) DEFAULT 0.00");

// pay_schedule
addCol($link, 'pay_schedule', 'open_indicator',   "VARCHAR(5) DEFAULT 'O'");
addCol($link, 'pay_schedule', 'principal_due',    "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'interest',         "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'fees',             "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'penalty',          "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'balance',          "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'total_due',        "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'payment',          "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'principal_payment',"DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'interest_payment', "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'fees_payment',     "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'penalty_payment',  "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'payment_tx_id',    "VARCHAR(30)");
addCol($link, 'pay_schedule', 'get_id',           "INT");
addCol($link, 'pay_schedule', 'due_date',         "DATE");

// borrowers
addCol($link, 'borrowers', 'member', "TINYINT DEFAULT 0");

// systemset
addCol($link, 'systemset', 'address', "TEXT");
run($link, "UPDATE systemset SET address='Nairobi, Kenya' WHERE id=1 AND (address IS NULL OR address='')");

// employer_details
addCol($link, 'employer_details', 'address',   "VARCHAR(255)");
addCol($link, 'employer_details', 'telephone', "VARCHAR(30)");
addCol($link, 'employer_details', 'name',      "VARCHAR(150)");
addCol($link, 'employer_details', 'portfolio', "VARCHAR(100)");

// ── Now keep scanning error log and fix anything new ─────────────────────────
echo "\n=== Checking error log for remaining issues ===\n";
$log = file_get_contents('C:/xampp/apache/logs/error.log');
preg_match_all("/Table '.*?\.(.*?)' doesn't exist/", $log, $m1);
$missingTables = array_unique($m1[1]);
preg_match_all("/Unknown column '(.*?)' in/", $log, $m2);
$missingCols = array_unique($m2[1]);

$stillMissing = [];
foreach ($missingTables as $t) {
    $r = mysqli_query($link, "SHOW TABLES LIKE '$t'");
    if (mysqli_num_rows($r) === 0) $stillMissing[] = "TABLE: $t";
}
if (count($stillMissing) === 0) echo "All previously missing tables now exist\n";
else foreach ($stillMissing as $s) echo "STILL MISSING: $s\n";

echo "\nDone. Restart Apache and test.\n";
echo "URL:      http://localhost/grazuri.uzuriapps.xyz/\n";
echo "Email:    admin@grazuri.local  |  Password: admin\n";
