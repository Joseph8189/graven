<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Direct Connection Test</h2>";
echo "<p>Testing connection with credentials from config/connect.php</p>";

include "config/connect.php";

if ($link) {
    echo "<div style='background:#d4edda; padding:20px; border:2px solid green;'>";
    echo "<h3 style='color:green;'>✅ CONNECTION SUCCESSFUL!</h3>";
    echo "<p>Connected to database: xygbfpsg_loans</p>";
    
    // Test query
    $result = mysqli_query($link, "SELECT COUNT(*) as count FROM loan_info");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<p>✅ Found " . $row['count'] . " loans in database</p>";
    }
    
    echo "<p><strong>Your system is working!</strong></p>";
    echo "<p>You can now access: <a href='index.php'>index.php</a></p>";
    echo "</div>";
} else {
    echo "<div style='background:#f8d7da; padding:20px; border:2px solid red;'>";
    echo "<h3 style='color:red;'>❌ CONNECTION FAILED</h3>";
    echo "<p>This should not happen - Test 1 succeeded!</p>";
    echo "</div>";
}
?>
