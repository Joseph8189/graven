<?php include "../../config/session.php"; ?>
<!DOCTYPE html>
<html>
<head>
</head>
<body style="background:#EDEEF0;">
<br><br><br><br><br><br><br><br><br>
<div style="width:100%;text-align:center;vertical-align:bottom">
    <!--<div class="loader"></div>-->
	<a href="index.php"><img src="../../assets/sysimages/lime.gif" width="220px" height="270px" alt="Spinner Image"></a><br/>
<?php
 $url = 'https://api.sasapay.app/api/v1/auth/token/?grant_type=client_credentials';
   $requestBody = array(
        'client_id' => 'e63utew7Vk3RmwKxjuMY3jocycFb5eoMZkzyKrPQ',
       'client_secret' => '6ysF7fWBESaCNYfsh4aJOWxijTFx4JFIu5LqGFWnMx7TJxKiwaysaiNwe14Wgj9FupB6fhtRFZUas2geZZLjHwbHiShbX8w5bvWjy061Bq1SHX9EQtsBCtnuTLgaOmDV',
    );
$headers = array(
'Authorization: Basic '. base64_encode($requestBody['client_id'].':'.$requestBody['client_secret']),
);
$curl = curl_init();
curl_setopt_array($curl, array(
  CURLOPT_URL => $url,
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_ENCODING => '',
  CURLOPT_MAXREDIRS => 10,
  CURLOPT_TIMEOUT => 0,
  CURLOPT_FOLLOWLOCATION => true,
  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
  CURLOPT_CUSTOMREQUEST => 'GET',
  CURLOPT_HTTPHEADER => $headers
));
$response = curl_exec($curl);
curl_close($curl);
$str = $response;
//echo $response;
//echo $str[2];

$jsonString = $response;

// Decode the JSON string into an associative array
$data = json_decode($jsonString, true);

// Check if decoding was successful
if ($data === null) {
    die('Error decoding JSON: ' . json_last_error_msg());
}

// Assign values to variables
$status = $data['status'];
$detail = $data['detail'];
$access_token = $data['access_token'];
// Output the variables (for testing purposes)

//Processing C2B Request...
$msisdn = $_POST['paymentdevice'];
$LnRef = $_POST['Laccno'];
$Bid = $_POST['Bid'];
$Bloan = $_POST['Bloan'];
$amt = $_POST['feesamt'];

$stkpushurl = 'https://api.sasapay.app/api/v1/payments/request-payment/';
$stkrequestBody = [
						'MerchantCode' =>  '1122',
						'NetworkCode' => '63902',
						'TransactionFee'  => '0',
						'Currency' =>  'KES',
						'Amount'  => $amt,
						'CallBackURL' => 'https://grazuri.uzuriapps.xyz/application/include/sasapaystkpushprocessor.php',
						'PhoneNumber'  => $msisdn,
						'TransactionDesc'  => 'Request Payment for Loan processing fees',
						'AccountReference'  =>  $LnRef
];

$stkpushheaders = array(
'Authorization: Bearer '.$access_token,
'Content-Type: application/json'
);
$stkpushcurl = curl_init();
curl_setopt_array($stkpushcurl, array(
  CURLOPT_URL => $stkpushurl,
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_ENCODING => '',
  CURLOPT_MAXREDIRS => 10,
  CURLOPT_TIMEOUT => 0,
  CURLOPT_FOLLOWLOCATION => true,
  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
  CURLOPT_CUSTOMREQUEST => 'POST',
  CURLOPT_POSTFIELDS => json_encode($stkrequestBody),
  CURLOPT_HTTPHEADER => $stkpushheaders
));
$stkpushresponse = curl_exec($stkpushcurl);
curl_close($stkpushcurl);

$stkjsonString = $stkpushresponse;

// Decode the JSON string into an associative array
$stkdata = json_decode($stkjsonString, true);

// Check if decoding was successful
if ($stkdata === null) {
    die('Error decoding JSON: ' . json_last_error_msg());
}

	$_SESSION['isloanprocfeesconfpending'] = 1;
    echo '<meta http-equiv="refresh" content="6;url=../../application/newloans.php?id=' . $_SESSION['tid'] . '&mid='.base64_encode("405").'&Bid='.$Bid.'&Bloan='.$Bloan.'&Lno='.$LnRef.'&msisdn='.$msisdn.' ">';
	echo '<br>';
	echo '<span class="itext" style="color: #000">  <strong> Sending payment request to '.$msisdn.'  </strong></span>';
?> 
</div>
</body>
</html>