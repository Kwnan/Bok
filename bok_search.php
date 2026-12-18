<?php
header('Content-Type: application/json; charset=utf-8');

define('AES_KEY', 'KPr42187Bar22185');
define('BASE_URL', 'https://mobile4.bok-sd.com');
define('ENDPOINT', '/mfmbs/mbintf/ina/processapirequest.jsp');

function aes_enc($plain) {
    return base64_encode(openssl_encrypt($plain, 'AES-128-ECB', substr(AES_KEY, 0, 16), OPENSSL_RAW_DATA));
}
function aes_dec($b64) {
    return openssl_decrypt(base64_decode($b64), 'AES-128-ECB', substr(AES_KEY, 0, 16), OPENSSL_RAW_DATA);
}

// 1) لو الطلب فيه mfsapiin -> ده طلب من التطبيق
if (isset($_GET['mfsapiin']) || isset($_POST['mfsapiin'])) {
    $mfs = $_GET['mfsapiin'] ?? $_POST['mfsapiin'];
    $url = BASE_URL . ENDPOINT . '?mfsapiin=' . urlencode($mfs);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_HTTPHEADER => [
            'User-Agent: okhttp/4.9.3',
            'Accept: */*',
            'Connection: Keep-Alive',
        ],
    ]);
    $raw = curl_exec($ch);
    curl_close($ch);
    echo $raw;
    exit;
}

// 2) لو طلب مباشر بـ acc=رقم الحساب
$acc = $_GET['acc'] ?? $_POST['acc'] ?? '';
$session = $_GET['session'] ?? $_POST['session'] ?? '910976918862464';
if (!preg_match('/^\d{7,16}$/', $acc)) {
    echo json_encode(['error' => 'invalid account']);
    exit;
}

$payload = json_encode([
    "IsBluetooth" => "",
    "ipadd" => "10.90.43.250\n10.220.136.104\n10.8.6.12\n",
    "langCode" => "ar_SA",
    "MobDevID" => "q7vmIZzkJqjuhy+oU0I=_qA8UWS3xnT2yB3VnvuF9cc9vF3mtxdLiDiswRBRobxD7UdVbCVyNN3lp/sPPdKNScqXdLapUaPWdXVyqjivrUZ8DPQYtbD5/4/hPoA==",
    "MBmodel" => "SM-A546E",
    "isRootedApp" => false,
    "ReqSessionID" => $session,
    "LangCode" => "ar_SA",
    "ReqSource" => "Android",
    "ReqLK" => "yN21qw+rjznMF4TawKXNClQ==",
    "ReqService" => "BANKAK_OTHER_BANK_BEN",
    "IsEmulator" => "N",
    "BankakOtherBankBenAccCheck" => $acc,
    "reqCheckType" => "PayDirectly",
    "ReqSourceID" => "2264e50a1e5549d8",
    "ReqAPIV" => "4.53",
    "ReqUniqueId" => "769188617976151091V0",
    "OSVersion" => 37,
    "MBmanufacturer" => "samsung",
    "CheckType" => "PayDirectly",
], JSON_UNESCAPED_UNICODE);

$enc = aes_enc($payload);
$url = BASE_URL . ENDPOINT . '?mfsapiin=' . urlencode($enc);

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_HTTPHEADER => [
        'User-Agent: okhttp/4.9.3',
        'Accept: */*',
        'Connection: Keep-Alive',
    ],
]);
$raw = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err = curl_error($ch);
curl_close($ch);

if (!$raw) {
    echo json_encode(['error' => 'upstream failed', 'detail' => $err, 'code' => $code]);
    exit;
}

$dec = aes_dec(trim($raw));
echo json_encode(['http_code' => $code, 'raw_decrypted' => $dec ?: $raw], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
