<?php

// Simple MySQL connection to debug conflicts
echo "<h1>Simple Conflict Debug</h1>";

try {
    // Direct MySQL connection
    $pdo = new PDO('mysql:host=localhost;dbname=workload_management', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✅ Database connection successful!</p>";
    
    // Get all schedules
    $stmt = $pdo->query("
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
    ");
    
    $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h2>All Schedules (" . count($schedules) . " total):</h2>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%; font-size: 12px;'>";
    echo "<tr style='background: #f0f0f0;'>
            <th>ID</th>
            <th>Day</th>
            <th>Time</th>
            <th>Teacher</th>
            <th>Class</th>
            <th>Room</th>
          </tr>";
    
    foreach ($schedules as $schedule) {
        // Highlight potential conflicts
        $bgColor = '';
        $timeSlot = $schedule['time_slot'];
        $dayOfWeek = $schedule['day_of_week'];
        $teacherId = $schedule['teacher_id'];
        $roomId = $schedule['room_id'];
        
        // Check if this might be a conflict
        foreach ($schedules as $other) {
            if ($other['schedule_id'] != $schedule['schedule_id'] &&
                $other['day_of_week'] == $dayOfWeek &&
                $other['time_slot'] == $timeSlot) {
                
                if ($other['teacher_id'] == $teacherId) {
                    $bgColor = 'background: #ffcccc;'; // Red for teacher conflict
                    break;
                } elseif ($other['room_id'] == $roomId) {
                    $bgColor = 'background: #ffffcc;'; // Yellow for room conflict
                }
            }
        }
        
        echo "<tr style='$bgColor'>";
        echo "<td>" . $schedule['schedule_id'] . "</td>";
        echo "<td>" . $schedule['day_of_week'] . "</td>";
        echo "<td><strong>" . $schedule['time_slot'] . "</strong></td>";
        echo "<td>" . ($schedule['teacher_name'] ?? 'Unknown') . " (ID: " . $schedule['teacher_id'] . ")</td>";
        echo "<td>" . ($schedule['class_name'] ?? 'Unknown') . "</td>";
        echo "<td>" . ($schedule['room_name'] ?? 'Unknown') . " (ID: " . $schedule['room_id'] . ")</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "<p><small>Red = Teacher Conflict, Yellow = Room Conflict</small></p>";
    
    // Test the exact SQL from ConflictDetector
    echo "<h2>Teacher Conflicts (Same Teacher, Same Time):</h2>";
    $teacherStmt = $pdo->query("
        SELECT 
            s1.schedule_id as schedule1_id,
            s2.schedule_id as schedule2_id,
            s1.teacher_id,
            s1.day_of_week,
            s1.time_slot,
            s1.class_id as class1_id,
            s2.class_id as class2_id
        FROM schedules s1
        JOIN schedules s2 ON 
            s1.teacher_id = s2.teacher_id 
            AND s1.day_of_week = s2.day_of_week 
            AND s1.time_slot = s2.time_slot 
            AND s1.schedule_id < s2.schedule_id
    ");
    
    $teacherConflicts = $teacherStmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($teacherConflicts)) {
        echo "<p style='color: red;'>❌ No teacher conflicts found</p>";
        
        // Manual check for debugging
        echo "<h3>Manual Check - Same Teacher + Time combinations:</h3>";
        $checkStmt = $pdo->query("
            SELECT teacher_id, day_of_week, time_slot, COUNT(*) as count, GROUP_CONCAT(schedule_id) as schedule_ids
            FROM schedules 
            GROUP BY teacher_id, day_of_week, time_slot 
            HAVING COUNT(*) > 1
        ");
        $manualCheck = $checkStmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($manualCheck)) {
            foreach ($manualCheck as $check) {
                echo "<p style='color: orange;'>⚠️ Teacher {$check['teacher_id']} has {$check['count']} classes on {$check['day_of_week']} at {$check['time_slot']} (Schedule IDs: {$check['schedule_ids']})</p>";
            }
        }
    } else {
        echo "<p style='color: green;'>✅ Found " . count($teacherConflicts) . " teacher conflicts!</p>";
        foreach ($teacherConflicts as $conflict) {
            echo "<p>Teacher {$conflict['teacher_id']} conflict: Schedule {$conflict['schedule1_id']} vs {$conflict['schedule2_id']} on {$conflict['day_of_week']} at {$conflict['time_slot']}</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<p><a href='/cccc/admin/generate-schedule'>Back to Generate Schedule</a></p>";
?>