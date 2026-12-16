<?php
//=============================================================+
// PAUL KYULE MUTUA                                            +
//=============================================================+

require('session.php');
include_once('tcpdf_include.php');

$_SESSION['getCompanyInfo'] = mysqli_query($link, "SELECT * FROM systemset") or die(mysqli_error($link));
$_SESSION['companyInfo'] = mysqli_fetch_assoc($_SESSION['getCompanyInfo']); 

$_SESSION['id'] = $_GET['id'];
$_SESSION['loanId'] = $_GET['loanId'];
$_SESSION['client'] = mysqli_query($link, "SELECT * FROM borrowers WHERE id='$_SESSION[id]'") or die (mysqli_error($link));
$_SESSION['clientinfo'] = mysqli_fetch_assoc($_SESSION['client']);
$_SESSION['borrower'] = $_SESSION['clientinfo']['id'];

$_SESSION['loan'] = mysqli_query($link, "SELECT * FROM loan_info WHERE borrower='$_SESSION[id]' and id='$_SESSION[loanId]'");
$_SESSION['loaninfo'] = mysqli_fetch_assoc($_SESSION['loan']);
$account = $loaninfo['baccount'];
$loan_duration = $loaninfo['loan_duration'];
$expectedBalance = $loaninfo['balance'];
$principal = $loaninfo['amount'];

$totalPayments = mysqli_fetch_assoc(mysqli_query($link, "SELECT sum(amount_to_pay) FROM payments WHERE customer = '$_SESSION[borrower]' and account='$account'"));
$totalPaid = $totalPayments['sum(amount_to_pay)'];
$outstanding = $expectedBalance - $totalPaid;

// create new PDF document
$pdf = new TCPDF('', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('HAVEN GRAZURI LIMITED - LOAN REPAYMENT SCHEDULE');
$pdf->SetTitle('LOAN REPAYMENT SUMMARY AS AT | No. '.date('Y/m/d H:i:s'));
$pdf->SetSubject('TCPDF Tutorial');
$pdf->SetKeywords('TCPDF, PDF, example, test, guide');
//$pdf->Ln(35);

// set default header data
$pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, 'HAVEN GRAZURI LIMITED',array(0, 64, 255), array(0, 64, 128));

// set header and footer fonts
$pdf->setHeaderFont(array(PDF_FONT_NAME_MAIN, '', 8));
$pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

// set default monospaced font
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

// set margins
$pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

// set auto page breaks
$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

// set image scale factor
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

// set some language-dependent strings (optional)
if (@file_exists(dirname(__FILE__).'/lang/eng.php')) {
	require_once(dirname(__FILE__).'/lang/eng.php');
	$pdf->setLanguageArray($l);
}

// IMPORTANT: disable font subsetting to allow users editing the document
$pdf->setFontSubsetting(false);
$pdf->SetFont('helvetica', '', 10, '', false);
//$pdf->AddPage();
$pdf->AddPage("L");
$pdf->setFontSubsetting(true);
$pdf->SetFont('helvetica', '', 9, '', true);

 function rfq_header()  
 {       
	  $output .= '
						<table cellspacing="0" cellpadding="1" width="100%">
							<tr>
								<td width="100%"><span style="text-align: center; font-size:14px;"> <strong> LOAN REPAYMENT SCHEDULE </strong>
								<br/><strong>'.strtoupper($_SESSION['clientinfo']['fname'] . "  ".$_SESSION['clientinfo']['lname']).'</strong>
								<br/><small> As At '.date('Y-m-d').'</small></span></td>
							</tr>
							<tr>
								<td width="100%"><br/></td>
							</tr>
						</table>';  
    return $output;  
 }

 $html=rfq_header();
 $html .= '</table>';
 
 function document_details()  
 {       
      $output .= '
						<table cellspacing="0" cellpadding="1" style="font-size:8px;  border-collapse: collapse;">
                            <tr>  							
								<td width="30%">'.'Report Generated On : '.date('Y-m-d').'</td> 
							</tr>';  
    return $output;  
 } 
 
 $html2=document_details();
 $html2 .= '</table>'; 
 
 function invsummary()  
 {       
      $output .= '  <table cellspacing="0" cellpadding="1" style="font-size:10px; margin-left: auto; margin-right: auto; width :100%;">
	                 <tr>
						 
						<td width="100%">
								<table cellspacing="0" cellpadding="1" style="border-radius: 4px;
																			  border: 1px solid #093d85;
																			  background-color: #1f618d;
																			  transition: .3s;
																			  padding:4px 4px 4px 4px;
																			  font-size:11px;
																			  color: #fff;">

									<tr>  							
										<td width="100%" style="font-size:20px; font-weight:900px; text-align:center;"><b>Summary</b></td> 
									</tr>
									<tr> 
										<td width="100%" style="font-size:11px; text-align:left;">'.' &nbsp; </td> 
									</tr>
									<tr> 
										<td width="5%" style="font-size:11px; text-align:left;">'.'<b> &nbsp; </b></td> 
										<td width="10%" style="font-size:12px; text-align:left;">'.'<b> All Invoices </b></td> 
										<td width="3%"  style="font-size:12px; text-align:left;">'.'<b> : </b></td> 
										<td width="32%" style="font-size:12px; text-align:left;">'.$_SESSION['clientinfo']['lname'].'<b></b></td> 
										
										
										<td width="5%" style="font-size:11px; text-align:left;">'.'<b> &nbsp; </b></td> 
										<td width="10%" style="font-size:12px; text-align:left;">'.'<b> Total Debits </b></td> 
										<td width="3%"  style="font-size:12px; text-align:left;">'.'<b> : </b></td> 
										<td width="32%" style="font-size:12px; text-align:left;">'.'<b> 0.00 KES</b></td> 
										
									</tr>
									<tr> 
										<td width="5%" style="font-size:11px; text-align:left;">'.'<b> &nbsp; </b></td>
										<td width="10%" style="font-size:11px; text-align:left;">'.'<b> Fully Paid </b></td> 
										<td width="3%"  style="font-size:11px; text-align:left;">'.'<b> : </b></td> 
										<td width="32%" style="font-size:11px; text-align:left;">'.'<b> 0.00 </b></td> 
										
										
										<td width="5%" style="font-size:11px; text-align:left;">'.'<b> &nbsp; </b></td> 
										<td width="10%" style="font-size:12px; text-align:left;">'.'<b> Total Credits </b></td> 
										<td width="3%"  style="font-size:12px; text-align:left;">'.'<b> : </b></td> 
										<td width="32%" style="font-size:12px; text-align:left;">'.'<b> 0.00 KES</b></td> 
									</tr>
									<tr> 
										<td width="5%" style="font-size:11px; text-align:left;">'.'<b> &nbsp; </b></td>
										<td width="10%" style="font-size:11px; text-align:left;">'.'<b> Partially Paid </b></td> 
										<td width="3%"  style="font-size:11px; text-align:left;">'.'<b> : </b></td> 
										<td width="32%" style="font-size:11px; text-align:left;">'.'<b> 0.00 </b></td> 
										
										
										<td width="5%" style="font-size:11px; text-align:left;">'.'<b> &nbsp; </b></td> 
										<td width="10%" style="font-size:12px; text-align:left;">'.'<b> Balance Due</b></td> 
										<td width="3%"  style="font-size:12px; text-align:left;">'.'<b> : </b></td> 
										<td width="32%" style="font-size:12px; text-align:left;">'.'<b> 0.00  KES</b></td> 
									</tr>
									<tr> 
										<td width="5%" style="font-size:11px; text-align:left;">'.'<b> &nbsp; </b></td>
										<td width="10%" style="font-size:11px; text-align:left;">'.'<b> UnPaid </b></td> 
										<td width="3%"  style="font-size:11px; text-align:left;">'.'<b> : </b></td> 
										<td width="32%" style="font-size:11px; text-align:left;">'.'<b> 0.00 </b></td> 
									</tr>
									<tr> 
										<td width="100%" style="font-size:11px; text-align:left;">'.' &nbsp; </td> 
									</tr>
									<tr> 
										<td width="100%" style="font-size:11px; text-align:left;">'.' &nbsp; </td> 
									</tr>
								</table>			
										
						</td> 
					 </tr>
					</table>';  
    return $output;  
 }

 $html3=invsummary();
 $html3 .= '</table>';
 
function requested_items()  
	 {       
		  $output .= '
							<table cellspacing="0" cellpadding="1" style="font-size:9px; border: 1px solid black;">
								<tr style="font-size:10px; background-color:#1f618d; color:#fff; border: 1px solid black; border-collapse: collapse;">
									<td width="4%"><strong>   No.                        </strong><br/></td>
									<td width="10%"><strong>  DATE                       </strong><br/></td>
									<td width="30%"><strong>  NARRATION                  </strong><br/></td>
									<td width="15%"><strong>  PRINCIPAL DUE              </strong><br/></td>
									<td width="15%"><strong>  INSTALMENT                 </strong><br/></td>
									<td width="15%"><strong>  PAID                       </strong><br/></td>
									<td width="15%"><strong>  PENDING DUE                </strong><br/></td>
									<td width="15%"><strong>  PRINCIPAL BALANCE          </strong><br/></td>
								</tr>
								<tr style="padding:10px; font-size:10px; background-color:#f9f9f9; color:#fff; border-bottom: 1px solid #222">
								<td width="4%" style="border: 1px solid grey;"></td>
								<td width="10%" style="border: 1px solid grey;"></td>
								<td width="30%" style="border: 1px solid grey;"></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"><strong></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"><strong></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"><strong></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"><strong>'.'    '.number_format($loaninfo['amount'],2).'  </strong></td>
								
						</tr>'; 
		  return $output;  
	 } 
 
 function paidinstalments()  
	 {       
		$paidinstalments='';		
        $totalPaid = 0;
        $selectPayments = mysqli_query($link, "SELECT * FROM payments WHERE customer = '$_SESSION[borrower]' and account='$account'") or die (mysqli_error($link));
		while ($payment = mysqli_fetch_assoc($selectPayments)) 
			  { 
					$totalPaid += $payment['amount_to_pay'];
					$paidinstalments  =  $paidinstalments.'
							<tr style="padding:10px; font-size:10px; background-color:#d2d6de; border-bottom: 1px solid #222">
									<td width="4%" style="border: 1px solid grey;"></td>
									<td width="10%" style="border: 1px solid grey;">'.'    '.date("d/m/Y", strtotime(substr($payment['pay_date'], 0, 10))).'</td>
									<td width="30%" style="border: 1px solid grey;">'.'    Paid / Ref No. '. $payment['tx_id'].'</td>
									<td width="30%" style="border: 1px solid grey;"></td>
									<td width="30%" style="border: 1px solid grey;"></td>
									<td width="15%" style="border: 1px solid grey; text-align:right;"><strong>'.'    '.number_format($payment['amount_to_pay'], 2, ".", ",").'  </strong></td>
									<td width="15%" style="border: 1px solid grey; text-align:right;"></td>
									<td width="15%" style="border: 1px solid grey; text-align:right;"></td>
									
							</tr>';	 					
			   } 
		  return $paidinstalments;    
	 }
 
 function lineitems()  
	 {       
        //Get All Schedules of the loan
        $count = 1;
        $principal_total = 0;
        $interest_total = 0;
        $due_total = $principalTotalOwing = 0;
        $fees_total = 0;
        $monthToDateDueTotal = 0;
		$html_center1='';
		$getSchedule = mysqli_query($link, "SELECT * FROM pay_schedule where get_id='$_SESSION['loanId']'");
		while ($schedule = mysqli_fetch_assoc($getSchedule))
		  {		 
		    
                                if ($count < $loan_duration) {
                                    $pay_type = $schedule['pay_type'];
                                } else {
                                    $pay_type = $schedule['pay_type'];
                                }
                                $principal_due = round($schedule['principal_due'], 2);
                                $principal_total += $principal_due;

                                $totalDue = number_format($schedule['balance'], 2, ".", ",");
                                $due_total += $schedule['balance'];
								
                                $monthToDateDue = number_format($schedule['total_due'], 2, ".", ",");
                                $monthToDateDueTotal += $schedule['total_due'];
								
                                $principal = $principal - $schedule['principal_due'];
								
			if ($count < $loan_duration && $due_total <= $totalPaid) {
                echo "<tr style=\"background-color:#dff0d8;\">";  //class=success for all repayments, get interest from the paid amount
                            } else if ($count < $loan_duration && $due_total > $totalPaid) {
                                echo "<tr class=\"\">";          //class=success for all repayments, get interest from the paid amount
                            } else {
                                echo "<tr style=\"background-color:#f2dede;\">";
                            }
							echo '<td width="4%" style="border: 1px solid grey;">'.'     '.$count.'</td>
								  <td width="10%" style="border: 1px solid grey;">'.'    '.date("d/m/Y", strtotime($schedule['schedule'])).'</td>
								  <td width="30%" style="border: 1px solid grey;">'.'    '.$pay_type.'</td>
								  <td width="30%" style="border: 1px solid grey; text-align:right;">'.'    '.$principal_due.'</td>
								  <td width="30%" style="border: 1px solid grey; text-align:right;">'.'    '.$totalDue.'</td>
								  <td width="30%" style="border: 1px solid grey; text-align:right;">'.'    '.number_format(0, 2, ".", ",").'</td>
								  <td width="30%" style="border: 1px solid grey; text-align:right;">'.'    '.number_format($principal, 2, ".", ",").'</td>
					</tr>';	
                $count++;   					
		   } 
		  return $html_center;    
	 }
 
 function lineitems_extratr()  
	 {       
		  $html_center_extra="";

				$html_center_extra  = $html_center_extra.'
								<tr style="padding:10px; font-size:10px; background-color:#f9f9f9; color:#fff; border-bottom: 1px solid #222">
								<td width="4%" style="border: 1px solid grey;"></td>
								<td width="10%" style="border: 1px solid grey;"></td>
								<td width="30%" style="border: 1px solid grey;"><strong>Total Due</strong></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"><strong>'.'    '.number_format($principal_total, 2, ".", ",").'  </strong></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"><strong>'.'    '.number_format($due_total, 2, ".", ",").'  </strong></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"><strong>-</strong></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"><strong></strong></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"><strong>-</strong></td>
								
						</tr>
								<tr style="padding:10px; font-size:10px; background-color:#f9f9f9; color:#fff; border-bottom: 1px solid #222">
								<td width="4%" style="border: 1px solid grey;"></td>
								<td width="10%" style="border: 1px solid grey;"></td>
								<td width="30%" style="border: 1px solid grey;"><strong>Total Paid</strong></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"><strong></strong></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"><strong>'.'    '.number_format($totalPaid, 2, ".", ",").'  </strong></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"><strong></strong></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"><strong></strong></td>
								
						</tr>
								<tr style="padding:10px; font-size:10px; background-color:#f9f9f9; color:#fff; border-bottom: 1px solid #222">
								<td width="4%" style="border: 1px solid grey;"></td>
								<td width="10%" style="border: 1px solid grey;"></td>
								<td width="30%" style="border: 1px solid grey;"><strong>Total Pending Due</strong></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"><strong></strong></td>
					<td width="15%" style="border: 1px solid grey; text-align:right;"><strong>'.'    '.number_format($expectedBalance - $totalPaid, 2, ".", ",").'  </strong></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"><strong></strong></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"><strong></strong></td>
								
						</tr>';						
		        return $html_center_extra;    
	 }
	 
 function Approvals()  
 {   
      $output .= '  <table cellspacing="0" cellpadding="1" style="font-size:10px;">
					    <tr>
						 <td width="100%">
						  <table >
					        <tr>
								<td  width="100%" style="border: 1px solid black; border-collapse: collapse; text-align:left;"> <strong> <span style="font-size:9px;"> 
								 NOTES : </span></strong>
								 <br/><br/>&nbsp;&nbsp;&nbsp;
								  Please cross check with labels for each pallettised unit for proper allocation.								 
								 <br/><br/><br/><br/>
								</td>
					        </tr>
						  </table>
						 </td>
						</tr>
					</table>';  
    return $output;  
 }

 //$htmlfooter=rfq_footer();

 //$deliverydetails=delivery_details();
 $deliverydetails1 .= '</table>';
 $requested_items0=invsummary(); 
 $requested_items01=requested_items();
 $requested_items1=paidinstalments();
 $requested_items2=lineitems();
 $requested_items2a=lineitems_extratr();
 $requested_items3 .= '</table>';
 $Approvals=Approvals();
 $Approvals1 .= '</table>';


// Print text using writeHTMLCell()
$pdf->writeHTMLCell(0, 0, '', '', $html2, 0, 1, 0, true, '', true);
$pdf->Ln(3);
$pdf->writeHTMLCell(0, 0, '', '', $html, 0, 1, 0, true, '', true);
$pdf->Ln(2);
//$pdf->writeHTMLCell(0, 0, '', '', $deliverydetails, 0, 1, 0, true, '', true);
//$pdf->writeHTML($deliverydetails . $deliverydetails1, true, false, false, false, '');
$pdf->SetFont('helvetica', '', 9, '', true);
$pdf->writeHTML($requested_items0, true, false, false, false, '');
$pdf->Ln(1);
$pdf->writeHTML($requested_items01. $requested_items1 . $requested_items2. $requested_items2a.$requested_items3, true, false, false, false, '');
//$pdf->Ln(1);
$pdf->writeHTML($Approvals1, true, false, false, false, '');


// Form validation functions
$js = <<<EOD
function CheckField(name,message) {
	var f = getField(name);
	if(f.value == '') {
	    app.alert(message);
	    f.setFocus();
	    return false;
	}
	return true;
}
function Print() {
	if(!CheckField('firstname','First name is mandatory')) {return;}
	if(!CheckField('lastname','Last name is mandatory')) {return;}
	if(!CheckField('gender','Gender is mandatory')) {return;}
	if(!CheckField('address','Address is mandatory')) {return;}
	print();
}
EOD;

// Add Javascript code
$pdf->IncludeJS($js);

// ---------------------------------------------------------

//Close and output PDF document
ob_end_clean();
$pdf->Output('Loan_PaymentSchedule_As_At_'.date('Y/m/d'), 'D');
//$pdf->Output('TPGCL_RFQ_No'.$_GET['PRno'], 'D');
//============================================================+
// END OF FILE
//============================================================+
