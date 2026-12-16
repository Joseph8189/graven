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
//ob_start();
include_once('config_db.php');
include_once('tcpdf_include.php');

/* BARCODE CSS */
$style = array(
  'position' => '',
  'align' => 'C',
  'stretch' => false,
  'fitwidth' => true,
  'cellfitalign' => '',
  'border' => false,
  'hpadding' => 'auto',
  'vpadding' => 'auto',
  'fgcolor' => array(0,0,0),
  'bgcolor' => false, //array(255,255,255),
  'text' => true,
  'font' => 'helvetica',
  'fontsize' => 8,
  'stretchtext' => 4
);

$_SESSION['jobinfo']=jobinfo($_GET['batchno']);
$_SESSION['rowjobinfo'] = db_fetch($_SESSION['jobinfo']);
$_SESSION['result'] = stockpickinglist($_GET['batchno']);


// create new PDF document
$pdf = new TCPDF('', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('ORAKO LIMITED - JOB TICKET');
$pdf->SetTitle('STOCK PICKING JOB TICKET | No. '.$_GET['batchno']);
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
								<td width="60%"><span style="text-align: center; font-size:14px;"> <strong> JOB TICKET - STOCK PICKING </strong></span></td>
								<td width="40%"><span style="text-align: center; font-size:14px;"> &nbsp; </span></td>
							</tr>
							<tr>
								<td width="100%"><br/></td>
							</tr>
						</table>
						
						<table cellspacing="0" cellpadding="1" style="border: 1px solid black;font-size:10px;" width="100%"> 
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="15%" style="background-color:#1f618d;color:#fff;"><strong> Customer No. </strong></td> 
								<td width="85%"><strong>'.' '.strtoupper(debtor_acc(sdo_customer($_GET["batchno"]))).'</strong></td>  
								
							</tr> 
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="15%" style="background-color:#1f618d;color:#fff;"><strong> Type </strong></td>
								<td width="85%"> STOCK PICKING </td>  
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="15%" style="background-color:#1f618d;color:#fff;"><strong> Date </strong></td>
								<td width="85%" >'.' '.date('Y-m-d H:i:s').'</td>
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="15%" style="background-color:#1f618d;color:#fff;"><strong> Printed By </strong></td>
								<td width="85%" >'.' '.strtoupper($_SESSION["wa_current_user"]->name).'</td>
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="15%" style="background-color:#1f618d;color:#fff;"><strong> Picking By </strong></td>
								<td width="85%">'.'    '._________________________________________.' <strong> Inspected By </strong>: _______________________________________</td>  
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								
								<td width="15%" style="background-color:#1f618d;color:#fff;"><strong> Warehouse / Store  </strong></td>
								<td width="85%"> ORAKO HANDLING FACILITY </td>
								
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
								<td width="30%">'.'<strong> Dispatch Order No : '.$_GET["batchno"].' <br/> 
								Job No : '.$_GET["jobno"].'</strong></td> 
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
								<td width="5%"><strong>  No </strong></td>
								<td width="50%"><strong> ITEM CODE </strong></td>
								<td width="25%"><strong> LOCATION No.</strong></td>
								<td width="20%"><strong> PICK QUANTITY</strong></td>
							</tr>';  
		return $output;  
	 } 
 
 function lineitems()  
	 {       
		  $itemNo=1;
		  $html_center="";
		  while($_SESSION['job_lineitem'] =  mysqli_fetch_array($_SESSION['result']))
		  {
				$itemdesc=$_SESSION['job_lineitem']['product'];
				$locationno=$_SESSION['job_lineitem']['location_name'];
				$pickqty=$_SESSION['job_lineitem']['dispatch_qty']."&nbsp;".$_SESSION['job_lineitem']['name']."S";
				
				$html_center  = $html_center.'
						<tr style="padding:10px; font-size:10px; border-bottom: 1px solid #222">
								<td width="5%" style="border: 1px solid grey;">'.'    '.$itemNo.'</td>
								<td width="50%" style="border: 1px solid grey;">'.$itemdesc.'</td>
								<td width="25%" style="border: 1px solid grey;">'.$locationno.'</td>
								<td width="20%" style="border: 1px solid grey;">'.$pickqty.'</td>
						</tr>';	
              $itemNo++;   					
		   } 
		  return $html_center;    
	 }
 
 function lineitems_extratr()  
	 {       
		  $extra_tr=10-totalitems_locs($_GET['batchno']);
		  $html_center_extra="";
		  
		  for ($extra_trln = 0; $extra_trln <= $extra_tr; $extra_trln++)
		  //while($_SESSION['job_lineitem'] =  mysqli_fetch_array($_SESSION['result']))
		    {
				
				$html_center_extra  = $html_center_extra.'
						<tr style="padding:10px; font-size:10px;">
								
								<td width="5%" style="border: 1px solid grey;"> </td> 
								<td width="50%" style="border: 1px solid grey;"> </td>
								<td width="25%" style="border: 1px solid grey;"> </td>
								<td width="20%" style="border: 1px solid grey;"> &nbsp;<br/></td>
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
								 WEIGHT & MEASUREMENTS : </span></strong>
								 <br/><br/>&nbsp;&nbsp;&nbsp;
								  Please indicate correct <strong> WEIGHT </strong> & <strong> VOLUME </strong> of the stock picked for dispatch :
								  <br/>&nbsp;&nbsp;&nbsp;
								  1.  <strong> WEIGHT (KGs)</strong> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; _____________________________________________
								  <br/>&nbsp;&nbsp;&nbsp;
								  2.  <strong> VOLUME (CBMs)</strong>  &nbsp;&nbsp; _____________________________________________
								  <br/>
								</td>
					        </tr>
						  </table>
						 </td>
						</tr>
						
						
					    <tr>
						 <td width="100%">
						  <table >
					        <tr>
								<td  width="100%" style="border: 1px solid black; border-collapse: collapse; text-align:left;"> <strong> <span style="font-size:9px;"> 
								 BILLABLE SEVICES : </span></strong>
								 <br/><br/>&nbsp;&nbsp;&nbsp;
								  Please indicate additional services to be billed for this order.	
								  <br/>&nbsp;&nbsp;&nbsp;
								   1.&nbsp;&nbsp; _____________________________________________
								  <br/>&nbsp;&nbsp;&nbsp;
								   2.&nbsp;&nbsp; _____________________________________________
								  <br/>&nbsp;&nbsp;&nbsp;
								   3.&nbsp;&nbsp; _____________________________________________
								  <br/>&nbsp;&nbsp;&nbsp;
								   4.&nbsp;&nbsp; _____________________________________________
								  <br/>&nbsp;&nbsp;&nbsp;
								   5.&nbsp;&nbsp; _____________________________________________								 
								 <br/><br/>
								</td>
					        </tr>
						  </table>
						 </td>
						</tr>
						
						
					    <tr>
						 <td width="100%">
						  <table >
					        <tr>
								<td  width="100%" style="border: 1px solid black; border-collapse: collapse; text-align:left;"> <strong> <span style="font-size:9px;"> 
								 INSTRUCTIONS : </span></strong>
								 <br/><br/>&nbsp;&nbsp;&nbsp;
								  1. Please cross check with labels for each pallettised unit for correct picking.	
								  <br/>&nbsp;&nbsp;&nbsp;
								  2. Confirm that stock has been picked correctly as per the Dispatch order & Stock Picking Note.
								  <br/>&nbsp;&nbsp;&nbsp;
								  3. After picking, confirm that stock has been consolidated & moved to the Dispatch area.
								  <br/>&nbsp;&nbsp;&nbsp;
								  4. Please indicate correct Weight & Volume of the picked stock as well as all billable services for this order.
								  <br/>&nbsp;&nbsp;&nbsp;
								  5. Please submit this note back to the Dispatching Clerk to complete the dispatch process.								 
								 <br/><br/>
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
$pdf->Ln(2);
$pdf->writeHTMLCell(0, 0, '', '', $html, 0, 1, 0, true, '', true);
$pdf->Ln(2);
// CODE 39 EXTENDED
$pdf->setXY(122,26);
$pdf->write1DBarcode($_GET['batchno'], 'C128A', '', '', '', 20, 0.4, $style, 'N');
$pdf->Ln(30);
//$pdf->writeHTMLCell(0, 0, '', '', $deliverydetails, 0, 1, 0, true, '', true);
//$pdf->writeHTML($deliverydetails . $deliverydetails1, true, false, false, false, '');
$pdf->SetFont('helvetica', '', 9, '', true);
//$pdf->Ln(2);
$pdf->writeHTML($requested_items1 . $requested_items2.$requested_items2a.$requested_items3, true, false, false, false, '');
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
$pdf->Output('PUTAWAY_TICKET'.$_GET['batchno'], 'I');
//$pdf->Output('TPGCL_RFQ_No'.$_GET['PRno'], 'D');
//============================================================+
// END OF FILE
//============================================================+
