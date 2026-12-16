<style type="text/css">
    .form-group {
        border: none;
    }

    #searchField {
        padding-top: 30px;
    }

    .hide {
        display: none;
    }
</style>
<?php
// Loan Details
        $LnId = $_GET['loanId'];
		$LnInfo = mysqli_query($link, "SELECT * FROM loan_info WHERE id= '$LnId'");
		$LnQuery = mysqli_fetch_array($LnInfo);
		$LnRef = $LnQuery['baccount'];
		$borrower = $LnQuery['borrower'];
		$amount_todis = $LnQuery['amount_todisburse'];
		
// Borrower Details
        $CustId = $borrower;
		$CustInfo = mysqli_query($link, "SELECT * FROM borrowers WHERE id= '$CustId'");
		$CustQuery = mysqli_fetch_array($CustInfo);
		$CustName = $CustQuery['fname'].'&nbsp;'.$CustQuery['middlename'].'&nbsp;'.$CustQuery['lname'];
		$CustPhone = mysqli_real_escape_string($link,  '254' . ltrim($CustQuery['phone'], '0'));
?>
<div class="box-body">
    
        <div style="text-align:center;                  
		                               margin-left: auto;
                                       margin-right: auto; 
					                   vertical-align:bottom; 
		                               border-radius: 10px;
									   background: #fff;
									   box-shadow: 0 10px 30px 0 #6d7275;
									   color:#000;
									   padding: 2px; 
									   width: 540px;
									   height: 320px; ">
          
			    <br/>
	            <a href="index.php"><img src="../assets/sysimages/sure.png" width="100px" height="100px" alt="Spinner Image"></a><br/>

				<br/><strong> Are you sure you want to disburse:- <br/><br/> Amount : KES <?=$amount_todis?><br/> To :  <?='[ '.$CustPhone.' ] '.$CustName?></strong>
				<br><br><br>
				
										<a href="../application/include/sasapayfundsdisbursement.php?LnId=<?=$LnId?>&custid=<?=$CustId?>&LnRef=<?=$LnRef?>&msisdn=<?=$CustPhone?>&amt=<?=$amount_todis?>">
					<button name="addlnprocfeesreq00" type="button" class="btn btn-success btn-flat"><i class="fa fa-check">&nbsp;&nbsp;&nbsp; Yes &nbsp;&nbsp;&nbsp;</i></button>
													</a>
													&nbsp;&nbsp;&nbsp;
													<a href="../application/LnPendingDisbursement.php?id=Loan=<?=$_SESSION['tid']?>&&mid=<?=base64_encode("405")?>">
																									<button name="addlnprocfeesreq00" type="button" class="btn btn-danger btn-flat"><i class="fa fa-close">&nbsp;&nbsp;&nbsp; No &nbsp;&nbsp;&nbsp;</i></button>
													</a>
													
				<br><br><br><br>
            
        </div>  
</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>