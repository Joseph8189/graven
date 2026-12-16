<?php
//=============================================================+
// PAUL KYULE MUTUA | Mottus Technology                        +
//=============================================================+

//$page_security = 'SA_WH_RCV_RLS';
date_default_timezone_set('Africa/Nairobi');
$path_to_root = "../../..";
include_once($path_to_root.'/includes/session.inc');
include_once($path_to_root.'/includes/date_functions.inc');
include_once($path_to_root.'/includes/data_checks.inc');
include_once($path_to_root.'/includes/ui.inc');
include_once($path_to_root.'/inventory/includes/inventory_db.inc');
//ob_start();
include_once('config_db.php');
include_once('tcpdf_include.php');
include_once('barcode128.php');

$_SESSION['jobinfo']=jobinfo($_GET['batchno']);
$_SESSION['rowjobinfo'] = db_fetch($_SESSION['jobinfo']);
$_SESSION['result'] = wh_allocations($_GET['batchno']);


// create new PDF document
$pdf = new TCPDF('', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('ORAKO LIMITED - JOB TICKET');
$pdf->SetTitle('PUT AWAY JOB TICKET | No. '.$_GET['batchno']);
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
							
								<td width="100%"><span style="text-align: center; font-size:20px;"> 
								       <strong> '.$_GET["receipt_no"].' </strong></span>
							    </td>
							</tr>
							<tr>
								<td width="100%"><br/></td>
							</tr>
						</table>
						
						<table cellspacing="0" cellpadding="1" style="border: 1px solid black;font-size:10px;" width="100%"> 
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="15%" style="background-color:#1f618d;color:#fff;"><strong> No. </strong></td> 
								<td width="85%"><strong>'.' '.$_GET["batchno"].'</strong></td> 
								
							</tr> 
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="15%" style="background-color:#1f618d;color:#fff;"><strong> Type </strong></td>
								<td width="85%"> PUT AWAY </td>  
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="15%" style="background-color:#1f618d;color:#fff;"><strong> Date </strong></td>
								<td width="85%" >'.' '.$_SESSION['rowjobinfo']['job_date'].'</td>
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="15%" style="background-color:#1f618d;color:#fff;"><strong> Printed By </strong></td>
								<td width="85%" >'.' '.strtoupper($_SESSION["wa_current_user"]->name).'</td>
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								
								<td width="15%" style="background-color:#1f618d;color:#fff;"><strong> Point Of Use  </strong></td>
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
								<td width="80%"><strong>'.'Batch No : '.substr_replace($_GET["receipt_no"],"ASO",0,3).'</strong></td>  
								<td width="20%"><strong>'.'Print Date : '.date('Y-m-d H:i:s').'</strong></td>
							</tr>';  
    return $output;  
 } 
 
 $html2=document_details();
 $html2 .= '</table>';
 
function delivery_details()  
 {       
      if($_SESSION['rowInfo']['delloc']=='KIT'){
		  $delloc='ATHI RIVER / KITENGELA PLANT';
	  }else{
		 $delloc='MAIN OFFICE'; 
	  }
	  
	  $output .= '
						<table cellspacing="0" cellpadding="1" style="font-size:10px; border: 1px solid black; border-collapse: collapse;">
							<tr style="background-color:#1f618d;color:#fff; border: 1px solid black; border-collapse: collapse;">
								<td width="30%"><strong>Delivery Instructions</strong></td>
								<td width="15%"><strong> Location </strong></td>
								<td width="30%"><strong> To Be Received By </strong></td>
								<td width="25%"><strong> Contacts </strong></td>
							</tr>
							<tr>  
								<td width="30%">'.'Deliver On / Before : '.$_SESSION['rowjobinfo']['job_date'].'</td>  
								<td width="15%">'.$delloc.'</td>   
								<td width="30%">'.$_SESSION['rowjobinfo']['job_date'].'</td>   
								<td width="25%">'.$_SESSION['rowjobinfo']['job_date'].'</td>  
							</tr>';  
    return $output;  
 }

function requested_items()  
	 {       
		  $output .= '
							<table cellspacing="0" cellpadding="1" style="font-size:9px; border: 1px solid black;">
								<tr style="background-color:#a9cce3;color:#000; border: 1px solid black; border-collapse: collapse;">
									<td width="85%"><strong> PUT-AWAY LOCATIONS</strong></td>
									<td width="15%"><strong> &nbsp; </strong></td>
								</tr>
								
							<tr style="font-size:10px; background-color:#1f618d;color:#fff; border: 1px solid black; border-collapse: collapse;">
								<td width="5%"><strong> No </strong></td>
								<td width="50%"><strong> ZONE </strong></td>
								<td width="45%"><strong> LOCATION TYPE /  No.</strong></td>
							</tr>';  
		return $output;  
	 } 
 
 function lineitems()  
	 {       
		  $itemNo=1;
		  $html_center="";
		  while($_SESSION['job_lineitem'] =  mysqli_fetch_array($_SESSION['result']))
		  {
				
				$zone=$_SESSION['job_lineitem']['zone'];
				$loc=$_SESSION['job_lineitem']['loc'];
				
				$html_center  = $html_center.'
						<tr style="padding:10px; font-size:10px; border-bottom: 1px solid #222">
								<td width="5%" style="border: 1px solid grey;">'.'    '.$itemNo.'</td>
								<td width="50%" style="border: 1px solid grey;">'.$zone.'</td>
								<td width="45%" style="border: 1px solid grey;">'.$loc.'</td>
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
								<td width="45%" style="border: 1px solid grey;"> &nbsp;<br/></td>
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
$pdf->SetFont('helvetica', '', 9, '', true);

// CODE 128 AUTO

// define barcode style
$style = array(
    'position' => '',
    'align' => 'C',
    'stretch' => false,
    'fitwidth' => true,
    'cellfitalign' => '',
    'border' => true,
    'hpadding' => 'auto',
    'vpadding' => 'auto',
    'fgcolor' => array(0,0,0),
    'bgcolor' => false, //array(255,255,255),
    'text' => true,
    'font' => 'helvetica',
    'fontsize' => 8,
    'stretchtext' => 4
);

// EAN 8
$pdf->Cell(0, 0, 'EAN 8', 0, 1);
$pdf->write1DBarcode('1234567', 'EAN8', '', '', '', 18, 0.4, $style, 'N');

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
