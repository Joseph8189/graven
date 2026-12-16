<?php
include "config/session.php";
?>
<!DOCTYPE html>
<html>
<head>
    <title>Find Balance Calculation Bugs</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h2 { color: #333; border-bottom: 3px solid #007bff; padding-bottom: 10px; }
        h3 { color: #666; margin-top: 30px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th { background: #007bff; color: white; padding: 12px; text-align: left; }
        td { padding: 10px; border-bottom: 1px solid #ddd; }
        tr:hover { background: #f8f9fa; }
        .bug-type { padding: 5px 10px; border-radius: 4px; font-weight: bold; display: inline-block; }
        .bug-1 { background: #ff6b6b; color: white; }
        .bug-2 { background: #ffa500; color: white; }
        .bug-3 { background: #4ecdc4; color: white; }
        .ok { background: #51cf66; color: white; }
        .summary { background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .summary-item { display: inline-block; margin: 10px 20px; }
        .summary-number { font-size: 32px; font-weight: bold; color: #007bff; }
        .summary-label { color: #666; font-size: 14px; }
        .btn { display: inline-block; padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; margin: 10px 5px; }
        .btn:hover { background: #218838; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .amount { font-family: monospace; font-weight: bold; }
        .error { color: #dc3545; }
        .success { color: #28a745; }
    </style>
</head>
<body>
<div class="container">
    <h2>🔍 Comprehensive Loan Balance Bug Detector</h2>
    <p>This script checks ALL loans for balance calculation errors and categorizes them by bug type.</p>

    <?php
    // Get all active loans
    $allLoans = mysqli_query($link, "
        SELECT 
            l.id,
            l.baccount,
            l.amount as original_amount,
            l.balance as loan_info_balance,
            l.status,
            b.fname,
            b.lname,
            IFNULL(SUM(p.amount_to_pay), 0) as total_paid
        FROM loan_info l
        LEFT JOIN payments p ON p.account = l.baccount
        LEFT JOIN borrowers b ON b.id = l.borrower
        GROUP BY l.id, l.baccount, l.amount, l.balance, l.status, b.fname, b.lname
        ORDER BY l.id DESC
    ");

    $totalLoans = 0;
    $correctLoans = 0;
    $bug1Count = 0; // balance = total_paid (should be amount - total_paid)
    $bug2Count = 0; // balance = 0 but should have value
    $bug3Count = 0; // balance doesn't match (amount - total_paid)
    
    $bug1Loans = [];
    $bug2Loans = [];
    $bug3Loans = [];
    $correctLoansList = [];

    while ($loan = mysqli_fetch_assoc($allLoans)) {
        $totalLoans++;
        
        $loanId = $loan['id'];
        $account = $loan['baccount'];
        $originalAmount = floatval($loan['original_amount']);
        $currentBalance = floatval($loan['loan_info_balance']);
        $totalPaid = floatval($loan['total_paid']);
        $borrowerName = $loan['fname'] . ' ' . $loan['lname'];
        $status = $loan['status'];
        
        $expectedBalance = $originalAmount - $totalPaid;
        $difference = abs($currentBalance - $expectedBalance);
        
        // Check for different bug types
        if ($difference < 0.01) {
            // Balance is correct (within 1 cent tolerance)
            $correctLoans++;
            $correctLoansList[] = $loan;
        } elseif (abs($currentBalance - $totalPaid) < 0.01) {
            // BUG 1: balance = total_paid (should be amount - total_paid)
            $bug1Count++;
            $bug1Loans[] = array_merge($loan, ['expected_balance' => $expectedBalance, 'difference' => $difference]);
        } elseif ($currentBalance == 0 && $totalPaid > 0 && $expectedBalance > 0) {
            // BUG 2: balance is 0 but should have a value
            $bug2Count++;
            $bug2Loans[] = array_merge($loan, ['expected_balance' => $expectedBalance, 'difference' => $difference]);
        } else {
            // BUG 3: balance doesn't match expected (other calculation error)
            $bug3Count++;
            $bug3Loans[] = array_merge($loan, ['expected_balance' => $expectedBalance, 'difference' => $difference]);
        }
    }
    ?>

    <div class="summary">
        <div class="summary-item">
            <div class="summary-number"><?php echo $totalLoans; ?></div>
            <div class="summary-label">Total Loans</div>
        </div>
        <div class="summary-item">
            <div class="summary-number success"><?php echo $correctLoans; ?></div>
            <div class="summary-label">Correct Balances</div>
        </div>
        <div class="summary-item">
            <div class="summary-number error"><?php echo $bug1Count + $bug2Count + $bug3Count; ?></div>
            <div class="summary-label">Loans with Bugs</div>
        </div>
    </div>

    <?php if ($bug1Count > 0): ?>
    <h3>🐛 BUG TYPE 1: Balance = Total Paid (<?php echo $bug1Count; ?> loans)</h3>
    <p><strong>Problem:</strong> The balance field is set to the total amount paid instead of the remaining balance.</p>
    <table>
        <tr>
            <th>Loan ID</th>
            <th>Account</th>
            <th>Borrower</th>
            <th>Original Amount</th>
            <th>Total Paid</th>
            <th>Current Balance (WRONG)</th>
            <th>Should Be</th>
            <th>Difference</th>
        </tr>
        <?php foreach ($bug1Loans as $loan): ?>
        <tr>
            <td><?php echo $loan['id']; ?></td>
            <td><?php echo $loan['baccount']; ?></td>
            <td><?php echo $loan['fname'] . ' ' . $loan['lname']; ?></td>
            <td class="amount">KES <?php echo number_format($loan['original_amount'], 2); ?></td>
            <td class="amount">KES <?php echo number_format($loan['total_paid'], 2); ?></td>
            <td class="amount error">KES <?php echo number_format($loan['loan_info_balance'], 2); ?></td>
            <td class="amount success">KES <?php echo number_format($loan['expected_balance'], 2); ?></td>
            <td class="amount error">KES <?php echo number_format($loan['difference'], 2); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>

    <?php if ($bug2Count > 0): ?>
    <h3>🐛 BUG TYPE 2: Balance is Zero (<?php echo $bug2Count; ?> loans)</h3>
    <p><strong>Problem:</strong> The balance field is 0 but should have a positive value.</p>
    <table>
        <tr>
            <th>Loan ID</th>
            <th>Account</th>
            <th>Borrower</th>
            <th>Original Amount</th>
            <th>Total Paid</th>
            <th>Current Balance (WRONG)</th>
            <th>Should Be</th>
            <th>Difference</th>
        </tr>
        <?php foreach ($bug2Loans as $loan): ?>
        <tr>
            <td><?php echo $loan['id']; ?></td>
            <td><?php echo $loan['baccount']; ?></td>
            <td><?php echo $loan['fname'] . ' ' . $loan['lname']; ?></td>
            <td class="amount">KES <?php echo number_format($loan['original_amount'], 2); ?></td>
            <td class="amount">KES <?php echo number_format($loan['total_paid'], 2); ?></td>
            <td class="amount error">KES <?php echo number_format($loan['loan_info_balance'], 2); ?></td>
            <td class="amount success">KES <?php echo number_format($loan['expected_balance'], 2); ?></td>
            <td class="amount error">KES <?php echo number_format($loan['difference'], 2); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>

    <?php if ($bug3Count > 0): ?>
    <h3>🐛 BUG TYPE 3: Incorrect Balance Calculation (<?php echo $bug3Count; ?> loans)</h3>
    <p><strong>Problem:</strong> The balance doesn't match the expected value (amount - total_paid).</p>
    <table>
        <tr>
            <th>Loan ID</th>
            <th>Account</th>
            <th>Borrower</th>
            <th>Original Amount</th>
            <th>Total Paid</th>
            <th>Current Balance (WRONG)</th>
            <th>Should Be</th>
            <th>Difference</th>
        </tr>
        <?php foreach ($bug3Loans as $loan): ?>
        <tr>
            <td><?php echo $loan['id']; ?></td>
            <td><?php echo $loan['baccount']; ?></td>
            <td><?php echo $loan['fname'] . ' ' . $loan['lname']; ?></td>
            <td class="amount">KES <?php echo number_format($loan['original_amount'], 2); ?></td>
            <td class="amount">KES <?php echo number_format($loan['total_paid'], 2); ?></td>
            <td class="amount error">KES <?php echo number_format($loan['loan_info_balance'], 2); ?></td>
            <td class="amount success">KES <?php echo number_format($loan['expected_balance'], 2); ?></td>
            <td class="amount error">KES <?php echo number_format($loan['difference'], 2); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>

    <?php if ($bug1Count + $bug2Count + $bug3Count > 0): ?>
    <div style="margin: 30px 0; padding: 20px; background: #fff3cd; border-left: 4px solid #ffc107; border-radius: 5px;">
        <h3 style="margin-top: 0;">⚠️ Action Required</h3>
        <p><strong><?php echo $bug1Count + $bug2Count + $bug3Count; ?> loans</strong> have incorrect balance calculations.</p>
        <p>These bugs likely occurred from:</p>
        <ul>
            <li>Old payment code that had calculation errors (before we fixed it)</li>
            <li>Manual database edits</li>
            <li>Failed transactions where INSERT succeeded but UPDATE failed</li>
        </ul>
        <p><strong>Next Step:</strong> Run the fix script to correct all these balances.</p>
        <a href="fix_all_balance_bugs.php" class="btn">🔧 Fix All Balance Bugs</a>
    </div>
    <?php else: ?>
    <div style="margin: 30px 0; padding: 20px; background: #d4edda; border-left: 4px solid #28a745; border-radius: 5px;">
        <h3 style="margin-top: 0; color: #155724;">✅ All Balances Are Correct!</h3>
        <p>All <?php echo $totalLoans; ?> loans have correct balance calculations. No action needed.</p>
    </div>
    <?php endif; ?>

    <h3>📊 Sample of Correct Loans (showing first 10)</h3>
    <table>
        <tr>
            <th>Loan ID</th>
            <th>Account</th>
            <th>Borrower</th>
            <th>Original Amount</th>
            <th>Total Paid</th>
            <th>Balance</th>
            <th>Status</th>
        </tr>
        <?php 
        $count = 0;
        foreach ($correctLoansList as $loan): 
            if ($count >= 10) break;
            $count++;
        ?>
        <tr>
            <td><?php echo $loan['id']; ?></td>
            <td><?php echo $loan['baccount']; ?></td>
            <td><?php echo $loan['fname'] . ' ' . $loan['lname']; ?></td>
            <td class="amount">KES <?php echo number_format($loan['original_amount'], 2); ?></td>
            <td class="amount">KES <?php echo number_format($loan['total_paid'], 2); ?></td>
            <td class="amount success">KES <?php echo number_format($loan['loan_info_balance'], 2); ?></td>
            <td><span class="bug-type ok"><?php echo $loan['status']; ?></span></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <p style="margin-top: 30px; padding: 15px; background: #e7f3ff; border-radius: 5px;">
        <strong>💡 How This Works:</strong><br>
        This script compares each loan's <code>balance</code> field with the calculated value <code>(original_amount - total_paid)</code>.<br>
        Any loan where these don't match (within 1 cent tolerance) is flagged as having a bug.
    </p>

    <a href="javascript:history.back()" class="btn btn-danger">← Back to Main Application</a>
</div>
</body>
</html>
