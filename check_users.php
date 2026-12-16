<?php
$link = mysqli_connect('127.0.0.1', 'root', '', 'xygbfpsg_phin-uzuri');
if (!$link) die("No connection: " . mysqli_connect_error() . "\n");

echo "=== user table columns ===\n";
$r = mysqli_query($link, "DESCRIBE user");
$cols = [];
while ($row = mysqli_fetch_assoc($r)) {
    echo $row['Field'] . " | " . $row['Type'] . " | default: " . $row['Default'] . "\n";
    $cols[] = $row['Field'];
}

echo "\n=== existing users ===\n";
$r2 = mysqli_query($link, "SELECT * FROM user LIMIT 10");
if (mysqli_num_rows($r2) == 0) {
    echo "NO USERS FOUND\n";
} else {
    while ($row = mysqli_fetch_assoc($r2)) {
        echo json_encode($row) . "\n";
    }
}

echo "\n=== systemset ===\n";
$r3 = mysqli_query($link, "SELECT * FROM systemset LIMIT 1");
if (mysqli_num_rows($r3) == 0) {
    echo "NO SYSTEMSET ROWS\n";
} else {
    echo json_encode(mysqli_fetch_assoc($r3)) . "\n";
}
