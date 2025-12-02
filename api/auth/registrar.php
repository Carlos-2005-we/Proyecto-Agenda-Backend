<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../token.php';

// Leer entrada POST (JSON o form-data)
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    // fallback a $_POST
    $input = $_POST;
}

$username = isset($input['nombre_de_usuario']) ? trim($input['nombre_de_usuario']) : null;
$password = isset($input['password']) ? $input['password'] : null;

if (!$username || !$password) {
    http_response_code(400);
    echo json_encode(['error' => 'nombre_de_usuario y password son obligatorios.']);
    exit;
}

// Validaciones basicas
if (strlen($username) < 3 || strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['error' => 'Nombre de usuario o contraseña demasiado cortos.']);
    exit;
}

// Verificar usuario existente
$stmt = $pdo->prepare("SELECT id FROM usuarios WHERE nombre_de_usuario = ?");
$stmt->execute([$username]);
if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(['error' => 'Nombre de usuario ya existe.']);
    exit;
}

// Insertar usuario
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO usuarios (nombre_de_usuario, password) VALUES (?, ?)");
$stmt->execute([$username, $hash]);
$user_id = (int)$pdo->lastInsertId();

// Crear token y guardarlo (opcional)
$token = create_token(['sub' => $user_id, 'username' => $username]);
$stmt = $pdo->prepare("UPDATE usuarios SET token = ? WHERE id = ?");
$stmt->execute([$token, $user_id]);

// Respuesta
http_response_code(201);
echo json_encode(['message' => 'Usuario creado.', 'token' => $token, 'user_id' => $user_id]);
