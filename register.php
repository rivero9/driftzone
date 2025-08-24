<?php

require "config/config.php";

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Usuario - Drift Zone</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL; ?>/styles/basic.css">
    <script src="<?= SITE_URL; ?>/js/register.js" defer></script>
</head>

<body class="bg-gray-950 text-gray-100">
    <?php include "templates/header.php"; ?>

    <main class="flex items-center justify-center min-h-screen p-4 pt-[170px] pb-[100px]">
        <div class="relative w-full max-w-2xl mx-auto p-[5px] rounded-lg gradient-neon-pink">
            <div class="bg-gray-900 rounded-lg p-8 shadow-xl relative z-10">
                <h2 class="text-3xl font-bold text-center header-title mb-6">Registro de Usuario</h2>

                <div id="general-error" class="text-center text-pink-400 font-semibold text-sm mb-4"></div>

                <form id="register-form" method="POST" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="names" class="block text-sm font-medium text-gray-400 mb-1">Nombres:</label>
                            <div class="relative rounded-md shadow-sm">
                                <input type="text" id="names" name="names" class="w-full rounded-md bg-gray-800 border border-gray-700 text-gray-100 px-4 py-2 focus:ring-1 focus:ring-pink-500 focus:border-pink-500 transition-colors duration-300" required>
                                <span class="absolute right-0 top-0 mt-3 mr-4 text-gray-500"><i class="fas fa-id-card"></i></span>
                            </div>
                            <span id="names-error" class="error text-pink-400 font-semibold text-xs mt-1 block"></span>
                        </div>
                        <div>
                            <label for="surnames" class="block text-sm font-medium text-gray-400 mb-1">Apellidos:</label>
                            <div class="relative rounded-md shadow-sm">
                                <input type="text" id="surnames" name="surnames" class="w-full rounded-md bg-gray-800 border border-gray-700 text-gray-100 px-4 py-2 focus:ring-1 focus:ring-pink-500 focus:border-pink-500 transition-colors duration-300" required>
                                <span class="absolute right-0 top-0 mt-3 mr-4 text-gray-500"><i class="fas fa-id-card"></i></span>
                            </div>
                            <span id="surnames-error" class="error text-pink-400 font-semibold text-xs mt-1 block"></span>
                        </div>
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-400 mb-1">Correo Electrónico:</label>
                        <div class="relative rounded-md shadow-sm">
                            <input type="email" id="email" name="email" class="w-full rounded-md bg-gray-800 border border-gray-700 text-gray-100 px-4 py-2 focus:ring-1 focus:ring-pink-500 focus:border-pink-500 transition-colors duration-300" required>
                            <span class="absolute right-0 top-0 mt-3 mr-4 text-gray-500"><i class="fas fa-envelope"></i></span>
                        </div>
                        <span id="email-error" class="error text-pink-400 font-semibold text-xs mt-1 block"></span>
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-400 mb-1">Teléfono:</label>
                        <div class="relative rounded-md shadow-sm">
                            <input type="tel" id="phone" name="phone" class="w-full rounded-md bg-gray-800 border border-gray-700 text-gray-100 px-4 py-2 focus:ring-1 focus:ring-pink-500 focus:border-pink-500 transition-colors duration-300" required>
                            <span class="absolute right-0 top-0 mt-3 mr-4 text-gray-500"><i class="fas fa-phone"></i></span>
                        </div>
                        <span id="phone-error" class="error text-pink-400 font-semibold text-xs mt-1 block"></span>
                    </div>

                    <div>
                        <label for="ci" class="block text-sm font-medium text-gray-400 mb-1">Cédula de Identidad:</label>
                        <div class="relative rounded-md shadow-sm flex">
                            <select name="nationality" id="nationality" class="rounded-l-md bg-gray-800 border border-r-0 border-gray-700 text-gray-100 px-4 py-2 focus:ring-1 focus:ring-pink-500 focus:border-pink-500 transition-colors duration-300">
                                <option value="V">V</option>
                                <option value="E">E</option>
                                <option value="J">J</option>
                                <option value="G">G</option>
                                <option value="P">P</option>
                            </select>
                            <input type="text" id="ci" name="ci" class="w-full rounded-r-md bg-gray-800 border border-gray-700 text-gray-100 px-4 py-2 focus:ring-1 focus:ring-pink-500 focus:border-pink-500 transition-colors duration-300" required>
                            <span class="absolute right-0 top-0 mt-3 mr-4 text-gray-500"><i class="fas fa-fingerprint"></i></span>
                        </div>
                        <span id="ci-error" class="error text-pink-400 font-semibold text-xs mt-1 block"></span>
                    </div>

                    <div>
                        <label for="user" class="block text-sm font-medium text-gray-400 mb-1">Nombre de Usuario:</label>
                        <div class="relative rounded-md shadow-sm">
                            <input type="text" id="user" name="user" class="w-full rounded-md bg-gray-800 border border-gray-700 text-gray-100 px-4 py-2 focus:ring-1 focus:ring-pink-500 focus:border-pink-500 transition-colors duration-300" required>
                            <span class="absolute right-0 top-0 mt-3 mr-4 text-gray-500"><i class="fas fa-user"></i></span>
                        </div>
                        <span id="user-error" class="error text-pink-400 font-semibold text-xs mt-1 block"></span>
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-400 mb-1">Contraseña:</label>
                        <div class="relative rounded-md shadow-sm">
                            <input type="password" id="password" name="password" class="w-full rounded-md bg-gray-800 border border-gray-700 text-gray-100 px-4 py-2 pr-10 focus:ring-1 focus:ring-pink-500 focus:border-pink-500 transition-colors duration-300" required>
                            <span class="absolute right-0 top-0 mt-3 mr-4 text-gray-500 cursor-pointer" id="toggle-password"><i class="fas fa-eye-slash"></i></span>
                        </div>
                        <span id="password-error" class="error text-pink-400 font-semibold text-xs mt-1 block"></span>
                    </div>

                    <div>
                        <label for="re-password" class="block text-sm font-medium text-gray-400 mb-1">Confirmar Contraseña:</label>
                        <div class="relative rounded-md shadow-sm">
                            <input type="password" id="re-password" name="re-password" class="w-full rounded-md bg-gray-800 border border-gray-700 text-gray-100 px-4 py-2 pr-10 focus:ring-1 focus:ring-pink-500 focus:border-pink-500 transition-colors duration-300" required>
                            <span class="absolute right-0 top-0 mt-3 mr-4 text-gray-500 cursor-pointer" id="toggle-re-password"><i class="fas fa-eye-slash"></i></span>
                        </div>
                        <span id="re-password-error" class="error text-pink-400 font-semibold text-xs mt-1 block"></span>
                    </div>

                    <div>
                        <button type="submit" id="submit-btn" class="w-full flex justify-center py-2 px-4 border border-transparent rounded-full shadow-sm text-sm font-bold text-white gradient-neon-pink hover:gradient-neon-pink-hover focus:outline-none focus:ring-1 focus:ring-offset-2 focus:ring-pink-500">
                            <span id="button-text">Registrarme</span>
                            <span id="button-loader" class="hidden"><i class="fas fa-spinner fa-spin"></i></span>
                        </button>
                    </div>
                </form>
                <div class="mt-6 text-center text-sm space-y-2">
                    <p class="text-gray-400">¿Ya tienes una cuenta? <a href="<?= getView('iniciar-sesion') ?>" class="font-medium text-pink-500 hover:text-pink-400">Ingresar</a></p>
                </div>
            </div>
        </div>
    </main>
    <?php include "templates/footer.php"; ?>
</body>

</html>