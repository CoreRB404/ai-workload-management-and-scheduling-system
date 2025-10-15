<?php
// Simple database connectivity test
echo "<h1>Database Connection Test</h1>";

try {
    // Test database connection using CodeIgniter
    $db = \Config\Database::connect();
    
    echo "<p style='color: green;'>✅ Database connection successful!</p>";
    
    // Test if schedules table exists
    if ($db->tableExists('schedules')) {
        echo "<p style='color: green;'>✅ Schedules table exists!</p>";
        
        // Get count of schedules
        $count = $db->table('schedules')->countAllResults();
        echo "<p>📊 Total schedules in database: <strong>$count</strong></p>";
        
        if ($count > 0) {
            // Get a sample schedule
            $sample = $db->table('schedules')->limit(1)->get()->getRowArray();
            echo "<h3>Sample Schedule:</h3>";
            echo "<pre>" . print_r($sample, true) . "</pre>";
        }
    } else {
        echo "<p style='color: red;'>❌ Schedules table does not exist!</p>";
    }
    
    // Test other required tables
    $tables = ['teachers', 'classes', 'rooms', 'users'];
    foreach ($tables as $table) {
        if ($db->tableExists($table)) {
            $count = $db->table($table)->countAllResults();
            echo "<p style='color: green;'>✅ {$table} table exists ({$count} records)</p>";
        } else {
            echo "<p style='color: red;'>❌ {$table} table does not exist!</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database connection failed!</p>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
}

echo "<p><a href='/cccc/admin/generate-schedule'>Back to Generate Schedule</a></p>";
?>