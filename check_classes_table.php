<?php
$pdo = new PDO('mysql:host=localhost;dbname=workload_management', 'root', '');
$stmt = $pdo->query('DESCRIBE classes');
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Current classes table structure:\n";
foreach($columns as $col) {
    echo $col['Field'] . ' - ' . $col['Type'] . ' - ' . $col['Null'] . ' - ' . $col['Key'] . "\n";
}
?>