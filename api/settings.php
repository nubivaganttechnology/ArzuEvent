<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$pdo = getDbConnection();
// Strict Authentication: billing_settings stores bank account, GST/PAN, digital signatures & API/payment keys
requireApiAuth($pdo);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$secretSettingKeys = [
    'api_secret_key',
    'apisecretkey',
    'api_key',
    'admin_token',
    'authtoken',
    'razorpay_key_secret',
    'inquiry_hmac_secret',
    'password',
    'secret',
];

if ($method === 'GET') {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM billing_settings");
    $rows = $stmt->fetchAll();
    $settings = [];
    foreach ($rows as $r) {
        if (in_array(strtolower((string)$r['setting_key']), $secretSettingKeys, true)) {
            continue;
        }
        $settings[$r['setting_key']] = $r['setting_value'];
    }
    jsonResponse(['success' => true, 'data' => $settings]);
}

if ($method === 'POST') {
    $input = getJsonInput();
    if (empty($input)) {
        $input = $_POST;
    }

    $blockedOverwriteKeys = ['apisecretkey', 'authtoken', 'admin_token', 'api_key', 'password'];
    foreach ($input as $k => $v) {
        $lowerKey = strtolower((string)$k);
        if (in_array($lowerKey, $blockedOverwriteKeys, true)) {
            continue;
        }
        $val = is_array($v) ? json_encode($v) : strval($v);
        if ($lowerKey === 'api_secret_key' && isWeakDefaultKey($val)) {
            continue;
        }
        upsertBillingSetting($pdo, (string)$k, $val);
    }

    $stmt2 = $pdo->query("SELECT setting_key, setting_value FROM billing_settings");
    $rows = $stmt2->fetchAll();
    $settings = [];
    foreach ($rows as $r) {
        if (in_array(strtolower((string)$r['setting_key']), $secretSettingKeys, true)) {
            continue;
        }
        $settings[$r['setting_key']] = $r['setting_value'];
    }

    jsonResponse(['success' => true, 'message' => 'Settings saved successfully', 'data' => $settings]);
}
