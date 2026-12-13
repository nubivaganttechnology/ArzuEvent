<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$pdo = getDbConnection();
requireApiAuth($pdo);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $stmt = $pdo->prepare("SELECT ex.*, e.event_name FROM expenses ex LEFT JOIN billing_events e ON ex.event_id = e.id WHERE ex.id = ?");
        $stmt->execute([intval($_GET['id'])]);
        $exp = $stmt->fetch();
        if (!$exp) {
            jsonResponse(['success' => false, 'message' => 'Expense not found'], 404);
        }
        jsonResponse(['success' => true, 'data' => $exp]);
    }

    if (isset($_GET['event_id'])) {
        $stmt = $pdo->prepare("SELECT ex.*, e.event_name FROM expenses ex LEFT JOIN billing_events e ON ex.event_id = e.id WHERE ex.event_id = ? ORDER BY ex.id DESC");
        $stmt->execute([intval($_GET['event_id'])]);
    } else {
        $stmt = $pdo->query("SELECT ex.*, e.event_name FROM expenses ex LEFT JOIN billing_events e ON ex.event_id = e.id ORDER BY ex.id DESC");
    }
    $expenses = $stmt->fetchAll();
    jsonResponse(['success' => true, 'count' => count($expenses), 'data' => $expenses]);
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
            jsonResponse(['success' => false, 'message' => 'Valid expense ID required'], 400);
        }
        $stmt = $pdo->prepare("DELETE FROM expenses WHERE id = ?");
        $stmt->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Expense deleted successfully']);
    }

    $event_id = intval($input['event_id'] ?? ($input['eventId'] ?? 0));
    $event_name = trim($input['event_name'] ?? ($input['eventName'] ?? ''));
    $quotation_no = trim($input['quotation_no'] ?? ($input['quotationNo'] ?? ''));
    $invoice_no = trim($input['invoice_no'] ?? ($input['invoiceNo'] ?? ''));
    $vendor_name = trim($input['vendor_name'] ?? ($input['vendorName'] ?? ''));
    $category = trim($input['category'] ?? 'Decor & Florals');
    $amount = floatval($input['amount'] ?? 0);
    $expense_date = trim($input['expense_date'] ?? ($input['expenseDate'] ?? date('Y-m-d')));
    $payment_status = trim($input['payment_status'] ?? ($input['paymentStatus'] ?? 'paid'));
    $payment_mode = trim($input['payment_mode'] ?? ($input['paymentMode'] ?? 'Bank Transfer'));
    $bill_no = trim($input['bill_no'] ?? ($input['billNo'] ?? ''));
    $notes = trim($input['notes'] ?? '');

    if (empty($vendor_name) || $amount <= 0) {
        jsonResponse(['success' => false, 'message' => 'Vendor name and valid amount (>0) are required'], 400);
    }

    $id = intval($input['id'] ?? 0);

    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE expenses SET event_id = ?, event_name = ?, quotation_no = ?, invoice_no = ?, vendor_name = ?, category = ?, amount = ?, expense_date = ?, payment_status = ?, payment_mode = ?, bill_no = ?, notes = ? WHERE id = ?");
        $stmt->execute([$event_id, $event_name, $quotation_no, $invoice_no, $vendor_name, $category, $amount, $expense_date, $payment_status, $payment_mode, $bill_no, $notes, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO expenses (event_id, event_name, quotation_no, invoice_no, vendor_name, category, amount, expense_date, payment_status, payment_mode, bill_no, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$event_id, $event_name, $quotation_no, $invoice_no, $vendor_name, $category, $amount, $expense_date, $payment_status, $payment_mode, $bill_no, $notes]);
        $id = intval($pdo->lastInsertId());
    }

    $stmt = $pdo->prepare("SELECT * FROM expenses WHERE id = ?");
    $stmt->execute([$id]);
    $saved = $stmt->fetch();

    jsonResponse(['success' => true, 'message' => 'Expense saved successfully', 'data' => $saved]);
}
