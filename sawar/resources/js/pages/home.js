import "datatables.net-bs5";
import Chart from 'chart.js/auto';
import Swal from "sweetalert2";

let table;

export function initHome() {
    initDataTable();
    initChart();
    applyListeners();
}

function initDataTable() {
    table = $('#dataTable').DataTable({
        ajax: {
            url: "users", // Remplace par ton endpoint Laravel
            type: "GET",
            dataSrc: ""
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

function initChart() {
    let ctx = document.getElementById('myChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Jan', 'Fév', 'Mar', 'Avr', 'Mai'],
            datasets: [{
                label: 'Visiteurs',
                data: [10, 20, 15, 25, 30],
                backgroundColor: 'rgba(54, 162, 235, 0.6)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
        }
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
