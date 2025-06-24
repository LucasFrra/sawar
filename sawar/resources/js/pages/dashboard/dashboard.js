import Chart from 'chart.js/auto';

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
        url:"/api/utilisateurs/current-subscription",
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
            url: "/api/utilisateurs",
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
                        <div class="mx-4">
                            <i class="bi bi-person-circle fs-3 text-secondary"></i>
                        </div>
                        <div class="d-flex flex-column">
                            ${data.email}
                            <div class="fw-semibold">${data.nom} ${data.prenom}</div>
                        </div>
                    </div>`;
                }
            }
        ],
        rowCallback: function(row, data) {
            $(row).addClass('clickable-user-row');
            $(row).css('cursor', 'pointer');
            $(row).attr('data-id', data.id);
        }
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
            url: "/api/projets/active",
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
            }
        ],
        rowCallback: function(row, data) {
            $(row).addClass('clickable-project-row');
            $(row).css('cursor', 'pointer');
            $(row).data('id', data.id);
        }
    });
}

/**
 * Applique tous les écouteurs d'événements sur les boutons
 */
function applyListeners() {
    $(document).on('click', '.clickable-project-row', function () {
        const id = $(this).data('id');
        window.location.href = `/projets/${id}`;
    });

    $(document).on('click', '.clickable-user-row', function () {
        const id = $(this).data('id');
        window.location.href = `/utilisateurs/${id}`;
    });
}

document.addEventListener("DOMContentLoaded", function () {
    initDashboard();
});
