<?php
// public/api/detalle.php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");

require_once __DIR__ . '/../src/conexion.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "ID de producto inválido"]);
    exit;
}

try {
    // 1. Traemos el producto principal
    $stmt = $pdo->prepare("SELECT id, nombre, precio, imagen, tag, descripcion FROM productos WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $producto = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$producto) {
        http_response_code(404);
        echo json_encode(["error" => "Producto no encontrado"]);
        exit;
    }

    // 2. CORREGIDO: Traemos las imágenes adicionales ordenadas por 'orden ASC'
    $stmtImg = $pdo->prepare("SELECT imagen FROM producto_imagenes WHERE producto_id = :id ORDER BY orden ASC, id ASC");
    $stmtImg->execute([':id' => $id]);
    $imagenesSecundarias = $stmtImg->fetchAll(PDO::FETCH_COLUMN);

    // 3. Unificamos la imagen principal con las secundarias
    $galeria = [];
    if (!empty($producto['imagen'])) {
        $galeria[] = $producto['imagen'];
    }
    $galeria = array_merge($galeria, $imagenesSecundarias);

    // Asignamos el array de imágenes sin duplicados
    $producto['imagenes'] = array_values(array_unique($galeria));

    // 4. Traemos los talles con stock
    $stmt = $pdo->prepare("
        SELECT t.id, t.nombre, pv.stock
        FROM producto_variantes pv
        INNER JOIN talles t ON t.id = pv.talle_id
        WHERE pv.producto_id = :id
        ORDER BY t.id ASC
    ");
    $stmt->execute([':id' => $id]);
    $talles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $producto['talles'] = $talles;
    $producto['hay_stock'] = array_sum(array_column($talles, 'stock')) > 0;

    // 5. Devolvemos el JSON completo
    http_response_code(200);
    echo json_encode($producto);

} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "error" => "Error al obtener el producto",
        "detalle" => $e->getMessage()
    ]);
}