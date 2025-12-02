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
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$new_username = isset($input['nombre_de_usuario']) ? trim($input['nombre_de_usuario']) : null;
$new_password = isset($input['password']) ? $input['password'] : null;

if (!$new_username && !$new_password) {
    http_response_code(400);
    echo json_encode(['error' => 'Nada para actualizar.']);
    exit;
}

// Si cambian username, comprobar unicidad
if ($new_username) {
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE nombre_de_usuario = ? AND id != ?");
    $stmt->execute([$new_username, $user_id]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['error' => 'El nombre de usuario ya está en uso.']);
        exit;
    }
}

// Preparar actualización
$fields = [];
$params = [];

if ($new_username) {
    $fields[] = "nombre_de_usuario = ?";
    $params[] = $new_username;
}
if ($new_password) {
    $fields[] = "password = ?";
    $params[] = password_hash($new_password, PASSWORD_DEFAULT);
}
if (count($fields) === 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Nada para actualizar.']);
    exit;
}

$params[] = $user_id;
$sql = "UPDATE usuarios SET " . implode(', ', $fields) . " WHERE id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

echo json_encode(['message' => 'Perfil actualizado.']);
