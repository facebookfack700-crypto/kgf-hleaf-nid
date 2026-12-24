<?php
// ___ DAVLOPER : KALYAN KING 🌺
// ___ TELIGERM : KGF CYBER TEAM 💯
error_reporting(E_ALL);
ini_set('display_errors', 0); 
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

try {
    // ==================== কনফিগারেশন ====================
    define('BASE_URL', 'https://lsg-land-owner-stage.land.gov.bd');
    define('API_URL', BASE_URL . '/check/user/nid/verification');
    define('SECRET_KEY', getenv('LSG_SECRET_KEY') ?: '');
    define('ACCOUNTS_FILE', 'accounts.json');
    define('USER_AGENT', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');

    // Helper ফাইল include করুন
    if (!file_exists('Helper.php')) {
        throw new Exception('Helper.php file not found');
    }
    require_once 'Helper.php';

    // ==================== NID Lookup Class ====================
    class NIDLookup {
        private $cookie_jar;
        private $base_url = 'https://services.nidw.gov.bd/nid-pub';
        private $user_agent = 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Mobile Safari/537.36';
        private $csrf_token = '';
        private $ocr_api_key = '';
        
        private $districtToDivision = [
            'ঢাকা' => 'ঢাকা', 'গাজীপুর' => 'ঢাকা', 'নারায়ণগঞ্জ' => 'ঢাকা', 'মানিকগঞ্জ' => 'ঢাকা',
            'মুন্সীগঞ্জ' => 'ঢাকা', 'নরসিংদী' => 'ঢাকা', 'টাঙ্গাইল' => 'ঢাকা', 'ফরিদপুর' => 'ঢাকা',
            'গোপালগঞ্জ' => 'ঢাকা', 'মাদারীপুর' => 'ঢাকা', 'শরীয়তপুর' => 'ঢাকা', 'রাজবাড়ী' => 'ঢাকা',
            'চট্টগ্রাম' => 'চট্টগ্রাম', 'কুমিল্লা' => 'চট্টগ্রাম', 'ফেনী' => 'চট্টগ্রাম',
            'ব্রাহ্মণবাড়িয়া' => 'চট্টগ্রাম', 'রাঙ্গামাটি' => 'চট্টগ্রাম', 'নোয়াখালী' => 'চট্টগ্রাম',
            'চাঁদপুর' => 'চট্টগ্রাম', 'লক্ষ্মীপুর' => 'চট্টগ্রাম', 'কক্সবাজার' => 'চট্টগ্রাম',
            'খাগড়াছড়ি' => 'চট্টগ্রাম', 'বান্দরবান' => 'চট্টগ্রাম',
            'রাজশাহী' => 'রাজশাহী', 'নাটোর' => 'রাজশাহী', 'নওগাঁ' => 'রাজশাহী',
            'চাঁপাইনবাবগঞ্জ' => 'রাজশাহী', 'পাবনা' => 'রাজশাহী', 'সিরাজগঞ্জ' => 'রাজশাহী',
            'বগুড়া' => 'রাজশাহী', 'জয়পুরহাট' => 'রাজশাহী',
            'খুলনা' => 'খুলনা', 'বাগেরহাট' => 'খুলনা', 'সাতক্ষীরা' => 'খুলনা', 'যশোর' => 'খুলনা',
            'চুয়াডাঙ্গা' => 'খুলনা', 'কুষ্টিয়া' => 'খুলনা', 'মেহেরপুর' => 'খুলনা',
            'মাগুরা' => 'খুলনা', 'ঝিনাইদহ' => 'খুলনা', 'নড়াইল' => 'খুলনা',
            'বরিশাল' => 'বরিশাল', 'পটুয়াখালী' => 'বরিশাল', 'ভোলা' => 'বরিশাল',
            'পিরোজপুর' => 'বরিশাল', 'বরগুনা' => 'বরিশাল', 'ঝালকাঠি' => 'বরিশাল',
            'সিলেট' => 'সিলেট', 'মৌলভীবাজার' => 'সিলেট', 'হবিগঞ্জ' => 'সিলেট', 'সুনামগঞ্জ' => 'সিলেট',
            'রংপুর' => 'রংপুর', 'দিনাজপুর' => 'রংপুর', 'গাইবান্ধা' => 'রংপুর', 'কুড়িগ্রাম' => 'রংপুর',
            'নীলফামারী' => 'রংপুর', 'লালমনিরহাট' => 'রংপুর', 'ঠাকুরগাঁও' => 'রংপুর', 'পঞ্চগড়' => 'রংপুর',
            'ময়মনসিংহ' => 'ময়মনসিংহ', 'নেত্রকোণা' => 'ময়মনসিংহ', 'জামালপুর' => 'ময়মনসিংহ', 'শেরপুর' => 'ময়মনসিংহ'
        ];
        
        public function __construct() {
            $this->ocr_api_key = getenv('OCR_API_KEY') ?: '';
            $this->cookie_jar = tempnam(sys_get_temp_dir(), 'nid_cookie_');
            if ($this->cookie_jar === false) {
                throw new Exception('Unable to create temporary cookie file');
            }
        }
        
        private function getDivisionFromDistrict($district) {
            $normalize = function ($s) {
                $s = trim((string)$s);
                if (class_exists('Normalizer')) {
                    $n = Normalizer::normalize($s, Normalizer::FORM_C);
                    if ($n !== false) { $s = $n; }
                }
                return $s;
            };
            $district = $normalize($district);
            if ($district === '') { return ''; }
            foreach ($this->districtToDivision as $key => $division) {
                if ($normalize($key) === $district) { return $division; }
            }
            return '';
        }
        
        private function getCSRFToken() {
            // nidw সার্ভার মাঝেমধ্যে 500 দেয়; ব্যর্থ রেসপন্সের কুকি জার নষ্ট করে দেয়, তাই প্রতিবার নতুন জার নিয়ে চেষ্টা করা হয়
            for ($attempt = 1; $attempt <= 8; $attempt++) {
                if ($attempt > 1) {
                    @unlink($this->cookie_jar);
                    $this->cookie_jar = tempnam(sys_get_temp_dir(), 'nid_cookie_');
                }
                $ch = curl_init($this->base_url . '/card-status');
                if ($ch === false) {
                    throw new Exception('Curl initialization failed');
                }
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_COOKIEJAR => $this->cookie_jar,
                    CURLOPT_COOKIEFILE => $this->cookie_jar,
                    CURLOPT_USERAGENT => $this->user_agent,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_TIMEOUT => 30
                ]);
                $resp = curl_exec($ch);
                $error = curl_error($ch);
                $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($resp === false) {
                    throw new Exception('CSRF token fetch failed: ' . $error);
                }

                preg_match('/name="_csrf" content="([^"]+)"/', $resp, $match);
                $this->csrf_token = $match[1] ?? '';
                if (!empty($this->csrf_token)) {
                    return $this->csrf_token;
                }
                if ($attempt < 8) {
                    sleep(min($attempt, 5));
                }
            }
            return $this->csrf_token;
        }
        
        private function downloadCaptcha() {
            $url = $this->base_url . '/captcha/?t=' . time();
            
            $ch = curl_init($url);
            if ($ch === false) {
                throw new Exception('Curl initialization failed for captcha');
            }
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_COOKIEJAR => $this->cookie_jar,
                CURLOPT_COOKIEFILE => $this->cookie_jar,
                CURLOPT_USERAGENT => $this->user_agent,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_REFERER => $this->base_url . '/card-status',
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTPHEADER => ['Accept: image/avif,image/webp,image/apng,image/*,*/*;q=0.8']
            ]);
            $image_data = curl_exec($ch);
            $error = curl_error($ch);
            curl_close($ch);
            
            if (empty($image_data)) {
                throw new Exception('Captcha download failed: ' . $error);
            }
            
            // ক্যাপচা সাদা ব্যাকগ্রাউন্ডে ফ্ল্যাট করা শুধু GD থাকলে; না থাকলে কাঁচা PNG-ই OCR-এ পাঠানো হয়
            if (!function_exists('imagecreatefromstring')) {
                $temp_file = tempnam(sys_get_temp_dir(), 'captcha_') . '.png';
                if ($temp_file === false) {
                    throw new Exception('Failed to create temporary captcha file');
                }
                file_put_contents($temp_file, $image_data);
                return $temp_file;
            }
            
            $captcha = imagecreatefromstring($image_data);
            if ($captcha === false) {
                throw new Exception('Failed to create image from captcha data');
            }
            
            $width = imagesx($captcha);
            $height = imagesy($captcha);
            
            $background = imagecreatetruecolor($width, $height);
            if ($background === false) {
                imagedestroy($captcha);
                throw new Exception('Failed to create background image');
            }
            $white = imagecolorallocate($background, 255, 255, 255);
            imagefill($background, 0, 0, $white);
            imagecopy($background, $captcha, 0, 0, 0, 0, $width, $height);
            
            $temp_file = tempnam(sys_get_temp_dir(), 'captcha_') . '.png';
            if ($temp_file === false) {
                imagedestroy($captcha);
                imagedestroy($background);
                throw new Exception('Failed to create temporary captcha file');
            }
            imagepng($background, $temp_file);
            
            imagedestroy($captcha);
            imagedestroy($background);
            
            return $temp_file;
        }
        
        private function solveCaptcha($image_path) {
            if (!file_exists($image_path)) {
                throw new Exception('Captcha image file not found');
            }
            $text = '';

            if ($this->ocr_api_key !== '') {
                $image_data = base64_encode(file_get_contents($image_path));

                $ch = curl_init('https://api.ocr.space/parse/image');
                if ($ch === false) {
                    throw new Exception('Curl initialization failed for OCR');
                }
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => [
                        'apikey' => $this->ocr_api_key,
                        'language' => 'eng',
                        'base64Image' => 'data:image/png;base64,' . $image_data,
                        'OCREngine' => 3,
                        'scale' => true
                    ],
                    CURLOPT_TIMEOUT => 30
                ]);
                $resp = curl_exec($ch);
                $error = curl_error($ch);
                curl_close($ch);

                if ($resp === false) {
                    throw new Exception('OCR API call failed: ' . $error);
                }

                $data = json_decode($resp, true);
                $text = $data['ParsedResults'][0]['ParsedText'] ?? '';
                $text = preg_replace('/[^a-zA-Z0-9]/', '', trim($text));
                if ($text !== '') {
                    return $text;
                }
            }

            // ফলব্যাক: OCR API না থাকলে/কাজ না করলে লোকাল tesseract চেষ্টা করা হয়
            if (function_exists('shell_exec')) {
                $bin = trim((string)@shell_exec('command -v tesseract 2>/dev/null'));
                if ($bin !== '') {
                    $out = @shell_exec(
                        escapeshellarg($bin) . ' ' . escapeshellarg($image_path) .
                        ' - --psm 8 -c tessedit_char_whitelist=abcdefghijklmnopqrstuvwxyz0123456789 2>/dev/null'
                    );
                    $text = preg_replace('/[^a-zA-Z0-9]/', '', trim((string)$out));
                }
            }
            return $text;
        }
        
        public function lookupNID($nid, $day, $month, $year) {
            if (empty($this->csrf_token)) {
                $this->getCSRFToken();
            }
            
            if (empty($this->csrf_token)) {
                return ['success' => false, 'message' => 'NID সার্ভার এখন সাড়া দিচ্ছে না (সাময়িক সমস্যা) — একটু পরে আবার চেষ্টা করুন'];
            }
            
            $last_message = 'ক্যাপচা সলভ ব্যর্থ!';
            for ($try = 1; $try <= 5; $try++) {
                $captcha_image = $this->downloadCaptcha();
                $captcha_text = $this->solveCaptcha($captcha_image);
                @unlink($captcha_image);
                if (strlen($captcha_text) < 3) {
                    $last_message = 'ক্যাপচা সলভ ব্যর্থ!';
                    continue;
                }

                $post_data = http_build_query([
                    'nid' => $nid,
                    'day' => $day,
                    'month' => $month,
                    'year' => $year,
                    'captcha' => $captcha_text
                ]);

                $ch = curl_init($this->base_url . '/card-status/validate');
                if ($ch === false) {
                    throw new Exception('Curl initialization failed for validation');
                }
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $post_data,
                    CURLOPT_COOKIEJAR => $this->cookie_jar,
                    CURLOPT_COOKIEFILE => $this->cookie_jar,
                    CURLOPT_USERAGENT => $this->user_agent,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_REFERER => $this->base_url . '/card-status',
                    CURLOPT_TIMEOUT => 30,
                    CURLOPT_HTTPHEADER => [
                        'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
                        'X-CSRF-TOKEN: ' . $this->csrf_token,
                        'X-Requested-With: XMLHttpRequest',
                        'Accept: application/json, text/plain, */*'
                    ]
                ]);
                $resp = curl_exec($ch);
                $error = curl_error($ch);
                curl_close($ch);

                if ($resp === false) {
                    return ['success' => false, 'message' => 'Validation request failed: ' . $error];
                }

                $result = json_decode($resp, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    return ['success' => false, 'message' => 'Invalid JSON response from NID service'];
                }

                // ডিবাগের জন্য সম্পূর্ণ validate রেসপন্স সংরক্ষণ
                @file_put_contents(__DIR__ . '/last_validate.json', $resp);

                if (($result['status'] ?? '') === 'SUCCESS' && isset($result['success']['template'])) {
                    return $this->getCardDetails($result['success']['template'], $nid, $day, $month, $year);
                }

                $err = $result['error'] ?? 'অজানা এরর!';
                $err_field = '';
                if (is_array($err)) {
                    $err_field = (string)($err['field'] ?? '');
                    $last_message = (string)($err['message'] ?? json_encode($err, JSON_UNESCAPED_UNICODE));
                } else {
                    $last_message = (string)$err;
                }
                // ক্যাপচা ভুল হলে নতুন ক্যাপচা নিয়ে আবার চেষ্টা করা হয়
                if (stripos($err_field, 'captcha') === false && stripos($last_message, 'captcha') === false && strpos($last_message, 'ক্যাপচা') === false) {
                    break;
                }
            }

            return ['success' => false, 'message' => $last_message];
        }
        
        private function getCardDetails($template_url, $nid, $day, $month, $year) {
            $url = $this->base_url . $template_url . '?t=' . time();
            
            $ch = curl_init($url);
            if ($ch === false) {
                throw new Exception('Curl initialization failed for card details');
            }
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_COOKIEJAR => $this->cookie_jar,
                CURLOPT_COOKIEFILE => $this->cookie_jar,
                CURLOPT_USERAGENT => $this->user_agent,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_REFERER => $this->base_url . '/card-status',
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTPHEADER => [
                    'X-CSRF-TOKEN: ' . $this->csrf_token,
                    'X-Requested-With: XMLHttpRequest',
                    'Accept: text/html, */*'
                ]
            ]);
            $html = curl_exec($ch);
            $error = curl_error($ch);
            curl_close($ch);
            
            if ($html === false) {
                return ['success' => false, 'message' => 'Card details fetch failed: ' . $error];
            }

            // ডিবাগের জন্য সর্বশেষ টেমপ্লেট HTML সংরক্ষণ করা হয় (নাম ইত্যাদি কোন ফিল্ডে আছে তা দেখতে)
            @file_put_contents(__DIR__ . '/last_template.html', $html);

            return $this->extractData($html, $nid, $day, $month, $year);
        }
        
        private function extractData($html, $nid, $day, $month, $year) {
            $dom = new DOMDocument();
            @$dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
            $xpath = new DOMXPath($dom);
            
            $rows = $xpath->query('//table//tr');
            
            $data = [
                'status' => '',
                'box_id' => '',
                'comp_id' => '',
                'district' => '',
                'upozila' => '',
                'voter_area' => '',
                'contact_address' => ''
            ];
            
            foreach ($rows as $row) {
                $cells = $xpath->query('.//td', $row);
                if ($cells->length >= 7) {
                    $data['status'] = trim($cells->item(0)->textContent);
                    $data['box_id'] = trim($cells->item(1)->textContent);
                    $data['comp_id'] = trim($cells->item(2)->textContent);
                    $data['district'] = trim($cells->item(3)->textContent);
                    $data['upozila'] = trim($cells->item(4)->textContent);
                    $data['voter_area'] = trim($cells->item(5)->textContent);
                    $data['contact_address'] = trim($cells->item(6)->textContent);
                    break;
                }
            }
            
            foreach ($data as $key => $value) {
                $data[$key] = str_replace(['N/A'], '', $value);
                $data[$key] = trim($data[$key]);
            }

            // স্ট্যাটাসের বাংলা লেবেল
            $status_raw = $data['status'];
            $status_bn = [
                'Complete' => 'সম্পূর্ণ',
                'Incomplete' => 'অসম্পূর্ণ',
            ][$status_raw] ?? $status_raw;
            
            $village = $data['voter_area'];
            if (!empty($village)) {
                if (preg_match('/গ্রাম\/রাস্তা\s*:?\s*([^,]+)/i', $village, $match)) {
                    $village = trim($match[1]);
                } else {
                    $village = preg_replace('/বাসা\/হোল্ডিং\s*:?\s*[^,]+,?\s*/i', '', $village);
                    $village = preg_replace('/মৌজা\/মহল্লা\s*:?\s*[^,]+,?\s*/i', '', $village);
                    $village = trim($village);
                }
            }
            
            $division = $this->getDivisionFromDistrict($data['district']);
            
            // খালি টেমপ্লেট (রেকর্ড নেই) সফল হিসেবে ফেরত দেওয়া হয় না
            if ($data['voter_area'] === '' && $data['district'] === '' && $data['upozila'] === '') {
                return ['success' => false, 'message' => 'স্মার্ট কার্ডের কোনো তথ্য পাওয়া যায়নি (NID বা জন্মতারিখ মিলছে না)'];
            }

            $address = "বাসা/হোল্ডিং: , গ্রাম/রাস্তা: {$village}";
            if (!empty($data['upozila'])) {
                $address .= ", উপজেলা: {$data['upozila']}";
            }
            if (!empty($data['district'])) {
                $address .= ", জেলা: {$data['district']}";
            }
            if (!empty($division)) {
                $address .= ", বিভাগ: {$division}";
            }
            
            $dob_formatted = sprintf("%04d-%02d-%02d", $year, $month, $day);
            $dayOfWeek = $this->getDayOfWeek($year, $month, $day);
            $age = $this->calculateAge($year, $month, $day);
            
            return [
                'success' => true,
                'message' => 'NID information retrieved successfully',
                'data' => [
                    'nid' => $nid,
                    'dob' => $dob_formatted,
                    'day_of_week' => $dayOfWeek,
                    'age' => $age,
                    'status' => $status_bn,
                    'status_raw' => $status_raw,
                    'box_id' => $data['box_id'],
                    'comp_id' => $data['comp_id'],
                    'village' => $village,
                    'upozila' => $data['upozila'],
                    'district' => $data['district'],
                    'division' => $division,
                    'address' => $address,
                    'contact_address' => $data['contact_address'],
                    'voter_area' => $data['voter_area']
                ]
            ];
        }
        
        private function getDayOfWeek($year, $month, $day) {
            $timestamp = mktime(0, 0, 0, $month, $day, $year);
            $dayIndex = date('w', $timestamp);
            
            $banglaDays = [
                0 => 'রবিবার',
                1 => 'সোমবার',
                2 => 'মঙ্গলবার',
                3 => 'বুধবার',
                4 => 'বৃহস্পতিবার',
                5 => 'শুক্রবার',
                6 => 'শনিবার'
            ];
            
            return $banglaDays[$dayIndex] ?? '';
        }
        
        private function calculateAge($birthYear, $birthMonth, $birthDay) {
            $today = new DateTime();
            $birthDate = new DateTime("{$birthYear}-{$birthMonth}-{$birthDay}");
            $diff = $today->diff($birthDate);
            
            $banglaNumbers = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
            $years = str_replace(range(0,9), $banglaNumbers, (string)$diff->y);
            $months = str_replace(range(0,9), $banglaNumbers, (string)$diff->m);
            $days = str_replace(range(0,9), $banglaNumbers, (string)$diff->d);
            
            return "{$years} বছর {$months} মাস {$days} দিন";
        }
    }

    // ==================== হেলপার ফাংশন ====================
    if (!function_exists('encrypt_data')) {
        function encrypt_data($plaintext, $secret_key) {
            $iv_bytes = openssl_random_pseudo_bytes(16);
            $encrypted = openssl_encrypt(
                $plaintext,
                'aes-256-cbc',
                $secret_key,
                OPENSSL_RAW_DATA,
                $iv_bytes
            );
            return [
                'iv' => base64_encode($iv_bytes),
                'encryptedData' => base64_encode($encrypted)
            ];
        }
    }

    function getAccounts() {
        if (!file_exists(ACCOUNTS_FILE)) return [];
        $data = json_decode(file_get_contents(ACCOUNTS_FILE), true);
        return is_array($data) ? $data : [];
    }

    function updateAccountAttempt($username) {
        $accounts = getAccounts();
        foreach ($accounts as &$account) {
            if ($account['username'] === $username) {
                $account['attempt_increased'] = ($account['attempt_increased'] ?? 0) + 1;
                $account['attempt_increased_at'] = date('Y-m-d H:i:s');
                break;
            }
        }
        file_put_contents(ACCOUNTS_FILE, json_encode($accounts, JSON_PRETTY_PRINT));
    }

    function resetDailyAttempts() {
        $accounts = getAccounts();
        $today = date('Y-m-d');
        $modified = false;
        
        foreach ($accounts as &$account) {
            if (isset($account['attempt_increased_at'])) {
                $attempt_date = date('Y-m-d', strtotime($account['attempt_increased_at']));
                if ($attempt_date !== $today) {
                    $account['attempt_increased'] = 0;
                    $account['attempt_increased_at'] = date('Y-m-d H:i:s');
                    $modified = true;
                }
            }
        }
        
        if ($modified) {
            file_put_contents(ACCOUNTS_FILE, json_encode($accounts, JSON_PRETTY_PRINT));
        }
    }

    // ==================== লগইন ফাংশন ====================
    function loginWithAccount($username, $password) {
        $login_url = BASE_URL . '/login';
        
        $ch = curl_init();
        if ($ch === false) {
            return false;
        }
        curl_setopt_array($ch, [
            CURLOPT_URL => $login_url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_USERAGENT => USER_AGENT,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT => 15,
        ]);
        $response = curl_exec($ch);
        $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);
        
        if (!$response) return false;
        
        $body = substr($response, $header_size);
        preg_match('/<meta name="csrf-token" content="([^"]+)"/i', $body, $m);
        $csrf_token = $m[1] ?? '';
        if (!$csrf_token) return false;
        
        $headers = substr($response, 0, $header_size);
        $cookies = [];
        foreach (explode("\n", $headers) as $line) {
            if (stripos($line, 'Set-Cookie:') === 0) {
                $cookie = trim(substr($line, 11));
                $pair = explode(';', $cookie, 2)[0];
                if (strpos($pair, '=') !== false) {
                    [$k, $v] = explode('=', $pair, 2);
                    $cookies[$k] = $v;
                }
            }
        }
        
        $cookie_string = '';
        foreach ($cookies as $k => $v) {
            $cookie_string .= "$k=$v; ";
        }
        $cookie_string = rtrim($cookie_string, '; ');
        
        $postData = [
            '_token' => $csrf_token,
            'userOptionType' => 'Citizen',
            'identity' => preg_match('/^\+?\d{10,15}$/', preg_replace('/[\s-]+/', '', $username)) ? 'mobile' : 'email',
            'username' => $username,
            'password' => $password,
            'qr-container-token' => ''
        ];
        
        $ch = curl_init();
        if ($ch === false) {
            return false;
        }
        curl_setopt_array($ch, [
            CURLOPT_URL => $login_url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($postData),
            CURLOPT_USERAGENT => USER_AGENT,
            CURLOPT_HTTPHEADER => [
                'Cookie: ' . $cookie_string,
                'Content-Type: application/x-www-form-urlencoded'
            ],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        $login_response = curl_exec($ch);
        $login_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $login_header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);
        
        if ($login_http_code != 302) return false;
        
        $login_headers = substr($login_response, 0, $login_header_size);
        $final_cookies = [];
        foreach (explode("\n", $login_headers) as $line) {
            if (stripos($line, 'Set-Cookie:') === 0) {
                $cookie = trim(substr($line, 11));
                $pair = explode(';', $cookie, 2)[0];
                if (strpos($pair, '=') !== false) {
                    [$k, $v] = explode('=', $pair, 2);
                    $final_cookies[$k] = $v;
                }
            }
        }
        
        if (!isset($final_cookies['lsg_session'])) {
            if (isset($cookies['lsg_session'])) {
                $final_cookies['lsg_session'] = $cookies['lsg_session'];
            } else {
                return false;
            }
        }
        
        $landing_url = BASE_URL . '/landing';
        $ch = curl_init();
        if ($ch === false) {
            return false;
        }
        curl_setopt_array($ch, [
            CURLOPT_URL => $landing_url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_USERAGENT => USER_AGENT,
            CURLOPT_HTTPHEADER => ['Cookie: lsg_session=' . $final_cookies['lsg_session']],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT => 15,
        ]);
        $landing_response = curl_exec($ch);
        $landing_header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);
        
        if (!$landing_response) return false;
        
        $landing_body = substr($landing_response, $landing_header_size);
        preg_match('/<meta name="csrf-token" content="([^"]+)"/i', $landing_body, $m2);
        $landing_csrf = $m2[1] ?? '';
        
        if (!$landing_csrf) return false;
        
        return [
            'csrf_token' => $landing_csrf,
            'lsg_session' => $final_cookies['lsg_session']
        ];
    }

    // ==================== API কল ফাংশন ====================
    function callVerificationAPI($nid, $dob, $session_data) {
        if (SECRET_KEY === '') {
            return false; // LSG_SECRET_KEY env সেট না থাকলে এই অংশ চলে না
        }
        $plaintext = json_encode(['dob' => $dob, 'nid' => $nid]);
        $encrypted = encrypt_data($plaintext, SECRET_KEY);
        $postData = ['tokenized_en_data' => json_encode($encrypted)];
        
        $ch = curl_init();
        if ($ch === false) {
            return false;
        }
        curl_setopt_array($ch, [
            CURLOPT_URL => API_URL,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($postData),
            CURLOPT_USERAGENT => USER_AGENT,
            CURLOPT_HTTPHEADER => [
                'Cookie: lsg_session=' . $session_data['lsg_session'],
                'x-csrf-token: ' . $session_data['csrf_token'],
                'Content-Type: application/x-www-form-urlencoded'
            ],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT => 20,
        ]);
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if (!$response) return false;
        
        return json_decode($response, true);
    }

    // ==================== ইনপুট হেল্পার ====================
    function normalizeNidInput($nid) {
        $nid = strtr(trim((string)$nid), ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9']);
        return preg_replace('/[^0-9]/', '', $nid);
    }

    function normalizeDobInput($dob) {
        $dob = strtr(trim((string)$dob), ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9']);
        if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $dob, $dm)) {
            return sprintf('%04d-%02d-%02d', $dm[3], $dm[2], $dm[1]);
        }
        if (preg_match('#^(\d{4})[/-](\d{1,2})[/-](\d{1,2})$#', $dob, $dm)) {
            return sprintf('%04d-%02d-%02d', $dm[1], $dm[2], $dm[3]);
        }
        return $dob;
    }

    function isValidDob($dob) {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dob, $dm)) { return false; }
        return checkdate((int)$dm[2], (int)$dm[3], (int)$dm[1]);
    }

    function api_respond($status, $payload) {
        http_response_code($status);
        echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    function api_cache_path($nid, $dob) {
        return __DIR__ . '/cache/' . preg_replace('/[^0-9A-Za-z_-]/', '', $nid) . '_' . preg_replace('/[^0-9-]/', '', $dob) . '.json';
    }

    // ==================== মেইন প্রসেস ====================
    resetDailyAttempts();

    $request_path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $request_method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $is_api_path = strpos($request_path, '/api/') === 0;

    // root URL খুললে সরাসরি ওয়েবসাইট দেখানো হয় (nid/dob প্যারামিটার না থাকলে)
    if (($request_path === '/' || $request_path === '/index.html') && $request_method === 'GET'
        && !isset($_GET['nid']) && !isset($_GET['dob'])
        && file_exists(__DIR__ . '/ui/index.html')) {
        header('Content-Type: text/html; charset=utf-8');
        readfile(__DIR__ . '/ui/index.html');
        exit;
    }

    // সুবিধার জন্য: root থেকে অ্যাডমিন প্যানেলে রিডাইরেক্ট
    if ($request_path === '/admin.html' || $request_path === '/admin') {
        header('Location: /ui/admin.html', true, 302);
        exit;
    }

    $nid = $_GET['nid'] ?? '';
    $dob = $_GET['dob'] ?? '';

    // বাংলা সংখ্যা, স্পেস/ড্যাশ ও DD/MM/YYYY ফরম্যাটও গ্রহণ করা হয়
    $nid = normalizeNidInput($nid);
    $dob = normalizeDobInput($dob);

    if (!$is_api_path && (!$nid || !$dob)) {
        echo json_encode([
            'code' => 400,
            'success' => false,
            'message' => 'nid and dob required',
            'usage' => '?nid=7314475786&dob=1991-11-07'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    // প্রথমে NID Lookup থেকে ঠিকানা তথ্য নিন
    $dateParts = explode('-', $dob);
    $year = $dateParts[0] ?? '';
    $month = $dateParts[1] ?? '';
    $day = $dateParts[2] ?? '';

    if (!$is_api_path && !checkdate((int)$month, (int)$day, (int)$year)) {
        echo json_encode([
            'code' => 400,
            'success' => false,
            'message' => 'Invalid date format. Use YYYY-MM-DD'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ==================== নতুন JSON API ====================

    // ---------- POST /api/lookup ----------
    if ($request_path === '/api/lookup') {
        if ($request_method !== 'POST') {
            header('Allow: POST');
            api_respond(405, ['success' => false, 'message' => 'Use POST with JSON body {"nid":"...","dob":"YYYY-MM-DD"}']);
        }
        $input = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($input)) {
            api_respond(400, ['success' => false, 'message' => 'Invalid JSON body']);
        }
        $api_nid = normalizeNidInput($input['nid'] ?? '');
        $api_dob = normalizeDobInput($input['dob'] ?? '');
        if ($api_nid === '' || $api_dob === '') {
            api_respond(400, ['success' => false, 'message' => 'nid and dob required']);
        }
        if (!isValidDob($api_dob)) {
            api_respond(400, ['success' => false, 'message' => 'Invalid dob. Use YYYY-MM-DD']);
        }

        $api_cache = api_cache_path($api_nid, $api_dob);
        if (file_exists($api_cache) && (time() - filemtime($api_cache)) < 600) {
            echo file_get_contents($api_cache);
            exit;
        }

        [$ay, $am, $ad] = array_map('intval', explode('-', $api_dob));
        $lookup = new NIDLookup();
        $result = $lookup->lookupNID($api_nid, sprintf('%02d', $ad), sprintf('%02d', $am), (string)$ay);

        if (!empty($result['success']) && !empty($result['data'])) {
            $api_data = $result['data'];
            $api_data['nationalId'] = $api_nid;
            $api_data['dateOfBirth'] = $api_dob;
            $json = json_encode([
                'code' => 200,
                'success' => true,
                'partial' => true,
                'message' => 'NID address data fetched',
                'data' => $api_data,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            if (!is_dir(dirname($api_cache))) { @mkdir(dirname($api_cache), 0775, true); }
            @file_put_contents($api_cache, $json);
            api_respond(200, json_decode($json, true));
        }

        api_respond(404, ['code' => 404, 'success' => false, 'message' => $result['message'] ?? 'No record found', 'data' => null]);
    }

    // ---------- POST /api/voter-nid ----------
    if ($request_path === '/api/voter-nid') {
        if ($request_method !== 'POST') {
            header('Allow: POST');
            api_respond(405, ['success' => false, 'message' => 'Use POST with JSON body (district required, api_key required for voter search)']);
        }
        $input = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($input)) {
            api_respond(400, ['success' => false, 'message' => 'Invalid JSON body']);
        }
        $api_key = (string)($input['api_key'] ?? ($_SERVER['HTTP_X_API_KEY'] ?? ''));
        if ($api_key === '') {
            api_respond(400, ['success' => false, 'message' => 'api_key required (voter API key)']);
        }
        $district = trim((string)($input['district'] ?? ''));
        if ($district === '') {
            api_respond(400, ['success' => false, 'message' => 'district required']);
        }

        $search_payload = [
            'district' => $district,
            'upazila' => $input['upazila'] ?? null,
            'text' => $input['text'] ?? null,
            'father' => $input['father'] ?? null,
            'mother' => $input['mother'] ?? null,
            'gender' => $input['gender'] ?? null,
            'age' => $input['age'] ?? null,
            'village' => $input['village'] ?? null,
            'occupation' => $input['occupation'] ?? null,
            'limit' => (int)($input['limit'] ?? 10),
            'deep_phonetic' => (bool)($input['deep_phonetic'] ?? false),
        ];

        $voter_base = getenv('VOTER_API_BASE') ?: 'https://all-voter.bd-voter-cloud.workers.dev';
        $ch = curl_init($voter_base . '/api/v1/search');
        if ($ch === false) {
            api_respond(500, ['success' => false, 'message' => 'Curl init failed']);
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($search_payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-api-key: ' . $api_key],
            CURLOPT_TIMEOUT => 60,
        ]);
        $voter_resp = curl_exec($ch);
        $voter_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $voter_err = curl_error($ch);
        curl_close($ch);

        if ($voter_resp === false) {
            api_respond(502, ['success' => false, 'message' => 'Voter API unreachable: ' . $voter_err]);
        }
        $voter_json = json_decode($voter_resp, true);
        if ($voter_code >= 400) {
            api_respond($voter_code, ['success' => false, 'message' => $voter_json['detail'] ?? 'Voter API error']);
        }

        $results = $voter_json['data'] ?? [];
        $nid_result = null;
        $first = $results[0] ?? null;
        if (!empty($input['enrich']) && is_array($first) && !empty($first['voter_no']) && !empty($first['dob'])) {
            $v_dob = normalizeDobInput($first['dob']);
            $v_nid = normalizeNidInput($first['voter_no']);
            if ($v_nid !== '' && isValidDob($v_dob)) {
                [$vy, $vm, $vd] = array_map('intval', explode('-', $v_dob));
                $lookup = new NIDLookup();
                $nid_result = $lookup->lookupNID($v_nid, sprintf('%02d', $vd), sprintf('%02d', $vm), (string)$vy);
            }
        }

        api_respond(200, [
            'success' => true,
            'total_found' => $voter_json['total_found'] ?? count($results),
            'voters' => $results,
            'nid_lookup' => $nid_result,
        ]);
    }

    // ---------- POST /api/face-verify ----------
    if ($request_path === '/api/face-verify') {
        if ($request_method !== 'POST') {
            header('Allow: POST');
            api_respond(405, ['success' => false, 'message' => 'Only POST requests are allowed.']);
        }

        $json_input = null;
        if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
            $json_input = json_decode((string)file_get_contents('php://input'), true) ?: [];
        }
        $get = function ($key) use ($json_input) {
            if (is_array($json_input) && array_key_exists($key, $json_input)) { return $json_input[$key]; }
            return $_POST[$key] ?? '';
        };

        $cipher_b64 = preg_replace('/\s+/', '', trim((string)$get('cipher_b64')));
        $photo_url = trim((string)$get('photoUrl'));
        $file = $_FILES['photo_file'] ?? null;
        $file_error = is_array($file) ? (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
        $has_file = is_array($file) && $file_error === UPLOAD_ERR_OK;

        if ($has_file) {
            $photo_url = '';
        } elseif ($photo_url !== '' && preg_match('~^https?://(?:www\.)?(?:example\.(?:com|org|net)|localhost|127\.0\.0\.1)(?::\d+)?(?:/|$)~i', $photo_url)) {
            $photo_url = '';
        }

        if ($file_error === UPLOAD_ERR_INI_SIZE || $file_error === UPLOAD_ERR_FORM_SIZE) {
            api_respond(413, ['success' => false, 'message' => 'The uploaded photo is too large.']);
        }
        if ($file_error !== UPLOAD_ERR_OK && $file_error !== UPLOAD_ERR_NO_FILE) {
            api_respond(400, ['success' => false, 'message' => 'The photo upload failed. Please try again.']);
        }
        if ($cipher_b64 === '' && $photo_url === '' && !$has_file) {
            api_respond(400, ['success' => false, 'message' => 'Please provide a token, photo URL, or photo file.']);
        }
        if (strlen($cipher_b64) > 8192) {
            api_respond(422, ['success' => false, 'message' => 'The token is too long.']);
        }
        if ($photo_url !== '') {
            $scheme = strtolower((string)parse_url($photo_url, PHP_URL_SCHEME));
            if (filter_var($photo_url, FILTER_VALIDATE_URL) === false || !in_array($scheme, ['http', 'https'], true)) {
                api_respond(422, ['success' => false, 'message' => 'The photo URL must be a valid http(s) URL.']);
            }
        }

        $mime = '';
        if ($has_file) {
            $size = (int)($file['size'] ?? 0);
            if ($size <= 0 || $size > 5 * 1024 * 1024) {
                api_respond(422, ['success' => false, 'message' => 'The photo must be between 1 byte and 5 MB.']);
            }
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || @getimagesize($file['tmp_name']) === false) {
                api_respond(422, ['success' => false, 'message' => 'Only JPEG, PNG or WebP images are accepted.']);
            }
        }

        $target_url = getenv('NID_TARGET_URL') ?: 'https://services.nidw.gov.bd/nid-pub/claim-account/v2-afrs-check/MATCH';

        // Turnstile/Spring সেশন: ল্যান্ডিং পেজ থেকে _csrf ও কুকি নেওয়া
        $csrf_token = null;
        $csrf_cookies = '';
        $landing = 'https://services.nidw.gov.bd/nid-pub/';
        $ch = curl_init($landing);
        if ($ch !== false) {
            $jar = [];
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_USERAGENT => 'FaceVerificationPanel/2.0 (+PHP)',
                CURLOPT_HEADERFUNCTION => function ($handle, $line) use (&$jar) {
                    if (stripos($line, 'Set-Cookie:') === 0) {
                        $pair = explode(';', trim(substr($line, strlen('Set-Cookie:'))))[0];
                        $pos = strpos($pair, '=');
                        if ($pos !== false) {
                            $jar[trim(substr($pair, 0, $pos))] = trim(substr($pair, $pos + 1), " \t\r\n\"");
                        }
                    }
                    return strlen($line);
                },
            ]);
            $page = curl_exec($ch);
            if (is_string($page) && preg_match('/name=["\']_csrf["\'][^>]*content=["\']([^"\']+)["\']/i', $page, $cm)) {
                $csrf_token = $cm[1];
            }
            foreach ($jar as $k => $v) { $csrf_cookies .= ($csrf_cookies === '' ? '' : '; ') . "$k=$v"; }
        }

        $post_fields = ['cipher_b64' => $cipher_b64, 'photoUrl' => $photo_url];
        if ($has_file) {
            $post_fields['photo_file'] = new CURLFile($file['tmp_name'], $mime, basename((string)($file['name'] ?? 'photo')));
        }

        $headers = ['Accept: application/json, text/plain, */*'];
        if ($csrf_token) { $headers[] = 'X-CSRF-TOKEN: ' . $csrf_token; }
        if ($csrf_cookies !== '') { $headers[] = 'Cookie: ' . $csrf_cookies; }

        $ch = curl_init($target_url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $post_fields,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT => 'FaceVerificationPanel/2.0 (+PHP)',
        ]);
        $upstream = curl_exec($ch);
        $upstream_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $upstream_err = curl_error($ch);
        curl_close($ch);

        if ($upstream === false) {
            api_respond(502, ['success' => false, 'message' => 'Could not reach the verification service: ' . $upstream_err]);
        }

        // Turnstile-এ আটকে থাকলে সাধারণত লগইন/ল্যান্ডিং পেজে রিডাইরেক্ট আসে
        if (in_array($upstream_code, [301, 302, 303, 307, 308], true) && trim((string)$upstream) === '') {
            api_respond(200, [
                'success' => false,
                'http_status' => $upstream_code,
                'message' => 'The verification service redirected to its sign-in page. A valid, authorized token/session is required.',
            ]);
        }

        $decoded = json_decode((string)$upstream, true);
        if (is_array($decoded)) {
            api_respond($upstream_code >= 400 ? $upstream_code : ($upstream_code ?: 200), $decoded);
        }
        api_respond($upstream_code ?: 502, [
            'success' => $upstream_code >= 200 && $upstream_code < 300,
            'http_status' => $upstream_code,
            'raw_body' => substr((string)$upstream, 0, 4000),
        ]);
    }

    // ---------- GET /api/birth?brn=...&dob=... ----------
    if ($request_path === '/api/birth') {
        $brn = preg_replace('/\D/', '', (string)($_GET['brn'] ?? ''));
        $dob = trim((string)($_GET['dob'] ?? ''));
        if (!preg_match('/^\d{17}$/', $brn) || $dob === '') {
            api_respond(400, ['status' => false, 'message' => '17-ডিজিটের BRN ও জন্মতারিখ দিন']);
        }
        if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $dob, $dm)) {
            $dob_iso = sprintf('%04d-%02d-%02d', $dm[3], $dm[2], $dm[1]);
            $dob_raw = sprintf('%02d/%02d/%04d', $dm[2], $dm[1], $dm[3]);
        } else {
            $dob_iso = $dob;
            $dob_raw = $dob;
        }

        $b_base = getenv('BIRTH_SOURCE_BASE') ?: 'https://prank-call.kesug.com';
        $b_cookie = getenv('BIRTH_SOURCE_COOKIE') ?: '__test=a4ab21be42c5ca6d5fd36f5acf1e2be0';
        $b_jar = sys_get_temp_dir() . '/birth_sess_' . getmypid() . '_' . mt_rand(1000, 9999) . '.txt';
        $b_ua = 'Mozilla/5.0';
        $b_ocr_key = getenv('OCR_API_KEY') ?: '';
        $b_tess = '/usr/bin/tesseract';

        // একবার পাওয়া সনদ স্থায়ী ক্যাশে রাখা হয় (গোপন তথ্য git-এ যায় না)
        $cache_dir = __DIR__ . '/cache/birth';
        $cache_file = $cache_dir . '/' . $brn . '_' . $dob_iso . '.json';
        if (file_exists($cache_file)) {
            $cached = json_decode((string)file_get_contents($cache_file), true);
            if (is_array($cached) && !empty($cached['certificate_text'])) {
                api_respond(200, $cached);
            }
        }

        $b_post = function ($url, $fields) use ($b_cookie, $b_jar, $b_ua) {
            $cmd = 'curl -s -m 60 --http1.1 -A ' . escapeshellarg($b_ua)
                . ' -H ' . escapeshellarg('Cookie: ' . $b_cookie)
                . ' -c ' . escapeshellarg($b_jar) . ' -b ' . escapeshellarg($b_jar)
                . ' -X POST ' . escapeshellarg($url);
            foreach ($fields as $k => $v) {
                $cmd .= ' --data-urlencode ' . escapeshellarg($k . '=' . $v);
            }
            return (string)shell_exec($cmd . ' 2>/dev/null');
        };

        $b_solve_captcha = function ($png) use ($b_ocr_key, $b_tess) {
            $cands = [];
            if ($b_ocr_key !== '') {
                $b64 = base64_encode((string)file_get_contents($png));
                $cmd = 'curl -s -m 30 -X POST https://api.ocr.space/parse/image'
                    . ' --data-urlencode ' . escapeshellarg('apikey=' . $b_ocr_key)
                    . ' --data-urlencode "language=eng"'
                    . ' --data-urlencode ' . escapeshellarg('base64Image=data:image/png;base64,' . $b64)
                    . ' --data-urlencode "OCREngine=2" --data-urlencode "scale=true" 2>/dev/null';
                $j = json_decode((string)shell_exec($cmd), true);
                $txt = preg_replace('/[^a-zA-Z0-9]/', '', trim($j['ParsedResults'][0]['ParsedText'] ?? ''));
                if (strlen($txt) >= 3) { $cands[] = $txt; }
            }
            if (is_executable($b_tess)) {
                foreach ([7, 8, 13, 6] as $psm) {
                    $txt = preg_replace('/[^a-zA-Z0-9]/', '', trim((string)shell_exec(
                        escapeshellarg($b_tess) . ' ' . escapeshellarg($png) .
                        ' - --psm ' . $psm . ' -c tessedit_char_whitelist=abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789 2>/dev/null'
                    )));
                    if (strlen($txt) >= 3 && !in_array($txt, $cands, true)) { $cands[] = $txt; }
                }
            }
            return $cands;
        };

        $attempts = [];
        $found_text = null;
        $used_answer = null;
        $source_ok = false;
        for ($round = 1; $round <= 8 && $found_text === null; $round++) {
            @unlink($b_jar);
            $res = $b_post($b_base . '/birth.php?step=search', ['brn' => $brn, 'dob' => $dob_raw]);
            if (!preg_match('/name="capId" value="([^"]+)"/', $res, $cap)
                || !preg_match('/src="data:image\/png;base64,([^"]+)"/', $res, $img)) {
                $attempts[] = ['round' => $round, 'note' => 'captcha/challenge unavailable'];
                continue;
            }
            $source_ok = true;
            $png = sys_get_temp_dir() . '/birth_cap_' . getmypid() . '_' . $round . '.png';
            file_put_contents($png, base64_decode($img[1]));
            $cands = $b_solve_captcha($png);
            @unlink($png);
            foreach ($cands as $ans) {
                $res = $b_post($b_base . '/birth.php?step=captcha', [
                    'capId' => $cap[1], 'brn' => $brn, 'dob' => $dob_iso, 'captchaAns' => $ans,
                ]);
                $wrong = strpos($res, 'ক্যাপচা সঠিক হয়নি') !== false;
                $expired = strpos($res, 'মেয়াদোত্তীর্ণ') !== false;
                $attempts[] = ['round' => $round, 'answer' => $ans, 'wrong' => $wrong, 'expired' => $expired];
                if (!$wrong && !$expired) {
                    $found_text = html_entity_decode(trim(preg_replace('/\s+/', ' ', strip_tags(preg_replace('#<script.*?</script>|<style.*?</style>#s', ' ', $res)))), ENT_QUOTES, 'UTF-8');
                    $used_answer = $ans;
                    break;
                }
                if ($expired) { break; }
            }
        }
        @unlink($b_jar);

        if ($found_text !== null && strpos($found_text, 'জন্ম নিবন্ধন সনদ') !== false) {
            $ok = [
                'status' => true,
                'brn' => $brn,
                'dob' => $dob_iso,
                'certificate_text' => $found_text,
            ];
            if (!is_dir($cache_dir)) { @mkdir($cache_dir, 0775, true); }
            @file_put_contents($cache_file, json_encode($ok, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            api_respond(200, $ok);
        }
        if (!$source_ok) {
            api_respond(502, [
                'status' => false,
                'brn' => $brn,
                'dob' => $dob_iso,
                'message' => 'জন্ম নিবন্ধন সার্ভিস সাময়িকভাবে অনুপলব্ধ — একটু পরে আবার চেষ্টা করুন',
                'source_unavailable' => true,
            ]);
        }
        api_respond(404, [
            'status' => false,
            'brn' => $brn,
            'dob' => $dob_iso,
            'message' => 'জন্ম নিবন্ধন তথ্য পাওয়া যায়নি বা ক্যাপচা সমাধান করা যায়নি',
            'attempts' => $attempts,
        ]);
    }

    // ---------- GET /api/imei?imei=... ----------
    if ($request_path === '/api/imei') {
        $imei = preg_replace('/[^0-9]/', '', (string)($_GET['imei'] ?? ''));
        if (strlen($imei) < 10 || strlen($imei) > 17) {
            api_respond(400, ['success' => false, 'message' => 'Valid IMEI required (10–17 digits)']);
        }
        $imei_base = getenv('IMEI_API_BASE') ?: 'https://imei.mehedisanix.workers.dev/';
        $ch = curl_init(rtrim($imei_base, '/') . '/?imei=' . $imei);
        if ($ch === false) {
            api_respond(500, ['success' => false, 'message' => 'Curl init failed']);
        }
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30]);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($resp === false) {
            api_respond(502, ['success' => false, 'message' => 'IMEI API unreachable: ' . $err]);
        }
        $decoded = json_decode($resp, true);
        api_respond($code ?: 200, is_array($decoded) ? $decoded : ['success' => false, 'message' => 'Invalid upstream response']);
    }

    // ---------- GET /api/email-breach?email=... ----------
    if ($request_path === '/api/email-breach') {
        $email = trim((string)($_GET['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            api_respond(400, ['status' => 'error', 'message' => 'সঠিক ইমেইল অ্যাড্রেস দিন']);
        }

        $payload = json_encode([
            'file' => '/app/rpc/search.telefunc.ts',
            'name' => 'public_search',
            'args' => [[
                'piis' => [[ 'type' => 'email', 'value' => $email, 'pii_id' => '1' ]],
                'main_breach_id' => '!undefined'
            ]]
        ], JSON_UNESCAPED_SLASHES);

        $ch = curl_init('https://databreach.com/_telefunc');
        if ($ch === false) {
            api_respond(500, ['status' => 'error', 'message' => 'Curl init failed']);
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => [
                'User-Agent: Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36',
                'Content-Type: text/plain',
                'Origin: https://databreach.com',
                'Referer: https://databreach.com/'
            ],
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $response = curl_exec($ch);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($curl_error) {
            api_respond(500, ['status' => 'error', 'message' => 'নেটওয়ার্ক এরর: ' . $curl_error]);
        }

        $decoded = json_decode((string)$response, true);
        $raw_data = $decoded['return'] ?? $decoded;
        $results_array = $raw_data['ret']['results'] ?? ($raw_data['results'] ?? (is_array($raw_data) ? $raw_data : []));

        $formatted = [];
        if (is_array($results_array)) {
            foreach ($results_array as $item) {
                if (!is_array($item)) { continue; }
                $found_types = [];
                $has_pass = false;
                foreach (($item['found'] ?? []) as $f) {
                    if (isset($f['type'])) {
                        $found_types[] = $f['type'];
                        if ($f['type'] === 'pass') { $has_pass = true; }
                    }
                }
                $formatted[] = [
                    'database_name' => $item['label'] ?? ($item['breach_id'] ?? 'অজ্ঞাত ডাটাবেজ'),
                    'attack_date' => $item['attack_date'] ?? 'তারিখ পাওয়া যায়নি',
                    'upload_date' => $item['upload_date'] ?? 'N/A',
                    'has_password' => $has_pass,
                    'exposed_types' => $found_types,
                    'description' => isset($item['description_md']) ? strip_tags($item['description_md']) : 'বিবরণ নেই',
                ];
            }
        }

        api_respond(200, [
            'status' => 'success',
            'target_email' => $email,
            'total_breaches' => count($formatted),
            'is_safe' => count($formatted) === 0,
            'breaches' => $formatted,
        ]);
    }

    // ---------- NID অর্ডার প্রক্সি (voter API) ----------
    if (strpos($request_path, '/api/nid/') === 0) {
        $api_key = (string)($_SERVER['HTTP_X_API_KEY'] ?? ($_GET['key'] ?? ''));
        if ($api_key === '') {
            api_respond(400, ['success' => false, 'message' => 'x-api-key header required']);
        }
        $voter_base = getenv('VOTER_API_BASE') ?: 'https://all-voter.bd-voter-cloud.workers.dev';
        $fwd_headers = ['x-api-key: ' . $api_key];
        foreach (['x-device-fingerprint', 'x-device-model'] as $h) {
            $server_key = 'HTTP_' . strtoupper(str_replace('-', '_', $h));
            if (!empty($_SERVER[$server_key])) { $fwd_headers[] = $h . ': ' . $_SERVER[$server_key]; }
        }

        // POST /api/nid/order  → create-order
        if ($request_path === '/api/nid/order') {
            if ($request_method !== 'POST') {
                header('Allow: POST');
                api_respond(405, ['success' => false, 'message' => 'Use POST with JSON body {"voter_no":"...","dob":"..."}']);
            }
            $body = (string)file_get_contents('php://input');
            $ch = curl_init($voter_base . '/api/v1/nid/create-order');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json'], $fwd_headers),
                CURLOPT_TIMEOUT => 90,
            ]);
            $resp = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);
            if ($resp === false) { api_respond(502, ['success' => false, 'message' => 'Voter API unreachable: ' . $err]); }
            $decoded = json_decode($resp, true);
            api_respond($code ?: 200, is_array($decoded) ? $decoded : ['success' => $code < 400, 'raw' => substr($resp, 0, 2000)]);
        }

        // GET /api/nid/orders → my-orders
        if ($request_path === '/api/nid/orders') {
            $ch = curl_init($voter_base . '/api/v1/nid/my-orders');
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $fwd_headers, CURLOPT_TIMEOUT => 60]);
            $resp = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $decoded = json_decode((string)$resp, true);
            api_respond($code ?: 200, is_array($decoded) ? $decoded : ['success' => false, 'message' => 'Invalid upstream response']);
        }

        // GET /api/nid/user-info → user-info
        if ($request_path === '/api/nid/user-info') {
            $ch = curl_init($voter_base . '/api/v1/nid/user-info');
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $fwd_headers, CURLOPT_TIMEOUT => 60]);
            $resp = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $decoded = json_decode((string)$resp, true);
            api_respond($code ?: 200, is_array($decoded) ? $decoded : ['success' => false, 'message' => 'Invalid upstream response']);
        }

        // GET /api/nid/download/{orderId}
        if (preg_match('#^/api/nid/download/([^/]+)$#', $request_path, $dl)) {
            $order_id = rawurldecode($dl[1]);
            $ch = curl_init($voter_base . '/api/v1/nid/download/' . rawurlencode($order_id) . '?key=' . rawurlencode($api_key));
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $fwd_headers, CURLOPT_TIMEOUT => 120]);
            $resp = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $ctype = curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: 'application/octet-stream';
            curl_close($ch);
            if ($resp === false) { api_respond(502, ['success' => false, 'message' => 'Voter API unreachable']); }
            if ($code >= 400) {
                $decoded = json_decode((string)$resp, true);
                api_respond($code, is_array($decoded) ? $decoded : ['success' => false, 'message' => 'Download failed']);
            }
            http_response_code(200);
            header('Content-Type: ' . $ctype);
            header('Content-Disposition: attachment; filename="nid-' . preg_replace('/[^0-9A-Za-z_-]/', '', $order_id) . '.pdf"');
            echo $resp;
            exit;
        }

        api_respond(404, ['success' => false, 'message' => 'Unknown NID endpoint. Available: /api/nid/order, /api/nid/orders, /api/nid/user-info, /api/nid/download/{orderId}']);
    }

    if (strpos($request_path, '/api/') === 0) {
        api_respond(404, ['success' => false, 'message' => 'Unknown API endpoint. Available: /api/lookup, /api/imei, /api/email-breach, /api/birth, /api/voter-nid, /api/face-verify, /api/nid/order, /api/nid/orders, /api/nid/user-info, /api/nid/download/{orderId}']);
    }

    $lookup = new NIDLookup();

    // সফল ফলাফল ১০ মিনিট ক্যাশ করা হয় (nidw ও OCR-এ বারবার চাপ এড়াতে); ?cache=0 দিয়ে বন্ধ করা যায়
    $cache_file = __DIR__ . '/cache/' . preg_replace('/[^0-9A-Za-z_-]/', '', $nid) . '_' . preg_replace('/[^0-9-]/', '', $dob) . '.json';
    $use_cache = ($_GET['cache'] ?? '1') !== '0';
    if ($use_cache && file_exists($cache_file) && (time() - filemtime($cache_file)) < 600) {
        echo file_get_contents($cache_file);
        exit;
    }

    $address_result = $lookup->lookupNID($nid, $day, $month, $year);

    // লগইন সিস্টেম
    $accounts = getAccounts();
    $active_accounts = array_filter($accounts, function($acc) {
        return ($acc['attempt_increased'] ?? 0) < 10;
    });
    // নতুন অ্যাকাউন্ট আগে চেষ্টা করা হয়, যাতে সদ্য যোগ করা অ্যাকাউন্ট সীমার মধ্যে পড়ে
    usort($active_accounts, function($a, $b) {
        return strcmp($b['registered_at'] ?? '', $a['registered_at'] ?? '');
    });

    if (empty($active_accounts)) {
        // অ্যাকাউন্ট না থাকলেও NID অংশের তথ্য থাকলে সেটাই ফেরত দেওয়া হয়
        if (!empty($address_result['success']) && !empty($address_result['data'])) {
            $partial = $address_result['data'];
            $partial['nationalId'] = $nid;
            $partial['dateOfBirth'] = $dob;
            echo json_encode([
                'code' => 200,
                'success' => true,
                'partial' => true,
                'message' => 'NID address data fetched; no land.gov.bd accounts configured',
                'data' => $partial
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode([
                'code' => 502,
                'success' => false,
                'message' => $address_result['message'] ?? 'NID lookup failed',
                'note' => 'land.gov.bd enrichment-এর জন্য কোনো accounts.json নেই'
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    $response_data = null;
    $used_account = null;
    $last_error = null;
    // প্রতি রিকোয়েস্টে সর্বোচ্চ এতগুলো অ্যাকাউন্ট চেষ্টা করা হয়, নইলে ৫৪০ অ্যাকাউন্টে মিনিটের পর মিনিট আটকে থাকে
    $max_account_tries = 5;
    $tried_accounts = 0;

    foreach ($active_accounts as $account) {
        if ($tried_accounts >= $max_account_tries) {
            $last_error = 'Stopped after ' . $max_account_tries . ' account attempts';
            break;
        }
        $tried_accounts++;
        $session = loginWithAccount($account['username'], $account['password']);
        if (!$session) { 
            $last_error = 'Login failed for: ' . $account['username']; 
            continue; 
        }
        
        $api_response = callVerificationAPI($nid, $dob, $session);
        if ($api_response === false) { 
            $last_error = 'API call failed for: ' . $account['username']; 
            continue; 
        }
        
        if (isset($api_response['success']) && $api_response['success'] === "false" &&
            isset($api_response['data']) && strpos($api_response['data'], 'সর্বোচ্চ সংখ্যকবার') !== false) {
            $accounts = getAccounts();
            foreach ($accounts as &$acc) {
                if ($acc['username'] === $account['username']) {
                    $acc['attempt_increased'] = 10;
                    break;
                }
            }
            file_put_contents(ACCOUNTS_FILE, json_encode($accounts, JSON_PRETTY_PRINT));
            $last_error = 'Daily limit reached for: ' . $account['username'];
            continue;
        }
        
        $response_data = $api_response;
        $used_account = $account['username'];
        break;
    }

    // ফাইনাল রেসপন্স
    if ($response_data && isset($response_data['success']) && $response_data['success'] === 'true') {
        if ($used_account) {
            updateAccountAttempt($used_account);
        }
        
        $nameEn = $response_data['citizen_info']['name_en'] ?? '';
        $religionGender = detectReligionAndGender($nameEn);
        
        // voter_area থেকে শুধু গ্রামের নাম নাও
        $raw_voter_area = $address_result['data']['voter_area'] ?? '';
        $village_name = $raw_voter_area;
        if (!empty($raw_voter_area)) {
            if (preg_match('/গ্রাম\/রাস্তা\s*:?\s*([^,]+)/i', $raw_voter_area, $match)) {
                $village_name = trim($match[1]);
            } else {
                $parts = explode(',', $raw_voter_area);
                $village_name = trim($parts[0]);
            }
        }
        
        $final_data = [
            'name' => $response_data['citizen_info']['name'] ?? '',
            'nameEn' => $nameEn,
            'nationalId' => $nid,
            'dateOfBirth' => $dob,
            'pin' => $year . $nid,
            'old_nid' => $nid,
            'voter_area' => $village_name,
            'birth_place' => $address_result['data']['district'] ?? '',
            'fatherName' => $response_data['citizen_info']['father_name'] ?? '',
            'motherName' => $response_data['citizen_info']['mother_name'] ?? '',
            'gender' => $religionGender['gender'] ?? 'N/A',
            'genderEn' => $religionGender['genderEn'] ?? 'N/A',
            'religion' => $religionGender['religion'] ?? 'N/A',
            'religionEn' => $religionGender['religionEn'] ?? 'N/A'
        ];
        
        if ($address_result['success']) {
            $final_data['village'] = $address_result['data']['village'] ?? '';
            $final_data['upozila'] = $address_result['data']['upozila'] ?? '';
            $final_data['district'] = $address_result['data']['district'] ?? '';
            $final_data['division'] = $address_result['data']['division'] ?? '';
            $final_data['address'] = $address_result['data']['address'] ?? '';
            $final_data['day_of_week'] = $address_result['data']['day_of_week'] ?? '';
            $final_data['age'] = $address_result['data']['age'] ?? '';
        }
        
        $full_json = json_encode([
            'code' => 200,
            'success' => true,
            'message' => 'NID fetched successfully!',
            'data' => $final_data
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if (!is_dir(dirname($cache_file))) { @mkdir(dirname($cache_file), 0775, true); }
        @file_put_contents($cache_file, $full_json);
        echo $full_json;
        
    } else {
        // land.gov.bd থেকে অতিরিক্ত তথ্য না এলেও NID সার্ভিসের ঠিকানা তথ্য থাকলে সেটাই ফেরত দেওয়া হয়
        if (!empty($address_result['success']) && !empty($address_result['data'])) {
            $partial = $address_result['data'];
            $partial['nationalId'] = $nid;
            $partial['dateOfBirth'] = $dob;
            $partial_json = json_encode([
                'code' => 200,
                'success' => true,
                'partial' => true,
                'message' => 'NID address data fetched; land.gov.bd enrichment unavailable (' . ($last_error ?? 'verification failed') . ')',
                'data' => $partial
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            if (!is_dir(dirname($cache_file))) { @mkdir(dirname($cache_file), 0775, true); }
            @file_put_contents($cache_file, $partial_json);
            echo $partial_json;
        } else {
            echo json_encode([
                'code' => 500,
                'success' => false,
                'message' => $address_result['message'] ?? $last_error ?? 'Verification failed',
                'data' => null
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'code' => 500,
        'success' => false,
        'message' => 'Internal Server Error: ' . $e->getMessage(),
        'data' => null
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
?>