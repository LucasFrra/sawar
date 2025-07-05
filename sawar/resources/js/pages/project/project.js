/**
 * @module project
 */

import "../../app.js";

import {
    createProjectCard,
    createProjectSkeleton,
    modalAddUserForm,
    modalAddFileForm,
} from "./block-components.js";
import { formatDateAndTime } from "../../utils/utils.js";
import Swal from "sweetalert2";

let projectsTable;
let usersTable;
let CURRENT_PROJECT_MANAGER;

/**
 * @typedef {Object} ProjectUser
 * @property {string} id
 * @property {string} nom
 * @property {string} prenom
 * @property {string} email
 *
 * @typedef {Object} ProjectFile
 * @property {string} id
 * @property {string} nom
 * @property {string} chemin_acces
 * @property {string} date_creation
 * @property {string[]} droit
 */

/**
 * Initialize project view (UI + data).
 *
 * @function initProject
 * @export
 * @returns {void}
 */
export function initProject() {
    $("#header_item_home").addClass("fw-semibold").removeClass("text-muted");
    $("#sidebar_item_projects").addClass("bg-primary rounded text-white");
    $("#count_projects").addClass("text-white").removeClass("text-muted");

    initCurrentProject().then(() => {
        initDataTables();
        applyListeners();
    });
}

/**
 * Initialize all DataTables (users + files).
 *
 * @function initDataTables
 * @returns {void}
 */
function initDataTables() {
    initUsersList();
    initFilesList();
}

/**
 * Initialize user table for current project.
 *
 * @function initUsersList
 * @returns {void}
 */
function initUsersList() {
    usersTable = $("#users_list").DataTable({
        createdRow: (row) => $(row).addClass("align-middle"),
        headerCallback: (thead) => $(thead).addClass("table-light"),
        ajax: {
            url: `/api/utilisateurs/project/${CURRENT_PROJECT_ID}`,
            type: "GET",
            dataSrc: "",
        },
        responsive: true,
        lengthChange: false,
        pagingType: "simple_numbers",
        language: { url: "/translations/datatable/fr-FR.json" },
        /**
         * @type {Array}
         */
        columns: [
            {
                data: null,
                title: "Utilisateurs",
                /** @param {ProjectUser} data */
                render: (data) => `
                    <div class="d-flex align-items-center">
                        <div class="mx-4">
                            <i class="bi bi-person-circle fs-3 text-secondary"></i>
                        </div>
                        <div class="d-flex flex-column">
                            ${data.email}
                            <div class="fw-semibold">${data.nom} ${data.prenom}</div>
                        </div>
                    </div>`,
            },
            {
                data: null,
                title: "Role",
                /** @param {ProjectUser} data */
                render: (data) =>
                    data.id === CURRENT_PROJECT_MANAGER
                        ? '<span class="badge bg-primary">Manager</span>'
                        : '<span class="badge bg-warning">Technicien</span>',
            },
            {
                data: null,
                title: "Actions",
                visible: CAN_DO_ACTIONS,
                name: "actions",
                /** @param {ProjectUser} data */
                render: (data) => {
                    let buttons = "";
                    if(data.id !== CURRENT_PROJECT_MANAGER) {
                        buttons += `
                        <button class="btn btn-primary btn-sm change-manager" title="Nommer manager">
                            <i class="fas fa-crown"></i>
                        </button>`
                    }
                    buttons += `
                        <button class="btn btn-danger btn-sm remove-user" title="Retirer l'utilisateur">
                            <i class="fas fa-trash"></i>
                        </button>`;
                    return buttons;
                }
            },
        ],
        /** @param {HTMLElement} row @param {ProjectUser} data */
        rowCallback: function (row, data) {
            $(row).addClass("clickable-user-row");
            $(row).css("cursor", "pointer");
            $(row).attr("data-id", data.id);
        },
    });
}

/**
 * Load and display current project data in UI.
 *
 * @function initCurrentProject
 * @returns {Promise<void>}
 */
function initCurrentProject() {
    const container = document.querySelector("#current_project_container");
    container.appendChild(createProjectSkeleton());

    return $.ajax({
        url: `/api/projets/${CURRENT_PROJECT_ID}`,
        type: "GET",
    })
        .then((data) => {
            if (!data || !data.id) throw new Error("Aucun projet trouvé");

            CURRENT_PROJECT_MANAGER = data.manager;

            container.innerHTML = "";
            container.appendChild(createProjectCard(data));
        })
        .catch(() => {
            container.innerHTML = "";
            container.appendChild(
                createProjectSkeleton(
                    "Erreur lors du chargement du projet courant"
                )
            );
        });
}

/**
 * Initialize file table for current project.
 *
 * @function initFilesList
 * @returns {void}
 */
function initFilesList() {
    projectsTable = $("#files_list").DataTable({
        createdRow: function (row, data, dataIndex) {
            $(row).addClass("align-middle");
        },
        headerCallback: function (thead) {
            $(thead).addClass("table-light");
        },
        ajax: {
            url: `/api/fichiers/list/${CURRENT_PROJECT_ID}`,
            type: "GET",
            dataSrc: "",
        },
        responsive: true,
        lengthChange: false,
        order: [[1, "desc"]],
        pagingType: "simple_numbers",
        language: {
            url: "/translations/datatable/fr-FR.json",
        },
        /**
         * @type {Array}
         */
        columns: [
            {
                data: null,
                title: "Nom",
                /** @param {ProjectFile} data */
                render: (data) => {
                    const path = data.chemin_acces || "";
                    const match = path.match(/\.([a-zA-Z0-9]+)(\?|$)/);
                    const ext = match ? match[1] : "inconnu";
                    return `${data.nom} <span class="badge bg-secondary ms-2">.${ext}</span>`;
                },
            },
            {
                data: "date_creation",
                title: "Date de création",
                /** @param {string} data */
                render: (data) => {
                    return data
                        ? formatDateAndTime(new Date(data), "dd/MM/yyyy HH:mm")
                        : "<i class='bi bi-x-circle text-muted'></i>";
                },
            },
            {
                data: "droit",
                title: "Actions",
                /** @param {string[]} data */
                render: (data) => {
                    let buttons = "";
                    if(data) {
                        if (data.includes("read")) {
                            buttons += `
                            <button class="btn btn-success btn-sm download-file">
                                <i class="fa-solid fa-download"></i>
                            </button>`;
                        }
    
                        if (data.includes("delete")) {
                            buttons += `
                                <button class="btn btn-danger btn-sm delete-file" title="Supprimer le fichier">
                                    <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                                    <i class="fas fa-trash"></i>
                                </button>`;
                        }
                    }

                    return data && data != []
                        ? buttons
                        : `<i class="bi bi-ban text-muted"></i>`;
                },
            },
        ],
        /** @param {HTMLElement} row @param {ProjectFile} data */
        rowCallback: function (row, data) {
            if(CAN_DO_ACTIONS) {
                $(row).addClass("clickable-file-row");
                $(row).css("cursor", "pointer");
                $(row).attr("data-id", data.id);
            }
        },
    });
}

/**
 * Attach all UI event listeners (delete, download, upload, modals).
 *
 * @function applyListeners
 * @returns {void}
 */
function applyListeners() {
    /* ---------- Delete file ---------- */
    $(document).on("click", ".delete-file", function () {
        const $button = $(this);
        const id = $button.closest(".clickable-file-row").data("id");
        
        Swal.fire({
            title: "Supprimer ce fichier ?",
            text: "Cette action est irréversible.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#6c757d",
            confirmButtonText: "Oui, supprimer",
            cancelButtonText: "Annuler",
        }).then((result) => {
            if (result.isConfirmed) {
                $button.prop("disabled", true);
                $button.find("i").addClass("d-none");
                $button.find(".spinner-border").removeClass("d-none");

                $.ajax({
                    url: `/api/fichiers/${id}`,
                    type: "DELETE",
                })
                    .done(() => {
                        projectsTable.ajax.reload(null, false);
                        Swal.fire(
                            "Supprimé !",
                            "Le fichier a été supprimé.",
                            "success"
                        );
                    })
                    .fail(() => {
                        Swal.fire(
                            "Erreur",
                            "La suppression a échoué.",
                            "error"
                        );
                    })
                    .always(() => {
                        $button.prop("disabled", false);
                        $button.find("i").removeClass("d-none");
                        $button.find(".spinner-border").addClass("d-none");
                    });
            }
        });
    });

    /* ---------- Download file ---------- */
    $(document).on("click", ".download-file", function () {
        const id = $(this).closest(".clickable-file-row").data("id");

        fetch("/download?id=" + id, {
            method: "GET",
        })
            .then((response) => {
                const disposition = response.headers.get("Content-Disposition");
                const match = /filename="(.+)"/.exec(disposition);
                const filename = match ? match[1] : "fichier.zip";
                return response.blob().then((blob) => ({ blob, filename }));
            })
            .then(({ blob, filename }) => {
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement("a");
                a.href = url;
                a.download = filename;
                document.body.appendChild(a);
                a.click();
                a.remove();
                window.URL.revokeObjectURL(url);

                Swal.fire(
                    "Téléchargé !",
                    "Le fichier a été téléchargé.",
                    "success"
                );
            })
            .catch(() => {
                Swal.fire(
                    "Erreur",
                    "Impossible de télécharger le fichier.",
                    "error"
                );
            });
    });

    /* ---------- Open edit file modal ---------- */
    $(document).on("click", ".edit-file", function () {
        const id = $(this).closest(".clickable-file-row").data("id");
        $.ajax({
            url: `/api/fichiers/${id}`,
            type: "GET",
        }).then((data) => {
            const modal = $("#modal");
            modal.find(".modal-title").text("Modifier le projet");
            modal.find(".modal-body").html(modalEditForm(data));
            const modalInstance = new bootstrap.Modal(
                document.getElementById("modal")
            );
            modalInstance.show();
        });
    });

    /* ---------- Open new user modal ---------- */
    $("#new-user-modal-opener").on("click", function () {
        const modalBody = $(modal).find(".modal-body");
        const modalTitle = $(modal).find(".modal-title");
        modalTitle.text("Ajouter un utilisateur");
        modalBody.html(modalAddUserForm());

        $.ajax({
            url: "/api/utilisateurs",
            type: "GET",
            data: {
                notOwn: true,
            },
        }).then((users) => {
            const select = $("#select-user");

            if (users.length === 0) {
                // Aucun utilisateur disponible à ajouter
                select.prop("disabled", true).hide();
                select.after(`
                    <div class="alert alert-warning" role="alert">
                        Aucun utilisateur disponible à ajouter. 
                        <br>
                        Cela peut venir du fait que vous êtes le seul utilisateur actif de votre organisation.
                    </div>
                `);
                return;
            }

            // ✅ Utilisateurs disponibles
            users.forEach((user) => {
                select.append(
                    new Option(`${user.prenom} ${user.nom} - ${user.role}`, user.id)
                );
            });

            select.select2({
                placeholder: "Choisir un manager",
                width: "100%",
            });
        });
    });

    /* ---------- Open new file modal ---------- */
    $("#new-file-modal-opener").on("click", function () {
        const modalBody = $(modal).find(".modal-body");
        const modalTitle = $(modal).find(".modal-title");
        modalTitle.text("Ajouter un fichier");
        modalBody.html(modalAddFileForm());

        $.ajax({
            url: "/api/utilisateurs",
            type: "GET",
        }).then((users) => {
            const $select = $("#select-managers");
            users.forEach((user) => {
                $select.append(new Option(user.nom, user.id));
            });
        });
    });

    /* ---------- Add user submit ---------- */
    $(document).on("submit", "#addUserForm", function (e) {
        e.preventDefault();

        const form = $(this)[0];
        const formData = new FormData(form);

        if (!formData.has("projet_id")) {
            formData.append("projet_id", CURRENT_PROJECT_ID);
        }

        formData.append("utilisateur_id", $("#select-user").val());

        // Ici on récupère la case à cocher "Nommer manager"
        const isManager = $("#isManager").is(":checked");
        formData.append("promouvoir_manager", isManager ? "true" : "false");    


        $.ajax({
            url: "/projet-utilisateur",
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,
        })
            .then(() => {
                if ($("#isManager").is(":checked")) {
                    CURRENT_PROJECT_MANAGER = $("#select-user").val(); // Nouvelle valeur
                }

                $("#btn-close-modal").trigger("click");
                Swal.fire(
                    "Succès",
                    "Utilisateur ajouté avec succès.",
                    "success"
                );
                usersTable.ajax.reload(null, false);
            })
            .catch((xhr) => {
                const response = xhr.responseJSON;
                const errorMessage =
                    response?.message || response?.error || "Erreur inconnue.";

                Swal.fire(
                    "Erreur",
                    errorMessage || "Erreur inconnue.",
                    "error"
                );
            });
    });

    /* ---------- Add file submit (with upload progress) ---------- */
    $(document).on("submit", "#addFileForm", function (e) {
        e.preventDefault();

        const fileInput = document.getElementById("fileInput");
        const file = fileInput.files[0];

        if (!file) return;

        const formData = new FormData();
        formData.append("file", file);

        const baseName = file.name.replace(/\.[^/.]+$/, "");

        const slugify = (str) =>
            str
                .toLowerCase()
                .normalize("NFD")
                .replace(/[\u0300-\u036f]/g, "")
                .replace(/[^a-z0-9]+/g, "-")
                .replace(/^-+|-+$/g, "");

        formData.append("file_name", slugify(baseName));

        $("#addFileForm input, #addFileForm button").prop("disabled", true);
        $("#addFileForm button")
            .removeClass("btn-primary")
            .addClass("btn-secondary");

        $("#uploadTextInfo").show();
        $("#uploadLoader").addClass("d-flex").show();
        $("body").css("overflow-y", "hidden");
        $("#uploadProgressBar").css("width", "0%").attr("aria-valuenow", 0);

        $.ajax({
            url: `/api/fichiers/${CURRENT_PROJECT_ID}`,
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,

            xhr: function () {
                const xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener(
                    "progress",
                    function (evt) {
                        if (evt.lengthComputable) {
                            const percentComplete =
                                (evt.loaded / evt.total) * 100;
                            const percentText =
                                percentComplete.toFixed(0) + "%";
                            $("#uploadProgressBar")
                                .css("width", percentComplete + "%")
                                .attr(
                                    "aria-valuenow",
                                    percentComplete.toFixed(0)
                                );
                            if (percentComplete >= 100) {
                                $("#uploadPercent").text("");
                                $("#uploadProgressContainer label").text(
                                    "Traitement en cours…"
                                );
                                $("#uploadProgressBar")
                                    .removeClass("progress-bar-striped")
                                    .addClass("bg-success");
                            } else {
                                $("#uploadPercent").text(percentText);
                            }
                        }
                    },
                    false
                );
                return xhr;
            },
        })
            .then(() => {
                $("#btn-close-modal").trigger("click");
                Swal.fire("Succès", "Fichier ajouté avec succès.", "success");
                projectsTable.ajax.reload(null, false);
            })
            .catch((xhr) => {
                Swal.fire(
                    "Erreur",
                    xhr.responseJSON?.message ||
                        xhr.responseJSON?.error ||
                        "Erreur inconnue.",
                    "error"
                );
            })
            .always(() => {
                $("#uploadProgressContainer").hide();
                $("#uploadTextInfo").hide();
                $("#uploadLoader").removeClass("d-flex").hide();
                $("body").css("overflow-y", "auto");
                $("#uploadProgressBar").css("width", "0%");
                $("#addFileForm input, #addFileForm button").prop(
                    "disabled",
                    false
                );
                $("#addFileForm button")
                    .removeClass("btn-secondary")
                    .addClass("btn-primary");
            });
    });

    /* ---------- Row click: file ---------- */
    $(document).on("click", ".clickable-file-row", function () {
        const id = $(this).data("id");
        window.location.href = `/fichier/${id}/droits`;
    });

    /* ---------- Close a project ---------- */
    $(document).on("click", "#btn-close-project", function () {
        Swal.fire({
            title: "Etes vous sûr de vouloir cloturer le projet ?",
            text: "Cette action est irréversible.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#6c757d",
            confirmButtonText: "Oui",
            cancelButtonText: "Annuler",
        }).then(() => {
            $.ajax({
                url: `/api/projets/${CURRENT_PROJECT_ID}/close`,
                type: "POST"
            }).then(() => {
                window.location.href = "/dashboard";
            });
        });
    });

    /* ---------- Close a project ---------- */
    $(document).on("click", ".remove-user", function () {
        const id = $(this).closest(".clickable-user-row").data("id");
        Swal.fire({
            title: "Etes vous sûr de vouloir retirer l'utilisateur du projet ?",
            text: "Cette action est irréversible.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#6c757d",
            confirmButtonText: "Oui",
            cancelButtonText: "Annuler",
        }).then(() => {
            $.ajax({
                url: `/api/projets/${CURRENT_PROJECT_ID}/user/${id}`,
                type: "DELETE",
            }).then((data) => {
                Swal.fire({
                    title: "Succès",
                    text: data.message,
                    icon: "success",
                    confirmButtonText: "OK",
                }).then(() => { usersTable.ajax.reload(null, false) });
            });
        });
    });

    /* ---------- Choose a manager for a project ---------- */
    $(document).on("click", ".change-manager", function () {
        const id = $(this).closest(".clickable-user-row").data("id");
        Swal.fire({
            title: "Etes vous sûr de vouloir changer le manager du projet ?",
            text: "Cette action est irréversible.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#6c757d",
            confirmButtonText: "Oui",
            cancelButtonText: "Annuler",
        }).then(() => {
            $.ajax({
                url: `/api/projets/${CURRENT_PROJECT_ID}/manager/${id}`,
                type: "POST",
            }).then((data) => {
                Swal.fire({
                    title: "Succès",
                    text: data.message,
                    icon: "success",
                    confirmButtonText: "OK",
                }).then(() => {
                    CURRENT_PROJECT_MANAGER = data.data
                    if(data.is_manager) {
                        $("#btn-close-project").show();
                        $("#new-user-modal-opener").show();
                        $("#new-file-modal-opener").show(); 
                    } else {
                        $("#btn-close-project").hide(); 
                        $("#new-user-modal-opener").hide(); 
                        $("#new-file-modal-opener").hide();
                    }
                    toggleActionsColumn(data.is_manager);
                    usersTable.ajax.reload(null, false);
                });
            });
        });
    });

    /* ---------- Prevent row propagation ---------- */
    $(document).on(
        "click",
        ".edit-file, .delete-file, .download-file, .remove-user, .change-manager",
        function (e) {
            e.stopPropagation();
        }
    );
}

/** ----------------------------------------------------
 *  Affiche ou masque la colonne Actions selon le rôle
 *  @param {Boolean} isManager – true si l’utilisateur est manager
 *  ---------------------------------------------------- */
function toggleActionsColumn(isManager) {
    // on vise la colonne par son name, on évite un redraw immédiat
    usersTable.column('actions:name').visible(isManager, false);
}

/* ---------- Auto-launch ---------- */
document.addEventListener("DOMContentLoaded", initProject);