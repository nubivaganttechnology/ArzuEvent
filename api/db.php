<?php
require_once __DIR__ . '/config.php';

function getDbConnection() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    try {
        if (DB_DRIVER === 'sqlite') {
            $dbDir = dirname(SQLITE_FILE);
            if (!is_dir($dbDir)) {
                mkdir($dbDir, 0755, true);
            }
            $dsn = 'sqlite:' . SQLITE_FILE;
            $pdo = new PDO($dsn);
        } else {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS);
        }

        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        // Auto-initialize tables and seeds if not exists
        initializeDatabase($pdo);

        return $pdo;
    } catch (PDOException $e) {
        error_log("Database connection failed: " . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'Database service temporarily unavailable'
        ], 500);
    }
}

function initializeDatabase(PDO $pdo) {
    $isSqlite = (DB_DRIVER === 'sqlite');
    $autoIncrement = $isSqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';

    // 1. Admins Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
        id $autoIncrement,
        username VARCHAR(50) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        email VARCHAR(120),
        role VARCHAR(30) DEFAULT 'admin',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 1b. API Tokens Table (for Desktop/Mobile Billing Software auth)
    $pdo->exec("CREATE TABLE IF NOT EXISTS api_tokens (
        id $autoIncrement,
        token VARCHAR(120) NOT NULL UNIQUE,
        admin_id INTEGER NOT NULL,
        expires_at VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 2. Projects / Portfolio Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS projects (
        id $autoIncrement,
        title VARCHAR(200) NOT NULL,
        category VARCHAR(50) NOT NULL,
        type VARCHAR(20) NOT NULL DEFAULT 'image',
        client_name VARCHAR(150) NOT NULL,
        client_logo VARCHAR(255),
        venue VARCHAR(150),
        scope VARCHAR(200),
        services_delivered TEXT,
        cover_image TEXT NOT NULL,
        gallery_images TEXT,
        youtube_id VARCHAR(50),
        featured INTEGER DEFAULT 0,
        display_order INTEGER DEFAULT 0,
        is_published INTEGER DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 3. Reviews Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS reviews (
        id $autoIncrement,
        client_name VARCHAR(100) NOT NULL,
        company_or_role VARCHAR(150),
        project_id INTEGER,
        event_title VARCHAR(150),
        stars INTEGER NOT NULL DEFAULT 5,
        review_text TEXT NOT NULL,
        avatar_url VARCHAR(255),
        verified INTEGER DEFAULT 1,
        display_order INTEGER DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 4. Partner & Client Brands Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS brands (
        id $autoIncrement,
        brand_name VARCHAR(150) NOT NULL,
        logo_url TEXT NOT NULL,
        category VARCHAR(50) DEFAULT 'Corporate Client',
        display_order INTEGER DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 5. Inquiries / Leads Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS inquiries (
        id $autoIncrement,
        name VARCHAR(100) NOT NULL,
        phone VARCHAR(30) NOT NULL,
        email VARCHAR(120) NOT NULL,
        event_type VARCHAR(50),
        event_date VARCHAR(50),
        guest_count VARCHAR(50),
        budget_range VARCHAR(50),
        venue_city VARCHAR(100),
        message TEXT,
        status VARCHAR(30) DEFAULT 'new',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 6. Billing Clients Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS clients (
        id $autoIncrement,
        name VARCHAR(120) NOT NULL,
        client_type VARCHAR(30) DEFAULT 'corporate',
        company_name VARCHAR(150),
        designation VARCHAR(120),
        company_logo TEXT,
        phone VARCHAR(30) NOT NULL,
        email VARCHAR(120),
        gstin VARCHAR(30),
        address TEXT,
        city VARCHAR(100),
        state VARCHAR(100),
        pincode VARCHAR(20),
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 7. Billing Events Projects Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS billing_events (
        id $autoIncrement,
        client_id INTEGER DEFAULT 0,
        client_name VARCHAR(150),
        event_name VARCHAR(200) NOT NULL,
        event_type VARCHAR(50) DEFAULT 'wedding',
        event_date VARCHAR(50),
        venue VARCHAR(200),
        target_budget DECIMAL(12,2) DEFAULT 0,
        status VARCHAR(30) DEFAULT 'confirmed',
        total_billed DECIMAL(12,2) DEFAULT 0,
        total_received DECIMAL(12,2) DEFAULT 0,
        total_expenses DECIMAL(12,2) DEFAULT 0,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 8. Quotations Table (Full 36+ columns matching Flutter Quotation model)
    $longTextType = $isSqlite ? 'TEXT' : 'LONGTEXT';
    $pdo->exec("CREATE TABLE IF NOT EXISTS quotations (
        id $autoIncrement,
        quotation_no VARCHAR(50) NOT NULL UNIQUE,
        quotation_type VARCHAR(40) DEFAULT 'quotation',
        quotation_date VARCHAR(50),
        valid_until VARCHAR(50),
        client_id INTEGER DEFAULT 0,
        client_name VARCHAR(150),
        client_company VARCHAR(150),
        client_phone VARCHAR(40),
        client_email VARCHAR(120),
        client_address TEXT,
        client_gstin VARCHAR(30),
        event_id INTEGER DEFAULT 0,
        event_title VARCHAR(200),
        venue VARCHAR(200),
        event_date VARCHAR(50),
        items_json $longTextType,
        subtotal DECIMAL(12,2) DEFAULT 0,
        discount_amount DECIMAL(12,2) DEFAULT 0,
        taxable_amount DECIMAL(12,2) DEFAULT 0,
        tax_percent DECIMAL(5,2) DEFAULT 18.00,
        tax_amount DECIMAL(12,2) DEFAULT 0,
        grand_total DECIMAL(12,2) DEFAULT 0,
        advance_percent_required DECIMAL(5,2) DEFAULT 50.00,
        estimated_vendor_cost DECIMAL(12,2) DEFAULT 0,
        terms_and_conditions TEXT,
        bank_name VARCHAR(150),
        account_no VARCHAR(80),
        branch_ifsc VARCHAR(40),
        status VARCHAR(30) DEFAULT 'sent',
        advance_paid_amount DECIMAL(12,2) DEFAULT 0,
        advance_payment_date VARCHAR(50),
        advance_payment_mode VARCHAR(80),
        advance_payment_ref VARCHAR(120),
        converted_invoice_id INTEGER,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 9. Invoices & Proformas Table (Full columns matching Flutter Invoice model)
    $pdo->exec("CREATE TABLE IF NOT EXISTS invoices (
        id $autoIncrement,
        invoice_no VARCHAR(50) NOT NULL UNIQUE,
        invoice_date VARCHAR(50),
        event_date VARCHAR(50),
        bill_to VARCHAR(200),
        address TEXT,
        gstin VARCHAR(30),
        hotel VARCHAR(200),
        location VARCHAR(200),
        place_of_supply VARCHAR(100),
        reverse_charge VARCHAR(20) DEFAULT 'NO',
        quotation_id INTEGER,
        client_id INTEGER DEFAULT 0,
        event_id INTEGER DEFAULT 0,
        invoice_type VARCHAR(30) DEFAULT 'proforma',
        subtotal DECIMAL(12,2) DEFAULT 0,
        taxable_amount DECIMAL(12,2) DEFAULT 0,
        cgst DECIMAL(12,2) DEFAULT 0,
        sgst DECIMAL(12,2) DEFAULT 0,
        tax_percent DECIMAL(5,2) DEFAULT 18.00,
        tax_amount DECIMAL(12,2) DEFAULT 0,
        total_tax DECIMAL(12,2) DEFAULT 0,
        grand_total DECIMAL(12,2) DEFAULT 0,
        total_amount_after_tax DECIMAL(12,2) DEFAULT 0,
        amount_in_words TEXT,
        bank_name VARCHAR(150),
        account_no VARCHAR(80),
        branch_ifsc VARCHAR(40),
        advance_requested DECIMAL(12,2) DEFAULT 0,
        amount_paid DECIMAL(12,2) DEFAULT 0,
        status VARCHAR(30) DEFAULT 'unpaid',
        due_date VARCHAR(50),
        razorpay_payment_link TEXT,
        razorpay_link_id VARCHAR(100),
        estimated_vendor_cost DECIMAL(12,2) DEFAULT 0,
        items_json $longTextType,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 10. Client Payments (Inward Ledger Entries)
    $pdo->exec("CREATE TABLE IF NOT EXISTS payments (
        id $autoIncrement,
        client_id INTEGER NOT NULL,
        event_id INTEGER,
        invoice_id INTEGER,
        payment_date VARCHAR(50) NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        payment_mode VARCHAR(50) DEFAULT 'UPI',
        reference_no VARCHAR(100),
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 11. Event Direct Expenses & Investments (Outward Vendor Bills)
    $pdo->exec("CREATE TABLE IF NOT EXISTS expenses (
        id $autoIncrement,
        event_id INTEGER DEFAULT 0,
        event_name VARCHAR(200),
        quotation_no VARCHAR(50),
        invoice_no VARCHAR(50),
        vendor_name VARCHAR(150) NOT NULL,
        category VARCHAR(100) NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        expense_date VARCHAR(50) NOT NULL,
        payment_status VARCHAR(30) DEFAULT 'paid',
        payment_mode VARCHAR(50) DEFAULT 'Bank Transfer',
        bill_no VARCHAR(100),
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    ensureBillingSchemaColumns($pdo);

    // 12. Billing Settings & Config
    $pdo->exec("CREATE TABLE IF NOT EXISTS billing_settings (
        id $autoIncrement,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value TEXT
    )");

    // 13. Website CMS Content & Configuration (controls entire public website)
    $pdo->exec("CREATE TABLE IF NOT EXISTS website_content (
        id $autoIncrement,
        content_key VARCHAR(100) UNIQUE NOT NULL,
        content_value LONGTEXT NOT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 14. Security Rate Limiting (Login brute-force & Inquiry flood control)
    $pdo->exec("CREATE TABLE IF NOT EXISTS rate_limits (
        rate_key VARCHAR(160) PRIMARY KEY,
        window_start INTEGER NOT NULL,
        hit_count INTEGER NOT NULL DEFAULT 0,
        blocked_until INTEGER NOT NULL DEFAULT 0
    )");

    // Ensure a unique per-install API key exists in billing_settings (never reuse weak hardcoded defaults)
    $stApiKey = $pdo->prepare("SELECT setting_value FROM billing_settings WHERE setting_key = 'api_secret_key'");
    $stApiKey->execute();
    $existingApiKey = trim((string)$stApiKey->fetchColumn());
    $weakKeys = ['', 'arzu_admin_secret', 'arzu_admin_secret_2026_secure'];
    if (in_array($existingApiKey, $weakKeys, true)) {
        upsertBillingSetting($pdo, 'api_secret_key', 'arzu_key_' . bin2hex(random_bytes(24)));
    }
    // Remove any leaked camelCase secret rows synced from legacy clients
    $pdo->exec("DELETE FROM billing_settings WHERE setting_key IN ('apiSecretKey', 'authToken')");

    // Seed default admin if table is empty
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM admins");
    $adminCount = $stmt->fetch()['count'];
    if ($adminCount == 0) {
        $defaultPassword = password_hash('arzu@2026', PASSWORD_DEFAULT);
        $insertAdmin = $pdo->prepare("INSERT INTO admins (username, password_hash, full_name, email) VALUES (?, ?, ?, ?)");
        $insertAdmin->execute(['admin', $defaultPassword, 'ARZU Operations Director', 'eventarzu@gmail.com']);
    }

    // Seed default projects if table is empty
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM projects");
    $projectCount = $stmt->fetch()['count'];
    if ($projectCount == 0) {
        seedInitialData($pdo);
    }

    // Seed billing initial data if clients table is empty
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM clients");
    $clientCount = $stmt->fetch()['count'];
    if ($clientCount == 0) {
        seedInitialBillingData($pdo);
    }

    // Seed website CMS content if website_content table is empty
    $stmtWeb = $pdo->query("SELECT COUNT(*) as count FROM website_content");
    $webCount = $stmtWeb->fetch()['count'];
    if ($webCount == 0) {
        seedInitialWebsiteContent($pdo);
    }
}

function upsertWebsiteContent(PDO $pdo, string $key, $value): void {
    $encoded = is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (DB_DRIVER === 'mysql') {
        $stmt = $pdo->prepare("INSERT INTO website_content (content_key, content_value, updated_at) VALUES (?, ?, CURRENT_TIMESTAMP) ON DUPLICATE KEY UPDATE content_value = VALUES(content_value), updated_at = CURRENT_TIMESTAMP");
    } else {
        $stmt = $pdo->prepare("INSERT INTO website_content (content_key, content_value, updated_at) VALUES (?, ?, CURRENT_TIMESTAMP) ON CONFLICT(content_key) DO UPDATE SET content_value = excluded.content_value, updated_at = CURRENT_TIMESTAMP");
    }
    $stmt->execute([$key, $encoded]);
}

function getDefaultWebsiteContent(): array {
    return [
        'company_info' => [
            'name' => 'ARZU EVENT',
            'tagline' => 'WE CREATE. YOU CELEBRATE.',
            'logo' => '/assets/logo.jpg',
            'phone' => '+91 70633 76801',
            'secondaryPhone' => '+91 79086 04826',
            'mobile' => '+91 70633 76801',
            'whatsapp' => '917063376801',
            'email' => 'eventarzu@gmail.com',
            'address' => 'Ultodanga, Bidhannagar, Kolkata - 700067',
            'googleMapsUrl' => 'https://www.google.com/maps/search/?api=1&query=Ultodanga,+Bidhannagar,+Kolkata+700067',
            'hours' => 'Mon - Sat: 10:00 AM - 7:00 PM (IST)',
            'footerBio' => 'Full-service luxury event architecture — delivering high-impact corporate summits, product reveals, and royal destination weddings across India.',
            'experienceYears' => '12+',
            'eventsOrganized' => '650+',
            'clientSatisfaction' => '99%',
            'partnerVenues' => '45+',
            'socials' => [
                'instagram' => 'https://instagram.com/arzuevent',
                'facebook' => 'https://facebook.com/arzuevent',
                'youtube' => 'https://youtube.com/@arzuevent',
                'linkedin' => 'https://linkedin.com/company/arzu-event',
            ],
            'presenceCities' => [
                'Kolkata', 'Hyderabad', 'Udaipur', 'Jaipur', 'Goa', 'Mumbai', 'Delhi NCR', 'Bengaluru', 'Chennai'
            ],
        ],
        'home_content' => [
            'heroTitlePrefix' => 'Where We Craft Every Moment Into a',
            'heroTitleHighlight' => 'Masterpiece',
            'heroSubtitle' => 'From high-stakes corporate summits and product launches to royal destination weddings, we unite architectural design with military-grade execution.',
            'heroScenes' => [
                [
                    'src' => '/assets/hero-pataka.jpg',
                    'webp' => '/assets/hero-pataka.webp',
                    'alt' => 'Grand palace wedding celebration with cold pyro sparklers and illuminated architecture',
                    'label' => '01 • Pataka Cold Pyro & Palace Celebration',
                    'effect' => 'pyro',
                ],
                [
                    'src' => '/assets/hero-baraat.jpg',
                    'webp' => '/assets/hero-baraat.webp',
                    'alt' => 'Royal Indian baraat procession with traditional band and festive lighting',
                    'label' => '02 • Royal Indian Band Party & Baraat',
                    'effect' => 'petals',
                ],
                [
                    'src' => '/assets/hero-party.jpg',
                    'webp' => '/assets/hero-party.webp',
                    'alt' => 'High-energy live concert stage and gala dancefloor lighting production',
                    'label' => '03 • High-Energy Concert & Gala Dancefloor',
                    'effect' => 'confetti',
                ],
                [
                    'src' => '/assets/hero-awards.jpg',
                    'webp' => '/assets/hero-awards.webp',
                    'alt' => 'Corporate summit keynote stage and awards gala production',
                    'label' => '04 • Corporate Summit & Product Launch',
                    'effect' => 'none',
                ],
            ],
            'trustEyebrow' => 'The ARZU Standard',
            'trustTitle' => 'Why Discerning Hosts & Enterprises Trust Us',
            'trustSubtitle' => 'Exceptional events happen by relentless planning, creative passion, and technical precision.',
            'trustImage' => 'https://images.unsplash.com/photo-1511795409834-ef04bbd61622?auto=format&fit=crop&w=1200&q=80',
            'trustStatNumber' => '650+',
            'trustStatText' => 'Signature events orchestrated with zero unmanaged delays',
            'trustPillars' => [
                [
                    'title' => 'In-House Staging & Production Unit',
                    'desc' => 'No third-party markups or coordination delays. We own professional line arrays, intelligent trussing, and scenic fabrication.',
                ],
                [
                    'title' => 'Dedicated Host Shadow Coordinator',
                    'desc' => 'A dedicated coordinator by your side all day to ensure hospitality, attire assistance, and timing run without stress.',
                ],
                [
                    'title' => 'Mandatory Weather & Tech Plan B',
                    'desc' => 'Every outdoor venue has pre-engineered weatherproof backup structures and dual generator failovers.',
                ],
            ],
        ],
        'services' => [
            [
                'id' => 'corporate',
                'group' => 'corporate',
                'badge' => 'Corporate',
                'quoteKey' => 'corporate',
                'title' => 'Corporate Events & MICE',
                'subtitle' => 'Conferences, Awards Nights & Executive Summits',
                'shortDesc' => 'Precision-managed conferences, annual awards galas, AGMs, and leadership offsites engineered for seamless brand impact.',
                'heroImage' => 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=1400&q=85',
                'features' => [
                    'Conferences, Seminars & Townhalls',
                    'Awards Nights & Executive Galas',
                    'Delegate Registration & VIP Protocol',
                    'Corporate Offsites & Incentive Trips',
                ],
                'points' => [
                    ['lead' => 'Conferences & MICE', 'detail' => 'Delegate registration, hotel rooming, and multi-track session flow.'],
                    ['lead' => 'Awards & Gala Nights', 'detail' => 'Red-carpet protocol, trophy reveals, and crisp live show calling.'],
                    ['lead' => 'Keynote Staging & AV', 'detail' => 'Broadcast-grade screens, crisp acoustics, and seamless hybrid streaming.'],
                    ['lead' => 'Executive Offsites', 'detail' => 'Curated leadership retreats, travel logistics, and team experiences.'],
                ],
            ],
            [
                'id' => 'weddings',
                'group' => 'weddings',
                'badge' => 'Wedding',
                'quoteKey' => 'wedding',
                'title' => 'Luxury & Destination Weddings',
                'subtitle' => 'Complete Wedding Planning & Hospitality',
                'shortDesc' => 'End-to-end palace, resort, and heritage wedding planning—from venue scouting and ceremonies to 5-star guest hospitality.',
                'heroImage' => 'https://images.unsplash.com/photo-1587271407850-8d438ca9fdf2?auto=format&fit=crop&w=1400&q=85',
                'features' => [
                    'Venue Scouting & Destination Logistics',
                    'Bespoke Mandap & Floral Scenography',
                    'VIP Guest Transfers & Shadow Coordinators',
                    'Traditional Rituals & Grand Receptions',
                ],
                'points' => [
                    ['lead' => 'Venue & Destination Logistics', 'detail' => 'Palace, beach, and resort sourcing with airport fleets & check-in desks.'],
                    ['lead' => 'Ceremony & Mandap Design', 'detail' => 'Custom architectural mandaps, mirror aisles, and thematic reception decor.'],
                    ['lead' => 'Guest Hospitality & RSVP', 'detail' => '24/7 welcome lounges, curated hampers, and hotel rooming management.'],
                    ['lead' => 'Host Shadow Team', 'detail' => 'Dedicated coordinators guiding the couple and families stress-free.'],
                ],
            ],
            [
                'id' => 'social',
                'group' => 'social',
                'badge' => 'Social',
                'quoteKey' => 'social',
                'title' => 'Private & Social Celebrations',
                'subtitle' => 'Birthdays, Anniversaries & Family Milestones',
                'shortDesc' => 'Intimate candlelit anniversaries, milestone birthdays, sundowners, and bespoke social gatherings styled with personal warmth.',
                'heroImage' => 'https://images.unsplash.com/photo-1464366400600-7168b8af9bc3?auto=format&fit=crop&w=1400&q=85',
                'features' => [
                    'Milestone Birthdays & Golden Jubilees',
                    'Anniversary Soirees & Family Gatherings',
                    'Custom Theme Styling & Table Decor',
                    'Effortless On-Site Guest Coordination',
                ],
                'points' => [
                    ['lead' => 'Birthdays & Anniversaries', 'detail' => 'From intimate family dinners to grand 25th and 50th milestone celebrations.'],
                    ['lead' => 'Theme & Decor Styling', 'detail' => 'Thoughtful floral tablescapes, ambient lighting, and custom venue styling.'],
                    ['lead' => 'Hospitality & Culinary Flow', 'detail' => 'Curated menu coordination, interactive counters, and warm guest service.'],
                    ['lead' => 'Effortless On-Site Control', 'detail' => 'End-to-end vendor timing and host support so you enjoy every moment.'],
                ],
            ],
        ],
        'packages' => [
            [
                'title' => 'Turnkey A-to-Z Planning',
                'subtitle' => 'Complete Peace of Mind',
                'desc' => 'From finding the dream venue to the final farewell gift, our team manages every single moving part.',
                'highlights' => ['Full Concept & Thematic Design', 'All Vendor Contracts & Negotiations', 'Hospitality, Logistics & Transfers', 'Comprehensive Day-of Show Calling', 'Unlimited Consultations'],
                'recommendedFor' => 'Destination weddings & Large corporate summits',
                'popular' => false,
            ],
            [
                'title' => 'Styling & Venue Design',
                'subtitle' => 'Visual Grandeur',
                'desc' => 'You have chosen the venue and vendors; we step in to craft the decor, mandap or stage aesthetics, and guest experience.',
                'highlights' => ['Stage, Mandap & Entrance Scenography', 'Intelligent Mood & Architectural Lighting', 'Exotic Floral Installations', 'Venue Setup & Tear-down'],
                'recommendedFor' => 'Weddings, Social Celebrations & Corporate Galas',
                'popular' => true,
            ],
            [
                'title' => 'Day-Of Coordination',
                'subtitle' => 'Smooth Run-of-Show',
                'desc' => 'You organized the pieces; we step in 3 weeks prior to take over vendor calls, rehearsals, and on-site timeline enforcement.',
                'highlights' => ['Master Timeline Scheduling', 'Vendor Check-in & Sound Checks', 'VIP Guest Protocol & Ushering', '12-Hour On-site Floor Direction'],
                'recommendedFor' => 'Weddings, Social Milestones & Corporate Conferences',
                'popular' => false,
            ],
        ],
        'service_matrix' => [
            [
                'id' => 'corporate',
                'title' => 'Corporate Events & MICE',
                'subtitle' => 'Enterprises, Brands & Conferences',
                'ctaLabel' => 'Request Corporate Quote',
                'featured' => false,
                'items' => [
                    'Annual General Meetings (AGMs) & Townhalls',
                    'MICE, International Summits & Seminars',
                    'Awards Nights & Executive Gala Dinners',
                    'Leadership Offsites & Incentive Retreats',
                    'Delegate Registration & VIP Protocol',
                    'Keynote Staging & Hybrid Broadcasts',
                ],
            ],
            [
                'id' => 'weddings',
                'title' => 'Weddings & Social',
                'subtitle' => 'Palace Nuptials & Family Milestones',
                'ctaLabel' => 'Request Wedding / Social Quote',
                'featured' => true,
                'items' => [
                    'Destination Wedding Planning & Venue Scouting',
                    'Bespoke Mandap & Reception Scenography',
                    'Milestone Birthdays & Golden Anniversaries',
                    'Guest RSVP, Airport Chauffeurs & Check-In',
                    'Dedicated Bridal & Family Shadow Protocol',
                    'Multi-Day Venue & Vendor Orchestration',
                ],
            ],
            [
                'id' => 'production',
                'title' => 'Hospitality & Execution',
                'subtitle' => 'Design, Operations & Peace of Mind',
                'ctaLabel' => 'Request Consultation',
                'featured' => false,
                'items' => [
                    '3D Spatial Renders & Moodboard Planning',
                    'VIP Guest Transfers, Rooming & Concierge',
                    'Clear-Span Waterproof Backup Structures',
                    'Dual Silent Generator & Technical Failovers',
                    'VIP Security, Valet & Crowd Management',
                    'Permissions, Licensing & Show Calling',
                ],
            ],
        ],
        'work_process' => [
            ['step' => '01', 'title' => 'Discovery & Concept', 'desc' => 'We decode your vision, guest count, cultural must-haves, and budget.'],
            ['step' => '02', 'title' => '3D Design & Budgeting', 'desc' => 'Realistic 3D staging renders, floral palettes, and transparent itemized pricing.'],
            ['step' => '03', 'title' => 'Vendors & Rehearsals', 'desc' => 'Handpicked caterers, lighting engineers, celebrity artists, and cue sheets.'],
            ['step' => '04', 'title' => 'Flawless Execution', 'desc' => 'Our on-site controllers run the show minute-by-minute while you celebrate.'],
        ],
        'detailed_process' => [
            [
                'step' => '01',
                'title' => 'Discovery & Vision Alignment',
                'timeline' => 'Phase 1: Concept & Briefing',
                'desc' => 'Every great celebration begins with deep listening. We decode your aesthetic inclinations, cultural must-haves, hospitality expectations, and fiscal parameters.',
                'deliverables' => ['Comprehensive Event Brief', 'Preliminary Budget Range', 'Atmosphere & Mood Concept Alignment'],
            ],
            [
                'step' => '02',
                'title' => '3D Spatial Design & Transparent Budgeting',
                'timeline' => 'Phase 2: 3D Visualization',
                'desc' => 'Our architectural team produces realistic 3D spatial renders of your mandap, main stage, entrance arches, and table settings. You see the event before it is built.',
                'deliverables' => ['3D Staging & Floor Plan Renders', 'Material & Floral Sample Boards', 'Itemized Line-by-Line Budget'],
            ],
            [
                'step' => '03',
                'title' => 'Curation, Rehearsals & Production',
                'timeline' => 'Phase 3: Production Curation',
                'desc' => 'From coordinating celebrity performance contracts and menu tastings to sound checks and structural rigging, our team orchestrates every single detail.',
                'deliverables' => ['Minute-by-Minute Run-of-Show Schedule', 'Vendor SLA & Backup Generator Verification', 'Host Shadow Protocol Briefing'],
            ],
            [
                'step' => '04',
                'title' => 'Master Day-Of Floor Direction',
                'timeline' => 'Phase 4: Day-of Execution',
                'desc' => 'On the big day, our walkie-talkie-equipped floor controllers manage the run-down seamlessly. You sip champagne, receive compliments, and soak in your milestone.',
                'deliverables' => ['100% On-Time Cue Execution', 'VIP Guest Concierge & Luggage Transfers', 'Post-Event Inventory & Vendor Reconciliation'],
            ],
        ],
        'faqs' => [
            [
                'q' => 'How far in advance should we book ARZU EVENT?',
                'a' => 'For weddings and large corporate conventions (300+ guests), we recommend booking 3 to 6 months in advance to secure preferred venues and top artists. For social gatherings and private parties, 3 to 6 weeks is usually sufficient.',
            ],
            [
                'q' => 'Do you handle events outside your home city?',
                'a' => 'Yes! Over 40% of our portfolio consists of destination weddings and interstate summits across Udaipur, Jaipur, Goa, Kerala, and international destinations like Dubai and Thailand. We manage all travel, guest transfers, and local vendor sourcing.',
            ],
            [
                'q' => 'Can you customize services to match our specific budget?',
                'a' => 'Absolutely. We pride ourselves on transparent budgeting. During our discovery phase, we understand your budget parameters and tailor our decor concepts, vendor tiers, and entertainment recommendations without compromising quality.',
            ],
            [
                'q' => 'What makes ARZU EVENT different from other event planners?',
                'a' => "Unlike middlemen who simply outsource, we maintain an in-house production unit for custom staging, lighting, and floral styling. Plus, our dedicated 'Shadow Coordinator' protocol ensures the host family or corporate executives are pampered and worry-free.",
            ],
            [
                'q' => 'What happens if there is unexpected rain or an emergency?',
                'a' => "Every outdoor plan we create includes a pre-approved 'Plan B' (such as waterproof clear-span german canopies or banquet shifts). Our technical team always has backup power generators, duplicate AV consoles, and on-site medical first aid.",
            ],
        ],
        'about_content' => [
            'heroEyebrow' => 'Established in 2016 • Based in Kolkata • Serving Across India',
            'heroTitle' => 'About Arzu Event',
            'heroSubtitle' => 'Turning Dreams into Experiences. Creating Memories for a Lifetime.',
            'heroSummary' => 'Headquartered in Kolkata and serving clients across India since 2016 — blending formal hospitality heritage, creative design vision, and dedicated on-site execution.',
            'whoWeAreEyebrow' => 'Who We Are',
            'whoWeAreTitle' => 'Creating Experiences That Become Cherished Memories',
            'whoWeAreParagraphs' => [
                'Arzu Event is a professional event management and wedding planning company headquartered in Kolkata, West Bengal, offering comprehensive event management services across India.',
                'Established in 2016, Arzu Event brings together professional hospitality expertise, creative vision, meticulous planning and dedicated execution to transform ordinary occasions into extraordinary experiences.',
                'From elegant weddings and breathtaking destination weddings to sophisticated corporate gatherings and memorable social celebrations, we approach every event with passion, professionalism and attention to detail.',
                'We believe that every occasion tells a unique story. Our purpose is to understand your vision, bring your ideas to life and create experiences that reflect your personality, aspirations and expectations.',
            ],
            'whoWeAreQuote' => 'At Arzu Event, we don\'t just organise events — we create experiences that become cherished memories.',
            'journeyEyebrow' => 'Our Journey',
            'journeyMilestones' => [
                [
                    'badge' => '2016 • The Foundation',
                    'text' => 'Established in 2016 under the leadership of Alauddin Sk and Sabana Azmi, uniting hospitality management expertise and dedicated event planning.',
                ],
                [
                    'badge' => 'Hospitality-First Approach',
                    'text' => 'With a foundation rooted in hospitality, we combine creativity, personalised planning, professional coordination and service excellence.',
                ],
                [
                    'badge' => 'Kolkata to Pan India',
                    'text' => 'Based in Kolkata and offering services across India, Arzu Event is committed to making every celebration distinctive, meaningful and memorable.',
                ],
            ],
            'storyEyebrow' => 'Who We Are & Our Journey',
            'storyTitle' => 'A Journey of Passion, Professionalism and Excellence Since 2016',
            'storyParagraph1' => 'Arzu Event is a professional event management and wedding planning company headquartered in Kolkata, West Bengal, offering comprehensive event management services across India. Established in 2016 under the leadership of Alauddin Sk and Sabana Azmi, Arzu Event brings together professional hospitality expertise, creative vision, meticulous planning and dedicated execution to transform ordinary occasions into extraordinary experiences.',
            'storyParagraph2' => 'From elegant weddings and breathtaking destination weddings to sophisticated corporate gatherings and memorable social celebrations, we approach every event with passion, professionalism and attention to detail. We believe that every occasion tells a unique story — at Arzu Event, we don\'t just organise events, we create experiences that become cherished memories.',
            'storyImage' => '/assets/founder-alauddin.jpg',
            'storyStat1Value' => 'Since 2016',
            'storyStat1Label' => 'Kolkata HQ • Hospitality Heritage',
            'storyStat2Value' => 'Pan India',
            'storyStat2Label' => 'Event & Wedding Coverage',
            'guaranteeTitle' => 'Hospitality-Led Precision',
            'guaranteeDesc' => 'Rooted in formal hotel management and 5-star hospitality training to deliver seamless guest experiences.',
            'valuesEyebrow' => 'Our Core Values',
            'valuesTitle' => 'Principles That Define Every Celebration',
            'coreValues' => [
                [
                    'title' => 'Professionalism',
                    'desc' => 'We believe in maintaining professional standards throughout every stage of event planning and execution.',
                ],
                [
                    'title' => 'Creativity',
                    'desc' => 'We embrace fresh ideas and thoughtful concepts to make every celebration unique.',
                ],
                [
                    'title' => 'Integrity',
                    'desc' => 'We value honesty, transparency and trust in our professional relationships.',
                ],
                [
                    'title' => 'Commitment',
                    'desc' => 'We approach every event with dedication, responsibility and attention to detail.',
                ],
                [
                    'title' => 'Customer Satisfaction',
                    'desc' => 'Our clients\' expectations and experiences remain at the heart of everything we do.',
                ],
            ],
            'missionTitle' => 'Our Mission',
            'missionDesc' => 'Our mission is to transform our clients\' visions into exceptional experiences through creative planning, professional management and dedicated execution. We strive to deliver personalised event solutions that reflect the individuality of every client while maintaining high standards of quality, professionalism and service excellence.',
            'visionTitle' => 'Our Vision',
            'visionDesc' => 'Our vision is to become one of India\'s most trusted and respected event management companies, recognised for creativity, innovation, hospitality excellence and customer satisfaction. We aspire to create meaningful experiences, build lasting client relationships and continuously raise the standards of professional event management.',
            'leaders' => [
                [
                    'name' => 'Alauddin Sk',
                    'role' => 'Founder & Managing Director',
                    'qualification' => 'BBM & MBA in Hotel Management',
                    'experience' => '5 Years with Starwood Hotels & Resorts & Marriott',
                    'image' => '/assets/founder-alauddin.jpg',
                    'bio' => [
                        'Alauddin Sk is the Founder and Managing Director of Arzu Event, bringing a strong academic foundation and professional experience in the hospitality and service industries.',
                        'Holding a Bachelor of Business Management (BBM) and a Master of Business Administration (MBA) in Hotel Management, he gained five years of professional hospitality experience with renowned hospitality brands, including Starwood Hotels & Resorts and Marriott, before establishing Arzu Event in 2016.',
                        'His professional background in hospitality has shaped the company\'s approach to service excellence, operational management and customer satisfaction. As Managing Director, he provides strategic leadership, oversees business operations and guides the company\'s growth, with a focus on maintaining professional standards and delivering exceptional client experiences. His vision is to establish Arzu Event as a trusted name in the Indian event management industry through innovation, professionalism and personalised service.',
                    ],
                ],
                [
                    'name' => 'Sabana Azmi',
                    'role' => 'Co-Founder & Managing Director',
                    'qualification' => 'Wedding Planning & Event Execution',
                    'experience' => 'Co-Founder Since 2016 • Execution & Coordination',
                    'image' => '/assets/founder-sabana.jpg',
                    'bio' => [
                        'Sabana Azmi is the Co-Founder and Managing Director of Arzu Event and has been an integral part of the company\'s journey since its establishment in 2016.',
                        'With a dedicated focus on wedding planning and event execution, she plays a key role in transforming creative concepts into beautifully coordinated celebrations. She leads the execution of wedding plans, ensuring that the various elements of each celebration come together through thoughtful coordination, careful planning and attention to detail.',
                        'Her commitment to understanding clients\' expectations, personalised experiences and seamless event execution contributes to the company\'s approach to creating memorable celebrations. As Managing Director, she works towards ensuring that every wedding reflects the unique vision and aspirations of the client.',
                    ],
                ],
            ],
            'whatWeDo' => [
                [
                    'title' => 'Wedding Planning & Management',
                    'desc' => 'We bring your dream wedding to life through personalised planning, creative concepts and professional coordination. From intimate ceremonies to grand celebrations, we focus on making every moment special.',
                ],
                [
                    'title' => 'Destination Weddings',
                    'desc' => 'Celebrate your love at a destination that reflects your dreams. Our destination wedding planning services bring together thoughtful arrangements, coordination and memorable experiences across India.',
                ],
                [
                    'title' => 'Corporate Events',
                    'desc' => 'We provide professional event management solutions for corporate gatherings, conferences, business celebrations and formal occasions, with a focus on organisation, professionalism and brand representation.',
                ],
                [
                    'title' => 'Social Events & Celebrations',
                    'desc' => 'From birthdays and anniversaries to private gatherings and special occasions, we help create personalised celebrations that bring people together and leave lasting memories.',
                ],
            ],
            'whyChoose' => [
                [
                    'title' => 'Established Since 2016',
                    'desc' => 'A dedicated journey in event management and wedding planning.',
                ],
                [
                    'title' => 'Professional Hospitality Background',
                    'desc' => 'Leadership supported by academic qualifications and experience with renowned hospitality brands.',
                ],
                [
                    'title' => 'Personalised Event Planning',
                    'desc' => 'Every event is approached according to the client\'s unique requirements and vision.',
                ],
                [
                    'title' => 'Creative Approach',
                    'desc' => 'Thoughtful concepts and attention to detail that make celebrations distinctive.',
                ],
                [
                    'title' => 'Dedicated Event Execution',
                    'desc' => 'Professional planning, coordination and management throughout the event.',
                ],
                [
                    'title' => 'Pan India Services',
                    'desc' => 'Event management solutions across India.',
                ],
                [
                    'title' => 'Client-Centric Philosophy',
                    'desc' => 'A commitment to understanding expectations and creating meaningful experiences.',
                ],
            ],
            'presenceTitle' => 'Rooted in Kolkata. Creating Experiences Across India.',
            'presenceDesc' => 'With our corporate office located in Kolkata, Arzu Event offers wedding planning and event management services across India. Whether you are planning a celebration in your hometown or dreaming of a destination wedding elsewhere in India, we are committed to bringing your vision to life.',
            'ctaEyebrow' => 'Arzu Event • Your Vision. Our Expertise. Unforgettable Experiences.',
            'ctaTitle' => 'Let\'s Create Something Extraordinary',
            'ctaSubtitle' => 'Every unforgettable celebration begins with an idea. Share your vision with us, and together we can transform it into an experience worth remembering.',
        ],
    ];
}

function seedInitialWebsiteContent(PDO $pdo): void {
    foreach (getDefaultWebsiteContent() as $key => $val) {
        upsertWebsiteContent($pdo, $key, $val);
    }
}

function seedInitialData(PDO $pdo) {
    // Projects Seed
    $projects = [
        [
            'title' => 'The Royal Rajputana Mandap',
            'category' => 'wedding',
            'type' => 'image',
            'client_name' => 'The Singhania Family',
            'client_logo' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=120&q=80',
            'venue' => 'The Leela Palace, Udaipur',
            'scope' => '450 Guests • 3-Day Royal Destination Wedding',
            'services_delivered' => json_encode(['Bespoke Floral Mandap', 'Architectural Lighting', 'Guest Hospitality & Transfers', 'Royal Welcome Procession']),
            'cover_image' => 'https://images.unsplash.com/photo-1587271407850-8d438ca9fdf2?auto=format&fit=crop&w=1200&q=80',
            'gallery_images' => json_encode([
                'https://images.unsplash.com/photo-1587271407850-8d438ca9fdf2?auto=format&fit=crop&w=1200&q=80',
                'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&w=1200&q=80',
                'https://images.unsplash.com/photo-1583939003579-730e3918a45a?auto=format&fit=crop&w=1200&q=80'
            ]),
            'youtube_id' => '',
            'featured' => 1,
            'display_order' => 1
        ],
        [
            'title' => 'TechNext Global Leadership Summit',
            'category' => 'corporate',
            'type' => 'image',
            'client_name' => 'TechNext Innovations & Enterprise Corp',
            'client_logo' => 'https://images.unsplash.com/photo-1551836022-d5d88e9218df?auto=format&fit=crop&w=120&q=80',
            'venue' => 'HITEX Exhibition Centre, Hyderabad',
            'scope' => '1,200 Delegates • 2-Day International Tech Summit',
            'services_delivered' => json_encode(['60ft Curved LED Screen', 'Digital Registration Desks', 'Live Hybrid Streaming', 'Breakout Session AV']),
            'cover_image' => 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=1200&q=80',
            'gallery_images' => json_encode([
                'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=1200&q=80',
                'https://images.unsplash.com/photo-1511578314322-379afb476865?auto=format&fit=crop&w=1200&q=80',
                'https://images.unsplash.com/photo-1505373877841-8d25f7d46678?auto=format&fit=crop&w=1200&q=80'
            ]),
            'youtube_id' => '',
            'featured' => 1,
            'display_order' => 2
        ],
        [
            'title' => 'Sunset Bohemian Beach Sangeet Cinema',
            'category' => 'wedding',
            'type' => 'video',
            'client_name' => 'Aarav & Meera Kapoor',
            'client_logo' => '',
            'venue' => 'W Goa, Vagator Beach',
            'scope' => '300 Guests • Sunset Beachfront Concert',
            'services_delivered' => json_encode(['Concert Trussing & Sound', 'Celebrity Artist Management', 'Boho Lounge Staging', 'Drone Cinema Team']),
            'cover_image' => 'https://images.unsplash.com/photo-1511795409834-ef04bbd61622?auto=format&fit=crop&w=1200&q=80',
            'gallery_images' => json_encode([]),
            'youtube_id' => 'EnxQdO3x12s',
            'featured' => 1,
            'display_order' => 3
        ],
        [
            'title' => 'Golden Jubilee 50th Anniversary Gala',
            'category' => 'social',
            'type' => 'image',
            'client_name' => 'Dr. Reddy & Family Foundation',
            'client_logo' => '',
            'venue' => 'Taj Falaknuma Palace',
            'scope' => '180 VVIP Guests • Palace Banquet',
            'services_delivered' => json_encode(['1920s Great Gatsby Styling', 'Live String Quartet', 'Fine Dining Concierge', 'Palace Illumination']),
            'cover_image' => 'https://images.unsplash.com/photo-1530103862676-de8c9debad1d?auto=format&fit=crop&w=1200&q=80',
            'gallery_images' => json_encode([
                'https://images.unsplash.com/photo-1530103862676-de8c9debad1d?auto=format&fit=crop&w=1200&q=80',
                'https://images.unsplash.com/photo-1464366400600-7168b8af9bc3?auto=format&fit=crop&w=1200&q=80',
                'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?auto=format&fit=crop&w=1200&q=80'
            ]),
            'youtube_id' => '',
            'featured' => 1,
            'display_order' => 4
        ],
        [
            'title' => 'Annual Corporate Excellence Gala',
            'category' => 'corporate',
            'type' => 'video',
            'client_name' => 'Apollo Healthcare Enterprises',
            'client_logo' => '',
            'venue' => 'Novotel Hyderabad Convention Centre',
            'scope' => '850 Attendees • Annual Brand Gala',
            'services_delivered' => json_encode(['Intelligent Moving Heads', 'Orchestra Sound Engineering', 'Laser Scenography']),
            'cover_image' => 'https://images.unsplash.com/photo-1501386761578-eac5c94b800a?auto=format&fit=crop&w=1200&q=80',
            'gallery_images' => json_encode([]),
            'youtube_id' => 'g0eptwcug-A',
            'featured' => 1,
            'display_order' => 5
        ],
        [
            'title' => 'Grand Palace Lawn & Mirror Stage',
            'category' => 'wedding',
            'type' => 'image',
            'client_name' => 'The Oberoi Nuptials (Nikhil & Priya)',
            'client_logo' => '',
            'venue' => 'Rambagh Palace, Jaipur',
            'scope' => '500 Guests • Grand Outdoor Reception',
            'services_delivered' => json_encode(['Mirror Runway Over Reflection Pool', 'Exotic Floral Canopies', 'DJ Staging', 'Heritage Fireworks']),
            'cover_image' => 'https://images.unsplash.com/photo-1583939003579-730e3918a45a?auto=format&fit=crop&w=1200&q=80',
            'gallery_images' => json_encode([
                'https://images.unsplash.com/photo-1583939003579-730e3918a45a?auto=format&fit=crop&w=1200&q=80',
                'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&w=1200&q=80'
            ]),
            'youtube_id' => '',
            'featured' => 1,
            'display_order' => 6
        ]
    ];

    $insertProject = $pdo->prepare("INSERT INTO projects (
        title, category, type, client_name, client_logo, venue, scope, services_delivered, cover_image, gallery_images, youtube_id, featured, display_order
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    foreach ($projects as $p) {
        $insertProject->execute([
            $p['title'], $p['category'], $p['type'], $p['client_name'], $p['client_logo'],
            $p['venue'], $p['scope'], $p['services_delivered'], $p['cover_image'],
            $p['gallery_images'], $p['youtube_id'], $p['featured'], $p['display_order']
        ]);
    }

    // Reviews Seed
    $reviews = [
        [
            'client_name' => 'Sunil & Sunita Mittal',
            'company_or_role' => 'Parents of the Bride',
            'event_title' => '3-Day Destination Wedding, Udaipur',
            'stars' => 5,
            'review_text' => 'ARZU EVENT engineered our daughter’s palace wedding with zero flaws. From coordinating 400+ guest transfers from Maharana Pratap Airport to the surreal lakefront mandap, their team was omnipresent and calm.',
            'avatar_url' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=150&q=80',
            'verified' => 1,
            'display_order' => 1
        ],
        [
            'client_name' => 'Rajeshwar Rao',
            'company_or_role' => 'VP Global Marketing, TechNext Enterprise',
            'event_title' => 'Annual International Tech Summit (1,200 Delegates)',
            'stars' => 5,
            'review_text' => 'Managing our 1,200-delegate tech conference required broadcast-grade AV and strict minute-by-minute execution. ARZU delivered a flawless keynote stage, seamless breakout session routing, and executive VIP hospitality.',
            'avatar_url' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=150&q=80',
            'verified' => 1,
            'display_order' => 2
        ],
        [
            'client_name' => 'Priya & Kabir Mehta',
            'company_or_role' => 'Bride & Groom',
            'event_title' => 'Sunset Sangeet & Beach Reception, W Goa',
            'stars' => 5,
            'review_text' => 'The concert-grade lighting, sound, and bohemian décor on Vagator beach completely blew our guests away. Having our dedicated shadow coordinator made our wedding day 100% stress-free.',
            'avatar_url' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=150&q=80',
            'verified' => 1,
            'display_order' => 3
        ]
    ];

    $insertReview = $pdo->prepare("INSERT INTO reviews (
        client_name, company_or_role, event_title, stars, review_text, avatar_url, verified, display_order
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

    foreach ($reviews as $r) {
        $insertReview->execute([
            $r['client_name'], $r['company_or_role'], $r['event_title'], $r['stars'],
            $r['review_text'], $r['avatar_url'], $r['verified'], $r['display_order']
        ]);
    }

    // Brands / Corporate Clients Seed
    $brands = [
        ['brand_name' => 'ACC', 'category' => 'Corporate Client', 'logo_url' => '/uploads/brands/acc.png', 'display_order' => 1],
        ['brand_name' => 'JSW Cement', 'category' => 'Corporate Client', 'logo_url' => '/uploads/brands/jsw-cement.png', 'display_order' => 2],
        ['brand_name' => 'Birla Corporation Limited', 'category' => 'Corporate Client', 'logo_url' => '/uploads/brands/birla-corporation.png', 'display_order' => 3],
        ['brand_name' => 'Dalmia Cement', 'category' => 'Corporate Client', 'logo_url' => '/uploads/brands/dalmia-cement.png', 'display_order' => 4],
        ['brand_name' => 'Star Cement', 'category' => 'Corporate Client', 'logo_url' => '/uploads/brands/star-cement.png', 'display_order' => 5],
        ['brand_name' => 'OnePlus', 'category' => 'Corporate Client', 'logo_url' => '/uploads/brands/oneplus.png', 'display_order' => 6],
        ['brand_name' => 'OPPO', 'category' => 'Corporate Client', 'logo_url' => '/uploads/brands/oppo.png', 'display_order' => 7],
        ['brand_name' => 'vivo', 'category' => 'Corporate Client', 'logo_url' => '/uploads/brands/vivo.png', 'display_order' => 8],
        ['brand_name' => 'Samsung', 'category' => 'Corporate Client', 'logo_url' => '/uploads/brands/samsung.png', 'display_order' => 9],
        ['brand_name' => 'JSW Steel', 'category' => 'Corporate Client', 'logo_url' => '/uploads/brands/jsw-steel.png', 'display_order' => 10],
        ['brand_name' => 'Jindal Steel & Power', 'category' => 'Corporate Client', 'logo_url' => '/uploads/brands/jindal-steel-power.png', 'display_order' => 11],
        ['brand_name' => 'Tata Steel', 'category' => 'Corporate Client', 'logo_url' => '/uploads/brands/tata-steel.png', 'display_order' => 12],
        ['brand_name' => 'Elegant Steel', 'category' => 'Corporate Client', 'logo_url' => '/uploads/brands/elegant-steel.png', 'display_order' => 13],
        ['brand_name' => 'Captain Steel', 'category' => 'Corporate Client', 'logo_url' => '/uploads/brands/captain-steel.png', 'display_order' => 14],
        ['brand_name' => 'SRMB TMT', 'category' => 'Corporate Client', 'logo_url' => '/uploads/brands/srmb-tmt.png', 'display_order' => 15]
    ];

    $insertBrand = $pdo->prepare("INSERT INTO brands (brand_name, category, logo_url, display_order) VALUES (?, ?, ?, ?)");
    foreach ($brands as $b) {
        $insertBrand->execute([$b['brand_name'], $b['category'], $b['logo_url'], $b['display_order']]);
    }
}

function ensureBillingSchemaColumns(PDO $pdo): void {
    $isSqlite = (DB_DRIVER === 'sqlite');
    $longTextType = $isSqlite ? 'TEXT' : 'LONGTEXT';

    $desired = [
        'projects' => [
            'is_published' => 'INTEGER DEFAULT 1',
        ],
        'clients' => [
            'client_type' => "VARCHAR(30) DEFAULT 'corporate'",
            'designation' => 'VARCHAR(120)',
            'company_logo' => 'TEXT',
            'pincode' => 'VARCHAR(20)',
        ],
        'billing_events' => [
            'client_name' => 'VARCHAR(150)',
            'total_billed' => 'DECIMAL(12,2) DEFAULT 0',
            'total_received' => 'DECIMAL(12,2) DEFAULT 0',
            'total_expenses' => 'DECIMAL(12,2) DEFAULT 0',
        ],
        'quotations' => [
            'quotation_type' => "VARCHAR(40) DEFAULT 'quotation'",
            'quotation_date' => 'VARCHAR(50)',
            'client_name' => 'VARCHAR(150)',
            'client_company' => 'VARCHAR(150)',
            'client_phone' => 'VARCHAR(40)',
            'client_email' => 'VARCHAR(120)',
            'client_address' => 'TEXT',
            'client_gstin' => 'VARCHAR(30)',
            'event_title' => 'VARCHAR(200)',
            'venue' => 'VARCHAR(200)',
            'event_date' => 'VARCHAR(50)',
            'discount_amount' => 'DECIMAL(12,2) DEFAULT 0',
            'taxable_amount' => 'DECIMAL(12,2) DEFAULT 0',
            'advance_percent_required' => 'DECIMAL(5,2) DEFAULT 50.00',
            'estimated_vendor_cost' => 'DECIMAL(12,2) DEFAULT 0',
            'terms_and_conditions' => 'TEXT',
            'bank_name' => 'VARCHAR(150)',
            'account_no' => 'VARCHAR(80)',
            'branch_ifsc' => 'VARCHAR(40)',
            'advance_paid_amount' => 'DECIMAL(12,2) DEFAULT 0',
            'advance_payment_date' => 'VARCHAR(50)',
            'advance_payment_mode' => 'VARCHAR(80)',
            'advance_payment_ref' => 'VARCHAR(120)',
            'converted_invoice_id' => 'INTEGER',
        ],
        'invoices' => [
            'invoice_date' => 'VARCHAR(50)',
            'event_date' => 'VARCHAR(50)',
            'bill_to' => 'VARCHAR(200)',
            'address' => 'TEXT',
            'gstin' => 'VARCHAR(30)',
            'hotel' => 'VARCHAR(200)',
            'location' => 'VARCHAR(200)',
            'place_of_supply' => 'VARCHAR(100)',
            'reverse_charge' => "VARCHAR(20) DEFAULT 'NO'",
            'taxable_amount' => 'DECIMAL(12,2) DEFAULT 0',
            'cgst' => 'DECIMAL(12,2) DEFAULT 0',
            'sgst' => 'DECIMAL(12,2) DEFAULT 0',
            'total_tax' => 'DECIMAL(12,2) DEFAULT 0',
            'total_amount_after_tax' => 'DECIMAL(12,2) DEFAULT 0',
            'amount_in_words' => 'TEXT',
            'bank_name' => 'VARCHAR(150)',
            'account_no' => 'VARCHAR(80)',
            'branch_ifsc' => 'VARCHAR(40)',
            'estimated_vendor_cost' => 'DECIMAL(12,2) DEFAULT 0',
        ],
        'expenses' => [
            'event_name' => 'VARCHAR(200)',
            'quotation_no' => 'VARCHAR(50)',
            'invoice_no' => 'VARCHAR(50)',
        ],
    ];

    foreach ($desired as $table => $columns) {
        $existing = [];
        if ($isSqlite) {
            $st = $pdo->query("PRAGMA table_info($table)");
            foreach ($st->fetchAll() as $row) {
                $existing[strtolower((string)$row['name'])] = true;
            }
        } else {
            $st = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?");
            $st->execute([DB_NAME, $table]);
            foreach ($st->fetchAll() as $row) {
                $existing[strtolower((string)$row['COLUMN_NAME'])] = true;
            }
        }

        foreach ($columns as $colName => $colDef) {
            if (!isset($existing[strtolower($colName)])) {
                $pdo->exec("ALTER TABLE $table ADD COLUMN $colName $colDef");
            }
        }
    }

    if (!$isSqlite) {
        try {
            $pdo->exec("ALTER TABLE quotations MODIFY COLUMN items_json $longTextType");
            $pdo->exec("ALTER TABLE invoices MODIFY COLUMN items_json $longTextType");
            $pdo->exec("ALTER TABLE billing_settings MODIFY COLUMN setting_value $longTextType");
            $pdo->exec("ALTER TABLE clients MODIFY COLUMN company_logo $longTextType");
        } catch (Exception $e) {
            error_log("MySQL LONGTEXT upgrade skipped: " . $e->getMessage());
        }
    }
}

function upsertBillingSetting(PDO $pdo, string $key, string $value): void {
    if (DB_DRIVER === 'mysql') {
        $stmt = $pdo->prepare("INSERT INTO billing_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    } else {
        $stmt = $pdo->prepare("INSERT INTO billing_settings (setting_key, setting_value) VALUES (?, ?) ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value");
    }
    $stmt->execute([$key, $value]);
}

function seedInitialBillingData(PDO $pdo) {
    // 1. Settings Seed
    $settings = [
        'company_name' => 'ARZU EVENT',
        'company_tagline' => 'We Create. You Celebrate.',
        'company_gstin' => 'CYQPS7858J3Z2',
        'company_pan' => 'CYQPS7858J',
        'company_address' => 'Ultodanga, Bidhannagar, Kolkata - 700067',
        'company_phone' => '+91 70633 76801 / +91 79086 04826',
        'company_email' => 'eventarzu@gmail.com',
        'company_website' => 'https://arzuevent.com',
        'bank_name' => 'HDFC Bank',
        'bank_account_no' => '50200089234123',
        'bank_ifsc' => 'HDFC0000123',
        'bank_branch' => 'Jubilee Hills, Hyderabad',
        'bank_upi_id' => 'arzu.events@okhdfcbank',
        'razorpay_key_id' => '',
        'razorpay_key_secret' => ''
    ];
    foreach ($settings as $k => $v) {
        upsertBillingSetting($pdo, $k, $v);
    }

    // 2. Clients Seed
    $clients = [
        [
            'name' => 'Mr. Rajesh Singhania',
            'company_name' => 'Singhania Group & Hotels',
            'phone' => '+91 98201 12345',
            'email' => 'rajesh@singhaniagroup.com',
            'gstin' => '08AAACS1234F1ZQ',
            'address' => 'Singhania Villa, Fatehsagar Lake Road',
            'city' => 'Udaipur',
            'state' => 'Rajasthan',
            'notes' => 'VVIP Royal Wedding client. Requires luxury custom Mandap.'
        ],
        [
            'name' => 'Mr. Rajeshwar Rao',
            'company_name' => 'TechNext Innovations & Enterprise Corp',
            'phone' => '+91 99890 54321',
            'email' => 'r.rao@technextcorp.com',
            'gstin' => '36AABCT9876Q1Z2',
            'address' => 'Level 8, Cyber Towers, HITEC City',
            'city' => 'Hyderabad',
            'state' => 'Telangana',
            'notes' => 'Corporate client. Annual International Tech Summit.'
        ],
        [
            'name' => 'Dr. Sunil Reddy',
            'company_name' => 'Reddy Family Healthcare Foundation',
            'phone' => '+91 98480 98765',
            'email' => 'sunil.reddy@reddyfoundations.org',
            'gstin' => '36AAADR4321K1ZM',
            'address' => 'Banjara Hills Road No. 12',
            'city' => 'Hyderabad',
            'state' => 'Telangana',
            'notes' => 'Social Gala. Golden Jubilee 50th Anniversary.'
        ]
    ];

    $stmtClient = $pdo->prepare("INSERT INTO clients (name, company_name, phone, email, gstin, address, city, state, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($clients as $c) {
        $stmtClient->execute([$c['name'], $c['company_name'], $c['phone'], $c['email'], $c['gstin'], $c['address'], $c['city'], $c['state'], $c['notes']]);
    }

    // 3. Billing Events Seed
    $events = [
        [
            'client_id' => 1,
            'event_name' => 'The Royal Rajputana Mandap (Singhania Nuptials)',
            'event_type' => 'wedding',
            'event_date' => '2026-12-18',
            'venue' => 'The Leela Palace, Udaipur',
            'target_budget' => 4500000.00,
            'status' => 'confirmed',
            'notes' => '450 Guests • 3-Day Royal Destination Wedding'
        ],
        [
            'client_id' => 2,
            'event_name' => 'TechNext Global Leadership Summit 2026',
            'event_type' => 'corporate',
            'event_date' => '2026-11-28',
            'venue' => 'HITEX Exhibition Centre, Hyderabad',
            'target_budget' => 2800000.00,
            'status' => 'in_progress',
            'notes' => '1,200 Delegates • 2-Day International Tech Conference'
        ],
        [
            'client_id' => 3,
            'event_name' => 'Golden Jubilee 50th Anniversary Gala',
            'event_type' => 'social',
            'event_date' => '2026-12-05',
            'venue' => 'Taj Falaknuma Palace, Hyderabad',
            'target_budget' => 1800000.00,
            'status' => 'quoted',
            'notes' => '180 VVIP Guests • Palace Banquet'
        ]
    ];

    $stmtEvent = $pdo->prepare("INSERT INTO billing_events (client_id, event_name, event_type, event_date, venue, target_budget, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($events as $e) {
        $stmtEvent->execute([$e['client_id'], $e['event_name'], $e['event_type'], $e['event_date'], $e['venue'], $e['target_budget'], $e['status'], $e['notes']]);
    }

    // 4. Quotations Seed
    $q1_items = [
        ['desc' => 'Bespoke Floral Mandap & Reflection Pool Staging', 'category' => 'Decor & Florals', 'qty' => 1, 'rate' => 1500000, 'amount' => 1500000],
        ['desc' => 'Concert-Grade Acoustic Audio & Trussing', 'category' => 'Sound & Light AV', 'qty' => 1, 'rate' => 750000, 'amount' => 750000],
        ['desc' => 'Palace Architectural Illumination & Intelligent Moving Heads', 'category' => 'Sound & Light AV', 'qty' => 1, 'rate' => 550000, 'amount' => 550000],
        ['desc' => 'VIP Hospitality Desks, Airport Transfers & Shadow Coordination', 'category' => 'Hospitality & Logistics', 'qty' => 1, 'rate' => 500000, 'amount' => 500000],
        ['desc' => 'Turnkey Creative Direction & Event Production Fee', 'category' => 'Management Fee', 'qty' => 1, 'rate' => 500000, 'amount' => 500000]
    ];
    $q2_items = [
        ['desc' => '60ft Curved Ultra-HD LED Stage Display & Rigging', 'category' => 'Sound & Light AV', 'qty' => 1, 'rate' => 1000000, 'amount' => 1000000],
        ['desc' => 'Digital RFID Badge Registration & Turnstiles (1,200 delegates)', 'category' => 'Logistics & Tech', 'qty' => 1, 'rate' => 450000, 'amount' => 450000],
        ['desc' => 'Executive Breakout Rooms AV & Simultaneous Translation', 'category' => 'Sound & Light AV', 'qty' => 4, 'rate' => 125000, 'amount' => 500000],
        ['desc' => 'Broadcast-Grade Live Hybrid Streaming & Webcast Engineering', 'category' => 'Production & Tech', 'qty' => 1, 'rate' => 450000, 'amount' => 450000]
    ];
    $q3_items = [
        ['desc' => '1920s Gatsby Themed Staging & Vintage Lounge Decor', 'category' => 'Decor & Florals', 'qty' => 1, 'rate' => 750000, 'amount' => 750000],
        ['desc' => 'Live Symphony String Quartet & Acoustic Engineering', 'category' => 'Artist & Sound', 'qty' => 1, 'rate' => 450000, 'amount' => 450000],
        ['desc' => 'Palace Amber Illumination & Candlelight Pathway', 'category' => 'Lighting', 'qty' => 1, 'rate' => 300000, 'amount' => 300000]
    ];

    $stmtQuo = $pdo->prepare("INSERT INTO quotations (quotation_no, client_id, event_id, subtotal, tax_percent, tax_amount, grand_total, status, valid_until, items_json, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmtQuo->execute(['QT-2026-001', 1, 1, 3800000.00, 18.00, 684000.00, 4484000.00, 'accepted', '2026-11-30', json_encode($q1_items), 'All items include setup, logistics, and on-site event directors.']);
    $stmtQuo->execute(['QT-2026-002', 2, 2, 2400000.00, 18.00, 432000.00, 2832000.00, 'converted', '2026-11-20', json_encode($q2_items), 'Corporate standard terms. 50% advance required upon confirmation.']);
    $stmtQuo->execute(['QT-2026-003', 3, 3, 1500000.00, 18.00, 270000.00, 1770000.00, 'sent', '2026-12-01', json_encode($q3_items), 'Proposal submitted for Falaknuma Palace Anniversary gala.']);

    // 5. Invoices Seed (Proforma Bills)
    $stmtInv = $pdo->prepare("INSERT INTO invoices (invoice_no, quotation_id, client_id, event_id, invoice_type, subtotal, tax_percent, tax_amount, grand_total, advance_requested, amount_paid, status, due_date, razorpay_payment_link, razorpay_link_id, items_json, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    // Singhania Proforma (PI-2026-001)
    $stmtInv->execute([
        'PI-2026-001', 1, 1, 1, 'proforma',
        3800000.00, 18.00, 684000.00, 4484000.00,
        2000000.00, 2000000.00, 'partially_paid',
        '2026-10-20', 'https://rzp.io/l/arzu-singhania-adv', 'plink_SNGH1234',
        json_encode($q1_items),
        'Booking Token & 1st Advance against Singhania Udaipur Nuptials.'
    ]);

    // TechNext Proforma (PI-2026-002)
    $stmtInv->execute([
        'PI-2026-002', 2, 2, 2, 'proforma',
        2400000.00, 18.00, 432000.00, 2832000.00,
        1400000.00, 1400000.00, 'partially_paid',
        '2026-11-05', 'https://rzp.io/l/arzu-technext-adv', 'plink_TECH5678',
        json_encode($q2_items),
        '50% Advance milestone for TechNext Global Leadership Summit.'
    ]);

    // 6. Payments Seed (Inward Collections)
    $stmtPay = $pdo->prepare("INSERT INTO payments (client_id, event_id, invoice_id, payment_date, amount, payment_mode, reference_no, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmtPay->execute([1, 1, 1, '2026-10-15', 2000000.00, 'Bank Transfer (NEFT/RTGS)', 'HDFCN2610158921', 'Advance token received via RTGS from Singhania Group account.']);
    $stmtPay->execute([2, 2, 2, '2026-11-02', 1400000.00, 'Razorpay', 'pay_Pq87Kx901Az2', '50% Advance paid online via Razorpay Corporate NetBanking link.']);

    // 7. Event Expenses & Investments Seed (Outward Vendor Bills)
    $expenses = [
        // Singhania Wedding Expenses
        [1, 'Grand Floral & Decor Creations', 'Decor & Florals', 950000.00, '2026-10-20', 'paid', 'Bank Transfer', 'GF-781', 'Exotic orchid canopies, mandap setup and fresh floral imports.'],
        [1, 'Acoustic Sound & Trussing Corp', 'Sound & Light AV', 480000.00, '2026-10-22', 'paid', 'Bank Transfer', 'AC-902', 'L-Acoustics sound system, intelligent moving lights and rigging.'],
        [1, 'Royal Rajasthan Hospitality & Chauffeurs', 'Logistics & Travel', 320000.00, '2026-10-25', 'paid', 'Bank Transfer', 'RR-412', '45 luxury airport transfers and vintage welcome fleet.'],
        
        // TechNext Summit Expenses
        [2, 'CyberAV Digital Systems Ltd', 'Sound & Light AV', 650000.00, '2026-11-05', 'paid', 'Bank Transfer', 'CAV-1102', '60ft curved P2.6 ultra-HD LED wall with processors.'],
        [2, 'Apex Staging & Fabrication Works', 'Fabrication & Staging', 380000.00, '2026-11-08', 'paid', 'Bank Transfer', 'APX-551', 'Keynote stage build, speaker podiums and media backdrop.'],
        [2, 'Novotel Premium Catering Services', 'Catering & Hospitality', 240000.00, '2026-11-10', 'paid', 'Bank Transfer', 'NV-998', 'VIP speaker lounge dining & refreshments for day 1.']
    ];

    $stmtExp = $pdo->prepare("INSERT INTO expenses (event_id, vendor_name, category, amount, expense_date, payment_status, payment_mode, bill_no, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($expenses as $x) {
        $stmtExp->execute([$x[0], $x[1], $x[2], $x[3], $x[4], $x[5], $x[6], $x[7], $x[8]]);
    }
}
