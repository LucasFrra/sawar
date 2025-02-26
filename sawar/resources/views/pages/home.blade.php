@extends('layouts.app')

@section('content')
        <!-- Hero Section -->
        <div class="p-5 text-center bg-image rounded-3" style="
    background-image: url('https://mdbcdn.b-cdn.net/img/new/slides/041.webp');
    height: 400px;
  ">
  <div class="mask" style="background-color: rgba(0, 0, 0, 0.6);">
    <div class="d-flex justify-content-center align-items-center h-100">
      <div class="text-white">
        <h1 class="mb-3">Heading</h1>
        <h4 class="mb-3">Subheading</h4>
        <a data-mdb-ripple-init class="btn btn-outline-light btn-lg" href="#!" role="button">Call to action</a>
      </div>
    </div>
  </div>
</div>

        <div class="row min-vh-100 align-items-center hero-section">
            <div class="col-md-6 text-center text-md-start p-5">
                <h1 class="fw-bold">Réduisez les erreurs dans vos chantiers</h1>
                <p class="text-muted">Que vous soyez chef de chantier ou conducteur de travaux, Sawar simplifie votre vision du projet.</p>
                <a href="#tarifs" class="btn btn-primary">Voir les tarifs</a>
            </div>
            <div class="col-md-6 p-0">
                <img src="{{ asset('images/hero-home.png') }}" alt="Construction" class="img-fluid w-100 h-100 object-fit-cover">
            </div>
        </div>

        <!-- Phases du projet -->
        <div class="container py-5">
            <h2 class="text-center">Toutes les étapes du projet maîtrisées</h2>
            <div class="row mt-4">
                <div class="col-md-4">
                    <div class="card text-center p-4">
                        <img src="{{ asset('images/conception.png') }}" class="mx-auto" width="50" alt="Conception">
                        <h5 class="mt-3">Conception</h5>
                        <p class="text-muted">Compatible avec les logiciels BIM, notre app est dispo sur Android & iOS.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-center p-4">
                        <img src="{{ asset('images/execution.png') }}" class="mx-auto" width="50" alt="Exécution">
                        <h5 class="mt-3">Exécution</h5>
                        <p class="text-muted">Un outil simple et efficace, opérationnel immédiatement.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-center p-4">
                        <img src="{{ asset('images/maintenance.png') }}" class="mx-auto" width="50" alt="Maintenance">
                        <h5 class="mt-3">Maintenance</h5>
                        <p class="text-muted">Facile à adopter, conçu pour assurer un suivi optimal.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tarification -->
        <div id="tarifs" class="py-5 bg-light">
            <div class="container">
                <h2 class="text-center">Sélectionnez votre abonnement</h2>
                <div class="text-center mb-4">
                    <span>Mensuel</span>
                    <input type="checkbox" class="form-check-input mx-2" id="toggleTarif">
                    <span>Annuel</span>
                </div>
                <div class="row">
                    @foreach ($abonnements as $abonnement)
                        <div class="col-md-4">
                            <div class="card text-center p-4">
                                <h5 class="fw-bold">{{ $abonnement['intitule'] }}</h5>
                                <h3 class="text-primary">${{ $abonnement['prix'] }}</h3>
                                <p class="text-muted">{{ $abonnement['description'] }}</p>
                                <button class="btn btn-primary">Choisir</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Vision -->
        <div class="row align-items-center py-5">
            <div class="col-md-6 p-0">
                <img src="{{ asset('images/vision.jpg') }}" alt="Vision" class="img-fluid w-100 h-100 object-fit-cover">
            </div>
            <div class="col-md-6 p-5">
                <h2>Notre vision, votre chantier</h2>
                <p class="text-muted">Découvrez comment Sawar révolutionne la gestion des projets en les rendant plus clairs et collaboratifs.</p>
                <a href="#" class="btn btn-outline-primary">En savoir plus</a>
            </div>
        </div>
@endsection
