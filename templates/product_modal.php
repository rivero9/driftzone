<div id="product-modal" class="transition-opacity ease-in hidden opacity-0 backdrop-blur-[5px] px-4 py-8 fixed top-0 left-0 w-full h-full bg-black bg-opacity-50 z-[600] overflow-y-auto">
    <div class="relative border-t border-b border-solid border-[#fffa] bg-gray-900 rounded-lg max-w-2xl mx-auto my-12 p-8">

        <button type="button" id="close-modal-btn" class="absolute top-3 right-3 text-gray-400 bg-transparent hover:text-gray-500 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center" data-modal-toggle="product-modal">
            <i class="fas fa-close"></i>
        </button>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div>
                <img id="modal-product-image" src="" alt="Imagen de prueba del producto" class="rounded-lg w-full h-auto object-cover border-2 border-gray-700">
            </div>

            <div class="flex flex-col justify-between">
                <div>
                    <h3 id="modal-product-title" class="text-3xl font-bold header-title mb-2"></h3>
                    <p id="modal-product-description" class="text-gray-400 mb-4 text-sm leading-relaxed"></p>
                    <div class="mb-4">
                        <span id="modal-product-price" class="text-4xl font-extrabold text-white">$XX.XX</span>
                    </div>
                </div>

                <div class="mt-4">
                    <button id="decrease-amount" class="w-8 h-8 rounded-full bg-gray-700 text-gray-400 hover:text-pink-500">-</button>
                    <span id="quantity" class="w-10 text-center font-bold text-gray-100 amount-display mx-3" data-value="1">1</span>
                    <button id="increase-amount" class="w-8 h-8 rounded-full bg-gray-700 text-gray-400 hover:text-pink-500">+</button>
                </div>

                <button data-id="0" data-quantity="true" id="btn-modal-add-to-cart" class="add-to-cart mt-4 px-6 py-2 text-white font-bold rounded-full gradient-neon-pink w-full">
                    <i class="fas fa-cart-plus text-xl"></i> Agregar al carrito
                </button>
            </div>
        </div>
    </div>

</div>