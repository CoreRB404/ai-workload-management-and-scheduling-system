<?php
// Debug AI Scheduler
echo "<h1>AI Scheduler Debug</h1>";

// Test 1: Check Python
echo "<h2>1. Python Test</h2>";
$pythonTest = shell_exec('python --version 2>&1');
echo "Python version: " . htmlspecialchars($pythonTest) . "<br>";

// Test 2: Check ML Script exists
echo "<h2>2. ML Script Path</h2>";
$scriptPath = dirname(__DIR__) . '/ml_scheduler.py';
echo "Script path: " . htmlspecialchars($scriptPath) . "<br>";
echo "File exists: " . (file_exists($scriptPath) ? 'YES' : 'NO') . "<br>";

// Test 3: Run ML Script
echo "<h2>3. Run ML Script</h2>";
$semester = 'First Semester';
// dynamic default school year
$month = (int) date('n');
$year = (int) date('Y');
if ($month >= 6) {
    $schoolYear = sprintf('%d-%d', $year, $year + 1);
} else {
    $schoolYear = sprintf('%d-%d', $year - 1, $year);
}
$command = sprintf('python "%s" generate "%s" "%s" 2>&1', $scriptPath, $semester, $schoolYear);
echo "Command: " . htmlspecialchars($command) . "<br><br>";

$output = shell_exec($command);
echo "Output length: " . strlen($output) . " bytes<br>";
echo "First 1000 chars:<br><pre>" . htmlspecialchars(substr($output, 0, 1000)) . "</pre>";

$result = json_decode($output, true);
echo "<br>JSON parsed: " . ($result ? 'YES' : 'NO') . "<br>";
if ($result) {
    echo "Success: " . ($result['success'] ? 'YES' : 'NO') . "<br>";
    echo "Total schedules: " . ($result['total'] ?? 0) . "<br>";
    if (isset($result['error'])) {
        echo "Error: " . htmlspecialchars($result['error']) . "<br>";
    }
}

// Test 4: Database connection
echo "<h2>4. Database Test</h2>";
require_once dirname(__DIR__) . '/vendor/autoload.php';

// Bootstrap CodeIgniter
define('FCPATH', __DIR__ . DIRECTORY_SEPARATOR);
define('ROOTPATH', dirname(FCPATH) . DIRECTORY_SEPARATOR);
define('APPPATH', ROOTPATH . 'app' . DIRECTORY_SEPARATOR);
define('WRITEPATH', ROOTPATH . 'writable' . DIRECTORY_SEPARATOR);
define('SYSTEMPATH', ROOTPATH . 'vendor/codeigniter4/framework/system/');

require_once SYSTEMPATH . 'Config/DotEnv.php';
(new \CodeIgniter\Config\DotEnv(ROOTPATH))->load();

$db = \Config\Database::connect();
echo "Database connected: " . ($db ? 'YES' : 'NO') . "<br>";

// Check schedules table
$query = $db->query("SELECT COUNT(*) as count FROM schedules WHERE status = 'draft'");
$row = $query->getRow();
echo "Current draft schedules: " . $row->count . "<br>";

// Test 5: Try inserting one schedule
echo "<h2>5. Test Insert</h2>";
if ($result && isset($result['schedules'][0])) {
    $testSchedule = $result['schedules'][0];
    echo "Test schedule data:<br><pre>" . print_r($testSchedule, true) . "</pre>";
    
    $builder = $db->table('schedules');
    $insertResult = $builder->insert($testSchedule);
    echo "Insert result: " . ($insertResult ? 'SUCCESS' : 'FAILED') . "<br>";
    
    if (!$insertResult) {
        echo "Database error: " . $db->error()['message'] . "<br>";
    } else {
        echo "Inserted ID: " . $db->insertID() . "<br>";
    }
}
