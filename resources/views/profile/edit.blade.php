@extends('layouts.app')
@section('title', 'Mon profil')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Mon profil <span class="badge text-bg-secondary ms-2 text-capitalize">{{ $user->role }}</span></div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Prénom</label>
                            <input class="form-control" name="first_name" value="{{ old('first_name', $user->first_name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nom</label>
                            <input class="form-control" name="last_name" value="{{ old('last_name', $user->last_name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Téléphone</label>
                            <input class="form-control" name="phone" value="{{ old('phone', $user->phone) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">E-mail</label>
                            <input type="email" class="form-control" name="email" value="{{ old('email', $user->email) }}">
                        </div>
                    </div>

                    @if($driver)
                        <hr>
                        <h6>Ma moto</h6>
                        @php $moto = $driver->motorcycle ?? []; @endphp
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Marque</label>
                                <input class="form-control" name="motorcycle_brand" value="{{ old('motorcycle_brand', $moto['brand'] ?? '') }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Modèle</label>
                                <input class="form-control" name="motorcycle_model" value="{{ old('motorcycle_model', $moto['model'] ?? '') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Immatriculation</label>
                                <input class="form-control" name="motorcycle_registration" value="{{ old('motorcycle_registration', $moto['registration'] ?? '') }}" required>
                            </div>
                        </div>
                        <div class="small text-muted mt-2">
                            N° de permis : {{ $driver->license_number }} · Validation :
                            <span class="badge text-bg-{{ $driver->verification_status === 'validated' ? 'success' : ($driver->verification_status === 'rejected' ? 'danger' : 'warning') }}">{{ $driver->verification_status }}</span>
                        </div>
                    @endif

                    <hr>
                    <h6>Changer le mot de passe <span class="text-muted fw-normal">(facultatif)</span></h6>
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label">Mot de passe actuel</label>
                            <input type="password" class="form-control" name="current_password" autocomplete="current-password"></div>
                        <div class="col-md-4"><label class="form-label">Nouveau mot de passe</label>
                            <input type="password" class="form-control" name="new_password" autocomplete="new-password"></div>
                        <div class="col-md-4"><label class="form-label">Confirmation</label>
                            <input type="password" class="form-control" name="new_password_confirmation" autocomplete="new-password"></div>
                    </div>

                    <button class="btn btn-primary mt-4" type="submit">Enregistrer</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
