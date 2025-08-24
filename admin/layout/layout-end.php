</main>


<script>
    // Lógica para el menú desplegable
    const mobileMenu = document.getElementById('mobile-menu');
    const menuToggle = document.getElementById('menu-toggle');
    const desktopNav = document.getElementById('desktop-nav');
    const settingsLink = document.getElementById('settings-link');
    const logoutLink = document.getElementById('logout-link');
    const closeMenuBar = document.getElementById('close-menu-bar');

    menuToggle.addEventListener('click', function() {
        mobileMenu.classList.toggle('show');
    });

    closeMenuBar.addEventListener('click', function() {
        mobileMenu.classList.toggle('show');
    });

    // Script para manejar la visibilidad de los elementos según el tamaño de la pantalla
    const handleScreenSize = () => {
        if (window.innerWidth >= 1450) {
            menuToggle.classList.add('hidden');
            desktopNav.classList.remove('hidden');
            settingsLink.classList.remove('hidden');
            logoutLink.classList.remove('hidden');
            mobileMenu.classList.remove('show'); // Asegura que el menú móvil esté cerrado
        } else {
            menuToggle.classList.remove('hidden');
            desktopNav.classList.add('hidden');
            settingsLink.classList.add('hidden');
            logoutLink.classList.add('hidden');
        }
    };

    // Llama a la función al cargar la página y al redimensionar la ventana
    window.addEventListener('resize', handleScreenSize);
    window.addEventListener('DOMContentLoaded', handleScreenSize);
</script>