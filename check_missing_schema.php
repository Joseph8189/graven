<?php
/**
 * Local Database Schema Integrity Auditor
 * Compare local live database schema against the standard reference database/init_setup.sql.
 * Supports beautiful Interactive Web Dashboard & clean CLI text report.
 */

// Define paths
$root_dir = __DIR__;
$connect_file = $root_dir . '/config/connect.php';
$ref_sql_file = $root_dir . '/database/init_setup.sql';

// Check if run in CLI or Browser
$is_cli = (php_sapi_name() === 'cli');

// 1. Establish Database Connection
$link = null;
$db_error = null;
$db_name = 'unknown';

if (file_exists($connect_file)) {
    // We suppress warnings because connect.php might establish connection directly
    @include $connect_file;
}

if (!isset($link) || !$link || !($link instanceof mysqli)) {
    // Attempt standard connection defaults for local dev
    $link = @mysqli_connect('127.0.0.1', 'root', '', 'xygbfpsg_loans');
    $db_name = 'xygbfpsg_loans';
} else {
    // Extract DB name from mysqli connection object if possible
    $db_name_res = mysqli_query($link, "SELECT DATABASE()");
    if ($db_name_res) {
        $db_name_row = mysqli_fetch_row($db_name_res);
        $db_name = $db_name_row[0];
    }
}

if (!$link) {
    $db_error = mysqli_connect_error() ?: "Unable to establish MySQL connection.";
}

// 2. Parse expected schema from init_setup.sql
$expected_schema = [];
$parse_error = null;
$raw_create_queries = []; // Holds the raw CREATE TABLE queries for missing tables

if (!file_exists($ref_sql_file)) {
    $parse_error = "Reference schema file not found at " . $ref_sql_file;
} else {
    $sql_content = file_get_contents($ref_sql_file);
    // Strip multi-line comments
    $sql_content = preg_replace('!/\*.*?\*/!s', '', $sql_content);
    
    $lines = explode("\n", $sql_content);
    $current_table = null;
    $current_create_query = "";

    foreach ($lines as $line) {
        $trimmed_line = trim($line);
        
        // Skip empty lines and single line comments
        if ($trimmed_line === '' || strpos($trimmed_line, '--') === 0 || strpos($trimmed_line, '#') === 0) {
            continue;
        }

        // Check for CREATE TABLE start
        if (preg_match('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`([a-zA-Z0-9_]+)`/i', $trimmed_line, $matches)) {
            $current_table = $matches[1];
            $expected_schema[$current_table] = [];
            $current_create_query = $line . "\n";
            continue;
        }

        // Check for end of CREATE TABLE definition
        if ($current_table && (strpos($trimmed_line, ')') === 0 || preg_match('/^\s*\)\s*(?:ENGINE|CHARSET|COLLATE|AUTO_INCREMENT)/i', $trimmed_line))) {
            $current_create_query .= $line;
            $raw_create_queries[$current_table] = trim($current_create_query);
            $current_table = null;
            continue;
        }

        if ($current_table) {
            $current_create_query .= $line . "\n";

            // Skip keys, primary keys, and constraints when extracting columns
            if (preg_match('/^(?:PRIMARY\s+KEY|KEY|UNIQUE\s+KEY|CONSTRAINT|FULLTEXT\s+KEY|SPATIAL\s+KEY|INDEX|FOREIGN\s+KEY)/i', $trimmed_line)) {
                continue;
            }

            // Match column definitions like: `id` int(11) NOT NULL,
            if (preg_match('/^`([a-zA-Z0-9_]+)`\s+([a-zA-Z0-9_\(\)\s\',.]+)/i', $trimmed_line, $col_matches)) {
                $col_name = $col_matches[1];
                $col_def = trim($col_matches[2]);
                $col_def = rtrim($col_def, ',');

                // Extract core data type (e.g., varchar(200) or int(11) or double(16,2))
                $col_type = '';
                if (preg_match('/^([a-zA-Z0-9_]+(?:\([^\)]+\))?)/i', $col_def, $type_matches)) {
                    $col_type = $type_matches[1];
                }

                $expected_schema[$current_table][$col_name] = [
                    'type' => $col_type,
                    'full_definition' => $col_def,
                    'raw_line' => $trimmed_line
                ];
            }
        }
    }
}

// 3. Normalize type comparator to avoid false positive matches on (11) display widths or floats
function normalize_db_type($type) {
    $type = strtolower(trim($type));
    // Remove numeric widths: e.g. int(11) -> int, tinyint(4) -> tinyint, bigint(20) -> bigint
    $type = preg_replace('/^(int|tinyint|smallint|mediumint|bigint)\(\d+\)/', '$1', $type);
    // Remove float/double widths: e.g. double(16,2) -> double, decimal(15,2) -> decimal
    $type = preg_replace('/^(double|float|decimal)\(\d+,\d+\)/', '$1', $type);
    if ($type === 'integer') $type = 'int';
    return $type;
}

// 4. Retrieve Actual Schema
$actual_schema = [];
if ($link) {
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
                    $actual_schema[$table_name][strtolower($col_name)] = [
                        'original_name' => $col_name,
                        'type' => strtolower($col['Type']),
                        'null' => $col['Null'],
                        'key' => $col['Key'],
                        'default' => $col['Default'],
                        'extra' => $col['Extra']
                    ];
                }
            }
        }
    }
}

// 5. Compare schemas
$missing_tables = [];
$missing_columns = [];
$type_mismatches = [];
$additional_tables = [];
$additional_columns = [];
$verified_tables = [];

if ($link && empty($parse_error)) {
    // Audit Expected Schema against Actual Local
    foreach ($expected_schema as $table => $cols) {
        if (!isset($actual_schema[$table])) {
            $missing_tables[$table] = [
                'columns_count' => count($cols),
                'create_sql' => isset($raw_create_queries[$table]) ? $raw_create_queries[$table] : ''
            ];
            continue;
        }

        $table_has_issue = false;
        $table_missing_cols = [];
        $table_mismatches = [];

        foreach ($cols as $col_name => $col_meta) {
            $lower_col = strtolower($col_name);
            if (!isset($actual_schema[$table][$lower_col])) {
                $table_has_issue = true;
                
                // Formulate direct ALTER TABLE statement to add this column
                $clean_raw_line = rtrim(trim($col_meta['raw_line']), ',');
                // Clean up invalid BLOB/TEXT defaults for compatibility
                if (preg_match('/blob|text/i', $clean_raw_line)) {
                    $clean_raw_line = preg_replace('/not\s+null\s+default\s+[\'"][^\'"]*[\'"]/i', 'NOT NULL', $clean_raw_line);
                    $clean_raw_line = preg_replace('/default\s+[\'"][^\'"]*[\'"]/i', '', $clean_raw_line);
                }
                
                $alter_sql = "ALTER TABLE `$table` ADD COLUMN $clean_raw_line;";

                $table_missing_cols[$col_name] = [
                    'expected_type' => $col_meta['type'],
                    'full_definition' => $col_meta['full_definition'],
                    'alter_sql' => $alter_sql
                ];
            } else {
                // Check if types match (after normalization)
                $exp_norm = normalize_db_type($col_meta['type']);
                $act_norm = normalize_db_type($actual_schema[$table][$lower_col]['type']);
                
                if ($exp_norm !== $act_norm) {
                    $table_has_issue = true;
                    
                    // Formulate ALTER TABLE to update type
                    $clean_raw_line = rtrim(trim($col_meta['raw_line']), ',');
                    // Convert "ADD COLUMN" style definition to "MODIFY COLUMN"
                    $modify_def = preg_replace('/^`' . preg_quote($col_name, '/') . '`/', '', $clean_raw_line);
                    
                    // Clean up invalid BLOB/TEXT defaults for compatibility
                    if (preg_match('/blob|text/i', $modify_def)) {
                        $modify_def = preg_replace('/not\s+null\s+default\s+[\'"][^\'"]*[\'"]/i', 'NOT NULL', $modify_def);
                        $modify_def = preg_replace('/default\s+[\'"][^\'"]*[\'"]/i', '', $modify_def);
                    }
                    
                    $alter_sql = "ALTER TABLE `$table` MODIFY COLUMN `$col_name` " . trim($modify_def) . ";";

                    $table_mismatches[$col_name] = [
                        'expected_type' => $col_meta['type'],
                        'actual_type' => $actual_schema[$table][$lower_col]['type'],
                        'alter_sql' => $alter_sql
                    ];
                }
            }
        }

        if (!empty($table_missing_cols)) {
            $missing_columns[$table] = $table_missing_cols;
        }

        if (!empty($table_mismatches)) {
            $type_mismatches[$table] = $table_mismatches;
        }

        if (!$table_has_issue) {
            $verified_tables[$table] = [
                'columns_count' => count($cols)
            ];
        }
    }

    // Audit Actual Local for Additional tables/columns
    foreach ($actual_schema as $table => $cols) {
        if (!isset($expected_schema[$table])) {
            $additional_tables[$table] = [
                'columns_count' => count($cols)
            ];
            continue;
        }

        // Convert expected keys to lowercase for additional columns check
        $expected_cols_lower = array_change_key_case($expected_schema[$table], CASE_LOWER);

        foreach ($cols as $lower_col => $col_meta) {
            if (!isset($expected_cols_lower[$lower_col])) {
                $additional_columns[$table][$col_meta['original_name']] = [
                    'type' => $col_meta['type']
                ];
            }
        }
    }
}

// 6. Build the Auto-Fix Script aggregation
$all_fix_sql = "";
if (!empty($missing_tables)) {
    $all_fix_sql .= "-- ==========================================\n";
    $all_fix_sql .= "-- CREATE MISSING TABLES\n";
    $all_fix_sql .= "-- ==========================================\n\n";
    foreach ($missing_tables as $tbl => $info) {
        $all_fix_sql .= $info['create_sql'] . ";\n\n";
    }
}
if (!empty($missing_columns)) {
    $all_fix_sql .= "-- ==========================================\n";
    $all_fix_sql .= "-- ADD MISSING COLUMNS\n";
    $all_fix_sql .= "-- ==========================================\n\n";
    foreach ($missing_columns as $tbl => $cols) {
        foreach ($cols as $c_name => $c_info) {
            $all_fix_sql .= $c_info['alter_sql'] . "\n";
        }
        $all_fix_sql .= "\n";
    }
}
if (!empty($type_mismatches)) {
    $all_fix_sql .= "-- ==========================================\n";
    $all_fix_sql .= "-- MODIFY MISMATCHED COLUMN TYPES (WARNINGS)\n";
    $all_fix_sql .= "-- ==========================================\n\n";
    foreach ($type_mismatches as $tbl => $cols) {
        foreach ($cols as $c_name => $c_info) {
            $all_fix_sql .= $c_info['alter_sql'] . "\n";
        }
        $all_fix_sql .= "\n";
    }
}

// ----------------------------------------------------
// CLI REPRESENTATION
// ----------------------------------------------------
if ($is_cli) {
    if ($db_error) {
        echo "=========================================================\n";
        echo "CRITICAL ERROR: DATABASE CONNECTION FAILED\n";
        echo "=========================================================\n";
        echo $db_error . "\n\n";
        exit(1);
    }
    
    if ($parse_error) {
        echo "=========================================================\n";
        echo "CRITICAL ERROR: SCHEMA PARSE FAILED\n";
        echo "=========================================================\n";
        echo $parse_error . "\n\n";
        exit(1);
    }

    echo "=========================================================\n";
    echo " LOCAL DATABASE SCHEMA AUDIT REPORT\n";
    echo " Database: $db_name | Reference: " . basename($ref_sql_file) . "\n";
    echo "=========================================================\n\n";

    // Summary Metrics
    echo "Summary Metrics:\n";
    echo "  - Missing Tables:  " . count($missing_tables) . "\n";
    echo "  - Missing Columns: " . array_reduce($missing_columns, function($carry, $item) { return $carry + count($item); }, 0) . " in " . count($missing_columns) . " tables\n";
    echo "  - Type Mismatches: " . array_reduce($type_mismatches, function($carry, $item) { return $carry + count($item); }, 0) . " in " . count($type_mismatches) . " tables\n";
    echo "  - Verified Tables: " . count($verified_tables) . " (fully match reference)\n";
    echo "  - Extra Tables:    " . count($additional_tables) . " (locally defined extra)\n\n";

    if (!empty($missing_tables)) {
        echo "---------------------------------------------------------\n";
        echo "!!! MISSING TABLES (" . count($missing_tables) . ")\n";
        echo "---------------------------------------------------------\n";
        foreach ($missing_tables as $tbl => $info) {
            echo "  [MISSING] Table: `$tbl` (Requires {$info['columns_count']} columns)\n";
        }
        echo "\n";
    }

    if (!empty($missing_columns)) {
        echo "---------------------------------------------------------\n";
        echo "!!! MISSING COLUMNS (" . array_reduce($missing_columns, function($carry, $item) { return $carry + count($item); }, 0) . ")\n";
        echo "---------------------------------------------------------\n";
        foreach ($missing_columns as $tbl => $cols) {
            echo "  Table `$tbl` is missing columns:\n";
            foreach ($cols as $col => $info) {
                echo "    - `$col` (Expected Type: {$info['expected_type']})\n";
            }
        }
        echo "\n";
    }

    if (!empty($type_mismatches)) {
        echo "---------------------------------------------------------\n";
        echo "??? TYPE MISMATCHES / WARNINGS (" . array_reduce($type_mismatches, function($carry, $item) { return $carry + count($item); }, 0) . ")\n";
        echo "---------------------------------------------------------\n";
        foreach ($type_mismatches as $tbl => $cols) {
            echo "  Table `$tbl` has type discrepancies:\n";
            foreach ($cols as $col => $info) {
                echo "    - `$col`: Local is '{$info['actual_type']}' | Reference expected '{$info['expected_type']}'\n";
            }
        }
        echo "\n";
    }

    if (empty($missing_tables) && empty($missing_columns)) {
        echo "=========================================================\n";
        echo " SUCCESS: Local database is fully up to date!\n";
        echo " No missing tables or columns detected.\n";
        echo "=========================================================\n\n";
    } else {
        echo "=========================================================\n";
        echo " ACTION REQUIRED: Local schema is out of sync.\n";
        echo " View in browser or check generated SQL scripts to sync.\n";
        echo "=========================================================\n\n";
    }
    exit(0);
}

// ----------------------------------------------------
// WEB BROWSER INTERACTIVE DASHBOARD
// ----------------------------------------------------
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Schema Audit Tool</title>
    <!-- Premium Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --bg-color: #0b0f19;
            --surface-color: #131b2e;
            --surface-card: #1e293b;
            --surface-card-hover: #2d3b50;
            --border-color: #334155;
            --text-primary: #f8fafc;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
            
            --primary: #8b5cf6;
            --primary-hover: #7c3aed;
            --primary-glow: rgba(139, 92, 246, 0.15);
            
            --success: #10b981;
            --success-glow: rgba(16, 185, 129, 0.1);
            --danger: #ef4444;
            --danger-glow: rgba(239, 68, 68, 0.1);
            --warning: #f59e0b;
            --warning-glow: rgba(245, 158, 11, 0.1);
            --info: #0ea5e9;
            --info-glow: rgba(14, 165, 233, 0.1);
            
            --transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            --radius-lg: 16px;
            --radius-md: 12px;
            --radius-sm: 8px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: var(--bg-color);
            background-image: 
                radial-gradient(at 0% 0%, rgba(139, 92, 246, 0.08) 0px, transparent 50%),
                radial-gradient(at 100% 0%, rgba(14, 165, 233, 0.05) 0px, transparent 50%),
                radial-gradient(at 50% 100%, rgba(16, 185, 129, 0.03) 0px, transparent 50%);
            background-attachment: fixed;
            color: var(--text-primary);
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            line-height: 1.6;
            padding-bottom: 60px;
        }

        header {
            border-bottom: 1px solid var(--border-color);
            background: rgba(19, 27, 46, 0.8);
            backdrop-filter: blur(12px);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo-section h1 {
            font-size: 20px;
            font-weight: 700;
            letter-spacing: -0.5px;
            background: linear-gradient(135deg, #fff 30%, var(--text-secondary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo-section h1 span {
            background: linear-gradient(135deg, var(--primary) 0%, #a78bfa 100%);
            padding: 4px 8px;
            border-radius: var(--radius-sm);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
            -webkit-text-fill-color: white;
            box-shadow: 0 4px 12px var(--primary-glow);
        }

        .logo-section p {
            font-size: 12px;
            color: var(--text-secondary);
            margin-top: 2px;
        }

        .db-status {
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border-color);
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 500;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
        }

        .status-dot.active {
            background-color: var(--success);
            box-shadow: 0 0 10px var(--success);
        }

        .status-dot.inactive {
            background-color: var(--danger);
            box-shadow: 0 0 10px var(--danger);
        }

        main {
            max-width: 1400px;
            margin: 40px auto 0;
            padding: 0 40px;
        }

        /* Error/Banner Messages */
        .alert-card {
            background: var(--danger-glow);
            border: 1px solid rgba(239, 68, 68, 0.2);
            padding: 24px;
            border-radius: var(--radius-lg);
            margin-bottom: 30px;
            display: flex;
            gap: 16px;
            align-items: flex-start;
        }

        .alert-icon {
            font-size: 24px;
            line-height: 1;
        }

        .alert-content h3 {
            font-size: 16px;
            font-weight: 600;
            color: #fca5a5;
            margin-bottom: 4px;
        }

        .alert-content p {
            font-size: 14px;
            color: #f8fafc;
        }

        /* Metrics grid */
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .metric-card {
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 24px;
            position: relative;
            overflow: hidden;
            transition: var(--transition);
        }

        .metric-card::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 4px;
        }

        .metric-card:hover {
            transform: translateY(-2px);
            border-color: rgba(255, 255, 255, 0.1);
            box-shadow: 0 12px 24px -10px rgba(0, 0, 0, 0.5);
        }

        .metric-card.missing::after { background-color: var(--danger); }
        .metric-card.mismatch::after { background-color: var(--warning); }
        .metric-card.verified::after { background-color: var(--success); }
        .metric-card.extra::after { background-color: var(--info); }

        .metric-value {
            font-size: 36px;
            font-weight: 700;
            line-height: 1.1;
            margin-bottom: 6px;
        }

        .metric-label {
            font-size: 14px;
            font-weight: 500;
            color: var(--text-secondary);
        }

        .metric-description {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 8px;
        }

        /* Dashboard Tabs and Actions */
        .dashboard-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .tabs {
            display: flex;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid var(--border-color);
            padding: 4px;
            border-radius: var(--radius-md);
        }

        .tab-btn {
            background: transparent;
            border: none;
            color: var(--text-secondary);
            font-family: inherit;
            padding: 10px 20px;
            border-radius: var(--radius-sm);
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .tab-btn:hover {
            color: var(--text-primary);
        }

        .tab-btn.active {
            background: var(--surface-card);
            color: var(--text-primary);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .tab-btn .badge {
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 50px;
            font-weight: 700;
        }

        .badge-danger { background-color: var(--danger-glow); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.2); }
        .badge-warning { background-color: var(--warning-glow); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.2); }
        .badge-success { background-color: var(--success-glow); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.2); }
        .badge-info { background-color: var(--info-glow); color: #38bdf8; border: 1px solid rgba(14, 165, 233, 0.2); }

        .search-box-container {
            position: relative;
            min-width: 300px;
        }

        .search-input {
            width: 100%;
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            padding: 12px 16px 12px 40px;
            color: var(--text-primary);
            font-family: inherit;
            font-size: 14px;
            transition: var(--transition);
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-glow);
        }

        .search-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            pointer-events: none;
        }

        /* Action Buttons */
        .btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: var(--radius-md);
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 14px var(--primary-glow);
        }

        .btn:hover {
            background: var(--primary-hover);
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(139, 92, 246, 0.3);
        }

        .btn:active {
            transform: translateY(0);
        }

        .btn-outline {
            background: transparent;
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            box-shadow: none;
        }

        .btn-outline:hover {
            background: rgba(255, 255, 255, 0.03);
            border-color: var(--text-secondary);
            box-shadow: none;
        }

        /* Panes container */
        .tab-pane {
            display: none;
            animation: fadeIn 0.3s ease;
        }

        .tab-pane.active {
            display: block;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Content Cards & Tables */
        .content-card {
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 32px;
            margin-bottom: 30px;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--border-color);
        }

        .card-title-group h2 {
            font-size: 18px;
            font-weight: 700;
        }

        .card-title-group p {
            font-size: 13px;
            color: var(--text-secondary);
            margin-top: 2px;
        }

        /* Table Design */
        .table-responsive {
            overflow-x: auto;
            width: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 14px;
        }

        th {
            padding: 16px 20px;
            font-weight: 600;
            color: var(--text-secondary);
            border-bottom: 2px solid var(--border-color);
            background: rgba(255, 255, 255, 0.01);
        }

        td {
            padding: 18px 20px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-primary);
            vertical-align: middle;
        }

        tr:hover td {
            background: rgba(255, 255, 255, 0.015);
        }

        .col-name-cell {
            font-family: 'JetBrains Mono', monospace;
            font-weight: 500;
            color: var(--text-primary);
        }

        .type-badge {
            font-family: 'JetBrains Mono', monospace;
            font-size: 12px;
            padding: 4px 8px;
            border-radius: var(--radius-sm);
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.08);
            display: inline-block;
        }

        .type-badge.old {
            background-color: var(--danger-glow);
            color: #f87171;
            border-color: rgba(239, 68, 68, 0.2);
        }

        .type-badge.new {
            background-color: var(--success-glow);
            color: #34d399;
            border-color: rgba(16, 185, 129, 0.2);
        }

        /* SQL Query Preview Block */
        .sql-preview-container {
            margin-top: 10px;
            position: relative;
        }

        .code-box {
            background: #070913;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            padding: 16px 50px 16px 16px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 13px;
            color: #9cdcfe;
            overflow-x: auto;
            white-space: pre-wrap;
            position: relative;
        }

        .copy-btn {
            position: absolute;
            right: 12px;
            top: 12px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-secondary);
            width: 32px;
            height: 32px;
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
        }

        .copy-btn:hover {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            border-color: var(--primary);
        }

        .copy-btn svg {
            width: 16px;
            height: 16px;
            fill: currentColor;
        }

        /* Accordion style verified tables */
        .accordion-item {
            background: var(--surface-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            margin-bottom: 12px;
            overflow: hidden;
            transition: var(--transition);
        }

        .accordion-item:hover {
            border-color: rgba(255, 255, 255, 0.1);
        }

        .accordion-header {
            padding: 18px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            user-select: none;
        }

        .accordion-title {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 600;
        }

        .accordion-title svg {
            color: var(--success);
            width: 18px;
            height: 18px;
        }

        .accordion-content {
            display: none;
            padding: 24px;
            background: rgba(0, 0, 0, 0.15);
            border-top: 1px solid var(--border-color);
        }

        .accordion-item.open .accordion-content {
            display: block;
        }

        .accordion-arrow {
            transition: var(--transition);
            color: var(--text-secondary);
        }

        .accordion-item.open .accordion-arrow {
            transform: rotate(180deg);
        }

        /* Success Empty State */
        .success-empty-state {
            text-align: center;
            padding: 60px 40px;
        }

        .success-illustration {
            width: 80px;
            height: 80px;
            background: var(--success-glow);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: var(--success);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
            font-size: 36px;
            box-shadow: 0 8px 30px var(--success-glow);
        }

        .success-empty-state h3 {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .success-empty-state p {
            color: var(--text-secondary);
            font-size: 15px;
            max-width: 500px;
            margin: 0 auto;
        }

        /* Copy Notice */
        .toast-notification {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: #10b981;
            color: white;
            padding: 12px 24px;
            border-radius: var(--radius-md);
            font-size: 14px;
            font-weight: 600;
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3);
            display: flex;
            align-items: center;
            gap: 8px;
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            pointer-events: none;
            z-index: 1000;
        }

        .toast-notification.show {
            opacity: 1;
            transform: translateY(0);
        }
    </style>
</head>
<body>

    <!-- Header -->
    <header>
        <div class="header-container">
            <div class="logo-section">
                <h1>Database Schema Audit Tool <span>v1.0</span></h1>
                <p>Comparing Local <strong><?php echo htmlspecialchars($db_name); ?></strong> against reference schema</p>
            </div>
            
            <div class="db-status">
                <span class="status-dot <?php echo $link ? 'active' : 'inactive'; ?>"></span>
                <?php echo $link ? 'Database Connected' : 'Database Disconnected'; ?>
            </div>
        </div>
    </header>

    <main>
        <!-- Warnings or Errors -->
        <?php if ($db_error): ?>
            <div class="alert-card">
                <div class="alert-icon">⚠️</div>
                <div class="alert-content">
                    <h3>Critical Database Connection Error</h3>
                    <p><?php echo htmlspecialchars($db_error); ?></p>
                    <p style="margin-top: 10px; font-size: 13px; color: var(--text-secondary);">
                        Please verify your credentials in <code>config/connect.php</code> or make sure your local XAMPP MySQL server is running.
                    </p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($parse_error): ?>
            <div class="alert-card">
                <div class="alert-icon">❌</div>
                <div class="alert-content">
                    <h3>Reference Schema Parse Failure</h3>
                    <p><?php echo htmlspecialchars($parse_error); ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!$db_error && !$parse_error): ?>
            
            <!-- Summary Stats -->
            <section class="metrics-grid">
                <div class="metric-card missing">
                    <div class="metric-value"><?php echo count($missing_tables); ?></div>
                    <div class="metric-label">Missing Tables</div>
                    <div class="metric-description">Tables defined in reference SQL but missing locally</div>
                </div>
                
                <div class="metric-card mismatch">
                    <div class="metric-value">
                        <?php 
                            $missing_cols_total = array_reduce($missing_columns, function($carry, $item) { return $carry + count($item); }, 0);
                            echo $missing_cols_total;
                        ?>
                    </div>
                    <div class="metric-label">Missing Columns</div>
                    <div class="metric-description">Missing fields in existing local tables</div>
                </div>

                <div class="metric-card mismatch" style="border-bottom: 4px solid var(--warning);">
                    <div class="metric-value">
                        <?php 
                            $type_mismatch_total = array_reduce($type_mismatch_total = $type_mismatches, function($carry, $item) { return $carry + count($item); }, 0);
                            echo $type_mismatch_total;
                        ?>
                    </div>
                    <div class="metric-label">Type Discrepancies</div>
                    <div class="metric-description">Columns with mismatched types or sizes</div>
                </div>

                <div class="metric-card verified">
                    <div class="metric-value"><?php echo count($verified_tables); ?></div>
                    <div class="metric-label">Verified Tables</div>
                    <div class="metric-description">100% matched with reference schema</div>
                </div>
            </section>

            <!-- Dashboard Tabs -->
            <section class="dashboard-controls">
                <div class="tabs">
                    <button class="tab-btn active" onclick="switchTab('missing-tables')">
                        Missing Tables <span class="badge badge-danger"><?php echo count($missing_tables); ?></span>
                    </button>
                    <button class="tab-btn" onclick="switchTab('missing-columns')">
                        Missing Columns <span class="badge badge-danger"><?php echo $missing_cols_total; ?></span>
                    </button>
                    <button class="tab-btn" onclick="switchTab('type-warnings')">
                        Warnings <span class="badge badge-warning"><?php echo $type_mismatch_total; ?></span>
                    </button>
                    <button class="tab-btn" onclick="switchTab('verified-tables')">
                        Verified Schema <span class="badge badge-success"><?php echo count($verified_tables); ?></span>
                    </button>
                    <button class="tab-btn" onclick="switchTab('all-sql')">
                        Copy SQL Sync
                    </button>
                </div>

                <div class="search-box-container">
                    <span class="search-icon">🔍</span>
                    <input type="text" id="schema-search" class="search-input" placeholder="Search tables or columns..." onkeyup="filterSchema()">
                </div>
            </section>

            <!-- PANE 1: MISSING TABLES -->
            <div id="pane-missing-tables" class="tab-pane active filterable-section">
                <?php if (empty($missing_tables)): ?>
                    <div class="content-card">
                        <div class="success-empty-state">
                            <div class="success-illustration">✓</div>
                            <h3>No Missing Tables!</h3>
                            <p>All tables defined in the reference schema exist in your local database.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($missing_tables as $table => $info): ?>
                        <div class="content-card filterable-item" data-search-name="<?php echo htmlspecialchars($table); ?>">
                            <div class="card-header">
                                <div class="card-title-group">
                                    <h2>Table <code><?php echo htmlspecialchars($table); ?></code> is missing</h2>
                                    <p>Expected column count: <?php echo $info['columns_count']; ?> columns</p>
                                </div>
                                <span class="badge badge-danger">Missing Table</span>
                            </div>
                            
                            <div class="sql-preview-container">
                                <button class="copy-btn" title="Copy SQL Statement" onclick="copyToClipboard(this)">
                                    <svg viewBox="0 0 24 24"><path d="M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/></svg>
                                </button>
                                <pre class="code-box"><?php echo htmlspecialchars($info['create_sql']); ?></pre>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- PANE 2: MISSING COLUMNS -->
            <div id="pane-missing-columns" class="tab-pane filterable-section">
                <?php if (empty($missing_columns)): ?>
                    <div class="content-card">
                        <div class="success-empty-state">
                            <div class="success-illustration">✓</div>
                            <h3>No Missing Columns!</h3>
                            <p>All existing tables have all the columns defined in the reference schema.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="content-card">
                        <div class="card-header">
                            <div class="card-title-group">
                                <h2>Missing Columns in Existing Tables</h2>
                                <p>Below are columns missing locally. ALTER TABLE queries are provided for convenience.</p>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Table</th>
                                        <th>Column</th>
                                        <th>Expected Type</th>
                                        <th>SQL Migration Statement</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($missing_columns as $table => $cols): ?>
                                        <?php foreach ($cols as $col => $info): ?>
                                            <tr class="filterable-item" data-search-name="<?php echo htmlspecialchars($table . ' ' . $col); ?>">
                                                <td><code style="font-weight:700;"><?php echo htmlspecialchars($table); ?></code></td>
                                                <td class="col-name-cell"><span style="color:#f87171; font-weight: 600;">`<?php echo htmlspecialchars($col); ?>`</span></td>
                                                <td><span class="type-badge"><?php echo htmlspecialchars($info['expected_type']); ?></span></td>
                                                <td>
                                                    <div class="sql-preview-container" style="margin-top:0;">
                                                        <button class="copy-btn" style="top:5px; right:5px; width:28px; height:28px;" title="Copy ALTER SQL" onclick="copyToClipboard(this)">
                                                            <svg viewBox="0 0 24 24"><path d="M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/></svg>
                                                        </button>
                                                        <pre class="code-box" style="padding: 10px 40px 10px 10px; font-size:12px;"><?php echo htmlspecialchars($info['alter_sql']); ?></pre>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- PANE 3: WARNINGS & TYPE MISMATCHES -->
            <div id="pane-type-warnings" class="tab-pane filterable-section">
                <?php if (empty($type_mismatches)): ?>
                    <div class="content-card">
                        <div class="success-empty-state">
                            <div class="success-illustration">✓</div>
                            <h3>No Type Discrepancies!</h3>
                            <p>All active column data types perfectly match the reference schema settings.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="content-card">
                        <div class="card-header">
                            <div class="card-title-group">
                                <h2>Column Type Discrepancies & Warnings</h2>
                                <p>These fields exist locally but have type or size configurations that differ from the reference schema. This can lead to silent errors or truncation.</p>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Table</th>
                                        <th>Column</th>
                                        <th>Local Database Type</th>
                                        <th>Reference expected Type</th>
                                        <th>Suggested Fix (ALTER Statement)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($type_mismatches as $table => $cols): ?>
                                        <?php foreach ($cols as $col => $info): ?>
                                            <tr class="filterable-item" data-search-name="<?php echo htmlspecialchars($table . ' ' . $col); ?>">
                                                <td><code><?php echo htmlspecialchars($table); ?></code></td>
                                                <td class="col-name-cell">`<?php echo htmlspecialchars($col); ?>`</td>
                                                <td><span class="type-badge old"><?php echo htmlspecialchars($info['actual_type']); ?></span></td>
                                                <td><span class="type-badge new"><?php echo htmlspecialchars($info['expected_type']); ?></span></td>
                                                <td>
                                                    <div class="sql-preview-container" style="margin-top:0;">
                                                        <button class="copy-btn" style="top:5px; right:5px; width:28px; height:28px;" title="Copy FIX ALTER SQL" onclick="copyToClipboard(this)">
                                                            <svg viewBox="0 0 24 24"><path d="M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/></svg>
                                                        </button>
                                                        <pre class="code-box" style="padding: 10px 40px 10px 10px; font-size:11px;"><?php echo htmlspecialchars($info['alter_sql']); ?></pre>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- PANE 4: VERIFIED TABLES (ACCORDIONS) -->
            <div id="pane-verified-tables" class="tab-pane filterable-section">
                <?php if (empty($verified_tables)): ?>
                    <div class="content-card">
                        <div class="success-empty-state" style="color:var(--danger)">
                            <div class="success-illustration" style="background:var(--danger-glow); color:var(--danger)">✕</div>
                            <h3>No Tables Verified!</h3>
                            <p>Every single table has schema discrepancies or is missing completely.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="margin-bottom: 20px;">
                        <h2 style="font-size: 18px; font-weight: 700; margin-bottom: 6px;">Verified Reference Schemas</h2>
                        <p style="color: var(--text-secondary); font-size:13px;">The following tables are fully synchronized with the <code>database/init_setup.sql</code>.</p>
                    </div>

                    <?php foreach ($verified_tables as $table => $info): ?>
                        <div class="accordion-item filterable-item" data-search-name="<?php echo htmlspecialchars($table); ?>">
                            <div class="accordion-header" onclick="toggleAccordion(this)">
                                <div class="accordion-title">
                                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    <code><?php echo htmlspecialchars($table); ?></code>
                                </div>
                                <div style="display:flex; align-items:center; gap: 15px;">
                                    <span class="badge badge-success" style="font-size:11px;"><?php echo $info['columns_count']; ?> Columns OK</span>
                                    <span class="accordion-arrow">▼</span>
                                </div>
                            </div>
                            
                            <div class="accordion-content">
                                <div class="table-responsive">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Field</th>
                                                <th>Type</th>
                                                <th>Nullable</th>
                                                <th>Key</th>
                                                <th>Default</th>
                                                <th>Extra</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($actual_schema[$table] as $col => $cinfo): ?>
                                                <tr>
                                                    <td class="col-name-cell">`<?php echo htmlspecialchars($cinfo['original_name']); ?>`</td>
                                                    <td><span class="type-badge"><?php echo htmlspecialchars($cinfo['type']); ?></span></td>
                                                    <td><?php echo htmlspecialchars($cinfo['null']); ?></td>
                                                    <td><?php echo htmlspecialchars($cinfo['key']); ?></td>
                                                    <td><code><?php echo $cinfo['default'] === null ? 'NULL' : htmlspecialchars($cinfo['default']); ?></code></td>
                                                    <td><span style="font-size:12px; color:var(--text-secondary);"><?php echo htmlspecialchars($cinfo['extra']); ?></span></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- PANE 5: COPY FULL SQL SYNC -->
            <div id="pane-all-sql" class="tab-pane">
                <div class="content-card">
                    <div class="card-header">
                        <div class="card-title-group">
                            <h2>Consolidated Fix Script</h2>
                            <p>Run this complete script in phpMyAdmin or local terminal to fully synchronize the tables and columns to matches reference.</p>
                        </div>
                        <button class="btn" onclick="copyFullSQL()">Copy Entire Script</button>
                    </div>

                    <div class="sql-preview-container">
                        <pre class="code-box" id="full-sql-code" style="max-height: 500px; overflow-y: auto;"><?php 
                            if (empty($all_fix_sql)) {
                                echo "-- SUCCESS: No action needed! Local database matches reference schema perfectly.";
                            } else {
                                echo htmlspecialchars($all_fix_sql); 
                            }
                        ?></pre>
                    </div>
                </div>
            </div>

        <?php endif; ?>
    </main>

    <!-- Copy Status Notification Toast -->
    <div id="toast" class="toast-notification">
        <svg style="width:20px;height:20px;fill:currentColor" viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
        <span>SQL copied to clipboard!</span>
    </div>

    <script>
        // Tab switching logic
        function switchTab(tabId) {
            // Hide all tab panes
            document.querySelectorAll('.tab-pane').forEach(pane => {
                pane.classList.remove('active');
            });
            
            // Deactivate all tab buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab pane
            const activePane = document.getElementById('pane-' + tabId);
            if (activePane) activePane.classList.add('active');
            
            // Find button by onclick function parameter and make active
            event.currentTarget.classList.add('active');

            // Reset search input on tab change
            document.getElementById('schema-search').value = '';
            filterSchema();
        }

        // Accordion toggle logic
        function toggleAccordion(header) {
            const item = header.parentElement;
            item.classList.toggle('open');
        }

        // Copy single SQL statement to clipboard
        function copyToClipboard(button) {
            const codeBox = button.nextElementSibling;
            navigator.clipboard.writeText(codeBox.textContent).then(() => {
                showToast("SQL Statement copied!");
            }).catch(err => {
                console.error("Failed to copy", err);
            });
        }

        // Copy entire consolidated SQL script
        function copyFullSQL() {
            const fullCode = document.getElementById('full-sql-code').textContent;
            navigator.clipboard.writeText(fullCode).then(() => {
                showToast("Full migration script copied!");
            }).catch(err => {
                console.error("Failed to copy", err);
            });
        }

        // Show elegant notification toast
        function showToast(message) {
            const toast = document.getElementById('toast');
            toast.querySelector('span').textContent = message;
            toast.classList.add('show');
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }

        // Filter searchable tables / items
        function filterSchema() {
            const query = document.getElementById('schema-search').value.toLowerCase().trim();
            const activePane = document.querySelector('.tab-pane.active');
            
            if (!activePane) return;

            const items = activePane.querySelectorAll('.filterable-item');
            
            items.forEach(item => {
                const searchName = item.getAttribute('data-search-name').toLowerCase();
                if (searchName.includes(query)) {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>
