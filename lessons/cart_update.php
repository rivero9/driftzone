<?php

require '../config/config.php';
require '../config/database.php';

header('Content-Type: application/json');

$data = ['ok' => false];

// Validar el token CSRF para todas las acciones
if (!isset($_POST['token']) || $_POST['token'] !== ($_SESSION['token_cart'] ?? null)) {
    echo json_encode($data);
    exit;
}

$action = $_POST['action'] ?? null;
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$amount = isset($_POST['amount']) ? intval($_POST['amount']) : 0;

if ($id > 0) {
    $db = new Database();
    $con = $db->connect();
    
    // Obtener el precio del producto de la base de datos
    $sql = $con->prepare("SELECT precio, stock FROM productos WHERE id = ? AND activo = 1 LIMIT 1");
    $sql->execute([$id]);
    $product = $sql->fetch(PDO::FETCH_ASSOC);

    if ($product === false) {
        echo json_encode($data);
        exit;
    }
    
    if ($action === 'add') {
        if (!isset($_SESSION['cart']['products'])) $_SESSION['cart']['products'] = [];

        isset($_SESSION['cart']['products'][$id]) 
            ? $_SESSION['cart']['products'][$id] += $amount
            : $_SESSION['cart']['products'][$id] = $amount;

        $totals = getCartTotals($con);

        $data['ok'] = true;
        $data['number'] = count($_SESSION['cart']['products']);
        $data['subtotal'] = number_format($totals['cart_total'], 2, '.', ',');
        $data['discount_total'] = number_format($totals['discount_total'], 2, '.', ',');
        $data['total'] = number_format($totals['final_total'], 2, '.', ',');

    } elseif ($action === 'update') {
        if ($amount <= 0) {
            unset($_SESSION['cart']['products'][$id]);
        } else {
            if ($amount > 10) $amount = 10;
            $_SESSION['cart']['products'][$id] = $amount;
            
            $data['stock'] = $amount > $product['stock'];
        }
        
        $totals = getCartTotals($con);

        $subtotal_item = $_SESSION['cart']['products'][$id] * $product['precio'];

        $data['ok'] = true;
        $data['subtotal_item'] = number_format($subtotal_item, 2, '.', ',');
        $data['subtotal'] = number_format($totals['cart_total'], 2, '.', ',');
        $data['discount_total'] = number_format($totals['discount_total'], 2, '.', ',');
        $data['total'] = number_format($totals['final_total'], 2, '.', ',');
        $data['number'] = count($_SESSION['cart']['products']);

    } elseif ($action === 'delete') {
        unset($_SESSION['cart']['products'][$id]);
        
        $totals = getCartTotals($con);

        $data['ok'] = true;
        $data['subtotal'] = number_format($totals['cart_total'], 2, '.', ',');
        $data['discount_total'] = number_format($totals['discount_total'], 2, '.', ',');
        $data['total'] = number_format($totals['final_total'], 2, '.', ',');
        $data['number'] = count($_SESSION['cart']['products']);
    }
}

echo json_encode($data);

function getCartTotals(PDO $con): array {
    $cart_total = 0;
    $products_in_cart = [];
    if (isset($_SESSION['cart']['products']) && !empty($_SESSION['cart']['products'])) {
        $ids = array_keys($_SESSION['cart']['products']);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        
        $sql = $con->prepare("SELECT id, precio, categoria FROM productos WHERE id IN ($placeholders) AND activo = 1");
        $sql->execute($ids);
        $products_db = $sql->fetchAll(PDO::FETCH_ASSOC);

        foreach ($products_db as $product) {
            $amount = $_SESSION['cart']['products'][$product['id']];
            $subtotal = $amount * $product['precio'];
            $cart_total += $subtotal;
            $products_in_cart[] = [
                'id' => $product['id'],
                'price' => $product['precio'],
                'amount' => $amount,
                'subtotal' => $subtotal,
                'categoria' => $product['categoria']
            ];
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

    return [
        'cart_total' => $cart_total,
        'discount_total' => $discount_total,
        'final_total' => max(0, $final_total)
    ];
}

?>