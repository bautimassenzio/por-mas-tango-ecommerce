<?php
// api/mayorista.php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/conexion.php';
require_once __DIR__ . '/mail_sender.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

// Soporta tanto FormData como JSON en el body
$inputRaw = file_get_contents('php://input');
$dataJson = json_decode($inputRaw, true);

$nombre    = trim($dataJson['nombre'] ?? $_POST['nombre'] ?? '');
$empresa   = trim($dataJson['empresa'] ?? $_POST['empresa'] ?? '');
$telefono  = trim($dataJson['telefono'] ?? $_POST['telefono'] ?? '');
$email     = trim($dataJson['email'] ?? $_POST['email'] ?? '');
$localidad = trim($dataJson['localidad'] ?? $_POST['localidad'] ?? '');
$consulta  = trim($dataJson['consulta'] ?? $_POST['consulta'] ?? '');

if (empty($nombre) || empty($telefono) || empty($email) || empty($consulta)) {
    echo json_encode(['success' => false, 'message' => 'Por favor, completá todos los campos obligatorios (*)']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'El correo electrónico ingresado no es válido.']);
    exit;
}

try {
    // 1. Persistencia en BD
    $stmt = $pdo->prepare("
        INSERT INTO pedidos_mayoristas (nombre, empresa, telefono, email, localidad, consulta) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$nombre, $empresa, $telefono, $email, $localidad, $consulta]);

    // 2. Construcción de plantilla HTML para la notificación
    $asunto = "NUEVA CONSULTA MAYORISTA - " . mb_strtoupper($nombre);

    $body  = "<h2>Nueva Consulta Mayorista Recibida</h2>";
    $body .= "<p>Se ha recibido una nueva solicitud desde la web:</p>";
    $body .= "<ul>";
    $body .= "<li><strong>Nombre:</strong> " . htmlspecialchars($nombre) . "</li>";
    $body .= "<li><strong>Local/Showroom:</strong> " . htmlspecialchars($empresa ?: 'No especificado') . "</li>";
    $body .= "<li><strong>Teléfono/WhatsApp:</strong> <a href='https://wa.me/" . preg_replace('/[^0-9]/', '', $telefono) . "'>" . htmlspecialchars($telefono) . "</a></li>";
    $body .= "<li><strong>Email del cliente:</strong> " . htmlspecialchars($email) . "</li>";
    $body .= "<li><strong>Localidad/Provincia:</strong> " . htmlspecialchars($localidad ?: 'No especificada') . "</li>";
    $body .= "</ul>";
    $body .= "<hr>";
    $body .= "<h3>Detalle del Pedido:</h3>";
    $body .= "<p style='background: #f9f9f9; padding: 15px; border-left: 4px solid #1a1a1a;'>" . nl2br(htmlspecialchars($consulta)) . "</p>";

    // 3. Envío por Gmail SMTP (usando tu helper mail_sender.php)
    $mailEnviado = enviarEmailNotificacion(
        'pormastango@gmail.com',
        'Administración Más Tango Con Vos',
        $asunto,
        $body,
        $email,
        $nombre
    );

    echo json_encode([
        'success' => true,
        'message' => "¡Gracias $nombre! Tu solicitud fue registrada con éxito. Nos pondremos en contacto a la brevedad."
    ]);

} catch (\PDOException $e) {
    error_log("Error BD Mayoristas: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Ocurrió un error al guardar la solicitud en el sistema.']);
}