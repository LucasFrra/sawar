import Swal from "sweetalert2";

export function initLogin() {
    
    function togglePassword() {
        let password = document.getElementById("password");
        if (password) {
            password.type = password.type === "password" ? "text" : "password";
        }
    }

    document.addEventListener("DOMContentLoaded", function () {      

        let loginForm = document.getElementById('loginForm');

        if (loginForm) {
            loginForm.addEventListener('submit', function (event) {
                event.preventDefault();

                let formData = new FormData(this);

                fetch(this.action, {
                    method: "POST",
                    body: formData,
                    headers: {
                        "X-Requested-With": "XMLHttpRequest",
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                })
                .then(response => response.json())
                .then(data => {
                    console.log("Réponse du serveur :", data);

                    if (!data.success) {
                        Swal.fire({
                            title: 'Erreur',
                            text: data.message,
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    } else {
                        window.location.href = data.redirect;
                    }
                })
                .catch(error => {
                    console.error("Erreur lors de la connexion :", error);
                    Swal.fire({
                        title: 'Erreur',
                        text: "Une erreur inattendue s'est produite.",
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                });
            });
        }

        let togglePasswordButton = document.querySelector(".btn-outline-secondary");
        if (togglePasswordButton) {
            togglePasswordButton.addEventListener("click", togglePassword);
        }
    });
}
