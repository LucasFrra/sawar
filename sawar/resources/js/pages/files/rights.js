let usersTable;

export function initRights() {
    $("#header_item_home").addClass("fw-semibold").removeClass("text-muted");
    $("#sidebar_item_projects").addClass("bg-primary rounded text-white");
    $("#count_projects").addClass("text-white").removeClass("text-muted");
    initDataTables();
    applyListeners();
}

function initDataTables() {
    initUsersList();
}

function initUsersList() {
    usersTable = $('#users_list').DataTable();
}

/**
 * Applique tous les écouteurs d'événements sur les boutons
 */
function applyListeners() {

    $(document).on('click', '#droit-save', function () {
        const droitsParUtilisateur = [];

        // Parcourt toutes les lignes du tableau
        $('#users_list tbody tr').each(function () {
            const userId = $(this).closest('tr').data('id');
            const droits = [];

            // Pour chaque case à cocher dans la ligne
            $(this).find('input.droit-checkbox:checked').each(function () {
                droits.push($(this).data('droit'));
            });

            droitsParUtilisateur.push({
                user_id: userId,
                droits: droits
            });
        });

        console.log('fichier', CURRENT_FILE_ID);
        console.log(droitsParUtilisateur);
        Swal.fire({
            title: 'Enregistrer les modifications ?',
            text: "Cette action est irréversible.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Oui',
            cancelButtonText: 'Annuler'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/api/fichiers/${CURRENT_FILE_ID}`,
                    type: 'PUT',
                    contentType: 'application/json',
                    data: JSON.stringify(droitsParUtilisateur)
                }).then((data) => {
                    Swal.fire('Droits mis à jour !', 'Cette action est bien enregistrée.', 'success');
                });
            }
        });
    });
}

document.addEventListener("DOMContentLoaded", function () {
    initRights();
});
