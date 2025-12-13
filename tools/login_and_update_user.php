<?php
// tools/login_and_update_user.php
// Logs in via form and uses the returned session cookie to POST an update
// Usage: php tools/login_and_update_user.php --email=admin_for_test@example.com --password=ChangeMe123! --id=1 --new=browserfix@example.com

$opts = [];
foreach ($argv as $a) {
    if (strpos($a, '--email=') === 0) $opts['email'] = substr($a, 8);
    if (strpos($a, '--password=') === 0) $opts['password'] = substr($a, 11);
    if (strpos($a, '--id=') === 0) $opts['id'] = (int)substr($a,5);
    if (strpos($a, '--new=') === 0) $opts['new'] = substr($a,6);
}

$email = $opts['email'] ?? 'admin_for_test@example.com';
$pwd = $opts['password'] ?? 'ChangeMe123!';
$id = $opts['id'] ?? 1;
$new = $opts['new'] ?? 'browserfix+' . time() . '@example.com';

$base = 'http://localhost/cccc%20-%20Copy/public/index.php';
$loginUrl = $base . '/auth/login';
$editUrl = $base . '/users/edit/' . $id;
$updateUrl = $base . '/users/edit/' . $id;

echo "Login URL: $loginUrl\n";
echo "Edit URL: $editUrl\n";
echo "Update URL: $updateUrl\n";

// Step 1: GET login page to get CSRF cookie
$ch = curl_init($loginUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'CI-Test-Agent/1.0');
$resp = curl_exec($ch);
$err = curl_error($ch);
$info = curl_getinfo($ch);
curl_close($ch);
if ($err) { fwrite(STDERR, "cURL error: $err\n"); exit(2); }
$headerSize = $info['header_size'];
$header = substr($resp, 0, $headerSize);
$body = substr($resp, $headerSize);

$cookies = [];
if (preg_match_all('/^Set-Cookie:\s*([^=]+)=([^;]+);/mi', $header, $cm)) {
    for ($i=0;$i<count($cm[1]);$i++) $cookies[$cm[1][$i]] = $cm[2][$i];
}

// Extract CSRF input from login form
$csrfName = null; $csrfValue = null;
if (preg_match('/<input[^>]+name="([^"]*csrf[^"]*)"[^>]*value="([^"]*)"/i', $body, $m)) {
    $csrfName = $m[1]; $csrfValue = $m[2];
}

echo "Got cookies: "; print_r($cookies);
echo "Login CSRF: "; var_export([$csrfName, $csrfValue]); echo "\n";

$cookieHeader = '';
if (!empty($cookies)) { $pairs = []; foreach ($cookies as $k=>$v) $pairs[] = $k . '=' . $v; $cookieHeader = implode('; ', $pairs); }

// Step 2: POST credentials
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
$err = curl_error($ch);
$info = curl_getinfo($ch);
curl_close($ch);
if ($err) { fwrite(STDERR, "cURL error: $err\n"); exit(3); }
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

echo "After login, cookies: "; print_r($cookies2);

// Step 3: GET edit page to obtain CSRF for update
$ch = curl_init($editUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'CI-Test-Agent/1.0');
if (!empty($cookieHeader2)) curl_setopt($ch, CURLOPT_HTTPHEADER, ['Cookie: ' . $cookieHeader2]);
$resp = curl_exec($ch);
$err = curl_error($ch);
$info = curl_getinfo($ch);
curl_close($ch);
if ($err) { fwrite(STDERR, "cURL error: $err\n"); exit(4); }
$headerSize = $info['header_size'];
$header = substr($resp, 0, $headerSize);
$body = substr($resp, $headerSize);

$csrfName2 = null; $csrfValue2 = null;
if (preg_match('/<input[^>]+name="([^"]*csrf[^"]*)"[^>]*value="([^"]*)"/i', $body, $m)) {
    $csrfName2 = $m[1]; $csrfValue2 = $m[2];
}
echo "Edit CSRF: "; var_export([$csrfName2, $csrfValue2]); echo "\n";

// Step 4: POST update with authenticated session
$post = [ 'email' => $new, 'role' => 'admin', 'password' => '' ];
if ($csrfName2) $post[$csrfName2] = $csrfValue2;

$ch = curl_init($updateUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'CI-Test-Agent/1.0');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
if (!empty($cookieHeader2)) curl_setopt($ch, CURLOPT_HTTPHEADER, ['Cookie: ' . $cookieHeader2]);
curl_setopt($ch, CURLOPT_HEADER, true);
$resp = curl_exec($ch);
$err = curl_error($ch);
$info = curl_getinfo($ch);
curl_close($ch);
if ($err) { fwrite(STDERR, "cURL error: $err\n"); exit(5); }
$headerSize = $info['header_size'];
$header = substr($resp, 0, $headerSize);
$body = substr($resp, $headerSize);
file_put_contents(__DIR__ . '/login_and_update_response.html', $body);
echo "Update HTTP Code: " . $info['http_code'] . "\n";
echo "Response saved to tools/login_and_update_response.html\n";

// Check DB to confirm
passthru("php " . __DIR__ . "/find_user_by_email.php --email=" . escapeshellarg($new), $r);

exit(0);
