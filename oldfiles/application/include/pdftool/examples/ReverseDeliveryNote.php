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
include_once($path_to_root . "/inventory/includes/inventory_db.inc");
//ob_start();
include_once('config_db.php');
include_once('tcpdf_include.php');

$_SESSION['RequesitionInfo']=requisition_info($_GET['PRno']);
$_SESSION['rowInfo'] = db_fetch($_SESSION['RequesitionInfo']);
//$_SESSION['result'] = get_all_requisition_info($_GET['PRno']);
$_SESSION['result'] = srq_lines($_GET['SRno']);
$_SESSION['totalitems'] = totalitems($_GET['PRno']);
$_SESSION['proc_ref'] = proc_ref($_GET['PRno']);

$_SESSION['grninfo']=get_grn($_GET['grn_num']);
$_SESSION['rowgrninfo'] = db_fetch($_SESSION['grninfo']);

$_SESSION['srqinfo']=get_srq($_GET['SRno']);
$_SESSION['rowgininfo'] = db_fetch($_SESSION['srqinfo']);


//create new PDF document
$pdf = new TCPDF('', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('TPGCL PROCUREMENT');
$pdf->SetTitle('REVERSE DELIVERY NOTE No. '.substr_replace($_GET['grn_num'],"GIN",0,3));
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
     
	  if($_SESSION['rowInfo']['delloc']=='KIT'){
		  $delloc='ATHI RIVER / KITENGELA PLANT';
	  }else{
		 $delloc='MAIN OFFICE'; 
	  }
	  
	  if($_SESSION['rowgrninfo']['dnote_no']!==''){
		  $supplier_ref=$_SESSION['rowgrninfo']['dnote_no'];
	  }
	  
	  if($_SESSION['rowgrninfo']['dnote_no']==''){
		  $supplier_ref=$_SESSION['rowgrninfo']['waybill_no'];
	  }
	  
	  if($_SESSION['rowgrninfo']['waybill_no']==''){
		  $supplier_ref=$_SESSION['rowgrninfo']['dnote_no'];
	  }
	  
	  
	  $output .= '
						
						<table cellspacing="0" cellpadding="1" width="100%">
							<tr>
								<td> <br/> </td>
							</tr>
						</table>
						
						<table cellspacing="0" cellpadding="1" width="100%">
							<tr>
								<td width="100%"><span style="text-align: center; font-size:14px;"> <strong> RETURN DELIVERY NOTE </strong></span></td>
							</tr>
							<tr>
								<td width="100%"><br/></td>
							</tr>
						</table>
						
						<table cellspacing="0" cellpadding="1" style="border: 1px solid black;font-size:9px;"> 
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="20%" style="background-color:#1f618d;color:#fff;"><strong> Document No  </strong></td>
								<td width="80%">'.'    '.$_GET['SRno'].'</td> 
								
							</tr> 
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="20%" style="background-color:#1f618d;color:#fff;"><strong> Document Date </strong></td>
								<td width="80%" >'.'    '.$_GET['Srq_date'].'</td>
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="20%" style="background-color:#1f618d;color:#fff;"><strong> GRN No  </strong></td>
								<td width="80%">'.'    '.strtoupper($_GET["grn_num"]).'</td> 
								
							</tr> 
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="20%" style="background-color:#1f618d;color:#fff;"><strong> Our Ref / Order No </strong></td>
								<td width="80%">'.'    '.strtoupper($_GET["pono"]).'</td>  
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="20%" style="background-color:#1f618d;color:#fff;"><strong> Supplier Account No</strong></td>
								<td width="80%">'.'    '.strtoupper(supplier_info($_GET["suppid"])).'</td>  
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="20%" style="background-color:#1f618d;color:#fff;"><strong> Supplier Ref /DN/WB No </strong></td>
								<td width="80%">'.'    '.strtoupper($supplier_ref).'</td>  
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="20%" style="background-color:#1f618d;color:#fff;"><strong> Delivery Vehicle No </strong></td>
								<td width="80%">'.'    '._________________________________________.' Driver Name : ______________________________________________</td>  
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="20%" style="background-color:#1f618d;color:#fff;"><strong> Point Of Reception  </strong></td>
								<td width="80%">'.'    '.strtoupper($delloc).'</td>  
								
							</tr> ';  
    return $output;  
 }

 $html=rfq_header();
 $html .= '</table>';
 
 function document_details()  
 {       
      $output .= '
						<table cellspacing="0" cellpadding="1" style="font-size:8px;  border-collapse: collapse;">
                            <tr>  							
								<td width="30%">'.'ODN : '.$_GET['PRno'].'</td> 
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
								<td width="30%">'.'Deliver On / Before : '.$_SESSION['rowInfo']['deldate'].'</td>  
								<td width="15%">'.$delloc.'</td>   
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
									<td width="85%"><strong> ITEMS RETURNED </strong></td>
									<td width="15%"><strong> LINE ITEMS : '.totalsritems($_GET['SRno']).'</strong></td>
								</tr>
								
							<tr style="font-size:9px; background-color:#1f618d;color:#fff; border: 1px solid black; border-collapse: collapse;">
								<td width="3%"><strong> No </strong></td>
								<td width="35%"><strong> Description</strong></td>
								<td width="13%"><strong> Part No.</strong></td>
								<td width="6%"><strong> UoM </strong></td>
								<td width="7%"><strong> Returned Qty  </strong></td>
								<td width="36%"><strong> Comments / Remarks  </strong></td>
							</tr>';  
		return $output;  
	 } 
 
 function lineitems()  
	 {       
		  $itemNo=1;
		  $html_center="";
		  while($_SESSION['srq_lineitem'] =  mysqli_fetch_array($_SESSION['result']))
		  {
				
				if(grn_article_type($_GET['grn_num'],$_SESSION['srq_lineitem']['item_code'])=='NON_STOCK_ITEM')
				{
					$article_type=2;
				}else{
					$article_type=1;
				}
				
				$itemcode=$_SESSION['srq_lineitem']['item_code'];
				$partnum=itempartnum($_SESSION['srq_lineitem']['item_code'],$article_type);
				$desc=itemdesc($_SESSION['srq_lineitem']['item_code'],$article_type);
				$expectedqty=$_SESSION['srq_lineitem']['exp_qty'];
				$dispatchedqty=$_SESSION['srq_lineitem']['qty_dispatched'];
				$shortqty=$_SESSION['srq_lineitem']['short_qty'];
				$excessqty=$_SESSION['srq_lineitem']['exc_qty'];
				$rejectedqty=$_SESSION['srq_lineitem']['rej_qty'];
				$acceptedqty=$_SESSION['srq_lineitem']['acc_qty']; 
				$dispatchcomments=$_SESSION['srq_lineitem']['dispatchcomments'];
				$uom=itemuom($_SESSION['srq_lineitem']['item_code'],$article_type);
				
				
				$html_center  = $html_center.'
						<tr style="padding:10px; font-size:10px; border-bottom: 1px solid #222">
								<td width="3%" style="border: 1px solid grey;">'.'    '.$itemNo.'</td>
								<td width="35%" style="border: 1px solid grey;">'.$desc.'</td>
								<td width="13%" style="border: 1px solid grey;">'.$partnum.'</td>
								<td width="6%" style="border: 1px solid grey;">'.$uom.'</td>
								<td width="7%" style="border: 1px solid grey;">'.$dispatchedqty.'</td>
								<td width="36%" style="border: 1px solid grey;">'.$dispatchcomments.'</td>
						</tr>';	
              $itemNo++;   					
		   } 
		  return $html_center;    
	 }
 
 function lineitems_extratr()  
	 {       
		  $extra_tr=12-totalitems($_GET['PRno']);
		  $html_center_extra="";
		  
		  for ($extra_trln = 0; $extra_trln <= $extra_tr; $extra_trln++)
		  {
				
				$html_center_extra  = $html_center_extra.'
						<tr style="padding:10px; font-size:10px;">
								
								<td width="3%" style="border: 1px solid grey;"> </td> 
								<td width="35%" style="border: 1px solid grey;"> </td>
								<td width="13%" style="border: 1px solid grey;"> </td>
								<td width="6%" style="border: 1px solid grey;"> </td>
								<td width="7%" style="border: 1px solid grey;"> </td>
								<td width="36%" style="border: 1px solid grey;"> &nbsp;<br/></td>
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
								 REMARKS : </span></strong>
								 <br/><br/>&nbsp;&nbsp;&nbsp;
								  '.$_SESSION['rowgininfo']['details'].'
								 
								 <br/><br/><br/><br/><br/>
								 
								
								
								</td>
					        </tr>
						  </table>
						 </td>
						</tr>
						<tr>
						 
						 <td width="33%">
						  <table >
					        <tr>
								<td  width="100%" style="border: 1px solid black; border-collapse: collapse; text-align:left;"> <span style="font-size:9px;"> 
								 <strong>&nbsp; Requested By: </strong></span> '.$_SESSION['rowgininfo']['requestedby'].'<br/><br/>
								 <span style="font-size:9px;">
								 <strong> <small> </small></strong>
								 <strong> Designation : </strong> TPG - Stores Keeper <br/><br/>
								 <strong> <small> </small></strong>
								 <strong> &nbsp; Signature : </strong> ..................................................... <br/>
								 <br/>
								 <strong> <small> </small></strong>
								 <strong> &nbsp; Date : </strong> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ..................................................... <br/>
								 <br/>
								 </span> 
								</td>
					        </tr>
						  </table>
						 </td>
						 
						 <td width="33%">
						  <table >
					        <tr>
								<td  width="100%" style="border: 1px solid black; border-collapse: collapse; text-align:left;"> <span style="font-size:9px;"> 
								 <strong>&nbsp; Authorised By: </strong></span> '.get_srqapprover($_SESSION['rowgininfo']['approver']).' <br/><br/>
								 <span style="font-size:9px;">
								 <strong> <small> </small></strong>
								 <strong> Designation : </strong> TPG - Plant Manager <br/><br/>
								 <strong> <small> </small></strong>
								 <strong> &nbsp; Signature : </strong> ..................................................... <br/>
								 <br/>
								 <strong> <small> </small></strong>
								 <strong> &nbsp; Date : </strong> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ..................................................... <br/>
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
								 <strong>&nbsp; For Supplier: </strong></span><br/><br/>
								 <span style="font-size:9px;">
								 <strong> <small> </small></strong>
								 <strong> Designation : </strong> ................................................. <br/><br/>
								 <strong> <small> </small></strong>
								 <strong> &nbsp; Signature : </strong> ..................................................... <br/>
								 <br/>
								 <strong> <small> </small></strong>
								 <strong> &nbsp; Date : </strong> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ..................................................... <br/>
								 <br/>
								 </span> 
								</td>
					        </tr>
						  </table>
						 </td>
						</tr>
					</table>';  
    return $output;  
 }

 $deliverydetails=delivery_details();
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
$pdf->Ln(1);
//$pdf->writeHTMLCell(0, 0, '', '', $deliverydetails, 0, 1, 0, true, '', true);
//$pdf->writeHTML($deliverydetails . $deliverydetails1, true, false, false, false, '');
$pdf->SetFont('helvetica', '', 7, '', true);
$pdf->Ln(1);
$pdf->writeHTML($requested_items1 . $requested_items2.$requested_items2a.$requested_items3, true, false, false, false, '');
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
// ******************************************************
// WATER MARK :: FOR THE PR STATUS
// ******************************************************
if($_GET['prstatus']=='4')
	{
		$prstatus="REJECTED";
	}
if($_GET['prstatus']=='0' || $_GET['prstatus']=='1' || $_GET['prstatus']=='12')
	{
		$prstatus="NEW";
	}
if($_GET['prstatus']=='2' || $_GET['prstatus']=='3' || $_GET['prstatus']=='5')
	{
		$prstatus="AUTHORISED";
	}
if($_GET['prstatus']=='6' || $_GET['prstatus']=='7' || $_GET['prstatus']=='8' || $_GET['prstatus']=='9' || $_GET['prstatus']=='10' || $_GET['prstatus']=='11' || $_GET['prstatus']=='13' || $_GET['prstatus']=='14' || $_GET['prstatus']=='15')
	{
		$prstatus="AUTHORISED";
	}
		$pdf->setPage(1);
		$myPageWidth = $pdf->getPageWidth();
		$myPageHeight = $pdf->getPageHeight();
		$myX = ( $myPageWidth / 2 ) - 50;
		$myY = ( $myPageHeight / 2 ) + 40;
		$pdf->SetAlpha(0.09);
		$pdf->StartTransform();
		$pdf->Rotate(45, $myX, $myY);
		$pdf->SetFont("courier", "B", 80);
		$pdf->Text($myX, $myY,$prstatus);
		$pdf->StopTransform();
		$pdf->SetAlpha(1);

// ******************************************************
// END WATER MARK :: FOR THE PR STATUS
// ******************************************************
$pdf->Output('[RETURN_NOTE]'.substr_replace($_GET['grn_num'],"",0,3), 'I');
//$pdf->Output('TPGCL_RFQ_No'.$_GET['PRno'], 'D');// ToDownload

//============================================================+
// END OF FILE
//============================================================+
