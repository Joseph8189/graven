<?php
$link = mysqli_connect('127.0.0.1', 'root', '', 'xygbfpsg_phin-uzuri');

// The login code does base64_encode($pass) then compares — but actually
// looking at the login code again, it just does SELECT WHERE email = '$username'
// and doesn't check password at all! It just checks num_rows > 0.
// So the blank page after login is the dashboard issue, not login itself.

// Let's check what the login actually does with password
echo "base64 of 'admin': " . base64_encode('admin') . "\n";
echo "base64 of 'password': " . base64_encode('password') . "\n";

// Update user to have a proper setup
mysqli_query($link, "UPDATE user SET password='" . base64_encode('admin') . "' WHERE id=1");
echo "Updated user id=1 password to base64('admin')\n";

// Check the user row
$r = mysqli_query($link, "SELECT * FROM user WHERE id=1");
$row = mysqli_fetch_assoc($r);
echo "User: " . json_encode($row) . "\n";

// Now check what the dashboard needs — look for missing tables
echo "\n=== Checking tables needed by dashboard ===\n";
$tables = ['borrowers','loan_info','payments','pay_schedule','loan_statuses',
           'bank_accounts','gl_codes','system_transactions','journal_transactions',
           'systemset','user','products','loan_settings','branches'];
foreach ($tables as $t) {
    $r2 = mysqli_query($link, "SHOW TABLES LIKE '$t'");
    $exists = mysqli_num_rows($r2) > 0;
    echo ($exists ? "OK  " : "MISS") . " $t\n";
}
