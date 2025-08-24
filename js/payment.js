"use strict";
 
const loader = document.getElementById('loader');

function showError (error) {
  const errorContainer = document.getElementById("error-container");
  errorContainer.innerHTML = '';

  if (Array.isArray(error)) {
    error.forEach(e => {
      errorContainer.innerHTML += '<span>' + e + '</span></br>';
    })
  }
  else errorContainer.textContent = error;

  errorContainer.classList.remove('hidden');
  window.scrollTo({ top: 0, behavior: "smooth" });  
}

paypal
  .Buttons({
    style: {
      color: "blue",
      shape: "pill",
      label: "pay",
    },
    createOrder: function (data, actions) {
      const formData = new FormData();
      formData.append("token", token_cart);

      const mrwSucursalId = document.getElementById("mrw_sucursal_id").value;

      if (mrwSucursalId == "") {
        showError("No se selecciono una dirección de envío.");
        return false;
      }

      formData.append("mrw_sucursal_id", mrwSucursalId);

      return fetch(siteURL+"/lessons/create_order.php", {
        method: "POST",
        body: formData,
      })
        .then(function (response) {
          return response.json();
        })
        .then(function (orderData) {
          if (orderData.ok) {
            loader.classList.remove('hidden');
            return orderData.id;
          }
          else showError(orderData.error);
        });
    },
    onApprove: function (data, actions) {
      let URL = siteURL+"/lessons/capture.php";
      const mrwSucursalId = document.getElementById("mrw_sucursal_id").value;

      actions.order.capture().then(function (details) {
        return fetch(URL, {
          method: "post",
          headers: {
            "content-type": "application/json",
          },
          body: JSON.stringify({
            details,
            token: token_cart,
            mrw_sucursal_id: mrwSucursalId,
          }),
        })
          .then((response) => response.json())
          .then((data) => {
            if (data.ok) window.location.href = data.redirectUrl;
            else {
              loader.classList.add('hidden');
              alert(data.error + " - Si tu pago fue descontado y no se muestra en la seccion compras de su perfil, contacta a soporte.");            
            };
          });
      });
    },
    onCancel: function (data) {
      loader.classList.add('hidden');
      alert("pago cancelado");
    },
  })
  .render("#paypal-button-container");

// Variables para el nuevo flujo
const selectButton = document.getElementById("mrw-modal-button");
const modalSucursal = document.getElementById("mrw-modal");
const closeModalSucursalBtn = document.getElementById("close-modal-mrw-btn");
const modalSucursalSearchInput = document.getElementById("modal-search-input");
const modalSucursalAutocompleteContainer = document.getElementById("modal-autocomplete-list");

// Variables que ya tenías
const hiddenInput = document.getElementById("mrw_sucursal_id");
const selectedAddressInput = document.getElementById("mrw-sucursal-display");

let allSucursales = [];

async function fetchSucursales() {
  try {
    const response = await fetch(siteURL+"/lessons/get_sucursales.php");
    if (!response.ok) {
      throw new Error("No se pudo obtener la lista de sucursales.");
    }
    allSucursales = await response.json();
    displayAllSucursales(); // Cargar todas las sucursales al inicio
  } catch (error) {
    console.error("Error en fetchSucursales:", error);
    alert("Error al cargar la lista de sucursales. Por favor, recarga la página.");
  }
}

function displayAllSucursales() {
  modalSucursalAutocompleteContainer.innerHTML = "";
  allSucursales.forEach(sucursal => createSucursalItem(sucursal, modalSucursalAutocompleteContainer));
}

function createSucursalItem(sucursal, container) {
  const item = document.createElement("div");
  item.classList.add(
    "px-4", "py-3", "cursor-pointer", "bg-gray-800",
    "hover:bg-gray-600", "transition-colors", "duration-200"
  );
  item.setAttribute("data-id", sucursal.id);

  const displayHtml = `
    <p class="text-white font-semibold">${sucursal.nombre} - ${sucursal.ciudad}</p>
    <p class="text-gray-400 text-sm mt-1">${sucursal.direccion}</p>
  `;
  item.innerHTML = displayHtml;

  item.addEventListener("click", () => {
    selectSucursal(sucursal);
  });
  container.appendChild(item);
}

function selectSucursal(sucursal) {
  selectedAddressInput.value = `${sucursal.nombre}, ${sucursal.ciudad}, ${sucursal.direccion}`;
  hiddenInput.value = sucursal.id;
  closeModalSucursal();
}

function openModalSucursal() {
  modalSucursal.classList.remove("hidden");
  modalSucursalSearchInput.value = "";
  displayAllSucursales();
  modalSucursalSearchInput.focus();
}

function closeModalSucursal() {
  modalSucursal.classList.add("hidden");
}

// Event Listeners
selectButton.addEventListener("click", openModalSucursal);
closeModalSucursalBtn.addEventListener("click", closeModalSucursal);

// Ocultar modalSucursal si se hace clic fuera del contenido
window.addEventListener("click", (event) => {
  if (event.target === modalSucursal) {
    closeModalSucursal();
  }
});

// Lógica de filtrado en el modalSucursal
modalSucursalSearchInput.addEventListener("input", function () {
  const query = this.value.toLowerCase();
  modalSucursalAutocompleteContainer.innerHTML = "";
  
  const filteredSucursales = allSucursales.filter(sucursal => {
    const fullText = (
      sucursal.nombre + " " +
      sucursal.ciudad + " " +
      sucursal.direccion
    ).toLowerCase();
    return fullText.includes(query);
  });

  if (filteredSucursales.length > 0) {
    filteredSucursales.forEach(sucursal => createSucursalItem(sucursal, modalSucursalAutocompleteContainer));
  } else {
    modalSucursalAutocompleteContainer.innerHTML = '<div class="text-center bg-gray-800 text-gray-500 py-4">No se encontraron sucursales.</div>';
  }
});

// Iniciar la carga de sucursales
fetchSucursales();
