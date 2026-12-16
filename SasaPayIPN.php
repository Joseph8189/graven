<?php include "config/session.php";?>
<!DOCTYPE html>
<html>
<head>
</head>
<body>

    <?php 
        include __DIR__ . "/notifs/notifs.php";
	    $ipndata = file_get_contents("php://input");
	    $data = json_decode($ipndata, true);
	  
		$merchantCode = $data['MerchantCode'];
		$businessShortCode = $data['BusinessShortCode'];
		$invoiceNumber = $data['InvoiceNumber'];
		$paymentMethod = $data['PaymentMethod'];
		$transID = $data['TransID'];
		$thirdPartyTransID = $data['ThirdPartyTransID']; /*MPesa Ref*/
		$fullName = $data['FullName'];
		$firstName = $data['FirstName'];
		$middleName = $data['MiddleName'];
		$lastName = $data['LastName'];
		$transactionType = $data['TransactionType'];
		$msisdn = $data['MSISDN'];
		$orgAccountBalance = $data['OrgAccountBalance'];
		$transAmount = $data['TransAmount'];
		$transTime = date('Y-m-d H:i:s');
		$billRefNumber = $data['BillRefNumber'];
		
		$SASAPAY = 0;
		$sessionid = $SASAPAY;
		
		// Normalise BillRefNumber — SasaPay may send 254XXXXXXXXX or 0XXXXXXXXX
		// Normalise to 07XXXXXXXX format for DB lookup
		$billRefNorm = $billRefNumber;
		if (substr($billRefNorm, 0, 3) === '254') {
		    $billRefNorm = '0' . substr($billRefNorm, 3);
		}
		
		// Check if this is a Normal Loan Payment — look up by phone OR loan account number
		$cphone = mysqli_query($link, "SELECT * FROM borrowers WHERE (phone='$billRefNorm' OR phone='$billRefNumber') AND status='Active'");
		$AccQuery = mysqli_fetch_array($cphone);
		$Custid = $AccQuery['id'];
		
        $numcphone = mysqli_num_rows($cphone);
        
		if($numcphone ==1)
			{	  
				  /* Check if borrower has loan balance, if not so insert payment into a suspense account */
					$LnBalQuery = mysqli_query($link, "SELECT IFNULL(SUM(loan_info.balance),0.00) AS TotalLnAmt FROM loan_info WHERE loan_info.borrower='$Custid'");
					$ResLnBalQuery = mysqli_fetch_array($LnBalQuery);
					$TotalLnBal = $ResLnBalQuery['TotalLnAmt'];
					
					$LnPmtQuery = mysqli_query($link, "SELECT IFNULL(SUM(payments.amount_to_pay),0.00) AS TotalPymnts FROM payments WHERE payments.customer='$Custid'");
					$ResLnPmtQuery = mysqli_fetch_array($LnPmtQuery);
					$TotalLnPmts = $ResLnPmtQuery['TotalPymnts'];

					$TotalLnBals = $TotalLnBal - $TotalLnPmts;
					
					if($TotalLnBals > 0)
					   {
						    /* Insert Loan Payment */
							// Loan Details
							$LnInfo = mysqli_query($link, "SELECT * FROM loan_info WHERE borrower='$Custid' order by id DESC LIMIT 0,1");
							$LnQuery = mysqli_fetch_array($LnInfo);
						
									$tid = 'Loan=21319580';
									$name = 'SASAPAY';
									$account = $LnQuery['baccount'];
									$customer =$Custid;
									$loan = $LnQuery['amount_to_pay'];
									$pay_date = $transTime;
									$amount_paid_today = $transAmount;
									$remarks = 'Payment processed through SasaPay';
									$paymentMethod = '02';
									$reference = $thirdPartyTransID;
									$toAccount = '13006-1122';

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
				                    $get = mysqli_fetch_assoc(mysqli_query($link, "select ifnull(sum(amount_to_pay),0) as amttopay from payments where account='$account' and customer='$customer'"));
									$totalPaid=$get['amttopay'];

									//Get the Opening Balance of the loan account
									$maxdate=mysqli_fetch_assoc(mysqli_query($link,"select max(pay_date) from payments where account='$account'"));
									$max_date=$maxdate['max(pay_date)'];

									$accoutBal = mysqli_fetch_assoc(mysqli_query($link,"select balance from payments where account='$account' and pay_date='$max_date'"));
									if(isset($accoutBal['balance'])) {
										$from_balance = $accoutBal['balance'];
									}else{
										$from_balance = 0;
									}
									if($from_balance==""){
										$start_balance=mysqli_fetch_assoc(mysqli_query($link,"select balance from loan_info where baccount='$account'"));
										$from_balance=$start_balance['balance'];////Loan Amount
									}
									$loan_info=mysqli_fetch_assoc(mysqli_query($link,"select id, amount, balance, gl_code from loan_info where baccount='$account'"));
									$expectedBalance = $loan_info['balance'];   // current outstanding balance
									$lnAmt = $loan_info['amount'];              // original loan amount
									$loanId=$loan_info['id'];
									$loan_gl_code=$loan_info['gl_code'];
									// Use current balance — not original amount minus all payments
									$accountBalance = $expectedBalance - $amount_paid_today;
									$accountBalanceOrigional = $accountBalance;

									$insert = mysqli_query($link, "INSERT INTO payments(tid, account, balance, customer, loan, pay_date, amount_to_pay, remarks, payment_method, reference, tx_id, gl_code) VALUES('$tid','$account','$accountBalance','$customer','$loanId','$pay_date','$amount_paid_today','$remarks','$paymentMethod','$reference','$txID','$gl_code')");
									if(!$insert)
									{
										$PmtError = mysqli_error($link);
										$PmtErrorIns = mysqli_query($link, "INSERT INTO paymenterrors(paymenterror) VALUES('$PmtError')");
									}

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
											//Meaning there was a payment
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
												$totalPaid = $totalPaid - $penalty_due;
											} else {
												$penalty_due = $totalPaid;
												$totalPaid = 0;
											}
											if ($totalPaid >= $fees_due) {
												$totalPaid = $totalPaid - $fees_due;
											} else {
												$fees_due = $totalPaid;
												$totalPaid = 0;
											}
											if ($totalPaid >= $interest_due) {
												$totalPaid = $totalPaid - $interest_due;
											} else {
												$interest_due = $totalPaid;
												$totalPaid = 0;
											}
											if ($totalPaid >= $principal_due) {
												$totalPaid = $totalPaid - $principal_due;
											} else {
												$principal_due = $totalPaid;
												$totalPaid = 0;
											}

											$consecutivePayment = $totalPaid;

											if ($amount_paid_today >= $expectedInstalment) {
												// Payment covers this instalment fully — close it and carry remainder to next
												$update = mysqli_query($link, "update pay_schedule set payment='$expectedInstalment', principal_payment='$principal_due',
													 interest_payment='$interest_due', fees_payment='$fees_due', penalty_payment='$penalty_due', open_indicator='C', payment_tx_id='$txID', total_due='0' where id='$rowId_Current'");

												// Get next open instalment
												$get_outstanding_schedule = mysqli_fetch_assoc(mysqli_query($link, "select * from pay_schedule where get_id='$loanId' and open_indicator='O' LIMIT 1"));
												$rowId = $get_outstanding_schedule['id'];
												$principal_due_new = $get_outstanding_schedule['principal_due'];
												$interest_due_new = $get_outstanding_schedule['interest'];
												$fees_due_new = $get_outstanding_schedule['fees'];
												$penalty_due_new = $get_outstanding_schedule['penalty'];
												$expectedInstalment_next = $get_outstanding_schedule['balance'];
												$new_principal_due = 0; $new_interest_due = 0; $new_fees_due = 0; $new_penalty_due = 0;

												if ($totalPaid >= $penalty_due_new) {
													$new_penalty_due = $penalty_due_new;
													$totalPaid = $totalPaid - $penalty_due_new;
												} else {
													$new_penalty_due = $totalPaid;
													$totalPaid = 0;
												}
												if ($totalPaid >= $fees_due_new) {
													$new_fees_due = $fees_due_new;
													$totalPaid = $totalPaid - $fees_due_new;
												} else {
													$new_fees_due = $totalPaid;
													$totalPaid = 0;
												}
												if ($totalPaid >= $interest_due_new) {
													$new_interest_due = $interest_due_new;
													$totalPaid = $totalPaid - $interest_due_new;
												} else {
													$new_interest_due = $totalPaid;
													$totalPaid = 0;
												}
												if ($totalPaid >= $principal_due_new) {
													$new_principal_due = $principal_due_new;
													$totalPaid = $totalPaid - $principal_due_new;
												} else {
													$new_principal_due = $totalPaid;
													$totalPaid = 0;
												}

												// Update next instalment with remainder (keep open)
												$prev_payment_next = $get_outstanding_schedule['payment'];
												$new_next_payment = $prev_payment_next + $consecutivePayment;
												$new_next_remaining = $expectedInstalment_next - $new_next_payment;
												if ($new_next_remaining <= 0) {
													$update = mysqli_query($link, "update pay_schedule set payment='$new_next_payment', principal_payment='$new_principal_due',
																interest_payment='$new_interest_due', fees_payment='$new_fees_due', penalty_payment='$new_penalty_due', open_indicator='C', payment_tx_id='$txID', total_due='0' where id='$rowId'");
												} else {
													$update = mysqli_query($link, "update pay_schedule set payment='$new_next_payment', principal_payment='$new_principal_due',
																interest_payment='$new_interest_due', fees_payment='$new_fees_due', penalty_payment='$new_penalty_due', open_indicator='O', payment_tx_id='$txID', total_due='$new_next_remaining' where id='$rowId'");
												}
											} else {
												// True partial payment — accumulate without closing the instalment
												$prev_principal_paid = $get_outstanding_schedule['principal_payment'];
												$prev_interest_paid  = $get_outstanding_schedule['interest_payment'];
												$prev_fees_paid      = $get_outstanding_schedule['fees_payment'];
												$prev_penalty_paid   = $get_outstanding_schedule['penalty_payment'];
												$prev_payment        = $get_outstanding_schedule['payment'];

												$new_payment_total   = $prev_payment + $amount_paid_today;
												$new_principal_paid  = $prev_principal_paid + $principal_due;
												$new_interest_paid   = $prev_interest_paid  + $interest_due;
												$new_fees_paid       = $prev_fees_paid      + $fees_due;
												$new_penalty_paid    = $prev_penalty_paid   + $penalty_due;
												$new_remaining       = $expectedInstalment  - $new_payment_total;

												if ($new_remaining <= 0) {
													// Cumulative payments now cover the full instalment — close it
													mysqli_query($link, "update pay_schedule set payment='$new_payment_total', principal_payment='$new_principal_paid',
														interest_payment='$new_interest_paid', fees_payment='$new_fees_paid', penalty_payment='$new_penalty_paid', open_indicator='C', payment_tx_id='$txID', total_due='0' where id='$rowId_Current'");
												} else {
													// Still partially paid — keep open with updated totals
													mysqli_query($link, "update pay_schedule set payment='$new_payment_total', principal_payment='$new_principal_paid',
														interest_payment='$new_interest_paid', fees_payment='$new_fees_paid', penalty_payment='$new_penalty_paid', open_indicator='O', payment_tx_id='$txID', total_due='$new_remaining' where id='$rowId_Current'");
												}
											}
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

											//Journal Entry//
											$loan_journal = mysqli_query($link, "INSERT into journal_transactions values (0,NOW(),'$overPayGL','Loan Overpayment $account','$overPayBalance','$accountBalance','','$final_balance','$tid','$txID','','')");
										}
									}
	
					//SEND PAYMENT NOTIFICATION TO CUSTOMER(SMS)
					// Normalise phone to +254XXXXXXXXX format
                    if (!function_exists('normPhone')) {
                        function normPhone($p) {
                            $p = preg_replace('/[^0-9]/', '', $p);
                            if (substr($p, 0, 3) === '254') return '+' . $p;
                            if (substr($p, 0, 1) === '0')   return '+254' . substr($p, 1);
                            return '+254' . $p;
                        }
                    }
					$PmtTime = date("d/m/Y H:i:s").' HRS';
					$CustDetails = strtoupper($fname).' '.strtoupper($lname);
					// Use the borrower's actual phone number (already fetched from borrowers table),
					// NOT $billRefNumber which is the M-Pesa account reference they typed in.
					$CustNum    = normPhone($phone);
					$adminNums  = '+254112941830,+254114457516,+254115451752';
					$recipients = (strlen(preg_replace('/[^0-9]/', '', $CustNum)) >= 12)
					              ? $adminNums . ',' . $CustNum
					              : $adminNums;
                    $message    = $reference.' Confirmed.KES '.number_format($transAmount,2).' paid to HAVEN GRAZURI by '.$CustDetails.' on '.$PmtTime.' for loan No '.$account.'. New Loan Bal: KES '.number_format($accountBalance,2);
                    $from       = 'HavGrazuri';
                    try {
                        $result = $sms->send([
                            'to'      => $recipients,
                            'message' => $message,
                            'from'    => $from
                        ]);
                    } catch (Exception $e) {
                        file_put_contents(__DIR__ . '/logs/sms_errors.log',
                            date('Y-m-d H:i:s') . ' | SasaPayIPN-known | ' . $e->getMessage() .
                            ' | recipients=' . $recipients . ' | ref=' . $reference . PHP_EOL,
                            FILE_APPEND);
                    }
					}else{
						/* Insert Payment record into a suspense Account */
	$Susinsert = mysqli_query($link, "INSERT INTO unknown_payments(paidamt,paidby,paidon,msisdn,reference,notes) VALUES($transAmount,'$fullName',NOW(),'$billRefNumber','$thirdPartyTransID','Unrecognised payment')");
					//SEND PAYMENT NOTIFICATION TO CUSTOMER(SMS)
					// Normalise phone to +254XXXXXXXXX format
                    if (!function_exists('normPhone')) {
                        function normPhone($p) {
                            $p = preg_replace('/[^0-9]/', '', $p);
                            if (substr($p, 0, 3) === '254') return '+' . $p;
                            if (substr($p, 0, 1) === '0')   return '+254' . substr($p, 1);
                            return '+254' . $p;
                        }
                    }
					$PmtTime = date("d/m/Y H:i:s").' HRS';
					$CustDetails = strtoupper($fullName).'('.$billRefNumber.')';
					$CustNum    = normPhone($billRefNumber);
					$adminNums  = '+254112941830,+254114457516,+254115451752';
					$recipients = (strlen(preg_replace('/[^0-9]/', '', $CustNum)) >= 12)
					              ? $adminNums . ',' . $CustNum
					              : $adminNums;
                    $message    = $thirdPartyTransID.' Confirmed.KES '.$transAmount.' unknown payment sent to HAVEN GRAZURI by '.$CustDetails.' on '.$PmtTime.'. Thank you';
                    $from       = 'HavGrazuri';
                    try {
                        $result = $sms->send([
                            'to'      => $recipients,
                            'message' => $message,
                            'from'    => $from
                        ]);
                    } catch (Exception $e) {
                        file_put_contents(__DIR__ . '/logs/sms_errors.log',
                            date('Y-m-d H:i:s') . ' | SasaPayIPN-unknown | ' . $e->getMessage() .
                            ' | recipients=' . $recipients . ' | ref=' . $thirdPartyTransID . PHP_EOL,
                            FILE_APPEND);
                    }
					}
				   	   
			}
			
			// Check if this is a Pusk STK Payment
			$cLn = mysqli_query($link, "SELECT * FROM loan_info WHERE baccount='$billRefNumber'");
			$LnAccQuery = mysqli_num_rows($cLn);
			
			if($LnAccQuery > 0)   
				{
					
						// Fetch Customers Account no...
						$get_CustAcc = mysqli_query($link, "SELECT
																	 borrowers.account AS CustAcc
																	 FROM
																	 borrowers
																	 INNER JOIN loan_info ON
																	 loan_info.borrower=borrowers.id
																	 WHERE loan_info.baccount='$billRefNumber'");
							while($CustAcc = mysqli_fetch_array($get_CustAcc))
							{
								$account = $CustAcc['CustAcc'];
							}
							
						//$account =  mysqli_real_escape_string($link, $_POST['account']);
						$amount = $transAmount;
						$txid = 'TRX-'.rand(2000000,100000000);
						$paymentRef = $thirdPartyTransID;
						$Lno = $billRefNumber;

						$google_details = mysqli_query($link, "SELECT * FROM borrowers WHERE account = '$account'");
						while($get_details = mysqli_fetch_array($google_details))
						{
							$fn = $get_details['fname'];
							$ln = $get_details['lname'];
							$em = $get_details['email'];
							$ph = $get_details['phone'];
							$bal = $get_details['balance'];
							$total = number_format($amount + $bal,2,'.','');
								
							//Select loan_fees Details 
							$lnf_details = mysqli_query($link, "SELECT * FROM loan_fees ORDER BY loan_fees_id DESC LIMIT 0,1");
							while($get_lnf_details = mysqli_fetch_array($lnf_details))
							{
								$Lnfeesid = $get_lnf_details['loan_fees_id'];
								$Lnfeesamt = $get_lnf_details['fee_amount'];
							}
								
							//Select Loan Details 
							$ln_details = mysqli_query($link, "SELECT * FROM loan_info WHERE baccount = '$Lno'");
							while($get_ln_details = mysqli_fetch_array($ln_details))
							{
								$Lnid = $get_ln_details['id'];
							}
								
							//Select Check if theres any previous loan fees payments for this loan account.
							$ln_fees_payment = mysqli_query($link, "SELECT IFNULL(SUM(amount),0) as TotalLnfeespaid FROM loan_feespayments WHERE loan_fees_id = '$Lnfeesid'");
							while($get_ln_fees_payment = mysqli_fetch_array($ln_fees_payment))
							{
								$TotalLnfeespaid = $get_ln_fees_payment['TotalLnfeespaid'];
							}
							if(($TotalLnfeespaid + $amount) - $Lnfeesamt > 0)
							{
								$Lnfeesstatus = 'PARTIALY PAID';
							}
							if(($TotalLnfeespaid + $amount) - $Lnfeesamt <= 0)
							{
								$Lnfeesstatus = 'FULLY PAID';
							}
							//$update = mysqli_query($link, "UPDATE borrowers SET balance = '$total' WHERE account = '$account'") or die (mysqli_error($link));
							//$insert = mysqli_query($link, "INSERT INTO transaction VALUES('','$txid','Biashara Loan Processing Fees','$account','$fn','$ln','$em','$ph','$amount',NOW())") or die (mysqli_error($link));
							
							$insert1 = mysqli_query($link, "INSERT INTO loan_feespayments (`loan_fees_id`,`loan_id`,`loanaccount`,`trxno`,`paymentref`,`amount`,`date_added`,`added_by`,`gl_code`) 
							VALUES('$Lnfeesid','$Lnid','$Lno','$txid','$paymentRef','$amount','$transTime','$sessionid','12007')") or die (mysqli_error($link).' Code Line:99');
							
							$insert2 = mysqli_query($link, "INSERT INTO transaction (`txid`,`t_type`,`acctno`,`fn`,`ln`,`email`,`phone`,`amount`,`date_time`) 
							VALUES('$txid','Biashara Loan Processing Fees','$account','$fn','$ln','$em','$ph','$amount',NOW())") or die (mysqli_error($link).' Code Line:118');
							
							$update = mysqli_query($link, "UPDATE loan_fees SET status = '$Lnfeesstatus' WHERE loan_fees_id = '$Lnfeesid'") or die (mysqli_error($link).' Code Line:120');
							
					        //SEND PAYMENT NOTIFICATION TO CUSTOMER(SMS)
        					// Normalise phone to +254XXXXXXXXX format
                    if (!function_exists('normPhone')) {
                        function normPhone($p) {
                            $p = preg_replace('/[^0-9]/', '', $p);
                            if (substr($p, 0, 3) === '254') return '+' . $p;
                            if (substr($p, 0, 1) === '0')   return '+254' . substr($p, 1);
                            return '+254' . $p;
                        }
                    }
					$PmtTime = date("d/m/Y H:i:s").' HRS';
        					$CustDetails = strtoupper($fn).' '.strtoupper($ln).'('.$ph.')';
        					$CustNum =substr_replace($custphone,"+254",0,1);
        					$recipients ='+254115451752,+254112941830,+254114457516,'.$CustNum;
                            $message    = $thirdPartyTransID.' Confirmed.KES '.$transAmount.' loan processing fees sent to HAVEN GRAZURI INV. LTD by '.$CustDetails.' on '.$PmtTime.'. Thank you';
                            $from       = 'HavGrazuri';
                            $result   = $sms->send([
                                                    'to'      => $recipients,
                                                    'message' => $message,
                                                    'from' => $from
                                                   ]);
						}
				}
					
				if($LnAccQuery <=  0 && $numcphone<= 0)
				{ 
					/* Insert Payment record into a suspense Account */
	                $Susinsert = mysqli_query($link, "INSERT INTO unknown_payments(paidamt,paidby,paidon,msisdn,reference,notes) VALUES($transAmount,'$fullName',NOW(),'$billRefNumber','$thirdPartyTransID','Unrecognised payment')");
				
				    //SEND PAYMENT NOTIFICATION TO CUSTOMER(SMS)
					// Normalise phone to +254XXXXXXXXX format
                    if (!function_exists('normPhone')) {
                        function normPhone($p) {
                            $p = preg_replace('/[^0-9]/', '', $p);
                            if (substr($p, 0, 3) === '254') return '+' . $p;
                            if (substr($p, 0, 1) === '0')   return '+254' . substr($p, 1);
                            return '+254' . $p;
                        }
                    }
					$PmtTime = date("d/m/Y H:i:s").' HRS';
					$CustDetails = strtoupper($fullName).'('.$billRefNumber.')';
					$CustNum = normPhone($billRefNumber);
					$recipients ='+254115451752,+254112941830,+254114457516,'.$CustNum;
                    $message    = $thirdPartyTransID.' Confirmed.KES '.$transAmount.' unknown payment sent to HAVEN GRAZURI INV. LTD by '.$CustDetails.' on '.$PmtTime.'. Thank you';
                    $from       = 'HavGrazuri';
                    $result   = $sms->send([
                                            'to'      => $recipients,
                                            'message' => $message,
                                            'from' => $from
                                           ]);
				}
	 
    ?>
</div>
</body>
</html>
