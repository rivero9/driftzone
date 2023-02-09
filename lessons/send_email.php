<?php

use PHPMailer\PHPMailer\{PHPMailer, SMTP, Exception};

require '../phpmailer/src/PHPMailer.php';
require '../phpmailer/src/SMTP.php';
require '../phpmailer/src/Exception.php';

$mail = new PHPMailer(true);

try {
    //Server settings
    $mail->SMTPDebug = SMTP::DEBUG_OFF;
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'riveoj47@gmail.com';
    $mail->Password   = 'rcyjhoxvcmhbyzir';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port       = 465;

    //Recipients
    $mail->setFrom('riveoj47@gmail.com', 'restaurante');
    $mail->addAddress('riveroviloria2@gmail.com', 'Joe User');

    //Content
    $mail->isHTML(true);
    $mail->Subject = 'Detalles de su compra';

    $body = '<h4>Gracias por su compra</h4>';
    $body .= '
        <p>Su compra a sido aprobada por un monto de <b> ' . number_format($total, 2, ".", ",") . CURRENCY . '</b></p><br>
        <p>REF: <b>' . $id_transaction . '</b></p><br>
        <a href="#">ver factura</a>
    ';

    $mail->Body    = utf8_decode($body);
    $mail->AltBody = 'Le enviamos los detalles de su compra';

    $mail->setLanguage('es','../phpmailer/language/phpmailer.lang-es.php');

    $mail->send();
} catch (Exception $e) {
    echo "Error al enviar el correo electronico de la compra: {$mail->ErrorInfo}";
}

?>