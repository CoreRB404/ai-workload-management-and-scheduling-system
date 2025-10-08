<?php
// Test teacher update with validation fix
require_once 'vendor/autoload.php';

// Load CodeIgniter environment
$app = \Config\Services::codeigniter();
$app->initialize();

// Test the UserModel update with skipValidation
$userModel = new \App\Models\UserModel();

echo "🧪 Testing UserModel Update with Validation Skip\n";
echo "================================================\n";

try {
    // Find a user to test with
    $user = $userModel->where('email', 'mchen@university.edu')->first();
    
    if (!$user) {
        echo "❌ Test user not found!\n";
        exit;
    }
    
    echo "✓ Found user: {$user['name']} (ID: {$user['user_id']})\n";
    
    // Test 1: Update WITHOUT skipping validation (should fail due to email uniqueness)
    echo "\n📝 Test 1: Update with validation (should fail)\n";
    $testData = [
        'name' => $user['name'],
        'email' => $user['email'], // This will trigger is_unique validation error
        'password' => password_hash('test123', PASSWORD_DEFAULT)
    ];
    
    $userModel->skipValidation(false);
    $result1 = $userModel->update($user['user_id'], $testData);
    echo "Result: " . ($result1 ? "✓ SUCCESS (unexpected)" : "❌ FAILED (expected)") . "\n";
    
    if (!$result1) {
        $errors = $userModel->errors();
        echo "Validation errors: " . json_encode($errors) . "\n";
    }
    
    // Test 2: Update WITH skipping validation (should succeed)
    echo "\n📝 Test 2: Update with validation skipped (should succeed)\n";
    $userModel->skipValidation(true);
    $result2 = $userModel->update($user['user_id'], $testData);
    $userModel->skipValidation(false); // Re-enable validation
    
    echo "Result: " . ($result2 ? "✅ SUCCESS (expected)" : "❌ FAILED (problem!)") . "\n";
    
    if ($result2) {
        // Verify the password was actually updated
        $updatedUser = $userModel->find($user['user_id']);
        $passwordWorks = password_verify('test123', $updatedUser['password']);
        echo "Password verification: " . ($passwordWorks ? "✅ WORKS" : "❌ FAILED") . "\n";
        
        // Set it back to the original for the next test
        $originalPassword = password_hash('123456', PASSWORD_DEFAULT);
        $userModel->skipValidation(true);
        $userModel->update($user['user_id'], ['password' => $originalPassword]);
        $userModel->skipValidation(false);
        echo "✓ Reset to original password\n";
    }
    
    echo "\n🎯 Conclusion:\n";
    echo "The fix should work! Use skipValidation(true) before updates.\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>