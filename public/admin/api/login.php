<?php
// public/admin/api/login.php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../src/conexion.php';

try {
    // Leer el cuerpo de la petición (JSON)
    $input = json_decode(file_get_contents('php://input'), true);
    $usuarioInput = trim($input['usuario'] ?? '');
    $passwordInput = $input['password'] ?? '';

    if (empty($usuarioInput) || empty($passwordInput)) {
        throw new Exception("Por favor, completá todos los campos.");
    }

    // Buscar al usuario
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE usuario = :usuario LIMIT 1");
    $stmt->execute(['usuario' => $usuarioInput]);
    $user = $stmt->fetch();

    // Verificar existencia del usuario y validez del hash de la contraseña
    if (!$user || !password_verify($passwordInput, $user['password'])) {
        throw new Exception("Usuario o contraseña incorrectos.");
    }

    // --- SEGURIDAD EXTRA ---
    // 1. Prevenir Session Fixation invalidando el ID de sesión anterior
    session_regenerate_id(true);

    // 2. Generar un Token de API seguro de 64 caracteres
    $token = bin2hex(random_bytes(32));

    // Guardar datos esenciales y el token en la sesión PHP
    $_SESSION['admin_logged'] = true;
    $_SESSION['admin_id']     = $user['id'];
    $_SESSION['admin_name']   = $user['nombre'];
    $_SESSION['admin_role']   = $user['rol'];
    $_SESSION['admin_token']  = $token; // <--- Token guardado en el servidor

    // Responder con éxito y enviar el token al cliente
    echo json_encode([
        'success' => true,
        'message' => 'Autenticación exitosa.',
        'token'   => $token, // <--- Token devuelto al frontend
        'user'    => [
            'nombre' => $user['nombre'],
            'rol'    => $user['rol']
        ]
    ]);

} catch (Exception $e) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage()
    ]);
}