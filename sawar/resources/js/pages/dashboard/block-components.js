/**
 * @module dashboard
 */

import { formatDate } from "../../utils/utils";

/**
 * @typedef {Object} Subscription
 * @property {number|string|Date} date    Firestore timestamp (sec, ms) or ISO string
 * @property {'mensuel'|'annuel'} periode Subscription period
 */


/**
 * Build subscription card from data.
 *
 * @param {Subscription} subscription
 * @export
 * @returns {HTMLElement}
 */
export function createSubscriptionCard(subscription) {
    const div = document.createElement("div");
    div.className = "card shadow-sm";
    div.id = "subscription_card";

    const startDate = new Date(subscription.depuis_le);

    const expireTimestamp =
        typeof subscription.expire_le === "number" && subscription.expire_le < 1e12
            ? subscription.expire_le * 1000
            : subscription.expire_le;
    let date_fin = new Date(expireTimestamp);

    const today = new Date();
    let is_active = date_fin > today;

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
 * Build skeleton card while subscription data is loading.
 *
 * @param {string} [message="Chargement..."]
 * @export
 * @returns {HTMLElement}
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
