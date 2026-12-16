<?php
/**
 * Direct test script for the open-loans feature.
 * Bypasses session auth so we can test the DB queries directly.
 * Access: http://localhost/grazuri.uzuriapps.xyz/test_open_loans_feature.php
 */
include "config/connect.php";

echo "<!DOCTYPE html><html><head>
<title>Open Loans Feature Test</title>
<style>
  body { font-family: Arial, sans-serif; padding: 20px; max-width: 900px; margin: 0 auto; }
  .pass { color: green; font-weight: bold; }
  .fail { color: red; font-weight: bold; }
  .info { color: #555; }
  table { border-collapse: collapse; width: 100%; margin: 10px 0; }
  th, td { border: 1px solid #ccc; padding: 8px 12px; text-align: left; }
  th { background: #f0f0f0; }
  h2 { border-bottom: 2px solid #333; padding-bottom: 5px; }
  .section { background: #f9f9f9; border: 1px solid #ddd; padding: 15px; margin: 15px 0; border-radius: 4px; }
</style>
</head><body>";

echo "<h1>🧪 Open Loans Feature — Test Report</h1>";
echo "<p class='info'>Database: <strong>xygbfpsg_loans</strong> | Time: " . date('Y-m-d H:i:s') . "</p><hr>";

$pass = 0;
$fail = 0;

function check($label, $result, $detail = '') {
    global $pass, $fail;
    if ($result) {
        echo "<p class='pass'>✅ PASS — $label</p>";
        if ($detail) echo "<p class='info' style='margin-left:20px;'>$detail</p>";
        $pass++;
    } else {
        echo "<p class='fail'>❌ FAIL — $label</p>";
        if ($detail) echo "<p style='color:red; margin-left:20px;'>$detail</p>";
        $fail++;
    }
}

// ── TEST 1: DB Connection ─────────────────────────────────────────────────────
echo "<div class='section'><h2>Test 1: Database Connection</h2>";
check("Connected to xygbfpsg_loans", $link !== false, "mysqli_connect succeeded");
echo "</div>";

// ── TEST 2: Test borrowers exist ──────────────────────────────────────────────
echo "<div class='section'><h2>Test 2: Test Borrowers</h2>";

$r = mysqli_query($link, "SELECT id, fname, lname, phone, status FROM borrowers WHERE id IN (998, 999) ORDER BY id");
$borrowers = [];
while ($row = mysqli_fetch_assoc($r)) $borrowers[$row['id']] = $row;

check("JOHN TEST (id=999) exists", isset($borrowers[999]),
      isset($borrowers[999]) ? "Name: {$borrowers[999]['fname']} {$borrowers[999]['lname']}, Phone: {$borrowers[999]['phone']}" : "Not found");
check("JANE CLEAN (id=998) exists", isset($borrowers[998]),
      isset($borrowers[998]) ? "Name: {$borrowers[998]['fname']} {$borrowers[998]['lname']}, Phone: {$borrowers[998]['phone']}" : "Not found");
echo "</div>";

// ── TEST 3: Open loans query (the exact query used by ajax_check_open_loans.php) ─
echo "<div class='section'><h2>Test 3: Open Loans Query for JOHN TEST (id=999)</h2>";

$borrower_id = 999;
$sql = "SELECT
            li.id            AS loan_id,
            li.baccount      AS loan_account,
            li.amount        AS original_amount,
            li.balance       AS current_balance,
            li.status        AS loan_status,
            li.date_created  AS date_created,
            IFNULL(SUM(p.amount_to_pay), 0) AS total_paid
        FROM loan_info li
        LEFT JOIN payments p ON p.account = li.baccount AND p.customer = li.borrower
        WHERE li.borrower = '$borrower_id'
          AND li.status NOT IN ('P', 'DECLINED', 'W')
        GROUP BY li.id, li.baccount, li.amount, li.balance, li.status, li.date_created
        HAVING li.balance > 0.15
        ORDER BY li.id DESC";

$result = mysqli_query($link, $sql);
check("Query executes without error", $result !== false, mysqli_error($link));

$loans = [];
while ($row = mysqli_fetch_assoc($result)) $loans[] = $row;

check("Returns 2 open loans for JOHN TEST", count($loans) === 2, "Found: " . count($loans) . " loan(s)");

if (count($loans) > 0) {
    echo "<table><tr><th>Loan ID</th><th>Account</th><th>Original (KES)</th><th>Paid (KES)</th><th>Balance (KES)</th><th>Status</th></tr>";
    foreach ($loans as $l) {
        echo "<tr>
            <td>{$l['loan_id']}</td>
            <td>{$l['loan_account']}</td>
            <td>" . number_format($l['original_amount'],2) . "</td>
            <td>" . number_format($l['total_paid'],2) . "</td>
            <td><strong>" . number_format($l['current_balance'],2) . "</strong></td>
            <td>{$l['loan_status']}</td>
        </tr>";
    }
    echo "</table>";
    check("Loan 9991 has correct balance (40000)", (float)$loans[1]['current_balance'] == 40000.00,
          "Balance: " . $loans[1]['current_balance']);
    check("Loan 9992 has correct balance (30000)", (float)$loans[0]['current_balance'] == 30000.00,
          "Balance: " . $loans[0]['current_balance']);
}
echo "</div>";

// ── TEST 4: No open loans for JANE CLEAN ─────────────────────────────────────
echo "<div class='section'><h2>Test 4: Open Loans Query for JANE CLEAN (id=998) — should be empty</h2>";

$borrower_id = 998;
$sql2 = "SELECT li.id FROM loan_info li
         LEFT JOIN payments p ON p.account = li.baccount AND p.customer = li.borrower
         WHERE li.borrower = '$borrower_id'
           AND li.status NOT IN ('P', 'DECLINED', 'W')
         GROUP BY li.id, li.balance
         HAVING li.balance > 0.15";
$r2 = mysqli_query($link, $sql2);
$count2 = mysqli_num_rows($r2);
check("JANE CLEAN has 0 open loans", $count2 === 0, "Found: $count2 loan(s)");
echo "</div>";

// ── TEST 5: Mark loan as paid (simulate ajax_mark_loan_paid.php logic) ────────
echo "<div class='section'><h2>Test 5: Mark Loan 9992 as Paid (simulate AJAX handler)</h2>";

$loan_id  = 9992;
$tid      = 1;
$now      = date('Y-m-d H:i:s');

// Get loan
$loan_row = mysqli_fetch_assoc(mysqli_query($link, "SELECT * FROM loan_info WHERE id = '$loan_id' LIMIT 1"));
check("Loan 9992 fetched", $loan_row !== false, "Account: {$loan_row['baccount']}, Balance: {$loan_row['balance']}");

$account  = $loan_row['baccount'];
$borrower = $loan_row['borrower'];
$lnAmt    = (float)$loan_row['amount'];
$gl_code  = $loan_row['gl_code'];

$paid_row  = mysqli_fetch_assoc(mysqli_query($link, "SELECT IFNULL(SUM(amount_to_pay),0) AS paid FROM payments WHERE account='$account' AND customer='$borrower'"));
$totalPaid = (float)$paid_row['paid'];
$remaining = $lnAmt - $totalPaid;

check("Remaining balance calculated correctly", $remaining == 30000.00, "Remaining: KES " . number_format($remaining,2));

$permitted = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
$txID = substr(str_shuffle($permitted), 0, 10);

// Insert payment
$ins = mysqli_query($link,
    "INSERT INTO payments (tid, account, balance, customer, loan, pay_date, amount_to_pay, remarks, payment_method, reference, tx_id, gl_code)
     VALUES ('ADM-TEST', '$account', '0', '$borrower', '$lnAmt', '$now', '$remaining', 'TEST: Marked as paid by admin', '01', 'TEST-CLEARANCE', '$txID', '$gl_code')"
);
check("Payment record inserted", $ins !== false, mysqli_error($link));

// Update loan_info
$upd = mysqli_query($link, "UPDATE loan_info SET balance='0', status='P', modified_date='$now', modified_by='$tid' WHERE id='$loan_id'");
check("loan_info updated to status=P, balance=0", $upd !== false, mysqli_error($link));

// Close schedule rows
$sched = mysqli_query($link, "UPDATE pay_schedule SET open_indicator='C', payment_tx_id='$txID', total_due='0' WHERE get_id='$loan_id' AND open_indicator='O'");
$schedRows = mysqli_affected_rows($link);
check("pay_schedule rows closed", $sched !== false && $schedRows > 0, "Closed $schedRows schedule row(s)");

// Insert loan_statuses
$stat = mysqli_query($link, "INSERT INTO loan_statuses VALUES (0, 'P', '$tid', '$now', '$loan_id', 'TEST: Marked as paid by admin')");
check("loan_statuses record inserted", $stat !== false, mysqli_error($link));

// Verify
$verify = mysqli_fetch_assoc(mysqli_query($link, "SELECT status, balance FROM loan_info WHERE id='$loan_id'"));
check("Loan 9992 now has status=P", $verify['status'] === 'P', "Status: {$verify['status']}");
check("Loan 9992 now has balance=0", (float)$verify['balance'] == 0.00, "Balance: {$verify['balance']}");
echo "</div>";

// ── TEST 6: After marking paid, open loans query returns only 1 ───────────────
echo "<div class='section'><h2>Test 6: After marking 9992 paid — JOHN TEST should have only 1 open loan</h2>";

$borrower_id = 999;
$r3 = mysqli_query($link, "SELECT li.id, li.balance FROM loan_info li
    LEFT JOIN payments p ON p.account = li.baccount AND p.customer = li.borrower
    WHERE li.borrower = '$borrower_id'
      AND li.status NOT IN ('P', 'DECLINED', 'W')
    GROUP BY li.id, li.balance
    HAVING li.balance > 0.15");
$remaining_loans = mysqli_num_rows($r3);
check("JOHN TEST now has 1 open loan (9991 still open)", $remaining_loans === 1, "Open loans remaining: $remaining_loans");
echo "</div>";

// ── TEST 7: Reset test data for re-runs ───────────────────────────────────────
echo "<div class='section'><h2>Test 7: Reset loan 9992 back to open (so test is repeatable)</h2>";
mysqli_query($link, "UPDATE loan_info SET balance='30000', status='', modified_date=NULL, modified_by=NULL WHERE id=9992");
mysqli_query($link, "DELETE FROM payments WHERE account='LN-TEST-9992' AND reference='TEST-CLEARANCE'");
mysqli_query($link, "UPDATE pay_schedule SET open_indicator='O', payment_tx_id=NULL, total_due=balance WHERE get_id=9992");
mysqli_query($link, "DELETE FROM loan_statuses WHERE loan_id=9992 AND notes LIKE 'TEST:%'");
$reset = mysqli_fetch_assoc(mysqli_query($link, "SELECT status, balance FROM loan_info WHERE id=9992"));
check("Loan 9992 reset to open (status='', balance=30000)", $reset['status'] === '' && (float)$reset['balance'] == 30000.00,
      "Status: '{$reset['status']}', Balance: {$reset['balance']}");
echo "</div>";

// ── SUMMARY ───────────────────────────────────────────────────────────────────
echo "<hr><div class='section'>";
echo "<h2>📊 Summary</h2>";
$total = $pass + $fail;
echo "<p><span class='pass'>✅ Passed: $pass / $total</span></p>";
if ($fail > 0) echo "<p><span class='fail'>❌ Failed: $fail / $total</span></p>";
else echo "<p class='pass'>All tests passed! The feature is working correctly.</p>";
echo "</div>";

echo "<hr><p class='info'><strong>Next step:</strong> Log into the system, go to <em>New Loan Application</em>, 
select <strong>JOHN TEST</strong> (phone: 0712345678) and you should see the open loans popup button.</p>";
echo "</body></html>";
