@extends('layouts.app', ['hideSidebar' => true, 'hideFooter' => true, 'hideHeader' => true])

@section('content')
<div class="vh-100 d-flex justify-content-center align-items-center bg-light">
    <div class="text-center p-5 bg-white shadow rounded">
        <h2 class="fw-bold">Activation du compte</h2>
        <p class="text-muted">Définir un mot de passe pour activer votre compte.</p>

        <form method="POST" action="{{ route('password.setup.post') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ $email }}">

            <label class="form-label">Nouveau mot de passe <span class="text-danger">*</span></label>
            <input type="password" name="password"  class="form-control required-field" required>

            <label class="form-label">Confirmation <span class="text-danger">*</span></label>
            <input type="password" name="password_confirmation"  class="form-control required-field" required>

            <button type="submit" class="btn btn-primary w-100 mt-3">Créer le mot de passe</button>
        </form>

    </div>
</div>


@endsection

@push('scripts')
    {{-- @vite('resources/js/pages/auth/verify.js') --}}
@endpush

