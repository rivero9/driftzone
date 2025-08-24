<header class="p-4 rounded-[50px] nav-card sticky top-0 z-50">
    <div class="flex items-center justify-between mx-auto">
        <div class="flex items-center space-x-8 w-full justify-between">
            <a href="<?= getView('') ?>" class="text-2xl font-bold text-gray-800">
                <img src="../img/logo.png" alt="Logo" class="h-8">
            </a>
            <nav class="hidden" id="desktop-nav">
                <ul class="flex space-x-6">
                    <li><a href="./" class="nav-link font-medium text-gray-600 hover:text-indigo-600 active-link flex items-center space-x-2"><i class="fas fa-chart-line"></i><span>Dashboard</span></a></li>
                    <li><a href="orders.php" class="nav-link font-medium text-gray-600 hover:text-indigo-600 flex items-center space-x-2"><i class="fas fa-box-open"></i><span>Pedidos</span></a></li>
                    <li><a href="products.php" class="nav-link font-medium text-gray-600 hover:text-indigo-600 flex items-center space-x-2"><i class="fas fa-cube"></i><span>Productos</span></a></li>
                    <li><a href="categories.php" class="nav-link font-medium text-gray-600 hover:text-indigo-600 flex items-center space-x-2"><i class="fas fa-tags"></i><span>Categorías</span></a></li>
                    <li><a href="users.php" class="nav-link font-medium text-gray-600 hover:text-indigo-600 flex items-center space-x-2"><i class="fas fa-users"></i><span>Usuarios</span></a></li>
                    <li><a href="promotions.php" class="nav-link font-medium text-gray-600 hover:text-indigo-600 flex items-center space-x-2"><i class="fas fa-gift"></i><span>Promociones</span></a></li>
                    <li><a href="mrw_sucursales.php" class="nav-link font-medium text-gray-600 hover:text-indigo-600 flex items-center space-x-2"><i class="fas fa-truck"></i><span>Direcciones de envío</span></a></li>
                    <i><a href="settings.php" class="nav-link font-medium text-gray-600 hover:text-indigo-600 flex items-center space-x-2" id="settings-link"><i class="fas fa-cog"></i><span>Settings</span></a></i>
                    <i><a href="<?= getView('salir') ?>" class="nav-link font-medium text-gray-600 hover:text-indigo-600 flex items-center space-x-2" id="logout-link"><i class="fas fa-sign-out-alt"></i><span>Salir</span></a></i>
                </ul>
            </nav>
            <span class="p-2 pl-5 pr-5 !ml-4 bg-gray-100 rounded-[50px] max-w-[150px] truncate"><?= $_SESSION['user_name'] ?></span>
        </div>
        <div class="flex items-center space-x-4 ml-4">
            <button id="menu-toggle" class="text-gray-600 hover:text-indigo-600 focus:outline-none hidden" id="menu-button">
                <i class="fas fa-bars text-xl"></i>
            </button>
        </div>
    </div>
    <nav id="mobile-menu" class="mobile-nav-menu">
        <div class="mobile-nav-menu_exit">
            <p class="text"><?= $_SESSION['user_name'] ?></p>
            <button type="button" id="close-menu-bar">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <ul class="flex flex-col">
            <li><a href="./" class="nav-link font-medium flex items-center space-x-2"><i class="fas fa-chart-line"></i><span>Dashboard</span></a></li>
            <li><a href="orders.php" class="nav-link font-medium flex items-center space-x-2"><i class="fas fa-box-open"></i><span>Pedidos</span></a></li>
            <li><a href="products.php" class="nav-link font-medium flex items-center space-x-2"><i class="fas fa-cube"></i><span>Productos</span></a></li>
            <li><a href="categories.php" class="nav-link font-medium flex items-center space-x-2"><i class="fas fa-tags"></i><span>Categorías</span></a></li>
            <li><a href="users.php" class="nav-link font-medium flex items-center space-x-2"><i class="fas fa-users"></i><span>Usuarios</span></a></li>
            <li><a href="promotions.php" class="nav-link font-medium flex items-center space-x-2"><i class="fas fa-gift"></i><span>Promociones</span></a></li>
            <li><a href="mrw_sucursales.php" class="nav-link font-medium flex items-center space-x-2"><i class="fas fa-truck"></i><span>Direcciones de envío</span></a></li>
            <li><a href="settings.php" class="nav-link font-medium flex items-center space-x-2"><i class="fas fa-cog"></i><span>Settings</span></a></li>
            <li><a href="<?= getView('salir') ?>" class="nav-link font-medium flex items-center space-x-2"><i class="fas fa-sign-out-alt"></i><span>Salir</span></a></li>
        </ul>
    </nav>
</header>


<main id="main-content" class="bg-white w-full mx-auto mt-4 p-6 main-card rounded-xl">