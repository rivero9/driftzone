<?php
require 'config/config.php';
require 'config/database.php';
require 'lessons/client_functions.php';
require 'lessons/mailer.php';

$message = [];
$db = new Database();
$con = $db->connect();

// Generar o verificar el token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 1. Manejar el mensaje de la sesión
if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validar el token CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['flash_message'] = ["type" => "error", "text" => "Error de seguridad. Por favor, recarga la página."];
    } else {
        $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);

        if (empty($email)) {
            $_SESSION['flash_message'] = ["type" => "error", "text" => "El email no puede estar vacío."];
        } else {
            $sql = $con->prepare("SELECT id FROM usuarios WHERE email = ? LIMIT 1");
            $sql->execute([$email]);
            $user = $sql->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                $user_id = $user['id'];
                $token = generateToken();
                $expire_date = date("Y-m-d H:i:s", strtotime('+1 hour'));

                $sqlUpdate = $con->prepare("UPDATE usuarios SET token_password_reset = ?, password_reset_expire = ? WHERE id = ?");

                if ($sqlUpdate->execute([$token, $expire_date, $user_id])) {

                    $asunto = "Solicitud de recuperación de contraseña - ". SITE_NAME;
                    $url = getView("cambiar-contrasena/$user_id/$token");

                    $content = '<h4>Hola,</h4>';
                    $content .= '<p>Has solicitado restablecer la contraseña para tu cuenta de <b'. SITE_NAME .'</b>. Si no realizaste esta solicitud, por favor ignora este correo. Tu cuenta permanecerá segura.</p>';
                    $content .= '<p>Para crear una nueva contraseña, haz clic en el siguiente botón:</p>';
                    $content .= '<p style="text-align: center;"><a href="' . htmlspecialchars($url) . '" class="button">Restablecer Contraseña</a></p>';
                    $content .= '<p>Para tu seguridad, este enlace es válido por **1 hora** y solo puede ser utilizado una vez.</p>';
                    $content .= '<p>Atentamente,</p>';
                    $content .= '<p>El equipo de'. SITE_NAME .'</p>';

                    $mailer = new Mailer();
                    
                    if ($mailer->sendEmailWithTemplate($email, $asunto, $content)) {
                        $_SESSION['flash_message'] = ["type" => "success", "text" => "Se ha enviado un enlace de recuperación a tu correo electrónico. Por favor, revisa tu bandeja de entrada."];
                    } else {
                        $_SESSION['flash_message'] = ["type" => "error", "text" => "Error al enviar el correo de recuperación. Inténtalo de nuevo más tarde."];
                    }
                } else {
                    $_SESSION['flash_message'] = ["type" => "error", "text" => "Ocurrió un error al procesar tu solicitud. Por favor, inténtalo de nuevo."];
                }
            } else {
                $_SESSION['flash_message'] = ["type" => "success", "text" => "Si la dirección de correo electrónico está registrada, recibirás un enlace para restablecer tu contraseña."];
            }
        }
    }
    // Redirección para evitar reenvío del formulario
    header("Location: " .  getView('recuperar-contrasena'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña - Drift Zone</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL; ?>/styles/basic.css">
</head>

<body class="bg-gray-950 text-gray-100">
    <?php include "templates/header.php"; ?>

    <main class="container mx-auto px-4 pb-20 pt-[160px] min-h-screen flex items-center justify-center">
        <div class="max-w-md w-full bg-gray-900 rounded-lg shadow-xl p-8">
            <h1 class="text-3xl font-bold text-center mb-6 header-title text-white">Recuperar Contraseña</h1>
            <p class="text-center text-gray-400 mb-6">Ingresa tu dirección de correo electrónico y te enviaremos un enlace para restablecer tu contraseña.</p>

            <?php
            if (!empty($message)):
                $alert_class = ($message['type'] == "success")
                    ? "bg-green-800 bg-opacity-30 text-green-300"
                    : "bg-red-800 bg-opacity-30 text-red-300";
            ?>
                <div class="rounded-lg p-4 mb-6 <?= $alert_class; ?>" role="alert">
                    <?= htmlspecialchars($message['text']); ?>
                </div>
            <?php endif; ?>

            <form action="<?= getView('recuperar-contrasena') ?>" method="post" id="forgotPasswordForm">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">
                <div class="mb-6">
                    <label for="email" class="block text-gray-400 font-medium mb-2">Correo Electrónico</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        required
                        class="w-full px-4 py-3 rounded-lg bg-gray-800 border border-gray-700 text-gray-100 placeholder-gray-400 focus:ring-1 focus:ring-pink-500 focus:border-pink-500">
                </div>
                <button type="submit" id="submitBtn" class="w-full px-6 py-3 font-bold rounded-full neon-box-shadow gradient-neon-pink hover:gradient-neon-btn transition-colors duration-200">
                    Enviar Enlace
                </button>
                <div class="text-center mt-4">
                    <a href="<?= getView('iniciar-sesion') ?>" class="text-gray-400 hover:text-pink-500 transition-colors duration-200 text-sm">Volver al Inicio de Sesión</a>
                </div>
            </form>
        </div>
    </main>

    <?php include "templates/footer.php"; ?>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('forgotPasswordForm');
            const submitBtn = document.getElementById('submitBtn');
            const originalBtnContent = submitBtn.innerHTML;

            form.addEventListener('submit', function() {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Enviando...';
            });
        });
    </script>
</body>

</html>