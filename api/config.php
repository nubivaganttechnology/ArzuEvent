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
    return strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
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

function requireValidCsrf(): void {
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!verifyCsrfToken(is_string($token) ? $token : '')) {
        http_response_code(403);
        die('Security verification failed (invalid or missing CSRF token). Please refresh the page and try again.');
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

function validateAndSaveImageUpload(array $file, string $destDir, string $prefix, int $maxBytes = 10485760): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    $size = intval($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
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
    $filename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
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
