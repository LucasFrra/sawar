@extends('layouts.app', ['hideSidebar' => true, 'hideFooter' => true, 'hideHeader' => true])

@section('content')
<div class="vh-100 d-flex justify-content-center align-items-center bg-light">
    <div class="text-center p-5 bg-white shadow rounded">
        <h2 class="fw-bold">Vérification du compte</h2>
        <p class="text-muted">Un code de validation vous a été envoyé par email.</p>

        <form id="verifyForm" method="POST" action="{{ route('verify.code') }}">
            @csrf

            <div class="mb-3">
                <label class="form-label">Entrez votre code <span class="text-danger">*</span></label>
                <input type="text" name="code" class="form-control required-field" required>
            </div>

            <button type="submit" class="btn btn-primary w-100">Valider</button>
        </form>

        <form id="resendForm" method="POST" action="{{ route('resend.code') }}" class="mt-3">
            @csrf
            <button type="submit" class="btn btn-link">Renvoyer le code</button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    document.getElementById('verifyForm').addEventListener('submit', function(event) {
        event.preventDefault();

        let code = document.querySelector('input[name="code"]').value;

        if (!code || code.length !== 6) {
            Swal.fire('Erreur', 'Le code doit être composé de 6 chiffres.', 'error');
            return;
        }

        Swal.fire({
            title: 'Vérification en cours...',
            text: 'Merci de patienter',
            icon: 'info',
            showConfirmButton: false,
            timer: 2000
        });

        this.submit();
    });

    @if(session('message'))
        Swal.fire('Succès', '{{ session("message") }}', 'success');
    @endif

    @if ($errors->any())
        Swal.fire('Erreur', '{{ $errors->first() }}', 'error');
    @endif
</script>
@endsection
