@extends('layouts.app', ['hideSidebar' => true])

@push('styles')
    @vite(['resources/css/home.css'])
@endpush

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Mon compte | Sawar</h1>
    </div>

    <div class="row">
        {{-- COLONNE GAUCHE - INFO UTILISATEUR --}}
        <div class="col-md-3 mb-4">
            <div class="bg-light p-4 rounded text-center">
                <img src="{{ $user['url_image'] }}" class="rounded-circle mb-2" alt="Logo" style="width: 80px; height: 80px;">
                <h5 class="mb-3" id="user-fullname">{{ $user['prenom'] }} {{ $user['nom'] }}</h5>
                <ul class="nav flex-column text-start">
                    <li class="nav-item"><a class="nav-link fw-semibold">Mon compte</a></li>
                    @if (session('user.role') !== 'technicien' && !empty(session('user.abonnement')))
                        <li class="nav-item"><a class="nav-link text-muted" href="mon-compte/abonnement">Abonnement</a></li>
                    @endif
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

        {{-- COLONNE DROITE - FORMULAIRES --}}
        <div class="col-md-9">
            {{-- FORMULAIRE INFOS UTILISATEUR --}}
            <form id="form-mon-compte" enctype="multipart/form-data">
                @csrf
                <input type="hidden" id="user-id" value="{{ $user['id'] }}">

                {{-- DÉTAILS DU COMPTE --}}
                <h5 class="fw-bold mb-4">Détails du compte</h5>

                <div class="mb-3">
                    <label for="prenom" class="form-label">Prénom <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="prenom" name="prenom" value="{{ old('prenom', $user['prenom']) }}" required>
                </div>

                <div class="mb-3">
                    <label for="nom" class="form-label">Nom de famille <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="nom" name="nom" value="{{ old('nom', $user['nom']) }}" required>
                </div>
                
                <div class="mb-3">
                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" id="email" name="email" value="{{ old('email', $user['email']) }}" required>
                </div>
                
                <div class="mb-3">
                    <label for="profil" class="form-label">Photo de profil</label>
                    <input type="file" class="form-control" id="profil" name="profil">
                    <input type="hidden" name="current_profil" value="{{ $user['url_image'] ?? '' }}">
                </div>

                <div class="mb-3">
                    <label for="nom_entreprise" class="form-label">Nom de l'entreprise <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="nom_entreprise" name="nom_entreprise" value="{{ old('nom_entreprise', $user['nom_entreprise']) }}" required>
                </div>

                <div class="mb-3">
                    <label for="logo" class="form-label">Logo de l'entreprise</label>
                    <input type="file" class="form-control" id="logo" name="logo">
                    <input type="hidden" name="current_logo" value="{{ $user['logo_entreprise'] }}">
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-12 col-md-6">
                        <button type="submit" class="btn btn-dark w-100">Sauvegarder les changements</button>
                    </div>
                    <div class="col-12 col-md-6">
                        <button type="button" class="btn btn-outline-danger w-100" id="btn-delete-account">Supprimer le compte</button>
                    </div>
                </div>
            </form>

            {{-- FORMULAIRE MOT DE PASSE --}}
            <form id="form-update-password" class="mt-5">
                @csrf
                <h5 class="fw-bold mb-3">Mot de passe</h5>

                {{-- Ancien mot de passe --}}
                <div class="mb-3">
                    <label for="ancien_mdp" class="form-label">Ancien mot de passe</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="ancien_mdp" name="ancien_mdp">
                        <button type="button" class="btn btn-toggle-password" data-target="ancien_mdp">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                {{-- Nouveau mot de passe --}}
                <div class="mb-3">
                    <label for="nouveau_mdp" class="form-label">Nouveau mot de passe</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="nouveau_mdp" name="nouveau_mdp">
                        <button type="button" class="btn btn-toggle-password" data-target="nouveau_mdp">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="confirmation_mdp" class="form-label">Répéter le nouveau mot de passe</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="confirmation_mdp" name="confirmation_mdp">
                        <button type="button" class="btn btn-toggle-password" data-target="confirmation_mdp">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>


                <div class="d-flex justify-content-end mt-4">
                    <button type="submit" class="btn btn-outline-dark">Modifier le mot de passe</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @vite('resources/js/pages/users/mon-compte.js')
    @vite('resources/js/pages/users/init-password.js')
@endpush
