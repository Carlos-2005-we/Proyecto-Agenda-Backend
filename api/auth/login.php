<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../token.php';

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$username = isset($input['nombre_de_usuario']) ? trim($input['nombre_de_usuario']) : null;
$password = isset($input['password']) ? $input['password'] : null;

if (!$username || !$password) {
    http_response_code(400);
    echo json_encode(['error' => 'nombre_de_usuario y password son obligatorios.']);
    exit;
}

$stmt = $pdo->prepare("SELECT id, password FROM usuarios WHERE nombre_de_usuario = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Credenciales incorrectas.']);
    exit;
}

$user_id = (int)$user['id'];
$token = create_token(['sub' => $user_id, 'username' => $username]);

//almacenar token en DB (para revocar, aunque no es estrictamente necesario)
$stmt = $pdo->prepare("UPDATE usuarios SET token = ? WHERE id = ?");
$stmt->execute([$token, $user_id]);

echo json_encode(['message' => 'Autenticado', 'token' => $token, 'user_id' => $user_id]);
