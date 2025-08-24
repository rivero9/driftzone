// Inicializar Flatpickr con idioma español
flatpickr("#fecha_inicio", {
  enableTime: true,
  dateFormat: "Y-m-d H:i",
  locale: "es",
});

flatpickr("#fecha_fin", {
  enableTime: true,
  dateFormat: "Y-m-d H:i",
  locale: "es",
});

// Referencias a elementos del DOM
const form = document.getElementById("promotion-form");
const generalErrorsContainer = document.getElementById("general-errors");
const submitButton = document.getElementById("submit-button");
const loaderContainer = document.getElementById("loader-container");
const submitTextSpan = document.getElementById("submit-text");
const loaderTextSpan = document.getElementById("loader-text");

const fields = {
  codigo: document.getElementById("codigo"),
  tipo_descuento: document.getElementById("tipo_descuento"),
  valor: document.getElementById("valor"),
  monto_minimo: document.getElementById("monto_minimo"),
  fecha_inicio: document.getElementById("fecha_inicio"),
  fecha_fin: document.getElementById("fecha_fin"),
  categoria_id: document.getElementById("categoria_id"),
  producto_search: document.getElementById("producto_search"),
  producto_id_hidden: document.getElementById("producto_id_hidden"),
};

const errorContainers = {
  codigo: document.getElementById("error-codigo"),
  tipo_descuento: document.getElementById("error-tipo_descuento"),
  valor: document.getElementById("error-valor"),
  monto_minimo: document.getElementById("error-monto_minimo"),
  fecha_inicio: document.getElementById("error-fecha_inicio"),
  fecha_fin: document.getElementById("error-fecha_fin"),
  categoria_id: document.getElementById("error-categoria_id"),
  producto_search: document.getElementById("error-producto_search"),
};

// Autocompletado del producto
const autocompleteList = document.getElementById("autocomplete-list");
let timeout = null;

fields.producto_search.addEventListener("input", (event) => {
  const term = event.target.value.trim();
  fields.producto_id_hidden.value = "";

  fields.categoria_id.value = "";
  fields.categoria_id.disabled = false;

  if (term.length < 2) {
    autocompleteList.innerHTML = "";
    autocompleteList.classList.add("hidden");
    return;
  }

  clearTimeout(timeout);
  timeout = setTimeout(() => {
    fetch(`lessons/get_products.php?term=${encodeURIComponent(term)}`)
      .then((response) => response.json())
      .then((products) => {
        autocompleteList.innerHTML = "";
        if (products.length > 0) {
          products.forEach((product) => {
            const item = document.createElement("div");
            item.classList.add(
              "px-4",
              "py-2",
              "cursor-pointer",
              "hover:bg-gray-100"
            );
            item.textContent = product.label;
            item.addEventListener("click", () => {
              fields.producto_search.value = product.label;
              fields.producto_id_hidden.value = product.id;
              autocompleteList.classList.add("hidden");
              fields.categoria_id.value = "";
              fields.categoria_id.disabled = true;
            });
            autocompleteList.appendChild(item);
          });
          autocompleteList.classList.remove("hidden");
        } else {
          autocompleteList.classList.add("hidden");
        }
      })
      .catch((error) => {
        console.error("Error fetching products:", error);
      });
  }, 300);
});

fields.producto_search.addEventListener("blur", () => {
  setTimeout(() => {
    autocompleteList.classList.add("hidden");
  }, 150);
});

fields.categoria_id.addEventListener("change", () => {
  if (fields.categoria_id.value !== "") {
    fields.producto_search.value = "";
    fields.producto_id_hidden.value = "";
    fields.producto_search.disabled = true;
    autocompleteList.classList.add("hidden");
  } else {
    fields.producto_search.disabled = false;
  }
});

// Funciones para manejar errores y loader
const clearErrors = () => {
  generalErrorsContainer.innerHTML = "";
  generalErrorsContainer.classList.add("hidden");
  Object.values(errorContainers).forEach((el) => {
    el.textContent = "";
    el.classList.add("hidden");
  });
  Object.values(fields).forEach((el) => el.classList.remove("border-red-500"));
};

const showError = (field, message) => {
  const errorElement = errorContainers[field];
  if (errorElement) {
    errorElement.textContent = message;
    errorElement.classList.remove("hidden");
    fields[field].classList.add("border-red-500");
  }
};

const showGeneralError = (message) => {
  generalErrorsContainer.innerHTML = `<div class="p-4 text-sm text-red-700 bg-red-100 rounded-lg" role="alert"><i class="fas fa-exclamation-triangle mr-2"></i>${message}</div>`;
  generalErrorsContainer.classList.remove("hidden");
};

const showLoader = () => {
  submitTextSpan.classList.add("hidden");
  loaderTextSpan.classList.remove("hidden");
  submitButton.disabled = true;
  loaderContainer.classList.remove("hidden");
};

const hideLoader = () => {
  submitTextSpan.classList.remove("hidden");
  loaderTextSpan.classList.add("hidden");
  submitButton.disabled = false;
  loaderContainer.classList.add("hidden");
};

const scrollToErrors = () => {
  const errorElement = document.querySelector(
    ".border-red-500, #general-errors:not(.hidden)"
  );
  if (errorElement) {
    const offset =
      errorElement.getBoundingClientRect().top + window.scrollY - 100;
    window.scrollTo({ top: offset, behavior: "smooth" });
  }
};

// Validación principal al enviar el formulario
form.addEventListener("submit", function (event) {
  event.preventDefault();

  clearErrors();
  showLoader();

  let formIsValid = true;

  const codigo = fields.codigo.value.trim();
  const tipo_descuento = fields.tipo_descuento.value;
  const valor = parseFloat(fields.valor.value);
  const monto_minimo =
    fields.monto_minimo.value.trim() !== ""
      ? parseFloat(fields.monto_minimo.value)
      : null;
  const fecha_inicio_str = fields.fecha_inicio.value;
  const fecha_fin_str = fields.fecha_fin.value;

  const fecha_inicio = fecha_inicio_str ? new Date(fecha_inicio_str) : null;
  const fecha_fin = fecha_fin_str ? new Date(fecha_fin_str) : null;
  const today = new Date();

  const categoria_id =
    fields.categoria_id.value !== "" ? fields.categoria_id.value : null;
  const producto_id =
    fields.producto_id_hidden.value !== ""
      ? fields.producto_id_hidden.value
      : null;

  // Validación: Campos obligatorios
  if (!fecha_inicio_str) {
    showError("fecha_inicio", "Debe seleccionar la fecha de inicio.");
    formIsValid = false;
  }
  if (!fecha_fin_str) {
    showError("fecha_fin", "Debe seleccionar la fecha de fin.");
    formIsValid = false;
  }
  if (!tipo_descuento) {
    showError("tipo_descuento", "Debe seleccionar un tipo de descuento.");
    formIsValid = false;
  }
  if (isNaN(valor) || valor <= 0) {
    showError("valor", "El valor debe ser un número positivo.");
    formIsValid = false;
  }

  // Validaciones lógicas
  if (categoria_id !== null && producto_id !== null) {
    showGeneralError(
      "No puedes seleccionar tanto una categoría como un producto para la misma promoción."
    );
    formIsValid = false;
  }
  if (tipo_descuento === "porcentaje" && valor > 100) {
    showError(
      "valor",
      "El descuento no puede ser mayor al 100% para un porcentaje."
    );
    formIsValid = false;
  }
  if (monto_minimo !== null && (isNaN(monto_minimo) || monto_minimo < 0)) {
    showError(
      "monto_minimo",
      "El monto mínimo debe ser un número positivo o cero."
    );
    formIsValid = false;
  }
  if (
    codigo === "" &&
    monto_minimo === null &&
    categoria_id === null &&
    producto_id === null
  ) {
    showGeneralError(
      "Para crear una promoción automática, debes especificar al menos un monto mínimo, una categoría o un producto."
    );
    formIsValid = false;
  }

  if (fecha_inicio && fecha_inicio < today) {
    showError("fecha_inicio", "La fecha de inicio deber ser a partir de hoy.");
    formIsValid = false;
  }

  if (fecha_inicio && fecha_fin && fecha_inicio >= fecha_fin) {
    showError(
      "fecha_fin",
      "La fecha de fin debe ser posterior a la fecha de inicio."
    );
    formIsValid = false;
  }

  if (!formIsValid) {
    hideLoader();
    scrollToErrors();
  } else {
    this.submit();
  }
});
