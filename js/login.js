const togglePassword = document.getElementById("toggle-password");
const password = document.getElementById("password");

if (togglePassword && password) {
  togglePassword.addEventListener("click", function () {
    const type =
      password.getAttribute("type") === "password" ? "text" : "password";
    password.setAttribute("type", type);

    this.querySelector("i").classList.toggle("fa-eye");
    this.querySelector("i").classList.toggle("fa-eye-slash");
  });
}

const form = document.getElementById("login-form");
const submitBtn = document.getElementById("submit-btn");
const buttonText = document.getElementById("button-text");
const buttonLoader = document.getElementById("button-loader");

function clearErrors() {
  document.querySelectorAll(".error").forEach((span) => {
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
  const url = siteURL+"/lessons/login_handler.php";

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
        if (data.errors.email) document.getElementById("email-error").textContent = data.errors.email;
        if (data.errors.password) document.getElementById("password-error").textContent = data.errors.password;

        let scroll = true;
        const errors = document.querySelectorAll(".error");

        errors.forEach((e) => {
          if (e.textContent.length > 0 && scroll) {
            const offset = e.getBoundingClientRect().top + window.scrollY - 150;
            window.scrollTo({ top: offset, behavior: "smooth" });
            scroll = false;
          }
        });
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      document.getElementById("general-error").textContent =
        "Ocurrió un error inesperado. Intenta de nuevo.";
    });
});
