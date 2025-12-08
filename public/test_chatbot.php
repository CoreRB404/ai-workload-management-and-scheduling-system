<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$pythonPath = 'C:\\Users\\Dell\\AppData\\Local\\Microsoft\\WindowsApps\\python.exe';
$chatbotScript = dirname(__DIR__) . '\\chatbot_service.py';
$query = 'hello';

echo "Python: $pythonPath\n";
echo "Script: $chatbotScript\n";
echo "Query: $query\n\n";

$escapedQuery = escapeshellarg($query);
$command = sprintf('"%s" "%s" chat %s 2>&1', $pythonPath, $chatbotScript, $escapedQuery);

echo "Command: $command\n\n";
echo "Executing...\n";

exec($command, $output, $returnCode);

echo "\nReturn Code: $returnCode\n";
echo "Output Lines: " . count($output) . "\n\n";

foreach ($output as $i => $line) {
    echo "Line $i: $line\n";
}

echo "\n\n--- Parsing JSON ---\n";
foreach (array_reverse($output) as $line) {
    $result = json_decode($line, true);
    if ($result && isset($result['response'])) {
        echo "SUCCESS!\n";
        echo json_encode($result, JSON_PRETTY_PRINT);
        break;
    }
}
