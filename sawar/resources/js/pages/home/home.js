/**
 * @module home
 */

import "../../app.js";

/**
 * Kick-start page behaviors.
 * @function initHome
 * @export
 * @returns {void}
 */
export function initHome() {
    initTarifSwitch();
}

/**
 * Initialize the tariff switch functionality.
 * This function listens for changes on the tariff switch button,
 * fetches the available subscriptions based on the selected period,
 * and updates the tariff cards displayed on the page.
 *
 * @function initTarifSwitch
 * @private
 * @returns {void}
 */
function initTarifSwitch() {
    const switchBtn = document.getElementById("tarifSwitch");
    const container = document.getElementById("tarifCards");

    if (!switchBtn || !container) return;

    switchBtn.addEventListener("change", async function () {
        /** @type {'mensuel' | 'annuel'} */
        const periode = this.checked ? "annuel" : "mensuel";

        try {
            /** @type {response} */
            const response = await fetch(`/abonnements?periode=${periode}`);
            /** @type {Array<Abonnement>} */
            const data = await response.json();

            container.innerHTML = ""; // Clear cards

            data.sort((a, b) => a.tarif - b.tarif).forEach((abonnement) => {
                const ul = (abonnement.description || [])
                    .map(
                        (line) =>
                            `<li><i class="fa fa-check" aria-hidden="true"></i> ${line}</li>`
                    )
                    .join("");

                const html = `
                <div class="col-12 col-sm-6 col-md-4 d-flex">
                    <div class="card text-center flex-fill h-100 d-flex flex-column">
                        <div class="title">
                            <i class="fa fa-paper-plane" aria-hidden="true"></i>
                            <h2>${abonnement.type}</h2>
                        </div>
                        <div class="price">
                            <h4>${abonnement.tarif}€</h4>
                        </div>
                        <div class="option flex-grow-1">
                            <ul>${ul}</ul>
                        </div>
                        <a href="#" class="mt-auto btn btn-primary btn-subscribe" data-price-id="${abonnement.stripe_price_id}">Choisir</a>
                    </div>
                </div>`;

                container.insertAdjacentHTML("beforeend", html);
            });
            attachSubscribeListeners();
        } catch (error) {
            console.error("Erreur lors du chargement des abonnements :", error);
        }
    });
}

/**
 * Bind click on “Choisir” buttons → Stripe checkout.
 * @function attachSubscribeListeners
 * @returns {void}
 */
function attachSubscribeListeners() {
    document.querySelectorAll(".btn-subscribe").forEach((btn) => {
        btn.addEventListener("click", async (e) => {
            e.preventDefault();

            const priceId = btn.dataset.priceId;

            try {
                const res = await fetch("/paiement/subscribe", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": document.querySelector(
                            'meta[name="csrf-token"]'
                        ).content,
                    },
                    body: JSON.stringify({ price_id: priceId }),
                });

                if (res.status === 401) {
                    sessionStorage.setItem("pendingSub", priceId);
                    window.location.href = "/login";
                    return;
                }

                const data = await res.json();

                if (res.ok && data.url) {
                    window.location.href = data.url;
                } else {
                    Swal.fire(
                        "Erreur",
                        data.error || "Une erreur est survenue.",
                        "error"
                    );
                }
            } catch (error) {
                Swal.fire("Erreur", "Erreur inattendue.", "error");
            }
        });
    });
}

/**
 * @typedef {Object} Abonnement
 * @property {string} type - Type of subscription (e.g., "Standard", "Premium").
 * @property {number} tarif - Price of the subscription in euros.
 * @property {string} stripe_price_id - Stripe price ID for the subscription.
 * @property {string[]} [description] - Optional description lines for the subscription.
 */
document.addEventListener("DOMContentLoaded", function () {
    initHome();
    attachSubscribeListeners();
});
