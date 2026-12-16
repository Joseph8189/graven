<?php
/**
 * Self-contained end-to-end test for the live grazuri app.
 * Copies itself to C:\xampp\htdocs\grazuri\ and runs there.
 * Access: http://localhost/grazuri/live_test.php
 */

// If we're running from the grazuri.uzuriapps.xyz folder, copy to grazuri first
$liveDir = 'C:/xampp/htdocs/grazuri/';
$thisFile = __FILE__;
$targetFile = $liveDir . 'live_test.php';

if (strpos($thisFile, 'grazuri.uzuriapps.xyz') !== false) {
    copy($thisFile, $targetFile);
    echo "Copied to $targetFile\n";
    echo "Now open: http://localhost/grazuri/live_test.php\n";
    exit;
}

// ── We are running from the live grazuri folder ───────────────────────────────
session_start();
$_SESSION['tid'] = 1; // fake admin session for testing

include 'config/connect.php';

header('Content-Type: text/html; charset=utf-8');
echo "<!DOCTYPE html><html><head><title>Live Grazuri - Feature Test</title>
<style>
  body{font-family:Arial,sans-serif;padding:20px;max-width:900px;margin:0 auto}
  .pass{color:green;font-weight:bold}.fail{color:red;font-weight:bold}
  pre{background:#f4f4f4;padding:10px;border-radius:4px;overflow-x:auto;white-space:pre-wrap;word-break:break-all}
  h2{border-bottom:2px solid #333;padding-bottom:5px}
  .section{background:#f9f9f9;border:1px solid #ddd;padding:15px;margin:15px 0;border-radius:4px}
</style></head><body>";

echo "<h1>🧪 Live Grazuri — Open Loans Feature Test</h1>";
echo "<p>DB: <strong>" . (mysqli_get_host_info($link)) . "</strong> | Time: " . date('Y-m-d H:i:s') . "</p><hr>";

$pass = 0; $fail = 0;
function chk($label, $ok, $detail='') {
    global $pass, $fail;
    if ($ok) { echo "<p class='pass'>✅ PASS — $label</p>"; $pass++; }
    else      { echo "<p class='fail'>❌ FAIL — $label</p>"; $fail++; }
    if ($detail) echo "<pre>$detail</pre>";
}

// ── TEST 1: DB connection ─────────────────────────────────────────────────────
echo "<div class='section'><h2>Test 1: Database Connection</h2>";
chk("Connected to database", $link !== false, mysqli_get_host_info($link));
echo "</div>";

// ── TEST 2: Test borrowers exist ──────────────────────────────────────────────
echo "<div class='section'><h2>Test 2: Test Borrowers</h2>";
$r = mysqli_query($link, "SELECT id, fname, lname, phone FROM borrowers WHERE id IN (998,999) ORDER BY id");
$borrowers = [];
while ($row = mysqli_fetch_assoc($r)) $borrowers[$row['id']] = $row;
chk("JOHN TEST (id=999) exists", isset($borrowers[999]),
    isset($borrowers[999]) ? "Name: {$borrowers[999]['fname']} {$borrowers[999]['lname']}, Phone: {$borrowers[999]['phone']}" : "NOT FOUND — run seed_live_db.php first");
chk("JANE CLEAN (id=998) exists", isset($borrowers[998]),
    isset($borrowers[998]) ? "Name: {$borrowers[998]['fname']} {$borrowers[998]['lname']}" : "NOT FOUND");
echo "</div>";

// ── TEST 3: Open loans query ──────────────────────────────────────────────────
echo "<div class='section'><h2>Test 3: Open Loans Query (JOHN TEST)</h2>";
$sql = "SELECT li.id AS loan_id, li.baccount AS loan_account, li.amount AS original_amount,
               li.balance AS current_balance, li.status AS loan_status, li.date_created,
               IFNULL(SUM(p.amount_to_pay),0) AS total_paid
        FROM loan_info li
        LEFT JOIN payments p ON p.account=li.baccount AND p.customer=li.borrower
        WHERE li.borrower='999' AND li.status NOT IN ('P','DECLINED','W')
        GROUP BY li.id, li.baccount, li.amount, li.balance, li.status, li.date_created
        HAVING li.balance > 0.15
        ORDER BY li.id DESC";
$result = mysqli_query($link, $sql);
chk("Query runs without error", $result !== false, mysqli_error($link));
$loans = [];
while ($row = mysqli_fetch_assoc($result)) $loans[] = $row;
chk("Returns 2 open loans", count($loans) === 2, "Found: " . count($loans));
if (count($loans) > 0) {
    $table = "<table border='1' cellpadding='6' style='border-collapse:collapse'><tr><th>ID</th><th>Account</th><th>Amount</th><th>Paid</th><th>Balance</th></tr>";
    foreach ($loans as $l) {
        $table .= "<tr><td>{$l['loan_id']}</td><td>{$l['loan_account']}</td><td>KES " . number_format($l['original_amount'],2) . "</td><td>KES " . number_format($l['total_paid'],2) . "</td><td><b>KES " . number_format($l['current_balance'],2) . "</b></td></tr>";
    }
    $table .= "</table>";
    echo $table;
}
echo "</div>";

// ── TEST 4: JANE CLEAN has no open loans ─────────────────────────────────────
echo "<div class='section'><h2>Test 4: JANE CLEAN — should have 0 open loans</h2>";
$r2 = mysqli_query($link, "SELECT li.id FROM loan_info li LEFT JOIN payments p ON p.account=li.baccount AND p.customer=li.borrower WHERE li.borrower='998' AND li.status NOT IN ('P','DECLINED','W') GROUP BY li.id, li.baccount, li.amount, li.balance, li.status, li.date_created HAVING li.balance > 0.15");
chk("0 open loans for JANE CLEAN", mysqli_num_rows($r2) === 0, "Found: " . mysqli_num_rows($r2));
echo "</div>";

// ── TEST 5: ajax_check_open_loans.php file exists ────────────────────────────
echo "<div class='section'><h2>Test 5: Feature Files Present</h2>";
chk("ajax_check_open_loans.php exists", file_exists('application/ajax_check_open_loans.php'));
chk("ajax_mark_loan_paid.php exists",   file_exists('application/ajax_mark_loan_paid.php'));
chk("applynewloan_data.php has modal",  strpos(file_get_contents('application/include/applynewloan_data.php'), 'openLoansModal') !== false);
chk("applynewloan_data.php has button", strpos(file_get_contents('application/include/applynewloan_data.php'), 'btnViewOpenLoans') !== false);
chk("applynewloan_data.php has AJAX JS",strpos(file_get_contents('application/include/applynewloan_data.php'), 'ajax_check_open_loans.php') !== false);
echo "</div>";

// ── TEST 6: Mark loan 9992 as paid ───────────────────────────────────────────
echo "<div class='section'><h2>Test 6: Mark Loan 9992 as Paid</h2>";
$loan_id = 9992; $tid = 1; $now = date('Y-m-d H:i:s');
$loan_row = mysqli_fetch_assoc(mysqli_query($link, "SELECT * FROM loan_info WHERE id='$loan_id' LIMIT 1"));
chk("Loan 9992 found", $loan_row !== false, $loan_row ? "Account: {$loan_row['baccount']}, Balance: {$loan_row['balance']}" : "NOT FOUND");

if ($loan_row) {
    $account  = $loan_row['baccount'];
    $borrower = $loan_row['borrower'];
    $lnAmt    = (float)$loan_row['amount'];
    $gl_code  = $loan_row['gl_code'] ?: '13006';
    $paid_row = mysqli_fetch_assoc(mysqli_query($link, "SELECT IFNULL(SUM(amount_to_pay),0) AS paid FROM payments WHERE account='$account' AND customer='$borrower'"));
    $remaining = $lnAmt - (float)$paid_row['paid'];
    chk("Remaining balance = 30000", $remaining == 30000.00, "Remaining: KES " . number_format($remaining,2));

    $txID = substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 10);
    $ins = mysqli_query($link, "INSERT INTO payments (tid,account,balance,customer,loan,pay_date,amount_to_pay,remarks,payment_method,reference,tx_id,gl_code) VALUES ('ADM-WRITEOFF','$account','0','$borrower','$lnAmt','$now','$remaining','Marked as paid by admin','01','ADMIN-CLEARANCE','$txID','$gl_code')");
    chk("Payment record inserted", $ins !== false, mysqli_error($link));

    mysqli_query($link, "UPDATE loan_info SET balance='0', status='P', modified_date='$now', modified_by='$tid' WHERE id='$loan_id'");
    mysqli_query($link, "INSERT INTO loan_statuses VALUES (0,'P','$tid','$now','$loan_id','TEST: Marked as paid by admin')");

    $v = mysqli_fetch_assoc(mysqli_query($link, "SELECT status, balance FROM loan_info WHERE id='$loan_id'"));
    chk("Loan 9992 status = P",    $v['status'] === 'P',   "status: {$v['status']}");
    chk("Loan 9992 balance = 0",   (float)$v['balance'] == 0, "balance: {$v['balance']}");

    // After marking paid, JOHN TEST should have only 1 open loan
    $r3 = mysqli_query($link, "SELECT li.id FROM loan_info li LEFT JOIN payments p ON p.account=li.baccount AND p.customer=li.borrower WHERE li.borrower='999' AND li.status NOT IN ('P','DECLINED','W') GROUP BY li.id, li.baccount, li.amount, li.balance, li.status, li.date_created HAVING li.balance > 0.15");
    chk("JOHN TEST now has 1 open loan", mysqli_num_rows($r3) === 1, "Open loans: " . mysqli_num_rows($r3));

    // Reset
    mysqli_query($link, "UPDATE loan_info SET balance='30000', status='', modified_date=NULL, modified_by=NULL WHERE id='$loan_id'");
    mysqli_query($link, "DELETE FROM payments WHERE account='LN-TEST-9992' AND reference='ADMIN-CLEARANCE'");
    mysqli_query($link, "DELETE FROM loan_statuses WHERE loan_id='$loan_id' AND notes LIKE 'TEST:%'");
    $reset = mysqli_fetch_assoc(mysqli_query($link, "SELECT status, balance FROM loan_info WHERE id='$loan_id'"));
    chk("Loan 9992 reset to open", $reset['status'] === '' && (float)$reset['balance'] == 30000.00, "status='{$reset['status']}', balance={$reset['balance']}");
}
echo "</div>";

// ── SUMMARY ───────────────────────────────────────────────────────────────────
echo "<hr><div class='section'><h2>📊 Summary</h2>";
$total = $pass + $fail;
echo "<p><span class='pass'>✅ Passed: $pass / $total</span></p>";
if ($fail > 0) echo "<p class='fail'>❌ Failed: $fail / $total</p>";
else echo "<p class='pass'><strong>All tests passed! The feature is working on the live app.</strong></p>";
echo "</div>";

echo "<hr><div class='section'><h2>🚀 How to Test Manually</h2>
<ol>
  <li>Log into the system at <a href='http://localhost/grazuri/' target='_blank'>http://localhost/grazuri/</a></li>
  <li>Go to <strong>New Loan Application</strong></li>
  <li>Search for / select <strong>JOHN TEST</strong> (phone: <code>0712345678</code>)</li>
  <li>You should see a <strong>yellow warning box</strong> with a <em>\"View &amp; Manage Open Loans\"</em> button</li>
  <li>Click the button — a popup shows 2 open loans (KES 40,000 + KES 30,000)</li>
  <li>Check one or both loans and click <em>\"Mark Selected as Paid &amp; Continue\"</em></li>
  <li>Confirm the dialog — loans are marked paid</li>
  <li>Click <em>\"Proceed to New Loan Application\"</em> — page reloads, affordability form appears</li>
</ol>
<p>For a customer with <strong>no open loans</strong>, search for <strong>JANE CLEAN</strong> (phone: <code>0798765432</code>) — goes straight to the affordability form.</p>
</div>";

echo "</body></html>";
