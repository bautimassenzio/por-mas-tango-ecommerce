<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../src/auth_check.php';
require_once __DIR__ . '/../src/conexion.php'; 

try {
    // 1. Pedidos Mayoristas Pendientes
    $stmtMayorista = $pdo->prepare("
        SELECT 
            id, 
            nombre AS nombre_cliente, 
            NULL AS total, 
            fecha_creacion AS fecha, 
            'mayorista' AS tipo,
            estado,
            'consulta_pendiente' AS motivo
        FROM pedidos_mayoristas
        WHERE estado = 'pendiente'
        ORDER BY fecha_creacion DESC
        LIMIT 10
    ");
    $stmtMayorista->execute();
    $mayoristas = $stmtMayorista->fetchAll(PDO::FETCH_ASSOC);

    // 2. Pedidos Minoristas (Pendientes de pago/verificación O Pendientes de despacho)
    $stmtMinorista = $pdo->prepare("
        SELECT 
            id, 
            nombre_cliente, 
            total, 
            created_at AS fecha, 
            'minorista' AS tipo,
            estado,
            CASE 
                WHEN estado IN ('pendiente', 'pendiente_verificacion', 'pendiente_comprobante') THEN 'pago_pendiente'
                WHEN estado = 'completado' 
                     AND (codigo_seguimiento IS NULL OR TRIM(codigo_seguimiento) = '') 
                     AND direccion_envio != 'Retiro / Coordinar en Las Flores (Gratis)' THEN 'despacho_pendiente'
                ELSE 'otro'
            END AS motivo
        FROM pedidos
        WHERE estado IN ('pendiente', 'pendiente_verificacion', 'pendiente_comprobante')
           OR (
                estado = 'completado' 
                AND (codigo_seguimiento IS NULL OR TRIM(codigo_seguimiento) = '') 
                AND direccion_envio != 'Retiro / Coordinar en Las Flores (Gratis)'
           )
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $stmtMinorista->execute();
    $minoristas = $stmtMinorista->fetchAll(PDO::FETCH_ASSOC);

    // Unificar ambos listados
    $notificaciones = array_merge($mayoristas, $minoristas);

    // Ordenar por fecha descendente
    usort($notificaciones, function ($a, $b) {
        return strtotime($b['fecha']) - strtotime($a['fecha']);
    });

    echo json_encode([
        'success' => true,
        'count'   => count($notificaciones),
        'data'    => $notificaciones
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage()
    ]);
}