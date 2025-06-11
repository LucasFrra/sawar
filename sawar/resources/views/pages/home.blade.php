@extends('layouts.app', ['hideSidebar' => true])
@push('styles')
    @vite(['resources/css/home.css'])
@endpush
@section('content')
    <div class="p-5 text-center bg-image min-vh-100 d-flex align-items-center justify-content-start hero-banner">
        <div class="col-md-6 text-md-start p-3 rounded-2 text-hero-banner" style="max-width: 400px;">
            <h1 class="h1-hero-banner">Réduisez les erreurs dans vos chantiers</h1>
            <p class="text-muted">Que vous soyez chef de chantier ou conducteur de travaux, Sawar simplifie votre vision du
                projet.</p>
            <a href="#tarifs" class="btn btn-primary btn-lg">Voir les tarifs</a>
        </div>
    </div>


    <!-- Phases du projet -->
    <div id="project-phases">
        <div class="container py-5 my-5">
            <div class="text-center">
                <span class="text-muted">Phases</span>
                <h2 class="">Toutes les étapes du projet maîtrisées</h2>
            </div>
            <div class="row mt-4 g-4">
                <div class="col-12 col-sm-12 col-md-4">
                    <div class="card h-100 d-flex flex-column p-4"
                        style="box-shadow: 10px 10px 40px rgba(0, 0, 0, 0.15); border:none;">
                        <svg width="110" height="107" viewBox="-7 -7 110 107" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M0 0H48.1174C72.9054 0 93 20.0946 93 44.8826C93 69.6706 72.9054 89.7652 48.1174 89.7652H46.5C20.8188 89.7652 0 68.9465 0 43.2652V0Z"
                                fill="#FAD9F7" />
                            <path
                                d="M4 4H48.1174C72.9054 4 89 22.0946 89 44.8826C89 67.6706 72.9054 85.7652 48.1174 85.7652H46.5C20.8188 85.7652 4 68.9465 4 43.2652V4Z"
                                fill="#BF0BDD" />
                            <image x="24" y="23" width="50" height="50" href="{{ asset('images/home-conception.png') }}" />
                        </svg>

                        <h5 class="mt-3">Conception</h5>
                        <p class="text-muted">Compatible avec les logiciels BIM, notre app est dispo sur Android & iOS.</p>
                    </div>
                </div>

                <div class="col-12 col-sm-12 col-md-4">
                    <div class="card h-100 d-flex flex-column p-4"
                        style="box-shadow: 10px 10px 40px rgba(0, 0, 0, 0.15); border:none;">
                        <svg width="110" height="107" viewBox="-7 -7 110 107" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M0 0H48.1174C72.9054 0 93 20.0946 93 44.8826C93 69.6706 72.9054 89.7652 48.1174 89.7652H46.5C20.8188 89.7652 0 68.9465 0 43.2652V0Z"
                                fill="#FAD9F7" />
                            <path
                                d="M4 4H48.1174C72.9054 4 89 22.0946 89 44.8826C89 67.6706 72.9054 85.7652 48.1174 85.7652H46.5C20.8188 85.7652 4 68.9465 4 43.2652V4Z"
                                fill="#BF0BDD" />
                            <image x="24" y="23" width="50" height="50" href="{{ asset('images/home-conception.png') }}" />
                        </svg>
                        <h5 class="mt-3">Exécution</h5>
                        <p class="text-muted">Un outil simple et efficace, opérationnel immédiatement.</p>
                    </div>
                </div>
                <div class="col-12 col-sm-12 col-md-4">
                    <div class="card h-100 d-flex flex-column p-4"
                        style="box-shadow: 10px 10px 40px rgba(0, 0, 0, 0.15); border:none;">
                        <svg width="110" height="107" viewBox="-7 -7 110 107" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M0 0H48.1174C72.9054 0 93 20.0946 93 44.8826C93 69.6706 72.9054 89.7652 48.1174 89.7652H46.5C20.8188 89.7652 0 68.9465 0 43.2652V0Z"
                                fill="#FAD9F7" />
                            <path
                                d="M4 4H48.1174C72.9054 4 89 22.0946 89 44.8826C89 67.6706 72.9054 85.7652 48.1174 85.7652H46.5C20.8188 85.7652 4 68.9465 4 43.2652V4Z"
                                fill="#BF0BDD" />
                            <image x="24" y="23" width="50" height="50" href="{{ asset('images/home-conception.png') }}" />
                        </svg>
                        <h5 class="mt-3">Maintenance</h5>
                        <p class="text-muted">Facile à adopter, conçu pour assurer un suivi optimal.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tarification -->
    <div id="tarifs" class="bg-light">
        <div class="container py-5">
            <div class="text-center">
                <span class="text-muted">Abonnements</span>
                <h2 class="text-center">Sélectionnez votre abonnement</h2>
            </div>
            <div class="form-check form-switch d-flex justify-content-center gap-2 p-0 align-items-center">
                <span class="fs-3">Mensuel</span>
                <input class="form-check-input m-0" type="checkbox" role="switch" id="flexSwitchCheckDefault">
                <span class="fs-3">Annuel</span>
            </div>
            <div class="row p-5 g-4">
                @foreach ($abonnements as $abonnement)
                    <div class="col-12 col-sm-12 col-md-4 d-flex justify-content-center">
                        <div
                            class="card text-center ps-4 pe-4 pb-4 shadow-lg d-flex flex-column align-items-center rounded-2 text-light bg-primary cart-abonnement">
                            <div class="bg-white text-dark px-4 py-2 ps-5 pe-5 rounded-bottom position-relative fs-4">
                                {{ $abonnement['type'] }}
                            </div>
                            <h3 class="fw-bold mt-3 fs-2">${{ $abonnement['tarif'] }}</h3>
                            <p
                                class="text-light flex-grow-1 px-3 d-flex justify-content-center align-items-center fw-light text-start fs-5">
                                {{ $abonnement['description'] }}
                            </p>
                            <button class="btn btn-outline-light w-75 rounded-pill btn-lg fw-light">
                                Choisir
                            </button>
                        </div>
                    </div>
                @endforeach

            </div>
        </div>
    </div>

    <!-- En savoir plus -->
    <div id="en-savoir-plus">
        <div class="row align-items-center">
            <div class="col-md-6 p-0">
                <img src="{{ asset('images/en-savoir-plus.png') }}" alt="En savoir plus"
                    class="img-fluid w-100 h-100 object-fit-cover image-en-savoir-plus">
            </div>
            <div class="col-md-6 p-5">
                <h2>Notre vision, votre chantier</h2>
                <p class="text-muted">Découvrez comment Sawar révolutionne la gestion des projets en les rendant plus clairs
                    et
                    collaboratifs.</p>
                <a href="#" class="btn btn-outline-primary">En savoir plus sur nous</a>
            </div>
        </div>
    </div>
@endsection
