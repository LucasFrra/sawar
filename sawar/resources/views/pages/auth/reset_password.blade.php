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
                <form id="resetPasswordForm" method="POST" class="w-100" action="{{ route('password.store') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <h2>Réinitialiser le mot de passe</h2>
                    <p class="text-muted">Entrez votre nouveau mot de passe ci-dessous.</p>

                    <div class="mb-3">
                        <input type="email" name="email" id="email" class="form-control required-field" required
                               placeholder="Email" value="{{ $email ?? old('email') }}">
                    </div>

                    <div class="mb-3">
                        <div class="input-group">
                            <input type="password" name="password" id="password" class="form-control required-field"
                                   required placeholder="Nouveau mot de passe">
                            <button type="button" class="btn btn-toggle-password" id="togglePassword">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="input-group">
                            <input type="password" name="password_confirmation" id="password_confirmation"
                                   class="form-control required-field" required placeholder="Confirmer le mot de passe">
                            <button type="button" class="btn btn-toggle-password" id="toggleConfirmPassword">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Réinitialiser le mot de passe</button>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        @vite('resources/js/pages/auth/reset_password.js')
    @endpush
@endsection
