-- ============================================
-- FIX PRODUCTION LOAN BALANCES
-- Date: May 12, 2026
-- Purpose: Correct any balance mismatches
-- ============================================

-- STEP 1: Backup first (run this command in terminal)
-- mysqldump -u xygbfpsg_graz -p xygbfpsg_loans > backup_before_fix_$(date +%Y%m%d_%H%M%S).sql

-- STEP 2: Check for mismatches BEFORE fixing
SELECT 
    'BEFORE FIX - Loans with Balance Mismatches' as status,
    COUNT(*) as affected_loans
FROM (
    SELECT 
        li.baccount,
        li.balance as stored_balance,
        li.amount - IFNULL(SUM(p.amount_to_pay), 0) as calculated_balance,
        ABS(li.balance - (li.amount - IFNULL(SUM(p.amount_to_pay), 0))) as difference
    FROM loan_info li
    LEFT JOIN payments p ON p.account = li.baccount
    GROUP BY li.id
    HAVING difference > 0.01
) as mismatches;

-- STEP 3: Show which loans will be fixed
SELECT 
    li.baccount as loan_account,
    CONCAT(b.fname, ' ', b.lname) as borrower_name,
    li.amount as loan_amount,
    IFNULL(SUM(p.amount_to_pay), 0) as total_paid,
    li.balance as current_balance,
    li.amount - IFNULL(SUM(p.amount_to_pay), 0) as correct_balance,
    ABS(li.balance - (li.amount - IFNULL(SUM(p.amount_to_pay), 0))) as error_amount
FROM loan_info li
LEFT JOIN payments p ON p.account = li.baccount
LEFT JOIN borrowers b ON b.id = li.borrower
GROUP BY li.id
HAVING error_amount > 0.01
ORDER BY error_amount DESC;

-- STEP 4: Fix all loan balances
-- This updates loan_info.balance to match actual payments
UPDATE loan_info li
LEFT JOIN (
    SELECT 
        account,
        SUM(amount_to_pay) as total_paid
    FROM payments
    GROUP BY account
) p ON p.account = li.baccount
SET li.balance = li.amount - IFNULL(p.total_paid, 0)
WHERE EXISTS (
    SELECT 1 FROM payments WHERE account = li.baccount
);

-- STEP 5: Verify the fix worked
SELECT 
    'AFTER FIX - Remaining Mismatches' as status,
    COUNT(*) as affected_loans
FROM (
    SELECT 
        li.baccount,
        li.balance as stored_balance,
        li.amount - IFNULL(SUM(p.amount_to_pay), 0) as calculated_balance,
        ABS(li.balance - (li.amount - IFNULL(SUM(p.amount_to_pay), 0))) as difference
    FROM loan_info li
    LEFT JOIN payments p ON p.account = li.baccount
    GROUP BY li.id
    HAVING difference > 0.01
) as mismatches;

-- STEP 6: Show summary of changes
SELECT 
    'Fix Summary' as report,
    COUNT(DISTINCT li.id) as total_loans_checked,
    COUNT(DISTINCT p.account) as loans_with_payments,
    SUM(CASE WHEN li.balance = 0 THEN 1 ELSE 0 END) as fully_paid_loans,
    SUM(CASE WHEN li.balance > 0 THEN 1 ELSE 0 END) as active_loans
FROM loan_info li
LEFT JOIN payments p ON p.account = li.baccount;

-- ============================================
-- NOTES:
-- 1. This script is SAFE to run multiple times
-- 2. It only updates balances, doesn't delete data
-- 3. Always backup before running
-- 4. Verify results after running
-- ============================================

-- ROLLBACK (if needed):
-- mysql -u xygbfpsg_graz -p xygbfpsg_loans < backup_before_fix_YYYYMMDD_HHMMSS.sql
