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

// Processing C2B Request...
//$msisdn = $_POST['paymentdevice'];
//$LnRef = $_POST['Laccno'];
//$amt = $_POST['feesamt'];

$msisdn = '254720246513';
$LnRef = '254720246513';
$amt = $_POST['feesamt'];

$stkpushurl = 'https://api.sasapay.app/api/v1/payments/b2c/';
$stkrequestBody = [
						
						  "MerchantCode" => "1122",
						  "MerchantTransactionReference" => "343efef4r3rv4",
						  "Amount" => "30",
						  "Currency" => "KES",
						  "ReceiverNumber" => "254720246513",
						  "Channel" => "63902",
						  "Reason" => "Loan disbursement",
						  "CallBackURL" => "https://webhook.site/c36c4c1e-9f81-4471-a5ec-86f60df291d4"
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
echo $stkpushresponse;
//echo $stkjsonString;