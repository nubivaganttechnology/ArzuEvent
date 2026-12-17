<?php
require_once __DIR__ . '/auth_check.php';
require_once dirname(__DIR__) . '/api/config.php';
require_once dirname(__DIR__) . '/api/db.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$pdo = getDbConnection();

$newInquiriesCount = $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")->fetchColumn();
$rawCompany = $pdo->query("SELECT content_value FROM website_content WHERE content_key = 'company_info'")->fetchColumn();
$adminCompany = json_decode($rawCompany ?: '{}', true) ?: [];
$companyLogo = !empty($adminCompany['logo']) ? $adminCompany['logo'] : '/assets/logo.jpg';
$companyName = !empty($adminCompany['name']) ? $adminCompany['name'] : 'ARZU EVENT';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $pageTitle ?? 'Admin Dashboard' ?> • <?= htmlspecialchars($companyName) ?></title>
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
<body class="bg-[#F8FAFC] text-slate-800 min-h-screen flex flex-col antialiased">
  
  <header class="bg-white border-b border-slate-200 sticky top-0 z-40 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-16">
        
        <div class="flex items-center gap-3">
          <a href="index.php" class="flex items-center gap-3">
            <?php if (!empty($companyLogo)): ?>
              <img src="<?= htmlspecialchars($companyLogo) ?>" alt="<?= htmlspecialchars($companyName) ?>" style="height:40px;width:auto;max-width:120px;object-fit:contain;flex-shrink:0;" class="h-10 w-auto max-w-[120px] rounded-xl object-contain bg-white border border-slate-200 p-0.5 shadow-sm">
            <?php else: ?>
              <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-amber-600 to-amber-500 text-white flex items-center justify-center font-serif font-bold text-base shadow-sm">
                A
              </div>
            <?php endif; ?>
            <div>
              <span class="font-serif text-lg font-bold text-slate-900 tracking-wide block leading-none"><?= htmlspecialchars($companyName) ?></span>
              <span class="text-[10px] uppercase tracking-widest text-amber-700 font-bold block mt-1">Management Dashboard</span>
            </div>
          </a>
        </div>

        <nav class="hidden md:flex items-center gap-1">
          <a href="index.php" class="px-3.5 py-2 rounded-xl text-xs font-bold tracking-wider uppercase transition <?= $currentPage === 'index.php' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
            Dashboard
          </a>
          <a href="portfolio.php" class="px-3.5 py-2 rounded-xl text-xs font-bold tracking-wider uppercase transition <?= in_array($currentPage, ['portfolio.php', 'portfolio-add.php', 'portfolio-edit.php']) ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
            Gallery
          </a>
          <a href="portfolio-add.php" class="px-3 py-1.5 rounded-xl text-xs font-bold tracking-wider uppercase transition bg-amber-600 hover:bg-amber-700 text-white flex items-center gap-1.5 ml-1 shadow-sm">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span>Add Event</span>
          </a>
          <a href="reviews.php" class="px-3.5 py-2 rounded-xl text-xs font-bold tracking-wider uppercase transition <?= $currentPage === 'reviews.php' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
            Reviews
          </a>
          <a href="brands.php" class="px-3.5 py-2 rounded-xl text-xs font-bold tracking-wider uppercase transition <?= $currentPage === 'brands.php' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
            Clients & Brands
          </a>
          <a href="website.php" class="px-3.5 py-2 rounded-xl text-xs font-bold tracking-wider uppercase transition <?= $currentPage === 'website.php' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
            Website CMS
          </a>
          <a href="inquiries.php" class="relative px-3.5 py-2 rounded-xl text-xs font-bold tracking-wider uppercase transition <?= $currentPage === 'inquiries.php' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
            <span>Leads</span>
            <?php if ($newInquiriesCount > 0): ?>
              <span class="inline-flex items-center justify-center px-1.5 py-0.5 text-[10px] font-bold leading-none text-white bg-red-500 rounded-full ml-1">
                <?= $newInquiriesCount ?>
              </span>
            <?php endif; ?>
          </a>
        </nav>

        <div class="flex items-center gap-3">
          <a href="/" target="_blank" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold transition">
            <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
            <span>Live Site</span>
          </a>

          <div class="flex items-center gap-2 border-l border-slate-200 pl-3">
            <a href="account.php" title="Account &amp; Password Settings" class="flex items-center gap-2 px-2 py-1 rounded-xl hover:bg-slate-100 transition <?= $currentPage === 'account.php' ? 'bg-amber-50 border border-amber-200' : '' ?>">
              <div class="w-8 h-8 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-700 text-xs font-bold">
                <?= strtoupper(substr($_SESSION['admin_user'] ?? 'A', 0, 1)) ?>
              </div>
              <span class="text-xs text-slate-700 font-semibold hidden lg:inline"><?= htmlspecialchars($_SESSION['admin_user'] ?? 'Staff') ?></span>
            </a>
            <a href="logout.php" title="Sign Out" class="p-2 rounded-xl text-slate-400 hover:text-red-600 hover:bg-red-50 transition">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            </a>
          </div>
        </div>

      </div>
    </div>

    <div class="md:hidden border-t border-slate-200 px-4 py-2 flex items-center justify-around text-[11px] font-bold uppercase tracking-wider text-slate-600 bg-slate-50">
      <a href="index.php" class="<?= $currentPage === 'index.php' ? 'text-amber-700' : '' ?>">Dashboard</a>
      <a href="portfolio.php" class="<?= in_array($currentPage, ['portfolio.php', 'portfolio-add.php', 'portfolio-edit.php']) ? 'text-amber-700' : '' ?>">Gallery</a>
      <a href="reviews.php" class="<?= $currentPage === 'reviews.php' ? 'text-amber-700' : '' ?>">Reviews</a>
      <a href="brands.php" class="<?= $currentPage === 'brands.php' ? 'text-amber-700' : '' ?>">Brands</a>
      <a href="website.php" class="<?= $currentPage === 'website.php' ? 'text-amber-700' : '' ?>">CMS</a>
      <a href="inquiries.php" class="<?= $currentPage === 'inquiries.php' ? 'text-amber-700' : '' ?>">Leads (<?= $newInquiriesCount ?>)</a>
    </div>
  </header>

  <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
