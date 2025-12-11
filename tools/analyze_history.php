<?php
// tools/analyze_history.php
// Usage: php tools/analyze_history.php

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

// 1) Count historical records per teacher (used in training)
$sql1 = "SELECT hs.teacher_id, CONCAT(IFNULL(t.first_name,''),' ',IFNULL(t.last_name,'')) AS teacher, COUNT(*) AS cnt
FROM historical_schedules hs
LEFT JOIN teachers t ON t.id = hs.teacher_id
WHERE hs.performance_rating >= 3
GROUP BY hs.teacher_id
ORDER BY cnt DESC";

// 2) Count teacher-subject pair frequency
$sql2 = "SELECT hs.teacher_id, hs.subject_id, CONCAT(IFNULL(t.first_name,''),' ',IFNULL(t.last_name,'')) AS teacher, CONCAT(IFNULL(s.subject_code,''),' - ',IFNULL(s.subject_name,'')) AS subject, COUNT(*) AS cnt
FROM historical_schedules hs
LEFT JOIN teachers t ON t.id = hs.teacher_id
LEFT JOIN subjects s ON s.id = hs.subject_id
WHERE hs.performance_rating >= 3
GROUP BY hs.teacher_id, hs.subject_id
ORDER BY cnt DESC LIMIT 50";

// 3) Basic stats: total records used
$sql3 = "SELECT COUNT(*) AS total FROM historical_schedules WHERE performance_rating >= 3";

function run($mysqli,$sql){$r=$mysqli->query($sql); if(!$r){fwrite(STDERR,"Query error: {$mysqli->error}\n"); return []; } $out=[]; while($row=$r->fetch_assoc()) $out[]=$row; $r->free(); return $out; }

$out1 = run($mysqli,$sql1);
$out2 = run($mysqli,$sql2);
$out3 = run($mysqli,$sql3);

$mysqli->close();

echo json_encode(['meta'=>['generated_at'=>date('c')],'total_historical'=>(int)$out3[0]['total'],'per_teacher'=>$out1,'top_teacher_subject_pairs'=>$out2], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);

exit(0);
