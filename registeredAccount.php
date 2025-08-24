<?php

require 'config/config.php';
require 'config/database.php';

$email = '';
$error = '';

if (isset($_GET['id']) && isset($_GET['token'])){
    $id = $_GET['id'];
    $token = $_GET['token'];
    $token_tmp = hash_hmac("sha1", $id, KEY_TOKEN);

    if ($token === $token_tmp){
        $db = new Database();
        $con = $db->connect();
        $sql = $con->prepare("SELECT email FROM usuarios WHERE id=? LIMIT 1");
        $sql->execute([$id]);
        $result = $sql->fetchAll(PDO::FETCH_ASSOC);
        $email = $result[0]['email'] ?? '';
    } else {
        $error = "Token inválido.";
    }
} else {
    $error = "Faltan parámetros.";
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cuenta Registrada - Drift Zone</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL; ?>/styles/basic.css">
</head>
<body class="bg-gray-950 text-gray-100 flex flex-col min-h-screen">
    <?php include "templates/header.php" ?>

    <main class="flex-grow flex items-center justify-center min-h-screen p-4 pt-[160px] pb-[100px]">
        <div class="bg-gray-900 rounded-lg p-8 md:p-16 text-center max-w-lg mx-auto shadow-xl">
            <?php if (!empty($email)){ ?>
                <div class="mb-6">
                    <i class="fa-solid fa-circle-check text-green-500 text-7xl"></i>
                </div>
                <h1 class="text-4xl md:text-5xl font-bold header-title mb-4">¡Registro Exitoso!</h1>
                <p class="text-lg md:text-xl text-gray-300 mb-8">
                    Para terminar de crear tu cuenta, debes activarla siguiendo las instrucciones que te enviamos al correo <br>
                    <i class="font-bold text-white"><?= htmlspecialchars($email); ?></i>
                </p>
                <a href="<?= getView('') ?>" class="gradient-neon-pink text-white font-bold py-3 px-8 rounded-full">
                    Ir a la página principal
                </a>
            <?php } else { ?>
                <div class="mb-6">
                    <i class="fa-solid fa-circle-xmark text-red-500 text-7xl"></i>
                </div>
                <h1 class="text-4xl md:text-5xl font-bold header-title mb-4">Ha ocurrido un error.</h1>
                <p class="text-lg md:text-xl text-gray-300 mb-8"><?= htmlspecialchars($error); ?></p>
                <a href="<?= getView('registro') ?>" class="gradient-neon-pink text-white font-bold py-3 px-8 rounded-full">
                    Volver al registro
                </a>
            <?php } ?>
        </div>
    </main>

    <?php include "templates/footer.php" ?>
</body>
</html>