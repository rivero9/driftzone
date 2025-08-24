<?php

require '../config/config.php';
require '../config/database.php';
require 'client_functions.php';

header('Content-Type: application/json');

$db = new Database();
$con = $db->connect();

$response = [
    'success' => false,
    'errors' => []
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $process = $_POST['process'] ?? "login";

    if (isNull([$email, $password])) {
        $response['errors']['general'] = "Debe completar todos los campos";
    }

    if (empty($response['errors'])) {
        $loginResult = login($email, $password, $con); 
        
        if ($loginResult['success']) {
            $response['success'] = true;
            $response['redirectUrl'] =  getView('');
        } else {
            $response['errors']['general'] = $loginResult['error'];
        }
    }
}

echo json_encode($response);