<?php
include "config/session.php";
?>
<!DOCTYPE html>
<html>
<head>
    <title>Investigate Susan's Data Corruption</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); max-width: 1400px; margin: 0 auto; }
        h2 { color: #333; border-bottom: 3px solid #dc3545; padding-bottom: 10px; }
        h3 { color: #666; margin-top: 30px; background: #f8f9fa; padding: 10px; border-radius: 5px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; font-size: 13px; }
        th { background: #dc3545; color: white; padding: 10px; text-align: left; }
        td { padding: 8px; border-bottom: 1px solid #ddd; }
        tr:hover { background: #f8f9fa; }
        .amount { font-family: monospace; font-weight: bold; }
        .success { background: #d4edda; border-left: 4px solid #28a745; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .error { background: #f8d7da; border-left: 4px solid #dc3545; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .btn { display: inline-block; padding: 10px 20px; background: #dc3545; color: white; text-decoration: none; border-radius: 5px; margin: 10px 5px; }
        .highlight { background: #fff3cd; font-weight: bold; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
    </style>
</head>
<body>
<div class="container">
    <h2>🔍 Deep Investigation: Susan Wangari Data Corruption</h2>

    <?php
    $account = 'BSH/202602/00167';
    ?>

    <h3>🔍 Step 1: Find the Loan by Account Number</h3>
    <?php
    $loanQuery = mysqli_query($link, "SELECT * FROM loan_info WHERE baccount='$account'");
    $loan = mysqli_fetch_assoc($loanQuery);
    
    if ($loan) {
        echo '<div class="success"><p>✅ Loan found in loan_info table</p></div>';
        echo '<table>';
        echo '<tr><th>Field</th><th>Value</th></tr>';
        foreach ($loan as $key => $value) {
            echo '<tr>';
            echo '<td><strong>' . $key . '</strong></td>';
            echo '<td>' . ($value ?? 'NULL') . '</td>';
            echo '</tr>';
        }
        echo '</table>';
        
        $loanBorrowerId = $loan['borrower'];
        echo '<p><strong>Borrower ID in loan_info:</strong> <code>' . $loanBorrowerId . '</code></p>';
    } else {
        echo '<div class="error"><p>❌ Loan NOT found with account: ' . $account . '</p></div>';
        exit;
    }
    ?>

    <h3>🔍 Step 2: Find the Borrower by ID from Loan</h3>
    <?php
    $borrowerQuery = mysqli_query($link, "SELECT * FROM borrowers WHERE id='$loanBorrowerId'");
    $borrower = mysqli_fetch_assoc($borrowerQuery);
    
    if ($borrower) {
        echo '<div class="success"><p>✅ Borrower found in borrowers table</p></div>';
        echo '<table>';
        echo '<tr><th>Field</th><th>Value</th></tr>';
        echo '<tr><td><strong>ID</strong></td><td>' . $borrower['id'] . '</td></tr>';
        echo '<tr><td><strong>Name</strong></td><td>' . $borrower['fname'] . ' ' . $borrower['lname'] . '</td></tr>';
        echo '<tr><td><strong>Phone</strong></td><td>' . $borrower['phone'] . '</td></tr>';
        echo '<tr><td><strong>Email</strong></td><td>' . $borrower['email'] . '</td></tr>';
        echo '<tr><td><strong>Status</strong></td><td>' . $borrower['status'] . '</td></tr>';
        echo '<tr><td><strong>Account</strong></td><td>' . $borrower['account'] . '</td></tr>';
        echo '</table>';
    } else {
        echo '<div class="error"><p>❌ Borrower NOT found with ID: ' . $loanBorrowerId . '</p></div>';
    }
    ?>

    <h3>🔍 Step 3: Search for "Susan Wangari" in Borrowers Table</h3>
    <?php
    $searchQuery = mysqli_query($link, "
        SELECT * FROM borrowers 
        WHERE (fname LIKE '%susan%' AND lname LIKE '%wangari%')
        OR phone = '0708181450'
        OR phone = '708181450'
        OR phone = '+254708181450'
    ");
    
    $searchCount = mysqli_num_rows($searchQuery);
    echo '<p><strong>Matching Borrowers Found:</strong> ' . $searchCount . '</p>';
    
    if ($searchCount > 0) {
        echo '<table>';
        echo '<tr><th>ID</th><th>Name</th><th>Phone</th><th>Email</th><th>Status</th><th>Account</th></tr>';
        while ($b = mysqli_fetch_assoc($searchQuery)) {
            $isMatch = ($b['id'] == $loanBorrowerId);
            echo '<tr ' . ($isMatch ? 'class="highlight"' : '') . '>';
            echo '<td>' . $b['id'] . ($isMatch ? ' ← LOAN' : '') . '</td>';
            echo '<td>' . $b['fname'] . ' ' . $b['lname'] . '</td>';
            echo '<td>' . $b['phone'] . '</td>';
            echo '<td>' . $b['email'] . '</td>';
            echo '<td>' . $b['status'] . '</td>';
            echo '<td>' . $b['account'] . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    }
    ?>

    <h3>🔍 Step 4: Find ALL Payments for This Loan Account</h3>
    <?php
    $paymentsQuery = mysqli_query($link, "
        SELECT * FROM payments 
        WHERE account='$account'
        ORDER BY pay_date DESC
    ");
    
    $paymentsCount = mysqli_num_rows($paymentsQuery);
    echo '<p><strong>Payments Found:</strong> ' . $paymentsCount . '</p>';
    
    if ($paymentsCount > 0) {
        echo '<div class="success"><p>✅ Payments FOUND for account ' . $account . '</p></div>';
        echo '<table>';
        echo '<tr><th>ID</th><th>Date</th><th>Customer ID</th><th>Amount</th><th>Balance</th><th>Reference</th><th>Method</th></tr>';
        
        $totalPaid = 0;
        $customerIds = [];
        
        while ($payment = mysqli_fetch_assoc($paymentsQuery)) {
            $totalPaid += $payment['amount_to_pay'];
            $customerIds[$payment['customer']] = ($customerIds[$payment['customer']] ?? 0) + 1;
            
            echo '<tr>';
            echo '<td>' . $payment['id'] . '</td>';
            echo '<td>' . $payment['pay_date'] . '</td>';
            echo '<td><strong>' . $payment['customer'] . '</strong></td>';
            echo '<td class="amount">KES ' . number_format($payment['amount_to_pay'], 2) . '</td>';
            echo '<td class="amount">KES ' . number_format($payment['balance'], 2) . '</td>';
            echo '<td>' . $payment['reference'] . '</td>';
            echo '<td>' . $payment['payment_method'] . '</td>';
            echo '</tr>';
        }
        
        echo '<tr style="background: #e7f3ff; font-weight: bold;">';
        echo '<td colspan="3">TOTAL</td>';
        echo '<td class="amount">KES ' . number_format($totalPaid, 2) . '</td>';
        echo '<td colspan="3"></td>';
        echo '</tr>';
        echo '</table>';
        
        echo '<h4>Customer IDs in Payments:</h4>';
        echo '<ul>';
        foreach ($customerIds as $custId => $count) {
            $isCorrect = ($custId == $loanBorrowerId);
            echo '<li><strong>Customer ID ' . $custId . ':</strong> ' . $count . ' payments';
            if ($isCorrect) {
                echo ' ✅ MATCHES LOAN';
            } else {
                echo ' ⚠️ DOES NOT MATCH LOAN (should be ' . $loanBorrowerId . ')';
            }
            echo '</li>';
        }
        echo '</ul>';
        
        // Check if customer IDs are wrong
        $wrongCustomerIds = array_filter(array_keys($customerIds), function($id) use ($loanBorrowerId) {
            return $id != $loanBorrowerId;
        });
        
        if (count($wrongCustomerIds) > 0) {
            echo '<div class="error">';
            echo '<h4>⚠️ PROBLEM FOUND: Wrong Customer IDs in Payments!</h4>';
            echo '<p>Some payments have incorrect customer IDs. They should all be: <code>' . $loanBorrowerId . '</code></p>';
            echo '<p><strong>Wrong Customer IDs:</strong> ' . implode(', ', $wrongCustomerIds) . '</p>';
            echo '<form method="POST" action="fix_customer_ids.php">';
            echo '<input type="hidden" name="account" value="' . $account . '">';
            echo '<input type="hidden" name="correct_customer_id" value="' . $loanBorrowerId . '">';
            echo '<button type="submit" class="btn">🔧 Fix Customer IDs in Payments</button>';
            echo '</form>';
            echo '</div>';
        }
        
    } else {
        echo '<div class="error"><p>❌ NO payments found for account ' . $account . '</p></div>';
    }
    ?>

    <h3>🔍 Step 5: Check for Orphaned Payments</h3>
    <p>Looking for payments where customer ID doesn't match any borrower...</p>
    <?php
    $orphanQuery = mysqli_query($link, "
        SELECT p.*, b.id as borrower_exists
        FROM payments p
        LEFT JOIN borrowers b ON p.customer = b.id
        WHERE p.account = '$account'
        AND b.id IS NULL
    ");
    
    $orphanCount = mysqli_num_rows($orphanQuery);
    
    if ($orphanCount > 0) {
        echo '<div class="warning">';
        echo '<p><strong>' . $orphanCount . ' orphaned payments</strong> found (customer ID doesn\'t exist in borrowers table)</p>';
        echo '</div>';
        
        echo '<table>';
        echo '<tr><th>Payment ID</th><th>Customer ID (INVALID)</th><th>Date</th><th>Amount</th></tr>';
        while ($orphan = mysqli_fetch_assoc($orphanQuery)) {
            echo '<tr>';
            echo '<td>' . $orphan['id'] . '</td>';
            echo '<td style="color: #dc3545;"><strong>' . $orphan['customer'] . '</strong> (doesn\'t exist)</td>';
            echo '<td>' . $orphan['pay_date'] . '</td>';
            echo '<td class="amount">KES ' . number_format($orphan['amount_to_pay'], 2) . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    } else {
        echo '<p>✓ No orphaned payments found.</p>';
    }
    ?>

    <h3>📊 Summary & Diagnosis</h3>
    <div class="warning">
        <h4>🔍 What We Found:</h4>
        <ul>
            <li><strong>Loan Account:</strong> <?php echo $account; ?> EXISTS in loan_info</li>
            <li><strong>Borrower ID in Loan:</strong> <?php echo $loanBorrowerId; ?></li>
            <li><strong>Borrower Record:</strong> <?php echo $borrower ? 'EXISTS' : 'MISSING'; ?></li>
            <li><strong>Payments for Account:</strong> <?php echo $paymentsCount; ?> found</li>
            <?php if ($paymentsCount > 0): ?>
            <li><strong>Total Paid:</strong> KES <?php echo number_format($totalPaid, 2); ?></li>
            <?php endif; ?>
        </ul>

        <?php if ($paymentsCount > 0 && count($wrongCustomerIds ?? []) > 0): ?>
        <h4 style="color: #dc3545;">⚠️ ROOT CAUSE IDENTIFIED:</h4>
        <p><strong>The payments exist but have WRONG customer IDs!</strong></p>
        <p>This is why the search by borrower ID (176) found nothing - the payments have different customer IDs.</p>
        <p><strong>Solution:</strong> Update all payment records to use the correct customer ID from the loan.</p>
        <?php elseif ($paymentsCount == 0): ?>
        <h4 style="color: #dc3545;">⚠️ CRITICAL ISSUE:</h4>
        <p><strong>NO payments exist for this account!</strong></p>
        <p>But the loan balance shows money has been paid. This suggests:</p>
        <ul>
            <li>Payments were deleted from the database</li>
            <li>Payments are under a completely different account number</li>
            <li>The balance was manually edited</li>
        </ul>
        <?php endif; ?>
    </div>

    <a href="find_susan_payments.php" class="btn" style="background: #6c757d;">← Back</a>
</div>
</body>
</html>
