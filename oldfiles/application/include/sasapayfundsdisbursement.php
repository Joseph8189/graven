<?php include "../../config/session.php"; ?>
<!DOCTYPE html>
<html>
<head>
</head>
<body style="background:#EDEEF0;">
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

$msisdn = $_GET['msisdn'];
$LnRef = $_GET['LnRef'];
$amt = $_GET['amt']; 
$custid = $_GET['custid'];
$LnId = $_GET['LnId'];

$stkpushurl = 'https://api.sasapay.app/api/v1/payments/b2c/';
$stkrequestBody = [
						
						  "MerchantCode" => "1122",
						  "MerchantTransactionReference" => $LnRef,
						  "Amount" => $amt,
						  "Currency" => "KES",
						  "ReceiverNumber" => $msisdn,
						  "Channel" => "63902",
						  "Reason" => "Loan disbursement",
						  "CallBackURL" => "https://grazuri.uzuriapps.xyz/application/include/sasapayfundsdisbursementprocessor.php"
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

// Assign values to variables
$stkstatus = $stkdata['status'];
$stkdetail = $stkdata['detail'];
//echo $stkpushresponse;
echo $stkjsonString;

exit();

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
          
			    <br/><br><br>
	            <a href="index.php"><img src="../assets/sysimages/progressgif.gif" width="85px" height="85px" alt="Spinner Image"></a><br/><br/>
				<br/><strong> Processing loan disbursement request </strong>
				<br><br><br><br><br>
        </div>		
</div>
<?php
    //echo '<meta http-equiv="refresh" content="6;url=../../application/include/Querysasapayfundsdisbursement.php?LnId='.$LnId.'&custid='.$custid.'&Lno='.$LnRef.'">';
?>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
</div>
</body>
</html>