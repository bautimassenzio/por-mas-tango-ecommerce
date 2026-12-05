<?php
// peluqueria/src/conexion.php

date_default_timezone_set('America/Argentina/Buenos_Aires');

$host     = 'localhost';
$db       = 'ana_remeras';
$user     = 'root';
$password = ''; // En XAMPP por defecto viene vacío
$charset  = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $password, $options);
} catch (\PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => false,
        'error' => 'Error al conectar con la base de datos.'
    ]);
    exit;
}
