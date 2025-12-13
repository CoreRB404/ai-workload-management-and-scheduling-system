<?php
$path = __DIR__ . '/app/Models/ScheduleModel.php';
$contents = file_get_contents($path);
$contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents);
file_put_contents($path, $contents);
echo "Stripped BOM from: $path\n";
