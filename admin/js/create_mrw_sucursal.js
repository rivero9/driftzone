const form = document.getElementById("sucursal-form");
const submitButton = document.getElementById("submit-button");
const submitText = document.getElementById("submit-text");
const loaderText = document.getElementById("loader-text");
const loaderContainer = document.getElementById("loader-container");

const fields = {
  codigo_sucursal: document.getElementById("codigo_sucursal"),
  nombre: document.getElementById("nombre"),
  direccion: document.getElementById("direccion"),
  ciudad: document.getElementById("ciudad"),
  estado: document.getElementById("estado"),
  telefono: document.getElementById("telefono"),
};

const errorContainers = {
  codigo_sucursal: document.getElementById("error-codigo_sucursal"),
  nombre: document.getElementById("error-nombre"),
  direccion: document.getElementById("error-direccion"),
  ciudad: document.getElementById("error-ciudad"),
  estado: document.getElementById("error-estado"),
  telefono: document.getElementById("error-telefono"),
};

const clearErrors = () => {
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

const showLoader = () => {
  submitText.classList.add("hidden");
  loaderText.classList.remove("hidden");
  submitButton.disabled = true;
  loaderContainer.classList.remove("hidden");
};

const hideLoader = () => {
  submitText.classList.remove("hidden");
  loaderText.classList.add("hidden");
  submitButton.disabled = false;
  loaderContainer.classList.add("hidden");
};

const scrollToErrors = () => {
  const errorElement = document.querySelector(".border-red-500, .text-red-700");
  if (errorElement) {
    const offset =
      errorElement.getBoundingClientRect().top + window.scrollY - 100;
    window.scrollTo({
      top: offset,
      behavior: "smooth",
    });
  }
};

form.addEventListener("submit", function (event) {
  event.preventDefault();
  clearErrors();
  showLoader();
  let formIsValid = true;

  const codigo_sucursal = fields.codigo_sucursal.value.trim();
  const nombre = fields.nombre.value.trim();
  const direccion = fields.direccion.value.trim();
  const ciudad = fields.ciudad.value.trim();
  const estado = fields.estado.value.trim();
  const telefono = fields.telefono.value.trim();

  if (codigo_sucursal === "") {
    showError("codigo_sucursal", "El código de sucursal es obligatorio.");
    formIsValid = false;
  } else if (codigo_sucursal.length > 10) {
    showError(
      "codigo_sucursal",
      "El código no puede exceder los 10 caracteres."
    );
    formIsValid = false;
  }
  else if (!(/^\d+$/.test(codigo_sucursal))) {
    showError("codigo_sucursal", "El código de sucursal debe contener solo números.");
    formIsValid = false;
  }

  if (nombre === "") {
    showError("nombre", "El nombre es obligatorio.");
    formIsValid = false;
  } else if (nombre.length > 100) {
    showError("nombre", "El nombre no puede exceder los 100 caracteres.");
    formIsValid = false;
  }

  if (direccion === "") {
    showError("direccion", "La dirección es obligatoria.");
    formIsValid = false;
  }

  if (ciudad === "") {
    showError("ciudad", "La ciudad es obligatoria.");
    formIsValid = false;
  } else if (ciudad.length > 100) {
    showError("ciudad", "La ciudad no puede exceder los 100 caracteres.");
    formIsValid = false;
  }

  if (estado === "") {
    showError("estado", "El estado es obligatorio.");
    formIsValid = false;
  } else if (estado.length > 100) {
    showError("estado", "El estado no puede exceder los 100 caracteres.");
    formIsValid = false;
  }

  const phoneRegex = /^\d{4}-\d{7}$/;
  if (telefono !== "" && !phoneRegex.test(telefono)) {
    showError(
      "telefono",
      "Formato de teléfono no válido. Ejemplo: 0412-1234567"
    );
    formIsValid = false;
  }

  if (!formIsValid) {
    hideLoader();
    scrollToErrors();
  }
  else this.submit();
});
