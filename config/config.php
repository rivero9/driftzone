<?php

define("CLIENT_ID","Ae37CLeNbrpK5KrKajRoeHcrvhItbX1HWpCLyR9sTnwiTJjSMEGixpeftT9lbf02CjBGN8Oy9uE7XtsB");
define("CURRENCY_ID","USD");
define("KEY_TOKEN","TqMP-3myx.g891r");
define("CURRENCY", "$");

session_start();
$num_cart = isset($_SESSION['cart']['products']) ? count($_SESSION['cart']['products']) : 0;

?>