<?php
// Simple test of Python execution
define('ROOTPATH', __DIR__ . '/');

$pythonPath = 'python';
$scriptPath = ROOTPATH . 'ml_scheduler.py';
$semester = 'First Semester';
$schoolYear = '2024-2025';

$command = sprintf(
    '%s "%s" generate "%s" "%s" 2>&1',
    $pythonPath,
    $scriptPath,
    $semester,
    $schoolYear
);

echo "Command being executed:\n";
echo $command . "\n\n";

echo "Output:\n";
$output = shell_exec($command);
echo $output . "\n\n";

echo "Decoding JSON:\n";
$result = json_decode($output, true);

if ($result === null) {
    echo "ERROR: Failed to decode JSON\n";
    echo "JSON Error: " . json_last_error_msg() . "\n";
} else {
    echo "Success: " . ($result['success'] ? 'YES' : 'NO') . "\n";
    echo "Total schedules: " . ($result['total'] ?? 0) . "\n";
    
    if (isset($result['error'])) {
        echo "Error: " . $result['error'] . "\n";
    }
}
