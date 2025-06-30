@extends('layouts.app')

@section('title', 'Tableau de bord')

@push('styles')
    @vite(['resources/css/home.css'])
@endpush

@section('content')
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3">Gestion des droits | Sawar</h1>
        </div>

        <div class="d-flex align-items-center mb-4">
            <a href="/dashboard" class="h6 text-muted mb-0 link-underline link-underline-opacity-0">Tableau de bord</a>
            <i class="fas fa-caret-right mx-2"></i>
            <a href="/projets" class="h6 text-muted mb-0 link-underline link-underline-opacity-0">Projets</a>
            <i class="fas fa-caret-right mx-2"></i>
            <a href="/projets/{{ $data['projet_id'] }}" class="h6 text-muted mb-0 link-underline link-underline-opacity-0">{{ $data['projet_nom'] }}</a>
            <i class="fas fa-caret-right mx-2"></i>
            <h1 class="h6 text-primary fw-semibold mb-0">{{ $data['fichier_nom'] }}</h1>
        </div>

        <div class="row g-4">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-3">
                            <h5 class="card-title mb-0">Liste des utilisateurs</h5>
                            <button class="btn btn-primary" id="droit-save">
                                <i class="fas fa-save me-1"></i> Enregistrer
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table id="users_list" class="table table-hover border">
                                <thead class="table-light">
                                    <tr>
                                        <th>Nom</th>
                                        <th>Prénom</th>
                                        <th>Email</th>
                                        <th>Lecture</th>
                                        <th>Suppression</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($data['users'] as $user)
                                        <tr data-id="{{ $user['id'] }}">
                                            <td>{{ $user['nom'] }}</td>
                                            <td>{{ $user['prenom'] }}</td>
                                            <td>{{ $user['email'] }}</td>

                                            {{-- Checkbox "read" --}}
                                            <td class="">
                                                <input type="checkbox"
                                                    class="form-check-input droit-checkbox"
                                                    data-user="{{ $user['id'] }}"
                                                    data-droit="read"
                                                    {{ in_array('read', $user['droits']) ? 'checked' : '' }}>
                                            </td>

                                            {{-- Checkbox "delete" --}}
                                            <td class="">
                                                <input type="checkbox"
                                                    class="form-check-input droit-checkbox"
                                                    data-user="{{ $user['id'] }}"
                                                    data-droit="delete"
                                                    {{ in_array('delete', $user['droits']) ? 'checked' : '' }}>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>        
    </div>

    @push('scripts')
        <script>
            const CURRENT_FILE_ID = "{{$data['fichier_id']}}"
        </script>
        @vite(['resources/js/pages/files/rights.js'])
    @endpush
@endsection
