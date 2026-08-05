<?php
// public/api/admin-stock.php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");

require_once __DIR__ . '/../src/auth_check.php';
require_once __DIR__ . '/../src/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Método no permitido"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$productoId = isset($data['producto_id']) ? (int)$data['producto_id'] : null;
$tallesStock = $data['talles'] ?? []; 

if (!$productoId || empty($tallesStock)) {
    http_response_code(400);
    echo json_encode(["error" => "Datos de inventario incompletos"]);
    exit;
}

try {
    // 1. Verificamos primero que el producto realmente exista en la BD
    $stmtCheck = $pdo->prepare("SELECT id FROM productos WHERE id = ?");
    $stmtCheck->execute([$productoId]);
    if (!$stmtCheck->fetch()) {
        http_response_code(404);
        echo json_encode(["error" => "El producto_id {$productoId} no existe en la base de datos."]);
        exit;
    }

    $pdo->beginTransaction();

    // 2. Obtenemos mapa de talles válidos de la BD: [id => nombre] y [nombre => id]
    $stmtTalles = $pdo->query("SELECT id, LOWER(nombre) as nombre FROM talles");
    $tallesDB = $stmtTalles->fetchAll(PDO::FETCH_ASSOC);

    $idsValidos = array_column($tallesDB, 'id'); // [1, 2, 3, 4, 5]
    $mapaNombres = array_column($tallesDB, 'id', 'nombre'); // ['s' => 1, 'm' => 2, ...]

    $stmtInsert = $pdo->prepare("
        INSERT INTO producto_variantes (producto_id, talle_id, stock) 
        VALUES (?, ?, ?) 
        ON DUPLICATE KEY UPDATE stock = VALUES(stock)
    ");

    $insertados = 0;

    foreach ($tallesStock as $talleKey => $cantidad) {
        $talleIdReal = null;

        // Caso A: Si enviaron un ID numérico válido (ej: 1, 2, 3)
        if (is_numeric($talleKey) && in_array((int)$talleKey, $idsValidos, true)) {
            $talleIdReal = (int)$talleKey;
        } 
        // Caso B: Si enviaron el nombre del talle (ej: "S", "M", "L")
        else {
            $nombreLimpio = strtolower(trim((string)$talleKey));
            if (isset($mapaNombres[$nombreLimpio])) {
                $talleIdReal = $mapaNombres[$nombreLimpio];
            }
        }

        // Ejecutar SOLO si obtuvimos un talle_id integer válido mayor a 0
        if ($talleIdReal !== null && $talleIdReal > 0) {
            $stmtInsert->execute([$productoId, $talleIdReal, max(0, (int)$cantidad)]);
            $insertados++;
        }
    }

    if ($insertados === 0) {
        $pdo->rollBack();
        http_response_code(400);
        echo json_encode(["error" => "No se pudo mapear ningún talle válido enviado."]);
        exit;
    }

    $pdo->commit();
    echo json_encode(["message" => "Inventario guardado con éxito", "actualizados" => $insertados]);

} catch (\PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(["error" => "Error al actualizar stock", "detalle" => $e->getMessage()]);
}