@extends('layouts.app')

@section('title', 'Tableau de bord')

@push('styles')
    @vite(['resources/css/home.css'])
@endpush

@section('content')
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3">Projets</h1>
        </div>

        <div class="d-flex align-items-center mb-4">
            <a href="/dashboard" class="h6 text-muted mb-0 link-underline link-underline-opacity-0">Tableau de bord</a>
            <i class="fas fa-caret-right mx-2"></i>
            <h1 class="h6 text-primary fw-semibold mb-0">Projets</h1>
        </div>

        <div class="row g-4">

            {{-- Projets en cours --}}
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-3">
                            <h5 class="card-title mb-0">Projets en cours</h5>
                            <!-- Bouton d'ouverture de la modale -->
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newProjectModal" id="new-project-modal-opener">
                                <i class="fas fa-plus me-1"></i> Nouveau projet
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table id="projects_list" class="table table-hover border"></table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Nouveau Projet -->
    <div class="modal fade" id="newProjectModal" tabindex="-1" aria-labelledby="newProjectModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title" id="newProjectModalLabel">Ajouter un projet</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>

                <div class="modal-body">
                    <form id="newProjectForm" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="projectName" class="form-label">Nom du projet <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="projectName" name="nom" placeholder="Entrez le nom du projet" required>
                        </div>
                        <div class="mb-3">
                            <label for="projectDescription" class="form-label">Description</label>
                            <textarea class="form-control" id="projectDescription" name="description" placeholder="Entrez une description"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="projectImage" class="form-label">Image du projet</label>
                            <input class="form-control" type="file" id="projectImage" name="image">
                        </div>
                    </form>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                    <button type="submit" class="btn btn-primary" form="newProjectForm">Créer un projet</button>
            </div>

        </div>
    </div>

    @push('scripts')
        @vite('resources/js/pages/project/projects.js')
    @endpush
@endsection
