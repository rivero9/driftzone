<?php

require "config/config.php";
require "config/database.php";

$db = new Database();
$con = $db->connect();

$stmt_all_products = $con->prepare("SELECT p.id, p.nombre, p.descripcion, p.precio, p.imagen, 
    c.nombre AS categoria, c.id AS categoria_id, COALESCE(SUM(dc.cantidad), 0) AS total_vendido 
    FROM productos p 
    INNER JOIN categorias c ON p.categoria = c.id 
    LEFT JOIN detalle_compra dc ON p.id = dc.id_producto 
    WHERE p.eliminado = 0 AND p.stock > 0 AND p.activo = 1
    GROUP BY p.id, p.nombre, p.descripcion, p.precio, p.imagen, c.nombre, c.id
    ORDER BY p.nombre ASC");
$stmt_all_products->execute();
$all_products = $stmt_all_products->fetchAll(PDO::FETCH_ASSOC);

$stmt_categories = $con->prepare("SELECT id, nombre FROM categorias ORDER BY nombre ASC");
$stmt_categories->execute();
$all_categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);


$_SESSION['token_cart'] = bin2hex(random_bytes(32));
$token = $_SESSION['token_cart'];

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productos - Drift Zone</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL; ?>/styles/basic.css">
    <script>
        const currency = "<?= htmlspecialchars(CURRENCY) ?>";
        const token = "<?= htmlspecialchars($token) ?>";
        const products = <?= json_encode($all_products); ?>;
        const allCategories = <?= json_encode($all_categories); ?>;
        const baseUrl = "<?= SITE_URL ?>";
    </script>
    <script src="<?= SITE_URL; ?>/js/main.js" defer></script>
    <script src="<?= SITE_URL; ?>/js/products.js" defer></script>
</head>

<body class="bg-gray-950 text-gray-100">
    <?php include "templates/header.php" ?>

    <section class="min-h-[40vw] bg-gray-950 bg-[url('<?= SITE_URL ?>/images/4.jpg')] bg-cover bg-top bg-no-repeat px-4 py-20 pt-[160px] text-center">
        <h1 class="text-6xl font-extrabold header-title text-white">TODOS LOS PRODUCTOS</h1>
    </section>

    <main class="container mx-auto px-4 py-8 pb-[100px]">
        <div class="flex flex-col md:flex-row items-center justify-between mb-8 space-y-4 md:space-y-0 gap-2.5">
            <input type="text" id="product-search" placeholder="Buscar productos..." class="w-full md:w-1/3 p-2 rounded-lg bg-gray-800 border border-gray-700 text-gray-100 focus:outline-none focus:ring-1 focus:ring-pink-500">
            
            <div class="flex items-center space-x-4">
                <label for="sort-by" class="text-sm font-medium text-gray-400">Ordenar por:</label>
                <select id="sort-by" class="p-2 rounded-lg bg-gray-800 border border-gray-700 text-gray-100 focus:outline-none focus:ring-1 focus:ring-pink-500">
                    <option value="default">Por defecto</option>
                    <option value="price-asc">Precio: más bajo</option>
                    <option value="price-desc">Precio: más alto</option>
                    <option value="name-asc">Nombre: A-Z</option>
                    <option value="name-desc">Nombre: Z-A</option>
                </select>
            </div>

            <div class="flex items-center space-x-4">
                <label for="category-select" class="text-sm font-medium text-gray-400">Categoría:</label>
                <select id="category-select" class="p-2 rounded-lg bg-gray-800 border border-gray-700 text-gray-100 focus:outline-none focus:ring-1 focus:ring-pink-500">
                    </select>
            </div>

        </div>

        <div id="product-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
            </div>

    </main>
    
    <?php include "templates/footer.php" ?>
    <?php include "templates/product_modal.php" ?>

</body>

</html>