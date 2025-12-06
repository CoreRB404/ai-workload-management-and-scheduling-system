<?php
// Direct test of AIScheduler
require_once __DIR__ . '/../vendor/autoload.php';

// Bootstrap CodeIgniter minimally
define('FCPATH', __DIR__ . DIRECTORY_SEPARATOR);
define('ROOTPATH', dirname(FCPATH) . DIRECTORY_SEPARATOR);
define('APPPATH', ROOTPATH . 'app' . DIRECTORY_SEPARATOR);
define('WRITEPATH', ROOTPATH . 'writable' . DIRECTORY_SEPARATOR);
define('SYSTEMPATH', ROOTPATH . 'vendor/codeigniter4/framework/system/');

// Load env
require_once SYSTEMPATH . 'Config/DotEnv.php';
(new \CodeIgniter\Config\DotEnv(ROOTPATH))->load();

// Load services
require_once SYSTEMPATH . 'Config/Services.php';
require_once APPPATH . 'Config/Services.php';

echo "<h1>Direct AI Scheduler Test</h1>";

// Create AIScheduler instance
require_once APPPATH . 'Libraries/AIScheduler.php';
require_once APPPATH . 'Models/ScheduleModel.php';

$scheduler = new \App\Libraries\AIScheduler();

echo "<h2>Calling generateSchedule()...</h2>";
echo "Semester: First Semester<br>";
echo "School Year: 2024-2025<br><br>";

$result = $scheduler->generateSchedule('First Semester', '2024-2025');

echo "<h3>Result:</h3>";
echo "<pre>";
print_r([
    'success' => $result['success'],
    'total_generated' => $result['total_generated'],
    'error_count' => count($result['errors']),
    'first_3_errors' => array_slice($result['errors'], 0, 3),
    'schedule_count' => count($result['schedules']),
    'statistics' => $result['statistics'] ?? []
]);
echo "</pre>";

// Check database
$db = \Config\Database::connect();
$query = $db->query("SELECT COUNT(*) as count FROM schedules WHERE status = 'draft'");
$row = $query->getRow();

echo "<h3>Database Check:</h3>";
echo "Draft schedules in DB: " . $row->count . "<br>";

if ($row->count > 0) {
    echo "<br><strong style='color: green;'>SUCCESS! Schedules were inserted!</strong>";
} else {
    echo "<br><strong style='color: red;'>FAILED! No schedules in database.</strong>";
}
