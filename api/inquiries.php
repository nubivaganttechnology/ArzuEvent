<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$pdo = getDbConnection();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function getInquiryHmacSecret(PDO $pdo): string {
    $st = $pdo->prepare("SELECT setting_value FROM billing_settings WHERE setting_key = 'inquiry_hmac_secret'");
    $st->execute();
    $secret = (string)($st->fetchColumn() ?: '');
    if (strlen($secret) >= 32) {
        return $secret;
    }
    $secret = bin2hex(random_bytes(32));
    upsertBillingSetting($pdo, 'inquiry_hmac_secret', $secret);
    return $secret;
}

function createInquiryChallenge(PDO $pdo): array {
    $a = random_int(2, 9);
    $b = random_int(1, 9);
    $issuedAt = time();
    $nonce = bin2hex(random_bytes(8));
    $answer = $a + $b;
    $secret = getInquiryHmacSecret($pdo);
    $sig = hash_hmac('sha256', "{$issuedAt}|{$nonce}|{$answer}", $secret);
    return [
        'question' => "What is {$a} + {$b}?",
        'token' => "{$issuedAt}.{$nonce}.{$sig}",
    ];
}

function verifyAndConsumeInquiryChallenge(PDO $pdo, string $token, string $answerRaw): array {
    $parts = explode('.', trim($token));
    if (count($parts) !== 3) {
        return ['ok' => false, 'reason' => 'Security verification expired. Please refresh and try again.'];
    }
    [$issuedStr, $nonce, $sig] = $parts;
    if (!ctype_digit($issuedStr) || !preg_match('/^[a-f0-9]{16}$/', $nonce) || !preg_match('/^[a-f0-9]{64}$/', $sig)) {
        return ['ok' => false, 'reason' => 'Invalid security verification token.'];
    }
    $answerTrim = trim($answerRaw);
    if ($answerTrim === '' || !ctype_digit($answerTrim)) {
        return ['ok' => false, 'reason' => 'Please enter the numeric answer for the security check.'];
    }
    $issuedAt = intval($issuedStr);
    $now = time();
    if (($now - $issuedAt) < 5) {
        return ['ok' => false, 'reason' => 'Submission was too fast. Please take a few seconds to review your details and try again.'];
    }
    if (($now - $issuedAt) > 7200) {
        return ['ok' => false, 'reason' => 'Security check expired. Please refresh the check and submit again.'];
    }

    $secret = getInquiryHmacSecret($pdo);
    $expected = hash_hmac('sha256', "{$issuedAt}|{$nonce}|" . intval($answerTrim), $secret);
    if (!hash_equals($expected, $sig)) {
        return ['ok' => false, 'reason' => 'Incorrect security check answer. Please try again.'];
    }

    // Prevent token replay by recording consumed nonce
    $nonceKey = 'inq_nonce:' . $nonce;
    $chk = $pdo->prepare("SELECT blocked_until FROM rate_limits WHERE rate_key = ?");
    $chk->execute([$nonceKey]);
    if ($chk->fetch()) {
        return ['ok' => false, 'reason' => 'Security check already used. Please submit using the refreshed check.'];
    }
    $expiresAt = $now + 7200;
    if (DB_DRIVER === 'mysql') {
        $ins = $pdo->prepare("INSERT INTO rate_limits (rate_key, window_start, hit_count, blocked_until) VALUES (?, ?, 1, ?) ON DUPLICATE KEY UPDATE blocked_until = VALUES(blocked_until)");
    } else {
        $ins = $pdo->prepare("INSERT INTO rate_limits (rate_key, window_start, hit_count, blocked_until) VALUES (?, ?, 1, ?) ON CONFLICT(rate_key) DO UPDATE SET blocked_until = excluded.blocked_until");
    }
    $ins->execute([$nonceKey, $now, $expiresAt]);

    return ['ok' => true];
}

function looksLikeBotGibberish(string $text): bool {
    $trimmed = trim($text);
    if ($trimmed === '') {
        return false;
    }
    $words = preg_split('/\s+/u', $trimmed) ?: [];
    foreach ($words as $w) {
        $len = strlen($w);
        if ($len >= 14 && preg_match('/^[A-Za-z]+$/', $w)) {
            $transitions = 0;
            for ($i = 1; $i < $len; $i++) {
                $prevUpper = ctype_upper($w[$i - 1]);
                $currUpper = ctype_upper($w[$i]);
                if ($prevUpper !== $currUpper) {
                    $transitions++;
                }
            }
            // Random mixed-case bot tokens like cyhpQnyYHKjqyQTKCCvdhbfn / HXNeiFUXzrLXDnbAjoi
            if ($transitions >= 4) {
                return true;
            }
        }
        if ($len >= 10 && preg_match('/^[A-Za-z]+$/', $w)) {
            $vowels = preg_match_all('/[aeiouyAEIOUY]/', $w);
            if (($vowels / $len) < 0.15) {
                return true;
            }
            if (preg_match('/[bcdfghjklmnpqrstvwxzBCDFGHJKLMNPQRSTVWXZ]{6,}/', $w)) {
                return true;
            }
        }
    }
    return false;
}

if ($method === 'GET') {
    if (isset($_GET['challenge'])) {
        jsonResponse(array_merge(['success' => true], createInquiryChallenge($pdo)));
    }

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

    // Per-IP spam throttling on public inquiry submissions & failed probes
    $clientIp = getClientIp();
    $rl = checkRateLimit($pdo, 'public_inquiry', $clientIp, 5, 600, 1800);
    if (!$rl['allowed']) {
        jsonResponse([
            'success' => false,
            'message' => 'Too many inquiries submitted from your network. Please call us directly or try again shortly.'
        ], 429);
    }
    $rlFail = checkRateLimit($pdo, 'public_inquiry_fail', $clientIp, 10, 600, 1800);
    if (!$rlFail['allowed']) {
        jsonResponse([
            'success' => false,
            'message' => 'Too many invalid attempts from your network. Please call or WhatsApp us directly.'
        ], 429);
    }

    // Silent honeypot reject if hidden website/bot field populated
    if (!empty($input['website_hp'] ?? '')) {
        recordRateLimitHit($pdo, 'public_inquiry_fail', $clientIp, 10, 600, 1800);
        jsonResponse([
            'success' => true,
            'message' => 'Thank you. Your consultation inquiry has been registered.',
        ], 201);
    }

    // Verify signed human challenge & minimum open-fill-submit time
    $challengeToken = (string)($input['challenge_token'] ?? ($input['_challenge_token'] ?? ''));
    $challengeAnswer = (string)($input['challenge_answer'] ?? ($input['_challenge_answer'] ?? ''));
    $challengeRes = verifyAndConsumeInquiryChallenge($pdo, $challengeToken, $challengeAnswer);
    if (!$challengeRes['ok']) {
        recordRateLimitHit($pdo, 'public_inquiry_fail', $clientIp, 10, 600, 1800);
        jsonResponse(['success' => false, 'message' => $challengeRes['reason']], 400);
    }

    // Verify client interaction timing (guards against instant script/autofill-bot bursts)
    $openMs = intval($input['form_open_ms'] ?? 0);
    $firstInputMs = intval($input['first_input_ms'] ?? 0);
    $submitMs = intval($input['submit_ms'] ?? 0);
    $fieldsTouched = intval($input['fields_touched'] ?? 0);
    if (
        $openMs <= 0 ||
        $firstInputMs <= 0 ||
        $submitMs <= 0 ||
        ($submitMs - $openMs) < 4000 ||
        ($submitMs - $firstInputMs) < 1500 ||
        $fieldsTouched < 3
    ) {
        recordRateLimitHit($pdo, 'public_inquiry_fail', $clientIp, 10, 600, 1800);
        jsonResponse(['success' => false, 'message' => 'Submission was too fast or incomplete. Please fill out the form manually and try again.'], 400);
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

    if (empty($name) || empty($phone) || empty($email) || empty($event_type)) {
        recordRateLimitHit($pdo, 'public_inquiry_fail', $clientIp, 10, 600, 1800);
        jsonResponse(['success' => false, 'message' => 'Name, phone, email, and event type are required.'], 400);
    }
    if (!preg_match('/^[\p{L}\s.\'&-]{2,80}$/u', $name) || looksLikeBotGibberish($name)) {
        recordRateLimitHit($pdo, 'public_inquiry_fail', $clientIp, 10, 600, 1800);
        jsonResponse(['success' => false, 'message' => 'Please enter a valid full name (letters only).'], 400);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        recordRateLimitHit($pdo, 'public_inquiry_fail', $clientIp, 10, 600, 1800);
        jsonResponse(['success' => false, 'message' => 'Please enter a valid email address.'], 400);
    }

    [$emailLocal, $emailDomain] = explode('@', strtolower($email), 2);
    $dotCount = substr_count($emailLocal, '.');
    $blockedDisposable = ['mailinator.com', 'tempmail.com', 'yopmail.com', 'guerrillamail.com', '10minutemail.com', 'trashmail.com', 'sharklasers.com'];
    if (
        in_array($emailDomain, $blockedDisposable, true) ||
        (in_array($emailDomain, ['gmail.com', 'googlemail.com'], true) && $dotCount >= 3) ||
        $dotCount >= 4 ||
        strlen($emailLocal) > 45
    ) {
        recordRateLimitHit($pdo, 'public_inquiry_fail', $clientIp, 10, 600, 1800);
        jsonResponse(['success' => false, 'message' => 'Please provide a valid personal or business email address.'], 400);
    }

    $phoneDigits = preg_replace('/\D+/', '', $phone);
    if (
        !preg_match('/^\d{10}$/', $phoneDigits) ||
        strlen(trim($phone)) > 15 ||
        preg_match('/^(\d)\1{9}$/', $phoneDigits) ||
        in_array($phoneDigits, ['1234567890', '0123456789', '9876543210'], true)
    ) {
        recordRateLimitHit($pdo, 'public_inquiry_fail', $clientIp, 10, 600, 1800);
        jsonResponse(['success' => false, 'message' => 'Please enter a valid 10-digit phone number (maximum 10 digits).'], 400);
    }
    $phone = $phoneDigits;

    if ($message !== '') {
        if (
            preg_match('/^\d+$/', $message) ||
            $message === $phoneDigits ||
            preg_match_all('/https?:\/\//i', $message) >= 2 ||
            looksLikeBotGibberish($message)
        ) {
            recordRateLimitHit($pdo, 'public_inquiry_fail', $clientIp, 10, 600, 1800);
            jsonResponse(['success' => false, 'message' => 'Please describe your event requirements in words (numbers-only or spam text is not accepted).'], 400);
        }
    }

    if ($venue_city !== '' && (preg_match('/^\d+$/', $venue_city) || looksLikeBotGibberish($venue_city))) {
        recordRateLimitHit($pdo, 'public_inquiry_fail', $clientIp, 10, 600, 1800);
        jsonResponse(['success' => false, 'message' => 'Please enter a valid venue or city name.'], 400);
    }

    recordRateLimitHit($pdo, 'public_inquiry', $clientIp, 5, 600, 1800);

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
