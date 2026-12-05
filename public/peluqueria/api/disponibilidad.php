<?php
// peluqueria/api/disponibilidad.php

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../src/conexion.php';
require_once __DIR__ . '/../src/agenda_helper.php';

$fecha = $_GET['fecha'] ?? date('Y-m-d');
$duracion = (int) ($_GET['duracion'] ?? 20);
$duracion = in_array($duracion, [20, 60], true) ? $duracion : 20;

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Fecha inválida.']);
    exit;
}

if ($fecha < date('Y-m-d')) {
    echo json_encode([
        'ok'      => true,
        'abierto' => false,
        'motivo'  => 'No se pueden consultar fechas pasadas.',
        'rangos'  => [],
        'slots'   => [],
    ]);
    exit;
}

try {
    $resultado = buildSlotsForDate($pdo, $fecha, $duracion);
    echo json_encode(array_merge(['ok' => true], $resultado));
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error al consultar disponibilidad.']);
}
