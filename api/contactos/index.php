<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../token.php';

$jwt = get_bearer_token_from_headers();
$payload = verify_token($jwt);
if (!$payload) {
    http_response_code(401);
    echo json_encode(['error' => 'Token inválido o expirado.']);
    exit;
}

$user_id = (int)$payload['sub'];

// Parámetros GET: búsqueda y paginación
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1,(int)$_GET['page']) : 1;
$limit = isset($_GET['limit']) && is_numeric($_GET['limit']) ? (int)$_GET['limit'] : 20;
$offset = ($page - 1) * $limit;

$params = [$user_id];
$where = "WHERE usuario_id = ?";

if ($q !== '') {
    $where .= " AND (nombre LIKE ? OR apellido LIKE ? OR telefono LIKE ?)";
    $like = "%$q%";
    array_push($params, $like, $like, $like);
}

// Count
$count_sql = "SELECT COUNT(*) as total FROM contactos $where";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();

// Fetch
$sql = "SELECT id, nombre, apellido, telefono, email, direccion, notas, fecha_creacion
        FROM contactos $where ORDER BY id DESC LIMIT ? OFFSET ?";
$stmt = $pdo->prepare($sql);

// bind params dynamically: existing params + limit + offset
$exec_params = $params;
$exec_params[] = $limit;
$exec_params[] = $offset;
$stmt->execute($exec_params);
$rows = $stmt->fetchAll();

echo json_encode([
    'total' => $total,
    'page' => $page,
    'limit' => $limit,
    'data' => $rows
]);
