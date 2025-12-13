<?php
$path = __DIR__ . '/app/Models/ScheduleModel.php';
$contents = file_get_contents($path);
$len = strlen($contents);
echo "File: $path\n";
echo "Length: $len\n";
echo "First 12 bytes hex: " . bin2hex(substr($contents, 0, 12)) . "\n";
echo "Printable first 80 chars: \n" . substr($contents, 0, 80) . "\n";
// Show lines 1..30 with line numbers
$lines = explode("\n", $contents);
for ($i=0;$i<min(30,count($lines));$i++) {
    $ln = $i+1;
    echo sprintf("%3d | %s\n", $ln, $lines[$i]);
}
// Token inspection
$tokens = token_get_all($contents);
$ns = '';
$classes = [];
$gotNamespace = false;
for ($i=0;$i<count($tokens);$i++) {
    $tok = $tokens[$i];
    if (is_array($tok)) {
        if ($tok[0] === T_NAMESPACE) {
            // read namespace name
            $name = '';
            $j = $i+1;
            while (isset($tokens[$j]) && (is_array($tokens[$j]) || $tokens[$j] !== ';')) {
                $part = $tokens[$j];
                if (is_array($part)) {
                    $name .= $part[1];
                } else {
                    $name .= $part;
                }
                $j++;
                if (is_string($tokens[$j]) && $tokens[$j] === ';') break;
            }
            $ns = trim($name, " \t\n;\\");
            $gotNamespace = true;
        }
        if ($tok[0] === T_CLASS) {
            // find next T_STRING token for class name
            $j = $i+1;
            while (isset($tokens[$j]) && (!is_array($tokens[$j]) || $tokens[$j][0] !== T_STRING)) {
                $j++;
            }
            if (isset($tokens[$j]) && is_array($tokens[$j])) {
                $classes[] = $tokens[$j][1];
            }
        }
    }
}
echo "Detected namespace: '" . $ns . "'\n";
echo "Detected classes: [" . implode(', ', $classes) . "]\n";
// Search for non-ascii characters in file
$nonascii = [];
for ($i = 0; $i < strlen($contents); $i++) {
    $c = $contents[$i];
    if (ord($c) < 32 && ord($c) !== 9 && ord($c) !== 10 && ord($c) !== 13) {
        $nonascii[] = ['pos' => $i, 'ord' => ord($c)];
        if (count($nonascii) > 20) break;
    }
}
if (!empty($nonascii)) {
    echo "Non-printable control chars found: \n";
    foreach ($nonascii as $n) echo "pos={$n['pos']} ord={$n['ord']}\n";
} else {
    echo "No suspicious non-printable ASCII control chars found.\n";
}

// Check for utf-8 BOM
$bom = substr($contents, 0, 3);
if ($bom === "\xEF\xBB\xBF") {
    echo "File has UTF-8 BOM!!\n";
} else {
    echo "No UTF-8 BOM. First 3 bytes: " . bin2hex($bom) . "\n";
}

// Show last 2 lines of file
$lastLines = array_slice($lines, -6);
echo "---- Last lines ----\n";
foreach ($lastLines as $ln) echo $ln . "\n";

// Show if class exists when required
require_once $path;
if (class_exists('App\\Models\\ScheduleModel', false)) {
    echo "class_exists('App\\Models\\ScheduleModel') after require: YES\n";
} else {
    echo "class_exists('App\\Models\\ScheduleModel') after require: NO\n";
    $declared = get_declared_classes();
    $found = false;
    foreach ($declared as $d) {
        if (stripos($d, 'ScheduleModel') !== false) {
            echo "Declared class that matches: {$d}\n";
            $found = true;
        }
    }
    if (!$found) echo "No declared class with term ScheduleModel found.\n";
}
