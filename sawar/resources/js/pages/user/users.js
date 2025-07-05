/**
 * @module users
 */
import "../../app.js";

import { modalAddUserForm } from "./block-components.js";

/**
 * @typedef {Object} User
 * @property {string} id
 * @property {string} nom
 * @property {string} prenom
 * @property {string} email
 * @property {"admin"|"manager"|"technicien"} role
 * @property {boolean} est_verifie
 */

let usersTable;
let formId;
let idsTodelete = [];

/**
 * Initialise la page utilisateurs.
 *
 * @function initUsers
 * @export
 * @returns {void}
 */
export function initUsers() {
    $("#header_item_home").addClass("fw-semibold");
    $("#header_item_home").removeClass("text-muted");
    $("#sidebar_item_users").addClass("bg-primary");
    $("#sidebar_item_users").addClass("rounded");
    $("#sidebar_item_users").addClass("text-white");

    initDataTables();
    applyListeners();
}

/* ---------- DataTables ---------- */
function initDataTables() {
    initUsersList();
}

/**
 * Crée la DataTable des utilisateurs.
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
            data: { all: true },
        },
        responsive: true,
        lengthChange: false,
        pagingType: "simple_numbers",
        language: {
            url: "translations/datatable/fr-FR.json",
        },
        /**
         * @type {Array}
         */
        columns: [
            {
                data: null,
                title: `<input type="checkbox" id="all-users-checkbox" class="mx-4"/>`,
                visible: CAN_DELETE,
                orderable: false,
                render: function (data) {
                    return `<input type="checkbox" class="mx-4 user-checkbox"/>`;
                },
            },
            {
                data: null,
                title: "Utilisateurs",
                render: function (data) {
                    return `
                    <div class="d-flex align-items-center">
                        <div class="me-4">
                            <img src="${data.url_image}" class="rounded-circle" alt="Logo" style="width: 45px; height: 45px;">
                        </div>
                        <div class="d-flex flex-column">
                            ${data.email}
                            <div class="fw-semibold">${data.nom} ${data.prenom}</div>
                        </div>
                    </div>`;
                },
            },
            {
                data: "role",
                title: "Role",
                render: function (data) {
                    const formatedData =
                        String(data).charAt(0).toUpperCase() +
                        String(data).slice(1);
                    return `<span class="badge bg-primary">${formatedData}</span>`;
                },
            },
            {
                data: "est_actif",
                title: "Statut",
                render: function (data) {
                    console.log(data);
                    return data
                        ? '<span class="badge bg-success">Actif</span>'
                        : '<span class="badge bg-danger">Inactif</span>';
                },
            },
            {
                data: null,
                title: "Actions",
                visible: CAN_DELETE,
                render: () => {
                    return `<button class="btn btn-danger btn-sm delete-user">
                            <i class="fas fa-trash"></i>
                        </button>`;
                },
            },
        ],
        /** @param {HTMLElement} row @param {User} data */
        rowCallback: function (row, data) {
            $(row).attr("data-id", data.id);
        },
    });
}

/* ---------- Event listeners ---------- */
function applyListeners() {
    /* Suppression individuelle */
    $(document).on("click", ".delete-user", function () {
        const id = $(this).closest("tr").data("id");

        Swal.fire({
            title: "Supprimer cet utilisateur ?",
            text: "Cette action est irréversible.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#6c757d",
            confirmButtonText: "Oui, supprimer",
            cancelButtonText: "Annuler",
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `api/utilisateurs/${id}`,
                    type: "DELETE",
                }).then((data) => {
                    usersTable.ajax.reload(null, false);
                    Swal.fire("Supprimé !", "Utilisateur supprimé.", "success");
                });
            }
        });
    });

    $(document).on("click", ".clickable-user-row", function (e) {
        if ($(e.target).is('input[type="checkbox"]')) return;

        const id = $(this).attr("data-id");
        window.location.href = `/utilisateur/${id}`;
    });

    $("#new-user-modal-opener").on("click", function () {
        const modalBody = $(modal).find(".modal-body");
        const modalTitle = $(modal).find(".modal-title");
        modalTitle.text("Créer un utilisateur");
        modalBody.html(modalAddUserForm());

        $.ajax({
            url: "/api/roles",
            type: "GET",
        }).then((roles) => {
            const $select = $("#select-role");
            roles.data.forEach((role) => {
                if (role.intitule != "chargé daffaire") {
                    $select.append(new Option(role.intitule, role.id));
                }
            });
        });
    });

    /* Suppression multiple */
    $(document).on("click", ".delete-user", function (e) {
        e.stopPropagation();
    });

    /* Submit création utilisateur */
    $(document).on("submit", "#addUserForm", function (e) {
        e.preventDefault();

        const form = $(this)[0];
        const formData = new FormData(form);

        $.ajax({
            url: "/api/utilisateurs/send-password-setup-link",
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,
        })
            .then((data) => {
                $("#btn-close-modal").trigger("click");
                Swal.fire("Succès", "Utilisateur créé avec succès.", "success");
                usersTable.ajax.reload(null, false);
            })
            .catch((xhr) => {
                Swal.fire(
                    "Erreur",
                    xhr.responseJSON?.message || "Erreur inconnue.",
                    "error"
                );
            });
    });

    /* Submit édition utilisateur */
    $(document).on("submit", "#editUserForm", function (e) {
        e.preventDefault();

        const form = $(this)[0];
        const formData = new FormData(form);

        formData.append("_method", "PUT");

        $.ajax({
            url: `/api/utilisateurs/${formId}`,
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,
        })
            .then(() => {
                $("#btn-close-modal").trigger("click");
                Swal.fire("Succès", "Utilisé modifié avec succès.", "success");
                usersTable.ajax.reload(null, false);
            })
            .catch((xhr) => {
                Swal.fire(
                    "Erreur",
                    xhr.responseJSON?.message || "Erreur inconnue.",
                    "error"
                );
            });
    });

    $(document).on("change", "#all-users-checkbox", function () {
        const isChecked = $(this).is(":checked");
        $(".user-checkbox").prop("checked", isChecked);
    });

    $(document).on("click", "#all-users-delete", function () {
        Swal.fire({
            title: "Supprimer la sélection ?",
            text: "Cette action est irréversible.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#6c757d",
            confirmButtonText: "Oui, supprimer",
            cancelButtonText: "Annuler",
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    contentType: "application/json",
                    url: `api/utilisateurs`,
                    data: JSON.stringify(idsTodelete),
                    type: "DELETE",
                }).then((data) => {
                    $("#all-users-delete").hide();
                    usersTable.ajax.reload(null, false);
                    Swal.fire("Supprimé !", "Selection supprimée.", "success");
                });
            }
        });
    });

    $(document).on("change", ".user-checkbox", function () {
        idsTodelete = [];

        if ($(".user-checkbox:checked").length > 0) {
            $(".user-checkbox:checked").each(function () {
                const id = $(this).closest("tr").data("id");
                idsTodelete.push(id);
            });

            $("#all-users-delete").show();
        } else {
            $("#all-users-delete").hide();
        }
    });
}

/* ---------- Auto-init ---------- */
document.addEventListener("DOMContentLoaded", function () {
    initUsers();
});
