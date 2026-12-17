<?php
// ARZU EVENT - Backend Configuration & Global Security Helpers

// Never display raw PHP errors to HTTP responses (prevents path/stack leakage)
ini_set('display_errors', 0);
error_reporting(E_ALL);

function isHttpsRequest(): bool {
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (($_SERVER['SERVER_PORT'] ?? '') === '443') {
        return true;
    }
    if (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
        return true;
    }
    if (strtolower((string)($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '')) === 'on') {
        return true;
    }
    $cfVisitor = (string)($_SERVER['HTTP_CF_VISITOR'] ?? '');
    return $cfVisitor !== '' && stripos($cfVisitor, '"https"') !== false;
}

// Baseline HTTP Security Headers (only when running in web SAPI)
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

    // Strict CORS Allowlist — never reflect arbitrary origins with credentials
    $origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
    if ($origin !== '') {
        $parsedOrigin = parse_url($origin);
        $originHost = strtolower((string)($parsedOrigin['host'] ?? ''));
        $originScheme = strtolower((string)($parsedOrigin['scheme'] ?? ''));
        $serverHostHeader = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        $serverHostOnly = strtolower((string)(explode(':', $serverHostHeader)[0] ?? ''));

        $allowedHosts = array_filter([
            'localhost',
            '127.0.0.1',
            '::1',
            $serverHostOnly,
            'arzuevent.com',
            'www.arzuevent.com',
            'arzuevents.in',
            'www.arzuevents.in',
        ]);

        if (in_array($originScheme, ['http', 'https'], true) && in_array($originHost, $allowedHosts, true)) {
            header("Access-Control-Allow-Origin: {$origin}");
            header('Access-Control-Allow-Credentials: true');
            header('Vary: Origin');
        }
    }

    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-API-Key');

    // Handle preflight OPTIONS request
    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit();
    }
}

// Hardened Session Configuration for Admin
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    @ini_set('session.gc_maxlifetime', '28800');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => isHttpsRequest(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Database Configuration
// 'sqlite' works instantly out-of-the-box with zero configuration
// To switch to MySQL (e.g. for cPanel / production), set DB_DRIVER to 'mysql'
define('DB_DRIVER', 'sqlite'); 

// MySQL Credentials (used only if DB_DRIVER === 'mysql')
define('DB_HOST', 'localhost');
define('DB_NAME', 'arzu_events');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Optional server-side API key override via environment variable (never hardcode weak keys)
$envApiSecret = getenv('ARZU_API_SECRET_KEY');
if ($envApiSecret !== false && trim($envApiSecret) !== '') {
    define('API_SECRET_KEY', trim($envApiSecret));
}

// SQLite Path
define('SQLITE_FILE', __DIR__ . '/data/arzu.sqlite');

// Upload Paths
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads/');
define('UPLOAD_URL', '/uploads/');

// Global Helpers
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit();
}

function getJsonInput() {
    $raw = file_get_contents('php://input');
    if (empty($raw)) return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function getCsrfToken(): string {
    if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool {
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals((string)$_SESSION['csrf_token'], $token);
}

function parseIniBytes(string $val): int {
    $trimmed = trim($val);
    if ($trimmed === '') {
        return 0;
    }
    $unit = strtolower(substr($trimmed, -1));
    $num = (int)$trimmed;
    if ($unit === 'g') {
        return $num * 1024 * 1024 * 1024;
    }
    if ($unit === 'm') {
        return $num * 1024 * 1024;
    }
    if ($unit === 'k') {
        return $num * 1024;
    }
    return $num;
}

function didPostExceedMaxSize(): bool {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return false;
    }
    $contentLength = intval($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($contentLength <= 0 || !empty($_POST) || !empty($_FILES)) {
        return false;
    }
    $postMax = parseIniBytes((string)ini_get('post_max_size'));
    return $postMax > 0 ? ($contentLength > $postMax) : true;
}

function renderAdminErrorPage(int $statusCode, string $title, string $message, string $actionHref, string $actionLabel): void {
    http_response_code($statusCode);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $safeMsg = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    $safeHref = htmlspecialchars($actionHref, ENT_QUOTES, 'UTF-8');
    $safeLabel = htmlspecialchars($actionLabel, ENT_QUOTES, 'UTF-8');
    echo "<!DOCTYPE html><html lang=\"en\"><head><meta charset=\"UTF-8\"><meta name=\"viewport\" content=\"width=device-width,initial-scale=1\"><title>{$safeTitle}</title></head>"
        . "<body style=\"margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#F8FAFC;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;padding:24px;color:#0F172A;\">"
        . "<div style=\"max-width:480px;width:100%;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:20px;padding:32px;box-shadow:0 10px 25px rgba(15,23,42,0.06);\">"
        . "<h1 style=\"margin:0 0 12px;font-size:20px;color:#B45309;\">{$safeTitle}</h1>"
        . "<p style=\"margin:0 0 24px;font-size:14px;line-height:1.6;color:#475569;\">{$safeMsg}</p>"
        . "<a href=\"{$safeHref}\" style=\"display:inline-block;padding:10px 18px;border-radius:10px;background:#D97706;color:#FFFFFF;text-decoration:none;font-size:13px;font-weight:700;\">{$safeLabel}</a>"
        . "</div></body></html>";
    exit();
}

function requireValidCsrf(): void {
    $currentUrl = (string)($_SERVER['REQUEST_URI'] ?? '/admin/index.php');
    if (didPostExceedMaxSize()) {
        $postMaxStr = trim((string)ini_get('post_max_size')) ?: '8M';
        renderAdminErrorPage(
            413,
            'Uploaded File Too Large',
            "The selected image(s) exceeded the server's maximum upload limit ({$postMaxStr}). Please go back and upload smaller images or fewer photos at once.",
            $currentUrl,
            'Return to Form'
        );
    }

    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!verifyCsrfToken(is_string($token) ? $token : '')) {
        renderAdminErrorPage(
            403,
            'Session Expired or Security Check Failed',
            'Your session timed out or the page was loaded from browser cache. Click below to reload a fresh form and try again.',
            $currentUrl,
            'Reload Form Safely'
        );
    }
}

function sanitizeSafeUrl(string $url): string {
    $trimmed = trim($url);
    if ($trimmed === '') {
        return '';
    }
    // Allow relative paths starting with / (but not protocol-relative //)
    if (strpos($trimmed, '/') === 0 && strpos($trimmed, '//') !== 0) {
        return $trimmed;
    }
    $scheme = strtolower((string)parse_url($trimmed, PHP_URL_SCHEME));
    if (in_array($scheme, ['http', 'https'], true)) {
        return $trimmed;
    }
    return '';
}

function shrinkRasterImageToFile(string $srcPath, string $detectedMime, string $destDir, string $baseFilename, int $maxBytes = 2097152): ?string {
    if (!extension_loaded('gd')) {
        return null;
    }

    $srcImg = null;
    switch ($detectedMime) {
        case 'image/jpeg':
            $srcImg = @imagecreatefromjpeg($srcPath);
            if ($srcImg && function_exists('exif_read_data')) {
                $exif = @exif_read_data($srcPath);
                $orientation = intval($exif['Orientation'] ?? 1);
                if ($orientation === 3) {
                    $srcImg = imagerotate($srcImg, 180, 0);
                } elseif ($orientation === 6) {
                    $srcImg = imagerotate($srcImg, -90, 0);
                } elseif ($orientation === 8) {
                    $srcImg = imagerotate($srcImg, 90, 0);
                }
            }
            break;
        case 'image/png':
            $srcImg = @imagecreatefrompng($srcPath);
            break;
        case 'image/webp':
            if (function_exists('imagecreatefromwebp')) {
                $srcImg = @imagecreatefromwebp($srcPath);
            }
            break;
        case 'image/gif':
            $srcImg = @imagecreatefromgif($srcPath);
            break;
    }

    if (!$srcImg) {
        return null;
    }

    $origW = imagesx($srcImg);
    $origH = imagesy($srcImg);
    if ($origW <= 0 || $origH <= 0) {
        unset($srcImg);
        return null;
    }

    // Prefer keeping original format; if PNG/GIF still exceeds limit after downscaling, convert to WebP/JPEG
    $outputFormats = [];
    if ($detectedMime === 'image/jpeg') {
        $outputFormats = ['jpg'];
    } elseif ($detectedMime === 'image/webp' && function_exists('imagewebp')) {
        $outputFormats = ['webp', 'jpg'];
    } elseif ($detectedMime === 'image/png') {
        $outputFormats = function_exists('imagewebp') ? ['png', 'webp', 'jpg'] : ['png', 'jpg'];
    } else {
        $outputFormats = function_exists('imagewebp') ? ['webp', 'jpg'] : ['jpg'];
    }

    $maxSides = [2048, 1600, 1280, 1024, 800];
    $qualities = [85, 76, 68, 58, 48];

    foreach ($outputFormats as $fmt) {
        foreach ($maxSides as $maxSide) {
            $scale = min(1.0, $maxSide / max($origW, $origH));
            $dstW = max(1, (int)round($origW * $scale));
            $dstH = max(1, (int)round($origH * $scale));

            $dstImg = imagecreatetruecolor($dstW, $dstH);
            if (!$dstImg) {
                continue;
            }
            if ($fmt === 'png' || $fmt === 'webp') {
                imagealphablending($dstImg, false);
                imagesavealpha($dstImg, true);
                $transparent = imagecolorallocatealpha($dstImg, 0, 0, 0, 127);
                imagefilledrectangle($dstImg, 0, 0, $dstW, $dstH, $transparent);
            } else {
                $white = imagecolorallocate($dstImg, 255, 255, 255);
                imagefilledrectangle($dstImg, 0, 0, $dstW, $dstH, $white);
            }
            imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $dstW, $dstH, $origW, $origH);

            $qualityList = ($fmt === 'png') ? [9] : $qualities;
            $filename = $baseFilename . '.' . $fmt;
            $targetPath = rtrim($destDir, '/') . '/' . $filename;

            foreach ($qualityList as $q) {
                $ok = false;
                if ($fmt === 'jpg') {
                    $ok = @imagejpeg($dstImg, $targetPath, $q);
                } elseif ($fmt === 'webp' && function_exists('imagewebp')) {
                    $ok = @imagewebp($dstImg, $targetPath, $q);
                } elseif ($fmt === 'png') {
                    $ok = @imagepng($dstImg, $targetPath, $q);
                }

                if ($ok && is_file($targetPath)) {
                    clearstatcache(true, $targetPath);
                    $writtenSize = @filesize($targetPath);
                    if ($writtenSize !== false && $writtenSize > 0 && $writtenSize <= $maxBytes) {
                        unset($dstImg, $srcImg);
                        return $filename;
                    }
                    @unlink($targetPath);
                }
            }
            unset($dstImg);
        }
    }

    unset($srcImg);
    return null;
}

function validateAndSaveImageUpload(array $file, string $destDir, string $prefix, int $maxBytes = 2097152, int $maxInputBytes = 52428800): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    $size = intval($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxInputBytes) {
        return null;
    }
    $tmpPath = (string)($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return null;
    }

    // Verify true MIME type from file magic bytes (SVG excluded to prevent stored XSS)
    $mimeToExt = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];
    $detectedMime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $detectedMime = (string)finfo_file($finfo, $tmpPath);
            finfo_close($finfo);
        }
    }
    if (!isset($mimeToExt[$detectedMime])) {
        return null;
    }
    // Confirm image header parses as a real raster image
    if (@getimagesize($tmpPath) === false) {
        return null;
    }

    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }

    $ext = $mimeToExt[$detectedMime];
    $baseFilename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(6));

    // If image exceeds target size limit (default 2 MB), shrink/compress via GD on PHP side
    if ($size > $maxBytes) {
        return shrinkRasterImageToFile($tmpPath, $detectedMime, $destDir, $baseFilename, $maxBytes);
    }

    $filename = $baseFilename . '.' . $ext;
    $targetPath = rtrim($destDir, '/') . '/' . $filename;

    if (!move_uploaded_file($tmpPath, $targetPath)) {
        return null;
    }
    return $filename;
}

function getClientIp(): string {
    return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function extractYouTubeId($url) {
    if (empty($url)) return '';
    $pattern = '%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/\s]{11})%i';
    if (preg_match($pattern, $url, $match)) {
        return $match[1];
    }
    return preg_match('/^[A-Za-z0-9_-]{11}$/', trim((string)$url)) ? trim((string)$url) : '';
}
