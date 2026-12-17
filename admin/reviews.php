<?php
$pageTitle = 'Manage Client Reviews & Star Ratings';
require_once __DIR__ . '/header.php';

$msg = '';
$error = '';

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    if ($id) {
        $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
        $stmt->execute([$id]);
        $msg = 'Review deleted successfully.';
    }
}

// Handle create or update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && in_array($_POST['action'], ['create', 'update'])) {
    $client_name = trim($_POST['client_name'] ?? '');
    $company_or_role = trim($_POST['company_or_role'] ?? '');
    $event_title = trim($_POST['event_title'] ?? '');
    $stars = max(1, min(5, intval($_POST['stars'] ?? 5)));
    $review_text = trim($_POST['review_text'] ?? '');
    $avatar_url = sanitizeSafeUrl(strval($_POST['avatar_url'] ?? ''));
    $verified = !empty($_POST['verified']) ? 1 : 0;

    if (empty($client_name) || empty($review_text)) {
        $error = 'Client name and review content are required.';
    } else {
        if ($_POST['action'] === 'update' && !empty($_POST['id'])) {
            $id = intval($_POST['id']);
            $stmt = $pdo->prepare("UPDATE reviews SET
                client_name = ?, company_or_role = ?, event_title = ?, stars = ?,
                review_text = ?, avatar_url = ?, verified = ? WHERE id = ?");
            $stmt->execute([$client_name, $company_or_role, $event_title, $stars, $review_text, $avatar_url, $verified, $id]);
            $msg = 'Review updated successfully.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO reviews (
                client_name, company_or_role, event_title, stars, review_text, avatar_url, verified
            ) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$client_name, $company_or_role, $event_title, $stars, $review_text, $avatar_url, $verified]);
            $msg = 'New client review published.';
        }
    }
}

$reviews = $pdo->query("SELECT * FROM reviews ORDER BY display_order ASC, id DESC")->fetchAll();
$editingReview = null;
if (isset($_GET['edit'])) {
    $editId = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM reviews WHERE id = ?");
    $stmt->execute([$editId]);
    $editingReview = $stmt->fetch();
}
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
  <div>
    <h1 class="font-serif text-2xl font-bold text-slate-900">Client Reviews &amp; Star Marks</h1>
    <p class="text-xs text-slate-500 mt-1">Publish verified client testimonials with star ratings, designations, and event links.</p>
  </div>
</div>

<?php if ($msg): ?>
  <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2">
    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
    <span><?= htmlspecialchars($msg) ?></span>
  </div>
<?php endif; ?>

<?php if ($error): ?>
  <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs flex items-center gap-2">
    <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    <span><?= htmlspecialchars($error) ?></span>
  </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
  
  <!-- Left Column: Add / Edit Form -->
  <div class="lg:col-span-5 bg-white border border-slate-200 rounded-3xl p-6 sm:p-7 shadow-sm">
    <h2 class="font-serif text-lg font-bold text-slate-900 mb-4">
      <?= $editingReview ? 'Edit Review #' . $editingReview['id'] : 'Add Client Review' ?>
    </h2>

    <form method="POST" class="space-y-4">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
      <input type="hidden" name="action" value="<?= $editingReview ? 'update' : 'create' ?>">
      <?php if ($editingReview): ?>
        <input type="hidden" name="id" value="<?= $editingReview['id'] ?>">
      <?php endif; ?>

      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1">Client / Reviewer Name *</label>
        <input type="text" name="client_name" required value="<?= htmlspecialchars($editingReview['client_name'] ?? '') ?>" placeholder="e.g. Sunil &amp; Sunita Mittal" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
      </div>

      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1">Designation / Role / Company</label>
        <input type="text" name="company_or_role" value="<?= htmlspecialchars($editingReview['company_or_role'] ?? '') ?>" placeholder="e.g. VP Global Marketing, TechNext Corp" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
      </div>

      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1">Event Reference</label>
        <input type="text" name="event_title" value="<?= htmlspecialchars($editingReview['event_title'] ?? '') ?>" placeholder="e.g. 3-Day Royal Wedding, Udaipur" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
      </div>

      <!-- Star Marks (1 to 5) -->
      <div>
        <label class="block text-xs uppercase tracking-wider text-amber-800 font-bold mb-1">Star Rating (1 to 5 Stars) *</label>
        <select name="stars" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-amber-600 text-sm font-bold">
          <?php $currentStars = intval($editingReview['stars'] ?? 5); ?>
          <option value="5" <?= $currentStars === 5 ? 'selected' : '' ?>>★★★★★ (5 Stars - Exceptional Excellence)</option>
          <option value="4" <?= $currentStars === 4 ? 'selected' : '' ?>>★★★★☆ (4 Stars - Highly Commended)</option>
          <option value="3" <?= $currentStars === 3 ? 'selected' : '' ?>>★★★☆☆ (3 Stars - Good)</option>
          <option value="2" <?= $currentStars === 2 ? 'selected' : '' ?>>★★☆☆☆ (2 Stars)</option>
          <option value="1" <?= $currentStars === 1 ? 'selected' : '' ?>>★☆☆☆☆ (1 Star)</option>
        </select>
      </div>

      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1">Review Content *</label>
        <textarea name="review_text" rows="4" required placeholder="Write the client's detailed feedback on how ARZU EVENT executed their vision..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm resize-none"><?= htmlspecialchars($editingReview['review_text'] ?? '') ?></textarea>
      </div>

      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1">Client Avatar / Photo URL</label>
        <input type="text" name="avatar_url" value="<?= htmlspecialchars($editingReview['avatar_url'] ?? '') ?>" placeholder="https://... or /uploads/..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-xs">
      </div>

      <div class="pt-2">
        <label class="flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
          <input type="checkbox" name="verified" value="1" <?= (!isset($editingReview) || $editingReview['verified']) ? 'checked' : '' ?> class="w-4 h-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500">
          <span>Display Verified Client Badge</span>
        </label>
      </div>

      <div class="pt-4 flex items-center gap-3">
        <?php if ($editingReview): ?>
          <a href="reviews.php" class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-xs font-bold uppercase hover:bg-slate-100 transition">Cancel</a>
        <?php endif; ?>
        <button type="submit" class="flex-1 py-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold uppercase tracking-wider transition shadow-sm">
          <?= $editingReview ? 'Update Review' : 'Publish Review' ?>
        </button>
      </div>
    </form>
  </div>

  <!-- Right Column: Existing Reviews List -->
  <div class="lg:col-span-7 space-y-4">
    <?php foreach ($reviews as $rev): ?>
      <div class="p-6 rounded-3xl bg-white border border-slate-200 shadow-sm space-y-3">
        <div class="flex items-start justify-between gap-4">
          <div class="flex items-center gap-3">
            <img src="<?= htmlspecialchars($rev['avatar_url'] ?: 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=150&q=80') ?>" alt="" class="w-12 h-12 rounded-full object-cover border border-amber-300">
            <div>
              <div class="flex items-center gap-2">
                <h3 class="font-bold text-slate-900 text-sm"><?= htmlspecialchars($rev['client_name']) ?></h3>
                <?php if ($rev['verified']): ?>
                  <span class="text-[10px] bg-emerald-50 border border-emerald-200 text-emerald-800 px-2 py-0.5 rounded-full font-bold">✓ Verified</span>
                <?php endif; ?>
              </div>
              <p class="text-xs text-amber-700 font-medium"><?= htmlspecialchars($rev['company_or_role'] ?: 'Client') ?></p>
            </div>
          </div>

          <!-- Stars Display -->
          <div class="flex items-center text-amber-500 text-sm">
            <?= str_repeat('★', intval($rev['stars'])) ?><span class="text-slate-300"><?= str_repeat('★', 5 - intval($rev['stars'])) ?></span>
          </div>
        </div>

        <p class="text-xs text-slate-700 leading-relaxed italic bg-slate-50 p-3.5 rounded-xl border border-slate-200">
          “<?= htmlspecialchars($rev['review_text']) ?>”
        </p>

        <?php if ($rev['event_title']): ?>
          <p class="text-[11px] text-slate-500">Event: <strong class="text-slate-700"><?= htmlspecialchars($rev['event_title']) ?></strong></p>
        <?php endif; ?>

        <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
          <a href="?edit=<?= $rev['id'] ?>" class="text-xs text-amber-700 font-bold hover:underline">Edit</a>
          <form method="POST" onsubmit="return confirm('Delete this review?');" class="inline">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= $rev['id'] ?>">
            <button type="submit" class="text-xs text-red-600 font-semibold hover:underline">Delete</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
