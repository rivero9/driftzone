<?php

require 'config/config.php';
require 'config/database.php';

$db = new Database();
$con = $db->connect();

$id_transaction = $_GET['key'] ?? null;
$error = "";

if ($id_transaction == null) $error = "Error al realizar la petición";
else {
    $sql = $con->prepare("SELECT count(id) FROM compra WHERE id_transaccion=? AND status=?");
    $sql->execute([$id_transaction, 'COMPLETED']);
    if ($sql->fetchColumn() > 0){
        $sql = $con->prepare("SELECT id, fecha, email, total FROM compra  WHERE id_transaccion=? AND status=? LIMIT 1");
        $sql->execute([$id_transaction, 'COMPLETED']);
        $row = $sql->fetch(PDO::FETCH_ASSOC);

        $id_purchase = $row['id'];
        $total = $row['total'];
        $date = $row['fecha'];

        $sqlDet = $con->prepare("SELECT nombre, precio, cantidad FROM detalle_compra WHERE id_compra=?");
        $sqlDet->execute([$id_purchase]);
    }
    else $error = "Error al leer la factura o la misma no existe";
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta http-equiv="Content-Type" content="text/html;charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Factura</title>
    <meta name="generator" content="">
    <style>
        * {
            font-size: 14px;
            font-weight: 100;
            color: #111;
            font-family: arial;
        }
        .container-facture {
            width: 100%;
            padding: 50px 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .facture {
            width: 90%;
            max-width: 350px;
            background: #fefefe;
            border-radius: 4px;
            padding: 20px 10px;
            border: 1px solid #222;
            position: relative;
            margin: auto;
        }
        .facture_header {
            padding: 0 0 15px;
            border-bottom: 1px dashed #111;
        }
        .facture_header_info-set {
            width: 80%;
            margin: 0 auto 10px;
        }
        .facture_header_info-set_text {
            text-align: center;
            margin: 0;
        }
        .facture_header_info-set_text b {
            font-weight: 800;    
        }
        .facture_header_info-client {
            width: 100%;
            text-align: left;
        }
        .facture_header_info-client_text {
            margin: 0;
        }
        .facture_body {
            padding: 10px 0;
            border-bottom: 1px dashed #111;   
        }
        .facture_body_info {
            width: 100%;
            display: flex;
            flex-direction: row;
            justify-content: space-between;
            align-items: center;
            margin: 0;
            line-height: 0;
            height: 20px;
        }
        .facture_footer {
            margin: 10px 0;
        }
        .facture_footer_total {
            width: 100%;
            display: flex;
            flex-direction: row;
            justify-content: space-between;
        }
        .facture_footer_total_title {
            font-weight: 700;
            font-size: 16px;
            margin: 0;
            display: flex;
            align-items: flex-end;
        }
        .facture_footer_total_content {
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            text-align: right;
        }
        .facture_footer_total_content .usd {
            font-size: 16px;
        }
        .facture_footer_status {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px 0;
        }
        .facture_footer_status_title {
            font-size: 19px;
            font-weight: 800;
            letter-spacing: 1px;
            margin: 0;
        }
        .facture_footer_text {
            position: absolute;
            bottom: 8px;
            right: 8px;
            font-size: 14px;
            font-style: italic;
        }
        .actions {
            margin: 100px auto 0;
            display: flex;
        }
        .btn {
            padding: 5px 17px;
            background: #eee;
            border: 1px solid #333;
            outline: none;
            font-size: 17px;
            margin: 0 20px 0;
            cursor: pointer;
            border-radius: 5px;
            text-decoration: none;
        }
    </style>
</head>
<body>
<section class="container-facture">
    <?php if (strlen($error) > 0){ ?>
    <div class="container_message-error">
        <h3 class="container_message-error_content"><?= $error; ?></h3>
    </div>
    <?php } else { ?>
    <article class="container">
        <div class="facture">
            <div class="facture_header">
                <div class="facture_header_info-set">
                    <p class="facture_header_info-set_text"><b>FACTURA</b></h5>
                    <p class="facture_header_info-set_text"><b>RIF: J-000000000</b></h5>
                    <p class="facture_header_info-set_text">restaurante, S.A.</p>
                    <p class="facture_header_info-set_text">calle 3, las mercedes sector 4, la victoria, aragua</p>
                </div>
                <div class="facture_header_info-client">
                    <h6 class="facture_header_info-client_text">Información del Cliente</h6>
                    <p class="facture_header_info-client_text">Cliente: José Rivero</p>
                    <p class="facture_header_info-client_text">C.I: 31.695.349</p>
                    <p class="facture_header_info-client_text">Teléfono: 04129219793</p>
                    <p class="facture_header_info-client_text">FECHA: <?= $date; ?></p>
                    <p class="facture_header_info-client_text">REF: <?= $id_transaction; ?></p>
                </div>
            </div>
            <div class="facture_body">
                <?php while ($row_det = $sqlDet->fetch(PDO::FETCH_ASSOC)){
                $price = $row_det['precio'];
                $name = utf8_encode($row_det['nombre']);
                $amount = $row_det['cantidad']; ?>
                <div class="facture_body_info">
                    <p class="facture_body_info_content"><?= $name . " x " . $amount; ?></p>
                    <p class="facture_body_info_subtotal"><?= number_format($price, 2, '.', ',') . CURRENCY; ?></p>
                </div>
                <?php } ?>
            </div>
            <div class="facture_footer">
                <div class="facture_footer_total">
                    <p class="facture_footer_total_title">TOTAL:</p>
                    <div class="facture_footer_total_content">
                        <span class="usd"><?= number_format($total, 2, '.', ',') . CURRENCY; ?></span>
                    </div>
                </div>
                <div class="facture_footer_status">
                    <h4 class="facture_footer_status_title">APROVADO</h4>
                </div>
                <span class="facture_footer_text">factura dígital</span>
            </div>
        </div>
    </article>
    <div class="actions">
        <button type="button" id="print" class="btn">imprimir</button>
        <a href="index.php" class="btn">inicio</a>
    </div>
    <?php } ?>
</section>
    <script>
        let container = document.querySelector('.container-facture');
        let actions = document.querySelector('.actions');
        let btnPrint = document.getElementById('print');
        btnPrint.addEventListener('click',()=>{
            container.removeChild(actions);
            print();
            location.reload();
        })
    </script>
</body>
</html>