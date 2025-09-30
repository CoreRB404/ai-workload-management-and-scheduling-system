<?php
/**
 * Password Reset Utility
 * Run this to reset demo account passwords
 * Access via: http://localhost/cccc/reset_passwords.php
 */

// Include CodeIgniter bootstrap
require_once __DIR__ . '/vendor/autoload.php';

// Create a password hash for 'password123'
$password = 'password123';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<h2>Password Reset Utility</h2>";
echo "<p><strong>New hash for 'password123':</strong><br><code>$hash</code></p>";

// Connect to database
try {
    $db = new PDO('mysql:host=localhost;dbname=workload_management', 'root', '');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Update all demo account passwords
    $stmt = $db->prepare("UPDATE users SET password = ? WHERE email IN ('admin@example.com', 'jdoe@example.com', 'jsmith@example.com')");
    $result = $stmt->execute([$hash]);
    
    if ($result) {
        echo "<div style='color: green; padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 5px; margin: 10px 0;'>";
        echo "<h3>✅ SUCCESS: Passwords Updated!</h3>";
        echo "<p>All demo account passwords have been reset to: <strong>password123</strong></p>";
        echo "</div>";
        
        // Verify the accounts
        $stmt = $db->query("SELECT name, email, role FROM users WHERE email IN ('admin@example.com', 'jdoe@example.com', 'jsmith@example.com')");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Demo Accounts:</h3>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Name</th><th>Email</th><th>Role</th><th>Password</th></tr>";
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($user['name']) . "</td>";
            echo "<td>" . htmlspecialchars($user['email']) . "</td>";
            echo "<td>" . htmlspecialchars($user['role']) . "</td>";
            echo "<td>password123</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<h3>Next Steps:</h3>";
        echo "<ol>";
        echo "<li><a href='/cccc/auth/login'>Go to Login Page</a></li>";
        echo "<li>Use any of the emails above with password: <strong>password123</strong></li>";
        echo "<li>You can delete this file after testing: <code>reset_passwords.php</code></li>";
        echo "</ol>";
        
    } else {
        echo "<div style='color: red; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px;'>";
        echo "<h3>❌ ERROR: Failed to update passwords</h3>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div style='color: red; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px;'>";
    echo "<h3>❌ DATABASE ERROR</h3>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "<h4>Troubleshooting:</h4>";
    echo "<ul>";
    echo "<li>Make sure XAMPP MySQL is running</li>";
    echo "<li>Check if 'workload_management' database exists</li>";
    echo "<li>Verify database connection settings</li>";
    echo "</ul>";
    echo "</div>";
}

// Test password verification
echo "<h3>Password Verification Test:</h3>";
if (password_verify('password123', $hash)) {
    echo "<p style='color: green;'>✅ Password verification works correctly!</p>";
} else {
    echo "<p style='color: red;'>❌ Password verification failed!</p>";
}
?>