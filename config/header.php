<header>
    <div class="header">
      <img src="images/default-logo.png" alt="logo" class="header_logo">
    </div>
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