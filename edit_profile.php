<?php

require 'config/config.php';
require 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . getView('iniciar-sesion'));
    exit;
}

// verificar el nombre de usuario
$username = $_GET['username'] ?? '';
$current_username_session = $_SESSION['user_name'] ?? '';

if ($username != $current_username_session) {
    header("Location: " . getView('404'));
    exit;
}

$db = new Database();
$con = $db->connect();
$user_id = $_SESSION['user_id'];

$sql = $con->prepare("SELECT u.usuario, u.email, c.nombres, c.apellidos, c.telefono, c.ci FROM usuarios u INNER JOIN clientes c ON u.id = c.id_usuario WHERE u.id = ? LIMIT 1");
$sql->execute([$user_id]);
$user_data = $sql->fetch(PDO::FETCH_ASSOC);

if (!$user_data) {
    header('Location: ' . getView($_SESSION['user_name']));
    exit;
}

// Asegurarse de tener un token CSRF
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
    <title>Editar Perfil - Drift Zone</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL; ?>/styles/basic.css">
    <script src="<?= SITE_URL; ?>/js/edit_profile.js" defer></script>
</head>

<body class="bg-gray-950 text-gray-100">
    <?php include "templates/header.php"; ?>

    <main class="container mx-auto px-4 py-20 pt-[130px] min-h-screen">
        <h1 class="text-5xl font-bold text-center mb-12 header-title text-white">Editar Perfil</h1>

        <div class="max-w-xl mx-auto bg-gray-900 rounded-lg shadow-xl p-8">
            <div id="alert-message" class="hidden rounded-lg p-4 mb-6"></div>

            <form id="editProfileForm" method="post">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token); ?>">

                <div class="mb-6">
                    <label for="usuario" class="block text-gray-400 font-medium mb-2">Nombre de Usuario:</label>
                    <input
                        type="text"
                        id="usuario"
                        name="usuario"
                        value="<?= htmlspecialchars($user_data['usuario']); ?>"
                        readonly
                        disabled
                        class="w-full px-4 py-3 rounded-lg bg-gray-800 border border-gray-700 text-gray-500 cursor-not-allowed">
                </div>

                <div class="mb-6">
                    <label for="email" class="block text-gray-400 font-medium mb-2">Correo Electrónico:</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= htmlspecialchars($user_data['email']); ?>"
                        required
                        class="w-full px-4 py-3 rounded-lg bg-gray-800 border border-gray-700 text-gray-100 placeholder-gray-400 focus:ring-1 focus:ring-pink-500 focus:border-pink-500">
                </div>

                <div class="mb-6">
                    <label for="nombres" class="block text-gray-400 font-medium mb-2">Nombres:</label>
                    <input
                        type="text"
                        id="nombres"
                        name="nombres"
                        value="<?= htmlspecialchars($user_data['nombres']); ?>"
                        required
                        class="w-full px-4 py-3 rounded-lg bg-gray-800 border border-gray-700 text-gray-100 placeholder-gray-400 focus:ring-1 focus:ring-pink-500 focus:border-pink-500">
                </div>

                <div class="mb-6">
                    <label for="apellidos" class="block text-gray-400 font-medium mb-2">Apellidos:</label>
                    <input
                        type="text"
                        id="apellidos"
                        name="apellidos"
                        value="<?= htmlspecialchars($user_data['apellidos']); ?>"
                        required
                        class="w-full px-4 py-3 rounded-lg bg-gray-800 border border-gray-700 text-gray-100 placeholder-gray-400 focus:ring-1 focus:ring-pink-500 focus:border-pink-500">
                </div>

                <div class="mb-6">
                    <label for="telefono" class="block text-gray-400 font-medium mb-2">Teléfono:</label>
                    <input
                        type="tel"
                        id="telefono"
                        name="telefono"
                        value="<?= htmlspecialchars($user_data['telefono']); ?>"
                        class="w-full px-4 py-3 rounded-lg bg-gray-800 border border-gray-700 text-gray-100 placeholder-gray-400 focus:ring-1 focus:ring-pink-500 focus:border-pink-500">
                </div>

                <div class="mb-6">
                    <label for="ci" class="block text-gray-400 font-medium mb-2">Cédula:</label>
                    <input
                        type="text"
                        id="ci"
                        name="ci"
                        value="<?= htmlspecialchars($user_data['ci']); ?>"
                        class="w-full px-4 py-3 rounded-lg bg-gray-800 border border-gray-700 text-gray-100 placeholder-gray-400 focus:ring-1 focus:ring-pink-500 focus:border-pink-500">
                </div>

                <div class="flex flex-wrap items-center justify-between mt-8 gap-4">
                    <button type="submit" class="px-8 py-3 font-bold rounded-full neon-box-shadow gradient-neon-pink hover:gradient-neon-btn transition-colors duration-200">
                        <i class="fas fa-save mr-2"></i> Guardar Cambios
                    </button>
                    <a href="<?= getView($_SESSION['user_name']) ?>" class="px-8 py-3 font-bold rounded-full bg-gray-800 border-t border-solid border-[#fff8] text-white hover:bg-gray-700 transition-colors duration-200">
                        <i class="fas fa-arrow-left mr-2"></i> Cancelar
                    </a>
                </div>
            </form>
        </div>
    </main>

    <?php include "templates/footer.php"; ?>
</body>

</html>