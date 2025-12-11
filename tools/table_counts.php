<?php
// tools/table_counts.php
// Usage: php tools/table_counts.php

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

$tables = ['historical_schedules','schedules','draft_schedules','teachers','subjects','rooms','sections','section_subjects'];
$out = ['meta'=>['db'=>$map['database'],'generated_at'=>date('c')],'counts'=>[]];

foreach ($tables as $t) {
    $res = $mysqli->query("SELECT COUNT(*) AS c FROM `{$t}`");
    if ($res) { $row = $res->fetch_assoc(); $out['counts'][$t] = (int)$row['c']; $res->free(); }
    else { $out['counts'][$t] = 'ERROR: '.$mysqli->error; }
}

$mysqli->close();
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
exit(0);
