<?php
require_once __DIR__ . '/auth_check.php';
require_once dirname(__DIR__) . '/api/config.php';
require_once dirname(__DIR__) . '/api/db.php';

$pdo = getDbConnection();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    @set_time_limit(120);
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'corporate');
    if (!in_array($category, ['corporate', 'wedding', 'social'], true)) {
        $category = 'corporate';
    }
    $type = trim($_POST['type'] ?? 'image');
    if (!in_array($type, ['image', 'video'], true)) {
        $type = 'image';
    }
    $client_name = trim($_POST['client_name'] ?? '');
    $client_logo = sanitizeSafeUrl(strval($_POST['client_logo'] ?? ''));
    $venue = trim($_POST['venue'] ?? '');
    $scope = trim($_POST['scope'] ?? '');
    $servicesRaw = trim($_POST['services_delivered'] ?? '');
    $services_delivered = json_encode(array_values(array_filter(array_map('trim', explode(',', $servicesRaw)))));

    // Cover image
    $cover_image = sanitizeSafeUrl(strval($_POST['cover_image_url'] ?? ''));
    if (isset($_FILES['cover_file']) && ($_FILES['cover_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['cover_file']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Cover image upload failed (file may exceed server upload limit).';
        } else {
            $savedCover = validateAndSaveImageUpload($_FILES['cover_file'], UPLOAD_DIR, 'arzu_cover');
            if ($savedCover !== null) {
                $cover_image = UPLOAD_URL . $savedCover;
            } else {
                $error = 'Invalid cover image. Only JPG, PNG, WEBP, or GIF files are allowed (oversized files are auto-shrunk up to 50MB).';
            }
        }
    }

    // Gallery images
    $rawGalleryUrls = trim($_POST['gallery_images_urls'] ?? '');
    $newUrls = [];
    if (!empty($rawGalleryUrls)) {
        $lines = explode("\n", $rawGalleryUrls);
        foreach ($lines as $line) {
            $l = sanitizeSafeUrl(trim($line));
            if (!empty($l)) {
                $newUrls[] = $l;
            }
        }
    }
    if (isset($_FILES['gallery_files']) && is_array($_FILES['gallery_files']['name'] ?? null)) {
        $files = $_FILES['gallery_files'];
        $count = count($files['name']);
        for ($i = 0; $i < $count; $i++) {
            $fileError = $files['error'][$i] ?? UPLOAD_ERR_NO_FILE;
            if ($fileError === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($fileError !== UPLOAD_ERR_OK) {
                $error = $error ?: 'One or more gallery images failed to upload (file may exceed server upload limit).';
                continue;
            }
            $singleFile = [
                'name'     => $files['name'][$i] ?? '',
                'type'     => $files['type'][$i] ?? '',
                'tmp_name' => $files['tmp_name'][$i] ?? '',
                'error'    => $fileError,
                'size'     => $files['size'][$i] ?? 0,
            ];
            $savedGal = validateAndSaveImageUpload($singleFile, UPLOAD_DIR, 'arzu_gal_' . $i);
            if ($savedGal !== null) {
                $newUrls[] = UPLOAD_URL . $savedGal;
            } else {
                $error = $error ?: 'Invalid gallery image. Only JPG, PNG, WEBP, or GIF files are allowed (oversized files are auto-shrunk up to 50MB).';
            }
        }
    }
    $gallery_images = json_encode(array_values(array_unique(array_filter($newUrls))));

    $youtube_id = extractYouTubeId(trim($_POST['youtube_url'] ?? ''));
    if ($type === 'video' && empty($cover_image) && !empty($youtube_id)) {
        $cover_image = 'https://img.youtube.com/vi/' . $youtube_id . '/hqdefault.jpg';
    }
    $featured = !empty($_POST['featured']) ? 1 : 0;
    $display_order = intval($_POST['display_order'] ?? 0);

    if (!empty($error)) {
        // Keep upload validation error
    } elseif (empty($title) || empty($client_name)) {
        $error = 'Event Title and Client / Company Name are required.';
    } elseif (empty($cover_image)) {
        $error = 'Please upload a cover photo or provide a Cover Photo URL (or valid YouTube link for video).';
    } else {
        $stmt = $pdo->prepare("INSERT INTO projects (
            title, category, type, client_name, client_logo, venue, scope,
            services_delivered, cover_image, gallery_images, youtube_id, featured, display_order
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $title, $category, $type, $client_name, $client_logo, $venue, $scope,
            $services_delivered, $cover_image, $gallery_images, $youtube_id, $featured, $display_order
        ]);
        header('Location: portfolio.php?msg=created');
        exit();
    }
}

$pageTitle = 'Add Event Showcase';
require_once __DIR__ . '/header.php';
?>

<div class="max-w-4xl mx-auto">

  <div class="flex items-center justify-between mb-8">
    <div>
      <a href="portfolio.php" class="text-xs text-amber-700 font-bold hover:underline flex items-center gap-1 mb-1">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        <span>Back to All Projects</span>
      </a>
      <h1 class="font-serif text-2xl font-bold text-slate-900">Publish New Event Showcase</h1>
    </div>
  </div>

  <?php if ($error): ?>
    <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs flex items-center gap-2">
      <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
      <span><?= htmlspecialchars($error) ?></span>
    </div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data" class="space-y-6">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">

    <div class="p-6 sm:p-8 rounded-3xl bg-white border border-slate-200 shadow-sm space-y-4">
      <h3 class="text-xs uppercase tracking-wider text-amber-800 font-bold border-b border-slate-200 pb-3">Event Specifications</h3>

      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Event Title *</label>
        <input type="text" name="title" required value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" placeholder="e.g. Royal Palace Wedding • Udaipur" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Category *</label>
          <select name="category" required class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm font-medium">
            <option value="corporate" <?= (($_POST['category'] ?? '') === 'corporate') ? 'selected' : '' ?>>Corporate Event &amp; Summit</option>
            <option value="wedding" <?= (($_POST['category'] ?? '') === 'wedding') ? 'selected' : '' ?>>Luxury Destination Wedding</option>
            <option value="social" <?= (($_POST['category'] ?? '') === 'social') ? 'selected' : '' ?>>Private &amp; Social Celebration</option>
          </select>
        </div>

        <div>
          <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Display Format *</label>
          <select name="type" required class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm font-medium">
            <option value="image" <?= (($_POST['type'] ?? '') === 'image') ? 'selected' : '' ?>>Photo Gallery Album</option>
            <option value="video" <?= (($_POST['type'] ?? '') === 'video') ? 'selected' : '' ?>>Cinematic Video Teaser (YouTube)</option>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
        <div>
          <label class="block text-xs uppercase tracking-wider text-amber-800 font-bold mb-1.5">
            Client / Company Name * <span class="text-slate-500 font-normal">(With Whom You Worked)</span>
          </label>
          <input type="text" name="client_name" required value="<?= htmlspecialchars($_POST['client_name'] ?? '') ?>" placeholder="e.g. Tata Steel / Mittal Family" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
        </div>

        <div>
          <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Client Logo URL</label>
          <input type="text" name="client_logo" value="<?= htmlspecialchars($_POST['client_logo'] ?? '') ?>" placeholder="https://... or /uploads/brands/..." class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Venue</label>
          <input type="text" name="venue" value="<?= htmlspecialchars($_POST['venue'] ?? '') ?>" placeholder="e.g. Taj Bengal, Kolkata" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
        </div>

        <div>
          <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Scope &amp; Scale</label>
          <input type="text" name="scope" value="<?= htmlspecialchars($_POST['scope'] ?? '') ?>" placeholder="e.g. 800 Guests • 2-Day Production" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
        </div>
      </div>

      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Services Delivered (Comma-separated)</label>
        <input type="text" name="services_delivered" value="<?= htmlspecialchars($_POST['services_delivered'] ?? '') ?>" placeholder="Stage Design, Hospitality, Sound & Lighting, Show Calling" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
      </div>
    </div>

    <div class="p-6 sm:p-8 rounded-3xl bg-white border border-slate-200 shadow-sm space-y-4">
      <h3 class="text-xs uppercase tracking-wider text-amber-800 font-bold border-b border-slate-200 pb-3">Media &amp; Photography</h3>

      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Cover Photo (Upload or URL) *</label>
        <div class="space-y-2">
          <input type="file" name="cover_file" accept="image/jpeg,image/png,image/webp,image/gif" class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-amber-600 file:text-white hover:file:bg-amber-700">
          <input type="text" name="cover_image_url" value="<?= htmlspecialchars($_POST['cover_image_url'] ?? '') ?>" placeholder="https://... or /uploads/..." class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-300 text-slate-900 text-xs">
        </div>
      </div>

      <div class="p-4 rounded-2xl bg-red-50/50 border border-red-200 space-y-2">
        <label class="block text-xs uppercase tracking-wider text-red-700 font-bold">YouTube Video URL (Optional / For Video Cinema)</label>
        <input type="text" name="youtube_url" value="<?= htmlspecialchars($_POST['youtube_url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=..." class="w-full px-4 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-900 text-sm">
      </div>

      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Gallery Photos (One URL per line, or upload files)</label>
        <textarea name="gallery_images_urls" rows="4" placeholder="https://..." class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-slate-900 text-xs font-mono"><?= htmlspecialchars($_POST['gallery_images_urls'] ?? '') ?></textarea>
        <div class="mt-2">
          <input type="file" name="gallery_files[]" multiple accept="image/jpeg,image/png,image/webp,image/gif" class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-700 file:text-white hover:file:bg-slate-800">
        </div>
      </div>
    </div>

    <div class="p-6 rounded-3xl bg-white border border-slate-200 shadow-sm flex items-center justify-between">
      <label class="flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
        <input type="checkbox" name="featured" value="1" <?= !empty($_POST['featured']) ? 'checked' : '' ?> class="w-4 h-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500">
        <span>Feature on Homepage</span>
      </label>

      <div class="flex items-center gap-3">
        <a href="portfolio.php" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-xs font-bold uppercase tracking-wider hover:bg-slate-100 transition">Cancel</a>
        <button type="submit" class="px-7 py-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold uppercase tracking-widest transition shadow-md">Publish Showcase</button>
      </div>
    </div>

  </form>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
