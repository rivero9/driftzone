<header class="shadow-lg fixed top-0 w-full z-[500] bg-[#111827af] backdrop-blur-[20px]">
    <div class="w-full mx-auto px-4 py-4 flex justify-between items-center">
        <a href="<?= SITE_URL ?>" class="text-3xl font-bold text-[var(--neon-pink)] header-title">DRIFTZONE</a>

        <nav class="hidden xl:flex space-x-8">
            <a href="<?= SITE_URL ?>" class="hover:text-[var(--neon-pink)] transition-colors">Inicio</a>
            <a href="<?= getView('productos') ?>" class="hover:text-[var(--neon-pink)] transition-colors">Productos</a>
            <a href="#" class="hover:text-[var(--neon-pink)] transition-colors">Marcas</a>
            <a href="#" class="hover:text-[var(--neon-pink)] transition-colors">Sobre Nosotros</a>
            <a href="#" class="hover:text-[var(--neon-pink)] transition-colors">Contacto</a>
        </nav>

        <div class="flex items-center space-x-6">
            <?php if (isset($_SESSION['user_id']) && isset($_SESSION['user_name'])): ?>
                <div class="relative group">
                    <button id="user-menu-button" class="relative hover:text-[var(--neon-pink)] transition-colors duration-200 focus:outline-none">
                        <i class="fas fa-user text-xl"></i>
                    </button>

                    <div id="user-menu-dropdown" class="absolute hidden top-full right-0 mt-3 w-48 rounded-md shadow-lg bg-gray-800 ring-1 ring-gray-700 ring-opacity-50 z-50 transition-all duration-200 transform scale-95 opacity-0 origin-top-right">
                        <div class="py-1" role="menu" aria-orientation="vertical" aria-labelledby="user-menu-button">
                            <div class="block px-4 py-2 text-sm text-gray-300 border-b border-gray-700">
                                Hola, <span class="font-bold text-pink-400"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
                            </div>

                            <?php if (isset($_SESSION['user_id']) && $_SESSION['es_admin'] == 1): ?>
                            <a href="<?= SITE_URL.'/admin/' ?>" class="block px-4 py-2 text-sm text-gray-200 hover:bg-gray-700 hover:text-[var(--neon-pink)] transition-colors duration-200" role="menuitem">
                                <i class="fas fa-chart-line mr-2"></i> Dashboard
                            </a>
                            <?php endif ?>

                            <a href="<?= getView($_SESSION['user_name']) ?>" class="block px-4 py-2 text-sm text-gray-200 hover:bg-gray-700 hover:text-[var(--neon-pink)] transition-colors duration-200" role="menuitem">
                                <i class="fas fa-user mr-2"></i> Ver Perfil
                            </a>
                            <a href="<?= getView($_SESSION['user_name'].'/compras') ?>" class="block px-4 py-2 text-sm text-gray-200 hover:bg-gray-700 hover:text-[var(--neon-pink)] transition-colors duration-200" role="menuitem">
                                <i class="fas fa-shopping-bag mr-2"></i> Mis Compras
                            </a>
                            <a href="<?= getView('salir') ?>" class="block px-4 py-2 text-sm text-gray-200 hover:bg-gray-700 hover:text-[var(--neon-pink)] transition-colors duration-200" role="menuitem">
                                <i class="fas fa-sign-out-alt mr-2"></i> Salir
                            </a>
                        </div>
                    </div>
                </div>

                <script>
                    const userMenuButton = document.getElementById('user-menu-button');
                    const userMenuDropdown = document.getElementById('user-menu-dropdown');

                    if (userMenuButton && userMenuDropdown) {
                        // Función para mostrar/ocultar el menú
                        function toggleMenu() {
                            const isHidden = userMenuDropdown.classList.contains('hidden');
                            if (isHidden) {
                                userMenuDropdown.classList.remove('hidden', 'scale-95', 'opacity-0');
                                userMenuDropdown.classList.add('scale-100', 'opacity-100');
                            } else {
                                userMenuDropdown.classList.remove('scale-100', 'opacity-100');
                                userMenuDropdown.classList.add('scale-95', 'opacity-0');
                                // Ocultar completamente después de la transición
                                setTimeout(() => {
                                    userMenuDropdown.classList.add('hidden');
                                }, 200);
                            }
                        }

                        userMenuButton.addEventListener('click', (event) => {
                            event.preventDefault();
                            event.stopPropagation(); // Evita que el clic se propague al documento
                            toggleMenu();
                        });

                        // Cerrar el menú si se hace clic fuera de él
                        document.addEventListener('click', (event) => {
                            if (!userMenuButton.contains(event.target) && !userMenuDropdown.contains(event.target)) {
                                if (!userMenuDropdown.classList.contains('hidden')) {
                                    toggleMenu();
                                }
                            }
                        });

                        // Opcional: Cerrar menú si la tecla 'Escape' es presionada
                        document.addEventListener('keydown', (event) => {
                            if (event.key === 'Escape' && !userMenuDropdown.classList.contains('hidden')) {
                                toggleMenu();
                            }
                        });
                    }
                </script>
            <?php else: ?>
                <a href="<?= getView('iniciar-sesion') ?>" class="p-2 pl-4 pr-4 bg-gray-800 border-t border-solid border-[#fff8] rounded-[50px] relative">Iniciar sesión</a>
            <?php endif ?>


            <a href="<?=  getView('carrito') ?>" class="relative"><i class="fas fa-shopping-cart text-xl"></i>
                <span id="cart-number" class="absolute -top-2 -right-2 bg-[var(--neon-pink)] text-white text-xs rounded-full h-5 w-5 flex items-center justify-center neon-box-shadow">
                    <?= isset($_SESSION['cart']['products']) ? count($_SESSION['cart']['products']) : 0 ?>
                </span>
            </a>
            <button class="xl:hidden text-2xl" id="mobile-menu-button"><i class="fas fa-bars"></i></button>
        </div>
    </div>
</header>

<div id="mobile-menu" class="fixed inset-0 bg-gray-950 z-40 hidden xl:hidden">
    <div class="flex justify-end p-4">
        <button id="close-menu-button" class="text-3xl"><i class="fas fa-times"></i></button>
    </div>
    <nav class="flex flex-col items-center space-y-8 mt-16 text-2xl">
        <a href="<?= SITE_URL ?>" class="hover:text-[var(--neon-pink)] transition-colors">Inicio</a>
        <a href="<?= getView('productos') ?>" class="hover:text-[var(--neon-pink)] transition-colors">Productos</a>
        <a href="#" class="hover:text-[var(--neon-pink)] transition-colors">Marcas</a>
        <a href="#" class="hover:text-[var(--neon-pink)] transition-colors">Sobre Nosotros</a>
        <a href="#" class="hover:text-[var(--neon-pink)] transition-colors">Contacto</a>
    </nav>
</div>
<script>
    const mobileMenuButton = document.getElementById("mobile-menu-button");
    const mobileMenu = document.getElementById("mobile-menu");

    if (mobileMenuButton && mobileMenu) {
        mobileMenuButton.addEventListener("click", () =>
            mobileMenu.classList.toggle("hidden")
        );
    }

    const siteURL = "<?= SITE_URL ?>";
</script>