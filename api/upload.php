<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

// Strict Authentication: Only verified administrators/authorized desktop clients can upload files
requireApiAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Only POST is supported'], 405);
}

if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// Restrict Host header when building absolute URLs to prevent Host Header Injection
$scheme = isHttpsRequest() ? 'https' : 'http';
$rawHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? 'localhost:8000'));
$safeHost = preg_match('/^[a-z0-9.-]+(?::[0-9]{1,5})?$/', $rawHost) ? $rawHost : 'localhost:8000';

// Handle single file upload (magic-byte verified raster image only, auto-shrunk to <=2MB, no SVG XSS)
if (isset($_FILES['file'])) {
    $filename = validateAndSaveImageUpload($_FILES['file'], UPLOAD_DIR, 'arzu');
    if ($filename === null) {
        jsonResponse(['success' => false, 'message' => 'Invalid or oversized image. Only verified JPG, PNG, WEBP, GIF files are allowed (auto-shrunk to <=2MB).'], 400);
    }
    $fullUrl = "{$scheme}://{$safeHost}" . UPLOAD_URL . $filename;
    jsonResponse([
        'success' => true,
        'url' => $fullUrl,
        'relative_url' => UPLOAD_URL . $filename,
        'filename' => $filename,
        'message' => 'Photo uploaded successfully'
    ]);
}

// Handle multi-file upload
if (isset($_FILES['files']) && is_array($_FILES['files']['name'] ?? null)) {
    $files = $_FILES['files'];
    $count = count($files['name']);
    $uploadedUrls = [];

    for ($i = 0; $i < $count; $i++) {
        $singleFile = [
            'name'     => $files['name'][$i] ?? '',
            'type'     => $files['type'][$i] ?? '',
            'tmp_name' => $files['tmp_name'][$i] ?? '',
            'error'    => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size'     => $files['size'][$i] ?? 0,
        ];
        $filename = validateAndSaveImageUpload($singleFile, UPLOAD_DIR, 'arzu_' . $i);
        if ($filename !== null) {
            $uploadedUrls[] = "{$scheme}://{$safeHost}" . UPLOAD_URL . $filename;
        }
    }

    if (empty($uploadedUrls)) {
        jsonResponse(['success' => false, 'message' => 'No valid image files found in upload.'], 400);
    }

    jsonResponse([
        'success' => true,
        'count' => count($uploadedUrls),
        'urls' => $uploadedUrls,
        'message' => count($uploadedUrls) . ' photos uploaded successfully'
    ]);
}

jsonResponse(['success' => false, 'message' => 'No valid file uploaded or file exceeded size limit'], 400);
