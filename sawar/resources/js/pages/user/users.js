import '../../app.js';

import { modalAddUserForm } from "./block-components.js"

let usersTable;
let formId;
let idsTodelete = [];

export function initUsers() {
    $('#header_item_home').addClass('fw-semibold');
    $('#header_item_home').removeClass('text-muted');
    $('#sidebar_item_users').addClass('bg-primary');
    $('#sidebar_item_users').addClass('rounded');
    $('#sidebar_item_users').addClass('text-white');
    $('#all-users-delete').hide();

    initDataTables();
    applyListeners();
}

function initDataTables() {
    initUsersList();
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
                title: `<input type="checkbox" id="all-users-checkbox" class="mx-4"/>`,
                orderable: false,
                render: function(data) {
                    return `<input type="checkbox" class="mx-4 user-checkbox"/>`;
                }
            }, {
                data: null,
                title: "Utilisateurs",
                render: function(data) {
                    return `
                    <div class="d-flex align-items-center">
                        <div class="me-4">
                            <i class="bi bi-person-circle fs-3 text-secondary"></i>
                        </div>
                        <div class="d-flex flex-column">
                            ${data.email}
                            <div class="fw-semibold">${data.nom} ${data.prenom}</div>
                        </div>
                    </div>`;
                }
            }, {
                data: "role",
                title: "Role",
                render: function(data) {
                    return `${data}`;
                }

            }, {
                data: "est_verifie",
                title: "Statut",
                render: function(data) {
                    const message = data ? 'actif' : 'inactif'
                    return message;
                }
            }, {
                data: null,
                title: "Actions",
                render: () => {
                    return `
                        <button class="btn btn-warning btn-sm edit-request-user">
                            <i class="bi bi-pencil-square"></i>
                        </button>
                        <button class="btn btn-danger btn-sm delete-user">
                            <i class="fas fa-trash"></i>
                        </button>`;
                } 
            }
        ],
        rowCallback: function(row, data) {
            // $(row).addClass('clickable-user-row');
            // $(row).css('cursor', 'pointer');
            $(row).attr('data-id', data.id);
        }
    });
}

function applyListeners() {
    $(document).on('click', '.delete-user', function () {
        const id = $(this).data('id');

        Swal.fire({
            title: 'Supprimer cet utilisateur ?',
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
                    url: `api/utilisateurs/${id}`,
                    type: "DELETE",
                }).then((data) => {
                    usersTable.ajax.reload(null, false);
                    Swal.fire('Supprimé !', 'Utilisateur supprimé.', 'success');
                });
            }
        });
    });

    $(document).on('click', '.clickable-user-row', function (e) {
        if ($(e.target).is('input[type="checkbox"]')) return;

        const id = $(this).attr('data-id');
        window.location.href = `/utilisateur/${id}`;
    });

    $('#new-user-modal-opener').on('click', function () {
        const modalBody = $(modal).find('.modal-body');
        const modalTitle = $(modal).find('.modal-title');
        modalTitle.text("Créer un utilisateur");
        modalBody.html(modalAddUserForm());

        $.ajax({
            url: '/api/roles',
            type: 'GET'
        }).then(roles => {
            const $select = $('#select-role');
            roles.data.forEach(role => {
                if (role.intitule != "chargé daffaire") {
                    $select.append(new Option(role.intitule, role.id));
                }
            });
        
            // Init Select2
            // $select.select2({
            //     placeholder: 'Choisir un manager',
            //     width: '100%'
            // });
        });
    });    

    $(document).on('click', '.edit-request-user', function () {
        formId = $(this).data('id');
         Swal.fire({
            title: 'Envoyer une requête de modification à cet utilisateur ?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Oui',
            cancelButtonText: 'Annuler'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire('Requête envoyée !', 'Un mail a été envoyé.', 'success');
            }
        });
    });

    $(document).on('click', '.edit-request-user, .delete-user', function (e) {
        e.stopPropagation();
    });

    $(document).on('submit', '#addUserForm', function (e) {
        e.preventDefault();
    
        const form = $(this)[0];
        const formData = new FormData(form);
    
        $.ajax({
            url: '/api/utilisateurs',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false
        }).then((data) => {
            $("#btn-close-modal").trigger("click");
            Swal.fire('Succès', 'Utilisateur créé avec succès.', 'success');
            usersTable.ajax.reload(null, false);
        }).catch((xhr) => {
            Swal.fire('Erreur', xhr.responseJSON?.message || 'Erreur inconnue.', 'error');
        });
    });

    $(document).on('submit', '#editUserForm', function (e) {
        e.preventDefault();
    
        const form = $(this)[0];
        const formData = new FormData(form);

        formData.append('_method', 'PUT');

        $.ajax({
            url: `/api/utilisateurs/${formId}`,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false
        }).then(() => {
            $("#btn-close-modal").trigger("click");
            Swal.fire('Succès', 'Utilisé modifié avec succès.', 'success');
            usersTable.ajax.reload(null, false);
        }).catch((xhr) => {
            Swal.fire('Erreur', xhr.responseJSON?.message || 'Erreur inconnue.', 'error');
        });
    });

    $(document).on('change', '#all-users-checkbox', function () {
        const isChecked = $(this).is(':checked');
        $('.user-checkbox').prop('checked', isChecked);
    });

    $(document).on('click', '#all-users-delete', function () {
        Swal.fire({
            title: 'Supprimer la sélection ?',
            text: "Cette action est irréversible.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Oui, supprimer',
            cancelButtonText: 'Annuler'
        }).then((result) => {
            console.log("idsTodelete", idsTodelete);
            Swal.fire('Supprimé !', 'Selection supprimée.', 'success');
            
            if (result.isConfirmed) {
                $.ajax({
                    contentType: 'application/json',
                    url: `api/utilisateurs`,
                    data: {ids : idsTodelete},
                    type: "DELETE",
                }).then((data) => {
                    usersTable.ajax.reload(null, false);
                    Swal.fire('Supprimé !', 'Selection supprimée.', 'success');
                });
            }
        });
    });

    // Déclenchement sur changement d'une checkbox utilisateur
    $(document).on('change', '.user-checkbox', function () {
        idsTodelete = [];

        if ($('.user-checkbox:checked').length > 0) {
            $('.user-checkbox:checked').each(function () {
                const id = $(this).closest('tr').data('id');
                idsTodelete.push(id);
            });

            $('#all-users-delete').show();
        } else {
            $('#all-users-delete').hide();
        }
    });
}


document.addEventListener("DOMContentLoaded", function () {
    initUsers();
});
