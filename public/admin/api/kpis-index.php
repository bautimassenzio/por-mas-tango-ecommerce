<?php
// public/admin/api/kpis-index.php
header('Content-Type: application/json');
require_once __DIR__ . '/../src/auth_check.php';
require_once __DIR__ . '/../src/conexion.php';

try {
    // 1. Facturación Mensual (Pedidos aprobados/completados en el mes actual)
    // Usamos el formato de año y mes actual para filtrar
    $mesActual = date('Y-m');
    $stmtFacturacion = $pdo->prepare("
        SELECT COALESCE(SUM(total), 0) AS total_facturado 
        FROM pedidos 
        WHERE estado = 'completado' 
          AND DATE_FORMAT(created_at, '%Y-%m') = :mes
    ");
    $stmtFacturacion->execute(['mes' => $mesActual]);
    $facturacion = $stmtFacturacion->fetch()['total_facturado'];

    // 2. Pedidos Pendientes (Cantidad de pedidos que esperan verificación)
    $stmtPendientes = $pdo->query("
        SELECT COUNT(*) AS total_pendientes 
        FROM pedidos 
        WHERE estado = 'pendiente_verificacion'
    ");
    $pendientes = $stmtPendientes->fetch()['total_pendientes'];

    // 3. Productos Activos (Cantidad de productos cargados que están visibles/activos)
    // NOTA: Si controlás visibilidad con un campo 'activo', podés agregar 'WHERE activo = 1'
    $stmtProductos = $pdo->query("
        SELECT COUNT(*) AS total_productos 
        FROM productos
    ");
    $productos = $stmtProductos->fetch()['total_productos'];

    echo json_encode([
        'success' => true,
        'data' => [
            'facturacion_mensual' => (float)$facturacion,
            'pedidos_pendientes'  => (int)$pendientes,
            'productos_activos'   => (int)$productos
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error al consultar las métricas de base de datos: ' . $e->getMessage()
    ]);
}