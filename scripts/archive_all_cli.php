<?php
// Usage: php archive_all_cli.php "First Semester" "2021-2022"
$semester = $argv[1] ?? 'First Semester';
$schoolYear = $argv[2] ?? '2021-2022';

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'ai_scheduler';

$mysqli = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($mysqli->connect_errno) {
    echo json_encode(['success' => false, 'error' => 'DB connect failed: ' . $mysqli->connect_error]) . PHP_EOL;
    exit(1);
}

// Fetch active schedules for semester & school year
$stmt = $mysqli->prepare("SELECT s.id, s.teacher_id, t.first_name, t.last_name, t.employee_id, s.subject_id, sub.subject_code, sub.subject_name, s.section_id, sec.section_name, s.room_id, r.room_number, s.day_of_week, s.start_time, s.end_time, s.semester, s.school_year, s.status, s.ai_generated, s.confidence_score, s.created_at FROM schedules s LEFT JOIN teachers t ON t.id = s.teacher_id LEFT JOIN subjects sub ON sub.id = s.subject_id LEFT JOIN sections sec ON sec.id = s.section_id LEFT JOIN rooms r ON r.id = s.room_id WHERE s.semester = ? AND s.school_year = ? AND s.status = 'active'");
if (!$stmt) {
    echo json_encode(['success' => false, 'error' => 'Prepare failed: ' . $mysqli->error]) . PHP_EOL;
    exit(1);
}
$stmt->bind_param('ss', $semester, $schoolYear);
$stmt->execute();
$res = $stmt->get_result();
$rows = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (empty($rows)) {
    echo json_encode(['success' => true, 'message' => 'No active schedules found to archive for ' . $semester . ' ' . $schoolYear, 'total' => 0]) . PHP_EOL;
    exit(0);
}

$projectRoot = dirname(__DIR__);
$csvDir = $projectRoot . DIRECTORY_SEPARATOR . 'data';
if (!is_dir($csvDir)) {
    mkdir($csvDir, 0777, true);
}
$csvPath = $csvDir . DIRECTORY_SEPARATOR . 'historical_schedules.csv';
$header = ['id','teacher_id','teacher_name','subject_id','subject_name','section_id','section_name','room_id','room_name','day_of_week','start_time','end_time','semester','school_year','status','ai_generated','confidence_score','created_at'];

$fp = fopen($csvPath, 'a');
if (!$fp) {
    echo json_encode(['success' => false, 'error' => 'Failed to open CSV for writing: ' . $csvPath]) . PHP_EOL;
    exit(1);
}

$writeHeader = !file_exists($csvPath) || filesize($csvPath) === 0;
if ($writeHeader) {
    fputcsv($fp, $header);
}

$ids = [];
foreach ($rows as $r) {
    $teacherName = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: ($r['employee_id'] ?? '');
    $subjectName = (isset($r['subject_code']) ? $r['subject_code'] . ' - ' : '') . ($r['subject_name'] ?? '');
    $roomName = $r['room_number'] ?? '';

    $row = [
        $r['id'],
        $r['teacher_id'],
        $teacherName,
        $r['subject_id'],
        $subjectName,
        $r['section_id'],
        $r['section_name'],
        $r['room_id'],
        $roomName,
        $r['day_of_week'],
        $r['start_time'],
        $r['end_time'],
        $r['semester'],
        $r['school_year'],
        $r['status'],
        $r['ai_generated'],
        $r['confidence_score'],
        $r['created_at']
    ];

    fputcsv($fp, $row);
    $ids[] = (int)$r['id'];
}

fclose($fp);

// Delete the archived rows
$idList = implode(',', $ids);
$delSql = "DELETE FROM schedules WHERE id IN ($idList)";
$delRes = $mysqli->query($delSql);
if ($delRes === false) {
    echo json_encode(['success' => false, 'error' => 'Failed to delete archived rows: ' . $mysqli->error]) . PHP_EOL;
    exit(1);
}

echo json_encode(['success' => true, 'message' => 'Archived schedules to CSV and deleted from schedules table', 'total' => count($ids), 'csv' => $csvPath]) . PHP_EOL;
return 0;
