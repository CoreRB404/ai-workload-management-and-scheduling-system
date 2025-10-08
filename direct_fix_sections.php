<?php
// Direct database update to fix missing section IDs

// Load database config
require 'app/Config/Database.php';
$db = new Config\Database();
$conn = $db->connect();

// Initialize
$update = isset($_GET['update']) && $_GET['update'] === 'yes';
$error = null;
$success = null;

// Step 1: Check if we have sections
$sections = $conn->table('sections')->get()->getResultArray();
if (count($sections) === 0) {
    // No sections? Create a default one
    $sectionData = [
        'section_code' => 'DEFAULT',
        'year_level' => 1,
        'course' => 'CS',
        'section_letter' => 'A',
        'student_count' => 30,
        'status' => 'active'
    ];
    
    if ($conn->table('sections')->insert($sectionData)) {
        $sectionId = $conn->insertID();
        $success = "Created a default section with ID: $sectionId";
        $sections = $conn->table('sections')->get()->getResultArray();
    } else {
        $error = "Failed to create default section";
    }
}

// Step 2: Check schedules missing section_id
$missingCount = $conn->table('schedules')
    ->where('section_id IS NULL')
    ->orWhere('section_id', 0)
    ->countAllResults();

// Step 3: Perform update if requested
if ($update && $missingCount > 0 && count($sections) > 0) {
    $defaultSectionId = $sections[0]['section_id'];
    
    $result = $conn->table('schedules')
        ->set('section_id', $defaultSectionId)
        ->where('section_id IS NULL')
        ->orWhere('section_id', 0)
        ->update();
        
    if ($result) {
        $success = "Updated $result schedules with section ID: $defaultSectionId";
        $missingCount = 0;
    } else {
        $error = "Failed to update schedules";
    }
}

// Show the current state of schedules
$schedules = $conn->table('schedules')
    ->select('schedules.schedule_id, schedules.section_id, sections.section_code')
    ->join('sections', 'sections.section_id = schedules.section_id', 'left')
    ->limit(20)
    ->get()
    ->getResultArray();

// Output a simple HTML page with the results
?>
<!DOCTYPE html>
<html>
<head>
    <title>Fix Section IDs</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .warning { color: orange; font-weight: bold; }
        table { border-collapse: collapse; width: 100%; }
        th, td { padding: 8px; text-align: left; border: 1px solid #ddd; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <h1>Fix Section IDs</h1>
    
    <?php if ($error): ?>
        <p class="error"><?= $error ?></p>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <p class="success"><?= $success ?></p>
    <?php endif; ?>
    
    <h2>Section Status</h2>
    <p>Available sections: <?= count($sections) ?></p>
    
    <?php if (count($sections) > 0): ?>
        <table>
            <tr>
                <th>ID</th>
                <th>Code</th>
                <th>Year</th>
                <th>Course</th>
            </tr>
            <?php foreach ($sections as $section): ?>
                <tr>
                    <td><?= $section['section_id'] ?></td>
                    <td><?= $section['section_code'] ?></td>
                    <td><?= $section['year_level'] ?></td>
                    <td><?= $section['course'] ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
    
    <h2>Schedule Section Status</h2>
    <p>Schedules missing section IDs: <?= $missingCount ?></p>
    
    <?php if ($missingCount > 0): ?>
        <p class="warning">Some schedules are missing section IDs.</p>
        <a href="?update=yes" class="button">Fix Missing Section IDs</a>
    <?php else: ?>
        <p class="success">All schedules have section IDs assigned.</p>
    <?php endif; ?>
    
    <h2>Sample Schedules (first 20)</h2>
    <table>
        <tr>
            <th>Schedule ID</th>
            <th>Section ID</th>
            <th>Section Code</th>
        </tr>
        <?php foreach ($schedules as $schedule): ?>
            <tr>
                <td><?= $schedule['schedule_id'] ?></td>
                <td><?= $schedule['section_id'] ?? 'NULL' ?></td>
                <td><?= $schedule['section_code'] ?? 'NULL' ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    
    <h2>Links</h2>
    <ul>
        <li><a href="admin/schedules">Go to Schedules Page</a></li>
        <li><a href="debug_detailed_schedule.php">View Detailed Debug</a></li>
        <li><a href="debug_sections.php">Check Sections Join</a></li>
    </ul>
</body>
</html>