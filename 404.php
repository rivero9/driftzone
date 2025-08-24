<?php

http_response_code(404);
require 'config/config.php';

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="utf-8">
    <title>Error 404 - Página no encontrada</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL; ?>/styles/basic.css" media="screen">
</head>

<body class="bg-gray-950 text-gray-100">
    <?php include "templates/header.php"; ?>

    <main class="container mx-auto px-4 py-20 pt-40 flex items-center justify-center">
        <div class="bg-gray-900 rounded-lg p-10 text-center shadow-lg">
            <h1 class="text-9xl font-bold text-pink-500 mb-4">404</h1>
            <h2 class="text-3xl md:text-5xl font-bold header-title mb-6">Página no encontrada</h2>
            <p class="text-lg md:text-xl text-gray-400 mb-8">
                Lo sentimos, la página que estás buscando no existe o ha sido movida.
            </p>
            <a href="<?= SITE_URL; ?>" class="inline-block px-6 py-3 text-white font-bold rounded-full gradient-neon-pink transition-all duration-300 transform hover:scale-105">
                Volver a la página principal
            </a>
        </div>
    </main>

    <?php include "templates/footer.php"; ?>
</body>

</html>