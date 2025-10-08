<?php
// Check the database structure to verify the schedules table has section_id column

require 'app/Config/Database.php';
$config = new Config\Database();
$db = $config->connect();

// First, check table structure
echo "<h1>Database Structure Check</h1>";

// Check schedules table structure
$query = $db->query("DESCRIBE schedules");
$fields = $query->getResultArray();

echo "<h2>Schedules Table Structure:</h2>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";

$hasSection = false;
foreach ($fields as $field) {
    echo "<tr>";
    foreach ($field as $key => $value) {
        echo "<td>" . ($value ?? 'NULL') . "</td>";
        if ($key === 'Field' && $value === 'section_id') {
            $hasSection = true;
        }
    }
    echo "</tr>";
}
echo "</table>";

if (!$hasSection) {
    echo "<p style='color: red; font-weight: bold;'>WARNING: section_id column not found in schedules table!</p>";
    
    // Create table structure if needed
    echo "<h2>SQL to Add Section ID Column:</h2>";
    echo "<pre>ALTER TABLE `schedules` ADD `section_id` INT NULL DEFAULT NULL AFTER `room_id`;</pre>";
} else {
    echo "<p style='color: green; font-weight: bold;'>section_id column exists in schedules table.</p>";
}

// Check sections table structure
$query = $db->query("DESCRIBE sections");
$fields = $query->getResultArray();

echo "<h2>Sections Table Structure:</h2>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";

foreach ($fields as $field) {
    echo "<tr>";
    foreach ($field as $key => $value) {
        echo "<td>" . ($value ?? 'NULL') . "</td>";
    }
    echo "</tr>";
}
echo "</table>";

// Check for data
echo "<h2>Sample Data:</h2>";

// Sample data from schedules table
$query = $db->query("SELECT * FROM schedules WHERE section_id IS NOT NULL LIMIT 5");
$schedulesWithSections = $query->getResultArray();

echo "<h3>Schedules with section_id (first 5):</h3>";
if (count($schedulesWithSections) > 0) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr>";
    foreach (array_keys($schedulesWithSections[0]) as $header) {
        echo "<th>{$header}</th>";
    }
    echo "</tr>";
    
    foreach ($schedulesWithSections as $row) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . ($value ?? 'NULL') . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>No schedules found with section_id values!</p>";
}

// Sample data from sections table
$query = $db->query("SELECT * FROM sections LIMIT 5");
$sections = $query->getResultArray();

echo "<h3>Sections (first 5):</h3>";
if (count($sections) > 0) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr>";
    foreach (array_keys($sections[0]) as $header) {
        echo "<th>{$header}</th>";
    }
    echo "</tr>";
    
    foreach ($sections as $row) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . ($value ?? 'NULL') . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>No sections found in the database!</p>";
}
?>