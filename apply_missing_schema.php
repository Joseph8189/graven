<?php
/**
 * Local Database Schema Sync Agent
 * Dynamically parses database/init_setup.sql, compares it against the local live schema,
 * and automatically applies all missing tables and missing columns.
 */

// Define paths
$root_dir = __DIR__;
$connect_file = $root_dir . '/config/connect.php';
$ref_sql_file = $root_dir . '/database/init_setup.sql';

// Check if run in CLI or Browser
$is_cli = (php_sapi_name() === 'cli');

if (!$is_cli) {
    echo "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'><title>Database Schema Sync Agent</title>";
    echo "<link href='https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&family=JetBrains+Mono:wght@400;500&display=swap' rel='stylesheet'>";
    echo "<style>
        body { background-color: #0b0f19; color: #f8fafc; font-family: 'Plus Jakarta Sans', sans-serif; padding: 40px; }
        .container { max-width: 1000px; margin: 0 auto; background: #131b2e; border: 1px solid #334155; border-radius: 12px; padding: 30px; box-shadow: 0 10px 25px rgba(0,0,0,0.5); }
        h1 { font-size: 24px; font-weight: 700; margin-bottom: 20px; border-bottom: 1px solid #334155; padding-bottom: 15px; }
        .log-entry { margin-bottom: 8px; font-family: 'JetBrains Mono', monospace; font-size: 13px; padding: 8px 12px; border-radius: 6px; }
        .ok { background: rgba(16, 185, 129, 0.1); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.2); }
        .err { background: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.2); }
        .info { background: rgba(14, 165, 233, 0.1); color: #38bdf8; border: 1px solid rgba(14, 165, 233, 0.2); }
        .summary { margin-top: 25px; padding: 20px; background: #1e293b; border-radius: 8px; border: 1px solid #334155; }
        .summary h3 { margin-bottom: 10px; font-size: 18px; }
        .btn-back { display: inline-block; margin-top: 20px; background: #8b5cf6; color: white; padding: 10px 20px; text-decoration: none; border-radius: 6px; font-weight: 600; font-size: 14px; }
    </style></head><body><div class='container'>";
}

function log_message($msg, $type = 'info') {
    global $is_cli;
    if ($is_cli) {
        $prefix = "[INFO]";
        if ($type === 'ok') $prefix = "[OK]";
        if ($type === 'err') $prefix = "[ERR]";
        echo "$prefix $msg\n";
    } else {
        $class = $type;
        echo "<div class='log-entry $class'>" . htmlspecialchars($msg) . "</div>";
        flush();
    }
}

log_message("Starting Local Database Schema Sync Agent...");

// 1. Establish Database Connection
$link = null;
if (file_exists($connect_file)) {
    @include $connect_file;
}

if (!isset($link) || !$link || !($link instanceof mysqli)) {
    $link = @mysqli_connect('127.0.0.1', 'root', '', 'xygbfpsg_loans');
}

if (!$link) {
    $err = mysqli_connect_error() ?: "Unable to establish MySQL connection.";
    log_message("Database connection failed: $err", 'err');
    if (!$is_cli) echo "</div></body></html>";
    exit(1);
}

mysqli_report(MYSQLI_REPORT_OFF);
log_message("Connected to local database successfully.", 'ok');

// 2. Parse Expected Schema
$expected_schema = [];
$raw_create_queries = [];

if (!file_exists($ref_sql_file)) {
    log_message("Reference schema file not found at " . $ref_sql_file, 'err');
    if (!$is_cli) echo "</div></body></html>";
    exit(1);
}

$sql_content = file_get_contents($ref_sql_file);
$sql_content = preg_replace('!/\*.*?\*/!s', '', $sql_content);
$lines = explode("\n", $sql_content);
$current_table = null;
$current_create_query = "";

foreach ($lines as $line) {
    $trimmed_line = trim($line);
    if ($trimmed_line === '' || strpos($trimmed_line, '--') === 0 || strpos($trimmed_line, '#') === 0) {
        continue;
    }

    if (preg_match('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`([a-zA-Z0-9_]+)`/i', $trimmed_line, $matches)) {
        $current_table = $matches[1];
        $expected_schema[$current_table] = [];
        $current_create_query = $line . "\n";
        continue;
    }

    if ($current_table && (strpos($trimmed_line, ')') === 0 || preg_match('/^\s*\)\s*(?:ENGINE|CHARSET|COLLATE|AUTO_INCREMENT)/i', $trimmed_line))) {
        $current_create_query .= $line;
        $raw_create_queries[$current_table] = trim($current_create_query);
        $current_table = null;
        continue;
    }

    if ($current_table) {
        $current_create_query .= $line . "\n";
        if (preg_match('/^(?:PRIMARY\s+KEY|KEY|UNIQUE\s+KEY|CONSTRAINT|FULLTEXT\s+KEY|SPATIAL\s+KEY|INDEX|FOREIGN\s+KEY)/i', $trimmed_line)) {
            continue;
        }

        if (preg_match('/^`([a-zA-Z0-9_]+)`\s+([a-zA-Z0-9_\(\)\s\',.]+)/i', $trimmed_line, $col_matches)) {
            $col_name = $col_matches[1];
            $col_def = trim($col_matches[2]);
            $col_def = rtrim($col_def, ',');

            $expected_schema[$current_table][$col_name] = [
                'full_definition' => $col_def,
                'raw_line' => $trimmed_line
            ];
        }
    }
}
log_message("Parsed reference schema: Found " . count($expected_schema) . " tables.", 'ok');

// 3. Fetch Actual Schema
$actual_schema = [];
$tables_res = mysqli_query($link, "SHOW TABLES");
if ($tables_res) {
    while ($row = mysqli_fetch_row($tables_res)) {
        $table_name = $row[0];
        $actual_schema[$table_name] = [];

        $columns_res = mysqli_query($link, "DESCRIBE `$table_name`");
        if ($columns_res) {
            while ($col = mysqli_fetch_assoc($columns_res)) {
                $col_name = $col['Field'];
                // Use lowercase keys to enable case-insensitive column comparison
                $actual_schema[$table_name][strtolower($col_name)] = true;
            }
        }
    }
}
log_message("Fetched actual database: Found " . count($actual_schema) . " existing tables.", 'ok');

// 4. Execute migrations
$tables_created = 0;
$tables_failed = 0;
$columns_added = 0;
$columns_failed = 0;

log_message("Checking and creating missing tables...");
foreach ($expected_schema as $table => $cols) {
    if (!isset($actual_schema[$table])) {
        log_message("Creating missing table `$table`...", 'info');
        if (isset($raw_create_queries[$table])) {
            $q = $raw_create_queries[$table];
            
            // Clean up invalid BLOB/TEXT defaults in CREATE TABLE
            $q = preg_replace('/(blob|text)\s+not\s+null\s+default\s+[\'"][^\'"]*[\'"]/i', '$1 NOT NULL', $q);
            $q = preg_replace('/(blob|text)\s+default\s+[\'"][^\'"]*[\'"]/i', '$1', $q);
            
            $res = mysqli_query($link, $q);
            if ($res) {
                log_message("Successfully created table `$table`.", 'ok');
                $tables_created++;
                // Mark table as existing now so we don't try to add columns separately
                $actual_schema[$table] = [];
                foreach ($cols as $col_name => $c_meta) {
                    $actual_schema[$table][strtolower($col_name)] = true;
                }
            } else {
                $err = mysqli_error($link);
                log_message("Failed to create table `$table`: $err", 'err');
                $tables_failed++;
            }
        } else {
            log_message("Could not find CREATE SQL statement for `$table`.", 'err');
            $tables_failed++;
        }
    }
}

log_message("Checking and adding missing columns to existing tables...");
foreach ($expected_schema as $table => $cols) {
    // Only verify columns if the table existed BEFORE this run or was successfully created
    if (isset($actual_schema[$table])) {
        foreach ($cols as $col_name => $col_meta) {
            $lower_col = strtolower($col_name);
            if (!isset($actual_schema[$table][$lower_col])) {
                log_message("Adding missing column `$col_name` to table `$table`...", 'info');
                
                $clean_raw_line = rtrim(trim($col_meta['raw_line']), ',');
                
                // Clean up invalid BLOB/TEXT defaults for ALTER TABLE compatibility
                if (preg_match('/blob|text/i', $clean_raw_line)) {
                    $clean_raw_line = preg_replace('/not\s+null\s+default\s+[\'"][^\'"]*[\'"]/i', 'NOT NULL', $clean_raw_line);
                    $clean_raw_line = preg_replace('/default\s+[\'"][^\'"]*[\'"]/i', '', $clean_raw_line);
                }
                
                $alter_sql = "ALTER TABLE `$table` ADD COLUMN $clean_raw_line;";
                
                $res = mysqli_query($link, $alter_sql);
                if ($res) {
                    log_message("Successfully added column `$table.$col_name`.", 'ok');
                    $columns_added++;
                } else {
                    $err = mysqli_error($link);
                    log_message("Failed to add column `$table.$col_name`: $err", 'err');
                    $columns_failed++;
                }
            }
        }
    }
}

// 5. Final report
log_message("Schema synchronization process completed.");

if ($is_cli) {
    echo "\n============================================\n";
    echo " SYNCHRONIZATION RESULTS SUMMARY\n";
    echo "============================================\n";
    echo "  - Missing Tables Created: $tables_created\n";
    echo "  - Missing Tables Failed:  $tables_failed\n";
    echo "  - Missing Columns Added:  $columns_added\n";
    echo "  - Missing Columns Failed:  $columns_failed\n";
    echo "============================================\n\n";
} else {
    echo "<div class='summary'>";
    echo "<h3>Synchronization Results Summary</h3>";
    echo "<ul>";
    echo "<li><strong>Missing Tables Created:</strong> $tables_created (Failed: $tables_failed)</li>";
    echo "<li><strong>Missing Columns Added:</strong> $columns_added (Failed: $columns_failed)</li>";
    echo "</ul>";
    if ($tables_failed == 0 && $columns_failed == 0) {
        echo "<p style='color: #34d399; font-weight: 600; margin-top: 10px;'>✓ All database tables and columns are now 100% up to date with the reference schema!</p>";
    } else {
        echo "<p style='color: #f87171; font-weight: 600; margin-top: 10px;'>⚠️ Some operations failed. Please check the logs above for specific database errors.</p>";
    }
    echo "</div>";
    echo "<a href='check_missing_schema.php' class='btn-back'>← Return to Schema Audit Dashboard</a>";
    echo "</div></body></html>";
}
