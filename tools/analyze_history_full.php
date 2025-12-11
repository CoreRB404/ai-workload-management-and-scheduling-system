<?php
// tools/analyze_history_full.php
// Usage: php tools/analyze_history_full.php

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

function run($mysqli,$sql){$r=$mysqli->query($sql); if(!$r){fwrite(STDERR,"Query error: {$mysqli->error}\n"); return []; } $out=[]; while($row=$r->fetch_assoc()) $out[]=$row; $r->free(); return $out; }

// Total rows
$total = run($mysqli, "SELECT COUNT(*) AS total FROM historical_schedules")[0]['total'] ?? 0;

// Per-teacher counts
$perTeacher = run($mysqli, "SELECT hs.teacher_id, CONCAT(IFNULL(t.first_name,''),' ',IFNULL(t.last_name,'')) AS teacher, COUNT(*) AS cnt FROM historical_schedules hs LEFT JOIN teachers t ON t.id=hs.teacher_id GROUP BY hs.teacher_id ORDER BY cnt DESC");

// Per-subject counts
$perSubject = run($mysqli, "SELECT hs.subject_id, CONCAT(IFNULL(s.subject_code,''),' - ',IFNULL(s.subject_name,'')) AS subject, COUNT(*) AS cnt FROM historical_schedules hs LEFT JOIN subjects s ON s.id=hs.subject_id GROUP BY hs.subject_id ORDER BY cnt DESC");

// performance_rating distribution
$ratingDist = run($mysqli, "SELECT performance_rating, COUNT(*) AS cnt FROM historical_schedules GROUP BY performance_rating ORDER BY performance_rating DESC");

// day_of_week distribution
$dayDist = run($mysqli, "SELECT day_of_week, COUNT(*) AS cnt FROM historical_schedules GROUP BY day_of_week ORDER BY FIELD(day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')");

$
// hour distribution (extract hour from start_time)
$hourDist = run($mysqli, "SELECT HOUR(start_time) AS hour, COUNT(*) AS cnt FROM historical_schedules GROUP BY HOUR(start_time) ORDER BY hour");

// top teacher-subject pairs
$topPairs = run($mysqli, "SELECT hs.teacher_id, hs.subject_id, CONCAT(IFNULL(t.first_name,''),' ',IFNULL(t.last_name,'')) AS teacher, CONCAT(IFNULL(s.subject_code,''),' - ',IFNULL(s.subject_name,'')) AS subject, COUNT(*) AS cnt FROM historical_schedules hs LEFT JOIN teachers t ON t.id=hs.teacher_id LEFT JOIN subjects s ON s.id=hs.subject_id GROUP BY hs.teacher_id, hs.subject_id ORDER BY cnt DESC LIMIT 50");

$mysqli->close();

echo json_encode(['meta'=>['generated_at'=>date('c')],'total'=>$total,'per_teacher'=>$perTeacher,'per_subject'=>$perSubject,'rating_distribution'=>$ratingDist,'day_distribution'=>$dayDist,'hour_distribution'=>$hourDist,'top_teacher_subject_pairs'=>$topPairs], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);

exit(0);
