<?php
/**
 * ============================================================
 *  PAYMENT + SMS DIAGNOSTIC SCRIPT — Haven Grazuri
 * ============================================================
 *  1. Creates test borrower (phone: 0114565176)
 *  2. Creates a loan for them
 *  3. Simulates a payment using the EXACT same logic as process_payment.php
 *  4. Checks DB balance after payment
 *  5. Sends SMS via Africa's Talking and reports full API response
 *  6. Dumps all relevant DB state for debugging
 *
 *  Visit: https://grazuri.uzuriapps.xyz/test_payment_sms.php
 *  ⚠  DELETE THIS FILE after testing.
 * ============================================================
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once __DIR__ . '/config/connect.php';

$isCLI = (PHP_SAPI === 'cli');
$log   = [];

function out($msg, $type = 'info') {
    global $isCLI, $log;
    $log[] = ['type' => $type, 'msg' => $msg];
    if ($isCLI) {
        $icons = ['ok'=>'✓','err'=>'✗','info'=>'→','head'=>'══','warn'=>'⚠'];
        echo ($icons[$type] ?? '·') . "  $msg\n";
    }
}

function dbval($link, $sql) {
    $r = mysqli_fetch_row(mysqli_query($link, $sql));
    return $r ? $r[0] : null;
}

if (!$isCLI) {
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Payment+SMS Diagnostic</title>
    <style>
      body{font-family:monospace;background:#0d1117;color:#c9d1d9;padding:24px;}
      h2{color:#58a6ff;} .box{background:#161b22;border:1px solid #30363d;border-radius:8px;padding:20px;max-width:860px;margin-bottom:16px;}
      .ok{color:#3fb950;} .err{color:#f85149;} .info{color:#79c0ff;} .head{color:#d2a8ff;font-weight:bold;}
      .warn{color:#e3b341;} pre{background:#0d1117;padding:12px;border-radius:6px;overflow-x:auto;font-size:12px;}
      table{border-collapse:collapse;width:100%;font-size:12px;} td,th{border:1px solid #30363d;padding:6px 10px;}
      th{background:#21262d;color:#8b949e;}
    </style></head><body><h2>🔬 Payment + SMS Diagnostic</h2>\n";
}

// ── STEP 1: Clean up previous test data ──────────────────────
if (!$isCLI) echo "<div class='box'><h3 class='head'>Step 1 — Cleanup</h3><ul style='list-style:none;padding:0'>\n";
out('Cleaning up previous test data...', 'head');

$prev = mysqli_fetch_assoc(mysqli_query($link,
    "SELECT id FROM borrowers WHERE phone='0114565176' AND fname='Testing' LIMIT 1"));
if ($prev) {
    $bid = (int)$prev['id'];
    $loans = mysqli_query($link, "SELECT id, baccount FROM loan_info WHERE borrower='$bid'");
    while ($ln = mysqli_fetch_assoc($loans)) {
        $lid = (int)$ln['id'];
        $lac = mysqli_real_escape_string($link, $ln['baccount']);
        mysqli_query($link, "DELETE FROM pay_schedule WHERE get_id='$lid'");
        mysqli_query($link, "DELETE FROM loan_fees WHERE loan='$lid'");
        mysqli_query($link, "DELETE FROM loan_statuses WHERE loan='$lid'");
        mysqli_query($link, "DELETE FROM payments WHERE account='$lac'");
        mysqli_query($link, "DELETE FROM loan_info WHERE id='$lid'");
    }
    mysqli_query($link, "DELETE FROM borrowers_salaries WHERE borrower='$bid'");
    mysqli_query($link, "DELETE FROM borrowers WHERE id='$bid'");
    out("Removed previous test borrower id=$bid", 'ok');
} else {
    out("No previous test borrower found", 'info');
}
if (!$isCLI) echo "</ul></div>\n";

// ── STEP 2: Create borrower ───────────────────────────────────
if (!$isCLI) echo "<div class='box'><h3 class='head'>Step 2 — Create Test Borrower</h3><ul style='list-style:none;padding:0'>\n";
out('Creating test borrower...', 'head');

$now = date('Y-m-d H:i:s');
mysqli_query($link,
    "INSERT INTO borrowers (fname, middlename, lname, email, phone, telephone, addrs1, addrs2,
        district, country, account, status, date_of_birth, gender, id_number, passport,
        employment_status, employer, title, created_by, modified_by, balance, salary,
        disposable_income, occupation, date_time, nationality, member)
     VALUES ('Testing','','Testing','test@example.com','0114565176','',
             '123 Test Street','P.O Box 1234','Nairobi','Kenya',
             'TEST2026053573','Active','1990-01-15','Male','TEST2047','',
             'Employed','Test Employer','Mr','1','1','0.00','50000.00','15000.00',
             'Business Owner','$now','Kenyan','1')"
);
if (mysqli_error($link)) {
    out("Borrower insert error: " . mysqli_error($link), 'err');
    goto done;
}
$borrowerId = (int)mysqli_insert_id($link);
out("Borrower created — id=$borrowerId, phone=0114565176", 'ok');

mysqli_query($link,
    "INSERT INTO borrowers_salaries (borrower, basic_pay, gross_pay, net_pay, max_available)
     VALUES ('$borrowerId','50000','55000','47000','37000')"
);
out("Salary record created", 'ok');
if (!$isCLI) echo "</ul></div>\n";

// ── STEP 3: Create loan ───────────────────────────────────────
if (!$isCLI) echo "<div class='box'><h3 class='head'>Step 3 — Create Loan</h3><ul style='list-style:none;padding:0'>\n";
out('Creating loan...', 'head');

$product = mysqli_fetch_assoc(mysqli_query($link,
    "SELECT product_id, product_name, product_configuration FROM products LIMIT 1"));
if (!$product) { out("No products found in DB", 'err'); goto done; }

$productId   = (int)$product['product_id'];
$productName = $product['product_name'];
$cfg         = json_decode($product['product_configuration'], true);
$glCode      = $cfg['gl_code'] ?? '13006';
out("Using product: $productName (id=$productId, GL=$glCode)", 'info');

$LOAN_AMOUNT  = 10000.00;
$INTEREST_PCT = 20;
$INSTALMENTS  = 4;
$interest     = round($LOAN_AMOUNT * $INTEREST_PCT / 100, 2);
$instalment   = round($LOAN_AMOUNT / $INSTALMENTS, 2);
$outstanding  = $LOAN_AMOUNT; // full balance — no payments yet

// Unique account number
do {
    $loanAccount = 'TEST-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 10));
    $exists = dbval($link, "SELECT id FROM loan_info WHERE baccount='$loanAccount' LIMIT 1");
} while ($exists);

$releaseDate  = date('Y-m-d', strtotime('-1 week'));
$maturityDate = date('Y-m-d', strtotime('+3 weeks'));
$firstPayDate = date('Y-m-d', strtotime('now'));

mysqli_query($link,
    "INSERT INTO loan_info (borrower, baccount, reason, amount, balance, status, disbursement_status,
        gl_code, application_date, agent, loan_product, amount_topay, pay_date, teller,
        loan_maturity, date_release, loan_num_of_repayments, loan_payment_scheme,
        loan_duration_period, loan_duration, loan_interest, loan_interest_type,
        loan_interest_method, loan_interest_period, loan_disbursed_by_id,
        loan_repayment_method, ownership_type, interest_value, modified_by, fees,
        product, num_repayments, repayment_cycle, interest_method, loan)
     VALUES ('$borrowerId','$loanAccount','Test payment diagnostic','$LOAN_AMOUNT','$outstanding',
             '','DISBURSED','$glCode','$now','Test Agent','$productId',
             '$instalment','$firstPayDate','Test Agent',
             '$maturityDate','$releaseDate','$INSTALMENTS','Weekly','Weeks',
             '$INSTALMENTS','$INTEREST_PCT','percentage','FLAT_RATE','Weeks',
             'SasaPay EWallet','00','01','$interest','1','0',
             '$productId','$INSTALMENTS','Weekly','FLAT_RATE','$LOAN_AMOUNT')"
);
if (mysqli_error($link)) { out("loan_info insert error: " . mysqli_error($link), 'err'); goto done; }
$loanId = (int)mysqli_insert_id($link);
out("Loan created — id=$loanId, account=$loanAccount", 'ok');
out("Amount: KES " . number_format($LOAN_AMOUNT,2) . " | Interest: KES " . number_format($interest,2) . " | Instalment: KES " . number_format($instalment,2), 'info');

// Loan fees
mysqli_query($link, "INSERT INTO loan_fees (loan_fees_id, fee_name, fee_amount, loan, added_by)
    VALUES (0,'Interest','$interest','$loanId','1')");
mysqli_query($link, "INSERT INTO loan_fees (loan_fees_id, fee_name, fee_amount, loan, added_by)
    VALUES (0,'Processing Fee','200','$loanId','1')");

// Schedule — all 4 open
$principalPer = round($LOAN_AMOUNT / $INSTALMENTS, 2);
$interestPer  = round($interest / $INSTALMENTS, 2);
for ($i = 0; $i < $INSTALMENTS; $i++) {
    $schedDate = date('Y-m-d', strtotime("+$i weeks"));
    mysqli_query($link,
        "INSERT INTO pay_schedule (get_id, schedule, principal_due, interest, fees, penalty,
             balance, total_due, payment, open_indicator, tid, pay_type, payment_tx_id)
         VALUES ('$loanId','$schedDate','$principalPer','$interestPer','0','0',
                 '$instalment','$instalment','0','O','1','Repayment','')"
    );
}
out("$INSTALMENTS schedule rows created (all open)", 'ok');
mysqli_query($link, "INSERT INTO loan_statuses (status, tid, date_updated, loan, added_date)
    VALUES ('','1','$now','$loanId','$now')");
if (!$isCLI) echo "</ul></div>\n";

// ── STEP 4: Simulate payment (same logic as process_payment.php) ──
if (!$isCLI) echo "<div class='box'><h3 class='head'>Step 4 — Simulate Payment</h3><ul style='list-style:none;padding:0'>\n";
out('Simulating payment of KES ' . number_format($instalment,2) . '...', 'head');

$amount_paid_today = $instalment;
$account           = $loanAccount;
$customer          = $borrowerId;
$pay_date          = date('Y-m-d H:i:s');
$reference         = 'TESTREF' . rand(10000,99999);
$paymentMethod     = '01';
$tid               = 1;
$permitted_chars   = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
$txID              = substr(str_shuffle($permitted_chars), 0, 10);

// Get borrower phone
$names = mysqli_fetch_assoc(mysqli_query($link,
    "SELECT fname, lname, phone FROM borrowers WHERE id='$customer'"));
$fname = $names['fname'];
$lname = $names['lname'];
$phone = $names['phone'];
out("Borrower: $fname $lname | Phone: $phone", 'info');

// Get current balance from loan_info (same as process_payment.php)
$loan_info = mysqli_fetch_assoc(mysqli_query($link,
    "SELECT id, balance, amount, gl_code FROM loan_info WHERE baccount='$account'"));
$expectedBalance = $loan_info['balance'];
$lnAmt           = $loan_info['amount'];
$loanId_pay      = $loan_info['id'];
$loan_gl_code    = $loan_info['gl_code'];
out("DB balance BEFORE payment: KES " . number_format($expectedBalance,2), 'info');

$accountBalance = $expectedBalance - $amount_paid_today;
out("Expected balance AFTER payment: KES " . number_format($accountBalance,2), 'info');

// Insert payment record
$insert = mysqli_query($link,
    "INSERT INTO payments (tid, account, balance, customer, loan, pay_date,
         amount_to_pay, remarks, payment_method, reference, tx_id)
     VALUES ('$tid','$account','$accountBalance','$customer','$loanId_pay',
             '$pay_date','$amount_paid_today','Diagnostic test payment',
             '$paymentMethod','$reference','$txID')"
);
if (!$insert || mysqli_error($link)) {
    out("payments INSERT error: " . mysqli_error($link), 'err');
} else {
    out("Payment record inserted (tx_id=$txID)", 'ok');
}

// Update loan_info balance
mysqli_query($link, "UPDATE loan_info SET balance='$accountBalance' WHERE baccount='$account'");
if (mysqli_error($link)) {
    out("loan_info UPDATE error: " . mysqli_error($link), 'err');
} else {
    out("loan_info balance updated", 'ok');
}

// Update schedule — close first open instalment
$sched = mysqli_fetch_assoc(mysqli_query($link,
    "SELECT * FROM pay_schedule WHERE get_id='$loanId_pay' AND open_indicator='O' LIMIT 1"));
if ($sched) {
    mysqli_query($link,
        "UPDATE pay_schedule SET payment='$amount_paid_today', open_indicator='C',
             payment_tx_id='$txID', total_due='0' WHERE id='{$sched['id']}'");
    out("Schedule row id={$sched['id']} closed", 'ok');
} else {
    out("No open schedule row found", 'warn');
}

// Verify DB balance after
$balAfter = dbval($link, "SELECT balance FROM loan_info WHERE baccount='$account'");
out("DB balance AFTER payment (verified): KES " . number_format($balAfter,2), 'ok');

// Check if fully paid
if ($balAfter <= 0.15) {
    mysqli_query($link, "UPDATE loan_info SET status='P' WHERE id='$loanId_pay'");
    out("Loan marked as PAID UP (balance ≤ 0.15)", 'ok');
}
if (!$isCLI) echo "</ul></div>\n";

// ── STEP 5: Send SMS via Africa's Talking ─────────────────────
if (!$isCLI) echo "<div class='box'><h3 class='head'>Step 5 — SMS via Africa's Talking</h3><ul style='list-style:none;padding:0'>\n";
out('Sending SMS notification...', 'head');

// Check notifs.php exists
$notifsPath = __DIR__ . '/notifs/notifs.php';
if (!file_exists($notifsPath)) {
    out("MISSING: notifs/notifs.php not found at $notifsPath", 'err');
    goto done;
}
out("notifs/notifs.php found at $notifsPath", 'ok');

// Check vendor/autoload.php
$autoloadPath = __DIR__ . '/notifs/vendor/autoload.php';
if (!file_exists($autoloadPath)) {
    out("MISSING: notifs/vendor/autoload.php — composer install not run in notifs/", 'err');
    goto done;
}
out("vendor/autoload.php found", 'ok');

require_once $notifsPath;
// $sms is now set by notifs.php

if (!function_exists('normPhone')) {
    function normPhone($p) {
        $p = preg_replace('/[^0-9]/', '', $p);
        if (substr($p, 0, 3) === '254') return '+' . $p;
        if (substr($p, 0, 1) === '0')   return '+254' . substr($p, 1);
        return '+254' . $p;
    }
}

$PmtTime     = date("d/m/Y H:i:s");
$CustDetails = strtoupper($fname) . ' ' . strtoupper($lname);
$CustNum     = normPhone($phone);
$adminNums   = '+254112941830,+254114457516,+254758587153';

out("Raw phone: $phone", 'info');
out("Normalised phone: $CustNum", 'info');

if ($CustNum === '+254725146552' || $CustNum === '+2547480045922') {
    $recipients = $adminNums;
    out("Test/dummy number detected — sending to admins only", 'warn');
} else {
    $recipients = $adminNums . ',' . $CustNum;
}
out("Recipients: $recipients", 'info');

$message = $reference . ' Confirmed.KES ' . number_format($amount_paid_today,2) .
           ' paid to HAVEN GRAZURI by ' . $CustDetails .
           ' on ' . $PmtTime . '.New Loan Bal: KES ' . number_format($accountBalance,2);
out("Message (" . strlen($message) . " chars): $message", 'info');

// Send and capture full response
$smsResult = null;
$smsError  = null;
try {
    $smsResult = $sms->send([
        'to'      => $recipients,
        'message' => $message,
        'from'    => 'HavGrazuri',
    ]);
    out("SMS send() called — no exception thrown", 'ok');
} catch (Exception $e) {
    $smsError = $e->getMessage();
    out("SMS EXCEPTION: $smsError", 'err');
}
if (!$isCLI) echo "</ul></div>\n";

// ── STEP 6: Decode and display AT response ────────────────────
if (!$isCLI) echo "<div class='box'><h3 class='head'>Step 6 — Africa's Talking API Response</h3>\n";
out('Parsing AT response...', 'head');

if ($smsResult !== null) {
    // AT SDK returns an object — dump it fully
    $raw = print_r($smsResult, true);
    out("Raw AT response:", 'info');
    if (!$isCLI) echo "<pre>" . htmlspecialchars($raw) . "</pre>\n";
    else echo $raw . "\n";

    // Try to extract per-recipient status
    $data = null;
    if (is_object($smsResult) && isset($smsResult->data)) {
        $data = $smsResult->data;
    } elseif (is_array($smsResult) && isset($smsResult['SMSMessageData'])) {
        $data = $smsResult['SMSMessageData'];
    }

    if ($data) {
        $recipients_data = is_object($data) ? ($data->Recipients ?? []) : ($data['Recipients'] ?? []);
        $sent = 0; $failed = 0;
        foreach ($recipients_data as $r) {
            $rNum    = is_object($r) ? $r->number    : $r['number'];
            $rStatus = is_object($r) ? $r->status    : $r['status'];
            $rCost   = is_object($r) ? $r->cost      : $r['cost'];
            $rMsgId  = is_object($r) ? $r->messageId : $r['messageId'];
            $isOk    = (strtolower($rStatus) === 'success');
            if ($isOk) $sent++; else $failed++;
            out(($isOk ? "✓ SENT" : "✗ FAILED") . " → $rNum | Status: $rStatus | Cost: $rCost | MsgID: $rMsgId",
                $isOk ? 'ok' : 'err');
        }
        out("Total sent: $sent | Failed: $failed", $failed > 0 ? 'warn' : 'ok');
    } else {
        out("Could not parse recipients from response — see raw dump above", 'warn');
    }
} elseif ($smsError) {
    out("SMS failed with exception: $smsError", 'err');
    // Common causes
    if (strpos($smsError, 'cURL') !== false) {
        out("→ Likely cause: server cannot reach api.africastalking.com (firewall/outbound block)", 'warn');
    }
    if (strpos($smsError, '401') !== false || strpos($smsError, 'Unauthorized') !== false) {
        out("→ Likely cause: invalid API key in notifs/notifs.php", 'warn');
    }
    if (strpos($smsError, 'InvalidSenderId') !== false) {
        out("→ Likely cause: sender ID 'HavGrazuri' not approved on AT account", 'warn');
    }
} else {
    out("No result and no exception — \$sms->send() may have silently failed", 'err');
}
if (!$isCLI) echo "</div>\n";

// ── STEP 7: DB state dump ─────────────────────────────────────
if (!$isCLI) echo "<div class='box'><h3 class='head'>Step 7 — Database State Verification</h3>\n";
out('Checking DB state...', 'head');

// loan_info
$li = mysqli_fetch_assoc(mysqli_query($link,
    "SELECT id, baccount, amount, balance, status, disbursement_status FROM loan_info WHERE baccount='$account'"));
if (!$isCLI && $li) {
    echo "<p><b>loan_info row:</b></p><table><tr><th>id</th><th>baccount</th><th>amount</th><th>balance</th><th>status</th><th>disbursement_status</th></tr>";
    echo "<tr><td>{$li['id']}</td><td>{$li['baccount']}</td><td>{$li['amount']}</td><td>{$li['balance']}</td><td>{$li['status']}</td><td>{$li['disbursement_status']}</td></tr></table>\n";
} else {
    out("loan_info: id={$li['id']} | balance={$li['balance']} | status={$li['status']}", 'info');
}

// payments
$pmts = mysqli_query($link, "SELECT id, pay_date, amount_to_pay, balance, reference, tx_id FROM payments WHERE account='$account' ORDER BY id DESC");
if (!$isCLI) {
    echo "<p><b>payments rows:</b></p><table><tr><th>id</th><th>pay_date</th><th>amount_to_pay</th><th>balance</th><th>reference</th><th>tx_id</th></tr>";
    while ($p = mysqli_fetch_assoc($pmts)) {
        echo "<tr><td>{$p['id']}</td><td>{$p['pay_date']}</td><td>{$p['amount_to_pay']}</td><td>{$p['balance']}</td><td>{$p['reference']}</td><td>{$p['tx_id']}</td></tr>";
    }
    echo "</table>\n";
} else {
    while ($p = mysqli_fetch_assoc($pmts)) {
        out("Payment: id={$p['id']} | amount={$p['amount_to_pay']} | balance={$p['balance']} | ref={$p['reference']}", 'info');
    }
}

// pay_schedule
$scheds = mysqli_query($link, "SELECT id, schedule, balance, payment, open_indicator, payment_tx_id FROM pay_schedule WHERE get_id='$loanId_pay' ORDER BY id");
if (!$isCLI) {
    echo "<p><b>pay_schedule rows:</b></p><table><tr><th>id</th><th>schedule</th><th>balance</th><th>payment</th><th>open_indicator</th><th>tx_id</th></tr>";
    while ($s = mysqli_fetch_assoc($scheds)) {
        $bg = $s['open_indicator'] === 'C' ? 'background:#1a3a1a' : '';
        echo "<tr style='$bg'><td>{$s['id']}</td><td>{$s['schedule']}</td><td>{$s['balance']}</td><td>{$s['payment']}</td><td>{$s['open_indicator']}</td><td>{$s['payment_tx_id']}</td></tr>";
    }
    echo "</table>\n";
}
if (!$isCLI) echo "</div>\n";

// ── STEP 8: Environment / config checks ──────────────────────
if (!$isCLI) echo "<div class='box'><h3 class='head'>Step 8 — Environment Checks</h3>\n";
out('Checking environment...', 'head');

$checks = [
    'PHP version'                => PHP_VERSION,
    'notifs/notifs.php exists'   => file_exists(__DIR__ . '/notifs/notifs.php') ? 'YES' : 'NO ← PROBLEM',
    'notifs/vendor exists'       => file_exists(__DIR__ . '/notifs/vendor/autoload.php') ? 'YES' : 'NO ← PROBLEM',
    'curl extension loaded'      => extension_loaded('curl') ? 'YES' : 'NO ← PROBLEM',
    'openssl extension loaded'   => extension_loaded('openssl') ? 'YES' : 'NO ← PROBLEM',
    'AT username (notifs.php)'   => defined('AT_USERNAME') ? AT_USERNAME : '(read from notifs.php — see below)',
    'Server HTTP_HOST'           => $_SERVER['HTTP_HOST'] ?? 'CLI',
    'DB connection'              => ($link ? 'OK' : 'FAILED'),
];

// Read AT credentials from notifs.php source
$notifsSource = file_get_contents(__DIR__ . '/notifs/notifs.php');
preg_match('/\$username\s*=\s*["\']([^"\']+)["\']/', $notifsSource, $mUser);
preg_match('/\$apiKey\s*=\s*["\']([^"\']+)["\']/', $notifsSource, $mKey);
$atUsername = $mUser[1] ?? '(not found)';
$atKeyMasked = isset($mKey[1]) ? substr($mKey[1], 0, 8) . '...' . substr($mKey[1], -6) : '(not found)';
$checks['AT username in notifs.php'] = $atUsername;
$checks['AT apiKey in notifs.php']   = $atKeyMasked;

// Test outbound connectivity to AT
$curlTest = curl_init('https://api.africastalking.com');
curl_setopt($curlTest, CURLOPT_RETURNTRANSFER, true);
curl_setopt($curlTest, CURLOPT_CONNECTTIMEOUT, 5);
curl_setopt($curlTest, CURLOPT_TIMEOUT, 5);
curl_setopt($curlTest, CURLOPT_SSL_VERIFYPEER, false);
$curlResp = curl_exec($curlTest);
$curlErr  = curl_error($curlTest);
$curlCode = curl_getinfo($curlTest, CURLINFO_HTTP_CODE);
curl_close($curlTest);
$checks['Outbound HTTPS to api.africastalking.com'] = $curlErr
    ? "FAILED: $curlErr ← PROBLEM"
    : "OK (HTTP $curlCode)";

if (!$isCLI) {
    echo "<table><tr><th>Check</th><th>Value</th></tr>";
    foreach ($checks as $k => $v) {
        $bad = strpos($v, 'PROBLEM') !== false || strpos($v, 'FAILED') !== false || $v === 'NO ← PROBLEM';
        echo "<tr><td>$k</td><td style='" . ($bad ? 'color:#f85149' : 'color:#3fb950') . "'>$v</td></tr>";
    }
    echo "</table>\n</div>\n";
} else {
    foreach ($checks as $k => $v) out("$k: $v", 'info');
}

// ── Done ──────────────────────────────────────────────────────
done:
if (!$isCLI) {
    echo "<div class='box'><h3 class='head'>Summary</h3><ul style='list-style:none;padding:0'>\n";
    foreach ($log as $entry) {
        $cls = $entry['type'];
        $icon = ['ok'=>'✓','err'=>'✗','info'=>'→','head'=>'▶','warn'=>'⚠'][$cls] ?? '·';
        echo "<li class='$cls'>$icon " . htmlspecialchars($entry['msg']) . "</li>\n";
    }
    echo "</ul>";
    echo "<p style='color:#8b949e;margin-top:16px;font-size:11px;'>⚠ Delete this file after testing: <code>test_payment_sms.php</code></p>";
    echo "</div></body></html>\n";
}
