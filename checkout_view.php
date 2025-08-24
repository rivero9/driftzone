<!DOCTYPE html>
<html lang="es">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="UTF-8">
    <title>Drift Zone - Carrito de Compras</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL; ?>/styles/basic.css">
    <style>
        .payment-details *:focus {
            outline: none !important;
        }
    </style>
    <script> const baseUrl = "<?= SITE_URL ?>"; </script>
    <script src="<?= SITE_URL; ?>/js/cart_manager.js" defer></script>
    <script src="<?= SITE_URL; ?>/js/payment.js" defer></script>
</head>

<body class="bg-gray-950 text-gray-100">
    <?php include "templates/header.php"; ?>
    <main class="container mx-auto px-4 py-20 pt-40">
        <h2 class="text-5xl font-bold text-center mb-12 header-title">Tu Carrito de Compras</h2>
        <div id="alert-container" class="my-3">
            <?php if (!empty($msg_cart)): ?>
                <div class="p-4 rounded-lg <?= strpos($msg_cart, 'Error') !== false ? 'bg-red-900 border border-red-500' : 'bg-green-900 border border-green-500'; ?>">
                    <?= htmlspecialchars($msg_cart); ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($products_in_cart)): ?>
            <div class="cart-table-container">
                <p id="error-container" class="hidden grid gap-2 my-3 p-4 rounded-lg bg-red-900 border border-red-500"></p>
                </div>
                <div class="block md:hidden" id="cards-products-container">
                    <?php foreach ($products_in_cart as $product): ?>
                        <div class="product-card bg-gray-800 rounded-lg p-4 mb-4" data-product-id="<?= $product['id']; ?>" data-product-name="<?= htmlspecialchars($product['name']); ?>">
                            <div class="flex items-center gap-4">
                                <img src="<?= htmlspecialchars(SITE_URL.'/'.$product['image']); ?>" alt="<?= htmlspecialchars($product['name']); ?>" class="w-20 h-20 object-cover rounded-md">
                                <div class="flex-1">
                                    <h3 class="text-lg font-semibold text-gray-100"><?= htmlspecialchars($product['name']); ?></h3>
                                    <p class="font-bold"><?= CURRENCY . number_format($product['price'], 2, '.', ','); ?></p>
                                </div>
                            </div>
                            <div class="mt-4 flex justify-between items-center">
                                <div class="flex items-center gap-2">
                                    <button class="w-8 h-8 rounded-full bg-gray-700 text-gray-400 hover:text-pink-500 update-amount" data-product-id="<?= $product['id']; ?>" data-action="substract">-</button>
                                    <span class="w-10 text-center font-bold text-gray-100 amount-display <?= $product['class-stock'] ?>" data-product-id="<?= $product['id']; ?>"><?= $product['amount']; ?></span>
                                    <button class="w-8 h-8 rounded-full bg-gray-700 text-gray-400 hover:text-pink-500 update-amount" data-product-id="<?= $product['id']; ?>" data-action="add">+</button>
                                </div>
                                <button class="text-red-500 hover:text-red-700 delete-link" data-product-id="<?= $product['id']; ?>"><i class="fas fa-trash-alt"></i> Eliminar</button>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div class="bg-gray-800 rounded-lg p-4 mb-4">
                        <div class="flex w-full justify-between items-center">
                            <span class="py-4 px-4 text-right font-bold text-xl">Subtotal:</span>
                            <span id="cart-subtotal" class="py-4 px-4 text-right font-bold text-xl"><?= CURRENCY . number_format($cart_total, 2, '.', ','); ?></span>
                        </div>

                        <?php if ($discount_total > 0): ?>
                            <div>
                                <div class="flex w-full justify-between items-center">
                                    <span class="py-4 px-4 text-right font-bold text-xl text-pink-500">Descuento aplicado:</span>
                                    <span id="cart-discount" class="py-4 px-4 text-right font-bold text-xl text-pink-500">- <?= CURRENCY . number_format($discount_total, 2, '.', ','); ?></span>
                                </div>
                                <?php if (!empty($promotion_message)): ?>
                                    <p class="px-4 text-gray-400"><strong>Detalle del Descuento:</strong> <?= htmlspecialchars($promotion_message); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>


                        <div class="flex w-full justify-between items-center">
                            <span class="py-4 px-4 text-right font-bold text-xl">Total:</span>
                            <span id="cart-total" class="py-4 px-4 text-right font-bold text-xl"><?= CURRENCY . number_format($final_total, 2, '.', ','); ?></span>
                        </div>
                    </div>
                </div>
                <div class="hidden md:block overflow-x-auto bg-gray-900 rounded-lg p-6 md:p-10 shadow-lg">
                    <table class="w-full text-left">
                        <thead class="border-b border-gray-700">
                            <tr>
                                <th class="py-3 px-2 md:px-4 text-xl header-title">Producto</th>
                                <th class="py-3 px-2 md:px-4 text-xl header-title text-right">Precio</th>
                                <th class="py-3 px-2 md:px-4 text-xl header-title text-center">Cantidad</th>
                                <th class="py-3 px-2 md:px-4 text-xl header-title text-right">Subtotal</th>
                                <th class="py-3 px-2 md:px-4"></th>
                            </tr>
                        </thead>
                        <tbody id="cart-body">
                            <?php foreach ($products_in_cart as $product): ?>
                                <tr class="border-b border-gray-800 cursor-pointer hover:bg-gray-800" data-product-id="<?= $product['id']; ?>" data-product-name="<?= htmlspecialchars($product['name']); ?>">
                                    <td class="py-4 px-2 md:px-4"><?= htmlspecialchars($product['name']); ?></td>
                                    <td class="py-4 px-2 md:px-4 text-right"><?= CURRENCY . number_format($product['price'], 2, '.', ','); ?></td>
                                    <td class="py-4 px-2 md:px-4 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            <button class="input-quantity w-8 h-8 rounded-full bg-gray-800 text-gray-400 hover:text-pink-500 hover:bg-gray-700 transition-colors duration-200 update-amount" data-product-id="<?= $product['id']; ?>" data-action="substract">-</button>
                                            <span class="w-10 text-center font-bold text-gray-100 amount-display <?= $product['class-stock'] ?>" data-product-id="<?= $product['id']; ?>"><?= $product['amount']; ?></span>
                                            <button class="input-quantity w-8 h-8 rounded-full bg-gray-800 text-gray-400 hover:text-pink-500 hover:bg-gray-700 transition-colors duration-200 update-amount" data-product-id="<?= $product['id']; ?>" data-action="add">+</button>
                                        </div>
                                    </td>
                                    <td class="py-4 px-2 md:px-4 text-right subtotal-cell" data-product-id="<?= $product['id']; ?>"><?= CURRENCY . number_format($product['subtotal'], 2, '.', ','); ?></td>
                                    <td class="py-4 px-2 md:px-4 text-right">
                                        <button class="text-red-500 hover:text-red-700 delete-link" data-product-id="<?= $product['id']; ?>"><i class="fas fa-trash-alt delete-link" data-product-id="<?= $product['id']; ?>"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="border-t border-gray-700">
                            <tr>
                                <td colspan="3" class="py-4 px-4 text-right font-semibold">Subtotal</td>
                                <td colspan="2" class="py-4 px-4 text-right font-bold"><?= CURRENCY . number_format($cart_total, 2, '.', ','); ?></td>
                            </tr>
                            <?php if ($discount_total > 0): ?>
                                <tr>
                                    <td colspan="3" class="py-2 px-4 text-right font-semibold text-pink-500">Descuento aplicado</td>
                                    <td colspan="2" class="py-2 px-4 text-right font-bold text-pink-500">- <?= CURRENCY . number_format($discount_total, 2, '.', ','); ?></td>
                                </tr>
                                <?php if (!empty($promotion_message)): ?>
                                    <tr>
                                        <td colspan="5" class="py-2 px-4 text-right text-gray-400">
                                            <p><strong>Detalle del Descuento:</strong> <?= htmlspecialchars($promotion_message); ?></p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            <?php endif; ?>
                            <tr class="text-2xl font-bold">
                                <td colspan="3" class="py-4 px-4 text-right">Total</td>
                                <td colspan="2" class="py-4 px-4 text-right" id="cart-total"><?= CURRENCY . number_format($final_total, 2, '.', ','); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="checkout-footer mt-12 flex flex-col justify-between items-center gap-8">
                    <div class="coupon-form-container w-full">
                        <h3 class="text-2xl font-bold mb-4 header-title">¿Tienes un cupón?</h3>
                        <?php if (!isset($_SESSION['applied_coupon'])): ?>
                            <form action="<?=  getView('carrito') ?>" method="post" class="flex flex-col sm:flex-row gap-4">
                                <input type="hidden" name="token_cart" value="<?= $_SESSION['token_cart']; ?>">
                                <input type="text" name="coupon_code" placeholder="Ingresa tu cupón" required
                                    class="w-full px-4 py-2 rounded-lg bg-gray-800 border border-gray-700 text-gray-100 placeholder-gray-400 focus:ring-1 focus:ring-pink-500 focus:border-pink-500">
                                <button type="submit" name="apply_coupon" class="px-6 py-2 text-white font-bold rounded-full gradient-neon-pink flex-shrink-0">Aplicar Cupón</button>
                            </form>
                        <?php else: ?>
                            <div class="flex items-center gap-4 bg-gray-800 rounded-lg p-4">
                                <p class="text-gray-300">Cupón aplicado: <strong class="text-pink-400"><?= htmlspecialchars($_SESSION['applied_coupon']['codigo']); ?></strong></p>
                                <form action="<?=  getView('carrito') ?>" method="post" style="display:inline;">
                                    <input type="hidden" name="token_cart" value="<?= $_SESSION['token_cart']; ?>">
                                    <button type="submit" name="remove_coupon" class="text-red-500 hover:text-red-700"><i class="fas fa-trash-alt"></i> Eliminar</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class=" flex flex-col md:flex-row justify-between gap-4 checkout-actions w-full mt-8 md:mt-0">
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <div class="w-full delivery-options bg-gray-900 rounded-lg p-6">
                                <h3 class="text-2xl font-bold mb-4 header-title">Selecciona tu dirección</h3>
                                <div class="form-group">
                                    <label for="mrw-modal-button" class="block text-gray-400 mb-2">Selecciona la sucursal de MRW:</label>
                                    <input type="text" id="mrw-sucursal-display" class="w-full px-4 py-2 rounded-lg bg-gray-800 border border-gray-700 text-gray-100 placeholder-gray-400 cursor-pointer" placeholder="Selecciona una dirección de envío..." readonly>
                                    <input type="hidden" name="mrw_sucursal_id" id="mrw_sucursal_id" required>
                                    <button id="mrw-modal-button" class="w-full mt-4 px-6 py-2 text-white font-bold rounded-full gradient-neon-pink flex-shrink-0">
                                        Seleccionar Sucursal
                                    </button>
                                </div>

                                <div id="mrw-modal" class="py-10 fixed backdrop-blur-[5px] inset-0 z-[600] overflow-y-auto flex items-start justify-center bg-gray-900 bg-opacity-75 hidden">
                                    <div class="bg-gray-800 rounded-lg shadow-xl w-full max-w-xl mx-4 p-6 relative">
                                        <button id="close-modal-mrw-btn" class="absolute top-3 right-3 text-gray-400 hover:text-gray-200 text-2xl leading-none">
                                            &times;
                                        </button>
                                        <h3 class="text-xl font-bold mb-4 text-white">Buscar Sucursal MRW</h3>
                                        <input type="text" id="modal-search-input" class="w-full px-4 py-2 rounded-lg bg-gray-700 border border-gray-600 text-gray-100 placeholder-gray-400 focus:ring-1 focus:ring-pink-500 focus:border-pink-500 mb-4" placeholder="Escribe para filtrar sucursales...">
                                        <div id="modal-autocomplete-list" class="bg-gray-600 grid gap-[1px] autocomplete-items">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="w-full payment-details bg-gray-900 rounded-lg p-6">
                                <h4 class="text-2xl font-bold mb-4 header-title">Detalles de pago</h4>
                                <div id="error-container" class="text-red-400 text-sm mb-4"></div>
                                <div id="paypal-button-container"></div>
                            </div>
                        <?php else: ?>
                            <div class="w-full bg-gray-900 rounded-lg p-6 text-center">
                                <p class="text-gray-300">Para continuar con la compra, por favor <a href="<?= getView('iniciar-sesion') ?>" class="text-pink-500 hover:underline">inicia sesión</a> o <a href="<?= getView('registro') ?>" class="text-pink-500 hover:underline">regístrate</a>.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="bg-gray-900 rounded-lg p-10 text-center shadow-lg">
                <p class="text-2xl font-bold">Tu carrito de compras está vacío.</p>
            </div>
        <?php endif; ?>
    </main>

    <div id="loader" class="hidden fixed top-0 flex items-center justify-center flex-col p-2 h-screen w-screen  bg-black bg-opacity-50 z-[600] backdrop-blur-[5px] px-4 py-20">
        <i class="fas fa-spinner fa-spin text-2xl"></i>
        <span>Procesando la Compra...</span>
    </div>

    <div id="product-details-modal" class=" backdrop-blur-[5px] fixed hidden top-0 left-0 w-full h-full bg-black bg-opacity-50 justify-center items-start flex z-[600] px-4 py-20 overflow-y-auto">
        <div class="bg-gray-900 rounded-lg p-8 max-w-md w-full relative">
            <button id="close-modal-btn" class="absolute top-2 right-2 text-gray-400 hover:text-gray-100"><i class="fas fa-times"></i></button>
            <img id="modal-product-image" src="" alt="Imagen del producto" class="w-full rounded-md mb-4">
            <h3 id="modal-product-name" class="text-2xl font-bold mb-2 header-title"></h3>
            <p id="modal-product-description" class="text-gray-300 mb-4"></p>
            <p class="text-xl font-semibold">Precio: <span id="modal-product-price"></span></p>
        </div>
    </div>

    <?php include "templates/footer.php" ?>

    <script src="https://www.paypal.com/sdk/js?client-id=<?= CLIENT_ID; ?>&currency=<?= CURRENCY_ID; ?>"></script>
    <script>
        const currency = '<?= CURRENCY; ?>';
        const token_cart = '<?= $_SESSION['token_cart'] ?? ''; ?>';
        const token_page = '<?= $token ?? ''; ?>';
        const productsInCart = <?= json_encode($products_in_cart) ?>;
    </script>
</body>

</html>