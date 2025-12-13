<?php
$path = __DIR__ . '/app/Models/ScheduleModel.php';
if (file_exists($path)) {
    echo "exists: $path\n";
    $contents = file_get_contents($path);
    echo "first 400 chars:\n" . substr($contents, 0, 800) . "\n";
} else {
    echo "missing: $path\n";
}
