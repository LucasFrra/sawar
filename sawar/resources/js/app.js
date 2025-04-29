import "@fortawesome/fontawesome-free/css/all.min.css";
import 'bootstrap/dist/js/bootstrap.bundle.min.js';
import 'datatables.net-bs5';
import 'select2/dist/js/select2.full.min.js';

import $ from 'jquery';
import Swal from 'sweetalert2';

window.$ = window.jQuery = $;
window.Swal = Swal;

document.addEventListener('DOMContentLoaded', () => {
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    if ($('#sidebar').length) {
        $.ajax({
            url:"/api/utilisateurs/current-infos",
            type: "GET"
        }).then(data => {
            $('#organisation_image').attr('src', (data.organisation_image));
            $('#organisation_name').html(data.organisation_name);
            if(data.count_projects) {
                $('#count_projects').html(`(${data.count_projects} en cours)`);
            }
    
            $('#logged_section').removeClass('d-none');
        });
    }
});
