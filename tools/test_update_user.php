<?php
// tools/test_update_user.php
// Usage: php tools/test_update_user.php [--id=1] [--email=new@example.com]

$opts = [];
foreach ($argv as $a) {
    if (strpos($a, '--id=') === 0) $opts['id'] = (int)substr($a, 5);
    if (strpos($a, '--email=') === 0) $opts['email'] = substr($a, 8);
}

$id = $opts['id'] ?? 1;
$email = $opts['email'] ?? 'test-edit+' . time() . '@example.com';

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

// Show current row
$res = $mysqli->query("SELECT id, email, role, teacher_id FROM users WHERE id = " . (int)$id);
if (!$res) { fwrite(STDERR, "Select failed: {$mysqli->error}\n"); exit(3); }
$row = $res->fetch_assoc();
if (!$row) { fwrite(STDERR, "User id {$id} not found\n"); exit(4); }
echo "Before update: " . json_encode($row) . PHP_EOL;

$emailEsc = $mysqli->real_escape_string($email);
$sql = "UPDATE users SET email = '{$emailEsc}' WHERE id = " . (int)$id;
$ok = $mysqli->query($sql);
if (! $ok) { fwrite(STDERR, "Update failed: {$mysqli->error}\n"); exit(5); }

$res2 = $mysqli->query("SELECT id, email, role, teacher_id FROM users WHERE id = " . (int)$id);
$row2 = $res2->fetch_assoc();
echo "After update: " . json_encode($row2) . PHP_EOL;

$mysqli->close();
exit(0);
