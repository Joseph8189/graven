<?php include "../../config/session.php"; ?>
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
<br/><br><br><br/><br><br><br/><br><br><br/><br><br>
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
          
			    
	            <a href="index.php"><img src="assets/sysimages/ok.png" width="100px" height="100px" alt="Spinner Image"></a><br/>

				<br/><strong> Loan Disbursement succesful. <br/><br/> Amount : KES <?=$amount_todis?><br/> To :  <?='[ '.$CustPhone.' ] '.$CustName?></strong>
				<br><br><br>
				
													&nbsp;&nbsp;&nbsp;
													<a href="../LnPendingDisbursement.php?id=Loan=<?=$_SESSION['tid']?>&&mid=<?=base64_encode("405")?>">
															<button name="addlnprocfeesreq00" type="button" class="btn btn-info btn-flat"><i class="fa fa-angle-double-left">&nbsp;&nbsp;&nbsp;  Go to Pending Loans &nbsp;&nbsp;&nbsp;</i></button>
													</a>
													
				<br><br><br><br>
            
        </div>  
</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>