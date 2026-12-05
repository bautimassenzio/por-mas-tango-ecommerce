<?php
// peluqueria/src/auth.php

// Token secreto de administración. Podés cambiarlo acá si alguna vez necesitás revocar accesos.
define('PELU_ADMIN_TOKEN', 'tokenana');

function getBearerTokenFromRequest(): string
{
    $header = $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? '';

    if ($header === '' && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (is_array($headers)) {
            foreach ($headers as $key => $value) {
                if (strcasecmp($key, 'Authorization') === 0) {
                    $header = $value;
                    break;
                }
            }
        }
    }

    if (preg_match('/^\s*Bearer\s+(.+)$/i', $header, $matches)) {
        return trim($matches[1]);
    }

    return '';
}

function isAdminAuthenticated(): bool
{
    $provided = getBearerTokenFromRequest();
    if ($provided === '') {
        return false;
    }
    return hash_equals(PELU_ADMIN_TOKEN, $provided);
}

function requireAdminAuth(): void
{
    if (!isAdminAuthenticated()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'    => false,
            'error' => 'No autorizado. Verificá tu clave de acceso.'
        ]);
        exit;
    }
}
