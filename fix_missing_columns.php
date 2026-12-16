<?php
/**
 * fix_missing_columns.php
 * Adds all columns that PHP code references but are absent from the DB.
 * Safe to run multiple times (checks before altering).
 */
$link = mysqli_connect('127.0.0.1', 'root', '', 'xygbfpsg_loans');
if (!$link) die("Cannot connect: " . mysqli_connect_error() . "\n");
mysqli_report(MYSQLI_REPORT_OFF);

function addCol($link, $table, $col, $def) {
    $r = mysqli_query($link,
        "SELECT COUNT(*) AS c FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME   = '$table'
           AND COLUMN_NAME  = '$col'");
    if ((int)mysqli_fetch_assoc($r)['c'] === 0) {
        $ok = mysqli_query($link, "ALTER TABLE `$table` ADD COLUMN `$col` $def");
        echo ($ok ? "ADDED " : "ERR   ") . "$table.$col" . ($ok ? "" : " -> " . mysqli_error($link)) . "\n";
    } else {
        echo "SKIP  $table.$col (already exists)\n";
    }
}

// ── loan_disbursements ────────────────────────────────────────────────────────
// Code uses: loan, transaction, disbursement_method, pay_id
// Table has:  id, loan_id, disbursement_date, amount, disbursement_status,
//             reference, disbursed_by, created_at
echo "=== loan_disbursements ===\n";
addCol($link, 'loan_disbursements', 'loan',               "INT DEFAULT 0");
addCol($link, 'loan_disbursements', 'transaction',        "TEXT");
addCol($link, 'loan_disbursements', 'disbursement_method',"VARCHAR(50) DEFAULT ''");
addCol($link, 'loan_disbursements', 'pay_id',             "INT DEFAULT 0");

// ── next_of_kin_details ───────────────────────────────────────────────────────
// Code uses: names, contact, email, employer
// Table has:  id, borrower, name, relationship, phone, address
echo "\n=== next_of_kin_details ===\n";
addCol($link, 'next_of_kin_details', 'names',    "VARCHAR(150) DEFAULT ''");
addCol($link, 'next_of_kin_details', 'contact',  "VARCHAR(50)  DEFAULT ''");
addCol($link, 'next_of_kin_details', 'email',    "VARCHAR(150) DEFAULT ''");
addCol($link, 'next_of_kin_details', 'employer', "VARCHAR(150) DEFAULT ''");

// ── products ─────────────────────────────────────────────────────────────────
// Code uses: accountType, penalty  (product_id, product_type,
//            product_configuration already exist per schema check)
echo "\n=== products ===\n";
addCol($link, 'products', 'accountType', "VARCHAR(50) DEFAULT ''");
addCol($link, 'products', 'penalty',     "TEXT");

// ── employer_details ─────────────────────────────────────────────────────────
// Code uses: employee_no, employer_name, department, employer_code,
//            designation, engagement_date, employment_status, retirement,
//            employer_contact, employer_designation
// Table has:  id, borrower, employer, address, telephone, email, name, portfolio
echo "\n=== employer_details ===\n";
addCol($link, 'employer_details', 'employee_no',         "VARCHAR(50)  DEFAULT ''");
addCol($link, 'employer_details', 'employer_name',       "VARCHAR(150) DEFAULT ''");
addCol($link, 'employer_details', 'department',          "VARCHAR(100) DEFAULT ''");
addCol($link, 'employer_details', 'employer_code',       "VARCHAR(50)  DEFAULT ''");
addCol($link, 'employer_details', 'designation',         "VARCHAR(100) DEFAULT ''");
addCol($link, 'employer_details', 'engagement_date',     "DATE");
addCol($link, 'employer_details', 'employment_status',   "VARCHAR(50)  DEFAULT ''");
addCol($link, 'employer_details', 'retirement',          "DATE");
addCol($link, 'employer_details', 'employer_contact',    "VARCHAR(150) DEFAULT ''");
addCol($link, 'employer_details', 'employer_designation',"VARCHAR(100) DEFAULT ''");

// ── pay_schedule ─────────────────────────────────────────────────────────────
// Code uses: tid  (due_date, open_indicator, principal_due etc already added)
echo "\n=== pay_schedule ===\n";
addCol($link, 'pay_schedule', 'tid',      "INT DEFAULT 0");
addCol($link, 'pay_schedule', 'due_date', "DATE");

// ── borrowers ────────────────────────────────────────────────────────────────
// Code uses: telephone, marital, marriageType, ownershipType, district,
//            nationality, title, middlename  (most already exist per schema)
echo "\n=== borrowers ===\n";
addCol($link, 'borrowers', 'telephone',    "VARCHAR(30)  DEFAULT ''");
addCol($link, 'borrowers', 'marital',      "VARCHAR(30)  DEFAULT ''");
addCol($link, 'borrowers', 'marriageType', "VARCHAR(50)  DEFAULT ''");
addCol($link, 'borrowers', 'nationality',  "VARCHAR(50)  DEFAULT ''");
addCol($link, 'borrowers', 'title',        "VARCHAR(20)  DEFAULT ''");

echo "\n=== Done ===\n";
