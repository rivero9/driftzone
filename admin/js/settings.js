const form = document.getElementById("settings-form");
const submitButton = document.getElementById("submit-button");
const submitText = document.getElementById("submit-text");
const loaderText = document.getElementById("loader-text");
const loaderContainer = document.getElementById("loader-container");
const fields = {
  shop_name: document.getElementById("shop_name"),
  currency: document.getElementById("currency"),
  location: document.getElementById("location"),
  rif: document.getElementById("rif"),
};
const errorContainers = {
  shop_name: document.getElementById("error-shop_name"),
  currency: document.getElementById("error-currency"),
  location: document.getElementById("error-location"),
  rif: document.getElementById("error-rif"),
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
  clearErrors();
  event.preventDefault();
  showLoader();
  let formIsValid = true;

  const shop_name = fields.shop_name.value.trim();
  const currency = fields.currency.value.trim();
  const location = fields.location.value.trim();
  const rif = fields.rif.value.trim();

  if (shop_name === "") {
    showError("shop_name", "El nombre de la tienda es obligatorio.");
    formIsValid = false;
  }

  if (currency === "") {
    showError("currency", "El símbolo de la moneda es obligatorio.");
    formIsValid = false;
  } else if (!/^[A-Z$€£]{1,5}$/i.test(currency)) {
    showError("currency", "Formato de moneda no válido.");
    formIsValid = false;
  }

  if (location === "") {
    showError("location", "La dirección es obligatoria.");
    formIsValid = false;
  }

  const rifRegex = /^[JVEG]-\d{8,9}$/;
  if (rif === "") {
    showError("rif", "El RIF es obligatorio.");
    formIsValid = false;
  } else if (!rifRegex.test(rif)) {
    showError("rif", "El formato del RIF es incorrecto. Ej: J-123456789");
    formIsValid = false;
  }

  if (!formIsValid) {
    hideLoader();
    scrollToErrors();
  } else {
    this.submit();
  }
});
