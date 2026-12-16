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
include_once($path_to_root .'/billingcentre/includes/billingcentre_db.inc');
include_once($path_to_root.'/sales/includes/db/customers_db.inc');
include_once($path_to_root.'/admin/db/company_db.inc');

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

//ob_start();
include_once('config_db.php');
//include_once('tcpdf_include.php');
include_once('tcpdf_include_po.php');

// Extend the TCPDF class to create custom Header and Footer
class MYPDF extends TCPDF {

    //Page header
    public function Header() {
        // Logo
        //$image_file = K_PATH_IMAGES.'logo_example.jpg';
        $this->Image($image_file, 10, 10, 15, '', 'JPG', '', 'T', false, 300, '', false, false, 0, false, false, false);
        // Set font
        $this->SetFont('helvetica', 'B', 20);
        // Title
        //$this->Cell(0, 15, '<< TCPDF Example 003 >>', 0, false, 'C', 0, '', 0, false, 'M', 'M');
    }

    // Page footer
    public function Footer() {
        // Position at 15 mm from bottom
        $this->SetY(-15);
        // Set font
        $this->SetFont('helvetica', '', 8);
        // Page number
        $this->Cell(0, 10, 'ORAKO LIMITED | ORAKO BUILDING 1st & 3rd FLOOR | Freight Road, JKIA Cargo Center,Nairobi Kenya', 0, false, 'C', 0, '', 0, false, 'T', 'M');
    }
}

$_SESSION['InvoiceInfo']=inv_info($_GET['InvNo']);
$_SESSION['iInfo'] = db_fetch($_SESSION['InvoiceInfo']);

$_SESSION['coyInfo']= get_company_prefs();
$_SESSION['ourInfo'] = db_fetch($_SESSION['coyInfo']);

$_SESSION['invLINES'] = getInvLines($_GET['InvNo']);


// create new PDF document
//$pdf = new TCPDF('', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('ORAKO LIMITED - CONTROLLED DOCUMENTS');
$pdf->SetTitle('INVOICE GENERATOR');
$pdf->SetSubject('INVOICE GENERATOR');
$pdf->SetKeywords('INVOICE GENERATOR, ORAKO LIMITED');
//$pdf->Ln(35);

// set default header data
//$pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, 'ORAKO LIMITED',array(0, 64, 255), array(0, 64, 128));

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

// ----------------------------------------------------------------------
// IMPORTANT: disable font subsetting to allow users editing the document
$pdf->setFontSubsetting(false);
$pdf->SetFont('freesans', '', 10, '', false);
//$pdf->AddPage();
$pdf->AddPage("P");
$pdf->setFontSubsetting(true);
$pdf->SetFont('freesans', '', 9, '', true);

 function rfq_header()  
 {       
      $output .= '  <table cellspacing="0" cellpadding="1" style="font-size:10px; margin-left: auto; margin-right: auto; width :100%;">
	                 <tr> 
						 <td width="57%" style="text-align:left;">
							    <img src="logo.png" height="130" width="184"/>
						 </td>
						 
						<td width="43%">
								<table cellspacing="0" cellpadding="1" style="border-radius: 4px;
																			  border: 1px solid #093d85;
																			  background-color: #1f618d;
																			  transition: .3s;
																			  padding:4px 4px 4px 4px;
																			  font-size:11px;
																			  color: #fff;">

									<tr>  							
										<td width="100%" style="font-size:20px; font-weight:900px; text-align:center;"><b>INVOICE</b></td> 
									</tr>
									<tr> 
										<td width="100%" style="font-size:11px; text-align:left;">'.' &nbsp; </td> 
									</tr>
									<tr> 
										<td width="5%" style="font-size:11px; text-align:left;">'.'<b> &nbsp; </b></td> 
										<td width="30%" style="font-size:12px; text-align:left;">'.'<b> Reference # </b></td> 
										<td width="5%"  style="font-size:12px; text-align:left;">'.'<b> : </b></td> 
										<td width="60%" style="font-size:12px; text-align:left;">'.'<b> '.$_GET['InvNo'].' </b></td> 
									</tr>
									<tr> 
										<td width="5%" style="font-size:11px; text-align:left;">'.'<b> &nbsp; </b></td>
										<td width="30%" style="font-size:11px; text-align:left;">'.'<b> Invoice Date </b></td> 
										<td width="5%"  style="font-size:11px; text-align:left;">'.'<b> : </b></td> 
										<td width="60%" style="font-size:11px; text-align:left;">'.'<b> '.$_SESSION['iInfo']['invcreationdate'].' </b></td> 
									</tr>
									<tr> 
										<td width="5%" style="font-size:11px; text-align:left;">'.'<b> &nbsp; </b></td>
										<td width="30%" style="font-size:11px; text-align:left;">'.'<b> Due Date </b></td> 
										<td width="5%"  style="font-size:11px; text-align:left;">'.'<b> : </b></td> 
										<td width="60%" style="font-size:11px; text-align:left;">'.'<b> '.$_SESSION['iInfo']['invduedate'].' </b></td> 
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

 $html=rfq_header();
 $html .= '</table>';
 
function requested_items()  
	 {       
		  $output .= '<table cellspacing="0" cellpadding="1" style="border-radius: 4px;
																			  transition: .3s;
																			  padding:4px 4px 4px 4px;
																			  color: #fff;">
								
								<tr style="font-size:10px; background-color:#1f618d;color:#fff; border: 1px solid black; border-collapse: collapse;">
									<td width="49%" style="font-size:13px; font-weight:700px; text-align:left; border: 1px solid #093d85; background-color: #1f618d;">
									   <strong> Our Info </strong>
									</td>
									<td width="2%" style="background-color: #fff;">&nbsp;</td>
									<td width="49%" style="font-size:13px; font-weight:700px; text-align:left; border: 1px solid #093d85; background-color: #1f618d;">
									   <strong> Customer Info </strong>
									</td>
								</tr>
								
								<tr>
								
									<td width="49%" style="text-align:left;">
									   <br/>
									   <span style="color:#42464a;  font-weight:bold; font-size:15px;">'.strtoupper($_SESSION['coyInfo']['coy_name']).'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"> Address : '.$_SESSION['coyInfo']['postal_address'].'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"> Phone   : '.$_SESSION['coyInfo']['phone'].'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"> Email   : '.$_SESSION['coyInfo']['email'].'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"> TAX ID  : '.$_SESSION['coyInfo']['gst_no'].'</span>
										
									</td>
									
									<td width="2%">&nbsp;</td>
								
									<td width="49%" style="text-align:left;"> 
									   <br/>
									   <span style="color:#42464a;  font-weight:bold; font-size:15px;"> '.strtoupper(customer_name($_SESSION['iInfo']['cust'])).'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"> Address : '.customer_address($_SESSION['iInfo']['cust']).'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"> Phone   : '.customer_tel($_SESSION['iInfo']['cust']).'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"> Email   : '.customer_email($_SESSION['iInfo']['cust']).'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"> TAX ID  : '.customer_taxid($_SESSION['iInfo']['cust']).'</span>
										
									</td>
								</tr>';  
		  return $output;  
	 } 
	 
function invheader()  
	 {       
		  $invheader .= '<tr><td width="100%">&nbsp;</td></tr><tr><td width="100%">&nbsp;</td></tr></table>
		                 <table cellspacing="0" cellpadding="2" style="padding:10px; font-size:10px; border: 0px solid #000000; border-collapse: collapse;">
							<tr style="font-size:13px; background-color:#1f618d;color:#fff;">
							
								<td width="40%"><strong> Item     </strong></td>
								<td width="12%"><strong> Units    </strong></td>
								<td width="12%"><strong> Period   </strong></td>
								<td width="12%"><strong> Quantity </strong></td>
								<td width="12%"><strong> Price    </strong></td>
								<td width="12%"><strong> Total    </strong></td>
							</tr>';  
										
		return $invheader;  
	 } 
 
 function lineitems()  
	 {       
		  $itemNo=1;
		  $html_center="";
		  while($_SESSION['lineitem'] =  mysqli_fetch_array($_SESSION['invLINES']))
		  {
				//$AvailStock  = SumAsoPutAwayStock($_SESSION['lineitem']['order_num']) - SumAsoDispatchedStock($_SESSION['lineitem']['order_num']);
				if($_SESSION['lineitem']['billitemdesc']=="NA")
					{
						$itemdesc  = $_SESSION['lineitem']['description'];
					}else{
						$itemdesc  = $_SESSION['lineitem']['description'].'<br/>'.$_SESSION['lineitem']['billitemdesc'];
					}
				//$itemdesc  = $_SESSION['lineitem']['description'];
				$billingunits  = $_SESSION['lineitem']['billingunit'];
				$billingperiod  = $_SESSION['lineitem']['BLNGPR'];
				$billingquantity  = $_SESSION['lineitem']['BLNGQT'];
				$unitcost  = $_SESSION['lineitem']['unitcost'];
				$totalcost  = $_SESSION['lineitem']['totalcost'];
					
				$html_center  = $html_center.'
						<tr style="padding:10px; font-size:10px; border-bottom: 1px solid #222">
								<td width="40%" style="border: 1px solid grey;">'.'   '.$itemdesc.'</td>
								<td width="12%" style="border: 1px solid grey;">'.'    '.$billingunits.'</td>
								<td width="12%" style="border: 1px solid grey;">'.'    '.$billingperiod.'</td>
								<td width="12%" style="border: 1px solid grey;">'.'    '.$billingquantity.'</td>
								<td width="12%" style="border: 1px solid grey;">'.'    '.number_format($unitcost,2).'</td>
								<td width="12%" style="border: 1px solid grey;">'.'    '.number_format($totalcost,2).'</td>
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
								
								<td width="76%" style="background-color: #fff; text-align:left; color:#42464a; font-weight:bold; font-size:13px;">
								  <br/>
								  <b> NOTE : </b>
								</td>
								<td width="12%" style="text-align:left; background-color:#1f618d;color:#fff;">  Sub Total </td>
								<td width="12%" style="text-align:right; background-color:#1f618d;color:#fff;"><strong>'.number_format(getInvSubTotals($_GET['InvNo']),2).'  </strong></td>		
						</tr>
						<tr style="font-size:10px;">
								
								<td width="76%">
								    1. Prices are expressed in Kenya Shillings (KES)
								</td>
								<td width="12%" style="text-align:left; background-color:#1f618d;color:#fff;">  Discount </td>
								<td width="12%" style="text-align:right; background-color:#1f618d;color:#fff;"> <strong> '.number_format(getInvDiscount($_GET['InvNo']),2).' </strong></td>		
						</tr>
						<tr style="font-size:10px;">
								
								<td width="76%">
								    2. Prices are inclusive of 16% V.A.T Tax
								</td>
								<td width="12%" style="text-align:left; background-color:#1f618d;color:#fff;">  V.A.T(16%) </td>
								<td width="12%" style="text-align:right; background-color:#1f618d;color:#fff;"> <strong>'.number_format(InvTaxPdf($_GET['InvNo']),2).'  </strong></td>		
						</tr>
						<tr style="font-size:10px;">
								
								<td width="76%">
								   3. Please include the Invoice # on your cheque or state on the bank transfer details.
								</td>
								<td width="12%" style="text-align:left; background-color:#1f618d;color:#fff;">  <strong> Total </strong></td>
								<td width="12%" style="text-align:right; background-color:#1f618d;color:#fff;"><strong> '.number_format(getInvTotals($_GET['InvNo']),2).'</strong></td>		
						</tr>
						<tr style="font-size:10px;">
								
								<td width="76%"></td>
								<td width="12%" style="text-align:left; background-color:#1b6803;color:#fff;">  <strong> Paid Amt </strong></td>
								<td width="12%" style="text-align:right; background-color:#1b6803;color:#fff;"><strong> '.number_format(getInvAmtPaid($_GET['InvNo']),2).'</strong></td>		
						</tr>
						<tr style="font-size:10px;">
								
								<td width="76%"></td>
								<td width="12%" style="text-align:left; background-color:#f90227;color:#fff;">  <strong> Total Due </strong></td>
								<td width="12%" style="text-align:right; background-color:#f90227;color:#fff;"><strong> '.number_format(getInvAmtBal($_GET['InvNo']),2).'</strong></td>		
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
 $invheader=invheader();
 $lineitems=lineitems();
 $totals=totals();
 $requested_items3 .= '</table>';
 $Approvals=Approvals();
 $Approvals1 .= '</table>';


// Print text using writeHTMLCell()
//$pdf->writeHTMLCell(0, 0, '', '', $html2, 0, 1, 0, true, '', true);
$pdf->Ln(3);
$pdf->setXY(10,20);
$pdf->writeHTMLCell(0, 0, '', '', $html, 0, 1, 0, true, '', true);
// CODE 39 EXTENDED
$pdf->setXY(112,56);
$pdf->write1DBarcode($_GET['asonum'], 'C128A', '', '', '', 15, 0.4, $style, 'N');
$pdf->Ln(2);
//$pdf->writeHTMLCell(0, 0, '', '', $deliverydetails, 0, 1, 0, true, '', true);
//$pdf->writeHTML($deliverydetails . $deliverydetails1, true, false, false, false, '');
$pdf->SetFont('helvetica', '', 9, '', true);
//$pdf->Ln(2);
$pdf->setXY(10,70);
$pdf->writeHTML($requested_items1 .$invheader.$lineitems.$totals.$requested_items3, true, false, false, false, '');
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
ob_end_clean();//Close and output PDF document
// ********************************************************
// Invoice STATUS WATER MARK
// ********************************************************
if($_GET['invSTATUS']==1)
	{
		$pdf->setPage( 1 );
		$myPageWidth = $pdf->getPageWidth();
		$myPageHeight = $pdf->getPageHeight();
		$myX = ( $myPageWidth / 2 ) - 50;
		$myY = ( $myPageHeight / 2 ) + 40;
		$pdf->SetAlpha(0.09);
		$pdf->StartTransform();
		$pdf->Rotate(45, $myX, $myY);
		$pdf->SetFont("courier", "B", 90);
		$pdf->Text($myX, $myY,"DRAFT");
		$pdf->StopTransform();
		$pdf->SetAlpha(1);
	}
if($_GET['invSTATUS']==2)
	{
		$pdf->setPage( 1 );
		$myPageWidth = $pdf->getPageWidth();
		$myPageHeight = $pdf->getPageHeight();
		$myX = ( $myPageWidth / 2 ) - 50;
		$myY = ( $myPageHeight / 2 ) + 40;
		$pdf->SetAlpha(0.09);
		$pdf->StartTransform();
		$pdf->Rotate(45, $myX, $myY);
		$pdf->SetFont("courier", "B", 70);
		$pdf->Text($myX, $myY,"NEW");
		$pdf->StopTransform();
		$pdf->SetAlpha(1);
	}
if($_GET['invSTATUS']==3)
	{
		$pdf->setPage( 1 );
		$myPageWidth = $pdf->getPageWidth();
		$myPageHeight = $pdf->getPageHeight();
		$myX = ( $myPageWidth / 2 ) - 50;
		$myY = ( $myPageHeight / 2 ) + 40;
		$pdf->SetAlpha(0.09);
		$pdf->StartTransform();
		$pdf->Rotate(45, $myX, $myY);
		$pdf->SetFont("courier", "B", 70);
		$pdf->Text($myX, $myY,"UNPAID");
		$pdf->StopTransform();
		$pdf->SetAlpha(1);
	}
if($_GET['invSTATUS']==4)
	{
		$pdf->setPage( 1 );
		$myPageWidth = $pdf->getPageWidth();
		$myPageHeight = $pdf->getPageHeight();
		$myX = ( $myPageWidth / 2 ) - 50;
		$myY = ( $myPageHeight / 2 ) + 40;
		$pdf->SetAlpha(0.09);
		$pdf->StartTransform();
		$pdf->Rotate(45, $myX, $myY);
		$pdf->SetFont("courier", "B", 50);
		$pdf->Text($myX, $myY,"PARTIALLY PAID");
		$pdf->StopTransform();
		$pdf->SetAlpha(1);
	}
if($_GET['invSTATUS']==5)
	{
		$pdf->setPage( 1 );
		$myPageWidth = $pdf->getPageWidth();
		$myPageHeight = $pdf->getPageHeight();
		$myX = ( $myPageWidth / 2 ) - 50;
		$myY = ( $myPageHeight / 2 ) + 40;
		$pdf->SetAlpha(0.09);
		$pdf->StartTransform();
		$pdf->Rotate(45, $myX, $myY);
		$pdf->SetFont("courier", "B", 45);
		$pdf->Text($myX, $myY,"PAID");
		$pdf->StopTransform();
		$pdf->SetAlpha(1);
	}
if($_GET['invSTATUS']==6)
	{
		$pdf->setPage( 1 );
		$myPageWidth = $pdf->getPageWidth();
		$myPageHeight = $pdf->getPageHeight();
		$myX = ( $myPageWidth / 2 ) - 50;
		$myY = ( $myPageHeight / 2 ) + 40;
		$pdf->SetAlpha(0.09);
		$pdf->StartTransform();
		$pdf->Rotate(45, $myX, $myY);
		$pdf->SetFont("courier", "B", 45);
		$pdf->Text($myX, $myY,"CANCELLED");
		$pdf->StopTransform();
		$pdf->SetAlpha(1);
	}
// **********************************************************
// END WATER MARK
// **********************************************************
$rand = mt_rand(1000,9999);
$pdf->Output($_SERVER['DOCUMENT_ROOT'] . 'orakowms/repository/Invoices/'.$rand.'-'.$_GET['InvNo'].'.pdf', 'F');
newInv_notifycustomer(customer_email($_SESSION['iInfo']['cust']),$_GET['InvNo'],$_SERVER['DOCUMENT_ROOT'].'orakowms/repository/Invoices/'.$rand.'-'.$_GET['InvNo'].'.pdf');
header('Location:'.$path_to_root.'/billingcentre/commit_inv.php?task=sndinv1&sts=1&InvId='.$_GET['InvId'].'&InvNo='.$_GET['InvNo'].'&CustNo='.strtoupper(customer_name($_SESSION['iInfo']['cust'])));
