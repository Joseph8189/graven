<?php
include "config/session.php";

echo "<h1>🔍 Payment Processing Debug</h1>";
echo "<hr>";

// Check recent payments
$recent_payments = mysqli_query($link, "SELECT * FROM payments ORDER BY pay_date DESC LIMIT 5");

echo "<h2>Recent Payments (Last 5):</h2>";
echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>";
echo "<tr style='background:#f8f9fa;'><th>Date</th><th>Account</th><th>Amount</th><th>Balance After</th><th>Reference</th></tr>";

while ($payment = mysqli_fetch_assoc($recent_payments)) {
    echo "<tr>";
    echo "<td>{$payment['pay_date']}</td>";
    echo "<td>{$payment['account']}</td>";
    echo "<td>KES " . number_format($payment['amount_to_pay'], 2) . "</td>";
    echo "<td>KES " . number_format($payment['balance'], 2) . "</td>";
    echo "<td>{$payment['reference']}</td>";
    echo "</tr>";
}
echo "</table>";

echo "<hr>";

// Check if loan_info balances match
echo "<h2>Checking loan_info Balance Updates:</h2>";

$check_query = "SELECT 
    p.account,
    p.pay_date,
    p.amount_to_pay,
    p.balance as payment_balance,
    li.balance as loan_info_balance
FROM payments p
LEFT JOIN loan_info li ON li.baccount = p.account
ORDER BY p.pay_date DESC
LIMIT 5";

$result = mysqli_query($link, $check_query);

echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>";
echo "<tr style='background:#f8f9fa;'><th>Account</th><th>Payment Date</th><th>Amount Paid</th><th>Balance in Payment</th><th>Balance in loan_info</th><th>Match?</th></tr>";

while ($row = mysqli_fetch_assoc($result)) {
    $match = ($row['payment_balance'] == $row['loan_info_balance']);
    $color = $match ? '#ccffcc' : '#ffcccc';
    
    echo "<tr style='background:$color;'>";
    echo "<td>{$row['account']}</td>";
    echo "<td>{$row['pay_date']}</td>";
    echo "<td>KES " . number_format($row['amount_to_pay'], 2) . "</td>";
    echo "<td>KES " . number_format($row['payment_balance'], 2) . "</td>";
    echo "<td>KES " . number_format($row['loan_info_balance'], 2) . "</td>";
    echo "<td>" . ($match ? '✅ YES' : '❌ NO') . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<hr>";

echo "<h2>📊 Analysis:</h2>";
echo "<div style='background:#d1ecf1; padding:20px; border:2px solid #0c5460;'>";
echo "<p><strong>Based on the SMS messages you showed:</strong></p>";
echo "<ul>";
echo "<li>✅ PATRICK MAINA payment: KES paid, New Balance: KES 186,000.00</li>";
echo "<li>✅ SUSAN WANGARI payment: KES 1,000.00 paid, New Balance: KES 24,500.00</li>";
echo "</ul>";

echo "<p><strong>This means:</strong></p>";
echo "<ol>";
echo "<li>✅ Payments ARE being inserted into the database</li>";
echo "<li>✅ loan_info.balance IS being updated (shown in SMS)</li>";
echo "<li>✅ SMS notifications ARE being sent with correct balances</li>";
echo "<li>❌ BUT users are seeing an error message on the screen</li>";
echo "</ol>";

echo "<h3>🔍 The Problem:</h3>";
echo "<p>The error message \"Unable to make payment\" is likely a <strong>display bug</strong>, not an actual payment failure.</p>";
echo "<p>The payment processing is working correctly, but the success/error message logic might be showing the wrong message.</p>";

echo "<h3>✅ Solution:</h3>";
echo "<p>I need to check the exact error handling logic in the payment form to fix the display issue.</p>";
echo "</div>";

echo "<hr>";
echo "<p><a href='/' style='color:#007bff; font-weight:bold;'>← Back to Main Application</a></p>";
?>
