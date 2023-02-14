<?php

require "../config/config.php";
require "client_functions.php";

if (isset($_GET['user_id'])){
    $user_id = $_GET['user_id'];
    logout($user_id);
    header("Location: ../index.php");
}

?>