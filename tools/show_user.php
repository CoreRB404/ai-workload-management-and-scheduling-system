<?php
// tools/show_user.php --id=1
$opts = [];
foreach ($argv as $a) {
    if (strpos($a, '--id=') === 0) $opts['id'] = (int)substr($a, 5);
}
$id = $opts['id'] ?? 1;
$configPath = __DIR__ . '/../app/Config/Database.php';
$contents = file_get_contents($configPath);
$map = ['hostname'=>'localhost','username'=>'root','password'=>'', 'database'=>'ai_scheduler','port'=>3306];
if (preg_match("/'hostname'\s*=>\s*'([^']+)'/", $contents, $m)) $map['hostname']=$m[1];
if (preg_match("/'username'\s*=>\s*'([^']*)'/", $contents, $m)) $map['username']=$m[1];
if (preg_match("/'password'\s*=>\s*'([^']*)'/", $contents, $m)) $map['password']=$m[1];
if (preg_match("/'database'\s*=>\s*'([^']*)'/", $contents, $m)) $map['database']=$m[1];
if (preg_match("/'port'\s*=>\s*([0-9]+)/", $contents, $m)) $map['port']=(int)$m[1];

$mysqli = @new mysqli($map['hostname'],$map['username'],$map['password'],$map['database'],$map['port']);
if ($mysqli->connect_errno) { fwrite(STDERR, "DB connect failed: {$mysqli->connect_error}\n"); exit(2); }
$mysqli->set_charset('utf8mb4');
$res = $mysqli->query("SELECT id, email, role, teacher_id FROM users WHERE id = " . (int)$id);
if (!$res) { fwrite(STDERR, "Select failed: {$mysqli->error}\n"); exit(3); }
$row = $res->fetch_assoc();
if (!$row) { fwrite(STDERR, "User id {$id} not found\n"); exit(4); }
echo json_encode($row, JSON_PRETTY_PRINT) . PHP_EOL;
$mysqli->close();
