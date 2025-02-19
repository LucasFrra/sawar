@extends('layouts.app')

@section('content')
    <h2>Connexion</h2>

    @if (session('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Mot de passe" required>
        <button type="submit">Se connecter</button>
    </form>

    <p>Vous n'avez pas reçu l'email de validation ?</p>
    <form method="POST" action="{{ route('resend.verification') }}">
        @csrf
        <input type="email" name="email" placeholder="Email" required>
        <button type="submit">Renvoyer l'email</button>
    </form>

    <a href="{{ route('register') }}">Pas encore de compte ? Inscrivez-vous ici.</a>
@endsection
