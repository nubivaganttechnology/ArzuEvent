<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$pdo = getDbConnection();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Strict Authentication: All quotation reads and mutations contain client PII & commercial pricing
requireApiAuth($pdo);

if ($method === 'GET') {
    if (isset($_GET['id']) || isset($_GET['quotation_no'])) {
        if (isset($_GET['id'])) {
            $stmt = $pdo->prepare("SELECT q.*, c.name as client_name, c.company_name, c.phone, c.email, c.gstin FROM quotations q LEFT JOIN clients c ON q.client_id = c.id WHERE q.id = ?");
            $stmt->execute([intval($_GET['id'])]);
        } else {
            $stmt = $pdo->prepare("SELECT q.*, c.name as client_name, c.company_name, c.phone, c.email, c.gstin FROM quotations q LEFT JOIN clients c ON q.client_id = c.id WHERE q.quotation_no = ?");
            $stmt->execute([trim($_GET['quotation_no'])]);
        }
        $q = $stmt->fetch();
        if (!$q) {
            jsonResponse(['success' => false, 'message' => 'Quotation not found'], 404);
        }
        $q['items'] = !empty($q['items_json']) ? json_decode($q['items_json'], true) : [];
        jsonResponse(['success' => true, 'data' => $q]);
    }

    $stmt = $pdo->query("SELECT q.*, c.name as client_name, c.company_name, c.phone, c.email, c.gstin FROM quotations q LEFT JOIN clients c ON q.client_id = c.id ORDER BY q.id DESC");
    $quotations = $stmt->fetchAll();
    foreach ($quotations as &$row) {
        $row['items'] = !empty($row['items_json']) ? json_decode($row['items_json'], true) : [];
    }
    jsonResponse(['success' => true, 'count' => count($quotations), 'data' => $quotations]);
}

if ($method === 'POST' || $method === 'PUT' || $method === 'DELETE') {
    $input = getJsonInput();
    if (empty($input)) {
        $input = $_POST;
    }

    $action = $input['action'] ?? ($method === 'DELETE' ? 'delete' : 'save');

    if ($action === 'delete') {
        $id = intval($input['id'] ?? ($_GET['id'] ?? 0));
        $quotation_no = trim($input['quotation_no'] ?? ($input['quotationNo'] ?? ''));
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM quotations WHERE id = ?");
            $stmt->execute([$id]);
        } elseif (!empty($quotation_no)) {
            $stmt = $pdo->prepare("DELETE FROM quotations WHERE quotation_no = ?");
            $stmt->execute([$quotation_no]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Valid quotation ID or quotation_no required'], 400);
        }
        jsonResponse(['success' => true, 'message' => 'Quotation deleted successfully']);
    }

    $quotation_no = trim($input['quotation_no'] ?? ($input['quotationNo'] ?? ''));
    $client_id = intval($input['client_id'] ?? ($input['clientId'] ?? 0));
    $event_id = intval($input['event_id'] ?? ($input['eventId'] ?? 0));
    $subtotal = floatval($input['subtotal'] ?? 0);
    $tax_percent = floatval($input['tax_percent'] ?? ($input['taxPercent'] ?? 18.0));
    $tax_amount = floatval($input['tax_amount'] ?? ($input['taxAmount'] ?? 0));
    $grand_total = floatval($input['grand_total'] ?? ($input['grandTotal'] ?? 0));
    $status = trim($input['status'] ?? 'sent');
    $valid_until = trim($input['valid_until'] ?? ($input['validUntil'] ?? ''));
    $notes = trim($input['notes'] ?? '');

    $items = $input['items'] ?? [];
    $items_json = is_array($items) ? json_encode($items, JSON_UNESCAPED_SLASHES) : strval($input['items_json'] ?? '[]');

    if (empty($quotation_no)) {
        $quotation_no = 'QT-' . date('Y') . '-' . rand(100, 999);
    }

    // Check if quotation exists by quotation_no or id
    $stmtCheck = $pdo->prepare("SELECT id FROM quotations WHERE quotation_no = ?");
    $stmtCheck->execute([$quotation_no]);
    $existing = $stmtCheck->fetch();

    $id = intval($input['id'] ?? ($existing ? $existing['id'] : 0));

    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE quotations SET quotation_no = ?, client_id = ?, event_id = ?, subtotal = ?, tax_percent = ?, tax_amount = ?, grand_total = ?, status = ?, valid_until = ?, items_json = ?, notes = ? WHERE id = ?");
        $stmt->execute([$quotation_no, $client_id, $event_id, $subtotal, $tax_percent, $tax_amount, $grand_total, $status, $valid_until, $items_json, $notes, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO quotations (quotation_no, client_id, event_id, subtotal, tax_percent, tax_amount, grand_total, status, valid_until, items_json, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$quotation_no, $client_id, $event_id, $subtotal, $tax_percent, $tax_amount, $grand_total, $status, $valid_until, $items_json, $notes]);
        $id = intval($pdo->lastInsertId());
    }

    $stmt = $pdo->prepare("SELECT q.*, c.name as client_name, c.company_name FROM quotations q LEFT JOIN clients c ON q.client_id = c.id WHERE q.id = ?");
    $stmt->execute([$id]);
    $saved = $stmt->fetch();
    $saved['items'] = !empty($saved['items_json']) ? json_decode($saved['items_json'], true) : [];

    jsonResponse(['success' => true, 'message' => 'Quotation saved successfully', 'data' => $saved]);
}
