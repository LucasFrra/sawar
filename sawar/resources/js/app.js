import "@fortawesome/fontawesome-free/css/all.min.css";

import $ from "jquery";
window.$ = window.jQuery = $;

import { initApp } from "./core/init";

document.addEventListener('DOMContentLoaded', () => {

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    initApp();
});
