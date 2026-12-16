<?php
//=============================================================+
// PAUL KYULE MUTUA | Mottus Technology                        +
//=============================================================+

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
$_SESSION['result'] = pr_items_submit($_GET['PRno']);
$_SESSION['totalitems'] = totalitems($_GET['PRno']);
$_SESSION['proc_ref'] = proc_ref($_GET['PRno']);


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
      
	      
      if($_SESSION['rowInfo']['delloc']=='KIT'){
		  $delloc='ATHI RIVER / KITENGELA PLANT';
	  }else{
		 $delloc='MAIN OFFICE'; 
	  }
	  
	  $output .= '
						
						
						<table cellspacing="0" cellpadding="1" width="100%">
							<tr>
								<td width="100%"><span style="text-align: center; font-size:14px;"> <strong> PURCHASE REQUISITION </strong></span></td>
							</tr>
							<tr>
								<td width="100%"><br/></td>
							</tr>
						</table>
						
						<table cellspacing="0" cellpadding="1" style="border: 1px solid black;font-size:10px;" width="100%"> 
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="15%" style="background-color:#1f618d;color:#fff;"><strong> No. </strong></td> 
								<td width="85%"><strong>'.' '.substr_replace($_GET["PRno"],"PR",0,3).'</strong></td> 
								
							</tr> 
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="15%" style="background-color:#1f618d;color:#fff;"><strong> Title </strong></td>
								<td width="85%">'.' '.$_SESSION['rowInfo']['pr_title'].'</td>  
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="15%" style="background-color:#1f618d;color:#fff;"><strong> Document Date </strong></td>
								<td width="85%" >'.' '.$_SESSION['rowInfo']['application_date'].'</td>
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								
								<td width="15%" style="background-color:#1f618d;color:#fff;"><strong> Deliver Date  </strong></td>
								<td width="85%">'.' '.$_SESSION['rowInfo']['deldate'].'</td>
								
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								<td width="15%" style="background-color:#1f618d;color:#fff;"><strong> Delivery Point </strong></td>
								<td width="85%">'.' '.$delloc.'</td>
							</tr>
							
							<tr style="border: 1px solid black; border-collapse: collapse;">
								
								<td width="15%" style="background-color:#1f618d;color:#fff;"><strong> Point Of Use </strong></td>
								<td width="85%">'.' '.strtoupper($_SESSION['rowInfo']['point_of_use']).'</td>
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
								<td width="30%">'.'ODN : '.substr_replace($_GET["PRno"],"PR",0,3).'</td> 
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
									<td width="85%"><strong> ITEMS REQUESTED </strong></td>
									<td width="15%"><strong> LINE ITEMS : '.totalitems($_GET['PRno']).'</strong></td>
								</tr>
								
							<tr style="font-size:10px; background-color:#1f618d;color:#fff; border: 1px solid black; border-collapse: collapse;">
								<td width="4%"><strong> S.N </strong></td>
								<td width="12%"><strong> Item Code </strong></td>
								<td width="12%"><strong> Part No.</strong></td>
								<td width="46%"><strong> Description</strong></td>
								<td width="6%"><strong> UoM </strong></td>
								<td width="5%"><strong> PR Qty </strong></td>
								<td width="7%"><strong> Avail. Stock</strong></td>
								<td width="8%"><strong> Re-Order Level</strong></td>
							</tr>';  
		return $output;  
	 } 
 
 function lineitems()  
	 {       
		  $itemNo=1;
		  $html_center="";
		  while($_SESSION['pr_lineitem'] =  mysqli_fetch_array($_SESSION['result']))
		  {
				/*$itemcode=$_SESSION['pr_lineitem']['item_code'];
				$partnum=$_SESSION['pr_lineitem']['partnum'];
				$desc=$_SESSION['pr_lineitem']['description'];
				$qty=$_SESSION['pr_lineitem']['quantity'];
				$uom=$_SESSION['pr_lineitem']['units'];
				$loc_code='KIT'; 
				$qoh = get_qoh_on_date($_SESSION['pr_lineitem']['item_code'], $loc_code);
				$reorder_level=reorder_level_qnty($_SESSION['pr_lineitem']['item_code']);
				*/
				
				$itemcode=$_SESSION['pr_lineitem']['IC'];
				$partnum=itempartnum($_SESSION['pr_lineitem']['IC'],$_SESSION['pr_lineitem']['IT']);
				$desc=itemdesc($_SESSION['pr_lineitem']['IC'],$_SESSION['pr_lineitem']['IT'],$_GET['PRno']);
				$qty=$_SESSION['pr_lineitem']['QTY'];
				$uom=itemuom($_SESSION['pr_lineitem']['IC'],$_SESSION['pr_lineitem']['IT']);
				$loc_code='KIT'; /* KITENGELA PLANT*/
				
				if($_SESSION['pr_lineitem']['IT']==1){
					$reorder_level=reorder_level_qnty($_SESSION['pr_lineitem']['IC']);
				}else{
					$reorder_level=0;
				}
				
				if($_SESSION['pr_lineitem']['IT']==1){
					$qoh = get_qoh_on_date($_SESSION['pr_lineitem']['IC'], $loc_code);
				}else{
					$qoh = 0;
				}
				
				$html_center  = $html_center.'
						<tr style="padding:10px; font-size:10px; border-bottom: 1px solid #222">
								<td width="4%" style="border: 1px solid grey;">'.'    '.$itemNo.'</td>
								<td width="12%" style="border: 1px solid grey;">'.$itemcode.'</td>
								<td width="12%" style="border: 1px solid grey;">'.$partnum.'</td>
								<td width="46%" style="border: 1px solid grey;">'.$desc.'</td>
								<td width="6%" style="border: 1px solid grey;">'.$uom.'</td>
								<td width="5%" style="border: 1px solid grey;">'.$qty.'</td>
								<td width="7%" style="border: 1px solid grey;">'.$qoh.'</td>
								<td width="8%" style="border: 1px solid grey;">'.$reorder_level.'</td>
						</tr>';	
              $itemNo++;   					
		   } 
		  return $html_center;    
	 }
 
 function lineitems_extratr()  
	 {       
		  $extra_tr=10-totalitems($_GET['PRno']);
		  $html_center_extra="";
		  
		  for ($extra_trln = 0; $extra_trln <= $extra_tr; $extra_trln++)
		  //while($_SESSION['pr_lineitem'] =  mysqli_fetch_array($_SESSION['result']))
		    {
				
				$html_center_extra  = $html_center_extra.'
						<tr style="padding:10px; font-size:10px;">
								
								<td width="4%" style="border: 1px solid grey;"> </td> 
								<td width="12%" style="border: 1px solid grey;"> </td>
								<td width="12%" style="border: 1px solid grey;"> </td>
								<td width="46%" style="border: 1px solid grey;"> </td>
								<td width="6%" style="border: 1px solid grey;"> </td>
								<td width="5%" style="border: 1px solid grey;"> </td>
								<td width="7%" style="border: 1px solid grey;"> </td>
								<td width="8%" style="border: 1px solid grey;"> &nbsp;<br/></td>
						</tr>';						
		   } 
		   
		        return $html_center_extra;    
	 }
	 
 /*function Approvals()  
 {       
      $output .= '
						<table cellspacing="0" cellpadding="1" style="border: 1px solid black;font-size:10px;" width="100%"> 
							
							<tr style="background-color:#1f618d;color:#fff; border: 1px solid black; border-collapse: collapse;">
								<td width="100%"><strong> Justification For Purchase</strong></td>
							</tr>
							<tr>  
								<td width="100%">'.' '.$_SESSION['rowInfo']['b_justification'].'</td> 
							</tr>   
						</table>
						
						<table cellspacing="0" cellpadding="1" style="font-size:10px; border: 1px solid black; border-collapse: collapse;">
							<tr style="background-color:#1f618d;color:#fff; border: 1px solid black; border-collapse: collapse;">
								<td width="30%"><strong> Approver / Line Manager  </strong></td>
								<td width="15%"><strong> Date Of Approval </strong></td>
								<td width="55%"><strong> Comments </strong></td>
							</tr>
							<tr>  
								<td width="30%">'.get_approver($_GET["PRno"]).'</td>  
								<td width="15%">'.$_SESSION['rowInfo']['approvaldate'].'</td>   
								<td width="55%">'.$_SESSION['rowInfo']['aprrovernotes'].'</td>
							</tr>
							
							
							<tr style="background-color:#1f618d;color:#fff; border: 1px solid black; border-collapse: collapse;">
								<td width="30%"><strong> Approver / Procurement Manager  </strong></td>
								<td width="15%"><strong> Date Of Approval </strong></td>
								<td width="55%"><strong> Comments </strong></td>
							</tr>
							<tr>  
								<td width="30%">'.get_approver2($_GET["PRno"]).'</td>  
								<td width="15%">'.$_SESSION['rowInfo']['approvaldate_2'].'</td>   
								<td width="55%">'.$_SESSION['rowInfo']['approvernotes_2'].'</td>
							</tr>';  
    return $output;  
 } */
 
 function Approvals()  
 {   
      $output .= '  <table cellspacing="0" cellpadding="1" style="font-size:10px;">
					    <tr>
						 <td width="100%">
						  <table >
					        <tr>
								<td  width="100%" style="border: 1px solid black; border-collapse: collapse; text-align:left;"> <strong> <span style="font-size:9px;"> 
								 JUSTIFICATION FOR PURCHASE : </span></strong>
								 <br/><br/>&nbsp;&nbsp;&nbsp;
								 '.$_SESSION['rowInfo']['b_justification'].'
								 
								 <br/><br/><br/><br/>
								 
								
								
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
								 <strong>&nbsp; Requested By &nbsp;: </strong></span> '.$_SESSION['rowInfo']['requestedby'].' <br/>
								 <span style="font-size:9px;">
								 <strong>&nbsp;&nbsp; Department &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: &nbsp;</strong> '.$_SESSION['rowInfo']['deptname'].' <br/>
								 <strong>&nbsp;&nbsp;&nbsp;&nbsp; Requested On &nbsp;: </strong> '.$_SESSION['rowInfo']['application_date'].' <br/><br/><br/>
								 <br/><br/><br/>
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
								 <strong>&nbsp; Reviewed By : </strong></span> '.get_approver($_GET["PRno"]).' <br/>
								 <span style="font-size:9px;">
								 <strong>&nbsp;&nbsp; Designation &nbsp;&nbsp;: &nbsp;</strong> Dept Head / Line Manager <br/>
								 <strong>&nbsp;&nbsp;&nbsp;&nbsp; Reviewed On : </strong> '.$_SESSION['rowInfo']['approvaldate'].' <br/>
								 <strong>&nbsp;&nbsp;&nbsp; <u> Comments &nbsp;&nbsp;&nbsp;&nbsp;: </u></strong> <br/><br/>&nbsp;&nbsp;&nbsp;&nbsp;  
								 '.$_SESSION['rowInfo']['aprrovernotes'].'
								 <br/><br/><br/>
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
								 <strong>&nbsp; Approved By : </strong></span> '.get_approver2($_GET["PRno"]).' <br/>
								 <span style="font-size:9px;">
								 <strong>&nbsp;&nbsp; Designation &nbsp;&nbsp;: &nbsp;</strong> TPG - Plant Manager <br/>
								 <strong>&nbsp;&nbsp;&nbsp;&nbsp; Approved On : </strong> '.$_SESSION['rowInfo']['approvaldate_2'].' <br/>
								 <strong>&nbsp;&nbsp;&nbsp; <u> Comments &nbsp;&nbsp;&nbsp;&nbsp;: </u></strong> <br/><br/>&nbsp;&nbsp;&nbsp;&nbsp;  
								 '.$_SESSION['rowInfo']['approvernotes_2'].'
								 <br/><br/><br/>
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
if($_GET['prstatus']=='16')
	{
		$prstatus="CLOSED";
	}
		$pdf->setPage( 1 );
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
$pdf->Output('TPGCL_PR_No_'.$_GET['PRno'], 'I');
//$pdf->Output('TPGCL_RFQ_No'.$_GET['PRno'], 'D');// ToDownload

//============================================================+
// END OF FILE
//============================================================+
