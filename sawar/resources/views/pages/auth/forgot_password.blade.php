@extends('layouts.app', ['hideSidebar' => true, 'hideFooter' => true, 'hideHeader' => true])

@section('content')
    <div class="container-fluid">
        <div class="row min-vh-100 flex-column flex-md-row">
            <div class="col-12 col-md-6 p-0 position-relative responsive-image-container">
                <img src="{{ asset('images/auth-bg.png') }}" alt="Sawar AR"
                     class="img-fluid w-100 h-100 object-fit-cover object-position-top">
                <img src="{{ asset('images/sawar_logo.png') }}" alt="Logo Sawar"
                     class="position-absolute top-0 start-50 translate-middle-x" width="100">
            </div>

            <div class="col-12 col-md-6 d-flex flex-column justify-content-center align-items-center p-5">
                <form id="reset-password-form" method="POST" class="w-100">
                    @csrf
                    <h2>Réinitialiser le mot de passe</h2>
                    <p class="text-muted">
                        {{ __("Mot de passe oublié ? Pas de souci. Indiquez-nous simplement votre adresse e-mail et nous vous enverrons un lien de réinitialisation de mot de passe qui vous permettra d'en choisir un nouveau.") }}
                    </p>

                    <div id="status-message" class="mb-3"></div>

                    <div class="mb-3">
                        <input type="email" name="email" id="email" class="form-control required-field" required
                               placeholder="E-mail" value="{{ old('email') }}">
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        {{ __('Envoyer le lien de réinitialisation') }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        @vite('resources/js/pages/auth/forgot_password.js')
    @endpush
@endsection
