<?php

require 'config/config.php';
require 'config/database.php';
require 'lessons/client_functions.php';

// conection
$db = new Database();
$con = $db->connect();

$errors = [];

if (!empty($_POST)){
  $user  = utf8_decode(trim($_POST['user']));
  $password = trim($_POST['password']);

  if (isNull([$user, $password])){
    $errors[] = "Debe completar todos los campos";
  }

  if(count($errors) == 0){
    $errors[] = login($user, $password, $con);
  }

}

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta charset="utf-8">
  <meta name="keywords" content="">
  <meta name="description" content="">
  <title>Iniciar sesión</title>
  <link rel="stylesheet" href="styles/nicepage.css" media="screen">
  <link rel="stylesheet" href="styles/basic.css">
  <link rel="stylesheet" href="styles/form.css">
  <meta name="generator" content="">
  <link id="u-theme-google-font" rel="stylesheet" href="https://fonts.googleapis.com/css?family=Raleway:100,100i,200,200i,300,300i,400,400i,500,500i,600,600i,700,700i,800,800i,900,900i|Open+Sans:300,300i,400,400i,500,500i,600,600i,700,700i,800,800i">
  <link id="u-page-google-font" rel="stylesheet" href="https://fonts.googleapis.com/css?family=Oswald:200,300,400,500,600,700|Lato:100,100i,300,300i,400,400i,700,700i,900,900i|Montserrat:100,100i,200,200i,300,300i,400,400i,500,500i,600,600i,700,700i,800,800i,900,900i|Roboto:100,100i,300,300i,400,400i,500,500i,700,700i,900,900i">
  <meta name="theme-color" content="#478ac9">
  <meta property="og:title" content="Casa">
  <meta property="og:type" content="website">
</head>
<body data-home-page="Casa.html" data-home-page-title="Casa" class="u-body u-xl-mode" data-lang="es">
  <header class="header">
    <a href="index.php">
      <img src="images/default-logo.png" alt="logo" class="header_logo">
    </a>
  </header>
  <main class="container">
    <h2 class="title">Iniciar sesión</h2>
    <div class="form-container">
      <?php showMessages($errors) ?>
      <form action="login.php" method="post" autocomplete="off" class="login-form">
        <div class="form_content">
          <input type="text" name="user" id="user" class="form_content_input" required="">
          <label for="user" class="form_content_title"><span>Usuario</span></label>
        </div>
        <div class="form_content">
          <input type="password" name="password" id="password" class="form_content_input" required="">
          <label for="password" class="form_content_title"><span>Contraseña</span></label>
        </div>
        <div class="form_content-btn">
          <button type="submit" class="form_content_btn">Ingresar</button>
        </div>
      </form>
    </div>
    <div class="other">
      <a href="recupera.php" class="other_link">¿Olvidaste tu contraseña?</a>
      <p class="other_text">/ ¿No tienes cuenta?. 
      <a href="register.php" class="other_link">registrarse</a></p>
    </div>
  </main>
  <?php require "config/footer.php"; ?>
  <script>
    let container = document.querySelector('.form-container');
    let messages = document.querySelector('.errors');
    let close = document.querySelector('.errors_close');
    close.addEventListener('click',()=> container.removeChild(messages));
  </script>
</body>
</html>