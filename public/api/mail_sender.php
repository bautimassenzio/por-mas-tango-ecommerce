<?php
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function enviarEmailNotificacion($emailDestino, $nombreDestino, $asunto, $mensajeHTML, $replyToEmail = null, $replyToNombre = '') {
    $mail = new PHPMailer(true);

    try {
        // --- 1. CONFIGURACIÓN DEL SERVIDOR GMAIL ---
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'pormastango@gmail.com'; 
        $mail->Password   = 'zgrm ktgy prga zofs'; 
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        // --- 2. REMITENTE Y DESTINATARIO ---
        $mail->setFrom('pormastango@gmail.com', 'Más Tango Con Vos Web');
        $mail->addAddress($emailDestino, $nombreDestino);

        // Si se pasa un correo de respuesta (el mail del cliente mayorista)
        if ($replyToEmail) {
            $mail->addReplyTo($replyToEmail, $replyToNombre);
        }

        // --- 3. CONTENIDO DEL CORREO ---
        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body    = $mensajeHTML;
        $mail->AltBody = strip_tags($mensajeHTML);

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log("Error al enviar email: {$mail->ErrorInfo}");
        return false;
    }
}