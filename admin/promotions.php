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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['token']) || !isset($_SESSION['token']) || $_POST['token'] !== $_SESSION['token']) {
        $_SESSION['msg'] = 'Error de seguridad: Token CSRF inválido.';
        header("Location: promotions.php");
        exit;
    }
    unset($_SESSION['token']);

    if (isset($_POST['delete_promotion'])) {
        $id = $_POST['id'] ?? 0;
        if (is_numeric($id) && $id > 0) {
            $sql = $con->prepare("DELETE FROM promociones WHERE id = ?");
            if ($sql->execute([$id])) {
                $msg = 'Promoción eliminada con éxito.';
            } else {
                $msg = 'Error al eliminar la promoción.';
            }
        } else {
            $msg = 'ID de promoción inválido.';
        }
    }
    $_SESSION['msg'] = $msg;
    header("Location: promotions.php");
    exit;
}

$_SESSION['token'] = bin2hex(random_bytes(32));
$token = $_SESSION['token'];

// --- LÓGICA DE FILTRADO, BÚSQUEDA Y ORDEN ---
$now = date('Y-m-d H:i:s');
$search_query = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$categoria_filter = $_GET['categoria_id'] ?? '';
$producto_filter_id = $_GET['producto_id_filter_hidden'] ?? '';
$min_amount_filter = $_GET['monto_minimo'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'fecha_inicio';
$sort_order = $_GET['sort_order'] ?? 'DESC';

$valid_sort_columns = ['id', 'codigo', 'valor', 'categoria_id', 'producto_id', 'monto_minimo', 'fecha_inicio', 'fecha_fin', 'usos'];
if (!in_array($sort_by, $valid_sort_columns)) {
    $sort_by = 'fecha_inicio';
}
$sort_order = strtoupper($sort_order) === 'ASC' ? 'ASC' : 'DESC';

$where_clauses = [];
$params = [];

// Filtro por estado
if ($status_filter === 'vigente') {
    $where_clauses[] = "p.fecha_inicio <= ? AND p.fecha_fin >= ?";
    $params[] = $now;
    $params[] = $now;
} elseif ($status_filter === 'por_iniciar') {
    $where_clauses[] = "p.fecha_inicio > ?";
    $params[] = $now;
} elseif ($status_filter === 'vencida') {
    $where_clauses[] = "p.fecha_fin < ?";
    $params[] = $now;
}

// Filtro por categoría
if (!empty($categoria_filter)) {
    $where_clauses[] = "p.categoria_id = ?";
    $params[] = $categoria_filter;
}

// Filtro por producto
if (!empty($producto_filter_id)) {
    $where_clauses[] = "p.producto_id = ?";
    $params[] = $producto_filter_id;
}

// Filtro por monto mínimo
if ($min_amount_filter !== '' && is_numeric($min_amount_filter)) {
    $where_clauses[] = "p.monto_minimo >= ?";
    $params[] = $min_amount_filter;
}

// Búsqueda por código o ID
if (!empty($search_query)) {
    $where_clauses[] = "(p.codigo LIKE ? OR p.id LIKE ?)";
    $params[] = '%' . $search_query . '%';
    $params[] = '%' . $search_query . '%';
}

$where_sql = count($where_clauses) > 0 ? "WHERE " . implode(' AND ', $where_clauses) : "";
$order_sql = "ORDER BY $sort_by $sort_order";

$sql_string = "
    SELECT 
        p.*, 
        c.nombre AS nombre_categoria, 
        pr.nombre AS nombre_producto
    FROM 
        promociones p
    LEFT JOIN 
        categorias c ON p.categoria_id = c.id
    LEFT JOIN 
        productos pr ON p.producto_id = pr.id
    $where_sql 
    $order_sql
";
$sql = $con->prepare($sql_string);
$sql->execute($params);
$promotions = $sql->fetchAll(PDO::FETCH_ASSOC);

// Obtener categorías y productos para los select
$categories = $con->query("SELECT id, nombre FROM categorias")->fetchAll(PDO::FETCH_ASSOC);

$producto_filter_name = '';
if (!empty($producto_filter_id)) {
    $sql_product_name = $con->prepare("SELECT nombre FROM productos WHERE id = ?");
    $sql_product_name->execute([$producto_filter_id]);
    $result = $sql_product_name->fetch(PDO::FETCH_ASSOC);
    $producto_filter_name = $result['nombre'] ?? '';
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Promociones | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="styles/style.css">
    <script src="js/table_drag_scroll.js" defer></script>
</head>

<body class="bg-gray-100 min-h-screen p-4 sm:p-6 lg:p-8">
    <?php include "layout/layout-start.php"; ?>
    
    <div class="flex items-center justify-between mb-6 border-b-2 pb-4">
        <h1 class="text-3xl font-bold text-gray-800">Gestión de Promociones</h1>
        <a href="create_promotion.php" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-md transition duration-300 flex items-center">
            <i class="fas fa-plus mr-2"></i>
            Añadir Nueva Promoción
        </a>
    </div>

    <?php if (!empty($msg)): ?>
        <div class="p-4 mb-4 text-sm text-gray-700 bg-gray-100 rounded-lg" role="alert">
            <?= htmlspecialchars($msg); ?>
        </div>
    <?php endif; ?>

    <form action="promotions.php" method="get" class="p-4 bg-gray-50 rounded-lg border border-gray-200 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 items-end mb-4">
            <div>
                <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Estado</label>
                <select name="status" id="status" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Todos</option>
                    <option value="vigente" <?= $status_filter === 'vigente' ? 'selected' : '' ?>>Vigente</option>
                    <option value="por_iniciar" <?= $status_filter === 'por_iniciar' ? 'selected' : '' ?>>Por Iniciar</option>
                    <option value="vencida" <?= $status_filter === 'vencida' ? 'selected' : '' ?>>Vencida</option>
                </select>
            </div>

            <div>
                <label for="categoria_id" class="block text-sm font-medium text-gray-700 mb-1">Categoría</label>
                <select name="categoria_id" id="categoria_id" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Todas</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= htmlspecialchars($category['id']); ?>" <?= $categoria_filter == $category['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['nombre']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-span-full sm:col-span-1">
                <label for="producto_filter" class="block text-sm font-medium text-gray-700 mb-1">Producto</label>
                <input type="text" name="producto_filter" id="producto_filter" placeholder="Buscar producto..." value="<?= htmlspecialchars($producto_filter_name); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                <input type="hidden" name="producto_id_filter_hidden" id="producto_id_filter_hidden" value="<?= htmlspecialchars($producto_filter_id); ?>">
            </div>

            <div>
                <label for="monto_minimo" class="block text-sm font-medium text-gray-700 mb-1">Monto Mínimo</label>
                <input type="number" name="monto_minimo" id="monto_minimo" placeholder="Monto mínimo..." step="0.01" min="0" value="<?= htmlspecialchars($min_amount_filter); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
            </div>

            <div>
                <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Buscar</label>
                <input type="text" name="search" id="search" placeholder="Código o ID..." value="<?= htmlspecialchars($search_query); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
            </div>
        </div>
        <div class="flex justify-start gap-4">
            <a href="promotions.php" class="w-full bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-md transition duration-300 flex items-center justify-center">
                <i class="fas fa-sync-alt mr-2"></i>Limpiar Filtros
            </a>
            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-md transition duration-300 flex items-center justify-center">
                <i class="fas fa-filter mr-2"></i>Filtrar
            </button>
        </div>
    </form>

    <p class="text-gray-500 text-sm mb-4">Mostrando <?= count($promotions); ?> promoción(es)</p>

    <?php if (!empty($promotions)): ?>
        <div class="overflow-x-auto draggable-table-container">
            <table class="min-w-full divide-y divide-gray-200 shadow-sm rounded-lg overflow-hidden">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort_by=id&sort_order=<?= $sort_by === 'id' && $sort_order === 'ASC' ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_query); ?>&status=<?= htmlspecialchars($status_filter); ?>&categoria_id=<?= htmlspecialchars($categoria_filter); ?>&producto_id_filter_hidden=<?= htmlspecialchars($producto_filter_id); ?>&monto_minimo=<?= htmlspecialchars($min_amount_filter); ?>" class="flex items-center">
                                ID
                                <?php if ($sort_by === 'id'): ?><span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span><?php endif; ?>
                            </a>
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort_by=codigo&sort_order=<?= $sort_by === 'codigo' && $sort_order === 'ASC' ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_query); ?>&status=<?= htmlspecialchars($status_filter); ?>&categoria_id=<?= htmlspecialchars($categoria_filter); ?>&producto_id_filter_hidden=<?= htmlspecialchars($producto_filter_id); ?>&monto_minimo=<?= htmlspecialchars($min_amount_filter); ?>" class="flex items-center">
                                Código
                                <?php if ($sort_by === 'codigo'): ?><span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span><?php endif; ?>
                            </a>
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipo</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort_by=valor&sort_order=<?= $sort_by === 'valor' && $sort_order === 'ASC' ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_query); ?>&status=<?= htmlspecialchars($status_filter); ?>&categoria_id=<?= htmlspecialchars($categoria_filter); ?>&producto_id_filter_hidden=<?= htmlspecialchars($producto_filter_id); ?>&monto_minimo=<?= htmlspecialchars($min_amount_filter); ?>" class="flex items-center">
                                Valor
                                <?php if ($sort_by === 'valor'): ?><span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span><?php endif; ?>
                            </a>
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort_by=monto_minimo&sort_order=<?= $sort_by === 'monto_minimo' && $sort_order === 'ASC' ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_query); ?>&status=<?= htmlspecialchars($status_filter); ?>&categoria_id=<?= htmlspecialchars($categoria_filter); ?>&producto_id_filter_hidden=<?= htmlspecialchars($producto_filter_id); ?>&monto_minimo=<?= htmlspecialchars($min_amount_filter); ?>" class="flex items-center">
                                Monto Mínimo
                                <?php if ($sort_by === 'monto_minimo'): ?><span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span><?php endif; ?>
                            </a>
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort_by=producto_id&sort_order=<?= $sort_by === 'producto_id' && $sort_order === 'ASC' ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_query); ?>&status=<?= htmlspecialchars($status_filter); ?>&categoria_id=<?= htmlspecialchars($categoria_filter); ?>&producto_id_filter_hidden=<?= htmlspecialchars($producto_filter_id); ?>&monto_minimo=<?= htmlspecialchars($min_amount_filter); ?>" class="flex items-center">
                                Aplica a Producto
                                <?php if ($sort_by === 'producto_id'): ?><span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span><?php endif; ?>
                            </a>
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort_by=categoria_id&sort_order=<?= $sort_by === 'categoria_id' && $sort_order === 'ASC' ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_query); ?>&status=<?= htmlspecialchars($status_filter); ?>&categoria_id=<?= htmlspecialchars($categoria_filter); ?>&producto_id_filter_hidden=<?= htmlspecialchars($producto_filter_id); ?>&monto_minimo=<?= htmlspecialchars($min_amount_filter); ?>" class="flex items-center">
                                Aplica a Categoría
                                <?php if ($sort_by === 'categoria_id'): ?><span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span><?php endif; ?>
                            </a>
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort_by=fecha_inicio&sort_order=<?= $sort_by === 'fecha_inicio' && $sort_order === 'ASC' ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_query); ?>&status=<?= htmlspecialchars($status_filter); ?>&categoria_id=<?= htmlspecialchars($categoria_filter); ?>&producto_id_filter_hidden=<?= htmlspecialchars($producto_filter_id); ?>&monto_minimo=<?= htmlspecialchars($min_amount_filter); ?>" class="flex items-center">
                                Fecha Inicio
                                <?php if ($sort_by === 'fecha_inicio'): ?><span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span><?php endif; ?>
                            </a>
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort_by=fecha_fin&sort_order=<?= $sort_by === 'fecha_fin' && $sort_order === 'ASC' ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_query); ?>&status=<?= htmlspecialchars($status_filter); ?>&categoria_id=<?= htmlspecialchars($categoria_filter); ?>&producto_id_filter_hidden=<?= htmlspecialchars($producto_filter_id); ?>&monto_minimo=<?= htmlspecialchars($min_amount_filter); ?>" class="flex items-center">
                                Fecha Fin
                                <?php if ($sort_by === 'fecha_fin'): ?><span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span><?php endif; ?>
                            </a>
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort_by=usos&sort_order=<?= $sort_by === 'usos' && $sort_order === 'ASC' ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_query); ?>&status=<?= htmlspecialchars($status_filter); ?>&categoria_id=<?= htmlspecialchars($categoria_filter); ?>&producto_id_filter_hidden=<?= htmlspecialchars($producto_filter_id); ?>&monto_minimo=<?= htmlspecialchars($min_amount_filter); ?>" class="flex items-center">
                                Usos
                                <?php if ($sort_by === 'usos'): ?><span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span><?php endif; ?>
                            </a>
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Acción</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($promotions as $promotion): ?>
                        <?php
                        $now = new DateTime();
                        $start_date = new DateTime($promotion['fecha_inicio']);
                        $end_date = new DateTime($promotion['fecha_fin']);

                        $status_class = 'px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800';
                        $status_text = 'Vencida';
                        if ($start_date > $now) {
                            $status_class = 'px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800';
                            $status_text = 'Por Iniciar';
                        } elseif ($end_date >= $now) {
                            $status_class = 'px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800';
                            $status_text = 'Vigente';
                        }
                        ?>
                        <tr class="hover:bg-gray-50 transition duration-150 ease-in-out">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= htmlspecialchars($promotion['id']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($promotion['codigo'] ?? 'N/A'); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($promotion['tipo_descuento']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($promotion['valor']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($promotion['monto_minimo'] ?? 'N/A'); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($promotion['nombre_producto'] ?? 'N/A'); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($promotion['nombre_categoria'] ?? 'N/A'); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($promotion['fecha_inicio']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($promotion['fecha_fin']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($promotion['usos']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <span class="<?= $status_class; ?>"><?= $status_text; ?></span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <form action="promotions.php" method="post" class="inline-block" onsubmit="return confirm('¿Estás seguro de que quieres eliminar esta promoción?');">
                                    <input type="hidden" name="token" value="<?= htmlspecialchars($token); ?>">
                                    <input type="hidden" name="delete_promotion" value="1">
                                    <input type="hidden" name="id" value="<?= htmlspecialchars($promotion['id']); ?>">
                                    <button type="submit" class="text-red-600 hover:text-red-900 transition-colors">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="p-4 text-center text-gray-600 bg-white rounded-lg border border-gray-200">
            <p>No hay promociones registradas o no coinciden con los criterios de búsqueda.</p>
        </div>
    <?php endif; ?>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <script>
        $(document).ready(function() {
            const categoriaSelect = $('#categoria_id');
            const productoFilterInput = $('#producto_filter');
            const productoFilterHiddenInput = $('#producto_id_filter_hidden');

            // Autocomplete para productos en el filtro
            productoFilterInput.autocomplete({
                source: "lessons/get_products.php",
                minLength: 2,
                select: function(event, ui) {
                    productoFilterHiddenInput.val(ui.item.id);
                    // Deshabilitar otros filtros para evitar conflictos
                    categoriaSelect.val('');
                },
                change: function(event, ui) {
                    if (!ui.item) {
                        productoFilterHiddenInput.val('');
                    }
                }
            });

            // Lógica para que el "Limpiar Filtros" borre el hidden input del producto
            $('a.btn-cancel').on('click', function() {
                productoFilterHiddenInput.val('');
            });
        });
    </script>
    <?php include "layout/layout-end.php"; ?>
</body>

</html>