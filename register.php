<?php

require 'config/config.php';
require 'config/database.php';
require 'lessons/client_functions.php';

// conection
$db = new Database();
$con = $db->connect();

$errors = [];

if (!empty($_POST)){
  $names = trim($_POST['names']);
  $surnames = trim($_POST['surnames']);
  $email = trim($_POST['email']);
  $phone = trim($_POST['phone']);
  $nationality = trim($_POST['nationality']);
  $ci = $nationality . trim($_POST['ci']);
  $user  = trim($_POST['user']);
  $password = trim($_POST['password']);
  $re_password = trim($_POST['re-password']);

  if (isNull([$names, $surnames, $email, $phone, $ci, $user, $password, $re_password])){
    $errors[] = "Debe completar todos los campos";
  }
  if (!isEmail($email)){
    $errors[] = "El dirección de correo no es válida";
  }
  if (!validatePassword($password, $re_password)){
    $errors[] = "Las contraseñas no coinciden";
  }
  if (validateUser($user, $con)){
    $errors[] = "El nombre de usuario $user ya existe";
  }
  if (validateEmail($email, $con)){
    $errors[] = "El correo electrónico $email ya existe";
  }

  if (count($errors) == 0){
    $id = clientRegister([$names, $surnames, $email, $phone, $ci], $con);
  
    if ($id > 0){
      $token = generateToken();
      $pass_hash = password_hash($password, PASSWORD_DEFAULT);
      if (!userRegister([$user, $pass_hash, $token, $id], $con)){
        $errors[] = "error al registrar el usuario";
      }
    }
    else $errors[] = "error al registrar el cliente";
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
  <title>Registro</title>
  <link rel="stylesheet" href="styles/nicepage.css" media="screen">
  <link rel="stylesheet" href="styles/basic.css">
  <link rel="stylesheet" href="styles/register.css">
  <meta name="generator" content="">
  <link id="u-theme-google-font" rel="stylesheet" href="https://fonts.googleapis.com/css?family=Raleway:100,100i,200,200i,300,300i,400,400i,500,500i,600,600i,700,700i,800,800i,900,900i|Open+Sans:300,300i,400,400i,500,500i,600,600i,700,700i,800,800i">
  <link id="u-page-google-font" rel="stylesheet" href="https://fonts.googleapis.com/css?family=Oswald:200,300,400,500,600,700|Lato:100,100i,300,300i,400,400i,700,700i,900,900i|Montserrat:100,100i,200,200i,300,300i,400,400i,500,500i,600,600i,700,700i,800,800i,900,900i|Roboto:100,100i,300,300i,400,400i,500,500i,700,700i,900,900i">
  <meta name="theme-color" content="#478ac9">
  <meta property="og:title" content="Casa">
  <meta property="og:type" content="website">
</head>
<body data-home-page="Casa.html" data-home-page-title="Casa" class="u-body u-xl-mode" data-lang="es">
  <header class="header">
    <img src="images/default-logo.png" alt="logo" class="header_logo">
  </header>
  <main class="container">
    <h2 class="title">Registro</h2>
    <div class="form-container">
        <p class="text">Detallles de usuario</p>
      <form action="register.php" method="post" autocomplete="off" class="form">
        <div class="form_content">
          <input type="text" name="names" id="names" class="form_content_input" required="">
          <label for="names" class="form_content_title"><span>Nombres</span></label>
        </div>
        <div class="form_content">
          <input type="text" name="surnames" id="surnames" class="form_content_input" required="">
          <label for="surnames" class="form_content_title"><span>Apellidos</span></label>
        </div>
        <div class="form_content">
          <input type="email" name="email" id="email" class="form_content_input" required="">
          <label for="email" class="form_content_title"><span>Correo electrónico</span></label>
        </div>
        <div class="form_content">
          <input type="tel" name="phone" id="phone" class="form_content_input" required="">
          <label for="phone" class="form_content_title"><span>Teléfono</span></label>
        </div>
        <div class="cedula">
          <select name="nationality" id="ci" class="cedula_list">
            <option value="V-">V-</option>
            <option value="E-">E-</option>
          </select>
          <div class="form_content form_content-ci">
            <input type="text" name="ci" id="ci" class="form_content_input" required="">
            <label for="ci" class="form_content_title"><span>C.I</span></label>
          </div>
        </div>
        <div class="form_content">
          <input type="text" name="user" id="user" class="form_content_input" required="">
          <label for="user" class="form_content_title"><span>Usuario</span></label>
          <span id="user-message" class="input-message"></span>
        </div>
        <div class="form_content">
          <input type="password" name="password" id="password" class="form_content_input" required="">
          <label for="password" class="form_content_title"><span>Contraseña</span></label>
        </div>
        <div class="form_content">
          <input type="password" name="re-password" id="re-password" class="form_content_input" required="">
          <label for="re-password" class="form_content_title"><span>Repetir contraseña</span></label>
        </div>
        <i><b>Nota:</b> Todos los datos son obligatorios</i>
        <?php showMessages($errors) ?>
        <div class="form_content-btn">
          <input type="submit" value="Registrarse" class="form_content_btn">
        </div>        
      </form>
    </div>
  </main>
  <?php require "config/footer.php"; ?>
  <script>
    let txtUser = document.getElementById('user');
    txtUser.addEventListener('blur',()=>{
      exists(txtUser.value);
    },false)
    const exists = (user) =>{
      let url = "lessons/client_ajax.php";
      let formData = new FormData();
      formData.append("action","existsUser");
      formData.append("user",user);

      fetch(url,{
        method: "POST",
        body: formData
      }).then(res => res.json())
      .then(data =>{
        let message = document.getElementById('user-message');
        data.ok ? message.innerHTML = "El usuario ya existe" : message.textContent = "";
      })
    }

    let container = document.querySelector('.form'); 
    let messages = document.querySelector('.errors');
    let close = document.querySelector('.errors_close');
    close.addEventListener('click',()=> container.removeChild(messages));
  </script>
</body>
</html>