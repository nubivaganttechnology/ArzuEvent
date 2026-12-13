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
            $stmt = $pdo->prepare("SELECT q.*, COALESCE(NULLIF(q.client_name, ''), c.name, '') as client_name, COALESCE(NULLIF(q.client_company, ''), c.company_name, '') as company_name, COALESCE(NULLIF(q.client_phone, ''), c.phone, '') as phone, COALESCE(NULLIF(q.client_email, ''), c.email, '') as email, COALESCE(NULLIF(q.client_gstin, ''), c.gstin, '') as gstin FROM quotations q LEFT JOIN clients c ON q.client_id = c.id WHERE q.id = ?");
            $stmt->execute([intval($_GET['id'])]);
        } else {
            $stmt = $pdo->prepare("SELECT q.*, COALESCE(NULLIF(q.client_name, ''), c.name, '') as client_name, COALESCE(NULLIF(q.client_company, ''), c.company_name, '') as company_name, COALESCE(NULLIF(q.client_phone, ''), c.phone, '') as phone, COALESCE(NULLIF(q.client_email, ''), c.email, '') as email, COALESCE(NULLIF(q.client_gstin, ''), c.gstin, '') as gstin FROM quotations q LEFT JOIN clients c ON q.client_id = c.id WHERE q.quotation_no = ?");
            $stmt->execute([trim($_GET['quotation_no'])]);
        }
        $q = $stmt->fetch();
        if (!$q) {
            jsonResponse(['success' => false, 'message' => 'Quotation not found'], 404);
        }
        $q['items'] = !empty($q['items_json']) ? json_decode($q['items_json'], true) : [];
        jsonResponse(['success' => true, 'data' => $q]);
    }

    $stmt = $pdo->query("SELECT q.*, COALESCE(NULLIF(q.client_name, ''), c.name, '') as client_name, COALESCE(NULLIF(q.client_company, ''), c.company_name, '') as company_name, COALESCE(NULLIF(q.client_phone, ''), c.phone, '') as phone, COALESCE(NULLIF(q.client_email, ''), c.email, '') as email, COALESCE(NULLIF(q.client_gstin, ''), c.gstin, '') as gstin FROM quotations q LEFT JOIN clients c ON q.client_id = c.id ORDER BY q.id DESC");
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
    $quotation_type = trim($input['quotation_type'] ?? ($input['quotationType'] ?? 'quotation'));
    $quotation_date = trim($input['quotation_date'] ?? ($input['quotationDate'] ?? ''));
    $client_id = intval($input['client_id'] ?? ($input['clientId'] ?? 0));
    $client_name = trim($input['client_name'] ?? ($input['clientName'] ?? ''));
    $client_company = trim($input['client_company'] ?? ($input['clientCompany'] ?? ''));
    $client_phone = trim($input['client_phone'] ?? ($input['clientPhone'] ?? ''));
    $client_email = trim($input['client_email'] ?? ($input['clientEmail'] ?? ''));
    $client_address = trim($input['client_address'] ?? ($input['clientAddress'] ?? ''));
    $client_gstin = trim($input['client_gstin'] ?? ($input['clientGstin'] ?? ''));
    $event_id = intval($input['event_id'] ?? ($input['eventId'] ?? 0));
    $event_title = trim($input['event_title'] ?? ($input['eventTitle'] ?? ''));
    $venue = trim($input['venue'] ?? '');
    $event_date = trim($input['event_date'] ?? ($input['eventDate'] ?? ''));
    $subtotal = floatval($input['subtotal'] ?? 0);
    $discount_amount = floatval($input['discount_amount'] ?? ($input['discountAmount'] ?? 0));
    $taxable_amount = floatval($input['taxable_amount'] ?? ($input['taxableAmount'] ?? $subtotal));
    $tax_percent = floatval($input['tax_percent'] ?? ($input['taxPercent'] ?? 18.0));
    $tax_amount = floatval($input['tax_amount'] ?? ($input['taxAmount'] ?? 0));
    $grand_total = floatval($input['grand_total'] ?? ($input['grandTotal'] ?? 0));
    $advance_percent_required = floatval($input['advance_percent_required'] ?? ($input['advancePercentRequired'] ?? 50.0));
    $estimated_vendor_cost = floatval($input['estimated_vendor_cost'] ?? ($input['estimatedVendorCost'] ?? 0));
    $terms_and_conditions = trim($input['terms_and_conditions'] ?? ($input['termsAndConditions'] ?? ''));
    $bank_name = trim($input['bank_name'] ?? ($input['bankName'] ?? ''));
    $account_no = trim($input['account_no'] ?? ($input['accountNo'] ?? ''));
    $branch_ifsc = trim($input['branch_ifsc'] ?? ($input['branchIfsc'] ?? ''));
    $status = trim($input['status'] ?? 'sent');
    $valid_until = trim($input['valid_until'] ?? ($input['validUntil'] ?? ''));
    $advance_paid_amount = floatval($input['advance_paid_amount'] ?? ($input['advancePaidAmount'] ?? 0));
    $advance_payment_date = trim($input['advance_payment_date'] ?? ($input['advancePaymentDate'] ?? ''));
    $advance_payment_mode = trim($input['advance_payment_mode'] ?? ($input['advancePaymentMode'] ?? ''));
    $advance_payment_ref = trim($input['advance_payment_ref'] ?? ($input['advancePaymentRef'] ?? ''));
    $converted_invoice_id = isset($input['converted_invoice_id']) || isset($input['convertedInvoiceId'])
        ? intval($input['converted_invoice_id'] ?? $input['convertedInvoiceId'])
        : null;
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

    if (empty($quotation_no)) {
        $quotation_no = 'QT-' . date('Y') . '-' . rand(100, 999);
    }

    // Check if quotation exists by quotation_no or id
    $stmtCheck = $pdo->prepare("SELECT id FROM quotations WHERE quotation_no = ?");
    $stmtCheck->execute([$quotation_no]);
    $existing = $stmtCheck->fetch();

    $id = intval($input['id'] ?? ($existing ? $existing['id'] : 0));

    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE quotations SET
            quotation_no = ?, quotation_type = ?, quotation_date = ?, valid_until = ?,
            client_id = ?, client_name = ?, client_company = ?, client_phone = ?, client_email = ?, client_address = ?, client_gstin = ?,
            event_id = ?, event_title = ?, venue = ?, event_date = ?,
            subtotal = ?, discount_amount = ?, taxable_amount = ?, tax_percent = ?, tax_amount = ?, grand_total = ?,
            advance_percent_required = ?, estimated_vendor_cost = ?, terms_and_conditions = ?,
            bank_name = ?, account_no = ?, branch_ifsc = ?, status = ?,
            advance_paid_amount = ?, advance_payment_date = ?, advance_payment_mode = ?, advance_payment_ref = ?,
            converted_invoice_id = ?, items_json = ?, notes = ?
            WHERE id = ?");
        $stmt->execute([
            $quotation_no, $quotation_type, $quotation_date, $valid_until,
            $client_id, $client_name, $client_company, $client_phone, $client_email, $client_address, $client_gstin,
            $event_id, $event_title, $venue, $event_date,
            $subtotal, $discount_amount, $taxable_amount, $tax_percent, $tax_amount, $grand_total,
            $advance_percent_required, $estimated_vendor_cost, $terms_and_conditions,
            $bank_name, $account_no, $branch_ifsc, $status,
            $advance_paid_amount, $advance_payment_date, $advance_payment_mode, $advance_payment_ref,
            $converted_invoice_id, $items_json, $notes, $id
        ]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO quotations (
            quotation_no, quotation_type, quotation_date, valid_until,
            client_id, client_name, client_company, client_phone, client_email, client_address, client_gstin,
            event_id, event_title, venue, event_date,
            subtotal, discount_amount, taxable_amount, tax_percent, tax_amount, grand_total,
            advance_percent_required, estimated_vendor_cost, terms_and_conditions,
            bank_name, account_no, branch_ifsc, status,
            advance_paid_amount, advance_payment_date, advance_payment_mode, advance_payment_ref,
            converted_invoice_id, items_json, notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $quotation_no, $quotation_type, $quotation_date, $valid_until,
            $client_id, $client_name, $client_company, $client_phone, $client_email, $client_address, $client_gstin,
            $event_id, $event_title, $venue, $event_date,
            $subtotal, $discount_amount, $taxable_amount, $tax_percent, $tax_amount, $grand_total,
            $advance_percent_required, $estimated_vendor_cost, $terms_and_conditions,
            $bank_name, $account_no, $branch_ifsc, $status,
            $advance_paid_amount, $advance_payment_date, $advance_payment_mode, $advance_payment_ref,
            $converted_invoice_id, $items_json, $notes
        ]);
        $id = intval($pdo->lastInsertId());
    }

    $stmt = $pdo->prepare("SELECT q.*, c.name as client_name, c.company_name FROM quotations q LEFT JOIN clients c ON q.client_id = c.id WHERE q.id = ?");
    $stmt->execute([$id]);
    $saved = $stmt->fetch();
    $saved['items'] = !empty($saved['items_json']) ? json_decode($saved['items_json'], true) : [];

    jsonResponse(['success' => true, 'message' => 'Quotation saved successfully', 'data' => $saved]);
}
