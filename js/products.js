"use strict";

const productGrid = document.getElementById("product-grid");
const searchInput = document.getElementById("product-search");
const sortBySelect = document.getElementById("sort-by");
const categorySelect = document.getElementById("category-select");

// Variables para la paginación dinámica
const productsPerPage = 12;
let currentPage = 0;
let currentProducts = [...products];
let sentinelObserver = null;

const imageArray = [];

products.forEach((product) => {
    const img = new Image();
    img.src = baseUrl + '/' + product.imagen;
    img.onerror = () => {
      console.error(`Error al cargar la imagen: ${product.imagen}`);
      resolve();
    };

    const id = product.id.toString();
    imageArray.push({ id, img });
});

function createProductCard(product) {
    const image = imageArray.find((img) => img.id == product.id);

  return `
      <div class="product-card bg-gray-900 rounded-lg overflow-hidden lazy-card transform translate-y-8 transition-all duration-700 ease-in-out">
        <div class="relative h-48 overflow-hidden">
          ${
            image
              ? `<img data-src="${image.img.src}" alt="${product.nombre}" class="lazy-image w-full h-full object-cover">`
              : `<div class="w-full h-full bg-gray-200 flex items-center justify-center text-gray-500 text-lg font-semibold">Sin imagen</div>`
          }
          <div class="absolute inset-0 bg-gradient-to-t from-black via-transparent to-transparent opacity-70"></div>
        </div>
        <div class="p-6">
          <h3 class="text-xl font-bold header-title w-full truncate">${
            product.nombre
          }</h3>
          <p class="mt-2 text-gray-400 line-clamp-3 overflow-hidden text-ellipsis">${
            product.descripcion
          }</p>
          <div class="mt-4 flex flex-col items-center">
            <span class="text-3xl font-extrabold text-white">${
              product.precio
            }${currency}</span>
            <button data-id="${
              product.id
            }" class="add-to-cart-btn mt-4 px-6 py-2 text-white font-bold rounded-full gradient-neon-pink w-full"><i class="fas fa-cart-plus text-xl"></i> Agregar al carrito</button>
            <button data-id="${
              product.id
            }" class="show-product-details mt-2 px-6 py-2 text-white text-sm rounded-full bg-gray-800 w-full border-t border-solid border-[#fff8]">Ver más</button>
          </div>
        </div>
      </div>
    `;
}

// Renderiza un fragmento de productos en la cuadrícula
function renderProductChunk(productsToRender) {
  const fragment = document.createDocumentFragment();
  productsToRender.forEach((product) => {
    const tempDiv = document.createElement("div");
    tempDiv.innerHTML = createProductCard(product);
    fragment.appendChild(tempDiv.firstElementChild);
  });

  productGrid.appendChild(fragment);

  attachEventListeners();
  initLazyLoading();
}

// Maneja la paginación y la carga de nuevos productos
async function loadMoreProducts() {
  if (sentinelObserver) {
    sentinelObserver.disconnect();
  }

  const startIndex = currentPage * productsPerPage;
  const endIndex = startIndex + productsPerPage;
  const productsToLoad = currentProducts.slice(startIndex, endIndex);

  if (productsToLoad.length > 0) {
    renderProductChunk(productsToLoad);
    currentPage++;

    // Crea y observa un nuevo centinela si hay más productos
    if (endIndex < currentProducts.length) {
      const sentinel = document.createElement("div");
      sentinel.id = "sentinel";
      sentinel.classList.add("col-span-full", "h-1");
      productGrid.appendChild(sentinel);

      sentinelObserver = new IntersectionObserver(
        (entries) => {
          if (
            entries &&
            entries.length > 0 &&
            entries.every((entry) => entry.isIntersecting)
          ) {
            sentinel.remove();
            loadMoreProducts();
          }
        },
        { rootMargin: "200px" }
      );

      sentinelObserver.observe(sentinel);
    }
  } else if (currentPage === 0) {
    productGrid.innerHTML =
      '<p class="col-span-full text-center text-gray-400">No se encontraron productos.</p>';
  }
}

function renderCategoryOptions() {
  categorySelect.innerHTML =
    '<option value="all">Todas las categorías</option>';
  allCategories.forEach((category) => {
    const option = document.createElement("option");
    option.value = category.id;
    option.textContent = category.nombre;
    categorySelect.appendChild(option);
  });
}

function filterAndSortProducts() {
  const searchTerm = searchInput.value.toLowerCase();
  const sortValue = sortBySelect.value;
  const categoryId = categorySelect.value;

  let filteredProducts = products.filter(
    (product) =>
      (product.nombre.toLowerCase().includes(searchTerm) ||
        product.descripcion.toLowerCase().includes(searchTerm)) &&
      (categoryId === "all" || product.categoria_id == categoryId)
  );

  filteredProducts.sort((a, b) => {
    if (sortValue === "price-asc") return a.precio - b.precio;
    if (sortValue === "price-desc") return b.precio - a.precio;
    if (sortValue === "name-asc") return a.nombre.localeCompare(b.nombre);
    if (sortValue === "name-desc") return b.nombre.localeCompare(a.nombre);
    return 0;
  });

  currentProducts = filteredProducts;
  productGrid.innerHTML = "";
  currentPage = 0;
  loadMoreProducts();
}

function attachEventListeners() {
  document.querySelectorAll(".show-product-details").forEach((button) => {
    button.addEventListener("click", function () {
      const productId = this.dataset.id;
      const product = products.find((p) => p.id == productId);

      const modal = document.getElementById("product-modal");
      const modalTitle = document.getElementById("modal-product-title");
      const modalImage = document.getElementById("modal-product-image");
      const modalDescription = document.getElementById(
        "modal-product-description"
      );
      const modalPrice = document.getElementById("modal-product-price");
      const modalQuantity = document.getElementById("quantity");
      const btnModalAddToCart = document.getElementById(
        "btn-modal-add-to-cart"
      );

      if (product) {
        modalTitle.textContent = product.nombre;
        modalImage.src = baseUrl + '/' + product.imagen;
        modalImage.alt = product.nombre;
        modalDescription.textContent = product.descripcion;
        modalPrice.textContent = product.precio + currency;
        modalQuantity.dataset.value = 1;
        modalQuantity.textContent = 1;
        btnModalAddToCart.dataset.id = product.id;

        modal.classList.remove("hidden");
        modal.classList.remove("opacity-0");
      }
    });
  });

  document.querySelectorAll(".add-to-cart-btn").forEach((button) => {
    button.addEventListener("click", function () {
      addProduct(this.dataset.id, this);
    });
  });
}

function initLazyLoading() {
  const lazyCards = document.querySelectorAll(".lazy-card");

  if ("IntersectionObserver" in window) {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            const card = entry.target;
            card.classList.add("fade-in-card");

            const img = card.querySelector(".lazy-image");
            if (img) {
              img.src = img.dataset.src;
              img.classList.remove("lazy-image");
            }
            observer.unobserve(card);
          }
        });
      },
      { rootMargin: "0px 0px -100px 0px" }
    );

    lazyCards.forEach((card) => observer.observe(card));
  } else {
    lazyCards.forEach((card) => {
      card.classList.add("fade-in-card");
      const img = card.querySelector(".lazy-image");
      if (img) img.src = img.dataset.src;
    });
  }
}

searchInput.addEventListener("input", filterAndSortProducts);
sortBySelect.addEventListener("change", filterAndSortProducts);
categorySelect.addEventListener("change", filterAndSortProducts);

renderCategoryOptions();
const initialProducts = currentProducts.slice(0, productsPerPage);
loadMoreProducts();