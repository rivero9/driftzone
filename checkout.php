<?php

require 'config/config.php';
require 'config/database.php';
require 'lessons/client_functions.php';

$db = new Database();
$con = $db->connect();

$products_in_cart = [];
$cart_total = 0;
$discount_total = 0;
$promotion_message = '';

if (!isset($_SESSION['token_cart'])) $_SESSION['token_cart'] = hash_hmac("sha1", time(), KEY_TOKEN);

// Lógica para aplicar un cupón
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_coupon'])) {
    if (!isset($_POST['token_cart']) || !isset($_SESSION['token_cart']) || $_POST['token_cart'] !== $_SESSION['token_cart']) {
        $_SESSION['msg_cart'] = 'Error de seguridad: Token CSRF inválido.';
    } else {
        $coupon_code = trim($_POST['coupon_code'] ?? '');
        $now = date('Y-m-d H:i:s');

        $sql = "SELECT * FROM promociones WHERE codigo = ? AND activo = 1 AND fecha_inicio <= ? AND fecha_fin >= ? LIMIT 1";
        $stmt = $con->prepare($sql);
        $stmt->execute([$coupon_code, $now, $now]);
        $coupon_promo = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($coupon_promo) {
            $_SESSION['applied_coupon'] = $coupon_promo;
            $_SESSION['msg_cart'] = 'Cupón aplicado con éxito.';
        } else {
            unset($_SESSION['applied_coupon']);
            $_SESSION['msg_cart'] = 'El cupón no es válido, ha expirado o no existe.';
        }
    }
    header('Location: ' . getView('carrito'));
    exit;
}

// Lógica para eliminar el cupón
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_coupon'])) {
    unset($_SESSION['applied_coupon']);
    $_SESSION['msg_cart'] = 'Cupón eliminado.';
    header('Location: ' . getView('carrito'));
    exit;
}

$msg_cart = $_SESSION['msg_cart'] ?? '';
unset($_SESSION['msg_cart']);

if (isset($_SESSION['cart']['products']) && !empty($_SESSION['cart']['products'])) {
    $ids = array_keys($_SESSION['cart']['products']);
    if (!empty($ids)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = $con->prepare("SELECT id, nombre, descripcion, imagen, precio, categoria, stock FROM productos WHERE id IN ($placeholders) AND activo = 1");
        $sql->execute($ids);
        $products_db = $sql->fetchAll(PDO::FETCH_ASSOC);

        foreach ($products_db as $product) {
            $id = $product['id'];
            $amount = $_SESSION['cart']['products'][$id];
            $subtotal = $amount * $product['precio'];
            $cart_total += $subtotal;


            $products_in_cart[] = [
                'id' => $id,
                'name' => $product['nombre'],
                'description' => $product['descripcion'],
                'image' => $product['imagen'],
                'price' => $product['precio'],
                'amount' => $amount,
                'class-stock' => $amount > $product['stock'] ? 'text-red-500' : '',
                'subtotal' => $subtotal,
                'categoria' => $product['categoria']
            ];
        }
    }
}

// 1. Prioridad: Verificar si se ha aplicado un cupón
if (isset($_SESSION['applied_coupon'])) {
    $coupon_promo = $_SESSION['applied_coupon'];

    // Verificar si el monto mínimo del cupón se cumple
    if ($coupon_promo['monto_minimo'] === NULL || $cart_total >= $coupon_promo['monto_minimo']) {
        $coupon_discount_value = 0;
        $is_applicable = false;

        // Si el cupón aplica a un producto o categoría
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
        } else { // Si el cupón es general para el carrito
            $is_applicable = true;
            if ($coupon_promo['tipo_descuento'] == 'porcentaje') {
                $coupon_discount_value = ($cart_total * $coupon_promo['valor']) / 100;
            } else {
                $coupon_discount_value = $coupon_promo['valor'];
            }
        }

        if ($is_applicable && $coupon_discount_value > 0) {
            $discount_total = $coupon_discount_value;
            $promotion_message = 'Cupón aplicado: ' . htmlspecialchars($coupon_promo['codigo']);
        } else {
            $_SESSION['msg_cart'] = 'El cupón "' . htmlspecialchars($coupon_promo['codigo']) . '" no aplica a ninguno de los productos en tu carrito o no se cumple el monto mínimo.';
            unset($_SESSION['applied_coupon']);
            header('Location: ' . getView('carrito'));
            exit;
        }
    } else {
        $_SESSION['msg_cart'] = 'El cupón "' . htmlspecialchars($coupon_promo['codigo']) . '" requiere una compra mínima de ' . CURRENCY . number_format($coupon_promo['monto_minimo'], 2) . '.';
        unset($_SESSION['applied_coupon']);
        header('Location: ' . getView('carrito'));
        exit;
    }
} else {
    // 2. Si no hay cupón, buscar y aplicar la mejor promoción automática
    $now = date('Y-m-d H:i:s');
    $sql = "SELECT * FROM promociones WHERE codigo IS NULL AND activo = 1 AND fecha_inicio <= ? AND fecha_fin >= ?";
    $stmt = $con->prepare($sql);
    $stmt->execute([$now, $now]);
    $auto_promos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $max_discount = 0;
    $best_promo_details = [];

    foreach ($auto_promos as $promo) {
        $current_discount_value = 0;
        if ($promo['monto_minimo'] !== NULL && $cart_total < $promo['monto_minimo']) {
            continue;
        }

        $is_applicable = false;
        $promo_by_id = false;
        $promo_by_category = false;

        foreach ($products_in_cart as $product) {
            $by_id = $promo['producto_id'] !== NULL && $product['id'] == $promo['producto_id'];
            $by_category = $promo['categoria_id'] !== NULL && (int)$product['categoria'] == (int)$promo['categoria_id'];

            if ($by_id || $by_category) {
                $is_applicable = true;
                $promo_by_id = $by_id;
                $promo_by_category = $by_category;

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
            $best_promo_details = [
                'tipo' => $promo['tipo_descuento'],
                'valor' => $promo['valor'],
                'producto_id' => $promo_by_id ? $promo['producto_id'] : null,
                'categoria_id' => $promo_by_category ? $promo['categoria_id'] : null
            ];
        }
    }

    $discount_total = $max_discount;
    $applied_promo_details = $best_promo_details;

    if ($applied_promo_details) {
        $target = '';
        if ($applied_promo_details['producto_id'] !== NULL) {
            $sql_product_name = $con->prepare("SELECT nombre FROM productos WHERE id = ?");
            $sql_product_name->execute([$applied_promo_details['producto_id']]);
            $product_name = $sql_product_name->fetchColumn();
            $target = ' al producto "' . htmlspecialchars($product_name) . '"';
        } elseif ($applied_promo_details['categoria_id'] !== NULL) {
            $sql_category_name = $con->prepare("SELECT nombre FROM categorias WHERE id = ?");
            $sql_category_name->execute([$applied_promo_details['categoria_id']]);
            $category_name = $sql_category_name->fetchColumn();
            $target = ' a la categoría "' . htmlspecialchars($category_name) . '"';
        } else {
            $target = ' al total del carrito';
        }

        if ($applied_promo_details['tipo'] == 'porcentaje') {
            $promotion_message = "Promoción automática: Descuento del " . htmlspecialchars($applied_promo_details['valor']) . "% aplicado" . $target;
        } else {
            $promotion_message = "Promoción automática: Descuento de " . CURRENCY . htmlspecialchars(number_format($applied_promo_details['valor'], 2)) . " aplicado" . $target;
        }
    }
}

$final_total = $cart_total - $discount_total;
$final_total = max(0, $final_total);

// Lógica de pago
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['cart']['products']) && !empty($_SESSION['cart']['products'])) {
        $token = generateToken();
        $_SESSION['token'] = $token;
    }
}

require "checkout_view.php";

?>