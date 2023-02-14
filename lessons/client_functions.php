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
    return $sql->execute($data) ? $con->lastInsertId() : 0;
}

function userRegister(array $data, $con){
    $sql = $con->prepare("INSERT INTO usuarios (usuario, password, token, id_cliente) VALUES (?,?,?,?)");
    return $sql->execute($data) ? $con->lastInsertId() : 0;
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

function validateToken($id, $token, $con){
    $error = "";
    $sql = $con->prepare("SELECT id FROM usuarios WHERE id=? AND token LIKE ?  LIMIT 1");
    $sql->execute([$id, $token]);
    if ($sql->fetchColumn() > 0){
        if (activeAcount($id, $con)){
            $error = 0;
        } else {
            $error = "Error al activar la cuenta.";
        }
    } else {
        $error = "Error: el cliente no ha sido registrado o no se encuentra
        (tambien es posible que ya se ha activado).";
    }
    return $error;
}

function activeAcount($id, $con){
    $sql = $con->prepare("UPDATE usuarios SET activo=1, token='' WHERE id=?");
    return $sql->execute([$id]);
}

function login($user, $password, $con){
    $sql = $con->prepare("SELECT id, usuario, password FROM usuarios WHERE usuario LIKE ? LIMIT 1");
    $sql->execute([$user]);
    if ($row = $sql->fetch(PDO::FETCH_ASSOC)){
        if(isActive($user, $con)){
            if (password_verify($password, $row['password'])){
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['user_name'] = utf8_encode($row['usuario']);
                header("Location: index.php");
                exit;
            }
        } else return "El usuario no ha sido activado";
    }
    return "El usuario y/o contraseña son incorrectos";
}
function logout($user_id){
    if ($user_id == $_SESSION['user_id']){
        unset($_SESSION['user_id']);
        unset($_SESSION['user_name']);
    }
}

function isActive($user, $con){
    $sql = $con->prepare("SELECT activo FROM usuarios WHERE usuario LIKE ? LIMIT 1");
    $sql->execute([$user]);
    $row = $sql->fetch(PDO::FETCH_ASSOC);
    return $row['activo'] == 1 ? true : false;
}

function passwordRequest($user_id, $con){
    $token = generateToken();

    $sql = $con->prepare("UPDATE usuarios SET token_password=?, password_request=1 WHERE id=?");
    return $sql->execute([$token, $user_id]) ? $token : null;
}

function verifyTokenRequest($user_id, $token, $con){
    $sql = $con->prepare("SELECT id FROM usuarios WHERE id=? AND token_password LIKE ? AND password_request=1 LIMIT 1");
    $sql->execute([$user_id, $token]);
    return $sql->fetchColumn() > 0 ? true : false;
}

function updatePassword($user_id, $password, $con){
    $sql = $con->prepare("UPDATE usuarios SET password=?, token_password='', password_request=0 WHERE id=?");
    return $sql->execute([$password, $user_id]) ? true : false;
}


?>