<?php
// BDRIS bridge on prank-call.kesug.com — single session, OCR API + tesseract captcha solve.
error_reporting(E_ALL & ~E_DEPRECATED);
header('Content-Type: application/json; charset=utf-8');

$brn = preg_replace('/\D/', '', (string)($_GET['brn'] ?? $_POST['brn'] ?? $argv[1] ?? ''));
$dob = trim((string)($_GET['dob'] ?? $_POST['dob'] ?? $argv[2] ?? ''));
if (!preg_match('/^\d{17}$/', $brn) || $dob === '') {
    echo json_encode(['status' => false, 'message' => 'brn (17 digits) and dob required']);
    exit;
}
if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $dob, $m)) {
    $dob_iso = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
    $dob_raw = sprintf('%02d/%02d/%04d', $m[2], $m[1], $m[3]);
} else {
    $dob_iso = $dob;
    $dob_raw = $dob;
}

$base = 'https://prank-call.kesug.com';
$ua = 'Mozilla/5.0';
$cookie = '__test=a4ab21be42c5ca6d5fd36f5acf1e2be0';
$jar = sys_get_temp_dir() . '/bdrissess_' . getmypid() . '.txt';
$tess = '/data/user/0/ai.antigem/files/usr/bin/tesseract';
$ocr_key = getenv('OCR_API_KEY') ?: 'K87822842088957';

function postReq($url, $fields, $cookie, $jar, $ua) {
    $cmd = 'curl -s -m 60 --http1.1 -A ' . escapeshellarg($ua)
        . ' -H ' . escapeshellarg('Cookie: ' . $cookie)
        . ' -c ' . escapeshellarg($jar) . ' -b ' . escapeshellarg($jar)
        . ' -X POST ' . escapeshellarg($url);
    foreach ($fields as $k => $v) {
        $cmd .= ' --data-urlencode ' . escapeshellarg($k . '=' . $v);
    }
    return (string)shell_exec($cmd . ' 2>/dev/null');
}

function ocrCandidates($png_file, $tess, $ocr_key) {
    $out = [];
    $b64 = base64_encode(file_get_contents($png_file));
    if ($ocr_key !== '') {
        $cmd = 'curl -s -m 30 -X POST https://api.ocr.space/parse/image'
            . ' --data-urlencode ' . escapeshellarg('apikey=' . $ocr_key)
            . ' --data-urlencode "language=eng"'
            . ' --data-urlencode ' . escapeshellarg('base64Image=data:image/png;base64,' . $b64)
            . ' --data-urlencode "OCREngine=2" --data-urlencode "scale=true" 2>/dev/null';
        $j = json_decode((string)shell_exec($cmd), true);
        $txt = preg_replace('/[^a-zA-Z0-9]/', '', trim($j['ParsedResults'][0]['ParsedText'] ?? ''));
        if (strlen($txt) >= 3) { $out[] = $txt; }
    }
    foreach ([7, 8, 13, 6] as $psm) {
        $txt = preg_replace('/[^a-zA-Z0-9]/', '', trim((string)shell_exec(
            escapeshellarg($tess) . ' ' . escapeshellarg($png_file) .
            ' - --psm ' . $psm . ' -c tessedit_char_whitelist=abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789 2>/dev/null'
        )));
        if (strlen($txt) >= 3 && !in_array($txt, $out, true)) { $out[] = $txt; }
    }
    return $out;
}

$attempts = [];
for ($round = 1; $round <= 8; $round++) {
    @unlink($jar);
    $res = postReq($base . '/birth.php?step=search', ['brn' => $brn, 'dob' => $dob_raw], $cookie, $jar, $ua);
    if (!preg_match('/name="capId" value="([^"]+)"/', $res, $cap)) {
        $attempts[] = ['round' => $round, 'note' => 'no captcha (blocked)'];
        continue;
    }
    if (!preg_match('/src="data:image\/png;base64,([^"]+)"/', $res, $img)) {
        $attempts[] = ['round' => $round, 'note' => 'no captcha image'];
        continue;
    }
    $png = sys_get_temp_dir() . '/bdriscap_' . getmypid() . '.png';
    file_put_contents($png, base64_decode($img[1]));
    $cands = ocrCandidates($png, $tess, $ocr_key);
    @unlink($png);

    foreach ($cands as $ans) {
        $res = postReq($base . '/birth.php?step=captcha', [
            'capId' => $cap[1], 'brn' => $brn, 'dob' => $dob_iso, 'captchaAns' => $ans,
        ], $cookie, $jar, $ua);
        $wrong = strpos($res, 'ক্যাপচা সঠিক হয়নি') !== false;
        $expired = strpos($res, 'মেয়াদোত্তীর্ণ') !== false;
        $attempts[] = ['round' => $round, 'answer' => $ans, 'wrong' => $wrong, 'expired' => $expired];
        if (!$wrong && !$expired) {
            $text = html_entity_decode(trim(preg_replace('/\s+/', ' ', strip_tags(preg_replace('#<script.*?</script>|<style.*?</style>#s', ' ', $res)))), ENT_QUOTES, 'UTF-8');
            @unlink($jar);
            echo json_encode(['status' => true, 'brn' => $brn, 'dob' => $dob_iso, 'answer' => $ans, 'text' => substr($text, 0, 5000)], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($expired) { break; }
    }
}
@unlink($jar);
echo json_encode(['status' => false, 'brn' => $brn, 'dob' => $dob_iso, 'attempts' => $attempts], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
