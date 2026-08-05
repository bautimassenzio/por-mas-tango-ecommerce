<?php
// public/admin/src/auth_check.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// 1. Verificar sesión activa
if (empty($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error'   => 'Sesión no válida o expirada.'
    ]);
    exit();
}

// 2. Extraer cabecera Authorization (soporte para Apache, Nginx y FastCGI)
$authHeader = '';
if (function_exists('getallheaders')) {
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
} elseif (isset($_SERVER['HTTP_AUTHORIZATION'])) {
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
} elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
    $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
}

$tokenEnviado = '';
if (!empty($authHeader) && preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
    $tokenEnviado = $matches[1];
}

// 3. Validar coincidencia de token
if (empty($tokenEnviado) || empty($_SESSION['admin_token']) || !hash_equals($_SESSION['admin_token'], $tokenEnviado)) {
    http_response_code(401); // Cambiado a 401 para uniformar la redirección a login en el frontend
    echo json_encode([
        'success' => false,
        'error'   => 'Token inválido o expirado.'
    ]);
    exit();
}