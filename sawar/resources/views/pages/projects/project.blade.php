@extends('layouts.app')

@section('title', 'Tableau de bord')

@push('styles')
    @vite(['resources/css/home.css'])
@endpush

@section('content')
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3">Projet</h1>
        </div>

        <div class="d-flex align-items-center mb-4">
            <a href="/dashboard" class="h6 text-muted mb-0 link-underline link-underline-opacity-0">Tableau de bord</a>
            <i class="fas fa-caret-right mx-2"></i>
            <a href="/projets" class="h6 text-muted mb-0 link-underline link-underline-opacity-0">Projets</a>
            <i class="fas fa-caret-right mx-2"></i>
            <h1 class="h6 text-primary fw-semibold mb-0"><?= $data[0]['nom'] ?></h1>
        </div>

        <div class="row g-4">

            {{-- Abonnement --}}
            <div class="col-12 col-md-4" id="current_project_container">
                <!-- Chargement dynamique de la carte d’abonnement -->
            </div>

            {{-- Liste des utilisateurs --}}
            <div class="col-12  col-md-8">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-3">
                            <h5 class="card-title mb-0">Liste des utilisateurs du projet</h5>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newProjectModal" id="new-project-modal-opener">
                                <i class="fas fa-plus me-1"></i> Ajouter un utilisateur
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table id="users_list" class="table table-hover border"></table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Projets en cours --}}
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-end mb-3">
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newProjectModal" id="new-project-modal-opener">
                                <i class="fas fa-plus me-1"></i> Nouveau fichier
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table id="files_list" class="table table-hover border"></table>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
    @push('scripts')
        @vite('resources/js/pages/project/project.js')
    @endpush
@endsection
