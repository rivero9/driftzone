"use strict";

const cartTableBody = document.getElementById("cart-body");
const alertContainer = document.getElementById("alert-container");
const cartTableSubtotalElement = document.querySelector(
  "tfoot tr:nth-child(1) td:nth-child(2)"
);
const cartTableDiscountElement = document.querySelector(
  "tfoot tr:nth-child(2) td:nth-child(2)"
);
const cartTableFinalTotalElement = document.querySelector(
  "tfoot tr:last-child td:nth-child(2)"
);
const cartSubtotalElementCard = document.getElementById("cart-subtotal");
const cartDiscountElementCard = document.getElementById("cart-discount");
const cartFinalTotalElementCard = document.getElementById("cart-total");

const modal = document.getElementById("product-details-modal");
const closeModalBtn = document.getElementById("close-modal-btn");
const modalProductName = document.getElementById("modal-product-name");
const modalProductImage = document.getElementById("modal-product-image");
const modalProductDescription = document.getElementById(
  "modal-product-description"
);
const modalProductPrice = document.getElementById("modal-product-price");
const imageArray = [];

productsInCart.forEach((product) => {
  const img = new Image();
  img.src = baseUrl + '/' + product.image;
  const id = product.id.toString();

  imageArray.push({ id, img });
});

// Función para manejar las peticiones Fetch
async function updateCart(id, amount, action) {
  const formData = new FormData();
  formData.append("id", id);
  formData.append("amount", amount);
  formData.append("action", action);
  formData.append("token", token_cart);

  try {
    const response = await fetch(siteURL+"/lessons/cart_update.php", {
      method: "POST",
      body: formData,
    });
    const data = await response.json();

    if (data.ok) {
      return data;
    } else {
      alert("Error al procesar la solicitud.");
      return null;
    }
  } catch (error) {
    console.error("Error:", error);
    alert("Error de conexión. Inténtalo de nuevo.");
    return null;
  }
}

// detalles del producto - modal
if (cartTableBody) {
  const cardsAndRows = [
    document.getElementById("cards-products-container"),
    cartTableBody,
  ];

  cardsAndRows.forEach((container) => {
    container.addEventListener("click", function (event) {
      const clickedRow = event.target.closest("tr");
      const clickedCard = event.target.closest(".product-card");

      if ((clickedRow || clickedCard) && !event.target.closest("button")) {
        const productId = clickedCard ? clickedCard.dataset.productId : clickedRow.dataset.productId;

        const productDetails = productsInCart.find((p) => p.id == productId);
        const image = imageArray.find((img) => img.id == productId);

        if (productDetails) {
          modalProductImage.src = image ? image.img.src : productDetails.image;

          modalProductName.textContent = productDetails.name;
          modalProductDescription.textContent = productDetails.description;
          modalProductPrice.textContent = productDetails.price + currency;
          modal.classList.remove("hidden");
        } else {
          console.error(
            `Detalles del producto con ID ${productId} no encontrados.`
          );
        }
      }
    });
  });
}

closeModalBtn.addEventListener("click", function () {
  modal.classList.add("hidden");
});

modal.addEventListener("click", function (event) {
  if (event.target === modal) {
    modal.classList.add("hidden");
  }
});

// Manejar la actualización de cantidades
if (cartTableBody) {
  let updateProductAmount = document.querySelectorAll(".update-amount");

  updateProductAmount.forEach((btn) => {
    btn.addEventListener("click", async (event) => {
      event.stopPropagation();

      let id = btn.dataset.productId;

      const amountDisplayArray = document.querySelectorAll(
        '.amount-display[data-product-id="' + id + '"]'
      );
      let currentAmount = parseInt(amountDisplayArray[0].textContent);

      let newAmount = null;
      if (btn.dataset.action == "add")
        newAmount = Math.min(10, currentAmount + 1); // Límite de 10 productos
      else if (btn.dataset.action == "substract")
        newAmount = Math.max(1, currentAmount - 1);

      amountDisplayArray.forEach(
        (display) => (display.textContent = newAmount)
      );

      if (id !== null && newAmount !== null) {
        const data = await updateCart(id, newAmount, "update");

        if (data.ok) {

          amountDisplayArray.forEach(
            (display) => data.stock ? display.classList.add('text-red-500') :  display.classList.remove('text-red-500')
          );

          // para la tabla
          const subtotalCell = document.querySelector(
            '.subtotal-cell[data-product-id="' + id + '"]'
          );
          subtotalCell.textContent = currency + data.subtotal_item;

          cartTableSubtotalElement.textContent = currency + data.subtotal;
          cartTableDiscountElement.textContent =
            "- " + currency + data.discount_total;
          cartTableFinalTotalElement.textContent = currency + data.total;

          // para las tarjetas
          cartSubtotalElementCard.textContent = currency + data.subtotal;
          if (cartDiscountElementCard)
            cartDiscountElementCard.textContent =
              "- " + currency + data.discount_total;
          cartFinalTotalElementCard.textContent = currency + data.total;
        }
      }
    });
  });
}

// Manejar la eliminación de productos
if (cartTableBody) {
  const deleteProductArray = document.querySelectorAll(".delete-link");

  deleteProductArray.forEach((btn) => {
    btn.addEventListener("click", async (event) => {
      event.stopPropagation();

      const id = btn.dataset.productId;
      const row = document.querySelector('tr[data-product-id="' + id + '"]');
      const card = document.querySelector(
        '.product-card[data-product-id="' + id + '"]'
      );

      const data = await updateCart(id, 0, "delete");

      if (data.ok) {
        row.remove();
        card.remove();

        const cartNumberElement = document.getElementById("cart-number");
        if (cartNumberElement) cartNumberElement.textContent = data.number;

        // Actualizar los totales globales
        cartTableSubtotalElement.textContent = currency + data.subtotal;
        cartTableDiscountElement.textContent =
          "- " + currency + data.discount_total;
        cartTableFinalTotalElement.textContent = currency + data.total;

        cartSubtotalElementCard.textContent = currency + data.subtotal;
        if (cartDiscountElementCard)
          cartDiscountElementCard.textContent =
            "- " + currency + data.discount_total;
        cartFinalTotalElementCard.textContent = currency + data.total;

        if (document.querySelectorAll("#cart-body tr").length === 0) {
          const tableContainer = document.querySelector(
            ".cart-table-container"
          );
          if (tableContainer) {
            tableContainer.innerHTML = `
            <div class="bg-gray-900 rounded-lg p-10 text-center shadow-lg">
                <p class="text-2xl font-bold">Tu carrito de compras está vacío.</p>
            </div>`;
          }
        }
      }
    });
  });
}
