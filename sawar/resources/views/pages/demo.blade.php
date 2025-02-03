@extends('layouts.app')

@section('title', 'Page de test')

@section('content')
<div class="container mt-5">
    <h1 class="text-center"><i class="fas fa-check-circle"></i> Test des Librairies</h1>

    <div class="row mt-4">
        <div class="col-md-6">
            <h3><i class="fas fa-chart-bar"></i> Chart.js</h3>
            <canvas id="myChart"></canvas>
        </div>
        <div class="col-md-6">
            <h3><i class="fas fa-table"></i> Datatables</h3>
            <table id="dataTable" class="table table-striped">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Âge</th>
                        <th>Pays</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td>Alice</td><td>25</td><td>France</td></tr>
                    <tr><td>Bob</td><td>30</td><td>Canada</td></tr>
                    <tr><td>Charlie</td><td>28</td><td>USA</td></tr>
                </tbody>
            </table>
        </div>
        <div class="col-md-12">
            <button type="button" class="btn btn-primary" id="alert-btn">Test sweet alert</button>
    </div>
</div>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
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
    });
</script>
@endsection
