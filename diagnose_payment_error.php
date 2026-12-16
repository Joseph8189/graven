<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include "config/session.php";

echo "<h1>🔍 Payment Error Diagnostic Tool</h1>";
echo "<p>This will trace exactly what happens during payment processing</p>";
echo "<hr>";

// Get the most recent payment attempt
$recent = mysqli_query($link, "SELECT * FROM payments ORDER BY id DESC LIMIT 1");
$last_payment = mysqli_fetch_assoc($recent);

if ($last_payment) {
    echo "<h2>Most Recent Payment:</h2>";
    echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>";
    echo "<tr><th>Field</th><th>Value</th></tr>";
    echo "<tr><td>Payment ID</td><td>{$last_payment['id']}</td></tr>";
    echo "<tr><td>Account</td><td>{$last_payment['account']}</td></tr>";
    echo "<tr><td>Amount Paid</td><td>KES " . number_format($last_payment['amount_to_pay'], 2) . "</td></tr>";
    echo "<tr><td>Balance After</td><td>KES " . number_format($last_payment['balance'], 2) . "</td></tr>";
    echo "<tr><td>Date</td><td>{$last_payment['pay_date']}</td></tr>";
    echo "<tr><td>Reference</td><td>{$last_payment['reference']}</td></tr>";
    echo "</table>";
    
    $account = $last_payment['account'];
    
    echo "<hr>";
    echo "<h2>Checking loan_info for this account:</h2>";
    
    $loan_check = mysqli_query($link, "SELECT * FROM loan_info WHERE baccount='$account'");
    $loan = mysqli_fetch_assoc($loan_check);
    
    if ($loan) {
        echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>";
        echo "<tr><th>Field</th><th>Value</th></tr>";
        echo "<tr><td>Loan ID</td><td>{$loan['id']}</td></tr>";
        echo "<tr><td>Original Amount</td><td>KES " . number_format($loan['amount'], 2) . "</td></tr>";
        echo "<tr><td><strong>loan_info.balance</strong></td><td style='background:#ffff99;'><strong>KES " . number_format($loan['balance'], 2) . "</strong></td></tr>";
        echo "</table>";
        
        echo "<hr>";
        echo "<h2>Checking if balance was updated:</h2>";
        
        $total_paid_query = mysqli_query($link, "SELECT SUM(amount_to_pay) as total FROM payments WHERE account='$account'");
        $total_paid_result = mysqli_fetch_assoc($total_paid_query);
        $total_paid = $total_paid_result['total'];
        
        $expected_balance = $loan['amount'] - $total_paid;
        
        echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>";
        echo "<tr><th>Calculation</th><th>Value</th></tr>";
        echo "<tr><td>Original Loan Amount</td><td>KES " . number_format($loan['amount'], 2) . "</td></tr>";
        echo "<tr><td>Total Paid (all payments)</td><td>KES " . number_format($total_paid, 2) . "</td></tr>";
        echo "<tr><td>Expected Balance</td><td style='background:#ccffcc;'>KES " . number_format($expected_balance, 2) . "</td></tr>";
        echo "<tr><td>Actual loan_info.balance</td><td style='background:" . ($loan['balance'] == $expected_balance ? '#ccffcc' : '#ffcccc') . ";'>KES " . number_format($loan['balance'], 2) . "</td></tr>";
        echo "</table>";
        
        if ($loan['balance'] != $expected_balance) {
            echo "<div style='background:#ffcccc; padding:20px; border:3px solid red; margin-top:20px;'>";
            echo "<h2 style='color:red;'>❌ BALANCE NOT UPDATED!</h2>";
            echo "<p><strong>The UPDATE query is NOT working!</strong></p>";
            echo "<p>Expected: KES " . number_format($expected_balance, 2) . "</p>";
            echo "<p>Actual: KES " . number_format($loan['balance'], 2) . "</p>";
            echo "<p>Difference: KES " . number_format($loan['balance'] - $expected_balance, 2) . "</p>";
            echo "</div>";
        } else {
            echo "<div style='background:#ccffcc; padding:20px; border:3px solid green; margin-top:20px;'>";
            echo "<h2 style='color:green;'>✅ BALANCE IS CORRECT!</h2>";
            echo "<p>The UPDATE query is working properly.</p>";
            echo "</div>";
        }
    }
}

echo "<hr>";
echo "<h2>🔍 Checking for 'Total Paid as Balance' Issue:</h2>";

// Check if any code is using total_paid as balance
$suspicious_loans = mysqli_query($link, "
    SELECT 
        li.baccount,
        li.amount as original_amount,
        li.balance as loan_balance,
        COALESCE(SUM(p.amount_to_pay), 0) as total_paid,
        b.fname,
        b.lname
    FROM loan_info li
    LEFT JOIN payments p ON p.account = li.baccount
    LEFT JOIN borrowers b ON b.id = li.borrower
    WHERE li.status != 'P'
    GROUP BY li.baccount, li.amount, li.balance, b.fname, b.lname
    HAVING li.balance = COALESCE(SUM(p.amount_to_pay), 0)
    LIMIT 10
");

$count = mysqli_num_rows($suspicious_loans);

if ($count > 0) {
    echo "<div style='background:#fff3cd; padding:20px; border:3px solid orange;'>";
    echo "<h3 style='color:#856404;'>⚠️ FOUND $count LOANS WHERE BALANCE = TOTAL PAID!</h3>";
    echo "<p>This suggests the balance field is being set to total_paid instead of (amount - total_paid)</p>";
    
    echo "<table border='1' cellpadding='10' style='border-collapse:collapse; margin-top:10px;'>";
    echo "<tr style='background:#f8f9fa;'><th>Account</th><th>Borrower</th><th>Original</th><th>Total Paid</th><th>Balance (WRONG)</th><th>Should Be</th></tr>";
    
    while ($row = mysqli_fetch_assoc($suspicious_loans)) {
        $correct_balance = $row['original_amount'] - $row['total_paid'];
        echo "<tr>";
        echo "<td>{$row['baccount']}</td>";
        echo "<td>{$row['fname']} {$row['lname']}</td>";
        echo "<td>KES " . number_format($row['original_amount'], 2) . "</td>";
        echo "<td>KES " . number_format($row['total_paid'], 2) . "</td>";
        echo "<td style='background:#ffcccc;'>KES " . number_format($row['loan_balance'], 2) . "</td>";
        echo "<td style='background:#ccffcc;'>KES " . number_format($correct_balance, 2) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "</div>";
} else {
    echo "<div style='background:#d4edda; padding:20px; border:3px solid green;'>";
    echo "<h3 style='color:green;'>✅ No loans found with balance = total_paid</h3>";
    echo "<p>This issue doesn't appear to be present.</p>";
    echo "</div>";
}

echo "<hr>";
echo "<h2>🔍 Testing Payment INSERT Query:</h2>";

// Test if INSERT is actually working
$test_account = $last_payment['account'];
$insert_test = mysqli_query($link, "SELECT * FROM payments WHERE account='$test_account' ORDER BY id DESC LIMIT 1");
$insert_result = mysqli_fetch_assoc($insert_test);

if ($insert_result) {
    echo "<div style='background:#d4edda; padding:15px; border:2px solid green;'>";
    echo "✅ INSERT query is working - payment was saved to database";
    echo "</div>";
} else {
    echo "<div style='background:#ffcccc; padding:15px; border:2px solid red;'>";
    echo "❌ INSERT query failed - payment was NOT saved";
    echo "</div>";
}

echo "<hr>";
echo "<h2>🔍 Checking UPDATE Query Execution:</h2>";

// Check if there's an error log
$error_check = mysqli_query($link, "SHOW TABLES LIKE 'paymenterrors'");
if (mysqli_num_rows($error_check) > 0) {
    $errors = mysqli_query($link, "SELECT * FROM paymenterrors ORDER BY id DESC LIMIT 5");
    if (mysqli_num_rows($errors) > 0) {
        echo "<div style='background:#ffcccc; padding:15px; border:2px solid red;'>";
        echo "<h3>❌ Payment Errors Found:</h3>";
        while ($error = mysqli_fetch_assoc($errors)) {
            echo "<p><strong>Error:</strong> " . htmlspecialchars($error['paymenterror']) . "</p>";
        }
        echo "</div>";
    } else {
        echo "<div style='background:#d4edda; padding:15px; border:2px solid green;'>";
        echo "✅ No payment errors logged";
        echo "</div>";
    }
}

echo "<hr>";
echo "<h2>🔍 Checking Which Payment File Was Used:</h2>";

// Check the transaction ID pattern to determine source
if ($last_payment) {
    $tx_id = $last_payment['tx_id'];
    $tid = $last_payment['tid'];
    
    echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>";
    echo "<tr><th>Field</th><th>Value</th><th>Indicates</th></tr>";
    echo "<tr><td>Transaction ID</td><td>$tx_id</td><td>" . (strlen($tx_id) == 10 ? "Manual/SasaPay payment" : "Other") . "</td></tr>";
    echo "<tr><td>TID</td><td>$tid</td><td>" . ($tid == 'Loan=21319580' ? "SasaPay IPN" : "Manual payment") . "</td></tr>";
    echo "</table>";
    
    if ($tid == 'Loan=21319580') {
        echo "<p><strong>Payment came from:</strong> SasaPayIPN.php or SasaPayIPNV1.php</p>";
    } else {
        echo "<p><strong>Payment came from:</strong> Manual payment form (viewborrowers_loans.php or similar)</p>";
    }
}

echo "<hr>";
echo "<h2>📝 Recommended Actions:</h2>";
echo "<div style='background:#e7f3ff; padding:20px; border:2px solid #0066cc;'>";
echo "<ol>";
echo "<li><strong>Check the exact file being used</strong> - Manual vs SasaPay</li>";
echo "<li><strong>Verify the UPDATE query is in that file</strong></li>";
echo "<li><strong>Check for SQL errors</strong> in the paymenterrors table</li>";
echo "<li><strong>Test with a small payment</strong> and watch this diagnostic</li>";
echo "<li><strong>Check if \$accountBalance variable</strong> is calculated correctly</li>";
echo "</ol>";
echo "</div>";

echo "<hr>";
echo "<p><a href='/' style='color:#007bff; font-weight:bold;'>← Back to Main Application</a></p>";
?>
