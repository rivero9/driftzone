<?php

require '../config/config.php';
require '../config/database.php';
$db = new Database();
$con = $db->connect();

$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (is_array($data)){
    $id_transaction = $data['details']['id'];
    $total = $data['details']['purchase_units'][0]['amount']['value'];
    $status = $data['details']['status'];
    $date = $data['details']['update_time'];
    $new_date = date('d-m-Y H:i:s', strtotime($date));
    $email = $data['details']['payer']['email_address'];
    $client_id = $data['details']['payer']['payer_id'];

    $sql = $con->prepare("INSERT INTO compra (id_transaccion, fecha, status, email, id_cliente, total) VALUES (?,?,?,?,?,?)");
    $sql->execute([$id_transaction, $new_date, $status, $email, $client_id, $total]);
    $id = $con->lastInsertId();

    if ($id > 0){
        $products = $_SESSION['cart']['products'] ?? null;
        if ($products != null){
            foreach ($products as $key => $amount){
                $sql = $con->prepare("SELECT id, nameP, price FROM menu WHERE id=? AND active=1 ORDER BY price DESC");
                $sql->execute([$key]);
                $row_prod = $sql->fetch(PDO::FETCH_ASSOC);

                $sql_insert = $con->prepare("INSERT INTO detalle_compra (id_compra, id_producto, nombre, precio, cantidad) VALUES (?,?,?,?,?)");
                $sql_insert->execute([$id, $key, $row_prod['nameP'], $row_prod['price'], $amount]);
            }
            require "mailer.php";
            $mailer = new Mailer();

            $email = "riveroviloria2@gmail.com";
            $url = SITE_URL . "/complete.php?key=" . $id_transaction;
            $asunto = "Detalles de su compra - deliveryApp";
            $body = '<h4>Gracias por su compra</h4>';
            $body .= "
            <p>Su compra a sido aprobada por un monto de <b> " . number_format($total, 2, ".", ",") . CURRENCY . "</b></p><br>
            <p>REF: <b>" . $id_transaction . "</b></p><br>
            <a href='$url'>ver factura</a>";

            $mailer->sendEmail($email, $asunto, $body);
            unset($_SESSION['cart']);
        }
    }
}

?>