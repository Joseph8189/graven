<?php
include 'config/connect.php';
mysqli_report(MYSQLI_REPORT_OFF);
session_start();

echo "SESSION tid: " . ($_SESSION['tid'] ?? 'NOT SET') . "\n\n";

$r = mysqli_query($link, "SELECT id, name, email, role, status FROM user LIMIT 10");
if (!$r) { echo "user query failed: " . mysqli_error($link); exit; }
echo "Users in DB:\n";
while ($row = mysqli_fetch_assoc($r)) {
    echo "  id={$row['id']} name={$row['name']} role={$row['role']} status={$row['status']}\n";
}

$r2 = mysqli_query($link, "SELECT COUNT(*) AS c FROM user");
echo "\nTotal users: " . mysqli_fetch_assoc($r2)['c'] . "\n";
