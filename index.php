<?php
/**
 * ARZU EVENT - Root Entry Point
 * Serves the compiled landing page or redirects to dashboard
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

if ($uri === '/admin' || $uri === '/admin/') {
    header('Location: /admin/index.php');
    exit();
}

if (file_exists(__DIR__ . '/dist/index.html')) {
    require_once __DIR__ . '/seo_serve.php';
    serveSeoSpaHtml(__DIR__ . '/dist/index.html', $uri);
}

echo "<h1>ARZU EVENT</h1><p>Please run <code>npm run build</code> first to compile frontend assets.</p>";
