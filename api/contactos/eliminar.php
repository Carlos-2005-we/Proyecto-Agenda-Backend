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

// Obtener id: preferentemente query param ?id= for DELETE, or body for POST
$method = $_SERVER['REQUEST_METHOD'];
$id = null;
if ($method === 'DELETE') {
    parse_str(file_get_contents("php://input"), $del_vars);
    if (isset($del_vars['id'])) $id = (int)$del_vars['id'];
    if (!$id && isset($_GET['id'])) $id = (int)$_GET['id'];
} else {
    // allow POST fallback
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    if (isset($input['id'])) $id = (int)$input['id'];
    if (!$id && isset($_GET['id'])) $id = (int)$_GET['id'];
}

if (!$id) {
    http_response_code(400);
    echo json_encode(['error' => 'ID requerido para eliminar.']);
    exit;
}

// Comprobar propiedad
$stmt = $pdo->prepare("SELECT usuario_id FROM contactos WHERE id = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row || (int)$row['usuario_id'] !== $user_id) {
    http_response_code(403);
    echo json_encode(['error' => 'No tienes permiso para eliminar este contacto.']);
    exit;
}

// Eliminar
$stmt = $pdo->prepare("DELETE FROM contactos WHERE id = ?");
$stmt->execute([$id]);

if ($stmt->rowCount() > 0) {
    echo json_encode(['message' => 'Contacto eliminado.']);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo eliminar el contacto.']);
}
