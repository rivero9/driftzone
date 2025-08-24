<?php
require '../config/config.php';
require '../config/database.php';

$db = new Database();
$con = $db->connect();

if (!isset($_SESSION['user_id']) || $_SESSION['es_admin'] != 1) {
    header("Location: ../index.php");
    exit;
}

$msg = $_SESSION['msg'] ?? '';
unset($_SESSION['msg']);

$sortColumn = $_GET['sort'] ?? 'nombre';
$sortDirection = $_GET['direction'] ?? 'asc';
$search = $_GET['search'] ?? '';

// Construir la consulta SQL
$sql = "SELECT id, codigo_sucursal, nombre, direccion, ciudad, estado, telefono, activa FROM mrw_sucursales";

// Filtrar por búsqueda
if (!empty($search)) {
    $search = "%" . trim($search) . "%";
    $sql .= " WHERE codigo_sucursal LIKE ? OR nombre LIKE ? OR ciudad LIKE ? OR estado LIKE ?";
}

// Validar y ordenar los datos
$allowedColumns = ['codigo_sucursal', 'nombre', 'ciudad', 'estado', 'activa'];
if (in_array($sortColumn, $allowedColumns)) {
    $sortDirection = (strtolower($sortDirection) === 'desc') ? 'DESC' : 'ASC';
    $sql .= " ORDER BY {$sortColumn} {$sortDirection}";
} else {
    $sql .= " ORDER BY nombre ASC";
}

try {
    $stmt = $con->prepare($sql);
    if (!empty($search)) {
        $stmt->execute([$search, $search, $search, $search]);
    } else {
        $stmt->execute();
    }
    $sucursales = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $sucursales = [];
    $msg = "Error al cargar las sucursales: " . $e->getMessage();
}

$sucursales_count = count($sucursales);


// Generar un nuevo token para protección CSRF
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
    <title>Direcciones de envío | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="styles/style.css">
</head>

<body class="bg-gray-100 min-h-screen p-4 sm:p-6 lg:p-8">
    <?php include "layout/layout-start.php"; ?>

    <div class="flex items-center justify-between mb-6 border-b-2 pb-4">
        <h1 class="text-3xl font-bold text-gray-800">Gestión de Sucursales MRW</h1>
        <a href="create_mrw_sucursal.php" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-md transition duration-300 flex items-center">
            <i class="fas fa-plus mr-2"></i>
            Agregar Sucursal
        </a>
    </div>

    <?php if (!empty($msg)): ?>
        <div class="p-4 mb-4 text-sm text-gray-700 bg-gray-100 rounded-lg" role="alert">
            <?= htmlspecialchars($msg); ?>
        </div>
    <?php endif; ?>

    <div class="mt-6">
        <div class="mb-4 flex items-center justify-between">
            <p class="text-gray-600">Mostrando <?= $sucursales_count; ?> sucursal(es)</p>
            <form action="mrw_sucursales.php" method="GET" class="flex items-center space-x-2">
                <input type="text" name="search" placeholder="Filtrar por nombre, ciudad, código..." value="<?= htmlspecialchars($_GET['search'] ?? ''); ?>" class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                <button type="submit" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-md transition duration-300">
                    <i class="fas fa-search"></i>
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <?php
                        function sort_icon($column, $currentSort, $currentDirection) {
                            if ($column === $currentSort) {
                                return $currentDirection === 'asc' ? '<i class="fas fa-sort-up ml-1"></i>' : '<i class="fas fa-sort-down ml-1"></i>';
                            }
                            return '<i class="fas fa-sort ml-1 text-gray-400"></i>';
                        }
                        ?>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort=codigo_sucursal&direction=<?= $sortColumn === 'codigo_sucursal' && $sortDirection === 'asc' ? 'desc' : 'asc'; ?>&search=<?= htmlspecialchars($_GET['search'] ?? ''); ?>" class="flex items-center">
                                Código <?= sort_icon('codigo_sucursal', $sortColumn, $sortDirection); ?>
                            </a>
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort=nombre&direction=<?= $sortColumn === 'nombre' && $sortDirection === 'asc' ? 'desc' : 'asc'; ?>&search=<?= htmlspecialchars($_GET['search'] ?? ''); ?>" class="flex items-center">
                                Nombre <?= sort_icon('nombre', $sortColumn, $sortDirection); ?>
                            </a>
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort=ciudad&direction=<?= $sortColumn === 'ciudad' && $sortDirection === 'asc' ? 'desc' : 'asc'; ?>&search=<?= htmlspecialchars($_GET['search'] ?? ''); ?>" class="flex items-center">
                                Ciudad <?= sort_icon('ciudad', $sortColumn, $sortDirection); ?>
                            </a>
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort=estado&direction=<?= $sortColumn === 'estado' && $sortDirection === 'asc' ? 'desc' : 'asc'; ?>&search=<?= htmlspecialchars($_GET['search'] ?? ''); ?>" class="flex items-center">
                                Estado <?= sort_icon('estado', $sortColumn, $sortDirection); ?>
                            </a>
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort=activa&direction=<?= $sortColumn === 'activa' && $sortDirection === 'asc' ? 'desc' : 'asc'; ?>&search=<?= htmlspecialchars($_GET['search'] ?? ''); ?>" class="flex items-center">
                                Activa <?= sort_icon('activa', $sortColumn, $sortDirection); ?>
                            </a>
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($sucursales)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 text-center">
                                No se encontraron sucursales.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($sucursales as $sucursal): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?= htmlspecialchars($sucursal['codigo_sucursal']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?= htmlspecialchars($sucursal['nombre']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?= htmlspecialchars($sucursal['ciudad']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?= htmlspecialchars($sucursal['estado']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $sucursal['activa'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                        <?= $sucursal['activa'] ? 'Sí' : 'No'; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <a href="create_mrw_sucursal.php?id=<?= htmlspecialchars($sucursal['id']); ?>" class="text-blue-600 hover:text-blue-900 mr-4">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="lessons/mrw_sucursales_handler.php?action=delete&id=<?= htmlspecialchars($sucursal['id']); ?>&token=<?= htmlspecialchars($token); ?>" onclick="return confirm('¿Estás seguro de que deseas eliminar esta sucursal?')" class="text-red-600 hover:text-red-900">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php include "layout/layout-end.php"; ?>
</body>

</html>