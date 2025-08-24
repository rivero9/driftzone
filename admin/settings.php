<?php
require '../config/config.php';

// Carga las variables de entorno de .env
$env_path = ROOT_PATH . '/.env';
if (file_exists($env_path)) {
    $env_lines = file($env_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($env_lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        list($key, $value) = explode('=', $line, 2);
        $_ENV[$key] = trim($value, '"');
    }
}

// Validar la sesión y el rol de administrador
if (!isset($_SESSION['user_id']) || $_SESSION['es_admin'] != 1) {
    header("Location: ../index.php");
    exit;
}

// Generar un token CSRF
if (empty($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}
$token = $_SESSION['token'];

// Variables editables desde la interfaz
$editable_vars = ['CURRENCY', 'SITE_NAME', 'LOCATION', 'RIF'];

// Inicializar un array para los errores del formulario
$form_errors = [];
$msg = $_SESSION['msg'] ?? '';
$msg_type = $_SESSION['msg_type'] ?? '';
unset($_SESSION['msg'], $_SESSION['msg_type']);

// Mantener los valores actuales en caso de error de validación
$current_values = [];
foreach ($editable_vars as $var) {
    $current_values[$var] = $_ENV[$var] ?? '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validar el token CSRF
    if (!isset($_POST['token']) || $_POST['token'] !== $token) {
        $msg = 'Error de seguridad: Token CSRF inválido.';
        $msg_type = 'danger';
        // No redirigir, para mostrar el error en la misma página
    } else {
        $new_values = [];

        foreach ($editable_vars as $var) {
            $key = strtolower($var);
            $value = $_POST[$key] ?? '';
            $sanitized_value = trim(htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));
            
            // Re-asignar los valores del POST para mantenerlos en el formulario
            $current_values[$var] = $sanitized_value;

            // Validación de campos vacíos
            if (empty($sanitized_value)) {
                $form_errors[$key] = "El campo '" . ucfirst($key) . "' no puede estar vacío.";
                continue;
            }

            // Validación de formato para el RIF
            if ($var === 'RIF' && !preg_match('/^[JVEG]-\d{8,9}$/', $sanitized_value)) {
                $form_errors[$key] = 'El formato del RIF es incorrecto. Debe ser, por ejemplo: J-123456789';
            }

            // Validación de formato para CURRENCY
            if ($var === 'CURRENCY' && !preg_match('/^[A-Z$€£]{1,5}$/i', $sanitized_value)) {
                $form_errors[$key] = 'El símbolo de la moneda solo debe contener letras o símbolos comunes de moneda.';
            }

            $new_values[$var] = $sanitized_value;
        }

        if (empty($form_errors)) {
            $env_path = ROOT_PATH . '/.env';
            if (file_exists($env_path) && is_writable($env_path)) {
                $env_content = file_get_contents($env_path);

                foreach ($new_values as $key => $value) {
                    if (strpos($value, ' ') !== false || strpos($value, '"') !== false) {
                        $sanitized_value = '"' . str_replace('"', '\"', $value) . '"';
                    } else {
                        $sanitized_value = $value;
                    }
                    $env_content = preg_replace("/^{$key}=.*$/m", "{$key}={$sanitized_value}", $env_content);
                }

                file_put_contents($env_path, $env_content);
                $_SESSION['msg'] = 'Configuración actualizada con éxito.';
                $_SESSION['msg_type'] = 'success';
            } else {
                $_SESSION['msg'] = 'Error: No se pudo escribir en el archivo .env. Verifica los permisos.';
                $_SESSION['msg_type'] = 'danger';
            }
            
            header("Location: settings.php");
            exit;
        } else {
             // Si hay errores, se queda en la misma página y se muestran los errores
             $msg = 'Por favor, corrige los errores del formulario.';
             $msg_type = 'danger';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="styles/style.css">
    <style>
        .loader-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(243, 244, 246, 0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 100;
        }

        .loader-card {
            background-color: #ffffff;
            padding: 2.5rem;
            border-radius: 0.5rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .loader-spinner {
            animation: spin 1.5s linear infinite;
        }

        @keyframes spin {
            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }
    </style>
    <script src="js/settings.js" defer></script>
</head>

<body class="p-4 bg-gray-100 min-h-screen">
    <?php include "layout/layout-start.php"; ?>

    <div id="loader-container" class="loader-overlay hidden">
        <div class="loader-card">
            <svg class="loader-spinner h-12 w-12 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <p class="mt-4 text-gray-700 font-semibold">Guardando configuración...</p>
        </div>
    </div>
    
    <div class="flex items-center justify-between mb-6 border-b-2 pb-4">
        <h1 class="text-3xl font-bold text-gray-800">Configuración del Sitio</h1>
    </div>

    <?php if (!empty($msg)) : ?>
        <div class="p-4 mb-4 text-sm rounded-lg
            <?php echo $msg_type === 'success' ? 'text-green-700 bg-green-100' : 'text-red-700 bg-red-100'; ?>" role="alert">
            <i class="fas <?php echo $msg_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?> mr-2"></i>
            <?php echo htmlspecialchars($msg); ?>
        </div>
    <?php endif; ?>

    <div class="bg-white p-6 rounded-lg border max-w-2xl mx-auto">
        <form action="settings.php" method="POST" id="settings-form" class="space-y-6">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

            <div>
                <label for="shop_name" class="block text-sm font-medium text-gray-700 mb-1">Nombre de la Tienda</label>
                <input type="text" id="shop_name" name="shop_name" value="<?php echo htmlspecialchars($current_values['SITE_NAME'] ?? ''); ?>" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                <p id="error-shop_name" class="mt-1 text-red-500 text-sm hidden"></p>
            </div>
            <div>
                <label for="currency" class="block text-sm font-medium text-gray-700 mb-1">Símbolo de la Moneda</label>
                <input type="text" id="currency" name="currency" value="<?php echo htmlspecialchars($current_values['CURRENCY'] ?? ''); ?>" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                <p id="error-currency" class="mt-1 text-red-500 text-sm hidden"></p>
            </div>
            <div>
                <label for="location" class="block text-sm font-medium text-gray-700 mb-1">Dirección de la Tienda</label>
                <input type="text" id="location" name="location" value="<?php echo htmlspecialchars($current_values['LOCATION'] ?? ''); ?>" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                <p id="error-location" class="mt-1 text-red-500 text-sm hidden"></p>
            </div>
            <div>
                <label for="rif" class="block text-sm font-medium text-gray-700 mb-1">RIF</label>
                <input type="text" id="rif" name="rif" value="<?php echo htmlspecialchars($current_values['RIF'] ?? ''); ?>" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" placeholder="Ej: J-123456789">
                <p id="error-rif" class="mt-1 text-red-500 text-sm hidden"></p>
            </div>

            <div class="flex justify-end gap-4 mt-6">
                <button type="submit" id="submit-button" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-md transition duration-300 flex items-center justify-center">
                    <span id="submit-text"><i class="fas fa-save mr-2"></i> Guardar Cambios</span>
                    <span id="loader-text" class="hidden"><i class="fas fa-spinner fa-spin mr-2"></i> Procesando...</span>
                </button>
            </div>
        </form>
    </div>

    <?php include "layout/layout-end.php"; ?>
    <script>
        <?php if (!empty($form_errors)): ?>
            Object.keys(<?= json_encode($form_errors) ?>).forEach(field => {
                showError(field, <?= json_encode($form_errors) ?>[field]);
            });
            scrollToErrors();
        <?php endif; ?>
    </script>
</body>

</html>