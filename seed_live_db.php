<?php
/**
 * Seeds the live xygbfpsg_phin-uzuri database with test data.
 * Run via: php seed_live_db.php
 */
$link = mysqli_connect('127.0.0.1', 'root', '', 'xygbfpsg_phin-uzuri');
if (!$link) {
    // Try with the app credentials
    $link = mysqli_connect('127.0.0.1', 'xygbfpsg_phinuzuri', '5YU59$@RxiJ&$k?', 'xygbfpsg_phin-uzuri');
}
if (!$link) die("Cannot connect: " . mysqli_connect_error() . "\n");

echo "Connected to xygbfpsg_phin-uzuri\n";

$queries = [
    // Clean up
    "DELETE FROM loan_info WHERE id IN (9991, 9992)",
    "DELETE FROM payments WHERE account IN ('LN-TEST-9991', 'LN-TEST-9992')",
    "DELETE FROM borrowers WHERE id IN (998, 999)",
    "DELETE FROM loan_statuses WHERE loan_id IN (9991, 9992)",

    // Reset auto_increment so explicit IDs work
    "ALTER TABLE loan_info AUTO_INCREMENT = 9989",
    "ALTER TABLE borrowers AUTO_INCREMENT = 989",

    // Test borrower with 2 open loans
    "INSERT INTO borrowers (id, fname, lname, email, phone, addrs1, city, state, country, account, balance, status)
     VALUES (999, 'JOHN', 'TEST', 'john.test@example.com', '0712345678', '123 Test Street', 'Nairobi', 'Nairobi', 'KE', '013TEST999', 0.00, 'Active')",

    // Loan 1: KES 50,000 — KES 10,000 paid — KES 40,000 outstanding
    "INSERT INTO loan_info (id, borrower, baccount, amount, balance, status, gl_code)
     VALUES (9991, 999, 'LN-TEST-9991', 50000.00, 40000.00, '', '13006')",

    "INSERT INTO payments (tid, account, balance, customer, loan, pay_date, amount_to_pay, remarks, payment_method, reference, tx_id, gl_code)
     VALUES ('TEST-TID', 'LN-TEST-9991', 40000.00, 999, 50000.00, NOW(), 10000.00, 'Test partial payment', '01', 'TEST-REF-001', 'TXTEST001', '13006')",

    // Loan 2: KES 30,000 — nothing paid
    "INSERT INTO loan_info (id, borrower, baccount, amount, balance, status, gl_code)
     VALUES (9992, 999, 'LN-TEST-9992', 30000.00, 30000.00, '', '13006')",

    // Clean borrower — no loans
    "INSERT INTO borrowers (id, fname, lname, email, phone, addrs1, city, state, country, account, balance, status)
     VALUES (998, 'JANE', 'CLEAN', 'jane.clean@example.com', '0798765432', '456 Clean Avenue', 'Nairobi', 'Nairobi', 'KE', '013CLEAN998', 0.00, 'Active')",
];

foreach ($queries as $sql) {
    $r = mysqli_query($link, $sql);
    $action = substr(trim($sql), 0, 40);
    if ($r) {
        echo "OK  : $action...\n";
    } else {
        echo "ERR : $action...\n     -> " . mysqli_error($link) . "\n";
    }
}

echo "\n--- Verification ---\n";
$r = mysqli_query($link, "SELECT id, baccount, amount, balance, status FROM loan_info WHERE borrower=999 ORDER BY id");
while ($row = mysqli_fetch_assoc($r)) {
    echo "Loan {$row['id']}: {$row['baccount']} | Amount: {$row['amount']} | Balance: {$row['balance']} | Status: '{$row['status']}'\n";
}

$r2 = mysqli_query($link, "SELECT id, fname, lname, phone FROM borrowers WHERE id IN (998,999) ORDER BY id");
while ($row = mysqli_fetch_assoc($r2)) {
    echo "Borrower {$row['id']}: {$row['fname']} {$row['lname']} | Phone: {$row['phone']}\n";
}

echo "\nDone. Test data is ready.\n";
echo "Log in to the system and go to New Loan Application.\n";
echo "Search for JOHN TEST (phone: 0712345678) to see the open loans popup.\n";
