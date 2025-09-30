<?php

/**
 * Simple test script to verify the application setup
 * Access via: http://localhost/cccc/test_setup.php
 */

// Load CodeIgniter
require_once __DIR__ . '/vendor/autoload.php';

// Bootstrap the application
$app = \Config\Services::codeigniter();
$app->initialize();

// Test database connection
try {
    $db = \Config\Database::connect();
    $query = $db->query("SELECT COUNT(*) as count FROM users");
    $result = $query->getRow();
    
    echo "<h2>✅ Database Connection: SUCCESS</h2>";
    echo "<p>Found {$result->count} users in database</p>";
    
    // Test if tables exist
    $tables = ['users', 'teachers', 'classes', 'rooms', 'schedules'];
    echo "<h3>Table Status:</h3>";
    foreach ($tables as $table) {
        if ($db->tableExists($table)) {
            $count = $db->table($table)->countAllResults();
            echo "<p>✅ {$table}: {$count} records</p>";
        } else {
            echo "<p>❌ {$table}: NOT FOUND</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<h2>❌ Database Connection: FAILED</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "<h3>Troubleshooting:</h3>";
    echo "<ul>";
    echo "<li>Make sure XAMPP MySQL is running</li>";
    echo "<li>Check if 'workload_management' database exists</li>";
    echo "<li>Verify database credentials in app/Config/Database.php</li>";
    echo "</ul>";
}

// Test routes
echo "<h3>Application Routes:</h3>";
echo "<ul>";
echo "<li><a href='/cccc/auth/login'>Login Page</a></li>";
echo "<li><a href='/cccc/auth/register'>Registration Page</a></li>";
echo "<li><a href='/cccc/'>Home (should redirect to login)</a></li>";
echo "</ul>";

echo "<h3>Demo Accounts:</h3>";
echo "<ul>";
echo "<li><strong>Admin:</strong> admin@example.com / password123</li>";
echo "<li><strong>Teacher:</strong> jdoe@example.com / password123</li>";
echo "<li><strong>Staff:</strong> jsmith@example.com / password123</li>";
echo "</ul>";

echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>If database connection failed, create the 'workload_management' database and import the SQL schema</li>";
echo "<li>If tables are missing, run the SQL CREATE statements from SETUP_INSTRUCTIONS.md</li>";
echo "<li>If everything shows ✅, try accessing <a href='/cccc/'>the main application</a></li>";
echo "</ol>";
?>