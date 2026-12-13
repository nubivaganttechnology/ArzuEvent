<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$pdo = getDbConnection();
requireApiAuth($pdo);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
        $stmt->execute([intval($_GET['id'])]);
        $client = $stmt->fetch();
        if (!$client) {
            jsonResponse(['success' => false, 'message' => 'Client not found'], 404);
        }
        jsonResponse(['success' => true, 'data' => $client]);
    }

    $stmt = $pdo->query("SELECT * FROM clients ORDER BY id DESC");
    $clients = $stmt->fetchAll();
    jsonResponse(['success' => true, 'count' => count($clients), 'data' => $clients]);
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
            jsonResponse(['success' => false, 'message' => 'Valid client ID required'], 400);
        }
        $stmt = $pdo->prepare("DELETE FROM clients WHERE id = ?");
        $stmt->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Client deleted successfully']);
    }

    $name = trim($input['name'] ?? '');
    $client_type = trim($input['client_type'] ?? ($input['clientType'] ?? 'corporate'));
    $company_name = trim($input['company_name'] ?? ($input['companyName'] ?? ''));
    $designation = trim($input['designation'] ?? '');
    $company_logo = trim($input['company_logo'] ?? ($input['companyLogo'] ?? ''));
    $phone = trim($input['phone'] ?? '');
    $email = trim($input['email'] ?? '');
    $gstin = trim($input['gstin'] ?? '');
    $address = trim($input['address'] ?? '');
    $city = trim($input['city'] ?? '');
    $state = trim($input['state'] ?? '');
    $pincode = trim($input['pincode'] ?? '');
    $notes = trim($input['notes'] ?? '');

    if (empty($name)) {
        jsonResponse(['success' => false, 'message' => 'Client name is required'], 400);
    }

    $id = intval($input['id'] ?? 0);

    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE clients SET name = ?, client_type = ?, company_name = ?, designation = ?, company_logo = ?, phone = ?, email = ?, gstin = ?, address = ?, city = ?, state = ?, pincode = ?, notes = ? WHERE id = ?");
        $stmt->execute([$name, $client_type, $company_name, $designation, $company_logo, $phone, $email, $gstin, $address, $city, $state, $pincode, $notes, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO clients (name, client_type, company_name, designation, company_logo, phone, email, gstin, address, city, state, pincode, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $client_type, $company_name, $designation, $company_logo, $phone, $email, $gstin, $address, $city, $state, $pincode, $notes]);
        $id = intval($pdo->lastInsertId());
    }

    $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
    $stmt->execute([$id]);
    $saved = $stmt->fetch();

    jsonResponse(['success' => true, 'message' => 'Client saved successfully', 'data' => $saved]);
}
