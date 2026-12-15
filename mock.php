<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$log  = sys_get_temp_dir() . '/requests.log';
$body = file_get_contents('php://input');
$entry = "\n=== " . date('c') . " ===\n";
$entry .= $_SERVER['REQUEST_METHOD'] . " " . $_SERVER['REQUEST_URI'] . "\n";
foreach (getallheaders() as $k => $v) { $entry .= "  $k: $v\n"; }
if ($body) { $entry .= "BODY: $body\n"; }

// اطبع في سجلات Render (تظهر في تبويب Logs)
error_log("[MOCK] " . str_replace("\n", " | ", $entry));

// واحفظ ملفًا مؤقتًا (قد يُفقد عند إعادة النشر)
@file_put_contents($log, $entry, FILE_APPEND | LOCK_EX);

$path = basename(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$in   = json_decode($body, true) ?: [];

$token    = 'mock_token_'    . bin2hex(random_bytes(16));
$session  = 'mock_session_'  . bin2hex(random_bytes(16));
$refresh  = 'mock_refresh_'  . bin2hex(random_bytes(16));
$authHash = 'mock_authhash_' . bin2hex(random_bytes(16));
$expAt    = date('c', time() + 3600 * 24 * 7);

$user = [
    'full_name'    => 'Test User',
    'username'     => 'testuser',
    'account_type' => 'savings',
    'branch'       => 'الفرع الرئيسي',
    'role'         => 'user',
    'status'       => 'active',
];

$ok = ['success' => true, 'code' => 200, 'message' => 'ok'];

switch ($path) {
    case 'login.php':
        $resp = array_merge($ok, [
            'message'       => 'Login successful',
            'session_id'    => 123456,
            'token'         => $token,
            'session_token' => $session,
            'refresh_token' => $refresh,
            'auth_hash'     => $authHash,
            'expires_at'    => $expAt,
            'expires_at_ts' => time() + 3600 * 24 * 7,
            'expires_in'    => 3600 * 24 * 7,
            'user'          => $user,
        ]);
        break;
    case 'get_balance.php':
        $resp = array_merge($ok, [
            'balance'              => 10000.00,
            'account'              => '1234567890',
            'account_name'         => 'Test User',
            'full_account_number'  => '1234567890',
            'short_account_number' => '7890',
            'fullname'             => 'Test User',
            'name'                 => 'Test User',
        ]);
        break;
    case 'get_transactions1.php':
    case 'get_sent_transactions.php':
        $resp = array_merge($ok, ['transactions' => [], 'data' => []]);
        break;
    case 'notifications_api.php':
        $resp = $ok;
        break;
    case 'check_internal_account.php':
        $resp = array_merge($ok, [
            'found'     => true,
            'exists'    => true,
            'name'      => 'Recipient User',
            'full_name' => 'Recipient User',
            'account'   => $in['target_account'] ?? '0000000000',
        ]);
        break;
    case 'update_balance.php':
    case 'add_beneficiary.php':
    case 'change_pass.php':
    case 'change_password_api.php':
    case 'check_device_api.php':
        $resp = $ok;
        break;
    case 'ocr.php':
        $resp = array_merge($ok, ['text' => 'OCR_RESULT_MOCK']);
        break;
    case 'requests.log':
        header('Content-Type: text/plain; charset=utf-8');
        echo @file_get_contents($log) ?: '';
        exit;
    default:
        $resp = array_merge($ok, ['path' => $path, 'echo' => $in]);
}

echo json_encode($resp, JSON_UNESCAPED_UNICODE);
