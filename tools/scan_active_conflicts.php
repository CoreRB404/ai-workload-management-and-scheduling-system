<?php
// tools/scan_active_conflicts.php
// Usage (from project root):
// php tools/scan_active_conflicts.php [--semester="First Semester"] [--school_year="2024-2025"]

// Read DB config from app/Config/Database.php by parsing the file.
$configPath = __DIR__ . '/../app/Config/Database.php';
if (!is_file($configPath)) {
    fwrite(STDERR, "Database config not found at $configPath\n");
    exit(1);
}

$contents = file_get_contents($configPath);
// Simple regex-based parse for hostname/username/password/database/port
$defaults = [
    'hostname' => 'localhost',
    'username' => 'root',
    'password' => '',
    'database' => '',
    'port' => 3306,
];

$map = $defaults;

$matches = [];
if (preg_match("/\'hostname\'\s*=>\s*'([^']+)'/", $contents, $matches)) $map['hostname'] = $matches[1];
if (preg_match('/\'username\'\s*=>\s*\'([^\']*)\'/', $contents, $matches)) $map['username'] = $matches[1];
if (preg_match('/\'password\'\s*=>\s*\'([^\']*)\'/', $contents, $matches)) $map['password'] = $matches[1];
if (preg_match('/\'database\'\s*=>\s*\'([^\']*)\'/', $contents, $matches)) $map['database'] = $matches[1];
if (preg_match('/\'port\'\s*=>\s*([0-9]+)/', $contents, $matches)) $map['port'] = (int)$matches[1];

$options = getopt('', ['semester::', 'school_year::']);
$semester = $options['semester'] ?? null;
$schoolYear = $options['school_year'] ?? null;

$mysqli = @new mysqli($map['hostname'], $map['username'], $map['password'], $map['database'], $map['port']);
if ($mysqli->connect_errno) {
    fwrite(STDERR, "Failed to connect to MySQL: ({$mysqli->connect_errno}) {$mysqli->connect_error}\n");
    exit(2);
}
$mysqli->set_charset('utf8mb4');

// Helper to add optional filters
$filterWhere = '';
if ($semester !== null) {
    $esc = $mysqli->real_escape_string($semester);
    $filterWhere .= " AND s1.semester = '{$esc}' ";
}
if ($schoolYear !== null) {
    $esc = $mysqli->real_escape_string($schoolYear);
    $filterWhere .= " AND s1.school_year = '{$esc}' ";
}

$overlapCondition = "NOT (s1.end_time <= s2.start_time OR s1.start_time >= s2.end_time)";

// Teacher conflicts
$teacherSql = "
SELECT s1.id AS s1_id, s2.id AS s2_id, s1.teacher_id, CONCAT(IFNULL(t.first_name,''),' ',IFNULL(t.last_name,'')) AS teacher,
       s1.day_of_week, s1.semester, s1.school_year, s1.start_time AS s1_start, s1.end_time AS s1_end,
       s2.start_time AS s2_start, s2.end_time AS s2_end
FROM schedules s1
JOIN schedules s2 ON s1.id < s2.id
  AND s1.status = 'active' AND s2.status = 'active'
  AND s1.semester = s2.semester AND s1.school_year = s2.school_year
  AND s1.day_of_week = s2.day_of_week
  AND s1.teacher_id = s2.teacher_id
  AND {$overlapCondition}
LEFT JOIN teachers t ON t.id = s1.teacher_id
WHERE 1 {$filterWhere}
ORDER BY s1.teacher_id, s1.day_of_week, s1.start_time
";

// Room conflicts
$roomSql = "
SELECT s1.id AS s1_id, s2.id AS s2_id, s1.room_id, s1.day_of_week, s1.semester, s1.school_year,
       s1.start_time AS s1_start, s1.end_time AS s1_end, s2.start_time AS s2_start, s2.end_time AS s2_end
FROM schedules s1
JOIN schedules s2 ON s1.id < s2.id
  AND s1.status = 'active' AND s2.status = 'active'
  AND s1.semester = s2.semester AND s1.school_year = s2.school_year
  AND s1.day_of_week = s2.day_of_week
  AND s1.room_id = s2.room_id
  AND {$overlapCondition}
WHERE 1 {$filterWhere}
ORDER BY s1.room_id, s1.day_of_week, s1.start_time
";

// Section conflicts
$sectionSql = "
SELECT s1.id AS s1_id, s2.id AS s2_id, s1.section_id, s1.day_of_week, s1.semester, s1.school_year,
       s1.start_time AS s1_start, s1.end_time AS s1_end, s2.start_time AS s2_start, s2.end_time AS s2_end
FROM schedules s1
JOIN schedules s2 ON s1.id < s2.id
  AND s1.status = 'active' AND s2.status = 'active'
  AND s1.semester = s2.semester AND s1.school_year = s2.school_year
  AND s1.day_of_week = s2.day_of_week
  AND s1.section_id = s2.section_id
  AND {$overlapCondition}
WHERE 1 {$filterWhere}
ORDER BY s1.section_id, s1.day_of_week, s1.start_time
";

function runQuery($mysqli, $sql)
{
    $res = $mysqli->query($sql);
    if (!$res) {
        return ['error' => $mysqli->error];
    }
    $rows = [];
    while ($r = $res->fetch_assoc()) {
        $rows[] = $r;
    }
    $res->free();
    return $rows;
}

$teacherConflicts = runQuery($mysqli, $teacherSql);
$roomConflicts = runQuery($mysqli, $roomSql);
$sectionConflicts = runQuery($mysqli, $sectionSql);

$output = [
    'meta' => [
        'database' => $map['database'] ?? null,
        'host' => $map['hostname'] ?? null,
        'semester_filter' => $semester,
        'school_year_filter' => $schoolYear,
        'checked' => null
    ],
    'teacher_conflicts' => $teacherConflicts,
    'room_conflicts' => $roomConflicts,
    'section_conflicts' => $sectionConflicts
];

// Count checked records: attempt quick count of active schedules with filters
$countSql = "SELECT COUNT(*) AS c FROM schedules WHERE status = 'active'" . ($filterWhere ? str_replace('s1.', '', $filterWhere) : '');
if ($res = $mysqli->query($countSql)) {
    $row = $res->fetch_assoc();
    $output['meta']['checked'] = (int)$row['c'];
    $res->free();
}

$mysqli->close();

echo json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;

