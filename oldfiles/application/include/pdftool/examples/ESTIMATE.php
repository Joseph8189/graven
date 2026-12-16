<?php
//=============================================================+
// PAUL KYULE MUTUA | Mottus Technology                        +
//=============================================================+

//$page_security = 'SA_WH_RCV_RLS';
$path_to_root = "../../..";

include_once($path_to_root.'/includes/session.inc');
include_once($path_to_root.'/includes/date_functions.inc');
include_once($path_to_root.'/includes/data_checks.inc');
include_once($path_to_root.'/includes/ui.inc');
include_once($path_to_root.'/inventory/includes/inventory_db.inc');
include_once($path_to_root . '/sales/includes/db/sales_order_db.inc');
//ob_start();
include_once('config_db.php');
include_once('tcpdf_include.php');

$_SESSION['cust_no']=quote_cust($_GET['OrderNo']);
$_SESSION['qteInfo']= quotation_header($_SESSION['cust_no']);
$_SESSION['rowqteInfo'] = db_fetch($_SESSION['qteInfo']);
$_SESSION['quotedetails'] = quote_details($_GET['OrderNo']);
$_SESSION['rowquotedetails'] = db_fetch($_SESSION['quotedetails']);

// create new PDF document
$pdf = new TCPDF('', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('ORAKO LIMITED - QUOTATION');
$pdf->SetTitle('Quote | No. 0'.$_GET["OrderNo"].'/'.date('Y'));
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
$pdf->AddPage();
$pdf->setFontSubsetting(true);
$pdf->SetFont('helvetica', '', 9, '', true);

 function rfq_header()  
 {       

	  $output .= '
						<table cellspacing="0" cellpadding="1" width="100%">
							<tr>
								<td width="100%"><span style="text-align: center; font-size:25px; color:#1fa1f0;"> <strong> QUOTATION </strong></span></td>
							</tr>
							<tr>
								<td width="100%"><br/></td>
							</tr>
						</table>
						
						
						<table cellspacing="0" cellpadding="1" style="font-size:10px;" width="100%"> 
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="85%"><strong> Bill to : </strong></td> 
								
							</tr> 
							<tr>
								<td width="100%"><br/></td>
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="75%"> <strong> '.$_SESSION['rowqteInfo']['CUST'].' </strong></td>
                                <td width="20%">'.' <strong> Quotation No :  </strong>0'.$_GET["OrderNo"].'/'.date('Y').'</td> 								
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="75%"> <strong> Attn : </strong> '.$_SESSION['rowqteInfo']['ATT'].' </td>
                                <td width="20%">'.' <strong> Reference No : </strong> 0'.$_GET["OrderNo"].'/'.date('Y').'</td> 								
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="75%"> <strong> Phone : </strong> '.$_SESSION['rowqteInfo']['PHONE'].'</td>
                                <td width="20%">'.' <strong> Date :  </strong>'.$_SESSION['rowquotedetails']['ord_date'].'</td> 								
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="75%"> <strong> Email : </strong> '.$_SESSION['rowqteInfo']['EMAIL'].'</td>
                                <td width="20%">'.' <strong> Valid Until :  </strong>'.$_SESSION['rowquotedetails']['ord_date'].'</td> 						
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="75%"> <strong> VAT No : </strong> '.$_SESSION['rowqteInfo']['VAT'].'</td>								
								
							</tr>';  
    return $output;  
 }

 $html=rfq_header();
 $html .= '</table>';
 
 function document_details()  
 {       
      $output .= '
						<table cellspacing="0" cellpadding="1" style="font-size:8px;  border-collapse: collapse;">
                            <tr>  							
								<td width="30%">'.'Document No : 0'.$_GET["OrderNo"].'/'.date('Y').'</td> 
							</tr>';  
    return $output;  
 } 
 
 $html2=document_details();
 $html2 .= '</table>';
 

function requested_items()  
	 {       
		  $output .= '
							<table cellspacing="0" cellpadding="1" style="font-size:9px; border: 1px solid black;">
								
							<tr style="font-size:11px; background-color:#1f618d; color:#fff; border: 1px solid black; border-collapse: collapse;">
								<td width="5%"><strong>  No </strong></td>
								<td width="65%"><strong> Description </strong></td>
								<td width="10%"><strong> Quantity </strong></td>
								<td width="10%"><strong> Unit Price </strong></td>
								<td width="10%"><strong> Total </strong><br/></td>
							</tr>';  
		return $output;  
	 } 
 
 function lineitems()  
	 {       
		  $itemNo=1;
		  $html_center="";
		  while($_SESSION['rowquotedetails'] =  mysqli_fetch_array($_SESSION['result']))
		  {

				$html_center  = $html_center.'
						<tr style="padding:10px; font-size:10px; border-bottom: 1px solid #222">
								<td width="5%" style="border: 1px solid grey;">'.'    '.$itemNo.'</td>
								<td width="65%" style="border: 1px solid grey;"> ORK-0034-WH Storage Charge - Hourly Rates (Weight Based / KG) </td>
								<td width="10%" style="border: 1px solid grey;"> 1 </td>
								<td width="10%" style="border: 1px solid grey;"> 5,000.00 </td>
								<td width="10%" style="border: 1px solid grey;"> 5,000.00 <br/></td>
								
						</tr>';	
              $itemNo++;   					
		   }  
		   
		   $subtotal  = (84/100) * $_SESSION['rowquotedetails']['total'];

		  $html_center  = $html_center.'</table>';
		   $html_center  = $html_center.'
		   
		   
		   <table cellspacing="0" cellpadding="3" style="padding:10px; font-size:9px;">
						<tr style="font-size:10px;">
								
								<td width="80%"></td>
								<td width="10%" style="text-align:left; background-color:#1f618d;color:#fff;">  Subtotal  </td>
								<td width="10%" style="text-align:right; background-color:#1f618d;color:#fff;"><strong>'.$_SESSION['rowquotedetails']['total'].'  </strong></td>		
						</tr>
						<tr style="font-size:10px;">
								
								<td width="80%"></td>
								<td width="10%" style="text-align:left; background-color:#1f618d;color:#fff;">  Taxes </td>
								<td width="10%" style="text-align:right; background-color:#1f618d;color:#fff;"> <strong> '.number_format(0,2).' </strong></td>		
						</tr>
						<tr style="font-size:10px;">
								
								<td width="80%"></td>
								<td width="10%" style="text-align:left; background-color:#1f618d;color:#fff;">  Discount  </td>
								<td width="10%" style="text-align:right; background-color:#1f618d;color:#fff;"> <strong>'.number_format(0,2).'  </strong></td>		
						</tr>
						<tr style="font-size:10px;">
								
								<td width="80%"></td>
								<td width="10%" style="text-align:left; background-color:#1f618d;color:#fff;">  <strong> Total </strong></td>
								<td width="10%" style="text-align:right; background-color:#1f618d;color:#fff;"><strong>   '.number_format(0,2).'</strong></td>		
						</tr>
						</table>';	
		   
		  return $html_center;  
	 }
	 
 function Approvals()  
 {   
      $output .= '  <table cellspacing="0" cellpadding="1" style="font-size:10px;">
					    <tr>
						 <td width="100%">
						  <table >
					        <tr>
								<td  width="100%" style="border: 0px solid black; border-collapse: collapse; text-align:left;"> <strong> <span style="font-size:9px;"> 
								 NOTES / TERMS : </span></strong>
								 <br/><br/>&nbsp;&nbsp;&nbsp;
								   <strong> If you place an LPO against this quotation then you accept all of the below outlined conditions.</strong>
								 <br/>&nbsp;&nbsp;&nbsp;
								  1. All prices are expressed in Kenya Shillings								 
								 <br/>&nbsp;&nbsp;&nbsp;
								  2. All prices include sales tax at the appropriate rate. VAT (16%)							 
								 <br/>&nbsp;&nbsp;&nbsp;
								  3. We do not accept WHT to be deducted from our invoice values, All charges relating to Duties, Taxes, WHT & VAT 
								     <br/>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
								     are non-deductible and must be paid in full to Orako Ltd.									 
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
 //$deliverydetails1 .= '</table>';
 $requested_items1=requested_items();
 $requested_items2=lineitems();
 //$requested_items2a=lineitems_extratr();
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
$pdf->SetFont('helvetica', '', 11, '', true);
//$pdf->Ln(2);
$pdf->writeHTML($requested_items1 . $requested_items2.$requested_items3, true, false, false, false, '');
//$pdf->Ln(1);
$pdf->writeHTML($Approvals . $Approvals1, true, false, false, false, '');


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
$pdf->Output('Estimate_'.$_GET['batchno'], 'I');
//$pdf->Output('TPGCL_RFQ_No'.$_GET['PRno'], 'D');
//============================================================+
// END OF FILE
//============================================================+
