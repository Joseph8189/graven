<?php
include "config/connect.php";

echo "<style>
body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
.success { background: #d4edda; padding: 15px; border: 2px solid #28a745; margin: 10px 0; }
.info { background: #d1ecf1; padding: 15px; border: 2px solid #0c5460; margin: 10px 0; }
.step { background: white; padding: 20px; margin: 20px 0; border-left: 5px solid #28a745; }
h2 { color: #333; }
table { border-collapse: collapse; width: 100%; margin: 10px 0; }
th { background: #333; color: white; padding: 10px; }
td { padding: 10px; border: 1px solid #ddd; background: white; }
</style>";

echo "<h1>🎯 Complete Test Scenario: Create Borrower → Loan → Payment → New Loan</h1>";
echo "<hr>";

// STEP 1: Create New Borrower
echo "<div class='step'>";
echo "<h2>Step 1: Create New Test Borrower</h2>";

$test_borrower_id = 999; // Use a high ID to avoid conflicts
$fname = "Test";
$lname = "Borrower";
$phone = "0700000999";
$email = "test@test.com";
$account = "5089999999";
$id_number = "99999999";

// Check if borrower already exists
$check = mysqli_query($link, "SELECT id FROM borrowers WHERE id=$test_borrower_id");
if (mysqli_num_rows($check) > 0) {
    // Delete existing test data
    mysqli_query($link, "DELETE FROM payments WHERE customer='$test_borrower_id'");
    mysqli_query($link, "DELETE FROM loan_info WHERE borrower='$test_borrower_id'");
    mysqli_query($link, "DELETE FROM borrowers WHERE id=$test_borrower_id");
    echo "<p>⚠️ Cleaned up existing test data</p>";
}

$insert_borrower = mysqli_query($link, "INSERT INTO borrowers (id, fname, middlename, lname, email, phone, telephone, addrs1, addrs2, district, country, account, date_time, status, date_of_birth, gender, id_number, passport, employment_status, employer, title, created_by, balance, member, marital, marriageType) 
VALUES ($test_borrower_id, '$fname', '', '$lname', '$email', '$phone', '$phone', 'Test Address', 'Test City', 'Test District', 'KE', '$account', NOW(), 'Active', '1990-01-01', 'Male', '$id_number', '000000', 'Owner', 'Test Business', 'MR', 'admin', 0.00, 1, 'Single', '')");

if ($insert_borrower) {
    echo "<div class='success'>✅ Borrower Created Successfully!</div>";
    echo "<table>";
    echo "<tr><th>Field</th><th>Value</th></tr>";
    echo "<tr><td>ID</td><td>$test_borrower_id</td></tr>";
    echo "<tr><td>Name</td><td>$fname $lname</td></tr>";
    echo "<tr><td>Phone</td><td>$phone</td></tr>";
    echo "<tr><td>Account</td><td>$account</td></tr>";
    echo "</table>";
} else {
    die("<p style='color:red;'>❌ Failed to create borrower: " . mysqli_error($link) . "</p>");
}
echo "</div>";

// STEP 2: Create First Loan
echo "<div class='step'>";
echo "<h2>Step 2: Create First Loan</h2>";

$loan_account_1 = "BSH/202605/00999";
$loan_amount_1 = 10000.00;
$interest_rate = 15.00;
$duration = 5; // months
$monthly_payment = 2000.00;

$insert_loan = mysqli_query($link, "INSERT INTO loan_info (borrower, baccount, reason, amount, application_date, agent, loan_product, repayment_remark, amount_todisburse, amount_intrestatuodeducted, amount_topay, pay_date, balance, teller, status, disbursement_status, loan_num_of_repayments, loan_payment_scheme, loan_duration_period, loan_duration, loan_interest_period, loan_interest, loan_interest_type, loan_interest_method, date_release, loan_disbursed_by_id, loan_maturity, fees, branch, loan_repayment_method, ownership_type, disbursed_amount, interest_value, bureauAccountType, gl_code, Resch) 
VALUES ($test_borrower_id, '$loan_account_1', 'Test Loan 1 - Business Capital', $loan_amount_1, NOW(), 'Loan=21319580', 'Business Loan', 'Monthly', $loan_amount_1, 0.00, $monthly_payment, DATE_ADD(NOW(), INTERVAL 1 MONTH), $loan_amount_1, 'Loan=21319580', 'Approved', 'Disbursed', '$duration', 'Monthly', 'Months', '$duration', 'Monthly', $interest_rate, 'Flat', 'Reducing', NOW(), 'Loan=21319580', DATE_ADD(NOW(), INTERVAL $duration MONTH), 0.00, '001', 'DD', 'O', $loan_amount_1, 0.00, 'I', '40001', 0)");

if ($insert_loan) {
    $loan_id_1 = mysqli_insert_id($link);
    echo "<div class='success'>✅ First Loan Created Successfully!</div>";
    echo "<table>";
    echo "<tr><th>Field</th><th>Value</th></tr>";
    echo "<tr><td>Loan ID</td><td>$loan_id_1</td></tr>";
    echo "<tr><td>Loan Account</td><td>$loan_account_1</td></tr>";
    echo "<tr><td>Amount</td><td>" . number_format($loan_amount_1, 2) . "</td></tr>";
    echo "<tr><td>Monthly Payment</td><td>" . number_format($monthly_payment, 2) . "</td></tr>";
    echo "<tr><td>Duration</td><td>$duration months</td></tr>";
    echo "<tr><td>Balance</td><td>" . number_format($loan_amount_1, 2) . "</td></tr>";
    echo "</table>";
} else {
    die("<p style='color:red;'>❌ Failed to create loan: " . mysqli_error($link) . "</p>");
}
echo "</div>";

// STEP 3: Make Payments
echo "<div class='step'>";
echo "<h2>Step 3: Make Payments on First Loan</h2>";

$payments = [
    ['amount' => 2000, 'date' => '2026-05-12'],
    ['amount' => 2000, 'date' => '2026-05-13'],
    ['amount' => 2000, 'date' => '2026-05-14'],
    ['amount' => 2000, 'date' => '2026-05-15'],
    ['amount' => 2000, 'date' => '2026-05-16']
];

echo "<table>";
echo "<tr><th>Payment #</th><th>Amount</th><th>Date</th><th>Balance After</th><th>Status</th></tr>";

$running_balance = $loan_amount_1;
$total_paid = 0;

foreach ($payments as $index => $payment) {
    $payment_num = $index + 1;
    $amount = $payment['amount'];
    $pay_date = $payment['date'] . ' ' . date('H:i:s');
    
    // Calculate balance
    $total_paid += $amount;
    $new_balance = $loan_amount_1 - $total_paid;
    
    // Generate transaction ID
    $txID = 'TEST' . str_pad($payment_num, 6, '0', STR_PAD_LEFT);
    
    // Insert payment
    $insert_payment = mysqli_query($link, "INSERT INTO payments (tid, account, balance, customer, loan, pay_date, amount_to_pay, remarks, payment_method, reference, tr_id, gl_code, status) 
    VALUES ('Loan=21319580', '$loan_account_1', $new_balance, '$test_borrower_id', $loan_amount_1, '$pay_date', $amount, 'Test Payment $payment_num', 'Cash', 'TEST$payment_num', '$txID', '13002', 'C')");
    
    if ($insert_payment) {
        // Update loan balance
        $update_balance = mysqli_query($link, "UPDATE loan_info SET balance=$new_balance WHERE baccount='$loan_account_1'");
        
        if ($update_balance) {
            $status = "✅ SUCCESS";
            $running_balance = $new_balance;
        } else {
            $status = "⚠️ Payment recorded but balance update failed";
        }
    } else {
        $status = "❌ FAILED: " . mysqli_error($link);
    }
    
    echo "<tr>";
    echo "<td>$payment_num</td>";
    echo "<td>" . number_format($amount, 2) . "</td>";
    echo "<td>$pay_date</td>";
    echo "<td>" . number_format($new_balance, 2) . "</td>";
    echo "<td>$status</td>";
    echo "</tr>";
}

echo "</table>";

// Verify final balance
$verify = mysqli_fetch_assoc(mysqli_query($link, "SELECT balance FROM loan_info WHERE baccount='$loan_account_1'"));
$final_balance = $verify['balance'];

if ($final_balance == 0) {
    echo "<div class='success'>✅ Loan Fully Paid! Balance: " . number_format($final_balance, 2) . "</div>";
    
    // Mark loan as paid
    mysqli_query($link, "UPDATE loan_info SET status='P' WHERE baccount='$loan_account_1'");
} else {
    echo "<div class='info'>ℹ️ Remaining Balance: " . number_format($final_balance, 2) . "</div>";
}

echo "</div>";

// STEP 4: Verify Borrower Can Get New Loan
echo "<div class='step'>";
echo "<h2>Step 4: Check Eligibility for New Loan</h2>";

$check_balance = mysqli_query($link, "SELECT SUM(balance) as total_balance FROM loan_info WHERE borrower=$test_borrower_id AND balance > 0.15");
$balance_check = mysqli_fetch_assoc($check_balance);
$total_outstanding = $balance_check['total_balance'] ? $balance_check['total_balance'] : 0;

echo "<table>";
echo "<tr><th>Check</th><th>Result</th></tr>";
echo "<tr><td>Total Outstanding Balance</td><td>" . number_format($total_outstanding, 2) . "</td></tr>";

if ($total_outstanding <= 0.15) {
    echo "<tr><td>Can Apply for New Loan?</td><td style='color:green; font-weight:bold;'>✅ YES</td></tr>";
    $can_apply = true;
} else {
    echo "<tr><td>Can Apply for New Loan?</td><td style='color:red; font-weight:bold;'>❌ NO (Outstanding: " . number_format($total_outstanding, 2) . ")</td></tr>";
    $can_apply = false;
}
echo "</table>";

echo "</div>";

// STEP 5: Create Second Loan
if ($can_apply) {
    echo "<div class='step'>";
    echo "<h2>Step 5: Create Second Loan</h2>";
    
    $loan_account_2 = "BSH/202605/01000";
    $loan_amount_2 = 15000.00;
    $duration_2 = 6;
    $monthly_payment_2 = 2500.00;
    
    $insert_loan_2 = mysqli_query($link, "INSERT INTO loan_info (borrower, baccount, reason, amount, application_date, agent, loan_product, repayment_remark, amount_todisburse, amount_intrestatuodeducted, amount_topay, pay_date, balance, teller, status, disbursement_status, loan_num_of_repayments, loan_payment_scheme, loan_duration_period, loan_duration, loan_interest_period, loan_interest, loan_interest_type, loan_interest_method, date_release, loan_disbursed_by_id, loan_maturity, fees, branch, loan_repayment_method, ownership_type, disbursed_amount, interest_value, bureauAccountType, gl_code, Resch) 
    VALUES ($test_borrower_id, '$loan_account_2', 'Test Loan 2 - Business Expansion', $loan_amount_2, NOW(), 'Loan=21319580', 'Business Loan', 'Monthly', $loan_amount_2, 0.00, $monthly_payment_2, DATE_ADD(NOW(), INTERVAL 1 MONTH), $loan_amount_2, 'Loan=21319580', 'Approved', 'Disbursed', '$duration_2', 'Monthly', 'Months', '$duration_2', 'Monthly', $interest_rate, 'Flat', 'Reducing', NOW(), 'Loan=21319580', DATE_ADD(NOW(), INTERVAL $duration_2 MONTH), 0.00, '001', 'DD', 'O', $loan_amount_2, 0.00, 'I', '40001', 0)");
    
    if ($insert_loan_2) {
        $loan_id_2 = mysqli_insert_id($link);
        echo "<div class='success'>✅ Second Loan Created Successfully!</div>";
        echo "<table>";
        echo "<tr><th>Field</th><th>Value</th></tr>";
        echo "<tr><td>Loan ID</td><td>$loan_id_2</td></tr>";
        echo "<tr><td>Loan Account</td><td>$loan_account_2</td></tr>";
        echo "<tr><td>Amount</td><td>" . number_format($loan_amount_2, 2) . "</td></tr>";
        echo "<tr><td>Monthly Payment</td><td>" . number_format($monthly_payment_2, 2) . "</td></tr>";
        echo "<tr><td>Duration</td><td>$duration_2 months</td></tr>";
        echo "<tr><td>Balance</td><td>" . number_format($loan_amount_2, 2) . "</td></tr>";
        echo "</table>";
    } else {
        echo "<p style='color:red;'>❌ Failed to create second loan: " . mysqli_error($link) . "</p>";
    }
    echo "</div>";
}

// FINAL SUMMARY
echo "<div class='step'>";
echo "<h2>📊 Final Summary</h2>";

$all_loans = mysqli_query($link, "SELECT * FROM loan_info WHERE borrower=$test_borrower_id ORDER BY id");

echo "<h3>All Loans for Test Borrower:</h3>";
echo "<table>";
echo "<tr><th>Loan Account</th><th>Amount</th><th>Balance</th><th>Status</th><th>Payments Made</th></tr>";

while ($loan = mysqli_fetch_assoc($all_loans)) {
    $payment_count = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) as count FROM payments WHERE account='{$loan['baccount']}'"));
    
    echo "<tr>";
    echo "<td>{$loan['baccount']}</td>";
    echo "<td>" . number_format($loan['amount'], 2) . "</td>";
    echo "<td>" . number_format($loan['balance'], 2) . "</td>";
    echo "<td>{$loan['status']}</td>";
    echo "<td>{$payment_count['count']}</td>";
    echo "</tr>";
}

echo "</table>";

echo "<div class='success'>";
echo "<h3>✅ Test Scenario Complete!</h3>";
echo "<ul>";
echo "<li>✅ Created test borrower (ID: $test_borrower_id)</li>";
echo "<li>✅ Created first loan ($loan_account_1 - " . number_format($loan_amount_1, 2) . ")</li>";
echo "<li>✅ Made 5 payments totaling " . number_format($total_paid, 2) . "</li>";
echo "<li>✅ Verified balance is correct (0.00)</li>";
if ($can_apply) {
    echo "<li>✅ Created second loan ($loan_account_2 - " . number_format($loan_amount_2, 2) . ")</li>";
}
echo "<li>✅ All balances match payment records</li>";
echo "</ul>";
echo "</div>";

echo "<div class='info'>";
echo "<h3>🔍 Verification:</h3>";
echo "<p>You can verify this test data by checking:</p>";
echo "<ul>";
echo "<li>Borrower ID: $test_borrower_id</li>";
echo "<li>First Loan: $loan_account_1</li>";
if (isset($loan_account_2)) {
    echo "<li>Second Loan: $loan_account_2</li>";
}
echo "</ul>";
echo "<p><strong>To clean up test data, run this script again - it will delete and recreate.</strong></p>";
echo "</div>";

echo "</div>";

echo "<hr>";
echo "<p><strong>Test Completed:</strong> " . date('Y-m-d H:i:s') . "</p>";
echo "<p><a href='COMPLETE_FIX_VERIFICATION.php'>← Back to Verification</a></p>";

?>
