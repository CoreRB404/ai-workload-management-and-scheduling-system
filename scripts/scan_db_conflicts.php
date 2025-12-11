<?php
// scripts/scan_db_conflicts.php
// Simple CLI script to scan `schedules` table for active conflicts (teacher/room/section)

$opts = getopt('', ['semester::', 'school_year::', 'help']);
if (isset($opts['help'])) {
    echo "Usage: php scan_db_conflicts.php [--semester=SEM] [--school_year=YEAR]\n";
    exit(0);
}
$semester = $opts['semester'] ?? null;
$schoolYear = $opts['school_year'] ?? null;

// Database config (taken from app/Config/Database.php default)
$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '';
$dbName = 'ai_scheduler';
$dbPort = 3306;

$mysqli = @new mysqli($dbHost, $dbUser, $dbPass, $dbName, $dbPort);
if ($mysqli->connect_errno) {
    fwrite(STDERR, "DB connect failed: ({$mysqli->connect_errno}) {$mysqli->connect_error}\n");
    exit(2);
}
$mysqli->set_charset('utf8mb4');

// Helper to build optional filters
$filter = "AND s1.status = 'active' AND s2.status = 'active'";
if ($semester !== null) {
    $filter .= " AND s1.semester = '" . $mysqli->real_escape_string($semester) . "' AND s2.semester = '" . $mysqli->real_escape_string($semester) . "'";
}
if ($schoolYear !== null) {
    $filter .= " AND s1.school_year = '" . $mysqli->real_escape_string($schoolYear) . "' AND s2.school_year = '" . $mysqli->real_escape_string($schoolYear) . "'";
}

// Overlap condition: start1 < end2 AND end1 > start2
$overlap = "(s1.start_time < s2.end_time AND s1.end_time > s2.start_time)";

$results = [
    'teacher_conflicts' => [],
    'room_conflicts' => [],
    'section_conflicts' => []
];

// 1) Teacher conflicts
$sql = "SELECT s1.id AS s1_id, s2.id AS s2_id, s1.teacher_id, s1.day_of_week, s1.start_time AS s1_start, s1.end_time AS s1_end, s2.start_time AS s2_start, s2.end_time AS s2_end
        FROM schedules s1
        JOIN schedules s2 ON s1.teacher_id = s2.teacher_id AND s1.id < s2.id
        WHERE s1.day_of_week = s2.day_of_week
        AND $overlap
        $filter";

if ($res = $mysqli->query($sql)) {
    while ($row = $res->fetch_assoc()) {
        $results['teacher_conflicts'][] = $row;
    }
    $res->free();
} else {
    fwrite(STDERR, "Query error (teacher): {$mysqli->error}\n");
}

// 2) Room conflicts
$sql = "SELECT s1.id AS s1_id, s2.id AS s2_id, s1.room_id, s1.day_of_week, s1.start_time AS s1_start, s1.end_time AS s1_end, s2.start_time AS s2_start, s2.end_time AS s2_end
        FROM schedules s1
        JOIN schedules s2 ON s1.room_id = s2.room_id AND s1.id < s2.id
        WHERE s1.day_of_week = s2.day_of_week
        AND $overlap
        $filter";

if ($res = $mysqli->query($sql)) {
    while ($row = $res->fetch_assoc()) {
        $results['room_conflicts'][] = $row;
    }
    $res->free();
} else {
    fwrite(STDERR, "Query error (room): {$mysqli->error}\n");
}

// 3) Section conflicts
$sql = "SELECT s1.id AS s1_id, s2.id AS s2_id, s1.section_id, s1.day_of_week, s1.start_time AS s1_start, s1.end_time AS s1_end, s2.start_time AS s2_start, s2.end_time AS s2_end
        FROM schedules s1
        JOIN schedules s2 ON s1.section_id = s2.section_id AND s1.id < s2.id
        WHERE s1.day_of_week = s2.day_of_week
        AND $overlap
        $filter";

if ($res = $mysqli->query($sql)) {
    while ($row = $res->fetch_assoc()) {
        $results['section_conflicts'][] = $row;
    }
    $res->free();
} else {
    fwrite(STDERR, "Query error (section): {$mysqli->error}\n");
}

$mysqli->close();

echo json_encode([
    'meta' => [
        'semester' => $semester,
        'school_year' => $schoolYear,
        'checked_status' => 'active',
        'teacher_conflicts' => count($results['teacher_conflicts']),
        'room_conflicts' => count($results['room_conflicts']),
        'section_conflicts' => count($results['section_conflicts'])
    ],
    'results' => $results
], JSON_PRETTY_PRINT);

exit(0);
