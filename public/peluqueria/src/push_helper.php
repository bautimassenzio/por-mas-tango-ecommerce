<?php
// peluqueria/src/push_helper.php

use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

function sendPushToAllAdmins(PDO $pdo, string $title, string $body, string $url = './'): array
{
    $result = [
        'ok'      => false,
        'sent'    => 0,
        'failed'  => 0,
        'errors'  => [],
        'total'   => 0,
    ];

    $autoload = __DIR__ . '/../../vendor/autoload.php';
    if (!file_exists($autoload)) {
        $result['errors'][] = 'No se encontró vendor/autoload.php en ' . $autoload;
        return $result;
    }

    require_once $autoload;
    $vapid = require __DIR__ . '/vapid_config.php';

    try {
        $suscripciones = $pdo->query("
            SELECT id, endpoint, p256dh, auth
            FROM pelu_push_suscripciones
        ")->fetchAll();

        $result['total'] = count($suscripciones);
        if ($result['total'] === 0) {
            $result['errors'][] = 'No hay suscripciones registradas en pelu_push_suscripciones.';
            return $result;
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject'    => $vapid['subject'],
                'publicKey'  => $vapid['publicKey'],
                'privateKey' => $vapid['privateKey'],
            ],
        ]);

        $payload = json_encode([
            'title' => $title,
            'body'  => $body,
            'url'   => $url,
        ]);

        $endpointToId = [];
        foreach ($suscripciones as $row) {
            $endpointToId[$row['endpoint']] = (int) $row['id'];
            $sub = Subscription::create([
                'endpoint'  => $row['endpoint'],
                'publicKey' => $row['p256dh'],
                'authToken' => $row['auth'],
            ]);
            $webPush->queueNotification($sub, $payload);
        }

        $stmtDelete = $pdo->prepare("DELETE FROM pelu_push_suscripciones WHERE id = :id");

        foreach ($webPush->flush() as $report) {
            $endpoint = $report->getEndpoint();
            if ($report->isSuccess()) {
                $result['sent']++;
            } else {
                $result['failed']++;
                $result['errors'][] = [
                    'endpoint' => substr($endpoint, 0, 60) . '...',
                    'reason'   => $report->getReason(),
                    'expired'  => $report->isSubscriptionExpired(),
                ];
                if ($report->isSubscriptionExpired() && isset($endpointToId[$endpoint])) {
                    $stmtDelete->execute([':id' => $endpointToId[$endpoint]]);
                }
            }
        }

        $result['ok'] = $result['sent'] > 0;
        return $result;
    } catch (\Throwable $e) {
        $result['errors'][] = $e->getMessage();
        return $result;
    }
}
