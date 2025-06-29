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
                <form id="loginForm" method="POST" class="w-100" action="{{ route('login') }}">
                    @csrf
                    <h2>Se connecter</h2>
                    <p class="text-muted">Vous n’avez pas de compte ? <a href="{{ route('register') }}"
                            class="text-primary">S'inscrire</a></p>

                    <div class="mb-3">
                        <input type="email" name="email" id="email" class="form-control required-field" required
                            placeholder="Email">
                    </div>

                    <div class="mb-3">
                        <div class="input-group">
                            <input type="password" name="password" id="password" class="form-control required-field"
                                required placeholder="Mot de passe">
                            <button type="button" class="btn btn-toggle-password" id="togglePassword">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-3 form-check w-100 d-flex justify-content-between">
                        <div>
                            <input type="checkbox" name="remember" class="form-check-input">
                            <label class="form-check-label">Se souvenir de moi</label>
                        </div>
                        <a href="{{ route('password.request') }}" class="text-primary">Mot de passe oublié ?</a>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Se connecter</button>
                </form>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    @vite('resources/js/pages/auth/login.js')
@endpush
