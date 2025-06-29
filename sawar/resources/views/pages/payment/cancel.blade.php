@extends('layouts.app', ['hideSidebar' => true])

@section('content')
<div class="container text-center mt-5">
    <h1 class="text-danger">❌ Paiement annulé</h1>
    <p>Votre paiement a été annulé. Si vous avez des questions, veuillez contacter notre support.</p>
    <a href="{{ route('home') }}" class="btn btn-secondary mt-3">
        Retour à l'accueil
    </a>
</div>
@endsection
