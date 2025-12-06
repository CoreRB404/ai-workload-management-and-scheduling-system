<?php
// Simulate clicking the Generate AI Schedule button
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST['semester'] = 'First Semester';
$_POST['school_year'] = '2024-2025';

// Bootstrap CodeIgniter
chdir(__DIR__);
require_once __DIR__ . '/../vendor/autoload.php';

$pathsConfig = __DIR__ . '/../app/Config/Paths.php';
require realpath($pathsConfig) ?: $pathsConfig;

$paths = new Config\Paths();
$app = Config\Services::codeigniter();
$app->initialize();

// Manually call the controller
$controller = new \App\Controllers\Dashboard();
$response = $controller->generateSchedule();

echo "Response received!\n";
if (method_exists($response, 'getBody')) {
    echo $response->getBody();
}
