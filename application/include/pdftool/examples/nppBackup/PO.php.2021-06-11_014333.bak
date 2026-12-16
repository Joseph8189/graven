<?php
//============================================================+
// PAUL KYULE MUTUA | SPARK INTERACTIVE LIMITED               +
//============================================================+

//error_reporting(0); //hide php errors
//$page_security = 'SA_REQUISITIONS';
$path_to_root = "../../..";
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/modules/requisitions/includes/pr_modules_db.inc");
//ob_start();
include_once('config_db.php');
include_once('tcpdf_include.php');

$_SESSION['RequesitionInfo']=requisition_info($_GET['PRno']);
$_SESSION['rowInfo'] = db_fetch($_SESSION['RequesitionInfo']);
$_SESSION['result'] = get_all_requisition_info($_GET['PRno']);
$_SESSION['totalitems'] = totalitems($_GET['PRno']);

// create new PDF document
$pdf = new TCPDF('', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('TPGCL PROCUREMENT');
$pdf->SetTitle('PURCHASE REQUISITION [PR DOCUMENT] | No. '.$_GET['PRno']);
$pdf->SetSubject('TCPDF Tutorial');
$pdf->SetKeywords('TCPDF, PDF, example, test, guide');
//$pdf->Ln(35);

// set default header data
$pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, 'TRIUMPH POWER GENERATING COMPANY LIMITED',array(0, 64, 255), array(0, 64, 128));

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
						<h2 style="text-align: center; font-size:11px;"> <strong> PURCHASE REQUISITION </strong></h2>
						<table cellspacing="0" cellpadding="1" style="border: 1px solid black;font-size:10px;" width="100%">
							<tr style="background-color:#1f618d ;color:#fff; border: 1px solid black;">
								<td width="75%"><strong>PR Title</strong></td>
								<td width="25%"><strong>PR No.</strong></td>
							</tr>
							
							<tr style="color:#000; border: 1px solid black;">  
								<td width="75%">'.$_SESSION['rowInfo']['pr_title'].'</td>  
								<td width="25%"><strong>'.$_GET["PRno"].'</strong></td>   
							</tr> 
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="15%" style="background-color:#1f618d;color:#fff;"><strong> Document Date </strong></td>
								<td width="18%" >'.$_SESSION['rowInfo']['application_date'].'</td>
								
								<td width="17%" style="background-color:#1f618d;color:#fff;"><strong> Purchasing Dept </strong></td>
								<td width="25%">'.$_SESSION['rowInfo']['deptname'].'</td>
								
								<td width="10%" style="background-color:#1f618d;color:#fff;"><strong> Status</strong></td>
								<td width="15%" style="font-size:9px; font-style: italic;">'.$_SESSION['rowInfo']['statusdesc'].'</td>
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="15%" style="background-color:#1f618d;color:#fff;"><strong> Requestor </strong></td>
								<td width="18%">'.$_SESSION['rowInfo']['requestedby'].'</td>
								
								<td width="17%" style="background-color:#1f618d;color:#fff;"><strong> Point Of Use </strong></td>
								<td width="25%">'.$_SESSION['rowInfo']['point_of_use'].'</td>
								
								<td width="21%" style="background-color:#1f618d;color:#fff;"><strong>  Evaluation Required ? </strong></td>
								<td width="4%">'.$_SESSION['rowInfo']['name'].'</td>
								
							</tr>
							
							<tr style="background-color:#1f618d;color:#fff; border: 1px solid black; border-collapse: collapse;">
								<td width="50%"><strong> Special Instructions</strong></td>
								<td width="50%"><strong> Business Justification</strong></td>
							</tr>
							<tr>  
								<td width="50%">'.$_SESSION['rowInfo']['details'].'</td>  
								<td width="50%">'.$_SESSION['rowInfo']['b_justification'].'</td> 
							</tr>     ';  
    return $output;  
 }

 $html=rfq_header();
 $html .= '</table>';
 
function delivery_details()  
 {       
      $output .= '
						<table cellspacing="0" cellpadding="1" style="font-size:10px; border: 1px solid black; border-collapse: collapse;">
							<tr style="background-color:#1f618d;color:#fff; border: 1px solid black; border-collapse: collapse;">
								<td width="30%"><strong>Delivery Instructions</strong></td>
								<td width="15%"><strong> Location </strong></td>
								<td width="30%"><strong> To Be Received By </strong></td>
								<td width="25%"><strong> Contacts </strong></td>
							</tr>
							<tr>  
								<td width="30%">'.'Deliver On / Before : '.$_SESSION['rowInfo']['deldate'].'</td>  
								<td width="15%">'.$_SESSION['rowInfo']['delloc'].'</td>   
								<td width="30%">'.$_SESSION['rowInfo']['receipient'].'</td>   
								<td width="25%">'.$_SESSION['rowInfo']['contacts'].'</td>  
							</tr>';  
    return $output;  
 }

function requested_items()  
	 {       
		  $output .= '
							<table cellspacing="0" cellpadding="1" style="font-size:9px; border: 1px solid black;">
								<tr style="background-color:#a9cce3;color:#000; border: 1px solid black; border-collapse: collapse;">
									<td width="85%"><strong> ITEMS REQUESTED </strong></td>
									<td width="15%"><strong> LINE ITEMS : '.totalitems($_GET['PRno']).'</strong></td>
								</tr>
								
							<tr style="font-size:10px; background-color:#1f618d;color:#fff; border: 1px solid black; border-collapse: collapse;">
								<td width="8%"><strong> Item No. </strong></td>
								<td width="18%"><strong> Item Code </strong></td>
								<td width="18%"><strong> Part No.</strong></td>
								<td width="45%"><strong> Description</strong></td>
								<td width="5%"><strong> Qty </strong></td>
								<td width="6%"><strong> UoM </strong></td>
							</tr>';  
		return $output;  
	 } 
 
 function lineitems()  
	 {       
		  $itemNo=1;
		  $html_center="";
		  while($_SESSION['pr_lineitem'] =  mysqli_fetch_array($_SESSION['result']))
		  {
				$itemcode=$_SESSION['pr_lineitem']['item_code'];
				$partnum=$_SESSION['pr_lineitem']['partnum'];
				$desc=$_SESSION['pr_lineitem']['description'];
				$qty=$_SESSION['pr_lineitem']['quantity'];
				$uom=$_SESSION['pr_lineitem']['units'];
				
				$html_center  = $html_center.'
						<tr style="font-size:9px; border-bottom: 1px solid #222">	
								<td width="8%" >'.$itemNo.'</td>
								<td width="18%">'.$itemcode.'</td>
								<td width="18%">'.$partnum.'</td>
								<td width="45%">'.$desc.'</td>
								<td width="5%">'.$qty.'</td>
								<td width="6%">'.$uom.'</td>
						</tr>';	
              $itemNo++;   					
		   } 
		  return $html_center;    
	 }
	 
 function Approvals()  
 {       
      $output .= '
						<table cellspacing="0" cellpadding="1" style="font-size:10px; border: 1px solid black; border-collapse: collapse;">
							<tr style="background-color:#1f618d;color:#fff; border: 1px solid black; border-collapse: collapse;">
								<td width="30%"><strong> Approver </strong></td>
								<td width="15%"><strong> Date Of Approval </strong></td>
								<td width="55%"><strong> Comments </strong></td>
							</tr>
							<tr>  
								<td width="30%">'.get_approver($_GET["PRno"]).'</td>  
								<td width="15%">'.$_SESSION['rowInfo']['approvaldate'].'</td>   
								<td width="55%">'.$_SESSION['rowInfo']['aprrovernotes'].'</td>
							</tr>';  
    return $output;  
 }

 $deliverydetails=delivery_details();
 $deliverydetails1 .= '</table>';
 $requested_items1=requested_items();
 $requested_items2=lineitems();
 $requested_items3 .= '</table>';
 $Approvals=Approvals();
 $Approvals1 .= '</table>';


// Print text using writeHTMLCell()
$pdf->writeHTMLCell(0, 0, '', '', $html, 0, 1, 0, true, '', true);
$pdf->Ln(6);
//$pdf->writeHTMLCell(0, 0, '', '', $deliverydetails, 0, 1, 0, true, '', true);
$pdf->writeHTML($deliverydetails . $deliverydetails1, true, false, false, false, '');
$pdf->SetFont('helvetica', '', 9, '', true);
$pdf->Ln(2);
$pdf->writeHTML($requested_items1 . $requested_items2. $requested_items3, true, false, false, false, '');
$pdf->Ln(3);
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
$pdf->Output('TPGCL_RFQ_No'.$_GET['PRno'], 'I');
//$pdf->Output('TPGCL_RFQ_No'.$_GET['PRno'], 'D');// ToDownload

//============================================================+
// END OF FILE
//============================================================+
