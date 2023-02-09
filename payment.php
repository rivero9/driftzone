<?php

require 'config/config.php';
require 'config/database.php';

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
} else {
    header("location: index.php");
    exit;
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta charset="utf-8">
  <meta name="keywords" content="">
  <meta name="description" content="">
  <title>Pagar</title>
  <link rel="stylesheet" href="styles/nicepage.css" media="screen">
  <link rel="stylesheet" href="styles/basic.css" media="screen">
  <link rel="stylesheet" href="styles/checkout.css" media="screen">
  <link rel="stylesheet" href="styles/payment.css" media="screen">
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
  <div class="loader-container">
    <span class="loader"></span>
    <span class="loader_title">enviando email con detalles</span>
  </div>
  <section class="shopping-cart">
    <div class="payment-details column">
      <h4 class="payment-details_title">Detalles de pago</h4>
      <div id="paypal-button-container"></div>
    </div>
    <div class="column">
      <table class="cart_table">
        <thead class="cart_table_head">
          <tr>
            <td>Nombre</td>
            <td class="cart_table_center">Subtotal</td>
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
            <td class="cart_table_center">
              <div id="subtotal_<?php echo $_id; ?>" name="subtotal[]">
                <?php echo number_format($subtotal, 2, '.', ',') . CURRENCY; ?>
              </div>
            </td>
          </tr>
          <?php } ?>
        </tbody>
        <tr class="cart_table_body_total">
          <td class="cart_table_body_total_text">Total:</td>
          <td colspan="2">
            <p id="total"><?php echo number_format($total, 2, '.', ',') . CURRENCY; ?></p>
          </td>
        </tr>
        <?php } ?>
      </table>
    </div>
  </section>
  <?php require "config/footer.php"; ?>  
  <script src="https://www.paypal.com/sdk/js?client-id=<?php echo CLIENT_ID; ?>&currency=<?php echo CURRENCY_ID; ?>"></script>
  <script>
    paypal.Buttons({
      style: {
        color: "blue",
        shape: "pill",
        label: "pay"
      },
      createOrder: function(data, actions){
        return actions.order.create({
          purchase_units: [{
            amount: {
              value: <?php echo $total; ?>
            }
          }] 
        });
      },
      onApprove: function(data, actions){
        let URL = "lessons/capture.php";
        let progress = document.querySelector('.loader-container');
        progress.style.display = "flex";
        actions.order.capture().then(function(details){
          return fetch(URL,{
            method: "post",
            headers: {
              "content-type": "application/json"
            },
            body: JSON.stringify({
              details
            })
          })
          .then(()=>{
            let loader = progress.querySelector('.loader_title');
            loader.textContent = "cargando factura";
          })
          .then(()=> window.location.href = "complete.php?key=" + details['id']);
        })
      },
      onCancel: function(data){
        alert("pago cancelado");
          console.log(data);
        }
      }).render('#paypal-button-container');
    </script>
</body>
</html>