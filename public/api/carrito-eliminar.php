<?php
// public/api/carrito-eliminar.php

session_start();
header('Content-Type: application/json');

// Solo aceptamos peticiones POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

// Obtenemos los datos enviados por JS en formato JSON
$input = json_decode(file_get_contents('php://input'), true);

$id_eliminar = $input['id'] ?? null;
$talle_eliminar = $input['talle'] ?? null;

if (!$id_eliminar || !$talle_eliminar) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Faltan parámetros requeridos (id y talle)']);
    exit;
}

$eliminado = false;

// Verificamos si existe el carrito en sesión y no está vacío
if (isset($_SESSION['carrito']) && !empty($_SESSION['carrito'])) {
    
    // Recorremos el array de items en el carrito
    foreach ($_SESSION['carrito'] as $key => $item) {
        
        // Identificamos el producto exacto por ID y por Talle
        if ($item['id'] == $id_eliminar && $item['talle'] == $talle_eliminar) {
            
            // Lo removemos del array
            unset($_SESSION['carrito'][$key]);
            $eliminado = true;
            break; // Rompemos el ciclo porque ya lo encontramos
        }
    }
    
    // Reindexamos el array de sesión para evitar saltos en los índices numéricos
    $_SESSION['carrito'] = array_values($_SESSION['carrito']);
}

if ($eliminado) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'El producto no se encontró en el carrito']);
}