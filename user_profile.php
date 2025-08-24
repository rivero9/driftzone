<?php

require 'config/config.php';
require 'config/database.php';

// Redirigir si el usuario no ha iniciado sesión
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

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil de Usuario - Drift Zone</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL; ?>/styles/basic.css">
</head>
<body class="bg-gray-950 text-gray-100">
    <?php include "templates/header.php"; ?>

    <main class="container mx-auto px-4 py-20 pt-[130px] min-h-screen">
        <h1 class="text-5xl font-bold text-center mb-12 header-title text-white">Mi Perfil</h1>
        
        <div class="max-w-4xl mx-auto bg-gray-900 rounded-lg shadow-xl p-8">
            <?php if ($user_data): ?>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <div class="md:col-span-2">
                        <div class="p-6 bg-gray-800 rounded-lg shadow-md mb-6">
                            <h2 class="text-2xl font-bold mb-4 border-b border-gray-700 pb-2 text-white">Información Personal</h2>
                            <div class="space-y-4">
                                <div>
                                    <p class="text-gray-400 font-medium">Nombre Completo:</p>
                                    <p class="text-lg text-white font-semibold mt-1"><?= htmlspecialchars($user_data['nombres'] . ' ' . $user_data['apellidos']); ?></p>
                                </div>
                                <div>
                                    <p class="text-gray-400 font-medium">Nombre de Usuario:</p>
                                    <p class="text-lg text-white mt-1"><?= htmlspecialchars($user_data['usuario']); ?></p>
                                </div>
                                <div>
                                    <p class="text-gray-400 font-medium">Correo Electrónico:</p>
                                    <p class="text-lg text-white mt-1"><?= htmlspecialchars($user_data['email']); ?></p>
                                </div>
                                <div>
                                    <p class="text-gray-400 font-medium">Teléfono:</p>
                                    <p class="text-lg text-white mt-1"><?= htmlspecialchars($user_data['telefono']); ?></p>
                                </div>
                                <div>
                                    <p class="text-gray-400 font-medium">Cédula:</p>
                                    <p class="text-lg text-white mt-1"><?= htmlspecialchars($user_data['ci']); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex flex-col space-y-4">
                        <a href="<?= getView($_SESSION['user_name'].'/editar-perfil') ?>" class="w-full text-center px-6 py-3 font-bold rounded-full neon-box-shadow gradient-neon-pink hover:gradient-neon-btn transition-colors duration-200">
                            <i class="fas fa-edit mr-2"></i> Editar Perfil
                        </a>
                        <a href="<?= getView($_SESSION['user_name'].'/compras') ?>" class="w-full text-center px-6 py-3 font-bold rounded-full bg-gray-800 border-t border-solid border-[#fff8] text-white hover:bg-gray-700 transition-colors duration-200">
                            <i class="fas fa-shopping-bag mr-2"></i> Mis Compras
                        </a>
                        <a href="<?= getView('recuperar-contrasena') ?>" class="w-full text-center px-6 py-3 font-bold rounded-full bg-gray-800 border-t border-solid border-[#fff8] text-white hover:bg-gray-700 transition-colors duration-200">
                            <i class="fas fa-key mr-2"></i> Cambiar Contraseña
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="bg-red-900 bg-opacity-30 border border-red-700 rounded-lg p-6 text-center text-red-300">
                    <p class="font-bold text-lg">⚠️ Error: No se encontraron datos del perfil.</p>
                    <p class="mt-2">Por favor, intenta recargar la página o contacta a soporte.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <?php include "templates/footer.php"; ?>
</body>
</html>