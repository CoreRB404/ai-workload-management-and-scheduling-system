<?php
// tools/analyze_draft_confidence.php
// Usage: php tools/analyze_draft_confidence.php

$configPath = __DIR__ . '/../app/Config/Database.php';
if (!is_file($configPath)) { fwrite(STDERR, "DB config not found\n"); exit(1); }
$contents = file_get_contents($configPath);
$map = ['hostname'=>'localhost','username'=>'root','password'=>'', 'database'=>'','port'=>3306];
if (preg_match("/\'hostname\'\s*=>\s*'([^']+)'/", $contents, $m)) $map['hostname']=$m[1];
if (preg_match("/\'username\'\s*=>\s*'([^']*)'/", $contents, $m)) $map['username']=$m[1];
if (preg_match("/\'password\'\s*=>\s*'([^']*)'/", $contents, $m)) $map['password']=$m[1];
if (preg_match("/\'database\'\s*=>\s*'([^']*)'/", $contents, $m)) $map['database']=$m[1];
if (preg_match("/\'port\'\s*=>\s*([0-9]+)/", $contents, $m)) $map['port']=(int)$m[1];

$mysqli = @new mysqli($map['hostname'],$map['username'],$map['password'],$map['database'],$map['port']);
if ($mysqli->connect_errno) { fwrite(STDERR, "DB connect failed: {$mysqli->connect_error}\n"); exit(2); }
$mysqli->set_charset('utf8mb4');

// Query generated drafts
$sql = "SELECT d.id, d.teacher_id, d.subject_id, d.section_id, d.room_id, d.day_of_week, d.start_time, d.end_time, d.confidence_score, d.ai_generated, t.first_name, t.last_name, s.subject_name
        FROM draft_schedules d
        LEFT JOIN teachers t ON t.id = d.teacher_id
        LEFT JOIN subjects s ON s.id = d.subject_id
        WHERE d.ai_generated = 1";

$res = $mysqli->query($sql);
if (!$res) { fwrite(STDERR, "Query error: {$mysqli->error}\n"); exit(3); }

$rows = [];
while ($r = $res->fetch_assoc()) {
    $rows[] = $r;
}
$res->free();

$counts = count($rows);
if ($counts === 0) {
    echo json_encode(['meta'=>['checked'=>0],'error'=>'No AI-generated draft schedules found'], JSON_PRETTY_PRINT) . PHP_EOL;
    $mysqli->close();
    exit(0);
}

$confidences = array_map(function($r){ return is_numeric($r['confidence_score']) ? floatval($r['confidence_score']) : null; }, $rows);
$valid = array_filter($confidences, function($v){ return $v !== null; });
$validCount = count($valid);
$sum = array_sum($valid);
$avg = $validCount ? $sum / $validCount : null;
$min = $validCount ? min($valid) : null;
$max = $validCount ? max($valid) : null;

// std dev
$std = null;
if ($validCount) {
    $mean = $avg;
    $variance = array_sum(array_map(function($v) use ($mean){ return pow($v - $mean, 2); }, $valid)) / $validCount;
    $std = sqrt($variance);
}

// histogram buckets 0-20,20-40,...,80-100
$buckets = ["0-20"=>0,"20-40"=>0,"40-60"=>0,"60-80"=>0,"80-100"=>0];
foreach ($valid as $v) {
    if ($v < 20) $buckets['0-20']++;
    elseif ($v < 40) $buckets['20-40']++;
    elseif ($v < 60) $buckets['40-60']++;
    elseif ($v < 80) $buckets['60-80']++;
    else $buckets['80-100']++;
}

// per-teacher stats
$perTeacher = [];
foreach ($rows as $r) {
    $tid = $r['teacher_id'];
    $name = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
    if (!isset($perTeacher[$tid])) $perTeacher[$tid] = ['teacher'=>$name,'count'=>0,'sum'=>0,'min'=>null,'max'=>null];
    $perTeacher[$tid]['count']++;
    $conf = is_numeric($r['confidence_score']) ? floatval($r['confidence_score']) : null;
    if ($conf !== null) {
        $perTeacher[$tid]['sum'] += $conf;
        $perTeacher[$tid]['min'] = $perTeacher[$tid]['min'] === null ? $conf : min($perTeacher[$tid]['min'],$conf);
        $perTeacher[$tid]['max'] = $perTeacher[$tid]['max'] === null ? $conf : max($perTeacher[$tid]['max'],$conf);
    }
}
foreach ($perTeacher as $k => $v) {
    $perTeacher[$k]['avg'] = $v['count'] && $v['sum'] ? ($v['sum'] / $v['count']) : null;
}

// lowest/highest confidences
usort($rows, function($a,$b){ $av = is_numeric($a['confidence_score'])?floatval($a['confidence_score']):-INF; $bv = is_numeric($b['confidence_score'])?floatval($b['confidence_score']):-INF; return $av <=> $bv; });
$lowest = array_slice($rows, 0, 10);
$highest = array_slice($rows, -10);

$mysqli->close();

$output = [
    'meta'=>['checked'=>$counts,'valid_confidences'=>$validCount,'generated_at'=>date('c')],
    'summary'=>['avg'=> $avg, 'min'=>$min, 'max'=>$max, 'std'=>$std, 'histogram'=>$buckets],
    'per_teacher'=>$perTeacher,
    'lowest_confidence_samples'=>$lowest,
    'highest_confidence_samples'=>$highest
];

echo json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;

exit(0);
