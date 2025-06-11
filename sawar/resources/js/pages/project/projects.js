import '../../app.js';

import { formatDate } from '../../utils/utils.js';
import { modalAddProjectForm, modalEditProjectForm } from "./block-components.js"

let projectsTable;
let formId;

export function initProjects() {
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
            url: '/translations/datatable/fr-FR.json'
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
                render: function(data, type, row) {
                    return row.est_actif ?
                        `
                        <button class="btn btn-secondary btn-sm edit-project" data-bs-toggle="modal" data-bs-target="#modal" data-id="${row.id}">
                            <i class="fas fa-pen-to-square"></i>
                        </button>
                        <button class="btn btn-danger btn-sm delete-project" data-id="${row.id}">
                            <i class="fas fa-trash"></i>
                        </button>
                        `
                        :
                        `<i class="bi bi-ban text-muted"></i>`;
                }
            }
        ],
        rowCallback: function(row, data) {
            if(data.est_actif) {
                $(row).addClass('clickable-project-row');
                $(row).css('cursor', 'pointer');
                $(row).attr('data-id', data.id);    
            }
            else {
                $(row).addClass('table-secondary');
                $(row).css('opacity', '0.6');
            }
        }
    });
}

function applyListeners() {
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
                }).then((data) => {
                    $('#count_projects').html(`(${data.count_projects} en cours)`);
                    projectsTable.ajax.reload(null, false); // refresh table
                    Swal.fire('Supprimé !', 'Le projet a été supprimé.', 'success');
                });
            }
        });
    });

    $(document).on('click', '.clickable-project-row', function () {
        const id = $(this).attr('data-id');
        window.location.href = `/projets/${id}`;
    });

    $('#new-project-modal-opener').on('click', function () {
        const modalBody = $(modal).find('.modal-body');
        const modalTitle = $(modal).find('.modal-title');
        modalTitle.text("Ajouter un projet");
        modalBody.html(modalAddProjectForm());

        $.ajax({
            url: '/api/utilisateurs',
            type: 'GET'
        }).then(users => {
            const $select = $('#select-manager');
            users.forEach(user => {
                $select.append(new Option(`${user.prenom} ${user.nom}`, user.id));
            });
        
            // Init Select2
            $select.select2({
                placeholder: 'Choisir un manager',
                width: '100%'
            });
        });
        

    //     $('#select-managers').select2({
    //         ajax: {
    //             url: '/api/utilisateurs',
    //             type: 'GET',
    //             dataType: 'json'
    //         }
    //     });
    });    

    $(document).on('click', '.edit-project', function () {
        formId = $(this).data('id');
        $.ajax({
            url: `api/projets/${formId}`,
            type: "GET",
        }).then((data) => {
            const modal = $('#modal');
            modal.find('.modal-title').text('Modifier le projet');
            modal.find('.modal-body').html(modalEditProjectForm(data));
    
            $.ajax({
                url: `/api/utilisateurs/project/${formId}`,
                type: 'GET'
            }).then(users => {
                const $select = $('#select-manager');
                users.forEach(user => {
                    const option = new Option(`${user.prenom} ${user.nom}`, user.id, false, user.id === data.manager);
                    $select.append(option);
                });
    
                // Init Select2
                $select.select2({
                    placeholder: 'Choisir un manager',
                    width: '100%'
                });
            });
        });
    });
    

    $(document).on('click', '.edit-project, .delete-project', function (e) {
        e.stopPropagation();
    });

    $(document).on('submit', '#addProjectForm', function (e) {
        e.preventDefault();
    
        const form = $(this)[0];
        const formData = new FormData(form);
    
        $.ajax({
            url: '/api/projets',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false
        }).then((data) => {
            $('#count_projects').html(`(${data.count_projects} en cours)`);
            $("#btn-close-modal").trigger("click");
            Swal.fire('Succès', 'Projet ajouté avec succès.', 'success');
            projectsTable.ajax.reload(null, false);
        }).catch((xhr) => {
            Swal.fire('Erreur', xhr.responseJSON?.message || 'Erreur inconnue.', 'error');
        });
    });

    $(document).on('submit', '#editProjectForm', function (e) {
        e.preventDefault();
    
        const form = $(this)[0];
        const formData = new FormData(form);

        formData.append('_method', 'PUT');

        $.ajax({
            url: `/api/projets/${formId}`,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false
        }).then(() => {
            $("#btn-close-modal").trigger("click");
            Swal.fire('Succès', 'Projet modifié avec succès.', 'success');
            projectsTable.ajax.reload(null, false);
        }).catch((xhr) => {
            Swal.fire('Erreur', xhr.responseJSON?.message || 'Erreur inconnue.', 'error');
        });
    });
    
}


document.addEventListener("DOMContentLoaded", function () {
    initProjects();
});
