<?php
/**
 * AJAX endpoint: returns open loans for a given borrower ID.
 */
ob_start();
include "../config/session.php";
ob_end_clean();

header('Content-Type: application/json');

if (!isset($_SESSION['tid']) || trim($_SESSION['tid']) == '') {
    echo json_encode(['error' => 'Unauthorised']);
    exit;
}

if (!isset($_GET['borrower_id']) || !is_numeric($_GET['borrower_id'])) {
    echo json_encode(['error' => 'Invalid borrower ID']);
    exit;
}

$borrower_id = (int) $_GET['borrower_id'];

// Detect the date column name in loan_info (varies between installations)
$dateCol = 'id'; // fallback — use id as proxy for date ordering
$colCheck = mysqli_query($link, "SHOW COLUMNS FROM loan_info");
while ($col = mysqli_fetch_assoc($colCheck)) {
    if (in_array($col['Field'], ['date_created', 'date_added', 'application_date', 'created_at', 'date_time'])) {
        $dateCol = $col['Field'];
        break;
    }
}

// Fetch all loans for this borrower that are NOT fully paid
$sql = "SELECT
            li.id            AS loan_id,
            li.baccount      AS loan_account,
            li.amount        AS original_amount,
            li.balance       AS current_balance,
            li.status        AS loan_status,
            li.`$dateCol`    AS date_created,
            IFNULL(SUM(p.amount_to_pay), 0) AS total_paid
        FROM loan_info li
        LEFT JOIN payments p ON p.account = li.baccount AND p.customer = li.borrower
        WHERE li.borrower = '$borrower_id'
          AND li.status NOT IN ('P', 'DECLINED', 'W')
        GROUP BY li.id, li.baccount, li.amount, li.balance, li.status, li.`$dateCol`
        HAVING li.balance > 0.15
        ORDER BY li.id DESC";

$result = mysqli_query($link, $sql);

if (!$result) {
    echo json_encode(['error' => 'Database error: ' . mysqli_error($link)]);
    exit;
}

$loans = [];
while ($row = mysqli_fetch_assoc($result)) {
    $loans[] = [
        'loan_id'         => $row['loan_id'],
        'loan_account'    => $row['loan_account'],
        'original_amount' => number_format((float)$row['original_amount'], 2),
        'current_balance' => number_format((float)$row['current_balance'], 2),
        'total_paid'      => number_format((float)$row['total_paid'], 2),
        'loan_status'     => $row['loan_status'],
        'date_created'    => $row['date_created'],
    ];
}

echo json_encode(['loans' => $loans, 'count' => count($loans)]);
exit;
