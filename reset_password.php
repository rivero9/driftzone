<?php

require 'config/config.php';
require 'config/database.php';

$db = new Database();
$con = $db->connect();
$message = "";

// Obtener id y token de la URL
$id = $_GET['id'] ?? '';
$token = $_GET['token'] ?? '';

// Redirigir si no hay id o token
if (empty($id) || empty($token)) {
    header("Location: " .  getView('recuperar-contrasena'));
    exit;
}

// 1. Validar el token y la fecha de expiración
$sql = $con->prepare("SELECT id FROM usuarios WHERE id = ? AND token_password_reset = ? AND password_reset_expire > NOW() LIMIT 1");
$sql->execute([$id, $token]);
$user = $sql->fetch(PDO::FETCH_ASSOC);

if ($user) {
    $_SESSION['reset_user_id'] = $id;
    $_SESSION['reset_token'] = $token;
} else {
    $message = "El enlace de restablecimiento es inválido o ha expirado. Por favor, solicita uno nuevo.";
}

$error = null;
$confirmPassword = null;
$password = null;

if (isset($_SESSION['error_password'])) {
    $error = $_SESSION['error_password'];
    $password = $_SESSION['input_password'];
    $confirmPassword = $_SESSION['input_confirm_password'];

    unset($_SESSION['error_password']);
    unset($_SESSION['input_password']);
    unset($_SESSION['input_confirm_password']);
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer Contraseña - Drift Zone</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL; ?>/styles/basic.css">
</head>

<body class="bg-gray-950 text-gray-100">
    <?php include "templates/header.php"; ?>

    <main class="container mx-auto px-4 pt-[160px] pb-20 min-h-screen flex items-center justify-center">
        <div class="max-w-md w-full bg-gray-900 rounded-lg shadow-xl p-8">
            <?php if ($user) : ?>
                <?php if ($error != null): ?>
                    <div class="rounded-lg p-4 mb-6 bg-red-800 bg-opacity-30 text-red-300" role="alert">
                        <p class="text-lg"><?= htmlspecialchars($error); ?></p>
                    </div>
                <?php endif; ?>
                <h1 class="text-3xl font-bold text-center mb-6 header-title text-white">Restablecer Contraseña</h1>
                <p class="text-center text-gray-400 mb-6">Ingresa tu nueva contraseña a continuación.</p>

                <form action="<?= getView('actualizar-contrasena') ?>" method="post" id="resetPasswordForm">
                    <div class="mb-6 relative">
                        <label for="password" class="block text-gray-400 font-medium mb-2">Nueva Contraseña</label>
                        <input type="password" id="password" name="password" <?php if ($password != null) echo "value='$password'" ?> required class="w-full px-4 py-3 rounded-lg bg-gray-800 border border-gray-700 text-gray-100 placeholder-gray-400 focus:ring-1 focus:ring-pink-500 focus:border-pink-500 pr-10">
                        <span class="password-toggle absolute inset-y-0 right-0 top-[31px] pr-3 flex items-center cursor-pointer text-gray-400 hover:text-white">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                    <div class="mb-6 relative">
                        <label for="cPassword" class="block text-gray-400 font-medium mb-2">Confirmar Contraseña</label>
                        <input type="password" id="cPassword" name="cPassword" <?php if ($confirmPassword != null) echo "value='$confirmPassword'" ?> required class="w-full px-4 py-3 rounded-lg bg-gray-800 border border-gray-700 text-gray-100 placeholder-gray-400 focus:ring-1 focus:ring-pink-500 focus:border-pink-500 pr-10">
                        <span class="password-toggle absolute inset-y-0 right-0 top-[31px] pr-3 flex items-center cursor-pointer text-gray-400 hover:text-white">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                    <button type="submit" id="submitBtn" class="w-full px-6 py-3 font-bold rounded-full neon-box-shadow gradient-neon-pink hover:gradient-neon-btn transition-colors duration-200">
                        Actualizar Contraseña
                    </button>
                </form>

            <?php else: ?>
                <div class="rounded-lg p-4 mb-6 bg-red-800 bg-opacity-30 text-red-300" role="alert">
                    <p class="font-bold text-lg mb-2">Error de Enlace</p>
                    <p><?= htmlspecialchars($message); ?></p>
                </div>
                <a href="<?= getView('recuperar-contrasena') ?>" class="w-full text-center block px-6 py-3 font-bold rounded-full neon-box-shadow gradient-neon-pink hover:gradient-neon-btn transition-colors duration-200">
                    Solicitar nuevo enlace
                </a>
            <?php endif; ?>
        </div>
    </main>

    <?php include "templates/footer.php"; ?>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const passwordToggles = document.querySelectorAll('.password-toggle');

            passwordToggles.forEach(toggle => {
                toggle.addEventListener('click', () => {
                    const input = toggle.previousElementSibling;
                    const icon = toggle.querySelector('i');

                    // Toggle the type attribute
                    const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
                    input.setAttribute('type', type);

                    // Toggle the eye icon
                    icon.classList.toggle('fa-eye');
                    icon.classList.toggle('fa-eye-slash');
                });
            });
        });
    </script>

</body>

</html>