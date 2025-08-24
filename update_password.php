<?php

require 'config/config.php';
require 'config/database.php';

// Iniciamos la variable de mensaje
$message = ["type" => "error", "text" => "Ha ocurrido un error inesperado."];
$db = new Database();
$con = $db->connect();

// Validar la sesión
$id = $_SESSION['reset_user_id'] ?? null;
$token = $_SESSION['reset_token'] ?? null;

if (empty($id) || empty($token)) {
    $_SESSION['flash_message'] = ["type" => "error", "text" => "El enlace de restablecimiento es inválido o ha expirado. Por favor, solicita uno nuevo."];
    header("Location: " .  getView('recuperar-contrasena'));
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $password = $_POST['password'] ?? null;
    $cPassword = $_POST['cPassword'] ?? null;
    $error = null;

    // Validar las contraseñas
    if (empty($password) || empty($cPassword)) $error = "Las contraseñas no pueden estar vacías.";
    elseif ($password != $cPassword) $error = "Las contraseñas no coinciden.";

    if ($error != null) {
        $_SESSION['error_password'] = $error;
        $_SESSION['input_password'] = $password;
        $_SESSION['input_confirm_password'] = $cPassword;
        header("Location: " . getView("cambiar-contrasena/".$_SESSION['reset_user_id']."/".$_SESSION['reset_token']));
        exit;
    }
    else {
        // Verificar el token nuevamente para mayor seguridad
        $sql = $con->prepare("SELECT id FROM usuarios WHERE id = ? AND token_password_reset = ? LIMIT 1");
        $sql->execute([$id, $token]);
        $user = $sql->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Hashear y actualizar la contraseña
            $hashPassword = password_hash($password, PASSWORD_DEFAULT);
            $sqlUpdate = $con->prepare("UPDATE usuarios SET password = ?, token_password_reset = NULL, password_reset_expire = NULL WHERE id = ?");
            
            if ($sqlUpdate->execute([$hashPassword, $id])) {
                // Limpiar la sesión
                unset($_SESSION['reset_user_id']);
                unset($_SESSION['reset_token']);
                
                $message = ["type" => "success", "text" => "¡Tu contraseña ha sido actualizada exitosamente! Ahora puedes iniciar sesión."];
            } else {
                $message = ["type" => "error", "text" => "Ocurrió un error al actualizar la contraseña. Por favor, inténtalo de nuevo."];
            }
        } else {
            $message = ["type" => "error", "text" => "El enlace de restablecimiento es inválido o ha expirado. Por favor, solicita uno nuevo."];
        }
    }
} else {
    // Si la solicitud no es POST, mostramos un error genérico
    $message = ["type" => "error", "text" => "Método de solicitud no permitido."];
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contraseña Actualizada - Drift Zone</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL; ?>/styles/basic.css">
</head>
<body class="bg-gray-950 text-gray-100">
    <?php include "templates/header.php"; ?>

    <main class="container mx-auto px-4 pb-20 pt-[160px] min-h-screen flex items-center justify-center">
        <div class="max-w-lg w-full bg-gray-900 rounded-lg shadow-xl p-8 text-center">
            <?php 
            $is_success = $message['type'] === 'success';
            $alert_class = $is_success
                ? "bg-green-800 bg-opacity-30 text-green-300" 
                : "bg-red-800 bg-opacity-30 text-red-300";
            ?>
            <div class="rounded-lg p-6 mb-6 <?= $alert_class; ?>" role="alert">
                <?php if ($is_success): ?>
                    <i class="fas fa-check-circle text-4xl mb-4"></i>
                    <p class="font-bold text-lg"><?= htmlspecialchars($message['text']); ?></p>
                <?php else: ?>
                    <i class="fas fa-exclamation-triangle text-4xl mb-4"></i>
                    <p class="font-bold text-lg"><?= htmlspecialchars($message['text']); ?></p>
                <?php endif; ?>
            </div>
            
            <?php if ($is_success): ?>
                <a href="<?= getView('iniciar-sesion') ?>" class="inline-block w-auto px-8 py-3 font-bold rounded-full neon-box-shadow gradient-neon-pink hover:gradient-neon-btn transition-colors duration-200">
                    <i class="fas fa-sign-in-alt mr-2"></i> Iniciar Sesión
                </a>
            <?php else: ?>
                <a href="<?= getView('recuperar-contrasena') ?>" class="inline-block w-auto px-8 py-3 font-bold rounded-full neon-box-shadow gradient-neon-pink hover:gradient-neon-btn transition-colors duration-200">
                    <i class="fas fa-redo-alt mr-2"></i> Solicitar nuevo enlace
                </a>
            <?php endif; ?>
        </div>
    </main>

    <?php include "templates/footer.php"; ?>
</body>
</html>