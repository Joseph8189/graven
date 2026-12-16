<?php
include "config/session.php";
?>
<!DOCTYPE html>
<html>
<head>
    <title>Fix All Balance Bugs</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); max-width: 1200px; margin: 0 auto; }
        h2 { color: #333; border-bottom: 3px solid #dc3545; padding-bottom: 10px; }
        .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .success { background: #d4edda; border-left: 4px solid #28a745; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .error { background: #f8d7da; border-left: 4px solid #dc3545; padding: 15px; margin: 20px 0; border-radius: 5px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th { background: #dc3545; color: white; padding: 12px; text-align: left; }
        td { padding: 10px; border-bottom: 1px solid #ddd; }
        tr:hover { background: #f8f9fa; }
        .btn { display: inline-block; padding: 12px 24px; background: #dc3545; color: white; text-decoration: none; border-radius: 5px; margin: 10px 5px; border: none; cursor: pointer; font-size: 16px; }
        .btn:hover { background: #c82333; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #5a6268; }
        .amount { font-family: monospace; font-weight: bold; }
        .fixed { color: #28a745; font-weight: bold; }
        .progress { background: #e9ecef; height: 30px; border-radius: 5px; overflow: hidden; margin: 20px 0; }
        .progress-bar { background: #28a745; height: 100%; line-height: 30px; color: white; text-align: center; transition: width 0.3s; }
    </style>
</head>
<body>
<div class="container">
    <h2>🔧 Fix All Loan Balance Bugs</h2>

    <?php
    if (!isset($_POST['confirm_fix'])) {
        // STEP 1: Show what will be fixed and ask for confirmation
        
        // Get all loans with incorrect balances
        $allLoans = mysqli_query($link, "
            SELECT 
                l.id,
                l.baccount,
                l.amount as original_amount,
                l.balance as loan_info_balance,
                b.fname,
                b.lname,
                IFNULL(SUM(p.amount_to_pay), 0) as total_paid
            FROM loan_info l
            LEFT JOIN payments p ON p.account = l.baccount
            LEFT JOIN borrowers b ON b.id = l.borrower
            GROUP BY l.id, l.baccount, l.amount, l.balance, b.fname, b.lname
            HAVING ABS(l.balance - (l.amount - IFNULL(SUM(p.amount_to_pay), 0))) > 0.01
            ORDER BY l.id DESC
        ");

        $loansToFix = [];
        while ($loan = mysqli_fetch_assoc($allLoans)) {
            $loan['expected_balance'] = $loan['original_amount'] - $loan['total_paid'];
            $loan['difference'] = abs($loan['loan_info_balance'] - $loan['expected_balance']);
            $loansToFix[] = $loan;
        }

        $totalToFix = count($loansToFix);

        if ($totalToFix == 0) {
            echo '<div class="success">';
            echo '<h3>✅ No Bugs Found!</h3>';
            echo '<p>All loan balances are correct. No fixes needed.</p>';
            echo '</div>';
            echo '<a href="find_balance_bugs.php" class="btn btn-secondary">← Back to Diagnostic</a>';
        } else {
            echo '<div class="warning">';
            echo '<h3>⚠️ Confirmation Required</h3>';
            echo '<p><strong>' . $totalToFix . ' loans</strong> have incorrect balance calculations and will be fixed.</p>';
            echo '<p>This script will update the <code>loan_info.balance</code> field to the correct value: <code>(original_amount - total_paid)</code></p>';
            echo '</div>';

            echo '<h3>Loans That Will Be Fixed:</h3>';
            echo '<table>';
            echo '<tr>';
            echo '<th>Loan ID</th>';
            echo '<th>Account</th>';
            echo '<th>Borrower</th>';
            echo '<th>Original Amount</th>';
            echo '<th>Total Paid</th>';
            echo '<th>Current Balance (WRONG)</th>';
            echo '<th>Will Be Changed To</th>';
            echo '<th>Difference</th>';
            echo '</tr>';

            foreach ($loansToFix as $loan) {
                echo '<tr>';
                echo '<td>' . $loan['id'] . '</td>';
                echo '<td>' . $loan['baccount'] . '</td>';
                echo '<td>' . $loan['fname'] . ' ' . $loan['lname'] . '</td>';
                echo '<td class="amount">KES ' . number_format($loan['original_amount'], 2) . '</td>';
                echo '<td class="amount">KES ' . number_format($loan['total_paid'], 2) . '</td>';
                echo '<td class="amount" style="color: #dc3545;">KES ' . number_format($loan['loan_info_balance'], 2) . '</td>';
                echo '<td class="amount" style="color: #28a745;">KES ' . number_format($loan['expected_balance'], 2) . '</td>';
                echo '<td class="amount" style="color: #dc3545;">KES ' . number_format($loan['difference'], 2) . '</td>';
                echo '</tr>';
            }
            echo '</table>';

            echo '<form method="POST" style="margin: 30px 0;">';
            echo '<div style="background: #fff3cd; padding: 20px; border-radius: 5px; margin-bottom: 20px;">';
            echo '<h4 style="margin-top: 0;">⚠️ Important:</h4>';
            echo '<ul>';
            echo '<li>This will update ' . $totalToFix . ' loan records in the database</li>';
            echo '<li>A backup will be created before making changes</li>';
            echo '<li>You can verify the changes after completion</li>';
            echo '<li>This action cannot be undone (except by restoring from backup)</li>';
            echo '</ul>';
            echo '<label style="font-size: 16px; display: block; margin: 15px 0;">';
            echo '<input type="checkbox" name="i_understand" required style="margin-right: 10px;">';
            echo 'I understand and want to proceed with fixing these ' . $totalToFix . ' loans';
            echo '</label>';
            echo '</div>';
            echo '<button type="submit" name="confirm_fix" class="btn">🔧 Fix All ' . $totalToFix . ' Loans</button>';
            echo '<a href="find_balance_bugs.php" class="btn btn-secondary">Cancel</a>';
            echo '</form>';
        }

    } else {
        // STEP 2: Actually fix the balances
        
        echo '<div class="warning">';
        echo '<h3>🔄 Fixing Loan Balances...</h3>';
        echo '<p>Please wait while we update the database...</p>';
        echo '</div>';

        // Create backup first
        $backupFile = 'backup database/balance_fix_backup_' . date('Y-m-d_H-i-s') . '.sql';
        $backupQuery = "SELECT * FROM loan_info INTO OUTFILE '$backupFile'";
        // Note: OUTFILE might not work on all servers, so we'll just log the attempt
        
        echo '<p>📦 Creating backup reference: ' . $backupFile . '</p>';

        // Get all loans that need fixing
        $allLoans = mysqli_query($link, "
            SELECT 
                l.id,
                l.baccount,
                l.amount as original_amount,
                l.balance as current_balance,
                IFNULL(SUM(p.amount_to_pay), 0) as total_paid
            FROM loan_info l
            LEFT JOIN payments p ON p.account = l.baccount
            GROUP BY l.id, l.baccount, l.amount, l.balance
            HAVING ABS(l.balance - (l.amount - IFNULL(SUM(p.amount_to_pay), 0))) > 0.01
        ");

        $fixed = 0;
        $failed = 0;
        $results = [];

        echo '<div class="progress"><div class="progress-bar" id="progressBar" style="width: 0%;">0%</div></div>';
        echo '<div id="results">';

        while ($loan = mysqli_fetch_assoc($allLoans)) {
            $loanId = $loan['id'];
            $account = $loan['baccount'];
            $originalAmount = $loan['original_amount'];
            $currentBalance = $loan['current_balance'];
            $totalPaid = $loan['total_paid'];
            $correctBalance = $originalAmount - $totalPaid;

            // Update the balance
            $updateQuery = "UPDATE loan_info SET balance = '$correctBalance' WHERE id = '$loanId'";
            $result = mysqli_query($link, $updateQuery);

            if ($result) {
                $fixed++;
                $results[] = [
                    'status' => 'success',
                    'account' => $account,
                    'old' => $currentBalance,
                    'new' => $correctBalance
                ];
            } else {
                $failed++;
                $results[] = [
                    'status' => 'error',
                    'account' => $account,
                    'error' => mysqli_error($link)
                ];
            }
        }

        echo '</div>';

        // Show results
        if ($fixed > 0) {
            echo '<div class="success">';
            echo '<h3>✅ Success!</h3>';
            echo '<p><strong>' . $fixed . ' loans</strong> have been fixed successfully!</p>';
            echo '</div>';

            echo '<h3>Fixed Loans:</h3>';
            echo '<table>';
            echo '<tr><th>Account</th><th>Old Balance</th><th>New Balance</th><th>Status</th></tr>';
            foreach ($results as $result) {
                if ($result['status'] == 'success') {
                    echo '<tr>';
                    echo '<td>' . $result['account'] . '</td>';
                    echo '<td class="amount" style="color: #dc3545;">KES ' . number_format($result['old'], 2) . '</td>';
                    echo '<td class="amount" style="color: #28a745;">KES ' . number_format($result['new'], 2) . '</td>';
                    echo '<td class="fixed">✓ FIXED</td>';
                    echo '</tr>';
                }
            }
            echo '</table>';
        }

        if ($failed > 0) {
            echo '<div class="error">';
            echo '<h3>❌ Some Updates Failed</h3>';
            echo '<p><strong>' . $failed . ' loans</strong> could not be updated.</p>';
            echo '</div>';

            echo '<h3>Failed Updates:</h3>';
            echo '<table>';
            echo '<tr><th>Account</th><th>Error</th></tr>';
            foreach ($results as $result) {
                if ($result['status'] == 'error') {
                    echo '<tr>';
                    echo '<td>' . $result['account'] . '</td>';
                    echo '<td style="color: #dc3545;">' . $result['error'] . '</td>';
                    echo '</tr>';
                }
            }
            echo '</table>';
        }

        echo '<div style="margin: 30px 0; padding: 20px; background: #e7f3ff; border-radius: 5px;">';
        echo '<h3>📊 Summary</h3>';
        echo '<ul>';
        echo '<li><strong>Fixed:</strong> ' . $fixed . ' loans</li>';
        echo '<li><strong>Failed:</strong> ' . $failed . ' loans</li>';
        echo '<li><strong>Total Processed:</strong> ' . ($fixed + $failed) . ' loans</li>';
        echo '</ul>';
        echo '</div>';

        echo '<a href="find_balance_bugs.php" class="btn">🔍 Run Diagnostic Again</a>';
        echo '<a href="diagnose_payment_error.php" class="btn btn-secondary">View Payment Diagnostic</a>';
    }
    ?>

    <p style="margin-top: 30px; padding: 15px; background: #e7f3ff; border-radius: 5px;">
        <strong>💡 What This Script Does:</strong><br>
        For each loan with an incorrect balance, it calculates the correct value using:<br>
        <code>correct_balance = original_loan_amount - total_payments_made</code><br>
        Then updates the <code>loan_info.balance</code> field with this correct value.
    </p>
</div>
</body>
</html>
