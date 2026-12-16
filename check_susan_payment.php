<?php
include "config/session.php";
?>
<!DOCTYPE html>
<html>
<head>
    <title>Check Susan's Payment</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); max-width: 1400px; margin: 0 auto; }
        h2 { color: #333; border-bottom: 3px solid #007bff; padding-bottom: 10px; }
        h3 { color: #666; margin-top: 30px; background: #f8f9fa; padding: 10px; border-radius: 5px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; font-size: 14px; }
        th { background: #007bff; color: white; padding: 12px; text-align: left; position: sticky; top: 0; }
        td { padding: 10px; border-bottom: 1px solid #ddd; }
        tr:hover { background: #f8f9fa; }
        .amount { font-family: monospace; font-weight: bold; }
        .success { background: #d4edda; border-left: 4px solid #28a745; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .error { background: #f8d7da; border-left: 4px solid #dc3545; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .info { background: #d1ecf1; border-left: 4px solid #17a2b8; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 10px 5px; }
        .btn:hover { background: #0056b3; }
        .highlight { background: #fff3cd; font-weight: bold; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
    </style>
</head>
<body>
<div class="container">
    <h2>🔍 Susan Wangari Payment Investigation</h2>
    <p><strong>Loan Account:</strong> BSH/202602/00167</p>
    <p><strong>Date:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>

    <?php
    $account = 'BSH/202602/00167';
    $today = date('Y-m-d');
    
    // Get loan info
    $loanQuery = mysqli_query($link, "SELECT * FROM loan_info WHERE baccount='$account'");
    $loan = mysqli_fetch_assoc($loanQuery);
    
    if (!$loan) {
        echo '<div class="error"><h3>❌ Loan Not Found</h3><p>No loan found with account: ' . $account . '</p></div>';
        exit;
    }
    
    $loanId = $loan['id'];
    $borrowerId = $loan['borrower'];
    $originalAmount = $loan['amount'];
    $currentBalance = $loan['balance'];
    
    // Get borrower info
    $borrowerQuery = mysqli_query($link, "SELECT * FROM borrowers WHERE id='$borrowerId'");
    $borrower = mysqli_fetch_assoc($borrowerQuery);
    $borrowerName = $borrower['fname'] . ' ' . $borrower['lname'];
    $borrowerPhone = $borrower['phone'];
    ?>

    <div class="info">
        <h3>📋 Loan Information</h3>
        <table style="background: white;">
            <tr><td><strong>Loan ID:</strong></td><td><?php echo $loanId; ?></td></tr>
            <tr><td><strong>Account:</strong></td><td><?php echo $account; ?></td></tr>
            <tr><td><strong>Borrower:</strong></td><td><?php echo $borrowerName; ?></td></tr>
            <tr><td><strong>Phone:</strong></td><td><?php echo $borrowerPhone; ?></td></tr>
            <tr><td><strong>Original Amount:</strong></td><td class="amount">KES <?php echo number_format($originalAmount, 2); ?></td></tr>
            <tr><td><strong>Current Balance:</strong></td><td class="amount">KES <?php echo number_format($currentBalance, 2); ?></td></tr>
        </table>
    </div>

    <h3>💰 ALL Payments in Database (payments table)</h3>
    <?php
    $allPaymentsQuery = mysqli_query($link, "
        SELECT 
            id,
            pay_date,
            amount_to_pay,
            balance,
            reference,
            payment_method,
            tid,
            tx_id,
            remarks
        FROM payments 
        WHERE account='$account' 
        ORDER BY pay_date DESC
    ");
    
    $totalPayments = mysqli_num_rows($allPaymentsQuery);
    $totalPaid = 0;
    ?>
    
    <p><strong>Total Payments Found:</strong> <?php echo $totalPayments; ?></p>
    
    <table>
        <tr>
            <th>ID</th>
            <th>Date</th>
            <th>Amount Paid</th>
            <th>Balance After</th>
            <th>Reference</th>
            <th>Method</th>
            <th>TX ID</th>
            <th>Remarks</th>
        </tr>
        <?php 
        $todayPayments = [];
        while ($payment = mysqli_fetch_assoc($allPaymentsQuery)): 
            $totalPaid += $payment['amount_to_pay'];
            $paymentDate = substr($payment['pay_date'], 0, 10);
            $isToday = ($paymentDate == $today);
            
            if ($isToday) {
                $todayPayments[] = $payment;
            }
        ?>
        <tr <?php if ($isToday) echo 'class="highlight"'; ?>>
            <td><?php echo $payment['id']; ?></td>
            <td><?php echo $payment['pay_date']; ?><?php if ($isToday) echo ' <strong>← TODAY</strong>'; ?></td>
            <td class="amount">KES <?php echo number_format($payment['amount_to_pay'], 2); ?></td>
            <td class="amount">KES <?php echo number_format($payment['balance'], 2); ?></td>
            <td><?php echo $payment['reference']; ?></td>
            <td><?php echo $payment['payment_method']; ?></td>
            <td><?php echo $payment['tx_id']; ?></td>
            <td><?php echo $payment['remarks']; ?></td>
        </tr>
        <?php endwhile; ?>
        <tr style="background: #e7f3ff; font-weight: bold;">
            <td colspan="2">TOTAL PAID</td>
            <td class="amount">KES <?php echo number_format($totalPaid, 2); ?></td>
            <td colspan="5"></td>
        </tr>
    </table>

    <?php if (count($todayPayments) > 0): ?>
    <div class="success">
        <h3>✅ Payment(s) Found for Today (<?php echo $today; ?>)</h3>
        <p><strong><?php echo count($todayPayments); ?> payment(s)</strong> were made today and ARE in the database.</p>
        <?php foreach ($todayPayments as $payment): ?>
        <ul>
            <li><strong>Amount:</strong> KES <?php echo number_format($payment['amount_to_pay'], 2); ?></li>
            <li><strong>Time:</strong> <?php echo $payment['pay_date']; ?></li>
            <li><strong>Reference:</strong> <?php echo $payment['reference']; ?></li>
            <li><strong>Balance After:</strong> KES <?php echo number_format($payment['balance'], 2); ?></li>
        </ul>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="warning">
        <h3>⚠️ No Payments Found for Today</h3>
        <p>No payments were recorded today (<?php echo $today; ?>) for this loan account.</p>
        <p>The payment might be:</p>
        <ul>
            <li>Still being processed</li>
            <li>Recorded under a different date/time</li>
            <li>Failed to insert into the database</li>
            <li>Recorded under a different account number</li>
        </ul>
    </div>
    <?php endif; ?>

    <h3>📊 Balance Calculation Check</h3>
    <?php
    $expectedBalance = $originalAmount - $totalPaid;
    $balanceMatch = abs($currentBalance - $expectedBalance) < 0.01;
    ?>
    <table>
        <tr>
            <td><strong>Original Loan Amount:</strong></td>
            <td class="amount">KES <?php echo number_format($originalAmount, 2); ?></td>
        </tr>
        <tr>
            <td><strong>Total Paid (from payments table):</strong></td>
            <td class="amount">KES <?php echo number_format($totalPaid, 2); ?></td>
        </tr>
        <tr>
            <td><strong>Expected Balance (Amount - Paid):</strong></td>
            <td class="amount">KES <?php echo number_format($expectedBalance, 2); ?></td>
        </tr>
        <tr style="background: <?php echo $balanceMatch ? '#d4edda' : '#f8d7da'; ?>;">
            <td><strong>Actual Balance (loan_info.balance):</strong></td>
            <td class="amount">KES <?php echo number_format($currentBalance, 2); ?></td>
        </tr>
        <tr>
            <td><strong>Difference:</strong></td>
            <td class="amount" style="color: <?php echo $balanceMatch ? '#28a745' : '#dc3545'; ?>;">
                KES <?php echo number_format(abs($currentBalance - $expectedBalance), 2); ?>
                <?php if ($balanceMatch): ?>
                    ✓ CORRECT
                <?php else: ?>
                    ✗ INCORRECT
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <h3>📱 Check SMS/Messages Table</h3>
    <?php
    // Check if there's a messages/SMS table
    $tablesQuery = mysqli_query($link, "SHOW TABLES LIKE '%message%' OR SHOW TABLES LIKE '%sms%'");
    if (mysqli_num_rows($tablesQuery) > 0) {
        echo '<p>Checking for SMS records...</p>';
        // Try to find SMS records for today
        $smsQuery = mysqli_query($link, "
            SELECT * FROM messages 
            WHERE message LIKE '%$account%' 
            AND DATE(created_at) = '$today'
            ORDER BY created_at DESC
            LIMIT 5
        ");
        
        if ($smsQuery && mysqli_num_rows($smsQuery) > 0) {
            echo '<table>';
            echo '<tr><th>Time</th><th>Message</th></tr>';
            while ($sms = mysqli_fetch_assoc($smsQuery)) {
                echo '<tr>';
                echo '<td>' . $sms['created_at'] . '</td>';
                echo '<td>' . $sms['message'] . '</td>';
                echo '</tr>';
            }
            echo '</table>';
        } else {
            echo '<p>No SMS messages found for today.</p>';
        }
    }
    ?>

    <h3>🔍 Check Recent Payments (Last 24 Hours)</h3>
    <?php
    $yesterday = date('Y-m-d H:i:s', strtotime('-24 hours'));
    $recentQuery = mysqli_query($link, "
        SELECT 
            pay_date,
            amount_to_pay,
            balance,
            reference,
            remarks
        FROM payments 
        WHERE account='$account' 
        AND pay_date >= '$yesterday'
        ORDER BY pay_date DESC
    ");
    
    $recentCount = mysqli_num_rows($recentQuery);
    ?>
    
    <p><strong>Payments in Last 24 Hours:</strong> <?php echo $recentCount; ?></p>
    
    <?php if ($recentCount > 0): ?>
    <table>
        <tr>
            <th>Date/Time</th>
            <th>Amount</th>
            <th>Balance After</th>
            <th>Reference</th>
            <th>Remarks</th>
        </tr>
        <?php while ($recent = mysqli_fetch_assoc($recentQuery)): ?>
        <tr>
            <td><?php echo $recent['pay_date']; ?></td>
            <td class="amount">KES <?php echo number_format($recent['amount_to_pay'], 2); ?></td>
            <td class="amount">KES <?php echo number_format($recent['balance'], 2); ?></td>
            <td><?php echo $recent['reference']; ?></td>
            <td><?php echo $recent['remarks']; ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
    <?php else: ?>
    <div class="warning">
        <p>No payments found in the last 24 hours for this account.</p>
    </div>
    <?php endif; ?>

    <h3>🔍 Check Payment Errors Table</h3>
    <?php
    $errorQuery = mysqli_query($link, "
        SELECT * FROM paymenterrors 
        ORDER BY id DESC 
        LIMIT 10
    ");
    
    if ($errorQuery && mysqli_num_rows($errorQuery) > 0) {
        echo '<p><strong>Recent Payment Errors:</strong></p>';
        echo '<table>';
        echo '<tr><th>ID</th><th>Error Message</th></tr>';
        while ($error = mysqli_fetch_assoc($errorQuery)) {
            echo '<tr>';
            echo '<td>' . $error['id'] . '</td>';
            echo '<td style="color: #dc3545;">' . $error['paymenterror'] . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    } else {
        echo '<div class="success"><p>✓ No payment errors found in the error log.</p></div>';
    }
    ?>

    <h3>📝 Summary & Diagnosis</h3>
    <div class="info">
        <?php if (count($todayPayments) > 0): ?>
            <p><strong>✅ PAYMENT IS IN DATABASE</strong></p>
            <p>The payment from today IS recorded in the <code>payments</code> table, but it's NOT showing in the repayments view on the loan page.</p>
            <p><strong>Possible Causes:</strong></p>
            <ul>
                <li><strong>Cache Issue:</strong> The page might be showing cached data. Try refreshing with Ctrl+F5</li>
                <li><strong>Date Filter:</strong> The repayments view might have a date filter that's excluding today's payment</li>
                <li><strong>Query Issue:</strong> The SQL query that loads the repayments table might have a WHERE clause that's filtering out this payment</li>
                <li><strong>Payment Method Filter:</strong> The view might be filtering by payment method</li>
            </ul>
            <p><strong>Next Steps:</strong></p>
            <ol>
                <li>Hard refresh the loan page (Ctrl+F5 or Cmd+Shift+R)</li>
                <li>Check if there's a date range filter on the repayments tab</li>
                <li>Check the SQL query in the repayments view code</li>
            </ol>
        <?php else: ?>
            <p><strong>❌ PAYMENT NOT IN DATABASE</strong></p>
            <p>No payment was recorded today for this loan account.</p>
            <p><strong>Possible Causes:</strong></p>
            <ul>
                <li><strong>Payment Failed:</strong> The INSERT query failed (check error log above)</li>
                <li><strong>Wrong Account:</strong> Payment was recorded under a different account number</li>
                <li><strong>Still Processing:</strong> Payment is still being processed by SasaPay</li>
                <li><strong>Time Zone Issue:</strong> Payment might be recorded with tomorrow's date</li>
            </ul>
            <p><strong>Next Steps:</strong></p>
            <ol>
                <li>Check the SMS message - what account number does it show?</li>
                <li>Check if payment is in <code>unknown_payments</code> table (suspense account)</li>
                <li>Check SasaPay IPN logs</li>
                <li>Verify the phone number used matches the borrower's phone</li>
            </ol>
        <?php endif; ?>
    </div>

    <a href="find_balance_bugs.php" class="btn">🔍 Run Balance Diagnostic</a>
    <a href="diagnose_payment_error.php" class="btn">📊 Payment Error Diagnostic</a>
    <a href="javascript:history.back()" class="btn" style="background: #6c757d;">← Back</a>
</div>
</body>
</html>
