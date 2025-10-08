<?php
// Database structure check
require_once 'vendor/autoload.php';

$app = \CodeIgniter\Config\Services::codeigniter();
$app->initialize();

$db = \Config\Database::connect();

echo "<h2>Database Table Structure Check</h2>";

// Check schedules table structure
echo "<h3>Schedules Table Columns:</h3>";
$query = $db->query("DESCRIBE schedules");
$columns = $query->getResultArray();

echo "<table border='1'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
foreach ($columns as $column) {
    echo "<tr>";
    echo "<td>" . $column['Field'] . "</td>";
    echo "<td>" . $column['Type'] . "</td>";
    echo "<td>" . $column['Null'] . "</td>";
    echo "<td>" . $column['Key'] . "</td>";
    echo "<td>" . $column['Default'] . "</td>";
    echo "</tr>";
}
echo "</table>";

// Check if section_id column exists
$hasSection = false;
foreach ($columns as $column) {
    if ($column['Field'] === 'section_id') {
        $hasSection = true;
        break;
    }
}

echo "<h3>Section Column Status:</h3>";
if ($hasSection) {
    echo "<p style='color: green;'>✅ section_id column EXISTS in schedules table</p>";
    
    // Check actual data
    echo "<h3>Sample Schedule Data:</h3>";
    $query = $db->query("SELECT schedule_id, class_id, teacher_id, room_id, section_id, day_of_week, time_slot FROM schedules LIMIT 3");
    $results = $query->getResultArray();
    
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Class ID</th><th>Teacher ID</th><th>Room ID</th><th>Section ID</th><th>Day</th><th>Time</th></tr>";
    foreach ($results as $row) {
        echo "<tr>";
        echo "<td>" . $row['schedule_id'] . "</td>";
        echo "<td>" . $row['class_id'] . "</td>";
        echo "<td>" . $row['teacher_id'] . "</td>";
        echo "<td>" . $row['room_id'] . "</td>";
        echo "<td>" . ($row['section_id'] ?? 'NULL') . "</td>";
        echo "<td>" . $row['day_of_week'] . "</td>";
        echo "<td>" . $row['time_slot'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} else {
    echo "<p style='color: red;'>❌ section_id column MISSING from schedules table</p>";
    echo "<p>You need to run this SQL query:</p>";
    echo "<code>ALTER TABLE schedules ADD COLUMN section_id INT(11) NULL AFTER room_id;</code>";
}
?>