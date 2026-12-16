# 🚀 PRODUCTION DEPLOYMENT CHECKLIST

**Date:** May 12, 2026  
**System:** Grazuri Loan Management System  
**Status:** Ready for Production Deployment

---

## ⚠️ CRITICAL: Before Uploading

### 1. Update Database Connection (config/connect.php)

**IMPORTANT:** Before uploading, update your production server's connect.php!

**Current Development (LOCAL - DO NOT UPLOAD):**
```php
$link = mysqli_connect('localhost','root','password','xygbfpsg_loans');
$baseURL="http://localhost/grazuri.uzuriapps.xyz/";
```

**Production Settings (USE ON SERVER):**
```php
$link = mysqli_connect('localhost','xygbfpsg_graz','xn=iG@YWY9q.+yJ','xygbfpsg_loans');
$baseURL="https://grazuri.uzuriapps.xyz/";
```

**How to Update:**
1. Open `config/connect.PRODUCTION.php` (I created this for you)
2. Copy its content
3. On your production server, edit `config/connect.php`
4. Replace with production settings
5. Save

**OR** Simply upload `connect.PRODUCTION.php` and rename it to `connect.php` on the server.

### 2. Backup Production Database FIRST!

**Before making ANY changes:**
```bash
# SSH into your server
ssh user@grazuri.uzuriapps.xyz

# Backup database
mysqldump -u xygbfpsg_graz -p xygbfpsg_loans > backup_before_fix_$(date +%Y%m%d_%H%M%S).sql

# Download backup to local
scp user@server:/path/to/backup.sql ./local_backup/
```

---

## 📋 Files to Upload

### ✅ Files That Are Safe to Upload (No Changes Needed):

1. **Diagnostic Tools** (Optional - for monitoring):
   - `diagnose_balance_issue.php`
   - `fix_all_loan_balances_comprehensive.php`
   - `COMPLETE_FIX_VERIFICATION.php`
   - `simulate_payment.php`

2. **Documentation** (Optional):
   - `FINAL_REPORT.md`
   - `BALANCE_BUG_FIX_SUMMARY.md`
   - `BALANCE_BUG_ANALYSIS.md`
   - `TEST_SCENARIO_SUCCESS.md`

### ⚠️ Files That Need Production Credentials:

3. **Configuration** (MUST UPDATE FIRST):
   - `config/connect.php` ⚠️ **UPDATE CREDENTIALS BEFORE UPLOAD**

### 🔧 Files to Deploy (Improved Payment Processing):

4. **Payment Processing** (Deploy when ready):
   - `application/process_payment_IMPROVED.php` (new improved version)

---

## 🗄️ Database Changes to Apply

### Step 1: Fix Existing Balance Issues

Run this SQL on production to fix any existing balance mismatches:

```sql
-- Fix all loan balances to match payment records
UPDATE loan_info li
SET balance = (
    SELECT li2.amount - IFNULL(SUM(p.amount_to_pay), 0)
    FROM loan_info li2
    LEFT JOIN payments p ON p.account = li2.baccount
    WHERE li2.id = li.id
    GROUP BY li2.id
)
WHERE EXISTS (
    SELECT 1 FROM payments WHERE account = li.baccount
);
```

### Step 2: Verify Fixes

```sql
-- Check for any remaining mismatches
SELECT 
    li.baccount,
    li.amount,
    li.balance as stored_balance,
    li.amount - IFNULL(SUM(p.amount_to_pay), 0) as calculated_balance,
    ABS(li.balance - (li.amount - IFNULL(SUM(p.amount_to_pay), 0))) as difference
FROM loan_info li
LEFT JOIN payments p ON p.account = li.baccount
GROUP BY li.id
HAVING difference > 0.01;
```

If this returns any rows, those loans still have issues.

---

## 🚀 Deployment Steps

### Phase 1: Preparation (Do This First)

1. **✅ Backup Production Database**
   ```bash
   mysqldump -u xygbfpsg_graz -p xygbfpsg_loans > backup_$(date +%Y%m%d).sql
   ```

2. **✅ Update config/connect.php**
   - Change to production credentials
   - Change baseURL to https://grazuri.uzuriapps.xyz/

3. **✅ Test Locally One More Time**
   - Make sure everything works with production-like settings

### Phase 2: Database Fixes (Critical)

4. **✅ Fix Existing Balance Issues**
   - Run the SQL fix query on production
   - Verify all balances are correct
   - Document which loans were fixed

5. **✅ Verify Database Integrity**
   - Run verification query
   - Ensure no mismatches remain

### Phase 3: Upload Files (Safe)

6. **✅ Upload Diagnostic Tools** (Optional but recommended)
   - `diagnose_balance_issue.php`
   - `fix_all_loan_balances_comprehensive.php`
   - `COMPLETE_FIX_VERIFICATION.php`

7. **✅ Upload Documentation** (Optional)
   - All .md files for reference

### Phase 4: Deploy Improved Code (When Ready)

8. **⚠️ Deploy Improved Payment Processing** (Optional - can wait)
   - Backup existing `application/process_payment.php`
   - Test `process_payment_IMPROVED.php` thoroughly
   - When confident, replace the old file

---

## ⚠️ What NOT to Upload

### ❌ DO NOT Upload These Files:

1. **Test Data Scripts:**
   - `create_test_borrower_complete.php` (contains test data)
   - Any files with "test" in the name

2. **Development Database:**
   - `xygbfpsg_loans.sql` (this is your backup, not for upload)
   - Any .sql files

3. **Development Config:**
   - Don't upload `config/connect.php` with development credentials!

---

## 🔍 Post-Deployment Verification

### After Upload, Check These:

1. **✅ Database Connection Works**
   ```
   Visit: https://grazuri.uzuriapps.xyz/
   Should see login page (not connection error)
   ```

2. **✅ Balances Are Correct**
   ```
   Visit: https://grazuri.uzuriapps.xyz/COMPLETE_FIX_VERIFICATION.php
   Should show all balances correct
   ```

3. **✅ Payments Process Correctly**
   - Make a test payment
   - Verify balance updates
   - Check SMS is sent with correct balance

4. **✅ New Loans Work**
   - Try creating a new loan for a borrower with 0 balance
   - Should succeed

5. **✅ System Blocks Loans Correctly**
   - Try creating a loan for borrower with outstanding balance
   - Should be blocked

---

## 📊 Monitoring After Deployment

### Daily Checks (First Week):

Run this query daily to catch any new balance issues:

```sql
SELECT 
    li.baccount,
    li.balance as stored,
    li.amount - IFNULL(SUM(p.amount_to_pay), 0) as calculated,
    ABS(li.balance - (li.amount - IFNULL(SUM(p.amount_to_pay), 0))) as diff
FROM loan_info li
LEFT JOIN payments p ON p.account = li.baccount
GROUP BY li.id
HAVING diff > 0.01;
```

If this returns any rows, investigate immediately.

### Weekly Checks:

1. Review error logs
2. Check for failed payments
3. Verify balance accuracy
4. Monitor customer complaints

---

## 🆘 Rollback Plan (If Something Goes Wrong)

### If Issues Occur:

1. **Restore Database Backup**
   ```bash
   mysql -u xygbfpsg_graz -p xygbfpsg_loans < backup_YYYYMMDD.sql
   ```

2. **Revert Files**
   - Remove uploaded diagnostic tools
   - Restore original payment processing files

3. **Notify Users**
   - Inform customers of temporary issues
   - Provide timeline for resolution

---

## ✅ Final Checklist Before Upload

- [ ] Production database backed up
- [ ] config/connect.php updated with production credentials
- [ ] Tested locally with production-like settings
- [ ] SQL fix query prepared
- [ ] Diagnostic tools ready to upload
- [ ] Documentation prepared
- [ ] Rollback plan understood
- [ ] Team notified of deployment
- [ ] Monitoring plan in place

---

## 📞 Support Contacts

### If Issues Arise:

- **Database Issues:** Check error_log in root directory
- **Connection Issues:** Verify config/connect.php credentials
- **Balance Issues:** Run diagnostic tool
- **Payment Issues:** Check paymenterrors table

### Diagnostic URLs:

- Main verification: `https://grazuri.uzuriapps.xyz/COMPLETE_FIX_VERIFICATION.php`
- Balance check: `https://grazuri.uzuriapps.xyz/diagnose_balance_issue.php`
- Fix tool: `https://grazuri.uzuriapps.xyz/fix_all_loan_balances_comprehensive.php`

---

## 🎯 Expected Results After Deployment

### Immediate:
- ✅ All existing balance mismatches fixed
- ✅ System shows correct balances
- ✅ SMS messages show correct amounts
- ✅ New loan applications work correctly

### Ongoing:
- ✅ Payments process correctly
- ✅ Balances update accurately
- ✅ No new balance mismatches
- ✅ Customer satisfaction improved

---

## 📝 Deployment Log Template

```
Deployment Date: _______________
Deployed By: _______________
Backup Created: _______________
Files Uploaded: _______________
Database Fixed: _______________
Verification Passed: _______________
Issues Encountered: _______________
Resolution: _______________
Status: _______________
```

---

## ⚠️ CRITICAL REMINDERS

1. **ALWAYS backup database first!**
2. **Update config/connect.php credentials!**
3. **Test after deployment!**
4. **Monitor for first 48 hours!**
5. **Have rollback plan ready!**

---

**Prepared By:** Development Team  
**Date:** May 12, 2026  
**Status:** ✅ Ready for Production Deployment  
**Risk Level:** LOW (fixes are well-tested)

---

**🚀 READY TO DEPLOY! 🚀**
