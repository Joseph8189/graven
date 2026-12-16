<?php
date_default_timezone_set('Africa/Nairobi');
require __DIR__ . '/vendor/autoload.php';
use AfricasTalking\SDK\AfricasTalking;

$username   = "Uzuriapps";
$apiKey     = "atsk_e810a145ccd3a1089769cd17887da70ae76124ff044fa0ab949429e6b388954e6db55009";
$AT         = new AfricasTalking($username, $apiKey);
$sms        = $AT->sms();
?>