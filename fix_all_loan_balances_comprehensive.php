<?php
include "config/connect.php";

echo "<h2>Comprehensive Loan Balance Fix</h2>";
echo "<hr>";

// Get all loans with payments
$loans_query = mysqli_query($link, "SELECT DISTINCT account FROM payments ORDER BY account");

$issues_found = 0;
$issues_fixed = 0;

echo "<h3>Scanning All Loans...</h3>";
echo "<table border='1' cellpadding='5' style='border-collapse:collapse;'>";
echo "<tr style='background:#333; color:white;'>";
echo "<th>Loan Account</th>";
echo "<th>Loan Amount</th>";
echo "<th>Total Paid</th>";
echo "<th>Expected Balance</th>";
echo "<th>Current Balance</th>";
echo "<th>Difference</th>";
echo "<th>Status</th>";
echo "</tr>";

while ($loan_row = mysqli_fetch_assoc($loans_query)) {
    $account = $loan_row['account'];
    
    // Get loan info
    $loan_info = mysqli_fetch_assoc(mysqli_query($link, "SELECT id, amount, balance FROM loan_info WHERE baccount='$account'"));
    
    if (!$loan_info) {
        continue; // Skip if loan not found
    }
    
    $loan_amount = $loan_info['amount'];
    $current_balance = $loan_info['balance'];
    
    // Get total paid
    $payments = mysqli_fetch_assoc(mysqli_query($link, "SELECT SUM(amount_to_pay) as total_paid FROM payments WHERE account='$account'"));
    $total_paid = $payments['total_paid'] ? $payments['total_paid'] : 0;
    
    // Calculate expected balance
    $expected_balance = $loan_amount - $total_paid;
    
    // Check if there's a difference
    $difference = abs($expected_balance - $current_balance);
    
    if ($difference > 0.01) { // Allow for small rounding errors
        $issues_found++;
        
        $color = 'background:#ffcccc;';
        $status = '✗ MISMATCH';
        
        if (isset($_POST['fix_all'])) {
            // Fix the balance
            $update = mysqli_query($link, "UPDATE loan_info SET balance='$expected_balance' WHERE baccount='$account'");
            
            if ($update) {
                $issues_fixed++;
                $color = 'background:#ccffcc;';
                $status = '✓ FIXED';
            } else {
                $status = '✗ FAILED';
            }
        }
        
        echo "<tr style='$color'>";
        echo "<td>$account</td>";
        echo "<td>" . number_format($loan_amount, 2) . "</td>";
        echo "<td>" . number_format($total_paid, 2) . "</td>";
        echo "<td>" . number_format($expected_balance, 2) . "</td>";
        echo "<td>" . number_format($current_balance, 2) . "</td>";
        echo "<td style='color:red; font-weight:bold;'>" . number_format($difference, 2) . "</td>";
        echo "<td>$status</td>";
        echo "</tr>";
    }
}

echo "</table>";
echo "<hr>";

echo "<h3>Summary</h3>";
echo "Issues Found: <strong style='color:red;'>$issues_found</strong><br>";

if (isset($_POST['fix_all'])) {
    echo "Issues Fixed: <strong style='color:green;'>$issues_fixed</strong><br>";
    echo "<p style='background:#d4edda; padding:15px; border:2px solid green;'>";
    echo "<strong>✓ All loan balances have been corrected!</strong>";
    echo "</p>";
    echo "<p><a href='fix_all_loan_balances_comprehensive.php'>Scan Again</a></p>";
} else {
    if ($issues_found > 0) {
        echo "<form method='POST'>";
        echo "<p style='background:#fff3cd; padding:15px; border:2px solid orange;'>";
        echo "<strong>⚠️ Warning:</strong> This will update $issues_found loan records in the database.";
        echo "</p>";
        echo "<button type='submit' name='fix_all' style='padding:15px 30px; background:green; color:white; border:none; cursor:pointer; font-size:16px;'>";
        echo "Fix All $issues_found Issues";
        echo "</button>";
        echo "</form>";
    } else {
        echo "<p style='background:#d4edda; padding:15px; border:2px solid green;'>";
        echo "<strong>✓ All loan balances are correct!</strong>";
        echo "</p>";
    }
}

echo "<hr>";
echo "<h3>Root Cause Analysis</h3>";
echo "<p>The balance mismatch occurs when:</p>";
echo "<ul>";
echo "<li>The UPDATE query fails silently after a payment is inserted</li>";
echo "<li>A payment is inserted but the UPDATE doesn't execute</li>";
echo "<li>Database transaction is not atomic</li>";
echo "</ul>";

echo "<h3>Recommended Fix</h3>";
echo "<p>To prevent this issue in the future, the payment processing code should:</p>";
echo "<ol>";
echo "<li>Use database transactions (BEGIN, COMMIT, ROLLBACK)</li>";
echo "<li>Check if UPDATE was successful after each payment</li>";
echo "<li>Log any failures to a separate error table</li>";
echo "<li>Use the last payment balance instead of recalculating from sum</li>";
echo "</ol>";

?>
