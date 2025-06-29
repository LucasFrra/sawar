/**
 * @module auth
 */

import Swal from "sweetalert2";

/**
 * Initializes register page behavior.
 * Handles password toggle, SIRET auto-fill and form submission.
 *
 * @function initRegister
 * @export
 * @returns {void}
 */
export function initRegister() {
    /* ---------- Password visibility toggle ---------- */
    /** @type {HTMLButtonElement|null} */
    let togglePasswordButton = document.getElementById("togglePassword");
    if (togglePasswordButton) {
        togglePasswordButton.addEventListener("click", function () {
            let passwordInput = document.getElementById("password");
            let icon = this.querySelector("i");

            if (passwordInput) {
                if (passwordInput.type === "password") {
                    passwordInput.type = "text";
                    icon.classList.replace("bi-eye", "bi-eye-slash");
                } else {
                    passwordInput.type = "password";
                    icon.classList.replace("bi-eye-slash", "bi-eye");
                }
            }
        });
    }

    /* ---------- Auto-fill company info from SIRET ---------- */
    const siretInput = document.querySelector('input[name="siret"]');
    const siretStatus = document.getElementById("siret-checker-status");
    const siretError = document.getElementById("siret-error");

    if (siretInput && siretStatus && siretError) {
        siretInput.addEventListener("blur", function () {
            const siret = this.value.replace(/\s/g, "");
            siretInput.classList.remove("is-invalid", "is-valid");
            siretError.textContent = "";

            if (siret.length === 14) {
                siretStatus.style.display = "flex";

                fetch("/siret-check", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        Accept: "application/json",
                        "X-CSRF-TOKEN": document
                            .querySelector('meta[name="csrf-token"]')
                            .getAttribute("content"),
                    },
                    body: JSON.stringify({ siret: siret }),
                })
                    .then((response) => response.json())
                    .then((data) => {
                        siretStatus.style.display = "none"; // Hide spinner
                        if (data.success && data.data) {
                            siretInput.classList.add("is-valid");
                            document.querySelector(
                                'input[name="nom_entreprise"]'
                            ).value = data.data.nom_entreprise || "";
                            document.querySelector(
                                'input[name="adresse"]'
                            ).value = data.data.adresse || "";
                            document.querySelector(
                                'input[name="code_postal"]'
                            ).value = data.data.code_postal || "";
                            document.querySelector(
                                'input[name="ville"]'
                            ).value = data.data.ville || "";
                        } else {
                            siretInput.classList.add("is-invalid");
                            siretError.textContent =
                                data.message || "SIRET non valide.";
                        }
                    })
                    .catch((error) => {
                        siretStatus.style.display = "none";
                        siretInput.classList.add("is-invalid");
                        siretError.textContent =
                            "Erreur de communication avec le serveur.";
                        console.error("Error checking SIRET:", error);
                    });
            }
        });
    }

    /* ---------- Form submit ---------- */
    /** @type {HTMLFormElement|null} */
    let registerForm = document.getElementById("registerForm");

    if (registerForm) {
        registerForm.addEventListener("submit", function (event) {
            event.preventDefault();

            const siretInput = document.querySelector('input[name="siret"]');
            if (siretInput) {
                siretInput.value = siretInput.value.replace(/\s/g, "");
            }

            let formData = new FormData(this);
            let requiredFields = document.querySelectorAll(".required-field");
            let missingFields = false;

            let submitButton = registerForm.querySelector(
                "button[type='submit']"
            );
            let originalButtonText = submitButton.innerHTML;

            submitButton.innerHTML = `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Inscription...`;
            submitButton.disabled = true;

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

            let passwordInput = document.getElementById("password");
            let password = passwordInput.value;
            let passwordRegex =
                /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/;

            if (!passwordRegex.test(password)) {
                Swal.fire({
                    title: "Erreur",
                    text: "Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.",
                    icon: "error",
                    confirmButtonText: "OK",
                });

                submitButton.innerHTML = originalButtonText;
                submitButton.disabled = false;
                return;
            }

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
                    if (!data.success) {
                        Swal.fire({
                            title: "Erreur",
                            text: data.message,
                            icon: "error",
                            confirmButtonText: "OK",
                        });

                        submitButton.innerHTML = originalButtonText;
                        submitButton.disabled = false;
                    } else {
                        Swal.fire({
                            title: "Inscription réussie",
                            text: "Un code de validation vous a été envoyé par email.",
                            icon: "success",
                            confirmButtonText: "OK",
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = data.redirect;
                            }
                        });
                    }
                })
                .catch((error) => {
                    console.error("Erreur lors de l'inscription :", error);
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
    }

    /* ---------- Laravel flash messages ---------- */
    const successMessage = document.body.dataset.successMessage;
    const errorMessage = document.body.dataset.errorMessage;

    if (successMessage) {
        Swal.fire("Succès", successMessage, "success");
    }

    if (errorMessage) {
        Swal.fire("Erreur", errorMessage, "error");
    }

}

document.addEventListener("DOMContentLoaded", function () {
    initRegister();
});
