@extends('layouts.app')

@section('type-page', 'login')

@section('content')
<div class="vh-100 d-flex justify-content-center align-items-center bg-light">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10 bg-white shadow-lg rounded-lg overflow-hidden d-flex h-100">
                
                <!-- Image à gauche -->
                <div class="d-none d-md-block col-md-5 p-0">
                    <img src="{{ asset('images/auth-bg.jpg') }}" alt="Sawar AR" class="img-fluid h-100 w-100 object-cover">
                </div>

                <!-- Formulaire à droite -->
                <div class="col-12 col-md-7 d-flex flex-column justify-content-center p-5">
                    <div class="text-center mb-4">
                        <img src="{{ asset('images/logo.png') }}" alt="Sawar Logo" class="mb-3" height="50">
                        <h2 class="fw-bold">Se connecter</h2>
                        <p class="text-muted">Vous n’avez pas de compte ? 
                            <a href="{{ route('register') }}" class="text-primary">S'inscrire</a>
                        </p>
                    </div>

                    <!-- Formulaire de connexion -->
                    <form id="loginForm" method="POST" action="{{ route('login') }}">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="email" class="form-control required-field" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Mot de passe <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="password" id="password" class="form-control required-field" required>
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePassword()">👁️</button>
                            </div>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" name="remember" class="form-check-input">
                            <label class="form-check-label">Se souvenir de moi</label>
                            <a href="#" class="float-end text-primary">Mot de passe oublié ?</a>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Se connecter</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
