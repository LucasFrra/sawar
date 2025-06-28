/**
 * @module dashboard
 */

import Chart from "chart.js/auto";

import {
    createSubscriptionCard,
    createSubscriptionSkeleton,
} from "./block-components.js";

let usersTable, projectsTable;

/**
 * Dashboard entry-point.
 * Highlights nav items, loads subscription, tables and event listeners.
 *
 * @function initDashboard
 * @export
 * @returns {void}
 */
export function initDashboard() {
    $("#header_item_home").addClass("fw-semibold");
    $("#header_item_home").removeClass("text-muted");
    $("#sidebar_item_dashboard").addClass("bg-primary");
    $("#sidebar_item_dashboard").addClass("rounded");
    $("#sidebar_item_dashboard").addClass("text-white");
    initSubscription();
    initDataTables();
    applyListeners();
}

/**
 * Build DataTables instances (users & projects).
 *
 * @function initDataTables
 * @private
 * @returns {void}
 */
function initDataTables() {
    initUsersList();
    initProjectsList();
}

/**
 * Fetch current subscription and render card.
 *
 * @function initSubscription
 * @private
 * @returns {void}
 */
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

/**
 * Initialise users list DataTable.
 *
 * @function initUsersList
 * @private
 * @returns {void}
 */
function initUsersList() {
    usersTable = $("#users_list").DataTable({
        createdRow: function (row, data, dataIndex) {
            $(row).addClass("align-middle");
        },
        headerCallback: function (thead) {
            $(thead).addClass("table-light");
        },
        ajax: {
            url: "/api/utilisateurs",
            type: "GET",
            dataSrc: "",
        },
        responsive: true,
        lengthChange: false,
        pagingType: "simple_numbers",
        language: {
            url: "translations/datatable/fr-FR.json",
        },
        columns: [
            {
                data: null,
                title: "Utilisateurs",
                /**
                 * @param {User} data
                 * @returns {string}
                 */
                render: function (data) {
                    return `
                    <div class="d-flex align-items-center">
                        <div class="mx-4">
                            <img src="${data.url_image}" class="rounded-circle" alt="Logo" style="width: 45px; height: 45px;">
                        </div>
                        <div class="d-flex flex-column">
                            ${data.email}
                            <div class="fw-semibold">${data.nom} ${data.prenom}</div>
                        </div>
                    </div>`;
                },
            },
        ],
        /**
         * @param {HTMLElement} row
         * @param {User} data
         */
        rowCallback: function (row, data) {
            $(row).attr("data-id", data.id);
        },
    });
}

/**
 * Initialise projects list DataTable.
 *
 * @function initProjectsList
 * @private
 * @returns {void}
 */
function initProjectsList() {
    projectsTable = $("#projects_list").DataTable({
        createdRow: function (row, data, dataIndex) {
            $(row).addClass("align-middle");
        },
        headerCallback: function (thead) {
            $(thead).addClass("table-light");
        },
        ajax: {
            url: "/api/projets/active",
            type: "GET",
            dataSrc: "",
        },
        responsive: true,
        lengthChange: false,
        pagingType: "simple_numbers",
        language: {
            url: "translations/datatable/fr-FR.json",
        },
        columns: [
            { data: "nom", title: "Nom" },
            { data: "description", title: "Description" },
            {
                data: "est_actif",
                title: "Statut",
                /**
                 * @param {boolean} data
                 * @returns {string}
                 */
                render: function (data) {
                    return data
                        ? `<span class="badge bg-warning">En cours</span>`
                        : `<span class="badge bg-success">Terminé</span>`;
                },
            },
        ],
        /**
         * @param {HTMLElement} row
         * @param {Project} data
         */
        rowCallback: function (row, data) {
            $(row).addClass("clickable-project-row");
            $(row).css("cursor", "pointer");
            $(row).data("id", data.id);
        },
    });
}

/**
 * Attach global click listener for project rows.
 *
 * @function applyListeners
 * @private
 * @returns {void}
 */
function applyListeners() {
    $(document).on("click", ".clickable-project-row", function () {
        const id = $(this).data("id");
        window.location.href = `/projets/${id}`;
    });
}

/**
 * @typedef {Object} User
 * @property {string} id
 * @property {string} nom
 * @property {string} prenom
 * @property {string} email
 */

/**
 * @typedef {Object} Project
 * @property {string} id
 * @property {string} nom
 * @property {string} description
 * @property {boolean} est_actif
 */

document.addEventListener("DOMContentLoaded", function () {
    initDashboard();
});
