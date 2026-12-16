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

$jsonString = $response;

// Decode the JSON string into an associative array
$data = json_decode($jsonString, true);

// Check if decoding was successful
if ($data === null) {
    die('Error decoding JSON: ' . json_last_error_msg());
}
echo $access_token = $data['access_token'];
exit();

// Assign values to variables
$status = $data['status'];
$detail = $data['detail'];
$access_token = $data['access_token'];

// Processing C2B Request...
$msisdn = $_POST['paymentdevice'];
$LnRef = $_POST['Laccno'];
$amt = $_POST['feesamt'];


   $stkpushurl = 'https://api.sasapay.app/api/v1/payments/request-payment/';
   $stkrequestBody = array(
						'MerchantCode' =>  '1122',
						'NetworkCode' => '63902',
						'Transaction Fee'  => '0',
						'Currency' =>  'KES',
						'Amount'  => '1.00',
						'CallBackURL' => 'https://******1',
						'PhoneNumber'  => $msisdn,
						'TransactionDesc'  => 'Request Payment for Loan processing fees',
						'AccountReference'  =>  $LnRef
    );
$stkpushheaders = array(
'Authorization':  'Bearer '.$access_token,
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
  CURLOPT_CUSTOMREQUEST => 'GET',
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
?>