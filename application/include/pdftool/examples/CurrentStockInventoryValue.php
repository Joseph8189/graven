<?php
//=============================================================+
// PAUL KYULE MUTUA                                            +
//=============================================================+

//$page_security = 'SA_WH_RCV_RLS';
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
include_once('tcpdf_include.php');

$_SESSION['result'] = get_inventoryPdf();
$_SESSION['stockvaluesummary'] = stocktotalssummary();

// create new PDF document
$pdf = new TCPDF('', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('ORAKO LIMITED - CURRENT STOCK INVENTORY');
$pdf->SetTitle('CURRENT STOCK INVENTORY VALUE REPORT| GENERATED ON . '.date('Y/m/d'));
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
//$pdf->AddPage();
$pdf->AddPage("L");
$pdf->setFontSubsetting(true);
$pdf->SetFont('helvetica', '', 9, '', true);

 function rfq_header()  
 {       

	  $output .= '
						<table cellspacing="0" cellpadding="1" width="100%">
							<tr>
								<td width="100%"><span style="text-align: center; font-size:14px;"> <strong> Stock Value Report </strong>
								<br/><small>As At '.date('Y-m-d').'</small></span></td>
							</tr>
							<tr>
								<td width="100%"><br/></td>
							</tr>
						</table>';  
    return $output;  
 }

 $html=rfq_header();
 $html .= '</table>';
 
 function document_details()  
 {       
      $output .= '
						<table cellspacing="0" cellpadding="1" style="font-size:8px;  border-collapse: collapse;">
                            <tr>  							
								<td width="30%">'.'Report Generated On : '.date('Y-m-d').'</td> 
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
									<td width="18%"><strong>  CUSTOMER ACC           </strong></td>
									<td width="26%"><strong>  PRODUCT                </strong></td>
									<td width="9%"><strong>   QUANTITY               </strong></td>
									<td width="8%"><strong>   WEIGHT                 </strong></td>
									<td width="8%"><strong>   VOLUME                 </strong></td>
									<td width="7%"><strong>   PERIOD                 </strong></td>
									<td width="12%"><strong>  VALUE BY VOLUME        </strong></td>
									<td width="12%"><strong>  VALUE BY WEIGHT        </strong></td>
								</tr>'; 
		  return $output;  
	 } 
 
 function lineitems()  
	 {       
		  $itemNo=1;
		  $html_center="";
		  while($_SESSION['lineitem'] =  mysqli_fetch_array($_SESSION['result']))
		  {
				$AvailStock = TotalStockBal($_SESSION['lineitem']['id']);
				//$AvailStock = SumAsoPutAwayStock($_SESSION['lineitem']['order_num']) - SumAsoDispatchedStock($_SESSION['lineitem']['order_num']);
				$WgtBal  = wgtRCV($_SESSION['lineitem']['id'],$_SESSION['lineitem']['order_num']) - wgtDSP($_SESSION['lineitem']['id'],$_SESSION['lineitem']['order_num']).' KGs';
				$VolBal  = volRCV($_SESSION['lineitem']['id'],$_SESSION['lineitem']['order_num']) - volDSP($_SESSION['lineitem']['id'],$_SESSION['lineitem']['order_num']).' CBMs';
				
				/*DAYS IN STORAGE*/
				$whr_date = $_SESSION['lineitem']['whrec_date'];
				$now = date('Y-m-d H:i:s');

				//Convert them to timestamps.
				$whr_dateTimestamp = strtotime($whr_date);
				$nowTimestamp = strtotime($now);

					//Calculate the difference.
				$days_in_storage = $nowTimestamp - $whr_dateTimestamp;
				$StoragePeriod  =  ceil($days_in_storage/86400).' Days';
				/*END OF DAYS IN STORAGE*/
				
				$order_num  = $_SESSION['lineitem']['order_num'];
				$debtor_acc  = debtor_accname($_SESSION['lineitem']['cust_id']);
				$prod  = $_SESSION['lineitem']['prod'];
				$prod_cat  = $_SESSION['lineitem']['prod_cat'];
				$Qty   =  $AvailStock.' '.$_SESSION['lineitem']['UoM'].'S';
				
				$StockValueByVol = number_format(unitCost(cust_ratecard($_SESSION['lineitem']['cust_id']),'ORK-0031')*$StoragePeriod*$VolBal,2);
				$StockValueByWgt = number_format(unitCost(cust_ratecard($_SESSION['lineitem']['cust_id']),'ORK-0035')*$StoragePeriod*$WgtBal,2);
					
				$html_center  = $html_center.'
						<tr style="padding:10px; font-size:10px; border-bottom: 1px solid #222">
								<td width="18%" style="border: 1px solid grey;">'.'    '.$debtor_acc.'</td>
								<td width="26%" style="border: 1px solid grey;">'.'    '.$prod.'</td>
								<td width="9%" style="border: 1px solid grey;">'.'    '.$Qty.'</td>
								<td width="8%" style="border: 1px solid grey;">'.'    '.$WgtBal.'</td>
								<td width="8%" style="border: 1px solid grey;">'.'    '.$VolBal.'</td>
								<td width="7%" style="border: 1px solid grey;">'.'    '.$StoragePeriod.'</td>
								<td width="12%" style="border: 1px solid grey; text-align:right;"><strong>'.'    '.$StockValueByVol.'  KES</strong></td>
								<td width="12%" style="border: 1px solid grey; text-align:right;"><strong>'.'    '.$StockValueByWgt.'  KES</strong></td>
						</tr>';	
                $itemNo++;   					
		   } 
		  return $html_center;    
	 }
 
 function totals()  
	 {       
		   // Total Stock Value 
		   $TotalValueByWgt = 0;
		   $TotalValueByVolm = 0;
           while($_SESSION['totalslineitem'] =  mysqli_fetch_array($_SESSION['stockvaluesummary']))
			   {
						$putaway_date = $_SESSION['totalslineitem']['whrec_date'];
						$thistime = date('Y-m-d H:i:s');

						//Convert dates to timestamps.
						$putaway_dateTimestamp = strtotime($putaway_date);
						$thistimeTimestamp = strtotime($thistime);

						//Calculate the difference.
						$storageperiod = $thistimeTimestamp - $putaway_dateTimestamp;
						$SumOfDays = ceil($storageperiod/86400);
					
						$volStockBal = volRCV($_SESSION['totalslineitem']['id'],$_SESSION['totalslineitem']['order_num']) - volDSP($_SESSION['totalslineitem']['id'],$_SESSION['totalslineitem']['order_num']);
						$kgStockBal = wgtRCV($_SESSION['totalslineitem']['id'],$_SESSION['totalslineitem']['order_num']) - wgtDSP($_SESSION['totalslineitem']['id'],$_SESSION['totalslineitem']['order_num']);
						
						$TotalValueByVolume = unitCost(cust_ratecard($_SESSION['totalslineitem']['cust_id']),'ORK-0031')*$SumOfDays*$volStockBal;
						$TotalValueByVolm += $TotalValueByVolume;
						
						$TotalValueByWeight = unitCost(cust_ratecard($_SESSION['totalslineitem']['cust_id']),'ORK-0035')*$SumOfDays*$kgStockBal;
					    $TotalValueByWgt += $TotalValueByWeight;      
		        } 

		$totalsarea .= '
		        <table cellspacing="0" cellpadding="3" style="padding:10px; font-size:9px;">
						<tr style="font-size:10px;">
								
								<td width="69%" style="background-color: #fff; text-align:left; color:#42464a; font-weight:bold; font-size:13px;"></td>
								<td width="7%" style="text-align:left; background-color:#1b6803;color:#fff;"><strong> TOTALS : </strong></td>
								<td width="12%" style="text-align:right; background-color:#1b6803;color:#fff;"><strong>'.number_format($TotalValueByVolm,2).'  KES</strong></td>	
								<td width="12%" style="text-align:right; background-color:#1b6803;color:#fff;"><strong>'.number_format($TotalValueByWgt,2).'  KES</strong></td>		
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
 $requested_items2=lineitems();
 $requested_items2a=totals();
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
$pdf->writeHTML($requested_items1 . $requested_items2.$requested_items2a.$requested_items3, true, false, false, false, '');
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
$pdf->Output('Inventory_Stock_Value_As_At_'.date('Y/m/d'), 'D');
//$pdf->Output('TPGCL_RFQ_No'.$_GET['PRno'], 'D');
//============================================================+
// END OF FILE
//============================================================+
