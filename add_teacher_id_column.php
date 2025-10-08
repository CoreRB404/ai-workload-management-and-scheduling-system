<?php
// Add teacher_id column to classes table
$pdo = new PDO('mysql:host=localhost;dbname=workload_management', 'root', '');

echo "Adding teacher_id column to classes table...\n";

try {
    // Add the teacher_id column
    $pdo->exec("ALTER TABLE classes ADD COLUMN teacher_id INT(11) NULL AFTER preferred_time");
    
    // Add foreign key constraint
    $pdo->exec("ALTER TABLE classes ADD CONSTRAINT fk_classes_teacher 
                FOREIGN KEY (teacher_id) REFERENCES teachers(teacher_id) 
                ON DELETE SET NULL ON UPDATE CASCADE");
    
    echo "Successfully added teacher_id column and foreign key constraint!\n";
    
    // Show updated structure
    $stmt = $pdo->query('DESCRIBE classes');
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "\nUpdated classes table structure:\n";
    foreach($columns as $col) {
        echo $col['Field'] . ' - ' . $col['Type'] . ' - ' . $col['Null'] . ' - ' . $col['Key'] . "\n";
    }
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>