<?php

require '../../config/config.php';
require '../../config/database.php';

// 1. Verificación de sesión de administrador
if (!isset($_SESSION['user_id']) || $_SESSION['es_admin'] != 1) {
    header("Location: ../../index.php");
    exit;
}

$db = new Database();
$con = $db->connect();

// 2. Verificación del token CSRF
if (!isset($_POST['token']) || !isset($_SESSION['token']) || $_POST['token'] !== $_SESSION['token']) {
    $_SESSION['msg'] = 'Error de seguridad: Token CSRF inválido.';
    header("Location: ../users.php");
    exit;
}

unset($_SESSION['token']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;

    if ($action === 'update_role') {
        $user_id = $_POST['user_id'] ?? null;
        $new_role = $_POST['new_role'] ?? null;

        if ($user_id && ($new_role === '0' || $new_role === '1')) {
            // 3. Importante: No permitir que un admin cambie su propio rol
            if ($user_id == $_SESSION['user_id']) {
                $_SESSION['msg'] = 'Error: No puedes cambiar tu propio rol.';
            } else {
                // 4. Actualizar el rol en la base de datos
                $sql = "UPDATE usuarios SET es_admin = ? WHERE id = ?";
                $stmt = $con->prepare($sql);

                if ($stmt->execute([$new_role, $user_id])) {
                    $_SESSION['msg'] = 'Rol de usuario actualizado con éxito.';
                } else {
                    $_SESSION['msg'] = 'Error al actualizar el rol del usuario.';
                }
            }
        } else {
            $_SESSION['msg'] = 'Datos incompletos o inválidos para actualizar el rol.';
        }
    }
}

header("Location: ../user_details.php?id=" . $_POST['user_id']);
exit;