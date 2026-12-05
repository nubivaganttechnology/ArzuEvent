<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

try {
    getDbConnection();
    jsonResponse([
        'success' => true,
        'status' => 'online',
        'timestamp' => date('Y-m-d H:i:s'),
        'database' => 'connected'
    ]);
} catch (Exception $e) {
    error_log("Health check error: " . $e->getMessage());
    jsonResponse([
        'success' => false,
        'status' => 'error',
        'message' => 'Service health check failed'
    ], 500);
}
