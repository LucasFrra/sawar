import "datatables.net-bs5";
import Swal from "sweetalert2";
import { createProjectCard, createProjectSkeleton } from './block-components.js';

let projectsTable;
let usersTable;
let CURRENT_PROJECT_ID;
let CURRENT_PROJECT_MANAGER;

/**
 * Initialise la vue projet (UI + chargement des données)
 */
export function initProject() {
    $('#header_item_home').addClass('fw-semibold').removeClass('text-muted');
    $('#sidebar_item_projects').addClass('bg-primary rounded text-white');
    $('#count_projects').addClass('text-white').removeClass('text-muted');

    initCurrentProject().then(() => {
        initDataTables();
        applyListeners();
    });
}

/**
 * Initialise les tableaux (DataTables)
 */
function initDataTables() {
    initUsersList();
    initFilesList();
}

/**
 * Initialise le tableau des utilisateurs associés au projet
 */
function initUsersList() {
    usersTable = $('#users_list').DataTable({
        createdRow: (row) => $(row).addClass('align-middle'),
        headerCallback: (thead) => $(thead).addClass('table-light'),
        ajax: {
            url: `/api/utilisateurs/project/${CURRENT_PROJECT_ID}`,
            type: "GET",
            dataSrc: ""
        },
        responsive: true,
        lengthChange: false,
        pagingType: 'simple_numbers',
        language: { url: '/translations/datatable/fr-FR.json' },
        columns: [
            {
                data: null,
                title: "Utilisateurs",
                render: (data) => `
                    <div class="d-flex align-items-center">
                        <div class="me-2">
                            <i class="bi bi-person-circle fs-3 text-secondary"></i>
                        </div>
                        <div>
                            <div class="fw-bold">${data.nom} ${data.prenom}</div>
                        </div>
                    </div>`
            },
            {
                data: null,
                title: "Role",
                render: (data) =>
                    data.id === CURRENT_PROJECT_MANAGER
                        ? '<span class="badge bg-primary">Manager</span>'
                        : '<span class="badge bg-warning">Technicien</span>'
            }
        ]
    });
}

/**
 * Charge les infos du projet courant et met à jour l'UI
 */
function initCurrentProject() {
    const container = document.querySelector("#current_project_container");
    container.appendChild(createProjectSkeleton());

    return $.ajax({
        url: "/api/projets",
        type: "GET"
    })
    .then(data => {
        if (!data.length) throw new Error("Aucun projet trouvé");

        CURRENT_PROJECT_ID = data[0].id;
        CURRENT_PROJECT_MANAGER = data[0].manager;

        container.innerHTML = '';
        container.appendChild(createProjectCard(data[0]));
    })
    .catch(() => {
        container.innerHTML = '';
        container.appendChild(createProjectSkeleton("Erreur lors du chargement de l'abonnement courant"));
    });
}

/**
 * Initialise le tableau des fichiers du projet
 */
function initFilesList() {
    projectsTable = $('#files_list').DataTable({
        ajax: {
            url: `/api/fichiers/list/${CURRENT_PROJECT_ID}`,
            type: "GET",
            dataSrc: ""
        },
        responsive: true,
        lengthChange: false,
        pagingType: 'simple_numbers',
        language: {
            url: '/translations/datatable/fr-FR.json'
        },
        columns: [
            { data: "nom", title: "Nom" },
            {
                data: "date_creation",
                // data: null,
                title: "Date",
                render: (data) => `${formatDate(data)}`
            },
            {
                data: "id",
                title: "Actions",
                render: (data) => `
                    <button class="btn btn-success btn-sm download-file" data-id="${data}">
                        <i class="fa-solid fa-download"></i>
                    </button>
                    <button class="btn btn-secondary btn-sm edit-file" data-id="${data}">
                        <i class="fas fa-pen-to-square"></i>
                    </button>
                    <button class="btn btn-danger btn-sm delete-file" data-id="${data}">
                        <i class="fas fa-trash"></i>
                    </button>`
            }
        ]
    });
}

/**
 * Formate une date en format DD/MM/YYYY
 */
const formatDate = (date) => {
    const d = new Date(date);
    const day = String(d.getDate()).padStart(2, '0');
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const year = d.getFullYear();
    return `${day}/${month}/${year}`;
};

/**
 * Applique les listeners (clics sur les boutons)
 */
function applyListeners() {
    // Suppression projet
    $(document).on('click', '.delete-file', function () {
        const id = $(this).data('id');

        Swal.fire({
            title: 'Supprimer ce fichier ?',
            text: "Cette action est irréversible.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Oui, supprimer',
            cancelButtonText: 'Annuler'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/api/fichiers/${id}`,
                    type: "DELETE"
                }).then(() => {
                    projectsTable.ajax.reload(null, false);
                    Swal.fire('Supprimé !', 'Le fichier a été supprimé.', 'success');
                });
            }
        });
    });
}

// Lance tout au chargement
document.addEventListener("DOMContentLoaded", initProject);
