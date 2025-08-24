<?php

require 'config/config.php';
require 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . getView('iniciar-sesion'));
    exit;
}

// verificar el nombre de usuario
$username = $_GET['username'] ?? '';
$current_username_session = $_SESSION['user_name'] ?? '';

if ($username != $current_username_session) {
    header("Location: " . getView('404'));
    exit;
}

$transaction = $_GET['key'] ?? null;

if ($transaction == null) {
    header("Location: " . getView(''));
    exit;
}

$db = new Database();
$con = $db->connect();

$sqlBuy = $con->prepare("SELECT id, id_transaccion, fecha, total, medio_de_pago, estado_pedido, promocion_id, mrw_sucursal_id FROM compra WHERE id_transaccion=? LIMIT 1");
$sqlBuy->execute([$transaction]);
$order = $sqlBuy->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header("Location: " . getView($username . '/compras'));
    exit;
}

$date = new DateTime($order['fecha']);
$date = $date->format("d-m-Y H:i:s");

// Modificación clave: Obtener todos los detalles de la compra en un array
$sqlDetails = $con->prepare("SELECT id, nombre, precio, cantidad FROM detalle_compra WHERE id_compra=?");
$sqlDetails->execute([$order['id']]);
$details = $sqlDetails->fetchAll(PDO::FETCH_ASSOC);

$promo_id = $order['promocion_id'];
$context_promo = "";

if ($promo_id !== null) {
    $sql = "SELECT codigo, tipo_descuento, valor, categoria_id, producto_id FROM promociones WHERE id = ? LIMIT 1";
    $stmt = $con->prepare($sql);
    $stmt->execute([$promo_id]);
    $coupon_promo = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($coupon_promo) {
        $promo_name = $coupon_promo['codigo'];
        $promo_category = $coupon_promo['categoria_id'] !== null ? getCategoryPromo($coupon_promo['categoria_id'], $con) : false;
        $promo_product = $coupon_promo['producto_id'] !== null ? getProductPromo($coupon_promo['producto_id'], $con) : false;

        if ($promo_name !== null) {
            $context_promo .= "Se utilizó el código de promoción <b>" . htmlspecialchars($promo_name) . "</b> para esta compra ";
            if ($promo_category) $context_promo .= "en la categoría <b>" . htmlspecialchars($promo_category['nombre']) . "</b>";
            else if ($promo_product) $context_promo .= "en el producto <b>" . htmlspecialchars($promo_product['nombre']) . "</b>";
        } else {
            $context_promo .= "Se utilizó una promoción automática para esta compra ";
            if ($promo_category) $context_promo .= "en la categoría <b>" . htmlspecialchars($promo_category['nombre']) . "</b>";
            else if ($promo_product) $context_promo .= "en el producto <b>" . htmlspecialchars($promo_product['nombre']) . "</b>";
        }

        if ($coupon_promo['tipo_descuento'] == 'porcentaje') {
            $context_promo .= " con un descuento del " . htmlspecialchars($coupon_promo['valor']) . "%";
        } else {
            $context_promo .= " con un descuento de " . CURRENCY . htmlspecialchars(number_format($coupon_promo['valor'], 2));
        }
    }
}

function getCategoryPromo($id, $con)
{
    $sql = "SELECT nombre FROM categorias WHERE id = ? LIMIT 1";
    $stmt = $con->prepare($sql);
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getProductPromo($id, $con)
{
    $sql = "SELECT nombre FROM productos WHERE id = ? LIMIT 1";
    $stmt = $con->prepare($sql);
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

$address_id = $order['mrw_sucursal_id'] ?? 0;
$mailing_address = '';

if ($address_id > 0) {
    $sql = "SELECT ciudad, direccion FROM mrw_sucursales WHERE id = ? LIMIT 1";
    $stmt = $con->prepare($sql);
    $stmt->execute([$address_id]);
    $address = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($address) {
        $mailing_address = $address['ciudad'] . " - " . $address['direccion'];
    }
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="utf-8">
    <title>Detalles de compra - <?= SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL; ?>/styles/basic.css">
    <link id="u-theme-google-font" rel="stylesheet" href="https://fonts.googleapis.com/css?family=Raleway:100,100i,200,200i,300,300i,400,400i,500,500i,600,600i,700,700i,800,800i,900,900i|Open+Sans:300,300i,400,400i,500,500i,600,600i,700,700i,800,800i">
</head>

<body class="bg-gray-950 text-gray-100">
    <?php include "templates/header.php"; ?>
    <main class="container mx-auto px-4 py-20 pt-40">
        <h2 class="text-5xl font-bold text-center mb-12 header-title">Detalles de tu compra</h2>
        <div class="lg:flex lg:justify-center lg:gap-8">
            <div class="bg-gray-900 rounded-lg p-6 shadow-lg lg:w-1/2 mb-8 lg:mb-0">
                <h3 class="text-2xl font-bold mb-4 header-title">Resumen de la Orden</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm md:text-base">
                    <p><b class="text-gray-400">Referencia:</b> <span class="text-gray-200"><?= htmlspecialchars($order['id_transaccion']); ?></span></p>
                    <p><b class="text-gray-400">Fecha:</b> <span class="text-gray-200"><?= htmlspecialchars($date); ?></span></p>
                    <p><b class="text-gray-400">Total:</b> <span class="text-gray-200"><?= number_format($order['total'], 2, '.', ',') . CURRENCY; ?></span></p>
                    <p><b class="text-gray-400">Medio de pago:</b> <span class="text-gray-200"><?= htmlspecialchars($order['medio_de_pago']); ?></span></p>
                    <p><b class="text-gray-400">Estado del Pedido:</b> <?php

                        $statusPedidoClass = '';
                        switch ($order['estado_pedido']) {
                            case 'Pendiente':
                                $statusPedidoClass = 'text-orange-500 font-semibold';
                                break;
                            case 'Enviado':
                                $statusPedidoClass = 'text-blue-600 font-semibold';
                                break;
                            case 'Entregado':
                                $statusPedidoClass = 'text-green-600 font-semibold';
                                break;
                            case 'Cancelado':
                                $statusPedidoClass = 'text-red-600 font-semibold';
                                break;
                            default:
                                $statusPedidoClass = 'text-gray-500';
                                break;
                        }
                        echo "<span class='{$statusPedidoClass}'>" . htmlspecialchars($order['estado_pedido']) . "</span>";
                        ?>
                    </p>
                </div>

                <div class="mt-6 border-t border-gray-700">
                    <?php if (!empty($context_promo)): ?>
                        <p class="text-gray-200"><b class="text-gray-400">Promoción:</b> <?= $context_promo; ?></p>
                    <?php endif; ?>
                    <p class="mt-4 text-gray-200"><b class="text-gray-400">Dirección de envío:</b> <span class="text-gray-200"><?= htmlspecialchars($mailing_address); ?></span></p>
                </div>
            </div>

            <div class="block md:hidden overflow-x-auto bg-gray-900 rounded-lg p-6 md:p-10 shadow-lg">
                <h3 class="text-2xl font-bold mb-4 header-title">Productos</h3>
                <?php foreach ($details as $product): ?>
                    <div class="bg-gray-800 rounded-lg p-4 mb-4">
                        <div class="flex items-center justify-between gap-4">
                            <div class="flex-1">
                                <h3 class="text-lg font-semibold text-gray-100"><?= htmlspecialchars($product['nombre']); ?></h3>
                                <p class="text-gray-400">Cantidad: <span class="text-gray-100"><?= htmlspecialchars($product['cantidad']); ?></span></p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold text-gray-100"><?= CURRENCY . number_format($product['precio'], 2, '.', ','); ?></p>
                                <p class="text-sm text-gray-400">Subtotal: <?= CURRENCY . number_format($product['cantidad'] * $product['precio'], 2, '.', ','); ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="hidden md:block overflow-x-auto bg-gray-900 rounded-lg p-6 shadow-lg lg:w-1/2">
                <h3 class="text-2xl font-bold mb-4 header-title">Productos</h3>
                <table class="w-full text-left">
                    <thead class="border-b border-gray-700">
                        <tr>
                            <th class="py-3 px-2 md:px-4 text-base md:text-lg">Nombre</th>
                            <th class="py-3 px-2 md:px-4 text-base md:text-lg text-right">Precio</th>
                            <th class="py-3 px-2 md:px-4 text-base md:text-lg text-center">Cantidad</th>
                            <th class="py-3 px-2 md:px-4 text-base md:text-lg text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($details as $row): ?>
                            <tr class="border-b border-gray-800">
                                <td class="py-4 px-2 md:px-4"><?= htmlspecialchars($row['nombre']); ?></td>
                                <td class="py-4 px-2 md:px-4 text-right"><?= number_format($row['precio'], 2, '.', ',') . CURRENCY; ?></td>
                                <td class="py-4 px-2 md:px-4 text-center"><?= htmlspecialchars($row['cantidad']); ?></td>
                                <td class="py-4 px-2 md:px-4 text-right"><?= number_format($row['cantidad'] * $row['precio'], 2, '.', ',') . CURRENCY; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="mt-8 text-right">
                    <p class="text-xl font-bold">Total: <span class="text-pink-500"><?= number_format($order['total'], 2, '.', ',') . CURRENCY; ?></span></p>
                </div>
            </div>
        </div>
    </main>
    <?php include "templates/footer.php"; ?>
</body>

</html>