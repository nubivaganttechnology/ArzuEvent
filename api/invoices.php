<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$pdo = getDbConnection();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Strict Authentication: All invoice reads (by ID, invoice_no, or list) and mutations contain client PII & financial data
requireApiAuth($pdo);

if ($method === 'GET') {
    if (isset($_GET['id']) || isset($_GET['invoice_no'])) {
        if (isset($_GET['id'])) {
            $stmt = $pdo->prepare("SELECT i.*, c.name as client_name, c.company_name, c.phone, c.email, c.gstin FROM invoices i LEFT JOIN clients c ON i.client_id = c.id WHERE i.id = ?");
            $stmt->execute([intval($_GET['id'])]);
        } else {
            $stmt = $pdo->prepare("SELECT i.*, c.name as client_name, c.company_name, c.phone, c.email, c.gstin FROM invoices i LEFT JOIN clients c ON i.client_id = c.id WHERE i.invoice_no = ?");
            $stmt->execute([trim($_GET['invoice_no'])]);
        }
        $inv = $stmt->fetch();
        if (!$inv) {
            jsonResponse(['success' => false, 'message' => 'Invoice not found'], 404);
        }
        $inv['items'] = !empty($inv['items_json']) ? json_decode($inv['items_json'], true) : [];
        jsonResponse(['success' => true, 'data' => $inv]);
    }

    $stmt = $pdo->query("SELECT i.*, c.name as client_name, c.company_name, c.phone, c.email, c.gstin FROM invoices i LEFT JOIN clients c ON i.client_id = c.id ORDER BY i.id DESC");
    $invoices = $stmt->fetchAll();
    foreach ($invoices as &$row) {
        $row['items'] = !empty($row['items_json']) ? json_decode($row['items_json'], true) : [];
    }
    jsonResponse(['success' => true, 'count' => count($invoices), 'data' => $invoices]);
}

if ($method === 'POST' || $method === 'PUT' || $method === 'DELETE') {
    $input = getJsonInput();
    if (empty($input)) {
        $input = $_POST;
    }

    $action = $input['action'] ?? ($method === 'DELETE' ? 'delete' : 'save');

    if ($action === 'delete') {
        $id = intval($input['id'] ?? ($_GET['id'] ?? 0));
        $invoice_no = trim($input['invoice_no'] ?? ($input['invoiceNo'] ?? ''));
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM invoices WHERE id = ?");
            $stmt->execute([$id]);
        } elseif (!empty($invoice_no)) {
            $stmt = $pdo->prepare("DELETE FROM invoices WHERE invoice_no = ?");
            $stmt->execute([$invoice_no]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Valid invoice ID or invoice_no required'], 400);
        }
        jsonResponse(['success' => true, 'message' => 'Invoice deleted successfully']);
    }

    $invoice_no = trim($input['invoice_no'] ?? ($input['invoiceNo'] ?? ''));
    $quotation_id = intval($input['quotation_id'] ?? ($input['quotationId'] ?? 0));
    $client_id = intval($input['client_id'] ?? ($input['clientId'] ?? 0));
    $event_id = intval($input['event_id'] ?? ($input['eventId'] ?? 0));
    $invoice_type = trim($input['invoice_type'] ?? ($input['invoiceType'] ?? 'tax_invoice'));
    $subtotal = floatval($input['subtotal'] ?? ($input['taxableAmount'] ?? 0));
    $tax_percent = floatval($input['tax_percent'] ?? 18.0);
    $tax_amount = floatval($input['tax_amount'] ?? ($input['totalTax'] ?? 0));
    $grand_total = floatval($input['grand_total'] ?? ($input['totalAmountAfterTax'] ?? 0));
    $advance_requested = floatval($input['advance_requested'] ?? 0);
    $amount_paid = floatval($input['amount_paid'] ?? ($input['amountPaid'] ?? 0));
    $status = trim($input['status'] ?? 'unpaid');
    $due_date = trim($input['due_date'] ?? ($input['dueDate'] ?? ($input['invoiceDate'] ?? '')));
    $razorpay_payment_link = trim($input['razorpay_payment_link'] ?? ($input['razorpayLink'] ?? ''));
    $razorpay_link_id = trim($input['razorpay_link_id'] ?? '');
    $notes = trim($input['notes'] ?? '');

    $items = $input['items'] ?? [];
    $items_json = is_array($items) ? json_encode($items, JSON_UNESCAPED_SLASHES) : strval($input['items_json'] ?? '[]');

    if (empty($invoice_no)) {
        $invoice_no = 'INV-' . date('Y') . '-' . rand(100, 999);
    }

    // Check if invoice exists by invoice_no or id
    $stmtCheck = $pdo->prepare("SELECT id FROM invoices WHERE invoice_no = ?");
    $stmtCheck->execute([$invoice_no]);
    $existing = $stmtCheck->fetch();

    $id = intval($input['id'] ?? ($existing ? $existing['id'] : 0));

    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE invoices SET invoice_no = ?, quotation_id = ?, client_id = ?, event_id = ?, invoice_type = ?, subtotal = ?, tax_percent = ?, tax_amount = ?, grand_total = ?, advance_requested = ?, amount_paid = ?, status = ?, due_date = ?, razorpay_payment_link = ?, razorpay_link_id = ?, items_json = ?, notes = ? WHERE id = ?");
        $stmt->execute([$invoice_no, $quotation_id, $client_id, $event_id, $invoice_type, $subtotal, $tax_percent, $tax_amount, $grand_total, $advance_requested, $amount_paid, $status, $due_date, $razorpay_payment_link, $razorpay_link_id, $items_json, $notes, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO invoices (invoice_no, quotation_id, client_id, event_id, invoice_type, subtotal, tax_percent, tax_amount, grand_total, advance_requested, amount_paid, status, due_date, razorpay_payment_link, razorpay_link_id, items_json, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$invoice_no, $quotation_id, $client_id, $event_id, $invoice_type, $subtotal, $tax_percent, $tax_amount, $grand_total, $advance_requested, $amount_paid, $status, $due_date, $razorpay_payment_link, $razorpay_link_id, $items_json, $notes]);
        $id = intval($pdo->lastInsertId());
    }

    $stmt = $pdo->prepare("SELECT i.*, c.name as client_name, c.company_name FROM invoices i LEFT JOIN clients c ON i.client_id = c.id WHERE i.id = ?");
    $stmt->execute([$id]);
    $saved = $stmt->fetch();
    $saved['items'] = !empty($saved['items_json']) ? json_decode($saved['items_json'], true) : [];

    jsonResponse(['success' => true, 'message' => 'Invoice saved successfully', 'data' => $saved]);
}
