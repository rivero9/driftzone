<?php

use PHPMailer\PHPMailer\{PHPMailer, SMTP, Exception};

class Mailer {
    
    // =======================================================================
    // $asunto
    // =======================================================================

    function sendEmail($email, $asunto, $body){
        require_once "./config/config.php";
        require './phpmailer/src/PHPMailer.php';
        require './phpmailer/src/SMTP.php';
        require './phpmailer/src/Exception.php';

        $mail = new PHPMailer(true);
        
        try {
            //Server settings
            $mail->SMTPDebug = SMTP::DEBUG_OFF;
            $mail->isSMTP();
            $mail->Host = MAIL_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = MAIL_USER;
            $mail->Password = MAIL_PASS;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port = MAIL_PORT;
        
            //Recipients
            $mail->setFrom(MAIL_USER, 'restaurante');
            $mail->addAddress($email);
        
            //Content
            $mail->isHTML(true);
            $mail->Subject = $asunto;
        
            $mail->Body    = utf8_decode($body);        
            $mail->setLanguage('es','../phpmailer/language/phpmailer.lang-es.php');
            return $mail->send() ? true : false;
        } catch (Exception $e) {
            echo "Error al enviar el correo electronico de la compra: {$mail->ErrorInfo}";
            return false;
        }        
    }
}