<?php
$pageTitle = 'Corporate Clients & Partners';
require_once __DIR__ . '/header.php';

$msg = '';
$error = '';
$editBrand = null;

if (isset($_GET['edit'])) {
    $editId = intval($_GET['edit']);
    if ($editId > 0) {
        $stEdit = $pdo->prepare("SELECT * FROM brands WHERE id = ?");
        $stEdit->execute([$editId]);
        $editBrand = $stEdit->fetch() ?: null;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create' || $_POST['action'] === 'update') {
        $id = intval($_POST['id'] ?? 0);
        $brand_name = trim($_POST['brand_name'] ?? '');
        $logo_url = sanitizeSafeUrl(strval($_POST['logo_url'] ?? ''));
        $category = trim($_POST['category'] ?? 'Corporate Client');

        // Handle local file upload (verified raster image only, auto-shrunk to <=2MB, no SVG XSS)
        if (isset($_FILES['logo_file']) && ($_FILES['logo_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['logo_file']['error'] !== UPLOAD_ERR_OK) {
                $error = 'Logo upload failed (file may exceed server upload limit).';
            } else {
                $savedName = validateAndSaveImageUpload($_FILES['logo_file'], UPLOAD_DIR . 'brands/', 'brand');
                if ($savedName !== null) {
                    $logo_url = UPLOAD_URL . 'brands/' . $savedName;
                } else {
                    $error = 'Invalid logo image. Only JPG, PNG, WEBP, or GIF files are allowed.';
                }
            }
        }

        if (empty($error) && empty($brand_name)) {
            $error = 'Company / Brand Name is required.';
        }

        if (empty($error) && !empty($brand_name)) {
            if ($_POST['action'] === 'update' && $id > 0) {
                if (empty($logo_url)) {
                    $stPrev = $pdo->prepare("SELECT logo_url FROM brands WHERE id = ?");
                    $stPrev->execute([$id]);
                    $logo_url = $stPrev->fetchColumn() ?: '';
                }
                $stmt = $pdo->prepare("UPDATE brands SET brand_name = ?, logo_url = ?, category = ? WHERE id = ?");
                $stmt->execute([$brand_name, $logo_url, $category, $id]);
                $msg = 'Company details updated successfully.';
                $editBrand = null;
            } else {
                $maxOrder = intval($pdo->query("SELECT COALESCE(MAX(display_order), 0) FROM brands")->fetchColumn());
                $stmt = $pdo->prepare("INSERT INTO brands (brand_name, logo_url, category, display_order) VALUES (?, ?, ?, ?)");
                $stmt->execute([$brand_name, $logo_url, $category, $maxOrder + 1]);
                $msg = 'Company brand added successfully.';
            }
        }
    } elseif ($_POST['action'] === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM brands WHERE id = ?");
        $stmt->execute([$id]);
        $msg = 'Brand removed.';
    }
}

$brands = $pdo->query("SELECT * FROM brands ORDER BY display_order ASC, id ASC")->fetchAll();
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
  <div>
    <h1 class="font-serif text-2xl font-bold text-slate-900">Clients &amp; Corporate Logos</h1>
    <p class="text-xs text-slate-500 mt-1">Manage enterprise companies, logos, and partners displayed across the website and billing software.</p>
  </div>
  <?php if ($editBrand): ?>
    <a href="brands.php" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
      Cancel Edit / Add New
    </a>
  <?php endif; ?>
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

  <!-- Add / Edit Brand Form -->
  <div class="lg:col-span-5 bg-white border border-slate-200 rounded-3xl p-6 sm:p-7 shadow-sm">
    <h2 class="font-serif text-lg font-bold text-slate-900 mb-4">
      <?= $editBrand ? 'Edit Company Details' : 'Add Company / Client Logo' ?>
    </h2>
    <form method="POST" action="brands.php" enctype="multipart/form-data" class="space-y-4">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
      <input type="hidden" name="action" value="<?= $editBrand ? 'update' : 'create' ?>">
      <?php if ($editBrand): ?>
        <input type="hidden" name="id" value="<?= intval($editBrand['id']) ?>">
      <?php endif; ?>

      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1">Company / Brand Name *</label>
        <input type="text" name="brand_name" required value="<?= htmlspecialchars($editBrand['brand_name'] ?? '') ?>" placeholder="e.g. Tata Steel, ACC, Samsung" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
      </div>

      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1">Category</label>
        <?php $selCat = $editBrand['category'] ?? 'Corporate Client'; ?>
        <select name="category" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm font-medium">
          <option value="Corporate Client" <?= $selCat === 'Corporate Client' ? 'selected' : '' ?>>Corporate Client</option>
          <option value="Luxury Venue Partner" <?= $selCat === 'Luxury Venue Partner' ? 'selected' : '' ?>>Luxury Venue Partner</option>
          <option value="Royal Family / HNI" <?= $selCat === 'Royal Family / HNI' ? 'selected' : '' ?>>Royal Family / HNI</option>
          <option value="Celebrity &amp; Artist Partner" <?= $selCat === 'Celebrity & Artist Partner' ? 'selected' : '' ?>>Celebrity &amp; Artist Partner</option>
        </select>
      </div>

      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1">Upload Logo File (JPG / PNG / WEBP / GIF)</label>
        <input type="file" name="logo_file" accept="image/jpeg,image/png,image/webp,image/gif" class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-amber-600 file:text-white hover:file:bg-amber-700">
      </div>

      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1">Or Logo URL / Path</label>
        <input type="text" name="logo_url" value="<?= htmlspecialchars($editBrand['logo_url'] ?? '') ?>" placeholder="/uploads/brands/logo.png or https://..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-xs">
      </div>

      <button type="submit" class="w-full py-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold uppercase tracking-wider transition shadow-sm mt-2">
        <?= $editBrand ? 'Save Updated Company' : 'Add Company to Portfolio' ?>
      </button>
    </form>
  </div>

  <!-- Brands Grid -->
  <div class="lg:col-span-7">
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
      <?php foreach ($brands as $b): ?>
        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-sm flex flex-col items-center text-center justify-between gap-3 group relative">
          <div class="h-14 w-full flex items-center justify-center p-2 bg-slate-50 rounded-xl border border-slate-200">
            <img src="<?= htmlspecialchars($b['logo_url']) ?>" alt="<?= htmlspecialchars($b['brand_name']) ?>" class="max-h-10 max-w-full object-contain transition-all opacity-90 hover:opacity-100">
          </div>
          <div>
            <h4 class="font-bold text-slate-900 text-xs truncate max-w-[140px]"><?= htmlspecialchars($b['brand_name']) ?></h4>
            <span class="text-[10px] text-amber-700 font-semibold block mt-0.5"><?= htmlspecialchars($b['category']) ?></span>
          </div>
          <div class="flex items-center gap-3 mt-1">
            <a href="brands.php?edit=<?= intval($b['id']) ?>" class="text-[10px] text-blue-600 hover:text-blue-700 uppercase tracking-wider font-semibold">Edit</a>
            <form method="POST" action="brands.php" onsubmit="return confirm('Remove this company logo?');">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= intval($b['id']) ?>">
              <button type="submit" class="text-[10px] text-red-600 hover:text-red-700 uppercase tracking-wider font-semibold">Remove</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
