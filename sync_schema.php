<?php
/**
 * ============================================================
 *  SCHEMA SYNC — Haven Grazuri Loan System
 * ============================================================
 *  Compares local DB schema with production and adds any
 *  missing columns to production tables.
 *
 *  Visit: https://grazuri.uzuriapps.xyz/sync_schema.php
 *  Or run: php sync_schema.php  (from site root)
 *
 *  ⚠  DELETE THIS FILE after running.
 * ============================================================
 */

define('SYNC_RUNNING', true);
error_reporting(E_ALL);
ini_set('display_errors', 1);

$isCLI = (PHP_SAPI === 'cli');

function out($msg, $type = 'info') {
    global $isCLI;
    if ($isCLI) {
        $icons = ['ok'=>'✓','err'=>'✗','info'=>'·','head'=>'══','warn'=>'⚠'];
        echo ($icons[$type] ?? '·') . "  $msg\n";
    } else {
        $colors = ['ok'=>'#2ecc71','err'=>'#e74c3c','info'=>'#3498db','head'=>'#8e44ad','warn'=>'#f39c12'];
        $icons  = ['ok'=>'✓','err'=>'✗','info'=>'→','head'=>'▶','warn'=>'⚠'];
        echo "<li style='color:" . ($colors[$type]??'#555') . ";margin:2px 0;'><b>" . ($icons[$type]??'·') . "</b> " . htmlspecialchars($msg) . "</li>\n";
    }
}

if (!$isCLI) {
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Schema Sync</title>
    <style>body{font-family:monospace;background:#1a1a2e;color:#eee;padding:30px;}
    ul{list-style:none;padding:0;} h2{color:#a29bfe;} .box{background:#16213e;border-radius:8px;padding:20px;max-width:800px;}
    .btn{display:inline-block;margin-top:16px;padding:10px 24px;background:#6c5ce7;color:#fff;border-radius:6px;text-decoration:none;font-weight:bold;}
    .btn-red{background:#d63031;}
    </style></head><body><div class='box'><h2>🔧 Schema Sync — Local → Production</h2><ul>\n";
}

require_once __DIR__ . '/config/connect.php';

// Tables to sync
$tables = [
    'loan_info', 'borrowers', 'payments', 'pay_schedule',
    'loan_fees', 'loan_guarantors', 'loan_statuses', 'borrowers_salaries',
    'products', 'systemset', 'bank_accounts', 'gl_codes',
];

$totalAdded = 0;
$totalSkipped = 0;
$errors = [];

foreach ($tables as $table) {
    // Check table exists
    $exists = mysqli_query($link, "SHOW TABLES LIKE '$table'");
    if (mysqli_num_rows($exists) === 0) {
        out("Table '$table' does not exist — skipping", 'warn');
        continue;
    }

    // Get current columns
    $colsResult = mysqli_query($link, "DESCRIBE `$table`");
    if (!$colsResult) {
        out("Could not describe '$table': " . mysqli_error($link), 'err');
        continue;
    }

    $existingCols = [];
    while ($row = mysqli_fetch_assoc($colsResult)) {
        $existingCols[$row['Field']] = $row;
    }

    // Define expected columns per table (from local schema)
    $expected = getExpectedColumns($table);
    if (empty($expected)) {
        out("No schema definition for '$table' — skipping", 'info');
        continue;
    }

    $added = 0;
    foreach ($expected as $colName => $colDef) {
        if (isset($existingCols[$colName])) {
            $totalSkipped++;
            continue; // already exists
        }

        // Add the missing column
        $sql = "ALTER TABLE `$table` ADD COLUMN `$colName` $colDef";
        $result = mysqli_query($link, $sql);
        if ($result) {
            out("Added '$colName' to '$table'", 'ok');
            $added++;
            $totalAdded++;
        } else {
            $err = "Failed to add '$colName' to '$table': " . mysqli_error($link);
            out($err, 'err');
            $errors[] = $err;
        }
    }

    if ($added === 0) {
        out("'$table' — all columns present (" . count($existingCols) . " cols)", 'ok');
    } else {
        out("'$table' — added $added column(s)", 'ok');
    }
}

out('', 'info');
out("═══════════════════════════════════════════════", 'head');
out("SYNC COMPLETE: $totalAdded column(s) added, $totalSkipped already existed", 'head');
if (!empty($errors)) {
    out(count($errors) . " error(s) — see above", 'err');
}
out("═══════════════════════════════════════════════", 'head');

if (!$isCLI) {
    echo "</ul>";
    echo "<a class='btn' href='seed_test_loan.php'>→ Run Seed Script</a>&nbsp;";
    echo "<a class='btn btn-red' href='?cleanup=1'>🗑 Delete this file</a>";
    if (isset($_GET['cleanup'])) { unlink(__FILE__); echo "<p style='color:#00b894;margin-top:16px;'><b>✓ sync_schema.php deleted.</b></p>"; }
    echo "</div></body></html>";
}

// ── Column definitions (type + default) ──────────────────────────────────────
function getExpectedColumns($table) {
    $schemas = [

        'loan_info' => [
            'amount_todisburse'          => "double(16,2) NOT NULL DEFAULT '0.00'",
            'amount_intrestatuodeducted' => "double(16,2) NOT NULL DEFAULT '0.00'",
            'bureauAccountType'          => "varchar(200) NOT NULL DEFAULT ''",
            'contract'                   => "varchar(50) DEFAULT NULL",
            'Resch'                      => "tinyint(1) DEFAULT '0'",
            'total_repayable'            => "decimal(15,2) DEFAULT '0.00'",
            'monthly_instalment'         => "decimal(15,2) DEFAULT '0.00'",
            'added_by'                   => "int(11) DEFAULT NULL",
            'tid'                        => "varchar(50) DEFAULT NULL",
            'loan_type'                  => "varchar(50) DEFAULT 'Term'",
            'pay_type'                   => "varchar(30) DEFAULT 'Instalment'",
            'grace_period'               => "int(11) DEFAULT '0'",
            'processing_fee'             => "decimal(15,2) DEFAULT '0.00'",
            'insurance_fee'              => "decimal(15,2) DEFAULT '0.00'",
            'approved_by'                => "int(11) DEFAULT NULL",
            'approved_date'              => "datetime DEFAULT NULL",
            'purpose'                    => "text DEFAULT NULL",
            'notes'                      => "text DEFAULT NULL",
        ],

        'borrowers' => [
            'city'               => "varchar(100) DEFAULT NULL",
            'state'              => "varchar(100) DEFAULT NULL",
            'zip'                => "varchar(20) DEFAULT NULL",
            'credit_score'       => "varchar(25) DEFAULT NULL",
            'employment_status'  => "varchar(25) DEFAULT NULL",
            'telephone'          => "varchar(30) DEFAULT NULL",
            'marital'            => "varchar(30) DEFAULT NULL",
            'marriageType'       => "varchar(50) DEFAULT NULL",
            'nationality'        => "varchar(50) DEFAULT NULL",
            'ownershipType'      => "varchar(10) DEFAULT NULL",
            'title'              => "varchar(20) DEFAULT NULL",
            'middlename'         => "varchar(100) DEFAULT NULL",
            'comment'            => "text DEFAULT NULL",
            'district'           => "varchar(100) DEFAULT NULL",
            'added_by'           => "int(11) DEFAULT NULL",
            'branch'             => "int(11) DEFAULT NULL",
            'date_time'          => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP",
        ],

        'payments' => [
            'tx_id'   => "varchar(30) DEFAULT NULL",
            'status'  => "varchar(10) DEFAULT NULL",
        ],

        'pay_schedule' => [
            'payment_tx_id' => "varchar(30) DEFAULT NULL",
            'due_date'      => "date DEFAULT NULL",
        ],

        'loan_fees' => [
            'gl_code' => "varchar(30) DEFAULT NULL",
            'status'  => "varchar(20) DEFAULT 'UNPAID'",
        ],

        'loan_guarantors' => [
            'id_number'    => "varchar(50) DEFAULT NULL",
            'added_on'     => "datetime DEFAULT NULL",
            'guarantor_id' => "int(11) NOT NULL DEFAULT '0'",
            'status'       => "varchar(50) DEFAULT NULL",
            'remarks'      => "varchar(50) DEFAULT NULL",
        ],

        'loan_statuses' => [
            'added_date' => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP",
            'loan'       => "int(11) DEFAULT NULL",
            'reason'     => "varchar(100) DEFAULT NULL",
        ],

        'borrowers_salaries' => [
            'compuscan' => "decimal(15,2) DEFAULT '0.00'",
            'cdas'      => "decimal(15,2) DEFAULT '0.00'",
        ],
    ];

    return $schemas[$table] ?? [];
}
