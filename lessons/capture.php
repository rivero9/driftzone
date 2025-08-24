<?php

require '../config/config.php';
require '../config/database.php';

$db = new Database();
$con = $db->connect();

$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (is_array($data)) {
    // Validar el token CSRF para el carrito
    if (!isset($data['token']) || !isset($_SESSION['token_cart']) || $data['token'] != $_SESSION['token_cart']) {
        $response = ['ok' => false, 'error' => 'Token de seguridad inválido.'];
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }

    $user_id = $_SESSION['user_id'] ?? null;

    if ($user_id == null) {
        $response = ['ok' => false, 'error' => 'No se encontró el ID del cliente en la sesión.'];
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }

    // Obtener el email del cliente y verificar su estado activo.
    $sqlClient = $con->prepare("SELECT  u.email,  u.usuario,  c.nombres FROM  usuarios u INNER JOIN  clientes c ON u.id = c.id_usuario WHERE u.id = ? AND activo=1  LIMIT 1");
    $sqlClient->execute([$user_id]);
    $rowClient = $sqlClient->fetch(PDO::FETCH_ASSOC);

    if ($rowClient === false) {
        $response = ['ok' => false, 'error' => 'Cliente no encontrado o cuenta inactiva.'];
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }

    $email = $rowClient['email'];

    $id_transaction = $data['details']['id'];
    $total = $data['details']['purchase_units'][0]['amount']['value'];
    $status = $data['details']['status'];
    $date = $data['details']['update_time'];
    $new_date = date('Y-m-d H:i:s', strtotime($date));
    $mrw_sucursal_id = $data['mrw_sucursal_id'];

    // Guardar la compra en la tabla 'compra'
    $promo = isset($_SESSION['applied_coupon']) ? $_SESSION['applied_coupon']['id'] : null;
    $sqlBuy = $con->prepare("INSERT INTO compra (id_transaccion, fecha, status, email, id_usuario, total, promocion_id, medio_de_pago, mrw_sucursal_id) VALUES (?,?,?,?,?,?,?,?,?)");
    $sqlBuy->execute([$id_transaction, $new_date, $status, $email, $user_id, $total, $promo, 'paypal', $mrw_sucursal_id]);
    $id_compra = $con->lastInsertId();

    if ($id_compra > 0) {
        $products = $_SESSION['cart']['products'] ?? null;
        unset($_SESSION['cart']);
        unset($_SESSION['applied_coupon']);

        if ($products != null) {
            foreach ($products as $key => $amount) {
                // Obtener datos del producto para guardarlos en detalle_compra
                $sqlProd = $con->prepare("SELECT id, nombre, precio FROM productos WHERE id=? AND activo=1");
                $sqlProd->execute([$key]);
                $rowProd = $sqlProd->fetch(PDO::FETCH_ASSOC);

                if ($rowProd !== false) {
                    $sqlupdateProd = $con->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
                    $sqlupdateProd->execute([$amount, $key]);
                    // Insertar los detalles del producto comprado
                    $sqlDetail = $con->prepare("INSERT INTO detalle_compra (id_compra, id_producto, nombre, precio, cantidad) VALUES (?,?,?,?,?)");
                    $sqlDetail->execute([$id_compra, $key, $rowProd['nombre'], $rowProd['precio'], $amount]);
                }
            }

            // sumar usos al cupon utilizado
            if (isset($_SESSION['applied_coupon']) && $_SESSION['applied_coupon']['codigo'] !== NULL) {
                $coupon_id = $_SESSION['applied_coupon']['id'];

                $update_promo = $con->prepare("UPDATE promociones SET usos = usos + 1 WHERE id = ?");
                $update_promo->execute([$coupon_id]);
            }

            // Enviar correo de confirmación
            require "mailer.php";
            $mailer = new Mailer();

            $asunto = "¡Gracias por tu compra, " . htmlspecialchars($rowClient['nombres']) . "! - Pedido #" . htmlspecialchars($id_transaction) . " - " . SITE_NAME;
            $url = getView($rowClient['usuario'] . "/compras/" . $id_transaction);

            // 1. Iniciar el contenido del correo
            $content = '<h4>¡Hola, ' . htmlspecialchars($rowClient['nombres']) . '!</h4>';
            $content .= '<p>Gracias por comprar en <b>' . SITE_NAME . '</b>. Hemos recibido tu pedido exitosamente.</p>';
            $content .= '<p>Este correo es tu recibo. Te notificaremos cuando tu pedido sea procesado y enviado.</p>';

            // 2. Sección de resumen del pedido
            $content .= '<h3>Resumen de tu pedido</h3>';
            $content .= '<p><b>Número de pedido:</b> #' . htmlspecialchars($id_transaction) . '</p>';
            $content .= '<p><b>Total de la compra:</b> ' . number_format($total, 2, '.', ',') . CURRENCY . '</p>';

            $content .= '<h4 style="margin-top: 20px;">Productos comprados:</h4>';
            $content .= '<ul style="list-style: none; padding: 0;">';
            foreach ($products as $key => $amount) {
                $sqlProd = $con->prepare("SELECT nombre FROM productos WHERE id=? AND activo=1");
                $sqlProd->execute([$key]);
                $rowProd = $sqlProd->fetch(PDO::FETCH_ASSOC);

                if ($rowProd) {
                    $content .= '<li style="margin-bottom: 5px;">' . htmlspecialchars($amount) . ' x ' . htmlspecialchars($rowProd['nombre']) . '</li>';
                }
            }
            $content .= '</ul>';

            // 4. Llamado a la acción para ver detalles
            $content .= '<p style="margin-top: 20px;">Para ver el estado de tu pedido y los detalles completos, haz clic en el siguiente botón:</p>';
            $content .= '<p style="text-align: center;"><a href="' . htmlspecialchars($url) . '" class="button">Ver detalles de la compra</a></p>';

            // 5. Cierre profesional
            $content .= '<p>Si tienes alguna pregunta, no dudes en responder a este correo.</p>';
            $content .= '<p>Atentamente,<br>El equipo de ' . SITE_NAME . '</p>';

            if ($mailer->sendEmailWithTemplate($email, $asunto, $content))  {
                $response = ['ok' => true, 'redirectUrl' => $url];
            } else {
                $response = ['ok' => false, 'error' => 'Error al enviar el correo.'];
            }
        } else {
            $response = ['ok' => false, 'error' => 'El carrito está vacío.'];
        }
    } else {
        $response = ['ok' => false, 'error' => 'Error al guardar la compra.'];
    }
} else {
    $response = ['ok' => false, 'error' => 'Datos no válidos.'];
}

header('Content-Type: application/json');
echo json_encode($response);