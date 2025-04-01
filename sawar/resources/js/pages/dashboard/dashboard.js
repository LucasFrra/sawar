import "datatables.net-bs5";
import Chart from 'chart.js/auto';
import Swal from "sweetalert2";

import { createSubscriptionCard, createSubscriptionSkeleton } from './block-components.js';

let table;

export function initDashboard() {
    initSubscription();
    initDataTables();
    // applyListeners();
}

function initDataTables() {
    initUsersList();
    initProjectsList();
}

function initSubscription() {
    const container = document.querySelector("#subscription_container");
    container.appendChild(createSubscriptionSkeleton());

    $.ajax({
        url:"utilisateurs/current-subscription",
        type: "GET"
    })
    .then(data => {
        alert(JSON.stringify(data));
        container.innerHTML = '';
        container.appendChild(createSubscriptionCard(data));
    }).catch(err => {
        container.innerHTML = '';
        container.appendChild(createSubscriptionSkeleton("Erreur lors du chargement de l'abonnement courant"));
        alert(JSON.stringify(err));
    })
}

function initUsersList() {
    table = $('#users_list').DataTable({
        ajax: {
            url: "utilisateurs",
            type: "GET",
            dataSrc: ""
        },
        lengthChange: false,
        language: {
            url: 'translations/datatable/fr-FR.json'
        },
        columns: [
            { data: "nom", title: "Nom" },
            { data: "prenom", title: "Prénom" },
            { data: "email", title: "Mail" },
            {
                data: "id",
                title: "Actions",
                render: function(data) {
                    return `
                        <button class="btn btn-danger btn-sm delete-user" data-id="${data}">
                            <i class="fas fa-trash"></i> Supprimer
                        </button>`;
                }
            }
        ]
    });
}

function initProjectsList() {
    table = $('#projects_list').DataTable({
        ajax: {
            url: "projets",
            type: "GET",
            dataSrc: ""
        },
        lengthChange: false,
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
    var modalToggle = document.getElementById('add-user-btn') // relatedTarget

    // Soumission du formulaire d'ajout d'utilisateur
    $('#user-form').on('submit', function(event) {
        event.preventDefault();
        let user = {
            nom: $('#utilisateur-nom').val(),
            prenom: $('#utilisateur-prenom').val(),
            email: $('#utilisateur-email').val()
        };

        addUser(user);
    });

    // Suppression d'un utilisateur
    $('#dataTable tbody').on('click', '.delete-user', function() {
        let userId = $(this).data('id');
        deleteUser(userId);
    });

    // Test SweetAlert
    $('#alert-btn').on('click', function() {
        Swal.fire('Démo', 'Cette alerte est un test', 'info');
    });
}

function addUser(user) {
    $.ajax({
        url: "users",
        type: "POST",
        contentType: "application/json",
        data: JSON.stringify(user),
        success: function(response) {
            Swal.fire("Ajouté!", "L'utilisateur a été ajouté.", "success");
            table.ajax.reload();
        },
        error: function() {
            Swal.fire("Erreur", "Impossible d'ajouter l'utilisateur.", "error");
        }
    });
}

function deleteUser(userId) {
    Swal.fire({
        title: "Supprimer cet utilisateur ?",
        text: "Cette action est irréversible.",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Oui, supprimer",
        cancelButtonText: "Annuler"
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: `users/${userId}`,
                type: "DELETE",
                success: function() {
                    Swal.fire("Supprimé!", "L'utilisateur a été supprimé.", "success");
                    table.ajax.reload();
                },
                error: function() {
                    Swal.fire("Erreur", "Impossible de supprimer l'utilisateur.", "error");
                }
            });
        }
    });
}

document.addEventListener("DOMContentLoaded", function () {
    initDashboard();
});
