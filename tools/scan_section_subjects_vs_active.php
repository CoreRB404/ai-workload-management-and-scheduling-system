<?php
// tools/scan_section_subjects_vs_active.php
// Usage: php tools/scan_section_subjects_vs_active.php [--semester="First Semester"] [--school_year="2024-2025"]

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

$out = ['meta'=>['db'=>$map['database'],'semester'=>$semester,'school_year'=>$schoolYear,'generated_at'=>date('c')],'sections'=>[]];

// Expected subjects per section from section_subjects
$sql1 = "SELECT ss.section_id AS section_id, sections.section_name AS section_name, COUNT(ss.subject_id) AS expected_count, GROUP_CONCAT(DISTINCT subjects.subject_code ORDER BY subjects.subject_code SEPARATOR ', ') AS expected_subjects
FROM section_subjects ss
LEFT JOIN sections ON sections.id = ss.section_id
LEFT JOIN subjects ON subjects.id = ss.subject_id
GROUP BY ss.section_id";

$res1 = $mysqli->query($sql1);
if ($res1) {
    while ($r = $res1->fetch_assoc()) {
        $id = $r['section_id'];
        $out['sections'][$id] = [
            'section_id' => $id,
            'section_name' => $r['section_name'] ?? null,
            'expected_count' => (int)$r['expected_count'],
            'expected_subjects' => $r['expected_subjects'] ?? ''
        ];
    }
    $res1->free();
} else {
    fwrite(STDERR, "Error querying section_subjects: {$mysqli->error}\n");
}

// Active schedules per section for given semester and school_year
$sql2 = "SELECT schedules.section_id AS section_id, sections.section_name AS section_name, COUNT(*) AS active_count, GROUP_CONCAT(DISTINCT subjects.subject_code ORDER BY subjects.subject_code SEPARATOR ', ') AS active_subjects
FROM schedules
LEFT JOIN sections ON sections.id = schedules.section_id
LEFT JOIN subjects ON subjects.id = schedules.subject_id
WHERE schedules.status = 'active' AND schedules.semester = '" . $mysqli->real_escape_string($semester) . "' AND schedules.school_year = '" . $mysqli->real_escape_string($schoolYear) . "'
GROUP BY schedules.section_id";

$res2 = $mysqli->query($sql2);
if ($res2) {
    while ($r = $res2->fetch_assoc()) {
        $id = $r['section_id'];
        if (!isset($out['sections'][$id])) {
            $out['sections'][$id] = [
                'section_id' => $id,
                'section_name' => $r['section_name'] ?? null,
                'expected_count' => 0,
                'expected_subjects' => ''
            ];
        }
        $out['sections'][$id]['active_count'] = (int)$r['active_count'];
        $out['sections'][$id]['active_subjects'] = $r['active_subjects'] ?? '';
    }
    $res2->free();
} else {
    fwrite(STDERR, "Error querying schedules: {$mysqli->error}\n");
}

// Fill missing active_count for sections without active schedules
foreach ($out['sections'] as $id => &$s) {
    if (!isset($s['active_count'])) $s['active_count'] = 0;
    $s['difference'] = $s['active_count'] - $s['expected_count'];
}

// Convert associative to indexed and sort by section_name
$sections = array_values($out['sections']);
usort($sections, function($a,$b){ return strcmp($a['section_name'] ?? '', $b['section_name'] ?? ''); });
$out['sections'] = $sections;

$mysqli->close();

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
exit(0);
