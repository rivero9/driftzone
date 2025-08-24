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
    // Validar sesión y token
    if (!isset($_SESSION['user_id'])) {
        $response['errors']['general'] = 'No autorizado. Debes iniciar sesión.';
        echo json_encode($response);
        exit;
    }
    
    $user_id = $_SESSION['user_id'];
    
    // Validar el token CSRF para todas las acciones
    if (!isset($_POST['token']) || $_POST['token'] !== ($_SESSION['token'] ?? null)) {
        $response['errors']['general'] = 'Error: Token de seguridad inválido.';
        echo json_encode($response);
        exit;
    }

    // Obtener datos antiguos del usuario para comparaciones
    $sql_old_data = $con->prepare("SELECT u.email, c.telefono, c.ci FROM usuarios u INNER JOIN clientes c ON u.id = c.id_usuario WHERE u.id = ? LIMIT 1");
    $sql_old_data->execute([$user_id]);
    $old_data = $sql_old_data->fetch(PDO::FETCH_ASSOC);

    // Sanitización y obtención de datos del formulario
    $new_email = trim($_POST['email'] ?? '');
    $new_nombres = trim($_POST['nombres'] ?? '');
    $new_apellidos = trim($_POST['apellidos'] ?? '');
    $new_telefono = trim($_POST['telefono'] ?? '');
    $new_ci = trim($_POST['ci'] ?? '');

    // Validaciones
    if (isNull([$new_nombres, $new_apellidos, $new_email])) {
        $response['errors']['general'] = "Debe completar todos los campos obligatorios.";
    }

    if (!isEmail($new_email)) {
        $response['errors']['email'] = "El formato de correo electrónico no es válido.";
    }

    if (!validatePhone($new_telefono)) {
        $response['errors']['telefono'] = "El formato del número de teléfono no es válido. (Ej: 04141234567).";
    }

    if (!validateCi($new_ci)) {
        $response['errors']['ci'] = "El formato de la cédula de identidad no es válido. (Ej: V12345678).";
    }

    if (!preg_match("/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/", $new_nombres)) {
        $response['errors']['nombres'] = "El nombre solo puede contener letras y espacios.";
    }

    if (!preg_match("/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/", $new_apellidos)) {
        $response['errors']['apellidos'] = "El apellido solo puede contener letras y espacios.";
    }

    // Validaciones de unicidad si los datos han cambiado
    if (empty($response['errors'])) {
        if ($new_email !== $old_data['email'] && validateEmailExists($new_email, $con)) {
            $response['errors']['email'] = "La dirección de correo '$new_email' ya está registrada.";
        }
        
        if ($new_telefono !== $old_data['telefono']) {
            $sqlPhoneCheck = $con->prepare("SELECT id FROM clientes WHERE telefono = ? AND id_usuario != ? LIMIT 1");
            $sqlPhoneCheck->execute([$new_telefono, $user_id]);
            if ($sqlPhoneCheck->fetch()) {
                $response['errors']['telefono'] = "El número de teléfono ya está registrado.";
            }
        }
        
        if ($new_ci !== $old_data['ci']) {
            $sqlCiCheck = $con->prepare("SELECT id FROM clientes WHERE ci = ? AND id_usuario != ? LIMIT 1");
            $sqlCiCheck->execute([$new_ci, $user_id]);
            if ($sqlCiCheck->fetch()) {
                $response['errors']['ci'] = "La cédula de identidad ya está registrada.";
            }
        }
    }

    // Si no hay errores, se procede a la actualización
    if (empty($response['errors'])) {
        $con->beginTransaction();
        try {
            // Actualizar tabla de usuarios
            $update_user_sql = $con->prepare("UPDATE usuarios SET email = ? WHERE id = ?");
            $update_user_sql->execute([$new_email, $user_id]);

            // Actualizar tabla de clientes
            $update_client_sql = $con->prepare("UPDATE clientes SET nombres = ?, apellidos = ?, telefono = ?, ci = ? WHERE id_usuario = ?");
            $update_client_sql->execute([$new_nombres, $new_apellidos, $new_telefono, $new_ci, $user_id]);

            $con->commit();
            $response['success'] = true;
            $response['redirectUrl'] = getView($_SESSION['user_name']);
            $response['message'] = "Tu perfil se ha actualizado correctamente.";

        } catch (PDOException $e) {
            $con->rollBack();
            $response['errors']['general'] = 'Error al actualizar el perfil: ' . $e->getMessage();
        }
    }
} else {
    $response['errors']['general'] = "Método no permitido.";
}

echo json_encode($response);