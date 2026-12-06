<?php
// api/pedidos.php
header('Content-Type: application/json');
require_once __DIR__ . '/../src/auth_check.php';
require_once __DIR__ . '/../src/conexion.php';
require_once __DIR__ . '/mail_sender.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        // 1. Verificamos si se solicitó un pedido individual por ID
        $id = $_GET['id'] ?? null;

        if ($id) {
            // Buscamos el pedido específico
            $stmt = $pdo->prepare("SELECT * FROM pedidos WHERE id = ?");
            $stmt->execute([$id]);
            $pedido = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$pedido) {
                echo json_encode(['success' => false, 'error' => 'Pedido no encontrado.']);
                exit;
            }

            // Adjuntar sus ítems con el nombre del producto
            $stmtItems = $pdo->prepare("
                SELECT pi.*, p.nombre as producto_nombre 
                FROM pedido_items pi
                JOIN productos p ON pi.producto_id = p.id
                WHERE pi.pedido_id = ?
            ");
            $stmtItems->execute([$id]);
            $pedido['items'] = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

            // Retornamos solo los datos de este pedido
            echo json_encode(['success' => true, 'data' => $pedido]);
            exit;
        }

        // ==========================================================
        // 2. Lógica de Listado General con Paginación y Filtros
        // ==========================================================
        $estado = $_GET['estado'] ?? null;
        $desde = $_GET['desde'] ?? null;
        $hasta = $_GET['hasta'] ?? null;

        // Parámetros de paginación
        $pagina = isset($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1;
        $limite = isset($_GET['limite']) ? max(1, (int)$_GET['limite']) : 10;
        $offset = ($pagina - 1) * $limite;

        // Compatibilidad: Si viene 'Pendiente' lo transformamos al real
        if ($estado === 'Pendiente') {
            $estado = 'pendiente_verificacion';
        }

        // Base de las condiciones SQL
        $whereSql = " WHERE 1=1";
        $params = [];

        // Filtro por Estado
        if ($estado) {
            if ($estado === 'Historial') {
                $whereSql .= " AND estado IN ('completado', 'cancelado', 'despachado')";
            } else {
                $whereSql .= " AND estado = ?";
                $params[] = strtolower($estado);
            }
        }

        // Filtro por Fechas
        if ($desde && $hasta) {
            $whereSql .= " AND DATE(created_at) BETWEEN ? AND ?";
            $params[] = $desde;
            $params[] = $hasta;
        } elseif ($estado === 'Historial') {
            $whereSql .= " AND created_at >= NOW() - INTERVAL 30 DAY";
        }

        // PASO A: Conteo total
        $sqlTotal = "SELECT COUNT(*) FROM pedidos" . $whereSql;
        $stmtTotal = $pdo->prepare($sqlTotal);
        $stmtTotal->execute($params);
        $totalRegistros = (int)$stmtTotal->fetchColumn();
        $totalPaginas = ceil($totalRegistros / $limite);

        // PASO B: Paginación
        $sqlData = "SELECT * FROM pedidos" . $whereSql . " ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $stmt = $pdo->prepare($sqlData);
        
        $idx = 1;
        foreach ($params as $param) {
            $stmt->bindValue($idx++, $param);
        }
        $stmt->bindValue($idx++, $limite, PDO::PARAM_INT);
        $stmt->bindValue($idx++, $offset, PDO::PARAM_INT);
        
        $stmt->execute();
        $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Adjuntar items
        foreach ($pedidos as &$pedido) {
            $stmtItems = $pdo->prepare("
                SELECT pi.*, p.nombre as producto_nombre 
                FROM pedido_items pi
                JOIN productos p ON pi.producto_id = p.id
                WHERE pi.pedido_id = ?
            ");
            $stmtItems->execute([$pedido['id']]);
            $pedido['items'] = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
        }

        echo json_encode([
            'success' => true,
            'data' => $pedidos,
            'paginacion' => [
                'total_registros' => $totalRegistros,
                'total_paginas' => $totalPaginas,
                'pagina_actual' => $pagina,
                'limite' => $limite
            ]
        ]);
        exit;
    }

    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $pedidoId = $input['id'] ?? null;
        $nuevoEstado = isset($input['estado']) ? strtolower($input['estado']) : null;
        $codigoSeguimiento = $input['codigo_seguimiento'] ?? null;

        if ($nuevoEstado === 'pendiente') {
            $nuevoEstado = 'pendiente_verificacion';
        }

        if (!$pedidoId || !$nuevoEstado) {
            echo json_encode(['success' => false, 'error' => 'Datos insuficientes.']);
            exit;
        }

        $pdo->beginTransaction();

        $stmtCheck = $pdo->prepare("SELECT * FROM pedidos WHERE id = ?");
        $stmtCheck->execute([$pedidoId]);
        $pedidoActual = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if (!$pedidoActual) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => 'Pedido no encontrado.']);
            exit;
        }

        $seConfirmoPago = ($nuevoEstado === 'completado' && $pedidoActual['estado'] !== 'completado');
        $seDespacho = ($nuevoEstado === 'despachado' && !empty($codigoSeguimiento));

        // 1. Si confirma pago, descontamos stock
        if ($seConfirmoPago) {
            $stmtItems = $pdo->prepare("
                SELECT pi.*, p.nombre as producto_nombre 
                FROM pedido_items pi
                JOIN productos p ON pi.producto_id = p.id
                WHERE pi.pedido_id = ?
            ");
            $stmtItems->execute([$pedidoId]);
            $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

            foreach ($items as $item) {
                $stmtStock = $pdo->prepare("
                    UPDATE producto_variantes
                    SET stock = stock - ? 
                    WHERE producto_id = ? AND talle_id = ? AND stock >= ?
                ");
                $stmtStock->execute([$item['cantidad'], $item['producto_id'], $item['talle_id'], $item['cantidad']]);

                if ($stmtStock->rowCount() === 0) {
                    throw new Exception("Stock insuficiente para el producto: " . $item['producto_nombre']);
                }
            }
        }

        // 2. Actualizamos el estado y/o código de seguimiento
        if ($nuevoEstado === 'despachado' && $codigoSeguimiento !== null) {
            $stmtUpdate = $pdo->prepare("
                UPDATE pedidos 
                SET estado = ?, codigo_seguimiento = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmtUpdate->execute([$nuevoEstado, $codigoSeguimiento, $pedidoId]);
        } else {
            $stmtUpdate = $pdo->prepare("
                UPDATE pedidos 
                SET estado = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmtUpdate->execute([$nuevoEstado, $pedidoId]);
        }

        // Confirmamos la transacción en BD antes de enviar el mail
        $pdo->commit();

        // 3. ENVÍO DE NOTIFICACIONES POR CORREO
        $mailEnviado = true;
        $mensajeRespuesta = 'Pedido actualizado correctamente.';

        // CASO A: Confirmación de Pago
        if ($seConfirmoPago) {
            if (!isset($items)) {
                $stmtItems = $pdo->prepare("
                    SELECT pi.*, p.nombre as producto_nombre 
                    FROM pedido_items pi
                    JOIN productos p ON pi.producto_id = p.id
                    WHERE pi.pedido_id = ?
                ");
                $stmtItems->execute([$pedidoId]);
                $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
            }

            $filasTabla = '';
            foreach ($items as $item) {
                $subtotal = number_format($item['precio_unitario'] * $item['cantidad'], 2, ',', '.');
                $filasTabla .= "
                    <tr>
                        <td style='padding: 10px; border-bottom: 1px solid #eee;'>{$item['producto_nombre']} (x{$item['cantidad']})</td>
                        <td style='padding: 10px; border-bottom: 1px solid #eee; text-align: right;'>$ {$subtotal}</td>
                    </tr>
                ";
            }

            $totalFormateado = number_format($pedidoActual['total'], 2, ',', '.');
            $asunto = "¡Tu pedido #{$pedidoActual['id']} ha sido confirmado! - Más Tango Con Vos";

            $mensajeHTML = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #e0e0e0; border-radius: 8px; overflow: hidden;'>
                    <div style='background-color: #111827; padding: 20px; text-align: center; color: #ffffff;'>
                        <h1 style='margin: 0; font-size: 22px;'>Más Tango Con Vos</h1>
                    </div>
                    <div style='padding: 24px; color: #374151;'>
                        <h2 style='color: #059669; margin-top: 0;'>¡Pago verificado exitosamente!</h2>
                        <p>Hola <strong>{$pedidoActual['nombre_cliente']}</strong>,</p>
                        <p>Confirmamos la recepción de tu pago. Ya estamos preparando tu pedido <strong>#{$pedidoActual['id']}</strong>.</p>
                        
                        <h3 style='margin-top: 24px; border-bottom: 2px solid #f3f4f6; padding-bottom: 8px;'>Resumen del Pedido</h3>
                        <table style='width: 100%; border-collapse: collapse; margin-top: 10px;'>
                            <thead>
                                <tr style='background-color: #f9fafb; text-align: left; color: #6b7280; font-size: 13px;'>
                                    <th style='padding: 8px;'>Producto</th>
                                    <th style='padding: 8px; text-align: right;'>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                {$filasTabla}
                            </tbody>
                        </table>

                        <p style='text-align: right; font-size: 18px; font-weight: bold; margin-top: 16px;'>
                            Total: $ {$totalFormateado}
                        </p>

                        <div style='background-color: #f9fafb; padding: 12px; border-radius: 6px; margin-top: 20px;'>
                            <p style='margin: 0; font-size: 13px; color: #6b7280;'>
                                <strong>Dirección de entrega:</strong><br>
                                {$pedidoActual['direccion_envio']}
                            </p>
                        </div>
                    </div>
                    <div style='background-color: #f3f4f6; padding: 12px; text-align: center; font-size: 12px; color: #9ca3af;'>
                        Si tenés alguna duda, respondé directamente a este correo.
                    </div>
                </div>
            ";

            $mailEnviado = enviarEmailNotificacion($pedidoActual['email_cliente'], $pedidoActual['nombre_cliente'], $asunto, $mensajeHTML);
            $mensajeRespuesta = $mailEnviado ? 'Pedido confirmado y correo enviado.' : 'Pedido actualizado, pero falló el envío del correo de confirmación.';
        }

        // CASO B: Notificación de Despacho con Código de Seguimiento
        if ($seDespacho) {
            $asunto = "¡Tu pedido #{$pedidoActual['id']} ya está en camino! - Más Tango Con Vos";

            $mensajeHTML = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #e0e0e0; border-radius: 8px; overflow: hidden;'>
                    <div style='background-color: #111827; padding: 20px; text-align: center; color: #ffffff;'>
                        <h1 style='margin: 0; font-size: 22px;'>Más Tango Con Vos</h1>
                    </div>
                    <div style='padding: 24px; color: #374151;'>
                        <h2 style='color: #2563eb; margin-top: 0;'>¡Tu paquete ha sido despachado!</h2>
                        <p>Hola <strong>{$pedidoActual['nombre_cliente']}</strong>,</p>
                        <p>Te avisamos que tu pedido <strong>#{$pedidoActual['id']}</strong> ya se encuentra en Correo Argentino en camino a tu domicilio o sucursal seleccionada.</p>
                        
                        <div style='background-color: #eff6ff; border: 1px dashed #2563eb; padding: 16px; border-radius: 6px; margin: 24px 0; text-align: center;'>
                            <span style='display: block; font-size: 13px; color: #1e40af; font-weight: bold; text-transform: uppercase;'>Código de seguimiento</span>
                            <span style='display: block; font-size: 24px; font-weight: bold; color: #1e3a8a; letter-spacing: 2px; margin-top: 6px;'>{$codigoSeguimiento}</span>
                        </div>

                        <p style='font-size: 14px;'>Podés usar este código en Correo Argentino para conocer el estado actual de la entrega.</p>

                        <div style='background-color: #f9fafb; padding: 12px; border-radius: 6px; margin-top: 20px;'>
                            <p style='margin: 0; font-size: 13px; color: #6b7280;'>
                                <strong>Dirección de destino:</strong><br>
                                {$pedidoActual['direccion_envio']}
                            </p>
                        </div>
                    </div>
                    <div style='background-color: #f3f4f6; padding: 12px; text-align: center; font-size: 12px; color: #9ca3af;'>
                        Si tenés alguna duda, respondé directamente a este correo.
                    </div>
                </div>
            ";

            $mailEnviado = enviarEmailNotificacion($pedidoActual['email_cliente'], $pedidoActual['nombre_cliente'], $asunto, $mensajeHTML);
            $mensajeRespuesta = $mailEnviado ? 'Pedido despachado y correo con código de seguimiento enviado.' : 'Pedido despachado, pero falló el envío del correo.';
        }

        echo json_encode([
            'success' => true, 
            'message' => $mensajeRespuesta
        ]);
        exit;
    }
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}