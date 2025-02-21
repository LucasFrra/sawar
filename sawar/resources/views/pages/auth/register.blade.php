@extends('layouts.app')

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
                        <h2 class="fw-bold">S’inscrire</h2>
                        <p class="text-muted">Vous avez déjà un compte ? <a href="{{ route('login') }}" class="text-primary">Se connecter</a></p>
                    </div>

                    <!-- Formulaire -->
                    <form id="registerForm" method="POST" action="{{ route('register') }}" enctype="multipart/form-data">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label">Prénom <span class="text-danger">*</span></label>
                            <input type="text" name="prenom" class="form-control required-field" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nom <span class="text-danger">*</span></label>
                            <input type="text" name="nom" class="form-control required-field" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nom de l'entreprise</label>
                            <input type="text" name="nom_entreprise" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Logo de l'entreprise</label>
                            <input type="file" name="logo_entreprise" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="email" class="form-control required-field" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Mot de passe <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="mot_de_passe" id="password" class="form-control required-field" required>
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePassword()">👁️</button>
                            </div>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" name="terms" class="form-check-input required-field" required>
                            <label class="form-check-label">
                                J’accepte la <a href="#" class="text-primary">Politique de confidentialité</a> et les 
                                <a href="#" class="text-primary">Conditions d'utilisation</a>.
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">S’inscrire</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- SweetAlert et JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function togglePassword() {
        let password = document.getElementById("password");
        password.type = password.type === "password" ? "text" : "password";
    }

    document.getElementById('registerForm').addEventListener('submit', function(event) {
        event.preventDefault();

        let requiredFields = document.querySelectorAll('.required-field');
        let missingFields = false;

        requiredFields.forEach(field => {
            if (!field.value) {
                missingFields = true;
                field.classList.add('border-danger');
            } else {
                field.classList.remove('border-danger');
            }
        });

        if (missingFields) {
            Swal.fire('Erreur', 'Veuillez remplir tous les champs obligatoires.', 'error');
            return;
        }

        let email = document.getElementById('email').value;

        Swal.fire({
            title: 'Inscription réussie',
            text: "Un code de validation vous a été envoyé par email.",
            icon: 'success',
            confirmButtonText: 'OK'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `/verify-code`;
            }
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
