import Swal from "sweetalert2";

export function initRegister() {
    console.log("✅ Page d'inscription chargée !");

    /**
     * Fonction pour afficher ou masquer le mot de passe
     */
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

    /**
     * Gestion de la soumission du formulaire d'inscription
     */
    let registerForm = document.getElementById("registerForm");

    if (registerForm) {
        registerForm.addEventListener("submit", function (event) {
            event.preventDefault();

            let formData = new FormData(this);
            let requiredFields = document.querySelectorAll(".required-field");
            let missingFields = false;

            let submitButton = registerForm.querySelector(
                "button[type='submit']"
            );
            let originalButtonText = submitButton.innerHTML; // Sauvegarde du texte initial du bouton

            // Ajout du loader et désactivation du bouton
            submitButton.innerHTML = `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Inscription...`;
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

            // Vérification de la validité de l'email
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
                    console.error("❌ Erreur lors de l'inscription :", error);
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
    initRegister();
});
