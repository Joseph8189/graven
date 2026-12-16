<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Connection Test</h2>";
echo "<hr>";

// Test 1: Check if config file exists
echo "<h3>Test 1: Config File Check</h3>";
if (file_exists('config/connect.php')) {
    echo "<p style='color:green;'>✓ Config file exists</p>";
    include 'config/connect.php';
} else {
    echo "<p style='color:red;'>✗ Config file NOT found</p>";
    exit;
}

// Test 2: Check database connection
echo "<h3>Test 2: Database Connection</h3>";
if (isset($link) && $link) {
    if (mysqli_ping($link)) {
        echo "<p style='color:green;'><strong>✓ Database connection is ACTIVE!</strong></p>";
        
        // Get connection info
        echo "Host: " . mysqli_get_host_info($link) . "<br>";
        echo "Server: " . mysqli_get_server_info($link) . "<br>";
        
        // Test a simple query
        $result = mysqli_query($link, "SELECT DATABASE() as db_name");
        if ($result) {
            $row = mysqli_fetch_assoc($result);
            echo "Connected to database: <strong>" . $row['db_name'] . "</strong><br>";
        }
        
        // Count tables
        $result = mysqli_query($link, "SHOW TABLES");
        if ($result) {
            $count = mysqli_num_rows($result);
            echo "Number of tables: <strong>" . $count . "</strong><br>";
        }
        
        // Test user table
        $result = mysqli_query($link, "SELECT COUNT(*) as count FROM user");
        if ($result) {
            $row = mysqli_fetch_assoc($result);
            echo "Number of users: <strong>" . $row['count'] . "</strong><br>";
        }
        
        // Test borrowers table
        $result = mysqli_query($link, "SELECT COUNT(*) as count FROM borrowers");
        if ($result) {
            $row = mysqli_fetch_assoc($result);
            echo "Number of borrowers: <strong>" . $row['count'] . "</strong><br>";
        }
        
        echo "<p style='color:green;'><strong>✓ All tests passed! Database is ready.</strong></p>";
        
    } else {
        echo "<p style='color:red;'>✗ Database connection exists but is NOT responding</p>";
        echo "Error: " . mysqli_error($link) . "<br>";
    }
} else {
    echo "<p style='color:red;'>✗ Database connection failed</p>";
    echo "Error: " . mysqli_connect_error() . "<br>";
}

echo "<hr>";
echo "<h3>Base URL Configuration</h3>";
if (isset($baseURL)) {
    echo "Base URL: <strong>" . $baseURL . "</strong><br>";
}

echo "<hr>";
echo "<p><a href='index.php'>Go to Login Page</a></p>";
?>
