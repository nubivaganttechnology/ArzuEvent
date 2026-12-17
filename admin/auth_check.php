<?php
require_once dirname(__DIR__) . '/api/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Enforce CSRF token validation on all authenticated admin POST form submissions
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireValidCsrf();
}
