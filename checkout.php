<?php

require 'config/config.php';
require 'config/database.php';

// session_destroy();

// conection menu
$db = new Database();
$con = $db->connect();

$products = isset($_SESSION['cart']['products']) ? $_SESSION['cart']['products'] : null;
$list_cart = array();

if ($products != null){
    foreach ($products as $key => $amount){
        $sql = $con->prepare(
            "SELECT id, nameP, price, $amount AS cantidad FROM menu WHERE id=? AND active=1 ORDER BY price DESC"
        );
        $sql->execute([$key]);
        $list_cart[] = $sql->fetch(PDO::FETCH_ASSOC);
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
  <title>Carrito</title>
  <link rel="stylesheet" href="styles/nicepage.css" media="screen">
  <link rel="stylesheet" href="styles/basic.css" media="screen">
  <link rel="stylesheet" href="styles/checkout.css" media="screen">
  <script class="u-script" type="text/javascript" src="js/jquery.js" defer=""></script>
  <script class="u-script" type="text/javascript" src="js/nicepage.js" defer=""></script>
  <script class="u-script" type="text/javascript" src="js/check.js" defer=""></script>
  <meta name="generator" content="">
  <link id="u-theme-google-font" rel="stylesheet" href="https://fonts.googleapis.com/css?family=Raleway:100,100i,200,200i,300,300i,400,400i,500,500i,600,600i,700,700i,800,800i,900,900i|Open+Sans:300,300i,400,400i,500,500i,600,600i,700,700i,800,800i">
  <link id="u-page-google-font" rel="stylesheet" href="https://fonts.googleapis.com/css?family=Oswald:200,300,400,500,600,700|Lato:100,100i,300,300i,400,400i,700,700i,900,900i|Montserrat:100,100i,200,200i,300,300i,400,400i,500,500i,600,600i,700,700i,800,800i,900,900i|Roboto:100,100i,300,300i,400,400i,500,500i,700,700i,900,900i">
  <script type="application/ld+json">{
		"@context": "http://schema.org",
		"@type": "Organization",
		"name": "",
	  "logo": "images/default-logo.png"
  }</script>
  <meta name="theme-color" content="#478ac9">
  <meta property="og:title" content="Casa">
  <meta property="og:type" content="website">
</head>
<body data-home-page="Casa.html" data-home-page-title="Casa" class="u-body u-xl-mode" data-lang="es">
  <?php require "config/header.php"; ?>
  <section class="shopping-cart">
    <div id="courtine"></div>
      <h1 class="shopping-cart_title">Carrito</h1>
      <table class="cart_table">
        <thead class="cart_table_head">
          <tr>
            <td>Nombre</td>
            <td>Precio</td>
            <td class="cart_table_center">Cantidad</td>
            <td class="cart_table_center">Subtotal</td>
            <td></td>
          </tr>
        </thead>
        <tbody class="cart_table_body">
          <?php if ($list_cart == null){
            echo "
              <tr class='message'>
                <td class='message_content' colspan='5'>
                  Tu carrito de compras esta vacío.
                  <a href='index.php' class='messasge_btn'>ver menú</a>
                </td>                  
              </tr>";
          } else {
              $total = 0;
              foreach ($list_cart as $product){
                  $_id = $product['id'];
                  $name = utf8_encode($product['nameP']);
                  $price = $product['price'];
                  $amount =  $product['cantidad'];
                  $subtotal = $price*$amount;
                  $total += $subtotal;
          ?>
          <tr>
            <td><?php echo $name; ?></td>
            <td><?php echo number_format($price, 2, '.', ',') . CURRENCY; ?></td>
            <td class="cart_table_body_amount">
              <input type="hidden" name="cantidad" value="<?php echo $amount; ?>"
              id="input-amount_<?php echo $_id; ?>">
              <span class="cart_table_body_amount_controls_button subtract"
              onclick="
                let amount = document.getElementById('input-amount_<?php echo $_id; ?>');
                updateAmount(amount.value, <?php echo $_id; ?>, 'substract', '<?php echo CURRENCY; ?>');
              ">-</span>
              <span id="amount_<?php echo $_id; ?>" class="cart_table_body_amount_value">
                <?php echo $amount; ?>
              </span>
              <span class="cart_table_body_amount_controls_button"
              onclick="
                let amount = document.getElementById('input-amount_<?php echo $_id; ?>');
                updateAmount(amount.value, <?php echo $_id; ?>, 'add', <?php echo CURRENCY; ?>);
              ">+</span>
            </td>
            <td class="cart_table_center">
              <div id="subtotal_<?php echo $_id; ?>" name="subtotal[]">
                <?php echo number_format($subtotal, 2, '.', ',') . CURRENCY; ?>
              </div>
            </td>
            <td><a href="#" class="delete" data-bs-id="<?php echo $_id; ?>" data-bs-toggle="modal"
              data-bs-target="#delete-modal"><img src="images/icons/delete.png" alt=""></a></td>
          </tr>
          <?php } ?>
        </tbody>
        <tr class="cart_table_body_total">
          <td class="cart_table_body_total_text">Total:</td>
          <td colspan="2"></td>
          <td colspan="2">
            <p id="total"><?php echo number_format($total, 2, '.', ',') . CURRENCY; ?></p>
          </td>
        </tr>
        <?php } ?>
      </table>
      <?php if ($list_cart != null){ ?>
      <div class="pay-contaner">
        <a href="payment.php" class="pay">Realizar Pago</a>
      </div>
      <?php } ?>
  </section>
  <div class="modal" id="delete-modal" aria-labelledby="label-delete-modal" aria-hidden="true" tabindex="-1">
    <div class="modal_content">
      <div class="modal_content_header">
        <h5 class="modal_content_header_title" id="label-delete-modal">alerta</h5>
      </div>
      <div class="modal_content_body">
        <p class="modal_content_body_text">¿Deseas eliminar un producto del carrito?</p>
      </div>
      <div class="modal_content_footer">
        <button type="button" class="modal_content_footer_btn-close" id="close"
        data-bs-dismiss="modal">CANCELAR</button>
        <button type="button" class="modal_content_footer_btn-delete" id="delete">ELIMINAR</button>
      </div>
    </div>
  </div>
  <?php require "config/footer.php"; ?>
</body>
</html>