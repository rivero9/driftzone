"use strict";

function addProduct(id, btn) {
  const originalContent = btn.innerHTML;

  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin text-lg"></i>';

  let quantity = btn.dataset.quantity ? modalQuantity.dataset.value : 1;

  const url = siteURL+"/lessons/cart_update.php";
  const formData = new FormData();
  formData.append("id", id);
  formData.append("amount", quantity);
  formData.append("action", "add");
  formData.append("token", token);

  fetch(url, {
    method: "POST",
    body: formData,
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.ok) {
        const cartNumberElement = document.getElementById("cart-number");
        if (cartNumberElement) cartNumberElement.textContent = data.number;

        btn.innerHTML =
          '<i class="fas fa-check-circle checkmark-stroke text-xl"></i>';

        setTimeout(() => {
          btn.innerHTML = originalContent;
          btn.disabled = false;

          if (!modal.className.includes("hidden")) {
            modal.classList.add("hidden");
            modal.classList.add("opacity-0");
          }
        }, 2000);
      } else {
        btn.innerHTML = originalContent;
        btn.disabled = false;
        alert("Error al agregar el producto.");
      }

      return data;
    })
    .catch((error) => {
      btn.innerHTML = originalContent;
      btn.disabled = false;
      console.error("Error:", error);
      alert("Ocurrió un error al conectar con el servidor.");
    });
}

document.querySelectorAll(".add-to-cart").forEach((btn) => {
  btn.addEventListener("click", () => {
    addProduct(btn.dataset.id, btn);
  });
});

const modal = document.getElementById("product-modal");
const modalTitle = document.getElementById("modal-product-title");
const modalImage = document.getElementById("modal-product-image");
const modalDescription = document.getElementById("modal-product-description");
const modalPrice = document.getElementById("modal-product-price");
const modalQuantity = document.getElementById("quantity");
const closeBtn = document.getElementById("close-modal-btn");
const increaseAmount = document.getElementById('increase-amount');
const decreaseAmount = document.getElementById('decrease-amount');

increaseAmount.addEventListener('click', () => {
  let amount = modalQuantity.dataset.value;

  if (amount < 10) {
    modalQuantity.dataset.value++;
    modalQuantity.textContent = modalQuantity.dataset.value;
  }
})


decreaseAmount.addEventListener('click', () => {
  let amount = modalQuantity.dataset.value;

  if (amount > 1) {
    modalQuantity.dataset.value--;
    modalQuantity.textContent = modalQuantity.dataset.value;
  }
})


document.querySelectorAll(".show-product-details").forEach((button) => {
  button.addEventListener("click", function () {
    const productId = this.dataset.id;

    const btnModalAddToCart = document.getElementById('btn-modal-add-to-cart');
    btnModalAddToCart.dataset.id = productId;

    const product = products.find((p) => p.id == productId);

    if (product) {
      modalTitle.textContent = product.nombre;
      modalImage.src = baseUrl + '/' + product.imagen;
      modalImage.alt = product.nombre;
      modalDescription.textContent = product.descripcion;
      modalPrice.textContent = product.precio + currency;
      modalQuantity.dataset.value = "1";
      modalQuantity.textContent = 1;

      modal.classList.remove("hidden");
      modal.classList.remove("opacity-0");
    }
  });
});

// Cierra el modal
closeBtn.addEventListener("click", function () {
  modal.classList.add("hidden");
  modal.classList.add("opacity-0");
});

// Cierra el modal haciendo clic fuera de él
window.addEventListener("click", function (event) {
  if (event.target === modal) {
    modal.classList.add("hidden");
    modal.classList.add("opacity-0");
  }
});

document.getElementById("quantity").addEventListener("change", (e) => {
  if (e.target.value >= 10) e.target.value = 10;
});