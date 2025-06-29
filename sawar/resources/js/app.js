/**
 * Global app bootstrap:
 * – imports CSS/JS vendor libs
 * – exposes jQuery & SweetAlert globally
 * – sets default Ajax CSRF header
 * – fills sidebar with current org/user info
 *
 * @module app
 */

import "@fortawesome/fontawesome-free/css/all.min.css";
import "bootstrap/dist/js/bootstrap.bundle.min.js";
import "datatables.net-bs5";
import "select2/dist/js/select2.full.min.js";

import $ from "jquery";
import Swal from "sweetalert2";

window.$ = window.jQuery = $;
window.Swal = Swal;

/* ---------- DOM ready ---------- */
document.addEventListener("DOMContentLoaded", () => {
    /* CSRF header for all jQuery Ajax calls */
    $.ajaxSetup({
        headers: {
            "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
        },
    });

    /* Sidebar user/org info (only if sidebar is present) */
    if ($("#sidebar").length) {
        $.ajax({
            url: "/api/utilisateurs/current-infos",
            type: "GET",
        }).then((data) => {    
            $("#organisation_image").attr("src", data.organisation_image);
            $("#organisation_name").html(data.organisation_name);
            $("#user_lastname").html(data.user_nom);
            $("#user_firstname").html(data.user_prenom);
            $("#url_profile_picture").attr("src", data.url_profile_picture);
            if (data.count_projects) {
                $("#count_projects").html(`(${data.count_projects} en cours)`);
            }

            $("#logged_section").removeClass("d-none");
        });
    }
});
