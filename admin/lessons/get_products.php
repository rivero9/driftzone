<?php

require '../../config/config.php';
require '../../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['es_admin'] != 1) {
    header('Content-Type: application/json');
    echo json_encode([]);
    exit;
}

$db = new Database();
$con = $db->connect();

$term = $_GET['term'] ?? '';
$term = trim($term);

if (empty($term)) {
    header('Content-Type: application/json');
    echo json_encode([]);
    exit;
}

$sql = $con->prepare("SELECT id, nombre FROM productos WHERE nombre LIKE ? LIMIT 10");
$sql->execute(['%' . $term . '%']);
$products = $sql->fetchAll(PDO::FETCH_ASSOC);

$results = [];
foreach ($products as $product) {
    $results[] = [
        'id' => $product['id'],
        'label' => $product['nombre'] . ' (ID: ' . $product['id'] . ')',
        'value' => $product['nombre']
    ];
}

header('Content-Type: application/json');
echo json_encode($results);
exit;