/**
 * @module auth
 */

import Swal from "sweetalert2";

/**
 * Initialize password reset form behavior.
 * Attaches submit listener, validates fields and sends async request.
 * Displays alerts using SweetAlert2.
 *
 * @function initPasswordReset
 * @export
 * @returns {void}
 */
export function initPasswordReset() {

    /** @type {HTMLFormElement|null} */
    let resetPasswordForm = document.getElementById("reset-password-form");

    if (resetPasswordForm) {
        resetPasswordForm.addEventListener("submit", function (event) {
            event.preventDefault();

            let formData = new FormData(this);
            let requiredFields = document.querySelectorAll(".required-field");
            let missingFields = false;

            /** @type {HTMLButtonElement} */
            let submitButton = resetPasswordForm.querySelector("button[type='submit']");
            let originalButtonText = submitButton.innerHTML;

            // Add loading spinner
            submitButton.innerHTML = `<span class="spinner-border spinner-border-sm me-3" role="status" aria-hidden="true"></span> Envoi en cours...`;
            submitButton.disabled = true;

            // Check required fields
            requiredFields.forEach((field) => {
                if (!field.value.trim()) {
                    missingFields = true;
                    field.classList.add("border-danger");
                } else {
                    field.classList.remove("border-danger");
                }
            });

            if (missingFields) {
                Swal.fire({
                    title: "Erreur",
                    text: "Veuillez remplir tous les champs obligatoires.",
                    icon: "error",
                    confirmButtonText: "OK",
                });

                submitButton.innerHTML = originalButtonText;
                submitButton.disabled = false;
                return;
            }

            // Send AJAX request
            fetch(this.action, {
                method: "POST",
                body: formData,
                headers: {
                    "X-Requested-With": "XMLHttpRequest",
                    "X-CSRF-TOKEN": document
                        .querySelector('meta[name="csrf-token"]')
                        .getAttribute("content"),
                },
            })
                .then((response) => response.json())
                .then((data) => {
                    if (data.status === 'error') {
                        Swal.fire({
                            title: "Erreur",
                            text: data.message,
                            icon: "error",
                            confirmButtonText: "OK",
                        });
                    } else {
                        Swal.fire({
                            title: "Succès",
                            text: data.message,
                            icon: "success",
                            confirmButtonText: "OK",
                        });
                    }

                    submitButton.innerHTML = originalButtonText;
                    submitButton.disabled = false;
                })
                .catch((error) => {
                    console.error("Erreur lors de l'envoi :", error);
                    Swal.fire({
                        title: "Erreur",
                        text: "Une erreur inattendue s'est produite.",
                        icon: "error",
                        confirmButtonText: "OK",
                    });

                    submitButton.innerHTML = originalButtonText;
                    submitButton.disabled = false;
                });
        });
    } else {
        console.warn("Formulaire de réinitialisation de mot de passe introuvable !");
    }
}

// Initialize password reset functionality when the DOM is fully loaded
document.addEventListener("DOMContentLoaded", function () {
    initPasswordReset();
});
