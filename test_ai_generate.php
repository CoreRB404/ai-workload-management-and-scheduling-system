<?php
// Test the AI scheduler directly
require __DIR__ . '/vendor/autoload.php';

// Load CodeIgniter
$pathsConfig = __DIR__ . '/app/Config/Paths.php';
require realpath($pathsConfig) ?: $pathsConfig;

$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . '/bootstrap.php';
require realpath($bootstrap) ?: $bootstrap;

$app = Config\Services::codeigniter();
$app->initialize();

// Test the AIScheduler
use App\Libraries\AIScheduler;

$aiScheduler = new AIScheduler();
$result = $aiScheduler->generateSchedule('First Semester', '2024-2025');

echo "=== AI Scheduler Test Results ===\n\n";
echo "Success: " . ($result['success'] ? 'YES' : 'NO') . "\n";
echo "Total Generated: " . ($result['total_generated'] ?? 0) . "\n";

if (!empty($result['errors'])) {
    echo "\nErrors:\n";
    foreach ($result['errors'] as $error) {
        echo "  - $error\n";
    }
}

if (!empty($result['schedules'])) {
    echo "\nFirst 3 schedules:\n";
    for ($i = 0; $i < min(3, count($result['schedules'])); $i++) {
        echo "  " . ($i + 1) . ". Teacher: " . $result['schedules'][$i]['teacher_id'] . 
             ", Subject: " . $result['schedules'][$i]['subject_id'] . 
             ", Room: " . $result['schedules'][$i]['room_id'] . 
             ", Day: " . $result['schedules'][$i]['day_of_week'] . "\n";
    }
}

if (isset($result['statistics'])) {
    echo "\nStatistics:\n";
    foreach ($result['statistics'] as $key => $value) {
        echo "  - $key: $value\n";
    }
}

// Check what was actually saved to the database
use App\Models\ScheduleModel;
$scheduleModel = new ScheduleModel();
$draftCount = $scheduleModel->where('status', 'draft')
                            ->where('semester', 'First Semester')
                            ->where('school_year', '2024-2025')
                            ->countAllResults();

echo "\n=== Database Check ===\n";
echo "Draft schedules in DB: $draftCount\n";

// Get validation errors if any
$errors = $scheduleModel->errors();
if (!empty($errors)) {
    echo "\nValidation Errors:\n";
    print_r($errors);
}
