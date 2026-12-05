<?php
// peluqueria/src/agenda_helper.php

function timeToMinutes(?string $time): ?int
{
    if ($time === null || $time === '') {
        return null;
    }
    $parts = explode(':', $time);
    if (count($parts) < 2) {
        return null;
    }
    return ((int) $parts[0]) * 60 + (int) $parts[1];
}

function minutesToTime(int $minutes): string
{
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    return sprintf('%02d:%02d', $h, $m);
}

function intervalsOverlap(int $startA, int $durA, int $startB, int $durB): bool
{
    return $startA < ($startB + $durB) && ($startA + $durA) > $startB;
}

function getOpeningInfoForDate(PDO $pdo, string $fecha): array
{
    $diaSemana = (int) date('w', strtotime($fecha));

    // Verificar bloqueo de día completo
    $stmtBloqAll = $pdo->prepare("
        SELECT motivo FROM pelu_bloqueos
        WHERE fecha = :fecha AND todo_el_dia = 1
        LIMIT 1
    ");
    $stmtBloqAll->execute([':fecha' => $fecha]);
    $bloqAll = $stmtBloqAll->fetch();

    if ($bloqAll) {
        return [
            'abierto' => false,
            'motivo'  => $bloqAll['motivo'] ?: 'Día cerrado por bloqueo.',
            'rangos'  => [],
        ];
    }

    $stmtHorario = $pdo->prepare("
        SELECT abierto, manana_inicio, manana_fin, tarde_inicio, tarde_fin
        FROM pelu_horarios
        WHERE dia_semana = :dia
        LIMIT 1
    ");
    $stmtHorario->execute([':dia' => $diaSemana]);
    $row = $stmtHorario->fetch();

    if (!$row || !(int) $row['abierto']) {
        return [
            'abierto' => false,
            'motivo'  => 'El salón permanece cerrado ese día.',
            'rangos'  => [],
        ];
    }

    $rangos = [];
    if ($row['manana_inicio'] && $row['manana_fin']) {
        $rangos[] = [
            'inicio' => substr($row['manana_inicio'], 0, 5),
            'fin'    => substr($row['manana_fin'], 0, 5),
        ];
    }
    if ($row['tarde_inicio'] && $row['tarde_fin']) {
        $rangos[] = [
            'inicio' => substr($row['tarde_inicio'], 0, 5),
            'fin'    => substr($row['tarde_fin'], 0, 5),
        ];
    }

    return [
        'abierto' => count($rangos) > 0,
        'motivo'  => count($rangos) > 0 ? '' : 'Sin horarios configurados.',
        'rangos'  => $rangos,
    ];
}

function getBusyIntervalsForDate(PDO $pdo, string $fecha): array
{
    $busy = [];

    $stmtTurnos = $pdo->prepare("
        SELECT hora, duracion_min
        FROM pelu_turnos
        WHERE fecha = :fecha AND estado IN ('pendiente', 'confirmado')
    ");
    $stmtTurnos->execute([':fecha' => $fecha]);
    foreach ($stmtTurnos->fetchAll() as $t) {
        $start = timeToMinutes($t['hora']);
        $dur = max(1, (int) $t['duracion_min']);
        if ($start !== null) {
            $busy[] = ['start' => $start, 'dur' => $dur];
        }
    }

    $stmtBloq = $pdo->prepare("
        SELECT hora_inicio, hora_fin
        FROM pelu_bloqueos
        WHERE fecha = :fecha AND todo_el_dia = 0 AND hora_inicio IS NOT NULL AND hora_fin IS NOT NULL
    ");
    $stmtBloq->execute([':fecha' => $fecha]);
    foreach ($stmtBloq->fetchAll() as $b) {
        $start = timeToMinutes($b['hora_inicio']);
        $end = timeToMinutes($b['hora_fin']);
        if ($start !== null && $end !== null && $end > $start) {
            $busy[] = ['start' => $start, 'dur' => $end - $start];
        }
    }

    return $busy;
}

function buildSlotsForDate(PDO $pdo, string $fecha, int $duracionReq = 20): array
{
    $info = getOpeningInfoForDate($pdo, $fecha);
    if (!$info['abierto']) {
        return [
            'abierto' => false,
            'motivo'  => $info['motivo'],
            'rangos'  => [],
            'slots'   => [],
        ];
    }

    $busy = getBusyIntervalsForDate($pdo, $fecha);
    $esHoy = ($fecha === date('Y-m-d'));
    $ahoraMins = ((int) date('H')) * 60 + (int) date('i');
    $step = 20;
    $slots = [];

    foreach ($info['rangos'] as $rango) {
        $rStart = timeToMinutes($rango['inicio']);
        $rEnd = timeToMinutes($rango['fin']);
        if ($rStart === null || $rEnd === null) {
            continue;
        }

        for ($m = $rStart; ($m + $duracionReq) <= $rEnd; $m += $step) {
            if ($esHoy && $m <= $ahoraMins) {
                continue;
            }

            $ocupado = false;
            foreach ($busy as $b) {
                if (intervalsOverlap($m, $duracionReq, $b['start'], $b['dur'])) {
                    $ocupado = true;
                    break;
                }
            }

            $slots[] = [
                'hora'       => minutesToTime($m),
                'disponible' => !$ocupado,
            ];
        }
    }

    return [
        'abierto' => true,
        'motivo'  => '',
        'rangos'  => $info['rangos'],
        'slots'   => $slots,
    ];
}
