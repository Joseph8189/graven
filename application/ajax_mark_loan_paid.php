<?php
/**
 * AJAX endpoint: marks one or more loans as fully paid.
 * Expects POST: loan_ids[] (array of loan_info.id values)
 */

// Buffer all output so session.php's redirect script doesn't corrupt JSON
ob_start();
include "../config/session.php";
ob_end_clean(); // discard any HTML output from session.php

header('Content-Type: application/json');

if (!isset($_SESSION['tid']) || trim($_SESSION['tid']) == '') {
    echo json_encode(['success' => false, 'message' => 'Unauthorised — please log in again']);
    exit;
}

if (!isset($_POST['loan_ids']) || !is_array($_POST['loan_ids']) || count($_POST['loan_ids']) === 0) {
    echo json_encode(['success' => false, 'message' => 'No loans selected']);
    exit;
}

$tid        = (int) $_SESSION['tid'];
$now        = date('Y-m-d H:i:s');
$processed  = [];
$errors     = [];

foreach ($_POST['loan_ids'] as $raw_loan_id) {

    $loan_id = (int) $raw_loan_id;
    if ($loan_id <= 0) {
        $errors[] = "Invalid loan ID: $raw_loan_id";
        continue;
    }

    // ── 1. Fetch loan details ──────────────────────────────────────────────
    $loan_row = mysqli_fetch_assoc(
        mysqli_query($link, "SELECT * FROM loan_info WHERE id = '$loan_id' LIMIT 1")
    );

    if (!$loan_row) {
        $errors[] = "Loan ID $loan_id not found";
        continue;
    }

    $account    = $loan_row['baccount'];
    $borrower   = $loan_row['borrower'];
    $lnAmt      = (float) $loan_row['amount'];
    $gl_code    = $loan_row['gl_code'];

    // ── 2. Calculate how much has already been paid ────────────────────────
    $paid_row   = mysqli_fetch_assoc(
        mysqli_query($link, "SELECT IFNULL(SUM(amount_to_pay), 0) AS paid
                             FROM payments
                             WHERE account = '$account' AND customer = '$borrower'")
    );
    $totalPaid  = (float) $paid_row['paid'];

    // Remaining balance to write off
    $remaining  = $lnAmt - $totalPaid;

    if ($remaining <= 0.15) {
        // Already effectively paid — just close it cleanly
        $remaining = 0;
    }

    // ── 3. Generate a unique transaction ID ───────────────────────────────
    $permitted = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $txID      = substr(str_shuffle($permitted), 0, 10);
    $pmtTid    = 'ADM-WRITEOFF';

    // ── 4. Insert a payment record for the remaining balance ──────────────
    if ($remaining > 0) {
        $newBalance = 0;

        // Check if tx_id column exists in payments table (schema varies between environments)
        $colCheck = mysqli_query($link, "SHOW COLUMNS FROM payments LIKE 'tx_id'");
        $hasTxId  = mysqli_num_rows($colCheck) > 0;

        if ($hasTxId) {
            $ins = mysqli_query($link,
                "INSERT INTO payments
                    (tid, account, balance, customer, loan, pay_date, amount_to_pay,
                     remarks, payment_method, reference, tx_id, gl_code)
                 VALUES
                    ('$pmtTid', '$account', '$newBalance', '$borrower', '$loan_id',
                     '$now', '$remaining',
                     'Marked as paid by admin (loan clearance)', '01',
                     'ADMIN-CLEARANCE', '$txID', '$gl_code')"
            );
        } else {
            $ins = mysqli_query($link,
                "INSERT INTO payments
                    (tid, account, balance, customer, loan, pay_date, amount_to_pay,
                     remarks, payment_method, reference, gl_code)
                 VALUES
                    ('$pmtTid', '$account', '$newBalance', '$borrower', '$loan_id',
                     '$now', '$remaining',
                     'Marked as paid by admin (loan clearance)', '01',
                     'ADMIN-CLEARANCE', '$gl_code')"
            );
        }

        if (!$ins) {
            $errors[] = "Failed to insert payment for loan $loan_id: " . mysqli_error($link);
            continue;
        }
    }

    // ── 5. Update loan_info ────────────────────────────────────────────────
    mysqli_query($link,
        "UPDATE loan_info
         SET balance = '0', status = 'P', modified_date = '$now', modified_by = '$tid'
         WHERE id = '$loan_id'"
    );

    // ── 6. Close all open schedule rows ───────────────────────────────────
    mysqli_query($link,
        "UPDATE pay_schedule
         SET open_indicator = 'C', payment_tx_id = '$txID', total_due = '0'
         WHERE get_id = '$loan_id' AND open_indicator = 'O'"
    );

    // ── 7. Insert loan_statuses record ────────────────────────────────────
    mysqli_query($link,
        "INSERT INTO loan_statuses (status, tid, date_updated, loan_id, notes, added_by, loan, added_date)
         VALUES ('P', '$tid', '$now', '$loan_id',
                 'Loan marked as paid by admin during new loan creation',
                 '$tid', '$loan_id', '$now')"
    );

    $processed[] = $loan_id;
}

if (count($errors) > 0 && count($processed) === 0) {
    echo json_encode(['success' => false, 'message' => implode('; ', $errors)]);
} else {
    $msg = count($processed) . ' loan(s) marked as paid successfully.';
    if (count($errors) > 0) {
        $msg .= ' Warnings: ' . implode('; ', $errors);
    }
    echo json_encode(['success' => true, 'message' => $msg, 'processed' => $processed]);
}
exit;
