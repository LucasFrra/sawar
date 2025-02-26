@extends('layouts.app')

@section('type-page', 'register')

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
                <form id="registerForm" method="POST" class="w-100" action="{{ route('register') }}"
                    enctype="multipart/form-data">
                    @csrf
                    <h2>S’inscrire</h2>
                    <p class="text-muted">Vous avez déjà un compte ? <a href="{{ route('login') }}" class="text-primary">Se
                            connecter</a></p>

                    <div class="mb-3">
                        <input type="text" name="prenom" class="form-control required-field" required placeholder="Prénom">
                    </div>

                    <div class="mb-3">
                        <input type="text" name="nom" class="form-control required-field" required placeholder="Nom">
                    </div>

                    <div class="mb-3">
                        <input type="text" name="nom_entreprise" class="form-control" placeholder="Nom de l'entreprise">
                    </div>

                    <div class="mb-3">
                        <input type="file" name="logo_entreprise" class="form-control" placeholder="Logo de l'entreprise">
                    </div>

                    <div class="mb-3">
                        <input type="email" name="email" id="email" class="form-control required-field" required
                            placeholder="Email">
                    </div>

                    <div class="mb-3">
                        <div class="input-group">
                            <input type="password" name="mot_de_passe" id="password" class="form-control required-field"
                                required placeholder="Mot de passe">
                            <button type="button" class="btn btn-toggle-password" id="togglePassword">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>


                    <div class="mb-3 form-check">
                        <input type="checkbox" name="terms" class="form-check-input required-field" required>
                        <label class="form-check-label">
                            J’accepte la <a href="#" class="text-primary">Politique de confidentialité</a> et les <a
                                href="#" class="text-primary">Conditions d'utilisation</a>.
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">S’inscrire</button>
                </form>
            </div>
        </div>
    </div>

    <!-- SweetAlert et JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('togglePassword').addEventListener('click', function () {
            let password = document.getElementById("password");
            let icon = this.querySelector("i");

            if (password.type === "password") {
                password.type = "text";
                icon.classList.replace("bi-eye", "bi-eye-slash");
            } else {
                password.type = "password";
                icon.classList.replace("bi-eye-slash", "bi-eye");
            }
        });


        document.getElementById('registerForm').addEventListener('submit', function (event) {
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
