<?php
// Add new admin user to the database
// Username: andmin, Password: admin123

require_once 'config/connect.php';

// User details
$username = 'admin';
$password = 'admin123';
$email = 'admin@admin.com';
$encrypted_password = base64_encode($password);

// 1. Inspect the 'user' table columns dynamically
$columns = [];
$col_query = mysqli_query($link, "DESCRIBE user");
if ($col_query) {
    while ($row = mysqli_fetch_assoc($col_query)) {
        $columns[] = strtolower($row['Field']);
    }
}

// 2. Decide how to check if the user already exists
// If the table has a 'username' column, check by username. Otherwise, check by 'email'.
$check_field = in_array('username', $columns) ? 'username' : 'email';
$check_value = ($check_field === 'username') ? $username : $email;

$check = mysqli_query($link, "SELECT * FROM user WHERE `$check_field` = '$check_value'");
if ($check && mysqli_num_rows($check) > 0) {
    echo "❌ User '$check_value' already exists!<br>";
    echo "<a href='index.php'>Go to Login</a>";
    exit;
}

// 3. Construct the INSERT statement dynamically based on available columns
$insert_data = [];

// Map of potential columns to their values
$potential_fields = [
    'name' => 'Admin User',
    'email' => $email,
    'gender' => 'Male',
    'id_number' => 0,
    'phone' => '0000000000',
    'addr1' => 'N/A',
    'addr2' => 'N/A',
    'district' => 'N/A',
    'country' => 'Kenya',
    'comment' => 'System Admin',
    'username' => $username,
    'password' => $encrypted_password,
    'role' => 'admin',
    'branch' => '1'
];

// Special handling for 'id' column: only include if it's NOT an auto-increment integer,
// or if the schema expects a varchar like 'ADM001'.
if (in_array('id', $columns)) {
    // Let's check the type of 'id' column
    mysqli_data_seek($col_query, 0);
    while ($row = mysqli_fetch_assoc($col_query)) {
        if (strtolower($row['Field']) === 'id') {
            if (strpos(strtolower($row['Type']), 'int') === false) {
                // 'id' is NOT an int, so we can insert a string like 'ADM001'
                $potential_fields['id'] = 'ADM001';
            }
            break;
        }
    }
}

// Filter the insert fields to only include those that exist in the table schema
foreach ($potential_fields as $field => $val) {
    if (in_array($field, $columns)) {
        $insert_data[$field] = mysqli_real_escape_string($link, $val);
    }
}

$fields_str = '`' . implode('`, `', array_keys($insert_data)) . '`';
$values_str = "'" . implode("', '", array_values($insert_data)) . "'";

$sql = "INSERT INTO user ($fields_str) VALUES ($values_str)";

if (mysqli_query($link, $sql)) {
    echo "✅ Admin user created successfully!<br><br>";
    echo "<strong>Login Details:</strong><br>";
    echo "Login Field (" . ucfirst($check_field) . "): <strong>$check_value</strong><br>";
    echo "Password: <strong>$password</strong><br><br>";
    echo "<a href='index.php'>Go to Login Page</a>";
} else {
    echo "❌ Error creating user: " . mysqli_error($link) . "<br>";
    echo "<a href='index.php'>Go to Login</a>";
}

mysqli_close($link);
?>