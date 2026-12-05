<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$pdo = getDbConnection();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// 1. GET - Fetch Reviews
if ($method === 'GET') {
    $auth = validateAdminAuth($pdo);
    $isAdmin = !empty($auth['valid']);
    $sql = "SELECT * FROM reviews WHERE verified = 1 ORDER BY display_order ASC, id DESC";
    if ($isAdmin && isset($_GET['all']) && $_GET['all'] == '1') {
        $sql = "SELECT * FROM reviews ORDER BY display_order ASC, id DESC";
    }
    $stmt = $pdo->query($sql);
    $reviews = $stmt->fetchAll();
    jsonResponse(['success' => true, 'count' => count($reviews), 'data' => $reviews]);
}

// 2. POST - Create, Update, Delete, or Toggle Review (Admin Auth Required)
if ($method === 'POST') {
    requireApiAuth($pdo);
    $input = getJsonInput();
    if (empty($input)) {
        $input = $_POST;
    }

    $action = $input['action'] ?? 'create';

    // Delete review
    if ($action === 'delete') {
        $id = intval($input['id'] ?? ($_GET['id'] ?? 0));
        if ($id <= 0) {
            jsonResponse(['success' => false, 'message' => 'Valid review ID required'], 400);
        }
        $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
        $stmt->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Review deleted successfully', 'id' => $id]);
    }

    // Toggle publish / verified status
    if ($action === 'toggle_publish' || $action === 'toggle_verify') {
        $id = intval($input['id'] ?? ($_GET['id'] ?? 0));
        if ($id <= 0) {
            jsonResponse(['success' => false, 'message' => 'Valid review ID required'], 400);
        }
        $val = isset($input['verified']) ? $input['verified'] : ($input['is_published'] ?? 1);
        $verified = ($val == 1 || $val === true || $val === '1') ? 1 : 0;

        $stmt = $pdo->prepare("UPDATE reviews SET verified = ? WHERE id = ?");
        $stmt->execute([$verified, $id]);
        jsonResponse(['success' => true, 'message' => 'Review publication status updated', 'id' => $id, 'verified' => $verified]);
    }

    $client_name = trim($input['client_name'] ?? ($input['clientName'] ?? ''));
    $company_or_role = trim($input['company_or_role'] ?? ($input['companyOrRole'] ?? ''));
    $event_title = trim($input['event_title'] ?? ($input['eventTitle'] ?? ''));
    $stars = max(1, min(5, intval($input['stars'] ?? 5)));
    $review_text = trim($input['review_text'] ?? ($input['reviewText'] ?? ''));
    $avatar_url = sanitizeSafeUrl(strval($input['avatar_url'] ?? ($input['avatarUrl'] ?? '')));
    $verVal = isset($input['verified']) ? $input['verified'] : ($input['is_published'] ?? 1);
    $verified = ($verVal == 1 || $verVal === true || $verVal === '1') ? 1 : 0;
    $display_order = intval($input['display_order'] ?? ($input['displayOrder'] ?? 0));

    if (empty($client_name) || empty($review_text)) {
        jsonResponse(['success' => false, 'message' => 'Client name and review text are required'], 400);
    }

    $existing = null;
    if (!empty($input['id']) && intval($input['id']) > 0) {
        $st = $pdo->prepare("SELECT id FROM reviews WHERE id = ?");
        $st->execute([intval($input['id'])]);
        $existing = $st->fetch();
    }
    if (!$existing && !empty($client_name)) {
        $st = $pdo->prepare("SELECT id FROM reviews WHERE LOWER(client_name) = LOWER(?)");
        $st->execute([$client_name]);
        $existing = $st->fetch();
    }

    if (($action === 'update' || $action === 'edit') && $existing) {
        $id = $existing['id'];
        $stmt = $pdo->prepare("UPDATE reviews SET
            client_name = ?, company_or_role = ?, event_title = ?, stars = ?,
            review_text = ?, avatar_url = ?, verified = ?, display_order = ?
            WHERE id = ?");
        $stmt->execute([
            $client_name, $company_or_role, $event_title, $stars,
            $review_text, $avatar_url, $verified, $display_order, $id
        ]);
        jsonResponse(['success' => true, 'message' => 'Review updated successfully', 'id' => $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO reviews (
            client_name, company_or_role, event_title, stars,
            review_text, avatar_url, verified, display_order
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $client_name, $company_or_role, $event_title, $stars,
            $review_text, $avatar_url, $verified, $display_order
        ]);
        $newId = $pdo->lastInsertId();
        jsonResponse(['success' => true, 'message' => 'Review added successfully', 'id' => $newId], 201);
    }
}

// 3. DELETE
if ($method === 'DELETE') {
    requireApiAuth($pdo);
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if ($id) {
        $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
        $stmt->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Review deleted successfully', 'id' => $id]);
    }
    jsonResponse(['success' => false, 'message' => 'Invalid review ID'], 400);
}
