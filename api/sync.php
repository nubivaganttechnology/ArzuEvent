<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$pdo = getDbConnection();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Strict Authentication: Billing sync contains sensitive financial data and requires verified auth
requireApiAuth($pdo);

function resolveItemsJsonFromPayload(array $record, ?string $existingItemsJson = null): string {
    if (isset($record['items']) && is_array($record['items']) && count($record['items']) > 0) {
        return json_encode(array_values($record['items']), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    if (isset($record['items_json'])) {
        if (is_array($record['items_json'])) {
            return json_encode(array_values($record['items_json']), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        $raw = trim((string)$record['items_json']);
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                if (count($decoded) === 0 && !empty($existingItemsJson) && $existingItemsJson !== '[]') {
                    // Only allow clearing if items array was explicitly sent empty; keep existing if empty string/placeholder
                    return isset($record['items']) && is_array($record['items']) ? '[]' : $existingItemsJson;
                }
                return json_encode(array_values($decoded), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            }
        }
    }
    if (isset($record['items']) && is_array($record['items'])) {
        if (count($record['items']) === 0 && !empty($existingItemsJson) && $existingItemsJson !== '[]') {
            return $existingItemsJson;
        }
        return json_encode(array_values($record['items']), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    return (!empty($existingItemsJson)) ? $existingItemsJson : '[]';
}

function fetchAllServerData($pdo) {
    // 1. Invoices
    $stmtInv = $pdo->query("SELECT i.*,
        COALESCE(NULLIF(i.bill_to, ''), c.company_name, c.name, '') as bill_to,
        COALESCE(NULLIF(i.bill_to, ''), c.name, '') as client_name,
        c.company_name,
        c.phone,
        c.email,
        COALESCE(NULLIF(i.gstin, ''), c.gstin, '') as gstin,
        COALESCE(NULLIF(i.address, ''), c.address, '') as address
        FROM invoices i LEFT JOIN clients c ON i.client_id = c.id ORDER BY i.id ASC");
    $invoices = $stmtInv->fetchAll();
    foreach ($invoices as &$inv) {
        $decoded = !empty($inv['items_json']) ? json_decode($inv['items_json'], true) : [];
        $inv['items'] = is_array($decoded) ? $decoded : [];
    }

    // 2. Quotations
    $stmtQ = $pdo->query("SELECT q.*,
        COALESCE(NULLIF(q.client_name, ''), c.name, '') as client_name,
        COALESCE(NULLIF(q.client_company, ''), c.company_name, '') as company_name,
        COALESCE(NULLIF(q.client_phone, ''), c.phone, '') as phone,
        COALESCE(NULLIF(q.client_email, ''), c.email, '') as email,
        COALESCE(NULLIF(q.client_address, ''), c.address, '') as address,
        COALESCE(NULLIF(q.client_gstin, ''), c.gstin, '') as gstin
        FROM quotations q LEFT JOIN clients c ON q.client_id = c.id ORDER BY q.id ASC");
    $quotations = $stmtQ->fetchAll();
    foreach ($quotations as &$q) {
        $decoded = !empty($q['items_json']) ? json_decode($q['items_json'], true) : [];
        $q['items'] = is_array($decoded) ? $decoded : [];
    }

    // 3. Clients
    $stmtC = $pdo->query("SELECT * FROM clients ORDER BY id ASC");
    $clients = $stmtC->fetchAll();

    // 4. Events
    $stmtE = $pdo->query("SELECT e.*, COALESCE(NULLIF(e.client_name, ''), c.name, '') as client_name, c.company_name FROM billing_events e LEFT JOIN clients c ON e.client_id = c.id ORDER BY e.id ASC");
    $events = $stmtE->fetchAll();

    // 5. Expenses
    $stmtExp = $pdo->query("SELECT ex.*, COALESCE(NULLIF(ex.event_name, ''), e.event_name, '') as event_name FROM expenses ex LEFT JOIN billing_events e ON ex.event_id = e.id ORDER BY ex.id ASC");
    $expenses = $stmtExp->fetchAll();

    // 6. Settings (never expose server auth/payment secrets)
    $stmtS = $pdo->query("SELECT setting_key, setting_value FROM billing_settings");
    $sRows = $stmtS->fetchAll();
    $settings = [];
    $blockedSettingKeys = ['api_secret_key', 'apisecretkey', 'api_key', 'admin_token', 'authtoken', 'razorpay_key_secret', 'password', 'secret'];
    foreach ($sRows as $sr) {
        if (in_array(strtolower((string)$sr['setting_key']), $blockedSettingKeys, true)) {
            continue;
        }
        $settings[$sr['setting_key']] = $sr['setting_value'];
    }

    // 7. Projects (Portfolio Showcase)
    $stmtProj = $pdo->query("SELECT * FROM projects ORDER BY display_order ASC, id DESC");
    $projects = $stmtProj->fetchAll();
    foreach ($projects as &$p) {
        $p['services_delivered'] = !empty($p['services_delivered']) ? json_decode($p['services_delivered'], true) : [];
        $p['gallery_images'] = !empty($p['gallery_images']) ? json_decode($p['gallery_images'], true) : [];
    }

    // 8. Reviews
    $stmtRev = $pdo->query("SELECT * FROM reviews ORDER BY display_order ASC, id DESC");
    $reviews = $stmtRev->fetchAll();

    // 9. Brands
    $stmtBr = $pdo->query("SELECT * FROM brands ORDER BY display_order ASC, id ASC");
    $brands = $stmtBr->fetchAll();

    // 10. Consultation Inquiries/Leads
    $stmtInq = $pdo->query("SELECT * FROM inquiries ORDER BY id DESC");
    $inquiries = $stmtInq->fetchAll();

    return [
        'invoices' => $invoices,
        'quotations' => $quotations,
        'clients' => $clients,
        'events' => $events,
        'expenses' => $expenses,
        'settings' => $settings,
        'projects' => $projects,
        'reviews' => $reviews,
        'brands' => $brands,
        'inquiries' => $inquiries,
        'synced_at' => date('Y-m-d H:i:s')
    ];
}

if ($method === 'GET') {
    $data = fetchAllServerData($pdo);
    jsonResponse([
        'success' => true,
        'message' => 'Full server dataset retrieved',
        'data' => $data
    ]);
}

if ($method === 'POST') {
    $payload = getJsonInput();
    if (empty($payload)) {
        $payload = $_POST;
    }

    $pdo->beginTransaction();

    try {
        // 0. Process explicit client-side deletions before upserts
        if (!empty($payload['deleted_quotation_nos']) && is_array($payload['deleted_quotation_nos'])) {
            $delQNo = $pdo->prepare("DELETE FROM quotations WHERE quotation_no = ?");
            foreach ($payload['deleted_quotation_nos'] as $qNo) {
                $val = trim((string)$qNo);
                if ($val !== '') $delQNo->execute([$val]);
            }
        }
        if (!empty($payload['deleted_quotation_ids']) && is_array($payload['deleted_quotation_ids'])) {
            $delQId = $pdo->prepare("DELETE FROM quotations WHERE id = ?");
            foreach ($payload['deleted_quotation_ids'] as $delId) {
                if (intval($delId) > 0) $delQId->execute([intval($delId)]);
            }
        }
        if (!empty($payload['deleted_invoice_nos']) && is_array($payload['deleted_invoice_nos'])) {
            $delINo = $pdo->prepare("DELETE FROM invoices WHERE invoice_no = ?");
            foreach ($payload['deleted_invoice_nos'] as $iNo) {
                $val = trim((string)$iNo);
                if ($val !== '') $delINo->execute([$val]);
            }
        }
        if (!empty($payload['deleted_invoice_ids']) && is_array($payload['deleted_invoice_ids'])) {
            $delIId = $pdo->prepare("DELETE FROM invoices WHERE id = ?");
            foreach ($payload['deleted_invoice_ids'] as $delId) {
                if (intval($delId) > 0) $delIId->execute([intval($delId)]);
            }
        }
        if (!empty($payload['deleted_client_ids']) && is_array($payload['deleted_client_ids'])) {
            $delCId = $pdo->prepare("DELETE FROM clients WHERE id = ?");
            foreach ($payload['deleted_client_ids'] as $delId) {
                if (intval($delId) > 0) $delCId->execute([intval($delId)]);
            }
        }
        if (!empty($payload['deleted_expense_ids']) && is_array($payload['deleted_expense_ids'])) {
            $delEId = $pdo->prepare("DELETE FROM expenses WHERE id = ?");
            foreach ($payload['deleted_expense_ids'] as $delId) {
                if (intval($delId) > 0) $delEId->execute([intval($delId)]);
            }
        }
        if (!empty($payload['deleted_event_ids']) && is_array($payload['deleted_event_ids'])) {
            $delEvId = $pdo->prepare("DELETE FROM billing_events WHERE id = ?");
            foreach ($payload['deleted_event_ids'] as $delId) {
                if (intval($delId) > 0) $delEvId->execute([intval($delId)]);
            }
        }
        if (!empty($payload['deleted_project_ids']) && is_array($payload['deleted_project_ids'])) {
            $delProjId = $pdo->prepare("DELETE FROM projects WHERE id = ?");
            foreach ($payload['deleted_project_ids'] as $delId) {
                if (intval($delId) > 0) $delProjId->execute([intval($delId)]);
            }
        }
        if (!empty($payload['deleted_review_ids']) && is_array($payload['deleted_review_ids'])) {
            $delRevId = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
            foreach ($payload['deleted_review_ids'] as $delId) {
                if (intval($delId) > 0) $delRevId->execute([intval($delId)]);
            }
        }
        if (!empty($payload['deleted_inquiry_ids']) && is_array($payload['deleted_inquiry_ids'])) {
            $delInqId = $pdo->prepare("DELETE FROM inquiries WHERE id = ?");
            foreach ($payload['deleted_inquiry_ids'] as $delId) {
                if (intval($delId) > 0) $delInqId->execute([intval($delId)]);
            }
        }
        if (!empty($payload['inquiry_updates']) && is_array($payload['inquiry_updates'])) {
            $allowedStatuses = ['new', 'contacted', 'quoted', 'booked', 'archived'];
            $updInq = $pdo->prepare("UPDATE inquiries SET status = ? WHERE id = ?");
            foreach ($payload['inquiry_updates'] as $iu) {
                $iid = intval($iu['id'] ?? 0);
                $st = trim((string)($iu['status'] ?? ''));
                if ($iid > 0 && in_array($st, $allowedStatuses, true)) {
                    $updInq->execute([$st, $iid]);
                }
            }
        }

        // 1. Sync Clients
        if (!empty($payload['clients']) && is_array($payload['clients'])) {
            foreach ($payload['clients'] as $c) {
                $name = trim($c['name'] ?? '');
                if (empty($name)) continue;
                $clientType = trim($c['clientType'] ?? ($c['client_type'] ?? 'corporate'));
                $phone = trim($c['phone'] ?? '');
                $company_name = trim($c['companyName'] ?? ($c['company_name'] ?? ''));
                $designation = trim($c['designation'] ?? '');
                $company_logo = trim($c['companyLogo'] ?? ($c['company_logo'] ?? ''));
                $email = trim($c['email'] ?? '');
                $gstin = trim($c['gstin'] ?? '');
                $address = trim($c['address'] ?? '');
                $city = trim($c['city'] ?? '');
                $state = trim($c['state'] ?? '');
                $pincode = trim($c['pincode'] ?? '');
                $notes = trim($c['notes'] ?? '');

                // Check by ID or Phone
                $existing = null;
                if (!empty($c['id']) && intval($c['id']) > 0) {
                    $st = $pdo->prepare("SELECT id FROM clients WHERE id = ?");
                    $st->execute([intval($c['id'])]);
                    $existing = $st->fetch();
                }
                if (!$existing && !empty($phone)) {
                    $st = $pdo->prepare("SELECT id FROM clients WHERE phone = ?");
                    $st->execute([$phone]);
                    $existing = $st->fetch();
                }

                if ($existing) {
                    $u = $pdo->prepare("UPDATE clients SET 
                        name = COALESCE(NULLIF(?, ''), name), 
                        client_type = COALESCE(NULLIF(?, ''), client_type),
                        company_name = COALESCE(NULLIF(?, ''), company_name), 
                        designation = COALESCE(NULLIF(?, ''), designation),
                        company_logo = COALESCE(NULLIF(?, ''), company_logo),
                        phone = COALESCE(NULLIF(?, ''), phone), 
                        email = COALESCE(NULLIF(?, ''), email), 
                        gstin = COALESCE(NULLIF(?, ''), gstin), 
                        address = COALESCE(NULLIF(?, ''), address), 
                        city = COALESCE(NULLIF(?, ''), city), 
                        state = COALESCE(NULLIF(?, ''), state), 
                        pincode = COALESCE(NULLIF(?, ''), pincode),
                        notes = COALESCE(NULLIF(?, ''), notes) 
                        WHERE id = ?");
                    $u->execute([$name, $clientType, $company_name, $designation, $company_logo, $phone, $email, $gstin, $address, $city, $state, $pincode, $notes, $existing['id']]);
                } else {
                    $ins = $pdo->prepare("INSERT INTO clients (name, client_type, company_name, designation, company_logo, phone, email, gstin, address, city, state, pincode, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $ins->execute([$name, $clientType, $company_name, $designation, $company_logo, $phone, $email, $gstin, $address, $city, $state, $pincode, $notes]);
                }
            }
        }

        // 2. Sync Events
        if (!empty($payload['events']) && is_array($payload['events'])) {
            foreach ($payload['events'] as $e) {
                $eventName = trim($e['eventName'] ?? ($e['event_name'] ?? ''));
                if (empty($eventName)) continue;
                $clientId = intval($e['clientId'] ?? ($e['client_id'] ?? 0));
                $clientName = trim($e['clientName'] ?? ($e['client_name'] ?? ''));
                $eventType = trim($e['eventType'] ?? ($e['event_type'] ?? 'wedding'));
                $eventDate = trim($e['eventDate'] ?? ($e['event_date'] ?? ''));
                $venue = trim($e['venue'] ?? '');
                $budget = floatval($e['targetBudget'] ?? ($e['target_budget'] ?? 0));
                $status = trim($e['status'] ?? 'confirmed');
                $totalBilled = floatval($e['totalBilled'] ?? ($e['total_billed'] ?? 0));
                $totalReceived = floatval($e['totalReceived'] ?? ($e['total_received'] ?? 0));
                $totalExpenses = floatval($e['totalExpenses'] ?? ($e['total_expenses'] ?? 0));
                $notes = trim($e['notes'] ?? '');

                $existing = null;
                if (!empty($e['id']) && intval($e['id']) > 0) {
                    $st = $pdo->prepare("SELECT id FROM billing_events WHERE id = ?");
                    $st->execute([intval($e['id'])]);
                    $existing = $st->fetch();
                }
                if (!$existing) {
                    $st = $pdo->prepare("SELECT id FROM billing_events WHERE event_name = ?");
                    $st->execute([$eventName]);
                    $existing = $st->fetch();
                }

                if ($existing) {
                    $u = $pdo->prepare("UPDATE billing_events SET client_id = ?, client_name = COALESCE(NULLIF(?, ''), client_name), event_type = ?, event_date = ?, venue = ?, target_budget = ?, status = ?, total_billed = ?, total_received = ?, total_expenses = ?, notes = ? WHERE id = ?");
                    $u->execute([$clientId, $clientName, $eventType, $eventDate, $venue, $budget, $status, $totalBilled, $totalReceived, $totalExpenses, $notes, $existing['id']]);
                } else {
                    $ins = $pdo->prepare("INSERT INTO billing_events (client_id, client_name, event_name, event_type, event_date, venue, target_budget, status, total_billed, total_received, total_expenses, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $ins->execute([$clientId, $clientName, $eventName, $eventType, $eventDate, $venue, $budget, $status, $totalBilled, $totalReceived, $totalExpenses, $notes]);
                }
            }
        }

        // 3. Sync Quotations (Full 36+ columns)
        if (!empty($payload['quotations']) && is_array($payload['quotations'])) {
            foreach ($payload['quotations'] as $q) {
                $quoteNo = trim($q['quotationNo'] ?? ($q['quotation_no'] ?? ''));
                if (empty($quoteNo)) continue;

                $st = $pdo->prepare("SELECT * FROM quotations WHERE quotation_no = ?");
                $st->execute([$quoteNo]);
                $existing = $st->fetch();

                $quotationType = trim($q['quotationType'] ?? ($q['quotation_type'] ?? 'quotation'));
                $quotationDate = trim($q['quotationDate'] ?? ($q['quotation_date'] ?? ''));
                $validUntil = trim($q['validUntil'] ?? ($q['valid_until'] ?? ''));
                $clientId = intval($q['clientId'] ?? ($q['client_id'] ?? 0));
                $clientName = trim($q['clientName'] ?? ($q['client_name'] ?? ''));
                $clientCompany = trim($q['clientCompany'] ?? ($q['client_company'] ?? ($q['company_name'] ?? '')));
                $clientPhone = trim($q['clientPhone'] ?? ($q['client_phone'] ?? ($q['phone'] ?? '')));
                $clientEmail = trim($q['clientEmail'] ?? ($q['client_email'] ?? ($q['email'] ?? '')));
                $clientAddress = trim($q['clientAddress'] ?? ($q['client_address'] ?? ($q['address'] ?? '')));
                $clientGstin = trim($q['clientGstin'] ?? ($q['client_gstin'] ?? ($q['gstin'] ?? '')));
                $eventId = intval($q['eventId'] ?? ($q['event_id'] ?? 0));
                $eventTitle = trim($q['eventTitle'] ?? ($q['event_title'] ?? ($q['eventName'] ?? ($q['event_name'] ?? ''))));
                $venue = trim($q['venue'] ?? '');
                $eventDate = trim($q['eventDate'] ?? ($q['event_date'] ?? ''));
                $subtotal = floatval($q['subtotal'] ?? 0);
                $discountAmount = floatval($q['discountAmount'] ?? ($q['discount_amount'] ?? 0));
                $taxableAmount = floatval($q['taxableAmount'] ?? ($q['taxable_amount'] ?? $subtotal));
                $taxPercent = floatval($q['taxPercent'] ?? ($q['tax_percent'] ?? 18.0));
                $taxAmount = floatval($q['taxAmount'] ?? ($q['tax_amount'] ?? 0));
                $grandTotal = floatval($q['grandTotal'] ?? ($q['grand_total'] ?? 0));
                $advancePercentRequired = floatval($q['advancePercentRequired'] ?? ($q['advance_percent_required'] ?? 50.0));
                $estimatedVendorCost = floatval($q['estimatedVendorCost'] ?? ($q['estimated_vendor_cost'] ?? 0));
                $termsAndConditions = trim($q['termsAndConditions'] ?? ($q['terms_and_conditions'] ?? ''));
                $bankName = trim($q['bankName'] ?? ($q['bank_name'] ?? ''));
                $accountNo = trim($q['accountNo'] ?? ($q['account_no'] ?? ''));
                $branchIfsc = trim($q['branchIfsc'] ?? ($q['branch_ifsc'] ?? ''));
                $status = trim($q['status'] ?? 'sent');
                $advancePaidAmount = floatval($q['advancePaidAmount'] ?? ($q['advance_paid_amount'] ?? 0));
                $advancePaymentDate = trim($q['advancePaymentDate'] ?? ($q['advance_payment_date'] ?? ''));
                $advancePaymentMode = trim($q['advancePaymentMode'] ?? ($q['advance_payment_mode'] ?? ''));
                $advancePaymentRef = trim($q['advancePaymentRef'] ?? ($q['advance_payment_ref'] ?? ''));
                $convertedInvoiceId = isset($q['convertedInvoiceId']) || isset($q['converted_invoice_id'])
                    ? intval($q['convertedInvoiceId'] ?? $q['converted_invoice_id'])
                    : null;
                $notes = trim($q['notes'] ?? '');

                $itemsJson = resolveItemsJsonFromPayload($q, $existing ? ($existing['items_json'] ?? null) : null);

                if ($existing) {
                    $u = $pdo->prepare("UPDATE quotations SET
                        quotation_type = COALESCE(NULLIF(?, ''), quotation_type),
                        quotation_date = COALESCE(NULLIF(?, ''), quotation_date),
                        valid_until = COALESCE(NULLIF(?, ''), valid_until),
                        client_id = ?,
                        client_name = COALESCE(NULLIF(?, ''), client_name),
                        client_company = COALESCE(NULLIF(?, ''), client_company),
                        client_phone = COALESCE(NULLIF(?, ''), client_phone),
                        client_email = COALESCE(NULLIF(?, ''), client_email),
                        client_address = COALESCE(NULLIF(?, ''), client_address),
                        client_gstin = COALESCE(NULLIF(?, ''), client_gstin),
                        event_id = ?,
                        event_title = COALESCE(NULLIF(?, ''), event_title),
                        venue = COALESCE(NULLIF(?, ''), venue),
                        event_date = COALESCE(NULLIF(?, ''), event_date),
                        items_json = ?,
                        subtotal = ?,
                        discount_amount = ?,
                        taxable_amount = ?,
                        tax_percent = ?,
                        tax_amount = ?,
                        grand_total = ?,
                        advance_percent_required = ?,
                        estimated_vendor_cost = ?,
                        terms_and_conditions = COALESCE(NULLIF(?, ''), terms_and_conditions),
                        bank_name = COALESCE(NULLIF(?, ''), bank_name),
                        account_no = COALESCE(NULLIF(?, ''), account_no),
                        branch_ifsc = COALESCE(NULLIF(?, ''), branch_ifsc),
                        status = ?,
                        advance_paid_amount = ?,
                        advance_payment_date = COALESCE(NULLIF(?, ''), advance_payment_date),
                        advance_payment_mode = COALESCE(NULLIF(?, ''), advance_payment_mode),
                        advance_payment_ref = COALESCE(NULLIF(?, ''), advance_payment_ref),
                        converted_invoice_id = COALESCE(?, converted_invoice_id),
                        notes = ?
                        WHERE id = ?");
                    $u->execute([
                        $quotationType, $quotationDate, $validUntil, $clientId,
                        $clientName, $clientCompany, $clientPhone, $clientEmail, $clientAddress, $clientGstin,
                        $eventId, $eventTitle, $venue, $eventDate,
                        $itemsJson, $subtotal, $discountAmount, $taxableAmount, $taxPercent, $taxAmount, $grandTotal,
                        $advancePercentRequired, $estimatedVendorCost, $termsAndConditions,
                        $bankName, $accountNo, $branchIfsc, $status,
                        $advancePaidAmount, $advancePaymentDate, $advancePaymentMode, $advancePaymentRef,
                        $convertedInvoiceId, $notes, $existing['id']
                    ]);
                } else {
                    $ins = $pdo->prepare("INSERT INTO quotations (
                        quotation_no, quotation_type, quotation_date, valid_until, client_id,
                        client_name, client_company, client_phone, client_email, client_address, client_gstin,
                        event_id, event_title, venue, event_date,
                        items_json, subtotal, discount_amount, taxable_amount, tax_percent, tax_amount, grand_total,
                        advance_percent_required, estimated_vendor_cost, terms_and_conditions,
                        bank_name, account_no, branch_ifsc, status,
                        advance_paid_amount, advance_payment_date, advance_payment_mode, advance_payment_ref,
                        converted_invoice_id, notes
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $ins->execute([
                        $quoteNo, $quotationType, $quotationDate, $validUntil, $clientId,
                        $clientName, $clientCompany, $clientPhone, $clientEmail, $clientAddress, $clientGstin,
                        $eventId, $eventTitle, $venue, $eventDate,
                        $itemsJson, $subtotal, $discountAmount, $taxableAmount, $taxPercent, $taxAmount, $grandTotal,
                        $advancePercentRequired, $estimatedVendorCost, $termsAndConditions,
                        $bankName, $accountNo, $branchIfsc, $status,
                        $advancePaidAmount, $advancePaymentDate, $advancePaymentMode, $advancePaymentRef,
                        $convertedInvoiceId, $notes
                    ]);
                }
            }
        }

        // 4. Sync Invoices (Full 29+ columns)
        if (!empty($payload['invoices']) && is_array($payload['invoices'])) {
            foreach ($payload['invoices'] as $inv) {
                $invNo = trim($inv['invoiceNo'] ?? ($inv['invoice_no'] ?? ''));
                if (empty($invNo)) continue;

                $st = $pdo->prepare("SELECT * FROM invoices WHERE invoice_no = ?");
                $st->execute([$invNo]);
                $existing = $st->fetch();

                $invoiceDate = trim($inv['invoiceDate'] ?? ($inv['invoice_date'] ?? ''));
                $eventDate = trim($inv['eventDate'] ?? ($inv['event_date'] ?? ''));
                $billTo = trim($inv['billTo'] ?? ($inv['bill_to'] ?? ($inv['client_name'] ?? '')));
                $address = trim($inv['address'] ?? '');
                $gstin = trim($inv['gstin'] ?? '');
                $hotel = trim($inv['hotel'] ?? ($inv['venue'] ?? ''));
                $location = trim($inv['location'] ?? '');
                $placeOfSupply = trim($inv['placeOfSupply'] ?? ($inv['place_of_supply'] ?? '19-West Bengal'));
                $reverseCharge = trim($inv['reverseCharge'] ?? ($inv['reverse_charge'] ?? 'NO'));
                $clientId = intval($inv['clientId'] ?? ($inv['client_id'] ?? 0));
                $eventId = intval($inv['eventId'] ?? ($inv['event_id'] ?? 0));
                $invType = trim($inv['invoiceType'] ?? ($inv['invoice_type'] ?? 'tax_invoice'));
                $subtotal = floatval($inv['taxableAmount'] ?? ($inv['taxable_amount'] ?? ($inv['subtotal'] ?? 0)));
                $cgst = floatval($inv['cgst'] ?? 0);
                $sgst = floatval($inv['sgst'] ?? 0);
                $taxAmount = floatval($inv['totalTax'] ?? ($inv['total_tax'] ?? ($inv['tax_amount'] ?? 0)));
                $grandTotal = floatval($inv['totalAmountAfterTax'] ?? ($inv['total_amount_after_tax'] ?? ($inv['grand_total'] ?? 0)));
                $amountInWords = trim($inv['amountInWords'] ?? ($inv['amount_in_words'] ?? ''));
                $bankName = trim($inv['bankName'] ?? ($inv['bank_name'] ?? ''));
                $accountNo = trim($inv['accountNo'] ?? ($inv['account_no'] ?? ''));
                $branchIfsc = trim($inv['branchIfsc'] ?? ($inv['branch_ifsc'] ?? ''));
                $amountPaid = floatval($inv['amountPaid'] ?? ($inv['amount_paid'] ?? 0));
                $status = trim($inv['status'] ?? 'pending');
                $dueDate = trim($inv['due_date'] ?? ($inv['dueDate'] ?? ($eventDate !== '' ? $eventDate : $invoiceDate)));
                $link = trim($inv['razorpayLink'] ?? ($inv['razorpay_payment_link'] ?? ''));
                $estimatedVendorCost = floatval($inv['estimatedVendorCost'] ?? ($inv['estimated_vendor_cost'] ?? 0));
                $notes = trim($inv['notes'] ?? '');

                $itemsJson = resolveItemsJsonFromPayload($inv, $existing ? ($existing['items_json'] ?? null) : null);

                if ($existing) {
                    $u = $pdo->prepare("UPDATE invoices SET
                        invoice_date = COALESCE(NULLIF(?, ''), invoice_date),
                        event_date = COALESCE(NULLIF(?, ''), event_date),
                        bill_to = COALESCE(NULLIF(?, ''), bill_to),
                        address = COALESCE(NULLIF(?, ''), address),
                        gstin = COALESCE(NULLIF(?, ''), gstin),
                        hotel = COALESCE(NULLIF(?, ''), hotel),
                        location = COALESCE(NULLIF(?, ''), location),
                        place_of_supply = COALESCE(NULLIF(?, ''), place_of_supply),
                        reverse_charge = COALESCE(NULLIF(?, ''), reverse_charge),
                        client_id = ?,
                        event_id = ?,
                        invoice_type = ?,
                        subtotal = ?,
                        taxable_amount = ?,
                        cgst = ?,
                        sgst = ?,
                        tax_amount = ?,
                        total_tax = ?,
                        grand_total = ?,
                        total_amount_after_tax = ?,
                        amount_in_words = COALESCE(NULLIF(?, ''), amount_in_words),
                        bank_name = COALESCE(NULLIF(?, ''), bank_name),
                        account_no = COALESCE(NULLIF(?, ''), account_no),
                        branch_ifsc = COALESCE(NULLIF(?, ''), branch_ifsc),
                        amount_paid = ?,
                        status = ?,
                        due_date = COALESCE(NULLIF(?, ''), due_date),
                        razorpay_payment_link = COALESCE(NULLIF(?, ''), razorpay_payment_link),
                        estimated_vendor_cost = ?,
                        items_json = ?,
                        notes = ?
                        WHERE id = ?");
                    $u->execute([
                        $invoiceDate, $eventDate, $billTo, $address, $gstin, $hotel, $location,
                        $placeOfSupply, $reverseCharge, $clientId, $eventId, $invType,
                        $subtotal, $subtotal, $cgst, $sgst, $taxAmount, $taxAmount, $grandTotal, $grandTotal,
                        $amountInWords, $bankName, $accountNo, $branchIfsc,
                        $amountPaid, $status, $dueDate, $link, $estimatedVendorCost, $itemsJson, $notes,
                        $existing['id']
                    ]);
                } else {
                    $ins = $pdo->prepare("INSERT INTO invoices (
                        invoice_no, invoice_date, event_date, bill_to, address, gstin, hotel, location,
                        place_of_supply, reverse_charge, client_id, event_id, invoice_type,
                        subtotal, taxable_amount, cgst, sgst, tax_amount, total_tax, grand_total, total_amount_after_tax,
                        amount_in_words, bank_name, account_no, branch_ifsc,
                        amount_paid, status, due_date, razorpay_payment_link, estimated_vendor_cost, items_json, notes
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $ins->execute([
                        $invNo, $invoiceDate, $eventDate, $billTo, $address, $gstin, $hotel, $location,
                        $placeOfSupply, $reverseCharge, $clientId, $eventId, $invType,
                        $subtotal, $subtotal, $cgst, $sgst, $taxAmount, $taxAmount, $grandTotal, $grandTotal,
                        $amountInWords, $bankName, $accountNo, $branchIfsc,
                        $amountPaid, $status, $dueDate, $link, $estimatedVendorCost, $itemsJson, $notes
                    ]);
                }
            }
        }

        // 5. Sync Expenses
        if (!empty($payload['expenses']) && is_array($payload['expenses'])) {
            foreach ($payload['expenses'] as $exp) {
                $vendor = trim($exp['vendorName'] ?? ($exp['vendor_name'] ?? ''));
                $amount = floatval($exp['amount'] ?? 0);
                if (empty($vendor) || $amount <= 0) continue;

                $eventId = intval($exp['eventId'] ?? ($exp['event_id'] ?? 0));
                $eventName = trim($exp['eventName'] ?? ($exp['event_name'] ?? ''));
                $quotationNo = trim($exp['quotationNo'] ?? ($exp['quotation_no'] ?? ''));
                $invoiceNo = trim($exp['invoiceNo'] ?? ($exp['invoice_no'] ?? ''));
                $category = trim($exp['category'] ?? 'Decor & Florals');
                $expDate = trim($exp['expenseDate'] ?? ($exp['expense_date'] ?? date('Y-m-d')));
                $pStatus = trim($exp['paymentStatus'] ?? ($exp['payment_status'] ?? 'paid'));
                $pMode = trim($exp['paymentMode'] ?? ($exp['payment_mode'] ?? 'Bank Transfer'));
                $billNo = trim($exp['billNo'] ?? ($exp['bill_no'] ?? ''));
                $notes = trim($exp['notes'] ?? '');

                $existing = null;
                if (!empty($exp['id']) && intval($exp['id']) > 0) {
                    $st = $pdo->prepare("SELECT id FROM expenses WHERE id = ?");
                    $st->execute([intval($exp['id'])]);
                    $existing = $st->fetch();
                }

                if ($existing) {
                    $u = $pdo->prepare("UPDATE expenses SET event_id = ?, event_name = COALESCE(NULLIF(?, ''), event_name), quotation_no = ?, invoice_no = ?, vendor_name = ?, category = ?, amount = ?, expense_date = ?, payment_status = ?, payment_mode = ?, bill_no = ?, notes = ? WHERE id = ?");
                    $u->execute([$eventId, $eventName, $quotationNo, $invoiceNo, $vendor, $category, $amount, $expDate, $pStatus, $pMode, $billNo, $notes, $existing['id']]);
                } else {
                    $ins = $pdo->prepare("INSERT INTO expenses (event_id, event_name, quotation_no, invoice_no, vendor_name, category, amount, expense_date, payment_status, payment_mode, bill_no, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $ins->execute([$eventId, $eventName, $quotationNo, $invoiceNo, $vendor, $category, $amount, $expDate, $pStatus, $pMode, $billNo, $notes]);
                }
            }
        }

        // 6. Sync Settings (never let client overwrite auth tokens or API/Razorpay secret keys via bulk sync)
        if (!empty($payload['settings']) && is_array($payload['settings'])) {
            $blockedSyncKeys = ['api_secret_key', 'apisecretkey', 'api_key', 'admin_token', 'authtoken', 'razorpay_key_secret', 'password', 'secret'];
            foreach ($payload['settings'] as $k => $v) {
                if (in_array(strtolower((string)$k), $blockedSyncKeys, true)) {
                    continue;
                }
                $val = is_array($v) ? json_encode($v) : strval($v);
                upsertBillingSetting($pdo, (string)$k, $val);
            }
        }

        // 7. Sync Projects (Portfolio Showcase)
        $deletedProjectSet = !empty($payload['deleted_project_ids']) && is_array($payload['deleted_project_ids'])
            ? array_flip(array_map('intval', $payload['deleted_project_ids']))
            : [];
        if (!empty($payload['projects']) && is_array($payload['projects'])) {
            foreach ($payload['projects'] as $p) {
                if (!empty($p['id']) && isset($deletedProjectSet[intval($p['id'])])) continue;
                $title = trim($p['title'] ?? '');
                if (empty($title)) continue;

                $category = trim($p['category'] ?? 'wedding');
                $type = trim($p['type'] ?? 'image');
                $clientName = trim($p['clientName'] ?? ($p['client_name'] ?? ''));
                $clientLogo = trim($p['clientLogo'] ?? ($p['client_logo'] ?? ''));
                $venue = trim($p['venue'] ?? '');
                $scope = trim($p['scope'] ?? '');

                $services = $p['servicesDelivered'] ?? ($p['services_delivered'] ?? []);
                $servicesJson = is_array($services) ? json_encode(array_values($services), JSON_UNESCAPED_SLASHES) : strval($services);

                $coverImage = trim($p['coverImage'] ?? ($p['cover_image'] ?? ''));

                $gallery = $p['galleryImages'] ?? ($p['gallery_images'] ?? []);
                $galleryJson = is_array($gallery) ? json_encode(array_values($gallery), JSON_UNESCAPED_SLASHES) : strval($gallery);

                $youtubeId = trim($p['youtubeId'] ?? ($p['youtube_id'] ?? ($p['videoUrl'] ?? ($p['video_url'] ?? ''))));
                if (preg_match('/(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|watch\?v=|watch\?.+&v=))([\w-]{11})/', $youtubeId, $matches)) {
                    $youtubeId = $matches[1];
                }

                $featured = (!empty($p['featured']) && $p['featured'] != '0') ? 1 : 0;
                $displayOrder = intval($p['displayOrder'] ?? ($p['display_order'] ?? 0));
                $isPublished = isset($p['is_published']) ? (!empty($p['is_published']) && $p['is_published'] != '0' ? 1 : 0) : (isset($p['isPublished']) ? (!empty($p['isPublished']) ? 1 : 0) : 1);

                $existing = null;
                if (!empty($p['id']) && intval($p['id']) > 0) {
                    $st = $pdo->prepare("SELECT id FROM projects WHERE id = ?");
                    $st->execute([intval($p['id'])]);
                    $existing = $st->fetch();
                }
                if (!$existing) {
                    $st = $pdo->prepare("SELECT id FROM projects WHERE title = ?");
                    $st->execute([$title]);
                    $existing = $st->fetch();
                }

                if ($existing) {
                    $u = $pdo->prepare("UPDATE projects SET 
                        title = ?, 
                        category = ?, 
                        type = ?, 
                        client_name = ?, 
                        client_logo = ?, 
                        venue = ?, 
                        scope = ?, 
                        services_delivered = ?, 
                        cover_image = ?, 
                        gallery_images = ?, 
                        youtube_id = ?, 
                        featured = ?, 
                        display_order = ?,
                        is_published = ? 
                        WHERE id = ?");
                    $u->execute([$title, $category, $type, $clientName, $clientLogo, $venue, $scope, $servicesJson, $coverImage, $galleryJson, $youtubeId, $featured, $displayOrder, $isPublished, $existing['id']]);
                } else {
                    $ins = $pdo->prepare("INSERT INTO projects (title, category, type, client_name, client_logo, venue, scope, services_delivered, cover_image, gallery_images, youtube_id, featured, display_order, is_published) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $ins->execute([$title, $category, $type, $clientName, $clientLogo, $venue, $scope, $servicesJson, $coverImage, $galleryJson, $youtubeId, $featured, $displayOrder, $isPublished]);
                }
            }
        }

        // 7. Sync Reviews (skip any IDs explicitly deleted in this payload)
        $deletedReviewSet = !empty($payload['deleted_review_ids']) && is_array($payload['deleted_review_ids'])
            ? array_flip(array_map('intval', $payload['deleted_review_ids']))
            : [];
        if (!empty($payload['reviews']) && is_array($payload['reviews'])) {
            foreach ($payload['reviews'] as $r) {
                if (!empty($r['id']) && isset($deletedReviewSet[intval($r['id'])])) continue;
                $clientName = trim($r['clientName'] ?? ($r['client_name'] ?? ''));
                if (empty($clientName)) continue;
                $companyOrRole = trim($r['companyOrRole'] ?? ($r['company_or_role'] ?? ''));
                $eventTitle = trim($r['eventTitle'] ?? ($r['event_title'] ?? ''));
                $stars = max(1, min(5, intval($r['stars'] ?? 5)));
                $reviewText = trim($r['reviewText'] ?? ($r['review_text'] ?? ''));
                $avatarUrl = trim($r['avatarUrl'] ?? ($r['avatar_url'] ?? ''));
                $verified = isset($r['verified']) ? (!empty($r['verified']) && $r['verified'] != '0' ? 1 : 0) : 1;
                $displayOrder = intval($r['displayOrder'] ?? ($r['display_order'] ?? 0));

                $existingRev = null;
                if (!empty($r['id']) && intval($r['id']) > 0) {
                    $st = $pdo->prepare("SELECT id FROM reviews WHERE id = ?");
                    $st->execute([intval($r['id'])]);
                    $existingRev = $st->fetch();
                }
                if (!$existingRev) {
                    $st = $pdo->prepare("SELECT id FROM reviews WHERE LOWER(client_name) = LOWER(?)");
                    $st->execute([$clientName]);
                    $existingRev = $st->fetch();
                }

                if ($existingRev) {
                    $u = $pdo->prepare("UPDATE reviews SET client_name = ?, company_or_role = ?, event_title = ?, stars = ?, review_text = ?, avatar_url = ?, verified = ?, display_order = ? WHERE id = ?");
                    $u->execute([$clientName, $companyOrRole, $eventTitle, $stars, $reviewText, $avatarUrl, $verified, $displayOrder, $existingRev['id']]);
                } else {
                    $ins = $pdo->prepare("INSERT INTO reviews (client_name, company_or_role, event_title, stars, review_text, avatar_url, verified, display_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $ins->execute([$clientName, $companyOrRole, $eventTitle, $stars, $reviewText, $avatarUrl, $verified, $displayOrder]);
                }
            }
        }

        // 8. Sync Brands (handle offline deletions first so deleted brands never resurrect)
        if (!empty($payload['deleted_brand_ids']) && is_array($payload['deleted_brand_ids'])) {
            $delBr = $pdo->prepare("DELETE FROM brands WHERE id = ?");
            foreach ($payload['deleted_brand_ids'] as $delId) {
                $did = intval($delId);
                if ($did > 0) {
                    $delBr->execute([$did]);
                }
            }
        }
        if (!empty($payload['brands']) && is_array($payload['brands'])) {
            $legacyFakeBrands = [
                'tata consultancy services',
                'taj hotels & palaces',
                'the oberoi group',
                'singhania royal heritage',
                'dr. reddy laboratories',
                'itc hotels luxury collection',
            ];
            foreach ($payload['brands'] as $b) {
                $brandName = trim($b['brandName'] ?? ($b['brand_name'] ?? ''));
                if (empty($brandName)) continue;
                $category = trim($b['category'] ?? 'Corporate Client');
                $logoUrl = trim($b['logoUrl'] ?? ($b['logo_url'] ?? ''));
                $displayOrder = intval($b['displayOrder'] ?? ($b['display_order'] ?? 0));

                // Never let an un-restarted client's stale demo seed overwrite real company rows
                if (stripos($logoUrl, 'images.unsplash.com') !== false && in_array(strtolower($brandName), $legacyFakeBrands, true)) {
                    continue;
                }

                $existingBr = null;
                if (!empty($b['id']) && intval($b['id']) > 0) {
                    $st = $pdo->prepare("SELECT id FROM brands WHERE id = ?");
                    $st->execute([intval($b['id'])]);
                    $existingBr = $st->fetch();
                }
                if (!$existingBr) {
                    $st = $pdo->prepare("SELECT id FROM brands WHERE LOWER(brand_name) = LOWER(?)");
                    $st->execute([$brandName]);
                    $existingBr = $st->fetch();
                }

                if ($existingBr) {
                    $u = $pdo->prepare("UPDATE brands SET brand_name = ?, logo_url = ?, category = ?, display_order = ? WHERE id = ?");
                    $u->execute([$brandName, $logoUrl, $category, $displayOrder, $existingBr['id']]);
                } else {
                    $ins = $pdo->prepare("INSERT INTO brands (brand_name, logo_url, category, display_order) VALUES (?, ?, ?, ?)");
                    $ins->execute([$brandName, $logoUrl, $category, $displayOrder]);
                }
            }
        }

        $pdo->commit();

        // Return latest consolidated server dataset
        $result = fetchAllServerData($pdo);
        jsonResponse([
            'success' => true,
            'message' => 'Bi-directional synchronization completed successfully',
            'data' => $result
        ]);

    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Sync transaction failed: " . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'Sync transaction failed'
        ], 500);
    }
}
