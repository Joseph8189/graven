<?php
include "config/session.php";

if (!isset($_POST['account']) || !isset($_POST['correct_customer_id'])) {
    die('Missing required parameters');
}

$account = mysqli_real_escape_string($link, $_POST['account']);
$correctCustomerId = mysqli_real_escape_string($link, $_POST['correct_customer_id']);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Fix Customer IDs</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); max-width: 1200px; margin: 0 auto; }
        h2 { color: #333; border-bottom: 3px solid #28a745; padding-bottom: 10px; }
        .success { background: #d4edda; border-left: 4px solid #28a745; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .error { background: #f8d7da; border-left: 4px solid #dc3545; padding: 15px; margin: 20px 0; border-radius: 5px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th { background: #28a745; color: white; padding: 12px; text-align: left; }
        td { padding: 10px; border-bottom: 1px solid #ddd; }
        .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 10px 5px; }
        .amount { font-family: monospace; font-weight: bold; }
    </style>
</head>
<body>
<div class="container">
    <h2>🔧 Fixing Customer IDs in Payments</h2>

    <p><strong>Account:</strong> <?php echo $account; ?></p>
    <p><strong>Correct Customer ID:</strong> <?php echo $correctCustomerId; ?></p>

    <?php
    // Update all payments for this account to have the correct customer ID
    $updateQuery = "UPDATE payments SET customer = '$correctCustomerId' WHERE account = '$account'";
    $result = mysqli_query($link, $updateQuery);

    if ($result) {
        $affectedRows = mysqli_affected_rows($link);
        
        echo '<div class="success">';
        echo '<h3>✅ Success!</h3>';
        echo '<p><strong>' . $affectedRows . ' payment records</strong> have been updated with the correct customer ID.</p>';
        echo '</div>';

        // Show the updated payments
        $paymentsQuery = mysqli_query($link, "
            SELECT 
                id,
                customer,
                pay_date,
                amount_to_pay,
                balance,
                reference
            FROM payments 
            WHERE account = '$account'
            ORDER BY pay_date ASC
        ");

        echo '<h3>Updated Payments:</h3>';
        echo '<table>';
        echo '<tr>';
        echo '<th>Payment ID</th>';
        echo '<th>Customer ID (NOW CORRECT)</th>';
        echo '<th>Date</th>';
        echo '<th>Amount</th>';
        echo '<th>Balance After</th>';
        echo '<th>Reference</th>';
        echo '</tr>';

        $totalPaid = 0;
        while ($payment = mysqli_fetch_assoc($paymentsQuery)) {
            $totalPaid += $payment['amount_to_pay'];
            echo '<tr>';
            echo '<td>' . $payment['id'] . '</td>';
            echo '<td><strong>' . $payment['customer'] . '</strong> ✓</td>';
            echo '<td>' . $payment['pay_date'] . '</td>';
            echo '<td class="amount">KES ' . number_format($payment['amount_to_pay'], 2) . '</td>';
            echo '<td class="amount">KES ' . number_format($payment['balance'], 2) . '</td>';
            echo '<td>' . $payment['reference'] . '</td>';
            echo '</tr>';
        }

        echo '<tr style="background: #e7f3ff; font-weight: bold;">';
        echo '<td colspan="3">TOTAL PAID</td>';
        echo '<td class="amount">KES ' . number_format($totalPaid, 2) . '</td>';
        echo '<td colspan="2"></td>';
        echo '</tr>';
        echo '</table>';

    } else {
        echo '<div class="error">';
        echo '<h3>❌ Update Failed</h3>';
        echo '<p>Error: ' . mysqli_error($link) . '</p>';
        echo '</div>';
    }
    ?>

    <div style="margin: 30px 0; padding: 20px; background: #e7f3ff; border-radius: 5px;">
        <h3>✅ What Was Fixed:</h3>
        <p>All payment records for account <code><?php echo $account; ?></code> now have the correct customer ID: <code><?php echo $correctCustomerId; ?></code></p>
        <p>This means:</p>
        <ul>
            <li>✅ Payments will now show up when searching by borrower ID</li>
            <li>✅ The repayments tab should display all payments</li>
            <li>✅ Reports and queries will work correctly</li>
        </ul>
    </div>

    <a href="check_susan_payment.php" class="btn">🔍 Check Susan's Payments Again</a>
    <a href="investigate_susan_data.php" class="btn">📊 Run Investigation Again</a>
    <a href="javascript:history.back()" class="btn" style="background: #6c757d;">← Back</a>
</div>
</body>
</html>
