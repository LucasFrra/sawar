@extends('layouts.app')

@section('title', 'Page de test')
@section('type-page', 'home')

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
            <button type="button" class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#user-modal"><i class="fas fa-user-plus"></i> Ajouter un utilisateur</button>
            <table id="dataTable" class="table table-striped"></table>
        </div>
        <div class="col-md-12">
            <button type="button" class="btn btn-primary" id="alert-btn">Test sweet alert</button>
    </div>
</div>

<!-- MODAL Bootstrap pour ajouter un utilisateur -->
<div class="modal fade" id="user-modal" tabindex="-1" aria-labelledby="user-modal-label" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="user-modal-label">Ajouter un utilisateur</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="user-form">
                    <div class="mb-3">
                        <label for="utilisateur-nom" class="form-label">Nom</label>
                        <input type="text" class="form-control" id="utilisateur-nom" required>
                    </div>
                    <div class="mb-3">
                        <label for="utilisateur-prenom" class="form-label">Prenom</label>
                        <input type="text" class="form-control" id="utilisateur-prenom" required>
                    </div>
                    <div class="mb-3">
                        <label for="utilisateur-email" class="form-label">Email</label>
                        <input type="text" class="form-control" id="utilisateur-email" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Ajouter</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
