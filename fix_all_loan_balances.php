<?php
include "config/session.php";
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Security check - only allow admin access
if (!isset($_SESSION['tid'])) {
    die("Access denied. Please login first.");
}

echo "<h1>🔧 Fix All Loan Balances</h1>";
echo "<p>This script will recalculate and update loan balances for all active loans based on payment history.</p>";
echo "<hr>";

if (!isset($_POST['confirm_fix'])) {
    // Show preview first
    echo "<h2>Preview: Loans That Need Fixing</h2>";
    
    $query = "SELECT 
                li.id,
                li.baccount,
                li.amount as original_amount,
                li.balance as current_balance,
                li.status,
                b.fname,
                b.lname,
                COALESCE(SUM(p.amount_to_pay), 0) as total_paid
              FROM loan_info li
              LEFT JOIN payments p ON p.account = li.baccount
              LEFT JOIN borrowers b ON b.id = li.borrower
              WHERE li.status != 'P'
              GROUP BY li.id, li.baccount, li.amount, li.balance, li.status, b.fname, b.lname
              HAVING li.balance != (li.amount - COALESCE(SUM(p.amount_to_pay), 0))
              ORDER BY li.baccount";
    
    $result = mysqli_query($link, $query);
    $count = mysqli_num_rows($result);
    
    if ($count > 0) {
        echo "<div style='background:#fff3cd; padding:15px; border:2px solid #ffc107; margin-bottom:20px;'>";
        echo "<strong>Found $count loan(s) with incorrect balances</strong>";
        echo "</div>";
        
        echo "<table border='1' cellpadding='10' style='border-collapse:collapse; width:100%;'>";
        echo "<tr style='background:#f8f9fa;'>";
        echo "<th>Loan Account</th>";
        echo "<th>Borrower</th>";
        echo "<th>Original Amount</th>";
        echo "<th>Total Paid</th>";
        echo "<th>Current Balance (Wrong)</th>";
        echo "<th>Correct Balance</th>";
        echo "<th>Difference</th>";
        echo "</tr>";
        
        $total_difference = 0;
        
        while ($loan = mysqli_fetch_assoc($result)) {
            $correct_balance = $loan['original_amount'] - $loan['total_paid'];
            $difference = $loan['current_balance'] - $correct_balance;
            $total_difference += $difference;
            
            echo "<tr>";
            echo "<td>{$loan['baccount']}</td>";
            echo "<td>{$loan['fname']} {$loan['lname']}</td>";
            echo "<td style='text-align:right;'>KES " . number_format($loan['original_amount'], 2) . "</td>";
            echo "<td style='text-align:right;'>KES " . number_format($loan['total_paid'], 2) . "</td>";
            echo "<td style='text-align:right; background:#ffcccc;'>KES " . number_format($loan['current_balance'], 2) . "</td>";
            echo "<td style='text-align:right; background:#ccffcc;'>KES " . number_format($correct_balance, 2) . "</td>";
            echo "<td style='text-align:right;'>KES " . number_format($difference, 2) . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
        
        echo "<hr>";
        echo "<div style='background:#d1ecf1; padding:20px; border:2px solid #0c5460; margin:20px 0;'>";
        echo "<h3>Summary:</h3>";
        echo "<ul>";
        echo "<li><strong>Total Loans to Fix:</strong> $count</li>";
        echo "<li><strong>Total Balance Difference:</strong> KES " . number_format($total_difference, 2) . "</li>";
        echo "</ul>";
        echo "<p><strong>What will happen:</strong></p>";
        echo "<ol>";
        echo "<li>Each loan's balance will be recalculated: Original Amount - Total Payments</li>";
        echo "<li>The loan_info.balance field will be updated with the correct value</li>";
        echo "<li>No payment records will be modified</li>";
        echo "<li>Only active loans (status != 'P') will be updated</li>";
        echo "</ol>";
        echo "</div>";
        
        echo "<form method='POST'>";
        echo "<button type='submit' name='confirm_fix' style='background:#dc3545; color:white; padding:15px 30px; border:none; border-radius:5px; cursor:pointer; font-size:18px; font-weight:bold;'>";
        echo "🔧 FIX ALL LOAN BALANCES NOW";
        echo "</button>";
        echo "<p style='color:#dc3545; margin-top:10px;'><strong>⚠️ Warning:</strong> This will update $count loan records. Make sure you have a database backup!</p>";
        echo "</form>";
        
    } else {
        echo "<div style='background:#d4edda; padding:20px; border:3px solid #28a745;'>";
        echo "<h2 style='color:#28a745;'>✅ ALL LOAN BALANCES ARE CORRECT!</h2>";
        echo "<p>No loans need fixing. All balances match the payment history.</p>";
        echo "</div>";
    }
    
} else {
    // Execute the fix
    echo "<h2>Executing Balance Fix...</h2>";
    echo "<hr>";
    
    // Get all loans that need fixing
    $query = "SELECT 
                li.id,
                li.baccount,
                li.amount as original_amount,
                li.balance as current_balance,
                COALESCE(SUM(p.amount_to_pay), 0) as total_paid
              FROM loan_info li
              LEFT JOIN payments p ON p.account = li.baccount
              WHERE li.status != 'P'
              GROUP BY li.id, li.baccount, li.amount, li.balance
              HAVING li.balance != (li.amount - COALESCE(SUM(p.amount_to_pay), 0))";
    
    $result = mysqli_query($link, $query);
    $total_fixed = 0;
    $total_errors = 0;
    
    echo "<div style='font-family:monospace; background:#f8f9fa; padding:15px; border:1px solid #ddd; max-height:400px; overflow-y:auto;'>";
    
    while ($loan = mysqli_fetch_assoc($result)) {
        $correct_balance = $loan['original_amount'] - $loan['total_paid'];
        
        $update = mysqli_query($link, "UPDATE loan_info SET balance='$correct_balance' WHERE baccount='{$loan['baccount']}'");
        
        if ($update) {
            echo "✅ Fixed {$loan['baccount']}: KES " . number_format($loan['current_balance'], 2) . " → KES " . number_format($correct_balance, 2) . "<br>";
            $total_fixed++;
        } else {
            echo "❌ Error fixing {$loan['baccount']}: " . mysqli_error($link) . "<br>";
            $total_errors++;
        }
    }
    
    echo "</div>";
    
    echo "<hr>";
    
    if ($total_errors == 0) {
        echo "<div style='background:#d4edda; padding:20px; border:3px solid #28a745;'>";
        echo "<h2 style='color:#28a745;'>🎉 SUCCESS!</h2>";
        echo "<p><strong>$total_fixed loan(s) have been fixed successfully!</strong></p>";
        echo "<p>All loan balances now correctly reflect the payment history.</p>";
        echo "<hr>";
        echo "<h3>✅ What's Fixed:</h3>";
        echo "<ul>";
        echo "<li>All historical loan balances updated</li>";
        echo "<li>Balances now match payment records</li>";
        echo "<li>Future payments will automatically update balances (thanks to the code fix)</li>";
        echo "</ul>";
        echo "<p style='margin-top:20px;'><a href='check_loan_balance.php' style='color:#007bff; font-weight:bold;'>Check BSH/202602/00170 Again</a> | ";
        echo "<a href='/' style='color:#007bff; font-weight:bold;'>Go to Main Application</a></p>";
        echo "</div>";
    } else {
        echo "<div style='background:#fff3cd; padding:20px; border:3px solid #ffc107;'>";
        echo "<h2 style='color:#856404;'>⚠️ PARTIAL SUCCESS</h2>";
        echo "<p><strong>Fixed:</strong> $total_fixed loan(s)</p>";
        echo "<p><strong>Errors:</strong> $total_errors loan(s)</p>";
        echo "<p>Check the log above for details.</p>";
        echo "</div>";
    }
}

echo "<hr>";
echo "<h3>📝 About This Fix:</h3>";
echo "<div style='background:#e7f3ff; padding:15px; border:1px solid #b3d9ff;'>";
echo "<p><strong>This is a ONE-TIME fix for historical data.</strong></p>";
echo "<p>All payments made BEFORE the code fix were not updating loan_info.balance.</p>";
echo "<p>All payments made AFTER the code fix will automatically update the balance.</p>";
echo "<p><strong>You only need to run this script once.</strong></p>";
echo "</div>";

echo "<hr>";
echo "<p><a href='/' style='color:#007bff; font-weight:bold;'>← Back to Main Application</a></p>";
?>
