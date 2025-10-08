<?php

// Load the database configuration
require 'app/Config/Database.php';
$db = new Config\Database();
$conn = $db->connect();

// Query to check schedule data with sections
$query = $conn->query("
    SELECT s.schedule_id, s.section_id, sec.section_code, sec.section_id as joined_section_id, 
           c.class_name, u.name as teacher_name, r.room_name, s.day_of_week, s.time_slot
    FROM schedules s
    JOIN classes c ON c.class_id = s.class_id
    JOIN teachers t ON t.teacher_id = s.teacher_id
    JOIN users u ON u.user_id = t.user_id
    JOIN rooms r ON r.room_id = s.room_id
    LEFT JOIN sections sec ON sec.section_id = s.section_id
    ORDER BY s.day_of_week, s.time_slot
");

$results = $query->getResultArray();

echo "<h1>Schedule Section Debug</h1>";
echo "<p>Total schedules found: " . count($results) . "</p>";

echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
echo "<tr>
        <th>Schedule ID</th>
        <th>Section ID (in schedule)</th>
        <th>Section ID (joined)</th>
        <th>Section Code</th>
        <th>Class</th>
        <th>Teacher</th>
        <th>Room</th>
        <th>Day</th>
        <th>Time</th>
      </tr>";

foreach ($results as $row) {
    echo "<tr>";
    echo "<td>" . ($row['schedule_id'] ?? 'NULL') . "</td>";
    echo "<td>" . ($row['section_id'] ?? 'NULL') . "</td>";
    echo "<td>" . ($row['joined_section_id'] ?? 'NULL') . "</td>";
    echo "<td>" . ($row['section_code'] ?? 'NULL') . "</td>";
    echo "<td>" . ($row['class_name'] ?? 'NULL') . "</td>";
    echo "<td>" . ($row['teacher_name'] ?? 'NULL') . "</td>";
    echo "<td>" . ($row['room_name'] ?? 'NULL') . "</td>";
    echo "<td>" . ($row['day_of_week'] ?? 'NULL') . "</td>";
    echo "<td>" . ($row['time_slot'] ?? 'NULL') . "</td>";
    echo "</tr>";
}

echo "</table>";