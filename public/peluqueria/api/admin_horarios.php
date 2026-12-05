<?php
// peluqueria/api/admin_horarios.php

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/conexion.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'GET') {
    requireAdminAuth();
}

function normalizeTimeOrNull(?string $val): ?string
{
    $val = trim((string) $val);
    if ($val === '') {
        return null;
    }
    if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $val)) {
        return null;
    }
    return substr($val, 0, 5) . ':00';
}

try {
    if ($method === 'GET') {
        $horarios = $pdo->query("
            SELECT
                dia_semana,
                abierto,
                DATE_FORMAT(manana_inicio, '%H:%i') AS manana_inicio,
                DATE_FORMAT(manana_fin, '%H:%i') AS manana_fin,
                DATE_FORMAT(tarde_inicio, '%H:%i') AS tarde_inicio,
                DATE_FORMAT(tarde_fin, '%H:%i') AS tarde_fin
            FROM pelu_horarios
            ORDER BY dia_semana ASC
        ")->fetchAll();

        $bloqueos = [];
        if (isAdminAuthenticated()) {
            $hoy = date('Y-m-d');
            $stmtBloq = $pdo->prepare("
                SELECT
                    id,
                    fecha,
                    todo_el_dia,
                    DATE_FORMAT(hora_inicio, '%H:%i') AS hora_inicio,
                    DATE_FORMAT(hora_fin, '%H:%i') AS hora_fin,
                    motivo
                FROM pelu_bloqueos
                WHERE fecha >= :hoy
                ORDER BY fecha ASC, hora_inicio ASC
            ");
            $stmtBloq->execute([':hoy' => $hoy]);
            $bloqueos = $stmtBloq->fetchAll();
        }

        echo json_encode([
            'ok'       => true,
            'horarios' => $horarios,
            'bloqueos' => $bloqueos,
        ]);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Datos inválidos.']);
        exit;
    }

    if ($method === 'PUT') {
        $dias = $input['horarios'] ?? [];
        if (!is_array($dias)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Formato de horarios inválido.']);
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO pelu_horarios (dia_semana, abierto, manana_inicio, manana_fin, tarde_inicio, tarde_fin)
            VALUES (:dia, :abierto, :mi, :mf, :ti, :tf)
            ON DUPLICATE KEY UPDATE
                abierto = VALUES(abierto),
                manana_inicio = VALUES(manana_inicio),
                manana_fin = VALUES(manana_fin),
                tarde_inicio = VALUES(tarde_inicio),
                tarde_fin = VALUES(tarde_fin)
        ");

        foreach ($dias as $d) {
            $dia = (int) ($d['dia_semana'] ?? -1);
            if ($dia < 0 || $dia > 6) {
                continue;
            }
            $abierto = !empty($d['abierto']) ? 1 : 0;
            $mi = $abierto ? normalizeTimeOrNull($d['manana_inicio'] ?? null) : null;
            $mf = $abierto ? normalizeTimeOrNull($d['manana_fin'] ?? null) : null;
            $ti = $abierto ? normalizeTimeOrNull($d['tarde_inicio'] ?? null) : null;
            $tf = $abierto ? normalizeTimeOrNull($d['tarde_fin'] ?? null) : null;

            $stmt->execute([
                ':dia'     => $dia,
                ':abierto' => $abierto,
                ':mi'      => ($mi && $mf) ? $mi : null,
                ':mf'      => ($mi && $mf) ? $mf : null,
                ':ti'      => ($ti && $tf) ? $ti : null,
                ':tf'      => ($ti && $tf) ? $tf : null,
            ]);
        }

        echo json_encode(['ok' => true]);
        exit;
    }

    if ($method === 'POST') {
        $fecha = trim($input['fecha'] ?? '');
        $todoElDia = !empty($input['todo_el_dia']) ? 1 : 0;
        $hi = $todoElDia ? null : normalizeTimeOrNull($input['hora_inicio'] ?? null);
        $hf = $todoElDia ? null : normalizeTimeOrNull($input['hora_fin'] ?? null);
        $motivo = trim($input['motivo'] ?? '');

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Fecha inválida.']);
            exit;
        }

        if (!$todoElDia && (!$hi || !$hf || $hf <= $hi)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Indicá una hora de inicio y fin válida.']);
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO pelu_bloqueos (fecha, todo_el_dia, hora_inicio, hora_fin, motivo)
            VALUES (:fecha, :todo, :hi, :hf, :motivo)
        ");
        $stmt->execute([
            ':fecha'  => $fecha,
            ':todo'   => $todoElDia,
            ':hi'     => $hi,
            ':hf'     => $hf,
            ':motivo' => $motivo !== '' ? mb_substr($motivo, 0, 140) : null,
        ]);

        echo json_encode([
            'ok' => true,
            'id' => (int) $pdo->lastInsertId(),
        ]);
        exit;
    }

    if ($method === 'DELETE') {
        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'ID inválido.']);
            exit;
        }

        $stmt = $pdo->prepare("DELETE FROM pelu_bloqueos WHERE id = :id");
        $stmt->execute([':id' => $id]);

        echo json_encode(['ok' => true]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido.']);
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error interno al gestionar horarios.']);
}
