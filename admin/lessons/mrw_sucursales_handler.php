<?php

require '../../config/config.php';
require '../../config/database.php';

$db = new Database();
$con = $db->connect();

$response = [
    'success' => false,
    'message' => '',
];

if (!isset($_SESSION['user_id']) || $_SESSION['es_admin'] != 1) {
    header("Location: ../../index.php");
    exit;
}

if (!isset($_GET['token']) || !isset($_SESSION['token']) || $_GET['token'] !== $_SESSION['token']) {
    $_SESSION['msg'] = 'Error de seguridad: Token CSRF inválido.';
    header("Location: ../mrw_sucursales.php");
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'delete':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $id = (int)($_GET['id'] ?? 0);
            if ($id === 0) {
                $_SESSION['msg'] = 'ID de sucursal no válido.';
                header('Location: ../mrw_sucursales.php');
                exit;
            }
            try {
                $sql = $con->prepare("DELETE FROM mrw_sucursales WHERE id = ?");
                $sql->execute([$id]);
                $_SESSION['msg'] = 'Sucursal eliminada con éxito.';
            } catch (PDOException $e) {
                $_SESSION['msg'] = 'Error al eliminar sucursal: ' . $e->getMessage();
            }
        }
        break;

    default:
        $_SESSION['msg'] = 'Acción no válida.';
        break;
}

header('Location: ../mrw_sucursales.php');
exit;