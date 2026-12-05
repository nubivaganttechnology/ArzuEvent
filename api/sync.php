<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$pdo = getDbConnection();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Strict Authentication: Billing sync contains sensitive financial data and requires verified auth
requireApiAuth($pdo);

function fetchAllServerData($pdo) {
    // 1. Invoices
    $stmtInv = $pdo->query("SELECT i.*, c.name as client_name, c.company_name, c.phone, c.email, c.gstin FROM invoices i LEFT JOIN clients c ON i.client_id = c.id ORDER BY i.id ASC");
    $invoices = $stmtInv->fetchAll();
    foreach ($invoices as &$inv) {
        $inv['items'] = !empty($inv['items_json']) ? json_decode($inv['items_json'], true) : [];
    }

    // 2. Quotations
    $stmtQ = $pdo->query("SELECT q.*, c.name as client_name, c.company_name, c.phone, c.email, c.gstin FROM quotations q LEFT JOIN clients c ON q.client_id = c.id ORDER BY q.id ASC");
    $quotations = $stmtQ->fetchAll();
    foreach ($quotations as &$q) {
        $q['items'] = !empty($q['items_json']) ? json_decode($q['items_json'], true) : [];
    }

    // 3. Clients
    $stmtC = $pdo->query("SELECT * FROM clients ORDER BY id ASC");
    $clients = $stmtC->fetchAll();

    // 4. Events
    $stmtE = $pdo->query("SELECT e.*, c.name as client_name, c.company_name FROM billing_events e LEFT JOIN clients c ON e.client_id = c.id ORDER BY e.id ASC");
    $events = $stmtE->fetchAll();

    // 5. Expenses
    $stmtExp = $pdo->query("SELECT ex.*, e.event_name FROM expenses ex LEFT JOIN billing_events e ON ex.event_id = e.id ORDER BY ex.id ASC");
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
        // 1. Sync Clients
        if (!empty($payload['clients']) && is_array($payload['clients'])) {
            foreach ($payload['clients'] as $c) {
                $name = trim($c['name'] ?? '');
                if (empty($name)) continue;
                $phone = trim($c['phone'] ?? '');
                $company_name = trim($c['companyName'] ?? ($c['company_name'] ?? ''));
                $email = trim($c['email'] ?? '');
                $gstin = trim($c['gstin'] ?? '');
                $address = trim($c['address'] ?? '');
                $city = trim($c['city'] ?? '');
                $state = trim($c['state'] ?? '');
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
                        company_name = COALESCE(NULLIF(?, ''), company_name), 
                        phone = COALESCE(NULLIF(?, ''), phone), 
                        email = COALESCE(NULLIF(?, ''), email), 
                        gstin = COALESCE(NULLIF(?, ''), gstin), 
                        address = COALESCE(NULLIF(?, ''), address), 
                        city = COALESCE(NULLIF(?, ''), city), 
                        state = COALESCE(NULLIF(?, ''), state), 
                        notes = COALESCE(NULLIF(?, ''), notes) 
                        WHERE id = ?");
                    $u->execute([$name, $company_name, $phone, $email, $gstin, $address, $city, $state, $notes, $existing['id']]);
                } else {
                    $ins = $pdo->prepare("INSERT INTO clients (name, company_name, phone, email, gstin, address, city, state, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $ins->execute([$name, $company_name, $phone, $email, $gstin, $address, $city, $state, $notes]);
                }
            }
        }

        // 2. Sync Events
        if (!empty($payload['events']) && is_array($payload['events'])) {
            foreach ($payload['events'] as $e) {
                $eventName = trim($e['eventName'] ?? ($e['event_name'] ?? ''));
                if (empty($eventName)) continue;
                $clientId = intval($e['clientId'] ?? ($e['client_id'] ?? 1));
                $eventType = trim($e['eventType'] ?? ($e['event_type'] ?? 'wedding'));
                $eventDate = trim($e['eventDate'] ?? ($e['event_date'] ?? ''));
                $venue = trim($e['venue'] ?? '');
                $budget = floatval($e['targetBudget'] ?? ($e['target_budget'] ?? 0));
                $status = trim($e['status'] ?? 'confirmed');
                $notes = trim($e['notes'] ?? '');

                $st = $pdo->prepare("SELECT id FROM billing_events WHERE event_name = ?");
                $st->execute([$eventName]);
                $existing = $st->fetch();

                if ($existing) {
                    $u = $pdo->prepare("UPDATE billing_events SET client_id = ?, event_type = ?, event_date = ?, venue = ?, target_budget = ?, status = ?, notes = ? WHERE id = ?");
                    $u->execute([$clientId, $eventType, $eventDate, $venue, $budget, $status, $notes, $existing['id']]);
                } else {
                    $ins = $pdo->prepare("INSERT INTO billing_events (client_id, event_name, event_type, event_date, venue, target_budget, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $ins->execute([$clientId, $eventName, $eventType, $eventDate, $venue, $budget, $status, $notes]);
                }
            }
        }

        // 3. Sync Quotations
        if (!empty($payload['quotations']) && is_array($payload['quotations'])) {
            foreach ($payload['quotations'] as $q) {
                $quoteNo = trim($q['quotationNo'] ?? ($q['quotation_no'] ?? ''));
                if (empty($quoteNo)) continue;

                $clientId = intval($q['clientId'] ?? ($q['client_id'] ?? 1));
                $eventId = intval($q['eventId'] ?? ($q['event_id'] ?? 0));
                $subtotal = floatval($q['subtotal'] ?? 0);
                $taxPercent = floatval($q['taxPercent'] ?? ($q['tax_percent'] ?? 18.0));
                $taxAmount = floatval($q['taxAmount'] ?? ($q['tax_amount'] ?? 0));
                $grandTotal = floatval($q['grandTotal'] ?? ($q['grand_total'] ?? 0));
                $status = trim($q['status'] ?? 'sent');
                $validUntil = trim($q['validUntil'] ?? ($q['valid_until'] ?? ''));
                $notes = trim($q['notes'] ?? ($q['termsAndConditions'] ?? ''));

                $items = $q['items'] ?? [];
                $itemsJson = is_array($items) ? json_encode($items, JSON_UNESCAPED_SLASHES) : strval($q['items_json'] ?? '[]');

                $st = $pdo->prepare("SELECT id FROM quotations WHERE quotation_no = ?");
                $st->execute([$quoteNo]);
                $existing = $st->fetch();

                if ($existing) {
                    $u = $pdo->prepare("UPDATE quotations SET client_id = ?, event_id = ?, subtotal = ?, tax_percent = ?, tax_amount = ?, grand_total = ?, status = ?, valid_until = ?, items_json = ?, notes = ? WHERE id = ?");
                    $u->execute([$clientId, $eventId, $subtotal, $taxPercent, $taxAmount, $grandTotal, $status, $validUntil, $itemsJson, $notes, $existing['id']]);
                } else {
                    $ins = $pdo->prepare("INSERT INTO quotations (quotation_no, client_id, event_id, subtotal, tax_percent, tax_amount, grand_total, status, valid_until, items_json, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $ins->execute([$quoteNo, $clientId, $eventId, $subtotal, $taxPercent, $taxAmount, $grandTotal, $status, $validUntil, $itemsJson, $notes]);
                }
            }
        }

        // 4. Sync Invoices
        if (!empty($payload['invoices']) && is_array($payload['invoices'])) {
            foreach ($payload['invoices'] as $inv) {
                $invNo = trim($inv['invoiceNo'] ?? ($inv['invoice_no'] ?? ''));
                if (empty($invNo)) continue;

                $clientId = intval($inv['clientId'] ?? ($inv['client_id'] ?? 1));
                $eventId = intval($inv['eventId'] ?? ($inv['event_id'] ?? 0));
                $invType = trim($inv['invoiceType'] ?? ($inv['invoice_type'] ?? 'tax_invoice'));
                $subtotal = floatval($inv['taxableAmount'] ?? ($inv['subtotal'] ?? 0));
                $taxAmount = floatval($inv['totalTax'] ?? ($inv['tax_amount'] ?? 0));
                $grandTotal = floatval($inv['totalAmountAfterTax'] ?? ($inv['grand_total'] ?? 0));
                $amountPaid = floatval($inv['amountPaid'] ?? ($inv['amount_paid'] ?? 0));
                $status = trim($inv['status'] ?? 'pending');
                $dueDate = trim($inv['eventDate'] ?? ($inv['invoiceDate'] ?? ($inv['due_date'] ?? '')));
                $link = trim($inv['razorpayLink'] ?? ($inv['razorpay_payment_link'] ?? ''));
                $notes = trim($inv['notes'] ?? '');

                $items = $inv['items'] ?? [];
                $itemsJson = is_array($items) ? json_encode($items, JSON_UNESCAPED_SLASHES) : strval($inv['items_json'] ?? '[]');

                $st = $pdo->prepare("SELECT id FROM invoices WHERE invoice_no = ?");
                $st->execute([$invNo]);
                $existing = $st->fetch();

                if ($existing) {
                    $u = $pdo->prepare("UPDATE invoices SET client_id = ?, event_id = ?, invoice_type = ?, subtotal = ?, tax_amount = ?, grand_total = ?, amount_paid = ?, status = ?, due_date = ?, razorpay_payment_link = ?, items_json = ?, notes = ? WHERE id = ?");
                    $u->execute([$clientId, $eventId, $invType, $subtotal, $taxAmount, $grandTotal, $amountPaid, $status, $dueDate, $link, $itemsJson, $notes, $existing['id']]);
                } else {
                    $ins = $pdo->prepare("INSERT INTO invoices (invoice_no, client_id, event_id, invoice_type, subtotal, tax_amount, grand_total, amount_paid, status, due_date, razorpay_payment_link, items_json, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $ins->execute([$invNo, $clientId, $eventId, $invType, $subtotal, $taxAmount, $grandTotal, $amountPaid, $status, $dueDate, $link, $itemsJson, $notes]);
                }
            }
        }

        // 5. Sync Expenses
        if (!empty($payload['expenses']) && is_array($payload['expenses'])) {
            foreach ($payload['expenses'] as $exp) {
                $vendor = trim($exp['vendorName'] ?? ($exp['vendor_name'] ?? ''));
                $amount = floatval($exp['amount'] ?? 0);
                if (empty($vendor) || $amount <= 0) continue;

                $eventId = intval($exp['eventId'] ?? ($exp['event_id'] ?? 1));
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
                    $u = $pdo->prepare("UPDATE expenses SET event_id = ?, vendor_name = ?, category = ?, amount = ?, expense_date = ?, payment_status = ?, payment_mode = ?, bill_no = ?, notes = ? WHERE id = ?");
                    $u->execute([$eventId, $vendor, $category, $amount, $expDate, $pStatus, $pMode, $billNo, $notes, $existing['id']]);
                } else {
                    $ins = $pdo->prepare("INSERT INTO expenses (event_id, vendor_name, category, amount, expense_date, payment_status, payment_mode, bill_no, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $ins->execute([$eventId, $vendor, $category, $amount, $expDate, $pStatus, $pMode, $billNo, $notes]);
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
        if (!empty($payload['projects']) && is_array($payload['projects'])) {
            foreach ($payload['projects'] as $p) {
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

        // Delete removed projects
        if (!empty($payload['deleted_project_ids']) && is_array($payload['deleted_project_ids'])) {
            foreach ($payload['deleted_project_ids'] as $delId) {
                $st = $pdo->prepare("DELETE FROM projects WHERE id = ?");
                $st->execute([intval($delId)]);
            }
        }

        // 7. Sync Reviews
        if (!empty($payload['reviews']) && is_array($payload['reviews'])) {
            foreach ($payload['reviews'] as $r) {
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
