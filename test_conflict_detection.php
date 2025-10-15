<?php

// Simple test to check if conflict detection is working
require_once 'vendor/autoload.php';

// Initialize CodeIgniter manually for testing
$app = \Config\Services::codeigniter();
$app->initialize();

echo "<h1>Conflict Detection Test</h1>";

try {
    // Test the ConflictDetector library
    $conflictDetector = new \App\Libraries\ConflictDetector();
    $analysis = $conflictDetector->analyzeScheduleConflicts();
    
    echo "<h2>Analysis Results:</h2>";
    echo "<pre>";
    print_r($analysis);
    echo "</pre>";
    
    echo "<h2>Conflict Statistics:</h2>";
    $stats = $conflictDetector->getConflictStatistics();
    echo "<pre>";
    print_r($stats);
    echo "</pre>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
    echo "<p>Stack trace:</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<p><a href='/cccc/admin/generate-schedule'>Go to Generate Schedule Page</a></p>";
?>