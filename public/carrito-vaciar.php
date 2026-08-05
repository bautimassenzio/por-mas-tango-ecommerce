<?php
// public/carrito-vaciar.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

unset($_SESSION['carrito']);
header("Location: carrito.php");
exit;