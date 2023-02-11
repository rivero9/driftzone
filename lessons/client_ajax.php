<?php

require_once "../config/database.php";
require_once "client_functions.php";

$data = [];

if (isset($_POST['action'])){
    $action = $_POST['action'];

    $db = new Database();
    $con = $db->connect();

    switch ($action){
        case "existsUser": $data['ok'] = validateUser($_POST['user'],$con);
        break;
        case "existsEmail": $data['ok'] = validateEmail($_POST['email'], $con);
        break;
    }

    // if ($action == "existsUser"){
    //     $data['ok'] = validateUser($_POST['user'],$con);
    // }
    // elseif ($action == "existsEmail"){
    //     $data['ok'] = validateEmail($_POST['email'], $con);
    // }
}

echo json_encode($data);