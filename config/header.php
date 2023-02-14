<header>
    <?php if (isset($_SESSION['user_name'])){ ?>
    <div class="header">
      <a href="index.php" class="header_logo">
        <img src="images/default-logo.png" alt="logo" class="header_logo">
      </a>
      <button type="button" class="header_user"><?= $_SESSION['user_name']; ?></button>
    </div>
    <div class="user-panel">
      <button type="button" class="user-panel_close">x</button>
      <div class="user-panel_data">
        <img src="images/default-image.jpg" alt="usuario" class="user-panel_data_img">
        <h3 class="user-panel_data_user-name"><?= $_SESSION['user_name']; ?></h3>
      </div>
      <div class="user-panel_body">
        <a href="#" class="user-panel_btn">Historial de compras</a>
      </div>
      <div class="user-panel_footer">
        <a href="#" class="user-panel_btn">Configuración</a>
        <a href="lessons/logout.php?user_id=<?= $_SESSION['user_id']; ?>" class="user-panel_btn">Cerrar sesión</a>
      </div>
    </div>
    <script>
      
      let userPanel = document.querySelector('.user-panel');
      let openPanel = document.querySelector('.header_user');
      let closePanel = document.querySelector('.user-panel_close');
      openPanel.addEventListener('click',()=>{
        userPanel.style.animation = "show-user-panel .5s ease-out forwards";
      })
      closePanel.addEventListener('click',()=>{
        userPanel.style.animation = "close-user-panel .4s ease-out forwards";
      })

    </script>
    <?php } else { ?>
    <div class="header header-logout">
      <a href="index.php" class="header_logo">
        <img src="images/default-logo.png" alt="logo" class="header_logo">
      </a>
      <p class="header_text">
        <a href="login.php" class="header_btn">Iniciar sesión</a> / 
        <a href="register.php" class="header_btn">Registrarse</a>
      </p>
    </div>
      <?php } ?>
    <nav class="nav">
      <div class="nav_content">
        <ul class="nav_content_list">
          <li class="nav_content_list_elm">
            <a href="index.php" class="nav_content_list_elm_btn">
              <img src="images/icons/home.png" alt="inicio">
              <p class="nav_content_list_elm_title">Inicio</p>
            </a>
          </li>
          <li class="nav_content_list_elm">
            <a href="checkout.php" id="show-car" class="nav_content_list_elm_btn">
              <img src="images/icons/shopping-cart.png" alt="carrito">
              <span id="cart-counter"><?php echo $num_cart; ?></span>
              <p class="nav_content_list_elm_title">Carrito</p>
            </a>
          </li>
          <li class="nav_content_list_elm">
            <button id="show-car" class="nav_content_list_elm_btn">
              <img src="images/icons/menu.png" alt="menu">
              <p class="nav_content_list_elm_title">Menú</p>
            </button>
          </li>
          <li class="nav_content_list_elm">
            <a href="index.php" class="nav_content_list_elm_btn">
              <img src="images/icons/team.png" alt="nosotrso">
              <p class="nav_content_list_elm_title">Nosotros</p>
            </a>
          </li>
        </ul>
      </div>
    </nav>
</header>
<script>

  const nav = document.querySelector('.nav');
  window.addEventListener('scroll',()=>{
    if (window.scrollY > 0 && window.innerWidth >= 800) nav.classList.add('nav-full-screen');
    else if (window.scrollY == 0 && window.innerWidth >= 800) nav.classList.remove('nav-full-screen');
  })

</script>