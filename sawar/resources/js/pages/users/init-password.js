import Swal from "sweetalert2";

export function initPasswordUpdate() {
    console.log("🔐 Formulaire de changement de mot de passe chargé");

    const form = document.getElementById("form-update-password");
    const submitBtn = form?.querySelector("button[type='submit']");
    const originalBtnText = submitBtn?.innerHTML;
    const userId = document.getElementById("user-id")?.value;

    if (form && submitBtn) {
        form.addEventListener("submit", function (e) {
            e.preventDefault();

            const ancien_mdp = form.querySelector("#ancien_mdp").value;
            const nouveau_mdp = form.querySelector("#nouveau_mdp").value;
            const confirmation_mdp = form.querySelector("#confirmation_mdp").value;

            // Vérifications
            if (!ancien_mdp || !nouveau_mdp || !confirmation_mdp) {
                return Swal.fire("Erreur", "Veuillez remplir tous les champs.", "error");
            }

            if (nouveau_mdp !== confirmation_mdp) {
                return Swal.fire("Erreur", "Les nouveaux mots de passe ne sont pas identiques.", "error");
            }

            let passwordRegex =
                /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/;

            if (!passwordRegex.test(nouveau_mdp)) {
                Swal.fire({
                    title: "Erreur",
                    text: "Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.",
                    icon: "error",
                    confirmButtonText: "OK",
                });
                return;
            }

            // Loading
            submitBtn.innerHTML = `<span class='spinner-border spinner-border-sm' role='status' aria-hidden='true'></span> Mise à jour...`;
            submitBtn.disabled = true;

            // Requête AJAX
            fetch(`/api/utilisateurs/${userId}/password`, {
                method: "PUT",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector("meta[name='csrf-token']").getAttribute("content"),
                    "X-Requested-With": "XMLHttpRequest"
                },
                body: JSON.stringify({
                    ancien_mdp: ancien_mdp,
                    nouveau_mdp: nouveau_mdp,
                    nouveau_mdp_confirmation: confirmation_mdp
                })
            })
                .then(res => res.json())
                .then(res => {
                    if (!res.success) {
                        throw new Error(res.message || "Une erreur est survenue.");
                    }
                    Swal.fire("Succès", res.message || "Mot de passe mis à jour !", "success");
                    form.reset();
                })
                .catch(err => {
                    console.error("❌ Erreur:", err);
                    Swal.fire("Erreur", err.message || "Erreur lors de la mise à jour.", "error");
                })
                .finally(() => {
                    submitBtn.innerHTML = originalBtnText;
                    submitBtn.disabled = false;
                });
        });
    }
}

document.addEventListener("DOMContentLoaded", initPasswordUpdate);
