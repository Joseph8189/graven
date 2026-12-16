<?php
/**
 * deploy_db.php - Grazuri LMS Database Deployment Script
 *
 * Applies ALL schema changes and seed data from this dev session.
 * SAFE TO RUN MULTIPLE TIMES - checks before altering.
 *
 * CLI:     php deploy_db.php [--pass=secret] [--user=root] [--db=name]
 * Browser: deploy_db.php?pass=secret
 *
 * DELETE THIS FILE FROM THE SERVER AFTER RUNNING.
 */

$isCLI = (php_sapi_name() === 'cli');

// Read credentials from app's connect.php
$db_host = '127.0.0.1';
$db_user = 'root';
$db_pass = '';
$db_name = 'xygbfpsg_loans';

$connectFile = __DIR__ . '/config/connect.php';
if (file_exists($connectFile)) {
    $src = file_get_contents($connectFile);
    // Find ALL mysqli_connect calls — pick the one with a non-empty password
    // (production creds), falling back to the first one found (local dev)
    preg_match_all(
        "/mysqli_connect\s*\(\s*'([^']*)'\s*,\s*'([^']*)'\s*,\s*'([^']*)'\s*,\s*'([^']*)'/",
        $src, $all
    );
    if (!empty($all[1])) {
        // Default to first match
        $db_host = $all[1][0]; $db_user = $all[2][0];
        $db_pass = $all[3][0]; $db_name = $all[4][0];
        // Prefer a match with a non-empty password (production)
        foreach ($all[3] as $i => $pass) {
            if ($pass !== '') {
                $db_host = $all[1][$i]; $db_user = $all[2][$i];
                $db_pass = $all[3][$i]; $db_name = $all[4][$i];
                break;
            }
        }
    }
}

// CLI overrides: --pass=x --user=x --db=x --host=x
if ($isCLI && isset($argv)) {
    foreach ($argv as $arg) {
        if (preg_match('/^--host=(.+)$/', $arg, $m)) $db_host = $m[1];
        if (preg_match('/^--user=(.+)$/', $arg, $m)) $db_user = $m[1];
        if (preg_match('/^--pass=(.*)$/', $arg, $m)) $db_pass = $m[1];
        if (preg_match('/^--db=(.+)$/',   $arg, $m)) $db_name = $m[1];
    }
}

// Browser overrides: ?pass=x&user=x
if (!$isCLI) {
    if (isset($_GET['pass'])) $db_pass = $_GET['pass'];
    if (isset($_GET['user'])) $db_user = $_GET['user'];
    if (isset($_GET['db']))   $db_name = $_GET['db'];
    if (isset($_GET['host'])) $db_host = $_GET['host'];
}

$link = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
if (!$link) {
    $hint = $isCLI ? "Try: php deploy_db.php --pass=yourpassword"
                   : "Try: deploy_db.php?pass=yourpassword";
    die("FATAL: Cannot connect to $db_name on $db_host as $db_user\n"
      . "Error: " . mysqli_connect_error() . "\nHint: $hint\n");
}
mysqli_report(MYSQLI_REPORT_OFF);
mysqli_query($link, "SET NAMES utf8mb4");

// Output helpers
$counts = ['ok' => 0, 'skip' => 0, 'err' => 0];
if (!$isCLI) echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Grazuri Deploy</title>"
    . "<style>body{font-family:monospace;background:#1a1a1a;color:#ccc;padding:20px}"
    . ".ok{color:#2ecc71}.skip{color:#95a5a6}.err{color:#e74c3c;font-weight:bold}"
    . ".hdr{color:#f39c12;font-size:1.1em;margin-top:1em}.done{color:#3498db;font-size:1.2em}"
    . "</style></head><body><pre>\n";

function out($type, $msg) {
    global $isCLI, $counts;
    $counts[$type]++;
    $p = ['ok'=>'OK   ','skip'=>'SKIP ','err'=>'ERR  '][$type];
    if ($isCLI) echo "$p $msg\n";
    else        echo "<span class='$type'>$p $msg</span>\n";
}
function hdr($msg) {
    global $isCLI;
    if ($isCLI) echo "\n=== $msg ===\n";
    else        echo "\n<span class='hdr'>=== $msg ===</span>\n";
}
function colExists($link, $table, $col) {
    $r = mysqli_query($link, "SELECT COUNT(*) AS c FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$table' AND COLUMN_NAME='$col'");
    return (int)mysqli_fetch_assoc($r)['c'] > 0;
}
function tableExists($link, $table) {
    $r = mysqli_query($link, "SHOW TABLES LIKE '$table'");
    return mysqli_num_rows($r) > 0;
}
function addCol($link, $table, $col, $def) {
    if (!tableExists($link, $table)) { out('err', "$table.$col - TABLE MISSING"); return; }
    if (colExists($link, $table, $col)) { out('skip', "$table.$col"); return; }
    $ok = mysqli_query($link, "ALTER TABLE `$table` ADD COLUMN `$col` $def");
    if ($ok) out('ok', "Added $table.$col ($def)");
    else     out('err', "Failed $table.$col - " . mysqli_error($link));
}
function run($link, $sql, $label) {
    $ok = mysqli_query($link, $sql);
    if ($ok) out('ok',  "$label (" . mysqli_affected_rows($link) . " rows)");
    else     out('err', "$label - " . mysqli_error($link));
    return $ok;
}
function makeTable($link, $name, $ddl) {
    if (tableExists($link, $name)) { out('skip', "table $name already exists"); return; }
    run($link, $ddl, "CREATE TABLE $name");
}

// ============================================================
// SECTION 1 - loan_disbursements
// ============================================================
hdr("1. loan_disbursements");
addCol($link, 'loan_disbursements', 'loan',                "INT DEFAULT 0");
addCol($link, 'loan_disbursements', 'transaction',         "TEXT");
addCol($link, 'loan_disbursements', 'disbursement_method', "VARCHAR(50) DEFAULT ''");
addCol($link, 'loan_disbursements', 'pay_id',              "INT DEFAULT 0");

// ============================================================
// SECTION 2 - next_of_kin_details
// ============================================================
hdr("2. next_of_kin_details");
addCol($link, 'next_of_kin_details', 'names',    "VARCHAR(150) DEFAULT ''");
addCol($link, 'next_of_kin_details', 'contact',  "VARCHAR(50)  DEFAULT ''");
addCol($link, 'next_of_kin_details', 'email',    "VARCHAR(150) DEFAULT ''");
addCol($link, 'next_of_kin_details', 'employer', "VARCHAR(150) DEFAULT ''");

// ============================================================
// SECTION 3 - products
// ============================================================
hdr("3. products");
addCol($link, 'products', 'accountType', "VARCHAR(50) DEFAULT ''");
addCol($link, 'products', 'penalty',     "TEXT");

// ============================================================
// SECTION 4 - employer_details
// ============================================================
hdr("4. employer_details");
addCol($link, 'employer_details', 'employee_no',          "VARCHAR(50)  DEFAULT ''");
addCol($link, 'employer_details', 'employer_name',        "VARCHAR(150) DEFAULT ''");
addCol($link, 'employer_details', 'department',           "VARCHAR(100) DEFAULT ''");
addCol($link, 'employer_details', 'employer_code',        "VARCHAR(50)  DEFAULT ''");
addCol($link, 'employer_details', 'designation',          "VARCHAR(100) DEFAULT ''");
addCol($link, 'employer_details', 'engagement_date',      "DATE");
addCol($link, 'employer_details', 'employment_status',    "VARCHAR(50)  DEFAULT ''");
addCol($link, 'employer_details', 'retirement',           "DATE");
addCol($link, 'employer_details', 'employer_contact',     "VARCHAR(150) DEFAULT ''");
addCol($link, 'employer_details', 'employer_designation', "VARCHAR(100) DEFAULT ''");

// ============================================================
// SECTION 5 - pay_schedule
// ============================================================
hdr("5. pay_schedule");
addCol($link, 'pay_schedule', 'tid',               "INT DEFAULT 0");
addCol($link, 'pay_schedule', 'due_date',          "DATE");
addCol($link, 'pay_schedule', 'open_indicator',    "VARCHAR(5)    DEFAULT 'O'");
addCol($link, 'pay_schedule', 'principal_due',     "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'interest',          "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'fees',              "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'penalty',           "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'balance',           "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'total_due',         "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'payment',           "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'principal_payment', "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'interest_payment',  "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'fees_payment',      "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'penalty_payment',   "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'pay_schedule', 'payment_tx_id',     "VARCHAR(30)");

// ============================================================
// SECTION 6 - borrowers
// ============================================================
hdr("6. borrowers");
addCol($link, 'borrowers', 'telephone',     "VARCHAR(30)  DEFAULT ''");
addCol($link, 'borrowers', 'marital',       "VARCHAR(30)  DEFAULT ''");
addCol($link, 'borrowers', 'marriageType',  "VARCHAR(50)  DEFAULT ''");
addCol($link, 'borrowers', 'nationality',   "VARCHAR(50)  DEFAULT ''");
addCol($link, 'borrowers', 'title',         "VARCHAR(20)  DEFAULT ''");
addCol($link, 'borrowers', 'gender',        "VARCHAR(10)  DEFAULT ''");
addCol($link, 'borrowers', 'id_number',     "VARCHAR(50)  DEFAULT ''");
addCol($link, 'borrowers', 'passport',      "VARCHAR(50)  DEFAULT ''");
addCol($link, 'borrowers', 'date_of_birth', "DATE");
addCol($link, 'borrowers', 'employer',      "VARCHAR(150) DEFAULT ''");
addCol($link, 'borrowers', 'member',        "TINYINT DEFAULT 0");
addCol($link, 'borrowers', 'postal',        "VARCHAR(50)  DEFAULT ''");
addCol($link, 'borrowers', 'middlename',    "VARCHAR(100) DEFAULT ''");
addCol($link, 'borrowers', 'comment',       "TEXT");

// ============================================================
// SECTION 7 - loan_info
// ============================================================
hdr("7. loan_info");
addCol($link, 'loan_info', 'upstatus',              "VARCHAR(30)   DEFAULT ''");
addCol($link, 'loan_info', 'date_created',          "DATETIME DEFAULT CURRENT_TIMESTAMP");
addCol($link, 'loan_info', 'fees',                  "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'loan_info', 'penalty',               "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'loan_info', 'product',               "INT DEFAULT 1");
addCol($link, 'loan_info', 'branch',                "INT DEFAULT 1");
addCol($link, 'loan_info', 'disbursement_date',     "DATE");
addCol($link, 'loan_info', 'maturity_date',         "DATE");
addCol($link, 'loan_info', 'loan_officer',          "INT");
addCol($link, 'loan_info', 'repayment_cycle',       "VARCHAR(30)   DEFAULT 'Monthly'");
addCol($link, 'loan_info', 'num_repayments',        "INT DEFAULT 12");
addCol($link, 'loan_info', 'interest_method',       "VARCHAR(30)   DEFAULT 'Flat'");
addCol($link, 'loan_info', 'disbursement_status',   "VARCHAR(30)   DEFAULT ''");
addCol($link, 'loan_info', 'gl_code',               "VARCHAR(30)   DEFAULT '13006'");
addCol($link, 'loan_info', 'interest',              "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'loan_info', 'interest_value',        "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'loan_info', 'instalment_no',         "INT DEFAULT 12");
addCol($link, 'loan_info', 'overdue_days',          "INT DEFAULT 0");
addCol($link, 'loan_info', 'overdue_interest_rate', "DECIMAL(8,4)  DEFAULT 0.00");
addCol($link, 'loan_info', 'principal_payment',     "DECIMAL(15,2) DEFAULT 0.00");
addCol($link, 'loan_info', 'loan',                  "DECIMAL(15,2) DEFAULT 0.00");

// ============================================================
// SECTION 8 - systemset
// ============================================================
hdr("8. systemset");
addCol($link, 'systemset', 'title',       "VARCHAR(150) DEFAULT 'Grazuri LMS'");
addCol($link, 'systemset', 'sysid',       "INT DEFAULT 1");
addCol($link, 'systemset', 'email',       "VARCHAR(150)");
addCol($link, 'systemset', 'phone',       "VARCHAR(30)");
addCol($link, 'systemset', 'logo',        "VARCHAR(255)");
addCol($link, 'systemset', 'favicon',     "VARCHAR(255)");
addCol($link, 'systemset', 'date_format', "VARCHAR(30)  DEFAULT 'd/m/Y'");
addCol($link, 'systemset', 'timezone',    "VARCHAR(50)  DEFAULT 'Africa/Nairobi'");
addCol($link, 'systemset', 'address',     "TEXT");

// ── user ──────────────────────────────────────────────────────────────────────
hdr("9. user + bank_accounts");
addCol($link, 'user', 'userid',        "INT");
addCol($link, 'user', 'status',        "VARCHAR(20) DEFAULT 'Active'");
addCol($link, 'user', 'last_login',    "DATETIME");
addCol($link, 'user', 'gender',        "VARCHAR(10) DEFAULT ''");
addCol($link, 'user', 'id_number',     "VARCHAR(50) DEFAULT ''");
addCol($link, 'user', 'phone',         "VARCHAR(30) DEFAULT ''");
addCol($link, 'user', 'addr1',         "VARCHAR(150) DEFAULT ''");
addCol($link, 'user', 'addr2',         "VARCHAR(150) DEFAULT ''");
addCol($link, 'user', 'district',      "VARCHAR(100) DEFAULT ''");
addCol($link, 'user', 'country',       "VARCHAR(50) DEFAULT ''");
addCol($link, 'user', 'comment',       "TEXT");
addCol($link, 'user', 'image',         "VARCHAR(255) DEFAULT ''");
addCol($link, 'user', 'date_of_birth', "DATE");
addCol($link, 'user', 'passport',      "VARCHAR(50) DEFAULT ''");
addCol($link, 'bank_accounts', 'accountType', "VARCHAR(30)  DEFAULT 'Cash'");
addCol($link, 'bank_accounts', 'gl_name',     "VARCHAR(150)");

// ============================================================
// SECTION 10 - Missing tables
// ============================================================
hdr("10. Missing tables");

makeTable($link, 'message', "CREATE TABLE message (
    id INT AUTO_INCREMENT PRIMARY KEY, sender_id INT, name VARCHAR(150),
    msg_to INT, subject VARCHAR(255), message TEXT,
    sent_at DATETIME DEFAULT CURRENT_TIMESTAMP, status VARCHAR(20) DEFAULT 'unread',
    sender_name VARCHAR(150), date_time DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

makeTable($link, 'reversed_payments', "CREATE TABLE reversed_payments (
    id INT AUTO_INCREMENT PRIMARY KEY, payment_id INT, reversed_by INT,
    reversed_on DATETIME DEFAULT CURRENT_TIMESTAMP, reason TEXT
) ENGINE=InnoDB");

makeTable($link, 'branches', "CREATE TABLE branches (
    id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150), code VARCHAR(30),
    status VARCHAR(20) DEFAULT 'Active', location VARCHAR(255), sub_account VARCHAR(50)
) ENGINE=InnoDB");

makeTable($link, 'loan_feespayments', "CREATE TABLE loan_feespayments (
    id INT AUTO_INCREMENT PRIMARY KEY, loan_fees_id INT, loan_id INT,
    loanaccount VARCHAR(50), trxno VARCHAR(50), paymentref VARCHAR(100),
    amount DECIMAL(15,2) DEFAULT 0.00, date_added DATETIME DEFAULT CURRENT_TIMESTAMP,
    added_by INT, gl_code VARCHAR(30)
) ENGINE=InnoDB");

makeTable($link, 'emp_permission', "CREATE TABLE emp_permission (
    id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, permission VARCHAR(100),
    val TINYINT DEFAULT 1, tid INT, module_name VARCHAR(100),
    pcreate TINYINT DEFAULT 0, pread TINYINT DEFAULT 0,
    pupdate TINYINT DEFAULT 0, pdelete TINYINT DEFAULT 0
) ENGINE=InnoDB");

makeTable($link, 'emp_role', "CREATE TABLE emp_role (
    id INT AUTO_INCREMENT PRIMARY KEY, user_id INT,
    role_name VARCHAR(100), role VARCHAR(100)
) ENGINE=InnoDB");

makeTable($link, 'borrowers_salaries', "CREATE TABLE borrowers_salaries (
    id INT AUTO_INCREMENT PRIMARY KEY, borrower INT,
    basic_pay DECIMAL(15,2) DEFAULT 0.00, additional_fixed_allowance DECIMAL(15,2) DEFAULT 0.00,
    gross_pay DECIMAL(15,2) DEFAULT 0.00, statutory_deductions DECIMAL(15,2) DEFAULT 0.00,
    net_pay DECIMAL(15,2) DEFAULT 0.00, loan_instalments DECIMAL(15,2) DEFAULT 0.00,
    other_bank_loans DECIMAL(15,2) DEFAULT 0.00, monthly_living_expenses DECIMAL(15,2) DEFAULT 0.00,
    max_available DECIMAL(15,2) DEFAULT 0.00
) ENGINE=InnoDB");

makeTable($link, 'penalty_log', "CREATE TABLE penalty_log (
    id INT AUTO_INCREMENT PRIMARY KEY, loan_id INT,
    penalty_amt DECIMAL(15,2) DEFAULT 0.00, added_on DATETIME DEFAULT CURRENT_TIMESTAMP,
    added_by INT, notes TEXT
) ENGINE=InnoDB");

makeTable($link, 'loan_statuses', "CREATE TABLE loan_statuses (
    id INT AUTO_INCREMENT PRIMARY KEY, status VARCHAR(10), tid INT,
    date_updated DATETIME, loan_id INT, notes VARCHAR(255),
    added_by VARCHAR(50), added_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP, loan INT
) ENGINE=InnoDB");

makeTable($link, 'loan_disbursements', "CREATE TABLE loan_disbursements (
    id INT AUTO_INCREMENT PRIMARY KEY, loan_id INT, disbursement_date DATE,
    amount DECIMAL(15,2) DEFAULT 0.00, disbursement_status VARCHAR(30) DEFAULT 'Pending',
    reference VARCHAR(100), disbursed_by INT, created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    loan INT DEFAULT 0, transaction TEXT, disbursement_method VARCHAR(50) DEFAULT '',
    pay_id INT DEFAULT 0
) ENGINE=InnoDB");

// ============================================================
// SECTION 11 - AUTO_INCREMENT fix for loanfees
// ============================================================
hdr("11. AUTO_INCREMENT fixes");
$r = mysqli_query($link, "SHOW COLUMNS FROM loanfees WHERE Field='id'");
$row = $r ? mysqli_fetch_assoc($r) : null;
if ($row && strpos($row['Extra'], 'auto_increment') === false) {
    run($link, "ALTER TABLE loanfees MODIFY id INT NOT NULL AUTO_INCREMENT PRIMARY KEY",
        "loanfees.id AUTO_INCREMENT");
} else {
    out('skip', "loanfees.id already has AUTO_INCREMENT");
}

// ============================================================
// SECTION 12 - Seed data
// ============================================================
hdr("12. Seed data");

// loanfees
$r = mysqli_query($link, "SELECT COUNT(*) AS c FROM loanfees");
if ((int)mysqli_fetch_assoc($r)['c'] === 0) {
    $fees = mysqli_real_escape_string($link, json_encode([
        ["name"=>"Processing Fee","percentage"=>0,"gl_code"=>"40003"]
    ]));
    run($link, "INSERT INTO loanfees (loan_fees, insurance_on_total_loan) VALUES ('$fees', 0)",
        "Seed loanfees");
} else { out('skip', "loanfees already has data"); }

// products - ensure product_id and product_configuration are set
// Use the actual PK - could be 'id' or 'product_id' depending on the server
$defaultCfg = mysqli_real_escape_string($link, json_encode([
    "productName"=>"Standard Loan","productCode"=>"SL001","gl_code"=>"13006",
    "interestGlCode"=>"40001","members"=>"No","accountType"=>"Standard",
    "minLoanPrincipalAmount"=>1000,"maxLoanPrincipalAmount"=>500000,
    "defaultLoanInterest"=>10,"minLoanDuration"=>1,"maxLoanDuration"=>24,
    "defaultLoanDuration"=>12,"loanInterestMethod"=>"Flat",
    "interestPeriod"=>"Monthly","loanDurationPeriod"=>"Months",
    "productPercentageFees"=>[["name"=>"Processing Fee","percentage"=>0,"gl_code"=>"40003"]],
    "fixedFees"=>[]
]));
run($link, "UPDATE products SET product_configuration='$defaultCfg'
    WHERE product_configuration IS NULL OR product_configuration=''",
    "Seed products.product_configuration");

// Sync product_id — only if both columns exist
$hasProdId = colExists($link, 'products', 'product_id');
$hasId     = colExists($link, 'products', 'id');
if ($hasProdId && $hasId) {
    run($link, "UPDATE products SET product_id=id WHERE product_id=0 OR product_id IS NULL",
        "Sync products.product_id from id");
} elseif ($hasProdId) {
    out('skip', "products.product_id sync — no 'id' column, product_id is the PK");
} else {
    out('skip', "products.product_id — column not found");
}

// loan_settings defaults
run($link, "UPDATE loan_settings SET
    interest_rate           = IFNULL(NULLIF(interest_rate,''),   '10'),
    minimum_loan            = IFNULL(NULLIF(minimum_loan,''),    '1000'),
    maximum_loan            = IFNULL(NULLIF(maximum_loan,''),    '500000'),
    default_duration        = IFNULL(NULLIF(default_duration,''),'12'),
    payment_cycle           = IFNULL(NULLIF(payment_cycle,''),   'Monthly'),
    interest_method         = IFNULL(NULLIF(interest_method,''), 'Flat'),
    loan_insurance          = IFNULL(NULLIF(loan_insurance,''),  '0'),
    collateral              = IFNULL(NULLIF(collateral,''),      'chkNo'),
    minimum_loan_collateral = IFNULL(NULLIF(minimum_loan_collateral,''),'0'),
    penalty_fees            = IFNULL(NULLIF(penalty_fees,''),    '0')
    WHERE id=1",
    "Seed loan_settings defaults");


// Check if systemset has any rows at all
$sysCount = (int)mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) AS c FROM systemset"))['c'];
if ($sysCount === 0) {
    // Insert a default row — detect columns first
    $sysCols = [];
    $cr = mysqli_query($link, "SHOW COLUMNS FROM systemset");
    while ($row = mysqli_fetch_assoc($cr)) $sysCols[] = $row['Field'];
    // Build insert with only columns we know exist
    $insertCols = []; $insertVals = [];
    $map = [
        'name'        => "'Grazuri LMS'",
        'title'       => "'Grazuri LMS'",
        'currency'    => "'KES '",
        'address'     => "'Nairobi, Kenya'",
        'image'       => "''",
        'scoring'     => "0",
        'sysid'       => "1",
        'timezone'    => "'Africa/Nairobi'",
        'date_format' => "'d/m/Y'",
    ];
    foreach ($map as $col => $val) {
        if (in_array($col, $sysCols)) { $insertCols[] = "`$col`"; $insertVals[] = $val; }
    }
    if (!empty($insertCols)) {
        run($link, "INSERT INTO systemset (" . implode(',', $insertCols) . ") VALUES (" . implode(',', $insertVals) . ")",
            "Seed systemset default row");
    } else {
        out('err', "systemset seed - could not map any columns. Found: " . implode(', ', $sysCols));
    }
} else {
    // Rows exist — ensure name and title are set (handle both NULL and empty string)
    $sysCols = [];
    $cr = mysqli_query($link, "SHOW COLUMNS FROM systemset");
    while ($row = mysqli_fetch_assoc($cr)) $sysCols[] = $row['Field'];

    $setParts = [];
    if (in_array('name',     $sysCols)) $setParts[] = "name     = CASE WHEN name     IS NULL OR name     = '' THEN 'Grazuri LMS'    ELSE name     END";
    if (in_array('title',    $sysCols)) $setParts[] = "title    = CASE WHEN title    IS NULL OR title    = '' THEN 'Grazuri LMS'    ELSE title    END";
    if (in_array('sysid',    $sysCols)) $setParts[] = "sysid    = CASE WHEN sysid    IS NULL OR sysid    = 0  THEN 1               ELSE sysid    END";
    if (in_array('currency', $sysCols)) $setParts[] = "currency = CASE WHEN currency IS NULL OR currency = '' THEN 'KES '           ELSE currency END";
    if (in_array('image',    $sysCols)) $setParts[] = "image    = CASE WHEN image    IS NULL              THEN ''                  ELSE image    END";
    if (in_array('scoring',  $sysCols)) $setParts[] = "scoring  = CASE WHEN scoring  IS NULL              THEN 0                   ELSE scoring  END";

    if (!empty($setParts)) {
        run($link, "UPDATE systemset SET " . implode(', ', $setParts) . " LIMIT 1",
            "Seed systemset name/title/sysid");
    }

    // Verify the row is readable
    $verify = mysqli_fetch_assoc(mysqli_query($link, "SELECT * FROM systemset LIMIT 1"));
    if ($verify) {
        out('ok', "systemset has data — name='" . ($verify['name'] ?? 'N/A') . "' title='" . ($verify['title'] ?? 'N/A') . "'");
    } else {
        out('err', "systemset SELECT failed: " . mysqli_error($link));
    }
}

// user.userid sync
run($link, "UPDATE user SET userid=id WHERE userid IS NULL OR userid=0",
    "Sync user.userid");

// branches seed
$r = mysqli_query($link, "SELECT COUNT(*) AS c FROM branches");
if ((int)mysqli_fetch_assoc($r)['c'] === 0) {
    run($link, "INSERT INTO branches (id,name,code,status) VALUES (1,'Head Office','HQ','Active')",
        "Seed default branch");
} else { out('skip', "branches already has data"); }

// emp_permission seed
$r = mysqli_query($link, "SELECT COUNT(*) AS c FROM emp_permission");
if ((int)mysqli_fetch_assoc($r)['c'] === 0) {
    run($link, "INSERT INTO emp_permission (user_id,permission,val) VALUES (1,'all',1)",
        "Seed emp_permission");
} else { out('skip', "emp_permission already has data"); }

// emp_role seed - check actual column names first
$r = mysqli_query($link, "SELECT COUNT(*) AS c FROM emp_role");
if ((int)mysqli_fetch_assoc($r)['c'] === 0) {
    $empRoleCols = [];
    $cr = mysqli_query($link, "SHOW COLUMNS FROM emp_role");
    while ($row = mysqli_fetch_assoc($cr)) $empRoleCols[] = $row['Field'];

    // Map possible column name variants
    $userCol = null; $nameCol = null;
    foreach (['user_id','userid','uid'] as $c) { if (in_array($c, $empRoleCols)) { $userCol = $c; break; } }
    foreach (['role_name','role','name'] as $c) { if (in_array($c, $empRoleCols)) { $nameCol = $c; break; } }

    $insertCols = []; $insertVals = [];
    if ($userCol) { $insertCols[] = "`$userCol`"; $insertVals[] = "1"; }
    if ($nameCol) { $insertCols[] = "`$nameCol`"; $insertVals[] = "'Admin'"; }

    if (!empty($insertCols)) {
        run($link, "INSERT INTO emp_role (" . implode(',', $insertCols) . ") VALUES (" . implode(',', $insertVals) . ")",
            "Seed emp_role (cols: " . implode(',', $empRoleCols) . ")");
    } else {
        out('err', "emp_role seed - no usable columns found. Table has: " . implode(', ', $empRoleCols));
    }
} else { out('skip', "emp_role already has data"); }

// ============================================================
// DONE
// ============================================================
hdr("Summary");
$total = array_sum($counts);
$ok_msg = $counts['err'] > 0
    ? "Review ERR lines above before going live."
    : "All good - database is up to date.";

if ($isCLI) {
    echo "\nFinished: {$counts['ok']} applied, {$counts['skip']} skipped, {$counts['err']} errors (total $total checks)\n";
    echo ($counts['err'] > 0 ? "WARNING: " : "SUCCESS: ") . $ok_msg . "\n";
} else {
    $cls = $counts['err'] > 0 ? 'err' : 'done';
    echo "\n<span class='$cls'>Finished: {$counts['ok']} applied, {$counts['skip']} skipped, {$counts['err']} errors (total $total checks)</span>\n";
    echo "<span class='$cls'>$ok_msg</span>\n";
    echo "\n<span class='err'>*** DELETE deploy_db.php from the server after running. ***</span>\n";
    echo "</pre></body></html>";
}
