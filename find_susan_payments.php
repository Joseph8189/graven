<?php
include "config/session.php";
?>
<!DOCTYPE html>
<html>
<head>
    <title>Find Susan's Missing Payments</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); max-width: 1400px; margin: 0 auto; }
        h2 { color: #333; border-bottom: 3px solid #dc3545; padding-bottom: 10px; }
        h3 { color: #666; margin-top: 30px; background: #f8f9fa; padding: 10px; border-radius: 5px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; font-size: 13px; }
        th { background: #dc3545; color: white; padding: 10px; text-align: left; position: sticky; top: 0; }
        td { padding: 8px; border-bottom: 1px solid #ddd; }
        tr:hover { background: #f8f9fa; }
        .amount { font-family: monospace; font-weight: bold; }
        .success { background: #d4edda; border-left: 4px solid #28a745; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .error { background: #f8d7da; border-left: 4px solid #dc3545; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .info { background: #d1ecf1; border-left: 4px solid #17a2b8; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .btn { display: inline-block; padding: 10px 20px; background: #dc3545; color: white; text-decoration: none; border-radius: 5px; margin: 10px 5px; }
        .btn:hover { background: #c82333; }
        .highlight { background: #fff3cd; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
    </style>
</head>
<body>
<div class="container">
    <h2>🔍 Find Susan Wangari's Missing Payments</h2>
    
    <?php
    $correctAccount = 'BSH/202602/00167';
    $borrowerId = 176; // From the previous script
    $borrowerPhone = '0708181450';
    
    echo '<div class="info">';
    echo '<h3>🎯 Search Criteria</h3>';
    echo '<ul>';
    echo '<li><strong>Correct Account:</strong> ' . $correctAccount . '</li>';
    echo '<li><strong>Borrower ID:</strong> ' . $borrowerId . '</li>';
    echo '<li><strong>Phone:</strong> ' . $borrowerPhone . '</li>';
    echo '</ul>';
    echo '</div>';
    ?>

    <h3>🔍 Method 1: Search by Borrower ID (customer field)</h3>
    <?php
    $byCustomerQuery = mysqli_query($link, "
        SELECT 
            id,
            account,
            customer,
            pay_date,
            amount_to_pay,
            balance,
            reference,
            payment_method,
            remarks
        FROM payments 
        WHERE customer = '$borrowerId'
        ORDER BY pay_date DESC
    ");
    
    $customerCount = mysqli_num_rows($byCustomerQuery);
    echo '<p><strong>Payments Found:</strong> ' . $customerCount . '</p>';
    
    if ($customerCount > 0) {
        echo '<table>';
        echo '<tr>';
        echo '<th>ID</th>';
        echo '<th>Account (WRONG?)</th>';
        echo '<th>Date</th>';
        echo '<th>Amount</th>';
        echo '<th>Balance After</th>';
        echo '<th>Reference</th>';
        echo '<th>Method</th>';
        echo '<th>Remarks</th>';
        echo '</tr>';
        
        $totalFound = 0;
        $wrongAccounts = [];
        
        while ($payment = mysqli_fetch_assoc($byCustomerQuery)) {
            $totalFound += $payment['amount_to_pay'];
            $isWrongAccount = ($payment['account'] != $correctAccount);
            
            if ($isWrongAccount) {
                $wrongAccounts[$payment['account']] = ($wrongAccounts[$payment['account']] ?? 0) + 1;
            }
            
            echo '<tr ' . ($isWrongAccount ? 'class="highlight"' : '') . '>';
            echo '<td>' . $payment['id'] . '</td>';
            echo '<td><strong>' . $payment['account'] . '</strong>' . ($isWrongAccount ? ' ⚠️ WRONG' : ' ✓') . '</td>';
            echo '<td>' . $payment['pay_date'] . '</td>';
            echo '<td class="amount">KES ' . number_format($payment['amount_to_pay'], 2) . '</td>';
            echo '<td class="amount">KES ' . number_format($payment['balance'], 2) . '</td>';
            echo '<td>' . $payment['reference'] . '</td>';
            echo '<td>' . $payment['payment_method'] . '</td>';
            echo '<td>' . $payment['remarks'] . '</td>';
            echo '</tr>';
        }
        
        echo '<tr style="background: #e7f3ff; font-weight: bold;">';
        echo '<td colspan="3">TOTAL</td>';
        echo '<td class="amount">KES ' . number_format($totalFound, 2) . '</td>';
        echo '<td colspan="4"></td>';
        echo '</tr>';
        echo '</table>';
        
        if (count($wrongAccounts) > 0) {
            echo '<div class="error">';
            echo '<h3>⚠️ PROBLEM FOUND!</h3>';
            echo '<p>Payments are recorded under the WRONG account number(s):</p>';
            echo '<ul>';
            foreach ($wrongAccounts as $wrongAccount => $count) {
                echo '<li><strong>' . $wrongAccount . '</strong> (' . $count . ' payments)</li>';
            }
            echo '</ul>';
            echo '<p><strong>Correct Account Should Be:</strong> ' . $correctAccount . '</p>';
            echo '</div>';
        }
    } else {
        echo '<div class="warning"><p>No payments found for this borrower ID.</p></div>';
    }
    ?>

    <h3>🔍 Method 2: Search by Phone Number in Reference/Remarks</h3>
    <?php
    $byPhoneQuery = mysqli_query($link, "
        SELECT 
            id,
            account,
            customer,
            pay_date,
            amount_to_pay,
            balance,
            reference,
            remarks
        FROM payments 
        WHERE remarks LIKE '%$borrowerPhone%' 
        OR reference LIKE '%$borrowerPhone%'
        ORDER BY pay_date DESC
        LIMIT 20
    ");
    
    $phoneCount = mysqli_num_rows($byPhoneQuery);
    echo '<p><strong>Payments Found:</strong> ' . $phoneCount . '</p>';
    
    if ($phoneCount > 0) {
        echo '<table>';
        echo '<tr><th>ID</th><th>Account</th><th>Date</th><th>Amount</th><th>Reference</th><th>Remarks</th></tr>';
        while ($payment = mysqli_fetch_assoc($byPhoneQuery)) {
            echo '<tr>';
            echo '<td>' . $payment['id'] . '</td>';
            echo '<td>' . $payment['account'] . '</td>';
            echo '<td>' . $payment['pay_date'] . '</td>';
            echo '<td class="amount">KES ' . number_format($payment['amount_to_pay'], 2) . '</td>';
            echo '<td>' . $payment['reference'] . '</td>';
            echo '<td>' . $payment['remarks'] . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    }
    ?>

    <h3>🔍 Method 3: Search by Name in Remarks</h3>
    <?php
    $byNameQuery = mysqli_query($link, "
        SELECT 
            id,
            account,
            customer,
            pay_date,
            amount_to_pay,
            balance,
            reference,
            remarks
        FROM payments 
        WHERE (remarks LIKE '%susan%' OR remarks LIKE '%wangari%')
        AND pay_date >= '2026-02-01'
        ORDER BY pay_date DESC
        LIMIT 20
    ");
    
    $nameCount = mysqli_num_rows($byNameQuery);
    echo '<p><strong>Payments Found:</strong> ' . $nameCount . '</p>';
    
    if ($nameCount > 0) {
        echo '<table>';
        echo '<tr><th>ID</th><th>Account</th><th>Customer ID</th><th>Date</th><th>Amount</th><th>Reference</th><th>Remarks</th></tr>';
        while ($payment = mysqli_fetch_assoc($byNameQuery)) {
            $isMatch = ($payment['customer'] == $borrowerId);
            echo '<tr ' . ($isMatch ? 'class="highlight"' : '') . '>';
            echo '<td>' . $payment['id'] . '</td>';
            echo '<td>' . $payment['account'] . '</td>';
            echo '<td>' . $payment['customer'] . ($isMatch ? ' ✓' : '') . '</td>';
            echo '<td>' . $payment['pay_date'] . '</td>';
            echo '<td class="amount">KES ' . number_format($payment['amount_to_pay'], 2) . '</td>';
            echo '<td>' . $payment['reference'] . '</td>';
            echo '<td>' . $payment['remarks'] . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    }
    ?>

    <h3>🔍 Method 4: Check All Loans for This Borrower</h3>
    <?php
    $loansQuery = mysqli_query($link, "
        SELECT 
            id,
            baccount,
            amount,
            balance,
            status,
            application_date
        FROM loan_info 
        WHERE borrower = '$borrowerId'
        ORDER BY id DESC
    ");
    
    echo '<p><strong>Loans Found:</strong> ' . mysqli_num_rows($loansQuery) . '</p>';
    
    if (mysqli_num_rows($loansQuery) > 0) {
        echo '<table>';
        echo '<tr><th>Loan ID</th><th>Account</th><th>Amount</th><th>Balance</th><th>Status</th><th>Date</th><th>Payments</th></tr>';
        
        while ($loan = mysqli_fetch_assoc($loansQuery)) {
            // Count payments for this account
            $paymentsCountQuery = mysqli_query($link, "SELECT COUNT(*) as cnt, SUM(amount_to_pay) as total FROM payments WHERE account='" . $loan['baccount'] . "'");
            $paymentsCount = mysqli_fetch_assoc($paymentsCountQuery);
            
            $isCorrectAccount = ($loan['baccount'] == $correctAccount);
            
            echo '<tr ' . ($isCorrectAccount ? 'class="highlight"' : '') . '>';
            echo '<td>' . $loan['id'] . '</td>';
            echo '<td><strong>' . $loan['baccount'] . '</strong>' . ($isCorrectAccount ? ' ← CURRENT' : '') . '</td>';
            echo '<td class="amount">KES ' . number_format($loan['amount'], 2) . '</td>';
            echo '<td class="amount">KES ' . number_format($loan['balance'], 2) . '</td>';
            echo '<td>' . $loan['status'] . '</td>';
            echo '<td>' . $loan['application_date'] . '</td>';
            echo '<td>' . $paymentsCount['cnt'] . ' payments (KES ' . number_format($paymentsCount['total'], 2) . ')</td>';
            echo '</tr>';
        }
        echo '</table>';
    }
    ?>

    <h3>🔍 Method 5: Check Unknown Payments (Suspense Account)</h3>
    <?php
    $unknownQuery = mysqli_query($link, "
        SELECT * FROM unknown_payments 
        WHERE msisdn LIKE '%$borrowerPhone%' 
        OR paidby LIKE '%susan%' 
        OR paidby LIKE '%wangari%'
        ORDER BY paidon DESC
        LIMIT 10
    ");
    
    if ($unknownQuery && mysqli_num_rows($unknownQuery) > 0) {
        echo '<p><strong>Unknown Payments Found:</strong> ' . mysqli_num_rows($unknownQuery) . '</p>';
        echo '<table>';
        echo '<tr><th>ID</th><th>Amount</th><th>Paid By</th><th>Date</th><th>Phone</th><th>Reference</th><th>Notes</th></tr>';
        while ($unknown = mysqli_fetch_assoc($unknownQuery)) {
            echo '<tr>';
            echo '<td>' . $unknown['id'] . '</td>';
            echo '<td class="amount">KES ' . number_format($unknown['paidamt'], 2) . '</td>';
            echo '<td>' . $unknown['paidby'] . '</td>';
            echo '<td>' . $unknown['paidon'] . '</td>';
            echo '<td>' . $unknown['msisdn'] . '</td>';
            echo '<td>' . $unknown['reference'] . '</td>';
            echo '<td>' . $unknown['notes'] . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    } else {
        echo '<p>✓ No unknown payments found.</p>';
    }
    ?>

    <h3>📝 Diagnosis & Solution</h3>
    <div class="info">
        <h4>What We Found:</h4>
        <p>The payments table shows <strong>0 payments</strong> for account <code><?php echo $correctAccount; ?></code>, but the loan balance shows KES 24,500 has been paid.</p>
        
        <p><strong>Most Likely Causes:</strong></p>
        <ol>
            <li><strong>Wrong Account Number in Payments:</strong> Payments were recorded with a different account number (typo, old account, etc.)</li>
            <li><strong>Customer ID Mismatch:</strong> Payments have wrong customer ID</li>
            <li><strong>Database Corruption:</strong> Payments were deleted or moved</li>
            <li><strong>Multiple Loan Accounts:</strong> Borrower has multiple loans and payments went to wrong one</li>
        </ol>

        <?php if ($customerCount > 0): ?>
        <div class="success">
            <h4>✅ PAYMENTS FOUND!</h4>
            <p>Found <strong><?php echo $customerCount; ?> payments</strong> for this borrower (customer ID: <?php echo $borrowerId; ?>)</p>
            <p>Total Amount: <strong>KES <?php echo number_format($totalFound, 2); ?></strong></p>
            
            <?php if (count($wrongAccounts) > 0): ?>
            <p style="color: #dc3545;"><strong>⚠️ These payments are under the WRONG account number!</strong></p>
            <p><strong>Solution:</strong> We need to update the <code>account</code> field in the payments table to the correct value: <code><?php echo $correctAccount; ?></code></p>
            <form method="POST" action="fix_susan_account.php" style="margin-top: 20px;">
                <input type="hidden" name="borrower_id" value="<?php echo $borrowerId; ?>">
                <input type="hidden" name="correct_account" value="<?php echo $correctAccount; ?>">
                <button type="submit" class="btn" onclick="return confirm('This will update <?php echo $customerCount; ?> payment records. Are you sure?');">
                    🔧 Fix Account Numbers (Update <?php echo $customerCount; ?> Payments)
                </button>
            </form>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <a href="check_susan_payment.php" class="btn" style="background: #6c757d;">← Back to Payment Check</a>
</div>
</body>
</html>
