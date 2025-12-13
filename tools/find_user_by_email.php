<?php
// tools/find_user_by_email.php --email=foo@example.com
$options = [];
foreach ($argv as $arg) {
    if (strpos($arg, '--email=') === 0) $options['email'] = substr($arg, 8);
}
$email = $options['email'] ?? '11111@example.com';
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
$escaped = $mysqli->real_escape_string($email);
$res = $mysqli->query("SELECT id, email, role, teacher_id FROM users WHERE email = '{$escaped}'");
if (!$res) { fwrite(STDERR, "Select failed: {$mysqli->error}\n"); exit(3); }
$rows = [];
while ($r = $res->fetch_assoc()) $rows[] = $r;
if (empty($rows)) { echo "No users found with email {$email}\n"; exit(0); }
echo json_encode($rows, JSON_PRETTY_PRINT) . PHP_EOL;
$mysqli->close();
