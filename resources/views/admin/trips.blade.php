@extends('layouts.app')
@section('title', 'Courses')

@php
    $statusLabels = ['accepted' => ['Acceptée', 'info'], 'in_progress' => ['En cours', 'primary'], 'completed' => ['Terminée', 'success'], 'cancelled' => ['Annulée', 'secondary']];
@endphp

@section('content')
<h4 class="mb-3">Courses</h4>

<form class="row g-2 mb-3" method="GET" action="{{ route('admin.trips.index') }}">
    <div class="col-md-2"><input type="date" class="form-control" name="from" value="{{ $filters['from'] ?? '' }}" title="Du"></div>
    <div class="col-md-2"><input type="date" class="form-control" name="to" value="{{ $filters['to'] ?? '' }}" title="Au"></div>
    <div class="col-md-3">
        <select class="form-select" name="neighborhood">
            <option value="">Tous les quartiers (départ ou arrivée)</option>
            @foreach($neighborhoods as $n)
                <option value="{{ $n->sid() }}" {{ ($filters['neighborhood'] ?? '') === $n->sid() ? 'selected' : '' }}>{{ $n->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <select class="form-select" name="status">
            <option value="">Tous les statuts</option>
            @foreach($statusLabels as $v => [$l, $c])
                <option value="{{ $v }}" {{ ($filters['status'] ?? '') === $v ? 'selected' : '' }}>{{ $l }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Filtrer</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>Date</th><th>Client</th><th>Conducteur</th><th>Départ → Arrivée</th><th class="text-end">Prix</th><th>Statut</th></tr></thead>
            <tbody>
            @forelse($trips as $t)
                <tr>
                    <td class="text-nowrap">@dt($t->requested_at)</td>
                    <td>{{ $t->client_name_snapshot }}</td>
                    <td>{{ $t->driver_name_snapshot }}</td>
                    <td class="small">
                        {{ $t->pickup_neighborhood_snapshot['name'] ?? 'Hors zone' }} → {{ $t->destination_neighborhood_snapshot['name'] ?? 'Hors zone' }}
                        <div class="text-muted">{{ $t->pickup['label'] ?? '' }} → {{ $t->destination['label'] ?? '' }}</div>
                    </td>
                    <td class="text-end text-nowrap">@money($t->final_price ?? $t->estimated_price)</td>
                    <td><span class="badge text-bg-{{ $statusLabels[$t->status][1] ?? 'secondary' }}">{{ $statusLabels[$t->status][0] ?? $t->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Aucune course.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $trips->links() }}</div>
@endsection
