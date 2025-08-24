<?php

require '../config/config.php';
require '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['es_admin'] != 1) {
    header("Location: ../index.php");
    exit;
}

$db = new Database();
$con = $db->connect();

$user_id = $_GET['id'] ?? null;

if (!$user_id || !is_numeric($user_id)) {
    $_SESSION['msg'] = 'ID de usuario no válido.';
    header("Location: users.php");
    exit;
}

// Obtener los datos del usuario y del cliente con un LEFT JOIN
$sql = "SELECT u.id, u.email, u.es_admin, u.activo, cl.nombres, cl.apellidos, cl.ci, cl.telefono, cl.fecha_creacion 
        FROM usuarios u 
        LEFT JOIN clientes cl ON u.id = cl.id_usuario
        WHERE u.id = ? LIMIT 1";

$stmt = $con->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $_SESSION['msg'] = 'Usuario no encontrado.';
    header("Location: users.php");
    exit;
}

$sql = "SELECT u.id, u.email, u.es_admin, u.activo, cl.nombres, cl.apellidos, cl.ci, cl.telefono, cl.fecha_creacion, COALESCE(oc.total_compras, 0) as total_compras
        FROM usuarios u 
        LEFT JOIN clientes cl ON u.id = cl.id_usuario

        LEFT JOIN (
            SELECT id_usuario, COUNT(id) AS total_compras
            FROM compra
            GROUP BY id_usuario
        ) oc ON u.id = oc.id_usuario

        WHERE u.id = ? LIMIT 1";

        
// $sql_base = "SELECT u.id, u.email, u.es_admin, u.activo, cl.nombres, cl.apellidos,
//                      COALESCE(oc.total_compras, 0) as total_compras
//              FROM usuarios u
//              LEFT JOIN clientes cl ON u.id = cl.id_usuario
//              LEFT JOIN (
//                  SELECT id_usuario, COUNT(id) AS total_compras
//                  FROM compra
//                  GROUP BY id_usuario
//              ) oc ON u.id = oc.id_usuario
//              WHERE 1=1";

$stmt = $con->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Generar un nuevo token para protección CSRF
if (!isset($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}
$token = $_SESSION['token'];

$msg = $_SESSION['msg'] ?? '';
unset($_SESSION['msg']);

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles de Usuario | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="styles/style.css">
</head>

<body class="bg-gray-100 min-h-screen p-4 sm:p-6 lg:p-8">
    <?php include "layout/layout-start.php"; ?>

        <h1 class="text-3xl font-bold text-gray-800 mb-6 border-b-2 pb-4">Detalles de Usuario</h1>
        
        <?php if (!empty($msg)): ?>
            <div class="p-4 mb-4 text-sm text-gray-700 bg-gray-100 rounded-lg" role="alert">
                <?= htmlspecialchars($msg); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white p-6 rounded-lg border border-gray-200">
                <h3 class="text-xl font-semibold text-gray-700 mb-4">Información Personal</h3>
                <div class="space-y-2 text-gray-600">
                    <p><strong>ID:</strong> <span class="text-gray-900"><?= htmlspecialchars($user['id']); ?></span></p>
                    <p><strong>Email:</strong> <span class="text-gray-900"><?= htmlspecialchars($user['email']); ?></span></p>
                    <p><strong>Nombre:</strong> <span class="text-gray-900"><?= htmlspecialchars($user['nombres'] ?? 'N/A'); ?></span></p>
                    <p><strong>Apellido:</strong> <span class="text-gray-900"><?= htmlspecialchars($user['apellidos'] ?? 'N/A'); ?></span></p>
                    <p><strong>Cédula (CI):</strong> <span class="text-gray-900"><?= htmlspecialchars($user['ci'] ?? 'N/A'); ?></span></p>
                    <p><strong>Teléfono:</strong> <span class="text-gray-900"><?= htmlspecialchars($user['telefono'] ?? 'N/A'); ?></span></p>
                    <p><strong>Fecha de Creación:</strong> <span class="text-gray-900"><?= htmlspecialchars($user['fecha_creacion'] ?? 'N/A'); ?></span></p>
                    <p><strong>Número de compras:</strong> <span class="text-gray-900">#<?= htmlspecialchars($user['total_compras']); ?></span></p>
                    <p>
                        <strong>Estado de la cuenta:</strong>
                        <?php
                            $activoText = ($user['activo'] == 1) ? 'Activa' : 'Pendiente';
                            $activoClass = ($user['activo'] == 1) ? 'px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800' : 'px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-orange-100 text-orange-800';
                            echo "<span class='{$activoClass}'>" . htmlspecialchars($activoText) . "</span>";
                        ?>
                    </p>
                </div>
            </div>

            <div class="bg-white p-6 rounded-lg border border-gray-200">
                <h3 class="text-xl font-semibold text-gray-700 mb-4">Gestión de Rol</h3>
                <p class="mb-4">
                    <strong>Rol Actual:</strong>
                    <?php
                        $rolText = ($user['es_admin'] == 1) ? 'Administrador' : 'Cliente';
                        $rolClass = ($user['es_admin'] == 1) ? 'px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800' : 'px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800';
                        echo "<span class='{$rolClass}'>" . htmlspecialchars($rolText) . "</span>";
                    ?>
                </p>

                <form action="lessons/user_handler.php" method="post" class="space-y-4">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token); ?>">
                    <input type="hidden" name="action" value="update_role">
                    <input type="hidden" name="user_id" value="<?= htmlspecialchars($user['id']); ?>">
                    
                    <div>
                        <label for="new_role" class="block text-sm font-medium text-gray-700">Cambiar Rol a:</label>
                        <select name="new_role" id="new_role" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            <option value="0" <?= ($user['es_admin'] == 0) ? 'selected' : ''; ?>>Cliente</option>
                            <option value="1" <?= ($user['es_admin'] == 1) ? 'selected' : ''; ?>>Administrador</option>
                        </select>
                    </div>
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-md transition duration-300 flex items-center justify-center">
                        <i class="fas fa-user-edit mr-2"></i> Actualizar Rol
                    </button>
                </form>
            </div>
        </div>

    <?php include "layout/layout-end.php"; ?>
</body>

</html>