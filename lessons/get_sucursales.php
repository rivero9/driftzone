<?php
// get_sucursales.php
header('Content-Type: application/json');

require '../config/config.php';
require '../config/database.php';

$db = new Database();
$con = $db->connect();

try {
    $sql = $con->prepare("SELECT id, codigo_sucursal, nombre, direccion, ciudad, estado FROM mrw_sucursales WHERE activa = 1 ORDER BY nombre ASC");
    $sql->execute();
    $sucursales = $sql->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($sucursales);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al obtener las sucursales: ' . $e->getMessage()]);
}

?>