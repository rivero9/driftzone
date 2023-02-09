<?php

function isNull(array $data){
    foreach ($data as $element){
        if (strlen(trim($element)) < 1){
            return true;
        }
    }
    return false;
}

function isEmail($email){
    return filter_var($email, FILTER_VALIDATE_EMAIL) ? true : false;
}

function validatePassword($pwd, $re_pwd){
    return strcmp($pwd, $re_pwd) === 0 ? true : false;
}

function validateUser($user, $con){
    $sql = $con->prepare("SELECT id FROM usuarios WHERE usuario LIKE ? LIMIT 1");
    $sql->execute([$user]);
    return $sql->fetchColumn() > 0 ? true : false;
}

function validateEmail($email, $con){
    $sql = $con->prepare("SELECT id FROM clientes WHERE email LIKE ? LIMIT 1");
    $sql->execute([$email]);
    return $sql->fetchColumn() > 0 ? true : false;
}

function generateToken(){
    return md5(uniqid(mt_rand(), false));
}

function clientRegister(array $data, $con){
    $sql = $con->prepare("INSERT INTO clientes (nombres, apellidos, email, telefono, ci, estatus, fecha_alta) VALUES (?,?,?,?,?,1,now())");
    if($sql->execute($data)){
        return $con->lastInsertId();
    }
    return 0;
}

function userRegister(array $data, $con){
    $sql = $con->prepare("INSERT INTO usuarios (usuario, password, token, id_cliente) VALUES (?,?,?,?)");
    return $sql->execute($data) ? true : false;
}

function showMessages(array $errors){
    if (count($errors) > 0){
        echo '<div class="errors">
                <span class="errors_close">x</span>
                <ul class="errors_list">';
        foreach ($errors as $error){
            echo "<li>$error</li>";
        }
        echo '</ul></div>';
    }
}

?>