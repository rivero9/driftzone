<?php

require 'config/config.php';
require 'config/database.php';
require 'lessons/client_functions.php';

$id = $_GET['id'] ?? $_POST['id'] ?? '';
$token = $_GET['token'] ?? $_POST['token'] ?? '';
if ($id == '' || $token == ''){
    header("Location: index.php");
    exit;
}

// conection
$db = new Database();
$con = $db->connect();

if (!verifyTokenRequest($id, $token, $con)){
    header("Location: index.php");
    exit;
}

$errors = [];

if (!empty($_POST)){
  $password = trim($_POST['password']);
  $re_password = trim($_POST['re-password']);

  if (isNull([$id, $token, $password, $re_password])){
    $errors[] = "Debe completar todos los campos";
  }
  if (!validatePassword($password, $re_password)){
    $errors[] = "Las contraseñas no coinciden";
  }
    
  if (count($errors) == 0){
    $pass_hash = password_hash($password, PASSWORD_DEFAULT);
    if (updatePassword($id, $pass_hash, $con)){
        echo "Contraseña actualizada. <a href='login.php'>Iniciar sesión</a>";
        exit;
    }
    else $errors[] = "No se pudo actualizar la contraseña. Intentalo de nuevo";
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
  <title>Cambiar contraseña</title>
  <link rel="stylesheet" href="styles/nicepage.css" media="screen">
  <link rel="stylesheet" href="styles/basic.css">
  <link rel="stylesheet" href="styles/register.css">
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
    <h3 class="title">Cambiar contraseña</h3>
    <div class="form-container">
      <?php showMessages($errors) ?>
      <form action="reset_password.php" method="post" autocomplete="off" class="login-form">
        <input type="hidden" name="id" value="<?= $id; ?>">
        <input type="hidden" name="token" value="<?= $token; ?>">
        <div class="form_content">
          <input type="password" name="password" id="password" class="form_content_input" required="">
          <label for="password" class="form_content_title"><span>Nueva contraseña</span></label>
        </div>
        <div class="form_content">
          <input type="password" name="re-password" id="re-password" class="form_content_input" required="">
          <label for="re-password" class="form_content_title"><span>Repetir contraseña</span></label>
        </div>
        <div class="form_content-btn">
          <button type="submit" class="form_content_btn">Continuar</button>
        </div>
      </form>
    </div>
    <div class="other">
        <a href="login.php" class="other_link">iniciar sesión</a></p>
    </div>
  </main>
  <?php require "config/footer.php"; ?>
</body>
</html>