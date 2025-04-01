/**
 * Génère la card d'abonnement avec les données réelles
 * @param {Object} subscription - Info sur l'abonnement
 * @returns {HTMLElement} - Élément HTML de la carte
 */
export function createSubscriptionCard(subscription) {
    const div = document.createElement('div');

    div.className = 'card shadow-sm';
    div.id = 'subscription_card';

    const text = subscription.est_actif ? 'Vous êtes abonné au service Sawar depuis le ' : 'Votre abonnement au service Sawar est expiré depuis le ';
    const date = subscription.est_actif ? subscription.date_debut : subscription.date_fin;

    const icon = subscription.est_actif ? '<i class="bi bi-shield-check display-4 text-success mb-3"></i>' : '<i class="bi bi-shield-exclamation display-4 text-warning mb-3"></i>';
    div.innerHTML = `
        <div class="card-body text-center">
            ${icon}
            <h5 class="card-title" id="subscription_card_title">Abonnement ${subscription.est_actif ? "actif" : "expiré"}</h5>
            <p class="card-text" id="subscription_card_text">
                ${text}
                <strong id="subscription_card_date">${date}</strong>.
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
