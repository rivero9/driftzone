<?php

require '../config/config.php';
require '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['es_admin'] != 1) {
    header("Location: ../index.php");
    exit;
}

$db = new Database();
$con = $db->connect();

$msg = $_SESSION['msg'] ?? '';
unset($_SESSION['msg']);

// ----- Lógica de búsqueda y filtros -----
$search_term = $_GET['search'] ?? '';
$payment_status_filter = $_GET['payment_status'] ?? '';
$order_status_filter = $_GET['order_status'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'fecha';
$sort_order = $_GET['sort_order'] ?? 'DESC';

// Construcción de la consulta SQL dinámica
$sql_base = "SELECT c.id, c.id_transaccion, c.fecha, c.total, c.status, c.estado_pedido, c.mrw_sucursal_id, cl.nombres, cl.apellidos 
             FROM compra c 
             INNER JOIN clientes cl ON c.id_usuario = cl.id_usuario
             WHERE 1=1";

$params = [];

if (!empty($search_term)) {
    $sql_base .= " AND (c.id_transaccion LIKE ? OR cl.nombres LIKE ? OR cl.apellidos LIKE ?)";
    $params[] = '%' . $search_term . '%';
    $params[] = '%' . $search_term . '%';
    $params[] = '%' . $search_term . '%';
}

if (!empty($payment_status_filter)) {
    $sql_base .= " AND c.status = ?";
    $params[] = $payment_status_filter;
}

if (!empty($order_status_filter)) {
    $sql_base .= " AND c.estado_pedido = ?";
    $params[] = $order_status_filter;
}

// Validación y construcción de la ordenación
$allowed_sort = ['id', 'fecha', 'total'];
$sort_by = in_array($sort_by, $allowed_sort) ? $sort_by : 'fecha';
$sort_order = strtoupper($sort_order) === 'DESC' ? 'DESC' : 'ASC';

$sql_base .= " ORDER BY c." . $sort_by . " " . $sort_order;

// Preparar y ejecutar la consulta
$stmt = $con->prepare($sql_base);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Generar un nuevo token para protección CSRF en los formularios
if (!isset($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}
$token = $_SESSION['token'];

function getMailingAddress($address_id, $con){
    $sql = "SELECT ciudad FROM mrw_sucursales WHERE id = ? LIMIT 1";
    $stmt = $con->prepare($sql);
    $stmt->execute([$address_id]);
    $address = $stmt->fetch(PDO::FETCH_ASSOC);

    return $address ? htmlspecialchars($address['ciudad']) : '';
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedidos | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="styles/style.css">
    <script src="js/table_drag_scroll.js" defer></script>
</head>

<body class="bg-gray-100 min-h-screen p-4 sm:p-6 lg:p-8">
    <?php include "layout/layout-start.php"; ?>
        
        <h1 class="text-3xl font-bold text-gray-800 mb-6 border-b-2 pb-4">Gestión de Pedidos</h1>
        
        <?php if (!empty($msg)): ?>
            <div class="p-4 mb-4 text-sm text-gray-700 bg-gray-100 rounded-lg" role="alert">
                <?= htmlspecialchars($msg); ?>
            </div>
        <?php endif; ?>

        <div class="flex flex-col sm:flex-row justify-between items-center mb-6">
            <div class="mb-4 sm:mb-0"></div>
            <div class="flex items-center space-x-2">
                <a href="orders.php" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-lg transition duration-300">
                    <i class="fas fa-sync-alt mr-2"></i>Limpiar Filtros
                </a>
            </div>
        </div>

        <form action="orders.php" method="get" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4 items-end mb-6 p-4 bg-gray-50 rounded-lg border">
            <div class="col-span-full md:col-span-2">
                <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Buscar por ID trans o cliente</label>
                <input type="text" name="search" id="search" placeholder="Buscar..." value="<?= htmlspecialchars($search_term); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
            </div>
            
            <div>
                <label for="payment_status" class="block text-sm font-medium text-gray-700 mb-1">Estado de Pago</label>
                <select name="payment_status" id="payment_status" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Todos</option>
                    <option value="Completed" <?= ($payment_status_filter === 'Completed') ? 'selected' : ''; ?>>Completado</option>
                    <option value="Pending" <?= ($payment_status_filter === 'Pending') ? 'selected' : ''; ?>>Pendiente</option>
                </select>
            </div>
            
            <div>
                <label for="order_status" class="block text-sm font-medium text-gray-700 mb-1">Estado del Pedido</label>
                <select name="order_status" id="order_status" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Todos</option>
                    <option value="Pendiente" <?= ($order_status_filter === 'Pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                    <option value="Enviado" <?= ($order_status_filter === 'Enviado') ? 'selected' : ''; ?>>Enviado</option>
                    <option value="Entregado" <?= ($order_status_filter === 'Entregado') ? 'selected' : ''; ?>>Entregado</option>
                    <option value="Cancelado" <?= ($order_status_filter === 'Cancelado') ? 'selected' : ''; ?>>Cancelado</option>
                </select>
            </div>
            
            <div class="col-span-full md:col-span-2 lg:col-span-2 flex justify-end items-end gap-2">
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-md transition duration-300">
                    <i class="fas fa-filter mr-2"></i>Filtrar
                </button>
            </div>
        </form>
        
        <p class="text-gray-500 text-sm mb-4">Mostrando <?= count($orders); ?> pedido(s)</p>
        
        <?php if (!empty($orders)): ?>
            <div class="overflow-x-auto draggable-table-container">
                <table class="min-w-full divide-y divide-gray-200 shadow-sm rounded-lg overflow-hidden">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <a href="?sort_by=id&sort_order=<?= ($sort_by === 'id' && $sort_order === 'ASC') ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_term); ?>&payment_status=<?= htmlspecialchars($payment_status_filter); ?>&order_status=<?= htmlspecialchars($order_status_filter); ?>" class="flex items-center">
                                    ID de Pedido
                                    <?php if ($sort_by === 'id'): ?>
                                        <span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID de Transacción</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cliente</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <a href="?sort_by=fecha&sort_order=<?= ($sort_by === 'fecha' && $sort_order === 'ASC') ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_term); ?>&payment_status=<?= htmlspecialchars($payment_status_filter); ?>&order_status=<?= htmlspecialchars($order_status_filter); ?>" class="flex items-center">
                                    Fecha
                                    <?php if ($sort_by === 'fecha'): ?>
                                        <span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <a href="?sort_by=total&sort_order=<?= ($sort_by === 'total' && $sort_order === 'ASC') ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_term); ?>&payment_status=<?= htmlspecialchars($payment_status_filter); ?>&order_status=<?= htmlspecialchars($order_status_filter); ?>" class="flex items-center">
                                    Total
                                    <?php if ($sort_by === 'total'): ?>
                                        <span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado de Pago</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dirección de envío</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado de Pedido</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($orders as $order): ?>
                            <tr class="hover:bg-gray-50 transition duration-150 ease-in-out">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= htmlspecialchars($order['id']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($order['id_transaccion']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($order['nombres'] . ' ' . $order['apellidos']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($order['fecha']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">$<?= htmlspecialchars(number_format($order['total'], 2, '.', ',')) . (defined('CURRENCY') ? ' ' . CURRENCY : ''); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <?php
                                        $statusPagoClass = '';
                                        if ($order['status'] === 'Completed') {
                                            $statusPagoClass = 'text-green-600 font-semibold';
                                        } elseif ($order['status'] === 'Pending') {
                                            $statusPagoClass = 'text-orange-500 font-semibold';
                                        }
                                        echo "<span class='{$statusPagoClass}'>" . htmlspecialchars($order['status']) . "</span>";
                                    ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= getMailingAddress($order['mrw_sucursal_id'], $con); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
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
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex items-center space-x-2">
                                        <a href="order_details.php?id=<?= htmlspecialchars($order['id']); ?>" class="text-blue-600 hover:text-blue-900 transition-colors">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
        <?php else: ?>
            <div class="p-4 text-center text-gray-600 bg-gray-50 rounded-lg">
                <p>No se encontraron pedidos que coincidan con la búsqueda o los filtros. 😢</p>
            </div>
        <?php endif; ?>

    <?php include "layout/layout-end.php"; ?>
</body>
</html>