<?php
/*
 * KENYA CIVIL REGISTRATION SYSTEM
 * Reset All Passwords to Default
 * Run this script once to fix password issues
 */

require_once 'login.php';

$conn = getDBConnection();

echo "<h1>Resetting All User Passwords</h1>";

// Define users and their default passwords
$users = [
    ['admin', 'admin123', 'System Administrator', 'admin@interior.go.ke', null, 'admin'],
    ['registrar', 'registrar123', 'John Registrar', 'john.registrar@interior.go.ke', '0712345678', 'registrar'],
    ['clerk', 'clerk123', 'Mary Clerk', 'mary.clerk@interior.go.ke', '0723456789', 'clerk'],
    ['viewer', 'viewer123', 'Peter Viewer', 'peter.viewer@interior.go.ke', '0734567890', 'viewer'],
    ['EDWARD', 'edward123', 'Edward Mugao', 'edward.mugao@interior.go.ke', '0745678901', 'admin']
];

echo "<pre>";

foreach ($users as $user) {
    $username = $user[0];
    $password = $user[1];
    $full_name = $user[2];
    $email = $user[3];
    $phone = $user[4];
    $role = $user[5];
    
    // Hash the password properly
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Check if user exists
    $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $check->bind_param("s", $username);
    $check->execute();
    $result = $check->get_result();
    
    if ($result->num_rows > 0) {
        // Update existing user
        $update = $conn->prepare("UPDATE users SET password = ?, full_name = ?, email = ?, phone = ?, role = ?, is_active = 1 WHERE username = ?");
        $update->bind_param("ssssss", $hashed_password, $full_name, $email, $phone, $role, $username);
        
        if ($update->execute()) {
            echo "✓ Updated user: $username - Password: $password - Hash: " . substr($hashed_password, 0, 20) . "...\n";
        } else {
            echo "✗ Failed to update user: $username - " . $conn->error . "\n";
        }
        $update->close();
    } else {
        // Insert new user
        $insert = $conn->prepare("INSERT INTO users (username, password, full_name, email, phone, role, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
        $insert->bind_param("ssssss", $username, $hashed_password, $full_name, $email, $phone, $role);
        
        if ($insert->execute()) {
            echo "✓ Created user: $username - Password: $password\n";
        } else {
            echo "✗ Failed to create user: $username - " . $conn->error . "\n";
        }
        $insert->close();
    }
    $check->close();
}

// Verify the passwords work
echo "\n\n--- Verifying Passwords ---\n";

foreach ($users as $user) {
    $username = $user[0];
    $password = $user[1];
    
    $verify = $conn->prepare("SELECT password FROM users WHERE username = ?");
    $verify->bind_param("s", $username);
    $verify->execute();
    $result = $verify->get_result();
    
    if ($row = $result->fetch_assoc()) {
        if (password_verify($password, $row['password'])) {
            echo "✓ Password works for $username\n";
        } else {
            echo "✗ Password verification FAILED for $username\n";
            echo "  Stored hash: " . $row['password'] . "\n";
            echo "  Test password: $password\n";
            
            // Try to regenerate hash
            $new_hash = password_hash($password, PASSWORD_DEFAULT);
            $fix = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
            $fix->bind_param("ss", $new_hash, $username);
            $fix->execute();
            echo "  → Regenerated hash for $username\n";
        }
    }
    $verify->close();
}

echo "\n✅ Password reset complete!\n";
echo "You can now login with:\n";
echo "admin / admin123\n";
echo "registrar / registrar123\n";
echo "clerk / clerk123\n";
echo "viewer / viewer123\n";
echo "EDWARD / edward123\n";
echo "</pre>";

echo '<p><a href="login.php" class="btn btn-primary">Go to Login Page</a></p>';
?>