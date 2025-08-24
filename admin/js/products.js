const form = document.getElementById("product-form");
const generalErrorsContainer = document.getElementById("general-errors");
const submitButton = form.querySelector('button[type="submit"]');
const loader = document.createElement("div");

loader.className =
  "loader-overlay fixed inset-0 bg-gray-500 bg-opacity-75 flex items-center justify-center z-[100] hidden";
loader.innerHTML = `
<div class="bg-white p-6 rounded-lg shadow-xl flex flex-col items-center">
    <svg class="animate-spin -ml-1 mr-3 h-10 w-10 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none"
        viewBox="0 0 24 24">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
        <path class="opacity-75" fill="currentColor"
            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
        </path>
    </svg>
    <p class="mt-4 text-gray-700 font-semibold">Validando y guardando producto...</p>
</div>
`;
document.body.appendChild(loader);

const fields = {
  nombre: document.getElementById("nombre"),
  descripcion: document.getElementById("descripcion"),
  precio: document.getElementById("precio"),
  categoria: document.getElementById("categoria"),
  stock: document.getElementById("stock"),
  imagen: document.getElementById("imagen"),
};
const errorContainers = {
  nombre: document.getElementById("error-nombre"),
  descripcion: document.getElementById("error-descripcion"),
  precio: document.getElementById("error-precio"),
  categoria: document.getElementById("error-categoria"),
  stock: document.getElementById("error-stock"),
  imagen: document.getElementById("error-imagen"),
};

const fieldPattern =  /^[\p{L}\p{N}\s.,;!?"()@#$%\^&*+-=<>\/|\[\]{}~`´:áéíóúÁÉÍÓÚñÑ]+$/u;

function scrollToErrors() {
  const elementPosition = form.getBoundingClientRect().top;
  const offsetPosition = elementPosition + window.pageYOffset - 170;

  window.scrollTo({
    top: offsetPosition,
    behavior: 'smooth'
  });
}

form.addEventListener("submit", function (event) {
    loader.classList.remove("hidden");

  let formIsValid = true;
  let errors = [];

  // Limpiar errores previos
  generalErrorsContainer.innerHTML = "";
  generalErrorsContainer.classList.add("hidden");
  Object.values(errorContainers).forEach((el) => {
    el.textContent = "";
    el.classList.add("hidden");
  });

  // 1. Validar campos no vacíos
  if (fields.nombre.value.trim() === "") {
    showError("nombre", "El nombre no puede estar vacío.");
    formIsValid = false;
  }
  if (fields.descripcion.value.trim() === "") {
    showError("descripcion", "La descripción no puede estar vacía.");
    formIsValid = false;
  }
  if (fields.precio.value.trim() === "") {
    showError("precio", "El precio no puede estar vacío.");
    formIsValid = false;
  }
  if (fields.categoria.value === "") {
    showError("categoria", "Debe seleccionar una categoría válida.");
    formIsValid = false;
  }
  if (fields.stock.value.trim() === "") {
    showError("stock", "El stock no puede estar vacío.");
    formIsValid = false;
  }

  // 2. Validar formato del nombre y la descripción
  const nombreValue = fields.nombre.value.trim();
  if (nombreValue !== "" && !fieldPattern.test(nombreValue)) {
    showError("nombre", "El nombre contiene caracteres inválidos.");
    formIsValid = false;
  }
  const descripcionValue = fields.descripcion.value.trim();
  if (descripcionValue !== "" && !fieldPattern.test(descripcionValue)) {
    showError("descripcion", "La descripción contiene caracteres inválidos.");
    formIsValid = false;
  }

  // 3. Validar valores numéricos
  const precioValue = parseFloat(fields.precio.value);
  if (!isNaN(precioValue) && precioValue <= 0) {
    showError("precio", "El precio debe ser mayor a cero.");
    formIsValid = false;
  }
  const stockValue = parseFloat(fields.stock.value);

  if (!isNaN(stockValue) && stockValue < 0) {
    showError("stock", "El stock debe ser un valor positivo o cero.");
    formIsValid = false;
  }
  const action = form.querySelector('button[type="submit" ]').value;

  if (action === "add" && fields.imagen.files.length === 0) {
    showError("imagen", "Debe seleccionar una imagen para el nuevo producto.");
    formIsValid = false;
  } else if (fields.imagen.files.length > 0) {
    const file = fields.imagen.files[0];
    const allowedTypes = ["image/jpeg", "image/png"];
    const maxFileSize = 5 * 1024 * 1024; // 5 MB

    if (!allowedTypes.includes(file.type)) {
      showError("imagen", "Solo se permiten archivos JPG, JPEG y PNG.");
      formIsValid = false;
    }
    if (file.size > maxFileSize) {
      showError("imagen", "La imagen es demasiado grande (máx 5MB).");
      formIsValid = false;
    }
  }

  if (!formIsValid) {
    event.preventDefault();
    showGeneralError("Por favor, corrige los errores del formulario.");
    loader.classList.add("hidden");
    scrollToErrors();
  } else {
  }
});

function showError(field, message) {
  const errorElement = errorContainers[field];
  if (errorElement) {
    errorElement.textContent = message;
    errorElement.classList.remove("hidden");
    fields[field].classList.add("border-red-500");
  }
}

function showGeneralError(message) {
  generalErrorsContainer.innerHTML = `<div class="p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg"
            role="alert"><i class="fas fa-exclamation-triangle mr-2"></i>${message}</div>`;
  generalErrorsContainer.classList.remove("hidden");
}
