@extends('layouts.app')

@section('title', 'Tableau de bord')

@push('styles')
    @vite(['resources/css/home.css'])
@endpush

@section('content')
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3">Tableau de bord</h1>
            <span class="text-muted">{{ session('user.nom_entreprise') ?? 'Entreprise inconnue' }}</span>
        </div>

        <div class="row g-4">

            {{-- Abonnement --}}
            <div class="col-md-4" id="subscription_container">
                <!-- Chargement dynamique de la carte d’abonnement -->
            </div>

            {{-- Liste des utilisateurs --}}
            <div class="col-md-8">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-3">
                            <h5 class="card-title mb-0">Liste des utilisateurs</h5>
                            <a href="#" class="text-primary">Voir tous</a>
                        </div>
                        <table id="users_list" class="table table-striped"></table>
                    </div>
                </div>
            </div>

            {{-- Projets en cours --}}
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-3">
                            <h5 class="card-title mb-0">Projets en cours</h5>
                            <a href="#" class="text-primary">Voir tous</a>
                        </div>
                        <table id="projects_list" class="table table-striped"></table>
                    </div>
                </div>
            </div>

        </div>
    </div>
    @push('scripts')
        @vite('resources/js/pages/dashboard/dashboard.js')
    @endpush
@endsection
