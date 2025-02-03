import $ from "jquery";
import "datatables.net-bs5";
import Chart from 'chart.js/auto';
import Swal from "sweetalert2";

export function initHome() {
    $('#dataTable').DataTable();

    var ctx = document.getElementById('myChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Jan', 'Fév', 'Mar', 'Avr', 'Mai'],
            datasets: [{
                label: 'Visiteurs',
                data: [10, 20, 15, 25, 30],
                backgroundColor: 'rgba(54, 162, 235, 0.6)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
        }
    });

    document.querySelector('#alert-btn').addEventListener('click', function(e) {
        Swal.fire('Démo','Cette alerte est un test', 'info')
    });
}
