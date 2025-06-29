@extends('layouts.app', ['hideSidebar' => true, 'hideFooter' => true, 'hideHeader' => true])

@section('content')
    <div class="container-fluid">
        <div class="row min-vh-100 flex-column flex-md-row">
            <div class="col-12 col-md-6 p-0 position-relative responsive-image-container d-md-block d-none">
                <img src="{{ asset('images/auth-bg.png') }}" alt="Sawar AR"
                    class="img-fluid w-100 h-100 object-fit-cover object-position-top d-block">
                <img src="{{ asset('images/sawar_logo.png') }}" alt="Logo Sawar"
                    class="position-absolute top-0 start-50 translate-middle-x mt-3" width="100">
            </div>


            <div class="col-12 col-md-6 d-flex flex-column justify-content-center align-items-center px-5 scrollable-form">
                <form id="registerForm" method="POST" class="w-100 mt-5" action="{{ route('register') }}"
                      enctype="multipart/form-data">
                    @csrf
                    <div class="text-center mb-4 mt-5">
                        <h2>S’inscrire</h2>
                        <p class="text-muted">Vous avez déjà un compte ? <a href="{{ route('login') }}" class="text-primary">Se
                                connecter</a></p>
                    </div>

                    <div class="mb-3">
                        <input type="text" name="prenom" class="form-control required-field" required placeholder="Prénom">
                    </div>

                    <div class="mb-3">
                        <input type="text" name="nom" class="form-control required-field" required placeholder="Nom">
                    </div>

                    <div class="mb-3">
                        <input type="email" name="email" id="email" class="form-control required-field" required
                               placeholder="Email">
                    </div>

                    <div class="mb-3">
                        <div class="input-group">
                            <input type="password" name="mot_de_passe" id="password" class="form-control required-field"
                                   required placeholder="Mot de passe">
                            <button type="button" class="btn btn-toggle-password" id="togglePassword">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>  

                    <div class="mb-3">
                        <div class="input-group has-validation">
                            <input type="text" name="siret" class="form-control required-field" required placeholder="SIRET" aria-describedby="siret-error">
                            <span class="input-group-text" id="siret-checker-status" style="display: none;">
                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                            </span>
                            <div id="siret-error" class="invalid-feedback w-100"></div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <input type="text" name="nom_entreprise" class="form-control required-field" required placeholder="Nom de l'entreprise">
                    </div>

                    <div class="mb-3">
                        <input type="text" name="adresse" class="form-control required-field" required placeholder="Adresse">
                    </div>

                    <div class="mb-3">
                        <input type="text" name="code_postal" class="form-control required-field" required placeholder="Code postal">
                    </div>

                    <div class="mb-3">
                        <input type="text" name="ville" class="form-control required-field" required placeholder="Ville">
                    </div>

                    <div class="mb-4">
                        <label for="logo_entreprise" class="form-label">Logo de l'entreprise</label>
                        <input class="form-control" type="file" id="logo_entreprise" name="logo_entreprise">
                    </div>


                    <div class="mb-3 form-check">
                        <input type="checkbox" name="terms" class="form-check-input required-field" required>
                        <label class="form-check-label">
                            J’accepte la <a href="#" class="text-primary">Politique de confidentialité</a> et les <a
                                href="#" class="text-primary">Conditions d'utilisation</a>.
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 mb-3">S’inscrire</button>
                </form>
            </div>
        </div>
    </div>

@endsection
@push('scripts')
    @vite('resources/js/pages/auth/register.js')
@endpush
