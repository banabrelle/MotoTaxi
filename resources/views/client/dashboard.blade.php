@extends('layouts.app')
@section('title', 'Réserver une moto')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
<div id="active-panel" class="d-none"></div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                <span>Carte</span>
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-outline-success active" id="mode-pickup"><i class="bi bi-geo-alt-fill"></i> Départ</button>
                    <button type="button" class="btn btn-outline-danger" id="mode-destination"><i class="bi bi-flag-fill"></i> Destination</button>
                    <button type="button" class="btn btn-outline-primary" id="btn-locate"><i class="bi bi-crosshair"></i> Ma position</button>
                </div>
            </div>
            <div class="card-body p-2">
                <div id="map" class="map-box"></div>
                <div class="small text-muted mt-2">Choisissez « Départ » ou « Destination », puis cliquez sur la carte.</div>
            </div>
        </div>
    </div>

    <div class="col-lg-5" id="search-card">
        <div class="card mb-3">
            <div class="card-header">Ma course</div>
            <div class="card-body">
                <div class="mb-2">
                    <label class="form-label small mb-1" for="pickup-label">Lieu de départ (description)</label>
                    <input class="form-control form-control-sm" id="pickup-label" maxlength="120" placeholder="Ex : devant le marché central">
                </div>
                <div class="mb-2">
                    <label class="form-label small mb-1" for="destination-label">Destination (description)</label>
                    <input class="form-control form-control-sm" id="destination-label" maxlength="120" placeholder="Ex : IUT de Ngaoundéré">
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small mb-1" for="payment">Paiement</label>
                        <select class="form-select form-select-sm" id="payment">
                            <option value="cash">Espèces</option>
                            <option value="mobile_money">Mobile Money</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small mb-1" for="radius">Rayon de recherche</label>
                        <select class="form-select form-select-sm" id="radius">
                            @foreach([0.5, 1, 2, 3] as $km)
                                <option value="{{ $km }}" {{ $km == $config['radius'] ? 'selected' : '' }}>{{ $km }} km</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="fw-semibold mt-3" id="price"></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                Conducteurs disponibles
                <button class="btn btn-sm btn-outline-secondary" id="btn-search"><i class="bi bi-arrow-repeat"></i> Actualiser</button>
            </div>
            <div class="card-body" id="drivers">
                <p class="text-muted mb-0">Définissez votre point de départ pour voir les conducteurs proches.</p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>window.MOTOTAXI = @json($config);</script>
<script src="{{ asset('js/client.js') }}"></script>
@endpush
