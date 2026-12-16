<?php include "../config/session.php"; ?>

<!DOCTYPE html>
<html>
<head>

    <style>
        .loader {
            border: 16px solid #f3f3f3;
            border-radius: 50%;
            border-top: 16px solid orange;
            border-right: 16px solid green;
            border-bottom: 16px solid orange;
            border-left: 16px solid green;
            width: 120px;
            height: 120px;
            -webkit-animation: spin 2s linear infinite;
            animation: spin 2s linear infinite;
            margin: auto;

        }

        @-webkit-keyframes spin {
            0% {
                -webkit-transform: rotate(0deg);
            }
            100% {
                -webkit-transform: rotate(360deg);
            }
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }
            100% {
                transform: rotate(360deg);
            }
        }
    </style>
</head>
<body>
<br><br><br><br><br><br><br><br><br>
<div style="width:100%;text-align:center;vertical-align:bottom">
    <!--<div class="loader"></div>-->
	<a href="index.php"><img src="../assets/sysimages/lime.gif" width="220px" height="270px" alt="Spinner Image"></a><br/>
    <?php if (isset($_POST['save'])) {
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
        $get = mysqli_fetch_assoc(mysqli_query($link, "select sum(amount_to_pay) as amttopay from payments where account='$account' and customer='$customer'"));
        $totalPaid=$get['amttopay'];
        

        //Get the Opening Balance of the loan account
        $maxdate=mysqli_fetch_assoc(mysqli_query($link,"select max(pay_date) from payments where account='$account'"));
        $max_date=$maxdate['max(pay_date)'];

        //$accoutBal = mysqli_fetch_assoc(mysqli_query($link,"select balance from payments where account='$account' and pay_date='$max_date'"));
		$accoutBal = mysqli_fetch_assoc(mysqli_query($link,"select balance from payments where account='$account' ORDER BY id DESC LIMIT 0,1"));
        if(isset($accoutBal['balance'])) {
            $from_balance = $accoutBal['balance'];
        }else{
            $from_balance = 0;
        }
        if($from_balance==""){
            $start_balance=mysqli_fetch_assoc(mysqli_query($link,"select balance from loan_info where baccount='$account'"));
            $from_balance=$start_balance['balance'];////Loan Amount
        }
        $loan_info=mysqli_fetch_assoc(mysqli_query($link,"select id, balance, amount, gl_code from loan_info where baccount='$account'"));
        $expectedBalance = $loan_info['balance'];   // current outstanding balance
        $lnAmt = $loan_info['amount'];
        $loanId=$loan_info['id'];
        $loan_gl_code=$loan_info['gl_code'];
        // Use current balance — not original amount minus all payments
        $accountBalance = $expectedBalance - $amount_paid_today;
        $accountBalanceOrigional = $accountBalance;

        $insert = mysqli_query($link, "INSERT INTO payments(tid, account, balance, customer, loan, pay_date, amount_to_pay, remarks, payment_method, reference, tx_id, gl_code) 
                                                VALUES('$tid','$account','$accountBalance','$customer','$loanId','$pay_date','$amount_paid_today','$remarks','$paymentMethod','$reference','$txID','$gl_code')");

        // Update the loan_info balance to reflect the payment
        mysqli_query($link, "UPDATE loan_info SET balance='$accountBalance' WHERE baccount='$account'");

        $balanceCheck_to = mysqli_fetch_assoc(mysqli_query($link,"select balance from bank_accounts where accountNumber='$bankAccount'"));
        $to_balance=$balanceCheck_to['balance'];//Opening Balance
        $toBalance = $amount_paid_today+$to_balance;

        //Receiving Account(Debit)
        $to_transaction = mysqli_query($link, "INSERT into system_transactions values (0,NOW(),'$bankAccount','Loan Repayment-$account','$to_balance','$amount_paid_today','0','$toBalance','$tid','','$txID')");
        mysqli_query($link,"update bank_accounts set balance ='$toBalance' where accountNumber='$bankAccount'");
        mysqli_query($link,"update gl_codes set balance ='$toBalance' where code='$gl_code'");
        //Debit the journal entry with payment
        $receiving_transaction_journal = mysqli_query($link, "INSERT into journal_transactions values (0,NOW(),'$gl_code','Loan Repayment $account','$to_balance','$amount_paid_today','0','$toBalance','$tid','$txID','','')");

        //Loan Account (Credit)
        $from_transaction = mysqli_query($link, "INSERT into system_transactions values (0,NOW(),'$account','Loan Repayment-$account','$from_balance','0','$amount_paid_today','$accountBalance','$tid','$loanId','$txID')");

        //If payment made is equivalent to the instalment, split the payments accordingly and allocate payments to respective GL Account in the Journal
        //Update the schedule
        $get_outstanding_schedule = mysqli_fetch_assoc(mysqli_query($link,"select * from pay_schedule where get_id='$loanId' and open_indicator='O' LIMIT 1"));
        $rowId_Current = $get_outstanding_schedule['id'];
        $principal_due=$get_outstanding_schedule['principal_due'];
        $interest_due=$get_outstanding_schedule['interest'];
        $fees_due=$get_outstanding_schedule['fees'];
        $penalty_due=$get_outstanding_schedule['penalty'];
        $total_due=$get_outstanding_schedule['total_due'];

        $expectedInstalment = $get_outstanding_schedule['balance'];


        if($amount_paid_today == $expectedInstalment){
            //Update Schedule
            if($total_due==$expectedInstalment) {
                mysqli_query($link, "update pay_schedule set payment='$expectedInstalment', principal_payment='$principal_due', 
                        interest_payment='$interest_due', fees_payment='$fees_due', penalty_payment='$penalty_due', open_indicator='C', payment_tx_id='$txID', total_due='0' where id='$rowId_Current'");
            }
            else{
                //Meaning there was a prayment
                //Close the current Instalment then carry forward the balance to the next instalment
                //I can not close the current instalment
                //Get Payments already done
                $principal_paid=$get_outstanding_schedule['principal_payment'];
                $interest_paid=$get_outstanding_schedule['interest_payment'];
                $fees_paid=$get_outstanding_schedule['fees_payment'];
                $penalty_paid=$get_outstanding_schedule['penalty_payment'];


                if($penalty_paid==$penalty_due){
                    $penalty_due=0;
                }else if($penalty_paid<$penalty_due){
                    $penalty_due-=$penalty_paid;
                }
                if($fees_paid==$fees_due){
                    $fees_due=0;
                }
                else if($fees_paid<$fees_due){
                    $fees_due-=$fees_paid;
                }
                if($interest_paid==$interest_due){
                    $interest_due=0;
                }
                else if($interest_paid<$interest_due){
                    $interest_due-=$interest_paid;
                }
                if($principal_paid==$principal_due){
                    $principal_due=0;
                }
                else if($principal_paid<$principal_due){
                    $principal_due-=$principal_paid;
                }
                $totalToBePaid=$penalty_due+$fees_due+$interest_due+$principal_due;


                mysqli_query($link, "update pay_schedule set payment='$expectedInstalment', principal_payment='$principal_due', 
                        interest_payment='$interest_due', fees_payment='$fees_due', penalty_payment='$penalty_due', open_indicator='C', payment_tx_id='$txID', total_due='0' where id='$rowId_Current'");

                //Remaining to be distributed to the next installment
                $balanceRemaining=$amount_paid_today-$totalToBePaid;


                //Get the next Instalment
                $get_outstanding_schedule = mysqli_fetch_assoc(mysqli_query($link,"select * from pay_schedule where get_id='$loanId' and open_indicator='O' LIMIT 1"));
                $rowId = $get_outstanding_schedule['id'];
                $principal_due_new=$get_outstanding_schedule['principal_due'];
                $interest_due_new=$get_outstanding_schedule['interest'];
                $fees_due_new=$get_outstanding_schedule['fees'];
                $penalty_due_new=$get_outstanding_schedule['penalty'];

                //now distribute the remainder to the next month//
                if($balanceRemaining>=$penalty_due_new){
                    $penalty_due+=$penalty_due_new;
                    $new_penalty_due+=$penalty_due_new;
                    $balanceRemaining=$balanceRemaining-$penalty_due_new;
                }else if($balanceRemaining<$penalty_due_new){
                    $penalty_due+=$balanceRemaining;
                    $new_penalty_due+=$balanceRemaining;
                    $balanceRemaining=0;
                }

                if($balanceRemaining>=$fees_due_new){
                    $fees_due+=$fees_due_new;
                    $new_fees_due=$fees_due_new;
                    $balanceRemaining=$balanceRemaining-$fees_due_new;
                }else if($balanceRemaining<$fees_due_new){
                    $fees_due+=$balanceRemaining;
                    $new_fees_due+=$balanceRemaining;
                    $balanceRemaining=0;
                }

                if($balanceRemaining>=$interest_due_new){
                    $interest_due+=$interest_due_new;
                    $new_interest_due+=$interest_due_new;
                    $balanceRemaining=$balanceRemaining-$interest_due_new;
                }else if($balanceRemaining<$interest_due_new){
                    $interest_due+=$balanceRemaining;
                    $new_interest_due+=$balanceRemaining;
                    $balanceRemaining=0;
                }

                if($balanceRemaining>=$principal_due_new){
                    $principal_due+=$principal_due_new;
                    $new_principal_due+=$principal_due_new;
                    $balanceRemaining=$balanceRemaining-$principal_due_new;
                }else if($balanceRemaining<$principal_due_new){
                    $principal_due+=$balanceRemaining;
                    $new_principal_due+=$balanceRemaining;
                    $balanceRemaining=0;
                }

                $nextTotalPaid=$new_principal_due+$new_interest_due+$new_fees_due+$new_penalty_due;
                $total_due=$expectedInstalment-$total_due;


                mysqli_query($link, "update pay_schedule set payment='$expectedInstalment', principal_payment='$principal_due', 
                        interest_payment='$interest_due', fees_payment='$fees_due', penalty_payment='$penalty_due', open_indicator='C', payment_tx_id='$txID', total_due='0' where id='$rowId_Current'");


                //echo "$total_due and next to be paid: $nextTotalPaid";
                mysqli_query($link, "update pay_schedule set payment='$nextTotalPaid', principal_payment='$new_principal_due', 
                        interest_payment='$new_interest_due', fees_payment='$new_fees_due', penalty_payment='$new_penalty_due', open_indicator='O', payment_tx_id='$txID', total_due='$total_due' where id='$rowId'");

            }
            //Credit the LOAN GL, INTEREST GL, FEES GL
            //DEBIT THE RECEIVING ACCOUNT
            //Get the Fees for the Loan and it's GL Code
            $currentLoanFees=mysqli_fetch_assoc(mysqli_query($link,"select gl_code from loan_fees where loan='$loanId' and fee_name!='Interest' group by gl_code"));
            $fees_gl_code=$currentLoanFees['gl_code'];
            $totalFees=$fees_due;

            //Get the Interest for the Loan and its GL Code
            $currentLoanInterest=mysqli_fetch_assoc(mysqli_query($link,"select gl_code from loan_fees where loan='$loanId' and fee_name='Interest' group by gl_code"));
            $interest_gl_code=$currentLoanInterest['gl_code'];
            $interest_value=$interest_due;

            //Get the Opening Balances of the Loan, Fees and the Interest
            $loanGLBalance = mysqli_fetch_assoc(mysqli_query($link,"select balance from gl_codes where code='$loan_gl_code'"));
            $feesGLBalance = mysqli_fetch_assoc(mysqli_query($link,"select balance from gl_codes where code='$fees_gl_code'"));
            $interestGLBalance = mysqli_fetch_assoc(mysqli_query($link,"select balance from gl_codes where code='$interest_gl_code'"));

            $gl_loan_balance=$loanGLBalance['balance'];
            $gl_fees_balance=$feesGLBalance['balance'];
            $gl_interest_balance=$interestGLBalance['balance'];

            $newLoanBalance=$gl_loan_balance-$principal_due;
            $newFeesBalance=$gl_fees_balance-$fees_due;
            $newInterestBalance=$gl_interest_balance-$interest_due;

            mysqli_query($link, "update gl_codes set balance='$newFeesBalance' where code='$fees_gl_code'");
            mysqli_query($link, "update gl_codes set balance='$newInterestBalance' where code='$interest_gl_code'");
            mysqli_query($link, "update gl_codes set balance='$newLoanBalance' where code='$loan_gl_code'");

            //Credit the Loan GL, Fees and Interest
            $fees_journal = mysqli_query($link, "INSERT into journal_transactions values (0,NOW(),'$fees_gl_code','Fees Repayment $account','$gl_fees_balance','','$fees_due','$newFeesBalance','$tid','$txID','','')");
            $interest_journal = mysqli_query($link, "INSERT into journal_transactions values (0,NOW(),'$interest_gl_code','Interest Repayment $account','$gl_interest_balance','','$interest_due','$newInterestBalance','$tid','$txID','','')");
            $loan_journal = mysqli_query($link, "INSERT into journal_transactions values (0,NOW(),'$loan_gl_code','Loan Repayment $account','$gl_loan_balance','','$principal_due','$newLoanBalance','$tid','$txID','','')");

        }

        if($amount_paid_today !== $expectedInstalment){
            $totalPaid=$amount_paid_today;
            if($total_due==$amount_paid_today){
                $principal_paid=$get_outstanding_schedule['principal_payment'];
                $interest_paid=$get_outstanding_schedule['interest_payment'];
                $fees_paid=$get_outstanding_schedule['fees_payment'];
                $penalty_paid=$get_outstanding_schedule['penalty_payment'];


                if($penalty_paid==$penalty_due){
                    $penalty_due=0;
                }else if($penalty_paid<$penalty_due){
                    $penalty_due-=$penalty_paid;
                }
                if($fees_paid==$fees_due){
                    $fees_due=0;
                }
                else if($fees_paid<$fees_due){
                    $fees_due-=$fees_paid;
                }
                if($interest_paid==$interest_due){
                    $interest_due=0;
                }
                else if($interest_paid<$interest_due){
                    $interest_due-=$interest_paid;
                }
                if($principal_paid==$principal_due){
                    $principal_due=0;
                }
                else if($principal_paid<$principal_due){
                    $principal_due-=$principal_paid;
                }
            }
            else {

                $totalPaid = $amount_paid_today;
                if ($totalPaid >= $penalty_due) {
                    $penalty_due = $penalty_due;
                    $totalPaid = $totalPaid - $penalty_due;
                } else if ($totalPaid < $penalty_due) {
                    $penalty_due += $totalPaid;
                    $totalPaid = 0;
                }
                if ($totalPaid >= $fees_due) {
                    $fees_due = $fees_due;
                    $totalPaid = $totalPaid - $fees_due;
                } else if ($totalPaid < $fees_due) {
                    $fees_due += $totalPaid;
                    $totalPaid = 0;
                }
                if ($totalPaid >= $interest_due) {
                    $interest_due = $interest_due;
                    $totalPaid = $totalPaid - $interest_due;
                } else if ($totalPaid < $interest_due) {
                    $interest_due += $totalPaid;
                    $totalPaid = 0;
                }
                if ($totalPaid >= $principal_due) {
                    $principal_due = $principal_due;
                    $totalPaid = $totalPaid - $principal_due;
                } else if ($totalPaid < $principal_due) {
                    $principal_due = $totalPaid;
                } else if ($totalPaid < $principal_due) {
                    $principal_due += $totalPaid;
                    $totalPaid = 0;
                }

                //If there was overpayment, distribute the fees///
                $consecutivePayment = $totalPaid;
                $total_due = $expectedInstalment - $consecutivePayment;

                if ($totalPaid >= 0) {
                    //Get the second instalment value

                    //Close the schedule and get values for the next schedule
                    $update = mysqli_query($link, "update pay_schedule set payment='$expectedInstalment', principal_payment='$principal_due', 
                         interest_payment='$interest_due', fees_payment='$fees_due', penalty_payment='$penalty_due', open_indicator='C', payment_tx_id='$txID', total_due='0' where id='$rowId_Current'");

                    //Get Next Schedule
                    $get_outstanding_schedule = mysqli_fetch_assoc(mysqli_query($link, "select * from pay_schedule where get_id='$loanId' and open_indicator='O' LIMIT 1"));
                    $rowId = $get_outstanding_schedule['id'];
                    $principal_due_new = $get_outstanding_schedule['principal_due'];
                    $interest_due_new = $get_outstanding_schedule['interest'];
                    $fees_due_new = $get_outstanding_schedule['fees'];
                    $penalty_due_new = $get_outstanding_schedule['penalty'];

                    $expectedInstalment = $get_outstanding_schedule['balance'];

                    ///FIXME Build a recursive function here
                    ///
                    //$totalPaid = $amount_paid_today;
                    if ($totalPaid >= $penalty_due_new) {
                        $penalty_due += $penalty_due_new;
                        $new_penalty_due += $penalty_due_new;
                        $totalPaid = $totalPaid - $penalty_due_new;
                    } else if ($totalPaid < $penalty_due_new) {
                        $penalty_due += $totalPaid;
                        $new_penalty_due += $totalPaid;
                        $totalPaid = 0;
                    }


                    if ($totalPaid >= $fees_due_new) {
                        $fees_due += $fees_due_new;
                        $new_fees_due = $fees_due_new;
                        $totalPaid = $totalPaid - $fees_due_new;
                    } else if ($totalPaid < $fees_due_new) {
                        $fees_due += $totalPaid;
                        $new_fees_due += $totalPaid;
                        $totalPaid = 0;
                    }

                    if ($totalPaid >= $interest_due_new) {
                        $interest_due += $interest_due_new;
                        $new_interest_due += $interest_due_new;
                        $totalPaid = $totalPaid - $interest_due_new;
                    } else if ($totalPaid < $interest_due_new) {
                        $interest_due += $totalPaid;
                        $new_interest_due += $totalPaid;
                        $totalPaid = 0;
                    }


                    if ($totalPaid >= $principal_due_new) {
                        $principal_due += $principal_due_new;
                        $new_principal_due += $principal_due_new;
                        $totalPaid = $totalPaid - $principal_due_new;
                    } else if ($totalPaid < $principal_due_new) {
                        $principal_due += $totalPaid;
                        $new_principal_due += $totalPaid;
                        $totalPaid = 0;
                    }

                }
            }

            if($totalPaid==$expectedInstalment) {
                $update = mysqli_query($link, "update pay_schedule set payment='$consecutivePayment', principal_payment='$principal_due', 
                            interest_payment='$interest_due', fees_payment='$fees_due', penalty_payment='$penalty_due', open_indicator='C', payment_tx_id='$txID', total_due='0' where id='$rowId'");//Update Payments for the schedule of the first open instalment
            }
            else if($totalPaid<$expectedInstalment){

                //Close the First Payment
                $update = mysqli_query($link, "update pay_schedule set payment='$expectedInstalment', principal_payment='$principal_due',
                            interest_payment='$interest_due', fees_payment='$fees_due', penalty_payment='$penalty_due', open_indicator='C', payment_tx_id='$txID', total_due='0' where id='$rowId_Current'");//Update Payments for the schedule of the first open instalment
                //Close the 2nd Payment
                $update = mysqli_query($link, "update pay_schedule set payment='$consecutivePayment', principal_payment='$new_principal_due', 
                            interest_payment='$new_interest_due', fees_payment='$new_fees_due', penalty_payment='$new_penalty_due', open_indicator='O', payment_tx_id='$txID', total_due='$total_due' where id='$rowId'");
            }

            //Get the Fees for the Loan and it's GL Code
            $currentLoanFees=mysqli_fetch_assoc(mysqli_query($link,"select gl_code from loan_fees where loan='$loanId' and fee_name!='Interest' group by gl_code"));
            $fees_gl_code=$currentLoanFees['gl_code'];
            $totalFees=$fees_due;

            //Get the Interest for the Loan and its GL Code
            $currentLoanInterest=mysqli_fetch_assoc(mysqli_query($link,"select gl_code from loan_fees where loan='$loanId' and fee_name='Interest' group by gl_code"));
            $interest_gl_code=$currentLoanInterest['gl_code'];
            $interest_value=$interest_due;

            //Get the Opening Balances of the Loan, Fees and the Interest
            $loanGLBalance = mysqli_fetch_assoc(mysqli_query($link,"select balance from gl_codes where code='$loan_gl_code'"));
            $feesGLBalance = mysqli_fetch_assoc(mysqli_query($link,"select balance from gl_codes where code='$fees_gl_code'"));
            $interestGLBalance = mysqli_fetch_assoc(mysqli_query($link,"select balance from gl_codes where code='$interest_gl_code'"));

            $gl_loan_balance=$loanGLBalance['balance'];
            $gl_fees_balance=$feesGLBalance['balance'];
            $gl_interest_balance=$interestGLBalance['balance'];

            $newLoanBalance=$gl_loan_balance-$principal_due;
            $newFeesBalance=$gl_fees_balance-$fees_due;
            $newInterestBalance=$gl_interest_balance-$interest_due;

            mysqli_query($link, "update gl_codes set balance='$newFeesBalance' where code='$fees_gl_code'");
            mysqli_query($link, "update gl_codes set balance='$newInterestBalance' where code='$interest_gl_code'");
            mysqli_query($link, "update gl_codes set balance='$newLoanBalance' where code='$loan_gl_code'");

            //Credit the Loan GL, Fees and Interest
            $fees_journal = mysqli_query($link, "INSERT into journal_transactions values (0,NOW(),'$fees_gl_code','Fees Repayment $account','$gl_fees_balance','','$fees_due','$newFeesBalance','$tid','$txID','','')");
            $interest_journal = mysqli_query($link, "INSERT into journal_transactions values (0,NOW(),'$interest_gl_code','Interest Repayment $account','$gl_interest_balance','','$interest_due','$newInterestBalance','$tid','$txID','','')");
            $loan_journal = mysqli_query($link, "INSERT into journal_transactions values (0,NOW(),'$loan_gl_code','Loan Repayment $account','$gl_loan_balance','','$principal_due','$newLoanBalance','$tid','$txID','','')");

            //Update Schedule
            //If the paid amount is less that exptecte...Leave the account Open
            //Credit the LOAN GL, INTEREST GL, FEES GL
            //DEBIT THE RECEIVING ACCOUNT
        }
        //UPDATE PAYMENT TO POSTED
        mysqli_query($link, "update unknown_payments set posted='1' where reference='$reference'");

        //SEND PAYMENT NOTIFICATION TO CUSTOMER(SMS)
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
					//$recipients ='+254112941830,+254114457516,+254758587153,'.$CustNum;
					if($CustNum =='+254725146552' || $CustNum =='+2547480045922')
					{
					    $recipients ='+254112941830,+254114457516,+254758587153';
					}else{
					    $recipients ='+254112941830,+254114457516,+254758587153,'.$CustNum;
					}
                    //$message    = $reference.' Confirmed.KES '.$amount_paid_today.' received by HAVEN GRAZURI INV. LTD for loan Acc '.$account.'('.$CustDetails.') on '.$PmtTime.'. Loan Balance is KES '.number_format($accountBalance,2).'. Thank you';
                    $message    = $reference.' Confirmed.KES '.number_format($amount_paid_today,2).' paid to HAVEN GRAZURI by '.$CustDetails.' on '.$PmtTime.' .New Loan Bal: KES '.number_format($accountBalance,2);
                    $from       = 'HavGrazuri';
                    $result   = $sms->send([
                                            'to'      => $recipients,
                                            'message' => $message,
                                            'from' => $from
                                           ]);
        
        // END OF Send SMS

        if ($accountBalance <= '0.15') {
            $loan_update = date('Y-m-d H:i:s');
            //P – Paid Up
            mysqli_query($link, "update loan_info set status='P' where borrower='$borrower' and id='$loanId'");
            mysqli_query($link, "insert into loan_statuses values (0,'P','$tid','$loan_update','$loanId','Loan Fully Paid')");

            if($accountBalance<0){
                //Add a Journal Entry for Over-repayment
                //Debit the journal entry with payment
                //Get the balance and GL Code of Over Payment
                $gl_overpayments=mysqli_fetch_assoc(mysqli_query($link,"select * from gl_codes where name='Loan Overpayments'"));
                $overPayGL=$gl_overpayments['code'];
                $overPayBalance=$gl_overpayments['balance'];
                $final_balance=$overPayBalance-$accountBalance;
                mysqli_query($link,"update gl_codes set balance='$final_balance' where code='$overPayGL'");
                $accountBalance=-1*$accountBalance;

                //Journal Entry///
                $loan_journal = mysqli_query($link, "INSERT into journal_transactions values (0,NOW(),'$overPayGL','Loan Overpayment $account','$overPayBalance','$accountBalance','','$final_balance','$tid','$txID','','')");
            }
        }

        if (!$insert) {
            echo '<div class="alert alert-success" >
                                        <a href = "#" class = "close" data-dismiss= "alert"> &times;</a>
                                         Unable to make payment.....Please try again later!&nbsp; &nbsp;&nbsp;
                                           </div>';
        } else {

            echo '<div class="alert alert-success" >
                                        <a href = "#" class = "close" data-dismiss= "alert"> &times;</a>
                                         Payment Successfully Saved!&nbsp; &nbsp;&nbsp;
                                           </div>';

                $menu=base64_encode('405');
                $URL = "listpayment.php?id=$borrower&&mid=$menu&&loanId=$loanId";
                echo "<script type='text/javascript'>document.location.href='{$URL}';</script>";
                echo '<META HTTP-EQUIV="refresh" content="5;URL=' . $URL . '">';



        }
    } ?>
</div>
</body>
</html>
