<?php
require __DIR__ . '/app/Models/ScheduleModel.php';

var_dump(class_exists('App\\Models\\ScheduleModel', false));

$obj = new \App\Models\ScheduleModel();

echo "Instantiated with direct include\n";
