<?php
// tools/scan_draft_conflicts.php
// Usage: php tools/scan_draft_conflicts.php [--semester="First Semester"] [--school_year="2024-2025"]

$configPath = __DIR__ . '/../app/Config/Database.php';
if (!is_file($configPath)) {
    fwrite(STDERR, "Database config not found at $configPath\n");
    exit(1);
}

$contents = file_get_contents($configPath);

$map = [
    'hostname' => 'localhost',
    'username' => 'root',
    'password' => '',
    'database' => '',
    'port' => 3306,
];

$matches = [];
if (preg_match("/\'hostname\'\s*=>\s*'([^']+)'/", $contents, $matches)) $map['hostname'] = $matches[1];
if (preg_match("/\'username\'\s*=>\s*'([^']*)'/", $contents, $matches)) $map['username'] = $matches[1];
if (preg_match("/\'password\'\s*=>\s*'([^']*)'/", $contents, $matches)) $map['password'] = $matches[1];
if (preg_match("/\'database\'\s*=>\s*'([^']*)'/", $contents, $matches)) $map['database'] = $matches[1];
if (preg_match("/\'port\'\s*=>\s*([0-9]+)/", $contents, $matches)) $map['port'] = (int)$matches[1];

$options = getopt('', ['semester::', 'school_year::']);
$semester = $options['semester'] ?? null;
$schoolYear = $options['school_year'] ?? null;

$mysqli = @new mysqli($map['hostname'], $map['username'], $map['password'], $map['database'], $map['port']);
if ($mysqli->connect_errno) {
    fwrite(STDERR, "Failed to connect to MySQL: ({$mysqli->connect_errno}) {$mysqli->connect_error}\n");
    exit(2);
}
$mysqli->set_charset('utf8mb4');

$filterWhere = '';
if ($semester !== null) {
    $esc = $mysqli->real_escape_string($semester);
    $filterWhere .= " AND d1.semester = '{$esc}' ";
}
if ($schoolYear !== null) {
    $esc = $mysqli->real_escape_string($schoolYear);
    $filterWhere .= " AND d1.school_year = '{$esc}' ";
}

$overlap = "(d1.start_time < x2.end_time AND d1.end_time > x2.start_time)";

// We'll build queries for draft vs draft (self-join) and draft vs active schedules

// Draft vs Draft - Teacher
$draftDraftTeacher = "
SELECT d1.id AS d1_id, d2.id AS d2_id, d1.teacher_id, CONCAT(IFNULL(t.first_name,''),' ',IFNULL(t.last_name,'')) AS teacher,
       d1.day_of_week, d1.semester, d1.school_year, d1.start_time AS d1_start, d1.end_time AS d1_end,
       d2.start_time AS d2_start, d2.end_time AS d2_end
FROM draft_schedules d1
JOIN draft_schedules d2 ON d1.id < d2.id
  AND d1.day_of_week = d2.day_of_week
  AND d1.semester = d2.semester AND d1.school_year = d2.school_year
  AND d1.teacher_id = d2.teacher_id
  AND (d1.start_time < d2.end_time AND d1.end_time > d2.start_time)
LEFT JOIN teachers t ON t.id = d1.teacher_id
WHERE 1 {$filterWhere}
ORDER BY d1.teacher_id, d1.day_of_week, d1.start_time
";

// Draft vs Draft - Room
$draftDraftRoom = "
SELECT d1.id AS d1_id, d2.id AS d2_id, d1.room_id, d1.day_of_week, d1.semester, d1.school_year,
       d1.start_time AS d1_start, d1.end_time AS d1_end, d2.start_time AS d2_start, d2.end_time AS d2_end
FROM draft_schedules d1
JOIN draft_schedules d2 ON d1.id < d2.id
  AND d1.day_of_week = d2.day_of_week
  AND d1.semester = d2.semester AND d1.school_year = d2.school_year
  AND d1.room_id = d2.room_id
  AND (d1.start_time < d2.end_time AND d1.end_time > d2.start_time)
WHERE 1 {$filterWhere}
ORDER BY d1.room_id, d1.day_of_week, d1.start_time
";

// Draft vs Draft - Section
$draftDraftSection = "
SELECT d1.id AS d1_id, d2.id AS d2_id, d1.section_id, d1.day_of_week, d1.semester, d1.school_year,
       d1.start_time AS d1_start, d1.end_time AS d1_end, d2.start_time AS d2_start, d2.end_time AS d2_end
FROM draft_schedules d1
JOIN draft_schedules d2 ON d1.id < d2.id
  AND d1.day_of_week = d2.day_of_week
  AND d1.semester = d2.semester AND d1.school_year = d2.school_year
  AND d1.section_id = d2.section_id
  AND (d1.start_time < d2.end_time AND d1.end_time > d2.start_time)
WHERE 1 {$filterWhere}
ORDER BY d1.section_id, d1.day_of_week, d1.start_time
";

// Draft vs Active Schedules - Teacher
$draftScheduleTeacher = "
SELECT d.id AS draft_id, s.id AS sched_id, d.teacher_id, CONCAT(IFNULL(t.first_name,''),' ',IFNULL(t.last_name,'')) AS teacher,
       d.day_of_week, d.semester, d.school_year, d.start_time AS d_start, d.end_time AS d_end,
       s.start_time AS s_start, s.end_time AS s_end
FROM draft_schedules d
JOIN schedules s ON d.day_of_week = s.day_of_week
  AND d.semester = s.semester AND d.school_year = s.school_year
  AND d.teacher_id = s.teacher_id
  AND (d.start_time < s.end_time AND d.end_time > s.start_time)
LEFT JOIN teachers t ON t.id = d.teacher_id
WHERE s.status = 'active' {$filterWhere}
ORDER BY d.teacher_id, d.day_of_week, d.start_time
";

// Draft vs Active - Room
$draftScheduleRoom = "
SELECT d.id AS draft_id, s.id AS sched_id, d.room_id, d.day_of_week, d.semester, d.school_year,
       d.start_time AS d_start, d.end_time AS d_end, s.start_time AS s_start, s.end_time AS s_end
FROM draft_schedules d
JOIN schedules s ON d.day_of_week = s.day_of_week
  AND d.semester = s.semester AND d.school_year = s.school_year
  AND d.room_id = s.room_id
  AND (d.start_time < s.end_time AND d.end_time > s.start_time)
WHERE s.status = 'active' {$filterWhere}
ORDER BY d.room_id, d.day_of_week, d.start_time
";

// Draft vs Active - Section
$draftScheduleSection = "
SELECT d.id AS draft_id, s.id AS sched_id, d.section_id, d.day_of_week, d.semester, d.school_year,
       d.start_time AS d_start, d.end_time AS d_end, s.start_time AS s_start, s.end_time AS s_end
FROM draft_schedules d
JOIN schedules s ON d.day_of_week = s.day_of_week
  AND d.semester = s.semester AND d.school_year = s.school_year
  AND d.section_id = s.section_id
  AND (d.start_time < s.end_time AND d.end_time > s.start_time)
WHERE s.status = 'active' {$filterWhere}
ORDER BY d.section_id, d.day_of_week, d.start_time
";

function runQuery($mysqli, $sql) {
    $rows = [];
    if ($res = $mysqli->query($sql)) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
        $res->free();
    } else {
        fwrite(STDERR, "Query error: " . $mysqli->error . "\nSQL: $sql\n");
    }
    return $rows;
}

$ddTeacher = runQuery($mysqli, $draftDraftTeacher);
$ddRoom = runQuery($mysqli, $draftDraftRoom);
$ddSection = runQuery($mysqli, $draftDraftSection);

$dsTeacher = runQuery($mysqli, $draftScheduleTeacher);
$dsRoom = runQuery($mysqli, $draftScheduleRoom);
$dsSection = runQuery($mysqli, $draftScheduleSection);

$output = [
    'meta' => [
        'checked_at' => date('c'),
        'semester' => $semester,
        'school_year' => $schoolYear
    ],
    'draft_vs_draft' => [
        'teacher_conflicts' => $ddTeacher,
        'room_conflicts' => $ddRoom,
        'section_conflicts' => $ddSection
    ],
    'draft_vs_active' => [
        'teacher_conflicts' => $dsTeacher,
        'room_conflicts' => $dsRoom,
        'section_conflicts' => $dsSection
    ]
];

// Count draft records checked
$countSql = "SELECT COUNT(*) AS c FROM draft_schedules WHERE 1" . ($filterWhere ? str_replace('d1.', '', $filterWhere) : '');
if ($res = $mysqli->query($countSql)) {
    $row = $res->fetch_assoc();
    $output['meta']['draft_count'] = (int)$row['c'];
    $res->free();
}

$mysqli->close();

echo json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;

exit(0);
