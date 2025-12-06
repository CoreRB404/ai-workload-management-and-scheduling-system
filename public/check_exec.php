<?php
echo 'exec enabled: ' . (function_exists('exec') ? 'YES' : 'NO') . PHP_EOL;
echo 'shell_exec enabled: ' . (function_exists('shell_exec') ? 'YES' : 'NO') . PHP_EOL;
echo 'proc_open enabled: ' . (function_exists('proc_open') ? 'YES' : 'NO') . PHP_EOL;
$disabled = ini_get('disable_functions');
echo 'Disabled functions: ' . ($disabled ? $disabled : 'none') . PHP_EOL;
echo PHP_EOL;

// Try exec
exec('echo test', $output, $return);
echo 'exec test output: ' . implode('', $output) . PHP_EOL;
echo 'exec return code: ' . $return . PHP_EOL;
