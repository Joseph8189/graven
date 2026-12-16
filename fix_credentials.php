<?php
// Database Credentials Fixer
// This will help you test different credentials

error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Database Credentials Tester</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="password"] { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        button { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        button:hover { background: #0056b3; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 4px; margin-top: 20px; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 4px; margin-top: 20px; }
        .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 4px; margin-top: 20px; }
        .current { background: #fff3cd; border: 1px solid #ffeaa7; padding: 10px; border-radius: 4px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Database Credentials Tester</h1>
        
        <div class="current">
            <strong>Current credentials in config/connect.php:</strong><br>
            Host: localhost<br>
            Username: xygbfpsg_graz<br>
            Password: Ngamaengo1.ora<br>
            Database: xygbfpsg_loans
        </div>

        <div class="info">
            <strong>⚠️ IMPORTANT:</strong> Go to your cPanel → MySQL Databases and verify:
            <ol>
                <li>The database user exists</li>
                <li>The password is correct</li>
                <li>The user has ALL PRIVILEGES on the database</li>
            </ol>
        </div>

        <form method="POST">
            <div class="form-group">
                <label>Database Host:</label>
                <input type="text" name="host" value="<?php echo isset($_POST['host']) ? htmlspecialchars($_POST['host']) : 'localhost'; ?>" required>
            </div>

            <div class="form-group">
                <label>Database Username:</label>
                <input type="text" name="username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : 'xygbfpsg_graz'; ?>" required>
            </div>

            <div class="form-group">
                <label>Database Password:</label>
                <input type="password" name="password" value="<?php echo isset($_POST['password']) ? htmlspecialchars($_POST['password']) : ''; ?>" required>
                <small>Enter the password from your cPanel</small>
            </div>

            <div class="form-group">
                <label>Database Name:</label>
                <input type="text" name="database" value="<?php echo isset($_POST['database']) ? htmlspecialchars($_POST['database']) : 'xygbfpsg_loans'; ?>" required>
            </div>

            <button type="submit" name="test">Test Connection</button>
            <button type="submit" name="update" style="background: #28a745;">Test & Update Config File</button>
        </form>

        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $host = $_POST['host'];
            $username = $_POST['username'];
            $password = $_POST['password'];
            $database = $_POST['database'];

            // Test connection
            $test_link = @mysqli_connect($host, $username, $password, $database);

            if ($test_link) {
                echo '<div class="success">';
                echo '<h3>✅ CONNECTION SUCCESSFUL!</h3>';
                echo 'Host: ' . mysqli_get_host_info($test_link) . '<br>';
                echo 'Server Version: ' . mysqli_get_server_info($test_link) . '<br>';
                
                $result = mysqli_query($test_link, "SELECT DATABASE() as db");
                $row = mysqli_fetch_assoc($result);
                echo 'Connected to database: <strong>' . $row['db'] . '</strong><br>';
                
                // Check tables
                $tables = ['loan_info', 'payments', 'borrowers'];
                echo '<br><strong>Table Check:</strong><br>';
                foreach ($tables as $table) {
                    $check = mysqli_query($test_link, "SHOW TABLES LIKE '$table'");
                    if ($check && mysqli_num_rows($check) > 0) {
                        echo "✅ $table<br>";
                    } else {
                        echo "❌ $table NOT FOUND<br>";
                    }
                }
                
                mysqli_close($test_link);
                echo '</div>';

                // Update config file if requested
                if (isset($_POST['update'])) {
                    $config_content = "<?php \n";
                    $config_content .= "\$link = mysqli_connect('$host','$username','$password','$database') or die('Unable to Connect to Database'); \n";
                    $config_content .= "\$baseURL=\"https://grazuri.uzuriapps.xyz/\";\n";
                    $config_content .= "//\$baseAPI=\"http://35.225.221.35:2022/\";\n";
                    $config_content .= "\n";

                    if (file_put_contents('config/connect.php', $config_content)) {
                        echo '<div class="success">';
                        echo '<h3>✅ Config file updated successfully!</h3>';
                        echo '<p>Your application should now work. Try accessing your main site.</p>';
                        echo '<p><a href="/" style="color: #007bff; font-weight: bold;">← Go to Main Site</a></p>';
                        echo '</div>';
                    } else {
                        echo '<div class="error">';
                        echo '<h3>❌ Could not update config file</h3>';
                        echo '<p>Please manually update config/connect.php with these credentials:</p>';
                        echo '<pre style="background: #f8f9fa; padding: 10px; border-radius: 4px;">';
                        echo htmlspecialchars($config_content);
                        echo '</pre>';
                        echo '</div>';
                    }
                }

            } else {
                echo '<div class="error">';
                echo '<h3>❌ CONNECTION FAILED</h3>';
                echo '<strong>Error:</strong> ' . mysqli_connect_error() . '<br>';
                echo '<strong>Error Code:</strong> ' . mysqli_connect_errno() . '<br><br>';
                
                echo '<h4>What to check:</h4>';
                echo '<ol>';
                echo '<li>Go to cPanel → MySQL Databases</li>';
                echo '<li>Check if user "' . htmlspecialchars($username) . '" exists</li>';
                echo '<li>Verify the password is correct</li>';
                echo '<li>Make sure user has privileges on database "' . htmlspecialchars($database) . '"</li>';
                echo '<li>If user doesn\'t exist, create it and assign privileges</li>';
                echo '</ol>';
                echo '</div>';
            }
        }
        ?>

        <div class="info" style="margin-top: 30px;">
            <h3>📋 Steps to Fix in cPanel:</h3>
            <ol>
                <li>Login to your hosting cPanel</li>
                <li>Go to <strong>MySQL Databases</strong></li>
                <li>Check <strong>Current Users</strong> section - find "xygbfpsg_graz"</li>
                <li>If user doesn't exist, create it with a new password</li>
                <li>Go to <strong>Add User To Database</strong></li>
                <li>Select the user and database, click "Add"</li>
                <li>Grant <strong>ALL PRIVILEGES</strong></li>
                <li>Come back here and test with the correct password</li>
            </ol>
        </div>
    </div>
</body>
</html>
