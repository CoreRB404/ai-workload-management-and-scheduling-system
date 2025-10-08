<?php
// Test the exact update logic from the controller
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'workload_management';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "🔍 Testing password update logic...\n";
    echo "================================\n";
    
    // Get user data (just like the controller does)
    $stmt = $pdo->prepare('SELECT user_id, name, email, password FROM users WHERE email = ?');
    $stmt->execute(['mchen@university.edu']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        echo "❌ User not found!\n";
        exit;
    }
    
    echo "✓ Found user: {$user['name']} (ID: {$user['user_id']})\n";
    echo "Current password hash: " . substr($user['password'], 0, 30) . "...\n";
    
    // Test the exact same update logic as the controller
    $newPassword = '123456';
    echo "\n🔧 Testing password update with: '$newPassword'\n";
    
    // Hash the password (same as controller)
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    echo "New hash: " . substr($hashedPassword, 0, 30) . "...\n";
    
    // Update the user (same as controller logic)
    $userData = [
        'name' => $user['name'],
        'email' => $user['email'],
        'password' => $hashedPassword
    ];
    
    $updateQuery = 'UPDATE users SET name = ?, email = ?, password = ? WHERE user_id = ?';
    $updateStmt = $pdo->prepare($updateQuery);
    $result = $updateStmt->execute([
        $userData['name'],
        $userData['email'], 
        $userData['password'],
        $user['user_id']
    ]);
    
    echo "Update result: " . ($result ? "✓ SUCCESS" : "❌ FAILED") . "\n";
    
    // Verify the password was actually saved
    $verifyStmt = $pdo->prepare('SELECT password FROM users WHERE user_id = ?');
    $verifyStmt->execute([$user['user_id']]);
    $verifyUser = $verifyStmt->fetch(PDO::FETCH_ASSOC);
    
    echo "\n🧪 Password verification:\n";
    echo "Saved hash: " . substr($verifyUser['password'], 0, 30) . "...\n";
    echo "Testing '$newPassword': " . (password_verify($newPassword, $verifyUser['password']) ? "✅ WORKS!" : "❌ FAILED!") . "\n";
    
    // Also test some common passwords that might be in the system
    echo "\n🔍 Testing other common passwords:\n";
    echo "Testing 'password': " . (password_verify('password', $verifyUser['password']) ? "✅ MATCH" : "❌ NO MATCH") . "\n";
    echo "Testing 'password123': " . (password_verify('password123', $verifyUser['password']) ? "✅ MATCH" : "❌ NO MATCH") . "\n";
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}
?>