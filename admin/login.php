<?php
require_once dirname(__DIR__) . '/api/config.php';
require_once dirname(__DIR__) . '/api/db.php';
require_once dirname(__DIR__) . '/api/auth.php';

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

$error = '';
$pdo = getDbConnection();
$rawCompany = $pdo->query("SELECT content_value FROM website_content WHERE content_key = 'company_info'")->fetchColumn();
$loginCompany = json_decode($rawCompany ?: '{}', true) ?: [];
$companyLogo = !empty($loginCompany['logo']) ? $loginCompany['logo'] : '/assets/logo.jpg';
$companyName = !empty($loginCompany['name']) ? $loginCompany['name'] : 'ARZU EVENT';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedCsrf = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
    if (didPostExceedMaxSize() || !verifyCsrfToken($postedCsrf)) {
        $error = 'Your session expired or the page was cached. Please enter your details and sign in again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $rateId = getClientIp() . '|' . strtolower($username);

        $rl = checkRateLimit($pdo, 'admin_web_login', $rateId, 8, 600, 600);
        if (!$rl['allowed']) {
            $error = 'Too many failed login attempts. Please wait ' . ceil($rl['retry_after'] / 60) . ' minute(s) before trying again.';
        } elseif (empty($username) || empty($password)) {
            $error = 'Please enter both username and password.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                clearRateLimit($pdo, 'admin_web_login', $rateId);
                session_regenerate_id(true);
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_user'] = $admin['username'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['admin_role'] = $admin['role'] ?? 'admin';
                header('Location: index.php');
                exit();
            } else {
                recordRateLimitHit($pdo, 'admin_web_login', $rateId, 8, 600, 600);
                $error = 'Invalid credentials. Please verify your login details.';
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
  <title><?= htmlspecialchars($companyName) ?> • Staff Portal Login</title>
  <link rel="icon" href="<?= htmlspecialchars($companyLogo) ?>">
  <link rel="apple-touch-icon" href="<?= htmlspecialchars($companyLogo) ?>">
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

  <div class="w-full max-w-md bg-white border border-slate-200 rounded-3xl p-8 sm:p-10 shadow-xl relative z-10">
    
    <div class="text-center mb-8">
      <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-white border border-slate-200 mb-4 shadow-sm overflow-hidden p-1.5" style="width:64px;height:64px;">
        <img src="<?= htmlspecialchars($companyLogo) ?>" alt="<?= htmlspecialchars($companyName) ?>" width="52" height="52" style="width:52px;height:52px;object-fit:contain;" class="w-full h-full object-contain">
      </div>
      <h1 class="font-serif text-2xl font-bold text-slate-900 tracking-wide">ARZU EVENT</h1>
      <p class="text-xs uppercase tracking-[0.25em] text-amber-700 font-bold mt-1">Management Dashboard</p>
    </div>

    <?php if ($error): ?>
      <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs flex items-center gap-2">
        <svg class="w-4 h-4 shrink-0 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span><?= htmlspecialchars($error) ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" class="space-y-4">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">

      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Username</label>
        <input 
          type="text" 
          name="username" 
          required 
          autocomplete="username"
          value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
          placeholder="Enter staff username"
          class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white focus:outline-none text-slate-900 text-sm transition"
        >
      </div>

      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Password</label>
        <input 
          type="password" 
          name="password" 
          required 
          autocomplete="current-password"
          placeholder="••••••••"
          class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white focus:outline-none text-slate-900 text-sm transition"
        >
      </div>

      <button 
        type="submit" 
        class="w-full py-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs uppercase tracking-widest transition duration-300 shadow-md mt-2"
      >
        Sign In To Dashboard
      </button>
    </form>

    <div class="mt-8 pt-6 border-t border-slate-200 text-center">
      <p class="text-[11px] text-slate-500">Protected staff-only access. Unauthorized login attempts are rate-limited.</p>
      <div class="mt-4">
        <a href="/" class="text-xs text-slate-500 hover:text-amber-700 transition flex items-center justify-center gap-1 font-medium">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
          <span>Return to Public Website</span>
        </a>
      </div>
    </div>

  </div>

</body>
</html>
