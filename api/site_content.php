<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$pdo = getDbConnection();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $defaults = getDefaultWebsiteContent();
    $rows = $pdo->query("SELECT content_key, content_value FROM website_content")->fetchAll();
    $data = $defaults;
    foreach ($rows as $row) {
        $decoded = json_decode($row['content_value'], true);
        if ($decoded !== null) {
            $data[$row['content_key']] = $decoded;
        }
    }

    if (!empty($data['company_info']['logo']) && strpos($data['company_info']['logo'], '/uploads/') === 0 && strpos($data['company_info']['logo'], '?') === false) {
        $logoDiskPath = dirname(__DIR__) . $data['company_info']['logo'];
        if (is_file($logoDiskPath)) {
            $data['company_info']['logo'] .= '?v=' . filemtime($logoDiskPath);
        }
    }

    $section = trim($_GET['section'] ?? '');
    if ($section !== '' && isset($data[$section])) {
        jsonResponse(['success' => true, 'section' => $section, 'data' => $data[$section]]);
    }

    jsonResponse(['success' => true, 'data' => $data]);
}

if ($method === 'POST' || $method === 'PUT') {
    requireApiAuth($pdo);

    $input = getJsonInput();
    if (empty($input)) {
        $input = $_POST;
    }

    $allowedKeys = array_keys(getDefaultWebsiteContent());

    if (!empty($input['section']) && array_key_exists('value', $input)) {
        $section = trim($input['section']);
        if (!in_array($section, $allowedKeys, true)) {
            jsonResponse(['success' => false, 'message' => 'Unknown content section: ' . $section], 400);
        }
        upsertWebsiteContent($pdo, $section, $input['value']);
        jsonResponse(['success' => true, 'message' => 'Website section saved to database', 'section' => $section]);
    }

    $sections = $input['sections'] ?? $input;
    $saved = [];
    foreach ($sections as $key => $val) {
        if (in_array($key, $allowedKeys, true)) {
            upsertWebsiteContent($pdo, $key, $val);
            $saved[] = $key;
        }
    }

    if (empty($saved)) {
        jsonResponse(['success' => false, 'message' => 'No valid website content sections provided'], 400);
    }

    jsonResponse(['success' => true, 'message' => 'Website content updated in database', 'saved' => $saved]);
}
