/**
 * @module files
 */

/**
 * @typedef {Object} RightsEntry
 * @property {string|number} user_id   User identifier
 * @property {string[]} droits         Granted rights slugs
 */
let usersTable;

/**
 * Initializes file rights page:
 * highlights nav, creates DataTable and binds listeners.
 *
 * @function initRights
 * @export
 * @returns {void}
 */
export function initRights() {
    $("#header_item_home").addClass("fw-semibold").removeClass("text-muted");
    $("#sidebar_item_projects").addClass("bg-primary rounded text-white");
    $("#count_projects").addClass("text-white").removeClass("text-muted");
    initDataTables();
    applyListeners();
}

/**
 * Creates all DataTables used on the page.
 *
 * @function initDataTables
 * @private
 * @returns {void}
 */
function initDataTables() {
    initUsersList();
}

/**
 * Builds the users list DataTable (no Ajax here — table is already in DOM).
 *
 * @function initUsersList
 * @private
 * @returns {void}
 */
function initUsersList() {
    usersTable = $("#users_list").DataTable({
        language: { url: "/translations/datatable/fr-FR.json" },
    });
}

/**
 * Attach click listeners (save rights button).
 *
 * @function applyListeners
 * @private
 * @returns {void}
 */
function applyListeners() {
    $(document).on("click", "#droit-save", function () {
        /** @type {RightsEntry[]} */
        const droitsParUtilisateur = [];

        // Collect checked rights for each row
        $("#users_list tbody tr").each(function () {
            const userId = $(this).closest("tr").data("id");
            const droits = [];

            $(this)
                .find("input.droit-checkbox:checked")
                .each(function () {
                    droits.push($(this).data("droit"));
                });

            droitsParUtilisateur.push({
                user_id: userId,
                droits: droits,
            });
        });

        Swal.fire({
            title: "Enregistrer les modifications ?",
            text: "Cette action est irréversible.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#6c757d",
            confirmButtonText: "Oui",
            cancelButtonText: "Annuler",
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/api/fichiers/${CURRENT_FILE_ID}`,
                    type: "PUT",
                    contentType: "application/json",
                    data: JSON.stringify(droitsParUtilisateur),
                }).then((data) => {
                    Swal.fire(
                        "Droits mis à jour !",
                        "Cette action est bien enregistrée.",
                        "success"
                    );
                });
            }
        });
    });
}

/* Auto-init on DOM ready */
document.addEventListener("DOMContentLoaded", function () {
    initRights();
});
