<?php
include "config/session.php";

if (!isset($_POST['borrower_id']) || !isset($_POST['correct_account'])) {
    die('Missing required parameters');
}

$borrowerId = mysqli_real_escape_string($link, $_POST['borrower_id']);
$correctAccount = mysqli_real_escape_string($link, $_POST['correct_account']);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Fix Susan's Account Numbers</title>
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
    <h2>🔧 Fixing Account Numbers for Susan Wangari</h2>

    <?php
    // Get all payments for this borrower
    $paymentsQuery = mysqli_query($link, "
        SELECT 
            id,
            account,
            pay_date,
            amount_to_pay,
            balance,
            reference
        FROM payments 
        WHERE customer = '$borrowerId'
        ORDER BY pay_date ASC
    ");

    $totalPayments = mysqli_num_rows($paymentsQuery);
    
    if ($totalPayments == 0) {
        echo '<div class="error">';
        echo '<h3>❌ No Payments Found</h3>';
        echo '<p>No payments found for borrower ID: ' . $borrowerId . '</p>';
        echo '</div>';
        echo '<a href="find_susan_payments.php" class="btn">← Back</a>';
        exit;
    }

    echo '<p>Found <strong>' . $totalPayments . ' payments</strong> to update.</p>';
    echo '<p>Updating account field from various values to: <code>' . $correctAccount . '</code></p>';

    // Update all payments
    $updateQuery = "UPDATE payments SET account = '$correctAccount' WHERE customer = '$borrowerId'";
    $result = mysqli_query($link, $updateQuery);

    if ($result) {
        $affectedRows = mysqli_affected_rows($link);
        
        echo '<div class="success">';
        echo '<h3>✅ Success!</h3>';
        echo '<p><strong>' . $affectedRows . ' payment records</strong> have been updated with the correct account number.</p>';
        echo '</div>';

        // Show the updated payments
        echo '<h3>Updated Payments:</h3>';
        $updatedQuery = mysqli_query($link, "
            SELECT 
                id,
                account,
                pay_date,
                amount_to_pay,
                balance,
                reference
            FROM payments 
            WHERE customer = '$borrowerId'
            ORDER BY pay_date ASC
        ");

        echo '<table>';
        echo '<tr>';
        echo '<th>Payment ID</th>';
        echo '<th>Account (NOW CORRECT)</th>';
        echo '<th>Date</th>';
        echo '<th>Amount</th>';
        echo '<th>Balance After</th>';
        echo '<th>Reference</th>';
        echo '</tr>';

        $totalPaid = 0;
        while ($payment = mysqli_fetch_assoc($updatedQuery)) {
            $totalPaid += $payment['amount_to_pay'];
            echo '<tr>';
            echo '<td>' . $payment['id'] . '</td>';
            echo '<td><strong>' . $payment['account'] . '</strong> ✓</td>';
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

        // Verify the loan balance
        $loanQuery = mysqli_query($link, "SELECT amount, balance FROM loan_info WHERE baccount='$correctAccount'");
        $loan = mysqli_fetch_assoc($loanQuery);
        
        $originalAmount = $loan['amount'];
        $currentBalance = $loan['balance'];
        $expectedBalance = $originalAmount - $totalPaid;

        echo '<h3>📊 Balance Verification:</h3>';
        echo '<table>';
        echo '<tr><td><strong>Original Loan Amount:</strong></td><td class="amount">KES ' . number_format($originalAmount, 2) . '</td></tr>';
        echo '<tr><td><strong>Total Paid:</strong></td><td class="amount">KES ' . number_format($totalPaid, 2) . '</td></tr>';
        echo '<tr><td><strong>Expected Balance:</strong></td><td class="amount">KES ' . number_format($expectedBalance, 2) . '</td></tr>';
        echo '<tr><td><strong>Current Balance in DB:</strong></td><td class="amount">KES ' . number_format($currentBalance, 2) . '</td></tr>';
        echo '</table>';

        if (abs($currentBalance - $expectedBalance) > 0.01) {
            echo '<div class="error">';
            echo '<h4>⚠️ Balance Still Incorrect</h4>';
            echo '<p>The loan balance needs to be updated to match the total paid.</p>';
            echo '<p>Run the balance fix script to correct this.</p>';
            echo '<a href="fix_all_balance_bugs.php" class="btn">🔧 Fix Balance</a>';
            echo '</div>';
        } else {
            echo '<div class="success">';
            echo '<h4>✅ Balance is Correct!</h4>';
            echo '</div>';
        }

    } else {
        echo '<div class="error">';
        echo '<h3>❌ Update Failed</h3>';
        echo '<p>Error: ' . mysqli_error($link) . '</p>';
        echo '</div>';
    }
    ?>

    <div style="margin: 30px 0; padding: 20px; background: #e7f3ff; border-radius: 5px;">
        <h3>✅ Next Steps:</h3>
        <ol>
            <li>Refresh the loan page for Susan Wangari</li>
            <li>Check that all 7 payments now appear in the Repayments tab</li>
            <li>Verify the balance is correct</li>
            <li>If balance is still wrong, run the balance fix script</li>
        </ol>
    </div>

    <a href="check_susan_payment.php" class="btn">🔍 Check Susan's Payments Again</a>
    <a href="find_balance_bugs.php" class="btn">📊 Run Balance Diagnostic</a>
    <a href="javascript:history.back()" class="btn" style="background: #6c757d;">← Back</a>
</div>
</body>
</html>
