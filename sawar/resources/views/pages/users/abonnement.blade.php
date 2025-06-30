@extends('layouts.app', ['hideSidebar' => true])

@section('title', 'Tableau de bord')

@push('styles')
    @vite(['resources/css/home.css'])
@endpush

@section('content')
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3">Mon abonnement | Sawar</h1>
        </div>

        <div class="row">
            {{-- COLONNE GAUCHE - MON COMPTE --}}
            <div class="col-md-3 mb-4">
                <div class="bg-light p-4 rounded text-center">
                    <img src="{{ $user['url_image'] }}" class="rounded-circle mb-2" alt="Logo" style="width: 80px; height: 80px;">
                    <h5 class="mb-3" id="user-fullname">{{ $user['prenom'] }} {{ $user['nom'] }}</h5>
                    <ul class="nav flex-column text-start">
                        <li class="nav-item"><a class="nav-link text-muted" href="/mon-compte">Mon compte</a></li>
                        <li class="nav-item"><a class="nav-link fw-semibold">Abonnement</a></li>
                        <hr>
                        <li class="nav-item">
                            <a class="nav-link text-danger fw-semibold" href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">Se déconnecter</a>
                            <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                                @csrf
                            </form>
                        </li>
                    </ul>
                </div>
            </div>

            {{-- COLONNE DROITE - CONTENU PRINCIPAL --}}
            <div class="col-md-9">
            <div class="row g-4">
                {{-- Abonnement --}}
                @if (!empty($user['abonnement']))
                    <div class="col-12 col-md-4">
                        <div id="subscription_container"></div>
                        <div class="mt-3">
                            <button type="button" class="btn btn-outline-danger w-100" id="btn-delete-subscription">Résilier l'abonnement</button>
                        </div>
                    </div>
                @endif

                {{-- Liste des abonnements disponibles --}}
                    <div class="col-12 col-md-8">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-3">
                                <h5 class="card-title mb-0">Liste des abonnements disponibles</h5>
                            </div>
                            <div>
                                <div class="container">
                                    <div class="d-flex flex-column flex-sm-row justify-content-center align-items-center gap-2 gap-sm-4 my-4">
                                        <span class="fs-5 fs-sm-4 fw-semibold">Mensuel</span>
                                        <div class="form-check form-switch m-0">
                                            <input class="form-check-input fs-5" type="checkbox" role="switch" id="tarifSwitch">
                                        </div>
                                        <span class="fs-5 fs-sm-4 fw-semibold">Annuel</span>
                                    </div>

                                    <section>
                                        <div class="container-fluid">
                                            <div class="container">
                                                <div class="row g-4" id="tarifCards">
                                                    @foreach ($abonnements as $abonnement)
                                                        @include('components.card-abonnement-page', ['abonnement' => $abonnement])
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </section>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Projets en cours --}}
                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-3">
                                <h5 class="card-title mb-0">Liste des paiements effectués</h5>
                            </div>
                            <div class="table-responsive">
                                <table id="payments_list" class="table table-hover border"></table>
                            </div>
                        </div>
                    </div>
                </div>
                </div>
            </div>
        </div> 
    </div>
    @push('scripts')
        @vite('resources/js/pages/subscription/subscription.js')
    @endpush
@endsection
