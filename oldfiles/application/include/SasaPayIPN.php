<?php include "../config/session.php"; ?>

<!DOCTYPE html>
<html>
<head>

    <style>
        .loader {
            border: 16px solid #f3f3f3;
            border-radius: 50%;
            border-top: 16px solid orange;
            border-right: 16px solid green;
            border-bottom: 16px solid orange;
            border-left: 16px solid green;
            width: 120px;
            height: 120px;
            -webkit-animation: spin 2s linear infinite;
            animation: spin 2s linear infinite;
            margin: auto;

        }

        @-webkit-keyframes spin {
            0% {
                -webkit-transform: rotate(0deg);
            }
            100% {
                -webkit-transform: rotate(360deg);
            }
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }
            100% {
                transform: rotate(360deg);
            }
        }
    </style>
</head>
<body>
<br><br><br><br><br><br><br><br><br>
<div style="width:100%;text-align:center;vertical-align:bottom">
    <div class="loader"></div>
    <?php 

	    $ipndata = file_get_contents("php://input");
	    $data = json_decode($ipndata, true);
	  
		$merchantCode = $data['MerchantCode'];
		$businessShortCode = $data['BusinessShortCode'];
		$invoiceNumber = $data['InvoiceNumber'];
		$paymentMethod = $data['PaymentMethod'];
		$transID = $data['TransID'];
		$thirdPartyTransID = $data['ThirdPartyTransID'];
		$fullName = $data['FullName'];
		$firstName = $data['FirstName'];
		$middleName = $data['MiddleName'];
		$lastName = $data['LastName'];
		$transactionType = $data['TransactionType'];
		$msisdn = $data['MSISDN'];
		$orgAccountBalance = $data['OrgAccountBalance'];
		$transAmount = $data['TransAmount'];
		$transTime = $data['TransTime'];
		$billRefNumber = $data['BillRefNumber'];

		$SASAPAY = 0;
		$tid = $SASAPAY;
		
		echo $data;
		echo '<br/>';
		echo $billRefNumber;
		exit();
    ?>
</div>
</body>
</html>
