<?php
// Si instalaste PHPMailer con Composer:
require_once __DIR__ . '/../../vendor/autoload.php';


use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function enviarEmailNotificacion($emailCliente, $nombreCliente, $asunto, $mensajeHTML) {
    $mail = new PHPMailer(true);

    try {
        // --- 1. CONFIGURACIÓN DEL SERVIDOR 
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'pormastango@gmail.com'; // El mail con el que te creaste la cuenta 
        $mail->Password   = 'zgrm ktgy prga zofs';                   // La clave alfanumérica que generaste en el Paso 1
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        // --- 2. REMITENTE Y DESTINATARIO ---
        // En setFrom poné el mail con el que te registraste
        $mail->setFrom('pormastango@gmail.com', 'Más Tango Con Vos');
        $mail->addAddress($emailCliente, $nombreCliente);

        // --- 3. CONTENIDO DEL CORREO ---
        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body    = $mensajeHTML;
        
        // Texto plano opcional para clientes de correo muy viejos
        $mail->AltBody = strip_tags($mensajeHTML);

        $mail->send();
        return true;

    } catch (Exception $e) {
        // En producción podés registrar el error en un archivo log
        error_log("Error al enviar email: {$mail->ErrorInfo}");
        return false;
    }
}