<?php
// Quick fix script to ensure section_id values are set in schedules

// Load database config
require 'app/Config/Database.php';
$config = new Config\Database();
$db = $config->connect();

// STEP 1: Check if we have any sections
$sectionCount = $db->table('sections')->countAllResults();
echo "<h2>Step 1: Check for sections</h2>";
echo "Found $sectionCount sections.<br>";

// If no sections, create one
if ($sectionCount == 0) {
    $sectionData = [
        'section_code' => 'CS-1A', 
        'year_level' => 1,
        'course' => 'CS',
        'section_letter' => 'A',
        'student_count' => 30,
        'status' => 'active'
    ];
    
    $inserted = $db->table('sections')->insert($sectionData);
    if ($inserted) {
        $sectionId = $db->insertID();
        echo "Created default section with ID: $sectionId<br>";
    } else {
        echo "Failed to create default section!<br>";
        exit;
    }
} else {
    // Get first section ID
    $firstSection = $db->table('sections')->get(1)->getRowArray();
    $sectionId = $firstSection['section_id'];
    echo "Using existing section: ID=$sectionId, Code={$firstSection['section_code']}<br>";
}

// STEP 2: Update schedules without section IDs
echo "<h2>Step 2: Update schedules</h2>";
$missingCount = $db->table('schedules')
    ->where('section_id IS NULL')
    ->orWhere('section_id', 0)
    ->countAllResults();
echo "Found $missingCount schedules without section IDs.<br>";

if ($missingCount > 0) {
    $updated = $db->table('schedules')
        ->set('section_id', $sectionId)
        ->where('section_id IS NULL')
        ->orWhere('section_id', 0)
        ->update();
    
    echo "Updated $updated schedules with section ID $sectionId.<br>";
} else {
    echo "No schedules need updating.<br>";
}

// STEP 3: Verify fix
echo "<h2>Step 3: Verify fix</h2>";
$query = $db->query("
    SELECT s.schedule_id, s.section_id, sec.section_code 
    FROM schedules s 
    LEFT JOIN sections sec ON s.section_id = sec.section_id 
    LIMIT 10
");

$results = $query->getResultArray();
echo "Sample of schedule-section relationships:<br>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Schedule ID</th><th>Section ID</th><th>Section Code</th></tr>";
foreach ($results as $row) {
    echo "<tr>";
    echo "<td>{$row['schedule_id']}</td>";
    echo "<td>{$row['section_id']}</td>";
    echo "<td>{$row['section_code']}</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h2>Done!</h2>";
echo "<a href='admin/schedules'>Go to Schedules Page</a>";
?>