<?php

// user data
define("SITE_URL","https://localhost/Site8");
define("KEY_TOKEN","TqMP-3myx.g891r");
define("CURRENCY", "$");

// paypal data
define("CLIENT_ID","Ae37CLeNbrpK5KrKajRoeHcrvhItbX1HWpCLyR9sTnwiTJjSMEGixpeftT9lbf02CjBGN8Oy9uE7XtsB");
define("CURRENCY_ID","USD");

// emailer data
define("MAIL_HOST","smtp.gmail.com");
define("MAIL_USER","riveoj47@gmail.com");
define("MAIL_PASS","rcyjhoxvcmhbyzir");
define("MAIL_PORT", 465);

session_start();
$num_cart = isset($_SESSION['cart']['products']) ? count($_SESSION['cart']['products']) : 0;

?>