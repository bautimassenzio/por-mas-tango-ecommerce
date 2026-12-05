<?php
// peluqueria/api/push_suscribir.php

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../src/auth.php';
requireAdminAuth();
require_once __DIR__ . '/../src/conexion.php';
$vapid = require __DIR__ . '/../src/vapid_config.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        echo json_encode([
            'ok'        => true,
            'publicKey' => $vapid['publicKey'],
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
        $endpoint = trim($input['endpoint'] ?? '');
        $p256dh   = trim($input['keys']['p256dh'] ?? '');
        $auth     = trim($input['keys']['auth'] ?? '');
        $ua       = mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);

        if ($endpoint === '' || $p256dh === '' || $auth === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Suscripción incompleta.']);
            exit;
        }

        // Evitar duplicados para el mismo dispositivo/endpoint
        $stmtExist = $pdo->prepare("
            SELECT id FROM pelu_push_suscripciones
            WHERE endpoint = :endpoint
            LIMIT 1
        ");
        $stmtExist->execute([':endpoint' => $endpoint]);
        $existing = $stmtExist->fetch();

        if ($existing) {
            $stmtUpd = $pdo->prepare("
                UPDATE pelu_push_suscripciones
                SET p256dh = :p256dh, auth = :auth, user_agent = :ua
                WHERE id = :id
            ");
            $stmtUpd->execute([
                ':p256dh' => $p256dh,
                ':auth'   => $auth,
                ':ua'     => $ua,
                ':id'     => $existing['id'],
            ]);
        } else {
            $stmtIns = $pdo->prepare("
                INSERT INTO pelu_push_suscripciones (endpoint, p256dh, auth, user_agent)
                VALUES (:endpoint, :p256dh, :auth, :ua)
            ");
            $stmtIns->execute([
                ':endpoint' => $endpoint,
                ':p256dh'   => $p256dh,
                ':auth'     => $auth,
                ':ua'       => $ua,
            ]);
        }

        echo json_encode(['ok' => true]);
        exit;
    }

    if ($method === 'DELETE') {
        $endpoint = trim($input['endpoint'] ?? '');
        if ($endpoint !== '') {
            $stmtDel = $pdo->prepare("DELETE FROM pelu_push_suscripciones WHERE endpoint = :endpoint");
            $stmtDel->execute([':endpoint' => $endpoint]);
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido.']);
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error al procesar suscripción.']);
}
