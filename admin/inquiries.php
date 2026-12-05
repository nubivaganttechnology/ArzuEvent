<?php
$pageTitle = 'Client Consultations & Leads';
require_once __DIR__ . '/header.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status') {
        $id = intval($_POST['id'] ?? 0);
        $allowedStatuses = ['new', 'contacted', 'booked', 'archived', 'quoted'];
        $status = trim($_POST['status'] ?? 'contacted');
        if ($id > 0 && in_array($status, $allowedStatuses, true)) {
            $stmt = $pdo->prepare("UPDATE inquiries SET status = ? WHERE id = ?");
            $stmt->execute([$status, $id]);
            $msg = 'Inquiry status updated.';
        }
    } elseif ($_POST['action'] === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM inquiries WHERE id = ?");
            $stmt->execute([$id]);
            $msg = 'Inquiry deleted.';
        }
    }
}

$allowedFilters = ['all', 'new', 'contacted', 'booked', 'archived', 'quoted'];
$statusFilter = trim($_GET['status'] ?? 'all');
if (!in_array($statusFilter, $allowedFilters, true)) {
    $statusFilter = 'all';
}
if ($statusFilter !== 'all') {
    $stInq = $pdo->prepare("SELECT * FROM inquiries WHERE status = ? ORDER BY id DESC");
    $stInq->execute([$statusFilter]);
    $inquiries = $stInq->fetchAll();
} else {
    $inquiries = $pdo->query("SELECT * FROM inquiries ORDER BY id DESC")->fetchAll();
}
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="font-serif text-2xl font-bold text-slate-900">Client Consultations &amp; Leads</h1>
    <p class="text-xs text-slate-500 mt-1">Review inquiries submitted via the public consultation form.</p>
  </div>
  
  <div class="flex items-center gap-2 text-xs">
    <a href="?status=all" class="px-3 py-1.5 rounded-lg <?= $statusFilter === 'all' ? 'bg-amber-600 text-white font-bold' : 'text-slate-600 hover:text-slate-900 bg-white border border-slate-200 shadow-sm' ?>">All</a>
    <a href="?status=new" class="px-3 py-1.5 rounded-lg <?= $statusFilter === 'new' ? 'bg-amber-600 text-white font-bold' : 'text-slate-600 hover:text-slate-900 bg-white border border-slate-200 shadow-sm' ?>">New Only</a>
    <a href="?status=contacted" class="px-3 py-1.5 rounded-lg <?= $statusFilter === 'contacted' ? 'bg-amber-600 text-white font-bold' : 'text-slate-600 hover:text-slate-900 bg-white border border-slate-200 shadow-sm' ?>">Contacted</a>
    <a href="?status=booked" class="px-3 py-1.5 rounded-lg <?= $statusFilter === 'booked' ? 'bg-amber-600 text-white font-bold' : 'text-slate-600 hover:text-slate-900 bg-white border border-slate-200 shadow-sm' ?>">Booked</a>
  </div>
</div>

<?php if ($msg): ?>
  <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2">
    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
    <span><?= htmlspecialchars($msg) ?></span>
  </div>
<?php endif; ?>

<div class="space-y-4">
  <?php if (empty($inquiries)): ?>
    <div class="p-12 text-center text-slate-400 text-sm bg-white border border-slate-200 rounded-3xl shadow-sm">
      No inquiries found under this filter.
    </div>
  <?php else: ?>
    <?php foreach ($inquiries as $inq): ?>
      <div class="p-6 rounded-3xl bg-white border border-slate-200 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
          <div>
            <div class="flex items-center gap-2.5">
              <h3 class="text-base font-bold text-slate-900"><?= htmlspecialchars($inq['name']) ?></h3>
              <span class="text-[10px] px-2.5 py-0.5 rounded-full uppercase tracking-wider font-bold <?= $inq['status'] === 'new' ? 'bg-amber-100 text-amber-800 border border-amber-300' : ($inq['status'] === 'booked' ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-slate-100 text-slate-700') ?>">
                <?= htmlspecialchars($inq['status']) ?>
              </span>
            </div>
            <p class="text-xs text-slate-500 mt-1 flex flex-wrap items-center gap-3">
              <span>Tel: <a href="tel:<?= htmlspecialchars($inq['phone']) ?>" class="text-amber-700 font-bold hover:underline"><?= htmlspecialchars($inq['phone']) ?></a></span> •
              <span>Email: <a href="mailto:<?= htmlspecialchars($inq['email']) ?>" class="text-amber-700 hover:underline"><?= htmlspecialchars($inq['email']) ?></a></span> •
              <span>Received: <?= date('d M Y, h:i A', strtotime($inq['created_at'])) ?></span>
            </p>
          </div>

          <!-- Status Updater -->
          <form method="POST" class="flex items-center gap-2">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="id" value="<?= $inq['id'] ?>">
            <select name="status" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-300 text-xs text-slate-800 font-medium">
              <option value="new" <?= $inq['status'] === 'new' ? 'selected' : '' ?>>Mark New</option>
              <option value="contacted" <?= $inq['status'] === 'contacted' ? 'selected' : '' ?>>Mark Contacted</option>
              <option value="booked" <?= $inq['status'] === 'booked' ? 'selected' : '' ?>>Mark Booked</option>
              <option value="archived" <?= $inq['status'] === 'archived' ? 'selected' : '' ?>>Mark Archived</option>
            </select>
          </form>
        </div>

        <!-- Details Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs bg-slate-50 p-4 rounded-2xl border border-slate-200">
          <div>
            <span class="text-slate-400 uppercase tracking-wider text-[10px] block font-bold">Event Type</span>
            <span class="text-slate-900 font-semibold capitalize"><?= htmlspecialchars($inq['event_type'] ?: 'Not Specified') ?></span>
          </div>
          <div>
            <span class="text-slate-400 uppercase tracking-wider text-[10px] block font-bold">Planned Date</span>
            <span class="text-slate-900 font-semibold"><?= htmlspecialchars($inq['event_date'] ?: 'Flexible') ?></span>
          </div>
          <div>
            <span class="text-slate-400 uppercase tracking-wider text-[10px] block font-bold">Guest Count</span>
            <span class="text-slate-900 font-semibold"><?= htmlspecialchars($inq['guest_count'] ?: 'Undecided') ?></span>
          </div>
          <div>
            <span class="text-slate-400 uppercase tracking-wider text-[10px] block font-bold">Budget Range</span>
            <span class="text-amber-700 font-bold"><?= htmlspecialchars($inq['budget_range'] ?: 'Flexible') ?></span>
          </div>
        </div>

        <?php if (!empty($inq['message'])): ?>
          <div class="text-xs text-slate-700 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
            <strong class="text-slate-500 block text-[11px] uppercase tracking-wider mb-1">Event Vision:</strong>
            “<?= nl2br(htmlspecialchars($inq['message'])) ?>”
          </div>
        <?php endif; ?>

        <div class="flex items-center justify-between pt-2">
          <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $inq['phone']) ?>?text=<?= urlencode('Hello ' . $inq['name'] . ', thank you for reaching out to ARZU EVENT!') ?>" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition shadow-sm">
            <span>Connect on WhatsApp</span>
          </a>

          <form method="POST" onsubmit="return confirm('Delete this consultation request?');" class="inline">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= $inq['id'] ?>">
            <button type="submit" class="text-xs text-slate-400 hover:text-red-600 font-semibold transition">Delete Lead</button>
          </form>
        </div>

      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
