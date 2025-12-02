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

// Obtener id por query param ?id= o del body
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
if (!$id && isset($input['id'])) $id = (int)$input['id'];

if (!$id) {
    http_response_code(400);
    echo json_encode(['error' => 'ID del contacto requerido (en query ?id= o body).']);
    exit;
}

// Comprobar propiedad
$stmt = $pdo->prepare("SELECT usuario_id FROM contactos WHERE id = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row || (int)$row['usuario_id'] !== $user_id) {
    http_response_code(403);
    echo json_encode(['error' => 'No tienes permiso para editar este contacto.']);
    exit;
}

// Campos a actualizar
$fields = [];
$params = [];

if (isset($input['nombre'])) { $fields[] = 'nombre = ?'; $params[] = trim($input['nombre']); }
if (isset($input['apellido'])) { $fields[] = 'apellido = ?'; $params[] = trim($input['apellido']); }
if (isset($input['telefono'])) { $fields[] = 'telefono = ?'; $params[] = trim($input['telefono']); }
if (isset($input['email'])) { 
    if ($input['email'] && !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['error' => 'email inválido.']);
        exit;
    }
    $fields[] = 'email = ?'; $params[] = trim($input['email']);
}
if (isset($input['direccion'])) { $fields[] = 'direccion = ?'; $params[] = trim($input['direccion']); }
if (isset($input['notas'])) { $fields[] = 'notas = ?'; $params[] = trim($input['notas']); }

if (count($fields) === 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Nada para actualizar.']);
    exit;
}

$params[] = $id;
$sql = "UPDATE contactos SET " . implode(', ', $fields) . " WHERE id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

echo json_encode(['message' => 'Contacto actualizado.']);
