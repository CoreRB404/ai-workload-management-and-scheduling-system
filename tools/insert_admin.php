<?php
// tools/insert_admin.php --email=psadmin@example.com --password=ChangeMe123!
$opts = [];
foreach ($argv as $a) {
    if (strpos($a, '--email=') === 0) $opts['email'] = substr($a, 8);
    if (strpos($a, '--password=') === 0) $opts['password'] = substr($a, 11);
}
$email = $opts['email'] ?? 'psadmin@example.com';
$pwd = $opts['password'] ?? 'ChangeMe123!';
$configPath = __DIR__ . '/../app/Config/Database.php';
$contents = file_get_contents($configPath);
$map = ['hostname'=>'localhost','username'=>'root','password'=>'', 'database'=>'ai_scheduler','port'=>3306];
if (preg_match("/'hostname'\s*=>\s*'([^']+)'/", $contents, $m)) $map['hostname']=$m[1];
if (preg_match("/'username'\s*=>\s*'([^']*)'/", $contents, $m)) $map['username']=$m[1];
if (preg_match("/'password'\s*=>\s*'([^']*)'/", $contents, $m)) $map['password']=$m[1];
if (preg_match("/'database'\s*=>\s*'([^']*)'/", $contents, $m)) $map['database']=$m[1];
if (preg_match("/'port'\s*=>\s*([0-9]+)/", $contents, $m)) $map['port']=(int)$m[1];

$mysqli = new mysqli($map['hostname'],$map['username'],$map['password'],$map['database'],$map['port']);
if ($mysqli->connect_errno) { fwrite(STDERR, "DB connect failed: {$mysqli->connect_error}\n"); exit(2); }
$hash = password_hash($pwd, PASSWORD_DEFAULT);
$stmt = $mysqli->prepare('INSERT INTO users (email, password_hash, role, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())');
$role = 'admin';
$stmt->bind_param('sss', $email, $hash, $role);
if (! $stmt->execute()) { fwrite(STDERR, "Insert failed: {$mysqli->error}\n"); exit(3); }
echo "Inserted id: {$stmt->insert_id}\n";
$stmt->close();
$mysqli->close();
