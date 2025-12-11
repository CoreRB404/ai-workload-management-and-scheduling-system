<?php
// tools/count_schedules_per_teacher.php
// Usage: php tools/count_schedules_per_teacher.php [--include-draft]

$configPath = __DIR__ . '/../app/Config/Database.php';
if (!is_file($configPath)) {
    fwrite(STDERR, "Database config not found at $configPath\n");
    exit(1);
}
$contents = file_get_contents($configPath);

$map = [
    'hostname' => 'localhost',
    'username' => 'root',
    'password' => '',
    'database' => '',
    'port' => 3306,
];
$matches = [];
if (preg_match("/\'hostname\'\s*=>\s*'([^']+)'/", $contents, $matches)) $map['hostname'] = $matches[1];
if (preg_match("/\'username\'\s*=>\s*'([^']*)'/", $contents, $matches)) $map['username'] = $matches[1];
if (preg_match("/\'password\'\s*=>\s*'([^']*)'/", $contents, $matches)) $map['password'] = $matches[1];
if (preg_match("/\'database\'\s*=>\s*'([^']*)'/", $contents, $matches)) $map['database'] = $matches[1];
if (preg_match("/\'port\'\s*=>\s*([0-9]+)/", $contents, $matches)) $map['port'] = (int)$matches[1];

$options = getopt('', ['include-draft']);
$includeDraft = isset($options['include-draft']);

$mysqli = @new mysqli($map['hostname'], $map['username'], $map['password'], $map['database'], $map['port']);
if ($mysqli->connect_errno) {
    fwrite(STDERR, "Failed to connect to MySQL: ({$mysqli->connect_errno}) {$mysqli->connect_error}\n");
    exit(2);
}
$mysqli->set_charset('utf8mb4');

// Count active schedules per teacher
$sql = "SELECT t.id AS teacher_id, CONCAT(IFNULL(t.first_name,''),' ',IFNULL(t.last_name,'')) AS teacher, 
           SUM(CASE WHEN s.status = 'active' THEN 1 ELSE 0 END) AS active_count";
if ($includeDraft) {
    $sql .= ", SUM(CASE WHEN d.id IS NOT NULL THEN 1 ELSE 0 END) AS draft_count";
}
$sql .= "\nFROM teachers t\nLEFT JOIN schedules s ON s.teacher_id = t.id";
if ($includeDraft) {
    $sql .= "\nLEFT JOIN draft_schedules d ON d.teacher_id = t.id";
}
$sql .= "\nGROUP BY t.id\nORDER BY active_count DESC, teacher";

$res = $mysqli->query($sql);
if (!$res) {
    fwrite(STDERR, "Query error: {$mysqli->error}\n");
    exit(3);
}

$rows = [];
while ($r = $res->fetch_assoc()) {
    $rows[] = $r;
}
$res->free();
$mysqli->close();

echo json_encode(['meta' => ['include_draft' => $includeDraft, 'generated_at' => date('c')], 'counts' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";

exit(0);
