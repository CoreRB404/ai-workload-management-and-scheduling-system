<?php
// Test what POST data is received
header('Content-Type: text/plain');

echo "=== POST DATA DEBUG ===\n\n";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "POST Request received!\n\n";
    
    echo "--- All POST Data ---\n";
    print_r($_POST);
    
    echo "\n--- Password Field ---\n";
    echo "password field exists: " . (isset($_POST['password']) ? "YES" : "NO") . "\n";
    echo "password field value: '" . ($_POST['password'] ?? 'NOT SET') . "'\n";
    echo "password is empty: " . (empty($_POST['password']) ? "YES" : "NO") . "\n";
    echo "password length: " . strlen($_POST['password'] ?? '') . "\n";
    
    if (!empty($_POST['password'])) {
        $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
        echo "\nGenerated hash: " . substr($hash, 0, 40) . "...\n";
        echo "Verification test: " . (password_verify($_POST['password'], $hash) ? "PASS" : "FAIL") . "\n";
    }
} else {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Test Password Form</title>
    </head>
    <body>
        <h1>Test Password Update Form</h1>
        <form method="post" action="">
            <label>Name: <input type="text" name="name" value="Test Teacher" required></label><br><br>
            <label>Email: <input type="email" name="email" value="test@test.com" required></label><br><br>
            <label>Specialization: <input type="text" name="specialization" value="Computer Science"></label><br><br>
            <label>Max Hours: <input type="number" name="max_hours_per_week" value="20"></label><br><br>
            <label>New Password: <input type="password" name="password"></label><br>
            <small>Enter a password to test if it's being sent</small><br><br>
            <button type="submit">Submit</button>
        </form>
    </body>
    </html>
    <?php
}
?>
