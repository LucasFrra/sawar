@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-center align-items-center vh-100 bg-light">
    <div class="text-center p-5 bg-white shadow rounded">
        <h2 class="fw-bold text-success">Inscription réussie !</h2>
        <p class="text-muted">Un email de confirmation vous a été envoyé. Veuillez vérifier votre boîte mail.</p>
        <a href="{{ route('login') }}" class="btn btn-primary">Retour à la connexion</a>
    </div>
</div>
@endsection
