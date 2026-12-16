<?php
include "config/connect.php";

$account = 'BSH/202602/00170';

echo "<h2>Balance Diagnosis for Loan: $account</h2>";
echo "<hr>";

// Get loan info
$loan_query = mysqli_query($link, "SELECT * FROM loan_info WHERE baccount='$account'");
$loan = mysqli_fetch_assoc($loan_query);

echo "<h3>Loan Information</h3>";
echo "Loan ID: " . $loan['id'] . "<br>";
echo "Borrower ID: " . $loan['borrower'] . "<br>";
echo "Loan Amount: " . number_format($loan['amount'], 2) . "<br>";
echo "Balance in loan_info: <strong style='color:red;'>" . number_format($loan['balance'], 2) . "</strong><br>";
echo "<hr>";

// Get all payments
$payments_query = mysqli_query($link, "SELECT * FROM payments WHERE account='$account' ORDER BY id");
echo "<h3>Payment History</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Date</th><th>Amount Paid</th><th>Balance After</th><th>Difference</th></tr>";

$previous_balance = $loan['amount'];
$total_paid = 0;

while ($payment = mysqli_fetch_assoc($payments_query)) {
    $total_paid += $payment['amount_to_pay'];
    $expected_balance = $loan['amount'] - $total_paid;
    $difference = $expected_balance - $payment['balance'];
    
    $color = ($difference != 0) ? 'red' : 'green';
    
    echo "<tr>";
    echo "<td>" . $payment['id'] . "</td>";
    echo "<td>" . $payment['pay_date'] . "</td>";
    echo "<td>" . number_format($payment['amount_to_pay'], 2) . "</td>";
    echo "<td>" . number_format($payment['balance'], 2) . "</td>";
    echo "<td style='color:$color;'>" . number_format($difference, 2) . "</td>";
    echo "</tr>";
    
    $previous_balance = $payment['balance'];
}

echo "</table>";
echo "<hr>";

// Summary
echo "<h3>Summary</h3>";
echo "Loan Amount: " . number_format($loan['amount'], 2) . "<br>";
echo "Total Paid (sum of payments): <strong>" . number_format($total_paid, 2) . "</strong><br>";
echo "Expected Balance: <strong>" . number_format($loan['amount'] - $total_paid, 2) . "</strong><br>";
echo "Actual Balance in loan_info: <strong style='color:red;'>" . number_format($loan['balance'], 2) . "</strong><br>";
echo "Difference (Error): <strong style='color:red;'>" . number_format(($loan['amount'] - $total_paid) - $loan['balance'], 2) . "</strong><br>";
echo "<hr>";

// Get last payment balance
$last_payment_query = mysqli_query($link, "SELECT balance FROM payments WHERE account='$account' ORDER BY id DESC LIMIT 1");
$last_payment = mysqli_fetch_assoc($last_payment_query);

echo "<h3>Correct Balance</h3>";
echo "Last payment shows balance: <strong style='color:green;'>" . number_format($last_payment['balance'], 2) . "</strong><br>";
echo "loan_info shows balance: <strong style='color:red;'>" . number_format($loan['balance'], 2) . "</strong><br>";

if ($last_payment['balance'] != $loan['balance']) {
    echo "<p style='color:red;'><strong>MISMATCH DETECTED!</strong></p>";
    echo "<p>The loan_info table has the wrong balance. It should be " . number_format($last_payment['balance'], 2) . " but it shows " . number_format($loan['balance'], 2) . "</p>";
    
    echo "<h3>Fix This Issue</h3>";
    echo "<form method='POST'>";
    echo "<input type='hidden' name='account' value='$account'>";
    echo "<input type='hidden' name='correct_balance' value='" . $last_payment['balance'] . "'>";
    echo "<button type='submit' name='fix_balance' style='padding:10px 20px; background:green; color:white; border:none; cursor:pointer;'>Fix Balance Now</button>";
    echo "</form>";
} else {
    echo "<p style='color:green;'><strong>Balance is correct!</strong></p>";
}

// Handle fix
if (isset($_POST['fix_balance'])) {
    $account = $_POST['account'];
    $correct_balance = $_POST['correct_balance'];
    
    $update = mysqli_query($link, "UPDATE loan_info SET balance='$correct_balance' WHERE baccount='$account'");
    
    if ($update) {
        echo "<p style='color:green; padding:10px; background:#d4edda; border:1px solid green;'><strong>✓ Balance Fixed Successfully!</strong></p>";
        echo "<meta http-equiv='refresh' content='2'>";
    } else {
        echo "<p style='color:red;'><strong>✗ Failed to fix balance:</strong> " . mysqli_error($link) . "</p>";
    }
}

?>
