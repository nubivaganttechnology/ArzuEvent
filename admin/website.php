<?php
$pageTitle = 'Website CMS Control';
require_once __DIR__ . '/header.php';

$activeTab = $_GET['tab'] ?? ($_POST['active_tab'] ?? 'company');
$validTabs = ['company', 'services', 'pages', 'process'];
if (!in_array($activeTab, $validTabs, true)) {
    $activeTab = 'company';
}

$msg = '';
$err = '';

function loadSiteContentMap(PDO $pdo): array {
    $data = getDefaultWebsiteContent();
    $rows = $pdo->query("SELECT content_key, content_value FROM website_content")->fetchAll();
    foreach ($rows as $r) {
        $decoded = json_decode($r['content_value'], true);
        if ($decoded !== null) {
            $data[$r['content_key']] = $decoded;
        }
    }
    return $data;
}

function handleAdminImageUpload(string $fieldName, string $fallbackUrl): string {
    if (isset($_FILES[$fieldName]) && $_FILES[$fieldName]['error'] === UPLOAD_ERR_OK) {
        $saved = validateAndSaveImageUpload($_FILES[$fieldName], UPLOAD_DIR . 'cms/', 'cms');
        if ($saved !== null) {
            return UPLOAD_URL . 'cms/' . $saved;
        }
    }
    return sanitizeSafeUrl(trim($fallbackUrl));
}

$site = loadSiteContentMap($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cms_section'])) {
    $section = $_POST['cms_section'];

    if ($section === 'company_info') {
        $citiesRaw = trim($_POST['presence_cities'] ?? '');
        $cities = array_values(array_filter(array_map('trim', explode(',', $citiesRaw))));
        $logoUrl = handleAdminImageUpload('logo_file', $_POST['logo'] ?? $site['company_info']['logo']);

        $companyInfo = [
            'name' => trim($_POST['name'] ?? ''),
            'tagline' => trim($_POST['tagline'] ?? ''),
            'logo' => $logoUrl ?: '/assets/logo.jpg',
            'phone' => trim($_POST['phone'] ?? ''),
            'secondaryPhone' => trim($_POST['secondaryPhone'] ?? ''),
            'mobile' => trim($_POST['phone'] ?? ''),
            'whatsapp' => preg_replace('/\D+/', '', $_POST['whatsapp'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'address' => trim($_POST['address'] ?? ''),
            'googleMapsUrl' => trim($_POST['googleMapsUrl'] ?? ''),
            'hours' => trim($_POST['hours'] ?? ''),
            'experienceYears' => trim($_POST['experienceYears'] ?? ''),
            'eventsOrganized' => trim($_POST['eventsOrganized'] ?? ''),
            'partnerVenues' => trim($_POST['partnerVenues'] ?? ''),
            'clientSatisfaction' => trim($_POST['clientSatisfaction'] ?? ''),
            'socials' => [
                'instagram' => trim($_POST['social_instagram'] ?? ''),
                'facebook' => trim($_POST['social_facebook'] ?? ''),
                'youtube' => trim($_POST['social_youtube'] ?? ''),
                'linkedin' => trim($_POST['social_linkedin'] ?? ''),
            ],
            'presenceCities' => $cities,
        ];
        upsertWebsiteContent($pdo, 'company_info', $companyInfo);
        $msg = 'Company details, contact info, stats, and social links saved to database.';
    } elseif ($section === 'services_packages') {
        $servicesIn = $_POST['services'] ?? [];
        $servicesOut = [];
        foreach ($servicesIn as $idx => $svc) {
            $title = trim($svc['title'] ?? '');
            if ($title === '') continue;
            $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', trim($svc['id'] ?? $title)));
            $slug = trim($slug, '-') ?: ('service-' . ($idx + 1));

            $heroImg = sanitizeSafeUrl(trim($svc['heroImage'] ?? ''));
            if (isset($_FILES['service_images']['error'][$idx]) && $_FILES['service_images']['error'][$idx] === UPLOAD_ERR_OK) {
                $svcFile = [
                    'name'     => $_FILES['service_images']['name'][$idx] ?? '',
                    'type'     => $_FILES['service_images']['type'][$idx] ?? '',
                    'tmp_name' => $_FILES['service_images']['tmp_name'][$idx] ?? '',
                    'error'    => $_FILES['service_images']['error'][$idx] ?? UPLOAD_ERR_NO_FILE,
                    'size'     => $_FILES['service_images']['size'][$idx] ?? 0,
                ];
                $savedSvc = validateAndSaveImageUpload($svcFile, UPLOAD_DIR . 'cms/', 'svc_' . $idx);
                if ($savedSvc !== null) {
                    $heroImg = UPLOAD_URL . 'cms/' . $savedSvc;
                }
            }

            $points = [];
            $features = [];
            $lines = preg_split('/\r\n|\r|\n/', trim($svc['points_text'] ?? ''));
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '') continue;
                if (strpos($line, '|') !== false) {
                    [$lead, $detail] = array_map('trim', explode('|', $line, 2));
                } elseif (strpos($line, ':') !== false) {
                    [$lead, $detail] = array_map('trim', explode(':', $line, 2));
                } else {
                    $lead = $line;
                    $detail = '';
                }
                $points[] = ['lead' => $lead, 'detail' => $detail];
                $features[] = $lead;
            }

            $servicesOut[] = [
                'id' => $slug,
                'group' => $slug,
                'badge' => trim($svc['badge'] ?? $title),
                'quoteKey' => trim($svc['quoteKey'] ?? $slug),
                'title' => $title,
                'subtitle' => trim($svc['subtitle'] ?? ''),
                'shortDesc' => trim($svc['shortDesc'] ?? ''),
                'heroImage' => $heroImg,
                'features' => $features,
                'points' => $points,
            ];
        }
        upsertWebsiteContent($pdo, 'services', $servicesOut);

        $packagesIn = $_POST['packages'] ?? [];
        $packagesOut = [];
        foreach ($packagesIn as $pkg) {
            $ptitle = trim($pkg['title'] ?? '');
            if ($ptitle === '') continue;
            $hl = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $pkg['highlights_text'] ?? ''))));
            $packagesOut[] = [
                'title' => $ptitle,
                'subtitle' => trim($pkg['subtitle'] ?? ''),
                'desc' => trim($pkg['desc'] ?? ''),
                'highlights' => $hl,
                'recommendedFor' => trim($pkg['recommendedFor'] ?? ''),
                'popular' => !empty($pkg['popular']),
            ];
        }
        upsertWebsiteContent($pdo, 'packages', $packagesOut);

        $matrixIn = $_POST['matrix'] ?? [];
        $matrixOut = [];
        foreach ($matrixIn as $mIdx => $mat) {
            $mtitle = trim($mat['title'] ?? '');
            if ($mtitle === '') continue;
            $items = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $mat['items_text'] ?? ''))));
            $matrixOut[] = [
                'id' => trim($mat['id'] ?? ('col-' . ($mIdx + 1))),
                'title' => $mtitle,
                'subtitle' => trim($mat['subtitle'] ?? ''),
                'ctaLabel' => trim($mat['ctaLabel'] ?? 'Request Quote'),
                'featured' => !empty($mat['featured']),
                'items' => $items,
            ];
        }
        upsertWebsiteContent($pdo, 'service_matrix', $matrixOut);

        $msg = 'Services, booking models, and capability matrix saved to database.';
    } elseif ($section === 'pages_content') {
        $existingHome = $site['home_content'];
        $trustPillars = [];
        foreach ($_POST['trust_pillars'] ?? [] as $tp) {
            if (trim($tp['title'] ?? '') === '') continue;
            $trustPillars[] = ['title' => trim($tp['title']), 'desc' => trim($tp['desc'] ?? '')];
        }
        $heroScenes = [];
        foreach ($_POST['hero_scenes'] ?? [] as $idx => $hs) {
            $src = trim($hs['src'] ?? '');
            if ($src === '') continue;
            $heroScenes[] = [
                'src' => $src,
                'webp' => trim($hs['webp'] ?? $src),
                'alt' => trim($hs['alt'] ?? ''),
                'label' => trim($hs['label'] ?? ''),
                'effect' => trim($hs['effect'] ?? 'none'),
            ];
        }

        $homeContent = [
            'heroTitlePrefix' => trim($_POST['heroTitlePrefix'] ?? ''),
            'heroTitleHighlight' => trim($_POST['heroTitleHighlight'] ?? ''),
            'heroSubtitle' => trim($_POST['heroSubtitle'] ?? ''),
            'heroScenes' => !empty($heroScenes) ? $heroScenes : $existingHome['heroScenes'],
            'trustEyebrow' => trim($_POST['trustEyebrow'] ?? ''),
            'trustTitle' => trim($_POST['trustTitle'] ?? ''),
            'trustSubtitle' => trim($_POST['trustSubtitle'] ?? ''),
            'trustImage' => handleAdminImageUpload('trust_image_file', $_POST['trustImage'] ?? $existingHome['trustImage']),
            'trustStatNumber' => trim($_POST['trustStatNumber'] ?? ''),
            'trustStatText' => trim($_POST['trustStatText'] ?? ''),
            'trustPillars' => $trustPillars,
        ];
        upsertWebsiteContent($pdo, 'home_content', $homeContent);

        $coreValues = [];
        foreach ($_POST['core_values'] ?? [] as $cv) {
            if (trim($cv['title'] ?? '') === '') continue;
            $coreValues[] = ['title' => trim($cv['title']), 'desc' => trim($cv['desc'] ?? '')];
        }
        $aboutContent = [
            'heroEyebrow' => trim($_POST['about_heroEyebrow'] ?? ''),
            'heroTitle' => trim($_POST['about_heroTitle'] ?? ''),
            'heroSubtitle' => trim($_POST['about_heroSubtitle'] ?? ''),
            'storyEyebrow' => trim($_POST['about_storyEyebrow'] ?? ''),
            'storyTitle' => trim($_POST['about_storyTitle'] ?? ''),
            'storyParagraph1' => trim($_POST['about_storyParagraph1'] ?? ''),
            'storyParagraph2' => trim($_POST['about_storyParagraph2'] ?? ''),
            'storyImage' => handleAdminImageUpload('about_story_file', $_POST['about_storyImage'] ?? $site['about_content']['storyImage']),
            'storyStat1Value' => trim($_POST['about_storyStat1Value'] ?? ''),
            'storyStat1Label' => trim($_POST['about_storyStat1Label'] ?? ''),
            'storyStat2Value' => trim($_POST['about_storyStat2Value'] ?? ''),
            'storyStat2Label' => trim($_POST['about_storyStat2Label'] ?? ''),
            'guaranteeTitle' => trim($_POST['about_guaranteeTitle'] ?? ''),
            'guaranteeDesc' => trim($_POST['about_guaranteeDesc'] ?? ''),
            'valuesEyebrow' => trim($_POST['about_valuesEyebrow'] ?? ''),
            'valuesTitle' => trim($_POST['about_valuesTitle'] ?? ''),
            'coreValues' => $coreValues,
            'ctaEyebrow' => trim($_POST['about_ctaEyebrow'] ?? ''),
            'ctaTitle' => trim($_POST['about_ctaTitle'] ?? ''),
            'ctaSubtitle' => trim($_POST['about_ctaSubtitle'] ?? ''),
        ];
        upsertWebsiteContent($pdo, 'about_content', $aboutContent);

        $msg = 'Home Page and About Page content saved to database.';
    } elseif ($section === 'process_faqs') {
        $wpOut = [];
        foreach ($_POST['work_process'] ?? [] as $idx => $wp) {
            if (trim($wp['title'] ?? '') === '') continue;
            $wpOut[] = [
                'step' => trim($wp['step'] ?? str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT)),
                'title' => trim($wp['title']),
                'desc' => trim($wp['desc'] ?? ''),
            ];
        }
        upsertWebsiteContent($pdo, 'work_process', $wpOut);

        $dpOut = [];
        foreach ($_POST['detailed_process'] ?? [] as $idx => $dp) {
            if (trim($dp['title'] ?? '') === '') continue;
            $deliv = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $dp['deliverables_text'] ?? ''))));
            $dpOut[] = [
                'step' => trim($dp['step'] ?? str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT)),
                'title' => trim($dp['title']),
                'timeline' => trim($dp['timeline'] ?? ''),
                'desc' => trim($dp['desc'] ?? ''),
                'deliverables' => $deliv,
            ];
        }
        upsertWebsiteContent($pdo, 'detailed_process', $dpOut);

        $faqsOut = [];
        foreach ($_POST['faqs'] ?? [] as $faq) {
            $q = trim($faq['q'] ?? '');
            $a = trim($faq['a'] ?? '');
            if ($q === '' || $a === '') continue;
            $faqsOut[] = ['q' => $q, 'a' => $a];
        }
        upsertWebsiteContent($pdo, 'faqs', $faqsOut);

        $msg = 'Work process steps and FAQs saved to database.';
    }

    $site = loadSiteContentMap($pdo);
}

$company = $site['company_info'];
$home = $site['home_content'];
$services = $site['services'];
$packages = $site['packages'];
$matrix = $site['service_matrix'];
$workProcess = $site['work_process'];
$detailedProcess = $site['detailed_process'];
$faqs = $site['faqs'];
$about = $site['about_content'];
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="font-serif text-2xl font-bold text-slate-900">Website CMS Control</h1>
    <p class="text-xs text-slate-500 mt-1">Control all live website text, contact info, stats, services, booking options, process, and FAQs from the database.</p>
  </div>
  <a href="/" target="_blank" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-amber-600 text-white text-xs font-bold uppercase tracking-wider transition">
    View Live Website &rarr;
  </a>
</div>

<?php if ($msg): ?>
  <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2">
    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
    <span><?= htmlspecialchars($msg) ?></span>
  </div>
<?php endif; ?>

<!-- Tabs -->
<div class="flex flex-wrap gap-2 mb-6 border-b border-slate-200 pb-3">
  <a href="?tab=company" class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition <?= $activeTab === 'company' ? 'bg-amber-600 text-white shadow-sm' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50' ?>">
    1. Company &amp; Contact
  </a>
  <a href="?tab=services" class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition <?= $activeTab === 'services' ? 'bg-amber-600 text-white shadow-sm' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50' ?>">
    2. Services &amp; Packages
  </a>
  <a href="?tab=pages" class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition <?= $activeTab === 'pages' ? 'bg-amber-600 text-white shadow-sm' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50' ?>">
    3. Home &amp; About Content
  </a>
  <a href="?tab=process" class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition <?= $activeTab === 'process' ? 'bg-amber-600 text-white shadow-sm' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50' ?>">
    4. Process &amp; FAQs
  </a>
</div>

<?php if ($activeTab === 'company'): ?>
<form method="POST" enctype="multipart/form-data" class="space-y-6 bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
  <input type="hidden" name="active_tab" value="company">
  <input type="hidden" name="cms_section" value="company_info">

  <h2 class="font-serif text-lg font-bold text-slate-900 border-b border-slate-100 pb-3">Brand, Contact &amp; Office Details</h2>
  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">Company Name</label>
      <input type="text" name="name" value="<?= htmlspecialchars($company['name']) ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-sm">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">Tagline</label>
      <input type="text" name="tagline" value="<?= htmlspecialchars($company['tagline']) ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-sm">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">Primary Phone</label>
      <input type="text" name="phone" value="<?= htmlspecialchars($company['phone']) ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-sm">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">Secondary Phone</label>
      <input type="text" name="secondaryPhone" value="<?= htmlspecialchars($company['secondaryPhone']) ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-sm">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">WhatsApp Number (digits with country code)</label>
      <input type="text" name="whatsapp" value="<?= htmlspecialchars($company['whatsapp']) ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-sm">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">Official Email</label>
      <input type="email" name="email" value="<?= htmlspecialchars($company['email']) ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-sm">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">Office Address</label>
      <input type="text" name="address" value="<?= htmlspecialchars($company['address']) ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-sm">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">Working Hours</label>
      <input type="text" name="hours" value="<?= htmlspecialchars($company['hours']) ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-sm">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">Google Maps Link</label>
      <input type="text" name="googleMapsUrl" value="<?= htmlspecialchars($company['googleMapsUrl']) ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">Website Logo Path / Upload</label>
      <div class="flex gap-2">
        <input type="text" name="logo" value="<?= htmlspecialchars($company['logo']) ?>" class="flex-1 px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs">
        <input type="file" name="logo_file" accept="image/*" class="w-40 text-xs">
      </div>
    </div>
  </div>

  <h2 class="font-serif text-lg font-bold text-slate-900 border-b border-slate-100 pb-3 pt-2">Headline Stats &amp; Service Cities</h2>
  <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">Years of Excellence</label>
      <input type="text" name="experienceYears" value="<?= htmlspecialchars($company['experienceYears']) ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-sm">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">Celebrations Executed</label>
      <input type="text" name="eventsOrganized" value="<?= htmlspecialchars($company['eventsOrganized']) ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-sm">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">Partner 5-Star Venues</label>
      <input type="text" name="partnerVenues" value="<?= htmlspecialchars($company['partnerVenues']) ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-sm">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">Client Delight Rate</label>
      <input type="text" name="clientSatisfaction" value="<?= htmlspecialchars($company['clientSatisfaction']) ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-sm">
    </div>
  </div>
  <div>
    <label class="block text-xs font-bold text-slate-700 mb-1">Presence Cities (comma-separated)</label>
    <input type="text" name="presence_cities" value="<?= htmlspecialchars(implode(', ', $company['presenceCities'] ?? [])) ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-sm">
  </div>

  <h2 class="font-serif text-lg font-bold text-slate-900 border-b border-slate-100 pb-3 pt-2">Social Media Links</h2>
  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">Instagram URL</label>
      <input type="text" name="social_instagram" value="<?= htmlspecialchars($company['socials']['instagram'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-sm">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">Facebook URL</label>
      <input type="text" name="social_facebook" value="<?= htmlspecialchars($company['socials']['facebook'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-sm">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">YouTube URL</label>
      <input type="text" name="social_youtube" value="<?= htmlspecialchars($company['socials']['youtube'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-sm">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">LinkedIn URL</label>
      <input type="text" name="social_linkedin" value="<?= htmlspecialchars($company['socials']['linkedin'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-sm">
    </div>
  </div>

  <button type="submit" class="px-6 py-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm">
    Save Company &amp; Contact Settings
  </button>
</form>

<?php elseif ($activeTab === 'services'): ?>
<form method="POST" enctype="multipart/form-data" class="space-y-8">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
  <input type="hidden" name="active_tab" value="services">
  <input type="hidden" name="cms_section" value="services_packages">

  <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
      <div>
        <h2 class="font-serif text-lg font-bold text-slate-900">Core Services</h2>
        <p class="text-xs text-slate-500">Shown on Home, Services page, Navbar dropdown, and Footer. Click Remove to delete a service.</p>
      </div>
      <button type="button" onclick="addServiceRow()" class="px-3.5 py-1.5 rounded-xl bg-slate-900 hover:bg-amber-600 text-white text-xs font-bold transition">+ Add Service</button>
    </div>

    <div id="services-list" class="space-y-6">
      <?php foreach ($services as $i => $svc):
        $ptsText = implode("\n", array_map(fn($p) => ($p['lead'] ?? '') . ' | ' . ($p['detail'] ?? ''), $svc['points'] ?? []));
      ?>
      <div class="cms-removable-item p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
        <div class="flex items-center justify-between">
          <span class="text-[11px] font-bold uppercase tracking-wider text-amber-800">Service #<?= $i + 1 ?></span>
          <button type="button" onclick="removeCmsItem(this)" class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 text-[11px] font-bold transition">Remove</button>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
          <div>
            <label class="block text-[11px] font-bold text-slate-700 mb-1">Service Title</label>
            <input type="text" name="services[<?= $i ?>][title]" value="<?= htmlspecialchars($svc['title']) ?>" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-sm font-semibold">
            <input type="hidden" name="services[<?= $i ?>][id]" value="<?= htmlspecialchars($svc['id']) ?>">
            <input type="hidden" name="services[<?= $i ?>][quoteKey]" value="<?= htmlspecialchars($svc['quoteKey'] ?? $svc['id']) ?>">
          </div>
          <div>
            <label class="block text-[11px] font-bold text-slate-700 mb-1">Short Badge</label>
            <input type="text" name="services[<?= $i ?>][badge]" value="<?= htmlspecialchars($svc['badge'] ?? '') ?>" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-sm">
          </div>
          <div>
            <label class="block text-[11px] font-bold text-slate-700 mb-1">Subtitle</label>
            <input type="text" name="services[<?= $i ?>][subtitle]" value="<?= htmlspecialchars($svc['subtitle'] ?? '') ?>" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-sm">
          </div>
        </div>
        <div>
          <label class="block text-[11px] font-bold text-slate-700 mb-1">Short Description</label>
          <textarea name="services[<?= $i ?>][shortDesc]" rows="2" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs"><?= htmlspecialchars($svc['shortDesc'] ?? '') ?></textarea>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="block text-[11px] font-bold text-slate-700 mb-1">Cover Image URL (or upload new)</label>
            <input type="text" name="services[<?= $i ?>][heroImage]" value="<?= htmlspecialchars($svc['heroImage'] ?? '') ?>" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs mb-1.5">
            <input type="file" name="service_images[<?= $i ?>]" accept="image/*" class="text-xs">
          </div>
          <div>
            <label class="block text-[11px] font-bold text-slate-700 mb-1">Deliverables (one per line: Lead | Detail)</label>
            <textarea name="services[<?= $i ?>][points_text]" rows="4" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs font-mono"><?= htmlspecialchars($ptsText) ?></textarea>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
      <h2 class="font-serif text-lg font-bold text-slate-900">Booking Options (Packages)</h2>
      <button type="button" onclick="addPackageRow()" class="px-3.5 py-1.5 rounded-xl bg-slate-900 hover:bg-amber-600 text-white text-xs font-bold transition">+ Add Package</button>
    </div>
    <div id="packages-list" class="grid grid-cols-1 lg:grid-cols-3 gap-4">
      <?php foreach ($packages as $i => $pkg): ?>
      <div class="cms-removable-item p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5">
        <div class="flex items-center justify-between">
          <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Package #<?= $i + 1 ?></span>
          <button type="button" onclick="removeCmsItem(this)" class="px-2 py-0.5 rounded-lg bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 text-[11px] font-bold transition">Remove</button>
        </div>
        <input type="text" name="packages[<?= $i ?>][title]" value="<?= htmlspecialchars($pkg['title']) ?>" placeholder="Title" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-sm font-bold">
        <input type="text" name="packages[<?= $i ?>][subtitle]" value="<?= htmlspecialchars($pkg['subtitle']) ?>" placeholder="Subtitle" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs">
        <textarea name="packages[<?= $i ?>][desc]" rows="2" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs"><?= htmlspecialchars($pkg['desc']) ?></textarea>
        <textarea name="packages[<?= $i ?>][highlights_text]" rows="4" placeholder="One highlight per line" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs"><?= htmlspecialchars(implode("\n", $pkg['highlights'] ?? [])) ?></textarea>
        <input type="text" name="packages[<?= $i ?>][recommendedFor]" value="<?= htmlspecialchars($pkg['recommendedFor'] ?? '') ?>" placeholder="Ideal for..." class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs">
        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
          <input type="checkbox" name="packages[<?= $i ?>][popular]" value="1" <?= !empty($pkg['popular']) ? 'checked' : '' ?>>
          <span>Highlight as Most Popular</span>
        </label>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
      <h2 class="font-serif text-lg font-bold text-slate-900">Home Capability Matrix Columns</h2>
      <button type="button" onclick="addMatrixColumn()" class="px-3.5 py-1.5 rounded-xl bg-slate-900 hover:bg-amber-600 text-white text-xs font-bold transition">+ Add Column</button>
    </div>
    <div id="matrix-list" class="grid grid-cols-1 lg:grid-cols-3 gap-4">
      <?php foreach ($matrix as $i => $mat): ?>
      <div class="cms-removable-item p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5">
        <div class="flex items-center justify-between">
          <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Column #<?= $i + 1 ?></span>
          <button type="button" onclick="removeCmsItem(this)" class="px-2 py-0.5 rounded-lg bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 text-[11px] font-bold transition">Remove</button>
        </div>
        <input type="hidden" name="matrix[<?= $i ?>][id]" value="<?= htmlspecialchars($mat['id']) ?>">
        <input type="text" name="matrix[<?= $i ?>][title]" value="<?= htmlspecialchars($mat['title']) ?>" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-sm font-bold">
        <input type="text" name="matrix[<?= $i ?>][subtitle]" value="<?= htmlspecialchars($mat['subtitle']) ?>" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs">
        <input type="text" name="matrix[<?= $i ?>][ctaLabel]" value="<?= htmlspecialchars($mat['ctaLabel']) ?>" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs">
        <textarea name="matrix[<?= $i ?>][items_text]" rows="5" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs"><?= htmlspecialchars(implode("\n", $mat['items'] ?? [])) ?></textarea>
        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
          <input type="checkbox" name="matrix[<?= $i ?>][featured]" value="1" <?= !empty($mat['featured']) ? 'checked' : '' ?>>
          <span>Featured Gold Border</span>
        </label>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <button type="submit" class="px-6 py-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm">
    Save Services &amp; Packages
  </button>
</form>

<?php elseif ($activeTab === 'pages'): ?>
<form method="POST" enctype="multipart/form-data" class="space-y-8">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
  <input type="hidden" name="active_tab" value="pages">
  <input type="hidden" name="cms_section" value="pages_content">

  <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
    <h2 class="font-serif text-lg font-bold text-slate-900 border-b border-slate-100 pb-3">Home Page Hero &amp; Trust Section</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Hero Title Prefix</label>
        <input type="text" name="heroTitlePrefix" value="<?= htmlspecialchars($home['heroTitlePrefix']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-sm">
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Hero Highlight Word</label>
        <input type="text" name="heroTitleHighlight" value="<?= htmlspecialchars($home['heroTitleHighlight']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-sm">
      </div>
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">Hero Subtitle</label>
      <textarea name="heroSubtitle" rows="2" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-sm"><?= htmlspecialchars($home['heroSubtitle']) ?></textarea>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Trust Section Eyebrow</label>
        <input type="text" name="trustEyebrow" value="<?= htmlspecialchars($home['trustEyebrow']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-sm">
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Trust Section Title</label>
        <input type="text" name="trustTitle" value="<?= htmlspecialchars($home['trustTitle']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-sm">
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Trust Section Image URL / Upload</label>
        <input type="text" name="trustImage" value="<?= htmlspecialchars($home['trustImage']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs mb-1">
        <input type="file" name="trust_image_file" accept="image/*" class="text-xs">
      </div>
      <div class="grid grid-cols-2 gap-2">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Badge Number</label>
          <input type="text" name="trustStatNumber" value="<?= htmlspecialchars($home['trustStatNumber']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Badge Text</label>
          <input type="text" name="trustStatText" value="<?= htmlspecialchars($home['trustStatText']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs">
        </div>
      </div>
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-700 mb-1">Trust Section Subtitle</label>
      <input type="text" name="trustSubtitle" value="<?= htmlspecialchars($home['trustSubtitle']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-sm">
    </div>

    <div class="pt-2">
      <div class="flex items-center justify-between mb-2">
        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Trust Pillars</h3>
        <button type="button" onclick="addTrustPillar()" class="px-3 py-1 rounded-lg bg-slate-900 hover:bg-amber-600 text-white text-[11px] font-bold transition">+ Add Pillar</button>
      </div>
      <div id="trust-pillars-list" class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <?php foreach ($home['trustPillars'] ?? [] as $i => $tp): ?>
        <div class="cms-removable-item p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
          <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold uppercase text-slate-500">Pillar #<?= $i + 1 ?></span>
            <button type="button" onclick="removeCmsItem(this)" class="px-2 py-0.5 rounded bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 text-[10px] font-bold transition">Remove</button>
          </div>
          <input type="text" name="trust_pillars[<?= $i ?>][title]" value="<?= htmlspecialchars($tp['title']) ?>" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-bold">
          <textarea name="trust_pillars[<?= $i ?>][desc]" rows="3" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs"><?= htmlspecialchars($tp['desc']) ?></textarea>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="pt-3">
      <div class="flex items-center justify-between mb-2">
        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Hero Slides</h3>
        <button type="button" onclick="addHeroSlide()" class="px-3 py-1 rounded-lg bg-slate-900 hover:bg-amber-600 text-white text-[11px] font-bold transition">+ Add Slide</button>
      </div>
      <div id="hero-slides-list" class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <?php foreach ($home['heroScenes'] ?? [] as $i => $hs): ?>
        <div class="cms-removable-item p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
          <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold uppercase text-slate-500">Slide #<?= $i + 1 ?></span>
            <button type="button" onclick="removeCmsItem(this)" class="px-2 py-0.5 rounded bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 text-[10px] font-bold transition">Remove</button>
          </div>
          <input type="text" name="hero_scenes[<?= $i ?>][label]" value="<?= htmlspecialchars($hs['label']) ?>" placeholder="Label" class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-semibold">
          <input type="text" name="hero_scenes[<?= $i ?>][src]" value="<?= htmlspecialchars($hs['src']) ?>" placeholder="Image path" class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 text-xs">
          <input type="hidden" name="hero_scenes[<?= $i ?>][webp]" value="<?= htmlspecialchars($hs['webp'] ?? $hs['src']) ?>">
          <input type="hidden" name="hero_scenes[<?= $i ?>][alt]" value="<?= htmlspecialchars($hs['alt'] ?? '') ?>">
          <input type="hidden" name="hero_scenes[<?= $i ?>][effect]" value="<?= htmlspecialchars($hs['effect'] ?? 'none') ?>">
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
    <h2 class="font-serif text-lg font-bold text-slate-900 border-b border-slate-100 pb-3">About Us Page Content</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <input type="text" name="about_heroEyebrow" value="<?= htmlspecialchars($about['heroEyebrow']) ?>" placeholder="Hero Eyebrow" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-sm">
      <input type="text" name="about_heroTitle" value="<?= htmlspecialchars($about['heroTitle']) ?>" placeholder="Hero Title" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-sm">
    </div>
    <textarea name="about_heroSubtitle" rows="2" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-sm"><?= htmlspecialchars($about['heroSubtitle']) ?></textarea>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <input type="text" name="about_storyEyebrow" value="<?= htmlspecialchars($about['storyEyebrow']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-sm">
      <input type="text" name="about_storyTitle" value="<?= htmlspecialchars($about['storyTitle']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-sm">
    </div>
    <textarea name="about_storyParagraph1" rows="2" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs"><?= htmlspecialchars($about['storyParagraph1']) ?></textarea>
    <textarea name="about_storyParagraph2" rows="2" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs"><?= htmlspecialchars($about['storyParagraph2']) ?></textarea>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Story Image URL / Upload</label>
        <input type="text" name="about_storyImage" value="<?= htmlspecialchars($about['storyImage']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs mb-1">
        <input type="file" name="about_story_file" accept="image/*" class="text-xs">
      </div>
      <div class="space-y-2">
        <input type="text" name="about_storyStat1Value" value="<?= htmlspecialchars($about['storyStat1Value']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-sm font-bold">
        <input type="text" name="about_storyStat1Label" value="<?= htmlspecialchars($about['storyStat1Label']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs">
      </div>
      <div class="space-y-2">
        <input type="text" name="about_storyStat2Value" value="<?= htmlspecialchars($about['storyStat2Value']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-sm font-bold">
        <input type="text" name="about_storyStat2Label" value="<?= htmlspecialchars($about['storyStat2Label']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs">
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <input type="text" name="about_guaranteeTitle" value="<?= htmlspecialchars($about['guaranteeTitle']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-sm font-bold">
      <input type="text" name="about_guaranteeDesc" value="<?= htmlspecialchars($about['guaranteeDesc']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs">
      <input type="text" name="about_valuesEyebrow" value="<?= htmlspecialchars($about['valuesEyebrow']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs">
      <input type="text" name="about_valuesTitle" value="<?= htmlspecialchars($about['valuesTitle']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-sm font-bold">
    </div>

    <div>
      <div class="flex items-center justify-between mb-2">
        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Core Values</h3>
        <button type="button" onclick="addCoreValue()" class="px-3 py-1 rounded-lg bg-slate-900 hover:bg-amber-600 text-white text-[11px] font-bold transition">+ Add Value</button>
      </div>
      <div id="core-values-list" class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <?php foreach ($about['coreValues'] ?? [] as $i => $cv): ?>
        <div class="cms-removable-item p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
          <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold uppercase text-slate-500">Value #<?= $i + 1 ?></span>
            <button type="button" onclick="removeCmsItem(this)" class="px-2 py-0.5 rounded bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 text-[10px] font-bold transition">Remove</button>
          </div>
          <input type="text" name="core_values[<?= $i ?>][title]" value="<?= htmlspecialchars($cv['title']) ?>" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-bold">
          <textarea name="core_values[<?= $i ?>][desc]" rows="3" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs"><?= htmlspecialchars($cv['desc']) ?></textarea>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <input type="text" name="about_ctaEyebrow" value="<?= htmlspecialchars($about['ctaEyebrow']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs">
      <input type="text" name="about_ctaTitle" value="<?= htmlspecialchars($about['ctaTitle']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs">
      <input type="text" name="about_ctaSubtitle" value="<?= htmlspecialchars($about['ctaSubtitle']) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs">
    </div>
  </div>

  <button type="submit" class="px-6 py-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm">
    Save Home &amp; About Content
  </button>
</form>

<?php elseif ($activeTab === 'process'): ?>
<form method="POST" class="space-y-8">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
  <input type="hidden" name="active_tab" value="process">
  <input type="hidden" name="cms_section" value="process_faqs">

  <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
      <h2 class="font-serif text-lg font-bold text-slate-900">Home Work Process Steps</h2>
      <button type="button" onclick="addWorkProcessStep()" class="px-3.5 py-1.5 rounded-xl bg-slate-900 hover:bg-amber-600 text-white text-xs font-bold transition">+ Add Step</button>
    </div>
    <div id="work-process-list" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
      <?php foreach ($workProcess as $i => $wp): ?>
      <div class="cms-removable-item p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
        <div class="flex items-center justify-between gap-2">
          <input type="text" name="work_process[<?= $i ?>][step]" value="<?= htmlspecialchars($wp['step']) ?>" class="w-16 px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-xs font-bold">
          <button type="button" onclick="removeCmsItem(this)" class="px-2 py-0.5 rounded-lg bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 text-[11px] font-bold transition">Remove</button>
        </div>
        <input type="text" name="work_process[<?= $i ?>][title]" value="<?= htmlspecialchars($wp['title']) ?>" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-bold">
        <textarea name="work_process[<?= $i ?>][desc]" rows="3" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs"><?= htmlspecialchars($wp['desc']) ?></textarea>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
      <h2 class="font-serif text-lg font-bold text-slate-900">Process &amp; FAQ Page — Detailed Phases</h2>
      <button type="button" onclick="addDetailedPhase()" class="px-3.5 py-1.5 rounded-xl bg-slate-900 hover:bg-amber-600 text-white text-xs font-bold transition">+ Add Phase</button>
    </div>
    <div id="detailed-process-list" class="space-y-4">
      <?php foreach ($detailedProcess as $i => $dp): ?>
      <div class="cms-removable-item p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
        <div class="flex items-center justify-between">
          <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Phase #<?= $i + 1 ?></span>
          <button type="button" onclick="removeCmsItem(this)" class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 text-[11px] font-bold transition">Remove</button>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
          <div class="space-y-2">
            <div class="flex gap-2">
              <input type="text" name="detailed_process[<?= $i ?>][step]" value="<?= htmlspecialchars($dp['step']) ?>" class="w-16 px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-bold">
              <input type="text" name="detailed_process[<?= $i ?>][timeline]" value="<?= htmlspecialchars($dp['timeline']) ?>" class="flex-1 px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 text-xs">
            </div>
            <input type="text" name="detailed_process[<?= $i ?>][title]" value="<?= htmlspecialchars($dp['title']) ?>" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-bold">
          </div>
          <div>
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Phase Description</label>
            <textarea name="detailed_process[<?= $i ?>][desc]" rows="3" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs"><?= htmlspecialchars($dp['desc']) ?></textarea>
          </div>
          <div>
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Deliverables (one per line)</label>
            <textarea name="detailed_process[<?= $i ?>][deliverables_text]" rows="3" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs"><?= htmlspecialchars(implode("\n", $dp['deliverables'] ?? [])) ?></textarea>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
      <div>
        <h2 class="font-serif text-lg font-bold text-slate-900">Frequently Asked Questions</h2>
        <p class="text-xs text-slate-500">Click Remove on any row to delete it, or add a new FAQ below.</p>
      </div>
      <button type="button" onclick="addFaqRow()" class="px-3.5 py-1.5 rounded-xl bg-slate-900 hover:bg-amber-600 text-white text-xs font-bold transition">
        + Add FAQ
      </button>
    </div>

    <div id="faqs-container" class="space-y-3">
      <?php foreach ($faqs as $i => $faq): ?>
      <div class="cms-removable-item p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
        <div class="flex items-center justify-between gap-2">
          <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">FAQ #<?= $i + 1 ?></span>
          <button type="button" onclick="removeCmsItem(this)" class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 text-[11px] font-bold transition">Remove</button>
        </div>
        <input type="text" name="faqs[<?= $i ?>][q]" value="<?= htmlspecialchars($faq['q']) ?>" placeholder="Question" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-bold">
        <textarea name="faqs[<?= $i ?>][a]" rows="2" placeholder="Answer" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs"><?= htmlspecialchars($faq['a']) ?></textarea>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <button type="submit" class="px-6 py-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm">
    Save Process &amp; FAQs
  </button>
</form>

<?php endif; ?>

<!-- Styled Confirmation Dialog Box for CMS Item Removal -->
<div id="cmsConfirmModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-[2px] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="cmsConfirmTitle">
  <div class="w-full max-w-md bg-white border border-slate-200 rounded-3xl p-6 shadow-2xl space-y-4">
    <div class="flex items-start gap-3.5">
      <div class="w-10 h-10 rounded-2xl bg-red-50 border border-red-200 flex items-center justify-center shrink-0 text-red-600">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/>
        </svg>
      </div>
      <div class="min-w-0 flex-1">
        <h3 id="cmsConfirmTitle" class="font-serif text-lg font-bold text-slate-900">Confirm Removal</h3>
        <p id="cmsConfirmMessage" class="text-xs text-slate-600 mt-1 leading-relaxed">Are you sure you want to remove this item?</p>
      </div>
    </div>

    <div id="cmsConfirmPreview" class="hidden px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 truncate"></div>

    <p class="text-[11px] text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2">
      Remember to click the <strong>Save</strong> button afterwards to persist changes to the live website.
    </p>

    <div class="flex items-center justify-end gap-2.5 pt-1">
      <button type="button" id="cmsConfirmCancelBtn" onclick="closeCmsConfirmModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition">
        Cancel
      </button>
      <button type="button" id="cmsConfirmOkBtn" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold shadow-sm transition">
        Yes, Remove
      </button>
    </div>
  </div>
</div>

<script>
let _pendingRemoveCard = null;

function getCmsCardPreviewText(card) {
  const fields = card.querySelectorAll('input[type="text"], textarea');
  for (const field of fields) {
    const val = (field.value || '').trim();
    if (val.length > 0) return val;
  }
  const label = card.querySelector('span');
  return label ? label.textContent.trim() : 'this item';
}

function closeCmsConfirmModal() {
  const modal = document.getElementById('cmsConfirmModal');
  if (modal) modal.classList.add('hidden');
  _pendingRemoveCard = null;
}

function removeCmsItem(btn) {
  const card = btn.closest('.cms-removable-item');
  if (!card) return;

  _pendingRemoveCard = card;
  const previewText = getCmsCardPreviewText(card);
  const modal = document.getElementById('cmsConfirmModal');
  const msgEl = document.getElementById('cmsConfirmMessage');
  const previewEl = document.getElementById('cmsConfirmPreview');
  const cancelBtn = document.getElementById('cmsConfirmCancelBtn');

  if (msgEl) {
    msgEl.textContent = 'Are you sure you want to remove this entry from the form?';
  }
  if (previewEl) {
    if (previewText) {
      previewEl.textContent = previewText;
      previewEl.classList.remove('hidden');
    } else {
      previewEl.classList.add('hidden');
    }
  }
  if (modal) {
    modal.classList.remove('hidden');
    if (cancelBtn) cancelBtn.focus();
  }
}

document.getElementById('cmsConfirmOkBtn')?.addEventListener('click', function() {
  if (_pendingRemoveCard) {
    _pendingRemoveCard.remove();
  }
  closeCmsConfirmModal();
});

document.getElementById('cmsConfirmModal')?.addEventListener('click', function(e) {
  if (e.target === this) {
    closeCmsConfirmModal();
  }
});

document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    const modal = document.getElementById('cmsConfirmModal');
    if (modal && !modal.classList.contains('hidden')) {
      closeCmsConfirmModal();
    }
  }
});

function makeRemoveBtn() {
  const btn = document.createElement('button');
  btn.type = 'button';
  btn.className = 'px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 text-[11px] font-bold transition';
  btn.textContent = 'Remove';
  btn.onclick = function() { removeCmsItem(btn); };
  return btn;
}

function makeEl(tag, cls, props = {}) {
  const el = document.createElement(tag);
  if (cls) el.className = cls;
  Object.assign(el, props);
  return el;
}

let serviceIdx = <?= count($services ?? []) ?>;
function addServiceRow() {
  const wrap = document.getElementById('services-list');
  if (!wrap) return;
  const idx = serviceIdx++;
  const card = makeEl('div', 'cms-removable-item p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3');
  const top = makeEl('div', 'flex items-center justify-between');
  top.appendChild(makeEl('span', 'text-[11px] font-bold uppercase tracking-wider text-amber-800', { textContent: 'New Service' }));
  top.appendChild(makeRemoveBtn());
  card.appendChild(top);

  const grid = makeEl('div', 'grid grid-cols-1 md:grid-cols-3 gap-3');
  grid.appendChild(makeEl('input', 'w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-sm font-semibold', { type: 'text', name: `services[${idx}][title]`, placeholder: 'Service Title *' }));
  grid.appendChild(makeEl('input', 'w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-sm', { type: 'text', name: `services[${idx}][badge]`, placeholder: 'Badge (e.g. Corporate)' }));
  grid.appendChild(makeEl('input', 'w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-sm', { type: 'text', name: `services[${idx}][subtitle]`, placeholder: 'Subtitle' }));
  card.appendChild(grid);

  card.appendChild(makeEl('textarea', 'w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs', { name: `services[${idx}][shortDesc]`, rows: 2, placeholder: 'Short description' }));
  const bottom = makeEl('div', 'grid grid-cols-1 md:grid-cols-2 gap-3');
  bottom.appendChild(makeEl('input', 'w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs', { type: 'text', name: `services[${idx}][heroImage]`, placeholder: 'Cover Image URL' }));
  bottom.appendChild(makeEl('textarea', 'w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs font-mono', { name: `services[${idx}][points_text]`, rows: 3, placeholder: 'Deliverables (Lead | Detail per line)' }));
  card.appendChild(bottom);
  wrap.appendChild(card);
}

let pkgIdx = <?= count($packages ?? []) ?>;
function addPackageRow() {
  const wrap = document.getElementById('packages-list');
  if (!wrap) return;
  const idx = pkgIdx++;
  const card = makeEl('div', 'cms-removable-item p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5');
  const top = makeEl('div', 'flex items-center justify-between');
  top.appendChild(makeEl('span', 'text-[11px] font-bold uppercase tracking-wider text-slate-500', { textContent: 'New Package' }));
  top.appendChild(makeRemoveBtn());
  card.appendChild(top);
  card.appendChild(makeEl('input', 'w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-sm font-bold', { type: 'text', name: `packages[${idx}][title]`, placeholder: 'Package Title' }));
  card.appendChild(makeEl('input', 'w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs', { type: 'text', name: `packages[${idx}][subtitle]`, placeholder: 'Subtitle' }));
  card.appendChild(makeEl('textarea', 'w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs', { name: `packages[${idx}][desc]`, rows: 2, placeholder: 'Description' }));
  card.appendChild(makeEl('textarea', 'w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs', { name: `packages[${idx}][highlights_text]`, rows: 3, placeholder: 'One highlight per line' }));
  card.appendChild(makeEl('input', 'w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs', { type: 'text', name: `packages[${idx}][recommendedFor]`, placeholder: 'Ideal for...' }));
  wrap.appendChild(card);
}

let matrixIdx = <?= count($matrix ?? []) ?>;
function addMatrixColumn() {
  const wrap = document.getElementById('matrix-list');
  if (!wrap) return;
  const idx = matrixIdx++;
  const card = makeEl('div', 'cms-removable-item p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5');
  const top = makeEl('div', 'flex items-center justify-between');
  top.appendChild(makeEl('span', 'text-[11px] font-bold uppercase tracking-wider text-slate-500', { textContent: 'New Column' }));
  top.appendChild(makeRemoveBtn());
  card.appendChild(top);
  card.appendChild(makeEl('input', 'w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-sm font-bold', { type: 'text', name: `matrix[${idx}][title]`, placeholder: 'Column Title' }));
  card.appendChild(makeEl('input', 'w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs', { type: 'text', name: `matrix[${idx}][subtitle]`, placeholder: 'Subtitle' }));
  card.appendChild(makeEl('input', 'w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs', { type: 'text', name: `matrix[${idx}][ctaLabel]`, placeholder: 'CTA Label', value: 'Request Quote' }));
  card.appendChild(makeEl('textarea', 'w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs', { name: `matrix[${idx}][items_text]`, rows: 4, placeholder: 'One item per line' }));
  wrap.appendChild(card);
}

let pillarIdx = <?= count($home['trustPillars'] ?? []) ?>;
function addTrustPillar() {
  const wrap = document.getElementById('trust-pillars-list');
  if (!wrap) return;
  const idx = pillarIdx++;
  const card = makeEl('div', 'cms-removable-item p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2');
  const top = makeEl('div', 'flex items-center justify-between');
  top.appendChild(makeEl('span', 'text-[10px] font-bold uppercase text-slate-500', { textContent: 'New Pillar' }));
  top.appendChild(makeRemoveBtn());
  card.appendChild(top);
  card.appendChild(makeEl('input', 'w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-bold', { type: 'text', name: `trust_pillars[${idx}][title]`, placeholder: 'Pillar Title' }));
  card.appendChild(makeEl('textarea', 'w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs', { name: `trust_pillars[${idx}][desc]`, rows: 3, placeholder: 'Description' }));
  wrap.appendChild(card);
}

let slideIdx = <?= count($home['heroScenes'] ?? []) ?>;
function addHeroSlide() {
  const wrap = document.getElementById('hero-slides-list');
  if (!wrap) return;
  const idx = slideIdx++;
  const card = makeEl('div', 'cms-removable-item p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5');
  const top = makeEl('div', 'flex items-center justify-between');
  top.appendChild(makeEl('span', 'text-[10px] font-bold uppercase text-slate-500', { textContent: 'New Slide' }));
  top.appendChild(makeRemoveBtn());
  card.appendChild(top);
  card.appendChild(makeEl('input', 'w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-semibold', { type: 'text', name: `hero_scenes[${idx}][label]`, placeholder: 'Label' }));
  card.appendChild(makeEl('input', 'w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 text-xs', { type: 'text', name: `hero_scenes[${idx}][src]`, placeholder: 'Image path (/assets/...)' }));
  wrap.appendChild(card);
}

let coreValIdx = <?= count($about['coreValues'] ?? []) ?>;
function addCoreValue() {
  const wrap = document.getElementById('core-values-list');
  if (!wrap) return;
  const idx = coreValIdx++;
  const card = makeEl('div', 'cms-removable-item p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2');
  const top = makeEl('div', 'flex items-center justify-between');
  top.appendChild(makeEl('span', 'text-[10px] font-bold uppercase text-slate-500', { textContent: 'New Value' }));
  top.appendChild(makeRemoveBtn());
  card.appendChild(top);
  card.appendChild(makeEl('input', 'w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-bold', { type: 'text', name: `core_values[${idx}][title]`, placeholder: 'Title' }));
  card.appendChild(makeEl('textarea', 'w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs', { name: `core_values[${idx}][desc]`, rows: 3, placeholder: 'Description' }));
  wrap.appendChild(card);
}

let wpIdx = <?= count($workProcess ?? []) ?>;
function addWorkProcessStep() {
  const wrap = document.getElementById('work-process-list');
  if (!wrap) return;
  const idx = wpIdx++;
  const card = makeEl('div', 'cms-removable-item p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2');
  const top = makeEl('div', 'flex items-center justify-between gap-2');
  top.appendChild(makeEl('input', 'w-16 px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-xs font-bold', { type: 'text', name: `work_process[${idx}][step]`, value: String(idx + 1).padStart(2, '0') }));
  top.appendChild(makeRemoveBtn());
  card.appendChild(top);
  card.appendChild(makeEl('input', 'w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-bold', { type: 'text', name: `work_process[${idx}][title]`, placeholder: 'Step Title' }));
  card.appendChild(makeEl('textarea', 'w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs', { name: `work_process[${idx}][desc]`, rows: 3, placeholder: 'Step Description' }));
  wrap.appendChild(card);
}

let dpIdx = <?= count($detailedProcess ?? []) ?>;
function addDetailedPhase() {
  const wrap = document.getElementById('detailed-process-list');
  if (!wrap) return;
  const idx = dpIdx++;
  const card = makeEl('div', 'cms-removable-item p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-3');
  const top = makeEl('div', 'flex items-center justify-between');
  top.appendChild(makeEl('span', 'text-[11px] font-bold uppercase tracking-wider text-slate-500', { textContent: 'New Phase' }));
  top.appendChild(makeRemoveBtn());
  card.appendChild(top);
  const grid = makeEl('div', 'grid grid-cols-1 md:grid-cols-3 gap-3');
  const col1 = makeEl('div', 'space-y-2');
  const row = makeEl('div', 'flex gap-2');
  row.appendChild(makeEl('input', 'w-16 px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-bold', { type: 'text', name: `detailed_process[${idx}][step]`, value: String(idx + 1).padStart(2, '0') }));
  row.appendChild(makeEl('input', 'flex-1 px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 text-xs', { type: 'text', name: `detailed_process[${idx}][timeline]`, placeholder: 'Timeline' }));
  col1.appendChild(row);
  col1.appendChild(makeEl('input', 'w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-bold', { type: 'text', name: `detailed_process[${idx}][title]`, placeholder: 'Phase Title' }));
  grid.appendChild(col1);
  grid.appendChild(makeEl('textarea', 'w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs', { name: `detailed_process[${idx}][desc]`, rows: 3, placeholder: 'Phase Description' }));
  grid.appendChild(makeEl('textarea', 'w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs', { name: `detailed_process[${idx}][deliverables_text]`, rows: 3, placeholder: 'Deliverables (one per line)' }));
  card.appendChild(grid);
  wrap.appendChild(card);
}

let faqIndex = <?= count($faqs ?? []) ?>;
function addFaqRow() {
  const wrap = document.getElementById('faqs-container');
  if (!wrap) return;
  const idx = faqIndex++;
  const div = makeEl('div', 'cms-removable-item p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2');
  const top = makeEl('div', 'flex items-center justify-between gap-2');
  top.appendChild(makeEl('span', 'text-[11px] font-bold uppercase tracking-wider text-slate-500', { textContent: 'New FAQ' }));
  top.appendChild(makeRemoveBtn());
  div.appendChild(top);
  div.appendChild(makeEl('input', 'w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-bold', { type: 'text', name: `faqs[${idx}][q]`, placeholder: 'New Question' }));
  div.appendChild(makeEl('textarea', 'w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs', { name: `faqs[${idx}][a]`, rows: 2, placeholder: 'Answer' }));
  wrap.appendChild(div);
}
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
