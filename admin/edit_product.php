<?php

require '../config/config.php';
require '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['es_admin'] != 1) {
    header("Location: ../index.php");
    exit;
}

$db = new Database();
$con = $db->connect();

$id = $_GET['id'] ?? null;
if (!$id || !is_numeric($id)) {
    $_SESSION['msg'] = 'ID de producto no válido.';
    header("Location: products.php");
    exit;
}

// Obtener datos del producto a editar
$sql_product = $con->prepare("SELECT id, nombre, descripcion, precio, stock, categoria, activo, imagen FROM productos WHERE id = ? AND eliminado = 0 LIMIT 1");
$sql_product->execute([$id]);
$product = $sql_product->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    $_SESSION['msg'] = 'Producto no encontrado o ya ha sido eliminado.';
    header("Location: products.php");
    exit;
}

// Obtener todas las categorías para el select
$sql_categories = $con->prepare("SELECT id, nombre FROM categorias ORDER BY nombre ASC");
$sql_categories->execute();
$categories = $sql_categories->fetchAll(PDO::FETCH_ASSOC);

// Recuperar datos y errores de la sesión si existen
$msg = $_SESSION['msg'] ?? '';
$formData = $_SESSION['form_data'] ?? [];
unset($_SESSION['msg']);
unset($_SESSION['form_data']);

// Si hay datos de un intento fallido, los usamos en lugar de los de la base de datos
if (!empty($formData)) {
    $product = array_merge($product, $formData);
}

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
    <title>Editar Producto | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="styles/style.css">
    <script src="js/products.js" defer></script>
</head>

<body class="p-3 bg-gray-100 min-h-screen body-with-fixed-header">
    <?php include "layout/layout-start.php"; ?>

        <h1 class="text-3xl font-bold text-gray-800 mb-6 border-b-2 pb-4">Editar Producto: <?= htmlspecialchars($product['nombre']); ?></h1>
        
        <?php if (!empty($msg)): ?>
            <div class="p-4 mb-4 text-m text-gray-700 bg-gray-100 rounded-lg" role="alert">
                <?= $msg; ?>
            </div>
        <?php endif; ?>
        
        <div class="p-6 rounded-lg max-w-2xl mx-auto">
            <div id="general-errors" class="mb-4 hidden"></div>

            <form id="product-form" action="lessons/product_handler.php" method="post" enctype="multipart/form-data" autocomplete="off">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token); ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?= htmlspecialchars($product['id']); ?>">
                <input type="hidden" name="current_image" value="<?= htmlspecialchars($product['imagen']); ?>">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div class="space-y-4">
                        <div>
                            <label for="nombre" class="block text-sm font-medium text-gray-700">Nombre</label>
                            <input type="text" name="nombre" id="nombre" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" required value="<?= htmlspecialchars($product['nombre']); ?>">
                            <p id="error-nombre" class="mt-1 text-red-500 text-sm hidden"></p>
                        </div>

                        <div>
                            <label for="precio" class="block text-sm font-medium text-gray-700">Precio</label>
                            <input type="number" name="precio" id="precio" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" step="0.01" required value="<?= htmlspecialchars($product['precio']); ?>">
                            <p id="error-precio" class="mt-1 text-red-500 text-sm hidden"></p>
                        </div>

                        <div>
                            <label for="stock" class="block text-sm font-medium text-gray-700">Stock</label>
                            <input type="number" name="stock" id="stock" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" required value="<?= htmlspecialchars($product['stock']); ?>">
                            <p id="error-stock" class="mt-1 text-red-500 text-sm hidden"></p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label for="descripcion" class="block text-sm font-medium text-gray-700">Descripción</label>
                            <textarea name="descripcion" id="descripcion" rows="4" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" required><?= htmlspecialchars($product['descripcion']); ?></textarea>
                            <p id="error-descripcion" class="mt-1 text-red-500 text-sm hidden"></p>
                        </div>

                        <div>
                            <label for="categoria" class="block text-sm font-medium text-gray-700">Categoría</label>
                            <select name="categoria" id="categoria" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" required>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= htmlspecialchars($category['id']); ?>" <?= ($product['categoria'] == $category['id']) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($category['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p id="error-categoria" class="mt-1 text-red-500 text-sm hidden"></p>
                        </div>
                    </div>
                </div>
                                
                <div class="mt-6 border-t pt-6">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 items-center">
                        <div>
                            <label for="imagen" class="block text-sm font-medium text-gray-700">Imagen del Producto</label>
                            <input type="file" name="imagen" id="imagen" accept="image/jpeg, image/png" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                            <p id="error-imagen" class="mt-1 text-red-500 text-sm hidden"></p>
                            <?php if (!empty($product['imagen'])): ?>
                                <div class="mt-4 flex items-center space-x-4">
                                    <p class="text-sm text-gray-500">Imagen actual:</p>
                                    <img src="../<?= htmlspecialchars($product['imagen']); ?>" alt="Imagen actual del producto" class="w-20 h-20 object-cover rounded-md border border-gray-200">
                                </div>
                            <?php endif; ?>
                        </div>
                                
                        <div class="flex items-center">
                            <input type="checkbox" name="activo" id="activo" class="h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" <?= ($product['activo'] == 1) ? 'checked' : ''; ?>>
                            <label for="activo" class="ml-2 block text-sm text-gray-900">Producto activo</label>
                        </div>
                    </div>
                </div>
                                
                <div class="mt-6 flex justify-end space-x-4">
                    <a href="products.php" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-6 rounded-lg transition duration-300">
                        <i class="fas fa-times mr-2"></i>Cancelar
                    </a>
                    <button type="submit" name="action" value="update" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded-lg transition duration-300">
                        <i class="fas fa-edit mr-2"></i>Actualizar Producto
                    </button>
                </div>
            </form>
        </div>

    <?php include "layout/layout-end.php"; ?>
</body>

</html>