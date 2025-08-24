const password = document.getElementById("password");
const rePassword = document.getElementById("re-password");
const togglePassword = document.getElementById("toggle-password");
const toggleRePassword = document.getElementById("toggle-re-password");

// Función para alternar la visibilidad de la contraseña
function toggleVisibility(inputElement, iconElement) {
  const type =
    inputElement.getAttribute("type") === "password" ? "text" : "password";
  inputElement.setAttribute("type", type);
  iconElement.classList.toggle("fa-eye");
  iconElement.classList.toggle("fa-eye-slash");
}

// Event listener para el primer campo de contraseña
if (togglePassword && password) {
  togglePassword.addEventListener("click", function () {
    toggleVisibility(password, this.querySelector("i"));
  });
}

// Event listener para el segundo campo de contraseña
if (toggleRePassword && rePassword) {
  toggleRePassword.addEventListener("click", function () {
    toggleVisibility(rePassword, this.querySelector("i"));
  });
}

const form = document.getElementById("register-form");
const submitBtn = document.getElementById("submit-btn");
const buttonText = document.getElementById("button-text");
const buttonLoader = document.getElementById("button-loader");

function clearErrors() {
  const errorSpans = document.querySelectorAll(".error");
  errorSpans.forEach((span) => {
    span.textContent = "";
  });
}

form.addEventListener("submit", function (event) {
  submitBtn.disabled = true;
  buttonText.classList.add("hidden");
  buttonLoader.classList.remove("hidden");

  event.preventDefault();

  clearErrors();

  const formData = new FormData(form);
  const url = siteURL+"/lessons/register_handler.php";

  fetch(url, {
    method: "POST",
    body: formData,
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        window.location.href = data.redirectUrl;
      } else {
        submitBtn.disabled = false;
        buttonText.classList.remove("hidden");
        buttonLoader.classList.add("hidden");

        if (data.errors.general) document.getElementById("general-error").textContent = data.errors.general;
        
        if (data.errors.names) document.getElementById("names-error").textContent = data.errors.names;
        
        if (data.errors.surnames) document.getElementById("surnames-error").textContent = data.errors.surnames;
        
        if (data.errors.email) document.getElementById("email-error").textContent = data.errors.email;
        
        if (data.errors.phone) document.getElementById("phone-error").textContent = data.errors.phone;
        
        if (data.errors.ci) document.getElementById("ci-error").textContent = data.errors.ci;
        
        if (data.errors.user) document.getElementById("user-error").textContent = data.errors.user;
        
        if (data.errors.password) document.getElementById("password-error").textContent = data.errors.password;


        let scroll = true;
        const errors = document.querySelectorAll('.error');

        errors.forEach(e => {
            if (e.textContent.length > 0 && scroll) {
              const offset = e.getBoundingClientRect().top + window.scrollY - 150;
              window.scrollTo({ top: offset, behavior: "smooth" });
              scroll = false;
            }
        })
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      document.getElementById("general-error").textContent =
        "Ocurrió un error inesperado. Intenta de nuevo.";
    });
});
