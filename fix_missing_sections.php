<?php
// Set section IDs for existing schedules

// Bootstrap the database connection
require 'app/Config/Database.php';

$db = new Config\Database();
$conn = $db->connect();

// Check if we should run the update
$shouldUpdate = isset($_POST['perform_update']) && $_POST['perform_update'] === 'yes';

// Get all sections for reference
$sections = $conn->table('sections')->get()->getResultArray();

// Get all schedules that don't have a section ID
$schedulesWithoutSection = $conn->table('schedules')
    ->where('section_id IS NULL')
    ->orWhere('section_id', 0)
    ->get()
    ->getResultArray();

?>
<!DOCTYPE html>
<html>
<head>
    <title>Associate Sections with Schedules</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        tr:hover { background-color: #f5f5f5; }
        .success { color: green; font-weight: bold; }
        .warning { color: orange; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .container { margin-bottom: 20px; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>Associate Sections with Schedules</h1>
    
    <div class="container">
        <h2>Sections Available</h2>
        <?php if (count($sections) === 0): ?>
            <p class="error">No sections found in database. Please create sections first.</p>
        <?php else: ?>
            <p>Found <?= count($sections) ?> sections in database.</p>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Section Code</th>
                    <th>Course</th>
                    <th>Year</th>
                </tr>
                <?php foreach ($sections as $section): ?>
                <tr>
                    <td><?= $section['section_id'] ?></td>
                    <td><?= $section['section_code'] ?></td>
                    <td><?= $section['course'] ?></td>
                    <td><?= $section['year_level'] ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
    
    <div class="container">
        <h2>Schedules Without Section</h2>
        <?php if (count($schedulesWithoutSection) === 0): ?>
            <p class="success">All schedules have section IDs assigned.</p>
        <?php else: ?>
            <p class="warning">Found <?= count($schedulesWithoutSection) ?> schedules without section IDs.</p>
            
            <?php if ($shouldUpdate && count($sections) > 0): ?>
                <?php
                // Assign the first section to all schedules without a section
                $sectionId = $sections[0]['section_id'];
                $updateBuilder = $conn->table('schedules');
                $updateBuilder->set('section_id', $sectionId);
                $updateBuilder->where('section_id IS NULL');
                $updateBuilder->orWhere('section_id', 0);
                $updated = $updateBuilder->update();
                ?>
                
                <?php if ($updated): ?>
                    <p class="success">Successfully updated <?= $updated ?> schedules with section ID <?= $sectionId ?> (<?= $sections[0]['section_code'] ?>).</p>
                <?php else: ?>
                    <p class="error">Failed to update schedules.</p>
                <?php endif; ?>
                
            <?php else: ?>
                <form method="POST">
                    <p>Click the button below to assign section ID <?= $sections[0]['section_id'] ?? 'N/A' ?> (<?= $sections[0]['section_code'] ?? 'N/A' ?>) to all schedules without sections:</p>
                    <input type="hidden" name="perform_update" value="yes">
                    <button type="submit" <?= count($sections) === 0 ? 'disabled' : '' ?>>
                        Assign Sections to Schedules
                    </button>
                </form>
                
                <table>
                    <tr>
                        <th>Schedule ID</th>
                        <th>Class ID</th>
                        <th>Teacher ID</th>
                        <th>Day</th>
                        <th>Time</th>
                    </tr>
                    <?php foreach ($schedulesWithoutSection as $schedule): ?>
                    <tr>
                        <td><?= $schedule['schedule_id'] ?></td>
                        <td><?= $schedule['class_id'] ?></td>
                        <td><?= $schedule['teacher_id'] ?></td>
                        <td><?= $schedule['day_of_week'] ?></td>
                        <td><?= $schedule['time_slot'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <div class="container">
        <h2>Manual SQL Fixes</h2>
        <p>You can run these SQL commands in phpMyAdmin to fix the issue:</p>
        <pre>
-- First make sure sections exist
SELECT * FROM sections;

-- If no sections exist, create one
INSERT INTO sections (section_code, year_level, course, section_letter, student_count, status) 
VALUES ('CS101', 1, 'CS', 'A', 30, 'active');

-- Update all schedules to use the first section
UPDATE schedules SET section_id = (SELECT section_id FROM sections LIMIT 1) 
WHERE section_id IS NULL OR section_id = 0;
        </pre>
    </div>

    <p><a href="<?= $_SERVER['PHP_SELF'] ?>">Refresh Page</a> | <a href="debug_detailed_schedule.php">View Detailed Schedule Debug</a></p>
</body>
</html>