<?php
/**
 * fix_seed_data.php
 * Seeds loanfees and products with the minimum data needed for newloans.php to render.
 * Safe to run multiple times.
 */
$link = mysqli_connect('127.0.0.1', 'root', '', 'xygbfpsg_loans');
if (!$link) die("Cannot connect: " . mysqli_connect_error() . "\n");
mysqli_report(MYSQLI_REPORT_OFF);

// ── 1. loanfees ───────────────────────────────────────────────────────────────
$r = mysqli_query($link, "SELECT COUNT(*) AS c FROM loanfees");
if ((int)mysqli_fetch_assoc($r)['c'] === 0) {
    $defaultFees = json_encode([
        ["name" => "Processing Fee", "percentage" => 0, "gl_code" => "40003"]
    ]);
    $escapedFees = mysqli_real_escape_string($link, $defaultFees);
    $ok = mysqli_query($link,
        "INSERT INTO loanfees (loan_fees, insurance_on_total_loan)
         VALUES ('$escapedFees', 0)");
    echo ($ok ? "SEEDED" : "ERR   ") . ": loanfees\n";
} else {
    echo "SKIP  : loanfees (already has data)\n";
}

// ── 2. products — set product_configuration where it is NULL/empty ────────────
$defaultConfig = json_encode([
    "productName"              => "Standard Loan",
    "productCode"              => "SL001",
    "gl_code"                  => "13006",
    "interestGlCode"           => "40001",
    "members"                  => "No",
    "accountType"              => "Standard",
    "minLoanPrincipalAmount"   => 1000,
    "maxLoanPrincipalAmount"   => 500000,
    "defaultLoanInterest"      => 10,
    "minLoanDuration"          => 1,
    "maxLoanDuration"          => 24,
    "defaultLoanDuration"      => 12,
    "loanInterestMethod"       => "Flat",
    "interestPeriod"           => "Monthly",
    "loanDurationPeriod"       => "Months",
    "productPercentageFees"    => [
        ["name" => "Processing Fee", "percentage" => 0, "gl_code" => "40003"]
    ]
]);

$escaped = mysqli_real_escape_string($link, $defaultConfig);
$ok = mysqli_query($link,
    "UPDATE products
     SET product_configuration = '$escaped',
         product_id = id
     WHERE product_configuration IS NULL OR product_configuration = ''");
echo ($ok ? "UPDATED " . mysqli_affected_rows($link) . " row(s)" : "ERR   " . mysqli_error($link)) . ": products.product_configuration\n";

// Also make sure product_id is set for all rows
mysqli_query($link, "UPDATE products SET product_id = id WHERE product_id = 0 OR product_id IS NULL");
echo "UPDATED: products.product_id sync\n";

// ── 3. loan_settings — fill empty columns ─────────────────────────────────────
$ok = mysqli_query($link,
    "UPDATE loan_settings SET
        interest_rate            = IFNULL(NULLIF(interest_rate,''), '10'),
        minimum_loan             = IFNULL(NULLIF(minimum_loan,''), '1000'),
        maximum_loan             = IFNULL(NULLIF(maximum_loan,''), '500000'),
        default_duration         = IFNULL(NULLIF(default_duration,''), '12'),
        payment_cycle            = IFNULL(NULLIF(payment_cycle,''), 'Monthly'),
        interest_method          = IFNULL(NULLIF(interest_method,''), 'Flat'),
        loan_insurance           = IFNULL(NULLIF(loan_insurance,''), '0'),
        collateral               = IFNULL(NULLIF(collateral,''), 'chkNo'),
        minimum_loan_collateral  = IFNULL(NULLIF(minimum_loan_collateral,''), '0'),
        penalty_fees             = IFNULL(NULLIF(penalty_fees,''), '0')
     WHERE id = 1");
echo ($ok ? "UPDATED" : "ERR   " . mysqli_error($link)) . ": loan_settings defaults\n";

echo "\nDone. Reload newloans.php\n";
