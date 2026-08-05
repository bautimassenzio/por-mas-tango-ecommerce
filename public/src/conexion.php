<?php
// src/conexion.php

$host    = 'localhost';
$db      = 'ana_remeras';
$user    = 'root';
$password = ''; // En XAMPP por defecto viene vacío
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Activa el manejo de excepciones para atrapar errores
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Devuelve los datos como array asociativo por defecto
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Usa las sentencias preparadas nativas de MySQL
];

try {
    $pdo = new PDO($dsn, $user, $password, $options);
} catch (\PDOException $e) {
    // Si falla la conexión, frena la ejecución y te muestra el error
    die("Error al conectar con la base de datos: " . $e->getMessage());
}