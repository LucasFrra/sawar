import Swal from "sweetalert2";

export function initPasswordReset() {
    console.log("✅ Page de réinitialisation de mot de passe chargée !");

    /**
     * Gestion de la soumission du formulaire de réinitialisation de mot de passe
     */
    let resetPasswordForm = document.getElementById("reset-password-form");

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
            submitButton.innerHTML = `<span class="spinner-border spinner-border-sm me-3" role="status" aria-hidden="true"></span> Envoi en cours...`;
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

                    // Réactiver le bouton après réception de la réponse
                    submitButton.innerHTML = originalButtonText;
                    submitButton.disabled = false;
                })
                .catch((error) => {
                    console.error("❌ Erreur lors de l'envoi :", error);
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
    initPasswordReset();
});
