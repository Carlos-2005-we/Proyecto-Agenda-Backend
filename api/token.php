<?php

require_once __DIR__ . '/config.php';

function base64url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode($data) {
    $remainder = strlen($data) % 4;
    if ($remainder) $data .= str_repeat('=', 4 - $remainder);
    return base64_decode(strtr($data, '-_', '+/'));
}

// Crea token con payload array (se añade exp y sub)
function create_token(array $payload) {
    global $TOKEN_SECRET, $TOKEN_EXPIRY_SECONDS;
    $header = ['alg' => 'HS256', 'typ' => 'JWT'];
    $now = time();
    $payload_plus = array_merge($payload, [
        'iat' => $now,
        'exp' => $now + $TOKEN_EXPIRY_SECONDS
    ]);
    $header_b64 = base64url_encode(json_encode($header));
    $payload_b64 = base64url_encode(json_encode($payload_plus));
    $signature = hash_hmac('sha256', "$header_b64.$payload_b64", $TOKEN_SECRET, true);
    $sig_b64 = base64url_encode($signature);
    return "$header_b64.$payload_b64.$sig_b64";
}

// Verifica token, devuelve payload array o false
function verify_token($jwt) {
    global $TOKEN_SECRET;
    if (!$jwt) return false;
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) return false;
    [$h_b64, $p_b64, $s_b64] = $parts;
    $signature = base64url_decode($s_b64);
    $data = "$h_b64.$p_b64";
    $expected = hash_hmac('sha256', $data, $TOKEN_SECRET, true);
    if (!hash_equals($expected, $signature)) return false;
    $payload_json = base64url_decode($p_b64);
    $payload = json_decode($payload_json, true);
    if (!$payload) return false;
    if (isset($payload['exp']) && time() > $payload['exp']) return false;
    return $payload;
}

// Extrae token del header Authorization: Bearer <token>
function get_bearer_token_from_headers() {
    $headers = null;
    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $headers = trim($_SERVER["HTTP_AUTHORIZATION"]);
    } elseif (function_exists('apache_request_headers')) {
        $requestHeaders = apache_request_headers();
        if (isset($requestHeaders['Authorization'])) {
            $headers = trim($requestHeaders['Authorization']);
        }
    }
    if (!$headers) return null;
    if (preg_match('/Bearer\s(\S+)/', $headers, $matches)) {
        return $matches[1];
    }
    return null;
}
