<?php
// SMS Diagnostic — visit https://grazuri.uzuriapps.xyz/sms_diag.php
// DELETE THIS FILE after diagnosis is complete
if (!isset($_GET['run'])) {
    echo '<a href="?run=1">Run SMS Diagnostic</a>';
    exit;
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

$pass = 0; $fail = 0;
function ok($msg)  { global $pass; $pass++; echo "<li style='color:green'>✓ $msg</li>"; }
function err($msg) { global $fail; $fail++; echo "<li style='color:red'>✗ $msg</li>"; }

echo "<ul style='font-family:monospace;font-size:14px;'>";

// 1. PHP version
$v = PHP_VERSION;
echo "<li>PHP version: <b>$v</b></li>";
version_compare($v, '7.1', '>=') ? ok("PHP >= 7.1") : err("PHP < 7.1 — SDK requires 7.1+");

// 2. Working directory
$cwd = getcwd();
echo "<li>Working dir: <b>$cwd</b></li>";

// 3. notifs.php path
$notifs = __DIR__ . '/notifs/notifs.php';
file_exists($notifs) ? ok("notifs.php found at $notifs") : err("notifs.php NOT found at $notifs");

// 4. vendor/autoload.php
$autoload = __DIR__ . '/notifs/vendor/autoload.php';
file_exists($autoload) ? ok("vendor/autoload.php found") : err("vendor/autoload.php NOT found — run: cd notifs && composer install");

// 5. cURL extension (needed by Guzzle)
extension_loaded('curl') ? ok("cURL extension loaded") : err("cURL extension NOT loaded — SMS cannot make HTTP requests");

// 6. OpenSSL (needed for HTTPS)
extension_loaded('openssl') ? ok("OpenSSL extension loaded") : err("OpenSSL NOT loaded — HTTPS calls will fail");

// 7. Try loading the SDK
if (file_exists($autoload)) {
    try {
        require_once $autoload;
        class_exists('AfricasTalking\SDK\AfricasTalking')
            ? ok("AfricasTalking SDK class loaded")
            : err("AfricasTalking class not found after autoload");
    } catch (Throwable $e) {
        err("Autoload threw: " . $e->getMessage());
    }
}

// 8. Try creating SMS object
if (class_exists('AfricasTalking\SDK\AfricasTalking')) {
    try {
        $AT  = new AfricasTalking\SDK\AfricasTalking("Uzuriapps",
            "atsk_e810a145ccd3a1089769cd17887da70ae76124ff044fa0ab949429e6b388954e6db55009");
        $sms = $AT->sms();
        ok("SMS object created: " . get_class($sms));
    } catch (Throwable $e) {
        err("SMS object creation failed: " . $e->getMessage());
    }
}

// 9. Try actual send
if (isset($sms)) {
    try {
        $result = $sms->send([
            'to'      => '+254112941830',
            'message' => 'DIAG TEST from live server: ' . date('d/m/Y H:i:s'),
            'from'    => 'HavGrazuri'
        ]);
        $status = $result['status'] ?? 'unknown';
        $msg    = $result['data']->SMSMessageData->Message ?? 'no message';
        $status === 'success'
            ? ok("Test SMS sent! $msg")
            : err("Send returned status=$status — $msg");
    } catch (Throwable $e) {
        err("Send threw: " . $e->getMessage());
    }
}

// 10. Check notifs.php uses __DIR__
$src = file_get_contents($notifs);
strpos($src, '__DIR__') !== false
    ? ok("notifs.php uses __DIR__ (path fix applied)")
    : err("notifs.php still uses bare 'vendor/autoload.php' — path fix NOT applied");

echo "</ul>";
echo "<p><b>$pass passed, $fail failed</b></p>";

// 11. Show server info
echo "<pre style='font-size:11px;background:#f5f5f5;padding:10px;'>";
echo "Server: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'unknown') . "\n";
echo "PHP SAPI: " . PHP_SAPI . "\n";
echo "OS: " . PHP_OS . "\n";
echo "include_path: " . ini_get('include_path') . "\n";
echo "display_errors: " . ini_get('display_errors') . "\n";
echo "error_reporting: " . ini_get('error_reporting') . "\n";
echo "</pre>";
