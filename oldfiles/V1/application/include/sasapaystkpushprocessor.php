<?php include "../../config/session.php"; ?>
<!DOCTYPE html>
<html>
<head>
</head>
<body>
    <?php 
        // STK Push CallBack Processor
	    $STKdata = file_get_contents("php://input");
	    $data = json_decode($STKdata, true);
	  
		$MerchantRequestID = $_GET['AccountReference'];
		$CheckoutRequestID = $data['CheckoutRequestID'];
		$PaymentRequestID = $data['PaymentRequestID'];
		$ResultCode = $data['ResultCode'];
		$ResultDesc = $data['ResultDesc'];
		$SourceChannel = $data['SourceChannel'];
		$TransAmount = $data['TransAmount'];
		$TransactionDate =  date('Y-m-d H:i:s');
		
		// Loan Details
		$tellerid = $_SESSION['tid'];
		$LnInfo = mysqli_query($link, "SELECT * FROM loan_info order by id DESC LIMIT 0,1");
		$LnQuery = mysqli_fetch_array($LnInfo);
		$account = $LnQuery['baccount'];
		
		$stkQuery = mysqli_query($link, "INSERT INTO stkpushresults (`MerchantLoanRef`,`SasaPayRef`,`ResultCode`,`ResultDesc`,`TransAmount`,`TransactionDate`) 
			                    VALUES('$account','$PaymentRequestID','$ResultCode','$ResultDesc','$TransAmount','$TransactionDate')");
    ?>
</div>
</body>
</html>