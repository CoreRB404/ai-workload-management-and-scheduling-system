<?php
// tools/compare_section_subject_sessions.php
// Usage: php tools/compare_section_subject_sessions.php [--semester="First Semester"] [--school_year="2024-2025"]

$opts = [];
foreach ($argv as $a) {
    if (strpos($a, '--semester=') === 0) $opts['semester'] = substr($a, 11);
    if (strpos($a, '--school_year=') === 0) $opts['school_year'] = substr($a, 14);
}

$semester = $opts['semester'] ?? 'First Semester';
$schoolYear = $opts['school_year'] ?? '2024-2025';

$configPath = __DIR__ . '/../app/Config/Database.php';
if (!is_file($configPath)) { fwrite(STDERR, "DB config not found\n"); exit(1); }
$contents = file_get_contents($configPath);
$map = ['hostname'=>'localhost','username'=>'root','password'=>'', 'database'=>'','port'=>3306];
if (preg_match("/'hostname'\s*=>\s*'([^']+)'/", $contents, $m)) $map['hostname']=$m[1];
if (preg_match("/'username'\s*=>\s*'([^']*)'/", $contents, $m)) $map['username']=$m[1];
if (preg_match("/'password'\s*=>\s*'([^']*)'/", $contents, $m)) $map['password']=$m[1];
if (preg_match("/'database'\s*=>\s*'([^']*)'/", $contents, $m)) $map['database']=$m[1];
if (preg_match("/'port'\s*=>\s*([0-9]+)/", $contents, $m)) $map['port']=(int)$m[1];

$mysqli = @new mysqli($map['hostname'],$map['username'],$map['password'],$map['database'],$map['port']);
if ($mysqli->connect_errno) { fwrite(STDERR, "DB connect failed: {$mysqli->connect_error}\n"); exit(2); }
$mysqli->set_charset('utf8mb4');

$out = ['meta'=>['db'=>$map['database'],'semester'=>$semester,'school_year'=>$schoolYear,'generated_at'=>date('c')],'rows'=>[]];

// Build expected sessions per section+subject using subjects.hours_per_week if available
$sql = "SELECT ss.section_id, sections.section_name, ss.subject_id, subjects.subject_code, subjects.subject_name, IFNULL(subjects.hours_per_week, 1) AS expected_sessions
FROM section_subjects ss
LEFT JOIN subjects ON subjects.id = ss.subject_id
LEFT JOIN sections ON sections.id = ss.section_id
ORDER BY sections.section_name, subjects.subject_code";

$res = $mysqli->query($sql);
if (!$res) { fwrite(STDERR, "Error querying section_subjects: {$mysqli->error}\n"); exit(3); }

$pairs = [];
while ($r = $res->fetch_assoc()) {
    $key = $r['section_id'] . '|' . $r['subject_id'];
    $pairs[$key] = [
        'section_id' => $r['section_id'],
        'section_name' => $r['section_name'],
        'subject_id' => $r['subject_id'],
        'subject_code' => $r['subject_code'],
        'subject_name' => $r['subject_name'],
        'expected_sessions' => (int)$r['expected_sessions']
    ];
}
$res->free();

// Count actual scheduled slots per section+subject in active schedules for the semester/year
$sql2 = "SELECT section_id, subject_id, COUNT(*) AS scheduled_slots
FROM schedules
WHERE status = 'active' AND semester = '" . $mysqli->real_escape_string($semester) . "' AND school_year = '" . $mysqli->real_escape_string($schoolYear) . "'
GROUP BY section_id, subject_id";

$res2 = $mysqli->query($sql2);
if (!$res2) { fwrite(STDERR, "Error querying schedules: {$mysqli->error}\n"); exit(4); }

while ($r = $res2->fetch_assoc()) {
    $key = $r['section_id'] . '|' . $r['subject_id'];
    $scheduled = (int)$r['scheduled_slots'];
    if (isset($pairs[$key])) {
        $pairs[$key]['scheduled_slots'] = $scheduled;
        $pairs[$key]['difference'] = $scheduled - $pairs[$key]['expected_sessions'];
    } else {
        // subject scheduled but not assigned to section
        $pairs[$key] = [
            'section_id' => $r['section_id'],
            'section_name' => null,
            'subject_id' => $r['subject_id'],
            'subject_code' => null,
            'subject_name' => null,
            'expected_sessions' => 0,
            'scheduled_slots' => $scheduled,
            'difference' => $scheduled
        ];
    }
}
$res2->free();

// Also include any assigned pairs without scheduled slots
foreach ($pairs as $k => &$p) {
    if (!isset($p['scheduled_slots'])) $p['scheduled_slots'] = 0;
    if (!isset($p['difference'])) $p['difference'] = $p['scheduled_slots'] - $p['expected_sessions'];
    $out['rows'][] = $p;
}

// Sort by section then subject
usort($out['rows'], function($a,$b){
    $s = strcmp($a['section_name'] ?? '', $b['section_name'] ?? '');
    if ($s !== 0) return $s;
    return strcmp($a['subject_code'] ?? '', $b['subject_code'] ?? '');
});

$mysqli->close();

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
exit(0);
