<?php
// LOGIN TEST SCRIPT
// This file helps you verify the login system is working correctly

require_once __DIR__ . '/sql_configration.php';

echo "<h1>🔐 Codeflex Login System Test</h1>";
echo "<hr>";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo "<p style='color:red'>❌ Database connection failed: " . $conn->connect_error . "</p>";
    exit;
}

echo "<p style='color:green'>✅ Database connected successfully</p>";

// Test different user accounts
$testUsers = [
    ['username' => 'master_admin', 'password' => 'admin123', 'expected_type' => 0, 'role' => 'Master Admin'],
    ['username' => 'owner_abc', 'password' => 'admin123', 'expected_type' => 1, 'role' => 'Owner'],
    ['username' => 'employee_john', 'password' => 'admin123', 'expected_type' => 2, 'role' => 'Employee'],
];

echo "<h2>Test Results:</h2>";
echo "<table border='1' style='border-collapse:collapse;width:100%;margin-top:20px'>";
echo "<tr style='background:#f0f0f0'><th>Username</th><th>Password</th><th>Status</th><th>User Type</th><th>Action</th></tr>";

foreach ($testUsers as $testUser) {
    $test_username = $testUser['username'];
    $test_password = $testUser['password'];
    
    $stmt = $conn->prepare('SELECT user_id, password_hash, role, user_type, status FROM users WHERE username = ? LIMIT 1');
    $stmt->bind_param('s', $test_username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo "<tr>";
        echo "<td><strong>$test_username</strong></td>";
        echo "<td>$test_password</td>";
        echo "<td style='color:red'>❌ User NOT found</td>";
        echo "<td>-</td>";
        echo "<td>Create this user first</td>";
        echo "</tr>";
        $stmt->close();
        continue;
    }
    
    $user = $result->fetch_assoc();
    $stmt->close();
    
    // Verify password
    $passwordMatch = password_verify($test_password, $user['password_hash']);
    $isActive = ($user['status'] === 1 || $user['status'] === '1');
    
    $statusIcon = "✅";
    $statusText = "OK";
    if (!$passwordMatch) {
        $statusIcon = "❌";
        $statusText = "Wrong Password";
    } elseif (!$isActive) {
        $statusIcon = "⚠️";
        $statusText = "Inactive Account";
    }
    
    $typeMatch = ($user['user_type'] == $testUser['expected_type']) ? "✅" : "❌";
    
    echo "<tr>";
    echo "<td><strong>$test_username</strong></td>";
    echo "<td>$test_password</td>";
    echo "<td>$statusIcon $statusText</td>";
    echo "<td>$typeMatch Type=" . $user['user_type'] . " (" . $testUser['role'] . ")</td>";
    
    if ($passwordMatch && $isActive) {
        $redirect = match($user['user_type']) {
            0 => 'master_dashboard.php',
            1 => 'owner_dashboard.php',
            2 => 'employee_dashboard.php',
            default => 'login.php?error=4'
        };
        echo "<td><a href='login_test_submit.php?test_user=$test_username' style='color:blue;text-decoration:underline'>Test Login →</a></td>";
    } else {
        echo "<td>-</td>";
    }
    
    echo "</tr>";
}

echo "</table>";

$conn->close();

echo "<h2>📋 Summary:</h2>";
echo "<ul>";
echo "<li>✅ If all users show 'OK', the authentication system is working</li>";
echo "<li>⚠️ If any show 'Wrong Password' or 'Inactive', update sql sample data</li>";
echo "<li>❌ If user not found, run schema_update_users.sql and sample_data.sql</li>";
echo "</ul>";

echo "<h2>🔄 Reset Sample Data:</h2>";
echo "<p>If you need to reset, run these SQL queries:</p>";
echo "<pre style='background:#f5f5f5;padding:10px;border-radius:5px;overflow-x:auto'>";
echo "-- Run this to insert fresh sample data\n";
echo "-- See sample_data.sql file\n";
echo "</pre>";

echo "<hr>";
echo "<p><a href='login.php' style='color:blue;text-decoration:underline'>← Back to Login</a></p>";
?>
