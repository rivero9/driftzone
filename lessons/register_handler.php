<?php

require '../config/config.php';
require '../config/database.php';
require 'client_functions.php';

// Establece el encabezado para que la respuesta sea JSON
header('Content-Type: application/json');

$db = new Database();
$con = $db->connect();

$response = [
    'success' => false,
    'errors' => []
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitización y obtención de datos
    $names = trim($_POST['names']);
    $surnames = trim($_POST['surnames']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $nationality = trim($_POST['nationality']);
    $ci = $nationality . trim($_POST['ci']);
    $user = trim($_POST['user']);
    $password = trim($_POST['password']);
    $re_password = trim($_POST['re-password']);

    // Validaciones
    if (isNull([$names, $surnames, $email, $phone, $ci, $user, $password, $re_password])) {
        $response['errors']['general'] = "Debe completar todos los campos.";
    }

    if (!isEmail($email)) {
        $response['errors']['email'] = "El formato de correo electrónico no es válido.";
    }

    if (!validatePassword($password, $re_password)) {
        $response['errors']['password'] = "Las contraseñas no coinciden o tienen una longitud menor a 8 caracteres.";
    }

    if (!validatePhone($phone)) {
        $response['errors']['phone'] = "El formato del número de teléfono no es válido. (Ej: 04141234567).";
    }

    if (!validateCi($ci)) {
        $response['errors']['ci'] = "El formato de la cédula de identidad no es válido. (Ej: V-12345678).";
    }

    if (!preg_match("/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/", $names)) {
        $response['errors']['names'] = "El nombre solo puede contener letras y espacios.";
    }

    if (!preg_match("/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/", $surnames)) {
        $response['errors']['surnames'] = "El apellido solo puede contener letras y espacios.";
    }

    // Validaciones de unicidad en la base de datos
    if (empty($response['errors'])) {
        if (validateUserExists($user, $con)) {
            $response['errors']['user'] = "El nombre de usuario '$user' ya está en uso.";
        }

        if (validateEmailExists($email, $con)) {
            $response['errors']['email'] = "La dirección de correo '$email' ya está registrada.";
        }

        $sqlPhoneCheck = $con->prepare("SELECT id FROM clientes WHERE telefono = ? LIMIT 1");
        $sqlPhoneCheck->execute([$phone]);
        if ($sqlPhoneCheck->fetch()) {
            $response['errors']['phone'] = "El número de teléfono ya está registrado.";
        }

        $sqlCiCheck = $con->prepare("SELECT id FROM clientes WHERE ci = ? LIMIT 1");
        $sqlCiCheck->execute([$ci]);
        if ($sqlCiCheck->fetch()) {
            $response['errors']['ci'] = "La cédula de identidad ya está registrada.";
        }
    }

    if (empty($response['errors'])) {
        $pass_hash = password_hash($password, PASSWORD_DEFAULT);

        // Uso de transacciones para asegurar la integridad de los datos
        $con->beginTransaction();
        try {
            // 1. Insertar en la tabla 'usuarios'
            $token_activation = generateToken();
            $sqlUser = $con->prepare("INSERT INTO usuarios (usuario, email, password, token_activation) VALUES (?, ?, ?, ?)");
            $sqlUser->execute([$user, $email, $pass_hash, $token_activation]);
            $user_id = $con->lastInsertId();

            if ($user_id > 0) {
                // 2. Insertar en la tabla 'clientes' usando el ID del usuario
                $sqlClient = $con->prepare("INSERT INTO clientes (nombres, apellidos, telefono, ci, id_usuario) VALUES (?, ?, ?, ?, ?)");
                $sqlClient->execute([$names, $surnames, $phone, $ci, $user_id]);

                // Lógica para el envío del correo de activación
                require 'mailer.php';
                $mailer = new Mailer();

                $subject = "¡Bienvenido a ". SITE_NAME ."! Activa tu cuenta";
                $activation_url = getView("activar-cuenta/$user_id/$token_activation");

                $content = '<h4>¡Hola, ' . htmlspecialchars($names) . '!</h4>';
                $content .= '<p>Nos emociona darte la bienvenida a la comunidad de <b>'. SITE_NAME .'</b>. Tu pasión por el JDM y el arte del drift tiene ahora un nuevo hogar.</p>';
                $content .= '<p>Para completar tu registro y acceder a nuestra plataforma, por favor activa tu cuenta haciendo clic en el siguiente botón:</p>';
                $content .= '<p style="text-align: center;"><a href="' . htmlspecialchars($activation_url) . '" class="button">Activar mi cuenta</a></p>';
                $content .= '<p>Este paso es por tu seguridad y nos ayuda a proteger tu información. Si el botón no funciona, copia y pega el siguiente enlace en tu navegador:</p>';
                $content .= '<p><a href="' . htmlspecialchars($activation_url) . '">' . htmlspecialchars($activation_url) . '</a></p>';
                $content .= '<p>Si no te registraste en nuestro sitio, ignora este mensaje. El enlace de activación expirará por seguridad.</p>';
                $content .= '<p>Atentamente,</p>';
                $content .= '<p>El equipo de DriftZone</p>';

                if ($mailer->sendEmailWithTemplate($email, $subject, $content)) {
                    $con->commit();
                    $response['success'] = true;
                    $response['message'] = "Registro exitoso. Revisa tu correo para activar tu cuenta.";
                    $response['redirectUrl'] = getView("registro/$user_id/" . hash_hmac("sha1", (string)$user_id, KEY_TOKEN));
                } else {
                    throw new Exception('Error al enviar el correo de activación.');
                }
            } else {
                throw new Exception('Error al registrar el usuario en la base de datos.');
            }
        } catch (Exception $e) {
            $con->rollBack();
            $response['errors']['general'] = $e->getMessage();
        }
    }
}

echo json_encode($response);
