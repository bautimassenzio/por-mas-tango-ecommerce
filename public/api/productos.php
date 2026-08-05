<?php
// public/api/productos.php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *"); // Buena práctica para endpoints

require_once __DIR__ . '/../src/conexion.php';

try {
    // Traemos todas las remeras de la base de datos
    $stmt = $pdo->query("SELECT id, nombre, precio, imagen, tag FROM productos ORDER BY id DESC");
    $productos = $stmt->fetchAll();

    // Respondemos con un código de éxito 200 y los datos transformados a JSON
    http_response_code(200);
    echo json_encode($productos);

} catch (\PDOException $e) {
    // Si algo falla en la BD, respondemos con un error 500
    http_response_code(500);
    echo json_encode([
        "error" => "Error al obtener los productos",
        "detalle" => $e->getMessage()
    ]);
}