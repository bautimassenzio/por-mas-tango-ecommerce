<?php
// public/api/crear-pedido.php
header("Content-Type: application/json");
require_once __DIR__ . '/../src/conexion.php'; // Ajustá la ruta a tu conexión PDO

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Método no permitido"]);
    exit;
}

// 1. Capturar datos del formulario (Texto)
$nombre = $_POST['nombre'] ?? '';
$email = $_POST['email'] ?? '';
$telefono = $_POST['telefono'] ?? '';
$metodoEntrega = $_POST['metodo_entrega'] ?? 'coordinar';
$total = $_POST['total'] ?? 0;
$costoEnvio = $_POST['costo_envio'] ?? 0;

// El carrito viaja como un string JSON que pasaremos a Array
$carritoRaw = $_POST['carrito'] ?? '[]';
$items = json_decode($carritoRaw, true);

// Construir la dirección según el método de entrega seleccionado
$direccion = '';
if ($metodoEntrega === 'correo') {
    $calle = $_POST['calle'] ?? '';
    $localidad = $_POST['localidad'] ?? '';
    $provincia = $_POST['provincia'] ?? '';
    $codigoPostal = $_POST['codigo_postal'] ?? '';

    if (empty($calle) || empty($localidad) || empty($provincia) || empty($codigoPostal)) {
        http_response_code(400);
        echo json_encode(["error" => "Faltan datos de la dirección de envío."]);
        exit;
    }
    
    // Formato prolijo para la base de datos
    $direccion = trim("$calle, $localidad ($provincia) - CP: $codigoPostal");
} else {
    $direccion = "Retiro / Coordinar en Las Flores (Gratis)";
}

// Validaciones básicas
if (empty($nombre) || empty($email) || empty($direccion) || empty($items) || $total <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "Faltan datos obligatorios o el carrito está vacío."]);
    exit;
}

// 2. Procesar y guardar de manera física el comprobante
if (!isset($_FILES['comprobante']) || $_FILES['comprobante']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(["error" => "Es obligatorio subir la captura del comprobante de transferencia."]);
    exit;
}

$carpetaDestino = realpath(__DIR__ . '/../') . '/img/comprobantes/';

// Asegurarnos de que exista la carpeta exclusiva para comprobantes
if (!is_dir($carpetaDestino)) {
    mkdir($carpetaDestino, 0755, true);
}

$extension = pathinfo($_FILES['comprobante']['name'], PATHINFO_EXTENSION);
$nombreArchivo = uniqid('pago_', true) . '.' . $extension;
$rutaFisicaFinal = $carpetaDestino . $nombreArchivo;

if (!move_uploaded_file($_FILES['comprobante']['tmp_name'], $rutaFisicaFinal)) {
    http_response_code(500);
    echo json_encode(["error" => "No se pudo almacenar el comprobante en el servidor."]);
    exit;
}

// Ruta relativa para guardar en la BD
$rutaComprobanteBD = 'img/comprobantes/' . $nombreArchivo;

// 3. Insertar en la Base de Datos usando transacciones
try {
    $pdo->beginTransaction();

    // Insertar cabecera del pedido (entra directo en 'pendiente_verificacion')
    // Nota: Si tenés una columna 'costo_envio' en tu tabla 'pedidos', podés añadirla aquí.
    // Por ahora usamos la estructura clásica guardando el total final calculado con el envío ya sumado.
    $stmtPedido = $pdo->prepare("
        INSERT INTO pedidos (nombre_cliente, email_cliente, telefono_cliente, direccion_envio, total, estado, comprobante_pago) 
        VALUES (?, ?, ?, ?, ?, 'pendiente_verificacion', ?)
    ");
    $stmtPedido->execute([$nombre, $email, $telefono, $direccion, $total, $rutaComprobanteBD]);
    $pedidoId = $pdo->lastInsertId();

    // =========================================================================
    // Preparar la consulta para buscar el talle_id real en producto_variantes
    // =========================================================================
    $queryBuscarVariante = "
        SELECT pv.talle_id 
        FROM producto_variantes pv
        INNER JOIN talles t ON pv.talle_id = t.id
        WHERE pv.producto_id = :producto_id AND t.nombre = :nombre_talle
        LIMIT 1
    ";
    $stmtVariante = $pdo->prepare($queryBuscarVariante);

    // Insertar el detalle de los artículos seleccionados
    $stmtItem = $pdo->prepare("
        INSERT INTO pedido_items (pedido_id, producto_id, talle_id, cantidad, precio_unitario) 
        VALUES (?, ?, ?, ?, ?)
    ");

    foreach ($items as $item) {
        $productoId = $item['producto_id'] ?? $item['id_producto'] ?? null;
        $cantidad   = $item['cantidad'] ?? 0;
        $precio     = $item['precio'] ?? 0;
        $textoTalle = $item['talle'] ?? null; 
        
        $talleId = null;

        // Si viene el texto del talle (ej: "S"), lo cruzamos con producto_variantes
        if (!empty($productoId) && !empty($textoTalle)) {
            $stmtVariante->execute([
                ':producto_id'  => $productoId,
                ':nombre_talle' => $textoTalle
            ]);
            $varianteRow = $stmtVariante->fetch(PDO::FETCH_ASSOC);
            
            if ($varianteRow) {
                $talleId = $varianteRow['talle_id'];
            }
        }

        // Si sigue vacío después de buscar en las variantes, disparamos el error controlado
        if (empty($talleId) || empty($productoId)) {
            throw new Exception("No se encontró una variante válida en stock para el Producto ID: $productoId con Talle: '$textoTalle'.");
        }

        $stmtItem->execute([
            $pedidoId,
            $productoId,
            $talleId,
            $cantidad,
            $precio
        ]);
        
        // Opcional: Si querés que descuente stock automáticamente al comprar, 
        // podés descomentar las líneas de abajo:
        /*
        $queryStock = "UPDATE producto_variantes SET stock = stock - :cantidad WHERE producto_id = :producto_id AND talle_id = :talle_id";
        $stmtStock = $pdo->prepare($queryStock);
        $stmtStock->execute([':cantidad' => $cantidad, ':producto_id' => $productoId, ':talle_id' => $talleId]);
        */
    }

    // Si todo salió bien, vaciamos la sesión del carrito para que quede limpio tras la compra
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    unset($_SESSION['carrito']); // Cambiá 'carrito' por la clave exacta de tu $_SESSION si se llama distinto

    $pdo->commit();
    
    http_response_code(201);
    echo json_encode([
        "success" => true,
        "message" => "Pedido recibido de forma exitosa",
        "pedido_id" => $pedidoId
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    // Si la BD falla, borramos el archivo físico para no dejar basura en el disco
    if (file_exists($rutaFisicaFinal)) {
        unlink($rutaFisicaFinal);
    }
    http_response_code(500);
    echo json_encode(["error" => "Error procesando el pedido en la base de datos: " . $e->getMessage()]);
}