import "bootstrap/dist/css/bootstrap.min.css";
import "bootstrap/dist/js/bootstrap.bundle.min";
import "@fortawesome/fontawesome-free/css/all.min.css";
import Swal from "sweetalert2";

import $ from "jquery";
window.$ = window.jQuery = $;

import { initApp } from "./core/init";

document.addEventListener('DOMContentLoaded', () => {
    initApp();
});
