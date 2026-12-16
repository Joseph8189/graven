<?php
/**
 * SMS Notifications Helper — Africa's Talking
 * Include this file wherever you need to send an SMS notification.
 * After including, call: sendSmsNotification($phone, $message)
 */

if (!function_exists('normPhone')) {
    function normPhone($p) {
        $p = preg_replace('/[^0-9]/', '', $p);
        if (substr($p, 0, 3) === '254') return '+' . $p;
        if (substr($p, 0, 1) === '0')   return '+254' . substr($p, 1);
        return '+254' . $p;
    }
}

/**
 * Send an SMS via Africa's Talking.
 *
 * @param string $phone     Recipient phone (any format — will be normalised)
 * @param string $message   Message body
 * @param bool   $adminOnly If true, only send to admin numbers (skip customer)
 * @return array|null       AT result array or null on failure
 */
function sendSmsNotification($phone, $message, $adminOnly = false) {
    static $sms = null;
    if ($sms === null) {
        require_once __DIR__ . '/../../notifs/notifs.php';
        // $sms is set by notifs.php
        global $sms;
    }

    $adminNums = '+254112941830,+254114457516,+254758587153';

    if ($adminOnly) {
        $recipients = $adminNums;
    } else {
        $custNum = normPhone($phone);
        // Skip test/dummy numbers
        if ($custNum === '+254725146552' || $custNum === '+2547480045922') {
            $recipients = $adminNums;
        } else {
            $recipients = $adminNums . ',' . $custNum;
        }
    }

    try {
        $result = $sms->send([
            'to'      => $recipients,
            'message' => $message,
            'from'    => 'HavGrazuri',
        ]);
        return $result;
    } catch (Exception $e) {
        error_log('SMS send failed: ' . $e->getMessage());
        return null;
    }
}
