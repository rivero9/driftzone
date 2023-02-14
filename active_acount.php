<?php

require 'config/config.php';
require 'config/database.php';
require 'lessons/client_functions.php';

$id = $_GET['id'] ?? '';
$token = $_GET['token'] ?? '';

if ($id == '' || $token == ''){
    header('Location: index.php');
    exit;
}

$db = new Database();
$con = $db->connect();

$error = validateToken($id, $token, $con);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activar cuenta</title>
    <link rel="stylesheet" href="styles/nicepage.css">
    <link rel="stylesheet" href="styles/basic.css">
    <link rel="stylesheet" href="styles/message-status.css">
</head>
<body>
    <header>
        <div class="header">
            <a href="index.php">
                <img src="images/default-logo.png" alt="logo" class="header_logo">
            </a>
        </div>
    </header>
    <main class="container">
        <article class="message">
            <?php if ($error === 0){ ?>
            <div class="message_img-container">
                <img class="message_img" src="images/icons/check.png" alt="aprobado">
            </div>
            <h1 class="message_title">Cuenta Activada</h1>
            <a href="index.php" class="message_btn">Iniciar sesión</a>
            <?php } else { ?>
            <p class="message_text"><?= $error; ?></p>
            <a href="index.php" class="message_btn">Inicio</a>
            <?php } ?>
        </article>
    </main>
    <?php require "config/footer.php" ?>    
</body>
</html>