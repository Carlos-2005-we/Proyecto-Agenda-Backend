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

$nombre = isset($input['nombre']) ? trim($input['nombre']) : '';
$apellido = isset($input['apellido']) ? trim($input['apellido']) : null;
$telefono = isset($input['telefono']) ? trim($input['telefono']) : '';
$email = isset($input['email']) ? trim($input['email']) : null;
$direccion = isset($input['direccion']) ? trim($input['direccion']) : null;
$notas = isset($input['notas']) ? trim($input['notas']) : null;

if (!$nombre || !$telefono) {
    http_response_code(400);
    echo json_encode(['error' => 'nombre y telefono obligatorios.']);
    exit;
}
if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'email inválido.']);
    exit;
}

$stmt = $pdo->prepare("INSERT INTO contactos (usuario_id, nombre, apellido, telefono, email, direccion, notas) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->execute([$user_id, $nombre, $apellido, $telefono, $email, $direccion, $notas]);
$inserted_id = (int)$pdo->lastInsertId();

http_response_code(201);
echo json_encode(['message' => 'Contacto creado.', 'id' => $inserted_id]);
