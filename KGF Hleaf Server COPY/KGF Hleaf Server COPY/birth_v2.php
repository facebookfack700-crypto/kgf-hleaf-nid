<?php
// BDRIS e-Verification (Altcha PoW) — standalone tester for a 17-digit BRN + DOB
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

$base = 'https://everify.bdris.gov.bd';
$ubrn = preg_replace('/\D/', '', (string)($_GET['ubrn'] ?? ''));
$dob  = trim((string)($_GET['dob'] ?? ''));
$name = trim((string)($_GET['name'] ?? ''));

if (!preg_match('/^\d{17}$/', $ubrn) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
    echo json_encode(['status' => false, 'message' => 'ubrn (17 digits) and dob (YYYY-MM-DD) required']);
    exit;
}

function getJson($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_USERAGENT => 'Mozilla/5.0']);
    $r = curl_exec($ch);
    curl_close($ch);
    return json_decode((string)$r, true);
}

// 1) Altcha challenge
$challenge = getJson($base . '/altcha/v1/challenge');
if (empty($challenge['challenge']) || empty($challenge['salt'])) {
    echo json_encode(['status' => false, 'message' => 'Altcha challenge failed', 'raw' => $challenge]);
    exit;
}

// 2) Solve SHA-256 PoW (Altcha default)
$salt = $challenge['salt'];
$target = $challenge['challenge'];
$max = min((int)($challenge['maxnumber'] ?? 1000000), 2000000);
$start = microtime(true);
$found = -1;
for ($n = 0; $n <= $max; $n++) {
    if (hash('sha256', $salt . $n) === $target) { $found = $n; break; }
}
if ($found < 0) {
    echo json_encode(['status' => false, 'message' => 'PoW not solved', 'salt' => $salt, 'challenge' => $target]);
    exit;
}

$altcha = base64_encode(json_encode([
    'algorithm' => 'SHA-256',
    'challenge' => $target,
    'number' => $found,
    'salt' => $salt,
    'signature' => $challenge['signature'] ?? ''
], JSON_UNESCAPED_SLASHES));

// 3) Call verification API
$body = [
    'recordType' => 'BIRTH',
    'accountNo' => $ubrn,
    'date' => $dob,
    'accountType' => 'BANGLADESH',
    'altcha' => $altcha,
];

$ch = curl_init($base . '/birth-death-verification-service/api/verification');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_SLASHES),
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/pdf, application/json'],
    CURLOPT_TIMEOUT => 60,
    CURLOPT_USERAGENT => 'Mozilla/5.0',
]);
$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$ctype = curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: '';
$err = curl_error($ch);
curl_close($ch);

if ($resp === false) {
    echo json_encode(['status' => false, 'message' => 'Network error: ' . $err]);
    exit;
}
if (strpos($ctype, 'pdf') !== false || substr($resp, 0, 4) === '%PDF') {
    echo json_encode(['status' => true, 'type' => 'pdf', 'bytes' => strlen($resp), 'pow_number' => $found, 'pow_seconds' => round(microtime(true) - $start, 2)]);
    exit;
}
$decoded = json_decode($resp, true);
echo json_encode([
    'status' => $code >= 200 && $code < 300,
    'http' => $code,
    'pow_number' => $found,
    'pow_seconds' => round(microtime(true) - $start, 2),
    'response' => is_array($decoded) ? $decoded : substr($resp, 0, 1000),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
