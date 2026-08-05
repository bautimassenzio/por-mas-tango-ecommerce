<?php
// public/api/carrito.php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");

require_once __DIR__ . '/../src/conexion.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$items = [];
$total_general = 0;

if (isset($_SESSION['carrito']) && !empty($_SESSION['carrito'])) {
    // Traemos todos los productos de la BD para resolver nombres y precios
    $ids_productos = array_unique(array_column($_SESSION['carrito'], 'id'));
    $productos = [];

    if (!empty($ids_productos)) {
        $placeholders = implode(',', array_fill(0, count($ids_productos), '?'));
        try {
            $stmt = $pdo->prepare("SELECT id, nombre, precio, imagen FROM productos WHERE id IN ($placeholders)");
            $stmt->execute(array_values($ids_productos));
            foreach ($stmt->fetchAll() as $p) {
                $productos[$p['id']] = $p;
            }
        } catch (\PDOException $e) {
            http_response_code(500);
            echo json_encode(["error" => "Error al obtener productos"]);
            exit;
        }
    }

    foreach ($_SESSION['carrito'] as $clave => $item) {
        $id = $item['id'];
        if (isset($productos[$id])) {
            $subtotal = (float)$productos[$id]['precio'] * $item['cantidad'];
            $total_general += $subtotal;

            $items[] = [
                'clave' => $clave,
                'id' => $id,
                'nombre' => $productos[$id]['nombre'],
                'precio' => (float)$productos[$id]['precio'],
                'imagen' => $productos[$id]['imagen'],
                'talle' => $item['talle'],
                'cantidad' => $item['cantidad'],
                'subtotal' => $subtotal
            ];
        }
    }
}

http_response_code(200);
echo json_encode([
    'items' => $items,
    'total_general' => $total_general,
    'cantidad_items' => count($items)
]);