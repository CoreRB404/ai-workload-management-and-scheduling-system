<?php
// Direct test of the teacher update functionality
require_once 'vendor/autoload.php';

// Initialize CodeIgniter
$pathsConfig = 'app/Config/Paths.php';
require realpath($pathsConfig) ?: $pathsConfig;

$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app = require realpath($bootstrap) ?: $bootstrap;

// Get database instance
$db = \Config\Database::connect();

// Find a teacher
$teacherId = 1; // Prof. Michael Chen
$teacher = $db->table('teachers')->where('teacher_id', $teacherId)->get()->getRowArray();
$user = $db->table('users')->where('user_id', $teacher['user_id'])->get()->getRowArray();

echo "=== TESTING PASSWORD UPDATE VIA CODEIGNITER ===\n\n";
echo "Teacher ID: " . $teacherId . "\n";
echo "User ID: " . $user['user_id'] . "\n";
echo "Name: " . $user['name'] . "\n";
echo "Email: " . $user['email'] . "\n";
echo "Current Password Hash: " . substr($user['password'], 0, 30) . "...\n\n";

// Simulate what the controller does
$newPassword = 'NewPassword123';
$userData = [
    'name' => $user['name'],
    'email' => $user['email'],
    'password' => password_hash($newPassword, PASSWORD_DEFAULT)
];

echo "New Password: " . $newPassword . "\n";
echo "New Hash: " . substr($userData['password'], 0, 30) . "...\n\n";

// Try updating via UserModel
$userModel = new \App\Models\UserModel();

echo "Attempting update via UserModel...\n";
$result = $userModel->skipValidation(true)->update($user['user_id'], $userData);

if ($result) {
    echo "✓ Update returned: TRUE\n";
} else {
    echo "✗ Update returned: FALSE\n";
    echo "Errors: " . print_r($userModel->errors(), true) . "\n";
}

// Verify in database
$updatedUser = $db->table('users')->where('user_id', $user['user_id'])->get()->getRowArray();

echo "\n=== VERIFICATION ===\n";
echo "Updated Password Hash: " . substr($updatedUser['password'], 0, 30) . "...\n";

if ($user['password'] !== $updatedUser['password']) {
    echo "✓ Password hash CHANGED in database\n";
} else {
    echo "✗ Password hash NOT CHANGED in database\n";
}

if (password_verify($newPassword, $updatedUser['password'])) {
    echo "✓ New password VERIFIES correctly\n";
} else {
    echo "✗ New password does NOT verify\n";
}

echo "\n=== TEST COMPLETE ===\n";
