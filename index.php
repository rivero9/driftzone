<?php

require "config/config.php";
require "config/database.php";

$db = new Database();
$con = $db->connect();

$stmt_top_products = $con->prepare("SELECT p.id, p.nombre, p.descripcion, p.precio, p.imagen, 
    c.nombre AS categoria, COALESCE(SUM(dc.cantidad), 0) AS total_vendido 
    FROM productos p 
    INNER JOIN categorias c 
    ON p.categoria = c.id 
    LEFT JOIN detalle_compra dc ON p.id = dc.id_producto 
    WHERE p.eliminado = 0 AND p.stock > 0 AND p.activo = 1
    GROUP BY p.id, p.nombre, p.descripcion, p.precio, p.imagen, c.nombre 
    ORDER BY total_vendido DESC
    LIMIT 4");
$stmt_top_products->execute();
$top_products = $stmt_top_products->fetchAll(PDO::FETCH_ASSOC);

$_SESSION['token_cart'] = bin2hex(random_bytes(32));
$token = $_SESSION['token_cart'];

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Drift Zone</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL; ?>/styles/basic.css">
    <script>
        const currency = "<?= htmlspecialchars(CURRENCY) ?>";
        const token = "<?= htmlspecialchars($token) ?>";
        const products = <?= json_encode($top_products); ?>;
        const baseUrl = "<?= SITE_URL ?>";
    </script>
    <script src="<?= SITE_URL; ?>/js/main.js" defer></script>
</head>

<body class="bg-gray-950 text-gray-100">
    <?php include "templates/header.php" ?>

    <section class="bg-[url('images/hero.jpg')] bg-cover bg-center relative h-screen min-h-[500px] flex items-center justify-center text-center">
        <div class="absolute inset-0 bg-cover bg-center" id="hero-bg-img">
            <div class="absolute inset-0 bg-black opacity-60"></div>
        </div>
        <div class="relative z-10 p-8 rounded-lg max-w-4xl">
            <h1 class="text-6xl font-extrabold header-title text-white">UNLEASH YOUR DRIFT</h1>
            <p class="mb-8 mt-4 text-xl md:text-2xl text-gray-200">Equipa tu auto con los mejores componentes JDM y rompe las reglas en la pista. El drift es arte.</p>
            <a href="<?= getView('productos') ?>" class="px-8 py-4 text-white font-bold rounded-full text-lg shadow-lg gradient-neon-pink">
                Explora los productos
            </a>
        </div>
    </section>

    <section class="container mx-auto px-4 py-20">
        <h2 class="text-5xl font-bold text-center mb-12 header-title">PRODUCTOS DESTACADOS</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
            <?php foreach ($top_products as $product): ?>

                <div class="product-card bg-gray-900 rounded-lg overflow-hidden">
                    <div class="relative h-48 overflow-hidden">
                        <?php if (!empty($product['imagen'])): ?>
                            <img src="<?= htmlspecialchars($product['imagen']); ?>" alt="<?= htmlspecialchars($product['nombre']); ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <div class="w-full h-full bg-gray-200 flex items-center justify-center text-gray-500 text-lg font-semibold">Sin imagen</div>
                        <?php endif; ?>
                        <div class="absolute inset-0 bg-gradient-to-t from-black via-transparent to-transparent opacity-70"></div>
                    </div>
                    <div class="p-6">
                        <h3 class="text-xl font-bold header-title w-full truncate"><?= htmlspecialchars($product['nombre']) ?></h3>
                        <p class="mt-2 text-gray-400 line-clamp-3 overflow-hidden text-ellipsis"><?= htmlspecialchars($product['descripcion']) ?></p>
                        <div class="mt-4 flex flex-col items-center">
                            <span class="text-3xl font-extrabold text-white"><?= htmlspecialchars($product['precio']) . CURRENCY ?></span>
                            <button data-id="<?= $product['id'] ?>" class="add-to-cart mt-4 px-6 py-2 text-white font-bold rounded-full gradient-neon-pink w-full"><i class="fas fa-cart-plus text-xl"></i> Guardar</button>
                            <button data-id="<?= $product['id'] ?>" class="show-product-details mt-2 px-6 py-2 text-white text-sm rounded-full bg-gray-800 w-full  border-t border-solid border-[#fff8]">Ver más</button>
                        </div>
                    </div>
                </div>

            <?php endforeach; ?>
        </div>
    </section>

    <section class="container mx-auto px-4 py-20">
        <h2 class="text-5xl font-bold text-center mb-12 header-title text-white">EXPLORA POR CATEGORÍA</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <div class="relative group rounded-lg overflow-hidden neon-box-shadow">
                <img src="<?= SITE_URL ?>/images/categoria-1.png" id="cat-img-1" alt="Suspensión" class="w-full h-64 object-cover transform group-hover:scale-105 transition-transform duration-300">
                <div class="absolute inset-0 bg-black opacity-60 group-hover:opacity-80 transition-opacity duration-300"></div>
                <div class="absolute inset-0 flex items-center justify-center">
                    <h3 class="text-4xl font-bold header-title text-white">Areodinámica</h3>
                </div>
            </div>
            <div class="relative group rounded-lg overflow-hidden neon-box-shadow">
                <img src="https://lh3.googleusercontent.com/aida-public/AB6AXuAWO4IlaSlK4YzElzld1WOsLVhYbB1Z8AKXXPMWSmaI7G8I0aTU6LFgbjpbwWBEXfZsX_Fy68yaBRZs_tYcE2JIWHlYsRYwEH5tsXflwwbnJOqIf8_5fp0h8Wr1LhRaBL50jDrmvm5X1KKmNPCqq_-ucN7FjjbkO7njZaP5WM5d_B4IxmwoULFBwCgrM5JXFvcyJVqcz3ZA-PJhkH4GxkpaVmL0YibeQGwfqEuyjeXtHfVZjZyh2R4zXcF2XeP_iRenU48BsU6Eq2kr" id="cat-img-2" alt="Llantas y Ruedas" class="w-full h-64 object-cover transform group-hover:scale-105 transition-transform duration-300">
                <div class="absolute inset-0 bg-black opacity-60 group-hover:opacity-80 transition-opacity duration-300"></div>
                <div class="absolute inset-0 flex items-center justify-center">
                    <h3 class="text-4xl font-bold header-title text-white">RUEDAS</h3>
                </div>
            </div>
            <div class="relative group rounded-lg overflow-hidden neon-box-shadow">
                <img src="https://lh3.googleusercontent.com/aida-public/AB6AXuAlk831KlVfIEbLFPfiqkMKVvBaUdL7mC3cVqlO3NqgB6KHhUya8MBXQe6Omk2rbOcUbeM61SFsu5_DwxBJwmUbV5i6sjAX_YJzhAbaBXHxuzIIFXXmwlF0r5G4_dtWohjfYGkpbAznBRGb4yHMXmtoxB8P_FRZfPOS5OXUkeJA4tHyVNAhrbn3sM9RpZS27GOUWVgNiyP53RDN2Zx_arz-8gH6kH1wbPwEvaNFVoyGu73OVj74EItJSiI68EHQVySwarQn-aL0v1o_" id="cat-img-3" alt="Volantes y Accesorios" class="w-full h-64 object-cover transform group-hover:scale-105 transition-transform duration-300">
                <div class="absolute inset-0 bg-black opacity-60 group-hover:opacity-80 transition-opacity duration-300"></div>
                <div class="absolute inset-0 flex items-center justify-center">
                    <h3 class="text-4xl font-bold header-title text-white">VOLANTES</h3>
                </div>
            </div>
        </div>
    </section>

    <section class="container mx-auto px-4 py-20">
        <div class="gradient-neon-pink hover:gradient-neon-btn rounded-lg p-[5px]">
            <div class="bg-gray-900 rounded-lg p-8 md:p-16 text-center">
                <h2 class="text-5xl font-bold mb-6 header-title">NUESTRA FILOSOFÍA</h2>
                <p class="text-xl max-w-3xl mx-auto text-gray-300">
                    En <b>DriftZone</b>, no solo vendemos piezas, celebramos la cultura. Somos un equipo de apasionados por el JDM, el arte del graffiti y la adrenalina del drift. Cada producto que ofrecemos es una declaración de estilo y rendimiento. Vive la experiencia, siente la calle, rompe los límites.
                </p>
            </div>
        </div>
    </section>
    <?php include "templates/footer.php" ?>

    <?php include "templates/product_modal.php" ?>
</body>

</html>