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

        <form id="resendForm" class="mt-3">
            <button type="submit" class="btn btn-link" id="resendButton">Renvoyer le code</button>
        </form>

    </div>
</div>


@endsection

@push('scripts')
    @vite('resources/js/pages/auth/verify.js')
@endpush

