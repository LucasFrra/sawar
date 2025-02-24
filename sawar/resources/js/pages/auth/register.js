import Swal from "sweetalert2";

export function initRegister() {
    document.addEventListener("DOMContentLoaded", function () {     
        
        console.log("Page d'inscription chargée !");    

        // Ajout de l'événement au bouton "Afficher/Masquer"
        let togglePasswordButton = document.getElementById("togglePassword");
        if (togglePasswordButton) {
            togglePasswordButton.addEventListener("click", function () {
                let passwordInput = document.getElementById("password");
                if (passwordInput) {
                    passwordInput.type = passwordInput.type === "password" ? "text" : "password";
                }
            });
        }
        

        let registerForm = document.getElementById("registerForm");

        if (registerForm) {
            registerForm.addEventListener("submit", function (event) {
                event.preventDefault();

                let formData = new FormData(this);
                let requiredFields = document.querySelectorAll(".required-field");
                let missingFields = false;

                // Vérification des champs requis
                requiredFields.forEach(field => {
                    if (!field.value) {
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
                        confirmButtonText: "OK"
                    });
                    return;
                }

                // Vérification de la longueur du mot de passe
                let passwordInput = document.getElementById("password");
                if (passwordInput && passwordInput.value.length < 8) {
                    Swal.fire({
                        title: "Erreur",
                        text: "Le mot de passe doit contenir au moins 8 caractères.",
                        icon: "error",
                        confirmButtonText: "OK"
                    });
                    return;
                }

                // Envoi de la requête AJAX avec fetch()
                fetch(this.action, {
                    method: "POST",
                    body: formData,
                    headers: {
                        "X-Requested-With": "XMLHttpRequest",
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute("content")
                    }
                })
                .then(response => response.json())
                .then(data => {
                    console.log("Réponse du serveur :", data);

                    if (!data.success) {
                        Swal.fire({
                            title: "Erreur",
                            text: data.message,
                            icon: "error",
                            confirmButtonText: "OK"
                        });
                    } else {
                        Swal.fire({
                            title: "Inscription réussie",
                            text: "Un code de validation vous a été envoyé par email.",
                            icon: "success",
                            confirmButtonText: "OK"
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = data.redirect;
                            }
                        });
                    }
                })
                .catch(error => {
                    console.error("Erreur lors de l'inscription :", error);
                    Swal.fire({
                        title: "Erreur",
                        text: "Une erreur inattendue s'est produite.",
                        icon: "error",
                        confirmButtonText: "OK"
                    });
                });
            });
        }

        // Gestion des messages Laravel (succès ou erreurs)
        const successMessage = document.body.dataset.successMessage;
        const errorMessage = document.body.dataset.errorMessage;

        if (successMessage) {
            Swal.fire("Succès", successMessage, "success");
        }

        if (errorMessage) {
            Swal.fire("Erreur", errorMessage, "error");
        }
    });
}
