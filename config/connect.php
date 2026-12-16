<?php
// Switch between local and production based on hostname
$host = $_SERVER['HTTP_HOST'] ?? (PHP_SAPI === 'cli' ? 'localhost' : '');
if ($host === 'localhost' || strpos($host, '127.') === 0 || $host === '') {
    // Local XAMPP or CLI
    $link = mysqli_connect('127.0.0.1', 'root', '', 'xygbfpsg_loans') or die('Unable to Connect to Database');
    $baseURL = "http://localhost/grazuri.uzuriapps.xyz/";
} else {
    // Production (cPanel hosting)
    $link = mysqli_connect('localhost', 'xygbfpsg_graz', 'xn=iG@YWY9q.+yJ', 'xygbfpsg_loans') or die('Unable to Connect to Database');
    $baseURL = "https://grazuri.uzuriapps.xyz/";
}
//$baseAPI="http://35.225.221.35:2022/";
