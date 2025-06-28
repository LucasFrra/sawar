/**
 * @module auth
 */

import Swal from "sweetalert2";

/**
 * Initializes login page behavior.
 * Handles password toggle, form submission, validation, and post-login redirection.
 *
 * @function initLogin
 * @export
 * @returns {void}
 */
export function initLogin() {
    $("#logged_section").addClass("d-none");

    /** @type {HTMLButtonElement|null} */
    let togglePasswordButton = document.getElementById("togglePassword");

    // Handle password visibility toggle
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

    /** @type {HTMLFormElement|null} */
    let loginForm = document.getElementById("loginForm");

    // Handle login form submission
    if (loginForm) {
        loginForm.addEventListener("submit", function (event) {
            event.preventDefault();

            let formData = new FormData(this);
            let requiredFields = document.querySelectorAll(".required-field");
            let missingFields = false;

            let submitButton = loginForm.querySelector("button[type='submit']");
            let originalButtonText = submitButton.innerHTML;

            // Show loader
            submitButton.innerHTML = `<span class="spinner-border spinner-border-sm me-3" role="status" aria-hidden="true"></span> Connexion...`;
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

            // Send AJAX login request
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
                            title: "Connexion réussie",
                            icon: "success",
                            confirmButtonText: "OK",
                        }).then((result) => {
                            if (result.isConfirmed) {
                                const pendingSub =
                                    sessionStorage.getItem("pendingSub");
                                if (pendingSub) {
                                    sessionStorage.removeItem("pendingSub");
                                    fetch("/paiement/subscribe", {
                                        method: "POST",
                                        headers: {
                                            "Content-Type": "application/json",
                                            "X-CSRF-TOKEN":
                                                document.querySelector(
                                                    'meta[name="csrf-token"]'
                                                ).content,
                                        },
                                        body: JSON.stringify({
                                            price_id: pendingSub,
                                        }),
                                        credentials: "same-origin",
                                    })
                                        .then((res) => res.json())
                                        .then((data) => {
                                            if (data.url) {
                                                sessionStorage.removeItem(
                                                    "pendingSub"
                                                );
                                                window.location.href = data.url;
                                            } else {
                                                Swal.fire(
                                                    "Erreur",
                                                    data.error ||
                                                        "Erreur inconnue",
                                                    "error"
                                                );
                                                window.location.href =
                                                    data.redirect ||
                                                    "/dashboard";
                                            }
                                        })
                                        .catch((err) => {
                                            console.error(err);
                                            Swal.fire(
                                                "Erreur",
                                                "Erreur inattendue",
                                                "error"
                                            );
                                            window.location.href = "/dashboard";
                                        });
                                } else {
                                    window.location.href = data.redirect;
                                }
                                window.location.href = data.redirect;
                            }
                        });
                    }
                })
                .catch((error) => {
                    console.error("Erreur lors de la connexion :", error);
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

    // Handle Laravel success/error flash messages
    const successMessage = document.body.dataset.successMessage;
    const errorMessage = document.body.dataset.errorMessage;

    if (successMessage) {
        Swal.fire("Succès", successMessage, "success");
    }

    if (errorMessage) {
        Swal.fire("Erreur", errorMessage, "error");
    }
}

// Auto-init on DOM ready
document.addEventListener("DOMContentLoaded", function () {
    initLogin();
});
