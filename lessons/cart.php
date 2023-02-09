<?php

require "../config/config.php";

if (isset($_POST['id'])){
    $id = $_POST['id'];
    $token = $_POST['token'];
    $token_tmp = hash_hmac("sha1", $id, KEY_TOKEN);
    $num = $_POST['num'];

    if ($token === $token_tmp){
        if (isset($_SESSION['cart']['products'][$id])){
            $_SESSION['cart']['products'][$id] += $num;

        } else $_SESSION['cart']['products'][$id] = $num;

        $data['number'] = count($_SESSION['cart']['products']);
        $data['ok'] = true;

    } else $data['ok'] = false;

} else $data['ok'] = false;

echo json_encode($data);

?>