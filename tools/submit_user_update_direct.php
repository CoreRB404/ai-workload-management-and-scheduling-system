<?php
// tools/submit_user_update_direct.php
// Like submit_user_edit.php but POSTs directly to /users/update/{id}
// Usage: php tools/submit_user_update_direct.php --id=1 --email=new@example.com --role=admin

$opts = [];
foreach ($argv as $a) {
    if (strpos($a, '--id=') === 0) $opts['id'] = (int)substr($a,5);
    if (strpos($a, '--email=') === 0) $opts['email'] = substr($a,8);
    if (strpos($a, '--role=') === 0) $opts['role'] = substr($a,7);
}

$id = $opts['id'] ?? 1;
$email = $opts['email'] ?? ('ci-http-edit+' . time() . '@example.com');
$role = $opts['role'] ?? 'admin';

$editUrl = 'http://localhost/cccc/index.php/users/edit/' . $id;
$updateUrl = 'http://localhost/cccc/index.php/users/update/' . $id;

echo "Edit URL: {$editUrl}\n";
echo "Update URL: {$updateUrl}\n";

// GET edit page
$ch = curl_init($editUrl);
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

$csrfName = null; $csrfValue = null;
if (preg_match('/<input[^>]+name="([^"]*csrf[^"]*)"[^>]*value="([^"]*)"/i', $body, $m)) {
    $csrfName = $m[1]; $csrfValue = $m[2];
}

echo "Found cookies: "; print_r($cookies);
echo "Found CSRF: "; var_export([$csrfName, $csrfValue]); echo "\n";

$cookieHeader = '';
if (!empty($cookies)) { $pairs = []; foreach ($cookies as $k=>$v) $pairs[] = $k . '=' . $v; $cookieHeader = implode('; ', $pairs); }

$post = [ 'email' => $email, 'role' => $role, 'password' => '' ];
if ($csrfName) $post[$csrfName] = $csrfValue;

// POST to update URL directly
$ch = curl_init($updateUrl);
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
file_put_contents(__DIR__ . '/submit_user_update_direct_response.html', $body);
echo "HTTP Code: " . $info['http_code'] . "\n";
echo "Response saved to tools/submit_user_update_direct_response.html\n";

// Verify DB change
passthru("php " . __DIR__ . "/test_update_user.php --id=" . (int)$id . " --email=" . escapeshellarg($email), $r);

exit(0);

