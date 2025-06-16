@extends('layouts.app')

@section('content')
<div class="container text-center mt-5">
    <h1 class="text-success">🎉 Paiement accepté !</h1>
    <p class="text-muted">Merci pour votre paiement, vous recevrez un e-mail de confirmation.</p>

    <div class="mt-4">
        <p><strong>Email :</strong> {{ $email ?? 'Non fourni' }}</p>
        <p><strong>Montant payé :</strong> {{ $amount_total ?? '-' }} {{ $currency ?? '' }}</p>
    </div>

    <a href="{{ route('home') }}" class="btn btn-primary mt-4">Retour à l'accueil</a>
</div>

<canvas id="confetti-canvas" style="position:fixed; top:0; left:0; width:100%; height:100%; pointer-events:none; z-index:9999;"></canvas>
@endsection

@push('scripts')

<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0"></script>
<script>
    const canvas = document.getElementById('confetti-canvas');
    const confetti = window.confetti.create(canvas, { resize: true, useWorker: true });

    const duration = 1000; // 1 seconde
    const end = Date.now() + duration;

    (function frame() {
        confetti({ particleCount: 6, angle: 60, spread: 45, origin: { x: 0, y: 0.5 } });
        confetti({ particleCount: 6, angle: 120, spread: 45, origin: { x: 1, y: 0.5 } });

        if (Date.now() < end) {
            setTimeout(frame, 100); // rapide mais court
        }
    })();
</script>
@endpush
