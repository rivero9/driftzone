<?php

require_once "../config/database.php";
require_once "client_functions.php";

$data = [];

if (isset($_POST['action'])){
    $action = $_POST['action'];

    if ($action == "existsUser"){
        $db = new Database();
        $con = $db->connect();
        $data['ok'] = validateUser($_POST['user'],$con);
    }
}

echo json_encode($data);