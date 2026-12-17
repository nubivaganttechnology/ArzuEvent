<?php
require_once __DIR__ . '/auth_check.php';
require_once dirname(__DIR__) . '/api/config.php';
require_once dirname(__DIR__) . '/api/db.php';

$pdo = getDbConnection();

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: portfolio.php');
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
$stmt->execute([$id]);
$project = $stmt->fetch();
if (!$project) {
    header('Location: portfolio.php');
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    @set_time_limit(120);
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'corporate');
    $type = trim($_POST['type'] ?? 'image');
    $client_name = trim($_POST['client_name'] ?? '');
    $client_logo = sanitizeSafeUrl(strval($_POST['client_logo'] ?? ''));
    $venue = trim($_POST['venue'] ?? '');
    $scope = trim($_POST['scope'] ?? '');
    $servicesRaw = trim($_POST['services_delivered'] ?? '');
    $services_delivered = json_encode(array_values(array_filter(array_map('trim', explode(',', $servicesRaw)))));
    
    // Cover image
    $cover_image = sanitizeSafeUrl(strval($_POST['cover_image_url'] ?? $project['cover_image']));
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
            if (!empty($l)) $newUrls[] = $l;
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

    $youtube_id = extractYouTubeId(trim($_POST['youtube_url'] ?? ($project['youtube_id'] ?? '')));
    $featured = !empty($_POST['featured']) ? 1 : 0;
    $is_published = !empty($_POST['is_published']) ? 1 : 0;
    $display_order = intval($_POST['display_order'] ?? ($project['display_order'] ?? 0));

    if (empty($error) && empty($title)) {
        $error = 'Event Title is required.';
    }
    if (empty($error)) {
        $stmt = $pdo->prepare("UPDATE projects SET
            title = ?, category = ?, type = ?, client_name = ?, client_logo = ?, venue = ?, scope = ?,
            services_delivered = ?, cover_image = ?, gallery_images = ?, youtube_id = ?, featured = ?, display_order = ?, is_published = ?
            WHERE id = ?");
        $stmt->execute([
            $title, $category, $type, $client_name, $client_logo, $venue, $scope,
            $services_delivered, $cover_image, $gallery_images, $youtube_id, $featured, $display_order, $is_published, $id
        ]);
        header('Location: portfolio.php?msg=updated');
        exit();
    }
}

$decodedServices = json_decode($project['services_delivered'] ?: '[]', true) ?: [];
$decodedGallery = json_decode($project['gallery_images'] ?: '[]', true) ?: [];

$pageTitle = 'Edit Event Showcase';
require_once __DIR__ . '/header.php';
?>

<div class="max-w-4xl mx-auto">
  
  <div class="flex items-center justify-between mb-8">
    <div>
      <a href="portfolio.php" class="text-xs text-amber-700 font-bold hover:underline flex items-center gap-1 mb-1">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        <span>Back to All Projects</span>
      </a>
      <h1 class="font-serif text-2xl font-bold text-slate-900">Edit Event: <?= htmlspecialchars($project['title']) ?></h1>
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
        <input type="text" name="title" required value="<?= htmlspecialchars($project['title']) ?>" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Category *</label>
          <select name="category" required class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm font-medium">
            <option value="corporate" <?= $project['category'] === 'corporate' ? 'selected' : '' ?>>Corporate Event &amp; Summit</option>
            <option value="wedding" <?= $project['category'] === 'wedding' ? 'selected' : '' ?>>Luxury Destination Wedding</option>
            <option value="social" <?= $project['category'] === 'social' ? 'selected' : '' ?>>Private &amp; Social Celebration</option>
          </select>
        </div>

        <div>
          <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Display Format *</label>
          <select name="type" required class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm font-medium">
            <option value="image" <?= $project['type'] === 'image' ? 'selected' : '' ?>>Photo Gallery Album</option>
            <option value="video" <?= $project['type'] === 'video' ? 'selected' : '' ?>>Cinematic Video Teaser (YouTube)</option>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
        <div>
          <label class="block text-xs uppercase tracking-wider text-amber-800 font-bold mb-1.5">
            Client / Company Name * <span class="text-slate-500 font-normal">(With Whom You Worked)</span>
          </label>
          <input type="text" name="client_name" required value="<?= htmlspecialchars($project['client_name']) ?>" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
        </div>

        <div>
          <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Client Logo URL</label>
          <input type="text" name="client_logo" value="<?= htmlspecialchars($project['client_logo']) ?>" placeholder="https://... or /uploads/brands/..." class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Venue</label>
          <input type="text" name="venue" value="<?= htmlspecialchars($project['venue']) ?>" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
        </div>

        <div>
          <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Scope &amp; Scale</label>
          <input type="text" name="scope" value="<?= htmlspecialchars($project['scope']) ?>" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
        </div>
      </div>

      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Services Delivered (Comma-separated)</label>
        <input type="text" name="services_delivered" value="<?= htmlspecialchars(implode(', ', $decodedServices)) ?>" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:border-amber-600 focus:bg-white text-slate-900 text-sm">
      </div>
    </div>

    <!-- Media Edit Section -->
    <div class="p-6 sm:p-8 rounded-3xl bg-white border border-slate-200 shadow-sm space-y-4">
      <h3 class="text-xs uppercase tracking-wider text-amber-800 font-bold border-b border-slate-200 pb-3">Media &amp; Photography</h3>

      <!-- Current Cover Photo Preview -->
      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Cover Photo</label>
        <div class="flex items-center gap-4 mb-3">
          <img src="<?= htmlspecialchars($project['cover_image']) ?>" alt="Current Cover" class="w-24 h-24 object-cover rounded-2xl border border-slate-200 shadow-sm">
          <div class="flex-1 space-y-2">
            <input type="file" name="cover_file" accept="image/jpeg,image/png,image/webp,image/gif" class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-amber-600 file:text-white hover:file:bg-amber-700">
            <input type="text" name="cover_image_url" value="<?= htmlspecialchars($project['cover_image']) ?>" placeholder="https://... or /uploads/..." class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-300 text-slate-900 text-xs">
          </div>
        </div>
      </div>

      <!-- YouTube URL -->
      <div class="p-4 rounded-2xl bg-red-50/50 border border-red-200 space-y-2">
        <label class="block text-xs uppercase tracking-wider text-red-700 font-bold">YouTube Video URL</label>
        <input type="text" name="youtube_url" value="<?= $project['youtube_id'] ? 'https://www.youtube.com/watch?v=' . htmlspecialchars($project['youtube_id']) : '' ?>" placeholder="https://www.youtube.com/watch?v=..." class="w-full px-4 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-900 text-sm">
      </div>

      <!-- Gallery Images -->
      <div>
        <label class="block text-xs uppercase tracking-wider text-slate-700 font-bold mb-1.5">Gallery Photos (One URL per line, or upload new files)</label>
        <textarea name="gallery_images_urls" rows="4" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-slate-900 text-xs font-mono"><?= htmlspecialchars(implode("\n", $decodedGallery)) ?></textarea>
        <div class="mt-2">
          <input type="file" name="gallery_files[]" multiple accept="image/jpeg,image/png,image/webp,image/gif" class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-700 file:text-white hover:file:bg-slate-800">
        </div>
      </div>
    </div>

    <!-- Submit row -->
    <div class="p-6 rounded-3xl bg-white border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-4">
      <div class="flex flex-wrap items-center gap-5">
        <label class="flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
          <input type="checkbox" name="featured" value="1" <?= $project['featured'] ? 'checked' : '' ?> class="w-4 h-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500">
          <span>Feature on Homepage</span>
        </label>
        <label class="flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
          <input type="checkbox" name="is_published" value="1" <?= (!isset($project['is_published']) || intval($project['is_published']) === 1) ? 'checked' : '' ?> class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
          <span>Published on Live Website</span>
        </label>
      </div>

      <div class="flex items-center gap-3">
        <a href="portfolio.php" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-xs font-bold uppercase tracking-wider hover:bg-slate-100 transition">Cancel</a>
        <button type="submit" class="px-7 py-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold uppercase tracking-widest transition shadow-md">Save Changes</button>
      </div>
    </div>

  </form>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
