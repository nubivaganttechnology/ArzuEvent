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
            $stmt = $pdo->prepare("SELECT i.*, COALESCE(NULLIF(i.bill_to, ''), c.company_name, c.name, '') as bill_to, COALESCE(NULLIF(i.bill_to, ''), c.name, '') as client_name, c.company_name, c.phone, c.email, COALESCE(NULLIF(i.gstin, ''), c.gstin, '') as gstin FROM invoices i LEFT JOIN clients c ON i.client_id = c.id WHERE i.id = ?");
            $stmt->execute([intval($_GET['id'])]);
        } else {
            $stmt = $pdo->prepare("SELECT i.*, COALESCE(NULLIF(i.bill_to, ''), c.company_name, c.name, '') as bill_to, COALESCE(NULLIF(i.bill_to, ''), c.name, '') as client_name, c.company_name, c.phone, c.email, COALESCE(NULLIF(i.gstin, ''), c.gstin, '') as gstin FROM invoices i LEFT JOIN clients c ON i.client_id = c.id WHERE i.invoice_no = ?");
            $stmt->execute([trim($_GET['invoice_no'])]);
        }
        $inv = $stmt->fetch();
        if (!$inv) {
            jsonResponse(['success' => false, 'message' => 'Invoice not found'], 404);
        }
        $inv['items'] = !empty($inv['items_json']) ? json_decode($inv['items_json'], true) : [];
        jsonResponse(['success' => true, 'data' => $inv]);
    }

    $stmt = $pdo->query("SELECT i.*, COALESCE(NULLIF(i.bill_to, ''), c.company_name, c.name, '') as bill_to, COALESCE(NULLIF(i.bill_to, ''), c.name, '') as client_name, c.company_name, c.phone, c.email, COALESCE(NULLIF(i.gstin, ''), c.gstin, '') as gstin FROM invoices i LEFT JOIN clients c ON i.client_id = c.id ORDER BY i.id DESC");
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
    $invoice_date = trim($input['invoice_date'] ?? ($input['invoiceDate'] ?? ''));
    $event_date = trim($input['event_date'] ?? ($input['eventDate'] ?? ''));
    $bill_to = trim($input['bill_to'] ?? ($input['billTo'] ?? ''));
    $address = trim($input['address'] ?? '');
    $gstin = trim($input['gstin'] ?? '');
    $hotel = trim($input['hotel'] ?? '');
    $location = trim($input['location'] ?? '');
    $place_of_supply = trim($input['place_of_supply'] ?? ($input['placeOfSupply'] ?? '19-West Bengal'));
    $reverse_charge = trim($input['reverse_charge'] ?? ($input['reverseCharge'] ?? 'NO'));
    $quotation_id = intval($input['quotation_id'] ?? ($input['quotationId'] ?? 0));
    $client_id = intval($input['client_id'] ?? ($input['clientId'] ?? 0));
    $event_id = intval($input['event_id'] ?? ($input['eventId'] ?? 0));
    $invoice_type = trim($input['invoice_type'] ?? ($input['invoiceType'] ?? 'tax_invoice'));
    $subtotal = floatval($input['subtotal'] ?? ($input['taxableAmount'] ?? ($input['taxable_amount'] ?? 0)));
    $cgst = floatval($input['cgst'] ?? 0);
    $sgst = floatval($input['sgst'] ?? 0);
    $tax_percent = floatval($input['tax_percent'] ?? 18.0);
    $tax_amount = floatval($input['tax_amount'] ?? ($input['totalTax'] ?? ($input['total_tax'] ?? 0)));
    $grand_total = floatval($input['grand_total'] ?? ($input['totalAmountAfterTax'] ?? ($input['total_amount_after_tax'] ?? 0)));
    $amount_in_words = trim($input['amount_in_words'] ?? ($input['amountInWords'] ?? ''));
    $bank_name = trim($input['bank_name'] ?? ($input['bankName'] ?? ''));
    $account_no = trim($input['account_no'] ?? ($input['accountNo'] ?? ''));
    $branch_ifsc = trim($input['branch_ifsc'] ?? ($input['branchIfsc'] ?? ''));
    $advance_requested = floatval($input['advance_requested'] ?? 0);
    $amount_paid = floatval($input['amount_paid'] ?? ($input['amountPaid'] ?? 0));
    $status = trim($input['status'] ?? 'unpaid');
    $due_date = trim($input['due_date'] ?? ($input['dueDate'] ?? ($event_date !== '' ? $event_date : $invoice_date)));
    $razorpay_payment_link = trim($input['razorpay_payment_link'] ?? ($input['razorpayLink'] ?? ''));
    $razorpay_link_id = trim($input['razorpay_link_id'] ?? '');
    $estimated_vendor_cost = floatval($input['estimated_vendor_cost'] ?? ($input['estimatedVendorCost'] ?? 0));
    $notes = trim($input['notes'] ?? '');

    if (!empty($input['items']) && is_array($input['items'])) {
        $items_json = json_encode(array_values($input['items']), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    } elseif (!empty($input['items_json'])) {
        $items_json = is_array($input['items_json'])
            ? json_encode(array_values($input['items_json']), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            : strval($input['items_json']);
    } else {
        $items_json = '[]';
    }

    if (empty($invoice_no)) {
        $invoice_no = 'INV-' . date('Y') . '-' . rand(100, 999);
    }

    // Check if invoice exists by invoice_no or id
    $stmtCheck = $pdo->prepare("SELECT id FROM invoices WHERE invoice_no = ?");
    $stmtCheck->execute([$invoice_no]);
    $existing = $stmtCheck->fetch();

    $id = intval($input['id'] ?? ($existing ? $existing['id'] : 0));

    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE invoices SET
            invoice_no = ?, invoice_date = ?, event_date = ?, bill_to = ?, address = ?, gstin = ?, hotel = ?, location = ?,
            place_of_supply = ?, reverse_charge = ?, quotation_id = ?, client_id = ?, event_id = ?, invoice_type = ?,
            subtotal = ?, taxable_amount = ?, cgst = ?, sgst = ?, tax_percent = ?, tax_amount = ?, total_tax = ?,
            grand_total = ?, total_amount_after_tax = ?, amount_in_words = ?, bank_name = ?, account_no = ?, branch_ifsc = ?,
            advance_requested = ?, amount_paid = ?, status = ?, due_date = ?, razorpay_payment_link = ?, razorpay_link_id = ?,
            estimated_vendor_cost = ?, items_json = ?, notes = ?
            WHERE id = ?");
        $stmt->execute([
            $invoice_no, $invoice_date, $event_date, $bill_to, $address, $gstin, $hotel, $location,
            $place_of_supply, $reverse_charge, $quotation_id, $client_id, $event_id, $invoice_type,
            $subtotal, $subtotal, $cgst, $sgst, $tax_percent, $tax_amount, $tax_amount,
            $grand_total, $grand_total, $amount_in_words, $bank_name, $account_no, $branch_ifsc,
            $advance_requested, $amount_paid, $status, $due_date, $razorpay_payment_link, $razorpay_link_id,
            $estimated_vendor_cost, $items_json, $notes, $id
        ]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO invoices (
            invoice_no, invoice_date, event_date, bill_to, address, gstin, hotel, location,
            place_of_supply, reverse_charge, quotation_id, client_id, event_id, invoice_type,
            subtotal, taxable_amount, cgst, sgst, tax_percent, tax_amount, total_tax,
            grand_total, total_amount_after_tax, amount_in_words, bank_name, account_no, branch_ifsc,
            advance_requested, amount_paid, status, due_date, razorpay_payment_link, razorpay_link_id,
            estimated_vendor_cost, items_json, notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $invoice_no, $invoice_date, $event_date, $bill_to, $address, $gstin, $hotel, $location,
            $place_of_supply, $reverse_charge, $quotation_id, $client_id, $event_id, $invoice_type,
            $subtotal, $subtotal, $cgst, $sgst, $tax_percent, $tax_amount, $tax_amount,
            $grand_total, $grand_total, $amount_in_words, $bank_name, $account_no, $branch_ifsc,
            $advance_requested, $amount_paid, $status, $due_date, $razorpay_payment_link, $razorpay_link_id,
            $estimated_vendor_cost, $items_json, $notes
        ]);
        $id = intval($pdo->lastInsertId());
    }

    $stmt = $pdo->prepare("SELECT i.*, c.name as client_name, c.company_name FROM invoices i LEFT JOIN clients c ON i.client_id = c.id WHERE i.id = ?");
    $stmt->execute([$id]);
    $saved = $stmt->fetch();
    $saved['items'] = !empty($saved['items_json']) ? json_decode($saved['items_json'], true) : [];

    jsonResponse(['success' => true, 'message' => 'Invoice saved successfully', 'data' => $saved]);
}
