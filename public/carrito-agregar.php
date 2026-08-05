<?php
// public/carrito-agregar.php
require_once __DIR__ . '/src/conexion.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $talle = isset($_POST['talle']) ? trim($_POST['talle']) : '';

    // Si no eligió talle, lo mandamos de vuelta mandando un error por la URL
    if (empty($talle) || $id === 0) {
        header("Location: detalle.php?id={$id}&error=talle");
        exit;
    }

    // Buscamos el ID del talle en la BD
    $talle_id = null;
    try {
        $stmt = $pdo->prepare("SELECT id FROM talles WHERE nombre = :nombre LIMIT 1");
        $stmt->execute([':nombre' => $talle]);
        $talle_id = $stmt->fetchColumn();
    } catch (\PDOException $e) {
        // Si falla la BD, redirigimos con error
    }

    if (!$talle_id) {
        header("Location: detalle.php?id={$id}&error=talle");
        exit;
    }

    // Verificamos el stock disponible en producto_variantes
    try {
        $stmt = $pdo->prepare("SELECT stock FROM producto_variantes WHERE producto_id = :pid AND talle_id = :tid LIMIT 1");
        $stmt->execute([':pid' => $id, ':tid' => $talle_id]);
        $stock_disponible = (int)$stmt->fetchColumn();
    } catch (\PDOException $e) {
        $stock_disponible = 0;
    }

    // Inicializamos el carrito en la sesión si no existe
    if (!isset($_SESSION['carrito'])) {
        $_SESSION['carrito'] = [];
    }

    // Creamos una clave única combinando ID y Talle
    $clave_carrito = $id . "_" . $talle;

    // Calculamos cuántas unidades se querrían (lo que ya está en el carrito + 1)
    $cantidad_solicitada = 1;
    if (isset($_SESSION['carrito'][$clave_carrito])) {
        $cantidad_solicitada = $_SESSION['carrito'][$clave_carrito]['cantidad'] + 1;
    }

    // Si no hay stock suficiente, redirigimos con error
    if ($stock_disponible <= 0 || $cantidad_solicitada > $stock_disponible) {
        header("Location: detalle.php?id={$id}&error=sin_stock");
        exit;
    }

    if (isset($_SESSION['carrito'][$clave_carrito])) {
        // Si ya estaba en el carrito, le sumamos uno a la cantidad
        $_SESSION['carrito'][$clave_carrito]['cantidad']++;
    } else {
        // Si es nuevo, traemos nombre y precio desde la BD y lo agregamos
        $nombre = 'Remera';
        $precio = 0;
        $imagen = 'img/default.jpg';
        try {
            $stmt = $pdo->prepare("SELECT nombre, precio, imagen FROM productos WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $id]);
            $producto = $stmt->fetch();
            if ($producto) {
                $nombre = $producto['nombre'];
                $precio = (float)$producto['precio'];
                $imagen = $producto['imagen'];
            }
        } catch (\PDOException $e) {}

        $_SESSION['carrito'][$clave_carrito] = [
            'id' => $id,
            'talle' => $talle,
            'cantidad' => 1,
            'nombre' => $nombre,
            'precio' => $precio,
            'imagen' => $imagen
        ];
    }

    // Redirigimos al detalle con éxito
    header("Location: detalle.php?id={$id}&success=true");
    exit;
} else {
    header("Location: index.php");
    exit;
}