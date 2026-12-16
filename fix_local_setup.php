<?php
/**
 * Fixes all local setup issues so the grazuri app works locally.
 * Safe to run multiple times.
 */
$link = mysqli_connect('127.0.0.1', 'root', '', 'xygbfpsg_phin-uzuri');
if (!$link) die("Cannot connect: " . mysqli_connect_error() . "\n");
mysqli_report(MYSQLI_REPORT_OFF); // don't throw, we handle errors manually

echo "Connected to xygbfpsg_phin-uzuri\n\n";

// ── Helper: run a query, print result ────────────────────────────────────────
function run($link, $sql, $label = '') {
    $r = mysqli_query($link, $sql);
    $lbl = $label ?: substr(trim($sql), 0, 70);
    if ($r) echo "OK  : $lbl\n";
    else    echo "ERR : $lbl\n     -> " . mysqli_error($link) . "\n";
    return $r;
}

// ── Helper: add column only if it doesn't exist ───────────────────────────────
function addCol($link, $table, $col, $def) {
    $r = mysqli_query($link, "SELECT COUNT(*) AS c FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$table' AND COLUMN_NAME = '$col'");
    $row = mysqli_fetch_assoc($r);
    if ((int)$row['c'] === 0) {
        run($link, "ALTER TABLE `$table` ADD COLUMN `$col` $def", "ADD $table.$col");
    } else {
        echo "SKIP: $table.$col already exists\n";
    }
}

// ── Helper: create table only if it doesn't exist ────────────────────────────
function makeTable($link, $name, $ddl) {
    $r = mysqli_query($link, "SHOW TABLES LIKE '$name'");
    if (mysqli_num_rows($r) === 0) {
        run($link, $ddl, "CREATE TABLE $name");
    } else {
        echo "SKIP: table $name already exists\n";
    }
}

echo "=== 1. Fix systemset columns ===\n";
addCol($link, 'systemset', 'title',       "VARCHAR(150) DEFAULT 'Grazuri LMS'");
addCol($link, 'systemset', 'sysid',       "INT DEFAULT 1");
addCol($link, 'systemset', 'email',       "VARCHAR(150)");
addCol($link, 'systemset', 'phone',       "VARCHAR(30)");
addCol($link, 'systemset', 'logo',        "VARCHAR(255)");
addCol($link, 'systemset', 'favicon',     "VARCHAR(255)");
addCol($link, 'systemset', 'date_format', "VARCHAR(30) DEFAULT 'd/m/Y'");
addCol($link, 'systemset', 'timezone',    "VARCHAR(50) DEFAULT 'Africa/Nairobi'");
run($link, "UPDATE systemset SET title='Grazuri LMS', sysid=1 WHERE id=1");

echo "\n=== 2. Fix user table ===\n";
addCol($link, 'user', 'userid', "INT");
run($link, "UPDATE user SET userid=id WHERE userid IS NULL OR userid=0");
// Password: base64 of 'admin' = YWRtaW4=
run($link, "UPDATE user SET password='YWRtaW4=' WHERE id=1");
echo "Login: admin@grazuri.local / admin\n";

echo "\n=== 3. Create missing tables ===\n";

makeTable($link, 'transaction', "CREATE TABLE `transaction` (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    txid      VARCHAR(50),
    t_type    VARCHAR(50),
    acctno    VARCHAR(50),
    fn        VARCHAR(100),
    ln        VARCHAR(100),
    email     VARCHAR(150),
    phone     VARCHAR(30),
    amount    DECIMAL(15,2) DEFAULT 0.00,
    date_time DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

makeTable($link, 'reversed_payments', "CREATE TABLE reversed_payments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    payment_id  INT,
    reversed_by INT,
    reversed_on DATETIME DEFAULT CURRENT_TIMESTAMP,
    reason      TEXT
) ENGINE=InnoDB");

makeTable($link, 'branches', "CREATE TABLE branches (
    id     INT AUTO_INCREMENT PRIMARY KEY,
    name   VARCHAR(150),
    code   VARCHAR(30),
    status VARCHAR(20) DEFAULT 'Active'
) ENGINE=InnoDB");
run($link, "INSERT IGNORE INTO branches (id, name, code, status) VALUES (1,'Head Office','HQ','Active')");

makeTable($link, 'products', "CREATE TABLE products (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    product_name    VARCHAR(150),
    min_amount      DECIMAL(15,2) DEFAULT 0.00,
    max_amount      DECIMAL(15,2) DEFAULT 0.00,
    interest_rate   DECIMAL(8,4)  DEFAULT 0.00,
    interest_type   VARCHAR(30)   DEFAULT 'Flat',
    repayment_cycle VARCHAR(30)   DEFAULT 'Monthly',
    max_term        INT           DEFAULT 12,
    status          VARCHAR(20)   DEFAULT 'Active'
) ENGINE=InnoDB");
run($link, "INSERT IGNORE INTO products (id,product_name,min_amount,max_amount,interest_rate,max_term,status)
    VALUES (1,'Standard Loan',1000.00,500000.00,10.00,24,'Active')");

makeTable($link, 'loan_settings', "CREATE TABLE loan_settings (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    setting_name  VARCHAR(100),
    setting_value VARCHAR(255)
) ENGINE=InnoDB");
run($link, "INSERT IGNORE INTO loan_settings (id,setting_name,setting_value)
    VALUES (1,'max_loans_per_borrower','1')");

makeTable($link, 'loan_feespayments', "CREATE TABLE loan_feespayments (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    loan_fees_id INT,
    loan_id      INT,
    loanaccount  VARCHAR(50),
    trxno        VARCHAR(50),
    paymentref   VARCHAR(100),
    amount       DECIMAL(15,2) DEFAULT 0.00,
    date_added   DATETIME DEFAULT CURRENT_TIMESTAMP,
    added_by     INT,
    gl_code      VARCHAR(30)
) ENGINE=InnoDB");

makeTable($link, 'emp_permission', "CREATE TABLE emp_permission (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT,
    permission VARCHAR(100),
    val        TINYINT DEFAULT 1
) ENGINE=InnoDB");
run($link, "INSERT IGNORE INTO emp_permission (user_id,permission,val) VALUES (1,'all',1)");

makeTable($link, 'emp_role', "CREATE TABLE emp_role (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    user_id   INT,
    role_name VARCHAR(100)
) ENGINE=InnoDB");
run($link, "INSERT IGNORE INTO emp_role (user_id,role_name) VALUES (1,'Admin')");

// loan_info may be missing some columns the app expects
echo "\n=== 4. Fix loan_info columns ===\n";
addCol($link, 'loan_info', 'upstatus',           "VARCHAR(30) DEFAULT ''");
addCol($link, 'loan_info', 'fees',               "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'loan_info', 'penalty',            "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'loan_info', 'product',            "INT DEFAULT 1");
addCol($link, 'loan_info', 'branch',             "INT DEFAULT 1");
addCol($link, 'loan_info', 'disbursement_date',  "DATE");
addCol($link, 'loan_info', 'maturity_date',      "DATE");
addCol($link, 'loan_info', 'loan_officer',       "INT");
addCol($link, 'loan_info', 'repayment_cycle',    "VARCHAR(30) DEFAULT 'Monthly'");
addCol($link, 'loan_info', 'num_repayments',     "INT DEFAULT 12");
addCol($link, 'loan_info', 'interest_method',    "VARCHAR(30) DEFAULT 'Flat'");

// borrowers may be missing columns
echo "\n=== 5. Fix borrowers columns ===\n";
addCol($link, 'borrowers', 'gender',        "VARCHAR(10) DEFAULT ''");
addCol($link, 'borrowers', 'id_number',     "VARCHAR(50) DEFAULT ''");
addCol($link, 'borrowers', 'passport',      "VARCHAR(50) DEFAULT ''");
addCol($link, 'borrowers', 'date_of_birth', "DATE");
addCol($link, 'borrowers', 'employer',      "VARCHAR(150) DEFAULT ''");
addCol($link, 'borrowers', 'member',        "TINYINT DEFAULT 0");
addCol($link, 'borrowers', 'postal',        "VARCHAR(50) DEFAULT ''");
addCol($link, 'borrowers', 'middlename',    "VARCHAR(100) DEFAULT ''");
addCol($link, 'borrowers', 'comment',       "TEXT");

echo "\n=== 6. Verify login will work ===\n";
$r = mysqli_query($link, "SELECT id, userid, name, email, password, branch FROM user WHERE id=1");
$u = mysqli_fetch_assoc($r);
echo "User: " . json_encode($u) . "\n";
echo "Password check (should be YWRtaW4=): " . $u['password'] . "\n";
echo "base64_decode of stored password: " . base64_decode($u['password']) . "\n";

echo "\n=== 7. Verify systemset ===\n";
$r = mysqli_query($link, "SELECT id, name, title, sysid, currency FROM systemset WHERE id=1");
echo json_encode(mysqli_fetch_assoc($r)) . "\n";

echo "\n=== Done ===\n";
echo "URL:      http://localhost/grazuri.uzuriapps.xyz/\n";
echo "Email:    admin@grazuri.local\n";
echo "Password: admin\n";
echo "\nAfter login, go to: New Loan Application\n";
echo "Search for JOHN TEST (phone: 0712345678)\n";
