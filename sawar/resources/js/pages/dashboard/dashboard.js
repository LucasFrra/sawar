import "datatables.net-bs5";
import Chart from 'chart.js/auto';
import Swal from "sweetalert2";

import { createSubscriptionCard, createSubscriptionSkeleton } from './block-components.js';

let usersTable, projectsTable;

export function initDashboard() {
    $('#header_item_home').addClass('fw-semibold');
    $('#header_item_home').removeClass('text-muted');
    $('#sidebar_item_dashboard').addClass('bg-primary');
    $('#sidebar_item_dashboard').addClass('rounded');
    $('#sidebar_item_dashboard').addClass('text-white');
    initSubscription();
    initDataTables();
    applyListeners();
}

function initDataTables() {
    initUsersList();
    initProjectsList();
}

function initSubscription() {
    const container = document.querySelector("#subscription_container");
    container.appendChild(createSubscriptionSkeleton());

    $.ajax({
        url:"api/utilisateurs/current-subscription",
        type: "GET"
    })
    .then(data => {
        // alert(JSON.stringify(data))
        container.innerHTML = '';
        container.appendChild(createSubscriptionCard(data));
    }).catch(err => {
        // alert(JSON.stringify(err))
        container.innerHTML = '';
        container.appendChild(createSubscriptionSkeleton("Erreur lors du chargement de l'abonnement courant"));
    })
}

function initUsersList() {
    usersTable = $('#users_list').DataTable({
        createdRow: function (row, data, dataIndex) {
        $(row).addClass('align-middle');
        },
        headerCallback: function(thead) {
        $(thead).addClass('table-light');
        },
        ajax: {
            url: "api/utilisateurs",
            type: "GET",
            dataSrc: ""
        },
        responsive: true,
        lengthChange: false,
        pagingType: 'simple_numbers',
        language: {
            url: 'translations/datatable/fr-FR.json'
        },
        columns: [
            {
                data: null,
                title: "Utilisateurs",
                render: function(data) {
                    return `
                        <div class="d-flex align-items-center">
                            <div class="me-2">
                                <!-- <img src="${data.url_image}"> -->
                                <i class="bi bi-person-circle fs-3 text-secondary"></i>
                            </div>
                            <div>
                                <div class="fw-bold">${data.nom} ${data.prenom}</div>
                            </div>
                        </div>`;
                }
            }
        ]
    });
}

function initProjectsList() {
    projectsTable = $('#projects_list').DataTable({
        createdRow: function (row, data, dataIndex) {
        $(row).addClass('align-middle');
        },
        headerCallback: function(thead) {
        $(thead).addClass('table-light');
        },
        ajax: {
            url: "api/projets",
            type: "GET",
            dataSrc: ""
        },
        responsive: true,
        lengthChange: false,
        pagingType: 'simple_numbers',
        language: {
            url: 'translations/datatable/fr-FR.json'
        },
        columns: [
            { data: "nom", title: "Nom" },
            { data: "description", title: "Description" },
            {
                data: "est_actif",
                title: "Statut",
                render: function(data) {
                    return data ?
                        `<span class="badge bg-warning">En cours</span>`
                        :
                        `<span class="badge bg-success">Terminé</span>`;
                }
            },
            {
                data: "id",
                title: "Actions",
                render: function(data) {
                    return `
                        <button class="btn btn-primary btn-sm see-project" data-id="${data}">
                            <i class="fas fa-eye"></i> Voir
                        </button>`;
                }
            }
        ]
    });
}

/**
 * Applique tous les écouteurs d'événements sur les boutons
 */
function applyListeners() {

}

document.addEventListener("DOMContentLoaded", function () {
    initDashboard();
});
