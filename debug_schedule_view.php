<?php
// Debug version of schedule view that will display section data

require 'app/Config/Database.php';
$config = new Config\Database();
$db = $config->connect();

// Execute query to get schedule data
$builder = $db->table('schedules s');
$builder->select('s.*, c.class_name, c.subject, u.name as teacher_name, 
                  r.room_name, r.type as room_type, 
                  sec.section_code, sec.year_level, sec.course');
$builder->join('classes c', 'c.class_id = s.class_id');
$builder->join('teachers t', 't.teacher_id = s.teacher_id');
$builder->join('users u', 'u.user_id = t.user_id');
$builder->join('rooms r', 'r.room_id = s.room_id');
$builder->join('sections sec', 'sec.section_id = s.section_id', 'left');
$builder->orderBy('s.day_of_week, s.time_slot');

$schedules = $builder->get()->getResultArray();

echo "<h1>Schedule Data Debugging</h1>";
echo "<p>Found " . count($schedules) . " schedule records</p>";

echo "<table border='1' cellpadding='5'>";
echo "<tr>
        <th>Day</th>
        <th>Time</th>
        <th>Class</th>
        <th>Teacher</th>
        <th>Room</th>
        <th>Schedule ID</th>
        <th>Section ID</th>
        <th>Section Code</th>
      </tr>";

foreach ($schedules as $schedule) {
    echo "<tr>";
    echo "<td>" . ($schedule['day_of_week'] ?? 'N/A') . "</td>";
    echo "<td>" . ($schedule['time_slot'] ?? 'N/A') . "</td>";
    echo "<td>" . ($schedule['class_name'] ?? 'N/A') . "</td>";
    echo "<td>" . ($schedule['teacher_name'] ?? 'N/A') . "</td>";
    echo "<td>" . ($schedule['room_name'] ?? 'N/A') . "</td>";
    echo "<td>" . ($schedule['schedule_id'] ?? 'N/A') . "</td>";
    echo "<td>" . ($schedule['section_id'] ?? 'NULL') . "</td>";
    echo "<td><strong>" . ($schedule['section_code'] ?? 'NULL') . "</strong></td>";
    echo "</tr>";
}
echo "</table>";
?>