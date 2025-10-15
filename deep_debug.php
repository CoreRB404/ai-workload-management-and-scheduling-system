<?php

// Direct database query to see EXACTLY what's in the schedules table
echo "<h1>Raw Database Analysis</h1>";

try {
    $pdo = new PDO('mysql:host=localhost;dbname=workload_management', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✅ Database connection successful!</p>";
    
    // Get the exact data that should show conflicts
    echo "<h2>Raw Schedules Table Data:</h2>";
    $stmt = $pdo->query("
        SELECT 
            schedule_id,
            teacher_id,
            class_id,
            room_id,
            day_of_week,
            time_slot,
            status
        FROM schedules 
        ORDER BY day_of_week, time_slot, teacher_id
    ");
    
    $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%; font-size: 11px;'>";
    echo "<tr style='background: #f0f0f0;'>
            <th>Schedule ID</th>
            <th>Teacher ID</th>
            <th>Class ID</th>
            <th>Room ID</th>
            <th>Day</th>
            <th>Time</th>
            <th>Status</th>
          </tr>";
    
    foreach ($schedules as $schedule) {
        echo "<tr>";
        echo "<td>" . $schedule['schedule_id'] . "</td>";
        echo "<td>" . $schedule['teacher_id'] . "</td>";
        echo "<td>" . $schedule['class_id'] . "</td>";
        echo "<td>" . $schedule['room_id'] . "</td>";
        echo "<td>" . $schedule['day_of_week'] . "</td>";
        echo "<td><strong>" . $schedule['time_slot'] . "</strong></td>";
        echo "<td>" . $schedule['status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Now test the EXACT manual check query
    echo "<h2>Manual Conflict Check Query:</h2>";
    echo "<pre>SELECT teacher_id, day_of_week, time_slot, COUNT(*) as count, GROUP_CONCAT(schedule_id) as schedule_ids
FROM schedules 
GROUP BY teacher_id, day_of_week, time_slot 
HAVING COUNT(*) > 1</pre>";
    
    $conflictStmt = $pdo->query("
        SELECT teacher_id, day_of_week, time_slot, COUNT(*) as count, GROUP_CONCAT(schedule_id) as schedule_ids
        FROM schedules 
        GROUP BY teacher_id, day_of_week, time_slot 
        HAVING COUNT(*) > 1
    ");
    
    $conflicts = $conflictStmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($conflicts)) {
        echo "<p style='color: red; font-size: 18px;'>❌ <strong>NO CONFLICTS FOUND BY MANUAL CHECK!</strong></p>";
        
        echo "<h3>Let's check what we DO have for Prof. Michael Chen:</h3>";
        
        // Find Prof. Michael Chen's teacher ID
        $teacherStmt = $pdo->query("
            SELECT t.teacher_id, u.name 
            FROM teachers t 
            JOIN users u ON t.user_id = u.user_id 
            WHERE u.name LIKE '%Michael Chen%'
        ");
        $teachers = $teacherStmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($teachers)) {
            foreach ($teachers as $teacher) {
                echo "<p>Found teacher: <strong>{$teacher['name']}</strong> with ID: <strong>{$teacher['teacher_id']}</strong></p>";
                
                // Get all schedules for this teacher
                $schedStmt = $pdo->prepare("
                    SELECT s.*, c.class_name, r.room_name
                    FROM schedules s
                    LEFT JOIN classes c ON s.class_id = c.class_id
                    LEFT JOIN rooms r ON s.room_id = r.room_id
                    WHERE s.teacher_id = ?
                    ORDER BY s.day_of_week, s.time_slot
                ");
                $schedStmt->execute([$teacher['teacher_id']]);
                $teacherSchedules = $schedStmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (!empty($teacherSchedules)) {
                    echo "<h4>All schedules for {$teacher['name']}:</h4>";
                    echo "<table border='1' style='font-size: 11px;'>";
                    echo "<tr><th>Day</th><th>Time</th><th>Class</th><th>Room</th></tr>";
                    foreach ($teacherSchedules as $sched) {
                        echo "<tr>";
                        echo "<td>{$sched['day_of_week']}</td>";
                        echo "<td><strong>{$sched['time_slot']}</strong></td>";
                        echo "<td>{$sched['class_name']}</td>";
                        echo "<td>{$sched['room_name']}</td>";
                        echo "</tr>";
                    }
                    echo "</table>";
                    
                    // Check for duplicates manually
                    $timeSlots = [];
                    foreach ($teacherSchedules as $sched) {
                        $key = $sched['day_of_week'] . '|' . $sched['time_slot'];
                        if (isset($timeSlots[$key])) {
                            echo "<p style='color: red; font-weight: bold;'>🚨 FOUND DUPLICATE: {$sched['day_of_week']} at {$sched['time_slot']}</p>";
                        }
                        $timeSlots[$key] = true;
                    }
                } else {
                    echo "<p>No schedules found for this teacher!</p>";
                }
            }
        } else {
            echo "<p style='color: red;'>❌ No teacher named 'Michael Chen' found in database!</p>";
            
            // Show all teachers
            echo "<h3>All teachers in database:</h3>";
            $allTeachersStmt = $pdo->query("
                SELECT t.teacher_id, u.name 
                FROM teachers t 
                JOIN users u ON t.user_id = u.user_id 
                ORDER BY u.name
            ");
            $allTeachers = $allTeachersStmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($allTeachers as $t) {
                echo "<p>ID: {$t['teacher_id']} - {$t['name']}</p>";
            }
        }
        
    } else {
        echo "<p style='color: green; font-size: 18px;'>✅ <strong>CONFLICTS FOUND!</strong></p>";
        foreach ($conflicts as $conflict) {
            echo "<p>Teacher {$conflict['teacher_id']} has {$conflict['count']} classes on {$conflict['day_of_week']} at {$conflict['time_slot']}</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<p><a href='/cccc/admin/generate-schedule'>Back to Generate Schedule</a></p>";
?>