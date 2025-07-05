/**
 * @module subscription
 */

import { formatDate } from "../../utils/utils.js";

import {
    createSubscriptionCard,
    createSubscriptionSkeleton,
} from "./block-components.js";

/**
 * @typedef {Object} Abonnement
 * @property {string} type
 * @property {number} tarif
 * @property {string} stripe_price_id
 * @property {string[]} [description]
 *
 * @typedef {Object} Payment
 * @property {string} id
 * @property {string|number|Date} paid_at
 * @property {"paid"|"failed"} status
 * @property {number} somme
 * @property {"eur"} monnaie
 * @property {string} hosted_invoice_url
 */
let usersTable, projectsTable;

/**
 * Launch subscription dashboard view.
 * @export
 * @returns {void}
 */
export function initDashboard() {
    $("#header_item_account").addClass("fw-semibold");
    $("#header_item_account").removeClass("text-muted");
    $("#header_item_account").addClass("text-primary");
    initSubscription();
    initTarifSwitch();
    initDataTables();
    applyListeners();
}

/* ---------- DataTables ---------- */
function initDataTables() {
    initProjectsList();
}

/* ---------- Toggle pricing (monthly / annual) ---------- */
function initTarifSwitch() {
    const switchBtn = document.getElementById("tarifSwitch");
    const container = document.getElementById("tarifCards");

    if (!switchBtn || !container) return;

    switchBtn.addEventListener("change", async function () {
        const periode = this.checked ? "annuel" : "mensuel";

        try {
            const response = await fetch(`/abonnements?periode=${periode}`);
            const data = await response.json();

            container.innerHTML = ""; // Clear cards

            data.sort((a, b) => a.tarif - b.tarif).forEach((abonnement) => {
                const ul = (abonnement.description || [])
                    .map((line) => `<li>${line}</li>`)
                    .join("");

                const html = `
                <div class="col-12 col-md-6">
                    <div class="card d-flex flex-column w-100">
                        <div class="card-body d-flex flex-column">
                            <h2 class="card-title">${abonnement["type"]}</h2>
                            <div class="price w-100 text-center">
                                <h5>${abonnement["tarif"]}€</h5>
                            </div>
                            <div class="option flex-grow-1">
                                <ul>${ul}</ul>
                            </div>
                            <a href="#" class="mt-auto btn btn-primary btn-subscribe" data-price-id="${abonnement["stripe_price_id"]}">
                                Choisir
                            </a>
                        </div>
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

/* ---------- Subscribe buttons ---------- */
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

/* ---------- Current subscription card ---------- */
function initSubscription() {
    const container = document.querySelector("#subscription_container");
    if (container) {
        container.appendChild(createSubscriptionSkeleton());
    
        $.ajax({
            url: "/api/utilisateurs/current-subscription",
            type: "GET",
        })
            .then((data) => {
                container.innerHTML = "";
                container.appendChild(createSubscriptionCard(data));
            })
            .catch((err) => {
                container.innerHTML = "";
                container.appendChild(
                    createSubscriptionSkeleton(
                        "Erreur lors du chargement de l'abonnement courant"
                    )
                );
            });
    }
}

/* ---------- Payment history table ---------- */
function initProjectsList() {
    projectsTable = $("#payments_list").DataTable({
        createdRow: function (row, data, dataIndex) {
            $(row).addClass("align-middle");
        },
        headerCallback: function (thead) {
            $(thead).addClass("table-light");
        },
        ajax: {
            url: `/api/paiement`,
            type: "GET",
            dataSrc: "",
        },
        responsive: true,
        lengthChange: false,
        pagingType: "simple_numbers",
        language: {
            url: "/translations/datatable/fr-FR.json",
        },
        /**
         * @type {Array}
         */
        columns: [
            {
                data: "paid_at",
                title: "Date",
                /** @param {string|number|Date} data */
                render: function (data) {
                    return `${formatDate(data)}`;
                },
            },
            {
                data: "status",
                title: "Statut",
                /** @param {"paid"|"failed"} data */
                render: function (data) {
                    return data === "paid"
                        ? '<span class="badge bg-success">Payé</span>'
                        : '<span class="badge bg-warning">Paiement échoué</span>';
                },
            },
            {
                data: "somme",
                title: "Prix",
                /** @param {number} data @param {string} _type @param {Payment} row */
                render: function (data, type, row) {
                    let devise;
                    switch (row.monnaie) {
                        case "eur":
                            devise = "€";
                            break;
                    }
                    return `${data / 100} ${devise}`;
                },
            },
            {
                data: "hosted_invoice_url",
                title: "Reçu",
                /** @param {string} data */
                render: function (data) {
                    return `<a href="${data}">Lien vers le reçu</a>`;
                },
            },
        ],
        rowCallback: function (row, data) {
            $(row).css("cursor", "pointer");
            $(row).data("id", data.id);
        },
    });
}

/* ---------- Other listeners ---------- */
function applyListeners() {
    attachSubscribeListeners();

    $(document).on("click", "#btn-delete-subscription", function () {
        Swal.fire({
            title: "Résilier votre abonnement ?",
            text: "Cette action est irréversible.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#6c757d",
            confirmButtonText: "Oui, résilier",
            cancelButtonText: "Annuler",
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/unsubscribe`,
                    type: "POST",
                }).then((data) => {
                    window.location.href = "/dashboard";
                });
            }
        });
    });
}

/* ---------- Auto-init ---------- */
document.addEventListener("DOMContentLoaded", function () {
    initDashboard();
});
