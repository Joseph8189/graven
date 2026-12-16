# SMS Testing Guide for Grazuri System

## How to Test SMS Notifications

### Test 1: Manual Payment Entry
1. Log into the Grazuri system
2. Navigate to the payment entry form
3. Enter a test payment for a customer with a valid phone number
4. Submit the payment
5. **Expected Result**: 
   - Customer receives SMS with payment confirmation
   - SMS shows: Reference, Amount, Customer Name, Date/Time, Loan Number, New Balance
   - Admin numbers (+254112941830, +254114457516, +254115451752) also receive the SMS

### Test 2: SasaPay Automated Payment
1. Trigger a payment through SasaPay (M-Pesa)
2. **Expected Result**: 
   - Customer receives SMS automatically
   - SMS format same as manual payment

### Test 3: Posted Payment
1. Post a payment from unknown payments
2. **Expected Result**: 
   - Customer receives SMS confirmation

## SMS Message Format Example
```
UBDPT0CX6U Confirmed.KES 5,000.00 paid to HAVEN GRAZURI by JOHN DOE on 14/05/2026 15:30:45 HRS for loan No 12345. New Loan Bal: KES 45,000.00
```

## Troubleshooting

### If SMS is not received:
1. **Check Africa's Talking Account**:
   - Log into Africa's Talking dashboard
   - Verify account has SMS credits
   - Check API key is active: `atsk_e810a145ccd3a1089769cd17887da70ae76124ff044fa0ab949429e6b388954e6db55009`

2. **Check Phone Number Format**:
   - Must be in format: +254XXXXXXXXX
   - System automatically converts 07XX to +2547XX

3. **Check Server Logs**:
   - Look for SMS sending errors in PHP error logs
   - Check `notifs/vendor/` directory exists and has Africa's Talking SDK

4. **Verify Database**:
   - Ensure customer has valid phone number in `borrowers` table
   - Check payment was successfully inserted into `payments` table

### Common Issues:
- **No SMS credits**: Top up Africa's Talking account
- **Invalid phone number**: Update customer phone in database
- **API key expired**: Update in `notifs/notifs.php`
- **Vendor folder missing**: Run `composer install` in `notifs/` directory

## Files Modified
- ✅ `application/process_payment.php` - Added SMS notification after successful payment

## Files Already Had SMS
- ✅ `SasaPayIPN.php`
- ✅ `application/process_posted_payment.php`
- ✅ `application/process_payment_IMPROVED.php`
- ✅ `application/process_paymentv1.php`

## Contact Information
If SMS issues persist, contact Africa's Talking support or check their documentation at:
https://developers.africastalking.com/docs/sms/overview
