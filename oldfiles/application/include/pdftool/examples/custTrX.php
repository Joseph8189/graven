<?php
//=============================================================+
// PAUL KYULE MUTUA                                            +
//=============================================================+

//$page_security = 'SA_WH_RCV_RLS';
$path_to_root = "../../..";

include_once($path_to_root.'/includes/session.inc');
include_once($path_to_root.'/includes/date_functions.inc');
include_once($path_to_root.'/includes/data_checks.inc');
include_once($path_to_root.'/includes/ui.inc');
include_once($path_to_root.'/inventory/includes/inventory_db.inc');
include_once($path_to_root.'/inventory/includes/items_db.inc');
include_once($path_to_root . '/billingcentre/includes/billingcentre_db.inc');
//ob_start();
include_once('config_db.php');
include_once('tcpdf_include.php');

//$_SESSION['result'] = allInvoicespdfByCustomerAccount($_GET['custid']);
$_SESSION['result'] = custTransPDFX($_GET['custid']);
$_SESSION['cust'] = debtor_acc($_GET['custid']);

// create new PDF document
$pdf = new TCPDF('', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('ORAKO LIMITED - CURRENT STOCK INVENTORY');
$pdf->SetTitle('ACCOUNT SUMMARY AS AT | No. '.date('Y/m/d'));
$pdf->SetSubject('TCPDF Tutorial');
$pdf->SetKeywords('TCPDF, PDF, example, test, guide');
//$pdf->Ln(35);

// set default header data
$pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, 'ORAKO LIMITED',array(0, 64, 255), array(0, 64, 128));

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
								<td width="100%"><span style="text-align: center; font-size:14px;"> <strong> Account Summary </strong>
								<br/><strong>'.$_SESSION['cust'].'</strong>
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
										<td width="32%" style="font-size:12px; text-align:left;">'.'<b> '.TotalInvoicesByCustomerAccount($_GET['custid']).' </b></td> 
										
										
										<td width="5%" style="font-size:11px; text-align:left;">'.'<b> &nbsp; </b></td> 
										<td width="10%" style="font-size:12px; text-align:left;">'.'<b> Total Debits </b></td> 
										<td width="3%"  style="font-size:12px; text-align:left;">'.'<b> : </b></td> 
										<td width="32%" style="font-size:12px; text-align:left;">'.'<b> '.number_format(sumtotalofallinvoicesByCustomerAccount($_GET['custid']),2).'  KES</b></td> 
										
									</tr>
									<tr> 
										<td width="5%" style="font-size:11px; text-align:left;">'.'<b> &nbsp; </b></td>
										<td width="10%" style="font-size:11px; text-align:left;">'.'<b> Fully Paid </b></td> 
										<td width="3%"  style="font-size:11px; text-align:left;">'.'<b> : </b></td> 
										<td width="32%" style="font-size:11px; text-align:left;">'.'<b> '.TotalFullyPaidInvoicesByCustomerAccount($_GET['custid']).' </b></td> 
										
										
										<td width="5%" style="font-size:11px; text-align:left;">'.'<b> &nbsp; </b></td> 
										<td width="10%" style="font-size:12px; text-align:left;">'.'<b> Total Credits </b></td> 
										<td width="3%"  style="font-size:12px; text-align:left;">'.'<b> : </b></td> 
										<td width="32%" style="font-size:12px; text-align:left;">'.'<b> '.number_format(sumtotalofpaidinvoicesByCustomerAccount($_GET['custid']),2).'  KES</b></td> 
									</tr>
									<tr> 
										<td width="5%" style="font-size:11px; text-align:left;">'.'<b> &nbsp; </b></td>
										<td width="10%" style="font-size:11px; text-align:left;">'.'<b> Partially Paid </b></td> 
										<td width="3%"  style="font-size:11px; text-align:left;">'.'<b> : </b></td> 
										<td width="32%" style="font-size:11px; text-align:left;">'.'<b> '.TotalPartillyPaidInvoicesByCustomerAccount($_GET['custid']).' </b></td> 
										
										
										<td width="5%" style="font-size:11px; text-align:left;">'.'<b> &nbsp; </b></td> 
										<td width="10%" style="font-size:12px; text-align:left;">'.'<b> Balance Due</b></td> 
										<td width="3%"  style="font-size:12px; text-align:left;">'.'<b> : </b></td> 
										<td width="32%" style="font-size:12px; text-align:left;">'.'<b> '.number_format(sumtotalofpartiallypaidinvoicesByCustomerAccount($_GET['custid']),2).'  KES</b></td> 
									</tr>
									<tr> 
										<td width="5%" style="font-size:11px; text-align:left;">'.'<b> &nbsp; </b></td>
										<td width="10%" style="font-size:11px; text-align:left;">'.'<b> UnPaid </b></td> 
										<td width="3%"  style="font-size:11px; text-align:left;">'.'<b> : </b></td> 
										<td width="32%" style="font-size:11px; text-align:left;">'.'<b> '.TotalUnPaidInvoicesByCustomerAccount($_GET['custid']).' </b></td> 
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
								<tr style="font-size:10px; background-color:#1f618d;color:#fff; border: 1px solid black; border-collapse: collapse;">
									<td width="15%"><strong>  TRANS. No                  </strong><br/></td>
									<td width="10%"><strong>  DATE                       </strong><br/></td>
									<td width="30%"><strong>  DESCRIPTION                </strong><br/></td>
									<td width="15%"><strong>  CREDIT (KES)               </strong><br/></td>
									<td width="15%"><strong>  DEBIT  (KES)               </strong><br/></td>
									<td width="15%"><strong>  BALANCE (KES)              </strong><br/></td>
								</tr>'; 
		  return $output;  
	 } 
 
 function lineitems()  
	 {       
		  $itemNo=1;
		  $html_center="";
		  while($_SESSION['lineitem'] =  mysqli_fetch_array($_SESSION['result']))
		  {
					
				if($_SESSION['lineitem']['trxtype']=='CR')
					 {
						 $CR = $_SESSION['lineitem']['trxamt'];
					 }else{
						 $CR =  '';
					 } 
				
				if($_SESSION['lineitem']['trxtype']=='DR')
					 {
						 $DR = $_SESSION['lineitem']['trxamt'];
					 }else{
						 $DR =  '';
					 } 
					 
				$html_center  = $html_center.'
						<tr style="padding:10px; font-size:10px; border-bottom: 1px solid #222">
								<td width="15%" style="border: 1px solid grey;">'.'    '.$_SESSION['lineitem']['trxref'].'</td>
								<td width="10%" style="border: 1px solid grey;">'.'    '.$_SESSION['lineitem']['trxdate'].'</td>
								<td width="30%" style="border: 1px solid grey;">'.'    '.$_SESSION['lineitem']['narration'].'</td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"><strong>'.'    '.number_format($CR,2).'  </strong></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"><strong>'.'    '.number_format($DR,2).'  </strong></td>
								<td width="15%" style="border: 1px solid grey; text-align:right;"><strong>'.'    '.number_format($_SESSION['lineitem']['balance'],2).'  </strong></td>
								
						</tr>';	
                $itemNo++;   					
		   } 
		  return $html_center;    
	 }
 
 function lineitems_extratr()  
	 {       
		  $extra_tr=20-totalitems_locs($_GET['batchno']);
		  $html_center_extra="";
		  
		  for ($extra_trln = 0; $extra_trln <= $extra_tr; $extra_trln++)
		    {
				$html_center_extra  = $html_center_extra.'
						<tr style="padding:10px; font-size:10px;">
								
								<td width="34%" style="border: 1px solid grey;"> </td> 
								<td width="33%" style="border: 1px solid grey;"> </td>
								<td width="33%" style="border: 1px solid grey;"> &nbsp;</td>
						</tr>';						
		   } 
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
 $requested_items1=requested_items();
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
$pdf->writeHTML($requested_items1 . $requested_items2.$requested_items3, true, false, false, false, '');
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
$pdf->Output('Inventory_Stock_As_At_'.date('Y/m/d'), 'D');
//$pdf->Output('TPGCL_RFQ_No'.$_GET['PRno'], 'D');
//============================================================+
// END OF FILE
//============================================================+
