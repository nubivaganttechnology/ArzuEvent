<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$pdo = getDbConnection();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $stmt = $pdo->query("SELECT * FROM brands ORDER BY display_order ASC, id ASC");
    $brands = $stmt->fetchAll();
    jsonResponse(['success' => true, 'count' => count($brands), 'data' => $brands]);
}

if ($method === 'DELETE') {
    requireApiAuth($pdo);
    $input = getJsonInput();
    $id = intval($_GET['id'] ?? ($input['id'] ?? 0));
    if ($id <= 0) {
        jsonResponse(['success' => false, 'message' => 'Valid brand id is required'], 400);
    }
    $stmt = $pdo->prepare("DELETE FROM brands WHERE id = ?");
    $stmt->execute([$id]);
    jsonResponse(['success' => true, 'message' => 'Brand removed successfully', 'id' => $id]);
}

if ($method === 'POST' || $method === 'PUT') {
    requireApiAuth($pdo);

    $input = getJsonInput();
    if (empty($input)) $input = $_POST;

    $action = $input['action'] ?? ($method === 'PUT' ? 'update' : 'create');

    // 1. Delete Brand
    if ($action === 'delete') {
        $id = intval($input['id'] ?? 0);
        if ($id <= 0) {
            jsonResponse(['success' => false, 'message' => 'Valid brand id is required'], 400);
        }
        $stmt = $pdo->prepare("DELETE FROM brands WHERE id = ?");
        $stmt->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Brand removed successfully', 'id' => $id]);
    }

    $brand_name = trim($input['brand_name'] ?? ($input['brandName'] ?? ''));
    $logo_url = sanitizeSafeUrl(strval($input['logo_url'] ?? ($input['logoUrl'] ?? '')));
    $category = trim($input['category'] ?? 'Corporate Client');
    $display_order = intval($input['display_order'] ?? ($input['displayOrder'] ?? 0));
    $old_brand_name = trim($input['old_brand_name'] ?? ($input['oldBrandName'] ?? ''));

    if (empty($brand_name)) {
        jsonResponse(['success' => false, 'message' => 'Brand name is required'], 400);
    }

    // Look up existing row by id first (safe when renaming!), then by old_brand_name, then by brand_name
    $existing = null;
    if (!empty($input['id']) && intval($input['id']) > 0) {
        $st = $pdo->prepare("SELECT * FROM brands WHERE id = ?");
        $st->execute([intval($input['id'])]);
        $existing = $st->fetch();
    }
    if (!$existing && !empty($old_brand_name)) {
        $st = $pdo->prepare("SELECT * FROM brands WHERE LOWER(brand_name) = LOWER(?)");
        $st->execute([$old_brand_name]);
        $existing = $st->fetch();
    }
    if (!$existing && ($action === 'create' || empty($input['id']))) {
        $st = $pdo->prepare("SELECT * FROM brands WHERE LOWER(brand_name) = LOWER(?)");
        $st->execute([$brand_name]);
        $existing = $st->fetch();
    }

    if (($action === 'update' || $action === 'edit') && $existing) {
        $id = intval($existing['id']);
        $stmt = $pdo->prepare("UPDATE brands SET brand_name = ?, logo_url = ?, category = ?, display_order = ? WHERE id = ?");
        $stmt->execute([$brand_name, $logo_url, $category, $display_order, $id]);

        $stRow = $pdo->prepare("SELECT * FROM brands WHERE id = ?");
        $stRow->execute([$id]);
        $row = $stRow->fetch();

        jsonResponse(['success' => true, 'message' => 'Brand updated successfully', 'id' => $id, 'data' => $row]);
    } elseif ($existing && $action === 'create') {
        $id = intval($existing['id']);
        $stmt = $pdo->prepare("UPDATE brands SET brand_name = ?, logo_url = ?, category = ?, display_order = ? WHERE id = ?");
        $stmt->execute([$brand_name, $logo_url, $category, $display_order, $id]);

        $stRow = $pdo->prepare("SELECT * FROM brands WHERE id = ?");
        $stRow->execute([$id]);
        $row = $stRow->fetch();

        jsonResponse(['success' => true, 'message' => 'Brand updated successfully', 'id' => $id, 'data' => $row]);
    } else {
        if ($display_order === 0) {
            $maxOrder = intval($pdo->query("SELECT COALESCE(MAX(display_order), 0) FROM brands")->fetchColumn());
            $display_order = $maxOrder + 1;
        }
        $stmt = $pdo->prepare("INSERT INTO brands (brand_name, logo_url, category, display_order) VALUES (?, ?, ?, ?)");
        $stmt->execute([$brand_name, $logo_url, $category, $display_order]);
        $newId = intval($pdo->lastInsertId());

        $stRow = $pdo->prepare("SELECT * FROM brands WHERE id = ?");
        $stRow->execute([$newId]);
        $row = $stRow->fetch();

        jsonResponse(['success' => true, 'message' => 'Brand added successfully', 'id' => $newId, 'data' => $row], 201);
    }
}
