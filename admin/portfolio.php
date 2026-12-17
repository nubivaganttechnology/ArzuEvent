<?php
$pageTitle = 'Manage Gallery Projects';
require_once __DIR__ . '/header.php';

// Handle deletion & redirect flash messages
$msg = '';
if (($_GET['msg'] ?? '') === 'created') {
    $msg = 'New event showcase published successfully.';
} elseif (($_GET['msg'] ?? '') === 'updated') {
    $msg = 'Event showcase updated successfully.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    if ($id) {
        $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        $msg = 'Project successfully deleted.';
    }
}

// Category & format filters (strictly whitelisted)
$catFilter = $_GET['category'] ?? 'all';
if (!in_array($catFilter, ['all', 'corporate', 'wedding', 'social'], true)) {
    $catFilter = 'all';
}
$typeFilter = $_GET['type'] ?? 'all';
if (!in_array($typeFilter, ['all', 'image', 'video'], true)) {
    $typeFilter = 'all';
}

$where = [];
$params = [];
if ($catFilter !== 'all') {
    $where[] = "category = ?";
    $params[] = $catFilter;
}
if ($typeFilter !== 'all') {
    $where[] = "type = ?";
    $params[] = $typeFilter;
}

$sql = "SELECT * FROM projects";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY display_order ASC, id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll();
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="font-serif text-2xl font-bold text-slate-900">Gallery Management</h1>
    <p class="text-xs text-slate-500 mt-1">Manage showcased events, client company associations, photo galleries, and YouTube teaser links.</p>
  </div>
  <a href="portfolio-add.php" class="px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs uppercase tracking-wider transition shadow-sm flex items-center gap-2 self-start sm:self-auto">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
    <span>Add New Project</span>
  </a>
</div>

<?php if ($msg): ?>
  <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2">
    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
    <span><?= htmlspecialchars($msg) ?></span>
  </div>
<?php endif; ?>

<!-- Filter Tabs -->
<div class="flex flex-wrap items-center justify-between gap-3 mb-6 p-3 rounded-2xl bg-white border border-slate-200 shadow-sm">
  <div class="flex flex-wrap items-center gap-1.5 text-xs">
    <span class="text-slate-400 uppercase tracking-wider text-[10px] font-bold px-2">Category:</span>
    <a href="?category=all&type=<?= $typeFilter ?>" class="px-3 py-1.5 rounded-lg <?= $catFilter === 'all' ? 'bg-amber-600 text-white font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">All (<?= $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn() ?>)</a>
    <a href="?category=corporate&type=<?= $typeFilter ?>" class="px-3 py-1.5 rounded-lg <?= $catFilter === 'corporate' ? 'bg-amber-600 text-white font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">Corporate</a>
    <a href="?category=wedding&type=<?= $typeFilter ?>" class="px-3 py-1.5 rounded-lg <?= $catFilter === 'wedding' ? 'bg-amber-600 text-white font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">Weddings</a>
    <a href="?category=social&type=<?= $typeFilter ?>" class="px-3 py-1.5 rounded-lg <?= $catFilter === 'social' ? 'bg-amber-600 text-white font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">Social</a>
  </div>

  <div class="flex items-center gap-1.5 text-xs border-t sm:border-t-0 sm:border-l border-slate-200 pt-2 sm:pt-0 sm:pl-3">
    <span class="text-slate-400 uppercase tracking-wider text-[10px] font-bold px-2">Format:</span>
    <a href="?category=<?= $catFilter ?>&type=all" class="px-2.5 py-1 rounded <?= $typeFilter === 'all' ? 'bg-slate-800 text-white font-bold' : 'text-slate-600 hover:text-slate-900' ?>">All</a>
    <a href="?category=<?= $catFilter ?>&type=image" class="px-2.5 py-1 rounded <?= $typeFilter === 'image' ? 'bg-slate-800 text-white font-bold' : 'text-slate-600 hover:text-slate-900' ?>">Photos</a>
    <a href="?category=<?= $catFilter ?>&type=video" class="px-2.5 py-1 rounded <?= $typeFilter === 'video' ? 'bg-slate-800 text-white font-bold' : 'text-slate-600 hover:text-slate-900' ?>">Video Cinema</a>
  </div>
</div>

<!-- Projects Table -->
<div class="bg-white border border-slate-200 rounded-3xl overflow-hidden shadow-sm">
  <?php if (empty($projects)): ?>
    <div class="py-16 text-center text-slate-400 text-sm">
      No projects found under this filter. <a href="portfolio-add.php" class="text-amber-700 underline ml-1 font-semibold">Create one now</a>.
    </div>
  <?php else: ?>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm text-slate-700">
        <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500 border-b border-slate-200 font-bold">
          <tr>
            <th class="py-4 px-6">Project & Client Name</th>
            <th class="py-4 px-4">Category</th>
            <th class="py-4 px-4">Format</th>
            <th class="py-4 px-4">Venue & Scale</th>
            <th class="py-4 px-4">Featured</th>
            <th class="py-4 px-6 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php foreach ($projects as $p): ?>
            <tr class="hover:bg-slate-50/80 transition">
              <td class="py-4 px-6 flex items-center gap-3.5">
                <div class="relative w-14 h-14 rounded-xl overflow-hidden shrink-0 border border-slate-200 bg-slate-100">
                  <img src="<?= htmlspecialchars($p['cover_image']) ?>" alt="" class="w-full h-full object-cover">
                  <?php if ($p['type'] === 'video'): ?>
                    <span class="absolute inset-0 bg-black/40 flex items-center justify-center text-white">
                      <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M4.5 3.5v13l11-6.5-11-6.5z"/></svg>
                    </span>
                  <?php endif; ?>
                </div>
                <div>
                  <div class="flex items-center gap-2">
                    <h3 class="font-bold text-slate-900 text-sm"><?= htmlspecialchars($p['title']) ?></h3>
                    <?php if (isset($p['is_published']) && intval($p['is_published']) === 0): ?>
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-slate-200 text-slate-700">Draft</span>
                    <?php endif; ?>
                  </div>
                  <div class="flex items-center gap-1.5 text-xs text-amber-700 font-medium mt-0.5">
                    <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    <span>Client: <strong><?= htmlspecialchars($p['client_name'] ?: 'Private Host') ?></strong></span>
                  </div>
                </div>
              </td>
              <td class="py-4 px-4">
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider <?= $p['category'] === 'wedding' ? 'bg-rose-50 text-rose-700 border border-rose-200' : ($p['category'] === 'corporate' ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-amber-50 text-amber-700 border border-amber-200') ?>">
                  <?= htmlspecialchars($p['category']) ?>
                </span>
              </td>
              <td class="py-4 px-4 text-xs">
                <?php if ($p['type'] === 'video'): ?>
                  <span class="inline-flex items-center gap-1 text-red-700 font-bold bg-red-50 px-2 py-0.5 rounded-lg border border-red-200">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M19.615 3.184c-3.604-.246-11.631-.245-15.23 0-3.897.266-4.356 2.62-4.385 8.816.029 6.185.484 8.549 4.385 8.816 3.6.245 11.626.246 15.23 0 3.897-.266 4.356-2.62 4.385-8.816-.029-6.185-.484-8.549-4.385-8.816zm-10.615 12.816v-8l8 3.993-8 4.007z"/></svg>
                    <span><?= htmlspecialchars($p['youtube_id']) ?></span>
                  </span>
                <?php else: ?>
                  <span class="text-slate-600 font-medium">Photo Album</span>
                <?php endif; ?>
              </td>
              <td class="py-4 px-4 text-xs">
                <p class="font-semibold text-slate-800"><?= htmlspecialchars($p['venue']) ?></p>
                <p class="text-[11px] text-slate-500"><?= htmlspecialchars($p['scope']) ?></p>
              </td>
              <td class="py-4 px-4">
                <?php if ($p['featured']): ?>
                  <span class="text-amber-700 font-bold text-xs flex items-center gap-1">
                    <svg class="w-4 h-4 fill-amber-500 text-amber-500" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    <span>Featured</span>
                  </span>
                <?php else: ?>
                  <span class="text-slate-400 text-xs">Standard</span>
                <?php endif; ?>
              </td>
              <td class="py-4 px-6 text-right">
                <div class="inline-flex items-center gap-2">
                  <a href="portfolio-edit.php?id=<?= $p['id'] ?>" class="p-2 rounded-lg bg-slate-100 hover:bg-amber-600 hover:text-white text-slate-700 transition" title="Edit Event Details">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                  </a>
                  <form method="POST" onsubmit="return confirm('Are you sure you want to delete this project?');" class="inline">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                    <button type="submit" class="p-2 rounded-lg bg-slate-100 hover:bg-red-600 hover:text-white text-slate-500 transition" title="Delete">
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
