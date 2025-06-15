/**
 * Génère le formulaire HTML pour ajouter un projet dans une modale Bootstrap
 * @returns {string} - Template HTML du formulaire
 */
export function modalAddUserForm() {
    return `
        <form id="addUserForm">

            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" required>
            </div>

            <div class="mb-3">
                <label for="prenom" class="form-label">Prénom</label>
                <input type="text" class="form-control" id="prenom" name="prenom" required>
            </div>

            <div class="mb-3">
                <label for="nom" class="form-label">Nom</label>
                <input type="text" class="form-control" id="nom" name="nom" required>
            </div>

            <div class="mb-3">
                <label for="select-role" class="form-label">Selectionner un role</label>
                <select id="select-role" name="role" class="form-control" required></select>
            </div>

            <div class="text-end">
                <button type="submit" class="btn btn-primary">Ajouter</button>
            </div>
        </form>
    `;
}

