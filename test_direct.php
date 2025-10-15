<?php

// Simple test that calls the AdminController method directly
echo "<h1>Direct ConflictDetector Test</h1>";

// Set the environment to development for logging
putenv('CI_ENVIRONMENT=development');

try {
    // Include CodeIgniter bootstrap  
    require_once 'public/index.php';
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Bootstrap failed: " . $e->getMessage() . "</p>";
}

echo "<p><a href='/cccc/admin/generate-schedule'>Back to Generate Schedule</a></p>";
?>