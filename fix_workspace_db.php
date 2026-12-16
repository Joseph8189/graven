<?php
/**
 * Adds all missing columns/tables to xygbfpsg_loans
 * (the database used by the grazuri.uzuriapps.xyz workspace app).
 * Safe to run multiple times.
 */
$link = mysqli_connect('127.0.0.1', 'root', '', 'xygbfpsg_loans');
if (!$link) die("Cannot connect to xygbfpsg_loans: " . mysqli_connect_error() . "\n");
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
    if ((int)mysqli_fetch_assoc($r)['c'] === 0) {
        run($link, "ALTER TABLE `$table` ADD COLUMN `$col` $def", "ADD $table.$col");
    } else {
        echo "SKIP: $table.$col already exists\n";
    }
}

function makeTable($link, $name, $ddl) {
    $r = mysqli_query($link, "SHOW TABLES LIKE '$name'");
    if (mysqli_num_rows($r) === 0) {
        run($link, $ddl, "CREATE TABLE $name");
    } else {
        echo "SKIP: table $name already exists\n";
    }
}

echo "=== 1. loan_info missing columns ===\n";
addCol($link, 'loan_info', 'upstatus',          "VARCHAR(30) DEFAULT ''");
addCol($link, 'loan_info', 'fees',              "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'loan_info', 'penalty',           "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'loan_info', 'product',           "INT DEFAULT 1");
addCol($link, 'loan_info', 'branch',            "INT DEFAULT 1");
addCol($link, 'loan_info', 'disbursement_date', "DATE");
addCol($link, 'loan_info', 'maturity_date',     "DATE");
addCol($link, 'loan_info', 'loan_officer',      "INT");
addCol($link, 'loan_info', 'repayment_cycle',   "VARCHAR(30) DEFAULT 'Monthly'");
addCol($link, 'loan_info', 'num_repayments',    "INT DEFAULT 12");
addCol($link, 'loan_info', 'interest_method',   "VARCHAR(30) DEFAULT 'Flat'");

echo "\n=== 2. systemset missing columns ===\n";
addCol($link, 'systemset', 'title',       "VARCHAR(150) DEFAULT 'Grazuri LMS'");
addCol($link, 'systemset', 'sysid',       "INT DEFAULT 1");
addCol($link, 'systemset', 'email',       "VARCHAR(150)");
addCol($link, 'systemset', 'phone',       "VARCHAR(30)");
addCol($link, 'systemset', 'logo',        "VARCHAR(255)");
addCol($link, 'systemset', 'favicon',     "VARCHAR(255)");
addCol($link, 'systemset', 'date_format', "VARCHAR(30) DEFAULT 'd/m/Y'");
addCol($link, 'systemset', 'timezone',    "VARCHAR(50) DEFAULT 'Africa/Nairobi'");

// Seed systemset if empty
$r = mysqli_query($link, "SELECT COUNT(*) AS c FROM systemset");
if ((int)mysqli_fetch_assoc($r)['c'] === 0) {
    run($link, "INSERT INTO systemset (id,name,title,sysid,currency,address,image,scoring)
        VALUES (1,'Haven Grazuri','Grazuri LMS',1,'KES ','Nairobi, Kenya','../assets/sysimages/limelogo.PNG',0)");
} else {
    run($link, "UPDATE systemset SET title='Grazuri LMS', sysid=1 WHERE id=1");
}

echo "\n=== 3. user table ===\n";
addCol($link, 'user', 'userid', "INT");
run($link, "UPDATE user SET userid=id WHERE userid IS NULL OR userid=0");
// Seed admin user if none
$r = mysqli_query($link, "SELECT COUNT(*) AS c FROM user");
if ((int)mysqli_fetch_assoc($r)['c'] === 0) {
    run($link, "INSERT INTO user (id,name,email,password,branch,role,userid)
        VALUES (1,'Admin User','admin@grazuri.local','YWRtaW4=','1','admin',1)");
} else {
    run($link, "UPDATE user SET password='YWRtaW4=', userid=id WHERE id=1");
}

echo "\n=== 4. borrowers missing columns ===\n";
addCol($link, 'borrowers', 'gender',        "VARCHAR(10) DEFAULT ''");
addCol($link, 'borrowers', 'id_number',     "VARCHAR(50) DEFAULT ''");
addCol($link, 'borrowers', 'passport',      "VARCHAR(50) DEFAULT ''");
addCol($link, 'borrowers', 'date_of_birth', "DATE");
addCol($link, 'borrowers', 'employer',      "VARCHAR(150) DEFAULT ''");
addCol($link, 'borrowers', 'member',        "TINYINT DEFAULT 0");
addCol($link, 'borrowers', 'postal',        "VARCHAR(50) DEFAULT ''");
addCol($link, 'borrowers', 'middlename',    "VARCHAR(100) DEFAULT ''");
addCol($link, 'borrowers', 'comment',       "TEXT");

echo "\n=== 5. Missing tables ===\n";
makeTable($link, 'transaction', "CREATE TABLE `transaction` (
    id INT AUTO_INCREMENT PRIMARY KEY, txid VARCHAR(50), t_type VARCHAR(50),
    acctno VARCHAR(50), fn VARCHAR(100), ln VARCHAR(100), email VARCHAR(150),
    phone VARCHAR(30), amount DECIMAL(15,2) DEFAULT 0.00,
    date_time DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");

makeTable($link, 'reversed_payments', "CREATE TABLE reversed_payments (
    id INT AUTO_INCREMENT PRIMARY KEY, payment_id INT, reversed_by INT,
    reversed_on DATETIME DEFAULT CURRENT_TIMESTAMP, reason TEXT) ENGINE=InnoDB");

makeTable($link, 'branches', "CREATE TABLE branches (
    id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150),
    code VARCHAR(30), status VARCHAR(20) DEFAULT 'Active') ENGINE=InnoDB");
run($link, "INSERT IGNORE INTO branches (id,name,code,status) VALUES (1,'Head Office','HQ','Active')");

makeTable($link, 'products', "CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY, product_name VARCHAR(150),
    min_amount DECIMAL(15,2) DEFAULT 0.00, max_amount DECIMAL(15,2) DEFAULT 0.00,
    interest_rate DECIMAL(8,4) DEFAULT 0.00, interest_type VARCHAR(30) DEFAULT 'Flat',
    repayment_cycle VARCHAR(30) DEFAULT 'Monthly', max_term INT DEFAULT 12,
    status VARCHAR(20) DEFAULT 'Active') ENGINE=InnoDB");
run($link, "INSERT IGNORE INTO products (id,product_name,min_amount,max_amount,interest_rate,max_term,status)
    VALUES (1,'Standard Loan',1000.00,500000.00,10.00,24,'Active')");

makeTable($link, 'loan_settings', "CREATE TABLE loan_settings (
    id INT AUTO_INCREMENT PRIMARY KEY, setting_name VARCHAR(100),
    setting_value VARCHAR(255)) ENGINE=InnoDB");
run($link, "INSERT IGNORE INTO loan_settings (id,setting_name,setting_value)
    VALUES (1,'max_loans_per_borrower','1')");

makeTable($link, 'loan_feespayments', "CREATE TABLE loan_feespayments (
    id INT AUTO_INCREMENT PRIMARY KEY, loan_fees_id INT, loan_id INT,
    loanaccount VARCHAR(50), trxno VARCHAR(50), paymentref VARCHAR(100),
    amount DECIMAL(15,2) DEFAULT 0.00, date_added DATETIME DEFAULT CURRENT_TIMESTAMP,
    added_by INT, gl_code VARCHAR(30)) ENGINE=InnoDB");

makeTable($link, 'emp_permission', "CREATE TABLE emp_permission (
    id INT AUTO_INCREMENT PRIMARY KEY, user_id INT,
    permission VARCHAR(100), val TINYINT DEFAULT 1) ENGINE=InnoDB");
run($link, "INSERT IGNORE INTO emp_permission (user_id,permission,val) VALUES (1,'all',1)");

makeTable($link, 'emp_role', "CREATE TABLE emp_role (
    id INT AUTO_INCREMENT PRIMARY KEY, user_id INT,
    role_name VARCHAR(100)) ENGINE=InnoDB");
run($link, "INSERT IGNORE INTO emp_role (user_id,role_name) VALUES (1,'Admin')");

echo "\n=== 6. Seed test borrowers (JOHN TEST + JANE CLEAN) ===\n";
addCol($link, 'borrowers', 'gender',    "VARCHAR(10) DEFAULT ''");
// Insert test borrowers
run($link, "INSERT IGNORE INTO borrowers (id,fname,lname,email,phone,addrs1,city,state,country,account,balance,status,gender)
    VALUES (999,'JOHN','TEST','john.test@example.com','0712345678','123 Test Street','Nairobi','Nairobi','KE','013TEST999',0.00,'Active','M')");
run($link, "INSERT IGNORE INTO borrowers (id,fname,lname,email,phone,addrs1,city,state,country,account,balance,status,gender)
    VALUES (998,'JANE','CLEAN','jane.clean@example.com','0798765432','456 Clean Avenue','Nairobi','Nairobi','KE','013CLEAN998',0.00,'Active','F')");

// Seed test loans
run($link, "INSERT IGNORE INTO loan_info (id,borrower,baccount,amount,balance,status,gl_code)
    VALUES (9991,999,'LN-TEST-9991',50000.00,40000.00,'','13006')");
run($link, "INSERT IGNORE INTO payments (tid,account,balance,customer,loan,pay_date,amount_to_pay,remarks,payment_method,reference,tx_id,gl_code)
    VALUES ('TEST-TID','LN-TEST-9991',40000.00,999,50000.00,NOW(),10000.00,'Test partial payment','01','TEST-REF-001','TXTEST001','13006')");
run($link, "INSERT IGNORE INTO loan_info (id,borrower,baccount,amount,balance,status,gl_code)
    VALUES (9992,999,'LN-TEST-9992',30000.00,30000.00,'','13006')");

// Seed GL codes and bank accounts if missing
$r = mysqli_query($link, "SELECT COUNT(*) AS c FROM gl_codes");
if ((int)mysqli_fetch_assoc($r)['c'] === 0) {
    run($link, "INSERT IGNORE INTO gl_codes (id,code,name,balance) VALUES (1,'13006','Loan Receivables',500000.00),(2,'40001','Interest Income',0.00),(3,'40002','Fees Income',0.00)");
}
$r = mysqli_query($link, "SELECT COUNT(*) AS c FROM bank_accounts");
if ((int)mysqli_fetch_assoc($r)['c'] === 0) {
    run($link, "INSERT IGNORE INTO bank_accounts (id,accountNumber,accountName,balance,gl_code) VALUES (1,'1122','Cash / M-Pesa Collection',500000.00,'13006')");
}

echo "\n=== Done ===\n";
echo "Login at: http://localhost/grazuri.uzuriapps.xyz/\n";
echo "Email:    admin@grazuri.local\n";
echo "Password: admin\n";
echo "\nTest borrowers:\n";
echo "  JOHN TEST  - phone 0712345678 (has 2 open loans)\n";
echo "  JANE CLEAN - phone 0798765432 (no loans)\n";


// ── PART 2: Fix remaining missing tables and columns ─────────────────────────
// Run this section by appending to the existing fix script
$link2 = mysqli_connect('127.0.0.1', 'root', '', 'xygbfpsg_loans');
mysqli_report(MYSQLI_REPORT_OFF);

function run2($link, $sql, $label = '') {
    $r = mysqli_query($link, $sql);
    $lbl = $label ?: substr(trim($sql), 0, 70);
    if ($r) echo "OK  : $lbl\n";
    else    echo "ERR : $lbl -> " . mysqli_error($link) . "\n";
}
function addCol2($link, $table, $col, $def) {
    $r = mysqli_query($link, "SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$table' AND COLUMN_NAME='$col'");
    if ((int)mysqli_fetch_assoc($r)['c'] === 0) run2($link, "ALTER TABLE `$table` ADD COLUMN `$col` $def", "ADD $table.$col");
    else echo "SKIP: $table.$col\n";
}
function makeTable2($link, $name, $ddl) {
    $r = mysqli_query($link, "SHOW TABLES LIKE '$name'");
    if (mysqli_num_rows($r) === 0) run2($link, $ddl, "CREATE $name");
    else echo "SKIP: table $name\n";
}

echo "\n=== PART 2: Missing tables ===\n";

makeTable2($link2, 'message', "CREATE TABLE message (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    sender     INT,
    receiver   INT,
    subject    VARCHAR(255),
    body       TEXT,
    is_read    TINYINT DEFAULT 0,
    sent_at    DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

makeTable2($link2, 'bank_accounts', "CREATE TABLE bank_accounts (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    accountNumber VARCHAR(50),
    accountName   VARCHAR(150),
    balance       DECIMAL(15,2) DEFAULT 0.00,
    gl_code       VARCHAR(30),
    accountType   VARCHAR(30) DEFAULT 'Cash'
) ENGINE=InnoDB");
run2($link2, "INSERT IGNORE INTO bank_accounts (id,accountNumber,accountName,balance,gl_code,accountType)
    VALUES (1,'1122','Cash / M-Pesa Collection',500000.00,'13006','Cash')");

makeTable2($link2, 'borrowers_salaries', "CREATE TABLE borrowers_salaries (
    id                         INT AUTO_INCREMENT PRIMARY KEY,
    borrower                   INT,
    basic_pay                  DECIMAL(15,2) DEFAULT 0.00,
    additional_fixed_allowance DECIMAL(15,2) DEFAULT 0.00,
    gross_pay                  DECIMAL(15,2) DEFAULT 0.00,
    statutory_deductions       DECIMAL(15,2) DEFAULT 0.00,
    net_pay                    DECIMAL(15,2) DEFAULT 0.00,
    loan_instalments           DECIMAL(15,2) DEFAULT 0.00,
    other_bank_loans           DECIMAL(15,2) DEFAULT 0.00,
    monthly_living_expenses    DECIMAL(15,2) DEFAULT 0.00,
    max_available              DECIMAL(15,2) DEFAULT 0.00
) ENGINE=InnoDB");

makeTable2($link2, 'employer_details', "CREATE TABLE employer_details (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    borrower    INT,
    employer    VARCHAR(150),
    address     VARCHAR(255),
    telephone   VARCHAR(30),
    email       VARCHAR(150),
    name        VARCHAR(150),
    portfolio   VARCHAR(100)
) ENGINE=InnoDB");

makeTable2($link2, 'loan_disbursements', "CREATE TABLE loan_disbursements (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    loan_id             INT,
    disbursement_date   DATE,
    amount              DECIMAL(15,2) DEFAULT 0.00,
    disbursement_status VARCHAR(30) DEFAULT 'Pending',
    reference           VARCHAR(100),
    disbursed_by        INT,
    created_at          DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

makeTable2($link2, 'penalty_log', "CREATE TABLE penalty_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    loan_id     INT,
    penalty_amt DECIMAL(15,2) DEFAULT 0.00,
    added_on    DATETIME DEFAULT CURRENT_TIMESTAMP,
    added_by    INT,
    notes       TEXT
) ENGINE=InnoDB");

echo "\n=== PART 2: Missing columns ===\n";

// bank_accounts
addCol2($link2, 'bank_accounts', 'accountType', "VARCHAR(30) DEFAULT 'Cash'");
addCol2($link2, 'bank_accounts', 'gl_name',     "VARCHAR(150)");

// loan_info
addCol2($link2, 'loan_info', 'disbursement_status',   "VARCHAR(30) DEFAULT ''");
addCol2($link2, 'loan_info', 'gl_code',               "VARCHAR(30) DEFAULT '13006'");
addCol2($link2, 'loan_info', 'interest',              "DECIMAL(15,2) DEFAULT 0.00");
addCol2($link2, 'loan_info', 'interest_value',        "DECIMAL(15,2) DEFAULT 0.00");
addCol2($link2, 'loan_info', 'instalment_no',         "INT DEFAULT 12");
addCol2($link2, 'loan_info', 'overdue_days',          "INT DEFAULT 0");
addCol2($link2, 'loan_info', 'overdue_interest_rate', "DECIMAL(8,4) DEFAULT 0.00");
addCol2($link2, 'loan_info', 'principal_payment',     "DECIMAL(15,2) DEFAULT 0.00");
addCol2($link2, 'loan_info', 'loan',                  "DECIMAL(15,2) DEFAULT 0.00");

// pay_schedule
addCol2($link2, 'pay_schedule', 'open_indicator',  "VARCHAR(5) DEFAULT 'O'");
addCol2($link2, 'pay_schedule', 'principal_due',   "DECIMAL(15,2) DEFAULT 0.00");
addCol2($link2, 'pay_schedule', 'interest',        "DECIMAL(15,2) DEFAULT 0.00");
addCol2($link2, 'pay_schedule', 'fees',            "DECIMAL(15,2) DEFAULT 0.00");
addCol2($link2, 'pay_schedule', 'penalty',         "DECIMAL(15,2) DEFAULT 0.00");
addCol2($link2, 'pay_schedule', 'balance',         "DECIMAL(15,2) DEFAULT 0.00");
addCol2($link2, 'pay_schedule', 'total_due',       "DECIMAL(15,2) DEFAULT 0.00");
addCol2($link2, 'pay_schedule', 'payment',         "DECIMAL(15,2) DEFAULT 0.00");
addCol2($link2, 'pay_schedule', 'principal_payment',"DECIMAL(15,2) DEFAULT 0.00");
addCol2($link2, 'pay_schedule', 'interest_payment',"DECIMAL(15,2) DEFAULT 0.00");
addCol2($link2, 'pay_schedule', 'fees_payment',    "DECIMAL(15,2) DEFAULT 0.00");
addCol2($link2, 'pay_schedule', 'penalty_payment', "DECIMAL(15,2) DEFAULT 0.00");
addCol2($link2, 'pay_schedule', 'payment_tx_id',   "VARCHAR(30)");
addCol2($link2, 'pay_schedule', 'get_id',          "INT");
addCol2($link2, 'pay_schedule', 'due_date',        "DATE");

// borrowers
addCol2($link2, 'borrowers', 'member',   "TINYINT DEFAULT 0");
addCol2($link2, 'borrowers', 'status',   "VARCHAR(30) DEFAULT 'Active'");

// systemset
addCol2($link2, 'systemset', 'address',  "TEXT");

// employer_details
addCol2($link2, 'employer_details', 'address',   "VARCHAR(255)");
addCol2($link2, 'employer_details', 'telephone', "VARCHAR(30)");
addCol2($link2, 'employer_details', 'name',      "VARCHAR(150)");
addCol2($link2, 'employer_details', 'portfolio', "VARCHAR(100)");

echo "\n=== PART 2: Done ===\n";
echo "Now test: http://localhost/grazuri.uzuriapps.xyz/\n";
