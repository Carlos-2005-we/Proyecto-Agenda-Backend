<?php

$DEBUG = false; // true para mostrar errores en desarrollo

if ($DEBUG) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

$DB_HOST = getenv('DB_HOST') ?: 'sql100.infinityfree.com';
$DB_NAME = getenv('DB_NAME') ?: 'if0_40499386_proyecto_agenda';
$DB_USER = getenv('DB_USER') ?: 'if0_40499386';
$DB_PASS = getenv('DB_PASS') ?: 'mUsRjdchOcSqzG';
$DB_CHAR = getenv('DB_CHAR') ?: 'utf8mb4';


$TOKEN_SECRET = getenv('TOKEN_SECRET') ?: 'MilanesadePolloConPapas111';

// Tiempo de expiración del token
$TOKEN_EXPIRY_SECONDS = 3600;

//PDO 
$dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset={$DB_CHAR}";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
} catch (PDOException $e) {
    // No enviar detalles en producción
    http_response_code(500);
    echo json_encode(['error' => 'Error de conexión a la base de datos.']);
    exit;
}
