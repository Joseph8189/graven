<?php
/**
 * seed_permissions.php
 * Seeds ALL emp_permission rows needed for the full sidebar menu.
 * Run once, then DELETE from server.
 */
include 'config/connect.php';
mysqli_report(MYSQLI_REPORT_OFF);
session_start();

$tid = $_SESSION['tid'] ?? null;
if (!$tid) die("Not logged in");

// Every module_name the sidebar checks
$modules = [
    'Dashboard',
    'Borrower Details',
    'Loan Details',
    'Payment',
    'Reports',
    'Accounting',
    'Savings Account',
    'Employee Details',
    'Internal Message',
    'SMS',
    'Scheduler',
    'System Settings',
    'Credit Panel',
    'Banking',
];

$inserted = 0; $skipped = 0;
foreach ($modules as $mod) {
    $esc = mysqli_real_escape_string($link, $mod);
    // Check if already exists
    $r = mysqli_query($link, "SELECT id FROM emp_permission WHERE tid='$tid' AND module_name='$esc'");
    if ($r && mysqli_num_rows($r) > 0) {
        // Update to ensure full access
        mysqli_query($link, "UPDATE emp_permission SET pcreate=1,pread=1,pupdate=1,pdelete=1 WHERE tid='$tid' AND module_name='$esc'");
        $skipped++;
    } else {
        $ok = mysqli_query($link, "INSERT INTO emp_permission (tid,module_name,pcreate,pread,pupdate,pdelete) VALUES ('$tid','$esc',1,1,1,1)");
        if ($ok) $inserted++;
        else echo "ERR: $mod — " . mysqli_error($link) . "<br>";
    }
}

echo "<pre>";
echo "tid=$tid\n";
echo "Inserted: $inserted new permission rows\n";
echo "Updated:  $skipped existing rows\n\n";

// Show final state
$r = mysqli_query($link, "SELECT module_name,pread,pcreate FROM emp_permission WHERE tid='$tid' ORDER BY module_name");
echo "All permissions for tid=$tid:\n";
while ($row = mysqli_fetch_assoc($r)) {
    echo "  {$row['module_name']}: read={$row['pread']} create={$row['pcreate']}\n";
}
echo "\nDone. DELETE this file now.\n</pre>";
