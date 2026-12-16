<?php
include "config/session.php";
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔧 Fix 'Total Paid as Balance' Bug</h1>";
echo "<p>Finding and fixing loans where balance = total_paid (should be amount - total_paid)</p>";
echo "<hr>";

if (!isset($_POST['fix_now'])) {
    // Find all affected loans
    $query = "
        SELECT 
            li.id,
            li.baccount,
            li.amount as original_amount,
            li.balance as current_balance,
            COALESCE(SUM(p.amount_to_pay), 0) as total_paid,
            b.fname,
            b.lname,
            b.phone
        FROM loan_info li
        LEFT JOIN payments p ON p.account = li.baccount
        LEFT JOIN borrowers b ON b.id = li.borrower
        WHERE li.status != 'P'
        GROUP BY li.id, li.baccount, li.amount, li.balance, b.fname, b.lname, b.phone
        HAVING li.balance = COALESCE(SUM(p.amount_to_pay), 0) AND COALESCE(SUM(p.amount_to_pay), 0) > 0
    ";
    
    $result = mysqli_query($link, $query);
    $count = mysqli_num_rows($result);
    
    if ($count > 0) {
        echo "<div style='background:#fff3cd; padding:20px; border:3px solid orange;'>";
        echo "<h2 style='color:#856404;'>⚠️ FOUND $count LOAN(S) WITH INCORRECT BALANCE!</h2>";
        echo "<p><strong>Problem:</strong> These loans have balance = total_paid, but should be (amount - total_paid)</p>";
        echo "</div>";
        
        echo "<hr>";
        echo "<h3>Affected Loans:</h3>";
        
        echo "<table border='1' cellpadding='10' style='border-collapse:collapse; width:100%;'>";
        echo "<tr style='background:#f8f9fa;'>";
        echo "<th>Account</th>";
        echo "<th>Borrower</th>";
        echo "<th>Phone</th>";
        echo "<th>Original Amount</th>";
        echo "<th>Total Paid</th>";
        echo "<th>Current Balance (WRONG)</th>";
        echo "<th>Correct Balance</th>";
        echo "<th>Error Amount</th>";
        echo "</tr>";
        
        $total_error = 0;
        
        mysqli_data_seek($result, 0); // Reset pointer
        while ($row = mysqli_fetch_assoc($result)) {
            $correct_balance = $row['original_amount'] - $row['total_paid'];
            $error_amount = $row['current_balance'] - $correct_balance;
            $total_error += abs($error_amount);
            
            echo "<tr>";
            echo "<td>{$row['baccount']}</td>";
            echo "<td>{$row['fname']} {$row['lname']}</td>";
            echo "<td>{$row['phone']}</td>";
            echo "<td style='text-align:right;'>KES " . number_format($row['original_amount'], 2) . "</td>";
            echo "<td style='text-align:right;'>KES " . number_format($row['total_paid'], 2) . "</td>";
            echo "<td style='text-align:right; background:#ffcccc;'><strong>KES " . number_format($row['current_balance'], 2) . "</strong></td>";
            echo "<td style='text-align:right; background:#ccffcc;'><strong>KES " . number_format($correct_balance, 2) . "</strong></td>";
            echo "<td style='text-align:right; color:red;'><strong>KES " . number_format($error_amount, 2) . "</strong></td>";
            echo "</tr>";
        }
        
        echo "</table>";
        
        echo "<hr>";
        echo "<div style='background:#d1ecf1; padding:20px; border:2px solid #0c5460;'>";
        echo "<h3>Summary:</h3>";
        echo "<ul>";
        echo "<li><strong>Total Loans Affected:</strong> $count</li>";
        echo "<li><strong>Total Error Amount:</strong> KES " . number_format($total_error, 2) . "</li>";
        echo "</ul>";
        
        echo "<h3>What Will Be Fixed:</h3>";
        echo "<p>Each loan's balance will be corrected to:</p>";
        echo "<p><code>balance = original_amount - total_paid</code></p>";
        
        echo "<h3>Example:</h3>";
        echo "<ul>";
        echo "<li>Original Amount: KES 50,000</li>";
        echo "<li>Total Paid: KES 24,500</li>";
        echo "<li><strong>Current (WRONG):</strong> KES 24,500 (same as total paid)</li>";
        echo "<li><strong>Will Be:</strong> KES 25,500 (50,000 - 24,500)</li>";
        echo "</ul>";
        echo "</div>";
        
        echo "<hr>";
        echo "<form method='POST'>";
        echo "<button type='submit' name='fix_now' style='background:#dc3545; color:white; padding:15px 30px; border:none; border-radius:5px; cursor:pointer; font-size:18px; font-weight:bold;'>";
        echo "🔧 FIX THESE $count LOAN(S) NOW";
        echo "</button>";
        echo "<p style='color:#dc3545; margin-top:10px;'><strong>⚠️ Warning:</strong> This will update $count loan records.</p>";
        echo "</form>";
        
    } else {
        echo "<div style='background:#d4edda; padding:20px; border:3px solid green;'>";
        echo "<h2 style='color:green;'>✅ NO LOANS FOUND WITH THIS BUG!</h2>";
        echo "<p>All loan balances are calculated correctly.</p>";
        echo "</div>";
    }
    
} else {
    // Execute the fix
    echo "<h2>Fixing Loans...</h2>";
    echo "<hr>";
    
    $query = "
        SELECT 
            li.id,
            li.baccount,
            li.amount as original_amount,
            li.balance as current_balance,
            COALESCE(SUM(p.amount_to_pay), 0) as total_paid
        FROM loan_info li
        LEFT JOIN payments p ON p.account = li.baccount
        WHERE li.status != 'P'
        GROUP BY li.id, li.baccount, li.amount, li.balance
        HAVING li.balance = COALESCE(SUM(p.amount_to_pay), 0) AND COALESCE(SUM(p.amount_to_pay), 0) > 0
    ";
    
    $result = mysqli_query($link, $query);
    $fixed = 0;
    $errors = 0;
    
    echo "<div style='font-family:monospace; background:#f8f9fa; padding:15px; border:1px solid #ddd; max-height:400px; overflow-y:auto;'>";
    
    while ($row = mysqli_fetch_assoc($result)) {
        $correct_balance = $row['original_amount'] - $row['total_paid'];
        
        $update = mysqli_query($link, "UPDATE loan_info SET balance='$correct_balance' WHERE baccount='{$row['baccount']}'");
        
        if ($update) {
            echo "✅ Fixed {$row['baccount']}: KES " . number_format($row['current_balance'], 2) . " → KES " . number_format($correct_balance, 2) . "<br>";
            $fixed++;
        } else {
            echo "❌ Error fixing {$row['baccount']}: " . mysqli_error($link) . "<br>";
            $errors++;
        }
    }
    
    echo "</div>";
    
    echo "<hr>";
    
    if ($errors == 0) {
        echo "<div style='background:#d4edda; padding:20px; border:3px solid green;'>";
        echo "<h2 style='color:green;'>🎉 SUCCESS!</h2>";
        echo "<p><strong>$fixed loan(s) have been fixed!</strong></p>";
        echo "<p>All affected loans now have correct balances.</p>";
        echo "<hr>";
        echo "<h3>✅ What Was Fixed:</h3>";
        echo "<ul>";
        echo "<li>Loans where balance = total_paid</li>";
        echo "<li>Corrected to: balance = original_amount - total_paid</li>";
        echo "<li>All balances now accurate</li>";
        echo "</ul>";
        echo "<p style='margin-top:20px;'>";
        echo "<a href='diagnose_payment_error.php' style='color:#007bff; font-weight:bold;'>Run Diagnostic Again</a> | ";
        echo "<a href='/' style='color:#007bff; font-weight:bold;'>Go to Main Application</a>";
        echo "</p>";
        echo "</div>";
    } else {
        echo "<div style='background:#fff3cd; padding:20px; border:3px solid orange;'>";
        echo "<h2 style='color:#856404;'>⚠️ PARTIAL SUCCESS</h2>";
        echo "<p><strong>Fixed:</strong> $fixed loan(s)</p>";
        echo "<p><strong>Errors:</strong> $errors loan(s)</p>";
        echo "</div>";
    }
}

echo "<hr>";
echo "<h3>📝 About This Bug:</h3>";
echo "<div style='background:#e7f3ff; padding:15px; border:1px solid #b3d9ff;'>";
echo "<p><strong>The Bug:</strong> Some payment code was setting balance = total_paid instead of (amount - total_paid)</p>";
echo "<p><strong>Impact:</strong> Affected loans showed they owed MORE than they actually do</p>";
echo "<p><strong>Example:</strong></p>";
echo "<ul>";
echo "<li>Loan: KES 50,000</li>";
echo "<li>Paid: KES 24,500</li>";
echo "<li><strong>Bug showed:</strong> Balance = KES 24,500 (WRONG - this is what they paid!)</li>";
echo "<li><strong>Should be:</strong> Balance = KES 25,500 (what they still owe)</li>";
echo "</ul>";
echo "<p><strong>This fix corrects those balances.</strong></p>";
echo "</div>";

echo "<hr>";
echo "<p><a href='/' style='color:#007bff; font-weight:bold;'>← Back to Main Application</a></p>";
?>
