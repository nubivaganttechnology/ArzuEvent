<?php
require_once __DIR__ . '/auth_check.php';
require_once dirname(__DIR__) . '/api/config.php';
require_once dirname(__DIR__) . '/api/db.php';

$pdo = getDbConnection();

$adminId = intval($_SESSION['admin_id'] ?? 0);
$stmt = $pdo->prepare("SELECT id, username, full_name, email, role FROM admins WHERE id = ?");
$stmt->execute([$adminId]);
$currentAdmin = $stmt->fetch();

if (!$currentAdmin) {
    header('Location: logout.php');
    exit();
}

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'change_password') {
        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        $stAuth = $pdo->prepare("SELECT password_hash FROM admins WHERE id = ?");
        $stAuth->execute([$adminId]);
        $hash = (string)$stAuth->fetchColumn();

        if (empty($currentPassword) || !password_verify($currentPassword, $hash)) {
            $err = 'Current password is incorrect.';
        } elseif (strlen($newPassword) < 8) {
            $err = 'New password must be at least 8 characters long.';
        } elseif ($newPassword !== $confirmPassword) {
            $err = 'New password and confirmation do not match.';
        } else {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE admins SET password_hash = ? WHERE id = ?")->execute([$newHash, $adminId]);
            // Revoke previously issued API tokens for this account so older sessions must re-authenticate
            $pdo->prepare("DELETE FROM api_tokens WHERE admin_id = ?")->execute([$adminId]);
            session_regenerate_id(true);
            $msg = 'Your password has been updated and all older API tokens have been revoked. Use your new password next time you sign in on the web or desktop billing app.';
        }
    } elseif ($action === 'update_profile') {
        $newUsername = trim($_POST['username'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $newUsername)) {
            $err = 'Username must be 3-50 alphanumeric characters (. _ - allowed).';
        } elseif (empty($fullName)) {
            $err = 'Full name is required.';
        } else {
            $chk = $pdo->prepare("SELECT id FROM admins WHERE username = ? AND id != ?");
            $chk->execute([$newUsername, $adminId]);
            if ($chk->fetch()) {
                $err = 'That username is already taken.';
            } else {
                $pdo->prepare("UPDATE admins SET username = ?, full_name = ?, email = ? WHERE id = ?")
                    ->execute([$newUsername, $fullName, $email, $adminId]);
                $_SESSION['admin_user'] = $newUsername;
                $_SESSION['admin_name'] = $fullName;
                $currentAdmin['username'] = $newUsername;
                $currentAdmin['full_name'] = $fullName;
                $currentAdmin['email'] = $email;
                $msg = 'Account profile updated.';
            }
        }
    }
}

$pageTitle = 'Account & Security';
require_once __DIR__ . '/header.php';
?>

<div class="max-w-3xl mx-auto space-y-6">

  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
      <h1 class="font-serif text-2xl font-bold text-slate-900">Account &amp; Password Settings</h1>
      <p class="text-xs text-slate-500 mt-1">Manage your administrator login credentials and profile details.</p>
    </div>
    <?php if (($currentAdmin['role'] ?? '') === 'admin'): ?>
      <a href="signup.php" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-amber-600 text-white text-xs font-bold uppercase tracking-wider transition self-start sm:self-auto">
        + Provision Staff Account
      </a>
    <?php endif; ?>
  </div>

  <?php if ($msg): ?>
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2">
      <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
      <span><?= htmlspecialchars($msg) ?></span>
    </div>
  <?php endif; ?>

  <?php if ($err): ?>
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs flex items-center gap-2">
      <svg class="w-4 h-4 text-red-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
      <span><?= htmlspecialchars($err) ?></span>
    </div>
  <?php endif; ?>

  <!-- Change Password Card -->
  <form method="POST" class="p-6 sm:p-8 rounded-3xl bg-white border border-slate-200 shadow-sm space-y-4">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
    <input type="hidden" name="action" value="change_password">

    <div class="border-b border-slate-100 pb-3">
      <h2 class="font-serif text-lg font-bold text-slate-900">Change Your Password</h2>
      <p class="text-xs text-slate-500">Use at least 8 characters combining letters, numbers, and symbols.</p>
    </div>

    <div>
      <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Current Password *</label>
      <input type="password" name="current_password" required autocomplete="current-password" placeholder="Enter your current password" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">New Password *</label>
        <input type="password" name="new_password" required minlength="8" autocomplete="new-password" placeholder="Minimum 8 characters" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
      </div>
      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Confirm New Password *</label>
        <input type="password" name="confirm_password" required minlength="8" autocomplete="new-password" placeholder="Re-enter new password" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
      </div>
    </div>

    <button type="submit" class="px-6 py-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition">
      Update Password
    </button>
  </form>

  <!-- Profile / Username Card -->
  <form method="POST" class="p-6 sm:p-8 rounded-3xl bg-white border border-slate-200 shadow-sm space-y-4">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
    <input type="hidden" name="action" value="update_profile">

    <div class="border-b border-slate-100 pb-3">
      <h2 class="font-serif text-lg font-bold text-slate-900">Account Profile</h2>
      <p class="text-xs text-slate-500">Update your login username, display name, and email address.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Username *</label>
        <input type="text" name="username" required value="<?= htmlspecialchars($currentAdmin['username']) ?>" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
      </div>
      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Full Name *</label>
        <input type="text" name="full_name" required value="<?= htmlspecialchars($currentAdmin['full_name']) ?>" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
      </div>
    </div>

    <div>
      <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Email Address</label>
      <input type="email" name="email" value="<?= htmlspecialchars($currentAdmin['email'] ?? '') ?>" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
    </div>

    <button type="submit" class="px-6 py-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition">
      Save Profile
    </button>
  </form>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
