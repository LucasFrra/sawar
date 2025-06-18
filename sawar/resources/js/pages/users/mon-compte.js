import Swal from "sweetalert2";

export function initMonCompte() {
    console.log("✅ Page Mon compte chargée !");
    
    $('#header_item_account').addClass('fw-semibold');
    $('#header_item_account').removeClass('text-muted');
    $('#header_item_account').addClass('text-primary');

    const form = document.getElementById("form-mon-compte");
    const submitBtn = form?.querySelector("button[type='submit']");
    const originalBtnText = submitBtn?.innerHTML;
    const userId = document.getElementById("user-id")?.value;
    const deleteBtn = document.getElementById("btn-delete-account");

    if (form && submitBtn) {
        form.addEventListener("submit", function (e) {
            e.preventDefault();

            const formData = new FormData(this);
            let missingFields = false;

            const requiredFields = this.querySelectorAll("[required]");
            requiredFields.forEach((field) => {
                if (!field.value.trim()) {
                    missingFields = true;
                    field.classList.add("border-danger");
                } else {
                    field.classList.remove("border-danger");
                }
            });


            if (missingFields) {
                return Swal.fire({
                    title: "Erreur",
                    text: "Veuillez remplir tous les champs obligatoires.",
                    icon: "error",
                    confirmButtonText: "OK",
                });
            }

            submitBtn.innerHTML = `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Sauvegarde...`;
            submitBtn.disabled = true;

            formData.append("_method", "PUT");

                fetch(`/api/utilisateurs/${userId}`, {
                    method: "POST",
                    body: formData,
                    headers: {
                        "X-CSRF-TOKEN": document.querySelector("meta[name='csrf-token']").getAttribute("content"),
                        "X-Requested-With": "XMLHttpRequest",
                    },
                })
                .then((res) => res.json())
                .then((data) => {
                    if (!data.success) {
                        throw new Error(data.message || "Erreur de mise à jour.");
                    }

                    Swal.fire({
                        title: "Succès",
                        text: "Vos modifications ont bien été enregistrées.",
                        icon:"success"
                    });

                    // Mise à jour visuelle des champs avec jQuery
                    if (data.user) {
                        $("#prenom").val(data.user.prenom);
                        $("#nom").val(data.user.nom);
                        $("#email").val(data.user.email);
                        $("#user-fullname").text(data.user.prenom + " " + data.user.nom);
                    }

                    if (data.organisation) {
                        $("#nom_entreprise").val(data.organisation.nom);

                        // Mise à jour de l'avatar/logo si présent
                        let $avatar = $("img[alt='Logo']");
                        if ($avatar.length && data.organisation.url_logo) {
                            $avatar.attr("src", "/" + data.organisation.url_logo);
                        }
                    }
                })
                .catch((error) => {
                    console.error("❌ Erreur de mise à jour :", error);
                    Swal.fire("Erreur", error.message || "Une erreur est survenue.", "error");
                })
                .finally(() => {
                    submitBtn.innerHTML = originalBtnText;
                    submitBtn.disabled = false;
                });
        });
    }

    // 🔴 Suppression du compte
    if (deleteBtn) {
        deleteBtn.addEventListener("click", function (e) {
            e.preventDefault();

            const email = document.getElementById("email")?.value;

            Swal.fire({
                icon: "question",
                title: "Êtes-vous sûr de vouloir partir ?",
                html: `Vous pourrez profiter de notre application et de ses avantages jusqu’au 20/01/2025. Ensuite, l’accès et les privilèges seront désactivés.`,
                showCancelButton: true,
                confirmButtonColor: "#6C2BD9",
                cancelButtonColor: "#d33",
                confirmButtonText: "Désactiver mon accès",
                cancelButtonText: "Annuler",
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch(`/api/utilisateurs/${encodeURIComponent(email)}`, {
                        method: "DELETE",
                        headers: {
                            "X-Requested-With": "XMLHttpRequest",
                            "X-CSRF-TOKEN": document.querySelector("meta[name='csrf-token']").getAttribute("content"),
                        },
                    })
                        .then((res) => res.json())
                        .then((data) => {
                            if (!data.success) throw new Error(data.message);

                            Swal.fire({
                                icon: "success",
                                title: "Nous sommes tristes de vous voir partir",
                                html: `Vous avez correctement <strong>supprimé</strong> votre compte.`,
                                confirmButtonColor: "#6C2BD9",
                                confirmButtonText: "Retour à la page d'accueil",
                            }).then(() => {
                                window.location.href = "/";
                            });
                        })
                        .catch(() => {
                            Swal.fire({
                                icon: "error",
                                title: "Erreur lors de la suppression du compte",
                                text: "Un problème est survenu. Veuillez réessayer ou contacter le support.",
                                confirmButtonColor: "#6C2BD9",
                                confirmButtonText: "Retour à l'accueil",
                            });
                        });
                }
            });
        });
    }

    
    // Affichage/masquage des mots de passe
    $(".btn-toggle-password").on("click", function () {
        const targetId = $(this).data("target");
        const input = $("#" + targetId);
        const icon = $(this).find("i");

        if (input.attr("type") === "password") {
            input.attr("type", "text");
            icon.removeClass("bi-eye").addClass("bi-eye-slash");
        } else {
            input.attr("type", "password");
            icon.removeClass("bi-eye-slash").addClass("bi-eye");
        }
    });

}

document.addEventListener("DOMContentLoaded", initMonCompte);
