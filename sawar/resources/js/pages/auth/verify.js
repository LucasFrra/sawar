import Swal from "sweetalert2";

export function initVerify() {
    const verifyForm = document.getElementById("verifyForm");

    if (verifyForm) {
        verifyForm.addEventListener("submit", function (event) {
            event.preventDefault();

            let codeInput = document.querySelector('input[name="code"]');
            let code = codeInput.value.trim();

            if (!code || code.length !== 6) {
                Swal.fire("Erreur", "Le code doit être composé de 6 chiffres.", "error");
                return;
            }

            const formData = new FormData(this);
            const submitButton = verifyForm.querySelector('button[type="submit"]');
            const originalText = submitButton.innerHTML;

            // Désactive le bouton et ajoute un spinner
            submitButton.disabled = true;
            submitButton.innerHTML = `<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Vérification...`;

            fetch(this.action, {
                method: "POST",
                body: formData,
                headers: {
                    "X-Requested-With": "XMLHttpRequest",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute("content"),
                },
            })
                .then((response) => response.json())
                .then((data) => {
                    console.log("✅ Réponse de vérification :", data);

                    if (!data.success) {
                        Swal.fire("Erreur", data.message || "Code invalide.", "error");
                        submitButton.innerHTML = originalText;
                        submitButton.disabled = false;
                    } else {
                        Swal.fire({
                            title: "Succès",
                            text: data.message || "Votre compte a été vérifié avec succès.",
                            icon: "success",
                            confirmButtonText: "OK",
                        }).then(() => {
                            window.location.href = data.redirect || "/";
                        });
                    }
                })
                .catch((error) => {
                    console.error("❌ Erreur réseau :", error);
                    Swal.fire("Erreur", "Une erreur inattendue s'est produite.", "error");
                    submitButton.innerHTML = originalText;
                    submitButton.disabled = false;
                });
        });
    }

    const resendForm = document.getElementById("resendForm");
    if (resendForm) {
        resendForm.addEventListener("submit", function (event) {
            event.preventDefault();

            const resendButton = document.getElementById("resendButton");
            const originalText = resendButton.innerHTML;

            resendButton.disabled = true;
            resendButton.innerHTML = `<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Envoi...`;

            fetch("/resend-code", {
                method: "POST",
                headers: {
                    "X-Requested-With": "XMLHttpRequest",
                    "X-CSRF-TOKEN": document
                        .querySelector('meta[name="csrf-token"]')
                        .getAttribute("content"),
                },
            })
                .then((response) => response.json())
                .then((data) => {
                    if (data.success) {
                        Swal.fire("Succès", data.message, "success");
                    } else {
                        Swal.fire("Erreur", data.message || "Échec de l’envoi du code.", "error");
                    }
                    resendButton.innerHTML = originalText;
                    resendButton.disabled = false;
                })
                .catch((error) => {
                    console.error("❌ Erreur lors de la requête de renvoi de code :", error);
                    Swal.fire("Erreur", "Une erreur inattendue s'est produite.", "error");
                    resendButton.innerHTML = originalText;
                    resendButton.disabled = false;
                });
        });
    }


    // Messages Laravel (depuis le backend en cas de redirection)
    const successMessage = document.body.dataset.successMessage;
    const errorMessage = document.body.dataset.errorMessage;

    if (successMessage) {
        Swal.fire("Succès", successMessage, "success");
    }

    if (errorMessage) {
        Swal.fire("Erreur", errorMessage, "error");
    }
}

document.addEventListener("DOMContentLoaded", () => {
    initVerify();
});
