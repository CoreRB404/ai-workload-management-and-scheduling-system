<?php
// tools/submit_user_edit.php
// Simulate browser: GET edit page, extract CSRF, submit POST to update user
// Usage: php tools/submit_user_edit.php --id=1 --email=new@example.com --role=admin

$opts = [];
foreach ($argv as $a) {
    if (strpos($a, '--id=') === 0) $opts['id'] = (int)substr($a,5);
    if (strpos($a, '--email=') === 0) $opts['email'] = substr($a,8);
    if (strpos($a, '--role=') === 0) $opts['role'] = substr($a,7);
}

$id = $opts['id'] ?? 1;
$email = $opts['email'] ?? ('ci-http-edit+' . time() . '@example.com');
$role = $opts['role'] ?? 'admin';

// Read baseURL from config
$appConfig = __DIR__ . '/../app/Config/App.php';
if (!is_file($appConfig)) { fwrite(STDERR, "App config not found\n"); exit(1); }
$cfg = file_get_contents($appConfig);
$baseURL = 'http://localhost';
$indexPage = '';
// Fallback parse: look for $baseURL and $indexPage tokens and extract quoted value
$pos = strpos($cfg, '$baseURL');
if ($pos !== false) {
    $snippet = substr($cfg, $pos, 200);
    if (preg_match("/'([^']+)'/", $snippet, $mm)) {
        $baseURL = rtrim($mm[1], '/');
    }
}
$pos2 = strpos($cfg, '$indexPage');
if ($pos2 !== false) {
    $snippet2 = substr($cfg, $pos2, 200);
    if (preg_match("/'([^']*)'/", $snippet2, $mm2)) {
        $indexPage = trim($mm2[1]);
    }
}

// Build edit URL including indexPage when configured
$editUrl = $baseURL;
if ($indexPage !== '') {
    $editUrl .= '/' . trim($indexPage, '/');
}
$editUrl .= '/users/edit/' . $id;

echo "Edit URL: {$editUrl}\n";

function curl_get($url, &$responseHeaders=null, &$cookies=null) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'CI-Test-Agent/1.0');
    $resp = curl_exec($ch);
    $err = curl_error($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);
    if ($err) { fwrite(STDERR, "cURL error: $err\n"); return false; }
    $headerSize = $info['header_size'];
    $header = substr($resp, 0, $headerSize);
    $body = substr($resp, $headerSize);
    $responseHeaders = $header;
    // extract cookies
    $cookies = [];
    if (preg_match_all('/^Set-Cookie:\s*([^=]+)=([^;]+);/mi', $header, $cm)) {
        for ($i=0;$i<count($cm[1]);$i++) {
            $cookies[$cm[1][$i]] = $cm[2][$i];
        }
    }
    return $body;
}

function curl_post($url, $postFields, $cookieHeader='') {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'CI-Test-Agent/1.0');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
    if (!empty($cookieHeader)) curl_setopt($ch, CURLOPT_HTTPHEADER, ['Cookie: ' . $cookieHeader]);
    curl_setopt($ch, CURLOPT_HEADER, true);
    $resp = curl_exec($ch);
    $err = curl_error($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);
    if ($err) { fwrite(STDERR, "cURL error: $err\n"); return false; }
    $headerSize = $info['header_size'];
    $header = substr($resp, 0, $headerSize);
    $body = substr($resp, $headerSize);
    return ['header'=>$header,'body'=>$body,'http_code'=>$info['http_code']];
}

// GET edit page
$headers = null; $cookies = null;
$body = curl_get($editUrl, $headers, $cookies);
if ($body === false) exit(2);

// Find CSRF input field (any hidden input with name containing "csrf")
$csrfName = null; $csrfValue = null;
if (preg_match('/<input[^>]+type="hidden"[^>]+name="([^"]*csrf[^"]*)"[^>]*value="([^"]*)"/i', $body, $m)) {
    $csrfName = $m[1]; $csrfValue = $m[2];
} elseif (preg_match('/<input[^>]+name="([^"]*csrf[^"]*)"[^>]*value="([^"]*)"/i', $body, $m)) {
    $csrfName = $m[1]; $csrfValue = $m[2];
}

echo "Found cookies: "; print_r($cookies);
echo "Found CSRF: "; var_export([$csrfName, $csrfValue]); echo "\n";

$cookieHeader = '';
if (!empty($cookies)) {
    $pairs = [];
    foreach ($cookies as $k=>$v) $pairs[] = $k . '=' . $v;
    $cookieHeader = implode('; ', $pairs);
}

$post = [
    'email' => $email,
    'role' => $role,
    'password' => '',
];
if ($csrfName) $post[$csrfName] = $csrfValue;

echo "Submitting POST...\n";
$resp = curl_post($editUrl, $post, $cookieHeader);
if ($resp === false) exit(3);

echo "HTTP Code: " . $resp['http_code'] . "\n";
echo "Response headers:\n" . $resp['header'] . "\n";
// Save response body for inspection
file_put_contents(__DIR__ . '/submit_user_edit_response.html', $resp['body']);
echo "Response body saved to tools/submit_user_edit_response.html\n";

// Verify DB change using direct DB connection
$testScript = __DIR__ . '/test_update_user.php';
echo "Verifying DB via test_update_user.php...\n";
passthru("php " . escapeshellarg($testScript) . " --id=" . (int)$id . " --email=" . escapeshellarg($email), $r);
exit(0);
