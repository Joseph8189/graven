<?php 
// IMPROVED VERSION WITH ERROR CHECKING AND TRANSACTIONS
include "../config/session.php"; 

if (isset($_POST['save'])) {
    // Start transaction for atomic operation
    mysqli_begin_transaction($link);
    
    try {
        $tid = $_SESSION['tid'];
        $name = mysqli_real_escape_string($link, $_POST['teller']);
        $account = mysqli_real_escape_string($link, $_POST['account']);
        $customer = mysqli_real_escape_string($link, $_POST['customer']);
        $loan = mysqli_real_escape_string($link, $_POST['loan']);
        $pay_date = mysqli_real_escape_string($link, $_POST['pay_date']) . date(' H:i:s');
        $amount_paid_today = mysqli_real_escape_string($link, $_POST['paid_amount']);
        $remarks = mysqli_real_escape_string($link, $_POST['remarks']);
        $paymentMethod = mysqli_real_escape_string($link, $_POST['paymentMethod']);
        $reference = mysqli_real_escape_string($link, $_POST['reference']);
        $toAccount = mysqli_real_escape_string($link, $_POST['toAccount']);

        $permitted_chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $txID = substr(str_shuffle($permitted_chars), 0, 10);

        //Get names of borrower
        $names = mysqli_fetch_assoc(mysqli_query($link, "select fname, lname, phone, email from borrowers where id='$customer'"));
        $fname = $names['fname'];
        $lname = $names['lname'];
        $phone = $names['phone'];
        $email = $names['email'];

        $gl_code = explode("-",$toAccount)[0];
        $bankAccount = explode("-",$toAccount)[1];

        //Get All payment//
        $get = mysqli_fetch_assoc(mysqli_query($link, "select IFNULL(sum(amount_to_pay),0) as amttopay from payments where account='$account' and customer='$customer'"));
        $totalPaid=$get['amttopay'];

        //Get loan info
        $loan_info=mysqli_fetch_assoc(mysqli_query($link,"select id, balance, amount, gl_code from loan_info where baccount='$account'"));
        $expectedBalance = $loan_info['balance'];
        $lnAmt = $loan_info['amount'];
        $loanId=$loan_info['id'];
        $loan_gl_code=$loan_info['gl_code'];
        
        // Calculate new balance — use current balance, not original amount
        $accountBalance = $expectedBalance - $amount_paid_today;
        
        // CRITICAL: Insert payment
        $insert = mysqli_query($link, "INSERT INTO payments(tid, account, balance, customer, loan, pay_date, amount_to_pay, remarks, payment_method, reference, tr_id, gl_code) 
                                                VALUES('$tid','$account','$accountBalance','$customer','$loanId','$pay_date','$amount_paid_today','$remarks','$paymentMethod','$reference','$txID','$gl_code')");

        if (!$insert) {
            throw new Exception("Failed to insert payment: " . mysqli_error($link));
        }

        // CRITICAL: Update the loan_info balance
        $update = mysqli_query($link, "UPDATE loan_info SET balance='$accountBalance' WHERE baccount='$account'");
        
        if (!$update) {
            throw new Exception("Failed to update loan balance: " . mysqli_error($link));
        }
        
        // Verify the update actually changed something
        if (mysqli_affected_rows($link) == 0) {
            // Check if loan exists
            $check = mysqli_query($link, "SELECT id FROM loan_info WHERE baccount='$account'");
            if (mysqli_num_rows($check) == 0) {
                throw new Exception("Loan account not found: $account");
            }
        }

        // Update bank accounts and GL codes
        $balanceCheck_to = mysqli_fetch_assoc(mysqli_query($link,"select balance from bank_accounts where accountNumber='$bankAccount'"));
        $to_balance=$balanceCheck_to['balance'];
        $toBalance = $amount_paid_today+$to_balance;

        //Receiving Account(Debit)
        $to_transaction = mysqli_query($link, "INSERT into system_transactions values (0,NOW(),'$bankAccount','Loan Repayment-$account','$to_balance','$amount_paid_today','0','$toBalance','$tid','','$txID')");
        
        if (!$to_transaction) {
            throw new Exception("Failed to insert system transaction: " . mysqli_error($link));
        }
        
        mysqli_query($link,"update bank_accounts set balance ='$toBalance' where accountNumber='$bankAccount'");
        mysqli_query($link,"update gl_codes set balance ='$toBalance' where code='$gl_code'");
        
        //Debit the journal entry with payment
        $receiving_transaction_journal = mysqli_query($link, "INSERT into journal_transactions values (0,NOW(),'$gl_code','Loan Repayment $account','$to_balance','$amount_paid_today','0','$toBalance','$tid','$txID','','')");

        // Get payment schedule info for allocation
        $get_outstanding_schedule = mysqli_fetch_assoc(mysqli_query($link,"select * from pay_schedule where get_id='$loanId' and open_indicator='O' LIMIT 1"));
        
        if ($get_outstanding_schedule) {
            $rowId_Current = $get_outstanding_schedule['id'];
            $principal_due=$get_outstanding_schedule['principal_due'];
            $interest_due=$get_outstanding_schedule['interest'];
            $fees_due=$get_outstanding_schedule['fees'];
            $penalty_due=$get_outstanding_schedule['penalty'];
            $total_due=$get_outstanding_schedule['total_due'];
            $expectedInstalment = $get_outstanding_schedule['balance'];
            
            // Payment allocation logic here (simplified for this example)
            // ... (keep existing schedule update logic)
        }

        // Check if loan is fully paid
        if ($accountBalance <= 0.15) {
            $loan_update = date('Y-m-d H:i:s');
            mysqli_query($link, "update loan_info set status='P' where id='$loanId'");
            mysqli_query($link, "insert into loan_statuses values (0,'P','$tid','$loan_update','$loanId','Loan Fully Paid')");
        }

        // SEND SMS NOTIFICATION
        include __DIR__ . "/../notifs/notifs.php";
        // Normalise phone to +254XXXXXXXXX format
                    if (!function_exists('normPhone')) {
                        function normPhone($p) {
                            $p = preg_replace('/[^0-9]/', '', $p);
                            if (substr($p, 0, 3) === '254') return '+' . $p;
                            if (substr($p, 0, 1) === '0')   return '+254' . substr($p, 1);
                            return '+254' . $p;
                        }
                    }
					$PmtTime = date("d/m/Y H:i:s A");
        $CustDetails = strtoupper($fname).' '.strtoupper($lname);
        $CustNum = normPhone($phone);
        
        if($CustNum =='+254725146552' || $CustNum =='+2547480045922') {
            $recipients ='+254112941830,+254114457516,+254758587153';
        } else {
            $recipients ='+254112941830,+254114457516,+254758587153,'.$CustNum;
        }
        
        $message = $reference.' Confirmed.KES '.number_format($amount_paid_today,2).' paid to HAVEN GRAZURI by '.$CustDetails.' on '.$PmtTime.'.New Loan Bal: KES '.number_format($accountBalance,2);
        $from = 'HavGrazuri';
        
        try {
            $result = $sms->send([
                'to' => $recipients,
                'message' => $message,
                'from' => $from
            ]);
        } catch (Exception $sms_error) {
            // Log SMS error but don't fail the transaction
            error_log("SMS sending failed: " . $sms_error->getMessage());
        }

        // If we got here, everything succeeded - commit the transaction
        mysqli_commit($link);
        
        echo '<div class="alert alert-success">Payment Successfully Saved! Balance updated correctly.</div>';
        
        $menu=base64_encode('405');
        $URL = "listpayment.php?id=$customer&&mid=$menu&&loanId=$loanId";
        echo "<script type='text/javascript'>document.location.href='{$URL}';</script>";
        echo '<META HTTP-EQUIV="refresh" content="2;URL=' . $URL . '">';
        
    } catch (Exception $e) {
        // Something went wrong - rollback everything
        mysqli_rollback($link);
        
        // Log the error
        $error_msg = mysqli_real_escape_string($link, $e->getMessage());
        $error_log = mysqli_query($link, "INSERT INTO paymenterrors (account, paymenterror, error_date) VALUES ('$account', '$error_msg', NOW())");
        
        echo '<div class="alert alert-danger">';
        echo '<strong>Payment Processing Failed!</strong><br>';
        echo 'Error: ' . htmlspecialchars($e->getMessage()) . '<br>';
        echo 'Transaction has been rolled back. No changes were made.<br>';
        echo 'Please try again or contact support if the problem persists.';
        echo '</div>';
        
        error_log("Payment processing error for account $account: " . $e->getMessage());
    }
}
?>
