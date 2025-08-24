<?php

use PHPMailer\PHPMailer\{PHPMailer, SMTP, Exception};

class Mailer {
    
    // Método para enviar correos con una plantilla HTML
    function sendEmailWithTemplate($email, $asunto, $content){

        $template_file = __DIR__ . "/../templates/email_base.html";
        $html_template = file_get_contents($template_file);

        $body = str_replace('{ASUNTO_CORREO}', $asunto, $html_template);
        $body = str_replace('{CONTENIDO_CORREO}', $content, $body);

        return $this->sendEmail($email, $asunto, $body);
    }
    
    function sendEmail($email, $asunto, $body){
        
        require_once __DIR__ . "/../config/config.php";
        require __DIR__ . "/../phpmailer/src/PHPMailer.php";
        require __DIR__ . "/../phpmailer/src/SMTP.php";
        require __DIR__ . "/../phpmailer/src/Exception.php";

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
    
            $mail->CharSet = 'UTF-8';
        
            //Recipients
            $mail->setFrom(MAIL_USER, 'DriftZone');
            $mail->addAddress($email);
    
            //Content
            $mail->isHTML(true);
            $mail->Subject = $asunto;
            $mail->Body    = $body;      
            $mail->setLanguage('es','../phpmailer/language/phpmailer.lang-es.php');
            
            return $mail->send() ? true : false;
        } catch (Exception $e) {
            echo "Error al enviar el correo electronico {$mail->ErrorInfo}";
            return false;
        }       
    }
}

?>