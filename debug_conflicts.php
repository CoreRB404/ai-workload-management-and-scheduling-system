<?php

// Debug script to check what's actually in the schedules table
require_once 'vendor/autoload.php';

// Initialize CodeIgniter database connection
$db = \Config\Database::connect();

echo "<h1>Schedule Conflict Debug</h1>";

try {
    // Get all schedules with detailed information
    $schedules = $db->query("
        SELECT 
            s.schedule_id,
            s.teacher_id,
            s.class_id,
            s.room_id,
            s.day_of_week,
            s.time_slot,
            u.name as teacher_name,
            c.class_name,
            r.room_name
        FROM schedules s
        LEFT JOIN teachers t ON s.teacher_id = t.teacher_id
        LEFT JOIN users u ON t.user_id = u.user_id  
        LEFT JOIN classes c ON s.class_id = c.class_id
        LEFT JOIN rooms r ON s.room_id = r.room_id
        ORDER BY s.day_of_week, s.time_slot, s.teacher_id
    ")->getResultArray();
    
    echo "<h2>All Schedules in Database (" . count($schedules) . " total):</h2>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f0f0f0;'>
            <th>ID</th>
            <th>Day</th>
            <th>Time</th>
            <th>Teacher</th>
            <th>Class</th>
            <th>Room</th>
          </tr>";
    
    foreach ($schedules as $schedule) {
        echo "<tr>";
        echo "<td>" . $schedule['schedule_id'] . "</td>";
        echo "<td>" . $schedule['day_of_week'] . "</td>";
        echo "<td><strong>" . $schedule['time_slot'] . "</strong></td>";
        echo "<td>" . ($schedule['teacher_name'] ?? 'Unknown') . " (ID: " . $schedule['teacher_id'] . ")</td>";
        echo "<td>" . ($schedule['class_name'] ?? 'Unknown') . " (ID: " . $schedule['class_id'] . ")</td>";
        echo "<td>" . ($schedule['room_name'] ?? 'Unknown') . " (ID: " . $schedule['room_id'] . ")</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Now test the conflict detection SQL manually
    echo "<h2>Testing Teacher Conflicts SQL:</h2>";
    $teacherConflicts = $db->query("
        SELECT 
            s1.schedule_id as schedule1_id,
            s2.schedule_id as schedule2_id,
            s1.teacher_id,
            s1.day_of_week,
            s1.time_slot,
            s1.class_id as class1_id,
            s2.class_id as class2_id,
            s1.room_id as room1_id,
            s2.room_id as room2_id,
            'TEACHER_CONFLICT' as conflict_type
        FROM schedules s1
        JOIN schedules s2 ON 
            s1.teacher_id = s2.teacher_id 
            AND s1.day_of_week = s2.day_of_week 
            AND s1.time_slot = s2.time_slot 
            AND s1.schedule_id < s2.schedule_id
    ")->getResultArray();
    
    if (empty($teacherConflicts)) {
        echo "<p style='color: red;'>❌ No teacher conflicts found by SQL query</p>";
        
        // Let's check if there are schedules with same teacher, day, and time
        echo "<h3>Checking for potential teacher conflicts manually:</h3>";
        $potentialConflicts = $db->query("
            SELECT teacher_id, day_of_week, time_slot, COUNT(*) as conflict_count
            FROM schedules 
            GROUP BY teacher_id, day_of_week, time_slot 
            HAVING COUNT(*) > 1
        ")->getResultArray();
        
        if (!empty($potentialConflicts)) {
            echo "<table border='1'>";
            echo "<tr><th>Teacher ID</th><th>Day</th><th>Time</th><th>Count</th></tr>";
            foreach ($potentialConflicts as $conflict) {
                echo "<tr>";
                echo "<td>" . $conflict['teacher_id'] . "</td>";
                echo "<td>" . $conflict['day_of_week'] . "</td>";
                echo "<td>" . $conflict['time_slot'] . "</td>";
                echo "<td style='color: red; font-weight: bold;'>" . $conflict['conflict_count'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p>No potential teacher conflicts found either.</p>";
        }
    } else {
        echo "<p style='color: green;'>✅ Found " . count($teacherConflicts) . " teacher conflicts!</p>";
        echo "<pre>" . print_r($teacherConflicts, true) . "</pre>";
    }
    
    // Test room conflicts
    echo "<h2>Testing Room Conflicts SQL:</h2>";
    $roomConflicts = $db->query("
        SELECT 
            s1.schedule_id as schedule1_id,
            s2.schedule_id as schedule2_id,
            s1.room_id,
            s1.day_of_week,
            s1.time_slot,
            s1.class_id as class1_id,
            s2.class_id as class2_id,
            s1.teacher_id as teacher1_id,
            s2.teacher_id as teacher2_id,
            'ROOM_CONFLICT' as conflict_type
        FROM schedules s1
        JOIN schedules s2 ON 
            s1.room_id = s2.room_id 
            AND s1.day_of_week = s2.day_of_week 
            AND s1.time_slot = s2.time_slot 
            AND s1.schedule_id < s2.schedule_id
            AND s1.teacher_id != s2.teacher_id
    ")->getResultArray();
    
    if (empty($roomConflicts)) {
        echo "<p style='color: red;'>❌ No room conflicts found by SQL query</p>";
    } else {
        echo "<p style='color: green;'>✅ Found " . count($roomConflicts) . " room conflicts!</p>";
        echo "<pre>" . print_r($roomConflicts, true) . "</pre>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<p><a href='/cccc/admin/generate-schedule'>Back to Generate Schedule</a></p>";
?>