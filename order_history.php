<?php

require 'config/config.php';
require 'config/database.php';
require 'lessons/client_functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . getView('iniciar-sesion'));
    exit;
}

// Verificar el nombre de usuario
$username = $_GET['username'] ?? '';
$current_username_session = $_SESSION['user_name'] ?? '';

if ($username != $current_username_session) {
    header("Location: " . getView('404'));
    exit;
}

$clientId = $_SESSION['user_id'];

$db = new Database();
$con = $db->connect();
$sql = $con->prepare("SELECT id_transaccion, fecha, status, total, medio_de_pago, estado_pedido FROM compra WHERE id_usuario=? ORDER BY fecha DESC");
$sql->execute([$clientId]);
$purchases = $sql->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="utf-8">
    <title>Historial de Compras - <?= SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL; ?>/styles/basic.css" media="screen">
</head>

<body class="bg-gray-950 text-gray-100">
    <?php include "templates/header.php"; ?>

    <main class="container mx-auto px-4 py-20 pt-40">
        <h2 class="text-5xl font-bold text-center mb-12 header-title">Historial de Compras</h2>

        <?php if (empty($purchases)): ?>
            <div class="bg-gray-900 rounded-lg p-10 text-center shadow-lg">
                <p class="text-2xl font-bold">No has realizado ninguna compra todavía.</p>
                <a href="<?= getView('catalogo'); ?>" class="mt-4 inline-block px-6 py-2 text-white font-bold rounded-full gradient-neon-pink flex-shrink-0">Explorar Productos</a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($purchases as $row): ?>
                    <?php
                    $date = new DateTime($row['fecha']);
                    $date = $date->format("d-m-Y H:i:s");
                    ?>
                    <div class="bg-gray-900 rounded-lg p-6 shadow-lg flex flex-col justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-gray-100 mb-2">Ref: <?= htmlspecialchars($row['id_transaccion']); ?></h3>
                            <p class="text-gray-400">Fecha: <span class="text-gray-200"><?= htmlspecialchars($date); ?></span></p>
                            <p class="text-gray-400">Total: <span class="font-bold text-gray-200"><?= number_format($row['total'], 2, '.', ',') . CURRENCY; ?></span></p>
                            <p class="text-gray-400">Medio de pago: <span class="text-gray-200"><?= htmlspecialchars($row['medio_de_pago']); ?></span></p>
                            <p class="text-gray-400">Estado del Pedido: <span class="text-gray-200">
                                    <?php

                                    $statusPedidoClass = '';
                                    switch ($row['estado_pedido']) {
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
                                    echo "<span class='{$statusPedidoClass}'>" . htmlspecialchars($row['estado_pedido']) . "</span>";
                                    ?>
                            </p>
                        </div>
                        <div class="mt-6">
                            <a href="<?= getView($username . "/compras/" . htmlspecialchars($row['id_transaccion'])); ?>" class="w-full inline-block px-4 py-2 text-center text-white font-bold rounded-full gradient-neon-pink">Ver Detalles</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <?php include "templates/footer.php"; ?>
</body>

</html>