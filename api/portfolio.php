<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$pdo = getDbConnection();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// 1. GET - Fetch Portfolio Projects
if ($method === 'GET') {
    $auth = validateAdminAuth($pdo);
    $isAdmin = !empty($auth['valid']);
    $id = isset($_GET['id']) ? intval($_GET['id']) : null;

    if ($id) {
        $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        $project = $stmt->fetch();
        if (!$project || (!$isAdmin && isset($project['is_published']) && intval($project['is_published']) === 0)) {
            jsonResponse(['success' => false, 'message' => 'Project not found'], 404);
        }
        $project['services_delivered'] = json_decode($project['services_delivered'] ?: '[]', true);
        $project['gallery_images'] = json_decode($project['gallery_images'] ?: '[]', true);
        jsonResponse(['success' => true, 'data' => $project]);
    }

    $where = [];
    $params = [];

    // Unpublished/draft items are strictly restricted to authenticated admins
    if ($isAdmin && isset($_GET['is_published'])) {
        $where[] = "is_published = ?";
        $params[] = intval($_GET['is_published']);
    } elseif (!($isAdmin && !empty($_GET['all_status']) && $_GET['all_status'] === '1')) {
        $where[] = "(is_published = 1 OR is_published IS NULL)";
    }

    if (!empty($_GET['category']) && $_GET['category'] !== 'all') {
        $where[] = "category = ?";
        $params[] = $_GET['category'];
    }

    if (!empty($_GET['type']) && $_GET['type'] !== 'all') {
        $where[] = "type = ?";
        $params[] = $_GET['type'];
    }

    if (isset($_GET['featured'])) {
        $where[] = "featured = ?";
        $params[] = intval($_GET['featured']);
    }

    $sql = "SELECT * FROM projects";
    if (!empty($where)) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }
    $sql .= " ORDER BY display_order ASC, id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $projects = $stmt->fetchAll();

    foreach ($projects as &$p) {
        $p['services_delivered'] = json_decode($p['services_delivered'] ?: '[]', true);
        $p['gallery_images'] = json_decode($p['gallery_images'] ?: '[]', true);
    }

    jsonResponse(['success' => true, 'count' => count($projects), 'data' => $projects]);
}

// 2. POST - Create or Update Project
if ($method === 'POST') {
    requireApiAuth($pdo);
    $input = getJsonInput();
    if (empty($input)) {
        $input = $_POST;
    }

    $action = $input['action'] ?? 'create';

    if ($action === 'delete') {
        $id = intval($input['id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Project deleted successfully']);
    }

    if ($action === 'toggle_publish') {
        $id = intval($input['id'] ?? 0);
        $val = (!empty($input['is_published']) && $input['is_published'] != '0') ? 1 : 0;
        $stmt = $pdo->prepare("UPDATE projects SET is_published = ? WHERE id = ?");
        $stmt->execute([$val, $id]);
        jsonResponse(['success' => true, 'message' => 'Publish status updated successfully', 'is_published' => $val]);
    }

    $title = trim($input['title'] ?? '');
    $category = trim($input['category'] ?? 'corporate');
    $type = trim($input['type'] ?? 'image');
    $client_name = trim($input['client_name'] ?? '');
    $client_logo = sanitizeSafeUrl(strval($input['client_logo'] ?? ''));
    $venue = trim($input['venue'] ?? '');
    $scope = trim($input['scope'] ?? '');
    $services_delivered = is_array($input['services_delivered'] ?? null) 
        ? json_encode($input['services_delivered']) 
        : json_encode(array_filter(array_map('trim', explode(',', $input['services_delivered'] ?? ''))));
    $cover_image = sanitizeSafeUrl(strval($input['cover_image'] ?? ''));
    $gallery_images = is_array($input['gallery_images'] ?? null)
        ? json_encode($input['gallery_images'])
        : (is_string($input['gallery_images'] ?? null) && strpos($input['gallery_images'], '[') === 0 
            ? $input['gallery_images'] 
            : json_encode(array_filter(array_map('trim', explode("\n", $input['gallery_images'] ?? '')))));
    $youtube_id = extractYouTubeId(trim($input['youtube_url'] ?? ($input['youtube_id'] ?? '')));
    $featured = !empty($input['featured']) ? 1 : 0;
    $display_order = intval($input['display_order'] ?? 0);
    $is_published = isset($input['is_published']) ? ((!empty($input['is_published']) && $input['is_published'] != '0') ? 1 : 0) : 1;

    if (empty($title)) {
        jsonResponse(['success' => false, 'message' => 'Project title is required'], 400);
    }

    if ($action === 'update' && !empty($input['id'])) {
        $id = intval($input['id']);
        $stmt = $pdo->prepare("UPDATE projects SET
            title = ?, category = ?, type = ?, client_name = ?, client_logo = ?,
            venue = ?, scope = ?, services_delivered = ?, cover_image = ?,
            gallery_images = ?, youtube_id = ?, featured = ?, display_order = ?, is_published = ?
            WHERE id = ?");
        $stmt->execute([
            $title, $category, $type, $client_name, $client_logo,
            $venue, $scope, $services_delivered, $cover_image,
            $gallery_images, $youtube_id, $featured, $display_order, $is_published, $id
        ]);
        jsonResponse(['success' => true, 'message' => 'Project updated successfully', 'id' => $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO projects (
            title, category, type, client_name, client_logo,
            venue, scope, services_delivered, cover_image,
            gallery_images, youtube_id, featured, display_order, is_published
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $title, $category, $type, $client_name, $client_logo,
            $venue, $scope, $services_delivered, $cover_image,
            $gallery_images, $youtube_id, $featured, $display_order, $is_published
        ]);
        $newId = $pdo->lastInsertId();
        jsonResponse(['success' => true, 'message' => 'Project created successfully', 'id' => $newId], 201);
    }
}

// 3. DELETE
if ($method === 'DELETE') {
    requireApiAuth($pdo);
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if (!$id) {
        $input = getJsonInput();
        $id = intval($input['id'] ?? 0);
    }
    if ($id) {
        $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Project deleted successfully']);
    }
    jsonResponse(['success' => false, 'message' => 'Invalid project ID'], 400);
}
