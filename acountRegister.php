<?php

require 'config/config.php';
require 'config/database.php';

if (isset($_GET['id'])){
    $id = isset($_GET['id']) ? $_GET['id'] : 0;
    $token = isset($_GET['token']) ? $_GET['token'] : 0;
    $token_tmp = hash_hmac("sha1", $id, KEY_TOKEN);

    if ($token === $token_tmp){
        $db = new Database();
        $con = $db->connect();
        $sql = $con->prepare("SELECT email FROM clientes WHERE id=? LIMIT 1");
        $sql->execute([$id]);
        $result = $sql->fetchAll(PDO::FETCH_ASSOC);
        $email = isset($result[0]['email']) ? $result[0]['email'] : '';
    }
}
else $error = "error al leer los datos";

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="styles/nicepage.css">
    <link rel="stylesheet" href="styles/basic.css">
    <link rel="stylesheet" href="styles/message-status.css">
</head>
<body>
    <header>
        <div class="header">
            <img src="images/default-logo.png" alt="logo" class="header_logo">
        </div>
    </header>
    <main class="container">
        <article class="message">
            <?php if ($email != ''){ ?>
            <div class="message_img-container">
                <img class="message_img" src="images/icons/check.png" alt="aprobado">
            </div>
            <h1 class="message_title">Active su cuenta</h1>
            <p class="message_text">Para terminar de crear su cuenta, debe activarla en muy pocos minutos,
            siguiendo las instrucciones que le enviamos al correo <i><?php echo $email; ?></i></p>
            <a href="index.php" class="message_btn">Entendido</a>
            <?php } else { ?>
            <p class="message_text">Ha ocurrido un error.</p>
            <?php } ?>
        </article>
    </main>
    <?php require "config/footer.php" ?>    
</body>
</html>