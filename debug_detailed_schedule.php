<?php
// Direct database inspection script to verify section data

// Bootstrap the database connection
require 'app/Config/Database.php';

$db = new Config\Database();
$conn = $db->connect();

// Query schedules with explicit columns and joins
$builder = $conn->table('schedules s');
$builder->select('s.schedule_id, s.class_id, s.teacher_id, s.room_id, s.section_id, s.day_of_week, s.time_slot, s.status,
                  c.class_name, c.subject,
                  t.teacher_id, u.name as teacher_name,
                  r.room_name, r.type as room_type,
                  sec.section_id as sec_id, sec.section_code');
$builder->join('classes c', 'c.class_id = s.class_id');
$builder->join('teachers t', 't.teacher_id = s.teacher_id');
$builder->join('users u', 'u.user_id = t.user_id');
$builder->join('rooms r', 'r.room_id = s.room_id');
$builder->join('sections sec', 'sec.section_id = s.section_id', 'left');
$builder->orderBy('s.day_of_week, s.time_slot');
$query = $builder->get();
$schedules = $query->getResultArray();

// HTML output
?>
<!DOCTYPE html>
<html>
<head>
    <title>Schedule Debugging</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        tr:hover { background-color: #f5f5f5; }
        .highlight { background-color: #ffffcc; font-weight: bold; }
        .error { background-color: #ffdddd; }
    </style>
</head>
<body>
    <h1>Detailed Schedule Debugging</h1>
    <p>Number of schedules found: <?= count($schedules) ?></p>
    
    <h2>Section Table Check</h2>
    <?php
    $sectionsQuery = $conn->query("SELECT * FROM sections LIMIT 10");
    $sections = $sectionsQuery->getResultArray();
    ?>
    <p>Number of sections found: <?= count($sections) ?></p>
    
    <table>
        <tr>
            <th>Section ID</th>
            <th>Section Code</th>
            <th>Year Level</th>
            <th>Course</th>
            <th>Section Letter</th>
            <th>Student Count</th>
            <th>Status</th>
        </tr>
        <?php foreach ($sections as $section): ?>
        <tr>
            <td><?= $section['section_id'] ?></td>
            <td><?= $section['section_code'] ?></td>
            <td><?= $section['year_level'] ?></td>
            <td><?= $section['course'] ?></td>
            <td><?= $section['section_letter'] ?></td>
            <td><?= $section['student_count'] ?></td>
            <td><?= $section['status'] ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    
    <h2>Schedules Detail</h2>
    <table>
        <tr>
            <th>Schedule ID</th>
            <th>Day</th>
            <th>Time</th>
            <th>Class</th>
            <th>Teacher</th>
            <th>Room</th>
            <th>Schedule section_id</th>
            <th>Section ID from Join</th>
            <th>Section Code</th>
            <th>Status</th>
        </tr>
        <?php foreach ($schedules as $schedule): 
            $sectionMismatch = isset($schedule['section_id']) && isset($schedule['sec_id']) && $schedule['section_id'] != $schedule['sec_id'];
        ?>
        <tr class="<?= $sectionMismatch ? 'error' : '' ?>">
            <td><?= $schedule['schedule_id'] ?></td>
            <td><?= $schedule['day_of_week'] ?></td>
            <td><?= $schedule['time_slot'] ?></td>
            <td><?= $schedule['class_name'] ?></td>
            <td><?= $schedule['teacher_name'] ?></td>
            <td><?= $schedule['room_name'] ?></td>
            <td class="highlight"><?= $schedule['section_id'] ?? 'NULL' ?></td>
            <td class="highlight"><?= $schedule['sec_id'] ?? 'NULL' ?></td>
            <td class="highlight"><?= $schedule['section_code'] ?? 'NULL' ?></td>
            <td><?= $schedule['status'] ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <h2>Raw SQL Test</h2>
    <?php
    $rawSql = "SELECT s.schedule_id, s.section_id, sec.section_id AS joined_section_id, sec.section_code
               FROM schedules s
               LEFT JOIN sections sec ON sec.section_id = s.section_id
               LIMIT 10";
    $rawQuery = $conn->query($rawSql);
    $rawResults = $rawQuery->getResultArray();
    ?>

    <table>
        <tr>
            <th>Schedule ID</th>
            <th>Schedule Section ID</th>
            <th>Joined Section ID</th>
            <th>Section Code</th>
        </tr>
        <?php foreach ($rawResults as $row): ?>
        <tr>
            <td><?= $row['schedule_id'] ?></td>
            <td><?= $row['section_id'] ?? 'NULL' ?></td>
            <td><?= $row['joined_section_id'] ?? 'NULL' ?></td>
            <td><?= $row['section_code'] ?? 'NULL' ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <h2>Fix Missing Section IDs</h2>
    <p>If no section IDs are assigned, you need to update the schedules table.</p>
    <p>Example SQL:</p>
    <pre>
UPDATE schedules SET section_id = 1 WHERE schedule_id = 1;
UPDATE schedules SET section_id = 2 WHERE schedule_id = 2;
    </pre>
</body>
</html>