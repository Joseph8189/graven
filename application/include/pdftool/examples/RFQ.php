<?php
//============================================================+
// File name   : example_014.php
// Begin       : 2008-03-04
// Last Update : 2013-05-14
//
// Description : Example 014 for TCPDF class
//               Javascript Form and user rights (only works on Adobe Acrobat)
//
// Author: Nicola Asuni
//
// (c) Copyright:
//               Nicola Asuni
//               Tecnick.com LTD
//               www.tecnick.com
//               info@tecnick.com
//============================================================+

/**
 * Creates an example PDF TEST document using TCPDF
 * @package com.tecnick.tcpdf
 * @abstract TCPDF - Example: Javascript Form and user rights (only works on Adobe Acrobat)
 * @author Nicola Asuni
 * @since 2008-03-04
 */
 /*
echo "<br />";
$page_security = 'SA_REQUISITIONS';
$path_to_root = "../..";
include_once($path_to_root . "/session.inc");

page(_($help_context = "Purchase Requisition Details"), true);

include_once($path_to_root . "/ui.inc");
include_once($path_to_root . "/modules/requisitions/includes/modules_db.inc");
*/

 
// Include the main TCPDF library (search for installation path).
require_once('tcpdf_include.php');

// create new PDF document
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('TPGCL PROCUREMENT');
$pdf->SetTitle('REQUEST FOR QUOTATION | No. '.$_GET['PRno']);
$pdf->SetSubject('TCPDF Tutorial');
$pdf->SetKeywords('TCPDF, PDF, example, test, guide');
$pdf->Ln(35);
// set default header data
//$pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, PDF_HEADER_TITLE.' 014', PDF_HEADER_STRING);
$pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, 'TRIUMPH POWER GENERATING COMPANY LIMITED',PDF_HEADER_STRING);

// set header and footer fonts
//$pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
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
$pdf->SetFont('dejavusans', '', 9, '', true);

// Add a page
// This method has several options, check the source code documentation for more information.
//$pdf->AddPage();


// Set some content to print
 function rfq_header()  
 {       
      $output .= '
<h2 style="text-align: center;">REQUEST FOR QUOTATION </h2>
<table cellspacing="0" cellpadding="1" style="border: 1px solid black; border-collapse: collapse;">
    <tr style="background-color:#bfc9d0;color:#000; border: 1px solid black; border-collapse: collapse;">
        <td width="43%"><strong>RFQ Title</strong></td>
        <td width="22%"><strong>RFQ No.</strong></td>
        <td width="15%"><strong>Issue Date</strong></td>
		<td width="20%"><strong>Supplier Acc No.</strong></td>
    </tr>
	<tr>  
        <td width="43%">'.'REPLACEMENT FOR HIGH PRESSURE CONNECTING PIECES '.'</td>  
        <td width="22%">'.$_GET["PRno"].'</td>  
        <td width="15%">'.date('Y-d-m').'</td>  
        <td width="20%">'.$_GET["PRno"].'</td> 
    </tr>   ';  
    return $output;  
 }

 $html=rfq_header();
 $html .= '</table>';
 $html .= '
<table cellspacing="0" cellpadding="1" style="border: 1px solid black; border-collapse: collapse;">
	<tr>
		<td> Note : Please write the above RFQ No in all correspondences. </td>
    </tr>
</table>';

 function buyer_vendor_details()  
 {       
      $output .= '
              <table cellspacing="0" cellpadding="1" style=" border-collapse: collapse;">
					<tr>  
						<td width="44%" style="border: 1px solid #ddd; background-color: #bfc9d0; padding: 15px; text-align: left;">'
						.'<strong>'.'Purchasing Office : '.''.'</strong>'.'<br/>'
						.'<strong>'.'User Section      : '.''.'</strong>'.'<br/>'
						.'<strong>'.'Delivery Date     : '.''.'</strong>'.'<br/>'
						.'<strong>'.'Delivery Location : '.''.'</strong>'.'<br/>'.
						'</td>  
						
						<td width="12%" style="border: 0px solid #fff;">'.'&nbsp;'.'</td>  
						
						<td width="44%" style="border: 1px dotted black;">'
						.'<strong>'.'Supplier\'s Details '.''.'</strong>'.'<hr/>'.'<br/>'
						.'<strong>'.'Company Name      : '.'</strong>'.$_GET["PRno"].'<br/>'
						.'<strong>'.'Postal Address    &nbsp;: '.''.'</strong>'.'<br/>'
						.'<strong>'.'City/Town &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; : '.''.'</strong>'.'<br/>'
						.'<strong>'.'Country / State &nbsp; : '.''.'</strong>'.'<br/>'
						.'<strong>'.'Tel No : '.''.'</strong>'.'<br/>'
						.'<strong>'.'Email Address : '.''.'</strong>'.'<br/>'
						.'<strong>'.'Contact Person : '.''.'</strong>'.'<br/>'.
						'</td>  
					</tr>   ';  
    return $output;  
 }

 $buyervendor=buyer_vendor_details();
 $buyervendor .= '</table>';
 
 function rfq_lineitems()  
 {       
      $output .= '
<table cellspacing="0" cellpadding="1" style="border: 1px solid black; width:100%;">
    <tr style="background-color:#bfc9d0;color:#000; border: 1px solid black; border-collapse: collapse;">
        <td width="15%"><strong>Item Code </strong></td>
        <td width="14%"><strong>Part No.</strong></td>
        <td width="35%"><strong> Description </strong></td>
		<td width="8%"><strong> Qty </strong></td>
		<td width="8%"><strong> UoM </strong></td>
		<td width="20%"><strong> Unit Price</strong></td>
    </tr>
	<tr>   
        <td width="15%" style="border: 1px solid black;">'.'5010102-001'.'</td>  
        <td width="14%" style="border: 1px solid black;">'.'L31100-151'.'</td>  
        <td width="35%" style="border: 1px solid black;">'.'SEAL RINGS'.'</td> 
        <td width="8%" style="border: 1px solid black;">'.'45'.'</td>  
        <td width="8%" style="border: 1px solid black;">'.'PIECE'.'</td>  
        <td width="20%" style="border: 1px solid black;">
		        <input type="text" name="'.$_GET['PRno'].'" value="" size="16" maxlength="15" />
		</td>    
    </tr> 
	<tr>   
        <td width="15%" style="border: 1px solid black;">'.'5010102-001'.'</td>  
        <td width="14%" style="border: 1px solid black;">'.'L31100-151'.'</td>  
        <td width="35%" style="border: 1px solid black;">'.'SEAL RINGS'.'</td> 
        <td width="8%" style="border: 1px solid black;">'.'45'.'</td>  
        <td width="8%" style="border: 1px solid black;">'.'PIECE'.'</td>  
        <td width="20%" style="border: 1px solid black;">
		        <input type="text" name="'.$_GET['PRno'].'" value="" size="16" maxlength="15" />
		</td>    
    </tr> 
	';  
    return $output;  
 }

 $rfqlineitems=rfq_lineitems();
 $rfqlineitems .= '</table>';
 $quotecurr.= '
<table cellspacing="0" cellpadding="1">
	<tr>
	    <td width="73%"> &nbsp; </td>	
		<td>   
		   <label for="selection">Select Quotation Currency </label> <br />
			<select name="selection" size="1" width="300">
				<option value="KES">Kenya Shillings</option>
				<option value="USD">US Dollars</option>
				<option value="EUR">Euros</option>
				<option value="POUNDS">Pounds</option>
			</select>
		</td>		 
    </tr>
</table>';
 $quotemsg.= '<h5 style="text-align: center;"> PLEASE QUOTE FOR THE ITEMS BELOW </h5>';
 $remarkstitle.= '<h5 style="text-align: left;"> REMARKS </h5>';
 $remarks .= '<textarea cols="80" rows="5" name="text"> </textarea><br />';
 
function rfq_closing_time()  
 {       
      $output .= '
              <table cellspacing="0" cellpadding="1" style=" border-collapse: collapse;">
					<tr>  
						<td width="49%" style="border: 0px solid black; padding: 15px; text-align: left;">'
						.'Closing Date : '.''.'</td>  
						
						<td width="2%" style="border: 0px solid #fff;">'.'&nbsp;'.'</td> 
						
						<td width="49%" style="border: 0px solid black; padding: 15px; text-align: left;">'
						.'Closing Time : '.''.'<br /></td>  						
					</tr>   ';  
    return $output;  
 } 
 $rfqclosingtime=rfq_closing_time();
 $rfqclosingtime .= '</table>';
 $submissionconditions.= '<h5 style="text-align: left;"> INSTRUCTIONS FOR SUBMITTING QUOTES </h5>';
 
function rfq_submission_ins()  
 {       
      $output .= '
              <table cellspacing="0" cellpadding="1" style="color:#000; border: 1px solid black; border-collapse: collapse;">

				<tr >  
					<td width="40%">'.'  - All prices should include Sales Tax.'.'<br/>'
					                 .'  - Where goods are imported supplier should quote in foreign currency .'.'<br/>'
					.'</td>  
					
					<td width="20%">'.'&nbsp;'.'</td>   
					
					<td width="40%">'.'  -  Please select cusrrency for the quote and enter unit price for each line item.'.'<br/>'
					                 .'  -  Quote validity period must be indicated .'.'<br/>'
					                 .'  -  Please complete the attached Technical and Price Schedule .'.'<br/>'
					.'</td>  
				</tr>  ';  
    return $output;  
 } 
 $rfq_submission_ins=rfq_submission_ins();
 $rfq_submission_ins .= '</table>';

// Print text using writeHTMLCell()
$pdf->writeHTMLCell(0, 0, '', '', $html, 0, 1, 0, true, '', true);
$pdf->Ln(6);
$pdf->writeHTMLCell(0, 0, '', '', $buyervendor, 0, 1, 0, true, '', true);
$pdf->Ln(15);
$pdf->SetFont('dejavusans', '', 10, '', true);
$pdf->writeHTMLCell(0, 0, '', '', $quotemsg, 0, 1, 0, true, '', true);
$pdf->Ln(2);
$pdf->SetFont('dejavusans', '', 9, '', true);
$pdf->writeHTMLCell(0, 0, '', '', $quotecurr, 0, 1, 0, true, '', true);
$pdf->Ln(5);
$pdf->SetFont('dejavusans', '', 9, '', true);
$pdf->writeHTMLCell(0, 0, '', '', $rfqlineitems, 0, 1, 0, true, '', true);
$pdf->Ln(4);
$pdf->SetFont('dejavusans', '', 10, '', true);
$pdf->writeHTMLCell(0, 0, '', '', $remarkstitle, 0, 1, 0, true, '', true);
$pdf->writeHTMLCell(0, 0, '', '', $remarks, 0, 1, 0, true, '', true);
$pdf->Ln(18);
$pdf->writeHTMLCell(0, 0, '', '', $rfqclosingtime, 0, 1, 0, true, '', true);
$pdf->Ln(4);
$pdf->writeHTMLCell(0, 0, '', '', $submissionconditions, 0, 1, 0, true, '', true);
$pdf->SetFont('dejavusans', '', 8, '', true);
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
