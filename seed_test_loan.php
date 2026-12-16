<?php
/**
 * ============================================================
 *  DEPLOYMENT TEST SEED — Haven Grazuri Loan System
 * ============================================================
 *  Creates a test customer with an EXISTING OPEN LOAN so you
 *  can test the "apply new loan while one is active" flow:
 *    - Customer has a running loan with outstanding balance
 *    - Go to Apply New Loan, search for the customer
 *    - The warning + "View & Manage Open Loans" button appears
 *    - Mark the loan as paid → affordability form unlocks
 *    - Proceed to create the new loan
 *
 *  Visit:  https://grazuri.uzuriapps.xyz/seed_test_loan.php
 *  Or run: php seed_test_loan.php  (from site root)
 *
 *  ⚠  DELETE THIS FILE after testing is complete.
 * ============================================================
 */

// ── Bootstrap ────────────────────────────────────────────────
define('SEED_RUNNING', true);
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load DB connection the same way the app does
require_once __DIR__ . '/config/connect.php';   // sets $link

$isCLI = (PHP_SAPI === 'cli');
function out($msg, $type = 'info') {
    global $isCLI;
    if ($isCLI) {
        $prefix = ['ok' => '✓', 'err' => '✗', 'info' => '·', 'head' => '══'][$type] ?? '·';
        echo "$prefix  $msg\n";
    } else {
        $color  = ['ok' => '#2ecc71', 'err' => '#e74c3c', 'info' => '#3498db', 'head' => '#8e44ad'][$type] ?? '#555';
        $icon   = ['ok' => '✓', 'err' => '✗', 'info' => '→', 'head' => '▶'][$type] ?? '·';
        echo "<li style='color:$color;margin:3px 0;'><b>$icon</b> " . htmlspecialchars($msg) . "</li>\n";
    }
}

if (!$isCLI) {
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'>
    <title>Seed Test Loan</title>
    <style>body{font-family:monospace;background:#1a1a2e;color:#eee;padding:30px;}
    ul{list-style:none;padding:0;} h2{color:#a29bfe;} .box{background:#16213e;border-radius:8px;padding:20px;max-width:700px;}
    .btn{display:inline-block;margin-top:16px;padding:10px 24px;background:#6c5ce7;color:#fff;border-radius:6px;text-decoration:none;font-weight:bold;}
    </style></head><body><div class='box'><h2>🌱 Deployment Test Seed</h2><ul>\n";
}

// ── Config ───────────────────────────────────────────────────
$TEST_PHONE    = '0114565176';          // your number for SMS testing
$TEST_ID       = 'TEST' . rand(1000,9999);
$TEST_FNAME    = 'Testing';
$TEST_LNAME    = 'Testing';
$LOAN_AMOUNT   = 10000.00;
$INTEREST_RATE = 20;                    // %
$INSTALMENTS   = 4;                     // weekly
$AGENT_TID     = 1;                     // system user id

// ── Step 1: Clean up any previous test data ──────────────────
out('Cleaning up previous test data...', 'head');

// Also clean up any orphaned TEST- loans from previous runs
$orphanLoans = mysqli_query($link, "SELECT id FROM loan_info WHERE baccount LIKE 'TEST-%' OR baccount LIKE 'TEST/%'");
while ($ln = mysqli_fetch_assoc($orphanLoans)) {
    $lid = (int)$ln['id'];
    mysqli_query($link, "DELETE FROM pay_schedule WHERE get_id='$lid'");
    mysqli_query($link, "DELETE FROM loan_fees WHERE loan='$lid'");
    mysqli_query($link, "DELETE FROM loan_guarantors WHERE loan_id='$lid'");
    mysqli_query($link, "DELETE FROM loan_statuses WHERE loan='$lid'");
    mysqli_query($link, "DELETE FROM payments WHERE account IN (SELECT baccount FROM loan_info WHERE id='$lid')");
    mysqli_query($link, "DELETE FROM loan_info WHERE id='$lid'");
}

$existingBorrower = mysqli_fetch_assoc(mysqli_query($link,
    "SELECT id FROM borrowers WHERE phone='$TEST_PHONE' AND fname='$TEST_FNAME' LIMIT 1"));

if ($existingBorrower) {
    $bid = (int)$existingBorrower['id'];
    $loans = mysqli_query($link, "SELECT id FROM loan_info WHERE borrower='$bid'");
    while ($ln = mysqli_fetch_assoc($loans)) {
        $lid = (int)$ln['id'];
        mysqli_query($link, "DELETE FROM pay_schedule WHERE get_id='$lid'");
        mysqli_query($link, "DELETE FROM loan_fees WHERE loan='$lid'");
        mysqli_query($link, "DELETE FROM loan_guarantors WHERE loan_id='$lid'");
        mysqli_query($link, "DELETE FROM loan_statuses WHERE loan='$lid'");
        mysqli_query($link, "DELETE FROM payments WHERE account IN (SELECT baccount FROM loan_info WHERE id='$lid')");
        mysqli_query($link, "DELETE FROM loan_info WHERE id='$lid'");
    }
    mysqli_query($link, "DELETE FROM borrowers_salaries WHERE borrower='$bid'");
    mysqli_query($link, "DELETE FROM borrowers WHERE id='$bid'");
    out("Removed previous test borrower (id=$bid)", 'ok');
}

// ── Step 2: Create borrower ───────────────────────────────────
out('Creating test borrower...', 'head');

$now = date('Y-m-d H:i:s');
$acct = 'TEST' . date('Ym') . rand(1000,9999);

mysqli_query($link,
    "INSERT INTO borrowers (fname, lname, phone, id_number, account, status, gender, member,
                            employer, salary, disposable_income, date_of_birth, created_by,
                            modified_by, date_time, addrs1, addrs2, country, email,
                            occupation, employment_status, title, nationality, district)
     VALUES ('$TEST_FNAME','$TEST_LNAME','$TEST_PHONE','$TEST_ID','$acct','Active','Male','1',
             'Test Employer','50000','15000','1990-01-15','$AGENT_TID',
             '$AGENT_TID','$now',
             '123 Test Street','P.O Box 1234','Kenya','test@example.com',
             'Business Owner','Employed','Mr','Kenyan','Nairobi')"
) or die("Borrower insert failed: " . mysqli_error($link));

$borrowerId = (int)mysqli_insert_id($link);
out("Borrower created — id=$borrowerId, phone=$TEST_PHONE, account=$acct", 'ok');

// ── Step 3: Borrower salary ───────────────────────────────────
mysqli_query($link,
    "INSERT INTO borrowers_salaries (borrower, basic_pay, additional_fixed_allowance, gross_pay,
                                     statutory_deductions, loan_instalments, net_pay,
                                     other_bank_loans, monthly_living_expenses, max_available)
     VALUES ('$borrowerId','50000','5000','55000','8000','0','47000','0','10000','37000')"
);
out("Salary record created (max available: KES 37,000)", 'ok');

// ── Step 4: Get first available product ──────────────────────
out('Fetching loan product...', 'head');

$product = mysqli_fetch_assoc(mysqli_query($link,
    "SELECT product_id, product_name, product_configuration FROM products LIMIT 1"));

if (!$product) {
    out("No products found — add a product first then re-run this script", 'err');
    goto done;
}

$productId   = (int)$product['product_id'];
$productName = $product['product_name'];
$cfg         = json_decode($product['product_configuration'], true);
$glCode      = $cfg['gl_code'] ?? '13006';
$productCode = $cfg['productCode'] ?? 'SL';
out("Using product: $productName (id=$productId, GL=$glCode)", 'ok');

// ── Step 5: Generate loan account number — guaranteed unique ──
do {
    $loanAccount = 'TEST-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 10));
    $exists = mysqli_fetch_assoc(mysqli_query($link,
        "SELECT id FROM loan_info WHERE baccount='$loanAccount' LIMIT 1"));
} while ($exists);

// ── Step 6: Calculate loan figures ───────────────────────────
$interest        = round($LOAN_AMOUNT * $INTEREST_RATE / 100, 2);
$amtToDisburse   = $LOAN_AMOUNT - $interest;
$instalment      = round($LOAN_AMOUNT / $INSTALMENTS, 2);
// Loan started 3 weeks ago — 1 instalment already paid, 3 still outstanding
$releaseDate     = date('Y-m-d', strtotime('-3 weeks'));
$firstPayDate    = date('Y-m-d', strtotime('-2 weeks'));  // first due was 2 weeks ago
$maturityDate    = date('Y-m-d', strtotime('+1 week'));   // matures in 1 week
$alreadyPaid     = $instalment;                           // 1 instalment paid
$outstandingBal  = $LOAN_AMOUNT - $alreadyPaid;          // 3 instalments left

out("Loan: KES " . number_format($LOAN_AMOUNT,2) . " | Interest: KES " . number_format($interest,2) .
    " | Instalment: KES " . number_format($instalment,2) .
    " | Outstanding: KES " . number_format($outstandingBal,2), 'info');

// ── Step 7: Insert loan_info (status='' = open/active, already disbursed) ──
out('Creating OPEN loan record (already disbursed, 1 payment made)...', 'head');

mysqli_query($link,
    "INSERT INTO loan_info (borrower, baccount, reason, amount, balance, status, disbursement_status,
                            gl_code, application_date, agent, loan_product, repayment_remark,
                            amount_topay, pay_date, teller, upstatus, loan_maturity, date_release,
                            loan_num_of_repayments, loan_payment_scheme, loan_duration_period,
                            loan_duration, loan_interest, loan_interest_type, loan_interest_method,
                            loan_interest_period, loan_disbursed_by_id, loan_repayment_method,
                            ownership_type, interest_value, modified_by, fees,
                            product, num_repayments, repayment_cycle, interest_method,
                            loan)
     VALUES ('$borrowerId','$loanAccount','Deployment test loan','$LOAN_AMOUNT','$outstandingBal',
             '','DISBURSED','$glCode','$now','Test Agent','$productId',
             'Deployment test loan — existing open loan for testing',
             '$instalment','$firstPayDate','Test Agent',
             'Completed','$maturityDate','$releaseDate',
             '$INSTALMENTS','Weekly','Weeks',
             '$INSTALMENTS','$INTEREST_RATE','percentage','FLAT_RATE','Weeks',
             'SasaPay EWallet','00','01',
             '$interest','$AGENT_TID','0',
             '$productId','$INSTALMENTS','Weekly','FLAT_RATE',
             '$LOAN_AMOUNT')"
) or die("loan_info insert failed: " . mysqli_error($link));

mysqli_query($link,
    "INSERT INTO loan_info (borrower, baccount, reason, amount, balance, status, disbursement_status,
                            gl_code, application_date, agent, loan_product, repayment_remark,
                            amount_topay, pay_date, teller, upstatus, loan_maturity, date_release,
                            loan_num_of_repayments, loan_payment_scheme, loan_duration_period,
                            loan_duration, loan_interest, loan_interest_type, loan_interest_method,
                            loan_interest_period, loan_disbursed_by_id, loan_repayment_method,
                            ownership_type, interest_value, modified_by, fees,
                            product, num_repayments, repayment_cycle, interest_method,
                            total_repayable, monthly_instalment, loan, added_by, tid)
     VALUES ('$borrowerId','$loanAccount','Deployment test loan','$LOAN_AMOUNT','$LOAN_AMOUNT',
             'Pending','PENDING_APPROVAL','$glCode','$now','Test Agent','$productId',
             'Deployment test loan','$instalment','$firstPayDate','Test Agent',
             'Pending','$maturityDate','$releaseDate',
             '$INSTALMENTS','Weekly','Weeks',
             '$INSTALMENTS','$INTEREST_RATE','percentage','FLAT_RATE','Weeks',
             'SasaPay EWallet','00','01',
             '$interest','$AGENT_TID','0',
             '$productId','$INSTALMENTS','Weekly','FLAT_RATE',
             '$LOAN_AMOUNT','$instalment','$LOAN_AMOUNT','$AGENT_TID','$AGENT_TID')"
) or die("loan_info insert failed: " . mysqli_error($link));

$loanId = (int)mysqli_insert_id($link);
out("Loan created — id=$loanId, account=$loanAccount", 'ok');

// ── Step 8: loan_statuses (open/active) ──────────────────────
$disbDate = date('Y-m-d H:i:s', strtotime('-3 weeks'));
mysqli_query($link,
    "INSERT INTO loan_statuses (status, tid, date_updated, loan_id, notes, added_by, loan, added_date)
     VALUES ('','$AGENT_TID','$disbDate','$loanId',
             'Loan disbursed — deployment test','$AGENT_TID','$loanId','$disbDate')"
);
out("loan_statuses record created (status=open/active)", 'ok');

// ── Step 9: Loan fees ─────────────────────────────────────────
mysqli_query($link,
    "INSERT INTO loan_fees (loan_fees_id, fee_name, fee_amount, loan, added_by)
     VALUES (0, 'Processing Fee','$interest','$loanId','$AGENT_TID')"
);
out("Loan fee record created", 'ok');

// ── Step 10: Guarantor ────────────────────────────────────────
mysqli_query($link,
    "INSERT INTO loan_guarantors (id, guarantor_id, loan_id, borrower, name, relationship, phone, address, image)
     VALUES (0, 0, '$loanId','$borrowerId','Test Guarantor','Friend','0700000000','Nairobi','')"
);
out("Guarantor record created", 'ok');

// ── Step 11: Repayment schedule (1 paid, 3 open) ─────────────
out('Generating repayment schedule (1 paid, 3 outstanding)...', 'head');

$principalPerInstalment = round($LOAN_AMOUNT / $INSTALMENTS, 2);
$interestPerInstalment  = round($interest / $INSTALMENTS, 2);

for ($i = 0; $i < $INSTALMENTS; $i++) {
    // Week 0 = 2 weeks ago (already due), week 1 = 1 week ago, etc.
    $schedDate  = date('Y-m-d', strtotime("-" . (2 - $i) . " weeks"));
    $payType    = ($i === $INSTALMENTS - 1) ? 'Maturity' : 'Repayment';
    $isPaid     = ($i === 0);   // first instalment already paid
    $indicator  = $isPaid ? 'C' : 'O';
    $payment    = $isPaid ? $instalment : 0;
    $txId       = $isPaid ? 'SEED' . rand(100000,999999) : '';

    mysqli_query($link,
        "INSERT INTO pay_schedule (get_id, schedule, principal_due, interest, fees, penalty,
                                   balance, total_due, payment, open_indicator, tid, pay_type,
                                   payment_tx_id)
         VALUES ('$loanId','$schedDate','$principalPerInstalment','$interestPerInstalment',
                 '0','0','$instalment','$instalment','$payment','$indicator',
                 '$AGENT_TID','$payType','$txId')"
    ) or die("pay_schedule insert failed: " . mysqli_error($link));
}
out("$INSTALMENTS schedule rows created (1 closed/paid, " . ($INSTALMENTS-1) . " open)", 'ok');

// ── Step 12: Add 1 payment record (instalment 1 already paid) ─
$pmtDate = date('Y-m-d H:i:s', strtotime('-2 weeks'));
$txId    = 'SEEDPMT' . rand(10000,99999);
mysqli_query($link,
    "INSERT INTO payments (tid, account, balance, customer, loan, pay_date,
                           amount_to_pay, remarks, payment_method, reference, tx_id)
     VALUES ('$AGENT_TID','$loanAccount','$outstandingBal','$borrowerId',
             '$LOAN_AMOUNT','$pmtDate','$instalment',
             'Seed payment — instalment 1','01','SEED-REF-001','$txId')"
);
out("Payment record created — KES " . number_format($instalment,2) . " paid on " . date('d/m/Y', strtotime('-2 weeks')), 'ok');

// ── Done ──────────────────────────────────────────────────────
done:
out('', 'info');
out('═══════════════════════════════════════════════', 'head');
out('SEED COMPLETE — what to do next:', 'head');
out("Customer: $TEST_FNAME $TEST_LNAME | Phone: $TEST_PHONE | ID: $TEST_ID", 'info');
out("Existing loan: $loanAccount | Balance: KES " . number_format($outstandingBal,2) . " (1 of $INSTALMENTS paid)", 'info');
out('', 'info');
out("1. Go to Apply New Loan → search by phone: $TEST_PHONE", 'info');
out("2. Click Fetch — the outstanding balance warning should appear", 'info');
out("3. Click 'View & Manage Open Loans' → select the loan → Mark as Paid", 'info');
out("4. Affordability form unlocks → fill in → Create New Loan", 'info');
out("5. Complete the new loan application through all tabs", 'info');
out("6. DELETE this file when done: seed_test_loan.php", 'info');
out('═══════════════════════════════════════════════', 'head');

if (!$isCLI) {
    $appUrl = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
    echo "</ul>";
    echo "<a class='btn' href='{$appUrl}/application/applynewloan.php'>→ Go to Apply New Loan</a>&nbsp;";
    echo "<a class='btn' style='background:#d63031;' href='?cleanup=1'>🗑 Delete this seed file</a>";

    // Self-delete option
    if (isset($_GET['cleanup'])) {
        unlink(__FILE__);
        echo "<p style='color:#00b894;margin-top:16px;'><b>✓ seed_test_loan.php deleted.</b></p>";
    }

    echo "</div></body></html>";
}
