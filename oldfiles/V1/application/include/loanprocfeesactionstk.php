<?php
 $url = 'https://api.sasapay.app/api/v1/auth/token/?grant_type=client_credentials';
   $requestBody = array(
        'client_id' => 'YDH9A5oiNpn7RnlZVH0VkO8vb9WPPFzajNys1Pzt',
       'client_secret' => 'kG9lFzsKVsDTcoOa4L8hDXEkI8B7lNf6XVmNfPgsqKPmFsXpkcagK0vHqjdAfDLA7ddO6wDn94ZkPwmYLp1OChz5a3Pi3vAZmZJCDrb1ugofozDXiMnAZNemXCpmGXKU',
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

$jsonString = $response ;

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
$expires_in = $data['expires_in'];
$token_type = $data['token_type'];
$scope = $data['scope'];

// Output the variables (for testing purposes)

echo $access_token;