<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

function isWeakDefaultKey(string $key): bool {
    return in_array(trim($key), ['', 'arzu_admin_secret', 'arzu_admin_secret_2026_secure'], true);
}

/**
 * Shared DB-backed rate limiter (prevents brute-force & spam without external deps)
 */
function checkRateLimit(PDO $pdo, string $scope, string $identifier, int $maxHits = 8, int $windowSec = 600, int $blockSec = 600): array {
    $key = $scope . ':' . hash('sha256', strtolower($identifier));
    $now = time();
    $st = $pdo->prepare("SELECT window_start, hit_count, blocked_until FROM rate_limits WHERE rate_key = ?");
    $st->execute([$key]);
    $row = $st->fetch();

    if ($row && intval($row['blocked_until']) > $now) {
        return ['allowed' => false, 'retry_after' => intval($row['blocked_until']) - $now];
    }
    return ['allowed' => true, 'key' => $key, 'row' => $row];
}

function recordRateLimitHit(PDO $pdo, string $scope, string $identifier, int $maxHits = 8, int $windowSec = 600, int $blockSec = 600): void {
    $key = $scope . ':' . hash('sha256', strtolower($identifier));
    $now = time();
    $st = $pdo->prepare("SELECT window_start, hit_count, blocked_until FROM rate_limits WHERE rate_key = ?");
    $st->execute([$key]);
    $row = $st->fetch();

    if (!$row || ($now - intval($row['window_start'])) > $windowSec) {
        $hits = 1;
        $windowStart = $now;
        $blockedUntil = 0;
    } else {
        $hits = intval($row['hit_count']) + 1;
        $windowStart = intval($row['window_start']);
        $blockedUntil = ($hits >= $maxHits) ? ($now + $blockSec) : 0;
    }

    if (DB_DRIVER === 'mysql') {
        $up = $pdo->prepare("INSERT INTO rate_limits (rate_key, window_start, hit_count, blocked_until) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE window_start = VALUES(window_start), hit_count = VALUES(hit_count), blocked_until = VALUES(blocked_until)");
    } else {
        $up = $pdo->prepare("INSERT INTO rate_limits (rate_key, window_start, hit_count, blocked_until) VALUES (?, ?, ?, ?) ON CONFLICT(rate_key) DO UPDATE SET window_start = excluded.window_start, hit_count = excluded.hit_count, blocked_until = excluded.blocked_until");
    }
    $up->execute([$key, $windowStart, $hits, $blockedUntil]);
}

function clearRateLimit(PDO $pdo, string $scope, string $identifier): void {
    $key = $scope . ':' . hash('sha256', strtolower($identifier));
    $del = $pdo->prepare("DELETE FROM rate_limits WHERE rate_key = ?");
    $del->execute([$key]);
}

/**
 * Global Authentication Enforcement for ARZU EVENT APIs
 * Validates Bearer tokens, non-weak API Keys, and Admin Sessions.
 */
function validateAdminAuth($pdo = null) {
    if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // 1. Check PHP Admin Session
    if (!empty($_SESSION['admin_id'])) {
        return [
            'valid' => true,
            'type' => 'session',
            'admin_id' => $_SESSION['admin_id'],
            'username' => $_SESSION['admin_user'] ?? 'admin',
            'role' => $_SESSION['admin_role'] ?? 'admin',
        ];
    }

    // 2. Extract Bearer token or API key strictly from HTTP Headers (never URL query params)
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    $apiKeyHeader = $_SERVER['HTTP_X_API_KEY'] ?? '';

    $token = '';
    if (!empty($authHeader)) {
        if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $token = trim($matches[1]);
        } else {
            $token = trim($authHeader);
        }
    }
    if (empty($token) && !empty($apiKeyHeader)) {
        $token = trim($apiKeyHeader);
    }

    if (empty($token)) {
        return ['valid' => false, 'error' => 'No credentials provided'];
    }

    // Reject legacy hardcoded/compromised static secrets
    if (isWeakDefaultKey($token)) {
        return ['valid' => false, 'error' => 'Default static keys are disabled. Please sign in with your administrator credentials.'];
    }

    // 3. Optional server environment API_SECRET_KEY (only if explicitly configured and non-weak)
    if (defined('API_SECRET_KEY') && !isWeakDefaultKey((string)API_SECRET_KEY) && hash_equals((string)API_SECRET_KEY, $token)) {
        return [
            'valid' => true,
            'type' => 'env_key',
            'admin_id' => 1,
            'username' => 'admin',
            'role' => 'admin',
        ];
    }

    // 4. Check Database for Custom Per-Install API Key or Dynamic Auth Token
    try {
        if (!$pdo) {
            $pdo = getDbConnection();
        }

        // Prune expired tokens opportunistically
        $now = date('Y-m-d H:i:s');
        $pdo->prepare("DELETE FROM api_tokens WHERE expires_at IS NOT NULL AND expires_at <= ?")->execute([$now]);

        // Check billing_settings for strong per-install API key
        $stKey = $pdo->prepare("SELECT setting_value FROM billing_settings WHERE setting_key = 'api_secret_key'");
        $stKey->execute();
        $customKey = trim((string)$stKey->fetchColumn());
        if ($customKey !== '' && !isWeakDefaultKey($customKey) && hash_equals($customKey, $token)) {
            return [
                'valid' => true,
                'type' => 'custom_key',
                'admin_id' => 1,
                'username' => 'admin',
                'role' => 'admin',
            ];
        }

        // Check dynamic token table (api_tokens)
        $stTok = $pdo->prepare("SELECT t.*, a.username, a.full_name, a.role FROM api_tokens t INNER JOIN admins a ON t.admin_id = a.id WHERE t.token = ? AND (t.expires_at IS NULL OR t.expires_at > ?)");
        $stTok->execute([$token, $now]);
        $tokenRow = $stTok->fetch();
        if ($tokenRow) {
            return [
                'valid' => true,
                'type' => 'bearer_token',
                'admin_id' => $tokenRow['admin_id'],
                'username' => $tokenRow['username'] ?? 'admin',
                'role' => $tokenRow['role'] ?? 'admin',
            ];
        }
    } catch (Exception $e) {
        error_log("Auth validation DB error: " . $e->getMessage());
    }

    return ['valid' => false, 'error' => 'Invalid or expired authentication credentials'];
}

/**
 * Strict Gatekeeper: Halts with HTTP 401 Unauthorized if check fails
 */
function requireApiAuth($pdo = null) {
    $result = validateAdminAuth($pdo);
    if (!$result['valid']) {
        jsonResponse([
            'success' => false,
            'error' => 'UNAUTHORIZED',
            'message' => 'Authentication required. Only authenticated administrators can access or modify this resource.'
        ], 401);
    }
    return $result;
}

// Direct API Auth Endpoint (e.g. POST /api/auth.php)
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'auth.php') {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $input = getJsonInput();
    if (empty($input)) $input = $_POST;
    $action = $_GET['action'] ?? ($input['action'] ?? 'verify');
    $pdo = getDbConnection();

    // 1. LOGIN: Exchange Username & Password for Token
    if ($action === 'login') {
        if ($method !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Login requires POST method'], 405);
        }

        $username = trim($input['username'] ?? '');
        $password = trim($input['password'] ?? '');
        $clientIp = getClientIp();
        $rateId = $clientIp . '|' . strtolower($username);

        $rl = checkRateLimit($pdo, 'api_login', $rateId, 8, 600, 600);
        if (!$rl['allowed']) {
            jsonResponse([
                'success' => false,
                'message' => 'Too many failed login attempts. Try again in ' . ceil($rl['retry_after'] / 60) . ' minute(s).'
            ], 429);
        }

        if (empty($username) || empty($password)) {
            jsonResponse(['success' => false, 'message' => 'Username and password are required'], 400);
        }

        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            clearRateLimit($pdo, 'api_login', $rateId);

            $token = 'arzu_tok_' . bin2hex(random_bytes(24));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+60 days'));

            $ins = $pdo->prepare("INSERT INTO api_tokens (token, admin_id, expires_at) VALUES (?, ?, ?)");
            $ins->execute([$token, $admin['id'], $expiresAt]);

            if (session_status() === PHP_SESSION_NONE) session_start();
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_user'] = $admin['username'];
            $_SESSION['admin_name'] = $admin['full_name'];
            $_SESSION['admin_role'] = $admin['role'] ?? 'admin';

            jsonResponse([
                'success' => true,
                'message' => 'Login successful. Authorized.',
                'token' => $token,
                'expires_at' => $expiresAt,
                'user' => [
                    'id' => $admin['id'],
                    'username' => $admin['username'],
                    'name' => $admin['full_name'],
                    'email' => $admin['email'] ?? '',
                    'role' => $admin['role'] ?? 'admin'
                ]
            ]);
        } else {
            recordRateLimitHit($pdo, 'api_login', $rateId, 8, 600, 600);
            jsonResponse(['success' => false, 'message' => 'Invalid username or password'], 401);
        }
    }

    // 2. SIGNUP / REGISTER: Locked down — requires existing Admin auth unless zero admins exist
    if ($action === 'signup' || $action === 'register') {
        if ($method !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Registration requires POST method'], 405);
        }

        $adminCount = intval($pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn());
        if ($adminCount > 0) {
            $caller = requireApiAuth($pdo);
            if (($caller['role'] ?? '') !== 'admin') {
                jsonResponse([
                    'success' => false,
                    'message' => 'Forbidden: Only existing administrators can create new staff accounts.'
                ], 403);
            }
        }

        $username = trim($input['username'] ?? '');
        $password = trim($input['password'] ?? '');
        $fullName = trim($input['full_name'] ?? ($input['fullName'] ?? ($input['name'] ?? '')));
        $email = trim($input['email'] ?? '');
        $requestedRole = trim($input['role'] ?? 'manager');
        $allowedRoles = ['admin', 'manager', 'billing'];
        $role = in_array($requestedRole, $allowedRoles, true) ? $requestedRole : 'manager';

        if (empty($username) || empty($password) || empty($fullName)) {
            jsonResponse(['success' => false, 'message' => 'Full name, username, and password are required'], 400);
        }

        if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
            jsonResponse(['success' => false, 'message' => 'Username must be 3-50 alphanumeric characters (. _ - allowed)'], 400);
        }

        if (strlen($password) < 8) {
            jsonResponse(['success' => false, 'message' => 'Password must be at least 8 characters long'], 400);
        }

        $checkStmt = $pdo->prepare("SELECT id FROM admins WHERE username = ?");
        $checkStmt->execute([$username]);
        if ($checkStmt->fetch()) {
            jsonResponse(['success' => false, 'message' => 'Username already exists. Please choose a different username.'], 409);
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $ins = $pdo->prepare("INSERT INTO admins (username, password_hash, full_name, email, role) VALUES (?, ?, ?, ?, ?)");
        $ins->execute([$username, $passwordHash, $fullName, $email, $role]);
        $newAdminId = $pdo->lastInsertId();

        $token = 'arzu_tok_' . bin2hex(random_bytes(24));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+60 days'));
        $tokenIns = $pdo->prepare("INSERT INTO api_tokens (token, admin_id, expires_at) VALUES (?, ?, ?)");
        $tokenIns->execute([$token, $newAdminId, $expiresAt]);

        jsonResponse([
            'success' => true,
            'message' => 'Account created successfully.',
            'token' => $token,
            'expires_at' => $expiresAt,
            'user' => [
                'id' => $newAdminId,
                'username' => $username,
                'name' => $fullName,
                'email' => $email,
                'role' => $role
            ]
        ], 201);
    }

    // 3. LOGOUT: Invalidate Token & Clear Session
    if ($action === 'logout') {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION = [];
        if (session_id()) session_destroy();

        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/Bearer\s+(arzu_tok_[a-f0-9]+)/i', $authHeader, $matches)) {
            $tokToDelete = $matches[1];
            $del = $pdo->prepare("DELETE FROM api_tokens WHERE token = ?");
            $del->execute([$tokToDelete]);
        }

        jsonResponse(['success' => true, 'message' => 'Logged out successfully']);
    }

    // 4. CHANGE PASSWORD (Authenticated Admin/Staff)
    if ($action === 'change_password') {
        if ($method !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        $caller = requireApiAuth($pdo);
        $currentPass = trim($input['current_password'] ?? '');
        $newPass = trim($input['new_password'] ?? '');

        if (strlen($newPass) < 8) {
            jsonResponse(['success' => false, 'message' => 'New password must be at least 8 characters long'], 400);
        }

        $st = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
        $st->execute([intval($caller['admin_id'])]);
        $admin = $st->fetch();
        if (!$admin || !password_verify($currentPass, $admin['password_hash'])) {
            jsonResponse(['success' => false, 'message' => 'Current password is incorrect'], 401);
        }

        $newHash = password_hash($newPass, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE admins SET password_hash = ? WHERE id = ?")->execute([$newHash, $admin['id']]);
        $pdo->prepare("DELETE FROM api_tokens WHERE admin_id = ?")->execute([$admin['id']]);

        jsonResponse(['success' => true, 'message' => 'Password updated and existing tokens revoked']);
    }

    // 5. VERIFY: Test if current Bearer / API key is valid
    if ($action === 'verify') {
        $auth = validateAdminAuth($pdo);
        if ($auth['valid']) {
            jsonResponse([
                'success' => true,
                'authenticated' => true,
                'type' => $auth['type'],
                'user' => $auth['username'],
                'admin' => [
                    'username' => $auth['username'],
                    'role' => $auth['role'] ?? 'admin',
                    'type' => $auth['type'],
                ],
                'message' => 'Authentication verified. Authorized access granted.'
            ]);
        } else {
            jsonResponse([
                'success' => false,
                'authenticated' => false,
                'error' => 'UNAUTHORIZED',
                'message' => 'Authentication failed. Invalid or missing credentials.'
            ], 401);
        }
    }

    jsonResponse(['success' => false, 'message' => 'Unknown auth action'], 400);
}
