<?php
include "config/connect.php";

$account = 'BSH/202602/00170';
$customer = '102';
$amount_paid_today = 1000; // Test payment

echo "<h2>Payment Simulation for Loan: $account</h2>";
echo "<hr>";

// Get current loan info
$loan_info = mysqli_fetch_assoc(mysqli_query($link, "SELECT id, balance, amount FROM loan_info WHERE baccount='$account'"));
$lnAmt = $loan_info['amount'];
$currentBalance = $loan_info['balance'];
$loanId = $loan_info['id'];

echo "<h3>Current State</h3>";
echo "Loan Amount: " . number_format($lnAmt, 2) . "<br>";
echo "Current Balance in loan_info: " . number_format($currentBalance, 2) . "<br>";
echo "<hr>";

// Get total paid so far
$get = mysqli_fetch_assoc(mysqli_query($link, "SELECT SUM(amount_to_pay) as amttopay FROM payments WHERE account='$account' AND customer='$customer'"));
$totalPaid = $get['amttopay'];

if ($totalPaid == NULL) {
    $totalPaid = 0;
}

echo "<h3>Payment Calculation</h3>";
echo "Total Paid (from payments table): " . number_format($totalPaid, 2) . "<br>";
echo "New Payment Amount: " . number_format($amount_paid_today, 2) . "<br>";
echo "<hr>";

// Calculate new balance using the CURRENT method
$accountBalance_current = $lnAmt - $totalPaid - $amount_paid_today;

echo "<h3>Balance Calculation (Current Method)</h3>";
echo "Formula: Loan Amount - Total Paid - New Payment<br>";
echo "Calculation: " . number_format($lnAmt, 2) . " - " . number_format($totalPaid, 2) . " - " . number_format($amount_paid_today, 2) . "<br>";
echo "<strong>Result: " . number_format($accountBalance_current, 2) . "</strong><br>";
echo "<hr>";

// Get the last payment balance
$last_payment = mysqli_fetch_assoc(mysqli_query($link, "SELECT balance FROM payments WHERE account='$account' ORDER BY id DESC LIMIT 1"));
$last_balance = $last_payment['balance'];

echo "<h3>Alternative Calculation (Using Last Payment Balance)</h3>";
echo "Last Payment Balance: " . number_format($last_balance, 2) . "<br>";
echo "New Payment Amount: " . number_format($amount_paid_today, 2) . "<br>";
$accountBalance_alternative = $last_balance - $amount_paid_today;
echo "Formula: Last Balance - New Payment<br>";
echo "<strong>Result: " . number_format($accountBalance_alternative, 2) . "</strong><br>";
echo "<hr>";

echo "<h3>Comparison</h3>";
echo "Current Method Result: " . number_format($accountBalance_current, 2) . "<br>";
echo "Alternative Method Result: " . number_format($accountBalance_alternative, 2) . "<br>";

if ($accountBalance_current == $accountBalance_alternative) {
    echo "<p style='color:green;'><strong>✓ Both methods give the same result!</strong></p>";
} else {
    echo "<p style='color:red;'><strong>✗ Methods give different results!</strong></p>";
    echo "Difference: " . number_format(abs($accountBalance_current - $accountBalance_alternative), 2) . "<br>";
}

echo "<hr>";
echo "<h3>Simulate Payment</h3>";

if (isset($_POST['simulate'])) {
    $tid = 'Loan=21319580';
    $pay_date = date('Y-m-d H:i:s');
    $remarks = 'Test Payment - Simulation';
    $paymentMethod = '02';
    $reference = 'TEST' . rand(1000, 9999);
    $txID = 'SIM' . rand(100000, 999999);
    $gl_code = '13006';
    
    // Insert payment
    $insert = mysqli_query($link, "INSERT INTO payments(tid, account, balance, customer, loan, pay_date, amount_to_pay, remarks, payment_method, reference, tr_id, gl_code) 
                                    VALUES('$tid', '$account', '$accountBalance_current', '$customer', '$lnAmt', '$pay_date', '$amount_paid_today', '$remarks', '$paymentMethod', '$reference', '$txID', '$gl_code')");
    
    if ($insert) {
        echo "<p style='color:green;'>✓ Payment inserted successfully!</p>";
        
        // Update loan_info
        $update = mysqli_query($link, "UPDATE loan_info SET balance='$accountBalance_current' WHERE baccount='$account'");
        
        if ($update) {
            echo "<p style='color:green;'>✓ Loan balance updated successfully!</p>";
            echo "<p><strong>New Balance: " . number_format($accountBalance_current, 2) . "</strong></p>";
            echo "<meta http-equiv='refresh' content='2'>";
        } else {
            echo "<p style='color:red;'>✗ Failed to update loan balance: " . mysqli_error($link) . "</p>";
        }
    } else {
        echo "<p style='color:red;'>✗ Failed to insert payment: " . mysqli_error($link) . "</p>";
    }
} else {
    echo "<form method='POST'>";
    echo "<p>This will add a test payment of " . number_format($amount_paid_today, 2) . " to the loan.</p>";
    echo "<button type='submit' name='simulate' style='padding:10px 20px; background:blue; color:white; border:none; cursor:pointer;'>Simulate Payment</button>";
    echo "</form>";
}

?>
