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

$_SESSION['result'] = allpaymentsByPeriodPdf($_GET['currentdate'],$_GET['lastdate']);
$_SESSION['totalpayments'] = totalPaymentsByPeriod($_GET['currentdate'],$_GET['lastdate']);
$_SESSION['report_period'] = $_GET['report_period'];

// create new PDF document
$pdf = new TCPDF('', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('ORAKO LIMITED - CURRENT STOCK INVENTORY');
$pdf->SetTitle('PAYMENTS REPORT By CUSTOMER ACCOUNT | GENERATED ON . '.date('Y/m/d'));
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

// ---------------------------------------------------------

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
								<td width="100%"><span style="text-align: center; font-size:14px;"> <strong> All Payments </strong>
								<br/><strong>'.$_SESSION['report_period'].'</strong>
								<br/></span></td>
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
 

function requested_items()  
	 {       
		  $output .= '
							<table cellspacing="0" cellpadding="1" style="font-size:9px; border: 1px solid black;">
								
								<tr style="font-size:10px; background-color:#1f618d;color:#fff; border: 1px solid black; border-collapse: collapse;">
									<td width="18%"><strong>   TRANSACTION NO           </strong></td>
									<td width="22%"><strong>   REFERENCE NO             </strong></td>
									<td width="10%"><strong>   PAID ON                  </strong></td>
									<td width="40%"><strong>   PAID BY                  </strong></td>
									<td width="10%"><strong>   TOTALS (KES)             </strong></td>
								</tr>'; 
		  return $output;  
	 } 
 
 function lineitems()  
	 {       
		  $itemNo=1;
		  $html_center="";
		  while($_SESSION['lineitem'] =  mysqli_fetch_array($_SESSION['result']))
		  {
					
				$html_center  = $html_center.'
						<tr style="padding:10px; font-size:10px; border-bottom: 1px solid #222">
								<td width="18%" style="border: 1px solid grey;">'.'    '.$_SESSION['lineitem']['TrXno'].'</td>
								<td width="22%" style="border: 1px solid grey;">'.'    '.$_SESSION['lineitem']['refno'].'</td>
								<td width="10%" style="border: 1px solid grey;">'.'    '.$_SESSION['lineitem']['paymentdate'].'</td>
								<td width="40%" style="border: 1px solid grey;">'.'    '.$_SESSION['lineitem']['name'].'</td>
								<td width="10%" style="border: 1px solid grey; text-align:right;"><strong>'.'    '.number_format($_SESSION['lineitem']['paymentamt'],2).'  KES &nbsp; </strong></td>
						</tr>';	
                $itemNo++;   					
		   } 
		  return $html_center;    
	 }
 
 function totals()  
	 {       

		$totalsarea .= '
		        <table cellspacing="0" cellpadding="3" style="padding:10px; font-size:9px;">
						<tr style="font-size:10px;">
								
								<td width="50%" style="background-color: #fff; text-align:left; color:#42464a; font-weight:bold; font-size:13px;"></td>
								<td width="40%" style="text-align:left; background-color:#1b6803;color:#fff;"><strong> TOTAL PAYMENTS : </strong></td>
								<td width="10%" style="text-align:right; background-color:#1b6803;color:#fff;"><strong>'.number_format($_SESSION['totalpayments'],2).'  KES </strong>&nbsp;</td>	
						</tr>
				</table>';  							
		return $totalsarea;    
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
 $requested_items1=requested_items();
 $requested_items2=lineitems();
 $requested_items2a=totals();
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
//$pdf->Ln(2);
$pdf->writeHTML($requested_items1 . $requested_items2.$requested_items2a.$requested_items3, true, false, false, false, '');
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
$pdf->Output('All_Payments_Report_By_Customer_Account_As_At_'.date('Y/m/d'), 'D');
//$pdf->Output('TPGCL_RFQ_No'.$_GET['PRno'], 'D');
//============================================================+
// END OF FILE
//============================================================+
