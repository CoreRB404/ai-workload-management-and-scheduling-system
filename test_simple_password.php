<?php
// Simpler test - check what happens when we update via CodeIgniter Model
// We'll simulate the exact POST data

echo "=== SIMULATING TEACHER PASSWORD UPDATE ===\n\n";

// Connect to database
$mysqli = new mysqli('127.0.0.1', 'root', '', 'workload_management');

// Get teacher 1
$result = $mysqli->query("SELECT t.teacher_id, t.user_id, u.name, u.email, u.password 
                          FROM teachers t 
                          JOIN users u ON t.user_id = u.user_id 
                          WHERE t.teacher_id = 1");
$teacher = $result->fetch_assoc();

echo "Current State:\n";
echo "Teacher ID: " . $teacher['teacher_id'] . "\n";
echo "User ID: " . $teacher['user_id'] . "\n";
echo "Name: " . $teacher['name'] . "\n";
echo "Email: " . $teacher['email'] . "\n";
echo "Password Hash: " . substr($teacher['password'], 0, 40) . "...\n\n";

// Simulate form submission with new password
$newPassword = 'TestPassword123';
$newHash = password_hash($newPassword, PASSWORD_DEFAULT);

echo "Simulating Update:\n";
echo "New Password (plain): " . $newPassword . "\n";
echo "New Hash: " . substr($newHash, 0, 40) . "...\n\n";

// Execute update (what the controller SHOULD do)
$stmt = $mysqli->prepare("UPDATE users SET name = ?, email = ?, password = ? WHERE user_id = ?");
$stmt->bind_param("sssi", $teacher['name'], $teacher['email'], $newHash, $teacher['user_id']);
$success = $stmt->execute();

echo "Update SQL executed: " . ($success ? "SUCCESS" : "FAILED") . "\n";
echo "Rows affected: " . $stmt->affected_rows . "\n\n";

// Verify
$result = $mysqli->query("SELECT password FROM users WHERE user_id = " . $teacher['user_id']);
$updated = $result->fetch_assoc();

echo "Verification:\n";
echo "New Password Hash in DB: " . substr($updated['password'], 0, 40) . "...\n";
echo "Hash changed: " . ($teacher['password'] !== $updated['password'] ? "YES ✓" : "NO ✗") . "\n";
echo "Password verifies: " . (password_verify($newPassword, $updated['password']) ? "YES ✓" : "NO ✗") . "\n";

$mysqli->close();

echo "\n=== If this works, the problem is in AdminController.php ===\n";
