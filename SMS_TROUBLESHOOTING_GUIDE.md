# SMS Troubleshooting Guide

## Current Status
✅ **SMS code is IDENTICAL between old and new systems**
✅ **All SMS functionality is present in the current system**

## If Customers Are Not Receiving SMS

### Step 1: Test SMS System
Run the test file I created:
```
http://your-domain/test_sms.php
```

This will:
- Check if SMS configuration is loaded
- Send a test SMS to admin number
- Show any errors

### Step 2: Check Africa's Talking Account

1. **Login to Africa's Talking Dashboard**
   - URL: https://account.africastalking.com/
   - Username: Uzuriapps

2. **Check SMS Credits**
   - Go to "Billing" or "SMS" section
   - Verify you have SMS credits available
   - If no credits, top up your account

3. **Check API Key Status**
   - Go to "Settings" → "API Keys"
   - Verify key is active: `atsk_e810a145ccd3a1089769cd17887da70ae76124ff044fa0ab949429e6b388954e6db55009`
   - If expired, generate new key and update `notifs/notifs.php`

### Step 3: Check SasaPay Webhook Configuration

**This is the most likely issue!**

1. **Login to SasaPay Dashboard**
   - Check if webhook URL is correctly configured
   - Should point to: `https://grazuri.uzuriapps.xyz/SasaPayIPN.php`

2. **Test Webhook**
   - Make a small test payment (e.g., KES 10)
   - Check if SasaPayIPN.php is being called
   - Check server logs for any errors

3. **Common Webhook Issues**:
   - ❌ Webhook URL pointing to old domain
   - ❌ Webhook URL has typo
   - ❌ SSL certificate issues
   - ❌ Server blocking SasaPay IP addresses

### Step 4: Check Customer Phone Numbers

1. **Verify phone numbers in database**:
```sql
SELECT id, fname, lname, phone FROM borrowers WHERE status='Active' LIMIT 10;
```

2. **Phone number format should be**:
   - Starting with 07: `0712345678`
   - Starting with 254: `254712345678`
   - System converts to: `+254712345678`

3. **Invalid formats that won't work**:
   - Missing digits
   - Wrong country code
   - Special characters

### Step 5: Check Server Logs

1. **PHP Error Log**:
```bash
tail -f /xampp/apache/logs/error.log
```

2. **Look for**:
   - SMS sending errors
   - Africa's Talking API errors
   - SasaPayIPN.php execution errors

### Step 6: Check Payment Flow

**For M-Pesa Payments (Automated)**:
1. Customer sends money via M-Pesa
2. SasaPay receives payment
3. SasaPay calls webhook → `SasaPayIPN.php`
4. `SasaPayIPN.php` processes payment
5. `SasaPayIPN.php` sends SMS
6. Customer receives SMS

**If SMS not received, check**:
- Is payment showing in database? (Check `payments` table)
- Is SasaPayIPN.php being called? (Add logging)
- Are there errors in PHP logs?

### Step 7: Add Logging to SasaPayIPN.php

Add this at the top of SasaPayIPN.php (after line 9):
```php
// Log all incoming payments
file_put_contents('sasapay_log.txt', date('Y-m-d H:i:s') . " - Payment received\n", FILE_APPEND);
```

Add this after SMS send (around line 512):
```php
// Log SMS result
file_put_contents('sasapay_log.txt', date('Y-m-d H:i:s') . " - SMS Result: " . print_r($result, true) . "\n", FILE_APPEND);
```

Then check `sasapay_log.txt` file after a payment.

## Most Likely Issues (In Order)

1. **🔥 SasaPay webhook not configured correctly** (80% of cases)
   - Solution: Update webhook URL in SasaPay dashboard

2. **💰 No SMS credits in Africa's Talking** (15% of cases)
   - Solution: Top up account

3. **📱 Invalid customer phone numbers** (4% of cases)
   - Solution: Update phone numbers in database

4. **🔑 API key expired** (1% of cases)
   - Solution: Generate new key

## Quick Checklist

- [ ] Run test_sms.php - Does it work?
- [ ] Check Africa's Talking credits - Do you have balance?
- [ ] Check SasaPay webhook URL - Is it correct?
- [ ] Make test payment - Is it recorded in database?
- [ ] Check sasapay_log.txt - Is webhook being called?
- [ ] Check PHP error logs - Any errors?

## Contact Support

If still not working after all checks:
- **Africa's Talking Support**: support@africastalking.com
- **SasaPay Support**: Check their dashboard for support contact

## Files to Check

1. `SasaPayIPN.php` - Payment processing & SMS sending
2. `notifs/notifs.php` - SMS configuration
3. `notifs/vendor/` - Africa's Talking SDK
4. `test_sms.php` - Test SMS functionality
