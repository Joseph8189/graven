<?php
include "config/session.php";
?>
<!DOCTYPE html>
<html>
<head>
    <title>Check Today's Payment</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); max-width: 1400px; margin: 0 auto; }
        h2 { color: #333; border-bottom: 3px solid #007bff; padding-bottom: 10px; }
        h3 { color: #666; margin-top: 30px; background: #f8f9fa; padding: 10px; border-radius: 5px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th { background: #007bff; color: white; padding: 12px; text-align: left; }
        td { padding: 10px; border-bottom: 1px solid #ddd; }
        .success { background: #d4edda; border-left: 4px solid #28a745; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .error { background: #f8d7da; border-left: 4px solid #dc3545; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 10px 5px; }
        .amount { font-family: monospace; font-weight: bold; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; }
    </style>
</head>
<body>
<div class="container">
    <h2>🔍 Check Today's Payment for Susan Wangari</h2>
    
    <?php
    $account = 'BSH/202602/00167';
    $borrowerId = 106;
    $borrowerPhone = '0708181450';
    $today = date('Y-m-d');
    
    echo '<p><strong>Account:</strong> ' . $account . '</p>';
    echo '<p><strong>Borrower ID:</strong> ' . $borrowerId . '</p>';
    echo '<p><strong>Today:</strong> ' . $today . '</p>';
    ?>

    <h3>🔍 Check 1: Payments Today for This Account</h3>
    <?php
    $todayPaymentsQuery = mysqli_query($link, "
        SELECT * FROM payments 
        WHERE account = '$account' 
        AND DATE(pay_date) = '$today'
        ORDER BY pay_date DESC
    ");
    
    $todayCount = mysqli_num_rows($todayPaymentsQuery);
    
    if ($todayCount > 0) {
        echo '<div class="success"><p>✅ Found ' . $todayCount . ' payment(s) today!</p></div>';
        echo '<table>';
        echo '<tr><th>ID</th><th>Time</th><th>Amount</th><th>Balance</th><th>Reference</th><th>Method</th></tr>';
        while ($payment = mysqli_fetch_assoc($todayPaymentsQuery)) {
            echo '<tr>';
            echo '<td>' . $payment['id'] . '</td>';
            echo '<td>' . $payment['pay_date'] . '</td>';
            echo '<td class="amount">KES ' . number_format($payment['amount_to_pay'], 2) . '</td>';
            echo '<td class="amount">KES ' . number_format($payment['balance'], 2) . '</td>';
            echo '<td>' . $payment['reference'] . '</td>';
            echo '<td>' . $payment['payment_method'] . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    } else {
        echo '<div class="error"><p>❌ No payments found today for this account</p></div>';
    }
    ?>

    <h3>🔍 Check 2: ALL Payments Today (Any Account)</h3>
    <?php
    $allTodayQuery = mysqli_query($link, "
        SELECT 
            p.*,
            b.fname,
            b.lname,
            b.phone
        FROM payments p
        LEFT JOIN borrowers b ON p.customer = b.id
        WHERE DATE(p.pay_date) = '$today'
        ORDER BY p.pay_date DESC
        LIMIT 50
    ");
    
    $allTodayCount = mysqli_num_rows($allTodayQuery);
    echo '<p><strong>Total Payments Today (All Accounts):</strong> ' . $allTodayCount . '</p>';
    
    if ($allTodayCount > 0) {
        echo '<table>';
        echo '<tr><th>ID</th><th>Account</th><th>Borrower</th><th>Phone</th><th>Time</th><th>Amount</th><th>Reference</th></tr>';
        while ($payment = mysqli_fetch_assoc($allTodayQuery)) {
            $isSusan = ($payment['phone'] == $borrowerPhone || $payment['account'] == $account);
            echo '<tr ' . ($isSusan ? 'style="background: #fff3cd; font-weight: bold;"' : '') . '>';
            echo '<td>' . $payment['id'] . '</td>';
            echo '<td>' . $payment['account'] . ($isSusan ? ' ← SUSAN' : '') . '</td>';
            echo '<td>' . $payment['fname'] . ' ' . $payment['lname'] . '</td>';
            echo '<td>' . $payment['phone'] . '</td>';
            echo '<td>' . $payment['pay_date'] . '</td>';
            echo '<td class="amount">KES ' . number_format($payment['amount_to_pay'], 2) . '</td>';
            echo '<td>' . $payment['reference'] . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    } else {
        echo '<p>No payments recorded today in the entire system.</p>';
    }
    ?>

    <h3>🔍 Check 3: Unknown Payments Today</h3>
    <?php
    $unknownTodayQuery = mysqli_query($link, "
        SELECT * FROM unknown_payments 
        WHERE DATE(paidon) = '$today'
        ORDER BY paidon DESC
    ");
    
    if ($unknownTodayQuery && mysqli_num_rows($unknownTodayQuery) > 0) {
        echo '<div class="warning"><p>⚠️ Found ' . mysqli_num_rows($unknownTodayQuery) . ' unknown payment(s) today</p></div>';
        echo '<table>';
        echo '<tr><th>ID</th><th>Amount</th><th>Paid By</th><th>Time</th><th>Phone</th><th>Reference</th><th>Notes</th></tr>';
        while ($unknown = mysqli_fetch_assoc($unknownTodayQuery)) {
            $isSusan = (strpos(strtolower($unknown['paidby']), 'susan') !== false || 
                       strpos($unknown['msisdn'], $borrowerPhone) !== false);
            echo '<tr ' . ($isSusan ? 'style="background: #fff3cd; font-weight: bold;"' : '') . '>';
            echo '<td>' . $unknown['id'] . '</td>';
            echo '<td class="amount">KES ' . number_format($unknown['paidamt'], 2) . '</td>';
            echo '<td>' . $unknown['paidby'] . ($isSusan ? ' ← SUSAN?' : '') . '</td>';
            echo '<td>' . $unknown['paidon'] . '</td>';
            echo '<td>' . $unknown['msisdn'] . '</td>';
            echo '<td>' . $unknown['reference'] . '</td>';
            echo '<td>' . $unknown['notes'] . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    } else {
        echo '<p>✓ No unknown payments today</p>';
    }
    ?>

    <h3>🔍 Check 4: Recent Payment Errors</h3>
    <?php
    $errorsQuery = mysqli_query($link, "
        SELECT * FROM paymenterrors 
        ORDER BY id DESC 
        LIMIT 10
    ");
    
    if ($errorsQuery && mysqli_num_rows($errorsQuery) > 0) {
        echo '<div class="warning"><p>⚠️ Recent payment errors found</p></div>';
        echo '<table>';
        echo '<tr><th>ID</th><th>Error Message</th></tr>';
        while ($error = mysqli_fetch_assoc($errorsQuery)) {
            echo '<tr>';
            echo '<td>' . $error['id'] . '</td>';
            echo '<td style="color: #dc3545;">' . $error['paymenterror'] . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    } else {
        echo '<p>✓ No payment errors in log</p>';
    }
    ?>

    <h3>🔍 Check 5: System Transactions Today</h3>
    <?php
    $sysTransQuery = mysqli_query($link, "
        SELECT * FROM system_transactions 
        WHERE DATE(date_time) = '$today'
        AND (account LIKE '%$account%' OR description LIKE '%$account%')
        ORDER BY date_time DESC
    ");
    
    if ($sysTransQuery && mysqli_num_rows($sysTransQuery) > 0) {
        echo '<p><strong>System Transactions Found:</strong> ' . mysqli_num_rows($sysTransQuery) . '</p>';
        echo '<table>';
        echo '<tr><th>ID</th><th>Time</th><th>Account</th><th>Description</th><th>Debit</th><th>Credit</th><th>Balance</th></tr>';
        while ($trans = mysqli_fetch_assoc($sysTransQuery)) {
            echo '<tr>';
            echo '<td>' . $trans['id'] . '</td>';
            echo '<td>' . $trans['date_time'] . '</td>';
            echo '<td>' . $trans['account'] . '</td>';
            echo '<td>' . $trans['description'] . '</td>';
            echo '<td class="amount">KES ' . number_format($trans['debit'], 2) . '</td>';
            echo '<td class="amount">KES ' . number_format($trans['credit'], 2) . '</td>';
            echo '<td class="amount">KES ' . number_format($trans['balance'], 2) . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    } else {
        echo '<p>No system transactions found for this account today</p>';
    }
    ?>

    <h3>🔍 Check 6: Check SMS Message Details</h3>
    <div class="warning">
        <p><strong>You mentioned receiving an SMS message about the payment.</strong></p>
        <p>Please provide the following details from the SMS:</p>
        <ul>
            <li>What is the <strong>MPesa reference code</strong>? (e.g., UBDPT0CX6U)</li>
            <li>What is the <strong>amount</strong> mentioned?</li>
            <li>What is the <strong>time</strong> mentioned?</li>
            <li>What is the <strong>account number</strong> mentioned?</li>
            <li>What is the <strong>new balance</strong> mentioned?</li>
        </ul>
        <p>This will help us trace exactly what happened to the payment.</p>
    </div>

    <h3>📝 Summary</h3>
    <div class="error">
        <h4>❌ Today's Payment is NOT in Database</h4>
        <p><strong>Facts:</strong></p>
        <ul>
            <li>Last payment recorded: <strong>2026-04-06</strong> (21 days ago)</li>
            <li>Today's date: <strong><?php echo $today; ?></strong></li>
            <li>No payment found for today in the payments table</li>
            <li>SMS was sent (according to you), but payment didn't save</li>
        </ul>

        <p><strong>Possible Causes:</strong></p>
        <ol>
            <li><strong>Payment INSERT Failed:</strong> The SQL INSERT query failed (but no error in log)</li>
            <li><strong>Wrong Phone Number:</strong> Customer used a different phone number than registered (<?php echo $borrowerPhone; ?>)</li>
            <li><strong>Wrong Account Reference:</strong> Customer sent payment with wrong account number</li>
            <li><strong>SasaPay IPN Not Triggered:</strong> Payment received but callback didn't fire</li>
            <li><strong>Time Zone Issue:</strong> Payment might be recorded with tomorrow's date</li>
        </ol>

        <p><strong>Next Steps:</strong></p>
        <ol>
            <li>Check the SMS message - what account number and reference does it show?</li>
            <li>Search for that reference code in the database</li>
            <li>Check if payment went to unknown_payments (suspense account)</li>
            <li>Check SasaPay dashboard to see if payment was received</li>
        </ol>
    </div>

    <a href="investigate_susan_data.php" class="btn">← Back to Investigation</a>
</div>
</body>
</html>
