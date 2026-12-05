<?php
// peluqueria/api/solicitar_turno.php

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido.']);
    exit;
}

require_once __DIR__ . '/../src/conexion.php';
require_once __DIR__ . '/../src/agenda_helper.php';
require_once __DIR__ . '/../src/push_helper.php';

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Datos inválidos.']);
    exit;
}

$nombre   = trim($input['cliente_nombre'] ?? '');
$telefono = trim($input['cliente_telefono'] ?? '');
$fecha    = trim($input['fecha'] ?? '');
$hora     = trim($input['hora'] ?? '');
$duracion = (int) ($input['duracion_min'] ?? 20);
$duracion = in_array($duracion, [20, 60], true) ? $duracion : 20;
$servicio = trim($input['servicio'] ?? ($duracion === 20 ? 'Corte (20 min)' : 'Color / Tratamiento (1 h)'));
$notas    = trim($input['notas'] ?? '');

if ($nombre === '' || $telefono === '' || $fecha === '' || $hora === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Completá nombre, teléfono, día y hora.']);
    exit;
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $hora)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Formato de fecha u hora inválido.']);
    exit;
}

$hoy = date('Y-m-d');
if ($fecha < $hoy) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'No podés pedir un turno para una fecha pasada.']);
    exit;
}

$horaCorta = substr($hora, 0, 5);
$horaNormalizada = $horaCorta . ':00';
$startReq = timeToMinutes($horaCorta);

try {
    // 1. Verificar que entre dentro del horario de atención de ese día
    $infoDia = getOpeningInfoForDate($pdo, $fecha);
    if (!$infoDia['abierto']) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => $infoDia['motivo'] ?: 'El salón está cerrado ese día.']);
        exit;
    }

    $entraEnRango = false;
    foreach ($infoDia['rangos'] as $r) {
        $rStart = timeToMinutes($r['inicio']);
        $rEnd = timeToMinutes($r['fin']);
        if ($startReq >= $rStart && ($startReq + $duracion) <= $rEnd) {
            $entraEnRango = true;
            break;
        }
    }

    if (!$entraEnRango) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => 'Ese horario queda fuera de la franja de atención del salón.']);
        exit;
    }

    // 2. Verificar solapamiento con turnos activos o bloqueos parciales
    $busy = getBusyIntervalsForDate($pdo, $fecha);
    foreach ($busy as $b) {
        if (intervalsOverlap($startReq, $duracion, $b['start'], $b['dur'])) {
            http_response_code(409);
            echo json_encode([
                'ok'    => false,
                'error' => 'Ese horario se superpone con otro turno o bloqueo. Por favor elegí otra hora.'
            ]);
            exit;
        }
    }

    $stmtInsert = $pdo->prepare("
        INSERT INTO pelu_turnos (cliente_nombre, cliente_telefono, servicio, fecha, hora, duracion_min, notas, estado, origen)
        VALUES (:nombre, :telefono, :servicio, :fecha, :hora, :duracion, :notas, 'pendiente', 'web')
    ");
    $stmtInsert->execute([
        ':nombre'   => mb_substr($nombre, 0, 120),
        ':telefono' => mb_substr($telefono, 0, 40),
        ':servicio' => $servicio !== '' ? mb_substr($servicio, 0, 120) : null,
        ':fecha'    => $fecha,
        ':hora'     => $horaNormalizada,
        ':duracion' => $duracion,
        ':notas'    => $notas !== '' ? $notas : null,
    ]);

    $turnoId = (int) $pdo->lastInsertId();

    $fechaFormateada = date('d/m', strtotime($fecha));
    $pushBody = "{$nombre} · {$fechaFormateada} a las {$horaCorta} hs";
    if ($servicio !== '') {
        $pushBody .= " ({$servicio})";
    }
    sendPushToAllAdmins($pdo, 'Nuevo turno desde la web', $pushBody, './');

    echo json_encode([
        'ok'      => true,
        'id'      => $turnoId,
        'mensaje' => 'Solicitud enviada. Anita confirmará tu turno a la brevedad.'
    ]);
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo guardar el turno.']);
}
