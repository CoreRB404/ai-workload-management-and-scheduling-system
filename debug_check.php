<?php
require __DIR__ . '/vendor/autoload.php';
echo "autoload loaded\n";
$path = __DIR__ . '/app/Models/ScheduleModel.php';
if (!is_file($path)) { echo "file missing\n"; exit(1); }
$code = file_get_contents($path);
echo "file_exists: " . (is_file($path) ? 'true' : 'false') . "\n";
echo "filesize: " . filesize($path) . "\n";
echo substr($code, 0, 200);
echo "\nHEX: " . bin2hex(substr($code,0,200)) . "\n";
$tokens = token_get_all($code);
foreach ($tokens as $tok) {
    if (is_array($tok) && ($tok[0] == T_NAMESPACE || $tok[0] == T_CLASS)) {
        echo "TOK: " . trim($tok[1]) . "\n";
    }
}
require $path;
echo 'class_exists: ' . (class_exists('App\\Models\\ScheduleModel') ? 'true' : 'false') . "\n";
$decl = get_declared_classes();
foreach ($decl as $d) {
    if (strpos($d, 'ScheduleModel') !== false) echo "DECL: $d\n";
}
