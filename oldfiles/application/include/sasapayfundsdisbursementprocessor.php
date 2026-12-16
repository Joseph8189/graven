<?php include "../../config/session.php"; ?>
<!DOCTYPE html>
<html>
<head>
</head>
<body>
    <?php 
        // STK Push CallBack Processor
	    $DISBdata = file_get_contents("php://input");
	    $data = json_decode($DISBdata, true);
	  
		/*"MerchantCode": "6***0",
		"DestinationChannel": "MPESA",
		"RecipientName": "Johh Kym Doe",
		"RecipientAccountNumber": "2547*******7",
		"ResultCode": "0",
		"CheckoutRequestID": "6f3ebd0d-b892-4c4e-952a-f3eea030af85",
		"MerchantRequestID": "25*******77",
		"ResultDesc": "Transaction processed successfully.",
		"SourceChannel": "SasaPay",
		"SasaPayTransactionCode" : "CRVSUVGIRP",
		"LinkedTransactionCode": "",
		"TransactionDate": "20220305103101",
		"TransactionAmount": "10.00",
		"TransactionCharge": "0.00",
		"SasaPayTransactionID": "PR52",
		"ThirdPartyTransactionCode": "",
		"MerchantTransactionReference": "254******77",
		"MerchantAccountBalance": "564.00"*/
		
		$SasaPayTransactionID = $data['SasaPayTransactionID'];
		$ResultCode = $data['ResultCode'];
		$ResultDesc = $data['ResultDesc'];
		$SourceChannel = $data['SourceChannel'];
		$ThirdPartyTransactionCode = $data['ThirdPartyTransactionCode'];
		$TransactionAmount = $data['TransactionAmount'];
		$MerchantAccountBalance = $data['MerchantAccountBalance'];
		$TransactionDate =  date('Y-m-d H:i:s');
		
		// Loan Details
		$tellerid = $_SESSION['tid'];
		$LnInfo = mysqli_query($link, "SELECT * FROM loan_info order by id DESC LIMIT 0,1");
		$LnQuery = mysqli_fetch_array($LnInfo);
		$account = $LnQuery['baccount'];

		//$account = $_GET['LnRef'];
		
	$stkQuery = mysqli_query($link, "INSERT INTO b2cpaymentsresults (`MerchantLoanRef`,`SasaPayRef`,`MPesaRef`,`ResultCode`,`ResultDesc`,`TransAmount`,`SasaPayAccBalance`,`TransactionDate`) VALUES('$account','$SasaPayTransactionID','$ThirdPartyTransactionCode','$ResultCode','$ResultDesc','$TransactionAmount','$MerchantAccountBalance','$TransactionDate')");
    //$stkQuery = mysqli_query($link, "INSERT INTO b2cpaymentsresults (`MerchantLoanRef`) VALUES('sembe')");
    ?>
</div>
</body>
</html>
