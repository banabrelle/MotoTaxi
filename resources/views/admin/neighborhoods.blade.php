@extends('layouts.app')
@section('title', 'Quartiers')

@section('content')
<h4 class="mb-3">Quartiers (référentiel pour les statistiques par zone)</h4>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead class="table-light"><tr><th>Code</th><th>Nom</th><th>Ville</th><th></th></tr></thead>
                    <tbody>
                    @forelse($neighborhoods as $n)
                        <tr>
                            <td><code>{{ $n->sid() }}</code></td><td>{{ $n->name }}</td><td>{{ $n->city }}</td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.neighborhoods.destroy', $n->sid()) }}" onsubmit="return confirm('Supprimer ce quartier ?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Aucun quartier.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Ajouter un quartier</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.neighborhoods.store') }}">
                    @csrf
                    <div class="mb-2"><label class="form-label small">Nom</label><input class="form-control" name="name" value="{{ old('name') }}" required></div>
                    <div class="mb-2"><label class="form-label small">Ville</label><input class="form-control" name="city" value="{{ old('city', 'Ngaoundéré') }}" required></div>
                    <div class="mb-2">
                        <label class="form-label small">Polygone GeoJSON</label>
                        <textarea class="form-control font-monospace small" name="polygon" rows="6" required
                                  placeholder='{"type":"Polygon","coordinates":[[[13.58,7.31],[13.59,7.31],[13.59,7.32],[13.58,7.32],[13.58,7.31]]]}'>{{ old('polygon') }}</textarea>
                        <div class="form-text">Coordonnées [longitude, latitude]. Anneau fermé (premier point = dernier point).
                            Astuce : dessinez le quartier sur <a href="https://geojson.io" target="_blank" rel="noopener">geojson.io</a> et copiez la géométrie.</div>
                    </div>
                    <button class="btn btn-primary">Ajouter</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
