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

// Obtener categorías para los select
$categories = $con->query("SELECT id, nombre FROM categorias")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['token']) || !isset($_SESSION['token']) || $_POST['token'] !== $_SESSION['token']) {
        $_SESSION['msg'] = 'Error de seguridad: Token CSRF inválido.';
        header("Location: create_promotion.php");
        exit;
    }
    unset($_SESSION['token']);

    $codigo = trim($_POST['codigo'] ?? '');
    $tipo_descuento = $_POST['tipo_descuento'] ?? '';
    $valor = trim($_POST['valor'] ?? '');
    $monto_minimo = trim($_POST['monto_minimo'] ?? '');
    $fecha_inicio = trim($_POST['fecha_inicio'] ?? '');
    $fecha_fin = trim($_POST['fecha_fin'] ?? '');
    $categoria_id = !empty($_POST['categoria_id']) ? $_POST['categoria_id'] : NULL;
    $producto_id = !empty($_POST['producto_id_hidden']) ? $_POST['producto_id_hidden'] : NULL;

    // Validación principal
    if (isNull([$tipo_descuento, $valor, $fecha_inicio, $fecha_fin])) {
        $msg = 'Todos los campos obligatorios deben ser rellenados.';
    } elseif ($categoria_id !== NULL && $producto_id !== NULL) {
        $msg = 'No puedes seleccionar tanto una categoría como un producto para la misma promoción.';
    } elseif (!is_numeric($valor) || $valor <= 0) {
        $msg = 'El valor del descuento debe ser un número positivo.';
    } elseif ($tipo_descuento == 'porcentaje' && $valor > 100) {
        // Validación del 100% para porcentajes
        $msg = 'El descuento no puede ser mayor al 100%.';
    } elseif (!empty($monto_minimo) && (!is_numeric($monto_minimo) || $monto_minimo < 0)) {
        $msg = 'El monto mínimo debe ser un número positivo o cero.';
    } elseif (empty($codigo) && ($monto_minimo == '' || $monto_minimo == '0') && $categoria_id === NULL && $producto_id === NULL) {
        $msg = 'Para crear una promoción automática, debes especificar al menos un monto mínimo, una categoría o un producto.';
    } else {
        // Preparar y ejecutar la inserción
        $sql = $con->prepare("INSERT INTO promociones (codigo, tipo_descuento, valor, fecha_inicio, fecha_fin, monto_minimo, categoria_id, producto_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        try {
            if ($sql->execute([
                $codigo ?: NULL,
                $tipo_descuento,
                $valor,
                $fecha_inicio,
                $fecha_fin,
                $monto_minimo ?: NULL,
                $categoria_id,
                $producto_id
            ])) {
                $_SESSION['msg'] = 'Promoción añadida con éxito.';
            } else {
                $_SESSION['msg'] = 'Error al añadir la promoción.';
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $_SESSION['msg'] = 'El código de promoción ya existe.';
            } else {
                $_SESSION['msg'] = 'Error de base de datos: ' . $e->getMessage();
            }
        }
    }

    $_SESSION['msg'] = $msg;
    header("Location: promotions.php");
    exit;
}

$_SESSION['token'] = bin2hex(random_bytes(32));
$token = $_SESSION['token'];

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Promoción | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="styles/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/es.js"></script>
    <style>
        .loader-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(243, 244, 246, 0.8); /* bg-gray-100 con opacidad */
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 100;
        }

        .loader-card {
            background-color: #ffffff;
            padding: 2.5rem; /* p-10 */
            border-radius: 0.5rem; /* rounded-lg */
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05); /* shadow-xl */
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .loader-spinner {
            animation: spin 1.5s linear infinite;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        

        form label span div {
            display: none;
            opacity: 0;
        }

        form label span i:hover ~ div {
            display: inline-block;
            opacity: 1;
        }

    </style>
    <script src="js/create_promotion.js" defer></script>
</head>

<body class="bg-gray-100 min-h-screen p-4 sm:p-6 lg:p-8">
    <?php include "layout/layout-start.php"; ?>
    <div id="loader-container" class="loader-overlay hidden">
        <div class="loader-card">
            <svg class="loader-spinner h-12 w-12 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <p class="mt-4 text-gray-700 font-semibold">Validando y añadiendo promoción...</p>
        </div>
    </div>

    <div class="flex items-center justify-between mb-6 border-b-2 pb-4">
        <h1 class="text-3xl font-bold text-gray-800">Añadir Nueva Promoción</h1>
        <a href="promotions.php" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-md transition duration-300 flex items-center">
            <i class="fas fa-arrow-left mr-2"></i> Volver
        </a>
    </div>

    <?php if (!empty($msg)): ?>
        <div class="p-4 mb-4 text-sm text-green-700 bg-green-100 rounded-lg" role="alert">
            <?= htmlspecialchars($msg); ?>
        </div>
    <?php endif; ?>

    <div class="bg-white p-6 rounded-lg  max-w-2xl mx-auto border">
        <div id="general-errors" class="mb-4 hidden"></div>

        <form id="promotion-form" action="create_promotion.php" method="post" autocomplete="off" class="space-y-6">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token); ?>">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="fecha_inicio" class="block text-sm font-medium text-gray-700 mb-1">Fecha de Inicio <span class="font-bold text-gray-900">(Seleccione Fecha y Hora)</span></label>
                    <input type="datetime-local" name="fecha_inicio" id="fecha_inicio" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" required>
                    <p id="error-fecha_inicio" class="mt-1 text-red-500 text-sm hidden"></p>
                </div>
                <div>
                    <label for="fecha_fin" class="block text-sm font-medium text-gray-700 mb-1">Fecha de Fin <span class="font-bold text-gray-900">(Seleccione Fecha y Hora)</span></label>
                    <input type="datetime-local" name="fecha_fin" id="fecha_fin" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" required>
                    <p id="error-fecha_fin" class="mt-1 text-red-500 text-sm hidden"></p>
                </div>
            </div>

            <div>
                <label for="codigo" class="block text-sm font-medium text-gray-700 mb-1 flex items-center">
                    Código de Promoción (Opcional)
                    <span class="relative group ml-2">
                        <i class="fas fa-question-circle text-gray-400 cursor-pointer"></i>
                        <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-72 p-3 text-sm text-white bg-gray-800 rounded-md shadow-lg opacity-0 group-hover:opacity-100 transition-opacity duration-300 z-10">
                            Deja este campo vacío para crear una **promoción automática**.
                            <div class="absolute left-1/2 transform -translate-x-1/2 bottom-[-5px] w-0 h-0 border-l-4 border-l-transparent border-r-4 border-r-transparent border-t-4 border-t-gray-800"></div>
                        </div>
                    </span>
                </label>
                <input type="text" name="codigo" id="codigo" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                <p id="error-codigo" class="mt-1 text-red-500 text-sm hidden"></p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label for="tipo_descuento" class="block text-sm font-medium text-gray-700 mb-1">Tipo de Descuento</label>
                    <select name="tipo_descuento" id="tipo_descuento" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" required>
                        <option value="porcentaje">Porcentaje (%)</option>
                        <option value="fijo">Monto Fijo ($)</option>
                    </select>
                    <p id="error-tipo_descuento" class="mt-1 text-red-500 text-sm hidden"></p>
                </div>
                <div>
                    <label for="valor" class="block text-sm font-medium text-gray-700 mb-1">Valor</label>
                    <input type="number" name="valor" id="valor" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" step="0.01" min="0.01" required>
                    <p id="error-valor" class="mt-1 text-red-500 text-sm hidden"></p>
                </div>
            </div>

            <div>
                <label for="monto_minimo" class="block text-sm font-medium text-gray-700 mb-1 flex items-center">
                    Monto Mínimo (Opcional)
                    <span class="relative group ml-2">
                        <i class="fas fa-question-circle text-gray-400 cursor-pointer"></i>
                        <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-72 p-3 text-sm text-white bg-gray-800 rounded-md shadow-lg opacity-0 group-hover:opacity-100 transition-opacity duration-300 z-10">
                            Aplica el descuento solo si el total de la compra es igual o mayor a esta cantidad.
                            <div class="absolute left-1/2 transform -translate-x-1/2 bottom-[-5px] w-0 h-0 border-l-4 border-l-transparent border-r-4 border-r-transparent border-t-4 border-t-gray-800"></div>
                        </div>
                    </span>
                </label>
                <input type="number" name="monto_minimo" id="monto_minimo" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" step="0.01" min="0" value="">
                <p id="error-monto_minimo" class="mt-1 text-red-500 text-sm hidden"></p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label for="categoria_id" class="block text-sm font-medium text-gray-700 mb-1 flex items-center">
                        Categoría (Opcional)
                        <span class="relative group ml-2">
                            <i class="fas fa-question-circle text-gray-400 cursor-pointer"></i>
                            <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-72 p-3 text-sm text-white bg-gray-800 rounded-md shadow-lg opacity-0 group-hover:opacity-100 transition-opacity duration-300 z-10">
                                Aplica el descuento solo a los productos de esta categoría.
                                <div class="absolute left-1/2 transform -translate-x-1/2 bottom-[-5px] w-0 h-0 border-l-4 border-l-transparent border-r-4 border-r-transparent border-t-4 border-t-gray-800"></div>
                            </div>
                        </span>
                    </label>
                    <select name="categoria_id" id="categoria_id" class="disabled:bg-gray-200 disabled:text-gray-500 disabled:cursor-not-allowed mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Seleccione una categoría</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= htmlspecialchars($category['id']); ?>"><?= htmlspecialchars($category['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p id="error-categoria_id" class="mt-1 text-red-500 text-sm hidden"></p>
                </div>

                <div class="relative">
                    <label for="producto_search" class="block text-sm font-medium text-gray-700 mb-1 flex items-center">
                        Producto (Opcional)
                        <span class="relative group ml-2">
                            <i class="fas fa-question-circle text-gray-400 cursor-pointer"></i>
                            <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-72 p-3 text-sm text-white bg-gray-800 rounded-md shadow-lg opacity-0 group-hover:opacity-100 transition-opacity duration-300 z-10">
                                Escribe el nombre de un producto para aplicar el descuento solo a este.
                                <div class="absolute left-1/2 transform -translate-x-1/2 bottom-[-5px] w-0 h-0 border-l-4 border-l-transparent border-r-4 border-r-transparent border-t-4 border-t-gray-800"></div>
                            </div>
                        </span>
                    </label>
                    <input type="text" name="producto_search" id="producto_search" class="disabled:bg-gray-200 disabled:text-gray-500 disabled:cursor-not-allowed mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" placeholder="Escribe el nombre del producto...">
                    <input type="hidden" name="producto_id_hidden" id="producto_id_hidden">
                    <div id="autocomplete-list" class="absolute z-10 w-full bg-white border border-gray-300 mt-1 rounded-md shadow-lg max-h-48 overflow-auto hidden"></div>
                    <p id="error-producto_search" class="mt-1 text-red-500 text-sm hidden"></p>
                </div>
            </div>
            
            <div class="flex justify-end gap-4 mt-6">
                <a href="promotions.php" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-md transition duration-300 flex items-center">
                    <i class="fas fa-times-circle mr-2"></i> Cancelar
                </a>
                <button type="submit" name="add_promotion" id="submit-button" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-md transition duration-300 flex items-center justify-center">
                    <span id="submit-text"><i class="fas fa-plus-circle mr-2"></i> Añadir Promoción</span>
                    <span id="loader-text" class="hidden"><i class="fas fa-spinner fa-spin mr-2"></i> Validando...</span>
                </button>
            </div>
        </form>
    </div>

    <?php include "layout/layout-end.php"; ?>
</body>
</html>