
<?php

$getCompanyInfo = mysqli_query($link, "SELECT * FROM systemset") or die(mysqli_error($link));
$companyInfo = mysqli_fetch_assoc($getCompanyInfo);

$logo = $companyInfo['image'];
$companyName = $companyInfo['name'];
$companyEmail = $companyInfo['email'];
$regNo = $companyInfo['registration'];
$mobile = $companyInfo['mobile'];

$id = $_GET['loanId'];
$select = mysqli_query($link, "SELECT * FROM loan_info where id='$id'") or die (mysqli_error($link));
while ($row = mysqli_fetch_array($select)) {
    $id = $row['id'];
    ?>

    <div class="modal fade" id="lnRESC<?php echo $id; ?>" role="dialog">
        <div class="modal-dialog" style="width: 724px;">
            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <p style="text-align: center; color: #b64735; font-size: 25px;"><strong> Restructure Loan Agreement & Terms </strong></p>
                </div>
                <div class="modal-body">

                    <?php
                    $search = mysqli_query($link, "SELECT * FROM systemset");
                    $get_searched = mysqli_fetch_array($search);
                    ?>

                    <form class="form-horizontal" method="post" enctype="multipart/form-data">

                        
                        <?php
                        //Check status of the Loan,
                        $status = mysqli_fetch_assoc(mysqli_query($link, "select * from loan_info where id='$id'"));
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
                        $currentLoanFees=mysqli_fetch_assoc(mysqli_query($link,"select gl_code, sum(fee_amount) from loan_fees where loan='$id' and fee_name!='Interest' group by gl_code"));
                        $fees_gl_code=$currentLoanFees['gl_code'];
                        $totalFees=$currentLoanFees['sum(fee_amount)'];

                        //Get the Interest for the Loan and its GL Code
                        $currentLoanInterest=mysqli_fetch_assoc(mysqli_query($link,"select gl_code, sum(fee_amount) from loan_fees where loan='$id' and fee_name='Interest' group by gl_code"));
                        $interest_gl_code=$currentLoanInterest['gl_code'];
                        $interest_value=$currentLoanInterest['sum(fee_amount)'];

                        $loan_gl_code = $status['gl_code'];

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
                        $bankingDetails = mysqli_fetch_array(mysqli_query($link, "SELECT transaction, disbursement_method FROM loan_disbursements WHERE loan='$id'"));
                        $bankDetails = json_decode($bankingDetails['transaction'], true);
                        $disburseMethod = $bankingDetails['disbursement_method'];

                        switch ($disburseMethod) {
                            case "Online Transfer":
                                $bankName = str_replace("_"," ", $bankDetails['bankName']);
                                $accountName = $bankDetails['accountName'];
                                $branchName = str_replace("_"," ", $bankDetails['branchName']);;
                                $accountNumber = $bankDetails['accountNumber'];
                                $branchCode = $bankDetails['branchCode'];
                                $typeOfAccount = $bankDetails['accountType'];
                                break;
                            case "Mobile Money":
                                $bankName = $bankDetails['bankName'];
                                $accountNumber = $bankDetails['accountNumber'];
                                break;
                        }

                        //Get names of borrower
                        $names = mysqli_fetch_assoc(mysqli_query($link, "select * from borrowers where id='$borrower'"));
                        $borrowerid = $names['id'];
                        $fname = $names['fname'];
                        $lname = $names['lname'];
                        $phone = $names['phone'];
                        $email = $names['email'];
                        $customer = $names['fname'].'  '.$names['lname'];
                        ?>
                        <div class="form-group" >
						<input type="hidden" value="<?php echo $borrowerid; ?>" name="borrowerid">
						<input type="hidden" value="<?php echo $loanAccount; ?>" name="loanAccount">
						<input type="hidden" value="<?php echo $loanAccount.'R'; ?>" name="NewloanAccount">
						<input type="hidden" value="<?php echo $id; ?>" name="loanID">
						<input type="hidden" value="<?php echo $id; ?>" name="userid">
						<!-- <input type="hidden" value="<?php echo number_format($expectedBalance - $totalPaid, 2, ".", ","); ?>" name="currentlnbal">-->
						   <div class="row">
								<label for="membership" class="col-sm-5 control-label"> Loan Account No</label>
								<div class="col-sm-6">
											<input type="text"
												   name="loanAccountXX"
												   class="form-control"
												   placeholder="<?php echo $loanAccount.' ['.$customer.'] ' ; ?>"
												   disabled />
								
								</div>
							</div><br/>
						    <div class="row">
								<label for="membership" class="col-sm-5 control-label"> Initial / Current Loan Balance </label>
								<div class="col-sm-6">
											<input type="number"
												   name="currentlnbal"
												   class="form-control"
												   style="text-align:right; font-weight: bold;"
												   step="10"
												   onkeyup="updateMaximumAvailable()"
												   placeholder="<?php echo number_format($expectedBalance - $totalPaid, 2, ".", ","); ?>"
												    />
								
								</div>	
							</div><br/>
						    <div class="row">
									<label for="membership" class="col-sm-5 control-label"> Fine / Penalty Charges Applied </label>
									<div class="col-sm-6">
										<input type="number"
											   name="fineaaplied"
											   class="form-control"
											   style="text-align:right; font-weight: bold;"
											   step="100"
											   onkeyup="updateMaximumAvailable()"
											   min="0.00"
											   id="additionalFixed"
											   placeholder="0.00"
											   required />
									</div>
							</div><br/>
						    <div class="row">
									<label for="membership" class="col-sm-5 control-label"> % Intrest Applied </label>
									<div class="col-sm-6">
										<input type="number"
											   name="intrest"
											   class="form-control"
											   style="text-align:right; font-weight: bold;"
											   step="1"
											   onkeyup="updateMaximumAvailable()"
											   min="10"
											   max="20"
											   id="additionalFixed"
											   placeholder="0.00"
											   required />
									</div>
							</div><br/>
						    <div class="row">
									<label for="membership" class="col-sm-5 control-label"> Payable in Equal Instalments Of </label>
									<div class="col-sm-6">
										<input type="number"
											   name="instalments"
											   class="form-control"
											   style="text-align:right; font-weight: bold;"
											   step="100"
											   onkeyup="updateMaximumAvailable()"
											   min="0.00"
											   id="additionalFixed"
											   placeholder="0.00"
											   required />
									</div>
							</div><br/>
						    <div class="row">
									<label for="membership" class="col-sm-5 control-label"> Repayment Cycle </label>
									<div class="col-sm-6">
										<input type="text"
											   name="repaymentcycle"
											   class="form-control"
											   step="100"
											   onkeyup="updateMaximumAvailable()"
											   min="0.00"
											   id="additionalFixed"
											   placeholder="WEEKLY"
											   disabled />
									</div>
							</div><br/>
						    <div class="row">
									<label for="membership" class="col-sm-5 control-label"> Loan Officer </label>
									<div class="col-sm-6">
										<input type="text"
											   name="LoanOfficer"
											   class="form-control"
											   id="additionalFixed"
											   required />
									</div>
							</div><br/>
						    <div class="row">
									<label for="membership" class="col-sm-5 control-label"> 1<sup>st</sup> Approver </label>
									<div class="col-sm-6">
										<input type="text"
											   name="approver1"
											   class="form-control"
											   id="additionalFixed"
											   required />
									</div>
							</div><br/>
						    <div class="row">
									<label for="membership" class="col-sm-5 control-label"> 2<sup>nd</sup> Approver </label>
									<div class="col-sm-6">
										<input type="text"
											   name="approver2"
											   class="form-control"
											   id="additionalFixed"
											   required />
									</div>
							</div>		
                        </div>


                        <div class="modal-footer" align="center" style="align-content: center">
                            <button type="submit" name="update_status666" class="btn btn-flat btn-primary"><i class="fa fa-floppy-o" aria-hidden="true"></i>
&nbsp; Save
                            </button>
                            <button class="btn btn-flat btn-danger" data-dismiss="modal" aria-hidden="true"><i class="fa fa-ban" aria-hidden="true"></i>
&nbsp; Cancel Process
                            </button>
                        </div>
                    </form>
                </div>

                <?php
                if (isset($_POST['update_status'])) {

                    $Status_save = $_POST['Status'];
					
					if($Status_save =="Pending Disbursement")
					{
						$Dstatus="PENDING_DISB";
					}else{
						$Dstatus="LOAN_DECLINED";
					}

                    $UserID = $_POST['userid'];
                    if (isset($_POST['reference'])) {
                        $reference = $_POST['reference'];
                    } else {
                        $reference = "";
                    }
                    if (isset($_POST['reason'])) {
                        $reason = $_POST['reason'];
                    } else {
                        $reason = "";
                    }

                    $loan_update = date('Y-m-d H:i:s');
                    $tid = $_SESSION['tid'];
                    // echo "xhr.open(\"GET\", 'https://api.smsportal.com/api5/http5.aspx?Type=sendparam&username=serumula&password=5erumul@2020&numto=266$phone&data1=$content', true);";

                    if($Status_save!==""){
                        mysqli_query($link, "insert into loan_statuses values (0,'$Status_save','$tid','$loan_update','$UserID','$reason')");
                        mysqli_query($link, "UPDATE loan_info SET status='$Status_save', disbursement_status='$Dstatus',modified_date = '$loan_update', payment_reference='$reference', status_reason='$reason', modified_by='$tid' WHERE id = '$UserID'") or die(mysqli_error());
                    }

                    //Get User of the ID//
                    $borrower = mysqli_fetch_assoc(mysqli_query($link, "select * from loan_info where id='$UserID'"));
                    $borrowerId = $borrower['borrower'];
                    $loanAmount = $borrower['amount'];
                    $Disb_Amount = $borrower['amount_todisburse'];
                    $applicationDate = $borrower['date_release'];
                    $instalmentAmount = $borrower['amount_topay'];
                    $loanDuration = $borrower['loan_duration']." ".$borrower['loan_duration_period'];

                    switch ($Status_save) {
                       case "":
					         //echo "<script>window.location='Qdisburseloan.php?loanId=" . $UserID . "&id=" . $borrowerId . "'; </script>";
							 
                            $disbursementData = json_encode($_POST['recipient']);
                            $receiverBank = $_POST['recipient']['bankName'];
                            $account = $_POST['recipient']['accountNumber'];
                            $payingAccount = $_POST['recipient']['fromAccount'];
                            $payout = $_POST['recipient']['disbursedAmount'];

                            $gl_code=explode("-",$payingAccount)[0];
                            $payingAccount=explode("-",$payingAccount)[1];

                            $permitted_chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
                            $txID = substr(str_shuffle($permitted_chars), 0, 10);


                            //Get the current balance
                            $balance=mysqli_fetch_assoc(mysqli_query($link,"select balance from bank_accounts where accountNumber='$payingAccount'"));
                            $currentBalance=$balance['balance'];

                            if($currentBalance>=$payout) {
                                mysqli_query($link, "insert into loan_statuses values (0,'$Status_save','$tid','$loan_update','$UserID','$reason')");
                                mysqli_query($link, "UPDATE loan_info SET status='$Status_save', modified_date = '$loan_update', payment_reference='$reference', status_reason='$reason', modified_by='$tid' WHERE id = '$UserID'") or die(mysqli_error());
                                //Credit the Paying Account
                                $finalBalance=$currentBalance-$payout;
                                $transaction = mysqli_query($link, "INSERT into system_transactions values (0,NOW(),'$payingAccount','$account-Loan Payout','$currentBalance','0','$payout','$finalBalance','$tid','','$txID')");
                                $paying_transaction_journal = mysqli_query($link, "INSERT into journal_transactions values (0,NOW(),'$gl_code','$account-Loan Payout','$currentBalance','0','$payout','$finalBalance','$tid','$txID','','')");

                                mysqli_query($link, "update bank_accounts set balance='$finalBalance' where accountNumber='$payingAccount'");
                                mysqli_query($link, "update gl_codes set balance='$finalBalance' where code='$gl_code'");


                                //$bankingInfo = mysqli_query($link, "update gl_codes set balance='$finalBalance' where code='$gl_code'");

                                //debit the Loan Account
                                $transaction = mysqli_query($link, "INSERT into system_transactions values (0,NOW(),'$loanAccount','Loan Deposit to $accountNumber','0','$payout','','$payout','$tid','$UserID','$txID')");
                                $loan_transaction_journal = mysqli_query($link, "INSERT into journal_transactions values (0,NOW(),'$loan_gl_code','Loan Deposit to $accountNumber','0','$payout','','$payout','$tid','$txID','','')");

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
                                
                                $content = "PFS: Hi $fname $lname, Your loan for $loanAmount from $companyName have been paid to $accountNumber, first instalment of M$instalment is payable per month from $payDay.";
                                //SEND SMS Notif
                                include __DIR__ . "/../../notifs/notifs.php";
                                
                        					$disbTime = date("d/m/Y H:i:s A");
                        					$CustDetails = strtoupper($fname).' '.strtoupper($lname);
                        					$CustNum =substr_replace($phone,"+254",0,1);
                        					$recipients ='+254112941830,+254114457516,'.$CustNum;
                                            //$message    = 'Dear, '.$CustDetails.' Your HAVEN GRAZURI loan Acc '.$loanAccount.' has been updated on '.$disbTime.'. Loan Balance is KES '.number_format($loanAmount,2);
                                            $message    = 'Dear, '.$CustDetails.' Your HAVEN GRAZURI loan Acc '.$loanAccount.' created on '.$disbTime.'. is now active KES '.$Disb_Amount.' has been credited to your MPesa account, '.$CustNum.'.Loan Balance is KES '.number_format($loanAmount,2);
                                            $from       = 'HavGrazuri';
                                            $result   = $sms->send([
                                                                    'to'      => $recipients,
                                                                    'message' => $message,
                                                                    'from' => $from
                                                                   ]);
                                
                                // END OF Send SMS
                                
                            }else{
                                echo '<div class="alert alert-danger" >
                                        <a href = "#" class = "close" data-dismiss= "alert"> &times;</a>
                                         Chosen disbursing account does not have enough balance to make a transfer, please choose a differnt account!&nbsp; &nbsp;&nbsp;
                                           </div>';
                            }
					   break;
                        case "Pending Disbursement":
                            $loanStatus = "approved";
                            $content = "PFS: Hi $fname $lname, your loan application has been $loanStatus. Thank you for choosing $companyName.";
                            $contentApproval = "Application Date: <b>$applicationDate</b><br> Loan Period: <b>$loanDuration</b><br> Instalment: <b>$instalment</b><br> First Due Date: <b>$payDay</b>";
                            break;
                        case "DECLINED":
                            $loanStatus = "declined";
                            $content = "PFS: Hi $fname $lname, your loan application has been $loanStatus. Thank you for choosing $companyName.";
                            break;
                        case "Z":
                        case "C":
                            $loanStatus = "closed";
                        $content = "PFS: Hi $fname $lname, your loan application has been $loanStatus. Thank you for choosing $companyName.";
                        break;
                        case "D":
                            $loanStatus = "disputed";
                            $content = "PFS: Hi $fname $lname, your loan application has been $loanStatus. Thank you for choosing $companyName.";
                            break;
                        case "E":
                            $loanStatus = "extended";
                            $content = "PFS: Hi $fname $lname, your loan application has been $loanStatus. Thank you for choosing $companyName.";
                            break;
                        case "L":
                            $loanStatus = "handed over";
                            $content = "PFS: Hi $fname $lname, your loan application has been $loanStatus. Thank you for choosing $companyName.";
                            break;
                        case "T":
                            $loanStatus = "settled";
                            $content = "PFS: Hi $fname $lname, your loan application has been $loanStatus. Thank you for choosing $companyName.";
                            break;
                        case "W":
                            $loanStatus = "written off";
                            $content = "PFS: Hi $fname $lname, your loan application has been $loanStatus. Thank you for choosing $companyName.";
                            break;
                        case "P":
                            $loanStatus = "paid up";
                            $content = "PFS: Hi $fname $lname, your loan application has been $loanStatus. Thank you for choosing $companyName.";
                            break;
                        default:
                            $loanStatus ="";
                    }

                    // Send SMS via Africa's Talking
                    if (!empty($phone) && !empty($content)) {
                        require_once __DIR__ . '/../../notifs/notifs.php';
                        if (!function_exists('normPhone')) {
                            function normPhone($p) {
                                $p = preg_replace('/[^0-9]/', '', $p);
                                if (substr($p, 0, 3) === '254') return '+' . $p;
                                if (substr($p, 0, 1) === '0')   return '+254' . substr($p, 1);
                                return '+254' . $p;
                            }
                        }
                        $adminNums = '+254112941830,+254114457516,+254758587153';
                        $custNum = normPhone($phone);
                        $smsRecipients = ($custNum === '+254725146552' || $custNum === '+2547480045922')
                            ? $adminNums
                            : $adminNums . ',' . $custNum;
                        try {
                            $sms->send(['to' => $smsRecipients, 'message' => $content, 'from' => 'HavGrazuri']);
                        } catch (Exception $_e) {
                            error_log('Reschedule SMS failed: ' . $_e->getMessage());
                        }
                    }
                    $logo=str_replace("../","","$logo");
                    $location=$baseURL."".$logo;
                   $image = "<img src='$location' style='max-width: 283px; max-height: 93px' alt='logo' class='img-responsive'/></body></html>";

                    $to = "$email";
                    $FromEmail = "admin@sbs-eazy.loans"; //Should Company Email
                    $subject = "$companyName - Loan Status";
                    $body .= "<html><head></head><body>";
                    $body .= "<img src='$location' alt='' /></body></html>";
                    $body .= "Dear <b>$fname $lname</b>,<br><br>";
                    $body .= "\n\nThis message is to confirm the status of your loan application.<br><br>";
                    $body .= "\n";
                    $body .= "\n";
                    $body .= "\n<b>The details for the loan application are below: </b><br><br>";
                    $body .= "\n";
                    $body .= "\n";
                    if($loanStatus!=="approved") {
                        $body .= "\n<b>$content</b>";
                    }else{
                        $body .= "\n$contentApproval";
                    }
                    $body .= "\n";
                    $body .= "<br><br>Regards.";
                    $body .= "<br>$companyName - $mobile.";
                    $body .= "<br>A Registered Financial Services Provider $regNo.";
                    $body .= "<br>$companyEmail.";
                    $headers = "Content-type: text/html; charset=iso-8859-1\r\n";
                    $headers .= "From: ".$companyName." <".$FromEmail.">";

                    mail($to, $subject, $body, $headers);


                    $smsLength=strlen($content);
                    $messages=ceil($smsLength/160);
                    mysqli_query($link, "insert into sms_messages values(0,'$phone','$content',NOW(),'','','$UserID','$smsLength','$messages')");

                    echo "<script>window.location='viewborrowersloan.php?loanId=" . $UserID . "&id=" . $borrowerId . "'; </script>";


                }

                ?>
            </div>
        </div>
    </div>
<?php } ?>

<!--<script type="text/javascript" src="http://ajax.googleapis.com/ajax/libs/jquery/1.8.3/jquery.min.js"></script>
<script type="text/javascript">
    $(function () {
        $("#loanStatus").change(function () {
            if ($(this).val() !== "Approve") {
                $("#reason").show();
            }
            else if ($(this).val() === "Approve") {
                $("#reference").show();
            } else {
                $("#reference").hide();
            }
        });
    });
</script>-->


<script type="text/javascript">
    <?php
    //Get All Bank Accounts
            $accounts = mysqli_query($link,"select * from bank_accounts where transactionType='$loan_disbursed_by'");
    ?>
    function showfield(name) {
        if (name !== '')
            document.getElementById('disbursement').innerHTML = '<div class="form-group">\n' +
                '    <label for="" class="col-sm-3 control-label">Reason for status</label>\n' +
                '    <div class="col-sm-8"><input type="text" placeholder="Please Enter reason for change in status" class="form-control" name="reason" id="reason" required>\n' +
                '    </div>\n' +
                '</div>';

        else if (name === '')
        <?php if ($loan_disbursed_by == "Cheque"){ ?>
            document.getElementById('disbursement').innerHTML = '<div class="form-group">\n' +
                '                            <label for="" class="col-sm-6 control-label">Cheque Number</label>\n' +
                '                            <div class="col-sm-6"><input type="text" placeholder="Please Enter Cheque Number" class="form-control" name="reference" id="reference" required></div></div>';

        <?php } ?>
        <?php if ($loan_disbursed_by == "Online Transfer"){ ?>
        document.getElementById('disbursement').innerHTML = '<div class="col-sm-6"><div class="form-group">\n' +
            '                            <label for="" class="col-sm-5 control-label">Account Name</label>\n' +
            '                            <div class="col-sm-7"><input type="text" placeholder="Account Name" class="form-control" name="recipient[accountName]"  id="accountName" value="<?php echo $accountName; ?>" required></div></div></div>' +
            '                            <div class="col-sm-6"><div class="form-group"><label for="" class="col-sm-5 control-label">Account Type</label>\n' +
            '                            <div class="col-sm-7"><input type="text" placeholder="Account Type" class="form-control" name="recipient[accountType]" id="accountType"  value=" <?php echo $typeOfAccount; ?>" required></div></div></div>' +
            '<div class="col-sm-6"><div class="form-group">\n' +
            '                            <label for="" class="col-sm-5 control-label">Bank Name</label>\n' +
            '                            <div class="col-sm-7"><select class="form-control" name="recipient[bankName]" id="bankName" required><option><?php echo $bankName; ?></option></select></div></div></div>' +
            '                            <div class="col-sm-6"><div class="form-group"><label for="" class="col-sm-5 control-label">Branch Name</label>\n' +
            '                            <div class="col-sm-7"><input type="text" placeholder="Branch Name" class="form-control" name="recipient[branchName]" id="branchName"  value="<?php echo $branchName; ?>" required></div></div></div>' +
            '<div class="col-sm-6"><div class="form-group">\n' +
            '                            <label for="" class="col-sm-5 control-label">Account Number</label>\n' +
            '                            <div class="col-sm-7"><input type="number" placeholder="Account No." min="0" class="form-control" name="recipient[accountNumber]" id="bankAccountNumber"  value="<?php echo $accountNumber; ?>" required></div></div></div>' +
            '                            <div class="col-sm-6"><div class="form-group"><label for="" class="col-sm-5 control-label">Branch Code</label>\n' +
            '                            <div class="col-sm-7"><input type="number" placeholder="Branch Code" min="0" class="form-control" name="recipient[branchCode]" id="branchCode"  value="<?php echo $branchCode; ?>" required></div></div></div>' +
            '<div class="col-sm-6"><div class="form-group">\n' +
            '                            <label for="" class="col-sm-5 control-label">Transfer Amount: </label>\n' +
            '                            <div class="col-sm-7"><input type="number" placeholder="Transfer Amount" value="<?php echo $disbursed_amount; ?>" readonly min="0" class="form-control" name="recipient[disbursedAmount]" id="disbursedAmount" required></div></div></div>'+
            '<div class="col-sm-6"><div class="form-group">\n' +
            '                            <label for="" class="col-sm-5 control-label">From Account: </label>\n' +
            '                            <div class="col-sm-7"><select class="form-control" name="recipient[fromAccount]" id="disburseAccount" required><option value="">Select</option><?php while($row=mysqli_fetch_assoc($accounts)){ ?><option value="<?php echo $row['gl_code']; ?>-<?php echo $row['accountNumber']; ?>"><?php echo $row['gl_code']; ?>-<?php echo $row['bankName']." - ".$row['accountNumber']." - Bal (".$row['balance'].")"; ?></option><?php } ?></select></div></div></div>';



        <?php } ?>
        <?php if ($loan_disbursed_by == "Cash"){ ?>
        document.getElementById('disbursement').innerHTML = '<div class="form-group">\n' +
            '                            <label for="" class="col-sm-6 control-label">Receipt Number</label>\n' +
            '                            <div class="col-sm-6"><input type="text" placeholder="Receipt Number" class="form-control" name="reference" id="reference" required></div></div>';

        <?php } ?>
        <?php if ($loan_disbursed_by == "Mobile Money"){ ?>
        document.getElementById('disbursement').innerHTML = '<div class="form-group">\n' +
            '                            <label for="" class="col-sm-4 control-label">Mobile Money Service</label>\n' +
            '                            <div class="col-sm-7"><select name ="recipient[serviceProvider]"  class="form-control"  required><option><?php echo $bankName; ?></option></select></div></div>' +
            '<div class="form-group">\n' +
            '                            <label for="" class="col-sm-4 control-label">Mobile Money Number</label>\n' +
            '                            <div class="col-sm-7"><input type="text" placeholder="Mobile Money Reference" class="form-control" name="recipient[accountNumber]" id="reference" value="<?php echo $accountNumber; ?>" required></div></div>\n' +
            '<div class="col-sm-6"><div class="form-group">\n' +
            '                            <label for="" class="col-sm-5 control-label">Transfer Amount: </label>\n' +
            '                            <div class="col-sm-7"><input type="number" placeholder="Transfer Amount" value="<?php echo $disbursed_amount; ?>" readonly min="0" class="form-control" name="recipient[disbursedAmount]" id="disbursedAmount" required></div></div></div>' +
            '<div class="col-sm-6"><div class="form-group">\n' +
            '                            <label for="" class="col-sm-5 control-label">From Account: </label>\n' +
            '                            <div class="col-sm-7"><select class="form-control" name="recipient[fromAccount]" id="disburseAccount" required><option value="">Select</option><?php while($row=mysqli_fetch_assoc($accounts)){ ?><option value="<?php echo $row['gl_code']; ?>-<?php echo $row['accountNumber']; ?>"><?php echo $row['gl_code']; ?>-<?php echo $row['bankName']." - ".$row['accountNumber']." - Bal (".$row['balance'].")"; ?></option><?php } ?></select></div></div></div>';

        <?php } ?>
    }
</script>
