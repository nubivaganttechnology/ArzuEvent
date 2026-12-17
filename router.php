<?php
/**
 * ARZU EVENT - Hardened Development Server Router for PHP
 * Usage: php -S localhost:8000 router.php
 */

$uri = urldecode((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Add baseline security headers for static responses served directly via router
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

// 0. Block directory traversal, dotfiles, database files, schemas, configs, and source code
$lowerUri = strtolower($uri);
if (
    strpos($uri, '..') !== false ||
    preg_match('#/(?:\.git|\.env|\.htaccess|node_modules|src|api/data)(?:/|$)#i', $lowerUri) ||
    preg_match('#\.(?:sqlite|sqlite3|db|sql|bak|log|tmp|key|pem|env|lock|md|yml|yaml|sh|jsx|ts|tsx|map)$#i', $lowerUri) ||
    in_array($lowerUri, ['/package.json', '/package-lock.json', '/firebase.json', '/postcss.config.js', '/tailwind.config.js', '/vite.config.js', '/seo_serve.php', '/api/config.php', '/api/db.php', '/api/razorpay.php', '/admin/auth_check.php', '/admin/header.php', '/admin/footer.php'], true) ||
    preg_match('#^/[^/]+\.png$#i', $lowerUri)
) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo '403 Forbidden';
    exit();
}

// 1. Safe static uploads (/uploads/*) — only serve safe raster image files, never execute PHP/SVG/HTML
if (strpos($lowerUri, '/uploads/') === 0) {
    $filePath = realpath(__DIR__ . $uri);
    $uploadsRoot = realpath(__DIR__ . '/uploads');
    if ($filePath && $uploadsRoot && strpos($filePath, $uploadsRoot . DIRECTORY_SEPARATOR) === 0 && is_file($filePath)) {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $uploadMimes = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp',
            'gif'  => 'image/gif',
        ];
        if (!isset($uploadMimes[$ext])) {
            http_response_code(403);
            exit('403 Forbidden');
        }
        header('Content-Type: ' . $uploadMimes[$ext]);
        header('Cache-Control: public, max-age=0, must-revalidate');
        readfile($filePath);
        exit();
    }
    http_response_code(404);
    exit('Not Found');
}

// 2. Direct PHP scripts in /api or /admin
if (
    $uri !== '/' &&
    (strpos($lowerUri, '/api/') === 0 || strpos($lowerUri, '/admin/') === 0) &&
    substr($lowerUri, -4) === '.php' &&
    file_exists(__DIR__ . $uri) &&
    is_file(__DIR__ . $uri)
) {
    return false; // execute PHP endpoint
}

// 3. Redirect /admin to /admin/index.php
if ($uri === '/admin' || $uri === '/admin/') {
    header('Location: /admin/index.php');
    exit();
}

// 4. Static SEO & root files compiled in /dist/ (robots.txt, sitemap.xml)
if (in_array($uri, ['/robots.txt', '/sitemap.xml'], true) && file_exists(__DIR__ . '/dist' . $uri)) {
    $filePath = __DIR__ . '/dist' . $uri;
    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    header('Content-Type: ' . ($ext === 'xml' ? 'application/xml; charset=utf-8' : 'text/plain; charset=utf-8'));
    readfile($filePath);
    exit();
}

// 5. Static assets compiled in /dist/assets/
if (strpos($uri, '/assets/') === 0) {
    $filePath = realpath(__DIR__ . '/dist' . $uri);
    $assetsRoot = realpath(__DIR__ . '/dist/assets');
    if ($filePath && $assetsRoot && strpos($filePath, $assetsRoot . DIRECTORY_SEPARATOR) === 0 && is_file($filePath)) {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mimes = [
            'js'   => 'application/javascript; charset=utf-8',
            'css'  => 'text/css; charset=utf-8',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'gif'  => 'image/gif',
            'svg'  => 'image/svg+xml',
            'webp' => 'image/webp',
            'ico'  => 'image/x-icon',
            'woff2' => 'font/woff2',
            'woff' => 'font/woff',
            'ttf'  => 'font/ttf',
        ];
        if (isset($mimes[$ext])) {
            header('Content-Type: ' . $mimes[$ext]);
            readfile($filePath);
            exit();
        }
    }
    http_response_code(404);
    exit('Not Found');
}

// 6. Single Page Application fallback -> serve dist/index.html with route SEO & HTTP status
if (file_exists(__DIR__ . '/dist/index.html')) {
    require_once __DIR__ . '/seo_serve.php';
    serveSeoSpaHtml(__DIR__ . '/dist/index.html', $uri);
}

echo "<h1>ARZU EVENT</h1><p>Please run <code>npm run build</code> first to generate the compiled landing page.</p>";
