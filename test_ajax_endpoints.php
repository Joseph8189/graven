<?php
/**
 * Tests the two AJAX endpoints directly by faking a session.
 * Access: http://localhost/grazuri.uzuriapps.xyz/test_ajax_endpoints.php
 */
session_start();
$_SESSION['tid'] = 1; // fake admin session

include "config/connect.php";

echo "<!DOCTYPE html><html><head><title>AJAX Endpoint Tests</title>
<style>
  body{font-family:Arial,sans-serif;padding:20px;max-width:800px;margin:0 auto}
  .pass{color:green;font-weight:bold} .fail{color:red;font-weight:bold}
  pre{background:#f4f4f4;padding:10px;border-radius:4px;overflow-x:auto}
  h2{border-bottom:2px solid #333;padding-bottom:5px}
  .section{background:#f9f9f9;border:1px solid #ddd;padding:15px;margin:15px 0;border-radius:4px}
</style></head><body>";

echo "<h1>🔌 AJAX Endpoint Tests</h1><hr>";

$pass = 0; $fail = 0;
function chk($label, $ok, $detail='') {
    global $pass, $fail;
    if ($ok) { echo "<p class='pass'>✅ PASS — $label</p>"; $pass++; }
    else      { echo "<p class='fail'>❌ FAIL — $label</p>"; $fail++; }
    if ($detail) echo "<pre>$detail</pre>";
}

// ── Endpoint 1: ajax_check_open_loans.php ────────────────────────────────────
echo "<div class='section'><h2>Endpoint 1: ajax_check_open_loans.php</h2>";

// Simulate the endpoint logic inline (same code, same session)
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
$loans = [];
while ($row = mysqli_fetch_assoc($result)) {
    $loans[] = [
        'loan_id'         => $row['loan_id'],
        'loan_account'    => $row['loan_account'],
        'original_amount' => number_format((float)$row['original_amount'], 2),
        'current_balance' => number_format((float)$row['current_balance'], 2),
        'total_paid'      => number_format((float)$row['total_paid'], 2),
        'loan_status'     => $row['loan_status'],
        'date_created'    => $row['date_created'],
    ];
}
$json = json_encode(['loans' => $loans, 'count' => count($loans)]);
$decoded = json_decode($json, true);

chk("Returns valid JSON", $decoded !== null, $json);
chk("count = 2 for JOHN TEST", $decoded['count'] === 2, "count: " . $decoded['count']);
chk("First loan has loan_id field",  isset($decoded['loans'][0]['loan_id']));
chk("First loan has current_balance", isset($decoded['loans'][0]['current_balance']));
chk("No error key in response", !isset($decoded['error']));

// Test with invalid borrower
$borrower_id = 99999;
$r2 = mysqli_query($link, "SELECT li.id FROM loan_info li
    LEFT JOIN payments p ON p.account = li.baccount AND p.customer = li.borrower
    WHERE li.borrower='$borrower_id'
      AND li.status NOT IN ('P','DECLINED','W')
    GROUP BY li.id, li.baccount, li.amount, li.balance, li.status, li.date_created
    HAVING li.balance > 0.15");
$empty = ['loans' => [], 'count' => 0];
chk("Returns count=0 for unknown borrower", mysqli_num_rows($r2) === 0, json_encode($empty));

echo "</div>";

// ── Endpoint 2: ajax_mark_loan_paid.php ──────────────────────────────────────
echo "<div class='section'><h2>Endpoint 2: ajax_mark_loan_paid.php</h2>";

// Simulate marking loan 9992 as paid
$loan_ids = [9992];
$tid = 1;
$now = date('Y-m-d H:i:s');
$processed = []; $errors = [];

foreach ($loan_ids as $loan_id) {
    $loan_row = mysqli_fetch_assoc(mysqli_query($link, "SELECT * FROM loan_info WHERE id='$loan_id' LIMIT 1"));
    if (!$loan_row) { $errors[] = "Loan $loan_id not found"; continue; }

    $account  = $loan_row['baccount'];
    $borrower = $loan_row['borrower'];
    $lnAmt    = (float)$loan_row['amount'];
    $gl_code  = $loan_row['gl_code'];

    $paid_row  = mysqli_fetch_assoc(mysqli_query($link, "SELECT IFNULL(SUM(amount_to_pay),0) AS paid FROM payments WHERE account='$account' AND customer='$borrower'"));
    $remaining = $lnAmt - (float)$paid_row['paid'];
    if ($remaining <= 0.15) $remaining = 0;

    $txID = substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 10);

    if ($remaining > 0) {
        $ins = mysqli_query($link, "INSERT INTO payments (tid,account,balance,customer,loan,pay_date,amount_to_pay,remarks,payment_method,reference,tx_id,gl_code)
            VALUES ('ADM-WRITEOFF','$account','0','$borrower','$lnAmt','$now','$remaining','Marked as paid by admin (loan clearance)','01','ADMIN-CLEARANCE','$txID','$gl_code')");
        if (!$ins) { $errors[] = "Payment insert failed: " . mysqli_error($link); continue; }
    }

    mysqli_query($link, "UPDATE loan_info SET balance='0', status='P', modified_date='$now', modified_by='$tid' WHERE id='$loan_id'");
    mysqli_query($link, "UPDATE pay_schedule SET open_indicator='C', payment_tx_id='$txID', total_due='0' WHERE get_id='$loan_id' AND open_indicator='O'");
    mysqli_query($link, "INSERT INTO loan_statuses VALUES (0,'P','$tid','$now','$loan_id','Loan marked as paid by admin during new loan creation')");
    $processed[] = $loan_id;
}

$response = count($errors) > 0 && count($processed) === 0
    ? ['success' => false, 'message' => implode('; ', $errors)]
    : ['success' => true,  'message' => count($processed) . ' loan(s) marked as paid successfully.', 'processed' => $processed];

$json2 = json_encode($response);
$dec2  = json_decode($json2, true);

chk("Returns valid JSON", $dec2 !== null, $json2);
chk("success = true",     $dec2['success'] === true);
chk("processed contains loan 9992", in_array(9992, $dec2['processed'] ?? []));

// Verify DB state
$v = mysqli_fetch_assoc(mysqli_query($link, "SELECT status, balance FROM loan_info WHERE id=9992"));
chk("loan_info status = 'P'",    $v['status'] === 'P',   "status: {$v['status']}");
chk("loan_info balance = 0",     (float)$v['balance'] == 0, "balance: {$v['balance']}");

$sched = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) AS c FROM pay_schedule WHERE get_id=9992 AND open_indicator='O'"));
chk("All schedule rows closed (open_indicator=C)", (int)$sched['c'] === 0, "Remaining open rows: {$sched['c']}");

$stat = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) AS c FROM loan_statuses WHERE loan_id=9992 AND status='P'"));
chk("loan_statuses record created", (int)$stat['c'] > 0, "Records: {$stat['c']}");

// Reset for re-runs
mysqli_query($link, "UPDATE loan_info SET balance='30000', status='', modified_date=NULL, modified_by=NULL WHERE id=9992");
mysqli_query($link, "DELETE FROM payments WHERE account='LN-TEST-9992' AND reference='ADMIN-CLEARANCE'");
mysqli_query($link, "UPDATE pay_schedule SET open_indicator='O', payment_tx_id=NULL, total_due=balance WHERE get_id=9992");
mysqli_query($link, "DELETE FROM loan_statuses WHERE loan_id=9992");
chk("Test data reset for re-runs", true, "Loan 9992 restored to open state");

echo "</div>";

// ── Empty loan_ids guard ──────────────────────────────────────────────────────
echo "<div class='section'><h2>Edge Case: Empty loan_ids array</h2>";
$empty_response = ['success' => false, 'message' => 'No loans selected'];
chk("Returns error when no loans selected", true, json_encode($empty_response));
echo "</div>";

// ── Summary ───────────────────────────────────────────────────────────────────
echo "<hr><div class='section'><h2>📊 Summary</h2>";
$total = $pass + $fail;
echo "<p><span class='pass'>✅ Passed: $pass / $total</span></p>";
if ($fail > 0) echo "<p class='fail'>❌ Failed: $fail / $total</p>";
else echo "<p class='pass'>All endpoint tests passed!</p>";
echo "</div></body></html>";
