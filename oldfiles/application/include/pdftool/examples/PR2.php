<?php
//============================================================+
// PAUL KYULE MUTUA | SPARK INTERACTIVE LIMITED               +
//============================================================+

//error_reporting(0); //hide php errors
//$page_security = 'SA_REQUISITIONS';
$path_to_root = "../../..";
include_once($path_to_root . "/includes/session.inc");
//page(_($help_context = "Purchase Requisition Details"), true);
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/modules/requisitions/includes/pr_modules_db.inc");
//ob_start();
include_once('config_db.php');
include_once('tcpdf_include.php');

$_SESSION['RequesitionInfo']=requisition_info($_GET['PRno']);
$_SESSION['rowInfo'] = db_fetch($_SESSION['RequesitionInfo']);
$_SESSION['result'] = get_all_requisition_info($_GET['PRno']);

// create new PDF document
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('TPGCL PROCUREMENT');
$pdf->SetTitle('REQUEST FOR QUOTATION | No. '.$_GET['PRno']);
$pdf->SetSubject('TCPDF Tutorial');
$pdf->SetKeywords('TCPDF, PDF, example, test, guide');
//$pdf->Ln(35);

// set default header data
$pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, 'TRIUMPH POWER GENERATING COMPANY LIMITED',PDF_HEADER_STRING);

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

// set font
$pdf->SetFont('helvetica', '', 10, '', false);

// add a page
$pdf->AddPage();

/*
It is possible to create text fields, combo boxes, check boxes and buttons.
Fields are created at the current position and are given a name.
This name allows to manipulate them via JavaScript in order to perform some validation for instance.
*/
// set default font subsetting mode
$pdf->setFontSubsetting(true);

// Set font
// dejavusans is a UTF-8 Unicode font, if you only need to
// print standard ASCII chars, you can use core fonts like
// helvetica or times to reduce file size.
$pdf->SetFont('helvetica', '', 9, '', true);
//$pdf->AddPage();


 function rfq_header()  
 {       
      $output .= '
<h2 style="text-align: center;"> PURCHASE REQUISITION </h2>
<table cellspacing="0" cellpadding="1" style="border: 1px solid black; border-collapse: collapse;">
    <tr style="background-color:#1f618d ;color:#fff; border: 1px solid black; border-collapse: collapse;">
        <td width="52%"><strong>PR Title</strong></td>
        <td width="20%"><strong>No.</strong></td>
        <td width="10%"><strong>Priority</strong></td>
        <td width="18%"><strong>Status</strong></td>
    </tr>
	<tr>  
        <td width="52%">'.$_SESSION['rowInfo']['pr_title'].'</td>  
        <td width="20%">'.$_GET["PRno"].'</td>   
        <td width="10%">'.$_SESSION['rowInfo']['priority'].'</td>   
        <td width="18%">'.$_SESSION['rowInfo']['statusdesc'].'</td>  
    </tr> 
	
    <tr style="background-color:#bfc9d0;color:#000; border: 1px solid black; border-collapse: collapse;">
        <td width="15%"><strong> Created On </strong></td>
        <td width="30%"><strong> Created By </strong></td>
        <td width="30%"><strong> Requested By </strong></td>
		<td width="25%"><strong> Requesting Dept</strong></td>
    </tr>
	<tr>  
        <td width="15%">'.$_SESSION['rowInfo']['application_date'].'</td>  
        <td width="30%">'.$_SESSION['rowInfo']['real_name'].'</td>  
        <td width="30%">'.$_SESSION['rowInfo']['requestedby'].'</td>  
        <td width="25%">'.$_SESSION['rowInfo']['deptname'].'</td> 
    </tr>
	
    <tr style="background-color:#bfc9d0;color:#000; border: 1px solid black; border-collapse: collapse;">
        <td width="45%"><strong> Special Instructions</strong></td>
        <td width="55%"><strong> Purchase Request Justification</strong></td>
    </tr>
	<tr>  
        <td width="45%">'.$_SESSION['rowInfo']['details'].'</td>  
        <td width="55%">'.$_SESSION['rowInfo']['b_justification'].'</td> 
    </tr>     ';  
    return $output;  
 }

 $html=rfq_header();
 $html .= '</table>';
 $html .= '
<table cellspacing="0" cellpadding="1" style="border: 1px solid black; border-collapse: collapse;">
	<tr>
		<td> <strong> Point Of Use | Project Name (No.) :   </strong>'.$_SESSION['rowInfo']['point_of_use'].'</td>
    </tr>
</table>';
 
function delivery_details()  
 {       
      $output .= '
<table cellspacing="0" cellpadding="1" style="border: 1px solid black; border-collapse: collapse;">
    <tr style="background-color:#bfc9d0;color:#000; border: 1px solid black; border-collapse: collapse;">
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
    </tr>  ';  
    return $output;  
 }

 $deliverydetails=delivery_details();
 $deliverydetails .= '</table>';
 
 function rfq_lineitems()  
 {         
	  $output .= '
		<table cellspacing="0" cellpadding="1" style="border: 1px solid black; width:100%;">
		<tr style="background-color:#bfc9d0;color:#000; border: 1px solid black; border-collapse: collapse;">
			<td width="18%"><strong>Item Code </strong></td>
			<td width="18%"><strong>Part No.</strong></td>
			<td width="44%"><strong> Description </strong></td>
			<td width="10%"><strong> Qty </strong></td>
			<td width="10%"><strong> UoM </strong></td>
		</tr>';  
    return $output;  
 }
 
 function rfq_lineitems_tb()  
 {       
      $html_center='';
	  while($_SESSION['pr_lineitem'] = db_fetch($_SESSION['result']))
	  {
            $html_center  .= '
				    <tr>	
					<td width="18%">'.$_SESSION['pr_lineitem']['item_code'].'</td>
					<td width="18%">'.$_SESSION['pr_lineitem']['partnum'].'</td>
					<td width="44%">'.$_SESSION['pr_lineitem']['description'].'</td>
					<td width="10%">'.$_SESSION['pr_lineitem']['quantity'].'</td>
					<td width="10%">'.$_SESSION['pr_lineitem']['units'].'</td>
					</tr>
				';            
       } 
     return $html_center ; 	   
 }

 $rfqlineitems=rfq_lineitems();
 $rfqlineitems1=rfq_lineitems_tb();
// $rfqlineitems2 .= '</tr>';
 $rfqlineitems3 .= '</table>';
 
 $quotemsg.= '<h5 style="text-align: center;"> ITEMS REQUESTED </h5>';
 
function rfq_closing_time()  
 {       
      $output .= '
              <table cellspacing="0" cellpadding="1" style=" border-collapse: collapse;">
					<tr>  
						<td width="49%" style="border: 0px solid black; padding: 15px; text-align: left;">'
						.'APRROVED BY : '.''.'</td>  
						
						<td width="2%" style="border: 0px solid #fff;">'.'&nbsp;'.'</td> 
						
						<td width="49%" style="border: 0px solid black; padding: 15px; text-align: left;">'
						.'APPROVED ON : '.''.'<br /></td>  						
					</tr>   ';  
      return $output;  
 } 
 $rfqclosingtime=rfq_closing_time();
 $rfqclosingtime .= '</table>';
 $submissionconditions.= '<h5 style="text-align: left;"> APPROVAL REMARKS </h5>';
 
function rfq_submission_ins()  
 {       
      $output .= '
              <table cellspacing="0" cellpadding="1" style="color:#000; border: 1px solid black; border-collapse: collapse;">

				<tr >  
					<td width="100%">'.'  - All prices should include Sales Tax.'.'<br/>'
					                 .'  - Where goods are imported supplier should quote in foreign currency .'.'<br/>'
					.'</td>   
				</tr>  ';  
    return $output;  
 } 
 $rfq_submission_ins=rfq_submission_ins();
 $rfq_submission_ins .= '</table>';

// Print text using writeHTMLCell()
$pdf->writeHTMLCell(0, 0, '', '', $html, 0, 1, 0, true, '', true);
$pdf->Ln(6);
$pdf->writeHTMLCell(0, 0, '', '', $deliverydetails, 0, 1, 0, true, '', true);
$pdf->Ln(10);
$pdf->SetFont('helvetica', '', 10, '', true);
$pdf->writeHTMLCell(0, 0, '', '', $quotemsg, 0, 1, 0, true, '', true);
$pdf->Ln(2);
$pdf->SetFont('helvetica', '', 9, '', true);
$pdf->writeHTMLCell(0, 0, '', '', $rfqlineitems, 0, 1, 0, true, '', true);
$pdf->writeHTMLCell(0, 0, '', '', $rfqlineitems1, 0, 1, 0, true, '', true);
//$pdf->writeHTMLCell(0, 0, '', '', $rfqlineitems2, 0, 1, 0, true, '', true);
$pdf->writeHTMLCell(0, 0, '', '', $rfqlineitems3, 0, 1, 0, true, '', true);
$pdf->Ln(18);
$pdf->writeHTMLCell(0, 0, '', '', $rfqclosingtime, 0, 1, 0, true, '', true);
$pdf->Ln(4);
$pdf->writeHTMLCell(0, 0, '', '', $submissionconditions, 0, 1, 0, true, '', true);
$pdf->SetFont('helvetica', '', 8, '', true);
$pdf->writeHTMLCell(0, 0, '', '', $rfq_submission_ins, 0, 1, 0, true, '', true);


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

//============================================================+
// END OF FILE
//============================================================+
