<?php
// Database connection using the correct database name
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'workload_management'; // Found in Database.php

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Connected to database: $database\n";
    echo "==========================================\n";
    
    // Check for the user
    $stmt = $pdo->prepare('SELECT user_id, name, email, password FROM users WHERE email = ?');
    $stmt->execute(['mchen@university.edu']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo "\n✓ User found:\n";
        echo "ID: " . $user['user_id'] . "\n";
        echo "Name: " . $user['name'] . "\n";
        echo "Email: " . $user['email'] . "\n";
        echo "Password Hash: " . substr($user['password'], 0, 30) . "...\n";
        echo "Hash Length: " . strlen($user['password']) . "\n";
        
        echo "\n🔍 Testing passwords:\n";
        echo "Testing '123456': " . (password_verify('123456', $user['password']) ? '✓ MATCH' : '✗ NO MATCH') . "\n";
        echo "Testing 'password': " . (password_verify('password', $user['password']) ? '✓ MATCH' : '✗ NO MATCH') . "\n";
        echo "Testing 'password123': " . (password_verify('password123', $user['password']) ? '✓ MATCH' : '✗ NO MATCH') . "\n";
        
        // Check if it's a plain text password
        if ($user['password'] === '123456') {
            echo "\n⚠️  PASSWORD IS STORED AS PLAIN TEXT!\n";
            echo "This is the problem! Need to hash it properly.\n";
            
            // Fix it automatically
            $hashedPassword = password_hash('123456', PASSWORD_DEFAULT);
            $updateStmt = $pdo->prepare('UPDATE users SET password = ? WHERE user_id = ?');
            $updateStmt->execute([$hashedPassword, $user['user_id']]);
            echo "✓ Password has been hashed and updated in database!\n";
            echo "You can now login with: mchen@university.edu / 123456\n";
            
        } elseif (strlen($user['password']) < 50) {
            echo "\n⚠️  PASSWORD MIGHT BE INCORRECTLY STORED!\n";
            echo "Expected hash length is usually 60+ characters.\n";
            echo "Current length: " . strlen($user['password']) . "\n";
            
            // Show what a proper hash looks like
            $properHash = password_hash('123456', PASSWORD_DEFAULT);
            echo "Proper hash example: " . substr($properHash, 0, 30) . "... (length: " . strlen($properHash) . ")\n";
            
        } else {
            echo "\n✓ Password appears to be properly hashed.\n";
            echo "The issue might be that you're not using the correct password.\n";
            echo "Try using the original password or reset it through the admin interface.\n";
        }
        
    } else {
        echo "\n❌ User 'mchen@university.edu' not found!\n";
        
        // Show all users
        echo "\nAll users in database:\n";
        $stmt = $pdo->query('SELECT user_id, name, email, role FROM users ORDER BY user_id');
        while ($u = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "- {$u['name']} ({$u['email']}) - Role: {$u['role']}\n";
        }
    }
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "\n";
}
?>