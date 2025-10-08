<?php

// Create a section if none exist
require 'app/Config/Database.php';

$db = new Config\Database();
$conn = $db->connect();

// Check if we have any sections
$sectionCount = $conn->table('sections')->countAllResults();

// If no sections, create one
if ($sectionCount == 0) {
    echo "<h1>No sections found. Creating a test section...</h1>";
    
    // Insert a test section
    $data = [
        'section_code' => 'CS101',
        'year_level' => 1,
        'course' => 'CS',
        'section_letter' => 'A',
        'student_count' => 30,
        'status' => 'active'
    ];
    
    $result = $conn->table('sections')->insert($data);
    
    if ($result) {
        $sectionId = $conn->insertID();
        echo "<p style='color:green'>Successfully created section with ID: " . $sectionId . "</p>";
        
        // Now update all schedules to use this section
        $updateResult = $conn->table('schedules')
            ->set('section_id', $sectionId)
            ->where('section_id IS NULL')
            ->orWhere('section_id', 0)
            ->update();
            
        echo "<p style='color:green'>Updated " . $updateResult . " schedules to use section ID " . $sectionId . "</p>";
    } else {
        echo "<p style='color:red'>Failed to create section.</p>";
    }
} else {
    echo "<h1>Found " . $sectionCount . " sections in database.</h1>";
    
    // Get one section to use
    $section = $conn->table('sections')->get()->getRowArray();
    
    // Update all schedules without a section
    $updateResult = $conn->table('schedules')
        ->set('section_id', $section['section_id'])
        ->where('section_id IS NULL')
        ->orWhere('section_id', 0)
        ->update();
        
    if ($updateResult > 0) {
        echo "<p style='color:green'>Updated " . $updateResult . " schedules to use section ID " . $section['section_id'] . " (" . $section['section_code'] . ")</p>";
    } else {
        echo "<p style='color:blue'>All schedules already have section IDs assigned.</p>";
    }
}

echo "<p><a href='debug_detailed_schedule.php'>Go to detailed schedule debug</a></p>";
echo "<p><a href='admin/schedules'>Go to schedule view</a></p>";