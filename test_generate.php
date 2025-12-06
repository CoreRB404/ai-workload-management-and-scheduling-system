<?php

// Test calling the Python script directly
$scriptPath = __DIR__ . DIRECTORY_SEPARATOR . 'ml_scheduler.py';
$command = sprintf(
    'python "%s" generate "First Semester" "2024-2025" 2>&1',
    $scriptPath
);

echo "Running command: $command\n\n";
$output = shell_exec($command);
echo "Raw output:\n";
echo $output;
echo "\n\n";

$result = json_decode($output, true);
if ($result) {
    echo "Parsed JSON successfully!\n";
    echo "Success: " . ($result['success'] ? 'true' : 'false') . "\n";
    echo "Total schedules: " . $result['total'] . "\n";
    
    if (!empty($result['schedules'])) {
        echo "\nFirst schedule:\n";
        print_r($result['schedules'][0]);
        
        // Now try to insert into database using mysqli
        $conn = new mysqli('localhost', 'root', '', 'ai_scheduler');
        
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }
        
        echo "\nInserting schedules into database...\n";
        $inserted = 0;
        foreach ($result['schedules'] as $schedule) {
            $sql = "INSERT INTO schedules (teacher_id, subject_id, section_id, room_id, day_of_week, start_time, end_time, semester, school_year, status, ai_generated, confidence_score) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                'iiiissssssid',
                $schedule['teacher_id'],
                $schedule['subject_id'],
                $schedule['section_id'],
                $schedule['room_id'],
                $schedule['day_of_week'],
                $schedule['start_time'],
                $schedule['end_time'],
                $schedule['semester'],
                $schedule['school_year'],
                $schedule['status'],
                $schedule['ai_generated'],
                $schedule['confidence_score']
            );
            
            if ($stmt->execute()) {
                $inserted++;
            } else {
                echo "Error inserting schedule: " . $stmt->error . "\n";
            }
            $stmt->close();
        }
        
        echo "Inserted $inserted schedules\n";
        
        // Check count
        $result = $conn->query("SELECT COUNT(*) as count FROM schedules");
        $row = $result->fetch_assoc();
        echo "Total schedules in database: " . $row['count'] . "\n";
        
        $conn->close();
    }
} else {
    echo "Failed to parse JSON\n";
    echo "JSON error: " . json_last_error_msg() . "\n";
}
