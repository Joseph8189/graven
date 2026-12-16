<?php
//============================================================+
// PAUL KYULE MUTUA |                                         +
//============================================================+

//error_reporting(0); //hide php errors
//$page_security = 'SA_REQUISITIONS';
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
include_once('tcpdf_include_po.php');
//include_once('tcpdf_include.php');

$_SESSION['RequesitionInfo']=requisition_info($_GET['PRno']);
$_SESSION['rowInfo'] = db_fetch($_SESSION['RequesitionInfo']);
//$_SESSION['result'] = get_all_requisition_info($_GET['PRno']);
$_SESSION['result'] = get_supplier_allocations_po($_GET['rfqno'],$_GET['suppid']);
$_SESSION['poapprover'] = po_approver($_GET['pono']);
$_SESSION['poapproverInfo'] = db_fetch($_SESSION['poapprover']);
$_SESSION['totalitems'] = totalitems($_GET['PRno']);

$_SESSION['supplierinfo'] = get_supplier_added_to_pr($_GET['suppid']);

if($_SESSION['rowInfo']['delloc']=='KIT')
{
	$del_location='PLANT - ATHIRIVER';
}else{
	$del_location='MAIN OFFICE, ORAKO BUILDING';
}


// create new PDF document
$pdf = new TCPDF('', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('TPGCL PROCUREMENT/LMS');
$pdf->SetTitle('PURCHASE ORDER No. '.$_GET['pono']);
$pdf->SetSubject('TCPDF Tutorial');
$pdf->SetKeywords('TCPDF, PDF, example, test, guide');
//$pdf->Ln(35);


// set default header data
//$pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, 'TRIUMPH POWER GENERATING COMPANY LIMITED',array(0, 64, 255), array(0, 64, 128));

// set header and footer fonts
$pdf->setHeaderFont(array(PDF_FONT_NAME_MAIN, '', 8));
$pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

// set default monospaced font
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

// set margins
$pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
$pdf->SetHeaderMargin(100);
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
$pdf->SetFont('helvetica', '', 10, '', false);
$pdf->AddPage();
$pdf->setFontSubsetting(true);
$pdf->SetFont('helvetica', '', 9, '', true);

 function rfq_header()  
 {       
      $output .= '  <table cellspacing="0" cellpadding="1" style="font-size:10px; margin-left: auto; margin-right: auto; width :100%;">
	                 <tr> 
						 <td width="60%">
							    <img src="PO.jpg" height="24" width="160"/>
						 </td>
						 
						<td width="40%">
										<p style="text-align: right; font-size:15px;"> <b>PO No : '.$_GET['pono'].' </b><br/>
																					  <span style="text-align: right; font-size:8px; color:RED;">
																					  <i>Please use the above number in all correspodence.<br/> 
																					     Including Delivery Note & Invoice
																					  </i> 
																					  </span></p>
						</td> 
					 </tr>
					 
					 <tr> 
							 <td style="font-size:8px; color: #000000 text-align: right;" > <strong> ODN :'.substr_replace($_GET['PRno'],"PR",0,3).'  </strong> <br/></td>
					 </tr>
					</table>
					<br />
					
					<table cellspacing="0" cellpadding="1" style="font-size:10px; margin-left: auto; margin-right: auto; width :100%;">
					    <tr>
						 <td width="70%">
						  <table >
					        <tr>
				<td  style="border: 1px solid black;"><strong> <span style="font-size:8px;">Date Of Issue : </span></strong> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; '.date('d-m-Y').'<br/></td>
				<td  style="border: 1px solid black; border-collapse: collapse;"><br/><strong> <span style="font-size:8px;"> Quotation No : </span></strong> '.supp_qtenum($_GET['rfqno'],$_GET['suppid']).'</td>
					        </tr>
					        <tr>
								<td  width="100%" style="border: 1px solid black; border-collapse: collapse;"> <strong> <span style="font-size:8px;"> Purchasing Office / Dept : </span></strong>  '.$_SESSION['rowInfo']['deptname'].' <br/></td>
					        </tr>
					        <tr>
								<td  width="100%" style="border: 1px solid black; border-collapse: collapse;"> <strong> <span style="font-size:8px;"> User Section : </span></strong> 
								                  &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
												  '.$_SESSION['rowInfo']['point_of_use'].' <br/>
								</td>
					        </tr>
					        <tr>
								<td  width="50%" style="border: 1px solid black; border-collapse: collapse;"> <strong> <span style="font-size:8px;">
 								Delivery Date : </span></strong>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
								&nbsp;&nbsp;&nbsp;'.$_SESSION['rowInfo']['deldate'].'</td>
												  
								<td  width="50%" style="border: 1px solid black; border-collapse: collapse;"> <strong> <span style="font-size:8px;"> 
								Delivery Location : </span></strong>'.find_delivery_location($_GET['PRno']).'<br/></td>
					        </tr>
						  </table>
						 </td>
						 
						 <td width="30%">
						  <table>
					        <tr>
								<td  width="100%" style="border: 1px solid black; border-collapse: collapse;"> <strong> <small> </small></strong>
								&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
								<br/>
								
								<strong> <small> </small></strong>
								<u>Supplier Details </u><br/>
								
								<strong> <small> </small></strong>
								'.supp_no($_GET['suppid']).' <br/> 
								
								<strong> <small> </small></strong>
								'.strtoupper(supp_name($_GET['suppid'])).' <br/>
								
								<strong> <small> </small></strong>
								'.get_supplier_email($_GET['suppid']).'  <br/>
								
								<strong> <small> </small></strong>
								'.get_supplier_phone($_GET['suppid']).'  
								<br/>
								</td>
					        </tr>
						  </table>
						 </td>
						</tr>
						
					    <tr>
						 <td width="80%">
							  <table >
								<tr>
								   <td style="background-color:#fff; border: 1px solid black; border-collapse: collapse;"> <strong> <span style="font-size:8px;">
									   Title : </span></strong> 
									   &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
									   '.strtoupper($_SESSION['rowInfo']['pr_title']).'<br/> 
								   </td>
								</tr>
							  </table>
						 </td>
						 <td width="20%">
							  <table >
								<tr>
								   <td style="background-color:#fff; border: 1px solid black; border-collapse: collapse;"> <strong> <span style="font-size:8px;">
								   Currency : </span></strong> '.strtoupper($_GET['suppcurr']).'<br/> </td>
								</tr>
							  </table>
						 </td>
						 
						</tr>
					</table>';  
    return $output;  
 }

 $html=rfq_header();

function requested_items()  
	 {       
		  $output .= '<table cellspacing="0" cellpadding="2" style="padding:10px; font-size:10px; border: 0px solid #000000; border-collapse: collapse;">
							<tr style="font-size:10px; background-color:#1f618d;color:#fff;">
							
								<td width="4%" ><strong> S.N </strong></td>
								<td width="12%"><strong> Item Code </strong></td>
								<td width="11%"><strong> Part No.</strong></td>
								<td width="38%"><strong> Description Of Item</strong></td>
								<td width="6%"><strong> UoM </strong></td>
								<td width="5%"><strong> Qty </strong></td>
								<td width="11%"><strong> Price</strong></td>
								<td width="12%"><strong> Amount </strong></td>
								
							</tr>';  
										
		return $output;  
	 } 
	 
 function lineitems()  
	 {       
		  $itemNo=1;
		  $linetotal=0;
		  //$totalamount=0;
		  $html_center="";
		  while($_SESSION['pr_lineitem'] =  mysqli_fetch_array($_SESSION['result']))
		  {
				$itemcode=$_SESSION['pr_lineitem']['IC'];
				$partnum=itempartnum($_SESSION['pr_lineitem']['IC'],$_SESSION['pr_lineitem']['IT']);
				//$desc=itemdesc($_SESSION['pr_lineitem']['IC'],$_SESSION['pr_lineitem']['IT'],$_GET['PRno']);
				if($_SESSION['pr_lineitem']['IT']== 2){
			       $desc=itemdesc_type2($_SESSION['pr_lineitem']["IC"],$_SESSION['pr_lineitem']["IT"],$_GET['PRno'],$_SESSION['pr_lineitem']["REQDETID"]); 
	              }else{
			       $desc=itemdesc_type1($_SESSION['pr_lineitem']["IC"],$_SESSION['pr_lineitem'],$_GET['PRno']); 
	             }
				$qty=$_SESSION['pr_lineitem']['QTY'];
				$uom=itemuom($_SESSION['pr_lineitem']['IC'],$_SESSION['pr_lineitem']['IT']);
				
				$unitcost=number_format(unitcost($itemcode,$_GET['rfqno'],$_GET['suppid']),2);
				$allocated_qty=allocated_qty($itemcode,$_GET['rfqno'],$_GET['suppid']);
				$linetotal=number_format((unitcost($itemcode,$_GET['rfqno'],$_GET['suppid'])*$allocated_qty),2);
				//$linetotal=$allocated_qty*unitcost($itemcode,$_GET['rfqno'],$_GET['suppid']);
				//$linetotal=$allocated_qty*$unitcost;
				//unitcost($itemcode,$_GET['rfqno'],$_GET['suppid'])
				
				$html_center  = $html_center.'
						<tr style="padding:10px; font-size:9px;">
								
								<td width="4%" style="border: 1px solid #000000;">'.'    '.$itemNo.'</td>
								<td width="12%" style="border: 1px solid #000000;">'.'    '.$itemcode.'</td>
								<td width="11%" style="border: 1px solid #000000;">'.'    '.$partnum.'</td>
								<td width="38%" style="border: 1px solid #000000;">'.$desc.'</td>
								<td width="6%" style="border: 1px solid #000000;">'.'    '.$uom.'</td>
								<td width="5%" style="border: 1px solid #000000;  text-align:right;">'.'    '.$allocated_qty.'</td>
								<td width="11%" style="border: 1px solid #000000; text-align:right;">'.'    '.$unitcost.'</td>
								<td width="12%" style="border: 1px solid #000000; text-align:right;">'.'    '.$linetotal.'<br/></td>	
						</tr>';	
              $itemNo++; 		  
		   }
		   $total_bid_amount=Total_alloc_bid_amount($_GET['rfqno'],$_GET['suppid']);
            							//CHECK Discount Type
											if(disc_type($_GET['rfqno'],$_GET['suppid'])=='amt'){
												$check_amt="CHECKED";
												$discount=check_if_quote_discount_was_added($_GET['rfqno'],$_GET['suppid']);
											}else{
												$check_amt="";
												$discount=$total_bid_amount*check_if_quote_discount_was_added($_GET['rfqno'],$_GET['suppid'])/100;
											}
											
									    //CHECK Tax Type
											if(tax_type($_GET['rfqno'],$_GET['suppid'])=='amt'){ 
												$checktxt_amt="CHECKED"; 
												$tax=APPLICABLE_TAX_RATE($_GET['rfqno'],$_GET['suppid']);
											}else{
												$checktxt_amt="";
												$tax=($total_bid_amount-$discount)*APPLICABLE_TAX_RATE($_GET['rfqno'],$_GET['suppid'])/100;
											}

		   // TOTALS, TAX, DISCOUNTS
			//$total_bid_amount=Total_alloc_bid_amount($_GET['rfqno'],$_GET['suppid']);
			//$discount = $total_bid_amount *(supplier_discount_rate($_GET['rfqno'],$_GET['suppid'])/100);
			$total_after_discount = $total_bid_amount - $discount;
			//$tax_amount = $total_after_discount*(supplier_tax_rate($_GET['rfqno'],$_GET['suppid'])  /100);
			$total_cost = $tax + $total_after_discount;
	
		   $html_center  = $html_center.'</table>';
		   $html_center  = $html_center.'
		   <table cellspacing="0" cellpadding="3" style="padding:10px; font-size:9px;">
						<tr style="font-size:10px;">
								
								<td width="76%"></td>
								<td width="11%" style="text-align:left; background-color:#1f618d;color:#fff;">  SUM  </td>
								<td width="12%" style="text-align:right; background-color:#1f618d;color:#fff;"><strong>'.number_format($total_bid_amount,2).'  </strong></td>		
						</tr>
						<tr style="font-size:10px;">
								
								<td width="76%"></td>
								<td width="11%" style="text-align:left; background-color:#1f618d;color:#fff;">  TAXES </td>
								<td width="12%" style="text-align:right; background-color:#1f618d;color:#fff;"> <strong> '.number_format($tax,2).' </strong></td>		
						</tr>
						<tr style="font-size:10px;">
								
								<td width="76%"></td>
								<td width="11%" style="text-align:left; background-color:#1f618d;color:#fff;">  DISCOUNT  </td>
								<td width="12%" style="text-align:right; background-color:#1f618d;color:#fff;"> <strong>'.number_format($discount,2).'  </strong></td>		
						</tr>
						<tr style="font-size:10px;">
								
								<td width="76%"></td>
								<td width="11%" style="text-align:left; background-color:#1f618d;color:#fff;">  <strong> TOTAL </strong></td>
								<td width="12%" style="text-align:right; background-color:#1f618d;color:#fff;"><strong>   '.number_format($total_cost,2).'</strong></td>		
						</tr>
						</table>';	
		   
		  return $html_center;    
	 }
 
 
 function rfq_footer()  
 {       
      $output .= '  <table cellspacing="0" cellpadding="1" style="font-size:8px; width :100%;">
						  <table >
					        <tr>
								<td  width="100%" style="border: 1px solid black; border-collapse: collapse; text-align:left;"> <strong> <span style="font-size:9px;"> 
								 <u>CONDITIONS OF CONTRACT : </u></span></strong><br/><br/>
								        <table>
										   <tr>	
										        <td width="24%" style="vertical-align: top;"> 1. &nbsp; <u><strong> General Conditions Of Contract : </strong></u></td>
										        <td width="75%" style="vertical-align: top;">
											        The General Conditions Of Contract applicable to the TRIUMPH POWER GENERATING COMPANY orders are available from the Procurement Department.The Supplier\'s acceptance of such General Conditions Of Contract shall be deemed to be signified either by the dispatch of the goods or failure to notify the Procurement Manager, in writting at the above address, to the contrary within Seven (7) days of receipt of this order.
											    </td>
												<td width="1%" style="vertical-align: top;"></td>
										   </tr>
										   
										   
										   <tr>	
										        <td width="24%" style="vertical-align: top;"> 2. &nbsp; <u><strong> Risk Of The Supplier : </strong></u></td>
										        <td width="75%" style="vertical-align: top;">
											        The risk remains with the supplier until delivery has been effected interms of clause of the General Conditions Of Contract mentioned above in writting to the Procurement Manager not later than seven(7) days prior to such agreed delivery time.
											    </td>
												<td width="1%" style="vertical-align: top;"></td>
										   </tr>
										   
										   
										   <tr>	
										        <td width="24%" style="vertical-align: top;"> 3. &nbsp; <u><strong> Delivery : </strong></u></td>
										        <td width="75%" style="vertical-align: top;">
											        If the delivery date cannot be adhered to, the penalty clause of the General Conditions Of Contract will be applied unless this has been communicated.All goods must be accompanied by a Delivery Note clearly indicating the Purchase Order No.
											    </td>
												<td width="1%" style="vertical-align: top;"></td>
										   </tr>
										   
										   
										   <tr>	
										        <td width="24%" style="vertical-align: top;"> 4. &nbsp; <u><strong> Invoice : </strong></u></td>
										        <td width="75%" style="vertical-align: top;">
											        All invoices should be sent to the Finance Department accompanied by a copy of Delivery Note and the Purchase Order.
											    </td>
												<td width="1%" style="vertical-align: top;"></td>
										   </tr>
										   
										   
										   <tr>	
										        <td width="24%" style="vertical-align: top;"> 5. &nbsp; <u><strong> Statement Of Accounts : </strong></u></td>
										        <td width="75%" style="vertical-align: top;">
											        Monthly statement of accounts, must be sent to our Head Office, 2 nd Floor, ORAKO LIMITED BUILDING, JKIA CARGO VILLAGE by the 4th day of the following month to avoid delays in settlement of account.Invoices shalle be paid 30 days after delivery.
											    </td>
												<td width="1%" style="vertical-align: top;"></td>
										   </tr>
										   
										   
										   <tr>	
										        <td width="24%" style="vertical-align: top;"> 6. &nbsp; <u><strong> Imports: </strong></u></td>
										        <td width="75%" style="vertical-align: top;">
											        The supplier must arrange and effect pre-shipment inspection of all goods before dispatch and forward the certificate to us before such goods arrive at our local airport.
											    </td>
												<td width="1%" style="vertical-align: top;"></td>
										   </tr>
										   
										   
										   <tr>	
										        <td width="24%" style="vertical-align: top;"> 7. &nbsp; <u><strong> Price Escalations: </strong></u></td>
										        <td width="75%" style="vertical-align: top;">
											        All prices for items quoted in this Purchase Order will remain unchanged and under no circumstances shall escalations be accepted.
											    </td>
												<td width="1%" style="vertical-align: top;"></td>
										   </tr>
										   
										   
										   <tr>	
										        <td width="24%" style="vertical-align: top;"> 8. &nbsp; <u><strong> Sales Tax: </strong></u></td>
										        <td width="75%" style="vertical-align: top;">
											        The value of this Purchase Order is inclusive of all Taxes payable.
											    </td>
												<td width="1%" style="vertical-align: top;"></td>
										   </tr>
										   
										   
										   <tr>	
										        <td width="99%" style="vertical-align: top;"> 9. &nbsp;
											        All Suppliers must comply with relevant legislations and and adhere to our environmental policy and procedures based on ISO 14001 - 2015
											    </td>
												<td width="1%" style="vertical-align: top;"></td>
										   </tr>
										   
										   
										   <tr>	
										        <td width="1%" style="vertical-align: top;"></td>
												<td width="97%" style="vertical-align: top;">
											      <strong>
												    Other conditions or specifications as per attached Purchase Order Annex where applicable.<br/>
												  </strong>
											    </td>
												<td width="1%" style="vertical-align: top;"></td>
										   </tr>
										   
										</table>		
								</td>
					        </tr>
						  </table>
						</table>
						<table cellspacing="0" cellpadding="1" style="font-size:10px; margin-left: auto; margin-right: auto; width :100%;">
						<tr>
						<td width="33%">
						<table >
					        <tr>
								<td  width="100%" style="border: 1px solid black; border-collapse: collapse; text-align:left; padding:10px;"> <strong> <span style="font-size:9px;"> 
								 Supplier Acceptance: </span></strong> <br/>
								 <span style="font-size:9px;"> 
								 On acceptance of the terms, return a duly signed <br/><strong> <small> </small></strong>copy of the Purchase Order.
								 <br/><br/><strong> <small> </small></strong>
								 Designation : .......................................................
								 <br/><strong> <small> </small></strong>
								 Signature : .............................. Date : .................
								 <br/>
								 </span> 
								</td>
					        </tr>
						</table>
						</td>
						 
						 <td width="33%">
						  <table >
					        <tr>
								<td  width="100%" style="border: 1px solid black; border-collapse: collapse; text-align:left;"> <strong> <span style="font-size:9px;"> 
								 e-mail Purchase Order Inquires to: </span></strong><br/>
								 <span style="font-size:9px;"> 
								 &nbsp; procurement@triumphpower.co.ke <br/><br/>
								 <strong> <small> </small></strong>
								 <strong> e-mail Invoice Inquires to: </strong><br/>
								 <strong> <small> </small></strong>
								 &nbsp; info@triumphpower.co.ke <br/>
								 <br/>
								 </span> 
								</td>
					        </tr>
						  </table>
						 </td>
						 
						 <td width="34%">
						  <table >
					        <tr>
								<td  width="100%" style="border: 1px solid black; border-collapse: collapse; text-align:left;"> <span style="font-size:9px;"> 
								 <strong>&nbsp; Authorised By: </strong></span>'.strtoupper($_SESSION['poapproverInfo']['POAPPROVERNAME']).'<br/><br/>
								 <span style="font-size:9px;">
								 <strong> <small> </small></strong>
								 <strong> Designation : </strong> '.strtoupper($_SESSION['poapproverInfo']['USERROLE']).'<br/><br/>
								 <strong> <small> </small></strong>
								 <strong> &nbsp; Signature : </strong> ..................................................... <br/>
								 <br/>
								 </span> 
								</td>
					        </tr>
							
						  </table>
						 </td>
						</tr>
						
						<tr>
						   <td  width="100%" style=" text-align:left;">
						    Send Invoice in Duplicate To : <br />
							<span style="font-size:8px;">
							2 nd Floor, ORAKO LIMITED BUILDING, JKIA CARGO VILLAGE. P.O.BOX 78001-00507, NAIROBI, KENYA.TEL : +254 20 6554791 / 6554796 / 6554797
							</span>
						   </td>
						</tr>
						
						
					</table>';  
    return $output;  
 }

 $htmlfooter=rfq_footer();
 
 $requested_items1=requested_items();
 $requested_items2=lineitems();
 //$requested_items2a=lineitems_extratr();
 $requested_items3 .= '</table>';


// Print text using writeHTMLCell()
$pdf->Ln(10);
$pdf->writeHTMLCell(0, 1, 12, '', $html, 0, 1, 0, true, '', true);
//writeHTMLCell(width, height, x, y, html, border, ln_break_after, fill, reset_last_cell_height, align, autopadding);
//$pdf->Ln(2);
//$pdf->writeHTMLCell(0, 0, '', '', $deliverydetails, 0, 1, 0, true, '', true);
//$pdf->writeHTML($deliverydetails . $deliverydetails1, true, false, false, false, '');
$pdf->SetFont('helvetica', '', 9, '', true);
$pdf->Ln(1);
$pdf->writeHTML($requested_items1 . $requested_items2.$requested_items3, true, false, false, false, '');
$pdf->Ln(0);
$pdf->writeHTMLCell(0, 0, 12, 170, $htmlfooter, 0, 0, 0, true, '', false);
//$pdf->writeHTMLCell($w=0, $h=0, $x='', $y='', $html, $border=0, $ln=1, $fill=0, $reseth=true, $align='', $autopadding=true);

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
// ********************************************************
// PO APPORVAL STATUS WATER MARK
// ********************************************************
if($_GET['postatus']=='NEW')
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
if($_GET['postatus']=='AUTHORISED')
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
		$pdf->Text($myX, $myY,"AUTHORISED");
		$pdf->StopTransform();
		$pdf->SetAlpha(1);
	}
if($_GET['postatus']=='REJECTED')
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
		$pdf->Text($myX, $myY,"REJECTED");
		$pdf->StopTransform();
		$pdf->SetAlpha(1);
	}
if($_GET['postatus']=='FULLY_RECEIVED')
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
		$pdf->Text($myX, $myY,"FULLY RECEIVED");
		$pdf->StopTransform();
		$pdf->SetAlpha(1);
	}
if($_GET['postatus']=='PARTIALLY_RECEIVED')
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
		$pdf->Text($myX, $myY,"PARTIALLY RECEIVED");
		$pdf->StopTransform();
		$pdf->SetAlpha(1);
	}
// **********************************************************
// END WATER MARK
// **********************************************************

$pdf->Output('TPGCL_PO_'.$_GET['pono'], 'I');
//$pdf->Output('Purchase_Order_'.$_GET['pono'], 'D');// ToDownload
//$pdf->Output('TPGCL_RFQ_No'.$_GET['PRno'], 'D');// ToDownload
// $pdf->Output($sPath . $sFilename . '.pdf', 'F');

//============================================================+
// END OF FILE
//============================================================+
