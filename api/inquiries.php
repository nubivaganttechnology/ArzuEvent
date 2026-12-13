<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$pdo = getDbConnection();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    requireApiAuth($pdo);

    $stmt = $pdo->query("SELECT * FROM inquiries ORDER BY id DESC");
    $inquiries = $stmt->fetchAll();
    jsonResponse(['success' => true, 'count' => count($inquiries), 'data' => $inquiries]);
}

if ($method === 'POST') {
    $input = getJsonInput();
    if (empty($input)) $input = $_POST;

    // Check if updating status or deleting by admin
    if (!empty($input['action']) && $input['action'] === 'update_status') {
        requireApiAuth($pdo);

        $id = intval($input['id'] ?? 0);
        $allowedStatuses = ['new', 'contacted', 'quoted', 'booked', 'archived'];
        $status = trim($input['status'] ?? 'contacted');
        if ($id <= 0 || !in_array($status, $allowedStatuses, true)) {
            jsonResponse(['success' => false, 'message' => 'Invalid inquiry ID or status'], 400);
        }
        $stmt = $pdo->prepare("UPDATE inquiries SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
        jsonResponse(['success' => true, 'message' => 'Inquiry status updated']);
    }

    if (!empty($input['action']) && $input['action'] === 'delete') {
        requireApiAuth($pdo);
        $id = intval($input['id'] ?? ($_GET['id'] ?? 0));
        if ($id <= 0) {
            jsonResponse(['success' => false, 'message' => 'Valid inquiry ID required'], 400);
        }
        $stmt = $pdo->prepare("DELETE FROM inquiries WHERE id = ?");
        $stmt->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Inquiry deleted successfully', 'id' => $id]);
    }

    // Per-IP spam throttling on public inquiry submissions (max 8 per 10 mins)
    $clientIp = getClientIp();
    $rl = checkRateLimit($pdo, 'public_inquiry', $clientIp, 8, 600, 600);
    if (!$rl['allowed']) {
        jsonResponse([
            'success' => false,
            'message' => 'Too many inquiries submitted from your network. Please call us directly or try again shortly.'
        ], 429);
    }

    // Silent honeypot reject if hidden website/bot field populated
    if (!empty($input['website_hp'] ?? '')) {
        jsonResponse([
            'success' => true,
            'message' => 'Thank you. Your consultation inquiry has been registered.',
        ], 201);
    }

    // Public Consultation Form Submission with strict validation & length bounds
    $name = substr(trim((string)($input['name'] ?? '')), 0, 100);
    $phone = substr(trim((string)($input['phone'] ?? '')), 0, 30);
    $email = substr(trim((string)($input['email'] ?? '')), 0, 120);
    $event_type = substr(trim((string)($input['eventType'] ?? ($input['event_type'] ?? ''))), 0, 50);
    $event_date = substr(trim((string)($input['eventDate'] ?? ($input['event_date'] ?? ''))), 0, 50);
    $guest_count = substr(trim((string)($input['guestCount'] ?? ($input['guest_count'] ?? ''))), 0, 50);
    $budget_range = substr(trim((string)($input['budgetRange'] ?? ($input['budget_range'] ?? ''))), 0, 50);
    $venue_city = substr(trim((string)($input['venueCity'] ?? ($input['venue_city'] ?? ''))), 0, 100);
    $message = substr(trim((string)($input['message'] ?? '')), 0, 2000);

    if (empty($name) || empty($phone) || empty($email)) {
        jsonResponse(['success' => false, 'message' => 'Name, phone, and email are required'], 400);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['success' => false, 'message' => 'Please enter a valid email address'], 400);
    }
    if (strlen(preg_replace('/\D+/', '', $phone)) < 7) {
        jsonResponse(['success' => false, 'message' => 'Please enter a valid phone number'], 400);
    }

    recordRateLimitHit($pdo, 'public_inquiry', $clientIp, 8, 600, 600);

    $stmt = $pdo->prepare("INSERT INTO inquiries (
        name, phone, email, event_type, event_date, guest_count, budget_range, venue_city, message, status
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'new')");
    $stmt->execute([$name, $phone, $email, $event_type, $event_date, $guest_count, $budget_range, $venue_city, $message]);

    jsonResponse([
        'success' => true,
        'message' => 'Thank you. Your consultation inquiry has been registered. An event director will contact you within 24 hours.',
        'inquiry_id' => $pdo->lastInsertId()
    ], 201);
}

if ($method === 'DELETE') {
    requireApiAuth($pdo);
    $input = getJsonInput();
    $id = intval($_GET['id'] ?? ($input['id'] ?? 0));
    if ($id <= 0) {
        jsonResponse(['success' => false, 'message' => 'Valid inquiry ID required'], 400);
    }
    $stmt = $pdo->prepare("DELETE FROM inquiries WHERE id = ?");
    $stmt->execute([$id]);
    jsonResponse(['success' => true, 'message' => 'Inquiry deleted successfully', 'id' => $id]);
}
