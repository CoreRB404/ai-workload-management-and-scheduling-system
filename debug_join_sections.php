<?php
// Debug JOIN between schedules and sections
require_once 'vendor/autoload.php';

$app = \CodeIgniter\Config\Services::codeigniter();
$app->initialize();

$db = \Config\Database::connect();

echo "<h2>Debug Schedules and Sections JOIN</h2>";

// First, check what sections exist
echo "<h3>1. Available Sections:</h3>";
$query = $db->query("SELECT section_id, section_code, course, year_level FROM sections");
$sections = $query->getResultArray();

if (empty($sections)) {
    echo "<p style='color: red;'>❌ No sections found in sections table!</p>";
} else {
    echo "<table border='1'>";
    echo "<tr><th>Section ID</th><th>Section Code</th><th>Course</th><th>Year Level</th></tr>";
    foreach ($sections as $section) {
        echo "<tr>";
        echo "<td>" . $section['section_id'] . "</td>";
        echo "<td>" . $section['section_code'] . "</td>";
        echo "<td>" . $section['course'] . "</td>";
        echo "<td>" . $section['year_level'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Check schedules with section_id
echo "<h3>2. Schedules with Section IDs:</h3>";
$query = $db->query("SELECT schedule_id, class_id, section_id, day_of_week, time_slot FROM schedules WHERE section_id IS NOT NULL");
$schedules = $query->getResultArray();

if (empty($schedules)) {
    echo "<p style='color: red;'>❌ No schedules have section_id assigned!</p>";
} else {
    echo "<table border='1'>";
    echo "<tr><th>Schedule ID</th><th>Class ID</th><th>Section ID</th><th>Day</th><th>Time</th></tr>";
    foreach ($schedules as $schedule) {
        echo "<tr>";
        echo "<td>" . $schedule['schedule_id'] . "</td>";
        echo "<td>" . $schedule['class_id'] . "</td>";
        echo "<td>" . $schedule['section_id'] . "</td>";
        echo "<td>" . $schedule['day_of_week'] . "</td>";
        echo "<td>" . $schedule['time_slot'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Test the actual JOIN query
echo "<h3>3. Testing the JOIN Query:</h3>";
$query = $db->query("
    SELECT s.schedule_id, s.section_id as schedule_section_id, 
           c.class_name, 
           u.name as teacher_name, 
           r.room_name,
           sec.section_id as found_section_id,
           sec.section_code, sec.course
    FROM schedules s
    JOIN classes c ON c.class_id = s.class_id
    JOIN teachers t ON t.teacher_id = s.teacher_id
    JOIN users u ON u.user_id = t.user_id
    JOIN rooms r ON r.room_id = s.room_id
    LEFT JOIN sections sec ON sec.section_id = s.section_id
    WHERE s.section_id IS NOT NULL
    LIMIT 5
");

$results = $query->getResultArray();

if (empty($results)) {
    echo "<p style='color: red;'>❌ JOIN query returned no results!</p>";
} else {
    echo "<table border='1'>";
    echo "<tr><th>Schedule ID</th><th>Schedule Section ID</th><th>Found Section ID</th><th>Section Code</th><th>Class</th><th>Teacher</th><th>Room</th></tr>";
    foreach ($results as $row) {
        $sectionMatch = ($row['schedule_section_id'] == $row['found_section_id']) ? '✅' : '❌';
        echo "<tr>";
        echo "<td>" . $row['schedule_id'] . "</td>";
        echo "<td>" . $row['schedule_section_id'] . "</td>";
        echo "<td>" . ($row['found_section_id'] ?? 'NULL') . " $sectionMatch</td>";
        echo "<td>" . ($row['section_code'] ?? 'NULL') . "</td>";
        echo "<td>" . $row['class_name'] . "</td>";
        echo "<td>" . $row['teacher_name'] . "</td>";
        echo "<td>" . $row['room_name'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}
?>