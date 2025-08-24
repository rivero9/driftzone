<?php

require '../config/config.php';
require '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['es_admin'] != 1) {
    header("Location: ../index.php");
    exit;
}

$db = new Database();
$con = $db->connect();

$order_id = $_GET['id'] ?? null;

if (!$order_id || !is_numeric($order_id)) {
    $_SESSION['msg'] = 'ID de pedido no válido.';
    header("Location: orders.php");
    exit;
}

// Obtener datos del pedido, cliente y usuario
$sql_order = "SELECT c.id, c.id_transaccion, c.fecha, c.total, c.promocion_id, c.status, c.estado_pedido, c.mrw_sucursal_id, cl.nombres, cl.apellidos, cl.telefono, u.email, cl.id_usuario
              FROM compra c 
              INNER JOIN clientes cl ON c.id_usuario = cl.id_usuario
              INNER JOIN usuarios u ON c.id_usuario = u.id
              WHERE c.id = ? LIMIT 1";

$stmt_order = $con->prepare($sql_order);
$stmt_order->execute([$order_id]);
$order = $stmt_order->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    $_SESSION['msg'] = 'Pedido no encontrado.';
    header("Location: orders.php");
    exit;
}

$sql_num_orders = "SELECT COUNT(id_usuario) AS numero_pedidos FROM compra WHERE id_usuario = ?";
$stmt_num_orders = $con->prepare($sql_num_orders);
$stmt_num_orders->execute([$order['id_usuario']]);
$num_orders = $stmt_num_orders->fetch(PDO::FETCH_ASSOC);

// Obtener los productos del pedido
$sql_products = "SELECT nombre, precio, cantidad 
                 FROM detalle_compra 
                 WHERE id_compra = ?";

$stmt_products = $con->prepare($sql_products);
$stmt_products->execute([$order_id]);
$products = $stmt_products->fetchAll(PDO::FETCH_ASSOC);

// Generar un nuevo token para protección CSRF
if (!isset($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}
$token = $_SESSION['token'];


$promo_id = $order['promocion_id'];
$context_promo = "";

if ($promo_id !== null) {

    $sql = "SELECT codigo, tipo_descuento, valor, categoria_id, producto_id FROM promociones WHERE id = ? LIMIT 1";
    $stmt = $con->prepare($sql);
    $stmt->execute([$promo_id]);
    $coupon_promo = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($coupon_promo) {
        $promo_name = $coupon_promo['codigo'];

        $promo_category = $coupon_promo['categoria_id'] !== null
            ? getCategoryPromo($coupon_promo['categoria_id'], $con)
            : false;

        $promo_product = $coupon_promo['producto_id'] !== null
            ? getCategoryPromo($coupon_promo['producto_id'], $con)
            : false;

        if ($promo_name !== null) {
            $context_promo .= "Se utilizo el codigo de promoción <b>" .htmlspecialchars($promo_name). "</b> para esta compra ";
 
            if ($promo_category) $context_promo .= "en la categoria <b>" .htmlspecialchars($promo_category). "</b>";
            else if ($promo_product) $context_promo .= "en el producto <b>" .htmlspecialchars($promo_product). "</b>";
        }
        else {
            $context_promo .= "Se utilizo una promoción automatica para esta compra ";
 
            if ($promo_category) $context_promo .= "en la categoria <b>" .htmlspecialchars($promo_category). "</b>";
            else if ($promo_product) $context_promo .= "en el producto <b>" .htmlspecialchars($promo_product). "</b>";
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


$msg = $_SESSION['msg'] ?? '';
unset($_SESSION['msg']);


$address_id = $order['mrw_sucursal_id'] ?? 0;
$mailing_address = '';

if ($address_id > 0) {

    $sql = "SELECT ciudad, direccion FROM mrw_sucursales WHERE id = ? LIMIT 1";
    $stmt = $con->prepare($sql);
    $stmt->execute([$address_id]);
    $address = $stmt->fetch(PDO::FETCH_ASSOC);

    $mailing_address = $address['ciudad']. " " .$address['direccion'];
}

?>    
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles del Pedido | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="styles/style.css">
</head>

<body class="bg-gray-100 min-h-screen p-4 sm:p-6 lg:p-8">
    <?php include "layout/layout-start.php"; ?>

        <h1 class="text-3xl font-bold text-gray-800 mb-6 border-b-2 pb-4">Detalles del Pedido #<?= htmlspecialchars($order['id']); ?></h1>

        <?php if (!empty($msg)): ?>
            <div class="p-4 mb-4 text-sm text-gray-700 bg-gray-100 rounded-lg" role="alert">
                <?= htmlspecialchars($msg); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div class="bg-white p-6 rounded-lg border border-gray-200">
                <h3 class="text-xl font-semibold text-gray-700 mb-4">Resumen del Pedido</h3>
                <div class="space-y-2 text-gray-600">
                    <p><strong>ID de Transacción:</strong> <span class="text-gray-900"><?= htmlspecialchars($order['id_transaccion']); ?></span></p>
                    <p><strong>Fecha:</strong> <span class="text-gray-900"><?= htmlspecialchars($order['fecha']); ?></span></p>
                    <p><strong>Promoción:</strong> <span class="text-gray-900"><?= !empty($context_promo) ? $context_promo : "No se utilizaron promociones para esta compra" ?></span></p>
                    <p><strong>Total:</strong> <span class="text-gray-900 font-bold">$<?= htmlspecialchars(number_format($order['total'], 2, '.', ',')) . (defined('CURRENCY') ? ' ' . CURRENCY : ''); ?></span></p>
                    <p>
                        <strong>Estado de Pago:</strong>
                        <?php 
                            $statusPagoClass = '';
                            if ($order['status'] === 'Completed') {
                                $statusPagoClass = 'text-green-600 font-semibold';
                            } elseif ($order['status'] === 'Pending') {
                                $statusPagoClass = 'text-orange-500 font-semibold';
                            }
                            echo "<span class='{$statusPagoClass}'>" . htmlspecialchars($order['status']) . "</span>";
                        ?>
                    </p>
                    <p><strong>Dirección de envío:</strong> <span class="text-gray-900"><?= htmlspecialchars($mailing_address); ?></span></p>
                    <p>
                        <strong>Estado del Pedido:</strong>
                        <?php 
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
                
                <form action="lessons/order_handler.php" method="post" class="mt-6 flex flex-wrap gap-4 items-center">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token); ?>">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="order_id" value="<?= htmlspecialchars($order['id']); ?>">
                    <input type="hidden" name="user_id" value="<?= htmlspecialchars($order['id_usuario']); ?>">
                    
                    <label for="status" class="block text-sm font-medium text-gray-700">Cambiar estado del pedido:</label>
                    <select name="status" id="status" class="flex-grow px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="Pendiente" <?= ($order['estado_pedido'] == 'Pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                        <option value="Enviado" <?= ($order['estado_pedido'] == 'Enviado') ? 'selected' : ''; ?>>Enviado</option>
                        <option value="Entregado" <?= ($order['estado_pedido'] == 'Entregado') ? 'selected' : ''; ?>>Entregado</option>
                        <option value="Cancelado" <?= ($order['estado_pedido'] == 'Cancelado') ? 'selected' : ''; ?>>Cancelado</option>
                    </select>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg transition duration-300">
                        <i class="fas fa-sync-alt mr-2"></i>Actualizar
                    </button>
                </form>
            </div>

            <div class="bg-white p-6 rounded-lg border border-gray-200">
                <h3 class="text-xl font-semibold text-gray-700 mb-4">Información del Cliente</h3>
                <div class="space-y-2 text-gray-600">
                    <p><strong>Nombre:</strong> <span class="text-gray-900"><?= htmlspecialchars($order['nombres'] . ' ' . $order['apellidos']); ?></span></p>
                    <p><strong>Email:</strong> <span class="text-gray-900"><?= htmlspecialchars($order['email']); ?></span></p>
                    <p><strong>Teléfono:</strong> <span class="text-gray-900"><?= htmlspecialchars($order['telefono'] ?? 'N/A'); ?></span></p>
                    <p><strong>Compras del cliente:</strong> <span class="text-gray-900">#<?= htmlspecialchars($num_orders['numero_pedidos']); ?></span></p>
                </div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-lg border border-gray-200 overflow-x-auto">
            <h3 class="text-xl font-semibold text-gray-700 mb-4">Productos del Pedido</h3>
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Producto</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cantidad</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Precio Unitario</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($products as $product): ?>
                        <tr class="hover:bg-gray-50 transition duration-150 ease-in-out">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= htmlspecialchars($product['nombre']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($product['cantidad']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">$<?= htmlspecialchars(number_format($product['precio'], 2, '.', ',')) . (defined('CURRENCY') ? ' ' . CURRENCY : ''); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">$<?= htmlspecialchars(number_format($product['precio'] * $product['cantidad'], 2, '.', ',')) . (defined('CURRENCY') ? ' ' . CURRENCY : ''); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
    <?php include "layout/layout-end.php"; ?>
</body>

</html>