<?php
// SMS Test Script - Run this to test if SMS is working
include "config/session.php";
include "notifs/notifs.php";

echo "<h2>SMS Configuration Test</h2>";
echo "<hr>";

// Test 1: Check if notifs.php loaded
if (isset($sms)) {
    echo "✅ SMS object loaded successfully<br>";
} else {
    echo "❌ SMS object NOT loaded - check notifs/notifs.php<br>";
    exit;
}

// Test 2: Check Africa's Talking configuration
echo "✅ Username: " . $username . "<br>";
echo "✅ API Key: " . substr($apiKey, 0, 20) . "...<br>";

// Test 3: Send a test SMS
echo "<hr>";
echo "<h3>Sending Test SMS...</h3>";

$testPhone = "+254112941830"; // Admin number
$testMessage = "TEST: SMS system is working! Time: " . date("d/m/Y H:i:s");
$from = "HavGrazuri";

try {
    $result = $sms->send([
        'to'      => $testPhone,
        'message' => $testMessage,
        'from'    => $from
    ]);
    
    echo "<pre>";
    print_r($result);
    echo "</pre>";
    
    echo "<br>✅ SMS sent successfully! Check phone " . $testPhone;
    
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage();
    echo "<br><br>Possible issues:";
    echo "<ul>";
    echo "<li>No SMS credits in Africa's Talking account</li>";
    echo "<li>API key expired or invalid</li>";
    echo "<li>Network connectivity issue</li>";
    echo "<li>Vendor libraries not installed properly</li>";
    echo "</ul>";
}

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>If test SMS was sent, check if it was received</li>";
echo "<li>If error occurred, check the error message above</li>";
echo "<li>Log into Africa's Talking dashboard to check SMS credits</li>";
echo "<li>Check if SasaPay webhook is properly configured to call SasaPayIPN.php</li>";
echo "</ol>";
?>
