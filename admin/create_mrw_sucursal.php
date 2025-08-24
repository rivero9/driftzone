<?php
require '../config/config.php';
require '../config/database.php';

$db = new Database();
$con = $db->connect();

if (!isset($_SESSION['user_id']) || $_SESSION['es_admin'] != 1) {
    header("Location: ../index.php");
    exit;
}

$id = $_GET['id'] ?? null;
$title = 'Agregar Sucursal MRW';
$sucursal = [
    'codigo_sucursal' => '',
    'nombre' => '',
    'direccion' => '',
    'ciudad' => '',
    'estado' => '',
    'telefono' => '',
    'activa' => 1,
];
$msg = '';
$form_errors = [];

if ($id) {
    $title = 'Editar Sucursal MRW';
    $sql = $con->prepare("SELECT id, codigo_sucursal, nombre, direccion, ciudad, estado, telefono, activa FROM mrw_sucursales WHERE id = ?");
    $sql->execute([$id]);
    $sucursal = $sql->fetch(PDO::FETCH_ASSOC);
    if (!$sucursal) {
        $_SESSION['msg'] = 'Sucursal no encontrada.';
        header('Location: mrw_sucursales.php');
        exit;
    }
}

// Lógica para guardar la sucursal (Validación del lado del servidor)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    $codigo_sucursal = trim($_POST['codigo_sucursal'] ?? '');
    $nombre = trim($_POST['nombre'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $ciudad = trim($_POST['ciudad'] ?? '');
    $estado = trim($_POST['estado'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $activa = (int)($_POST['activa'] ?? 0);

    // Reinicia los datos del formulario con los valores enviados para mantener el estado
    $sucursal = [
        'id' => $id,
        'codigo_sucursal' => $codigo_sucursal,
        'nombre' => $nombre,
        'direccion' => $direccion,
        'ciudad' => $ciudad,
        'estado' => $estado,
        'telefono' => $telefono,
        'activa' => $activa,
    ];

    // Validación de PHP
    if (empty($codigo_sucursal)) { $form_errors['codigo_sucursal'] = 'El código de sucursal es obligatorio.'; }
    else if (mb_strlen($codigo_sucursal) > 10) { $form_errors['codigo_sucursal'] = 'El código no puede exceder los 10 caracteres.'; }
    else if (!is_numeric($codigo_sucursal)) { $form_errors['codigo_sucursal'] = 'El código de sucursal es obligatorio.'; }

    if (empty($nombre)) { $form_errors['nombre'] = 'El nombre es obligatorio.'; }
    else if (mb_strlen($nombre) > 100) { $form_errors['nombre'] = 'El nombre no puede exceder los 100 caracteres.'; }

    if (empty($direccion)) { $form_errors['direccion'] = 'La dirección es obligatoria.'; }

    if (empty($ciudad)) { $form_errors['ciudad'] = 'La ciudad es obligatoria.'; }
    else if (mb_strlen($ciudad) > 100) { $form_errors['ciudad'] = 'La ciudad no puede exceder los 100 caracteres.'; }

    if (empty($estado)) { $form_errors['estado'] = 'El estado es obligatorio.'; }
    else if (mb_strlen($estado) > 100) { $form_errors['estado'] = 'El estado no puede exceder los 100 caracteres.'; }

    if (!empty($telefono) && !preg_match('/^\d{4}-\d{7}$/', $telefono)) {
        $form_errors['telefono'] = 'Formato de teléfono no válido. Ejemplo: 0412-1234567';
    }

    if (empty($form_errors)) {
        try {
            if ($id) {
                // Actualizar
                $sql_check = $con->prepare("SELECT id FROM mrw_sucursales WHERE codigo_sucursal = ? AND id != ?");
                $sql_check->execute([$codigo_sucursal, $id]);
                if ($sql_check->fetch()) {
                    $form_errors['codigo_sucursal'] = 'Ya existe una sucursal con ese código.';
                } else {
                    $sql = $con->prepare("UPDATE mrw_sucursales SET codigo_sucursal = ?, nombre = ?, direccion = ?, ciudad = ?, estado = ?, telefono = ?, activa = ? WHERE id = ?");
                    $sql->execute([$codigo_sucursal, $nombre, $direccion, $ciudad, $estado, $telefono, $activa, $id]);
                    $_SESSION['msg'] = 'Sucursal actualizada con éxito.';
                    header('Location: mrw_sucursales.php');
                    exit;
                }
            } else {
                // Crear
                $sql_check = $con->prepare("SELECT id FROM mrw_sucursales WHERE codigo_sucursal = ?");
                $sql_check->execute([$codigo_sucursal]);
                if ($sql_check->fetch()) {
                    $form_errors['codigo_sucursal'] = 'Ya existe una sucursal con ese código.';
                } else {
                    $sql = $con->prepare("INSERT INTO mrw_sucursales (codigo_sucursal, nombre, direccion, ciudad, estado, telefono, activa) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $sql->execute([$codigo_sucursal, $nombre, $direccion, $ciudad, $estado, $telefono, $activa]);
                    $_SESSION['msg'] = 'Sucursal agregada con éxito.';
                    header('Location: mrw_sucursales.php');
                    exit;
                }
            }
        } catch (PDOException $e) {
            $msg = 'Error en la operación: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title); ?> | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="styles/style.css">
    <style>
        .loader-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(243, 244, 246, 0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 100;
        }

        .loader-card {
            background-color: #ffffff;
            padding: 2.5rem;
            border-radius: 0.5rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .loader-spinner {
            animation: spin 1.5s linear infinite;
        }

        @keyframes spin {
            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }
    </style>
    <script src="js/create_mrw_sucursal.js" defer></script>
</head>

<body class="bg-gray-100 min-h-screen p-4 sm:p-6 lg:p-8">
    <?php include "layout/layout-start.php"; ?>

    <div id="loader-container" class="loader-overlay hidden">
        <div class="loader-card">
            <svg class="loader-spinner h-12 w-12 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <p class="mt-4 text-gray-700 font-semibold">Guardando sucursal...</p>
        </div>
    </div>

    <div class="flex items-center justify-between mb-6 border-b-2 pb-4">
        <h1 class="text-3xl font-bold text-gray-800"><?= htmlspecialchars($title); ?></h1>
        <a href="mrw_sucursales.php" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-md transition duration-300 flex items-center">
            <i class="fas fa-arrow-left mr-2"></i> Volver
        </a>
    </div>

    <?php if (!empty($msg)): ?>
    <div class="p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg" role="alert">
        <i class="fas fa-exclamation-triangle mr-2"></i><?= htmlspecialchars($msg); ?>
    </div>
    <?php endif; ?>

    <div class="bg-white p-6 rounded-lg max-w-2xl mx-auto border">
        <form action="create_mrw_sucursal.php<?= $id ? '?id=' . htmlspecialchars($id) : '' ?>" method="post" class="space-y-6" id="sucursal-form">
            <?php if ($id): ?>
            <input type="hidden" name="id" value="<?= htmlspecialchars($id); ?>">
            <?php endif; ?>

            <div>
                <label for="codigo_sucursal" class="block text-sm font-medium text-gray-700 mb-1">Código de Sucursal</label>
                <input type="text" name="codigo_sucursal" id="codigo_sucursal" value="<?= htmlspecialchars($sucursal['codigo_sucursal']); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" required maxlength="10">
                <p id="error-codigo_sucursal" class="mt-1 text-red-500 text-sm <?= isset($form_errors['codigo_sucursal']) ? '' : 'hidden' ?>">
                    <?= htmlspecialchars($form_errors['codigo_sucursal'] ?? ''); ?>
                </p>
            </div>

            <div>
                <label for="nombre" class="block text-sm font-medium text-gray-700 mb-1">Nombre</label>
                <input type="text" name="nombre" id="nombre" value="<?= htmlspecialchars($sucursal['nombre']); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" required maxlength="100">
                <p id="error-nombre" class="mt-1 text-red-500 text-sm <?= isset($form_errors['nombre']) ? '' : 'hidden' ?>">
                    <?= htmlspecialchars($form_errors['nombre'] ?? ''); ?>
                </p>
            </div>

            <div>
                <label for="direccion" class="block text-sm font-medium text-gray-700 mb-1">Dirección</label>
                <input type="text" name="direccion" id="direccion" value="<?= htmlspecialchars($sucursal['direccion']); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" required>
                <p id="error-direccion" class="mt-1 text-red-500 text-sm <?= isset($form_errors['direccion']) ? '' : 'hidden' ?>">
                    <?= htmlspecialchars($form_errors['direccion'] ?? ''); ?>
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="ciudad" class="block text-sm font-medium text-gray-700 mb-1">Ciudad</label>
                    <input type="text" name="ciudad" id="ciudad" value="<?= htmlspecialchars($sucursal['ciudad']); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" required>
                    <p id="error-ciudad" class="mt-1 text-red-500 text-sm <?= isset($form_errors['ciudad']) ? '' : 'hidden' ?>">
                        <?= htmlspecialchars($form_errors['ciudad'] ?? ''); ?>
                    </p>
                </div>
                <div>
                    <label for="estado" class="block text-sm font-medium text-gray-700 mb-1">Estado</label>
                    <input type="text" name="estado" id="estado" value="<?= htmlspecialchars($sucursal['estado']); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" required>
                    <p id="error-estado" class="mt-1 text-red-500 text-sm <?= isset($form_errors['estado']) ? '' : 'hidden' ?>">
                        <?= htmlspecialchars($form_errors['estado'] ?? ''); ?>
                    </p>
                </div>
            </div>

            <div>
                <label for="telefono" class="block text-sm font-medium text-gray-700 mb-1">Teléfono (opcional)</label>
                <input type="text" name="telefono" id="telefono" value="<?= htmlspecialchars($sucursal['telefono']); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" placeholder="Ej: 0412-1234567">
                <p id="error-telefono" class="mt-1 text-red-500 text-sm <?= isset($form_errors['telefono']) ? '' : 'hidden' ?>">
                    <?= htmlspecialchars($form_errors['telefono'] ?? ''); ?>
                </p>
            </div>

            <div class="flex items-center">
                <input type="checkbox" name="activa" id="activa" value="1" <?= $sucursal['activa'] ? 'checked' : ''; ?> class="h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                <label for="activa" class="ml-2 block text-sm text-gray-900">Activa</label>
            </div>

            <div class="flex justify-end gap-4 mt-6">
                <a href="mrw_sucursales.php" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-md transition duration-300 flex items-center">
                    <i class="fas fa-times-circle mr-2"></i> Cancelar
                </a>
                <button type="submit" id="submit-button" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-md transition duration-300 flex items-center justify-center">
                    <span id="submit-text"><i class="fas fa-save mr-2"></i> Guardar</span>
                    <span id="loader-text" class="hidden"><i class="fas fa-spinner fa-spin mr-2"></i> Procesando...</span>
                </button>
            </div>
        </form>
    </div>

    <?php include "layout/layout-end.php"; ?>
    <script>
        <?php if (!empty($form_errors)): ?>
        Object.keys(<?= json_encode($form_errors) ?>).forEach(field => {
            showError(field, <?= json_encode($form_errors) ?>[field]);
        });
        scrollToErrors();
        <?php endif; ?>
    </script>
</body>

</html>