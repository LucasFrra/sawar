@extends('layouts.app')

@section('title', 'Tableau de bord')

@push('styles')
    @vite(['resources/css/home.css'])
@endpush

@section('content')
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3">Utilisateurs | Sawar</h1>
        </div>

        <div class="d-flex align-items-center mb-4">
            <a href="/dashboard" class="h6 text-muted mb-0 link-underline link-underline-opacity-0">Tableau de bord</a>
            <i class="fas fa-caret-right mx-2"></i>
            <h1 class="h6 text-primary fw-semibold mb-0">Utilisateurs</h1>
        </div>

        <div class="row g-4">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-3">
                            <h5 class="card-title mb-0">Liste des utilisateurs</h5>
                            @if (session('user')['role'] !== 'technicien')
                                <div>
                                    <button class="btn btn-danger" id="all-users-delete" style="display: none;>
                                        <i class="fas fa-trash me-1"></i> Supprimer la selection
                                    </button>
                                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal" id="new-user-modal-opener">
                                        <i class="fas fa-plus me-1"></i> Nouvel utilisateur
                                    </button>
                                </div>
                            @endif
                        </div>
                        <div class="table-responsive">
                            <table id="users_list" class="table table-hover border"></table>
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
                    <h5 class="modal-title" id="modalLabel">Chargement<span class="dot-1">.</span><span class="dot-2">.</span><span class="dot-3">.</span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer" id="btn-close-modal"></button>
                </div>
                <div class="modal-body">
                    <!-- Skeleton loader -->
                    <div class="placeholder-glow">
                        <span class="placeholder col-12 mb-2"></span>
                        <span class="placeholder col-10 mb-2"></span>
                        <span class="placeholder col-8 mb-2"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            const CAN_DELETE = "{{ $can_delete }}"
        </script>
        @vite(['resources/js/pages/user/users.js'])
    @endpush
@endsection
