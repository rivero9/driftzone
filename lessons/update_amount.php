<?php

require "../config/config.php";
require "../config/database.php";

if (isset($_POST['action'])){
    
    $action = $_POST['action'];
    $id = isset($_POST['id']) ? $_POST['id'] : 0;

    if ($action == "update"){
        $amount = isset($_POST['amount']) ? $_POST['amount'] : 0;
        $data['id'] = $id;
        $result = add($id, $amount);
        if ($result > 0) $data['ok'] = true;
        else $data['ok'] = false;
        $data['sub'] = number_format($result, 2, '.', ',') . CURRENCY;
    } else if ($action == "delete"){
        $data['ok'] = deleteProduct($id);
    } else $data['ok'] = false;
}

echo json_encode($data);

function add($id, $amount){
    $res = 0;
    if ($id > 0 && $amount > 0 && is_numeric($amount)){
        if (isset($_SESSION['cart']['products'][$id])){
            $_SESSION['cart']['products'][$id] = $amount;

            $db = new Database();
            $con = $db->connect();
            $sql = $con->prepare("SELECT price FROM menu WHERE id=? AND active=1 LIMIT 1");
            $sql->execute([$id]);
            $result = $sql->fetch(PDO::FETCH_ASSOC);
            $price = $result['price'];
            $res = $amount * $price;
            return $res;
        }
    } else return $res;
}
function deleteProduct($id){
    if ($id > 0){
        if (isset($_SESSION['cart']['products'][$id])){
            unset($_SESSION['cart']['products'][$id]);
            return true;
        } else false;
    } else false;
}

?>