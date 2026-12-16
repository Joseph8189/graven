<?php
require 'vendor/autoload.php';
use AfricasTalking\SDK\AfricasTalking;

// Set your app credentials
$username   = "grazuri";
$apiKey     = "atsk_2854178a1ce55098b4c367bab9456eed170fd25b0565562e89561489d6d113db532917a6";

// Initialize the SDK
$AT         = new AfricasTalking($username, $apiKey);

// Get the SMS service
$sms        = $AT->sms();

// Set the numbers you want to send to in international format
//$recipients ='+254112941830,+254712020367';
//$recipients ='';

// Set your message
$message    = 'Dear Felix, you have succesfully paid 3,000.00 KES to HAVEN GRAZURI INVESTMENTS LIMITED for loan Acc BSH/202501/00010 at 2025-01-23 17:37:39PM.Loan Balance is 97,000.00 KES';

// Set your shortCode or senderId
$from       = 'HavGrazuri';

$result   = $sms->send([
    'to'      => $recipients,
    'message' => $message,
    'from' => $from
]);
?>