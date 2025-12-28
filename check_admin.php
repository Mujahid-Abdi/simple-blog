<?php
/**
 * Check Admin User Script
 * 
 * This script checks if the admin user exists and verifies the password hash
 */

require_once 'config/db.php';

try {
    // Get database connection
    $db = getDB();
    if (!$db) {
        die("Database connection failed");
    }

    echo "<h2>Admin User Check</h2>";
    
    // Check if admin user exists
    $stmt = $db->prepare("SELECT id, name, email, password, role, status FROM users WHERE email = ?");
    $stmt->execute(['admin@blog.com']);
    $admin = $stmt->fetch();

    if ($admin) {
        echo "<p><strong>✓ Admin user found:</strong></p>";
        echo "<ul>";
        echo "<li>ID: " . $admin['id'] . "</li>";
        echo "<li>Name: " . $admin['name'] . "</li>";
        echo "<li>Email: " . $admin['email'] . "</li>";
        echo "<li>Role: " . $admin['role'] . "</li>";
        echo "<li>Status: " . ($admin['status'] ?? 'active') . "</li>";
        echo "<li>Password Hash: " . substr($admin['password'], 0, 20) . "...</li>";
        echo "</ul>";
        
        // Test password verification
        $testPassword = 'admin123';
        if (password_verify($testPassword, $admin['password'])) {
            echo "<p><strong>✓ Password 'admin123' is correct</strong></p>";
        } else {
            echo "<p><strong>✗ Password 'admin123' does NOT match</strong></p>";
            echo "<p>Creating new password hash...</p>";
            
            // Update with correct password hash
            $newHash = password_hash($testPassword, PASSWORD_DEFAULT);
            $updateStmt = $db->prepare("UPDATE users SET password = ? WHERE email = ?");
            $updateStmt->execute([$newHash, 'admin@blog.com']);
            
            echo "<p><strong>✓ Password updated successfully</strong></p>";
        }
    } else {
        echo "<p><strong>✗ Admin user NOT found</strong></p>";
        echo "<p>Creating admin user...</p>";
        
        // Create admin user
        $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $db->prepare("
            INSERT INTO users (name, email, password, role, status, email_verified, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $result = $stmt->execute([
            'Admin User',
            'admin@blog.com',
            $hashedPassword,
            'admin',
            'active',
            true
        ]);
        
        if ($result) {
            echo "<p><strong>✓ Admin user created successfully</strong></p>";
            echo "<p>Login: admin@blog.com / admin123</p>";
        } else {
            echo "<p><strong>✗ Failed to create admin user</strong></p>";
        }
    }
    
    // Check total users
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM users");
    $stmt->execute();
    $count = $stmt->fetch();
    echo "<p><strong>Total users in database:</strong> " . $count['total'] . "</p>";
    
    // List all users
    $stmt = $db->prepare("SELECT id, name, email, role FROM users ORDER BY id");
    $stmt->execute();
    $users = $stmt->fetchAll();
    
    echo "<h3>All Users:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr>";
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . $user['name'] . "</td>";
        echo "<td>" . $user['email'] . "</td>";
        echo "<td>" . $user['role'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";

} catch (Exception $e) {
    echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
}
?>