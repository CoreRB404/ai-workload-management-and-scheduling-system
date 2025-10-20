<?php
// Test script to verify password update in database
require_once 'vendor/autoload.php';

// Database connection
$mysqli = new mysqli('127.0.0.1', 'root', '', 'workload_management');

if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

// Get a teacher user
$result = $mysqli->query("SELECT user_id, name, email, password FROM users WHERE role='teacher' LIMIT 1");
$user = $result->fetch_assoc();

echo "=== BEFORE UPDATE ===\n";
echo "User ID: " . $user['user_id'] . "\n";
echo "Name: " . $user['name'] . "\n";
echo "Email: " . $user['email'] . "\n";
echo "Current Password Hash: " . substr($user['password'], 0, 30) . "...\n\n";

// Test password
$newPassword = 'testpass123';
$newHash = password_hash($newPassword, PASSWORD_DEFAULT);

echo "New Password: " . $newPassword . "\n";
echo "New Hash: " . substr($newHash, 0, 30) . "...\n\n";

// Update password
$stmt = $mysqli->prepare("UPDATE users SET password = ? WHERE user_id = ?");
$stmt->bind_param("si", $newHash, $user['user_id']);
$stmt->execute();

echo "Update executed...\n";

// Verify update
$result = $mysqli->query("SELECT password FROM users WHERE user_id = " . $user['user_id']);
$updatedUser = $result->fetch_assoc();

echo "\n=== AFTER UPDATE ===\n";
echo "Updated Password Hash: " . substr($updatedUser['password'], 0, 30) . "...\n";

// Verify password
if (password_verify($newPassword, $updatedUser['password'])) {
    echo "✓ Password verification: SUCCESS\n";
} else {
    echo "✗ Password verification: FAILED\n";
}

// Check if hash changed
if ($user['password'] !== $updatedUser['password']) {
    echo "✓ Password hash changed in database: YES\n";
} else {
    echo "✗ Password hash changed in database: NO\n";
}

$mysqli->close();
echo "\n=== TEST COMPLETE ===\n";
