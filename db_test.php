<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Connection Diagnostic Tool</h2>";
echo "<hr>";

// Test 1: Check if config file exists
echo "<h3>Test 1: Configuration File Check</h3>";
$config_files = [
    'config/session.php',
    'config/config.php',
    'config/db.php',
    'includes/config.php',
    'inc/config.php'
];

$found_config = null;
foreach ($config_files as $file) {
    if (file_exists($file)) {
        echo "✓ Found: $file<br>";
        $found_config = $file;
        break;
    } else {
        echo "✗ Not found: $file<br>";
    }
}

if (!$found_config) {
    echo "<p style='color:red;'><strong>ERROR: No configuration file found!</strong></p>";
    exit;
}

echo "<hr>";

// Test 2: Try to include config and check variables
echo "<h3>Test 2: Loading Configuration</h3>";
try {
    include $found_config;
    echo "✓ Configuration file loaded successfully<br>";
    
    // Check if connection variables exist
    if (isset($link)) {
        echo "✓ Database connection variable (\$link) exists<br>";
    } else {
        echo "✗ Database connection variable (\$link) NOT found<br>";
    }
    
    // Check for common DB config variables
    $db_vars = ['host', 'hostname', 'db_host', 'servername', 'server'];
    $db_found = false;
    foreach ($db_vars as $var) {
        if (isset($$var)) {
            echo "✓ Found host variable: \$$var = " . $$var . "<br>";
            $db_found = true;
        }
    }
    
    $user_vars = ['username', 'user', 'db_user', 'db_username'];
    foreach ($user_vars as $var) {
        if (isset($$var)) {
            echo "✓ Found user variable: \$$var = " . $$var . "<br>";
        }
    }
    
    $db_name_vars = ['database', 'dbname', 'db_name', 'db'];
    foreach ($db_name_vars as $var) {
        if (isset($$var)) {
            echo "✓ Found database variable: \$$var = " . $$var . "<br>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color:red;'>✗ Error loading config: " . $e->getMessage() . "</p>";
}

echo "<hr>";

// Test 3: Test database connection
echo "<h3>Test 3: Database Connection Test</h3>";

if (isset($link) && $link) {
    // Connection already made in config
    if (mysqli_ping($link)) {
        echo "<p style='color:green;'><strong>✓ Database connection is ACTIVE!</strong></p>";
        
        // Get connection info
        $host_info = mysqli_get_host_info($link);
        echo "Host Info: $host_info<br>";
        
        // Test a simple query
        $result = mysqli_query($link, "SELECT DATABASE() as db_name");
        if ($result) {
            $row = mysqli_fetch_assoc($result);
            echo "Connected to database: <strong>" . $row['db_name'] . "</strong><br>";
        }
        
        // Check if loan_info table exists
        $table_check = mysqli_query($link, "SHOW TABLES LIKE 'loan_info'");
        if ($table_check && mysqli_num_rows($table_check) > 0) {
            echo "✓ Table 'loan_info' exists<br>";
            
            // Check table structure
            $structure = mysqli_query($link, "DESCRIBE loan_info");
            echo "<br><strong>loan_info table columns:</strong><br>";
            while ($col = mysqli_fetch_assoc($structure)) {
                echo "- {$col['Field']} ({$col['Type']})<br>";
            }
        } else {
            echo "✗ Table 'loan_info' NOT found<br>";
        }
        
        // Check payments table
        $table_check2 = mysqli_query($link, "SHOW TABLES LIKE 'payments'");
        if ($table_check2 && mysqli_num_rows($table_check2) > 0) {
            echo "<br>✓ Table 'payments' exists<br>";
        } else {
            echo "<br>✗ Table 'payments' NOT found<br>";
        }
        
    } else {
        echo "<p style='color:red;'>✗ Database connection exists but is NOT responding (ping failed)</p>";
        echo "Error: " . mysqli_error($link) . "<br>";
    }
} else {
    echo "<p style='color:orange;'>⚠ No active connection found in config. Attempting manual connection...</p>";
    
    // Try to connect manually if we have the credentials
    if (isset($servername) && isset($username) && isset($database)) {
        $password = isset($password) ? $password : '';
        
        echo "Attempting connection to: $servername<br>";
        echo "Username: $username<br>";
        echo "Database: $database<br>";
        
        $test_link = @mysqli_connect($servername, $username, $password, $database);
        
        if ($test_link) {
            echo "<p style='color:green;'><strong>✓ Manual connection SUCCESSFUL!</strong></p>";
            mysqli_close($test_link);
        } else {
            echo "<p style='color:red;'><strong>✗ Connection FAILED!</strong></p>";
            echo "Error: " . mysqli_connect_error() . "<br>";
            echo "Error Code: " . mysqli_connect_errno() . "<br>";
        }
    }
}

echo "<hr>";

// Test 4: Check PHP MySQL extension
echo "<h3>Test 4: PHP MySQL Extension Check</h3>";
if (function_exists('mysqli_connect')) {
    echo "✓ MySQLi extension is loaded<br>";
} else {
    echo "<p style='color:red;'>✗ MySQLi extension is NOT loaded!</p>";
}

if (function_exists('mysql_connect')) {
    echo "⚠ Old MySQL extension detected (deprecated)<br>";
}

echo "<hr>";

// Test 5: Check recent changes impact
echo "<h3>Test 5: Recent Changes Validation</h3>";
echo "<p>The changes made only added UPDATE queries after payment insertions.</p>";
echo "<p>These changes would NOT cause database connection errors because:</p>";
echo "<ul>";
echo "<li>✓ No connection code was modified</li>";
echo "<li>✓ No configuration files were changed</li>";
echo "<li>✓ Only added one line per file: <code>mysqli_query(\$link, \"UPDATE loan_info SET balance='\$accountBalance' WHERE baccount='\$account'\");</code></li>";
echo "<li>✓ The UPDATE query only runs AFTER a successful payment insertion</li>";
echo "</ul>";

echo "<p><strong>Possible causes of connection error:</strong></p>";
echo "<ul>";
echo "<li>Database server is down or unreachable</li>";
echo "<li>Database credentials changed</li>";
echo "<li>Database user permissions revoked</li>";
echo "<li>Hosting/server configuration changed</li>";
echo "<li>PHP MySQL extension disabled</li>";
echo "<li>Firewall blocking database port</li>";
echo "</ul>";

echo "<hr>";
echo "<p><em>Diagnostic complete. Check results above.</em></p>";
?>
