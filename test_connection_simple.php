<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Testing Database Connection</h2>";

// Test 1: Try with password
echo "<h3>Test 1: Connecting with password 'password'</h3>";
$link1 = @mysqli_connect('localhost', 'root', 'password', 'xygbfpsg_loans');
if ($link1) {
    echo "✅ SUCCESS with password 'password'<br>";
    mysqli_close($link1);
} else {
    echo "❌ FAILED: " . mysqli_connect_error() . "<br>";
}

// Test 2: Try with empty password
echo "<h3>Test 2: Connecting with empty password</h3>";
$link2 = @mysqli_connect('localhost', 'root', '', 'xygbfpsg_loans');
if ($link2) {
    echo "✅ SUCCESS with empty password<br>";
    mysqli_close($link2);
} else {
    echo "❌ FAILED: " . mysqli_connect_error() . "<br>";
}

// Test 3: Try without database
echo "<h3>Test 3: Connecting without database (just MySQL)</h3>";
$link3 = @mysqli_connect('localhost', 'root', 'password');
if ($link3) {
    echo "✅ SUCCESS connecting to MySQL<br>";
    
    // Check if database exists
    $result = mysqli_query($link3, "SHOW DATABASES LIKE 'xygbfpsg_loans'");
    if (mysqli_num_rows($result) > 0) {
        echo "✅ Database 'xygbfpsg_loans' exists<br>";
    } else {
        echo "❌ Database 'xygbfpsg_loans' NOT FOUND<br>";
    }
    mysqli_close($link3);
} else {
    echo "❌ FAILED: " . mysqli_connect_error() . "<br>";
}

// Test 4: Try with empty password without database
echo "<h3>Test 4: Connecting with empty password (no database)</h3>";
$link4 = @mysqli_connect('localhost', 'root', '');
if ($link4) {
    echo "✅ SUCCESS connecting to MySQL<br>";
    
    // Check if database exists
    $result = mysqli_query($link4, "SHOW DATABASES LIKE 'xygbfpsg_loans'");
    if (mysqli_num_rows($result) > 0) {
        echo "✅ Database 'xygbfpsg_loans' exists<br>";
    } else {
        echo "❌ Database 'xygbfpsg_loans' NOT FOUND<br>";
    }
    mysqli_close($link4);
} else {
    echo "❌ FAILED: " . mysqli_connect_error() . "<br>";
}

echo "<hr>";
echo "<h3>Recommendation:</h3>";
echo "Use the connection method that shows SUCCESS above in your config/connect.php file.";
?>
