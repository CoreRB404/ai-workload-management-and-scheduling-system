<?php
// Direct model test
require_once 'vendor/autoload.php';

$app = \CodeIgniter\Config\Services::codeigniter();
$app->initialize();

$scheduleModel = new \App\Models\ScheduleModel();

echo "<h2>Direct ScheduleModel Test</h2>";

$schedules = $scheduleModel->getCompleteSchedule();

echo "<h3>First 3 schedules from getCompleteSchedule():</h3>";

$count = 0;
foreach ($schedules as $schedule) {
    if ($count >= 3) break;
    
    echo "<div style='border: 2px solid #007bff; margin: 10px; padding: 10px; background: #f8f9fa;'>";
    echo "<h4>Schedule ID: " . ($schedule['schedule_id'] ?? 'NULL') . "</h4>";
    echo "<p><strong>Class:</strong> " . ($schedule['class_name'] ?? 'NULL') . "</p>";
    echo "<p><strong>Teacher:</strong> " . ($schedule['teacher_name'] ?? 'NULL') . "</p>";
    echo "<p><strong>Room:</strong> " . ($schedule['room_name'] ?? 'NULL') . "</p>";
    echo "<p><strong>Day:</strong> " . ($schedule['day_of_week'] ?? 'NULL') . "</p>";
    echo "<p><strong>Time:</strong> " . ($schedule['time_slot'] ?? 'NULL') . "</p>";
    echo "<p style='color: red;'><strong>Section ID:</strong> " . ($schedule['section_id'] ?? 'NULL') . "</p>";
    echo "<p style='color: blue;'><strong>Section Code:</strong> " . ($schedule['section_code'] ?? 'NULL') . "</p>";
    echo "<p><strong>Year Level:</strong> " . ($schedule['year_level'] ?? 'NULL') . "</p>";
    echo "<p><strong>Course:</strong> " . ($schedule['course'] ?? 'NULL') . "</p>";
    
    echo "<h5>All Available Keys:</h5>";
    echo "<pre>" . implode(', ', array_keys($schedule)) . "</pre>";
    
    echo "</div>";
    $count++;
}

// Also test the raw SQL
echo "<h3>Raw SQL Query Test:</h3>";
$db = \Config\Database::connect();
$query = $db->query("
    SELECT s.*, c.class_name, c.subject, t.user_id, u.name as teacher_name, 
           r.room_name, r.type as room_type, 
           sec.section_code, sec.year_level, sec.course
    FROM schedules s
    JOIN classes c ON c.class_id = s.class_id
    JOIN teachers t ON t.teacher_id = s.teacher_id
    JOIN users u ON u.user_id = t.user_id
    JOIN rooms r ON r.room_id = s.room_id
    LEFT JOIN sections sec ON sec.section_id = s.section_id
    ORDER BY s.day_of_week, s.time_slot
    LIMIT 3
");

$rawResults = $query->getResultArray();
echo "<pre>";
print_r($rawResults);
echo "</pre>";
?>