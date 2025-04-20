/**
 * Génère la card d'abonnement avec les données réelles
 * @param {Object} subscription - Info sur l'abonnement
 * @returns {HTMLElement} - Élément HTML de la carte
 */
export function createSubscriptionCard(subscription) {
    const div = document.createElement('div');
    div.className = 'card shadow-sm';
    div.id = 'subscription_card';

    // Convertit Firestore timestamp (en ms ou sec) en Date JS
    const timestamp = typeof subscription.date === 'number' && subscription.date < 1e12
        ? subscription.date * 1000
        : subscription.date;

    const startDate = new Date(timestamp);
    const today = new Date();
    let is_active = false;
    let date_fin = null;

    // Calcule date de fin selon la période
    if (subscription.periode === 'mensuel') {
        date_fin = new Date(startDate);
        date_fin.setMonth(date_fin.getMonth() + 1);
    } else if (subscription.periode === 'annuel') {
        date_fin = new Date(startDate);
        date_fin.setFullYear(date_fin.getFullYear() + 1);
    }

    // Vérifie si l'abonnement est toujours actif
    is_active = date_fin > today;

    // Format JJ/MM/YYYY
    const formatDate = (date) => {
        const d = new Date(date);
        const day = String(d.getDate()).padStart(2, '0');
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const year = d.getFullYear();
        return `${day}/${month}/${year}`;
    };

    const text = is_active
        ? 'Vous êtes abonné au service Sawar depuis le '
        : 'Votre abonnement au service Sawar est expiré depuis le ';

    const displayDate = is_active ? formatDate(startDate) : formatDate(date_fin);
    const icon = is_active
        ? '<i class="bi bi-shield-check display-4 text-success mb-3"></i>'
        : '<i class="bi bi-shield-exclamation display-4 text-warning mb-3"></i>';

    div.innerHTML = `
        <div class="card-body text-center">
            ${icon}
            <h5 class="card-title" id="subscription_card_title">Abonnement ${is_active ? "actif" : "expiré"}</h5>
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
    const div = document.createElement('div');
    div.className = 'card shadow-sm';
    div.id = 'subscription_card_skeleton';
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
    const div = document.createElement('div');
    div.className = 'card shadow-sm';
    div.id = 'project_card';

    // Convertit Firestore timestamp (en ms ou sec) en Date JS
    const timestamp = typeof project.date === 'number' && project.date < 1e12
        ? project.date * 1000
        : project.date;

    const projectDate = new Date(timestamp);

    // Format JJ/MM/YYYY
    const formatDate = (date) => {
        const d = new Date(date);
        const day = String(d.getDate()).padStart(2, '0');
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const year = d.getFullYear();
        return `${day}/${month}/${year}`;
    };

    const displayDate = formatDate(projectDate);

    div.innerHTML = `
        <div class="card-body text-start">
            <img src="${project.url_logo} " alt="Logo entreprise" height="60" class="me-2" id="organisation_image">
            <h5 class="card-title py-3" id="project_card_title">Abonnement ${project.nom}</h5>
            <p class="card-description" id="project_card_description">
                ${project.description}
            </p>
            <p class="card-text" id="project_card_text">
                Ce projet est actif depuis ${displayDate} et contient ${project.count_files} fichier${project.count_files ? '' : 's'}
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
    const div = document.createElement('div');
    div.className = 'card shadow-sm';
    div.id = 'project_card_skeleton';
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
