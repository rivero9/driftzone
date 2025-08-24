"use strict";

const form = document.getElementById("editProfileForm");
const alertMessage = document.getElementById("alert-message");
const submitButton = form.querySelector('button[type="submit"]');

// Guardar el contenido original del botón
const originalButtonContent = submitButton.innerHTML;

// Función para mostrar el loader en el botón
const showLoader = () => {
  submitButton.disabled = true;
  submitButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Guardando...';
};

// Función para restaurar el botón a su estado original
const hideLoader = () => {
  submitButton.innerHTML = originalButtonContent;
  submitButton.disabled = false;
};

// Función para enfocar el scroll en el primer error
const scrollToErrors = () => {
  const firstErrorInput = document.querySelector(".input-error");
  if (firstErrorInput) {
    const offset = firstErrorInput.getBoundingClientRect().top + window.scrollY - 100;
    window.scrollTo({ top: offset, behavior: "smooth" });
  }
};

// Función para mostrar errores de validación
const displayFormErrors = (errors) => {
  // Limpiar errores previos
  document.querySelectorAll(".error-message").forEach(el => el.remove());
  document.querySelectorAll(".input-error").forEach(el => el.classList.remove("input-error"));
  
  // Limpiar mensaje de alerta general
  alertMessage.classList.add("hidden");

  // Mostrar errores específicos de los campos
  let firstErrorField = null;
  for (const field in errors) {
    if (field !== "general") {
      const input = document.getElementById(field);
      if (input) {
        // Marcar el input con un borde de error (rojo)
        input.classList.add("input-error");

        const errorDiv = document.createElement("div");
        errorDiv.className = "error-message text-red-400 text-sm mt-1";
        errorDiv.textContent = errors[field];
        input.parentNode.appendChild(errorDiv);
        
        if (!firstErrorField) {
          firstErrorField = input;
        }
      }
    }
  }

  // Mostrar error general si existe
  if (errors.general) {
    alertMessage.textContent = errors.general;
    alertMessage.className = "rounded-lg p-4 mb-6 bg-red-800 bg-opacity-30 text-red-300";
    alertMessage.classList.remove("hidden");
  }

  // Desplazar a los errores si los hay
  if (Object.keys(errors).length > 0) {
    scrollToErrors();
  }
};

form.addEventListener("submit", function (event) {
  event.preventDefault();
  showLoader();

  const formData = new FormData(this);

  fetch(siteURL+"/lessons/update_profile.php", {
    method: "POST",
    body: formData,
  })
    .then(response => response.json())
    .then(data => {
      hideLoader();
      if (data.success) {
        // Éxito: Mostrar mensaje y redirigir
        alertMessage.textContent = data.message;
        alertMessage.className = "rounded-lg p-4 mb-6 bg-green-800 bg-opacity-30 text-green-300";
        alertMessage.classList.remove("hidden");
        
        // Limpiar errores de validación
        displayFormErrors({}); 
        
        // Redirigir después de un tiempo
        setTimeout(() => {
          window.location.href = data.redirectUrl;
        }, 2000);
      } else {
        // Fallo de validación: Mostrar errores
        displayFormErrors(data.errors);
      }
    })
    .catch(error => {
      hideLoader();
      console.error("Error:", error);
      alertMessage.textContent = "Ocurrió un error inesperado. Por favor, intenta de nuevo.";
      alertMessage.className = "rounded-lg p-4 mb-6 bg-red-800 bg-opacity-30 text-red-300";
      alertMessage.classList.remove("hidden");
      scrollToErrors();
    });
});