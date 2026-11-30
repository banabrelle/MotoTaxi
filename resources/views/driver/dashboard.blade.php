@extends('layouts.app')
@section('title', 'Tableau de bord conducteur')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
@if(! $driver->isValidated())
    <div class="alert alert-warning">
        @if($driver->verification_status === 'rejected')
            Votre profil conducteur a été refusé par l'administrateur. Vérifiez vos informations dans <a href="{{ route('profile.edit') }}">votre profil</a> ou contactez l'administration.
        @else
            Votre profil conducteur est <strong>en attente de validation</strong>. Vous pourrez vous mettre disponible dès qu'il sera validé.
        @endif
    </div>
@endif

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card stat-card"><div class="card-body">
            <div class="label">Statut</div>
            <div class="value fs-5"><span id="status-dot" class="status-dot offline"></span><span id="status-label">Hors ligne</span></div>
            <button class="btn btn-warning btn-sm mt-2" id="btn-availability">Me mettre disponible</button>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card"><div class="card-body">
            <div class="label">Revenu du jour (heure de Douala)</div>
            <div class="value" id="today-total">—</div>
            <div class="label"><span id="today-count">0</span> course(s) terminée(s)</div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card"><div class="card-body">
            <div class="label">Ma note moyenne</div>
            <div class="value" id="rating">—</div>
        </div></div>
    </div>
</div>

<div id="pending" class="d-none"></div>
<div id="trip" class="d-none"></div>

<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>Ma position</span>
        <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" id="manual">
            <label class="form-check-label small" for="manual">Position manuelle (test : cliquer sur la carte)</label>
        </div>
    </div>
    <div class="card-body p-2">
        <div id="map" class="map-box"></div>
        <div class="small text-muted mt-2" id="gps-state">Mettez-vous disponible pour envoyer votre position.</div>
        <div class="small text-muted">Le GPS du navigateur exige une page sécurisée (https) ou « localhost ».</div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>window.MOTOTAXI = @json($config);</script>
<script src="{{ asset('js/driver.js') }}"></script>
@endpush
