<?php
// Force fresh data test
require_once 'vendor/autoload.php';

$app = \CodeIgniter\Config\Services::codeigniter();
$app->initialize();

// Load models directly
$scheduleModel = new \App\Models\ScheduleModel();

echo "<h2>Fresh Schedule Data Test</h2>";

// Get fresh data
$schedules = $scheduleModel->getCompleteSchedule();

echo "<h3>Raw Schedule Data (First 3 records):</h3>";
$count = 0;
foreach ($schedules as $schedule) {
    if ($count >= 3) break;
    
    echo "<div style='border: 1px solid #ccc; margin: 10px; padding: 10px;'>";
    echo "<h4>Schedule ID: " . $schedule['schedule_id'] . "</h4>";
    echo "<p><strong>Class:</strong> " . ($schedule['class_name'] ?? 'NULL') . "</p>";
    echo "<p><strong>Teacher:</strong> " . ($schedule['teacher_name'] ?? 'NULL') . "</p>";
    echo "<p><strong>Room:</strong> " . ($schedule['room_name'] ?? 'NULL') . "</p>";
    echo "<p><strong>Section ID:</strong> " . ($schedule['section_id'] ?? 'NULL') . "</p>";
    echo "<p><strong>Section Code:</strong> " . ($schedule['section_code'] ?? 'NULL') . "</p>";
    echo "<p><strong>Course:</strong> " . ($schedule['course'] ?? 'NULL') . "</p>";
    echo "<p><strong>Day:</strong> " . ($schedule['day_of_week'] ?? 'NULL') . "</p>";
    echo "<p><strong>Time:</strong> " . ($schedule['time_slot'] ?? 'NULL') . "</p>";
    
    // Check if section_code is empty or null
    if (empty($schedule['section_code'])) {
        echo "<p style='color: red;'><strong>❌ Section Code is EMPTY or NULL</strong></p>";
    } else {
        echo "<p style='color: green;'><strong>✅ Section Code EXISTS: " . $schedule['section_code'] . "</strong></p>";
    }
    
    echo "</div>";
    $count++;
}

// Test the specific query with debug
echo "<h3>Debug Query Output:</h3>";
$db = \Config\Database::connect();
$query = $db->query("
    SELECT s.schedule_id, s.section_id, sec.section_code
    FROM schedules s
    LEFT JOIN sections sec ON sec.section_id = s.section_id
    WHERE s.section_id IS NOT NULL
    LIMIT 3
");

$results = $query->getResultArray();
echo "<pre>";
print_r($results);
echo "</pre>";
?>