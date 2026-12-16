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
//include_once($path_to_root.'/inventory/includes/items_db.inc');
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
        $this->Cell(0, 10, 'Orako Limited | Orako Building 1st & 3rd FLOOR | Freight Road, JKIA Cargo Center,Nairobi Kenya', 0, false, 'C', 0, '', 0, false, 'T', 'M');
    }
}

$_SESSION['InvoiceInfo']=inv_info($_GET['InvNo']);
$_SESSION['iInfo'] = db_fetch($_SESSION['InvoiceInfo']);

$_SESSION['coyInfo']= get_company_prefs();
$_SESSION['ourInfo'] = db_fetch($_SESSION['coyInfo']);

$_SESSION['asoLINES'] = getASOLines($_GET['asonum']);

$_SESSION['today'] =  date('Y-m-d');

$_SESSION['OrderInfo']=order_info($_GET['asonum']);
$_SESSION['oInfo'] = db_fetch($_SESSION['OrderInfo']);

if($_SESSION['oInfo']['type']==1)
{   
    $_SESSION['type'] = 'AIR INBOUND';
}else{
	$_SESSION['type'] = 'AIR OUTBOUND';
}

$_SESSION['consigneeId'] = customer_name($_SESSION['oInfo']['cust_id']);
$_SESSION['consigneeAdrs'] = customer_address($_SESSION['oInfo']['cust_id']);
//$_SESSION['personid'] = customer_personid($_SESSION['oInfo']['cust_id']);
$_SESSION['consigneeEmail'] = customer_email($_SESSION['oInfo']['cust_id']);
$_SESSION['consigneeTel'] = customer_tel($_SESSION['oInfo']['cust_id']);
$_SESSION['consigneeTaxid'] = customer_taxid($_SESSION['oInfo']['cust_id']);

$_SESSION['WreceiptInfo']=wr_info(substr_replace($_GET['asonum'],"WHR",0,3));
$_SESSION['wrInfo'] = db_fetch($_SESSION['WreceiptInfo']);

$_SESSION['orgdestInfo']=aso_dest_origin($_SESSION['oInfo']['country']);
$_SESSION['odInfo'] = db_fetch($_SESSION['orgdestInfo']);

$_SESSION['carrierInfo']=aso_carrier($_SESSION['oInfo']['cargo_carriers']);
$_SESSION['ccInfo'] = db_fetch($_SESSION['carrierInfo']);

		/* Barcode */
		$_SESSION['tmpBarcodeID'] = rand(0,9) . rand(1,9) . rand(2,9). rand(3,9) . rand(4,9) . rand(5,9) . rand(6,9) . rand(7,9) . rand(8,9) . rand(9,9) . rand(10,9) . rand(11,9) . rand(12,9).rand(13,9).rand(14,9).rand(15,9).rand(16,9).rand(17,9).rand(18,9).rand(19,9).rand(20,9);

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

// ---------------------------------------------------------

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
						 <td width="27%" style="text-align:left;">
							    <img src="logo.png" height="110" width="164"/>
						 </td>
						 <td width="34%" style="text-align:left;">
									   <br/>
									   <span style="color:#798376;  font-weight:bold; font-size:15px;">'.strtoupper($_SESSION['coyInfo']['coy_name']).'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;">'.'Freight Road, JKIA Cargo Center <br/> Nairobi Kenya'.'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"> ORAKO BUILDING, Ground Floor</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"> Phone   : '.$_SESSION['coyInfo']['phone'].'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"> Email   : '.$_SESSION['coyInfo']['email'].'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"> www.orako.co.ke </span>
						 </td>
						 
						<td width="33%">
								<table cellspacing="0" cellpadding="1" style="border-radius: 4px;
																			  border: 1px solid #fff;
																			  background-color: #fff;
																			  transition: .3s;
																			  padding:4px 4px 4px 4px;
																			  font-size:11px;
																			  color: #798376;">

									<tr>  							
										<td width="100%" style="font-size:17px; font-weight:900px; text-align:right;"><b> STORAGE ORDER </b></td> 
									</tr>
								</table>			
										
						</td> 
					 </tr>
					 <tr>
					        <td width="100%" style="font-size:8px; font-weight:900px; text-align:left;">
										    <br/>
										    <b> Printed  On   :   '.$_SESSION['today'].'</b><br/>
										    <b> Printed  By   :    '.strtoupper($_SESSION["wa_current_user"]->username).'</b>
							</td> 
					 </tr>
					</table>';  
    return $output;  
 }

 $html=rfq_header();
 $html .= '</table>';
 
function requested_items()  
	 {       
		  $output .= '<table cellspacing="0" cellpadding="1" style="border: 1px solid #000000; border-radius: 4px;
																			  transition: .3s;
																			  padding:4px 4px 4px 4px;
																			  color: #fff;">
								
								<tr style="font-size:10px; background-color:#1f618d;color:#fff; border: 1px solid black; border-collapse: collapse;">
									<td width="50%" style="font-size:13px; font-weight:700px; text-align:left; border: 1px solid #093d85; background-color: #1f618d;">
									   ORDER DETAILS
									</td>
								</tr>
								
								<tr>
								
									<td width="50%" style="text-align:left;">
									   <br/><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"><b> ORDER No  : </b> '.$_GET['asonum'].'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"><b> CUST REF / MANIFEST / AWB / CONSIGNMENT No  : </b> <br/></span>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;">&nbsp;'.$_SESSION['oInfo']['cust_ref'].'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"><b> DATE : </b>'.$_SESSION['oInfo']['creation_date'].'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"><b> TYPE : </b>'.$_SESSION['type'].'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"><b> ORG / DEST : </b>'.$_SESSION['odInfo']['name'].'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"><b> CARRIER : </b>'.strtoupper($_SESSION['ccInfo']['cargo_carrier']).'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"><b> EXP. ARRIVAL DATE : </b>'.$_SESSION['oInfo']['exp_arr_date'].'</span><br/>
								<span style="color:#42464a;  font-weight:normal; font-size:11px;"><b> EXP. DISPATCH DATE : </b>'.$_SESSION['oInfo']['exp_disp_date'].'</span><br/><br/>
										
									</td>
								</tr>
								
								<tr style="font-size:10px; background-color:#1f618d;color:#fff; border: 1px solid black; border-collapse: collapse;">
									<td width="50%" style="font-size:13px; font-weight:700px; text-align:left; border: 1px solid #093d85; background-color: #1f618d;">
									   CONSIGNEE
									</td>
									<td width="50%" style="font-size:13px; font-weight:700px; text-align:left; border: 1px solid #093d85; background-color: #1f618d;">
									   STORAGE & STOCK PICKING
									</td>
								</tr>
								
								<tr>
								
									<td width="50%" style="text-align:left;">     
									   <br/><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"> <strong>'.strtoupper($_SESSION['consigneeId']).'</strong></span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"> '.strtoupper($_SESSION['consigneeAdrs']).'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"> EMAIL :  '.strtoupper($_SESSION['consigneeEmail']).'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"> TEL No :  '.strtoupper($_SESSION['consigneeTel']).'</span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"> TAX No : '.strtoupper($_SESSION['consigneeTaxid']).'</span>
										
									</td>
								
									<td width="50%" style="text-align:left;">
									   <br/><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"><b> STORAGE : </b></span><br/>
									   <span style="color:#42464a;  font-weight:normal; font-size:11px;"><b> PICKING : </b></span>
									</td>
								</tr>';  
		  return $output;  
	 } 
	 
function invheader()  
	 {       
		  $invheader .= '<tr><td width="100%">&nbsp;</td></tr><tr><td width="100%">&nbsp;</td></tr></table>
		                 <table cellspacing="0" cellpadding="2" style="padding:10px; font-size:10px; border: 0px solid #000000; border-collapse: collapse;">
						 
							<tr style="font-size:13px; background-color:#1f618d;color:#fff;">
								<td width="10%"><strong> PIECES        <hr/>&nbsp;QTY</strong></td>
								<td width="14%"><strong> PACKAGE       <hr/>&nbsp;PO</strong></td>
								<td width="42%"><strong> DIMENSION     <hr/>&nbsp;ITEM DESCRIPTION</strong></td>
								<td width="11%"><strong> WEIGHT       </strong></td>
								<td width="11%"><strong> VOLUME       </strong></td>
								<td width="12%"><strong> LOCATION     </strong></td>
							</tr>';  
										
		return $invheader;  
	 } 
 
 function lineitems()  
	 {       
		  $QtyCount=0;
		  $volQty  = 0;
		  $itemNo=1;
		  $html_center="";
		  while($_SESSION['lineitem'] =  mysqli_fetch_array($_SESSION['asoLINES']))
		  {
				$qty  = $_SESSION['lineitem']['Qty'];
				$pkg  = $_SESSION['lineitem']['Pkg'];
				$dim  = $_SESSION['lineitem']['dim'].'<br/>'. $_SESSION['lineitem']['prod'];
				$wgt  = $_SESSION['lineitem']['Wgt'];
				$vol  = $_SESSION['lineitem']['L']*$_SESSION['lineitem']['W']*$_SESSION['lineitem']['H']/1000000;
					
				$html_center  = $html_center.'
						<tr style="padding:10px; font-size:10px; border-bottom: 1px solid #222">
								<td width="10%" style="border: 1px solid grey; text-align:right;">'.'    '.$qty.'</td>
								<td width="14%" style="border: 1px solid grey; text-align:left;">'.'     '.$pkg.'</td>
								<td width="42%" style="border: 1px solid grey; text-align:left;">'.'     '.$dim.'</td>
								<td width="11%" style="border: 1px solid grey; text-align:right;">'.'    '.$wgt.'</td>
								<td width="11%" style="border: 1px solid grey; text-align:right;">'.'    '.$vol.' CbM</td>
								<td width="12%" style="border: 1px solid grey; text-align:left; ">'.'     &nbsp;</td>
						</tr>';	
                $itemNo+=1; 
                $QtyCount+=$qty;
                $volQty+=$vol;     					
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
								</td>
								<td width="12%"> &nbsp; </td>
								<td width="12%"> &nbsp; </td>		
						</tr>
						<tr style="font-size:10px;">
								
								<td width="76%" style="background-color: #fff; text-align:left; color:#42464a; font-weight:bold; font-size:13px;">
								  <br/>
								</td>
								<td width="12%"> &nbsp; </td>
								<td width="12%"> &nbsp; </td>		
						</tr>
						<tr style="font-size:10px;">
								
								<td width="76%" style="background-color: #fff; text-align:left; color:#42464a; font-weight:bold; font-size:13px;">
								  <br/>
								</td>
								<td width="12%"> &nbsp; </td>
								<td width="12%"> &nbsp; </td>		
						</tr>
				</table>
				
		        <table cellspacing="0" cellpadding="3" style="padding:10px; font-size:9px;">
						<tr style="font-size:10px;">
						        <td width="58%">
								  <br/>
								  <b> NOTES / INSTRUCTIONS / COMMENTS </b></td>
								<td width="42%" style="text-align:left; background-color:#1f618d;color:#fff;"> <strong> TOTALS </strong> </td>		
						</tr>
						<tr style="font-size:10px;">
								
								<td width="58%" style="text-align:left; color:#1f618d;"><b> <i>'.$_SESSION['oInfo']['customer_notes'].' </i></b></td>
								<td width="14%" style="text-align:left; background-color:#1f618d;color:#fff;">  PIECES </td>
								<td width="14%" style="text-align:left; background-color:#1f618d;color:#fff;">  WEIGHT (KGs) </td>
								<td width="14%" style="text-align:right; background-color:#1f618d;color:#fff;"> VOLUME (CbM) </td>		
						</tr>
						<tr style="font-size:10px; border: 1px solid #093d85;"> 
								
								<td width="58%"></td>
								<td width="14%" style="text-align:right; border: 1px solid grey; ">'.AsoQtyCount($_GET['asonum']).' </td>
								<td width="14%" style="text-align:right; border: 1px solid grey; "> '.AsoWgtTotal($_GET['asonum']).' </td>
								<td width="14%" style="text-align:right; border: 1px solid grey; "> '.AsoVolTotal($_GET['asonum']).' </td>
						</tr>
						<tr style="font-size:10px;">
						        <td width="58%"></td>	
								<td width="42%" style="text-align:left; color:RED;"><b><i> Submit this document for delivery / pick up </i></b></td>	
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
$pdf->setXY(10,24);
$pdf->writeHTMLCell(0, 0, '', '', $html, 0, 1, 0, true, '', true);
// CODE 39 EXTENDED
$pdf->setXY(122,31);
//$pdf->write1DBarcode($_SESSION['tmpBarcodeID'], 'C128A', '', '', '', 15, 0.4, $style, 'N');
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
	
		$pdf->setPage( 1 );
		$myPageWidth = $pdf->getPageWidth();
		$myPageHeight = $pdf->getPageHeight();
		$myX = ( $myPageWidth / 2 ) - 50;
		$myY = ( $myPageHeight / 2 ) + 40;
		$pdf->SetAlpha(0.09);
		$pdf->StartTransform();
		$pdf->Rotate(45, $myX, $myY);
		$pdf->SetFont("courier", "B", 50);
		$pdf->Text($myX, $myY,"PENDING RECEIPT");
		$pdf->StopTransform();
		$pdf->SetAlpha(1);
	

// **********************************************************
// END WATER MARK
// **********************************************************

$pdf->Output($_SERVER['DOCUMENT_ROOT'] . 'orakowms/repository/ASOs/ASO'.date('Ymd').substr_replace($_GET['asonum'],"",0,12).'.pdf', 'F');
commitOrder_notifycustomer($_SESSION['consigneeEmail'],$_GET['asonum'],$_SERVER['DOCUMENT_ROOT'] . 'orakowms/repository/ASOs/ASO'.date('Ymd').substr_replace($_GET['asonum'],"",0,12).'.pdf');
header('Location:'.$path_to_root.'/inventory/commit_aso2.php?cust='.strtoupper($_SESSION['consigneeId']).'&aso_num='.$_GET['asonum']);
