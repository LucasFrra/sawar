import { formatDate } from "../../utils/utils";

/**
 * Génère la card d'abonnement avec les données réelles
 * @param {Object} subscription - Info sur l'abonnement
 * @returns {HTMLElement} - Élément HTML de la carte
 */
export function createSubscriptionCard(subscription) {
    const div = document.createElement("div");
    div.className = "card shadow-sm";
    div.id = "subscription_card";

    // Convertit Firestore timestamp (en ms ou sec) en Date JS
    const timestamp =
        typeof subscription.date === "number" && subscription.date < 1e12
            ? subscription.date * 1000
            : subscription.date;

    const startDate = new Date(timestamp);
    const today = new Date();
    let is_active = false;
    let date_fin = null;

    // Calcule date de fin selon la période
    if (subscription.periode === "mensuel") {
        date_fin = new Date(startDate);
        date_fin.setMonth(date_fin.getMonth() + 1);
    } else if (subscription.periode === "annuel") {
        date_fin = new Date(startDate);
        date_fin.setFullYear(date_fin.getFullYear() + 1);
    }

    // Vérifie si l'abonnement est toujours actif
    is_active = date_fin > today;

    const text = is_active
        ? "Vous êtes abonné au service Sawar depuis le "
        : "Votre abonnement au service Sawar est expiré depuis le ";

    const displayDate = is_active
        ? formatDate(startDate)
        : formatDate(date_fin);
    const icon = is_active
        ? '<i class="bi bi-shield-check display-4 text-success mb-3"></i>'
        : '<i class="bi bi-shield-exclamation display-4 text-warning mb-3"></i>';

    div.innerHTML = `
        <div class="card-body text-center">
            ${icon}
            <h5 class="card-title" id="subscription_card_title">Abonnement ${
                is_active ? "actif" : "expiré"
            }</h5>
            <p class="card-text" id="subscription_card_text">
                ${text}
                <strong id="subscription_card_date">${displayDate}</strong>.
            </p>
        </div>
    `;

    return div;
}

/**
 * Génère la card de type skeleton (chargement)
 * @param {string} message - Message affiché pendant le chargement (par défaut "Chargement...")
 * @returns {HTMLElement} - Élément HTML du skeleton
 */
export function createSubscriptionSkeleton(message = "Chargement...") {
    const div = document.createElement("div");
    div.className = "card shadow-sm";
    div.id = "subscription_card_skeleton";
    div.innerHTML = `
        <div class="card-body text-center">
            <div class="placeholder-glow mb-3">
                <div class="rounded-circle bg-secondary placeholder" style="width: 3rem; height: 3rem; display: inline-block;"></div>
            </div>
            <h5 class="card-title placeholder-glow">
                <span class="placeholder col-6"></span>
            </h5>
            <p class="card-text placeholder-glow">
                <span class="placeholder col-8"></span><br>
                <span class="placeholder col-4"></span>
            </p>
            <p class="text-muted mt-3"><small>${message}</small></p>
        </div>
    `;
    return div;
}

/**
 * Génère la card d'abonnement avec les données réelles
 * @param {Object} subscription - Info sur l'abonnement
 * @returns {HTMLElement} - Élément HTML de la carte
 */
export function createProjectCard(project) {
    const div = document.createElement("div");
    div.className = "card shadow-sm";
    div.id = "project_card";

    const displayDate = formatDate(project.date);

    div.innerHTML = `
        <div class="card-body text-start">
            <img src="${
                project.url_logo
            } " alt="Logo projet" height="60" class="me-2" id="organisation_image">
            <h5 class="card-title py-3" id="project_card_title">Projet ${
                project.nom
            }</h5>
            <p class="card-description" id="project_card_description">
                ${project.description}
            </p>
            <p class="card-text" id="project_card_text">
                Ce projet est actif depuis ${displayDate} et contient ${
        project.count_files
    } fichier${project.count_files > 1 ? "s" : ""}
            </p>
        </div>
    `;

    return div;
}

/**
 * Génère la card de type skeleton (chargement)
 * @param {string} message - Message affiché pendant le chargement (par défaut "Chargement...")
 * @returns {HTMLElement} - Élément HTML du skeleton
 */
export function createProjectSkeleton(message = "Chargement...") {
    const div = document.createElement("div");
    div.className = "card shadow-sm";
    div.id = "project_card_skeleton";
    div.innerHTML = `
        <div class="card-body text-start">
            <div class="placeholder-glow mb-3">
                <div class="rounded-circle bg-secondary placeholder" style="width: 3rem; height: 3rem; display: inline-block;"></div>
            </div>
            <h5 class="card-title placeholder-glow">
                <span class="placeholder col-6"></span>
            </h5>
            <p class="card-text placeholder-glow">
                <span class="placeholder col-8"></span><br>
                <span class="placeholder col-4"></span>
            </p>
            <p class="text-muted mt-3"><small>${message}</small></p>
        </div>
    `;
    return div;
}

/**
 * Génère le formulaire HTML pour ajouter un projet dans une modale Bootstrap
 * @returns {string} - Template HTML du formulaire
 */
export function modalAddProjectForm() {
    return `
        <form id="addProjectForm">
            <div class="mb-3">
                <label for="projectName" class="form-label">Nom du projet</label>
                <input type="text" class="form-control" id="projectName" name="nom" required>
            </div>

            <div class="mb-3">
                <label for="projectDescription" class="form-label">Description</label>
                <textarea class="form-control" id="projectDescription" name="description" rows="3" required></textarea>
            </div>

            <div class="mb-3">
                <label for="select-manager" class="form-label">Manager</label>
                <select id="select-manager" name="manager" class="form-control" required></select>
            </div>

            <div class="mb-3">
                <label for="projectLogo" class="form-label">URL du logo</label>
                <input type="file" class="form-control" id="projectLogo" name="url_logo">
            </div>

            <div class="text-end">
                <button type="submit" class="btn btn-primary">Ajouter</button>
            </div>
        </form>
    `;
}

/**
 * Génère un formulaire HTML pré-rempli pour éditer un projet
 * @param {Object} project - Données du projet à éditer
 * @returns {string} - Formulaire HTML
 */
export function modalEditProjectForm(project) {
    return `
        <form id="editProjectForm" data-id="${
            project.id
        }" enctype="multipart/form-data">
            <div class="mb-3">
                <label for="projectName" class="form-label">Nom du projet</label>
                <input type="text" class="form-control" id="projectName" name="nom" value="${
                    project.nom
                }" required>
            </div>

            <div class="mb-3">
                <label for="projectDescription" class="form-label">Description</label>
                <textarea class="form-control" id="projectDescription" name="description" rows="3" required>${
                    project.description
                }</textarea>
            </div>

            <div class="mb-3">
                <label for="select-manager" class="form-label">Manager</label>
                <select id="select-manager" name="manager" class="form-control" required>
                    <!-- Les options doivent être injectées dynamiquement avec JS -->
                </select>
            </div>

            <div class="mb-3">
                <label for="projectLogo" class="form-label">URL du logo</label>
                <input type="url" class="form-control" id="projectLogo" name="url_logo" value="${
                    project.url_logo || ""
                }">
            </div>

            <div class="text-end">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    `;
}

/**
 * Génère le formulaire HTML pour ajouter un projet dans une modale Bootstrap
 * @returns {string} - Template HTML du formulaire
 */
export function modalAddUserForm() {
    return `
        <form id="addUserForm">

            <div class="mb-3">
                <label for="select-user" class="form-label">Selectionner un utilisateur</label>
                <select id="select-user" name="user" class="form-control" required></select>
            </div>

            <div class="mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" value="" id="isManager">
                    <label class="form-check-label" for="isManager">
                        Nommer manager de l'équipe
                    </label>
                </div>
            </div>

            <div class="text-end">
                <button type="submit" class="btn btn-primary">Ajouter</button>
            </div>
        </form>
    `;
}

/**
 * Génère le formulaire HTML pour ajouter un projet dans une modale Bootstrap
 * @returns {string} - Template HTML du formulaire
 */
export function modalAddFileForm() {
    return `
        <form id="addFileForm">
            <div id="uploadProgressContainer" class="mb-3" style="display: none;">
                <label class="form-label">Téléversement en cours… <span id="uploadPercent">0%</span></label>
                <div class="progress">
                    <div id="uploadProgressBar" class="progress-bar progress-bar-striped progress-bar-animated"
                        role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
                    </div>
                </div>
            </div>
            <div class="mb-3">
                <label for="fileName" class="form-label">Nom du fichier</label>
                <input type="text" class="form-control" id="fileName" name="file_name" required>
            </div>

            <div class="mb-3">
                <label for="fileInput" class="form-label">Fichier</label>
                <input type="file" class="form-control" id="fileInput" name="file" required>
            </div>
            <div class="mb-3" id="uploadTextInfo" style="display: none;">
                <p class="form-text">
                    Merci de ne pas quitter cette page pendant le téléversement et le traitement.
                </p>
            </div>

            <div class="text-end">
                <button type="submit" class="btn btn-primary">Ajouter</button>
            </div>
        </form>
    `;
}
