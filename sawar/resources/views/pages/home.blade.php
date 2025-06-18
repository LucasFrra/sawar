@extends('layouts.app', ['hideSidebar' => true])
@push('styles')
    @vite(['resources/css/home.css'])
@endpush
@section('content')
    <!-- Section Hero -->
    <div id="hero-section">
        <section class="hero">
            <div class="hero-container">
                <div class="hero-text">
                    <h1>
                        Réduisez les erreurs <i class="fa-solid fa-infinity"></i> dans vos chantiers
                    </h1>
                    <p class="subtitle">Que vous soyez chef de chantier ou conducteur de travaux, Sawar simplifie votre
                        vision du
                        projet.</p>
                    <a href="#tarifs" class="cta-btn">
                        Voir les tarifs
                        <i class="fa-regular fa-circle-right"></i>
                    </a>
                </div>
                <div class="hero-image-container">
                    <img src="{{ asset('images/hero-background.jpg') }}" alt="Side Profile" class="profile-image">
                </div>
            </div>
        </section>
    </div>

    <!-- Phases du projet -->
    <div id="project-phases">
        <div class="container py-5 my-5">
            <div class="text-center">
                <span class="text-muted">Phases</span>
                <h2 class="fw-bold">
                    Toutes les étapes du<br>
                    projet maîtrisées
                </h2>
            </div>
            <div class="row mt-4 g-4 d-flex justify-content-center">
                <div class="col-12 col-sm-6 col-md-3">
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
                <div class="col-12 col-sm-6 col-md-3">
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
                <div class="col-12 col-sm-12 col-md-3">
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
                <h2 class="fw-bold">Sélectionnez votre <br>
                abonnement
            </h2>
            </div>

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
                        <div class="row g-4 d-flex justify-content-center">
                            @foreach ($abonnements as $abonnement)
                                <div class="col-12 col-sm-6 col-md-4 d-flex">
                                    <div class="card text-center flex-fill h-100 d-flex flex-column">
                                        <div class="title">
                                            <i class="fa fa-paper-plane" aria-hidden="true"></i>
                                            <h2>{{ $abonnement['type'] }}</h2>
                                        </div>
                                        <div class="price">
                                            <h4><sup>$</sup>{{ $abonnement['tarif'] }}</h4>
                                        </div>
                                        <div class="option flex-grow-1">
                                            <ul>
                                                @foreach ($abonnement['description'] ?? [] as $line)
                                                    <li><i class="fa fa-check" aria-hidden="true"></i> {{ $line }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                        <a href="#" class="mt-auto">Order Now</a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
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
