<?php
/**
 * Full flow test — hits every page in the chain and reports errors.
 * Run via: php full_flow_test.php
 * Or copy to grazuri folder and hit via browser.
 */

// If running from workspace, copy to grazuri and exit
if (strpos(__FILE__, 'grazuri.uzuriapps.xyz') !== false && !isset($_GET['run'])) {
    // Running from workspace via CLI — proceed
}

$base = 'http://localhost/grazuri.uzuriapps.xyz';
$pass = 0; $fail = 0; $errors = [];

function req($url, $session, $method = 'GET', $body = null) {
    $opts = [
        'http' => [
            'method'  => $method,
            'header'  => "Content-Type: application/x-www-form-urlencoded\r\nCookie: " . $session . "\r\n",
            'content' => $body,
            'ignore_errors' => true,
        ]
    ];
    $ctx = stream_context_create($opts);
    $content = @file_get_contents($url, false, $ctx);
    $cookie = '';
    foreach ($http_response_header ?? [] as $h) {
        if (stripos($h, 'Set-Cookie:') === 0) {
            preg_match('/Set-Cookie:\s*([^;]+)/i', $h, $m);
            $cookie .= ($cookie ? '; ' : '') . ($m[1] ?? '');
        }
    }
    return ['content' => $content ?: '', 'cookie' => $cookie, 'headers' => $http_response_header ?? []];
}

function chk($label, $ok, $detail = '') {
    global $pass, $fail;
    if ($ok) { echo "✅ PASS: $label\n"; $pass++; }
    else      { echo "❌ FAIL: $label" . ($detail ? " — $detail" : '') . "\n"; $fail++; }
}

function firstError($html) {
    if (preg_match('/(Fatal error|Uncaught|Parse error)[^<]{0,200}/s', $html, $m))
        return trim(preg_replace('/\s+/', ' ', $m[0]));
    return '';
}

echo "=== Full Flow Test ===\n\n";

// ── Step 1: Login ─────────────────────────────────────────────────────────────
echo "--- Step 1: Login ---\n";
$r = req("$base/index.php", '', 'POST', 'username=admin%40grazuri.local&pass=admin&submit=1');
$cookie = $r['cookie'];
chk("Login returns 200", strpos(implode('', $r['headers']), '200') !== false);
chk("Login success message", strpos($r['content'], 'Login successful') !== false);
chk("No PHP errors on login", firstError($r['content']) === '', firstError($r['content']));

// ── Step 2: Dashboard ─────────────────────────────────────────────────────────
echo "\n--- Step 2: Dashboard ---\n";
$r2 = req("$base/application/dashboard.php", $cookie);
$err2 = firstError($r2['content']);
chk("Dashboard loads (has content)", strlen($r2['content']) > 500);
chk("No PHP errors on dashboard", $err2 === '', $err2);

// ── Step 3: New Loan page ─────────────────────────────────────────────────────
echo "\n--- Step 3: New Loan Application page ---\n";
$r3 = req("$base/application/applynewloan.php", $cookie);
$err3 = firstError($r3['content']);
chk("New Loan page loads", strlen($r3['content']) > 500);
chk("No PHP errors on New Loan page", $err3 === '', $err3);
chk("Has customer search form", strpos($r3['content'], 'newSearch') !== false || strpos($r3['content'], 'Find Customer') !== false);

// ── Step 4: Search for JOHN TEST (POST to applynewloan) ───────────────────────
echo "\n--- Step 4: Search JOHN TEST (phone 0712345678) ---\n";
$r4 = req("$base/application/applynewloan.php", $cookie, 'POST',
    'affordability%5Bprovider%5D=local&newSearch=0712345678&affordability=local');
$err4 = firstError($r4['content']);
chk("Search returns content", strlen($r4['content']) > 500);
chk("No PHP errors on search", $err4 === '', $err4);
chk("Shows JOHN TEST name", stripos($r4['content'], 'JOHN') !== false || stripos($r4['content'], 'TEST') !== false);
chk("Shows open loans warning button", strpos($r4['content'], 'btnViewOpenLoans') !== false);
chk("Does NOT show old block message", strpos($r4['content'], 'Loan application not allowed') === false);

// ── Step 5: AJAX — check open loans ──────────────────────────────────────────
echo "\n--- Step 5: AJAX check_open_loans (borrower 999) ---\n";
$r5 = req("$base/application/ajax_check_open_loans.php?borrower_id=999", $cookie);
$json5 = json_decode($r5['content'], true);
chk("Returns valid JSON", $json5 !== null, substr($r5['content'], 0, 100));
chk("Returns 2 open loans", isset($json5['count']) && $json5['count'] === 2, "count=" . ($json5['count'] ?? 'null'));
chk("No error key", !isset($json5['error']), $json5['error'] ?? '');

// ── Step 6: AJAX — mark loan 9992 as paid ────────────────────────────────────
echo "\n--- Step 6: AJAX mark_loan_paid (loan 9992) ---\n";
$r6 = req("$base/application/ajax_mark_loan_paid.php", $cookie, 'POST', 'loan_ids%5B%5D=9992');
$json6 = json_decode($r6['content'], true);
chk("Returns valid JSON", $json6 !== null, substr($r6['content'], 0, 100));
chk("success = true", isset($json6['success']) && $json6['success'] === true, json_encode($json6));
chk("Loan 9992 in processed list", in_array(9992, $json6['processed'] ?? []));

// ── Step 7: Verify DB — loan 9992 now paid ───────────────────────────────────
echo "\n--- Step 7: Verify DB state ---\n";
$link = mysqli_connect('127.0.0.1', 'root', '', 'xygbfpsg_loans');
mysqli_report(MYSQLI_REPORT_OFF);
$v = mysqli_fetch_assoc(mysqli_query($link, "SELECT status, balance FROM loan_info WHERE id=9992"));
chk("Loan 9992 status=P in DB", $v && $v['status'] === 'P', "status=" . ($v['status'] ?? 'null'));
chk("Loan 9992 balance=0 in DB", $v && (float)$v['balance'] == 0, "balance=" . ($v['balance'] ?? 'null'));

// ── Step 8: After marking paid, open loans = 1 ───────────────────────────────
echo "\n--- Step 8: AJAX check_open_loans after marking 9992 paid ---\n";
$r8 = req("$base/application/ajax_check_open_loans.php?borrower_id=999", $cookie);
$json8 = json_decode($r8['content'], true);
chk("Now returns 1 open loan", isset($json8['count']) && $json8['count'] === 1, "count=" . ($json8['count'] ?? 'null'));

// ── Step 9: JANE CLEAN has 0 open loans ──────────────────────────────────────
echo "\n--- Step 9: JANE CLEAN (borrower 998) has 0 open loans ---\n";
$r9 = req("$base/application/ajax_check_open_loans.php?borrower_id=998", $cookie);
$json9 = json_decode($r9['content'], true);
chk("JANE CLEAN returns 0 loans", isset($json9['count']) && $json9['count'] === 0, "count=" . ($json9['count'] ?? 'null'));

// ── Reset test data ───────────────────────────────────────────────────────────
echo "\n--- Resetting test data ---\n";
mysqli_query($link, "UPDATE loan_info SET balance=30000, status='', modified_date=NULL, modified_by=NULL WHERE id=9992");
mysqli_query($link, "DELETE FROM payments WHERE account='LN-TEST-9992' AND reference='ADMIN-CLEARANCE'");
mysqli_query($link, "DELETE FROM loan_statuses WHERE loan_id=9992 AND notes LIKE '%admin%'");
$reset = mysqli_fetch_assoc(mysqli_query($link, "SELECT status, balance FROM loan_info WHERE id=9992"));
chk("Loan 9992 reset to open", $reset && $reset['status'] === '' && (float)$reset['balance'] == 30000, "status='{$reset['status']}' balance={$reset['balance']}");

// ── Summary ───────────────────────────────────────────────────────────────────
echo "\n=== SUMMARY ===\n";
$total = $pass + $fail;
echo "Passed: $pass / $total\n";
if ($fail > 0) echo "Failed: $fail / $total\n";
else echo "ALL TESTS PASSED ✅\n";
