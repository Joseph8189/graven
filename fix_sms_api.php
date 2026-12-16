<?php
/**
 * Replaces MyMobileAPI (SMS Portal) with Africa's Talking in all files.
 * Run once then delete.
 */
require_once __DIR__ . '/config/connect.php';

$files = [
    'application/process_emp.php',
    'application/modal/listloansPRVW_modal_profile.php',
    'application/modal/listloans_modal_profile.php',
    'application/modal/listloans_modal_profilev1.php',
    'application/modal/listloans_modal_single.php',
    'application/modal/reschedule_loan_modal.php',
    'application/include/viewborrowers_loans-overridden.php',
    'application/include/viewborrowers_loans_old.php',
    'application/include/sms_notifications.php',
    'application/include/newmessage_data.php',
];

// The AT notifs include — path relative to each file's directory
// All files are either in application/ or application/modal/ or application/include/
function getNotifPath($file) {
    if (strpos($file, 'application/modal/') !== false) return '__DIR__ . "/../../notifs/notifs.php"';
    if (strpos($file, 'application/include/') !== false) return '__DIR__ . "/../../notifs/notifs.php"';
    return '__DIR__ . "/../notifs/notifs.php"'; // application/
}

// Regex to match the full MyMobileAPI class block + usage
$classPattern = '/\/\/.*?Send.*?SMS.*?\n\s*class MyMobileAPI[\s\S]*?}\s*\n\s*\$sendSMS\s*=\s*new MyMobileAPI\(\);\s*\n\s*\$sendSMS->sendSms\([^;]+\);/';

// Simpler pattern for files where the class is defined differently
$classPattern2 = '/class MyMobileAPI[\s\S]*?^}/m';

$ok = 0; $skip = 0; $err = 0;

foreach ($files as $rel) {
    $f = __DIR__ . '/' . $rel;
    if (!file_exists($f)) { echo "SKIP (not found): $rel\n"; $skip++; continue; }

    $c = file_get_contents($f);

    // Skip if already using Africa's Talking
    if (strpos($c, 'AfricasTalking') !== false || strpos($c, 'notifs/notifs.php') !== false) {
        echo "SKIP (already AT): " . basename($f) . "\n";
        $skip++;
        continue;
    }

    // Skip if no MyMobileAPI
    if (strpos($c, 'MyMobileAPI') === false) {
        echo "SKIP (no MyMobileAPI): " . basename($f) . "\n";
        $skip++;
        continue;
    }

    $notifPath = getNotifPath($rel);
    $funcSuffix = strtoupper(substr(md5($rel), 0, 6)); // unique per file

    // Build the AT replacement snippet
    $atSnippet = "// ── Africa's Talking SMS ──────────────────────────────────
                include_once $notifPath;
                if (!function_exists('normPhone_$funcSuffix')) {
                    function normPhone_$funcSuffix(\$p) {
                        \$p = preg_replace('/[^0-9]/', '', \$p);
                        if (substr(\$p, 0, 3) === '254') return '+' . \$p;
                        if (substr(\$p, 0, 1) === '0')   return '+254' . substr(\$p, 1);
                        return '+254' . \$p;
                    }
                }";

    // Strategy: remove the entire MyMobileAPI class block
    // Pattern: from "class MyMobileAPI" to the closing "}" of the class
    // Then replace $sendSMS = new MyMobileAPI(); $sendSMS->sendSms(...) with AT call

    // Step 1: Remove the class definition (greedy match from class to closing brace)
    $new = preg_replace('/\s*class MyMobileAPI\s*\{[\s\S]*?\n\s*\}\s*\n/', "\n", $c);

    if ($new === null || $new === $c) {
        // Try non-greedy
        $new = preg_replace('/class MyMobileAPI[\s\S]+?(?=\n\s*\$sendSMS)/', '', $c);
    }

    // Step 2: Replace $sendSMS = new MyMobileAPI(); $sendSMS->sendSms($phone, $content);
    // with AT include + send
    $new = preg_replace(
        '/\$sendSMS\s*=\s*new MyMobileAPI\(\);\s*\n\s*\$sendSMS->sendSms\(([^,]+),\s*([^)]+)\);/',
        $atSnippet . "\n                \$_atPhone = normPhone_$funcSuffix(preg_replace('/[^0-9+]/', '', $1));\n                try { \$sms->send(['to' => \$_atPhone, 'message' => $2, 'from' => 'HavGrazuri']); } catch (Exception \$_e) {}",
        $new
    );

    // Step 3: Replace direct URL call (listloans_modal_single.php style)
    $new = preg_replace(
        '/\$url\s*=\s*["\']https?:\/\/api\.smsportal\.com[^"\']+["\'];\s*\n\s*\$contents\s*=\s*file_get_contents\([^)]+\);/',
        $atSnippet . "\n                \$_atPhone = normPhone_$funcSuffix(\$phone);\n                try { \$sms->send(['to' => \$_atPhone, 'message' => \$content, 'from' => 'HavGrazuri']); } catch (Exception \$_e) {}",
        $new
    );

    // Step 4: Replace newmessage_data.php style (multiple sendSms calls)
    $new = preg_replace(
        '/\$sendSMS->sendSms\(([^,]+),\s*([^)]+)\);/',
        'try { $sms->send([\'to\' => normPhone_' . $funcSuffix . '(preg_replace(\'/[^0-9+]/\', \'\', $1)), \'message\' => $2, \'from\' => \'HavGrazuri\']); } catch (Exception $_e) {}',
        $new
    );

    if ($new !== $c) {
        file_put_contents($f, $new);
        // Verify no more MyMobileAPI
        $remaining = substr_count($new, 'MyMobileAPI');
        echo ($remaining === 0 ? 'OK  ' : 'WARN') . " " . basename($f) . ($remaining > 0 ? " ($remaining MyMobileAPI refs remain)" : '') . "\n";
        $ok++;
    } else {
        echo "ERR  " . basename($f) . " — no changes made\n";
        $err++;
    }
}

echo "\n$ok fixed, $skip skipped, $err errors\n";
