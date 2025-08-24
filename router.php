<?php

$request_uri = trim($_SERVER['REQUEST_URI'], '/');
$request_uri = substr($request_uri, strlen('driftzone/'));
$request_uri = rtrim($request_uri, '/');

switch (true) {
    // login and register handler
    case ($request_uri === 'iniciar-sesion'):
        include 'login.php';
        break;
        
    case ($request_uri === 'registro'):
        include 'register.php';
        break;

    case (preg_match('/^registro\/(\d+)\/([a-z0-9]+)$/', $request_uri, $matches) ? true : false):
        $_GET['id'] = $matches[1];
        $_GET['token'] = $matches[2];
        include 'registeredAccount.php';
        break;

    case (preg_match('/^activar-cuenta\/(\d+)\/([a-z0-9]+)$/', $request_uri, $matches) ? true : false):
        $_GET['id'] = $matches[1];
        $_GET['token'] = $matches[2];
        include 'activate_account.php';
        break;

    case ($request_uri === 'recuperar-contrasena'):
        include 'forgot_password.php';
        break;

    case (preg_match('/^cambiar-contrasena\/(\d+)\/([a-z0-9]+)$/', $request_uri, $matches) ? true : false):
        $_GET['id'] = $matches[1];
        $_GET['token'] = $matches[2];
        include 'reset_password.php';
        break;

    case ($request_uri === 'actualizar-contrasena'):
        include 'update_password.php';
        break;

    case ($request_uri === 'salir'):
        include 'lessons/logout.php';
        break;

    // navigation
    case ($request_uri === 'productos'):
        include 'products.php';
        break;

    case ($request_uri === 'carrito'):
        include 'checkout.php';
        break;
        
    case ($request_uri === ''):
        include 'index.php';
        break;
        
    // admin
    case ($request_uri === 'admin'):
        include 'admin/index.php';
        break;
        
    // 404
    case ($request_uri === '404'):
        http_response_code(404);
        include '404.php';
        break;
    
    // user panel
    case (preg_match('/^([a-zA-Z0-9_-]+)\/compras$/', $request_uri, $matches) ? true : false):
        $_GET['username'] = $matches[1];
        include 'order_history.php';
        break;

    case (preg_match('/^([a-zA-Z0-9_-]+)\/compras\/([a-zA-Z0-9_-]+)$/', $request_uri, $matches) ? true : false):
        $_GET['username'] = $matches[1];
        $_GET['key'] = $matches[2];
        include 'order_details.php';
        break;
    
    case (preg_match('/^([a-zA-Z0-9_-]+)\/editar-perfil$/', $request_uri, $matches) ? true : false):
        $_GET['username'] = $matches[1];
        include 'edit_profile.php';
        break;
    
    case (preg_match('/^([a-zA-Z0-9_-]+)$/', $request_uri, $matches) ? true : false):
        $_GET['username'] = $matches[1];
        include 'user_profile.php';
        break;
        
    default:
        http_response_code(404);
        include '404.php';
        break;
}

?>