@extends('layouts.app')

@section('title', 'Tableau de bord')

@push('styles')
    @vite(['resources/css/home.css'])
@endpush

@section('content')
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3">Tableau de bord | Sawar</h1>
        </div>

        <div class="d-flex align-items-center mb-4">
            <h1 class="h6 text-primary fw-semibold mb-0">Tableau de bord</h1>
        </div>

        <div class="row g-4">

            {{-- Abonnement --}}
            @if (in_array(session('user.role'), ['administrateur', 'chargé daffaire']) && !empty(session('user.abonnement')))
                <div class="col-12 col-md-4" id="subscription_container" >
                    <!-- Chargement dynamique de la carte d’abonnement -->
                </div>
                <div class="col-12  col-md-8">
            @else
                <div class="col-12">
            @endif

            {{-- Liste des utilisateurs --}}
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-3">
                            <h5 class="card-title mb-0">Liste des utilisateurs</h5>
                            <a href="/utilisateurs" class="text-primary">Voir tout <i class="bi bi-arrow-up-right"></i></a>
                        </div>
                        <div class="table-responsive">
                            <table id="users_list" class="table border"></table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Projets en cours --}}
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-3">
                            <h5 class="card-title mb-0">Projets en cours</h5>
                            <a href="/projets" class="text-primary">Voir tout <i class="bi bi-arrow-up-right"></i></a>
                        </div>
                        <div class="table-responsive">
                            <table id="projects_list" class="table table-hover border"></table>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
    @push('scripts')
        @vite('resources/js/pages/dashboard/dashboard.js')
    @endpush
@endsection
