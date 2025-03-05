import Swal from "sweetalert2";

export function initResetPassword() {
    console.log("✅ Page de réinitialisation de mot de passe chargée !");

    /**
     * Fonction pour afficher ou masquer le mot de passe
     */
    let togglePasswordButtons = document.querySelectorAll(".btn-toggle-password");
    togglePasswordButtons.forEach((button) => {
        button.addEventListener("click", function () {
            let passwordInput = this.previousElementSibling;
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
    });

    /**
     * Gestion de la soumission du formulaire de réinitialisation de mot de passe
     */
    let resetPasswordForm = document.getElementById("resetPasswordForm");

    if (resetPasswordForm) {
        console.log("🔹 Formulaire de réinitialisation de mot de passe trouvé !");
        resetPasswordForm.addEventListener("submit", function (event) {
            event.preventDefault();

            let formData = new FormData(this);
            let requiredFields = document.querySelectorAll(".required-field");
            let missingFields = false;

            let submitButton = resetPasswordForm.querySelector("button[type='submit']");
            let originalButtonText = submitButton.innerHTML; // Sauvegarde du texte initial du bouton

            // Ajout du loader et désactivation du bouton
            submitButton.innerHTML = `<span class="spinner-border spinner-border-sm me-3" role="status" aria-hidden="true"></span> Réinitialisation en cours...`;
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

            // Vérification de la validité du mot de passe
            let passwordInput = document.getElementById("password");
            let passwordConfirmationInput = document.getElementById("password_confirmation");
            let password = passwordInput.value;
            let passwordConfirmation = passwordConfirmationInput.value;
            let passwordRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/;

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

            if (password !== passwordConfirmation) {
                Swal.fire({
                    title: "Erreur",
                    text: "Les mots de passe ne correspondent pas.",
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
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = data.redirect;
                            }
                        });
                    }

                    // Réactiver le bouton après réception de la réponse
                    submitButton.innerHTML = originalButtonText;
                    submitButton.disabled = false;
                })
                .catch((error) => {
                    console.error("❌ Erreur lors de la réinitialisation :", error);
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
        console.warn("⚠️ Formulaire de réinitialisation de mot de passe introuvable !");
    }
}

document.addEventListener("DOMContentLoaded", function () {
    initResetPassword();
});
