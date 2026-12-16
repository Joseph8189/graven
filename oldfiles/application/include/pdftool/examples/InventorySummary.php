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
include_once($path_to_root.'/inventory/includes/items_db.inc');
//ob_start();
include_once('config_db.php');
include_once('tcpdf_include.php');

$_SESSION['jobinfo']=jobinfo($_GET['batchno']);
$_SESSION['rowjobinfo'] = db_fetch($_SESSION['jobinfo']);
//$_SESSION['result'] = wh_allocations($_GET['batchno']);
$_SESSION['result'] = get_inventoryDetailspdf($_GET['batchno']);


// create new PDF document
$pdf = new TCPDF('', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('ORAKO LIMITED - INVENTORY SUMMARY');
$pdf->SetTitle('INVENTORY SUMMARY | No. '.$_GET['batchno']);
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
								<td width="100%"><span style="text-align: center; font-size:14px;"> <strong> Batch Inventory Summary </strong></span></td>
							</tr>
							<tr>
								<td width="100%"><br/></td>
							</tr>
						</table>
						
						<table cellspacing="0" cellpadding="1" style="border: 1px solid black;font-size:10px;" width="100%"> 
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="25%" style="background-color:#1f618d;color:#fff;"><strong> BATCH / ASO No. </strong></td> 
								<td width="75%"><strong>'.' '.$_GET["batchno"].'</strong></td> 
								
							</tr> 
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="25%" style="background-color:#1f618d;color:#fff;"><strong> Customer Account </strong></td> 
								<td width="75%"><strong>'.' '.$_GET["cust"].'</strong></td> 
								
							</tr> 
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="25%" style="background-color:#1f618d;color:#fff;"><strong> Receival / Put Away Date  </strong></td>
								<td width="75%"> '.' '.AsoPutAwayDate($_GET['batchno']).' </td>  
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="25%" style="background-color:#1f618d;color:#fff;"><strong> Product </strong></td>
								<td width="75%" >'.' '.$_GET['product'].'</td>
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="25%" style="background-color:#1f618d;color:#fff;"><strong> Available Stock </strong></td>
								<td width="75%" >'.' '.(SumAsoPutAwayStock($_GET['batchno'])  - SumAsoDispatchedStock($_GET['aso_num'])).' '.$_GET['uom'].'S'.'</td>
								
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
								<td width="30%">'.'Batch No : '.$_GET["batchno"].'</td> 
							</tr>';  
    return $output;  
 } 
 
 $html2=document_details();
 $html2 .= '</table>';
 

function requested_items()  
	 {       
		  $output .= '
							<table cellspacing="0" cellpadding="1" style="font-size:9px; border: 1px solid black;">
								<tr style="background-color:#a9cce3;color:#000; border: 1px solid black; border-collapse: collapse;">
									<td width="85%"><strong> DETAILS </strong></td>
									<td width="15%"><strong> &nbsp; </strong></td>
								</tr>
								
							<tr style="font-size:10px; background-color:#1f618d;color:#fff; border: 1px solid black; border-collapse: collapse;">
								<td width="34%"><strong> LOCATION </strong></td>
								<td width="33%"><strong> QUANTITY </strong></td>
								<td width="33%"><strong> DAYS IN STORAGE</strong></td>
							</tr>';  
		return $output;  
	 } 
 
 function lineitems()  
	 {       
		  $itemNo=1;
		  $html_center="";
		  while($_SESSION['lineitem'] =  mysqli_fetch_array($_SESSION['result']))
		  {
				
				$locno  = $_SESSION['lineitem']['location_name'];
				$Qty   =  qty_wh($_SESSION['lineitem']['order_num'],$_SESSION['lineitem']['storage_notes_line_items_id'],$_SESSION['lineitem']['location_id']).' '.$_SESSION['lineitem']['name'].'S';
				
				/*Storage Period */
				    $whr_date = $_SESSION['lineitem']['whrec_date'];
					$now = date('Y-m-d H:i:s');

					//Convert them to timestamps.
					$whr_dateTimestamp = strtotime($whr_date);
					$nowTimestamp = strtotime($now);

					//Calculate the difference.
					$days_in_storage = $nowTimestamp - $whr_dateTimestamp;
				    $storagePeriod = ceil($days_in_storage/86400).' Days';
				/*End Of Storage Period */	
					
				$html_center  = $html_center.'
						<tr style="padding:10px; font-size:10px; border-bottom: 1px solid #222">
								<td width="34%" style="border: 1px solid grey;">'.'    '.$locno.'</td>
								<td width="33%" style="border: 1px solid grey;">'.'    '.$Qty.'</td>
								<td width="33%" style="border: 1px solid grey;">'.'    '.$storagePeriod.'</td>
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
//$pdf->Ln(2);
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
$pdf->Output('Inventory Summary'.$_GET['batchno'], 'D');
//$pdf->Output('TPGCL_RFQ_No'.$_GET['PRno'], 'D');
//============================================================+
// END OF FILE
//============================================================+
