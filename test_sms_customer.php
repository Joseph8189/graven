<?php
/**
 * SMS Test Script — sends a test SMS to a customer by borrower ID
 * Visit: https://grazuri.uzuriapps.xyz/test_sms_customer.php?id=116
 * ⚠ DELETE THIS FILE after testing.
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/connect.php';
include __DIR__ . '/notifs/notifs.php';

$borrowerId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>SMS Test</title>
<style>body{font-family:monospace;background:#1a1a2e;color:#eee;padding:30px;}
.box{background:#16213e;border-radius:8px;padding:20px;max-width:600px;}
h2{color:#a29bfe;} .ok{color:#2ecc71;} .err{color:#e74c3c;} .info{color:#74b9ff;}
input,select{padding:8px;border-radius:4px;border:1px solid #555;background:#2d3436;color:#eee;width:100%;margin:6px 0;}
button{padding:10px 24px;background:#6c5ce7;color:#fff;border:none;border-radius:6px;cursor:pointer;font-size:14px;margin-top:10px;}
</style></head><body><div class='box'>
<h2>📱 SMS Test</h2>";

// Show form
echo "<form method='GET'>
  <label>Borrower ID:</label>
  <input type='number' name='id' value='" . htmlspecialchars($borrowerId) . "' placeholder='Enter borrower ID' required>
  <label>Custom message (optional):</label>
  <input type='text' name='msg' value='" . htmlspecialchars($_GET['msg'] ?? '') . "' placeholder='Leave blank for default test message'>
  <button type='submit'>Send Test SMS</button>
</form><hr>";

if ($borrowerId > 0) {
    // Fetch borrower
    $row = mysqli_fetch_assoc(mysqli_query($link,
        "SELECT id, fname, lname, phone FROM borrowers WHERE id='$borrowerId' LIMIT 1"));

    if (!$row) {
        echo "<p class='err'>✗ Borrower ID $borrowerId not found.</p>";
    } else {
        $fname  = $row['fname'];
        $lname  = $row['lname'];
        $rawPhone = $row['phone'];

        // Normalise phone
        $p = preg_replace('/[^0-9]/', '', $rawPhone);
        if (substr($p, 0, 3) === '254')      $phone = '+' . $p;
        elseif (substr($p, 0, 1) === '0')    $phone = '+254' . substr($p, 1);
        else                                  $phone = '+254' . $p;

        $customMsg = trim($_GET['msg'] ?? '');
        $time      = date('d/m/Y H:i:s');
        $message   = $customMsg ?: "TEST: Hi $fname $lname, this is a test SMS from Haven Grazuri system. Time: $time. If you received this, SMS is working correctly.";

        echo "<p class='info'>→ Borrower: <b>$fname $lname</b> (ID: $borrowerId)</p>";
        echo "<p class='info'>→ Raw phone: <b>$rawPhone</b></p>";
        echo "<p class='info'>→ Normalised: <b>$phone</b></p>";
        echo "<p class='info'>→ Message: <b>" . htmlspecialchars($message) . "</b></p>";
        echo "<p class='info'>→ Sending...</p>";

        try {
            $result = $sms->send([
                'to'      => $phone,
                'message' => $message,
                'from'    => 'HavGrazuri'
            ]);

            $status    = $result['status'] ?? 'unknown';
            $msgData   = $result['data']->SMSMessageData ?? null;
            $msgText   = $msgData->Message ?? 'no message';
            $recipient = $msgData->Recipients[0] ?? null;
            $recStatus = $recipient->status ?? 'unknown';
            $cost      = $recipient->cost ?? 'unknown';

            if ($status === 'success' && $recStatus === 'Success') {
                echo "<p class='ok'>✓ SMS SENT SUCCESSFULLY</p>";
                echo "<p class='ok'>✓ Status: $recStatus | Cost: $cost</p>";
                echo "<p class='ok'>✓ $msgText</p>";
            } else {
                echo "<p class='err'>✗ Send returned: status=$status, recipient status=$recStatus</p>";
                echo "<pre class='err'>" . htmlspecialchars(print_r($result, true)) . "</pre>";
            }
        } catch (Exception $e) {
            echo "<p class='err'>✗ Exception: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }
}

echo "<hr><p style='color:#636e72;font-size:11px;'>⚠ Delete this file after testing: <code>test_sms_customer.php</code></p>";
echo "</div></body></html>";
