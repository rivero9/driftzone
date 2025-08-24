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
$category_filter = $_GET['category'] ?? '';
$status_filter = $_GET['status'] ?? '';
$low_stock_filter = $_GET['low_stock'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'id';
$sort_order = $_GET['sort_order'] ?? 'ASC';

// Consulta para obtener todas las categorías para el filtro
$sql_categories = $con->prepare("SELECT id, nombre FROM categorias ORDER BY nombre ASC");
$sql_categories->execute();
$categories_list = $sql_categories->fetchAll(PDO::FETCH_ASSOC);

// Construcción de la consulta SQL dinámica
$sql_base = "SELECT p.id, p.nombre, p.precio, p.stock, p.activo, p.imagen, c.nombre AS categoria, COALESCE(SUM(dc.cantidad), 0) AS total_vendido
    FROM productos p
    INNER JOIN categorias c ON p.categoria = c.id
    LEFT JOIN detalle_compra dc ON p.id = dc.id_producto
    WHERE p.eliminado = 0";
$params = [];

if (!empty($search_term)) {
    $sql_base .= " AND p.nombre LIKE ?";
    $params[] = '%' . $search_term . '%';
}

if (!empty($category_filter) && is_numeric($category_filter)) {
    $sql_base .= " AND p.categoria = ?";
    $params[] = $category_filter;
}

if ($status_filter !== '') {
    if ($status_filter === '1' || $status_filter === '0') {
        $sql_base .= " AND p.activo = ?";
        $params[] = $status_filter;
    }
}

// Lógica para el nuevo filtro de stock bajo
if (!empty($low_stock_filter) && $low_stock_filter === '1') {
    $sql_base .= " AND p.stock <= 10";
}

// Lógica de agrupación para el campo 'vendido'
$sql_base .= " GROUP BY p.id, p.nombre, p.precio, p.stock, p.activo, p.imagen, c.nombre";

// Validación y construcción de la ordenación
$allowed_sort = ['id', 'nombre', 'precio', 'total_vendido', 'stock', 'categoria'];
$sort_by = in_array($sort_by, $allowed_sort) ? $sort_by : 'id';
$sort_order = strtoupper($sort_order) === 'DESC' ? 'DESC' : 'ASC';

$sql_base .= " ORDER BY " . $sort_by . " " . $sort_order;

// Preparar y ejecutar la consulta
$sql = $con->prepare($sql_base);
$sql->execute($params);
$products = $sql->fetchAll(PDO::FETCH_ASSOC);

// Generar un nuevo token para protección CSRF en los formularios
if (!isset($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}
$token = $_SESSION['token'];

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productos | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="styles/style.css">
    <script src="js/table_drag_scroll.js" defer></script>
</head>

<body class="bg-gray-100 min-h-screen p-4 sm:p-6 lg:p-8">
    <?php include "layout/layout-start.php"; ?>
        
        <h1 class="text-3xl font-bold text-gray-800 mb-6 border-b-2 pb-4">Gestión de Productos</h1>
        
        <?php if (!empty($msg)): ?>
            <div class="p-4 mb-4 text-sm text-gray-700 bg-gray-100 rounded-lg" role="alert">
                <?= htmlspecialchars($msg); ?>
            </div>
        <?php endif; ?>

        <div class="flex flex-col sm:flex-row justify-between items-center mb-6">
            <a href="new_product.php" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg mb-4 sm:mb-0 transition duration-300">
                Añadir Nuevo Producto
            </a>
            <div class="flex items-center space-x-2">
                <a href="products.php" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-lg transition duration-300">
                    <i class="fas fa-sync-alt mr-2"></i>Limpiar Filtros
                </a>
                <button id="toggle-view" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-lg transition duration-300">
                    <i class="fas fa-th mr-2"></i>Vista de Tarjetas
                </button>
            </div>
        </div>
        
        <form action="products.php" method="get" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4 items-end mb-6 p-4 bg-gray-50 rounded-lg border">
            <div>
                <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Buscar</label>
                <input type="text" name="search" id="search" placeholder="Nombre..." value="<?= htmlspecialchars($search_term); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
            </div>
            
            <div>
                <label for="category" class="block text-sm font-medium text-gray-700 mb-1">Categoría</label>
                <select name="category" id="category" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Todas</option>
                    <?php foreach ($categories_list as $category): ?>
                        <option value="<?= htmlspecialchars($category['id']); ?>" <?= ($category_filter == $category['id']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($category['nombre']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Estado</label>
                <select name="status" id="status" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Todos</option>
                    <option value="1" <?= ($status_filter === '1') ? 'selected' : ''; ?>>Activo</option>
                    <option value="0" <?= ($status_filter === '0') ? 'selected' : ''; ?>>Inactivo</option>
                </select>
            </div>

            <div class="flex items-center h-full">
                <input type="checkbox" id="low_stock" name="low_stock" value="1" <?= ($low_stock_filter === '1') ? 'checked' : ''; ?> class="h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                <label for="low_stock" class="ml-2 text-sm font-medium text-gray-700">Bajo Stock (&lt; 10)</label>
            </div>
            
            <div class="col-span-1 sm:col-span-2 md:col-span-4 lg:col-span-2 flex justify-end items-end gap-2">
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-md transition duration-300">Filtrar</button>
            </div>
        </form>
        
        <p class="text-gray-500 text-sm mb-4">Mostrando <?= count($products); ?> producto(s)</p>
        
        <?php if (!empty($products)): ?>
            <div id="table-view" class="overflow-x-auto draggable-table-container">
                <table class="min-w-full divide-y divide-gray-200 shadow-sm rounded-lg overflow-hidden">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <a href="?sort_by=id&sort_order=<?= ($sort_by === 'id' && $sort_order === 'ASC') ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_term); ?>&category=<?= htmlspecialchars($category_filter); ?>&status=<?= htmlspecialchars($status_filter); ?>&low_stock=<?= htmlspecialchars($low_stock_filter); ?>" class="flex items-center">
                                    ID
                                    <?php if ($sort_by === 'id'): ?>
                                        <span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Imagen</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <a href="?sort_by=nombre&sort_order=<?= ($sort_by === 'nombre' && $sort_order === 'ASC') ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_term); ?>&category=<?= htmlspecialchars($category_filter); ?>&status=<?= htmlspecialchars($status_filter); ?>&low_stock=<?= htmlspecialchars($low_stock_filter); ?>" class="flex items-center">
                                    Nombre
                                    <?php if ($sort_by === 'nombre'): ?>
                                        <span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <a href="?sort_by=precio&sort_order=<?= ($sort_by === 'precio' && $sort_order === 'ASC') ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_term); ?>&category=<?= htmlspecialchars($category_filter); ?>&status=<?= htmlspecialchars($status_filter); ?>&low_stock=<?= htmlspecialchars($low_stock_filter); ?>" class="flex items-center">
                                    Precio
                                    <?php if ($sort_by === 'precio'): ?>
                                        <span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <a href="?sort_by=total_vendido&sort_order=<?= ($sort_by === 'total_vendido' && $sort_order === 'ASC') ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_term); ?>&category=<?= htmlspecialchars($category_filter); ?>&status=<?= htmlspecialchars($status_filter); ?>&low_stock=<?= htmlspecialchars($low_stock_filter); ?>" class="flex items-center">
                                    Vendido
                                    <?php if ($sort_by === 'total_vendido'): ?>
                                        <span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <a href="?sort_by=stock&sort_order=<?= ($sort_by === 'stock' && $sort_order === 'ASC') ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_term); ?>&category=<?= htmlspecialchars($category_filter); ?>&status=<?= htmlspecialchars($status_filter); ?>&low_stock=<?= htmlspecialchars($low_stock_filter); ?>" class="flex items-center">
                                    Stock
                                    <?php if ($sort_by === 'stock'): ?>
                                        <span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <a href="?sort_by=categoria&sort_order=<?= ($sort_by === 'categoria' && $sort_order === 'ASC') ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_term); ?>&category=<?= htmlspecialchars($category_filter); ?>&status=<?= htmlspecialchars($status_filter); ?>&low_stock=<?= htmlspecialchars($low_stock_filter); ?>" class="flex items-center">
                                    Categoría
                                    <?php if ($sort_by === 'categoria'): ?>
                                        <span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($products as $product): ?>
                            <tr class="hover:bg-gray-50 transition duration-150 ease-in-out">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= htmlspecialchars($product['id']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if (!empty($product['imagen'])): ?>
                                        <img src="../<?= htmlspecialchars($product['imagen']); ?>" alt="<?= htmlspecialchars($product['nombre']); ?>" class="w-12 h-12 object-cover rounded-md">
                                    <?php else: ?>
                                        <div class="w-12 h-12 bg-gray-200 rounded-md flex items-center justify-center text-gray-500 text-xs">Sin img</div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($product['nombre']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars(number_format($product['precio'], 2, '.', ',')) . (defined('CURRENCY') ? ' ' . CURRENCY : ''); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900"><?= htmlspecialchars($product['total_vendido']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold <?= ($product['stock'] < 10) ? 'text-orange-500' : 'text-gray-900'; ?>"><?= htmlspecialchars($product['stock']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($product['categoria']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if ($product['activo'] == 1): ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Activo</span>
                                    <?php else: ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex items-center space-x-2">
                                        <a href="edit_product.php?id=<?= htmlspecialchars($product['id']); ?>" class="text-blue-600 hover:text-blue-900 transition-colors">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="lessons/product_handler.php" method="post" class="inline-block">
                                            <input type="hidden" name="token" value="<?= htmlspecialchars($token); ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= htmlspecialchars($product['id']); ?>">
                                            <button type="submit" class="text-red-600 hover:text-red-900 transition-colors" onclick="return confirm('¿Estás seguro de que quieres eliminar este producto?');">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div id="card-view" class="hidden grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                <?php foreach ($products as $product): ?>
                    <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow duration-300">
                        <?php if (!empty($product['imagen'])): ?>
                            <img src="../<?= htmlspecialchars($product['imagen']); ?>" alt="<?= htmlspecialchars($product['nombre']); ?>" class="w-full h-48 object-cover">
                        <?php else: ?>
                            <div class="w-full h-48 bg-gray-200 flex items-center justify-center text-gray-500 text-lg font-semibold">Sin imagen</div>
                        <?php endif; ?>
                        <div class="p-4">
                            <h3 class="text-lg font-bold text-gray-800 truncate"><?= htmlspecialchars($product['nombre']); ?></h3>
                            <p class="text-gray-600 text-sm mt-1">ID: <?= htmlspecialchars($product['id']); ?></p>
                            <p class="text-xl font-bold text-gray-900 mt-2"><?= htmlspecialchars(number_format($product['precio'], 2, '.', ',')) . (defined('CURRENCY') ? ' ' . CURRENCY : ''); ?></p>
                            <p class="text-sm font-semibold text-gray-600">
                                Vendido: <?= htmlspecialchars($product['total_vendido']); ?>
                            </p>
                            <div class="mt-2 flex items-center justify-between">
                                <span class="text-sm font-semibold <?= ($product['stock'] < 10) ? 'text-orange-500' : 'text-gray-600'; ?>">
                                    Stock: <?= htmlspecialchars($product['stock']); ?>
                                </span>
                                <?php if ($product['activo'] == 1): ?>
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Activo</span>
                                <?php else: ?>
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Inactivo</span>
                                <?php endif; ?>
                            </div>
                            <div class="mt-4 flex space-x-2">
                                <a href="edit_product.php?id=<?= htmlspecialchars($product['id']); ?>" class="flex-1 text-center bg-blue-100 text-blue-600 hover:bg-blue-200 py-2 rounded-md font-semibold text-sm transition-colors">Editar</a>
                                <form action="lessons/product_handler.php" method="post" class="flex-1">
                                    <input type="hidden" name="token" value="<?= htmlspecialchars($token); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= htmlspecialchars($product['id']); ?>">
                                    <button type="submit" class="w-full text-center bg-red-100 text-red-600 hover:bg-red-200 py-2 rounded-md font-semibold text-sm transition-colors" onclick="return confirm('¿Estás seguro de que quieres eliminar este producto?');">
                                        Eliminar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="p-4 text-center text-gray-600 bg-gray-50 rounded-lg">
                <p>No se encontraron productos que coincidan con la búsqueda o los filtros. 😢</p>
            </div>
        <?php endif; ?>

    <?php include "layout/layout-end.php"; ?>

    <script>
        const toggleViewBtn = document.getElementById('toggle-view');
        const tableView = document.getElementById('table-view');
        const cardView = document.getElementById('card-view');

        toggleViewBtn.addEventListener('click', () => {
            const isTableViewVisible = !tableView.classList.contains('hidden');
            if (isTableViewVisible) {
                tableView.classList.add('hidden');
                cardView.classList.remove('hidden');
                toggleViewBtn.innerHTML = '<i class="fas fa-list mr-2"></i>Vista de Tabla';
            } else {
                tableView.classList.remove('hidden');
                cardView.classList.add('hidden');
                toggleViewBtn.innerHTML = '<i class="fas fa-th mr-2"></i>Vista de Tarjetas';
            }
        });
    </script>
</body>
</html>