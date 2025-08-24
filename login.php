<?php

require "config/config.php";

if (isset($_SESSION['user_id'])) {
  header("Location: " . getView(''));
  exit;
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Iniciar sesión - Drift Zone</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="<?= SITE_URL; ?>/styles/basic.css">
</head>

<body class="bg-gray-950 text-gray-100">
  <?php include "templates/header.php"; ?>

  <main class="flex items-center justify-center min-h-screen p-4 pt-[170px] pb-[100px]">
    <div class="relative w-full max-w-md mx-auto p-[5px] rounded-lg gradient-neon-pink">
      <div class="bg-gray-900 rounded-lg p-8 shadow-xl relative z-10">
        <h2 class="text-3xl font-bold text-center header-title mb-6">Iniciar sesión</h2>

        <div id="general-error" class="error text-center text-pink-400 font-semibold text-sm mb-4"></div>

        <form id="login-form" method="post" autocomplete="off" class="space-y-6">
          <input type="hidden" name="process" value="<?= $process ?>">

          <div>
            <label for="email" class="block text-sm font-medium text-gray-400 mb-1">Email</label>
            <div class="relative rounded-md shadow-sm">
              <input type="email" name="email" id="email" class="block w-full rounded-md bg-gray-800 border border-gray-700 text-gray-100 px-4 py-2 transition-colors duration-300" required>
              <span class="absolute right-0 top-0 mt-3 mr-4 text-gray-500"><i class="fas fa-envelope"></i></span>
            </div>
            <span id="email-error" class="error text-pink-400 font-semibold text-xs mt-1 block"></span>
          </div>

          <div>
            <label for="password" class="block text-sm font-medium text-gray-400 mb-1">Contraseña</label>
            <div class="relative rounded-md shadow-sm">
              <input type="password" name="password" id="password" class="block w-full rounded-md bg-gray-800 border border-gray-700 text-gray-100 px-4 py-2 transition-colors duration-300" required>
              <span class="absolute right-0 top-0 mt-3 mr-4 text-gray-500 cursor-pointer" id="toggle-password"><i class="fas fa-eye-slash"></i></span>
            </div>
            <span id="password-error" class="error text-pink-400 font-semibold text-xs mt-1 block"></span>
          </div>

          <div class="form_content-btn">
            <button type="submit" id="submit-btn" class="w-full flex justify-center py-2 px-4 border border-transparent rounded-full shadow-sm text-sm font-bold text-white gradient-neon-pink hover:gradient-neon-pink-hover focus:outline-none focus:ring-1 focus:ring-offset-2 focus:ring-pink-500">
              <span id="button-text">Ingresar</span>
              <span id="button-loader" class="hidden"><i class="fas fa-spinner fa-spin"></i></span>
            </button>
          </div>
        </form>

        <div class="mt-6 text-center text-sm space-y-2">
          <a href="<?= getView('recuperar-contrasena') ?>" class="block text-pink-500 hover:text-pink-400">¿Olvidaste tu contraseña?</a>
          <p class="text-gray-400">¿No tienes una cuenta? <a href="<?= getView('registro') ?>" class="font-medium text-pink-500 hover:text-pink-400">Registrarse</a></p>
        </div>
      </div>
    </div>
  </main>
  <script src="<?= SITE_URL; ?>/js/login.js" defer></script>
  <?php include "templates/footer.php"; ?>
</body>

</html>