<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sawar - Gestion de Projets')</title>

    <!-- Fonts + Icons -->
    <link rel="shortcut icon" href="/favicon.ico" type="image/x-icon">
    <link rel="icon" href="/favicon.ico" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">

    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/css/register.css', 'resources/scss/app.scss'])

    @stack('styles')
</head>

<body class="d-flex flex-column min-vh-100">
    <!-- HEADER -->
    @if (!isset($hideHeader) || !$hideHeader)
    <header class="bg-white border-bottom py-2">
        <div class="container d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <img src="{{ asset('images/sawar_logo_dark.png') }}" alt="Sawar logo" height="40" class="me-2 mb-3">
            </div>
            <nav class="d-none d-md-flex">
                <ul class="nav">
                    <li class="nav-item"><a class="nav-link text-muted" href="/dashboard" id="header_item_home">Accueil</a></li>
                    <li class="nav-item"><a class="nav-link text-muted" href="#" id="header_item_presentation">Présentation</a></li>
                    @if (!session('user_id') || (session('user.role') !== 'technicien' && !empty(session('user.abonnement'))))
                        <li class="nav-item"><a class="nav-link text-muted" href="/plan-et-tarif" id="header_item_plans_tarifs">Plans & Tarifs</a></li>
                    @endif
                    <li class="nav-item"><a class="nav-link text-muted" href="/contact" id="header_item_contact">Nous contacter</a></li>
                </ul>
            </nav>
            <div>
                <div class="d-flex align-items-center gap-3" id="logged_section">

                    <!-- Déconnexion -->
                    @if (session('user'))
                    <div class="nav-item d-flex flex-row" id="logout_section">
                        <a class="nav-link text-muted" href="/mon-compte" id="header_item_account">
                            Mon compte
                        </a>
                        <span class="mx-2">|</span>
                        <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                            @csrf
                        </form>
                        <a class="nav-link text-muted" href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                            Déconnexion
                        </a>
                    </div>
                    @else
                    <a class="nav-link text-muted" href="login">
                        Se connecter
                    </a>
                    |
                    <a class="nav-link text-muted" href="register">
                        S'inscrire
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </header>
    @endif

    <!-- CONTENU PRINCIPAL -->
    <div class="d-flex flex-column flex-md-row flex-grow-1">
        <!-- SIDEBAR -->
        @if (!isset($hideSidebar) || !$hideSidebar)
        <aside class="bg-white border-end p-3 d-none d-md-block" style="width: 250px;" id="sidebar">
            <div class="mb-4">
                <div class="d-flex align-items-center border rounded p-2 mb-3">
                    <img src="" alt="Logo entreprise" height="30" class="me-2" id="organisation_image">
                    <div>
                        <small class="text-muted d-block">Entreprise</small>
                        <strong id="organisation_name">Nom</strong>
                    </div>
                </div>

                <div class="d-flex align-items-center border rounded p-2 mb-3">
                    <img src="" alt="Logo entreprise" height="50" width="50" class="rounded-circle border" id="url_profile_picture">
                    <div class="ms-2">
                        <h6 class="mb-1" id="user_lastname">Nom</h6>
                        <h6 class="mb-1" id="user_firstname">Prénom</h6>
                    </div>
                </div>
                
            </div>

            <div>
                <small class="text-muted text-uppercase mb-2 d-block">Général</small>
                <ul class="nav flex-column">
                    <li class="nav-item mb-2">
                        <a href="/dashboard" class="nav-link text-dark px-3 py-2" id="sidebar_item_dashboard">
                            <i class="bi bi-speedometer2 me-2"></i> Tableau de bord
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a href="/projets" class="nav-link text-dark px-3 py-2" id="sidebar_item_projects">
                            <i class="bi bi-folder2-open me-2"></i> Projets <span class="text-muted" id="count_projects"></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="/utilisateurs" class="nav-link text-dark px-3 py-2" id="sidebar_item_users">
                            <i class="bi bi-people me-2"></i> Utilisateurs
                        </a>
                    </li>
                </ul>
            </div>
        </aside>
        @endif

        <!-- MAIN CONTENT -->
        <main class="flex-grow-1 d-flex flex-column">
            @yield('content')
        </main>
    </div>

    <!-- FOOTER -->
    @if (!isset($hideFooter) || !$hideFooter)
    <footer class="bg-dark text-white py-3 mt-auto">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap my-3">
                <div class="d-flex align-items-center mb-3 mb-md-0">
                    <img src="{{ asset('images/sawar_logo_light.png') }}" alt="Sawar logo" height="50" class="me-2 mb-4">
                    <span class="mx-3">|</span>
                    <small>Précision et contrôle sur vos chantiers</small>
                </div>
                <ul class="nav mb-3 mb-md-0">
                    <li class="nav-item"><a href="/dashboard" class="nav-link px-2 text-white">Accueil</a></li>
                    <li class="nav-item"><a href="#" class="nav-link px-2 text-white">Environnement</a></li>
                    @if (!session('user_id') || (session('user.role') !== 'technicien' && !empty(session('user.abonnement'))))
                        <li class="nav-item"><a href="/plan-et-tarif" class="nav-link px-2 text-white">Plans & tarifs</a></li>
                    @endif
                    <li class="nav-item"><a href="/contact" class="nav-link px-2 text-white">Nous contacter</a></li>
                </ul>
            </div>
            <hr class="border-secondary">
            <div class="d-flex justify-content-center flex-wrap small mt-3">
                <div>© {{date('Y')}} Sawar. Tous droits réservés</div>
                <a href="#" class="text-white mx-5">Politique de confidentialité</a>
                <a href="#" class="text-white">CGU</a>
            </div>
        </div>
    </footer>
    @endif

    <!-- Scripts supplémentaires -->
    @vite(['resources/js/app.js'])
    {{-- <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.full.min.js"></script> --}}
    @stack('scripts')
</body>
</html>
