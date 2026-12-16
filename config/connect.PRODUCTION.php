<?php 
// PRODUCTION CONFIGURATION
// Use this file when uploading to production server
// Replace connect.php with this file's content before uploading

$link = mysqli_connect('localhost','xygbfpsg_graz','xn=iG@YWY9q.+yJ','xygbfpsg_loans') or die('Unable to Connect to Database'); 
$baseURL="https://grazuri.uzuriapps.xyz/";
//$baseAPI="http://35.225.221.35:2022/";

// INSTRUCTIONS FOR DEPLOYMENT:
// 1. Backup your production connect.php file
// 2. Copy the content of this file
// 3. Replace the content in config/connect.php on production server
// 4. Test the connection
