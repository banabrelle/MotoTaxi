@extends('layouts.app')
@section('title', 'Inscription')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-7">
        <div class="card">
            <div class="card-header">Créer un compte</div>
            <div class="card-body">
                <form method="POST" action="{{ url('/register') }}">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label d-block">Je suis</label>
                        <div class="btn-group" role="group">
                            <input type="radio" class="btn-check" name="role" id="role-client" value="client" {{ old('role', 'client') === 'client' ? 'checked' : '' }}>
                            <label class="btn btn-outline-primary" for="role-client"><i class="bi bi-person me-1"></i>Client</label>
                            <input type="radio" class="btn-check" name="role" id="role-driver" value="conducteur" {{ old('role') === 'conducteur' ? 'checked' : '' }}>
                            <label class="btn btn-outline-primary" for="role-driver"><i class="bi bi-bicycle me-1"></i>Conducteur</label>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="first_name">Prénom</label>
                            <input class="form-control" id="first_name" name="first_name" value="{{ old('first_name') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="last_name">Nom</label>
                            <input class="form-control" id="last_name" name="last_name" value="{{ old('last_name') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="phone">Téléphone</label>
                            <input class="form-control" id="phone" name="phone" value="{{ old('phone') }}" placeholder="6 70 00 00 00" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="email">E-mail <span class="text-muted">(facultatif)</span></label>
                            <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="password">Mot de passe</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                            <div class="form-text">8 caractères minimum, avec lettres et chiffres.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="password_confirmation">Confirmer le mot de passe</label>
                            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required>
                        </div>
                    </div>

                    <div id="driver-fields" class="border rounded p-3 mt-3 bg-light d-none">
                        <h6 class="mb-3">Informations conducteur</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="license_number">N° de permis</label>
                                <input class="form-control" id="license_number" name="license_number" value="{{ old('license_number') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="motorcycle_registration">Immatriculation de la moto</label>
                                <input class="form-control" id="motorcycle_registration" name="motorcycle_registration" value="{{ old('motorcycle_registration') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="motorcycle_brand">Marque</label>
                                <input class="form-control" id="motorcycle_brand" name="motorcycle_brand" value="{{ old('motorcycle_brand') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="motorcycle_model">Modèle <span class="text-muted">(facultatif)</span></label>
                                <input class="form-control" id="motorcycle_model" name="motorcycle_model" value="{{ old('motorcycle_model') }}">
                            </div>
                        </div>
                        <div class="form-text mt-2">Votre profil devra être validé par l'administrateur avant de pouvoir recevoir des courses.</div>
                    </div>

                    <button class="btn btn-primary w-100 mt-4" type="submit">Créer mon compte</button>
                </form>
                <p class="text-center small mt-3 mb-0">Déjà inscrit ? <a href="{{ route('login') }}">Connectez-vous</a></p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Affiche les champs "conducteur" seulement si le rôle conducteur est choisi
    (function () {
        const box = document.getElementById('driver-fields');
        const radios = document.querySelectorAll('input[name="role"]');
        function refresh() {
            const isDriver = document.getElementById('role-driver').checked;
            box.classList.toggle('d-none', !isDriver);
        }
        radios.forEach(r => r.addEventListener('change', refresh));
        refresh();
    })();
</script>
@endpush
