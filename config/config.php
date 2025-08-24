<?php

// errors off
// error_reporting(0);


// get libraries
define("ROOT_PATH", realpath(__DIR__ . '/..'));

require ROOT_PATH . '/vendor/autoload.php';

// Crear una instancia de Dotenv
$dotenv = Dotenv\Dotenv::createImmutable(ROOT_PATH);
$dotenv->load();

// time zone
date_default_timezone_set('America/Caracas');

// site data
define("SITE_URL", $_ENV['SITE_URL']);
define("KEY_TOKEN",$_ENV['KEY_TOKEN']);
define("CURRENCY", $_ENV['CURRENCY']);
define("RIF", $_ENV['RIF']);
define("SITE_NAME", $_ENV['SITE_NAME']);
// paypal data
define("CLIENT_ID", $_ENV['CLIENT_ID']);
define("CLIENT_SECRET", $_ENV['CLIENT_SECRET']);
define("CURRENCY_ID", $_ENV['CURRENCY_ID']);
// emailer data
define("DB_HOST", $_ENV['DB_HOST']);
define("DB_USER", $_ENV['DB_USER']);
define("DB_PASS", $_ENV['DB_PASS']);
define("DB_NAME", $_ENV['DB_NAME']);
// mailer
define("MAIL_HOST", $_ENV['MAIL_HOST']);
define("MAIL_USER", $_ENV['MAIL_USER']);
define("MAIL_PASS", $_ENV['MAIL_PASS']);
define("MAIL_PORT", $_ENV['MAIL_PORT']);

// cookie session
session_start();

$num_cart = isset($_SESSION['cart']['products']) ? count($_SESSION['cart']['products']) : 0;

// global functions
function getView($url) {
    $view = SITE_URL . "/" . htmlspecialchars($url);
    if ($url != '') $view = $view . '/';

    return  $view;
}

?>