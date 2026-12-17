<?php
/**
 * Server-side route status & SEO meta injector for SPA HTML responses.
 * Ensures non-JS crawlers and social link-preview scrapers receive route-specific
 * title, description, canonical, robots, and Open Graph / Twitter tags, plus
 * a true HTTP 404 status for unknown routes.
 */
function serveSeoSpaHtml(string $distHtmlPath, string $uri): void
{
    $normalized = rtrim($uri, '/');
    if ($normalized === '') {
        $normalized = '/';
    }

    $companyLogo = '/assets/logo.jpg';
    try {
        require_once __DIR__ . '/api/config.php';
        require_once __DIR__ . '/api/db.php';
        $pdo = getDbConnection();
        $rawCompany = $pdo->query("SELECT content_value FROM website_content WHERE content_key = 'company_info'")->fetchColumn();
        if ($rawCompany) {
            $companyData = json_decode($rawCompany, true);
            if (!empty($companyData['logo']) && is_string($companyData['logo'])) {
                $companyLogo = $companyData['logo'];
                if (strpos($companyLogo, '/uploads/') === 0 && strpos($companyLogo, '?') === false) {
                    $logoDiskPath = __DIR__ . $companyLogo;
                    if (is_file($logoDiskPath)) {
                        $companyLogo .= '?v=' . filemtime($logoDiskPath);
                    }
                }
            }
        }
    } catch (Throwable $e) {
        // Fallback silently to default static logo if DB read fails
    }

    $routes = [
        '/' => [
            'title' => 'ARZU EVENT | Luxury Weddings & Corporate Events',
            'description' => 'Premier event management company in Kolkata & across India crafting luxury destination weddings, corporate summits, product launches, and private galas.',
            'canonical' => 'https://arzuevent.com/',
            'image' => 'https://arzuevent.com/assets/hero-pataka.jpg',
            'robots' => 'index, follow',
            'status' => 200,
        ],
        '/services' => [
            'title' => 'Event Services | ARZU EVENT',
            'description' => "Explore ARZU EVENT's three focused event services: Corporate Events & MICE, Luxury & Destination Weddings, and Private & Social Celebrations across Kolkata and India.",
            'canonical' => 'https://arzuevent.com/services',
            'image' => 'https://arzuevent.com/assets/hero-party.jpg',
            'robots' => 'index, follow',
            'status' => 200,
        ],
        '/services/corporate' => [
            'title' => 'Corporate Events & MICE | ARZU EVENT',
            'description' => 'Precision-managed corporate conferences, annual awards galas, AGMs, and leadership offsites across Kolkata and India.',
            'canonical' => 'https://arzuevent.com/services/corporate',
            'image' => 'https://arzuevent.com/assets/hero-awards.jpg',
            'robots' => 'index, follow',
            'status' => 200,
        ],
        '/services/wedding' => [
            'title' => 'Luxury & Destination Weddings | ARZU EVENT',
            'description' => 'End-to-end palace, resort, and heritage wedding planning with complete guest hospitality across India.',
            'canonical' => 'https://arzuevent.com/services/wedding',
            'image' => 'https://arzuevent.com/assets/hero-pataka.jpg',
            'robots' => 'index, follow',
            'status' => 200,
        ],
        '/services/weddings' => [
            'title' => 'Luxury & Destination Weddings | ARZU EVENT',
            'description' => 'End-to-end palace, resort, and heritage wedding planning with complete guest hospitality across India.',
            'canonical' => 'https://arzuevent.com/services/weddings',
            'image' => 'https://arzuevent.com/assets/hero-pataka.jpg',
            'robots' => 'index, follow',
            'status' => 200,
        ],
        '/services/social' => [
            'title' => 'Private & Social Celebrations | ARZU EVENT',
            'description' => 'Milestone birthdays, anniversaries, and intimate family celebrations styled with personal warmth.',
            'canonical' => 'https://arzuevent.com/services/social',
            'image' => 'https://arzuevent.com/assets/hero-party.jpg',
            'robots' => 'index, follow',
            'status' => 200,
        ],
        '/gallery' => [
            'title' => 'Event Gallery | ARZU EVENT',
            'description' => "Browse ARZU EVENT's curated portfolio of royal destination weddings in Udaipur & Jaipur, global corporate summits, 4K film teasers, and client reviews.",
            'canonical' => 'https://arzuevent.com/gallery',
            'image' => 'https://arzuevent.com/assets/hero-baraat.jpg',
            'robots' => 'index, follow',
            'status' => 200,
        ],
        '/process-faq' => [
            'title' => 'Event Planning Process & FAQ | ARZU EVENT',
            'description' => "Explore ARZU EVENT's 4-phase event planning process, 3D spatial design, booking timelines, destination logistics, transparent pricing, and Plan B safety.",
            'canonical' => 'https://arzuevent.com/process-faq',
            'image' => 'https://arzuevent.com/assets/hero-pataka.jpg',
            'robots' => 'index, follow',
            'status' => 200,
        ],
        '/about' => [
            'title' => 'About Arzu Event | Established 2016 • Kolkata & Pan India',
            'description' => 'Turning Dreams into Experiences. Established in 2016 in Kolkata by Alauddin Sk & Sabana Azmi, Arzu Event delivers weddings, destination weddings & corporate events across India.',
            'canonical' => 'https://arzuevent.com/about',
            'image' => 'https://arzuevent.com/assets/hero-pataka.jpg',
            'robots' => 'index, follow',
            'status' => 200,
        ],
        '/contact' => [
            'title' => 'Contact & Consultation | ARZU EVENT Kolkata',
            'description' => 'Book a consultation with ARZU EVENT in Ultodanga, Bidhannagar, Kolkata 700067. Call 7063376801 or 7908604826 for luxury weddings and corporate events.',
            'canonical' => 'https://arzuevent.com/contact',
            'image' => 'https://arzuevent.com/assets/hero-pataka.jpg',
            'robots' => 'index, follow',
            'status' => 200,
        ],
        '/upload' => [
            'title' => 'Staff Portfolio Upload Portal | ARZU EVENT',
            'description' => 'Internal ARZU EVENT staff portal for publishing portfolio works.',
            'canonical' => 'https://arzuevent.com/upload',
            'image' => 'https://arzuevent.com/assets/hero-pataka.jpg',
            'robots' => 'noindex, nofollow',
            'status' => 200,
        ],
        '/privacy-policy' => [
            'title' => 'Privacy Policy | ARZU EVENT',
            'description' => 'Privacy Policy for ARZU EVENT website, billing software, and event management services in India.',
            'canonical' => 'https://arzuevent.com/privacy-policy',
            'image' => 'https://arzuevent.com/assets/logo.jpg',
            'robots' => 'index, follow',
            'status' => 200,
        ],
        '/terms-and-conditions' => [
            'title' => 'Terms & Conditions | ARZU EVENT',
            'description' => 'Terms & Conditions, GST & payment milestones, and service agreement for ARZU EVENT.',
            'canonical' => 'https://arzuevent.com/terms-and-conditions',
            'image' => 'https://arzuevent.com/assets/logo.jpg',
            'robots' => 'index, follow',
            'status' => 200,
        ],
        '/refund-cancellation-policy' => [
            'title' => 'Refund & Cancellation Policy | ARZU EVENT',
            'description' => 'Event cancellation retention schedule, rescheduling rules, and payment gateway refund timelines for ARZU EVENT.',
            'canonical' => 'https://arzuevent.com/refund-cancellation-policy',
            'image' => 'https://arzuevent.com/assets/logo.jpg',
            'robots' => 'index, follow',
            'status' => 200,
        ],
    ];

    $meta = $routes[$normalized] ?? [
        'title' => 'Page Not Found | ARZU EVENT',
        'description' => 'The requested page could not be found on ARZU EVENT. Explore our luxury event services, portfolio, and consultation desk.',
        'canonical' => 'https://arzuevent.com/404',
        'image' => 'https://arzuevent.com/assets/hero-pataka.jpg',
        'robots' => 'noindex, nofollow',
        'status' => 404,
    ];

    $html = file_get_contents($distHtmlPath);
    if ($html !== false) {
        $eTitle = htmlspecialchars($meta['title'], ENT_QUOTES, 'UTF-8');
        $eDesc = htmlspecialchars($meta['description'], ENT_QUOTES, 'UTF-8');
        $eCanonical = htmlspecialchars($meta['canonical'], ENT_QUOTES, 'UTF-8');
        $eImage = htmlspecialchars($meta['image'], ENT_QUOTES, 'UTF-8');
        $eRobots = htmlspecialchars($meta['robots'], ENT_QUOTES, 'UTF-8');

        $eLogo = htmlspecialchars($companyLogo, ENT_QUOTES, 'UTF-8');

        $html = preg_replace('/<title>.*?<\/title>/s', "<title>{$eTitle}</title>", $html, 1);
        $html = preg_replace('/<meta name="description" content="[^"]*"\s*\/?>/', "<meta name=\"description\" content=\"{$eDesc}\" />", $html, 1);
        $html = preg_replace('/<meta name="robots" content="[^"]*"\s*\/?>/', "<meta name=\"robots\" content=\"{$eRobots}\" />", $html, 1);
        $html = preg_replace('/<link rel="canonical" href="[^"]*"\s*\/?>/', "<link rel=\"canonical\" href=\"{$eCanonical}\" />", $html, 1);
        $html = preg_replace('/<link rel="icon"[^>]*\/?>/', "<link rel=\"icon\" href=\"{$eLogo}\" />", $html, 1);
        $html = preg_replace('/<link rel="apple-touch-icon"[^>]*\/?>/', "<link rel=\"apple-touch-icon\" href=\"{$eLogo}\" />", $html, 1);
        $html = preg_replace('/<meta property="og:title" content="[^"]*"\s*\/?>/', "<meta property=\"og:title\" content=\"{$eTitle}\" />", $html, 1);
        $html = preg_replace('/<meta property="og:description" content="[^"]*"\s*\/?>/', "<meta property=\"og:description\" content=\"{$eDesc}\" />", $html, 1);
        $html = preg_replace('/<meta property="og:url" content="[^"]*"\s*\/?>/', "<meta property=\"og:url\" content=\"{$eCanonical}\" />", $html, 1);
        $html = preg_replace('/<meta property="og:image" content="[^"]*"\s*\/?>/', "<meta property=\"og:image\" content=\"{$eImage}\" />", $html, 1);
        $html = preg_replace('/<meta name="twitter:title" content="[^"]*"\s*\/?>/', "<meta name=\"twitter:title\" content=\"{$eTitle}\" />", $html, 1);
        $html = preg_replace('/<meta name="twitter:description" content="[^"]*"\s*\/?>/', "<meta name=\"twitter:description\" content=\"{$eDesc}\" />", $html, 1);
        $html = preg_replace('/<meta name="twitter:image" content="[^"]*"\s*\/?>/', "<meta name=\"twitter:image\" content=\"{$eImage}\" />", $html, 1);
    }

    http_response_code($meta['status']);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-cache, must-revalidate');
    echo $html;
    exit();
}
