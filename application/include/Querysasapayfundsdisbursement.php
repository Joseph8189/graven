<?php include "../../config/session.php"; ?>
<!DOCTYPE html>
<html>
<head>
</head>
<body style="background:#EDEEF0;">
<?php

//Processing C2B Request...
$LnRef = $_GET['Lno'];
$custid = $_GET['custid'];
$LnId = $_GET['LnId'];
                        //Check status of the Loan,
                        $status = mysqli_fetch_assoc(mysqli_query($link, "select * from loan_info where id='$LnId'"));
                        $loanStatus = $status['status'];
                        $disbursement_status = $status['disbursement_status'];
                        $loan_disbursed_by = $status['loan_disbursed_by_id'];
                        $loanAmount = number_format($status['amount'], 2, ".", ",");
                        $disbursed_amount = $status['amount_todisburse'];
                        $payDay = $status['pay_date'];
                        $instalment = number_format($status['amount_topay'], 2, ".", ",");
                        $borrower = $status['borrower'];
                        $loanAccount = $status['baccount'];

                        //Get the Fees for the Loan and it's GL Code
                        $currentLoanFees=mysqli_fetch_assoc(mysqli_query($link,"select gl_code, fee_amount from loan_fees where loan='$LnId'"));
                        $fees_gl_code=$currentLoanFees['gl_code'];
                        $totalFees=$currentLoanFees['fee_amount'];

                        //Get the Interest for the Loan and its GL Code
                        $interest_gl_code='12003';
                        $interest_value=$currentLoanInterest['sum(fee_amount)'];

                        $loan_gl_code = $status['gl_code'];
						//$loan_gl_code = '11002';

                        //Get the Opening Balances of the Loan, Fees and the Interest
                        $loanGLBalance = mysqli_fetch_assoc(mysqli_query($link,"select balance from gl_codes where code='$loan_gl_code'"));
                        $feesGLBalance = mysqli_fetch_assoc(mysqli_query($link,"select balance from gl_codes where code='$fees_gl_code'"));
                        $interestGLBalance = mysqli_fetch_assoc(mysqli_query($link,"select balance from gl_codes where code='$interest_gl_code'"));

                        $gl_loan_balance=$loanGLBalance['balance'];
                        $gl_fees_balance=$feesGLBalance['balance'];
                        $gl_interest_balance=$interestGLBalance['balance'];

                        //Add the double entry to the income GL Code FIXME, add the link for the Income GL Codes
                        //Accumulate for the financial year//
                        $getIncomeCodeInterest = mysqli_fetch_assoc(mysqli_query($link,"select * from gl_codes where name like 'Interest Income%'"));
                        $getIncomeCodeFees = mysqli_fetch_assoc(mysqli_query($link,"select * from gl_codes where name like 'Fee Income%'"));
                        $interest_income_gl = $getIncomeCodeInterest['code'];
                        $fees_income_gl = $getIncomeCodeFees['code'];

                        //Get the balances for the Income Codes
                        $interestIncomeBalance = mysqli_fetch_assoc(mysqli_query($link,"select balance from gl_codes where code='$interest_income_gl'"));
                        $feesIncomeBalance = mysqli_fetch_assoc(mysqli_query($link,"select balance from gl_codes where code='$fees_income_gl'"));
                        $gl_interest_income_balance=$interestIncomeBalance['balance'];
                        $gl_fees_income_balance=$feesIncomeBalance['balance'];

                        //Get banking Details
                        $bankingDetails = mysqli_fetch_array(mysqli_query($link, "SELECT transaction, disbursement_method FROM loan_disbursements WHERE loan='$LnId'"));
                        $bankDetails = json_decode($bankingDetails['transaction'], true);
                        $disburseMethod = $bankingDetails['disbursement_method'];

//Check if transaction was succesfful or not..
		$TRX = mysqli_query($link, "SELECT * FROM b2cpaymentsresults WHERE MerchantLoanRef='$LnRef' ORDER BY id DESC LIMIT 0,1");
		$TRXquery = mysqli_fetch_array($TRX);
		$ResultCode = $TRXquery['ResultCode'];
		$ResultDesc = $TRXquery['ResultDesc'];
		$TransAmount = $TRXquery['TransAmount'];
		$SasaPayAccBalance = $TRXquery['SasaPayAccBalance'];
		$MPesaRef = $TRXquery['MPesaRef'];
		
		if($ResultCode == 0)
		{ 
							// Borrower Details
							$CustId = $custid;
							$CustInfo = mysqli_query($link, "SELECT * FROM borrowers WHERE id= '$CustId'");
							$CustQuery = mysqli_fetch_array($CustInfo);
							$CustName = $CustQuery['fname'].'&nbsp;'.$CustQuery['middlename'].'&nbsp;'.$CustQuery['lname'];
							$CustPhone = mysqli_real_escape_string($link,  '254' . ltrim($CustQuery['phone'], '0'));
							$accountNumber = $CustQuery['account'];
							
							$disbursementData = json_encode($_POST['recipient']);
                            $receiverBank = '';
                            //$account = $_POST['recipient']['accountNumber'];
                            $account = $CustQuery['account'];
                            $payingAccount = '1122';
                            $payout = $TransAmount;
							$tid = $_SESSION['tid'];
							$UserID = $LnId;
							$Status_save = "";
							$loan_update = date('Y-m-d H:i:s');
							$reason = "Loan disbursement";
							//$loanAccount = $LnRef;
							$reference = $MPesaRef;

                            $gl_code='13006';
                            $payingAccount='1122';

                            $permitted_chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
                            $txID = substr(str_shuffle($permitted_chars), 0, 10);

                            //Get the current balance
                            $balance=mysqli_fetch_assoc(mysqli_query($link,"select balance from bank_accounts where accountNumber='1122'"));
                            $currentBalance=$SasaPayAccBalance;
								
								mysqli_query($link, "INSERT INTO loan_statuses (`status`,`added_by`,`added_date`,`loan`,`reason`) VALUES('$Status_save','$tid','$loan_update','$UserID','$reason')");
								
                                mysqli_query($link, "UPDATE loan_info SET status='$Status_save', modified_date = '$loan_update', payment_reference='$reference', status_reason='$reason', modified_by='$tid' WHERE id = '$UserID'") or die(mysqli_error());
								
                                //Credit the Paying Account
                                $finalBalance=$currentBalance-$payout;
                                $transaction = mysqli_query($link,"INSERT INTO system_transactions (`date`,`account`,`transaction`,`opening_balance`,`debit`,`credit`,`balance`,`agent`,`loan`,`tx_id`) VALUES(NOW(),'1122','$account-Loan Disbursement','$currentBalance','0','$payout','$finalBalance','$tid','$UserID','$MPesaRef'))");
																
                                /* $paying_transaction_journal = mysqli_query($link, "INSERT into journal_transactions values (0,NOW(),'$gl_code','$account-Loan Disbursement','$currentBalance','0','$payout','$finalBalance','$tid','$txID','','')");
								*/
								
	$paying_transaction_journal = mysqli_query($link,"INSERT INTO journal_transactions (`date`,`account`,`transaction`,`opening_balance`,`debit`,`credit`,`balance`,`agent`,`tx_id`) VALUES(NOW(),'$gl_code','$account-Loan Disbursement','$currentBalance','0','$payout','$finalBalance','$tid','$MPesaRef')");
								
    mysqli_query($link, "update bank_accounts set balance='$finalBalance' where accountNumber='1122'");
    mysqli_query($link, "update gl_codes set balance='$finalBalance' where code='$gl_code'");

                                //$bankingInfo = mysqli_query($link, "update gl_codes set balance='$finalBalance' where code='$gl_code'");

                                //debit the Loan Account
                               /* $transaction = mysqli_query($link, "INSERT into system_transactions values (0,NOW(),'$loanAccount','Loan Deposit to $accountNumber','0','$payout','','$payout','$tid','$UserID','$txID')");*/
								
	$transaction = mysqli_query($link,"INSERT INTO system_transactions (`date`,`account`,`transaction`,`opening_balance`,`debit`,`credit`,`balance`,`agent`,`loan`,`tx_id`) VALUES(NOW(),'$loanAccount','Loan Deposit to $accountNumber','0','$payout','0','$payout','$tid','$UserID','$MPesaRef'))");
												
    /*$loan_transaction_journal = mysqli_query($link, "INSERT into journal_transactions values (0,NOW(),'$loan_gl_code','Loan Deposit to $accountNumber','0','$payout','','$payout','$tid','$txID','','')");*/
																
	$loan_transaction_journal = mysqli_query($link,"INSERT INTO journal_transactions(`date`,`account`,`transaction`,`opening_balance`,`debit`,`credit`,`balance`,`agent`,`tx_id`) VALUES(NOW(),'$loan_gl_code','Loan Deposit to $accountNumber','0','$payout','0','$payout','$tid','$MPesaRef')");

                                $principalFees = $totalFees + $payout;
                                $finalLoanBalance = $principalFees + $interest_value;

                                //Updated Journal Balances
                                $totalLoanFees=$totalFees+$gl_fees_balance;
                                $totalInterestFees=$interest_value+$gl_interest_balance;
                                $totalPrincipalLoan=$payout+$gl_loan_balance;

                                $totalInterestIncome=$gl_interest_income_balance+$interest_value;
                                $totalFeesIncome=$gl_fees_income_balance+$totalFees;

                                //Update the GL Account Balances
                                //Receivables
                                mysqli_query($link, "update gl_codes set balance='$totalLoanFees' where code='$fees_gl_code'");
                                mysqli_query($link, "update gl_codes set balance='$totalInterestFees' where code='$interest_gl_code'");
                                mysqli_query($link, "update gl_codes set balance='$totalPrincipalLoan' where code='$loan_gl_code'");
                                //Income
                                mysqli_query($link, "update gl_codes set balance='$totalInterestIncome' where code='$interest_income_gl'");
                                mysqli_query($link, "update gl_codes set balance='$totalFeesIncome' where code='$fees_income_gl'");

                                //Get the current balance so that it can be updated....

                                //$transaction_principal = mysqli_query($link, "INSERT into system_transactions values (0,NOW(),'$account','$account-Loan','0','0','$principalAmount','$principalAmount','$tid','$loan_id','$txID')");
                                $transaction_fees = mysqli_query($link, "INSERT into system_transactions values (0,NOW(),'$loanAccount','Loan Fees','$payout','$totalFees','0','$principalFees','$tid','$UserID','$txID')");
                                $transaction_interest = mysqli_query($link, "INSERT into system_transactions values (0,NOW(),'$loanAccount','Loan Interest','$principalFees','$interest_value','0','$finalLoanBalance','$tid','$UserID','$txID')");

                                //Journal Entries for Fees and Interest (Debit)
                                $fees_transaction_journal = mysqli_query($link, "INSERT into journal_transactions values (0,NOW(),'$fees_gl_code','Loan Fees $loanAccount','$payout','$totalFees','','$principalFees','$tid','$txID','','')");
                                $interest_transaction_journal = mysqli_query($link, "INSERT into journal_transactions values (0,NOW(),'$interest_gl_code','Loan Interest $loanAccount','$principalFees','$interest_value','','$finalLoanBalance','$tid','$txID','','')");

                                //Journal Entries for Fees and Interest (Credit)
                                $fees_income_journal = mysqli_query($link, "INSERT into journal_transactions values (0,NOW(),'$fees_income_gl','Loan Fees $loanAccount','$gl_fees_income_balance','','$totalFees','$totalFeesIncome','$tid','$txID','','')");
                                $interest_income_journal = mysqli_query($link, "INSERT into journal_transactions values (0,NOW(),'$interest_income_gl','Loan Interest $loanAccount','$gl_interest_income_balance','','$interest_value','$totalInterestIncome','$tid','$txID','','')");


                                mysqli_query($link, "INSERT INTO loan_disbursements (loan, disbursement_date, transaction, disbursement_method) VALUES ('$UserID', NOW(), '$disbursementData', '$loan_disbursed_by')");
						
						
					    echo '<meta http-equiv="refresh" content="6;url=../../application/disbursementsuccesful.php?loanId='. $LnId . '&id=' . $custid .'">';
			
		}else{
						$_SESSION['loandisbursementerror'] = $ResultDesc;
                        echo '<meta http-equiv="refresh" content="6;url=../../application/disbursementfailed.php?loanId='. $LnId . '&id=' . $custid .'">';
		}

?> 
<br/><br><br><br/><br><br><br/><br><br><br/><br><br>
<div class="box-body">
    
         <div style="text-align:center;                  
		                               margin-left: auto;
                                       margin-right: auto; 
					                   vertical-align:bottom; 
		                               border-radius: 10px;
									   background: #fff;
									   box-shadow: 0 10px 30px 0 #6d7275;
									   color:#000;
									   padding: 2px; 
									   width: 540px;
									   height: 320px; ">
          
	            <a href="index.php"><img src="../assets/sysimages/progressgif.gif" width="85px" height="85px" alt="Spinner Image"></a><br/><br/>
				<br/><strong> Quering & Updating disbursement status </strong>
				<br><br><br><br><br>
        </div>
		
</div>
</div>
</body>
</html>