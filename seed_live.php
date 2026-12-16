<?php
/**
 * seed_live.php - Direct seed script for Grazuri LMS production DB
 * Run once, then DELETE from server.
 */
include 'config/connect.php';
mysqli_report(MYSQLI_REPORT_OFF);

$isCLI = (php_sapi_name() === 'cli');
if (!$isCLI) {
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Seed</title>"
       . "<style>body{font-family:monospace;background:#111;color:#ccc;padding:20px}"
       . ".ok{color:#2ecc71}.err{color:#e74c3c}.skip{color:#888}.hdr{color:#f39c12;font-size:1.1em}</style>"
       . "</head><body><pre>\n";
}

function p($cls, $msg) {
    global $isCLI;
    if ($isCLI) echo strtoupper($cls) . "  $msg\n";
    else        echo "<span class='$cls'>" . strtoupper($cls) . "  " . htmlspecialchars($msg) . "</span>\n";
}
function q($link, $sql, $label) {
    $r = mysqli_query($link, $sql);
    if ($r) p('ok',  "$label (" . mysqli_affected_rows($link) . " rows)");
    else    p('err', "$label => " . mysqli_error($link));
}
function hdr($msg) {
    global $isCLI;
    if ($isCLI) echo "\n=== $msg ===\n";
    else        echo "\n<span class='hdr'>=== $msg ===</span>\n";
}

// ── Show what's actually in systemset right now ───────────────────────────────
hdr("CURRENT systemset");
$r = mysqli_query($link, "SHOW COLUMNS FROM systemset");
if (!$r) { p('err', "Cannot read systemset: " . mysqli_error($link)); }
else {
    $cols = [];
    while ($row = mysqli_fetch_assoc($r)) $cols[] = $row['Field'];
    p('ok', "Columns: " . implode(', ', $cols));
    $r2 = mysqli_query($link, "SELECT * FROM systemset LIMIT 3");
    $count = 0;
    while ($row = mysqli_fetch_assoc($r2)) {
        $count++;
        p('ok', "Row $count: " . json_encode($row));
    }
    if ($count === 0) p('err', "systemset is EMPTY");
}

// ── systemset ─────────────────────────────────────────────────────────────────
hdr("systemset");
$r = mysqli_query($link, "SELECT COUNT(*) AS c FROM systemset");
$cnt = (int)mysqli_fetch_assoc($r)['c'];

if ($cnt === 0) {
    // Get actual columns so we don't guess
    $r = mysqli_query($link, "SHOW COLUMNS FROM systemset");
    $cols = [];
    while ($row = mysqli_fetch_assoc($r)) $cols[] = $row['Field'];

    $data = [
        'name'         => 'Grazuri LMS',
        'title'        => 'Grazuri LMS',
        'currency'     => 'KES ',
        'address'      => 'Nairobi, Kenya',
        'image'        => '',
        'scoring'      => '0',
        'sysid'        => '1',
        'timezone'     => 'Africa/Nairobi',
        'date_format'  => 'd/m/Y',
        'trading_name' => 'Grazuri',
        'abb'          => 'GRZ',
        'country'      => 'Kenya',
        'footer'       => 'Grazuri LMS',
    ];

    $c = []; $v = [];
    foreach ($data as $col => $val) {
        if (in_array($col, $cols)) {
            $c[] = "`$col`";
            $v[] = "'" . mysqli_real_escape_string($link, $val) . "'";
        }
    }
    q($link, "INSERT INTO systemset (" . implode(',', $c) . ") VALUES (" . implode(',', $v) . ")",
        "INSERT systemset row");
} else {
    p('skip', "systemset already has $cnt row(s) — updating nulls");
    q($link, "UPDATE systemset SET
        name     = COALESCE(NULLIF(name,''),     'Grazuri LMS'),
        title    = COALESCE(NULLIF(title,''),    'Grazuri LMS'),
        currency = COALESCE(NULLIF(currency,''), 'KES '),
        scoring  = COALESCE(scoring, 0)
        LIMIT 1", "UPDATE systemset nulls");
}

// ── loanfees ──────────────────────────────────────────────────────────────────
hdr("loanfees");
$r = mysqli_query($link, "SELECT COUNT(*) AS c FROM loanfees");
if ((int)mysqli_fetch_assoc($r)['c'] === 0) {
    // Fix AUTO_INCREMENT first
    mysqli_query($link, "ALTER TABLE loanfees MODIFY id INT NOT NULL AUTO_INCREMENT PRIMARY KEY");
    $fees = mysqli_real_escape_string($link, json_encode([
        ["name" => "Processing Fee", "percentage" => 0, "gl_code" => "40003"]
    ]));
    q($link, "INSERT INTO loanfees (loan_fees, insurance_on_total_loan) VALUES ('$fees', 0)",
        "INSERT loanfees default row");
} else {
    p('skip', "loanfees already has data");
}

// ── products ──────────────────────────────────────────────────────────────────
hdr("products");
$cfg = mysqli_real_escape_string($link, json_encode([
    "productName"           => "Standard Loan",
    "productCode"           => "SL001",
    "gl_code"               => "13006",
    "interestGlCode"        => "40001",
    "members"               => "No",
    "accountType"           => "Standard",
    "minLoanPrincipalAmount"=> 1000,
    "maxLoanPrincipalAmount"=> 500000,
    "defaultLoanInterest"   => 10,
    "minLoanDuration"       => 1,
    "maxLoanDuration"       => 24,
    "defaultLoanDuration"   => 12,
    "loanInterestMethod"    => "Flat",
    "interestPeriod"        => "Monthly",
    "loanDurationPeriod"    => "Months",
    "productPercentageFees" => [["name"=>"Processing Fee","percentage"=>0,"gl_code"=>"40003"]],
    "fixedFees"             => []
]));
q($link, "UPDATE products SET product_configuration='$cfg'
    WHERE product_configuration IS NULL OR product_configuration = ''",
    "Seed products.product_configuration");

// ── loan_settings ─────────────────────────────────────────────────────────────
hdr("loan_settings");
q($link, "UPDATE loan_settings SET
    interest_rate           = COALESCE(NULLIF(interest_rate,''),   '10'),
    minimum_loan            = COALESCE(NULLIF(minimum_loan,''),    '1000'),
    maximum_loan            = COALESCE(NULLIF(maximum_loan,''),    '500000'),
    default_duration        = COALESCE(NULLIF(default_duration,''),'12'),
    payment_cycle           = COALESCE(NULLIF(payment_cycle,''),   'Monthly'),
    interest_method         = COALESCE(NULLIF(interest_method,''), 'Flat'),
    loan_insurance          = COALESCE(NULLIF(loan_insurance,''),  '0'),
    collateral              = COALESCE(NULLIF(collateral,''),      'chkNo'),
    minimum_loan_collateral = COALESCE(NULLIF(minimum_loan_collateral,''),'0'),
    penalty_fees            = COALESCE(NULLIF(penalty_fees,''),    '0')
    LIMIT 1",
    "Seed loan_settings defaults");

// ── branches ──────────────────────────────────────────────────────────────────
hdr("branches");
$r = mysqli_query($link, "SELECT COUNT(*) AS c FROM branches");
if ((int)mysqli_fetch_assoc($r)['c'] === 0) {
    q($link, "INSERT INTO branches (name, code, status) VALUES ('Head Office','HQ','Active')",
        "INSERT default branch");
} else { p('skip', "branches already has data"); }

// ── user ──────────────────────────────────────────────────────────────────────
hdr("user");
q($link, "UPDATE user SET userid = id WHERE userid IS NULL OR userid = 0",
    "Sync user.userid");

// Check if any users exist
$r = mysqli_query($link, "SELECT COUNT(*) AS c FROM user");
$userCount = (int)mysqli_fetch_assoc($r)['c'];
if ($userCount === 0) {
    // Get actual columns
    $userCols = [];
    $cr = mysqli_query($link, "SHOW COLUMNS FROM user");
    while ($row = mysqli_fetch_assoc($cr)) $userCols[] = $row['Field'];
    p('err', "NO USERS IN DB! Columns: " . implode(', ', $userCols));
    p('err', "Create a user via phpMyAdmin or your hosting panel.");
} else {
    // Show all users so admin can verify
    $r2 = mysqli_query($link, "SELECT id, name, email, role FROM user LIMIT 5");
    while ($u = mysqli_fetch_assoc($r2)) {
        p('ok', "User: id={$u['id']} name={$u['name']} email={$u['email']} role={$u['role']}");
    }
}

// ── Final check ───────────────────────────────────────────────────────────────
hdr("FINAL CHECK — systemset");
$r = mysqli_query($link, "SELECT * FROM systemset LIMIT 1");
if (!$r) {
    p('err', "SELECT failed: " . mysqli_error($link));
} else {
    $row = mysqli_fetch_assoc($r);
    if ($row) {
        p('ok', "name='"  . ($row['name']  ?? 'NULL') . "'");
        p('ok', "title='" . ($row['title'] ?? 'NULL') . "'");
        p('ok', "Data Not Found alert should be GONE now.");
    } else {
        p('err', "Still empty after seeding — check ERR lines above.");
    }
}

if (!$isCLI) echo "\n<span class='err'>*** DELETE seed_live.php from the server now. ***</span>\n</pre></body></html>";
