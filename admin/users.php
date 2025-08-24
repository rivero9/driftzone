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
$role_filter_value = $_GET['role'] ?? '';
$active_filter_value = $_GET['activo'] ?? '';
$has_orders_filter = $_GET['has_orders'] ?? ''; // Nuevo filtro para compras
$sort_by = $_GET['sort_by'] ?? 'u.id';
$sort_order = $_GET['sort_order'] ?? 'ASC';

// Construcción de la consulta SQL dinámica
$sql_base = "SELECT u.id, u.email, u.es_admin, u.activo, cl.nombres, cl.apellidos,
                     COALESCE(oc.total_compras, 0) as total_compras
             FROM usuarios u
             LEFT JOIN clientes cl ON u.id = cl.id_usuario
             LEFT JOIN (
                 SELECT id_usuario, COUNT(id) AS total_compras
                 FROM compra
                 GROUP BY id_usuario
             ) oc ON u.id = oc.id_usuario
             WHERE 1=1";

$params = [];

if (!empty($search_term)) {
    $sql_base .= " AND (u.email LIKE ? OR cl.nombres LIKE ? OR cl.apellidos LIKE ?)";
    $params[] = '%' . $search_term . '%';
    $params[] = '%' . $search_term . '%';
    $params[] = '%' . $search_term . '%';
}

if ($role_filter_value !== '') {
    $sql_base .= " AND u.es_admin = ?";
    $params[] = (int)$role_filter_value;
}

if ($active_filter_value !== '') {
    $sql_base .= " AND u.activo = ?";
    $params[] = (int)$active_filter_value;
}

// Nuevo filtro para usuarios con o sin compras
if ($has_orders_filter !== '') {
    if ($has_orders_filter === '1') { // Usuarios con al menos una compra
        $sql_base .= " AND oc.total_compras > 0";
    } else { // Usuarios sin compras
        $sql_base .= " AND (oc.total_compras IS NULL OR oc.total_compras = 0)";
    }
}

// Validación y construcción de la ordenación
$allowed_sort = ['u.id', 'u.email', 'cl.nombres', 'cl.apellidos', 'total_compras'];
$sort_by = in_array($sort_by, $allowed_sort) ? $sort_by : 'u.id';
$sort_order = strtoupper($sort_order) === 'DESC' ? 'DESC' : 'ASC';

$sql_base .= " ORDER BY " . $sort_by . " " . $sort_order;

$stmt = $con->prepare($sql_base);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="styles/style.css">
</head>

<body class="bg-gray-100 min-h-screen p-4 sm:p-6 lg:p-8">
    <?php include "layout/layout-start.php"; ?>

    <h1 class="text-3xl font-bold text-gray-800 mb-6 border-b-2 pb-4">Gestión de Usuarios</h1>

    <?php if (!empty($msg)): ?>
        <div class="p-4 mb-4 text-sm text-gray-700 bg-gray-100 rounded-lg" role="alert">
            <?= htmlspecialchars($msg); ?>
        </div>
    <?php endif; ?>

    <form action="users.php" method="get" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4 items-end mb-6 p-4 bg-gray-50 rounded-lg border border-gray-200 shadow-sm">
        <div class="col-span-full md:col-span-2">
            <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Buscar</label>
            <input type="text" name="search" id="search" placeholder="Nombre o email..." value="<?= htmlspecialchars($search_term); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
        </div>

        <div>
            <label for="role" class="block text-sm font-medium text-gray-700 mb-1">Rol</label>
            <select name="role" id="role" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                <option value="">Todos</option>
                <option value="1" <?= ($role_filter_value === '1') ? 'selected' : ''; ?>>Administrador</option>
                <option value="0" <?= ($role_filter_value === '0') ? 'selected' : ''; ?>>Cliente</option>
            </select>
        </div>

        <div>
            <label for="activo" class="block text-sm font-medium text-gray-700 mb-1">Estado</label>
            <select name="activo" id="activo" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                <option value="">Todos</option>
                <option value="1" <?= ($active_filter_value === '1') ? 'selected' : ''; ?>>Activa</option>
                <option value="0" <?= ($active_filter_value === '0') ? 'selected' : ''; ?>>Pendiente</option>
            </select>
        </div>

        <div class="col-span-1 md:col-span-2 flex flex-row items-end gap-2 mt-auto">
            <div class="flex-1">
                <label for="has_orders" class="block text-sm font-medium text-gray-700 mb-1">Compras</label>
                <select name="has_orders" id="has_orders" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Todos</option>
                    <option value="1" <?= ($has_orders_filter === '1') ? 'selected' : ''; ?>>Con compras</option>
                    <option value="0" <?= ($has_orders_filter === '0') ? 'selected' : ''; ?>>Sin compras</option>
                </select>
            </div>
            <div class="flex gap-2">
                <a href="users.php" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-md transition duration-300 flex items-center justify-center">
                    <i class="fas fa-sync-alt"></i>
                </a>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-md transition duration-300 flex items-center justify-center">
                    <i class="fas fa-filter mr-2"></i>Filtrar
                </button>
            </div>
        </div>
    </form>

    <p class="text-gray-500 text-sm mb-4">Mostrando <?= count($users); ?> usuario(s)</p>

    <?php if (!empty($users)): ?>
        <div class="overflow-x-auto draggable-table-container">
            <table class="min-w-full divide-y divide-gray-200 shadow-sm rounded-lg overflow-hidden">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort_by=u.id&sort_order=<?= ($sort_by === 'u.id' && $sort_order === 'ASC') ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_term); ?>&role=<?= htmlspecialchars($role_filter_value); ?>&activo=<?= htmlspecialchars($active_filter_value); ?>&has_orders=<?= htmlspecialchars($has_orders_filter); ?>" class="flex items-center">
                                ID
                                <?php if ($sort_by === 'u.id'): ?>
                                    <span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort_by=cl.nombres&sort_order=<?= ($sort_by === 'cl.nombres' && $sort_order === 'ASC') ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_term); ?>&role=<?= htmlspecialchars($role_filter_value); ?>&activo=<?= htmlspecialchars($active_filter_value); ?>&has_orders=<?= htmlspecialchars($has_orders_filter); ?>" class="flex items-center">
                                Nombre Completo
                                <?php if ($sort_by === 'cl.nombres'): ?>
                                    <span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort_by=u.email&sort_order=<?= ($sort_by === 'u.email' && $sort_order === 'ASC') ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_term); ?>&role=<?= htmlspecialchars($role_filter_value); ?>&activo=<?= htmlspecialchars($active_filter_value); ?>&has_orders=<?= htmlspecialchars($has_orders_filter); ?>" class="flex items-center">
                                Email
                                <?php if ($sort_by === 'u.email'): ?>
                                    <span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort_by=total_compras&sort_order=<?= ($sort_by === 'total_compras' && $sort_order === 'ASC') ? 'DESC' : 'ASC'; ?>&search=<?= htmlspecialchars($search_term); ?>&role=<?= htmlspecialchars($role_filter_value); ?>&activo=<?= htmlspecialchars($active_filter_value); ?>&has_orders=<?= htmlspecialchars($has_orders_filter); ?>" class="flex items-center">
                                Compras
                                <?php if ($sort_by === 'total_compras'): ?>
                                    <span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rol</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($users as $user): ?>
                        <tr class="hover:bg-gray-50 transition duration-150 ease-in-out">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= htmlspecialchars($user['id']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($user['nombres'] . ' ' . $user['apellidos']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($user['email']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-semibold"><?= htmlspecialchars($user['total_compras']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php
                                $rolText = ($user['es_admin'] == 1) ? 'Administrador' : 'Cliente';
                                $rolClass = ($user['es_admin'] == 1) ? 'px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800' : 'px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800';
                                echo "<span class='{$rolClass}'>" . htmlspecialchars($rolText) . "</span>";
                                ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php
                                $activoText = ($user['activo'] == 1) ? 'Activa' : 'Pendiente';
                                $activoClass = ($user['activo'] == 1) ? 'px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800' : 'px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-orange-100 text-orange-800';
                                echo "<span class='{$activoClass}'>" . htmlspecialchars($activoText) . "</span>";
                                ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex items-center space-x-2">
                                    <a href="user_details.php?id=<?= htmlspecialchars($user['id']); ?>" class="text-blue-600 hover:text-blue-900 transition-colors">
                                        <i class="fas fa-edit"></i>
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
            <p>No se encontraron usuarios que coincidan con la búsqueda o los filtros. 😢</p>
        </div>
    <?php endif; ?>

    <?php include "layout/layout-end.php"; ?>
    <script src="js/table_drag_scroll.js" defer></script>
</body>

</html>