<?php

require '../../config/config.php';
require '../../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['es_admin'] != 1) {
    header("Location: ../../index.php");
    exit;
}

$db = new Database();
$con = $db->connect();

if (!isset($_POST['token']) || !isset($_SESSION['token']) || $_POST['token'] !== $_SESSION['token']) {
    $_SESSION['msg'] = 'Error de seguridad: Token CSRF inválido.';
    header("Location: ../orders.php");
    exit;
}

unset($_SESSION['token']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    $user_id = $_POST['user_id'] ?? null;

    if ($action === 'update_status') {
        $order_id = $_POST['order_id'] ?? '';
        $status = $_POST['status'] ?? null;

        if (!empty($order_id) && $status != null && $order_id != null) {
            $allowed_status = ['Pendiente', 'Enviado', 'Entregado', 'Cancelado'];
            if (in_array($status, $allowed_status)) {
                $sql = "UPDATE compra SET estado_pedido = ? WHERE id = ?";
                $stmt = $con->prepare($sql);

                if ($stmt->execute([$status, $order_id])) {
                    $_SESSION['msg'] = 'Estado del pedido actualizado con éxito.';

                    $sql = "SELECT  u.email,  u.usuario,  c.nombres,  co.id_transaccion FROM  usuarios u INNER JOIN  clientes c ON u.id = c.id_usuario INNER JOIN  compra co ON u.id = co.id_usuario WHERE   u.id = ?  LIMIT 1";
                    $stmt = $con->prepare($sql);
                    $stmt->execute([$user_id]);
                    $result = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($result) {

                        require "../../lessons/mailer.php";
                        $mailer = new Mailer();

                        $email = $result['email'];
                        $user = $result['usuario'];
                        $client_name = $result['nombres'];
                        $id_transaccion = $result['id_transaccion'];

                        $asunto = "Actualización de tu pedido #" . $id_transaccion . " - " . SITE_NAME;
                        $order_url = getView("$user/compras");

                        $content = '<h4>¡Hola, ' . htmlspecialchars($client_name) . '!</h4>';
                        $content .= '<p>Nos gustaría informarte sobre el estado de tu pedido #' . htmlspecialchars($id_transaccion) . ' en <b>' . SITE_NAME . '</b>.</p>';
                        $content .= '<p>El estado actual de tu pedido es: <b>' . htmlspecialchars($status) . '</b>.</p>';
                        $content .= '<p>Para ver el seguimiento detallado y más información de tu compra, haz clic en el siguiente botón:</p>';
                        $content .= '<p style="text-align: center;"><a href="' . htmlspecialchars($order_url) . '" class="button">Ver mi pedido</a></p>';
                        $content .= '<p>Gracias por tu confianza y preferencia.</p>';
                        $content .= '<p>Atentamente,</p>';
                        $content .= '<p>El equipo de ' . SITE_NAME . '</p>';

                        if ($mailer->sendEmailWithTemplate($email, $asunto, $content)) {
                            $_SESSION['msg'] .= ' - Correo de actualización de pedido enviado al cliente.';
                        } else {
                            $_SESSION['msg'] .= ' - No se puedo enviar el correo de actualización de pedido al cliente.';
                        }
                    } 
                    else {
                        $_SESSION['msg'] .= " - No se encontro el usuario con id: #$user_id para enviarle un correo de notificacion.";
                    }
                } else {
                    $_SESSION['msg'] = 'Error al actualizar el estado del pedido.';
                }
            } else {
                $_SESSION['msg'] = 'Estado inválido.';
            }
        } else {
            $_SESSION['msg'] = 'Datos incompletos para actualizar el estado.';
        }
    }
}

header("Location: ../order_details.php?id=" . $_POST['order_id']);
exit;
