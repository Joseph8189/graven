<?php
require 'config/connect.php';
$res = mysqli_query($link, "SELECT count(*) as c from loan_disbursements");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    echo "Row count: " . $row['c'] . "\n";
} else {
    echo "Error counting rows: " . mysqli_error($link) . "\n";
}

$res = mysqli_query($link, "SELECT * FROM loan_disbursements LIMIT 5");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        print_r($row);
    }
}
