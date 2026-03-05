<?php
/*
 * Simple Login Test Script
 * Run this to test if passwords are working
 */

require_once 'login.php';

echo "<h1>Login Test Script</h1>";

$conn = getDBConnection();

// Test users
$test_users = [
    ['admin', 'admin123'],
    ['registrar', 'registrar123'],
    ['clerk', 'clerk123'],
    ['viewer', 'viewer123'],
    ['EDWARD', 'edward123']
];

echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
echo "<tr><th>Username</th><th>Password</th><th>Status</th><th>Stored Hash</th></tr>";

foreach ($test_users as $test) {
    $username = $test[0];
    $password = $test[1];
    
    $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $hash = $row['password'];
        $verify = password_verify($password, $hash);
        
        $status = $verify ? '✅ WORKING' : '❌ FAILED';
        $color = $verify ? 'green' : 'red';
        
        echo "<tr>";
        echo "<td><strong>" . $row['username'] . "</strong></td>";
        echo "<td>$password</td>";
        echo "<td style='color: $color; font-weight: bold;'>$status</td>";
        echo "<td><code>" . substr($hash, 0, 30) . "...</code></td>";
        echo "</tr>";
        
        // If not working, fix it
        if (!$verify) {
            $new_hash = password_hash($password, PASSWORD_DEFAULT);
            $update = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
            $update->bind_param("ss", $new_hash, $username);
            $update->execute();
            echo "<tr><td colspan='4' style='color: blue;'>→ Fixed password for $username</td></tr>";
        }
    } else {
        echo "<tr>";
        echo "<td>$username</td>";
        echo "<td>$password</td>";
        echo "<td colspan='2' style='color: orange;'>User not found in database</td>";
        echo "</tr>";
    }
    $stmt->close();
}

echo "</table>";

echo "<p><a href='reset_passwords.php'>Run Complete Password Reset</a> | <a href='login.php'>Go to Login</a></p>";
?>