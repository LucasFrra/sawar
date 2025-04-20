import "datatables.net-bs5";

import Swal from "sweetalert2";

import { createSubscriptionCard, createSubscriptionSkeleton } from './block-components.js';

let projectsTable;

export function initProject() {
    $('#header_item_home').addClass('fw-semibold');
    $('#header_item_home').removeClass('text-muted');
    $('#sidebar_item_projects').addClass('bg-primary');
    $('#sidebar_item_projects').addClass('rounded');
    $('#sidebar_item_projects').addClass('text-white');
    $('#count_projects').addClass('text-white');
    $('#count_projects').removeClass('text-muted');
    initDataTables();
    applyListeners();
}

function initDataTables() {
    initProjectsList();
}

function initProjectsList() {
    projectsTable = $('#projects_list').DataTable({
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
            { data: "count_files", title: "Fichiers" },
            { data: "count_users", title: "Utilisateurs" },
            {
                data: "date",
                title: "Date",
                render: function(data) {
                    return `${formatDate(data)}`;
                }
            },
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
                            <button class="btn btn-success btn-sm see-project" data-id="${data}">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-secondary btn-sm see-project" data-id="${data}">
                                <i class="fas fa-pen-to-square"></i>
                            </button>
                            <button class="btn btn-danger btn-sm delete-project" data-id="${data}">
                                <i class="fas fa-trash"></i>
                            </button>
                        `;
                }
            }
        ]
    });
}
const formatDate = (date) => {
    const d = new Date(date);
    const day = String(d.getDate()).padStart(2, '0');
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const year = d.getFullYear();
    return `${day}/${month}/${year}`;
};

function applyListeners() {
    $(document).on('click', '.see-project', function () {
        const id = $(this).data('id');

        $.ajax({
            url: `api/projets/${id}`,
            type: "GET",
        }).then((data) => {
            console.log(data);
        });
    });

    $(document).on('click', '.delete-project', function () {
        const id = $(this).data('id');

        Swal.fire({
            title: 'Supprimer ce projet ?',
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
                    url: `api/projets/${id}`,
                    type: "DELETE",
                }).then(() => {
                    projectsTable.ajax.reload(null, false); // refresh table
                    Swal.fire('Supprimé !', 'Le projet a été supprimé.', 'success');
                });
            }
        });
    });
}


document.addEventListener("DOMContentLoaded", function () {
    initProject();
});
