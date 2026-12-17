<?php
require_once dirname(__DIR__) . '/api/config.php';
require_once dirname(__DIR__) . '/api/db.php';

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

$error = '';
$success = '';
$pdo = getDbConnection();

// Security: Lock down registration to authenticated administrators once at least one admin exists
$adminCount = intval($pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn());
if ($adminCount > 0) {
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit();
    }
    if (($_SESSION['admin_role'] ?? 'admin') !== 'admin') {
        http_response_code(403);
        die('Forbidden: Only Administrators can provision new staff accounts.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedCsrf = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
    if (didPostExceedMaxSize() || !verifyCsrfToken($postedCsrf)) {
        $error = 'Your session expired or the page was cached. Please review the details and submit again.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $confirmPassword = trim($_POST['confirm_password'] ?? '');
        $requestedRole = trim($_POST['role'] ?? 'manager');
        $allowedRoles = ['admin', 'manager', 'billing'];
        $role = in_array($requestedRole, $allowedRoles, true) ? $requestedRole : 'manager';

        if (empty($fullName) || empty($username) || empty($password)) {
            $error = 'Full name, username, and password are required.';
        } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
            $error = 'Username must be 3-50 alphanumeric characters (. _ - allowed).';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match. Please re-enter.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } else {
            $check = $pdo->prepare("SELECT id FROM admins WHERE username = ?");
            $check->execute([$username]);
            if ($check->fetch()) {
                $error = 'Username already exists. Please choose a different one.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO admins (username, password_hash, full_name, email, role) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$username, $hash, $fullName, $email, $role]);

                if ($adminCount === 0) {
                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = $pdo->lastInsertId();
                    $_SESSION['admin_user'] = $username;
                    $_SESSION['admin_name'] = $fullName;
                    $_SESSION['admin_role'] = $role;
                    header('Location: index.php');
                    exit();
                }

                $success = "Staff account '{$username}' ({$role}) created successfully.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>ARZU EVENT • Provision Staff Account</title>
  <link rel="stylesheet" href="/assets/admin.css?v=<?= @filemtime(dirname(__DIR__) . '/assets/admin.css') ?: '1' ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Plus Jakarta Sans', sans-serif; }
    .font-serif { font-family: 'Playfair Display', serif; }
  </style>
</head>
<body class="bg-[#F1F5F9] min-h-screen flex items-center justify-center p-4">

  <div class="w-full max-w-lg bg-white border border-slate-200 rounded-3xl p-8 sm:p-10 shadow-xl relative z-10">
    
    <div class="text-center mb-8">
      <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-amber-50 border border-amber-200 mb-4 shadow-sm">
        <svg class="w-8 h-8 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
        </svg>
      </div>
      <h1 class="font-serif text-2xl font-bold text-slate-900 tracking-wide">ARZU EVENT</h1>
      <p class="text-xs uppercase tracking-[0.25em] text-amber-700 font-bold mt-1">Provision Staff Account</p>
    </div>

    <?php if ($error): ?>
      <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs flex items-center gap-2">
        <svg class="w-4 h-4 shrink-0 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span><?= htmlspecialchars($error) ?></span>
      </div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2">
        <svg class="w-4 h-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        <span><?= htmlspecialchars($success) ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" class="space-y-4">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">

      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Full Name *</label>
        <input 
          type="text" 
          name="full_name" 
          required 
          placeholder="e.g. Ananya Roy"
          value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"
          class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white focus:outline-none text-slate-900 text-sm transition"
        >
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Username *</label>
          <input 
            type="text" 
            name="username" 
            required 
            placeholder="e.g. arzu_manager"
            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
            class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white focus:outline-none text-slate-900 text-sm transition"
          >
        </div>
        <div>
          <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Email Address</label>
          <input 
            type="email" 
            name="email" 
            placeholder="staff@arzuevent.com"
            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
            class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white focus:outline-none text-slate-900 text-sm transition"
          >
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Password *</label>
          <input 
            type="password" 
            name="password" 
            required 
            placeholder="Min. 8 chars"
            class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white focus:outline-none text-slate-900 text-sm transition"
          >
        </div>
        <div>
          <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Confirm Password *</label>
          <input 
            type="password" 
            name="confirm_password" 
            required 
            placeholder="Re-enter password"
            class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white focus:outline-none text-slate-900 text-sm transition"
          >
        </div>
      </div>

      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Role / Designation</label>
        <select 
          name="role" 
          class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white focus:outline-none text-slate-900 text-sm transition"
        >
          <option value="manager">Event & Production Manager</option>
          <option value="billing">Billing & Accounts Executive</option>
          <option value="admin">Administrator (Full Access)</option>
        </select>
      </div>

      <button 
        type="submit" 
        class="w-full py-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs uppercase tracking-widest transition duration-300 shadow-md mt-4"
      >
        Create Staff Account
      </button>
    </form>

    <div class="mt-8 pt-6 border-t border-slate-200 text-center space-y-3">
      <div>
        <a href="index.php" class="text-xs text-slate-600 hover:text-amber-700 transition inline-flex items-center gap-1 font-bold">
          <span>Back to Admin Dashboard</span>
        </a>
      </div>
    </div>

  </div>

</body>
</html>
