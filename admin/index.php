<?php
$pageTitle = 'Dashboard Overview';
require_once __DIR__ . '/header.php';

// Fetch stats
$totalProjects = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
$corpProjects = $pdo->query("SELECT COUNT(*) FROM projects WHERE category = 'corporate'")->fetchColumn();
$weddingProjects = $pdo->query("SELECT COUNT(*) FROM projects WHERE category = 'wedding'")->fetchColumn();
$socialProjects = $pdo->query("SELECT COUNT(*) FROM projects WHERE category = 'social'")->fetchColumn();

$videoProjects = $pdo->query("SELECT COUNT(*) FROM projects WHERE type = 'video'")->fetchColumn();
$totalReviews = $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
$avgRating = $pdo->query("SELECT AVG(stars) FROM reviews")->fetchColumn() ?: 5.0;

$totalBrands = $pdo->query("SELECT COUNT(*) FROM brands")->fetchColumn();
$totalInquiries = $pdo->query("SELECT COUNT(*) FROM inquiries")->fetchColumn();
$newInquiries = $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")->fetchColumn();

// Fetch recent inquiries
$recentInquiries = $pdo->query("SELECT * FROM inquiries ORDER BY id DESC LIMIT 5")->fetchAll();
// Fetch recent projects
$recentProjects = $pdo->query("SELECT * FROM projects ORDER BY id DESC LIMIT 4")->fetchAll();
?>

<!-- Welcome Banner (Clean Dashboard Card) -->
<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4 p-6 sm:p-8 rounded-3xl bg-white border border-slate-200 shadow-sm">
  <div>
    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-bold uppercase tracking-wider mb-2">
      <svg class="w-3.5 h-3.5 text-amber-600" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
      <span>Operational Control</span>
    </div>
    <h1 class="font-serif text-2xl sm:text-3xl font-bold text-slate-900">Event Operations Dashboard</h1>
    <p class="text-sm text-slate-500 mt-1">Manage showcased portfolios, client brand associations, verified star ratings, and incoming consultations.</p>
  </div>
  <div class="flex items-center gap-3">
    <a href="portfolio-add.php" class="px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs uppercase tracking-wider transition shadow-sm flex items-center gap-2">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
      <span>Publish Event</span>
    </a>
    <a href="website.php" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs uppercase tracking-wider transition shadow-sm flex items-center gap-2">
      <span>Website CMS</span>
    </a>
    <a href="reviews.php?action=new" class="px-5 py-2.5 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-800 font-bold text-xs uppercase tracking-wider transition border border-slate-300 flex items-center gap-2">
      <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
      <span>Add Review</span>
    </a>
  </div>
</div>

<!-- Stats Metric Cards (Clean Dashboard Grid) -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-8">
  
  <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-sm">
    <div class="flex items-center justify-between mb-2">
      <span class="text-xs uppercase tracking-wider text-slate-500 font-bold">Total Showcases</span>
      <span class="p-2.5 rounded-xl bg-amber-50 text-amber-700">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
      </span>
    </div>
    <div class="font-serif text-3xl font-bold text-slate-900"><?= $totalProjects ?></div>
    <div class="text-xs text-slate-500 mt-2 flex items-center gap-2">
      <span><?= $weddingProjects ?> Weddings</span> • 
      <span><?= $corpProjects ?> Corp</span> • 
      <span><?= $socialProjects ?> Social</span>
    </div>
  </div>

  <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-sm">
    <div class="flex items-center justify-between mb-2">
      <span class="text-xs uppercase tracking-wider text-slate-500 font-bold">4K Cinema Reels</span>
      <span class="p-2.5 rounded-xl bg-red-50 text-red-600">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
      </span>
    </div>
    <div class="font-serif text-3xl font-bold text-slate-900"><?= $videoProjects ?></div>
    <div class="text-xs text-slate-500 mt-2">YouTube 4K Event Films Connected</div>
  </div>

  <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-sm">
    <div class="flex items-center justify-between mb-2">
      <span class="text-xs uppercase tracking-wider text-slate-500 font-bold">Verified Reviews</span>
      <span class="p-2.5 rounded-xl bg-emerald-50 text-emerald-700">
        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
      </span>
    </div>
    <div class="font-serif text-3xl font-bold text-slate-900"><?= $totalReviews ?></div>
    <div class="text-xs text-slate-500 mt-2">Avg Rating: <strong class="text-amber-600 font-bold"><?= number_format($avgRating, 1) ?> / 5.0 ★</strong></div>
  </div>

  <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-sm">
    <div class="flex items-center justify-between mb-2">
      <span class="text-xs uppercase tracking-wider text-slate-500 font-bold">Consultation Leads</span>
      <span class="p-2.5 rounded-xl bg-blue-50 text-blue-600">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
      </span>
    </div>
    <div class="font-serif text-3xl font-bold text-slate-900"><?= $totalInquiries ?></div>
    <div class="text-xs text-amber-700 mt-2 font-bold"><?= $newInquiries ?> New Needs Attention</div>
  </div>

</div>

<!-- Content Row: Recent Inquiries & Recent Projects -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
  
  <!-- Left: Recent Inquiries -->
  <div class="lg:col-span-7 bg-white border border-slate-200 rounded-3xl p-6 sm:p-7 shadow-sm">
    <div class="flex items-center justify-between mb-6">
      <div>
        <h2 class="font-serif text-lg font-bold text-slate-900">Recent Consultation Requests</h2>
        <p class="text-xs text-slate-500">Inbound inquiries submitted from the website</p>
      </div>
      <a href="inquiries.php" class="text-xs text-amber-700 font-bold hover:underline">View All &rarr;</a>
    </div>

    <?php if (empty($recentInquiries)): ?>
      <p class="text-xs text-slate-400 py-8 text-center">No consultation inquiries received yet.</p>
    <?php else: ?>
      <div class="space-y-3">
        <?php foreach ($recentInquiries as $inq): ?>
          <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 hover:border-slate-300 transition flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
              <div class="flex items-center gap-2">
                <span class="font-bold text-slate-900 text-sm"><?= htmlspecialchars($inq['name']) ?></span>
                <span class="text-[10px] px-2 py-0.5 rounded-full <?= $inq['status'] === 'new' ? 'bg-amber-100 text-amber-800 border border-amber-300 font-bold' : 'bg-slate-200 text-slate-700' ?>">
                  <?= strtoupper($inq['status']) ?>
                </span>
              </div>
              <div class="text-xs text-slate-600 mt-1 flex flex-wrap items-center gap-2">
                <span><?= htmlspecialchars($inq['phone']) ?></span> • 
                <span><?= htmlspecialchars($inq['event_type']) ?></span> • 
                <span class="text-amber-700 font-medium"><?= htmlspecialchars($inq['budget_range'] ?: 'Budget not set') ?></span>
              </div>
            </div>
            <div class="text-right sm:text-right shrink-0">
              <span class="text-[11px] text-slate-400 font-medium"><?= date('M d, H:i', strtotime($inq['created_at'])) ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Right: Recent Published Projects -->
  <div class="lg:col-span-5 bg-white border border-slate-200 rounded-3xl p-6 sm:p-7 shadow-sm">
    <div class="flex items-center justify-between mb-6">
      <div>
        <h2 class="font-serif text-lg font-bold text-slate-900">Recent Event Projects</h2>
        <p class="text-xs text-slate-500">Live portfolio showcases</p>
      </div>
      <a href="portfolio.php" class="text-xs text-amber-700 font-bold hover:underline">Manage All &rarr;</a>
    </div>

    <div class="space-y-3">
      <?php foreach ($recentProjects as $p): ?>
        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 flex items-center gap-3">
          <img src="<?= htmlspecialchars($p['cover_image']) ?>" alt="" class="w-14 h-14 rounded-xl object-cover shrink-0 border border-slate-200">
          <div class="min-w-0 flex-1">
            <h4 class="text-sm font-bold text-slate-900 truncate"><?= htmlspecialchars($p['title']) ?></h4>
            <p class="text-xs text-amber-700 font-medium truncate">Client: <?= htmlspecialchars($p['client_name']) ?></p>
            <p class="text-[11px] text-slate-500 truncate"><?= htmlspecialchars($p['venue']) ?></p>
          </div>
          <a href="portfolio-edit.php?id=<?= $p['id'] ?>" class="p-2 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
