<?php
// tools/login_and_update_subject.php
// Logs in via form and uses the returned session cookie to POST an update to subjects edit
// Usage: php tools/login_and_update_subject.php --email=admin_for_test@example.com --password=ChangeMe123! --id=1 --name="New Subject Name"

$opts = [];
foreach ($argv as $a) {
    if (strpos($a, '--email=') === 0) $opts['email'] = substr($a, 8);
    if (strpos($a, '--password=') === 0) $opts['password'] = substr($a, 11);
    if (strpos($a, '--id=') === 0) $opts['id'] = (int)substr($a,5);
    if (strpos($a, '--name=') === 0) $opts['name'] = substr($a,7);
}

$email = $opts['email'] ?? 'admin_for_test@example.com';
$pwd = $opts['password'] ?? 'ChangeMe123!';
$id = $opts['id'] ?? 1;
$name = $opts['name'] ?? 'Updated Subject ' . time();

$base = 'http://localhost/cccc%20-%20Copy/public/index.php';
$loginUrl = $base . '/auth/login';
$editUrl = $base . '/subjects/edit/' . $id;

echo "Login URL: $loginUrl\n";
echo "Edit URL: $editUrl\n";

// GET login page
$ch = curl_init($loginUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'CI-Test-Agent/1.0');
$resp = curl_exec($ch);
$info = curl_getinfo($ch);
curl_close($ch);
$headerSize = $info['header_size'];
$header = substr($resp, 0, $headerSize);
$body = substr($resp, $headerSize);

$cookies = [];
if (preg_match_all('/^Set-Cookie:\s*([^=]+)=([^;]+);/mi', $header, $cm)) {
    for ($i=0;$i<count($cm[1]);$i++) $cookies[$cm[1][$i]] = $cm[2][$i];
}

$csrfName = null; $csrfValue = null;
if (preg_match('/<input[^>]+name="([^"]*csrf[^"]*)"[^>]*value="([^"]*)"/i', $body, $m)) {
    $csrfName = $m[1]; $csrfValue = $m[2];
}

$cookieHeader = '';
if (!empty($cookies)) { $pairs = []; foreach ($cookies as $k=>$v) $pairs[] = $k . '=' . $v; $cookieHeader = implode('; ', $pairs); }

// POST login
$post = [ 'email' => $email, 'password' => $pwd ];
if ($csrfName) $post[$csrfName] = $csrfValue;

$ch = curl_init($loginUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'CI-Test-Agent/1.0');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
if (!empty($cookieHeader)) curl_setopt($ch, CURLOPT_HTTPHEADER, ['Cookie: ' . $cookieHeader]);
curl_setopt($ch, CURLOPT_HEADER, true);
$resp = curl_exec($ch);
$info = curl_getinfo($ch);
curl_close($ch);
$headerSize = $info['header_size'];
$header = substr($resp, 0, $headerSize);
$body = substr($resp, $headerSize);

$cookies2 = [];
if (preg_match_all('/^Set-Cookie:\s*([^=]+)=([^;]+);/mi', $header, $cm)) {
    for ($i=0;$i<count($cm[1]);$i++) $cookies2[$cm[1][$i]] = $cm[2][$i];
}

$cookieHeader2 = $cookieHeader;
if (!empty($cookies2)) {
    $pairs = [];
    foreach (array_merge($cookies, $cookies2) as $k=>$v) $pairs[] = $k . '=' . $v;
    $cookieHeader2 = implode('; ', $pairs);
}

// GET edit page to get CSRF for update
$ch = curl_init($editUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'CI-Test-Agent/1.0');
if (!empty($cookieHeader2)) curl_setopt($ch, CURLOPT_HTTPHEADER, ['Cookie: ' . $cookieHeader2]);
$resp = curl_exec($ch);
$info = curl_getinfo($ch);
curl_close($ch);
$headerSize = $info['header_size'];
$header = substr($resp, 0, $headerSize);
$body = substr($resp, $headerSize);

$csrfName2 = null; $csrfValue2 = null;
if (preg_match('/<input[^>]+name="([^"]*csrf[^"]*)"[^>]*value="([^"]*)"/i', $body, $m)) {
    $csrfName2 = $m[1]; $csrfValue2 = $m[2];
}

// Build post for subject edit (simple fields)
$post = [ 'subject_code' => 'TST' . mt_rand(100,999), 'subject_name' => $name, 'units' => 3, 'hours_per_week' => 3, 'level' => '1' ];
if ($csrfName2) $post[$csrfName2] = $csrfValue2;

$ch = curl_init($editUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'CI-Test-Agent/1.0');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
if (!empty($cookieHeader2)) curl_setopt($ch, CURLOPT_HTTPHEADER, ['Cookie: ' . $cookieHeader2]);
curl_setopt($ch, CURLOPT_HEADER, true);
$resp = curl_exec($ch);
$info = curl_getinfo($ch);
curl_close($ch);

echo "Update response HTTP: " . $info['http_code'] . "\n";
file_put_contents(__DIR__ . '/login_and_update_subject_response.html', $resp ?: '');

// Check DB using a tiny query
$dbcfg = include __DIR__ . '/../app/Config/Database.php';
$group = $dbcfg['default'] ?? null;
// This is a quick sanity check via mysqli using config from file if available
// Fallback: user can check via UI.
echo "Done. Check subject list in the app to verify update. Response saved to tools/login_and_update_subject_response.html\n";

exit(0);
