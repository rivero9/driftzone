<?php

require 'config/config.php';
require 'config/database.php';
require 'lessons/client_functions.php';

$db = new Database();
$con = $db->connect();

$id = $_GET['id'] ?? '';
$token = $_GET['token'] ?? '';

$success = validateToken($id, $token, $con);

/**
 * Valida un token de activación y activa la cuenta de un usuario.
 *
 * @param string $id El ID del usuario.
 * @param string $token El token de activación recibido por correo.
 * @param PDO $con La conexión a la base de datos.
 * @return bool Retorna true si la cuenta fue activada exitosamente, de lo contrario, false.
 */
function validateToken($id, $token, $con) {
    if (empty($id) || empty($token)) {
        return false;
    }
    
    $sqlCheck = $con->prepare("SELECT id FROM usuarios WHERE id=? AND token_activation=? AND activo=0 LIMIT 1");
    $sqlCheck->execute([$id, $token]);
    $userRow = $sqlCheck->fetch(PDO::FETCH_ASSOC);

    if ($userRow === false) {
        return false;
    }

    $sqlUpdate = $con->prepare("UPDATE usuarios SET token_activation=?, activo=1 WHERE id=?");

    return $sqlUpdate->execute(['', $id]);
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activar cuenta - Drift Zone</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL; ?>/styles/basic.css">
</head>
<body class="bg-gray-950 text-gray-100 flex flex-col min-h-screen">
    <?php include "templates/header.php" ?>

    <main class="flex-grow flex items-center justify-center min-h-screen p-4 pt-[160px] pb-[100px]">
        <div class="bg-gray-900 rounded-lg p-8 md:p-16 text-center max-w-lg mx-auto shadow-xl">
            <?php if ($success){ ?>
                <div class="mb-6">
                    <i class="fa-solid fa-circle-check text-green-500 text-7xl"></i>
                </div>
                <h1 class="text-4xl md:text-5xl font-bold header-title mb-4">¡Felicidades!</h1>
                <p class="text-lg md:text-xl text-gray-300 mb-8">
                    Tu cuenta ha sido activada correctamente. Ahora puedes iniciar sesión para comenzar a explorar nuestros productos.
                </p>
                <a href="<?= getView('iniciar-sesion') ?>" class="inline-block px-8 py-3 text-white font-bold rounded-full text-lg shadow-lg gradient-neon-pink">
                    Iniciar sesión
                </a>
            <?php } else { ?>
                <div class="mb-6">
                    <i class="fa-solid fa-circle-xmark text-red-500 text-7xl"></i>
                </div>
                <h1 class="text-4xl md:text-5xl font-bold header-title mb-4">Error</h1>
                <p class="text-lg md:text-xl text-gray-300 mb-8">
                    El enlace de activación es inválido, ha expirado o la cuenta ya está activa.
                </p>
                <a href="<?= getView('') ?>" class="inline-block px-8 py-3 text-white font-bold rounded-full text-lg shadow-lg gradient-neon-pink">
                    Ir al inicio
                </a>
            <?php } ?>
        </div>
    </main>
    
    <?php include "templates/footer.php" ?>
</body>
</html>