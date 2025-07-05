/**
 * @module project
 */

import "../../app.js";

import { formatDate } from "../../utils/utils.js";
import {
    modalAddProjectForm,
    modalEditProjectForm,
} from "./block-components.js";

let projectsTable;
let formId;

/**
 * @typedef {Object} Project
 * @property {string} id
 * @property {string} nom
 * @property {string} description
 * @property {number} count_files
 * @property {number} count_users
 * @property {number|string|Date} date
 * @property {boolean} est_actif
 * @property {string} [manager]
 *
 * @typedef {Object} User
 * @property {string} id
 * @property {string} nom
 * @property {string} prenom
 */

/**
 * Initialize projects page: highlight nav, create table, bind listeners.
 *
 * @function initProjects
 * @export
 * @returns {void}
 */
export function initProjects() {
    $("#header_item_home").addClass("fw-semibold");
    $("#header_item_home").removeClass("text-muted");
    $("#sidebar_item_projects").addClass("bg-primary");
    $("#sidebar_item_projects").addClass("rounded");
    $("#sidebar_item_projects").addClass("text-white");
    $("#count_projects").addClass("text-white");
    $("#count_projects").removeClass("text-muted");
    initDataTables();
    applyListeners();
}

/* ---------- DataTables ---------- */
function initDataTables() {
    initProjectsList();
}

/**
 * Build projects DataTable with Ajax source.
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
            url: "api/projets",
            type: "GET",
            dataSrc: "",
        },
        responsive: true,
        lengthChange: false,
        pagingType: "simple_numbers",
        language: {
            url: "/translations/datatable/fr-FR.json",
        },
        columns: [
            { data: "nom", title: "Nom" },
            { data: "description", title: "Description" },
            { data: "count_files", title: "Fichiers" },
            { data: "count_users", title: "Utilisateurs" },
            {
                data: "date",
                title: "Date",
                /** @param {number|string|Date} data */
                render: function (data) {
                    return `${formatDate(data)}`;
                },
            },
            {
                data: "est_actif",
                title: "Statut",
                /** @param {boolean} data */
                render: function (data) {
                    return data
                        ? `<span class="badge bg-warning">En cours</span>`
                        : `<span class="badge bg-success">Terminé</span>`;
                },
            },
            {
                data: "id",
                title: "Actions",
                /** @param {string} _id @param {string} _type @param {Project} row */
                render: function (data, type, row) {
                    if(row.est_actif) {
                        let buttons = row.is_manager ? `
                        <button class="btn btn-secondary btn-sm edit-project" data-bs-toggle="modal" data-bs-target="#modal" data-id="${row.id}">
                            <i class="fas fa-pen-to-square"></i>
                        </button>
                        <button class="btn btn-danger btn-sm delete-project" data-id="${row.id}">
                            <i class="fas fa-trash"></i>
                        </button>
                        ` : '';
                        return buttons;
                    }
                    return `<i class="bi bi-ban text-muted"></i>`;
                },
            },
        ],
        /** @param {HTMLElement} row @param {Project} data */
        rowCallback: function (row, data) {
            if (data.est_actif) {
                $(row).addClass("clickable-project-row");
                $(row).css("cursor", "pointer");
                $(row).attr("data-id", data.id);
            } else {
                $(row).addClass("table-secondary");
                $(row).css("opacity", "0.6");
            }
        },
    });
}

/* ---------- Events & CRUD ---------- */
function applyListeners() {
    /* Delete project */
    $(document).on("click", ".delete-project", function () {
        const id = $(this).data("id");

        Swal.fire({
            title: "Supprimer ce projet ?",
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
                    url: `api/projets/${id}`,
                    type: "DELETE",
                }).then((data) => {
                    $("#count_projects").html(
                        `(${data.count_projects} en cours)`
                    );
                    projectsTable.ajax.reload(null, false);
                    Swal.fire(
                        "Supprimé !",
                        "Le projet a été supprimé.",
                        "success"
                    );
                });
            }
        });
    });

    /* Row click → details */
    $(document).on("click", ".clickable-project-row", function () {
        const id = $(this).attr("data-id");
        window.location.href = `/projets/${id}`;
    });

    /* Open new-project modal */
    $("#new-project-modal-opener").on("click", function () {
        const modalBody = $(modal).find(".modal-body");
        const modalTitle = $(modal).find(".modal-title");
        modalTitle.text("Ajouter un projet");
        modalBody.html(modalAddProjectForm());

        $.ajax({
            url: "/api/utilisateurs",
            type: "GET",
        }).then(
            /** @param {User[]} users */
            (users) => {
                const $select = $("#select-manager");
                users.forEach((user) => {
                    $select.append(
                        new Option(`${user.prenom} ${user.nom}`, user.id)
                    );
                });

                $select.select2({
                    placeholder: "Choisir un manager",
                    width: "100%",
                });
            }
        );
    });

    /* Open edit-project modal */
    $(document).on("click", ".edit-project", function () {
        formId = $(this).data("id");
        $.ajax({
            url: `api/projets/${formId}`,
            type: "GET",
        }).then(
            /** @param {Project} data */
            (data) => {
                const modal = $("#modal");
                modal.find(".modal-title").text("Modifier le projet");
                modal.find(".modal-body").html(modalEditProjectForm(data));

                $.ajax({
                    url: `/api/utilisateurs/project/${formId}`,
                    type: "GET",
                }).then(
                    /** @param {User[]} users */
                    (users) => {
                        const $select = $("#select-manager");
                        users.forEach((user) => {
                            const option = new Option(
                                `${user.prenom} ${user.nom}`,
                                user.id,
                                false,
                                user.id === data.manager
                            );
                            $select.append(option);
                        });

                        $select.select2({
                            placeholder: "Choisir un manager",
                            width: "100%",
                        });
                    }
                );
            }
        );
    });

    /* Prevent row click inside edit/delete buttons */
    $(document).on("click", ".edit-project, .delete-project", function (e) {
        e.stopPropagation();
    });

    /* Add project submit */
    $(document).on("submit", "#addProjectForm", function (e) {
        e.preventDefault();

        const form = $(this)[0];
        const formData = new FormData(form);

        $.ajax({
            url: "/api/projets",
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,
        })
            .then((data) => {
                $("#count_projects").html(`(${data.count_projects} en cours)`);
                $("#btn-close-modal").trigger("click");
                Swal.fire("Succès", "Projet ajouté avec succès.", "success");
                projectsTable.ajax.reload(null, false);
            })
            .catch((xhr) => {
                Swal.fire(
                    "Erreur",
                    xhr.responseJSON?.message || "Erreur inconnue.",
                    "error"
                );
            });
    });

    $(document).on("submit", "#editProjectForm", function (e) {
        e.preventDefault();

        const form = $(this)[0];
        const formData = new FormData(form);

        formData.append("_method", "PUT");

        $.ajax({
            url: `/api/projets/${formId}`,
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,
        })
            .then(() => {
                $("#btn-close-modal").trigger("click");
                Swal.fire("Succès", "Projet modifié avec succès.", "success");
                projectsTable.ajax.reload(null, false);
            })
            .catch((xhr) => {
                Swal.fire(
                    "Erreur",
                    xhr.responseJSON?.message || "Erreur inconnue.",
                    "error"
                );
            });
    });
}

/* ---------- Auto-init ---------- */
document.addEventListener("DOMContentLoaded", function () {
    initProjects();
});
