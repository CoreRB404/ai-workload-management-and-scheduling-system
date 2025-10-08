<?php
// Quick debug script to check schedule data
require_once 'vendor/autoload.php';

$app = \CodeIgniter\Config\Services::codeigniter();
$app->initialize();

// Get the database instance
$db = \Config\Database::connect();

// Test the query directly
$query = $db->query("
    SELECT s.*, 
           c.class_name, c.subject, 
           t.user_id, u.name as teacher_name, 
           r.room_name, r.type as room_type, 
           sec.section_code, sec.year_level, sec.course,
           sec.section_id as debug_section_id,
           s.section_id as schedule_section_id
    FROM schedules s
    JOIN classes c ON c.class_id = s.class_id
    JOIN teachers t ON t.teacher_id = s.teacher_id
    JOIN users u ON u.user_id = t.user_id
    JOIN rooms r ON r.room_id = s.room_id
    LEFT JOIN sections sec ON sec.section_id = s.section_id
    ORDER BY s.day_of_week, s.time_slot
    LIMIT 5
");

$results = $query->getResultArray();

echo "<h2>Debug Schedule Data</h2>";
echo "<pre>";
foreach ($results as $schedule) {
    echo "Schedule ID: " . ($schedule['schedule_id'] ?? 'NULL') . "\n";
    echo "Class: " . ($schedule['class_name'] ?? 'NULL') . "\n";
    echo "Teacher: " . ($schedule['teacher_name'] ?? 'NULL') . "\n";
    echo "Room: " . ($schedule['room_name'] ?? 'NULL') . "\n";
    echo "Schedule Section ID: " . ($schedule['schedule_section_id'] ?? 'NULL') . "\n";
    echo "Debug Section ID: " . ($schedule['debug_section_id'] ?? 'NULL') . "\n";
    echo "Section Code: " . ($schedule['section_code'] ?? 'NULL') . "\n";
    echo "---\n";
}
echo "</pre>";
?>