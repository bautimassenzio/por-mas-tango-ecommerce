<?php
// api/pedidos_mayorista.php
header('Content-Type: application/json');
require_once __DIR__ . '/../src/auth_check.php';
require_once __DIR__ . '/../src/conexion.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    // ==========================================================
    // GET: Consulta individual o listado general
    // ==========================================================
    if ($method === 'GET') {
        $id = $_GET['id'] ?? null;

        if ($id) {
            $stmt = $pdo->prepare("SELECT * FROM pedidos_mayoristas WHERE id = ?");
            $stmt->execute([$id]);
            $pedido = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$pedido) {
                echo json_encode(['success' => false, 'error' => 'Pedido mayorista no encontrado.']);
                exit;
            }

            echo json_encode(['success' => true, 'data' => $pedido]);
            exit;
        }

        // Listado General con Paginación y Filtros
        $estado = $_GET['estado'] ?? null;
        $desde  = $_GET['desde'] ?? null;
        $hasta  = $_GET['hasta'] ?? null;

        $pagina = isset($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1;
        $limite = isset($_GET['limite']) ? max(1, (int)$_GET['limite']) : 10;
        $offset = ($pagina - 1) * $limite;

        $whereSql = " WHERE 1=1";
        $params   = [];

        if ($estado) {
            $whereSql .= " AND estado = ?";
            $params[]  = strtolower($estado);
        }

        if ($desde && $hasta) {
            $whereSql .= " AND DATE(fecha_creacion) BETWEEN ? AND ?";
            $params[]  = $desde;
            $params[]  = $hasta;
        } elseif ($desde) {
            $whereSql .= " AND DATE(fecha_creacion) >= ?";
            $params[]  = $desde;
        } elseif ($hasta) {
            $whereSql .= " AND DATE(fecha_creacion) <= ?";
            $params[]  = $hasta;
        }

        $sqlTotal  = "SELECT COUNT(*) FROM pedidos_mayoristas" . $whereSql;
        $stmtTotal = $pdo->prepare($sqlTotal);
        $stmtTotal->execute($params);

        $totalRegistros = (int)$stmtTotal->fetchColumn();
        $totalPaginas   = (int)ceil($totalRegistros / $limite);

        $sqlData = "SELECT * FROM pedidos_mayoristas" . $whereSql . " ORDER BY fecha_creacion DESC LIMIT ? OFFSET ?";
        $stmt    = $pdo->prepare($sqlData);

        $idx = 1;
        foreach ($params as $param) {
            $stmt->bindValue($idx++, $param);
        }

        $stmt->bindValue($idx++, $limite, PDO::PARAM_INT);
        $stmt->bindValue($idx++, $offset, PDO::PARAM_INT);

        $stmt->execute();
        $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success'    => true,
            'data'       => $pedidos,
            'paginacion' => [
                'total_registros' => $totalRegistros,
                'total_paginas'   => $totalPaginas,
                'pagina_actual'   => $pagina,
                'limite'          => $limite
            ]
        ]);
        exit;
    }

    // ==========================================================
    // PUT: Actualización de estado
    // ==========================================================
    if ($method === 'PUT') {
        // Leemos el payload JSON enviado en la petición PUT
        $input = json_decode(file_get_contents('php://input'), true);

        $id     = $input['id'] ?? null;
        $estado = $input['estado'] ?? 'contactado'; // Valor por defecto si abre el modal

        if (!$id) {
            echo json_encode(['success' => false, 'error' => 'Falta el ID del pedido.']);
            exit;
        }

        // Estados permitidos según la columna enum
        $estadosPermitidos = ['pendiente', 'contactado', 'finalizado'];
        if (!in_array($estado, $estadosPermitidos)) {
            echo json_encode(['success' => false, 'error' => 'Estado no válido.']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE pedidos_mayoristas SET estado = ? WHERE id = ?");
        $stmt->execute([$estado, $id]);

        echo json_encode([
            'success' => true,
            'message' => "Estado actualizado a '{$estado}' correctamente."
        ]);
        exit;
    }

    // Método no permitido
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método HTTP no permitido.']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}