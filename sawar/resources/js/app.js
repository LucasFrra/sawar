import "bootstrap/dist/css/bootstrap.min.css";
import "bootstrap/dist/js/bootstrap.bundle.min";
import "@fortawesome/fontawesome-free/css/all.min.css";

import $ from "jquery";
window.$ = window.jQuery = $;

import { initApp } from "./core/init";

document.addEventListener('DOMContentLoaded', () => {
    // Ajout du token CSRF pour les requêtes AJAX
    console.log($.fn);

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    initApp();
});
