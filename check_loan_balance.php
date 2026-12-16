<?php
include "config/session.php";
error_reporting(E_ALL);
ini_set('display_errors', 1);

$account = 'BSH/202602/00170'; // The loan account from your example

echo "<h1>Loan Balance Check: $account</h1>";
echo "<hr>";

// Get loan info
$loan_query = mysqli_query($link, "SELECT * FROM loan_info WHERE baccount='$account'");
$loan = mysqli_fetch_assoc($loan_query);

if ($loan) {
    echo "<h2>Loan Information from loan_info table:</h2>";
    echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>";
    echo "<tr><th>Field</th><th>Value</th></tr>";
    echo "<tr><td><strong>Loan Account</strong></td><td>{$loan['baccount']}</td></tr>";
    echo "<tr><td><strong>Original Amount</strong></td><td>KES " . number_format($loan['amount'], 2) . "</td></tr>";
    echo "<tr><td><strong>Balance (loan_info.balance)</strong></td><td style='background:#ffff99;'><strong>KES " . number_format($loan['balance'], 2) . "</strong></td></tr>";
    echo "<tr><td><strong>Status</strong></td><td>{$loan['status']}</td></tr>";
    echo "</table>";
    
    echo "<hr>";
    
    // Get all payments
    echo "<h2>Payments from payments table:</h2>";
    $payments_query = mysqli_query($link, "SELECT * FROM payments WHERE account='$account' ORDER BY pay_date ASC");
    
    $total_paid = 0;
    echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>";
    echo "<tr><th>Date</th><th>Amount Paid</th><th>Balance After Payment</th><th>Reference</th></tr>";
    
    while ($payment = mysqli_fetch_assoc($payments_query)) {
        $total_paid += $payment['amount_to_pay'];
        echo "<tr>";
        echo "<td>{$payment['pay_date']}</td>";
        echo "<td>KES " . number_format($payment['amount_to_pay'], 2) . "</td>";
        echo "<td>KES " . number_format($payment['balance'], 2) . "</td>";
        echo "<td>{$payment['reference']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<hr>";
    echo "<h2>Summary:</h2>";
    echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>";
    echo "<tr><td><strong>Original Loan Amount</strong></td><td>KES " . number_format($loan['amount'], 2) . "</td></tr>";
    echo "<tr><td><strong>Total Payments Made</strong></td><td>KES " . number_format($total_paid, 2) . "</td></tr>";
    
    $calculated_balance = $loan['amount'] - $total_paid;
    echo "<tr><td><strong>Calculated Balance (Amount - Payments)</strong></td><td style='background:#ccffcc;'>KES " . number_format($calculated_balance, 2) . "</td></tr>";
    echo "<tr><td><strong>Current loan_info.balance</strong></td><td style='background:" . ($loan['balance'] == $calculated_balance ? '#ccffcc' : '#ffcccc') . ";'>KES " . number_format($loan['balance'], 2) . "</td></tr>";
    echo "</table>";
    
    echo "<hr>";
    
    if ($loan['balance'] == $calculated_balance) {
        echo "<div style='background:#d4edda; padding:20px; border:3px solid #28a745;'>";
        echo "<h2 style='color:#28a745;'>✅ BALANCE IS CORRECT!</h2>";
        echo "<p>The loan_info.balance matches the calculated balance.</p>";
        echo "<p><strong>This means the payment fix is working!</strong></p>";
        echo "</div>";
    } else {
        echo "<div style='background:#fff3cd; padding:20px; border:3px solid #ffc107;'>";
        echo "<h2 style='color:#856404;'>⚠️ BALANCE MISMATCH DETECTED</h2>";
        echo "<p><strong>Expected Balance:</strong> KES " . number_format($calculated_balance, 2) . "</p>";
        echo "<p><strong>Actual Balance in DB:</strong> KES " . number_format($loan['balance'], 2) . "</p>";
        echo "<p><strong>Difference:</strong> KES " . number_format($loan['balance'] - $calculated_balance, 2) . "</p>";
        
        echo "<hr>";
        echo "<h3>Possible Reasons:</h3>";
        echo "<ol>";
        echo "<li><strong>Old payments before the fix:</strong> Payments made before I added the UPDATE query won't have updated the balance</li>";
        echo "<li><strong>Need to recalculate:</strong> Run the fix script to update historical balances</li>";
        echo "</ol>";
        
        echo "<hr>";
        echo "<h3>Fix This Loan:</h3>";
        echo "<form method='POST'>";
        echo "<button type='submit' name='fix_balance' style='background:#28a745; color:white; padding:10px 20px; border:none; border-radius:5px; cursor:pointer; font-size:16px;'>";
        echo "🔧 Fix This Loan Balance Now";
        echo "</button>";
        echo "</form>";
        echo "</div>";
        
        if (isset($_POST['fix_balance'])) {
            $update = mysqli_query($link, "UPDATE loan_info SET balance='$calculated_balance' WHERE baccount='$account'");
            if ($update) {
                echo "<div style='background:#d4edda; padding:20px; border:3px solid #28a745; margin-top:20px;'>";
                echo "<h2 style='color:#28a745;'>✅ BALANCE FIXED!</h2>";
                echo "<p>The loan balance has been updated to KES " . number_format($calculated_balance, 2) . "</p>";
                echo "<p><a href='check_loan_balance.php' style='color:#007bff;'>Refresh to see updated balance</a></p>";
                echo "</div>";
            } else {
                echo "<div style='background:#f8d7da; padding:20px; border:3px solid #dc3545; margin-top:20px;'>";
                echo "<h2 style='color:#dc3545;'>❌ UPDATE FAILED</h2>";
                echo "<p>Error: " . mysqli_error($link) . "</p>";
                echo "</div>";
            }
        }
    }
    
    echo "<hr>";
    echo "<h3>📝 Note About Future Payments:</h3>";
    echo "<p>All NEW payments made after the fix will automatically update the balance correctly.</p>";
    echo "<p>Only OLD payments (made before the fix) need manual correction.</p>";
    
} else {
    echo "<div style='background:#f8d7da; padding:20px; border:3px solid #dc3545;'>";
    echo "<h2 style='color:#dc3545;'>❌ Loan Not Found</h2>";
    echo "<p>No loan found with account: $account</p>";
    echo "</div>";
}

echo "<hr>";
echo "<p><a href='/' style='color:#007bff; font-weight:bold;'>← Back to Main Application</a></p>";
?>
