<?php
// Fix password for mchen@university.edu
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'workload_management';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Hash the password properly
    $newPassword = '123456';
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    
    // Update the user's password
    $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE email = ?');
    $result = $stmt->execute([$hashedPassword, 'mchen@university.edu']);
    
    if ($result) {
        echo "✅ SUCCESS!\n";
        echo "Password updated for: mchen@university.edu\n";
        echo "New password: $newPassword\n";
        echo "Hash: " . substr($hashedPassword, 0, 30) . "...\n";
        echo "\nYou can now login with:\n";
        echo "Email: mchen@university.edu\n";
        echo "Password: $newPassword\n";
        
        // Verify it works
        echo "\n🔍 Testing new password:\n";
        echo "Testing '$newPassword': " . (password_verify($newPassword, $hashedPassword) ? '✅ WORKS!' : '❌ FAILED') . "\n";
    } else {
        echo "❌ Failed to update password\n";
    }
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>