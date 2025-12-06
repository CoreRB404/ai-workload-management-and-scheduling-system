<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Debug Info</h1>";
echo "<p>PHP Version: " . PHP_VERSION . "</p>";
echo "<p>Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "</p>";
echo "<p>Script Filename: " . $_SERVER['SCRIPT_FILENAME'] . "</p>";
echo "<p>Current Dir: " . getcwd() . "</p>";

echo "<h2>Testing CodeIgniter Path</h2>";
$pathsFile = __DIR__ . '/../app/Config/Paths.php';
echo "<p>Paths file: $pathsFile</p>";
echo "<p>Paths file exists: " . (file_exists($pathsFile) ? 'YES' : 'NO') . "</p>";

if (file_exists($pathsFile)) {
    require $pathsFile;
    $paths = new Config\Paths();
    echo "<p>System Directory: " . $paths->systemDirectory . "</p>";
    echo "<p>System exists: " . (is_dir($paths->systemDirectory) ? 'YES' : 'NO') . "</p>";
}

echo "<h2>ENV Check</h2>";
$envFile = __DIR__ . '/../.env';
echo "<p>.env file exists: " . (file_exists($envFile) ? 'YES' : 'NO') . "</p>";
if (file_exists($envFile)) {
    $content = file_get_contents($envFile);
    if (preg_match('/app\.baseURL\s*=\s*[\'"](.+?)[\'"]/', $content, $matches)) {
        echo "<p>BaseURL in .env: " . htmlspecialchars($matches[1]) . "</p>";
    }
}
