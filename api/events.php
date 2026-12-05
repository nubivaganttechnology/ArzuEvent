<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$pdo = getDbConnection();
requireApiAuth($pdo);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $stmt = $pdo->prepare("SELECT e.*, c.name as client_name, c.company_name FROM billing_events e LEFT JOIN clients c ON e.client_id = c.id WHERE e.id = ?");
        $stmt->execute([intval($_GET['id'])]);
        $event = $stmt->fetch();
        if (!$event) {
            jsonResponse(['success' => false, 'message' => 'Event not found'], 404);
        }
        jsonResponse(['success' => true, 'data' => $event]);
    }

    $stmt = $pdo->query("SELECT e.*, c.name as client_name, c.company_name FROM billing_events e LEFT JOIN clients c ON e.client_id = c.id ORDER BY e.id DESC");
    $events = $stmt->fetchAll();
    jsonResponse(['success' => true, 'count' => count($events), 'data' => $events]);
}

if ($method === 'POST' || $method === 'PUT' || $method === 'DELETE') {
    $input = getJsonInput();
    if (empty($input)) {
        $input = $_POST;
    }

    $action = $input['action'] ?? ($method === 'DELETE' ? 'delete' : 'save');

    if ($action === 'delete') {
        $id = intval($input['id'] ?? ($_GET['id'] ?? 0));
        if ($id <= 0) {
            jsonResponse(['success' => false, 'message' => 'Valid event ID required'], 400);
        }
        $stmt = $pdo->prepare("DELETE FROM billing_events WHERE id = ?");
        $stmt->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Event deleted successfully']);
    }

    $client_id = intval($input['client_id'] ?? ($input['clientId'] ?? 0));
    $event_name = trim($input['event_name'] ?? ($input['eventName'] ?? ''));
    $event_type = trim($input['event_type'] ?? ($input['eventType'] ?? 'wedding'));
    $event_date = trim($input['event_date'] ?? ($input['eventDate'] ?? ''));
    $venue = trim($input['venue'] ?? '');
    $target_budget = floatval($input['target_budget'] ?? ($input['targetBudget'] ?? ($input['budget'] ?? 0)));
    $status = trim($input['status'] ?? 'confirmed');
    $notes = trim($input['notes'] ?? '');

    if (empty($event_name)) {
        jsonResponse(['success' => false, 'message' => 'Event name is required'], 400);
    }

    $id = intval($input['id'] ?? 0);

    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE billing_events SET client_id = ?, event_name = ?, event_type = ?, event_date = ?, venue = ?, target_budget = ?, status = ?, notes = ? WHERE id = ?");
        $stmt->execute([$client_id, $event_name, $event_type, $event_date, $venue, $target_budget, $status, $notes, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO billing_events (client_id, event_name, event_type, event_date, venue, target_budget, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$client_id, $event_name, $event_type, $event_date, $venue, $target_budget, $status, $notes]);
        $id = intval($pdo->lastInsertId());
    }

    $stmt = $pdo->prepare("SELECT * FROM billing_events WHERE id = ?");
    $stmt->execute([$id]);
    $saved = $stmt->fetch();

    jsonResponse(['success' => true, 'message' => 'Event saved successfully', 'data' => $saved]);
}
