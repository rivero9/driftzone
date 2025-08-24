<?php

require '../config/config.php';
require '../config/database.php';

$db = new Database();
$con = $db->connect();

header('Content-Type: application/json');

$response = ['ok' => false];

// Validar el token CSRF para todas las acciones
if (!isset($_POST['token']) || $_POST['token'] !== ($_SESSION['token_cart'] ?? null)) {
    echo json_encode(['ok' => false, 'error' => 'Token de seguridad inválido.']);
    exit;
}

$mrw_sucursal_id = (int)($_POST['mrw_sucursal_id'] ?? 0);
if ($mrw_sucursal_id === 0) {
    echo json_encode(['ok' => false, 'error' => 'No se seleccionó una sucursal de MRW.']);
    exit;
}
else {
    // Validar que la sucursal exista en la base de datos
    $sql_check_mrw = $con->prepare("SELECT id FROM mrw_sucursales WHERE id = ? AND activa = 1");
    $sql_check_mrw->execute([$mrw_sucursal_id]);
    if (!$sql_check_mrw->fetch()) {
        echo json_encode(['ok' => false, 'error' => 'La sucursal seleccionada no es válida.']);
        exit;
    }
}


$cart_total = 0;
$products_in_cart = [];

if (isset($_SESSION['cart']['products']) && !empty($_SESSION['cart']['products'])) {
    $ids = array_keys($_SESSION['cart']['products']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $sql = $con->prepare("SELECT id, nombre, precio, categoria, stock FROM productos WHERE id IN ($placeholders) AND activo = 1");
    $sql->execute($ids);
    $products_db = $sql->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($products_db)) {        
        echo json_encode(['ok' => false, 'error' => 'No se encontraron productos en su carrito.']);
        exit;
    }

    $errorsProducts = [];

    foreach ($products_db as $product) {
        $amount = $_SESSION['cart']['products'][$product['id']];
        $subtotal = $amount * $product['precio'];
        $cart_total += $subtotal;

        if ($amount > $product['stock']) {
            $errorsProducts[] = "La cantidad solicitada para el producto '{$product['nombre']}' excede el stock disponible. (Stock: {$product['stock']})";
            continue;
        }

        $products_in_cart[] = [
            'id' => $product['id'],
            'price' => $product['precio'],
            'amount' => $amount,
            'subtotal' => $subtotal,
            'categoria' => $product['categoria']
        ];
    }

    if (!empty($errorsProducts)) {        
        echo json_encode(['ok' => false, 'error' => $errorsProducts]);
        exit;
    }
}

$discount_total = 0;

// 1. Prioridad: Verificar si se ha aplicado un cupón
if (isset($_SESSION['applied_coupon'])) {
    $coupon_promo = $_SESSION['applied_coupon'];

    if ($coupon_promo['monto_minimo'] === NULL || $cart_total >= $coupon_promo['monto_minimo']) {
        $coupon_discount_value = 0;
        $is_applicable = false;

        if ($coupon_promo['producto_id'] !== NULL || $coupon_promo['categoria_id'] !== NULL) {
            foreach ($products_in_cart as $product) {
                $by_id = $coupon_promo['producto_id'] !== NULL && $product['id'] == $coupon_promo['producto_id'];
                $by_category = $coupon_promo['categoria_id'] !== NULL && (int)$product['categoria'] == (int)$coupon_promo['categoria_id'];

                if ($by_id || $by_category) {
                    $is_applicable = true;
                    if ($coupon_promo['tipo_descuento'] == 'porcentaje') {
                        $coupon_discount_value += ($product['subtotal'] * $coupon_promo['valor']) / 100;
                    } else {
                        $coupon_discount_value += $coupon_promo['valor'] * $product['amount'];
                    }
                }
            }
        } else {
            $is_applicable = true;
            if ($coupon_promo['tipo_descuento'] == 'porcentaje') {
                $coupon_discount_value = ($cart_total * $coupon_promo['valor']) / 100;
            } else {
                $coupon_discount_value = $coupon_promo['valor'];
            }
        }

        if ($is_applicable && $coupon_discount_value > 0) {
            $discount_total = $coupon_discount_value;
        } else {
            // El cupón no aplica, no se aplican descuentos
            unset($_SESSION['applied_coupon']);
        }
    } else {
        // No se cumple el monto mínimo, no se aplican descuentos
        unset($_SESSION['applied_coupon']);
    }
} else {
    // 2. Si no hay cupón, buscar y aplicar la mejor promoción automática
    $now = date('Y-m-d H:i:s');
    $sql = "SELECT * FROM promociones WHERE codigo IS NULL AND activo = 1 AND fecha_inicio <= ? AND fecha_fin >= ?";
    $stmt = $con->prepare($sql);
    $stmt->execute([$now, $now]);
    $auto_promos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($auto_promos) $_SESSION['applied_coupon'] = $auto_promos['id'];
    $max_discount = 0;

    foreach ($auto_promos as $promo) {
        $current_discount_value = 0;
        if ($promo['monto_minimo'] !== NULL && $cart_total < $promo['monto_minimo']) {
            continue;
        }

        $is_applicable = false;
        foreach ($products_in_cart as $product) {
            $by_id = $promo['producto_id'] !== NULL && $product['id'] == $promo['producto_id'];
            $by_category = $promo['categoria_id'] !== NULL && (int)$product['categoria'] == (int)$promo['categoria_id'];

            if ($by_id || $by_category) {
                $is_applicable = true;
                if ($promo['tipo_descuento'] == 'porcentaje') {
                    $current_discount_value += ($product['subtotal'] * $promo['valor']) / 100;
                } else {
                    $current_discount_value += $promo['valor'] * $product['amount'];
                }
            }
        }

        if ($promo['producto_id'] === NULL && $promo['categoria_id'] === NULL && $is_applicable === false) {
            $is_applicable = true;
            if ($promo['tipo_descuento'] == 'porcentaje') {
                $current_discount_value = ($cart_total * $promo['valor']) / 100;
            } else {
                $current_discount_value = $promo['valor'];
            }
        }
        if ($current_discount_value > $max_discount) {
            $max_discount = $current_discount_value;
        }
    }
    $discount_total = $max_discount;
}

$final_total = $cart_total - $discount_total;

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://api.sandbox.paypal.com/v1/oauth2/token");
curl_setopt($ch, CURLOPT_HEADER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERPWD, CLIENT_ID . ":" . CLIENT_SECRET);
curl_setopt($ch, CURLOPT_POSTFIELDS, "grant_type=client_credentials");
$response = curl_exec($ch);
curl_close($ch);

$token_data = json_decode($response);
$access_token = $token_data->access_token;

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://api.sandbox.paypal.com/v2/checkout/orders");
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    'Authorization: Bearer ' . $access_token,
    'Content-Type: application/json',
));
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'intent' => 'CAPTURE',
    'purchase_units' => [
        [
            'amount' => [
                'currency_code' => CURRENCY_ID,
                'value' => number_format($final_total, 2, '.', ''),
            ],
        ],
    ],
]));

$response = curl_exec($ch);
curl_close($ch);

$order_data = json_decode($response);

if (isset($order_data->id)) {
    echo json_encode(['ok' => true, 'id' => $order_data->id]);
} else {
    // Manejo de errores
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo crear la orden en PayPal.']);
}