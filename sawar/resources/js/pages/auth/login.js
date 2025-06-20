import Swal from "sweetalert2";

export function initLogin() {
    console.log("✅ Page de connexion chargée !");
    $("#logged_section").addClass("d-none");

    /**
     * Fonction pour afficher ou masquer le mot de passe
     */
    let togglePasswordButton = document.getElementById("togglePassword");
    if (togglePasswordButton) {
        console.log("🔹 Bouton togglePassword trouvé !");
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
    } else {
        console.warn("⚠️ Bouton togglePassword introuvable !");
    }

    /**
     * Gestion de la soumission du formulaire de connexion
     */
    let loginForm = document.getElementById("loginForm");

    if (loginForm) {
        console.log("🔹 Formulaire de connexion trouvé !");
        loginForm.addEventListener("submit", function (event) {
            event.preventDefault();

            let formData = new FormData(this);
            let requiredFields = document.querySelectorAll(".required-field");
            let missingFields = false;

            let submitButton = loginForm.querySelector("button[type='submit']");
            let originalButtonText = submitButton.innerHTML; // Sauvegarde du texte initial du bouton

            // Ajout du loader et désactivation du bouton
            submitButton.innerHTML = `<span class="spinner-border spinner-border-sm me-3" role="status" aria-hidden="true"></span> Connexion...`;
            submitButton.disabled = true;

            // Vérification des champs requis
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

                // Réactiver le bouton en cas d'erreur
                submitButton.innerHTML = originalButtonText;
                submitButton.disabled = false;
                return;
            }

            // Envoi de la requête AJAX avec fetch()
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
                    console.log("✅ Réponse du serveur :", data);

                    if (!data.success) {
                        Swal.fire({
                            title: "Erreur",
                            text: data.message,
                            icon: "error",
                            confirmButtonText: "OK",
                        });

                        // Réactiver le bouton après une erreur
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
                                                sessionStorage.removeItem("pendingSub");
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
                    console.error("❌ Erreur lors de la connexion :", error);
                    Swal.fire({
                        title: "Erreur",
                        text: "Une erreur inattendue s'est produite.",
                        icon: "error",
                        confirmButtonText: "OK",
                    });

                    // Réactiver le bouton après une erreur réseau
                    submitButton.innerHTML = originalButtonText;
                    submitButton.disabled = false;
                });
        });
    } else {
        console.warn("⚠️ Formulaire de connexion introuvable !");
    }

    /**
     * Gestion des messages Laravel (succès ou erreurs)
     */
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
    initLogin();
});
