<?php
// peluqueria/api/admin_turnos.php

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../src/auth.php';
requireAdminAuth();
require_once __DIR__ . '/../src/conexion.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $filtro = $_GET['filtro'] ?? 'hoy';
        $fechaParam = $_GET['fecha'] ?? '';
        $mesParam = $_GET['mes'] ?? '';

        $hoy = date('Y-m-d');
        $manana = date('Y-m-d', strtotime('+1 day'));

        $stmtProximos = $pdo->prepare("
            SELECT COUNT(*) FROM pelu_turnos
            WHERE fecha >= :hoy AND estado IN ('pendiente', 'confirmado')
        ");
        $stmtProximos->execute([':hoy' => $hoy]);
        $kpiProximos = (int) $stmtProximos->fetchColumn();

        $kpiPendientes = (int) $pdo->query("
            SELECT COUNT(*) FROM pelu_turnos
            WHERE estado = 'pendiente'
        ")->fetchColumn();

        $where = '1=1';
        $params = [];

        if ($filtro === 'hoy') {
            $where = 'fecha = :fecha';
            $params[':fecha'] = $hoy;
        } elseif ($filtro === 'manana') {
            $where = 'fecha = :fecha';
            $params[':fecha'] = $manana;
        } elseif ($filtro === 'web') {
            $where = "estado = 'pendiente'";
        } elseif ($filtro === 'fecha' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaParam)) {
            $where = 'fecha = :fecha';
            $params[':fecha'] = $fechaParam;
        } elseif ($filtro === 'mes' && preg_match('/^\d{4}-\d{2}$/', $mesParam)) {
            $inicioMes = $mesParam . '-01';
            $finMes = date('Y-m-t', strtotime($inicioMes));
            $where = 'fecha BETWEEN :inicio AND :fin';
            $params[':inicio'] = $inicioMes;
            $params[':fin'] = $finMes;
        }

        $stmtList = $pdo->prepare("
            SELECT
                id,
                cliente_nombre,
                cliente_telefono,
                servicio,
                fecha,
                DATE_FORMAT(hora, '%H:%i') AS hora,
                duracion_min,
                notas,
                estado,
                origen
            FROM pelu_turnos
            WHERE $where
            ORDER BY fecha ASC, hora ASC
        ");
        $stmtList->execute($params);

        echo json_encode([
            'ok'     => true,
            'turnos' => $stmtList->fetchAll(),
            'kpis'   => [
                'proximos'       => $kpiProximos,
                'pendientes_web' => $kpiPendientes,
            ],
        ]);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Datos inválidos.']);
        exit;
    }

    if ($method === 'POST') {
        $nombre   = trim($input['cliente_nombre'] ?? '');
        $telefono = trim($input['cliente_telefono'] ?? '');
        $fecha    = trim($input['fecha'] ?? '');
        $hora     = trim($input['hora'] ?? '');
        $duracion = (int) ($input['duracion_min'] ?? 20);
        if ($duracion < 10 || $duracion > 240) {
            $duracion = 20;
        }

        if ($nombre === '' || $telefono === '' || $fecha === '' || $hora === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Completá fecha, hora, nombre y teléfono.']);
            exit;
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $hora)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Fecha u hora con formato inválido.']);
            exit;
        }

        $horaNormalizada = substr($hora, 0, 5) . ':00';

        $stmt = $pdo->prepare("
            INSERT INTO pelu_turnos (cliente_nombre, cliente_telefono, fecha, hora, duracion_min, estado, origen)
            VALUES (:nombre, :telefono, :fecha, :hora, :duracion, 'confirmado', 'manual')
        ");
        $stmt->execute([
            ':nombre'   => mb_substr($nombre, 0, 120),
            ':telefono' => mb_substr($telefono, 0, 40),
            ':fecha'    => $fecha,
            ':hora'     => $horaNormalizada,
            ':duracion' => $duracion,
        ]);

        echo json_encode([
            'ok' => true,
            'id' => (int) $pdo->lastInsertId(),
        ]);
        exit;
    }

    if ($method === 'PATCH') {
        $id = (int) ($input['id'] ?? 0);
        $estado = $input['estado'] ?? '';
        $permitidos = ['confirmado', 'atendido', 'cancelado'];

        if ($id <= 0 || !in_array($estado, $permitidos, true)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Parámetros inválidos.']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE pelu_turnos SET estado = :estado WHERE id = :id");
        $stmt->execute([
            ':estado' => $estado,
            ':id'     => $id,
        ]);

        echo json_encode(['ok' => true]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido.']);
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error interno al procesar turnos.']);
}
