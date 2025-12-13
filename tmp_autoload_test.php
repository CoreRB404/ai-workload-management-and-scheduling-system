<?php
require __DIR__ . '/vendor/autoload.php';

echo "Vendor autoload included\n";

if (class_exists('App\\Models\\ScheduleModel')) {
    echo "Class App\\Models\\ScheduleModel exists (class_exists)\n";
} else {
    echo "Class App\\Models\\ScheduleModel DOES NOT EXIST (class_exists)\n";
}

try {
    $obj = new \App\Models\ScheduleModel();
    echo "Instantiated ScheduleModel OK\n";
} catch (Throwable $e) {
    echo "Exception when instantiating: " . $e->getMessage() . "\n";
}
