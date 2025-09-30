<?php
/**
 * Complete Session & Cookie Clear Script
 * This will thoroughly clear your session and cookies
 * Access via: http://localhost/cccc/clear_session.php
 */

// Start session
session_start();

// Clear all session data
$_SESSION = array();

// Delete session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Clear any CodeIgniter cookies
setcookie('ci_session', '', time() - 3600, '/');
setcookie('ci_session', '', time() - 3600, '/cccc/');

echo "<!DOCTYPE html>";
echo "<html><head><title>Session & Cookies Cleared</title>";
echo "<style>body{font-family:Arial;padding:20px;background:#f8f9fa;}</style>";
echo "<meta http-equiv='refresh' content='3;url=/cccc/'>";
echo "</head><body>";

echo "<div style='max-width:600px;margin:0 auto;background:white;padding:30px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.1);'>";
echo "<h2 style='color:#28a745;text-align:center;'>✅ Complete Session Clear!</h2>";

echo "<div style='background:#d4edda;padding:15px;border-radius:5px;margin:20px 0;'>";
echo "<h3>Cleared Successfully:</h3>";
echo "<ul>";
echo "<li>✅ Session data cleared</li>";
echo "<li>✅ Session cookie deleted</li>";
echo "<li>✅ CodeIgniter cookies cleared</li>";
echo "<li>✅ All login state removed</li>";
echo "</ul>";
echo "</div>";

echo "<div style='background:#fff3cd;padding:15px;border-radius:5px;margin:20px 0;'>";
echo "<h4>🔄 Auto-Redirect</h4>";
echo "<p><strong>You will be automatically redirected to the home page in 3 seconds...</strong></p>";
echo "<p>This should now take you to the login page instead of the admin dashboard.</p>";
echo "</div>";

echo "<div style='text-align:center;margin:20px 0;'>";
echo "<p>Or click here manually:</p>";
echo "<a href='/cccc/' style='display:inline-block;background:#007bff;color:white;padding:15px 30px;text-decoration:none;border-radius:5px;font-size:16px;'>Go to Home Page (Should Show Login)</a>";
echo "</div>";

echo "<div style='background:#f8d7da;padding:15px;border-radius:5px;margin:20px 0;'>";
echo "<h4>🔧 If Still Redirecting:</h4>";
echo "<p>1. Close your browser completely</p>";
echo "<p>2. Clear browser cache (Ctrl+Shift+Delete)</p>";
echo "<p>3. Open browser and try <code>http://localhost/cccc</code> again</p>";
echo "</div>";

echo "</div>";
echo "</body></html>";
?>