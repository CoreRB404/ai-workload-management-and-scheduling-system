<?php
// Simple test of the update issue
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'workload_management';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "🔧 Testing the Teacher Update Issue\n";
    echo "===================================\n";
    
    // Find a teacher to test with
    $stmt = $pdo->prepare('
        SELECT u.user_id, u.name, u.email, t.teacher_id 
        FROM users u 
        JOIN teachers t ON u.user_id = t.user_id 
        WHERE u.email = ?
    ');
    $stmt->execute(['mchen@university.edu']);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$teacher) {
        echo "❌ Teacher not found!\n";
        exit;
    }
    
    echo "✓ Found teacher: {$teacher['name']} (User ID: {$teacher['user_id']}, Teacher ID: {$teacher['teacher_id']})\n";
    
    // Test updating the user record (simulating what the controller does)
    echo "\n📝 Testing user update...\n";
    
    $userData = [
        'name' => $teacher['name'],
        'email' => $teacher['email'],
        'password' => password_hash('newpass123', PASSWORD_DEFAULT)
    ];
    
    $updateStmt = $pdo->prepare('UPDATE users SET name = ?, email = ?, password = ? WHERE user_id = ?');
    $result = $updateStmt->execute([
        $userData['name'],
        $userData['email'],
        $userData['password'],
        $teacher['user_id']
    ]);
    
    echo "User update result: " . ($result ? "✅ SUCCESS" : "❌ FAILED") . "\n";
    
    if ($result) {
        // Test updating teacher record
        echo "\n📝 Testing teacher update...\n";
        
        $teacherData = [
            'specialization' => 'Computer Science',
            'max_hours_per_week' => 25,
            'availability' => 'Mon AM, Wed PM, Fri AM'
        ];
        
        $teacherUpdateStmt = $pdo->prepare('UPDATE teachers SET specialization = ?, max_hours_per_week = ?, availability = ? WHERE teacher_id = ?');
        $teacherResult = $teacherUpdateStmt->execute([
            $teacherData['specialization'],
            $teacherData['max_hours_per_week'],
            $teacherData['availability'],
            $teacher['teacher_id']
        ]);
        
        echo "Teacher update result: " . ($teacherResult ? "✅ SUCCESS" : "❌ FAILED") . "\n";
        
        // Verify password works
        $verifyStmt = $pdo->prepare('SELECT password FROM users WHERE user_id = ?');
        $verifyStmt->execute([$teacher['user_id']]);
        $verifyUser = $verifyStmt->fetch(PDO::FETCH_ASSOC);
        
        $passwordWorks = password_verify('newpass123', $verifyUser['password']);
        echo "Password verification: " . ($passwordWorks ? "✅ WORKS" : "❌ FAILED") . "\n";
        
        echo "\n🎯 Conclusion: Direct database updates work fine.\n";
        echo "The issue is likely with CodeIgniter validation rules.\n";
    }
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}
?>