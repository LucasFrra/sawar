@extends('layouts.app')

@section('title', 'Tableau de bord')

@push('styles')
    @vite(['resources/css/home.css'])
@endpush

@section('content')
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3">Projet | Sawar</h1>
        </div>

        <div class="d-flex align-items-center mb-4">
            <a href="/dashboard" class="h6 text-muted mb-0 link-underline link-underline-opacity-0">Tableau de bord</a>
            <i class="fas fa-caret-right mx-2"></i>
            <a href="/projets" class="h6 text-muted mb-0 link-underline link-underline-opacity-0">Projets</a>
            <i class="fas fa-caret-right mx-2"></i>
            <h1 class="h6 text-primary fw-semibold mb-0"><?= $data['nom'] ?></h1>
        </div>

        <div class="row g-4">

            {{-- Abonnement --}}
            <div class="col-12 col-md-4">
                <div id="current_project_container">
                </div>
                <div class="mt-3">
                    <button type="button" class="btn btn-outline-danger w-100" id="btn-close-project" @if(!$is_manager) style="display:none;" @endif>Cloturer le projet</button>
                </div>
            </div>
            {{-- Liste des utilisateurs --}}
            <div class="col-12  col-md-8">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-3">
                            <h5 class="card-title mb-0">Liste des utilisateurs du projet</h5>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal"
                                id="new-user-modal-opener" @if(!$is_manager) style="display:none;" @endif>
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
                        <div class="d-flex justify-content-between mb-3">
                            <h5 class="card-title mb-0">Liste des fichiers</h5>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal"
                                id="new-file-modal-opener" @if(!$is_manager) style="display:none;" @endif>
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

    <div class="modal fade" id="modal" tabindex="-1" aria-labelledby="modalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalLabel">Chargement<span class="dot-1">.</span><span
                            class="dot-2">.</span><span class="dot-3">.</span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"
                        id="btn-close-modal"></button>
                </div>
                <div class="modal-body">
                    <div class="placeholder-glow">
                        <span class="placeholder col-12 mb-2"></span>
                        <span class="placeholder col-10 mb-2"></span>
                        <span class="placeholder col-8 mb-2"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="uploadLoader" class="position-fixed top-0 start-0 w-100 h-100 bg-white bg-opacity-75 justify-content-center align-items-center flex-column" style="z-index: 1055; display: none;">
    <div class="spinner-border text-primary mb-3" role="status">
        <span class="visually-hidden">Chargement...</span>
    </div>
    <strong>Envoi du fichier en cours…</strong>
</div>
    @push('scripts')
        <script>
            const CAN_DO_ACTIONS = "{{ $is_manager }}"
            const CURRENT_PROJECT_ID = "{{ $data['id'] }}"
        </script>
        @vite('resources/js/pages/project/project.js')
    @endpush
@endsection
