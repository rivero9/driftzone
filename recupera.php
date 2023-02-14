<?php

require 'config/config.php';
require 'config/database.php';
require 'lessons/client_functions.php';

// conection
$db = new Database();
$con = $db->connect();

$errors = [];


if (!empty($_POST)){
  $email = utf8_decode(trim($_POST['email']));

  if (isNull([$email])){
    $errors[] = "Debe completar todos los campos";
  }
  if (!isEmail($email)){
    $errors[] = "El dirección de correo electrónico no es válida";
  }

  if (count($errors) == 0){
    if (validateEmail($email, $con)){
      $sql = $con->prepare("SELECT usuarios.id, clientes.nombres FROM usuarios INNER JOIN clientes ON usuarios.id_cliente=clientes.id WHERE clientes.email LIKE ? LIMIT 1");
      $sql->execute([$email]);
      $row = $sql->fetch(PDO::FETCH_ASSOC);
      $user_id = $row['id'];
      $names = utf8_decode($row['nombres']);

      $token = passwordRequest($user_id, $con);
      if ($token !== null){
        require "lessons/mailer.php";
        $mailer = new Mailer();
        $url = SITE_URL . "/reset_password.php?id=" . $user_id . "&token=" . $token;
        $asunto = utf8_decode("Recuperar contraseña -  deliveryApp");
        $body = "<b>$names:</b> <br> Si ha solicitado recuperar su contraseña, de clik en el siguiente enlace
        para continuar <a href='$url'>Recuperar contraseña</a>";
        // =============================================================================================
        // por favor && porfavor
        // =============================================================================================
        $body .= "<br><br> Si no lo has solicitado por favor ignora este correo.";
        
        if($mailer->sendEmail($email, $asunto, $body)){
          // =============================================================================================
          // error al mostrar el modal
          // =============================================================================================
          echo "
          <div class='container'>
            <article class='message'>
              <div class='message_img-container'>
                <img class='message_img' src='images/icons/check.png' alt='aprobado'>
              </div>
              <h1 class='message_title'>Correo enviado</h1>
              <p class='message_text'>Hemos enviado un correo para que puedas recuperar tu contraseña
              a la siguiente dirección <i>$email</i></p>
            </article>
          </div>";
          exit;
        }
      }
    } else {
      $errors[] = "No existe ninguna cuenta asociada a esta dirección de correo";
    }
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
  <title>Recuperar Contraseña</title>
  <link rel="stylesheet" href="styles/nicepage.css" media="screen">
  <link rel="stylesheet" href="styles/basic.css">
  <link rel="stylesheet" href="styles/form.css">
  <link rel="stylesheet" href="styles/message-status.css">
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
    <h3 class="title">Recuperar contraseña</h3>
    <div class="form-container">
      <?php showMessages($errors) ?>
      <p class="text">Te enviaremos un correo para que puedas recuperar tu contraseña</p>
      <form action="recupera.php" method="post" autocomplete="off" class="login-form">
        <div class="form_content">
          <input type="email" name="email" id="email" class="form_content_input" required="">
          <label for="email" class="form_content_title"><span>Correo electrónico</span></label>
        </div>
        <div class="form_content-btn">
          <button type="submit" class="form_content_btn">Recuperar</button>
        </div>
      </form>
    </div>
    <div class="other">
      <p class="other_text">¿No tienes cuenta?. 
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