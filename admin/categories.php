<?php

require '../config/config.php';
require '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['es_admin'] != 1) {
    header("Location: ../index.php");
    exit;
}

function isNull(array $data)
{
    foreach ($data as $value) {
        if (!isset($value) || $value === '') {
            return true;
        }
    }
    return false;
}

$db = new Database();
$con = $db->connect();

$msg = $_SESSION['msg'] ?? '';
unset($_SESSION['msg']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['token']) || !isset($_SESSION['token']) || $_POST['token'] !== $_SESSION['token']) {
        $_SESSION['msg'] = 'Error de seguridad: Token CSRF inválido.';
        header("Location: categories.php");
        exit;
    }
    unset($_SESSION['token']);

    if (isset($_POST['add_category'])) {
        $nombre = trim($_POST['nombre'] ?? '');
        $min_length = 3;
        $max_length = 50;

        if (isNull([$nombre])) {
            $msg = 'El nombre de la categoría no puede estar vacío.';
        } elseif (!preg_match('/^[a-zA-Z\s]+$/', $nombre)) {
            $msg = 'El nombre de la categoría solo puede contener letras y espacios.';
        } elseif (strlen($nombre) < $min_length) {
            $msg = 'El nombre de la categoría debe tener al menos ' . $min_length . ' caracteres.';
        } elseif (strlen($nombre) > $max_length) {
            $msg = 'El nombre de la categoría no puede exceder los ' . $max_length . ' caracteres.';
        } else {
            $sql = $con->prepare("INSERT INTO categorias (nombre) VALUES (?)");
            try {
                if ($sql->execute([$nombre])) {
                    $msg = 'Categoría añadida con éxito.';
                } else {
                    $msg = 'Error al añadir la categoría.';
                }
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    $msg = 'La categoría ya existe.';
                } else {
                    $msg = 'Error de base de datos: ' . $e->getMessage();
                }
            }
        }
    } elseif (isset($_POST['delete_category'])) {
        $id = $_POST['id'] ?? 0;
        if (is_numeric($id) && $id > 0) {
            // Verificar si hay productos asociados a esta categoría
            $sql_check = $con->prepare("SELECT COUNT(id) AS count FROM productos WHERE eliminado = 0 AND categoria = ?");
            $sql_check->execute([$id]);
            $result = $sql_check->fetch(PDO::FETCH_ASSOC);

            if ($result['count'] > 0) {
                $msg = 'No se puede eliminar esta categoría porque tiene ' . $result['count'] . ' productos asociados.';
            } else {
                $sql = $con->prepare("DELETE FROM categorias WHERE id = ?");
                if ($sql->execute([$id])) {
                    $msg = 'Categoría eliminada con éxito.';
                } else {
                    $msg = 'Error al eliminar la categoría.';
                }
            }
        } else {
            $msg = 'ID de categoría inválido.';
        }
    }
    $_SESSION['msg'] = $msg;
    header("Location: categories.php");
    exit;
}

$_SESSION['token'] = bin2hex(random_bytes(32));
$token = $_SESSION['token'];

// Lógica de ordenamiento
$sort_by = $_GET['sort_by'] ?? 'nombre';
$sort_order = $_GET['sort_order'] ?? 'ASC';

$valid_sort_columns = ['id', 'nombre', 'product_count'];
$sort_by = in_array($sort_by, $valid_sort_columns) ? $sort_by : 'nombre';
$sort_order = strtoupper($sort_order) === 'DESC' ? 'DESC' : 'ASC';

// Consulta para obtener las categorías y el recuento de productos
$sql = $con->prepare("SELECT c.id, c.nombre, COUNT(CASE WHEN p.eliminado = 0 THEN 1 ELSE NULL END) AS product_count FROM categorias c LEFT JOIN productos p ON c.id = p.categoria GROUP BY c.id ORDER BY " . $sort_by . " " . $sort_order);
$sql->execute();
$categories = $sql->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categorías | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="styles/style.css">
</head>

<body class="bg-gray-100 min-h-screen p-4 sm:p-6 lg:p-8">
    <?php include "layout/layout-start.php"; ?>

    <h1 class="text-3xl font-bold text-gray-800 mb-6 border-b-2 pb-4">Gestión de Categorías</h1>

    <?php if (!empty($msg)): ?>
        <div class="p-4 mb-4 text-sm text-gray-700 bg-gray-100 rounded-lg" role="alert">
            <?= htmlspecialchars($msg); ?>
        </div>
    <?php endif; ?>

    <div class="bg-white p-6 rounded-lg border border-gray-200 mb-6 w-full max-w-md mx-auto">
        <h3 class="text-xl font-semibold text-gray-700 mb-4">Añadir Nueva Categoría</h3>
        <form action="categories.php" method="post" class="space-y-4">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token); ?>">
            <div>
                <label for="nombre" class="block text-sm font-medium text-gray-700">Nombre de la Categoría</label>
                <input type="text" name="nombre" id="nombre" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" required>
            </div>
            <button type="submit" name="add_category" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-md transition duration-300 flex items-center justify-center">
                <i class="fas fa-plus mr-2"></i> Añadir Categoría
            </button>
        </form>
    </div>

    <h3 class="text-2xl font-semibold text-gray-800 mb-4">Categorías Existentes</h3>
        
    <p class="text-gray-500 text-sm mb-4">Mostrando <?= count($categories); ?> categoría(s)</p>

    <?php if (!empty($categories)): ?>
        <div class="overflow-x-auto draggable-table-container">
            <table class="min-w-full divide-y divide-gray-200 shadow-sm rounded-lg overflow-hidden">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort_by=id&sort_order=<?= ($sort_by === 'id' && $sort_order === 'ASC') ? 'DESC' : 'ASC'; ?>" class="flex items-center">
                                ID
                                <?php if ($sort_by === 'id'): ?>
                                    <span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort_by=nombre&sort_order=<?= ($sort_by === 'nombre' && $sort_order === 'ASC') ? 'DESC' : 'ASC'; ?>" class="flex items-center">
                                Nombre
                                <?php if ($sort_by === 'nombre'): ?>
                                    <span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort_by=product_count&sort_order=<?= ($sort_by === 'product_count' && $sort_order === 'ASC') ? 'DESC' : 'ASC'; ?>" class="flex items-center">
                                Productos
                                <?php if ($sort_by === 'product_count'): ?>
                                    <span class="ml-2 text-sm"><?= $sort_order === 'ASC' ? '▲' : '▼'; ?></span>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Acción</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($categories as $category): ?>
                        <tr class="hover:bg-gray-50 transition duration-150 ease-in-out">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= htmlspecialchars($category['id']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($category['nombre']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($category['product_count']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <form action="categories.php" method="post" class="inline-block" onsubmit="return confirm('¿Estás seguro de que quieres eliminar esta categoría?');">
                                    <input type="hidden" name="token" value="<?= htmlspecialchars($token); ?>">
                                    <input type="hidden" name="delete_category" value="1">
                                    <input type="hidden" name="id" value="<?= htmlspecialchars($category['id']); ?>">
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
            <p>No hay categorías registradas.</p>
        </div>
    <?php endif; ?>

    <?php include "layout/layout-end.php"; ?>
</body>

</html>